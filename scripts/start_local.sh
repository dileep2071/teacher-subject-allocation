#!/usr/bin/env sh
# Start AllocEdu on the local machine only. MySQL must already be running.
cd "$(dirname "$0")/.." || exit 1
if ! command -v php >/dev/null 2>&1; then
  echo "PHP was not found. Install PHP 8.1+ or add XAMPP's PHP folder to PATH."
  exit 1
fi
echo "AllocEdu: http://localhost:8000/"
echo "Press Ctrl+C to stop the local server."
php -S localhost:8000 -t public
