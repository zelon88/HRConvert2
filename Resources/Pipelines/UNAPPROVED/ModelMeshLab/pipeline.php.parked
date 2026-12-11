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
// / v4.3.9.
// / The Model pipeline's converter. pipelineCore.php loads it only to dispatch a Model conversion.
// / Error block 9000 through 9008 belongs to this pipeline.
// / Assimp & Python 3.14 come from verifiedToolPath(), & PyMeshLab, a library, from its verdict, which verifiedToolVerdict() gives.
// / Assimp is HRConvert2's own build, from v4.3.2, with three importers, OBJ, FBX & glTF 2.0, & the depends.php entry says why.
// / PyMeshLab is HRConvert2's own build, from v4.3.7, installed from the release of its fork, & the depends.php entry says why.
// / Each upload is read by one program. Assimp reads obj, fbx, gltf & glb, & MeshLab, through PyMeshLab, reads stl, ply, off, 3ds & dae.
// / Each runs in a folder of the conversion's own, given a copy of the upload & an empty folder to write into, & only the output leaves.
// / Every input but fbx is judged by the gate before this pipeline is handed it, from v4.3.9, by the gate program pipelineConfig.php
// / names for its format, as the convenience on top of the sandbox. An OBJ that names a material library by a path is handed over
// / as a copy without that line. Until v4.3.9 this file checked a glTF, an OBJ & an OFF itself, & nothing else.
// / No other PyMeshLab is run, from v4.3.7, & neither is meshlabserver, nor a PyMeshLab bundled at Resources/PyMeshLab. A host that
// / cannot install HRConvert2's build converts only what Assimp reads & writes.
// / PyMeshLab needs no display, so it runs under the pymeshlab sandbox profile as the Engine's own account, & Assimp under the assimp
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
// / gltf & glb ask for gltf2 & glb2, from v4.3.2. Assimp names glTF 1.0 gltf & glb, & wrote a gltf & a glb in it until then.
// / dae asks for collada, from v4.3.2, which is the name Assimp knows it by. It wrote one under dae as well, & said dae was unknown.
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
// / A function to find the interpreter that runs HRConvert2's own build of PyMeshLab, from v4.3.7.
// / Accepts nothing. Returns the interpreter's path, or FALSE, & why it may not be used, in that order.
// / PyMeshLab is a library, so verifiedToolPath() verifies it by its version command & hands back no path for it, & its verdict says
// / whether it may be used. That command reads the build HRCONVERT2_BUILD.txt names, so a PyMeshLab without the file is refused.
// / The interpreter is the one that command asks, Python 3.14, which verifiedToolPath() hands back where it is inside its window.
// / Until v4.3.7 any PyMeshLab an interpreter could import was used, then one bundled at Resources/PyMeshLab, & then meshlabserver.
function verifiedPyMeshLabInterpreter() {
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
    $libraryPath = verifiedToolPath('PyMeshLab');
    list ($verdictStatus, $verdictOutput) = verifiedToolVerdict('PyMeshLab');
    if ($verdictStatus !== 'ok') {
      $InterpreterPath = FALSE;
      $RefusalReason = 'PyMeshLab is '.($verdictStatus === '' ? 'unavailable' : $verdictStatus).($verdictOutput !== '' ? ', & said: '.rtrim($verdictOutput, '.') : ''); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryPath, $verdictStatus, $verdictOutput);
  return array($InterpreterPath, $RefusalReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build the PyMeshLab command for one conversion.
// / Accepts the interpreter, the input path & the output path, in order.
// / Returns the command as a string.
// / PyMeshLab decides the output format from the extension of the path it is given, & needs no display & no environment.
// / The interpreter runs isolated, so no PYTHON variable, no user's packages & nothing in the folder it stands in is imported.
// / Until v4.3.7 this built a meshlabserver command under xvfb-run as well, & a bundle's paths & Qt settings.
function buildMeshLabCommand($interpreterPath, $inputPath, $outputPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $MeshLabCommand = '';
  $MeshLabCommand = escapeshellarg((string)$interpreterPath).' -I -c "import pymeshlab; ms = pymeshlab.MeshSet(); ms.load_new_mesh('.escapeshellarg($inputPath).'); ms.save_current_mesh('.escapeshellarg($outputPath).');" 2>&1';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $interpreterPath, $inputPath, $outputPath);
  return $MeshLabCommand; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the exit status one attempt of one stage or two is judged by, from v4.3.1.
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
// / A function to say whether the Assimp in use reads only what HRConvert2's own build reads, from v4.3.2.
// / Accepts the program's path. Returns whether it does & the formats it reads besides, in that order.
// / HRConvert2's own build reads obj, fbx, gltf & glb, & vrm, which is glTF 2.0 by another name, & nothing else. That is what keeps
// / every other importer Assimp carries away from an upload, because Assimp chooses an importer by what a file holds where no
// / importer claims its extension. Dependency Core uses no other build, & this holds where an operator names some other program in
// / the manifest, so a distribution's Assimp is never handed an upload in its place.
// / listext opens no file, so it runs outside the sandbox, as Dependency Core asks the program its version.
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
// / A function to make the folders one model conversion works in, from v4.3.2.
// / Accepts the staged input's path. Returns whether all four were made, the work folder & the in, mid & out folders inside it, in that order.
// / makeWorkFolder() makes the work folder beside the staged input, new & private to the account running the conversion. in holds the
// / copy of the upload a converter reads, mid what the first of two converters writes for the second, & out what the last one writes.
// / A converter is shown the folder it reads, read only, & the one it writes, & so it never sees the user's own folder.
// / A work folder whose inner folders were not all made is still named, so the caller takes it away.
function makeModelWorkFolders($pathname) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $FoldersAreMade = FALSE;
  $WorkFolder = $InFolder = $MidFolder = $OutFolder = '';
  $folderWasMade = FALSE;
  list ($folderWasMade, $WorkFolder) = makeWorkFolder($pathname, 'model');
  if ($folderWasMade) {
    $InFolder = $WorkFolder.$DirSep.'in';
    $MidFolder = $WorkFolder.$DirSep.'mid';
    $OutFolder = $WorkFolder.$DirSep.'out';
    $FoldersAreMade = (@mkdir($InFolder, 0700) && @mkdir($MidFolder, 0700) && @mkdir($OutFolder, 0700)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderWasMade, $pathname);
  return array($FoldersAreMade, $WorkFolder, $InFolder, $MidFolder, $OutFolder); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to move a converted model out of the folder it was written in, from v4.3.2.
// / Accepts the path the converter wrote & the path the core chose for the output, in that order.
// / Returns whether the output was placed & why it was not, in that order.
// / Only the output leaves, & a gltf's buffer with it, under the name the gltf gives it, which was chosen free before the converter ran.
// / The buffer takes its name by a link, which fails rather than replaces a name taken since, so nothing of the user's is written over.
// / Each must be a plain file, because a link placed in the user's folder would be followed when it is downloaded. Whatever else the
// / converter wrote goes with its folder, as a side file of the Collada exporter does, & as anything an exploited converter wrote would.
// / The output is renamed where both folders share a filesystem, & copied where they do not.
function placeModelOutput($workOutput, $newPathname) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $OutputIsPlaced = FALSE;
  $PlacementReason = '';
  $workBuffer = $placedBuffer = '';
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
          if (!$bufferIsPlaced && !file_exists($placedBuffer) && !is_link($placedBuffer)) $bufferIsPlaced = @copy($workBuffer, $placedBuffer);
          if (!$bufferIsPlaced) $PlacementReason = basename($placedBuffer).', its buffer, was taken or could not be written.'; } } }
    if ($PlacementReason === '') {
      $OutputIsPlaced = (@rename((string)$workOutput, (string)$newPathname) or (@copy((string)$workOutput, (string)$newPathname) && @unlink((string)$workOutput)));
      if (!$OutputIsPlaced) {
        $PlacementReason = 'It could not be written there.';
        @unlink((string)$newPathname);
        // / The buffer placed a moment ago is this conversion's own, & is no use without the gltf that names it.
        if ($bufferIsPlaced) @unlink($placedBuffer); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workBuffer, $placedBuffer, $bufferIsPlaced, $workOutput, $newPathname);
  return array($OutputIsPlaced, $PlacementReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to convert 3D model formats.
// / Each upload is read by one program, from v4.3.2. Assimp reads obj, fbx, gltf & glb, & MeshLab, through HRConvert2's build of
// / PyMeshLab, reads stl, ply, off, 3ds & dae. Assimp writes every format it can, & MeshLab writes the rest, so the route follows from
// / what reads the input & what writes the output. Assimp alone, MeshLab alone, MeshLab before Assimp, called normalize, & Assimp before
// / MeshLab, called bridge.
// / Between two, a model in the conversion's own folder carries it, & the second runs only where the first left one. MeshLab writes an
// / obj for Assimp. Assimp writes a 3ds for MeshLab, from v4.3.2, where it wrote an obj, because meshlabserver 2020.09 read no obj at
// / all, & a 3ds is binary, so no name in the model becomes a line or a tag MeshLab reads. A 3ds carries no vertex colours, which an stl
// / has no place for in any case.
// / MeshLab writes STL & PLY, from v4.3.2, so no conversion runs Assimp's PreTransformVertices, which its STL & PLY exporters ran.
// / A format neither reads, or neither writes, is refused before anything runs.
// / x, 3mf & dxf are written & not read, from v4.3.2. MeshLab has no reader for any of them, & the own build no importer.
// / x3d & ctm are written & not read, from v4.3.7. Assimp writes x3d & MeshLab writes ctm.
// / Each converter reads a copy of the upload & writes into an empty folder, which makeModelWorkFolders() makes, & only the output
// / leaves it, under the name the core chose. Until v4.3.2 a converter was shown the user's own folder, & wrote what it liked there.
// / The gate judged the upload before this pipeline was handed it, from v4.3.9, & a refusal there is a warning, because an upload
// / caused it & it was handled. An Assimp reading more than HRConvert2's own build reads is never used, & neither is a PyMeshLab but HRConvert2's.
// / The function is longer than most, so it returns the six value contract, whose first value is its sanity check.
function convertModels($pathname, $newPathname, $extension) {
  // / Set variables.
  global $Verbose, $Lol, $Lolol, $StopCounter, $SleepTimer, $DirSep, $EnableMemoryProtection;
  // / The six value pipeline contract. Success, errors, path, extension, filename & PID.
  // / The last two keep their defaults, & $WorkerPID stays 0 unless a detached process is supervised.
  $OutputFilename = basename($newPathname);
  $WorkerPID = 0;
  $ConversionSuccess = $ConversionErrors = $pyMeshLabInterpreter = $assimpBinary = $commandMayRun = FALSE;
  $foldersAreMade = $inputIsStaged = $outputIsPlaced = $readsOnlyItsOwn = $nameWasFound = $assimpIsNeeded = $meshlabIsNeeded = FALSE;
  $returnData = $assimpData = $inputExt = $outputExt = $pyMeshLabRefusal = $conversionRoute = $meshlabCommand = $assimpCommand = $lastCommand = '';
  $workFolder = $inFolder = $midFolder = $outFolder = $stagedInput = $middlePath = $workOutput = $workName = $bufferPath = $freePath = $freeName = $placementReason = '';
  $assimpReads = $meshlabReads = $assimpWrites = $meshlabWrites = $otherFormats = array();
  $stopper = $exitStatus = $stageStatus = 0;
  $sleepTime = $SleepTimer;
  // / Isolate the extensions to route the model through the proper utility.
  $inputExt = strtolower(pathinfo($pathname, PATHINFO_EXTENSION));
  $outputExt = strtolower(trim((string)$extension, '.'));
  // / Which program reads each upload & which writes each output. These are extensions rather than Assimp identifiers, &
  // / buildAssimpCommand() maps the ones that differ. Assimp reads only what HRConvert2's own build has importers for, & MeshLab reads
  // / the rest, so an upload meets one reader. MeshLab reads & writes more than this, & these are the formats offered.
  // / MeshLab reads no x3d & no ctm, from v4.3.7, & still writes ctm.
  $assimpReads = array('obj', 'fbx', 'gltf', 'glb');
  $meshlabReads = array('stl', 'ply', 'off', '3ds', 'dae');
  $assimpWrites = array('obj', '3ds', 'dae', 'x3d', 'fbx', 'gltf', 'glb', '3mf', 'x', 'assbin', 'json');
  $meshlabWrites = array('ply', 'stl', 'off', 'dxf', 'wrl', 'ctm');
  // / Decide the route once, before anything runs. Retrying a command that cannot succeed only delays the same failure.
  // / READING A FORMAT IS NOT THE SAME AS WRITING IT. Assimp reads more than it writes & MeshLab writes what Assimp cannot.
  if (!in_array($inputExt, $assimpReads, TRUE) && !in_array($inputExt, $meshlabReads, TRUE)) {
    $ConversionErrors = TRUE;
    errorEntry('Neither Assimp nor MeshLab reads the '.$inputExt.' format here!', 9005, FALSE); }
  else if (in_array($outputExt, $assimpWrites, TRUE)) $conversionRoute = (in_array($inputExt, $assimpReads, TRUE) ? 'assimp' : 'normalize');
  else if (in_array($outputExt, $meshlabWrites, TRUE)) $conversionRoute = (in_array($inputExt, $assimpReads, TRUE) ? 'bridge' : 'meshlab');
  else {
    $ConversionErrors = TRUE;
    errorEntry('Neither Assimp nor MeshLab can write the '.$outputExt.' format!', 9004, FALSE); }
  $assimpIsNeeded = ($conversionRoute !== '' && $conversionRoute !== 'meshlab');
  $meshlabIsNeeded = ($conversionRoute !== '' && $conversionRoute !== 'assimp');
  // / Assimp is what the manifest names, which is HRConvert2's own build, & is never used where it reads more than that build reads.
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
  // / MeshLab is asked for only by a route that runs it, & is reached through HRConvert2's own build of PyMeshLab alone, from v4.3.7.
  // / No other PyMeshLab & no meshlabserver stands in for it, so a route that needs it where it cannot be verified is refused here,
  // / rather than discovered inside the retry loop as a command that cannot work. A route Assimp alone runs never asks for it.
  if ($meshlabIsNeeded) {
    list ($pyMeshLabInterpreter, $pyMeshLabRefusal) = verifiedPyMeshLabInterpreter();
    if ($pyMeshLabInterpreter === FALSE) {
      $ConversionErrors = TRUE;
      $conversionRoute = '';
      errorEntry('HRConvert2\'s build of PyMeshLab is not usable, so no model it reads or writes can be converted! '.$pyMeshLabRefusal.'.', 9002, FALSE); } }
  // / The upload is staged in a folder of the conversion's own, as the gate passed it. An OBJ the gate rewrote is staged as its copy.
  if ($conversionRoute !== '') {
    if ($Verbose) logEntry('Converting model.');
    list ($foldersAreMade, $workFolder, $inFolder, $midFolder, $outFolder) = makeModelWorkFolders($pathname);
    $stagedInput = $inFolder.$DirSep.basename($pathname);
    if ($foldersAreMade) $inputIsStaged = (@link($pathname, $stagedInput) or @copy($pathname, $stagedInput));
    if (!$inputIsStaged) {
      $ConversionErrors = TRUE;
      $conversionRoute = '';
      errorEntry('Could not stage '.basename((string)$pathname).' for conversion!', 9006, FALSE); } }
  // / A gltf's buffer is written beside it under the gltf's own name, & the gltf names it so. The core chose a free name for the gltf,
  // / & one is chosen for its buffer here, before Assimp runs, so the gltf names the buffer it is placed beside.
  $workName = basename($newPathname);
  if ($conversionRoute !== '' && $outputExt === 'gltf') {
    $bufferPath = dirname($newPathname).$DirSep.pathinfo($newPathname, PATHINFO_FILENAME).'.bin';
    clearstatcache(TRUE, $bufferPath);
    if (file_exists($bufferPath) or is_link($bufferPath)) {
      list ($nameWasFound, $freePath, $freeName) = findFreeOutputName(dirname($newPathname).$DirSep, pathinfo($newPathname, PATHINFO_FILENAME), 'bin');
      if ($nameWasFound) $workName = pathinfo($freeName, PATHINFO_FILENAME).'.gltf';
      else {
        $ConversionErrors = TRUE;
        $conversionRoute = '';
        errorEntry('Could not stage '.basename((string)$pathname).' for conversion!', 9006, FALSE); } } }
  // / An intermediate file bridges the two utilities on any two stage route, in the mid folder, so neither sees the other's input.
  // / It is an obj MeshLab writes for Assimp, & a 3ds Assimp writes for MeshLab.
  $middlePath = $midFolder.$DirSep.'rectified_'.pathinfo($newPathname, PATHINFO_FILENAME).($conversionRoute === 'bridge' ? '.3ds' : '.obj');
  $workOutput = $outFolder.$DirSep.$workName;
  if ($conversionRoute !== '' && $Verbose) logEntry('Model route selected: '.$conversionRoute.', '.$inputExt.' to '.$outputExt.'.');
  // / The interpreter that runs MeshLab's half is recorded, under verbose only, because it is the one verified above.
  if ($conversionRoute !== '' && $meshlabIsNeeded && $Verbose) logEntry('MeshLab work will run through HRConvert2\'s build of PyMeshLab, with '.$pyMeshLabInterpreter.'.');
  // / Attempt the conversion, & stop at the first attempt that leaves a file. From v4.3.1 a converter that ran to its end
  // / & left none is not asked again, because it would leave none again, & one a signal stopped is, as pipelineRetryIsDue() decides.
  // / An attempt runs one stage or two, & is judged by the status modelAttemptStatus() gives it, so a signal stopping either is seen.
  while ($conversionRoute !== '' && pipelineRetryIsDue($workOutput, $stopper, $exitStatus)) {
    // / If the last conversion attempt failed, wait a moment before trying again.
    if ($stopper !== 0) sleep($sleepTime++);
    redeclare($exitStatus, 0);
    // / What a stopped attempt left between its stages is taken away, so an attempt reads only what the one before it finished.
    if (is_file($middlePath)) @unlink($middlePath);
    // / The first stage is MeshLab's on the meshlab & normalize routes, & Assimp's on the assimp & bridge routes. It writes the output
    // / on a one stage route, & the model between the two on a two stage route.
    if ($conversionRoute === 'meshlab' or $conversionRoute === 'normalize') {
      $meshlabCommand = buildMeshLabCommand($pyMeshLabInterpreter, $stagedInput, ($conversionRoute === 'normalize' ? $middlePath : $workOutput));
      list ($commandMayRun, $meshlabCommand) = sandboxCommand($meshlabCommand, $stagedInput, ($conversionRoute === 'normalize' ? $middlePath : $workOutput), FALSE, 'pymeshlab');
      if (!$commandMayRun) {
        $ConversionErrors = TRUE;
        errorEntry('Bubblewrap is missing or non functional, so this model conversion cannot be isolated!', 9003, FALSE);
        break; }
      redeclare($lastCommand, $meshlabCommand);
      list ($returnData, $stageStatus) = runPipelineCommand($meshlabCommand);
      redeclare($exitStatus, modelAttemptStatus($exitStatus, $stageStatus)); }
    else {
      $assimpCommand = buildAssimpCommand($assimpBinary, $stagedInput, ($conversionRoute === 'bridge' ? $middlePath : $workOutput), ($conversionRoute === 'bridge' ? '3ds' : $outputExt));
      list ($commandMayRun, $assimpCommand) = sandboxCommand($assimpCommand, $stagedInput, ($conversionRoute === 'bridge' ? $middlePath : $workOutput), FALSE, 'assimp');
      if (!$commandMayRun) {
        $ConversionErrors = TRUE;
        errorEntry('Bubblewrap is missing or non functional, so this model conversion cannot be isolated!', 9003, FALSE);
        break; }
      redeclare($lastCommand, $assimpCommand);
      list ($assimpData, $stageStatus) = runPipelineCommand($assimpCommand);
      redeclare($exitStatus, modelAttemptStatus($exitStatus, $stageStatus)); }
    // / What a first stage the time limit stopped or a signal ended left between the stages is not a model, from v4.3.5, so it is taken
    // / away & the second stage never reads it. The attempt is judged by the first stage's status, & pipelineRetryIsDue() says so once.
    if (($conversionRoute === 'normalize' or $conversionRoute === 'bridge') && pipelineCommandWasInterrupted($stageStatus) && is_file($middlePath)) @unlink($middlePath);
    // / The second stage reads the model the first wrote, & runs only where the first left one, because the upload is read by one program.
    // / It is sandboxed separately & is judged separately. A first stage that ran does not entitle the second one to skip the check.
    if (($conversionRoute === 'normalize' or $conversionRoute === 'bridge') && is_file($middlePath) && !is_link($middlePath)) {
      if ($conversionRoute === 'normalize') {
        $assimpCommand = buildAssimpCommand($assimpBinary, $middlePath, $workOutput, $outputExt);
        list ($commandMayRun, $assimpCommand) = sandboxCommand($assimpCommand, $middlePath, $workOutput, FALSE, 'assimp');
        if (!$commandMayRun) {
          $ConversionErrors = TRUE;
          errorEntry('Bubblewrap is missing or non functional, so this model conversion cannot be isolated!', 9003, FALSE);
          break; }
        redeclare($lastCommand, $assimpCommand);
        list ($assimpData, $stageStatus) = runPipelineCommand($assimpCommand);
        redeclare($exitStatus, modelAttemptStatus($exitStatus, $stageStatus)); }
      else {
        $meshlabCommand = buildMeshLabCommand($pyMeshLabInterpreter, $middlePath, $workOutput);
        list ($commandMayRun, $meshlabCommand) = sandboxCommand($meshlabCommand, $middlePath, $workOutput, FALSE, 'pymeshlab');
        if (!$commandMayRun) {
          $ConversionErrors = TRUE;
          errorEntry('Bubblewrap is missing or non functional, so this model conversion cannot be isolated!', 9003, FALSE);
          break; }
        redeclare($lastCommand, $meshlabCommand);
        list ($returnData, $stageStatus) = runPipelineCommand($meshlabCommand);
        redeclare($exitStatus, modelAttemptStatus($exitStatus, $stageStatus)); } }
    // / An output a converter that ended before it finished left may be part of one. pipelineRetryIsDue() takes it away, from v4.3.5, before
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
  if ($Verbose && trim($returnData) !== '') logEntry('PyMeshLab returned the following: '.$Lol.'  '.str_replace($Lol, $Lol.'  ', str_replace($Lolol, $Lol, str_replace($Lolol, $Lol, trim($returnData)))));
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
  purgeSensitiveMemory($EnableMemoryProtection, $pyMeshLabInterpreter, $assimpBinary, $commandMayRun, $foldersAreMade, $inputIsStaged, $outputIsPlaced, $readsOnlyItsOwn, $nameWasFound, $assimpIsNeeded, $meshlabIsNeeded, $returnData, $assimpData, $inputExt, $outputExt, $pyMeshLabRefusal, $conversionRoute, $meshlabCommand, $assimpCommand, $lastCommand, $workFolder, $inFolder, $midFolder, $outFolder, $stagedInput, $middlePath, $workOutput, $workName, $bufferPath, $freePath, $freeName, $placementReason, $assimpReads, $meshlabReads, $assimpWrites, $meshlabWrites, $otherFormats, $stopper, $exitStatus, $stageStatus, $sleepTime, $pathname);
  return array($ConversionSuccess, $ConversionErrors, $newPathname, $extension, $OutputFilename, $WorkerPID); }
// / -----------------------------------------------------------------------------------

?>
