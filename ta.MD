# Tugas Akhir — Sistem Informasi Pencatatan Meter Air KP-SPAMS Damar Wulan

> **Judul:**
> Implementasi Optical Character Recognition (OCR) Berbasis Web dengan Integrasi Artificial Intelligence untuk Otomatisasi dan Validasi Pencatatan Meter Air pada KP-SPAMS Damar Wulan

---

## BAB I — PENDAHULUAN

### 1.1 Latar Belakang

KP-SPAMS (Kelompok Pengelola Sistem Penyediaan Air Minum dan Sanitasi) Damar Wulan merupakan organisasi berbasis masyarakat yang bertugas mengelola distribusi air bersih bagi warga di wilayahnya. Sebagai unit pengelola skala desa, KP-SPAMS Damar Wulan mengelola seluruh siklus operasional secara mandiri — mulai dari pencatatan pemakaian meter air, perhitungan tagihan, penerimaan pembayaran, hingga pembuatan laporan keuangan bulanan.

Sebelum adanya sistem ini, **seluruh proses pengelolaan dilakukan secara manual menggunakan media kertas**. Petugas penarik (pencatat meter) mendatangi setiap rumah pelanggan, membaca angka pada odometer meter air, lalu mencatatnya di buku tulis atau formulir cetak. Angka tersebut kemudian dibawa pulang dan dihitung secara manual menggunakan kalkulator untuk menentukan volume pemakaian (selisih meteran bulan ini dikurangi bulan lalu) serta total tagihan berdasarkan tarif yang berlaku. Kwitansi pembayaran ditulis tangan, dan rekapitulasi keuangan bulanan disusun secara manual ke dalam buku kas. Proses ini memiliki sejumlah kelemahan mendasar yang berdampak langsung pada operasional organisasi:

**Pertama**, pencatatan manual sangat rentan terhadap kesalahan manusia (*human error*). Petugas yang harus membaca angka meter di kondisi lapangan yang beragam — pencahayaan minim, posisi meter sulit dijangkau, permukaan meter aus atau kotor — seringkali keliru membaca digit. Angka yang mirip secara visual seperti 6 dan 8, atau 1 dan 7, sangat rentan terbaca salah. Kesalahan baca ini langsung berdampak pada perhitungan tagihan yang tidak akurat.

**Kedua**, tidak adanya mekanisme validasi terhadap data yang dicatat. Pada sistem manual berbasis kertas, tidak ada cara otomatis untuk mengecek apakah angka yang ditulis petugas masuk akal dibandingkan pola pemakaian historis pelanggan. Jika seorang pelanggan yang biasanya memakai 20 m³ per bulan tiba-tiba tercatat 200 m³ akibat kesalahan tulis, tidak ada sistem peringatan yang aktif sebelum tagihan diterbitkan.

**Ketiga**, proses manual memakan waktu yang sangat lama. Petugas harus mengunjungi setiap titik meter, membaca angka, mencatatnya, pulang untuk menghitung tagihan satu per satu, menulis kwitansi, lalu merekap semuanya ke buku kas. Keseluruhan siklus ini bisa memakan waktu berhari-hari setiap bulannya.

**Keempat**, data yang tersimpan dalam bentuk kertas sulit dikelola, dicari, dan dianalisis. Tidak ada riwayat digital yang memudahkan pelacakan pemakaian per pelanggan dari waktu ke waktu. Jika terjadi sengketa tagihan dengan pelanggan, bukti yang tersedia hanya catatan tulisan tangan yang rentan hilang atau rusak.

Permasalahan-permasalahan tersebut mendorong kebutuhan akan sistem digital yang mampu menggantikan proses manual secara menyeluruh. Sistem ini tidak hanya perlu mendigitalkan pencatatan, tetapi juga harus mampu:
1. Membaca angka meter secara otomatis dari foto — sehingga petugas tidak perlu mengetik angka secara manual.
2. Memvalidasi kewajaran hasil pencatatan — sehingga kesalahan dapat terdeteksi sebelum data disimpan.
3. Menghitung tagihan secara otomatis — menghilangkan proses hitung manual dengan kalkulator.
4. Menyimpan seluruh data secara digital — memudahkan pelacakan, pelaporan, dan audit.

