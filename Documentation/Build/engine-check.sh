#!/bin/bash
# / -----------------------------------------------------------------------------------
# / Copyright Information ...
# / HRProprietary Engine, Copyright on 9/4/2026 by Justin Grimes, www.github.com/zelon88
# /
# / License Information ...
# / This project is protected by the GNU GPLv3 Open-Source license.
# / https://www.gnu.org/licenses/gpl-3.0.html
# /
# / Application Information ...
# / The HRProprietary Engine provides a coherent application environment. It is bundled with
# / an application rather than installed beside one.
# /
# / File Information ...
# / v5.1.8.
# / This file is a SECOND OPINION on the source & is not the authoritative one.
# / engine-check.py is authoritative. This exists so two implementations written in
# / two languages can be asked the same question, & so a disagreement between them is a
# / signal that one of them is wrong.
# /
# / Run it from the installation root, beside the application's entry point, convertCore.php for HRConvert2.
# / The entry point & the application's configuration model are read from its contract, as the Python reads them.
# /   bash Documentation/Build/engine-check.sh
# /   bash Documentation/Build/engine-check.sh --list
# /   bash Documentation/Build/engine-check.sh --only pins
# /   bash Documentation/Build/engine-check.sh --quiet
# /   bash Documentation/Build/engine-check.sh --no-scancore
# / ScanCore is checked with everything else, as the Python checks it. --no-scancore leaves
# / Resources/Pipelines/ScanCore/ScanCore out of every check. It was Resources/ScanCore until v5.0.0.
# /
# / It exits zero when every check passes, one when any of them does not & two when it was
# / asked something it could not answer, exactly as the Python does.
# / Not every check the Python runs is here. The ones that are not are named below.
# /
# / WHY TWO OF THESE EXIST.
# / A checker has bugs like anything else, & a bug in a checker is invisible, because the
# / result it produces is the same silence a clean file produces.
# / Two implementations sharing no code do not share bugs. When they agree the answer is
# / probably right & when they disagree exactly one of them is, which is worth knowing.
# / The Python parses. This one uses awk, grep & the shell. That difference is the point &
# / making this a translation of the other would remove the only value it has.
# /
# / WHERE THIS ONE IS WEAKER, STATED PLAINLY.
# / The call order check follows one level of calls rather than the whole call graph, so it
# / finds a component called directly by the main logic & not one reached through three
# / other functions. The Python follows the graph & is the one to trust.
# / The sandbox check passes a variable any assignment above a call gives from a sandbox, & not only
# / the last, & reads no string around the command, because every string this reads is blanked.
# / The undefined read check is NOT IMPLEMENTED HERE & that is a decision rather than an
# / omission. Working out which names a function creates needs a pass per function over its
# / whole body, & in awk on a file of seven thousand lines that took longer than everything
# / else in this script put together. A check nobody waits for is a check nobody runs.
# / The Python also runs spacing, locals, sentence, name, return, args, pairs, frame,
# / globals & configs, which were written for it & have no implementation here. Run the
# / Python for them. ABOUT_QUALITY_CONTROL.txt marks each of them PYTHON ONLY, & --list here names
# / exactly what this file runs.
# / None of these differences is a bug in this file. They are stated here so a disagreement
# / can be read correctly rather than chased.
# /
# / Hardware Requirements ...
# / This application requires at least a Raspberry Pi Model B+ or greater.
# / This application will run on just about any x86 or x64 computer.
# /
# / Dependency Requirements ...
# / This file requires bash, awk, grep & sed. The syntax check additionally requires the
# / php binary & is skipped with a notice when it is not installed.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------

set -u

QUIET=0
ONLY=''
LIST=0
SKIP_SCANCORE=0
FINDINGS=0
WORKDIR=''

# / -----------------------------------------------------------------------------------
# / Report one finding. Accepts a kind & a message.
# / Every finding raises the count, so the exit code follows from what was reported rather
# / than from anything having to remember to set it.
report() {
  FINDINGS=$((FINDINGS + 1))
  if [ "$QUIET" -eq 0 ]; then
    printf '  %-10s %s\n' "$1" "$2"
  fi
}

# / -----------------------------------------------------------------------------------
# / Blank every comment & string literal in one file, keeping every line where it was.
# / Accepts a path. Writes the blanked file to standard output.
# / State is carried between lines, because a string in PHP may run across several of them
# / & a reader that starts fresh on each line treats the rest of that string as code.
# / A cache file this project writes contains generated PHP inside a string, which is the
# / case that makes a per line reader report things that are not there.
blank_file() {
  awk '
    BEGIN { q = ""; blockcomment = 0 }
    {
      line = $0
      out = ""
      i = 1
      n = length(line)
      while (i <= n) {
        c = substr(line, i, 1)
        two = substr(line, i, 2)
        if (blockcomment == 1) {
          if (two == "*/") { blockcomment = 0; out = out "  "; i = i + 2; continue }
          out = out " "; i = i + 1; continue
        }
        if (q == "") {
          if (two == "//" || c == "#") { break }
          if (two == "/*") { blockcomment = 1; out = out "  "; i = i + 2; continue }
          if (c == "\"" || c == "\047") { q = c; out = out c c; i = i + 1; continue }
          out = out c; i = i + 1; continue
        }
        if (c == "\\") { out = out "  "; i = i + 2; continue }
        if (c == q) { q = "" }
        out = out " "; i = i + 1
      }
      print out
    }' "$1"
}

# / -----------------------------------------------------------------------------------
# / Prepare a blanked copy of every PHP file once, so each check reads the same thing.
# / A blanked copy lives beside the original under a scratch directory named for it, which
# / is removed when this script exits however it exits.
prepare() {
  WORKDIR=$(mktemp -d)
  trap 'rm -rf "$WORKDIR"' EXIT
  while IFS= read -r file; do
    target="$WORKDIR/$(printf '%s' "$file" | sed 's#[/.]#_#g')"
    blank_file "$file" > "$target"
  done < <(php_files)
}

# / Every PHP file this project owns. A data location & a log directory hold no source.
php_files() {
  # / A build tool is a harness rather than application code & is never linted.
  # / They define stubs named for real functions, take deliberately terse parameters & exit
  # / in more than one place, all correct for a test & wrong for the application.
  # / The python tool excludes the same directory. The two must agree or the disagreement
  # / is itself the bug this pair exists to catch. Both pass over Resources/Pipelines/UNAPPROVED by name, from v5.1.7, because
  # / nothing parked there runs.
  find . -name '*.php' -not -path './.git/*' -not -path './DATA/*' -not -path './Logs/*' \
    -not -path './Documentation/Build/*' -not -path './Resources/Pipelines/UNAPPROVED/*' \
    -not -path './node_modules/*' | sort | scancore_filter
}

# / Passes a list of paths through, less the bundled ScanCore program when --no-scancore
# / was given. Only Resources/Pipelines/ScanCore/ScanCore is ScanCore. The ScanCore pipeline's own files are application code.
scancore_filter() {
  if [ "$SKIP_SCANCORE" -eq 1 ]; then
    grep -v '^\./Resources/Pipelines/ScanCore/ScanCore/' || true
  else
    cat
  fi
}

# / The blanked copy of one file.
blanked_of() {
  printf '%s' "$WORKDIR/$(printf '%s' "$1" | sed 's#[/.]#_#g')"
}

# / -----------------------------------------------------------------------------------
# / CHECK. The php binary parses every file.
check_syntax() {
  if ! command -v php > /dev/null 2>&1; then
    report 'SKIP' 'php is not installed, so the syntax check did not run.'
    return
  fi
  while IFS= read -r file; do
    if ! php -l "$file" > /dev/null 2>&1; then
      report 'SYNTAX' "$file: $(php -l "$file" 2>&1 | head -1)"
    fi
  done < <(php_files)
}

