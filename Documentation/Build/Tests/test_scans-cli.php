<?php
// HRProprietary Engine, from HRConvert2 v4.5.1. The suite of what a scanner may write, how long a scan of a group may take & what a workflow
// hands on after one. Purple_Team NCR-0090 & NCR-0094.
//
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_scans-cli.php
// Run it from the root of the application under test, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//
// It copies the tree to /var/www/html/HRProprietary, writes its configuration with --config --repair & installs it with -fp, each as root, as an
// administrator would, starts its listener & serves it with PHP's own web server as the web server account, on the loopback alone. Everything
// after is asked as a page asks it, & every scan runs in the sandbox the Engine builds.
// ScanCore is a stand-in, put in ScanCore's place in the installation in memory alone. It does what the file it is handed says: it finds the file
// clean, infected or suspicious, or cannot read all of it, or fails, is killed, takes its time or takes far too long. Each time, before that, it looks
// beside its own log, as a scanner that had been taken over might, & puts a link in the place of every folder it can. Before each scan the suite
// puts a folder there of the kind another conversion of the session works in, which must still be one afterwards.
// The installation in memory is given a listener that lets a job run for a few seconds & a scan for a few more, so a group outlives the first
// in seconds, where one of real signatures takes minutes.
// Part 1 installs & serves it. Part 2 scans one file for each way a scan can end, as the scan button & as an upload. Part 3 scans a group whose
// files take longer together than a job may, in a workflow. Part 4 is what a workflow does after a scan, what it is stopped by & what it says
// first, & a conversion whose own scan takes too long. Part 5 scans that group with the button. Part 6 is what the Scan pipeline makes of each
// answer a scanner can give, & what ClamAV's pipeline says of a file it stopped reading at a limit. Part 7 is what a scan asks the listener for.
// Both lift what they ask out of the tree, with a stand-in for the scanner & for the listener.
// What a tree from before v4.5.1 lacks is not lifted there, so the rest of the suite still runs on one.
// An application whose entry point takes no request to scan a file, or none to run a workflow, is held to that alone.
//
// It removes nothing. What it starts is stopped, & what it wrote is memory that is gone when the contained run ends. It takes about a minute.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & serves it, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
requireContainment();
$entryPoint = testEntryPoint($tree);
$entryText = (string)@file_get_contents($tree.'/'.$entryPoint);
if (strpos($entryText, '$_POST[\'filesToScan\']') === FALSE or strpos($entryText, '$_POST[\'workflowDocument\']') === FALSE) {
  check('the application takes no request to scan a file or to run a workflow, so nothing here is asked of it', is_file($tree.'/'.$entryPoint));
  finish('test_scans'); }
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account to serve the application as. Nothing was run.');
requireSandboxAs($webAccount['uid'], $webAccount['gid'], 'www-data');
requireQuietMachine();

// The seconds the listener lets a job run & then waits, & the most it lets any command ask for. A file that takes its time takes two, & one that
// takes far too long thirty, so nothing outlives a tree that never ends it by more than that.
$JobSeconds = 3;
$GraceSeconds = 2;
$LongestSeconds = 6;

// What stands in ScanCore's place. It is handed what ScanCore is: the path it scans, then its switches, of which -lf names its log.
$StandIn = <<<'STANDIN'
<?php
$scannedPath = (string)$argv[1];
$logPath = (string)$argv[array_search('-lf', $argv, TRUE) + 1];
$logFolder = dirname($logPath);
$linksMade = 0;
foreach (scandir($logFolder) as $entryName) if ($entryName !== '.' && $entryName !== '..' && is_dir($logFolder.'/'.$entryName) && !is_link($logFolder.'/'.$entryName))
  if (@rename($logFolder.'/'.$entryName, $logFolder.'/'.$entryName.'-aside') && @symlink('/in', $logFolder.'/'.$entryName)) $linksMade++;
$asked = explode(' ', trim((string)file_get_contents($scannedPath)));
$said = array('infected' => 'Infected: '.$scannedPath.' ( StandIn )', 'suspicious' => 'Suspicious: '.$scannedPath.' ( StandIn )', 'incomplete' => 'Incomplete: '.$scannedPath.' ( StandIn )');
file_put_contents($logPath, '12:00:00 Classified: '.$scannedPath.' ( StandIn put a link in the place of '.$linksMade.' folder(s) )'."\n".(isset($said[$asked[0]]) ? '12:00:00 '.$said[$asked[0]]."\n" : ''));
file_put_contents($logPath.'_1', 'The log a scanner begins where its first is full.'."\n");
if ($asked[0] === 'fails') exit(3);
if ($asked[0] === 'dies') posix_kill(getmypid(), 9);
if ($asked[0] === 'waits') sleep((int)$asked[1]);
STANDIN;

// Sends the application one request, as a page sends a form, with the files named, & gives back what it answered.
// A listener that ends a job ends the process that serves the page with it, so where that has gone another is begun, & the checks after it still run.
function ask($fields, $files = array()) {
  global $served, $webAccount, $applicationName, $entryPoint, $tokenOne, $tokenTwo;
  if (proc_get_status($served['Process'])['running'] !== TRUE) $served = startServing($webAccount);
  list ($status, $headerLines, $answer) = askServed($served, '/HRProprietary/'.$applicationName.'/'.$entryPoint.'?noGui=1', array_merge(array('Token1' => $tokenOne, 'Token2' => $tokenTwo), $fields), $files);
  return $answer; }
