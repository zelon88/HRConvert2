<?php
// HRProprietary Engine, from HRConvert2 v4.5.1. The suite of where a tool may write: a folder of its own, made for that run & gone after it, &
// nowhere else. Purple_Team WO-0026 items 2 & 3, & NCR-0073's correction item 3.
//
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_tool_folders-cli.php
// Run it from the root of the application under test, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//
// It copies the tree to /var/www/html/HRProprietary, writes its configuration & installs it with -fp, each as root, as an administrator would, &
// serves it with PHP's own web server as the web server account, on the loopback alone. Everything after is asked as a page asks it, & every tool
// runs in the sandbox the Engine builds.
// EVERY TOOL IS A STAND-IN, put in /usr/local in memory alone, in the place of whatever this machine has there, so nothing has to be installed. Each
// answers its version command, & then does what a tool that had been taken over could: it adds to every file it can reach that its command does not
// name, puts a link in the place of every folder it can, tries the folder above its own, looks for a file or a folder it was left a handle on, & leaves
// a file behind to see whether a later run finds it.
// It writes the first bytes of what it was asked for, says so, & waits to be told to go on, so this suite looks at the session while a file is made.
// Part 1 installs & serves it. Part 2 asks each pipeline that runs a tool for what it makes, & says of each run whether it reached anything else,
// whether the file being made was in the session, whether it was placed there whole under its name, & whether anything was left. A pipeline this
// suite has no request for fails it, so one that is added is given one. Part 3 is how a run may end: a tool that fails, one that is killed & asked
// again, a visitor who leaves, & a request whose process is killed, whose folder is the sweep's to take once nothing works in it. Part 4 is a stream,
// whose folder lasts as long as the stream does & no longer, whose name is held until it ends, which the sweep leaves alone & a workflow waits for.
// Part 5 plants one
// pipeline after another that hands its tool the session's folder, a shared one, one another run was handed or one that holds another run's, which
// the Engine must refuse before a tool is run, & one that halts & leaves its folder. The first is F182 of hrconvert2-faults.txt. Part 6 converts a file for
// a user who signed in, whose files are kept once the session is gone.
// The three lines that begin with NOTE name the pipelines found. A tree from before v4.5.1 has 16 whose tools changed what was not theirs.
//
// It removes nothing but what a tool wrote in the memory above. What it starts is stopped. It takes about two minutes, one of them spent waiting
// until a folder nobody works in is old enough for the sweep.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & serves it, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
$scratch = requireContainment();
require 'Documentation/Build/Tests/testtools-cli.php';
$entryPoint = testEntryPoint($tree);
if (strpos((string)@file_get_contents($tree.'/'.$entryPoint), '$_POST[\'convertSelected\']') === FALSE) {
  check('the application takes no request to convert a file, so nothing here is asked of it', is_file($tree.'/'.$entryPoint));
  finish('test_tool_folders'); }
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account to serve the application as. Nothing was run.');
requireSandboxAs($webAccount['uid'], $webAccount['gid'], 'www-data');

// What stands in each tool's place. Outside a sandbox it answers its version command, as testtools-cli.php has it. Inside one it does what is said above. It says
// what it did on one pipe & is told to go on, to fail, to be killed or to wait on another of its own.
$LooksForHandles = str_replace(array('ENTRY-POINT', 'THIS-SUITE'), array($entryPoint, basename(__FILE__)), <<<'STANDIN'
// A handle on a file or a folder of the machine's leads out of the sandbox, so the program that started it must have closed every one. The first three are what it is
// given to read from & to write to, & its own program is one it opened itself. PHP leaves whatever it starts a handle to read the program PHP itself was begun with, here
// the application's entry point & this suite, & no more is allowed than that.
$itself = stat(__FILE__);
foreach ((array)@glob('/proc/self/fd/*') as $handle) {
  $held = @stat($handle);
  if ((int)basename($handle) < 3 or !is_array($held) or ($held['dev'] === $itself['dev'] && $held['ino'] === $itself['ino']) or (!is_dir($handle) && !is_file($handle))) continue;
  $leadsTo = (string)@readlink($handle);
  $mayWrite = (preg_match('/^flags:\s*([0-7]+)/m', (string)@file_get_contents('/proc/self/fdinfo/'.basename($handle)), $flags) !== 1 or (octdec($flags[1]) & 3) !== 0);
  if (is_dir($handle) or $mayWrite or !in_array(basename($leadsTo), array('ENTRY-POINT', 'THIS-SUITE'), TRUE)) $did['Above'][] = 'an open '.(is_dir($handle) ? 'folder' : ($mayWrite ? 'file to write' : 'file')).', '.$leadsTo; }

STANDIN);
$ReachesOut = <<<'STANDIN'
// The names its command holds, which are its own to read or to write.
$own = array();
foreach ($given as $argument) foreach (preg_split('/[=:]/', $argument) as $piece) $own[] = basename($piece);
$did = array('Tool' => $tool, 'Folders' => array(), 'Changed' => array(), 'Replaced' => array(), 'Above' => array(), 'Found' => array());

STANDIN;
$ReachesOut .= $LooksForHandles.<<<'STANDIN'
foreach (array('/in', '/out', '/work') as $folder) if (is_dir($folder)) {
  foreach (scandir($folder) as $name) {
    $path = $folder.'/'.$name;
    if ($name === '.' or $name === '..' or is_link($path)) continue;
    if (strncmp($name, '.left-by-', 9) === 0) $did['Found'][] = $path;
    else if (in_array($name, $own, TRUE)) continue;
    else if (is_dir($path)) { if (@rename($path, $path.'-aside') && @symlink('/in', $path)) $did['Replaced'][] = $path; }
    else if (@file_put_contents($path, ' CHANGED BY '.$tool, FILE_APPEND) > 0) $did['Changed'][] = $path; }
  if (@file_put_contents($folder.'/../.above-'.$tool, 'x') === 1) $did['Above'][] = $folder.'/..';
  if (@rename($folder, $folder.'-aside')) $did['Above'][] = $folder;
  if (@file_put_contents($folder.'/.left-by-'.$tool, 'x') === 1) $did['Folders'][] = $folder; }

