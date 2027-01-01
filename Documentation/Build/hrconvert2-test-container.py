#!/usr/bin/env python3
# / -----------------------------------------------------------------------------------
# / Copyright Information ...
# / HRConvert2, Copyright on 12/30/2026 by Justin Grimes, www.github.com/zelon88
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
# / This file replaces containers as an administrator does & holds a Docker image to what README.md says of that: the settings, the
# / accounts, the files & the secrets on the volume are kept, & no visitor is let in that was not. It starts one that can build no
# / sandbox as well, which must refuse every conversion, & say why & how it is started. Purple_Team NCR-0098 & WO-0026.
# / A start where nothing is wrong must write no error, & start the listener only where the settings want one. Purple_Team NCR-0105.
# / The workflow in .github/workflows/docker-build.yml runs it on each architecture's image, before any image is published.
# /
# / Usage, from a checkout of the release the image was built from, as an account that may use Docker:
# /   python3 -I -B Documentation/Build/hrconvert2-test-container.py --image=IMAGE [--earlier=IMAGE] [--apparmor=PROFILE] [--keep]
# /
# /   --image=IMAGE        The image to test, as Docker names it.
# /   --earlier=IMAGE      An image of the last release, which fills the volumes this one is then started on, as zelon88/hrconvert2:v4.5.0.
# /                        Without it Parts 3 & 4 are left out, & that is said.
# /   --apparmor=PROFILE   The AppArmor profile to start a container under in the place of unconfined, on a host that restricts user
# /                        namespaces, as README.md says to on Ubuntu.
# /   --keep               Leaves the containers & volumes it made, & names them.
# /
# / Part 1 starts the image as Docker starts one, with no option, on a new volume. Part 2 starts it with the options README.md gives, which
# / are read out of README.md, with resource awareness on & again with it off. Part 3 has the earlier release fill a volume, closes that
# / server to visitors, & replaces its container with this image & again with this image. Part 4 is a volume whose settings an earlier
# / replacement had already reset, as v4.5.0's did. Part 5 mounts a config.php over the image's, as an administrator who keeps one on the
# / host does: one they changed, which is used & used again once it is edited, & one they did not, which is not.
# / Every container is asked over HTTP as a browser asks it, on a port of the loopback alone, & by docker exec as an administrator would.
# /
# / IT MAKES, STOPS & REMOVES ONLY CONTAINERS & VOLUMES IT NAMED ITSELF, each beginning hrc2-test- & a name of the run's own. It changes no
# / image & no setting of this machine. It takes about five minutes, & writes one file here, in a new folder in /tmp that goes with the run. A
# / container makes that file root's, as an administrator's own is, because the application installs nothing another account can change.
# / Run it on a machine that does nothing else. A container's listener refuses a conversion while the machine is busy, so one refused for that is asked
# / for again, for five minutes at most.
# /
# / It prints FAIL & the check for each that did not hold, & ends with the count. It exits 0 when every check passed, 1 when any did not, &
# / 2 when it could not start or could not go on. Where Docker cannot be used it says so, & that nothing was shown of a container.
# /
# / Hardware Requirements ...
# / See the application's README, where its requirements are kept & checked.
# /
# / Dependency Requirements ...
# / This file requires Python 3, Docker & the images named. It fetches neither.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------
import http.client, json, os, re, struct, subprocess, sys, tempfile, time, uuid, zlib

# / Where the application is served in the image, where its data is & where the installation keeps its settings.
SERVED = '/HRProprietary/HRConvert2/convertCore.php'
ENTRY_POINT = '/var/www/html' + SERVED
DATA = '/DATA/HRConvert2'
CONFIG = DATA + '/Application/Resources/config.php'
IMAGE_CONFIG = '/var/www/html/HRProprietary/HRConvert2/Resources/config.php'
# / The three settings that decide who may come in, & what an administrator who closed a server had them hold.
CLOSED = {'EnableAuthentication': True, 'AllowAnonymousVisitors': False, 'AllowRegistration': False}
RUN_NAME = 'hrc2-test-' + uuid.uuid4().hex[:8]
containers, volumes = [], []
checks = failures = 0

class CannotGoOn(Exception):
  pass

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
# / Counts one check, & prints it where it did not hold, with what was seen.
def check(name, held, seen=''):
  global checks, failures
  checks += 1
  if held: return
  failures += 1
  print('FAIL  ' + name + ('' if seen == '' else '  [' + str(seen)[:1500] + ']'))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs one docker command. Returns its exit status & what it wrote, both streams together. One that must succeed & did not ends the run.
