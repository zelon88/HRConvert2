#!/bin/bash
# / -----------------------------------------------------------------------------------
# / Copyright Information ...
# / HRConvert2, Copyright on 12/9/2026 by Justin Grimes, www.github.com/zelon88
# /
# / License Information ...
# / This project is protected by the GNU GPLv3 Open-Source license.
# / https://www.gnu.org/licenses/gpl-3.0.html
# /
# / Application Information ...
# / This application is designed to provide a web-interface for converting file formats
# / on a server for users of any web browser without authentication.
# /
# / File Information ...
# / v4.5.1.
# / This file runs every suite a release of HRConvert2 is tested with, from the root of the tree it is in, & reports each
# / suite's count. It was the HRConvert2 chat's own runner until v4.4.4, when Purple_Team NCR-0010 asked for it here.
# /
# / Usage, as root:
# /   sudo bash Documentation/Build/hrconvert2-run-suites.sh [--rounds=N] [--logs=FOLDER] [SUITE ...]
# /
# /   --rounds=N      Runs the Engine's suites N times, 1 to 99. SOP-005 asks for ten rounds of the Engine in a release.
# /                   HRConvert2's own suites run once, in the first round, because they hold no state between runs.
# /   --logs=FOLDER   Writes each suite's output there, & the summary as summary.txt. The folder must not exist yet. Without
# /                   it, the logs go to a new folder in /tmp, which is named when the run ends.
# /   SUITE           Runs only the suites named, as test_gate or hrconvert2-test-scad, without -cli.php.
# /
# / The Engine's suites are the ones in Documentation/Build/Tests. Each runs inside contained.sh or contained-install.sh, whichever
# / its own header gives, from v4.5.0. Two are not run here, & the summary says why:
# /   test_starter      Runs from an assembly of the Engine's Starter, never from an application.
# /   test_quarantine   Tests the Quarantine pipeline, which HRConvert2 does not carry.
# / HRConvert2's own suites are the hrconvert2-test-*-cli.php files beside this one. Each lifts what it tests out of the
# / tree, writes nothing & drops root itself, so each runs as it is, outside the sandbox.
# / Other tools that need more than a tree, a web server, a browser or a key, are run on their own, as TR-HRConvert2 says.
# /
# / A suite passes when it exits 0 & its last count line reports no failure. The run exits 0 only when every suite it ran
# / passed in every round, 1 when any failed, & 2 when it could not start.
# / test_listener & test_looking_glass want a quiet machine, & so do test_scans & test_budgets, from v4.5.1. Each waits up to five minutes
# / for one, & where none came it ends with 75, having tested nothing. That is reported as BUSY, & the run as failed, because the suite is
# / still to be run.
# / This script removes nothing & changes nothing in the tree. It writes only its own log folder.
# /
# / Hardware Requirements ...
# / See the application's README, where its requirements are kept & checked.
# /
# / Dependency Requirements ...
# / This file requires bash, PHP & bubblewrap, & root, which contained.sh needs. A suite contained-install.sh runs also needs
# / /DATA & /var/www/html to exist, & an empty folder is enough for each.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------

set -u

# / -----------------------------------------------------------------------------------
# / A function to print how this file is used, which is its header from Usage to its hardware requirements, so the two never differ.
printUsage() {
  awk '/^# \/ Hardware Requirements/ { exit } /^# \/ Usage/ { printing = 1 } printing { sub(/^# \/ ?/, ""); print }' "$0" | sed -e :a -e '/^\n*$/{$d;N;ba' -e '}'
}
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / What was asked for.
ROUNDS=1
LOG_FOLDER=''
REQUESTED=()
for ARGUMENT in "$@"; do
  case "$ARGUMENT" in
    --rounds=*) ROUNDS="${ARGUMENT#--rounds=}" ;;
    --logs=*) LOG_FOLDER="${ARGUMENT#--logs=}" ;;
    -h|--help) printUsage; exit 0 ;;
    -*) echo "Unrecognized option: $ARGUMENT" >&2; printUsage >&2; exit 2 ;;
    *) REQUESTED+=("$ARGUMENT") ;;
  esac
done
if ! [[ "$ROUNDS" =~ ^[0-9]{1,2}$ ]] || [ "$ROUNDS" -lt 1 ]; then echo "--rounds takes a number from 1 to 99." >&2; exit 2; fi
if [ "$(id -u)" != "0" ]; then echo "Run this as root. contained.sh runs every Engine suite as root, inside bubblewrap." >&2; exit 2; fi
# / The root of the tree is two folders above this file, & every suite tests the tree it is run from.
TREE="$(cd "$(dirname "$0")/../.." && pwd)" || exit 2
cd "$TREE" || exit 2
if [ ! -f convertCore.php ] || [ ! -f Documentation/Build/Tests/contained.sh ]; then echo "This file must stay in the Documentation/Build folder of an HRConvert2 tree." >&2; exit 2; fi
if [ -n "$LOG_FOLDER" ]; then
  if [ -e "$LOG_FOLDER" ]; then echo "$LOG_FOLDER exists already. Name a folder that does not." >&2; exit 2; fi
  mkdir -p "$LOG_FOLDER" || exit 2
else
  LOG_FOLDER="$(mktemp -d /tmp/hrconvert2-suites.XXXXXX)" || exit 2
