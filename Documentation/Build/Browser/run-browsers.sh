#!/bin/bash
# HRCloud3 v1.1.3. Runs the browser check once for each mode named, one after another. HRCloud3's own, from v1.1.3.
#
#   cd /path/to/HRCloud3
#   sudo bash Documentation/Build/Browser/run-browsers.sh <results folder> [mode ...]
#
# Run it from the root of the tree under test, as root. The tree is copied into each sandbox, & is never changed.
# A mode is one of these, & with none named it runs all six:
#   none       Drive & Team keep their files as they are given.
#   install    Drive & Team at the install level.
#   user       Drive at the user level, & Team at the install level.
#   choice     Drive at none, which its users may raise to user, & Team at the install level.
#   compress   Drive at the install level, offering its users to compress what they add, & Team compressing everything.
#   mark       As none, with every component of every page marked.
# Each mode is run in contained-out.sh, as browsercheck.sh says, for at most 30 minutes, & writes what it saw into
# <results>/browser-<mode>/, which must be new or empty, & what it said into <results>/browser-<mode>.txt. Each adds a line to
# <results>/browsers.txt naming the mode, its exit status & its count of checks, & DONE is written there once every mode has run.
# It exits 0 only where every mode did. validate-pages.sh validates the pages each mode saved.
# It needs root, bubblewrap, /DATA & /var/www/html to lay memory over, PHP with php-cgi, runuser & a www-data account, Python 3 with
# Playwright, & Chrome or Chromium. HRC3_CHROME names the browser to run, & where it is not set browsercheck.py runs
# /usr/bin/google-chrome where there is one, & the Chromium Playwright installs where there is not.
# It removes nothing.
# See Documentation/Build/Tests/README.txt.
set -u
if [ "$#" -lt 1 ]; then
  echo "Usage: sudo bash Documentation/Build/Browser/run-browsers.sh <results folder> [none|install|user|choice|compress|mark ...]" >&2
  exit 64
fi
if [ ! -f cloudCore.php ] || [ ! -f Documentation/Build/Browser/browsercheck.sh ]; then
  echo "run-browsers.sh: run this from the root of the HRCloud3 tree under test. Nothing was run." >&2
  exit 64
fi
resultsFolder="$1"
shift
if [ ! -d "$resultsFolder" ] || [ -L "$resultsFolder" ]; then
  echo "run-browsers.sh: $resultsFolder is not a folder. Make it first. Nothing was run." >&2
  exit 66
fi
resultsFolder="$(cd "$resultsFolder" && pwd -P)"
treeRoot="$(pwd -P)"
modes=("$@")
if [ "${#modes[@]}" -eq 0 ]; then modes=(none install user choice compress mark); fi
allPassed=0
for mode in "${modes[@]}"; do
  case "$mode" in
    none|install|user|choice|compress|mark) ;;
    *) echo "run-browsers.sh: $mode is not a mode. It was not run." >&2; allPassed=1; continue ;;
  esac
  modeFolder="$resultsFolder/browser-$mode"
  if [ -e "$modeFolder" ] && [ -n "$(ls -A "$modeFolder" 2>/dev/null)" ]; then
    echo "run-browsers.sh: $modeFolder already holds something from another run. Name another results folder. $mode was not run." >&2
    allPassed=1
    continue
  fi
  mkdir -p "$modeFolder"
  encrypt=''
  markArgument=''
  if [ "$mode" = 'install' ]; then encrypt='1'; fi
  if [ "$mode" = 'user' ] || [ "$mode" = 'choice' ] || [ "$mode" = 'compress' ]; then encrypt="$mode"; fi
  if [ "$mode" = 'mark' ]; then markArgument='mark'; fi
  HRC3_ENCRYPT="$encrypt" HRC3_OUT="$modeFolder" timeout 1800 bash "$treeRoot/Documentation/Build/Browser/contained-out.sh" \
    bash "$treeRoot/Documentation/Build/Browser/browsercheck.sh" "$treeRoot" $markArgument > "$resultsFolder/browser-$mode.txt" 2>&1
  exitStatus=$?
  if [ "$exitStatus" -ne 0 ]; then allPassed=1; fi
  echo "$mode exit=$exitStatus $(grep -a 'check(s) passed' "$resultsFolder/browser-$mode.txt" | tail -1)" >> "$resultsFolder/browsers.txt"
done
echo DONE >> "$resultsFolder/browsers.txt"
exit $allPassed
