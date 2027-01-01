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
# / This file tests an installed HRConvert2 end to end: its command line as an operator types it, & its page & conversions over
# / HTTP as a browser sends them. It was the HRConvert2 chat's end to end runner, one per release, until v4.4.4, when Purple_Team
# / NCR-0010 asked for it here, & it holds what every release is checked for.
# /
# / Usage, as root, on the machine the installation is on:
# /   sudo python3 Documentation/Build/hrconvert2-test-e2e.py --expect-version=4.5.1 [--url=URL] [--hosted=FOLDER] [--data=FOLDER] [--parts=1,2,3,4,5,6,7,8,10,11] [--every-scan]
# /
# /   --expect-version=V  The version -v must name. Required, so a run is never held to whatever happens to be installed.
# /   --url=URL           The installation's page. http://localhost/HRProprietary/HRConvert2/convertCore.php by default.
# /   --hosted=FOLDER     The hosted installation, where convertCore.php is run. /var/www/html/HRProprietary/HRConvert2 by default.
# /   --data=FOLDER       The data location, where a conversion's output is found. /DATA/HRConvert2 by default.
# /   --parts=LIST        Runs only the parts named.
# /   --every-scan        Has Part 10 run every workflow on every group of files with every scanner. Without it, it does that with ScanCore alone, &
# /                       runs each group once with each other scanner, because ClamAV reads its signatures again for every file.
# /
# / Part 1  The command line. -v names the version & counts its failures truly, -h is one table by section & --help-all adds every
# /         option of --setup, --config & --pipeline, an option typed alone names its command, & --pipeline verifies every pin.
# / Part 2  Over HTTP. The page gives a session & the headers accounts call for, & a file of each kind this installation can
# /         convert is uploaded & converted as the page does it: a subtitle, a sound, a picture, a document & a model by each of the
# /         Model pipeline's routes through trimesh, from v4.4.6: an obj to stl, Assimp then trimesh, an stl to ply, trimesh alone, &
# /         an off to glb, trimesh then Assimp. From v4.4.9 each model is held to the Model pipeline's own route, & a reply that tells
# /         the page of a second choice fails it. A kind whose tools -v does not report ready is said to be skipped, & counts as no check.
# / Part 3  Blender, from v4.4.8, over HTTP as Part 2. The ModelBlender pipeline reads an x3d, a wrl, a 3ds & a dxf, writes a blend
# /         & a dxf, & keeps a moving glb's animation in the fbx it writes & that fbx's in the gltf it writes, with the gltf's buffer
# /         beside it. A blend is refused as an input, the one Blender wrote & one whose own script would mark the scene, & Blender's
# /         own program refuses one before it opens it. The Preview operation draws a model with each renderer in each format, &
# /         draws nothing of a model the gate refuses. The gate refuses a gltf whose picture is a data uri that is not base64, & leaves
# /         out of an obj a material library named as the obj itself, after a space or after another byte Blender takes for one.
# /         Blender's own program reads an x3d whose picture is a gif & runs no shell for it. Where NumPy is not usable, an fbx is
# /         refused with NumPy's own errors, 9102 & 9208, & the checks that need NumPy are said to be skipped, as those are where it is.
# /         From v4.4.9, the Preview program turns Freestyle off on a scene that has it on, & the blender profile hands Blender an empty
# /         PYTHONPATH & PYTHONNOUSERSITE 1. An stl the Model pipeline reads no face from converts to glb by Blender, its second choice,
# /         & the reply tells the page so, & an stl the Model pipeline converts is converted by it, & the reply tells the page nothing.
# /         NumPy's version command, as the manifest holds it, exits 1 where Blender cannot import it, & says why.
# /         A check whose formats the installation's config.php does not offer, or whose pipeline -v says is not offered, is said to
# /         be skipped. Blender is skipped where -v does not report it ready, & each check that needs this machine's blender where
# /         there is none.
# / Part 4  A PDF's pages, from v4.4.9, over HTTP as Part 2, with the installation's own ImageMagick, which it names. OCR gives a
# /         scan of 3 pages & one of 11 every page, each once & in order, by the automatic & the advanced method, & a PDF of 3 pages
# /         gives 3 pictures as a tif, a tiff, a gif, a webp & an ico. Two scans in one request each give their own pages, as long
# /         as each other, the shorter first & the longer first, & a second scan of a name the session read before gives its own,
# /         with fewer pages than the first & with more. PDFs of 127, 128 & 130 pages give every page by OCR. One of 60 gives every
# /         page as a gif & one of 100 as a tif, & the three longer ones every page as either, or none & error 8005, by the memory an
# /         image is allowed & the ImageMagick there is, & a line says which. One of 1001 is refused by OCR before a page is drawn.
# /         A picture of 48 megapixels gives a jpg, & a png that is whole, or none & error 8000 or 8007, never one left black. A gif of
# /         pages of text shows each page alone, drawn as a viewer draws it, & held to the PDF's own tif. A gif & a webp of a PDF whose
# /         second page is larger than its first have room for it, & the gif shows the words in its far corner. A gif of 100 pictures
# /         that hold only what changes on a canvas of 2000 by 2000, & a PDF of 101 pages whose first, or last, is far larger than
# /         the rest, each give a webp of every picture, or none & the user is told, & take no more memory than half again what an
# /         image is allowed. A PDF of 201 pages is not begun as a webp, & 8008 says so, & gives a tif of every page, or none & 8005.
# /         Every page of every PDF it writes says its document & its number, & no two are alike, but one blank page, which costs a
# /         scan nothing. The pictures in a gif & a tif are read & held to their own pages, & those in a webp & an ico are counted.
# /         Purple_Team HOLD-0008. It is skipped where -v does not report ImageMagick, Tesseract, Ghostscript & PDFInfo ready, or OCR
# /         & Image are not offered. Each PDF & picture is written here, & nothing is fetched.
# / Part 5  Archives, from v4.4.9, over HTTP as Part 2. A zip gives an iso_mbr-boot & an iso_gpt-boot image whose boot file says where the
# /         image begins, which mkisofs writes in it as it makes the image & without which it does not boot, & the second begins as a
# /         disk does too. Purple_Team NCR-0062. So does a zip that brings its own boot file, held read only. No image is booted. A tar
# /         that holds one file under two names is extracted, & each of the two converts. Each of the four UEFI kinds is refused of a zip
# /         that brings no loader, & the user is told, & is made of the loader a zip brings, as is the UEFI half of an iso_gpt-boot. The
# /         loader is made up, so that shows what the image starts from & not that it starts. It is skipped where -v does not report 7-Zip
# /         ready, & an image is where -v does not report bootable images ready, or Isohybrid for the second kind.
# /
# / Part 6  OpenSCAD, from v4.4.9, over HTTP as Part 2. While a model is rendered, what its sandbox shows as the accounts, the groups &
# /         the machine-id is read from /proc, & is the Engine's own & none of this machine's, & the render runs as the account they
# /         name. Purple_Team NCR-0063. It is skipped where -v does not report OpenSCAD ready or says a sandbox shows the machine's.
# / Part 7  What a visitor is told, from v4.5.0, over HTTP as Part 2. An upload whose name the session holds is kept beside it, & each file
# /         of an upload of several is answered, whether it was kept or not. Purple_Team NCR-0074. A scan never says that a file it gave no
# /         verdict is clean, & a scan that is off is refused in words. NCR-0075. A request for a session's files whose tokens do not
# /         verify is refused, & nothing it sent is kept. An infected file found as it is converted is named, & leaves the session by the rule
# /         its copy goes by. A fetch is answered in a line & no page, & its box is drawn where a file is uploaded. The logo comes back to the
# /         same session, & no address on a page holds a token. A language that is not text draws a page. NCR-0078. A download is answered
# /         with the address of each file, as ABOUT_REST_API says, & each address gives its file. A request that names a file that is gone
# /         gives the rest & names it. What a setting of the installation leaves out is said to be skipped, so run it with user scans on &
# /         off, & with --Virus Scanning-- on for the infected.
# / Part 8  Pictures, from v4.5.0, over HTTP as Part 2. What a picture's transparency hides is white in each format that holds none. An
# /         animation of more pictures than Identify counts is identified, & one of more than a conversion takes is refused with the most
# /         there may be. An OpenEXR & a Radiance HDR come out as bright as the light they hold, & an OpenEXR made here holds the light the
# /         picture showed. A picture that takes more memory than an image is allowed is refused with that reason. NCR-0061. It is skipped
# /         where -v does not report ImageMagick ready, & a format is where config.php does not offer it.
# / Part 9  A server where every visitor must sign in, from v4.5.0, over HTTP. An upload, a conversion, a download, a deletion & a question
# /         about workflows that sign nobody in are each refused in one line, & nothing of the upload is kept. NCR-0078. It is skipped but
# /         where config.php turns accounts on & anonymous visitors off. Parts 2 to 8, 10 & 11 need a session of a visitor who signs nobody in, so
# /         on such a server ask for Parts 1 & 9 alone.
# / Part 10 Workflows that scan, from v4.5.1, over HTTP as a page sends them. The library's Scan every file & Scan, then identify, & one that
# /         scans & then converts, are each run on one clean file, on three clean files of different kinds, on three with one the scanners are
# /         made to flag & on three with a zip ScanCore cannot read in full, with every scanner the server offers. For each run a line says how the workflow
# /         ended & why, & what each step took, kept & made, whether or not a check failed. Each ends as its scan found, with each infected file named.
# /         The step after a scan is given the files the scan passed, & not its report, whether it takes previous or the scan by its number.
# /         Each interface has words for both. Purple_Team NCR-0094. It is skipped where config.php has user scans, workflows or their builder off, or
# /         no scanner is offered.
# /         What a slow scan of a group does is test_scans-cli.php's to say, where a stand-in takes the time.
# / Part 11 Every kind, from v4.5.1, over HTTP as Part 2. One file for each conversion pipeline & one request for each operation that runs a tool, a
# /         stream among them, each gives the kind of file asked for, whole & under the name v4.5.0 gave it, & one asked for twice is given the next
# /         free name. The session's folder is looked at every few milliseconds as each runs. Nothing is seen in it but what is finished, & no folder a
# /         tool wrote in is left beside it, after a conversion that finished, a stream that ended or one that failed. Purple_Team WO-0026 & NCR-0073.
# /         A request whose tools -v does not report ready is said to be skipped. test_tool_folders-cli.php holds the same with a stand-in for each
# /         tool, which waits to be looked at & tries to reach what is not its own.
# /
# / Where the listener runs it refuses a conversion once the machine is busy, as this keeps it, & a check of one it refused fails. So on a machine of
# / few processors stop it first, with  convertCore.php -k , & ask for Part 10 once more by itself with it, because it gives each scan its time.
# /
# / It writes only the files it uploads, in a new folder of its own in /tmp, & what the installation makes of them in a session of
# / its own, which the installation's sweep takes away. It changes no setting & no file of the installation, but one it uploaded itself:
# / Part 7 writes the harmless text every scanner knows into a picture of its own there, as a scanner that learned of a file after it was
# / uploaded would find it, & Part 10 uploads a file that holds that text. It reads the model lists, the picture lists, the settings Parts 7 & 10 go
# / by & what an image is allowed from the installation's config.php, two workflows from its library, the accounts a sandbox shows from its Engine, the part of Blender's program that reads a scene from its Shared/blender.php & the
# / part that draws one from its Preview pipeline, the blender sandbox profile from its convertCore.php, NumPy's version command from its
# / manifest, which it runs with a module no host has in NumPy's place, & what its log gained while Part 3 ran. It runs this machine's blender, as root & outside any sandbox: on a fixed program of its own,
# / to write the blend with a script into that folder & to ask whether NumPy imports, & on the installation's own program, to read
# / that blend & an x3d of its own, with the shell calls of Python's os module replaced by a recorder that runs nothing.
# / It exits 0 when every check passed, 1 when any failed, & 2 when it could not start. The last line is the count.
# /
# / Hardware Requirements ...
# / See the application's README, where its requirements are kept & checked.
# /
# / Dependency Requirements ...
# / This file requires Python 3.9 or later & curl, root, & an installation served by a web server on this machine.
# /
# / <3 Open-Source
# / -----------------------------------------------------------------------------------
import base64, glob, io, json, math, os, random, re, shutil, struct, subprocess, sys, tarfile, tempfile, threading, time, wave, zipfile, zlib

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
PARTS = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11']
EVERY_SCAN = False
for argument in sys.argv[1:]:
  if argument in ('--help', '-h'):
    print_usage()
    sys.exit(0)
  elif argument.startswith('--url='): URL = argument[6:]
  elif argument.startswith('--hosted='): HOSTED = argument[9:].rstrip('/')
  elif argument.startswith('--data='): DATA = argument[7:].rstrip('/')
  elif argument.startswith('--expect-version='): EXPECTED_VERSION = argument[17:].lstrip('vV')
  elif argument.startswith('--parts='): PARTS = [part.strip() for part in argument[8:].split(',') if part.strip()]
  elif argument == '--every-scan': EVERY_SCAN = True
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
# / Uploads a file as the page does, under its own name.
def upload(tokens, path):
  curl(['-F', 'Token1=' + tokens[0], '-F', 'Token2=' + tokens[1], '-F', 'file=@' + path + ';filename=' + os.path.basename(path), URL])
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Converts a file the session holds as the page does, & names what it writes. Gives what was written, newest first.
def convert_held(tokens, name, family, extension, output_base):
  curl(['--data-urlencode', 'Token1=' + tokens[0], '--data-urlencode', 'Token2=' + tokens[1], '--data-urlencode', 'convertSelected=' + name,
    '--data-urlencode', 'conversionFamily=' + family, '--data-urlencode', 'extension=' + extension, '--data-urlencode', 'userconvertfilename=' + output_base, URL])
  return sorted(outputs_named(output_base + '.' + extension), key=os.path.getmtime, reverse=True)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Converts a file the session holds as convert_held() does, from v4.4.9, & gives what the core replied as well as what was written.
def convert_reply(tokens, name, family, extension, output_base):
  reply = curl(['--data-urlencode', 'Token1=' + tokens[0], '--data-urlencode', 'Token2=' + tokens[1], '--data-urlencode', 'convertSelected=' + name,
    '--data-urlencode', 'conversionFamily=' + family, '--data-urlencode', 'extension=' + extension, '--data-urlencode', 'userconvertfilename=' + output_base, URL])
  return reply, sorted(outputs_named(output_base + '.' + extension), key=os.path.getmtime, reverse=True)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the generator a glb's JSON names, from v4.4.9, or an empty string where it names none or is no glb.
