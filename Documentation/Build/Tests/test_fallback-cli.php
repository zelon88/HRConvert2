<?php
// HRProprietary Engine, from v5.1.8ur. The suite of the Pipeline Core's fallback: what the dispatcher does when the first pipeline that
// converts a pair fails & another converts it too, from HRConvert2 v4.4.9, for Purple_Team WO-0015.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_fallback-cli.php [TREE] [EARLIER TREE]
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root. An earlier tree
// named after that, such as the release before, is the one whose first choices Part 8 compares, & 8.1 & 8.2 are skipped without one.
//
// The Pipeline Core's dispatcher & everything it asks of itself are lifted out of the tree exactly as the tree has it, & so are
// limitCommand() & resolveConversionRuntime(), into a namespace where stand-ins answer for the gate, the Dependency Core & the host.
// The pipelines are made up for the check, & name no application. The first fails in each way a pipeline fails: it exits & leaves
// nothing, leaves an empty file, crashes part way, runs out of time, is stopped by a memory ceiling, has no tool installed, or has a
// lapsed approval where current ones are required. Its time & memory limits stop real commands, which the tree's own limitCommand()
// builds & its own runPipelineCommand() runs. A second pipeline converts each time, & nothing of the first may be left beside it.
// From HRConvert2 v4.5.1 each writes in a folder of its own, so nothing it wrote is ever beside the result, & Part 6 holds the dispatcher to that & to
// what it does where a folder cannot be made or a result cannot be placed. A tree from before is held to removing what a failed attempt left.
//
// It writes only beneath its scratch folder, & removes nothing there but what the code under test removes.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
$earlierTree = isset($argv[2]) ? testTree($argv[2]) : '';
requireContainment();
$pipelineCoreFile = $tree.'/Resources/Engine/Cores/pipelineCore.php';
$engineFile = $tree.'/Resources/Engine/engine.php';
if (!is_file($pipelineCoreFile) or strpos((string)file_get_contents($pipelineCoreFile), 'function openConversionWindow(') === FALSE) testStop($tree.' holds no Pipeline Core with a fallback window, so there is nothing here to test.');

// What the kernel & the Engine would have set before any function here ran. Memory protection is on, & every activity is logged, as an
// application ships.
$EnableMemoryProtection = TRUE;
$Verbose = TRUE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$CoreLoaded = TRUE;
$InstLoc = $tree;
$EnablePerConversionLimits = FALSE;
$RequireCurrentDependencyApprovals = FALSE;
$MaximumPerConversionRuntime = array('Generic' => 4);
$DefaultPerConversionRuntime = 600;
$MaximumFallbackRuntime = 2;
$EngineSandboxProfiles = array();
$Pipelines = array();
$ConversionWindow = $ConversionFallback = $DetachedWorkers = array();
$DependsManifest = array(array('Name' => 'Present Tool'), array('Name' => 'Absent Tool'));
$TestLog = array();

// What this suite answers for wherever it is asked. Each is here only so a stand-in can be made for it, & stops the suite where it is
// reached, because nothing here may ask the host what the real one would.
function notHere($functionName) { testStop($functionName.'() was reached, & this suite answers for it everywhere.'); }
function judgeInputAtGate(...$arguments) { notHere('judgeInputAtGate'); }
function removeGateFolder(...$arguments) { notHere('removeGateFolder'); }
function loadDependencyKnowledge(...$arguments) { notHere('loadDependencyKnowledge'); }
function dependencyIsInstalled(...$arguments) { notHere('dependencyIsInstalled'); }
function readApprovalRecord(...$arguments) { notHere('readApprovalRecord'); }
function loadSharedModule(...$arguments) { notHere('loadSharedModule'); }
function applicationSetting(...$arguments) { notHere('applicationSetting'); }
function capabilityVerdict(...$arguments) { notHere('capabilityVerdict'); }
function locateDependency(...$arguments) { notHere('locateDependency'); }
function verifySystemdRun(...$arguments) { notHere('verifySystemdRun'); }
function resolveConversionLimit(...$arguments) { notHere('resolveConversionLimit'); }
function sandboxProfileAsks(...$arguments) { notHere('sandboxProfileAsks'); }
function namesInSentence($nameList) { return implode(' & ', (array)$nameList); }
// What the Engine would tell the listener a job runs now, from v5.1.8. Here it is a list a check can read.
$NamesGiven = $JobOutcomes = array();
function nameRunningJob($pipelineName) { global $NamesGiven; $NamesGiven[] = $pipelineName; return TRUE; }

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'sanitizeString', 'sanitize', 'getExtension'), array());
// The day an approval is judged on is the Dependency Core's own, from v5.1.8, where the tree has it.
$dependencyCoreFile = $tree.'/Resources/Engine/Cores/dependencyCore.php';
liftFunctions($dependencyCoreFile, functionsHeld($dependencyCoreFile, array('approvalsToday')), array());
standInFor('fb', array('judgeInputAtGate', 'removeGateFolder', 'loadDependencyKnowledge', 'dependencyIsInstalled', 'readApprovalRecord', 'loadSharedModule',
  'applicationSetting', 'capabilityVerdict', 'locateDependency', 'verifySystemdRun', 'resolveConversionLimit', 'sandboxProfileAsks'));
liftFunctionsInto('fb', $pipelineCoreFile, array('runConversion', 'resolvePipelineCandidates', 'pipelineClaimsConversion', 'readDeclaredPair', 'readPipelinePairPriorities',
  'readPipelineMayLack', 'openConversionWindow', 'beginWindowTurn', 'windowRuntime', 'gltfBufferNames', 'pipelineOutputIsUsable', 'loadPipelineCore', 'approvalsLetPipelineRun', 'pipelineApprovalsAreCurrent', 'pipelineApprovalRecordPath', 'pipelineMayBeOffered',
  'pipelineToolsAreInstalled', 'manifestEntryNamed', 'runPipelineCommand', 'discardInterruptedOutput', 'pipelineCommandWasInterrupted', 'pipelineCommandWasStopped'),
  array('unlink', 'rmdir', 'exec'));
liftFunctionsInto('fb', $engineFile, array('limitCommand', 'resolveConversionRuntime', 'conversionTypeForProfile'), array());
// What removes a failed attempt was the Pipeline Core's own from v5.1.8, & from HRConvert2 v4.5.1 an attempt has a folder instead, which goes with it.
liftFunctionsInto('fb', $pipelineCoreFile, functionsHeld($pipelineCoreFile, array('listFolderNames', 'removeAttemptPath', 'removeFailedAttempt', 'placeConvertedFile', 'outputCompanionNames')), array('unlink', 'rmdir'));
$ConvertLoc = makeFolder(scratchPath('data'), 0755);
$SesHash = 'day';
$PermissionLevels = 0755;
$ConvertDir = '';
$foldersAreGiven = liftToolFolders($tree);
if ($foldersAreGiven) {
  liftFunctions($tree.'/Resources/Kernel/kernel.php', functionsHeld($tree.'/Resources/Kernel/kernel.php', array('copyFileWithoutFollowing')), array('unlink', 'rename'));
  liftFunctionsInto('fb', $engineFile, array('placeSessionFile', 'extensionIsDangerous', 'dangerousFileNames'), array('unlink', 'rename')); }
