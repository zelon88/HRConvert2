<?php
// HRProprietary Engine, from v5.1.6. The suite of the gate programs the pipeline library carries, each run by the Gate Core as it runs
// one for a pipeline that names it.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_gate_programs-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// The Gate Core & each program are loaded from the tree exactly as the tree has them. A file this suite writes beneath its scratch
// folder is handed to gateUpload() for the Model pipeline, as the Pipeline Core hands one over, & the suite reads the file the pipeline
// would read. Part 2 is the OBJ program's mtllib lines: which library is kept, which is left out of the copy, & how many the gate says
// it left out. Part 3 is the Model pipeline's $PipelineGates, each program it names, & each opened directly, which must refuse & name
// the application as an error does. From v5.1.7 the Model pipeline reads no 3ds or dae, so the inputs ModelBlender & Preview name are
// held to their programs too, & every program in the folder is opened directly. A tree whose library carries no OBJ program stops.
// test_gate-cli.php tests the Gate Core itself, over programs it writes.
//
// It writes only beneath its scratch folder, & removes nothing there but the folders the Gate Core makes & takes away itself.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
if (!is_file($tree.'/Resources/Engine/Cores/gateCore.php')) testStop($tree.' holds no Resources/Engine/Cores/gateCore.php, so there is no Gate Core to run a program.');
if (!is_file($tree.'/Resources/Pipelines/Gates/obj.php')) testStop($tree.' holds no Resources/Pipelines/Gates/obj.php, so there is no OBJ gate program to test.');

// What the kernel & the Engine would have set before any function here ran, as test_gate-cli.php sets it.
$EnableMemoryProtection = TRUE;
$Verbose = TRUE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$CoreLoaded = TRUE;
$InstLoc = $tree;
$TestLog = array();

// Empties the log the test library keeps & hands back what it held.
function takeLog() { global $TestLog; $held = $TestLog; $TestLog = array(); return $held; }
// Hands back the text of each warning the log held, in order.
function warningsIn($held) { $found = array(); foreach ($held as $entry) if (strpos($entry, 'WARNING!!! ') === 0) $found[] = substr($entry, 11); return $found; }
// Sets PHP's memory limit, & stops the suite where it could not be set.
function setMemoryLimit($limitText) { if (ini_set('memory_limit', $limitText) === FALSE) testStop('memory_limit could not be set to '.$limitText.'.'); }
// Gives the warning the gate writes where the OBJ program left lines out of the copy of model.obj.
function leftOutWarning($lineCount) {
  return 'model.obj names '.$lineCount.' material librar'.($lineCount === 1 ? 'y' : 'ies').' it may not read, & the copy leaves '.($lineCount === 1 ? 'that line' : 'those lines').' out. The Model pipeline read the copy the gate program obj.php made.'; }
// Writes an OBJ named model.obj alone in a folder of its own, & hands it to gateUpload() as the Pipeline Core hands the Model pipeline
// its input. Gives back the outcome, whether the pipeline would read the staged file itself, what the file it would read holds, the
// warnings, & whether the staged file still holds what was written. The folder the Gate Core made for a copy is taken away once read.
function gateAnObj($caseName, $objText) {
  global $ModelRecord;
  $stagedPath = writeScratchFile(makeFolder(scratchPath('obj/'.$caseName), 0755).'/model.obj', $objText, 0644);
  takeLog();
  list ($gateOutcome, $gatedPath, $gateFolder) = gateUpload($ModelRecord, $stagedPath, 'obj');
  $readText = (string)@file_get_contents($gatedPath);
  $held = warningsIn(takeLog());
  if ($gateFolder !== '' && !removeGateFolder($gateFolder)) testStop('The Gate Core could not take away the folder it made for '.$caseName.'.');
  return array($gateOutcome, $gatedPath === $stagedPath, $readText, $held, (string)@file_get_contents($stagedPath) === $objText); }
