@echo off
chcp 65001 > nul
title PAMSIMAS AI Engine

echo ============================================================
echo   PAMSIMAS AI Engine — Python FastAPI Microservice
echo   Isolation Forest + OpenCV + EasyOCR
echo ============================================================
echo.

:: Pindah ke folder ai_engine
cd /d "%~dp0"

:: Cek apakah Python tersedia
python --version > nul 2>&1
if errorlevel 1 (
    echo [ERROR] Python tidak ditemukan! Pastikan Python 3.9+ sudah terinstall.
    echo Unduh di: https://www.python.org/downloads/
    pause
    exit /b 1
)

echo [INFO] Python ditemukan.
python --version

:: Cek apakah virtual environment ada
if not exist "venv\Scripts\activate.bat" (
    echo.
    echo [SETUP] Membuat virtual environment Python...
    python -m venv venv
    if errorlevel 1 (
        echo [ERROR] Gagal membuat virtual environment!
        pause
        exit /b 1
    )
    echo [OK] Virtual environment dibuat.
)

:: Aktifkan venv
echo [INFO] Mengaktifkan virtual environment...
call venv\Scripts\activate.bat

:: Install dependensi jika belum
echo.
echo [INFO] Memeriksa dan menginstall dependensi...
pip install -r requirements.txt --quiet --no-warn-script-location
if errorlevel 1 (
    echo [ERROR] Gagal menginstall dependensi!
    pause
    exit /b 1
)

echo [OK] Semua dependensi terinstall.
echo.
echo [INFO] Menjalankan AI Engine di http://127.0.0.1:8001
echo [INFO] Dokumentasi API: http://127.0.0.1:8001/docs
echo [INFO] Tekan Ctrl+C untuk menghentikan server.
echo.

:: Jalankan FastAPI
python -m uvicorn main:app --host 127.0.0.1 --port 8001 --log-level info

echo.
echo [INFO] AI Engine dihentikan.
pause
