#!/bin/bash
# HRCloud3 v1.1.3. Runs the suites, one after another, each in the runner it needs. HRCloud3's own, from v1.1.3.
#
#   cd /path/to/HRCloud3
#   sudo bash Documentation/Build/Tests/run-suites.sh <results folder> [suite ...]
#
# Run it from the root of the tree under test, as root. A suite is named as its file is, without test_ & -cli.php, as hrcloud3 names
# test_hrcloud3-cli.php. With none named it runs every suite in this folder but test_starter-cli.php, which needs the kit's Starter,
# which HRCloud3 does not carry, & test_hrcloud3-cli.php last, because it takes the longest.
# test_install-cli.php & test_hrcloud3-cli.php install, so they run in contained-install.sh, & every other suite in contained.sh.
# Each runs for at most 40 minutes. Each writes what it said into <results>/<suite>.log, & a line into <results>/summary.txt naming
# the suite, its exit status, the seconds it took & its last line, which says how many checks it ran & how many passed. DONE is
# written there once every suite has run.
# It exits 0 only where every suite did. A suite exits 1 where a check failed, & 4 where it stopped before it could run, & says why.
# HRP_STOP_AT_FIRST_FAILURE=1, where it is set, has every suite end at its first failure, as Faults/plant.py has it.
# It removes nothing, & writes nothing but into the results folder, which must exist.
# See README.txt.
set -u
if [ "$#" -lt 1 ]; then
  echo "Usage: sudo bash Documentation/Build/Tests/run-suites.sh <results folder> [suite ...]" >&2
  exit 64
fi
if [ ! -f Documentation/Build/Tests/testlib-cli.php ]; then
  echo "run-suites.sh: run this from the root of the tree under test. Nothing was run." >&2
  exit 64
fi
resultsFolder="$1"
shift
if [ ! -d "$resultsFolder" ] || [ -L "$resultsFolder" ]; then
  echo "run-suites.sh: $resultsFolder is not a folder. Make it first. Nothing was run." >&2
  exit 66
fi
resultsFolder="$(cd "$resultsFolder" && pwd -P)"
suites=("$@")
if [ "${#suites[@]}" -eq 0 ]; then
  for suiteFile in Documentation/Build/Tests/test_*-cli.php; do
    suiteName="$(basename "$suiteFile" -cli.php)"
    suiteName="${suiteName#test_}"
    if [ "$suiteName" != 'starter' ] && [ "$suiteName" != 'hrcloud3' ]; then suites+=("$suiteName"); fi
  done
  if [ -f Documentation/Build/Tests/test_hrcloud3-cli.php ]; then suites+=('hrcloud3'); fi
fi
allPassed=0
for suiteName in "${suites[@]}"; do
  if [[ ! "$suiteName" =~ ^[a-z0-9_]+$ ]] || [ ! -f "Documentation/Build/Tests/test_${suiteName}-cli.php" ]; then
    echo "$suiteName exit=66 seconds=0 there is no such suite" >> "$resultsFolder/summary.txt"
    allPassed=1
    continue
  fi
  runner='contained.sh'
  if [ "$suiteName" = 'install' ] || [ "$suiteName" = 'hrcloud3' ] || [ "$suiteName" = 'starter' ]; then runner='contained-install.sh'; fi
  startTime=$(date +%s)
  timeout 2400 bash "Documentation/Build/Tests/$runner" php "Documentation/Build/Tests/test_${suiteName}-cli.php" > "$resultsFolder/$suiteName.log" 2>&1
  exitStatus=$?
  endTime=$(date +%s)
  if [ "$exitStatus" -ne 0 ]; then allPassed=1; fi
  echo "$suiteName exit=$exitStatus seconds=$((endTime - startTime)) $(grep -aE '^[0-9]+ (check|of)|checks?, |passed|FAILED|STOPPED' "$resultsFolder/$suiteName.log" | tail -1)" >> "$resultsFolder/summary.txt"
done
echo DONE >> "$resultsFolder/summary.txt"
exit $allPassed
