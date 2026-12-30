#!/bin/sh
set -eu
cd "$(dirname "$0")"
if ! command -v php >/dev/null; then
  echo 'Install PHP first. On a Mac with Homebrew, run: brew install php' >&2
  exit 1
fi
php -r 'if (PHP_VERSION_ID < 80100 || !extension_loaded("pdo_sqlite") || !function_exists("imagewebp") || !function_exists("imagecreatefromwebp")) {fwrite(STDERR, "By Eye requires PHP 8.1+, PDO SQLite, and GD with WebP support.\n"); exit(1);}'
exec php -d upload_max_filesize=6M -d post_max_size=14M -d memory_limit=256M -S "${HOST:-127.0.0.1}:${PORT:-8000}" -t public
