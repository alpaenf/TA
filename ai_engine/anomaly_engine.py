"""
Anomaly Detection Engine — Isolation Forest untuk Validasi Pemakaian Meter Air
================================================================================
Cara kerja:
  - Menerima histori pemakaian (m³/bulan) per pelanggan dan nilai baru
  - Melatih model IsolationForest dari sklearn menggunakan data historis
  - Model dilatih on-the-fly (tidak disimpan ke disk) karena data per pelanggan
    relatif kecil (≤ 12 bulan) dan latih ulang setiap request sangat cepat
  - Jika data historis < 2 baris (pelanggan baru), gunakan rules heuristik

Catatan akademis (relevan untuk BAB III TA):
  - IsolationForest (Liu, Ting & Zhou, 2008) bekerja dengan membangun ensemble
    pohon acak yang memisahkan (isolate) titik data
  - Titik anomali cenderung diisolasi dengan path lebih pendek → anomaly_score tinggi
  - Parameter `contamination`: estimasi proporsi anomali dalam data (0.05 = 5%)
  - Parameter `n_estimators`: jumlah pohon dalam ensemble (100 = default sklearn)
"""

import logging
import math
from typing import Optional

import numpy as np
from sklearn.ensemble import IsolationForest

logger = logging.getLogger(__name__)

# ─────────────────────────────────────────────────────────────────
# Konstanta
# ─────────────────────────────────────────────────────────────────
MIN_HISTORY_FOR_MODEL = 2       # Minimal data historis agar model IF bisa dilatih
DEFAULT_MAX_USAGE_M3 = 60.0     # Batas wajar default untuk pelanggan baru (cold start)
ISOLATION_FOREST_TREES = 100    # n_estimators IsolationForest
CONTAMINATION_RATE = 0.05       # Estimasi 5% data historis adalah anomali


def train_isolation_forest(history_usages: list[float]) -> IsolationForest:
    """
    Latih model IsolationForest dari data historis pemakaian.

    Args:
        history_usages: List pemakaian m³ per bulan (sudah difilter >= 0)

    Returns:
        Model IsolationForest yang sudah di-fit
    """
    X = np.array(history_usages).reshape(-1, 1)
    model = IsolationForest(
        n_estimators=ISOLATION_FOREST_TREES,
        contamination=CONTAMINATION_RATE,
        random_state=42,
        max_samples="auto",
    )
    model.fit(X)
    return model


def compute_isolation_forest_score(model: IsolationForest, pemakaian: float) -> float:
    """
    Hitung anomaly score menggunakan decision_function IsolationForest.

    IsolationForest.decision_function() mengembalikan nilai [-1, 1]:
      - Nilai negatif = semakin anomali
      - Nilai positif = normal

    Konversi ke range [0.0, 1.0] di mana 1.0 = sangat anomali:
      score = max(0, -decision_score) → normalisasi ke [0, 1]

    Catatan: score raw bisa > 1, di-clip ke [0.0, 0.99]
    """
    X_pred = np.array([[pemakaian]])
    raw_score = model.decision_function(X_pred)[0]

    # Konversi: invert dan normalisasi
    # decision_function biasanya dalam range [-0.5, 0.5]
    # Makin negatif = makin anomali
    # Shift ke 0–1: anomaly_score = (0.5 - raw_score) / 1.0
    anomaly_score = (0.5 - raw_score)
    anomaly_score = max(0.0, min(anomaly_score, 0.99))
    return round(anomaly_score, 2)


def compute_stats(history_usages: list[float]) -> tuple[float, float]:
    """Hitung rerata dan standar deviasi dari data historis."""
    n = len(history_usages)
    if n == 0:
        return 0.0, 0.0
    mean = sum(history_usages) / n
    variance = sum((x - mean) ** 2 for x in history_usages) / max(1, n - 1)
    std_dev = math.sqrt(variance)
    return round(mean, 2), round(std_dev, 2)


