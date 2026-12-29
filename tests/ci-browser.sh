#!/usr/bin/env bash
# Fixtures live in a separate work directory. Never overwrite the real catalogue or production ZIP.
set -euo pipefail
temp=$(mktemp -d)
pid=''
cleanup() {
    if [[ -n "$pid" ]]; then kill "$pid" 2>/dev/null || true; fi
    rm -rf -- "$temp"
}
trap cleanup EXIT
cp -R axxis-travel build.php content deploy "$temp/"
cp tests/fixtures/demo-packages.json "$temp/content/packages.json"
(
    cd "$temp"
    WHATSAPP_CLOUD_DELIVERY=true SHOW_SAMPLES=1 PUBLIC_EMAIL='' PUBLIC_WHATSAPP='' PUBLIC_TURNSTILE_SITE_KEY='' PRODUCTION_URL='' php build.php
    python3 "$OLDPWD/tests/static-links.py"
    python3 "$OLDPWD/tests/seo.py"
)
mkdir -p output/playwright
port=${TEST_PORT:-18910}
export AXXIS_TEST_URL="http://127.0.0.1:$port"
python3 -m http.server "$port" --bind 127.0.0.1 --directory "$temp/dist" > "$temp/http.log" 2>&1 &
pid=$!
curl --silent --show-error --fail --retry 10 --retry-connrefused --retry-delay 1 "$AXXIS_TEST_URL/" --output /dev/null
kill -0 "$pid"
node tests/static-browser.cjs
node tests/static-services.cjs
node tests/static-delivery.cjs
node tests/static-flights.cjs