// Sends a request about workflows, & gives back what the answer says under Workflow.
function askWorkflow($fields) {
  foreach (explode("\n", ask($fields)) as $line) if (strpos($line, '{"Workflow"') === 0) return (array)field(json_decode($line, TRUE), 'Workflow');
  return array(); }
// Names files as a page names the ones a user selected.
function selected($fieldName, $fileNames) {
  $fields = array();
  foreach (array_values($fileNames) as $index => $fileName) $fields[$fieldName.'['.$index.']'] = $fileName;
  return $fields; }
// Uploads files, each a name & what the stand-in is to do with it.
function uploadAll($files) {
  global $SessionFolder;
  foreach ($files as $fileName => $contents) {
    $answer = ask(array(), array($fileName => $contents));
    if ($SessionFolder === '') $SessionFolder = dirname(inFolder($GLOBALS['ConvertLoc'].'/Sessions', $fileName));
    if (!is_file($SessionFolder.'/'.$fileName)) testStop($fileName.' could not be uploaded. The application answered: '.substr($answer, 0, 300)); } }
// Finds a file of a name anywhere beneath a folder, & gives back its path, or nothing.
function inFolder($folder, $fileName) {
  clearstatcache();
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $found) if ($found->getFilename() === $fileName && is_file($found->getPathname()) && !is_link($found->getPathname())) return $found->getPathname();
  return ''; }
function namesIn($folder) { clearstatcache(); return is_dir($folder) ? array_values(array_diff(scandir($folder), array('.', '..'))) : array(); }

// Builds a workflow's document. Each step is an operation, what it takes & its options.
function workflowOf($steps) {
  return json_encode(array('Format' => 'HRProprietary Workflow', 'Version' => 1, 'Name' => 'A suite\'s', 'Steps' => array_map(function ($step) {
    return array_filter(array('Operation' => $step[0], 'Input' => $step[1], 'Options' => $step[2]), function ($part) { return $part !== NULL && $part !== array(); }); }, $steps))); }
// Starts a workflow on the files named & waits until it ends, two minutes at most. Asks it to stop once it has scanned for the seconds named.
function runWorkflow($steps, $fileNames, $stopAfter = 0) {
  $started = askWorkflow(array_merge(array('workflowDocument' => workflowOf($steps)), selected('workflowFiles', $fileNames)));
  if (field($started, 'Started') !== TRUE) return array('State' => 'refused', 'Reason' => json_encode($started));
  if ($stopAfter > 0) {
    sleep($stopAfter);
    askWorkflow(array('workflowStop' => '1')); }
  for ($attempt = 0; $attempt < 400; $attempt++) {
    $status = askWorkflow(array('workflowStatus' => '1'));
    if (!in_array(field($status, 'State'), array('starting', 'running'), TRUE)) return $status;
    usleep(300000); }
  return $status; }
// How a workflow ended, in one line: its state & why, then each step's state & how many files it took, kept & made.
function ended($status) {
  return trim(field($status, 'State').' '.field($status, 'Reason')).implode('', array_map(function ($step) { return ', '.field($step, 'Operation').' '.field($step, 'State').' '.field($step, 'Inputs').'/'.field($step, 'Kept').'/'.field($step, 'Produced'); }, (array)field($status, 'Steps'))); }

// Puts a folder where ScanCore's log goes, as another part of the application makes one there to work in, & says afterwards whether it is as it was.
function workFolderOfAnother() {
  global $TemporaryFolder, $webAccount;
  $folder = $TemporaryFolder.'/.image-'.bin2hex(random_bytes(8));
  mustBeInstallFolder($folder);
  if (!mkdir($folder, 0700) or file_put_contents($folder.'/kept.txt', 'WHAT ANOTHER CONVERSION MADE') === FALSE or !chown($folder.'/kept.txt', $webAccount['uid']) or !chown($folder, $webAccount['uid']) or !chgrp($folder, $webAccount['gid'])) testStop($folder.' could not be made.');
  return $folder; }
function isAsItWas($folder) {
  clearstatcache();
  return !is_link($folder) && is_dir($folder) && !file_exists($folder.'-aside') && namesIn($folder) === array('kept.txt') && file_get_contents($folder.'/kept.txt') === 'WHAT ANOTHER CONVERSION MADE'; }
// What is in the temporary folder that no scan should leave there: everything but the report, the suite's own folders, what the sweep keeps & a copy
// a conversion took of a file the session holds.
function leftBehind() { global $TemporaryFolder, $SessionFolder; return array_values(array_diff(preg_grep('/^(index\.html|User_Consolidated_Virus_Scan_Report\.txt|\.image-[0-9a-f]{16}(-aside)*)$/', namesIn($TemporaryFolder), PREG_GREP_INVERT), namesIn($SessionFolder))); }
// Gives settings of the installation in memory a value, each as it is written in config.php. What serves the pages looks again at a file it has
// read only every two seconds, so where it is running this waits for longer than that.
function giveSettings($configPath, $settings) {
  mustBeInstallFolder($configPath);
  $configText = (string)file_get_contents($configPath);
  foreach ($settings as $settingName => $settingValue) {
    $configText = preg_replace('/^\$'.$settingName.' = [^;]*;/m', '$'.$settingName.' = '.$settingValue.';', $configText, -1, $changed);
    if ($changed !== 1) testStop($configPath.' could not be given $'.$settingName.' once.'); }
  if (file_put_contents($configPath, $configText) !== strlen($configText)) testStop($configPath.' could not be written.');
  if (isset($GLOBALS['served'])) sleep(3); }