// Says what a case did, for a check that failed.
function caseDetail($gateAnswer) { return json_encode(array($gateAnswer[0], $gateAnswer[1], $gateAnswer[2], $gateAnswer[3]), JSON_INVALID_UTF8_SUBSTITUTE); }
// Reads a pipeline's configuration, which assigns variables & does nothing else, in a function of its own, & gives back its $PipelineGates.
function readPipelineGatesOf($configPath) { global $CoreLoaded; $PipelineGates = NULL; if (is_file($configPath)) require $configPath; return $PipelineGates; }
// Runs a second PHP & hands back its exit status & everything it printed. The command is a list, so no shell reads it.
function runSecondPhp($arguments) { return runCommand(array_merge(array(PHP_BINARY), $arguments)); }
// Opens a gate program directly in a second PHP, after the code given, & gives back what it printed. LOADED is printed only where it ran on.
function openDirectly($programPath, $codeBefore) { list ($exitStatus, $printed) = runSecondPhp(array('-r', $codeBefore.' require $argv[1]; echo "LOADED";', $programPath)); return trim((string)$printed); }

setMemoryLimit('512M');
liftFunctions($tree.'/Resources/Kernel/kernel.php', array('purgeSensitiveMemory', 'redeclare', 'getChildFunction', 'sanitize', 'sanitizeString'), array());
liftFunctions($tree.'/Resources/Engine/engine.php', array('cleanFiles', 'cleanFolderTree', 'is_dir_empty'), array('unlink', 'rmdir'));
liftFunctions($tree.'/Resources/Engine/Cores/pipelineCore.php', array('filterAllowlist'), array());
require $tree.'/Resources/Engine/Cores/gateCore.php';


// Part 1. The OBJ program, read as the Gate Core reads it, & loaded at the version it reports.
list ($objVersion, $objEntryPoint, $objFormats, $objRewrites) = readGateDeclarations((string)file_get_contents($tree.'/Resources/Pipelines/Gates/obj.php'));
check('1.1 the OBJ program reports a version, with any lineage mark it may carry', preg_match('/^v\d+\.\d+\.\d+(r|ur)?$/D', (string)$objVersion) === 1, (string)$objVersion);
check('1.2 the OBJ program judges obj alone, with gateObjModel(), & may rewrite', $objFormats === array('obj') && $objEntryPoint === 'gateObjModel' && $objRewrites === TRUE, json_encode(array($objFormats, $objEntryPoint, $objRewrites)));
$EngineAcceptedGates = array('obj.php' => (string)$objVersion);
list ($programIsReady, $programRecord) = loadGateProgram('obj.php');
check('1.3 the Gate Core loads the OBJ program at the version it reports', $programIsReady === TRUE && field($programRecord, 'EntryPoint') === 'gateObjModel', implode(' | ', warningsIn(takeLog())));
if ($programIsReady !== TRUE) testStop('The OBJ program did not load, so no file can be handed to it.');
takeLog();


