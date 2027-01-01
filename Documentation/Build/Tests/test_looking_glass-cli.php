<?php
// HRProprietary Engine v5.1.8ur. The suite of the looking glass, from v5.1.8. It installs the application, starts its listener, runs jobs on it &
// watches it with --status --watch, as root & as the web server account, on a terminal & off one. Purple_Team WO-0017.
//
//   bash Documentation/Build/Tests/assemble-example.sh /path/to/a/new/folder
//   cd /path/to/a/new/folder
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_looking_glass-cli.php
// Run it from the root of the assembled Example, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//
// ABOUT_MANAGERS.txt gives six rules, & each part here holds the looking glass to one or more of them. Everything a person or an administrator
// can name is given a name with glassmark in it, & every byte the looking glass writes is kept & searched for it. A terminal here is a pseudo
// terminal of the kernel's, which setsid makes the one the command is controlled by, so a Ctrl-C typed at it is a real one.
// A job is the Engine's own budget functions, lifted out of the tree, & a listener that answers with something no listener should is this suite
// itself, listening at the Resource Manager's socket once the listener is stopped.
// An application that hands its work downward opens no listener, so the Starter & HRDyno are held to the parts that need none.
//
// It removes nothing. The listener it starts is stopped with -k, & what it wrote is memory that is gone when the contained run ends.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & starts its listener, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
requireContainment();
requireExtension('pcntl', 'the looking glass is drawn by one process & asked by another');
requireExtension('posix', 'the process that asks becomes the web server account');
$contractText = (string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php');
if (preg_match('/^\$EngineApplicationName = \'([A-Za-z0-9]+)\';$/m', $contractText, $nameMatch) !== 1) testStop($tree.' holds no contract that names its application.');
$applicationName = $nameMatch[1];
$entryPoint = testEntryPoint($tree);
$hasListener = (preg_match('/^\$EngineDispatchDirection = \'work-downward\';$/m', $contractText) !== 1);
if ($hasListener) requireQuietMachine();

// What the Engine would have set before the functions lifted here ran. Two pipelines are named that the installed contract has to accept, & one it never does.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$InstLoc = '';
$ResourceAwarenessActive = TRUE;
$RunningAsRoot = FALSE;
$EffectiveConversionLimits = array();
$EngineAcceptedPipelines = array('Video' => 'v1', 'Document' => 'v1', 'glassmarkPipeline' => 'v1');
$EngineVersion = 'v0.0.0';
$DefaultApplicationName = 'Tested';
$TestLog = array();
$everyByte = '';
$hosted = mustBeInstallFolder('/var/www/html/HRProprietary/'.$applicationName);
$glassFile = $tree.'/Resources/Engine/Managers/lookingGlass.php';

// What this suite answers for wherever a job asks it.
function applicationSetting($sharedName, $defaultValue) { return $defaultValue; }
function storageQuotaOwner() { return ''; }

// Runs the application's entry point in its hosted folder, as root, with the arguments named. Gives back its exit status & what it said.
function application($arguments) {
  global $hosted, $entryPoint;
  if (!chdir($hosted)) testStop($hosted.' could not be entered.');
  return runCommand(array_merge(array(PHP_BINARY, $entryPoint), $arguments)); }

// The words that run the looking glass as the account named, & the arguments PHP is given first.
function glassWords($accountName, $phpArguments = array()) {
  global $hosted, $entryPoint;
  $words = array_merge(array(PHP_BINARY), $phpArguments, array($hosted.'/'.$entryPoint, '--status', '--watch'));
  return ($accountName === 'root') ? $words : array_merge(array('setpriv', '--reuid='.$accountName, '--regid='.$accountName, '--clear-groups', '--'), $words); }

// Runs the looking glass off a terminal, as the account named. Gives back its exit status & the frame. What it wrote is kept.
function plainFrame($accountName, $phpArguments = array()) {
  global $everyByte;
  list ($glassStatus, $glassSaid) = runCommand(glassWords($accountName, $phpArguments));
  $everyByte .= $glassSaid;
  return array($glassStatus, $glassSaid); }

// Starts a command on a terminal of its own, which controls it, as a person's does. Gives back the process, the pipes & the terminal's name.
// PHP leaves what it starts the handles it holds itself, this suite's & the terminal's among them, so a shell closes each first, as a login's has none.
function startOnTerminal($commandParts, $terminalWord = 'xterm') {
  $pipes = array();
  $closeText = 'for handle in /proc/$$/fd/*; do number=${handle##*/}; [ "$number" -gt 2 ] && eval "exec $number>&-"; done; exec "$@"';
  $process = proc_open(array_merge(array('setsid', '-c', 'bash', '--norc', '--noprofile', '-c', $closeText, 'shell'), $commandParts), array(0 => array('pty'), 1 => array('pty'), 2 => array('pty')), $pipes, NULL, array_merge(getenv(), array('TERM' => $terminalWord)));
  if (!is_resource($process)) testStop('The command '.implode(' ', $commandParts).' could not be started on a terminal.');
  stream_set_blocking($pipes[1], FALSE);
  $startedPid = (int)proc_get_status($process)['pid'];
  $terminalName = (string)@readlink('/proc/'.$startedPid.'/fd/0');
  if (strpos($terminalName, '/dev/pts/') !== 0) testStop('The command '.implode(' ', $commandParts).' was not given a terminal.');
  return array('Process' => $process, 'Pipes' => $pipes, 'Pid' => $startedPid, 'Terminal' => $terminalName, 'Said' => ''); }

// Reads what a command wrote on its terminal until a pattern is there or the seconds named have passed. Gives back everything it has written.
function readTerminal(&$started, $seconds, $untilPattern = '') {
  global $everyByte;
  $readUntil = microtime(TRUE) + $seconds;
  while (microtime(TRUE) < $readUntil && ($untilPattern === '' or preg_match($untilPattern, $started['Said']) !== 1)) {
    $chunk = (string)@fread($started['Pipes'][1], 65536);
    $started['Said'] .= $chunk;
    $everyByte .= $chunk;
    if ($chunk === '') usleep(20000); }
  return $started['Said']; }

// Types at a command's terminal.
function typeAt($started, $typedText) {
  return (fwrite($started['Pipes'][0], $typedText) === strlen($typedText)); }

// Waits for a command on a terminal to end, for ten seconds at most, & reads what it wrote last. Gives back whether it ended.
function waitForTerminal(&$started) {
  $hasEnded = FALSE;
  for ($attempt = 0; $attempt < 100 && !$hasEnded; $attempt++) {
    readTerminal($started, 0.1);
    $hasEnded = !proc_get_status($started['Process'])['running']; }
  readTerminal($started, 0.1);
  if ($hasEnded) proc_close($started['Process']);
  return $hasEnded; }

// The last whole frame in what a live looking glass wrote, with its control characters taken out.
function lastFrame($saidText) {
  $framesSeen = explode("\x1b[H", $saidText);
  return str_replace("\r", '', (string)preg_replace('/\x1b\[[?0-9;]*[A-Za-z]/', '', (string)end($framesSeen))); }

// Every process & what it is: its owner, its parent, its controlling terminal's number, its state & what each of its handles leads to.
function processesNow() {
  $found = array();
  foreach (glob('/proc/[0-9]*', GLOB_ONLYDIR | GLOB_NOSORT) as $folder) {
    $statText = (string)@file_get_contents($folder.'/stat');
    if ($statText === '' or strrpos($statText, ')') === FALSE) continue;
    $fields = explode(' ', trim(substr($statText, strrpos($statText, ')') + 1)));
    $handles = array();
    foreach ((array)@scandir($folder.'/fd') as $handleNumber) if ($handleNumber !== FALSE && ctype_digit((string)$handleNumber)) $handles[] = (string)@readlink($folder.'/fd/'.$handleNumber);
    $found[(int)basename($folder)] = array('Owner' => (int)field(@stat($folder), 'uid'), 'State' => $fields[0], 'Parent' => (int)$fields[1], 'Session' => (int)$fields[3], 'Terminal' => (int)$fields[4], 'Handles' => $handles); }
  return $found; }

// Reads one setting a file of settings gives a whole number, or stops the suite.
function settingIn($settingsText, $settingName) {
  if (preg_match('/^\$'.$settingName.' = ([0-9]+);/m', $settingsText, $settingMatch) !== 1) testStop('The installed engineConfig.php gives $'.$settingName.' no whole number.');
  return (int)$settingMatch[1]; }

// Changes one line of a file of the installation in memory, or stops the suite.
function changeLine($filePath, $linePattern, $newLine) {
  mustBeInstallFolder($filePath);
  $fileText = preg_replace_callback($linePattern, function ($found) use ($newLine) { return $newLine; }, (string)@file_get_contents($filePath), -1, $linesChanged);
  if ($linesChanged !== 1 or file_put_contents($filePath, $fileText) !== strlen($fileText)) testStop($filePath.' could not be given '.$newLine.' once.');
  return TRUE; }

// Reads the install secret out of the file the managers read it from, as PHP's tokenizer finds it, so nothing in a comment is taken.
function installSecretIn($secretPath) {
  $secretFound = '';
  $words = array_values(array_filter(token_get_all((string)@file_get_contents($secretPath)), function ($word) { return !is_array($word) or !in_array($word[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), TRUE); }));
  foreach ($words as $index => $word) if (is_array($word) && $word[1] === '$SecretKey' && ($words[$index + 1] ?? '') === '=' && is_array($words[$index + 2] ?? '') && $words[$index + 2][0] === T_CONSTANT_ENCAPSED_STRING) $secretFound = trim($words[$index + 2][1], '\'"');
  if (preg_match('/^[0-9a-f]{64}$/D', $secretFound) !== 1) testStop($secretPath.' holds no install secret this suite can read.');
  return $secretFound; }

// Sends a signal to a process, without a shell.
function signalProcess($processId, $signalName) {
  list ($signalStatus, $signalSaid) = runCommand(array('kill', '-s', $signalName, (string)$processId));
  if ($signalStatus !== 0) testStop('Process '.$processId.' could not be sent '.$signalName.'. '.$signalSaid);
  return TRUE; }

// Begins a job, as a request does, & says which pipeline it runs. Gives back its token, or an empty string where it was refused.
function beginJob($pipelineName, $conversionCost = 1) {
  global $BudgetToken, $BudgetTokenIsReleased;
  list ($budgetWasApproved, $BudgetToken) = job\requestConversionBudget($conversionCost, 30);
  $BudgetTokenIsReleased = FALSE;
  if ($budgetWasApproved && $pipelineName !== '') job\nameRunningJob($pipelineName);
  return $budgetWasApproved ? $BudgetToken : ''; }

// Ends a job, & hands back how its work ended.
function endJob($budgetToken, $jobOutcomes = array()) {
  global $JobOutcomes;
  $JobOutcomes = $jobOutcomes;
  return job\releaseConversionBudget($budgetToken); }

// Waits until the listener answers a budget at once again, after a manager is let go & has worked through what waited for it.
function listenerSettles() {
  for ($attempt = 0; $attempt < 40; $attempt++) {
    $began = microtime(TRUE);
    $budgetToken = beginJob('');
    if ($budgetToken !== '') endJob($budgetToken);
    if ($budgetToken !== '' && microtime(TRUE) - $began < 1) return TRUE;
    usleep(500000); }
  return FALSE; }

// The process identifier of each manager, as the Core Manager keeps them.
function managersNow() {
  global $ManagerSocketDir;
  $managerState = json_decode((string)@file_get_contents($ManagerSocketDir.'/managers.state'), TRUE);
  return array('core-manager' => (int)field($managerState, 'CoreManagerPid')) + (is_array(field($managerState, 'Subordinates')) ? $managerState['Subordinates'] : array()); }

// The figures under one heading of a frame, as two labels a line, each keyed by its label.
function pairsIn($frameText) {
  $pairs = array();
  preg_match_all('/^([A-Z][a-z ]+?) +(\S+)   ([A-Z][a-z ]+?) +(\S+)$/m', $frameText, $pairMatches, PREG_SET_ORDER);
  foreach ($pairMatches as $pair) {
    $pairs[$pair[1]] = $pair[2];
    $pairs[$pair[3]] = $pair[4]; }
  return $pairs; }

$totalLabels = array('Done', 'Failed', 'Fell back', 'Gate refused', 'Deferred', 'Ended by force');
$dashedTotals = array_fill_keys($totalLabels, '-');
$kernelFile = $tree.'/Resources/Kernel/kernel.php';
$engineFile = $tree.'/Resources/Engine/engine.php';
if (!is_file($glassFile)) testStop('The '.$applicationName.' holds no Resources/Engine/Managers/lookingGlass.php, so there is no looking glass to test.');
liftFunctions($kernelFile, array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'defaultApplicationName', 'describeByteCount'), array());
liftFunctions($engineFile, array('deriveManagerKey', 'encryptManagerMessage', 'decryptManagerMessage', 'buildManagerSocketPath', 'engineOpensSocket', 'readManagerState', 'managerProcessIsAlive', 'pipelineNameIsKnown'), array());
liftFunctionsInto('job', $engineFile, array('sendManagerMessage', 'sendManagerNotice', 'requestConversionBudget', 'releaseConversionBudget', 'nameRunningJob', 'takeJobOutcomes'), array());
liftFunctions($glassFile, array('glassNumber', 'glassWord', 'checkedGlassLists', 'checkedLook', 'askApplicationRow', 'glassCount', 'glassLength', 'glassBar', 'glassPair', 'glassHeading', 'glassListenerLines', 'lookingGlassFrame', 'glassManagerWord', 'askForGlassLook', 'lookAtListener'), array());


