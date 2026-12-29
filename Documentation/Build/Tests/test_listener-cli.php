<?php
// HRProprietary Engine v5.1.7. The suite of the listener, from v5.1.7. It installs the application, starts its listener, holds each of
// its managers up in turn & asks for a budget as a job does, with --Require Resource Awareness-- off & then on. Purple_Team NCR-0037.
//
//   bash Documentation/Build/Tests/assemble-example.sh /path/to/a/new/folder
//   cd /path/to/a/new/folder
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_listener-cli.php
// Run it from the root of the assembled Example, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//
// ABOUT_RESOURCE_RATE_LIMITING.txt says only an explicit answer may refuse a conversion, & a listener that is slow or broken is not a
// budget that declined. A job keeps that rule, & from v5.1.7 so does each manager between a job & its answer. This suite copies the tree
// to /var/www/html/HRProprietary, writes its configuration with --config --repair, installs it with -fp & starts its listener with -l,
// each as root, as an administrator would. The job is the Engine's own requestConversionBudget(), lifted out of the tree, which asks the
// Request Manager's socket with the install secret the managers read. Each manager is held up with STOP & let go with CONT, & the Core
// Manager is held up too by a connection that says nothing, as NCR-0037's table has it. Each budget approved is handed back.
// The installation it makes is given the one setting a check rests on, --Core Manager Subprocess Poll Interval--, so a tree whose
// administrator changed it passes as one that is as shipped does.
// An application that hands its work downward opens no listener, so the Starter is held only to declaring that it does.
//
// It removes nothing. The listener it starts is stopped with -k, & what it wrote is memory that is gone when the contained run ends.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & starts its listener, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
requireContainment();
$contractText = (string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php');
if (preg_match('/^\$EngineApplicationName = \'([A-Za-z0-9]+)\';$/m', $contractText, $nameMatch) !== 1) testStop($tree.' holds no contract that names its application.');
$applicationName = $nameMatch[1];
$entryPoint = (preg_match('/^\$EngineEntryPoint = \'([A-Za-z0-9_.-]+\.php)\';$/m', $contractText, $entryMatch) === 1) ? $entryMatch[1] : 'app.php';
if (preg_match('/^\$EngineDispatchDirection = \'work-downward\';$/m', $contractText) === 1) {
  check('the '.$applicationName.' hands its work downward, so it opens no listener, & nothing here is asked of it', is_file($tree.'/'.$entryPoint));
  finish('test_listener'); }
requireQuietMachine();

// What the Engine would have set before the functions a job uses ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$ResourceAwarenessActive = TRUE;
$EffectiveConversionLimits = array();
$TestLog = array();
$hosted = mustBeInstallFolder('/var/www/html/HRProprietary/'.$applicationName);

// What this suite answers for wherever a job asks it. Each is here only so a stand-in can be made for it.
function notHere($functionName) { testStop($functionName.'() was reached, & this suite answers for it everywhere.'); }
function applicationSetting(...$arguments) { notHere('applicationSetting'); }
function storageQuotaOwner(...$arguments) { notHere('storageQuotaOwner'); }

// Runs the application's entry point in its hosted folder, as root, with the arguments named. Gives back its exit status & what it said.
function application($arguments) {
  global $hosted, $entryPoint;
  if (!chdir($hosted)) testStop($hosted.' could not be entered.');
  return runCommand(array_merge(array(PHP_BINARY, $entryPoint), $arguments)); }

// Says whether PHP itself raised anything while a command ran, which no command of the Engine's should ever print.
function phpComplained($said) {
  return preg_match('/^(PHP )?(Fatal error|Warning|Notice|Deprecated|Parse error): /m', $said) === 1; }

// Reads one setting a file of settings gives a whole number, or stops the suite.
function settingIn($settingsText, $settingName) {
  if (preg_match('/^\$'.$settingName.' = ([0-9]+);/m', $settingsText, $settingMatch) !== 1) testStop('The installed engineConfig.php gives $'.$settingName.' no whole number.');
  return (int)$settingMatch[1]; }

// Gives one setting of the installation in memory a whole number, or stops the suite.
function changeSetting($settingsPath, $settingName, $settingValue) {
  mustBeInstallFolder($settingsPath);
  $settingsText = preg_replace('/^\$'.$settingName.' = [0-9]+;/m', '$'.$settingName.' = '.(int)$settingValue.';', (string)@file_get_contents($settingsPath), -1, $settingsChanged);
  if ($settingsChanged !== 1 or file_put_contents($settingsPath, $settingsText) !== strlen($settingsText)) testStop($settingsPath.' could not be given $'.$settingName.' once.');
  return TRUE; }

// Reads the install secret out of the file the managers read it from, as PHP's tokenizer finds it, so nothing in a comment is taken.
function installSecretIn($secretPath) {
  $secretFound = '';
  $tokens = token_get_all((string)@file_get_contents($secretPath));
  $tokenCount = count($tokens);
  for ($index = 0; $index < $tokenCount; $index++) {
    if (!is_array($tokens[$index]) or $tokens[$index][0] !== T_VARIABLE or $tokens[$index][1] !== '$SecretKey') continue;
    $next = $index + 1;
    while ($next < $tokenCount && is_array($tokens[$next]) && $tokens[$next][0] === T_WHITESPACE) $next++;
    if ($next >= $tokenCount or $tokens[$next] !== '=') continue;
    $next++;
    while ($next < $tokenCount && is_array($tokens[$next]) && $tokens[$next][0] === T_WHITESPACE) $next++;
    if ($next < $tokenCount && is_array($tokens[$next]) && $tokens[$next][0] === T_CONSTANT_ENCAPSED_STRING) $secretFound = trim($tokens[$next][1], '\'"'); }
  if (preg_match('/^[0-9a-f]{64}$/D', $secretFound) !== 1) testStop($secretPath.' holds no install secret this suite can read.');
  return $secretFound; }

// Sends STOP or CONT to one manager, without a shell.
function signalManager($managerPid, $signalName) {
  list ($signalStatus, $signalSaid) = runCommand(array('kill', '-s', $signalName, (string)$managerPid));
  if ($signalStatus !== 0) testStop('Process '.$managerPid.' could not be sent '.$signalName.'. '.$signalSaid);
  return TRUE; }

// Asks for a budget as a job does, with --Require Resource Awareness-- as named. Gives back whether it was approved, how many seconds
// the answer took & what the job logged, in that order. A budget approved is handed back, so the jobs here never fill the budget.
function askForBudget($awarenessIsRequired) {
  global $TestLog;
  $TestLog = array();
  setHooks(array(
    'applicationSetting' => function ($arguments, $count) use ($awarenessIsRequired) { return array('answer', ($arguments[0] === 'RequireResourceAwareness') ? $awarenessIsRequired : $arguments[1]); },
    'storageQuotaOwner' => function ($arguments, $count) { return array('answer', ''); }));
  $began = microtime(TRUE);
  list ($budgetWasApproved, $budgetToken) = job\requestConversionBudget(1, 30);
  $tookSeconds = microtime(TRUE) - $began;
  $jobLogged = implode(' | ', $TestLog);
  if ($budgetWasApproved && $budgetToken !== '') job\releaseConversionBudget($budgetToken);
  setHooks(array());
  return array($budgetWasApproved, $tookSeconds, $jobLogged); }

// Waits until the listener answers a budget at once again, after a manager is let go & has worked through what waited for it.
function listenerSettles() {
  for ($attempt = 0; $attempt < 30; $attempt++) {
    list ($budgetWasApproved, $tookSeconds, $jobLogged) = askForBudget(TRUE);
    if ($budgetWasApproved && $tookSeconds < 1) return TRUE;
    usleep(500000); }
  return FALSE; }

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare'), array());
standInFor('job', array('applicationSetting', 'storageQuotaOwner'));
liftFunctionsInto('job', $tree.'/Resources/Engine/engine.php', array('deriveManagerKey', 'encryptManagerMessage', 'decryptManagerMessage', 'sendManagerMessage', 'buildManagerSocketPath', 'requestConversionBudget', 'releaseConversionBudget'), array());
// How a job's work ended goes back with its budget, from v5.1.8. A tree from before hands back the budget alone.
liftFunctionsInto('job', $tree.'/Resources/Engine/engine.php', functionsHeld($tree.'/Resources/Engine/engine.php', array('takeJobOutcomes')), array());


// Part 1. The application is installed & its listener started, as an administrator would.
list ($madeStatus, $madeSaid) = runCommand(array('mkdir', '-p', $hosted));
list ($copyStatus, $copySaid) = runCommand(array('cp', '-a', $tree.'/.', $hosted.'/'));
if ($madeStatus !== 0 or $copyStatus !== 0) testStop('The '.$applicationName.' could not be copied to '.$hosted.'. '.$madeSaid.$copySaid);
list ($status, $said) = application(array('--config', '--repair'));
check('1.1 --config --repair writes the configuration', $status === 0 && is_file($hosted.'/Resources/config.php') && !phpComplained($said), $said);
// Part 4 rests on the Core Manager waiting on a silent connection for longer than the Request Manager waits on the Core Manager, which is
// twice --Manager Socket Timeout--. It waits a second more than --Core Manager Subprocess Poll Interval--, which an administrator may set.
changeSetting($hosted.'/Resources/config.php', 'CoreManagerSubprocessPollInterval', settingIn((string)@file_get_contents($hosted.'/Resources/Engine/engineConfig.php'), 'ManagerSocketTimeout') * 2 + 1);
if (preg_match('/^\$ConvertLoc = \'(\/DATA\/[A-Za-z0-9]+)\';/m', (string)@file_get_contents($hosted.'/Resources/config.php'), $locationMatch) !== 1) testStop('The configuration names no data location beneath /DATA.');
$ConvertLoc = mustBeInstallFolder($locationMatch[1]);
list ($status, $said) = application(array('-fp'));
check('1.2 -fp installs it', $status === 0 && is_file($ConvertLoc.'/Application/'.$entryPoint) && !phpComplained($said), $said);
// The managers' timing is the Engine's own, in engineConfig.php, & not a setting config.php holds.
$engineSettings = (string)@file_get_contents($ConvertLoc.'/Application/Resources/Engine/engineConfig.php');
$ManagerSocketTimeout = settingIn($engineSettings, 'ManagerSocketTimeout');
$ManagerMessageSkew = settingIn($engineSettings, 'ManagerMessageSkew');
$SecretKey = installSecretIn($ConvertLoc.'/Secrets/'.$applicationName.'-secret.php');
list ($status, $said) = application(array('-l'));
$managerPids = array();
foreach (array('Core Manager', 'request-manager', 'resource-manager', 'worker-manager') as $managerRole) $managerPids[$managerRole] = (preg_match('/^  '.$managerRole.' +process ([0-9]+)$/m', $said, $pidMatch) === 1) ? (int)$pidMatch[1] : 0;
$ManagerSocketDir = (preg_match('/^  Socket directory +(\S+)$/m', $said, $socketMatch) === 1) ? $socketMatch[1] : '';
$managersOwner = array();
foreach ($managerPids as $managerRole => $managerPid) $managersOwner[$managerRole] = ($managerPid > 0) ? (string)field(posix_getpwuid((int)field(@stat('/proc/'.$managerPid), 'uid')), 'name') : '';
check('1.3 -l starts the Core Manager & its three managers, each as the web server account', $status === 0 && !in_array(0, $managerPids, TRUE)
  && $managersOwner === array('Core Manager' => 'www-data', 'request-manager' => 'www-data', 'resource-manager' => 'www-data', 'worker-manager' => 'www-data') && !phpComplained($said), json_encode($managersOwner).' '.$said);
check('1.4 its sockets are in the data location, & the Request Manager\'s is the one a job asks', $ManagerSocketDir === $ConvertLoc.'/Sockets' && file_exists($ManagerSocketDir.'/request-manager.sock'), $ManagerSocketDir);
if (!listenerSettles()) testStop('The listener never answered a budget at once, so nothing it was held to could be told apart. Nothing else was run.');


// Part 2. A job is approved where nothing is held up, as the listener was started, & with --Require Resource Awareness-- on too.
foreach (array(FALSE => 'off', TRUE => 'on') as $awarenessIsRequired => $settingWord) {
  list ($budgetWasApproved, $tookSeconds, $jobLogged) = askForBudget((bool)$awarenessIsRequired);
  check('2.'.($awarenessIsRequired ? '2' : '1').' with nothing held up & the setting '.$settingWord.', a job is approved at once', $budgetWasApproved === TRUE && $tookSeconds < 1 && $jobLogged === '', round($tookSeconds, 2).'s '.$jobLogged); }


// Part 3. Each manager held up in turn. Only an explicit answer refuses a job, so with the setting off every one is approved, once
// the manager that waited has said its manager did not answer, & with it on every one is refused, as the job's own rule says.
// The Request Manager answers a job nothing, the Core Manager waits on the Resource Manager for --Manager Socket Timeout-- seconds &
// the Request Manager on the Core Manager for twice that, & a job waits three times that. NCR-0037's table has 6, 4 & 2 seconds.
$heldUp = array('3.1' => array('the Request Manager', 'request-manager', 3), '3.2' => array('the Core Manager', 'Core Manager', 2), '3.3' => array('the Resource Manager', 'resource-manager', 1));
foreach ($heldUp as $partNumber => $heldEntry) {
  list ($heldName, $heldRole, $waitsAllowed) = $heldEntry;
  foreach (array(FALSE => 'off', TRUE => 'on') as $awarenessIsRequired => $settingWord) {
    signalManager($managerPids[$heldRole], 'STOP');
    list ($budgetWasApproved, $tookSeconds, $jobLogged) = askForBudget((bool)$awarenessIsRequired);
    signalManager($managerPids[$heldRole], 'CONT');
    $answeredInTime = ($tookSeconds < $ManagerSocketTimeout * $waitsAllowed + 2);
    if (!$awarenessIsRequired) check($partNumber.'.1 with '.$heldName.' held up & the setting off, the job is approved, & says no usable answer came', $budgetWasApproved === TRUE && $answeredInTime
      && strpos($jobLogged, 'WARNING!!! The Core Manager listener returned no usable answer to a budget request. Proceeding without resource awareness.') !== FALSE, round($tookSeconds, 2).'s '.$jobLogged);
    else check($partNumber.'.2 with '.$heldName.' held up & the setting on, the job is refused, because no listener answered it', $budgetWasApproved === FALSE && $answeredInTime
      && strpos($jobLogged, 'WARNING!!! The Core Manager listener returned no usable answer to a budget request. Resource awareness is required, so the conversion was refused.') !== FALSE, round($tookSeconds, 2).'s '.$jobLogged);
    if (!listenerSettles()) testStop($heldName.' was let go, & the listener never answered a budget at once again.'); } }


// Part 4. Nothing held up, & one connection open to the Core Manager that says nothing. The Core Manager waits on it before it reads
// the job's question, so the Request Manager's wait runs out first. Only root & the web server account may connect, & root does here.
foreach (array(FALSE => 'off', TRUE => 'on') as $awarenessIsRequired => $settingWord) {
  $silentConnection = @stream_socket_client('unix://'.$ManagerSocketDir.'/core-manager.sock', $connectNumber, $connectText, 2);
  if ($silentConnection === FALSE) testStop('A connection could not be opened to the Core Manager. '.$connectText);
  usleep(300000);
  list ($budgetWasApproved, $tookSeconds, $jobLogged) = askForBudget((bool)$awarenessIsRequired);
  fclose($silentConnection);
  $answeredInTime = ($tookSeconds < $ManagerSocketTimeout * 3 + 2);
  if (!$awarenessIsRequired) check('4.1 with a silent connection holding the Core Manager & the setting off, the job is approved', $budgetWasApproved === TRUE && $answeredInTime
    && strpos($jobLogged, 'Proceeding without resource awareness.') !== FALSE, round($tookSeconds, 2).'s '.$jobLogged);
  else check('4.2 with a silent connection holding the Core Manager & the setting on, the job is refused', $budgetWasApproved === FALSE && $answeredInTime
    && strpos($jobLogged, 'Resource awareness is required, so the conversion was refused.') !== FALSE, round($tookSeconds, 2).'s '.$jobLogged);
  if (!listenerSettles()) testStop('The silent connection was closed, & the listener never answered a budget at once again.'); }


// Part 5. The listener is stopped with -k, & every manager with it.
list ($status, $said) = application(array('-k'));
$managersLeft = array();
for ($attempt = 0; $attempt < 20; $attempt++) {
  clearstatcache();
  $managersLeft = array_keys(array_filter($managerPids, function ($managerPid) { return is_dir('/proc/'.$managerPid); }));
  if ($managersLeft === array()) break;
  usleep(250000); }
check('5.1 -k stops the listener, & no manager it started is left running', $status === 0 && $managersLeft === array() && !phpComplained($said), implode(', ', $managersLeft).' '.$said);

finish('test_listener');
