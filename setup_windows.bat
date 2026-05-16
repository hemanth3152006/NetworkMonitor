@echo off
setlocal

echo.
echo ==============================================
echo   NetworkMonitor - Windows Setup (Python)
echo ==============================================
echo.

cd /d "%~dp0"

if not exist "requirements.txt" (
  echo [ERROR] requirements.txt not found in %CD%
  pause
  exit /b 1
)

REM Create venv if missing
if not exist ".venv\Scripts\python.exe" (
  echo [*] Creating virtual environment in .venv ...
  py -m venv .venv
  if errorlevel 1 (
    echo [ERROR] Failed to create venv. Is Python installed and on PATH?
    pause
    exit /b 1
  )
)

echo [*] Upgrading pip...
.venv\Scripts\python.exe -m pip install --upgrade pip

echo [*] Installing Python requirements...
.venv\Scripts\python.exe -m pip install -r requirements.txt
if errorlevel 1 (
  echo [ERROR] pip install failed.
  pause
  exit /b 1
)

echo.
echo [+] Python dependencies installed.
echo.
echo Next steps:
echo 1) Install Npcap (Windows packet capture) if you haven't
echo    https://nmap.org/npcap/
echo 2) Start XAMPP: Apache + MySQL
echo 3) Run setup_db_windows.bat to import schema
echo 4) Open http://localhost/netmonitor/
echo.
pause