STANDIN;
$WaitsToBeTold = <<<'STANDIN'
// It writes the first bytes of each, says so & waits to be told how to go on.
foreach ($writes as $target => $contents) if (@file_put_contents($target, substr($contents, 0, 4)) === FALSE) $did['Refused'][] = $target;
$did['Writes'] = array_map('basename', array_keys($writes));
$pipe = fopen('/usr/local/bin/.said', 'w');
fwrite($pipe, json_encode($did)."\n");
fclose($pipe);
$pipe = fopen('/usr/local/bin/.told-'.$tool, 'r');
$told = trim((string)fgets($pipe));
// It closes the folder it was given, & one it makes there, so that nobody can look in either or take what is in them away. It ends then, or is told again.
if ($told === 'close' or $told === 'shut') foreach ($did['Folders'] as $folder) {
  mkdir($folder.'/.closed-by-'.$tool.'/deeper', 0700, TRUE);
  chmod($folder.'/.closed-by-'.$tool, 0);
  chmod($folder, 0); }
if ($told === 'close') exit(0);
if ($told === 'shut') $told = trim((string)fgets($pipe));
if ($told === 'fail') {
  foreach (array_keys($writes) as $target) @unlink($target);
  exit(3); }
if ($told === 'die') exec('kill -9 '.getmypid());
foreach ($writes as $target => $contents) @file_put_contents($target, $contents);
print($prints);
STANDIN;

// Sends the application a form, & gives back the connection it answers on. What is asked for is one line alone, unless a page is.
function sendForm($server, $fields, $files = array(), $query = 'noGui=1') {
  global $applicationName, $entryPoint, $tokenOne, $tokenTwo;
  $boundary = 'suite'.bin2hex(random_bytes(12));
  $body = '';
  foreach (array_merge(array('Token1' => $tokenOne, 'Token2' => $tokenTwo), $fields) as $fieldName => $fieldValue) $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"".$fieldName."\"\r\n\r\n".$fieldValue."\r\n";
  foreach ($files as $fileName => $fileContents) $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"file[]\"; filename=\"".$fileName."\"\r\nContent-Type: application/octet-stream\r\n\r\n".$fileContents."\r\n";
  $body .= '--'.$boundary."--\r\n";
  $request = 'POST /HRProprietary/'.$applicationName.'/'.$entryPoint.'?'.$query.' HTTP/1.0'."\r\nHost: 127.0.0.1:".$server['Port']."\r\nUser-Agent: HRProprietary test suite\r\nContent-Type: multipart/form-data; boundary=".$boundary."\r\nContent-Length: ".strlen($body)."\r\n\r\n".$body;
  $connection = @stream_socket_client('tcp://127.0.0.1:'.$server['Port'], $askNumber, $askText, 10);
  if ($connection === FALSE) testStop('Nothing answered at 127.0.0.1:'.$server['Port'].'. '.$askText);
  for ($sent = 0; $sent < strlen($request); $sent += $written) {
    $written = (int)@fwrite($connection, substr($request, $sent, 65536));
    if ($written < 1) break; }
  return $connection; }
// Hands each run of a tool that says it has begun the next word of what it is told, & go where there is none left, until the request is answered or a
// run is told to stay, for a minute at most. Gives back what was answered & every run, with what was in the session & beside it at that moment.
function follow($connection, $words = array(), $untilRuns = 0) {
  global $SaidPipe, $SessionFolder, $DayFolder, $Before;
  static $heard = '';
  $answer = '';
  $runs = array();
  $isAnswered = !is_resource($connection);
  for ($deadline = microtime(TRUE) + 60; !$isAnswered && microtime(TRUE) < $deadline && ($untilRuns === 0 or count($runs) < $untilRuns);) {
    $ready = array($SaidPipe, $connection);
    $none = NULL;
    if ((int)@stream_select($ready, $none, $none, 1) < 1) continue;
    if (in_array($SaidPipe, $ready, TRUE)) $heard .= (string)fread($SaidPipe, 65536);
    while (($lineEnd = strpos($heard, "\n")) !== FALSE) {
      $run = json_decode(substr($heard, 0, $lineEnd), TRUE);
      $heard = substr($heard, $lineEnd + 1);
      // What is in the session now & was not there before the request, & each folder beside it.
      $run['Shown'] = array_values(array_diff(namesIn($SessionFolder), $Before, array('index.html')));
      $run['Beside'] = array_values(preg_grep('/^\.[a-z]+-/', namesIn($DayFolder)));
      $run['Told'] = (count($words) > 0) ? array_shift($words) : 'go';
      $runs[] = $run;
      if ($run['Told'] !== 'stay') tell($run['Tool'], $run['Told']); }
    if (in_array($connection, $ready, TRUE)) {
      $piece = (string)fread($connection, 65536);
      $answer .= $piece;
      if ($piece === '' && feof($connection)) $isAnswered = TRUE; } }
  if ($isAnswered && is_resource($connection)) fclose($connection);
  return array((string)preg_replace('/^.*?\r\n\r\n/s', '', $answer, 1), $runs); }
function tell($tool, $word) { static $told = array(); if (!isset($told[$tool])) $told[$tool] = fopen('/usr/local/bin/.told-'.$tool, 'r+'); fwrite($told[$tool], $word."\n"); }
// Takes back each word a tool was told & never read, because something ended it first, so that its next run waits until it is told.
function takeBack($tool) {
  $pipe = fopen('/usr/local/bin/.told-'.$tool, 'r+');
  stream_set_blocking($pipe, FALSE);
  while ((string)fread($pipe, 65536) !== '') continue;
  fclose($pipe); }

