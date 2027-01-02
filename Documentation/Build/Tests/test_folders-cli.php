<?php
// HRProprietary Engine v5.1.7ur. The suite of the folders a request is served from & works in, of what a sandbox's scratch folders may
// hold, & of where the Engine keeps what it knows about a workflow.
//
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_folders-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
// It runs inside contained-install.sh, where a sandbox makes a /proc of its own, which the /proc of contained.sh refuses it. It needs
// bubblewrap, unshare, mount & setsid, & runs as root.
//
// Part 1 has the tree's own verifyApacheConfiguration() write the rules it gives a web server, which a stand-in keeps instead of
// writing. Where Apache is installed as Debian & Ubuntu install it, an Apache of this suite's own is started with them on the loopback
// address, which reaches nothing outside the run, & is asked for a file, for links & for what is beneath one. Where it is not, the
// rules are only read, & the suite says so & makes fewer checks.
// Part 2 has establishEngineSession() name the folders of a session & verifyRequiredDirs() make them, with a link where one belongs.
// Part 3 has countSessionURLDownloads() read & write its tally, with a link in its place.
// Part 4 has verifySandboxLauncher() say how this machine holds a sandbox's scratch folders, & runs a tool in the sandbox
// sandboxCommand() builds, limited by limitCommand() as it is where no resource scope can be made. The tool is the shell, which writes
// more than its conversion is allowed. A bubblewrap too old to give a folder a size is this machine's own, through a script that
// refuses what such a one refuses.
// Part 5 has the Workflow Core claim a session, write what it keeps about a workflow & let go of it, with a link in the way & with files of
// the same names in the session's own folder, & has cleanDataLocation() sweep sessions of every age with that folder beside them.
//
// It removes nothing but what the Engine itself removes, beneath its scratch folders. Every file it writes is there too.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
if (getenv('HRP_INSTALL') !== '1') testStop('Run this suite inside contained-install.sh, where a sandbox makes a /proc of its own. Nothing was run.');
$kernelFile = $tree.'/Resources/Kernel/kernel.php';
$engineFile = $tree.'/Resources/Engine/engine.php';
$setupFile = $tree.'/Resources/Engine/Cores/setupCore.php';
$environmentFile = $tree.'/Resources/Engine/Cores/environmentCore.php';
$workflowFile = $tree.'/Resources/Engine/Cores/workflowCore.php';

// Gives the first program of a name found in the folders the Engine looks in, in their order, or nothing.
function firstProgram($programName) {
  foreach (array('/usr/local/bin', '/usr/local/sbin', '/usr/bin', '/usr/sbin', '/bin', '/sbin') as $folder) if (is_file($folder.'/'.$programName) && is_executable($folder.'/'.$programName)) return $folder.'/'.$programName;
  return ''; }
foreach (array('bwrap', 'unshare', 'mount', 'setsid', 'id') as $programName) if (firstProgram($programName) === '') testStop($programName.' is not installed here, & this suite needs it.');
list ($idStatus, $idSaid) = runCommand(array(firstProgram('id'), '-u'));
if ($idStatus !== 0 or trim($idSaid) !== '0') testStop('Run it as root. What it asks of a sandbox & a web server is root\'s to set up.');

// What the kernel & the Engine would have set before any function here ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
$Lolol = PHP_EOL.PHP_EOL;
$PermissionLevels = 0755;
$ApacheUser = 'www-data';
$CurrentUser = 'root';
$RunningAsRoot = TRUE;
$RunningFromCLI = TRUE;
$RunningInContainer = FALSE;
$ThrowSandboxWarning = TRUE;
$TestLog = array();

// What this suite answers for wherever it is asked. Each is here only so a stand-in can be made for it, & stops the suite where it
// is reached, because nothing here may ask the host what the real one would.
function notHere($functionName) { testStop($functionName.'() was reached, & this suite answers for it everywhere.'); }
foreach (array('engineApplicationSlug', 'engineApplicationName', 'engineApplicationEntryPoint', 'enginePolicyMarker', 'applicationSetting', 'servedLocations', 'servedLocationNames', 'apacheDataLocationRules', 'uploadCeilingMegabytes',
  'verifyApacheModule', 'locateDependency', 'apacheIsRunning', 'removeFileWithoutFollowing', 'verifyEncryption', 'requestConvertLoc', 'engineSessionFolder', 'writeProtectionPage', 'cleanFiles', 'privateBwrapPath', 'sandboxCopyIsJudgedHere',
  'namespaceRestriction', 'sandboxBinaryIsNeeded', 'sandboxBinaryIsSafe', 'runAsAccount', 'sandboxIdentityFlags', 'sandboxAccountFlags', 'sandboxOverlayFlags', 'sandboxIsRequired', 'sandboxRequiredProfiles', 'sandboxWasBuilt', 'verifySystemdRun',
  'resolveConversionRuntime') as $answeredName) eval('function '.$answeredName.'(...$arguments) { notHere(\''.$answeredName.'\'); }');

// Whether a line holding the text was logged since the log was last emptied, & how many were.
function logCount($expectedText) {
  $found = 0;
  foreach ((array)$GLOBALS['TestLog'] as $line) if (strpos((string)$line, $expectedText) !== FALSE) $found++;
  return $found; }

// What is at a path: nothing, a link, a folder & how many names it holds, or a plain file & what it holds.
function whatIsAt($path) {
  clearstatcache();
  if (!is_array(@lstat($path))) return 'nothing';
  if (is_link($path)) return 'a link';
  if (is_dir($path)) return 'a folder of '.(count((array)scandir($path)) - 2);
  return 'a file holding '.json_encode((string)file_get_contents($path)); }

liftFunctions($kernelFile, array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'printableText', 'sanitizeString', 'sanitize', 'getExtension', 'pathIsTrustedByRoot', 'findAccountDatabaseEntry', 'identifyRunningAccount', 'folderIsHeldForRoot', 'readFileWithoutFollowing'), array());
liftFunctions($kernelFile, functionsHeld($kernelFile, array('temporaryPathBeside', 'writeFileWithoutFollowing', 'createFileWithoutFollowing')), array('rename', 'unlink'));
liftFunctions($environmentFile, array('escapeApacheConfigPath'), array());
standInFor('ap', array('engineApplicationSlug', 'engineApplicationName', 'engineApplicationEntryPoint', 'enginePolicyMarker', 'applicationSetting', 'servedLocations', 'servedLocationNames', 'apacheDataLocationRules', 'uploadCeilingMegabytes',
  'verifyApacheModule', 'locateDependency', 'apacheIsRunning', 'removeFileWithoutFollowing', 'is_dir', 'lstat', 'readFileWithoutFollowing', 'writeFileWithoutFollowing'));
liftFunctionsInto('ap', $setupFile, array('verifyApacheConfiguration'), array('exec', 'removeFileWithoutFollowing'));
standInFor('se', array('verifyEncryption', 'requestConvertLoc', 'engineSessionFolder', 'writeProtectionPage', 'cleanFiles'));
liftFunctionsInto('se', $engineFile, array('establishEngineSession', 'verifyRequiredDirs'), array('unlink', 'rmdir'));
liftFunctionsInto('ta', $engineFile, array('countSessionURLDownloads'), array());
standInFor('sb', array('locateDependency', 'privateBwrapPath', 'sandboxCopyIsJudgedHere', 'namespaceRestriction', 'sandboxBinaryIsNeeded', 'sandboxBinaryIsSafe', 'runAsAccount', 'sandboxIdentityFlags', 'sandboxAccountFlags', 'sandboxOverlayFlags',
  'sandboxIsRequired', 'sandboxRequiredProfiles', 'sandboxWasBuilt', 'verifySystemdRun', 'resolveConversionRuntime'));
