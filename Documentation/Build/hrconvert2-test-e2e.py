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
# / v4.4.8.
# / This file tests an installed HRConvert2 end to end: its command line as an operator types it, & its page & conversions over
# / HTTP as a browser sends them. It was the HRConvert2 chat's end to end runner, one per release, until v4.4.4, when Purple_Team
# / NCR-0010 asked for it here, & it holds what every release is checked for.
# /
# / Usage, as root, on the machine the installation is on:
# /   sudo python3 Documentation/Build/hrconvert2-test-e2e.py --expect-version=4.4.8 [--url=URL] [--hosted=FOLDER] [--data=FOLDER] [--parts=1,2,3]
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
# / Part 3  Blender, from v4.4.8, over HTTP as Part 2. The ModelBlender pipeline reads an x3d, a wrl, a 3ds & a dxf, writes a blend
# /         & a dxf, & keeps a moving glb's animation in the fbx it writes & that fbx's in the gltf it writes, with the gltf's buffer
# /         beside it. A blend is refused as an input, the one Blender wrote & one whose own script would mark the scene, & Blender's
# /         own program refuses one before it opens it. The Preview operation draws a model with each renderer in each format, &
# /         draws nothing of a model the gate refuses. The gate refuses a gltf whose picture is a data uri that is not base64, & leaves
# /         out of an obj a material library named as the obj itself, after a space or after another byte Blender takes for one.
# /         Blender's own program reads an x3d whose picture is a gif & runs no shell for it. Where NumPy is not usable, an fbx is
# /         refused with NumPy's own errors, 9102 & 9208, & the checks that need NumPy are said to be skipped, as those are where it is.
# /         A check whose formats the installation's config.php does not offer, or whose pipeline -v says is not offered, is said to
# /         be skipped. Blender is skipped where -v does not report it ready, & each check that needs this machine's blender where
# /         there is none.
# /
# / It writes only the files it uploads, in a new folder of its own in /tmp, & what the installation makes of them in a session of
# / its own, which the installation's sweep takes away. It changes no setting & no file of the installation. It reads the model
# / lists from the installation's config.php, the part of Blender's program that reads a scene from its Shared/blender.php, & what
# / its log gained while Part 3 ran. It runs this machine's blender, as root & outside any sandbox: on a fixed program of its own,
# / to write the blend with a script into that folder & to ask whether NumPy imports, & on the installation's own program, to read
# / that blend & an x3d of its own, with the shell calls of Python's os module replaced by a recorder that runs nothing.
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
import base64, glob, json, math, os, re, shutil, struct, subprocess, sys, tempfile, time, wave, zlib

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
PARTS = ['1', '2', '3']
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
# / Says whether -v says a pipeline is not offered, from any line that names it & says NOT OFFERED, from v4.4.8.
def reported_not_offered(report, label):
  return any(line.startswith('  ' + label + ' ') and 'NOT OFFERED' in line for line in report.splitlines())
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
# / -----------------------------------------------------------------------------------

# / -----------------------------------------------------------------------------------
# / The run.
version_report = ''
if '1' in PARTS: version_report = part_one()
else: version_report = hrc('-v')[1]
if '2' in PARTS: part_two(version_report)
if '3' in PARTS: part_three(version_report)
print('hrconvert2-test-e2e: %d checks, %d passed, %d failed.' % (CHECKS, CHECKS - FAILURES, FAILURES), flush=True)
print('Its uploads are in ' + WORK + '.', flush=True)
sys.exit(0 if FAILURES == 0 else 1)
# / -----------------------------------------------------------------------------------