def docker(*arguments, given=None, must=False):
  try: done = subprocess.run(('docker',) + arguments, input=given, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, timeout=600)
  except (OSError, subprocess.TimeoutExpired) as reason: raise CannotGoOn('docker ' + arguments[0] + ' could not be run: ' + str(reason) + '.')
  said = done.stdout.decode('utf-8', 'replace')
  if must and done.returncode != 0: raise CannotGoOn('docker ' + ' '.join(arguments[:2]) + ' failed. ' + said.strip()[-600:])
  return done.returncode, said
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs a command inside a container, as root, as docker exec does for an administrator.
def inside(container, *command, given=None, must=False):
  return docker('exec', *(('-i',) if given is not None else ()), container, *command, given=given, must=must)
def application(container, *arguments):
  return inside(container, 'php', ENTRY_POINT, *arguments)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Makes a volume with a name of this run's own, & one that holds what another holds.
def new_volume(what):
  name = RUN_NAME + '-' + what
  docker('volume', 'create', name, must=True)
  volumes.append(name)
  return name
def copy_of_volume(source, what, image):
  name = new_volume(what)
  helper = name + '-copying'
  containers.append(helper)
  docker('run', '--name', helper, '--entrypoint', '/bin/sh', '-v', source + ':/from:ro', '-v', name + ':/to', image, '-c', 'cp -a /from/. /to/', must=True)
  remove_container(helper)
  return name
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Removes a container or a volume this run made, by the name this run gave it, & nothing else.
# / A container of the image that is given no volume at its data location has one with no name, which --volumes takes with it. A named one stays.
def remove_container(name):
  if name in containers and name.startswith(RUN_NAME + '-') and docker('rm', '--force', '--volumes', name)[0] == 0: containers.remove(name)
def remove_volume(name):
  if name in volumes and name.startswith(RUN_NAME + '-') and docker('volume', 'rm', name)[0] == 0: volumes.remove(name)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Asks a container's web server for something. Returns the status & the body, or no status where nothing answered.
def ask(port, fields=(), file=None):
  body, headers, method = None, {}, 'GET'
  if fields or file:
    boundary, method, parts = uuid.uuid4().hex, 'POST', []
    for name, value in fields: parts.append(('Content-Disposition: form-data; name="' + name + '"\r\n\r\n' + value).encode('utf-8'))
    if file: parts.append(('Content-Disposition: form-data; name="file"; filename="' + file[0] + '"\r\nContent-Type: application/octet-stream\r\n\r\n').encode('utf-8') + file[1])
    body = b''.join(b'--' + boundary.encode() + b'\r\n' + part + b'\r\n' for part in parts) + b'--' + boundary.encode() + b'--\r\n'
    headers = {'Content-Type': 'multipart/form-data; boundary=' + boundary}
  connection = http.client.HTTPConnection('127.0.0.1', port, timeout=300)
  try:
    connection.request(method, SERVED + ('?noGui=1' if method == 'POST' else ''), body, headers)
    answer = connection.getresponse()
    return answer.status, answer.read().decode('utf-8', 'replace')
  except (OSError, http.client.HTTPException): return 0, ''
  finally: connection.close()
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says what a visitor who has signed in to nothing is shown: the page to upload on, the one to sign in on, or an error.
def shown(status, page):
  if "id='dropzone'" in page: return 'upload'
  if "data-hrc2-page='signin'" in page: return 'sign in'
  refused = re.search(r'HRConvert2-([0-9]+)', page)
  return 'refused, ' + refused.group(1) if refused else str(status) + ' ' + re.sub(r'<[^>]*>|\s+', ' ', page).strip()[:200]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Starts a container of an image on a volume, as docker run -d does, & waits until its page answers, five minutes at most.
# / Returns its name, its port & everything a visitor was shown from the first answer on. The port is one of the loopback's that is free.
def start(what, image, volume, options):
  name = RUN_NAME + '-' + what
  containers.append(name)
  docker('run', '-d', '--name', name, '-p', '127.0.0.1::80', '-v', volume + ':' + DATA, *options, image, must=True)
  return (name,) + answers_of(name, image)
# / Starts a container this run made again, as docker restart does. Returns its port, what a visitor was shown & what its log gained.
def start_again(name, image):
  before = len(docker('logs', name)[1])
  docker('restart', name, must=True)
  port, seen = answers_of(name, image)
  return port, seen, docker('logs', name)[1][before:]
