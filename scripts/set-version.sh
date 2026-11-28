#!/usr/bin/env bash
# Set the product version in VERSION, the branding layer and the plugin headers.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

VERSION="${1:-}"
if ! [[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
  echo "usage: $0 X.Y.Z" >&2
  exit 1
fi

printf '%s\n' "$VERSION" > VERSION

sed -i -E "s/define\( 'RASTEDITOR_VERSION', '[^']*' \)/define( 'RASTEDITOR_VERSION', '$VERSION' )/" \
  rasteditor/includes/rasteditor/brand.php
sed -i -E "s/define\( 'RASTEDITOR_PRO_VERSION', '[^']*' \)/define( 'RASTEDITOR_PRO_VERSION', '$VERSION' )/" \
  rasteditor-pro/rasteditor-pro.php
sed -i -E "0,/^ \* Version: .*/s// * Version: $VERSION/" rasteditor/rasteditor.php
sed -i -E "0,/^ \* Version: .*/s// * Version: $VERSION/" rasteditor-pro/rasteditor-pro.php

echo "version set to v$VERSION"
