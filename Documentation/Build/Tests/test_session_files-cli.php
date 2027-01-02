<?php
// HRProprietary Engine v5.1.7ur. The suite of how the pipelines & a workflow's scan read & write what has a name in a session's folder
// or a conversion's own, from HRConvert2 v4.4.9.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_session_files-cli.php [TREE]
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// Each of these pipelines reads or writes a file by a name it knows beforehand, so what has the name must be what the pipeline takes it for.
// The pipelines' own functions are lifted out of the tree exactly as the tree has them, into namespaces where stand-ins answer for the core,
// the sandbox & each tool, & the kernel's file functions are the tree's own. OpenSCAD, Dasel & yq are small shell scripts made up for the check.
// Each check puts something else at a name first: a link to a file, a link to nothing, a FIFO or a folder. What a link led to is a marker,
// & it must still be as it was, or still be nothing.
// Part 1 places files, Part 2 writes a scan's logs & its report, Part 3 prepares & renders an OpenSCAD source, & Part 4 converts data to XML.
// Part 5 gives data, a model, a gltf's buffer, a workflow's scan report & what the core places in a session the names chosen for them, on one
// filesystem & on two, & reads a stream's playlist & what was fetched for it. From HRConvert2 v4.5.1 it reads a scan's log & what ScanCore's pipeline says
// of an archive ScanCore cannot read inside too, each made here of the bytes its kind begins with. Part 6 copies what the PDF, Metadata, Preview & Archive
// pipelines hand a tool in a folder of their own. Part 7 runs each pipeline that is given such a folder from end to end, & looks where the
// folder is. Part 8 makes bootable images with a mkisofs & an isohybrid made up for it, & asks for one with no loader to start from. Part 9 holds
// that PHP raised nothing in any of them.
// From HRConvert2 v4.5.1 every tool writes in a folder the Engine makes for that run, & every result is placed in the session by the Engine, so a result
// whose name was taken in between is given the next free one, where the pipeline that placed it itself replaced what had the name. A tree from before is
// held to what it did.
// A tree from before v5.1.7 has none of the functions some of this is done by, so what is not there is not lifted & the rest runs.
//
// It writes only beneath its scratch folder, & removes nothing there but what the code under test removes.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
$kernelFile = $tree.'/Resources/Kernel/kernel.php';
$engineFile = $tree.'/Resources/Engine/engine.php';
$pipelineCoreFile = $tree.'/Resources/Engine/Cores/pipelineCore.php';
$workFolderFile = $tree.'/Resources/Pipelines/Shared/workFolder.php';
$filesFile = $tree.'/Resources/Pipelines/Files/pipeline.php';
$scanFile = $tree.'/Resources/Pipelines/Scan/pipeline.php';
$scadFile = $tree.'/Resources/Pipelines/Scad/pipeline.php';
$dataFile = $tree.'/Resources/Pipelines/Data/pipeline.php';
$modelFile = $tree.'/Resources/Pipelines/Model/pipeline.php';
$blenderFile = $tree.'/Resources/Pipelines/ModelBlender/pipeline.php';
$streamFile = $tree.'/Resources/Pipelines/Stream/pipeline.php';
$coreFile = $tree.'/convertCore.php';
$pdfFile = $tree.'/Resources/Pipelines/PDF/pipeline.php';
$metadataFile = $tree.'/Resources/Pipelines/Metadata/pipeline.php';
$previewFile = $tree.'/Resources/Pipelines/Preview/pipeline.php';
$archiveFile = $tree.'/Resources/Pipelines/Archive/pipeline.php';
$ocrFile = $tree.'/Resources/Pipelines/OCR/pipeline.php';
$extractorFile = $tree.'/Resources/Pipelines/Extractor/pipeline.php';
$identifyFile = $tree.'/Resources/Pipelines/Identify/pipeline.php';
$contractFile = $tree.'/Resources/Contract/app-engine-config.php';
foreach (array($engineFile, $pipelineCoreFile, $workFolderFile, $filesFile, $scanFile, $scadFile, $dataFile, $modelFile, $blenderFile, $streamFile, $coreFile, $pdfFile, $metadataFile, $previewFile, $archiveFile, $ocrFile, $extractorFile, $identifyFile, $contractFile) as $neededFile) if (!is_file($neededFile)) testStop($tree.' holds no '.substr($neededFile, strlen($tree) + 1).', so there is nothing here to test.');
if (!function_exists('posix_mkfifo')) testStop('PHP has no posix_mkfifo() here, & this suite puts a FIFO at a name.');

// What the kernel & the Engine would have set before any function here ran.
$EnableMemoryProtection = TRUE;
$Verbose = TRUE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$Lolol = PHP_EOL.PHP_EOL;
$Append = FILE_APPEND;
$CoreLoaded = TRUE;
$SleepTimer = 0;
$RetryCount = 1;
$ConversionWindow = array();
$Time = 'the time of a check';
$SesHash3 = 'a-session/of-a-check';
$ConvertDir = $ConvertTempDir = $ScadTemp = '';
$AllowSCADIncludeResolution = FALSE;
// The sessions' folder of a case, & the names the day's folder & the session's own have in it. The day's folder is not made here, because the
// sweep may have taken it.
$ConvertLoc = makeFolder(scratchPath('sessions/first'), 0755);
$SesHash = 'a-day';
$SesHash2 = 'a-session';
$PermissionLevels = 0755;
$VirusScan = FALSE;
$TestLog = array();

liftFunctions($kernelFile, array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'sanitizeString', 'sanitize', 'getExtension', 'pathIsTrustedByRoot', 'findAccountDatabaseEntry',
  'identifyRunningAccount', 'folderIsHeldForRoot', 'readFileWithoutFollowing', 'openFileWithoutFollowing'), array());
liftFunctions($kernelFile, functionsHeld($kernelFile, array('temporaryPathBeside')), array());
liftFunctions($kernelFile, functionsHeld($kernelFile, array('writeFileWithoutFollowing', 'createFileWithoutFollowing', 'copyFileWithoutFollowing', 'removeFileWithoutFollowing')), array('rename', 'unlink', 'removefilewithoutfollowing'));
liftFunctions($engineFile, array('is_dir_empty', 'cleanFolderTree', 'cleanFiles'), array('unlink', 'rmdir'));
liftFunctions($pipelineCoreFile, array('pipelineOutputIsUsable', 'discardInterruptedOutput', 'pipelineCommandWasInterrupted', 'pipelineCommandWasStopped', 'pipelineAttemptIsDue', 'pipelineRetryIsDue'), array('unlink'));
// What makes a folder for a tool, from HRConvert2 v4.5.1, is the tree's own wherever it is asked for.
$foldersAreGiven = liftToolFolders($tree);
liftSandboxRefusals('', $tree);

// Says which of the functions named a file of the tree defines, so a tree from before one was written is read without it.
function definedIn($sourceFile, $functionNames) {
  $source = (string)@file_get_contents($sourceFile);
  return array_values(array_filter($functionNames, function ($functionName) use ($source) { return preg_match('/^function '.preg_quote($functionName, '/').'\(/m', $source) === 1; })); }
// Empties the log the test library keeps & hands back what it held.
function takeLog() { global $TestLog; $held = $TestLog; $TestLog = array(); return $held; }
function errorsNumbered($held, $errorNumber) { return count(preg_grep('/^ERROR!!! '.(int)$errorNumber.', /', $held)); }
function warnings($held) { return count(preg_grep('/^WARNING!!! /', $held)); }

// The markers. One is a file something could lead to, one a name nothing has, & one a folder with a file in it.
$MarkerText = "MARKER, which nothing here may read or change\n";
$markerFolder = makeFolder(scratchPath('elsewhere'), 0755);
function newMarkers($caseName) {
  global $markerFolder, $MarkerText;
  $folder = makeFolder($markerFolder.'/'.$caseName, 0755);
  makeFolder($folder.'/folder', 0755);
  writeScratchFile($folder.'/file.txt', $MarkerText, 0644);
  writeScratchFile($folder.'/folder/kept.txt', $MarkerText, 0644);
  return array('File' => $folder.'/file.txt', 'Nothing' => $folder.'/nothing.txt', 'Folder' => $folder.'/folder', 'NoFolder' => $folder.'/no-folder'); }
// Says whether every marker is as it was made.
function markersAreUntouched($markers) {
  global $MarkerText;
  clearstatcache();
  return file_get_contents($markers['File']) === $MarkerText && !file_exists($markers['Nothing']) && !is_link($markers['Nothing']) && !file_exists($markers['NoFolder'])
    && array_values(array_diff(scandir($markers['Folder']), array('.', '..'))) === array('kept.txt') && file_get_contents($markers['Folder'].'/kept.txt') === $MarkerText; }
function isPlainFile($path) { clearstatcache(); $status = @lstat($path); return is_array($status) && ((int)$status['mode'] & 0170000) === 0100000; }
// Runs what a check is about, & keeps what PHP raised as it ran, where the library would end the suite. A tree from before v5.1.7 has PHP
// raise something here, & the checks after it are worth seeing, so check 9.1 holds that PHP raised nothing in any of them.
$RaisedByPHP = array();
function asked($work) {
  set_error_handler(function ($number, $text) { global $RaisedByPHP; if ((error_reporting() & $number) !== 0) $RaisedByPHP[] = $text; return TRUE; });
  try { return $work(); }
  finally { restore_error_handler(); } }
// Gives a case a sessions' folder of its own, & says which folders beside the session's own hold work. Each one's name begins with a dot.
function newSessions($caseName) { global $ConvertLoc; $ConvertLoc = makeFolder(scratchPath('sessions/'.$caseName), 0755); }
function foldersIn($folder) { clearstatcache(); return is_dir($folder) ? array_values(array_filter(array_diff(scandir($folder), array('.', '..')), function ($name) use ($folder) { return is_dir($folder.'/'.$name) && !is_link($folder.'/'.$name); })) : array(); }
function foldersBeside() { global $ConvertLoc, $SesHash; return array_values(array_filter(foldersIn($ConvertLoc.'/'.$SesHash), function ($name) { return $name[0] === '.'; })); }
// What Part 7 keeps of the moment a pipeline has its folder. OpenSCAD's stand-ins, which Part 3 runs too, tell it.
$Moment = array('Came' => 0, 'Swap' => '', 'InSession' => array(), 'Beside' => array(), 'Elsewhere' => array());
// What the shared module makes a folder with, where the tree has it.
$folderMakers = definedIn($workFolderFile, array('makeWorkFolder', 'makeSessionWorkFolder', 'removeWorkFolder'));
// The user's folder of a case, on the filesystem of the temporary location or on the second one.
function userFolderOf($caseName, $userOnOther) { return makeFolder($userOnOther ? otherPath($caseName.'/user') : scratchPath($caseName.'/user'), 0755); }
function linkTo($target, $path) { mustBeScratch($path); if (!symlink($target, $path)) testStop($path.' could not be made a link.'); clearstatcache(); }

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 1. A file placed in a session's folder.
liftFunctionsInto('fp', $filesFile, array('placeFileInDirectory'), array('unlink'));
function placeOnce($caseName, $atSource, $atName) {
  $markers = newMarkers('place-'.$caseName);
  $userFolder = makeFolder(scratchPath('place/'.$caseName.'/user'), 0755);
  $sourceFolder = makeFolder(scratchPath('place/'.$caseName.'/source'), 0755);
  $source = $sourceFolder.'/upload';
  if ($atSource === 'file') writeScratchFile($source, 'THE FILE PLACED', 0644);
  else if ($atSource === 'link to a file') linkTo($markers['File'], $source);
  else if ($atSource === 'link to nothing') linkTo($markers['Nothing'], $source);
  else if ($atSource === 'FIFO') posix_mkfifo($source, 0644);
  $name = $userFolder.'/paper.txt';
  if ($atName === 'file') writeScratchFile($name, 'WHAT WAS THERE', 0644);
  else if ($atName === 'link to a file') linkTo($markers['File'], $name);
  else if ($atName === 'link to nothing') linkTo($markers['Nothing'], $name);
  else if ($atName === 'FIFO') posix_mkfifo($name, 0644);
  else if ($atName === 'folder') makeFolder($name, 0755);
  takeLog();
  list ($placed, $placedName) = asked(function () use ($userFolder, $source) { return \fp\placeFileInDirectory($userFolder, $source, 'paper.txt', 0700); });
  return array($placed, $name, $markers, array_values(array_diff(scandir($userFolder), array('.', '..'))), takeLog()); }
foreach (array('nothing', 'file', 'link to a file', 'link to nothing', 'FIFO') as $index => $atName) {
  list ($placed, $name, $markers, $held, $log) = placeOnce('name-'.$index, 'file', $atName);
  check('1.1 a file is placed where its name has '.($atName === 'nothing' ? 'nothing' : 'a '.$atName).', as a plain file with its own bytes, & nothing else is written', $placed === TRUE && isPlainFile($name) && file_get_contents($name) === 'THE FILE PLACED'
    && $held === array('paper.txt') && markersAreUntouched($markers), json_encode($held).' '.implode(' | ', $log)); }
list ($placed, $name, $markers, $held, $log) = placeOnce('name-folder', 'file', 'folder');
check('1.2 a file is not placed where its name has a folder, & a warning says so', $placed === FALSE && is_dir($name) && warnings($log) === 1 && markersAreUntouched($markers) && $held === array('paper.txt'), json_encode($held).' '.implode(' | ', $log));
foreach (array('nothing', 'link to a file', 'link to nothing') as $index => $atSource) {
  list ($placed, $name, $markers, $held, $log) = placeOnce('source-'.$index, $atSource, 'nothing');
  check('1.3 '.($atSource === 'nothing' ? 'nothing' : 'a '.$atSource).' is not placed as a file, & a warning says it is no readable file', $placed === FALSE && $held === array() && warnings($log) === 1 && count(preg_grep('/named a source that is not a readable file/', $log)) === 1 && markersAreUntouched($markers), json_encode($held).' '.implode(' | ', $log)); }

list ($placed, $name, $markers, $held, $log) = placeOnce('mode', 'file', 'nothing');
check('1.4 a file is placed with the permissions asked for, but never one to run', $placed === TRUE && (fileperms($name) & 0777) === 0600, decoct(fileperms($name) & 0777));

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 2. A scan's logs, & the report made of them.
liftFunctionsInto('sn', $scanFile, array_merge(definedIn($scanFile, array('addToScanLog', 'beginScanLog', 'readScanLog')), array('verifyUserVirusLogs', 'userVirusLogEntry', 'verifyConsolidatedLogFile', 'consolidateLogs')), array('unlink', 'removefilewithoutfollowing'));
function scanFolders($caseName) {
  $userFolder = makeFolder(scratchPath('scan/'.$caseName.'/user'), 0755);
  $temporaryFolder = makeFolder(scratchPath('scan/'.$caseName.'/temp'), 0755);
  return array($userFolder.'/User_ClamScan_Virus_Scan_Report.txt', $userFolder.'/User_ScanCore_Virus_Scan_Report.txt', $temporaryFolder.'/Report.txt'); }
function putAt($path, $what, $markers) {
  if ($what === 'link to a file') linkTo($markers['File'], $path);
  else if ($what === 'link to nothing') linkTo($markers['Nothing'], $path);
  else if ($what === 'file') writeScratchFile($path, "AN EARLIER SCAN\n", 0644); }
