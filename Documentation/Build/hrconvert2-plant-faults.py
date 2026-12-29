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
# / v4.5.0.
# / This file plants the faults Documentation/Build/hrconvert2-faults.txt declares, one at a time, & says whether the tool each
# / names caught it & passed again once it was taken out. It is how a tool of HRConvert2's is seen to fail, which SOP-007 asks of
# / a calibration. It was the HRConvert2 chat's own fault planter until v4.4.4, when Purple_Team NCR-0010 asked for it here, with
# / its faults a declared list, so an Inspector plants the same faults & sees the same failures.
# /
# / Usage, as root:
# /   sudo python3 Documentation/Build/hrconvert2-plant-faults.py [--faults=FILE] [--only=F01,F02] [--installed=FOLDER] [--hosted=FOLDER]
# /
# /   --faults=FILE       The declared faults. Documentation/Build/hrconvert2-faults.txt by default.
# /   --only=LIST         Plants only the faults named.
# /   --installed=FOLDER  The Application folder of an installation kept for testing, for a fault planted Where: installed.
# /   --hosted=FOLDER     The hosted folder of that installation, for a fault planted Where: hosted.
# /
# / A fault planted in the tree is planted in a copy of it, made once in a new folder in /var/tmp, & never in the tree itself.
# / The copy was made in /tmp until v4.4.9, where the Engine's contained runner, which gives each suite a /tmp of its own, could
# / not see it, so no fault of an Engine suite could be planted.
# / A fault planted in an installation is planted in the file named, & that file is written back byte for byte afterwards, &
# / checked. A fault whose Where names an installation that was not given, whose Needs names a program this machine has not, or
# / whose Wants names a setting the installation's config.php has otherwise, is SKIPPED & said so, & counts as neither caught nor missed.
# / A fault's Run is run from the root of the tree a fault was planted in, or from the root of the tree this file is in for a fault
# / planted in an installation, because the tools it names are in the tree's Documentation/Build.
# / {version} in a fault's Run is the version the convertCore.php of the tree this file is in declares, from v4.4.8, so the faults
# / file need not change each release. Where a fault names it & that version cannot be read, nothing is planted & it exits 2.
# / Each fault is run twice: with the fault, when its tool must exit with a status that is not 0 & print the Expect line, & with
# / it taken out, when its tool must exit 0. A fault whose text is not found exactly once is REFUSED, never planted.
# / What each run printed, with the fault & with it taken out, is kept in a new folder of its own in /tmp, named as the run begins,
# / as <fault>.with-fault.txt & <fault>.taken-out.txt, from v4.4.6. A fault that did not pass again can be explained afterwards,
# / as Purple_Team REL-HRConvert2-v4.4.4 finding 2 asked, & a NO PASS line shows how the run taken out ended as well.
# / It exits 0 when every fault planted was caught & passed again, 1 when any was missed, did not pass again or was refused, & 2
# / when it could not start. The last line is the count.
# /
# / Hardware Requirements ...
# / See the application's README, where its requirements are kept & checked.
# /
# / Dependency Requirements ...
# / This file requires Python 3.9 or later, root, & whatever each fault's tool requires, which its Needs line names.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------
import hashlib, json, os, re, shlex, shutil, signal, subprocess, sys, tempfile, time

# / -----------------------------------------------------------------------------------
# / Prints how this file is used, which is its header from Usage to its hardware requirements, so the two never differ.
def print_usage():
  usage_lines, printing = [], False
  for line in open(os.path.abspath(__file__), encoding='utf-8').read().splitlines():
    if line.startswith('# / Hardware Requirements'): break
    if line.startswith('# / Usage'): printing = True
    if printing: usage_lines.append(line[4:] if line.startswith('# / ') else '')
  print('\n'.join(usage_lines).rstrip())
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / What was asked for.
TREE = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
FAULTS_FILE = os.path.join(TREE, 'Documentation', 'Build', 'hrconvert2-faults.txt')
ONLY = []
PLACES = {'tree': '', 'installed': '', 'hosted': ''}
for argument in sys.argv[1:]:
  if argument in ('--help', '-h'):
    print_usage()
    sys.exit(0)
  elif argument.startswith('--faults='): FAULTS_FILE = argument[9:]
  elif argument.startswith('--only='): ONLY = [name.strip() for name in argument[7:].split(',') if name.strip()]
  elif argument.startswith('--installed='): PLACES['installed'] = argument[12:].rstrip('/')
  elif argument.startswith('--hosted='): PLACES['hosted'] = argument[9:].rstrip('/')
  else:
    print('Unrecognized argument: ' + argument)
    print_usage()
    sys.exit(2)
if os.geteuid() != 0:
  print('Run this as root. Several tools a fault names run only as root, & a fault in an installation is planted in root\'s files.')
  sys.exit(2)
