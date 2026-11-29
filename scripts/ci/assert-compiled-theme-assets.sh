#!/usr/bin/env bash
set -Eeuo pipefail

root="${1:-/srv/sylius/public/themes/yoowii-theme}"
if [[ ! -d "$root" ]]; then
  echo "ERROR: compiled theme directory is missing: $root" >&2
  exit 1
fi

if [[ ! -s "$root/entrypoints.json" || ! -s "$root/manifest.json" ]]; then
  echo "ERROR: compiled theme entrypoints.json or manifest.json missing/empty in $root" >&2
  exit 1
fi

# Encore production versioning emits app.<hash>.css. A version-controlled
# app.css alone is not evidence that the current Tailwind theme was compiled.
shopt -s nullglob
styles=("$root"/app.*.css)
if (( ${#styles[@]} == 0 )); then
  echo "ERROR: compiled versioned Yoowii theme CSS missing in $root" >&2
  exit 1
fi

for stylesheet in "${styles[@]}"; do
  [[ -s "$stylesheet" ]] || { echo "ERROR: empty stylesheet $stylesheet" >&2; exit 1; }
done

echo "PASS: compiled theme manifest, entrypoints and versioned CSS present in $root"
