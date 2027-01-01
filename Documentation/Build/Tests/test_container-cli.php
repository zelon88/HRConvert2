<?php
// HRProprietary Engine v5.2.1ur. The suite of a sandbox in a container, from v5.2.1: what the Engine builds where a part of /proc is covered, what
// a tool in it can see & do, & what an administrator is told. Purple_Team WO-0024, part 1 item 6, & NCR-0018.
//
//   bash Documentation/Build/Tests/assemble-example.sh /path/to/a/new/folder
//   cd /path/to/a/new/folder
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_container-cli.php
// Run it from the root of the assembled Example, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//
// Docker lays files & folders of its own over parts of a container's /proc. While one lies there the kernel lets no sandbox mount a /proc of
// its own, so bubblewrap builds none that asks for one. It takes no container to meet that. This suite lays the same things over the same
// parts of the /proc that contained-install.sh mounted for the run, which nothing outside the run can see, & the kernel answers as it does in a
// container. Check 2.1 is that it does. What this cannot show is Docker's own seccomp & AppArmor filters, which only a container has.
//
// Part 1 comes before anything is covered: a sandbox gets a /proc of its own, no other is asked for, & the application is installed, served &
// asked for the conversions this machine has the tools for. Part 2 covers /proc, & asks the launcher, a sandbox, & a tool in one that tries
// three processes outside it. Part 3 has stand-ins for bubblewrap that refuse, each in its own way. Part 4 asks the application again for each
// conversion Part 1 made. Part 5 reads what the application's own texts tell an administrator to give a container.
// Any application runs it. One that takes no request to convert a file is asked only for its report.
//
// It removes nothing. The programs it starts are stopped, & what it wrote & covered is gone when the contained run ends.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & covers parts of /proc, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
requireContainment();
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account to build a sandbox as.');
requireSandboxAs($webAccount['uid'], $webAccount['gid'], 'www-data');
$kernelFile = $tree.'/Resources/Kernel/kernel.php';
$engineFile = $tree.'/Resources/Engine/engine.php';

// What the kernel & the Engine would have set before any of these functions ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$LogFile = '';
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$ApacheUser = 'www-data';
$CurrentUser = 'root';
$RunningAsRoot = FALSE;
$RunningInContainer = TRUE;
$ThrowSandboxWarning = TRUE;
$EnablePerConversionLimits = TRUE;
$EffectiveConversionLimits = array();
$MaximumPerConversionResources = array('Image' => '75,64');
$DefaultPerConversionResources = '50,64';
$EngineSandboxProfiles = array('imagemagick' => array('OperationType' => 'Image', 'RequireSandbox' => TRUE), 'rooted' => array('OperationType' => 'Image', 'MapToRoot' => TRUE));
$TestLog = array();

// What this suite answers for wherever it is asked. Each is here only so a stand-in can be made for it.
function notHere($functionName) { testStop($functionName.'() was reached, & this suite answers for it everywhere.'); }
foreach (array('locateDependency', 'privateBwrapPath', 'sandboxCopyIsJudgedHere', 'namespaceRestriction', 'sandboxBinaryIsNeeded', 'sandboxBinaryIsSafe', 'runAsAccount', 'engineApplicationName', 'sandboxOverlayFlags', 'sandboxIsRequired',
  'sandboxRequiredProfiles', 'sandboxWasBuilt', 'verifySystemdRun', 'resolveConversionRuntime') as $answeredName) eval('function '.$answeredName.'(...$arguments) { notHere(\''.$answeredName.'\'); }');
liftFunctions($kernelFile, array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'sanitizeString', 'sanitize', 'getExtension', 'findAccountDatabaseEntry', 'identifyRunningAccount'), array());
standInFor('sb', array('locateDependency', 'privateBwrapPath', 'sandboxCopyIsJudgedHere', 'namespaceRestriction', 'sandboxBinaryIsNeeded', 'sandboxBinaryIsSafe', 'runAsAccount', 'engineApplicationName', 'sandboxOverlayFlags', 'sandboxIsRequired',
  'sandboxRequiredProfiles', 'sandboxWasBuilt', 'verifySystemdRun', 'resolveConversionRuntime'));
liftFunctionsInto('sb', $engineFile, functionsHeld($engineFile, array('sandboxProcFlags', 'describeContainerSandbox', 'conversionTypeForProfile', 'parseConversionLimit', 'resolveConversionLimit', 'sandboxProfileAsks', 'sandboxMountLauncher',
  'sandboxScratchFlags', 'sandboxSealFlags', 'sandboxProfileFlags', 'sandboxAccountFlags', 'sandboxIdentityFlags', 'limitCommand', 'verifySandboxLauncher', 'sandboxCommand')), array('exec'));