# / -----------------------------------------------------------------------------------
# / CHECK. Every delimiter closes.
# / Counted on the blanked copy, so a brace inside a string is not a brace.
check_balance() {
  while IFS= read -r file; do
    awk -v name="$file" '
      { for (i = 1; i <= length($0); i++) {
          c = substr($0, i, 1)
          if (c == "{") b++; else if (c == "}") b--
          if (c == "(") p++; else if (c == ")") p--
          if (c == "[") s++; else if (c == "]") s-- } }
      END {
        if (b != 0) printf "BALANCE|%s: { is out by %d\n", name, b
        if (p != 0) printf "BALANCE|%s: ( is out by %d\n", name, p
        if (s != 0) printf "BALANCE|%s: [ is out by %d\n", name, s }' "$(blanked_of "$file")"
  done < <(php_files) | while IFS='|' read -r kind message; do report "$kind" "$message"; done
}

# / -----------------------------------------------------------------------------------
# / CHECK. No function is defined twice.
# / A second definition is a fatal the moment both files load & is the normal result of
# / moving a function & leaving the original behind.
# / Names are matched within one program. ScanCore runs as a process of its own, so a name
# / it shares with this application never meets it in one request & is not a duplicate.
check_duplicate() {
  while IFS= read -r file; do
    awk -v name="$file" '/^function /{ split($0, a, "("); sub(/^function /, "", a[1]); print a[1] "|" name "|" NR }' "$(blanked_of "$file")"
  done < <(php_files) | awk -F'|' '
    { program = (index($2, "./Resources/Pipelines/ScanCore/ScanCore/") == 1) ? "scancore" : "application"
      key = program SUBSEP $1
      if (key in seen) printf "DUPLICATE|%s() is defined in %s and again in %s:%s\n", $1, seen[key], $2, $3
      else seen[key] = $2 }' | while IFS='|' read -r kind message; do report "$kind" "$message"; done
}