foreach (array('nothing', 'file', 'link to a file', 'link to nothing') as $index => $what) {
  $words = ($what === 'nothing' ? 'nothing' : 'a '.$what);
  $markers = newMarkers('scan-begin-'.$index);
  list ($clamLog, $scanCoreLog, $report) = scanFolders('begin-'.$index);
  putAt($clamLog, $what, $markers);
  putAt($scanCoreLog, $what, $markers);
  putAt($report, $what, $markers);
  takeLog();
  list ($begun, $reportBegun) = asked(function () use ($clamLog, $scanCoreLog, $report) { return array(\sn\verifyUserVirusLogs('all', $clamLog, $scanCoreLog), \sn\verifyConsolidatedLogFile($report)); });
  $log = takeLog();
  check('2.1 a scan begins its logs & its report where each name has '.$words.', each a plain file of its own', $begun === TRUE && $reportBegun === TRUE && isPlainFile($clamLog) && isPlainFile($scanCoreLog) && isPlainFile($report)
    && strpos(file_get_contents($clamLog), 'Created a User Clam Log File.') !== FALSE && strpos(file_get_contents($scanCoreLog), 'Created a User ScanCore Log File.') !== FALSE && file_get_contents($report) === ''
    && strpos(file_get_contents($clamLog), 'EARLIER') === FALSE && markersAreUntouched($markers), implode(' | ', $log)); }
foreach (array('nothing', 'file', 'link to a file', 'link to nothing') as $index => $what) {
  $words = ($what === 'nothing' ? 'nothing' : 'a '.$what);
  $markers = newMarkers('scan-add-'.$index);
  list ($clamLog, $scanCoreLog, $report) = scanFolders('add-'.$index);
  putAt($clamLog, $what, $markers);
  takeLog();
  $written = asked(function () use ($clamLog) { return \sn\userVirusLogEntry('A line of the scan.', $clamLog); });
  $log = takeLog();
  $wanted = in_array($what, array('nothing', 'file'), TRUE);
  check('2.2 a line is '.($wanted ? 'added to' : 'not written through').' a log whose name has '.$words, $written === $wanted && ($wanted ? (isPlainFile($clamLog) && substr_count(file_get_contents($clamLog), 'A line of the scan.') === 1) : TRUE)
    && ($what === 'file' ? strpos(file_get_contents($clamLog), 'AN EARLIER SCAN') === 0 : TRUE) && markersAreUntouched($markers), implode(' | ', $log)); }
foreach (array('file', 'link to a file', 'link to nothing') as $index => $what) {
  $markers = newMarkers('scan-report-'.$index);
  list ($clamLog, $scanCoreLog, $report) = scanFolders('report-'.$index);
  writeScratchFile($clamLog, "CLAMAV SAID THIS\n", 0644);
  if ($what === 'file') writeScratchFile($scanCoreLog, "SCANCORE SAID THIS\n", 0644);
  else putAt($scanCoreLog, $what, $markers);
  takeLog();
  list ($reportExists, $reportErrors) = asked(function () use ($clamLog, $scanCoreLog, $report) { return \sn\consolidateLogs('all', $clamLog, $scanCoreLog, $report); });
  $log = takeLog();
  $text = isPlainFile($report) ? file_get_contents($report) : '';
  check('2.3 the report holds each scanner\'s log, & nothing where a log\'s name has a '.$what, $reportExists === TRUE && strpos($text, 'CLAMAV SAID THIS') !== FALSE && (strpos($text, 'SCANCORE SAID THIS') !== FALSE) === ($what === 'file')
    && strpos($text, 'MARKER') === FALSE && strpos($text, 'User selected to scan files with all available scanners.') === 0 && markersAreUntouched($markers), json_encode($text).' '.implode(' | ', $log)); }

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 3. An OpenSCAD source, read, rewritten into a folder of the render's own & rendered there. The launcher is made up, & does what a render
// does: it writes a model beside the source it was handed, in the folder bound for it, or leaves a link in its place where a plan says to. It
// keeps what it was asked for, one render to a line, & what a render would read of the accounts, the machine-id & the host's name, which is
// what the last thing bound at each place says.
$toolFolder = makeFolder(scratchPath('tools'), 0755);
$launcherPath = writeScratchFile($toolFolder.'/launcher', '#!/bin/sh
echo "$*" >> "$RENDER_CALLS"
bound=; made=; read=
while [ "$#" -gt 0 ]; do
  case "$1" in
    --bind) bound="$2"; shift 3;;
    --ro-bind|--ro-bind-try) case "$3" in /etc/passwd|/etc/group|/etc/machine-id) cat "$2" > "$RENDER_SHOWN/${3##*/}" 2>/dev/null;; esac; shift 3;;
    --hostname) printf %s "$2" > "$RENDER_SHOWN/hostname"; shift 2;;
    -o) made="${2#/work/}"; read="${3#/work/}"; shift 3;;
    *) shift;;
  esac
done
if [ "$RENDER_PLAN" = link ]; then ln -s "$RENDER_FILE" "$bound/$made"; exit 0; fi
{ echo "solid rendered"; cat "$bound/$read"; } > "$bound/$made"
', 0755);
$renderCalls = writeScratchFile($toolFolder.'/renders.txt', '', 0644);
putenv('RENDER_CALLS='.$renderCalls);
$shownFolder = makeFolder($toolFolder.'/shown', 0755);
putenv('RENDER_SHOWN='.$shownFolder);
// Whether the launcher makes a user namespace of its own decides whose accounts a sandbox can show, & is what a check says.
$launcherMakesNamespace = TRUE;
eval('namespace sd; function verifySandboxLauncher() { global $launcherPath, $launcherMakesNamespace; return array($launcherPath, escapeshellarg($launcherPath), FALSE, $launcherMakesNamespace, \'as this check says\', \' --ro-bind /as/the/launcher/found /proc\'); }');
// What a sandbox's scratch folders may hold is test_folders-cli.php's to ask, so what answers here is a stand-in, with words of its own.
$ScratchAsked = array();
eval('namespace sd; function sandboxScratchFlags($launcher, $profile, $mode) { global $ScratchAsked; $ScratchAsked[] = array($profile, $mode); return array($launcher.\' --around\', \' --size 4096 --tmpfs\', 1); }');
eval('namespace sd; function verifiedToolPath($toolName) { return \'/opt/stand-in/openscad\'; }');
eval('namespace sd; function limitCommand($command, $profileName) { return $command; }');
eval('namespace sd; function resolveConversionRuntime($profileName) { return array(TRUE, 60); }');
eval('namespace sd; function getFiles($folder) { \atTheMoment(); return array_values(array_filter(array_diff((array)scandir($folder), array(\'.\', \'..\')), function ($name) use ($folder) { return $name[0] !== \'.\' && !is_dir($folder.$name); })); }');
eval('namespace sd; function sanitizeSCAD($source) { return array(); }');
eval('namespace sd; function rectifySCAD($source, $sessionFiles, $resolve) { return array($source, 0, 0, 0, TRUE); }');
liftFunctionsInto('sd', $workFolderFile, $folderMakers, array());
// The Engine's own accounts are the tree's, beside its Engine.
$InstLoc = $tree;
$ApacheUser = 'www-data';
liftFunctionsInto('sd', $engineFile, definedIn($engineFile, array('sandboxSealFlags', 'sandboxIdentityFlags', 'sandboxAccountFlags')), array());
liftFunctionsInto('sd', $scadFile, array_merge(definedIn($scadFile, array('scadFolderIsReady')), array('sanitizeAllSCADUploads', 'convertSCAD')), array('exec', 'rename'));
// A tree whose contract names ScadTemp renders in a folder of that name in the session's own, which its Engine makes there with the session.
$scadTempIsInSession = (preg_match('/^\$EngineSessionFolders = array\(\'ScadTemp\'\);$/m', (string)file_get_contents($contractFile)) === 1);
function renderOnce($caseName, $atSource, $plan = 'none', $userOnOther = FALSE) {
  global $ConvertDir, $ScadTemp, $renderCalls, $scadTempIsInSession;
  $markers = newMarkers('scad-'.$caseName);
  newSessions('scad-'.$caseName);
  $folder = userFolderOf('scad/'.$caseName, $userOnOther);
  $ConvertDir = $folder.'/';
  $ScadTemp = $scadTempIsInSession ? makeFolder($folder.'/ScadTemp', 0755) : '';
  if ($atSource === 'file') writeScratchFile($folder.'/part.scad', "cube(1);\n", 0644);
  else linkTo($markers[$atSource === 'link to a file' ? 'File' : 'Nothing'], $folder.'/part.scad');
  putenv('RENDER_PLAN='.$plan);
  putenv('RENDER_FILE='.$markers['File']);
  file_put_contents($renderCalls, '');
  takeLog();
  list ($succeeded) = asked(function () use ($folder) { return \sd\convertSCAD($folder.'/part.scad', $folder.'/part.stl', 'stl'); });
  clearstatcache();
  return array($succeeded, $folder.'/part.stl', $markers, count(array_filter(explode("\n", file_get_contents($renderCalls)))), takeLog()); }
foreach (array('one filesystem' => FALSE, 'two filesystems' => TRUE) as $where => $userOnOther) {
  list ($succeeded, $model, $markers, $renders, $log) = renderOnce('plain-'.(int)$userOnOther, 'file', 'none', $userOnOther);
  check('3.1 a source is rendered & the model placed beside it, & the folder it was rendered in is gone, on '.$where, $succeeded === TRUE && isPlainFile($model) && strpos(file_get_contents($model), "solid rendered\ncube(1);") === 0 && $renders === 1 && foldersBeside() === array()
    && foldersIn(dirname($model)) === array() && markersAreUntouched($markers), $renders.' '.implode(' | ', $log)); }
$asked = (string)file_get_contents($renderCalls);
$folderBound = (preg_match('#^(.*) --bind (\S+) /work #', $asked, $boundFolder) === 1) ? strlen($boundFolder[1]) : FALSE;
check('3.2 its sandbox is built by the launcher sandboxScratchFlags() answers with, asked for the openscad profile, & each scratch folder has the size it says', array_unique($ScratchAsked, SORT_REGULAR) === array(array('openscad', 'as this check says')) && strpos($asked, '--around ') === 0
  && preg_match_all('#--size 4096 --tmpfs (/tmp|/run|/dev/shm) #', $asked) === 3 && substr_count($asked, '--tmpfs') === 3, $asked);
check('3.3 & its root & /dev are read only before the folder it works in is bound, which is bound last', strpos($asked, ' --dir /work --remount-ro /dev --remount-ro / --bind ') !== FALSE && $folderBound !== FALSE
  && strpos($asked, '--remount-ro /') < $folderBound && preg_match('#--(ro-bind|bind|tmpfs|dir|dev|proc) #', substr($asked, $folderBound + 8)) === 0, $asked);
check('3.9 & its /proc is the one the launcher found it may have, from v5.2.1, & no other', substr_count($asked, ' --ro-bind /as/the/launcher/found /proc --dev /dev ') === 1 && strpos($asked, '--proc /proc') === FALSE, $asked);
// A render is shown what every other tool is, as sandboxIdentityFlags() says: the Engine's own accounts, groups & machine-id, & a host named
// sandbox, & runs as the one account they name. Where the launcher cannot make the namespace that takes, the accounts are the host's in every
// sandbox, & the rest is the Engine's all the same. Purple_Team NCR-0063.
function shownOnce($caseName, $makesNamespace) {
  global $shownFolder, $renderCalls, $launcherMakesNamespace;
  foreach (array('passwd', 'group', 'machine-id', 'hostname') as $name) file_put_contents($shownFolder.'/'.$name, '');
  $launcherMakesNamespace = $makesNamespace;
  list ($succeeded) = renderOnce($caseName, 'file');
  $launcherMakesNamespace = TRUE;
  $shown = array();
  foreach (array('passwd', 'group', 'machine-id', 'hostname') as $name) $shown[$name] = (string)file_get_contents($shownFolder.'/'.$name);
  return array($succeeded, $shown, (string)file_get_contents($renderCalls)); }
$ownIdentity = array();
foreach (array('passwd', 'group', 'machine-id') as $name) $ownIdentity[$name] = (string)@file_get_contents($tree.'/Resources/Engine/Sandbox/'.$name);
$ownIdentity['hostname'] = 'sandbox';
list ($succeeded, $shown, $asked) = shownOnce('identity-own', TRUE);
foreach ($ownIdentity as $name => $contents) check('3.6 a render is shown the Engine\'s own '.$name.', & not the host\'s', $succeeded === TRUE && $contents !== '' && $shown[$name] === $contents, json_encode(substr($shown[$name], 0, 90)));
check('3.7 & runs as the account that passwd names', preg_match('#^sandbox:x:([0-9]+):([0-9]+):#m', $ownIdentity['passwd'], $account) === 1 && strpos($asked, ' --uid '.$account[1].' --gid '.$account[2].' ') !== FALSE, $asked);
list ($succeeded, $shown, $asked) = shownOnce('identity-host', FALSE);
check('3.8 where the launcher makes no namespace of its own, it is shown the host\'s accounts & groups, as every sandbox there does, & the rest is the Engine\'s', $succeeded === TRUE && $shown['passwd'] === (string)file_get_contents('/etc/passwd') && $shown['group'] === (string)file_get_contents('/etc/group')
  && $shown['machine-id'] === $ownIdentity['machine-id'] && $shown['hostname'] === 'sandbox' && strpos($asked, ' --uid ') === FALSE, json_encode($shown));
foreach (array('link to a file', 'link to nothing') as $index => $atSource) {
  list ($succeeded, $model, $markers, $renders, $log) = renderOnce('source-'.$index, $atSource);
  check('3.4 a source that is a '.$atSource.' is not read, nothing is rendered & no folder is left', $succeeded === FALSE && !file_exists($model) && $renders === 0 && errorsNumbered($log, 27000) === 1 && foldersBeside() === array() && markersAreUntouched($markers), $renders.' '.implode(' | ', $log)); }
foreach (array('one filesystem' => FALSE, 'two filesystems' => TRUE) as $where => $userOnOther) {
  list ($succeeded, $model, $markers, $renders, $log) = renderOnce('left-'.(int)$userOnOther, 'file', 'link', $userOnOther);
  check('3.5 a link a render left as its model is not placed, & 27008 says so, on '.$where, $succeeded === FALSE && !file_exists($model) && !is_link($model) && $renders === 1 && errorsNumbered($log, 27008) === 1 && foldersBeside() === array() && markersAreUntouched($markers), implode(' | ', $log)); }

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 4. Data written as XML, for which yq reads the JSON Dasel left in the conversion's own folder. Both are made up. Dasel prints what it read,
// as its real one prints JSON, & where a plan says to, leaves something else at the JSON's name as it ends.
writeScratchFile($toolFolder.'/dasel', '#!/bin/sh
cat
case "$DATA_PLAN" in
  "link to a file") ln -sfn "$DATA_FILE" "$DATA_WORK/document.json";;
  "link to nothing") ln -sfn "$DATA_NOTHING" "$DATA_WORK/document.json";;
  "output a link to a file") ln -s "$DATA_FILE" "$DATA_OUTPUT" 2>/dev/null;;
  "output a link to nothing") ln -s "$DATA_NOTHING" "$DATA_OUTPUT" 2>/dev/null;;
