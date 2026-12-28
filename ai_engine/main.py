"""
PAMSIMAS AI Engine — FastAPI Microservice
==========================================
Dua endpoint utama:
  POST /predict/ocr      → Baca angka meteran air dari gambar (OpenCV + EasyOCR)
  POST /predict/anomaly  → Deteksi anomali pemakaian (Isolation Forest, scikit-learn)

Dijalankan sebagai sidecar di localhost:8001, dipanggil oleh Laravel via HTTP.
"""

import logging
import time
from contextlib import asynccontextmanager
from typing import Optional

import uvicorn
from fastapi import FastAPI, HTTPException, Request
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse
from pydantic import BaseModel, Field, field_validator

from anomaly_engine import analyze_anomaly
from ocr_engine import get_reader, read_meter_from_base64

# ─────────────────────────────────────────────────────────────────
# Logging
# ─────────────────────────────────────────────────────────────────
logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
    datefmt="%Y-%m-%d %H:%M:%S",
)
logger = logging.getLogger("pamsimas_ai")


# ─────────────────────────────────────────────────────────────────
# Lifespan: preload EasyOCR model saat startup
# ─────────────────────────────────────────────────────────────────
@asynccontextmanager
async def lifespan(app: FastAPI):
    """Preload EasyOCR reader saat startup agar request pertama tidak lambat."""
    logger.info("=" * 60)
    logger.info("PAMSIMAS AI Engine — Starting up...")
    logger.info("Preloading EasyOCR model (may take ~30s on first run)...")
    try:
        get_reader()
        logger.info("EasyOCR model loaded successfully.")
    except Exception as e:
        logger.error(f"Failed to preload EasyOCR model: {e}")
    logger.info("AI Engine ready at http://127.0.0.1:8001")
    logger.info("=" * 60)
    yield
    logger.info("PAMSIMAS AI Engine — Shutting down.")


# ─────────────────────────────────────────────────────────────────
# FastAPI App
# ─────────────────────────────────────────────────────────────────
app = FastAPI(
    title="PAMSIMAS AI Engine",
    description=(
        "Microservice AI untuk sistem pencatatan meteran air PAMSIMAS KP-SPAMS Damar Wulan. "
        "Menyediakan layanan OCR (OpenCV + EasyOCR) dan Anomaly Detection (Isolation Forest)."
    ),
    version="1.0.0",
    lifespan=lifespan,
)

# CORS: izinkan request dari Laravel (localhost)
app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://localhost", "http://localhost:8000", "http://127.0.0.1", "http://127.0.0.1:8000"],
    allow_credentials=True,
    allow_methods=["POST", "GET"],
    allow_headers=["*"],
)


# ─────────────────────────────────────────────────────────────────
# Request Timing Middleware
# ─────────────────────────────────────────────────────────────────
@app.middleware("http")
async def log_request_time(request: Request, call_next):
    start = time.time()
    response = await call_next(request)
    elapsed = round((time.time() - start) * 1000)
    logger.info(f"{request.method} {request.url.path} → {response.status_code} ({elapsed}ms)")
    return response


# ─────────────────────────────────────────────────────────────────
# Pydantic Models
# ─────────────────────────────────────────────────────────────────
class OCRRequest(BaseModel):
    """
    Request body untuk endpoint OCR.
    image: Gambar meteran dalam format base64 (dengan atau tanpa prefix data-URI)
    """
    image: str = Field(..., min_length=100, description="Gambar base64 meteran air")

    @field_validator("image")
    @classmethod
    def validate_image_not_empty(cls, v: str) -> str:
        if not v or len(v.strip()) < 100:
            raise ValueError("Field 'image' terlalu pendek atau kosong.")
        return v.strip()


class AnomalyRequest(BaseModel):
    """
    Request body untuk endpoint Anomaly Detection.
    """
    pelanggan_id: str = Field(..., description="ID Pelanggan (untuk logging)")
    meteran_sebelum: float = Field(..., ge=0, description="Angka meteran bulan lalu (m³)")
    meteran_sesudah: float = Field(..., ge=0, description="Angka meteran baru yang diinput (m³)")
    history_pemakaian: list[float] = Field(
        default=[],
        description="Data historis pemakaian m³/bulan (maks 12 bulan terakhir)",
    )

    @field_validator("history_pemakaian")
    @classmethod
    def validate_history(cls, v: list[float]) -> list[float]:
        if len(v) > 24:
            raise ValueError("history_pemakaian maksimal 24 entri.")
        return [max(0.0, h) for h in v]


