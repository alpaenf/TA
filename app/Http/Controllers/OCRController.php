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
        $request->validate(['image' => 'required|string']);

        $rawImage = $request->input('image');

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
                'message' => 'Format gambar tidak valid (harus Base64).',
            ], 400);
        }

        // Cek cache berdasarkan hash gambar (hemat token saat klik scan ulang)
        $cacheKey = 'ocr_meter:' . hash('sha256', $imageData);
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

        // Prompt ringkas & tegas (hemat token input ~65% vs prompt panjang)
        $prompt = "Baca semua digit kotak odometer meteran air dari kiri ke kanan sebagai 1 bilangan bulat. "
            . "Jika ada digit merah di paling kanan, JANGAN dibuang, gabungkan utuh (contoh 00128+4 merah -> 1284). "
            . "Abaikan nomor seri, merek, m3, jarum kecil. "
            . "Balas HANYA JSON: {\"value\":1284} atau {\"value\":null}.";

        $errors = [];

        // ── STRATEGI 1: Gemini Flash-Lite (tercepat ~2 detik) ────────────────
        if (!empty($geminiKeys) && $geminiPrimary) {
            foreach ($geminiKeys as $idx => $geminiKey) {
                $result = $this->tryGeminiVision($geminiKey, $idx, $geminiPrimary, $prompt, $mimeType, $imageData, $errors, 8);
                if ($result !== null) {
                    $this->cachePut($cacheKey, $result, $cacheTtl);
                    return response()->json($result);
                }
            }
        }

        // ── STRATEGI 2: Groq Vision (qwen/qwen3.8-27b, cepat ~3 detik) ───────
        if (!empty($groqKeys)) {
            foreach ($groqModels as $groqModel) {
                foreach ($groqKeys as $idx => $groqKey) {
                    $result = $this->tryGroqVision($groqKey, $idx, $groqModel, $prompt, $mimeType, $imageData, $errors, 8);
                    if ($result !== null) {
                        $this->cachePut($cacheKey, $result, $cacheTtl);
                        return response()->json($result);
                    }
                }
            }
        }

        // ── STRATEGI 3: Gemini fallback lebih berat (mis. gemini-3.8-flash) ──
        if (!empty($geminiKeys) && !empty($geminiSlowFallbacks)) {
            foreach ($geminiSlowFallbacks as $fallbackModel) {
                foreach ($geminiKeys as $idx => $geminiKey) {
                    $result = $this->tryGeminiVision($geminiKey, $idx, $fallbackModel, $prompt, $mimeType, $imageData, $errors, 15);
                    if ($result !== null) {
                        $this->cachePut($cacheKey, $result, $cacheTtl);
                        return response()->json($result);
                    }
                }
            }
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

                    Log::info('[OCR] Python AI Engine berhasil', [
                        'value' => $result['value'],
                        'confidence' => $result['confidence'],
                        'engine' => $result['engine'],
                    ]);

                    $this->cachePut($cacheKey, $result, $cacheTtl);
                    return response()->json($result);
                }

                Log::warning('[OCR] Python AI Engine response not successful', ['resp' => $aiResp->json()]);
            } catch (\Throwable $e) {
                Log::info('[OCR] Python AI Engine tidak merespon: ' . $e->getMessage());
            }
        }

        Log::warning('[OCR] Semua engine backend gagal', ['errors' => $errors]);

        return response()->json([
            'success' => false,
            'message' => 'Angka meteran belum terbaca oleh server OCR. Mencoba pembacaan lokal atau silakan isi manual.',
            'details' => $errors,
        ], 422);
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
                'maxOutputTokens' => 128,
                'responseMimeType' => 'application/json',
            ];

            // gemini-3.5-flash-lite mendukung MINIMAL; gemini-3.8-flash hanya LOW/MEDIUM/HIGH
            if (str_contains($targetModel, 'flash-lite')) {
                $generationConfig['thinkingConfig'] = ['thinkingLevel' => 'MINIMAL'];
            } elseif (str_starts_with($targetModel, 'gemini-3.8-flash')) {
                $generationConfig['thinkingConfig'] = ['thinkingLevel' => 'LOW'];
                $generationConfig['maxOutputTokens'] = 256;
            }

            $resp = Http::timeout($timeoutSeconds)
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

                $value = $this->parseMeterValue($rawText);
                if ($value !== null) {
                    return [
                        'success' => true,
                        'value' => $value,
                        'raw' => $rawText,
                        'confidence' => 98,
                        'engine' => $targetModel,
                    ];
                }
                $errors[] = "{$targetModel}: respons kosong/tidak terbaca";
            } else {
                $status = $resp->status();
                if ($status === 429) {
                    $this->cachePut($cooldownKey, true, 120);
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
            $resp = Http::timeout($timeoutSeconds)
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
                    'max_tokens' => 128,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if ($resp->successful()) {
                $rawText = trim((string) ($resp->json('choices.0.message.content') ?? ''));
                Log::info('[OCR] Groq Vision Output', ['model' => $groqModel, 'raw' => $rawText]);

                $value = $this->parseMeterValue($rawText);
                if ($value !== null) {
                    return [
                        'success' => true,
                        'value' => $value,
                        'raw' => $rawText,
                        'confidence' => 97,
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