// The formats an application handles are config.php's to say, & here every one is.
function extensionIsHandled($extension) { return TRUE; }
// resolveConversionRuntime() asks function_exists() whether the Pipeline Core is there, & that names the function outside any namespace, so
// windowRuntime() is lifted there as well. Both copies are the tree's own, & both read the one window.
liftFunctions($pipelineCoreFile, array('windowRuntime'), array());
// The count of how a job's work ended is the tree's own, from v5.1.8, & so is how an operation is run.
liftFunctions($pipelineCoreFile, functionsHeld($pipelineCoreFile, array('countJobOutcome')), array());
liftFunctionsInto('fb', $pipelineCoreFile, array('runOperationPipeline'), array());

// Empties the log the test library keeps & hands back what it held.
function takeLog() { global $TestLog; $held = $TestLog; $TestLog = array(); return $held; }
// Hands back the text of each warning the log held, in order.
function warningsIn($held) { $found = array(); foreach ($held as $entry) if (strpos($entry, 'WARNING!!! ') === 0) $found[] = substr($entry, 11); return $found; }
// Says whether a line of the log held holds the text, anywhere.
function heldHas($held, $text) { foreach ($held as $entry) if (strpos((string)$entry, $text) !== FALSE) return TRUE; return FALSE; }
// Says how many errors of a number the log held.
function errorsNumbered($held, $errorNumber) { return count(preg_grep('/^ERROR!!! '.(int)$errorNumber.', /', $held)); }
// Lists a folder's names, sorted, so two listings compare alike.
function namesIn($folderPath) { $names = array_values(array_diff((array)scandir($folderPath), array('.', '..'))); sort($names); return $names; }
// Writes a file beneath the scratch folder whole, making the folder it goes in.
function scratchFile($relativePath, $fileContents) {
  $filePath = scratchPath($relativePath);
  makeFolder(dirname($filePath), 0755);
  return writeScratchFile($filePath, $fileContents, 0644); }
// A record of a made up conversion pipeline, as validatePipelineDeclarations() & the readers after it would build one.
function madeUpRecord($folderName, $priority, $inputs, $outputs, $exclusions, $required) {
  return array('Folder' => $folderName, 'Family' => 'Shape', 'Kind' => 'conversion', 'Priority' => $priority, 'EntryPoint' => 'fb\\entry'.$folderName,
    'Input' => $inputs, 'Output' => $outputs, 'Exclude' => $exclusions, 'Usage' => array(), 'SharedModules' => array(), 'HasConverter' => FALSE,
    'ConverterPath' => '', 'Required' => $required, 'Gates' => array(), 'PairPriority' => array(), 'MayLack' => array()); }

// The made up pipelines' attempts. Each does what the plan names for its folder, & records that it was handed the file.
// A pipeline that crashes, hangs or runs out of memory runs a real command, which limitCommand() limits & runPipelineCommand() runs.
// One that runs out of time hands its exit status to discardInterruptedOutput(), as a pipeline that does not retry must. None tidies up
// anything else, so whatever is left beside the output is the dispatcher's to remove.
// The folder each was handed is kept, with what was in it then.
$FallbackPlan = $FallbackHanded = $FallbackFolders = array();
function madeUpAttempt($folderName, $inputPath, $outputPath, $extension) {
  global $FallbackPlan, $FallbackHanded, $FallbackFolders;
  $plan = isset($FallbackPlan[$folderName]) ? $FallbackPlan[$folderName] : 'nothing';
  $FallbackHanded[] = $folderName;
  $FallbackFolders[$folderName] = array(dirname($outputPath), array_values(array_diff((array)scandir(dirname($outputPath)), array('.', '..'))));
  $commandSaid = '';
  $commandStatus = 0;
  $outputFolder = dirname($outputPath);
  $outputStem = pathinfo($outputPath, PATHINFO_FILENAME);
  $failed = array(FALSE, TRUE, $outputPath, $extension, basename($outputPath), 0);
  if ($plan === 'converts') {
    writeScratchFile($outputPath, 'made by '.$folderName, 0644);
    return array(TRUE, FALSE, $outputPath, $extension, basename($outputPath), 0); }
  if ($plan === 'nothing') {
    warningEntry('The '.$folderName.' pipeline could not read the file.');
    return $failed; }
  if ($plan === 'empty') {
    writeScratchFile($outputPath, '', 0644);
    return array(TRUE, FALSE, $outputPath, $extension, basename($outputPath), 0); }
  if ($plan === 'notool') {
    errorEntry('The tool the '.$folderName.' pipeline runs is not installed!', 99, FALSE);
    return $failed; }
  if ($plan === 'folder') {
    makeFolder($outputPath, 0755);
    writeScratchFile($outputPath.'/inside', 'kept', 0644);
    return $failed; }
  if ($plan === 'pair') {
    // It writes a gltf & the buffer it names, as a converter that finishes does.
    writeScratchFile($outputFolder.'/'.$outputStem.'.bin', 'the buffer', 0644);
    writeScratchFile($outputPath, '{"asset":{"version":"2.0"},"buffers":[{"uri":"'.$outputStem.'.bin","byteLength":10}]}', 0644);
    return array(TRUE, FALSE, $outputPath, $extension, basename($outputPath), 0); }
  if ($plan === 'still') return array(TRUE, FALSE, $outputPath, $extension, basename($outputPath), 4194304);
  if ($plan === 'outside') return array(TRUE, FALSE, writeScratchFile(dirname($inputPath).'/elsewhere.'.$extension, 'made elsewhere', 0644), $extension, 'elsewhere.'.$extension, 0);
  if ($plan === 'crash') {
    // It writes a gltf that names its buffer beside it, a file of the user's & one outside its folder, writes the buffer, & then a
    // signal of its own making ends it, as a crash does.
    $gltfText = '{"asset":{"version":"2.0"},"buffers":[{"uri":"'.$outputStem.'.bin","byteLength":11},{"uri":"kept.bin","byteLength":4},{"uri":"../outside.bin","byteLength":4}]}';
    list ($commandSaid, $commandStatus) = \fb\runPipelineCommand(\fb\limitCommand('sh -c '.escapeshellarg('printf %s "$2" > "$1"; printf bufferbytes > "$3"; kill -SEGV $$').' sh '.escapeshellarg($outputPath).' '.escapeshellarg($gltfText).' '.escapeshellarg($outputFolder.'/'.$outputStem.'.bin'), 'standin'));
    return ($commandStatus === 0 ? array(TRUE, FALSE, $outputPath, $extension, basename($outputPath), 0) : $failed); }
  if ($plan === 'hang') {
    // It writes part of its file, & then never finishes, so only the time limit ends it.
    list ($commandSaid, $commandStatus) = \fb\runPipelineCommand(\fb\limitCommand('sh -c '.escapeshellarg('printf part > "$1"; exec sleep 41.5').' sh '.escapeshellarg($outputPath), 'standin'));
    \fb\discardInterruptedOutput($outputPath, $commandStatus);
    return ($commandStatus === 0 ? array(TRUE, FALSE, $outputPath, $extension, basename($outputPath), 0) : $failed); }
  if ($plan === 'memory') {
    // It writes part of its file, & then asks for more memory than its ceiling allows.
    list ($commandSaid, $commandStatus) = \fb\runPipelineCommand(\fb\limitCommand('sh -c '.escapeshellarg('printf part > "$1"; exec "$2" -n -d memory_limit=-1 -r "$3"').' sh '.escapeshellarg($outputPath).' '.escapeshellarg(PHP_BINARY).' '.escapeshellarg('$held = str_repeat("x", 536870912); echo strlen($held);'), 'memory'));
    return ($commandStatus === 0 ? array(TRUE, FALSE, $outputPath, $extension, basename($outputPath), 0) : $failed); }
  return array(FALSE, FALSE, $outputPath, $extension, basename($outputPath), 0); }
