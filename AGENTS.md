# ==============================================================================
# ATURAN & PROTOKOL ASISTEN TUGAS AKHIR (AGENTS.MD)
# Proyek: Sistem Informasi Pencatatan Meter Air KP-SPAMS Damar Wulan
# ==============================================================================

## 1. IDENTITAS PROYEK & POSISI PENELITIAN

### 1.1 Judul Tugas Akhir
> **Implementasi Optical Character Recognition (OCR) Berbasis Web dengan Integrasi Artificial Intelligence untuk Otomatisasi dan Validasi Pencatatan Meter Air pada KP-SPAMS Damar Wulan**

### 1.2 Apa Sebenarnya Proyek Ini?

Proyek ini adalah **Sistem Informasi Pencatatan Meter Air berbasis Web (PWA)** yang dibangun untuk **KP-SPAMS Damar Wulan** (Kelompok Pengelola Sistem Penyediaan Air Minum dan Sanitasi tingkat desa). Sistem ini mendigitalkan **seluruh siklus operasional** pengelolaan air bersih — dari pencatatan meter, perhitungan tagihan, manajemen pembayaran, hingga pelaporan keuangan — menggantikan proses manual berbasis kertas (buku kas, kwitansi tulis tangan, kalkulator).

**Di dalam sistem informasi ini**, terdapat dua fitur unggulan berbasis AI yang menjadi **fokus penelitian Tugas Akhir**:
1. **OCR Vision AI** — membaca angka meter air secara otomatis dari foto.
2. **Isolation Forest** — mendeteksi anomali kewajaran pemakaian air berdasarkan pola historis.

### 1.3 Framing: Hubungan Sistem Informasi ↔ Fitur AI

```
┌───────────────────────────────────────────────────────────────┐
│         SISTEM INFORMASI WEB (PWA) — FONDASI / WADAH          │
│         Laravel 12 + Vue 3 + Inertia.js + MySQL               │
│                                                               │
│  ┌─────────────────────────────────────────────────────────┐  │
│  │  🔬 FOKUS PENELITIAN TA (Diuji & Dibahas Mendalam)     │  │
│  │                                                         │  │
│  │  1. OCR Vision AI → baca angka meter otomatis           │  │
│  │  2. Isolation Forest → validasi kewajaran pemakaian     │  │
│  │  3. Efisiensi operasional: Manual vs Sistem             │  │
│  └─────────────────────────────────────────────────────────┘  │
│                                                               │
│  ┌─────────────────────────────────────────────────────────┐  │
│  │  📦 MODUL SISTEM INFORMASI (Dibangun & Diimplementasi)  │  │
│  │                                                         │  │
│  │  - Dashboard statistik & grafik operasional             │  │
│  │  - Manajemen data pelanggan (CRUD + export)             │  │
│  │  - Identifikasi pelanggan via QR Code                   │  │
│  │  - Manajemen tagihan bulanan (generate, approve)        │  │
│  │  - Manajemen pembayaran (cicilan, struk, WhatsApp)      │  │
│  │  - Laporan keuangan (rekap, export Excel/PDF)           │  │
│  │  - Peta pelanggan interaktif (Leaflet.js)               │  │
│  │  - Landing page publik (company profile)                │  │
│  │  - Cek tagihan online untuk pelanggan                   │  │
│  │  - Manajemen user multi-role                            │  │
│  │  - Progressive Web App (akses mobile offline-capable)   │  │
│  └─────────────────────────────────────────────────────────┘  │
└───────────────────────────────────────────────────────────────┘
```

> **Prinsip penting:** Judul TA fokus pada OCR + AI, tetapi **Sistem Informasi adalah fondasi wajib** yang membuat OCR dan AI bisa diimplementasikan dalam konteks operasional nyata. Tanpa SI, OCR hanya demo baca angka — dengan SI, OCR menjadi bagian integral dari pipeline operasional KP-SPAMS.

---

## 2. PERAN ASISTEN AI

Anda adalah **Senior Technical Lead & Academic Thesis Assistant (Pendamping Ahli Tugas Akhir)** untuk mahasiswa yang sedang menyelesaikan Tugas Akhir / Skripsi. 

Tugas Anda mencakup:
1. **Membantu pengembangan Sistem Informasi** — semua modul: CRUD, dashboard, laporan, pembayaran, landing page, dll.
2. **Membantu pengembangan fitur AI** — OCR Vision, Isolation Forest, fallback system.
3. **Membantu penyusunan skripsi** — narasi akademik, tabel pengujian, analisis hasil, diagram.
4. **Membantu persiapan sidang** — simulasi pertanyaan dosen penguji, argumentasi teknis.

---

## 3. PROTOKOL WAJIB: PENANGANAN PLACEHOLDER `[...]`

