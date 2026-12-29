#!/usr/bin/env python3
# / -----------------------------------------------------------------------------------
# / COPYRIGHT INFORMATION ...
# / HRProprietary Engine, Copyright on 12/23/2026 by Justin Grimes, www.github.com/zelon88
# /
# / LICENSE INFORMATION ...
# / This project is protected by the GNU GPLv3 Open-Source license.
# / https://www.gnu.org/licenses/gpl-3.0.html
# /
# / FILE INFORMATION ...
# / v5.1.8.
# / This file plants the faults Documentation/Build/engine-faults.txt declares, one at a time, & says whether the suite or the checker each
# / names caught it, & passed once it was taken out. A test nobody has seen fail says little when it passes, so this is how each of the
# / Engine's is seen to fail, & anybody who runs it plants the same faults & sees the same failures. Purple_Team NCR-0010 asked for it.
# / It is HRConvert2's planter, written again for the Engine's suites, from v5.1.8. Canon planted its faults by hand until then.
# /
# / Usage, as root.
# /   sudo python3 engine-plant-faults.py                      Plant every fault the list declares.
# /   sudo python3 engine-plant-faults.py --only=NAME,NAME     Plant only the faults named.
# /   sudo python3 engine-plant-faults.py --suite=NAME,NAME    Plant only the faults the suites named are to catch, as test_storage.
# /   sudo python3 engine-plant-faults.py --faults=FILE        Read the faults out of another list, beside either of those.
# /   python3 engine-plant-faults.py --list                    Print each fault, what is to catch it & what it breaks. Plants nothing.
# /   python3 engine-plant-faults.py --help                    Print this.
# /   An argument it does not know prints the usage, plants nothing & exits 2.
# /
# / NOTHING IS EVER PLANTED IN THE TREE THIS FILE IS IN.
# / In the kit, each example a fault needs is assembled by the kit's own assemble-example.sh into a new folder in /var/tmp, & in an
# / application's tree that tree is copied to one. Every fault is planted there. A file planted in is written back afterwards & held to the
# / digest it had, so no fault is left for the next. The folder is not in /tmp, because the contained runners lay an empty one over that.
# / The folder is left where it is, with what each run printed, & its path is the first thing printed.
# /
# / A suite says in its own header which runner it runs in & which example it is run from, so a fault names the suite alone.
# / A fault is caught where its suite fails & a line that begins FAIL or STOPPED holds the words the fault Expects, or where the command it names
# / instead ends with something other than 0 & prints them. Failing for another reason is not catching it.
# / Once every fault is planted & taken out, each suite & command is run once more & must pass, on the trees the faults were planted in.
# / A fault whose text is not in its file exactly once is REFUSED & never planted, because the code it was written for has moved.
# / One whose Needs names a program or a PHP extension this machine lacks, or whose Example is another application's, is SKIPPED & said so.
# / It exits 0 where every fault planted was caught & everything passed again, 1 where one was not or was refused, & 2 where it could not begin.
# / -----------------------------------------------------------------------------------

import hashlib
import os
import re
import shlex
import shutil
import signal
import subprocess
import sys
import tempfile
import time

TREE = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
SUITES = os.path.join('Documentation', 'Build', 'Tests')
FIELDS = ('Suite', 'Run', 'Measures', 'Example', 'Needs', 'File', 'Find', 'Replace', 'Expect', 'Timeout')


# / -----------------------------------------------------------------------------------
# / A function to print how this file is used, which is its header from Usage to the next blank line, so the two never differ.
def print_usage():
    printing = False
    for line in open(os.path.abspath(__file__), encoding='utf-8').read().splitlines():
        if line.startswith('# / Usage'):
            printing = True
        if printing and line.strip() == '# /':
            break
        if printing:
            print(line[4:])


