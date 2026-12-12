#!/usr/bin/env bash
# Build GitHub release notes from readme.txt (short description + changelog).
# Usage: .github/release-notes.sh <readme.txt> <version>
set -euo pipefail
readme="$1"; ver="$2"
header() { sed -n "s/^$1: *//p" "$readme" | head -1 | tr -d '\r'; }
short="$(awk 'NR>1 && !h && /^$/ {h=1; next} h && NF {print; exit}' "$readme")"
changes="$(awk -v v="$ver" '
	/^== Changelog ==/ {c=1; next}
	c && /^== /        {exit}
	c && $0 == "= " v " =" {p=1; next}
	p && /^= /         {exit}
	p && NF            {print}' "$readme")"
if [[ -z "$changes" ]]; then
	echo "No changelog entry for $ver in $readme" >&2
	exit 1
fi
cat <<NOTES
$short

**100% free, forever.** No Pro version, no add-ons, no upsells, no tracking.

### Install

1. Download **juicelinks.zip** from the assets below.
2. In WordPress go to **Plugins → Add New → Upload Plugin**, choose the zip and click **Install Now**.
3. Activate **JuiceLinks** and open **Settings → JuiceLinks**.

Requires WordPress $(header 'Requires at least')+ and PHP $(header 'Requires PHP')+. Tested up to WordPress $(header 'Tested up to').

### Changelog

$changes
NOTES
