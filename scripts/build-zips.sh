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

if [ -f "bridge/wordpress/rasteditor-bridge.php" ]; then
  BRIDGE_VERSION="$(tr -d '[:space:]' < bridge/VERSION)"
  rm -f "$DIST/rasteditor-bridge-$BRIDGE_VERSION.zip"
  if command -v zip >/dev/null 2>&1; then
    (cd bridge/wordpress && zip -q "$DIST/rasteditor-bridge-$BRIDGE_VERSION.zip" rasteditor-bridge.php)
  else
    SRC_WIN="$(cygpath -w "$ROOT/bridge/wordpress/rasteditor-bridge.php")"
    DST_WIN="$(cygpath -w "$DIST/rasteditor-bridge-$BRIDGE_VERSION.zip")"
    powershell.exe -NoProfile -Command "Compress-Archive -Path '$SRC_WIN' -DestinationPath '$DST_WIN' -Force"
  fi
  echo "built rasteditor-bridge-$BRIDGE_VERSION.zip"
fi

ls -lh "$DIST"
