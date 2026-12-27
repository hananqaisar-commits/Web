#!/usr/bin/env bash
# Only archived Git content is backed up. Credentials stay with the hosting providers.
set -euo pipefail
out=${1:?Supply an empty output directory}
mkdir -p "$out"
out=$(realpath "$out")
sha=$(git rev-parse HEAD)
git archive --format=tar.gz --output="$out/$sha.tar.gz" HEAD
(cd "$out" && sha256sum "$sha.tar.gz" > SHA256SUMS && sha256sum --check SHA256SUMS)
restore=$(mktemp -d)
trap 'rm -rf -- "$restore"' EXIT
tar -xzf "$out/$sha.tar.gz" -C "$restore"
cd "$restore"
export SHOW_SAMPLES=0 PRODUCTION_URL=https://axxistravel.com PUBLIC_TURNSTILE_SITE_KEY=''
export PUBLIC_EMAIL="${PUBLIC_EMAIL:-info@axxistravel.com}"
export GITHUB_SHA="$sha" GITHUB_RUN_ID="${GITHUB_RUN_ID:-0}" GITHUB_RUN_ATTEMPT="${GITHUB_RUN_ATTEMPT:-1}"
if [[ -z "${PUBLIC_WHATSAPP:-}" ]]; then unset PUBLIC_WHATSAPP; fi
php build.php
python3 tests/static-links.py
python3 tests/seo.py
python3 deploy/release.py package
(cd output/hostinger && sha256sum --check SHA256SUMS)
unzip -tq output/hostinger/axxis-hostinger-website.zip
node tests/static-mail.mjs