liftFunctionsInto('sb', $engineFile, functionsHeld($engineFile, array('sandboxProcFlags', 'describeContainerSandbox', 'conversionTypeForProfile', 'parseConversionLimit', 'resolveConversionLimit', 'sandboxProfileAsks', 'sandboxMountLauncher', 'sandboxScratchFlags', 'sandboxSealFlags',
  'sandboxProfileFlags', 'limitCommand', 'verifySandboxLauncher', 'sandboxCommand')), array('exec'));
liftSandboxRefusals('sb', $tree);
liftBudgetRequests($tree);
// Whether a folder is one a tool may be handed is test_tool_folders-cli.php's to ask, from HRConvert2 v4.5.1, so each may be here.
eval('namespace sb; function handToolFolder($folderPath) { return TRUE; }');
// PHP looks for a class in the namespace of what names it & nowhere else, so the two the sweep walks a folder with are given names there.
eval('namespace wf; class RecursiveDirectoryIterator extends \\RecursiveDirectoryIterator {} class RecursiveIteratorIterator extends \\RecursiveIteratorIterator {}');
$workflowNames = array('workflowFolderPath', 'prepareWorkflowFolder', 'writeWorkflowFile', 'readWorkflowRecord', 'workflowWorkerIsAlive', 'deriveWorkflowState', 'releaseWorkflowSession', 'workflowSessionIsBusy', 'claimWorkflowSession', 'workflowStopIsRequested');
liftFunctionsInto('wf', $engineFile, functionsHeld($engineFile, array_merge(array('is_dir_empty', 'cleanFolderTree', 'cleanFiles', 'fileTime', 'isDirEmptyOfUserFiles', 'removeEmptiedSessionDir', 'countDataLocationSessions', 'cleanDataLocation'), $workflowNames)), array('unlink', 'rmdir', 'shell_exec'));
// The sweep takes the folders of runs that were killed as well, from HRConvert2 v4.5.1, & what nothing works in alone. What it does as others sweep is test_sweeps-cli.php's to ask.
liftFolderHolds($tree);
liftFunctionsInto('wf', $engineFile, functionsHeld($engineFile, array('sweepSession', 'namesLeftIn', 'sweepToolFolders', 'toolFolderIsHeld', 'toolFolderProcesses', 'endToolFolderProcesses', 'removeToolFolder')), array('rename', 'exec', 'shell_exec'));
liftFunctionsInto('wf', $workflowFile, functionsHeld($workflowFile, $workflowNames), array('unlink', 'rename'));

// The account whose files a web server serves here, which owns the links & what they lead to, & the group of the same number.
$servingAccount = posix_getpwnam('www-data');
if (!is_array($servingAccount)) $servingAccount = posix_getpwnam('nobody');
if (!is_array($servingAccount)) testStop('This machine has neither www-data nor nobody, so nobody could own what is served.');
$servingGroup = posix_getgrgid((int)$servingAccount['gid']);
// Gives a path beneath the scratch folder to that account, & a link as a link.
function giveToServer($path) {
  global $servingAccount;
  mustBeScratch($path);
  if (!lchown($path, (int)$servingAccount['uid']) or !lchgrp($path, (int)$servingAccount['gid'])) testStop($path.' could not be given to '.$servingAccount['name'].'.');
  return $path; }
function makeLink($linkPath, $target) {
  mustBeScratch($linkPath);
  if (!symlink($target, $linkPath)) testStop('A link could not be made at '.$linkPath.'.');
  return giveToServer($linkPath); }


// Part 1. The rules a web server is given for the folder it serves files from.
$hostedFolder = makeFolder(scratchPath('web/app'), 0755);
$servedFolder = giveToServer(makeFolder(scratchPath('web/app/DATA'), 0755));
// Asks verifyApacheConfiguration() to write its rules where the file named holds what is given, or nothing. Gives back what it wrote.
function rulesWritten($existingRules) {
  global $hostedFolder, $servedFolder;
  $written = array();
  $dropInPath = '/etc/apache2/conf-available/folders-suite.conf';
  setHooks(array(
    'engineApplicationSlug' => function ($arguments, $count) { return array('answer', 'folders-suite'); },
    'engineApplicationName' => function ($arguments, $count) { return array('answer', 'Folders Suite'); },
    'engineApplicationEntryPoint' => function ($arguments, $count) { return array('answer', 'app.php'); },
    'enginePolicyMarker' => function ($arguments, $count) { return array('answer', 'FOLDERS-SUITE-POLICY-MARKER'); },
    'applicationSetting' => function ($arguments, $count) use ($hostedFolder) { return array('answer', $arguments[0] === 'HostedLocation' ? $hostedFolder : (isset($arguments[1]) ? $arguments[1] : '')); },
    'servedLocations' => function ($arguments, $count) use ($servedFolder) { return array('answer', array($servedFolder)); },
    'servedLocationNames' => function ($arguments, $count) { return array('answer', 'DATA'); },
    'apacheDataLocationRules' => function ($arguments, $count) { return array('answer', array('', array())); },
    'uploadCeilingMegabytes' => function ($arguments, $count) { return array('answer', 100); },
    'verifyApacheModule' => function ($arguments, $count) { return array('answer', array(TRUE, 'ok')); },
    'locateDependency' => function ($arguments, $count) { return array('answer', ''); },
    'is_dir' => function ($arguments, $count) { return array('answer', $arguments[0] === '/etc/apache2/conf-available'); },
    'lstat' => function ($arguments, $count) use ($dropInPath, $existingRules) { return array('answer', ($arguments[0] === $dropInPath && $existingRules !== NULL) ? array('mode' => 0100644) : FALSE); },
    'readFileWithoutFollowing' => function ($arguments, $count) use ($existingRules) { return array('answer', array(TRUE, (string)$existingRules, '')); },
    'writeFileWithoutFollowing' => function ($arguments, $count) use (&$written) { $written[$arguments[0]] = $arguments[1]; return array('answer', array(TRUE, '')); }));
  ob_start();
  ap\verifyApacheConfiguration(TRUE);
  ob_end_clean();
  setHooks(array());
  return array($written, $dropInPath); }
// The Options the rules give the served folder, one word each.
function servedOptions($rules, $servedFolder) {
  if (preg_match('/^<Directory '.preg_quote('"'.$servedFolder.'"', '/').'>$(.*?)^<\/Directory>$/ms', $rules, $blockMatch) !== 1) return array('no block');
  if (preg_match('/^\s*Options\s+(.+)$/m', $blockMatch[1], $optionMatch) !== 1) return array('no Options');
  return preg_split('/\s+/', trim($optionMatch[1])); }