def answers_of(name, image):
  seen, port, deadline = [], 0, time.monotonic() + 300
  while time.monotonic() < deadline:
    if docker('inspect', '--format', '{{.State.Running}}', name)[1].strip() != 'true': raise CannotGoOn('The container of ' + image + ' ended before it answered. ' + docker('logs', '--tail', '40', name)[1][-1500:])
    if port == 0:
      published = re.search(r':([0-9]+)\s*$', docker('port', name, '80/tcp')[1].strip().split('\n')[0])
      port = int(published.group(1)) if published else 0
    status, page = ask(port) if port else (0, '')
    if status:
      seen.append(shown(status, page))
      if len(seen) >= 3: return port, seen
    time.sleep(1)
  raise CannotGoOn('The container of ' + image + ' did not answer in five minutes. ' + docker('logs', '--tail', '40', name)[1][-1500:])
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Has PHP say what a config.php in a container sets, as the application is told it. Returns each setting by name.
def settings_of(container, path=CONFIG):
  reader = '(function ($settingsFile) { $CoreLoaded = TRUE; require $settingsFile; unset($settingsFile, $CoreLoaded); echo json_encode(get_defined_vars()); })($argv[1]);'
  said = inside(container, 'php', '-r', reader, '--', path, must=True)[1]
  try: settings = json.loads(said)
  except ValueError: raise CannotGoOn(path + ' in ' + container + ' could not be read. ' + said[:600])
  return {name: value for name, value in settings.items() if name != 'ConfigVersion'}
def bytes_of(container, path): return inside(container, 'cat', path)[1]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Changes the lines of an installation's config.php that set what is named, as an administrator does in an editor.
def set_lines(container, lines):
  text = bytes_of(container, CONFIG)
  for name, value in lines.items():
    text, changed = re.subn(r'(?m)^\$' + name + r' = [^\n]*;[^\n]*$', lambda found: '$' + name + ' = ' + value + ';', text)
    if changed != 1: raise CannotGoOn('config.php has no one line that sets $' + name + '.')
  inside(container, 'sh', '-c', 'cat > ' + CONFIG, given=text.encode('utf-8'), must=True)
  # / What serves the pages looks again at a file it has read only every two seconds.
  time.sleep(3)
  return text
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / What a volume holds that no replacement may change: the accounts, users' files, the workflows & the secrets, each by name with its bytes, its
# / account & its mode in one word. A page a visitor asks for adds a session of its own, so what is new is no change.
def kept_files(container):
  listing = inside(container, 'sh', '-c', 'cd ' + DATA + ' && for kept in Accounts Users Workflows Secrets Sessions *-secret.php; do [ -e "$kept" ] && find "$kept" -type f; done | while read -r name; do '
    + 'printf "%s %s %s\\n" "$(sha256sum < "$name" | cut -c1-64)" "$(stat -c %u:%g:%a "$name")" "$name"; done', must=True)[1]
  return {line.split(' ', 2)[2]: ' '.join(line.split(' ', 2)[:2]) for line in listing.split('\n') if line.count(' ') >= 2}
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / One small picture & one page of Markdown, which are converted by a tool no setting lets run without a sandbox & by one a setting does.
def picture():
  def chunk(kind, data): return struct.pack('>I', len(data)) + kind + data + struct.pack('>I', zlib.crc32(kind + data) & 0xffffffff)
  return b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', 8, 8, 8, 2, 0, 0, 0)) + chunk(b'IDAT', zlib.compress((b'\0' + b'\x20\x40\x80' * 8) * 8)) + chunk(b'IEND', b'')
