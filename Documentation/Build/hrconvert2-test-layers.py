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
# / This file lists every layer of a Docker image & says whether any holds the repository's own .git or .github, or a credential the build
# / used. Whoever pulls an image can read each of its layers, & what a later layer removes is still in the one that added it.
# / It says as well whether the web root holds the release's tree & nothing else, & whether the folder an image is built from holds a
# / credential before anything is built. Purple_Team NCR-0104.
# / The workflow in .github/workflows/docker-build.yml runs it on each architecture, before any image is published.
# /
# / Usage, from a checkout of the release the image was built from, as an account that may use Docker:
# /   python3 -I -B Documentation/Build/hrconvert2-test-layers.py [--tree=FOLDER] [--image=IMAGE] [--earlier=IMAGE]
# /
# /   --tree=FOLDER        The folder the image is built from. Without it that is the tree this file is in.
# /   --image=IMAGE        The image to test, as Docker names it. Without it only the folder is looked at, which needs no Docker.
# /   --earlier=IMAGE      An image that holds what this looks for, as zelon88/hrconvert2:v4.5.0, whose build left all three in it. It
# /                        shows that this finds them. Without it that is left out, & that is said.
# /   HRC2_BUILD_TOKEN     The token the build's checkout was made with, given in the environment, because anybody on a machine can read a
# /                        command line. It is looked for as it is & as a checkout writes it. Without it only what every such token
# /                        looks like is looked for, & that is said.
# /
# / Part 1 looks at the folder. Part 2 lists the image's layers & compares its web root with the folder. Part 3 lists the earlier image's.
# /
# / IT ONLY READS. It starts no container & writes no file. What it finds is named by its place, & no credential is ever printed.
# / Docker writes each image out once, & every byte of every file in it is searched, so an image of 8 GB takes a few minutes.
# /
# / It prints FAIL & the check for each that did not hold, & ends with the count. It exits 0 when every check passed, 1 when any did not, &
# / 2 when it could not start or could not go on. Where Docker cannot be used it says so, & that nothing was shown of an image.
# /
# / Hardware Requirements ...
# / See the application's README, where its requirements are kept & checked.
# /
# / Dependency Requirements ...
# / This file requires Python 3, & Docker & the images named where it is given one. It fetches neither.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------
import base64, hashlib, json, os, posixpath, re, subprocess, sys, tarfile, tempfile

# / Where the image keeps the release it installs at its first start, & where its data is, as an archive of a layer names them.
WEB_ROOT = 'var/www/html/HRProprietary/HRConvert2'
DATA = 'DATA/HRConvert2'
# / The two folders of a repository that no release needs.
MACHINERY = ('.git', '.github')
# / What the build puts in place itself. The rest of an image is the base's & the packages', which bring folders & examples of their own.
OWN_PLACES = ('var/www/', 'DATA/', 'root/', 'home/', 'tmp/', 'run/', 'srv/')
# / What the tokens a build may use look like, each with the words it starts with, which are searched for first because that is quicker.
# / One that follows a letter or a digit is part of a longer word, as a program's own names are where nothing stands between them.
# / The last is how a checkout of GitHub's own writes one into .git/config.
SHAPES = tuple((start, re.compile((rb'(?<![A-Za-z0-9_])' if start.endswith(b'_') else b'') + re.escape(start) + rest)) for start, rest in (
  *((b'gh' + kind + b'_', rb'[A-Za-z0-9_.-]{30,}') for kind in (b'p', b'o', b'u', b's', b'r')),
  (b'github' + b'_pat_', rb'[A-Za-z0-9_]{30,}'), (b'dckr' + b'_pat_', rb'[A-Za-z0-9_-]{20,}'),
  (base64.b64encode(b'x-access-token:'), rb'[A-Za-z0-9+/]{8,}')))