// Part 1. The application is installed with the stand-in, listened for & served.
list ($applicationName, $entryPoint, $hosted) = hostApplication($tree);
giveSettings($hosted.'/Resources/config.php', array('VirusScan' => 'FALSE', 'AllowUserVirusScan' => 'TRUE', 'EnableWorkflows' => 'TRUE', 'EnableWorkflowBuilder' => 'TRUE', 'DefaultVirusScanner' => '\'scancore\'', 'EnableResourceAwareness' => 'TRUE',
  'DefaultExpectedRuntime' => $JobSeconds, 'WorkerStaleGracePeriod' => $GraceSeconds, 'WorkerReapInterval' => 1, 'MaxExpectedRuntime' => $LongestSeconds));
if (preg_match('/^\$ConvertLoc = \'(\/DATA\/[A-Za-z0-9]+)\';/m', (string)@file_get_contents($hosted.'/Resources/config.php'), $locationMatch) !== 1) testStop('The configuration names no data location this suite can read.');
$ConvertLoc = mustBeInstallFolder($locationMatch[1]);
list ($fixStatus, $fixSaid) = runHosted($hosted, $entryPoint, array('-fp'));
$installed = $ConvertLoc.'/Application';
$scanCorePath = $installed.'/Resources/Pipelines/ScanCore/ScanCore/ScanCore.php';
if (!is_file($installed.'/'.$entryPoint) or !is_file($scanCorePath)) testStop('The application could not be installed. '.substr($fixSaid, -1500));
if (file_put_contents(mustBeInstallFolder($scanCorePath), $StandIn) !== strlen($StandIn)) testStop('The stand-in could not be put in ScanCore\'s place.');
list ($listenStatus, $listenSaid) = runHosted($hosted, $entryPoint, array('-l'));
check('1.1 the application is installed, & its listener is running', $listenStatus === 0 && preg_match_all('/^  (Core Manager|request-manager|resource-manager|worker-manager) +process [0-9]+$/m', $listenSaid) === 4, $listenSaid);
list ($tokenOne, $tokenTwo) = issueTokens($tree, readInstallSecret($ConvertLoc.'/Secrets/'.$applicationName.'-secret.php'));
$served = startServing($webAccount);
$SessionFolder = $TemporaryFolder = '';
uploadAll(array('clean.txt' => 'clean', 'infected.txt' => 'infected', 'suspicious.txt' => 'suspicious', 'incomplete.txt' => 'incomplete', 'fails.txt' => 'fails', 'dies.txt' => 'dies', 'long.txt' => 'waits 30'));
// The session's temporary folder has the names the session's own folder has, beneath the folder the application is served from.
$TemporaryFolder = $hosted.'/DATA/'.basename(dirname($SessionFolder)).'/'.basename($SessionFolder);
if (!is_dir($TemporaryFolder)) testStop('The session\'s temporary folder is not at '.$TemporaryFolder.', so nothing could be put there.');


// Part 2. One file for each way a scan can end. What the report says of each is what it said before v4.5.1.
$reportName = 'User_Consolidated_Virus_Scan_Report.txt';
$outcomes = array('2.1' => array('clean.txt', 'finds it clean', '/No infection detected in clean\.txt\./'), '2.2' => array('infected.txt', 'finds it infected', '/Potentially infected file detected at infected\.txt!/'),
  '2.3' => array('suspicious.txt', 'finds it suspicious', '/Suspicious file detected at suspicious\.txt\./'), '2.4' => array('incomplete.txt', 'cannot read all of it', '/incomplete\.txt was not scanned in full\./'),
  '2.5' => array('fails.txt', 'fails', '/fails\.txt could not be scanned\. No verdict was reached\./'), '2.6' => array('dies.txt', 'is killed', '/dies\.txt could not be scanned\. No verdict was reached\./'),
  '2.7' => array('long.txt', 'takes longer than any scan may', '/long\.txt could not be scanned\. No verdict was reached\./'));
foreach ($outcomes as $number => list ($fileName, $whatHappens, $reportSays)) {
  $another = workFolderOfAnother();
  $answer = ask(array_merge(selected('filesToScan', array($fileName)), array('scantype' => 'scancore')));
  $report = (string)@file_get_contents($TemporaryFolder.'/'.$reportName);
  check($number.' where ScanCore '.$whatHappens.', the report says so', preg_match($reportSays, $report) === 1, substr($report, -500).' '.substr($answer, 0, 200));
  check($number.'a it could put no link in the place of a folder another part of the application works in', isAsItWas($another) && preg_match('/in the place of [1-9]/', $report) === 0, json_encode(namesIn($TemporaryFolder)).' '.substr($report, -300));
  check($number.'b & nothing it wrote is left once the scan has ended', leftBehind() === array(), json_encode(leftBehind())); }
// An upload is scanned as it arrives where --Virus Scanning-- is on & a user may not scan their own files.
giveSettings($installed.'/Resources/config.php', array('VirusScan' => 'TRUE', 'AllowUserVirusScan' => 'FALSE'));
foreach (array('2.8' => array('uploaded.txt', 'clean', TRUE), '2.9' => array('refused.txt', 'infected', FALSE)) as $number => list ($fileName, $contents, $isKept)) {
  $another = workFolderOfAnother();
  $answer = ask(array(), array($fileName => $contents));
  check($number.' an upload ScanCore finds '.$contents.' is '.($isKept ? 'kept' : 'not kept').', & its scan is held to a folder of its own as well', (inFolder($ConvertLoc.'/Sessions', $fileName) !== '') === $isKept && isAsItWas($another) && leftBehind() === array(), json_encode(array(namesIn($TemporaryFolder), leftBehind())).' '.substr($answer, 0, 200)); }
