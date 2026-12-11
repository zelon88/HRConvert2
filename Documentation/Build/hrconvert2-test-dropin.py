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
# / v4.4.6.
# / This file tests a cumulative drop in, the archive a release of HRConvert2 is handed over as. It was the HRConvert2 chat's
# / drop in check, one per release, until v4.4.4, when Purple_Team NCR-0010 asked for it here.
# /
# / Usage:
# /   python3 Documentation/Build/hrconvert2-test-dropin.py --archive=FILE --base=FOLDER --release=FOLDER
# /   sudo python3 Documentation/Build/hrconvert2-test-dropin.py --archive=FILE --installed=FOLDER --hosted=FOLDER --expect-version=V
# /     [--restart="COMMAND"]
# /
# / Part 1, with --base & --release. The archive unpacked over a copy of the base, the release it was cut against, must leave
# /         exactly the release, but for Resources/config.php, which a drop in never holds. Every file it holds must differ from the
# /         base, or be new, so it carries nothing it did not change, & none may reach outside the folder it is unpacked into.
# / Part 2, with --installed & --hosted, as root. The upgrade an administrator makes, by the route INSTALLATION_INSTRUCTIONS gives:
# /         the archive unpacked into the installed Application folder with --touch, keeping config.php & leaving .github out, so
# /         every file it holds has the time it was unpacked & PHP reads it again, then --config --repair, -fp from /, a listener
# /         that is running restarted, & -v naming the version the release must be. --restart runs a command of the host's own
# /         once -fp has run, such as a web server's restart, which the route does not ask for. Until v4.4.6 it unpacked without
# /         --touch, ran --config --repair only where every command refused with 28000, & restarted the web server & never the
# /         listener, Purple_Team REL-HRConvert2-v4.4.4 finding 11.
# /         It changes the installation, because that is what it tests, so run it only on an installation kept for testing.
# /
# / It exits 0 when every check passed, 1 when any failed, & 2 when it could not start. The last line is the count.
# / It writes only a copy of the base, in a new folder of its own in /tmp, & in Part 2 the installation.
# /
# / Hardware Requirements ...
# / This application requires at least a Raspberry Pi Model B+ or greater.
# / This application will run on just about any x86 or x64 computer.
# /
# / Dependency Requirements ...
# / This file requires Python 3.9 or later & tar. Part 2 also requires root & an installation.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------
import filecmp, hashlib, os, re, shutil, subprocess, sys, tarfile, tempfile, time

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
OPTIONS = {'archive': '', 'base': '', 'release': '', 'installed': '', 'hosted': '', 'expect-version': '', 'restart': ''}
for argument in sys.argv[1:]:
  if argument in ('--help', '-h'):
    print_usage()
    sys.exit(0)
  name, separator, value = argument.lstrip('-').partition('=')
  if separator == '' or name not in OPTIONS:
    print('Unrecognized argument: ' + argument)
    print_usage()
    sys.exit(2)
  OPTIONS[name] = value
if not os.path.isfile(OPTIONS['archive']):
  print('Name the drop in with --archive=FILE.')
  sys.exit(2)
PART_ONE = OPTIONS['base'] != '' or OPTIONS['release'] != ''
PART_TWO = OPTIONS['installed'] != '' or OPTIONS['hosted'] != ''
if not PART_ONE and not PART_TWO:
  print('Name --base & --release for Part 1, or --installed, --hosted & --expect-version for Part 2.')
  sys.exit(2)
if PART_ONE and not (os.path.isdir(OPTIONS['base']) and os.path.isdir(OPTIONS['release'])):
  print('Part 1 needs both --base & --release, each a folder.')
  sys.exit(2)
if PART_TWO and (os.geteuid() != 0 or not os.path.isdir(OPTIONS['installed']) or not os.path.isfile(OPTIONS['hosted'] + '/convertCore.php') or not re.match(r'^\d+\.\d+\.\d+$', OPTIONS['expect-version'].lstrip('vV'))):
  print('Part 2 needs root, --installed naming the Application folder, --hosted naming the hosted installation & --expect-version.')
  sys.exit(2)
CONFIG = 'Resources/config.php'
CHECKS = FAILURES = 0
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Counts one check, & prints it where it failed.
def check(label, passed, detail=''):
  global CHECKS, FAILURES
  CHECKS += 1
  if passed is not True:
    FAILURES += 1
    print('FAIL  ' + label + (('  [' + str(detail).replace('\n', ' | ')[:700] + ']') if detail else ''), flush=True)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Lists every file under a folder, by its path inside it, leaving .git out.
