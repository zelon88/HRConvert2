<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 9/22/2026 by Justin Grimes, www.github.com/zelon88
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
// / The Model pipeline's converter. pipelineCore.php loads it only to dispatch a Model conversion.
// / Error block 9000 through 9008 belongs to this pipeline.
// / Assimp & Python 3.14 come from verifiedToolPath(), & trimesh, a library, from its verdict, which verifiedToolVerdict() gives.
// / Assimp is the application's own build, from v5.1.7, with three importers, OBJ, FBX & glTF 2.0, & the depends.php entry says why.
// / trimesh is the release pinned in depends.php by its SHA-256, from v5.1.7, in place of MeshLab & PyMeshLab, which the Owner did not
// / renew. That pipeline is kept, unloaded, in Resources/Pipelines/UNAPPROVED/ModelMeshLab, with what brings it back.
// / Each upload is read by one program. Assimp reads obj, fbx, gltf & glb, & trimesh reads stl, ply & off. Until v5.1.7 MeshLab read
// / stl, ply, off & 3ds, & wrote off, dxf, wrl & ctm. This pipeline reads no 3ds now, & writes no dxf, wrl or ctm.
// / Each runs in a folder of the conversion's own, given a copy of the upload & an empty folder to write into, & only the output leaves.
// / Every input but fbx is judged by the gate before this pipeline is handed it, from v5.1.6, by the gate program pipelineConfig.php
// / names for its format, as the convenience on top of the sandbox. An OBJ that names a material library by a path is handed over
// / as a copy without that line.
// / trimesh needs no display, so it runs under the trimesh sandbox profile as the Engine's own account, & Assimp under the assimp
// / profile. Each holds its program's address space to the memory a model is allowed.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt for the contracts this file obeys.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by the core.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRConvert2-34000, A pipeline converter cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to build the Assimp export command for one conversion.
// / Accepts the binary, the input path, the output path & the target extension, in order.
// / Returns the command as a string.
// / Assimp is told the target format, because a guessed format fails with a message naming neither it nor the file.
// / An obj target asks for objnomtl, one self contained obj.
// / The obj exporter writes a material library as a second file, which nobody sees & nothing cleans.
// / gltf & glb ask for gltf2 & glb2, from v5.1.7. Assimp names glTF 1.0 gltf & glb, & wrote a gltf & a glb in it until then.
// / dae asks for collada, from v5.1.7, which is the name Assimp knows it by. It wrote one under dae as well, & said dae was unknown.
function buildAssimpCommand($assimpBinary, $inputPath, $outputPath, $targetExtension) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AssimpCommand = '';
  $formatIdentifier = '';
  $formatIdentifier = strtolower(trim((string)$targetExtension, '.'));
  // / An extension is not always the identifier Assimp knows the format by.
  // / obj becomes objnomtl, which writes the geometry & no material sidecar.
  // / json becomes assjson, the name the exporter is registered as.
  if ($formatIdentifier === 'obj') $formatIdentifier = 'objnomtl';
  if ($formatIdentifier === 'json') $formatIdentifier = 'assjson';
  if ($formatIdentifier === 'gltf') $formatIdentifier = 'gltf2';
  if ($formatIdentifier === 'glb') $formatIdentifier = 'glb2';
  if ($formatIdentifier === 'dae') $formatIdentifier = 'collada';
  // / Standard error is captured. A converter whose failure goes to a stream nothing reads
  // / produces a timeout & no explanation, which is exactly what an unreadable PyMeshLab
  // / traceback did. Every retry then repeated a command nobody could see failing.
  $AssimpCommand = escapeshellarg($assimpBinary).' export '.escapeshellarg($inputPath).' '.escapeshellarg($outputPath).' -f'.escapeshellarg($formatIdentifier).' 2>&1';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $formatIdentifier, $assimpBinary, $inputPath, $outputPath, $targetExtension);
  return $AssimpCommand; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find the interpreter that runs trimesh, from v5.1.7.
