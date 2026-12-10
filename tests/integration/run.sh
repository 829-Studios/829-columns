#!/usr/bin/env bash
# Integration run in WordPress Playground.
#   1. Render fixtures with the ORIGINAL plugins (Column Shortcodes + Easy Columns).
#   2. Render the same fixtures with 829 Columns' legacy layer instead.
#   3. Create pages, run `wp e29-columns scan/convert`, render the converted pages.
# compare.php then checks that 1 and 2 match and that 3 is clean.
#
# Usage: tests/integration/run.sh [php-version]
# Env:   CS_PLUGIN=/path/to/column-shortcodes  EC_PLUGIN=/path/to/easy-columns (a PHP 8-safe build)
set -euo pipefail
cd "$(dirname "$0")"
ROOT="$(cd ../.. && pwd)"
PHP_VERSION="${1:-8.2}"
CS_PLUGIN="${CS_PLUGIN:?set CS_PLUGIN to a column-shortcodes 1.0.1 directory}"
EC_PLUGIN="${EC_PLUGIN:?set EC_PLUGIN to a PHP 8-safe easy-columns directory}"
OUT="$ROOT/tests/integration/output/php-$PHP_VERSION"
mkdir -p "$OUT"
PG="npx --yes @wp-playground/cli@latest"
MOUNTS=(--mount="$ROOT:/wordpress/wp-content/plugins/829-columns" --mount="$OUT:/output")

echo "== 1/3 original plugins (PHP $PHP_VERSION)"
$PG run-blueprint --php="$PHP_VERSION" --blueprint=blueprint-original.json "${MOUNTS[@]}" \
  --mount="$CS_PLUGIN:/wordpress/wp-content/plugins/column-shortcodes" \
  --mount="$EC_PLUGIN:/wordpress/wp-content/plugins/easy-columns"

echo "== 2/3 829 Columns legacy layer"
$PG run-blueprint --php="$PHP_VERSION" --blueprint=blueprint-829.json "${MOUNTS[@]}"

echo "== 3/3 scan + convert"
$PG run-blueprint --php="$PHP_VERSION" --blueprint=blueprint-convert.json "${MOUNTS[@]}" --verbosity=debug 2>&1 | tee "$OUT/convert.log"

php "$ROOT/tests/integration/compare.php" "$OUT"