list ($written, $dropInPath) = rulesWritten(NULL);
$rules = isset($written[$dropInPath]) ? $written[$dropInPath] : '';
$options = servedOptions($rules, $servedFolder);
$optionsGiven = array_values(array_filter($options, function ($option) { return substr($option, 0, 1) !== '-'; }));
check('1.1 the served folder is given rules, once', count($written) === 1 && $rules !== '' && $options !== array('no block') && $options !== array('no Options'), json_encode(array(array_keys($written), $options)));
check('1.2 its rules turn both ways of following a link off & turn nothing on', in_array('-FollowSymLinks', $options, TRUE) && in_array('-SymLinksIfOwnerMatch', $options, TRUE) && $optionsGiven === array(), implode(' ', $options));
$earlierRules = str_replace(implode(' ', $options), '-Indexes -ExecCGI -FollowSymLinks +SymLinksIfOwnerMatch', $rules);
list ($written) = rulesWritten($earlierRules.'# An earlier release wrote this.'.PHP_EOL);
check('1.3 rules an earlier release wrote are replaced by these, as -fp replaces them on an installation that upgrades', $written === array($dropInPath => $rules), json_encode(array_map('strlen', $written)));
list ($written) = rulesWritten($rules);
check('1.4 rules that are current already are not written again', $written === array(), json_encode(array_keys($written)));

$apacheProgram = firstProgram('apache2');
$moduleFolder = '/usr/lib/apache2/modules';
if ($apacheProgram === '' or !is_file($moduleFolder.'/mod_mpm_prefork.so') or !is_file($moduleFolder.'/mod_headers.so')) fwrite(STDOUT, 'Apache is not installed here as Debian & Ubuntu install it, so nothing was asked of one. Eight checks were not made.'.PHP_EOL);
else {
  // What is served, & what each link leads to. All of it is the serving account's own but one file, which is root's.
  $outsideFolder = giveToServer(makeFolder(scratchPath('elsewhere'), 0755));
  giveToServer(writeScratchFile($outsideFolder.'/kept.txt', 'kept elsewhere', 0600));
  giveToServer(makeFolder($outsideFolder.'/folder', 0755));
  giveToServer(writeScratchFile($outsideFolder.'/folder/deep.txt', 'kept deeper', 0600));
  writeScratchFile($outsideFolder.'/roots.txt', 'kept by root', 0644);
  giveToServer(writeScratchFile($servedFolder.'/made.txt', 'made for its user', 0644));
  giveToServer(writeScratchFile($servedFolder.'/index.html', '<!DOCTYPE html><title>Nothing here</title>', 0644));
  makeLink($servedFolder.'/to-kept.txt', $outsideFolder.'/kept.txt');
  makeLink($servedFolder.'/to-folder', $outsideFolder.'/folder');
  makeLink($servedFolder.'/to-roots.txt', $outsideFolder.'/roots.txt');
  makeLink($servedFolder.'/to-nothing.txt', $outsideFolder.'/not-there.txt');
  // The host's own rules are Debian's & Ubuntu's defaults for /var/www, which follow links, & these come after them, as they do there.
  $apacheFolder = makeFolder(scratchPath('apache'), 0755);
  $apachePort = 18080 + (getmypid() % 1000);
  $moduleLines = '';
  foreach (array('mpm_prefork' => 'mpm_prefork_module', 'authz_core' => 'authz_core_module', 'dir' => 'dir_module', 'headers' => 'headers_module', 'mime' => 'mime_module') as $moduleFile => $moduleName) $moduleLines .= 'LoadModule '.$moduleName.' '.$moduleFolder.'/mod_'.$moduleFile.'.so'.PHP_EOL;
  writeScratchFile($apacheFolder.'/rules.conf', $rules, 0644);
  writeScratchFile($apacheFolder.'/apache.conf', 'ServerRoot "'.$apacheFolder.'"'.PHP_EOL.$moduleLines
    .'PidFile "'.$apacheFolder.'/apache.pid"'.PHP_EOL.'ErrorLog "'.$apacheFolder.'/error.log"'.PHP_EOL.'Mutex file:'.$apacheFolder.PHP_EOL
    .'Listen 127.0.0.1:'.$apachePort.PHP_EOL.'ServerName localhost'.PHP_EOL.'User '.$servingAccount['name'].PHP_EOL.'Group '.$servingGroup['name'].PHP_EOL
    .'StartServers 1'.PHP_EOL.'TypesConfig /etc/mime.types'.PHP_EOL.'DocumentRoot "'.scratchPath('web').'"'.PHP_EOL
    .'<Directory />'.PHP_EOL.'  Options FollowSymLinks'.PHP_EOL.'  AllowOverride None'.PHP_EOL.'  Require all denied'.PHP_EOL.'</Directory>'.PHP_EOL
    .'<Directory "'.scratchPath('web').'">'.PHP_EOL.'  Options Indexes FollowSymLinks'.PHP_EOL.'  AllowOverride None'.PHP_EOL.'  Require all granted'.PHP_EOL.'</Directory>'.PHP_EOL
    .'Include "'.$apacheFolder.'/rules.conf"'.PHP_EOL, 0644);
  // Asks the server for one path. Gives back the status it answered with, its headers & its body, in that order.
  function askServer($path) {
    global $apachePort;
    $connection = @stream_socket_client('tcp://127.0.0.1:'.$apachePort, $errorNumber, $errorText, 5);
    if (!is_resource($connection)) return array(0, '', $errorText);
    stream_set_timeout($connection, 5);
    fwrite($connection, 'GET '.$path.' HTTP/1.0'."\r\n".'Host: localhost'."\r\n\r\n");
    $answer = (string)stream_get_contents($connection);
    fclose($connection);
    $parts = explode("\r\n\r\n", $answer, 2);
    return array(preg_match('#^HTTP/[0-9.]+ ([0-9]{3})#', $answer, $statusMatch) === 1 ? (int)$statusMatch[1] : 0, strtolower($parts[0]), isset($parts[1]) ? $parts[1] : ''); }
  // Apache ends every process in its group as it ends, so it is started in a session of its own.
  $apachePipes = array();
  $apache = proc_open(array(firstProgram('setsid'), $apacheProgram, '-d', $apacheFolder, '-f', $apacheFolder.'/apache.conf', '-D', 'FOREGROUND'), array(0 => array('file', '/dev/null', 'r'), 1 => array('file', $apacheFolder.'/said.txt', 'w'), 2 => array('redirect', 1)), $apachePipes);
  for ($waited = 0; $waited < 100 && field(askServer('/app/DATA/made.txt'), 0) === 0; $waited++) usleep(100000);
  list ($madeStatus, $madeHeaders, $madeBody) = askServer('/app/DATA/made.txt');
  $apacheSaid = trim((string)@file_get_contents($apacheFolder.'/said.txt').' '.substr((string)@file_get_contents($apacheFolder.'/error.log'), -300));
  check('1.5 Apache takes the rules & hands over a file made for its user, as a download', $madeStatus === 200 && $madeBody === 'made for its user' && strpos($madeHeaders, 'content-disposition: attachment') !== FALSE, $madeStatus.' '.$apacheSaid);
  list ($askedStatus, , $askedBody) = askServer('/app/DATA/index.html');
  check('1.6 the folder\'s own page is shown', $askedStatus === 200 && strpos($askedBody, 'Nothing here') !== FALSE, (string)$askedStatus);
  list ($askedStatus, , $askedBody) = askServer('/app/DATA/to-kept.txt');
  check('1.7 a link to a file of the account that serves it is answered 403', $askedStatus === 403 && strpos($askedBody, 'kept elsewhere') === FALSE, $askedStatus.' '.substr($askedBody, 0, 40));
  list ($askedStatus, , $askedBody) = askServer('/app/DATA/to-roots.txt');
  check('1.8 a link to a file of root\'s is answered 403', $askedStatus === 403 && strpos($askedBody, 'kept by root') === FALSE, $askedStatus.' '.substr($askedBody, 0, 40));
  list ($askedStatus, , $askedBody) = askServer('/app/DATA/to-folder/deep.txt');
  check('1.9 a file beneath a link to a folder of that account is answered 403', $askedStatus === 403 && strpos($askedBody, 'kept deeper') === FALSE, $askedStatus.' '.substr($askedBody, 0, 40));
  list ($askedStatus) = askServer('/app/DATA/to-nothing.txt');
  check('1.10 a link to nothing is answered 403', $askedStatus === 403, (string)$askedStatus);
  giveToServer(writeScratchFile($outsideFolder.'/not-there.txt', 'there now', 0600));
  list ($askedStatus, , $askedBody) = askServer('/app/DATA/to-nothing.txt');
  check('1.11 & still is once something is where it leads', $askedStatus === 403 && strpos($askedBody, 'there now') === FALSE, $askedStatus.' '.substr($askedBody, 0, 40));
  list ($askedStatus, , $askedBody) = askServer('/app/DATA/made.txt');
  check('1.12 & the file made for its user is still handed over', $askedStatus === 200 && $askedBody === 'made for its user', (string)$askedStatus);
  if (is_resource($apache)) {
    proc_terminate($apache, 15);
    proc_close($apache); } }