Untuk menjawab kebutuhan pertama, penelitian ini menerapkan **Optical Character Recognition (OCR)** menggunakan teknologi AI Vision. OCR memungkinkan sistem membaca angka dari foto odometer meter air secara otomatis, sehingga petugas cukup mengambil foto dan mengkonfirmasi hasilnya tanpa perlu mengetik angka. Teknologi OCR yang digunakan memanfaatkan Gemini Vision AI sebagai mesin utama, dengan Python AI Engine (OpenCV + EasyOCR) sebagai fallback, serta Tesseract.js di sisi browser sebagai lapisan cadangan terakhir.

Untuk menjawab kebutuhan kedua, penelitian ini mengintegrasikan algoritma **Isolation Forest** sebagai mekanisme deteksi anomali. Isolation Forest (Liu, Ting, & Zhou, 2008) adalah algoritma *unsupervised anomaly detection* yang bekerja dengan membangun *ensemble* pohon isolasi secara acak. Titik data yang dapat diisolasi dengan jalur lebih pendek dianggap anomali karena berbeda secara signifikan dari distribusi data lainnya. Dalam sistem ini, Isolation Forest dilatih menggunakan data historis pemakaian setiap pelanggan, dan ketika nilai baru diperoleh dari OCR, algoritma mengevaluasi apakah nilai tersebut wajar berdasarkan pola historis. Jika terdeteksi anomali, sistem menampilkan peringatan kepada petugas sebelum data dikonfirmasi — sehingga keputusan akhir tetap berada pada manusia.

Hubungan OCR dan Isolation Forest dalam sistem ini bersifat **komplementer dan berurutan**: OCR mengekstrak angka dari foto, kemudian Isolation Forest mengevaluasi kewajaran angka tersebut. Kedua komponen ini, bersama dengan identifikasi pelanggan via QR Code, perhitungan tagihan otomatis, manajemen pembayaran, dan pelaporan keuangan, diintegrasikan dalam satu **sistem informasi berbasis web (PWA)** yang dapat diakses dari perangkat mobile petugas di lapangan.

---

### 1.2 Identifikasi Masalah

Berdasarkan latar belakang yang telah diuraikan, masalah yang diidentifikasi adalah:

1. **Pencatatan pemakaian meter air masih dilakukan secara manual menggunakan media kertas** — petugas membaca angka meter lalu menulis di buku catatan, sehingga rentan terhadap kesalahan baca dan kesalahan tulis.

2. **Tidak ada mekanisme validasi otomatis terhadap data pencatatan** — angka yang dicatat petugas langsung dianggap benar tanpa pengecekan kewajaran berdasarkan pola historis, sehingga kesalahan baru diketahui setelah tagihan diterbitkan.

3. **Perhitungan tagihan dilakukan secara manual** — petugas menghitung selisih pemakaian dan total tagihan menggunakan kalkulator, yang juga rentan terhadap kesalahan hitung.

4. **Pengelolaan data pelanggan, pembayaran, dan laporan keuangan berbasis kertas** — mengakibatkan data sulit dicari, rentan hilang/rusak, dan tidak dapat dianalisis secara efisien.

5. **Tidak ada transparansi informasi bagi pelanggan** — pelanggan tidak dapat mengecek status tagihan, riwayat pemakaian, atau informasi layanan secara mandiri.

---

### 1.3 Rumusan Masalah

Bagaimana merancang dan mengimplementasikan sistem informasi berbasis web yang mengintegrasikan OCR dan Isolation Forest untuk mengotomatisasi pencatatan meter air dan memvalidasi hasil pencatatan pada KP-SPAMS Damar Wulan?

---

### 1.4 Tujuan Penelitian

1. Mengimplementasikan sistem OCR berbasis AI Vision untuk membaca angka meter air secara otomatis dari foto.
2. Mengimplementasikan algoritma Isolation Forest untuk mendeteksi anomali hasil pencatatan berdasarkan pola historis pemakaian pelanggan.
3. Membangun sistem informasi berbasis web (PWA) yang mengintegrasikan seluruh proses operasional KP-SPAMS — dari pencatatan meter, perhitungan tagihan, manajemen pembayaran, hingga pelaporan keuangan — menggantikan proses manual berbasis kertas.

---

### 1.5 Batasan Masalah