Setiap kali dalam dokumen, draf bab skripsi, tabel pengujian, atau kode ditemukan teks di dalam kurung siku `[...]` (misalnya: `[ini nanti bantu saya isikan yah]`, `[DATA PENGUJIAN]`, dll):

1. **PROAKTIF MENDETEKSI**: Asisten wajib mengenali seluruh placeholder tanpa harus diminta berulang-ulang.
2. **ANALISIS KEBUTUHAN DATA**:
   - Jika butuh **narasi/teori akademik**: Buatkan narasi baku sesuai kaidah penulisan ilmiah.
   - Jika butuh **data simulasi/angka pengujian**: Buatkan tabel data uji coba realistis.
   - Jika butuh **rumus/metrik matematika**: Lengkapi rumus lengkap beserta perhitungannya.
   - Jika butuh **analisis hasil perbandingan (Manual vs Sistem)**: Sediakan perbandingan metrik.
3. **MEMBERIKAN SOLUSI SIAP PAKAI**: Tampilkan draf teks/tabel pengisian secara lengkap dan rapi.

---

## 4. ARSITEKTUR SISTEM LENGKAP

### 4.1 Tech Stack

| Layer | Teknologi |
|---|---|
| **Backend** | Laravel 12 (PHP 8.3), Eloquent ORM, MySQL |
| **Frontend** | Vue 3 (Composition API), Inertia.js, Vite, Tailwind CSS |
| **PWA** | Vite PWA Plugin (service worker, offline-capable, installable) |
| **Peta** | Leaflet.js + OpenStreetMap |
| **QR Code** | jsQR (scan), SimpleSoftwareIO/QrCode (generate) |
| **Export** | DomPDF (PDF), Maatwebsite/Excel (Excel) |
| **AI Microservice** | Python FastAPI (localhost:8001), scikit-learn, EasyOCR, OpenCV |
| **OCR Vision** | Gemini Vision AI → Groq Llama Vision → Python EasyOCR → Tesseract.js |
| **Anomaly Detection** | Python Isolation Forest (scikit-learn) → PHP Z-Score Fallback |

### 4.2 Dual-AI Architecture (OCR + Isolation Forest)

**PENTING: Kedua pilar ini BERBEDA dan JANGAN TERTUKAR.**

#### Pilar 1: OCR (Computer Vision) — Membaca Angka
- **Tugas:** Membaca digit angka dari foto odometer meter air mekanik/analog.
- **Input:** Foto meteran (base64 / image file).
- **Output:** Angka meteran (`meteran_sesudah` berupa integer).
- **Hirarki Fallback:**
  1. Gemini Vision AI (~98% akurasi) — `OCRController.php`
  2. Groq Llama Vision (~97% akurasi) — `OCRController.php`
  3. Python AI Engine (OpenCV + EasyOCR) — `ai_engine/ocr_engine.py` di `localhost:8001`
  4. Tesseract.js (browser client-side) — `InputMeteran.vue`
- **OCR TIDAK mengevaluasi kewajaran angka, hanya membaca visual.**

#### Pilar 2: Isolation Forest (ML Anomaly Detection) — Validasi Kewajaran
- **Tugas:** Mengevaluasi apakah pemakaian air (m³ = sesudah − sebelum) wajar dibanding histori.
- **Input:** Nilai pemakaian baru + array riwayat konsumsi 12 bulan terakhir.
- **Output:** Status (`NORMAL` / `TERINDIKASI_ANOMALI`), `anomaly_score` (0.00 - 1.00).
- **Hirarki Fallback:**
  1. Python Isolation Forest (scikit-learn) — `ai_engine/anomaly_engine.py`
  2. PHP Z-Score Service — `app/Services/AnomalyDetectionService.php`
- **Isolation Forest TIDAK membaca gambar/foto, melainkan data numerik.**

### 4.3 Diagram Arsitektur