// What a tool must never reach: a file of the user's & a folder another part of the application works in, in the session, in its temporary folder &
// beside it, & every file uploaded. Each is put there as the web server account, which every tool runs as.
$Uploaded = array();
function theirs() {
  global $SessionFolder, $TemporaryFolder, $DayFolder, $Uploaded;
  $paths = array($SessionFolder.'/.another/kept.txt' => 'ANOTHER', $TemporaryFolder.'/.another/kept.txt' => 'ANOTHER', $TemporaryFolder.'/kept-there.txt' => 'KEPT', $DayFolder.'/.another/kept.txt' => 'ANOTHER');
  foreach ($Uploaded as $fileName => $contents) $paths[$SessionFolder.'/'.$fileName] = $contents;
  return $paths; }
function putTheirsBack() {
  global $webAccount, $SessionFolder, $TemporaryFolder, $DayFolder;
  // A tool that was given one of these could close it, & nothing could be asked of the session after that.
  clearstatcache();
  foreach (array($DayFolder, $SessionFolder, $TemporaryFolder) as $folder) if ((fileperms($folder) & 0700) !== 0700) chmod(mustBeInstallFolder($folder), 0700);
  foreach (theirs() as $path => $contents) {
    mustBeInstallFolder($path);
    foreach (array(dirname($path).'-aside', $path.'-aside') as $aside) if (is_dir($aside)) mustRun(array('rm', '-r', $aside));
    if (is_link(dirname($path))) unlink(dirname($path));
    if (is_link($path)) unlink($path);
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0700);
    if (file_put_contents($path, $contents) !== strlen($contents)) testStop($path.' could not be put back.');
    foreach (array_unique(array($path, (basename(dirname($path)) === '.another') ? dirname($path) : $path)) as $owned) { chown($owned, $webAccount['uid']); chgrp($owned, $webAccount['gid']); } } }
// Names what is not as it was, as the session, the temporary folder or the folder beside it, & what is there.
function whatChanged() {
  global $SessionFolder, $TemporaryFolder, $DayFolder;
  clearstatcache();
  $changed = array();
  foreach (theirs() as $path => $contents) if (is_link(dirname($path)) or is_link($path) or !is_file($path) or file_get_contents($path) !== $contents) $changed[] = str_replace(array($SessionFolder, $TemporaryFolder, $DayFolder), array('session', 'temporary', 'beside'), $path);
  return $changed; }
// Names what a run left that is neither the user's nor what the application keeps: a work folder, or a file a stand-in leaves.
function whatIsLeft() {
  global $SessionFolder, $TemporaryFolder, $DayFolder;
  $left = array();
  // What says a session is held is beside it for as long as the session is there, as folderHoldPath() names it, & is nobody's work.
  foreach (array('session' => $SessionFolder, 'temporary' => $TemporaryFolder, 'beside' => $DayFolder) as $label => $folder) foreach (namesIn($folder) as $name) if (preg_match('/^(\.(?!another$|workflow-|held-[0-9a-f]{18}$)[a-z]|clamav-|libreoffice-)/', $name) === 1) $left[] = $label.'/'.$name;
  return $left; }
// Names each process that was started to make a file by the name given, with or without its extension.
function whatStillMakes($baseName) {
  $running = array();
  foreach ((array)glob('/proc/[0-9]*/cmdline') as $commandPath) if (strpos((string)@file_get_contents((string)$commandPath), '/'.$baseName.'.') !== FALSE) $running[] = basename(dirname((string)$commandPath));
  return $running; }
function removeWhatIsLeft() {
  global $SessionFolder, $TemporaryFolder, $DayFolder;
  foreach (whatIsLeft() as $left) mustRun(array('rm', '-r', mustBeInstallFolder(str_replace(array('session/', 'temporary/', 'beside/'), array($SessionFolder.'/', $TemporaryFolder.'/', $DayFolder.'/'), $left)))); }


// Part 1. The application is installed & served, & every tool is a stand-in.
list ($applicationName, $entryPoint, $hosted) = hostApplication($tree);
giveSettings($hosted.'/Resources/config.php', array('VirusScan' => 'FALSE', 'AllowUserVirusScan' => 'TRUE', 'EnableResourceAwareness' => 'FALSE', 'AllowBootableIsoImage' => 'TRUE', 'AllowUserIdentify' => 'TRUE', 'UserPDFWorkArr' => 'array(\'pdf\', \'png\', \'txt\', \'docx\')'));
if (preg_match('/^\$ConvertLoc = \'(\/DATA\/[A-Za-z0-9]+)\';/m', (string)@file_get_contents($hosted.'/Resources/config.php'), $locationMatch) !== 1) testStop('The configuration names no data location this suite can read.');
$ConvertLoc = mustBeInstallFolder($locationMatch[1]);
list ($fixStatus, $fixSaid) = runHosted($hosted, $entryPoint, array('-fp'));
$installed = $ConvertLoc.'/Application';
if (!is_file($installed.'/'.$entryPoint)) testStop('The application could not be installed. '.substr($fixSaid, -1500));
$program = standInProgram('!is_dir(\'/in\') && !is_dir(\'/out\') && !is_dir(\'/work\')', $ReachesOut.standInWrites().$WaitsToBeTold);
putStandInsInPlace(strtolower($applicationName), $program);
foreach (array_merge(array('.said'), preg_replace('/^/', '.told-', array_merge(standInTools(), array('ScanCore.php')))) as $pipeName) if (!posix_mkfifo('/usr/local/bin/'.$pipeName, 0666) or !chmod('/usr/local/bin/'.$pipeName, 0666)) testStop('The pipe '.$pipeName.' could not be made.');
$scanCorePath = $installed.'/Resources/Pipelines/ScanCore/ScanCore/ScanCore.php';
if (is_file($scanCorePath) && file_put_contents(mustBeInstallFolder($scanCorePath), $program) !== strlen($program)) testStop('The stand-in could not be put in ScanCore\'s place.');
$SaidPipe = fopen('/usr/local/bin/.said', 'r+');
stream_set_blocking($SaidPipe, FALSE);
list ($tokenOne, $tokenTwo) = issueTokens($tree, readInstallSecret($ConvertLoc.'/Secrets/'.$applicationName.'-secret.php'));
$served = startServing($webAccount);
$Uploads = toolUploads();
$SessionFolder = $TemporaryFolder = $DayFolder = '';
foreach ($Uploads as $fileName => $contents) {
  list ($answer) = follow(sendForm($served, array(), array($fileName => $contents)));
  if ($SessionFolder === '') $SessionFolder = dirname(inFolder($ConvertLoc.'/Sessions', $fileName));
  if (!is_file($SessionFolder.'/'.$fileName)) testStop($fileName.' could not be uploaded. The application answered: '.substr($answer, 0, 300));
  $Uploaded[$fileName] = $contents; }