// / Accepts nothing. Returns the interpreter's path, or FALSE, & why it may not be used, in that order.
// / trimesh is a library, so verifiedToolPath() verifies it by its version command & hands back no path for it, & its verdict says
// / whether it may be used. That command asks the interpreter trimesh runs in, so a trimesh it cannot import is refused.
// / The interpreter is Python 3.14, which verifiedToolPath() hands back where it is inside its window.
// / Until v5.1.7 resolvePyMeshLabInterpreter() stood here, & found the interpreter that could load PyMeshLab.
function verifiedTrimeshInterpreter() {
  // / Set variables.
  global $EnableMemoryProtection;
  $InterpreterPath = $libraryPath = FALSE;
  $RefusalReason = $verdictStatus = $verdictOutput = '';
  $InterpreterPath = verifiedToolPath('Python 3.14');
  if ($InterpreterPath === FALSE) {
    list ($verdictStatus, $verdictOutput) = verifiedToolVerdict('Python 3.14');
    $RefusalReason = 'Python 3.14 is '.($verdictStatus === '' ? 'unavailable' : $verdictStatus); }
  else {
    // / A library has no path, so this is FALSE whatever the verdict, & the verdict is the answer.
    $libraryPath = verifiedToolPath('trimesh');
    list ($verdictStatus, $verdictOutput) = verifiedToolVerdict('trimesh');
    if ($verdictStatus !== 'ok') {
      $InterpreterPath = FALSE;
      $RefusalReason = 'trimesh is '.($verdictStatus === '' ? 'unavailable' : $verdictStatus).($verdictOutput !== '' ? ', & said: '.rtrim($verdictOutput, '.') : ''); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryPath, $verdictStatus, $verdictOutput);
  return array($InterpreterPath, $RefusalReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build the trimesh command for one conversion, from v5.1.7.
// / Accepts the interpreter, the input path & the output path, in order.
// / Returns the command as a string.
// / trimesh reads the format the input's extension names & writes the one the output's names, & needs no display & no environment.
// / The interpreter runs isolated, so no PYTHON variable, no user's packages & nothing in the folder it stands in is imported.
// / The program is one fixed line, & both paths reach it as arguments, so no path a user named is ever read as Python.
// / It reads the model as one mesh, merging what a file holds as many, & writes nothing where the mesh holds no face, because every
// / format it writes here holds faces, & a file of none is no model. trimesh reads a cloud of points as a mesh of no faces.
// / Until v5.1.7 this pipeline ran MeshLab here, through buildMeshLabCommand().
function buildTrimeshCommand($interpreterPath, $inputPath, $outputPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TrimeshCommand = $trimeshProgram = '';
  $trimeshProgram = 'import sys, trimesh; mesh = trimesh.load(sys.argv[1], force="mesh"); sys.exit("The model holds no face, so nothing was written.") if len(mesh.faces) == 0 else mesh.export(sys.argv[2])';
  $TrimeshCommand = escapeshellarg((string)$interpreterPath).' -I -c '.escapeshellarg($trimeshProgram).' '.escapeshellarg((string)$inputPath).' '.escapeshellarg((string)$outputPath).' 2>&1';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $trimeshProgram, $interpreterPath, $inputPath, $outputPath);
  return $TrimeshCommand; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the exit status one attempt of one stage or two is judged by, from v5.1.7.
// / Accepts the status the attempt was judged by before the stage that just ran, & that stage's status, in that order.
// / Returns the status something outside the converter stopped the first stage with, where it did, & otherwise the status of the
// / stage that just ran.
// / So an attempt is made again where KILL or TERM stopped either stage, as pipelineCommandWasStopped() tells them apart from a crash,
// / & a status a converter chose for itself, which may be higher than a signal's, never hides one.
function modelAttemptStatus($attemptStatus, $stageStatus) {
  // / Set variables.
  global $EnableMemoryProtection;
  $JudgedStatus = 0;
  $JudgedStatus = (pipelineCommandWasStopped($attemptStatus) ? (int)$attemptStatus : (int)$stageStatus);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $JudgedStatus is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $attemptStatus, $stageStatus);
  return $JudgedStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether the Assimp in use reads only what the application's own build reads, from v5.1.7.
// / Accepts the program's path. Returns whether it does & the formats it reads besides, in that order.
// / The application's own build reads obj, fbx, gltf & glb, & vrm, which is glTF 2.0 by another name, & nothing else. That is what keeps
// / every other importer Assimp carries away from an upload, because Assimp chooses an importer by what a file holds where no
// / importer claims its extension. Dependency Core uses no other build, & this holds where an operator names some other program in
// / the manifest, so a distribution's Assimp is never handed an upload in its place.
// / This does not use sandboxCommand(), because listext opens no file, as Dependency Core asks the program its version.
function assimpReadsOnlyItsOwn($assimpBinary) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReadsOnlyItsOwn = FALSE;
  $OtherFormats = array();
  $listOutput = $formatMatches = array();
  $listExitCode = 1;
  $listedFormat = '';
  exec(escapeshellarg((string)$assimpBinary).' listext 2>/dev/null', $listOutput, $listExitCode);
  if ($listExitCode === 0 && preg_match_all('/\*\.([A-Za-z0-9_-]+)/', implode(' ', $listOutput), $formatMatches) > 0) {
    foreach ($formatMatches[1] as $listedFormat) if (!in_array(strtolower($listedFormat), array('obj', 'fbx', 'gltf', 'glb', 'vrm'), TRUE)) $OtherFormats[] = strtolower($listedFormat);
    $ReadsOnlyItsOwn = (count($OtherFormats) === 0); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $listOutput, $formatMatches, $listExitCode, $listedFormat, $assimpBinary);
  return array($ReadsOnlyItsOwn, $OtherFormats); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make the folders one model conversion works in, from v5.1.7.
// / Accepts nothing. Returns whether all four were made, the work folder & the in, mid & out folders inside it, in that order.
// / makeSessionWorkFolder() makes the work folder beside the session's own, new & private to the account running the conversion. in holds the
// / copy of the upload a converter reads, mid what the first of two converters made for the second, & out what the one that is running writes.
// / A converter is shown the folder it reads, read only, & the one it writes, & so it never sees the user's own folder.
// / out is the one folder a converter may write in, from HRConvert2 v4.5.1, so makeToolFolder() makes it, & each run is handed a new one. Until then the
// / first of two converters wrote in mid.
// / A work folder whose inner folders were not all made is still named, so the caller takes it away.
function makeModelWorkFolders() {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $FoldersAreMade = FALSE;
  $WorkFolder = $InFolder = $MidFolder = $OutFolder = '';
  $folderWasMade = $outWasMade = FALSE;
  list ($folderWasMade, $WorkFolder) = makeSessionWorkFolder('model');
  if ($folderWasMade) {
    $InFolder = $WorkFolder.$DirSep.'in';
    $MidFolder = $WorkFolder.$DirSep.'mid';
    list ($outWasMade, $OutFolder) = makeToolFolder($WorkFolder, 'out');
    $FoldersAreMade = ($outWasMade && @mkdir($InFolder, 0700) && @mkdir($MidFolder, 0700)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderWasMade, $outWasMade);
  return array($FoldersAreMade, $WorkFolder, $InFolder, $MidFolder, $OutFolder); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to move a converted model out of the folder it was written in, from v5.1.7.
// / Accepts the path the converter wrote & the path the core chose for the output, in that order.
// / Returns whether the output was placed & why it was not, in that order.
// / Only the output leaves, & a gltf's buffer with it, under the name the gltf gives it, which was free in the session before the converter ran.
// / Both go in the folder the core handed this pipeline, from HRConvert2 v4.5.1, & the core places them in the session.
// / The buffer takes its name by a link, which fails rather than replaces.
// / Each must be a plain file, because a link would be followed when it is downloaded. Whatever else the
// / converter wrote goes with its folder, as a side file of the Collada exporter does, & as anything an exploited converter wrote would.
// / The output is copied out by the kernel's copyFileWithoutFollowing(), from v5.1.7, on one filesystem & on two. It takes its name once it
// / is whole, in the place of whatever has the name, & the work folder goes with the copy the converter left.
function placeModelOutput($workOutput, $newPathname) {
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
// / A function to convert 3D model formats.
// / Each upload is read by one program, from v5.1.7. Assimp reads obj, fbx, gltf & glb, & trimesh, from v5.1.7, reads stl, ply & off.
// / Assimp writes every format it can, & trimesh writes the rest, so the route follows from what reads the input & what writes the
// / output. Assimp alone, trimesh alone, trimesh before Assimp, called normalize, & Assimp before trimesh, called bridge.
// / Between two, a model in the conversion's own folder carries it, & the second runs only where the first left one. It is moved out of the folder
// / the first wrote in, from HRConvert2 v4.5.1, & the second is handed a new one, so it finds nothing else the first left. It is a glb both
// / ways, from v5.1.7, which each writes & reads. A glb holds a model's names as JSON strings, which both writers escape, so no name
// / in the model becomes a line or a tag the second program reads. A mesh's vertex colours cross where trimesh writes it. Where Assimp
// / writes it, it holds a material, & trimesh keeps the colours apart from what it writes. Until then an obj carried it, both ways.
// / trimesh writes STL & PLY, from v5.1.7, so no conversion runs Assimp's PreTransformVertices, which its STL & PLY exporters ran.
// / A format neither reads, or neither writes, is refused before anything runs.
// / x, 3mf, x3d, 3ds & dae are written & not read here, from v5.1.7, all by Assimp. dxf, wrl & ctm were MeshLab's to write, & this
// / pipeline writes none of them from v5.1.7.
// / Each converter reads a copy of the upload & writes into an empty folder, which makeModelWorkFolders() makes, & only the output
// / leaves it, under the name the core chose. Until v5.1.7 a converter was shown the user's own folder, & wrote what it liked there.
// / The gate judged the upload before this pipeline was handed it, from v5.1.6, & a refusal there is a warning, because an upload
// / caused it & it was handled. An Assimp reading more than the application's own build reads is never used.
// / The function is longer than most, so it returns the six value contract, whose first value is its sanity check.
function convertModels($pathname, $newPathname, $extension) {
  // / Set variables.
  global $Verbose, $Lol, $Lolol, $SleepTimer, $DirSep, $EnableMemoryProtection;
  // / The six value pipeline contract. Success, errors, path, extension, filename & PID.
  // / The last two keep their defaults, & $WorkerPID stays 0 unless a detached process is supervised.
  $OutputFilename = basename($newPathname);
  $WorkerPID = 0;
  $ConversionSuccess = $ConversionErrors = $trimeshInterpreter = $assimpBinary = $commandMayRun = FALSE;
  $foldersAreMade = $inputIsStaged = $outputIsPlaced = $readsOnlyItsOwn = $nameWasFound = $assimpIsNeeded = $trimeshIsNeeded = $stagesAreTwo = $middleIsReady = FALSE;
  $returnData = $assimpData = $inputExt = $outputExt = $trimeshRefusal = $conversionRoute = $trimeshCommand = $assimpCommand = $lastCommand = '';
  $workFolder = $inFolder = $midFolder = $outFolder = $stagedInput = $middlePath = $workOutput = $stageOutput = $workName = $freeName = $placementReason = '';
  $assimpReads = $trimeshReads = $assimpWrites = $trimeshWrites = $otherFormats = array();
  $stopper = $exitStatus = $stageStatus = 0;
  $sleepTime = $SleepTimer;
  // / Isolate the extensions to route the model through the proper utility.
  $inputExt = strtolower(pathinfo($pathname, PATHINFO_EXTENSION));
  $outputExt = strtolower(trim((string)$extension, '.'));
  // / Which program reads each upload & which writes each output. These are extensions rather than Assimp identifiers, &
  // / buildAssimpCommand() maps the ones that differ. Assimp reads only what the application's own build has importers for, & trimesh reads
  // / the rest, so an upload meets one reader. trimesh reads & writes more than this, & these are the formats offered.
  // / Until v5.1.7 MeshLab read stl, ply, off & 3ds here, & wrote off, dxf, wrl & ctm.
  $assimpReads = array('obj', 'fbx', 'gltf', 'glb');
  $trimeshReads = array('stl', 'ply', 'off');
  $assimpWrites = array('obj', '3ds', 'dae', 'x3d', 'fbx', 'gltf', 'glb', '3mf', 'x', 'assbin', 'json');
  $trimeshWrites = array('ply', 'stl', 'off');
  // / Decide the route once, before anything runs. Retrying a command that cannot succeed only delays the same failure.
  // / READING A FORMAT IS NOT THE SAME AS WRITING IT. Assimp reads more than it writes & trimesh writes what Assimp cannot.
  if (!in_array($inputExt, $assimpReads, TRUE) && !in_array($inputExt, $trimeshReads, TRUE)) {
    $ConversionErrors = TRUE;
    errorEntry('Neither Assimp nor trimesh reads the '.$inputExt.' format here!', 9005, FALSE); }
  else if (in_array($outputExt, $assimpWrites, TRUE)) $conversionRoute = (in_array($inputExt, $assimpReads, TRUE) ? 'assimp' : 'normalize');
  else if (in_array($outputExt, $trimeshWrites, TRUE)) $conversionRoute = (in_array($inputExt, $assimpReads, TRUE) ? 'bridge' : 'trimesh');
  else {
    $ConversionErrors = TRUE;
    errorEntry('Neither Assimp nor trimesh can write the '.$outputExt.' format!', 9004, FALSE); }
  $assimpIsNeeded = ($conversionRoute !== '' && $conversionRoute !== 'trimesh');
  $trimeshIsNeeded = ($conversionRoute !== '' && $conversionRoute !== 'assimp');
  // / Assimp is what the manifest names, which is the application's own build, & is never used where it reads more than that build reads.
  if ($assimpIsNeeded) {
    $assimpBinary = verifiedToolPath('Assimp');
    if ($assimpBinary === FALSE) {
      $ConversionErrors = TRUE;
      $conversionRoute = '';
      errorEntry('The installed Assimp version is missing, unidentifiable, or too old!', 9001, FALSE); }
    else {
      list ($readsOnlyItsOwn, $otherFormats) = assimpReadsOnlyItsOwn($assimpBinary);
      if (!$readsOnlyItsOwn) {
        $ConversionErrors = TRUE;
        $conversionRoute = '';
        errorEntry('The Assimp in use reads '.(count($otherFormats) > 0 ? implode(', ', array_slice($otherFormats, 0, 12)).(count($otherFormats) > 12 ? ' & more' : '') : 'nothing it will name').' besides obj, fbx, gltf & glb, so it was not used!', 9008, FALSE); } } }
  // / trimesh is asked for only by a route that runs it, as the release depends.php pins, from v5.1.7. A route that needs it where it
  // / cannot be verified is refused here, rather than discovered inside the retry loop as a command that cannot work. A route Assimp
  // / alone runs never asks for it.
  if ($trimeshIsNeeded) {
    list ($trimeshInterpreter, $trimeshRefusal) = verifiedTrimeshInterpreter();
    if ($trimeshInterpreter === FALSE) {
      $ConversionErrors = TRUE;
      $conversionRoute = '';
      errorEntry('trimesh is not usable, so no model it reads or writes can be converted! '.$trimeshRefusal.'.', 9002, FALSE); } }
  // / The upload is staged in a folder of the conversion's own, as the gate passed it. An OBJ the gate rewrote is staged as its copy.
  if ($conversionRoute !== '') {
    if ($Verbose) logEntry('Converting model.');
    list ($foldersAreMade, $workFolder, $inFolder, $midFolder, $outFolder) = makeModelWorkFolders();
    $stagedInput = $inFolder.$DirSep.basename($pathname);
    if ($foldersAreMade) $inputIsStaged = (@link($pathname, $stagedInput) or @copy($pathname, $stagedInput));
    if (!$inputIsStaged) {
      $ConversionErrors = TRUE;
      $conversionRoute = '';
      errorEntry('Could not stage '.basename((string)$pathname).' for conversion!', 9006, FALSE); } }
  // / A gltf's buffer is written beside it under the gltf's own name, & the gltf names it so. The core chose a name free in the session for the gltf,
  // / & the Engine's findCompanionName() finds one for its buffer here, before Assimp runs, so the gltf names the buffer it is placed beside.
  $workName = basename($newPathname);
  if ($conversionRoute !== '' && $outputExt === 'gltf') {
    list ($nameWasFound, $freeName) = findCompanionName(pathinfo($newPathname, PATHINFO_FILENAME), 'bin');
    if ($nameWasFound) $workName = $freeName.'.gltf';
    else {
      $ConversionErrors = TRUE;
      $conversionRoute = '';
      errorEntry('Could not stage '.basename((string)$pathname).' for conversion!', 9006, FALSE); } }
  // / An intermediate file bridges the two utilities on any two stage route, in the mid folder, so neither sees the other's input.
  // / It is a glb both ways, from v5.1.7. Until then it was an obj, both ways.
  // / The first stage writes it in the out folder, as the last writes the output, & it is moved to the mid folder once that stage has ended.
  $stagesAreTwo = ($conversionRoute === 'normalize' or $conversionRoute === 'bridge');
  $middlePath = $midFolder.$DirSep.'rectified_'.pathinfo($newPathname, PATHINFO_FILENAME).'.glb';
  $workOutput = $outFolder.$DirSep.$workName;
  $stageOutput = ($stagesAreTwo ? $outFolder.$DirSep.basename($middlePath) : $workOutput);
  if ($conversionRoute !== '' && $Verbose) logEntry('Model route selected: '.$conversionRoute.', '.$inputExt.' to '.$outputExt.'.');
  // / The interpreter that runs trimesh's half is recorded, under verbose only, because it is the one verified above.
  if ($conversionRoute !== '' && $trimeshIsNeeded && $Verbose) logEntry('trimesh work will run with '.$trimeshInterpreter.'.');
  // / Attempt the conversion, & stop at the first attempt that leaves a file. From v5.1.7 a converter that ran to its end
  // / & left none is not asked again, because it would leave none again, & one a signal stopped is, as pipelineRetryIsDue() decides.
  // / An attempt runs one stage or two, & is judged by the status modelAttemptStatus() gives it, so a signal stopping either is seen.
  while ($conversionRoute !== '' && pipelineRetryIsDue($workOutput, $stopper, $exitStatus)) {
    // / If the last conversion attempt failed, wait a moment before trying again.
    if ($stopper !== 0) sleep($sleepTime++);
    redeclare($exitStatus, 0);
    redeclare($middleIsReady, FALSE);
    // / What a stopped attempt left between its stages is taken away, so an attempt reads only what the one before it finished.
    if (is_file($middlePath)) @unlink($middlePath);
    // / The first stage is trimesh's on the trimesh & normalize routes, & Assimp's on the assimp & bridge routes. It writes the output
    // / on a one stage route, & the model between the two on a two stage route.
    if ($conversionRoute === 'trimesh' or $conversionRoute === 'normalize') {
      $trimeshCommand = buildTrimeshCommand($trimeshInterpreter, $stagedInput, $stageOutput);
      list ($commandMayRun, $trimeshCommand) = sandboxCommand($trimeshCommand, $stagedInput, $stageOutput, FALSE, 'trimesh');
      if (!$commandMayRun) {
        $ConversionErrors = TRUE;
        errorEntry('Bubblewrap is missing or non functional, so this model conversion cannot be isolated! '.answerSandboxRefusal(9003), 9003, FALSE);
        break; }
      redeclare($lastCommand, $trimeshCommand);
      list ($returnData, $stageStatus) = runPipelineCommand($trimeshCommand);
      redeclare($exitStatus, modelAttemptStatus($exitStatus, $stageStatus)); }
    else {
      $assimpCommand = buildAssimpCommand($assimpBinary, $stagedInput, $stageOutput, ($conversionRoute === 'bridge' ? 'glb' : $outputExt));
      list ($commandMayRun, $assimpCommand) = sandboxCommand($assimpCommand, $stagedInput, $stageOutput, FALSE, 'assimp');
      if (!$commandMayRun) {
        $ConversionErrors = TRUE;
        errorEntry('Bubblewrap is missing or non functional, so this model conversion cannot be isolated! '.answerSandboxRefusal(9003), 9003, FALSE);
        break; }
      redeclare($lastCommand, $assimpCommand);
      list ($assimpData, $stageStatus) = runPipelineCommand($assimpCommand);
      redeclare($exitStatus, modelAttemptStatus($exitStatus, $stageStatus)); }
    // / What a first stage the time limit stopped or a signal ended left between the stages is not a model, from v5.1.7, so it stays where it is
    // / & the second stage never reads it. The attempt is judged by the first stage's status, & pipelineRetryIsDue() says so once.
    // / A model the first stage finished is moved to the mid folder, & the second stage is given a new folder to write in.
    if ($stagesAreTwo && !pipelineCommandWasInterrupted($stageStatus) && is_file($stageOutput) && !is_link($stageOutput)) $middleIsReady = (@rename($stageOutput, $middlePath) && renewToolFolder($outFolder));
    // / The second stage reads the model the first wrote, & runs only where the first left one, because the upload is read by one program.
    // / It is sandboxed separately & is judged separately. A first stage that ran does not entitle the second one to skip the check.
    if ($middleIsReady) {
      if ($conversionRoute === 'normalize') {
        $assimpCommand = buildAssimpCommand($assimpBinary, $middlePath, $workOutput, $outputExt);
        list ($commandMayRun, $assimpCommand) = sandboxCommand($assimpCommand, $middlePath, $workOutput, FALSE, 'assimp');
        if (!$commandMayRun) {
          $ConversionErrors = TRUE;
          errorEntry('Bubblewrap is missing or non functional, so this model conversion cannot be isolated! '.answerSandboxRefusal(9003), 9003, FALSE);
          break; }
        redeclare($lastCommand, $assimpCommand);
        list ($assimpData, $stageStatus) = runPipelineCommand($assimpCommand);
        redeclare($exitStatus, modelAttemptStatus($exitStatus, $stageStatus)); }
      else {
        $trimeshCommand = buildTrimeshCommand($trimeshInterpreter, $middlePath, $workOutput);
        list ($commandMayRun, $trimeshCommand) = sandboxCommand($trimeshCommand, $middlePath, $workOutput, FALSE, 'trimesh');
        if (!$commandMayRun) {
          $ConversionErrors = TRUE;
          errorEntry('Bubblewrap is missing or non functional, so this model conversion cannot be isolated! '.answerSandboxRefusal(9003), 9003, FALSE);
          break; }
        redeclare($lastCommand, $trimeshCommand);
        list ($returnData, $stageStatus) = runPipelineCommand($trimeshCommand);
        redeclare($exitStatus, modelAttemptStatus($exitStatus, $stageStatus)); } }
    // / An output a converter that ended before it finished left may be part of one. pipelineRetryIsDue() takes it away, from v5.1.7, before
    // / the attempt is made again where that is allowed. This pipeline took it away itself until then.
    // / Count the number of conversions to avoid infinite loops.
    $stopper++; }
  // / Every attempt was made & none left a file.
  // / What the converter printed is logged below, with --Enhanced Logging Verbosity-- on.
  // / A route that could not be sandboxed has already said so, & ran nothing to judge.
  if ($conversionRoute !== '' && $commandMayRun && !is_file($workOutput)) {
    $ConversionErrors = TRUE;
    errorEntry('The model converter produced no file after '.$stopper.' attempt(s)!', 9000, FALSE);
    // / The error on its own says only that something was tried. The command is what was tried, & without it an operator has a number
    // / & no way to reproduce the failure. It names this conversion's own folder & carries no secret.
    warningEntry('The command that produced no file was: '.trim($lastCommand));
    // / A converter that produced nothing at all is worth a line of its own. Testing for output & staying silent when there is none
    // / meant the one case that needed explaining was the one case that explained nothing.
    if (trim($returnData) === '' && trim($assimpData) === '') warningEntry('Neither utility produced any output at all. The command was found & run, & it printed nothing on either stream.'); }
  // / Log the output of each utility to the logfile, if it is not blank.
  if ($Verbose && trim($returnData) !== '') logEntry('trimesh returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim($returnData)))));
  if ($Verbose && trim($assimpData) !== '') logEntry('Assimp returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim($assimpData)))));
  // / Only the output leaves the work folder, & a gltf's buffer with it.
  if ($conversionRoute !== '' && is_file($workOutput)) {
    list ($outputIsPlaced, $placementReason) = placeModelOutput($workOutput, $newPathname);
    if (!$outputIsPlaced) {
      $ConversionErrors = TRUE;
      errorEntry('Could not move the converted model to '.basename((string)$newPathname).'! '.$placementReason, 9007, FALSE); } }
  // / The work folder goes whatever happened, with the copy of the upload & everything the converters left in it.
  if ($workFolder !== '') removeWorkFolder($workFolder);
  // / The output file is the only verdict on whether the conversion produced anything.
  if ($outputIsPlaced && file_exists($newPathname)) $ConversionSuccess = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $trimeshInterpreter, $assimpBinary, $commandMayRun, $foldersAreMade, $inputIsStaged, $outputIsPlaced, $readsOnlyItsOwn, $nameWasFound, $assimpIsNeeded, $trimeshIsNeeded, $stagesAreTwo, $middleIsReady, $returnData, $assimpData, $inputExt, $outputExt, $trimeshRefusal, $conversionRoute, $trimeshCommand, $assimpCommand, $lastCommand, $workFolder, $inFolder, $midFolder, $outFolder, $stagedInput, $middlePath, $workOutput, $stageOutput, $workName, $freeName, $placementReason, $assimpReads, $trimeshReads, $assimpWrites, $trimeshWrites, $otherFormats, $stopper, $exitStatus, $stageStatus, $sleepTime, $pathname);
  return array($ConversionSuccess, $ConversionErrors, $newPathname, $extension, $OutputFilename, $WorkerPID); }
// / -----------------------------------------------------------------------------------

?>