def glb_generator(path):
  try:
    data = open(path, 'rb').read()
    if data[:4] != b'glTF' or data[16:20] != b'JSON': return ''
    length = struct.unpack('<I', data[12:16])[0]
    return str(json.loads(data[20:20 + length].decode('utf-8')).get('asset', {}).get('generator', ''))
  except (OSError, ValueError, struct.error): return ''
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Uploads a file & converts it as the page does. Gives what was written, newest first.
def convert(tokens, path, family, extension):
  name = os.path.basename(path)
  upload(tokens, path)
  return convert_held(tokens, name, family, extension, RUN + '-' + os.path.splitext(name)[0])
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Asks for a picture of a file the session holds, as a model's Preview button does, from v4.4.8. Gives what was drawn, newest first.
def preview(tokens, name, extension, renderer, output_base):
  curl(['--data-urlencode', 'Token1=' + tokens[0], '--data-urlencode', 'Token2=' + tokens[1], '--data-urlencode', 'filesToPreview=' + name,
    '--data-urlencode', 'extension=' + extension, '--data-urlencode', 'method=' + renderer, '--data-urlencode', 'userfilename=' + output_base, URL])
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
# / Writes the scenes Part 3 starts from, from v4.4.8, each the four sided solid of write_inputs(), made here so nothing is fetched.
# / The glb moves its solid from 0 to 1 along x in a second, so the fbx Blender writes from it holds an animation curve.
def write_scenes():
  scenes = {}
  corners = [(0, 0, 0), (1, 0, 0), (0, 1, 0), (0, 0, 1)]
  faces = [(0, 2, 1), (0, 1, 3), (0, 3, 2), (1, 2, 3)]
  scenes['obj'] = os.path.join(WORK, 'e2e-scene.obj')
  open(scenes['obj'], 'w').write(''.join('v %d %d %d\n' % corner for corner in corners) + ''.join('f %d %d %d\n' % (face[0] + 1, face[1] + 1, face[2] + 1) for face in faces))
  # / The gate's OBJ program refuses an OBJ that ends with a backslash, which Blender would read & draw.
  scenes['refused obj'] = os.path.join(WORK, 'e2e-refused.obj')
  open(scenes['refused obj'], 'w').write(open(scenes['obj']).read() + '\\')
  scenes['x3d'] = os.path.join(WORK, 'e2e-scene.x3d')
  open(scenes['x3d'], 'w').write('<?xml version="1.0" encoding="UTF-8"?>\n<X3D profile="Interchange" version="3.3"><Scene><Shape><IndexedFaceSet coordIndex="'
    + ' '.join('%d %d %d -1' % face for face in faces) + '"><Coordinate point="' + ' '.join('%d %d %d' % corner for corner in corners) + '"/></IndexedFaceSet></Shape></Scene></X3D>\n')
  scenes['wrl'] = os.path.join(WORK, 'e2e-scene.wrl')
  open(scenes['wrl'], 'w').write('#VRML V2.0 utf8\nShape { geometry IndexedFaceSet { coord Coordinate { point [ ' + ', '.join('%d %d %d' % corner for corner in corners)
    + ' ] } coordIndex [ ' + ', '.join('%d, %d, %d, -1' % face for face in faces) + ' ] } }\n')
  # / A 3DFACE has four corners, & a triangle repeats its third.
  def dxf_face(face):
    points = [corners[index] for index in face] + [corners[face[2]]]
    return '0\n3DFACE\n8\n0\n' + ''.join('%d\n%.1f\n%d\n%.1f\n%d\n%.1f\n' % (10 + number, point[0], 20 + number, point[1], 30 + number, point[2]) for number, point in enumerate(points))
  scenes['dxf'] = os.path.join(WORK, 'e2e-scene.dxf')
  open(scenes['dxf'], 'w').write('0\nSECTION\n2\nENTITIES\n' + ''.join(dxf_face(face) for face in faces) + '0\nENDSEC\n0\nEOF\n')
  # / A 3ds is chunks, each a two byte id & a four byte length that counts its own six bytes.
  def chunk(identifier, body): return struct.pack('<HI', identifier, 6 + len(body)) + body
  points = struct.pack('<H', len(corners)) + b''.join(struct.pack('<3f', *map(float, corner)) for corner in corners)
  triangles = struct.pack('<H', len(faces)) + b''.join(struct.pack('<4H', face[0], face[1], face[2], 0) for face in faces)
  mesh = chunk(0x4100, chunk(0x4110, points) + chunk(0x4120, triangles))
  editor = chunk(0x3D3D, chunk(0x3D3E, struct.pack('<I', 3)) + chunk(0x4000, b'e2e\x00' + mesh))
  scenes['3ds'] = os.path.join(WORK, 'e2e-scene.3ds')
  open(scenes['3ds'], 'wb').write(chunk(0x4D4D, chunk(0x0002, struct.pack('<I', 3)) + editor))
  binary = (b''.join(struct.pack('<3f', *map(float, corner)) for corner in corners) + b''.join(struct.pack('<3H', *face) for face in faces)
    + struct.pack('<2f', 0.0, 1.0) + struct.pack('<6f', 0, 0, 0, 1, 0, 0))
  document = {'asset': {'version': '2.0'}, 'scene': 0, 'scenes': [{'nodes': [0]}], 'nodes': [{'mesh': 0, 'name': 'e2e'}],
    'meshes': [{'primitives': [{'attributes': {'POSITION': 0}, 'indices': 1}]}],
    'animations': [{'name': 'e2emove', 'channels': [{'sampler': 0, 'target': {'node': 0, 'path': 'translation'}}],
      'samplers': [{'input': 2, 'output': 3, 'interpolation': 'LINEAR'}]}],
    'buffers': [{'byteLength': len(binary)}],
    'bufferViews': [{'buffer': 0, 'byteOffset': 0, 'byteLength': 48, 'target': 34962}, {'buffer': 0, 'byteOffset': 48, 'byteLength': 24, 'target': 34963},
      {'buffer': 0, 'byteOffset': 72, 'byteLength': 8}, {'buffer': 0, 'byteOffset': 80, 'byteLength': 24}],
    'accessors': [{'bufferView': 0, 'componentType': 5126, 'count': 4, 'type': 'VEC3', 'min': [0, 0, 0], 'max': [1, 1, 1]},
      {'bufferView': 1, 'componentType': 5123, 'count': 12, 'type': 'SCALAR'},
      {'bufferView': 2, 'componentType': 5126, 'count': 2, 'type': 'SCALAR', 'min': [0], 'max': [1]},
      {'bufferView': 3, 'componentType': 5126, 'count': 2, 'type': 'VEC3'}]}
  text = json.dumps(document, separators=(',', ':')).encode('utf-8')
  text += b' ' * (-len(text) % 4)
  binary += b'\x00' * (-len(binary) % 4)
  scenes['moving glb'] = os.path.join(WORK, 'e2e-moving.glb')
  open(scenes['moving glb'], 'wb').write(b'glTF' + struct.pack('<II', 2, 12 + 8 + len(text) + 8 + len(binary)) + struct.pack('<I', len(text)) + b'JSON' + text
    + struct.pack('<I', len(binary)) + b'BIN\x00' + binary)
  # / From v4.4.8. The solid as an x3d whose picture is a gif, & the gif beside it, which only Blender's own program is run on here,
  # / because the installation reads an upload alone in its folder.
  scenes['gif x3d'] = os.path.join(WORK, 'e2e-picture.x3d')
  open(scenes['gif x3d'], 'w').write('<?xml version="1.0" encoding="UTF-8"?>\n<X3D profile="Interchange" version="3.3"><Scene><Shape><Appearance><ImageTexture url="e2e-picture.gif"/></Appearance>'
    + '<IndexedFaceSet coordIndex="' + ' '.join('%d %d %d -1' % face for face in faces) + '"><Coordinate point="' + ' '.join('%d %d %d' % corner for corner in corners) + '"/></IndexedFaceSet></Shape></Scene></X3D>\n')
  open(os.path.join(WORK, 'e2e-picture.gif'), 'wb').write(b'GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;')
  # / The solid as a gltf that holds its buffer, & names its picture by a data uri that is not base64.
  points = b''.join(struct.pack('<3f', *map(float, corner)) for corner in corners) + b''.join(struct.pack('<3H', *face) for face in faces)
  document = {'asset': {'version': '2.0'}, 'scene': 0, 'scenes': [{'nodes': [0]}], 'nodes': [{'mesh': 0}],
    'meshes': [{'primitives': [{'attributes': {'POSITION': 0}, 'indices': 1, 'material': 0}]}],
    'materials': [{'pbrMetallicRoughness': {'baseColorTexture': {'index': 0}}}], 'textures': [{'source': 0}], 'images': [{'uri': 'data:image/png,e2e'}],
    'buffers': [{'uri': 'data:application/octet-stream;base64,' + base64.b64encode(points).decode('ascii'), 'byteLength': len(points)}],
    'bufferViews': [{'buffer': 0, 'byteOffset': 0, 'byteLength': 48}, {'buffer': 0, 'byteOffset': 48, 'byteLength': 24}],
    'accessors': [{'bufferView': 0, 'componentType': 5126, 'count': 4, 'type': 'VEC3', 'min': [0, 0, 0], 'max': [1, 1, 1]},
      {'bufferView': 1, 'componentType': 5123, 'count': 12, 'type': 'SCALAR'}]}
  scenes['data gltf'] = os.path.join(WORK, 'e2e-data.gltf')
  open(scenes['data gltf'], 'w').write(json.dumps(document))
  # / Two obj files that each name themselves as their material library, which defines a material that names a picture. The second
  # / has a vertical tab before mtllib & another for the space after it, which Blender takes for white space.
  for key, name, opening in (('self obj', 'e2e-self', b'mtllib e2e-self.obj'), ('spaced obj', 'e2e-spaced', b'\x0bmtllib\x0be2e-spaced.obj')):
    scenes[key] = os.path.join(WORK, name + '.obj')
    open(scenes[key], 'wb').write(opening + b'\nnewmtl e2eself\nKd 0.9 0.1 0.1\nmap_Kd ' + name.encode('ascii') + b'-picture.png\nusemtl e2eself\n'
      + b''.join(b'v %d %d %d\n' % corner for corner in corners) + b'vt 0 0\nvt 1 0\nvt 0 1\n' + b''.join(b'f %d/1 %d/2 %d/3\n' % (face[0] + 1, face[1] + 1, face[2] + 1) for face in faces))
  # / From v4.4.9. The solid as an stl in text, whole, & the same without the line that closes it, which the Model pipeline reads no
  # / face from & Blender reads, so its second choice converts it.
  def stl_text(closed):
    lines = ['solid e2e']
    for face in faces:
      lines += ['  facet normal 0 0 0', '    outer loop'] + ['      vertex %d %d %d' % corners[index] for index in face] + ['    endloop', '  endfacet']
    return '\n'.join(lines + (['endsolid e2e'] if closed else [])) + '\n'
  scenes['whole stl'] = os.path.join(WORK, 'e2e-whole.stl')
  open(scenes['whole stl'], 'w').write(stl_text(True))
  scenes['open stl'] = os.path.join(WORK, 'e2e-open.stl')
  open(scenes['open stl'], 'w').write(stl_text(False))
  # / The opening of a binary fbx & nothing after it, which a pipeline refuses before Blender reads it where NumPy is not usable.
  scenes['fbx'] = os.path.join(WORK, 'e2e-scene.fbx')
  open(scenes['fbx'], 'wb').write(b'Kaydara FBX Binary  \x00\x1a\x00' + struct.pack('<I', 7400) + b'\x00' * 64)
  return scenes
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Writes a blend whose own script, registered to run as the file is opened, adds an object named E2EMARKER, from v4.4.8. It is
# / made with this machine's blender, from its factory settings & with no script of anybody else's. Gives its path, or an empty string
# / where there is no blender or it made none.
def write_marked_blend():
  blender = shutil.which('blender')
  if blender is None: return ''
  path = os.path.join(WORK, 'e2e-marked.blend')
  program = ("import bpy, sys\n"
    "bpy.ops.wm.read_factory_settings(use_empty=True)\n"
    "mesh = bpy.data.meshes.new('e2e')\n"
    "mesh.from_pydata([(0, 0, 0), (1, 0, 0), (0, 1, 0), (0, 0, 1)], [], [(0, 2, 1), (0, 1, 3), (0, 3, 2), (1, 2, 3)])\n"
    "bpy.context.scene.collection.objects.link(bpy.data.objects.new('e2e', mesh))\n"
    "text = bpy.data.texts.new('e2e_marker.py')\n"
    "text.write(\"import bpy\\nmesh = bpy.data.meshes.new('E2EMARKER')\\nmesh.from_pydata([(0, 0, 0), (1, 0, 0), (0, 1, 0)], [], [(0, 1, 2)])\\n"
    "bpy.context.scene.collection.objects.link(bpy.data.objects.new('E2EMARKER', mesh))\\n\")\n"
    "text.use_module = True\n"
    "bpy.ops.wm.save_as_mainfile(filepath=sys.argv[sys.argv.index('--') + 1])\n")
  environment = dict(os.environ, HOME=WORK, XDG_CONFIG_HOME=WORK)
  done = subprocess.run([blender, '--background', '--factory-startup', '--disable-autoexec', '-noaudio', '--python-exit-code', '1',
    '--python-expr', program, '--', path], capture_output=True, timeout=600, env=environment)
  return path if done.returncode == 0 and os.path.isfile(path) else ''
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the installation's application folder, from v4.4.8, which is the folder its hosted loader requires, or the hosted folder
# / where it is no loader.
def application_folder():
  loader = ''
  try: loader = open(HOSTED + '/convertCore.php', encoding='utf-8', errors='replace').read()
  except OSError: pass
  found = re.search(r"^require '([^']+)/convertCore\.php';", loader, re.M)
  return found.group(1) if found else HOSTED
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Reads the model formats the installation's config.php offers, from v4.4.8. Gives the inputs & the outputs, each lowercased, or
# / two empty lists where it could not read them.
def model_lists():
  config = application_folder() + '/Resources/config.php'
  program = '$CoreLoaded = TRUE; include $argv[1]; print(json_encode(array(array_values((array)$UserModelInputArray), array_values((array)$UserModelOutputArray))));'
  done = subprocess.run(['php', '-r', program, '--', config], capture_output=True, text=True, timeout=120)
  try: lists = json.loads(done.stdout)
  except ValueError: return [], []
  return [str(format).lower() for format in lists[0]], [str(format).lower() for format in lists[1]]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Reads settings from the installation's config.php by their names, from v4.5.0. Gives them by name, & none where it could not read them.
def settings_of(*names):
  config = application_folder() + '/Resources/config.php'
  program = '$CoreLoaded = TRUE; include $argv[1]; $held = array(); foreach (array_slice($argv, 2) as $name) $held[$name] = $$name ?? NULL; print(json_encode($held));'
  done = subprocess.run(['php', '-r', program, '--', config] + list(names), capture_output=True, text=True, timeout=120)
  try: held = json.loads(done.stdout)
  except ValueError: return {}
  return held if isinstance(held, dict) else {}
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Reads how many megabytes the installation's config.php allows the conversion of an image, from v4.4.9. Gives 0 where conversions are held to
# / none, or where it could not read it.
def image_megabytes():
  config = application_folder() + '/Resources/config.php'
  program = '$CoreLoaded = TRUE; include $argv[1]; print($EnablePerConversionLimits ? (string)($MaximumPerConversionResources["Image"] ?? $DefaultPerConversionResources) : "");'
  done = subprocess.run(['php', '-r', program, '--', config], capture_output=True, text=True, timeout=120)
  found = re.match(r'^\s*\d+\s*,\s*(\d+)\s*$', done.stdout)
  return int(found.group(1)) if found else 0
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs what it is handed & gives its answer & the most memory, in megabytes, that ImageMagick & Ghostscript took meanwhile, from v4.4.9. It is
# / each process's own & what the machine's shared memory grew by, where a sandbox's scratch folders are too, as /proc says 50 times a second.
def memory_taken(run):
  def shared(): return int(re.search(r'^Shmem:\s+(\d+)', open('/proc/meminfo').read(), re.M).group(1))
  def own():
    total = 0
    for path in glob.glob('/proc/[0-9]*/status'):
      try: status = open(path).read()
      except OSError: continue
      held = re.search(r'^RssAnon:\s+(\d+)', status, re.M)
      if held and re.match(r'Name:\s+(magick|gs)\n', status): total += int(held.group(1))
    return total
  before, most, finished = shared(), [0], threading.Event()
  def watch():
    while not finished.is_set():
      most[0] = max(most[0], own() + shared() - before)
      finished.wait(0.02)
  watcher = threading.Thread(target=watch, daemon=True)
  watcher.start()
  try: answer = run()
  finally:
    finished.set()
    watcher.join()
  return answer, most[0] // 1024
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Notes how long each of the installation's logs is, from v4.4.8, so what a check adds to them can be read on its own.
def log_mark():
  return {path: os.path.getsize(path) for path in glob.glob(DATA + '/Logs/*.txt') if os.path.isfile(path)}
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives what the installation's logs gained since a mark log_mark() made, from v4.4.8, including any log begun since.
def logged_since(mark):
  added = ''
  for path in sorted(glob.glob(DATA + '/Logs/*.txt')):
    try:
      with open(path, 'rb') as log:
        log.seek(mark.get(path, 0))
        added += log.read().decode('utf-8', 'replace')
    except OSError: pass
  return added
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs a program in this machine's blender as Part 3 runs each, from v4.4.8, from its factory settings, as root & outside any
# / sandbox, in the folder its uploads are in. Gives the exit status & what it printed, or None where there is no blender.
def run_blender(program, arguments):
  blender = shutil.which('blender')
  if blender is None: return None, ''
  environment = dict(os.environ, HOME=WORK, XDG_CONFIG_HOME=WORK)
  done = subprocess.run([blender, '--background', '--factory-startup', '--disable-autoexec', '-noaudio', '--python-exit-code', '1',
    '--python-expr', program, '--'] + list(arguments), capture_output=True, timeout=600, env=environment, cwd=WORK)
  return done.returncode, done.stdout.decode('utf-8', 'replace') + done.stderr.decode('utf-8', 'replace')
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs the installation's own program for reading a scene on one file, from v4.4.8, as blenderSceneProgram() in its Shared/blender.php
# / gives it, between a fixed beginning & end of this test's own. The beginning replaces the shell calls of Python's os module with a
# / recorder that runs nothing, & the end reads the file with load_scene() & prints what it read & what was recorded. Gives the exit
# / status & what was printed, or None where there is no blender or the program could not be read.
def run_scene_program(path):
  program = '$CoreLoaded = TRUE; require $argv[1]; print(blenderSceneProgram());'
  done = subprocess.run(['php', '-r', program, '--', application_folder() + '/Resources/Pipelines/Shared/blender.php'], capture_output=True, text=True, timeout=120)
  if done.returncode != 0 or 'def load_scene(' not in done.stdout: return None, done.stdout + done.stderr
  beginning = ("import os\n"
    "e2e_shell_calls = []\n"
    "def e2e_record(*arguments, **keywords):\n"
    "    e2e_shell_calls.append(arguments)\n"
    "    return 0\n"
    "os.system = e2e_record\n"
    "os.popen = e2e_record\n")
  end = ("\nload_scene(arguments[0])\n"
    "print('E2E READ ' + str(len([each for each in bpy.context.scene.objects if each.type == 'MESH'])) + ' MESHES & RECORDED ' + str(len(e2e_shell_calls)) + ' SHELL CALLS')\n")
  return run_blender(beginning + done.stdout + end, [path])
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs the installation's own program for drawing a picture, from v4.4.9, as blenderSceneProgram() & blenderPreviewProgram() give it,
# / on a scene with Freestyle turned on in every scene & every view layer as it is read, & prints where Freestyle is on as it would be
# / drawn, in the place of drawing it. Gives the exit status & what was printed, or None where there is no blender or no program.
def run_preview_program(path):
  program = '$CoreLoaded = TRUE; require $argv[1]; require $argv[2]; print(blenderSceneProgram()); print(PHP_EOL); print(blenderPreviewProgram());'
  done = subprocess.run(['php', '-r', program, '--', application_folder() + '/Resources/Pipelines/Shared/blender.php', application_folder() + '/Resources/Pipelines/Preview/pipeline.php'],
    capture_output=True, text=True, timeout=120)
  drawing = 'bpy.ops.render.render(write_still=True)'
  if done.returncode != 0 or 'load_scene(source_path)\n' not in done.stdout or done.stdout.count(drawing) != 1: return None, done.stdout + done.stderr
  turned_on = ('load_scene(source_path)\n'
    'for e2e_scene in bpy.data.scenes:\n'
    '    e2e_scene.render.use_freestyle = True\n'
    '    for e2e_layer in e2e_scene.view_layers:\n'
    '        e2e_layer.use_freestyle = True\n')
  shown = ("print('E2E FREESTYLE ' + ' '.join(str(each.render.use_freestyle) + ':' + ','.join(str(layer.use_freestyle) for layer in each.view_layers) for each in bpy.data.scenes))\n"
    'raise SystemExit(0)')
  return run_blender(done.stdout.replace('load_scene(source_path)\n', turned_on, 1).replace(drawing, shown), [path, os.path.join(WORK, 'e2e-freestyle.jpg'), 'workbench', 'jpg'])
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Reads the environment the installation's blender sandbox profile hands Blender, from v4.4.9, by running getSandboxProfiles() as its
# / convertCore.php holds it. Gives the profile's Environment, or None where it could not be read.
def blender_profile_environment():
  program = ('$source = (string)file_get_contents($argv[1]); $start = strpos($source, "function getSandboxProfiles(");'
    ' if ($start === FALSE) exit(2); $depth = 0; $text = "";'
    ' foreach (token_get_all("<?php ".substr($source, $start)) as $index => $token) { if ($index === 0) continue; $piece = is_array($token) ? $token[1] : $token;'
    ' $text .= $piece; if ($piece === "{" or (is_array($token) && in_array($token[0], array(T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES), TRUE))) $depth++;'
    ' else if ($piece === "}") { $depth--; if ($depth === 0) break; } }'
    ' function purgeSensitiveMemory(...$values) { return TRUE; } $EnableMemoryProtection = FALSE; eval($text);'
    ' $profiles = getSandboxProfiles(); print(json_encode($profiles["blender"]["Environment"] ?? NULL));')
  done = subprocess.run(['php', '-r', program, '--', application_folder() + '/convertCore.php'], capture_output=True, text=True, timeout=120)
  try: return json.loads(done.stdout)
  except ValueError: return None
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs NumPy's version command as the installation's manifest holds it, from v4.4.9, with its import made to fail by naming a module
# / no host has, as a host without NumPy would make it fail. Gives the exit status & the last line printed, or None where it could
# / not be read. The manifest is read, & the command run, by PHP, as the Dependency Core reads & runs it.
def numpy_probe_without_numpy():
  program = ('$CoreLoaded = TRUE; $InstLoc = $argv[2]; include $argv[1]; $found = NULL;'
    ' foreach ((array)$DependsManifest as $entry) if (is_array($entry) && ($entry["Name"] ?? "") === "NumPy") $found = $entry;'
    ' if ($found === NULL or strpos((string)$found["VersionCommand"], "import numpy") === FALSE) exit(2);'
    ' $command = preg_replace("/import numpy/", "import e2enonumpy as numpy", (string)$found["VersionCommand"], 1);'
    ' $printed = array(); $status = -1; exec("(".$command.") < /dev/null 2>&1", $printed, $status);'
    ' print(json_encode(array($status, (string)end($printed))));')
  done = subprocess.run(['php', '-r', program, '--', application_folder() + '/Resources/Contract/depends.php', application_folder()], capture_output=True, text=True, timeout=600,
    env=dict(os.environ, HOME=WORK, XDG_CONFIG_HOME=WORK), cwd=WORK)
  try: return json.loads(done.stdout.strip().splitlines()[-1])
  except (ValueError, IndexError): return None
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says whether this machine's blender imports NumPy, as the manifest asks it, from v4.4.8. Gives None where there is no blender.
def blender_imports_numpy():
  status, printed = run_blender("import numpy\nprint('E2E NUMPY ' + numpy.__version__)\n", [])
  return None if status is None else (status == 0 and 'E2E NUMPY ' in printed)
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
# / Says whether -v says a dependency failed, from the line that names it, from v4.4.9. A release whose -v has no such line says nothing.
def reported_failed(report, label):
  return any(line.startswith('  ' + label + ' ') and 'FAILED' in line for line in report.splitlines())
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says whether -v says a pipeline is not offered, from any line that names it & says NOT OFFERED, from v4.4.8.
def reported_not_offered(report, label):
  return any(line.startswith('  ' + label + ' ') and 'NOT OFFERED' in line for line in report.splitlines())
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says what a page's headers lack of Documentation/Build/engine-headers.txt, from v4.5.0, as headersLacking() in the Engine's test library
# / reads both, so what every application is held to is said once. Gives a list of what they lack, or None where it could not be asked.
def headers_lacking(page):
  library = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'Tests', 'testlib-cli.php')
  sent = re.split(r'\r?\n\r?\n', page, maxsplit=1)[0]
  done = subprocess.run(['php', '-r', 'require $argv[1]; print(json_encode(headersLacking(stream_get_contents(STDIN))));', '--', library], input=sent, capture_output=True, text=True, timeout=60)
  try: return json.loads(done.stdout)
  except ValueError: return None
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives each page HRConvert2 draws itself, from v4.5.0, by a name & as the server sent it. Its sign in is the Engine's, & test_headers-cli.php
# / holds that.
def pages_drawn(tokens):
  drawn = []
  for interface in ('Default', 'Original'):
    for name, query in (('the first page', ''), ('the page of a session\'s files', '&showFiles=1'), ('the list of them alone', '&showFiles=1&fileListOnly=1')):
      drawn.append((name + ', in ' + interface, curl(['--data-urlencode', 'Token1=' + tokens[0], '--data-urlencode', 'Token2=' + tokens[1], URL + '?gui=' + interface + query], headers=True)))
  return drawn
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 2. Over HTTP.
def part_two(report):
  page = curl([URL], headers=True)
  tokens = new_session()
  check('2.1 the page answers & gives a session', page.startswith('HTTP/') and ' 200' in page.splitlines()[0] and tokens[0] != '' and tokens[1] != '', page[:200])
  accounts_on = 'hrc2SignInLink' in page
  # / The Authentication Core sends the policy, & only where accounts are on, so the check follows --Enable Authentication--, from v4.4.9.
  if accounts_on: check('2.2 with accounts on, the page is sent Cross-Origin-Opener-Policy: same-origin', re.search(r'^Cross-Origin-Opener-Policy: same-origin\r?$', page, re.M | re.I) is not None)
  else: check('2.2 with accounts off, the page is sent no Cross-Origin-Opener-Policy', re.search(r'^Cross-Origin-Opener-Policy:', page, re.M | re.I) is None)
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
    # / A model is held to the Model pipeline's own route, from v4.4.9, as 3.27 is. Where trimesh fails on an stl, Blender converts it
    # / second, & its ply would pass for trimesh's, so a reply that tells the page of a second choice fails the check.
    if family == 'Model':
      upload(tokens, inputs[kind])
      name = os.path.basename(inputs[kind])
      reply, made = convert_reply(tokens, name, family, extension, RUN + '-' + os.path.splitext(name)[0])
      check('2.5 a ' + kind + ' converts over HTTP to ' + extension + ', & what it wrote is ' + extension + ', by the Model pipeline itself',
        made != [] and looks_right(made[0]) and '<hrc2-notice' not in reply, (made[:1], reply[-300:]))
      continue
    made = convert(tokens, inputs[kind], family, extension)
    check('2.5 a ' + kind + ' converts over HTTP to ' + extension + ', & what it wrote is ' + extension, made != [] and looks_right(made[0]), made[:1])
  # / Every page a user is drawn, & not the first alone, which is what Purple_Team CAPA-0001 asks. The session holds files by now.
  for name, drawn in pages_drawn(tokens):
    lacking = headers_lacking(drawn)
    answered = drawn.startswith('HTTP/') and ' 200' in drawn.splitlines()[0]
    if accounts_on: check('2.6 with accounts on, ' + name + ' carries every header engine-headers.txt lists', answered and lacking == [], (drawn[:60], lacking))
    else: check('2.6 with accounts off, ' + name + ' carries none of them', answered and lacking is not None and lacking != [] and all(said.startswith('there is no ') for said in lacking), (drawn[:60], lacking))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 3. Blender, from v4.4.8.