fi
SUMMARY="$LOG_FOLDER/summary.txt"
: > "$SUMMARY"
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says whether a suite was asked for. Every suite was, where none was named.
wasRequested() {
  local suiteName="$1"
  if [ "${#REQUESTED[@]}" -eq 0 ]; then return 0; fi
  local requestedName
  for requestedName in "${REQUESTED[@]}"; do [ "$requestedName" = "$suiteName" ] && return 0; done
  return 1; }
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Writes one line to the summary & to the screen.
report() {
  echo "$1" | tee -a "$SUMMARY"; }
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs one suite & reports its count. Accepts the suite's name, its log file & the command, in that order.
# / Returns 0 when the suite passed, & 1 when it did not.
runOneSuite() {
  local suiteName="$1" logFile="$2"
  shift 2
  local startedAt finishedAt exitStatus countLine
  startedAt=$(date +%s)
  timeout 3600 "$@" > "$logFile" 2>&1
  exitStatus=$?
  finishedAt=$(date +%s)
  # / An Engine suite ends with its count, as "test_kernel: 170 checks, 170 passed, 0 failed.", or says STOPPED. One of
  # / HRConvert2's own prints a count for each kind of case it tests, as "18 evasions tested, 0 wrong", & some end with PASS,
  # / so every such line is reported. A suite that printed neither is reported by its last line that is not empty.
  countLine=$(grep -E '^[a-z_]+: [0-9]+ checks, [0-9]+ passed, [0-9]+ failed\.|STOPPED' "$logFile" | tail -n 1)
  if [ -z "$countLine" ]; then countLine=$(grep -E '^[[:space:]]*[0-9]+ [a-z]+ tested, |^(PASS|FAIL)$' "$logFile" | sed 's/^[[:space:]]*//' | paste -sd ';' - | sed 's/;/; /g'); fi
  if [ -z "$countLine" ]; then countLine=$(grep -v '^[[:space:]]*$' "$logFile" | tail -n 1 | sed 's/^[[:space:]]*//'); fi
  if [ "$exitStatus" -eq 0 ] && ! echo "$countLine" | grep -qE ' [1-9][0-9]* (failed\.|wrong|failing)|STOPPED|FAIL$'; then
    report "PASS  $suiteName  exit 0 in $((finishedAt - startedAt)) s: $countLine"
    return 0; fi
  if [ "$exitStatus" -eq 75 ]; then
    report "BUSY  $suiteName  exit 75 in $((finishedAt - startedAt)) s. The machine was not quiet enough, & nothing was tested. Run it again by its name."
    return 1; fi
  report "FAIL  $suiteName  exit $exitStatus in $((finishedAt - startedAt)) s: $countLine"
  return 1; }
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / The run.
FAILURES=0
SUITES_RUN=0
report "HRConvert2's suites, from $TREE, $(date -u '+%Y-%m-%d %H:%M UTC'). PHP $(php -r 'echo PHP_VERSION;' 2>/dev/null), $(bwrap --version 2>/dev/null)."
for ((ROUND = 1; ROUND <= ROUNDS; ROUND++)); do
  report "Round $ROUND of $ROUNDS."
  for SUITE_FILE in Documentation/Build/Tests/test_*-cli.php; do
    SUITE_NAME="$(basename "$SUITE_FILE" -cli.php)"
    wasRequested "$SUITE_NAME" || continue
    if [ "$SUITE_NAME" = "test_starter" ]; then
      [ "$ROUND" -eq 1 ] && report "SKIP  test_starter  runs from an assembly of the Engine's Starter, as Documentation/Build/Tests/README.txt says."
      continue; fi
    if [ "$SUITE_NAME" = "test_quarantine" ] && [ ! -f Resources/Pipelines/Quarantine/pipeline.php ]; then
      [ "$ROUND" -eq 1 ] && report "SKIP  test_quarantine  tests the Quarantine pipeline, which this tree does not carry."
      continue; fi
    SUITES_RUN=$((SUITES_RUN + 1))
    # / The command a suite's header gives is the one that runs it. A suite that gives none is not guessed at.
    RUNNER="$(sed -nE "s#^//   sudo bash (Documentation/Build/Tests/contained(-install)?\.sh) php Documentation/Build/Tests/$SUITE_NAME-cli\.php( .*)?\$#\1#p" "$SUITE_FILE" | head -n 1)"
    if [ -z "$RUNNER" ]; then
      report "FAIL  $SUITE_NAME  its header gives no command that runs it."
      FAILURES=$((FAILURES + 1))
      continue; fi
    runOneSuite "$SUITE_NAME" "$LOG_FOLDER/$SUITE_NAME-round$ROUND.txt" bash "$RUNNER" php "$SUITE_FILE" || FAILURES=$((FAILURES + 1))
  done
  if [ "$ROUND" -eq 1 ]; then
    for SUITE_FILE in Documentation/Build/hrconvert2-test-*-cli.php; do
      [ -f "$SUITE_FILE" ] || continue
      SUITE_NAME="$(basename "$SUITE_FILE" -cli.php)"
      wasRequested "$SUITE_NAME" || continue
      SUITES_RUN=$((SUITES_RUN + 1))
      runOneSuite "$SUITE_NAME" "$LOG_FOLDER/$SUITE_NAME.txt" php "$SUITE_FILE" || FAILURES=$((FAILURES + 1))
    done
  fi
done
if [ "$SUITES_RUN" -eq 0 ]; then report "No suite ran. Name a suite this tree carries, without -cli.php."; exit 2; fi
if [ "$FAILURES" -eq 0 ]; then report "ALL PASSED. $SUITES_RUN suite runs. Logs: $LOG_FOLDER"; exit 0; fi
report "$FAILURES of $SUITES_RUN suite runs FAILED. Logs: $LOG_FOLDER"
exit 1
# / -----------------------------------------------------------------------------------