# ─────────────────────────────────────────────────────────────────
# Endpoints
# ─────────────────────────────────────────────────────────────────
@app.get("/", tags=["Health"])
async def root():
    """Health check endpoint."""
    return {
        "service": "PAMSIMAS AI Engine",
        "status": "running",
        "version": "1.0.0",
        "endpoints": {
            "ocr": "POST /predict/ocr",
            "anomaly": "POST /predict/anomaly",
            "docs": "GET /docs",
        },
    }


@app.get("/health", tags=["Health"])
async def health_check():
    """Health check untuk Laravel dapat memverifikasi AI Engine aktif."""
    return {"status": "ok", "engine": "pamsimas-ai-v1"}


@app.post("/predict/ocr", tags=["OCR"])
async def predict_ocr(payload: OCRRequest):
    """
    **Pembacaan Angka Meteran Air via OCR**

    Pipeline:
    1. Decode base64 image
    2. Crop ROI area odometer
    3. Preprocessing OpenCV (CLAHE, bilateral filter, Otsu threshold)
    4. EasyOCR → ekstrak digit
    5. Parsing: pilih string digit terpanjang (4–6 karakter)

    Response sama persis dengan format Gemini Vision API yang sebelumnya digunakan
    di `OCRController.php` agar tidak ada perubahan di frontend Vue.
    """
    logger.info("[OCR] Menerima request pembacaan meteran")
    result = read_meter_from_base64(payload.image)

    # Format response: compatible dengan OCRController.php yang ada
    return {
        "success": result["success"],
        "value": result.get("value"),
        "confidence": result.get("confidence", 0),
        "raw": " | ".join(result.get("raw_texts", [])),
        "message": result.get("message", ""),
        "engine": result.get("engine", "easyocr+opencv"),
    }


@app.post("/predict/anomaly", tags=["Anomaly Detection"])
async def predict_anomaly(payload: AnomalyRequest):
    """
    **Deteksi Anomali Pemakaian Air — Isolation Forest**

    Algoritma: `sklearn.ensemble.IsolationForest` (Liu, Ting & Zhou, 2008)
    - Dilatih on-the-fly dari histori pemakaian pelanggan (≤ 12 bulan)
    - Mengembalikan `anomaly_score` [0.0 – 0.99] dan status NORMAL/TERINDIKASI_ANOMALI

    Response kompatibel dengan `AnomalyDetectionService.php` yang ada agar
    tidak ada perubahan pada frontend Vue `InputMeteran.vue`.
    """
    logger.info(
        f"[Anomaly] pelanggan={payload.pelanggan_id} | "
        f"sebelum={payload.meteran_sebelum} | sesudah={payload.meteran_sesudah} | "
        f"n_history={len(payload.history_pemakaian)}"
    )

    result = analyze_anomaly(
        history_pemakaian=payload.history_pemakaian,
        meteran_sebelum=payload.meteran_sebelum,
        meteran_sesudah=payload.meteran_sesudah,
    )

    # Format response: compatible dengan AnomalyDetectionService.php
    return {
        "success": True,
        "data": {
            "status": result["status"],
            "anomaly_score": result["anomaly_score"],
            "pemakaian_kubik": result["pemakaian_kubik"],
            "rerata_historis": result["rerata_historis"],
            "std_dev": result.get("std_dev", 0.0),
            "persentase_lonjakan": result["persentase_lonjakan"],
            "catatan": result["catatan"],
            "method": result.get("method", "isolation_forest"),
            "n_history": result.get("n_history", 0),
        },
    }


# ─────────────────────────────────────────────────────────────────
# Exception Handler
# ─────────────────────────────────────────────────────────────────
@app.exception_handler(Exception)
async def global_exception_handler(request: Request, exc: Exception):
    logger.exception(f"Unhandled exception at {request.url.path}: {exc}")
    return JSONResponse(
        status_code=500,
        content={
            "success": False,
            "message": f"Internal AI Engine Error: {str(exc)}",
        },
    )


# ─────────────────────────────────────────────────────────────────
# Entrypoint
# ─────────────────────────────────────────────────────────────────
if __name__ == "__main__":
    uvicorn.run(
        "main:app",
        host="127.0.0.1",
        port=8001,
        reload=False,        # Set True jika development (auto-reload on file change)
        log_level="info",
        access_log=False,    # Sudah di-handle oleh middleware custom di atas
    )
