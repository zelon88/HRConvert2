<?php
// HRProprietary Engine, from HRConvert2 v4.5.1. The suite of a server & a container where no sandbox can be built: that everything a tool is run for is refused, that what says so
// names one fix & the error's number, & that each error's entry in ERROR_DESCRIPTIONS.txt says truly whether a setting releases it. Purple_Team WO-0026 & MN-0027.
//
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_no_sandbox-cli.php [TREE]
// Run it from the root of the application under test, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run. TREE is another release's, to test instead.
//
// It copies the tree to /var/www/html/HRProprietary, writes its configuration & installs it with -fp, each as root, as an administrator would, & serves it with PHP's own web server as
// the web server account, on the loopback alone. Everything after is asked as a page asks it.
// BUBBLEWRAP IS A STAND-IN THAT REFUSES, in memory alone, with the words Bubblewrap refuses with where a kernel or a container runtime lets it make no namespace. So is every tool a
// stand-in, which writes down that it was run, writes what it is told to & reaches nothing. No sandbox is built here, & nothing a machine has is run in one's place.
// Part 1 installs & serves it, & asks -v. Part 2 asks every pipeline that runs a tool for what it makes, on a server, by toolRequests() of testtools-cli.php, & for a playlist that names
// another & a file from an address, which curl fetches. Part 3 asks for the same in a container, which /run/.containerenv in memory makes of this. Each is asked with the settings as the
// release ships them, & then with the one that decides there turned off, & each runs a workflow whose one step is refused. Part 4 scans an upload. Part 5 holds the entries of
// ERROR_DESCRIPTIONS.txt to what Parts 2 & 3 saw.
// A tree from before v4.5.1 fails here: its warning offers the setting, its page says nothing of why, its catalogue does not say what releases what, & its container runs what it can.
//
// It removes nothing & changes no setting of this machine's kernel: /proc/sys is read only for the run. What it starts is stopped. It takes about two minutes.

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
  finish('test_no_sandbox'); }
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account to serve the application as. Nothing was run.');
// -fp lifts a restriction of the kernel's where Bubblewrap refuses twice & a setting lets it. This Bubblewrap refuses always, so nothing here may reach that switch.
mustRun(array('mount', '--bind', '/proc/sys', '/proc/sys'));
mustRun(array('mount', '-o', 'remount,ro,bind', '/proc/sys'));
if (is_writable('/proc/sys/kernel/hostname')) testStop('/proc/sys could not be made read only, so nothing was run.');

// What a tool does here. It writes down that it was run, & writes what its command tells it to.
$ItsWork = <<<'WORK'
file_put_contents('/usr/local/bin/.ran', $tool."\n", FILE_APPEND);
WORK;
$ItsWork .= "\n".standInWrites().<<<'WORK'
// What is fetched from an address is a playlist or a segment where its name says so, & the status curl prints is that of an address that has it.
if ($tool === 'curl') {
  $prints = "\n200\n";
  if (substr($last, -5) === '.m3u8') $writes[$after('-o')] = "#EXTM3U\n#EXT-X-TARGETDURATION:1\n#EXTINF:1,\nhttps://10.1.2.3/one.ts\n#EXT-X-ENDLIST\n";
  if (substr($last, -3) === '.ts') $writes[$after('-o')] = str_repeat("\x47".str_repeat("\0", 187), 6); }
foreach ($writes as $target => $contents) @file_put_contents($target, $contents);
print($prints);
WORK;
$VersionIsAsked = '$given === array() or $given[0] === \'-list\' or $tool === \'perl\' or $tool === \'gs\' or in_array(\'--python-expr\', $given, TRUE) or ($tool === \'python3.14\' && preg_grep(\'/^-[cm]$/\', $given) !== array())'
  .' or (count($given) === 1 && preg_match(\'/^(-{0,2}v(er|ersion)?|i|listext)$/iD\', $given[0]) === 1)';