def part_three(report):
  if not reported_ready(report, 'Blender, scenes & previews'):
    print('SKIP  3 Blender: -v does not report Blender, scenes & previews ready on this installation.', flush=True)
    return
  inputs, outputs = model_lists()
  if inputs == []:
    check('3.0 the installation\'s model lists can be read from its config.php', False)
    return
  converting = not reported_not_offered(report, '3D Model (ModelBlender)')
  drawing = not reported_not_offered(report, 'Model Preview')
  numpy_usable = blender_imports_numpy()
  tokens = new_session()
  scenes = write_scenes()
  for key, path in scenes.items():
    if key != 'fbx' or numpy_usable is False: upload(tokens, path)
  def held(key): return os.path.basename(scenes[key])
  def skipped(label, source, target, needs_numpy=False):
    if not converting: reason = 'the ModelBlender pipeline is not offered'
    elif source not in inputs: reason = 'config.php does not offer ' + source + ' as an input'
    elif target not in outputs: reason = 'config.php does not offer ' + target + ' as an output'
    elif needs_numpy and numpy_usable is False: reason = 'NumPy is not usable here, so Blender reads & writes no ' + source + ' & no ' + target + ' here'
    else: return False
    print('SKIP  ' + label + ': ' + reason + '.', flush=True)
    return True
  def not_drawn(label, source, needs_numpy=False):
    if not drawing: reason = 'the Preview pipeline is not offered'
    elif source not in inputs: reason = 'config.php does not offer ' + source + ' as an input'
    elif needs_numpy and numpy_usable is False: reason = 'NumPy is not usable here, so Blender draws no ' + source + ' here'
    else: return False
    print('SKIP  ' + label + ': ' + reason + '.', flush=True)
    return True
  def no_blender(label):
    if numpy_usable is not None: return False
    print('SKIP  ' + label + ': this machine has no blender to run it with.', flush=True)
    return True
  def read(path): return open(path, 'rb').read()
  label = '3.1 an obj converts to blend, & what it wrote is a blend'
  made_blend = []
  if not skipped(label, 'obj', 'blend'):
    made_blend = convert_held(tokens, held('obj'), 'Model', 'blend', RUN + '-blend')
    check(label, made_blend != [] and read(made_blend[0])[:7] == b'BLENDER', made_blend[:1])
  # / A blend is refused as an input, from v4.4.8, whatever config.php names, because Blender is not approved to read one.
  label = '3.2 that blend converts to nothing, because no pipeline here reads a blend'
  if not converting or 'glb' not in outputs or made_blend == []:
    print('SKIP  ' + label + ': ' + ('the ModelBlender pipeline is not offered' if not converting else 'config.php does not offer glb as an output' if 'glb' not in outputs else '3.1 made no blend') + '.', flush=True)
  else:
    made = convert_held(tokens, RUN + '-blend.blend', 'Model', 'glb', RUN + '-from-blend')
    check(label, made == [], made[:1])
  label = '3.3 a blend whose own script would mark the scene converts to nothing, & is drawn as nothing'
  marked = write_marked_blend()
  if marked == '': print('SKIP  ' + label + ': this machine has no blender to make the blend with.', flush=True)
  elif not converting or 'glb' not in outputs: print('SKIP  ' + label + ': ' + ('the ModelBlender pipeline is not offered' if not converting else 'config.php does not offer glb as an output') + '.', flush=True)
  else:
    made = convert(tokens, marked, 'Model', 'glb')
    drawn = preview(tokens, os.path.basename(marked), 'jpg', 'workbench', RUN + '-marked') if drawing else []
    check(label, made == [] and drawn == [], (made[:1], drawn[:1]))
  conversions = [('3.4 an x3d converts to stl', 'x3d', 'stl', lambda data: len(data) > 84),
    ('3.5 a wrl converts to ply', 'wrl', 'ply', lambda data: data[:4] == b'ply\n'),
    ('3.6 a 3ds converts to stl', '3ds', 'stl', lambda data: len(data) > 84),
    ('3.7 a dxf converts to obj, & the obj holds its faces', 'dxf', 'obj', lambda data: re.search(rb'^f ', data, re.M) is not None),
    ('3.8 an obj converts to dxf', 'obj', 'dxf', lambda data: b'SECTION' in data and b'ENTITIES' in data)]
  for label, source, target, looks_right in conversions:
    if skipped(label, source, target): continue
    made = convert_held(tokens, held(source), 'Model', target, RUN + '-' + source + '-to-' + target)
    check(label + ', & what it wrote is ' + target, made != [] and looks_right(read(made[0])), made[:1])
  # / Assimp converts the same four pairs where Blender cannot, & writes animation curves into an fbx that neither it nor Blender
  # / animates anything with when it reads that fbx back, so each of the two is held to having been written by Blender as well.
  label = '3.9 a glb that moves converts to fbx by Blender, & the fbx keeps its animation'
  made_fbx = []
  if not skipped(label, 'glb', 'fbx', True):
    made_fbx = convert_held(tokens, held('moving glb'), 'Model', 'fbx', RUN + '-moving')
    check(label, made_fbx != [] and read(made_fbx[0])[:18] == b'Kaydara FBX Binary' and b'Blender' in read(made_fbx[0]) and b'AnimationCurve' in read(made_fbx[0]), made_fbx[:1])
  label = '3.10 that fbx converts to gltf by Blender, which keeps its animation, with its buffer beside it'
  if not skipped(label, 'fbx', 'gltf', True):
    made = convert_held(tokens, RUN + '-moving.fbx', 'Model', 'gltf', RUN + '-moving-again') if made_fbx else []
    document = {}
    try: document = json.loads(read(made[0]).decode('utf-8')) if made else {}
    except ValueError: pass
    buffers = [os.path.join(os.path.dirname(made[0]), buffer.get('uri', '')) for buffer in document.get('buffers', [])] if made else []
    check(label, 'Blender' in str(document.get('asset', {}).get('generator', '')) and len(document.get('animations', [])) > 0 and buffers != []
      and all(os.path.isfile(buffer) for buffer in buffers), (made[:1], buffers))
  pictures = [('3.11 an obj is drawn by workbench as a jpg', 'obj', 'workbench', 'jpg'), ('3.12 an obj is drawn by cycles as a webp', 'obj', 'cycles', 'webp'),
    ('3.13 a glb is drawn by workbench as a webp', 'moving glb', 'workbench', 'webp'), ('3.14 a glb is drawn by cycles as a jpg', 'moving glb', 'cycles', 'jpg')]
  def looks_drawn(data, extension): return data[:3] == b'\xff\xd8\xff' if extension == 'jpg' else (data[:4] == b'RIFF' and data[8:12] == b'WEBP')
  for label, key, renderer, extension in pictures:
    source = 'glb' if key == 'moving glb' else key
    if not_drawn(label, source, source == 'glb'): continue
    drawn = preview(tokens, held(key), extension, renderer, RUN + '-' + source + '-' + renderer)
    check(label + ', & what it drew is a ' + extension, drawn != [] and looks_drawn(read(drawn[0]), extension), drawn[:1])
  label = '3.15 an obj the gate refuses is not drawn'
  if not not_drawn(label, 'obj'):
    drawn = preview(tokens, held('refused obj'), 'jpg', 'workbench', RUN + '-refused')
    check(label, drawn == [], drawn[:1])
  # / Blender's own program, as the installation holds it, on files of this test's own, from v4.4.8.
  label = '3.16 Blender\'s own program refuses a blend before it opens it'
  if marked == '': print('SKIP  ' + label + ': this machine has no blender to make the blend with.', flush=True)
  else:
    status, printed = run_scene_program(marked)
    check(label, status is not None and status != 0 and 'Blender reads no blend here.' in printed and 'E2E READ' not in printed, printed[-300:])
  label = '3.17 Blender\'s own program reads an x3d whose picture is a gif beside it, & runs no shell for it'
  if not no_blender(label):
    status, printed = run_scene_program(scenes['gif x3d'])
    check(label, status == 0 and 'E2E READ 1 MESHES & RECORDED 0 SHELL CALLS' in printed, printed[-300:])
  label = '3.18 that x3d converts to stl'
  if not skipped(label, 'x3d', 'stl'):
    made = convert_held(tokens, held('gif x3d'), 'Model', 'stl', RUN + '-gif-x3d')
    check(label + ', & what it wrote is stl', made != [] and len(read(made[0])) > 84, made[:1])
  # / The gate's rules of v4.4.8, each seen in what a conversion wrote, or did not, & in what the gate wrote to the log.
  label = '3.19 a gltf whose picture is a data uri that is not base64 converts to nothing, because the gate refuses it'
  if not skipped(label, 'gltf', 'fbx'):
    mark = log_mark()
    made = convert_held(tokens, held('data gltf'), 'Model', 'fbx', RUN + '-data-gltf')
    check(label, made == [] and 'The upload ' + held('data gltf') + ' was not converted, because image 0 is a data URI that is not base64.' in logged_since(mark), made[:1])
  for label, key in (('3.20 an obj that names itself as its material library converts to blend without that library', 'self obj'),
    ('3.21 an obj whose mtllib has a vertical tab before it & for the space after it converts to blend without that library', 'spaced obj')):
    if skipped(label, 'obj', 'blend'): continue
    mark = log_mark()
    made = convert_held(tokens, held(key), 'Model', 'blend', RUN + '-' + key.replace(' ', '-'))
    picture = os.path.splitext(held(key))[0].encode('ascii') + b'-picture'
    check(label + ', & the gate says it left the line out', made != [] and read(made[0])[:7] == b'BLENDER' and picture not in read(made[0])
      and held(key) + ' names 1 material library it may not read, & the copy leaves that line out.' in logged_since(mark), made[:1])
  # / Where NumPy is not usable an fbx is refused with NumPy's own errors, & where it is usable these are said to be skipped, because
  # / they can be seen only on a machine without it.
  label = '3.22 where NumPy is not usable, an fbx converts to nothing, & error 9102 says why'
  if numpy_usable is not False: print('SKIP  ' + label + ': ' + ('this machine has no blender to ask' if numpy_usable is None else 'this machine\'s blender imports NumPy') + '.', flush=True)
  elif not skipped(label, 'fbx', 'blend'):
    mark = log_mark()
    made = convert_held(tokens, held('fbx'), 'Model', 'blend', RUN + '-no-numpy')
    check(label, made == [] and re.search(r'-9102, [^:]*: NumPy is not usable, so Blender reads & writes no glb, no gltf & no fbx!', logged_since(mark)) is not None, made[:1])
  label = '3.23 where NumPy is not usable, an fbx is drawn as nothing, & error 9208 says why'
  if numpy_usable is not False: print('SKIP  ' + label + ': ' + ('this machine has no blender to ask' if numpy_usable is None else 'this machine\'s blender imports NumPy') + '.', flush=True)
  elif not not_drawn(label, 'fbx'):
    mark = log_mark()
    drawn = preview(tokens, held('fbx'), 'jpg', 'workbench', RUN + '-no-numpy')
    check(label, drawn == [] and re.search(r'-9208, [^:]*: NumPy is not usable, so Blender draws no glb, no gltf & no fbx!', logged_since(mark)) is not None, drawn[:1])
  # / From v4.4.9. The Preview program turns Freestyle off before it draws, because a render runs Freestyle's style modules whatever
  # / auto-execution says. No input here turns it on, so it is turned on here, & the program is held to turning it off again.
  label = '3.24 the Preview program turns Freestyle off on every scene & view layer of a scene that has it on, before it draws'
  if not no_blender(label):
    status, printed = run_preview_program(scenes['obj'])
    states = re.search(r'E2E FREESTYLE (.*)', printed)
    check(label, status == 0 and states is not None and 'True' not in states.group(1) and 'False' in states.group(1), printed[-300:])
  label = '3.25 the installation\'s blender sandbox profile hands Blender an empty PYTHONPATH & PYTHONNOUSERSITE 1'
  environment = blender_profile_environment()
  check(label, environment == {'PYTHONPATH': '', 'PYTHONNOUSERSITE': '1'}, environment)
  # / NumPy's version command fails where its import does, from v4.4.9, so a host without NumPy reads it absent & installs it.
  label = '3.28 NumPy\'s version command, as the manifest holds it, exits 1 where Blender cannot import it, & says why'
  if not no_blender(label):
    probe = numpy_probe_without_numpy()
    check(label, probe is not None and probe[0] == 1 and "No module named 'e2enonumpy'" in probe[1], probe)
  # / The fallback, from v4.4.9. Blender goes second on an stl to glb, after the Model pipeline, & answers where it fails.
  for key in ('whole stl', 'open stl'): upload(tokens, scenes[key])
  # / Blender writes a glb with NumPy, so where NumPy is not usable it writes none, & this is skipped, as 3.9 & 3.10 are.
  label = '3.26 an stl the Model pipeline reads no face from converts to glb by Blender, its second choice, & the reply tells the page so'
  if not reported_ready(report, '3D models'): print('SKIP  ' + label + ': -v does not report 3D models ready on this installation.', flush=True)
  elif not skipped(label, 'stl', 'glb', True):
    reply, made = convert_reply(tokens, held('open stl'), 'Model', 'glb', RUN + '-second-choice')
    notice = '<hrc2-notice data-kind="second-choice" data-file="' + RUN + '-second-choice.glb" data-lacks=""></hrc2-notice>'
    check(label, made != [] and 'Blender' in glb_generator(made[0]) and notice in reply.splitlines(), (made[:1], glb_generator(made[0]) if made else '', reply[-400:]))
  label = '3.27 an stl the Model pipeline converts is converted to glb by it, through trimesh & Assimp, & the reply tells the page nothing'
  if not reported_ready(report, '3D models'): print('SKIP  ' + label + ': -v does not report 3D models ready on this installation.', flush=True)
  elif not skipped(label, 'stl', 'glb'):
    reply, made = convert_reply(tokens, held('whole stl'), 'Model', 'glb', RUN + '-first-choice')
    check(label, made != [] and re.search(r'assimp|trimesh', glb_generator(made[0]), re.I) is not None and '<hrc2-notice' not in reply, (made[:1], glb_generator(made[0]) if made else '', reply[-400:]))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the points of an arc of an ellipse, from v4.4.9, by degrees measured clockwise from the right, because a page's rows run down.
def arc(across, down, wide, high, start, end, steps=24):
  return [(across + wide * math.cos(math.radians(start + (end - start) * step / steps)), down + high * math.sin(math.radians(start + (end - start) * step / steps))) for step in range(steps + 1)]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / The strokes of the capitals a test writes, the digits & a space, from v4.4.9, in a box 4 wide & 6 high. A scan is a picture of
# / words drawn in these, so Tesseract has something to read & nothing is fetched. A font of dots was tried first, & Tesseract
# / read its N, 5, 7, 8, 9 & 0 as other things, so the letters are drawn as smooth strokes.
STROKES = {
  '0': [arc(2, 3, 2, 3, 0, 360, 36)],
  '1': [[(0.9, 1.1), (2.2, 0), (2.2, 6)], [(0.9, 6), (3.5, 6)]],
  '2': [arc(2, 1.7, 2, 1.7, 200, 360, 16) + [(4, 1.7), (0, 6), (4.1, 6)]],
  '3': [arc(2, 1.5, 1.9, 1.5, 200, 450, 24), arc(2, 4.5, 2, 1.5, 270, 520, 24)],
  '4': [[(3.1, 6), (3.1, 0), (0, 4.2), (4.2, 4.2)]],
  '5': [[(3.9, 0), (0.4, 0), (0.1, 2.9)] + arc(1.9, 4.1, 2.1, 1.9, 215, 495, 28)],
  '6': [arc(2.1, 3, 2, 3, 305, 180, 16) + arc(2, 4.2, 2, 1.8, 180, 540, 36)],
  '7': [[(0, 0), (4, 0), (1.4, 6)]],
  '8': [arc(2, 1.5, 1.7, 1.5, 0, 360, 32), arc(2, 4.4, 2, 1.6, 0, 360, 32)],
  '9': [arc(2, 1.8, 2, 1.8, 0, 360, 36), [(4, 1.8), (4, 3.2)] + arc(1.9, 3.2, 2.1, 2.8, 0, 120, 16)],
  'A': [[(0, 6), (2, 0), (4, 6)], [(0.7, 4), (3.3, 4)]],
  'C': [arc(2.2, 3, 2.2, 3, 320, 40, 36)],
  'E': [[(4, 0), (0, 0), (0, 6), (4, 6)], [(0, 3), (3.2, 3)]],
  'G': [arc(2.2, 3, 2.2, 3, 320, 0, 36) + [(4.4, 3.2), (2.5, 3.2)]],
  'I': [[(2, 0), (2, 6)], [(0.9, 0), (3.1, 0)], [(0.9, 6), (3.1, 6)]],
  'L': [[(0, 0), (0, 6), (4, 6)]],
  'N': [[(0, 6), (0, 0), (4, 6), (4, 0)]],
  'O': [arc(2.2, 3, 2.2, 3, 0, 360, 36)],
  'P': [[(0, 6), (0, 0), (2.6, 0)] + arc(2.6, 1.6, 1.4, 1.6, 270, 450, 12) + [(0, 3.2)]],
  'R': [[(0, 6), (0, 0), (2.6, 0)] + arc(2.6, 1.6, 1.4, 1.6, 270, 450, 12) + [(0, 3.2)], [(1.9, 3.2), (4, 6)]],
  'T': [[(0, 0), (4, 0)], [(2, 0), (2, 6)]],
  'V': [[(0, 0), (2, 6), (4, 0)]],
  ' ': []}
GLYPH_ROWS = {}
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Draws a character as rows of grey, from v4.4.9, black on white & smoothed at its edges. Each is drawn once & kept.
def glyph_rows(character, scale=6, width=4):
  if character in GLYPH_ROWS: return GLYPH_ROWS[character]
  box_wide, box_high, margin = int(round(6 * scale)), int(round(6 * scale + 2 * width + 2)), width + 1
  segments = [(first, second) for stroke in STROKES.get(character, []) for first, second in zip(stroke, stroke[1:])]
  rows = []
  for row_number in range(box_high):
    row = bytearray(b'\xff' * box_wide)
    for column in range(box_wide):
      across, down, nearest = (column + 0.5 - margin) / scale, (row_number + 0.5 - margin) / scale, 99.0
      for (first_across, first_down), (second_across, second_down) in segments:
        wide, high = second_across - first_across, second_down - first_down
        length = wide * wide + high * high
        along = 0.0 if length == 0 else max(0.0, min(1.0, ((across - first_across) * wide + (down - first_down) * high) / length))
        nearest = min(nearest, math.hypot(across - first_across - along * wide, down - first_down - along * high))
      row[column] = int(round(255 * (1 - max(0.0, min(1.0, width / 2.0 + 0.5 - nearest * scale)))))
    rows.append(bytes(row))
  GLYPH_ROWS[character] = rows
  return rows
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Draws lines of words as a page sized grey picture, from v4.4.9. Gives its width, its height & its rows.
def page_picture(lines, width=612, height=792):
  rows, top = [bytearray(b'\xff' * width) for _ in range(height)], 50
  for line in lines:
    left = 50
    for character in line.upper():
      glyph = glyph_rows(character)
      for down, glyph_row in enumerate(glyph): rows[top + down][left:left + len(glyph_row)] = glyph_row
      left += len(glyph[0])
    top += 60
  return width, height, b''.join(bytes(row) for row in rows)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Writes a PDF of the pages given, from v4.4.9, each a line of words: as text where scanned is False, & as a picture of the words, a