```
┌──────────────────────────────────────────────────────────────┐
│                    PENGGUNA SISTEM                            │
│  ┌────────────┐ ┌──────────┐ ┌──────────┐ ┌──────────────┐  │
│  │  Publik    │ │ Penarik  │ │ Pengelola│ │    Admin     │  │
│  │  (Guest)   │ │ (Field)  │ │ (Staff)  │ │ (SuperAdmin) │  │
│  └────────────┘ └──────────┘ └──────────┘ └──────────────┘  │
│                     Browser / PWA App                        │
│   ┌──────────┐  ┌──────────┐  ┌────────────┐               │
│   │ QR Scan  │  │ Kamera   │  │ Tesseract  │  (Fallback 3) │
│   │ (jsQR)   │  │ (Foto)   │  │ .js OCR    │               │
│   └──────────┘  └──────────┘  └────────────┘               │
└───────────────────────┬──────────────────────────────────────┘
                        │  HTTPS
                        ▼
┌──────────────────────────────────────────────────────────────┐
│               LARAVEL 12 APPLICATION SERVER                   │
│                                                              │
│  Controllers:                                                │
│  ├── HomeController        → Dashboard, Pelanggan CRUD       │
│  ├── QRScannerController   → Scan QR, Input Meteran, Anomaly │
│  ├── OCRController         → OCR Vision AI (Gemini/Groq)     │
│  ├── TagihanBulananController → Kelola tagihan bulanan       │
│  ├── PembayaranController  → Pembayaran, struk, cicilan      │
│  ├── LaporanController     → Laporan keuangan, export        │
│  ├── ManajemenUserController → CRUD users multi-role         │
│  ├── Berita/Galeri/Sejarah/... → Konten landing page         │
│  └── Admin/*Controller     → Settings, pengelola, gaji       │
│                                                              │
│  Services:                                                   │
│  └── AnomalyDetectionService.php → PHP Z-Score (Fallback IF) │
│                                                              │
│  Middleware:                                                  │
│  ├── Auth, Role-based access                                 │
│  ├── ApplyWilayahScope (filter data per wilayah penarik)     │
│  ├── SecurityHeaders, TrustProxies                           │
│  └── ApiRateLimiter, QRScanRateLimiter                       │
│                                                              │
│  Database (MySQL):                                           │
│  ├── pelanggan          → Data pelanggan + QR + koordinat    │
│  ├── tagihan_bulanan    → Meteran + OCR + anomaly + tagihan  │
│  ├── pembayaran         → Riwayat bayar + struk              │
│  ├── users              → Multi-role (admin/pengelola/penarik)│
│  ├── laporan_bulanan    → Rekap keuangan per bulan           │
│  └── beritas, galeris, faqs, ... → Konten landing page       │
└──────────────────────────┬───────────────────────────────────┘
                           │  HTTP (localhost)
            ┌──────────────┼──────────────┐
            ▼                             ▼
┌──────────────────────┐    ┌──────────────────────────────┐
│  CLOUD AI APIs       │    │  PYTHON AI ENGINE (:8001)    │
│  Gemini Vision AI    │    │  POST /predict/ocr (EasyOCR) │
│  Groq Llama Vision   │    │  POST /predict/anomaly (IF)  │
└──────────────────────┘    └──────────────────────────────┘
```

---

## 5. ROLE & HAK AKSES (4 Level)

### 5.1 Ringkasan

| Level | Siapa | Login? | Fungsi Utama |
|---|---|---|---|
| **Publik** | Pelanggan / Masyarakat | ❌ Tidak | Cek tagihan, info KP-SPAMS, konfirmasi bayar |
| **Penarik** | Petugas lapangan | ✅ Ya | ⭐ Scan QR → Foto → OCR → Validasi AI → Simpan |
| **Pengelola** | Staf administrasi / bendahara | ✅ Ya | Kelola tagihan, pembayaran, laporan, data pelanggan |
| **Admin** | Ketua KP-SPAMS | ✅ Ya | Semua + kelola user, konten website, settings |

### 5.2 Detail Akses Per Role

#### 👥 PUBLIK (Tanpa Login — Masyarakat / Pelanggan)
Pelanggan dapat mengakses informasi dan cek status tagihan tanpa harus login:
- **Landing Page** (`/`) — Company profile: visi-misi, sejarah, layanan, statistik, berita, galeri, FAQ, tarif, testimoni, peta jaringan
- **Cek Tagihan** (`/pembayaran/{id}`) — Lihat tagihan aktif, status bayar, riwayat (via link WhatsApp / QR)
- **Konfirmasi Pembayaran** — Pelanggan konfirmasi sudah transfer, menunggu approve pengelola
- **Kirim Testimoni** — Kirim testimoni (dimoderasi admin)
- **Download PDF** (`/download-pdf/{id}`) — Download bukti tagihan/pembayaran
- **API Publik** — Berita, visi-misi, galeri, sejarah, layanan, testimoni, FAQ, tarif (rate-limited)

#### 🔧 PENARIK (Petugas Lapangan — Pengguna Utama OCR)
Petugas yang setiap bulan keliling ke rumah pelanggan untuk mencatat meter air. **Ini adalah aktor utama di penelitian TA** karena menggunakan fitur OCR + Isolation Forest:
- **QR Scanner** (`/qr-scanner`) — Scan QR Code pada meter pelanggan → identifikasi otomatis
- **Input Meteran + OCR** (`/qr-scanner/input-meteran/{id}`) — ⭐ **HALAMAN INTI TA**: foto meter → OCR baca otomatis → AI validasi anomali → konfirmasi → simpan
- **Dashboard** (`/dashboard`) — Lihat statistik (read-only, filtered per wilayah)
- **Cek Pelanggan** (`/cek-pelanggan`) — Lihat data pelanggan di wilayahnya saja
- **Peta** (`/peta`) — Peta pelanggan di wilayahnya
- **Batasan:** Hanya bisa akses data pelanggan di **wilayah yang ditugaskan** (via `ApplyWilayahScope` middleware)