1. Sistem dikembangkan khusus untuk konteks operasional KP-SPAMS Damar Wulan.
2. OCR difokuskan pada pembacaan meter air analog (odometer mekanik) dengan berbagai merek/tipe.
3. Isolation Forest hanya mengevaluasi kewajaran nilai berdasarkan pola historis, bukan memverifikasi kebenaran absolut angka pada meter.
4. OCR membutuhkan koneksi internet (untuk AI Vision API); jika offline, tersedia fallback ke Tesseract.js dengan akurasi lebih rendah.
5. Keputusan akhir atas hasil OCR dan validasi anomali tetap berada pada petugas (human-in-the-loop).

---

## BAB II — GAMBARAN UMUM SISTEM

### 2.1 Deskripsi Sistem

Sistem ini adalah **aplikasi web Progressive Web App (PWA)** yang mendigitalkan dan mengotomatisasi seluruh proses operasional KP-SPAMS Damar Wulan. Sistem ini menggantikan alur kerja manual berbasis kertas yang sebelumnya digunakan.

| Proses | Cara Lama (Manual/Kertas) | Cara Baru (Sistem Web) |
|---|---|---|
| Identifikasi pelanggan | Hafalan atau buku daftar | Scan QR Code otomatis |
| Baca angka meter | Mata petugas → tulis di buku | Foto → OCR AI baca otomatis |
| Validasi kewajaran data | Tidak ada | Isolation Forest deteksi anomali real-time |
| Hitung tagihan | Kalkulator manual | Otomatis berdasarkan tarif di database |
| Pembayaran | Kwitansi tulis tangan | Digital dengan struk cetak/WhatsApp |
| Rekap keuangan | Buku kas manual | Laporan otomatis dengan export Excel/PDF |
| Data pelanggan | Arsip kertas | Database digital dengan pencarian |
| Informasi publik | Tidak ada | Landing page & cek status online |

### 2.2 Prinsip Utama

```
Petugas TIDAK mengetik angka meter.
Petugas HANYA mengambil foto dan mengkonfirmasi hasil.
Semua perhitungan dan laporan diotomatisasi oleh sistem.
```

---

## BAB III — STACK TEKNOLOGI

### 3.1 Backend

| Komponen | Teknologi |
|---|---|
| Framework | **Laravel 12** (PHP 8.3) |
| ORM | Eloquent |
| Database | **MySQL** |
| Auth | Laravel Session |
| HTTP Client | Laravel Http Facade |

### 3.2 Frontend

| Komponen | Teknologi |
|---|---|
| UI Framework | **Vue 3** + **Inertia.js** |
| Build Tool | **Vite** |
| Styling | **Tailwind CSS** |
| PWA | Vite PWA Plugin |
| QR Scanner | jsQR / html5-qrcode |
| Map | Leaflet.js + OpenStreetMap |
| OCR (browser fallback) | Tesseract.js |

### 3.3 AI & External API

| Komponen | Teknologi | Peran |
|---|---|---|
| **OCR Vision (Utama)** | Gemini Vision AI (Google) | Membaca angka meter dari foto — akurasi tinggi (~98%) |
| **OCR Vision (Fallback 1)** | Groq Llama Vision API | Fallback jika Gemini error/limit |
| **OCR Engine (Fallback 2)** | Python AI Engine (OpenCV + EasyOCR via FastAPI) | Fallback lokal tanpa API key cloud |
| **OCR Browser (Fallback 3)** | Tesseract.js | Fallback terakhir di sisi browser |
| **Anomaly Detection (Utama)** | Python Isolation Forest (scikit-learn via FastAPI) | Algoritma AI utama — deteksi anomali pemakaian |
| **Anomaly Detection (Fallback)** | PHP Z-Score Proxy | Fallback jika Python Engine tidak aktif |
| **AI Explanation** | Groq / Gemini Text API | Penjelasan teks hasil validasi (opsional) |

### 3.4 Python AI Engine (Microservice)

Sistem menyertakan microservice Python (`ai_engine/`) yang berjalan di `localhost:8001` sebagai sidecar:

```
ai_engine/
├── main.py              ← FastAPI entry point (2 endpoint)
├── ocr_engine.py        ← OpenCV preprocessing + EasyOCR
├── anomaly_engine.py    ← Isolation Forest (scikit-learn)
├── requirements.txt     ← Dependencies (fastapi, sklearn, easyocr, opencv)
└── start.bat            ← Script untuk menjalankan engine
```

**Endpoints:**
- `POST /predict/ocr` → Baca angka meter dari gambar base64
- `POST /predict/anomaly` → Deteksi anomali pemakaian via Isolation Forest

---

## BAB IV — ARSITEKTUR SISTEM

### 4.1 Diagram Arsitektur

```
┌──────────────────────────────────────────────────────────────┐
│                    PETUGAS LAPANGAN                           │
│                  (Browser / PWA App)                          │
│   ┌──────────┐  ┌──────────┐  ┌────────────┐                │
│   │ QR Scan  │  │ Kamera   │  │ Tesseract  │  (Fallback 3)  │
│   │ (jsQR)   │  │ (Foto)   │  │ .js OCR    │                │
│   └──────────┘  └──────────┘  └────────────┘                │
└───────────────────────┬──────────────────────────────────────┘
                        │  HTTPS
                        ▼
┌──────────────────────────────────────────────────────────────┐
│               LARAVEL APPLICATION SERVER                      │
│  ┌────────────┐  ┌────────────────┐  ┌─────────────────┐     │
│  │  Routes    │  │  Controllers   │  │   Middleware     │     │
│  │  web.php   │  │  QRScanner     │  │  Auth, Role      │     │
│  │            │  │  OCR           │  │  RateLimit       │     │
│  │            │  │  Tagihan       │  │  SecurityHeaders │     │
│  │            │  │  Pembayaran    │  │                  │     │
│  │            │  │  Laporan       │  │                  │     │
│  └────────────┘  └───────┬────────┘  └─────────────────┘     │
│                          │                                    │
│  ┌───────────────────────▼──────────────────────────────┐    │
│  │                    SERVICES                           │    │
│  │  AnomalyDetectionService (PHP Z-Score — Fallback)     │    │
│  └───────────────────────┬──────────────────────────────┘    │
│                          │                                    │
│  ┌───────────────────────▼──────────────────────────────┐    │
│  │                 DATABASE (MySQL)                       │    │
│  │  pelanggan | tagihan_bulanan | pembayaran              │    │
│  │  users | informasi_tarifs | laporan_bulanan            │    │
│  │  berita | galeri | testimoni | faqs | ...              │    │
│  └──────────────────────────────────────────────────────┘    │
└──────────────────────────┬───────────────────────────────────┘
                           │  HTTP (localhost)
            ┌──────────────┼──────────────┐
            ▼                             ▼
┌──────────────────────┐    ┌──────────────────────────────┐
│  GOOGLE GEMINI API   │    │  PYTHON AI ENGINE (:8001)    │
│  Gemini Vision AI    │    │  /predict/ocr (EasyOCR)      │
│  (+ Groq Fallback)   │    │  /predict/anomaly (IF)       │
└──────────────────────┘    └──────────────────────────────┘
```

### 4.2 Strategi Fallback Bertingkat

Sistem dirancang dengan *multi-layer fallback* agar tetap berfungsi dalam berbagai kondisi:

**OCR (Pembacaan Meter):**
1. Gemini Vision AI → akurasi ~98%, butuh API key + internet
2. Groq Llama Vision → akurasi ~97%, butuh API key + internet
3. Python AI Engine (OpenCV + EasyOCR) → lokal, butuh Python running
4. Tesseract.js (browser) → paling dasar, berjalan di sisi klien

**Anomaly Detection (Validasi):**
1. Python Isolation Forest (scikit-learn) → model ML sesungguhnya
2. PHP Z-Score Proxy → pendekatan statistik sebagai fallback

---

## BAB V — ALUR KERJA UTAMA

### 5.1 Alur Pencatatan Meter (Scan QR → OCR → Validasi → Simpan)