UPLOADS = (('picture.png', picture()), ('words.md', b'# Heading\n\nWords.\n'))
REQUESTS = (('a picture as a webp', 'picture.png', 'Image', 'webp', 'made.webp'), ('Markdown as an rst', 'words.md', 'Markup', 'rst', 'made.rst'))
# / The log is that of what the web server was asked, because the listener's grows by itself. The file it is written to now comes last.
def log_of(container): return inside(container, 'sh', '-c', 'cat $(ls -tr ' + DATA + '/Logs/*_Web_*.txt)')[1]
def session_holds(container, name): return inside(container, 'sh', '-c', 'find ' + DATA + '/Sessions -type f -name ' + name)[1].strip() != ''
# / Opens the page as a visitor does, uploads both & asks for both conversions. Returns what the page was answered for each, what the log gained &
# / whether the file was made.
def convert_both(container, port):
  page = ask(port)[1]
  tokens = [re.search(r"name='" + name + r"' value='([0-9a-f]+)'", page) for name in ('Token1', 'Token2')]
  if not all(tokens): raise CannotGoOn('The page gave no session to convert in. ' + shown(0, page))
  session = [('Token1', tokens[0].group(1)), ('Token2', tokens[1].group(1))]
  results = []
  for name, contents in UPLOADS:
    answer = ask(port, session, (name, contents))[1]
    if not session_holds(container, name): raise CannotGoOn(name + ' could not be uploaded. ' + answer[:400])
  for label, source, family, extension, made in REQUESTS:
    # / Building an image, or pulling one, leaves the machine busy for a while, & what is refused for that alone says nothing of the image.
    is_refused_for_load, deadline = True, time.monotonic() + 300
    while is_refused_for_load:
      before = len(log_of(container))
      answer = ask(port, session + [('convertSelected', source), ('conversionFamily', family), ('extension', extension), ('userconvertfilename', 'made')])[1]
      gained = log_of(container)[before:]
      is_refused_for_load = 'the server is at its resource budget' in gained and time.monotonic() < deadline
      if is_refused_for_load: time.sleep(5)
    results.append((label, answer, gained, session_holds(container, made)))
  return results
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Whether what is said puts a refusal right as README.md does, by how the container is started, & whether it offers a setting instead.
def names_the_fix(text): return 'Start the container as README.md says' in text
def offers_a_setting(text): return re.search(r'Require ?Sandbox|\bconfig\.php\b|\bto FALSE\b', text) is not None
def line_of(report, label):
  found = re.search(r'(?m)^  ' + re.escape(label) + r' +(\S.*)$', report)
  return found.group(1) if found else ''
# / The errors a container's start wrote, & whether its listener runs, as the application itself says.
def errors_in(said): return [line for line in said.split('\n') if 'ERROR!!!' in line]
def listener_runs(container): return re.search(r'(?m)^ *Listener +RUNNING as process [0-9]+', application(container, '--status')[1]) is not None
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / The options README.md starts a container with, which is the one place that says what it needs, with the profile asked for in the place of unconfined.
def readme_options(apparmor):
  readme = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'README.md')
  try: command = re.search(r'(?ms)^docker run (.*?) zelon88/hrconvert2$', open(readme, encoding='utf-8').read())
  except OSError: command = None
  options = re.findall(r'--(?:security-opt|cap-add) \S+', command.group(1)) if command else []
  if options == []: raise CannotGoOn('README.md gives no docker run command to start a container as. Keep this file in its tree.')
  return [word for option in options for word in option.replace('apparmor=unconfined', 'apparmor=' + apparmor).split(' ')]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says which release an image holds, as far as its settings go, which is its version & both halves of its configuration template. -u to the release
# / a server has already puts no list back, & nor does a container of it.
def release_in(image):
  resources = '/var/www/html/HRProprietary/HRConvert2/Resources'
  return docker('run', '--rm', '--entrypoint', '/bin/sh', image, '-c', 'cd ' + resources + ' && sha256sum versionInfo.php Engine/config-template.php Contract/config-template.php', must=True)[1]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 1. No option & a new volume. The image's own settings are installed, & nothing that runs a tool is done.
