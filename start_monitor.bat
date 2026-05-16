@echo off
REM Network Traffic Monitor - Backend Startup Script
REM Run this as Administrator

title Network Traffic Monitor - Packet Capture
color 0A

echo.
echo ╔════════════════════════════════════════════════════════╗
echo ║    Network Traffic Monitor - Packet Capture Service    ║
echo ║              Running as: %USERNAME%                    ║
echo ╚════════════════════════════════════════════════════════╝
echo.

REM Check if running as admin
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo [ERROR] This script must run as Administrator!
    echo [INFO] Right-click this file and select "Run as Administrator"
    pause
    exit /b 1
)

REM Navigate to backend directory
cd /d "%~dp0backend"

if not exist "monitor.py" (
    echo [ERROR] monitor.py not found!
    echo [INFO] Make sure you're in the correct directory
    pause
    exit /b 1
)

echo [+] Starting packet capture service...
echo [+] Press Ctrl+C to stop
echo.

REM Run Python monitor with virtual environment
"%~dp0.venv\Scripts\python.exe" monitor.py

echo.
echo [*] Packet capture stopped
pause
