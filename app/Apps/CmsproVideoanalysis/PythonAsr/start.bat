@echo off
chcp 936 >nul
cd /d "%~dp0"

echo ============================================
echo   CmsproVideoanalysis ASR Server Start
echo ============================================
echo.

if not exist venv (
    echo [ERROR] venv not found, please run install.bat first
    pause
    exit /b 1
)

call venv\Scripts\activate.bat

echo [INFO] Starting ASR server ...
echo [INFO] Press Ctrl+C to stop
echo.

python -m uvicorn asr_server:app --host 127.0.0.1 --port 8000 --workers 1

pause