// The entry points the records name, each a pipeline of its own, as the dispatcher calls one.
foreach (array('First', 'Second', 'Third', 'Fourth', 'Claimer') as $madeUpName) eval('namespace fb; function entry'.$madeUpName.'($inputPath, $outputPath, $extension, $height, $width, $rotate, $bitrate) { return \madeUpAttempt(\''.$madeUpName.'\', $inputPath, $outputPath, $extension); }');

// The answers the stand-ins give, unless a check sets others. The gate opens every file, every tool is installed but Absent Tool,
// every record is current, config.php's lists decide, & a command runs with a time limit, & with a memory ceiling where its profile is
// memory, through this machine's own timeout & prlimit.
$timeoutBinary = '/usr/bin/timeout';
$prlimitBinary = '/usr/bin/prlimit';
if (!is_file($timeoutBinary) or !is_file($prlimitBinary)) testStop('timeout & prlimit are needed at /usr/bin, & coreutils & util-linux provide them.');
$GateAnswers = $ApprovalAnswers = array();
function standardHooks() {
  global $GateAnswers, $ApprovalAnswers, $timeoutBinary, $prlimitBinary;
  return array(
    'judgeInputAtGate' => function ($arguments) { global $GateAnswers; return array('answer', array(isset($GateAnswers[$arguments[0]]) ? $GateAnswers[$arguments[0]] : 'open', (string)$arguments[1], '')); },
    'removeGateFolder' => function ($arguments) { return array('answer', TRUE); },
    'loadDependencyKnowledge' => function ($arguments) { return array('answer', array(TRUE, TRUE)); },
    'dependencyIsInstalled' => function ($arguments) { return array('answer', (string)($arguments[0]['Name'] ?? '') !== 'Absent Tool'); },
    'readApprovalRecord' => function ($arguments) { global $ApprovalAnswers; $folderName = basename(dirname((string)$arguments[0])); return array('answer', array(TRUE, array('Some Tool' => array('State' => (isset($ApprovalAnswers[$folderName]) ? $ApprovalAnswers[$folderName] : 'current'))))); },
    'applicationSetting' => function ($arguments) { return array('answer', ($arguments[0] === 'FormatDetectionType' ? 'hardcoded-only' : $arguments[1])); },
    'locateDependency' => function ($arguments) use ($timeoutBinary, $prlimitBinary) { return array('answer', ($arguments[0] === 'timeout' ? $timeoutBinary : ($arguments[0] === 'prlimit' ? $prlimitBinary : ''))); },
    'verifySystemdRun' => function ($arguments) { return array('answer', array('none', '', '')); },
    'resolveConversionLimit' => function ($arguments) { return array('answer', array(TRUE, 100, 192)); },
    'sandboxProfileAsks' => function ($arguments) { return array('answer', ($arguments[0] === 'memory' && $arguments[1] === 'AddressSpaceLimit')); }); }
setHooks(standardHooks());

// Runs one conversion of an upload of a made up pair through the dispatcher, from a folder of its own, & hands back the result, how long it
// took & the log it left. The output's folder holds the upload & a file of the user's, kept.bin, which nothing may remove. The tree's own
// resolvePipelineCandidates() orders the made up pipelines, so the candidates named are what a reader of the check expects, & no more.
function dispatchOnce($caseName, $candidateFolders, $outputExtension) {
  global $ConvertDir;
  $caseFolder = makeFolder(scratchPath('cases/'.$caseName), 0755);
  $ConvertDir = $caseFolder.DIRECTORY_SEPARATOR;
  $inputPath = writeScratchFile($caseFolder.'/upload.aaa', 'the upload', 0644);
  writeScratchFile($caseFolder.'/kept.bin', 'kept', 0644);
  takeLog();
  $startedAt = microtime(TRUE);
  $result = \fb\runConversion('Shape', $inputPath, $caseFolder.'/upload.'.$outputExtension, $outputExtension, '', '', '', '');
  return array($result, microtime(TRUE) - $startedAt, takeLog(), $caseFolder); }


// Part 1. What a pipeline declares of a pair's place in the order, & of what its result may lack.
$record = madeUpRecord('Reader', 500, array('aaa', 'bbb', 'tar.gz'), array('bbb', 'ccc', 'gltf'), array('aaa>ccc'), array());
check('1.1 readDeclaredPair() reads a pair it converts, in any case & with spaces around it', \fb\readDeclaredPair(' AAA>BBB ', $record) === array('aaa>bbb', TRUE, TRUE));
check('1.2 a pair it excludes, or whose input or output it does not declare, is a pair it does not convert', \fb\readDeclaredPair('aaa>ccc', $record) === array('aaa>ccc', TRUE, FALSE)
  && \fb\readDeclaredPair('ccc>bbb', $record) === array('ccc>bbb', TRUE, FALSE) && \fb\readDeclaredPair('aaa>ddd', $record) === array('aaa>ddd', TRUE, FALSE));
check('1.3 an extension with a dot in it is a pair, & something not written input>output is no pair & is not repeated', \fb\readDeclaredPair('tar.gz>gltf', $record) === array('tar.gz>gltf', TRUE, TRUE)
  && \fb\readDeclaredPair('aaa>', $record) === array('', FALSE, FALSE) && \fb\readDeclaredPair("aaa>bbb\nccc", $record) === array('', FALSE, FALSE) && \fb\readDeclaredPair(5, $record) === array('', FALSE, FALSE));
takeLog();
check('1.4 a pipeline that declares no places has none, & is not refused', \fb\readPipelinePairPriorities('Reader', NULL, $record) === array(TRUE, array(), array()) && takeLog() === array());
check('1.5 a place for a pair it converts is read, as a number or as digits', \fb\readPipelinePairPriorities('Reader', array('aaa>bbb' => 460, 'BBB>ccc' => ' 470 '), $record) === array(TRUE, array('aaa>bbb' => 460, 'bbb>ccc' => 470), array()));
takeLog();
check('1.6 a place that is not a whole number from 0 to 999999 excludes its pair, & says so', \fb\readPipelinePairPriorities('Reader', array('aaa>bbb' => -1, 'bbb>ccc' => 1000000, 'bbb>gltf' => 4.5, 'aaa>gltf' => 'soon'), $record) === array(TRUE, array(), array('aaa>bbb', 'bbb>ccc', 'bbb>gltf', 'aaa>gltf'))
  && warningsIn(takeLog()) === array('The Reader pipeline gives aaa>bbb a place in the order that is not a whole number from 0 to 999999, so it does not convert aaa>bbb.',
  'The Reader pipeline gives bbb>ccc a place in the order that is not a whole number from 0 to 999999, so it does not convert bbb>ccc.',
  'The Reader pipeline gives bbb>gltf a place in the order that is not a whole number from 0 to 999999, so it does not convert bbb>gltf.',
  'The Reader pipeline gives aaa>gltf a place in the order that is not a whole number from 0 to 999999, so it does not convert aaa>gltf.'));
check('1.7 a place for a pair it does not convert, or for no pair at all, is left out, & says so', \fb\readPipelinePairPriorities('Reader', array('aaa>ccc' => 460, 'x' => 460), $record) === array(TRUE, array(), array())
  && warningsIn(takeLog()) === array('The Reader pipeline gives a place in the order to aaa>ccc, which it does not convert. The entry was left out.',
  'The Reader pipeline gives a place in the order to something that is not a pair of formats, written input>output. The entry was left out.'));