esac
exit 0
', 0755);
writeScratchFile($toolFolder.'/yq', '#!/bin/sh
echo yq >> "$DATA_CALLS"
cat
', 0755);
$dataCalls = writeScratchFile($toolFolder.'/data.txt', '', 0644);
putenv('DATA_CALLS='.$dataCalls);
eval('namespace da; function verifiedToolPath($toolName) { global $toolFolder; return $toolFolder.\'/\'.strtolower($toolName); }');
eval('namespace da; function verifiedToolVerdict($toolName) { return array(\'\', \'\'); }');
// A data tool is given no folder to write in, from HRConvert2 v4.5.1, so there it leaves what it leaves where the pipeline works, which it cannot reach.
eval('namespace da; function sandboxCommand($command, $inputPath, $outputPath, $allowNetwork, $profileName) { global $ConvertLoc, $SesHash; $beside = \foldersBeside(); putenv(\'DATA_WORK=\'.($outputPath === \'\' ? $ConvertLoc.\'/\'.$SesHash.\'/\'.end($beside) : dirname($outputPath))); return array(TRUE, $command); }');
standInFor('da', array('fopen'));
liftFunctionsInto('da', $workFolderFile, $folderMakers, array());
liftFunctionsInto('da', $dataFile, array_merge(array('dataFormatName', 'dataSandboxCommand'), definedIn($dataFile, array('openDataInput', 'openDataOutput')), array('dataRunCommand', 'convertDataFiles')), array('proc_open', 'unlink', 'rename', 'removefilewithoutfollowing'));
function convertOnce($caseName, $plan, $userOnOther = FALSE) {
  global $dataCalls;
  $markers = newMarkers('data-'.$caseName);
  newSessions('data-'.$caseName);
  $temporaryFolder = makeFolder(scratchPath('data/'.$caseName.'/temp'), 0755);
  $userFolder = userFolderOf('data/'.$caseName, $userOnOther);
  putenv('DATA_OUTPUT='.$userFolder.'/list.xml');
  $input = writeScratchFile($temporaryFolder.'/list.json', '{"a": "THE DOCUMENT"}', 0644);
  putenv('DATA_PLAN='.$plan);
  putenv('DATA_FILE='.$markers['File']);
  putenv('DATA_NOTHING='.$markers['Nothing']);
  file_put_contents($dataCalls, '');
  takeLog();
  list ($succeeded) = asked(function () use ($input, $userFolder) { return \da\convertDataFiles($input, $userFolder.'/list.xml', 'xml'); });
  clearstatcache();
  return array($succeeded, $userFolder.'/list.xml', $markers, count(array_filter(explode("\n", file_get_contents($dataCalls)))), array_values(array_diff(scandir($temporaryFolder), array('.', '..'))), takeLog()); }
list ($succeeded, $output, $markers, $calls, $left, $log) = convertOnce('plain', 'none');
check('4.1 JSON Dasel left as a plain file is handed to yq, & what yq wrote is the output', $succeeded === TRUE && isPlainFile($output) && file_get_contents($output) === '{"a": "THE DOCUMENT"}' && $calls === 2 && $left === array('list.json'), $calls.' '.json_encode($left).' '.implode(' | ', $log));
foreach (array('link to a file', 'link to nothing') as $index => $plan) {
  list ($succeeded, $output, $markers, $calls, $left, $log) = convertOnce('left-'.$index, $plan);
  check('4.2 a '.$plan.' at the JSON\'s name is never opened for yq, & 44000 says no file was made', $succeeded === FALSE && !file_exists($output) && $calls === 0 && errorsNumbered($log, 44000) === 1 && warnings($log) === 1
    && $left === array('list.json') && markersAreUntouched($markers), $calls.' '.(file_exists($output) ? json_encode(file_get_contents($output)) : 'no output').' '.implode(' | ', $log)); }

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 5. Where a result goes. The core chooses a name that is free, & a pipeline gives its result that name later, so each is run here with
// something that took the name in between. Whatever has it is replaced as a name & never opened, on one filesystem & on two.
$wheres = array('one filesystem' => FALSE, 'two filesystems' => TRUE);
// Has something take a name just after the function under test has asked whether it is a link, which is the last it asks, & lets the answer stand.
function takeNameWhenAsked($path, $what, $markers) {
  setHooks(array('is_link' => function ($arguments) use ($path, $what, $markers) {
    if ($arguments[0] !== $path) return NULL;
    clearstatcache();
    $wasLink = is_link($path);
    if (!$wasLink && !file_exists($path)) { if ($what === 'folder') makeFolder($path, 0755); else putAt($path, $what, $markers); }
    return array('answer', $wasLink); },
    // placeSessionFile() gives a file its name by a link, so there it is taken just before that.
    'link' => function ($arguments) use ($path, $what, $markers) {
      clearstatcache();
      if ($arguments[1] === $path && !is_link($path) && !file_exists($path)) { if ($what === 'folder') makeFolder($path, 0755); else putAt($path, $what, $markers); }
      return NULL; })); }
// A data tool's output, by the function that starts the tool, which is cat here.
foreach ($wheres as $where => $userOnOther) foreach (array('nothing', 'file', 'link to a file', 'link to nothing') as $index => $what) {
  $caseName = 'data-made-'.(int)$userOnOther.'-'.$index;
  $markers = newMarkers($caseName);
  $output = userFolderOf($caseName, $userOnOther).'/list.yaml';
  $input = writeScratchFile(makeFolder(scratchPath($caseName.'/temp'), 0755).'/list.json', 'THE DOCUMENT', 0644);
  putAt($output, $what, $markers);
  takeLog();
  list ($toolRan, $exitStatus) = asked(function () use ($input, $output) { return \da\dataRunCommand('cat', $input, $output); });
  check('5.1 a data tool writes a new file where its output\'s name has '.($what === 'nothing' ? 'nothing' : 'a '.$what).', on '.$where, $toolRan === TRUE && $exitStatus === 0 && isPlainFile($output) && file_get_contents($output) === 'THE DOCUMENT' && markersAreUntouched($markers), implode(' | ', takeLog())); }
// Something may take the name in the moment between the two.
foreach (array('file', 'link to a file', 'link to nothing') as $index => $what) {
  $markers = newMarkers('data-between-'.$index);
  $output = userFolderOf('data-between-'.$index, FALSE).'/list.yaml';
  $input = writeScratchFile(makeFolder(scratchPath('data-between-'.$index.'/temp'), 0755).'/list.json', 'THE DOCUMENT', 0644);
  setHooks(array('fopen' => function ($arguments) use ($output, $what, $markers) { clearstatcache(); if (strpos((string)$arguments[1], 'x') === 0 && !is_link($output) && !file_exists($output)) putAt($output, $what, $markers); return NULL; }));
  takeLog();
  list ($toolRan, $exitStatus) = asked(function () use ($input, $output) { return \da\dataRunCommand('cat', $input, $output); });
  setHooks(array());
  check('5.20 it writes a new file where a '.$what.' took the name just before the file was made', $toolRan === TRUE && $exitStatus === 0 && isPlainFile($output) && file_get_contents($output) === 'THE DOCUMENT' && array_values(array_diff(scandir(dirname($output)), array('.', '..'))) === array('list.yaml')
    && markersAreUntouched($markers), implode(' | ', takeLog())); }
$markers = newMarkers('data-made-folder');
$output = makeFolder(userFolderOf('data-made-folder', FALSE).'/list.yaml', 0755);
$input = writeScratchFile(makeFolder(scratchPath('data-made-folder/temp'), 0755).'/list.json', 'THE DOCUMENT', 0644);
takeLog();
list ($toolRan) = asked(function () use ($input, $output) { return \da\dataRunCommand('cat', $input, $output); });
$log = takeLog();
check('5.2 it is not started where the name has a folder, & a warning says why', $toolRan === FALSE && is_dir($output) && is_dir_empty($output) && count(preg_grep('/^WARNING!!! .*what it was to write could not be made\. .* is a folder/', $log)) === 1, implode(' | ', $log));
foreach ($wheres as $where => $userOnOther) foreach (array('link to a file', 'link to nothing') as $index => $what) {
  list ($succeeded, $output, $markers, $calls, $left, $log) = convertOnce('taken-'.(int)$userOnOther.'-'.$index, 'output a '.$what, $userOnOther);
  check('5.3 XML is written as a new file where a '.$what.' took its name as Dasel ran, on '.$where, $succeeded === TRUE && isPlainFile($output) && file_get_contents($output) === '{"a": "THE DOCUMENT"}' && $calls === 2 && $left === array('list.json') && markersAreUntouched($markers), $calls.' '.implode(' | ', $log)); }

// A model & a gltf's buffer, by the two pipelines that make them.
foreach (array('mo', 'mb') as $namespaceName) standInFor($namespaceName, array('is_link'));
liftFunctionsInto('mo', $modelFile, array('placeModelOutput'), array('unlink', 'rename'));
liftFunctionsInto('mb', $blenderFile, array('placeBlenderOutput'), array('unlink', 'rename'));
foreach (array('Model' => 'mo\\placeModelOutput', 'ModelBlender' => 'mb\\placeBlenderOutput') as $pipelineName => $placeOutput) {
  foreach ($wheres as $where => $userOnOther) foreach (array('nothing', 'file', 'link to a file', 'link to nothing') as $index => $what) {
    $caseName = strtolower($pipelineName).'-'.(int)$userOnOther.'-'.$index;
    $markers = newMarkers($caseName);
    $output = userFolderOf($caseName, $userOnOther).'/part.glb';
    $made = writeScratchFile(makeFolder(scratchPath($caseName.'/temp'), 0755).'/part.glb', 'THE MODEL', 0644);
    putAt($output, $what, $markers);
    list ($placed, $reason) = asked(function () use ($placeOutput, $made, $output) { return $placeOutput($made, $output); });
    check('5.4 the '.$pipelineName.' pipeline\'s model is placed as a plain file where its name has '.($what === 'nothing' ? 'nothing' : 'a '.$what).', on '.$where, $placed === TRUE && $reason === '' && isPlainFile($output) && file_get_contents($output) === 'THE MODEL' && markersAreUntouched($markers), $reason); }
  foreach ($wheres as $where => $userOnOther) {
    $caseName = strtolower($pipelineName).'-buffer-'.(int)$userOnOther;
    $userFolder = userFolderOf($caseName, $userOnOther);
    $workFolder = makeFolder(scratchPath($caseName.'/temp'), 0755);
    $made = writeScratchFile($workFolder.'/part.gltf', 'THE MODEL', 0644);
    writeScratchFile($workFolder.'/part.bin', 'THE BUFFER', 0644);
    list ($placed, $reason) = asked(function () use ($placeOutput, $made, $userFolder) { return $placeOutput($made, $userFolder.'/part.gltf'); });
    check('5.5 the '.$pipelineName.' pipeline places a gltf with its buffer, on '.$where, $placed === TRUE && $reason === '' && isPlainFile($userFolder.'/part.gltf') && isPlainFile($userFolder.'/part.bin') && file_get_contents($userFolder.'/part.bin') === 'THE BUFFER', $reason); }
  // On one filesystem the buffer takes its name by a link, which fails where the name is taken, so only two have it copied.
  foreach (array('link to a file', 'link to nothing') as $index => $what) {
    $caseName = strtolower($pipelineName).'-taken-'.$index;
    $markers = newMarkers($caseName);
    $userFolder = userFolderOf($caseName, TRUE);
    $workFolder = makeFolder(scratchPath($caseName.'/temp'), 0755);
    $made = writeScratchFile($workFolder.'/part.gltf', 'THE MODEL', 0644);
    writeScratchFile($workFolder.'/part.bin', 'THE BUFFER', 0644);
    takeNameWhenAsked($userFolder.'/part.bin', $what, $markers);
    list ($placed, $reason) = asked(function () use ($placeOutput, $made, $userFolder) { return $placeOutput($made, $userFolder.'/part.gltf'); });
    setHooks(array());
    check('5.6 the '.$pipelineName.' pipeline\'s buffer is placed as a plain file where a '.$what.' took its name as it was placed, on two filesystems', $placed === TRUE && isPlainFile($userFolder.'/part.bin') && file_get_contents($userFolder.'/part.bin') === 'THE BUFFER' && markersAreUntouched($markers), $reason); } }

// The report of a workflow's scan. The scan is a stand-in that made a report & found nothing, & gives back what HRConvert2 v4.5.1's does.
$ReportMade = '';
eval('namespace sr; function userVirusScan($files, $scanner) { global $ReportMade; return array(TRUE, FALSE, FALSE, $ReportMade, basename($ReportMade), array(), array(), array(), array(), \'\', array()); }');
standInFor('sr', array('is_link', 'link'));
// What names & places a file in a session is the Engine's, from v5.1.8, & was the application's own until then.
$placingFile = (definedIn($engineFile, array('placeSessionFile')) === array()) ? $coreFile : $engineFile;
// What says which names & formats a session may hold, for whatever is lifted into a namespace. Here a check names the formats.
function sessionRulesFor($namespaceName) { eval('namespace '.$namespaceName.'; function extensionIsDangerous($extension) { return FALSE; } function dangerousFileNames() { return array(); } function extensionIsHandled($extension) { return in_array($extension, $GLOBALS[\'Allowed\'], TRUE); }'); }
$Allowed = array('txt', 'csv', 'pdf', 'png', 'jpg', 'zip', '7z', 'iso', 'stl', 'scad');
sessionRulesFor('sr');
liftFunctionsInto('sr', $placingFile, array('findFreeOutputName', 'placeSessionFile'), array('unlink', 'rename'));
liftFunctionsInto('sr', $coreFile, array('invokeScanOperation'), array());
foreach ($wheres as $where => $userOnOther) foreach (array('nothing', 'link to a file', 'link to nothing', 'folder') as $index => $what) {
  $caseName = 'report-'.(int)$userOnOther.'-'.$index;
  $markers = newMarkers($caseName);
  $ConvertDir = userFolderOf($caseName, $userOnOther).'/';
  $ReportMade = writeScratchFile(makeFolder(scratchPath($caseName.'/temp'), 0755).'/Report.txt', 'WHAT THE SCAN FOUND', 0644);
  $kept = $ConvertDir.'User_Virus_Scan_Report.txt';
  if ($what !== 'nothing') takeNameWhenAsked($kept, $what, $markers);
  takeLog();
  list ($succeeded, $failed, $made) = asked(function () { return \sr\invokeScanOperation(array('paper.txt'), array()); });
  setHooks(array());
  $log = takeLog();
  // The Engine places it from HRConvert2 v4.5.1, under the next free name where something took the one it was to have.
  if ($foldersAreGiven && $what !== 'nothing') $kept = $ConvertDir.'User_Virus_Scan_Report_1.txt';
  if ($what === 'folder' && !$foldersAreGiven) check('5.8 it is not kept where a folder took its name, & the warning says why, on '.$where, $succeeded === TRUE && $failed === TRUE && $made === array() && is_dir($kept) && count(preg_grep('/^WARNING!!! A workflow\'s virus scan report could not be kept beside the files it scanned\. \S/', $log)) === 1, implode(' | ', $log));
  else check('5.7 a workflow\'s scan report is kept as a plain file where '.($what === 'nothing' ? 'nothing has its name' : 'a '.$what.' took its name as it was kept').', on '.$where, $succeeded === TRUE && $failed === FALSE && $made === array(basename($kept)) && isPlainFile($kept) && file_get_contents($kept) === 'WHAT THE SCAN FOUND'
    && markersAreUntouched($markers), implode(' | ', $log)); }

// What the core places in a session, for the Archive, Extractor, Metadata, PDF & Preview pipelines. It writes over nothing, so a name that is
// taken is passed over for the next free one, whatever has it. Here something has it before, or takes it as the file is given it.
$DangerousFiles = array();
standInFor('ps', array('link', 'rename', 'copyFileWithoutFollowing'));
sessionRulesFor('ps');
liftFunctionsInto('ps', $placingFile, array('findFreeOutputName', 'placeSessionFile'), array('unlink', 'rename'));
function placeInSession($caseName, $userOnOther, $atName, $hooks) {
  global $ConvertDir;
  $markers = newMarkers($caseName);
  $ConvertDir = userFolderOf($caseName, $userOnOther).'/';
  $made = writeScratchFile(makeFolder(scratchPath($caseName.'/work'), 0755).'/made.txt', 'WHAT WAS MADE', 0600);
  touch($made, 1000000000);
  $name = $ConvertDir.'paper.txt';
  if ($atName === 'folder') makeFolder($name, 0755);
  else putAt($name, $atName, $markers);
  setHooks($hooks($name, $markers));
  takeLog();
  $answer = asked(function () use ($made) { return \ps\placeSessionFile($made, 'paper.txt'); });
  setHooks(array());
  clearstatcache();
  $held = array_values(array_diff(scandir($ConvertDir), array('.', '..')));
  sort($held);
  return array($answer, $made, $held, $markers, takeLog()); }
function isPlaced($path) { return isPlainFile($path) && file_get_contents($path) === 'WHAT WAS MADE' && lstat($path)['nlink'] === 1 && abs(time() - filemtime($path)) < 60; }
foreach ($wheres as $where => $userOnOther) foreach (array('nothing', 'file', 'link to a file', 'link to nothing', 'folder') as $index => $what) {
  list ($answer, $made, $held, $markers, $log) = placeInSession('session-'.(int)$userOnOther.'-'.$index, $userOnOther, $what, function () { return array(); });
  $wanted = ($what === 'nothing' ? 'paper.txt' : 'paper_1.txt');
  check('5.14 a file is placed in a session as '.$wanted.' where its name has '.($what === 'nothing' ? 'nothing' : 'a '.$what).', with the time it was placed, on '.$where, $answer === array(TRUE, $wanted, FALSE) && isPlaced($ConvertDir.$wanted) && !file_exists($made)
    && $held === ($what === 'nothing' ? array('paper.txt') : array('paper.txt', 'paper_1.txt')) && markersAreUntouched($markers), json_encode(array($answer, $held)).' '.implode(' | ', $log)); }
foreach ($wheres as $where => $userOnOther) foreach (array('file', 'link to a file', 'link to nothing') as $index => $what) {
  // It takes it just before the file is linked to it, & on two filesystems, where that first fails, just before the copy is, or before an earlier tree renames the file.
  $taker = function ($name, $markers) use ($what, $userOnOther) {
    $take = function ($arguments, $count) use ($name, $what, $markers, $userOnOther) { clearstatcache(); if ((!$userOnOther or $count > 1 or $arguments[0] === '') && !is_link($name) && !file_exists($name)) putAt($name, $what, $markers); return NULL; };
    return array('link' => $take, 'rename' => function () use ($take) { return $take(array(''), 2); }); };
  list ($answer, $made, $held, $markers, $log) = placeInSession('session-taken-'.(int)$userOnOther.'-'.$index, $userOnOther, 'nothing', $taker);
  check('5.15 it is placed as paper_1.txt where a '.$what.' took its name as it was placed, on '.$where, $answer === array(TRUE, 'paper_1.txt', FALSE) && isPlaced($ConvertDir.'paper_1.txt') && $held === array('paper.txt', 'paper_1.txt') && markersAreUntouched($markers), json_encode(array($answer, $held)).' '.implode(' | ', $log)); }
// A filesystem with no links has the file copied, & the copy renamed, as long as the name is free.
list ($answer, $made, $held, $markers, $log) = placeInSession('session-nolinks', FALSE, 'nothing', function () { return array('link' => function () { return array('answer', FALSE); }); });
check('5.16 it is placed where nothing can be linked', $answer === array(TRUE, 'paper.txt', FALSE) && isPlaced($ConvertDir.'paper.txt') && $held === array('paper.txt') && !file_exists($made), json_encode(array($answer, $held)).' '.implode(' | ', $log));
list ($answer, $made, $held, $markers, $log) = placeInSession('session-lost', TRUE, 'nothing', function () { return array('copyFileWithoutFollowing' => function () { return array('answer', array(FALSE, 'The disk is full.')); }); });
check('5.17 a file that could not be copied leaves nothing under its name', $answer === array(FALSE, '', FALSE) && $held === array(), json_encode(array($answer, $held)).' '.implode(' | ', $log));
foreach ($wheres as $where => $userOnOther) {
  $markers = newMarkers('session-link-'.(int)$userOnOther);
  chmod($markers['File'], 0640);
  touch($markers['File'], 1000000000);
  $ConvertDir = userFolderOf('session-link-'.(int)$userOnOther, $userOnOther).'/';
  linkTo($markers['File'], $made = makeFolder(scratchPath('session-link-'.(int)$userOnOther.'/work'), 0755).'/made.txt');
  $answer = asked(function () use ($made) { return \ps\placeSessionFile($made, 'paper.txt'); });
  clearstatcache();
  check('5.18 a link is not placed as a file, & what it leads to keeps its time & its permissions, on '.$where, $answer === array(FALSE, '', FALSE) && !is_link($ConvertDir.'paper.txt') && !file_exists($ConvertDir.'paper.txt') && filemtime($markers['File']) === 1000000000 && (fileperms($markers['File']) & 0777) === 0640
    && markersAreUntouched($markers), json_encode($answer)); }

// An archive may hold one file under several names. The kernel's helpers read no file that has more than one, so each is given one of its own.
liftFunctionsInto('xt', $extractorFile, array('collectExtractedFiles'), array('unlink', 'rename'));
$contents = makeFolder(scratchPath('names/work/contents'), 0755);
writeScratchFile($contents.'/first.csv', 'THE SAME BYTES', 0644);
makeFolder($contents.'/folder', 0755);
if (!link($contents.'/first.csv', $contents.'/second.csv') or !link($contents.'/first.csv', $contents.'/folder/third.csv')) testStop('A file could not be given a second name.');
writeScratchFile($contents.'/alone.csv', 'ALONE', 0644);
$markers = newMarkers('names');
linkTo($markers['File'], $contents.'/link.csv');
posix_mkfifo($contents.'/pipe.csv', 0644);
list ($walked, $records, $takenAway) = asked(function () use ($contents) { return \xt\collectExtractedFiles($contents); });
clearstatcache();
$found = array();
foreach ($records as $record) $found[$record['Name']] = array(isPlainFile($record['Path']) ? lstat($record['Path'])['nlink'] : 0, (string)@file_get_contents($record['Path']));
ksort($found);
check('5.19 each name an archive gave one file is given a file of its own, & what is no file is taken away', $walked === TRUE && $takenAway === 2 && $found === array('alone.csv' => array(1, 'ALONE'), 'first.csv' => array(1, 'THE SAME BYTES'), 'second.csv' => array(1, 'THE SAME BYTES'), 'third.csv' => array(1, 'THE SAME BYTES'))
  && array_values(array_diff(scandir(dirname($contents)), array('.', '..'))) === array('contents') && markersAreUntouched($markers), json_encode(array($walked, $takenAway, $found)));

// Identify's report, which is given the next free name & never replaces a file. Something may take the name as it is written.
standInFor('ir', array('fopen', 'link', 'rename'));
sessionRulesFor('ir');
liftFunctionsInto('ir', $workFolderFile, $folderMakers, array());
liftFunctionsInto('ir', $placingFile, array('findFreeOutputName', 'placeSessionFile'), array('unlink', 'rename'));
liftFunctionsInto('ir', $identifyFile, array('identifyWriteReport'), array('unlink', 'rename'));
// The folder it is written in is gone once it is placed, so what the session's folder & the day's hold is looked at as it is written & as it is placed.
$WhereWritten = array();
function reportOnce($caseName, $what, $linksWork) {
  global $ConvertDir, $WhereWritten;
  $WhereWritten = array();
  $markers = newMarkers($caseName);
  newSessions($caseName);
  $ConvertDir = userFolderOf($caseName, FALSE).'/';
  $name = $ConvertDir.'facts.txt';
  $take = function () use ($name, $what, $markers) { clearstatcache(); if ($what !== 'nothing' && !is_link($name) && !file_exists($name)) putAt($name, $what, $markers); return NULL; };
  $look = function () { global $WhereWritten, $ConvertDir; $WhereWritten[] = array(foldersIn(rtrim($ConvertDir, '/')), foldersBeside()); };
  setHooks(array('fopen' => function () use ($look, $take) { $look(); return $take(); }, 'link' => function () use ($look, $take, $linksWork) { $look(); $take(); return $linksWork ? NULL : array('answer', FALSE); }));
  takeLog();
  list ($written, $givenName) = asked(function () { return \ir\identifyWriteReport('WHAT IT IS', 'facts'); });
  setHooks(array());
  clearstatcache();
  return array($written, $givenName, $name, array_values(array_diff(scandir($ConvertDir), array('.', '..'))), $markers, takeLog()); }
foreach (array(TRUE, FALSE) as $linksWork) {
  list ($written, $givenName, $name, $held, $markers, $log) = reportOnce('facts-'.(int)$linksWork, 'nothing', $linksWork);
  check('5.21 a report of what files are is written under the name asked for'.($linksWork ? '' : ', where nothing can be linked too'), $written === TRUE && $givenName === 'facts.txt' && isPlainFile($name) && file_get_contents($name) === 'WHAT IT IS' && (fileperms($name) & 0777) === ($foldersAreGiven ? ($linksWork ? $PermissionLevels : $PermissionLevels & 0666) : 0600) && $held === array('facts.txt') && foldersBeside() === array(), json_encode($held).' '.implode(' | ', $log));
  if ($foldersAreGiven) check('5.21a & until then it is in a folder of its own beside the session, & the session holds none'.($linksWork ? '' : ', there too'), count($WhereWritten) > 0 && array_filter($WhereWritten, function ($where) { return $where[0] !== array() or count($where[1]) !== 1 or preg_match('/^\.identify-[0-9a-f]{16}$/D', $where[1][0]) !== 1; }) === array(), json_encode($WhereWritten)); }
foreach (array('file', 'link to a file', 'link to nothing') as $index => $what) {
  list ($written, $givenName, $name, $held, $markers, $log) = reportOnce('facts-taken-'.$index, $what, TRUE);
  if ($foldersAreGiven) check('5.22 where a '.$what.' took the name as it was placed, it is given the next free one, & nothing is replaced or written through', $written === TRUE && $givenName === 'facts_1.txt' && isPlainFile($ConvertDir.$givenName) && file_get_contents($ConvertDir.$givenName) === 'WHAT IT IS'
    && $held === array('facts.txt', 'facts_1.txt') && ($what === 'file' ? file_get_contents($name) === "AN EARLIER SCAN\n" : is_link($name)) && markersAreUntouched($markers), json_encode($held).' '.implode(' | ', $log));
  else check('5.22 where a '.$what.' took the name as it was written, none is, nothing is replaced or written through, & 37002 says so', $written === FALSE && $givenName === '' && errorsNumbered($log, 37002) === 1 && $held === array('facts.txt') && ($what === 'file' ? file_get_contents($name) === "AN EARLIER SCAN\n" : is_link($name)) && markersAreUntouched($markers), json_encode($held).' '.implode(' | ', $log)); }

// A stream's playlist & what was fetched for it to be inspected. The network is a stand-in: every address is one that may be reached, &
// what is fetched is what a check left at the name.
$AllowStreamOverHTTP = FALSE;
$SupportedConversionTypes = array('Stream', 'Audio');
$StreamArray = array('m3u8', 'ts');
$StreamInspectionLayers = 2;
$StreamInspectionFilesPerLayer = 4;
$DefaultStreamInspectionForfeitAction = 'DENY';
$StreamBaseURL = $Fetched = '';
$segmentBytes = str_repeat("\x47".str_repeat("\0", 187), 5);
$playlistText = "#EXTM3U\n#EXTINF:4,\nhttps://host.example/one.ts\n";
liftFunctions($streamFile, array('inspectTSFile', 'classifyStreamContent'), array());
standInFor('st', array('classifyStreamContent'));
eval('namespace st; function inspectContentForDomains($text) { return array(array(), 0, FALSE); }');
eval('namespace st; function inspectContentForIPs($text) { return array(array(), 0, FALSE, FALSE); }');
eval('namespace st; function networkPolicy() { return array(\'MaxInspectionBytes\' => 4096); }');
eval('namespace st; function resolveRemoteURI($address, $parentAddress) { return $address; }');
eval('namespace st; function gatherRemoteHostInfo($address) { return array(FALSE, FALSE, FALSE, FALSE, \'host.example\', 443, \'https\', \'192.0.2.1\'); }');
eval('namespace st; function downloadRemoteFileForInspection(...$asked) { global $Fetched; return array(FALSE, $Fetched, FALSE); }');
liftFunctionsInto('st', $streamFile, array('inspectStreamFile', 'streamFileWalker'), array());
// Leaves at a path what a check asks for. A FIFO is written to by another process two seconds later, so that a tree that waits for one goes on.
function leaveStream($path, $what, $contents, $markers) {
  if ($what === 'plain file') writeScratchFile($path, $contents, 0644);
  else if ($what === 'link to a file') { file_put_contents($markers['File'], $contents); linkTo($markers['File'], $path); }
  else if ($what === 'link to nothing') linkTo($markers['Nothing'], $path);
  else if (posix_mkfifo($path, 0644)) return startCommand(array('timeout', '4', 'sh', '-c', 'sleep 2; : > "$0"', $path));
  return NULL; }
foreach (array('plain file', 'link to a file', 'link to nothing', 'FIFO') as $index => $what) {
  $markers = newMarkers('stream-'.$index);
  $folder = makeFolder(scratchPath('stream/'.$index), 0755);
  leaveStream($folder.'/list.m3u8', $what, $playlistText, $markers);
  takeLog();
  $began = microtime(TRUE);
  list ($refused, $addresses) = asked(function () use ($folder) { return \st\inspectStreamFile($folder.'/list.m3u8', '', 0); });
  $seconds = microtime(TRUE) - $began;
  $log = takeLog();
  if ($what === 'plain file') check('5.9 a playlist that is a plain file is read, & the address it holds is found', $refused === FALSE && count($addresses) === 1 && $addresses[0]['RawURI'] === 'https://host.example/one.ts' && warnings($log) === 0, implode(' | ', $log));
  else check('5.10 one that is a '.$what.' is refused at once & never read, & a warning says so', $refused === TRUE && $addresses === array() && $seconds < 1 && count(preg_grep('/^WARNING!!! Stream File .* could not be read, so it is refused\. /', $log)) === 1, round($seconds, 1).' s '.implode(' | ', $log)); }
// The start of a playlist is read to say what it is, & then the whole of it. Here a link to another playlist takes its name between the two.
$markers = newMarkers('stream-between');
file_put_contents($markers['File'], $playlistText);
$listed = writeScratchFile(makeFolder(scratchPath('stream/between'), 0755).'/list.m3u8', $playlistText, 0644);
setHooks(array('classifyStreamContent' => function () use ($listed, $markers) { setAside($listed); linkTo($markers['File'], $listed); return NULL; }));
takeLog();
list ($refused, $addresses) = asked(function () use ($listed) { return \st\inspectStreamFile($listed, '', 0); });
setHooks(array());
check('5.11 & so is one that is a link by the time the whole of it is read', $refused === TRUE && $addresses === array(), json_encode(array($refused, count($addresses))).' '.implode(' | ', takeLog()));
foreach (array('plain file', 'link to a file', 'link to nothing', 'FIFO') as $index => $what) {
  $markers = newMarkers('fetched-'.$index);
  $folder = makeFolder(scratchPath('fetched/'.$index), 0755);
  $listed = writeScratchFile($folder.'/list.m3u8', $playlistText, 0644);
  $Fetched = $folder.'/1';
  leaveStream($Fetched, $what, $segmentBytes, $markers);
  takeLog();
  $began = microtime(TRUE);
  list ($refused) = asked(function () use ($listed) { return \st\streamFileWalker($listed); });
  $seconds = microtime(TRUE) - $began;
  $log = takeLog();
  if ($what === 'plain file') check('5.12 a segment fetched for a playlist is read, & the playlist may be converted', $refused === FALSE && warnings($log) === 0, implode(' | ', $log));
  else check('5.13 where what was fetched is a '.$what.' it is refused at once & never read, & a warning says so', $refused === TRUE && $seconds < 1 && count(preg_grep('/^WARNING!!! What was fetched from https:\/\/host\.example\/one\.ts could not be read, so it is refused\. /', $log)) === 1, round($seconds, 1).' s '.implode(' | ', $log)); }

// What a user has the server fetch, from v5.1.8. The network is a stand-in, so what is fetched is what a check says the address answered with, &
// it is written where the real download writes it. The folder it is written in & the name it is given are the Engine's own.
if (definedIn($engineFile, array('fetchFolder')) !== array()) {
  $Answered = array();
  $keptAllowed = $Allowed;
  $RequestFetchFolder = '';
  eval('namespace fu; function normalizeStreamBaseURL($url) { return array(TRUE, $url, \'\'); }');
  eval('namespace fu; function gatherRemoteHostInfo($url) { return array(FALSE, FALSE, FALSE, FALSE, \'host.example\', \'443\', \'https\', \'192.0.2.1\'); }');
  eval('namespace fu; function dangerousFileNames() { return array(NULL, \'.php\'); } function extensionIsDangerous($extension) { return in_array($extension, array(\'\', \'php\'), TRUE); } function extensionIsHandled($extension) { return !is_array($GLOBALS[\'Allowed\']) or in_array($extension, $GLOBALS[\'Allowed\'], TRUE); }');
  eval('namespace fu; function runVirusScan($paths, $scanner) { global $Answered; $Answered[\'Scanned\'] = $paths; return $Answered[\'Verdict\']; }');
  eval('namespace fu; function sandboxCommand($command, $inputPath, $outputPath, ...$asked) { global $Answered; $Answered[\'Asked\'][] = array($command, $inputPath, $outputPath); return array(TRUE, \'sh -c \'.escapeshellarg(\'printf %s "$2" > "$1"; printf "\\n200\\n"\').\' sh \'.escapeshellarg($outputPath).\' \'.escapeshellarg($Answered[\'Body\'])); }');
  standInFor('fu', array('link', 'rename', 'copyFileWithoutFollowing'));
  liftFunctionsInto('fu', $engineFile, array('networkPolicy', 'fetchFolder', 'releaseFetchFolder', 'downloadRemoteFileForInspection', 'findFreeOutputName', 'placeSessionFile', 'fetchUserSuppliedURL'), array('exec', 'unlink', 'rename', 'rmdir'));
  function engineApplicationSlug() { return 'sessionfiles'; }
  // The Engine asks whether there is a scanner by this name, & the one it asks is the stand-in above.
  if (!function_exists('runVirusScan')) { function runVirusScan(...$arguments) { testStop('runVirusScan() was reached, & this suite answers for it everywhere.'); } }
  // Fetches one address into a session of its own, & says what came back, what the session holds, what is beside it & the markers.
  function fetchOnce($caseName, $userOnOther, $address, $atName, $hooks = array()) {
    global $ConvertDir, $Answered;
    $markers = newMarkers('fetch-'.$caseName);
    newSessions('fetch-'.$caseName);
    $ConvertDir = userFolderOf('fetch-'.$caseName, $userOnOther).'/';
    $Answered = array('Body' => 'WHAT WAS FETCHED', 'Verdict' => array(TRUE, FALSE, array(), ''), 'Asked' => array());
    if ($atName === 'folder') makeFolder($ConvertDir.'paper.txt', 0755);
    else putAt($ConvertDir.'paper.txt', $atName, $markers);
    setHooks($hooks === array() ? array() : $hooks($ConvertDir.'paper.txt', $markers));
    takeLog();
    $answer = asked(function () use ($address) { global $ConvertDir; return \fu\fetchUserSuppliedURL($address, $ConvertDir); });
    setHooks(array());
    clearstatcache();
    $held = array_values(array_diff(scandir($ConvertDir), array('.', '..')));
    sort($held);
    return array($answer, $held, foldersBeside(), $markers, takeLog()); }
  $Allowed = array('txt');
  foreach ($wheres as $where => $userOnOther) foreach (array('nothing', 'file', 'link to a file', 'link to nothing', 'folder') as $index => $what) {
    list ($answer, $held, $beside, $markers, $log) = fetchOnce((int)$userOnOther.'-'.$index, $userOnOther, 'https://host.example/a/paper.txt?b=c', $what);
    $wanted = ($what === 'nothing' ? 'paper.txt' : 'paper_1.txt');
    check('5.23 a fetched file is placed as '.$wanted.' where its name has '.($what === 'nothing' ? 'nothing' : 'a '.$what).', & nothing is left beside the session, on '.$where, $answer === array(TRUE, $ConvertDir.$wanted, 'Fetched '.$wanted.' from host.example.') && isPlainFile($ConvertDir.$wanted)
      && file_get_contents($ConvertDir.$wanted) === 'WHAT WAS FETCHED' && lstat($ConvertDir.$wanted)['nlink'] === 1 && $held === ($what === 'nothing' ? array('paper.txt') : array('paper.txt', 'paper_1.txt')) && $beside === array() && markersAreUntouched($markers), json_encode(array($answer, $held, $beside)).' '.implode(' | ', $log)); }
  // Each run of curl has a folder of its own inside the request's, from HRConvert2 v4.5.1.
  $curlFolder = dirname((string)field(field($Answered['Asked'], 0), 2));
  $askedFolder = $foldersAreGiven ? dirname($curlFolder) : $curlFolder;
  check('5.24 it is fetched into a folder of the request\'s own beside the session, which no other name could be guessed for', count($Answered['Asked']) === 1 && (!$foldersAreGiven or preg_match('/^\.curl-[0-9a-f]{16}$/D', basename($curlFolder)) === 1) && dirname($askedFolder) === $ConvertLoc.'/'.$SesHash && preg_match('/^\.fetch-[0-9a-f]{16}$/D', basename($askedFolder)) === 1
    && strpos(field($Answered['Asked'][0], 0), escapeshellarg($Answered['Asked'][0][2])) !== FALSE && !is_dir($askedFolder), json_encode($Answered['Asked']));
  foreach ($wheres as $where => $userOnOther) foreach (array('file', 'link to a file', 'link to nothing') as $index => $what) {
    $taker = function ($name, $markers) use ($what, $userOnOther) {
      return array('link' => function ($arguments, $count) use ($name, $what, $markers, $userOnOther) { clearstatcache(); if ((!$userOnOther or $count > 1) && !is_link($name) && !file_exists($name)) putAt($name, $what, $markers); return NULL; }); };
    list ($answer, $held, $beside, $markers, $log) = fetchOnce('taken-'.(int)$userOnOther.'-'.$index, $userOnOther, 'https://host.example/paper.txt', 'nothing', $taker);
    check('5.25 & as paper_1.txt where a '.$what.' took its name as it was placed, on '.$where, $answer[0] === TRUE && $answer[1] === $ConvertDir.'paper_1.txt' && file_get_contents($ConvertDir.'paper_1.txt') === 'WHAT WAS FETCHED' && $held === array('paper.txt', 'paper_1.txt') && $beside === array() && markersAreUntouched($markers), json_encode(array($answer, $held)).' '.implode(' | ', $log)); }
  list ($answer, $held, $beside) = fetchOnce('unhandled', FALSE, 'https://host.example/paper.pdf', 'nothing');
  check('5.26 a format this application does not handle is not kept, & nothing is left of it', $answer === array(FALSE, '', 'This server does not handle pdf files.') && $held === array() && $beside === array(), json_encode(array($answer, $held, $beside)));
  $Allowed = NULL;
  list ($answer, $held, $beside) = fetchOnce('refused', FALSE, 'https://host.example/paper.php', 'nothing');
  check('5.27 nor is a name no file of a user\'s may have, where the application lists no formats', $answer === array(FALSE, '', 'This server does not keep a file by the name that address gives it.') && $held === array() && $beside === array(), json_encode(array($answer, $held, $beside)));
  list ($answer, $held, $beside) = fetchOnce('unnamed', FALSE, 'https://host.example/', 'nothing');
  check('5.28 & an address that names no file has what it answers kept under a name & a type of its own', $answer[0] === TRUE && count($held) === 1 && preg_match('/^download-[0-9a-f]{8}\.download$/D', $held[0]) === 1 && $beside === array(), json_encode(array($answer, $held, $beside)));
  $Allowed = array('txt');
  $ScanURLDownloads = TRUE;
  newSessions('fetch-threat');
  $ConvertDir = userFolderOf('fetch-threat', FALSE).'/';
  $Answered = array('Body' => 'WHAT WAS FETCHED', 'Verdict' => array(TRUE, TRUE, array('Found something.'), 'ScanCore'), 'Asked' => array());
  $answer = asked(function () { global $ConvertDir; return \fu\fetchUserSuppliedURL('https://host.example/paper.txt', $ConvertDir); });
  check('5.29 one the scanner refuses is not kept, & nothing is left of it either', $answer === array(FALSE, '', 'The fetched file was refused by the ScanCore scanner & was not kept.') && foldersBeside() === array() && array_values(array_diff(scandir($ConvertDir), array('.', '..'))) === array(), json_encode($answer).' '.json_encode(foldersBeside()));
  $ScanURLDownloads = FALSE;
  // The folder itself. A request has one, & keeps it for as long as something is in it.
  newSessions('fetch-folder');
  $RequestFetchFolder = '';
  $first = asked(function () { return array(\fu\fetchFolder(), \fu\fetchFolder()); });
  writeScratchFile($first[0].'/pinned.hosts', 'an address', 0600);
  $kept = asked(function () { return \fu\releaseFetchFolder(); });
  $stillThere = is_dir($first[0]);
  setAside($first[0].'/pinned.hosts');
  $released = asked(function () { return \fu\releaseFetchFolder(); });
  clearstatcache();
  $second = asked(function () { return \fu\fetchFolder(); });
  check('5.30 a request fetches into one folder, nobody else may open it, it stays while it holds a file & goes with the last, & what is fetched after has a new one', $first[0] !== '' && $first[0] === $first[1] && $kept === FALSE && $stillThere && $released === TRUE && !is_dir($first[0])
    && is_dir($second) && $second !== $first[0] && (fileperms($second) & 0777) === 0700 && dirname($second) === $ConvertLoc.'/'.$SesHash, json_encode(array($first, $second, $kept, $released)));
  // A link where the folder was is not one, & nothing is ever written through it.
  $markers = newMarkers('fetch-link');
  setAside($second);
  linkTo($markers['Folder'], $second);
  $third = asked(function () { return \fu\fetchFolder(); });
  check('5.31 a link where it was is not used, & another folder is made', $third !== $second && is_dir($third) && !is_link($third) && markersAreUntouched($markers), $third);
  $RequestFetchFolder = '';
  $ConvertLoc = writeScratchFile(scratchPath('sessions/no-folder'), 'a file', 0600);
  takeLog();
  $none = asked(function () { return \fu\fetchFolder(); });
  $log = takeLog();
  $Answered = array('Body' => 'WHAT WAS FETCHED', 'Verdict' => array(TRUE, FALSE, array(), ''), 'Asked' => array());
  $download = asked(function () { return \fu\downloadRemoteFileForInspection('https://host.example/paper.txt', 'host.example', '443', '192.0.2.1', 'https', 'user-1'); });
  check('5.32 where none can be made nothing is fetched, & a warning says so', $none === '' && count(preg_grep('/^WARNING!!! A folder to fetch into could not be made in .*, so nothing was fetched\.$/', $log)) === 1 && $download === array(TRUE, '', TRUE) && $Answered['Asked'] === array(), json_encode(array($none, $download)).' '.implode(' | ', $log));
  $EngineFetchTemp = makeFolder(scratchPath('sessions/named'), 0700);
  check('5.33 one the contract names is used as it is, & is not taken away', asked(function () { return \fu\fetchFolder(); }) === $EngineFetchTemp && asked(function () { return \fu\releaseFetchFolder(); }) === TRUE && is_dir($EngineFetchTemp));
  $EngineFetchTemp = NULL;
  $Allowed = $keptAllowed; }

// What ScanCore wrote in a log of its own as it scanned. ScanCore is a stand-in that says nothing on the console, & leaves at the log's name
// what a check says. A log that is no plain file, or that is longer than ScanCore writes one, is one nothing was read from. A FIFO still there
// four seconds later is written to, so that a tree that waits for one goes on. Nothing is left where a scanner works afterwards, whatever was
// left at the name, from HRConvert2 v4.5.1, because the log is in a folder of the scan's own.
$scanCoreFile = $tree.'/Resources/Pipelines/ScanCore/pipeline.php';
$MaxLogSize = 65536;
$scratchLocation = makeFolder(scratchPath('scancore/scratch'), 0755);
$EngineSettingNames = array('ScannerScratchFolder' => 'scratchLocation');
$LogIs = '';
// The pipeline finds ScanCore beside itself, & lifted it is not where it was.
eval('namespace sk; function dirname($path, ...$levels) { global $scanCoreFile; return strpos((string)$path, "eval()\'d code") !== FALSE ? \dirname($scanCoreFile) : \dirname($path, ...$levels); }');
eval('namespace sk; function applicationSetting($name, $default) { global $EngineSettingNames; return isset($EngineSettingNames[$name]) ? $GLOBALS[$EngineSettingNames[$name]] : $default; } function printableText($text, $oneLine) { return $text; } function scanCoreFootprint() { return array(268435456, 67108864); }');
eval('namespace sk; function sandboxCommand($command, $inputPath, $outputPath, ...$asked) { global $LogIs, $markers; $what = array(\'plain file\' => \'cat "$2" > "$1"\', \'link\' => \'ln -s "$2" "$1"\', \'FIFO\' => \'mkfifo "$1"; (sleep 4; [ -p "$1" ] && echo > "$1") > /dev/null 2>&1 &\', \'folder\' => \'mkdir "$1"\', \'nothing\' => \':\', \'scan that failed\' => \'echo > "$1"; exit 3\', \'scan that was stopped\' => \'echo > "$1"; exit 124\', \'long file\' => \'head -c 1200000 /dev/zero | tr "\\0" "x" > "$1"; cat "$2" >> "$1"\'); return array(TRUE, \'sh -c \'.escapeshellarg($what[$LogIs]).\' sh \'.escapeshellarg($outputPath).\' \'.escapeshellarg($GLOBALS[\'scanText\'])); }');
liftFunctionsInto('sk', $workFolderFile, $folderMakers, array());
$namesArchives = definedIn($scanCoreFile, array('unopenedArchiveKind', 'unopenedArchiveLines'));
liftFunctionsInto('sk', $scanCoreFile, array_merge($namesArchives, array('readScanCoreLines', 'scanWithScanCore')), array('exec', 'unlink'));
$scannedFile = writeScratchFile(makeFolder(scratchPath('scancore/user'), 0755).'/paper.txt', 'a file', 0644);
$scanText = writeScratchFile(scratchPath('scancore/found.txt'), "12:00:00 Infected: /in/paper.txt ( Eicar )\n\n12:00:01 Found 1 infected files.\n", 0644);
foreach (array('plain file' => 'infected', 'nothing' => 'clean', 'link' => 'incomplete', 'FIFO' => 'incomplete', 'long file' => 'incomplete', 'folder' => 'incomplete') as $LogIs => $wantedVerdict) {
  takeLog();
  $began = microtime(TRUE);
  list ($scanCompleted, $threatWasFound, $findings, $verdicts) = asked(function () use ($scannedFile) { return \sk\scanWithScanCore(array($scannedFile)); });
  $seconds = microtime(TRUE) - $began;
  $log = takeLog();
  check('5.34 where the log a scan left is '.($LogIs === 'nothing' ? 'not there' : 'a '.$LogIs).', the file is '.$wantedVerdict.', at once, a warning says so where the log could not be read, & nothing is left where the scanner works', field(field($verdicts, $scannedFile), 'Verdict') === $wantedVerdict && $threatWasFound === ($wantedVerdict === 'infected') && $scanCompleted === ($wantedVerdict !== 'incomplete')
    && $seconds < 3 && warnings(preg_grep('/^WARNING!!! The log ScanCore wrote as it scanned paper\.txt could not be read, so what it found is not known in full\. \S/', $log)) === ($wantedVerdict === 'incomplete' ? 1 : 0) && array_values(array_diff(scandir($scratchLocation), array('.', '..'))) === array(), json_encode(array($scanCompleted, $threatWasFound, $findings, $verdicts, round($seconds, 2))).' '.implode(' | ', $log)); }
// However a scan ends, its folder goes as it does. A scan that does not finish leaves a log too, & says nothing of the file.
foreach (array('scan that failed' => 3, 'scan that was stopped' => 124) as $LogIs => $itsStatus) {
  $wasThere = scandir($scratchLocation);
  takeLog();
  list ($scanCompleted, $threatWasFound, $findings, $verdicts) = asked(function () use ($scannedFile) { return \sk\scanWithScanCore(array($scannedFile)); });
  $log = takeLog();
  check('5.35 a '.$LogIs.' gives no verdict but that the file was not scanned, & leaves nothing where the scanner works', $scanCompleted === FALSE && $threatWasFound === FALSE && field(field($verdicts, $scannedFile), 'Verdict') === 'incomplete'
    && count(preg_grep('/^WARNING!!! ScanCore exited '.$itsStatus.' scanning paper\.txt, which is not a verdict\./', $log)) === 1 && array_values(array_diff(scandir($scratchLocation), $wasThere)) === array(), json_encode(array($scanCompleted, $threatWasFound, $findings, $verdicts, scandir($scratchLocation))).' '.implode(' | ', $log)); }
// An archive ScanCore cannot read inside. It says nothing of one, as the stand-in here says nothing, so the pipeline knows each by what it begins with. Each here begins as one of
// its kind does, & what follows is made up. test_scanners-cli.php has whole ones scanned by ScanCore itself. Purple_Team NCR-0097.
// The first header of a tar. An old one has no mark, & says what it is by its sum alone.
function tarHeader($mark) {
  $header = str_pad('letter.txt', 100, "\0").sprintf("%07o\0%07o\0%07o\0%011o\0%011o\0", 0644, 0, 0, 5, 1000000000).'        0'.str_repeat("\0", 100).str_pad($mark, 255, "\0");
  return substr_replace($header, sprintf("%06o\0 ", array_sum(unpack('C*', $header))), 148, 8); }
$notOpened = array('a 7z archive' => array("7z\xBC\xAF\x27\x1C\x00\x04"), 'a RAR archive' => array("Rar!\x1A\x07\x00", "Rar!\x1A\x07\x01\x00", 'RE~^'), 'an xz file' => array("\xFD7zXZ\x00\x00\x04"), 'a zstd file' => array("\x28\xB5\x2F\xFD\x24"), 'an LZ4 file' => array("\x04\x22\x4D\x18\x64"), 'an lzip file' => array("LZIP\x01\x0C"),
  'an lzop file' => array("\x89LZO\x00\r\n\x1A\n\x10"), 'a CAB archive' => array("MSCF\x00\x00\x00\x00\x60"), 'a DEB package' => array("!<arch>\ndebian-binary   "), 'an ar archive' => array("!<arch>\nletter.txt/     "), 'an RPM package' => array("\xED\xAB\xEE\xDB\x03\x00"), 'a WIM image' => array("MSWIM\x00\x00\x00\xD0"),
  'an ISO image' => array(str_repeat("\0", 32769).'CD001', str_repeat("\0", 32769).'BEA01'), 'a VDI image' => array(str_pad('<<< A disk >>>', 64, "\0")."\x7F\x10\xDA\xBE\x01"), 'a VHD image' => array('conectix'.str_repeat("\0", 600), str_repeat("\0", 40000).str_pad('conectix', 512, "\0")),
  'an LZMA file' => array("\x5D\x00\x00\x80\x00".str_repeat("\xFF", 8).'x', "\x5D\x00\x00\x80\x00\x0D\x00\x00\x00\x00\x00\x00\x00x"), 'a Z file' => array("\x1F\x9D\x90a", "\x1F\x9D\x0Ca"), 'an LZH archive' => array("\x21\xA5-lh5-", "\x21\xA5-lh0-", "\x21\xA5-lhd-"), 'an ARJ archive' => array("\x60\xEA\x2A\x00\x1E\x0B\x01\x02\x10\x00\x02".str_repeat("\0", 40)),
  'a CPIO archive' => array('070701'.str_repeat('0', 104), '070702'.str_repeat('0000000A', 13), '070707'.str_repeat('0', 70), "\xC7\x71".str_repeat("\0", 18)."\x0B\x00\x00\x00\x05\x00letter.txt\0", "\x71\xC7".str_repeat("\0", 18)."\x00\x0B\x00\x00\x00\x05letter.txt\0"),
  'a tar archive of an old kind' => array(tarHeader(''), str_replace("\0 0", " \x000", tarHeader(''))));
// What begins a little like one of them, & what ScanCore opens or says it does not itself. None of it is for the pipeline to speak of.
$notNamed = array('', 'x', '7z is a program', 'Rar! it said', 'LZIP is another', "\xFD7zXZ", 'MSCF is short for it', '!<arch> is not one', 'MSWIM', "PK\x03\x04\x14", "\x1F\x8B\x08\x00", 'BZh91AY&SY', tarHeader('ustar'), tarHeader('ustar  '), substr_replace(tarHeader(''), 'x', 20, 1), substr(tarHeader(''), 0, 500), str_repeat("\0", 1024),
  ']'."\x00\x00 is not a size", "\x1F\x9D\x60", "\x1F\x9D\x08", "\x60\xEA\x2A\x00\x1E\x0B\x01\x02\x10\x00\x01".str_repeat("\0", 40), "\x60\xEA\xFF\xFF\x1E\x0B\x01\x02\x10\x00\x02".str_repeat("\0", 40), 'a -lhasa- word', 'an-lh-5- word', '0707010203', '070707123456 is a number', "\xC7\x71".str_repeat("\0", 30), "\xC7\x71".str_repeat("\0", 18)."\x0B\x00\x00\x00\x05\x00letter.txt.and.more", 'The conectix mark is not first here',
  str_repeat("\0", 32768).'CD001', str_repeat("\0", 65)."\x7F\x10\xDA\xBE", 'a conectix', str_repeat('x', 600).'conectix');
function scanOne($path) { global $scratchLocation; takeLog(); return asked(function () use ($path) { return \sk\scanWithScanCore(array($path)); }); }
if (count($namesArchives) < 2) check('5.36 the pipeline can tell an archive ScanCore cannot read inside', FALSE, 'The tree has no function for it, so ScanCore\'s silence is taken for a clean file.');
else {
  $LogIs = 'nothing';
  $kindsFolder = makeFolder(scratchPath('scancore/kinds'), 0755);
  $wrong = array();
  $samples = 0;
  foreach ($notOpened as $kind => $beginnings) foreach ($beginnings as $index => $contents) {
    $path = writeScratchFile($kindsFolder.'/named-'.$samples++.'.bin', $contents, 0644);
    list ($scanCompleted, $threatWasFound, $findings, $verdicts) = scanOne($path);
    $wanted = array('Verdict' => 'incomplete', 'Lines' => array('Incomplete: '.basename($path).' (ScanCore cannot read inside '.$kind.'; convert it to a zip & scan the zip)'));
    if ($scanCompleted !== TRUE or $threatWasFound !== FALSE or $findings !== $wanted['Lines'] or $verdicts !== array($path => $wanted)) $wrong[] = $kind.' '.$index.': '.json_encode($verdicts); }
  check('5.36 each of '.count($notOpened).' kinds of archive ScanCore cannot read inside is incomplete, whatever its name, & the one line about it says what it is & what to do', $wrong === array() && $samples > count($notOpened), implode(' | ', $wrong));
  $wrong = array();
  foreach ($notNamed as $index => $contents) {
    $path = writeScratchFile($kindsFolder.'/not-named-'.$index.'.7z', $contents, 0644);
    list ($scanCompleted, $threatWasFound, $findings, $verdicts) = scanOne($path);
    if ($scanCompleted !== TRUE or $findings !== array() or $verdicts !== array($path => array('Verdict' => 'clean', 'Lines' => array()))) $wrong[] = $index.': '.json_encode($verdicts); }
  check('5.37 what begins only a little like one, or is a kind ScanCore opens, is what ScanCore says of it', $wrong === array(), implode(' | ', $wrong));
  // What ScanCore does say of one is said too, & a threat is no less one. The stand-in names a file called paper.txt.
  $LogIs = 'plain file';
  $path = writeScratchFile(makeFolder(scratchPath('scancore/both'), 0755).'/paper.txt', "7z\xBC\xAF\x27\x1C\x00\x04", 0644);
  list ($scanCompleted, $threatWasFound, $findings, $verdicts) = scanOne($path);
  $wanted = array('Infected: paper.txt ( Eicar )', 'Incomplete: paper.txt (ScanCore cannot read inside a 7z archive; convert it to a zip & scan the zip)');
  check('5.38 one ScanCore finds infected is infected, & both are said of it', $threatWasFound === TRUE && $findings === $wanted && $verdicts === array($path => array('Verdict' => 'infected', 'Lines' => $wanted)), json_encode(array($threatWasFound, $findings, $verdicts)));
  // What an archive gave is scanned as one folder.
  $LogIs = 'nothing';
  $gave = makeFolder(scratchPath('scancore/gave'), 0755);
  foreach (array('a.txt' => 'text', 'b.7z' => "7z\xBC\xAF\x27\x1C\x00\x04", 'below/c.rar' => "Rar!\x1A\x07\x00", 'below/deeper/d.xz' => "\xFD7zXZ\x00\x00\x04", "below/odd\nname" => "MSCF\x00\x00\x00\x00") as $name => $contents) {
    makeFolder(dirname($gave.'/'.$name), 0755);
    writeScratchFile($gave.'/'.$name, $contents, 0644); }
  linkTo($kindsFolder, $gave.'/elsewhere');
  linkTo($kindsFolder.'/named-0.bin', $gave.'/one-elsewhere.bin');
  list ($scanCompleted, $threatWasFound, $findings, $verdicts) = scanOne($gave);
  $wanted = array();
  foreach (array('b.7z' => 'a 7z archive', 'below/c.rar' => 'a RAR archive', 'below/deeper/d.xz' => 'an xz file', "below/odd\nname" => 'a CAB archive') as $name => $kind) $wanted[] = 'Incomplete: gave/'.$name.' (ScanCore cannot read inside '.$kind.'; convert it to a zip & scan the zip)';
  check('5.39 each one in a folder that is scanned is named by where it is there, & no link there is followed', $scanCompleted === TRUE && $threatWasFound === FALSE && $findings === $wanted && $verdicts === array($gave => array('Verdict' => 'incomplete', 'Lines' => $wanted)), json_encode(array($findings, $verdicts)));
  for ($index = 0; $index < 120; $index++) writeScratchFile($gave.'/more-'.$index.'.7z', "7z\xBC\xAF\x27\x1C\x00\x04", 0644);
  list (, , $findings, $verdicts) = scanOne($gave);
  check('5.40 & no more than 100 of them are', count($findings) === 100 && count(field(field($verdicts, $gave), 'Lines')) === 100, (string)count($findings)); }
$EngineSettingNames = array();

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 6. What a pipeline copies into a folder of its own, for a tool to read. Each name there is one anything could know, so each is run with
// something that took the name just before the copy. No tool runs: each pipeline is told it has no sandbox or no gate.
$NamesCopied = array();
function takeNamesAsCopied($what, $markers) {
  global $NamesCopied;
  $NamesCopied = array();
  $take = function ($path) use ($what, $markers) {
    global $NamesCopied;
    clearstatcache();
    if ($what !== 'nothing' && !is_link($path) && !file_exists($path)) putAt($path, $what, $markers);
    $NamesCopied[] = $path; };
  setHooks(array('copy' => function ($arguments) use ($take) { $take($arguments[1]); }, 'copyFileWithoutFollowing' => function ($arguments) use ($take) { $take($arguments[1]); },
    'writeFileWithoutFollowing' => function ($arguments) use ($take) { $take($arguments[0]); })); }
$BootloadersDir = $tree.'/Resources/Bootloaders';
// The boot files are an application's own, & the Engine's Example ships none, so a tree without them is given one for each name read here. Each that
// the Archive pipeline pins is taken for what it pins for as long as it is as it was written, by its hash, & a file changed since is not.
$PinnedStandIns = array();
if (!is_dir($BootloadersDir)) {
  $BootloadersDir = makeFolder(scratchPath('bootloaders-made-up'), 0755);
  foreach (array('isolinux/isolinux.bin' => 'isolinux', 'isolinux/extra/ldlinux.c32' => '', 'blank_efi_2880.img' => 'blank_efi') as $bootName => $assetName) {
    makeFolder(dirname($BootloadersDir.'/'.$bootName), 0755);
    writeScratchFile($BootloadersDir.'/'.$bootName, 'A BOOT FILE, '.$bootName, 0644);
    if ($assetName !== '' && preg_match('/\''.$assetName.'\'\s*=> array\(\'asset\' => [^,]+,\s*\'hash\' => \'([0-9a-f]{64})\'\)/', (string)file_get_contents($archiveFile), $pinFound) === 1) $PinnedStandIns[hash_file('sha256', $BootloadersDir.'/'.$bootName)] = $pinFound[1]; } }
$StagedUpload = '';
foreach (array('pd', 'me', 'pv', 'ar') as $namespaceName) standInFor($namespaceName, array('copy', 'copyFileWithoutFollowing', 'writeFileWithoutFollowing'));
eval('namespace pd; function verifiedToolPath($toolName) { return \'/opt/stand-in/pdfunite\'; }');
eval('namespace pd; function verifyPageInput($fileName) { global $StagedUpload; return array(TRUE, $fileName, $StagedUpload); }');
eval('namespace pd; function runPageTool(...$asked) { return array(FALSE, \'\'); }');
eval('namespace pd; function removePageFolder($folderPath) { return TRUE; }');
eval('namespace me; function metadataDemuxers() { return array(); }');
eval('namespace me; function sandboxCommand(...$asked) { return array(FALSE, \'\'); }');
eval('namespace pv; function judgeInputAtGate(...$asked) { return array(\'refuse\', \'\', \'\'); }');
foreach (array('me', 'pv') as $namespaceName) foreach (array('cleanFiles', 'removeWorkFolder') as $cleaner) eval('namespace '.$namespaceName.'; function '.$cleaner.'(...$asked) { return TRUE; }');
foreach (array('pd', 'me', 'pv') as $namespaceName) liftFunctionsInto($namespaceName, $workFolderFile, array_values(array_diff($folderMakers, array('removeWorkFolder'))), array());
liftFunctionsInto('pd', $pdfFile, array('makePageFolder', 'mergePdfFiles'), array());
liftFunctionsInto('me', $metadataFile, array('stripOneFile'), array());
liftFunctionsInto('pv', $previewFile, array('previewOneModel'), array());
liftFunctionsInto('ar', $archiveFile, array_merge(definedIn($archiveFile, array('archiveBringsBootFile')), array('generateBootableIsoCommand')), array());
$copiers = array(
  'two PDFs to merge' => array(2, function () { \pd\mergePdfFiles(array('one.pdf', 'two.pdf'), 'joined'); }),
  'a file to strip' => array(1, function () { global $StagedUpload; \me\stripOneFile('mat2', $StagedUpload, 'pdf', 'copy.pdf'); }),
  'a model to draw' => array(1, function () { global $StagedUpload; \pv\previewOneModel('blender', $StagedUpload, 'stl', 'picture.jpg', 'jpg', 'cycles'); }),
  'the boot files of both kinds of image that are given ours' => array(5, function () { global $ConvertDir;
    foreach (array('iso_mbr-boot', 'iso_gpt-boot') as $kind) \ar\generateBootableIsoCommand($kind, $ConvertDir.'disc.'.$kind, makeFolder($ConvertDir.'.archive-0123/'.$kind, 0755), '/bin/true', FALSE); }));
$bootFiles = array('isolinux.bin' => '/isolinux/isolinux.bin', 'ldlinux.c32' => '/isolinux/extra/ldlinux.c32', 'iso_gpt-boot' => '/blank_efi_2880.img');
foreach (array_keys($copiers) as $caseNumber => $copied) foreach (array('nothing', 'link to a file', 'link to nothing') as $index => $what) {
  $caseName = 'copied-'.$caseNumber.'-'.$index;
  $markers = newMarkers($caseName);
  $ConvertDir = userFolderOf($caseName, FALSE).'/';
  newSessions($caseName);
  $StagedUpload = writeScratchFile(makeFolder(scratchPath($caseName.'/temp'), 0755).'/upload', 'THE UPLOAD', 0644);
  takeLog();
  takeNamesAsCopied($what, $markers);
  asked($copiers[$copied][1]);
  setHooks(array());
  $wrong = array();
  foreach ($NamesCopied as $path) {
    $wanted = ($caseNumber < 3 ? $StagedUpload : $BootloadersDir.$bootFiles[isset($bootFiles[basename($path)]) ? basename($path) : basename(dirname($path))]);
    if (!isPlainFile($path) or file_get_contents($path) !== file_get_contents($wanted)) $wrong[] = basename($path); }
  check('6.1 '.$copied.' '.($copiers[$copied][0] === 1 ? 'is' : 'are').' copied to a plain file each where '.($what === 'nothing' ? 'nothing has its name' : 'a '.$what.' took its name'), count($NamesCopied) === $copiers[$copied][0] && $wrong === array() && markersAreUntouched($markers), count($NamesCopied).' copied, wrong: '.implode(', ', $wrong)); }

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 7. Where each pipeline that is given a folder of its own works. Each is run from end to end, with a stand-in for its tool that leaves what
// the tool would in the folder its sandbox gives it to write in. As soon as the folder is made, what the session's own folder holds is looked at.
// A converter writes in that one, so no folder a pipeline works in, & none a sandbox is built around, is to be in it. Then each is run again with
// something else in the place of whatever folder the session's own does hold.
$SandboxAsked = array();
$ToolDoes = NULL;
// Makes a folder just like another, with every folder it holds, & a marker in each.
function likeFolder($folder, $twin) { global $MarkerText; makeFolder($twin, 0755); writeScratchFile($twin.'/kept.txt', $MarkerText, 0644); foreach (foldersIn($folder) as $name) likeFolder($folder.'/'.$name, $twin.'/'.$name); }
function everythingIn($folder) {
  $held = array();
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $path => $entry) $held[$path] = is_file($path) ? file_get_contents($path) : 'folder';
  ksort($held);
  return $held; }
