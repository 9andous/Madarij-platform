#!/usr/bin/env bash
# Post-deploy check (security plan 4.10): health, HTTPS headers, debug off.
set -euo pipefail
URL="$(grep '^APP_URL=' /srv/madarij/shared/.env | cut -d= -f2)"
fail() { echo "CHECK FAILED: $1"; exit 1; }
curl -fsS "$URL/up" > /dev/null || fail "health endpoint"
HEADERS="$(curl -fsSI "$URL/")"
echo "$HEADERS" | grep -qi '^strict-transport-security:' || fail "HSTS header"
echo "$HEADERS" | grep -qi '^content-security-policy:' || fail "CSP header"
echo "$HEADERS" | grep -qi '^x-frame-options: DENY' || fail "X-Frame-Options"
grep -q '^APP_DEBUG=false' /srv/madarij/shared/.env || fail "APP_DEBUG must be false"
echo "Post-deploy check passed."