// Part 2. The folders a request makes inside the one its files are kept in.
$caseNumber = 0;
// Names a session's folders as a web request does, in a data location & a hosted location of its own, & lets the case put something in
// them before verifyRequiredDirs() is asked. Gives back whether it was satisfied, what it raised, & the folder the files are kept in.
function madeFolders($sessionIsMoved, $beforeAsked) {
  global $caseNumber, $TestLog, $ServerRootDir, $HostedLoc, $InstLoc, $ProprietaryLoc, $ConvertLoc, $SessionLoc, $CacheLoc, $LogDir, $AdditionalConvertLocs, $ManagerSocketDir, $SesHash, $SesHash2, $URL, $EngineSessionFolders, $RequiredCleanupFolders, $EngineManagedLocations, $ConvertDir;
  $caseNumber++;
  $dataFolder = makeFolder(scratchPath('case-'.$caseNumber.'/data'), 0755);
  $ServerRootDir = makeFolder(scratchPath('case-'.$caseNumber.'/web'), 0755);
  $HostedLoc = makeFolder($ServerRootDir.'/app', 0755);
  $InstLoc = makeFolder($dataFolder.'/Application', 0755);
  $ProprietaryLoc = $dataFolder;
  $ConvertLoc = $SessionLoc = makeFolder($dataFolder.'/Sessions', 0755);
  $CacheLoc = $dataFolder.'/Cache';
  $LogDir = $dataFolder.'/Logs';
  $AdditionalConvertLocs = $EngineManagedLocations = array();
  $ManagerSocketDir = 'Sockets';
  $SesHash = 'aaaaaaaaaaaaaaaaaa';
  $SesHash2 = 'bbbbbbbbbbbbbbbbbb';
  $URL = 'localhost';
  $EngineSessionFolders = array('ScadTemp', 'OwnTemp');
  $movedFolder = $dataFolder.'/Users/somebody/';
  if ($sessionIsMoved) makeFolder($dataFolder.'/Users', 0755);
  setHooks(array(
    'requestConvertLoc' => function ($arguments, $count) use ($ConvertLoc) { return array('answer', $ConvertLoc); },
    'engineSessionFolder' => function ($arguments, $count) use ($sessionIsMoved, $movedFolder) { return array('answer', $sessionIsMoved ? $movedFolder : $arguments[0]); },
    'writeProtectionPage' => function ($arguments, $count) { return array('answer', array(TRUE, FALSE)); }));
  if (se\establishEngineSession() !== TRUE) testStop('establishEngineSession() did not establish the session of case '.$caseNumber.'. '.implode(' | ', $TestLog));
  // The folders an earlier layout left are this machine's, so none is looked for.
  $RequiredCleanupFolders = array();
  $TestLog = array();
  if ($beforeAsked !== NULL) $beforeAsked(rtrim($ConvertDir, '/'), $dataFolder);
  $folderIsReady = FALSE;
  $raised = '';
  try { list ($folderIsReady) = se\verifyRequiredDirs(); }
  catch (RuntimeException $error) { $raised = $error->getMessage(); }
  setHooks(array());
  return array($folderIsReady, $raised, rtrim($ConvertDir, '/'), $dataFolder); }

list ($folderIsReady, $raised, $sessionFolder) = madeFolders(FALSE, NULL);
check('2.1 a session begins with each folder its application names made, no other beside them or beside it, & nothing said of a link', $folderIsReady === TRUE && whatIsAt($sessionFolder) === 'a folder of 2' && whatIsAt(dirname($sessionFolder)) === 'a folder of 1' && whatIsAt($sessionFolder.'/OwnTemp') === 'a folder of 0' && whatIsAt($sessionFolder.'/ScadTemp') === 'a folder of 0' && logCount('A link was found') === 0, $raised.' '.implode(' | ', $TestLog));
foreach (array('OwnTemp', 'ScadTemp') as $folderName) {
  foreach (array('a folder', 'a file', 'nothing') as $leadsTo) {
    $elsewhere = makeFolder(scratchPath('other-'.$folderName.'-'.str_replace(' ', '-', $leadsTo)), 0755);
    $keptPath = writeScratchFile($elsewhere.'/kept.txt', 'kept', 0600);
    $target = ($leadsTo === 'a folder' ? $elsewhere : ($leadsTo === 'a file' ? $keptPath : $elsewhere.'/not-there'));
    list ($folderIsReady, $raised, $sessionFolder) = madeFolders(FALSE, function ($sessionFolder, $dataFolder) use ($folderName, $target) {
      makeFolder($sessionFolder, 0755);
      if (!symlink($target, mustBeScratch($sessionFolder.'/'.$folderName))) testStop('A link could not be made.'); });
    check('2.2 with a link to '.$leadsTo.' where '.$folderName.' belongs, a folder of its own is there after, & the link is said', $folderIsReady === TRUE && $raised === '' && whatIsAt($sessionFolder.'/'.$folderName) === 'a folder of 0' && logCount('A link was found where a folder a request makes belongs, at '.$sessionFolder.'/'.$folderName) === 1,
      $raised.' '.whatIsAt($sessionFolder.'/'.$folderName).' '.implode(' | ', $TestLog));
    check('2.3 & nothing was made, changed or taken away where the link to '.$leadsTo.' led from '.$folderName, whatIsAt($elsewhere) === 'a folder of 1' && whatIsAt($keptPath) === 'a file holding "kept"', whatIsAt($elsewhere).' '.whatIsAt($keptPath)); } }
