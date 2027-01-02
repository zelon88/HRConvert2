<?php
// HRProprietary Engine, from HRConvert2 v4.5.1. The suite of what a sweep takes & what it leaves, while others sweep & while something works.
// Purple_Team NCR-0095, NCR-0100 & NCR-0102.
//
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_sweeps-cli.php
// Run it from the root of the application under test, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//
// Part 1 lifts the sweep out of the tree & has something else take the session away as it reads it, before each call it makes that reads or changes a
// name there, one call after another until none is left. It is taken once by the tree's own sweep in another process, & once by something that asks nobody,
// as the sweep of an earlier release on the same data location does. The sweep must carry on each time, & nothing of the session may be left.
// Part 2 sweeps one planted data location & holds what is gone & what is left to a list, which v4.5.0's sweep agrees with. A folder that this account
// closed goes too, which ended v4.5.0's. Part 3 is what is held: the sweep leaves a session & a tool's folder for as long as a process works in
// it, takes each once that has ended or was killed, & -c now takes one all the same. One holder runs where this process cannot see it, as on
// another server that shares the location. So does the sweep of what a user who signed in kept longer than they chose to.
// Part 4 installs the application & serves it with PHP's own web server, on several ports of the loopback alone, as the web server account. An expired
// session holds a folder that account closed & one that is root's, & every request must be answered. Part 5 asks from every port at once in a session
// that has expired, many times over. Part 6 has a tool that is a stand-in work while its session is made to look old, for a page's conversion & then for a
// workflow's step, & sweeps at every request.
//
// It removes nothing but what it planted, in the memory above. What it starts is stopped. It takes about a minute & a half.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & serves it, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
$scratch = requireContainment();
require 'Documentation/Build/Tests/testtools-cli.php';
requireExtension('posix', 'the sweep goes by whose a folder is');
$engineFile = $tree.'/Resources/Engine/engine.php';
$kernelFile = $tree.'/Resources/Kernel/kernel.php';
$workflowFile = $tree.'/Resources/Engine/Cores/workflowCore.php';

// What the Engine would have set before the functions lifted here ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$PermissionLevels = 0755;
$TestLog = array();

// Lifts the sweep, & everything it asks that is a tree's own, into the namespace named.
function liftSweep($namespaceName) {
  global $engineFile, $workflowFile;
  $wanted = array('is_dir_empty', 'cleanFolderTree', 'cleanFiles', 'fileTime', 'isDirEmptyOfUserFiles', 'removeEmptiedSessionDir', 'countDataLocationSessions', 'folderHoldPath', 'lockFolderHold', 'holdFolder', 'letGoOfFolder', 'openFolderTree', 'namesLeftIn', 'sweepSession',
    'toolFolderProcesses', 'endToolFolderProcesses', 'toolFolderIsHeld', 'removeToolFolder', 'sweepToolFolders', 'workflowFolderPath', 'cleanDataLocation');
  liftFunctionsInto($namespaceName, $engineFile, functionsHeld($engineFile, $wanted), array('unlink', 'rmdir', 'rename', 'exec', 'shell_exec'));
  if (!function_exists($namespaceName.'\\workflowFolderPath')) liftFunctionsInto($namespaceName, $workflowFile, array('workflowFolderPath'), array()); }
liftFunctions($kernelFile, array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'printableText', 'sanitizeString', 'sanitize', 'findAccountDatabaseEntry', 'identifyRunningAccount'), array());

// A second copy of this suite is the other process. It sweeps, or it holds what it is told to for as long as it is let. HRP_TREE & what it is to do come after the tree.
if (isset($argv[2])) {
  liftSweep('other');
  if ($argv[2] === 'sweep') {
    eval('namespace other; class RecursiveDirectoryIterator extends \\RecursiveDirectoryIterator {} class RecursiveIteratorIterator extends \\RecursiveIteratorIterator {}');
    \other\cleanDataLocation(mustBeScratch($argv[3]), 'Other sweep', 60, array(), array($argv[3])); }
  else if ($argv[2] === 'hold') {
    $isHeld = array();
    foreach (array_slice($argv, 3) as $heldFolder) {
      $isHeld[] = function_exists('other\\holdFolder') ? (\other\holdFolder(mustBeScratch($heldFolder), FALSE, 5) === array(TRUE, TRUE)) : FALSE;
      if (!is_dir($heldFolder)) mkdir($heldFolder, 0700); }
    print(json_encode($isHeld).PHP_EOL);
    fgets(STDIN); }
  exit(0); }

// Plants a session, or whatever else is named, that is so many minutes old, with the files & folders given. A folder ends with a slash.
function plant($folderPath, $minutesOld, $entries = array()) {
  makeFolder($folderPath, 0755);
  foreach ($entries as $entryName => $contents) {
    if (substr($entryName, -1) === '/') makeFolder($folderPath.'/'.rtrim($entryName, '/'), 0755);
    else {
      if (!is_dir(dirname($folderPath.'/'.$entryName))) makeFolder(dirname($folderPath.'/'.$entryName), 0755);
      writeScratchFile($folderPath.'/'.$entryName, $contents, 0644); } }
  touch($folderPath, time() - ($minutesOld * 60));
  return $folderPath; }