// Part 2. The OBJ program's mtllib lines, each OBJ handed to it as the Pipeline Core hands the Model pipeline its input.
// Every OBJ is model.obj, alone in its folder, & ends with one triangle. A line left out of the copy keeps the end of its line, so the
// lines either side of it stay apart, & a carriage return, a NUL & a form feed are each a newline in the copy.
$ModelRecord = array('Folder' => 'Model', 'Gates' => array('obj' => 'obj.php'));
$objBody = "v 0 0 0\nv 1 0 0\nv 0 1 0\nf 1 2 3\n";
// Each case is its OBJ, & the copy the pipeline reads & the count of lines the gate left out, where it leaves any out.
$leftOutCases = array(
  '2.1 a library named as the OBJ itself is left out' => array('own', "mtllib model.obj\n".$objBody, "\n".$objBody, 1),
  '2.2 a library named as the OBJ itself in another case is left out' => array('own-case', "mtllib MODEL.OBJ\n".$objBody, "\n".$objBody, 1),
  '2.3 a library named as the OBJ itself in quotes is left out' => array('own-quoted', "mtllib \"model.obj\"\n".$objBody, "\n".$objBody, 1),
  '2.4 a library named as the OBJ itself, percent encoded, is left out' => array('own-encoded', "mtllib model%2Eobj\n".$objBody, "\n".$objBody, 1),
  '2.5 a library named as the OBJ itself on a line a carriage return ends is left out' => array('own-crlf', "mtllib model.obj\r\n".$objBody, "\n\n".$objBody, 1),
  '2.6 a library named as the OBJ itself after one that is kept is left out, & the other kept' => array('own-second', "mtllib materials.mtl\nmtllib model.obj\n".$objBody, "mtllib materials.mtl\n\n".$objBody, 1),
  '2.7 a vertical tab before mtllib & for the space after it is a mtllib line, & left out where it names the OBJ itself' => array('vt-own', "\x0bmtllib\x0bmodel.obj\n".$objBody, "\n".$objBody, 1),
  '2.8 a vertical tab before mtllib is a mtllib line, & left out where it names the OBJ itself' => array('vt-before-own', "\x0bmtllib model.obj\n".$objBody, "\n".$objBody, 1),
  '2.9 a vertical tab for the space after mtllib is a mtllib line, & left out where it names the folder above' => array('vt-above', "mtllib\x0b../materials.mtl\n".$objBody, "\n".$objBody, 1),
  '2.10 a unit separator for the space after mtllib is a mtllib line, & left out where it names the OBJ itself' => array('us-own', "mtllib\x1fmodel.obj\n".$objBody, "\n".$objBody, 1),
  '2.11 a library in the folder above is left out' => array('above', "mtllib ../materials.mtl\n".$objBody, "\n".$objBody, 1),
  '2.12 a library named .. is left out' => array('dot-dot', "mtllib ..\n".$objBody, "\n".$objBody, 1),
  '2.13 a library in a folder beside the OBJ is left out' => array('folder', "mtllib textures/materials.mtl\n".$objBody, "\n".$objBody, 1),
  '2.14 a library named from the filesystem root is left out' => array('root', "mtllib /etc/materials.mtl\n".$objBody, "\n".$objBody, 1),
  '2.15 a library named by a drive is left out' => array('drive', "mtllib c:materials.mtl\n".$objBody, "\n".$objBody, 1),
  '2.16 a library named by a backslash path is left out' => array('backslash', "mtllib ..\\materials.mtl\n".$objBody, "\n".$objBody, 1),
  '2.17 a library named by a scheme is left out' => array('scheme', "mtllib http://example.invalid/materials.mtl\n".$objBody, "\n".$objBody, 1),
  '2.18 a library in the folder above, percent encoded, is left out' => array('above-encoded', "mtllib %2e%2e%2fmaterials.mtl\n".$objBody, "\n".$objBody, 1),
  '2.19 three of five libraries are left out, & two kept' => array('many', "mtllib materials.mtl\nmtllib ../a.mtl\nmtllib model.obj\nmtllib b/c.mtl\nmtllib other.mtl\n".$objBody, "mtllib materials.mtl\n\n\n\nmtllib other.mtl\n".$objBody, 3),
  '2.20 two of three libraries a vertical tab separates from mtllib are left out, & one kept' => array('many-vt', "\x0bmtllib\x0bmodel.obj\nmtllib\x0bmaterials.mtl\nmtllib\x0b/etc/materials.mtl\n".$objBody, "\nmtllib\x0bmaterials.mtl\n\n".$objBody, 2));
foreach ($leftOutCases as $caseLabel => $leftOutCase) {
  list ($caseName, $objText, $copyText, $lineCount) = $leftOutCase;
  $gateAnswer = gateAnObj($caseName, $objText);
  check($caseLabel.', & the gate says it left '.$lineCount.' out', $gateAnswer[0] === 'rewrite' && $gateAnswer[1] === FALSE && $gateAnswer[2] === $copyText && $gateAnswer[3] === array(leftOutWarning($lineCount)) && $gateAnswer[4] === TRUE, caseDetail($gateAnswer)); }
