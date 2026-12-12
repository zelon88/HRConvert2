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
# / This file tests an installed HRConvert2 end to end: its command line as an operator types it, & its page & conversions over
# / HTTP as a browser sends them. It was the HRConvert2 chat's end to end runner, one per release, until v4.4.4, when Purple_Team
# / NCR-0010 asked for it here, & it holds what every release is checked for.
# /
# / Usage, as root, on the machine the installation is on:
# /   sudo python3 Documentation/Build/hrconvert2-test-e2e.py --expect-version=4.4.6 [--url=URL] [--hosted=FOLDER] [--data=FOLDER] [--parts=1,2]
# /
# /   --expect-version=V  The version -v must name. Required, so a run is never held to whatever happens to be installed.
# /   --url=URL           The installation's page. http://localhost/HRProprietary/HRConvert2/convertCore.php by default.
# /   --hosted=FOLDER     The hosted installation, where convertCore.php is run. /var/www/html/HRProprietary/HRConvert2 by default.
# /   --data=FOLDER       The data location, where a conversion's output is found. /DATA/HRConvert2 by default.
# /   --parts=LIST        Runs only the parts named.
# /
# / Part 1  The command line. -v names the version & counts its failures truly, -h is one table by section & --help-all adds every
# /         option of --setup, --config & --pipeline, an option typed alone names its command, & --pipeline verifies every pin.
# / Part 2  Over HTTP. The page gives a session & the headers accounts call for, & a file of each kind this installation can
# /         convert is uploaded & converted as the page does it: a subtitle, a sound, a picture, a document & a model by each of the
# /         Model pipeline's routes through trimesh, from v4.4.6: an obj to stl, Assimp then trimesh, an stl to ply, trimesh alone, &
# /         an off to glb, trimesh then Assimp. A kind whose tools -v does not report ready is said to be skipped, & counts as no check.
# /
# / It writes only the files it uploads, in a new folder of its own in /tmp, & what the installation makes of them in a session of
# / its own, which the installation's sweep takes away. It changes no setting & no file of the installation.
# / It exits 0 when every check passed, 1 when any failed, & 2 when it could not start. The last line is the count.
# /
# / Hardware Requirements ...
# / This application requires at least a Raspberry Pi Model B+ or greater.
# / This application will run on just about any x86 or x64 computer.
# /
# / Dependency Requirements ...
# / This file requires Python 3.9 or later & curl, root, & an installation served by a web server on this machine.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------
import glob, math, os, re, struct, subprocess, sys, tempfile, time, wave, zlib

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
URL = 'http://localhost/HRProprietary/HRConvert2/convertCore.php'
HOSTED = '/var/www/html/HRProprietary/HRConvert2'
DATA = '/DATA/HRConvert2'
EXPECTED_VERSION = ''
PARTS = ['1', '2']
for argument in sys.argv[1:]:
  if argument in ('--help', '-h'):
    print_usage()
    sys.exit(0)
  elif argument.startswith('--url='): URL = argument[6:]
  elif argument.startswith('--hosted='): HOSTED = argument[9:].rstrip('/')
  elif argument.startswith('--data='): DATA = argument[7:].rstrip('/')
  elif argument.startswith('--expect-version='): EXPECTED_VERSION = argument[17:].lstrip('vV')
  elif argument.startswith('--parts='): PARTS = [part.strip() for part in argument[8:].split(',') if part.strip()]
  else:
    print('Unrecognized argument: ' + argument)
    print_usage()
    sys.exit(2)
if EXPECTED_VERSION == '' or not re.match(r'^\d+\.\d+\.\d+$', EXPECTED_VERSION):
  print('Name the version -v must report, as --expect-version=4.4.4.')
  sys.exit(2)
if os.geteuid() != 0:
  print('Run this as root. It runs the installation\'s commands as an operator does, & finds what a conversion wrote.')
  sys.exit(2)
if not os.path.isfile(HOSTED + '/convertCore.php'):
  print('No installation at ' + HOSTED + '. Name it with --hosted=FOLDER.')
  sys.exit(2)