// What is looked at, & done, once, as soon as a pipeline has its folder. A stand-in for the first thing each asks after that calls it.
function atTheMoment() {
  global $Moment, $ConvertDir;
  $Moment['Came']++;
  if ($Moment['Came'] > 1) return;
  $Moment['InSession'] = foldersIn(rtrim($ConvertDir, '/'));
  $Moment['Beside'] = foldersBeside();
  if ($Moment['Swap'] !== '') foreach ($Moment['InSession'] as $index => $name) {
    $twin = scratchPath('twins/'.$Moment['Swap'].'/'.$index);
    likeFolder($ConvertDir.$name, $twin);
    $Moment['Elsewhere'][$twin] = everythingIn($twin);
    setAside($ConvertDir.$name);
    linkTo($twin, $ConvertDir.$name); } }
$workers = array('wo' => $ocrFile, 'wp' => $pdfFile, 'wm' => $metadataFile, 'wv' => $previewFile, 'wa' => $archiveFile, 'wx' => $extractorFile, 'wi' => $identifyFile);
foreach (array_keys($workers) as $namespaceName) {
  eval('namespace '.$namespaceName.'; function verifiedToolPath($toolName) { return \'/bin/true\'; }');
  eval('namespace '.$namespaceName.'; function sandboxCommand($command, $inputPath, $outputPath, ...$asked) { global $SandboxAsked; $SandboxAsked[] = array((string)$inputPath, (string)$outputPath, (string)$command); return array(TRUE, $command); }');
  eval('namespace '.$namespaceName.'; function runPipelineCommand($command) { global $SandboxAsked, $ToolDoes; $asked = end($SandboxAsked); return array(\'\', (int)$ToolDoes($asked[0], $asked[1], $asked[2])); }');
  liftFunctionsInto($namespaceName, $workFolderFile, $folderMakers, array());
  sessionRulesFor($namespaceName);
  liftFunctionsInto($namespaceName, $placingFile, array('findFreeOutputName', 'placeSessionFile'), array('unlink', 'rename')); }