list ($folderIsReady, $raised, $sessionFolder) = madeFolders(FALSE, function ($sessionFolder, $dataFolder) { writeScratchFile(makeFolder($sessionFolder.'/ScadTemp', 0755).'/part.scad', 'cube(1);', 0600); });
check('2.4 a folder that is there already is kept with what it holds', $folderIsReady === TRUE && whatIsAt($sessionFolder.'/ScadTemp/part.scad') === 'a file holding "cube(1);"' && logCount('A link was found') === 0, $raised.' '.implode(' | ', $TestLog));
list ($folderIsReady, $raised, $sessionFolder, $dataFolder) = madeFolders(TRUE, function ($sessionFolder, $dataFolder) {
  makeFolder($dataFolder.'/Disk/somebody', 0755);
  makeFolder($dataFolder.'/Disk/logs', 0755);
  if (!symlink($dataFolder.'/Disk/somebody', mustBeScratch($dataFolder.'/Users/somebody')) or !symlink($dataFolder.'/Disk/logs', mustBeScratch($dataFolder.'/Logs'))) testStop('A link could not be made.'); });
check('2.5 the folder a user\'s files are kept in & the logs\' may be where an administrator put them, through a link, & are used there', $folderIsReady === TRUE && is_link($dataFolder.'/Users/somebody') && is_link($dataFolder.'/Logs') && whatIsAt($dataFolder.'/Disk/somebody/OwnTemp') === 'a folder of 0' && logCount('A link was found') === 0,
  $raised.' '.whatIsAt($dataFolder.'/Users/somebody').' '.implode(' | ', $TestLog));


// Part 3. The tally of the files a session fetched.
$tallyFolder = makeFolder(scratchPath('tally'), 0700);
$tallyPath = $tallyFolder.'/.hrc2-url-downloads';
$counts = array(ta\countSessionURLDownloads($tallyFolder), ta\countSessionURLDownloads($tallyFolder, TRUE), ta\countSessionURLDownloads($tallyFolder, TRUE), ta\countSessionURLDownloads($tallyFolder));
check('3.1 a session counts from nothing, one at a time, & keeps its count', $counts === array(0, 1, 2, 2) && whatIsAt($tallyPath) === 'a file holding "2"', json_encode($counts).' '.whatIsAt($tallyPath));
foreach (array('a file', 'nothing') as $leadsTo) {
  $tallyFolder = makeFolder(scratchPath('tally-'.str_replace(' ', '-', $leadsTo)), 0700);
  $tallyPath = $tallyFolder.'/.hrc2-url-downloads';
  $elsewhere = makeFolder(scratchPath('tally-elsewhere-'.str_replace(' ', '-', $leadsTo)), 0700);
  $target = ($leadsTo === 'a file' ? writeScratchFile($elsewhere.'/seven.txt', '7', 0600) : $elsewhere.'/not-there.txt');
  if (!symlink($target, mustBeScratch($tallyPath))) testStop('A link could not be made.');
  $TestLog = array();
  $askedCount = ta\countSessionURLDownloads($tallyFolder);
  check('3.2 with a link to '.$leadsTo.' at its name, the tally counts from zero & says why', $askedCount === 0 && logCount('The tally of files this session fetched could not be read') === 1, $askedCount.' '.implode(' | ', $TestLog));
  $recordedCount = ta\countSessionURLDownloads($tallyFolder, TRUE);
  check('3.3 & one more is recorded in a file of its own, with nothing written where the link to '.$leadsTo.' led', $recordedCount === 1 && whatIsAt($tallyPath) === 'a file holding "1"' && whatIsAt($target) === ($leadsTo === 'a file' ? 'a file holding "7"' : 'nothing'), $recordedCount.' '.whatIsAt($tallyPath).' '.whatIsAt($target)); }
$tallyFolder = makeFolder(scratchPath('tally-names'), 0700);
$otherName = writeScratchFile($tallyFolder.'/other.txt', '9', 0600);
if (!link($otherName, mustBeScratch($tallyFolder.'/.hrc2-url-downloads'))) testStop('A second name could not be made.');
$recordedCount = ta\countSessionURLDownloads($tallyFolder, TRUE);
check('3.4 a file with a second name is not read as the tally, & its other name keeps what it held', $recordedCount === 1 && whatIsAt($otherName) === 'a file holding "9"', $recordedCount.' '.whatIsAt($otherName));


// Part 4. What a sandbox's scratch folders may hold.
// A conversion here is allowed 32 megabytes, & no resource scope can be made, so each process is held by a data limit alone.
$Allowed = 32 * 1048576;
$EnablePerConversionLimits = TRUE;
$EffectiveConversionLimits = array();
$MaximumPerConversionResources = array('Image' => '75,32');
$DefaultPerConversionResources = '50,32';
$EngineSandboxProfiles = array('imagemagick' => array('OperationType' => 'Image'), 'scratchy' => array('OperationType' => 'Image', 'Tmpfs' => array('/var/scratch')), 'bounded' => array('OperationType' => 'Image', 'AddressSpaceLimit' => TRUE), 'rooted' => array('OperationType' => 'Image', 'MapToRoot' => TRUE),
  'told' => array('OperationType' => 'Image', 'Environment' => array('AS_IT_IS' => 'unchanged'), 'MemoryVariables' => array('MOST_OF_IT' => 85, 'NEXT_TO_NONE' => 1)));
$RunningAsRoot = FALSE;
$systemBwrap = firstProgram('bwrap');
// This machine's bubblewrap, but refusing the two options one older than 0.7.0 does not know, in its words.
$olderBwrap = writeScratchFile(makeFolder(scratchPath('older'), 0755).'/bwrap', "#!/bin/sh\n"
  ."# Stands in for a bubblewrap older than 0.7.0. It refuses what such a one does not know, & is this machine's for everything else.\n"
  ."for word in \"\$@\"; do\n"
  ."  case \"\$word\" in --size|--disable-userns) echo \"bwrap: Unknown option \$word\" >&2; exit 1;; esac\n"
  ."done\n"
  ."exec ".$systemBwrap." \"\$@\"\n", 0755);
// Answers what a launcher asks of the host. The bubblewrap is the one named, & unshare can be left out.
function launcherHooks($bubblewrap, $unshareIsThere, $scopeMode) {
  return array(
    'locateDependency' => function ($arguments, $count) use ($bubblewrap, $unshareIsThere) { return array('answer', $arguments[0] === 'bwrap' ? $bubblewrap : (($arguments[0] === 'unshare' && !$unshareIsThere) ? '' : firstProgram((string)$arguments[0]))); },
    'privateBwrapPath' => function ($arguments, $count) { return array('answer', '/usr/local/libexec/folders-suite/bwrap'); },
    'sandboxCopyIsJudgedHere' => function ($arguments, $count) { return array('answer', TRUE); },
    'namespaceRestriction' => function ($arguments, $count) { return array('answer', '0'); },
    'sandboxBinaryIsNeeded' => function ($arguments, $count) { return array('answer', FALSE); },
    'sandboxIdentityFlags' => function ($arguments, $count) { return array('answer', array(FALSE, '')); },
    'sandboxAccountFlags' => function ($arguments, $count) { return array('answer', array(1000, ' --uid 1000 --gid 1000')); },
    'sandboxOverlayFlags' => function ($arguments, $count) { return array('answer', ''); },
    'sandboxIsRequired' => function ($arguments, $count) { return array('answer', TRUE); },
    'sandboxRequiredProfiles' => function ($arguments, $count) { return array('answer', array()); },
    'sandboxWasBuilt' => function ($arguments, $count) { return array('answer', isset($arguments[0]) && $arguments[0] === TRUE); },
    'verifySystemdRun' => function ($arguments, $count) use ($scopeMode) { return array('answer', array($scopeMode, $scopeMode === 'none' ? '' : '/usr/bin/systemd-run', '')); },
    'resolveConversionRuntime' => function ($arguments, $count) { return array('answer', array(TRUE, 60)); }); }
