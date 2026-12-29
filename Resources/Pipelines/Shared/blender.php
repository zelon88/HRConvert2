<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 12/18/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application Information ...
// / This application is designed to provide a web-interface for converting file formats on
// / a server for users of any web browser without authentication.
// /
// / File Information ...
// / v5.1.7.
// / The Blender shared module, which is not a pipeline & converts nothing on its own, from v5.1.7.
// / It builds the command Blender runs a program with, & holds the part of every program that reads a scene, so the ModelBlender & Preview
// / pipelines read a file the same way. Each pipeline hands it the rest of its program as text.
// / A program reaches Blender as --python-expr, because this application's folder is not in the sandbox Blender runs in.
// / It is version pinned exactly as a pipeline is, by the table in Resources/Contract/app-engine-config.php.
// / It is loaded once per request, before the first pipeline that declared it.
// / It raises no error of its own. A pipeline that cannot run Blender raises its own, because it knows what it was for.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The version of this shared module. Read without executing this file, then matched
// / exactly against the pin in getAcceptedSharedModules().
$SharedModuleVersion = 'v5.1.7';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to list the formats Blender reads & writes here, from v5.1.7.
// / Accepts nothing. Returns the formats Blender reads & the formats it writes, in that order.
// / Each is read by the importer Blender carries for it, & written by its exporter. obj & ply are read by its own importers in C++, &
// / stl, fbx, gltf, glb, x3d, wrl, 3ds & dxf by its add-ons, which are Python. It reads no off, & writes no wrl.
// / blend is Blender's own, & is written & never read. A blend is trusted as a script is, & a render runs a blend's Freestyle style
// / modules whatever auto-execution says, which is one reason blend input is refused.
function blenderFormats() {
  // / Set variables.
  $BlenderReads = $BlenderWrites = array();
  $BlenderReads = array('obj', 'ply', 'stl', 'fbx', 'gltf', 'glb', 'x3d', 'wrl', '3ds', 'dxf');
  $BlenderWrites = array('blend', 'obj', 'ply', 'stl', 'fbx', 'gltf', 'glb', 'x3d', '3ds', 'dxf');
  return array($BlenderReads, $BlenderWrites); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the part of a Blender program that reads a scene, from v5.1.7.
// / Accepts nothing. Returns the Python, which defines load_scene() & drawable_types, the kinds of object that can be drawn or written as
// / a model, & reads the arguments into arguments.
// / Every format is read into an empty scene by its importer. A blend is refused before anything opens it, as is any format
// / no importer here reads, because a blend is trusted as a script is.
// / The add-ons for 3ds & dxf are switched on for the one run, because Blender's factory settings leave them off, & each import starts
// / Blender's factory settings again, which switches them off.
// / Before an x3d or a wrl is read, the X3D add-on is given a picture conversion that hands each path back as it is. Its own
// / hands a gif to another program through a shell, which nothing here allows.
// / What the program cannot read ends it with a sentence a person can read, which Blender prints, & a status that is not 0.
function blenderSceneProgram() {
  // / Set variables.
  $SceneProgram = '';
  $SceneProgram = <<<'PYTHON'
import addon_utils, bpy, os, sys
# The arguments follow the two dashes that end Blender's own.
arguments = sys.argv[sys.argv.index('--') + 1:]
# Switches on the add-ons that read & write 3ds & dxf, for this run alone.
def enable_addons():
    for module_name in ('io_scene_3ds', 'io_import_dxf', 'io_export_dxf'):
        addon_utils.enable(module_name, default_set=False, persistent=False)
# Reads the scene a file holds into an empty scene, by the importer its extension names. A blend is refused before anything opens it.
def load_scene(source_path):
    source_extension = os.path.splitext(source_path)[1].lower().lstrip('.')
    if source_extension not in ('obj', 'ply', 'stl', 'fbx', 'gltf', 'glb', 'x3d', 'wrl', '3ds', 'dxf'):
        sys.exit('Blender reads no ' + source_extension + ' here.')
    bpy.ops.wm.read_factory_settings(use_empty=True)
    enable_addons()
    importers = {'obj': bpy.ops.wm.obj_import, 'ply': bpy.ops.wm.ply_import, 'stl': bpy.ops.import_mesh.stl, 'fbx': bpy.ops.import_scene.fbx,
        'gltf': bpy.ops.import_scene.gltf, 'glb': bpy.ops.import_scene.gltf, 'x3d': bpy.ops.import_scene.x3d, 'wrl': bpy.ops.import_scene.x3d,
        '3ds': bpy.ops.import_scene.max3ds, 'dxf': bpy.ops.import_scene.dxf}
    # The X3D add-on's own picture conversion runs a program through a shell for a gif, so it hands the path back as it is instead.
    if source_extension in ('x3d', 'wrl'):
        import io_scene_x3d.import_x3d as x3d_reader
        x3d_reader.imageConvertCompat = lambda image_path: image_path
    importers[source_extension](filepath=source_path)
# The kinds of object a scene holds that can be drawn or written as a model.
drawable_types = ('MESH', 'CURVE', 'SURFACE', 'META', 'FONT')
PYTHON;
  return $SceneProgram; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build the command Blender runs a program with, from v5.1.7.
// / Accepts Blender's path, the program & the arguments the program reads, in that order. Returns the command as a string.
// / Blender runs in the background, from its factory settings, with no audio & with auto-execution off. A render runs a blend's Freestyle
// / style modules whatever auto-execution says, which is one reason blend input is refused. A Python error in the program ends it with
// / status 1, so a failure is seen. The arguments follow --, where Blender stops reading its own, & each is escaped,
// / so no path a user named is read as an argument of Blender's or as Python. Standard error is captured, because Blender writes the
// / reason a program failed there.
function buildBlenderCommand($blenderBinary, $programText, $programArguments) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BlenderCommand = $argumentText = $programArgument = '';
  foreach ((array)$programArguments as $programArgument) $argumentText = $argumentText.' '.escapeshellarg((string)$programArgument);
  $BlenderCommand = escapeshellarg((string)$blenderBinary).' --background --factory-startup --disable-autoexec -noaudio --python-exit-code 1 --python-expr '
    .escapeshellarg((string)$programText).' --'.$argumentText.' 2>&1';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $argumentText, $programArgument, $blenderBinary, $programText, $programArguments);
  return $BlenderCommand; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the last line Blender printed that says why it stopped, from v5.1.7.
// / Accepts what Blender printed. Returns that line, or an empty string where it printed none.
// / Blender prints its own banner & Mesa's EGL notices on every run, & the line that matters is the last one that is neither.
// / Where the program raised an error, Blender prints the error & then the whole program, after Error: script failed, so only what came
// / before that line is read, & the error's own last line is the reason.
function blenderReason($blenderOutput) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BlenderReason = $outputText = $outputLine = '';
  $outputLines = array();
  $failurePosition = FALSE;
  $outputText = (string)$blenderOutput;
  $failurePosition = strpos($outputText, 'Error: script failed');
  if ($failurePosition !== FALSE) $outputText = substr($outputText, 0, $failurePosition);
  $outputLines = array_values(array_filter(array_map('trim', explode("\n", $outputText)), 'strlen'));
  foreach ($outputLines as $outputLine) if (strpos($outputLine, 'EGL') === FALSE && strpos($outputLine, 'Blender quit') !== 0 && strpos($outputLine, 'Blender ') !== 0) $BlenderReason = $outputLine;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $outputText, $outputLine, $outputLines, $failurePosition, $blenderOutput);
  return $BlenderReason; }
// / -----------------------------------------------------------------------------------

?>