check('1.8 a declaration of places that is not a list refuses the pipeline, because it cannot say which pairs it meant', \fb\readPipelinePairPriorities('Reader', 'aaa>bbb', $record) === array(FALSE, array(), array())
  && warningsIn(takeLog()) === array('The Reader pipeline declares $PipelinePairPriority as something other than an array, so it cannot say which pairs it places, & was refused.'));
check('1.9 what a result may lack is one lowercase word for a pair it converts, & anything else is left out', \fb\readPipelineMayLack('Reader', array('aaa>bbb' => 'Animation', 'bbb>ccc' => 'two words', 'aaa>ccc' => 'colour', 'bbb>gltf' => 7), $record) === array('aaa>bbb' => 'animation')
  && count(warningsIn(takeLog())) === 3 && \fb\readPipelineMayLack('Reader', 'animation', $record) === array() && count(warningsIn(takeLog())) === 1);


// Part 2. The order, by each pipeline's priority & each pair's own place.
$Pipelines = array(
  'First' => madeUpRecord('First', 450, array('aaa'), array('bbb', 'ccc'), array(), array()),
  'Second' => madeUpRecord('Second', 440, array('aaa'), array('bbb', 'ccc'), array(), array()),
  'Claimer' => madeUpRecord('Claimer', 400, array('zzz'), array('zzz'), array(), array()));
$Pipelines['Second']['PairPriority'] = array('aaa>bbb' => 460);
check('2.1 a pair a pipeline gives a place of its own takes that place, so it goes after one that would go after it otherwise', \fb\resolvePipelineCandidates('Shape', 'aaa', 'bbb') === array(TRUE, array('Claimer', 'First', 'Second')));
check('2.2 every other pair keeps the pipeline\'s priority', \fb\resolvePipelineCandidates('Shape', 'aaa', 'ccc') === array(TRUE, array('Claimer', 'Second', 'First')));
check('2.3 where config.php\'s lists decide, a pipeline claims a pair it does not declare & does not exclude, as before', \fb\resolvePipelineCandidates('Shape', 'zzz', 'bbb')[1] === array('Claimer', 'Second', 'First'));


// Part 3. Each way the first pipeline can fail. The second converts the file, whole, & nothing of the first is left beside it.
// Claimer claims every pair & converts none of them, as a pipeline does where config.php's lists decide, so it is tried, refuses, & is
// not counted. Where the first was ready & failed, the user is told the second answered, & what its result may lack.
$Pipelines = array(
  'Claimer' => madeUpRecord('Claimer', 400, array('zzz'), array('zzz'), array(), array()),
  'First' => madeUpRecord('First', 450, array('aaa'), array('bbb', 'gltf'), array(), array(array('Present Tool'))),
  'Second' => madeUpRecord('Second', 440, array('aaa'), array('bbb', 'gltf'), array(), array(array('Present Tool'))));
$Pipelines['Second']['PairPriority'] = array('aaa>bbb' => 460, 'aaa>gltf' => 460);
$Pipelines['Second']['MayLack'] = array('aaa>bbb' => 'animation');
$FallbackPlan = array('Claimer' => 'nothing', 'Second' => 'converts');
$failureWays = array('nothing' => 'exits & leaves nothing', 'empty' => 'leaves an empty file', 'crash' => 'crashes part way', 'hang' => 'runs out of time',
  'memory' => 'is stopped by the memory ceiling', 'notool' => 'has no tool installed', 'lapsed' => 'has a lapsed approval where current ones are required');
$caseNumber = 0;
foreach ($failureWays as $failureWay => $failureWords) {
  $caseNumber++;
  $FallbackPlan['First'] = ($failureWay === 'lapsed' ? 'converts' : $failureWay);
  $FallbackHanded = array();
  $Pipelines['First']['Required'] = array(array($failureWay === 'notool' ? 'Absent Tool' : 'Present Tool'));
  $RequireCurrentDependencyApprovals = ($failureWay === 'lapsed');
  $ApprovalAnswers = array('First' => ($failureWay === 'lapsed' ? 'lapsed' : 'current'));
  $ApprovalWarningsGiven = $PipelineToolAnswers = array();
  $outputExtension = ($failureWay === 'crash' ? 'gltf' : 'bbb');
  list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce($failureWay, array('Claimer', 'First', 'Second'), $outputExtension);
  $firstWasHanded = in_array('First', $FallbackHanded, TRUE);
  check('3.'.$caseNumber.' the first pipeline '.$failureWords.', & the second converts the file', $result[0] === TRUE && $result[2] === $caseFolder.'/upload.'.$outputExtension
    && (string)@file_get_contents($caseFolder.'/upload.'.$outputExtension) === 'made by Second' && $FallbackHanded === ($failureWay === 'lapsed' ? array('Claimer', 'Second') : array('Claimer', 'First', 'Second')),
    json_encode(array($result, $FallbackHanded, warningsIn($held))));
  $expectedNames = array('kept.bin', 'upload.'.$outputExtension, 'upload.aaa');
  sort($expectedNames);
  check('3.'.$caseNumber.'a & nothing the first pipeline wrote is left beside it', namesIn($caseFolder) === $expectedNames, json_encode(namesIn($caseFolder)));
  if ($failureWay === 'notool' or $failureWay === 'lapsed') check('3.'.$caseNumber.'b & the user is not told, because the first could not run here', $ConversionFallback === array(), json_encode($ConversionFallback));
  else check('3.'.$caseNumber.'b & the user is told the second answered, with what its result may lack', $ConversionFallback === array('Pipeline' => 'Second', 'Pair' => 'aaa>'.$outputExtension, 'Lacks' => ($outputExtension === 'bbb' ? 'animation' : '')), json_encode($ConversionFallback));
  if ($failureWay === 'hang') check('3.'.$caseNumber.'c & the first ran for its turn in the window, & no longer', $tookSeconds >= 3.0 && $tookSeconds < 6.5 && heldHas($held, 'A converter ran out of time & was stopped') && heldHas($held, 'Every attempt at this conversion shares one window of time, & that converter\'s turn in it may be what ran out. --Maximum Fallback Runtime-- sets how long the window is.'), round($tookSeconds, 2).' seconds');
  if ($failureWay === 'memory') check('3.'.$caseNumber.'c & the first was stopped by a ceiling on what it may hold, & not by the time limit', $tookSeconds < 3.0 && heldHas($held, 'Fallback Window: 2 pipelines can convert this pair here'), round($tookSeconds, 2).' seconds');
  if ($failureWay === 'crash') check('3.'.$caseNumber.'c & the gltf\'s buffer went with it, while a file of the user\'s it named, & one named outside its folder, did not', is_file($caseFolder.'/kept.bin') && !file_exists($caseFolder.'/upload.bin'));
  if ($failureWay === 'lapsed') check('3.'.$caseNumber.'c & the first was never handed the file, & its approval is why', !$firstWasHanded && heldHas($held, 'The First pipeline was refused, because --Require Current Dependency Approvals-- is TRUE'), json_encode(warningsIn($held))); }
$RequireCurrentDependencyApprovals = FALSE;
$Pipelines['First']['Required'] = array(array('Present Tool'));
$ApprovalWarningsGiven = $PipelineToolAnswers = array();
$FallbackPlan['First'] = 'converts';
$FallbackHanded = array();
list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('firstanswers', array('Claimer', 'First', 'Second'), 'bbb');
check('3.8 where the first pipeline converts the file, the second is never handed it, & the user is told nothing', $result[0] === TRUE && $FallbackHanded === array('Claimer', 'First')
  && (string)@file_get_contents($caseFolder.'/upload.bbb') === 'made by First' && $ConversionFallback === array(), json_encode(array($FallbackHanded, $ConversionFallback)));
