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
// / v5.1.8ur.
// / The Preview pipeline, from v5.1.7. pipelineCore.php loads it only to dispatch a Preview operation.
// / Error block 9200 through 9219 belongs to this pipeline.
// / It declares the Blender shared module, which Pipeline Core loads before it.
// / It is an operation pipeline, which takes a selection of models & draws a picture of each one, with Blender, beside it in the session.
// / It returns three values, the third being the name of every picture it drew, which the core prints for a button & a workflow passes on.
// / A pipeline never prints. See contract 6.
// / It is dispatched by runOperationPipeline('Preview'), never through convert().
// / Blender reads the model with the importer its format names, frames it with a camera of its own & draws it with Workbench, through
// / Mesa with no GPU, or with Cycles on the processor, inside the sandbox, as a jpg or a webp.
// / Files are scanned through runVirusScan(). judgeInputAtGate() & previewOperationFormats() are the Pipeline Core's, & verifyFile(),
// / placeSessionFile(), cleanFiles() & removeGateFolder() the Engine's.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to give the part of Blender's program that draws a picture of a scene, from v5.1.7.
// / Accepts nothing. Returns the Python, which follows blenderSceneProgram()'s & reads the input, the picture, the renderer & the format
// / from its arguments.
// / It frames every part of the scene that can be drawn, from above & to one side, with a camera of its own, & draws the first frame of
// / any animation the scene holds.
// / Its compositor & its sequencer are left out, so what is drawn is the scene. Workbench lights it from a studio of its own, & Cycles from
// / a sun & the world, with 32 samples & no denoising.
// / Freestyle is turned off on every scene & every view layer before anything is drawn, because a render runs Freestyle's style modules
// / whatever auto-execution says.
// / It draws nothing where the scene holds nothing that can be drawn.
function blenderPreviewProgram() {
  // / Set variables.
  $PreviewProgram = '';
  $PreviewProgram = <<<'PYTHON'
import math
from mathutils import Vector
source_path, target_path, renderer_name, picture_format = arguments[0], arguments[1], arguments[2], arguments[3]
load_scene(source_path)
scene = bpy.context.scene
drawable = [scene_object for scene_object in scene.objects if scene_object.type in drawable_types]
if not drawable:
    sys.exit('The scene holds no model, so no picture was drawn.')
# The first frame of any animation the scene holds is the one drawn.
scene.frame_set(scene.frame_start)
corners = [scene_object.matrix_world @ Vector(corner) for scene_object in drawable for corner in scene_object.bound_box]
low = Vector((min(corner.x for corner in corners), min(corner.y for corner in corners), min(corner.z for corner in corners)))
high = Vector((max(corner.x for corner in corners), max(corner.y for corner in corners), max(corner.z for corner in corners)))
centre = (low + high) / 2
radius = max((high - low).length / 2, 0.000001)
# A camera of its own, turned toward the scene from above & to one side, & moved until every part fits the picture, with a margin of a
# fifth. A scene of up to 200000 points is fitted by its points, & a larger one by the corners of the box around each part.
camera_data = bpy.data.cameras.new('HRConvert2 Preview Camera')
camera_data.clip_start = radius / 1000
camera_data.clip_end = radius * 100
camera = bpy.data.objects.new('HRConvert2 Preview Camera', camera_data)
scene.collection.objects.link(camera)
scene.camera = camera
view_direction = Vector((1.0, -1.25, 0.8)).normalized()
camera.location = centre + view_direction * radius * 4
camera.rotation_euler = (-view_direction).to_track_quat('-Z', 'Y').to_euler()
scene.render.resolution_x = 1024
scene.render.resolution_y = 1024
bpy.context.view_layer.update()
fitted_points = corners
if sum(len(scene_object.data.vertices) for scene_object in drawable if scene_object.type == 'MESH') <= 200000:
    fitted_points = [scene_object.matrix_world @ vertex.co for scene_object in drawable if scene_object.type == 'MESH' for vertex in scene_object.data.vertices] or corners
fitted_location = camera.camera_fit_coords(bpy.context.evaluated_depsgraph_get(), [axis for point in fitted_points for axis in point])[0]
camera.location = fitted_location + view_direction * (fitted_location - centre).length * 0.2
# A plain grey world behind every picture.
world = bpy.data.worlds.new('HRConvert2 Preview World')
world.color = (0.35, 0.35, 0.35)
scene.world = world
if renderer_name == 'cycles':
    scene.render.engine = 'CYCLES'
    scene.cycles.device = 'CPU'
    scene.cycles.samples = 32
    scene.cycles.use_denoising = False
    sun_data = bpy.data.lights.new('HRConvert2 Preview Sun', 'SUN')
    sun_data.energy = 3.0
    sun = bpy.data.objects.new('HRConvert2 Preview Sun', sun_data)
    scene.collection.objects.link(sun)
    sun.rotation_euler = (math.radians(50), 0, math.radians(30))
else:
    scene.render.engine = 'BLENDER_WORKBENCH'
    scene.display.shading.light = 'STUDIO'
    scene.display.shading.color_type = 'MATERIAL'
scene.use_nodes = False
scene.render.use_compositing = False
scene.render.use_sequencer = False
scene.render.resolution_x = 1024
scene.render.resolution_y = 1024
scene.render.resolution_percentage = 100
scene.render.film_transparent = False
scene.render.use_file_extension = False
scene.render.image_settings.file_format = 'JPEG' if picture_format == 'jpg' else 'WEBP'
scene.render.image_settings.color_mode = 'RGB'
scene.render.image_settings.quality = 90
scene.render.filepath = target_path
# Freestyle is turned off on every scene & every view layer, because a render runs its style modules whatever auto-execution says.
for each_scene in bpy.data.scenes:
    each_scene.render.use_freestyle = False
    for view_layer in each_scene.view_layers:
        view_layer.use_freestyle = False
bpy.ops.render.render(write_still=True)
if not os.path.isfile(target_path):
    sys.exit('Blender drew nothing.')
PYTHON;
  return $PreviewProgram; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to draw one picture of one model, in a folder of its own, & place it in the session, from v5.1.7.
// / Accepts Blender's path, the verified copy of the model, the model's extension, the name the picture is given, the picture's format &
// / the renderer, in that order.
// / Returns whether a picture was placed, the name it was placed under & whether anything went wrong, in that order.
// / The model is copied into the folder's in folder as input & its extension, so Blender reads no name a user chose, & the picture is
// / written to its out folder. Blender is shown the one, read only, & the other. The kernel's copyFileWithoutFollowing() copies it, from
// / v5.1.7, as verifyFile() copies one.
// / The gate judges the copy first, where the pipeline names a program for its format, & Blender reads what the gate passed or the copy
// / it wrote. A model the gate refused, or could not judge, is not drawn, & the Gate Core has said why.
// / Where Workbench draws nothing, as where Mesa is missing, Cycles draws the picture instead, with a warning, because a subsystem that
// / can fall back falls back before it errors. It is given a new folder to write in, from HRConvert2 v4.5.1.
// / Blender runs through runPipelineCommand(), so a picture a run the time limit stopped or a signal ended left is removed by
// / discardInterruptedOutput() before it can be placed.
// / The folder is one makeSessionWorkFolder() makes beside the session's & removeWorkFolder() takes away, from v5.1.7, whatever happened in it.
function previewOneModel($blenderBinary, $verifiedCopy, $fileExtension, $pictureName, $pictureFormat, $rendererName) {
  // / Set variables.
  global $Verbose, $DirSep, $Lol, $Lolol, $EnableMemoryProtection;
  $PictureWasPlaced = $PreviewErrors = FALSE;
  $PlacedName = '';
  $stagingFolder = $inFolder = $outFolder = $stagedInput = $readPath = $pictureOutput = $previewCommand = $returnData = $toolSaid = $gateOutcome = $gateFolder = $usedRenderer = '';
  $folderWasMade = $outWasMade = $foldersAreMade = $sandboxIsAvailable = $nameWasRefused = $inputIsReady = FALSE;
  $exitStatus = 0;
  list ($folderWasMade, $stagingFolder) = makeSessionWorkFolder('preview');
  $inFolder = $stagingFolder.$DirSep.'in';
  if ($folderWasMade) list ($outWasMade, $outFolder) = makeToolFolder($stagingFolder, 'out');
  $stagedInput = $inFolder.$DirSep.'input.'.$fileExtension;
  $pictureOutput = $outFolder.$DirSep.'picture.'.$pictureFormat;
  $foldersAreMade = ($outWasMade && @mkdir($inFolder, 0700));
  if (!$foldersAreMade or !copyFileWithoutFollowing((string)$verifiedCopy, $stagedInput, 0666 & ~umask())[0]) {
    $PreviewErrors = TRUE;
    errorEntry('A folder to draw '.$pictureName.' in could not be made, so no picture was drawn!', 9204, FALSE); }
  else {
    list ($gateOutcome, $readPath, $gateFolder) = judgeInputAtGate('Preview', $stagedInput, $fileExtension);
    $inputIsReady = in_array($gateOutcome, array('open', 'pass', 'rewrite'), TRUE);
    if (!$inputIsReady) $PreviewErrors = TRUE; }
  // / Workbench is asked first where it was asked for, & Cycles where Workbench drew nothing.
  foreach (($rendererName === 'workbench' ? array('workbench', 'cycles') : array('cycles')) as $usedRenderer) {
    if (!$inputIsReady or is_file($pictureOutput)) break;
    if ($usedRenderer === 'cycles' && $rendererName === 'workbench') {
      if (!renewToolFolder($outFolder)) break;
      warningEntry('Workbench drew no picture of '.$pictureName.', so Cycles drew it instead.'); }
    $previewCommand = buildBlenderCommand($blenderBinary, blenderSceneProgram().PHP_EOL.blenderPreviewProgram(), array($readPath, $pictureOutput, $usedRenderer, $pictureFormat));
    list ($sandboxIsAvailable, $previewCommand) = sandboxCommand($previewCommand, $readPath, $pictureOutput, FALSE, 'blender');
    if (!$sandboxIsAvailable) {
      $PreviewErrors = TRUE;
      errorEntry('Bubblewrap is missing or non functional, so no picture can be drawn in isolation! '.answerSandboxRefusal(9205), 9205, FALSE);
      break; }
    list ($returnData, $exitStatus) = runPipelineCommand($previewCommand);
    discardInterruptedOutput($pictureOutput, $exitStatus);
    if ($Verbose && trim($returnData) !== '') logEntry('Blender returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, trim($returnData))));
    clearstatcache(TRUE, $pictureOutput); }
  if ($inputIsReady && $sandboxIsAvailable) {
    // / The picture Blender wrote is the only verdict on whether it drew anything. The error names the last line Blender printed that says why.
    if (!is_file($pictureOutput) or is_link($pictureOutput) or (int)filesize($pictureOutput) === 0) {
      $PreviewErrors = TRUE;
      $toolSaid = blenderReason($returnData);
      errorEntry('Blender drew no picture of '.$pictureName.'!'.($toolSaid !== '' ? ' Blender said: '.$toolSaid : ' Blender said nothing.'), 9206, FALSE); }
    else {
      list ($PictureWasPlaced, $PlacedName, $nameWasRefused) = placeSessionFile($pictureOutput, $pictureName);
      if ($nameWasRefused) {
        $PreviewErrors = TRUE;
        warningEntry('The name '.$pictureName.' is not one this server accepts, so the picture drawn under it was not kept.'); }
      else if (!$PictureWasPlaced) {
        $PreviewErrors = TRUE;
        errorEntry('Could not place the picture '.$pictureName.' in the session!', 9207, FALSE); } } }
  if ($gateFolder !== '') removeGateFolder($gateFolder);
  if ($folderWasMade) removeWorkFolder($stagingFolder);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $stagingFolder, $inFolder, $outFolder, $stagedInput, $readPath, $pictureOutput, $previewCommand, $returnData, $toolSaid, $gateOutcome, $gateFolder, $usedRenderer, $folderWasMade, $outWasMade, $foldersAreMade, $sandboxIsAvailable, $nameWasRefused, $inputIsReady, $exitStatus, $blenderBinary, $verifiedCopy, $fileExtension, $pictureName, $pictureFormat, $rendererName);
  return array($PictureWasPlaced, $PlacedName, $PreviewErrors); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to draw a picture of each model of a selection, beside it, from v5.1.7.
// / Accepts the models, the name to give each picture, the picture's format, which is jpg or webp, & the method, which is the renderer,
// / workbench or cycles, in that order.
// / Returns whether any picture was drawn, whether anything went wrong & the name of every picture it drew, in that order.
// / A picture is given the name asked for, or its model's own, with the picture's extension, & the next free name when that is taken, so
// / nothing in the session is ever written over.
// / A format or a renderer that is neither of the two is drawn as a jpg, or by Workbench, with a warning, because the core & a workflow
// / offer only those two & anything else was not sent by a page.
// / Only a format previewOperationFormats() lists is read, so a request a page did not send is refused before anything is staged.
// / A file is scanned through runVirusScan() before it is read, when $VirusScan is set.
// / The function is longer than most, so it returns a sanity check as its first value.
function previewModels($FilesToPreview, $UserFilename, $UserExtension, $Method) {
  // / Set variables.
  global $Verbose, $VirusScan, $EnableMemoryProtection;
  $PreviewComplete = $PreviewErrors = FALSE;
  $PreviewedFiles = array();
  $file = $fileExtension = $pathname = $oldPathname = $oldExtension = $newPathname = $resolvedFilename = $pictureName = $placedName = $scannerUsed = '';
  $blenderStatus = $blenderOutput = $numpyStatus = $numpyOutput = $pictureFormat = $rendererName = '';
  $variableIsSanitized = $fileIsVerified = $scanComplete = $virusFound = $pictureWasPlaced = $pictureErrors = FALSE;
  $blenderBinary = $numpyPath = FALSE;
  $scanFindings = $acceptedFormats = array();
  $UserFilename = (string)$UserFilename;
  $acceptedFormats = previewOperationFormats();
  $pictureFormat = strtolower(trim((string)$UserExtension, '. '));
  $rendererName = strtolower(trim((string)$Method));
  if (!in_array($pictureFormat, array('jpg', 'webp'), TRUE)) {
    warningEntry('A picture was asked for in a format that is neither jpg nor webp, so a jpg was drawn.');
    $pictureFormat = 'jpg'; }
  if (!in_array($rendererName, array('workbench', 'cycles'), TRUE)) {
    warningEntry('A picture was asked of a renderer that is neither Workbench nor Cycles, so Workbench drew it.');
    $rendererName = 'workbench'; }
  // / Blender is supplied by verifiedToolPath(), which asks the manifest, so the version that was verified is the version that runs.
  $blenderBinary = verifiedToolPath('Blender');
  // / Make sure the input files are formatted into an array.
  if (!is_array($FilesToPreview)) $FilesToPreview = array($FilesToPreview);
  // / A refusal names the status the Dependency Core gave Blender & the line of its output that says the most, so the error says what to fix.
  if ($blenderBinary === FALSE) {
    $PreviewErrors = TRUE;
    $FilesToPreview = array();
    list ($blenderStatus, $blenderOutput) = verifiedToolVerdict('Blender');
    errorEntry('Blender is missing, unidentifiable, too old or too new, so no picture was drawn!'.($blenderStatus !== '' ? ' It is '.$blenderStatus.($blenderOutput !== '' ? ': '.$blenderOutput : '.') : ''), 9200, FALSE); }
  foreach ($FilesToPreview as $file) {
    // / Make sure the file is sanitized before processing it.
    list ($file, $variableIsSanitized) = sanitize($file, TRUE);
    if (!$variableIsSanitized or !is_string($file) or $file === '' or $file === '.' or $file === '..' or $file === 'index.html') {
      $PreviewErrors = TRUE;
      errorEntry('Could not sanitize the input file!', 9201, FALSE);
      continue; }
    if ($Verbose) logEntry('User selected to Preview file '.$file.'.');
    redeclare($fileExtension, getExtension($file));
    if (!in_array($fileExtension, $acceptedFormats, TRUE)) {
      $PreviewErrors = TRUE;
      warningEntry('The file '.$file.' is not a format a picture is drawn of here, so none was drawn.');
      continue; }
    // / NumPy is asked for only where a glb, a gltf or an fbx is read, because Blender's glTF & FBX importers are all that import it.
    // / A library has no path, so verifiedToolPath() gives FALSE whatever it finds, & the verdict it keeps is the answer. It is asked
    // / once a request, by the first glb, gltf or fbx.
    if (in_array($fileExtension, array('gltf', 'glb', 'fbx'), TRUE)) {
      if ($numpyStatus === '') {
        $numpyPath = verifiedToolPath('NumPy');
        list ($numpyStatus, $numpyOutput) = verifiedToolVerdict('NumPy'); }
      if ($numpyStatus !== 'ok') {
        $PreviewErrors = TRUE;
        errorEntry('NumPy is not usable, so Blender draws no glb, no gltf & no fbx! It is '.($numpyStatus === '' ? 'unavailable' : $numpyStatus).($numpyOutput !== '' ? ', & said: '.rtrim($numpyOutput, '.') : '').'.', 9208, FALSE);
        continue; } }
    // / verifyFile() stages a copy in the temporary folder, & that copy is what is drawn.
    list ($fileIsVerified, $pathname, $oldPathname, $oldExtension, $newPathname, $resolvedFilename) = verifyFile($file, '', '', TRUE, TRUE, FALSE);
    if (!$fileIsVerified) {
      $PreviewErrors = TRUE;
      errorEntry('Could not verify the input file.', 9202, FALSE);
      continue; }
    // / Scan the file with the default scanner if $VirusScan is set to TRUE in config.php.
    if ($VirusScan) {
      if ($Verbose) logEntry('Starting virus scan.');
      list ($scanComplete, $virusFound, $scanFindings, $scannerUsed) = runVirusScan(array($pathname), '');
      if (!$scanComplete) {
        $PreviewErrors = TRUE;
        errorEntry('Could not perform a virus scan of '.$file.', so no picture was drawn!', 9203, FALSE);
        continue; }
      if ($virusFound) {
        $PreviewErrors = TRUE;
        warningEntry('A virus was found in '.$file.', so no picture was drawn.');
        continue; } }
    // / A picture is named for its model, or as asked, with the picture's own extension.
    redeclare($pictureName, (($UserFilename !== '') ? $UserFilename : (string)pathinfo($file, PATHINFO_FILENAME)).'.'.$pictureFormat);
    // / The values before them are shredded first, as redeclare() would, because a list() cannot pass through redeclare().
    purgeSensitiveMemory($EnableMemoryProtection, $pictureWasPlaced, $placedName, $pictureErrors);
    list ($pictureWasPlaced, $placedName, $pictureErrors) = previewOneModel($blenderBinary, $pathname, $fileExtension, $pictureName, $pictureFormat, $rendererName);
    if ($pictureErrors) $PreviewErrors = TRUE;
    if ($pictureWasPlaced) {
      $PreviewedFiles[] = $placedName;
      if ($Verbose) logEntry('Drew a picture of '.$file.' as '.$placedName.'.'); } }
  if (count($PreviewedFiles) > 0) $PreviewComplete = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $file, $fileExtension, $pathname, $oldPathname, $oldExtension, $newPathname, $resolvedFilename, $pictureName, $placedName, $scannerUsed, $blenderStatus, $blenderOutput, $numpyStatus, $numpyOutput, $pictureFormat, $rendererName, $variableIsSanitized, $fileIsVerified, $scanComplete, $virusFound, $pictureWasPlaced, $pictureErrors, $blenderBinary, $numpyPath, $scanFindings, $acceptedFormats, $FilesToPreview, $UserFilename, $UserExtension, $Method);
  return array($PreviewComplete, $PreviewErrors, $PreviewedFiles); }
// / -----------------------------------------------------------------------------------
?>