```
1. PETUGAS membuka halaman QR Scanner di HP
   └─▶ GET /qr-scanner

2. SCAN QR CODE pada meter pelanggan
   └─▶ jsQR membaca QR dari kamera browser
   └─▶ POST /api/qr-scanner/scan
   └─▶ Sistem mengidentifikasi pelanggan & data meter
   └─▶ Redirect ke halaman InputMeteran/{id}

3. TAMPIL DATA PELANGGAN & HISTORI
   └─▶ Nama, alamat, meteran bulan lalu, histori pemakaian, tarif

4. AMBIL FOTO METER
   └─▶ Petugas arahkan kamera ke odometer meter
   └─▶ Foto tersimpan sebagai base64

5. OCR — BACA ANGKA METER OTOMATIS
   └─▶ POST /api/ocr/read-meter
   └─▶ Backend: Gemini Vision AI membaca angka dari foto
   └─▶ Pre-processing: Crop ROI area odometer (GD library)
   └─▶ Response: { success: true, value: 51, confidence: 98 }

6. FORM TERISI OTOMATIS
   └─▶ Field "Angka Meter Sesudah" terisi = 51
   └─▶ Kalkulasi pemakaian & tagihan otomatis

7. VALIDASI ANOMALI (Isolation Forest) — Real-time
   └─▶ POST /api/qr-scanner/check-anomaly
   └─▶ Isolation Forest evaluasi kewajaran pemakaian
   └─▶ Hasil: NORMAL (badge hijau) atau TERINDIKASI ANOMALI (badge merah)

8. KONFIRMASI & SIMPAN
   └─▶ Petugas konfirmasi → data tersimpan ke database
   └─▶ Tagihan otomatis terhitung berdasarkan tarif
```

### 5.2 Komponen OCR — Detail

**Lokasi Kode:**
- Backend: `app/Http/Controllers/OCRController.php`
- Frontend: `resources/js/Pages/QRScanner/InputMeteran.vue`
- Route: `POST /api/ocr/read-meter`

**Pre-processing (Server-side):**
- Crop ROI area odometer: x=12%-88%, y=10%-42% dari foto
- Menghilangkan nomor seri (bawah) dan jarum bulat agar AI fokus ke digit counter

**Prompt OCR (untuk AI Vision):**
```
Sistem OCR AI profesional pengenal angka meteran air.
Periksa foto dan temukan KOTAK COUNTER ODOMETER.
Baca seluruh digit dari kiri ke kanan secara UTUH.
ABAIKAN nomor seri pabrik, merk, tulisan m3, dan jarum bulat.
Keluarkan HANYA JSON: {"value": 51}
```

**Dukungan Multi-Model Meter:**
- Tipe 6 digit (5 hitam + 1 merah): `[0][0][0][0][5][1]` → 51
- Tipe 5 digit hitam murni: `[0][0][1][2][8]` → 128
- Tipe digital/LCD: baca langsung angka di layar

### 5.3 Komponen Anomaly Detection (Isolation Forest) — Detail

**Lokasi Kode:**
- Python Engine: `ai_engine/anomaly_engine.py` (Isolation Forest sesungguhnya via scikit-learn)
- PHP Fallback: `app/Services/AnomalyDetectionService.php` (Z-Score proxy)
- Controller: `app/Http/Controllers/QRScannerController.php` → method `checkAnomaly()`
- Frontend: `resources/js/Pages/QRScanner/InputMeteran.vue` → fungsi `checkAnomalyRealtime()`
- Route: `POST /api/qr-scanner/check-anomaly`

**Algoritma Isolation Forest (Python — scikit-learn):**
```
Parameter:
  n_estimators = 100          # Jumlah pohon dalam ensemble
  contamination = 0.05        # Estimasi 5% data adalah anomali

Proses:
  1. Ambil histori pemakaian 12 bulan terakhir pelanggan
  2. Latih model IsolationForest on-the-fly (data kecil, latih cepat)
  3. Prediksi: pemakaian baru → inlier (normal) atau outlier (anomali)
  4. Hitung anomaly_score dari decision_function sklearn

Kriteria ANOMALI:
  - Model IF memprediksi outlier (-1), ATAU
  - anomaly_score ≥ 0.60, ATAU
  - Z-Score ≥ 2.5, ATAU
  - pemakaian > 3× rata-rata historis (dan pemakaian > 30 m³)
  - meteran_sesudah < meteran_sebelum → ANOMALI KRITIS (langsung)

Cold Start (pelanggan baru, histori < 2):
  - Gunakan ambang batas default: > 60 m³ = anomali
```

**Contoh Kasus:**