$FallbackPlan['First'] = 'nothing';
$FallbackPlan['Second'] = 'nothing';
list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('bothfail', array('Claimer', 'First', 'Second'), 'bbb');
check('3.9 where every pipeline fails, the conversion fails, with what each said, & no 34003', $result[0] === FALSE && $result[1] === TRUE && errorsNumbered($held, 34003) === 0 && $ConversionFallback === array()
  && namesIn($caseFolder) === array('kept.bin', 'upload.aaa'), json_encode(warningsIn($held)));
$FallbackPlan['First'] = 'empty';
$FallbackPlan['Second'] = 'empty';
list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('lastempty', array('Claimer', 'First', 'Second'), 'bbb');
check('3.10 what the last pipeline left is removed too, & 34010 names it', $result[0] === FALSE && errorsNumbered($held, 34010) === 1 && namesIn($caseFolder) === array('kept.bin', 'upload.aaa'), json_encode(namesIn($caseFolder)));


// Part 4. A gate's refusal ends the conversion. No other pipeline opens the file, because whoever made it could make one fail to choose the next.
$FallbackPlan = array('Claimer' => 'nothing', 'First' => 'converts', 'Second' => 'converts');
$GateAnswers = array('First' => 'refuse');
$FallbackHanded = array();
list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('refused', array('Claimer', 'First', 'Second'), 'gltf');
check('4.1 the first pipeline\'s gate refuses the file, & no pipeline after it is handed it', $result[0] === FALSE && $result[1] === TRUE && $FallbackHanded === array('Claimer')
  && namesIn($caseFolder) === array('kept.bin', 'upload.aaa') && $ConversionFallback === array(), json_encode($FallbackHanded));
$GateAnswers = array('First' => 'unavailable');
$FallbackHanded = array();
list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('unjudged', array('Claimer', 'First', 'Second'), 'gltf');
check('4.2 a gate that could not judge the file costs its pipeline the conversion, & the next is gated as it is, & converts it', $result[0] === TRUE && $FallbackHanded === array('Claimer', 'Second')
  && $ConversionFallback === array('Pipeline' => 'Second', 'Pair' => 'aaa>gltf', 'Lacks' => ''), json_encode(array($FallbackHanded, $ConversionFallback)));
$GateAnswers = array();


// Part 5. The wait has an end. Every attempt at one conversion shares --Maximum Fallback Runtime-- times its type's limit, & each turn is
// an even share of what is left.
$FallbackPlan = array('Claimer' => 'nothing', 'First' => 'hang', 'Second' => 'hang');
$MaximumFallbackRuntime = 1;
list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('twohang', array('Claimer', 'First', 'Second'), 'bbb');
check('5.1 two pipelines that each hang end within the window they share, which is 4 seconds here', $result[0] === FALSE && $tookSeconds >= 3.5 && $tookSeconds < 5.5, round($tookSeconds, 2).' seconds');
check('5.2 & nothing either wrote is left', namesIn($caseFolder) === array('kept.bin', 'upload.aaa'), json_encode(namesIn($caseFolder)));
$MaximumFallbackRuntime = 0;
list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('twohangnowindow', array('Claimer', 'First', 'Second'), 'bbb');
check('5.3 with no shared window, each runs out its own type\'s limit, so the two take twice as long', $result[0] === FALSE && $tookSeconds >= 7.5 && heldHas($held, '--Maximum Fallback Runtime-- is 0'), round($tookSeconds, 2).' seconds');
$MaximumFallbackRuntime = 'many';
$Pipelines['Third'] = madeUpRecord('Third', 470, array('aaa'), array('bbb'), array(), array());
$FallbackPlan['Third'] = 'converts';
$MaximumPerConversionRuntime = array('Generic' => 2);
$FallbackHanded = array();
list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('threehang', array('Claimer', 'First', 'Second', 'Third'), 'bbb');
check('5.4 a setting that cannot be read is warned of, & 2 is used', heldHas($held, '--Maximum Fallback Runtime-- is missing or is not a whole number, so 2 is used.'), json_encode(warningsIn($held)));
check('5.5 three pipelines share it evenly, so the third still has its turn & converts the file', $result[0] === TRUE && $FallbackHanded === array('Claimer', 'First', 'Second', 'Third')
  && (string)@file_get_contents($caseFolder.'/upload.bbb') === 'made by Third' && $tookSeconds < 4.5, round($tookSeconds, 2).' seconds, '.json_encode($FallbackHanded));
$MaximumFallbackRuntime = 1;
$FallbackPlan['Third'] = 'hang';
$Pipelines['Fourth'] = madeUpRecord('Fourth', 480, array('aaa'), array('bbb'), array(), array());
$FallbackPlan['Fourth'] = 'converts';
$MaximumPerConversionRuntime = array('Generic' => 3);
$Pipelines['Fourth']['Required'] = array(array('Absent Tool'));
$FallbackHanded = array();
list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('timeout', array('Claimer', 'First', 'Second', 'Third', 'Fourth'), 'bbb');
check('5.6 once the window is spent, no pipeline after it is tried, & a warning says so', $result[0] === FALSE && !in_array('Fourth', $FallbackHanded, TRUE)
  && heldHas($held, 'shares ran out, so the') && $tookSeconds < 4.5, round($tookSeconds, 2).' seconds, '.json_encode(array($FallbackHanded, warningsIn($held))));
unset($Pipelines['Third'], $Pipelines['Fourth']);
$MaximumPerConversionRuntime = array('Generic' => 4);
$MaximumFallbackRuntime = 2;
\fb\openConversionWindow(1);
check('5.7 a conversion only one pipeline converts opens no window, so its commands keep their own limits', $ConversionWindow === array() && \fb\windowRuntime(TRUE, 300) === array(TRUE, 300));
\fb\openConversionWindow(2);
\fb\beginWindowTurn(TRUE);
check('5.8 the first command in a window sets its length, & a turn of two is half of it', \fb\windowRuntime(TRUE, 300) === array(TRUE, 300) && $ConversionWindow['Seconds'] === 600 && \fb\windowRuntime(FALSE, 0) === array(FALSE, 0));
$ConversionWindow = array();


