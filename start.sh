#!/usr/bin/env bash
# Start Rsvpkit on 0.0.0.0, honouring $PORT (default 8000).
set -eu
cd "$(dirname "$0")"
PORT="${PORT:-8000}"
echo "Rsvpkit listening on 0.0.0.0:${PORT} (public/ document root)"
exec php -S "0.0.0.0:${PORT}" -t public
