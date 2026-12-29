#!/usr/bin/env bash
# Each build starts from a clean dist and packages it before the next render.
set -euo pipefail
for site in axxistravel.co.uk axxistravel.com; do
    export PRODUCTION_URL="https://$site"
    if [[ "$site" == axxistravel.com ]]; then
        export GOOGLE_SITE_VERIFICATION="${GOOGLE_SITE_VERIFICATION_COM:-}"
    fi
    php build.php
    python3 tests/static-links.py
    python3 tests/seo.py
    python3 deploy/release.py package
done
