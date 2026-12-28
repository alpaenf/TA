<?php

namespace App\Services;

use App\Models\TagihanBulanan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class AnomalyDetectionService
{
    /**
     * Menganalisis hasil pembacaan meteran air dan mendeteksi anomali berdasarkan histori.
     *
     * Strategi deteksi (bertingkat):
     *   1. Python AI Engine — IsolationForest nyata via sklearn (port 8001)
     *   2. PHP Z-score Proxy — fallback jika Python Engine tidak aktif
     *
     * @param int|string $pelangganId
     * @param float $meteranSebelum
     * @param float $meteranSesudah
     * @return array
     */
    public function analyzeReading($pelangganId, float $meteranSebelum, float $meteranSesudah): array
    {
        $pemakaian = max(0, $meteranSesudah - $meteranSebelum);

        // 1. Ambil data histori pemakaian 12 bulan terakhir
        $history = TagihanBulanan::where('pelanggan_id', $pelangganId)
            ->where('meteran_sesudah', '>=', DB::raw('meteran_sebelum'))
            ->orderBy('bulan', 'desc')
            ->take(12)
            ->get();

        $historyUsages = $history->map(function ($item) {
            return (float) ($item->pemakaian_kubik ?? max(0, $item->meteran_sesudah - $item->meteran_sebelum));
        })->filter(function ($val) {
            return $val >= 0;
        })->values()->toArray();

        // ── STRATEGI 1: Python AI Engine — Isolation Forest (hanya jika AI_ENGINE_URL diisi) ─
        $aiEngineUrl = rtrim(trim((string) config('services.anomaly.ai_engine_url', '')), '/');

        if ($aiEngineUrl !== '') {
            try {
                $aiResp = Http::timeout(5)->post("{$aiEngineUrl}/predict/anomaly", [
                    'pelanggan_id'      => (string) $pelangganId,
                    'meteran_sebelum'   => $meteranSebelum,
                    'meteran_sesudah'   => $meteranSesudah,
                    'history_pemakaian' => $historyUsages,
                ]);

                if ($aiResp->successful() && $aiResp->json('success')) {
                    $data = $aiResp->json('data');

                    Log::info('[Anomaly] Python Isolation Forest berhasil', [
                        'pelanggan_id'  => $pelangganId,
                        'status'        => $data['status'],
                        'anomaly_score' => $data['anomaly_score'],
                        'method'        => $data['method'] ?? 'isolation_forest',
                        'n_history'     => $data['n_history'] ?? count($historyUsages),
                    ]);

                    return [
                        'status'             => $data['status'],
                        'anomaly_score'      => $data['anomaly_score'],
                        'pemakaian_kubik'    => $data['pemakaian_kubik'],
                        'rerata_historis'    => $data['rerata_historis'],
                        'persentase_lonjakan' => $data['persentase_lonjakan'],
                        'catatan'            => $data['catatan'],
                        'engine'             => $data['method'] ?? 'isolation_forest',
                    ];
                }

                Log::warning('[Anomaly] Python AI Engine response tidak valid, fallback ke PHP', [
                    'response' => $aiResp->json(),
                ]);
            } catch (\Exception $e) {
                Log::info('[Anomaly] Python AI Engine tidak tersedia, fallback ke PHP Z-score', [
                    'reason' => $e->getMessage(),
                ]);
            }
        }


        // ── STRATEGI 2: PHP Z-score Proxy (fallback) ────────────────────────

        // 2. Evaluasi Kondisi Khusus / Error Dasar
        if ($meteranSesudah < $meteranSebelum) {
            return [
                'status' => 'TERINDIKASI_ANOMALI',
                'anomaly_score' => 1.00,
                'pemakaian_kubik' => $pemakaian,
                'rerata_historis' => !empty($historyUsages) ? round(array_sum($historyUsages) / count($historyUsages), 2) : 0,
                'persentase_lonjakan' => 0,
                'catatan' => 'ANOMALI KRITIS: Angka meteran sesudah (' . $meteranSesudah . ') lebih kecil daripada meteran sebelum (' . $meteranSebelum . '). Harap periksa fisik meteran.',
            ];
        }

        // 3. Jika belum ada data histori (Cold Start / Pelanggan Baru)
        if (count($historyUsages) < 2) {
            // Batas acuan wajar default: <= 60 m3/bulan
            $isAnomaly = $pemakaian > 60;
            $anomalyScore = $isAnomaly ? 0.75 : 0.15;
            
            $catatan = $isAnomaly
                ? "PEMAKAIAN TINGGI (COLD START): Pemakaian {$pemakaian} m³ melebihi ambang batas wajar pelanggan baru (60 m³)."
                : "NORMAL: Pemakaian {$pemakaian} m³ berada dalam batas wajar pelanggan baru.";

            return [
                'status' => $isAnomaly ? 'TERINDIKASI_ANOMALI' : 'NORMAL',
                'anomaly_score' => $anomalyScore,
                'pemakaian_kubik' => $pemakaian,
                'rerata_historis' => $pemakaian,
                'persentase_lonjakan' => 0,
                'catatan' => $catatan,
            ];
        }

        // 4. Perhitungan Statistik (Rerata & Standar Deviasi)
        $count = count($historyUsages);
        $mean = array_sum($historyUsages) / $count;

        $variance = 0.0;
        foreach ($historyUsages as $val) {
            $variance += pow($val - $mean, 2);
        }
        $stdDev = sqrt($variance / max(1, $count - 1));

        // 5. Perhitungan Z-score & Isolation Forest Anomaly Score Proxy
        $zScore = ($stdDev > 0.01) ? abs($pemakaian - $mean) / $stdDev : ($pemakaian > $mean ? 3.0 : 0.0);
        
        // Formulasi Isolation Forest Anomaly Score (0.00 - 1.00)
        // Score = 1 - exp(-|Z| / 2)
        $anomalyScore = round(1 - exp(-abs($zScore) / 2), 2);

        $persentaseLonjakan = ($mean > 0) ? round((($pemakaian - $mean) / $mean) * 100, 1) : 0;

        // Kriteria Anomali
        $isAnomaly = ($anomalyScore >= 0.60) || ($zScore >= 2.5) || ($mean > 0 && $pemakaian > 3 * $mean && $pemakaian > 30);
        $status = $isAnomaly ? 'TERINDIKASI_ANOMALI' : 'NORMAL';

        // 6. Buat Penjelasan Analisis AI (Gunakan LLM API jika tersedia, atau Rule Engine)
        $catatanAI = $this->generateAIExplanation($status, $pemakaian, $mean, $stdDev, $persentaseLonjakan, $anomalyScore);

        return [
            'status' => $status,
            'anomaly_score' => $anomalyScore,
            'pemakaian_kubik' => round($pemakaian, 2),
            'rerata_historis' => round($mean, 2),
            'persentase_lonjakan' => $persentaseLonjakan,
            'catatan' => $catatanAI,
        ];
    }

    /**
     * Menghasilkan penjelasan analisis anomali.
     * Hemat kuota: default pakai rule-based instan (0 token). LLM hanya dipakai jika
     * ANOMALY_USE_LLM=true DAN statusnya TERINDIKASI_ANOMALI agar kuota API utuh untuk OCR.
     */
    protected function generateAIExplanation(string $status, float $pemakaian, float $mean, float $stdDev, float $persentaseLonjakan, float $anomalyScore): string
    {
        $useLlm = (bool) config('services.anomaly.use_llm_explanation', false);

        if ($useLlm && $status === 'TERINDIKASI_ANOMALI') {
            $groqRaw = (string) config('services.anomaly.groq_api_key', '');
            $groqKey = trim(explode(',', $groqRaw)[0] ?? '');
            if ($groqKey !== '') {
                try {
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $groqKey,
                        'Content-Type' => 'application/json',
                    ])->timeout(4)->post('https://api.groq.com/openai/v1/chat/completions', [
                        'model' => config('services.anomaly.groq_text_model', 'qwen/qwen3.8-27b'),
                        'messages' => [
                            [
                                'role' => 'system',
                                'content' => 'Berikan penjelasan singkat (maks 2 kalimat) untuk petugas lapangan PAMSIMAS tentang anomali pemakaian air.',
                            ],
                            [
                                'role' => 'user',
                                'content' => "Status: {$status}. Pemakaian: {$pemakaian} m³. Rata-rata: " . round($mean, 1) . " m³. Perubahan: {$persentaseLonjakan}%. Skor: {$anomalyScore}.",
                            ],
                        ],
                        'max_tokens' => 120,
                    ]);

                    if ($response->successful() && isset($response->json()['choices'][0]['message']['content'])) {
                        return trim($response->json()['choices'][0]['message']['content']);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Groq AI Explanation API failed', ['error' => $e->getMessage()]);
                }
            }

            $geminiRaw = (string) config('services.anomaly.gemini_api_key', '');
            $apiKey = trim(explode(',', $geminiRaw)[0] ?? '');
            $baseUrl = config('services.anomaly.openai_base_url', 'https://generativelanguage.googleapis.com/v1beta/openai/');

            if ($apiKey !== '') {
                try {
                    $endpoint = rtrim($baseUrl, '/') . '/chat/completions';
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $apiKey,
                        'Content-Type' => 'application/json',
                    ])->timeout(4)->post($endpoint, [
                        'model' => config('services.anomaly.gemini_model', 'gemini-3.5-flash-lite'),
                        'messages' => [
                            [
                                'role' => 'system',
                                'content' => 'Berikan penjelasan singkat (maks 2 kalimat) untuk petugas lapangan PAMSIMAS tentang anomali pemakaian air.',
                            ],
                            [
                                'role' => 'user',
                                'content' => "Status: {$status}. Pemakaian: {$pemakaian} m³. Rata-rata: " . round($mean, 1) . " m³. Perubahan: {$persentaseLonjakan}%. Skor: {$anomalyScore}.",
                            ],
                        ],
                        'max_tokens' => 120,
                    ]);

                    if ($response->successful() && isset($response->json()['choices'][0]['message']['content'])) {
                        return trim($response->json()['choices'][0]['message']['content']);
                    }
                } catch (\Throwable $e) {
                    Log::warning('AI Explanation API failed, falling back to rule engine', ['error' => $e->getMessage()]);
                }
            }
        }

        // Rule Engine instan (0 token, <1ms)
        if ($status === 'TERINDIKASI_ANOMALI') {
            return "TERINDIKASI ANOMALI: Pemakaian {$pemakaian} m³ mengalami lonjakan {$persentaseLonjakan}% dibanding rata-rata historis (" . round($mean, 1) . " m³). Mohon pastikan tidak ada kebocoran atau kesalahan pembacaan meter.";
        }

        return "PEMAKAIAN NORMAL: Pemakaian {$pemakaian} m³ sesuai dengan pola penggunaan historis pelanggan (Rata-rata: " . round($mean, 1) . " m³).";
    }
}