// What the application's log gained since it was last measured: each warning & each error, as its number, which is 0 for a warning, & what it says.
function logGained($fromSizes = NULL) {
  global $ConvertLoc;
  $sizes = $gained = array();
  clearstatcache();
  foreach ((array)glob($ConvertLoc.'/Logs/*.txt') as $logPath) {
    $sizes[$logPath] = filesize($logPath);
    if (is_array($fromSizes)) foreach (explode("\n", (string)file_get_contents($logPath, FALSE, NULL, isset($fromSizes[$logPath]) ? $fromSizes[$logPath] : 0)) as $line) if (preg_match('/^(WARNING|ERROR)!!! (?:[0-9]+, )?[^,]+, [^,]+, [^,]+, (?:[A-Za-z0-9]+-([0-9]+), )?[^ :]+: (.*)$/', $line, $match) === 1) $gained[] = array((int)$match[2], $match[3]); }
  return is_array($fromSizes) ? $gained : $sizes; }
function toolsRun() { return array_filter(explode("\n", (string)@file_get_contents('/usr/local/bin/.ran'))); }
// Asks for one thing, & gives back what was answered, what the log gained, the tools that were run & what the session gained, which is taken out of it again unless it is to stay.
function askForOne($fields, $files = array(), $itStays = FALSE) {
  global $served, $applicationName, $entryPoint, $tokenOne, $tokenTwo, $SessionFolder, $Before;
  $loggedBefore = logGained();
  $ranBefore = count(toolsRun());
  list ($status, , $answer) = askServed($served, '/HRProprietary/'.$applicationName.'/'.$entryPoint.'?noGui=1', array_merge(array('Token1' => $tokenOne, 'Token2' => $tokenTwo), $fields), $files);
  $result = array('Status' => $status, 'Answer' => trim(str_replace('<!DOCTYPE HTML>', '', $answer)), 'Logged' => logGained($loggedBefore), 'Ran' => array_slice(toolsRun(), $ranBefore), 'Gained' => array());
  if ($SessionFolder !== '' && !$itStays) foreach (array_diff(namesIn($SessionFolder), $Before) as $name) if (is_file($SessionFolder.'/'.$name) && !is_link($SessionFolder.'/'.$name)) {
    $result['Gained'][$name] = (string)file_get_contents($SessionFolder.'/'.$name);
    unlink(mustBeInstallFolder($SessionFolder.'/'.$name)); }
  return $result; }

// Runs a workflow of one step, which converts a file, & gives back its status as a page is told it. It runs in a process of its own, so it is asked for until it has ended, a minute at
// most. What it keeps of itself stays in the session, because it reads it.
function runOneStep($fileName, $extension) {
  global $SessionFolder, $Before;
  $status = array();
  $fields = array_merge(array('workflowDocument' => json_encode(array('Format' => 'HRProprietary Workflow', 'Version' => 1, 'Name' => 'A suite\'s', 'Steps' => array(array('Operation' => 'Convert', 'Options' => array('Extension' => $extension, 'Filename' => 'stepped')))))), selected('workflowFiles', array($fileName)));
  for ($deadline = microtime(TRUE) + 60; in_array(isset($status['State']) ? $status['State'] : 'starting', array('starting', 'running'), TRUE) && microtime(TRUE) < $deadline; usleep(300000)) {
    $answer = askForOne($fields, array(), TRUE)['Answer'];
    $status = (preg_match('/^\{"Workflow".*$/m', $answer, $line) === 1) ? (array)json_decode($line[0], TRUE)['Workflow'] : array('State' => 'refused', 'Answer' => $answer);
    $fields = array('workflowStatus' => '1'); }
  $Before = namesIn($SessionFolder);
  return $status; }

// What puts it right, as whoever reads it is told it: how the container is started, or Bubblewrap. One of the two & never both, & never a setting.
function fixNamed($text) {
  $named = array_keys(array_filter(array('container' => (strpos($text, 'Start the container as README.md says') !== FALSE), 'server' => (strpos($text, 'Install or repair Bubblewrap, as README.md says.') !== FALSE))));
  return (count($named) === 1) ? $named[0] : implode(' & ', $named); }