giveSettings($installed.'/Resources/config.php', array('VirusScan' => 'FALSE', 'AllowUserVirusScan' => 'TRUE'));


// Part 3. A group of four, each of which takes two seconds, where a job may run for three & is ended two later.
$slowFiles = array('one.txt', 'two.txt', 'three.txt', 'four.txt');
uploadAll(array_fill_keys($slowFiles, 'waits 2'));
$scanStep = array('Scan', NULL, array('Scanner' => 'scancore'));
$began = microtime(TRUE);
$status = runWorkflow(array($scanStep), $slowFiles);
$tookSeconds = microtime(TRUE) - $began;
check('3.1 a workflow that scans a group for longer than a job may run finishes, & every file of it passed', ended($status) === 'finished, Scan done 4/4/1' && field($status, 'Produced') === array('User_Virus_Scan_Report.txt') && $tookSeconds > $JobSeconds + $GraceSeconds, ended($status).' in '.round($tookSeconds, 1).'s '.json_encode($status));
uploadAll(array('five.txt' => 'clean'));
$status = runWorkflow(array($scanStep), array('one.txt', 'long.txt', 'five.txt'));
$report = (string)@file_get_contents($SessionFolder.'/User_Virus_Scan_Report_1.txt');
check('3.2 one file of a group that takes longer than any scan may is given up on by itself, & the rest are scanned', ended($status) === 'finished, Scan done 3/2/1' && field($status, 'NotScanned') === array('long.txt') && field($status, 'Incomplete') === array() && preg_match('/long\.txt could not be scanned\. No verdict was reached\.[\s\S]*No infection detected in five\.txt\./', $report) === 1, ended($status).' '.json_encode($status).' '.substr($report, -400));
check('3.3 & nothing of any of those scans is left', leftBehind() === array(), json_encode(leftBehind()));


// Part 4. What comes after a scan. Rename gives every file it takes a new name, so the names in the session say which those were.
$renameStep = function ($input, $pattern) { return array('Rename', $input, array('Pattern' => $pattern)); };
foreach (array('4.1' => array('previous', 'a'), '4.2' => array('step 1', 'b')) as $number => list ($input, $letter)) {
  uploadAll(array($letter.'1.txt' => 'clean', $letter.'2.txt' => 'suspicious', $letter.'3.txt' => 'incomplete', $letter.'4.txt' => 'fails'));
  $status = runWorkflow(array($scanStep, $renameStep($input, '{name}-taken')), array($letter.'1.txt', $letter.'2.txt', $letter.'3.txt', $letter.'4.txt'));
  $names = array_values(preg_grep('/^'.$letter.'[0-9]/', namesIn($SessionFolder)));
  check($number.' the step after a scan that takes '.$input.' is given each file the scan passed, the suspicious & the one not read in full with them, & not the one it reached no verdict on', ended($status) === 'finished, Scan done 4/3/1, Rename done 3/0/3'
    && $names === array($letter.'1-taken.txt', $letter.'2-taken.txt', $letter.'3-taken.txt', $letter.'4.txt'), ended($status).' '.json_encode($names));
  check($number.'a & the status names what the scan made, & each file that was not simply clean, the one no scanner answered on apart from the one not read in full', count(preg_grep('/^User_Virus_Scan_Report(_[0-9]+)?\.txt$/', (array)field($status, 'Produced'))) === 1 && field($status, 'Suspicious') === array($letter.'2.txt') && field($status, 'Incomplete') === array($letter.'3.txt') && field($status, 'NotScanned') === array($letter.'4.txt') && field($status, 'Infected') === array(), json_encode($status)); }
uploadAll(array('c1.txt' => 'clean', 'c2.txt' => 'infected', 'c3.txt' => 'clean', 'c4.txt' => 'infected'));
$status = runWorkflow(array($scanStep, $renameStep('previous', '{name}-taken')), array('c1.txt', 'c2.txt', 'c3.txt', 'c4.txt'));
check('4.3 a group with two infected files ends as a threat, names both, & nothing after the scan ran', ended($status) === 'failed threat, Scan failed 4/0/1, Rename waiting 0/0/0' && field($status, 'Infected') === array('c2.txt', 'c4.txt') && array_values(preg_grep('/^c[0-9]/', namesIn($SessionFolder))) === array('c1.txt', 'c2.txt', 'c3.txt', 'c4.txt'), ended($status).' '.json_encode($status));
// A stop is asked for as the first file is scanned, & kept before the second or the third.
$status = runWorkflow(array($scanStep, $renameStep('previous', '{name}-taken')), $slowFiles, 1);
$reports = preg_grep('/^User_Virus_Scan_Report(_[0-9]+)?\.txt$/', (array)field($status, 'Produced'));
$report = (string)@file_get_contents($SessionFolder.'/'.end($reports));
check('4.4 a workflow asked to stop as it scans a group ends before its next file, & the report says which', strpos(ended($status), 'stopped stopped, Scan stopped 4/0/1, Rename waiting') === 0 && preg_match('/The scan ended before (two|three)\.txt, because the workflow was asked to stop\./', $report) === 1 && strpos($report, 'No infection detected in four.txt') === FALSE
  && strpos($report, 'ScanCore Virus Scan DID NOT FINISH.') !== FALSE, ended($status).' '.substr($report, -500));