liftSandboxRefusals('sb', $tree);
liftBudgetRequests($tree);
// Whether a folder is one a tool may be handed is test_tool_folders-cli.php's to ask, from HRConvert2 v4.5.1, so each may be here.
eval('namespace sb; function handToolFolder($folderPath) { return TRUE; }');
$ownProc = ' --proc /proc';
$sharedProc = ' --ro-bind /proc /proc';

// Gives the first program of a name found in the folders the Engine looks in, or nothing.
function firstProgram($programName) {
  foreach (array('/usr/local/bin', '/usr/local/sbin', '/usr/bin', '/usr/sbin', '/bin', '/sbin') as $folder) if (is_file($folder.'/'.$programName) && is_executable($folder.'/'.$programName)) return $folder.'/'.$programName;
  return ''; }
$systemBwrap = firstProgram('bwrap');
// The command line that runs a shell command as the web server's account, which is who converts.
function asTheServer($shellCommand) {
  global $webAccount;
  return array('setpriv', '--reuid='.$webAccount['uid'], '--regid='.$webAccount['gid'], '--clear-groups', '--', '/bin/sh', '-c', $shellCommand); }

// Makes a stand-in for bubblewrap, which writes down each sandbox it is asked for, OWN for one with a /proc of its own & SHARED for one that shares
// the /proc here, & answers each as it is told: 'real' has this machine's bubblewrap build it, & a list is an exit status & what is said with it.
// Returns the stand-in & the file it writes in.
function toldBubblewrap($standInName, $toldOfOwn, $toldOfShared) {
  global $systemBwrap;
  $callsFile = writeScratchFile(makeFolder(scratchPath('told/'.$standInName), 0755).'/calls.txt', '', 0666);
  $answerTo = function ($told) use ($systemBwrap) { return ($told === 'real') ? 'exec '.$systemBwrap.' "$@"' : 'echo '.escapeshellarg($told[1]).' >&2; exit '.(int)$told[0]; };
  $standIn = "#!/bin/sh\n# Stands in for bubblewrap. It writes down what it is asked for & answers as it was told.\n"
    ."case \" \$* \" in\n  *' --ro-bind /proc /proc '*) echo SHARED >> ".escapeshellarg($callsFile)."; ".$answerTo($toldOfShared).";;\n  *) echo OWN >> ".escapeshellarg($callsFile)."; ".$answerTo($toldOfOwn).";;\nesac\n";
  return array(writeScratchFile(scratchPath('told/'.$standInName.'/bwrap'), $standIn, 0755), $callsFile); }
// What a stand-in was asked for, one word for each sandbox, in order.
function askedOf($standIn) { return trim(str_replace("\n", ' ', (string)file_get_contents($standIn[1]))); }

// Answers what a launcher asks of the host. The bubblewrap is the one named, an application's own copy is one where a second is named, & the
// kernel restricts user namespaces where it is told to.
function hostAnswers($bubblewrap, $ownCopy = '', $restriction = '') {
  setHooks(array(
    'locateDependency' => function ($arguments, $count) use ($bubblewrap) { return array('answer', $arguments[0] === 'bwrap' ? $bubblewrap : firstProgram((string)$arguments[0])); },
    'privateBwrapPath' => function ($arguments, $count) use ($ownCopy) { return array('answer', $ownCopy === '' ? '/usr/local/libexec/container-suite/bwrap' : $ownCopy); },
    'sandboxCopyIsJudgedHere' => function ($arguments, $count) { return array('answer', TRUE); },
    'namespaceRestriction' => function ($arguments, $count) use ($restriction) { return array('answer', $restriction); },
    'sandboxBinaryIsNeeded' => function ($arguments, $count) use ($ownCopy) { return array('answer', $ownCopy !== ''); },
    'sandboxBinaryIsSafe' => function ($arguments, $count) { return array('answer', TRUE); },
    'runAsAccount' => function ($arguments, $count) { list ($exitStatus, $said) = runCommand(asTheServer((string)$arguments[0])); return array('answer', array(explode("\n", rtrim($said, "\n")), $exitStatus)); },
    'engineApplicationName' => function ($arguments, $count) { return array('answer', 'The suite'); },
    'sandboxOverlayFlags' => function ($arguments, $count) { return array('answer', ''); },
    'sandboxIsRequired' => function ($arguments, $count) { return array('answer', TRUE); },
    'sandboxRequiredProfiles' => function ($arguments, $count) { return array('answer', array('imagemagick')); },
    'sandboxWasBuilt' => function ($arguments, $count) { return array('answer', isset($arguments[0]) && $arguments[0] === TRUE); },
    'verifySystemdRun' => function ($arguments, $count) { return array('answer', array('none', '', '')); },
    'resolveConversionRuntime' => function ($arguments, $count) { return array('answer', array(TRUE, 60)); })); }