WORK = tempfile.mkdtemp(prefix='hrconvert2-e2e.')
RUN = 'e2e' + time.strftime('%H%M%S')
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
# / Runs the installation's entry point as an operator types it, from the hosted folder. Gives the exit status & what it printed.
def hrc(*arguments, answer=None):
  done = subprocess.run(['php', 'convertCore.php'] + list(arguments), cwd=HOSTED, capture_output=True, text=True, timeout=1800, input=answer)
  return done.returncode, done.stdout + done.stderr
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says whether PHP complained in what a command printed.
def php_complained(text):
  return re.search(r'PHP (Warning|Notice|Fatal error|Deprecated|Parse error)|^(Warning|Notice|Fatal error|Deprecated): ', text, re.M) is not None
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Sends a request with curl, which the page is built for, & gives the body & the headers.
def curl(arguments, headers=False):
  command = ['curl', '-s', '-S', '--max-time', '900', '--noproxy', '*']
  if headers: command += ['-D', '-']
  done = subprocess.run(command + arguments, capture_output=True)
  return done.stdout.decode('utf-8', 'replace') + done.stderr.decode('utf-8', 'replace')
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Opens a session as a browser does. Gives Token1 & Token2, or two empty strings.
def new_session():
  page = curl([URL])
  first = re.search(r"name='Token1' value='(\d{18})'", page)
  second = re.search(r"name='Token2' value='([0-9a-f]{64})'", page)
  return (first.group(1) if first else '', second.group(1) if second else '')
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Finds what a conversion wrote, by the name it was asked to give it, in either data location.
def outputs_named(file_name):
  found = glob.glob(DATA + '/Sessions/**/' + glob.escape(file_name), recursive=True) + glob.glob(HOSTED + '/DATA/**/' + glob.escape(file_name), recursive=True)
  return [path for path in found if os.path.isfile(path) and os.path.getsize(path) > 0]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Uploads a file & converts it as the page does. Gives what was written, newest first.
def convert(tokens, path, family, extension):
  name = os.path.basename(path)
  output_base = RUN + '-' + os.path.splitext(name)[0]
  curl(['-F', 'Token1=' + tokens[0], '-F', 'Token2=' + tokens[1], '-F', 'file=@' + path + ';filename=' + name, URL])
  curl(['--data-urlencode', 'Token1=' + tokens[0], '--data-urlencode', 'Token2=' + tokens[1], '--data-urlencode', 'convertSelected=' + name,
    '--data-urlencode', 'conversionFamily=' + family, '--data-urlencode', 'extension=' + extension, '--data-urlencode', 'userconvertfilename=' + output_base, URL])
  return sorted(outputs_named(output_base + '.' + extension), key=os.path.getmtime, reverse=True)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Writes the sound files each kind of conversion starts from, made here so nothing is fetched.