foreach (array('wo', 'wm', 'wv') as $namespaceName) eval('namespace '.$namespaceName.'; function copyFileWithoutFollowing(...$asked) { \atTheMoment(); return \copyFileWithoutFollowing(...$asked); }');
foreach (array('wa', 'wx') as $namespaceName) {
  eval('namespace '.$namespaceName.'; function extractionLimits() { return array(TRUE, 0, 0); }');
  eval('namespace '.$namespaceName.'; function describeByteCount($count) { return $count.\' bytes\'; }');
  eval('namespace '.$namespaceName.'; function extractArchiveContained($archive, $contents, ...$asked) { global $ArchiveHolds; \atTheMoment(); foreach ($ArchiveHolds as $name => $text) { @mkdir(dirname($contents.\'/\'.$name), 0755, TRUE); if (is_array($text)) { count($text) === 0 ? mkdir($contents.\'/\'.$name) : symlink($text[0], $contents.\'/\'.$name); continue; } file_put_contents($contents.\'/\'.$name, $text); if (basename($name) === \'isolinux.bin\') chmod($contents.\'/\'.$name, 0444); } return array(TRUE, \'\', 16, 1); }'); }
eval('namespace wa; function hash_file($algorithm, $path) { global $PinnedStandIns; $held = \hash_file($algorithm, $path); return isset($PinnedStandIns[$held]) ? $PinnedStandIns[$held] : $held; }');
// What the archive holds, each a file's text, a folder where it is an empty list, or a link to what a list names. A boot file in it is read only, as
// it is in one made of a disc.
$ArchiveHolds = array('inside.txt' => 'FROM THE ARCHIVE');
eval('namespace wo; function verifyFile($file, ...$asked) { global $StagedUpload, $ConvertDir; return array(TRUE, $StagedUpload, $ConvertDir.$file, \'png\', $ConvertDir.\'paper.txt\', \'paper.txt\'); }');
eval('namespace wo; function resolveConversionRuntime($profileName) { return array(TRUE, 60); }');
eval('namespace wo; function verifiedToolVerdict($toolName) { return array(\'\', \'\'); }');
eval('namespace wo; function verifyDocumentConversionEngine() { return array(FALSE, 0); }');
eval('namespace wp; function verifyPageInput($fileName) { global $StagedUpload; \atTheMoment(); return array(TRUE, $fileName, $StagedUpload); }');
eval('namespace wm; function metadataDemuxers() { return array(); }');
eval('namespace wv; function judgeInputAtGate($pipeline, $path, $extension) { return array(\'open\', $path, \'\'); }');
foreach (array('buildBlenderCommand', 'blenderSceneProgram', 'blenderPreviewProgram', 'blenderReason') as $functionName) eval('namespace wv; function '.$functionName.'(...$asked) { return \'as this check says\'; }');
eval('namespace wx; function verifyFile($file, ...$asked) { global $StagedUpload; return array(TRUE, $StagedUpload, \'\', \'zip\', \'\', \'\'); }');
eval('namespace wi; function verifyFile($file, ...$asked) { global $ConvertDir; \atTheMoment(); return array(TRUE, $ConvertDir.$file, $ConvertDir.$file, \'txt\', \'\', $file); }');
// Identify's tools were handed a folder to write in until HRConvert2 v4.5.1, & are handed none from then, because each only reads.
eval('namespace wi; function identifyOneFile($name, $path, ...$given) { sandboxCommand(\'file\', $path, count($given) > 1 ? $given[0].\'/output\' : \'\'); return array(TRUE, TRUE, array(\'Name\' => $name), FALSE); }');
liftFunctionsInto('wo', $ocrFile, definedIn($ocrFile, array('runOcrTool', 'readScanPages', 'runOcrOffice', 'ocrFiles')), array('unlink', 'rename'));
liftFunctionsInto('wp', $pdfFile, array('makePageFolder', 'removePageFolder', 'runPageTool', 'mergePdfFiles'), array());
liftFunctionsInto('wm', $metadataFile, array('stripOneFile'), array());
liftFunctionsInto('wv', $previewFile, array('previewOneModel'), array());
liftFunctionsInto('wa', $archiveFile, array_merge(definedIn($archiveFile, array('archiveBringsBootFile')), array('verifyIsoBootloaders', 'pruneEscapingLinks', 'generateBootableIsoCommand', 'convertArchives')), array('unlink', 'rename'));
liftFunctionsInto('wx', $extractorFile, array('collectExtractedFiles', 'extractSelection'), array('unlink', 'rename'));
liftFunctionsInto('wi', $identifyFile, array('identifyFiles'), array('rmdir'));
$DearchiveArray = array('zip');
$AllowBootableIsoImage = TRUE;
$UefiKinds = array('iso_gpt-boot-x86', 'iso_gpt-boot-x86-64', 'iso_gpt-boot-arm32', 'iso_gpt-boot-arm64');
$BootableIsoArray = array_merge(array('iso_mbr-boot', 'iso_gpt-boot'), $UefiKinds);
// What each is asked to do, what its tool does, & the file it gives. An archiver's tool names what is in the folder it was given, so a marker
// it was handed would be in what it makes. Identify gives a record & no file, & OpenSCAD's tool is Part 3's launcher.
$leaves = function ($name) { return function ($input, $output) use ($name) { file_put_contents(dirname($output).'/'.$name, 'THE RESULT'); return 0; }; };
$packs = function ($input, $output) { file_put_contents($output, 'PACKED '.implode(' ', array_diff(scandir($input), array('.', '..')))); return 0; };
$givenFolders = array(
  'OCR' => array('photo.png', $leaves('document.txt'), function () { return \wo\ocrFiles('photo.png', 'paper', 'txt', 0)[0]; }, 'paper.txt', 'THE RESULT'),
  'Scad' => array('part.scad', NULL, function () { global $ConvertDir; return \sd\convertSCAD($ConvertDir.'part.scad', $ConvertDir.'part.stl', 'stl')[0]; }, 'part.stl', "solid rendered\nTHE UPLOAD"),
  'PDF' => array('one.pdf', $leaves('merged.pdf'), function () { return \wp\mergePdfFiles(array('one.pdf', 'two.pdf'), 'joined')[0]; }, 'joined.pdf', 'THE RESULT'),
  'Metadata' => array('paper.pdf', $leaves('input.cleaned.pdf'), function () { global $StagedUpload; return \wm\stripOneFile('mat2', $StagedUpload, 'pdf', 'clean.pdf')[0]; }, 'clean.pdf', 'THE RESULT'),
  'Preview' => array('part.stl', $leaves('picture.jpg'), function () { global $StagedUpload; return \wv\previewOneModel('blender', $StagedUpload, 'stl', 'drawn.jpg', 'jpg', 'cycles')[0]; }, 'drawn.jpg', 'THE RESULT'),
  'Archive' => array('paper.zip', $packs, function () { global $StagedUpload, $ConvertDir; return \wa\convertArchives($StagedUpload, $ConvertDir.'paper.7z', '7z')[0]; }, 'paper.7z', 'PACKED inside.txt'),
  'Extractor' => array('paper.zip', NULL, function () { return \wx\extractSelection(array('paper.zip'), '', '', '')[0]; }, 'inside.txt', 'FROM THE ARCHIVE'),
  'Identify' => array('paper.txt', NULL, function () { return \wi\identifyFiles(array('paper.txt'), '', 'txt', FALSE)[2]['Records'] === array(array('Name' => 'paper.txt')); }, 'paper.txt', 'THE UPLOAD'));