$sandboxCase = 0;
// Builds a sandbox around one shell command with the functions the tree holds, & runs it. Gives back its exit status, what it said, the
// command, & the folder it could write in.
function inSandbox($shellCommand, $profileName, $bubblewrap, $folderIsShared = FALSE) {
  global $sandboxCase;
  $sandboxCase++;
  $inFolder = makeFolder(scratchPath('sandbox-'.$sandboxCase.'/in'), 0755);
  $outFolder = $folderIsShared ? $inFolder : makeFolder(scratchPath('sandbox-'.$sandboxCase.'/out'), 0755);
  writeScratchFile($inFolder.'/handed.txt', 'handed', 0644);
  setHooks(launcherHooks($bubblewrap, TRUE, 'none'));
  list ($commandMayRun, $sandboxedCommand) = sb\sandboxCommand('/bin/sh -c '.escapeshellarg($shellCommand), $inFolder.'/handed.txt', $outFolder.'/made.txt', FALSE, $profileName);
  setHooks(array());
  if ($commandMayRun !== TRUE) return array(-1, 'The command may not run.', (string)$sandboxedCommand, $outFolder);
  list ($exitStatus, $said) = runCommand(array('/bin/sh', '-c', $sandboxedCommand));
  return array($exitStatus, trim($said), (string)$sandboxedCommand, $outFolder); }
// The bytes a tool could write in each folder named, one after another, asking for twice what it is allowed in each.
function bytesWritten($folders, $profileName, $bubblewrap) {
  $shellCommand = '';
  foreach ($folders as $folder) $shellCommand .= 'head -c '.(64 * 1048576).' /dev/zero > '.$folder.'/filled 2>/dev/null; wc -c < '.$folder.'/filled; ';
  list ($exitStatus, $said) = inSandbox($shellCommand.'true', $profileName, $bubblewrap);
  return array_map('intval', explode("\n", $said)); }

$knowsSize = (strpos((string)field(runCommand(array($systemBwrap, '--help')), 1), '--size') !== FALSE);
setHooks(launcherHooks($systemBwrap, TRUE, 'none'));
$answer = sb\verifySandboxLauncher();
check('4.1 the launcher says how this machine holds a sandbox\'s scratch folders, by --size where its bubblewrap knows it', field($answer, 0) === $systemBwrap && field($answer, 4) === ($knowsSize ? 'size' : 'mount'), json_encode($answer));
setHooks(launcherHooks($olderBwrap, TRUE, 'none'));
$answer = sb\verifySandboxLauncher();
check('4.2 a bubblewrap older than 0.7.0 is held by a mount made around it', field($answer, 0) === $olderBwrap && field($answer, 4) === 'mount', json_encode($answer).' '.implode(' | ', $TestLog));
setHooks(launcherHooks($olderBwrap, FALSE, 'none'));
$answer = sb\verifySandboxLauncher();
check('4.3 & by neither where there is no unshare, & the sandbox is still built', field($answer, 0) === $olderBwrap && field($answer, 4) === '', json_encode($answer));
setHooks(array());

foreach (array('this machine\'s bubblewrap' => $systemBwrap, 'an older bubblewrap' => $olderBwrap) as $bubblewrapName => $bubblewrap) {
  $eachIsHeld = ($bubblewrap === $systemBwrap && $knowsSize);
  $counts = bytesWritten(array('/tmp'), 'imagemagick', $bubblewrap);
  check('4.4 with '.$bubblewrapName.', a tool writes no more in /tmp than its conversion is allowed', $counts === array($Allowed), json_encode($counts));
  $counts = bytesWritten(array('/run', '/dev/shm', '/tmp'), 'imagemagick', $bubblewrap);
  check('4.5 with '.$bubblewrapName.', nor in /run, /dev/shm & /tmp, '.($eachIsHeld ? 'each held to it' : 'held to it together'), $counts === array($Allowed, $Allowed, $Allowed) && ($eachIsHeld or strpos(field(inSandbox('head -c '.$Allowed.' /dev/zero > /run/one && head -c 1048576 /dev/zero > /dev/shm/two', 'imagemagick', $bubblewrap), 1), 'No space left on device') !== FALSE), json_encode($counts));
  $counts = bytesWritten(array('/var/scratch'), 'scratchy', $bubblewrap);
  check('4.6 with '.$bubblewrapName.', nor in a scratch folder its profile asks for', $counts === array($Allowed), json_encode($counts));
  list ($exitStatus, $said) = inSandbox('head -c '.(64 * 1048576).' /dev/zero > /tmp/filled', 'imagemagick', $bubblewrap);
  check('4.7 with '.$bubblewrapName.', a tool that fills one is told no space is left, & fails', $exitStatus !== 0 && strpos($said, 'No space left on device') !== FALSE, $exitStatus.' '.$said);
  list ($exitStatus, $said, $sandboxedCommand, $outFolder) = inSandbox('head -c '.(20 * 1048576).' /dev/zero > /tmp/work && wc -c < /tmp/work > /out/made.txt', 'imagemagick', $bubblewrap);
  check('4.8 with '.$bubblewrapName.', a tool that keeps within it works, & what it makes is handed out', $exitStatus === 0 && whatIsAt($outFolder.'/made.txt') === 'a file holding "'.(20 * 1048576).'\n"', $exitStatus.' '.$said.' '.whatIsAt($outFolder.'/made.txt'));
  list ($exitStatus, $said) = inSandbox('touch /made-here 2>/dev/null && echo ROOT; touch /dev/made-here 2>/dev/null && echo DEV; touch /in/made-here 2>/dev/null && echo IN; cat /in/handed.txt && echo > /dev/null && touch /tmp/a /run/b /dev/shm/c /out/d && echo WORKS', 'imagemagick', $bubblewrap);
  check('4.9 with '.$bubblewrapName.', it writes nowhere else but the folder it was handed to write in', $exitStatus === 0 && $said === 'handed'.'WORKS', $exitStatus.' '.$said);
  list ($exitStatus, $said) = inSandbox('id -u; grep -c "^CapEff:.0000000000000000$" /proc/self/status; cat /work/handed.txt; touch /work/more && echo WORKS', 'imagemagick', $bubblewrap, TRUE);
  check('4.10 with '.$bubblewrapName.', a folder handed over whole is /work, & the tool is the account that asked'.($bubblewrap === $olderBwrap ? ' with no capability' : ''), $exitStatus === 0 && preg_match('/^0\n'.($bubblewrap === $olderBwrap ? '1' : '[01]').'\nhandedWORKS$/D', $said) === 1, $exitStatus.' '.json_encode($said));
  list (, , $sandboxedCommand) = inSandbox('true', 'imagemagick', $bubblewrap);
  $boundLast = array(strpos($sandboxedCommand, ' --remount-ro / '), strpos($sandboxedCommand, ' /in --bind '), strpos($sandboxedCommand, ' /out --chdir /out '));
  check('4.11 with '.$bubblewrapName.', the folders a tool is handed are still bound last of all', !in_array(FALSE, $boundLast, TRUE) && $boundLast[0] < $boundLast[1] && $boundLast[1] < $boundLast[2], json_encode($boundLast)); }