| Skenario | Histori (m³) | Baru | Anomaly Score | Status |
|---|---|---|---|---|
| Normal | [18, 21, 19, 23, 20] μ=20.2 | 22 m³ | 0.38 | ✅ NORMAL |
| Misread OCR | [18, 21, 19, 23, 20] μ=20.2 | 220 m³ | ≈1.00 | ⚠️ ANOMALI |
| Meter mundur | sebelum=51 | sesudah=3 | 1.00 | ⚠️ ANOMALI KRITIS |

---

## BAB VI — SKEMA DATABASE

### 6.1 Tabel Utama

#### `pelanggan` — Data Pelanggan
```sql
id                  BIGINT          PK
nama                VARCHAR(255)
alamat              TEXT
nomor_pelanggan     VARCHAR(50)     Kode unik
kategori            VARCHAR(50)     Wilayah/Kategori
wilayah             VARCHAR(100)
no_whatsapp         VARCHAR(20)
nik                 VARCHAR(20)
foto_rumah          VARCHAR(255)
qr_code             TEXT            Konten QR (URL atau ID)
meteran_awal        DECIMAL(10,2)   Angka meter saat pasang
google_maps_url     TEXT
latitude, longitude DOUBLE          Koordinat (opsional, untuk peta)
status_aktif        BOOLEAN
```

#### `tagihan_bulanan` — Pencatatan Meter + Tagihan (Inti TA)
```sql
id                  BIGINT          PK
pelanggan_id        BIGINT          FK → pelanggan.id
bulan               VARCHAR(7)      Format: YYYY-MM
meteran_sebelum     DECIMAL(10,2)   Angka meter bulan lalu
meteran_sesudah     DECIMAL(10,2)   Angka meter bulan ini (dari OCR)
pemakaian_kubik     DECIMAL(10,2)   Computed: sesudah - sebelum
foto_meteran        TEXT            Path/base64 foto meter
ocr_confidence      FLOAT           Tingkat kepercayaan OCR (0-100)
anomaly_score       FLOAT           Skor anomali Isolation Forest (0.00-1.00)
status_validasi     VARCHAR(30)     NORMAL / TERINDIKASI_ANOMALI
catatan_anomali     TEXT            Penjelasan AI / rule engine
tarif_per_kubik     DECIMAL(10,2)
biaya_abunemen      DECIMAL(10,2)
total_tagihan       DECIMAL(10,2)
jumlah_terbayar     DECIMAL(12,2)
status_bayar        ENUM            belum_bayar / sudah_bayar / cicilan
konfirmasi_at       TIMESTAMP       Waktu konfirmasi petugas
```

#### `pembayaran` — Riwayat Pembayaran
```sql
id                  BIGINT          PK
pelanggan_id        BIGINT          FK → pelanggan.id
tagihan_id          BIGINT          FK → tagihan_bulanan.id (nullable)
jumlah_bayar        DECIMAL(10,2)
meteran_sebelum     DECIMAL(10,2)
meteran_sesudah     DECIMAL(10,2)
jumlah_kubik        DECIMAL(10,2)
foto_meteran        TEXT
tanggal_bayar       DATE
status              VARCHAR
```

#### `users` — Pengguna Sistem
```sql
id, name, email, password, pin
role                VARCHAR         admin / pengelola / penarik
wilayah             VARCHAR         Area tugas (untuk penarik)
ukuran_kertas       VARCHAR         Preferensi cetak struk
```

#### `laporan_bulanan` — Rekap Keuangan
```sql
id, bulan, total_pelanggan, total_pemakaian,
total_pendapatan, biaya_operasional, biaya_pad_desa,
biaya_csr, wilayah
```

### 6.2 Relasi Database

```
pelanggan (1) ──────── (N) tagihan_bulanan
pelanggan (1) ──────── (N) pembayaran
tagihan_bulanan (1) ── (N) pembayaran
users (1) ─── roles: admin / pengelola / penarik
```

### 6.3 Tabel Pendukung (Landing Page & Konfigurasi)