// Runs the sweep, or what else is named, as PHP runs it for a visitor: what PHP warns of is kept & does not end it. Gives back what it returned & what ended it, a
// fault or what PHP warned of first, or an empty string.
function sweepFor($sweepFunction, $arguments) {
  $raised = array();
  $returned = NULL;
  set_error_handler(function ($number, $text) use (&$raised) { if ((error_reporting() & $number) !== 0) $raised[] = 'PHP raised '.$text; return TRUE; });
  try { $returned = $sweepFunction(...$arguments); }
  catch (Throwable $fault) { array_unshift($raised, get_class($fault).': '.$fault->getMessage()); }
  restore_error_handler();
  return array($returned, (string)reset($raised)); }
// Names everything below a folder, a link by where it leads, each on the path it has there.
function everythingIn($folderPath, $below = '') {
  $names = array();
  clearstatcache();
  foreach ((array)@scandir($folderPath.$below) as $name) if (is_string($name) && $name !== '.' && $name !== '..') {
    $names[] = ltrim($below.'/'.$name, '/').(is_link($folderPath.$below.'/'.$name) ? ' > '.readlink($folderPath.$below.'/'.$name) : (is_dir($folderPath.$below.'/'.$name) ? '/' : ''));
    if (is_dir($folderPath.$below.'/'.$name) && !is_link($folderPath.$below.'/'.$name)) $names = array_merge($names, everythingIn($folderPath, $below.'/'.$name)); }
  sort($names);
  return $names; }


// Part 1. The sweep is lifted into a namespace where a stand-in counts each call that reads or changes a name, & hands it on.
$TakenAt = 0;
$CallsMade = 0;
$CallsNamed = array();
$TakeAway = NULL;
$SweptDay = '';
function aboutToReach($functionName, $path) {
  global $TakenAt, $CallsMade, $CallsNamed, $TakeAway, $SweptDay;
  if (!is_string($path) or $SweptDay === '' or strpos($path.'/', $SweptDay.'/') !== 0) return;
  $CallsMade++;
  $CallsNamed[$CallsMade] = $functionName;
  if ($CallsMade === $TakenAt) {
    $takeAway = $TakeAway;
    $takeAway();
    clearstatcache(); } }
$readingCalls = array('scandir', 'is_dir', 'is_file', 'is_link', 'file_exists', 'filemtime', 'lstat', 'realpath', 'chmod', 'unlink', 'rmdir', 'rename', 'touch', 'fopen', 'mkdir');
standInFor('sw', $readingCalls);
$readingHooks = array();
foreach ($readingCalls as $readingCall) $readingHooks[$readingCall] = function ($arguments, $count) use ($readingCall) { aboutToReach($readingCall, $arguments[0]); };
eval('namespace sw; class RecursiveDirectoryIterator extends \\RecursiveDirectoryIterator { public function __construct(string $path, int $flags = 0) { \\aboutToReach(\'RecursiveDirectoryIterator\', $path); parent::__construct($path, $flags); } }'
  .' class RecursiveIteratorIterator extends \\RecursiveIteratorIterator {}');
liftSweep('sw');
$location = makeFolder(scratchPath('one'), 0755);
$expired = array('index.html' => 'page', 'letter.txt' => 'letter', 'box/inner.txt' => 'inner', 'box/deeper/last.txt' => 'last');
$otherSweep = array(PHP_BINARY, $tree.'/Documentation/Build/Tests/test_sweeps-cli.php', $tree, 'sweep', $location);
foreach (array('1.1' => array('another sweep takes the session', function () use ($otherSweep) { runCommand($otherSweep); }),
  '1.2' => array('something that asks nobody takes it', function () use ($location) { mustRun(array('rm', '-rf', $location.'/day')); })) as $number => list ($whoTakesIt, $taker)) {
  $TakeAway = $taker;
  $endedBy = $leftAt = $failedAt = array();
  $CallsMade = 0;
  $callsInAll = 1;
  for ($TakenAt = 0; $TakenAt <= $callsInAll && $TakenAt < 400; $TakenAt++) {
    $SweptDay = '';
    if (is_dir($location.'/day')) mustRun(array('rm', '-rf', $location.'/day'));
    makeFolder($location.'/day', 0755);
    plant($location.'/day/session', 90, $expired);
    list ($SweptDay, $CallsMade, $CallsNamed, $HeldFolders, $TestLog) = array($location.'/day', 0, array(), array(), array());
    setHooks($readingHooks);
    list ($sweepSaid, $endedAs) = sweepFor('sw\\cleanDataLocation', array($location, 'Sweep test', 60, array(), array($location)));
    setHooks(array());
    if ($endedAs !== '') $endedBy[(string)field($CallsNamed, $TakenAt).' '.$TakenAt] = $endedAs;
    else if ($sweepSaid[0] !== TRUE) $failedAt[] = $TakenAt.' '.(string)field($CallsNamed, $TakenAt).' '.implode(' ', $TestLog);
    if (file_exists($location.'/day/session') or count(preg_grep('/^day\/\.held-/', everythingIn($location))) > 0) $leftAt[] = $TakenAt.' '.(string)field($CallsNamed, $TakenAt).' '.json_encode(everythingIn($location));
    // The first time nothing takes it, so how many calls there are is known from there.
    if ($TakenAt === 0) $callsInAll = $CallsMade; }
  check($number.' '.$whoTakesIt.' before each of the '.$callsInAll.' calls a sweep makes, & no sweep ends with a fault', $callsInAll > 10 && $endedBy === array(), count($endedBy).' did, as '.substr(json_encode($endedBy), 0, 700));
  check($number.'a & nothing of it is left', $leftAt === array(), substr(implode('; ', $leftAt), 0, 500));
  check($number.'b & none says it could not finish', $failedAt === array(), substr(implode('; ', $failedAt), 0, 500)); }