def write_inputs():
  inputs = {}
  inputs['subtitle'] = os.path.join(WORK, 'e2e.srt')
  open(inputs['subtitle'], 'w').write('1\n00:00:00,000 --> 00:00:01,000\nHello there.\n\n2\n00:00:01,500 --> 00:00:02,500\nGoodbye.\n')
  inputs['sound'] = os.path.join(WORK, 'e2e.wav')
  sound = wave.open(inputs['sound'], 'wb')
  sound.setnchannels(1)
  sound.setsampwidth(2)
  sound.setframerate(8000)
  sound.writeframes(b''.join(struct.pack('<h', int(8000 * math.sin(index / 10))) for index in range(8000)))
  sound.close()
  inputs['picture'] = os.path.join(WORK, 'e2e.png')
  rows = b''.join(b'\x00' + b''.join(bytes((x * 8 % 256, y * 8 % 256, 128)) for x in range(32)) for y in range(32))
  def chunk(kind, body): return struct.pack('>I', len(body)) + kind + body + struct.pack('>I', zlib.crc32(kind + body) & 0xffffffff)
  open(inputs['picture'], 'wb').write(b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', 32, 32, 8, 2, 0, 0, 0)) + chunk(b'IDAT', zlib.compress(rows)) + chunk(b'IEND', b''))
  inputs['document'] = os.path.join(WORK, 'e2e.txt')
  open(inputs['document'], 'w').write('HRConvert2 end to end.\nA document of two lines.\n')
  inputs['model'] = os.path.join(WORK, 'e2e.obj')
  open(inputs['model'], 'w').write('v 0 0 0\nv 1 0 0\nv 0 1 0\nv 0 0 1\nf 1 2 3\nf 1 2 4\nf 1 3 4\nf 2 3 4\n')
  # / The same four sided solid as an stl & as an off, for the Model pipeline's routes that trimesh reads, from v4.4.6.
  corners = [(0, 0, 0), (1, 0, 0), (0, 1, 0), (0, 0, 1)]
  faces = [(0, 2, 1), (0, 1, 3), (0, 3, 2), (1, 2, 3)]
  inputs['model in stl'] = os.path.join(WORK, 'e2e-model.stl')
  facets = ''.join('facet normal 0 0 0\nouter loop\n' + ''.join('vertex %d %d %d\n' % corners[corner] for corner in face) + 'endloop\nendfacet\n' for face in faces)
  open(inputs['model in stl'], 'w').write('solid e2e\n' + facets + 'endsolid e2e\n')
  inputs['model in off'] = os.path.join(WORK, 'e2e-mesh.off')
  open(inputs['model in off'], 'w').write('OFF\n4 4 0\n' + ''.join('%d %d %d\n' % corner for corner in corners) + ''.join('3 %d %d %d\n' % face for face in faces))
  return inputs
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 1. The command line.
def part_one():
  status, report = hrc('-v')
  check('1.1 -v exits 0 & names ' + EXPECTED_VERSION, status == 0 and re.search(r'^HRConvert2 ' + re.escape(EXPECTED_VERSION) + r'$', report, re.M) is not None, report[:300])
  counted = re.search(r'^(\d+) check\(s\) failed\.', report, re.M)
  failed_lines = len([line for line in report.splitlines() if 'FAILED' in line])
  check('1.2 -v counts exactly the lines that say FAILED', (counted is None and failed_lines == 0) or (counted is not None and int(counted.group(1)) == failed_lines), (counted.group(0) if counted else 'no count', failed_lines))
  check('1.3 -v raises nothing in PHP', not php_complained(report), report[-400:])
  status, short_help = hrc('-h')
  sections = ['Usage', 'Information', 'Installation', 'Updates', 'Sessions', 'Listener', 'Accounts', 'Pipelines & workflows', 'Development', 'Notes', 'Documentation']
  positions = [short_help.find('\n' + section + '\n') for section in sections]
  check('1.4 -h is one table by section, in order', status == 0 and -1 not in positions and positions == sorted(positions), list(zip(sections, positions)))
  check('1.5 -h names --help-all & --pipeline', '  --help-all ' in short_help and '  --pipeline ' in short_help and '--help-all   Lists every option of every command.' in short_help, short_help[:400])
  check('1.6 -h keeps -c, -u & -k\'s targets beneath their commands', all(row in short_help for row in ['    -c=now ', '    -u=latest ', '    -k <worker-id> ']), short_help[:200])
  check('1.7 -h raises nothing in PHP', not php_complained(short_help), short_help[-300:])
  status, every_option = hrc('--help-all')
  short_rows = [line for line in short_help.splitlines() if line.startswith('  ') and 'Lists every option of every command' not in line]
  check('1.8 --help-all exits 0 & holds every row -h does', status == 0 and all(row in every_option for row in short_rows), [row for row in short_rows if row not in every_option][:5])
  for option in ['    --check-depends ', '    --install-depends ', '    --uninstall-depends ', '    --repair ', '    --view ', '    --reset-all-defaults ', '    --list ', '    --verify ']:
    check('1.9 --help-all lists ' + option.strip() + ' beneath its command', option in every_option)
  check('1.10 --help-all raises nothing in PHP', not php_complained(every_option), every_option[-300:])
  status, alone = hrc('--check-depends')
  check('1.11 --check-depends typed alone names --setup as its command', status != 0 and '--check-depends is an option of --setup, not a command of its own.' in alone, alone[:300])
  status, unknown = hrc('--pipeline', '--no-such-option')
  check('1.12 --pipeline with an option it does not know exits 2 & lists its options', status == 2 and all(('  ' + option + ' ') in unknown for option in ['--list', '--describe <Name>', '--verify', '--check-depends']), unknown[:400])
  status, verified = hrc('--pipeline', '--verify')
  check('1.13 --pipeline --verify finds every pinned pipeline loaded', status == 0 and not php_complained(verified), verified[-400:])
  status, setup_options = hrc('--setup')
  check('1.14 --setup on its own lists its options from the same rows --help-all does', status == 0 and '  --check-depends             Report the state of every dependency & approval.' in setup_options
    and '  --check-depends             Report the state of every dependency & approval.' in every_option.replace('    --check-depends           ', '  --check-depends             '), setup_options[:300])
  return report
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says whether -v reports what a kind of conversion needs as ready, from the line that names it. A line -v does not print is not.
# / A dependency's line must say OK, & a subsystem's must say READY.
def reported_ready(report, label):
  for line in report.splitlines():
    if not line.startswith('  ' + label + ' '): continue
    status = line[len('  ' + label):].strip()
    return status.startswith('OK') or status == 'READY'
  return False
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 2. Over HTTP.
def part_two(report):
  page = curl([URL], headers=True)
  tokens = new_session()
  check('2.1 the page answers & gives a session', page.startswith('HTTP/') and ' 200' in page.splitlines()[0] and tokens[0] != '' and tokens[1] != '', page[:200])
  accounts_on = 'hrc2SignInLink' in page
  check('2.2 the page is sent Cross-Origin-Opener-Policy: same-origin', re.search(r'^Cross-Origin-Opener-Policy: same-origin\r?$', page, re.M | re.I) is not None)
  framing = re.search(r"^Content-Security-Policy: frame-ancestors 'self'\r?$", page, re.M | re.I) is not None and re.search(r'^X-Frame-Options: SAMEORIGIN\r?$', page, re.M | re.I) is not None
  if accounts_on: check('2.3 with accounts on, the page is sent frame-ancestors \'self\' & X-Frame-Options: SAMEORIGIN', framing)
  else: check('2.3 with accounts off, the page is sent neither framing header', re.search(r'frame-ancestors|X-Frame-Options', page, re.I) is None)
  check('2.4 the page raises nothing in PHP', not php_complained(page), page[-300:])
  inputs = write_inputs()
  kinds = [('subtitle', 'Subtitle', 'vtt', 'FFMPEG, media & streams', lambda path: open(path, encoding='utf-8', errors='replace').read().startswith('WEBVTT')),
    ('sound', 'Audio', 'mp3', 'FFMPEG, media & streams', lambda path: open(path, 'rb').read(3) == b'ID3' or open(path, 'rb').read(1) == b'\xff'),
    ('picture', 'Image', 'jpg', 'ImageMagick, images', lambda path: open(path, 'rb').read(3) == b'\xff\xd8\xff'),
    ('document', 'Document', 'pdf', 'LibreOffice, documents', lambda path: open(path, 'rb').read(5) == b'%PDF-'),
    ('model', 'Model', 'stl', '3D models', lambda path: os.path.getsize(path) > 84),
    ('model in stl', 'Model', 'ply', '3D models', lambda path: open(path, 'rb').read(4) == b'ply\n'),
    ('model in off', 'Model', 'glb', '3D models', lambda path: open(path, 'rb').read(4) == b'glTF')]
  for kind, family, extension, needed, looks_right in kinds:
    if not reported_ready(report, needed):
      print('SKIP  2.5 a ' + kind + ': -v does not report ' + needed + ' ready on this installation.', flush=True)
      continue
    made = convert(tokens, inputs[kind], family, extension)
    check('2.5 a ' + kind + ' converts over HTTP to ' + extension + ', & what it wrote is ' + extension, made != [] and looks_right(made[0]), made[:1])
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / The run.
version_report = ''
if '1' in PARTS: version_report = part_one()
else: version_report = hrc('-v')[1]
if '2' in PARTS: part_two(version_report)
print('hrconvert2-test-e2e: %d checks, %d passed, %d failed.' % (CHECKS, CHECKS - FAILURES, FAILURES), flush=True)
print('Its uploads are in ' + WORK + '.', flush=True)
sys.exit(0 if FAILURES == 0 else 1)
# / -----------------------------------------------------------------------------------
