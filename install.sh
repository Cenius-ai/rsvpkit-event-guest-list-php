#!/usr/bin/env bash
# Rsvpkit setup: dependency checks → schema migration → demo seed. Never starts
# the web server (run that separately, see README/INSTALL).
set -eu
cd "$(dirname "$0")"

PHP_BIN="${PHP_BIN:-php}"

if ! command -v "$PHP_BIN" >/dev/null 2>&1; then
    echo "error: PHP is not on PATH. Install PHP 8.0+ with pdo_sqlite (see INSTALL.md)." >&2
    exit 1
fi

if ! "$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.0.0", ">=") ? 0 : 1);'; then
    echo "error: PHP 8.0+ is required, found $("$PHP_BIN" -r 'echo PHP_VERSION;')." >&2
    exit 1
fi

if ! "$PHP_BIN" -r 'exit(extension_loaded("pdo_sqlite") ? 0 : 1);'; then
    echo "error: the pdo_sqlite PHP extension is required (see INSTALL.md)." >&2
    exit 1
fi

mkdir -p storage
if [ ! -w storage ]; then
    echo "error: the storage/ directory must be writable by this user." >&2
    exit 1
fi

if [ ! -f .env ]; then
    cp .env.example .env
fi

echo "Rsvpkit: creating schema and seeding demo data..."
"$PHP_BIN" src/seed.php

echo ""
echo "Setup complete. Nothing else to install — Rsvpkit has no package dependencies."
echo "Start the app:  php -S 0.0.0.0:8000 -t public"
echo "Run the tests:  php tests/run.php"
echo "Demo login:     shown on the login page (Demo account card)"