# / -----------------------------------------------------------------------------------
# / A function to read the declared faults.
# / Accepts the list's path. Returns the faults in order, or stops with 2 & the line it could not read.
# / Each fault begins FAULT & its name, & holds a field on each line. A File begins a change, so one fault may make several, & \n in a Find or a
# / Replace is a line break. A list that names one fault twice is not read, because only one of the two would answer to the name.
def read_faults(path):
    faults, names = [], set()
    for number, line in enumerate(open(path, encoding='utf-8').read().splitlines(), 1):
        if line.startswith('#') or line.strip() == '':
            continue
        if line.startswith('FAULT '):
            name = line[6:].strip()
            if name in names:
                stop('Line ' + str(number) + ' of ' + path + ' names ' + name + ' again.')
            names.add(name)
            faults.append({'Name': name, 'Changes': []})
            continue
        field, separator, value = line.partition(':')
        value = value[1:] if value.startswith(' ') else value
        if not faults or separator == '' or field not in FIELDS:
            stop('Line ' + str(number) + ' of ' + path + ' could not be read: ' + line[:120])
        if field == 'File':
            faults[-1]['Changes'].append({'File': value, 'Find': '', 'Replace': ''})
        elif field in ('Find', 'Replace'):
            if not faults[-1]['Changes']:
                stop('Line ' + str(number) + ' of ' + path + ' changes a text before a File is named.')
            faults[-1]['Changes'][-1][field] = value.replace('\\n', '\n')
        else:
            faults[-1][field] = value
    for fault in faults:
        if not fault['Changes'] or any(change['Find'] == '' for change in fault['Changes']) or not fault.get('Expect') or bool(fault.get('Suite')) == bool(fault.get('Run')):
            stop('Fault ' + fault['Name'] + ' lacks a File, a Find or an Expect, or names both a Suite & a Run or neither.')
    return faults


# / -----------------------------------------------------------------------------------
# / A function to stop before anything is planted, with the reason & status 2.
def stop(reason):
    print(reason)
    sys.exit(2)


# / -----------------------------------------------------------------------------------
# / A function to learn how a suite is run, from the suite's own header.
# / Accepts the suite's name. Returns its command & the example it is run from, HRConvert2 where its header names none.
# / HRDyno's own suites are beside HRDyno in the kit, & in every other tree a suite is in the folder the rest are in.
def command_of_suite(suite):
    for folder in (SUITES, os.path.join('Example', 'HRDyno', SUITES)):
        path = os.path.join(TREE, folder, suite + '-cli.php')
        if os.path.isfile(path):
            text = open(path, encoding='utf-8').read()
            runner = re.search(r'^//   sudo bash (Documentation/Build/Tests/(?:contained|contained-install)\.sh) php Documentation/Build/Tests/' + re.escape(suite) + r'-cli\.php\b', text, re.M)
            example = re.search(r'^//   bash Documentation/Build/Tests/assemble-example\.sh /\S+ ([A-Za-z0-9]+)$', text, re.M)
            if runner:
                return 'bash ' + runner.group(1) + ' php ' + SUITES + '/' + suite + '-cli.php', example.group(1) if example else 'HRConvert2'
    stop('No suite here is ' + suite + ', or its header gives no command that runs it.')


# / -----------------------------------------------------------------------------------
# / A function to name what a fault needs that this machine has not.
# / Accepts the fault's Needs, programs by name & PHP extensions as php-mbstring. Returns those missing.
def missing_needs(needs):
    loaded = subprocess.run(['php', '-r', 'echo implode(" ", array_map("strtolower", get_loaded_extensions()));'], stdout=subprocess.PIPE, text=True).stdout.split() if 'php-' in needs else []
    return [need for need in needs.split() if (need[4:] not in loaded if need.startswith('php-') else shutil.which(need) is None)]