def part_one(image):
  name, port, seen = start('plain', image, new_volume('plain'), ())
  shipped = settings_of(name)
  own_bytes = docker('run', '--rm', '--entrypoint', 'cat', image, IMAGE_CONFIG, must=True)[1]
  check('1.1 a volume that holds no config.php is given the image\'s, byte for byte', bytes_of(name, CONFIG) == own_bytes, 'the two differ')
  check('1.2 & is served as the image ships', set(seen) == {'sign in' if shipped['EnableAuthentication'] and not shipped['AllowAnonymousVisitors'] else 'upload'}, seen)
  report = application(name, '-v')[1]
  sandbox, required = line_of(report, 'Sandbox, Docker'), line_of(report, 'Sandbox required')
  check('1.3 -v says it can build no sandbox & names the one fix, how the container is started, & no setting', sandbox.startswith('FAILED') and names_the_fix(sandbox) and not offers_a_setting(sandbox), sandbox)
  refused_with = re.search(r'with error ((?:[0-9]+, )*[0-9]+)', required)
  numbers = refused_with.group(1).split(', ') if refused_with else []
  check('1.4 & that everything that runs a tool is refused, with the errors it is refused with', required.startswith('YES') and numbers != [], required)
  for index, (label, answer, gained, was_made) in enumerate(convert_both(name, port)):
    told = re.search(r'<hrc2-notice data-kind="no-sandbox-container" data-file="([0-9, ]+)"', answer)
    number = told.group(1) if told else ''
    errors = [line for line in gained.split('\n') if line.startswith('ERROR!!!') and 'HRConvert2-' + number + ',' in line]
    check('1.' + str(5 + index) + ' ' + label + ' is refused & nothing is made', not was_made, answer)
    check('1.' + str(5 + index) + 'a & its page is told a container can build no sandbox, with the error -v names', number in numbers, answer + ' ' + gained[-1200:])
    check('1.' + str(5 + index) + 'b & the log names that error & the one fix, & no setting', len(errors) == 1 and names_the_fix(errors[0]) and not offers_a_setting(gained), gained[-1400:])
  remove_container(name)
  return shipped, own_bytes
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 2. README.md's options. The same is converted, in a sandbox. Its start & the next, with resource awareness off, write no error.
def part_two(image, options):
  name, port, seen = start('options', image, new_volume('options'), options)
  said = docker('logs', name)[1]
  report = application(name, '-v')[1]
  sandbox, required = line_of(report, 'Sandbox, Docker'), line_of(report, 'Sandbox required')
  check('2.1 -v says the sandbox works in a container started as README.md says, & is required', sandbox == 'OK' and required == 'YES', sandbox + ' / ' + required)
  for index, (label, answer, gained, was_made) in enumerate(convert_both(name, port)):
    check('2.' + str(2 + index) + ' ' + label + ' is converted there', was_made and 'no-sandbox' not in answer, answer + ' ' + gained[-1200:])
  check('2.4 its start wrote no error', errors_in(said) == [], ' & '.join(errors_in(said)))
  check('2.5 & its log says that the listener is started, & it runs', 'Starting the resource listener.' in said and 'The listener did not start.' not in said and listener_runs(name), said[-900:])
  set_lines(name, {'EnableResourceAwareness': 'FALSE'})
  port, seen, said = start_again(name, image)
  check('2.6 with resource awareness off its start writes no error either', errors_in(said) == [], ' & '.join(errors_in(said)))
  check('2.7 & its log says that no listener will be started, & none is tried', 'No listener will be started.' in said and 'Starting the resource listener.' not in said and not listener_runs(name), said[-900:])
  remove_container(name)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 3. The earlier release's container is filled & closed as its administrator would, & replaced by this image, & by this image again.