// Part 1. The application is installed, with a marked name wherever a person or an administrator may give one, & its listener started.
if (@file_put_contents('/proc/sys/kernel/hostname', 'glassmark-host') === FALSE) testStop('This suite could not name the machine it runs in, which is one contained-install.sh made.');
list ($madeStatus, $madeSaid) = runCommand(array('mkdir', '-p', $hosted, '/DATA/glassmark-disk'));
list ($copyStatus, $copySaid) = runCommand(array('cp', '-a', $tree.'/.', $hosted.'/'));
if ($madeStatus !== 0 or $copyStatus !== 0) testStop('The '.$applicationName.' could not be copied to '.$hosted.'. '.$madeSaid.$copySaid);
// The rows an application adds are planted in the installed contract, with a function for each, & so is what a frame must never show.
$plantedRows = <<<'ROWS'
function plantedCount() { return 12345678; }
function plantedShare() { return 63; }
function plantedTime() { return 1766500000; }
function plantedLength() { return 273775; }
function plantedWord() { return 'up to date'; }
function plantedName() { return 'glassmark name'; }
function plantedEscape() { return "\x1b[2Jglassmark"; }
function plantedLate() { return -5; }
function plantedThrow() { print('glassmark'); throw new RuntimeException('glassmark'); }
function plantedNothing() { return NULL; }
$EngineLookingGlassRows = array(
  'Files looked at' => array('Kind' => 'count', 'Function' => 'plantedCount'),
  'Share looked at' => array('Kind' => 'share', 'Function' => 'plantedShare'),
  'Last run' => array('Kind' => 'time', 'Function' => 'plantedTime'),
  'Ran for' => array('Kind' => 'length', 'Function' => 'plantedLength'),
  'Scanner' => array('Kind' => 'word', 'Function' => 'plantedWord', 'Words' => array('up to date', 'old')),
  'A name as a count' => array('Kind' => 'count', 'Function' => 'plantedName'),
  'A name as a word' => array('Kind' => 'word', 'Function' => 'plantedName', 'Words' => array('up to date', 'old')),
  'An escape' => array('Kind' => 'time', 'Function' => 'plantedEscape'),
  'Below nothing' => array('Kind' => 'length', 'Function' => 'plantedLate'),
  'Thrown' => array('Kind' => 'share', 'Function' => 'plantedThrow'),
  'Not known' => array('Kind' => 'count', 'Function' => 'plantedNothing'),
  "glassmark\x1b[2J" => array('Kind' => 'count', 'Function' => 'plantedCount'),
  'glassmark kind' => array('Kind' => 'name', 'Function' => 'plantedName'),
  'glassmark gone' => array('Kind' => 'count', 'Function' => 'plantedNowhere'),
  'glassmark words' => array('Kind' => 'word', 'Function' => 'plantedName', 'Words' => array("glass\x1bmark")));