function offersSetting($text) { return preg_match('/Require ?Sandbox|\bconfig\.php\b|\bto FALSE\b|\bset(ting)?\b.{0,60}\b(FALSE|off)\b/i', $text) === 1; }
// The numbers of the errors that say something was refused for want of a sandbox & how to put it right, & the numbers a page was told, each in order.
function numbersLogged($result, $place) { $numbers = array(); foreach ($result['Logged'] as list ($number, $said)) if ($number > 0 && fixNamed($said) === $place) $numbers[$number] = $number; sort($numbers); return $numbers; }
// A page is told in a notice, which it says in the visitor's language, or, of a file from an address, in the error itself.
function numbersTold($result, $place) {
  if (preg_match('/^ERROR!!! .*?, [A-Za-z0-9]+-([0-9]+), [^ ]+: (.*)$/m', $result['Answer'], $match) === 1 && fixNamed($match[2]) === $place && !offersSetting($match[2])) return array((int)$match[1]);
  if (preg_match('/<hrc2-notice data-kind="(no-sandbox(?:-container)?)" data-file="([0-9, ]+)" data-limit=""><\/hrc2-notice>/', $result['Answer'], $match) !== 1) return array();
  if ($match[1] !== ($place === 'container' ? 'no-sandbox-container' : 'no-sandbox')) return array();
  $numbers = array_map('intval', explode(', ', $match[2]));
  sort($numbers);
  return $numbers; }
function inWords($result) { return substr(implode(' ', $result['Ran']).' | '.implode(' / ', array_map(function ($line) { return $line[0].' '.$line[1]; }, $result['Logged'])).' | '.str_replace("\n", ' / ', $result['Answer']).' | '.implode(' ', array_keys($result['Gained'])), 0, 900); }
// The numbers -v prints beside Sandbox required, & the fix its line of the sandbox names.
function askVersion() {
  global $installed, $entryPoint;
  list ($status, $said) = runHosted($installed, $entryPoint, array('-v'));
  $requiredLine = (preg_match('/^  Sandbox required +(.*)$/m', $said, $match) === 1) ? $match[1] : '';
  $sandboxLine = (preg_match('/^  Sandbox, (?:Docker|Bubblewrap) +(.*)$/m', $said, $match) === 1) ? $match[1] : '';
  $numbers = (preg_match('/with error ((?:[0-9]+, )*[0-9]+)/', $requiredLine, $match) === 1) ? array_map('intval', explode(', ', $match[1])) : array();
  sort($numbers);
  return array($numbers, $sandboxLine, $requiredLine); }


// Part 1. The application is installed & served, & no sandbox can be built.
list ($applicationName, $entryPoint, $hosted) = hostApplication($tree);
giveSettings($hosted.'/Resources/config.php', array('VirusScan' => 'FALSE', 'AllowUserVirusScan' => 'TRUE', 'EnableResourceAwareness' => 'FALSE', 'AllowBootableIsoImage' => 'TRUE', 'AllowUserIdentify' => 'TRUE', 'AllowUnprivilegedNamespaces' => 'FALSE',
  'UserPDFWorkArr' => 'array(\'pdf\', \'png\', \'txt\', \'docx\')', 'AllowUserURLDownload' => 'TRUE', 'PermittedPrivateRanges' => 'array(\'10.1.2.0/24\')'));
