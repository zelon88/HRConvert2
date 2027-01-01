<?php
// HRProprietary Engine, from v5.1.6ur. The suite of the sandbox root builds. Where root builds it, sandboxCommand() binds /proc/sys read
// only over the /proc it makes, & a sandbox any other account builds is built as before.
//
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_sandbox_root-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
// It runs inside contained-install.sh, where a sandbox makes a /proc of its own, which the /proc of contained.sh refuses it. It needs
// bubblewrap & setpriv, & runs as root.
//
// sandboxCommand() is lifted out of the tree's engine.php. What it asks of the host & the configuration is answered by stand-ins, as
// test_limits-cli.php answers it, & bubblewrap is this machine's. The command it returns is run as it was returned, by the account the
// suite says built it, as the Engine runs one in the process that built it, & root's is also run by another account. The tool inside
// is the shell, which opens one kernel setting beneath /proc/sys to read & write it & writes nothing, or reads it. Root may write
// beneath /proc/sys inside contained-install.sh, so where the flag is missing the open is let through. Nothing is ever written, & the
// last check reads the setting again.
//
// It writes only beneath its scratch folder.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
if (getenv('HRP_INSTALL') !== '1') testStop('Run this suite inside contained-install.sh, where a sandbox makes a /proc of its own. Nothing was run.');
$engineFile = $tree.'/Resources/Engine/engine.php';
if (!is_file($engineFile)) testStop($tree.' holds no Resources/Engine/engine.php, so there is no sandboxCommand() to test.');

// Gives the first program of a name found in the folders the Engine looks in, in their order, or nothing.
function firstProgram($programName) {
  foreach (array('/usr/local/bin', '/usr/local/sbin', '/usr/bin', '/usr/sbin', '/bin', '/sbin') as $folder) if (is_file($folder.'/'.$programName) && is_executable($folder.'/'.$programName)) return $folder.'/'.$programName;
  return ''; }
$Bubblewrap = firstProgram('bwrap');
$Setpriv = firstProgram('setpriv');
if ($Bubblewrap === '') testStop('bubblewrap is not installed here, so no sandbox can be built.');
if ($Setpriv === '') testStop('setpriv is not installed here, so no other account can run a sandbox.');
list ($idStatus, $idSaid) = runCommand(array(firstProgram('id'), '-u'));
if ($idStatus !== 0 or trim($idSaid) !== '0') testStop('Run it as root. A sandbox root builds is what it tests.');
// The kernel setting each tool tries. Its value is read now, & again at the end.
$SettingPath = '/proc/sys/kernel/panic';
$settingWas = @file_get_contents($SettingPath);
if (!is_string($settingWas) or $settingWas === '') testStop($SettingPath.' cannot be read here, so there is no kernel setting to try.');

// What the kernel & the Engine would have set before sandboxCommand() ran, as test_limits-cli.php sets it.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$ApacheUser = 'www-data';
$RunningAsRoot = TRUE;
$RunningInContainer = FALSE;
$ThrowSandboxWarning = TRUE;
$TestLog = array();

// Stops the suite where a function it answers for everywhere was reached.
function notHere($functionName) { testStop($functionName.'() was reached, & this suite answers for it everywhere.'); }
function verifySandboxLauncher(...$arguments) { notHere('verifySandboxLauncher'); }
function sandboxIdentityFlags(...$arguments) { notHere('sandboxIdentityFlags'); }
function sandboxProfileAsks(...$arguments) { notHere('sandboxProfileAsks'); }
function sandboxAccountFlags(...$arguments) { notHere('sandboxAccountFlags'); }
function sandboxProfileFlags(...$arguments) { notHere('sandboxProfileFlags'); }
function sandboxScratchFlags(...$arguments) { notHere('sandboxScratchFlags'); }
function sandboxOverlayFlags(...$arguments) { notHere('sandboxOverlayFlags'); }
function sandboxIsRequired(...$arguments) { notHere('sandboxIsRequired'); }
function sandboxRequiredProfiles(...$arguments) { notHere('sandboxRequiredProfiles'); }
function limitCommand(...$arguments) { notHere('limitCommand'); }
function sandboxWasBuilt(...$arguments) { notHere('sandboxWasBuilt'); }

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'sanitizeString', 'sanitize', 'getExtension'), array());
standInFor('rs', array('verifySandboxLauncher', 'sandboxScratchFlags', 'sandboxIdentityFlags', 'sandboxProfileAsks', 'sandboxAccountFlags', 'sandboxProfileFlags', 'sandboxOverlayFlags', 'sandboxIsRequired', 'sandboxRequiredProfiles', 'limitCommand', 'sandboxWasBuilt'));
// What a sandbox's scratch folders may hold is test_folders-cli.php's to ask, from v5.1.7, so its answer here is a stand-in's.
liftFunctionsInto('rs', $engineFile, array('sandboxSealFlags', 'sandboxCommand'), array());
liftSandboxRefusals('', $tree);
// Whether a folder is one a tool may be handed is test_tool_folders-cli.php's to ask, from HRConvert2 v4.5.1, so each may be here.
eval('namespace rs; function handToolFolder($folderPath) { return TRUE; }');
// The launcher is this machine's bubblewrap, a sandbox is required, & the command comes back unlimited, so it is run as it was built.
setHooks(array(
  'verifySandboxLauncher' => function ($arguments, $count) use ($Bubblewrap) { return array('answer', array($Bubblewrap, escapeshellarg($Bubblewrap), FALSE, FALSE, 'size', ' --proc /proc')); },
  'sandboxScratchFlags' => function ($arguments, $count) { return array('answer', array($arguments[0], ' --tmpfs', 0)); },
  'sandboxIdentityFlags' => function ($arguments, $count) { return array('answer', array(FALSE, '')); },
  'sandboxProfileAsks' => function ($arguments, $count) { return array('answer', FALSE); },
  'sandboxAccountFlags' => function ($arguments, $count) { return array('answer', array(1000, '')); },
  'sandboxProfileFlags' => function ($arguments, $count) { return array('answer', ''); },
  'sandboxOverlayFlags' => function ($arguments, $count) { return array('answer', ''); },
  'sandboxIsRequired' => function ($arguments, $count) { return array('answer', TRUE); },
  'sandboxRequiredProfiles' => function ($arguments, $count) { return array('answer', array()); },
  'limitCommand' => function ($arguments, $count) { return array('answer', $arguments[0]); },
  'sandboxWasBuilt' => function ($arguments, $count) { return array('answer', isset($arguments[0]) && $arguments[0] === TRUE); }));

