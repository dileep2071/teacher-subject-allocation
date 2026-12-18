@echo off
cd /d "%~dp0\.."
where php >nul 2>nul
if errorlevel 1 (
  echo PHP was not found. Add XAMPP's php folder to PATH or use Apache instead.
  pause
  exit /b 1
)
echo AllocEdu: http://localhost:8000/
echo Press Ctrl+C to stop the local server. MySQL must already be running.
php -S localhost:8000 -t public
pause
