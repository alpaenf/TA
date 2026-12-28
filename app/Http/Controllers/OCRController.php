<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OCRController extends Controller
{
    /**
     * Endpoint utama untuk pembacaan angka meteran air via OCR.
     *
     * Strategi fallback:
     *   1. Google Gemini Vision (gemini-3.5-flash-lite -> gemini-3.8-flash)
     *   2. Groq Vision (qwen/qwen3.8-27b)
     *   3. Python AI Engine (OpenCV + EasyOCR) jika berjalan di server/lokal
     *   4. Frontend fallback ke Tesseract.js / input manual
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

        $geminiKey = config('services.ocr.gemini_api_key');
        $geminiModels = array_values(array_unique(array_filter(config('services.ocr.gemini_models', [
            'gemini-3.5-flash-lite',
            'gemini-3.8-flash',
        ]))));
        $geminiPrimary = array_shift($geminiModels);
        $geminiSlowFallbacks = $geminiModels;
        $groqKey = config('services.ocr.groq_api_key');
        $groqModels = array_values(array_unique(array_filter(config('services.ocr.groq_models', [
            'qwen/qwen3.8-27b',
        ]))));

        $prompt = "Sistem OCR pengenal angka meteran air (LXSG, Amico, Onda, Linflow, Itron, Sensus, Digital, dll).\n\n"
            . "TUGAS:\n"
            . "Temukan kotak counter odometer (deretan angka utama) di meteran air.\n"
            . "Baca SELURUH digit angka pada kotak counter tersebut dari kiri ke kanan secara utuh.\n\n"
            . "ATURAN PENTING:\n"
            . "1. Tipe 6 digit (5 hitam + 1 merah di paling kanan): JANGAN buang digit merah. Gabungkan semua 6 digit menjadi satu bilangan bulat tanpa koma (contoh [0][0][0][0][5][1] -> 51, [0][0][1][2][8][4] -> 1284).\n"
            . "2. Tipe 5 digit hitam murni: gabungkan semua 5 digit (contoh [0][0][1][2][8] -> 128).\n"
            . "3. Tipe digital/LCD: tulis deretan angka utama pada layar.\n"
            . "4. Abaikan nomor seri pabrik, merek meteran, tulisan m3, dan jarum bulat kecil.\n\n"
            . "FORMAT OUTPUT:\n"
            . "Keluarkan hanya JSON tanpa markdown: {\"value\": 1284}\n"
            . "Jika tidak terdeteksi angka: {\"value\": null}";

        $errors = [];

        // ── STRATEGI 1: Gemini Flash-Lite (tercepat ~2 detik) ────────────────
        if ($geminiKey && $geminiPrimary) {
            $result = $this->tryGeminiVision($geminiKey, $geminiPrimary, $prompt, $mimeType, $imageData, $errors, 8);
            if ($result !== null) {
                return response()->json($result);
            }
        }

        // ── STRATEGI 2: Groq Vision (qwen/qwen3.8-27b, cepat ~3 detik) ───────
        if ($groqKey) {
            foreach ($groqModels as $groqModel) {
                try {
                    $resp = Http::timeout(8)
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
                            'max_tokens' => 256,
                            'response_format' => ['type' => 'json_object'],
                        ]);

                    if ($resp->successful()) {
                        $rawText = trim((string) ($resp->json('choices.0.message.content') ?? ''));
                        Log::info('[OCR] Groq Vision Output', ['model' => $groqModel, 'raw' => $rawText]);

                        $value = $this->parseMeterValue($rawText);
                        if ($value !== null) {
                            return response()->json([
                                'success' => true,
                                'value' => $value,
                                'raw' => $rawText,
                                'confidence' => 97,
                                'engine' => $groqModel,
                            ]);
                        }
                        $errors[] = "{$groqModel}: respons kosong/tidak terbaca";
                    } else {
                        $status = $resp->status();
                        Log::warning("Groq Vision ({$groqModel}) HTTP error: {$status} - " . $resp->body());
                        $errors[] = "{$groqModel}: HTTP {$status}";
                    }
                } catch (\Throwable $e) {
                    Log::warning("Groq Vision ({$groqModel}) Exception: " . $e->getMessage());
                    $errors[] = "{$groqModel}: timeout/error";
                }
            }
        }

        // ── STRATEGI 3: Gemini fallback lebih berat (mis. gemini-3.8-flash) ──
        if ($geminiKey && !empty($geminiSlowFallbacks)) {
            foreach ($geminiSlowFallbacks as $fallbackModel) {
                $result = $this->tryGeminiVision($geminiKey, $fallbackModel, $prompt, $mimeType, $imageData, $errors, 15);
                if ($result !== null) {
                    return response()->json($result);
                }
            }
        }

        // ── STRATEGI 4: Python AI Engine (OpenCV + EasyOCR) ──────────────────
        $aiEngineUrl = rtrim((string) config('services.ocr.ai_engine_url', 'http://127.0.0.1:8001'), '/');

        try {
            $aiResp = Http::timeout(8)->post("{$aiEngineUrl}/predict/ocr", [
                'image' => $rawImage,
            ]);

            if ($aiResp->successful() && $aiResp->json('success')) {
                $value = $aiResp->json('value');
                $confidence = $aiResp->json('confidence', 0);
                $raw = $aiResp->json('raw', '');
                $engine = $aiResp->json('engine', 'easyocr+opencv');

                Log::info('[OCR] Python AI Engine berhasil', [
                    'value' => $value,
                    'confidence' => $confidence,
                    'engine' => $engine,
                ]);

                return response()->json([
                    'success' => true,
                    'value' => $value,
                    'confidence' => $confidence,
                    'raw' => $raw,
                    'engine' => $engine,
                ]);
            }

            Log::warning('[OCR] Python AI Engine response not successful', ['resp' => $aiResp->json()]);
        } catch (\Throwable $e) {
            Log::info('[OCR] Python AI Engine tidak merespon: ' . $e->getMessage());
        }

        Log::warning('[OCR] Semua engine backend gagal', ['errors' => $errors]);

        return response()->json([
            'success' => false,
            'message' => 'Angka meteran belum terbaca oleh server OCR. Mencoba pembacaan lokal atau silakan isi manual.',
            'details' => $errors,
        ], 422);
    }

    /**
     * Panggil satu model Google Gemini Vision.
     */
    private function tryGeminiVision(
        string $geminiKey,
        string $targetModel,
        string $prompt,
        string $mimeType,
        string $imageData,
        array &$errors,
        int $timeoutSeconds = 10
    ): ?array {
        try {
            $generationConfig = [
                'temperature' => 0.0,
                'maxOutputTokens' => 256,
                'responseMimeType' => 'application/json',
            ];

            // gemini-3.5-flash-lite mendukung MINIMAL; gemini-3.8-flash hanya LOW/MEDIUM/HIGH
            if (str_contains($targetModel, 'flash-lite')) {
                $generationConfig['thinkingConfig'] = ['thinkingLevel' => 'MINIMAL'];
            } elseif (str_starts_with($targetModel, 'gemini-3.8-flash')) {
                $generationConfig['thinkingConfig'] = ['thinkingLevel' => 'LOW'];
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
