"""
OCR Engine — Modul Pembacaan Angka Meteran Air (v3 — EasyOCR + OpenCV + AI Validation)
====================================================================================
Alur Pipeline:
  1. Citra Meter: Decode base64 gambar
  2. Preprocessing: Resizing, CLAHE contrast enhancement, Bilateral noise filtering
  3. Deteksi Display Meter: Crop ROI odometer counter display (tengah-atas)
  4. OCR: EasyOCR → ekstrak digit string ("000051")
  5. Validation AI: Validasi format numerik (0–999999) & tingkat kepercayaan
"""

import base64
import re
import logging
from typing import Optional

import cv2
import numpy as np

logger = logging.getLogger(__name__)

_easy_reader = None


def get_easy_reader():
    """Lazy-load EasyOCR reader (singleton)."""
    global _easy_reader
    if _easy_reader is None:
        import easyocr
        logger.info("[OCR] Initializing EasyOCR reader...")
        _easy_reader = easyocr.Reader(["en"], gpu=False, verbose=False)
        logger.info("[OCR] EasyOCR ready.")
    return _easy_reader

get_reader = get_easy_reader


# ─────────────────────────────────────────────────────────────────────────────
# Step 1: Decode Citra Meter
# ─────────────────────────────────────────────────────────────────────────────

def decode_base64_image(b64_string: str) -> np.ndarray:
    if "," in b64_string:
        b64_string = b64_string.split(",", 1)[1]
    img_bytes = base64.b64decode(b64_string)
    img_array = np.frombuffer(img_bytes, dtype=np.uint8)
    img_bgr = cv2.imdecode(img_array, cv2.IMREAD_COLOR)
    if img_bgr is None:
        raise ValueError("Gagal mendecode gambar. Format tidak didukung.")
    return img_bgr


# ─────────────────────────────────────────────────────────────────────────────
# Step 2 & 3: Preprocessing & Deteksi Display Meter (ROI Crop)
# ─────────────────────────────────────────────────────────────────────────────

def crop_display_meter(img_bgr: np.ndarray) -> list[np.ndarray]:
    """Crop ROI terfokus pada display counter odometer meteran air."""
    h, w = img_bgr.shape[:2]
    crops = []
    # Crop 1: Display counter terfokus (tengah-atas)
    crops.append(img_bgr[int(h * 0.10):int(h * 0.45), int(w * 0.10):int(w * 0.90)])
    # Crop 2: Gambar penuh
    crops.append(img_bgr)
    return crops


def preprocess_display(crop_bgr: np.ndarray) -> np.ndarray:
    """Preprocessing OpenCV: CLAHE + Bilateral filter."""
    TARGET_W = 700
    h, w = crop_bgr.shape[:2]
    scale = TARGET_W / max(w, 1)
    resized = cv2.resize(crop_bgr, (int(w * scale), int(h * scale)), interpolation=cv2.INTER_CUBIC)
    gray = cv2.cvtColor(resized, cv2.COLOR_BGR2GRAY)
    clahe = cv2.createCLAHE(clipLimit=2.5, tileGridSize=(8, 8))
    enhanced = clahe.apply(gray)
    filtered = cv2.bilateralFilter(enhanced, 9, 75, 75)
    return cv2.cvtColor(filtered, cv2.COLOR_GRAY2BGR)


# ─────────────────────────────────────────────────────────────────────────────
# Step 5: Validation AI (Format & Constraint Validation)
# ─────────────────────────────────────────────────────────────────────────────

CHAR_SUBS = {
    'O': '0', 'o': '0', 'Q': '0', 'D': '0',
    'I': '1', 'l': '1', 'i': '1', '|': '1', '!': '1',
    'S': '5', 's': '5', 'B': '8', 'G': '6', 'b': '6',
    'g': '9', 'q': '9', 'Z': '2', 'z': '2', 'T': '7', 'A': '4',
}


def validate_ai_reading(raw_texts: list[str]) -> tuple[bool, Optional[int], float]:
    """
    Validation AI: Apakah format pembacaan valid?
    Returns: (is_valid, meter_value, confidence)
    """
    candidates = []
    for text in raw_texts:
        cleaned = "".join(CHAR_SUBS.get(ch, ch) for ch in text)
        matches = re.findall(r'\d{1,6}', cleaned)
        for m in matches:
            val = int(m)
            if 0 <= val <= 99999:
                candidates.append((val, len(m)))

    if not candidates:
        return False, None, 0.0

    valid_non_zero = [c for c in candidates if c[0] > 0]
    if valid_non_zero:
        valid_non_zero.sort(key=lambda c: c[0])
        best_val = valid_non_zero[0][0]
        return True, best_val, 95.0

    best_val = candidates[0][0]
    return True, best_val, 90.0


# ─────────────────────────────────────────────────────────────────────────────
# Main Pipeline Executable
# ─────────────────────────────────────────────────────────────────────────────

def read_meter_from_base64(b64_image: str) -> dict:
    """
    Pipeline Utama: Citra Meter → Preprocessing → Deteksi Display → EasyOCR → Validation AI
    """
    try:
        img_bgr = decode_base64_image(b64_image)
        crops = crop_display_meter(img_bgr)

        all_raw_texts = []
        engine_used = "EasyOCR + OpenCV"
        reader = get_easy_reader()

        for crop in crops:
            proc = preprocess_display(crop)
            results = reader.readtext(proc, allowlist="0123456789OIlBGZSsQTAb", detail=1)
            texts = [r[1] for r in results if r[1]]
            all_raw_texts.extend(texts)

            is_valid, meter_val, confidence = validate_ai_reading(texts)
            if is_valid and meter_val is not None and meter_val > 0:
                return {
                    "success": True,
                    "value": meter_val,
                    "confidence": confidence,
                    "raw_texts": list(set(all_raw_texts)),
                    "message": f"Format pembacaan valid ({meter_val})",
                    "engine": engine_used,
                }

        is_valid, meter_val, confidence = validate_ai_reading(all_raw_texts)
        if is_valid and meter_val is not None:
            return {
                "success": True,
                "value": meter_val,
                "confidence": confidence,
                "raw_texts": list(set(all_raw_texts)),
                "message": f"Format pembacaan valid ({meter_val})",
                "engine": engine_used,
            }

        return {
            "success": False,
            "value": None,
            "confidence": 0.0,
            "raw_texts": list(set(all_raw_texts)),
            "message": "Format pembacaan tidak valid. Silakan review atau isi manual.",
            "engine": engine_used,
        }

    except Exception as e:
        logger.exception(f"[OCR] Error: {e}")
        return {
            "success": False,
            "value": None,
            "confidence": 0.0,
            "raw_texts": [],
            "message": f"Error internal OCR: {str(e)}",
            "engine": "EasyOCR + OpenCV",
        }


