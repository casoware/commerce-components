#!/usr/bin/env bash
# Build dist/casoware-commerce-components.zip, the file WordPress installs and the updater downloads.
# Usage: bin/build-zip.sh [tree-ish] [expected-version]
set -euo pipefail
cd "$(dirname "$0")/.."

ref="${1:-HEAD}"
expected="${2:-}"

header="$(git show "$ref:casoware-commerce-components.php" | sed -nE 's/^ \* Version: +(.+)$/\1/p')"
constant="$(git show "$ref:casoware-commerce-components.php" | sed -nE "s/^[[:space:]]*define\( 'CWCOMP_VERSION', '([^']+)' \);.*/\1/p")"
stable="$(git show "$ref:readme.txt" | sed -nE 's/^Stable tag: (.+)$/\1/p')"

[[ "$header" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "Plugin header version is not x.y.z: '$header'" >&2; exit 1; }
for found in "$constant" "$stable" "${expected:-$header}"; do
	if [[ "$found" != "$header" ]]; then
		echo "Versions differ: header=$header constant=$constant stable-tag=$stable expected=${expected:-any}" >&2
		exit 1
	fi
done

mkdir -p dist
git archive --format=zip --prefix=casoware-commerce-components/ -o dist/casoware-commerce-components.zip "$ref" \
	casoware-commerce-components.php src readme.txt LICENSE
echo "dist/casoware-commerce-components.zip ($header)"
