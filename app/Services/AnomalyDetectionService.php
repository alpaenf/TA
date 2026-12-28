<?php

namespace App\Services;

use App\Models\TagihanBulanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AnomalyDetectionService
{
    private const MIN_HISTORY_FOR_MODEL = 2;
    private const DEFAULT_MAX_USAGE_M3 = 60.0;
    private const ANOMALY_SCORE_THRESHOLD = 0.75;

    private IsolationForestService $isolationForest;

    public function __construct(?IsolationForestService $isolationForest = null)
    {
        $this->isolationForest = $isolationForest ?? new IsolationForestService(
            numTrees: 100,
            maxSamples: 256,
            seed: 42
        );
    }

    /**
     * Menganalisis pembacaan meteran air dan mendeteksi anomali pemakaian
     * menggunakan Native PHP Isolation Forest (Liu, Ting & Zhou, 2008)
     * tanpa ketergantungan Python AI Engine (100% kompatibel dengan cPanel).
     *
     * @param int|string $pelangganId
     * @param float $meteranSebelum
     * @param float $meteranSesudah
     * @return array<string, mixed>
     */
    public function analyzeReading($pelangganId, float $meteranSebelum, float $meteranSesudah): array
    {
        // Ambil histori pemakaian 12 bulan terakhir dari database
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

        return $this->analyzeWithHistory($historyUsages, $meteranSebelum, $meteranSesudah);
    }

    /**
     * Evaluasi anomali dari array histori langsung (memudahkan pengujian unit & simulasi skripsi).
     *
     * @param array<int, float> $historyUsages
     * @return array<string, mixed>
     */
    public function analyzeWithHistory(array $historyUsages, float $meteranSebelum, float $meteranSesudah): array
    {
        $pemakaian = max(0.0, $meteranSesudah - $meteranSebelum);
        $validHistory = array_values(array_filter(array_map('floatval', $historyUsages), fn ($v) => $v >= 0));

        // 1. Validasi kritis: angka meteran mundur
        if ($meteranSesudah < $meteranSebelum) {
            $mean = !empty($validHistory) ? round(array_sum($validHistory) / count($validHistory), 2) : 0.0;

            return [
                'status' => 'TERINDIKASI_ANOMALI',
                'anomaly_score' => 1.00,
                'pemakaian_kubik' => round($pemakaian, 2),
                'rerata_historis' => $mean,
                'persentase_lonjakan' => 0.0,
                'catatan' => 'ANOMALI KRITIS: Angka meteran sesudah (' . $meteranSesudah . ') lebih kecil daripada meteran sebelum (' . $meteranSebelum . '). Harap periksa fisik meteran.',
                'engine' => 'validation_rule',
                'n_history' => count($validHistory),
            ];
        }

        // 2. Cold Start: pelanggan baru dengan histori < 2 bulan
        if (count($validHistory) < self::MIN_HISTORY_FOR_MODEL) {
            $isAnomaly = $pemakaian > self::DEFAULT_MAX_USAGE_M3;
            $anomalyScore = $isAnomaly ? 0.75 : 0.15;

            $catatan = $isAnomaly
                ? "PEMAKAIAN TINGGI (DATA TERBATAS): Pemakaian {$pemakaian} m³ melebihi ambang batas wajar pelanggan baru (" . self::DEFAULT_MAX_USAGE_M3 . " m³)."
                : "PEMAKAIAN NORMAL (DATA TERBATAS): Pemakaian {$pemakaian} m³ berada dalam batas wajar pelanggan baru.";

            return [
                'status' => $isAnomaly ? 'TERINDIKASI_ANOMALI' : 'NORMAL',
                'anomaly_score' => $anomalyScore,
                'pemakaian_kubik' => round($pemakaian, 2),
                'rerata_historis' => round($pemakaian, 2),
                'persentase_lonjakan' => 0.0,
                'catatan' => $catatan,
                'engine' => 'heuristic_coldstart',
                'n_history' => count($validHistory),
            ];
        }

        // 3. Statistik deskriptif histori (untuk konteks penjelasan & safety-net)
        $count = count($validHistory);
        $mean = array_sum($validHistory) / $count;

        $variance = 0.0;
        foreach ($validHistory as $val) {
            $variance += pow($val - $mean, 2);
        }
        $stdDev = sqrt($variance / max(1, $count - 1));
        $persentaseLonjakan = ($mean > 0) ? round((($pemakaian - $mean) / $mean) * 100, 1) : 0.0;

        // 4. Native PHP Isolation Forest (100 iTree, Liu, Ting & Zhou 2008)
        $ifResult = $this->isolationForest->score($validHistory, $pemakaian);
        $anomalyScore = $ifResult['score'];

        // Safety-net: lonjakan ekstrem > 3x rata-rata dan > 30 m³ selalu ditandai anomali
        $isExtremeSpike = ($mean > 0 && $pemakaian > (3 * $mean) && $pemakaian > 30);

        // Guard variasi kecil wajar (mis. histori sangat seragam 12-13 m³, pemakaian 14 m³ tetap wajar)
        $isWithinSmallTolerance = ($mean > 0 && abs($pemakaian - $mean) <= max(3.0, $mean * 0.25));

        $isAnomaly = $isExtremeSpike || ($anomalyScore >= self::ANOMALY_SCORE_THRESHOLD && !$isWithinSmallTolerance);
        $status = $isAnomaly ? 'TERINDIKASI_ANOMALI' : 'NORMAL';

        $catatan = $this->generateAIExplanation(
            $status,
            $pemakaian,
            $mean,
            $stdDev,
            $persentaseLonjakan,
            $anomalyScore
        );

        return [
            'status' => $status,
            'anomaly_score' => $anomalyScore,
            'pemakaian_kubik' => round($pemakaian, 2),
            'rerata_historis' => round($mean, 2),
            'persentase_lonjakan' => $persentaseLonjakan,
            'catatan' => $catatan,
            'engine' => 'isolation_forest_php',
            'n_history' => $count,
            'avg_path_length' => $ifResult['avg_path_length'],
        ];
    }

    /**
     * Menghasilkan penjelasan analisis anomali untuk petugas lapangan.
     * Default memakai rule-based instan (0 token, <1 ms). LLM opsional jika ANOMALY_USE_LLM=true.
     */
    protected function generateAIExplanation(
        string $status,
        float $pemakaian,
        float $mean,
        float $stdDev,
        float $persentaseLonjakan,
        float $anomalyScore
    ): string {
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
                                'content' => "Status: {$status}. Pemakaian: {$pemakaian} m³. Rata-rata: " . round($mean, 1) . " m³. Perubahan: {$persentaseLonjakan}%. Skor Isolation Forest: {$anomalyScore}.",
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
        }

        // Rule Engine instan (0 token, <1 ms)
        if ($status === 'TERINDIKASI_ANOMALI') {
            if ($pemakaian == 0.0 && $mean > 0) {
                return 'TERINDIKASI ANOMALI: Pemakaian bulan ini 0 m³ dibanding rata-rata historis (' . round($mean, 1) . ' m³). Periksa apakah rumah kosong, meteran macet, atau salah baca.';
            }
            if ($persentaseLonjakan < 0) {
                return "TERINDIKASI ANOMALI: Pemakaian {$pemakaian} m³ turun " . abs($persentaseLonjakan) . '% dari rata-rata historis (' . round($mean, 1) . ' m³). Mohon pastikan angka meteran terbaca benar dan meteran tidak macet.';
            }

            return "TERINDIKASI ANOMALI: Pemakaian {$pemakaian} m³ melonjak {$persentaseLonjakan}% dibanding rata-rata historis (" . round($mean, 1) . ' m³). Mohon verifikasi ulang angka meteran atau periksa potensi kebocoran pipa.';
        }

        return "PEMAKAIAN NORMAL: Pemakaian {$pemakaian} m³ sesuai pola historis pelanggan (rata-rata " . round($mean, 1) . ' m³, std ' . round($stdDev, 1) . ' m³).';
    }
}