| Tabel | Fungsi |
|---|---|
| `beritas` | Berita/pengumuman untuk landing page |
| `visi_misis` | Visi & misi organisasi |
| `galeris` | Galeri foto |
| `sejarahs` | Sejarah organisasi |
| `layanan_spams` | Informasi layanan SPAMS |
| `testimonis` | Testimoni pelanggan |
| `faqs` | Frequently Asked Questions |
| `informasi_tarifs` | Informasi tarif air |
| `payment_settings` | Konfigurasi pembayaran |
| `map_settings` | Konfigurasi marker peta |

---

## BAB VII — MODUL & HALAMAN APLIKASI

### A. Modul Pencatatan Meter (Inti Penelitian TA)

| Halaman | Route | Fungsi |
|---|---|---|
| QR Scanner | `/qr-scanner` | Scan QR Code identifikasi pelanggan/meter |
| Input Meteran | `/qr-scanner/input-meteran/{id}` | **Halaman utama: foto → OCR → validasi AI → simpan** |

**Fitur pada halaman Input Meteran:**
- Upload / capture foto meter dari kamera
- Tombol "Scan Otomatis Angka Meter (OCR)" → kirim ke AI Vision
- Form angka meter terisi otomatis dari hasil OCR
- Real-time anomaly detection saat angka berubah
- Badge status: NORMAL (hijau) / TERINDIKASI ANOMALI (merah)
- Kalkulasi tagihan otomatis
- Simpan data + foto ke database

### B. Modul Manajemen Operasional

| Modul | Route | Fungsi |
|---|---|---|
| Dashboard | `/dashboard` | Overview statistik: pelanggan, pendapatan, pemakaian, grafik |
| Data Pelanggan | `/cek-pelanggan` | CRUD data pelanggan + export Excel/PDF |
| Tagihan Bulanan | `/tagihan-bulanan` | Kelola tagihan per bulan, generate bulk, approve/reject |
| Pembayaran | `/pembayaran` | Riwayat pembayaran, input bayar, cicilan, struk cetak/PDF |
| Laporan Keuangan | `/laporan` | Rekap pendapatan, biaya operasional, export Excel/PDF |
| QR Code Bulk | `/qr-code/bulk-preview` | Cetak QR Code semua pelanggan dalam satu halaman |
| Peta Pelanggan | `/peta` | Peta interaktif (Leaflet) lokasi pelanggan |

### C. Modul Admin

| Modul | Route | Fungsi |
|---|---|---|
| Manajemen Pengelola | `/admin/pengelola` | CRUD user (admin, pengelola, penarik) dengan PIN |
| Landing Page Admin | `/admin/landing-page` | Kelola konten landing page (berita, galeri, visi-misi, dll) |
| Payment Settings | `/admin/payment-settings` | Konfigurasi metode pembayaran |
| Map Settings | `/admin/map-settings` | Konfigurasi marker peta |
| Gaji Penarik | `/admin/gaji-penarik` | Informasi gaji petugas penarik |

### D. Halaman Publik (Landing Page)

| Halaman | Fungsi |
|---|---|
| Landing Page (`/`) | Company profile: visi-misi, sejarah, layanan, statistik, FAQ, berita, galeri, testimoni, informasi tarif |
| Peta Jaringan | Peta interaktif lokasi kantor, sumber air, pelanggan (Leaflet + OpenStreetMap) |
| Pembayaran Online | `/pembayaran/{id}` — Pelanggan bisa lihat & konfirmasi tagihan |

### E. Role & Hak Akses

| Role | Akses |
|---|---|
| `admin` | Full akses seluruh sistem |
| `pengelola` | Manajemen data, laporan, tidak bisa kelola user |
| `penarik` | Hanya scan QR & catat meteran di lapangan |

---

## BAB VIII — PERAN TEKNOLOGI TERHADAP JUDUL TA

| Kata Kunci Judul | Teknologi | Implementasi |
|---|---|---|
| **OCR** | Gemini Vision AI + Groq Llama Vision + EasyOCR + Tesseract.js | Membaca angka meter dari foto secara otomatis (4-layer fallback) |
| **Berbasis Web** | Laravel 12 + Vue 3 + Inertia.js + PWA | Aplikasi web yang diakses dari browser HP petugas di lapangan |
| **Artificial Intelligence** | Isolation Forest (scikit-learn, Python) | Deteksi anomali hasil pencatatan berbasis pola historis pelanggan |
| **Otomatisasi** | OCR → Form terisi otomatis → Tagihan terhitung otomatis | Menggantikan seluruh proses manual (baca, tulis, hitung) |
| **Validasi** | Isolation Forest → status NORMAL/ANOMALI + penjelasan AI | Sistem memvalidasi kewajaran data sebelum disimpan |
| **Pencatatan Meter Air** | Modul QR Scanner + Input Meteran | Alur inti: scan QR → foto → baca → validasi → konfirmasi → simpan |
| **KP-SPAMS Damar Wulan** | Data pelanggan + struktur organisasi | Sistem dikonfigurasi untuk konteks operasional SPAMS nyata |