ROWS;
$contractPath = mustBeInstallFolder($hosted.'/Resources/Contract/app-engine-config.php');
$plantedContract = preg_replace('/\?>\s*$/', '', $contractText).PHP_EOL.$plantedRows.PHP_EOL.'?>'.PHP_EOL;
if (file_put_contents($contractPath, $plantedContract) !== strlen($plantedContract)) testStop('The installed contract could not be given its rows.');
list ($status, $said) = application(array('--config', '--repair'));
$configPath = mustBeInstallFolder($hosted.'/Resources/config.php');
check('1.1 --config --repair writes the configuration', $status === 0 && is_file($configPath), $said);
changeLine($configPath, '/^\$ApplicationName = .*;$/m', '$ApplicationName = \'Glassmark Application\';');
changeLine($configPath, '/^\$AdditionalConvertLocs = array\(\);$/m', '$AdditionalConvertLocs = array(array(\'/DATA/glassmark-disk\', \'redundant\'));');
// The managers write nothing of their own accord for the length of this run, so a line in the log is one a look caused.
changeLine($configPath, '/^\$ResourcePollInterval = [0-9]+;$/m', '$ResourcePollInterval = 3600;');
changeLine($configPath, '/^\$WorkerReapInterval = [0-9]+;$/m', '$WorkerReapInterval = 1;');
changeLine($configPath, '/^\$WorkerStaleGracePeriod = [0-9]+;$/m', '$WorkerStaleGracePeriod = 1;');
changeLine($configPath, '/^\$CoreManagerSubprocessPollInterval = [0-9]+;$/m', '$CoreManagerSubprocessPollInterval = 1;');
if (preg_match('/^\$Verbose = TRUE;$/m', (string)file_get_contents($configPath)) !== 1) changeLine($configPath, '/^\$Verbose = .*;$/m', '$Verbose = TRUE;');
if (preg_match('/^\$ConvertLoc = \'(\/DATA\/[A-Za-z0-9]+)\';/m', (string)@file_get_contents($configPath), $locationMatch) !== 1) testStop('The configuration names no data location beneath /DATA.');
$ConvertLoc = mustBeInstallFolder($locationMatch[1]);
list ($status, $said) = application(array('-fp'));
check('1.2 -fp installs it', is_file($ConvertLoc.'/Application/'.$entryPoint), $said);
$installedFolder = mustBeInstallFolder($ConvertLoc.'/Application');
$engineSettings = (string)@file_get_contents($installedFolder.'/Resources/Engine/engineConfig.php');
$ManagerSocketTimeout = settingIn($engineSettings, 'ManagerSocketTimeout');
$ManagerMessageSkew = settingIn($engineSettings, 'ManagerMessageSkew');
$ManagerSocketDir = $ConvertLoc.'/Sockets';
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account, & this suite runs the listener as it.');
if ($hasListener) {
  // The secret's file is named after the application as the administrator named it.
  $SecretKey = installSecretIn($ConvertLoc.'/Secrets/Glassmark_Application-secret.php');
  // An account, a workflow, a session & a file, each named so by a person.
  list ($accountStatus, $accountSaid) = application(array('--account', '--add', 'glassmark', 'glassmark@example.test'));
  $workflowText = json_encode(array('Format' => 'HRProprietary Workflow', 'Version' => 1, 'Name' => 'Glassmark workflow', 'Description' => 'glassmark', 'Steps' => array(array('Operation' => 'Select'), array('Operation' => 'Archive', 'Mode' => 'together', 'Options' => array('Extension' => 'zip', 'Filename' => 'glassmark')))));
  $workflowPath = writeScratchFile(scratchPath('glassmark-workflow.json'), $workflowText, 0644);
  list ($workflowStatus, $workflowSaid) = application(array('--workflow', '--install='.$workflowPath));
  $sessionFile = mustBeInstallFolder($ConvertLoc.'/Sessions/glassmark-session');
  list ($sessionStatus, $sessionSaid) = runCommand(array('setpriv', '--reuid=www-data', '--regid=www-data', '--clear-groups', '--', 'mkdir', '-p', $sessionFile.'/glassmark file.txt'));
  check('1.3 a person\'s names are in the instance, & an administrator\'s: the machine, the application, a data folder, an account, a workflow, a session & a file', $accountStatus === 0 && strpos($workflowSaid, 'lassmark') !== FALSE && $sessionStatus === 0
    && trim((string)file_get_contents('/proc/sys/kernel/hostname')) === 'glassmark-host', $accountSaid.$workflowSaid.$sessionSaid);
  list ($status, $said) = application(array('-l'));
  check('1.4 -l starts the listener', $status === 0 && count(array_filter(managersNow())) === 4, $said);
  if (!listenerSettles()) testStop('The listener never answered a budget at once, so there was nothing to look at. Nothing else was run.'); }