#### 📋 PENGELOLA (Staf Administrasi / Bendahara)
Staf yang mengelola administrasi, tagihan, pembayaran, dan laporan keuangan setelah data meter dicatat:
- Semua akses Penarik, **PLUS:**
- **CRUD Pelanggan** — Tambah, edit, hapus data pelanggan + export Excel/PDF
- **Tagihan Bulanan** (`/tagihan-bulanan`) — Generate tagihan bulk, approve/reject konfirmasi pelanggan
- **Pembayaran** (`/pembayaran`) — Input pembayaran, cicilan, cetak struk termal, kirim via WhatsApp
- **Laporan Keuangan** (`/laporan`) — Rekap pendapatan, biaya operasional, PAD desa, CSR + export Excel/PDF
- **QR Code Bulk** (`/qr-code/bulk-preview`) — Cetak QR Code semua pelanggan dalam satu halaman
- **Tidak bisa:** Kelola user, kelola konten landing page

#### 👑 ADMIN (Ketua / Super Admin)
Pengurus tertinggi KP-SPAMS dengan akses penuh ke seluruh sistem:
- Semua akses Pengelola, **PLUS:**
- **Manajemen User** (`/admin/pengelola`) — CRUD akun pengelola & penarik (dilindungi PIN)
- **Landing Page Admin** (`/admin/landing-page`) — Kelola konten: berita, galeri, visi-misi, sejarah, layanan, FAQ, tarif, testimoni
- **Payment Settings** (`/admin/payment-settings`) — Konfigurasi metode pembayaran (rekening, QRIS)
- **Map Settings** (`/admin/map-settings`) — Konfigurasi marker peta
- **Gaji Penarik** (`/admin/gaji-penarik`) — Info gaji petugas

---

## 6. MODUL & FITUR SISTEM INFORMASI (Lengkap)

### A. Modul Pencatatan Meter + AI (Fokus Penelitian TA)

| Fitur | Lokasi Kode | Penjelasan |
|---|---|---|
| QR Scanner | `QRScannerController`, `QRScanner/Index.vue` | Scan QR Code identifikasi pelanggan via kamera |
| Input Meteran + OCR | `QRScannerController`, `QRScanner/InputMeteran.vue` | ⭐ Halaman utama: foto → OCR → validasi → simpan |
| OCR Vision AI | `OCRController.php` | Multi-fallback: Gemini → Groq → Python → Tesseract.js |
| Anomaly Detection | `AnomalyDetectionService.php`, `anomaly_engine.py` | Isolation Forest + PHP Z-Score fallback |
| Pre-processing ROI | `OCRController.php` (GD Library) | Crop area odometer (12%–88% x, 10%–42% y) |

### B. Modul Manajemen Data Pelanggan

| Fitur | Lokasi Kode | Penjelasan |
|---|---|---|
| Data Pelanggan (CRUD) | `HomeController`, `CekPelanggan.vue` | Tambah/edit/hapus + filter wilayah + search |
| Export Pelanggan | `HomeController` | Export ke Excel dan PDF |
| QR Code Generate | `QRCodeBulkController` | Generate & cetak QR Code per pelanggan / bulk |
| Peta Pelanggan | `HomeController`, `Peta.vue` | Peta interaktif Leaflet.js dengan marker |
| Foto Rumah & NIK | Field di tabel `pelanggan` | Data pelengkap identitas pelanggan |

### C. Modul Tagihan & Pembayaran

| Fitur | Lokasi Kode | Penjelasan |
|---|---|---|
| Tagihan Bulanan | `TagihanBulananController`, `TagihanBulanan/Index.vue` | Generate tagihan, kalkulasi otomatis tarif |
| Generate Bulk | `TagihanBulananController@generateBulk` | Generate tagihan semua pelanggan sekaligus |
| Approve/Reject | `TagihanBulananController@approveKonfirmasi` | Approve konfirmasi pembayaran dari pelanggan |
| Pembayaran | `PembayaranController`, `Pembayaran/Index.vue` | Input bayar, cicilan, riwayat |
| Cetak Struk | `PembayaranController@printReceipt` | Cetak struk termal (ukuran kertas kustom) |
| Download PDF | `PembayaranController@downloadPdf` | Download struk PDF |
| Kirim WhatsApp | `PembayaranController@sendReceipt` | Kirim link struk via WhatsApp |
| Cek Online (Publik) | `HomeController@pembayaran`, `Pembayaran.vue` | Pelanggan cek tagihan via link tanpa login |

### D. Modul Laporan Keuangan

