@echo off
chcp 936 >nul
cd /d "%~dp0"

echo ============================================
echo   CmsproVideoanalysis ASR Server Deploy
echo   (Windows)
echo ============================================
echo.

set PIP_INDEX=https://pypi.tuna.tsinghua.edu.cn/simple
set PIP_HOST=pypi.tuna.tsinghua.edu.cn

REM === 1. Check ffmpeg ===
where ffmpeg >nul 2>&1
if not errorlevel 1 goto :ffmpeg_ok

echo [INFO] ffmpeg not found, installing via winget...
where winget >nul 2>&1
if errorlevel 1 goto :ffmpeg_manual
winget install Gyan.FFmpeg --accept-package-agreements --accept-source-agreements
if errorlevel 1 goto :ffmpeg_manual
echo.
echo [INFO] ffmpeg installed successfully
echo [INFO] Please CLOSE this window and RE-RUN install.bat
echo        (PATH needs refresh to detect ffmpeg)
pause
exit /b 0

:ffmpeg_manual
echo [ERROR] ffmpeg auto-install failed, please install manually
echo         1. Download from https://www.gyan.dev/ffmpeg/builds/
echo         2. Extract and add bin folder to PATH
pause
exit /b 1

:ffmpeg_ok
echo [INFO] ffmpeg detected

REM === 2. Create venv (prefer py launcher to select Python 3.12) ===
if exist venv\Scripts\python.exe goto :venv_exists

echo [INFO] Creating venv ...
where py >nul 2>&1
if errorlevel 1 goto :try_python

echo [INFO] Using py launcher ...
py -3.12 -m venv venv 2>nul
if not errorlevel 1 goto :venv_created
echo [INFO] py -3.12 not available, trying py -3 ...
py -3 -m venv venv 2>nul
if not errorlevel 1 goto :venv_created
echo [INFO] py -3 failed, falling back to python ...
python -m venv venv
goto :venv_created

:try_python
python -m venv venv

:venv_created
if not exist venv\Scripts\python.exe (
    echo [ERROR] venv creation failed
    echo        Please ensure Python 3.10+ is installed
    echo        winget install Python.Python.3.12
    pause
    exit /b 1
)

:venv_exists
REM === 3. Activate venv ===
call venv\Scripts\activate.bat
echo [INFO] venv Python:
python --version

REM === 4. Check venv Python >= 3.10 ===
python -c "import sys; exit(0 if sys.version_info >= (3, 10) else 1)" 2>nul
if not errorlevel 1 goto :pip_upgrade

echo [ERROR] venv Python is too old, need 3.10+
echo        Please install Python 3.10+ via:
echo        winget install Python.Python.3.12
echo        Then DELETE venv folder and re-run this script
pause
exit /b 1

:pip_upgrade
REM === 5. Upgrade pip ===
echo [INFO] Upgrading pip (tsinghua mirror)...
python -m pip install --upgrade pip -i %PIP_INDEX% --trusted-host %PIP_HOST%
if errorlevel 1 (
    echo [ERROR] pip upgrade failed
    pause
    exit /b 1
)

REM === 6. Install dependencies ===
echo [INFO] Installing dependencies (tsinghua mirror)...
pip install -r requirements.txt -i %PIP_INDEX% --trusted-host %PIP_HOST%
if errorlevel 1 (
    echo [ERROR] dependencies install failed
    pause
    exit /b 1
)

REM === 7. Generate .env ===
if not exist .env (
    echo [INFO] Creating .env from .env.example ...
    copy .env.example .env >nul
) else (
    echo [INFO] .env already exists, skip
)

REM === 8. Check model directory ===
set MODEL_ROOT=D:/ai_models
for /f "tokens=2 delims==" %%a in ('findstr /b "MODEL_ROOT=" .env 2^>nul') do set MODEL_ROOT=%%a

set MODEL_FOUND=0
if exist "%MODEL_ROOT%\tiny" set MODEL_FOUND=1
if exist "%MODEL_ROOT%\base" set MODEL_FOUND=1
if exist "%MODEL_ROOT%\small" set MODEL_FOUND=1
if exist "%MODEL_ROOT%\medium" set MODEL_FOUND=1
if exist "%MODEL_ROOT%\large-v3" set MODEL_FOUND=1

if "%MODEL_FOUND%"=="0" (
    echo.
    echo [WARN] No faster-whisper model found in %MODEL_ROOT%
    echo        Please download medium model to %MODEL_ROOT%\medium
    echo        https://huggingface.co/Systran/faster-whisper-medium
    echo        mirror: https://hf-mirror.com/Systran/faster-whisper-medium
)

echo.
echo ============================================
echo   Deploy finished!
echo ============================================
echo Start: double-click start.bat
echo URL:   http://127.0.0.1:8000
echo Config: fill the URL in ASR config page
echo.
pause
