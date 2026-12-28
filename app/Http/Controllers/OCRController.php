<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OCRController extends Controller
{
    /**
     * Endpoint utama untuk pembacaan angka meteran air via OCR.
     *
     * Optimasi hemat kuota & kecepatan:
     *   - Cache hasil berdasarkan hash gambar (scan ulang foto sama = 0 token)
     *   - Prompt ringkas (~55 token) + maxOutputTokens secukupnya
     *   - Cooldown otomatis saat HTTP 429 (tidak buang waktu/kuota ke model yang baru limit)
     *   - Mendukung multi-API-key dipisah koma di .env (key1,key2) untuk rotasi otomatis saat 429
     *   - Skip Python AI Engine jika AI_ENGINE_URL kosong (ideal di cPanel)
     */
    public function readMeter(Request $request)
    {
        $request->validate([
            'image' => 'required|string',
            'meteran_sebelum' => 'nullable|numeric|min:0',
        ]);

        $rawImage = $request->input('image');
        $meteranSebelum = $request->filled('meteran_sebelum')
            ? (float) $request->input('meteran_sebelum')
            : null;

        // Normalisasi: ekstrak base64 murni dari data-URI
        $imageData = $rawImage;
        $mimeType = 'image/jpeg';
        if (preg_match('/^data:image\/([a-zA-Z0-9.+-]+);base64,/', $rawImage, $type)) {
            $imageData = substr($rawImage, strpos($rawImage, ',') + 1);
            $mimeType = 'image/' . strtolower($type[1]);
        } elseif (str_contains($rawImage, ',')) {
            [, $imageData] = explode(',', $rawImage, 2);
        }

        if (str_starts_with($imageData, 'blob:') || str_starts_with($imageData, 'http')) {
            return response()->json([
                'success' => false,
                'reason' => 'invalid_image',
                'message' => 'Format gambar tidak valid (harus Base64).',
            ], 400);
        }

        // Cek cache berdasarkan hash gambar + mode digit merah (hemat token saat klik scan ulang)
        $includeRed = (bool) config('services.ocr.include_red_digits', true);
        $cacheKey = 'ocr_meter_v3:' . ($includeRed ? 'all:' : 'blk:') . hash('sha256', $imageData);
        $cacheTtl = max(60, (int) config('services.ocr.cache_ttl_seconds', 3600));
        if (!$request->boolean('force_refresh')) {
            $cached = $this->cacheGet($cacheKey);
            if (is_array($cached) && !empty($cached['success'])) {
                $cached['cached'] = true;
                return response()->json($cached);
            }
        }

        $geminiKeys = $this->parseApiKeys((string) config('services.ocr.gemini_api_key', ''));
        $geminiModels = array_values(array_unique(array_filter(config('services.ocr.gemini_models', [
            'gemini-3.5-flash-lite',
            'gemini-3.8-flash',
        ]))));
        $geminiPrimary = array_shift($geminiModels);
        $geminiSlowFallbacks = $geminiModels;

        $groqKeys = $this->parseApiKeys((string) config('services.ocr.groq_api_key', ''));
        $groqModels = array_values(array_unique(array_filter(config('services.ocr.groq_models', [
            'qwen/qwen3.8-27b',
        ]))));

        $startedAt = microtime(true);
        $primaryProvider = strtolower(trim((string) config('services.ocr.primary_provider', 'groq')));

        // Prompt sadar 7 kondisi fisik meteran (jarak jauh, buram, silau, miring/terbalik,
        // digit setengah berputar, pemisahan digit hitam/merah, dan pengecoh no seri/m3).
        $prompt = 'Baca tiap kotak digit di dalam jendela counter odometer meter air dari kiri ke kanan (pertahankan 0 di depan). '
            . 'Jika foto miring/terbalik, ikuti arah tegak label m3 di atas jendela angka. '
            . 'Pisahkan digit hitam (black) dan digit merah (red), lalu gabungkan di digits. '
            . 'Jika ada digit setengah berputar (transisi antar dua angka), baca angka yang sedang masuk dan set "half_rolled":true. '
            . 'Abaikan m3, m2, nomor seri, merek, dan jarum bulat. '
            . 'PENTING: Jika angka terlalu jauh/kecil, buram, tertutup silau/embun, atau tidak terbaca yakin, WAJIB balas {"clear":false,"digits":null} dan JANGAN menebak. '
            . 'Balas HANYA JSON: {"clear":true,"half_rolled":false,"black":"0014","red":"7","digits":"00147"} atau {"clear":false,"digits":null}.';

        $errors = [];
        $unreadableCount = 0;
        $suspectCandidate = null;

        $evaluateCandidate = function (?array $result) use ($meteranSebelum, &$unreadableCount, &$suspectCandidate, $cacheKey, $cacheTtl, $startedAt) {
            if ($result === null) {
                return null;
            }

            if (!empty($result['unreadable'])) {
                $unreadableCount++;
                return null;
            }

            $suspicious = $this->isSuspiciousReading($result['value'], $meteranSebelum);
            $halfRolled = !empty($result['half_rolled']);

            // Cek kewajaran terhadap meteran_sebelum atau digit setengah berputar:
            // eskalasi ke model Vision kedua untuk verifikasi silang sebelum diterima.
            if ($suspicious || $halfRolled) {
                if ($suspectCandidate === null) {
                    $result['needs_review'] = true;
                    $result['review_reason'] = $halfRolled
                        ? 'Terdeteksi angka setengah berputar (transisi). Mohon cocokkan kembali dengan meteran fisik.'
                        : 'Angka terbaca berbeda jauh dari bulan lalu. Mohon periksa kembali atau foto ulang lebih dekat.';
                    $suspectCandidate = $result;
                    return null;
                }

                if ($suspectCandidate['value'] === $result['value']) {
                    // Kedua model Vision independen sepakat pada angka yang sama
                    $result['needs_review'] = $halfRolled || $suspicious;
                    $result['review_reason'] = $halfRolled
                        ? 'Kedua mesin OCR sepakat, namun ada angka setengah berputar. Pastikan digit terakhir sesuai.'
                        : 'Kedua mesin OCR sepakat pada angka ini. Pastikan pembacaan fisik sudah benar.';
                    $result['cross_verified'] = true;
                    $result['elapsed_ms'] = (int) round((microtime(true) - $startedAt) * 1000);
                    $this->cachePut($cacheKey, $result, $cacheTtl);
                    return response()->json($result);
                }

                // Model kedua memberi angka wajar saat model pertama mencurigakan -> pilih yang wajar
                if (!$suspicious && !$halfRolled) {
                    $result['elapsed_ms'] = (int) round((microtime(true) - $startedAt) * 1000);
                    $this->cachePut($cacheKey, $result, $cacheTtl);
                    return response()->json($result);
                }

                return null;
            }

            $result['elapsed_ms'] = (int) round((microtime(true) - $startedAt) * 1000);
            $this->cachePut($cacheKey, $result, $cacheTtl);
            return response()->json($result);
        };

        $runGroq = function () use ($groqKeys, $groqModels, $prompt, $mimeType, $imageData, &$errors, $evaluateCandidate) {
            if (empty($groqKeys)) {
                return null;
            }
            foreach ($groqModels as $groqModel) {
                foreach ($groqKeys as $idx => $groqKey) {
                    $result = $this->tryGroqVision($groqKey, $idx, $groqModel, $prompt, $mimeType, $imageData, $errors, 6);
                    if ($resp = $evaluateCandidate($result)) {
                        return $resp;
                    }
                }
            }
            return null;
        };

        $runGeminiPrimary = function () use ($geminiKeys, $geminiPrimary, $prompt, $mimeType, $imageData, &$errors, $evaluateCandidate) {
            if (empty($geminiKeys) || !$geminiPrimary) {
                return null;
            }
            foreach ($geminiKeys as $idx => $geminiKey) {
                $result = $this->tryGeminiVision($geminiKey, $idx, $geminiPrimary, $prompt, $mimeType, $imageData, $errors, 8);
                if ($resp = $evaluateCandidate($result)) {
                    return $resp;
                }
            }
            return null;
        };

        // ── STRATEGI 1 & 2: Groq (~1,1 dtk) <-> Gemini Flash-Lite (eskalasi otomatis jika foto jauh/buram/mencurigakan) ──
        if ($primaryProvider === 'gemini') {
            if ($resp = $runGeminiPrimary()) {
                return $resp;
            }
            if ($resp = $runGroq()) {
                return $resp;
            }
        } else {
            if ($resp = $runGroq()) {
                return $resp;
            }
            if ($resp = $runGeminiPrimary()) {
                return $resp;
            }
        }

        // ── STRATEGI 3: Gemini fallback lebih kuat (gemini-3.8-flash) hanya jika belum 2 model sepakat buram ──
        if ($unreadableCount < 2 && !empty($geminiKeys) && !empty($geminiSlowFallbacks)) {
            foreach ($geminiSlowFallbacks as $fallbackModel) {
                foreach ($geminiKeys as $idx => $geminiKey) {
                    $result = $this->tryGeminiVision($geminiKey, $idx, $fallbackModel, $prompt, $mimeType, $imageData, $errors, 12);
                    if ($resp = $evaluateCandidate($result)) {
                        return $resp;
                    }
                }
            }
        }

        // Jika model Vision menyatakan tidak terbaca, lebih baik tolak dengan pesan jelas daripada mengisi angka ngaco.
        if ($unreadableCount > 0) {
            return response()->json([
                'success' => false,
                'reason' => 'unreadable',
                'message' => 'Angka meteran terlalu jauh, kecil, atau buram. Dekatkan kamera atau gunakan tombol Zoom (2x / 3x) lalu foto ulang.',
                'details' => $errors,
            ], 422);
        }

        if ($suspectCandidate !== null) {
            $suspectCandidate['confidence'] = 65;
            $suspectCandidate['needs_review'] = true;
            $suspectCandidate['elapsed_ms'] = (int) round((microtime(true) - $startedAt) * 1000);
            return response()->json($suspectCandidate);
        }

        // ── STRATEGI 4: Python AI Engine (hanya jika AI_ENGINE_URL diisi) ────
        $aiEngineUrl = rtrim(trim((string) config('services.ocr.ai_engine_url', '')), '/');
        if ($aiEngineUrl !== '') {
            try {
                $aiResp = Http::timeout(6)->post("{$aiEngineUrl}/predict/ocr", [
                    'image' => $rawImage,
                ]);

                if ($aiResp->successful() && $aiResp->json('success')) {
                    $result = [
                        'success' => true,
                        'value' => $aiResp->json('value'),
                        'confidence' => $aiResp->json('confidence', 0),
                        'raw' => $aiResp->json('raw', ''),
                        'engine' => $aiResp->json('engine', 'easyocr+opencv'),
                    ];

                    $this->cachePut($cacheKey, $result, $cacheTtl);
                    return response()->json($result);
                }
            } catch (\Throwable $e) {
                Log::info('[OCR] Python AI Engine tidak merespon: ' . $e->getMessage());
            }
        }

        Log::warning('[OCR] Semua engine backend gagal', ['errors' => $errors]);

        return response()->json([
            'success' => false,
            'reason' => 'engine_unavailable',
            'message' => 'Server OCR sedang sibuk. Mencoba pembacaan lokal atau silakan ketik angka secara manual.',
            'details' => $errors,
        ], 503);
    }

    /**
     * Panggil satu model Google Gemini Vision dengan cooldown otomatis saat 429.
     */
    private function tryGeminiVision(
        string $geminiKey,
        int $keyIndex,
        string $targetModel,
        string $prompt,
        string $mimeType,
        string $imageData,
        array &$errors,
        int $timeoutSeconds = 10
    ): ?array {
        $cooldownKey = "ocr_cooldown:gemini:{$targetModel}:{$keyIndex}";
        if ($this->cacheHas($cooldownKey)) {
            $errors[] = "{$targetModel}#{$keyIndex}: cooldown 429";
            return null;
        }

        try {
            $generationConfig = [
                'temperature' => 0.0,
                'maxOutputTokens' => 112,
                'responseMimeType' => 'application/json',
            ];

            // gemini-3.5-flash-lite mendukung MINIMAL; gemini-3.8-flash hanya LOW/MEDIUM/HIGH
            if (str_contains($targetModel, 'flash-lite')) {
                $generationConfig['thinkingConfig'] = ['thinkingLevel' => 'MINIMAL'];
            } elseif (str_starts_with($targetModel, 'gemini-3.8-flash')) {
                $generationConfig['thinkingConfig'] = ['thinkingLevel' => 'LOW'];
                $generationConfig['maxOutputTokens'] = 256;
            }

            $resp = Http::connectTimeout(3)
                ->timeout($timeoutSeconds)
                ->withHeaders([
                    'x-goog-api-key' => $geminiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$targetModel}:generateContent",
                    [
                        'contents' => [[
                            'parts' => [
                                ['text' => $prompt],
                                ['inline_data' => ['mime_type' => $mimeType, 'data' => $imageData]],
                            ],
                        ]],
                        'generationConfig' => $generationConfig,
                    ]
                );

            if ($resp->successful()) {
                $parts = $resp->json('candidates.0.content.parts', []);
                $rawText = $this->extractGeminiText($parts);
                Log::info("[OCR] Gemini ({$targetModel}) JSON Output", ['raw' => $rawText]);

                $parsed = $this->parseMeterPayload($rawText);
                if ($parsed !== null) {
                    if (!empty($parsed['unreadable'])) {
                        $errors[] = "{$targetModel}: gambar terlalu jauh/buram";
                        return ['unreadable' => true, 'engine' => $targetModel];
                    }
                    return [
                        'success' => true,
                        'value' => $parsed['value'],
                        'raw_digits' => $parsed['digits'],
                        'black_digits' => $parsed['black'],
                        'red_digits' => $parsed['red'],
                        'half_rolled' => !empty($parsed['half_rolled']),
                        'raw' => $rawText,
                        'confidence' => !empty($parsed['half_rolled']) ? 84 : 98,
                        'engine' => $targetModel,
                    ];
                }
                $errors[] = "{$targetModel}: respons kosong/tidak terbaca";
            } else {
                $status = $resp->status();
                if ($status === 429) {
                    $this->cachePut($cooldownKey, true, 120);
                } elseif ($status === 503) {
                    $this->cachePut($cooldownKey, true, 30);
                }
                Log::warning("Gemini ({$targetModel}) HTTP error: {$status} - " . $resp->body());
                $errors[] = "{$targetModel}: HTTP {$status}";
            }
        } catch (\Throwable $e) {
            Log::warning("Gemini ({$targetModel}) Exception: " . $e->getMessage());
            $errors[] = "{$targetModel}: timeout/error";
        }

        return null;
    }

    /**
     * Panggil satu model Groq Vision dengan cooldown otomatis saat 429.
     */
    private function tryGroqVision(
        string $groqKey,
        int $keyIndex,
        string $groqModel,
        string $prompt,
        string $mimeType,
        string $imageData,
        array &$errors,
        int $timeoutSeconds = 8
    ): ?array {
        $cooldownKey = "ocr_cooldown:groq:{$groqModel}:{$keyIndex}";
        if ($this->cacheHas($cooldownKey)) {
            $errors[] = "{$groqModel}#{$keyIndex}: cooldown 429";
            return null;
        }

        try {
            $resp = Http::connectTimeout(3)
                ->timeout($timeoutSeconds)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $groqKey,
                    'Content-Type' => 'application/json',
                ])
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => $groqModel,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => [
                                ['type' => 'text', 'text' => $prompt],
                                [
                                    'type' => 'image_url',
                                    'image_url' => ['url' => "data:{$mimeType};base64,{$imageData}"],
                                ],
                            ],
                        ],
                    ],
                    'temperature' => 0,
                    'max_tokens' => 96,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if ($resp->successful()) {
                $rawText = trim((string) ($resp->json('choices.0.message.content') ?? ''));
                Log::info('[OCR] Groq Vision Output', ['model' => $groqModel, 'raw' => $rawText]);

                $parsed = $this->parseMeterPayload($rawText);
                if ($parsed !== null) {
                    if (!empty($parsed['unreadable'])) {
                        $errors[] = "{$groqModel}: gambar terlalu jauh/buram";
                        return ['unreadable' => true, 'engine' => $groqModel];
                    }
                    return [
                        'success' => true,
                        'value' => $parsed['value'],
                        'raw_digits' => $parsed['digits'],
                        'black_digits' => $parsed['black'],
                        'red_digits' => $parsed['red'],
                        'half_rolled' => !empty($parsed['half_rolled']),
                        'raw' => $rawText,
                        'confidence' => !empty($parsed['half_rolled']) ? 82 : 97,
                        'engine' => $groqModel,
                    ];
                }
                $errors[] = "{$groqModel}: respons kosong/tidak terbaca";
            } else {
                $status = $resp->status();
                if ($status === 429) {
                    $this->cachePut($cooldownKey, true, 120);
                }
                Log::warning("Groq Vision ({$groqModel}) HTTP error: {$status} - " . $resp->body());
                $errors[] = "{$groqModel}: HTTP {$status}";
            }
        } catch (\Throwable $e) {
            Log::warning("Groq Vision ({$groqModel}) Exception: " . $e->getMessage());
            $errors[] = "{$groqModel}: timeout/error";
        }

        return null;
    }

    /**
     * File-cache helper aman agar OCR tidak bergantung pada koneksi database cache.
     */
    private function cacheGet(string $key): mixed
    {
        try {
            return Cache::store('file')->get($key);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function cacheHas(string $key): bool
    {
        try {
            return Cache::store('file')->has($key);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function cachePut(string $key, mixed $value, int $ttlSeconds): void
    {
        try {
            Cache::store('file')->put($key, $value, $ttlSeconds);
        } catch (\Throwable $e) {
            // Abaikan error tulis cache agar OCR tetap mengembalikan hasil
        }
    }

    /**
     * Pecah string API key tunggal atau multi-key (dipisah koma) menjadi array bersih.
     */
    private function parseApiKeys(string $rawKeys): array
    {
        if (trim($rawKeys) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $rawKeys))));
    }

    /**
     * Ambil teks respons non-thought dari array parts Gemini.
     */
    private function extractGeminiText(array $parts): string
    {
        $texts = [];
        foreach ($parts as $part) {
            if (!is_array($part) || !empty($part['thought'])) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text'])) {
                $texts[] = $part['text'];
            }
        }

        return trim(implode("\n", $texts));
    }

    /**
     * Parse payload JSON terstruktur {"black":"002","red":"20","digits":"00220"}
     * atau format legacy {"value": 220}, sekaligus cross-check agar tidak ada digit ganda.
     */
    private function parseMeterPayload(string $rawText): ?array
    {
        if ($rawText === '') {
            return null;
        }

        $includeRed = (bool) config('services.ocr.include_red_digits', true);
        $clean = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $rawText));
        $json = json_decode($clean, true);

        if (is_array($json)) {
            if (array_key_exists('clear', $json) && $json['clear'] === false) {
                return ['unreadable' => true];
            }

            if (array_key_exists('digits', $json) && $json['digits'] === null && empty($json['black']) && empty($json['red'])) {
                return ['unreadable' => true];
            }

            $halfRolled = !empty($json['half_rolled']);

            $black = isset($json['black']) && $json['black'] !== null
                ? preg_replace('/[^\d]/', '', (string) $json['black'])
                : '';
            $red = isset($json['red']) && $json['red'] !== null
                ? preg_replace('/[^\d]/', '', (string) $json['red'])
                : '';
            $digits = isset($json['digits']) && $json['digits'] !== null
                ? preg_replace('/[^\d]/', '', (string) $json['digits'])
                : '';

            // Utamakan hasil penggabungan kotak black + red (lebih tahan salah hitung digit berulang)
            $combined = $black . $red;
            if ($combined !== '' && strlen($combined) <= 7) {
                $selected = $includeRed ? $combined : ($black !== '' ? $black : $combined);
                $val = (int) $selected;
                if ($val >= 0 && $val <= 999999) {
                    return [
                        'value' => $val,
                        'digits' => $combined,
                        'black' => $black,
                        'red' => $red,
                        'half_rolled' => $halfRolled,
                    ];
                }
            }

            if ($digits !== '' && strlen($digits) <= 7) {
                $val = (int) $digits;
                if ($val >= 0 && $val <= 999999) {
                    return [
                        'value' => $val,
                        'digits' => $digits,
                        'black' => $black,
                        'red' => $red,
                        'half_rolled' => $halfRolled,
                    ];
                }
            }

            if (array_key_exists('value', $json) && $json['value'] !== null && $json['value'] !== '') {
                $valDigits = preg_replace('/[^\d]/', '', (string) $json['value']);
                if ($valDigits !== '' && strlen($valDigits) <= 6) {
                    $val = (int) $valDigits;
                    if ($val >= 0 && $val <= 999999) {
                        return [
                            'value' => $val,
                            'digits' => $valDigits,
                            'black' => '',
                            'red' => '',
                        ];
                    }
                }
            }

            return null;
        }

        $val = $this->parseMeterValue($clean);
        if ($val === null) {
            return null;
        }

        return [
            'value' => $val,
            'digits' => (string) $val,
            'black' => '',
            'red' => '',
        ];
    }

    /**
     * Deteksi pembacaan yang patut diverifikasi silang ke model kedua
     * (mis. angka lebih kecil dari meteran bulan lalu atau lonjakan tak wajar > 1000 m³).
     */
    private function isSuspiciousReading(int $value, ?float $meteranSebelum): bool
    {
        if ($meteranSebelum === null || $meteranSebelum <= 0) {
            return false;
        }

        if ($value < $meteranSebelum) {
            return true;
        }

        if (($value - $meteranSebelum) > 1000) {
            return true;
        }

        return false;
    }

    /**
     * Parse nilai integer meteran (0..999999) dari string JSON atau teks bebas.
     */
    private function parseMeterValue(string $rawText): ?int
    {
        if ($rawText === '') {
            return null;
        }

        $clean = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $rawText));
        $json = json_decode($clean, true);

        if (is_array($json) && array_key_exists('value', $json)) {
            if ($json['value'] === null || $json['value'] === '') {
                return null;
            }
            $digits = preg_replace('/[^\d]/', '', (string) $json['value']);
            if ($digits === '') {
                return null;
            }
            $val = (int) $digits;
            return ($val >= 0 && $val <= 999999) ? $val : null;
        }

        $digitsOnly = preg_replace('/[^\d]/', '', $clean);
        if ($digitsOnly === '' || strlen($digitsOnly) > 6) {
            return null;
        }

        $val = (int) $digitsOnly;
        return ($val >= 0 && $val <= 999999) ? $val : null;
    }
}