// Part 2. What it shows, off a terminal: one plain frame, with no control characters, for root & for the web server account alike.
list ($status, $rootFrame) = plainFrame('root');
list ($webStatus, $webFrame) = plainFrame('www-data');
check('2.1 off a terminal it prints one plain frame & ends, for root & for the web server account', $status === 0 && $webStatus === 0 && substr_count($rootFrame, 'view only') === 1 && substr_count($webFrame, 'view only') === 1, $rootFrame.$webFrame);
check('2.2 a frame is printable ASCII & 44 columns wide at most', preg_match('/^[ -~\n]+$/D', $rootFrame) === 1 && max(array_map('strlen', explode("\n", $rootFrame))) === 44, json_encode($rootFrame));
check('2.3 it begins with the name the application\'s code gives & the Engine\'s version', preg_match('/^'.$applicationName.', Engine v[0-9.]+u?r? +[0-2][0-9]:[0-5][0-9]:[0-5][0-9]$/m', $rootFrame) === 1, strtok($rootFrame, "\n"));
if (!$hasListener) check('2.4 an application that opens no listener says so, & shows nothing of one', strpos($rootFrame, 'It runs no listener.') !== FALSE && strpos($rootFrame, 'ENGINE') === FALSE && strpos($rootFrame, 'MANAGERS') === FALSE, $rootFrame);
else check('2.4 what the listener holds is measured, so no figure is a dash', preg_match('/^Up [0-9]+:[0-5][0-9] /m', $rootFrame) === 1 && preg_match_all('/^(Budget|Load|Memory) +\[[#-]{19}\] +[0-9]+%/m', $rootFrame) === 3
  && preg_match('/^JOBS NOW  0$/m', $rootFrame) === 1 && preg_match('/^SINCE [0-1][0-9]\/[0-3][0-9] [0-2][0-9]:[0-5][0-9]$/m', $rootFrame) === 1 && preg_match('/^Disk 1 +[0-9.]+ [KMGT]?B free of [0-9.]+ [KMGT]?B +ok$/m', $rootFrame) === 1
  && array_diff_assoc(array('Core' => 'ok', 'Resource' => 'ok', 'Worker' => 'ok', 'Request' => 'ok') + array_fill_keys($totalLabels, '0'), pairsIn($rootFrame)) === array(), $rootFrame);
// The rows the application adds are in both, & each that gives what its kind is not is a dash.
$applicationHalf = (string)strstr($rootFrame, PHP_EOL.strtoupper($applicationName).PHP_EOL);
$rowsWanted = array('Files looked at' => '12,345,678', 'Share looked at' => '63%', 'Ran for' => '3d 04:02:55', 'Scanner' => 'up to date', 'A name as a count' => '-', 'A name as a word' => '-', 'An escape' => '-', 'Below nothing' => '-', 'Thrown' => '-', 'Not known' => '-');
$rowsWrong = array();
foreach ($rowsWanted as $rowLabel => $rowText) if (strpos($applicationHalf, PHP_EOL.str_pad($rowLabel, 20).str_pad($rowText, 24, ' ', STR_PAD_LEFT).PHP_EOL) === FALSE) $rowsWrong[] = $rowLabel;
check('2.5 a row the application adds is drawn as its kind says, & a value that is not of its kind is a dash', $rowsWrong === array() && preg_match('/^Last run +[0-9]{2}\/[0-9]{2}\/2025 [0-9]{2}:[0-9]{2}$/m', $applicationHalf) === 1, implode(', ', $rowsWrong).$applicationHalf);
check('2.6 a row whose label, kind, function or words are not fit is left out', substr_count(rtrim($applicationHalf), PHP_EOL) === 1 + 11 && stripos($rootFrame, 'glassmark') === FALSE, $applicationHalf);
list ($status, $said) = runCommand(array_merge(array('setpriv', '--reuid=65534', '--regid=65534', '--clear-groups', '--'), glassWords('root')));
check('2.7 another account is refused, & shown nothing', $status === 1 && strpos($said, 'only available to root') !== FALSE && strpos($said, 'view only') === FALSE, $said);
if ($hasListener) {
  list ($status, $said) = plainFrame('www-data', array('-d', 'disable_functions=pcntl_fork'));
  check('2.8 where PHP cannot fork, the web server account asks for itself & is shown one frame', $status === 0 && preg_match('/^JOBS NOW  0$/m', $said) === 1, $said);
  list ($status, $said) = plainFrame('root', array('-d', 'disable_functions=pcntl_fork'));
  check('2.9 where PHP cannot fork, root is refused, because root would have to ask as itself', $status === 1 && strpos($said, 'no Pcntl or Posix extension') !== FALSE && strpos($said, 'view only') === FALSE, $said); }


// Part 3. What each job is, & how the work of every job ended.
if ($hasListener) {
  $videoToken = beginJob('Video');
  $silentToken = beginJob('');
  $markedToken = beginJob('glassmarkPipeline');
  $renamedToken = beginJob('Video');
  job\nameRunningJob('Document');
  usleep(300000);
  list ($status, $frame) = plainFrame('root');
  preg_match_all('/^(\S+) +\[[#-]+\]  0:0[0-9] of 0:30$/m', $frame, $jobMatches);
  check('3.1 a job is drawn by its pipeline\'s name, as the last one it named, & one that named none, or none the contract accepts, as Job', $jobMatches[1] === array('Video', 'Job', 'Job', 'Document') && preg_match('/^JOBS NOW  4$/m', $frame) === 1, $frame);
  endJob($videoToken, array('Done' => 3, 'FellBack' => 1, 'Begun' => 0));
  endJob($silentToken, array('Done' => 1, 'Failed' => 2, 'GateRefused' => 4));
  // One conversion had begun & was never judged, as PHP leaves one it died in.
  endJob($markedToken, array('Begun' => 1));
  endJob($renamedToken);
  list ($status, $frame) = plainFrame('root');
  check('3.2 how a job\'s work ended is added up as its budget goes back, & one cut short is counted as failed', array_diff_assoc(array('Done' => '4', 'Failed' => '3', 'Fell back' => '1', 'Gate refused' => '4', 'Deferred' => '0', 'Ended by force' => '0'), pairsIn($frame)) === array(), $frame);
  check('3.3 a job that goes back a second time is not counted twice', endJob($videoToken, array('Done' => 50)) === FALSE && field(pairsIn(plainFrame('root')[1]), 'Done') === '4');
  $strangeToken = beginJob('Video');
  $strangeReply = job\sendManagerMessage(buildManagerSocketPath('request-manager'), array('RequestType' => 'release', 'BudgetToken' => $strangeToken, 'Outcomes' => array('Done' => 'glassmark', 'Failed' => -4, 'FellBack' => 2.5, 'GateRefused' => 5000000, 'glassmark' => 1)), 'worker', 6);
  check('3.4 a count that is not a whole number from 0 to a million is left out', field(field($strangeReply, 1), 'Approved') === TRUE && array_diff_assoc(array('Done' => '4', 'Failed' => '3', 'Fell back' => '1', 'Gate refused' => '4'), pairsIn(plainFrame('root')[1])) === array());
  // It asks for more than the whole budget. Until HRConvert2 v4.5.1 one that asked for too long a time was refused as well.
  $refusedToken = beginJob('Video', 100000);
  check('3.5 a job the budget refuses is counted as deferred', $refusedToken === '' && field(pairsIn(plainFrame('root')[1]), 'Deferred') === '1');
  // Two workers of the web server account's, one that outlives its second & one that has ended by itself.
  $overdueWorker = startCommand(array('setpriv', '--reuid=www-data', '--regid=www-data', '--clear-groups', '--', 'sleep', '60'));
  $endedWorker = startCommand(array('setpriv', '--reuid=www-data', '--regid=www-data', '--clear-groups', '--', 'sleep', '1'));
  foreach (array($overdueWorker, $endedWorker) as $startedWorker) job\sendManagerMessage(buildManagerSocketPath('request-manager'), array('RequestType' => 'budget', 'ConversionCost' => 1, 'ExpectedRuntime' => 1, 'WorkerPid' => (int)proc_get_status($startedWorker[0])['pid']), 'worker', 6);
  waitCommand($endedWorker);
  list ($overdueStatus, $overdueSaid) = waitCommand($overdueWorker);
  for ($attempt = 0; $attempt < 20; $attempt++) {
    list ($status, $frame) = plainFrame('root');
    if (field(pairsIn($frame), 'Ended by force') !== '0' && preg_match('/^JOBS NOW  0$/m', $frame) === 1) break;
    usleep(250000); }
  check('3.6 a job that outlived its time is counted as ended by force, & one that ended by itself is not', $overdueStatus !== 0 && field(pairsIn($frame), 'Ended by force') === '1' && preg_match('/^JOBS NOW  0$/m', $frame) === 1, $frame);
  $manyTokens = array();
  for ($index = 0; $index < 12; $index++) $manyTokens[] = beginJob('Video');
  list ($status, $frame) = plainFrame('root');
  check('3.7 ten jobs are drawn at most, & the rest are counted', preg_match('/^JOBS NOW  12$/m', $frame) === 1 && preg_match_all('/^Video +\[/m', $frame) === 10 && strpos($frame, PHP_EOL.'& 2 more'.PHP_EOL) !== FALSE, $frame);
  foreach ($manyTokens as $budgetToken) endJob($budgetToken); }