// The folders every sandbox here is handed, which another account can reach, & the file it is handed, which nothing reads.
$SandboxInput = writeScratchFile(makeFolder(scratchPath('sandbox/in'), 0755).'/handed.txt', "ordinary\n", 0644);
$SandboxOutput = makeFolder(scratchPath('sandbox/out'), 0755).'/made.txt';
// Builds a sandbox around one shell command, as built by root or by another account, & gives back whether it may run & its command.
function buildSandbox($shellCommand, $builtByRoot) {
  global $RunningAsRoot, $SandboxInput, $SandboxOutput;
  $RunningAsRoot = $builtByRoot;
  return rs\sandboxCommand('/bin/sh -c '.escapeshellarg($shellCommand), $SandboxInput, $SandboxOutput, FALSE, 'generic'); }
// Runs a sandboxed command as root, or as nobody, & gives back its exit status & everything it printed.
function runSandboxed($sandboxedCommand, $asNobody) {
  global $Setpriv;
  return runCommand($asNobody ? array($Setpriv, '--reuid=65534', '--regid=65534', '--clear-groups', '--', '/bin/sh', '-c', $sandboxedCommand) : array('/bin/sh', '-c', $sandboxedCommand)); }

// The tool opens the setting to read & write it, & writes nothing. It says OPENED only where the open was let through.
$openCommand = 'exec 3<>'.$SettingPath.' && echo OPENED';
$readCommand = 'cat '.$SettingPath;
list ($commandMayRun, $probeCommand) = buildSandbox('true', TRUE);
list ($probeStatus, $probeSaid) = runSandboxed($probeCommand, FALSE);
if ($commandMayRun !== TRUE or $probeStatus !== 0) testStop('A sandbox root builds does not run here, so nothing can be tried in one. bubblewrap said: '.trim($probeSaid));
requireSandboxAs(65534, 65534, 'nobody');


// Part 1. Root builds the sandbox, & runs it.
list ($commandMayRun, $rootOpen) = buildSandbox($openCommand, TRUE);
check('1.1 built by root, the sandbox binds /proc/sys read only straight after --proc /proc, & once', $commandMayRun === TRUE && strpos($rootOpen, ' --proc /proc --ro-bind /proc/sys /proc/sys --dev /dev ') !== FALSE && substr_count($rootOpen, '--ro-bind /proc/sys /proc/sys') === 1, $rootOpen);
list ($runStatus, $runSaid) = runSandboxed($rootOpen, FALSE);
check('1.2 a tool in it is refused a kernel setting it opens to write, Read-only file system', $runStatus !== 0 && strpos($runSaid, 'Read-only file system') !== FALSE && strpos($runSaid, 'OPENED') === FALSE, trim($runSaid));
list ($commandMayRun, $rootRead) = buildSandbox($readCommand, TRUE);
list ($runStatus, $runSaid) = runSandboxed($rootRead, FALSE);
check('1.3 a tool in it still reads the setting, as it reads outside', $commandMayRun === TRUE && $runStatus === 0 && trim($runSaid) === trim($settingWas), trim($runSaid));


// Part 2. Another account builds the sandbox, & runs it, & runs root's.
list ($commandMayRun, $otherOpen) = buildSandbox($openCommand, FALSE);
check('2.1 built by another account, the sandbox is root\'s but for the flag', $commandMayRun === TRUE && strpos($otherOpen, '/proc/sys /proc/sys') === FALSE && $otherOpen === str_replace(' --ro-bind /proc/sys /proc/sys', '', $rootOpen), $otherOpen);
list ($runStatus, $runSaid) = runSandboxed($otherOpen, TRUE);
check('2.2 run by that account, the same open is refused as before, Permission denied', $runStatus !== 0 && strpos($runSaid, 'Permission denied') !== FALSE && strpos($runSaid, 'OPENED') === FALSE, trim($runSaid));
list ($runStatus, $runSaid) = runSandboxed($rootOpen, TRUE);
check('2.3 root\'s sandbox run by that account is built, the flag causing it no error, & the open is refused', $runStatus !== 0 && strpos($runSaid, 'Permission denied') !== FALSE && strpos($runSaid, 'bwrap') === FALSE && strpos($runSaid, 'OPENED') === FALSE, trim($runSaid));
list ($commandMayRun, $otherRead) = buildSandbox($readCommand, FALSE);
list ($runStatus, $runSaid) = runSandboxed($otherRead, TRUE);
check('2.4 a tool in the sandbox that account built reads the setting', $commandMayRun === TRUE && $runStatus === 0 && trim($runSaid) === trim($settingWas), trim($runSaid));


// Part 3. Nothing was written.
check('3.1 the setting is what it was', @file_get_contents($SettingPath) === $settingWas);

finish('test_sandbox_root');
?>
