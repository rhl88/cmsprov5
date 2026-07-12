@echo off
chcp 936 >nul
cd /d "%~dp0"

echo ============================================
echo   Download faster-whisper medium model
echo ============================================
echo.

if not exist venv\Scripts\python.exe (
    echo [ERROR] venv not found, please run install.bat first
    pause
    exit /b 1
)

call venv\Scripts\activate.bat

REM Read MODEL_ROOT from .env
set MODEL_ROOT=D:/ai_models
for /f "tokens=2 delims==" %%a in ('findstr /b "MODEL_ROOT=" .env 2^>nul') do set MODEL_ROOT=%%a

set MODEL_DIR=%MODEL_ROOT%/medium

if exist "%MODEL_DIR%\model.bin" (
    echo [INFO] Model already exists at %MODEL_DIR%
    pause
    exit /b 0
)

echo [INFO] Model will be downloaded to: %MODEL_DIR%
echo [INFO] Using hf-mirror.com (China mirror)
echo [INFO] File size ~1.5GB, please be patient
echo.

if not exist "%MODEL_ROOT%" mkdir "%MODEL_ROOT%"

set HF_ENDPOINT=https://hf-mirror.com
hf download Systran/faster-whisper-medium --local-dir "%MODEL_DIR%"

if errorlevel 1 (
    echo.
    echo [ERROR] Download failed
    echo         Try manually: https://hf-mirror.com/Systran/faster-whisper-medium
    echo         Or use proxy: set HTTPS_PROXY=your_proxy
    pause
    exit /b 1
)

echo.
echo ============================================
echo   Model downloaded successfully!
echo ============================================
echo Location: %MODEL_DIR%
echo Next: run start.bat to start the service
echo.
pause
