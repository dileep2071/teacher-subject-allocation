@echo off
cd /d "%~dp0\.."
where php >nul 2>nul
if errorlevel 1 (
  echo PHP was not found. Add XAMPP's php folder to PATH or run this file with XAMPP's PHP executable.
  pause
  exit /b 1
)
php scripts/check_requirements.php
pause