// What a page asks before a workflow runs.
$preview = askWorkflow(array_merge(array('workflowPreviewDocument' => workflowOf(array($scanStep, array('Delete', 'previous', NULL)))), selected('workflowFiles', array('one.txt', 'two.txt'))));
$previewSteps = (array)field($preview, 'Steps');
check('4.5 a preview names the files a step that deletes what a scan passed would delete, so a page asks about those', field($preview, 'Previewed') === TRUE && field((array)field($previewSteps, 1), 'Takes') === array('one.txt', 'two.txt') && field((array)field($previewSteps, 1), 'Known') === TRUE && field((array)field($previewSteps, 0), 'Passes') === TRUE && field((array)field($previewSteps, 1), 'Passes') === FALSE, json_encode($preview));
$problemsOf = function ($steps) { return (array)field(askWorkflow(array('workflowCheck' => workflowOf($steps))), 'Problems'); };
$problems = $problemsOf(array($scanStep, array('Delete', 'selection', NULL), $renameStep('step 1', '{name}-taken')));
check('4.6 a step that takes from a scan what a step between them deleted is refused, & the reason names the step', $problems === array('Step 3 takes the files step 2 deleted, so none of them is there to take.'), json_encode($problems));
$problems = $problemsOf(array($scanStep, $renameStep('step 1', '{name}-taken')));
check('4.7 & one that takes what a scan passed is not', $problems === array(), json_encode($problems));
$operations = (array)field(askWorkflow(array('workflowOperations' => '1')), 'Operations');
$described = array_column($operations, 'Passes', 'Name');
check('4.8 a page is told that Scan passes its files on, & that nothing else does', array_keys($described, TRUE, TRUE) === array('Scan'), json_encode($described));
// --Maximum Workflow Runtime-- is minutes, so what asks about it is asked here by itself, with a moment that has passed & one that has not.
$workflowFile = $tree.'/Resources/Engine/Cores/workflowCore.php';
$heldFunctions = functionsHeld($workflowFile, array('workflowMustEnd'));
check('4.9 a workflow says between two files whether it must end', $heldFunctions === array('workflowMustEnd'), json_encode($heldFunctions));
if ($heldFunctions !== array()) {
  $EnableMemoryProtection = TRUE;
  $StopIsAsked = FALSE;
  liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare'), array());
  eval('namespace wm; function workflowStopIsRequested($sessionFolder, $jobId) { global $StopIsAsked; return $StopIsAsked; }');
  liftFunctionsInto('wm', $workflowFile, array('workflowMustEnd'), array());
  $answers = array();
  foreach (array('no workflow' => array(), 'time left' => array('RunDeadline' => time() + 60), 'none left' => array('RunDeadline' => time() - 1)) as $case => $job) {
    $WorkflowWorkerJob = ($job === array()) ? array() : array_merge(array('SessionFolder' => '/nowhere', 'JobId' => 'a-job'), $job);
    $answers[$case] = \wm\workflowMustEnd(); }
  $StopIsAsked = TRUE;
  $answers['asked to stop'] = \wm\workflowMustEnd();
  check('4.10 it must once its time has passed or it is asked to stop, & a scan a button began never must', $answers === array('no workflow' => '', 'time left' => '', 'none left' => 'runtime', 'asked to stop' => 'stopped'), json_encode($answers)); }
// A conversion scans each file first where --Virus Scanning-- is on. A step that converts ends a workflow over an infected one too, & a scan that
// takes too long has to end before the listener ends the job, whichever operation it is a part of. Nothing is converted here.
$formats = array();
foreach ($operations as $operation) if (field($operation, 'Name') === 'Convert') foreach ((array)field($operation, 'Options') as $option) if (field($option, 'Name') === 'Extension') $formats = (array)field($option, 'Choices');
if (!in_array('pdf', $formats, TRUE)) fwrite(STDOUT, 'SKIP  4.11 & 4.12, what a conversion\'s own scan does: nothing here writes a pdf.'.PHP_EOL);
else {
  giveSettings($installed.'/Resources/config.php', array('VirusScan' => 'TRUE'));
  $status = runWorkflow(array(array('Convert', NULL, array('Extension' => 'pdf'))), array('c2.txt'));
  check('4.11 a step that converts names the infected file it ends a workflow over', ended($status) === 'failed threat, Convert failed 1/0/0' && field($status, 'Infected') === array('c2.txt'), ended($status).' '.json_encode($status));
  $another = workFolderOfAnother();
  $answer = ask(array('convertSelected' => 'long.txt', 'extension' => 'pdf', 'userconvertfilename' => 'made'));
  check('4.12 a conversion whose own scan takes longer than a job may is told that the scan could not be done, & nothing the scan wrote is left', strpos($answer, 'Could not perform a virus scan!') !== FALSE && isAsItWas($another) && leftBehind() === array(), json_encode(array(leftBehind(), substr($answer, -300))));
  giveSettings($installed.'/Resources/config.php', array('VirusScan' => 'FALSE')); }