// What the figure is, whoever asks. The command is read & not run.
$Verbose = TRUE;
$TestLog = array();
list (, , $sandboxedCommand) = inSandbox('true', 'imagemagick', $systemBwrap);
check('4.12 the figure a conversion is held to is logged once for it', logCount('Conversion Limit: Image') === 1, implode(' | ', $TestLog));
$Verbose = FALSE;
$tellCommand = 'echo "$AS_IT_IS $MOST_OF_IT $NEXT_TO_NONE"';
$saidOnce = array((string)field(inSandbox($tellCommand, 'told', $systemBwrap), 1), (string)field(inSandbox($tellCommand, 'told', $olderBwrap), 1));
$EffectiveConversionLimits = array('Image' => '40,16');
$counts = bytesWritten(array('/tmp'), 'imagemagick', $systemBwrap);
check('4.13 a figure the listener lowered is the one that holds', $counts === array(16 * 1048576), json_encode($counts));
$saidOnce[] = (string)field(inSandbox($tellCommand, 'told', $systemBwrap), 1);
$EffectiveConversionLimits = array();
$EnablePerConversionLimits = FALSE;
$saidOnce[] = (string)field(inSandbox($tellCommand, 'told', $systemBwrap), 1);
check('4.18 a tool whose profile asks is told its share of the figure in mebibytes, never less than one, whoever set the figure, & nothing where none applies', $saidOnce === array('unchanged 27MiB 1MiB', 'unchanged 27MiB 1MiB', 'unchanged 13MiB 1MiB', 'unchanged'), json_encode($saidOnce));
list ($exitStatus, , $sandboxedCommand) = inSandbox('true', 'imagemagick', $systemBwrap);
check('4.14 with --Enable Per Conversion Limits-- off nothing is held, as nothing else is', $exitStatus === 0 && strpos($sandboxedCommand, ' --size ') === FALSE && strpos($sandboxedCommand, ' --tmpfs /tmp ') !== FALSE, $sandboxedCommand);
$counts = bytesWritten(array('/tmp'), 'bounded', $systemBwrap);
check('4.15 & a profile that asks for its tool\'s address space to be held has this held too', $counts === array($Allowed), json_encode($counts));
$EnablePerConversionLimits = TRUE;
$TestLog = array();
$scratchAnswers = array();
if (function_exists('sb\\sandboxScratchFlags')) foreach (array('none', 'user') as $scopeMode) {
  setHooks(launcherHooks($olderBwrap, FALSE, $scopeMode));
  $scratchAnswers[$scopeMode] = array(sb\sandboxScratchFlags('LAUNCHER', 'imagemagick', ''), logCount('scratch folders could not be held to the 32M'));
  setHooks(array()); }
check('4.16 where neither can be done & no resource scope can be made, a warning names the figure, & none is needed where a scope holds the conversion', $scratchAnswers === array('none' => array(array('LAUNCHER', ' --tmpfs', 32), 1), 'user' => array(array('LAUNCHER', ' --tmpfs', 32), 1)), json_encode($scratchAnswers));
$rootedFlags = '';
if (function_exists('sb\\sandboxScratchFlags')) {
  setHooks(launcherHooks($olderBwrap, TRUE, 'none'));
  $rootedFlags = (string)field(sb\sandboxScratchFlags('LAUNCHER', 'rooted', 'mount'), 0).' then '.(string)field(sb\sandboxScratchFlags('LAUNCHER', 'imagemagick', 'mount'), 0);
  setHooks(array()); }
check('4.17 a profile that maps its tool to root says so once, & every other tool keeps the account that asked', preg_match('/LAUNCHER --unshare-user --cap-drop ALL then .*LAUNCHER --unshare-user --cap-drop ALL --uid 0 --gid 0$/D', $rootedFlags) === 1, $rootedFlags);
$RunningAsRoot = TRUE;
// ImageMagick counts every picture it does not keep in its own memory against its disk limit, so the Example has it stop itself there
// before a scratch folder is full, & the two shares together leave room for what else is written.
if (!is_file($tree.'/convertCore.php')) check('4.19 this tree holds no convertCore.php, so the Example\'s profiles are not asked', TRUE);
else {
  liftFunctionsInto('prof', $tree.'/convertCore.php', array('getSandboxProfiles'), array());
  $sharesAsked = array();
  foreach (array('imagemagick', 'tesseract') as $profileName) $sharesAsked[$profileName] = field(field(prof\getSandboxProfiles(), $profileName), 'MemoryVariables');
  $sharesHold = TRUE;
  foreach ($sharesAsked as $shares) if (!is_array($shares) or (int)field($shares, 'MAGICK_DISK_LIMIT') < 1 or (int)field($shares, 'MAGICK_MEMORY_LIMIT') < 1 or (int)field($shares, 'MAGICK_DISK_LIMIT') + (int)field($shares, 'MAGICK_MEMORY_LIMIT') > 95 or field($shares, 'MAGICK_MAP_LIMIT') !== field($shares, 'MAGICK_DISK_LIMIT')) $sharesHold = FALSE;
  check('4.19 the Example has ImageMagick stop itself short of the figure, under both profiles that run it', $sharesHold, json_encode($sharesAsked)); }


// Part 5. What the Engine keeps about a workflow, & where. A session's folder & a user's hold their files alone.
$sessionFolder = makeFolder(scratchPath('workflow/Sessions/aaaaaaaaaaaaaaaaaa/bbbbbbbbbbbbbbbbbb'), 0700);
$userFolder = makeFolder(scratchPath('workflow/Users/cccccccccccccccccc'), 0700);
$keptPlaces = array();
foreach (array($sessionFolder, $userFolder) as $ownFolder) $keptPlaces[$ownFolder] = array(wf\workflowFolderPath($ownFolder), wf\workflowFolderPath($ownFolder.'/'));
$placesHold = TRUE;
foreach ($keptPlaces as $ownFolder => $places) if ($places[0] !== $places[1] or dirname($places[0]) !== dirname($ownFolder) or $places[0] === $ownFolder or strpos(basename($places[0]), '.') !== 0) $placesHold = FALSE;
check('5.1 what is kept about a workflow is beside the folder its files are in, for a visitor & for a user, & is not inside it', $placesHold, json_encode($keptPlaces));
$jobId = str_repeat('a', 24);
$firstStatus = array('JobId' => $jobId, 'State' => 'starting', 'Created' => time());
if (!touch($sessionFolder, time() - 3000)) testStop('The session could not be given an age.');
clearstatcache();
$claims = array(wf\claimWorkflowSession($sessionFolder.'/', $firstStatus), wf\claimWorkflowSession($sessionFolder.'/', $firstStatus));
clearstatcache();
$keptFolder = $keptPlaces[$sessionFolder][0];
$keptStatus = @lstat($keptFolder.'/status.json');
check('5.2 a session is claimed once, in a folder only this account can open, & nothing is put beside the user\'s files', $claims === array(array(TRUE, ''), array(FALSE, 'busy')) && (fileperms($keptFolder) & 07777) === 0700 && is_array($keptStatus) && ((int)$keptStatus['mode'] & 07777) === 0600
  && (int)$keptStatus['nlink'] === 1 && array_values(array_diff(scandir($keptFolder), array('.', '..'))) === array('status.json') && whatIsAt($sessionFolder) === 'a folder of 0', json_encode(array($claims, whatIsAt($keptFolder), whatIsAt($sessionFolder))));
