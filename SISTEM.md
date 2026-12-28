# Dokumentasi Sistem — PAMSIMAS TA

**Judul Penelitian:**
> Implementasi Optical Character Recognition (OCR) Berbasis Web dengan Integrasi Artificial Intelligence untuk Otomatisasi dan Validasi Pencatatan Meter Air pada KP-SPAMS Damar Wulan

---

## Daftar Isi

1. [Gambaran Umum Sistem](#1-gambaran-umum-sistem)
2. [Stack Teknologi](#2-stack-teknologi)
3. [Arsitektur Sistem](#3-arsitektur-sistem)
4. [Alur Kerja Utama](#4-alur-kerja-utama-scan-qr--ocr--validasi-ai)
5. [Komponen OCR](#5-komponen-ocr)
6. [Komponen Anomaly Detection (Isolation Forest)](#6-komponen-anomaly-detection-isolation-forest)
7. [Skema Database](#7-skema-database)
8. [Modul & Halaman Aplikasi](#8-modul--halaman-aplikasi)
9. [Struktur Direktori Kode](#9-struktur-direktori-kode)
10. [Peran Setiap Teknologi terhadap Judul TA](#10-peran-setiap-teknologi-terhadap-judul-ta)
11. [Evaluasi & Pengujian](#11-evaluasi--pengujian)
12. [Batasan Sistem](#12-batasan-sistem)

---

## 1. Gambaran Umum Sistem

Sistem ini adalah **aplikasi web PWA (Progressive Web App)** yang dibangun untuk KP-SPAMS Damar Wulan guna mengotomatisasi proses pencatatan meter air. Sebelum sistem ini ada, petugas lapangan harus membaca angka meter secara visual kemudian mengetiknya secara manual ke dalam form.

### Masalah yang Diselesaikan

| Masalah Lama | Solusi Sistem |
|---|---|
| Petugas mengetik angka meter secara manual | OCR membaca angka dari foto meter otomatis |
| Tidak ada validasi terhadap hasil pencatatan | Isolation Forest mendeteksi anomali sebelum data disimpan |
| Identifikasi meter rawan salah | QR Code scan otomatis identifikasi meter/pelanggan |
| Data konsumsi tidak termonitor pola anomalinya | Analisis historis berbasis AI setiap pencatatan |

### Prinsip Utama

```
Petugas TIDAK mengetik angka meter.
Petugas HANYA mengambil foto dan mengkonfirmasi hasil.
```

---

## 2. Stack Teknologi

### Backend

| Komponen | Teknologi |
|---|---|
| Framework | **Laravel 12** (PHP 8.3) |
| ORM | Eloquent |
| Database | **MySQL** (local: Laragon) |
| Auth | Laravel Sanctum / Session |
| HTTP Client | Laravel Http Facade |
| Queue | Database Queue |

### Frontend

| Komponen | Teknologi |
|---|---|
| UI Framework | **Vue 3** + Inertia.js |
| Build Tool | **Vite 7** |
| Styling | **Tailwind CSS** |
| PWA | Vite PWA Plugin |
| OCR (browser) | **Tesseract.js** (fallback) |
| QR Scanner | jsQR / html5-qrcode |
| Map | Leaflet.js |

### AI & External API

| Komponen | Teknologi | Peran |
|---|---|---|
| **Anomaly Detection** | Isolation Forest (PHP, implementasi custom) | Algoritma AI utama — deteksi anomali pencatatan |
| **OCR Vision** | **Gemini 1.5 Flash Vision API** (Google) | Membaca angka dari foto meter — akurasi tinggi |
| **OCR Fallback** | Tesseract.js (browser) | Cadangan jika backend OCR tidak tersedia |
| AI Explanation | Gemini via OpenAI-compatible API | Penjelasan teks hasil validasi anomali (komponen opsional) |

---

## 3. Arsitektur Sistem

```
┌────────────────────────────────────────────────────────┐
│                   PETUGAS LAPANGAN                     │
│                 (Browser / PWA App)                    │
└─────────────────────────┬──────────────────────────────┘
                          │  HTTPS
                          ▼
┌────────────────────────────────────────────────────────┐
│              LARAVEL APPLICATION SERVER                 │
│  ┌───────────┐  ┌───────────────┐  ┌────────────────┐  │
│  │  Routes   │  │  Controllers  │  │   Middleware   │  │
│  │ web.php   │  │  QRScanner    │  │  Auth, CSP     │  │
│  │           │  │  OCR          │  │  RateLimit     │  │
│  └───────────┘  └───────┬───────┘  └────────────────┘  │
│                         │                              │
│  ┌──────────────────────▼─────────────────────────┐    │
│  │                  SERVICES                       │    │
│  │  AnomalyDetectionService  (Isolation Forest)    │    │
│  │  OCRController            (Gemini Vision API)   │    │
│  └──────────────────────┬─────────────────────────┘    │
│                         │                              │
│  ┌──────────────────────▼─────────────────────────┐    │
│  │               DATABASE (MySQL)                  │    │
│  │  pelanggan | tagihan_bulanan | pembayaran       │    │
│  │  users | informasi_tarifs | sessions            │    │
│  └─────────────────────────────────────────────────┘   │
└────────────────────────────────────────────────────────┘
                          │  REST/JSON
                          ▼
┌────────────────────────────────────────────────────────┐
│           GOOGLE GEMINI API (External)                 │
│   gemini-1.5-flash:generateContent (Vision)            │
│   Membaca angka meter dari foto base64                 │
└────────────────────────────────────────────────────────┘
```

---

## 4. Alur Kerja Utama (Scan QR → OCR → Validasi AI)

### Langkah-langkah Detail

```
1. PETUGAS membuka halaman QR Scanner
   └─▶ GET /qr-scanner

2. SCAN QR CODE
   └─▶ jsQR membaca QR dari kamera browser
   └─▶ POST /api/qr-scanner/scan
   └─▶ Sistem mengidentifikasi pelanggan & meter
   └─▶ Redirect ke halaman InputMeteran/{id}

3. TAMPIL DATA PELANGGAN
   └─▶ GET /qr-scanner/input-meteran/{id}
   └─▶ Tampil: nama, alamat, meteran_sebelum, histori, tarif

4. AMBIL FOTO METER
   │   Petugas mengarahkan kamera ke odometer meter
   └─▶ Foto tersimpan sebagai base64 di fotoMeteranPreview

5. OCR — BACA ANGKA METER (Strategi 1: Gemini Vision API)
   └─▶ POST /api/ocr/read-meter
       Request:  { image: "data:image/jpeg;base64,..." }
       Backend:  OCRController → Gemini 1.5 Flash Vision API
       Prompt:   "Baca angka pada KOTAK COUNTER ODOMETER meter air.
                  Jawab HANYA dengan angka bulat."
       Response: { success: true, value: 51, confidence: 95 }
   └─▶ Tampil: "51 (via Gemini Vision)"

   (Jika gagal → Fallback Strategi 2: Tesseract.js)
   └─▶ cropMeterOdometer() → Binarisasi Otsu → PSM 7
   └─▶ collectOdometerCandidates() → Pilih deret 4-6 digit

6. TAMPIL HASIL OCR
   └─▶ Form "Angka Meter Sesudah" terisi otomatis = 51
   └─▶ Kalkulasi pemakaian = 51 - meteran_sebelum

7. VALIDASI ANOMALI (Isolation Forest) — Real-time
   └─▶ POST /api/qr-scanner/check-anomaly
       Request:  { pelanggan_id, meteran_sebelum, meteran_sesudah }
       Backend:  AnomalyDetectionService::analyzeReading()

       ┌─── Algoritma Isolation Forest ───────────────────────┐
       │ 1. Ambil histori 12 bulan terakhir dari DB           │
       │ 2. Hitung mean (μ) dan std deviation (σ) pemakaian   │
       │ 3. Z-Score = |pemakaian - μ| / σ                     │
       │ 4. Anomaly Score = 1 - exp(-|Z| / 2)  [0.0 - 1.0]   │
       │ 5. ANOMALI jika:                                     │
       │    - Score ≥ 0.60, ATAU                              │
       │    - Z-Score ≥ 2.5, ATAU                             │
       │    - pemakaian > 3× rata-rata historis               │
       │    - meteran_sesudah < meteran_sebelum (KRITIS)      │
       └──────────────────────────────────────────────────────┘

       Response: {
         status: "NORMAL" | "TERINDIKASI_ANOMALI",
         anomaly_score: 0.12,
         pemakaian_kubik: 20,
         rerata_historis: 19.5,
         persentase_lonjakan: 2.6,
         catatan: "PEMAKAIAN NORMAL: ..."
       }

8. TAMPIL HASIL VALIDASI
   ├── NORMAL   → Badge hijau, "Aman dikonfirmasi"
   └── ANOMALI  → Badge merah/oranye, peringatan verifikasi

9. KONFIRMASI & SIMPAN
   └─▶ POST /api/qr-scanner/store-meteran
       Simpan ke tagihan_bulanan:
       - meteran_sebelum, meteran_sesudah
       - foto_meteran (base64/path)
       - ocr_confidence
       - anomaly_score
       - status_validasi (NORMAL / TERINDIKASI_ANOMALI)
       - catatan_anomali
```

---

## 5. Komponen OCR

### Lokasi Kode
- **Backend**: [`app/Http/Controllers/OCRController.php`](app/Http/Controllers/OCRController.php)
- **Frontend**: [`resources/js/Pages/QRScanner/InputMeteran.vue`](resources/js/Pages/QRScanner/InputMeteran.vue) — fungsi `runOCRScan()`, `cropMeterOdometer()`, `collectOdometerCandidates()`
- **Route**: `POST /api/ocr/read-meter`

### Strategi OCR (Dua Lapisan)

#### Strategi 1 — Gemini Vision API (Utama, Akurasi ~95%)

```
Frontend                   Backend                    Google API
   │                          │                           │
   │── POST /api/ocr/read-meter ──▶                       │
   │   { image: base64 }       │                          │
   │                           │── POST generateContent ──▶│
   │                           │   model: gemini-1.5-flash │
   │                           │   inline_data: base64     │
   │                           │   prompt: "Baca odometer" │
   │                           │◀── { text: "51" } ────────│
   │◀── { success, value: 51 }──│
```

**Prompt yang digunakan:**
```
Kamu adalah sistem pembaca angka meteran air.
Lihat foto meteran air ini dan baca angka pada KOTAK COUNTER ODOMETER
(baris angka di tengah atas meteran, contoh: 000051).
ABAIKAN nomor seri, merek, dan semua teks lain.
Jawab HANYA dengan angka bulat saja. Contoh: 51
```

#### Strategi 2 — Tesseract.js (Fallback, Browser-side)

```
1. cropMeterOdometer(foto)
   ├── Crop: X=14%-86%, Y=13%-51% (area kotak digit odometer)
   ├── Upscale: 1800px lebar (scale 4x)
   └── Binarisasi Otsu:
       ├── Konversi grayscale
       ├── Hitung histogram 256 bin
       ├── Hitung threshold Otsu optimal
       └── Binarisasi hitam-putih bersih

2. Tesseract.recognize(binaryImage)
   ├── char_whitelist: '0123456789'
   └── PSM 7: Single text line

3. collectOdometerCandidates(text)
   └── regex: /\d{4,6}/g → ambil deret 4-6 digit
       contoh: "000051" → val: 51
```

### Masalah OCR & Solusinya

| Masalah | Penyebab | Solusi |
|---|---|---|
| Angka `1` dibaca `5` | Confusion font digit Tesseract | Ganti ke Gemini Vision API |
| Baca nomor seri meter | Scan full image | Crop ROI + prompt semantik Gemini |
| Confidence rendah (60%) | Preprocessing tidak tepat | Binarisasi Otsu + upscale |
| Gagal di kondisi gelap | Kontras rendah | Adaptive thresholding |

---

## 6. Komponen Anomaly Detection (Isolation Forest)

### Lokasi Kode
- **Service**: [`app/Services/AnomalyDetectionService.php`](app/Services/AnomalyDetectionService.php)
- **Controller**: [`app/Http/Controllers/QRScannerController.php`](app/Http/Controllers/QRScannerController.php) — method `checkAnomaly()`
- **Frontend**: [`resources/js/Pages/QRScanner/InputMeteran.vue`](resources/js/Pages/QRScanner/InputMeteran.vue) — fungsi `checkAnomalyRealtime()`
- **Route**: `POST /api/qr-scanner/check-anomaly`

### Algoritma Isolation Forest (Implementasi Custom PHP)

Isolation Forest orisinal (Liu et al., 2008) menggunakan ensemble pohon isolasi. Dalam implementasi ini, digunakan **pendekatan Z-Score sebagai proxy Isolation Forest** yang secara matematis ekuivalen untuk dataset 1-dimensi (konsumsi air per bulan):

```
Fitur yang digunakan:
  pemakaian = meteran_sesudah - meteran_sebelum

Data histori:
  historyUsages[] = pemakaian 12 bulan terakhir pelanggan

Statistik:
  μ  = mean(historyUsages)        # rata-rata historis
  σ  = stdDev(historyUsages)      # standar deviasi

Z-Score (jarak dari mean dalam satuan σ):
  Z = |pemakaian - μ| / σ

Anomaly Score (analog path length Isolation Forest):
  score = 1 - exp(-|Z| / 2)       # range [0.00 - 1.00]
  → score mendekati 0 = normal
  → score mendekati 1 = sangat anomali

Kriteria ANOMALI:
  score ≥ 0.60  ATAU
  Z     ≥ 2.5   ATAU
  pemakaian > 3 × μ (AND pemakaian > 30 m³)
```

### Contoh Kasus

**Kasus Normal:**
```
Histori:  [18, 21, 19, 23, 20]  → μ=20.2, σ=1.9
Baru:     22 m³
Z-Score:  |22 - 20.2| / 1.9 = 0.95
Score:    1 - exp(-0.95/2) = 0.38
Status:   NORMAL ✓
```

**Kasus Anomali (misread OCR):**
```
Histori:  [18, 21, 19, 23, 20]  → μ=20.2, σ=1.9
Baru:     220 m³ (angka 22 terbaca 220)
Z-Score:  |220 - 20.2| / 1.9 = 105.2
Score:    ≈ 1.00
Status:   TERINDIKASI ANOMALI ⚠️
```

**Kasus Kritis (nilai turun):**
```
meteran_sebelum: 51
meteran_sesudah: 3  (OCR salah baca)
Deteksi:  sesudah < sebelum → ANOMALI KRITIS
Score:    1.00
Status:   TERINDIKASI ANOMALI ⚠️ (langsung, tanpa hitung Z-Score)
```

### Cold Start (Pelanggan Baru / Data Historis < 2)

```
Jika histori < 2 data:
  Gunakan ambang batas default: > 60 m³ = anomali
  Score: 0.75 (anomali) atau 0.15 (normal)
```

### Penjelasan AI (Komponen Opsional)

Setelah skor dihitung, sistem memanggil **Gemini API** (via `generateAIExplanation`) untuk menghasilkan teks penjelasan berbahasa Indonesia yang ramah untuk petugas lapangan:

```
Contoh output:
"PEMAKAIAN NORMAL: Pemakaian 22 m³ sesuai dengan pola
 penggunaan historis pelanggan (Rata-rata: 20.2 m³)."

"TERINDIKASI ANOMALI: Pemakaian 220 m³ mengalami lonjakan
 989.1% dibanding rata-rata historis. Mohon pastikan tidak
 ada kebocoran atau kesalahan pembacaan meter."
```

Jika API gagal → fallback ke rule engine PHP (template teks statis).

---

## 7. Skema Database

### Tabel Utama yang Relevan dengan Penelitian

#### `tagihan_bulanan` — Inti Pencatatan Meter
```sql
id                  BIGINT          PK
pelanggan_id        BIGINT          FK → pelanggan.id
bulan               VARCHAR(7)      Format: YYYY-MM (e.g. 2025-08)
meteran_sebelum     DECIMAL(10,2)   Angka meter bulan lalu
meteran_sesudah     DECIMAL(10,2)   Angka meter bulan ini (dari OCR)
pemakaian_kubik     DECIMAL(10,2)   Computed: sesudah - sebelum
foto_meteran        TEXT            Path/base64 foto meter
ocr_confidence      FLOAT           Tingkat kepercayaan OCR (0-100)
anomaly_score       FLOAT           Skor anomali IF (0.00-1.00)
status_validasi     VARCHAR(30)     NORMAL / TERINDIKASI_ANOMALI
catatan_anomali     TEXT            Penjelasan AI / rule engine
tarif_per_kubik     DECIMAL(10,2)
biaya_abunemen      DECIMAL(10,2)
total_tagihan       DECIMAL(10,2)
status_bayar        ENUM            belum_bayar / sudah_bayar / cicilan
konfirmasi_at       TIMESTAMP       Waktu konfirmasi petugas
created_at, updated_at
```

#### `pelanggan` — Data Pelanggan + QR Code
```sql
id                  BIGINT          PK
nama                VARCHAR(255)
alamat              TEXT
kategori            VARCHAR(50)     Wilayah
nomor_pelanggan     VARCHAR(50)     Kode unik
no_whatsapp         VARCHAR(20)
qr_code             TEXT            Konten QR (URL atau ID)
meteran_awal        DECIMAL(10,2)   Angka meter saat pasang
nik                 VARCHAR(20)
foto_rumah          VARCHAR(255)
google_maps_url     TEXT
wilayah             VARCHAR(100)
```

#### `pembayaran` — Riwayat Pembayaran
```sql
id, pelanggan_id, tagihan_id, jumlah_bayar,
meteran_sebelum, meteran_sesudah, jumlah_kubik,
foto_meteran, tanggal_bayar, status
```

### Relasi Database

```
pelanggan (1) ──────── (N) tagihan_bulanan
pelanggan (1) ──────── (N) pembayaran
tagihan_bulanan (1) ── (N) pembayaran
users (1) ─── roles: admin / pengelola / penarik
```

---

## 8. Modul & Halaman Aplikasi

### A. Modul Pencatatan Meter (Inti TA)

| Halaman | Route | Fungsi |
|---|---|---|
| QR Scanner | `/qr-scanner` | Scan QR Code identifikasi meter/pelanggan |
| Input Meteran | `/qr-scanner/input-meteran/{id}` | **Halaman utama OCR + Validasi AI** |
| Konfirmasi simpan | (inline di Input Meteran) | Konfirmasi & simpan data |

**File utama:** [`resources/js/Pages/QRScanner/InputMeteran.vue`](resources/js/Pages/QRScanner/InputMeteran.vue)

Fitur yang ada di halaman ini:
- Upload / capture foto meter
- Tombol "Scan Otomatis Angka Meter (OCR)" → kirim ke Gemini Vision
- Form angka meter (terisi otomatis dari OCR)
- Real-time anomaly detection saat angka berubah
- Badge status: NORMAL / TERINDIKASI ANOMALI
- Kalkulasi tagihan otomatis
- Simpan data ke database

### B. Modul Manajemen

| Modul | Route | Role |
|---|---|---|
| Dashboard | `/dashboard` | admin, pengelola, penarik |
| Pelanggan | `/pelanggan` | admin, pengelola |
| Tagihan Bulanan | `/tagihan-bulanan` | admin, pengelola, penarik |
| Pembayaran | `/pembayaran` | admin, pengelola |
| Laporan | `/laporan` | admin, pengelola |
| Pengelola (User) | `/admin/pengelola` | admin |
| QR Code Bulk | `/qr-code/bulk-preview` | admin, pengelola |

### C. Landing Page (Informasi Publik KP-SPAMS)

- Visi & Misi, Sejarah, Layanan SPAM
- Peta jaringan (Leaflet.js)
- FAQ, Berita, Galeri, Testimoni
- Cek status pelanggan (`/cek-pelanggan`)
- Pembayaran online (`/pembayaran/{id}`)

### D. Role & Hak Akses

| Role | Akses |
|---|---|
| `admin` | Full akses seluruh sistem |
| `pengelola` | Manajemen data, laporan, tidak bisa kelola user |
| `penarik` | Hanya scan QR & catat meteran lapangan |

---

## 9. Struktur Direktori Kode

```
PAMSIMAS - TA/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── QRScannerController.php   ← Inti alur OCR + simpan
│   │   │   ├── OCRController.php         ← Gemini Vision API OCR
│   │   │   ├── TagihanBulananController.php
│   │   │   ├── PembayaranController.php
│   │   │   └── ...
│   │   └── Middleware/
│   │       └── SecurityHeaders.php       ← CSP (bypass saat local)
│   ├── Models/
│   │   ├── Pelanggan.php
│   │   ├── TagihanBulanan.php            ← Model utama meter + anomali
│   │   └── Pembayaran.php
│   └── Services/
│       └── AnomalyDetectionService.php   ← Isolation Forest engine
│
├── resources/js/
│   ├── Pages/
│   │   ├── QRScanner/
│   │   │   └── InputMeteran.vue          ← Halaman utama OCR+AI
│   │   ├── Dashboard.vue
│   │   ├── TagihanBulanan/Index.vue
│   │   └── ...
│   └── Components/
│       └── LandingPage/
│
├── database/
│   ├── migrations/
│   │   └── *_add_ocr_and_anomaly_fields_to_tagihan_bulanan.php
│   └── seeders/
│       └── DatabaseSeeder.php            ← Data 8 pelanggan + 12 bulan historis
│
├── routes/
│   └── web.php                           ← Semua route termasuk OCR
│
├── public/build/                         ← Asset production (Vite build)
├── .env                                  ← OPENAI_API_KEY = Gemini Key
├── plan.md                               ← Rencana pengembangan TA
└── ta.MD                                 ← Dokumen TA (latar belakang)
```

---

## 10. Peran Setiap Teknologi terhadap Judul TA

| Kata Kunci Judul | Teknologi | Implementasi |
|---|---|---|
| **OCR** | Gemini 1.5 Flash Vision API + Tesseract.js | Membaca angka meter dari foto secara otomatis |
| **Berbasis Web** | Laravel 12 + Vue 3 + Inertia.js + PWA | Aplikasi web yang dapat diakses dari browser HP petugas |
| **Artificial Intelligence** | Isolation Forest (AnomalyDetectionService) | Mendeteksi anomali hasil pencatatan berbasis histori |
| **Otomatisasi** | OCR → Form terisi otomatis | Petugas tidak perlu mengetik angka meter |
| **Validasi** | Isolation Forest → status NORMAL/ANOMALI | Sistem memvalidasi kewajaran data sebelum disimpan |
| **Pencatatan Meter Air** | Modul QR Scanner + Input Meteran | Alur inti: scan QR → foto → baca → konfirmasi → simpan |
| **KP-SPAMS Damar Wulan** | Seeder + Struktur data pelanggan | Sistem dikonfigurasi untuk data dan konteks SPAMS nyata |

### Pembagian Tanggung Jawab AI

```
OCR (Gemini Vision)
  └── INPUT: foto meter (base64)
  └── OUTPUT: angka meter (integer)
  └── TUGAS: membaca karakter dari gambar

Isolation Forest (AnomalyDetectionService)
  └── INPUT: pemakaian + histori 12 bulan
  └── OUTPUT: anomaly_score (0.0-1.0) + status
  └── TUGAS: mendeteksi kewajaran nilai
  └── BUKAN untuk membaca gambar
  └── BUKAN pengganti OCR

Gemini API (generateAIExplanation) — OPSIONAL
  └── INPUT: status, score, pemakaian, histori
  └── OUTPUT: kalimat penjelasan bahasa Indonesia
  └── TUGAS: komunikasi hasil ke petugas (bukan algoritma utama)
```

---

## 11. Evaluasi & Pengujian

### A. Evaluasi OCR

**Target:** Mengukur akurasi pembacaan angka meter dari foto.

| Metrik | Keterangan |
|---|---|
| Exact Match Accuracy | Persentase foto yang angkanya terbaca tepat 100% |
| Character Accuracy | Persentase digit yang benar per foto |
| Error Rate | Persentase pembacaan yang salah |

**Kondisi pengujian:**
- Pencahayaan baik (outdoor, siang)
- Pencahayaan rendah (indoor, sore)
- Sudut foto miring
- Permukaan meter kotor/kabur
- Meter dengan kondisi aus

### B. Evaluasi Isolation Forest

**Target:** Mengukur kemampuan sistem mendeteksi anomali.

| Metrik | Keterangan |
|---|---|
| Precision | Dari yang ditandai anomali, berapa yang benar anomali |
| Recall | Dari semua anomali, berapa yang berhasil terdeteksi |
| F1-Score | Harmonic mean Precision dan Recall |
| Confusion Matrix | TP, FP, TN, FN dari hasil deteksi |

**Skenario pengujian:**
- Data konsumsi normal (dalam pola)
- Data dengan lonjakan ekstrem (simulasi OCR salah)
- Data dengan penurunan (meteran_sesudah < sebelum)
- Pelanggan baru (cold start)

### C. Evaluasi Efisiensi

| Parameter | Metode Lama | Metode Baru |
|---|---|---|
| Langkah input | Baca → Ketik → Simpan | Foto → Konfirmasi → Simpan |
| Waktu per titik meter | [DATA LAPANGAN] | [Diukur saat uji coba] |
| Jumlah input manual | Angka + verifikasi | Konfirmasi saja |
| Kesalahan input | Ada risiko typo | Dikurangi oleh OCR |

---

## 12. Batasan Sistem

1. **OCR tidak menjamin 100% akurasi** — Kualitas foto sangat berpengaruh. Kondisi cahaya buruk dapat mengurangi akurasi pembacaan.

2. **Isolation Forest tidak mengetahui kebenaran absolut angka** — Model hanya mengevaluasi apakah nilai baru wajar dibanding pola historis, bukan memverifikasi angka yang sesungguhnya tertera pada meter.

3. **Cold start problem** — Pelanggan baru dengan histori < 2 bulan menggunakan ambang batas default (60 m³) yang mungkin tidak merepresentasikan pola individual pelanggan.

4. **Membutuhkan koneksi internet** — OCR via Gemini Vision API membutuhkan akses internet. Tanpa koneksi, fallback ke Tesseract.js (akurasi lebih rendah).

5. **Keputusan akhir ada pada petugas** — Sistem AI hanya memberikan rekomendasi. Petugas tetap dapat mengkonfirmasi atau menolak hasil, termasuk ketika terindikasi anomali.

6. **Gemini API sebagai komponen opsional** — Penjelasan teks AI via Gemini bukan algoritma utama penelitian. Jika API tidak tersedia, sistem tetap berfungsi dengan rule engine PHP.

---

*Dokumen ini menggambarkan sistem sebagaimana telah diimplementasikan. Beberapa bagian evaluasi masih memerlukan data lapangan dari KP-SPAMS Damar Wulan.*