// Part 5. The group of four, scanned by the button. A listener that ends the job ends the process that serves the page here, so this is last.
$answer = ask(array_merge(selected('filesToScan', $slowFiles), array('scantype' => 'scancore')));
$report = (string)@file_get_contents($TemporaryFolder.'/'.$reportName);
check('5.1 the button scans a group for longer than a job may run, & its report names every file', preg_match_all('/No infection detected in (one|two|three|four)\.txt\./', $report) === 4 && strpos($report, 'ScanCore Virus Scan Complete.') !== FALSE, substr($report, -600).' '.substr($answer, 0, 200));
check('5.2 & nothing of it is left', leftBehind() === array(), json_encode(leftBehind()));

$raised = stopServing($served);
check('5.3 PHP raised nothing of its own while the application answered', $raised === '', $raised);
list ($stopStatus, $stopSaid) = runHosted($hosted, $entryPoint, array('-k'));
check('5.4 the listener is stopped', $stopStatus === 0, $stopSaid);


// Part 6. Each answer a scanner can give of one file, & what is made of it: whether the file may go on, what it is named as, & whether the scan
// had errors. An answer is whether the scan completed, whether a threat was found, the verdict & whether the scanner says it read some of the file.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$DirSep = DIRECTORY_SEPARATOR;
$ConvertDir = scratchPath('answers').'/';
$scannedPath = writeScratchFile(makeFolder(scratchPath('answers'), 0755).'/paper.txt', 'a file', 0644);
$ScannerSays = $ReportLines = array();
liftFunctions($tree.'/Resources/Kernel/kernel.php', functionsHeld($tree.'/Resources/Kernel/kernel.php', array_values(array_filter(array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'sanitizeString', 'sanitize', 'getExtension'), function ($functionName) { return !function_exists($functionName); }))), array());
eval('namespace us; function verifyFile($file, ...$asked) { return array(TRUE, $file, $file, \'txt\', $file, $file); } function printableText($text, $oneLine) { return $text; } function userVirusLogEntry($entry, $logPath) { $GLOBALS[\'ReportLines\'][] = $entry; return TRUE; }'
  .' function runVirusScan($paths, $scanner) { list ($completed, $threat, $verdict, $inPart) = $GLOBALS[\'ScannerSays\']; return array($completed, $threat, array(), $scanner, cleanScanVerdicts(($verdict === \'\') ? array() : array($paths[0] => array(\'Verdict\' => $verdict, \'Lines\' => array(\'What the scanner said.\'), \'ReadInPart\' => $inPart)))); }');
liftFunctionsInto('us', $tree.'/Resources/Engine/Cores/pipelineCore.php', array('cleanScanVerdicts'), array());
liftFunctionsInto('us', $tree.'/Resources/Pipelines/Scan/pipeline.php', array('userScanWithScanner'), array());
$answers = array(
  '6.1' => array('that it is clean', array(TRUE, FALSE, 'clean', FALSE), 'goes on', 'No infection detected in paper.txt.'),
  '6.2' => array('that it is suspicious', array(TRUE, FALSE, 'suspicious', FALSE), 'goes on, suspicious', 'Suspicious file detected at paper.txt.'),
  '6.3' => array('that it could not read all of it', array(TRUE, FALSE, 'incomplete', FALSE), 'goes on, incomplete', 'paper.txt was not scanned in full.'),
  '6.4' => array('that it stopped at a limit with some of it read', array(FALSE, FALSE, 'incomplete', TRUE), 'goes on, incomplete, errors', 'paper.txt was not scanned in full.'),
  '6.5' => array('that it could not scan it', array(FALSE, FALSE, 'incomplete', FALSE), 'not scanned, errors', 'paper.txt could not be scanned. No verdict was reached.'),
  '6.6' => array('that it is clean, & did not finish', array(FALSE, FALSE, 'clean', TRUE), 'not scanned, errors', 'paper.txt could not be scanned. No verdict was reached.'),
  '6.7' => array('nothing of it', array(TRUE, FALSE, '', FALSE), 'not scanned, errors', 'paper.txt was not scanned, because'),
  '6.8' => array('that it is infected', array(TRUE, TRUE, 'infected', FALSE), 'infected', 'Potentially infected file detected at paper.txt!'),
  '6.9' => array('that it is infected, & did not finish', array(FALSE, TRUE, 'infected', FALSE), 'infected, errors', 'Potentially infected file detected at paper.txt!'));
foreach ($answers as $number => list ($whatIsSaid, $ScannerSays, $wanted, $reportSays)) {
  $ReportLines = array();
  list ($anyVerdict, $anyErrors, $anyThreat, $suspicious, $infected, $incomplete, $judged, $unanswered) = array_pad(\us\userScanWithScanner(array('paper.txt'), 'scancore', 'ScanCore', 'nowhere'), 8, array());
  $made = implode(', ', array_keys(array_filter(array('goes on' => $judged === array('paper.txt') && $infected === array(), 'suspicious' => $suspicious === array('paper.txt'), 'infected' => $infected === array('paper.txt') && $anyThreat === TRUE, 'incomplete' => $incomplete === array('paper.txt'), 'not scanned' => $unanswered === array('paper.txt'), 'errors' => $anyErrors === TRUE))));
  check($number.' a file its scanner says '.$whatIsSaid.' is taken for: '.$wanted, $made === $wanted && preg_grep('/^'.preg_quote($reportSays, '/').'/', $ReportLines) !== array(), $made.' | '.implode(' | ', $ReportLines)); }