// Part 4. On a terminal, as root. It draws about once a second, holds root's terminal alone, & leaves it as it was.
// A shell runs it, so what the shell is left with once it ends can be read, with the terminal's own settings before & after.
$shellText = 'trap : INT; before=$(stty -g); "$@"; echo "ENDED $?"; [ "$before" = "$(stty -g)" ] && echo SAME; IFS= read -r -t 1 left; echo "LEFT [$left]"';
$onTerminal = function ($accountName) use ($shellText) { return startOnTerminal(array_merge(array('bash', '--norc', '--noprofile', '-c', $shellText, 'shell'), glassWords($accountName))); };
$started = $onTerminal('root');
readTerminal($started, 15, '/(\x1b\[H.*){4}/s');
$opened = "\x1b[?1049h\x1b[?25l";
$left = "\x1b[?25h\x1b[?1049l";
check('4.1 on a terminal it opens the second screen & draws again & again', strpos($started['Said'], $opened) !== FALSE && substr_count($started['Said'], "\x1b[H") >= 4 && strpos($started['Said'], $left) === FALSE, json_encode(substr($started['Said'], 0, 200)));
$drawnFrame = lastFrame($started['Said']);
check('4.2 the frame there is the plain one, & says how it is ended', strpos($drawnFrame, 'view only') !== FALSE && strpos($drawnFrame, 'Ctrl-C ends this, & so does q & Enter.') !== FALSE, $drawnFrame);
$processes = processesNow();
$drawerPids = array_keys(array_filter($processes, function ($process) use ($started) { return $process['Parent'] === $started['Pid'] && $process['Owner'] === 0; }));
$askerPids = array_keys(array_filter($processes, function ($process) use ($drawerPids, $webAccount) { return in_array($process['Parent'], $drawerPids, TRUE); }));
$holders = array_keys(array_filter($processes, function ($process) use ($started, $webAccount) { return $process['Owner'] === $webAccount['uid'] && in_array($started['Terminal'], $process['Handles'], TRUE); }));
if ($hasListener) {
  $asker = $processes[$askerPids[0] ?? 0] ?? array('Owner' => -1, 'Terminal' => -1, 'Session' => -1, 'Handles' => array('none'));
  check('4.3 root\'s own process draws, & one process of the web server account\'s asks', count($drawerPids) === 1 && count($askerPids) === 1 && $asker['Owner'] === $webAccount['uid'], json_encode(array($drawerPids, $askerPids, $asker)));
  check('4.4 no process of the web server account\'s holds root\'s terminal, or is controlled by it', $holders === array() && $asker['Terminal'] === 0 && $asker['Session'] === ($askerPids[0] ?? 0), json_encode(array($holders, $asker)));
  // PHP opens the script it runs for itself, which every account may read.
  check('4.5 the one that asks holds nothing of root\'s: /dev/null, sockets & the script PHP runs', array_filter($asker['Handles'], function ($handle) use ($hosted, $entryPoint) { return $handle !== '/dev/null' && $handle !== $hosted.'/'.$entryPoint && strpos($handle, 'socket:') !== 0; }) === array() && count($asker['Handles']) >= 4, json_encode($asker['Handles'])); }
else check('4.3 with no listener to ask, nobody is started to ask', count($drawerPids) === 1 && $askerPids === array(), json_encode(array($drawerPids, $askerPids)));
// What is typed is read & thrown away, so no line of it is left for the shell. Then Ctrl-C, which the terminal turns into a signal.
typeAt($started, "echo typed one\necho typed two\n");
readTerminal($started, 1.5);
typeAt($started, "echo typed three\x03");
$hasEnded = waitForTerminal($started);
$afterwards = (string)strrchr($started['Said'], "\x1b[?1049l");
$afterwards = substr($started['Said'], (int)strrpos($started['Said'], $left) + strlen($left));
check('4.6 Ctrl-C ends it with 0, the terminal is put back as it was, & nothing typed is left for the shell', $hasEnded && substr_count($started['Said'], $left) === 1 && strpos($afterwards, 'ENDED 0') !== FALSE && strpos($afterwards, 'SAME') !== FALSE && strpos($afterwards, 'LEFT []') !== FALSE, json_encode($afterwards));
$leftBehind = array_intersect_key(processesNow(), array_flip(array_merge($drawerPids, $askerPids)));
check('4.7 the process that asked is gone with it', $leftBehind === array(), json_encode($leftBehind));
$started = $onTerminal($hasListener ? 'www-data' : 'root');
readTerminal($started, 15, '/(\x1b\[H.*){2}/s');
typeAt($started, "echo typed\nQ\necho typed after\n");
$typedAt = microtime(TRUE);
$hasEnded = waitForTerminal($started);
$afterwards = substr($started['Said'], (int)strrpos($started['Said'], $left) + strlen($left));
check('4.8 q & Enter ends it too, for the web server account as well, & a line typed after it is not left for the shell', $hasEnded && microtime(TRUE) - $typedAt < 6 && substr_count($started['Said'], $left) === 1 && strpos($afterwards, 'ENDED 0') !== FALSE && strpos($afterwards, 'SAME') !== FALSE && strpos($afterwards, 'LEFT []') !== FALSE, json_encode($afterwards));
foreach (array('TERM' => '4.9', 'HUP' => '4.10') as $signalName => $checkNumber) {
  $started = $onTerminal('root');
  readTerminal($started, 15, '/(\x1b\[H.*){2}/s');
  $drawerPids = array_keys(array_filter(processesNow(), function ($process) use ($started) { return $process['Parent'] === $started['Pid'] && $process['Owner'] === 0; }));
  typeAt($started, "echo typed\n");
  if (count($drawerPids) === 1) signalProcess($drawerPids[0], $signalName);
  $hasEnded = waitForTerminal($started);
  $afterwards = substr($started['Said'], (int)strrpos($started['Said'], $left) + strlen($left));
  check($checkNumber.' '.$signalName.' ends it, with the terminal put back & no line left for the shell', count($drawerPids) === 1 && $hasEnded && substr_count($started['Said'], $left) === 1 && strpos($afterwards, 'SAME') !== FALSE && strpos($afterwards, 'LEFT []') !== FALSE, json_encode($afterwards)); }
