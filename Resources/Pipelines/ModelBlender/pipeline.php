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
// / The ModelBlender pipeline's converter, from v5.1.7. pipelineCore.php loads it only to dispatch a Model conversion it declares.
// / Error block 9100 through 9119 belongs to this pipeline.
// / It serves the Model family beside the Model pipeline, & is asked first for what it declares, which is every pair that reads x3d,
// / wrl, 3ds or dxf, every pair that writes blend or dxf, & gltf & glb to fbx & back, where Blender keeps a model's animation. It
// / reads no blend, for the reason blenderFormats() gives.
// / Blender comes from verifiedToolPath(), & NumPy, a library, from its verdict, which verifiedToolVerdict() gives.
// / Blender reads the upload with the importer it carries for its format, & writes the output with its exporter. blenderFormats() in the
// / shared module lists both, & blenderSceneProgram() holds the part of the program that reads a scene, which the Preview pipeline uses too.
// / It runs in a folder of the conversion's own, given a copy of the upload & an empty folder to write into, & only the output leaves.
// / Every input but x3d, wrl, dxf & fbx is judged by the gate before this pipeline is handed it, by the gate program
// / pipelineConfig.php names for its format, as the convenience on top of the sandbox.
// / Blender runs under the blender sandbox profile, as the Engine's own account, & never without a sandbox.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline converter cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to give the part of Blender's program that writes a scene, from v5.1.7.
// / Accepts nothing. Returns the Python, which follows blenderSceneProgram()'s & reads the input & the output from its arguments.
// / It writes with the exporter the output's extension names, & writes nothing where the scene holds no model, because every format
// / it writes here holds one, & a file of none is no model.
// / An obj is written with no material library, which would be a second file nobody sees, as Assimp's objnomtl writes one. A gltf is
// / written with its buffer beside it & with no pictures, because nothing places a picture beside it, & a glb carries its pictures within.
// / A blend is written as a copy, so the scene read stays the one open.
function blenderConversionProgram() {
  // / Set variables.
  $ConversionProgram = '';
  $ConversionProgram = <<<'PYTHON'
source_path, target_path = arguments[0], arguments[1]
load_scene(source_path)
if not [scene_object for scene_object in bpy.context.scene.objects if scene_object.type in drawable_types]:
    sys.exit('The scene holds no model, so nothing was written.')
target_extension = os.path.splitext(target_path)[1].lower().lstrip('.')
if target_extension == 'blend':
    bpy.ops.wm.save_as_mainfile(filepath=target_path, copy=True)
elif target_extension == 'obj':
    bpy.ops.wm.obj_export(filepath=target_path, export_materials=False)
elif target_extension == 'ply':
    bpy.ops.wm.ply_export(filepath=target_path)
elif target_extension == 'stl':
    bpy.ops.export_mesh.stl(filepath=target_path)
elif target_extension == 'fbx':
    bpy.ops.export_scene.fbx(filepath=target_path)
elif target_extension == 'glb':
    bpy.ops.export_scene.gltf(filepath=target_path, export_format='GLB')
elif target_extension == 'gltf':
    bpy.ops.export_scene.gltf(filepath=target_path, export_format='GLTF_SEPARATE', export_image_format='NONE')
elif target_extension == 'x3d':
    bpy.ops.export_scene.x3d(filepath=target_path)
elif target_extension == '3ds':
    bpy.ops.export_scene.max3ds(filepath=target_path)
elif target_extension == 'dxf':
    bpy.ops.export.dxf(filepath=target_path)
else:
    sys.exit('Blender writes no ' + target_extension + ' here.')
if not os.path.isfile(target_path):
    sys.exit('Blender wrote nothing.')
PYTHON;
  return $ConversionProgram; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make the folders one Blender conversion runs in, from v5.1.7.
// / Accepts the staged input's path. Returns whether all three were made, the work folder & the in & out folders inside it, in that order.
// / makeWorkFolder() makes the work folder beside the staged input, new & private to the account running the conversion. in holds the
// / copy of the upload Blender reads, & out what it writes. Blender is shown the folder it reads, read only, & the one it writes, & so it
// / never sees the user's own folder.
// / A work folder whose inner folders were not both made is still named, so the caller takes it away.
function makeBlenderWorkFolders($pathname) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $FoldersAreMade = FALSE;
  $WorkFolder = $InFolder = $OutFolder = '';
  $folderWasMade = FALSE;
  list ($folderWasMade, $WorkFolder) = makeWorkFolder($pathname, 'blender');
  if ($folderWasMade) {
    $InFolder = $WorkFolder.$DirSep.'in';
    $OutFolder = $WorkFolder.$DirSep.'out';
    $FoldersAreMade = (@mkdir($InFolder, 0700) && @mkdir($OutFolder, 0700)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderWasMade, $pathname);
  return array($FoldersAreMade, $WorkFolder, $InFolder, $OutFolder); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to move what Blender wrote out of the folder it was written in, from v5.1.7.
// / Accepts the path Blender wrote & the path the core chose for the output, in that order.
// / Returns whether the output was placed & why it was not, in that order.
// / Only the output leaves, & a gltf's buffer with it, under the name the gltf gives it, which was chosen free before Blender ran.
// / The buffer takes its name by a link, which fails rather than replaces a name taken since, so nothing of the user's is written over.
// / Each must be a plain file, because a link placed in the user's folder would be followed when it is downloaded. Whatever else Blender
// / wrote goes with its folder, as anything an exploited reader wrote would.
// / The output is copied out by the kernel's copyFileWithoutFollowing(), from v5.1.7, on one filesystem & on two. It takes its name once it
// / is whole, in the place of whatever has the name, & the work folder goes with the copy Blender left.
// / It places a gltf as the Model pipeline's placeModelOutput() does, & has a name of its own because both pipelines may be loaded at once.
function placeBlenderOutput($workOutput, $newPathname) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $OutputIsPlaced = FALSE;
  $PlacementReason = '';
  $workBuffer = $placedBuffer = $copyNotice = '';
  $bufferIsPlaced = FALSE;
  clearstatcache(TRUE, (string)$workOutput);
  if (!is_file((string)$workOutput) or is_link((string)$workOutput)) $PlacementReason = 'What was written is not a plain file.';
  else {
    if (strtolower(pathinfo((string)$workOutput, PATHINFO_EXTENSION)) === 'gltf') {
      $workBuffer = dirname((string)$workOutput).$DirSep.pathinfo((string)$workOutput, PATHINFO_FILENAME).'.bin';
      $placedBuffer = dirname((string)$newPathname).$DirSep.basename($workBuffer);
      clearstatcache(TRUE, $workBuffer);
      if (file_exists($workBuffer) or is_link($workBuffer)) {
        if (!is_file($workBuffer) or is_link($workBuffer)) $PlacementReason = 'The buffer written beside it is not a plain file.';
        else {
          $bufferIsPlaced = @link($workBuffer, $placedBuffer);
          clearstatcache(TRUE, $placedBuffer);
          if (!$bufferIsPlaced && !file_exists($placedBuffer) && !is_link($placedBuffer)) list ($bufferIsPlaced, $copyNotice) = copyFileWithoutFollowing($workBuffer, $placedBuffer, 0666 & ~umask());
          if (!$bufferIsPlaced) $PlacementReason = trim(basename($placedBuffer).', its buffer, was taken or could not be written. '.$copyNotice); } } }
    if ($PlacementReason === '') {
      list ($OutputIsPlaced, $copyNotice) = copyFileWithoutFollowing((string)$workOutput, (string)$newPathname, 0666 & ~umask());
      if (!$OutputIsPlaced) {
        $PlacementReason = 'It could not be written there. '.$copyNotice;
        // / The buffer placed a moment ago is this conversion's own, & is no use without the gltf that names it.
        if ($bufferIsPlaced) @unlink($placedBuffer); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workBuffer, $placedBuffer, $copyNotice, $bufferIsPlaced, $workOutput, $newPathname);
  return array($OutputIsPlaced, $PlacementReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to convert a 3D scene or model with Blender, from v5.1.7.
// / Accepts the input's path, the output's path & the extension asked for, in that order.
// / Blender reads the input with the importer its format names & writes the output with the exporter its format names, in one run. A
// / format it does not read or does not write here is refused before anything runs, a blend among them, & so is a glb, a gltf or an fbx
// / where NumPy, which Blender's glTF & FBX add-ons import, cannot be verified.
// / Blender reads a copy of the upload & writes into an empty folder, which makeBlenderWorkFolders() makes, & only the output leaves it,
// / under the name the core chose. A gltf's buffer leaves with it, under the name the gltf gives it, which is chosen free before Blender runs.
// / The gate judged the upload before this pipeline was handed it, where pipelineConfig.php names a program for its format.
// / The function is longer than most, so it returns the six value contract, whose first value is its sanity check.
function convertModelsWithBlender($pathname, $newPathname, $extension) {
  // / Set variables.
  global $Verbose, $Lol, $Lolol, $SleepTimer, $DirSep, $EnableMemoryProtection;
  // / The six value pipeline contract. Success, errors, path, extension, filename & PID.
  // / The last two keep their defaults, & $WorkerPID stays 0 unless a detached process is supervised.
  $OutputFilename = basename($newPathname);
  $WorkerPID = 0;
  $ConversionSuccess = $ConversionErrors = $blenderBinary = $numpyPath = $commandMayRun = FALSE;
  $foldersAreMade = $inputIsStaged = $outputIsPlaced = $nameWasFound = $routeIsReady = FALSE;
  $returnData = $inputExt = $outputExt = $blenderCommand = $numpyStatus = $numpyOutput = $blenderStatus = $blenderOutput = $toolSaid = '';
  $workFolder = $inFolder = $outFolder = $stagedInput = $workOutput = $workName = $bufferPath = $freePath = $freeName = $placementReason = '';
  $blenderReads = $blenderWrites = array();
  $stopper = $exitStatus = 0;
  $sleepTime = $SleepTimer;
  $inputExt = strtolower(pathinfo($pathname, PATHINFO_EXTENSION));
  $outputExt = strtolower(trim((string)$extension, '.'));
  list ($blenderReads, $blenderWrites) = blenderFormats();
  // / Decide whether Blender can do this once, before anything runs. Retrying a command that cannot succeed only delays the same failure.
  if (!in_array($inputExt, $blenderReads, TRUE)) {
    $ConversionErrors = TRUE;
    errorEntry('Blender does not read the '.$inputExt.' format here!', 9105, FALSE); }
  else if (!in_array($outputExt, $blenderWrites, TRUE)) {
    $ConversionErrors = TRUE;
    errorEntry('Blender cannot write the '.$outputExt.' format here!', 9104, FALSE); }
  else {
    $blenderBinary = verifiedToolPath('Blender');
    if ($blenderBinary === FALSE) {
      $ConversionErrors = TRUE;
      list ($blenderStatus, $blenderOutput) = verifiedToolVerdict('Blender');
      errorEntry('The installed Blender version is missing, unidentifiable, too old or too new!'.($blenderStatus !== '' ? ' It is '.$blenderStatus.($blenderOutput !== '' ? ': '.$blenderOutput : '.') : ''), 9101, FALSE); }
    // / NumPy is asked for only where a glb, a gltf or an fbx is read or written, because Blender's glTF & FBX add-ons are all that
    // / import it.
    // / A library has no path, so verifiedToolPath() gives FALSE whatever it finds, & the verdict it keeps is the answer.
    else if (in_array($inputExt, array('gltf', 'glb', 'fbx'), TRUE) or in_array($outputExt, array('gltf', 'glb', 'fbx'), TRUE)) {
      $numpyPath = verifiedToolPath('NumPy');
      list ($numpyStatus, $numpyOutput) = verifiedToolVerdict('NumPy');
      if ($numpyStatus !== 'ok') {
        $ConversionErrors = TRUE;
        errorEntry('NumPy is not usable, so Blender reads & writes no glb, no gltf & no fbx! It is '.($numpyStatus === '' ? 'unavailable' : $numpyStatus).($numpyOutput !== '' ? ', & said: '.rtrim($numpyOutput, '.') : '').'.', 9102, FALSE); }
      else $routeIsReady = TRUE; }
    else $routeIsReady = TRUE; }
  // / The upload is staged in a folder of the conversion's own, as the gate passed it.
  if ($routeIsReady) {
    if ($Verbose) logEntry('Converting a model with Blender.');
    list ($foldersAreMade, $workFolder, $inFolder, $outFolder) = makeBlenderWorkFolders($pathname);
    $stagedInput = $inFolder.$DirSep.basename($pathname);
    if ($foldersAreMade) $inputIsStaged = (@link($pathname, $stagedInput) or @copy($pathname, $stagedInput));
    if (!$inputIsStaged) {
      $routeIsReady = FALSE;
      $ConversionErrors = TRUE;
      errorEntry('Could not stage '.basename((string)$pathname).' for conversion!', 9106, FALSE); } }
  // / A gltf's buffer is written beside it under the gltf's own name, & the gltf names it so. The core chose a free name for the gltf,
  // / & one is chosen for its buffer here, before Blender runs, so the gltf names the buffer it is placed beside.
  $workName = basename($newPathname);
  if ($routeIsReady && $outputExt === 'gltf') {
    $bufferPath = dirname($newPathname).$DirSep.pathinfo($newPathname, PATHINFO_FILENAME).'.bin';
    clearstatcache(TRUE, $bufferPath);
    if (file_exists($bufferPath) or is_link($bufferPath)) {
      list ($nameWasFound, $freePath, $freeName) = findFreeOutputName(dirname($newPathname).$DirSep, pathinfo($newPathname, PATHINFO_FILENAME), 'bin');
      if ($nameWasFound) $workName = pathinfo($freeName, PATHINFO_FILENAME).'.gltf';
      else {
        $routeIsReady = FALSE;
        $ConversionErrors = TRUE;
        errorEntry('Could not stage '.basename((string)$pathname).' for conversion!', 9106, FALSE); } } }
  $workOutput = $outFolder.$DirSep.$workName;
  if ($routeIsReady && $Verbose) logEntry('Blender converts '.$inputExt.' to '.$outputExt.'.');
  // / Attempt the conversion, & stop at the first attempt that leaves a file. A run that ended & left none is not asked again, because it
  // / would leave none again, & one a signal stopped is, as pipelineRetryIsDue() decides.
  while ($routeIsReady && pipelineRetryIsDue($workOutput, $stopper, $exitStatus)) {
    // / If the last conversion attempt failed, wait a moment before trying again.
    if ($stopper !== 0) sleep($sleepTime++);
    $blenderCommand = buildBlenderCommand($blenderBinary, blenderSceneProgram().PHP_EOL.blenderConversionProgram(), array($stagedInput, $workOutput));
    list ($commandMayRun, $blenderCommand) = sandboxCommand($blenderCommand, $stagedInput, $workOutput, FALSE, 'blender');
    if (!$commandMayRun) {
      $ConversionErrors = TRUE;
      errorEntry('Bubblewrap is missing or non functional, so this Blender conversion cannot be isolated!', 9103, FALSE);
      break; }
    list ($returnData, $exitStatus) = runPipelineCommand($blenderCommand);
    // / What a run the time limit stopped or a signal ended left is taken away by pipelineRetryIsDue(), before an attempt is made again.
    // / Count the number of conversions to avoid infinite loops.
    $stopper++; }
  // / Every attempt was made & none left a file. The error names the last line Blender printed that says why.
  if ($routeIsReady && $commandMayRun && !is_file($workOutput)) {
    $ConversionErrors = TRUE;
    $toolSaid = blenderReason($returnData);
    errorEntry('Blender produced no file after '.$stopper.' attempt(s)!'.($toolSaid !== '' ? ' Blender said: '.$toolSaid : ' Blender said nothing.'), 9100, FALSE); }
  // / Log what Blender printed to the logfile, if it is not blank.
  if ($Verbose && trim($returnData) !== '') logEntry('Blender returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, trim($returnData))));
  // / Only the output leaves the work folder, & a gltf's buffer with it.
  if ($routeIsReady && is_file($workOutput)) {
    list ($outputIsPlaced, $placementReason) = placeBlenderOutput($workOutput, $newPathname);
    if (!$outputIsPlaced) {
      $ConversionErrors = TRUE;
      errorEntry('Could not move the converted model to '.basename((string)$newPathname).'! '.$placementReason, 9107, FALSE); } }
  // / The work folder goes whatever happened, with the copy of the upload & everything Blender left in it.
  if ($workFolder !== '') removeWorkFolder($workFolder);
  // / The output file is the only verdict on whether the conversion produced anything.
  if ($outputIsPlaced && file_exists($newPathname)) $ConversionSuccess = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $blenderBinary, $numpyPath, $commandMayRun, $foldersAreMade, $inputIsStaged, $outputIsPlaced, $nameWasFound, $routeIsReady, $returnData, $inputExt, $outputExt, $blenderCommand, $numpyStatus, $numpyOutput, $blenderStatus, $blenderOutput, $toolSaid, $workFolder, $inFolder, $outFolder, $stagedInput, $workOutput, $workName, $bufferPath, $freePath, $freeName, $placementReason, $blenderReads, $blenderWrites, $stopper, $exitStatus, $sleepTime, $pathname);
  return array($ConversionSuccess, $ConversionErrors, $newPathname, $extension, $OutputFilename, $WorkerPID); }
// / -----------------------------------------------------------------------------------

?>
