<?php

namespace App\Http\Controllers;

use App\Helpers\WilayahHelper;
use App\Models\TagihanBulanan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

class TagihanBulananController extends Controller
{
    private const GO_LIVE_MONTH = '2026-02';

    /**
     * Halaman input meteran bulanan untuk pengelola
     */
    public function index(Request $request)
    {
        $bulan = $request->input('bulan', now()->format('Y-m'));
        
        // Ambil semua pelanggan aktif dengan tagihan bulan ini (jika ada)
        // Apply filter wilayah berdasarkan user yang login
        $pelangganList = Pelanggan::forUser()
            ->where('status_aktif', true)
            ->with(['tagihanBulanan' => function ($query) use ($bulan) {
                $query->where('bulan', $bulan);
            }])
            ->with(['pembayarans' => function ($query) use ($bulan) {
                $query->where('bulan_bayar', $bulan);
            }])
            ->orderBy('id_pelanggan')
            ->get()
            ->map(function ($p) use ($bulan) {
                // Cek apakah sudah ada tagihan bulan ini
                $tagihan = $p->tagihanBulanan->firstWhere('bulan', $bulan);
                
                // Cek pembayaran bulan ini
                $pembayaran = $p->pembayarans->firstWhere('bulan_bayar', $bulan);
                
                // Cek tunggakan bulan sebelumnya
                $tunggakan = $this->getTunggakanSebelumnya($p->id, $bulan);
                
                return [
                    'id' => $p->id,
                    'id_pelanggan' => $p->id_pelanggan,
                    'nama_pelanggan' => $p->nama_pelanggan,
                    'kategori' => $p->kategori ?? 'umum',
                    'wilayah' => $p->wilayah,
                    'rt' => $p->rt,
                    'rw' => $p->rw,
                    'tagihan' => $tagihan ? [
                        'id' => $tagihan->id,
                        'bulan' => $tagihan->bulan,
                        'meteran_sebelum' => $tagihan->meteran_sebelum,
                        'meteran_sesudah' => $tagihan->meteran_sesudah,
                        'pemakaian_kubik' => $tagihan->pemakaian_kubik,
                        'tarif_per_kubik' => $tagihan->tarif_per_kubik,
                        'ada_abunemen' => $tagihan->ada_abunemen,
                        'biaya_abunemen' => $tagihan->biaya_abunemen,
                        'total_tagihan' => $tagihan->total_tagihan,
                        'jumlah_terbayar' => $tagihan->jumlah_terbayar,
                        'sisa_tagihan' => $tagihan->sisa_tagihan,
                        'status_bayar' => $tagihan->status_bayar,
                        'status_konfirmasi' => $tagihan->status_konfirmasi,
                        'bukti_transfer' => $tagihan->bukti_transfer,
                        'konfirmasi_at' => $tagihan->konfirmasi_at,
                        'catatan_admin' => $tagihan->catatan_admin,
                    ] : null,
                    'tunggakan' => $tunggakan,
                ];
            });
        
        // Ambil pembayaran yang DITERIMA di bulan ini (termasuk tunggakan dari bulan sebelumnya)
        // Filter berdasarkan tanggal_bayar agar tunggakan yang dibayar bulan ini ikut muncul
        $startOfMonth = $bulan . '-01';
        $endOfMonth = date('Y-m-t', strtotime($startOfMonth));
        $user = $request->user();
        $query = Pembayaran::with('pelanggan')
            ->whereBetween('tanggal_bayar', [$startOfMonth, $endOfMonth]);
        
        // Filter by penarik wilayah if role is penarik
        if ($user && $user->role === 'penarik' && $user->wilayah) {
            $query->whereHas('pelanggan', function ($q) use ($user) {
                $q->where('wilayah', $user->wilayah);
            });
        }
        
        $pembayaranList = $query->orderBy('tanggal_bayar', 'desc')
            ->get()
            ->map(function ($p) {
                $fotoMeteranPath = $p->foto_meteran;
                $fotoMeteranExists = $fotoMeteranPath && Storage::disk('public')->exists($fotoMeteranPath);

                $fotoMeteranSource = null;
                if ($fotoMeteranExists) {
                    $keteranganUpper = strtoupper((string) ($p->keterangan ?? ''));
                    $fotoMeteranSource = str_contains($keteranganUpper, 'KONFIRMASI QRIS/TRANSFER')
                        ? 'bukti_transfer'
                        : 'foto_meteran';
                }

                return [
                    'id' => $p->id,
                    'pelanggan' => [
                        'id' => $p->pelanggan->id,
                        'id_pelanggan' => $p->pelanggan->id_pelanggan,
                        'nama_pelanggan' => $p->pelanggan->nama_pelanggan,
                        'wilayah' => $p->pelanggan->wilayah,
                    ],
                    'bulan_bayar' => $p->bulan_bayar,
                    'tanggal_bayar' => $p->tanggal_bayar,
                    'meteran_sebelum' => $p->meteran_sebelum,
                    'meteran_sesudah' => $p->meteran_sesudah,
                    'jumlah_kubik' => $p->jumlah_kubik,
                    'abunemen' => $p->abunemen,
                    'metode_bayar' => $p->metode_bayar ?? 'Tunai',
                    'jumlah_bayar' => $p->jumlah_bayar,
                    'keterangan' => $p->keterangan,
                    'catatan' => $p->catatan,
                    'foto_meteran' => $fotoMeteranExists ? $fotoMeteranPath : null,
                    'foto_meteran_url' => $fotoMeteranExists ? asset('storage/' . $fotoMeteranPath) : null,
                    'foto_meteran_source' => $fotoMeteranSource,
                ];
            });
        
        return Inertia::render('TagihanBulanan/Index', [
            'pelangganList' => $pelangganList,
            'pembayaranList' => $pembayaranList,
            'bulan' => $bulan,
        ]);
    }
    