// An error PHP dies of, which no function can catch, in a row of the application's own, three frames in.
changeLine($installedFolder.'/Resources/Contract/app-engine-config.php', '/^function plantedNothing\(\) .*$/m', 'function plantedNothing() { static $asked = 0; $asked++; if ($asked > 2) { ini_set(\'memory_limit\', \'64M\'); return str_repeat(\'x\', 134217728); } return NULL; }');
$started = $onTerminal('root');
$hasEnded = waitForTerminal($started);
$afterwards = substr($started['Said'], (int)strrpos($started['Said'], $left) + strlen($left));
check('4.11 an error PHP dies of leaves the terminal as it was found', $hasEnded && strpos($started['Said'], $opened) !== FALSE && substr_count($started['Said'], $left) === 1 && strpos($afterwards, 'ENDED 255') !== FALSE && strpos($afterwards, 'SAME') !== FALSE, json_encode(substr($afterwards, -300)));
changeLine($installedFolder.'/Resources/Contract/app-engine-config.php', '/^function plantedNothing\(\) .*$/m', 'function plantedNothing() { return NULL; }');
$dumbSaid = '';
foreach (array('dumb', '') as $terminalWord) {
  $started = startOnTerminal(glassWords('root'), $terminalWord);
  waitForTerminal($started);
  $dumbSaid .= $started['Said']; }
check('4.12 a terminal that cannot be drawn on is given one plain frame', substr_count($dumbSaid, 'view only') === 2 && strpos($dumbSaid, "\x1b") === FALSE, json_encode($dumbSaid));
// The terminal open on a handle PHP was never told of, as a program that starts a shell may leave one.
if ($hasListener) {
  $started = startOnTerminal(array_merge(array('bash', '--norc', '--noprofile', '-c', 'exec 9</dev/tty; exec "$@"', 'shell'), glassWords('root')));
  readTerminal($started, 15, '/(\x1b\[H.*){3}/s');
  $processes = processesNow();
  $holders = array_keys(array_filter($processes, function ($process) use ($started, $webAccount) { return $process['Owner'] === $webAccount['uid'] && in_array($started['Terminal'], $process['Handles'], TRUE); }));
  $frame = lastFrame($started['Said']);
  typeAt($started, "\x03");
  waitForTerminal($started);
  check('4.13 where a terminal is open on a handle PHP cannot close, nobody is let ask, & the frame says nobody could', $holders === array() && strpos($frame, 'Nobody could ask the listener.') !== FALSE && preg_match('/^JOBS NOW  -$/m', $frame) === 1, json_encode($holders).$frame); }

if (!$hasListener) {
  check('5.1 no marked name is in anything it wrote', stripos($everyByte, 'glassmark') === FALSE);
  finish('test_looking_glass'); }


// Part 5. The instance does not feel it. A look writes nothing in the log, & no job waits behind one.
$logText = function () use ($ConvertLoc) {
  $logLines = '';
  foreach ((array)glob($ConvertLoc.'/Logs/*.txt') as $logPath) $logLines .= (string)@file_get_contents($logPath);
  return $logLines; };
$keptLook = array('Pid' => 0, 'EarlierPid' => 0, 'Question' => FALSE, 'AskedAt' => 0.0, 'Look' => NULL, 'AnsweredAt' => 0.0);
usleep(300000);
$logBefore = $logText();
$looksAnswered = 0;
for ($index = 0; $index < 100; $index++) if (field(lookAtListener($keptLook, 2.0), 'LookAge') === 0) $looksAnswered++;
usleep(300000);
$logAfter = $logText();
check('5.1 with --Enhanced Logging Verbosity-- on, a hundred looks add no line to the log', $looksAnswered === 100 && $logAfter === $logBefore && strpos($logBefore, 'Op-Act') !== FALSE, $looksAnswered.' '.substr($logAfter, strlen($logBefore), 600));
$jobToken = beginJob('Video');
job\nameRunningJob('Document');
usleep(300000);
$logAfter = substr($logText(), strlen($logBefore));
endJob($jobToken);
check('5.2 nor does a job that says what it is', stripos($logAfter, 'name') === FALSE && strpos($logAfter, 'budget') !== FALSE, $logAfter);
// A question that waited in a manager for longer than a message may be old, as one asked before a long sweep does. Anything else that old is warned of.
$sendOld = function ($requestType) use ($ManagerMessageSkew) {
  $oldText = json_encode(array('RequestType' => $requestType, 'MessageTime' => time() - $ManagerMessageSkew - 60, 'MessageNonce' => 'old'));
  $oldIv = random_bytes(12);
  $oldCipher = openssl_encrypt($oldText, 'aes-256-gcm', deriveManagerKey('internal'), OPENSSL_RAW_DATA, $oldIv, $oldTag);
  $connection = stream_socket_client('unix://'.buildManagerSocketPath('resource-manager'));
  fwrite($connection, base64_encode($oldIv.$oldTag.$oldCipher).PHP_EOL);
  $answered = (string)fgets($connection, 65536);
  fclose($connection);
  usleep(200000);
  return $answered; };
$logBefore = $logText();
$oldLook = $sendOld('look');
$logBetween = $logText();
$oldBudget = $sendOld('budget');
check('5.2a a look that comes too late to be answered is dropped without a word, where anything else is warned of', $oldLook === '' && $oldBudget === '' && $logBetween === $logBefore && strpos(substr($logText(), strlen($logBetween)), 'A manager socket message failed decryption or replay validation & was discarded.') !== FALSE, substr($logText(), strlen($logBefore)));
// Each manager held up in turn, with nobody looking & then with somebody looking, live, on a terminal. A job says what it is as it would.
$tookSeconds = array();
foreach (array('request-manager', 'core-manager', 'resource-manager', 'worker-manager') as $managerRole) foreach (array('unseen', 'watched') as $howSeen) {
  if ($howSeen === 'watched') {
    $started = startOnTerminal(glassWords('root'));
    readTerminal($started, 15, '/(\x1b\[H.*){2}/s'); }
  signalProcess(managersNow()[$managerRole], 'STOP');
  if ($howSeen === 'watched') readTerminal($started, 2.5);
  $BudgetToken = str_repeat('a', 24);
  $BudgetTokenIsReleased = FALSE;
  $ListenerTakesNames = TRUE;
  $JobNameGiven = '';
  $began = microtime(TRUE);
  job\nameRunningJob('Video');
  $tookSeconds[$managerRole][$howSeen.' name'] = round(microtime(TRUE) - $began, 2);
  $began = microtime(TRUE);
  beginJob('Video');
  $tookSeconds[$managerRole][$howSeen] = round(microtime(TRUE) - $began, 2);
  $heldFrame = ($howSeen === 'watched') ? lastFrame(readTerminal($started, 0.5)) : '';
  signalProcess(managersNow()[$managerRole], 'CONT');
  if ($howSeen === 'watched') {
    typeAt($started, "\x03");
    waitForTerminal($started);
    $heldFrames[$managerRole] = $heldFrame; }
  if (!listenerSettles()) testStop('The '.$managerRole.' was let go, & the listener never answered a budget at once again.'); }
foreach ($tookSeconds as $managerRole => $took) check('5.3 with the '.$managerRole.' held up, a job takes no longer with the looking glass open, & saying what it is takes no time', $took['watched'] <= $took['unseen'] + 0.75 && $took['watched name'] < 0.25 && $took['unseen name'] < 0.25, json_encode($took));