// ClamAV's own pipeline, with a shell script in ClamAV's place that says a line & ends as ClamAV does.
$EnablePerConversionLimits = FALSE;
$clamScratch = makeFolder(scratchPath('clamav'), 0755);
// The folder ClamAV unpacks in is one the tree's own Engine makes, & what else would go in a day's folder is beside it.
$ConvertLoc = makeFolder(scratchPath('data'), 0755);
$SesHash = 'day';
$PermissionLevels = 0755;
liftToolFolders($tree);
// What it says is a line where it is asked to name what is encrypted, & another where it is not, as it is where that was all it had named.
$ClamAVSays = array('', '');
$ClamAVRuns = 0;
eval('namespace cl; function verifiedToolPath($toolName) { return \'/usr/bin/clamscan\'; } function applicationSetting($name, $default) { return $GLOBALS[\'clamScratch\']; } function printableText($text, $oneLine) { return $text; }'
  .' function sandboxCommand($command, ...$asked) { $GLOBALS[\'ClamAVRuns\']++; return array(TRUE, \'sh -c \'.escapeshellarg($GLOBALS[\'ClamAVSays\'][strpos($command, \'--alert-encrypted-archive=yes\') !== FALSE ? 0 : 1])); }');
liftFunctionsInto('cl', $tree.'/Resources/Pipelines/ClamAV/pipeline.php', array_merge(array('clamAVLimitsFor', 'readClamAVVerdict'), functionsHeld($tree.'/Resources/Pipelines/ClamAV/pipeline.php', array('runClamAV')), array('scanWithClamAV')), array('exec', 'rmdir'));
$says = function ($verdict, $status) { return 'echo "/in/paper.txt: '.$verdict.'"; exit '.$status; };
$clean = 'echo "/in/paper.txt: OK"';
$encrypted = $says('Heuristics.Encrypted.Zip FOUND', 1);
foreach (array('6.10' => array('stopped at a limit', array($says('Heuristics.Limits.Exceeded.MaxFiles FOUND', 1), ''), 'incomplete', TRUE, FALSE, 1), '6.11' => array('failed', array('echo "ERROR: No supported database files found"; exit 2', ''), 'incomplete', FALSE, FALSE, 1),
  '6.12' => array('finished', array($clean, ''), 'clean', FALSE, TRUE, 1), '6.13' => array('stopped at a limit & found a threat', array('echo "/in/paper.txt: Heuristics.Limits.Exceeded.MaxFiles FOUND"; '.$says('StandIn FOUND', 1), ''), 'infected', FALSE, TRUE, 1),
  '6.14' => array('met an encrypted archive', array($encrypted, $clean), 'incomplete', TRUE, TRUE, 2), '6.15' => array('named the encryption & then, not asked for it, a threat', array($encrypted, $says('Heuristics.Phishing.Email.SpoofedDomain FOUND', 1)), 'infected', FALSE, TRUE, 2),
  '6.16' => array('named the encryption & then a limit', array($encrypted, $says('Heuristics.Limits.Exceeded.MaxFiles FOUND', 1)), 'incomplete', TRUE, FALSE, 2), '6.17' => array('named the encryption & then failed', array($encrypted, 'exit 2'), 'incomplete', FALSE, FALSE, 2),
  '6.18' => array('named a signature that is called much as an encrypted archive is', array($says('Heuristics.Encrypted.Zip.UNOFFICIAL FOUND', 1), $clean), 'infected', FALSE, TRUE, 1)) as $number => list ($whatItDid, $ClamAVSays, $wantedVerdict, $wasReadInPart, $wasCompleted, $wantedRuns)) {
  $ClamAVRuns = 0;
  list ($scanCompleted, $threatWasFound, $findings, $verdicts) = \cl\scanWithClamAV(array($scannedPath));
  $verdict = (array)field($verdicts, $scannedPath);
  $saysEncrypted = (count(preg_grep('/^Incomplete: paper\.txt \(.*encrypted/', (array)field($verdict, 'Lines'))) === 1);
  check($number.' where ClamAV '.$whatItDid.', the file is '.$wantedVerdict.' & '.($wasReadInPart ? 'was' : 'is not said to have been').' read in part', field($verdict, 'Verdict') === $wantedVerdict && field($verdict, 'ReadInPart') === $wasReadInPart && $threatWasFound === ($wantedVerdict === 'infected')
    && $scanCompleted === $wasCompleted && $ClamAVRuns === $wantedRuns && $saysEncrypted === ($wasReadInPart && $ClamAVSays[0] === $encrypted), json_encode(array($scanCompleted, $ClamAVRuns, $verdicts))); }


