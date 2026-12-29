<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\TagihanBulanan;
use App\Models\InformasiTarif;
use App\Services\AnomalyDetectionService;
use App\Helpers\WilayahHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;

class QRScannerController extends Controller
{
    /**
     * Tampilkan halaman scan QR code
     */
    public function index()
    {
        return Inertia::render('QRScanner/Index');
    }
    
    /**
     * Proses hasil scan QR code dan ambil data pelanggan
     */
    public function scan(Request $request)
    {
        $request->validate([
            'id_pelanggan' => 'required|string',
        ]);

        $rawInput = trim((string) $request->id_pelanggan);
        $candidateId = $rawInput;

        // Jika QR berisi URL (mis. /pembayaran/PLG001 atau ?id_pelanggan=PLG001), ekstrak segmen ID-nya
        if (preg_match('/^https?:\/\//i', $rawInput)) {
            $parsedUrl = parse_url($rawInput);
            if (!empty($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $queryParams);
                if (!empty($queryParams['id_pelanggan'])) {
                    $candidateId = trim((string) $queryParams['id_pelanggan']);
                }
            }
            if ($candidateId === $rawInput && !empty($parsedUrl['path'])) {
                $segments = array_values(array_filter(explode('/', $parsedUrl['path'])));
                if (!empty($segments)) {
                    $candidateId = trim((string) end($segments));
                }
            }
        }

        $pelanggan = Pelanggan::where('id_pelanggan', $candidateId)->first();

        // Fallback pencocokan case-insensitive atau berdasarkan primary key numerik bila perlu
        if (!$pelanggan && $candidateId !== '') {
            $pelanggan = Pelanggan::whereRaw('LOWER(TRIM(id_pelanggan)) = ?', [mb_strtolower($candidateId)])->first();
        }
        
        if (!$pelanggan) {
            // Log scan attempt yang gagal
            \Log::info('QR Scan Failed', [
                'id_pelanggan' => $rawInput,
                'candidate_id' => $candidateId,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Pelanggan tidak ditemukan.',
            ], 404);
        }
        
        // VALIDASI WILAYAH untuk Penarik
        $user = auth()->user();
        if ($user && $user->isPenarik() && $user->hasWilayah()) {
            // DEBUG: Log detail perbandingan wilayah
            \Log::debug('QR Scan - Wilayah Comparison Debug', [
                'user_id' => $user->id,
                'user_wilayah_raw' => $user->wilayah,
                'user_wilayah_method' => $user->getWilayah(),
                'user_wilayah_normalized' => WilayahHelper::normalize($user->getWilayah()),
                'pelanggan_id' => $pelanggan->id_pelanggan,
                'pelanggan_wilayah_raw' => $pelanggan->wilayah,
                'pelanggan_wilayah_normalized' => WilayahHelper::normalize($pelanggan->wilayah),
                'comparison_result' => (WilayahHelper::normalize($pelanggan->wilayah) === WilayahHelper::normalize($user->getWilayah())),
            ]);
            
            // Penarik hanya bisa scan pelanggan di wilayahnya
            // FIX: Gunakan WilayahHelper untuk normalisasi (handle underscore, multiple spaces, case-insensitive)
            $userWilayah = WilayahHelper::normalize($user->getWilayah());
            $pelangganWilayah = WilayahHelper::normalize($pelanggan->wilayah);
            
            if ($pelangganWilayah !== $userWilayah) {
                \Log::warning('QR Scan - Unauthorized Wilayah Access', [
                    'user_id' => $user->id,
                    'user_wilayah' => $user->getWilayah(),
                    'pelanggan_id' => $pelanggan->id_pelanggan,
                    'pelanggan_wilayah' => $pelanggan->wilayah,
                    'ip' => $request->ip(),
                    'timestamp' => now(),
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke pelanggan dari wilayah ' . ($pelanggan->wilayah ?? 'ini') . '. Anda hanya dapat mengakses pelanggan di wilayah ' . $user->getWilayah() . '.',
                ], 403);
            }
        }
        
        // Log scan yang berhasil untuk audit trail
        \Log::info('QR Scan Success', [
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'nama_pelanggan' => $pelanggan->nama_pelanggan,
            'ip' => $request->ip(),
            'user_id' => auth()->id(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now(),
        ]);
        
        // Ambil tagihan terbaru
        $tagihanTerbaru = TagihanBulanan::where('pelanggan_id', $pelanggan->id)
            ->orderBy('bulan', 'desc')
            ->first();
        
        // Ambil informasi tarif aktif berdasarkan kategori
        $tarifPemakaian = InformasiTarif::where('is_active', true)
            ->where('kategori', 'tarif')
            ->first();
        $biayaAbunemenData = InformasiTarif::where('is_active', true)
            ->where('kategori', 'biaya')
            ->first();
        
        return response()->json([
            'success' => true,
            'pelanggan' => [
                'id' => $pelanggan->id,
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'nama_pelanggan' => $pelanggan->nama_pelanggan,
                'no_whatsapp' => $pelanggan->no_whatsapp,
                'rt' => $pelanggan->rt,
                'rw' => $pelanggan->rw,
                'kategori' => $pelanggan->kategori,
                'wilayah' => $pelanggan->wilayah,
                'status_aktif' => $pelanggan->status_aktif,
            ],
            'tagihan_terbaru' => $tagihanTerbaru ? [
                'bulan' => $tagihanTerbaru->bulan,
                'meteran_sebelum' => $tagihanTerbaru->meteran_sebelum,
                'meteran_sesudah' => $tagihanTerbaru->meteran_sesudah,
                'pemakaian_kubik' => $tagihanTerbaru->pemakaian_kubik,
                'total_tagihan' => $tagihanTerbaru->total_tagihan,
                'status_bayar' => $tagihanTerbaru->status_bayar,
            ] : null,
            'tarif_aktif' => [
                'tarif_per_kubik' => $tarifPemakaian ? (float)$tarifPemakaian->harga : 2000,
                'biaya_abunemen' => $biayaAbunemenData ? (float)$biayaAbunemenData->harga : 3000,
                'minimal_pemakaian' => 10,
            ],
        ]);
    }
    
    /**
     * Tampilkan form input meteran untuk pelanggan
     */
    public function inputMeteran($id)
    {
        $pelanggan = Pelanggan::findOrFail($id);
        
        // VALIDASI WILAYAH untuk Penarik
        $user = auth()->user();
        if ($user && $user->isPenarik() && $user->hasWilayah()) {
            // FIX: Gunakan WilayahHelper untuk normalisasi (handle underscore, multiple spaces, case-insensitive)
            $userWilayah = WilayahHelper::normalize($user->getWilayah());
            $pelangganWilayah = WilayahHelper::normalize($pelanggan->wilayah);
            
            if ($pelangganWilayah !== $userWilayah) {
                abort(403, 'Anda tidak memiliki akses ke pelanggan dari wilayah ' . ($pelanggan->wilayah ?? 'ini'));
            }
        }
        
        // Ambil tagihan terbaru
        $tagihanTerbaru = TagihanBulanan::where('pelanggan_id', $pelanggan->id)
            ->orderBy('bulan', 'desc')
            ->first();
        
        // Ambil informasi tarif aktif berdasarkan kategori
        $tarifPemakaian = InformasiTarif::where('is_active', true)
            ->where('kategori', 'tarif')
            ->first();
        $biayaAbunemenData = InformasiTarif::where('is_active', true)
            ->where('kategori', 'biaya')
            ->first();
        
        return Inertia::render('QRScanner/InputMeteran', [
            'pelanggan' => [
                'id' => $pelanggan->id,
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'nama_pelanggan' => $pelanggan->nama_pelanggan,
                'no_whatsapp' => $pelanggan->no_whatsapp,
                'rt' => $pelanggan->rt,
                'rw' => $pelanggan->rw,
                'kategori' => $pelanggan->kategori,
                'wilayah' => $pelanggan->wilayah,
                'status_aktif' => $pelanggan->status_aktif,
            ],
            'tagihan_terbaru' => $tagihanTerbaru ? [
                'id' => $tagihanTerbaru->id,
                'bulan' => $tagihanTerbaru->bulan,
                'meteran_sebelum' => $tagihanTerbaru->meteran_sebelum,
                'meteran_sesudah' => $tagihanTerbaru->meteran_sesudah,
                'pemakaian_kubik' => $tagihanTerbaru->pemakaian_kubik,
                'total_tagihan' => $tagihanTerbaru->total_tagihan,
                'status_bayar' => $tagihanTerbaru->status_bayar,
            ] : null,
            'tarif_aktif' => [
                'tarif_per_kubik' => $tarifPemakaian ? (float)$tarifPemakaian->harga : 2000,
                'biaya_abunemen' => $biayaAbunemenData ? (float)$biayaAbunemenData->harga : 3000,
                'minimal_pemakaian' => 10,
            ],
        ]);
    }
    
    /**
     * Endpoint API real-time untuk validasi anomali AI berdasarkan histori pelanggan
     */
    public function checkAnomaly(Request $request, AnomalyDetectionService $anomalyService)
    {
        $request->validate([
            'pelanggan_id' => 'required|exists:pelanggan,id',
            'meteran_sebelum' => 'required|numeric',
            'meteran_sesudah' => 'required|numeric',
        ]);

        $analysis = $anomalyService->analyzeReading(
            $request->pelanggan_id,
            (float) $request->meteran_sebelum,
            (float) $request->meteran_sesudah
        );

        return response()->json([
            'success' => true,
            'data' => $analysis,
        ]);
    }

    /**
     * Simpan data meteran baru
     */
    public function storeMeteran(Request $request, AnomalyDetectionService $anomalyService)
    {
        $request->validate([
            'pelanggan_id' => 'required|exists:pelanggan,id',
            'meteran_sesudah' => 'required|numeric|min:0',
            'bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'ada_abunemen' => 'nullable|boolean',
            'foto_meteran' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:5120',
            'ocr_confidence' => 'nullable|numeric',
            'ocr_raw_value' => 'nullable|numeric|min:0',
            'ocr_engine' => 'nullable|string|max:100',
            'ocr_elapsed_ms' => 'nullable|integer|min:0|max:600000',
            'keterangan' => 'nullable|string',
        ]);
        
        DB::beginTransaction();
        
        try {
            $pelanggan = Pelanggan::findOrFail($request->pelanggan_id);
            
            // VALIDASI WILAYAH untuk Penarik
            $user = auth()->user();
            if ($user && $user->isPenarik() && $user->hasWilayah()) {
                $userWilayah = WilayahHelper::normalize($user->getWilayah());
                $pelangganWilayah = WilayahHelper::normalize($pelanggan->wilayah);
                
                if ($pelangganWilayah !== $userWilayah) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses ke pelanggan dari wilayah ' . ($pelanggan->wilayah ?? 'ini'),
                    ], 403);
                }
            }
            
