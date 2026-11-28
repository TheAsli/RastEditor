#!/usr/bin/env bash
# Lint every first-party PHP file with `php -l`.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

command -v php >/dev/null 2>&1 || {
  echo "php not found in PATH" >&2
  exit 1
}

status=0
while IFS= read -r -d '' file; do
  if ! out="$(php -l "$file" 2>&1)"; then
    echo "$out"
    status=1
  fi
done < <(find rasteditor bridge -type f -name '*.php' \
  -not -path '*/vendor/*' -not -path '*/vendor_prefixed/*' -print0)

if [ "$status" -eq 0 ]; then
  echo "PHP lint passed."
fi
exit "$status"
