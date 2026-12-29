<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PaymentSetting;
use App\Exports\PelangganExport;
use App\Helpers\PrivacyHelper;
use App\Helpers\WilayahHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class HomeController extends Controller
{
    private const GO_LIVE_MONTH = '2026-02';

    public function downloadPdf($id)
    {
        $pelangganData = Pelanggan::where('id_pelanggan', $id)->firstOrFail();
        
        // Cek pembayaran bulan ini
        $bulanIni = now()->format('Y-m');
        $pembayaran = $pelangganData->pembayarans()
            ->where('bulan_bayar', $bulanIni)
            ->first();

        // Cek pembayaran yang dilakukan di bulan ini (bisa termasuk bayar tunggakan)
        $pembayaranBaru = $pelangganData->pembayarans()
            ->whereYear('tanggal_bayar', now()->year)
            ->whereMonth('tanggal_bayar', now()->month)
            ->orderBy('bulan_bayar', 'desc')
            ->get()
            ->map(function ($p) {
                return [
                    'bulan' => \Carbon\Carbon::createFromFormat('Y-m', $p->bulan_bayar)->locale('id')->isoFormat('MMMM Y'),
                    'jumlah_bayar' => $p->jumlah_bayar,
                    'tanggal_bayar' => $p->tanggal_bayar->format('d/m/Y'),
                    'is_tunggakan' => $p->bulan_bayar !== now()->format('Y-m'),
                ];
            });

        // Cek Daftar Tunggakan (hanya bulan setelah pendaftaran)
        $tunggakanList = [];
        $bulanDaftar = $pelangganData->created_at->format('Y-m');
        
        for ($i = 1; $i <= 12; $i++) {
            $cekBulan = now()->subMonths($i)->format('Y-m');
            
            // Skip jika bulan ini <= bulan pendaftaran (pelanggan belum terdaftar)
            if ($cekBulan <= $bulanDaftar) {
                continue;
            }
            
            $cekPembayaran = $pelangganData->pembayarans()
                ->where('bulan_bayar', $cekBulan)
                ->exists();
            
            if (!$cekPembayaran && $pelangganData->status_aktif) {
                $tunggakanList[] = [
                    'bulan' => \Carbon\Carbon::createFromFormat('Y-m', $cekBulan)->locale('id')->isoFormat('MMMM Y'),
                    'status' => 'Belum Dibayar'
                ];
            }
        }

        // Siapkan data array yang sama seperti di method index
        $pelanggan = [
            'id_pelanggan' => $pelangganData->id_pelanggan,
            'nama_pelanggan' => $pelangganData->nama_pelanggan,
            'rt' => $pelangganData->rt,
            'rw' => $pelangganData->rw,
            'status_aktif' => $pelangganData->status_aktif,
            'kategori' => $pelangganData->kategori,
            'tagihan_bulan_ini' => now()->locale('id')->isoFormat('MMMM Y'),
            'status_bayar' => $pembayaran ? 'Lunas' : 'Belum Bayar',
            'jumlah_bayar' => $pembayaran ? $pembayaran->jumlah_bayar : 0,
            'tanggal_bayar' => $pembayaran ? $pembayaran->tanggal_bayar->format('d/m/Y') : null,
            'pembayaran_terakhir' => $pembayaranBaru,
            'tunggakan' => $tunggakanList,
            'riwayat' => $pelangganData->pembayarans()
                ->orderBy('bulan_bayar', 'desc')
                ->take(5)
                ->get()
                ->map(function ($p) {
                    return [
                        'bulan' => \Carbon\Carbon::createFromFormat('Y-m', $p->bulan_bayar)->locale('id')->isoFormat('MMMM Y'),
                        'kubik' => $p->jumlah_kubik ?? 0,
                        'rupiah' => $p->jumlah_bayar,
                    ];
                })
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.pelanggan', compact('pelanggan'));
        
        return $pdf->download('Laporan-Pelanggan-'.$pelanggan['id_pelanggan'].'.pdf');
    }

    public function pembayaran($id)
    {
        $pelangganData = Pelanggan::where('id_pelanggan', $id)->firstOrFail();
        
        // Cek pembayaran bulan ini
        $bulanIni = now()->format('Y-m');
        $pembayaran = $pelangganData->pembayarans()
            ->where('bulan_bayar', $bulanIni)
            ->first();

        // Cek tagihan bulan ini dari tabel tagihan_bulanan
        $tagihan = \App\Models\TagihanBulanan::where('pelanggan_id', $pelangganData->id)
            ->where('bulan', $bulanIni)
            ->first();

        // Tentukan tagihan berdasarkan kategori dan tagihan_bulanan
        $isSosial = $pelangganData->kategori === 'sosial';
        
        // Jika ada tagihan dari tabel tagihan_bulanan, gunakan itu
        // TAPI jika meteran belum diinput (masih NULL), gunakan default
        if ($tagihan && $tagihan->meteran_sesudah !== null) {
            $jumlahTagihan = $tagihan->total_tagihan;
            $adaTagihan = true;
            $meteranBelumDiinput = false;
        } else if ($tagihan && $tagihan->meteran_sesudah === null) {
            // Tagihan sudah di-generate tapi meteran belum diinput
            // Gunakan total_tagihan dari database (bisa 0 atau ada tunggakan)
            $jumlahTagihan = $tagihan->total_tagihan;
            $adaTagihan = true;
            $meteranBelumDiinput = true;
        } else {
            // Belum ada tagihan sama sekali (pelanggan baru atau belum di-generate)
            // Jangan tampilkan tagihan apapun
            $jumlahTagihan = 0;
            $adaTagihan = false;
            $meteranBelumDiinput = false;
        }

        $pelanggan = [
            'id_pelanggan' => $pelangganData->id_pelanggan,
            'nama_pelanggan' => $pelangganData->nama_pelanggan,
            'rt' => $pelangganData->rt,
            'rw' => $pelangganData->rw,
            'kategori' => $pelangganData->kategori ?? 'umum',
            'tagihan_bulan_ini' => now()->locale('id')->isoFormat('MMMM Y'),
            'jumlah_bayar' => $pembayaran ? $pembayaran->jumlah_bayar : $jumlahTagihan,
            'sudah_bayar' => !is_null($pembayaran),
            'ada_tagihan' => $adaTagihan, // Apakah sudah ada tagihan yang di-generate pengelola
            'meteran_belum_diinput' => $meteranBelumDiinput, // Meteran belum diisi
        ];

        // Get payment settings
        $paymentSettings = PaymentSetting::getSettings();

        return Inertia::render('Pembayaran', [
            'pelanggan' => $pelanggan,
            'paymentSettings' => $paymentSettings,
            'tagihan' => $tagihan, // Tambahkan data tagihan untuk detail meteran
        ]);
    }

    public function index(Request $request)
    {
        $totalPelanggan = Pelanggan::count();
        $pelangganAktif = Pelanggan::where('status_aktif', true)->count();
        
        // Hitung cakupan area berdasarkan RT/RW unik
        $rtRw = Pelanggan::select('rt', 'rw')
            ->whereNotNull('rt')
            ->whereNotNull('rw')
            ->distinct()
            ->get();
        
        $cakupanArea = $rtRw->count() > 0 ? $rtRw->count() . ' RT/RW' : 'Belum ada data';
        
        $pelanggan = null;
        $error = null;
        
        // Cek pelanggan jika ada input
        if ($request->has('id_pelanggan')) {
            $idPelanggan = $request->input('id_pelanggan');
            
            $pelangganData = Pelanggan::where('id_pelanggan', $idPelanggan)->first();
            
            if (!$pelangganData) {
                $error = 'ID Pelanggan tidak ditemukan. Pastikan ID yang Anda masukkan benar.';
            } else {
                // Cek pembayaran bulan ini
                $bulanIni = now()->format('Y-m');
                $pembayaran = $pelangganData->pembayarans()
                    ->where('bulan_bayar', $bulanIni)
                    ->first();

                // Cek tagihan bulanan
                $tagihan = \App\Models\TagihanBulanan::where('pelanggan_id', $pelangganData->id)
                    ->where('bulan', $bulanIni)
                    ->first();

                // Tentukan jumlah tagihan
                $isSosial = $pelangganData->kategori === 'sosial';
                if ($tagihan && $tagihan->meteran_sesudah !== null) {
                    // Ada tagihan dengan meteran sudah diinput
                    $jumlahTagihan = $tagihan->total_tagihan;
                } else if ($tagihan && $tagihan->meteran_sesudah === null) {
                    // Ada tagihan tapi meteran belum diinput
                    $jumlahTagihan = $tagihan->total_tagihan;
                } else {
                    // Belum ada tagihan sama sekali
                    $jumlahTagihan = 0;
                }

                // Cek pembayaran yang dilakukan di bulan ini (bisa termasuk bayar tunggakan)
                $pembayaranBaru = $pelangganData->pembayarans()
                    ->whereYear('tanggal_bayar', now()->year)
                    ->whereMonth('tanggal_bayar', now()->month)
                    ->orderBy('bulan_bayar', 'desc')
                    ->get()
                    ->map(function ($p) {
                        return [
                            'bulan' => \Carbon\Carbon::createFromFormat('Y-m', $p->bulan_bayar)->locale('id')->isoFormat('MMMM Y'),
                            'jumlah_bayar' => $p->jumlah_bayar,
                            'tanggal_bayar' => $p->tanggal_bayar->format('d/m/Y'),
                            'is_tunggakan' => $p->bulan_bayar !== now()->format('Y-m'),
                        ];
                    });

                // Cek Daftar Tunggakan (hanya bulan setelah pendaftaran)
                $tunggakanList = [];
                $bulanDaftar = $pelangganData->created_at->format('Y-m');
                
                for ($i = 1; $i <= 12; $i++) {
                    $cekBulan = now()->subMonths($i)->format('Y-m');
                    
                    // Skip jika bulan ini <= bulan pendaftaran (pelanggan belum terdaftar)
                    if ($cekBulan <= $bulanDaftar) {
                        continue;
                    }
                    
                    $cekPembayaran = $pelangganData->pembayarans()
                        ->where('bulan_bayar', $cekBulan)
                        ->exists();
                    
                    if (!$cekPembayaran && $pelangganData->status_aktif) {
                        $tunggakanList[] = [
                            'bulan' => \Carbon\Carbon::createFromFormat('Y-m', $cekBulan)->locale('id')->isoFormat('MMMM Y'),
                            'status' => 'Belum Dibayar'
                        ];
                    }
                }

                $pelanggan = [
                    'id_pelanggan' => $pelangganData->id_pelanggan,
                    'nama_pelanggan' => $pelangganData->nama_pelanggan,
                    'rt' => $pelangganData->rt,
                    'rw' => $pelangganData->rw,
                    'status_aktif' => $pelangganData->status_aktif,
                    'kategori' => $pelangganData->kategori,
                    'has_coordinates' => $pelangganData->hasCoordinates(),
                    'tagihan_bulan_ini' => now()->locale('id')->isoFormat('MMMM Y'),
                    'status_bayar' => $pembayaran ? 'Lunas' : 'Belum Bayar',
                    'jumlah_bayar' => $pembayaran ? $pembayaran->jumlah_bayar : $jumlahTagihan,
                    'tanggal_bayar' => $pembayaran ? $pembayaran->tanggal_bayar->format('d/m/Y') : null,
                    'pembayaran_terakhir' => $pembayaranBaru,
                    'tunggakan' => $tunggakanList,
                    'riwayat' => $pelangganData->pembayarans()
                        ->orderBy('bulan_bayar', 'desc')
                        ->take(5)
                        ->get()
                        ->map(function ($p) {
                            return [
                                'bulan' => \Carbon\Carbon::createFromFormat('Y-m', $p->bulan_bayar)->locale('id')->isoFormat('MMMM Y'),
                                'kubik' => $p->jumlah_kubik ?? 0,
                                'rupiah' => $p->jumlah_bayar,
                            ];
                        })
                ];
            }
        }
        
        // Get payment settings
        $paymentSettings = PaymentSetting::getSettings();
        
        return Inertia::render('Home', [
            'stats' => [
                'totalPelanggan' => $totalPelanggan,
                'pelangganAktif' => $pelangganAktif,
                'cakupanArea' => $cakupanArea,
            ],
            'pelanggan' => $pelanggan,
            'error' => $error,
            'paymentSettings' => $paymentSettings,
        ]);
    }
    
    public function konfirmasiPembayaran(Request $request)
    {
        $validated = $request->validate([
            'id_pelanggan' => 'required|string|exists:pelanggan,id_pelanggan',
            'bukti_transfer' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $pelangganData = Pelanggan::where('id_pelanggan', $validated['id_pelanggan'])->firstOrFail();
        $bulanIni = now()->format('Y-m');

        // Cek apakah ada tagihan bulanan
        $tagihan = \App\Models\TagihanBulanan::where('pelanggan_id', $pelangganData->id)
            ->where('bulan', $bulanIni)
            ->first();

        if (!$tagihan) {
            return response()->json([
                'success' => false,
                'message' => 'Tagihan bulan ini belum tersedia. Silakan hubungi pengelola.'
            ], 404);
        }

        // Upload bukti transfer jika ada
        if ($request->hasFile('bukti_transfer')) {
            $path = $request->file('bukti_transfer')->store('bukti_transfer', 'public');
            $tagihan->bukti_transfer = $path;
        }

        $tagihan->konfirmasi_at = now();
        $tagihan->status_konfirmasi = 'pending';
        $tagihan->save();

        return response()->json([
            'success' => true,
            'message' => 'Konfirmasi pembayaran berhasil dikirim. Silakan tunggu verifikasi dari admin.'
        ]);
    }
    
    public function cekPelanggan(Request $request)
    {
        $bulanIni = now()->format('Y-m');
        $bulanFilter = $request->input('bulan', $bulanIni);
        
        // Ambil semua pelanggan dengan pembayaran dan tagihan bulanan
    // Gunakan bulan target untuk loading tagihan: jika "all", gunakan bulan ini sebagai referensi status
    $bulanTarget = $bulanFilter === 'all' ? $bulanIni : $bulanFilter;

    $pelangganList = Pelanggan::forUser()
        ->with(['pembayarans', 'tagihanBulanan' => function ($query) use ($bulanTarget) {
            $query->where('bulan', $bulanTarget);
        }])
        ->orderBy('id_pelanggan', 'asc')
        ->get()
        ->map(function ($p) use ($bulanIni, $bulanFilter, $bulanTarget) {
            // Ambil data tagihan untuk bulan target (bulan ini atau yang difilter)
            $tagihanBulanCek = $p->tagihanBulanan->first(); // Sudah difilter di 'with' di atas
        
            // Cek apakah ada tunggakan dari bulan-bulan sebelumnya (sebelum bulan ini)
            // Menggunakan query langsung agar data akurat dari DB
            $hasTunggakan = $p->tagihanBulanan()
                ->where('bulan', '<', $bulanIni)
                ->where('bulan', '>=', self::GO_LIVE_MONTH)
                ->whereIn('status_bayar', ['BELUM_BAYAR', 'TUNGGAKAN', 'CICILAN'])
                ->exists();
            
            // Logika untuk kategori sosial: otomatis lunas dengan tarif 0
            $isSosial = $p->kategori === 'sosial';
        
            // Tentukan status bayar
            $statusBayarText = 'BELUM_BAYAR';
            if ($isSosial) {
                $statusBayarText = 'SUDAH_BAYAR';
            } else {
                // Cek data pembayaran riil dulu (fallback utama)
                $pembayaranBulanCek = $p->pembayarans->where('bulan_bayar', $bulanTarget)->first();
                
                if ($tagihanBulanCek) {
                    // Gunakan status dari tagihan_bulanan jika ada
                    $statusBayarText = $tagihanBulanCek->status_bayar;
                    
                    // Namun jika di tagihan_bulanan 'BELUM_BAYAR' tapi di pembayarans ada data, anggap lunas/cicilan
                    if ($statusBayarText === 'BELUM_BAYAR' && $pembayaranBulanCek) {
                        $statusBayarText = 'SUDAH_BAYAR';
                    }
                } else {
                    // Jika tidak ada record tagihan, cek di pembayarans
                    $statusBayarText = $pembayaranBulanCek ? 'SUDAH_BAYAR' : 'BELUM_BAYAR';
                }
            }
        
            // Jika belum bayar pada bulan target tapi ada tunggakan masa lalu, status jadi MENUNGGAK
            if ($statusBayarText === 'BELUM_BAYAR' && $hasTunggakan) {
                $statusBayarText = 'MENUNGGAK';
            }
        
            // List bulan yang sudah bayar (untuk penanda di UI)
            $bulanDibayar = $p->pembayarans->pluck('bulan_bayar')->toArray();
        
            $isPenarikUser = auth()->user()?->isPenarik() ?? false;

            return [
                'id' => $p->id,
                'id_pelanggan' => $p->id_pelanggan,
                'nama_pelanggan' => $p->nama_pelanggan,
                // Penarik tidak pernah menerima NIK mentah dari server
                'nik' => $isPenarikUser ? PrivacyHelper::maskNik($p->nik) : $p->nik,
                'nik_masked' => PrivacyHelper::maskNik($p->nik),
                'no_whatsapp' => $p->no_whatsapp,
                'no_whatsapp_masked' => PrivacyHelper::maskPhone($p->no_whatsapp),
                'rt' => $p->rt,
                'rw' => $p->rw,
                'kategori' => $p->kategori ?? 'umum',
                'wilayah' => $p->wilayah,
                'status_aktif' => $p->status_aktif,
                'has_coordinates' => $p->hasCoordinates(),
                'google_maps_link' => $p->google_maps_link,
                'google_maps_url' => $p->google_maps_url,
                'foto_rumah_url' => $p->foto_rumah_url,
                'status_bayar' => $statusBayarText,
                'sudah_bayar' => $statusBayarText === 'SUDAH_BAYAR',
                'tanggal_bayar' => $isSosial ? '-' : ($tagihanBulanCek?->tanggal_bayar?->format('d/m/Y') ?? ($p->pembayarans->where('bulan_bayar', $bulanTarget)->first()?->tanggal_bayar?->format('d/m/Y'))),
                'jumlah_bayar' => $tagihanBulanCek?->total_tagihan ?? ($p->pembayarans->where('bulan_bayar', $bulanTarget)->first()?->jumlah_bayar ?? 0),
                'bulan_dibayar' => $bulanDibayar,
                'has_tunggakan' => $hasTunggakan,
                'meteran_belum_diinput' => $tagihanBulanCek && is_null($tagihanBulanCek->meteran_sesudah),
                'pemakaian_kubik' => $tagihanBulanCek?->pemakaian_kubik,
            ];
        });
        
        // Ambil data pembayaran untuk tab Riwayat Pembayaran
        $pembayaranQuery = \App\Models\Pembayaran::query()
            ->whereHas('pelanggan', function($q) {
                $q->forUser();
            })
            ->with('pelanggan')
            ->where('bulan_bayar', $bulanFilter)
            ->orderBy('tanggal_bayar', 'desc');
            
        $pembayaranList = $pembayaranQuery->get()->map(function($p) {
            $fotoMeteranExists = $p->foto_meteran && \Storage::disk('public')->exists($p->foto_meteran);
            $fotoMeteranSource = null;
            if ($fotoMeteranExists) {
                $keteranganUpper = strtoupper((string) ($p->keterangan ?? ''));
                $fotoMeteranSource = str_contains($keteranganUpper, 'KONFIRMASI QRIS/TRANSFER')
                    ? 'bukti_transfer'
                    : 'foto_meteran';
            }

            return [
                'id' => $p->id,
                'pelanggan_id' => $p->pelanggan->id,
                'id_pelanggan' => $p->pelanggan->id_pelanggan,
                'nama_pelanggan' => $p->pelanggan->nama_pelanggan,
                'wilayah' => $p->pelanggan->wilayah,
                'rt' => $p->pelanggan->rt,
                'rw' => $p->pelanggan->rw,
                'kategori' => $p->pelanggan->kategori ?? 'umum',
                'bulan_bayar' => $p->bulan_bayar,
                'tanggal_bayar' => $p->tanggal_bayar->format('Y-m-d'),
                'meteran_sebelum' => $p->meteran_sebelum,
                'meteran_sesudah' => $p->meteran_sesudah,
                'jumlah_kubik' => $p->jumlah_kubik,
                'abunemen' => $p->abunemen,
                'tunggakan' => $p->tunggakan,
                'jumlah_bayar' => $p->jumlah_bayar,
                'keterangan' => $p->keterangan,
                'metode_bayar' => $p->metode_bayar ?? 'Tunai',
                'catatan' => $p->catatan,
                'foto_meteran' => $fotoMeteranExists ? $p->foto_meteran : null,
                'foto_meteran_url' => $fotoMeteranExists ? asset('storage/' . $p->foto_meteran) : null,
                'foto_meteran_source' => $fotoMeteranSource,
            ];
        });
        
        // Hitung statistik pembayaran
        $totalPembayaran = $pembayaranList->count();
        $totalPemasukan = $pembayaranList->sum('jumlah_bayar');
        $rataRata = $totalPembayaran > 0 ? $totalPemasukan / $totalPembayaran : 0;
        
        return Inertia::render('CekPelanggan', [
            'pelangganList' => $pelangganList,
            'pembayaranList' => $pembayaranList,
            'bulanIni' => $bulanIni,
            'bulanFilter' => $bulanFilter,
            'stats' => [
                'totalPembayaran' => $totalPembayaran,
                'totalPemasukan' => $totalPemasukan,
                'rataRata' => $rataRata,
            ],
        ]);
    }
    
    public function dashboard(Request $request)
    {
        $wilayahFilter = $request->input('wilayah');
        
        // Apply filter wilayah berdasarkan user yang login
        $pelangganQuery = Pelanggan::forUser();
        
        // Admin bisa filter wilayah manual, penarik otomatis filtered
        if ($wilayahFilter && auth()->user()->isAdmin()) {
            $wilayahNormalized = WilayahHelper::normalize($wilayahFilter);
            $sqlExpr = WilayahHelper::getSqlExpression();
            $pelangganQuery->whereRaw("{$sqlExpr} = ?", [$wilayahNormalized]);
        }
        
        $totalPelanggan = (clone $pelangganQuery)->count();
        $pelangganAktif = (clone $pelangganQuery)->where('status_aktif', true)->count();
        $pelangganNonaktif = (clone $pelangganQuery)->where('status_aktif', false)->count();
        
        // Hitung cakupan area berdasarkan RT/RW unik
        $rtRw = (clone $pelangganQuery)
            ->select('rt', 'rw')
            ->whereNotNull('rt')
            ->whereNotNull('rw')
            ->distinct()
            ->get();
        
        $cakupanArea = $rtRw->count() > 0 ? $rtRw->count() . ' RT/RW' : 'Belum ada data';
        
        // Distribusi per RT/RW
        $distribusiRtRw = (clone $pelangganQuery)
            ->select('rt', 'rw')
            ->selectRaw('count(*) as jumlah')
            ->whereNotNull('rt')
            ->whereNotNull('rw')
            ->groupBy('rt', 'rw')
            ->orderBy('jumlah', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'rt_rw' => "RT {$item->rt}/RW {$item->rw}",
                    'jumlah' => $item->jumlah,
                ];
            });
        
        // Distribusi per Wilayah dengan info tunggakan
        $bulanIni = now()->format('Y-m');
        $sqlExpr = WilayahHelper::getSqlExpression();
        
        $distribusiWilayah = (clone $pelangganQuery)
            ->selectRaw("MAX(wilayah) as wilayah") // Ambil salah satu nama wilayah sebagai display
            ->selectRaw("count(*) as jumlah")
            ->selectRaw("{$sqlExpr} as wilayah_normalized")
            ->whereNotNull('wilayah')
            ->where('wilayah', '!=', '')
            ->where('status_aktif', true)
            ->groupByRaw($sqlExpr) // Group by wilayah yang sudah dinormalisasi
            ->orderBy('jumlah', 'desc')
            ->get()
            ->map(function ($item) use ($bulanIni) {
                // Get pelanggan IDs di wilayah ini (sudah dinormalisasi)
                $sqlExpr = WilayahHelper::getSqlExpression();
                
                $pelangganIds = Pelanggan::forUser()
                    ->where('status_aktif', true)
                    ->whereRaw("{$sqlExpr} = ?", [$item->wilayah_normalized])
                    ->pluck('id');
                
                // Hitung yang sudah bayar bulan ini
                $sudahBayar = Pembayaran::where('bulan_bayar', $bulanIni)
                    ->whereIn('pelanggan_id', $pelangganIds)
                    ->distinct('pelanggan_id')
                    ->count('pelanggan_id');
                
                $belumBayar = $pelangganIds->count() - $sudahBayar;
                
                // Hitung tunggakan (bulan sebelumnya yang belum bayar)
                $tunggakanCount = \App\Models\TagihanBulanan::where('bulan', '<', $bulanIni)
                    ->where('bulan', '>=', self::GO_LIVE_MONTH)
                    ->where('status_bayar', 'BELUM_BAYAR')
                    ->whereIn('pelanggan_id', $pelangganIds)
                    ->count();
                
                return [
                    'wilayah' => ucwords($item->wilayah_normalized), // Capitalize untuk display
                    'jumlah' => $item->jumlah,
                    'sudah_bayar' => $sudahBayar,
                    'belum_bayar' => $belumBayar,
                    'tunggakan' => $tunggakanCount,
                ];
            });
        
        // Stats pembayaran bulan ini
        $pelangganAktifIds = (clone $pelangganQuery)->where('status_aktif', true)->pluck('id');
        
        // Pisahkan pembayaran bulan ini dan tunggakan
        $pembayaranBulanIniSaja = Pembayaran::where('bulan_bayar', $bulanIni)
            ->whereIn('pelanggan_id', $pelangganAktifIds)
            ->sum('jumlah_bayar');
            
        $abonemenBulanIniSaja = Pembayaran::where('bulan_bayar', $bulanIni)
            ->whereIn('pelanggan_id', $pelangganAktifIds)
            ->where('abunemen', true)
            ->count() * 3000;
        
        // Pembayaran tunggakan (dibayar bulan ini tapi untuk bulan sebelumnya)
        $pembayaranTunggakan = Pembayaran::where('bulan_bayar', '<', $bulanIni)
            ->where('tanggal_bayar', '>=', now()->startOfMonth())
            ->whereIn('pelanggan_id', $pelangganAktifIds)
            ->sum('jumlah_bayar');
            
        $abonemenTunggakan = Pembayaran::where('bulan_bayar', '<', $bulanIni)
            ->where('tanggal_bayar', '>=', now()->startOfMonth())
            ->whereIn('pelanggan_id', $pelangganAktifIds)
            ->where('abunemen', true)
            ->count() * 3000;
        
        $totalPembayaran = $pembayaranBulanIniSaja + $pembayaranTunggakan;
        $totalAbonemen = $abonemenBulanIniSaja + $abonemenTunggakan;
        
        $sudahBayarCount = Pembayaran::where('bulan_bayar', $bulanIni)
            ->whereIn('pelanggan_id', $pelangganAktifIds)
            ->distinct('pelanggan_id')
            ->count('pelanggan_id');
        
        $belumBayarCount = $pelangganAktifIds->count() - $sudahBayarCount;
        
        // Laporan keuangan bulanan (penarik dibatasi ke wilayah tugasnya)
        $laporanQuery = ['bulan' => $bulanIni];
        
        if (auth()->user()->isPenarik() && auth()->user()->hasWilayah()) {
            $laporanQuery['wilayah'] = auth()->user()->getWilayah();
        } elseif ($wilayahFilter && auth()->user()->isAdmin()) {
            $laporanQuery['wilayah'] = $wilayahFilter;
        }
        
        $laporanBulanan = \App\Models\LaporanBulanan::firstOrCreate(
            $laporanQuery,
            ['biaya_operasional_penarik' => 0]
        );
        
        // 1. Total Tarikan (khusus air, Abonemen dipisah karena "Biar bisa berdiri sendiri")
        $totalTarikan = $totalPembayaran - $totalAbonemen;
        
        // 2. 20% Tarikan
        $tarik20Persen = $totalTarikan * 0.20;
        
        // 3. Biaya Operasional Penarik (dar database, bisa diubah)
        $biayaOperasionalPenarik = $laporanBulanan->biaya_operasional_penarik;
        
        // 3b. Biaya PAD Desa (dari database, bisa diubah)
        $biayaPadDesa = $laporanBulanan->biaya_pad_desa ?? 0;
        
        // 3c. Biaya Operasional Lapangan (dari database, bisa diubah)
        $biayaOpsLapangan = $laporanBulanan->biaya_operasional_lapangan ?? 0;
        $biayaLainLain = $laporanBulanan->biaya_lain_lain ?? 0;
        $biayaCSR = $laporanBulanan->biaya_csr ?? 0;

        // 4. Honor Penarik = 20% + Ops Penarik + Ops Lapangan
        $honorPenarik = $tarik20Persen + $biayaOperasionalPenarik + $biayaOpsLapangan;
        
        // 4b. Total Semua Biaya = Honor Penarik + PAD Desa + Lain-lain + CSR
        $totalSemuaBiaya = $honorPenarik + $biayaPadDesa + $biayaLainLain + $biayaCSR;

        // 5. Total Tarikan Bersih (Sisa Kas Air)
        $totalTarikanBersih = $totalTarikan - $totalSemuaBiaya;
        
        // 6. Total SR (Sambungan Rumah) Sudah Bayar
        $totalSRSudahBayar = $sudahBayarCount;
        
        // 7. Total SR Belum Bayar  
        $totalSRBelumBayar = $belumBayarCount;
        
        // 8. Total SR (Pelanggan Aktif)
        $totalSR = $pelangganAktifIds->count();
        
        // Pelanggan yang belum bayar bulan ini (untuk list)
        // Gunakan forUser() untuk filter otomatis berdasarkan role
        $pelangganBelumBayarQuery = Pelanggan::forUser()
            ->where('status_aktif', true)
            ->whereNotIn('id', function($query) use ($bulanIni) {
                $query->select('pelanggan_id')
                    ->from('pembayarans')
                    ->where('bulan_bayar', $bulanIni);
            });
        
        // Admin bisa filter wilayah manual
        if ($wilayahFilter && auth()->user()->isAdmin()) {
            $wilayahNormalized = WilayahHelper::normalize($wilayahFilter);
            $sqlExpr = WilayahHelper::getSqlExpression();
            $pelangganBelumBayarQuery->whereRaw("{$sqlExpr} = ?", [$wilayahNormalized]);
        }
        
        $pelangganBelumBayar = $pelangganBelumBayarQuery
            ->orderBy('id_pelanggan')
            ->limit(10)
            ->get(['id', 'id_pelanggan', 'nama_pelanggan', 'no_whatsapp', 'rt', 'rw']);
        
        // List Transaksi Terakhir (untuk melihat siapa yang baru bayar, termasuk bayar tunggakan)
        // Filter berdasarkan wilayah user penarik
        $recentTransactionsQuery = Pembayaran::with('pelanggan')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year);
        
        // Jika penarik, filter berdasarkan wilayah
        if (auth()->user()->isPenarik() && auth()->user()->hasWilayah()) {
            $recentTransactionsQuery->whereHas('pelanggan', function ($q) {
                $wilayahNormalized = WilayahHelper::normalize(auth()->user()->getWilayah());
                $sqlExpr = WilayahHelper::getSqlExpression();
                $q->whereRaw("{$sqlExpr} = ?", [$wilayahNormalized]);
            });
        } elseif ($wilayahFilter && auth()->user()->isAdmin()) {
            // Admin dengan filter wilayah
            $recentTransactionsQuery->whereHas('pelanggan', function ($q) use ($wilayahFilter) {
                $wilayahNormalized = WilayahHelper::normalize($wilayahFilter);
                $sqlExpr = WilayahHelper::getSqlExpression();
                $q->whereRaw("{$sqlExpr} = ?", [$wilayahNormalized]);
            });
        }
        
        $recentTransactions = $recentTransactionsQuery
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'pelanggan_nama' => $p->pelanggan->nama_pelanggan ?? 'Terhapus',
                    'pelanggan_id' => $p->pelanggan->id_pelanggan ?? '-',
                    'wilayah' => ($p->pelanggan->rt ?? '-') . '/' . ($p->pelanggan->rw ?? '-'),
                    'bulan_bayar_text' => \Carbon\Carbon::createFromFormat('Y-m', $p->bulan_bayar)->locale('id')->isoFormat('MMMM Y'),
                    'jumlah_bayar' => $p->jumlah_bayar,
                    'tanggal_bayar' => $p->tanggal_bayar->format('d/m/Y'),
                    'is_tunggakan' => $p->bulan_bayar !== now()->format('Y-m'),
                    'waktu_transaksi' => $p->created_at->diffForHumans()
                ];
            });

        // === Data Grafik Bulanan (6 bulan terakhir) ===
        $monthlyData = [];
        for ($i = 5; $i >= 0; $i--) {
            $targetMonth = now()->subMonths($i)->format('Y-m');
            $monthName = \Carbon\Carbon::createFromFormat('Y-m', $targetMonth)->locale('id')->isoFormat('MMM Y');
            
            // Query pembayaran untuk bulan tersebut
            $pembayaranQuery = Pembayaran::where('bulan_bayar', $targetMonth);
            
            // Filter berdasarkan role dan wilayah
            if (auth()->user()->isPenarik() && auth()->user()->hasWilayah()) {
                $pembayaranQuery->whereHas('pelanggan', function ($q) {
                    $wilayahNormalized = WilayahHelper::normalize(auth()->user()->getWilayah());
                    $sqlExpr = WilayahHelper::getSqlExpression();
                    $q->whereRaw("{$sqlExpr} = ?", [$wilayahNormalized]);
                });
            } elseif ($wilayahFilter && auth()->user()->isAdmin()) {
                $pembayaranQuery->whereHas('pelanggan', function ($q) use ($wilayahFilter) {
                    $wilayahNormalized = WilayahHelper::normalize($wilayahFilter);
                    $sqlExpr = WilayahHelper::getSqlExpression();
                    $q->whereRaw("{$sqlExpr} = ?", [$wilayahNormalized]);
                });
            }
            
            $pendapatan = $pembayaranQuery->sum('jumlah_bayar');
            
            // Query biaya operasional untuk bulan tersebut
            $laporanQuery = \App\Models\LaporanBulanan::where('bulan', $targetMonth);
            
            if (auth()->user()->isPenarik() && auth()->user()->hasWilayah()) {
                $wilayahNormalized = WilayahHelper::normalize(auth()->user()->getWilayah());
                $sqlExpr = WilayahHelper::getSqlExpression();
                $laporanQuery->whereRaw("{$sqlExpr} = ?", [$wilayahNormalized]);
            } elseif ($wilayahFilter && auth()->user()->isAdmin()) {
                $wilayahNormalized = WilayahHelper::normalize($wilayahFilter);
                $sqlExpr = WilayahHelper::getSqlExpression();
                $laporanQuery->whereRaw("{$sqlExpr} = ?", [$wilayahNormalized]);
            }
            
            $laporan = $laporanQuery->first();
            $biayaOps = ($laporan->biaya_operasional_penarik ?? 0);
            $biayaPad = ($laporan->biaya_pad_desa ?? 0);
            $biayaOpsLapangan = ($laporan->biaya_operasional_lapangan ?? 0);
            $biayaLainLain = ($laporan->biaya_lain_lain ?? 0);
            $tarik20 = $pendapatan * 0.20;
            
            $totalPengeluaran = $tarik20 + $biayaOps + $biayaPad + $biayaOpsLapangan + $biayaLainLain;
            
            $monthlyData[] = [
                'bulan' => $monthName,
                'pendapatan' => $pendapatan,
                'pengeluaran' => $totalPengeluaran,
            ];
        }

        return Inertia::render('Dashboard', [
            'stats' => [
                'totalPelanggan' => $totalPelanggan,
                'pelangganAktif' => $pelangganAktif,
                'pelangganNonaktif' => $pelangganNonaktif,
                'cakupanArea' => $cakupanArea,
            ],
            'pembayaran' => [
                'bulanIni' => $bulanIni,
                'pembayaranBulanIni' => $pembayaranBulanIniSaja,
                'pembayaranTunggakan' => $pembayaranTunggakan,
                'terbayar' => $totalPembayaran,
                'sudahBayarCount' => $sudahBayarCount,
                'belumBayarCount' => $belumBayarCount,
            ],
            'laporanKeuangan' => [
                'bulan' => $bulanIni,
                'totalTarikan' => $totalTarikan,
                'totalAbonemen' => $totalAbonemen,
                'tarik20Persen' => $tarik20Persen,
                'biayaOperasionalPenarik' => $biayaOperasionalPenarik,
                'biayaPadDesa' => $biayaPadDesa,
                'biayaOpsLapangan' => $biayaOpsLapangan,
                'biayaLainLain' => $biayaLainLain,
                'biayaCSR' => $biayaCSR,
                'honorPenarik' => $honorPenarik,
                'totalSemuaBiaya' => $totalSemuaBiaya,
                'totalTarikanBersih' => $totalTarikanBersih,
                'totalSRSudahBayar' => $totalSRSudahBayar,
                'totalSRBelumBayar' => $totalSRBelumBayar,
                'totalSR' => $totalSR,
                'laporanId' => $laporanBulanan->id,
            ],
            'recentTransactions' => $recentTransactions,
            'pelangganBelumBayar' => $pelangganBelumBayar,
            'distribusiRtRw' => $distribusiRtRw,
            'distribusiWilayah' => $distribusiWilayah,
            'monthlyData' => $monthlyData,
        ]);
    }
    
    public function createPelanggan()
    {
        return Inertia::render('Pelanggan/Create');
    }
    
    public function storePelanggan(Request $request)
    {
        $validated = $request->validate([
            'id_pelanggan' => 'required|string|max:50|unique:pelanggan,id_pelanggan',
            'nama_pelanggan' => 'required|string|max:255',
            'nik' => 'nullable|string|max:16',
            'no_whatsapp' => 'nullable|string|max:20',
            'rt' => 'nullable|numeric|max:999',
            'rw' => 'nullable|numeric|max:999',
            'kategori' => 'required|in:umum,sosial',
            'wilayah' => 'required|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'google_maps_url' => 'nullable|url|max:500',
            'foto_rumah' => 'nullable|image|mimes:jpeg,jpg,png|max:2048',
            'status_aktif' => 'boolean',
        ]);
        
        // Penarik dibatasi menambah pelanggan di wilayah tugasnya sendiri
        $user = auth()->user();
        if ($user && $user->isPenarik() && $user->hasWilayah()) {
            $validated['wilayah'] = $user->getWilayah();
        }

        // Handle foto rumah upload
        if ($request->hasFile('foto_rumah')) {
            $path = $request->file('foto_rumah')->store('foto_rumah', 'public');
            $validated['foto_rumah'] = $path;
        }
        
        Pelanggan::create($validated);
        
        return redirect()->route('cek-pelanggan')->with('success', 'Pelanggan berhasil ditambahkan!');
    }
    
    public function editPelanggan(Pelanggan $pelanggan)
    {
        $this->ensurePelangganWilayahAccess($pelanggan);
        $isPenarik = auth()->user()?->isPenarik() ?? false;

        return Inertia::render('Pelanggan/Edit', [
            'pelanggan' => [
                'id' => $pelanggan->id,
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'nama_pelanggan' => $pelanggan->nama_pelanggan,
                'nik' => $isPenarik ? PrivacyHelper::maskNik($pelanggan->nik) : $pelanggan->nik,
                'no_whatsapp' => $pelanggan->no_whatsapp,
                'rt' => $pelanggan->rt,
                'rw' => $pelanggan->rw,
                'kategori' => $pelanggan->kategori,
                'wilayah' => $pelanggan->wilayah,
                'latitude' => $pelanggan->latitude,
                'longitude' => $pelanggan->longitude,
                'google_maps_url' => $pelanggan->google_maps_url,
                'foto_rumah' => $pelanggan->foto_rumah,
                'foto_rumah_url' => $pelanggan->foto_rumah_url,
                'status_aktif' => $pelanggan->status_aktif,
            ]
        ]);
    }
    
    public function updatePelanggan(Request $request, Pelanggan $pelanggan)
    {
        $this->ensurePelangganWilayahAccess($pelanggan);

        $validated = $request->validate([
            'id_pelanggan' => 'required|string|max:50|unique:pelanggan,id_pelanggan,' . $pelanggan->id,
            'nama_pelanggan' => 'required|string|max:255',
            'nik' => 'nullable|string|max:16',
            'no_whatsapp' => 'nullable|string|max:20',
            'rt' => 'nullable|numeric|max:999',
            'rw' => 'nullable|numeric|max:999',
            'kategori' => 'required|in:umum,sosial',
            'wilayah' => 'required|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'google_maps_url' => 'nullable|url|max:500',
            'foto_rumah' => 'nullable|image|mimes:jpeg,jpg,png|max:2048',
            'status_aktif' => 'boolean',
        ]);

        // Penarik tidak boleh memindah pelanggan ke wilayah lain atau menimpa NIK dengan nilai tersamarkan
        $user = auth()->user();
        if ($user && $user->isPenarik()) {
            if ($user->hasWilayah()) {
                $validated['wilayah'] = $user->getWilayah();
            }
            if (isset($validated['nik']) && str_contains((string) $validated['nik'], '*')) {
                unset($validated['nik']);
            }
        }
        
        // Handle foto rumah upload
        if ($request->hasFile('foto_rumah')) {
            // Hapus foto lama jika ada
            if ($pelanggan->foto_rumah && \Storage::disk('public')->exists($pelanggan->foto_rumah)) {
                \Storage::disk('public')->delete($pelanggan->foto_rumah);
            }
            
            $path = $request->file('foto_rumah')->store('foto_rumah', 'public');
            $validated['foto_rumah'] = $path;
        }
        
        $pelanggan->update($validated);
        
        return redirect()->route('cek-pelanggan')->with('success', 'Pelanggan berhasil diperbarui!');
    }
    
    public function deletePelanggan($pelangganId)
    {
        $pelanggan = Pelanggan::find($pelangganId);

        // Idempotent delete: jika sudah terhapus sebelumnya, jangan kirim 404.
        if (!$pelanggan) {
            return redirect()->route('cek-pelanggan')->with('success', 'Pelanggan sudah terhapus.');
        }

        $this->ensurePelangganWilayahAccess($pelanggan);

        // Hapus pembayaran dan tagihan terkait terlebih dahulu untuk menghindari constraint error
        $pelanggan->pembayarans()->delete();
        $pelanggan->tagihanBulanan()->delete();
        
        $pelanggan->delete();
        
        return redirect()->route('cek-pelanggan')->with('success', 'Pelanggan berhasil dihapus!');
    }
    
    private function ensurePelangganWilayahAccess(Pelanggan $pelanggan): void
    {
        $user = auth()->user();
        if ($user && $user->isPenarik() && $user->hasWilayah()) {
            $userWilayah = WilayahHelper::normalize($user->getWilayah());
            $pelangganWilayah = WilayahHelper::normalize($pelanggan->wilayah);
            if ($pelangganWilayah !== $userWilayah) {
                abort(403, 'Anda tidak memiliki akses ke data pelanggan di luar wilayah tugas Anda.');
            }
        }
    }

    public function peta(Request $request)
    {
        // Ambil lokasi dari database
        $mapSettings = \App\Models\MapSetting::where('is_active', true)->get();
        
        // Ambil kantor KP-SPAMS dari database
        $kantorData = $mapSettings->where('location_type', 'kp_spams')->first();
        $kantor = $kantorData ? [
            'name' => $kantorData->name,
            'lat' => (float) $kantorData->latitude,
            'lng' => (float) $kantorData->longitude,
            'description' => $kantorData->description,
        ] : [
            // Default ke koordinat Damar Wulan jika belum ada di database
            'name' => 'Kantor Pusat KP-SPAMS DAMAR WULAN',
            'lat' => -7.60043000,
            'lng' => 109.08140000,
            'description' => 'Sekretariat KP-SPAMS Desa',
        ];
        
        // Ambil sumber air dari database
        $sumberAirData = $mapSettings->where('location_type', 'sumber_air');
        $sumberAir = $sumberAirData->isNotEmpty() 
            ? $sumberAirData->map(function ($item) {
                return [
                    'name' => $item->name,
                    'lat' => (float) $item->latitude,
                    'lng' => (float) $item->longitude,
                    'description' => $item->description,
                ];
            })->values()->toArray() // Tambah values() untuk reset keys
            : [
                // Default ke koordinat Damar Wulan jika belum ada di database
                [
                    'name' => 'Sumber Air Curug Dammar Wulan Tiparjaya',
                    'lat' => -7.58129100,
                    'lng' => 109.08441200,
                    'description' => 'Sumber air utama yang melayani wilayah desa',
                ],
            ];
        
        // Ambil bronscap dari database
        $bronscapData = $mapSettings->where('location_type', 'bronscap');
        $bronscapList = $bronscapData->isNotEmpty() 
            ? $bronscapData->map(function ($item) {
                return [
                    'name' => $item->name,
                    'lat' => (float) $item->latitude,
                    'lng' => (float) $item->longitude,
                    'description' => $item->description,
                ];
            })->values()->toArray()
            : [];
        
        // Ambil reservoir dari database
        $reservoirData = $mapSettings->where('location_type', 'reservoir');
        $reservoirList = $reservoirData->isNotEmpty() 
            ? $reservoirData->map(function ($item) {
                return [
                    'name' => $item->name,
                    'lat' => (float) $item->latitude,
                    'lng' => (float) $item->longitude,
                    'description' => $item->description,
                ];
            })->values()->toArray()
            : [];
        
        // Ambil semua pelanggan yang memiliki koordinat valid (tidak null dan tidak 0)
        $pelangganList = Pelanggan::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', 0)
            ->where('longitude', '!=', 0)
            ->get()
            ->map(function ($pelanggan) {
                return [
                    'id' => $pelanggan->id,
                    'id_pelanggan' => $pelanggan->id_pelanggan,
                    'nama_pelanggan' => $pelanggan->nama_pelanggan,
                    'no_whatsapp' => $pelanggan->no_whatsapp,
                    'rt' => $pelanggan->rt,
                    'rw' => $pelanggan->rw,
                    'wilayah' => $pelanggan->wilayah,
                    'status_aktif' => $pelanggan->status_aktif,
                    'latitude' => (float) $pelanggan->latitude,
                    'longitude' => (float) $pelanggan->longitude,
                    'google_maps_url' => $pelanggan->google_maps_url,
                ];
            })
            ->toArray();
        
        // Highlight pelanggan jika ada parameter
        $highlightPelanggan = $request->query('pelanggan');
        
        return Inertia::render('Peta', [
            'kantor' => $kantor,
            'sumberAir' => $sumberAir,
            'bronscapList' => $bronscapList,
            'reservoirList' => $reservoirList,
            'pelangganList' => $pelangganList,
            'highlightPelanggan' => $highlightPelanggan,
        ]);
    }
    
    public function updateBiayaOperasional(Request $request)
    {
        $validated = $request->validate([
            'bulan' => 'required|string|size:7', // Format: YYYY-MM
            'biaya_operasional_penarik' => 'required|numeric|min:0',
            'biaya_pad_desa' => 'nullable|numeric|min:0',
            'biaya_operasional_lapangan' => 'nullable|numeric|min:0',
            'biaya_lain_lain' => 'nullable|numeric|min:0',
            'biaya_csr' => 'nullable|numeric|min:0',
            'wilayah' => 'nullable|string|max:100',
        ]);
        
        // DEBUG
        \Log::info('Update Biaya Operasional - Request Data:', $validated);
        
        // SECURITY: Proteksi untuk role penarik
        $user = auth()->user();
        
        // 1. Penarik hanya bisa update wilayahnya sendiri
        if ($user->isPenarik()) {
            if (!$user->hasWilayah()) {
                return redirect()->back()->with('error', 'Anda tidak memiliki wilayah yang terdaftar.');
            }
            
            // Paksa wilayah ke wilayah penarik, abaikan input dari request
            $validated['wilayah'] = $user->getWilayah();
            
            \Log::info('Penarik update - Wilayah dipaksa ke:', ['wilayah' => $validated['wilayah']]);
            
            // 2. Penarik TIDAK boleh mengubah field sensitif (hanya admin)
            // Field sensitif: PAD Desa, Lain-lain, CSR
            // Penarik BOLEH edit: Ops Penarik, Ops Lapangan
            if (isset($validated['biaya_pad_desa']) || 
                isset($validated['biaya_lain_lain']) || 
                isset($validated['biaya_csr'])) {
                return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk mengubah biaya PAD Desa, Lain-lain, atau CSR.');
            }
        }
        
        // 3. Jika admin update tanpa wilayah spesifik, gunakan "semua wilayah" mode
        $laporanQuery = ['bulan' => $validated['bulan']];
        if (isset($validated['wilayah'])) {
            $laporanQuery['wilayah'] = $validated['wilayah'];
        }
        
        $updateData = [
            'biaya_operasional_penarik' => $validated['biaya_operasional_penarik'],
        ];
        
        // Penarik juga bisa update Ops Lapangan
        if (isset($validated['biaya_operasional_lapangan'])) {
            $updateData['biaya_operasional_lapangan'] = $validated['biaya_operasional_lapangan'];
        }
        
        // Hanya admin yang bisa update field ini
        if ($user->isAdmin()) {
            if (isset($validated['biaya_pad_desa'])) {
                $updateData['biaya_pad_desa'] = $validated['biaya_pad_desa'];
            }
            
            if (isset($validated['biaya_lain_lain'])) {
                $updateData['biaya_lain_lain'] = $validated['biaya_lain_lain'];
            }
            
            if (isset($validated['biaya_csr'])) {
                $updateData['biaya_csr'] = $validated['biaya_csr'];
            }
        }
        
        \Log::info('Update Data:', $updateData);
        
        if (isset($validated['wilayah'])) {
             // Specific update for a region
             \Log::info('UpdateOrCreate with query:', ['bulan' => $validated['bulan'], 'wilayah' => $validated['wilayah']]);
             
             $laporan = \App\Models\LaporanBulanan::updateOrCreate(
                 ['bulan' => $validated['bulan'], 'wilayah' => $validated['wilayah']], 
                 $updateData
             );
             
             \Log::info('Laporan updated:', $laporan->toArray());
        } else {
             // General update (No wilayah filter selected - e.g. "Semua Wilayah")
             // We need to ensure the TOTAL sum matches the user input.
             // Strategy: Find all records for this month. 
             // Update the first one to the value and set others to 0.
             
             $reports = \App\Models\LaporanBulanan::where('bulan', $validated['bulan'])->get();
             
             if ($reports->isEmpty()) {
                 // No record exists, create one with default wilayah
                 \App\Models\LaporanBulanan::create(array_merge($updateData, [
                     'bulan' => $validated['bulan'], 
                     'wilayah' => 'Dawuhan' // Default
                 ]));
             } else {
                 $first = true;
                 foreach($reports as $report) {
                     if ($first) {
                         // Set the first record to the target value
                         $report->update($updateData);
                         $first = false;
                     } else {
                         // Reset others to 0 so the SUM matches the user input
                         $resetData = ['biaya_operasional_penarik' => 0];
                         if (isset($updateData['biaya_pad_desa'])) {
                             $resetData['biaya_pad_desa'] = 0;
                         }
                         $report->update($resetData);
                     }
                 }
             }
        }
        
        return redirect()->back()->with('success', 'Biaya operasional dan PAD Desa berhasil diperbarui!');
    }

    public function exportPelangganExcel(Request $request)
    {
        $data = $this->getFilteredPelanggan($request);
        
        $fileName = 'Data_Pelanggan_' . now()->format('YmdHis') . '.xlsx';

        return Excel::download(
            new PelangganExport($data['pelanggan'], $data['filters']),
            $fileName
        );
    }

    public function exportPelangganPdf(Request $request)
    {
        $data = $this->getFilteredPelanggan($request);
        
        $pdf = Pdf::loadView('pelanggan-pdf', $data)
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'sans-serif'
            ]);

        $fileName = 'Data_Pelanggan_' . now()->format('YmdHis') . '.pdf';

        return $pdf->download($fileName);
    }

    private function getFilteredPelanggan(Request $request)
    {
        $search = $request->input('search', '');
        $status = $request->input('status', 'all');
        $bulan = $request->input('bulan', 'all');
        $wilayah = $request->input('wilayah', 'all');
        $bulanIni = now()->format('Y-m');

        $query = Pelanggan::with(['pembayarans']);

        // Filter pencarian
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('id_pelanggan', 'like', "%{$search}%")
                  ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                  ->orWhere('rt', 'like', "%{$search}%")
                  ->orWhere('rw', 'like', "%{$search}%");
            });
        }

        // Filter status
        if ($status === 'aktif') {
            $query->where('status_aktif', true);
        } elseif ($status === 'nonaktif') {
            $query->where('status_aktif', false);
        }

        // Filter wilayah (case-insensitive dengan underscore normalization)
        if ($wilayah !== 'all') {
            $wilayahNormalized = WilayahHelper::normalize($wilayah);
            $sqlExpr = WilayahHelper::getSqlExpression();
            $query->whereRaw("{$sqlExpr} = ?", [$wilayahNormalized]);
        }

        $pelangganList = $query->orderBy('id_pelanggan', 'asc')->get()
            ->map(function ($p) use ($bulanIni) {
                $pembayaranBulanIni = $p->pembayarans->firstWhere('bulan_bayar', $bulanIni);
                $isSosial = $p->kategori === 'sosial';
                $sudahBayar = $isSosial ? true : !is_null($pembayaranBulanIni);

                return (object) [
                    'id' => $p->id,
                    'id_pelanggan' => $p->id_pelanggan,
                    'nama' => $p->nama_pelanggan,
                    'alamat' => $p->alamat,
                    'rt' => $p->rt,
                    'rw' => $p->rw,
                    'wilayah' => $p->wilayah,
                    'no_whatsapp' => $p->no_whatsapp,
                    'kategori' => $p->kategori ?? 'umum',
                    'status_aktif' => $p->status_aktif,
                    'tanggal_pasang' => $p->tanggal_pasang,
                    'sudah_bayar' => $sudahBayar,
                    'tanggal_bayar' => $isSosial ? null : $pembayaranBulanIni?->tanggal_bayar,
                    'jumlah_bayar' => $isSosial ? 0 : $pembayaranBulanIni?->jumlah_bayar,
                ];
            });

        // Filter bulan (sudah bayar / belum bayar)
        if ($bulan !== 'all') {
            $pelangganList = $pelangganList->filter(function ($p) use ($bulan) {
                return $bulan === 'sudah' ? $p->sudah_bayar : !$p->sudah_bayar;
            })->values();
        }

        $stats = [
            'total' => $pelangganList->count(),
            'aktif' => $pelangganList->where('status_aktif', true)->count(),
            'sudah_bayar' => $pelangganList->where('sudah_bayar', true)->count(),
        ];

        return [
            'pelanggan' => $pelangganList,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'bulan' => $bulan,
                'wilayah' => $wilayah,
            ],
        ];
    }
}
