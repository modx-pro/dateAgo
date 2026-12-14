#!/usr/bin/env bash
#
# HTTP smoke check: render the smoke resource over a real web server and
# look for the expected relative date. Requires MODX_ROOT and
# MODX_CORE_PATH pointing at an installed MODX with dateAgo installed.

set -euo pipefail

root="${MODX_ROOT:?MODX_ROOT is not set}"
core="${MODX_CORE_PATH:?MODX_CORE_PATH is not set}"
base="${BASE_URL:-http://127.0.0.1:8080}"
repo="$(cd "$(dirname "$0")/../.." && pwd)"

id="$(MODX_CORE_PATH="$core" php "$repo/_build/ci/smoke.php")"
case "$id" in
    ''|*[!0-9]*) echo "smoke.php did not return a resource id: '$id'" >&2; exit 1 ;;
esac

server_log="$root/server.log"
# Bind exactly where BASE_URL points (host:port), not a hardcoded port.
hostport="${base#http://}"
hostport="${hostport#https://}"
hostport="${hostport%%/*}"
php -d request_order=GPC -d opcache.revalidate_freq=0 \
    -S "$hostport" -t "$root" > "$server_log" 2>&1 &
server_pid=$!
trap 'kill "$server_pid" 2>/dev/null || true' EXIT

for _ in $(seq 1 30); do
    if curl -fsS -o /dev/null "$base/" 2>/dev/null; then break; fi
    sleep 1
done

page="$(curl -fsS "$base/index.php?id=$id")"
if ! printf '%s' "$page" | grep -q '5 minutes ago'; then
    echo "Smoke page did not contain '5 minutes ago':" >&2
    printf '%s\n' "$page" >&2
    echo '--- server.log ---' >&2
    tail -50 "$server_log" >&2 || true
    exit 1
fi

echo "Smoke OK: resource $id renders '5 minutes ago'"