if (preg_match('/^\$ConvertLoc = \'(\/DATA\/[A-Za-z0-9]+)\';/m', (string)@file_get_contents($hosted.'/Resources/config.php'), $locationMatch) !== 1) testStop('The configuration names no data location this suite can read.');
$ConvertLoc = mustBeInstallFolder($locationMatch[1]);
$shippedSettings = array();
foreach (array('RequireSandbox', 'RequireSandboxOnDocker') as $settingName) $shippedSettings[$settingName] = (preg_match('/^\$'.$settingName.' = (TRUE|FALSE);/m', (string)file_get_contents($hosted.'/Resources/config.php'), $settingMatch) === 1) ? $settingMatch[1] : 'missing';
$program = standInProgram($VersionIsAsked, $ItsWork);
putStandInsInPlace(strtolower($applicationName), $program);
if (file_put_contents('/usr/local/bin/curl', $program) !== strlen($program) or !chmod('/usr/local/bin/curl', 0755)) testStop('No stand-in could be put in the place of curl.');
$refusal = "#!/bin/sh\nif [ \"\$1\" = --version ]; then echo 'bubblewrap 0.9.0'; exit 0; fi\necho 'bwrap: No permissions to create new namespace, likely because the kernel does not allow non-privileged user namespaces.' >&2\nexit 1\n";
if (file_put_contents('/usr/local/bin/bwrap', $refusal) !== strlen($refusal) or !chmod('/usr/local/bin/bwrap', 0755)) testStop('No stand-in could be put in the place of bwrap.');
if (!touch('/usr/local/bin/.ran') or !chmod('/usr/local/bin/.ran', 0666)) testStop('What the tools write down that they were run in could not be made.');
list ($fixStatus, $fixSaid) = runHosted($hosted, $entryPoint, array('-fp'));
$installed = $ConvertLoc.'/Application';
if (!is_file($installed.'/'.$entryPoint)) testStop('The application could not be installed. '.substr($fixSaid, -1500));
$scanCorePath = $installed.'/Resources/Pipelines/ScanCore/ScanCore/ScanCore.php';
if (is_file($scanCorePath) && file_put_contents(mustBeInstallFolder($scanCorePath), $program) !== strlen($program)) testStop('The stand-in could not be put in ScanCore\'s place.');
list ($tokenOne, $tokenTwo) = issueTokens($tree, readInstallSecret($ConvertLoc.'/Secrets/'.$applicationName.'-secret.php'));
$served = startServing($webAccount);
$Uploads = array_merge(toolUploads(), array('list.m3u8' => "#EXTM3U\n#EXT-X-STREAM-INF:BANDWIDTH=1\nhttps://10.1.2.3/next.m3u8\n"));
$SessionFolder = '';
$Before = array();
foreach ($Uploads as $fileName => $contents) {
  $result = askForOne(array(), array($fileName => $contents), TRUE);
  if ($SessionFolder === '') $SessionFolder = dirname(inFolder($ConvertLoc.'/Sessions', $fileName));
  if (!is_file($SessionFolder.'/'.$fileName)) testStop($fileName.' could not be uploaded. The application answered: '.substr($result['Answer'], 0, 300)); }
$Before = namesIn($SessionFolder);
check('1.1 the application is installed & served, & a session holds '.count($Uploads).' files', count(array_intersect(array_keys($Uploads), $Before)) === count($Uploads), json_encode($Before));
check('1.2 both settings that decide what is refused ship TRUE', $shippedSettings === array('RequireSandbox' => 'TRUE', 'RequireSandboxOnDocker' => 'TRUE'), json_encode($shippedSettings));
$fixLines = implode(' ', preg_grep('/sandbox is still unavailable|^  Sandbox  /i', explode("\n", $fixSaid)));
check('1.3 -fp says no sandbox can be built, & to install or repair Bubblewrap', fixNamed($fixLines) === 'server' && !offersSetting($fixLines), $fixLines);

$Requests = array_merge(toolRequests(), array(
  array('Stream', 'a playlist that names another', conversionOf('list.m3u8', 'mp4', 'Stream'), array('made.mp4' => 'MADE BY ffmpeg')),
  array('the core', 'a file from an address', array('userURLDownload' => 'https://10.1.2.3/far.txt'), array('far.txt' => 'MADE BY curl'))));
$runTools = pipelinesThatRunTools($tree);
check('1.4 every pipeline that runs a tool is asked for something here', array_values(array_diff($runTools, array_column($Requests, 0))) === array() && count($runTools) > 0, 'No request for '.implode(', ', array_diff($runTools, array_column($Requests, 0))));