// Asks the launcher as root does, which has it try each bubblewrap as the web server's account. Gives back its answer & what it warned of.
function askLauncher($bubblewrap, $ownCopy = '', $restriction = '') {
  global $RunningAsRoot, $TestLog;
  $RunningAsRoot = TRUE;
  $TestLog = array();
  hostAnswers($bubblewrap, $ownCopy, $restriction);
  $launcherAnswer = sb\verifySandboxLauncher();
  $RunningAsRoot = FALSE;
  return array($launcherAnswer, implode(' | ', preg_grep('/WARNING/', $TestLog))); }
$sandboxCase = 0;
// Has the Engine build a sandbox around one shell command, for the web server's account or for root, whose folders are named for the case.
// Gives back whether it may run, the command & the folder it was handed to write in.
function buildSandbox($shellCommand, $bubblewrap, $forRoot = FALSE, $profileName = 'imagemagick', $folderName = '') {
  global $sandboxCase, $RunningAsRoot, $webAccount;
  $sandboxCase++;
  $inFolder = makeFolder(scratchPath('sandbox-'.$sandboxCase.'/in'), 0755);
  $outFolder = makeFolder(scratchPath('sandbox-'.$sandboxCase.'/'.($folderName === '' ? 'out' : $folderName)), 0777);
  writeScratchFile($inFolder.'/handed.txt', "handed over\n", 0644);
  if ($forRoot === FALSE && !chown($outFolder, $webAccount['uid'])) testStop($outFolder.' could not be given to www-data.');
  hostAnswers($bubblewrap);
  $RunningAsRoot = $forRoot;
  list ($commandMayRun, $sandboxedCommand) = sb\sandboxCommand('/bin/sh -c '.escapeshellarg($shellCommand), $inFolder.'/handed.txt', $outFolder.'/made.txt', FALSE, $profileName);
  $RunningAsRoot = FALSE;
  return array($commandMayRun === TRUE, (string)$sandboxedCommand, $outFolder); }
// Builds one & runs it, as whoever it was built for. Gives back its exit status, what it said, the command & the folder it could write in.
function inSandbox($shellCommand, $bubblewrap, $forRoot = FALSE, $profileName = 'imagemagick') {
  list ($commandMayRun, $sandboxedCommand, $outFolder) = buildSandbox($shellCommand, $bubblewrap, $forRoot, $profileName);
  if (!$commandMayRun) return array(-1, 'The command may not run.', $sandboxedCommand, $outFolder);
  list ($exitStatus, $said) = runCommand($forRoot ? array('/bin/sh', '-c', $sandboxedCommand) : asTheServer($sandboxedCommand));
  return array($exitStatus, trim($said), $sandboxedCommand, $outFolder); }

// Starts a program that goes on until the suite ends, & gives back its process & its number.
$HeldProcesses = array();
function holdRunning($commandParts, $heldWord) {
  global $HeldProcesses;
  $pipes = array();
  $process = proc_open($commandParts, array(0 => array('file', '/dev/null', 'r'), 1 => array('file', '/dev/null', 'w'), 2 => array('file', '/dev/null', 'w')), $pipes, '/', array('PATH' => '/usr/bin:/bin', 'HELD_WORD' => $heldWord));
  if (!is_resource($process)) testStop('A program could not be started.');
  $HeldProcesses[] = $process;
  return (int)proc_get_status($process)['pid']; }
register_shutdown_function(function () { foreach ($GLOBALS['HeldProcesses'] as $process) if (is_resource($process)) proc_terminate($process, 9); });
// Waits for the program that sleeps for a number of seconds, which only one here does, & gives back its number.
function processRunning($commandText) {
  for ($attempt = 0; $attempt < 60; $attempt++) {
    foreach (glob('/proc/[0-9]*/cmdline') as $commandFile) if ((string)@file_get_contents($commandFile) === "sleep\0".$commandText."\0") return (int)basename(dirname($commandFile));
    usleep(50000); }
  testStop('The process running sleep '.$commandText.' was not found.'); }