            // Ambil informasi tarif aktif berdasarkan kategori
            $tarifPemakaian = InformasiTarif::where('is_active', true)
                ->where('kategori', 'tarif')
                ->first();
            $biayaAbunemenData = InformasiTarif::where('is_active', true)
                ->where('kategori', 'biaya')
                ->first();
            
            $tarifPerKubik = $tarifPemakaian ? (float)$tarifPemakaian->harga : 2000;
            $biayaAbunemen = $biayaAbunemenData ? (float)$biayaAbunemenData->harga : 3000;
            $minimalPemakaian = 10;
            $adaAbunemen = $request->boolean('ada_abunemen', true);
            $fotoMeteranPath = $request->hasFile('foto_meteran')
                ? $request->file('foto_meteran')->store('foto-meteran', 'public')
                : null;
            $fotoTagihanColumn = $this->resolveTagihanFotoColumn();
            
            if (!$tarifPerKubik || $tarifPerKubik <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tarif tidak valid. Silakan hubungi administrator untuk mengatur tarif terlebih dahulu.',
                ], 422);
            }

            // Cek apakah tagihan untuk bulan ini sudah ada
            $existingTagihan = TagihanBulanan::where('pelanggan_id', $pelanggan->id)
                ->where('bulan', $request->bulan)
                ->first();

            if ($existingTagihan) {
                if ($existingTagihan->status_bayar === 'Lunas') {
                    return response()->json([
                        'success' => false,
                        'message' => "Tagihan untuk bulan {$request->bulan} sudah LUNAS dan tidak dapat diubah.",
                    ], 422);
                }

                $meteranSebelum = $existingTagihan->meteran_sebelum;
                $pemakaianKubik = $request->meteran_sesudah - $meteranSebelum;
                $pemakaianDitagih = max($pemakaianKubik, $minimalPemakaian);
                $totalTagihan = ($pemakaianDitagih * $tarifPerKubik) + ($adaAbunemen ? $biayaAbunemen : 0);

                // AI Anomaly Detection Analysis
                $anomalyAnalysis = $anomalyService->analyzeReading($pelanggan->id, (float)$meteranSebelum, (float)$request->meteran_sesudah);

                $updateData = [
                    'meteran_sesudah' => $request->meteran_sesudah,
                    'pemakaian_kubik' => $pemakaianKubik,
                    'tarif_per_kubik' => $tarifPerKubik,
                    'ada_abunemen' => $adaAbunemen,
                    'biaya_abunemen' => $adaAbunemen ? $biayaAbunemen : 0,
                    'total_tagihan' => $totalTagihan,
                    'keterangan' => $request->keterangan,
                    'ocr_confidence' => $request->input('ocr_confidence'),
                    'anomaly_score' => $anomalyAnalysis['anomaly_score'] ?? 0.0,
                    'status_validasi' => $anomalyAnalysis['status'] ?? 'NORMAL',
                    'catatan_anomali' => $anomalyAnalysis['catatan'] ?? null,
                ];

                if ($fotoMeteranPath && $fotoTagihanColumn) {
                    $updateData[$fotoTagihanColumn] = $fotoMeteranPath;
                }

                $existingTagihan->update($updateData);
                $tagihan = $existingTagihan;
                $message = 'Data tagihan berhasil diperbarui.';

            } else {
                $tagihanTerakhir = TagihanBulanan::where('pelanggan_id', $pelanggan->id)
                    ->where('bulan', '<', $request->bulan)
                    ->orderBy('bulan', 'desc')
                    ->first();
                
                $meteranSebelum = $tagihanTerakhir ? $tagihanTerakhir->meteran_sesudah : 0;
                
                if ($request->meteran_sesudah < $meteranSebelum) {
                    return response()->json([
                        'success' => false,
                        'message' => "Meteran sesudah ({$request->meteran_sesudah}) tidak boleh lebih kecil dari meteran sebelum ({$meteranSebelum}).",
                    ], 422);
                }

                $pemakaianKubik = $request->meteran_sesudah - $meteranSebelum;
                $pemakaianDitagih = max($pemakaianKubik, $minimalPemakaian);
                $totalTagihan = ($pemakaianDitagih * $tarifPerKubik) + ($adaAbunemen ? $biayaAbunemen : 0);
                
                // AI Anomaly Detection Analysis
                $anomalyAnalysis = $anomalyService->analyzeReading($pelanggan->id, (float)$meteranSebelum, (float)$request->meteran_sesudah);

                $createData = [
                    'pelanggan_id' => $pelanggan->id,
                    'bulan' => $request->bulan,
                    'meteran_sebelum' => $meteranSebelum,
                    'meteran_sesudah' => $request->meteran_sesudah,
                    'pemakaian_kubik' => $pemakaianKubik,
                    'tarif_per_kubik' => $tarifPerKubik,
                    'ada_abunemen' => $adaAbunemen,
                    'biaya_abunemen' => $adaAbunemen ? $biayaAbunemen : 0,
                    'total_tagihan' => $totalTagihan,
                    'status_bayar' => 'BELUM_BAYAR',
                    'keterangan' => $request->keterangan,
                    'ocr_confidence' => $request->input('ocr_confidence'),
                    'anomaly_score' => $anomalyAnalysis['anomaly_score'] ?? 0.0,
                    'status_validasi' => $anomalyAnalysis['status'] ?? 'NORMAL',
                    'catatan_anomali' => $anomalyAnalysis['catatan'] ?? null,
                ];

                if ($fotoMeteranPath && $fotoTagihanColumn) {
                    $createData[$fotoTagihanColumn] = $fotoMeteranPath;
                }

                $tagihan = TagihanBulanan::create($createData);
                $message = 'Data meteran berhasil disimpan.';
            }
            
            DB::commit();

            $this->logOcrEvaluation($pelanggan, $tagihan, $request);
            
            $fotoPath = $tagihan->foto_meteran ?? $tagihan->bukti_transfer ?? null;

            return response()->json([
                'success' => true,
                'message' => $message,
                'tagihan' => [
                    'id' => $tagihan->id,
                    'bulan' => $tagihan->bulan,
                    'meteran_sebelum' => $tagihan->meteran_sebelum,
                    'meteran_sesudah' => $tagihan->meteran_sesudah,
                    'pemakaian_kubik' => $tagihan->pemakaian_kubik,
                    'total_tagihan' => $tagihan->total_tagihan,
                    'ada_abunemen' => (bool) $tagihan->ada_abunemen,
                    'biaya_abunemen' => $tagihan->biaya_abunemen,
                    'foto_meteran_url' => $fotoPath ? asset('storage/' . $fotoPath) : null,
                ],
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    /**
     * Download QR code untuk pelanggan sebagai PDF
     */
    public function downloadQR($id)
    {
        $pelanggan = Pelanggan::findOrFail($id);
        
        // Validasi akses wilayah untuk penarik
        $user = auth()->user();
        if ($user && $user->isPenarik() && $user->hasWilayah()) {
            // FIX: Gunakan WilayahHelper untuk normalisasi (handle underscore, multiple spaces, case-insensitive)
            $userWilayah = WilayahHelper::normalize($user->getWilayah());
            $pelangganWilayah = WilayahHelper::normalize($pelanggan->wilayah);
            
            if ($pelangganWilayah !== $userWilayah) {
                Log::warning('Penarik mencoba download QR dari wilayah lain', [
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'user_wilayah' => $user->getWilayah(),
                    'pelanggan_id' => $pelanggan->id_pelanggan,
                    'pelanggan_wilayah' => $pelanggan->wilayah,
                    'timestamp' => now(),
                ]);
                
                abort(403, 'Anda tidak memiliki akses untuk download QR code pelanggan dari wilayah ' . ucfirst($pelanggan->wilayah) . '. Anda hanya dapat mengakses wilayah ' . ucfirst($user->getWilayah()) . '.');
            }
        }
        
        // Generate QR code as SVG
        $qrCodeSvg = QrCode::format('svg')
            ->size(300)
            ->errorCorrection('H')
            ->generate($pelanggan->id_pelanggan);
        
        $qrCodeBase64 = base64_encode($qrCodeSvg);
        
        $data = [
            'pelanggan' => $pelanggan,
            'qr_code' => 'data:image/svg+xml;base64,' . $qrCodeBase64,
        ];
        
        $pdf = Pdf::loadView('pdf.qr-code-single', $data)
            ->setPaper('a4', 'portrait');
        
        return $pdf->download('QR-' . $pelanggan->id_pelanggan . '.pdf');
    }
    
    /**
     * Download QR code untuk pelanggan sebagai gambar SVG
     */
    public function downloadQRImage($id)
    {
        $pelanggan = Pelanggan::findOrFail($id);
        
        // Validasi akses wilayah untuk penarik
        $user = auth()->user();
        if ($user && $user->isPenarik() && $user->hasWilayah()) {
            // FIX: Gunakan WilayahHelper untuk normalisasi (handle underscore, multiple spaces, case-insensitive)
            $userWilayah = WilayahHelper::normalize($user->getWilayah());
            $pelangganWilayah = WilayahHelper::normalize($pelanggan->wilayah);
            
            if ($pelangganWilayah !== $userWilayah) {
                Log::warning('Penarik mencoba download QR image dari wilayah lain', [
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'user_wilayah' => $user->getWilayah(),
                    'pelanggan_id' => $pelanggan->id_pelanggan,
                    'pelanggan_wilayah' => $pelanggan->wilayah,
                    'timestamp' => now(),
                ]);
                
                abort(403, 'Anda tidak memiliki akses untuk download QR code pelanggan dari wilayah ' . ucfirst($pelanggan->wilayah) . '. Anda hanya dapat mengakses wilayah ' . ucfirst($user->getWilayah()) . '.');
            }
        }
        
        // Generate QR code as SVG
        $qrCode = QrCode::format('svg')
            ->size(400)
            ->errorCorrection('H')
            ->generate($pelanggan->id_pelanggan);
        
        return response($qrCode)
            ->header('Content-Type', 'image/svg+xml')
            ->header('Content-Disposition', 'attachment; filename="QR-' . $pelanggan->id_pelanggan . '.svg"');
    }
    /**
     * Get meteran terakhir sebelum bulan tertentu
     */
    public function getLastMeteran($pelangganId, $bulan)
    {
        $pelanggan = Pelanggan::findOrFail($pelangganId);
        
        // VALIDASI WILAYAH untuk Penarik
        $user = auth()->user();
        if ($user && $user->isPenarik() && $user->hasWilayah()) {
            // FIX: Gunakan WilayahHelper untuk normalisasi (handle underscore, multiple spaces, case-insensitive)
            $userWilayah = WilayahHelper::normalize($user->getWilayah());
            $pelangganWilayah = WilayahHelper::normalize($pelanggan->wilayah);
            
            if ($pelangganWilayah !== $userWilayah) {
               return response()->json(['meteran_terakhir' => 0], 403);
            }
        }
        
        // Cari tagihan terakhir SEBELUM bulan yang diminta
        $tagihanTerakhir = TagihanBulanan::where('pelanggan_id', $pelangganId)
            ->where('bulan', '<', $bulan)
            ->orderBy('bulan', 'desc')
            ->first();
            
        return response()->json([
            'meteran_terakhir' => $tagihanTerakhir ? $tagihanTerakhir->meteran_sesudah : 0,
            'bulan_terakhir' => $tagihanTerakhir ? $tagihanTerakhir->bulan : null,
        ]);
    }

    /**
     * Unduh rekap CSV evaluasi OCR & Isolation Forest untuk analisis Bab IV skripsi.
     */
    public function exportEvaluasiOcr()
    {
        $user = auth()->user();
        if (!$user || !$user->isPengelola()) {
            abort(403, 'Hanya admin dan pengelola yang dapat mengunduh data evaluasi OCR.');
        }

        $csvPath = storage_path('logs/ocr-evaluasi.csv');
        $fileName = 'evaluasi-ocr-skripsi-' . now()->format('Y-m-d') . '.csv';

        if (!file_exists($csvPath)) {
            $header = implode(',', [
                'timestamp',
                'id_pelanggan',
                'wilayah',
                'bulan',
                'meteran_sebelum',
                'ocr_raw_value',
                'meteran_sesudah_final',
                'ocr_exact_match',
                'ocr_confidence',
                'ocr_engine',
                'ocr_elapsed_ms',
                'pemakaian_kubik',
                'anomaly_score',
                'status_validasi',
                'petugas',
            ]) . "\n";

            return response($header, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ]);
        }

        return response()->download($csvPath, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Catat setiap hasil pencatatan meter (OCR vs final petugas + Isolation Forest) ke CSV evaluasi.
     */
    private function logOcrEvaluation(Pelanggan $pelanggan, TagihanBulanan $tagihan, Request $request): void
    {
        try {
            $csvPath = storage_path('logs/ocr-evaluasi.csv');
            $dir = dirname($csvPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $isNewFile = !file_exists($csvPath) || filesize($csvPath) === 0;
            $handle = fopen($csvPath, 'a');
            if ($handle === false) {
                return;
            }

            if (flock($handle, LOCK_EX)) {
                if ($isNewFile) {
                    fputcsv($handle, [
                        'timestamp',
                        'id_pelanggan',
                        'wilayah',
                        'bulan',
                        'meteran_sebelum',
                        'ocr_raw_value',
                        'meteran_sesudah_final',
                        'ocr_exact_match',
                        'ocr_confidence',
                        'ocr_engine',
                        'ocr_elapsed_ms',
                        'pemakaian_kubik',
                        'anomaly_score',
                        'status_validasi',
                        'petugas',
                    ]);
                }

                $ocrRaw = $request->input('ocr_raw_value');
                $exactMatch = '';
                if ($ocrRaw !== null && $ocrRaw !== '') {
                    $exactMatch = ((float) $ocrRaw === (float) $tagihan->meteran_sesudah) ? '1' : '0';
                }

                fputcsv($handle, [
                    now()->format('Y-m-d H:i:s'),
                    $pelanggan->id_pelanggan,
                    $pelanggan->wilayah ?? '',
                    $tagihan->bulan,
                    $tagihan->meteran_sebelum,
                    $ocrRaw ?? '',
                    $tagihan->meteran_sesudah,
                    $exactMatch,
                    $tagihan->ocr_confidence ?? '',
                    $request->input('ocr_engine', ''),
                    $request->input('ocr_elapsed_ms', ''),
                    $tagihan->pemakaian_kubik,
                    $tagihan->anomaly_score ?? '',
                    $tagihan->status_validasi ?? 'NORMAL',
                    auth()->user()?->name ?? '',
                ]);

                flock($handle, LOCK_UN);
            }

            fclose($handle);
        } catch (\Throwable $e) {
            Log::warning('Gagal menulis log evaluasi OCR CSV', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function resolveTagihanFotoColumn(): ?string
    {
        if (Schema::hasColumn('tagihan_bulanan', 'foto_meteran')) {
            return 'foto_meteran';
        }

        if (Schema::hasColumn('tagihan_bulanan', 'bukti_transfer')) {
            return 'bukti_transfer';
        }

        return null;
    }
}