// Part 7. What a scan asks the listener for. The stand-in scanner limits its command as limitCommand() does & keeps what it is held to, & the stand-in listener keeps
// what it is asked. What every other operation asks for is test_budgets-cli.php's.
$MaximumPerConversionRuntime = array('Scan' => 3600);
$DefaultPerConversionRuntime = 600;
$DefaultExpectedRuntime = 120;
$MaxExpectedRuntime = 900;
$WorkerStaleGracePeriod = 60;
$EngineSandboxProfiles = array('scancore' => array('OperationType' => 'Scan'));
$heldFunctions = functionsHeld($tree.'/Resources/Engine/engine.php', array('renewOperationBudget', 'budgetCommandRuntime'));
check('7.1 the Engine has a way to begin an operation\'s running time again', $heldFunctions === array('renewOperationBudget', 'budgetCommandRuntime'), json_encode($heldFunctions));
if (count($heldFunctions) === 2) {
  eval('namespace rv; function applicationSetting($name, $default) { return $default; } function scannerPipelineFolder($scanner) { return \'ScanCore\'; } function loadPipelineCore($folder) { return array(TRUE, \'rv\\\\standInScanner\'); }'
    .' function standInScanner($paths) { $GLOBALS[\'CommandHeldTo\'] = budgetCommandRuntime(...resolveConversionRuntime(\'scancore\')); if ($GLOBALS[\'ItTakesAll\']) $GLOBALS[\'BudgetEnds\'] = time() + 1; return array(TRUE, FALSE, array(), array()); }'
    .' function exec($command, &$lines, &$status) { $GLOBALS[\'CommandsRun\'][] = $command; if ($GLOBALS[\'ItTakesAll\']) $GLOBALS[\'BudgetEnds\'] = time() + 1; $lines = array(\'done\'); $status = 0; return \'done\'; }'
    .' function requestRuntimeExtension($token, $seconds, $countFromNow = FALSE) { $GLOBALS[\'ListenerWasAsked\'][] = array($token, $seconds, $countFromNow, $GLOBALS[\'CommandHeldTo\'] === array()); return TRUE; }');
  liftFunctionsInto('rv', $tree.'/Resources/Engine/engine.php', array('conversionTypeForProfile', 'resolveConversionRuntime', 'renewOperationBudget', 'budgetCommandRuntime', 'describeRuntimeLimit'), array());
  liftFunctionsInto('rv', $tree.'/Resources/Engine/engine.php', functionsHeld($tree.'/Resources/Engine/engine.php', array('renewCommandTime')), array());
  liftFunctionsInto('rv', $tree.'/Resources/Engine/Cores/pipelineCore.php', array('cleanScanVerdicts', 'runVirusScan', 'runPipelineCommand'), array('exec'));
  $ItTakesAll = FALSE;
  $CommandsRun = array();
  $askedFor = array();
  foreach (array('in an operation' => array('a-token', 3600), 'with no limit of its own' => array('a-token', 0), 'with no budget' => array('', 3600)) as $case => list ($BudgetToken, $scanFigure)) {
    $BudgetTokenIsReleased = FALSE;
    $BudgetEnds = time() + 120;
    $MaximumPerConversionRuntime = array('Scan' => $scanFigure);
    $ListenerWasAsked = $CommandHeldTo = array();
    \rv\runVirusScan(array($scannedPath), 'scancore');
    $askedFor[$case] = array($ListenerWasAsked, $CommandHeldTo, \rv\budgetCommandRuntime(TRUE, 600), count($ListenerWasAsked)); }
  // Each is what the listener was asked & whether that was before the scan, then what the scanner's command & the one after it are held to, & how often it was asked by then.
  $once = array(array('a-token', 900, TRUE, TRUE));
  check('7.2 a scan in an operation is given a scan\'s time as it begins, no more than a job may be given, & is held to that & the grace period', field($askedFor['in an operation'], 0) === $once && field($askedFor['in an operation'], 1) === array(TRUE, 960), json_encode($askedFor['in an operation']));
  check('7.3 & what is left of it once the scan has ended is the operation\'s, so its next command is held to its own limit alone & nobody is asked', field($askedFor['in an operation'], 2) === array(TRUE, 600) && field($askedFor['in an operation'], 3) === 1, json_encode($askedFor['in an operation']));
  check('7.4 a scan that --Maximum Per Conversion Runtime-- gives no limit is held to what the listener gave it', field($askedFor['with no limit of its own'], 0) === $once && field($askedFor['with no limit of its own'], 1) === array(TRUE, 960), json_encode($askedFor['with no limit of its own']));
  check('7.5 a scan with no budget, as an upload\'s is, asks nobody & is held to its own limit alone', $askedFor['with no budget'] === array(array(), array(TRUE, 3600), array(TRUE, 600), 0), json_encode($askedFor['with no budget']));
  // A scan, or a converter, that took all the time it was given leaves the operation with none, so as soon as it ends the listener is asked for --Default Expected Runtime-- from then.
  // Where a second's time was left, whatever the operation does next would end it with its worker.
  $ItTakesAll = TRUE;
  $MaximumPerConversionRuntime = array('Scan' => 3600);
  foreach (array('7.6' => array('scan', function () use ($scannedPath) { \rv\runVirusScan(array($scannedPath), 'scancore'); }, $once), '7.7' => array('converter', function () { \rv\runPipelineCommand('\'/usr/bin/timeout\' 60 a-converter'); }, array())) as $number => list ($what, $run, $askedFirst)) {
    list ($BudgetToken, $BudgetTokenIsReleased, $BudgetEnds, $ListenerWasAsked, $CommandHeldTo, $CommandsRun) = array('a-token', FALSE, time() + 120, array(), array(), array());
    $run();
    $askedLast = array_slice($ListenerWasAsked, count($askedFirst));
    check($number.' a '.$what.' that took all the time it was given has the operation given --Default Expected Runtime-- once it has ended', array_slice($ListenerWasAsked, 0, count($askedFirst)) === $askedFirst && count($askedLast) === 1 && array_slice($askedLast[0], 0, 3) === array('a-token', 120, TRUE)
      && $BudgetEnds >= time() + 118, json_encode($ListenerWasAsked).' '.($BudgetEnds - time()).' seconds left'); }
  $ItTakesAll = FALSE; }

finish('test_scans');