// Part 6. It says what it does not know.
$frozenWord = array('request-manager' => 'Request', 'core-manager' => 'Core', 'resource-manager' => 'Resource', 'worker-manager' => 'Worker');
$wordsWrong = array();
foreach ($heldFrames as $managerRole => $heldFrame) if (array_diff_assoc(array($frozenWord[$managerRole] => 'frozen') + array_fill_keys($frozenWord, 'ok'), pairsIn($heldFrame)) !== array()) $wordsWrong[] = $managerRole;
check('6.1 a manager that is held up is said to be frozen, & no other is', $wordsWrong === array(), implode(', ', $wordsWrong).' '.json_encode($heldFrames));
check('6.2 a late answer is shown with its age, & its figures stay', preg_match('/^It answered 0:0[3-9] ago, & not since\.$/m', $heldFrames['resource-manager']) === 1 && preg_match('/^Budget +\[/m', $heldFrames['resource-manager']) === 1, $heldFrames['resource-manager']);
$allDashes = function ($frameText) use ($dashedTotals) {
  $figures = (string)strstr((string)strstr($frameText, 'ENGINE'), PHP_EOL.PHP_EOL.'HR', TRUE);
  return (preg_match_all('/^(Budget|Load|Memory) +-$/m', $figures) === 3 && preg_match('/^JOBS NOW  -$/m', $figures) === 1 && preg_match('/^SINCE -$/m', $figures) === 1 && array_diff_assoc($dashedTotals, pairsIn($figures)) === array()
    && preg_match('/^DISKS\n-$/m', $figures) === 1 && preg_match('/[0-9]/', $figures) === 0); };
signalProcess(managersNow()['resource-manager'], 'STOP');
list ($status, $frame) = plainFrame('root');
signalProcess(managersNow()['resource-manager'], 'CONT');
check('6.3 with the Resource Manager frozen from the first, it says the listener has not answered, with dashes & no zeros', $status === 0 && strpos($frame, 'The listener has not answered yet.') !== FALSE && field(pairsIn($frame), 'Resource') === 'frozen' && $allDashes($frame), $frame);
if (!listenerSettles()) testStop('The Resource Manager was let go, & the listener never answered a budget at once again.');
$beforeKill = plainFrame('root')[1];
$firstLook = lookAtListener($keptLook, 2.0);
$resourcePid = managersNow()['resource-manager'];
sleep(1);
signalProcess($resourcePid, 'KILL');
for ($attempt = 0; $attempt < 60 && (managersNow()['resource-manager'] === $resourcePid or !file_exists($ManagerSocketDir.'/resource-manager.sock')); $attempt++) usleep(250000);
listenerSettles();
$secondLook = lookAtListener($keptLook, 5.0);
list ($status, $frame) = plainFrame('root');
check('6.4 once the Resource Manager is killed & back, its totals begin again & say since when', field(pairsIn($beforeKill), 'Done') === '4' && field(pairsIn($frame), 'Done') === '0' && field(pairsIn($frame), 'Deferred') === '0' && field(pairsIn($frame), 'Ended by force') === '0'
  && field(field($secondLook, 'Look'), 'Since') > field(field($firstLook, 'Look'), 'Since') && field(field($secondLook, 'Look'), 'Since') >= time() - 60, json_encode(array($firstLook, $secondLook)).$frame);
// A listener of an earlier release knows no such question. This one's Resource Manager has it taken out, & answers as every release before v5.1.8 does.
// Its Engine writes a line for each question too, as theirs does, so how often it is asked is read in the log.
$managerPath = $installedFolder.'/Resources/Engine/Managers/resourceManager.php';
$managerText = (string)file_get_contents($managerPath);
$enginePath = $installedFolder.'/Resources/Engine/engine.php';
$engineText = (string)file_get_contents($enginePath);
list ($status, $said) = application(array('-k'));
changeLine($enginePath, '/^  \$MessageIsQuiet = in_array\(.*$/m', '  $MessageIsQuiet = FALSE;');
changeLine($managerPath, '/^ +else if \(\$managerMessages\[\$messageIndex\]\[\'RequestType\'\] === \'look\'\).*$/m', '');
list ($status, $said) = application(array('-l'));
listenerSettles();
$logBefore = $logText();
$started = startOnTerminal(glassWords('root'));
readTerminal($started, 15, '/(\x1b\[H.*){5}/s');
typeAt($started, "\x03");
waitForTerminal($started);
$frame = lastFrame($started['Said']);
$askedLines = substr_count(substr($logText(), strlen($logBefore)), 'on the internal channel');
check('6.5 a listener that runs an earlier release is said to, with dashes & no zeros, & is asked once', strpos($frame, 'The listener runs an earlier release.') !== FALSE && $allDashes($frame) && $askedLines === 1 && field(pairsIn($frame), 'Core') === 'ok', $askedLines.' '.$frame);
list ($status, $said) = application(array('-k'));
file_put_contents(mustBeInstallFolder($managerPath), $managerText);
file_put_contents(mustBeInstallFolder($enginePath), $engineText);
list ($status, $frame) = plainFrame('root');
check('6.6 with the listener stopped it says no listener is running, with dashes & no zeros', $status === 0 && strpos($frame, 'No listener is running.') !== FALSE && $allDashes($frame), $frame);


// Part 7. The side that draws checks what it is handed. This suite is the Resource Manager now, at its socket, & answers with what it likes.
$crafted = function ($craftedLook, $craftedReply = NULL) use ($ManagerSocketDir, $webAccount) {
  $socketPath = $ManagerSocketDir.'/resource-manager.sock';
  if (file_exists($socketPath)) runCommand(array('mv', '-T', $socketPath, '/tmp/socket-'.bin2hex(random_bytes(6))));
  $listening = stream_socket_server('unix://'.$socketPath);
  chmod($socketPath, 0666);
  $statePath = mustBeInstallFolder($ManagerSocketDir.'/managers.state');
  file_put_contents($statePath, json_encode(array('CoreManagerPid' => getmypid(), 'StartTime' => time() - 5, 'Subordinates' => array('resource-manager' => getmypid(), 'worker-manager' => getmypid(), 'request-manager' => getmypid()))));
  $started = startCommand(glassWords('root'));
  $connection = @stream_socket_accept($listening, 10);
  if ($connection === FALSE) testStop('The looking glass asked this suite nothing.');
  list ($questionIsValid, $question) = decryptManagerMessage((string)fgets($connection, 65536), 'internal');
  if (!$questionIsValid or field($question, 'RequestType') !== 'look') testStop('The looking glass asked something other than a look.');
  fwrite($connection, encryptManagerMessage($craftedReply === NULL ? array('Approved' => TRUE, 'Look' => $craftedLook) : $craftedReply, 'internal').PHP_EOL);
  fclose($connection);
  list ($status, $said) = waitCommand($started);
  fclose($listening);
  return $said; };
$goodLook = array('Since' => time() - 3600, 'Budget' => 63, 'Load' => 137, 'Memory' => 61, 'JobCount' => 1, 'Jobs' => array(array('Name' => '', 'Ran' => 42, 'May' => 120)), 'Totals' => array('Done' => 1284, 'Failed' => 11, 'FellBack' => 6, 'GateRefused' => 9, 'Deferred' => 17, 'EndedByForce' => 0),
  'Disks' => array(array('Free' => 442381631488, 'Total' => 999653638144, 'State' => 'ok')));