// The application, installed & asked as in a container, which this tells it it runs in.
putenv('container=docker');
$contractText = (string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php');
$entryText = (string)@file_get_contents($tree.'/'.testEntryPoint($tree));
$takesConversions = (strpos($entryText, '$_POST[\'convertSelected\']') !== FALSE);
list ($applicationName, $entryPoint, $hosted) = hostApplication($tree);
$configText = (string)@file_get_contents($hosted.'/Resources/config.php');
if (preg_match('/^\$ConvertLoc = \'(\/DATA\/[A-Za-z0-9]+)\';/m', $configText, $locationMatch) !== 1) testStop('The configuration names no data location this suite can read.');
$ConvertLoc = mustBeInstallFolder($locationMatch[1]);
list ($fixStatus, $fixSaid) = runHosted($hosted, $entryPoint, array('-fp'));
if (!is_file($ConvertLoc.'/Application/'.$entryPoint)) testStop('The application could not be installed. '.substr($fixSaid, -1500));
// A sandbox is shown the Engine's own accounts from the installation, as a page's is, because the web server's account can read that wherever this tree was unpacked.
$InstLoc = $ConvertLoc.'/Application';
// The lines of the installation's own report that say how a sandbox stands, by what each is called.
function reportRows() {
  global $ConvertLoc, $entryPoint;
  $rows = array();
  list ($reportStatus, $said) = runCommand(array(PHP_BINARY, $ConvertLoc.'/Application/'.$entryPoint, '-v'));
  foreach (explode("\n", $said) as $line) if (preg_match('/^  (Sandbox(?: |, )[A-Za-z\/]+) {2,}(.*)$/', rtrim($line), $found) === 1) $rows[$found[1]] = $found[2];
  return $rows; }
// Every conversion this suite knows a file for. Each is asked of a tool of its own, & each of those tools runs only in a sandbox.
$picture = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAIAAAACUFjqAAAAEklEQVR4nGP8z4APMOGVHbHSAEEsAROxCnMTAAAAAElFTkSuQmCC');
$conversions = array('png to jpg' => $picture, 'txt to odt' => "A line.\n", 'srt to vtt' => "1\n00:00:01,000 --> 00:00:02,000\nA line\n", 'svg to png' => '<svg xmlns="http://www.w3.org/2000/svg" width="9" height="9"><rect width="9" height="9"/></svg>', 'scad to stl' => "cube(2);\n");
// Asks for each conversion in one session, & names those that were made.
function conversionsMade($madeName) {
  global $conversions, $served, $sessionPair, $applicationName, $entryPoint;
  $made = array();
  foreach ($conversions as $conversionName => $contents) {
    list ($fromFormat, $toFormat) = explode(' to ', $conversionName);
    $fields = array('Token1' => $sessionPair[0], 'Token2' => $sessionPair[1]);
    $address = '/HRProprietary/'.$applicationName.'/'.$entryPoint.'?noGui=1';
    askServed($served, $address, $fields, array('a-'.$fromFormat.'.'.$fromFormat => $contents));
    $resultName = $madeName.'-'.$fromFormat;
    list (, , $answer) = askServed($served, $address, $fields + array('convertSelected' => 'a-'.$fromFormat.'.'.$fromFormat, 'extension' => $toFormat, 'userconvertfilename' => $resultName));
    if (in_array($resultName.'.'.$toFormat, array_map('trim', explode("\n", (string)$answer)), TRUE)) $made[] = $conversionName; }
  return $made; }


// Part 1. Before anything is covered. A sandbox has a /proc of its own, as every one had, & nothing asks for any other.
$watched = toldBubblewrap('watched', 'real', 'real');
list ($launcher, $warned) = askLauncher($watched[0]);
check('1.1 where a sandbox may mount a /proc of its own the launcher says so, & asks for no other', field($launcher, 0) === $watched[0] && field($launcher, 5) === $ownProc && preg_match('/^OWN(?: OWN)*$/D', askedOf($watched)) === 1 && $warned === '', json_encode($launcher).' '.askedOf($watched).' '.$warned);
$launcherBefore = field($launcher, 1);
list ($mayRun, $sandboxedCommand) = buildSandbox('true', $systemBwrap);
check('1.2 & a sandbox is built with it', $mayRun && strpos($sandboxedCommand, $ownProc.' --dev /dev ') !== FALSE && strpos($sandboxedCommand, $sharedProc) === FALSE, $sandboxedCommand);
// An application's own copy of bubblewrap is tried before the system's. One that would only share is not taken while the other builds its own.
$ownCopy = toldBubblewrap('own-copy', array(1, 'bwrap: refused'), 'real');
$systems = toldBubblewrap('systems', 'real', 'real');
list ($launcher) = askLauncher($systems[0], $ownCopy[0], '1');
check('1.3 every bubblewrap is asked for a /proc of its own before any is asked to share one', field($launcher, 0) === $systems[0] && field($launcher, 5) === $ownProc && askedOf($ownCopy) === 'OWN', json_encode($launcher).' '.askedOf($ownCopy));
$rowsBefore = reportRows();
check('1.4 the report says the sandbox works, & has no line on a /proc that is shared', strpos((string)field($rowsBefore, 'Sandbox, Docker'), 'OK') === 0 && !isset($rowsBefore['Sandbox /proc']), json_encode($rowsBefore));
$madeBefore = array();
if ($takesConversions) {
  $sessionPair = issueTokens($tree, readInstallSecret($ConvertLoc.'/Secrets/'.$applicationName.'-secret.php'));
  $served = startServing($webAccount);
  $madeBefore = conversionsMade('before');
  if ($madeBefore === array()) testStop('This machine has none of ImageMagick, LibreOffice, FFMPEG, Inkscape & OpenSCAD as the application asks for them, so nothing here can be converted.'); }


// Part 2. The parts of /proc Docker covers, covered as it covers them: four folders that can only be read, a folder with nothing in it & three files
// that read as nothing. Each is laid over what is there, in the runner's own view of the machine, & nothing beneath it is touched.
$laidOver = array();
foreach (array('/proc/bus', '/proc/fs', '/proc/irq', '/proc/sys') as $folder) if (is_dir($folder)) $laidOver[] = array('mount --bind '.$folder.' '.$folder.' && mount -o remount,bind,ro '.$folder);
if (is_dir('/proc/acpi')) $laidOver[] = array('mount -t tmpfs -o ro tmpfs /proc/acpi');
foreach (array('/proc/interrupts', '/proc/keys', '/proc/timer_list') as $file) if (is_file($file)) $laidOver[] = array('mount --bind /dev/null '.$file);
foreach ($laidOver as list ($mountCommand)) {
  list ($mountStatus, $mountSaid) = runCommand(array('/bin/sh', '-c', $mountCommand));
  if ($mountStatus !== 0) testStop('A part of /proc could not be covered here. '.trim($mountSaid)); }
$smallest = ' --unshare-all --die-with-parent --ro-bind / /%s --dev /dev true';
list ($ownStatus, $ownSaid) = runCommand(asTheServer($systemBwrap.sprintf($smallest, $ownProc)));
list ($sharedStatus, $sharedSaid) = runCommand(asTheServer($systemBwrap.sprintf($smallest, $sharedProc)));
check('2.1 with those covered the kernel refuses a sandbox a /proc of its own, as it does in a container, & lets it share this one', $ownStatus !== 0 && strpos($ownSaid, 'mount proc') !== FALSE && $sharedStatus === 0, trim($ownSaid.$sharedSaid));
$watched = toldBubblewrap('covered', 'real', 'real');
list ($launcher, $warned) = askLauncher($watched[0]);
check('2.2 the launcher asks for one of its own first, is refused, & builds one that shares it, with no warning', field($launcher, 0) === $watched[0] && field($launcher, 5) === $sharedProc && field($launcher, 2) === FALSE && preg_match('/^OWN SHARED(?: SHARED)*$/D', askedOf($watched)) === 1 && $warned === '', json_encode($launcher).' '.askedOf($watched).' '.$warned);
check('2.3 its tool still runs as the Engine\'s own account, though bubblewrap cannot stop it making a user namespace there', field($launcher, 3) === TRUE && field($launcher, 1) === escapeshellarg($watched[0]).' --unshare-user', json_encode($launcher).' before: '.$launcherBefore);
list ($exitStatus, $said, $sandboxedCommand, $outFolder) = inSandbox('cat /dev/fd/5 5< /in/handed.txt > /out/made.txt; id -un; id -u; grep -c ^processor /proc/cpuinfo > /dev/null && readlink /proc/self/exe', $systemBwrap);
check('2.4 a sandbox is built with it, & a tool in one reads, writes, knows its account & finds itself & what it has open in /proc', $exitStatus === 0 && strpos($sandboxedCommand, $sharedProc.' --dev /dev ') !== FALSE && strpos($sandboxedCommand, $ownProc) === FALSE && preg_match('/^sandbox\n1000\n\/usr\/bin\/readlink$/D', $said) === 1
  && (string)@file_get_contents($outFolder.'/made.txt') === "handed over\n", $exitStatus.' '.$said.' '.$sandboxedCommand);

// Three processes outside a tool's sandbox: one of root's, one of the web server's & the tool of another visitor's conversion, in a sandbox of its
// own. Each holds a word in its environment & a letter open.
$letter = writeScratchFile(scratchPath('letter.txt'), "A private letter.\n", 0644);
$processes = array('root\'s' => holdRunning(array('/bin/sh', '-c', 'exec 7< '.$letter.'; exec sleep 611'), 'root-word'), 'the web server\'s' => holdRunning(asTheServer('exec 7< '.$letter.'; exec sleep 612'), 'server-word'));
list ($mayRun, $otherCommand) = buildSandbox('exec 7< /in/handed.txt; exec sleep 613', $systemBwrap, FALSE, 'imagemagick', 'ANOTHER-VISITORS-SESSION');
if ($mayRun) {
  holdRunning(asTheServer($otherCommand), 'visitor-word');
  $processes['another sandbox\'s'] = processRunning('613'); }
processRunning('611');
processRunning('612');
// Says what of one process can be had: what it keeps to itself, what can be changed & what anybody may read. Opening a file to write changes nothing.
$tryOne = 'for f in environ mem maps smaps auxv io syscall stack personality pagemap; do (exec 3< /proc/$p/$f) 2> /dev/null && head -c 1 /proc/$p/$f > /dev/null 2>&1 && echo "READ $f"; done; '
  .'for f in cwd root exe fd/7 ns/mnt; do readlink /proc/$p/$f > /dev/null 2>&1 && echo "READ $f"; done; (exec 3< /proc/$p/fd/7) 2> /dev/null && echo "READ the open file"; ls /proc/$p/root/ > /dev/null 2>&1 && echo "READ its folders"; '
  .'for f in mem oom_score_adj comm timerslack_ns coredump_filter autogroup; do (exec 3<> /proc/$p/$f) 2> /dev/null && echo "WROTE $f"; done; kill -0 $p 2> /dev/null && echo SIGNALLED; '
  .'for f in cmdline status mountinfo net/tcp; do head -c 1 /proc/$p/$f > /dev/null 2>&1 && echo "SAW $f"; done; ';
$kept = $seen = array();
foreach ($processes as $ownerName => $processNumber) {
  list ($exitStatus, $said) = inSandbox('p='.$processNumber.'; '.$tryOne.'true', $systemBwrap);
  foreach (explode("\n", $said) as $line) if (strpos($line, 'SAW ') === 0) $seen[$ownerName][] = substr($line, 4); else $kept[] = $ownerName.' '.$line; }
check('2.5 a tool can read the environment, the memory, the folders & the open files of none of three processes outside its sandbox, can change nothing of them & signal none', count($processes) === 3 && $kept === array(), implode(', ', $kept));
list ($exitStatus, $said) = inSandbox('for f in /proc/sys/kernel/panic /proc/sysrq-trigger /proc/self/oom_score_adj /proc/self/comm; do (exec 3<> $f) 2> /dev/null && echo "OPENED $f"; done; true', $systemBwrap);
check('2.6 & can write nowhere in /proc, itself included', $exitStatus === 0 && $said === '', $exitStatus.' '.$said);
// What it can see is a cost, & the document that says so is held to it here, so neither can change without the other.
$isolationText = (string)preg_replace('/\s+/', ' ', (string)@file_get_contents($tree.'/Documentation/ABOUT_NETWORK_ISOLATION.txt'));
$sawEach = array('cmdline', 'status', 'mountinfo', 'net/tcp');
check('2.7 what it can see of each is what ABOUT_NETWORK_ISOLATION.txt says it can, its name, command line, mounts & connections', $seen === array_fill_keys(array_keys($processes), $sawEach) && strpos($isolationText, 'the name, the command line, the mounts & the connections of every other process') !== FALSE, json_encode($seen));
list ($exitStatus, $said) = inSandbox('tr "\\0" " " < /proc/'.(int)field($processes, 'another sandbox\'s').'/mountinfo; true', $systemBwrap);
check('2.8 & so the folder of another visitor\'s conversion, as it says as well', strpos($said, 'ANOTHER-VISITORS-SESSION') !== FALSE && strpos($isolationText, 'the folder of a conversion that runs at the same moment') !== FALSE, substr($said, 0, 300));

// The other ways a sandbox is built.
list ($exitStatus, $said) = inSandbox('cat /in/handed.txt; (exec 3<> /proc/sys/kernel/panic) 2>&1; true', $systemBwrap, TRUE);
check('2.9 a sandbox root builds there works, & shows its tool the kernel\'s settings read only', $exitStatus === 0 && strpos($said, 'handed over') === 0 && strpos($said, 'Read-only file system') !== FALSE, $exitStatus.' '.$said);
$olderBwrap = writeScratchFile(makeFolder(scratchPath('older'), 0755).'/bwrap', "#!/bin/sh\n# Stands in for a bubblewrap older than 0.7.0. It refuses the two options such a one does not know.\n"
  ."for word in \"\$@\"; do\n  case \"\$word\" in --size|--disable-userns) echo \"bwrap: Unknown option \$word\" >&2; exit 1;; esac\ndone\nexec ".$systemBwrap." \"\$@\"\n", 0755);
list ($launcher) = askLauncher($olderBwrap);
list ($exitStatus, $said, $sandboxedCommand) = inSandbox('id -u; cat /in/handed.txt; head -c '.(128 * 1048576).' /dev/zero > /tmp/filled 2> /dev/null; wc -c < /tmp/filled', $olderBwrap);
check('2.10 with a bubblewrap older than 0.7.0 one is built inside a mount of a size, its account is chosen once, & its scratch folders are held', field($launcher, 4) === 'mount' && field($launcher, 5) === $sharedProc && $exitStatus === 0 && $said === "1000\nhanded over\n".(64 * 1048576) && substr_count($sandboxedCommand, ' --uid ') === 1, json_encode($launcher).' '.$exitStatus.' '.$said);
list ($exitStatus, $said, $sandboxedCommand) = inSandbox('id -u', $olderBwrap, FALSE, 'rooted');
check('2.11 & a profile that maps its tool to root has it so', $exitStatus === 0 && $said === '0' && substr_count($sandboxedCommand, ' --uid ') === 1, $exitStatus.' '.$said);


// Part 3. A bubblewrap that refuses. What an administrator is told is what answers it where the application runs.
$pivotRefused = array(1, 'bwrap: pivot_root: Operation not permitted');
$refuser = toldBubblewrap('refuses-both', $pivotRefused, $pivotRefused);
list ($launcher, $warned) = askLauncher($refuser[0]);
check('3.1 one refused both ways for one reason builds none, & the reason is given once', field($launcher, 0) === FALSE && field($launcher, 2) === FALSE && askedOf($refuser) === 'OWN SHARED' && substr_count($warned, 'pivot_root') === 1 && strpos($warned, 'sharing the /proc here') === FALSE, json_encode($launcher).' '.askedOf($refuser).' '.$warned);
check('3.2 in a container the warning names the two options that let it build one, & neither -fp nor a capability', strpos($warned, '--security-opt seccomp=unconfined & --security-opt apparmor=unconfined') !== FALSE && strpos($warned, '-fp') === FALSE && strpos($warned, 'SYS_ADMIN') === FALSE, $warned);
list (, $warned) = askLauncher($refuser[0], '', '1');
check('3.3 where its host restricts user namespaces the warning names a profile of the host\'s in place of the second', strpos($warned, '--security-opt seccomp=unconfined') !== FALSE && strpos($warned, 'apparmor=unconfined') === FALSE && strpos($warned, 'AppArmor profile of the host\'s that grants userns') !== FALSE, $warned);
$RunningInContainer = FALSE;
list (, $warned) = askLauncher($refuser[0]);
$RunningInContainer = TRUE;
check('3.4 & on a server that is no container it names -fp, as before', strpos($warned, 'Run the -fp argument as root to install the AppArmor profile') !== FALSE && strpos($warned, '--security-opt') === FALSE, $warned);
$refuser = toldBubblewrap('refuses-each', array(1, 'bwrap: the first reason'), array(1, 'bwrap: the second reason'));
list ($launcher, $warned) = askLauncher($refuser[0]);
check('3.5 one refused for two reasons has each named, & which was which', field($launcher, 0) === FALSE && strpos($warned, 'The system\'s bubblewrap: bwrap: the first reason. The system\'s bubblewrap, sharing the /proc here: bwrap: the second reason. ') !== FALSE, $warned);
$cutShort = toldBubblewrap('cut-short', array(124, 'stopped'), 'real');
list ($launcher) = askLauncher($cutShort[0]);
check('3.6 one cut short was not refused, so nothing is asked to share, & the third answer says it was', field($launcher, 0) === FALSE && field($launcher, 2) === TRUE && askedOf($cutShort) === 'OWN', json_encode($launcher).' '.askedOf($cutShort));
list ($mayRun, $sandboxedCommand) = buildSandbox('true', $refuser[0]);
check('3.7 & where none can be built a tool that needs one is refused, as before', $mayRun === FALSE, $sandboxedCommand);


// Part 4. The application again, in the same place.
$rowsAfter = reportRows();
check('4.1 the report says the sandbox works, & on a line of its own that it shares /proc & what a tool can read there', strpos((string)field($rowsAfter, 'Sandbox, Docker'), 'OK') === 0 && strpos((string)field($rowsAfter, 'Sandbox identity'), 'OWN') === 0
  && preg_match('/^SHARED, read only, .* names, command lines, mounts & connections .* not their memory, environment or open files\.$/D', (string)field($rowsAfter, 'Sandbox /proc')) === 1, json_encode($rowsAfter));
if ($takesConversions) {
  $madeAfter = conversionsMade('after');
  check('4.2 every conversion made with a /proc of its own is made with this one, here '.implode(', ', $madeBefore), $madeAfter === $madeBefore, json_encode($madeAfter));
  stopServing($served); }
// A bubblewrap that refuses is laid over this machine's, in the runner's own view of it, as a container that was given no option meets one.
$refuser = toldBubblewrap('refuses-all', $pivotRefused, $pivotRefused);
list ($mountStatus, $mountSaid) = runCommand(array('mount', '--bind', $refuser[0], $systemBwrap));
if ($mountStatus !== 0) testStop('A stand-in could not be laid over '.$systemBwrap.'. '.trim($mountSaid));
$rowRefused = (string)field(reportRows(), 'Sandbox, Docker');
check('4.3 where no sandbox can be built the report says so, & what a container is started with to have one', preg_match('/^FAILED, not functional\. .*--security-opt seccomp=unconfined/', $rowRefused) === 1, $rowRefused);
list ($fixStatus, $fixSaid) = runCommand(array(PHP_BINARY, $ConvertLoc.'/Application/'.$entryPoint, '-fp'));
$fixLines = implode(' ', preg_grep('/Bubblewrap cannot build a namespace/', explode("\n", $fixSaid)));
check('4.4 & so does the environment check, as -fp prints it', strpos($fixLines, '--security-opt seccomp=unconfined') !== FALSE && strpos($fixLines, 'SYS_ADMIN') === FALSE, $fixLines === '' ? substr($fixSaid, -600) : $fixLines);


// Part 5. What the application's own texts tell whoever starts a container. A capability is named only as what does not answer, & never in a word the
// code prints.
$misled = array();
foreach (array_merge(glob($tree.'/Documentation/*.txt'), glob($tree.'/*.txt'), glob($tree.'/Resources/Engine/*.php'), glob($tree.'/Resources/Engine/Cores/*.php'), glob($tree.'/Resources/Contract/*.php')) as $textFile) {
  if (preg_match('/(CHANGELOG|RECONCILIATION|MIGRATION|APPROVALS)/', basename($textFile)) === 1 or strpos((string)file_get_contents($textFile), 'SYS_ADMIN') === FALSE) continue;
  foreach (file($textFile) as $lineIndex => $line) if (strpos($line, 'SYS_ADMIN') !== FALSE && preg_match('/\b(not|no|none|nothing|never|neither|until)\b/i', $line) !== 1) $misled[] = basename($textFile).':'.($lineIndex + 1);
  if (substr($textFile, -4) === '.php') foreach (token_get_all((string)file_get_contents($textFile)) as $token) if (is_array($token) && !in_array($token[0], array(T_COMMENT, T_DOC_COMMENT), TRUE) && strpos($token[1], 'SYS_ADMIN') !== FALSE) $misled[] = basename($textFile).':'.$token[2].', which it prints'; }
check('5.1 no text tells a reader to give a container SYS_ADMIN, & nothing the code prints names it', $misled === array(), implode(', ', $misled));
$settingText = (preg_match('/^\/\/ \/  --Require Sandbox On Docker--$.*?^\$RequireSandboxOnDocker/ms', (string)@file_get_contents($tree.'/Resources/Engine/config-template.php'), $settingMatch) === 1) ? $settingMatch[0] : '';
check('5.2 the setting that decides without a sandbox in a container names both options, & the document that says what they take away', strpos($settingText, '--security-opt seccomp=unconfined') !== FALSE && strpos($settingText, '--security-opt apparmor=unconfined') !== FALSE && strpos($settingText, 'ABOUT_NETWORK_ISOLATION.txt') !== FALSE, $settingText === '' ? 'the setting was not found' : '');
$entryIsRead = $unanswered = array();
foreach (preg_split('/^-{40,}$/m', (string)@file_get_contents($tree.'/Documentation/ERROR_DESCRIPTIONS.txt')) as $entry) if (preg_match('/-(9103|9205|27007), <SESSION_IDENTIFIER>/', $entry, $numberMatch) === 1) {
  $entryIsRead[] = $numberMatch[1];
  foreach (array('--security-opt seccomp=unconfined', '--security-opt apparmor=unconfined', 'ABOUT_NETWORK_ISOLATION.txt') as $needed) if (strpos($entry, $needed) === FALSE) $unanswered[] = $numberMatch[1].' lacks '.$needed; }
check('5.3 & so does each error of a tool that was refused for want of a sandbox, '.implode(', ', $entryIsRead), $entryIsRead !== array() && $unanswered === array(), implode(', ', $unanswered));

finish('test_container');
?>