def build_explanation(
    status: str,
    pemakaian: float,
    mean: float,
    std_dev: float,
    persen_lonjakan: float,
    anomaly_score: float,
    method: str,
) -> str:
    """
    Buat kalimat penjelasan yang mudah dipahami petugas lapangan.
    Ini adalah "rule-based explanation generator" yang tidak membutuhkan LLM API.
    """
    if pemakaian == 0:
        return (
            "CATATAN: Pemakaian air bulan ini adalah 0 m³. "
            "Periksa apakah meteran tidak bergerak karena tidak ada penggunaan "
            "atau terdapat potensi kerusakan meteran."
        )

    if status == "TERINDIKASI_ANOMALI":
        if persen_lonjakan > 0:
            return (
                f"TERINDIKASI ANOMALI: Pemakaian {pemakaian:.1f} m³ melonjak "
                f"{persen_lonjakan:.0f}% di atas rata-rata historis ({mean:.1f} m³). "
                f"Skor anomali: {anomaly_score}. "
                "Mohon verifikasi ulang pembacaan meteran atau periksa kemungkinan kebocoran."
            )
        else:
            return (
                f"TERINDIKASI ANOMALI: Pemakaian {pemakaian:.1f} m³ turun drastis "
                f"{abs(persen_lonjakan):.0f}% dari rata-rata historis ({mean:.1f} m³). "
                f"Skor anomali: {anomaly_score}. "
                "Periksa apakah meteran berfungsi normal atau terjadi kesalahan pembacaan."
            )
    else:
        return (
            f"PEMAKAIAN NORMAL: Pemakaian {pemakaian:.1f} m³ sesuai dengan pola historis "
            f"pelanggan (rata-rata: {mean:.1f} m³, std: {std_dev:.1f} m³). "
            f"Skor anomali: {anomaly_score}. Data dapat disimpan."
        )