### Pembagian Tanggung Jawab Komponen AI

```
OCR (Gemini/Groq/EasyOCR Vision)
  └── INPUT: foto meter (base64)
  └── OUTPUT: angka meter (integer)
  └── TUGAS: membaca karakter dari gambar

Isolation Forest (scikit-learn / PHP Z-Score)
  └── INPUT: pemakaian baru + histori 12 bulan
  └── OUTPUT: anomaly_score (0.0-1.0) + status
  └── TUGAS: mendeteksi kewajaran nilai berdasarkan pola historis
  └── BUKAN untuk membaca gambar
  └── BUKAN pengganti OCR

AI Explanation (Groq/Gemini Text) — OPSIONAL
  └── INPUT: status, score, pemakaian, histori
  └── OUTPUT: kalimat penjelasan bahasa Indonesia
  └── TUGAS: komunikasi hasil ke petugas (bukan algoritma utama)
```

---

## BAB IX — RENCANA EVALUASI & PENGUJIAN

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
- Data dengan lonjakan ekstrem (simulasi OCR salah baca)
- Data dengan penurunan (meteran_sesudah < sebelum)
- Pelanggan baru (cold start, histori < 2 bulan)

### C. Evaluasi Efisiensi (Perbandingan Manual vs Sistem)

| Parameter | Cara Lama (Kertas) | Cara Baru (Sistem) |
|---|---|---|
| Alat pencatatan | Buku tulis + pulpen | HP (browser/PWA) |
| Langkah pencatatan | Baca → Tulis di buku → Hitung kalkulator → Tulis kwitansi | Scan QR → Foto → Konfirmasi |
| Identifikasi pelanggan | Hafalan / daftar kertas | QR Code otomatis |
| Input angka meter | Tulis manual di buku | OCR otomatis dari foto |
| Hitung tagihan | Kalkulator manual | Otomatis oleh sistem |
| Validasi kewajaran | Tidak ada | Isolation Forest real-time |
| Bukti pencatatan | Tulisan tangan (rentan hilang) | Foto digital + data terstruktur |
| Rekap keuangan | Buku kas manual | Laporan otomatis + export |
| Waktu per titik meter | ±125 detik (2.08 menit) | ±13 detik (0.21 menit) — Efisiensi 89.6% |

---

## BAB X — BATASAN SISTEM

1. **OCR tidak menjamin 100% akurasi** — Kualitas foto sangat berpengaruh. Kondisi cahaya buruk, meter kotor, atau sudut foto miring dapat mengurangi akurasi pembacaan.

2. **Isolation Forest tidak mengetahui kebenaran absolut angka** — Model hanya mengevaluasi apakah nilai baru wajar dibanding pola historis, bukan memverifikasi angka yang sesungguhnya tertera pada meter.

3. **Cold start problem** — Pelanggan baru dengan histori < 2 bulan menggunakan ambang batas default (60 m³) yang mungkin tidak merepresentasikan pola individual pelanggan.

4. **OCR utama membutuhkan koneksi internet** — Gemini/Groq Vision API membutuhkan akses internet. Tanpa koneksi, fallback ke Python Engine (lokal) atau Tesseract.js (browser) dengan akurasi lebih rendah.

5. **Keputusan akhir ada pada petugas** — Sistem AI hanya memberikan rekomendasi. Petugas tetap dapat mengkonfirmasi atau menolak hasil, termasuk ketika terindikasi anomali.

6. **AI Explanation bersifat opsional** — Penjelasan teks AI via Groq/Gemini bukan algoritma utama penelitian. Jika API tidak tersedia, sistem tetap berfungsi dengan rule engine PHP (template teks statis).