// Each case is its OBJ, which the gate passes as it is.
$keptCases = array(
  '2.21 a plain name other than the OBJ\'s own is kept' => array('plain', "mtllib materials.mtl\n".$objBody),
  '2.22 a plain name a vertical tab separates from mtllib is kept' => array('vt-plain', "\x0bmtllib\x0bmaterials.mtl\n".$objBody),
  '2.23 a plain name that holds the OBJ\'s own name & more is kept' => array('own-longer', "mtllib model.obj.mtl\n".$objBody),
  '2.24 an OBJ that names no library is passed' => array('none', $objBody));
foreach ($keptCases as $caseLabel => $keptCase) {
  list ($caseName, $objText) = $keptCase;
  $gateAnswer = gateAnObj($caseName, $objText);
  check($caseLabel.', & the pipeline reads the OBJ as it was', $gateAnswer[0] === 'pass' && $gateAnswer[1] === TRUE && $gateAnswer[2] === $objText && $gateAnswer[3] === array() && $gateAnswer[4] === TRUE, caseDetail($gateAnswer)); }


// Part 3. The Model pipeline names a program for each input it judges, & each loads at the version it reports & judges that input.
// From v5.1.7 it reads no 3ds or dae, so ModelBlender's & Preview's inputs are held to their programs too, where the tree has them.
$modelGates = readPipelineGatesOf($tree.'/Resources/Pipelines/Model/pipelineConfig.php');
check('3.1 the Model pipeline names a program for each of the six inputs it reads that the library\'s programs judge, & none for 3ds or dae', $modelGates === array('obj' => 'obj.php', 'gltf' => 'gltf.php', 'glb' => 'gltf.php', 'stl' => 'stl.php', 'ply' => 'ply.php', 'off' => 'off.php'), json_encode($modelGates));
$judgedInputs = is_array($modelGates) ? $modelGates : array();
foreach (array('ModelBlender', 'Preview') as $otherPipeline) {
  $otherGates = readPipelineGatesOf($tree.'/Resources/Pipelines/'.$otherPipeline.'/pipelineConfig.php');
  foreach ((is_array($otherGates) ? $otherGates : array()) as $inputExtension => $programName) if (!isset($judgedInputs[$inputExtension])) $judgedInputs[$inputExtension] = $programName; }
foreach ($judgedInputs as $inputExtension => $programName) {
  list ($programVersion) = readGateDeclarations((string)@file_get_contents($tree.'/Resources/Pipelines/Gates/'.basename((string)$programName)));
  $EngineAcceptedGates[(string)$programName] = (string)$programVersion;
  list ($programIsReady, $programRecord) = loadGateProgram((string)$programName);
  check('3.2 '.$programName.' loads at the version it reports, '.$programVersion.', & judges '.$inputExtension, $programIsReady === TRUE && is_array(field($programRecord, 'Formats')) && in_array((string)$inputExtension, field($programRecord, 'Formats'), TRUE), implode(' | ', warningsIn(takeLog()))); }
// Each program opened directly stops before it does anything, & names the application as an error does, which is Application where
// nothing has named it.
foreach (array_map('basename', glob($tree.'/Resources/Pipelines/Gates/*.php')) as $programName) {
  $printed = openDirectly($tree.'/Resources/Pipelines/Gates/'.basename((string)$programName), '');
  check('3.3 '.$programName.' opened directly stops, & says Application-34000, because nothing has named the application', $printed === 'ERROR!!! Application-34000, A pipeline component cannot be loaded directly!', $printed); }
$printed = openDirectly($tree.'/Resources/Pipelines/Gates/obj.php', '$DefaultApplicationName = " Declared ";');
check('3.4 the OBJ program opened directly names the application its entry point declares', $printed === 'ERROR!!! Declared-34000, A pipeline component cannot be loaded directly!', $printed);
$printed = openDirectly($tree.'/Resources/Pipelines/Gates/obj.php', '$DefaultApplicationName = "Declared"; $ApplicationName = "Configured";');
check('3.5 the OBJ program opened directly names the application config.php names before the one its entry point declares', $printed === 'ERROR!!! Configured-34000, A pipeline component cannot be loaded directly!', $printed);

finish('test_gate_programs');
?>