$SweptDay = '';
// A session is counted, to place a new one, while a sweep takes the day it is in.
$countedDays = makeFolder(scratchPath('counted'), 0755);
plant($countedDays.'/day/session', 90);
plant($countedDays.'/other/session', 1);
$faults = array();
foreach (array(1, 2, 3, 4) as $TakenAt) {
  if (!is_dir($countedDays.'/day/session')) plant($countedDays.'/day/session', 90);
  list ($SweptDay, $CallsMade, $CallsNamed, $TakeAway) = array($countedDays.'/day', 0, array(), function () use ($countedDays) { mustRun(array('rm', '-rf', $countedDays.'/day')); });
  setHooks($readingHooks);
  list ($sessionsCounted, $endedAs) = sweepFor('sw\\countDataLocationSessions', array($countedDays, array()));
  setHooks(array());
  if ($endedAs !== '' or !in_array($sessionsCounted, array(1, 2), TRUE)) $faults[] = $endedAs.' '.json_encode($sessionsCounted).' counted'; }
$SweptDay = '';
check('1.3 the sessions of a location are counted while a sweep takes a day of them', $faults === array(), implode('; ', $faults));


// Part 2. One planted data location. Every one of these is judged alike by v4.5.0's sweep, but the last three, which end it.
$planted = makeFolder(scratchPath('planted'), 0755);
$beyond = makeFolder(scratchPath('beyond'), 0755);
writeScratchFile($beyond.'/kept.txt', 'kept', 0644);
$ownUid = posix_geteuid();
plant($planted.'/today/young', 5, array('new.txt' => 'new'));
plant($planted.'/today/almost', 59, array('kept.txt' => 'kept'));
plant($planted.'/today/old', 61, $expired + array('.hidden' => 'x', 'empty/' => '', ".odd name\n[1]" => 'odd'));
symlink($beyond, $planted.'/today/old/out');
symlink($beyond.'/none', $planted.'/today/old/box/dangling');
posix_mkfifo($planted.'/today/old/pipe', 0600);
touch($planted.'/today/old', time() - 3660);
plant($planted.'/today/bare', 600);
plant($planted.'/today/.workflow-young', 600, array('status.json' => '{}'));
plant($planted.'/today/.workflow-old', 600, array('status.json' => '{}'));
plant($planted.'/today/.scancore-1', 600, array('log.txt' => 'x'));
writeScratchFile($planted.'/today/index.html', 'page', 0644);
plant($planted.'/today/theirs', 600, array('kept.txt' => 'kept'));
chown($planted.'/today/theirs', 33);
plant($planted.'/yesterday/old', 1500, array('letter.txt' => 'letter'));
plant($planted.'/their-day/old', 1500, array('letter.txt' => 'letter'));
chown($planted.'/their-day', 33);
plant($planted.'/Logs/old', 1500, array('log.txt' => 'log'));
writeScratchFile($planted.'/loose.txt', 'loose', 0644);
$wanted = array('Logs/', 'Logs/old/', 'Logs/old/log.txt', 'loose.txt', 'their-day/', 'their-day/old/', 'their-day/old/letter.txt', 'today/', 'today/.workflow-young/', 'today/.workflow-young/status.json', 'today/almost/', 'today/almost/kept.txt', 'today/index.html', 'today/theirs/', 'today/theirs/kept.txt', 'today/young/', 'today/young/new.txt');
$TestLog = array();
list ($sweepSaid, $wentAs) = sweepFor('sw\\cleanDataLocation', array($planted, 'Sweep test', 60, array('Logs'), array($planted)));
$left = everythingIn($planted);
check('2.1 a sweep of a planted location finishes & says it removed something', $sweepSaid === array(TRUE, TRUE) && $wentAs === '', $wentAs.' '.implode(' ', $TestLog));
check('2.2 & it leaves every session that is young, another account\'s, protected or a workflow\'s whose session is there, & takes every other', $left === $wanted, 'More: '.json_encode(array_values(array_diff($left, $wanted))).'. Less: '.json_encode(array_values(array_diff($wanted, $left))));
check('2.3 & what a link in one led to is as it was', (string)@file_get_contents($beyond.'/kept.txt') === 'kept');
// A session whose folders this account closed, one of them deeper than a path can be.
plant($planted.'/today/closed', 90, array('box/inner.txt' => 'inner', 'letter.txt' => 'letter'));
chmod($planted.'/today/closed/box', 0);
if (!chdir($planted.'/today/closed')) testStop('The planted session could not be entered.');
for ($depth = 0; $depth < 60; $depth++) if (!mkdir(str_repeat('d', 200)) or !chdir(str_repeat('d', 200))) testStop('A folder that deep could not be made.');
chdir($tree);
chmod($planted.'/today/closed', 0);
touch($planted.'/today/closed', time() - 5400);
$TestLog = array();
list ($sweepSaid, $wentAs) = sweepFor('sw\\cleanDataLocation', array($planted, 'Sweep test', 60, array('Logs'), array($planted)));
check('2.4 a session with folders inside each other until no path is long enough goes whole', $sweepSaid === array(TRUE, TRUE) && everythingIn($planted) === $wanted, substr($wentAs, 0, 200).' '.implode(' ', $TestLog).' '.substr(json_encode(array_values(array_diff(everythingIn($planted), $wanted))), 0, 300));
if (is_dir($planted.'/today/closed')) mustRun(array('rm', '-rf', $planted.'/today/closed'));