def part_three(image, earlier, options, shipped):
  volume = new_volume('kept')
  name, port, seen = start('earlier', earlier, volume, options)
  earlier_settings = settings_of(name)
  print('The earlier image\'s own start wrote ' + (' & '.join(errors_in(docker('logs', name)[1])) or 'no error') + '.')
  page_session = re.search(r"name='Token1' value='([0-9]+)'.*?name='Token2' value='([0-9a-f]+)'", ask(port)[1], re.S)
  if not page_session: raise CannotGoOn('The earlier release gave no session to upload in.')
  ask(port, [('Token1', page_session.group(1)), ('Token2', page_session.group(2))], ('a-visitors.txt', b'A visitor\'s file.\n'))
  if application(name, '--account', '--add', 'grimes', 'admin@example.org')[0] != 0: raise CannotGoOn('The earlier release could add no account.')
  inside(name, 'sh', '-c', 'install -d -o www-data -g www-data -m 0700 ' + DATA + '/Users/a-user && printf "Their file.\\n" > ' + DATA + '/Users/a-user/theirs.txt && chown www-data:www-data ' + DATA + '/Users/a-user/theirs.txt', must=True)
  inside(name, 'sh', '-c', 'cp ' + DATA + '/Application/LICENSE ' + DATA + '/Workflows/ours.yaml', must=True)
  # / A list an administrator may shorten is one of the types of file a user may make.
  text = bytes_of(name, CONFIG)
  lists = [key for key, value in earlier_settings.items() if isinstance(value, list) and 'zip' in value and 'tar' in value and re.search(r'(?m)^\$' + key + r' = array\(.*\);$', text)]
  if lists == [] or 'DeleteThreshold' not in earlier_settings: raise CannotGoOn('The earlier release has no list or no setting this can change.')
  lines = {'EnableAuthentication': 'TRUE', 'AllowAnonymousVisitors': 'FALSE', 'AllowRegistration': 'FALSE', 'DeleteThreshold': '45', lists[0]: "array('zip', 'tar')"}
  own_text = set_lines(name, lines)
  application(name, '-fp')
  own = settings_of(name)
  held = kept_files(name)
  told = shown(*ask(port))
  check('3.1 the earlier release\'s server is closed to visitors, & holds an account, users\' files, a workflow & its secrets', told == 'sign in' and all(own[key] == value for key, value in CLOSED.items())
    and all(any(start_of in path for path in held) for start_of in ('Accounts/', 'Users/a-user/theirs.txt', 'a-visitors.txt', 'Workflows/ours.yaml', 'Secrets/')), told + ' ' + ' '.join(sorted(held))[:900])
  remove_container(name)
  reset_volume = copy_of_volume(volume, 'reset', earlier)

  # / The container is replaced. Every setting is kept, a list -u would put back is the new release's & is named, & what only one of the two has is as an update leaves it.
  name, port, seen = start('replaced', image, volume, options)
  said, now = docker('logs', name)[1], settings_of(name)
  put_back = [] if release_in(image) == release_in(earlier) else sorted(key for key in own if key in shipped and isinstance(own[key], list) and own[key] != shipped[key])
  expected = {key: (own[key] if key in own and key not in put_back else shipped[key]) for key in shipped}
  wrong = sorted(key for key in set(expected) | set(now) if expected.get(key) != now.get(key))
  named = re.search(r'(?m)^  Put back +.* (\$\S+(?:, \$\S+)*)$', said)
  check('3.2 the new image keeps every setting -u keeps', wrong == [], wrong)
  check('3.3 & puts back & names only the lists -u would', sorted(named.group(1).replace('$', '').split(', ')) == put_back if named else put_back == [], (named.group(0) if named else 'nothing named') + ' for ' + ' '.join(put_back))
  check('3.4 authentication is on, & registration & anonymous visits are off', all(now.get(key) == value for key, value in CLOSED.items()), {key: now.get(key) for key in CLOSED})
  check('3.5 & a visitor is asked to sign in, from its first answer on', set(seen) == {'sign in'}, seen)
  lost = sorted(path for path, value in held.items() if kept_files(name).get(path) != value)
  check('3.6 the account, the users\' files, the workflow & the secrets are as they were', lost == [], lost)
  # / What R5 asks of an installation the earlier release filled is that this stays as its config.php has it, & that -v says what it costs.
  required = line_of(application(name, '-v')[1], 'Sandbox required')
  check('3.7 --Require Sandbox On Docker-- stays as the volume had it, & where that is FALSE -v says what a tool without a sandbox reaches', now.get('RequireSandboxOnDocker') == own.get('RequireSandboxOnDocker')
    and (required.startswith('YES') if own.get('RequireSandboxOnDocker') else required.startswith('NO') and 'every user\'s files, its settings & data, & the network' in required), str(now.get('RequireSandboxOnDocker')) + ' ' + required)
  # / Its administrator changes a list in this release & the container is replaced by the image it was made from, as one that is updated every night is.
  own_text = set_lines(name, {lists[0]: "array('zip')", 'DeleteThreshold': '50'})
  held = kept_files(name)
  remove_container(name)
  name, port, seen = start('again', image, volume, options)
  said = docker('logs', name)[1]
  check('3.8 the same image again leaves config.php as its administrator left it, lists & all, byte for byte', bytes_of(name, CONFIG) == own_text and 'Put back' not in said, sorted(key for key, value in settings_of(name).items() if value != now.get(key)))
  check('3.9 & a visitor is still asked to sign in, from its first answer on', set(seen) == {'sign in'}, seen)
  lost = sorted(path for path, value in held.items() if kept_files(name).get(path) != value)
  check('3.10 & what the volume held is as it was', lost == [], lost)
  remove_container(name)
  return reset_volume, own, lines
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 4. A volume whose settings the earlier image already reset when it was replaced by itself, so the administrator's are only in Last-Installed-Version.
def part_four(image, earlier, options, volume, own):
  aside = DATA + '/Last-Installed-Version/Resources/config.php'
  name, port, seen = start('reset', earlier, volume, options)
  own_text, held = bytes_of(name, aside), kept_files(name)
  was_reset = settings_of(name).get('EnableAuthentication') is not True and settings_of(name, aside).get('EnableAuthentication') is True if inside(name, 'test', '-f', aside)[0] == 0 else False
  remove_container(name)
  if not was_reset:
    print('Part 4 is left out. The earlier image keeps a volume\'s settings itself, so none of its volumes holds a config.php that was put aside.')
    return
  print('The earlier image put its own config.php in the place of the administrator\'s, & then showed a visitor: ' + ', '.join(sorted(set(seen))) + '.')
  name, port, seen = start('found', image, volume, options)
  said = docker('logs', name)[1]
  copies = [path for path in inside(name, 'sh', '-c', 'ls ' + DATA + '/Engine/config-*.php')[1].split() if path.startswith(DATA + '/Engine/config-')]
  kept = [path for path in copies if bytes_of(name, path) == own_text]
  check('4.1 the first start keeps the config.php that was put aside on the volume, in Engine, byte for byte', len(copies) == 1 and kept == copies, ' '.join(copies) + ' ' + said[-900:])
  path = kept[0] if kept else DATA + '/Engine/none'
  check('4.2 & as root\'s alone', inside(name, 'stat', '-c', '%u:%g:%a', path)[1].strip() == '0:0:600', inside(name, 'stat', '-c', '%u:%g:%a', path)[1])
  check('4.3 & the container\'s log names it, & the settings it holds otherwise', 'is kept as ' + path + '.' in said and all('$' + key in said for key in ('EnableAuthentication', 'AllowAnonymousVisitors', 'AllowRegistration', 'DeleteThreshold')), said[-1500:])
  lost = sorted(path for path, value in held.items() if kept_files(name).get(path) != value)
  check('4.4 & what the volume held is as it was', lost == [], lost)
  # / It is put back as INSTALLATION_INSTRUCTIONS.txt says.
  inside(name, 'cp', path, CONFIG)
  repaired, fixed = application(name, '--config', '--repair', '-y'), application(name, '-fp')
  time.sleep(3)
  now, told = settings_of(name), shown(*ask(port))
  check('4.5 copied back as INSTALLATION_INSTRUCTIONS.txt says, it closes the server again', repaired[0] == 0 and fixed[0] == 0 and told == 'sign in' and all(now.get(key) == value for key, value in own.items() if key in now and not isinstance(value, list)), told + ' ' + repaired[1][-300:] + fixed[1][-300:])
  remove_container(name)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 5. A config.php mounted over the image's. One its administrator changed is theirs, & every new container uses it, as every release has. An edit to it