if not os.path.isfile(os.path.join(TREE, 'convertCore.php')) or not os.path.isfile(FAULTS_FILE):
  print('This file must stay in the Documentation/Build folder of an HRConvert2 tree, & ' + FAULTS_FILE + ' must exist.')
  sys.exit(2)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the version the convertCore.php of the tree this file is in declares, without its v, or '' where it cannot be read.
def tree_version():
  try: core = open(os.path.join(TREE, 'convertCore.php'), encoding='utf-8').read()
  except OSError: return ''
  declared = re.search(r"^\s*\$HRConvertVersion = '[vV]?([0-9]+(?:\.[0-9]+)*)';", core, re.M)
  return declared.group(1) if declared else ''
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Reads the declared faults. Each begins FAULT <name> & holds one value for each field, & \n in Find or Replace is a line break.
# / {version} in a Run becomes the version the tree declares, from v4.4.8.
def read_faults(path):
  faults, current = [], None
  for line in open(path, encoding='utf-8').read().splitlines():
    if line.startswith('#') or line.strip() == '': continue
    if line.startswith('FAULT '):
      current = {'Name': line[6:].strip(), 'Where': 'tree', 'Needs': '', 'Wants': '', 'Replace': '', 'Timeout': '600'}
      faults.append(current)
      continue
    # / A field is its name, a colon & one space before its value. An empty value, as Replace often is, may have no space.
    field, separator, value = line.partition(':')
    if value.startswith(' '): value = value[1:]
    if current is None or separator == '' or field not in ('Tool', 'Measures', 'Where', 'Needs', 'Wants', 'File', 'Find', 'Replace', 'Run', 'Expect', 'Timeout'):
      print('The faults file holds a line this cannot read: ' + line[:120])
      sys.exit(2)
    current[field] = value.replace('\\n', '\n') if field in ('Find', 'Replace') else value
  version = tree_version()
  for fault in faults:
    if not all(fault.get(field, '') != '' for field in ('Tool', 'File', 'Find', 'Run', 'Expect')) or fault['Where'] not in PLACES:
      print('Fault ' + fault['Name'] + ' lacks Tool, File, Find, Run or Expect, or names a Where that is not tree, installed or hosted.')
      sys.exit(2)
    if '{version}' in fault['Run']:
      if version == '':
        print('Fault ' + fault['Name'] + ' names {version}, & ' + os.path.join(TREE, 'convertCore.php') + ' declares no $HRConvertVersion this can read.')
        sys.exit(2)
      fault['Run'] = fault['Run'].replace('{version}', version)
  return faults
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says what of a fault's Wants the installation does not have, from v4.5.0. Wants names settings of its config.php & whether each is on, as
# / AllowUserVirusScan=TRUE, with a space between two. An installation set otherwise never asks what the fault breaks, so it would be missed.
def settings_lacking(wants):
  program = '$CoreLoaded = TRUE; include $argv[1]; $held = array(); foreach (array_slice($argv, 2) as $name) $held[$name] = $$name ?? NULL; print(json_encode($held));'
  wanted = dict(want.split('=', 1) for want in wants.split() if '=' in want)
  if wanted == {} or PLACES['installed'] == '': return []
  done = subprocess.run(['php', '-r', program, '--', os.path.join(PLACES['installed'], 'Resources', 'config.php')] + list(wanted), capture_output=True, text=True, timeout=120)
  try: held = json.loads(done.stdout)
  except ValueError: held = {}
  return [name + '=' + state for name, state in wanted.items() if held.get(name) is not (state == 'TRUE')]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives a file's SHA-256.
def digest(path):
  return hashlib.sha256(open(path, 'rb').read()).hexdigest()
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs a fault's tool from the folder it is planted in. Gives the exit status & what it printed.
# / A tool still running at the fault's Timeout, 600 seconds unless it names one, is stopped with everything it started, & counts as
# / exit 124, because a tool that hangs is one that did not answer.
def run_tool(command, folder, seconds):
  started = time.time()
  process = subprocess.Popen(shlex.split(command), cwd=folder, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True, start_new_session=True)
  try:
    printed, _ = process.communicate(timeout=seconds)
    status = process.returncode
  except subprocess.TimeoutExpired:
    os.killpg(process.pid, signal.SIGKILL)
    try: printed, _ = process.communicate(timeout=10)
    except subprocess.TimeoutExpired: printed = ''
    status = 124
    printed = (printed or '') + '\nStopped at ' + str(seconds) + ' seconds.'
  return status, printed or '', int(time.time() - started)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Keeps what one run of a fault's tool printed, under the fault's name & which run it was, with how it ended & what was run.
def keep_output(fault_name, which_run, command, status, seconds, printed):
  with open(os.path.join(OUTPUT, fault_name + '.' + which_run + '.txt'), 'w', encoding='utf-8', errors='replace') as handle:
    handle.write('Exit ' + str(status) + ' in ' + str(seconds) + ' s: ' + command + '\n\n' + printed)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives a run's last four lines that hold anything, as one line.