// Part 3. What is held is left, & what nobody holds is not.
$held = makeFolder(scratchPath('held'), 0755);
makeFolder($held.'/day', 0755);
// Starts another process that holds the folders named, & gives it back once it says so. It may be put where nobody here can see it.
function startHolding($folders, $isElsewhere = FALSE) {
  global $tree;
  $commandParts = array_merge($isElsewhere ? array('unshare', '--pid', '--fork', '--kill-child', '--mount-proc') : array(), array(PHP_BINARY, $tree.'/Documentation/Build/Tests/test_sweeps-cli.php', $tree, 'hold'), $folders);
  $process = proc_open($commandParts, array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('file', '/dev/null', 'a')), $pipes, $tree);
  $isHeld = json_decode((string)fgets($pipes[1]), TRUE);
  return array('Process' => $process, 'Pipes' => $pipes, 'Holds' => (is_array($isHeld) && !in_array(FALSE, $isHeld, TRUE))); }
function endHolding($holder, $isKilled = FALSE) {
  if ($isKilled) proc_terminate($holder['Process'], 9);
  else fwrite($holder['Pipes'][0], "go\n");
  return proc_close($holder['Process']); }
function sweepHeld($thresholdMinutes = 60) {
  global $held, $TestLog, $HeldFolders;
  $HeldFolders = $TestLog = array();
  list ($sweepSaid, $endedAs) = sweepFor('sw\\cleanDataLocation', array($held, 'Sweep test', $thresholdMinutes, array(), array($held)));
  return ($endedAs === '') ? $sweepSaid : $endedAs; }
$session = $held.'/day/session';
foreach (array('3.1' => array('ends', FALSE, FALSE), '3.2' => array('is killed', TRUE, FALSE), '3.3' => array('ends, on what is another server to this one', FALSE, TRUE)) as $number => list ($howItEnds, $isKilled, $isElsewhere)) {
  plant($session, 90, array('letter.txt' => 'letter'));
  plant($held.'/day/.workflow-session', 90, array('status.json' => '{}'));
  $holder = startHolding(array($session), $isElsewhere);
  touch($session, time() - 5400);
  $sweepSaid = array(sweepHeld(), sweepHeld());
  $isThere = (is_file($session.'/letter.txt') && is_file($held.'/day/.workflow-session/status.json'));
  endHolding($holder, $isKilled);
  $goesAfter = array(sweepHeld(), !file_exists($session) && !file_exists($held.'/day/.workflow-session'));
  check($number.' a session something works in is left, however old it is, & what is kept about its workflow', $holder['Holds'] && $isThere && $sweepSaid === array(array(TRUE, FALSE), array(TRUE, FALSE)), 'Held: '.json_encode($holder['Holds']).'. The sweeps said '.json_encode($sweepSaid));
  check($number.'a & goes at the first sweep once that '.$howItEnds.', with the file that said so', $goesAfter === array(array(TRUE, TRUE), TRUE) && everythingIn($held) === array(), json_encode($goesAfter).' '.json_encode(everythingIn($held)));
  if (is_dir($held.'/day')) mustRun(array('rm', '-rf', $held.'/day'));
  makeFolder($held.'/day', 0755); }
