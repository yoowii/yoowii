#!/usr/bin/env bash
set -Eeuo pipefail
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
chrome="${CHROME_BIN:-google-chrome}"
output="$("$chrome" --headless=new --no-sandbox --disable-gpu --disable-dev-shm-usage --allow-file-access-from-files --dump-dom "file://$root/tests/Yoowii/HappyCms/fixtures/publication-buttons.html" 2>/dev/null)"
if [[ "$output" != *'<pre id="result">PASS</pre>'* ]]; then
    echo "ERROR: publication button behavior did not pass" >&2
    echo "$output" >&2
    exit 1
fi
echo 'PASS: publication buttons submit POST with the expected token and locales'