    /**
     * Simpan/Update tagihan untuk satu pelanggan
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pelanggan_id' => 'required|exists:pelanggan,id',
            'bulan' => 'required|string|max:7',
            'meteran_sebelum' => 'required|numeric|min:0',
            'meteran_sesudah' => 'required|numeric|min:0',
            'tarif_per_kubik' => 'nullable|numeric|min:0',
            'ada_abunemen' => 'nullable|boolean',
            'biaya_abunemen' => 'nullable|numeric|min:0',
        ]);
        
        // Cek pelanggan kategori
        $pelanggan = Pelanggan::findOrFail($validated['pelanggan_id']);
        $this->ensurePelangganWilayahAccess($pelanggan);
        
        // Set default values jika tidak ada di request
        if (!isset($validated['tarif_per_kubik'])) {
            $validated['tarif_per_kubik'] = 2000; // Default tarif per kubik
        }
        if (!isset($validated['ada_abunemen'])) {
            $validated['ada_abunemen'] = true; // Default ada abunemen
        }
        if (!isset($validated['biaya_abunemen'])) {
            $validated['biaya_abunemen'] = 3000; // Default biaya abunemen
        }
        
        // Jika kategori sosial, set total tagihan = 0 dan status SUDAH_BAYAR
        if ($pelanggan->kategori === 'sosial') {
            $validated['total_tagihan'] = 0;
            $validated['ada_abunemen'] = false;
            $validated['tarif_per_kubik'] = 0;
            $validated['status_bayar'] = 'SUDAH_BAYAR';
        }
        
        // Update or Create tagihan
        $tagihan = TagihanBulanan::updateOrCreate(
            [
                'pelanggan_id' => $validated['pelanggan_id'],
                'bulan' => $validated['bulan'],
            ],
            $validated
        );
        
        return response()->json([
            'message' => 'Tagihan berhasil disimpan',
            'tagihan' => [
                'id' => $tagihan->id,
                'meteran_sebelum' => $tagihan->meteran_sebelum,
                'meteran_sesudah' => $tagihan->meteran_sesudah,
                'pemakaian_kubik' => $tagihan->pemakaian_kubik,
                'tarif_per_kubik' => $tagihan->tarif_per_kubik,
                'ada_abunemen' => $tagihan->ada_abunemen,
                'biaya_abunemen' => $tagihan->biaya_abunemen,
                'total_tagihan' => $tagihan->total_tagihan,
                'status_bayar' => $tagihan->status_bayar,
            ],
        ]);
    }
    
    /**
     * Generate tagihan untuk semua pelanggan aktif sekaligus
     */
    public function generateBulk(Request $request)
    {
        $validated = $request->validate([
            'bulan' => 'required|string|max:7',
            'tarif_per_kubik' => 'required|numeric|min:0',
            'ada_abunemen' => 'required|boolean',
            'biaya_abunemen' => 'required|numeric|min:0',
            'masukkan_tunggakan' => 'nullable|boolean',
        ]);
        
        $bulan = $validated['bulan'];
        $masukkanTunggakan = $validated['masukkan_tunggakan'] ?? false;
        
        // Ambil semua pelanggan aktif
        // Apply filter wilayah berdasarkan user yang login
        $pelanggans = Pelanggan::forUser()->where('status_aktif', true)->get();
        
        $created = 0;
        $skipped = 0;
        
        foreach ($pelanggans as $pelanggan) {
            // Cek apakah sudah ada tagihan untuk bulan ini
            $exists = TagihanBulanan::where('pelanggan_id', $pelanggan->id)
                ->where('bulan', $bulan)
                ->exists();
            
            if ($exists) {
                $skipped++;
                continue;
            }
            
            // PERBAIKAN: Cek apakah pelanggan sudah terdaftar sebelum bulan tagihan ini
            // Pelanggan hanya ditagih mulai bulan setelah pendaftaran
            $tanggalDaftar = $pelanggan->created_at;
            $bulanDaftar = $tanggalDaftar->format('Y-m');
            
            // Jika bulan tagihan <= bulan pendaftaran, skip (pelanggan belum aktif di bulan itu)
            if ($bulan <= $bulanDaftar) {
                $skipped++;
                continue;
            }
            
            // Hitung tunggakan jika diminta
            $totalTunggakan = 0;
            if ($masukkanTunggakan) {
                $totalTunggakan = TagihanBulanan::where('pelanggan_id', $pelanggan->id)
                    ->where('bulan', '<', $bulan)
                    ->where('bulan', '>=', self::GO_LIVE_MONTH)
                    ->where('status_bayar', 'BELUM_BAYAR')
                    ->sum('total_tagihan');
            }
            
            // Buat tagihan baru
            TagihanBulanan::create([
                'pelanggan_id' => $pelanggan->id,
                'bulan' => $bulan,
                'meteran_sebelum' => null,
                'meteran_sesudah' => null,
                'tarif_per_kubik' => $pelanggan->kategori === 'sosial' ? 0 : $validated['tarif_per_kubik'],
                'ada_abunemen' => $pelanggan->kategori === 'sosial' ? false : $validated['ada_abunemen'],
                'biaya_abunemen' => $pelanggan->kategori === 'sosial' ? 0 : $validated['biaya_abunemen'],
                'total_tagihan' => $totalTunggakan, // Akan ditambah lagi setelah meteran diisi
                'status_bayar' => $pelanggan->kategori === 'sosial' ? 'SUDAH_BAYAR' : 'BELUM_BAYAR',
            ]);
            
            $created++;
        }
        
        return response()->json([
            'message' => "Berhasil generate {$created} tagihan, {$skipped} sudah ada sebelumnya",
            'created' => $created,
            'skipped' => $skipped,
        ]);
    }