plant($session, 1, array('letter.txt' => 'letter'));
touch($session, time() - 2);
$holder = startHolding(array($session));
touch($session, time() - 2);
sweepHeld(0);
check('3.4 a threshold of 0, which -c now asks for, takes one that is held as well', $holder['Holds'] && !file_exists($session), json_encode(everythingIn($held)));
endHolding($holder);
// A tool's folder, made by a process nobody here can see. Until v4.5.1 there was none, & the folder went by its age as a session does.
if (!is_dir($held.'/day')) makeFolder($held.'/day', 0755);
$toolFolder = $held.'/day/.convert-0123456789abcdef';
$holder = startHolding(array($toolFolder), TRUE);
// What the kernel says of when it changed cannot be set back, so the suite waits until it is older than the minute its maker is given.
for ($waited = 0; $holder['Holds'] && $waited < 62; $waited++) sleep(1);
touch($toolFolder, time() - 5400);
sleep(1);
$sweepSaid = sweepHeld();
$isThere = is_dir($toolFolder);
endHolding($holder);
check('3.5 a folder a tool works in for a process on another server is left, however old it is', $holder['Holds'] && $isThere, json_encode($sweepSaid));
// A user who signed in chose to keep each file for an hour. The tree's own sweep of what accounts keep is asked of one such folder.
$managerFile = $tree.'/Resources/Engine/Managers/authenticationManager.php';
if (is_file($managerFile)) {
  $usersFolder = makeFolder(scratchPath('users'), 0755);
  $userFolder = $usersFolder.'/0123456789abcdef01';
  eval('namespace acc; function authenticationSettings() { return array(\'UserLoc\' => $GLOBALS[\'usersFolder\']); } function accountFileLifetimes() { return array(0, 3600); } function engineFolderIsBusy($folderPath) { return FALSE; }');
  liftFunctionsInto('acc', $engineFile, functionsHeld($engineFile, array('folderHoldPath', 'lockFolderHold', 'holdFolder', 'letGoOfFolder')), array('unlink'));
  liftFunctionsInto('acc', $managerFile, array('expireAccountFiles'), array('unlink'));
  plant($userFolder, 0, array('old.mp4' => 'old', 'new.mp4' => 'new'));
  touch($userFolder.'/old.mp4', time() - 5400);
  $holder = startHolding(array($userFolder));
  $HeldFolders = array();
  $whileHeld = array(\acc\expireAccountFiles(array('Username' => 'bob', 'Folder' => basename($userFolder), 'FileLifetime' => 3600)), is_file($userFolder.'/old.mp4'));
  endHolding($holder);
  $after = array(\acc\expireAccountFiles(array('Username' => 'bob', 'Folder' => basename($userFolder), 'FileLifetime' => 3600)), everythingIn($usersFolder));
  check('3.6 a file a signed in user kept longer than they chose to is left while something works in their folder', $holder['Holds'] && $whileHeld === array(array(FALSE, 0), TRUE), json_encode($whileHeld));
  check('3.6a & goes at the next sweep after that has ended, & no other does', $after[0] === array(TRUE, 1) && array_values(preg_grep('/^\.held-/', $after[1], PREG_GREP_INVERT)) === array('0123456789abcdef01/', '0123456789abcdef01/new.mp4'), json_encode($after)); }