// Part 6, from HRConvert2 v4.5.1. Each attempt has a folder of its own, & what the one that succeeds made is placed in the session.
// Says what is left in the day's folder, where each attempt's folder was.
function leftOfAttempts() { global $ConvertLoc, $SesHash; return is_dir($ConvertLoc.'/'.$SesHash) ? namesIn($ConvertLoc.'/'.$SesHash) : array(); }
if ($foldersAreGiven) {
  $FallbackPlan = array('Claimer' => 'nothing', 'First' => 'folder', 'Second' => 'converts');
  $FallbackHanded = $FallbackFolders = array();
  list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('stuck', array('Claimer', 'First', 'Second'), 'bbb');
  check('6.1 a folder with something in it, left at the output\'s path, goes with the attempt, & the second converts the file', $result[0] === TRUE && $FallbackHanded === array('Claimer', 'First', 'Second')
    && (string)@file_get_contents($caseFolder.'/upload.bbb') === 'made by Second', json_encode(array($FallbackHanded, $held)));
  $handedFolders = array_column($FallbackFolders, 0);
  check('6.2 each attempt was handed an empty folder of its own, & none was the one the session\'s files are in', count(array_unique($handedFolders)) === 3 && !in_array($caseFolder, $handedFolders, TRUE) && array_filter(array_column($FallbackFolders, 1)) === array(), json_encode($FallbackFolders));
  check('6.3 & none of them is left, after this or anything above', leftOfAttempts() === array(), json_encode(leftOfAttempts()));
  $FallbackPlan['First'] = 'pair';
  list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('pair', array('Claimer', 'First', 'Second'), 'gltf');
  check('6.4 a gltf is placed with the buffer it names', $result[0] === TRUE && namesIn($caseFolder) === array('kept.bin', 'upload.aaa', 'upload.bin', 'upload.gltf') && file_get_contents($caseFolder.'/upload.bin') === 'the buffer', json_encode(namesIn($caseFolder)));
  writeScratchFile(makeFolder(scratchPath('cases/taken'), 0755).'/upload.bin', 'the user\'s', 0644);
  $FallbackHanded = array();
  list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('taken', array('Claimer', 'First', 'Second'), 'gltf');
  check('6.5 where the buffer\'s name is a file of the user\'s, that file is kept, neither is placed, 34014 says so & no other pipeline is tried', $result[0] === FALSE && $result[1] === TRUE && errorsNumbered($held, 34014) === 1
    && file_get_contents($caseFolder.'/upload.bin') === 'the user\'s' && !file_exists($caseFolder.'/upload.gltf') && $FallbackHanded === array('Claimer', 'First'), json_encode(array(namesIn($caseFolder), $held)));
  $finishedPair = makeFolder(scratchPath('cases/unplaced'), 0755);
  writeScratchFile($finishedPair.'/made.bin', 'the buffer', 0644);
  writeScratchFile($finishedPair.'/made.gltf', '{"buffers":[{"uri":"made.bin"}]}', 0644);
  $ConvertDir = makeFolder(scratchPath('cases/unplacedsession'), 0755).DIRECTORY_SEPARATOR;
  check('6.6 where the gltf could not be placed after its buffer was, the buffer is taken back', \fb\placeConvertedFile($finishedPair.'/made.gltf', 'index.html') === array(FALSE, '') && namesIn($ConvertDir) === array(), json_encode(namesIn($ConvertDir)));
  $FallbackPlan['First'] = 'outside';
  $FallbackHanded = array();
  list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('outside', array('Claimer', 'First', 'Second'), 'bbb');
  check('6.7 a result left outside the folder its pipeline was handed is refused, & the second converts the file', $result[0] === TRUE && $FallbackHanded === array('Claimer', 'First', 'Second') && (string)@file_get_contents($caseFolder.'/upload.bbb') === 'made by Second'
    && heldHas($held, 'It was left outside the folder the pipeline was handed.'), json_encode($held));
  // A file where the data location is, so that no folder can be made in it.
  $dataLocation = $ConvertLoc;
  $ConvertLoc = writeScratchFile(scratchPath('cases/nofolders'), 'a file', 0644);
  $FallbackPlan['First'] = 'converts';
  $FallbackHanded = array();
  list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('nofolder', array('Claimer', 'First', 'Second'), 'bbb');
  $ConvertLoc = $dataLocation;
  check('6.8 where no folder can be made no pipeline is handed the file, & 34013 says so', $result[0] === FALSE && $result[1] === TRUE && errorsNumbered($held, 34013) === 1 && $FallbackHanded === array() && namesIn($caseFolder) === array('kept.bin', 'upload.aaa'), json_encode(array($FallbackHanded, $held)));
  // A process that is still writing keeps its folder & holds the name, & nothing of it is in the session.
  $FallbackPlan['First'] = 'still';
  list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('still', array('Claimer', 'First', 'Second'), 'bbb');
  $worker = isset($DetachedWorkers[4194304]) ? $DetachedWorkers[4194304] : array();
  check('6.9 what a process is still writing is kept by its number, & is not in the session', $result[0] === TRUE && $result[5] === 4194304 && field($worker, 'Name') === 'upload.bbb' && dirname(field($worker, 'Path')) === field($worker, 'Folder')
    && is_dir(field($worker, 'Folder')) && namesIn($caseFolder) === array('kept.bin', 'upload.aaa'), json_encode(array($result, $worker)));
  check('6.10 & its name is held, so the next file asked for by it has another', outputNameIsTaken($caseFolder.'/upload.bbb') && findFreeOutputName($caseFolder.DIRECTORY_SEPARATOR, 'upload', 'bbb') === array(TRUE, $caseFolder.'/upload_1.bbb', 'upload_1.bbb'));
  foreach (array('Hold', 'Folder') as $heldFolder) removeToolFolder(field($worker, $heldFolder));
  $DetachedWorkers = array();
  check('6.11 & nothing is left of any attempt', leftOfAttempts() === array() && !outputNameIsTaken($caseFolder.'/upload.bbb'), json_encode(leftOfAttempts()));
  // A shape Dia writes names its icon, which is a png beside it. The second is an output that names a picture too, & keeps none beside it.
  $drawn = array('made.png' => 'the icon', 'other.png' => 'another', 'made.shape' => '<shape><name>out - made</name><icon>made.png</icon></shape>', 'made.svg' => '<svg><icon>made.png</icon></svg>');
  foreach (array('made.shape' => array('made.png', 'made.shape'), 'made.svg' => array('made.svg')) as $outputName => $namesExpected) {
    $finishedDrawing = makeFolder(scratchPath('cases/drawn-'.substr($outputName, 5)), 0755);
    foreach ($drawn as $drawnName => $contents) writeScratchFile($finishedDrawing.'/'.$drawnName, $contents, 0644);
    $ConvertDir = makeFolder(scratchPath('cases/drawn-'.substr($outputName, 5).'-session'), 0755).DIRECTORY_SEPARATOR;
    check('6.12 '.$outputName.' is placed with '.(count($namesExpected) > 1 ? 'the icon it names, & with no other picture that was beside it' : 'nothing that was beside it'), \fb\placeConvertedFile($finishedDrawing.'/'.$outputName, $outputName) === array(TRUE, $outputName)
      && namesIn($ConvertDir) === $namesExpected && (count($namesExpected) === 1 or file_get_contents($ConvertDir.'made.png') === 'the icon'), json_encode(namesIn($ConvertDir))); }
  $finishedDrawing = makeFolder(scratchPath('cases/drawn-taken'), 0755);
  foreach ($drawn as $drawnName => $contents) writeScratchFile($finishedDrawing.'/'.$drawnName, $contents, 0644);
  $ConvertDir = makeFolder(scratchPath('cases/drawn-taken-session'), 0755).DIRECTORY_SEPARATOR;
  writeScratchFile($ConvertDir.'made.png', 'the user\'s', 0644);
  check('6.13 where the icon\'s name is a file of the user\'s, that file is kept & neither is placed', \fb\placeConvertedFile($finishedDrawing.'/made.shape', 'made.shape') === array(FALSE, '') && namesIn($ConvertDir) === array('made.png') && file_get_contents($ConvertDir.'made.png') === 'the user\'s', json_encode(namesIn($ConvertDir))); }