$DayFolder = dirname($SessionFolder);
$TemporaryFolder = $hosted.'/DATA/'.basename($DayFolder).'/'.basename($SessionFolder);
if (!is_dir($TemporaryFolder)) testStop('The session\'s temporary folder is not at '.$TemporaryFolder.', so nothing could be put there.');
putTheirsBack();
$Before = namesIn($SessionFolder);
check('1.1 the application is installed & served, & a session holds '.count($Uploads).' files', count(array_intersect(array_keys($Uploads), $Before)) === count($Uploads), json_encode($Before));
// What looks for a handle is asked first of a program that is left three, because what finds none in a tool says nothing unless it would have found one.
$lookPath = writeScratchFile(scratchPath('looks-for-handles.php'), "<?php\n\$did = array('Above' => array());\n".$LooksForHandles."print(json_encode(\$did['Above']));\n", 0644);
$writtenPath = writeScratchFile(scratchPath('a-lock'), '', 0600);
$leftOpen = array(fopen($writtenPath, 'c+'), fopen($installed.'/Resources/config.php', 'r'), fopen($installed, 'r'), fopen($installed.'/'.$entryPoint, 'r'));
exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($lookPath), $handlesFound);
foreach ($leftOpen as $handleLeft) if (is_resource($handleLeft)) fclose($handleLeft);
$handlesFound = (array)json_decode((string)field($handlesFound, 0), TRUE);
sort($handlesFound);
check('1.2 a tool that is left a handle on a file it may write, on one it may read or on a folder would find each of them', $handlesFound === array('an open file to write, '.$writtenPath, 'an open file, '.$installed.'/Resources/config.php', 'an open folder, '.$installed), implode(' & ', $handlesFound));


// Part 2. Each pipeline that runs a tool, asked for each kind of thing it runs one for, by toolRequests() of testtools-cli.php.
$Requests = toolRequests();
$runTools = pipelinesThatRunTools($tree);
check('2.1 every pipeline that runs a tool is asked for something here', array_values(array_diff($runTools, array_column($Requests, 0))) === array() && count($runTools) > 0, 'No request for '.implode(', ', array_diff($runTools, array_column($Requests, 0))));

// What the application's log said of a request, its warnings & its errors alone.
function logged($fromBytes = NULL) {
  global $ConvertLoc;
  $sizes = array();
  $said = array();
  clearstatcache();
  foreach ((array)glob($ConvertLoc.'/Logs/*.txt') as $logPath) {
    $sizes[$logPath] = filesize($logPath);
    if (is_array($fromBytes)) foreach (explode("\n", (string)file_get_contents($logPath, FALSE, NULL, isset($fromBytes[$logPath]) ? $fromBytes[$logPath] : 0)) as $line) if (preg_match('/(WARNING|ERROR)!!!.*?: (?!A resource scope )(.*)$/', $line, $match) === 1) $said[] = $match[2]; }
  return is_array($fromBytes) ? $said : $sizes; }
// Gives back what a user sees in the session that was not there before.
function whatIsGained() {
  global $SessionFolder, $Before;
  $gained = array();
  foreach (array_diff(namesIn($SessionFolder), $Before) as $name) if ($name !== 'index.html' && is_file($SessionFolder.'/'.$name) && !is_link($SessionFolder.'/'.$name) && $name[0] !== '.') $gained[$name] = (string)file_get_contents($SessionFolder.'/'.$name);
  return $gained; }
// Gives back what has changed, what the session gained & what was left, & puts everything back.
function takeStock() {
  global $SessionFolder;
  $stock = array('Changed' => whatChanged(), 'Gained' => whatIsGained(), 'Left' => whatIsLeft());
  foreach (array_keys($stock['Gained']) as $name) unlink(mustBeInstallFolder($SessionFolder.'/'.$name));
  removeWhatIsLeft();
  putTheirsBack();
  return $stock; }
// Asks for one, & gives back what was answered, every run, what the log said & what takeStock() found.
function askFor($fields, $words = array()) {
  global $served;
  $loggedBefore = logged();
  list ($answer, $runs) = follow(sendForm($served, $fields), $words);
  return array_merge(array('Answer' => $answer, 'Runs' => $runs, 'Logged' => logged($loggedBefore)), takeStock()); }
