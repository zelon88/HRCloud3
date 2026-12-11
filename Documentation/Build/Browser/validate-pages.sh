#!/bin/bash
# HRCloud3 v1.1.3. Validates every page the browser check saved, with the Nu Html Checker, vnu. HRCloud3's own, from v1.1.3.
#
#   bash Documentation/Build/Browser/validate-pages.sh <results folder>
#
# It validates each .html file in each browser-<mode> folder of the results folder run-browsers.sh wrote: every page the server sent, as
# it sent it, & each page as the browser held it once its script had drawn it, which the check saved as dom-*.html. It reports errors
# alone, because a warning is advice, & writes what vnu said into <results>/vnu.txt, with how many pages it read.
# It exits 0 only where vnu found no error in any page, 1 where it found one, & 66 where there is no page to validate.
# It needs Java 11 or later & vnu.jar. HRC3_VNU names vnu.jar, & where it is not set the copy the html5validator package for Python
# installs is used. It runs no browser, needs no root, & sends nothing over the network.
# It removes nothing, & writes nothing but vnu.txt.
# See Documentation/Build/Tests/README.txt.
set -u
if [ "$#" -ne 1 ] || [ ! -d "$1" ]; then
  echo "Usage: bash Documentation/Build/Browser/validate-pages.sh <results folder>, as run-browsers.sh wrote it" >&2
  exit 64
fi
resultsFolder="$(cd "$1" && pwd -P)"
vnuJar="${HRC3_VNU:-}"
if [ -z "$vnuJar" ]; then vnuJar="$(python3 -I -c 'import os, vnujar; print(os.path.join(os.path.dirname(vnujar.__file__), "vnu.jar"))' 2>/dev/null)"; fi
if [ -z "$vnuJar" ] || [ ! -f "$vnuJar" ]; then
  echo "validate-pages.sh: vnu.jar was not found. Name it in HRC3_VNU, or install it: pip install html5validator. Nothing was validated." >&2
  exit 69
fi
if ! command -v java >/dev/null 2>&1; then
  echo "validate-pages.sh: Java is not installed, & vnu needs it. Nothing was validated." >&2
  exit 69
fi
pages=()
while IFS= read -r -d '' page; do pages+=("$page"); done < <(find "$resultsFolder" -mindepth 2 -maxdepth 2 -path "$resultsFolder/browser-*/*.html" -type f -print0 | sort -z)
if [ "${#pages[@]}" -eq 0 ]; then
  echo "validate-pages.sh: $resultsFolder holds no page the browser check saved. Nothing was validated." >&2
  exit 66
fi
java -jar "$vnuJar" --errors-only "${pages[@]}" > "$resultsFolder/vnu.txt" 2>&1
vnuStatus=$?
echo "vnu read ${#pages[@]} page(s), & exited $vnuStatus." >> "$resultsFolder/vnu.txt"
tail -1 "$resultsFolder/vnu.txt"
if [ "$vnuStatus" -ne 0 ]; then exit 1; fi
exit 0
