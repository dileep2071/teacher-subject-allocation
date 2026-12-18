#!/usr/bin/env sh
# macOS/Linux helper: run from any directory.
cd "$(dirname "$0")/.." || exit 1
if ! command -v php >/dev/null 2>&1; then
  echo "PHP was not found. Install XAMPP or PHP 8.1+ and try again. See INSTALLATION.md."
  exit 1
fi
php scripts/check_requirements.php