# / scan with no text in it, where it is True. A scan's first word is drawn on a line of its own. Every page is Letter sized, but where the
# / sizes are given, & the words of a page of text are then in its far corner, at the bottom & to the right. A PDF is made by hand, so nothing
# / is fetched or installed.
def write_pdf(path, page_words, scanned, sizes=()):
  bodies, kids = [], []
  def add(body):
    bodies.append(body)
    return len(bodies)
  font = add(b'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>')
  for number, words in enumerate(page_words):
    wide, high = sizes[number] if sizes else (612, 792)
    if scanned:
      width, height, pixels = page_picture(words.split(' ', 1))
      packed = zlib.compress(pixels)
      picture = add(b'<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length %d >>\nstream\n' % (width, height, len(packed)) + packed + b'\nendstream')
      stream = b'q 612 0 0 792 0 0 cm /Im0 Do Q'
      resources = b'/XObject << /Im0 %d 0 R >>' % picture
    else:
      stream = b'BT /F1 28 Tf %d %d Td (' % ((wide - 300, 40) if sizes else (40, 740)) + words.encode('ascii') + b') Tj ET'
      resources = b'/Font << /F1 %d 0 R >>' % font
    content = add(b'<< /Length %d >>\nstream\n' % len(stream) + stream + b'\nendstream')
    kids.append(add(b'<< /Type /Page /Parent PARENT /MediaBox [0 0 %d %d] /Resources << ' % (wide, high) + resources + b' >> /Contents %d 0 R >>' % content))
  parent = add(b'<< /Type /Pages /Kids [' + b' '.join(b'%d 0 R' % kid for kid in kids) + b'] /Count %d >>' % len(kids))
  catalog = add(b'<< /Type /Catalog /Pages %d 0 R >>' % parent)
  document, offsets = bytearray(b'%PDF-1.4\n%\xe2\xe3\xcf\xd3\n'), []
  for number, body in enumerate(bodies, 1):
    offsets.append(len(document))
    document += b'%d 0 obj\n' % number + body.replace(b'/Parent PARENT', b'/Parent %d 0 R' % parent) + b'\nendobj\n'
  table = len(document)
  document += b'xref\n0 %d\n0000000000 65535 f \n' % (len(bodies) + 1) + b''.join(b'%010d 00000 n \n' % offset for offset in offsets)
  document += b'trailer\n<< /Size %d /Root %d 0 R >>\nstartxref\n%d\n%%%%EOF\n' % (len(bodies) + 1, catalog, table)
  open(path, 'wb').write(bytes(document))
  return path
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Counts the pictures in a gif, a tif or tiff, a webp or an ico, from v4.4.9, by reading the file itself, so no ImageMagick is asked.
# / Gives -1 where the file is none of them or cannot be read.
def picture_count(path):
  try: data = open(path, 'rb').read()
  except OSError: return -1
  if data[:4] == b'\x00\x00\x01\x00' and len(data) >= 6: return struct.unpack('<H', data[4:6])[0]
  if data[:4] in (b'II*\x00', b'MM\x00*'):
    order, count, seen = ('<' if data[:2] == b'II' else '>'), 0, set()
    offset = struct.unpack(order + 'I', data[4:8])[0]
    while offset and offset not in seen and offset + 2 <= len(data):
      seen.add(offset)
      entries = struct.unpack(order + 'H', data[offset:offset + 2])[0]
      count += 1
      offset = struct.unpack(order + 'I', data[offset + 2 + entries * 12:offset + 6 + entries * 12])[0]
    return count
  if data[:4] == b'RIFF' and data[8:12] == b'WEBP':
    position, frames = 12, 0
    while position + 8 <= len(data):
      kind, size = data[position:position + 4], struct.unpack('<I', data[position + 4:position + 8])[0]
      if kind == b'ANMF': frames += 1
      position += 8 + size + (size & 1)
    return frames if frames > 0 else 1
  if data[:6] in (b'GIF87a', b'GIF89a'):
    position, frames = 13 + ((3 << ((data[10] & 7) + 1)) if data[10] & 128 else 0), 0
    while position < len(data):
      if data[position] == 0x2C:
        frames += 1
        flags = data[position + 9]
        position += 10 + ((3 << ((flags & 7) + 1)) if flags & 128 else 0) + 1
      elif data[position] == 0x21: position += 2
      elif data[position] == 0x3B: return frames
      else: return -1
      while position < len(data) and data[position] != 0: position += data[position] + 1
      position += 1
    return frames
  return -1
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the width & the height a viewer shows a webp of several pictures at, from v4.4.9, as the file itself says, or None where it says neither.
def webp_size(path):
  try: data = open(path, 'rb').read(32)
  except OSError: return None
  if data[:4] != b'RIFF' or data[8:16] != b'WEBPVP8X' or len(data) < 30: return None
  return int.from_bytes(data[24:27], 'little') + 1, int.from_bytes(data[27:30], 'little') + 1
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Unpacks one gif picture's codes into its pixels' colour numbers, from v4.4.9.
def gif_pixels(packed, smallest, wanted):
  clear, stop = 1 << smallest, (1 << smallest) + 1
  words, size, last, pixels = [bytes([number]) for number in range(clear)] + [b'', b''], smallest + 1, b'', bytearray()
  held, bits, position = 0, 0, 0
  while len(pixels) < wanted:
    while bits < size and position < len(packed):
      held |= packed[position] << bits
      bits, position = bits + 8, position + 1
    if bits < size: break
    code, held, bits = held & ((1 << size) - 1), held >> size, bits - size
    if code == clear: words, size, last = words[:stop + 1], smallest + 1, b''
    elif code == stop: break
    else:
      word = words[code] if code < len(words) else last + last[:1]
      pixels += word
      if last and len(words) < 4096: words.append(last + word[:1])
      if len(words) == 1 << size and size < 12: size += 1
      last = word
  return bytes(pixels)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives chosen pictures of a gif or an uncompressed tif as grey, from v4.4.9, by reading the file itself, each as its width, its height
# / & its pixels, 0 black & 255 white, with what is see through as white. A picture it cannot read is None.
def grey_pictures(path, chosen):
  try: data = open(path, 'rb').read()
  except OSError: return [None for number in chosen]
  found = {}
  def grey(red, green, blue): return (red * 299 + green * 587 + blue * 114) // 1000
  if data[:4] in (b'II*\x00', b'MM\x00*'):
    order, number = ('<' if data[:2] == b'II' else '>'), 0
    offset = struct.unpack(order + 'I', data[4:8])[0]
    while offset:
      entries = struct.unpack(order + 'H', data[offset:offset + 2])[0]
      if number in chosen:
        tags = {}
        for entry in range(entries):
          tag, kind, count = struct.unpack(order + 'HHI', data[offset + 2 + entry * 12:offset + 10 + entry * 12])
          if kind not in (3, 4): continue
          wide = 2 if kind == 3 else 4
          at = offset + 10 + entry * 12 if wide * count <= 4 else struct.unpack(order + 'I', data[offset + 10 + entry * 12:offset + 14 + entry * 12])[0]
          tags[tag] = struct.unpack(order + str(count) + ('H' if kind == 3 else 'I'), data[at:at + wide * count])
        width, height, samples = tags.get(256, (0,))[0], tags.get(257, (0,))[0], tags.get(277, (1,))[0]
        raw = b''.join(data[start:start + size] for start, size in zip(tags.get(273, ()), tags.get(279, ())))
        if tags.get(259, (1,))[0] == 1 and tags.get(258, (1,))[0] == 8 and tags.get(262, (0,))[0] in (1, 2) and len(raw) >= width * height * samples:
          colours = 3 if tags[262][0] == 2 else 1
          pixels = raw[0:width * height * samples:samples] if colours == 1 else bytes(grey(*raw[at:at + 3]) for at in range(0, width * height * samples, samples))
          if samples > colours: pixels = bytes(value if clear > 127 else 255 for value, clear in zip(pixels, raw[samples - 1:width * height * samples:samples]))
          found[number] = (width, height, pixels)
      number += 1
      offset = struct.unpack(order + 'I', data[offset + 2 + entries * 12:offset + 6 + entries * 12])[0]
  elif data[:6] in (b'GIF87a', b'GIF89a'):
    shared = data[13:13 + (3 << ((data[10] & 7) + 1))] if data[10] & 128 else b''
    position, number, see_through = 13 + len(shared), 0, -1
    while position < len(data) and data[position] in (0x2C, 0x21):
      picture = data[position] == 0x2C
      if picture:
        width, height, flags = struct.unpack('<HHB', data[position + 5:position + 10])
        table = data[position + 10:position + 10 + (3 << ((flags & 7) + 1))] if flags & 128 else shared
        smallest = data[position + 10 + (len(table) if flags & 128 else 0)]
        position += 11 + (len(table) if flags & 128 else 0)
      else:
        if data[position + 1] == 0xF9: see_through = data[position + 6] if data[position + 3] & 1 else -1
        position += 2
      parts = []
      while position < len(data) and data[position] != 0:
        parts.append(data[position + 1:position + 1 + data[position]])
        position += data[position] + 1
      position += 1
      if picture:
        if number in chosen and not flags & 64:
          shades = bytes(255 if at == see_through or at * 3 + 3 > len(table) else grey(*table[at * 3:at * 3 + 3]) for at in range(256))
          pixels = gif_pixels(b''.join(parts), smallest, width * height).translate(shades)
          if len(pixels) == width * height: found[number] = (width, height, pixels)
        number += 1
  return [found.get(number) for number in chosen]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives every picture of a gif as a viewer shows it, from v4.4.9, each drawn over what the one before it left, as its width, its height &