def files_under(folder):
  found = set()
  for root, folders, files in os.walk(folder):
    folders[:] = [name for name in folders if name != '.git']
    for name in files: found.add(os.path.relpath(os.path.join(root, name), folder))
  return found
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives a file's SHA-256, or an empty string where it cannot be read.
def digest(path):
  try: return hashlib.sha256(open(path, 'rb').read()).hexdigest()
  except OSError: return ''
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 1. The archive over the base leaves the release.
def part_one(members):
  base, release = OPTIONS['base'], OPTIONS['release']
  names = [member.name[2:] if member.name.startswith('./') else member.name for member in members if member.isfile()]
  check('1.1 the archive holds no ' + CONFIG, CONFIG not in names)
  check('1.2 every member is a plain file or a folder, & none reaches outside the folder it is unpacked into',
    all((member.isfile() or member.isdir()) and not member.name.startswith('/') and '..' not in member.name.split('/') for member in members), [member.name for member in members if not (member.isfile() or member.isdir())][:5])
  unchanged = [name for name in names if os.path.isfile(os.path.join(base, name)) and digest(os.path.join(base, name)) == digest(os.path.join(release, name))]
  check('1.3 every file it holds differs from the base or is new', unchanged == [], unchanged[:10])
  copy = tempfile.mkdtemp(prefix='hrconvert2-dropin.')
  shutil.copytree(base, copy, dirs_exist_ok=True, ignore=shutil.ignore_patterns('.git'))
  unpacked = subprocess.run(['tar', '-xzf', OPTIONS['archive'], '-C', copy], capture_output=True, text=True)
  check('1.4 the archive unpacks over the base', unpacked.returncode == 0, unpacked.stderr)
  over, wanted = files_under(copy), files_under(release)
  missing = sorted(wanted - over)
  extra = sorted(over - wanted)
  different = sorted(name for name in wanted & over if name != CONFIG and not filecmp.cmp(os.path.join(copy, name), os.path.join(release, name), shallow=False))
  check('1.5 over the base it leaves every file the release has', missing == [], missing[:10])
  check('1.6 over the base it leaves no file the release does not have', extra == [], extra[:10])
  check('1.7 over the base every file is the release\'s, but for ' + CONFIG, different == [], different[:10])
  print('Part 1: ' + str(len(names)) + ' files in the archive. The base with the archive over it is in ' + copy + '.', flush=True)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs the installation's entry point as an operator types it. Gives the exit status & what it printed.
def hrc(*arguments, answer=None):
  done = subprocess.run(['php', 'convertCore.php'] + list(arguments), cwd=OPTIONS['hosted'], capture_output=True, text=True, timeout=7200, input=answer)
  return done.returncode, done.stdout + done.stderr
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 2. The upgrade an administrator makes.
def part_two(members):
  installed = OPTIONS['installed']
  version = OPTIONS['expect-version'].lstrip('vV')
  config_before = digest(os.path.join(installed, CONFIG))
  names = [member.name[2:] if member.name.startswith('./') else member.name for member in members if member.isfile() and member.name not in ('./' + CONFIG, CONFIG)]
  names = [name for name in names if name != '.github' and not name.startswith('.github/')]
  # / The time is taken a second early, because a file system may keep a file's time to the second.
  started = time.time() - 1
  unpacked = subprocess.run(['tar', '--touch', '-xzf', OPTIONS['archive'], '-C', installed, '--exclude=./' + CONFIG, '--exclude=' + CONFIG, '--exclude=./.github', '--exclude=.github'], capture_output=True, text=True)
  check('2.1 the archive unpacks into the installed Application folder, as INSTALLATION_INSTRUCTIONS unpacks it', unpacked.returncode == 0, unpacked.stderr)
  check('2.2 config.php is as it was', digest(os.path.join(installed, CONFIG)) == config_before and config_before != '')
  stale = [name for name in names if not os.path.isfile(os.path.join(installed, name)) or os.path.getmtime(os.path.join(installed, name)) < started]
  check('2.3 every file it holds has the time it was unpacked, so PHP reads it again', names != [] and stale == [], stale[:10])
  status, repaired = hrc('--config', '--repair', answer='YES\n')
  check('2.4 --config --repair finishes, as INSTALLATION_INSTRUCTIONS runs it after every drop in', status == 0, repaired[-500:])
  fixed = subprocess.run(['php', os.path.join(installed, 'convertCore.php'), '-fp'], cwd='/', capture_output=True, text=True, timeout=7200)
  check('2.5 -fp from / finishes', fixed.returncode == 0, fixed.stdout[-500:] + fixed.stderr[-300:])
  listening = shutil.which('systemctl') is not None and subprocess.run(['systemctl', 'is-active', '--quiet', 'hrconvert2-listener'], capture_output=True).returncode == 0
  if listening:
    restarted = subprocess.run(['systemctl', 'restart', 'hrconvert2-listener'], capture_output=True, text=True, timeout=600)
    check('2.6 the listener that is running restarts', restarted.returncode == 0, restarted.stdout[-300:] + restarted.stderr[-300:])
  else: print('No listener is running, so none was restarted.', flush=True)
  if OPTIONS['restart'] != '':
    restarted = subprocess.run(OPTIONS['restart'], shell=True, capture_output=True, text=True, timeout=600)
    check('2.7 the command given with --restart finishes', restarted.returncode == 0, restarted.stdout[-300:] + restarted.stderr[-300:])
  status, report = hrc('-v')
  check('2.8 -v names ' + version, status == 0 and re.search(r'^HRConvert2 ' + re.escape(version) + r'$', report, re.M) is not None, report[:300])
  check('2.9 -v raises nothing in PHP', re.search(r'PHP (Warning|Notice|Fatal error|Deprecated)', report) is None, report[-300:])
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / The run.
try:
  with tarfile.open(OPTIONS['archive'], 'r:gz') as archive: MEMBERS = archive.getmembers()
except (tarfile.TarError, OSError) as error:
  print('The archive could not be read: ' + str(error))
  sys.exit(2)
if PART_ONE: part_one(MEMBERS)
if PART_TWO: part_two(MEMBERS)
print('hrconvert2-test-dropin: %d checks, %d passed, %d failed.' % (CHECKS, CHECKS - FAILURES, FAILURES), flush=True)
sys.exit(0 if FAILURES == 0 else 1)
# / -----------------------------------------------------------------------------------