    /**
     * Batch save meteran untuk banyak pelanggan sekaligus
     */
    public function batchSave(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.pelanggan_id' => 'required|exists:pelanggan,id',
            'items.*.bulan' => 'required|string|max:7',
            'items.*.meteran_sebelum' => 'required|numeric|min:0',
            'items.*.meteran_sesudah' => 'required|numeric|min:0',
            'items.*.tarif_per_kubik' => 'nullable|numeric|min:0',
            'items.*.ada_abunemen' => 'nullable|boolean',
            'items.*.biaya_abunemen' => 'nullable|numeric|min:0',
        ]);

        $saved = 0;
        $errors = [];

        foreach ($validated['items'] as $item) {
            try {
                $pelanggan = Pelanggan::findOrFail($item['pelanggan_id']);

                $meteranSebelum = floatval($item['meteran_sebelum'] ?? 0);
                $meteranSesudah = floatval($item['meteran_sesudah'] ?? 0);
                $pemakaian = max(0, $meteranSesudah - $meteranSebelum);

                $tarifPerKubik = $pelanggan->kategori === 'sosial' ? 0 : floatval($item['tarif_per_kubik'] ?? 2000);
                $adaAbunemen = $pelanggan->kategori === 'sosial' ? false : ($item['ada_abunemen'] ?? true);
                $biayaAbunemen = ($adaAbunemen && $pelanggan->kategori !== 'sosial') ? floatval($item['biaya_abunemen'] ?? 3000) : 0;

                $biayaPemakaian = $pemakaian * $tarifPerKubik;
                $totalTagihan = $biayaPemakaian + $biayaAbunemen;

                $statusBayar = $pelanggan->kategori === 'sosial' ? 'SUDAH_BAYAR' : 'BELUM_BAYAR';

                TagihanBulanan::updateOrCreate(
                    [
                        'pelanggan_id' => $item['pelanggan_id'],
                        'bulan' => $item['bulan'],
                    ],
                    [
                        'meteran_sebelum' => $meteranSebelum,
                        'meteran_sesudah' => $meteranSesudah,
                        'pemakaian_kubik' => $pemakaian,
                        'tarif_per_kubik' => $tarifPerKubik,
                        'ada_abunemen' => $adaAbunemen,
                        'biaya_abunemen' => $biayaAbunemen,
                        'total_tagihan' => $totalTagihan,
                        'status_bayar' => $statusBayar,
                    ]
                );

                $saved++;
            } catch (\Exception $e) {
                $errors[] = "Pelanggan ID {$item['pelanggan_id']}: " . $e->getMessage();
            }
        }

        return response()->json([
            'message' => "Berhasil menyimpan {$saved} data meteran" . (count($errors) > 0 ? '. Beberapa gagal: ' . implode('; ', $errors) : ''),
            'saved' => $saved,
            'errors' => $errors,
        ]);
    }

    public function approveKonfirmasi($id)
    {
        $tagihan = TagihanBulanan::with('pelanggan')->findOrFail($id);
        $this->ensurePelangganWilayahAccess($tagihan->pelanggan);

        // Buat pembayaran otomatis dengan data meteran dari tagihan
        Pembayaran::create([
            'pelanggan_id' => $tagihan->pelanggan_id,
            'bulan_bayar' => $tagihan->bulan,
            'tanggal_bayar' => now(),
            'meteran_sebelum' => $tagihan->meteran_sebelum,
            'meteran_sesudah' => $tagihan->meteran_sesudah,
            'jumlah_kubik' => $tagihan->pemakaian_kubik,
            'abunemen' => $tagihan->ada_abunemen,
            'tunggakan' => $tagihan->tunggakan ?? 0,
            'jumlah_bayar' => $tagihan->total_tagihan,
            'keterangan' => 'Pembayaran via konfirmasi QRIS/Transfer',
            'foto_meteran' => $tagihan->bukti_transfer,
        ]);

        // Update status tagihan
        $tagihan->status_bayar = 'SUDAH_BAYAR';
        $tagihan->status_konfirmasi = 'approved';
        $tagihan->save();

        return response()->json([
            'message' => 'Konfirmasi pembayaran berhasil di-approve'
        ]);
    }

    public function rejectKonfirmasi(Request $request, $id)
    {
        $tagihan = TagihanBulanan::with('pelanggan')->findOrFail($id);
        $this->ensurePelangganWilayahAccess($tagihan->pelanggan);

        $tagihan->status_konfirmasi = 'rejected';
        $tagihan->catatan_admin = $request->input('catatan');
        $tagihan->save();

        return response()->json([
            'message' => 'Konfirmasi pembayaran ditolak'
        ]);
    }
    
    /**
     * Get tunggakan dari bulan-bulan sebelumnya yang belum dibayar
     */
    private function getTunggakanSebelumnya($pelangganId, $bulanSekarang)
    {
        // Ambil semua tagihan yang belum lunas sebelum bulan ini
        $tunggakan = TagihanBulanan::where('pelanggan_id', $pelangganId)
            ->where('bulan', '<', $bulanSekarang)
            ->where('bulan', '>=', self::GO_LIVE_MONTH)
            ->where('status_bayar', 'BELUM_BAYAR')
            ->orderBy('bulan', 'asc')
            ->get()
            ->map(function($t) {
                return [
                    'id' => $t->id,
                    'bulan' => $t->bulan,
                    'total_tagihan' => $t->total_tagihan,
                ];
            });
            
        return [
            'jumlah' => $tunggakan->count(),
            'total' => $tunggakan->sum('total_tagihan'),
            'detail' => $tunggakan->toArray(),
        ];
    }
    
    /**
     * Get tagihan by pelanggan ID and bulan for payment modal
     */
    public function getByPelangganBulan($pelangganId, $bulan)
    {
        $pelanggan = \App\Models\Pelanggan::find($pelangganId);
        $this->ensurePelangganWilayahAccess($pelanggan);
        $isSosial = $pelanggan && $pelanggan->kategori === 'sosial';

        $tagihan = TagihanBulanan::where('pelanggan_id', $pelangganId)
            ->where('bulan', $bulan)
            ->first();
        
        if ($tagihan) {
            $fotoMeteranPath = null;
            $fotoMeteranSource = null;

            if (!empty($tagihan->foto_meteran) && Storage::disk('public')->exists($tagihan->foto_meteran)) {
                $fotoMeteranPath = $tagihan->foto_meteran;
                $fotoMeteranSource = 'foto_meteran';
            } elseif (!empty($tagihan->bukti_transfer) && Storage::disk('public')->exists($tagihan->bukti_transfer)) {
                $fotoMeteranPath = $tagihan->bukti_transfer;
                $fotoMeteranSource = 'bukti_transfer';
            }

            // Hitung ulang total_tagihan dengan tarif yang benar (2000/m³)
            // agar tidak terpengaruh nilai tarif salah dari generate-bulk
            $pemakaian = $tagihan->pemakaian_kubik ?? 0;
            $tarif = $isSosial ? 0 : 2000;
            $adaAbunemen = $tagihan->ada_abunemen ?? false;
            $biayaAbunemen = ($adaAbunemen && !$isSosial) ? 3000 : 0;
            $totalTagihan = $pemakaian > 0
                ? ($pemakaian * $tarif) + $biayaAbunemen
                : ($tagihan->total_tagihan ?? 0);

            return response()->json([
                'tagihan' => [
                    'id' => $tagihan->id,
                    'meteran_sebelum' => $tagihan->meteran_sebelum ?? 0,
                    'meteran_sesudah' => $tagihan->meteran_sesudah ?? 0,
                    'pemakaian_kubik' => $pemakaian,
                    'total_tagihan' => $totalTagihan,
                    'jumlah_terbayar' => $tagihan->jumlah_terbayar ?? 0,
                    'ada_abunemen' => $adaAbunemen,
                    'biaya_abunemen' => $biayaAbunemen,
                    'status_bayar' => $tagihan->status_bayar,
                    'foto_meteran' => $fotoMeteranPath,
                    'foto_meteran_url' => $fotoMeteranPath ? asset('storage/' . $fotoMeteranPath) : null,
                    'foto_meteran_source' => $fotoMeteranSource,
                ],
            ]);
        }
        
        // Jika tidak ada tagihan, cek pembayaran bulan tersebut
        // Ini penting untuk data lama yang tidak punya record di tagihan_bulanan
        $pembayaran = Pembayaran::where('pelanggan_id', $pelangganId)
            ->where('bulan_bayar', $bulan)
            ->first();
        
        if ($pembayaran) {
            $fotoPembayaranPath = (!empty($pembayaran->foto_meteran) && Storage::disk('public')->exists($pembayaran->foto_meteran))
                ? $pembayaran->foto_meteran
                : null;

            return response()->json([
                'tagihan' => [
                    'id' => null,
                    'meteran_sebelum' => $pembayaran->meteran_sebelum ?? 0,
                    'meteran_sesudah' => $pembayaran->meteran_sesudah ?? 0,
                    'pemakaian_kubik' => $pembayaran->jumlah_kubik ?? 0,
                    'total_tagihan' => $pembayaran->jumlah_bayar ?? 0,
                    'ada_abunemen' => $pembayaran->abunemen ?? false,
                    'biaya_abunemen' => $pembayaran->abunemen ? 3000 : 0,
                    'status_bayar' => 'SUDAH_BAYAR',
                    'foto_meteran' => $fotoPembayaranPath,
                    'foto_meteran_url' => $fotoPembayaranPath ? asset('storage/' . $fotoPembayaranPath) : null,
                    'foto_meteran_source' => $fotoPembayaranPath ? 'foto_meteran' : null,
                ],
            ]);
        }
        
        return response()->json([
            'message' => 'Tagihan tidak ditemukan untuk bulan ini',
            'tagihan' => null,
        ], 404);
    }
    
    /**
     * Get list tunggakan yang belum lunas untuk pelanggan
     * API endpoint untuk cicilan tunggakan
     */
    private function ensurePelangganWilayahAccess(?Pelanggan $pelanggan): void
    {
        if (!$pelanggan) {
            return;
        }

        $user = auth()->user();
        if ($user && $user->isPenarik() && $user->hasWilayah()) {
            $userWilayah = WilayahHelper::normalize($user->getWilayah());
            $pelangganWilayah = WilayahHelper::normalize($pelanggan->wilayah);
            if ($pelangganWilayah !== $userWilayah) {
                abort(403, 'Anda tidak memiliki akses ke tagihan pelanggan di luar wilayah tugas Anda.');
            }
        }
    }

    public function getTunggakanByPelanggan($pelangganId)
    {
        $pelanggan = Pelanggan::find($pelangganId);
        $this->ensurePelangganWilayahAccess($pelanggan);

        try {
            $tunggakan = TagihanBulanan::with('pelanggan')
                ->where('pelanggan_id', $pelangganId)
                ->where('bulan', '>=', self::GO_LIVE_MONTH)
                ->whereIn('status_bayar', ['BELUM_BAYAR', 'TUNGGAKAN', 'CICILAN'])
                ->whereRaw('(total_tagihan - COALESCE(jumlah_terbayar, 0)) > 0')
                ->orderBy('bulan', 'asc')
                ->get()
                ->map(function($t) {
                    $sisaTagihan = $t->total_tagihan - $t->jumlah_terbayar;
                    
                    // DATA CLEANUP: Jika sisa_tagihan <= 0 tapi status belum SUDAH_BAYAR, perbaiki otomatis
                    if ($sisaTagihan <= 0 && $t->total_tagihan > 0) {
                        $t->status_bayar = 'SUDAH_BAYAR';
                        $t->save();
                        return null; // Skip dari list tunggakan
                    }
                    
                    // Hitung ulang total dengan tarif yang benar (2000/m³)
                    $pelanggan = $t->pelanggan;
                    $isSosial = $pelanggan && $pelanggan->kategori === 'sosial';
                    $tarif = $isSosial ? 0 : 2000;
                    $adaAbunemen = $t->ada_abunemen ?? false;
                    $biayaAbunemen = ($adaAbunemen && !$isSosial) ? 3000 : 0;
                    $pemakaian = $t->pemakaian_kubik ?? 0;
                    $totalBenar = $pemakaian > 0
                        ? ($pemakaian * $tarif) + $biayaAbunemen
                        : $t->total_tagihan;
                    $sisaBenar = max(0, $totalBenar - ($t->jumlah_terbayar ?? 0));

                    return [
                        'id' => $t->id,
                        'bulan' => $t->bulan,
                        'total_tagihan' => $totalBenar,
                        'jumlah_terbayar' => $t->jumlah_terbayar,
                        'sisa_tagihan' => $sisaBenar,
                    ];
                })
                ->filter(fn($t) => $t !== null && $t['sisa_tagihan'] > 0);
            
            return response()->json([
                'tunggakan' => $tunggakan->values()->toArray(),
                'total_tunggakan' => $tunggakan->sum('sisa_tagihan'),
                'jumlah_bulan' => $tunggakan->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error fetching tunggakan: ' . $e->getMessage(),
                'tunggakan' => [],
            ], 500);
        }
    }
}
