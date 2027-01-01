<?php
// HRProprietary Engine, from HRConvert2 v4.5.1. The suite of the time the listener gives an operation, Purple_Team NCR-0096.
//
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_budgets-cli.php
// Run it from the application's root, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run. It needs bubblewrap, a quiet machine & no network.
//
//   sudo HRP_SHIPPED_FIGURES=1 bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_budgets-cli.php
// This way it leaves the listener's figures as the application ships them, so what it asks for works for four minutes at a time, & it asks for one operation that works for longer than
// a session is kept. It takes about twenty minutes. A run without it lowers --Default Expected Runtime--, --Worker Stale Grace Period-- & --Worker Reap Interval--, & takes about five.
//
// The listener ends what outlives the time it was given. An operation is given --Default Expected Runtime-- as it begins, & until HRConvert2 v4.5.1 it was given no more, so the listener
// ended each about three minutes after it began, whatever --Maximum Per Conversion Runtime-- allowed its commands. Each command now asks for its own time as it is about to run.
//
// Part 1 reads the figures the application ships, in config.php & in the template it is written from. Part 2 lifts what an operation asks & what the listener answers, & has thousands of
// operations run under settings chosen at random, on a clock of its own. Part 3 installs the application, starts its listener & asks for one of each kind of thing a tool is run for, each
// in a session of its own, with a stand-in for each tool that works for longer than an operation is first given. Two workflows run beside them, with steps of one file & of two.
// Part 4 has a command outlive its type's own figure, a worker outlive its time & a worker go. Part 5 gives the listener a ceiling below a type's figure.
//
// What it starts is stopped, & what it wrote is memory that is gone when the contained run ends.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & starts its listener, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
$scratch = requireContainment();
require 'Documentation/Build/Tests/testtools-cli.php';
requireExtension('posix', 'the listener goes by who a process is');
$engineFile = $tree.'/Resources/Engine/engine.php';
$entryPoint = testEntryPoint($tree);
$figuresAreShipped = (getenv('HRP_SHIPPED_FIGURES') === '1');

// What the Engine would have set before the functions lifted here ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$TestLog = array();
liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare'), array());

// Reads a setting a file of settings gives a whole number, or stops the suite.
function settingIn($settingsPath, $settingName) {
  if (preg_match('/^\$'.$settingName.' = ([0-9]+);/m', (string)@file_get_contents($settingsPath), $settingMatch) !== 1) testStop($settingsPath.' gives $'.$settingName.' no whole number.');
  return (int)$settingMatch[1]; }
// Reads --Maximum Per Conversion Runtime--, each type beside its seconds.
function typeFiguresIn($settingsPath) {
  if (preg_match('/^\$MaximumPerConversionRuntime = array\((.*?)\);/ms', (string)@file_get_contents($settingsPath), $listMatch) !== 1 or preg_match_all('/\'([A-Za-z]+)\' *=> *([0-9]+)/', $listMatch[1], $typeMatches) < 1) testStop($settingsPath.' gives no type a time.');
  return array_map('intval', array_combine($typeMatches[1], $typeMatches[2])); }


// Part 1. The figures the application ships agree with each other, in the file it ships & in the one a configuration is written from.
$shippedPaths = array_values(array_filter(array($tree.'/Resources/config.php', $tree.'/Resources/Engine/config-template.php'), 'is_file'));
$shippedFigures = array();
foreach ($shippedPaths as $shippedPath) {
  $figures = array('Types' => typeFiguresIn($shippedPath));
  foreach (array('DefaultPerConversionRuntime', 'DefaultExpectedRuntime', 'MaxExpectedRuntime', 'MaxRuntimeExtensions', 'WorkerStaleGracePeriod', 'WorkerReapInterval') as $settingName) $figures[$settingName] = settingIn($shippedPath, $settingName);
  $shippedFigures[basename($shippedPath)] = $figures; }
$shortTypes = array();
foreach ($shippedFigures as $shippedName => $figures) foreach ($figures['Types'] + array('Default' => $figures['DefaultPerConversionRuntime']) as $typeName => $typeSeconds) if ($typeSeconds > $figures['MaxExpectedRuntime']) $shortTypes[] = $shippedName.' '.$typeName.' '.$typeSeconds.' > '.$figures['MaxExpectedRuntime'];
check('1.1 as shipped, --Maximum Expected Runtime-- is no less than any type is allowed', count($shippedFigures) > 0 && $shortTypes === array(), implode(', ', $shortTypes));
check('1.2 as shipped, an operation is given at first no more than it may be, & each file ships the same figures', count(array_unique(array_map('json_encode', $shippedFigures))) === 1 && $figures['DefaultExpectedRuntime'] > 0 && $figures['DefaultExpectedRuntime'] <= $figures['MaxExpectedRuntime'], json_encode($shippedFigures));