function workOnce($pipelineName, $userOnOther, $swap) {
  global $givenFolders, $ConvertDir, $ScadTemp, $scadTempIsInSession, $StagedUpload, $Moment, $SandboxAsked, $ToolDoes, $renderCalls;
  list ($uploadName, $ToolDoes, $work, $resultName, $wanted) = $givenFolders[$pipelineName];
  $caseName = 'work-'.strtolower($pipelineName).'-'.(int)$userOnOther.($swap ? '-swap' : '');
  newSessions($caseName);
  $ConvertDir = userFolderOf($caseName, $userOnOther).'/';
  writeScratchFile($ConvertDir.$uploadName, 'THE UPLOAD', 0644);
  $ScadTemp = ($scadTempIsInSession && $pipelineName === 'Scad') ? makeFolder($ConvertDir.'ScadTemp', 0755) : '';
  $StagedUpload = writeScratchFile(makeFolder(scratchPath($caseName.'/temp'), 0755).'/'.$uploadName, 'THE UPLOAD', 0644);
  $Moment = array('Came' => 0, 'Swap' => ($swap ? $caseName : ''), 'InSession' => array(), 'Beside' => array(), 'Elsewhere' => array());
  $SandboxAsked = array();
  putenv('RENDER_PLAN=none');
  file_put_contents($renderCalls, '');
  takeLog();
  $succeeded = asked($work);
  clearstatcache();
  $result = isPlainFile($ConvertDir.$resultName) ? file_get_contents($ConvertDir.$resultName) : NULL;
  // Every folder a sandbox was built around, OpenSCAD's among them, which its launcher was told of.
  $around = array();
  foreach ($SandboxAsked as $asked) $around = array_merge($around, array(dirname($asked[0]), dirname($asked[1])));
  if (preg_match_all('# --bind (\S+) /work #', (string)file_get_contents($renderCalls), $bound) > 0) $around = array_merge($around, $bound[1]);
  $around = array_values(array_filter(array_unique($around), function ($folder) { global $ConvertDir; return strpos($folder.'/', $ConvertDir) === 0 && $folder.'/' !== $ConvertDir; }));
  $elsewhereIsUntouched = TRUE;
  foreach ($Moment['Elsewhere'] as $twin => $held) if (everythingIn($twin) !== $held) $elsewhereIsUntouched = FALSE;
  $markerCame = FALSE;
  foreach (array_diff(scandir($ConvertDir), array('.', '..')) as $name) if (is_link($ConvertDir.$name) or (isPlainFile($ConvertDir.$name) && strpos(file_get_contents($ConvertDir.$name), 'MARKER') !== FALSE)) $markerCame = TRUE;
  return array($succeeded === TRUE && $result === $wanted, $around, $elsewhereIsUntouched && !$markerCame, json_encode(array($result, $Moment['InSession'], $Moment['Beside'], $around, foldersIn(rtrim($ConvertDir, '/')))).' '.implode(' | ', array_slice(takeLog(), -4))); }
