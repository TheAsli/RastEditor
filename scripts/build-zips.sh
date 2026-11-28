#!/usr/bin/env bash
# Build installable ZIP packages into dist/.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

VERSION="$(tr -d '[:space:]' < VERSION)"
DIST="$ROOT/dist"
mkdir -p "$DIST"

compress() {
  local source="$1" target="$2"
  rm -f "$target"
  if command -v zip >/dev/null 2>&1; then
    zip -rq "$target" "$source"
  else
    powershell.exe -NoProfile -Command \
      "Compress-Archive -Path '$(cygpath -w "$ROOT/$source")' -DestinationPath '$(cygpath -w "$target")' -Force"
  fi
  echo "built $(basename "$target")"
}

compress "rasteditor" "$DIST/rasteditor-$VERSION.zip"

if [ -d "rasteditor-pro" ]; then
  compress "rasteditor-pro" "$DIST/rasteditor-pro-$VERSION.zip"
fi

ls -lh "$DIST"
