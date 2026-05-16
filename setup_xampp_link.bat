@echo off
setlocal

echo.
echo ==============================================
echo   NetworkMonitor - Link into XAMPP htdocs
echo ==============================================
echo.

set "XAMPP_HTDOCS=C:\xampp\htdocs"
set "TARGET=%XAMPP_HTDOCS%\netmonitor"
set "SOURCE=%~dp0web"

if not exist "%XAMPP_HTDOCS%" (
  echo [ERROR] XAMPP htdocs not found at: %XAMPP_HTDOCS%
  echo If XAMPP is installed elsewhere, edit this script.
  pause
  exit /b 1
)

if not exist "%SOURCE%" (
  echo [ERROR] Source folder not found: %SOURCE%
  pause
  exit /b 1
)

if exist "%TARGET%" (
  echo [*] Already exists: %TARGET%
  echo     If it's the wrong folder, delete it and re-run.
  pause
  exit /b 0
)

echo [*] Creating link:
echo     %TARGET%  ^<==^>  %SOURCE%
echo.
echo NOTE: This uses a Junction. If it fails, run this .bat as Administrator.
echo.

mklink /J "%TARGET%" "%SOURCE%"

echo.
echo [+] Done. Open: http://localhost/netmonitor/
echo.
pause