def analyze_anomaly(
    history_pemakaian: list[float],
    meteran_sebelum: float,
    meteran_sesudah: float,
) -> dict:
    """
    Pipeline lengkap deteksi anomali Isolation Forest.

    Args:
        history_pemakaian: List pemakaian m³ per bulan (12 bulan terakhir, urutan bebas)
        meteran_sebelum: Angka meteran bulan lalu
        meteran_sesudah: Angka meteran baru yang diinput

    Returns:
        {
            "status": "NORMAL" | "TERINDIKASI_ANOMALI",
            "anomaly_score": float (0.0 - 0.99),
            "pemakaian_kubik": float,
            "rerata_historis": float,
            "std_dev": float,
            "persentase_lonjakan": float,
            "catatan": str,
            "method": str,   # "isolation_forest" | "heuristic_coldstart" | "error"
            "n_history": int,
        }
    """
    pemakaian = max(0.0, meteran_sesudah - meteran_sebelum)

    # ── VALIDASI DASAR ──────────────────────────────────────────────────────
    if meteran_sesudah < meteran_sebelum:
        return {
            "status": "TERINDIKASI_ANOMALI",
            "anomaly_score": 1.00,
            "pemakaian_kubik": round(pemakaian, 2),
            "rerata_historis": 0.0,
            "std_dev": 0.0,
            "persentase_lonjakan": 0.0,
            "catatan": (
                f"ANOMALI KRITIS: Angka meteran sesudah ({meteran_sesudah}) lebih kecil "
                f"daripada meteran sebelum ({meteran_sebelum}). "
                "Harap periksa fisik meteran atau ulangi pembacaan."
            ),
            "method": "validation_error",
            "n_history": len(history_pemakaian),
        }

    # Filter data historis: hanya nilai >= 0
    valid_history = [h for h in history_pemakaian if h >= 0]

    # ── COLD START: DATA HISTORIS TIDAK CUKUP ──────────────────────────────
    if len(valid_history) < MIN_HISTORY_FOR_MODEL:
        is_anomaly = pemakaian > DEFAULT_MAX_USAGE_M3
        score = 0.75 if is_anomaly else 0.10
        status = "TERINDIKASI_ANOMALI" if is_anomaly else "NORMAL"
        catatan = (
            f"PEMAKAIAN TINGGI (DATA TERBATAS): Pemakaian {pemakaian:.1f} m³ melebihi "
            f"ambang batas wajar pelanggan baru ({DEFAULT_MAX_USAGE_M3} m³)."
            if is_anomaly
            else f"NORMAL (DATA TERBATAS): Pemakaian {pemakaian:.1f} m³ dalam batas wajar pelanggan baru."
        )
        return {
            "status": status,
            "anomaly_score": score,
            "pemakaian_kubik": round(pemakaian, 2),
            "rerata_historis": round(pemakaian, 2),
            "std_dev": 0.0,
            "persentase_lonjakan": 0.0,
            "catatan": catatan,
            "method": "heuristic_coldstart",
            "n_history": len(valid_history),
        }

    # ── ISOLATION FOREST ───────────────────────────────────────────────────
    mean, std_dev = compute_stats(valid_history)
    persen_lonjakan = round(((pemakaian - mean) / mean) * 100, 1) if mean > 0 else 0.0

    try:
        model = train_isolation_forest(valid_history)
        anomaly_score = compute_isolation_forest_score(model, pemakaian)

        # Prediksi IF: -1 = anomali, 1 = normal
        prediction = model.predict(np.array([[pemakaian]]))[0]
        is_anomaly_if = prediction == -1

        # Tambahan: rule-based safety net
        # Jika pemakaian > 3× rerata DAN > 30 m³ → anomali (override)
        is_anomaly_rule = (mean > 0 and pemakaian > 3 * mean and pemakaian > 30)

        is_anomaly = is_anomaly_if or is_anomaly_rule
        status = "TERINDIKASI_ANOMALI" if is_anomaly else "NORMAL"

        logger.info(
            f"[Anomaly] pemakaian={pemakaian} | mean={mean} | "
            f"if_pred={'ANOMALI' if is_anomaly_if else 'NORMAL'} | "
            f"score={anomaly_score} | rule={is_anomaly_rule}"
        )

        catatan = build_explanation(status, pemakaian, mean, std_dev, persen_lonjakan, anomaly_score, "isolation_forest")

        return {
            "status": status,
            "anomaly_score": anomaly_score,
            "pemakaian_kubik": round(pemakaian, 2),
            "rerata_historis": mean,
            "std_dev": std_dev,
            "persentase_lonjakan": persen_lonjakan,
            "catatan": catatan,
            "method": "isolation_forest",
            "n_history": len(valid_history),
        }

    except Exception as e:
        logger.exception(f"[Anomaly] IsolationForest error: {e}, falling back to heuristic")

        # Fallback Z-score jika IsolationForest gagal (misal data terlalu sedikit)
        z_score = abs(pemakaian - mean) / std_dev if std_dev > 0.01 else (3.0 if pemakaian > mean else 0.0)
        anomaly_score_fb = round(1 - math.exp(-abs(z_score) / 2), 2)
        is_anomaly = anomaly_score_fb >= 0.60 or z_score >= 2.5
        status = "TERINDIKASI_ANOMALI" if is_anomaly else "NORMAL"
        catatan = build_explanation(status, pemakaian, mean, std_dev, persen_lonjakan, anomaly_score_fb, "zscore_fallback")

        return {
            "status": status,
            "anomaly_score": anomaly_score_fb,
            "pemakaian_kubik": round(pemakaian, 2),
            "rerata_historis": mean,
            "std_dev": std_dev,
            "persentase_lonjakan": persen_lonjakan,
            "catatan": catatan,
            "method": "zscore_fallback",
            "n_history": len(valid_history),
        }
