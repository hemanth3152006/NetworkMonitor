@echo off
setlocal

echo.
echo ==============================================
echo   NetworkMonitor - Database Setup (MySQL)
echo ==============================================
echo.

cd /d "%~dp0"

if not exist ".venv\Scripts\python.exe" (
  echo [ERROR] Python venv not found.
  echo Run setup_windows.bat first.
  pause
  exit /b 1
)

echo [*] This will connect to MySQL and import schema.sql
echo [*] Make sure MySQL is RUNNING in XAMPP.
echo.

.venv\Scripts\python.exe init_db.py

echo.
pause