# / -----------------------------------------------------------------------------------
# / CHECK. Every version pin matches the file it points at.
# / A pin whose component is not installed is skipped rather than reported, for the reason
# / the Python states at length. Config, the GUI, the language pack & the install secret
# / are pinned here & none of them is a component with a version constant.
# / Every file that declares the version is compared, & each one that differs is named, as the
# / Python does. ScanCore is a program of its own & declares its own $ConfigVersion, so it is not
# / read. Until v4.0.6 whichever file the filesystem listed first answered alone.
check_pins() {
  grep -oE '\$Required[A-Za-z]+Version[[:space:]]*=[[:space:]]*.v?[0-9.]+(u?r)?.' "$ENTRY" 2>/dev/null \
  | sed -E "s/\\\$Required([A-Za-z]+)Version[[:space:]]*=[[:space:]]*.v?([0-9.]+(u?r)?)./\1 \2/" \
  | while read -r component pinned; do
      grep -rlE "\\\$${component}Version[[:space:]]*=[[:space:]]*.v?[0-9.]+(u?r)?." --include='*.php' --exclude-dir=ScanCore Resources/ 2>/dev/null | LC_ALL=C sort \
      | while read -r declaringFile; do
          declared=$(grep -hoE "\\\$${component}Version[[:space:]]*=[[:space:]]*.v?[0-9.]+(u?r)?." "$declaringFile" 2>/dev/null \
                     | sed -E "s/.*v?([0-9]+\.[0-9]+\.[0-9]+(u?r)?)./\1/" | head -1)
          if [ -n "$declared" ] && [ "$declared" != "$pinned" ]; then
            report 'PIN' "$component is pinned at $pinned & $(basename "$declaringFile") declares $declared"
          fi
        done
    done
  # / A manager is pinned by the Engine rather than by the application, & so is the Engine's half of the dependency
  # / manifest, from v4.2.4, which declares $EngineDependsVersion in Resources/Engine/depends.php, & the Environment
  # / Core, from v4.3.1, which declares $EnvironmentCoreVersion in Resources/Engine/Cores/environmentCore.php.
  if [ -f Resources/Engine/engine.php ]; then
    grep -oE "'[A-Za-z]+\.php'[[:space:]]*=>[[:space:]]*'v?[0-9.]+(u?r)?'" Resources/Engine/engine.php 2>/dev/null \
    | sed -E "s/'([A-Za-z]+\.php)'[[:space:]]*=>[[:space:]]*'v?([0-9.]+(u?r)?)'/\1 \2/" \
    | while read -r manager pinned; do
        if [ "$manager" = 'depends.php' ]; then path='Resources/Engine/depends.php'; declaration='EngineDependsVersion';
        elif [ "$manager" = 'environmentCore.php' ]; then path='Resources/Engine/Cores/environmentCore.php'; declaration='EnvironmentCoreVersion';
        else path="Resources/Engine/Managers/$manager"; declaration='ManagerVersion'; fi
        if [ ! -f "$path" ]; then
          report 'PIN' "the Engine pins $manager & $path is not installed"
        else
          declared=$(grep -oE "\\\$${declaration}[[:space:]]*=[[:space:]]*'v?[0-9.]+(u?r)?'" "$path" | sed -E "s/.*'v?([0-9.]+(u?r)?)'/\1/")
          if [ -z "$declared" ]; then
            report 'PIN' "$manager reports no version & an unknown build cannot be cleared"
          elif [ "$declared" != "$pinned" ]; then
            report 'PIN' "$manager is pinned at $pinned & declares $declared"
          fi
        fi
      done
  fi
  # / A pipeline is pinned in the contract's $EngineAcceptedPipelines & declares $PipelineVersion, & a shared
  # / module is pinned in $EngineAcceptedSharedModules & declares $SharedModuleVersion, from v4.3.1.
  # / The python tool checks the same shapes & says why. The two must agree.
  # / Each list is read from its line to the first ); after it, that line too, as the Python reads it, from v5.1.7.
  # / Until then a list written on one line, as array(); is, ran on to the end of the next list, & a version pinned
  # / there was read as one of its own.
  if [ -f Resources/Contract/app-engine-config.php ]; then
    for list in EngineAcceptedPipelines EngineAcceptedSharedModules; do
      awk -v list="$list" '!found && $0 ~ ("^[$]" list "[[:space:]]*=[[:space:]]*array[(]") { found = 1 } found { print; if ($0 ~ /[)];/) exit }' Resources/Contract/app-engine-config.php \
      | grep -oE "'[A-Za-z0-9_.]+'[[:space:]]*=>[[:space:]]*'v?[0-9.]+(u?r)?'" \
      | sed -E "s/'([A-Za-z0-9_.]+)'[[:space:]]*=>[[:space:]]*'v?([0-9.]+(u?r)?)'/\1 \2/" \
      | while read -r name pinned; do
          if [ "$list" = 'EngineAcceptedPipelines' ]; then path="Resources/Pipelines/$name/pipelineConfig.php"; declaration='PipelineVersion'; else path="Resources/Pipelines/Shared/$name"; declaration='SharedModuleVersion'; fi
          if [ ! -f "$path" ]; then
            report 'PIN' "the contract pins $name & $path is not installed"
          else
            declared=$(grep -oE "^[[:space:]]*\\\$${declaration}[[:space:]]*=[[:space:]]*'v?[0-9.]+(u?r)?'" "$path" | head -1 | sed -E "s/.*'v?([0-9.]+(u?r)?)'/\1/")
            if [ -z "$declared" ]; then
              report 'PIN' "$path declares no \$$declaration & an unknown build cannot be cleared"
            elif [ "$declared" != "$pinned" ]; then
              report 'PIN' "$name is pinned at $pinned & declares $declared"
            fi
          fi
        done
    done
  fi
  # / The bootstrap script is pinned by $RequiredConfigScript & declares SCRIPT_VERSION.
  # / Its name does not follow the pattern above, so it needs a check of its own.
  script=$(ls Documentation/Build/*-setup.sh 2>/dev/null | head -1)
  pinned=$(grep -oE "\\\$RequiredConfigScript[[:space:]]*=[[:space:]]*'v?[0-9.]+(u?r)?'" "$ENTRY" 2>/dev/null | sed -E "s/.*'v?([0-9.]+(u?r)?)'/\1/")
  if [ -n "$script" ] && [ -n "$pinned" ]; then
    declared=$(grep -oE '^SCRIPT_VERSION="v?[0-9.]+(u?r)?"' "$script" | sed -E 's/.*"v?([0-9.]+(u?r)?)"/\1/')
    if [ -z "$declared" ]; then
      report 'PIN' "$(basename "$script") declares no SCRIPT_VERSION & an unknown build cannot be cleared"
    elif [ "$declared" != "$pinned" ]; then
      report 'PIN' "the bootstrap script is pinned at $pinned & $(basename "$script") declares $declared. Set \$RequiredConfigScript in $ENTRY to match."
    fi
  fi
}

# / -----------------------------------------------------------------------------------
# / CHECK. The contract sets every value strict contract mode requires, from v4.3.4.
# / The names are read from strictContractNames() in engine.php, the one line it lists them on, as the Python reads
# / them & as the Engine uses them. A value is set where a line of the contract begins by assigning it, unindented. It runs on
# / every build, whatever --Engine Strict Contract-- says, because a released application ships that FALSE.
# / The python tool says what this cannot see. The two must agree.
check_strict() {
  [ -f Resources/Engine/engine.php ] || return 0
  names=$(grep -E '^[[:blank:]]*\$StrictContractNames[[:blank:]]*=[[:blank:]]*array\(' Resources/Engine/engine.php | head -1 | grep -oE "'[A-Za-z0-9_]+'" | tr -d "'")
  contract='Resources/Contract/app-engine-config.php'
  if [ -z "$names" ]; then
    report 'STRICT' "Resources/Engine/engine.php lists no name in strictContractNames(), so no contract was held to the values strict contract mode requires"
  elif [ ! -f "$contract" ]; then
    report 'STRICT' "$contract is missing, so it sets none of the values strict contract mode requires"
  else
    for name in $names; do
      if ! grep -qE "^\\\$$name[[:blank:]]*=([^=]|\$)" "$contract"; then
        report 'STRICT' "$contract does not set \$$name, which strict contract mode requires & the Engine otherwise defaults"
      fi
    done
  fi
}


# / -----------------------------------------------------------------------------------
# / CHECK. Every error number raised is documented.
# / Only a real entry in the catalog counts. A number appearing anywhere else in that file
# / is a permission, a year or a size rather than a documented error.
check_errno() {
  catalog='Documentation/ERROR_DESCRIPTIONS.txt'
  if [ ! -f "$catalog" ]; then
    report 'SKIP' 'ERROR_DESCRIPTIONS.txt was not found, so the error number check did not run.'
    return
  fi
  grep -oE 'APPLICATION_NAME>-[0-9]{1,5}' "$catalog" | sed 's/.*-//' | sort -u > "$WORKDIR/documented"
  while IFS= read -r file; do
    tr '\n' ' ' < "$(blanked_of "$file")" \
    | grep -oE '(errorEntry|quickDie)[[:space:]]*\([^;]*,[[:space:]]*[0-9]{1,5}[[:space:]]*[,)]' \
    | grep -oE '[0-9]{1,5}[[:space:]]*[,)]$' | grep -oE '[0-9]+' \
    | sort -u | while read -r number; do
        if ! grep -qx "$number" "$WORKDIR/documented"; then
          printf 'ERRNO|%s raises error %s, which ERROR_DESCRIPTIONS.txt does not document\n' "$file" "$number"
        fi
      done
  done < <(php_files) | sort -u | while IFS='|' read -r kind message; do report "$kind" "$message"; done
  # / A halt before logging exists is a plain die with its number inside the message, & the
  # / blanked copy has every message removed, so the ORIGINAL file is read for those. The
  # / quote may be escaped, because a guard written into a generated file is a string inside
  # / a string. A component prefix is documented literally & the application's own prefix as
  # / <APPLICATION_NAME>, so the number alone is accepted for it.
  while IFS= read -r file; do
    grep -oE "(die|exit|print)[[:space:]]*\([[:space:]]*[\\]?['\"]ERROR!!! [A-Za-z0-9]+-[0-9]{1,5}" "$file" \
    | grep -oE '[A-Za-z0-9]+-[0-9]{1,5}$' | sort -u | while read -r label; do
        number="${label##*-}"
        if grep -qx "$number" "$WORKDIR/documented"; then continue; fi
        if grep -qE "${label}([^0-9]|$)" "$catalog"; then continue; fi
        printf 'ERRNO|%s halts with %s, which ERROR_DESCRIPTIONS.txt does not document. Add an entry for it there.\n' "$file" "$label"
      done
  done < <(php_files) | sort -u | while IFS='|' read -r kind message; do report "$kind" "$message"; done
}

# / -----------------------------------------------------------------------------------
# / CHECK. Every component refuses to be loaded directly.
# / The guard is tested on the blanked copy, so a comment mentioning it does not count as
# / having one. Both the name & a refusal are required, because either alone is something
# / else entirely.
check_guard() {
  if [ ! -d Resources ]; then
    return
  fi
  while IFS= read -r file; do
    blanked=$(blanked_of "$file")
    # / The kernel loads before $CoreLoaded is set & defines quickDie itself, so both halves
    # / tested below appear in it with or without a guard. It passed with its guard deleted,
    # / which is how this was found. Its own guard is held to its exact shape, above the first
    # / function.
    if [ "$file" = "./Resources/Kernel/kernel.php" ]; then
      first=$(grep -n '^function ' "$blanked" | head -1 | cut -d: -f1)
      if [ -z "$first" ]; then first=999999; fi
      if ! head -n "$((first - 1))" "$blanked" | grep -qE 'count[[:space:]]*\([[:space:]]*get_included_files[[:space:]]*\([[:space:]]*\)[[:space:]]*\)[[:space:]]*<[[:space:]]*2[[:space:]]*\)[[:space:]]*(die|exit)[[:space:]]*\('; then
        report 'GUARD' "$file has no guard before its first function. Add  if (count(get_included_files()) < 2) die(...);  above the first function."
      fi
      continue
    fi
    # / ScanCore is a program of its own & never sets $CoreLoaded. Its guard is a refusal to
    # / run anywhere except a command line. The literal is blanked, so the comparison is found
    # / in the blanked copy & the word cli is read from the same line of the original.
    case "$file" in
      ./Resources/Pipelines/ScanCore/ScanCore/*)
        refusing=0
        while IFS= read -r number; do
          if sed -n "${number}p" "$file" | grep -q "'cli'"; then refusing=1; fi
        done < <(grep -nE '\bPHP_SAPI[[:space:]]*!==?' "$blanked" | cut -d: -f1)
        if [ "$refusing" -eq 1 ] && grep -qE '\b(die|exit)[[:space:]]*\(' "$blanked"; then continue; fi ;;
    esac
    if ! grep -q 'CoreLoaded' "$blanked" || ! grep -qE '\b(die|exit)[[:space:]]*\(' "$blanked"; then
      report 'GUARD' "$file has no \$CoreLoaded guard & would run if reached directly"
    fi
  done < <(find ./Resources -name '*.php' -not -path './Resources/Pipelines/UNAPPROVED/*' | sort | scancore_filter)
}

# / -----------------------------------------------------------------------------------
# / CHECK. No comment line is entirely capitals.
# / Convention nineteen. Read from the ORIGINAL, because a comment is what the blanked copy
# / has removed. A capitalised word inside a sentence is emphasis rather than shouting & is
# / not reported.
check_caps() {
  while IFS= read -r file; do
    awk -v name="$file" '
      { line = $0
        sub(/^[[:space:]]+/, "", line)
        if (substr(line, 1, 4) != "// /") next
        body = substr(line, 5)
        sub(/^[[:space:]]+/, "", body)
        if (length(body) < 12) next
        # / A file header LABEL is structure rather than shouting. The ellipsis is what
        # / tells it apart from a sentence somebody wrote in capitals.
        # / The python tool exempts the same shape. The two must agree.
        if (body ~ /\.\.\.[[:space:]]*$/) next
        letters = 0; upper = 0
        for (i = 1; i <= length(body); i++) {
          c = substr(body, i, 1)
          if (c ~ /[A-Za-z]/) { letters++; if (c ~ /[A-Z]/) upper++ } }
        if (letters > 0 && letters == upper) printf "CAPS|%s:%d %s\n", name, NR, substr(body, 1, 60) }' "$file"
  done < <(php_files) | while IFS='|' read -r kind message; do report "$kind" "$message"; done
}

# / -----------------------------------------------------------------------------------
# / CHECK. Every cleanup at a return carries the comment that belongs with it.
# / The comment is how a reader knows the cleanup is deliberate rather than copied.
check_purge() {
  while IFS= read -r file; do
    awk -v name="$file" '
      { lines[NR] = $0 }
      END {
        for (i = 1; i <= NR; i++) {
          if (index(lines[i], "purgeSensitiveMemory(") == 0) continue
          trimmed = lines[i]; sub(/^[[:space:]]+/, "", trimmed)
          if (substr(trimmed, 1, 4) == "// /") continue
          following = lines[i + 1]; sub(/^[[:space:]]+/, "", following)
          if (substr(following, 1, 6) != "return") continue
          found = 0
          for (j = i - 1; j >= 1; j--) {
            back = lines[j]; sub(/^[[:space:]]+/, "", back)
            if (substr(back, 1, 4) != "// /") break
            if (index(back, "Manually clean up sensitive memory") > 0) found = 1 }
          if (found == 0) printf "PURGE|%s:%d a cleanup before a return carries no comment\n", name, i } }' "$file"
  done < <(php_files) | while IFS='|' read -r kind message; do report "$kind" "$message"; done
}

# / -----------------------------------------------------------------------------------
# / CHECK. Every function has one exit.
# / A single exit is what makes the cleanup at the return reliable. Three functions are
# / exempt & each is exempt for a reason the Python states.
# / Every return counts, wherever it sits on its line, once a one line closure is removed. The
# / Python says why.
check_exit() {
  while IFS= read -r file; do
    awk -v name="$file" '
      { lines[NR] = $0 }
      END {
        exempt["quickDie"] = 1; exempt["closeClientConnection"] = 1; exempt["mergeConfigFile"] = 1
        for (i = 1; i <= NR; i++) {
          if (substr(lines[i], 1, 9) != "function ") continue
          split(lines[i], parts, "(")
          fname = substr(parts[1], 10)
          if (fname in exempt) continue
          depth = 0; returns = 0; j = i
          while (j <= NR) {
            line = lines[j]
            for (k = 1; k <= length(line); k++) {
              c = substr(line, k, 1)
              if (c == "{") depth++
              else if (c == "}") depth-- }
            counted = " " line
            gsub(/function[[:space:]]*\([^()]*\)[[:space:]]*(use[[:space:]]*\([^()]*\)[[:space:]]*)?\{[^{}]*\}/, "", counted)
            returns += gsub(/[^A-Za-z0-9_$>]return([^A-Za-z0-9_]|$)/, "&", counted)
            if (depth == 0 && j > i) break
            j++ }
          if (returns != 1) printf "EXIT|%s:%d %s() has %d return statements\n", name, i, fname, returns } }' "$(blanked_of "$file")"
  done < <(php_files) | while IFS='|' read -r kind message; do report "$kind" "$message"; done
}

# / -----------------------------------------------------------------------------------
# / CHECK. The kernel calls only itself, PHP & the Engine behind a guard.
# / Question three of ABOUT_ENGINE_CONTRACT.txt, enforced rather than remembered.
# / The python tool holds a guard to the same FUNCTION as the call it protects. This holds it
# / to the same FILE, which is coarser, & still catches a kernel that calls into the Engine
# / with no guard anywhere or calls anything else this tree defines at all.
check_kernel() {
  if [ ! -f Resources/Kernel/kernel.php ]; then
    report 'KERNEL' 'Resources/Kernel/kernel.php is missing. Every application loads it first, so restore it from the release.'
    return
  fi
  grep -oE '^function [A-Za-z_][A-Za-z0-9_]*' Resources/Kernel/kernel.php | sed 's/^function //' | sort -u > "$WORKDIR/kfns"
  find ./Resources/Engine -name '*.php' -exec grep -hoE '^function [A-Za-z_][A-Za-z0-9_]*' {} \; | sed 's/^function //' | sort -u > "$WORKDIR/efns"
  php_files | grep -vx './Resources/Kernel/kernel.php' | xargs grep -hoE '^function [A-Za-z_][A-Za-z0-9_]*' | sed 's/^function //' | sort -u > "$WORKDIR/allfns"
  grep -v '^function ' "$(blanked_of ./Resources/Kernel/kernel.php)" | grep -oE '\b[a-z][A-Za-z0-9_]*[[:space:]]*\(' \
  | sed 's/[[:space:]]*($//' | sort -u | while read -r called; do
      if grep -qx "$called" "$WORKDIR/kfns"; then continue; fi
      if ! grep -qx "$called" "$WORKDIR/allfns"; then continue; fi
      if grep -qx "$called" "$WORKDIR/efns"; then
        if grep -qE "function_exists[[:space:]]*\([[:space:]]*'$called'[[:space:]]*\)" Resources/Kernel/kernel.php; then continue; fi
        printf 'KERNEL|kernel.php calls %s(), which the Engine defines, without a guard. Wrap it in a function_exists test so the kernel still runs when the Engine cannot load.\n' "$called"
      else
        printf 'KERNEL|kernel.php calls %s(), which another file in this tree defines. The kernel may call only itself, PHP & a guarded Engine. Move it into the kernel if every application needs it, or pass in the value it produces.\n' "$called"
      fi
    done | sort -u | while IFS='|' read -r kind message; do report "$kind" "$message"; done
}

# / -----------------------------------------------------------------------------------
# / CHECK. The Engine never calls application code.
# / The Engine may call the kernel, because the kernel is identical in every application.
# / It may not call anything only this application has.
check_contract() {
  if [ ! -d Resources/Engine ] || [ ! -f "$ENTRY" ]; then
    return
  fi
  grep -oE '^function [A-Za-z_][A-Za-z0-9_]*' "$ENTRY" | sed 's/^function //' | sort -u > "$WORKDIR/appfns"
  find ./Resources/Engine -name '*.php' -exec grep -hoE '^function [A-Za-z_][A-Za-z0-9_]*' {} \; \
    | sed 's/^function //' | sort -u > "$WORKDIR/enginefns"
  # / The kernel is whatever Resources/Kernel/kernel.php defines, read from that file rather
  # / than written down here. A list kept here was a second definition of the kernel & by
  # / v3.9.9 it had drifted from the contract document & from the code. A missing kernel
  # / file is a finding, because a check that passes when it could not look is worse than one
  # / that says so.
  if [ ! -f Resources/Kernel/kernel.php ]; then
    report 'CONTRACT' 'Resources/Kernel/kernel.php is missing, so the Engine cannot be judged against the kernel. Restore the kernel file from the release.'
    return
  fi
  grep -oE '^function [A-Za-z_][A-Za-z0-9_]*' Resources/Kernel/kernel.php | sed 's/^function //' | sort -u > "$WORKDIR/kernel"
  while IFS= read -r file; do
    awk -v name="$(basename "$file")" '
      { while (match($0, /[a-z][A-Za-z0-9_]*[[:space:]]*\(/)) {
          call = substr($0, RSTART, RLENGTH)
          sub(/[[:space:]]*\($/, "", call)
          printf "%s|%s|%d\n", call, name, NR
          $0 = substr($0, RSTART + RLENGTH) } }' "$(blanked_of "$file")"
  done < <(find ./Resources/Engine -name '*.php' | sort) \
  | awk -F'|' -v app="$WORKDIR/appfns" -v eng="$WORKDIR/enginefns" -v ker="$WORKDIR/kernel" '
      BEGIN {
        while ((getline line < app) > 0) application[line] = 1
        while ((getline line < eng) > 0) engine[line] = 1
        while ((getline line < ker) > 0) kernel[line] = 1 }
      { if ($1 in engine || $1 in kernel) next
        if (!($1 in application)) next
        key = $2 "|" $1
        if (key in seen) next
        seen[key] = 1
        printf "CONTRACT|%s:%s calls %s(), which only the application defines\n", $2, $3, $1 }' \
  | while IFS='|' read -r kind message; do report "$kind" "$message"; done
}

# / -----------------------------------------------------------------------------------
# / CHECK. Nothing in the main logic calls a component before that component is loaded.
# / This follows ONE level of calls rather than the whole call graph, which is where it is
# / weaker than the Python. A component called directly from the main logic is found. One
# / reached through two intervening functions is not.
# / The Python is the one to trust here & this exists to agree with it rather than to
# / replace it.
# / The kernel's loadEngine() loads the Engine & has it start, from v4.2.4, so every file of the Engine's is taken to
# / load where the main logic calls it, as the Python takes it.
check_order() {
  if [ ! -f "$ENTRY" ] || [ ! -d Resources ]; then
    return
  fi
  find ./Resources -name '*.php' -not -path './Resources/Pipelines/UNAPPROVED/*' -exec grep -HoE '^function [A-Za-z_][A-Za-z0-9_]*' {} \; \
    | sed -E 's#^\./Resources/.*/([^/]+\.php):function #\1 #; s#^\./Resources/([^/]+\.php):function #\1 #' \
    | sort -u > "$WORKDIR/componentfns"
  grep -nE "^list \(.*verifyCoreComponent\(" "$ENTRY" \
    | grep -oE "^[0-9]+:.*'[A-Za-z]+\.php'" | sed -E "s/^([0-9]+):.*'([A-Za-z]+\.php)'/\2 \1/" > "$WORKDIR/loadlines"
  engineline=$(grep -nE '^list \(.*\bloadEngine[[:space:]]*\(' "$ENTRY" | head -1 | cut -d: -f1)
  if [ -n "$engineline" ]; then
    find ./Resources/Engine -name '*.php' -printf '%f\n' | while IFS= read -r name; do
      grep -q "^$name " "$WORKDIR/loadlines" || printf '%s %s\n' "$name" "$engineline"
    done >> "$WORKDIR/loadlines"
  fi
  blanked=$(blanked_of "./$ENTRY")
  awk -v fns="$WORKDIR/componentfns" -v loads="$WORKDIR/loadlines" '
    BEGIN {
      while ((getline line < fns) > 0) { split(line, a, " "); owner[a[2]] = a[1] }
      while ((getline line < loads) > 0) { split(line, b, " "); loadline[b[1]] = b[2] } }
    /^[^ \t#\/]/ && !/^function / {
      copy = $0
      while (match(copy, /[a-z][A-Za-z0-9_]*[[:space:]]*\(/)) {
        call = substr(copy, RSTART, RLENGTH)
        sub(/[[:space:]]*\($/, "", call)
        if (call in owner) {
          file = owner[call]
          if (file in loadline && loadline[file] + 0 > NR) {
            printf "ORDER|line %d: %s() is defined in %s, which loads at line %d\n", NR, call, file, loadline[file] }
        }
        copy = substr(copy, RSTART + RLENGTH) } }' "$ENTRY" \
  | sort -u | while IFS='|' read -r kind message; do report "$kind" "$message"; done
}

# / -----------------------------------------------------------------------------------
# / A tree that ships is unpacked over somebody's installation, so anything in it that is
# / not part of the application lands on their disk.
# / A .git directory shipped in three archives before anybody noticed. It was empty & it was
# / still wrong. This is a build check rather than a code check.
# / The python tool checks the same shapes. The two must agree.
check_stray() {
  find . \( -name '.git' -o -name '.svn' -o -name '.hg' -o -name '__pycache__' \) -type d 2>/dev/null | while IFS= read -r path; do
    report 'STRAY' "$path does not belong in a shipped tree"
  done
  find . \( -name '*.bak' -o -name '*.orig' -o -name '*.rej' -o -name '*.swp' -o -name '*~' -o -name '.DS_Store' \) -type f 2>/dev/null | while IFS= read -r path; do
    report 'STRAY' "$path does not belong in a shipped tree"
  done
}


# / -----------------------------------------------------------------------------------
# / CHECK. The Engine's own logo is the file the Engine was distributed with, from v4.3.1.
# / An application adds a logo of its own beside it & never removes it or writes over it, so it is
# / held to the hash buildProtectionPage() holds in engine.php.
# / The python tool checks the same shapes. The two must agree.
check_logo() {
  [ -f Resources/Engine/engine.php ] || return 0
  declared=$(grep -oE "^[[:space:]]*\\\$engineLogoSha256 = '[0-9a-f]{64}';$" Resources/Engine/engine.php | sed -E "s/.*'([0-9a-f]{64})'.*/\1/")
  logo='Resources/Engine/UI/HRProprietary_logo.png'
  if [ -z "$declared" ]; then
    report 'LOGO' "Resources/Engine/engine.php holds no \$engineLogoSha256, so the Engine's logo cannot be held to it"
  elif [ -L "$logo" ] || [ ! -f "$logo" ]; then
    report 'LOGO' "$logo is missing or is a link. An application adds a logo beside it & never removes it"
  elif [ "$(sha256sum "$logo" | cut -d' ' -f1)" != "$declared" ]; then
    report 'LOGO' "$logo is not the file the Engine was distributed with. An application never writes over it"
  fi
}


# / -----------------------------------------------------------------------------------
# / CHECK. Every PHP build tool is gated, from v5.1.7. ABOUT_QUALITY_CONTROL.txt says what each gate is for.
# / The python tool checks the same shapes, & says what neither can see. This one reads each file as one line, without the
# / lines that are a comment on their own, & blanks no string. From v5.1.8 a suite calls requireContainment() before it does anything
# / but load the library that defines it. Purple_Team NCR-0070.
check_tools() {
  [ -d Documentation/Build ] || return 0
  find Documentation/Build -name '*.php' -type f | sort | while IFS= read -r file; do
    case "$file" in
      *-cli.php) ;;
      *) report 'TOOLS' "$file is a PHP build tool & its name does not end in -cli.php, which says in a listing that it does not run over HTTP" ;;
    esac
    grep -vE '^[[:space:]]*(//|$)|^<\?php$|^\?>$' "$file" | awk '
      { sub(/^[ \t]+/, ""); text = text " " $0 }
      END {
        text = substr(text, 2)
        print (text ~ /^if \(PHP_SAPI !== \x27cli\x27\) \{[^}]*(die|exit)\(/) ? "refuses" : "gate"
        if ((asked = index(text, "requireContainment(")) > 0) {
          above = substr(text, 1, asked - 1)
          gsub(/require \x27Documentation\/Build\/Tests\/testlib-cli\.php\x27;/, "", above)
          if (above !~ /function $/ && match(above, /(^|[^A-Za-z0-9_$>:])(exec|shell_exec|system|passthru|proc_open|popen|pcntl_exec|eval|include|include_once|require|require_once|fopen|file|file_get_contents|file_put_contents)[ \t]*[(\x27"$]|(^|[^A-Za-z0-9_$>:])(liftFunctions|liftFunctionsInto|liftAs|startCommand|runCommand|runFrom|makeFolder|writeScratchFile|setAside)[ \t]*\(/)) print "containment"
          exit }
        above = text
        if (match(text, /(^|[^A-Za-z0-9_$>:])(exec|shell_exec|system|passthru|proc_open|popen|pcntl_exec|eval|include|include_once|require|require_once|fopen|file|file_get_contents|file_put_contents)[ \t]*[(\x27"$]/)) above = substr(text, 1, RSTART)
        stops = gsub(/[^A-Za-z0-9_](die|exit)\(/, "&", above)
        asked = (above ~ /\x27REQUEST_METHOD\x27/ && above ~ /\x27HTTP_HOST\x27/ && above ~ /\x27GATEWAY_INTERFACE\x27/ && above ~ /\x27SERVER_(NAME|SOFTWARE)\x27/ && above ~ /\x27REMOTE_ADDR\x27/)
        if (!asked || stops < 2) print "environment"
        group = index(above, "posix_setgid("); user = index(above, "posix_setuid(")
        if (group == 0 || user == 0 || group > user) print "root" }' | while IFS= read -r fault; do
      case "$fault" in
        gate)        report 'TOOLS' "$file does not begin by refusing every interface but the command line, with the line ABOUT_QUALITY_CONTROL.txt gives" ;;
        containment) report 'TOOLS' "$file lifts, runs, reads, writes or loads something above requireContainment(), which must come first" ;;
        environment) report 'TOOLS' "$file does not stop where the environment holds a request's method, host, gateway, server or address, above the first thing it runs, loads or reads" ;;
        root)        report 'TOOLS' "$file does not give root up, the group before the user, above the first thing it runs, loads or reads. A suite calls requireContainment() instead" ;;
      esac
    done
  done
}


# / -----------------------------------------------------------------------------------
# / CHECK. Every setting the two configuration templates hold is modelled, & is held once.
# / config.php has two halves, & each has a template & a model. The kernel reads the names in the
# / templates, & the configuration utility repairs only what a model holds. The python tool says why
# / each disagreement matters. A model is read as one entry per line beginning with its name in quotes.
# / A default the contract gives must name one of the Engine's settings, because no other is given one.
# / The defaults are read as one entry per line indented by two spaces, as the contract writes them.
# / From v5.0.1 a default a model gives a setting itself is its template's value, with whitespace & comments
# / outside a string left out of the comparison. A template value ends at the first line ending in a semicolon,
# / as collectConfigModel() reads it. The python tool says why a stale default shows nowhere else.
check_config() {
  for half in 'Resources/Engine/config-template.php|Resources/Engine/engine.php|engineConfigModel' "Resources/Contract/config-template.php|$ENTRY|$MODEL"; do
    template=${half%%|*}; rest=${half#*|}; source=${rest%%|*}; model=${rest#*|}
    if [ ! -f "$template" ] || [ ! -f "$source" ]; then
      report 'CONFIG' "$template or $source is missing, so that half of config.php cannot be judged. Restore it from the release"
      continue
    fi
    if [ -z "$model" ]; then
      report 'CONFIG' "the contract names no \$EngineConfigModelProvider, so the settings in $template are modelled nowhere"
      grep -o '^\$[A-Z][A-Za-z0-9_]*[[:space:]]*=' "$template" | sed 's/^\$//; s/[[:space:]]*=$//' | sort -u >> "$WORKDIR/held.names"
      continue
    fi
    grep -o '^\$[A-Z][A-Za-z0-9_]*[[:space:]]*=' "$template" | sed 's/^\$//; s/[[:space:]]*=$//' | sort -u > "$WORKDIR/template.names"
    awk -v want="$model" '
      $0 ~ "^function " want "\\(" { inside = 1 }
      inside == 1 && /^  return / { inside = 0 }
      inside == 1 && match($0, /^[[:space:]]*\047[A-Za-z_][A-Za-z0-9_]*\047 => array\(\047Type\047/) {
        line = substr($0, RSTART, RLENGTH); sub(/^[[:space:]]*\047/, "", line); sub(/\047.*/, "", line); print line }' "$source" | sort -u > "$WORKDIR/model.names"
    comm -23 "$WORKDIR/template.names" "$WORKDIR/model.names" | while IFS= read -r name; do
      report 'CONFIG' "\$$name is in $template & not in $model(), so config.php must hold it & no repair can add it"
    done
    comm -13 "$WORKDIR/template.names" "$WORKDIR/model.names" | while IFS= read -r name; do
      report 'CONFIG' "\$$name is in $model() & not in $template, so a repair has no default to write for it"
    done
    awk -v want="$model" -v template="$template" -v marker="'Default' => '" '
      function squeeze(text,   kept, quote, position, size, character, closing) {
        kept = ""; quote = ""; size = length(text)
        for (position = 1; position <= size; position++) {
          character = substr(text, position, 1)
          if (quote != "") {
            kept = kept character
            if (character == "\\" && position < size) { position++; kept = kept substr(text, position, 1) }
            else if (character == quote) quote = ""
            continue }
          if (character == "\047" || character == "\"") { quote = character; kept = kept character; continue }
          if (substr(text, position, 2) == "//" || character == "#") {
            closing = index(substr(text, position), "\n"); if (closing == 0) break; position += closing - 1; continue }
          if (substr(text, position, 2) == "/*") {
            closing = index(substr(text, position + 2), "*/"); if (closing == 0) break; position += closing + 2; continue }
          if (character !~ /[[:space:]]/) kept = kept character }
        return kept }
      function unquote(text, start,   decoded, position, character, following) {
        decoded = ""
        for (position = start; position <= length(text); position++) {
          character = substr(text, position, 1)
          if (character == "\\") {
            following = substr(text, position + 1, 1)
            if (following == "\\" || following == "\047") { decoded = decoded following; position++; continue } }
          else if (character == "\047") return decoded
          decoded = decoded character }
        return decoded }
      FILENAME == template {
        if (name == "" && match($0, /^\$[A-Za-z_][A-Za-z0-9_]*[[:space:]]*=/)) {
          name = substr($0, 2, RLENGTH - 1); sub(/[[:space:]]*=$/, "", name); value = substr($0, RLENGTH + 1) }
        else if (name != "") value = value "\n" $0
        if (name != "" && value ~ /;[[:space:]]*$/) { sub(/;[[:space:]]*$/, "", value); held[name] = value; name = "" }
        next }
      $0 ~ "^function " want "\\(" { inside = 1 }
      inside == 1 && /^  return / { inside = 0 }
      inside == 1 && match($0, /^[[:space:]]*\047[A-Za-z_][A-Za-z0-9_]*\047 => array\(\047Type\047/) && index($0, marker) > 0 {
        setting = substr($0, RSTART, RLENGTH); sub(/^[[:space:]]*\047/, "", setting); sub(/\047.*/, "", setting)
        if ((setting in held) && squeeze(unquote($0, index($0, marker) + length(marker))) != squeeze(held[setting])) print setting }' \
      "$template" "$source" | sort -u | while IFS= read -r name; do
      report 'CONFIG' "\$$name has a default in $model() that is not its value in $template, so a repair made while the template cannot be read writes another. Make the two the same"
    done
    cat "$WORKDIR/template.names" >> "$WORKDIR/held.names"
    [ "$model" = 'engineConfigModel' ] && cp "$WORKDIR/template.names" "$WORKDIR/engine.names"
  done
  sort "$WORKDIR/held.names" 2>/dev/null | uniq -d | while IFS= read -r name; do
    report 'CONFIG' "\$$name is in both halves of the configuration template, so a generated config.php assigns it twice. Give it one home"
  done
  if [ -f Resources/Contract/app-engine-config.php ]; then
    awk '/^\$EngineSettingDefaults[[:space:]]*=[[:space:]]*array\(/ { inside = 1 }
      inside == 1 && match($0, /^  \047[A-Za-z_][A-Za-z0-9_]*\047[[:space:]]*=>/) { line = substr($0, RSTART, RLENGTH); sub(/^  \047/, "", line); sub(/\047.*/, "", line); print line }
      inside == 1 && /\);[[:space:]]*$/ { inside = 0 }' Resources/Contract/app-engine-config.php | sort -u > "$WORKDIR/default.names"
    touch "$WORKDIR/engine.names"
    comm -23 "$WORKDIR/default.names" "$WORKDIR/engine.names" | while IFS= read -r name; do
      report 'CONFIG' "\$EngineSettingDefaults gives \$$name a default & it is not one of the Engine's settings, so the default is never written. Give it in that setting's own template"
    done
  fi
  rm -f "$WORKDIR/template.names" "$WORKDIR/model.names" "$WORKDIR/held.names" "$WORKDIR/engine.names" "$WORKDIR/default.names"
}

# / -----------------------------------------------------------------------------------
# / CHECK. An owner is changed only through changeOwnerWithoutFollowing().
# / The second rule of ABOUT_MANAGED_LOCATIONS.txt. The Python states why, & exempts the same
# / three functions for the same reasons. A call is found in the blanked copy, where no string or
# / comment can fake one. A shell command is found in the original, on a line that is code.
check_owner() {
  while IFS= read -r file; do
    awk -v name="$file" '
      FNR == NR { original[FNR] = $0; next }
      { blanked[FNR] = $0; count = FNR }
      END {
        exempt["changeOwnerWithoutFollowing"] = 1; exempt["applyCodeRole"] = 1; exempt["applyRootOnlyRole"] = 1
        current = ""; started = 0; depth = 0
        for (i = 1; i <= count; i++) {
          line = blanked[i]
          if (substr(line, 1, 9) == "function ") { split(line, parts, "("); current = substr(parts[1], 10); started = 0; depth = 0 }
          for (k = 1; k <= length(line); k++) {
            c = substr(line, k, 1)
            if (c == "{") { depth++; started = 1 }
            else if (c == "}") depth-- }
          owner = current
          if (current != "" && started == 1 && depth == 0) current = ""
          if (owner in exempt) continue
          code = line; gsub(/[[:space:]]/, "", code)
          if (line ~ /(^|[^A-Za-z0-9_])l?ch(own|grp)[[:space:]]*\(/ || (code != "" && original[i] ~ /[\047"]([^\047"]*[^A-Za-z0-9_\047"])?(chown|chgrp)[[:space:]]/))
            printf "OWNER|%s:%d changes an owner by name. Call changeOwnerWithoutFollowing() instead\n", name, i } }' "$file" "$(blanked_of "$file")"
  done < <(php_files) | while IFS='|' read -r kind message; do report "$kind" "$message"; done
}

# / -----------------------------------------------------------------------------------
# / CHECK. No dependency command runs unsandboxed, from v5.1.7.
# / Convention twenty two. The Python states why, trusts the same seven runners for the same reasons, & reads the same phrase
# / within the same eight lines above a call or in its function's preface. A call is found in the blanked copy, where no string
# / or comment can fake one, & the phrase in the original, on a line that is a comment.
# / COARSER HERE, STATED PLAINLY. A variable passes where any assignment above the call, in its function, gives it the second of
# / the pair sandboxCommand() returns, or limitCommand()'s, & not only the last. What a string around the command holds is not
# / read, because every string in the copy this reads is blanked, & what escapeshellarg() quotes around it is passed over. The
# / Python reads both, & is the one to trust where they differ.
check_sandbox() {
  while IFS= read -r file; do
    case "$file" in ./Resources/Pipelines/ScanCore/ScanCore/*) continue ;; esac
    awk -v name="$file" '
      FNR == NR { original[FNR] = $0; next }
      { blanked[FNR] = $0; count = FNR }
      function excepted(at, from,   k, c) {
        for (k = at - 8; k < at; k++) {
          if (k < 1) continue
          c = original[k]
          if (index(c, "//") > 0 && substr(c, index(c, "//")) ~ /does not use sandboxCommand\(\)[^A-Za-z0-9_]*[A-Za-z0-9_]/) return 1 }
        if (from > 0) {
          for (k = from - 1; k >= 1 && original[k] ~ /^[[:space:]]*\/\//; k--)
            if (original[k] ~ /does not use sandboxCommand\(\)[^A-Za-z0-9_]*[A-Za-z0-9_]/) return 1 }
        return 0 }
      function traced(variable, indexed, at, from,   k, line) {
        for (k = at - 1; k >= from && k >= 1; k--) {
          line = blanked[k]
          if (!indexed && line ~ ("list[[:space:]]*\\([^()]*,[[:space:]]*\\$" variable "[[:space:]]*\\)[[:space:]]*=[[:space:]]*sandboxCommand[[:space:]]*\\(")) return 1
          if (!indexed && line ~ ("\\$" variable "[[:space:]]*=[[:space:]]*(limitCommand|runPipelineCommand)[[:space:]]*\\(")) return 1
          if (indexed && line ~ ("\\$" variable "[[:space:]]*=[[:space:]]*sandboxCommand[[:space:]]*\\(")) return 1 }
        return 0 }
      END {
        runner["runPipelineCommand"] = 1; runner["runAsAccount"] = 1; runner["runInWorkFolder"] = 1; runner["dataRunCommand"] = 1
        runner["identifyRunCommand"] = 1; runner["runArchiveListing"] = 1; runner["watchArchiveExtraction"] = 1
        current = ""; start = 0; started = 0; depth = 0
        for (i = 1; i <= count; i++) {
          line = blanked[i]
          if (substr(line, 1, 9) == "function ") { split(line, parts, "("); current = substr(parts[1], 10); start = i; started = 0; depth = 0 }
          for (k = 1; k <= length(line); k++) {
            c = substr(line, k, 1)
            if (c == "{") { depth++; started = 1 }
            else if (c == "}") depth-- }
          owner = current; from = (current == "") ? last : start
          if (current != "" && started == 1 && depth == 0) { current = ""; last = i + 1 }
          if (substr(line, 1, 9) == "function " || (owner in runner)) continue
          rest = " " line
          while (match(rest, /[^A-Za-z0-9_$>:\\](exec|shell_exec|system|passthru|proc_open|popen|pcntl_exec)[[:space:]]*\(/)) {
            called = substr(rest, RSTART + 1, RLENGTH - 1); sub(/[[:space:]]*\($/, "", called)
            argument = substr(rest, RSTART + RLENGTH); rest = argument
            # / The first argument, to the first comma or parenthesis that closes it on this line.
            level = 0; first = ""
            for (k = 1; k <= length(argument); k++) {
              c = substr(argument, k, 1)
              if (c == "(" || c == "[") level++
              else if (c == ")" || c == "]") { if (level == 0) break; level-- }
              else if (c == "," && level == 0) break
              first = first c }
            gsub(/escapeshellarg\([^()]*(\([^()]*\)[^()]*)*\)/, "", first)
            gsub(/(\x27\x27|"")/, "", first); gsub(/[.[:space:]]/, "", first)
            if (first ~ /^limitCommand\(/) { sub(/^limitCommand\(/, "", first); sub(/[,)].*$/, "", first) }
            passes = 0
            if (first ~ /^\$[A-Za-z_][A-Za-z0-9_]*(\[1\])?$/) {
              variable = substr(first, 2); indexed = (variable ~ /\[1\]$/); sub(/\[1\]$/, "", variable)
              passes = traced(variable, indexed, i, from) }
            if (passes || excepted(i, (owner == "") ? 0 : start)) continue
            printf "SANDBOX|%s:%d  %s() runs a command that does not come from sandboxCommand(). Wrap it with sandboxCommand(), or, if it cannot be sandboxed, write  // / This does not use sandboxCommand(), because <reason>.  in the lines above it\n", name, i, called }
          if (index(line, "`") > 0 && !excepted(i, (owner == "") ? 0 : start))
            printf "SANDBOX|%s:%d  The backtick operator runs a command that does not come from sandboxCommand(). Wrap it with sandboxCommand(), or, if it cannot be sandboxed, write  // / This does not use sandboxCommand(), because <reason>.  in the lines above it\n", name, i } }' "$file" "$(blanked_of "$file")"
  done < <(php_files) | while IFS='|' read -r kind message; do report "$kind" "$message"; done
}

# / -----------------------------------------------------------------------------------
# / The main logic. Every check runs & the total decides the exit code.
# / Nothing stops early, because an operator wants every fault in one pass rather than the
# / first one seven times.

# / Every check, in the order they run, keyed by the name --only accepts.
CHECK_NAMES='syntax balance order duplicate pins strict errno guard contract kernel config caps purge exit owner sandbox stray logo tools'

describe() {
  case "$1" in
    syntax)    printf 'the php binary parses every file' ;;
    balance)   printf 'every delimiter closes' ;;
    order)     printf 'nothing calls a component before it loads, one level deep' ;;
    duplicate) printf 'no function is defined twice' ;;
    pins)      printf 'every version pin matches the file it points at' ;;
    strict)    printf 'the contract sets every value strict contract mode requires' ;;
    errno)     printf 'every error number raised is documented' ;;
    guard)     printf 'every component refuses to load directly' ;;
    contract)  printf 'the Engine never calls application code' ;;
    kernel)    printf 'the kernel calls only itself, PHP & a guarded Engine' ;;
    config)    printf 'every setting a configuration template holds is modelled, & held once' ;;
    caps)      printf 'no comment line is entirely capitals' ;;
    stray)     printf 'nothing ships that is not part of the application' ;;
    logo)      printf 'the Engine\x27s own logo is the file it was distributed with' ;;
    tools)     printf 'every PHP build tool refuses a request & gives root up' ;;
    purge)     printf 'every cleanup at a return carries its comment' ;;
    exit)      printf 'every function has one exit' ;;
    owner)     printf 'an owner is changed only through changeOwnerWithoutFollowing' ;;
    sandbox)   printf 'no dependency command runs unsandboxed without a written reason, coarser than the Python' ;;
  esac
}

while [ "$#" -gt 0 ]; do
  case "$1" in
    --quiet) QUIET=1 ;;
    --list)  LIST=1 ;;
    --only)  shift; ONLY="${1:-}" ;;
    --no-scancore) SKIP_SCANCORE=1 ;;
    *) printf 'Unrecognized argument %s. Run --list to see the checks.\n' "$1"; exit 2 ;;
  esac
  shift
done

if [ "$LIST" -eq 1 ]; then
  printf 'Checks, in the order they run.\n'
  for name in $CHECK_NAMES; do
    printf '  %-12s%s\n' "$name" "$(describe "$name")"
  done
  printf '\nRun one with  --only <name>. Run every one by naming none.\n'
  exit 0
fi

# / The application's entry point & the function that models its half of config.php, as its contract names them.
# / A contract that names neither leaves the Engine's defaults, app.php & no model, as the Python does.
contract_name() { sed -nE "s/^\\\$$1[[:space:]]*=[[:space:]]*'([^']*)'[[:space:]]*;.*/\1/p" Resources/Contract/app-engine-config.php 2>/dev/null | head -1; }
ENTRY=$(contract_name EngineEntryPoint); ENTRY=${ENTRY##*/}; [ -n "$ENTRY" ] || ENTRY=app.php
MODEL=$(contract_name EngineConfigModelProvider)

if [ ! -f "$ENTRY" ]; then
  printf 'Run this from the installation root, beside %s, the entry point Resources/Contract/app-engine-config.php names.\n' "$ENTRY"
  exit 2
fi

if [ -n "$ONLY" ]; then
  found=0
  for name in $CHECK_NAMES; do
    if [ "$name" = "$ONLY" ]; then found=1; fi
  done
  if [ "$found" -eq 0 ]; then
    printf "There is no check called '%s'. Run --list to see them.\n" "$ONLY"
    exit 2
  fi
fi

prepare

if [ "$QUIET" -eq 0 ]; then
  printf 'Checking %s PHP files under %s.\n' "$(php_files | wc -l | tr -d ' ')" "$(pwd)"
  if [ "$SKIP_SCANCORE" -eq 1 ]; then printf 'Resources/Pipelines/ScanCore/ScanCore is left out, because --no-scancore was given.\n'; fi
  printf '\n'
fi

# / The count is kept in a file rather than in a variable, because every check pipes its
# / output & a pipeline runs in a subshell whose variables do not survive it.
COUNTFILE="$WORKDIR/count"
: > "$COUNTFILE"
# / The findings in the bundled ScanCore program are counted apart as well, so a new finding
# / in the application is not lost among the ones ScanCore is carrying.
SCANCOREFILE="$WORKDIR/scancore"
: > "$SCANCOREFILE"
report() {
  printf '%s\n' "$1" >> "$COUNTFILE"
  if printf '%s' "$2" | grep -qE 'Resources/Pipelines/ScanCore/ScanCore/|\bScanCore(_Config)?\.php\b'; then printf '%s\n' "$1" >> "$SCANCOREFILE"; fi
  if [ "$QUIET" -eq 0 ]; then
    printf '  %-10s %s\n' "$1" "$2"
  fi
}

for name in $CHECK_NAMES; do
  if [ -n "$ONLY" ] && [ "$name" != "$ONLY" ]; then continue; fi
  "check_$name"
done

FINDINGS=$(wc -l < "$COUNTFILE" | tr -d ' ')

if [ "$QUIET" -eq 0 ]; then
  printf '\n'
  if [ "$FINDINGS" -eq 0 ]; then
    printf 'Every check passed.\n'
  else
    sort "$COUNTFILE" | uniq -c | while read -r count kind; do
      printf '  %4s  %s\n' "$count" "$kind"
    done
    printf '\n%s finding(s). A finding is not always a fault, & the header for each check\n' "$FINDINGS"
    printf 'says which patterns it reports that are not.\n'
    INSCANCORE=$(wc -l < "$SCANCOREFILE" | tr -d ' ')
    if [ "$INSCANCORE" -gt 0 ]; then
      printf '%s of them are in Resources/Pipelines/ScanCore/ScanCore & %s are in the application. --no-scancore leaves ScanCore out.\n' "$INSCANCORE" "$((FINDINGS - INSCANCORE))"
    fi
  fi
fi

if [ "$FINDINGS" -gt 0 ]; then exit 1; fi
exit 0