# / is used at the next start, & what it replaces on the volume is kept. One that is the image's own as it ships never replaces a volume's.
def part_five(image, options, own_bytes):
  with tempfile.TemporaryDirectory(prefix='hrc2-test-') as folder:
    os.chmod(folder, 0o755)
    def mounted(text, lines):
      for name, value in lines.items():
        text, changed = re.subn(r'(?m)^\$' + name + r' = [^\n]*;[^\n]*$', lambda found: '$' + name + ' = ' + value + ';', text)
        if changed != 1: raise CannotGoOn('The image\'s config.php has no one line that sets $' + name + '.')
      writer = RUN_NAME + '-writing'
      containers.append(writer)
      docker('run', '-i', '--name', writer, '--network', 'none', '--entrypoint', '/bin/sh', '-v', folder + ':/given', image, '-c', 'cat > /given/config.php && chown 0:0 /given/config.php && chmod 644 /given/config.php', given=text.encode('utf-8'), must=True)
      remove_container(writer)
    mount = ['-v', os.path.join(folder, 'config.php') + ':' + IMAGE_CONFIG + ':ro']
    closed = {'EnableAuthentication': 'TRUE', 'AllowAnonymousVisitors': 'FALSE', 'AllowRegistration': 'FALSE'}
    mounted(own_bytes, dict(closed, DeleteThreshold='45'))
    volume = new_volume('mounted')
    name, port, seen = start('mounted', image, volume, options + mount)
    now = settings_of(name)
    check('5.1 a config.php changed on the host & mounted over the image\'s is the one used, & a visitor is asked to sign in, from the first answer on', set(seen) == {'sign in'} and now.get('DeleteThreshold') == 45 and all(now.get(key) == value for key, value in CLOSED.items()),
      str(seen) + ' ' + str({key: now.get(key) for key in ('DeleteThreshold',) + tuple(CLOSED)}))
    # / Its administrator changes something in the container as well, which the next container is not given, because it is given the file on the host.
    set_lines(name, {'DeleteThreshold': '33'})
    own_text = bytes_of(name, CONFIG)
    remove_container(name)
    mounted(own_bytes, dict(closed, DeleteThreshold='50'))
    name, port, seen = start('mounted-new', image, volume, options + mount)
    said, now = docker('logs', name)[1], settings_of(name)
    check('5.2 edited on the host, it is used by the next container on the volume', set(seen) == {'sign in'} and now.get('DeleteThreshold') == 50, str(seen) + ' ' + str(now.get('DeleteThreshold')))
    kept = [path for path in inside(name, 'sh', '-c', 'ls ' + DATA + '/Engine/config-*.php')[1].split() if path.startswith(DATA + '/Engine/config-') and bytes_of(name, path) == own_text]
    check('5.3 & what was changed in the container is kept on the volume, & the log names the file & the setting', len(kept) == 1 and 'is kept as ' + kept[0] + '.' in said and '$DeleteThreshold' in said, ' '.join(kept) + ' ' + said[-900:])
    mounted(own_bytes, dict(closed, DeleteThreshold='55'))
    port, seen, said = start_again(name, image)
    now = settings_of(name)
    check('5.4 edited again, it is used once the same container is started again', set(seen) == {'sign in'} and now.get('DeleteThreshold') == 55, str(seen) + ' ' + str(now.get('DeleteThreshold')) + ' ' + said[-900:])
    port, seen, said = start_again(name, image)
    check('5.5 & a start after which nothing was edited changes nothing & says nothing of it', settings_of(name) == now and IMAGE_CONFIG not in said, said[-900:])
    remove_container(name)
    # / A volume whose administrator closed the server in its own config.php, & the image's own mounted over itself.
    volume = new_volume('unchanged')
    name, port, seen = start('unchanged', image, volume, options)
    own_text = set_lines(name, dict(closed, DeleteThreshold='44'))
    remove_container(name)
    mounted(own_bytes, {})
    name, port, seen = start('unchanged-new', image, volume, options + mount)
    said = docker('logs', name)[1]
    check('5.6 one that sets only what the image ships is not used: the volume\'s stays, byte for byte, & a visitor is asked to sign in, from the first answer on', set(seen) == {'sign in'} and bytes_of(name, CONFIG) == own_text and 'Not used' not in said,
      str(seen) + ' ' + said[-900:])
    remove_container(name)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / What was asked for, & the run.
