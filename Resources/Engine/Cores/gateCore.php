<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProprietary Engine, Copyright on 11/28/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / File Information ...
// / v5.0.1ur.
// / The Gate Core, one of the Engine's cores, from HRConvert2 v4.3.9.
// / It judges what a file holds before the pipeline that will read it opens it, so a file a reader cannot safely take never reaches it.
// / It is the fabric of the gate, & a gate program is what it runs. The fabric is the same for every format & every application: it
// / loads a program at the version the application pins, gives it blocks for reading a file safely, & acts on its verdict. A program
// / knows one format & nothing else, & lives in the pipeline library at Resources/Pipelines/Gates, so a format is judged by adding a
// / program & naming it, & never by changing the Engine.
// / A pipeline names the program that judges each of its inputs in $PipelineGates, & the Pipeline Core asks the gate at dispatch, just
// / before that pipeline opens the file. A program passes a file, refuses it, or passes a copy of it it rewrote, & says why.
// / A refusal is a warning, because an upload caused it & it was handled, & it ends the conversion, because the file is what was wrong
// / & another pipeline would be handed the same file. A program that cannot judge a file costs that pipeline the conversion, as a
// / missing tool does, & the Pipeline Core falls back to the next pipeline that claims it before it errors.
// / The sandbox is the boundary. The gate is the convenience in front of it, as ABOUT_SCAD_SANITIZATION.txt says of OpenSCAD's.
// / The application pins it exactly via $RequiredGateCoreVersion, & the Engine's startEngine() loads it after the Pipeline Core.
// / It raises no error of its own. The Pipeline Core raises 34011 once no pipeline is left that could take the file.
// / See Documentation/ABOUT_THE_GATE.txt.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by an application.
// / quickDie is not available here, because a component loaded directly has no core to
// / provide it. This is the one documented exception to quickDie being the only halt.
// / It names the Engine, as every other Engine core does.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! Engine-35000, A core component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The version of this component. Read by the application without executing this file.
$GateCoreVersion = 'v5.0.1ur';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to report which gate programs this application accepts & at what version.
// / Accepts no arguments. Returns an array keyed by file name, valued by exact version.
// / A gate program is code the Engine runs on an upload, so this is an allowlist for the same reason getAcceptedPipelines() is one,
// / & a file in the Gates folder that is not named here is never read. It is read from $EngineAcceptedGates, which the application's
// / contract sets, & held to the Pipeline Core's own filter.
function getAcceptedGatePrograms() {
  // / Set variables.
  global $EngineAcceptedGates;
  $AcceptedGatePrograms = array();
  $AcceptedGatePrograms = filterAllowlist(isset($EngineAcceptedGates) ? $EngineAcceptedGates : array(), '/^[A-Za-z0-9][A-Za-z0-9_-]*\.php$/', 'list of accepted gate programs');
  return $AcceptedGatePrograms; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read what a gate program declares, without executing it.
// / Accepts the program's text. Returns its version, its entry point, the formats it judges & whether it may rewrite a file, in that order.
// / Each is read by a pattern, as a pipeline's version is, so a program built for another Gate Core is judged before it is loaded.
// / A declaration a program does not make is empty, & a format list holds only plain lowercase extensions.
function readGateDeclarations($programText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $DeclaredVersion = $DeclaredEntryPoint = '';
  $DeclaredFormats = array();
  $DeclaresRewrites = FALSE;
  $declarationMatches = $formatMatches = array();
  $formatName = '';
  if (preg_match('/\$GateProgramVersion\s*=\s*\'([^\']+)\'/', (string)$programText, $declarationMatches)) $DeclaredVersion = trim($declarationMatches[1]);
  if (preg_match('/\$GateProgramEntryPoint\s*=\s*\'([A-Za-z][A-Za-z0-9_]*)\'/', (string)$programText, $declarationMatches)) $DeclaredEntryPoint = $declarationMatches[1];
  if (preg_match('/\$GateProgramFormats\s*=\s*array\(([^)]*)\)/', (string)$programText, $declarationMatches) && preg_match_all('/\'([^\']*)\'/', $declarationMatches[1], $formatMatches)) {
    foreach ($formatMatches[1] as $formatName) if (preg_match('/^[a-z0-9]{1,16}$/D', $formatName)) $DeclaredFormats[] = $formatName; }
  $DeclaresRewrites = (preg_match('/\$GateProgramRewrites\s*=\s*TRUE\s*;/', (string)$programText) === 1);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $declarationMatches, $formatMatches, $formatName, $programText);
  return array($DeclaredVersion, $DeclaredEntryPoint, array_values(array_unique($DeclaredFormats)), $DeclaresRewrites); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what -v reports of each gate program the application accepts, without loading any, from HRConvert2 v4.3.9.
// / Accepts no arguments. Returns a list of each program's file name, whether it would load & what -v says of it, in that order.
// / A program would load where it is installed, its declarations read & its version is the one pinned, as loadGateProgram() judges.
function reportGatePrograms() {
  // / Set variables.
  global $InstLoc, $DirSep, $EnableMemoryProtection;
  $GateReports = array();
  $acceptedPrograms = $declaredFormats = array();
  $programName = $requiredVersion = $programPath = $programText = $declaredVersion = $declaredEntryPoint = '';
  $declaresRewrites = FALSE;
  $acceptedPrograms = getAcceptedGatePrograms();
  foreach ($acceptedPrograms as $programName => $requiredVersion) {
    $programPath = $InstLoc.$DirSep.'Resources'.$DirSep.'Pipelines'.$DirSep.'Gates'.$DirSep.(string)$programName;
    $programText = (is_file($programPath) ? @file_get_contents($programPath) : FALSE);
    if (is_string($programText)) list ($declaredVersion, $declaredEntryPoint, $declaredFormats, $declaresRewrites) = readGateDeclarations($programText);
    if (!is_string($programText)) $GateReports[] = array((string)$programName, FALSE, 'NOT INSTALLED, so no file it judges is converted');
    else if (ltrim($declaredVersion, 'vV') !== ltrim(trim((string)$requiredVersion), 'vV')) $GateReports[] = array((string)$programName, FALSE, 'FAILED, reports '.($declaredVersion === '' ? 'no version' : ltrim($declaredVersion, 'vV')).', requires '.(string)$requiredVersion);
    else if ($declaredEntryPoint === '' or $declaredFormats === array()) $GateReports[] = array((string)$programName, FALSE, 'REFUSED, it declares no entry point or no format');
    else $GateReports[] = array((string)$programName, TRUE, 'OK, '.ltrim($declaredVersion, 'vV').', judges '.implode(' ', $declaredFormats).($declaresRewrites ? ' & may rewrite' : '')); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $acceptedPrograms, $declaredFormats, $programName, $requiredVersion, $programPath, $programText, $declaredVersion, $declaredEntryPoint, $declaresRewrites);
  return $GateReports; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load one gate program after checking what it declares without executing it.
// / Accepts the program's file name. Returns a readiness boolean & the program's record, in that order.
// / The record holds the program's entry point, the formats it judges & whether it may rewrite a file.
// / A program is loaded once in a request, with require_once, & remembered in $GateProgramsLoaded, so a second file of the same
// / format is judged by the program already loaded.
// / A program that declares no version, a version the application does not pin, no entry point, or no format is refused, & so is
// / one whose entry point is not defined once it is loaded, because an unknown build cannot be cleared.
// / The function is longer than most, so its first return value is its sanity check.
function loadGateProgram($programName) {
  // / Set variables.
  global $InstLoc, $DirSep, $CoreLoaded, $Verbose, $GateProgramsLoaded, $EnableMemoryProtection;
  $ProgramIsReady = FALSE;
  $ProgramRecord = array();
  $acceptedPrograms = $declaredFormats = array();
  $programPath = $programText = $declaredVersion = $declaredEntryPoint = $cleanDeclared = $cleanRequired = '';
  $declaresRewrites = FALSE;
  if (!isset($GateProgramsLoaded) or !is_array($GateProgramsLoaded)) $GateProgramsLoaded = array();
  if (isset($GateProgramsLoaded[(string)$programName])) {
    $ProgramRecord = $GateProgramsLoaded[(string)$programName];
    $ProgramIsReady = TRUE; }
  else {
    $acceptedPrograms = getAcceptedGatePrograms();
    $programPath = $InstLoc.$DirSep.'Resources'.$DirSep.'Pipelines'.$DirSep.'Gates'.$DirSep.(string)$programName;
    if (!isset($acceptedPrograms[(string)$programName])) warningEntry('A pipeline named the gate program '.(string)$programName.', which this application does not accept.');
    else if (!is_file($programPath)) warningEntry('The gate program '.(string)$programName.' is not installed at '.$programPath.'.');
    else {
      $programText = @file_get_contents($programPath);
      if (!is_string($programText) or $programText === '') warningEntry('The gate program '.(string)$programName.' could not be read.');
      else {
        list ($declaredVersion, $declaredEntryPoint, $declaredFormats, $declaresRewrites) = readGateDeclarations($programText);
        $cleanDeclared = ltrim($declaredVersion, 'vV');
        $cleanRequired = ltrim(trim((string)$acceptedPrograms[(string)$programName]), 'vV');
        if ($cleanDeclared === '') warningEntry('The gate program '.(string)$programName.' reports no version & was refused.');
        else if ($cleanDeclared !== $cleanRequired) warningEntry('The gate program '.(string)$programName.' reports v'.$cleanDeclared.' & this application requires v'.$cleanRequired.'. It was refused.');
        else if ($declaredEntryPoint === '' or count($declaredFormats) === 0) warningEntry('The gate program '.(string)$programName.' declares no entry point or no format it judges, & was refused.');
        else if (function_exists($declaredEntryPoint) && !isset($GateProgramsLoaded[(string)$programName])) warningEntry('The gate program '.(string)$programName.' declares the entry point '.$declaredEntryPoint.', which something else already defines. It was refused.');
        else {
          require_once ($programPath);
          if (!function_exists($declaredEntryPoint)) warningEntry('The gate program '.(string)$programName.' does not define its entry point '.$declaredEntryPoint.' & was refused.');
          else {
            $ProgramRecord = array('Name' => (string)$programName, 'EntryPoint' => $declaredEntryPoint, 'Formats' => $declaredFormats, 'Rewrites' => $declaresRewrites);
            $GateProgramsLoaded[(string)$programName] = $ProgramRecord;
            $ProgramIsReady = TRUE;
            if ($Verbose) logEntry('Loaded the gate program '.(string)$programName.'.'); } } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ProgramRecord is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $acceptedPrograms, $declaredFormats, $programPath, $programText, $declaredVersion, $declaredEntryPoint, $cleanDeclared, $cleanRequired, $declaresRewrites, $programName);
  return array($ProgramIsReady, $ProgramRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make the folder a gate program writes the copy it rewrites into.
// / Accepts the staged input's path. Returns whether the folder was made & its path, in that order. The path is empty where none was made.
// / The folder is new & beside the staged input, which is in the temporary location, so a user's own folder never holds it. Only the
// / account running the conversion can open it, & its name begins with a dot & ends in sixteen random hex digits, so mkdir refuses a
// / name already taken & nothing another conversion left is ever written into.
function makeGateFolder($stagedPath) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $FolderWasMade = FALSE;
  $GateFolder = '';
  $candidateFolder = '';
  $candidateFolder = dirname((string)$stagedPath).$DirSep.'.gate-'.bin2hex(random_bytes(8));
  if (is_dir(dirname((string)$stagedPath)) && @mkdir($candidateFolder, 0700)) {
    $FolderWasMade = TRUE;
    $GateFolder = $candidateFolder; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $candidateFolder, $stagedPath);
  return array($FolderWasMade, $GateFolder); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away a folder makeGateFolder() made, & the copy in it.
// / Accepts the folder's path. Returns whether nothing is left at that path.
// / The Engine's cleanFiles() does the removal, held to the folder that holds this one, so a path it is handed cannot reach anything else.
// / A folder that is already gone counts as removed. One that could not be removed is warned about, & the sweep takes it later.
function removeGateFolder($gateFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderWasRemoved = FALSE;
  $cleanerWasAsked = FALSE;
  clearstatcache(TRUE, (string)$gateFolder);
  if ((string)$gateFolder !== '' && is_dir((string)$gateFolder) && !is_link((string)$gateFolder)) {
    $cleanerWasAsked = TRUE;
    cleanFiles((string)$gateFolder, array(dirname((string)$gateFolder))); }
  clearstatcache(TRUE, (string)$gateFolder);
  $FolderWasRemoved = (!file_exists((string)$gateFolder) && !is_link((string)$gateFolder));
  if ($cleanerWasAsked && !$FolderWasRemoved) warningEntry('The gate folder '.basename((string)$gateFolder).' could not be removed, & the sweep will take it away later.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanerWasAsked, $gateFolder);
  return $FolderWasRemoved; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to judge one file with the gate program a pipeline names for its format, before that pipeline opens it.
// / Accepts the pipeline's record, the staged input's path & its extension, in that order.
// / Returns the outcome, the path the pipeline is to read & the gate's folder, in that order.
// / The outcome is open where the pipeline names no program for the format, pass where the program passed the file, rewrite where
// / it passed a copy it wrote, refuse where it refused the file, & unavailable where the file could not be judged.
// / The path is the staged input's, except after a rewrite, when it is the copy's. The copy has the staged input's name, in a folder
// / of its own, which the caller hands to removeGateFolder() once the pipeline is done with it. The folder is empty otherwise.
// / A refusal & a rewrite are warned about here, with the program's reason, & so is every reason a file could not be judged.
// / A program answers with its verdict & its reason, & a verdict it may not give, or a rewrite with no copy, is no verdict.
// / The function is longer than most, so its first return value is its sanity check, because the caller acts on nothing but a known outcome.
function gateUpload($pipelineRecord, $stagedPath, $inputExtension) {
  // / Set variables.
  global $Verbose, $DirSep, $EnableMemoryProtection;
  $GateOutcome = 'open';
  $GatedPath = (string)$stagedPath;
  $GateFolder = '';
  $programName = $pipelineName = $cleanExtension = $copyPath = $entryPointName = $gateVerdict = $gateReason = $fileName = '';
  $programIsReady = $folderWasMade = $copyIsMade = FALSE;
  $programRecord = $programAnswer = array();
  $cleanExtension = strtolower(trim((string)$inputExtension, '. '));
  $fileName = basename((string)$stagedPath);
  $pipelineName = (is_array($pipelineRecord) && isset($pipelineRecord['Folder'])) ? (string)$pipelineRecord['Folder'] : 'unnamed';
  if (is_array($pipelineRecord) && isset($pipelineRecord['Gates']) && is_array($pipelineRecord['Gates']) && isset($pipelineRecord['Gates'][$cleanExtension])) $programName = (string)$pipelineRecord['Gates'][$cleanExtension];
  if ($programName !== '') {
    list ($programIsReady, $programRecord) = loadGateProgram($programName);
    if (!$programIsReady) $GateOutcome = 'unavailable';
    else if (!in_array($cleanExtension, $programRecord['Formats'], TRUE)) {
      $GateOutcome = 'unavailable';
      warningEntry('The '.$pipelineName.' pipeline names the gate program '.$programName.' for '.$cleanExtension.', which it does not judge.'); }
    else {
      // / A program that may rewrite a file is given a path for the copy, in a folder of its own. One that may not is given none.
      if ($programRecord['Rewrites']) {
        list ($folderWasMade, $GateFolder) = makeGateFolder($stagedPath);
        if (!$folderWasMade) {
          $GateOutcome = 'unavailable';
          warningEntry('The gate could not make a folder beside '.$fileName.' for the gate program '.$programName.' to write a copy in.'); }
        else $copyPath = $GateFolder.$DirSep.$fileName; }
      if ($GateOutcome !== 'unavailable') {
        $entryPointName = $programRecord['EntryPoint'];
        $programAnswer = $entryPointName((string)$stagedPath, $copyPath);
        if (is_array($programAnswer) && isset($programAnswer[0], $programAnswer[1]) && is_string($programAnswer[0]) && is_string($programAnswer[1])) {
          $gateVerdict = $programAnswer[0];
          $gateReason = trim($programAnswer[1]); }
        clearstatcache(TRUE, $copyPath);
        $copyIsMade = ($copyPath !== '' && is_file($copyPath) && !is_link($copyPath));
        if ($gateVerdict === 'pass') $GateOutcome = 'pass';
        else if ($gateVerdict === 'refuse') {
          $GateOutcome = 'refuse';
          warningEntry('The upload '.$fileName.' was not converted, because '.($gateReason === '' ? 'the gate program '.$programName.' refused it' : $gateReason).'. The '.$pipelineName.' pipeline never opened it.'); }
        else if ($gateVerdict === 'rewrite' && $copyIsMade) {
          $GateOutcome = 'rewrite';
          $GatedPath = $copyPath;
          warningEntry($fileName.' '.($gateReason === '' ? 'was rewritten' : $gateReason).'. The '.$pipelineName.' pipeline read the copy the gate program '.$programName.' made.'); }
        else if ($gateVerdict === 'unable') {
          $GateOutcome = 'unavailable';
          warningEntry('The gate program '.$programName.' could not judge '.$fileName.', because '.($gateReason === '' ? 'it gave no reason' : $gateReason).'.'); }
        else {
          $GateOutcome = 'unavailable';
          warningEntry('The gate program '.$programName.' gave '.$fileName.' no verdict it may give, so the '.$pipelineName.' pipeline was not given it.'); } } } }
  // / A copy is kept only after a rewrite, & the folder goes otherwise, with anything a program left in it.
  if ($GateOutcome !== 'rewrite' && $GateFolder !== '') {
    removeGateFolder($GateFolder);
    $GateFolder = ''; }
  if ($Verbose && $GateOutcome === 'pass') logEntry('The gate program '.$programName.' passed '.$fileName.' for the '.$pipelineName.' pipeline.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / The three return values are not purged.
  purgeSensitiveMemory($EnableMemoryProtection, $programName, $pipelineName, $cleanExtension, $copyPath, $entryPointName, $gateVerdict, $gateReason, $fileName, $programIsReady, $folderWasMade, $copyIsMade, $programRecord, $programAnswer, $pipelineRecord, $stagedPath, $inputExtension);
  return array($GateOutcome, $GatedPath, $GateFolder); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A block of the gate. A function to read an exact number of bytes from a place in an open file.
// / Accepts the handle, the offset & the number of bytes, in that order. Returns the bytes, or FALSE where that many are not there.
// / A program asks for no more than it means to hold, because the bytes are held in memory.
function gateReadBytes($fileHandle, $byteOffset, $byteCount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReadBytes = FALSE;
  $readText = $readChunk = '';
  $wantedCount = 0;
  $wantedCount = (int)$byteCount;
  if (is_resource($fileHandle) && (int)$byteOffset >= 0 && $wantedCount >= 0 && @fseek($fileHandle, (int)$byteOffset, SEEK_SET) === 0) {
    while (strlen($readText) < $wantedCount) {
      $readChunk = @fread($fileHandle, min(1048576, $wantedCount - strlen($readText)));
      if (!is_string($readChunk) or $readChunk === '') break;
      $readText = $readText.$readChunk; }
    if (strlen($readText) === $wantedCount) $ReadBytes = $readText; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $readText, $readChunk, $wantedCount, $fileHandle, $byteOffset, $byteCount);
  return $ReadBytes; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A block of the gate. A function to read the next line of an open file.
// / Accepts the handle & the longest a line may be, not counting its newline, in that order.
// / Returns the line without its newline & what ended it, in that order: newline, end where the end of the file did, none where
// / nothing was left to read, & long where the line is longer than the limit. A long line is returned as far as it was read.
function gateNextLine($fileHandle, $lengthLimit) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LineText = '';
  $LineEnding = 'none';
  $readLine = FALSE;
  // / fgets reads one byte fewer than it is told, so a line as long as the limit is read whole with its newline.
  if (is_resource($fileHandle)) $readLine = @fgets($fileHandle, (int)$lengthLimit + 2);
  if (is_string($readLine) && $readLine !== '') {
    if (substr($readLine, -1) === "\n") {
      $LineText = substr($readLine, 0, -1);
      $LineEnding = 'newline'; }
    else {
      $LineText = $readLine;
      $LineEnding = ((strlen($readLine) > (int)$lengthLimit or !feof($fileHandle)) ? 'long' : 'end'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $readLine, $fileHandle, $lengthLimit);
  return array($LineText, $LineEnding); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A block of the gate. A function to say whether a file names another by a plain file name, from HRConvert2 v4.3.2.
// / Accepts the name as the file writes it. Returns TRUE for a plain file name & for an empty name, & FALSE for anything else.
// / A plain file name has no slash, no backslash, no colon & no NUL, & is not . or .., as written & once percent encoding is undone.
// / A slash or a backslash reaches another folder, a colon a drive or a scheme, & . & .. a folder itself or the one above it.
// / A plain name is looked for beside the file, which is alone in its folder, so it finds nothing. An empty name opens nothing.
// / It was the Model pipeline's referenceIsPlainName() until HRConvert2 v4.3.9.
function gatePlainName($referenceName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameIsPlain = TRUE;
  $nameForm = '';
  foreach (array((string)$referenceName, rawurldecode((string)$referenceName)) as $nameForm) {
    if ($nameForm === '.' or $nameForm === '..' or strpbrk($nameForm, '/\\:') !== FALSE or strpos($nameForm, "\0") !== FALSE) $NameIsPlain = FALSE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $nameForm, $referenceName);
  return $NameIsPlain; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A block of the gate. A function to say how many bytes a gate program may hold in memory at once.
// / Accepts nothing. Returns a quarter of the memory this request has left, or 256 MiB where PHP sets no limit.
// / PHP ends a request that runs out of memory with nothing to say, so a program reads nothing whole that is larger than this.
// / memory_limit is a number of bytes, or one ending in K, M or G, & -1 where there is no limit. What is left is the limit less the
// / memory PHP has taken from the system, because that is what PHP holds to the limit.
function gateReadBudget() {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReadBudget = 0;
  $limitText = '';
  $memoryLimit = 0;
  $limitText = strtolower(trim((string)ini_get('memory_limit')));
  $memoryLimit = (int)$limitText;
  if (substr($limitText, -1) === 'g') $memoryLimit = $memoryLimit * 1073741824;
  else if (substr($limitText, -1) === 'm') $memoryLimit = $memoryLimit * 1048576;
  else if (substr($limitText, -1) === 'k') $memoryLimit = $memoryLimit * 1024;
  $ReadBudget = ($memoryLimit <= 0 ? 268435456 : intdiv(max(0, $memoryLimit - memory_get_usage(TRUE)), 4));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $limitText, $memoryLimit);
  return $ReadBudget; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A block of the gate. A function to count the keys of every object in a decoded JSON value, from HRConvert2 v4.3.2.
// / Accepts the value json_decode() returned, with each object as an object. Returns the number of keys.
// / PHP keeps one value for a key an object names twice, so a document naming one twice has fewer keys here than in its text.
// / Each object & list is visited once, from a list of those left to visit, & never by recursion, because a count that purged each
// / one it was handed would shred a copy of everything below it at every depth, & write a line to the log for every object.
// / It was the Model pipeline's countDecodedJsonKeys() until HRConvert2 v4.3.9.
function gateCountJsonKeys($decodedValue) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyCount = 0;
  $valuesLeft = array();
  $visitedValue = $memberValue = NULL;
  $valuesLeft[] = $decodedValue;
  while ($valuesLeft !== array()) {
    $visitedValue = array_pop($valuesLeft);
    if (is_object($visitedValue)) {
      foreach (get_object_vars($visitedValue) as $memberValue) {
        $KeyCount++;
        if (is_object($memberValue) or is_array($memberValue)) $valuesLeft[] = $memberValue; } }
    else if (is_array($visitedValue)) {
      foreach ($visitedValue as $memberValue) if (is_object($memberValue) or is_array($memberValue)) $valuesLeft[] = $memberValue; } }
  // / All three hold the caller's value or a part of it, which the caller purges itself, so each is let go here rather than shredded
  // / as a copy, which would also write a line to the log for every object it holds.
  $visitedValue = $memberValue = $decodedValue = NULL;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $valuesLeft, $visitedValue, $memberValue, $decodedValue);
  return $KeyCount; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A block of the gate. A function to decode a JSON document, & refuse one that names a key twice in one object.
// / Accepts the document's text. Returns the decoded document, with each object as an object, & what is wrong with it, in that order.
// / What is wrong is empty where nothing is, & the document is NULL where something is.
// / A key named twice in one object is refused, because PHP keeps the last & a reader may keep the first, so each would read a
// / different value. So every key in the text is counted, a string skipped whole from its quote to the next quote no backslash
// / escapes, & compared with the keys PHP decoded.
// / The text is the caller's to bound, with gateReadBudget(). What it decodes to is bounded here, because PHP holds a decoded value
// / in several times the bytes its text takes. Before it is decoded it is weighed at its own length, 48 bytes for each comma & colon
// / & 128 for each brace & bracket, & refused where that is more than gateReadBudget(). The checks were the Model pipeline's until
// / HRConvert2 v4.3.9.
function gateReadJson($jsonText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $JsonValue = NULL;
  $JsonProblem = '';
  $decodedValue = NULL;
  $quoteAt = FALSE;
  $closeAt = $slashCount = $afterAt = $rawKeyCount = $textLength = $decodedSize = $readBudget = 0;
  $jsonText = (string)$jsonText;
  $textLength = strlen($jsonText);
  $decodedSize = $textLength + (48 * (substr_count($jsonText, ',') + substr_count($jsonText, ':'))) + (128 * (substr_count($jsonText, '{') + substr_count($jsonText, '[')));
  $readBudget = gateReadBudget();
  if ($decodedSize > $readBudget) $JsonProblem = 'its JSON would take about '.round($decodedSize / 1048576, 1).' MiB once read, & this request has room for '.round($readBudget / 1048576, 1).' MiB';
  else $decodedValue = json_decode($jsonText, FALSE, 512);
  if ($JsonProblem === '' && json_last_error() !== JSON_ERROR_NONE) $JsonProblem = 'its JSON could not be read, because of '.strtolower(json_last_error_msg());
  else if ($JsonProblem === '' && !is_object($decodedValue)) $JsonProblem = 'its JSON is not an object';
  else if ($JsonProblem === '') {
    // / A string is skipped from its quote to the next quote that an even number of backslashes comes before, & is a key where a colon follows it.
    $quoteAt = strpos($jsonText, '"');
    while ($quoteAt !== FALSE) {
      $closeAt = (int)$quoteAt;
      do {
        $closeAt = strpos($jsonText, '"', $closeAt + 1);
        $slashCount = 0;
        if ($closeAt !== FALSE) while ($jsonText[$closeAt - 1 - $slashCount] === '\\') $slashCount++; }
      while ($closeAt !== FALSE && $slashCount % 2 === 1);
      if ($closeAt === FALSE) break;
      $afterAt = $closeAt + 1 + strspn($jsonText, " \t\r\n", $closeAt + 1);
      if ($afterAt < $textLength && $jsonText[$afterAt] === ':') $rawKeyCount++;
      $quoteAt = strpos($jsonText, '"', $closeAt + 1); }
    if ($rawKeyCount !== gateCountJsonKeys($decodedValue)) $JsonProblem = 'its JSON names a key twice in one object, & a reader may read the first where PHP reads the last';
    else $JsonValue = $decodedValue; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $decodedValue, $quoteAt, $closeAt, $slashCount, $afterAt, $rawKeyCount, $textLength, $decodedSize, $readBudget, $jsonText);
  return array($JsonValue, $JsonProblem); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A block of the gate. A function to read an XML document, with no document type, no entity & nothing from the network.
// / Accepts the document's path. Returns the document, what is wrong with it & whether it could be judged at all, in that order.
// / The document is a DOMDocument where nothing is wrong, & NULL otherwise. What is wrong is empty where nothing is.
// / A document that could not be judged is one PHP's XML extension is missing for, or that could not be read, which is no fault of
// / the file's, so a program says it is unable rather than refusing it.
// / A document type is refused, because it is how a document declares entities, & a model needs none. Without one the only entities
// / are XML's own five, so neither PHP nor the reader behind the gate expands anything the document defines.
// / A document larger than gateReadBudget() is refused, because it is read whole. So is one whose tree would be larger, because libxml
// / holds the tree outside PHP's memory limit, at about 250 bytes for each tag & the text after it & about 120 for each attribute. A
// / document libxml cannot read is refused with the number & line of libxml's last error, & so is one it read with a warning. libxml's
// / own words are left out, because they can quote the document, & a reason names nothing from it. Only the last error is fetched,
// / because a document can raise one for every element, & fetching each would hold an object for each.
// / libxml reads in its huge mode, because otherwise it refuses a text longer than 10 MB that arrives in pieces, as a model's list of
// / numbers does where its lines end in a carriage return. Huge mode also lifts libxml's limit of 256 on how deep elements nest, so a
// / program walks the tree without recursion & refuses a depth it does not read. The budget above bounds the tree either way.
// / The function is longer than most, so its third return value is its sanity check.
function gateReadXml($xmlPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $XmlDocument = NULL;
  $XmlProblem = '';
  $XmlIsJudged = FALSE;
  $xmlText = '';
  $fileSize = $readBudget = $treeSize = 0;
  $errorsWereKept = $documentIsRead = $lastError = FALSE;
  $parsedDocument = NULL;
  clearstatcache(TRUE, (string)$xmlPath);
  $fileSize = (int)@filesize((string)$xmlPath);
  $readBudget = gateReadBudget();
  if (!class_exists('DOMDocument')) $XmlProblem = 'PHP\'s XML extension, which reads it, is not installed';
  else if (!is_file((string)$xmlPath) or !is_readable((string)$xmlPath)) $XmlProblem = 'it could not be read';
  else {
    $XmlIsJudged = TRUE;
    if ($fileSize > $readBudget) $XmlProblem = 'it is '.round($fileSize / 1048576, 1).' MiB, & this request has room to read '.round($readBudget / 1048576, 1).' MiB of it';
    else {
      $xmlText = (string)@file_get_contents((string)$xmlPath);
      if (strlen($xmlText) !== $fileSize) {
        $XmlIsJudged = FALSE;
        $XmlProblem = 'it could not be read'; }
      else if (stripos($xmlText, '<!DOCTYPE') !== FALSE or stripos($xmlText, '<!ENTITY') !== FALSE) $XmlProblem = 'it declares a document type, which a model does not need';
      else {
        $treeSize = $fileSize + (256 * substr_count($xmlText, '<')) + (128 * substr_count($xmlText, '='));
        if ($treeSize > $readBudget) $XmlProblem = 'it would take about '.round($treeSize / 1048576, 1).' MiB once read, & this request has room for '.round($readBudget / 1048576, 1).' MiB';
        else {
          $errorsWereKept = libxml_use_internal_errors(TRUE);
          libxml_clear_errors();
          $parsedDocument = new DOMDocument();
          $documentIsRead = $parsedDocument->loadXML($xmlText, LIBXML_NONET | LIBXML_PARSEHUGE);
          $lastError = libxml_get_last_error();
          libxml_clear_errors();
          libxml_use_internal_errors($errorsWereKept);
          if (!$documentIsRead or $lastError !== FALSE) $XmlProblem = 'its XML could not be read'.(is_object($lastError) ? ', & libxml gave error '.(int)$lastError->code.' on line '.(int)$lastError->line : '');
          else if ($parsedDocument->doctype !== NULL) $XmlProblem = 'it declares a document type, which a model does not need';
          else $XmlDocument = $parsedDocument; } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / Purging $parsedDocument drops this variable's hold on the document, & $XmlDocument still holds it where it is returned.
  purgeSensitiveMemory($EnableMemoryProtection, $xmlText, $fileSize, $readBudget, $treeSize, $errorsWereKept, $documentIsRead, $lastError, $parsedDocument, $xmlPath);
  return array($XmlDocument, $XmlProblem, $XmlIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A block of the gate. A function to list the chunks that fill one region of an open file.
// / Accepts the handle, where the region starts, where it ends & the chunks' layout, in that order.
// / Returns whether the region holds whole chunks & nothing else, the chunks, & what is wrong, in that order.
// / Each chunk is an array of its id, where it starts, where its own data starts & where it ends.
// / The layout 3ds is a two byte id & a four byte length, both little endian, where the length counts the six bytes of the header.
// / Every chunk is at least its header, ends inside the region, & the next begins where it ends, so the region is filled exactly.
// / Nothing a chunk holds is read here. A program walks into the chunks it reads by listing each of them in turn.
// / Each chunk listed is held in memory, at less than 512 bytes, so a region of more chunks than a 512th of gateReadBudget() is refused.
// / The function is longer than most, so its first return value is its sanity check.
function gateListChunks($fileHandle, $regionStart, $regionEnd, $chunkLayout) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ChunksAreWhole = FALSE;
  $ChunkList = array();
  $ChunkProblem = '';
  $chunkAt = $headerSize = $chunkSize = $chunkId = $chunksAllowed = 0;
  $headerBytes = FALSE;
  $headerValues = array();
  $chunkAt = (int)$regionStart;
  $chunksAllowed = intdiv(gateReadBudget(), 512);
  if ((string)$chunkLayout !== '3ds') $ChunkProblem = 'the gate knows no chunk layout called '.(string)$chunkLayout;
  else {
    $headerSize = 6;
    while ($ChunkProblem === '' && $chunkAt < (int)$regionEnd) {
      if (count($ChunkList) >= $chunksAllowed) $ChunkProblem = 'it holds more than '.$chunksAllowed.' chunks in one place, & this request has room to list no more';
      else if ((int)$regionEnd - $chunkAt < $headerSize) $ChunkProblem = 'it holds '.((int)$regionEnd - $chunkAt).' bytes at '.$chunkAt.' that make no chunk';
      else {
        $headerBytes = gateReadBytes($fileHandle, $chunkAt, $headerSize);
        if ($headerBytes === FALSE) $ChunkProblem = 'it ends part way through the chunk at '.$chunkAt;
        else {
          $headerValues = unpack('vChunkId/VChunkSize', $headerBytes);
          $chunkId = (int)$headerValues['ChunkId'];
          $chunkSize = (int)$headerValues['ChunkSize'];
          if ($chunkSize < $headerSize) $ChunkProblem = 'its chunk '.sprintf('0x%04X', $chunkId).' at '.$chunkAt.' says it is '.$chunkSize.' bytes long, shorter than its own header';
          else if ($chunkSize > (int)$regionEnd - $chunkAt) $ChunkProblem = 'its chunk '.sprintf('0x%04X', $chunkId).' at '.$chunkAt.' says it is '.$chunkSize.' bytes long & runs past the chunk that holds it';
          else {
            $ChunkList[] = array($chunkId, $chunkAt, $chunkAt + $headerSize, $chunkAt + $chunkSize);
            $chunkAt = $chunkAt + $chunkSize; } } } }
    if ($ChunkProblem === '') $ChunksAreWhole = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ChunkList is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $chunkAt, $headerSize, $chunkSize, $chunkId, $chunksAllowed, $headerBytes, $headerValues, $fileHandle, $regionStart, $regionEnd, $chunkLayout);
  return array($ChunksAreWhole, $ChunkList, $ChunkProblem); }
// / -----------------------------------------------------------------------------------
?>