// A tree from before. A failed attempt whose output cannot be removed ends the conversion with 34012, so the next is never handed a path that holds it.
else {
  $FallbackPlan = array('Claimer' => 'nothing', 'First' => 'folder', 'Second' => 'converts');
  $FallbackHanded = array();
  list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('stuck', array('Claimer', 'First', 'Second'), 'bbb');
  check('6.1 a folder with something in it, left at the output\'s path, stops the conversion with 34012, & the second is never handed the file', $result[0] === FALSE && errorsNumbered($held, 34012) === 1
    && $FallbackHanded === array('Claimer', 'First') && is_dir($caseFolder.'/upload.bbb'), json_encode(array($FallbackHanded, $held)));
  $caseFolder = makeFolder(scratchPath('cases/userfile'), 0755);
  writeScratchFile($caseFolder.'/before.bbb', 'the user\'s', 0644);
  writeScratchFile($caseFolder.'/made.gltf', '{"buffers":[{"uri":"before.bbb"},{"uri":"made%20here.bin"},{"uri":"data:application/octet-stream;base64,AAAA"},{"uri":".hidden"}]}', 0644);
  writeScratchFile($caseFolder.'/made here.bin', 'made', 0644);
  check('6.2 removeFailedAttempt() removes a gltf & the buffers it names that the attempt wrote, & never what was there before it', \fb\removeFailedAttempt($caseFolder.'/made.gltf', $caseFolder.'/made.gltf', array('before.bbb')) === array(TRUE, '')
    && namesIn($caseFolder) === array('before.bbb'), json_encode(namesIn($caseFolder)));
  writeScratchFile($caseFolder.'/made.bbb', 'made', 0644);
  check('6.3 where the folder could not be listed, nothing is removed, & what is there is named', \fb\removeFailedAttempt($caseFolder.'/made.bbb', '', NULL) === array(FALSE, 'made.bbb') && is_file($caseFolder.'/made.bbb'));
  check('6.4 a path returned outside the folder handed over is not touched', \fb\removeFailedAttempt($caseFolder.'/none.bbb', scratchPath('cases/stuck/upload.aaa'), array()) === array(TRUE, '') && is_file(scratchPath('cases/stuck/upload.aaa'))); }


// Part 7. The user is told only where it is so. A pipeline that only claims a pair, & one that could not run here, is no first choice.
$FallbackPlan = array('Claimer' => 'nothing', 'First' => 'converts', 'Second' => 'converts');
$secondRecord = $Pipelines['Second'];
unset($Pipelines['Second']);
list ($result, $tookSeconds, $held, $caseFolder) = dispatchOnce('claimedonly', array('Claimer', 'First'), 'bbb');
$Pipelines['Second'] = $secondRecord;
check('7.1 the one pipeline that converts the pair answers after one that only claims it, no window opens, & the user is told nothing', $result[0] === TRUE && $ConversionFallback === array()
  && !heldHas($held, 'Fallback Window:') && (string)@file_get_contents($caseFolder.'/upload.bbb') === 'made by First', json_encode(array($ConversionFallback, warningsIn($held))));
$ConversionFallback = array('Pipeline' => 'stale');
\fb\runConversion('Shape', scratchPath('cases/claimedonly/upload.aaa'), scratchPath('cases/claimedonly/nothing.ccc'), 'ccc', '', '', '', '');
check('7.2 what was recorded of the conversion before is emptied as each one begins', $ConversionFallback === array(), json_encode($ConversionFallback));
takeLog();


// Part 8. The first choice of every pair, against the tree named second, which is the release before. Pair places may put a pipeline
// after another, & the first pipeline that converts each pair must be the same as it was.
// 8.3, from HRConvert2 v4.5.0, needs no earlier tree. The pipeline asked first for each pair is one that declares it reads the one & writes
// the other. One that did not was asked first for 49 of the Model family's, refused each, & left an error in the log of a conversion that
// went well. Purple_Team NCR-0068.
// 8.4, from HRConvert2 v4.5.1, needs none either. 8.3 sees only the pairs some pipeline declares both ends of, & a page offers every format a
// family reads with every one it writes. So a pair no pipeline converts is handed first to the family's last, whose refusal is then the only
// one in the log, & never to one that goes before it. REL-HRConvert2-v4.5.0 finding 4.
$firstChoices = $convertingOrders = $askedFirst = $asksTooSoon = array();
$pairsAsked = 0;
if ($earlierTree === '') fwrite(STDOUT, '8.1 & 8.2 skipped. Name the release before as a second tree to compare every pair\'s first choice.'.PHP_EOL);
foreach (($earlierTree === '' ? array('now' => $tree) : array('now' => $tree, 'then' => $earlierTree)) as $treeName => $treePath) {
  $coreText = (string)file_get_contents($treePath.'/Resources/Engine/Cores/pipelineCore.php');
  $readerNames = array('verifyPipelineComponent', 'validatePipelineDeclarations', 'readPipelineRequirements', 'readPipelineGates', 'resolvePipelineCandidates', 'pipelineClaimsConversion');
  foreach (array('readDeclaredPair', 'readPipelinePairPriorities', 'readPipelineMayLack') as $readerName) if (strpos($coreText, 'function '.$readerName.'(') !== FALSE) $readerNames[] = $readerName;
  standInFor($treeName, array('applicationSetting', 'capabilityVerdict'));
  liftFunctionsInto($treeName, $treePath.'/Resources/Engine/Cores/pipelineCore.php', $readerNames, array());
  $InstLoc = $treePath;
  $Pipelines = array();
  foreach ((array)glob($treePath.'/Resources/Pipelines/*/pipelineConfig.php') as $configPath) {
    if (preg_match('/\$PipelineVersion\s*=\s*\'([^\']+)\'/', (string)file_get_contents($configPath), $versionFound) !== 1) continue;
    list ($pipelineIsAvailable, $pipelineRecord) = call_user_func($treeName.'\\verifyPipelineComponent', basename(dirname($configPath)), $versionFound[1]);
    if ($pipelineIsAvailable && $pipelineRecord['Kind'] === 'conversion') $Pipelines[basename(dirname($configPath))] = $pipelineRecord; }
  foreach ($Pipelines as $folderName => $pipelineRecord) foreach ($pipelineRecord['Input'] as $inputExtension) foreach ($pipelineRecord['Output'] as $outputExtension) {
    if ($inputExtension === $outputExtension or in_array($inputExtension.'>'.$outputExtension, $pipelineRecord['Exclude'], TRUE)) continue;
    $pairKey = $pipelineRecord['Family'].' '.$inputExtension.'>'.$outputExtension;
    if (isset($firstChoices[$treeName][$pairKey])) continue;
    list ($candidatesAreResolved, $candidateFolders) = call_user_func($treeName.'\\resolvePipelineCandidates', $pipelineRecord['Family'], $inputExtension, $outputExtension);
    $firstChoices[$treeName][$pairKey] = '';
    $askedFirst[$treeName][$pairKey] = (string)(((array)$candidateFolders)[0] ?? '');
    $convertingOrders[$treeName][$pairKey] = array();
    foreach ((array)$candidateFolders as $candidateFolder) {
      $candidateRecord = $Pipelines[$candidateFolder];
      if (in_array($inputExtension, $candidateRecord['Input'], TRUE) && in_array($outputExtension, $candidateRecord['Output'], TRUE) && !in_array($inputExtension.'>'.$outputExtension, $candidateRecord['Exclude'], TRUE)) $convertingOrders[$treeName][$pairKey][] = $candidateFolder; }
    if (count($convertingOrders[$treeName][$pairKey]) > 0) $firstChoices[$treeName][$pairKey] = $convertingOrders[$treeName][$pairKey][0]; }
  ksort($firstChoices[$treeName]);
  if ($treeName !== 'now') continue;
  foreach (array_count_values(array_column($Pipelines, 'Family')) as $familyName => $pipelineCount) {
    if ($pipelineCount < 2) continue;
    $familyRecords = array_filter($Pipelines, function ($pipelineRecord) use ($familyName) { return $pipelineRecord['Family'] === $familyName; });
    $lastFolder = (string)array_search(max(array_column($familyRecords, 'Priority')), array_map(function ($pipelineRecord) { return $pipelineRecord['Priority']; }, $familyRecords), TRUE);
    foreach (array_unique(array_merge(...array_column($familyRecords, 'Input'))) as $inputExtension) foreach (array_unique(array_merge(...array_column($familyRecords, 'Output'))) as $outputExtension) {
      if ($inputExtension === $outputExtension) continue;
      $pairsAsked++;
      list ($candidatesAreResolved, $candidateFolders) = \now\resolvePipelineCandidates($familyName, $inputExtension, $outputExtension);
      $firstFolder = (string)(((array)$candidateFolders)[0] ?? '');
      if ($firstFolder === '' or $firstFolder === $lastFolder) continue;
      if (!in_array($inputExtension, $Pipelines[$firstFolder]['Input'], TRUE) or !in_array($outputExtension, $Pipelines[$firstFolder]['Output'], TRUE)) $asksTooSoon[] = $familyName.' '.$inputExtension.'>'.$outputExtension.': '.$firstFolder; } } }