// Part 4. The application is installed & served from several ports, & every tool is a stand-in.
$entryPoint = testEntryPoint($tree);
if (strpos((string)@file_get_contents($tree.'/'.$entryPoint), '$_POST[\'convertSelected\']') === FALSE) {
  check('the application takes no request to convert a file, so no page is asked of it here', is_file($tree.'/'.$entryPoint));
  finish('test_sweeps'); }
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account to serve the application as. Nothing was run.');
requireSandboxAs($webAccount['uid'], $webAccount['gid'], 'www-data');
list ($applicationName, $entryPoint, $hosted) = hostApplication($tree);
giveSettings($hosted.'/Resources/config.php', array('VirusScan' => 'FALSE', 'EnableResourceAwareness' => 'FALSE'));
if (preg_match('/^\$ConvertLoc = \'(\/DATA\/[A-Za-z0-9]+)\';/m', (string)@file_get_contents($hosted.'/Resources/config.php'), $locationMatch) !== 1) testStop('The configuration names no data location this suite can read.');
$dataLocation = mustBeInstallFolder($locationMatch[1]);
list ($fixStatus, $fixSaid) = runHosted($hosted, $entryPoint, array('-fp'));
$installed = $dataLocation.'/Application';
if (!is_file($installed.'/'.$entryPoint)) testStop('The application could not be installed. '.substr($fixSaid, -1500));
// It says it has begun, waits until it is told to go on & then writes what its command asks for.
putStandInsInPlace(strtolower($applicationName), standInProgram('!is_dir(\'/in\') && !is_dir(\'/out\') && !is_dir(\'/work\')', standInWrites().<<<'WAITS'
fwrite(fopen('/usr/local/bin/.began', 'w'), "begun\n");
fgets(fopen('/usr/local/bin/.goes-on', 'r'));
foreach ($writes as $target => $contents) @file_put_contents($target, $contents);
print($prints);
WAITS
));
foreach (array('.began', '.goes-on') as $pipeName) if (!posix_mkfifo('/usr/local/bin/'.$pipeName, 0666) or !chmod('/usr/local/bin/'.$pipeName, 0666)) testStop('The pipe '.$pipeName.' could not be made.');
list ($tokenOne, $tokenTwo) = issueTokens($tree, readInstallSecret($dataLocation.'/Secrets/'.$applicationName.'-secret.php'));
$tokens = array('Token1' => $tokenOne, 'Token2' => $tokenTwo);
$pagePath = '/HRProprietary/'.$applicationName.'/'.$entryPoint;
$ports = array();
for ($index = 0; $index < 12; $index++) $ports[] = startServing($webAccount);
list ($firstStatus, , $firstAnswer) = askServed($ports[0], $pagePath, $tokens, array('kept.txt' => 'THE USER KEEPS THIS'));
$sessionFolder = dirname(inFolder($dataLocation.'/Sessions', 'kept.txt'));
$servedFolder = $hosted.'/DATA/'.basename(dirname($sessionFolder)).'/'.basename($sessionFolder);
if ($sessionFolder === '' or !is_file($sessionFolder.'/kept.txt') or !is_dir($servedFolder)) testStop('No file could be uploaded. The application answered '.$firstStatus.': '.substr($firstAnswer, 0, 300));
// Reads the lines the application's log has of something, across every file of it.
function linesLogged($pattern) { global $dataLocation; $lines = array(); foreach ((array)glob($dataLocation.'/Logs/*.txt') as $logPath) $lines = array_merge($lines, preg_grep($pattern, explode("\n", (string)file_get_contents($logPath)))); return array_values($lines); }
function makeOld($folders, $minutes = 90) { clearstatcache(); foreach ($folders as $folder) if (is_dir($folder) && !touch(mustBeInstallFolder($folder), time() - ($minutes * 60))) testStop($folder.' could not be made older.'); }
// Another visitor's session, which has expired & holds a folder the web server's account closed. Then one of root's is in it as well.
$theirSession = dirname($sessionFolder).'/0123456789abcdef01';
foreach (array('4.1' => array('a folder the web server\'s account closed', FALSE), '4.2' => array('that & a folder of root\'s that it cannot open', TRUE)) as $number => list ($whatItHolds, $rootsIsThere)) {
  mustRun(array('setpriv', '--reuid=33', '--regid=33', '--clear-groups', '--', 'mkdir', '-p', mustBeInstallFolder($theirSession.'/closed/deeper')));
  if (file_put_contents($theirSession.'/closed/letter.txt', 'letter') !== 6) testStop('Nothing could be planted in a session.');
  if ($rootsIsThere) mustRun(array('mkdir', '-m', '0700', $theirSession.'/roots'));
  if ($rootsIsThere) file_put_contents($theirSession.'/roots/kept.txt', 'kept');
  chmod($theirSession.'/closed', 0);
  makeOld(array($theirSession));
  $answered = array();
  for ($request = 1; $request <= 5; $request++) {
    list ($askedStatus, , $answer) = askServed($ports[0], $pagePath, $tokens, array('asked-'.$request.'.txt' => 'asked'));
    $answered[] = $askedStatus.(is_file($sessionFolder.'/asked-'.$request.'.txt') || inFolder($dataLocation.'/Sessions', 'asked-'.$request.'.txt') !== '' ? '' : ' & no file'); }
  clearstatcache();
  $leftThere = is_dir($theirSession) ? array_values(array_diff(scandir($theirSession), array('.', '..'))) : array();
  check($number.' every request is answered while an expired session holds '.$whatItHolds, $answered === array_fill(0, 5, '200'), implode(', ', $answered));
  if (!$rootsIsThere) check($number.'a & the session is gone, with that folder', !file_exists($theirSession), json_encode($leftThere));
  else {
    $named = linesLogged('/The sweep could not take away everything in .*0123456789abcdef01.* roots/');
    check($number.'a & the closed one is gone, & root\'s is left as it was', $leftThere === array('roots') && (string)@file_get_contents($theirSession.'/roots/kept.txt') === 'kept', json_encode($leftThere));
    check($number.'b & the log names what was left, once & not for each request', count($named) === 1, count($named).' lines. '.implode(' | ', array_slice($named, 0, 2)));
    // Now it holds nothing but that, so no sweep takes anything out of it, which is what gave it a new time before. It is as old again.
    makeOld(array($theirSession));
    $answered = array();
    for ($request = 1; $request <= 5; $request++) $answered[] = askServed($ports[0], $pagePath, $tokens)[0];
    $namedAgain = count(linesLogged('/The sweep could not take away everything in .*0123456789abcdef01.* roots/')) - count($named);
    check('4.3 once it holds nothing but root\'s & is as old again, every request is answered, & the log names it once more & not for each', array_map('strval', $answered) === array_fill(0, 5, '200') && $namedAgain === 1 && is_dir($theirSession.'/roots'), implode(', ', $answered).'. '.$namedAgain.' more lines'); }
  if (is_dir($theirSession)) mustRun(array('rm', '-rf', mustBeInstallFolder($theirSession))); }