// Part 2. An operation & the listener, each lifted into a namespace whose clock is this suite's. What an operation asks for reaches the listener a moment later.
$Now = 1000000.0;
$Registry = array();
$askedCount = 0;
eval('namespace sim; function time() { return (int)floor($GLOBALS[\'Now\']); } function readProcessStartTime($processId) { return 1; } function managerProcessIsAlive($processId) { return TRUE; }'
  .' function requestConversionBudget($conversionCost, $expectedRuntime) { $GLOBALS[\'Now\'] += mt_rand(1, 300) / 1000; list ($isBegun, $token) = registerTrackedWorker($GLOBALS[\'Registry\'], 4242, $conversionCost, $expectedRuntime); $GLOBALS[\'Now\'] += mt_rand(1, 300) / 1000; return array($isBegun, $token); }'
  .' function requestRuntimeExtension($budgetToken, $requestedSeconds, $countFromNow = FALSE) { $GLOBALS[\'askedCount\']++; $GLOBALS[\'Now\'] += mt_rand(1, 300) / 1000; list ($isGiven) = renewTrackedWorker($GLOBALS[\'Registry\'], $budgetToken, $requestedSeconds); $GLOBALS[\'Now\'] += mt_rand(1, 300) / 1000; return $isGiven; }');
$askingFunctions = functionsHeld($engineFile, array('renewOperationBudget', 'budgetCommandRuntime', 'renewCommandTime', 'describeRuntimeLimit', 'renewTrackedWorker'));
liftFunctionsInto('sim', $engineFile, array_merge(array('evaluateBudgetRequest', 'registerTrackedWorker', 'findStaleWorkers', 'takeOperationBudget'), $askingFunctions), array('register_shutdown_function'));
check('2.1 a command asks the listener for its own time, & the listener answers one that asks', count($askingFunctions) === 5, implode(', ', $askingFunctions));
// A tree from before has a command that asks nobody, so it is limited by its type's figure alone.
if (count($askingFunctions) !== 5) eval('namespace sim; function budgetCommandRuntime($runtimeIsLimited, $runtimeSeconds) { return array($runtimeIsLimited, $runtimeSeconds); } function renewOperationBudget($secondsNeeded) { return 0; } function renewCommandTime($command) { return 0; }');
$DefaultConversionCost = 10;
$MaxRuntimeExtensions = 3;
$MaxConcurrentWorkers = 0;
$BudgetReleaseIsArmed = TRUE;

// Runs one operation of so many commands, each with its type's figure & how much of it the command takes. A pipeline builds each command as it is about to run it, or all of them before it runs
// the first, & may run one twice. Gives back what went wrong.
function runOperation($commands, $betweenThem, $areBuiltFirst = FALSE) {
  global $Now, $Registry, $BudgetToken, $BudgetTokenIsReleased, $MaxExpectedRuntime, $WorkerStaleGracePeriod, $DefaultExpectedRuntime;
  $Registry = $built = $wrong = array();
  $BudgetToken = '';
  $BudgetTokenIsReleased = TRUE;
  $Now += mt_rand(0, 999) / 1000;
  if (\sim\takeOperationBudget('suite') !== TRUE) return array('it was not begun');
  // The listener may look at any moment, so what matters is whether it would find the worker overdue at the last moment of each stretch.
  $isOverdue = function () use (&$BudgetToken) { list (, $staleWorkers) = \sim\findStaleWorkers($GLOBALS['Registry'], (int)$GLOBALS['WorkerStaleGracePeriod']); return isset($staleWorkers[$BudgetToken]); };
  $given = $MaxExpectedRuntime + $WorkerStaleGracePeriod;
  $build = function ($index) use ($commands, $given, &$built, &$wrong) {
    $typeSeconds = $commands[$index][0];
    list ($isLimited, $heldTo) = \sim\budgetCommandRuntime($typeSeconds > 0, $typeSeconds);
    if ($typeSeconds > 0 && $typeSeconds <= $given && (!$isLimited or $heldTo !== $typeSeconds)) $wrong[] = 'command '.$index.' of '.$typeSeconds.' s was held to '.$heldTo;
    if (($typeSeconds === 0 or $typeSeconds > $given) && (!$isLimited or $heldTo !== $given)) $wrong[] = 'command '.$index.' of '.$typeSeconds.' s was held to '.$heldTo.' where the settings give '.$given;
    $built[$index] = $isLimited ? $heldTo : 86400; };
  if ($areBuiltFirst) foreach (array_keys($commands) as $index) $build($index);
  foreach ($commands as $index => list ($typeSeconds, $shareTaken, $timesRun)) {
    if ($isOverdue()) $wrong[] = 'it is overdue as command '.$index.' is about to ask';
    if (!$areBuiltFirst) $build($index);
    for ($run = 0; $run < $timesRun && $wrong === array(); $run++) {
      \sim\renewCommandTime('cd \'/work\' && \'/usr/bin/timeout\' '.$built[$index].' \'/usr/bin/nice\' -n 5 tool');
      // It starts a moment after it was given its time, & takes a part of it or all.
      $Now += mt_rand(0, 100) / 1000 + $built[$index] * $shareTaken;
      if ($isOverdue()) $wrong[] = 'the listener ends it while command '.$index.' of '.$typeSeconds.' s runs, or as it ends';
      \sim\renewOperationBudget($DefaultExpectedRuntime);
      $Now += $betweenThem * mt_rand(0, 1000) / 1000; }
    if ($wrong !== array()) break; }
  return $wrong; }