PRIVATE_KEY = re.compile(rb'-----BEGIN (?:[A-Z]+ )*PRIVATE KEY-----')
# / The secret an installation makes for itself. Every image's build makes one, & none may be left in the image.
INSTALL_SECRET = re.compile(re.escape(DATA) + r'/(?:Secrets/)?(?:[^/]*-)?secret\.php')
CHUNK = 1 << 22
OVERLAP = 4096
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
# / Every way the token given may be written in a file: as it is, & in base64 behind whatever stands before it, which moves its letters by none, one or
# / two places. What the bytes beside it change of the first & last letters is left off.
def forms_of(token):
  if token == b'': return ()
  forms = [token]
  for before in range(3):
    written = base64.b64encode(b'\0' * before + token).rstrip(b'=')
    forms.append(written[(0, 2, 3)[before]:len(written) - (1 if (before + len(token)) % 3 else 0)])
  return tuple(forms)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Reads a file to its end & says what credential it holds, in words that do not give it away, or nothing. Returns that & the sum of its bytes.
def search(reader, forms, keys_count):
  found, summed, kept = '', hashlib.sha256(), b''
  while True:
    read = reader.read(CHUNK)
    if not read: return found, summed.hexdigest()
    summed.update(read)
    if found == '':
      text = kept + read
      if any(form in text for form in forms): found = 'the token the checkout was made with'
      elif any(start in text and shape.search(text) for start, shape in SHAPES): found = 'what looks like a token'
      elif keys_count and b'PRIVATE KEY' in text and PRIVATE_KEY.search(text): found = 'a private key'
      kept = text[-OVERLAP:]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Reads the folder an image is built from. Returns the sum of each file by its path, those in .git & .github left out, & each credential by its place.
# / A link is named by where it leads, because Docker copies the link.
def read_tree(tree, forms):
  files, credentials = {}, []
  for folder, folders, names in os.walk(tree):
    inside = os.path.relpath(folder, tree).replace(os.sep, '/')
    for name in names + [name for name in folders if os.path.islink(os.path.join(folder, name))]:
      path, place = os.path.join(folder, name), name if inside == '.' else inside + '/' + name
      if os.path.islink(path): found, summed = '', 'a link to ' + os.readlink(path)
      elif os.path.isfile(path):
        with open(path, 'rb') as reader: found, summed = search(reader, forms, True)
      else: continue
      if found: credentials.append(place + ' holds ' + found)
      if place.split('/')[0] not in MACHINERY: files[place] = summed
  return files, sorted(credentials)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Reads one layer from the archive Docker wrote. Returns how many names it holds, the sum of each file of the web root, what it takes away of the layers