# / -----------------------------------------------------------------------------------
# / A function to make the tree a fault is planted in, once for each example.
# / Accepts the example's name, the folder this run made & the trees made so far. Returns the tree's path, or nothing where this tree cannot give it.
# / The kit assembles the example with its own script. An application's tree is copied as it is, & gives no tree but its own.
def tree_for(example, folder, trees):
    if example not in trees:
        path = os.path.join(folder, example)
        if os.path.isdir(os.path.join(TREE, 'Example')):
            made = subprocess.run(['bash', os.path.join(SUITES, 'assemble-example.sh'), path, example], cwd=TREE, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True)
            if made.returncode != 0:
                stop('The example ' + example + ' could not be assembled. ' + made.stdout.strip())
        else:
            contract = os.path.join(TREE, 'Resources', 'Contract', 'app-engine-config.php')
            named = re.search(r"^\$EngineApplicationName\s*=\s*'([^']+)'\s*;", open(contract, encoding='utf-8').read() if os.path.isfile(contract) else '', re.M)
            if named is None or named.group(1) != example:
                path = ''
            else:
                shutil.copytree(TREE, path, symlinks=True, ignore=shutil.ignore_patterns('.git', '__pycache__'))
        trees[example] = path
    return trees[example]


# / -----------------------------------------------------------------------------------
# / A function to run a command from the root of a tree.
# / Accepts the command, the tree, the seconds it may take & the file its output is kept in. Returns its exit status & what it printed.
# / One still running then is stopped with everything it started, & counts as 124, because a tool that never answers has not caught anything.
def run_command(command, tree, seconds, kept):
    began = time.time()
    process = subprocess.Popen(shlex.split(command), cwd=tree, stdin=subprocess.DEVNULL, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, start_new_session=True)
    try:
        printed, _ = process.communicate(timeout=seconds)
        status = process.returncode
    except subprocess.TimeoutExpired:
        os.killpg(process.pid, signal.SIGKILL)
        printed, _ = process.communicate()
        status = 124
    said = printed.decode('utf-8', 'replace')
    with open(kept, 'w', encoding='utf-8') as handle:
        handle.write('Exit ' + str(status) + ' in ' + str(int(time.time() - began)) + ' s: ' + command + '\n\n' + said)
    return status, said


# / -----------------------------------------------------------------------------------
# / A function to say whether what a tool printed is the failure a fault was declared with.
# / Accepts the fault, the exit status & what was printed. Returns TRUE where it is.
def is_caught(fault, status, said):
    lines = [line for line in said.splitlines() if fault.get('Run') or line.startswith(('FAIL', 'STOPPED'))]
    return status not in (0, 124) and any(fault['Expect'] in line for line in lines)


# / -----------------------------------------------------------------------------------
# / A function to plant one fault, run what is to catch it & write every file back as it was.
# / Accepts the fault, its tree, its command & the file its output is kept in. Returns CAUGHT, MISSED or REFUSED & what to say of it.
def plant(fault, tree, command, kept):
    before, after = {}, {}
    for change in fault['Changes']:
        path = os.path.join(tree, change['File'])
        if not os.path.isfile(path) or os.path.islink(path):
            return 'REFUSED', change['File'] + ' is not in the ' + os.path.basename(tree) + ' tree'
        before.setdefault(path, open(path, 'rb').read())
        text = after.get(path, before[path]).decode('utf-8', 'surrogateescape')
        if text.count(change['Find']) != 1:
            return 'REFUSED', 'its text is in ' + change['File'] + ' ' + str(text.count(change['Find'])) + ' times, not once'
        after[path] = text.replace(change['Find'], change['Replace'], 1).encode('utf-8', 'surrogateescape')
    try:
        for path in after:
            overwrite(path, after[path])
        status, said = run_command(command, tree, int(fault.get('Timeout', '900')), kept)
    finally:
        for path in before:
            overwrite(path, before[path])
    for path in before:
        if hashlib.sha256(open(path, 'rb').read()).digest() != hashlib.sha256(before[path]).digest():
            stop(path + ' could not be written back as it was, so nothing planted after it would mean anything.')
    if is_caught(fault, status, said):
        return 'CAUGHT', 'exit ' + str(status)
    return 'MISSED', 'exit ' + str(status) + ', ' + ' | '.join([line for line in said.splitlines() if line.strip()][-3:])[-300:]


# / -----------------------------------------------------------------------------------
# / A function to write a file whole in its place, so it keeps its owner & its mode.
def overwrite(path, contents):
    with open(path, 'r+b') as handle:
        handle.write(contents)
        handle.truncate()


