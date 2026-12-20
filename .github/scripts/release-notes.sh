#!/usr/bin/env bash
#
# Prints the CHANGELOG.md section for one version, without its heading.
# Exits non-zero when the section is missing or empty.
#
#   .github/scripts/release-notes.sh 0.2.0 > notes.md

set -euo pipefail

version="${1:?usage: release-notes.sh X.Y.Z [CHANGELOG.md]}"
changelog="${2:-CHANGELOG.md}"

# The section runs from "## [X.Y.Z]" to the next "## [" heading or the
# first link reference ("[...]: "). Blank lines at either end are dropped.
notes="$(awk -v ver="$version" '
    index($0, "## [" ver "]") == 1 { found = 1; next }
    !found { next }
    /^## \[/ || /^\[[^]]+\]: / { exit }
    /^[[:space:]]*$/ { if (printed) blanks++; next }
    { while (blanks > 0) { print ""; blanks-- } print; printed = 1 }
' "$changelog")"

if [ -z "$notes" ]; then
    echo "No entries for $version in $changelog. Add a '## [$version] - YYYY-MM-DD' section." >&2
    exit 1
fi

printf '%s\n' "$notes"