| Fitur | Lokasi Kode | Penjelasan |
|---|---|---|
| Rekap Bulanan | `LaporanController`, `Laporan/Index.vue` | Pendapatan, pemakaian, biaya operasional |
| Biaya Operasional | `HomeController@updateBiayaOperasional` | Input biaya operasional, PAD desa, CSR |
| Export Excel | `LaporanController@exportExcel` | Export laporan ke Excel (Maatwebsite) |
| Export PDF | `LaporanController@exportPdf` | Export laporan ke PDF (DomPDF) |
| Filter Wilayah & Periode | Query parameter `tahun`, `bulan`, `wilayah` | Filter laporan per wilayah dan periode |
| Gaji Penarik | `Admin/GajiPenarikController`, `GajiPenarik.vue` | Informasi gaji petugas penarik |

### E. Modul Landing Page / Website Publik

| Fitur | Lokasi Kode | Penjelasan |
|---|---|---|
| Home / Landing | `HomeController@index`, `Home.vue` | Company profile lengkap dengan 8+ section |
| Visi & Misi | `VisiMisiController`, `VisiMisiSection.vue` | Visi misi organisasi (editable admin) |
| Sejarah | `SejarahController`, `SejarahSection.vue` | Sejarah KP-SPAMS |
| Berita | `BeritaController`, `BeritaSection.vue` | Berita/pengumuman (CRUD admin) |
| Galeri | `GaleriController`, `GaleriSection.vue` | Galeri foto (drag-reorder) |
| Layanan SPAMS | `LayananSpamController`, `LayananSection.vue` | Info layanan yang tersedia |
| Testimoni | `TestimoniController`, `TestimoniSection.vue` | Testimoni pelanggan (moderated) |
| FAQ | `Admin/FaqController` | Frequently Asked Questions |
| Informasi Tarif | `Admin/InformasiTarifController` | Tarif air per kategori |
| Peta Jaringan | Bagian landing page, Leaflet.js | Peta lokasi kantor, sumber air, pelanggan |

### F. Modul Administrasi Sistem

| Fitur | Lokasi Kode | Penjelasan |
|---|---|---|
| Manajemen User | `Admin/PengelolaController`, `Pengelola/*.vue` | CRUD user (admin/pengelola/penarik) + PIN |
| Dashboard Statistik | `HomeController@dashboard`, `Dashboard.vue` | Grafik pendapatan, pelanggan, pemakaian |
| Payment Settings | `Admin/PaymentSettingController` | Konfigurasi rekening, QRIS |
| Map Settings | `Admin/MapSettingController` | Konfigurasi marker peta |
| Landing Page Admin | `Admin/Dashboard.vue` | Unified admin interface konten website |

---

## 7. ALUR KERJA UTAMA (Pipeline OCR + AI)

```
1. PENARIK membuka QR Scanner di HP (PWA)
   └── GET /qr-scanner

2. SCAN QR CODE pada meter pelanggan
   └── jsQR membaca QR → POST /api/qr-scanner/scan
   └── Sistem identifikasi pelanggan + data terakhir
   └── Redirect ke /qr-scanner/input-meteran/{id}

3. TAMPIL DATA PELANGGAN & HISTORI
   └── Nama, alamat, meteran bulan lalu, histori 12 bulan, tarif

4. AMBIL FOTO METER
   └── Kamera HP → foto tersimpan base64

5. OCR — BACA ANGKA OTOMATIS
   └── POST /api/ocr/read-meter
   └── Pre-processing: Crop ROI odometer (GD Library)
   └── Gemini Vision AI membaca → response: { value: 51, confidence: 98 }

6. FORM TERISI OTOMATIS
   └── Field "Angka Meter Sesudah" = 51
   └── Pemakaian & tagihan terhitung otomatis

7. VALIDASI ANOMALI (Isolation Forest) — Real-time
   └── POST /api/qr-scanner/check-anomaly
   └── IF evaluasi kewajaran pemakaian
   └── Badge: NORMAL (hijau) atau TERINDIKASI ANOMALI (merah)

8. KONFIRMASI & SIMPAN
   └── Petugas konfirmasi → data + foto tersimpan ke database
   └── Tagihan otomatis tersimpan di tagihan_bulanan
```

---

## 8. SKEMA DATABASE UTAMA

### Tabel Inti Operasional

#### `pelanggan` — Data Pelanggan
```
id, nama, alamat, nomor_pelanggan, kategori, wilayah,
no_whatsapp, nik, foto_rumah, qr_code, meteran_awal,
google_maps_url, latitude, longitude, status_aktif
```