def last_lines(printed):
  return ' | '.join([line for line in printed.splitlines() if line.strip()][-4:])
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / The run.
FAULTS = [fault for fault in read_faults(FAULTS_FILE) if ONLY == [] or fault['Name'] in ONLY]
if FAULTS == []:
  print('No fault was named that the faults file declares.')
  sys.exit(2)
OUTPUT = tempfile.mkdtemp(prefix='hrconvert2-faults-output.')
os.chmod(OUTPUT, 0o755)
print('What each run prints is kept in ' + OUTPUT + '.', flush=True)
if any(fault['Where'] == 'tree' for fault in FAULTS):
  PLACES['tree'] = tempfile.mkdtemp(prefix='hrconvert2-faults.', dir='/var/tmp')
  os.chmod(PLACES['tree'], 0o755)
  shutil.copytree(TREE, PLACES['tree'], dirs_exist_ok=True, symlinks=True, ignore=shutil.ignore_patterns('.git', '__pycache__'))
  print('The tree is copied to ' + PLACES['tree'] + ', & every fault Where: tree is planted there.', flush=True)
CAUGHT = PROBLEMS = SKIPPED = 0
for fault in FAULTS:
  place = PLACES[fault['Where']]
  label = fault['Name'] + ' ' + fault['Tool'] + ': ' + fault.get('Measures', '')
  missing_needs = [need for need in fault['Needs'].split() if shutil.which(need) is None] + settings_lacking(fault['Wants'])
  if place == '' or missing_needs != []:
    SKIPPED += 1
    print('SKIPPED  ' + label + '  [' + ('needs ' + ' '.join(missing_needs) if missing_needs else 'needs --' + fault['Where'] + '=FOLDER') + ']', flush=True)
    continue
  target = os.path.join(place, fault['File'])
  run_from = place if fault['Where'] == 'tree' else TREE
  if not os.path.isfile(target) or open(target, encoding='utf-8', errors='surrogateescape').read().count(fault['Find']) != 1:
    PROBLEMS += 1
    print('REFUSED  ' + label + '  [its Find text is not in ' + fault['File'] + ' exactly once]', flush=True)
    continue
  original = open(target, 'rb').read()
  original_digest = digest(target)
  planted = original.decode('utf-8', 'surrogateescape').replace(fault['Find'], fault['Replace'], 1).encode('utf-8', 'surrogateescape')
  try:
    with open(target, 'r+b') as handle:
      handle.seek(0)
      handle.write(planted)
      handle.truncate()
    # / A file a web server serves may be cached for a moment by its PHP, so a fault planted in an installation is given two seconds.
    if fault['Where'] != 'tree': time.sleep(2)
    faulted_status, faulted_output, faulted_seconds = run_tool(fault['Run'], run_from, int(fault['Timeout']) if fault['Timeout'].isdigit() else 600)
    keep_output(fault['Name'], 'with-fault', fault['Run'], faulted_status, faulted_seconds, faulted_output)
  finally:
    with open(target, 'r+b') as handle:
      handle.seek(0)
      handle.write(original)
      handle.truncate()
  if digest(target) != original_digest:
    PROBLEMS += 1
    print('PROBLEM  ' + label + '  [' + fault['File'] + ' could not be written back as it was. Restore it by hand.]', flush=True)
    continue
  if fault['Where'] != 'tree': time.sleep(2)
  clean_status, clean_output, clean_seconds = run_tool(fault['Run'], run_from, int(fault['Timeout']) if fault['Timeout'].isdigit() else 600)
  keep_output(fault['Name'], 'taken-out', fault['Run'], clean_status, clean_seconds, clean_output)
  caught = faulted_status != 0 and fault['Expect'] in faulted_output
  passed_again = clean_status == 0
  if caught and passed_again:
    CAUGHT += 1
    print('CAUGHT   ' + label + '  [exit ' + str(faulted_status) + ' in ' + str(faulted_seconds) + ' s, printing "' + fault['Expect'] + '", & exit 0 in ' + str(clean_seconds) + ' s once taken out]', flush=True)
  else:
    PROBLEMS += 1
    print(('MISSED   ' if not caught else 'NO PASS  ') + label + '  [with the fault: exit ' + str(faulted_status) + ', ' + last_lines(faulted_output)[-400:] + '; taken out: exit ' + str(clean_status)
      + ('' if passed_again else ', ' + last_lines(clean_output)[-400:]) + ']', flush=True)
print('hrconvert2-plant-faults: %d faults, %d caught & passed again, %d not, %d skipped.' % (len(FAULTS), CAUGHT, PROBLEMS, SKIPPED), flush=True)
sys.exit(0 if PROBLEMS == 0 else 1)
# / -----------------------------------------------------------------------------------
