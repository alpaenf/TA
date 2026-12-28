# PAMSIMAS AI Engine

Python FastAPI microservice untuk sistem pencatatan meteran air PAMSIMAS.

## Fitur

| Endpoint | Fungsi | Library |
|---|---|---|
| `POST /predict/ocr` | Baca angka odometer meteran air | OpenCV + EasyOCR |
| `POST /predict/anomaly` | Deteksi anomali pemakaian | scikit-learn IsolationForest |
| `GET /health` | Health check | — |
| `GET /docs` | Dokumentasi API Swagger | FastAPI |

## Cara Menjalankan

### Windows — Command Prompt (CMD)

```cmd
cd ai_engine
start.bat
```

### Windows — PowerShell ⚠️

> **Penting:** PowerShell tidak menjalankan script dari direktori saat ini secara otomatis.
> Selalu gunakan `.\` di depan nama file `.bat`.

```powershell
cd ai_engine
.\start.bat
```

> Jika muncul error *"running scripts is disabled"*, jalankan dulu:
> ```powershell
> Set-ExecutionPolicy -Scope CurrentUser RemoteSigned
> ```

### Apa yang dilakukan `start.bat` secara otomatis

1. ✅ Cek apakah Python 3.9+ sudah terinstall
2. 📦 Buat virtual environment Python (`venv/`) jika belum ada
3. 📥 Install semua dependensi dari `requirements.txt`
4. 🚀 Jalankan server FastAPI di `http://127.0.0.1:8001`

> **Download EasyOCR model (~200MB) hanya terjadi sekali** saat pertama kali endpoint `/predict/ocr` dipanggil.

---

### Manual (jika `start.bat` gagal)

```bash
cd ai_engine

# Buat virtual environment
python -m venv venv

# Aktifkan venv
# CMD:
venv\Scripts\activate
# PowerShell:
.\venv\Scripts\Activate.ps1

# Install dependensi
pip install -r requirements.txt

# Jalankan server
python -m uvicorn main:app --host 127.0.0.1 --port 8001 --reload
```

### Verifikasi Server Berjalan

Setelah server aktif, buka browser dan akses:

| URL | Keterangan |
|-----|-----------|
| `http://127.0.0.1:8001/health` | Health check — harus return `{"status":"ok"}` |
| `http://127.0.0.1:8001/docs` | Swagger UI (dokumentasi API interaktif) |

Untuk menghentikan server: tekan **`Ctrl + C`** di terminal.

---

### Troubleshooting

| Masalah | Solusi |
|---------|--------|
| `start.bat` tidak dikenali di PowerShell | Gunakan `.\start.bat` |
| `Python tidak ditemukan` | Install Python 3.9+ dari [python.org](https://www.python.org/downloads/), centang **"Add to PATH"** |
| `running scripts is disabled` | Jalankan `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned` |
| Port 8001 sudah dipakai | Ubah port di `start.bat` baris terakhir dan sesuaikan `.env` Laravel |
| Error saat install dependensi | Pastikan pip terbaru: `python -m pip install --upgrade pip` |

## Struktur File

```
ai_engine/
├── main.py             # FastAPI app, endpoint OCR & Anomaly
├── ocr_engine.py       # Pipeline OpenCV preprocessing + EasyOCR
├── anomaly_engine.py   # Isolation Forest (scikit-learn)
├── requirements.txt    # Dependensi Python
├── start.bat           # Script startup Windows
└── README.md           # Dokumen ini
```

## Request Format

### OCR: `POST /predict/ocr`

```json
{
  "image": "data:image/jpeg;base64,/9j/4AAQ..."
}
```

Response:
```json
{
  "success": true,
  "value": 1245,
  "confidence": 87.3,
  "raw": "1245",
  "message": "Berhasil membaca angka meteran: 1245",
  "engine": "easyocr+opencv"
}
```

### Anomaly: `POST /predict/anomaly`

```json
{
  "pelanggan_id": "PLG-001",
  "meteran_sebelum": 1200,
  "meteran_sesudah": 1245,
  "history_pemakaian": [12.5, 14.0, 13.2, 11.8, 15.0, 13.7]
}
```

Response:
```json
{
  "success": true,
  "data": {
    "status": "NORMAL",
    "anomaly_score": 0.12,
    "pemakaian_kubik": 45.0,
    "rerata_historis": 13.37,
    "std_dev": 1.1,
    "persentase_lonjakan": 236.5,
    "catatan": "...",
    "method": "isolation_forest",
    "n_history": 6
  }
}
```

## Integrasi dengan Laravel

Laravel memanggil AI Engine via HTTP dari `AnomalyDetectionService.php` dan `OCRController.php`.
Pastikan AI Engine berjalan sebelum membuka aplikasi web.

URL AI Engine dikonfigurasi melalui `.env` Laravel:
```env
AI_ENGINE_URL=http://127.0.0.1:8001
```

## Catatan Akademis (TA)

### OCR Pipeline
1. **Decode Base64** → numpy array BGR
2. **Crop ROI** → area odometer (14%–86% horizontal, 13%–51% vertikal)
3. **CLAHE** (Contrast Limited Adaptive Histogram Equalization) → tingkatkan kontras lokal
4. **Bilateral Filter** → kurangi noise sambil pertahankan tepi digit
5. **Otsu Thresholding** → binarisasi adaptif optimal
6. **EasyOCR** → pengenalan karakter dengan deep learning (CRAFT + CRNN)

### Isolation Forest (Liu, Ting & Zhou, 2008)
- Membangun ensemble `n_estimators=100` pohon keputusan acak
- Titik anomali diisolasi dengan path lebih pendek
- `contamination=0.05` → estimasi 5% data historis adalah anomali
- Dilatih *on-the-fly* per request menggunakan data historis pelanggan
- Fallback Z-score jika data historis < 2 entri (cold start)