mt_srand(451);
list ($DefaultExpectedRuntime, $MaxExpectedRuntime, $WorkerStaleGracePeriod) = array($figures['DefaultExpectedRuntime'], $figures['MaxExpectedRuntime'], $figures['WorkerStaleGracePeriod']);
$faults = array();
foreach ($figures['Types'] + array('Default' => $figures['DefaultPerConversionRuntime']) as $typeName => $typeSeconds) foreach (array(1, 0.5, 0.01) as $shareTaken) if (($wrong = runOperation(array_fill(0, 3, array($typeSeconds, $shareTaken, 1)), 60)) !== array()) $faults[] = $typeName.': '.$wrong[0];
check('2.2 with the figures as shipped, a command of every type has all of its type\'s time, three times over in one operation, & the listener ends none', $faults === array(), count($faults).' did not, as '.implode('; ', array_slice($faults, 0, 4)));
$faults = array();
$commandCount = $askedCount = 0;
for ($trial = 0; $trial < 4000; $trial++) {
  list ($DefaultExpectedRuntime, $MaxExpectedRuntime, $WorkerStaleGracePeriod) = array(mt_rand(1, 300), mt_rand(1, mt_rand(1, 9000)), mt_rand(0, 120));
  $commands = array();
  for ($index = mt_rand(1, 12); $index > 0; $index--) $commands[] = array(mt_rand(0, 9) === 0 ? 0 : mt_rand(1, mt_rand(1, 9000)), mt_rand(0, 2) === 0 ? 1 : mt_rand(0, 1000) / 1000, mt_rand(1, 2));
  $commandCount += array_sum(array_column($commands, 2));
  // What happens between two commands takes less than an operation is given at first, or the settings would have ended it on any version.
  if (($wrong = runOperation($commands, min($DefaultExpectedRuntime, $MaxExpectedRuntime) * 0.5, $trial % 2 === 1)) !== array()) $faults[] = json_encode(array($DefaultExpectedRuntime, $MaxExpectedRuntime, $WorkerStaleGracePeriod)).' '.$wrong[0]; }
check('2.3 nor under 4000 settings chosen at random, whether each command is built as it is run or all of them first, & one that may take longer than --Maximum Expected Runtime-- has that & the grace period', $faults === array(), count($faults).' did not, as '.implode('; ', array_slice($faults, 0, 4)));
check('2.4 & no command asks more than three times, so '.$commandCount.' commands asked '.$askedCount.' times', count($askingFunctions) === 5 && $askedCount <= 3 * $commandCount, (string)$askedCount);
// The listener's own answers.
list ($DefaultExpectedRuntime, $MaxExpectedRuntime, $WorkerStaleGracePeriod) = array(120, 900, 60);
$refusedFor = array();
foreach (array(1, 900, 901, 7200) as $askedSeconds) list ($refusedFor[$askedSeconds]) = \sim\evaluateBudgetRequest(array('RemainingBudget' => 100), array(), 10, $askedSeconds);
list ($isRefused) = \sim\evaluateBudgetRequest(array('RemainingBudget' => 9), array(), 10, 1);
$Registry = array();
list ($isBegun, $longToken) = \sim\registerTrackedWorker($Registry, 4242, 10, 7200);
check('2.5 the listener refuses no operation for the time it asks for, & gives it no more than --Maximum Expected Runtime--', $refusedFor === array(1 => TRUE, 900 => TRUE, 901 => TRUE, 7200 => TRUE) && $isBegun && $Registry[$longToken]['ExpectedRuntime'] === 900, json_encode(array($refusedFor, $Registry)));
check('2.6 & it still refuses one that costs more than is left', $isRefused === FALSE);
$lastSeconds = array();
foreach (array(959, 961) as $secondsLater) {
  $Now += $secondsLater - (count($lastSeconds) > 0 ? 959 : 0);
  list (, $staleWorkers) = \sim\findStaleWorkers($Registry, 60);
  $lastSeconds[] = isset($staleWorkers[$longToken]) ? (bool)$staleWorkers[$longToken]['IsOverdue'] : NULL; }
check('2.7 a worker that asks for nothing more is overdue once its time & the grace period are over, & not before', $lastSeconds === array(NULL, TRUE), json_encode($lastSeconds));
// A pipeline that says in words of its own that a command ran out of time is told how long that one had, & which setting to raise.
list ($DefaultExpectedRuntime, $MaxExpectedRuntime, $WorkerStaleGracePeriod) = array(6, 14, 4);
$Registry = $saidOfLimit = array();
$BudgetToken = '';
$BudgetTokenIsReleased = TRUE;
if (functionsHeld($engineFile, array('lastCommandLimit')) !== array()) {
  liftFunctionsInto('sim', $engineFile, array('lastCommandLimit'), array());
  \sim\takeOperationBudget('suite');
  foreach (array(60, 10, 0) as $typeSeconds) {
    \sim\budgetCommandRuntime($typeSeconds > 0, $typeSeconds);
    $saidOfLimit[$typeSeconds] = \sim\lastCommandLimit(); } }
check('2.8 a command that was stopped is said to have had the time it was given, by the setting that gave it that', $saidOfLimit === array(60 => array(18, '--Maximum Expected Runtime--'), 10 => array(10, '--Maximum Per Conversion Runtime--'), 0 => array(18, '--Maximum Expected Runtime--')), json_encode($saidOfLimit));