check('5.3 & a session that is claimed is as new as one a file is made in, so the sweep counts from there', time() - (int)filemtime($sessionFolder) < 60, (string)(time() - (int)filemtime($sessionFolder)));
// What is left inside a session's folder is nothing the Engine reads about a workflow.
$otherSession = makeFolder(scratchPath('workflow/Sessions/aaaaaaaaaaaaaaaaaa/dddddddddddddddddd'), 0700);
makeFolder($otherSession.'/Workflow', 0700);
writeScratchFile($otherSession.'/Workflow/status.json', json_encode($firstStatus), 0600);
writeScratchFile($otherSession.'/Workflow/job.json', json_encode(array('JobId' => $jobId, 'Workflow' => array('Steps' => array()), 'Selection' => array())), 0600);
$readBack = array(wf\workflowSessionIsBusy($otherSession), field(wf\readWorkflowRecord(wf\workflowFolderPath($otherSession).'/job.json'), 0), field(wf\claimWorkflowSession($otherSession, $firstStatus), 0));
check('5.4 a status & a job somebody left inside a session\'s folder are not read as the Engine\'s, & the session can be claimed', $readBack === array(FALSE, FALSE, TRUE), json_encode($readBack));
// A link at the name the Core writes, or at the one it wrote first until v5.1.7, is not written through.
$caseNumber = 0;
foreach (array('a link to a file', 'a link that leads nowhere') as $whatIsPut) foreach (array('status.json', 'status.json.'.getmypid().'.tmp') as $takenName) foreach (array(FALSE, TRUE) as $mustBeNew) {
  $caseNumber++;
  $folder = makeFolder(scratchPath('written-'.$caseNumber.'/kept'), 0700);
  $markerPath = writeScratchFile(dirname($folder).'/marker.txt', 'the marker', 0600);
  $leadsTo = ($whatIsPut === 'a link to a file' ? $markerPath : dirname($folder).'/nothing.txt');
  if (!symlink($leadsTo, mustBeScratch($folder.'/'.$takenName))) testStop('A link could not be made.');
  $wasWritten = wf\writeWorkflowFile($folder.'/status.json', '{"kept":1}', $mustBeNew);
  $mayBeWritten = !($mustBeNew && $takenName === 'status.json');
  check('5.5 with '.$whatIsPut.' at '.($takenName === 'status.json' ? 'its name' : 'the name it had first until v5.1.7').', a file that '.($mustBeNew ? 'must be new' : 'may be there').' is '.($mayBeWritten ? 'written' : 'refused').', & nothing is written where the link leads',
    $wasWritten === $mayBeWritten && whatIsAt($folder.'/status.json') === ($mayBeWritten ? 'a file holding "{\\"kept\\":1}"' : 'a link') && whatIsAt($markerPath) === 'a file holding "the marker"' && whatIsAt(dirname($folder)) === 'a folder of 2', json_encode(array($wasWritten, whatIsAt($folder.'/status.json'), whatIsAt($markerPath), whatIsAt(dirname($folder))))); }
foreach (array('job.json', 'stop-'.$jobId, '.0123456789ab.tmp', 'kept.txt') as $leftName) writeScratchFile($keptFolder.'/'.$leftName, 'left', 0600);
$wasReleased = wf\releaseWorkflowSession($sessionFolder);
check('5.6 a session that is released keeps nothing about its workflow, a file a write left half way included, & nothing else is taken', $wasReleased === TRUE && array_values(array_diff(scandir($keptFolder), array('.', '..'))) === array('kept.txt'), json_encode(scandir($keptFolder)));
// The sweep. Each name is a session or a folder beside one, with its age in minutes, & a session is swept after sixty.
$sweptLoc = makeFolder(scratchPath('swept/Sessions'), 0755);
$dayFolder = makeFolder($sweptLoc.'/aaaaaaaaaaaaaaaaaa', 0755);
$ages = array(str_repeat('1', 18) => 90, '.workflow-'.str_repeat('1', 18) => 90, str_repeat('2', 18) => 5, '.workflow-'.str_repeat('2', 18) => 90, str_repeat('3', 18) => 90, '.workflow-'.str_repeat('3', 18) => 5, '.workflow-'.str_repeat('4', 18) => 90, '.ocr-0123456789abcdef' => 90, '.ocr-fedcba9876543210' => 5);
foreach ($ages as $name => $age) writeScratchFile(makeFolder($dayFolder.'/'.$name, 0700).'/kept.txt', 'kept', 0600);
foreach ($ages as $name => $age) if (!touch($dayFolder.'/'.$name, time() - $age * 60)) testStop('A folder could not be given an age.');
clearstatcache();
$sessionsCounted = wf\countDataLocationSessions($sweptLoc, array());
check('5.7 a location is found to hold its sessions, & no folder beside one is counted as one', $sessionsCounted === 3, (string)$sessionsCounted);
$sweepWent = wf\cleanDataLocation($sweptLoc, 'Sweep test', 60, array(), array($sweptLoc));
$leftInDay = array_values(array_diff(scandir($dayFolder), array('.', '..')));
check('5.8 the sweep takes an old session, what is kept beside it & an old folder an operation left, & keeps what is kept about a workflow while its session is there, however old', $sweepWent === array(TRUE, TRUE) && $leftInDay === array('.ocr-fedcba9876543210', '.workflow-'.str_repeat('2', 18), '.workflow-'.str_repeat('3', 18), str_repeat('2', 18)), json_encode($leftInDay).' '.implode(' | ', $TestLog));
foreach ($leftInDay as $name) if (!touch($dayFolder.'/'.$name, time() - 10)) testStop('A folder could not be given an age.');
clearstatcache();
$sweepWent = wf\cleanDataLocation($sweptLoc, 'Sweep test', 0, array(), array($sweptLoc));
check('5.9 & one asked for every session leaves nothing, in one pass', $sweepWent === array(TRUE, TRUE) && whatIsAt($sweptLoc) === 'a folder of 0', whatIsAt($sweptLoc).' '.implode(' | ', $TestLog));
$stopsAsked = array(wf\workflowStopIsRequested($otherSession, $jobId));
setAside($otherSession);
$stopsAsked[] = wf\workflowStopIsRequested($otherSession, $jobId);
check('5.10 a workflow goes on while its session is there, & stops once the session is gone', $stopsAsked === array(FALSE, TRUE), json_encode($stopsAsked));

finish('test_folders');
?>