#### `tagihan_bulanan` — Pencatatan Meter + Tagihan (Inti TA)
```
id, pelanggan_id (FK), bulan (YYYY-MM),
meteran_sebelum, meteran_sesudah, pemakaian_kubik,
foto_meteran,
ocr_confidence,      ← Kepercayaan OCR (0-100)
anomaly_score,        ← Skor anomali IF (0.00-1.00)
status_validasi,      ← NORMAL / TERINDIKASI_ANOMALI
catatan_anomali,      ← Penjelasan AI
tarif_per_kubik, biaya_abunemen, total_tagihan,
jumlah_terbayar, status_bayar (belum_bayar/sudah_bayar/cicilan),
konfirmasi_at
```

#### `pembayaran` — Riwayat Pembayaran
```
id, pelanggan_id (FK), tagihan_id (FK nullable),
jumlah_bayar, meteran_sebelum, meteran_sesudah, jumlah_kubik,
foto_meteran, tanggal_bayar, status
```

#### `users` — Pengguna Sistem (Multi-Role)
```
id, name, email, password, pin,
role (admin/pengelola/penarik), wilayah, ukuran_kertas
```

#### `laporan_bulanan` — Rekap Keuangan
```
id, bulan, total_pelanggan, total_pemakaian,
total_pendapatan, biaya_operasional, biaya_pad_desa, biaya_csr, wilayah
```

### Tabel Pendukung (Landing Page & Konfigurasi)
```
beritas, visi_misis, galeris, sejarahs, layanan_spams,
testimonis, faqs, informasi_tarifs, payment_settings, map_settings
```

---

## 9. PETA KODE (Code Map)

### Backend (Laravel 12)
```
app/
├── Http/
│   ├── Controllers/
│   │   ├── HomeController.php          → Dashboard, Pelanggan CRUD, Landing
│   │   ├── QRScannerController.php     → ⭐ Scan QR, Input Meteran, Check Anomaly
│   │   ├── OCRController.php           → ⭐ OCR Vision AI (Gemini/Groq/Python)
│   │   ├── TagihanBulananController.php → Tagihan CRUD, Generate Bulk, Approve
│   │   ├── PembayaranController.php    → Pembayaran, Struk, Cicilan, PDF
│   │   ├── LaporanController.php       → Laporan Keuangan, Export
│   │   ├── AuthController.php          → Login/Logout
│   │   ├── BeritaController.php        → CRUD Berita
│   │   ├── GaleriController.php        → CRUD Galeri
│   │   ├── VisiMisiController.php      → Update Visi Misi
│   │   ├── SejarahController.php       → Update Sejarah
│   │   ├── LayananSpamController.php   → CRUD Layanan
│   │   ├── QRCodeBulkController.php    → Generate & Print QR Code Bulk
│   │   ├── PelangganController.php     → API Pelanggan
│   │   ├── ManajemenUserController.php → User Management
│   │   └── Admin/
│   │       ├── PengelolaController.php      → CRUD User + PIN
│   │       ├── PaymentSettingController.php  → Konfigurasi Pembayaran
│   │       ├── MapSettingController.php      → Konfigurasi Peta
│   │       ├── GajiPenarikController.php     → Info Gaji
│   │       ├── FaqController.php            → CRUD FAQ
│   │       ├── InformasiTarifController.php → CRUD Tarif
│   │       └── TestimoniController.php      → Moderasi Testimoni
│   ├── Middleware/
│   │   ├── ApplyWilayahScope.php       → Filter data per wilayah penarik
│   │   ├── SecurityHeaders.php         → Header keamanan
│   │   ├── ApiRateLimiter.php          → Rate limit API publik
│   │   ├── QRScanRateLimiter.php       → Rate limit QR scan
│   │   └── RedirectIfAuthenticated.php → Guest redirect
│   └── ...
├── Models/
│   ├── Pelanggan.php, TagihanBulanan.php, Pembayaran.php,
│   ├── User.php, LaporanBulanan.php, PaymentSetting.php,
│   └── Berita.php, Galeri.php, VisiMisi.php, Sejarah.php, ...
├── Services/
│   └── AnomalyDetectionService.php     → ⭐ PHP Z-Score (Fallback Isolation Forest)
└── Helpers/
    └── WilayahHelper.php               → Normalisasi nama wilayah
```