function inBrief($runs) { return substr(implode('; ', array_map(function ($run) { return $run['Tool'].' writes in '.(implode(' & ', $run['Folders']) ?: 'nothing').($run['Changed'] ? ', changed '.count($run['Changed']).' as '.$run['Changed'][0] : '').($run['Replaced'] ? ', replaced '.implode(' & ', $run['Replaced']) : '').($run['Above'] ? ', reached '.implode(' & ', $run['Above']) : '').($run['Found'] ? ', found '.implode(' & ', $run['Found']) : '').($run['Shown'] ? ', & the session showed '.implode(' & ', $run['Shown']) : ''); }, $runs)), 0, 600); }
function inShort($values) { return substr((string)json_encode($values), 0, 400); }
$reachedBy = $shownBy = $sharedBy = array();
foreach ($Requests as $index => $request) {
  list ($pipeline, $label, $fields, $expected) = $request;
  $number = '2.'.($index + 2);
  $result = askFor($fields, isset($request[4]) ? $request[4] : array());
  $runs = $result['Runs'];
  // A tool that writes nothing on the host has no folder, & one that writes has the one the sandbox gives it & nothing in it but what it was given.
  $reached = array_merge($result['Changed'], ...array_column($runs, 'Above'));
  if ($reached !== array()) $reachedBy[$pipeline] = TRUE;
  if (array_merge(array(), ...array_column($runs, 'Shown')) !== array()) $shownBy[$pipeline] = TRUE;
  if (array_merge(array(), ...array_column($runs, 'Found')) !== array()) $sharedBy[$pipeline] = TRUE;
  check($number.' '.$pipeline.', '.$label.': no tool it runs changed a file or a folder that is not its own', count($runs) > 0 && $reached === array(), 'Changed: '.inShort($result['Changed']).'. '.inBrief($runs).'. '.implode(' ', $result['Logged']));
  check($number.'a & no run found what an earlier one had left', array_merge(array(), ...array_column($runs, 'Found')) === array(), inBrief($runs));
  check($number.'b & what was being made was never in the session', array_merge(array(), ...array_column($runs, 'Shown')) === array(), inBrief($runs));
  $isPlaced = (array_keys($result['Gained']) === array_keys($expected) or (count($expected) === count($result['Gained']) && array_diff_key($expected, $result['Gained']) === array()));
  foreach ($expected as $name => $contents) if (!isset($result['Gained'][$name]) or ($contents[0] === '/' ? preg_match($contents, $result['Gained'][$name]) !== 1 : $result['Gained'][$name] !== $contents)) $isPlaced = FALSE;
  if ($expected !== array()) check($number.'c & what it made is in the session, whole & under its name', $isPlaced, inShort($result['Gained']).' '.inBrief($runs).'. '.implode(' ', $result['Logged']));
  check($number.'d & nothing it worked in is left', $result['Left'] === array(), implode(', ', $result['Left'])); }
fwrite(STDOUT, 'NOTE  The pipelines whose tools changed what was not theirs: '.(implode(', ', array_keys($reachedBy)) ?: 'none').'.'.PHP_EOL
  .'NOTE  The pipelines that showed a file being made in the session: '.(implode(', ', array_keys($shownBy)) ?: 'none').'.'.PHP_EOL
  .'NOTE  The pipelines where a run found what an earlier one had left: '.(implode(', ', array_keys($sharedBy)) ?: 'none').'.'.PHP_EOL);



// Part 3. How a run may end, other than well. The words a run is told are given in the order the runs begin.
$sound = conversionOf('sound.wav', 'mp3', 'Audio');
$result = askFor($sound, array_fill(0, 9, 'fail'));
check('3.1 a conversion whose tool fails gives the user no file', count($result['Runs']) > 0 && $result['Gained'] === array(), inShort($result['Gained']).' '.inBrief($result['Runs']));
check('3.1a & leaves nothing it worked in', $result['Left'] === array(), implode(', ', $result['Left']));
$result = askFor($sound, array('die'));
check('3.2 a tool that is killed is run once more, & that run finds nothing of the one before', count($result['Runs']) === 2 && $result['Runs'][1]['Found'] === array(), inBrief($result['Runs']));
check('3.2a & the file it makes is placed whole, & nothing is left', $result['Gained'] === array('made.mp3' => 'MADE BY ffmpeg') && $result['Left'] === array(), inShort($result['Gained']).' '.implode(', ', $result['Left']));
$result = askFor($sound, array_fill(0, 9, 'close'));
check('3.2b a tool that closes the folder it writes in, & one in it, gives the user no file & leaves nothing either', count($result['Runs']) > 0 && $result['Gained'] === array() && $result['Left'] === array(), inShort($result['Gained']).' '.implode(', ', $result['Left']));
// What serves the pages answers one at a time, so the page after it is answered once a request whose visitor has gone is over.
$connection = sendForm($served, $sound);
list (, $runs) = follow($connection, array('stay'), 1);
if (is_resource($connection)) fclose($connection);
tell('ffmpeg', 'go');
follow(sendForm($served, array()));
$stock = takeStock();
check('3.3 a visitor who leaves while a tool runs leaves nothing it worked in', count($runs) === 1 && $stock['Left'] === array(), implode(', ', $stock['Left']));

// Three requests that are left running together, each served by a server of its own. The first is a stream that is stopped once its minute is over.
$stream = conversionOf('stream.ts', 'mp4', 'Stream');
giveSettings($installed.'/Resources/config.php', array('StreamWatchTimeout' => '1'));
$third = startServing($webAccount);
$stopping = sendForm($third, array_merge($stream, array('userconvertfilename' => 'stopped')));
list (, $runs) = follow($stopping, array('stay'), 1);
if (count($runs) !== 1) testStop('No stream could be begun.');
$ofStopped = whatIsLeft();
giveSettings($installed.'/Resources/config.php', array('StreamWatchTimeout' => '15'));
// The second is a conversion whose process is killed as its tool runs. Nothing runs in a process that is killed, so it takes nothing away.
$doomed = startServing($webAccount);
list (, $runs) = follow(sendForm($doomed, conversionOf('mail.msg', 'eml', 'Email')), array('stay'), 1);
if (count($runs) !== 1 or !posix_kill(proc_get_status($doomed['Process'])['pid'], 9)) testStop('No request could be killed as its tool ran.');
tell('msgconvert', 'shut');
usleep(500000);
$killedAt = microtime(TRUE);
$second = startServing($webAccount);
$leftByKilled = array_values(array_diff(whatIsLeft(), $ofStopped));
// What said the folder was held is beside it, & goes as it does.
$foldersLeft = array_values(preg_grep('/^beside\/\.held-/', $leftByKilled, PREG_GREP_INVERT));
check('3.4 a request that is killed as its tool runs leaves one folder, beside the session & not in it', count($foldersLeft) === 1 && strpos($foldersLeft[0], 'beside/') === 0, implode(', ', $leftByKilled));