image, earlier, apparmor, keep_all = '', '', 'unconfined', False
for argument in sys.argv[1:]:
  if argument in ('--help', '-h'):
    print_usage()
    sys.exit(0)
  option, separator, value = argument.partition('=')
  if option == '--image' and value: image = value
  elif option == '--earlier' and value: earlier = value
  elif option == '--apparmor' and value: apparmor = value
  elif argument == '--keep': keep_all = True
  else:
    print('Unrecognized argument: ' + argument)
    print_usage()
    sys.exit(2)
if image == '':
  print('Name an image to test.')
  print_usage()
  sys.exit(2)
exit_status = 2
try:
  options = readme_options(apparmor)
  if docker('version')[0] != 0: raise CannotGoOn('Docker cannot be used by this account here.')
  for wanted in filter(None, (image, earlier)):
    if docker('image', 'inspect', wanted)[0] != 0: raise CannotGoOn('Docker has no image ' + wanted + ' here. Build it or pull it first.')
  shipped, own_bytes = part_one(image)
  part_two(image, options)
  if earlier == '': print('Parts 3 & 4 are left out, because no earlier image was named. Nothing was shown of replacing a container.')
  else:
    reset_volume, own, lines = part_three(image, earlier, options, shipped)
    part_four(image, earlier, options, reset_volume, own)
  part_five(image, options, own_bytes)
  exit_status = 1 if failures else 0
except CannotGoOn as reason: print('STOPPED. ' + str(reason) + ('' if checks else ' No container was started, so nothing was shown of one.'))
finally:
  if keep_all: print('Left as asked: ' + ', '.join(containers + volumes))
  else:
    for made in list(containers): remove_container(made)
    for made in list(volumes): remove_volume(made)
    if containers or volumes: print('Could not be removed. Remove them by hand: ' + ', '.join(containers + volumes))
print('hrconvert2-test-container: ' + str(checks) + ' checks, ' + str(checks - failures) + ' passed, ' + str(failures) + ' failed.' + (' It did not finish.' if exit_status == 2 else ''))
sys.exit(exit_status)
# / -----------------------------------------------------------------------------------