$InstLoc = $tree;
$wrongFirst = array();
foreach ($askedFirst['now'] as $pairKey => $askedFolder) if ($askedFolder !== $firstChoices['now'][$pairKey]) $wrongFirst[] = $pairKey.': '.$askedFolder.' is asked before '.$firstChoices['now'][$pairKey];
check('8.3 the pipeline asked first for each of the '.count($askedFirst['now']).' pairs is one that declares it converts it', count($askedFirst['now']) > 0 && $wrongFirst === array(), count($wrongFirst).' are not. '.implode('; ', array_slice($wrongFirst, 0, 6)));
check('8.4 none of the '.$pairsAsked.' pairs a family of several pipelines may be asked for is handed first to one that goes before another & does not convert it', $pairsAsked > 0 && $asksTooSoon === array(), count($asksTooSoon).' are. '.implode('; ', array_slice($asksTooSoon, 0, 12)));
if ($earlierTree !== '') {
  $changedChoices = array();
  foreach ($firstChoices['then'] as $pairKey => $earlierChoice) if (!isset($firstChoices['now'][$pairKey]) or $firstChoices['now'][$pairKey] !== $earlierChoice) $changedChoices[] = $pairKey.': '.$earlierChoice.' then, '.($firstChoices['now'][$pairKey] ?? 'nothing').' now';
  // Each pair two pipelines convert, in either tree, is printed with the order the pipelines that convert it are tried in, then & now.
  foreach ($firstChoices['now'] as $pairKey => $laterChoice) if (count($convertingOrders['now'][$pairKey]) > 1 or count($convertingOrders['then'][$pairKey] ?? array()) > 1)
    fwrite(STDOUT, '  '.$pairKey.'  then '.implode(', ', $convertingOrders['then'][$pairKey] ?? array()).'  now '.implode(', ', $convertingOrders['now'][$pairKey]).PHP_EOL);
  check('8.1 the first choice of each of the '.count($firstChoices['then']).' pairs the earlier tree converts is the same here', count($firstChoices['then']) > 0 && $changedChoices === array(), implode('; ', $changedChoices));
  check('8.2 & this tree converts every pair it did', count(array_diff_key($firstChoices['then'], $firstChoices['now'])) === 0); }

// Part 9. What the looking glass is told, from v5.1.8. Each conversion & operation is counted once, as it is judged, & each pipeline that begins is named.
$Pipelines = array(
  'Claimer' => madeUpRecord('Claimer', 400, array('zzz'), array('zzz'), array(), array()),
  'First' => madeUpRecord('First', 450, array('aaa'), array('bbb'), array(), array(array('Present Tool'))),
  'Second' => madeUpRecord('Second', 460, array('aaa'), array('bbb'), array(), array(array('Present Tool'))));
$RequireCurrentDependencyApprovals = FALSE;
$ApprovalWarningsGiven = $PipelineToolAnswers = array();
// Runs one conversion as planned & hands back the pipelines named & what was counted, but for what counts nothing.
function countedOnce($caseName, $firstPlan, $secondPlan, $gateAnswers) {
  global $NamesGiven, $JobOutcomes, $FallbackPlan, $GateAnswers;
  $NamesGiven = $JobOutcomes = array();
  $FallbackPlan = array('Claimer' => 'nothing', 'First' => $firstPlan, 'Second' => $secondPlan);
  $GateAnswers = $gateAnswers;
  dispatchOnce($caseName, array('Claimer', 'First', 'Second'), 'bbb');
  $GateAnswers = array();
  return array($NamesGiven, array_filter($JobOutcomes)); }
$counted = countedOnce('counteddone', 'converts', 'converts', array());
check('9.1 a conversion is counted as done, & each pipeline is named as it begins', $counted === array(array('Claimer', 'First'), array('Done' => 1)), json_encode($counted));
$counted = countedOnce('countedfell', 'nothing', 'converts', array());
check('9.2 one another pipeline finished is counted as done & as fallen back', $counted === array(array('Claimer', 'First', 'Second'), array('Done' => 1, 'FellBack' => 1)), json_encode($counted));
$counted = countedOnce('countedfailed', 'nothing', 'empty', array());
check('9.3 one no pipeline finished is counted as failed, once', $counted === array(array('Claimer', 'First', 'Second'), array('Failed' => 1)), json_encode($counted));
$counted = countedOnce('countedrefused', 'converts', 'converts', array('First' => 'refuse'));
check('9.4 one the gate refused is not counted as failed, because the gate counts it', $counted === array(array('Claimer', 'First'), array()), json_encode($counted));
$counted = countedOnce('countedunjudged', 'converts', 'converts', array('First' => 'unavailable', 'Second' => 'unavailable'));
check('9.5 one no gate could judge is counted as failed', $counted[1] === array('Failed' => 1), json_encode($counted));
$JobOutcomes = $OperationSaw = array();
$OperationAnswer = array(TRUE, FALSE, array());
eval('namespace fb; function entryOperation($selectedFiles, $userFilename, $userExtension, $operationMethod) { global $JobOutcomes, $OperationSaw, $OperationAnswer; $OperationSaw[] = $JobOutcomes; return $OperationAnswer; }');
$Pipelines['Operation'] = array('Kind' => 'operation', 'Family' => 'Tidy', 'EntryPoint' => 'fb\\entryOperation') + madeUpRecord('Operation', 500, array('aaa'), array('bbb'), array(), array());
$NamesGiven = array();
\fb\runOperationPipeline('Tidy', array('one', 'two', 'three'), '', '', '');
check('9.6 an operation is counted once, however many files it was handed, & is one that has begun until it is judged', $NamesGiven === array('Operation') && array_filter($JobOutcomes) === array('Done' => 1) && $OperationSaw === array(array('Begun' => 1)), json_encode(array($NamesGiven, $JobOutcomes, $OperationSaw)));
$OperationAnswer = array(FALSE, TRUE, array());
\fb\runOperationPipeline('Tidy', array('one'), '', '', '');
\fb\runOperationPipeline('Nowhere', array('one'), '', '', '');
check('9.7 an operation that failed is counted as failed, & so is one no pipeline provides', array_filter($JobOutcomes) === array('Done' => 1, 'Failed' => 2), json_encode($JobOutcomes));

finish('test_fallback');
?>