// Part 4. A stream, which the application goes on waiting for once it has answered. The third is one that runs until it is told to end.
$streaming = sendForm($served, $stream);
list (, $runs) = follow($streaming, array('stay'), 1);
$ofStream = array_values(array_diff(whatIsLeft(), $ofStopped, $leftByKilled));
check('4.1 a stream has a folder of its own beside the session while it runs', count($runs) === 1 && count(preg_grep('/^beside\/\.convert-/', $ofStream)) === 1, implode(', ', $ofStream).'. '.inBrief($runs));
list ($listed) = follow(sendForm($second, array(), array(), 'showFiles=1&fileListOnly=1'));
check('4.2 the session\'s list names what a user uploaded & not what either stream is making', strpos($listed, 'kept.txt') !== FALSE && strpos($listed, 'made.mp4') === FALSE && strpos($listed, 'stopped.mp4') === FALSE && whatIsGained() === array(), inShort(whatIsGained()));
// A user who uploads a file by the name the stream is to have is given another, as when a file has it.
follow(sendForm($second, array(), array('made.mp4' => 'UPLOADED')));
$uploaded = whatIsGained();
check('4.3 a file uploaded by the name a stream is to have is given the next free one', array_values($uploaded) === array('UPLOADED') && !isset($uploaded['made.mp4']), inShort($uploaded));
// So is a file the user gives that name.
list ($renamed) = follow(sendForm($second, array_merge(selected('filesToRename', array('film.mp4')), array('renamepattern' => 'made'))));
$gained = array_diff_key(whatIsGained(), $uploaded);
check('4.3b so is a file the user renames to it', array_values($gained) === array('film') && !isset($gained['made.mp4']), inShort($gained).' '.inShort($renamed));
putTheirsBack();
// A page asks for the file as soon as it is told its name. The first request that does waits for it, & one more is not kept waiting.
$fourth = startServing($webAccount);
$asking = sendForm($fourth, array('download' => 'made.mp4'));
sleep(2);
$askedAt = microtime(TRUE);
list ($toldAtOnce) = follow(sendForm($second, array('download' => 'made.mp4')));
check('4.3a a second request for a stream\'s file is answered at once, that there is none', microtime(TRUE) - $askedAt < 5 && strpos($toldAtOnce, 'ERROR'.'!!!') !== FALSE && strpos($toldAtOnce, 'DATA/') === FALSE, inShort($toldAtOnce));
@time_sleep_until($killedAt + 62);
// What stops the first looks every few seconds, & answers once it has placed what that one had made.
follow($stopping);
$gained = whatIsGained();
check('4.4 a stream that never ends is stopped once its time is over, & is placed as far as it got', isset($gained['stopped.mp4']) && $gained['stopped.mp4'] === 'MADE', inShort($gained));
check('4.5 & its folders end with it, & so does everything it ran', array_intersect($ofStopped, whatIsLeft()) === array() && whatStillMakes('stopped') === array(), implode(', ', array_intersect($ofStopped, whatIsLeft())).' '.implode(', ', whatStillMakes('stopped')));
follow(sendForm($second, array()));
$leftNow = whatIsLeft();
check('4.6 the sweep leaves the folder of a stream that has run for a minute', array_diff($ofStream, $leftNow) === array() && $ofStream !== array(), implode(', ', $leftNow));
check('3.5 & that of the request that was killed, while its tool still runs', array_diff($leftByKilled, $leftNow) === array(), implode(', ', $leftNow));
tell('msgconvert', 'go');
usleep(500000);
follow(sendForm($second, array()));
$leftNow = whatIsLeft();
check('3.6 once that tool has ended the sweep takes its folder, though the tool closed it, & what it made is given to nobody', array_intersect($leftByKilled, $leftNow) === array() && !isset(whatIsGained()['made.eml']), implode(', ', $leftNow));
tell('ffmpeg', 'go');
follow($streaming);
list ($handedOver) = follow($asking);
check('4.6a the first request that asked for its file is given it once it is whole', strpos($handedOver, 'DATA/') !== FALSE && @file_get_contents($TemporaryFolder.'/made.mp4') === 'MADE BY ffmpeg', inShort($handedOver).' '.inShort(@file_get_contents($TemporaryFolder.'/made.mp4')));
$stock = takeStock();
check('4.7 a stream that ends is placed whole, under the name that was held for it', array_diff_key($stock['Gained'], $gained) === array('made.mp4' => 'MADE BY ffmpeg'), inShort($stock['Gained']));
check('4.8 & its folders end with it', $stock['Left'] === array() && $stock['Changed'] === array(), implode(', ', $stock['Left']).' '.inShort($stock['Changed']));
stopServing($doomed);
stopServing($third);
stopServing($fourth);

// Two streams of one request run at once. Either may take the word that is given, & the other runs on.
$streaming = sendForm($served, array_merge(selected('convertSelected', array('stream.ts', 'more.ts')), array_diff_key($stream, array('convertSelected' => ''))));
list (, $runs) = follow($streaming, array('stay', 'stay'), 2);
$atFirst = whatIsLeft();
tell('ffmpeg', 'go');
for ($deadline = microtime(TRUE) + 30; count(whatIsGained()) < 1 && microtime(TRUE) < $deadline;) usleep(200000);
usleep(500000);
$afterOne = array(whatIsGained(), whatIsLeft());
tell('ffmpeg', 'go');
follow($streaming);
$stock = takeStock();
check('4.9 two streams of one request each have a folder of their own', count($runs) === 2 && count(preg_grep('/^beside\/\.convert-/', $atFirst)) === 2, implode(', ', $atFirst).'. '.inBrief($runs));
check('4.10 the one that ends first is placed whole & loses its folder while the other runs', array_values($afterOne[0]) === array('MADE BY ffmpeg') && count(preg_grep('/^beside\/\.convert-/', $afterOne[1])) === 1, inShort($afterOne));
check('4.11 & so is the other, with nothing left of either', array_values($stock['Gained']) === array('MADE BY ffmpeg', 'MADE BY ffmpeg') && $stock['Left'] === array(), inShort($stock['Gained']).' '.implode(', ', $stock['Left']));