// Parts 2 & 3. Everything is asked for on a server & in a container, as the release ships & with the setting that decides there turned off.
$refusedWith = $releasedWith = $keptWith = array();
foreach (array(2 => array('server', 'on a server', 'RequireSandbox'), 3 => array('container', 'in a container', 'RequireSandboxOnDocker')) as $part => list ($place, $placeInWords, $settingName)) {
  if ($place === 'container' && !touch('/run/.containerenv')) testStop('/run could not be written, so nothing here can be a container.');
  $numbersSeen = array('shipped' => array(), 'off' => array());
  list ($numbersPrinted, $sandboxLine, $requiredLine) = askVersion();
  check($part.'.1 '.$placeInWords.' -v says the sandbox failed & names the one fix', strpos($sandboxLine, 'FAILED, not functional.') === 0 && fixNamed($sandboxLine) === $place && !offersSetting($sandboxLine), $sandboxLine);
  check($part.'.2 & that everything that runs a tool is refused, with the errors it is refused with', strpos($requiredLine, 'YES') === 0 && $numbersPrinted !== array() && !offersSetting($requiredLine), $requiredLine);
  $reportPrinted = $numbersPrinted;
  foreach ($Requests as $index => list ($pipeline, $label, $fields, $expected)) {
    $number = $part.'.'.($index + 3);
    $result = askForOne($fields);
    $numbers = numbersLogged($result, $place);
    $numbersSeen['shipped'] = array_unique(array_merge($numbersSeen['shipped'], $numbers));
    if ($place === 'server') $refusedWith[$index] = $numbers;
    check($number.' '.$placeInWords.', '.$pipeline.', '.$label.': no tool is run & nothing is made', $result['Ran'] === array() && array_intersect_key($result['Gained'], $expected) === array(), inWords($result));
    check($number.'a & an error with its number says so & names the one fix', $numbers !== array(), inWords($result));
    check($number.'b & the page is told the same, with the same number', numbersTold($result, $place) === $numbers && $numbers !== array(), json_encode($numbers).' '.inWords($result));
    $offered = array_filter(array_merge(array_column($result['Logged'], 1), explode("\n", $result['Answer'])), 'offersSetting');
    check($number.'c & nothing it writes offers a setting', $offered === array(), implode(' | ', $offered)); }
  sort($numbersSeen['shipped']);
  check($part.'.'.(count($Requests) + 3).' the errors -v names are the ones these were refused with, & no other', $numbersSeen['shipped'] === $reportPrinted, 'refused with '.implode(', ', $numbersSeen['shipped']).' & -v names '.implode(', ', $reportPrinted));
  // A page draws a workflow from its status alone, so that says it as well.
  if (strpos((string)file_get_contents($tree.'/'.$entryPoint), '$_POST[\'workflowDocument\']') !== FALSE) {
    $status = runOneStep('sound.wav', 'mp3');
    check($part.'.'.(count($Requests) + 4).' a workflow whose step is refused so has failed, & its status holds the error\'s number & whether this is a container', isset($status['State'], $status['RefusedAs'], $status['InContainer']) && $status['State'] === 'failed' && $status['RefusedAs'] === $refusedWith[0] && $refusedWith[0] !== array()
      && $status['InContainer'] === ($place === 'container'), json_encode($status)); }

  // The setting turned off. What it releases runs unprotected, each run with a warning that says what that costs, & what it does not is refused as before.
  giveSettings($installed.'/Resources/config.php', array($settingName => 'FALSE'));
  foreach ($Requests as $index => list ($pipeline, $label, $fields, $expected)) {
    $number = $part.'.'.($index + 3).'d';
    $result = askForOne($fields);
    $numbers = numbersLogged($result, $place);
    $numbersSeen['off'] = array_unique(array_merge($numbersSeen['off'], $numbers));
    $wasMade = ($numbers === array() && count($result['Ran']) > 0 && array_diff_key($expected, $result['Gained']) === array());
    // What is refused all the same is kept from its user whatever number says so now. Where some of its tools ran & the same error says the others did not, the setting released a part.
    foreach ($refusedWith[$index] as $refusalNumber) {
      if (!$wasMade) $keptWith[$refusalNumber][$pipeline.', '.$label] = TRUE;
      if ($wasMade or ($result['Ran'] !== array() && in_array($refusalNumber, $numbers, TRUE))) $releasedWith[$refusalNumber][$pipeline.', '.$label] = TRUE; }
    $warned = preg_grep('/a setting lets a tool run without one.*everything this application can reach, every user\'s files, its settings & data, & the network\./', array_column($result['Logged'], 1));
    $offered = array_filter(array_merge(array_column($result['Logged'], 1), explode("\n", $result['Answer'])), 'offersSetting');
    check($number.' with that setting off it is '.($wasMade ? 'made without a sandbox, & a warning says what that costs' : 'refused all the same, & told as before'), ($wasMade or ($numbers !== array() && numbersTold($result, $place) === $numbers)) && ($result['Ran'] === array() or ($warned !== array() && fixNamed(implode(' ', $warned)) === $place)) && $offered === array(), inWords($result)); }
  sort($numbersSeen['off']);
  list ($numbersPrinted, , $requiredLine) = askVersion();
  check($part.'.'.(count($Requests) + 5).' with it off -v names what is refused all the same, its errors & what a tool that runs without a sandbox reaches', strpos($requiredLine, 'NO') === 0 && $numbersPrinted === $numbersSeen['off'] && $numbersPrinted !== array() && strpos($requiredLine, 'every user\'s files, its settings & data, & the network') !== FALSE,
    'refused with '.implode(', ', $numbersSeen['off']).' & -v says '.$requiredLine);
  giveSettings($installed.'/Resources/config.php', array($settingName => 'TRUE')); }