# / below it, each folder of the repository's own, each of a package's, & each credential. A name that begins .wh. stands for one it takes away.
def read_layer(archive, forms):
  layer = {'names': 0, 'files': {}, 'gone': [], 'emptied': [], 'machinery': set(), 'elsewhere': set(), 'credentials': []}
  for member in archive:
    path = posixpath.normpath('/' + member.name)[1:]
    if path == '': continue
    layer['names'] += 1
    folder, name = posixpath.split(path)
    if name == '.wh..wh..opq': layer['emptied'].append(folder)
    elif name.startswith('.wh.'): layer['gone'].append(posixpath.join(folder, name[4:]))
    else:
      is_own = path.startswith(OWN_PLACES) or '/' not in path
      words = path.split('/')
      for machinery in MACHINERY:
        if machinery in words:
          place = '/'.join(words[:words.index(machinery) + 1])
          layer['machinery' if is_own and posixpath.dirname(place) in (WEB_ROOT, DATA + '/Application') or is_own and machinery == '.git' else 'elsewhere'].add(place)
      found, summed = '', 'a link to ' + member.linkname if member.issym() or member.islnk() else 'a folder' if member.isdir() else 'neither a file nor a folder'
      if member.isfile():
        found, summed = search(archive.extractfile(member), forms, is_own)
        if INSTALL_SECRET.fullmatch(path): found = 'an installation\'s secret'
      if found: layer['credentials'].append((is_own or found.startswith('the token'), '/' + path + ' holds ' + found))
      if path.startswith(WEB_ROOT + '/') and not member.isdir(): layer['files'][path[len(WEB_ROOT) + 1:]] = summed
  return layer
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Has Docker write an image out & reads it as it comes, so nothing of it is kept on this machine's disk.
# / Returns its layers, from the lowest up, each with the command that made it, & the credentials in what Docker says of the image beside them.
# / An image names its layers in manifest.json, & what made each in the settings that names. A layer two steps share is in the archive once.
def read_image(image, forms):
  layers, links, texts = {}, {}, {}
  with tempfile.TemporaryFile() as said:
    saving = subprocess.Popen(('docker', 'save', image), stdout=subprocess.PIPE, stderr=said)
    try:
      with tarfile.open(fileobj=saving.stdout, mode='r|', bufsize=1 << 20) as saved:
        for member in saved:
          path = posixpath.normpath(member.name)
          if member.issym(): links[path] = posixpath.normpath(posixpath.join(posixpath.dirname(path), member.linkname))
          if not member.isfile() or member.size == 0: continue
          reader = saved.extractfile(member)
          if reader.peek(1)[:1] in (b'{', b'['): texts[path] = reader.read()
          elif path.endswith('/layer.tar') or path.startswith('blobs/'):
            with tarfile.open(fileobj=reader, mode='r|*', bufsize=1 << 20) as archive: layers[path] = read_layer(archive, forms)
    except (tarfile.TarError, OSError, EOFError) as reason: raise CannotGoOn('What Docker wrote of ' + image + ' could not be read: ' + str(reason) + '.')
    finally:
      saving.stdout.close()
      saving.wait()
    said.seek(0)
    if saving.returncode != 0: raise CannotGoOn('Docker could not write ' + image + ' out. ' + said.read().decode('utf-8', 'replace').strip()[-600:])
  try:
    manifest = json.loads(texts['manifest.json'])[0]
    settings = json.loads(texts[posixpath.normpath(manifest['Config'])])
    paths = [posixpath.normpath(path) for path in manifest['Layers']]
    ordered = [layers[links.get(path, path)] for path in paths]
  except (KeyError, IndexError, ValueError) as reason: raise CannotGoOn('Docker\'s own list of the layers of ' + image + ' could not be followed: ' + repr(reason) + '.')
  made_by = [str(step.get('created_by', '')) for step in settings.get('history', []) if not step.get('empty_layer')]
  if len(made_by) != len(ordered): made_by = [''] * len(ordered)
  beside = []
  for path, text in texts.items():
    if any(form in text for form in forms) or any(shape.search(text) for start, shape in SHAPES): beside.append(path + ', which Docker keeps beside the layers, holds a token')
  return [dict(layer, made_by=re.sub(r'\s+', ' ', made).strip()) for layer, made in zip(ordered, made_by)], beside
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Prints one line for each layer of an image, with what it holds that it must not. Returns those that hold a folder of the repository's & those that
# / hold a credential, each as a list of what was found.
def list_layers(image, layers):
  machinery, credentials, elsewhere = [], [], set()
  print(image + ' has ' + str(len(layers)) + ' layers, from the lowest up.')
  for index, layer in enumerate(layers):
    held = sorted('/' + place for place in layer['machinery']) + sorted(found for is_theirs, found in layer['credentials'] if is_theirs)
    machinery += sorted('/' + place + ' in layer ' + str(index + 1) for place in layer['machinery'])
    credentials += sorted(found + ', in layer ' + str(index + 1) for is_theirs, found in layer['credentials'] if is_theirs)
    elsewhere |= {'/' + place for place in layer['elsewhere']} | {found for is_theirs, found in layer['credentials'] if not is_theirs}
    print('  ' + str(index + 1).rjust(3) + str(layer['names']).rjust(8) + ' names  ' + ('HOLDS ' + ', '.join(held) if held else 'holds none') + '  ' + layer['made_by'][:110])
  # / A package may ship a .github of its own, & the release's copy of ScanCore holds the one ScanCore's source has.
  if elsewhere: print('  Not the repository\'s own, & left as they are: ' + ', '.join(sorted(elsewhere)[:12]) + (' & ' + str(len(elsewhere) - 12) + ' more' if len(elsewhere) > 12 else '') + '.')
  return machinery, credentials
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / What the web root holds once every layer is laid over the ones below it, each file by its path below it.
def web_root_of(layers):
  files = {}
  for layer in layers:
    for place in layer['emptied']: files = {path: summed for path, summed in files.items() if not (WEB_ROOT + '/' + path).startswith(place + '/')}
    for place in layer['gone']: files = {path: summed for path, summed in files.items() if not (WEB_ROOT + '/' + path + '/').startswith(place + '/')}
    files.update(layer['files'])
  return files
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 1. The folder an image is built from.
def part_one(tree, forms):
  files, credentials = read_tree(tree, forms)
  if not forms: print('No token was given in HRC2_BUILD_TOKEN, so only what looks like one was looked for.')
  check('1.1 the folder the image is built from holds no credential', credentials == [], ' & '.join(credentials))
  try: named = [line.strip() for line in open(os.path.join(tree, '.dockerignore'), encoding='utf-8').read().split('\n')]
  except OSError: named = []
  check('1.2 & its .dockerignore has Docker leave out .git & .github', all(name in named for name in MACHINERY) and not any(line.startswith('!') for line in named), named and 'it names ' + ', '.join(line for line in named if line and not line.startswith('#')) or 'there is none')
  return files
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 2. The image.
def part_two(image, tree_files, forms):
  layers, beside = read_image(image, forms)
  machinery, credentials = list_layers(image, layers)
  check('2.1 no layer holds .git or .github', machinery == [], ' & '.join(machinery))
  check('2.2 no layer holds a credential, & neither does what Docker keeps of the image beside them', credentials + beside == [], ' & '.join(credentials + beside))
  web_root = web_root_of(layers)
  missing, added = sorted(set(tree_files) - set(web_root)), sorted(set(web_root) - set(tree_files))
  changed = sorted(path for path in set(tree_files) & set(web_root) if tree_files[path] != web_root[path])
  check('2.3 the web root holds the ' + str(len(tree_files)) + ' files of the folder, .git & .github left out, each byte for byte', missing + changed == [], 'missing: ' + ', '.join(missing) + '; changed: ' + ', '.join(changed))
  check('2.4 & no other', added == [], ', '.join(added))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 3. The earlier image, which holds what is looked for. Without it, a pass above could mean that nothing was looked at.