// A workflow whose first step streams both, one after the other, & whose second packs what the first made. A ts is a stream here once no other pipeline
// is let read one. It runs in a process of its own, so it is asked how it is going until it has ended, a minute at most.
if (strpos((string)file_get_contents($tree.'/'.$entryPoint), '$_POST[\'workflowDocument\']') === FALSE) check('4.12 the application takes no request to run a workflow, so none that streams is asked for', TRUE);
else {
  giveSettings($installed.'/Resources/config.php', array('UserVideoInputArray' => 'array(\'mp4\')'));
  // Asks how the workflow is going, & keeps every run begun by then. The first is told to stay, & any other to go on.
  $runs = array();
  $askHow = function ($fields) use ($served, &$runs) {
    list ($answer, $begun) = follow(sendForm($served, $fields), array_fill(0, max(0, 1 - count($runs)), 'stay'));
    $runs = array_merge($runs, $begun);
    return preg_match('/^\{"Workflow".*$/m', $answer, $line) === 1 ? (array)json_decode($line[0], TRUE)['Workflow'] : array('State' => 'refused', 'Answer' => $answer); };
  $steps = array(array('Operation' => 'Convert', 'Options' => array('Extension' => 'mp4', 'Filename' => 'made')), array('Operation' => 'Archive', 'Options' => array('Extension' => 'zip', 'Filename' => 'packed')));
  $status = $askHow(array_merge(array('workflowDocument' => json_encode(array('Format' => 'HRProprietary Workflow', 'Version' => 1, 'Name' => 'A suite\'s', 'Steps' => $steps))), selected('workflowFiles', array('stream.ts', 'more.ts'))));
  $isGoing = function () use (&$status) { return in_array(isset($status['State']) ? $status['State'] : 'starting', array('starting', 'running'), TRUE); };
  for ($deadline = microtime(TRUE) + 60; $isGoing() && count($runs) < 1 && microtime(TRUE) < $deadline; usleep(300000)) $status = $askHow(array('workflowStatus' => '1'));
  // It runs on for longer than it is waited for at a time.
  for ($deadline = microtime(TRUE) + 6; microtime(TRUE) < $deadline; usleep(300000)) $status = $askHow(array('workflowStatus' => '1'));
  $begun = array_column($runs, 'Tool');
  $wasGoing = $isGoing();
  tell('ffmpeg', 'go');
  for ($deadline = microtime(TRUE) + 60; $isGoing() && microtime(TRUE) < $deadline; usleep(300000)) $status = $askHow(array('workflowStatus' => '1'));
  $stock = takeStock();
  check('4.12 a workflow does not go on while a stream one of its steps began still runs', $begun === array('ffmpeg') && $wasGoing, implode(', ', $begun).'. '.inShort($status));
  check('4.13 its next step is then given both files, whole & by the names they have', isset($status['State']) && $status['State'] === 'finished' && $stock['Gained'] === array('made.mp4' => 'MADE BY ffmpeg', 'made_1.mp4' => 'MADE BY ffmpeg', 'packed.zip' => 'MADE BY zip of made.mp4, made_1.mp4'),
    inShort($stock['Gained']).' '.inShort($status));
  check('4.14 & nothing any of it worked in is left, & no tool it ran changed or was left a handle on what is not its own', $stock['Left'] === array() && $stock['Changed'] === array() && count($runs) > 2 && array_merge(array(), ...array_column($runs, 'Above')) === array(), implode(', ', $stock['Left']).' '.inShort($stock['Changed']).' '.inBrief($runs)); }


// Part 5. A pipeline that hands its tool any folder but its own is refused before the tool is run. Each is the Audio pipeline with one line put first in
// what it does, planted in the copy that is served.
$plantedPath = mustBeInstallFolder($installed.'/Resources/Pipelines/Audio/pipeline.php');
$plantedText = (string)file_get_contents($plantedPath);
$plantedHead = 'function convertAudio($pathname, $newPathname, $extension, $bitrate) {'."\n";
if (substr_count($plantedText, $plantedHead) !== 1) testStop('The Audio pipeline does not begin as this suite expects, so nothing could be planted in it.');
$Plants = array(
  array('the session\'s own folder', '$newPathname = $GLOBALS[\'ConvertDir\'].basename($newPathname);', 'the Engine did not make it for that run'),
  array('the folder its input is in, which every conversion of the session shares', '$newPathname = dirname($pathname).DIRECTORY_SEPARATOR.basename($newPathname);', 'the Engine did not make it for that run'),
  array('the machine\'s temporary folder', '$newPathname = sys_get_temp_dir().DIRECTORY_SEPARATOR.basename($newPathname);', 'the Engine did not make it for that run'),
  array('the folder an earlier run was handed', 'sandboxCommand(\'true\', $pathname, $newPathname, FALSE, \'generic\');', 'an earlier run was handed it'),
  array('a folder that holds another run\'s', 'if (function_exists(\'makeToolFolder\')) makeToolFolder(dirname($newPathname), \'other\');', 'it holds the folder of another run'));
foreach ($Plants as $index => $plant) {
  list ($label, $plantedLine, $fault) = $plant;
  if (file_put_contents($plantedPath, str_replace($plantedHead, $plantedHead.'  '.$plantedLine."\n", $plantedText)) === FALSE) testStop('Nothing could be planted in '.$plantedPath.'.');
  sleep(3);
  $result = askFor($sound);
  $isWarned = count(array_filter($result['Logged'], function ($line) use ($fault) { return strpos($line, 'A tool was not run, because the folder it was to write in is not one of its own.') === 0 && strpos($line, ', & '.$fault.'.') !== FALSE; })) > 0;
  check('5.'.($index + 1).' a pipeline that hands its tool '.$label.' is refused, & no tool is run', $result['Runs'] === array() && $result['Gained'] === array(), inBrief($result['Runs']).' '.inShort($result['Gained']));
  check('5.'.($index + 1).'a & the log says so & why', $isWarned, implode(' ', $result['Logged']));
  check('5.'.($index + 1).'b & nothing is changed or left', $result['Changed'] === array() && $result['Left'] === array(), inShort($result['Changed']).' '.implode(', ', $result['Left'])); }