$frame = $crafted($goodLook);
$everyByte .= $frame;
check('7.1 what a listener should answer is drawn, a load above the processors with it', preg_match('/^Budget    \[#{11}-{8}\]   63% used$/m', $frame) === 1 && preg_match('/^Load      \[#{19}\]  137%$/m', $frame) === 1 && preg_match('/^Job          \[#+-+\]  0:42 of 2:00$/m', $frame) === 1
  && field(pairsIn($frame), 'Done') === '1,284' && preg_match('/^Disk 1    412 GB free of 931 GB +ok$/m', $frame) === 1, $frame);
$markedLook = array('Since' => 'glassmark', 'Budget' => "\x1b[31mglassmark", 'Load' => 'glassmark', 'Memory' => array('glassmark'), 'JobCount' => 'glassmark', 'Jobs' => array(array('Name' => 'glassmark', 'Ran' => "\x1b[2J", 'May' => 'glassmark'), 'glassmark', array('Name' => array('glassmark'))),
  'Totals' => array('Done' => 'glassmark', 'Failed' => "\x1b]0;glassmark\x07", 'FellBack' => '7', 'GateRefused' => TRUE, 'Deferred' => 1.5, 'EndedByForce' => array()), 'Disks' => array(array('Free' => 'glassmark', 'Total' => 'glassmark', 'State' => 'glassmark'), 'glassmark'), 'glassmark' => 'glassmark');
$frame = $crafted($markedLook);
$everyByte .= $frame;
check('7.2 a word, an escape sequence, a number written as text & a list are each a dash where a number belongs, & a name nobody accepts is one too', stripos($frame, 'glassmark') === FALSE && strpos($frame, "\x1b") === FALSE && strpos($frame, "\x07") === FALSE && preg_match_all('/^(Budget|Load|Memory) +-$/m', $frame) === 3
  && preg_match('/^JOBS NOW  -$/m', $frame) === 1 && preg_match_all('/^- +- of -$/m', $frame) === 3 && array_diff_assoc($dashedTotals, pairsIn($frame)) === array() && preg_match_all('/^Disk [12] +- +-$/m', $frame) === 2 && preg_match('/^SINCE -$/m', $frame) === 1, $frame);
$frame = $crafted(array('Since' => time() + 86400, 'Budget' => 101, 'Load' => -1, 'Memory' => 1000, 'JobCount' => -3, 'Jobs' => array(array('Name' => '', 'Ran' => -1, 'May' => 0)), 'Totals' => array('Done' => -1, 'Failed' => 1e15, 'FellBack' => PHP_INT_MAX), 'Disks' => array(array('Free' => 0, 'Total' => 0, 'State' => 'unknown'))));
check('7.3 a number out of its bounds is a dash, a time to come is, & so is a disk nobody could measure', preg_match_all('/^(Budget|Load|Memory) +-$/m', $frame) === 3 && preg_match('/^SINCE -$/m', $frame) === 1 && preg_match('/^Job +- of -$/m', $frame) === 1 && array_diff_assoc($dashedTotals, pairsIn($frame)) === array()
  && preg_match('/^Disk 1 +- +unknown$/m', $frame) === 1, $frame);
$frame = $crafted(NULL, array('Approved' => TRUE, 'Reason' => 'glassmark', 'Look' => 'glassmark'));
check('7.4 an answer that holds no look is an earlier release\'s, whatever else it says', stripos($frame, 'glassmark') === FALSE && strpos($frame, 'earlier release') !== FALSE, $frame);
// The side that asks is the web server account's, so what it hands over is checked as if anybody had written it.
$handedOver = array('Listener' => 'running', 'Up' => "\x1b[2J", 'Managers' => array('Core' => 'glassmark', 'Resource' => "\x1b[31mok", 'Worker' => 'ok', 'Request' => 7), 'Look' => $markedLook, 'LookAge' => 'glassmark');
$frameText = implode("\n", lookingGlassFrame($handedOver, array(), TRUE)[1])."\n";
$otherText = implode("\n", lookingGlassFrame(array('Listener' => "\x1b[2Jglassmark", 'Managers' => 'glassmark', 'Look' => $goodLook), array(), TRUE)[1])."\n".implode("\n", lookingGlassFrame('glassmark', array(), TRUE)[1])."\n";
check('7.5 a word for the listener or a manager that is on no list is a dash, & nothing is read for a listener nobody named', stripos($frameText.$otherText, 'glassmark') === FALSE && strpos($frameText.$otherText, "\x1b") === FALSE && array_diff_assoc(array('Core' => '-', 'Resource' => '-', 'Worker' => 'ok', 'Request' => '-'), pairsIn($frameText)) === array()
  && strpos($otherText, '1,284') === FALSE && substr_count($otherText, 'Nobody could ask the listener.') === 2, $frameText.$otherText);
$markedTree = array('Name' => 'glassmarkPipeline', 'Ran' => 1, 'May' => 2);
unset($EngineAcceptedPipelines['glassmarkPipeline']);
check('7.6 a pipeline\'s name is drawn only where the contract the drawing side reads accepts it', checkedGlassLists(array('Jobs' => array($markedTree, array('Name' => 'Video', 'Ran' => 1, 'May' => 2))))[0] === array(array('Name' => NULL, 'Ran' => 1, 'May' => 2), array('Name' => 'Video', 'Ran' => 1, 'May' => 2)));


// Part 8. Left open, ten thousand looks leave its memory & the listener's where a hundred did.
file_put_contents(mustBeInstallFolder($ManagerSocketDir.'/managers.state'), '[]');
list ($status, $said) = application(array('-l'));
if ($status !== 0 or !listenerSettles()) testStop('The listener could not be started again. '.$said);
$residentKilobytes = function ($processId) { return (preg_match('/^VmRSS:\s+([0-9]+) kB$/m', (string)@file_get_contents('/proc/'.$processId.'/status'), $rssMatch) === 1) ? (int)$rssMatch[1] : 0; };
$keptLook = array('Pid' => 0, 'EarlierPid' => 0, 'Question' => FALSE, 'AskedAt' => 0.0, 'Look' => NULL, 'AnsweredAt' => 0.0);
$resourcePid = managersNow()['resource-manager'];
$memoryAt = array();
$framesDrawn = 0;
for ($index = 1; $index <= 10000; $index++) {
  if (lookingGlassFrame(lookAtListener($keptLook, 5.0), array(), TRUE)[0]) $framesDrawn++;
  if ($index === 100 or $index === 10000) {
    gc_collect_cycles();
    $memoryAt[$index] = array('Its own' => memory_get_usage(), 'The listener' => $residentKilobytes($resourcePid)); } }
check('8.1 ten thousand looks leave its memory & the listener\'s where a hundred did', $framesDrawn === 10000 && $memoryAt[10000]['Its own'] - $memoryAt[100]['Its own'] < 65536 && $memoryAt[100]['The listener'] > 0 && $memoryAt[10000]['The listener'] - $memoryAt[100]['The listener'] < 1024, $framesDrawn.' '.json_encode($memoryAt));
list ($status, $said) = application(array('-k'));

check('9.1 no marked name is in anything it wrote, in '.number_format(strlen($everyByte)).' bytes', stripos($everyByte, 'glassmark') === FALSE && strlen($everyByte) > 20000, substr((string)stristr($everyByte, 'glassmark'), 0, 200));
finish('test_looking_glass');