// Part 5. Every port is asked at once in a session that has expired. What each was sent must be there after, as it is where one is asked alone.
$rounds = 25;
$notAnswered = $notPlaced = 0;
$firstFault = '';
for ($round = 1; $round <= $rounds; $round++) {
  // So that a sweep has something to do, the session holds a few files & folders.
  $sessionNow = dirname((string)inFolder($dataLocation.'/Sessions', 'kept.txt'));
  if (!is_dir($sessionNow) or $sessionNow === '.') {
    askServed($ports[0], $pagePath, $tokens, array('kept.txt' => 'THE USER KEEPS THIS'));
    $sessionNow = dirname((string)inFolder($dataLocation.'/Sessions', 'kept.txt')); }
  mustRun(array('setpriv', '--reuid=33', '--regid=33', '--clear-groups', '--', 'mkdir', '-p', mustBeInstallFolder($sessionFolder.'/a/b/c'), $sessionFolder.'/d/e'));
  makeOld(array($sessionFolder, $servedFolder));
  $connections = array();
  foreach ($ports as $index => $port) {
    $boundary = 'suite'.bin2hex(random_bytes(12));
    $body = '';
    foreach ($tokens as $fieldName => $fieldValue) $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"".$fieldName."\"\r\n\r\n".$fieldValue."\r\n";
    $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"file[]\"; filename=\"".($index === 0 ? 'kept' : 'sent-'.$round.'-'.$index).".txt\"\r\nContent-Type: application/octet-stream\r\n\r\nsent\r\n--".$boundary."--\r\n";
    $connection = stream_socket_client('tcp://127.0.0.1:'.$port['Port'], $askNumber, $askText, 10);
    if ($connection === FALSE) testStop('A port of the loopback stopped answering. '.$askText);
    $connections[$index] = array($connection, 'POST '.$pagePath." HTTP/1.0\r\nHost: 127.0.0.1:".$port['Port']."\r\nUser-Agent: HRProprietary test suite\r\nContent-Type: multipart/form-data; boundary=".$boundary."\r\nContent-Length: ".strlen($body)."\r\n\r\n".$body); }
  foreach ($connections as list ($connection, $request)) fwrite($connection, $request);
  foreach ($connections as $index => list ($connection)) {
    stream_set_timeout($connection, 60);
    $answer = (string)stream_get_contents($connection);
    fclose($connection);
    if (strpos($answer, ' 200 ') !== 8) {
      $notAnswered++;
      if ($firstFault === '') $firstFault = strtok($answer, "\r\n"); } }
  foreach (array_keys($connections) as $index) if (!is_file($sessionFolder.'/'.($index === 0 ? 'kept' : 'sent-'.$round.'-'.$index).'.txt')) $notPlaced++; }
$raised = array();
foreach ($ports as $port) $raised = array_merge($raised, preg_grep('/PHP (Fatal error|Warning|Notice)/', explode("\n", (string)file_get_contents($port['Log']))));
check('5.1 '.count($ports).' requests at once in one expired session, '.$rounds.' times over, are all answered', $notAnswered === 0, $notAnswered.' of '.($rounds * count($ports)).' were not, the first with '.$firstFault);
check('5.2 & what each was sent is in the session after, as where it is asked alone', $notPlaced === 0, $notPlaced.' of '.($rounds * count($ports)).' were not');
check('5.3 & PHP raised nothing while they were', $raised === array(), count($raised).' lines. '.substr((string)reset($raised), 0, 400));


// Part 6. An operation works for longer than a session is kept. The session is made to look as old as it would be by then, & every request sweeps.
$sessionNow = $sessionFolder;
askServed($ports[0], $pagePath, $tokens, array('kept.txt' => 'THE USER KEEPS THIS', 'sound.wav' => 'sound'));
$working = sendServed($ports[1], $pagePath.'?noGui=1', array_merge($tokens, conversionOf('sound.wav', 'mp3', 'Audio')));
$began = fopen('/usr/local/bin/.began', 'r+');
$goesOn = fopen('/usr/local/bin/.goes-on', 'r+');
// Waits for a tool to say that it has begun, & tells whether one did.
$aToolBegins = function ($seconds) use ($began) {
  $ready = array($began);
  $none = NULL;
  return (int)stream_select($ready, $none, $none, 0, (int)($seconds * 1000000)) > 0 && fgets($began) !== FALSE; };
if (!$aToolBegins(20)) testStop('The stand-in was never asked to convert anything, so there was no operation to sweep around.');
$workFolders = (array)glob($dataLocation.'/Sessions/*/.convert-*');
makeOld(array_merge(array($sessionFolder, $servedFolder), $workFolders), 180);
$sweptBy = array();
foreach (array(2, 3, 4) as $index) {
  // Each is a visitor who has just come, so none of them makes this session's folders anew.
  $sweptBy[] = askServed($ports[$index], $pagePath)[0];
  makeOld(array_merge(array($sessionFolder, $servedFolder), $workFolders), 180); }