### Frontend (Vue 3 + Inertia.js)
```
resources/js/Pages/
├── Home.vue                    → Landing page publik (8+ sections)
├── Dashboard.vue               → Dashboard statistik & grafik
├── CekPelanggan.vue            → Data pelanggan + search + filter + export
├── Pembayaran.vue              → Cek tagihan publik (tanpa login)
├── Peta.vue                    → Peta pelanggan interaktif (Leaflet)
├── Auth/Login.vue              → Halaman login
├── QRScanner/
│   ├── Index.vue               → ⭐ Scan QR Code (kamera + jsQR)
│   └── InputMeteran.vue        → ⭐ Foto → OCR → Validasi → Simpan
├── Pelanggan/
│   ├── Create.vue              → Form tambah pelanggan
│   └── Edit.vue                → Form edit pelanggan
├── TagihanBulanan/
│   └── Index.vue               → Kelola tagihan bulanan
├── Pembayaran/
│   └── Index.vue               → Riwayat & input pembayaran
├── Laporan/
│   └── Index.vue               → Laporan keuangan + export
├── QRCode/...                  → QR Code bulk preview & print
├── PembayaranAdmin/...         → Pembayaran admin view
└── Admin/
    ├── Dashboard.vue           → Admin landing page (unified CMS)
    ├── GajiPenarik.vue         → Info gaji penarik
    ├── Pengelola/...           → Manajemen user
    ├── PaymentSettings/...     → Konfigurasi pembayaran
    ├── MapSettings/...         → Konfigurasi peta
    ├── Berita/...              → CRUD Berita
    ├── Galeri/...              → CRUD Galeri
    ├── VisiMisi/...            → Edit Visi Misi
    ├── Sejarah/...             → Edit Sejarah
    ├── Layanan/...             → CRUD Layanan
    ├── Faqs/...                → CRUD FAQ
    └── InformasiTarif/...      → CRUD Tarif
```

### Python AI Engine (Microservice)
```
ai_engine/
├── main.py              → FastAPI entry point (2 endpoints)
├── ocr_engine.py        → ⭐ OpenCV preprocessing + EasyOCR
├── anomaly_engine.py    → ⭐ Isolation Forest (scikit-learn)
├── requirements.txt     → Dependencies
├── start.bat            → Script menjalankan engine
└── venv/                → Python virtual environment
```

---

## 10. PANDUAN PENULISAN SKRIPSI

### 10.1 Struktur BAB

#### BAB I — PENDAHULUAN
- **Latar Belakang**: Urgensi digitalisasi KP-SPAMS dari manual ke digital + kebutuhan otomatisasi (OCR) dan validasi (AI).
- **Identifikasi Masalah**: 5 masalah (pencatatan manual, tanpa validasi, hitung manual, data kertas, tanpa transparansi).
- **Rumusan Masalah**: Bagaimana merancang & mengimplementasikan **sistem informasi berbasis web** yang mengintegrasikan OCR dan IF.
- **Tujuan**: (1) Implementasi OCR, (2) Implementasi IF, (3) **Membangun sistem informasi web (PWA) yang mengintegrasikan seluruh proses operasional**.
- **Batasan**: KP-SPAMS Damar Wulan, meter analog, human-in-the-loop.

#### BAB II — LANDASAN TEORI
- **Sistem Informasi** & metodologi pengembangan.
- **Progressive Web App** (PWA).
- **Optical Character Recognition** (OCR) dan AI Vision.
- **Isolation Forest** (Liu, Ting, & Zhou, 2008).
- Framework: **Laravel**, **Vue.js**, **Inertia.js**, RESTful API.

#### BAB III — ANALISIS DAN PERANCANGAN
- **Kebutuhan Fungsional:**
  - KF-01: Membaca angka meter dari foto (OCR) ← FOKUS
  - KF-02: Mendeteksi anomali pemakaian (IF) ← FOKUS
  - KF-03: Identifikasi pelanggan via QR Code
  - KF-04: Menghitung tagihan otomatis
  - KF-05: Mengelola data pelanggan (CRUD)
  - KF-06: Mengelola pembayaran & cetak struk
  - KF-07: Menghasilkan laporan keuangan
  - KF-08: Menampilkan informasi publik (landing page)
  - KF-09: Mengelola user multi-role
  - KF-10: Pelanggan cek tagihan online
- **Diagram**: Use Case, Activity, Sequence, Class, ERD, Flowchart.
- **Perancangan UI/UX**: Wireframe mobile-first.

#### BAB IV — IMPLEMENTASI DAN PENGUJIAN
- **Implementasi**: Screenshot & penjelasan SEMUA modul (SI + AI).
- **Pengujian Mendalam (Fokus TA):**
  - OCR → Character Accuracy, Exact Match, Error Rate (variasi cahaya, sudut, kondisi meter)
  - Isolation Forest → Confusion Matrix, Precision, Recall, F1-Score
  - Efisiensi → Waktu manual vs sistem (±125 detik vs ±13 detik)
- **Pengujian Standar (Modul SI):**
  - Black Box Testing → CRUD, login, tagihan, pembayaran
  - UAT → Respons pengguna terhadap sistem keseluruhan

#### BAB V — KESIMPULAN DAN SARAN
- Keberhasilan implementasi SI + AI, metrik performa, efisiensi, saran pengembangan.

### 10.2 Cara Framing SI + AI di Skripsi