// Part 4. An upload that is to be scanned, in the container still. What no scanner answered on is not kept, & the page is told why. An upload is scanned where scans are on & no visitor
// may ask for one.
$Before = namesIn($SessionFolder);
foreach (array('clamav' => 507, 'scancore' => 508) as $scanner => $scanNumber) {
  giveSettings($installed.'/Resources/config.php', array('VirusScan' => 'TRUE', 'AllowUserVirusScan' => 'FALSE', 'DefaultVirusScanner' => '\''.$scanner.'\''));
  $result = askForOne(array(), array('scanned.txt' => 'to be scanned'));
  check('4.'.($scanNumber - 506).' an upload '.$scanner.' was to scan is not kept, & the page is told so & why, with '.$scanNumber, $result['Gained'] === array() && $result['Ran'] === array() && numbersTold($result, 'container') === array($scanNumber) && strpos($result['Answer'], 'data-kind="failed" data-file="scanned.txt"') !== FALSE, inWords($result)); }
giveSettings($installed.'/Resources/config.php', array('RequireSandboxOnDocker' => 'FALSE'));
$result = askForOne(array(), array('scanned.txt' => 'to be scanned'));
check('4.3 with the setting off it is scanned without a sandbox & kept', $result['Gained'] === array('scanned.txt' => 'to be scanned') && $result['Ran'] !== array(), inWords($result));


// Part 5. What the catalogue says of each error, held to what Parts 2 & 3 saw. An entry says whether a setting releases what was refused at all, & what that exposes where one does.
$entries = array();
foreach (preg_split('/^-{40,}$/m', (string)@file_get_contents($tree.'/Documentation/ERROR_DESCRIPTIONS.txt')) as $entry) if (preg_match('/^  ERROR!!! <TIMESTAMP>, <APPLICATION_NAME>-([0-9]+), /m', $entry, $match) === 1) $entries[(int)$match[1]] = preg_replace('/\s+/', ' ', $entry);
$everyNumber = array_unique(array_merge(array(), ...array_values($refusedWith)));
sort($everyNumber);
foreach ($everyNumber as $index => $refusalNumber) {
  $entry = isset($entries[$refusalNumber]) ? $entries[$refusalNumber] : '';
  $isReleased = isset($releasedWith[$refusalNumber]);
  $isKept = isset($keptWith[$refusalNumber]);
  $saysReleased = (strpos($entry, 'A WORKAROUND COMPROMISES THE HOST\'S SECURITY.') !== FALSE && strpos($entry, 'everything the application can reach, every user\'s files, its settings & data, & the network') !== FALSE);
  $saysKept = (strpos($entry, 'NO SETTING RELEASES ') !== FALSE);
  check('5.'.($index + 1).' '.$refusalNumber.' is '.($isKept ? ($isReleased ? 'released by the setting for some & not for others' : 'refused whatever the setting says') : 'released by the setting').', & its entry says so', $entry !== '' && $saysReleased === $isReleased && $saysKept === $isKept,
    'released: '.implode('; ', array_keys($isReleased ? $releasedWith[$refusalNumber] : array())).' | refused all the same: '.implode('; ', array_keys($isKept ? $keptWith[$refusalNumber] : array())).' | '.substr($entry, 0, 300)); }

$raised = stopServing($served);
check('6.1 PHP raised nothing of its own as it answered', $raised === '', $raised);
finish('test_no_sandbox');
?>