foreach (array_keys($givenFolders) as $pipelineName) {
  foreach ($wheres as $where => $userOnOther) {
    list ($resultIsRight, $around, $isUntouched, $said) = workOnce($pipelineName, $userOnOther, FALSE);
    check('7.1 the '.$pipelineName.' pipeline works in a folder beside the session\'s own, none it or a sandbox uses is in that one, & none is left, on '.$where, $resultIsRight && $Moment['Came'] > 0 && $Moment['InSession'] === array() && $around === array()
      && (($foldersAreGiven && $pipelineName === 'Identify') ? $Moment['Beside'] === array() : (count($Moment['Beside']) === 1 && preg_match('/^\.[a-z]+-[0-9a-f]{16}$/D', $Moment['Beside'][0]) === 1)) && foldersBeside() === array() && foldersIn(rtrim($ConvertDir, '/')) === array(), $said); }
  list ($resultIsRight, $around, $isUntouched, $said) = workOnce($pipelineName, FALSE, TRUE);
  check('7.2 & with something else in the place of whatever folder the session\'s own holds, nothing elsewhere is read, written or removed, & the result is right', $resultIsRight && $isUntouched, $pipelineName.' '.$said); }
// The folder itself, by the function that makes it.
standInFor('wf', array_merge(array('mkdir'), array('is_dir')));
liftFunctionsInto('wf', $workFolderFile, $folderMakers, array());
if ($foldersAreGiven) liftFunctionsInto('wf', $engineFile, array('makeToolFolder'), array());
$makerIsThere = function_exists('wf\\makeSessionWorkFolder');
foreach (array('is there', 'is not there', 'is taken away as the folder is made') as $index => $dayFolder) {
  newSessions('maker-'.$index);
  $day = $ConvertLoc.'/'.$SesHash;
  if ($index !== 1) makeFolder($day, 0755);
  $taken = 0;
  if ($index === 2) setHooks(array('mkdir' => function ($arguments) use ($day, &$taken) { if ($arguments[0] !== $day && $taken === 0) { $taken++; setAside($day); } return NULL; }));
  list ($wasMade, $path) = $makerIsThere ? asked(function () { return \wf\makeSessionWorkFolder('Two Words'); }) : array(FALSE, '');
  setHooks(array());
  clearstatcache();
  check('7.3 a folder is made beside the session\'s own, for its owner alone, where the day\'s folder '.$dayFolder, $wasMade === TRUE && preg_match('#^'.preg_quote($day, '#').'/\.twowords-[0-9a-f]{16}$#D', $path) === 1 && is_dir($path) && (fileperms($path) & 0777) === 0700
    && $taken === ($index === 2 ? 1 : 0) && \wf\removeWorkFolder($path) === TRUE && !file_exists($path) && is_dir($day), json_encode(array($wasMade, $path))); }

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 8. A bootable image. Mkisofs writes where the image begins into the boot file as it makes one, so both are to be where it may write, &
// says it failed in its exit status alone, beside whatever it had written. The two tools here do what each does, as a plan says. Mkisofs says
// nothing of a loader that is an empty file or a link, & makes an image that starts nothing, so none is to reach it.
$ImagePlan = '';
$BootFileSeen = $LoaderSeen = array();
$ToolDoes = NULL;
$imageTool = function ($input, $output, $command) {
  global $ImagePlan, $BootFileSeen, $LoaderSeen, $MarkerText, $ImageMarkers;
  // The sandbox gives a command the folders it was asked with, by finding both paths in it, so one that names another could write nothing.
  if (strpos($command, escapeshellarg($output)) === FALSE or strpos($command, escapeshellarg($input)) === FALSE) return 64;
  if (strpos($command, ' --uefi ') !== FALSE) { file_put_contents($output, ' & HYBRID', FILE_APPEND); return $ImagePlan === 'isohybrid fails' ? 1 : 0; }
  $bootFile = $input.'/isolinux/isolinux.bin';
  $BootFileSeen[] = array(dirname($input) === dirname($output), is_file($bootFile) ? (fileperms($bootFile) & 0200) !== 0 : NULL, is_file($bootFile) ? file_get_contents($bootFile) : NULL);
  // The UEFI loader the command names, by its path in the image, & what that is in the folder the image is made of.
  if (preg_match('/ -e \'([^\']+)\'/', $command, $named) === 1) $LoaderSeen[] = array($named[1], isPlainFile($input.'/'.$named[1]) ? file_get_contents($input.'/'.$named[1]) : NULL);
  if ($ImagePlan === 'a link') { symlink($ImageMarkers['File'], $output); return 0; }
  file_put_contents($output, $ImagePlan === 'mkisofs fails' ? 'PART OF' : 'AN IMAGE');
  return $ImagePlan === 'mkisofs fails' ? 30 : 0; };