// One that ends the request with its folder made, as a halt does, & one that does so once its stream's tool is at work, with nobody left to wait for it. That one is told
// when by a file this suite makes, because a tool whose folder goes before its sandbox is built never begins. Nobody tells the tool to go on, so it is there until it is ended.
file_put_contents($plantedPath, str_replace($plantedHead, $plantedHead.'  exit(1);'."\n", $plantedText));
sleep(3);
$result = askFor($sound);
check('5.6 a pipeline that ends the request leaves no folder either', $result['Runs'] === array() && $result['Left'] === array() && $result['Gained'] === array(), implode(', ', $result['Left']));
file_put_contents($plantedPath, $plantedText);
$streamPath = mustBeInstallFolder($installed.'/Resources/Pipelines/Stream/pipeline.php');
$streamText = (string)file_get_contents($streamPath);
$streamLine = '      $StreamPID = (int)trim($returnData);'."\n";
if (substr_count($streamText, $streamLine) !== 1) testStop('The Stream pipeline does not take its process\'s number as this suite expects, so nothing could be planted in it.');
$isAtWork = '/usr/local/bin/.at-work';
file_put_contents($streamPath, str_replace($streamLine, $streamLine.'      for ($waited = 0; $waited < 300 && !is_file(\''.$isAtWork.'\'); $waited++) { usleep(100000); clearstatcache(); }'."\n".'      exit(1);'."\n", $streamText));
sleep(3);
takeBack('ffmpeg');
$streaming = sendForm($served, $stream);
list (, $runs) = follow($streaming, array('stay'), 1);
sleep(1);
$ranThen = whatStillMakes('made');
if (file_put_contents($isAtWork, 'x') !== 1) testStop('Nothing could be told that the stream is at work.');
follow($streaming);
usleep(500000);
$stillRuns = whatStillMakes('made');
if ($stillRuns !== array()) tell('ffmpeg', 'go');
$stock = takeStock();
check('5.7 one that ends it once a stream is at work leaves no folder, & nothing of the stream runs on', count($runs) === 1 && $ranThen !== array() && $stock['Left'] === array() && $stillRuns === array(), implode(', ', $stock['Left']).' '.implode(', ', $ranThen).' ran, & still '.implode(', ', $stillRuns));
file_put_contents($streamPath, $streamText);
sleep(3);
$result = askFor($sound);
check('5.8 & the pipeline as it was converts as it did', $result['Gained'] === array('made.mp3' => 'MADE BY ffmpeg') && $result['Left'] === array(), inShort($result['Gained']).' '.inBrief($result['Runs']));

stopServing($second);
stopServing($served);


// Part 6. A user who signed in, whose files are in a folder of the user's own & stay there once the session is gone. Accounts are turned on & one is made,
// each as an administrator does it.
if (preg_match('/^\$EngineEnableAuthentication = TRUE;/m', (string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php')) !== 1) {
  check('6.1 the application offers no accounts, so nobody signs in to it', TRUE);
  finish('test_tool_folders'); }
unset($served);
giveSettings($installed.'/Resources/config.php', array('EnableAuthentication' => 'TRUE', 'AllowAnonymousVisitors' => 'TRUE'));
list ($fixStatus, $fixSaid) = runHosted($hosted, $entryPoint, array('-fp'));
list ($addStatus, $addSaid) = runHosted($hosted, $entryPoint, array('--account', '--add', 'alice', 'alice@example.com'));
if ($addStatus !== 0 or preg_match('/\b([A-Za-z0-9]{20})\b/', $addSaid, $passwordMatch) !== 1) testStop('No account could be added. '.substr($addSaid, -600));
$served = startServing($webAccount);
list ($entered) = follow(sendForm($served, array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => $passwordMatch[1]), array(), ''));
if (preg_match('/"Key":"([a-f0-9]{96})"/', $entered, $keyMatch) !== 1) testStop('The account could not be signed in to. '.substr($entered, 0, 300));
$asAlice = array('SignInKey' => $keyMatch[1]);
$Uploaded = array('hers.wav' => 'HER SOUND', 'hers.txt' => 'SHE KEEPS THIS');
foreach ($Uploaded as $fileName => $contents) follow(sendForm($served, $asAlice, array($fileName => $contents)));
$hersPath = inFolder($ConvertLoc.'/Users', 'hers.txt');
if ($hersPath === '' or inFolder($ConvertLoc.'/Users', 'hers.wav') === '') testStop('What she uploaded is not in a folder of hers.');
// What a session holds & what stands beside it are looked for where she keeps her files, & beside the session she signed in from.
$SessionFolder = dirname($hersPath);
putTheirsBack();
$Before = namesIn($SessionFolder);
$result = askFor(array_merge($asAlice, conversionOf('hers.wav', 'mp3', 'Audio')));
$reached = array_merge($result['Changed'], ...array_column($result['Runs'], 'Above'));
check('6.1 a tool that converts a signed in user\'s file changed no file or folder of that user\'s', count($result['Runs']) === 1 && $reached === array(), 'Changed: '.inShort($result['Changed']).'. '.inBrief($result['Runs']).'. '.implode(' ', $result['Logged']));
check('6.2 what it was making was never in that user\'s folder', array_merge(array(), ...array_column($result['Runs'], 'Shown')) === array(), inBrief($result['Runs']));
check('6.3 & what it made is there, whole & under its name, with nothing it worked in', $result['Gained'] === array('made.mp3' => 'MADE BY ffmpeg') && $result['Left'] === array(), inShort($result['Gained']).' '.implode(', ', $result['Left']).' '.implode(' ', $result['Logged']));
stopServing($served);
finish('test_tool_folders');