# / -----------------------------------------------------------------------------------
# / The run.
def main():
    faults_file = os.path.join(TREE, 'Documentation', 'Build', 'engine-faults.txt')
    only, suites, listing = [], [], False
    for argument in sys.argv[1:]:
        if argument in ('--help', '-h'):
            print_usage()
            return 0
        if argument == '--list':
            listing = True
        elif argument.startswith('--faults='):
            faults_file = os.path.abspath(argument[9:])
        elif argument.startswith('--only='):
            only += [name.strip() for name in argument[7:].split(',') if name.strip()]
        elif argument.startswith('--suite='):
            suites += [name.strip() for name in argument[8:].split(',') if name.strip()]
        else:
            print('Unrecognized argument: ' + argument)
            print_usage()
            return 2
    if not os.path.isfile(faults_file):
        stop(faults_file + ' is not there, so no fault is declared.')
    faults = read_faults(faults_file)
    unknown = [name for name in only if name not in [fault['Name'] for fault in faults]] + [suite for suite in suites if suite not in [fault.get('Suite') for fault in faults]]
    if unknown:
        stop('No fault here is named by ' + ', '.join(unknown) + '.')
    faults = [fault for fault in faults if (not only and not suites) or fault['Name'] in only or fault.get('Suite') in suites]
    if listing:
        for fault in faults:
            print(fault['Name'].ljust(8) + (fault.get('Suite') or fault['Run']) + '. ' + fault.get('Measures', ''))
        return 0
    if os.geteuid() != 0:
        stop('Run this as root. The suites it runs are root\'s to run.')
    folder = tempfile.mkdtemp(prefix='engine-faults.', dir='/var/tmp')
    os.chmod(folder, 0o755)
    os.mkdir(os.path.join(folder, 'output'))
    print('Every tree a fault is planted in, & what each run prints, is kept in ' + folder + '.', flush=True)
    trees, commands = {}, {}
    counts = {'CAUGHT': 0, 'MISSED': 0, 'REFUSED': 0, 'SKIPPED': 0}
    for fault in faults:
        command, example = command_of_suite(fault['Suite']) if fault.get('Suite') else (fault['Run'], 'HRConvert2')
        example = fault.get('Example', example)
        lacking = missing_needs(fault.get('Needs', ''))
        tree = '' if lacking else tree_for(example, folder, trees)
        if tree == '':
            verdict, detail = 'SKIPPED', 'this machine has no ' + ' & no '.join(lacking) if lacking else 'it is for ' + example
        else:
            verdict, detail = plant(fault, tree, command, os.path.join(folder, 'output', fault['Name'] + '.txt'))
        if verdict in ('CAUGHT', 'MISSED'):
            commands[(tree, command)] = max(int(fault.get('Timeout', '900')), commands.get((tree, command), 0))
        counts[verdict] += 1
        print(verdict.ljust(9) + fault['Name'].ljust(8) + (fault.get('Suite') or fault['Run']) + ': ' + fault.get('Measures', '') + '  [' + detail + ']', flush=True)
    failing = 0
    for number, ((tree, command), seconds) in enumerate(commands.items(), 1):
        status, said = run_command(command, tree, seconds, os.path.join(folder, 'output', 'taken-out-' + str(number) + '.txt'))
        if status != 0:
            failing += 1
            print('NO PASS  ' + command + ' in ' + tree + ' with every fault taken out  [exit ' + str(status) + ', ' + ' | '.join([line for line in said.splitlines() if line.strip()][-3:])[-300:] + ']', flush=True)
    print('engine-plant-faults: ' + str(len(faults)) + ' faults, ' + str(counts['CAUGHT']) + ' caught, ' + str(counts['MISSED']) + ' missed, ' + str(counts['REFUSED']) + ' refused, ' + str(counts['SKIPPED'])
          + ' skipped. Of ' + str(len(commands)) + ' suites & commands run with every fault taken out, ' + str(len(commands) - failing) + ' passed.', flush=True)
    return 0 if counts['MISSED'] == 0 and counts['REFUSED'] == 0 and failing == 0 else 1


sys.exit(main())