// A case is not named after its kind, because the pipeline takes the kind out of the path it is given.
function imageOnce($caseName, $kind, $plan, $atName, $holds) {
  global $ConvertDir, $StagedUpload, $ToolDoes, $imageTool, $ImagePlan, $BootFileSeen, $LoaderSeen, $SandboxAsked, $ArchiveHolds, $ImageMarkers;
  newSessions($caseName);
  $ImageMarkers = newMarkers($caseName);
  $ConvertDir = userFolderOf($caseName, FALSE).'/';
  $StagedUpload = writeScratchFile(makeFolder(scratchPath($caseName.'/temp'), 0755).'/disc.zip', 'THE UPLOAD', 0644);
  if ($atName === 'file') writeScratchFile($ConvertDir.'paper.iso', 'WHAT WAS THERE', 0644);
  $ImagePlan = $plan;
  $ToolDoes = $imageTool;
  $ArchiveHolds = $holds;
  $BootFileSeen = $LoaderSeen = $SandboxAsked = array();
  takeLog();
  list ($succeeded, $failed, $path, $extension, $name) = asked(function () use ($kind) { global $StagedUpload, $ConvertDir; return \wa\convertArchives($StagedUpload, $ConvertDir.'paper.'.$kind, $kind); });
  clearstatcache();
  return array($succeeded, $failed, $name, isPlainFile($ConvertDir.$name) ? file_get_contents($ConvertDir.$name) : NULL, takeLog()); }
$own = array('readme.txt' => 'hello');
$bundled = (string)file_get_contents($BootloadersDir.'/isolinux/isolinux.bin');
foreach (array('iso_mbr-boot' => 'AN IMAGE', 'iso_gpt-boot' => 'AN IMAGE & HYBRID') as $kind => $wanted) {
  list ($succeeded, $failed, $name, $image, $log) = imageOnce('image-made-'.strlen($wanted), $kind, '', 'nothing', $own);
  check('8.1 an '.$kind.' image is made in the folder of what it is made of, which mkisofs may write in, & is placed as an iso', $succeeded === TRUE && $failed === FALSE && $name === 'paper.iso' && $image === $wanted && $BootFileSeen === array(array(TRUE, TRUE, $bundled)) && foldersBeside() === array()
    && array_values(array_diff(scandir($ConvertDir), array('.', '..'))) === array('paper.iso'), json_encode(array($succeeded, $name, $image, count($BootFileSeen))).' '.implode(' | ', array_slice($log, -3)));
  list ($succeeded, $failed, $name, $image, $log) = imageOnce('image-again-'.strlen($wanted), $kind, '', 'file', $own);
  check('8.2 & is given the next free name where that is taken', $succeeded === TRUE && $name === 'paper_1.iso' && $image === $wanted && file_get_contents($ConvertDir.'paper.iso') === 'WHAT WAS THERE', $kind.' '.json_encode(array($succeeded, $name, $image)).' '.implode(' | ', array_slice($log, -3))); }
foreach (array('iso_mbr-boot' => 13100, 'iso_gpt-boot' => 13100, 'iso' => 13002) as $kind => $errorNumber) {
  list ($succeeded, $failed, $name, $image, $log) = imageOnce('image-failed-'.strlen($kind).'-'.$errorNumber.'-'.substr_count($kind, 'g'), $kind, 'mkisofs fails', 'nothing', $own);
  check('8.3 where mkisofs fails part way through an '.$kind.' image, none is handed over & '.$errorNumber.' says so', $succeeded === FALSE && $failed === TRUE && errorsNumbered($log, $errorNumber) === 1 && array_diff(scandir($ConvertDir), array('.', '..')) === array(), json_encode(array($succeeded, $name, $image)).' '.implode(' | ', array_slice($log, -3))); }
list ($succeeded, $failed, $name, $image, $log) = imageOnce('image-unfinished', 'iso_gpt-boot', 'isohybrid fails', 'nothing', $own);
check('8.4 & none is where isohybrid fails on one', $succeeded === FALSE && $failed === TRUE && errorsNumbered($log, 13100) === 1 && array_diff(scandir($ConvertDir), array('.', '..')) === array(), json_encode(array($succeeded, $name, $image)).' '.implode(' | ', array_slice($log, -3)));
list ($succeeded, $failed, $name, $image, $log) = imageOnce('image-own', 'iso_mbr-boot', '', 'nothing', array('isolinux/isolinux.bin' => 'THE USER\'S OWN') + $own);
check('8.5 a boot file an archive holds as read only is kept, & is one mkisofs may write in', $succeeded === TRUE && $image === 'AN IMAGE' && $BootFileSeen === array(array(TRUE, TRUE, 'THE USER\'S OWN')), json_encode(array($succeeded, $image, $BootFileSeen)).' '.implode(' | ', array_slice($log, -3)));
list ($succeeded, $failed, $name, $image, $log) = imageOnce('image-link', 'iso_mbr-boot', 'a link', 'nothing', $own);
check('8.6 a link left as an image is not placed', $succeeded === FALSE && array_diff(scandir($ConvertDir), array('.', '..')) === array() && markersAreUntouched($ImageMarkers), json_encode(array($succeeded, $name, $image)).' '.implode(' | ', array_slice($log, -3)));
// A UEFI image starts from the loader the archive brings, because the application has none to give.
foreach ($UefiKinds as $kindNumber => $kind) {
  foreach (array('nothing' => array(), 'an empty file' => array('boot/grub/efi.img' => ''), 'a link' => array('elsewhere.img' => 'A LOADER', 'boot/grub/efi.img' => array('../../elsewhere.img')), 'a folder' => array('boot/grub/efi.img' => array())) as $brought => $loader) {
    list ($succeeded, $failed, $name, $image, $log) = imageOnce('uefi-none-'.$kindNumber.'-'.strlen($brought), $kind, '', 'nothing', $loader + $own);
    check('8.7 an '.$kind.' image is refused where the archive has '.$brought.' as its loader, & 13110 says so', $succeeded === FALSE && $failed === TRUE && errorsNumbered($log, 13110) === 1 && $SandboxAsked === array() && array_diff(scandir($ConvertDir), array('.', '..')) === array() && foldersBeside() === array(),
      json_encode(array($succeeded, $name, $image, count($SandboxAsked))).' '.implode(' | ', array_slice($log, -3))); }
  list ($succeeded, $failed, $name, $image, $log) = imageOnce('uefi-own-'.$kindNumber, $kind, '', 'nothing', array('boot/grub/efi.img' => 'A LOADER') + $own);
  check('8.8 & is made with the loader the archive brings', $succeeded === TRUE && $failed === FALSE && $name === 'paper.iso' && $image === 'AN IMAGE' && $LoaderSeen === array(array('boot/grub/efi.img', 'A LOADER')), json_encode(array($kind, $succeeded, $name, $image, $LoaderSeen)).' '.implode(' | ', array_slice($log, -3))); }
$blank = (string)file_get_contents($BootloadersDir.'/blank_efi_2880.img');
foreach (array('brings none' => array('efi.img', $blank, array()), 'brings one' => array('boot/grub/efi.img', 'A LOADER', array('boot/grub/efi.img' => 'A LOADER')), 'brings an empty file' => array('efi.img', $blank, array('boot/grub/efi.img' => ''))) as $brought => list ($path, $loader, $holds)) {
  list ($succeeded, $failed, $name, $image, $log) = imageOnce('hybrid-'.strlen($brought), 'iso_gpt-boot', '', 'nothing', $holds + $own);
  check('8.9 the UEFI half of a hybrid is '.($loader === $blank ? 'a blank image' : 'the archive\'s own loader').' where the archive '.$brought.', & its BIOS half is ours', $succeeded === TRUE && $failed === FALSE && $image === 'AN IMAGE & HYBRID' && $LoaderSeen === array(array($path, $loader)) && $BootFileSeen === array(array(TRUE, TRUE, $bundled)),
    json_encode(array($succeeded, $image, array_column($LoaderSeen, 0))).' '.implode(' | ', array_slice($log, -3))); }
foreach (array('an empty file' => '', 'a link' => array('../readme.txt')) as $brought => $bootFile) {
  list ($succeeded, $failed, $name, $image, $log) = imageOnce('bios-none-'.strlen($brought), 'iso_mbr-boot', '', 'nothing', array('isolinux/isolinux.bin' => $bootFile) + $own);
  check('8.10 an iso_mbr-boot image is given our boot file where the archive has '.$brought.' as its own', $succeeded === TRUE && $image === 'AN IMAGE' && $BootFileSeen === array(array(TRUE, TRUE, $bundled)), json_encode(array($succeeded, $image, count($BootFileSeen))).' '.implode(' | ', array_slice($log, -3))); }
// Our boot files are held to their pins, a hybrid's whether the archive brings a loader or not, because it is always given our isolinux.bin.
$realBootloaders = $BootloadersDir;
$BootloadersDir = makeFolder(scratchPath('bootloaders'), 0755);
writeScratchFile(makeFolder($BootloadersDir.'/isolinux', 0755).'/isolinux.bin', $bundled.'X', 0644);
writeScratchFile($BootloadersDir.'/blank_efi_2880.img', $blank, 0644);
foreach (array('brings none' => array(), 'brings a loader' => array('boot/grub/efi.img' => 'A LOADER')) as $brought => $holds) {
  list ($succeeded, $failed, $name, $image, $log) = imageOnce('pinned-'.strlen($brought), 'iso_gpt-boot', '', 'nothing', $holds + $own);
  check('8.11 a hybrid is refused where our boot file is not what its pin says, & 13105 says so, where the archive '.$brought, $succeeded === FALSE && errorsNumbered($log, 13105) === 1 && $SandboxAsked === array(), json_encode(array($succeeded, $name, $image)).' '.implode(' | ', array_slice($log, -3))); }
// An application that ships no boot files, as the Example & HRDyno ship none, makes each image that needs none of them, from v5.1.8, & no other.
// Until then it made none, whatever the archive brought, & 13106 said so. Purple_Team NCR-0070.
$bringsBoth = array('isolinux/isolinux.bin' => 'THE USER\'S OWN', 'boot/grub/efi.img' => 'A LOADER');
foreach (array('names a folder that is not there' => scratchPath('bootloaders-nowhere'), 'names no folder' => '') as $ownSays => $ownFolder) {
  $BootloadersDir = $ownFolder;
  $madeOf = $refusedOf = array();
  foreach (array_merge(array('iso_mbr-boot'), $UefiKinds) as $kindNumber => $kind) {
    list ($succeeded, $failed, $name, $image, $log) = imageOnce('without-'.strlen($ownSays).'-'.$kindNumber, $kind, '', 'nothing', $bringsBoth + $own);
    if ($succeeded !== TRUE or $failed !== FALSE or $name !== 'paper.iso' or $image !== 'AN IMAGE' or ($kindNumber === 0 && $BootFileSeen !== array(array(TRUE, TRUE, 'THE USER\'S OWN')))
      or ($kindNumber > 0 && $LoaderSeen !== array(array('boot/grub/efi.img', 'A LOADER')))) $madeOf[] = $kind.' '.json_encode(array($succeeded, $name, $image)).' '.implode(' | ', array_slice($log, -2)); }
  foreach (array(array('iso_mbr-boot', $own), array('iso_gpt-boot', $own), array('iso_gpt-boot', $bringsBoth + $own)) as $caseNumber => $refusedCase) {
    list ($succeeded, $failed, $name, $image, $log) = imageOnce('without-ours-'.strlen($ownSays).'-'.$caseNumber, $refusedCase[0], '', 'nothing', $refusedCase[1]);
    if ($succeeded !== FALSE or errorsNumbered($log, 13105) !== 1 or $SandboxAsked !== array() or array_diff(scandir($ConvertDir), array('.', '..')) !== array()) $refusedOf[] = $refusedCase[0].' '.json_encode(array($succeeded, $name)).' '.implode(' | ', array_slice($log, -2)); }
  check('8.12 an application that '.$ownSays.' of its own boot files makes each image whose archive brings what it starts from', $madeOf === array(), implode(' || ', $madeOf));
  check('8.13 & refuses each that needs a file of its own, which 13105 says', $refusedOf === array(), implode(' || ', $refusedOf)); }
$BootloadersDir = $realBootloaders;

// ------------------------------------------------------------------------------------------------------------------------------------
// Part 9. What PHP raised as any of it ran.
check('9.1 PHP raised nothing as any of this ran', $RaisedByPHP === array(), implode(' | ', array_slice($RaisedByPHP, 0, 3)));

finish('test_session_files');