def part_three(earlier):
  layers, beside = read_image(earlier, ())
  machinery, credentials = list_layers(earlier, layers)
  for name in MACHINERY: check('3.1 this finds ' + name + ' in the earlier image', any(found.startswith('/' + WEB_ROOT + '/' + name + ' ') for found in machinery), 'It was not found, so the image was not built from a checkout as it was, or this does not find it.')
  check('3.2 & the token its checkout left in .git', any(found.startswith('/' + WEB_ROOT + '/.git/config holds what looks like a token') for found in credentials), 'It was not found.')
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / What was asked for, & the run.
tree, image, earlier = os.path.normpath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..')), '', ''
for argument in sys.argv[1:]:
  if argument in ('--help', '-h'):
    print_usage()
    sys.exit(0)
  option, separator, value = argument.partition('=')
  if option == '--tree' and value: tree = value
  elif option == '--image' and value: image = value
  elif option == '--earlier' and value: earlier = value
  else:
    print('Unrecognized argument: ' + argument)
    print_usage()
    sys.exit(2)
exit_status = 2
try:
  if not os.path.isfile(os.path.join(tree, 'convertCore.php')): raise CannotGoOn(tree + ' is not a release\'s tree.')
  forms = forms_of(os.environ.get('HRC2_BUILD_TOKEN', '').encode('utf-8'))
  tree_files = part_one(tree, forms)
  if image or earlier:
    for wanted in filter(None, (image, earlier)):
      try: asked = subprocess.run(('docker', 'image', 'inspect', wanted), stdout=subprocess.DEVNULL, stderr=subprocess.PIPE, timeout=120)
      except (OSError, subprocess.TimeoutExpired) as reason: raise CannotGoOn('Docker cannot be used by this account here, so nothing was shown of an image. ' + str(reason))
      if asked.returncode != 0: raise CannotGoOn('Docker has no image ' + wanted + ' for this account here, so nothing was shown of one. ' + asked.stderr.decode('utf-8', 'replace').strip()[-300:])
  if image: part_two(image, tree_files, forms)
  else: print('Part 2 is left out, because no image was named. Nothing was shown of one.')
  if earlier: part_three(earlier)
  else: print('Part 3 is left out, because no earlier image was named.')
  exit_status = 1 if failures else 0
except CannotGoOn as reason: print('STOPPED. ' + str(reason))
print('hrconvert2-test-layers: ' + str(checks) + ' checks, ' + str(checks - failures) + ' passed, ' + str(failures) + ' failed.' + (' It did not finish.' if exit_status == 2 else ''))
sys.exit(exit_status)
# / -----------------------------------------------------------------------------------