# / its pixels, 0 black & 255 white, with what is see through as white. Each picture says what becomes of it before the next: 2 takes it
# / away, & 0 & 1 leave it. Gives an empty list where the file is not a gif or a picture of it cannot be read.
def gif_shown(path):
  try: data = open(path, 'rb').read()
  except OSError: return []
  if data[:6] not in (b'GIF87a', b'GIF89a'): return []
  wide, high = struct.unpack('<HH', data[6:10])
  shared = data[13:13 + (3 << ((data[10] & 7) + 1))] if data[10] & 128 else b''
  canvas, shown, position, see_through, leaves = bytearray(b'\xff' * wide * high), [], 13 + len(shared), -1, 0
  while position < len(data) and data[position] in (0x2C, 0x21):
    picture = data[position] == 0x2C
    if picture:
      left, top, width, height, flags = struct.unpack('<HHHHB', data[position + 1:position + 10])
      own = 3 << ((flags & 7) + 1) if flags & 128 else 0
      table, smallest = (data[position + 10:position + 10 + own] if own else shared), data[position + 10 + own]
      position += 11 + own
    else:
      if data[position + 1] == 0xF9: see_through, leaves = (data[position + 6] if data[position + 3] & 1 else -1), (data[position + 3] >> 2) & 7
      position += 2
    parts = []
    while position < len(data) and data[position] != 0:
      parts.append(data[position + 1:position + 1 + data[position]])
      position += data[position] + 1
    position += 1
    if not picture: continue
    numbers = gif_pixels(b''.join(parts), smallest, width * height)
    if len(numbers) != width * height or flags & 64 or left + width > wide or top + height > high: return []
    shades = [255 if at * 3 + 3 > len(table) else (table[at * 3] * 299 + table[at * 3 + 1] * 587 + table[at * 3 + 2] * 114) // 1000 for at in range(256)]
    for row in range(height):
      start = (top + row) * wide + left
      for column, number in enumerate(numbers[row * width:(row + 1) * width]):
        if number != see_through: canvas[start + column] = shades[number]
    shown.append((wide, high, bytes(canvas)))
    if leaves == 2:
      for row in range(height): canvas[(top + row) * wide + left:(top + row) * wide + left + width] = b'\xff' * width
  return shown
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says which of the pages chosen, counted from 1, a gif or a tif does not show as a scan's own picture of that page, from v4.4.9. A pixel
# / is wrong where it is on the other side of grey. A right page has none & the page after it has 368 or more, so a page is wrong past 100.
# / A count of pictures sees none of this: an ImageMagick that met its policy's limit while it wrote a gif left every picture in it
# / black, & the count was right.
def pages_shown_wrong(path, name, chosen):
  wrong = []
  for number, picture in zip(chosen, grey_pictures(path, [number - 1 for number in chosen])):
    width, height, pixels = page_picture([name, 'PAGE %d' % number])
    if picture is None or picture[:2] != (width, height): wrong.append(number)
    elif sum((shown > 127) != (drawn > 127) for shown, drawn in zip(picture[2], pixels)) > 100: wrong.append(number)
  return wrong
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Writes a gif saved as what changes, from v4.4.9: a first picture as large as the canvas, in white, & after it squares of 8 by 8 in black, each
# / somewhere else. One colour, count times over, is packed as codes that each stand for one pixel more than the code before.
def write_changes(path, side, count):
  def packed(colour, pixels):
    codes, held, bits, width, out = [], 0, 0, 3, bytearray()
    while pixels > 0:
      codes.append((4, 0))
      for length in range(1, 4092):
        taken = min(length, pixels)
        codes.append((colour if taken == 1 else 4 + taken, length))
        pixels -= taken
        if pixels == 0: break
    for code, length in codes + [(5, 0)]:
      held, bits = held | code << bits, bits + width
      while bits >= 8: out.append(held & 255); held, bits = held >> 8, bits - 8
      if length == 0: width = 3
      elif 5 + length == 1 << width and width < 12: width += 1
    out.append(held & 255)
    return b'\x02' + b''.join(bytes([len(out[at:at + 255])]) + bytes(out[at:at + 255]) for at in range(0, len(out), 255)) + b'\x00'
  parts = [b'GIF89a' + struct.pack('<HHBBB', side, side, 0xF1, 0, 0) + bytes((255, 255, 255, 0, 0, 0, 90, 90, 90, 180, 180, 180)), b'\x21\xFF\x0BNETSCAPE2.0\x03\x01\x00\x00\x00']
  for number in range(count):
    left, top, wide = (0, 0, side) if number == 0 else ((number * 37) % (side - 8), (number * 53) % (side - 8), 8)
    parts.append(b'\x21\xF9\x04\x04\x0A\x00\x00\x00\x2C' + struct.pack('<HHHHB', left, top, wide, wide, 0) + packed(0 if number == 0 else 1, wide * wide))
  open(path, 'wb').write(b''.join(parts) + b'\x3B')
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Writes a tga of 8064 by 6048 pixels, which is 48 megapixels, from v4.4.9: 63 blocks of colour across, 128 pixels wide each, & every row
# / its own. It is packed, so it is small to hand over & large to hold. Gives each row's blocks, as red, green & blue.
def write_large_picture(path):
  width, height, blocks = 8064, 6048, 63
  chooser, rows, packed = random.Random(449), [], [struct.pack('<BBBHHBHHHHBB', 0, 0, 10, 0, 0, 0, 0, 0, width, height, 24, 0x20)]
  for row in range(height):
    colours = [(chooser.randrange(1, 256), chooser.randrange(1, 256), chooser.randrange(1, 256)) for block in range(blocks)]
    rows.append(colours)
    packed.append(b''.join(bytes((255, blue, green, red)) for red, green, blue in colours))
  open(path, 'wb').write(b''.join(packed))
  return rows
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says how many rows of a png are not the rows write_large_picture() gave, from v4.4.9, by reading the file itself. Gives -1 where it is not
# / a png of that size with 8 bits of red, green & blue. A picture left black, or black from some row on, has the right size & opens.
# / A png holds each row as what it differs by from the pixel before, the row above or both, by the way the row names. What a right row would
# / be held as is worked out from the colours, which is quick because a row is flat but at the edges of its blocks, & compared with it.
def rows_shown_wrong(path, rows):
  data = open(path, 'rb').read()
  width, height, blocks = 8064, len(rows), 63
  if data[:8] != b'\x89PNG\r\n\x1a\n' or struct.unpack('>IIBBBBB', data[16:29]) != (width, height, 8, 2, 0, 0, 0): return -1
  position, parts = 8, []
  while position + 8 <= len(data):
    size, kind = struct.unpack('>I', data[position:position + 4])[0], data[position + 4:position + 8]
    if kind == b'IDAT': parts.append(data[position + 8:position + 8 + size])
    position += 12 + size
  try: raw = zlib.decompress(b''.join(parts))
  except zlib.error: return height
  stride, wrong, above, flat = width * 3, 0, [(0, 0, 0)] * blocks, bytes(381)
  for row, colours in enumerate(rows):
    line = raw[row * (stride + 1):(row + 1) * (stride + 1)]
    if len(line) != stride + 1: return wrong + height - row
    held, parts = line[0], []
    for block, colour in enumerate(colours):
      before, corner = (colours[block - 1], above[block - 1]) if block > 0 else ((0, 0, 0), (0, 0, 0))
      if held == 0: parts.append(bytes(colour) * 128)
      elif held == 1: parts.append(bytes((new - left) & 255 for new, left in zip(colour, before)) + flat)
      elif held == 2: parts.append(bytes((new - up) & 255 for new, up in zip(colour, above[block])) * 128)
      elif held == 3: parts.append(bytes((new - ((left + up) >> 1)) & 255 for new, left, up in zip(colour, before, above[block])) + bytes((new - ((new + up) >> 1)) & 255 for new, up in zip(colour, above[block])) * 127)
      else:
        edge = []
        for new, left, up, over in zip(colour, before, above[block], corner):
          ways = (abs(up - over), abs(left - over), abs(left + up - over - over))
          edge.append((new - (left if ways[0] <= ways[1] and ways[0] <= ways[2] else (up if ways[1] <= ways[2] else over))) & 255)
        parts.append(bytes(edge) + flat)
    if line[1:] != b''.join(parts): wrong += 1
    above = colours
  return wrong
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Asks for OCR of the files a session holds as the page does, from v4.4.9, by the method named. Gives what the core replied.
def ocr_held(tokens, names, extension, output_base, method):
  fields = ['--data-urlencode', 'Token1=' + tokens[0], '--data-urlencode', 'Token2=' + tokens[1]]
  for name in names: fields += ['--data-urlencode', ('pdfworkSelected[]=' if len(names) > 1 else 'pdfworkSelected=') + name]
  fields += ['--data-urlencode', 'userpdfconvertfilename=' + output_base, '--data-urlencode', 'pdfextension=' + extension, '--data-urlencode', 'method=' + str(method)]
  return curl(fields + [URL])
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the pages a text names, each as its document & its number, in the order the text names them, from v4.4.9.
def pages_named(path):
  try: text = open(path, 'r', encoding='utf-8', errors='replace').read()
  except OSError: return []
  return [(name, int(number)) for name, number in re.findall(r'\b(LETTER|INVOICE|NOTICE|REPORT)\s+PAGE\s+(\d+)\b', text)]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 4. A PDF's pages, from v4.4.9.
def part_four(report):
  if not reported_ready(report, 'ImageMagick, images') or not reported_ready(report, 'Tesseract, OCR') or reported_failed(report, 'Ghostscript, PDF pages') or reported_failed(report, 'PDFInfo, PDF pages'):
    print('SKIP  4 A PDF\'s pages: -v does not report ImageMagick, Tesseract, Ghostscript & PDFInfo ready on this installation.', flush=True)
    return
  if reported_not_offered(report, 'OCR') or reported_not_offered(report, 'Image'):
    print('SKIP  4 A PDF\'s pages: -v says OCR or Image is not offered on this installation.', flush=True)
    return
  try: named = subprocess.run(['magick', '-version'], capture_output=True, text=True, timeout=60).stdout.splitlines()[:1]
  except (OSError, subprocess.SubprocessError): named = []
  print('NOTE  4 The installation\'s ImageMagick: ' + (named[0] if named else 'none this machine runs as magick') + '.', flush=True)
  def pages(name, count): return ['%s PAGE %d' % (name, number) for number in range(1, count + 1)]
  def expected(name, count): return [(name, number) for number in range(1, count + 1)]
  def read_back(output_base):
    made = sorted(outputs_named(output_base + '.txt'), key=os.path.getmtime, reverse=True)
    return pages_named(made[0]) if made else None
  tokens = new_session()
  scan3 = write_pdf(os.path.join(WORK, 'letter-3.pdf'), pages('LETTER', 3), True)
  scan11 = write_pdf(os.path.join(WORK, 'invoice-11.pdf'), pages('INVOICE', 11), True)
  for path in (scan3, scan11): upload(tokens, path)
  for number, (name, count, path, method, method_name) in enumerate((('LETTER', 3, scan3, 0, 'automatic'), ('LETTER', 3, scan3, 2, 'advanced'),
      ('INVOICE', 11, scan11, 0, 'automatic'), ('INVOICE', 11, scan11, 2, 'advanced')), 1):
    output_base = RUN + '-scan%d-%s' % (count, method_name)
    reply = ocr_held(tokens, [os.path.basename(path)], 'txt', output_base, method)
    got = read_back(output_base)
    check('4.%d a scan of %d pages gives every page, each once & in order, by the %s method' % (number, count, method_name), got == expected(name, count), (got, reply[-300:]))
  pictures = write_pdf(os.path.join(WORK, 'notice-3.pdf'), pages('NOTICE', 3), True)
  upload(tokens, pictures)
  for number, extension in enumerate(('tif', 'tiff', 'gif', 'webp', 'ico'), 5):
    output_base = RUN + '-pictures-' + extension
    reply, made = convert_reply(tokens, os.path.basename(pictures), 'Image', extension, output_base)
    count = picture_count(made[0]) if made else None
    wrong = pages_shown_wrong(made[0], 'NOTICE', (1, 2, 3)) if made and extension in ('tif', 'tiff', 'gif') else []
    check('4.%d a PDF of 3 pages gives 3 pictures as a %s, each its own page' % (number, extension), count == 3 and wrong == [], (count, wrong, reply[-300:]))
  # / Two scans in one request, & two scans of one name in one session, Purple_Team HOLD-0008 grounds 2 & 3.
  for number, (first, second) in enumerate(((('LETTER', 3), ('INVOICE', 3)), (('LETTER', 2), ('INVOICE', 5)), (('LETTER', 5), ('INVOICE', 2))), 10):
    paths = [write_pdf(os.path.join(WORK, 'pair%d-%s.pdf' % (number, name.lower())), pages(name, count), True) for name, count in (first, second)]
    for path in paths: upload(tokens, path)
    output_base = RUN + '-pair%d' % number
    reply = ocr_held(tokens, [os.path.basename(path) for path in paths], 'txt', output_base, 2)
    made = sorted(outputs_named(output_base + '.txt') + outputs_named(output_base + '_1.txt'), key=lambda path: os.path.basename(path))
    got = [pages_named(path) for path in made]
    shape = 'as long as each other' if first[1] == second[1] else ('the shorter first' if first[1] < second[1] else 'the longer first')
    check('4.%d two scans in one request, %s, each give their own pages, all of them, once, & nothing else' % (number, shape),
      got == [expected(*first), expected(*second)], (got, reply[-300:]))
  for number, (first, second) in enumerate(((('INVOICE', 5), ('LETTER', 3)), (('INVOICE', 1), ('LETTER', 3))), 13):
    got = []
    for name, count in (first, second):
      path = write_pdf(os.path.join(WORK, 'scan.pdf'), pages(name, count), True)
      # / The scan before it is deleted first, as a user does it, because from v4.5.0 an upload no longer takes the place of a file of its name.
      if number > 13 or got != []: asked(tokens, [('filesToDelete', 'scan.pdf')])
      upload(tokens, path)
      output_base = RUN + '-again%d-%s' % (number, name.lower())
      reply = ocr_held(tokens, ['scan.pdf'], 'txt', output_base, 2)
      got.append(read_back(output_base))
    shape = 'with fewer pages than the first' if second[1] < first[1] else 'with more pages than the first'
    check('4.%d a second scan of a name the session read before gives its own pages, %s' % (number, shape), got[1] == expected(*second), (got, reply[-300:]))
  # / Long PDFs, around the 128 pages the Image pipeline reads by their numbers, & one longer than a scan may be. OCR reads one page at a time,
  # / so it gives every page of each. A picture of many pages gives every page, each its own, or the user is told it did not: it is held whole
  # / in the memory an image is allowed, which as shipped is enough for the first two below, & no ImageMagick writes a gif of 128 under the
  # / policy.
  for count in (60, 100, 127, 128, 130): upload(tokens, write_pdf(os.path.join(WORK, 'report-%d.pdf' % count), pages('REPORT', count), True))
  for number, count in enumerate((127, 128, 130), 15):
    output_base = RUN + '-long%d' % count
    reply = ocr_held(tokens, ['report-%d.pdf' % count], 'txt', output_base, 2)
    got = read_back(output_base)
    check('4.%d a PDF of %d pages gives every page by OCR, each once & in order' % (number, count), got == expected('REPORT', count), ((got or [])[-3:], len(got or []), reply[-300:]))
  for number, (count, extension, always) in enumerate(((60, 'gif', True), (100, 'tif', True), (127, 'gif', False), (128, 'gif', False), (128, 'tif', False), (130, 'gif', False), (130, 'tif', False)), 18):
    mark = log_mark()
    reply, made = convert_reply(tokens, 'report-%d.pdf' % count, 'Image', extension, RUN + '-long%d' % count)
    pictures_made = picture_count(made[0]) if made else None
    wrong = pages_shown_wrong(made[0], 'REPORT', (1, 2, count // 2, count - 1, count)) if made else []
    refused = made == [] and re.search(r'-8005,', logged_since(mark)) is not None and 'Failed' in reply
    if not always: print('NOTE  4 A PDF of %d pages to %s: %s.' % (count, extension, 'every page' if pictures_made == count and wrong == [] else ('no picture, & the user is told' if refused else 'neither every page nor an error')), flush=True)
    check('4.%d a PDF of %d pages gives a %s of %d, each its own page%s' % (number, count, extension, count, '' if always else ', or none & the user is told'),
      (pictures_made == count and wrong == []) or (refused and not always), (pictures_made, wrong, reply[-300:]))
  path = write_pdf(os.path.join(WORK, 'letter-blank.pdf'), ['LETTER PAGE 1', ' ', 'LETTER PAGE 3'], True)
  upload(tokens, path)
  output_base = RUN + '-blank'
  reply = ocr_held(tokens, [os.path.basename(path)], 'txt', output_base, 2)
  got = read_back(output_base)
  check('4.25 a scan with a blank page gives the pages around it, in order', got == [('LETTER', 1), ('LETTER', 3)], (got, reply[-300:]))
  path = write_pdf(os.path.join(WORK, 'report-1001.pdf'), pages('REPORT', 1001), False)
  upload(tokens, path)
  output_base, mark, started = RUN + '-long1001', log_mark(), time.time()
  reply = ocr_held(tokens, [os.path.basename(path)], 'txt', output_base, 2)
  logged = logged_since(mark)
  check('4.26 a PDF of 1001 pages is refused by the advanced method before a page is drawn, & error 15019 says so',
    read_back(output_base) is None and re.search(r'-15019,', logged) is not None and 'The converter (IM-1)' not in logged and 'using method 2' not in logged, (int(time.time() - started), reply[-300:]))
  # / A picture that takes most of the memory an image is allowed. A png is held twice as it is written, & as shipped that is more than it is
  # / allowed, so it is whole, where a server allows more, or none & the user is told. One left black has the right size, & opens.
  path = os.path.join(WORK, 'large.tga')
  rows = write_large_picture(path)
  upload(tokens, path)
  reply, made = convert_reply(tokens, 'large.tga', 'Image', 'jpg', RUN + '-large')
  check('4.27 a picture of 48 megapixels gives a jpg', len(made) == 1 and open(made[0], 'rb').read(3) == b'\xff\xd8\xff' and os.path.getsize(made[0]) > 1000000, ([os.path.getsize(one) for one in made], reply[-300:]))
  mark = log_mark()
  reply, made = convert_reply(tokens, 'large.tga', 'Image', 'png', RUN + '-large')
  wrong = rows_shown_wrong(made[0], rows) if made else None
  refused = made == [] and re.search(r'-800[07],', logged_since(mark)) is not None and 'Failed' in reply
  print('NOTE  4 A picture of 48 megapixels to png: %s.' % ('whole' if wrong == 0 else ('none, & the user is told' if refused else 'neither whole nor an error')), flush=True)
  check('4.28 a picture of 48 megapixels gives a png whole, or none & the user is told', wrong == 0 or refused, (wrong, reply[-300:]))
  # / A page of text is ink with nothing behind it, so in a gif the pages before it show through where they are not taken away. A tif keeps
  # / each page apart, so each picture, drawn as a viewer draws it, is held to that page of the PDF's own tif. A pixel is wrong where it is on
  # / the other side of grey, & a page past 100 of them.
  upload(tokens, write_pdf(os.path.join(WORK, 'words-3.pdf'), ['LETTER PAGE 1', 'INVOICE PAGE 2', 'NOTICE PAGE 3'], False))
  reply, apart = convert_reply(tokens, 'words-3.pdf', 'Image', 'tif', RUN + '-words')
  wanted = grey_pictures(apart[0], (0, 1, 2)) if apart else []
  reply, made = convert_reply(tokens, 'words-3.pdf', 'Image', 'gif', RUN + '-words')
  shown = gif_shown(made[0]) if made else []
  wrong = [number for number, (one, page) in enumerate(zip(shown, wanted), 1) if page is None or one[:2] != page[:2] or sum((seen > 127) != (drawn > 127) for seen, drawn in zip(one[2], page[2])) > 100]
  check('4.29 a gif of a PDF of 3 pages of text shows each page alone', len(wanted) == 3 and len(shown) == 3 and wrong == [], (wrong, len(wanted), len(shown), reply[-300:]))
  # / A gif & a webp show nothing past the edges they give themselves, & each page of this PDF has its words in its far corner. The second is the
  # / largest, so its words are lost where the first page's edges are kept. A page is held to the tif's where it is, & to white around it.
  sizes = ((612, 792), (1000, 900), (612, 792))
  upload(tokens, write_pdf(os.path.join(WORK, 'sizes-3.pdf'), ['LETTER PAGE 1', 'INVOICE PAGE 2', 'NOTICE PAGE 3'], False, sizes))
  reply, apart = convert_reply(tokens, 'sizes-3.pdf', 'Image', 'tif', RUN + '-sizes')
  wanted = [page for page in (grey_pictures(apart[0], (0, 1, 2)) if apart else []) if page is not None]
  reply, made = convert_reply(tokens, 'sizes-3.pdf', 'Image', 'gif', RUN + '-sizes')
  shown = gif_shown(made[0]) if made else []
  largest = (max([page[0] for page in wanted] + [0]), max([page[1] for page in wanted] + [0]))
  wrong = []
  for number, (one, page) in enumerate(zip(shown, wanted), 1):
    if one[:2] != largest or min(page[2]) > 127: wrong.append(number)
    else:
      placed = b''.join((page[2][row * page[0]:(row + 1) * page[0]] if row < page[1] else b'').ljust(one[0], b'\xff') for row in range(one[1]))
      if sum((seen > 127) != (drawn > 127) for seen, drawn in zip(one[2], placed)) > 100: wrong.append(number)
  check('4.30 a gif of a PDF whose second page is larger than its first shows each page whole', len(wanted) == 3 and len(shown) == 3 and wrong == [], (wrong, largest, [one[:2] for one in shown], reply[-300:]))
  reply, made = convert_reply(tokens, 'sizes-3.pdf', 'Image', 'webp', RUN + '-sizes')
  check('4.31 a webp of it has room for the larger page', made != [] and picture_count(made[0]) == 3 and webp_size(made[0]) == largest, (largest, webp_size(made[0]) if made else None, reply[-300:]))
  # / Pictures that hold only what changes, & pages of very different sizes, are each laid out as large as the whole. Each gives every picture, or
  # / none & the user is told, & takes no more than half again what an image is allowed. The first is small enough for any server.
  write_changes(os.path.join(WORK, 'changes-small.gif'), 300, 60)
  upload(tokens, os.path.join(WORK, 'changes-small.gif'))
  reply, made = convert_reply(tokens, 'changes-small.gif', 'Image', 'webp', RUN + '-changes-small')
  check('4.32 a gif of 60 pictures that hold only what changes gives a webp of them all', made != [] and picture_count(made[0]) == 60 and webp_size(made[0]) == (300, 300), (picture_count(made[0]) if made else None, reply[-300:]))
  allowed = image_megabytes()
  if allowed == 0: print('SKIP  4.33 to 4.35 the memory a webp takes: config.php holds conversions to none on this installation.', flush=True)
  else:
    write_changes(os.path.join(WORK, 'changes-large.gif'), 2000, 100)
    small = [(100, 100)] * 100
    write_pdf(os.path.join(WORK, 'large-first.pdf'), ['PAGE'] * 101, False, [(2000, 2000)] + small)
    write_pdf(os.path.join(WORK, 'large-last.pdf'), ['PAGE'] * 101, False, small + [(2000, 2000)])
    for number, (name, what, count) in enumerate((('changes-large.gif', 'a gif of 100 pictures that hold only what changes on a canvas of 2000 by 2000', 100), ('large-first.pdf', 'a PDF of 101 pages whose first is far larger than the rest', 101),
      ('large-last.pdf', 'a PDF of 101 pages whose last is far larger than the rest', 101)), 33):
      upload(tokens, os.path.join(WORK, name))
      mark = log_mark()
      (reply, made), taken = memory_taken(lambda: convert_reply(tokens, name, 'Image', 'webp', RUN + '-' + name[:-4]))
      whole = made != [] and picture_count(made[0]) == count and webp_size(made[0]) == (2000, 2000)
      refused = made == [] and re.search(r'-800[057],', logged_since(mark)) is not None and 'Failed' in reply
      print('NOTE  4 %s to webp: %s, & %d MB of the %d an image is allowed.' % (what[0].upper() + what[1:], 'every picture' if whole else ('none, & the user is told' if refused else 'neither every picture nor an error'), taken, allowed), flush=True)
      check('4.%d %s gives a webp of every picture, or none & the user is told, & takes no more than half again what an image is allowed' % (number, what), (whole or refused) and taken <= allowed * 3 // 2, (taken, allowed, reply[-300:]))
  # / A webp is made of 128 pages at most. A tif is made of any number the server can hold, by an ImageMagick that reads a PDF handed to it
  # / whole, as one of more than 128 pages is. One that reads a single page of it gives none, & 8005 says so.
  path = write_pdf(os.path.join(WORK, 'small-201.pdf'), ['PAGE'] * 201, False, [(100, 100)] * 200 + [(1000, 1000)])
  upload(tokens, path)
  mark = log_mark()
  reply, made = convert_reply(tokens, 'small-201.pdf', 'Image', 'webp', RUN + '-small-201')
  logged = logged_since(mark)
  check('4.36 a PDF of 201 pages is not begun as a webp, the user is told & 8008 says why', made == [] and 'Conversion Failed' in reply and re.search(r'-8008,', logged) is not None and 'Converting image.' not in logged, (len(made), reply[-300:]))
  mark = log_mark()
  reply, made = convert_reply(tokens, 'small-201.pdf', 'Image', 'tif', RUN + '-small-201')
  whole = made != [] and picture_count(made[0]) == 201
  refused = made == [] and re.search(r'-8005,', logged_since(mark)) is not None and 'Failed' in reply
  print('NOTE  4 A PDF of 201 pages to tif: %s.' % ('every page' if whole else ('no picture, & the user is told' if refused else 'neither every page nor an error')), flush=True)
  check('4.37 & gives a tif of every page, or none & the user is told', whole or refused, (picture_count(made[0]) if made else None, reply[-300:]))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Says whether an iso image's boot file is one a BIOS can start, from v4.4.9, by reading the image itself. Its boot record leads to a
# / catalogue, the catalogue to a boot file that is loaded as it is, & the boot file says where the image & itself are, how long it is & what its
# / words add up to. Mkisofs writes that in it as it makes the image, & ISOLINUX stops without it.
def iso_boots(path):
  try: data = open(path, 'rb').read()
  except OSError: return False
  record = data[17 * 2048:18 * 2048]
  if record[:6] != b'\x00CD001' or record[7:30] != b'EL TORITO SPECIFICATION': return False
  catalogue = struct.unpack('<I', record[71:75])[0] * 2048
  if data[catalogue:catalogue + 1] != b'\x01' or data[catalogue + 30:catalogue + 34] != b'\x55\xaa\x88\x00': return False
  start = struct.unpack('<I', data[catalogue + 40:catalogue + 44])[0]
  held = data[start * 2048:]
  if len(held) < 64: return False
  image_begins, file_begins, length, total = struct.unpack('<4I', held[8:24])
  if image_begins != 16 or file_begins != start or not 64 < length <= len(held): return False
  words = held[64:length] + b'\x00' * (-length % 4)
  return total == sum(struct.unpack('<%dI' % (len(words) // 4), words)) & 0xFFFFFFFF
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the bytes an iso image starts a computer from by UEFI, from v4.4.9, by reading the image itself, or None where it has none. Its boot
# / catalogue names a platform for the entry after its head & another in the head of each section, & UEFI's is 0xEF.
def iso_uefi_loader(path):
  try: data = open(path, 'rb').read()
  except OSError: return None
  record = data[17 * 2048:18 * 2048]
  if record[:6] != b'\x00CD001' or record[7:30] != b'EL TORITO SPECIFICATION': return None
  position = struct.unpack('<I', record[71:75])[0] * 2048
  platform = data[position + 1] if data[position:position + 1] == b'\x01' else -1
  for number in range(1, 64):
    entry = data[position + number * 32:position + number * 32 + 32]
    if len(entry) < 32 or entry == b'\x00' * 32: return None
    if entry[0] in (0x90, 0x91): platform = entry[1]
    elif entry[0] == 0x88 and platform == 0xEF:
      count, start = struct.unpack('<HI', entry[6:12])
      return data[start * 2048:start * 2048 + count * 512]
  return None
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 5. Archives, from v4.4.9.
def part_five(report):
  if not reported_ready(report, '7-Zip, all extraction'):
    print('SKIP  5 Archives: -v does not report 7-Zip ready on this installation.', flush=True)
    return
  if reported_not_offered(report, 'Archive') or reported_not_offered(report, 'Extractor'):
    print('SKIP  5 Archives: -v says Archive or Extractor is not offered on this installation.', flush=True)
    return
  tokens = new_session()
  # / A bootable image of a zip that has no boot file, which is given the application's, & of one that brings its own, read only as a disc's are.
  loader = os.path.join(application_folder(), 'Resources', 'Bootloaders', 'isolinux')
  boot_file, boot_module = open(os.path.join(loader, 'isolinux.bin'), 'rb').read(), open(os.path.join(loader, 'extra', 'ldlinux.c32'), 'rb').read()
  for name, holds in (('disc', {}), ('own-disc', {'isolinux/isolinux.bin': boot_file, 'isolinux/ldlinux.c32': boot_module})):
    with zipfile.ZipFile(os.path.join(WORK, name + '.zip'), 'w') as packed:
      for entry_name, content in dict(holds, **{'readme.txt': b'hello\n'}).items():
        entry = zipfile.ZipInfo(entry_name)
        entry.create_system, entry.external_attr = 3, 0o100444 << 16
        packed.writestr(entry, content)
    upload(tokens, os.path.join(WORK, name + '.zip'))
  for number, (name, kind) in enumerate((('disc', 'iso_mbr-boot'), ('disc', 'iso_gpt-boot'), ('own-disc', 'iso_mbr-boot'), ('own-disc', 'iso_gpt-boot')), 1):
    hybrid = kind == 'iso_gpt-boot'
    label = '5.%d a zip%s gives an %s image whose boot file says where it begins%s' % (number, ' that brings its own boot file, read only,' if name == 'own-disc' else '', kind, ', & that begins as a disk does' if hybrid else '')
    if not reported_ready(report, 'Bootable disk images') or (hybrid and not reported_ready(report, 'Isohybrid, iso')):
      print('SKIP  ' + label + ': -v does not report what makes one ready on this installation.', flush=True)
      continue
    output_base = RUN + '-%s-%d' % (name, number)
    reply, _ = convert_reply(tokens, name + '.zip', 'Archive', kind, output_base)
    made = outputs_named(output_base + '.iso')
    begins = open(made[0], 'rb').read(520)[510:] if made else b''
    check(label, len(made) == 1 and iso_boots(made[0]) and (begins == b'\x55\xaaEFI PART' or not hybrid), (len(made), len(made) == 1 and iso_boots(made[0]), begins, reply[-300:]))
  # / A tar made of a folder that holds one file under two names keeps it once & the second as a name for it.
  first, second = RUN + 'first.csv', RUN + 'second.csv'
  content = b'name,count\nletters,3\n'
  with tarfile.open(os.path.join(WORK, 'names.tar'), 'w') as packed:
    entry = tarfile.TarInfo(first)
    entry.size = len(content)
    packed.addfile(entry, io.BytesIO(content))
    entry = tarfile.TarInfo(second)
    entry.type, entry.linkname = tarfile.LNKTYPE, first
    packed.addfile(entry)
  upload(tokens, os.path.join(WORK, 'names.tar'))
  reply = curl(['--data-urlencode', 'Token1=' + tokens[0], '--data-urlencode', 'Token2=' + tokens[1], '--data-urlencode', 'filesToExtract[]=names.tar', URL])
  held = [open(found[0], 'rb').read() == content if found else None for found in (outputs_named(first), outputs_named(second))]
  check('5.5 a tar that holds a file under two names gives both', held == [True, True], (held, reply[-300:]))
  if not reported_ready(report, 'LibreOffice, documents'): print('SKIP  5.6 each of the two converts: -v does not report LibreOffice ready on this installation.', flush=True)
  else:
    made = [convert_reply(tokens, name, 'Document', 'ods', name[:-4] + 'converted')[1] for name in (first, second)]
    check('5.6 & each of the two converts', all(len(one) == 1 for one in made), [len(one) for one in made])
  # / A UEFI image has no loader but the one the archive brings. This one is 64 KiB of nothing in particular, so it can be told from any other.
  uefi_kinds = ('iso_gpt-boot-x86', 'iso_gpt-boot-x86-64', 'iso_gpt-boot-arm32', 'iso_gpt-boot-arm64')
  if not reported_ready(report, 'Bootable disk images'):
    print('SKIP  5.7 to 5.15 an image that starts by UEFI: -v does not report bootable images ready on this installation.', flush=True)
    return
  loader = random.Random(449).randbytes(65536)
  with zipfile.ZipFile(os.path.join(WORK, 'own-loader.zip'), 'w') as packed:
    packed.writestr('readme.txt', b'hello\n')
    packed.writestr('boot/grub/efi.img', loader)
  upload(tokens, os.path.join(WORK, 'own-loader.zip'))
  for number, kind in enumerate(uefi_kinds, 7):
    mark = log_mark()
    reply, _ = convert_reply(tokens, 'disc.zip', 'Archive', kind, RUN + '-uefi-%d' % number)
    made = outputs_named(RUN + '-uefi-%d.iso' % number)
    check('5.%d a zip that brings no loader gives no %s image, the user is told & 13110 says why' % (number, kind), made == [] and 'Conversion Failed' in reply and re.search(r'-13110,', logged_since(mark)) is not None, (made, reply[-300:]))
  for number, kind in enumerate(uefi_kinds + ('iso_gpt-boot',), 11):
    label = '5.%d %s of a zip that brings a loader is what the zip brings' % (number, 'the UEFI half of an iso_gpt-boot image' if kind == 'iso_gpt-boot' else 'what an ' + kind + ' image starts from')
    if kind == 'iso_gpt-boot' and not reported_ready(report, 'Isohybrid, iso'):
      print('SKIP  ' + label + ': -v does not report what makes one ready on this installation.', flush=True)
      continue
    reply, _ = convert_reply(tokens, 'own-loader.zip', 'Archive', kind, RUN + '-loader-%d' % number)
    made = outputs_named(RUN + '-loader-%d.iso' % number)
    check(label, len(made) == 1 and iso_uefi_loader(made[0]) == loader, (len(made), reply[-300:]))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 6. OpenSCAD, from v4.4.9.
def part_six(report):
  if not reported_ready(report, 'OpenSCAD, scad') or reported_not_offered(report, 'Scad'):
    print('SKIP  6 OpenSCAD: -v does not report OpenSCAD ready, or says Scad is not offered, on this installation.', flush=True)
    return
  if re.search(r'^  Sandbox identity\s+OWN', report, re.M) is None:
    print('SKIP  6 OpenSCAD: -v does not say that a sandbox shows the Engine\'s own accounts on this machine.', flush=True)
    return
  names, own, shown, refused, finished = ('passwd', 'group', 'machine-id'), {}, {}, [], threading.Event()
  for name in names:
    try: own[name] = open(application_folder() + '/Resources/Engine/Sandbox/' + name).read()
    except OSError: own[name] = ''
  # / A rounded block with a hole in it takes OpenSCAD a second or more, so it is seen while it runs.
  open(os.path.join(WORK, 'block.scad'), 'w').write('difference() { minkowski() { cube([20, 20, 4]); sphere(2, $fn = 28); } translate([10, 10, -5]) cylinder(20, r = 5, $fn = 60); }\n')
  tokens = new_session()
  upload(tokens, os.path.join(WORK, 'block.scad'))
  def watch():
    while not finished.is_set():
      for path in glob.glob('/proc/[0-9]*/comm'):
        folder = os.path.dirname(path)
        try:
          if not open(path).read().startswith('openscad'): continue
          seen = {name: open(folder + '/root/etc/' + name).read() for name in names}
          seen['account'] = open(folder + '/uid_map').read().split()[0]
          shown.update(seen)
        except PermissionError: refused.append(path)
        except (OSError, IndexError): continue
      finished.wait(0.01)
  watcher = threading.Thread(target=watch, daemon=True)
  watcher.start()
  try: reply, made = convert_reply(tokens, 'block.scad', 'Scad', 'stl', RUN + '-block')
  finally:
    finished.set()
    watcher.join()
  check('6.1 a scad source gives an stl', len(made) == 1 and open(made[0], 'rb').read(5) == b'solid', (len(made), reply[-300:]))
  if shown == {} and refused != []:
    print('SKIP  6.2 to 6.5 what its render is shown: this machine lets root look into no sandbox of the web server\'s, as a container without SYS_PTRACE does not.', flush=True)
    return
  for number, name in enumerate(names, 2):
    check('6.%d its render is shown the Engine\'s own %s, & not this machine\'s' % (number, name), own[name] != '' and shown.get(name) == own[name], (len(shown.get(name, '').splitlines()), 'lines'))
  account = re.search(r'^sandbox:x:(\d+):', own['passwd'], re.M)
  check('6.5 & runs as the account that passwd names', account is not None and shown.get('account') == account.group(1), (shown.get('account'), account.group(1) if account else None))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Posts fields as a page posts a form, from v4.5.0, & gives the reply's lines without the document type every reply begins with. fields is a
# / list of names & values, files a list of the field, the path & the name each file is sent under, & query what follows the address.
def asked(tokens, fields, files=(), query=''):
  arguments = []
  for name, value in ([('Token1', tokens[0]), ('Token2', tokens[1])] if tokens else []) + list(fields):
    arguments += ['--form-string', name + '=' + value] if files else ['--data-urlencode', name + '=' + value]
  for field, path, name in files: arguments += ['-F', field + '=@' + path + ';filename=' + name]
  return [line for line in curl(arguments + [URL + query]).splitlines() if line.strip() not in ('', '<!DOCTYPE HTML>', '<br />')]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives what each file of a name this session holds has in it, newest last, from v4.5.0.
def held_as(name): return [open(path, 'rb').read() for path in sorted(outputs_named(name), key=os.path.getmtime)]
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 7. What a visitor is told, from v4.5.0.
def part_seven(report):
  settings = settings_of('AllowUserVirusScan', 'VirusScan', 'DefaultVirusScanner', 'AllowUserURLDownload', 'LogoURL', 'SupportedGuis', 'ShowGUI')
  if settings == {}:
    check('7.0 the installation\'s settings can be read from its config.php', False)
    return
  def write(name, content):
    path = os.path.join(WORK, name)
    open(path, 'wb').write(content)
    return path
  def notice(kind, name): return '<hrc2-notice data-kind="%s" data-file="%s" data-limit=""></hrc2-notice>' % (kind, name)
  tokens = new_session()
  # / An upload of a name the session holds. NCR-0074. Until v4.5.0 the second was written over the first, & the reply named neither.
  same = RUN + '-same.txt'
  first = asked(tokens, [], [('file', write('first.txt', b'the first\n'), same)])
  second = asked(tokens, [], [('file', write('second.txt', b'the second\n'), same)])
  check('7.1 an upload whose name the session holds is kept beside it, & the first is as it was', held_as(same) == [b'the first\n'] and held_as(RUN + '-same_1.txt') == [b'the second\n'], (held_as(same), held_as(RUN + '-same_1.txt')))
  check('7.2 & each is answered with the name it was kept under', first == [same] and second == [RUN + '-same_1.txt'], (first, second))
  several = asked(tokens, [], [('file[]', write('one.txt', b'one\n'), RUN + '-one.txt'), ('file[]', write('two.nope', b'two\n'), RUN + '-two.nope'), ('file[]', write('three.txt', b'three\n'), RUN + '-three.txt')])
  check('7.3 each file of an upload of three is answered in its place, the one refused with why', several == [RUN + '-one.txt', notice('unsupported', RUN + '-two.nope'), RUN + '-three.txt'], several)
  check('7.4 & the two that were kept are whole', held_as(RUN + '-one.txt') == [b'one\n'] and held_as(RUN + '-three.txt') == [b'three\n'] and held_as(RUN + '-two.nope') == [], (held_as(RUN + '-one.txt'), held_as(RUN + '-three.txt')))
  # / A request for files whose tokens do not verify. NCR-0078 item 4. Until v4.5.0 it was served in a new session nobody holds the tokens of.
  wrong = (tokens[0], tokens[1][:-1] + ('0' if tokens[1][-1] != '0' else '1'))
  for number, sent, how in (('7.5', wrong, 'tokens that do not verify'), ('7.6', None, 'no tokens')):
    lost = RUN + '-lost-' + number[-1] + '.txt'
    replies = [asked(sent, [], [('file', write('lost.txt', b'lost\n'), lost)]), asked(sent, [('convertSelected', same), ('extension', 'pdf'), ('userconvertfilename', RUN + '-lost')]), asked(sent, [('filesToDelete', same)]), asked(sent, [('download', same)])]
    refused = [len(reply) == 1 and re.search(r'-38, ', reply[0]) is not None for reply in replies]
    check(number + ' an upload, a conversion, a deletion & a download sent with ' + how + ' are each refused, with 38', refused == [True] * 4, [reply[-1][-160:] if reply else '' for reply in replies])
    check(number + ' & nothing was kept or taken away', held_as(lost) == [] and held_as(same) == [b'the first\n'], (held_as(lost), held_as(same)))
  page = curl(['--data-urlencode', 'Token1=' + wrong[0], '--data-urlencode', 'Token2=' + wrong[1], URL])
  check('7.7 a page asked for with them is still drawn, in a session of its own', "name='Token1' value='" in page and "value='" + tokens[0] + "'" not in page, page[:200])
  # / A scan. NCR-0075. A file the session does not hold is given no verdict, & until v4.5.0 was reported as clean.
  scanner = 'scancore' if reported_failed(report, 'ScanCore') is not True else ''
  if settings['AllowUserVirusScan'] is not True:
    reply = asked(tokens, [('filesToScan', same), ('scantype', 'scancore')])
    check('7.8 a scan that is off is refused in words', reply == ['Scanning files is disabled on this server.'], reply)
    print('SKIP  7.9 a file with no verdict: config.php does not let a user scan files on this installation.', flush=True)
  elif reported_not_offered(report, 'Scan') or scanner == '': print('SKIP  7.9 a file with no verdict: -v does not report a scanner ready on this installation.', flush=True)
  else:
    asked(tokens, [('filesToScan[]', same), ('filesToScan[]', RUN + '-gone.txt'), ('scantype', scanner)])
    told = b''.join(held_as('User_Consolidated_Virus_Scan_Report.txt')[-1:]).decode('utf-8', 'replace')
    check('7.9 a scan says that a file the session does not hold was not scanned, & why, & never that it is clean', RUN + '-gone.txt was not scanned, because it is no longer in this session.' in told and 'No infection detected in ' + RUN + '-gone.txt' not in told, told[-900:])
    check('7.10 & still says that the one it scanned is clean', 'No infection detected in ' + same in told, told[-900:])
    print('SKIP  7.8 a scan that is off: config.php lets a user scan files on this installation.', flush=True)
  # / An infected file found as it is converted. NCR-0078 item 6. The text every scanner knows is put in a picture's place once it is uploaded,
  # / & is written here in two halves, so no scanner takes this file for one.
  if settings['VirusScan'] is not True or scanner == '': print('SKIP  7.11 an infected file found as it is converted: config.php has uploads scanned by none on this installation.', flush=True)
  elif not reported_ready(report, 'ImageMagick, images'): print('SKIP  7.11 an infected file found as it is converted: -v does not report ImageMagick ready on this installation.', flush=True)
  else:
    bad, good = RUN + '-bad.png', RUN + '-good.png'
    small_picture = png_picture(8, 8, lambda column, row: (0, 0, 255, 255))
    for name in (bad, good): asked(tokens, [], [('file', write(name, small_picture), name)])
    for path in outputs_named(bad): open(path, 'wb').write(b'X5O!P%@AP[4\\PZX54(P^)7CC)7}$' + b'EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*')
    reply = asked(tokens, [('convertSelected[]', bad), ('convertSelected[]', good), ('extension', 'jpg'), ('userconvertfilename', ''), ('conversionFamily', 'Image')])
    check('7.11 an infected file found as it is converted is named, & the file after it is still converted', notice('infected', bad) in reply and any(line == RUN + '-good.jpg' for line in reply), reply)
    kept = settings['AllowUserVirusScan'] is True
    check('7.12 & it ' + ('stays, because a user may scan their own files' if kept else 'has left the session'), (outputs_named(bad) != []) is kept, outputs_named(bad))
  # / A fetch. NCR-0078 item 1. An address of this machine is refused where fetching is on, & every address is where it is off.
  reply = asked(tokens, [('userURLDownload', 'http://127.0.0.1/' + RUN + '.txt')])
  check('7.13 a fetch that is refused is answered in one line, with 39 & why, & no page', len(reply) == 1 and re.search(r'-39, .*Fetch Failed! \S', reply[0]) is not None and '<html' not in reply[0], (len(reply), [line[:200] for line in reply[:4]]))
  # / The pages of each interface: the box a file is fetched with, the logo & the tokens. NCR-0078 items 1 & 2.
  for interface in settings['SupportedGuis'] or []:
    upload_page = curl(['--data-urlencode', 'Token1=' + tokens[0], '--data-urlencode', 'Token2=' + tokens[1], URL + '?gui=' + interface])
    list_page = curl(['--data-urlencode', 'Token1=' + tokens[0], '--data-urlencode', 'Token2=' + tokens[1], URL + '?gui=' + interface + '&showFiles=1'])
    file_list = curl(['--data-urlencode', 'Token1=' + tokens[0], '--data-urlencode', 'Token2=' + tokens[1], URL + '?gui=' + interface + '&showFiles=1&fileListOnly=1'])
    check('7.14 the box that fetches a file is ' + ('' if settings['AllowUserURLDownload'] is True else 'not ') + 'on the upload page of ' + interface + ', & never in its file list', ("id='userURLDownload'" in upload_page) is (settings['AllowUserURLDownload'] is True)
      and 'userURLDownload' not in list_page + file_list, ("id='userURLDownload'" in upload_page, 'userURLDownload' in list_page + file_list))
    addresses = re.findall(r"""(?:href|src|action|formaction)=(['"])(.*?)\1""", upload_page + list_page + file_list)
    check('7.15 no address on a page of ' + interface + ' holds a token', len(addresses) > 20 and not any(tokens[0] in address or tokens[1] in address for _, address in addresses), len(addresses))
    if settings['LogoURL'] != 'preserve-session' or settings['ShowGUI'] is not True:
      print('SKIP  7.16 the logo of ' + interface + ': config.php sends it elsewhere, or draws none, on this installation.', flush=True)
      continue
    for where, page in (('upload page', upload_page), ('file list', list_page)):
      if 'convert-banner.png' not in page: continue
      form = re.search(r"<form id='logoForm'[^>]*action='([^']*)'>(.*?)</form>", page, re.S)
      fields = re.findall(r"<input type='hidden' name='(\w+)' value='([^']*)'>", form.group(2)) if form else []
      came_back = curl([word for name, value in fields for word in ('--data-urlencode', name + '=' + value)] + [URL + '?' + form.group(1).partition('?')[2].replace('&amp;', '&')]) if form and fields else ''
      check('7.16 the logo above the ' + where + ' of ' + interface + ' comes back to the same session', "value='" + tokens[0] + "'" in came_back and "value='" + tokens[1] + "'" in came_back, (form is not None, fields != [], came_back[:120]))
  # / A language sent as a list. NCR-0078 item 8.
  status = curl(['-o', '/dev/null', '-w', '%{http_code}', '--data-urlencode', 'language[]=en', URL])
  page = curl(['--data-urlencode', 'language[]=en', URL])
  check('7.17 a language that is not text is refused, & the page is drawn in the default one', status == '200' and "name='Token1' value='" in page, (status, page[-200:]))
  # / What a caller of the API downloads. ABOUT_REST_API promised its address, & until v4.5.0 the answer named nothing.
  addresses = asked(tokens, [('download[]', same), ('download[]', RUN + '-three.txt')])
  given = [curl([URL.rsplit('/', 1)[0] + '/' + address]) for address in addresses]
  check('7.18 a download is answered with the address of each file, one to a line, & each address gives its file', given == ['the first\n', 'three\n'], (addresses, given))
  # / A file that is gone, as another page of the session deletes one. NCR-0078, its note. Until v4.5.0 it ended the request for all of them.
  asked(tokens, [('filesToDelete', RUN + '-one.txt')])
  reply = asked(tokens, [('download[]', same), ('download[]', RUN + '-one.txt'), ('download[]', RUN + '-three.txt')])
  check('7.19 a request for three files, one of them gone, gives the two & names the third', reply == addresses + ['<hrc2-notice data-kind="left-out" data-file="' + RUN + '-one.txt" data-lacks=""></hrc2-notice>'] and len(addresses) == 2, reply)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives a png of a size whose every pixel a function names, as red, green, blue & how solid it is, from v4.5.0.
def png_picture(wide, high, pixel_at):
  def chunk(kind, body): return struct.pack('>I', len(body)) + kind + body + struct.pack('>I', zlib.crc32(kind + body) & 0xffffffff)
  rows = b''.join(b'\0' + b''.join(bytes(pixel_at(column, row)) for column in range(wide)) for row in range(high))
  return b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', wide, high, 8, 6, 0, 0, 0)) + chunk(b'IDAT', zlib.compress(rows)) + chunk(b'IEND', b'')
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the colour of one pixel of a ppm, from v4.5.0, or None where it is no ppm of 8 bits.
def ppm_pixel(path, column, row):
  data = open(path, 'rb').read()
  found = re.match(rb'P6\s+(?:#[^\n]*\n\s*)*(\d+)\s+(\d+)\s+255\s', data)
  if not found: return None
  start = found.end() + (row * int(found.group(1)) + column) * 3
  return tuple(data[start:start + 3])
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives an OpenEXR of one shade of light, from v4.5.0: red, green & blue, each a number of 32 bits, with nothing compressed.
def exr_picture(wide, high, light):
  def attribute(name, kind, value): return name + b'\0' + kind + b'\0' + struct.pack('<i', len(value)) + value
  channels = b''.join(name + b'\0' + struct.pack('<iB3xii', 2, 0, 1, 1) for name in (b'B', b'G', b'R')) + b'\0'
  window = struct.pack('<4i', 0, 0, wide - 1, high - 1)
  header = b'\x76\x2f\x31\x01' + struct.pack('<i', 2) + attribute(b'channels', b'chlist', channels) + attribute(b'compression', b'compression', b'\0') + attribute(b'dataWindow', b'box2i', window) + attribute(b'displayWindow', b'box2i', window)
  header += attribute(b'lineOrder', b'lineOrder', b'\0') + attribute(b'pixelAspectRatio', b'float', struct.pack('<f', 1)) + attribute(b'screenWindowCenter', b'v2f', struct.pack('<2f', 0, 0)) + attribute(b'screenWindowWidth', b'float', struct.pack('<f', 1)) + b'\0'
  line = struct.pack('<f', light) * wide * 3
  offsets = b''.join(struct.pack('<Q', len(header) + 8 * high + number * (8 + len(line))) for number in range(high))
  return header + offsets + b''.join(struct.pack('<ii', number, len(line)) + line for number in range(high))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Gives the light of the first pixel of an OpenEXR's green, from v4.5.0, or None where the file is compressed, holds no green or is none.
def exr_first_light(path):
  data = open(path, 'rb').read()
  if data[:4] != b'\x76\x2f\x31\x01': return None
  position, held = 8, {}
  while data[position] != 0:
    name, _, rest = data[position:position + 600].partition(b'\0')
    kind = rest.partition(b'\0')[0]
    position += len(name) + len(kind) + 2
    size = struct.unpack('<i', data[position:position + 4])[0]
    held[name] = data[position + 4:position + 4 + size]
    position += 4 + size
  if held.get(b'compression') != b'\0': return None
  # / A line holds each channel whole, one after another in the order of their names, & a number of kind 1 is 16 bits & any other 32.
  left, _, right, _ = struct.unpack('<4i', held[b'dataWindow'])
  listed, start = held[b'channels'], struct.unpack('<Q', data[position + 1:position + 9])[0] + 8
  while listed[:1] not in (b'', b'\0'):
    name, _, listed = listed.partition(b'\0')
    kind, listed = struct.unpack('<i', listed[:4])[0], listed[16:]
    if name == b'G': return struct.unpack('<e', data[start:start + 2])[0] if kind == 1 else struct.unpack('<f', data[start:start + 4])[0]
    start += (right - left + 1) * (2 if kind == 1 else 4)
  return None
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 8. Pictures that came out wrong, or were refused without a reason, until v4.5.0. NCR-0061.
def part_eight(report):
  if not reported_ready(report, 'ImageMagick, images') or reported_not_offered(report, 'Image'):
    print('SKIP  8 Pictures: -v does not report ImageMagick ready, or says Image is not offered, on this installation.', flush=True)
    return
  settings = settings_of('UserImageInputArray', 'UserImageOutputArray', 'AllowUserIdentify')
  inputs, outputs = [str(name).lower() for name in settings.get('UserImageInputArray') or []], [str(name).lower() for name in settings.get('UserImageOutputArray') or []]
  tokens = new_session()
  def put(name, content):
    path = os.path.join(WORK, RUN + '-' + name)
    open(path, 'wb').write(content)
    upload(tokens, path)
    return RUN + '-' + name
  def notice(kind, name, limit=''): return '<hrc2-notice data-kind="%s" data-file="%s" data-limit="%s"></hrc2-notice>' % (kind, name, limit)
  def one_pixel(name, label):
    reply, made = convert_reply(tokens, name, 'Image', 'ppm', RUN + '-' + label)
    return ppm_pixel(made[0], 2, 2) if made else None
  # / The left of the picture is clear, over a red nobody should see, & its right is a solid blue. Each format but a ppm is read back through one.
  clear = put('clear.png', png_picture(16, 16, lambda column, row: (255, 0, 0, 0) if column < 8 else (0, 0, 255, 255)))
  for number, extension in enumerate(('ppm', 'pnm', 'jpg', 'jpe', 'pcx', 'j2k', 'hdr', 'cin'), 1):
    label = '8.%d what a clear part of a picture hides is white in a %s' % (number, extension)
    if extension not in outputs or 'ppm' not in outputs or (extension != 'ppm' and extension not in inputs):
      print('SKIP  ' + label + ': config.php does not offer it on this installation.', flush=True)
      continue
    reply, made = convert_reply(tokens, clear, 'Image', extension, RUN + '-clear-' + extension)
    seen = (ppm_pixel(made[0], 2, 2) if extension in ('ppm', 'pnm') else one_pixel(os.path.basename(made[0]), 'back-' + extension)) if made else None
    check(label, seen is not None and min(seen) >= 250, (seen, reply[-200:]))
  # / An animation of more pictures than either policy lets ImageMagick list.
  write_changes(os.path.join(WORK, RUN + '-many-70.gif'), 40, 70)
  write_changes(os.path.join(WORK, RUN + '-many-128.gif'), 40, 128)
  write_changes(os.path.join(WORK, RUN + '-many-127.gif'), 40, 127)
  for count in (70, 127, 128): upload(tokens, os.path.join(WORK, RUN + '-many-%d.gif' % count))
  if settings.get('AllowUserIdentify') is not True or reported_not_offered(report, 'Identify'): print('SKIP  8.9 & 8.10 an animation identified: a file is not identified on this installation.', flush=True)
  else:
    lines = [line for line in asked(tokens, [('filesToIdentify', RUN + '-many-70.gif'), ('identifyreport', '0')]) if line.startswith('{"Identify"')]
    try: record = json.loads(lines[-1])['Identify']['Records'][0]
    except (IndexError, KeyError, ValueError): record = {}
    picture = record.get('Image') or {}
    check('8.9 an animation of 70 pictures is identified', picture.get('Format') == 'GIF' and picture.get('Width') == 40 and picture.get('Height') == 40, json.dumps(record)[-500:])
    check('8.10 & how many it holds is said to be the least it may be', picture.get('Frames') == 64 and any('minimum' in note for note in record.get('Notes', [])), json.dumps(record)[-500:])
  reply, made = convert_reply(tokens, RUN + '-many-128.gif', 'Image', 'tif', RUN + '-many-128')
  check('8.11 an animation of 128 pictures is refused, & the user is told that the most is 127', made == [] and notice('too-many', RUN + '-many-128.gif', '127') in reply, reply[-400:])
  reply, made = convert_reply(tokens, RUN + '-many-127.gif', 'Image', 'tif', RUN + '-many-127')
  check('8.12 & one of 127 is converted, every picture of it', made != [] and picture_count(made[0]) == 127 and '<hrc2-notice' not in reply, (picture_count(made[0]) if made else None, reply[-300:]))
  # / Light. A fifth of the light of white is the middle grey a screen shows as 118 of 255, as sRGB has it.
  for number, name, content in (('8.13', 'light.exr', exr_picture(4, 4, 0.18)), ('8.14', 'light.hdr', b'#?RADIANCE\nFORMAT=32-bit_rle_rgbe\n\n-Y 4 +X 4\n' + bytes((184, 184, 184, 126)) * 16)):
    label = number + ' a picture of light in ' + ('an OpenEXR' if name.endswith('exr') else 'a Radiance HDR') + ' comes out as bright as it is'
    if name[-3:] not in inputs or 'ppm' not in outputs:
      print('SKIP  ' + label + ': config.php does not offer it on this installation.', flush=True)
      continue
    seen = one_pixel(put(name, content), 'light-' + name[-3:])
    check(label, seen is not None and all(abs(shade - 118) <= 2 for shade in seen), seen)
  label = '8.15 an OpenEXR made of a grey picture holds the light it showed'
  if 'exr' not in outputs: print('SKIP  ' + label + ': config.php does not offer it on this installation.', flush=True)
  else:
    reply, made = convert_reply(tokens, put('grey.png', png_picture(4, 4, lambda column, row: (118, 118, 118, 255))), 'Image', 'exr', RUN + '-grey')
    light = exr_first_light(made[0]) if made else None
    check(label, light is not None and abs(light - 0.181) < 0.004, (light, reply[-300:]))
  # / A picture that takes more memory than it is allowed. One of 200 megapixels takes over 3 GB to hold, whatever it is made into.
  allowed = image_megabytes()
  if allowed == 0 or allowed > 2048: print('SKIP  8.16 a picture that takes too much memory: config.php allows one %s on this installation.' % ('any' if allowed == 0 else '%d MB' % allowed), flush=True)
  else:
    write_plain_picture(os.path.join(WORK, RUN + '-vast.png'), 14200, 14200)
    upload(tokens, os.path.join(WORK, RUN + '-vast.png'))
    reply, made = convert_reply(tokens, RUN + '-vast.png', 'Image', 'jpg', RUN + '-vast')
    check('8.16 a picture that takes more memory than an image is allowed is refused, & the user is told that it does', made == [] and notice('too-large', RUN + '-vast.png') in reply, reply[-400:])
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 9. A server where every visitor must sign in, from v4.5.0.
def part_nine():
  settings = settings_of('EnableAuthentication', 'AllowAnonymousVisitors')
  if settings.get('EnableAuthentication') is not True or settings.get('AllowAnonymousVisitors') is not False:
    print('SKIP  9.1 to 9.4: config.php lets a visitor use this installation without signing in.', flush=True)
    return
  page = curl([URL])
  check('9.1 a visitor is shown where to sign in, & is given no tokens', "name=\"SignInUsername\"" in page.replace("'", '"') and re.search(r"name='Token1' value='\d", page) is None, page[:200])
  name = RUN + '-unsigned.txt'
  path = os.path.join(WORK, 'unsigned.txt')
  open(path, 'wb').write(b'unsigned\n')
  tokens = ('1' * 18, '0' * 64)
  questions = [([], [('file', path, name)]), ([('convertSelected', name), ('extension', 'pdf'), ('userconvertfilename', RUN + '-unsigned')], []), ([('download', name)], []), ([('filesToDelete', name)], []), ([('workflowLibrary', '1')], [])]
  for number, sent, key, how in (('9.2', None, [], 'neither tokens nor a key'), ('9.3', tokens, [('SignInKey', 'a' * 96)], 'a key this server never gave')):
    replies = [asked(sent, fields + key, files) for fields, files in questions]
    check(number + ' an upload, a conversion, a download, a deletion & a question about workflows sent with ' + how + ' are each refused in one line, with 40', [len(reply) == 1 and re.search(r'-40, ', reply[0]) is not None for reply in replies] == [True] * len(questions),
      [reply[-1][-160:] if reply else '' for reply in replies])
  kept = [folder for folder, _, names in os.walk(DATA) if any(held.startswith(RUN + '-unsigned') for held in names)]
  check('9.4 & nothing of the upload was kept', kept == [], kept)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Asks about workflows as a page does, from v4.5.1. Gives what the reply holds under Workflow, or nothing where it holds none.
def asked_workflow(tokens, fields):
  for line in asked(tokens, fields):
    if not line.startswith('{"Workflow"'): continue
    try: return json.loads(line)['Workflow']
    except (KeyError, ValueError): return {}
  return {}
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Runs a workflow on files the session holds & waits for it to end, an hour at most, from v4.5.1. Gives the status it ended with.
# / An answer that cannot be read is asked for again, four times in a row, as the page asks again.
def workflow_run(tokens, fields, names):
  started = asked_workflow(tokens, fields + [('workflowFiles[]', name) for name in names])
  if started.get('Started') is not True: return {'State': 'refused', 'Reason': str(started.get('Reason', '')), 'Problems': started.get('Problems')}
  status, unread, ends = {}, 0, time.time() + 3600
  while time.time() < ends and unread < 5:
    status = asked_workflow(tokens, [('workflowStatus', '1')])
    unread = unread + 1 if status == {} else 0
    if status != {} and status.get('State') not in ('starting', 'running'): break
    time.sleep(1)
  return status
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 10. Workflows that scan, from v4.5.1. NCR-0094.
def part_ten(report):
  settings = settings_of('AllowUserVirusScan', 'AllowUserIdentify', 'EnableWorkflows', 'EnableWorkflowBuilder', 'SupportedGuis')
  if any(settings.get(name) is not True for name in ('AllowUserVirusScan', 'EnableWorkflows', 'EnableWorkflowBuilder')):
    print('SKIP  10 Workflows that scan: config.php has user scans, workflows or their builder off on this installation.', flush=True)
    return
  offered = {entry.get('Name'): entry for entry in asked_workflow(new_session(), [('workflowOperations', '1')]).get('Operations') or []}
  scanners = [choice for option in offered.get('Scan', {}).get('Options', []) if option.get('Name') == 'Scanner' for choice in option.get('Choices', [])]
  if scanners == []:
    print('SKIP  10 Workflows that scan: this server offers no scanner.', flush=True)
    return
  def write(name, content):
    path = os.path.join(WORK, RUN + '-' + name)
    open(path, 'wb').write(content)
    return path
  # / A zip whose one member says it is encrypted, which is all a scanner needs to be told to know that it cannot read it. No password opens it.
  packed = io.BytesIO()
  with zipfile.ZipFile(packed, 'w') as archive: archive.writestr('inside.txt', 'a member nothing can read\n')
  locked = bytearray(packed.getvalue())
  locked[6] |= 1
  locked[locked.index(b'PK\x01\x02') + 8] |= 1
  paths = [write('letter.txt', b'Dear reader,\nnothing in this letter is harmful.\n'), write('table.csv', b'name,count\napples,3\npears,4\n'), write('picture.png', png_picture(24, 24, lambda column, row: (200, 40, 40, 255))),
    # / The text every scanner knows, written here in two halves, so no scanner takes this file for one.
    write('flagged.txt', b'X5O!P%@AP[4\\PZX54(P^)7CC)7}$' + b'EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*'), write('locked.zip', bytes(locked))]
  # / Each interface hands the Workflows panel words of its own for the files a scan passed on, & for those it found infected.
  tokens = new_session()
  for interface in settings['SupportedGuis'] or []:
    page = curl(['--data-urlencode', 'Token1=' + tokens[0], '--data-urlencode', 'Token2=' + tokens[1], URL + '?gui=' + interface + '&showFiles=1'])
    try: words = json.JSONDecoder().raw_decode(page, page.index('HRC2.startWorkflows(') + 20)[0]['text']
    except (KeyError, ValueError): words = {}
    check('10.10 the Workflows panel of ' + interface + ' is told what to call the files a scan passed on, & those it found infected', '{step}' in words.get('stepPassed', '') and words.get('stepPassed') != words.get('stepFiles') and words.get('infected', '') != '', words)
  letter, table, picture, flagged, sealed = [os.path.basename(path) for path in paths]
  groups = [('one clean file', [letter]), ('three clean files', [letter, table, picture]), ('three files, one flagged', [letter, flagged, table]), ('three files, one encrypted', [letter, sealed, table])]
  identify = settings.get('AllowUserIdentify') is True and 'Identify' in offered
  # / What makes a pdf of each of those here. Where nothing does, the file is one the step after the scan leaves out.
  makes_pdf = {name: name.rsplit('.', 1)[0] + '.pdf' for name in (letter, table, flagged) if reported_ready(report, 'LibreOffice, documents') and not reported_not_offered(report, 'Document')}
  if reported_ready(report, 'ImageMagick, images') and not reported_not_offered(report, 'Image'): makes_pdf[picture] = RUN + '-picture.pdf'
  if makes_pdf == {}: print('SKIP  10 a workflow that scans & then converts: -v reports neither LibreOffice nor ImageMagick ready on this installation.', flush=True)
  if not identify: print('SKIP  10 a workflow that scans & then identifies: a file is not identified on this installation.', flush=True)
  # / The library's two are read from the installation, so what runs is what it holds, with the scanner named in place of its own.
  def library(name, scanner):
    document = json.load(open(application_folder() + '/Resources/Workflows/' + name + '-workflow.json', encoding='utf-8'))
    for step in document['Steps']:
      if step['Operation'] == 'Scan': step['Options'] = {'Scanner': scanner}
    return [('workflowDocument', json.dumps(document))] if scanner != 'all' else [('workflowRun', name)]
  def converting(scanner):
    steps = [{'Operation': 'Scan', 'Options': {'Scanner': scanner}}, {'Operation': 'Convert', 'Input': 'previous', 'Options': {'Extension': 'pdf'}}]
    if identify: steps += [{'Operation': 'Identify', 'Input': source, 'Options': {'Report': True, 'Filename': name}} for source, name in (('step 1', 'Passed'), ('selection', 'Selected'))]
    return [('workflowDocument', json.dumps({'Format': 'HRProprietary Workflow', 'Version': 1, 'Name': 'Scan, then convert', 'Steps': steps}))]
  workflows = [('Scan every file', lambda scanner: library('scan-every-file', scanner))] + ([('Scan, then identify', lambda scanner: library('scan-and-identify', scanner))] if identify else []) + ([('Scan, then convert', converting)] if makes_pdf != {} else [])
  scan_report = 'User_Virus_Scan_Report.txt'
  for scanner in scanners:
    for group_number, (group, names) in enumerate(groups):
      for workflow_number, (workflow, fields_of) in enumerate(workflows):
        # / Each group is run once with a scanner that is slow, & each workflow is among those.
        if scanner != 'scancore' and not EVERY_SCAN and workflow_number != (group_number + 2) % len(workflows): continue
        tokens = new_session()
        asked(tokens, [], [('file[]', path, os.path.basename(path)) for path in paths if os.path.basename(path) in names])
        began = time.time()
        status = workflow_run(tokens, fields_of(scanner), [] if workflow == 'Scan every file' else names)
        steps, produced = status.get('Steps') or [], status.get('Produced') or []
        named = {kind: status.get(kind) or [] for kind in ('Infected', 'Suspicious', 'Incomplete', 'NotScanned')}
        label = '%s, %s, %s' % (scanner, group, workflow)
        print('RUN   10 %s: %s%s in %d s. %s. Produced %s.%s' % (label, status.get('State'), ', ' + status['Reason'] if status.get('Reason') else '', time.time() - began,
          '; '.join('%s %s, Inputs %s, Kept %s, Produced %s%s%s' % (step.get('Operation'), step.get('State'), step.get('Inputs'), step.get('Kept'), step.get('Produced'), ', left out %s' % step['Skipped'] if step.get('Skipped') else '', ', with errors' if step.get('Errors') else '') for step in steps),
          ', '.join(produced) or 'nothing', ''.join(' %s %s.' % (kind, ', '.join(held)) for kind, held in named.items() if held)), flush=True)
        scan = next((step for step in steps if step.get('Operation') == 'Scan'), {})
        after = steps[steps.index(scan) + 1:] if scan else []
        if flagged in names:
          check('10.1 %s: it ends as a threat, & names the infected file' % label, status.get('State') == 'failed' and status.get('Reason') == 'threat' and named['Infected'] == [flagged], (status.get('State'), status.get('Reason'), named['Infected']))
          check('10.2 %s: it scanned every file, no later step ran & nothing was made but the report' % label, (scan.get('State'), scan.get('Inputs')) == ('failed', len(names)) and [step.get('State') for step in after] == ['waiting'] * len(after) and produced == [scan_report], (steps, produced))
          continue
        check('10.3 %s: it finishes, & no file is called infected' % label, status.get('State') == 'finished' and named['Infected'] == [] and scan.get('Inputs') == len(names), (status.get('State'), status.get('Reason'), named, scan))
        # / Until v4.5.1 ClamAV alone said that an encrypted zip is clean, Purple_Team NCR-0097.
        if sealed in names: check('10.4 %s: the zip nothing can read is named under Incomplete' % label, (named['Incomplete'], named['NotScanned']) == ([sealed], []), named)
        else: check('10.5 %s: nothing is named that was read in full & found clean' % label, (named['Suspicious'], named['Incomplete'], named['NotScanned']) == ([], [], []), named)
        check('10.6 %s: the scan passed every file, & its report is kept & named' % label, (scan.get('Kept'), scan.get('Produced')) == (len(names), 1) and scan_report in produced and len(held_as(scan_report)) > 0, (scan, produced))
        if workflow == 'Scan, then identify': check('10.7 %s: every file is identified' % label, [step.get('Inputs') for step in after] == [len(names)] and 'Identify_Report.txt' in produced, (after, produced))
        if workflow == 'Scan, then convert':
          wanted = [makes_pdf[name] for name in names if name in makes_pdf]
          check('10.8 %s: the step that takes previous converts the files the scan passed, & not the scan\'s report' % label, [name for name in produced if name.endswith('.pdf')] == wanted and [step.get('Inputs') for step in after[:1]] == [len(wanted)], (after[:1], produced))
          if identify: check('10.9 %s: the step that takes step 1 is given those too, & the one that takes the selection the files selected' % label, [step.get('Inputs') for step in after[1:]] == [len(names)] * 2
            and all(all(name in told for name in names) and scan_report not in told for told in (b''.join(held_as(report_name)[-1:]).decode('utf-8', 'replace') for report_name in ('Passed.txt', 'Selected.txt'))), (after[1:], produced))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Writes a png of one colour, however large, a row at a time, from v4.5.0.
def write_plain_picture(path, wide, high):
  def chunk(kind, body): return struct.pack('>I', len(body)) + kind + body + struct.pack('>I', zlib.crc32(kind + body) & 0xffffffff)
  packer, row, packed = zlib.compressobj(1), b'\0' + bytes((90, 120, 150)) * wide, []
  for _ in range(high): packed.append(packer.compress(row))
  packed.append(packer.flush())
  open(path, 'wb').write(b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', wide, high, 8, 2, 0, 0, 0)) + chunk(b'IDAT', b''.join(packed)) + chunk(b'IEND', b''))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Writes a film of a second & a half as an AVI that holds each picture as it is, from v4.5.1, so nothing is needed to write one.
def write_film(path, wide=64, high=48, pictures=12):
  rows = [bytes(value for x in range(wide) for value in ((x * 4 + number * 20) % 256, (y * 5) % 256, 128)) for number in range(pictures) for y in range(high)]
  frames = [b''.join(rows[number * high:(number + 1) * high]) for number in range(pictures)]
  size = wide * high * 3
  def chunk(name, body): return name + struct.pack('<I', len(body)) + body + (b'\0' if len(body) % 2 else b'')
  def listed(name, body): return chunk(b'LIST', name + body)
  main = struct.pack('<14I', 125000, size * 8, 0, 0x10, pictures, 0, 1, size, wide, high, 0, 0, 0, 0)
  stream = b'vidsDIB ' + struct.pack('<IHHIIIIIIIIhhhh', 0, 0, 0, 0, 1, 8, 0, pictures, size, 0xffffffff, 0, 0, 0, wide, high)
  picture = struct.pack('<IiiHHIIiiII', 40, wide, high, 1, 24, 0, size, 0, 0, 0, 0)
  index = b''.join(b'00db' + struct.pack('<III', 0x10, 4 + number * (size + 8), size) for number in range(pictures))
  open(path, 'wb').write(chunk(b'RIFF', b'AVI ' + listed(b'hdrl', chunk(b'avih', main) + listed(b'strl', chunk(b'strh', stream) + chunk(b'strf', picture))) + listed(b'movi', b''.join(chunk(b'00db', frame) for frame in frames)) + chunk(b'idx1', index)))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Writes a page of XPS that holds one square, from v4.5.1.
def write_xps(path):
  head = '<?xml version="1.0" encoding="utf-8"?>'
  form, kin = 'http://schemas.microsoft.com/xps/2005/06', 'http://schemas.openxmlformats.org/package/2006'
  with zipfile.ZipFile(path, 'w') as packed:
    packed.writestr('[Content_Types].xml', head + '<Types xmlns="' + kin + '/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="fdseq" ContentType="application/vnd.ms-package.xps-fixeddocumentsequence+xml"/>'
      + '<Default Extension="fdoc" ContentType="application/vnd.ms-package.xps-fixeddocument+xml"/><Default Extension="fpage" ContentType="application/vnd.ms-package.xps-fixedpage+xml"/></Types>')
    packed.writestr('_rels/.rels', head + '<Relationships xmlns="' + kin + '/relationships"><Relationship Id="R1" Type="' + form + '/fixedrepresentation" Target="/pages.fdseq"/></Relationships>')
    packed.writestr('pages.fdseq', head + '<FixedDocumentSequence xmlns="' + form + '"><DocumentReference Source="/one/pages.fdoc"/></FixedDocumentSequence>')
    packed.writestr('one/pages.fdoc', head + '<FixedDocument xmlns="' + form + '"><PageContent Source="/one/first.fpage"/></FixedDocument>')
    packed.writestr('one/first.fpage', head + '<FixedPage xmlns="' + form + '" Width="200" Height="200" xml:lang="en-US"><Path Fill="#FF204080" Data="M 20,20 L 180,20 180,180 20,180 Z"/></FixedPage>')
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Writes a letter as Outlook keeps one, from v4.5.1, with the Perl module msgconvert reads one with. Says whether there is one.
def write_letter(path):
  program = 'use OLE::Storage_Lite; use Encode; sub u { Encode::encode("UTF-16LE", $_[0]) } sub f { OLE::Storage_Lite::PPS::File->new(u($_[0]), $_[1]) } my @when = (0, 0, 0, 1, 0, 100);' \
    + ' OLE::Storage_Lite::PPS::Root->new(\\@when, \\@when, [f("__properties_version1.0", "\\0" x 32), f("__substg1.0_0037001F", u("Hello from the end to end test")), f("__substg1.0_1000001F", u("A letter of one line.\\r\\n"))])->save($ARGV[0]);'
  try: subprocess.run(['perl', '-e', program, path], capture_output=True, timeout=60)
  except OSError: return False
  return os.path.isfile(path) and os.path.getsize(path) > 0
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Looks at a session's folder every few milliseconds while something is asked for, from v4.5.1, & for up to half a minute after, until every name it is
# / to give is there & the folder it was made in is not, because a stream is given its name after the page has been answered. Gives what the asking
# / gave, each name that was not there before with every kind & size it was seen at, & each folder it left.
def watched(folder, names, work):
  before, folders, seen, done = set(os.listdir(folder)), set(work_folders(folder)), {}, threading.Event()
  def look_once():
    for name in set(os.listdir(folder)) - before:
      try: status = os.lstat(os.path.join(folder, name))
      except OSError: continue
      seen.setdefault(name, set()).add((status.st_mode & 0o170000, status.st_size))
  def look():
    while not done.is_set():
      look_once()
      time.sleep(0.002)
  watcher = threading.Thread(target=look, daemon=True)
  watcher.start()
  try:
    given = work()
    ends = time.time() + 30
    while time.time() < ends and (not set(names) <= set(os.listdir(folder)) or set(work_folders(folder)) - folders != set()): time.sleep(0.05)
  finally:
    done.set()
    watcher.join()
  look_once()
  return given, seen, sorted(set(work_folders(folder)) - folders)
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Names every folder a tool may have been given that is in a session's folder, in the one it is staged in or beside it, from v4.5.1.
def work_folders(folder):
  staged = os.path.join(HOSTED, 'DATA', os.path.basename(os.path.dirname(folder)), os.path.basename(folder))
  found = []
  for place in (folder, staged, os.path.dirname(folder)):
    for name in os.listdir(place) if os.path.isdir(place) else []:
      if name.startswith('.') and not name.startswith('.workflow-') and os.path.isdir(os.path.join(place, name)): found.append(os.path.join(place, name))
  return found
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / Part 11. Every kind, from v4.5.1. WO-0026 & NCR-0073.
def part_eleven(report):
  tokens = new_session()
  held = write_inputs()
  def holds(name, contents, how='w'):
    held[name] = os.path.join(WORK, 'every.' + name)
    open(held[name], how).write(contents)
  holds('csv', 'name,count\nletters,3\n')
  holds('gv', 'graph { a -- b }\n')
  holds('md', '# A heading\n\nA line of words.\n')
  holds('tex', '\\documentclass{article}\\begin{document}\\tableofcontents\\section{One}Words.\\end{document}\n')
  holds('json', '{"name": "letters", "count": 3}\n')
  holds('svg', '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40"><rect x="5" y="5" width="30" height="30" fill="#204080"/></svg>\n')
  holds('scad', 'cube([1, 2, 3]);\n')
  holds('x3d', '<?xml version="1.0"?><X3D version="3.0"><Scene><Shape><IndexedFaceSet coordIndex="0 2 1 -1 0 1 3 -1 0 3 2 -1 1 2 3 -1"><Coordinate point="0 0 0 1 0 0 0 1 0 0 0 1"/></IndexedFaceSet></Shape></Scene></X3D>\n')
  holds('dia', '<?xml version="1.0" encoding="UTF-8"?><dia:diagram xmlns:dia="http://www.lysator.liu.se/~alla/dia/"><dia:layer name="Background" visible="true"><dia:object type="Standard - Box" version="0" id="O0"><dia:attribute name="obj_pos"><dia:point val="1,1"/></dia:attribute>'
    + '<dia:attribute name="elem_corner"><dia:point val="1,1"/></dia:attribute><dia:attribute name="elem_width"><dia:real val="4"/></dia:attribute><dia:attribute name="elem_height"><dia:real val="2"/></dia:attribute></dia:object></dia:layer></dia:diagram>\n')
  held['avi'], held['xps'], held['pdf'], held['zip'], held['msg'] = [os.path.join(WORK, 'every.' + kind) for kind in ('avi', 'xps', 'pdf', 'zip', 'msg')]
  write_film(held['avi'])
  write_xps(held['xps'])
  write_pdf(held['pdf'], ['ONE', 'TWO'], False)
  with zipfile.ZipFile(held['zip'], 'w') as packed: packed.writestr(RUN + '-packed.txt', b'packed\n')
  letter_is_written = write_letter(held['msg'])
  for path in held.values():
    if os.path.isfile(path): upload(tokens, path)
  found = outputs_named(os.path.basename(held['csv']))
  found = [path for path in found if path.startswith(DATA + '/Sessions/')]
  if len(found) == 0:
    check('11.1 a session holds the files each kind is made of', False, found)
    return
  folder = os.path.dirname(max(found, key=os.path.getmtime))
  check('11.1 a session holds the files each kind is made of', all(os.path.isfile(os.path.join(folder, os.path.basename(path))) for path in held.values() if os.path.isfile(path)), os.listdir(folder))
  def begins(*starts): return lambda data: any(data.startswith(start) for start in starts)
  def says(word): return lambda data: word in data
  packed, letters = begins(b'PK\x03\x04'), lambda data: len(data.strip()) > 0
  def convert_to(source, family, extension): return [('convertSelected', os.path.basename(held[source])), ('conversionFamily', family), ('extension', extension), ('userconvertfilename', RUN + '-every')]
  def named(field, *sources): return [(field + '[]', os.path.basename(held[source])) for source in sources]
  every, media = RUN + '-every.', 'FFMPEG, media & streams'
  # / Each is what it is called, what -v must report ready, what a page sends, & each name it gives with what says the file is of its kind.
  requests = [
    ('a wav as an mp3, by Audio', [media], convert_to('sound', 'Audio', 'mp3'), {every + 'mp3': begins(b'ID3', b'\xff')}),
    ('an avi as an mp4, by Video', [media], convert_to('avi', 'Video', 'mp4'), {every + 'mp4': lambda data: data[4:8] == b'ftyp'}),
    ('an avi as a ts, by Video', [media], convert_to('avi', 'Video', 'ts'), {every + 'ts': begins(b'G')}),
    ('that ts as an mp4, by Stream', [media], None, {RUN + '-streamed.mp4': lambda data: data[4:8] == b'ftyp'}),
    ('an srt as a vtt, by Subtitle', [media], convert_to('subtitle', 'Subtitle', 'vtt'), {every + 'vtt': begins(b'WEBVTT')}),
    ('a txt as a pdf, by Document', ['LibreOffice, documents'], convert_to('document', 'Document', 'pdf'), {every + 'pdf': begins(b'%PDF-')}),
    ('a csv as an xlsx, by Document', ['LibreOffice, documents'], convert_to('csv', 'Document', 'xlsx'), {every + 'xlsx': packed}),
    ('an xps as a pdf, by Document', ['GXPS Utils, XPS'], convert_to('xps', 'Document', 'pdf'), {every + 'pdf': begins(b'%PDF-')}),
    ('a png as a webp, by Image', ['ImageMagick, images'], convert_to('picture', 'Image', 'webp'), {every + 'webp': lambda data: data[:4] == b'RIFF' and data[8:12] == b'WEBP'}),
    ('a pdf as a gif, by Image', ['ImageMagick, images', 'Ghostscript, PDF pages', 'PDFInfo, PDF pages'], convert_to('pdf', 'Image', 'gif'), {every + 'gif': begins(b'GIF8')}),
    ('an svg as a png, by Vector Graphic', ['Inkscape, SVG'], convert_to('svg', 'SVG', 'png'), {every + 'png': begins(b'\x89PNG')}),
    ('an svg as an eps, by Vector Graphic', ['Inkscape, SVG'], convert_to('svg', 'SVG', 'eps'), {every + 'eps': begins(b'%!PS')}),
    ('a png as an svg, by Traced Image', ['Potrace, tracing', 'ImageMagick, images'], convert_to('picture', 'Trace', 'svg'), {every + 'svg': says(b'<svg')}),
    ('a dia as an svg, by Drawing', ['Dia, drawings'], convert_to('dia', 'Drawing', 'svg'), {every + 'svg': says(b'<svg')}),
    ('a dia as a shape & its icon, by Drawing', ['Dia, drawings'], convert_to('dia', 'Drawing', 'shape'), {every + 'shape': says(('<icon>' + RUN + '-every.png</icon>').encode()), every + 'png': begins(b'\x89PNG')}),
    ('a gv as an svg, by Graph', ['Graphviz, graphs'], convert_to('gv', 'Graph', 'svg'), {every + 'svg': says(b'<svg')}),
    ('an md as an rst, by Markup', ['Pandoc, markup'], convert_to('md', 'Markup', 'rst'), {every + 'rst': says(b'A heading')}),
    ('a tex as a pdf, by LaTeX', ['XeLaTeX, LaTeX'], convert_to('tex', 'LaTeX', 'pdf'), {every + 'pdf': begins(b'%PDF-')}),
    ('a json as a yaml, by Data File', ['Dasel, data'], convert_to('json', 'Data', 'yaml'), {every + 'yaml': says(b'letters')}),
    ('a json as an xml, by Data File', ['Dasel, data', 'yq, XML data'], convert_to('json', 'Data', 'xml'), {every + 'xml': says(b'<name>letters</name>')}),
    ('a msg as an eml, by Email', ['msgconvert, email'], convert_to('msg', 'Email', 'eml'), {every + 'eml': says(b'Hello from the end to end test')}),
    ('a txt as an epub, by E-Book', ['Calibre, e-books'], convert_to('document', 'Ebook', 'epub'), {every + 'epub': packed}),
    ('an obj as a glb, by 3D Model', ['Assimp, models'], convert_to('model', 'Model', 'glb'), {every + 'glb': begins(b'glTF')}),
    ('an obj as a gltf & its buffer, by 3D Model', ['Assimp, models'], convert_to('model', 'Model', 'gltf'), {every + 'gltf': says((RUN + '-every.bin').encode()), every + 'bin': letters}),
    ('an stl as a ply, by 3D Model', ['3D models'], convert_to('model in stl', 'Model', 'ply'), {every + 'ply': begins(b'ply')}),
    ('an x3d as a blend, by Blender', ['Blender, scenes & previews'], convert_to('x3d', 'Model', 'blend'), {every + 'blend': begins(b'BLENDER', b'\x28\xb5\x2f\xfd', b'\x1f\x8b')}),
    ('a scad as an stl, by OpenSCAD', ['OpenSCAD, scad'], convert_to('scad', 'Scad', 'stl'), {every + 'stl': begins(b'solid')}),
    ('a zip as a 7z, by Archive', ['7-Zip, all extraction'], convert_to('zip', 'Archive', '7z'), {every + '7z': begins(b'7z\xbc\xaf\x27\x1c')}),
    ('a zip as a tgz, by Archive', ['7-Zip, all extraction', 'Tar, archives'], convert_to('zip', 'Archive', 'tgz'), {every + 'tgz': begins(b'\x1f\x8b')}),
    ('a zip as an iso, by Archive', ['7-Zip, all extraction', 'Mkisofs, iso'], convert_to('zip', 'Archive', 'iso'), {every + 'iso': lambda data: data[32769:32774] == b'CD001'}),
    ('a zip as a rar, by Archive', ['7-Zip, all extraction', 'Rar, archives'], convert_to('zip', 'Archive', 'rar'), {every + 'rar': begins(b'Rar!')}),
    ('two files packed as a zip', ['Zip, archives'], named('filesToArchive', 'csv', 'md') + [('archextension', 'zip'), ('userfilename', RUN + '-packed-up')], {RUN + '-packed-up.zip': packed}),
    ('two files packed as a 7z', ['7-Zip, all extraction'], named('filesToArchive', 'csv', 'md') + [('archextension', '7z'), ('userfilename', RUN + '-packed-up')], {RUN + '-packed-up.7z': begins(b'7z\xbc\xaf\x27\x1c')}),
    ('a zip unpacked', ['7-Zip, all extraction'], named('filesToExtract', 'zip'), {RUN + '-packed.txt': says(b'packed')}),
    ('a pdf that holds its text read as a txt', ['Tesseract, OCR', 'Pdftotext, OCR'], named('pdfworkSelected', 'pdf') + [('pdfextension', 'txt'), ('userpdfconvertfilename', RUN + '-read'), ('method', '1')], {RUN + '-read.txt': says(b'ONE')}),
    ('a pdf read page by page as a docx', ['OCR', 'LibreOffice, documents'], named('pdfworkSelected', 'pdf') + [('pdfextension', 'docx'), ('userpdfconvertfilename', RUN + '-read'), ('method', '2')], {RUN + '-read.docx': packed}),
    ('two pdfs joined', ['PDFUnite, merging'], named('filesToMerge', 'pdf', 'pdf') + [('userfilename', RUN + '-joined')], {RUN + '-joined.pdf': begins(b'%PDF-')}),
    ('a pdf split', ['PDFSeparate, splitting'], named('filesToSplit', 'pdf'), {'every-1.pdf': begins(b'%PDF-'), 'every-2.pdf': begins(b'%PDF-')}),
    ('a png with its metadata taken out', ['MAT2, metadata'], named('filesToStrip', 'picture'), {'e2e_1.png': begins(b'\x89PNG')}),
    ('a picture of an obj', ['Blender, scenes & previews'], named('filesToPreview', 'model') + [('extension', 'jpg'), ('method', 'workbench'), ('userfilename', RUN + '-drawn')], {RUN + '-drawn.jpg': begins(b'\xff\xd8\xff')}),
    ('a report of what three files are', ['File, identification'], named('filesToIdentify', 'picture', 'pdf', 'zip') + [('identifyreport', '1'), ('identifyfilename', RUN + '-facts')], {RUN + '-facts.txt': says(b'e2e.png')})]
  for number, (label, needed, fields, expected) in enumerate(requests, 2):
    lacking = [name for name in needed if not reported_ready(report, name)]
    if lacking != [] or (label.startswith('a msg') and not letter_is_written):
      print('SKIP  11.%d %s: -v does not report %s ready on this installation.' % (number, label, ' & '.join(lacking) if lacking != [] else 'what writes a letter'), flush=True)
      continue
    if fields is None:
      # / The Stream pipeline reads what Video has just made, which is taken out of the session & uploaded under a name of its own.
      made = outputs_named(RUN + '-streaming.ts')
      if made == []:
        print('SKIP  11.%d %s: there is no ts for it to read.' % (number, label), flush=True)
        continue
      fields = [('convertSelected', RUN + '-streaming.ts'), ('conversionFamily', 'Stream'), ('extension', 'mp4'), ('userconvertfilename', RUN + '-streamed')]
    lines, seen, left = watched(folder, expected, lambda: asked(tokens, fields))
    gained = {}
    for name in seen:
      path = os.path.join(folder, name)
      if os.path.isfile(path) and not os.path.islink(path): gained[name] = open(path, 'rb').read()
    check('11.%d %s: it is given as %s, & each file is of its kind' % (number, label, ' & '.join(sorted(expected))), sorted(gained) == sorted(expected) and all(looks_right(gained[name]) for name, looks_right in expected.items()), (sorted(gained), lines[-3:]))
    check('11.%da & nothing was seen in the session but each of them, finished' % number, sorted(seen) == sorted(expected) and all(seen[name] == {(0o100000, len(gained.get(name, b'')))} for name in seen), {name: sorted(at)[:4] for name, at in seen.items()})
    check('11.%db & no folder a tool wrote in is left' % number, left == [], left)
    if label.startswith('an avi as a ts') and every + 'ts' in gained:
      open(os.path.join(WORK, RUN + '-streaming.ts'), 'wb').write(gained[every + 'ts'])
      upload(tokens, os.path.join(WORK, RUN + '-streaming.ts'))
    # / The next kind of one format is asked for by the same name, so what this one made is put out of its way.
    asked(tokens, [('filesToDelete[]', name) for name in gained])
  if not reported_ready(report, media): return
  # / The same asked for twice is given the next free name, & the first is left as it was.
  for _ in range(2): lines, seen, left = watched(folder, [], lambda: asked(tokens, convert_to('sound', 'Audio', 'mp3')))
  check('11.%d a file asked for twice is given the next free name' % (len(requests) + 2), sorted(seen) == [every[:-1] + '_1.mp3'] and os.path.isfile(os.path.join(folder, every + 'mp3')), (sorted(seen), lines[-3:]))
  # / A film that is no film fails, & leaves nothing.
  open(os.path.join(WORK, 'broken.avi'), 'wb').write(random.Random(451).randbytes(4096))
  upload(tokens, os.path.join(WORK, 'broken.avi'))
  lines, seen, left = watched(folder, [], lambda: asked(tokens, [('convertSelected', 'broken.avi'), ('conversionFamily', 'Video'), ('extension', 'mp4'), ('userconvertfilename', RUN + '-broken')]))
  check('11.%d one that cannot be converted gives no file, & leaves none & no folder' % (len(requests) + 3), any('Failed' in line for line in lines) and not os.path.lexists(os.path.join(folder, RUN + '-broken.mp4')) and left == [], (lines[-3:], sorted(seen), left))
  if not reported_ready(report, 'Dia, drawings'): return
  # / A shape's icon is a png. Where a picture of the user's has the name it would have, the shape names another & the picture is left as it was.
  picture = os.path.join(folder, os.path.basename(held['picture']))
  stem = os.path.splitext(os.path.basename(picture))[0]
  as_it_was = open(picture, 'rb').read()
  lines, seen, left = watched(folder, [], lambda: asked(tokens, [('convertSelected', os.path.basename(held['dia'])), ('conversionFamily', 'Drawing'), ('extension', 'shape'), ('userconvertfilename', stem)]))
  drawn = open(os.path.join(folder, stem + '.shape'), 'rb').read() if os.path.isfile(os.path.join(folder, stem + '.shape')) else b''
  check('11.%d a shape whose icon would have the name of a picture of the user\'s names another, & the picture is left as it was' % (len(requests) + 4),
    sorted(seen) == [stem + '.shape', stem + '_1.png'] and ('<icon>' + stem + '_1.png</icon>').encode() in drawn and open(picture, 'rb').read() == as_it_was, (sorted(seen), drawn[:300], lines[-3:]))
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / The run.
version_report = ''
if '1' in PARTS: version_report = part_one()
else: version_report = hrc('-v')[1]
if '2' in PARTS: part_two(version_report)
if '3' in PARTS: part_three(version_report)
if '4' in PARTS: part_four(version_report)
if '5' in PARTS: part_five(version_report)
if '6' in PARTS: part_six(version_report)
if '7' in PARTS: part_seven(version_report)
if '8' in PARTS: part_eight(version_report)
if '9' in PARTS: part_nine()
if '10' in PARTS: part_ten(version_report)
if '11' in PARTS: part_eleven(version_report)
print('hrconvert2-test-e2e: %d checks, %d passed, %d failed.' % (CHECKS, CHECKS - FAILURES, FAILURES), flush=True)
print('Its uploads are in ' + WORK + '.', flush=True)
sys.exit(0 if FAILURES == 0 else 1)
# / -----------------------------------------------------------------------------------