clearstatcache();
$isThere = array(is_file($sessionFolder.'/sound.wav'), is_dir($servedFolder), count($workFolders) === 1 && is_dir($workFolders[0]));
fwrite($goesOn, "go\ngo\ngo\n");
stream_set_timeout($working, 60);
$answer = (string)stream_get_contents($working);
fclose($working);
check('6.1 the session of an operation that is running, & all it reads & writes, is there however old it is & whoever sweeps', $isThere === array(TRUE, TRUE, TRUE) && $sweptBy === array(200, 200, 200), json_encode($isThere).' '.json_encode($sweptBy));
check('6.2 & what it made is placed there', strpos($answer, 'made.mp3') !== FALSE && (string)@file_get_contents($sessionFolder.'/made.mp3') === 'MADE BY ffmpeg', substr(trim(strrchr($answer, "\n\r\n")), 0, 200).' '.json_encode(namesIn($sessionFolder)));
// A workflow, which runs in a process of its own once its request has been answered. Each tool it runs is told to go on once its session looks old & was swept.
if (strpos((string)file_get_contents($tree.'/'.$entryPoint), '$_POST[\'workflowDocument\']') === FALSE) check('6.3 the application takes no request to run a workflow, so none is asked for', TRUE);
else {
  $askHow = function ($fields) use ($ports, $pagePath, $tokens) {
    list (, , $answer) = askServed($ports[1], $pagePath.'?noGui=1', array_merge($tokens, $fields));
    return preg_match('/^\{"Workflow".*$/m', $answer, $line) === 1 ? (array)json_decode($line[0], TRUE)['Workflow'] : array('State' => 'refused', 'Answer' => substr($answer, 0, 300)); };
  // The file is sent again where the sweeps above took it.
  if (!is_file($sessionFolder.'/sound.wav')) askServed($ports[1], $pagePath, $tokens, array('sound.wav' => 'sound'));
  $steps = array(array('Operation' => 'Convert', 'Options' => array('Extension' => 'ogg', 'Filename' => 'flow')), array('Operation' => 'Archive', 'Options' => array('Extension' => 'zip', 'Filename' => 'packed')));
  $status = $askHow(array_merge(array('workflowDocument' => json_encode(array('Format' => 'HRProprietary Workflow', 'Version' => 1, 'Name' => 'A suite\'s', 'Steps' => $steps))), selected('workflowFiles', array('sound.wav'))));
  $toolsSeen = $timesSwept = 0;
  $keptFolder = dirname($sessionFolder).'/.workflow-'.basename($sessionFolder);
  for ($deadline = microtime(TRUE) + 60; in_array(isset($status['State']) ? $status['State'] : 'starting', array('starting', 'running'), TRUE) && microtime(TRUE) < $deadline; usleep(100000)) {
    if ($aToolBegins(0.1)) {
      $toolsSeen++;
      $workFolders = (array)glob($dataLocation.'/Sessions/*/.[a-gi-vx-z]*-*');
      foreach (array(2, 3) as $index) {
        makeOld(array_merge(array($sessionFolder, $servedFolder, $keptFolder), $workFolders), 180);
        if (askServed($ports[$index], $pagePath)[0] === 200) $timesSwept++; }
      fwrite($goesOn, "go\n"); }
    $status = $askHow(array('workflowStatus' => '1')); }
  check('6.3 a workflow whose session looks old at each step, & is swept there, finishes', field($status, 'State') === 'finished' && $toolsSeen >= 2 && $timesSwept === 2 * $toolsSeen, $toolsSeen.' tools, '.$timesSwept.' sweeps, '.substr(json_encode($status), 0, 500));
  check('6.3a & what each step made is in the session', (string)@file_get_contents($sessionFolder.'/flow.ogg') === 'MADE BY ffmpeg' && is_file($sessionFolder.'/packed.zip'), json_encode(namesIn($sessionFolder))); }
makeOld(array($sessionFolder, $servedFolder), 180);
askServed($ports[2], $pagePath);
clearstatcache();
check('6.4 & the first sweep after it has ended takes the session once it is old enough, with what said it was held', !file_exists($sessionFolder) && !file_exists($servedFolder) && preg_grep('/^\.held-'.basename($sessionFolder).'$/', array_merge(namesIn(dirname($sessionFolder)), namesIn(dirname($servedFolder)))) === array(), json_encode(namesIn(dirname($sessionFolder))));
$raised = array();
foreach ($ports as $port) { $said = stopServing($port); if ($said !== '') $raised[] = $said; }
check('6.5 & PHP raised nothing in all of this', $raised === array(), substr(implode(' | ', $raised), 0, 400));

finish('test_sweeps');