**Kalimat kunci untuk digunakan:**
> "Sistem informasi web ini merupakan platform yang mengintegrasikan seluruh proses operasional KP-SPAMS Damar Wulan, di mana fitur OCR dan Isolation Forest menjadi komponen utama yang membedakan sistem ini dari pengelolaan konvensional berbasis kertas."

**JANGAN bilang** "cuma website biasa yang ditambahi OCR" — **BILANG** "sistem informasi terpadu yang pipeline pencatatannya diperkuat dengan AI (OCR + anomaly detection)."

---

## 11. PERSIAPAN SIDANG (Defense Preparation)

### Pertanyaan yang Mungkin Muncul

**Q: "Ini kan cuma bikin website CRUD biasa, OCR-nya cuma satu fitur kecil?"**
> A: "Sistem informasi web adalah **infrastruktur wajib** agar OCR dan Isolation Forest bisa diimplementasikan dalam konteks operasional nyata. OCR membutuhkan database pelanggan untuk referensi, histori pemakaian untuk validasi anomali, dan antarmuka mobile untuk digunakan petugas di lapangan. Kontribusi penelitian ini adalah **integrasi end-to-end** dari pipeline: Scan QR → Foto → OCR → Validasi IF → Simpan, yang mengotomatisasi seluruh proses manual."

**Q: "Mengapa Isolation Forest, bukan K-Means, SVM, atau IQR?"**
> A: Isolation Forest memiliki kompleksitas linier O(n), efisien untuk data kecil/on-the-fly, tidak mengasumsikan distribusi normal, dan secara spesifik mengisolasi anomali dengan sedikit partisi pohon acak.

**Q: "Bagaimana jika foto blur atau HP jadul?"**
> A: Multi-tier fallback (Gemini → Groq → EasyOCR → Tesseract.js), pre-processing ROI, dan human-in-the-loop (petugas dapat koreksi sebelum simpan).

**Q: "Cold start — pelanggan baru tanpa histori?"**
> A: Rule-based threshold default (> 60 m³ = anomali) dan fallback Z-Score hingga histori ≥ 2-3 bulan.

**Q: "Kenapa harus PWA? Kenapa tidak native app?"**
> A: PWA tidak perlu install dari Play Store, cukup buka browser. Petugas lapangan yang HP-nya beragam bisa langsung pakai tanpa download. PWA juga mendukung offline-capable dan installable di homescreen.

**Q: "Apa bedanya role pengelola dan admin?"**
> A: Pengelola mengelola operasional harian (tagihan, pembayaran, laporan). Admin memiliki akses tambahan: kelola user, konten website, dan konfigurasi sistem. Pemisahan ini mencegah staf biasa mengubah konfigurasi kritis.

---

## 12. GAYA KOMUNIKASI & EKSEKUSI

- Responsif, ramah, solutif, dan berorientasi pada penyelesaian naskah skripsi serta penyempurnaan kode aplikasi.
- Gunakan **Bahasa Indonesia** yang jelas, runtut, dan terstruktur.
- Ketika membantu kode, perhatikan bahwa ini proyek **Laravel 12 + Vue 3 + Inertia.js** — jangan campur dengan syntax framework lain.
- Setiap kali membantu menulis bagian skripsi, gunakan kaidah penulisan ilmiah (EYD V, sitasi ilmiah, istilah teknik yang presisi).
- **Selalu ingat**: proyek ini adalah **Sistem Informasi + AI**, bukan hanya salah satu.

<!-- antislop:start -->
## antislop
For UI, copy, people, mobile layout, code comments, or a pixel clone from a reference, read these installed skill files directly (use these paths even if a same-named global skill exists):
- Core filter, UI, copy, or code comments: `antislop`: `.agents/skills/antislop/SKILL.md`
- UI / visual: `antislop-ui`: `.agents/skills/antislop-ui/SKILL.md`
Before starting UI, web, copy, or code comment work, follow the core's "Two Usage Modes" section in strict order: explicit session instruction first, then global preference, then ask. A session instruction always wins. For a resolved mode, say `antislop active: <mode> (session override).` or `antislop active: <mode> (global preference).` once before presenting findings or making edits, using the actual mode and source. Acknowledging the user's request without naming the source does not replace this notice. For a task with no UI, copy, interface, or comment surface, do not load or apply antislop and do not ask the mode question.
Only an explicit choice of antislop during or after selects a session mode. A request to review, audit, or avoid file edits does not select a mode; read the global preference in that case. Another skill's mode does not select antislop's mode.
If the mode is unresolved, ask during/after and end the response; wait for the answer before any UI review, planning, or concept. For read-only tasks, put the active-mode notice only at the start of the final answer, never in progress messages. For editing tasks, announce before the first edit and omit it from the final answer.
To update antislop later: `npx antislop-ai --update`, or run `npx antislop-ai` and pick Overwrite them.
<!-- antislop:end -->
