#!/usr/bin/env bash
# Build and verify dist/casoware-commerce-components.zip, the file WordPress installs and the updater downloads.
# The zip appears in dist/ only if every check passes.
# Usage: bin/build-zip.sh [tree-ish] [expected-version]
set -euo pipefail
cd "$(dirname "$0")/.."

zip=dist/casoware-commerce-components.zip
mkdir -p dist
rm -f "$zip"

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

# The updater shows the requirements in readme.txt, WordPress enforces those in the plugin header.
for name in 'Requires at least' 'Requires PHP'; do
	enforced="$(git show "$ref:casoware-commerce-components.php" | sed -nE "s/^ \* $name: +(.+)$/\1/p")"
	shown="$(git show "$ref:readme.txt" | sed -nE "s/^$name: (.+)$/\1/p")"
	if [[ -z "$enforced" || "$enforced" != "$shown" ]]; then
		echo "'$name' differs: header='$enforced' readme.txt='$shown'" >&2
		exit 1
	fi
done

trap 'rm -f "$zip.tmp"' EXIT
git archive --format=zip --prefix=casoware-commerce-components/ -o "$zip.tmp" "$ref" \
	casoware-commerce-components.php assets src readme.txt LICENSE

unzip -tqq "$zip.tmp"
if unzip -Z1 "$zip.tmp" | grep -vE '^casoware-commerce-components/(casoware-commerce-components\.php|readme\.txt|LICENSE|assets/([a-z-]+\.(css|js))?|src/(.+(/|\.php))?)?$'; then
	echo 'The zip contains the files above, which do not belong in it.' >&2
	exit 1
fi
packed="$(unzip -p "$zip.tmp" casoware-commerce-components/casoware-commerce-components.php | sed -nE 's/^ \* Version: +(.+)$/\1/p')"
if [[ "$packed" != "$header" ]]; then
	echo "The packed plugin header says '$packed', expected $header" >&2
	exit 1
fi
mv "$zip.tmp" "$zip"
echo "dist/casoware-commerce-components.zip ($header)"