// Part 3. The application is installed, its listener started, & every tool is a stand-in that works for longer than an operation is given at first.
if (strpos((string)@file_get_contents($tree.'/'.$entryPoint), '$_POST[\'convertSelected\']') === FALSE or preg_match('/^\$EngineDispatchDirection = \'work-downward\';$/m', (string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php')) === 1) {
  check('the application takes no request to convert a file, or opens no listener, so nothing is asked of it here', is_file($tree.'/'.$entryPoint));
  finish('test_budgets'); }
requireQuietMachine();
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account to serve the application as. Nothing was run.');
requireSandboxAs($webAccount['uid'], $webAccount['gid'], 'www-data');
list ($applicationName, $entryPoint, $hosted) = hostApplication($tree);
$budgetSettings = array('TotalResourceBudget' => '1000000', 'ReserveResourcePercentage' => '0', 'Verbose' => 'TRUE');
if (!$figuresAreShipped) $budgetSettings = array_merge($budgetSettings, array('DefaultExpectedRuntime' => '6', 'WorkerStaleGracePeriod' => '4', 'WorkerReapInterval' => '1'));
giveSettings($hosted.'/Resources/config.php', array_merge(array('VirusScan' => 'FALSE', 'AllowUserVirusScan' => 'TRUE', 'AllowBootableIsoImage' => 'TRUE', 'AllowUserIdentify' => 'TRUE', 'AllowUserURLDownload' => 'TRUE', 'UserPDFWorkArr' => 'array(\'pdf\', \'png\', \'txt\', \'docx\')'), $budgetSettings));
if (preg_match('/^\$ConvertLoc = \'(\/DATA\/[A-Za-z0-9]+)\';/m', (string)@file_get_contents($hosted.'/Resources/config.php'), $locationMatch) !== 1) testStop('The configuration names no data location this suite can read.');
$dataLocation = mustBeInstallFolder($locationMatch[1]);
list ($fixStatus, $fixSaid) = runHosted($hosted, $entryPoint, array('-fp'));
$installed = $dataLocation.'/Application';
$configPath = $installed.'/Resources/config.php';
if (!is_file($installed.'/'.$entryPoint) or !is_file($configPath)) testStop('The application could not be installed. '.substr($fixSaid, -1500));
$givenAtFirst = settingIn($configPath, 'DefaultExpectedRuntime') + settingIn($configPath, 'WorkerStaleGracePeriod');
$endedBy = $givenAtFirst + settingIn($configPath, 'WorkerReapInterval') + 1;

// A stand-in works for as long as it is told in a file, & only a second where all it is asked is what a file is. Resvg fails, so Inkscape is asked after it, & so does Workbench with a hollow
// model, so Cycles is. The first that is handed a file called killed is ended by a KILL, so it is run once more.
$program = standInProgram('!is_dir(\'/in\') && !is_dir(\'/out\') && !is_dir(\'/work\')', standInWrites().<<<'WORKS'
$words = implode(' ', $given);
$isAsked = ($tool === 'ffprobe' or $tool === 'pdfinfo' or ($tool === 'file' && !in_array('--mime', $given, TRUE)) or (($tool === 'magick' or $tool === '7z') && in_array($given[0], array('identify', 'l'), TRUE)) or ($tool === 'dasel' && strpos($words, 'typeOf') !== FALSE));
$seconds = json_decode((string)file_get_contents('/usr/local/bin/.seconds'), TRUE);
sleep($isAsked ? 1 : (isset($seconds[$tool]) ? $seconds[$tool] : $seconds['']));
if ($tool === 'resvg' or (strpos($words, 'hollow') !== FALSE && strpos($words, 'workbench') !== FALSE)) exit(3);
if (strpos($words, 'killed') !== FALSE) {
  $pipe = fopen('/usr/local/bin/.dies', 'rn');
  if (is_resource($pipe) && trim((string)fgets($pipe)) === 'die') exec('kill -9 '.getmypid()); }
if ($tool === 'curl') $prints = "\n200\n";
foreach ($writes as $target => $contents) @file_put_contents($target, $contents);
print($prints);
WORKS
);
putStandInsInPlace(strtolower($applicationName), $program);
foreach (array('/usr/local/bin/curl', $installed.'/Resources/Pipelines/ScanCore/ScanCore/ScanCore.php') as $standInPath) if ((strpos($standInPath, '/DATA/') !== 0 or is_file($standInPath)) && (file_put_contents($standInPath, $program) !== strlen($program) or !chmod($standInPath, 0755))) testStop('No stand-in could be put at '.$standInPath.'.');
if (!posix_mkfifo('/usr/local/bin/.dies', 0666) or !chmod('/usr/local/bin/.dies', 0666)) testStop('The pipe .dies could not be made.');
$diesPipe = fopen('/usr/local/bin/.dies', 'r+');
fwrite($diesPipe, "die\n");
// How long each tool works for. As shipped, a type allowed two minutes or three has less than that, so only an operation that runs two such tools outlives what the listener first gives.
function tellSeconds($seconds) { if (file_put_contents('/usr/local/bin/.seconds', json_encode($seconds)) === FALSE) testStop('The stand-ins could not be told how long to work.'); }
$worksFor = $figuresAreShipped ? 240 : $endedBy + 4;
// Two tools that make one model share one turn of their type's figure, as every attempt of one pipeline does where two claim a conversion, & the pages of a scan share OCR's.
tellSeconds($figuresAreShipped ? array('' => 240, 'xelatex' => 105, 'pandoc' => 105, 'dot' => 105, 'msgconvert' => 105, 'openscad' => 165, 'assimp' => 140, 'python3.14' => 140, 'tesseract' => 110, 'zip' => 110, '7z' => 210, 'file' => 70) : array('' => $worksFor));

$secretKey = readInstallSecret($dataLocation.'/Secrets/'.$applicationName.'-secret.php');
$pagePath = '/HRProprietary/'.$applicationName.'/'.$entryPoint;
// Gives types a time of their own in the installation, or every type & the default the same.
function giveTypes($typeSeconds, $everySeconds = 0) {
  global $configPath;
  $configText = (string)file_get_contents($configPath);
  if ($everySeconds > 0) $configText = preg_replace_callback('/^\$MaximumPerConversionRuntime = array\(.*?\);/ms', function ($found) use ($everySeconds) { return preg_replace('/(=> *)[0-9]+/', '${1}'.$everySeconds, $found[0]); }, preg_replace('/^(\$DefaultPerConversionRuntime = )[0-9]+/m', '${1}'.$everySeconds, $configText));
  foreach ($typeSeconds as $typeName => $seconds) $configText = preg_replace_callback('/^\$MaximumPerConversionRuntime = array\(.*?\);/ms', function ($found) use ($typeName, $seconds) { return preg_replace('/(\''.$typeName.'\' *=> *)[0-9]+/', '${1}'.$seconds, $found[0]); }, $configText);
  if (file_put_contents($configPath, $configText) !== strlen($configText)) testStop('The installation could not be given other figures for its types.');
  $given = typeFiguresIn($configPath);
  foreach ($typeSeconds as $typeName => $seconds) if (field($given, $typeName) !== $seconds) testStop('The installation could not be given another figure for '.$typeName.'.'); }
// Reads the lines the application's log has of something, across every file of it.
function linesLogged($pattern) { global $dataLocation; $lines = array(); foreach ((array)glob($dataLocation.'/Logs/*.txt') as $logPath) $lines = array_merge($lines, preg_grep($pattern, explode("\n", (string)file_get_contents((string)$logPath)))); return array_values($lines); }
// Stops the listener, gives the installation the settings named & starts it again. Gives back whether it runs.
function restartListener($settings) {
  global $hosted, $entryPoint, $configPath, $dataLocation;
  runHosted($hosted, $entryPoint, array('-k'));
  if (count($settings) > 0) giveSettings($configPath, $settings);
  list ($startStatus) = runHosted($hosted, $entryPoint, array('-l'));
  for ($attempt = 0; $attempt < 40; $attempt++) {
    $managerState = json_decode((string)@file_get_contents($dataLocation.'/Sockets/managers.state'), TRUE);
    if ($startStatus === 0 && count((array)field($managerState, 'Subordinates')) === 3) return TRUE;
    usleep(250000); }
  return FALSE; }
// Every file a session may be sent, & those a request names, with or without what they end in.
$Uploads = array_merge(toolUploads(), array('killed.wav' => 'killed', 'hollow.obj' => toolUploads()['shape.obj']));
function filesNamedIn($fields) { global $Uploads; return array_values(array_filter(array_keys($Uploads), function ($fileName) use ($fields) { return in_array($fileName, $fields, TRUE) or in_array(pathinfo($fileName, PATHINFO_FILENAME), $fields, TRUE); })); }
// Makes a session & sends it the files named. Gives back its tokens, its folder & what serves it.
function makeSession($fileNames) {
  global $tree, $secretKey, $webAccount, $pagePath, $dataLocation, $Uploads;
  list ($tokenOne, $tokenTwo) = issueTokens($tree, $secretKey);
  $session = array('Tokens' => array('Token1' => $tokenOne, 'Token2' => $tokenTwo), 'Served' => startServing($webAccount), 'Folder' => '');
  $foldersBefore = (array)glob($dataLocation.'/Sessions/*/*', GLOB_ONLYDIR);
  list ($sentStatus, , $answer) = askServed($session['Served'], $pagePath, $session['Tokens'], array_intersect_key($Uploads, array_flip($fileNames)));
  $foldersNow = array_values(array_diff((array)glob($dataLocation.'/Sessions/*/*', GLOB_ONLYDIR), $foldersBefore));
  if (count($foldersNow) === 1) $session['Folder'] = $foldersNow[0];
  if ($session['Folder'] === '' or array_diff($fileNames, namesIn($session['Folder'])) !== array()) testStop(implode(', ', $fileNames).' could not be uploaded. The application answered '.$sentStatus.': '.substr($answer, 0, 300));
  return $session; }
// Asks for each thing named in a session of its own, so many at a time, because what serves a request is what the listener ends. Gives back for each the status, the answer, the seconds it
// took, its session's folder & what PHP raised.
function askTogether($asked, $atOnce) {
  global $pagePath;
  $waiting = $asked;
  $running = $results = array();
  while (count($waiting) > 0 or count($running) > 0) {
    while (count($waiting) > 0 && count($running) < $atOnce) {
      reset($waiting);
      $key = key($waiting);
      $fields = $waiting[$key];
      unset($waiting[$key]);
      $running[$key] = makeSession(filesNamedIn($fields));
      $running[$key]['Began'] = microtime(TRUE);
      $running[$key]['Connection'] = sendServed($running[$key]['Served'], $pagePath.'?noGui=1', array_merge($running[$key]['Tokens'], $fields));
      $running[$key]['Answered'] = '';
      if (!is_resource($running[$key]['Connection'])) testStop('Nothing answered a request that was to be asked with others.'); }
    $ready = array_column($running, 'Connection');
    $none = NULL;
    if ((int)@stream_select($ready, $none, $none, 1) < 1) continue;
    foreach ($running as $key => $session) if (in_array($session['Connection'], $ready, TRUE)) {
      $piece = (string)fread($session['Connection'], 65536);
      $running[$key]['Answered'] .= $piece;
      if ($piece !== '' or !feof($session['Connection'])) continue;
      fclose($session['Connection']);
      list ($askedStatus, , $answer) = partsOfAnswer($running[$key]['Answered']);
      $results[$key] = array('Status' => $askedStatus, 'Answer' => $answer, 'Took' => microtime(TRUE) - $session['Began'], 'Folder' => $session['Folder'], 'Raised' => stopServing($session['Served']));
      unset($running[$key]); } }
  return $results; }
// Says whether a session holds what was to be made in it, each a name & what it holds or a pattern of it.
function holdsWhatWasMade($folder, $expected) {
  foreach ($expected as $fileName => $contents) {
    $foundAt = is_file($folder.'/'.$fileName) ? $folder.'/'.$fileName : (is_dir($folder) ? inFolder($folder, $fileName) : '');
    $held = ($foundAt === '') ? '' : (string)file_get_contents($foundAt);
    if ($contents[0] === '/' ? preg_match($contents, $held) !== 1 : $held !== $contents) return FALSE; }
  return TRUE; }

// A type is given little more than one tool of it takes, so a command that is given its time before an earlier one has run, or once for two runs, is ended.
if (!$figuresAreShipped) giveTypes(array('Model' => 2 * $worksFor + 4, 'OCR' => 3 * $worksFor + 4), $worksFor + 4);
check('3.1 -l starts the listener', restartListener(array()));
// Two workflows, each in a process of its own once it has been asked for: steps of one file, & a step of two files together after one of each.
$workflows = array('one file' => array(array('sound.wav'), array(array('Operation' => 'Convert', 'Options' => array('Extension' => 'ogg', 'Filename' => 'flow')), array('Operation' => 'Archive', 'Options' => array('Extension' => 'zip', 'Filename' => 'packed'))), array('flow.ogg' => 'MADE BY ffmpeg', 'packed.zip' => '/^MADE BY zip/')),
  'two files together' => array(array('letter.txt', 'notes.md'), array(array('Operation' => 'Archive', 'Mode' => 'together', 'Options' => array('Extension' => 'zip', 'Filename' => 'both')), array('Operation' => 'Extract')), array('both.zip' => 'MADE BY zip of letter.txt, notes.md', 'inside.txt' => 'MADE BY 7z')));
$workflowsRun = (strpos((string)file_get_contents($tree.'/'.$entryPoint), '$_POST[\'workflowDocument\']') !== FALSE);
$askHow = function ($session, $fields) use ($pagePath) {
  list (, , $answer) = askServed($session['Served'], $pagePath.'?noGui=1', array_merge($session['Tokens'], $fields));
  return preg_match('/^\{"Workflow".*$/m', $answer, $line) === 1 ? (array)json_decode($line[0], TRUE)['Workflow'] : array('State' => 'refused', 'Answer' => substr($answer, 0, 300)); };
$workflowSessions = array();
if ($workflowsRun) foreach ($workflows as $label => list ($workflowFiles, $steps)) {
  $workflowSessions[$label] = makeSession($workflowFiles);
  $startedAs = $askHow($workflowSessions[$label], array_merge(array('workflowDocument' => json_encode(array('Format' => 'HRProprietary Workflow', 'Version' => 1, 'Name' => 'A suite\'s', 'Steps' => $steps))), selected('workflowFiles', $workflowFiles)));
  $workflowSessions[$label]['Began'] = microtime(TRUE);
  if (field($startedAs, 'State') === 'refused') testStop('The workflow of '.$label.' could not be started. '.$startedAs['Answer']); }
// One request for each kind of thing a tool is run for, one that a KILL ends, so it is run again, & a file fetched from an address.
$requests = toolRequests();
foreach ($requests as $index => $request) if (isset($request[4]) && $request[0] === 'Preview') $requests[$index] = array($request[0], $request[1], array_merge($request[2], selected('filesToPreview', array('hollow.obj'))), array('hollow.jpg' => 'MADE BY blender'));
$requests[] = array('Audio', 'a wav as an mp3, whose tool is killed & run once more', conversionOf('killed.wav', 'mp3', 'Audio'), array('made.mp3' => 'MADE BY ffmpeg'));
$requests[] = array('Files', 'a file from an address', array('userURLDownload' => 'https://93.184.216.34/fetched.mp4'), array('fetched.mp4' => 'MADE BY curl'));
$results = askTogether(array_column($requests, 2), $figuresAreShipped ? 60 : 14);
$raised = $longer = array();
foreach ($requests as $index => list ($pipeline, $label, , $expected)) {
  $result = $results[$index];
  if ($result['Raised'] !== '') $raised[] = $result['Raised'];
  if ($result['Took'] > $endedBy) $longer[] = $pipeline;
  check('3.'.($index + 2).' '.$pipeline.', '.$label.': it finishes, in '.round($result['Took']).' s', $result['Status'] === 200 && $result['Answer'] !== '' && strpos($result['Answer'], 'ERROR'.'!!!') === FALSE && holdsWhatWasMade($result['Folder'], $expected),
    $result['Status'].' after '.round($result['Took'], 1).' s, '.json_encode(namesIn($result['Folder'])).' '.substr($result['Answer'], 0, 200)); }
$number = count($requests) + 2;
$kindsWanted = array('Audio', 'OCR', 'Archiver', 'Extractor', 'Metadata', 'Preview', 'PDF', 'Identify', 'Files', 'ClamAV', 'ScanCore');
check('3.'.$number.' '.count($longer).' of those worked for longer than the '.$givenAtFirst.' s the listener first gives an operation & every kind of operation that takes a budget is one of them', array_diff($kindsWanted, $longer) === array(), 'Not '.implode(', ', array_diff($kindsWanted, $longer)));
foreach ($workflowSessions as $label => $session) {
  $number++;
  for ($status = array('State' => 'starting'), $deadline = $session['Began'] + 1800; in_array(field($status, 'State'), array('starting', 'running'), TRUE) && microtime(TRUE) < $deadline; sleep(1)) $status = $askHow($session, array('workflowStatus' => '1'));
  $wentWell = (field($status, 'State') === 'finished' && array_filter((array)field($status, 'Steps'), function ($step) { return !is_array($step) or field($step, 'Errors') !== FALSE; }) === array());
  check('3.'.$number.' a workflow\'s step of '.$label.', & the step after it: it finishes, in '.round(microtime(TRUE) - $session['Began']).' s', $wentWell && holdsWhatWasMade($session['Folder'], $workflows[$label][2]), json_encode(namesIn($session['Folder'])).' '.substr(json_encode($status), 0, 500));
  $said = stopServing($session['Served']);
  if ($said !== '') $raised[] = $said; }
$number++;
$endings = linesLogged('/Worker Manager ended process|outlived|overdue/i');
check('3.'.$number.' the listener ended none of them', $endings === array() && count(linesLogged('/holds budget token/')) >= count($requests), count($endings).' ended, as '.substr((string)reset($endings), 0, 300));


// Part 4. What still ends. A command is ended once its type's own time is over, whatever the listener would give it. Its worker answers.
$videoSeconds = $figuresAreShipped ? 200 : 5;
$asAudio = array('Audio' => conversionOf('sound.wav', 'mp3', 'Audio'));
giveTypes(array('Video' => $videoSeconds));
tellSeconds(array('' => $videoSeconds + 60));
if (!restartListener(array())) testStop('The listener did not start again.');
$result = askTogether($asAudio, 1)['Audio'];
check('4.1 a command that outlives its type\'s '.$videoSeconds.' s is ended there, & the request is answered', $result['Status'] === 200 && $result['Took'] >= $videoSeconds && $result['Took'] < $videoSeconds + 8 && !is_file($result['Folder'].'/made.mp3'), $result['Status'].' after '.round($result['Took'], 1).' s, '.json_encode(namesIn($result['Folder'])));
if ($result['Raised'] !== '') $raised[] = $result['Raised'];
// Two workers of the web server account's, as a request is one. One outlives the time it was given & asks for no more. The other's process ends, as one that is killed does.
$EffectiveConversionLimits = $JobOutcomes = array();
$ResourceAwarenessActive = TRUE;
$SecretKey = $secretKey;
$ManagerSocketDir = $dataLocation.'/Sockets';
$ManagerSocketTimeout = settingIn($installed.'/Resources/Engine/engineConfig.php', 'ManagerSocketTimeout');
$ManagerMessageSkew = settingIn($installed.'/Resources/Engine/engineConfig.php', 'ManagerMessageSkew');
eval('namespace job; function applicationSetting($name, $default) { return $default; } function storageQuotaOwner(...$arguments) { return \'\'; }');
liftFunctionsInto('job', $engineFile, array('deriveManagerKey', 'encryptManagerMessage', 'decryptManagerMessage', 'sendManagerMessage', 'buildManagerSocketPath'), array());
$beginWorker = function ($workedSeconds) { return startCommand(array('setpriv', '--reuid=www-data', '--regid=www-data', '--clear-groups', '--', 'sleep', (string)$workedSeconds)); };
$glass = function () use ($hosted, $entryPoint) { return runHosted($hosted, $entryPoint, array('--status', '--watch'))[1]; };
$restart = $figuresAreShipped ? array('WorkerStaleGracePeriod' => '4', 'WorkerReapInterval' => '1') : array();
if (!restartListener($restart)) testStop('The listener did not start again.');
$overdueWorker = $beginWorker(120);
$goneWorker = $beginWorker(2);
$beganAt = microtime(TRUE);
$areBegun = array();
foreach (array(array($overdueWorker, 2), array($goneWorker, 600)) as list ($startedWorker, $expectedSeconds)) $areBegun[] = field((array)field(\job\sendManagerMessage(\job\buildManagerSocketPath('request-manager'), array('RequestType' => 'budget', 'ConversionCost' => 1, 'ExpectedRuntime' => $expectedSeconds, 'WorkerPid' => (int)proc_get_status($startedWorker[0])['pid']), 'worker', 6), 1), 'Approved');
$whileTheyWork = $glass();
waitCommand($goneWorker);
list ($overdueStatus) = waitCommand($overdueWorker);
$tookSeconds = microtime(TRUE) - $beganAt;
for ($attempt = 0; $attempt < 20 && preg_match('/^JOBS NOW  0$/m', $glass()) !== 1; $attempt++) usleep(250000);
check('4.2 a worker that outlives the 2 s it was given & the 4 s of grace is still ended by the listener', $areBegun === array(TRUE, TRUE) && $overdueStatus !== 0 && $tookSeconds >= 6 && $tookSeconds < 12, json_encode(array($areBegun, $overdueStatus, round($tookSeconds, 1))));
check('4.3 & the budget of one whose process has gone is taken back', preg_match('/^JOBS NOW  2$/m', $whileTheyWork) === 1 && preg_match('/^JOBS NOW  0$/m', $glass()) === 1, substr($glass(), 0, 900));


// Part 5. An administrator's settings give a type less than its figure. The grace period is 4 seconds, & what an operation is first given is below the ceiling & then above it.
$ceilingSeconds = 14;
giveTypes(array('Video' => 600));
$ceilingSettings = array('MaxExpectedRuntime' => (string)$ceilingSeconds, 'DefaultExpectedRuntime' => '6', 'WorkerStaleGracePeriod' => '4', 'WorkerReapInterval' => '1');
if (!restartListener($ceilingSettings)) testStop('The listener did not start again.');
$endsAt = $ceilingSeconds + 4;
foreach (array('5.1' => array(6, $endsAt - 2, TRUE), '5.2' => array(6, 120, FALSE), '5.3' => array(30, 1, TRUE), '5.4' => array(30, 120, FALSE)) as $checkNumber => list ($firstSeconds, $toolSeconds, $itFinishes)) {
  if ($checkNumber === '5.3' && !restartListener(array('DefaultExpectedRuntime' => '30'))) testStop('The listener did not start again.');
  tellSeconds(array('' => $toolSeconds));
  $result = askTogether($asAudio, 1)['Audio'];
  if ($result['Raised'] !== '') $raised[] = $result['Raised'];
  $isMade = holdsWhatWasMade($result['Folder'], array('made.mp3' => 'MADE BY ffmpeg'));
  $found = $result['Status'].' after '.round($result['Took'], 1).' s, '.json_encode(namesIn($result['Folder'])).' '.substr($result['Answer'], 0, 200);
  if ($itFinishes) check($checkNumber.' with a ceiling of '.$ceilingSeconds.' s, & '.$firstSeconds.' given at first, one that takes '.$toolSeconds.' s finishes', $result['Status'] === 200 && $isMade, $found);
  else check($checkNumber.' & one that takes longer is not refused, runs until the ceiling & the grace period are over, & is ended then', !$isMade && $result['Took'] >= $endsAt && $result['Took'] < $endsAt + 8, $found); }
check('5.5 & the log says which setting ended it', count(linesLogged('/ran out of time.*--Maximum Expected Runtime--/')) >= 2, implode(' | ', array_slice(linesLogged('/ran out of time/'), 0, 2)));


// Part 6. An operation that works for longer than a session is kept, while others ask. The listener is off, because until v4.5.1 it would have ended the operation first.
if ($figuresAreShipped) {
  runHosted($hosted, $entryPoint, array('-k'));
  giveSettings($configPath, array('EnableResourceAwareness' => 'FALSE', 'DeleteThreshold' => '1'));
  tellSeconds(array('' => 200));
  $working = makeSession(array('sound.wav'));
  $visitor = makeSession(array('letter.txt'));
  $connection = sendServed($working['Served'], $pagePath.'?noGui=1', array_merge($working['Tokens'], $asAudio['Audio']));
  $sweptBy = array();
  for ($asked = 0; $asked < 12; $asked++) {
    sleep(15);
    $sweptBy[] = askServed($visitor['Served'], $pagePath)[0]; }
  $isThere = is_file($working['Folder'].'/sound.wav');
  stream_set_timeout($connection, 120);
  list ($askedStatus) = partsOfAnswer((string)stream_get_contents($connection));
  check('6.1 a session is there three minutes after it was last changed, though --File Deletion Age Threshold-- is 1 minute, because its operation is running', $isThere && $sweptBy === array_fill(0, 12, 200), json_encode($sweptBy));
  check('6.2 & what the operation made is placed there', $askedStatus === 200 && holdsWhatWasMade($working['Folder'], array('made.mp3' => 'MADE BY ffmpeg')), $askedStatus.' '.json_encode(namesIn($working['Folder'])));
  sleep(75);
  askServed($visitor['Served'], $pagePath);
  clearstatcache();
  check('6.3 & the session is swept a minute after that', !file_exists($working['Folder']), json_encode(namesIn($working['Folder'])));
  foreach (array($working, $visitor) as $session) if (($said = stopServing($session['Served'])) !== '') $raised[] = $said; }
else runHosted($hosted, $entryPoint, array('-k'));
check(($figuresAreShipped ? '6.4' : '5.6').' & PHP raised nothing in all of this', $raised === array(), substr(implode(' | ', $raised), 0, 400));

finish('test_budgets');
?>
