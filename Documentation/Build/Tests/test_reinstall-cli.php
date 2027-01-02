<?php
// HRProprietary Engine, from HRConvert2 v4.5.1. The suite of a whole release installed over an installation, whose settings are kept. Purple_Team
// NCR-0101, & NCR-0098, whose container installs a release the same way each time it is replaced.
//
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_reinstall-cli.php
// Run it from the root of the application under test, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_reinstall-cli.php /path/of/the/tree /path/of/an/earlier/tree
// With a second tree, as an earlier release's, that one is the server the tree under test is installed over. Without one it is made of the tree.
//
// It installs an earlier release as an administrator would, closes the server to visitors, changes other settings, a list & a comment, adds an
// account, a user's file, a workflow & a job, & then unpacks the release under test over the folder the web server serves & runs -fp there, as
// ABOUT_MANAGED_LOCATIONS.txt documents. PHP's own web server serves that folder as the web server account, on the loopback alone, & a visitor asks
// it for its first page at each step. What config.php sets is always PHP's answer, never this suite's reading of the file.
// Part 1 is a server with no installation. Part 2 closes the server. Part 3 is the release unpacked & not installed yet. Part 4 installs it. Part 5
// installs the same release again. Part 6 is a config.php an earlier release put aside. Part 7 is an installation whose settings cannot be read or
// kept, & a release that cannot be installed, neither of which may open the server. Part 8 is an install that was stopped half way. Part 9 is a data
// location that was moved. A tree from before v4.5.1 opens the server in Parts 3 to 9. Part 10 is a container whose administrator mounted a config.php over
// the image's, which is used where they changed it, as it always was, & used again once they edit it. hrconvert2-test-container.py asks that of a real one.
//
// It removes nothing itself. The installation & every release are memory that is gone when the contained run ends. It takes about three minutes.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
$earlierTree = isset($argv[2]) ? testTree($argv[2]) : '';
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application over itself, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
$scratch = requireContainment();
$contractText = (string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php');
if (preg_match('/^\$EngineApplicationName = \'([A-Za-z0-9]+)\';$/m', $contractText, $nameMatch) !== 1) testStop($tree.' holds no contract that names its application.');
$applicationName = $nameMatch[1];
$entryPoint = testEntryPoint($tree);
if (!is_file($tree.'/Resources/config.php')) {
  check('the application ships no config.php, so no release of it can replace one', is_file($tree.'/'.$entryPoint));
  finish('test_reinstall'); }
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account to serve the application as. Nothing was run.');
$hosted = mustBeInstallFolder('/var/www/html/HRProprietary/'.$applicationName);
$dataLocation = '/DATA/'.$applicationName;
$installed = mustBeInstallFolder($dataLocation.'/Application');
$backup = mustBeInstallFolder($dataLocation.'/Last-Installed-Version');
$configFile = $installed.'/Resources/config.php';
$workFolder = makeFolder(scratchPath('reinstall'), 0755);
$served = NULL;
$movedAside = 0;

// Runs an entry point in the folder named, as root or as the web server account. Gives back its exit status & what it said.
function application($folderPath, $arguments, $asWebServer = FALSE) {
  global $entryPoint, $webAccount;
  if (!chdir($folderPath)) testStop($folderPath.' could not be entered.');
  return runCommand(array_merge($asWebServer ? array('setpriv', '--reuid='.$webAccount['uid'], '--regid='.$webAccount['gid'], '--clear-groups', '--') : array(), array(PHP_BINARY, $entryPoint), $arguments)); }

// Runs a command that must succeed for the suite to go on.
function mustRun($commandParts) {
  list ($status, $said) = runCommand($commandParts);
  if ($status !== 0) testStop(implode(' ', $commandParts).' ended with '.$status.'. '.$said);
  return $said; }

// Says whether PHP itself raised anything while a command ran, which no command of the Engine's should ever print.
function phpComplained($said) {
  return preg_match('/^(PHP )?(Fatal error|Warning|Notice|Deprecated|Parse error): /m', $said) === 1; }

// Asks PHP what a configuration sets, in a process of its own that loads it as the application does. Gives back each setting by name.
function settingsOf($configPath) {
  list ($readStatus, $said) = runCommand(array(PHP_BINARY, '-r', '(function ($settingsFile) { $CoreLoaded = TRUE; require $settingsFile; unset($settingsFile, $CoreLoaded); echo json_encode(get_defined_vars()); })($argv[1]);', $configPath));
  $settings = ($readStatus === 0 ? json_decode($said, TRUE) : NULL);
  return is_array($settings) ? $settings : array('unread' => $said); }

// Names the settings two configurations do not give one value, apart from the version stamp, which is each release's own.
function settingsThatDiffer($firstSettings, $secondSettings) {
  $differing = array();
  foreach (array_keys($firstSettings + $secondSettings) as $settingName) if ($settingName !== 'ConfigVersion' && field($firstSettings, $settingName) !== field($secondSettings, $settingName)) $differing[] = $settingName;
  sort($differing);
  return $differing; }

// Puts one piece of a text in another's place, where it is there once, or stops the suite.
function swapText($text, $oldPiece, $newPiece) {
  if (substr_count($text, $oldPiece) !== 1) testStop('A piece this suite changes is there '.substr_count($text, $oldPiece).' times, not once: '.$oldPiece);
  return str_replace($oldPiece, $newPiece, $text); }

// Writes a file of an installation or a release, which is memory in here, & stops the suite where it could not.
function putText($filePath, $fileText) {
  if (@file_put_contents($filePath, $fileText) !== strlen($fileText)) testStop($filePath.' could not be written.');
  clearstatcache();
  return $filePath; }

// Changes the lines of a config.php that set the settings named, as an administrator does. Each must have a line of its own.
function setSettings($configPath, $settingLines) {
  $configText = (string)file_get_contents($configPath);
  foreach ($settingLines as $settingName => $settingValue) {
    if (preg_match_all('/^\$'.$settingName.' = .*;.*$/m', $configText, $lineMatch) !== 1) testStop('config.php has no one line that sets $'.$settingName.'.');
    $configText = swapText($configText, "\n".$lineMatch[0][0]."\n", "\n\$".$settingName.' = '.$settingValue."\n"); }
  putText($configPath, $configText);
  return $configText; }

// Closes a server to visitors, as its administrator had, & sets what else is named. Each part begins with it, so one tells nothing of the part before.
function closeServer($configPath, $settingLines) {
  global $ownLines;
  return setSettings($configPath, array_merge($ownLines, $settingLines)); }

// Asks for the first page as a visitor who has signed in to nothing. Says whether they are asked to sign in, may upload, are refused or something else.
function visitorIsTold() {
  global $served, $applicationName, $entryPoint;
  list ($status, $headers, $page) = askServed($served, '/HRProprietary/'.$applicationName.'/'.$entryPoint);
  if (strpos($page, 'id=\'dropzone\'') !== FALSE) return 'upload';
  if (strpos($page, 'data-hrc2-page=\'signin\'') !== FALSE) return 'sign in';
  if (preg_match('/'.$applicationName.'-([0-9]+)/', $page, $numberMatch) === 1) return 'refused, '.$numberMatch[1];
  return $status.' '.substr(trim(strip_tags($page)), 0, 300); }

// Unpacks a release over a folder, as unzip does it as root: every file the release brings is written & is root's, whatever had its name before, &
// DATA, which visitors' files are in, stays the web server account's. Where there was no folder one is made, with DATA as -fp gives it.
function unpackOver($releaseTree, $folderPath) {
  global $webAccount;
  mustRun(array('mkdir', '-p', $folderPath));
  mustRun(array('cp', '-a', '--no-preserve=ownership', '--remove-destination', $releaseTree.'/.', $folderPath.'/'));
  mustRun(array('chown', $webAccount['uid'].':'.$webAccount['gid'], $folderPath.'/DATA'));
  mustRun(array('chmod', '0700', $folderPath.'/DATA'));
  clearstatcache();
  return $folderPath; }

// Moves a folder of this run's memory to another name in it, where nothing may be.
function moveFolder($fromPath, $toPath) {
  if (file_exists($toPath) or !rename(mustBeInstallFolder($fromPath), mustBeInstallFolder($toPath))) testStop($fromPath.' could not be moved to '.$toPath.'.');
  clearstatcache();
  return $toPath; }

// Moves what a folder holds aside, under a new name each time & on the filesystem it is on, so a run can begin again without it.
function putAside($folderPath) {
  global $movedAside;
  $movedAside++;
  return moveFolder($folderPath, (strpos($folderPath, '/DATA/') === 0 ? '/DATA' : '/var/www/html').'/put-aside-'.$movedAside); }

// Lays memory over a folder of this machine, holding a copy of what it held, for the rest of this run, so -fp can write there.
function layMemoryOver($folderPath) {
  global $workFolder;
  $copyPath = $workFolder.'/copy-of-'.basename($folderPath);
  mustRun(array('cp', '-a', $folderPath, $copyPath));
  mustRun(array('mount', '-t', 'tmpfs', '-o', 'mode=0755', 'tmpfs', $folderPath));
  mustRun(array('cp', '-a', $copyPath.'/.', $folderPath.'/'));
  return $folderPath; }

// Every file below a folder, with its bytes, its account & its mode, in one word each. Nothing is followed.
function holdings($folderPath) {
  $held = array();
  foreach (is_dir($folderPath) ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folderPath, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) : array() as $entryPath => $entry) $held[(string)$entryPath] = $entry->isLink() ? 'link to '.readlink((string)$entryPath) : ($entry->isDir() ? 'folder' : hash_file('sha256', (string)$entryPath)).' '.$entry->getOwner().' '.decoct($entry->getPerms() & 07777);
  ksort($held);
  return $held; }

// What a server holds that no install may change: its accounts, its users' files, its workflows & its secrets. A page a visitor asks for adds folders of its own.
function whatIsKept() {
  global $dataLocation;
  $kept = array();
  foreach (array('Accounts', 'Users', 'Workflows', 'Secrets') as $folderName) $kept = $kept + holdings($dataLocation.'/'.$folderName);
  foreach ((array)glob($dataLocation.'/*-secret.php') as $secretPath) $kept[$secretPath] = hash_file('sha256', $secretPath);
  return $kept; }

// The copies of a config.php an install kept in root's folder of the data location, by path, with their bytes.
function keptCopies() {
  global $dataLocation;
  $copies = array();
  foreach ((array)glob($dataLocation.'/Engine/config-*.php') as $copyPath) $copies[$copyPath] = (string)file_get_contents($copyPath);
  return $copies; }

// What an installation is, for a step that must leave it alone: every file of it, & which visitor may do what.
function installationNow() {
  global $installed, $backup;
  return array(holdings($installed), holdings($backup)); }

// The release's own config.php, & a list of the types of file it takes, which an administrator may shorten.
$releaseText = (string)file_get_contents($tree.'/Resources/config.php');
$releaseSettings = settingsOf($tree.'/Resources/config.php');
$listNames = array_keys(array_filter($releaseSettings, 'is_array'));
$listName = '';
foreach ($listNames as $candidateName) if ($listName === '' && count(array_intersect(array('zip', 'tar'), $releaseSettings[$candidateName])) === 2 && preg_match('/^\$'.$candidateName.' = array\(.*\);$/m', $releaseText) === 1) $listName = $candidateName;
if ($listName === '' or !isset($releaseSettings['EnableAuthentication'], $releaseSettings['AllowAnonymousVisitors'], $releaseSettings['AllowRegistration'], $releaseSettings['DeleteThreshold'])) testStop('The release has no list or no setting this suite can change.');

// The earlier release. Where no tree of one was named, it is the tree under test with a number of its own, another default for a list, a setting
// the release under test no longer has, & without one of the settings the release under test has, as a release that came before it would be.
$versionText = (string)file_get_contents($tree.'/Resources/versionInfo.php');
$entryText = (string)file_get_contents($tree.'/'.$entryPoint);
if (preg_match('/^\$Version = \'(v[0-9.]+(?:u?r)?)\';$/m', $versionText, $versionMatch) !== 1 or preg_match('/^\s*\$EngineApplicationVersion = \$([A-Za-z0-9_]+);$/m', $entryText, $holderMatch) !== 1
  or preg_match('/^\s*\$'.$holderMatch[1].' = \''.preg_quote($versionMatch[1], '/').'\';/m', $entryText, $numberMatch) !== 1) testStop('The application\'s version could not be read out of the tree.');
$introducedName = $retiredName = '';
$earlierIsMade = ($earlierTree === '');
mustRun(array('cp', '-a', $earlierIsMade ? $tree : $earlierTree, $workFolder.'/earlier'));
$earlierTree = $workFolder.'/earlier';
if ($earlierIsMade) {
  putText($earlierTree.'/Resources/versionInfo.php', swapText($versionText, '$Version = \''.$versionMatch[1].'\';', '$Version = \'v1.0.0\';'));
  putText($earlierTree.'/'.$entryPoint, swapText($entryText, $numberMatch[0], str_replace($versionMatch[1], 'v1.0.0', $numberMatch[0])));
  list ($introducedName, $retiredName) = array('WorkerReapInterval', 'SettingOnceKnown');
  foreach (array('/Resources/Engine/config-template.php', '/Resources/config.php') as $relativePath) {
    $earlierText = (string)file_get_contents($earlierTree.$relativePath);
    if (preg_match('/^\$'.$introducedName.' = .*;$/m', $earlierText, $lineMatch) !== 1) testStop('The release has no setting this suite can take out of an earlier one.');
    putText($earlierTree.$relativePath, swapText($earlierText, "\n".$lineMatch[0]."\n", "\n\$".$retiredName." = 'once';\n")); } }
// Nothing of the earlier release reads the setting it lacks while this suite runs it, because it starts no worker.
$earlierSettings = settingsOf($earlierTree.'/Resources/config.php');
// The web server account runs the earlier release in place, so its template & its config.php must be read there as any release's are.
mustRun(array('chmod', '-R', 'u=rwX,go=rX', $earlierTree));


// Part 1. A server with no installation gets the release's own config.php.
unpackOver($tree, $hosted);
list ($status, $said) = application($hosted, array('-fp'));
check('1.1 a release installed where there is no installation has its own config.php installed, byte for byte', $status === 0 && (string)@file_get_contents($configFile) === $releaseText && !phpComplained($said), substr($said, -1500));
check('1.2 & says nothing of settings it kept or of a config.php it put aside, because there was neither', strpos($said, "\n  Settings  ") === FALSE && strpos($said, 'Put aside') === FALSE && keptCopies() === array() && !is_dir($backup), $said);
// A page is drawn from the files as they are, because PHP is told to keep no compiled copy of them.
$served = startServing($webAccount, array('opcache.enable' => '0'));
check('1.3 & serves a visitor as it ships', visitorIsTold() === ($releaseSettings['EnableAuthentication'] && !$releaseSettings['AllowAnonymousVisitors'] ? 'sign in' : 'upload'), visitorIsTold());
putAside($dataLocation);
putAside($hosted);


// Part 2. The earlier release, installed as an administrator installs it, who then closes the server to visitors & changes what else they like.
unpackOver($earlierTree, $hosted);
list ($status, $said) = application($hosted, array('-fp'));
if ($status !== 0 or !is_file($configFile)) testStop('The earlier release could not be installed. '.substr($said, -1500));
$ownLines = array('EnableAuthentication' => 'TRUE; // Ours. Nobody comes in without an account.', 'AllowAnonymousVisitors' => 'FALSE;', 'AllowRegistration' => 'FALSE;', 'DeleteThreshold' => '45;', $listName => 'array(\'zip\', \'tar\');');
$ownText = setSettings($configFile, $ownLines);
$ownSettings = settingsOf($configFile);
list ($status, $said) = application($installed, array('--account', '--add', 'grimes', 'admin@example.org'));
if ($status !== 0) testStop('An account could not be added. '.substr($said, -1500));
mustRun(array('install', '-d', '-o', (string)$webAccount['uid'], '-g', (string)$webAccount['gid'], '-m', '0700', $dataLocation.'/Users/a-user'));
mustRun(array('install', '-o', (string)$webAccount['uid'], '-g', (string)$webAccount['gid'], '-m', '0600', $tree.'/LICENSE', $dataLocation.'/Users/a-user/their-file.txt'));
mustRun(array('install', '-m', '0644', $tree.'/LICENSE', $dataLocation.'/Workflows/a-workflow.yaml'));
application($installed, array('-fp'));
$keptBefore = whatIsKept();
check('2.1 an earlier release is installed & its administrator closed it to visitors', visitorIsTold() === 'sign in' && $ownSettings['EnableAuthentication'] === TRUE && $ownSettings['AllowAnonymousVisitors'] === FALSE && $ownSettings['AllowRegistration'] === FALSE
  && $ownSettings['DeleteThreshold'] === 45 && $ownSettings[$listName] === array('zip', 'tar') && count($keptBefore) > 6, visitorIsTold().' '.json_encode(array_keys($keptBefore)));


// Part 3. The release under test, unpacked over the folder the web server serves & not installed yet. What it serves meanwhile is no more open.
unpackOver($tree, $hosted);
$toldNow = visitorIsTold();
check('3.1 a release unpacked over the server asks a visitor to sign in before it is installed, as the server did', $toldNow === 'sign in', $toldNow);
list ($status, $said) = application($hosted, array('-v'));
list ($webStatus, $webSaid) = application($hosted, array('-v'), TRUE);
check('3.2 -v says it is not installed & whose settings it runs with, to root & to the web server account', strpos($said, 'not moved, runs from '.$hosted) !== FALSE && preg_match('/^  Settings +OK, the installation\'s, in '.preg_quote($configFile, '/').'$/m', $said) === 1
  && preg_match('/^  Settings +OK, the installation\'s, in '.preg_quote($configFile, '/').'$/m', $webSaid) === 1 && !phpComplained($said.$webSaid), substr($said, 0, 3000));
list ($status, $said) = application($hosted, array('--config', '--repair', '-y'));
check('3.3 --config run there works on the release\'s own config.php, & says the settings in force are the installation\'s, which installing it keeps', $status === 0 && (string)file_get_contents($configFile) === $ownText
  && strpos($said, 'File      '.$hosted.'/Resources/config.php') !== FALSE && strpos($said, 'The settings in force are in '.$configFile.', & installing it keeps those.') !== FALSE, $said);


// Part 4. The release is installed. Every setting is kept as an update keeps it.
$expectedSettings = array_intersect_key($ownSettings, $releaseSettings) + $releaseSettings;
$putBackNames = array();
foreach ($listNames as $settingName) if (array_key_exists($settingName, $ownSettings) && $ownSettings[$settingName] !== $releaseSettings[$settingName]) {
  $putBackNames[] = $settingName;
  $expectedSettings[$settingName] = $releaseSettings[$settingName]; }
list ($status, $installSaid) = application($hosted, array('-fp'));
$newSettings = settingsOf($configFile);
check('4.1 -fp installs it, & every setting is kept as -u keeps it, one the release introduces is at its default & one it no longer has is gone', $status === 0 && settingsThatDiffer($newSettings, $expectedSettings) === array() && !phpComplained($installSaid)
  && strpos((string)file_get_contents($installed.'/Resources/versionInfo.php'), '\''.$versionMatch[1].'\'') !== FALSE, json_encode(settingsThatDiffer($newSettings, $expectedSettings)).' '.substr($installSaid, -2500));
check('4.2 authentication is on, & registration & anonymous visits are off', $newSettings['EnableAuthentication'] === TRUE && $newSettings['AllowAnonymousVisitors'] === FALSE && $newSettings['AllowRegistration'] === FALSE, json_encode(array_intersect_key($newSettings, $ownLines)));
$toldNow = visitorIsTold();
check('4.3 & a visitor is asked to sign in', $toldNow === 'sign in', $toldNow);
check('4.4 it says the settings were kept, & names each list it put back & no other', preg_match('/^  Settings +Kept\. ([0-9]+) of them/m', $installSaid) === 1
  && (preg_match('/^  Put back +.* (\$\S+(?:, \$\S+)*)$/m', $installSaid, $lineMatch) === 1 ? $lineMatch[1] : '') === '$'.implode(', $', $putBackNames), json_encode($putBackNames).' '.$installSaid);
if ($introducedName !== '') check('4.5 & names the setting it introduces & the one it no longer has', preg_match('/^  Added +.* \$'.$introducedName.'$/m', $installSaid) === 1 && preg_match('/^  Dropped +.* \$'.$retiredName.'$/m', $installSaid) === 1, $installSaid);
check('4.6 the accounts, a user\'s file, a workflow & the secrets are as they were, to the byte, the account & the mode', array_diff_assoc($keptBefore, whatIsKept()) === array(), json_encode(array_diff_assoc($keptBefore, whatIsKept())));
check('4.7 what the administrator had is kept whole with the installation it replaced', (string)@file_get_contents($backup.'/Resources/config.php') === $ownText, $installSaid);
check('4.8 & the release\'s own config.php is not left where the web server serves, nor called one to be moved', !file_exists($hosted.'/Resources/config.php') && strpos($installSaid, $hosted.'/Resources/config.php') === FALSE, $installSaid);
$configStatus = stat($configFile);
check('4.9 config.php is root\'s & 0644', $configStatus['uid'] === 0 && ($configStatus['mode'] & 07777) === 0644, decoct($configStatus['mode']));


// Part 5. The release that is installed, installed again, as a container is each time it is replaced by one of the same image.
$ownText = closeServer($configFile, array($listName => 'array(\'zip\', \'tar\'); // Ours, again.', 'DeleteThreshold' => '46;'));
unpackOver($tree, $hosted);
list ($status, $said) = application($hosted, array('-fp'));
check('5.1 config.php is the same file afterwards, byte for byte, with its lists & its comments, because an update to that release would change nothing', $status === 0 && (string)file_get_contents($configFile) === $ownText && preg_match('/^  Settings +config\.php was kept as it was\.$/m', $said) === 1
  && strpos($said, 'Put back') === FALSE && !phpComplained($said), $said);
check('5.2 & the server is as it was', visitorIsTold() === 'sign in' && array_diff_assoc($keptBefore, whatIsKept()) === array(), visitorIsTold().' '.json_encode(array_diff_assoc($keptBefore, whatIsKept())));
$copiesNow = keptCopies();
unpackOver($tree, $hosted);
list ($status, $said) = application($hosted, array('-fp'));
unpackOver($tree, $hosted);
list ($againStatus, $againSaid) = application($hosted, array('-fp'));
check('5.3 & however often it is done, nothing more is put aside once nothing changes', $status === 0 && $againStatus === 0 && (string)file_get_contents($configFile) === $ownText && count(keptCopies()) - count($copiesNow) <= 1 && strpos($againSaid, 'Put aside') === FALSE, json_encode(array_keys(keptCopies())));


// Part 6. The administrator's config.php as an earlier release's install left it: in the backup alone, with that release's defaults in its place.
$lostText = closeServer($configFile, array('DeleteThreshold' => '47;'));
putText($backup.'/Resources/config.php', $lostText);
putText($configFile, $releaseText);
$copiesBefore = keptCopies();
unpackOver($tree, $hosted);
list ($status, $said) = application($hosted, array('-fp'));
$newCopies = array_diff_key(keptCopies(), $copiesBefore);
$copyPath = (string)key($newCopies);
check('6.1 the config.php an earlier install put aside is kept in the data location, whole, before the backup that held it is replaced', $status === 0 && count($newCopies) === 1 && current($newCopies) === $lostText, json_encode(array_keys($newCopies)).' '.$said);
$copyStatus = ($copyPath !== '') ? stat($copyPath) : array('uid' => -1, 'mode' => 0);
check('6.2 as root\'s, which nobody else may read', $copyStatus['uid'] === 0 && ($copyStatus['mode'] & 07777) === 0600 && (fileperms(dirname((string)$copyPath === '' ? '/' : $copyPath)) & 077) === 0, decoct($copyStatus['mode']));
check('6.3 & the install names it, & each setting it holds otherwise than the one in use', $copyPath !== '' && strpos($said, $copyPath) !== FALSE && strpos($said, '$EnableAuthentication') !== FALSE && strpos($said, '$DeleteThreshold') !== FALSE && strpos($said, '$'.$listName) !== FALSE, $said);
unpackOver($tree, $hosted);
list ($status, $said) = application($hosted, array('-fp'));
check('6.4 & it stays there, once, through the next install', $status === 0 && $copyPath !== '' && (string)@file_get_contents($copyPath) === $lostText && count(array_keys(keptCopies(), $lostText, TRUE)) === 1, json_encode(array_keys(keptCopies())));
// Put back as the install says, it is the server's again.
putText($configFile, $copyPath === '' ? $lostText : (string)file_get_contents($copyPath));
application($installed, array('--config', '--repair', '-y'));
list ($status, $said) = application($installed, array('-fp'));
check('6.5 put back as the install says to, it is the server\'s again', $status === 0 && $copyPath !== '' && settingsThatDiffer(settingsOf($configFile), settingsOf($copyPath)) === array() && visitorIsTold() === 'sign in' && (fileperms($configFile) & 07777) === 0644, visitorIsTold().' '.$said);


// Part 7. Settings that cannot be read or kept, & a release that cannot be installed. None of them opens the server, & none changes the installation.
$ownText = closeServer($configFile, array('DeleteThreshold' => '47;'));
unpackOver($tree, $hosted);
putText($configFile, swapText($ownText, "\$DeleteThreshold = 47;", "\$DeleteThreshold = ;"));
$beforeNow = installationNow();
$toldNow = visitorIsTold();
list ($status, $said) = application($hosted, array('-fp'));
check('7.1 a release over an installation whose config.php PHP cannot run serves nobody', $toldNow === 'refused, 28011', $toldNow);
check('7.2 & is not installed, which is said with the reason, & nothing is changed', $status !== 0 && strpos($said, 'NOT DONE') !== FALSE && strpos($said, 'PHP could not run '.$configFile) !== FALSE && installationNow() === $beforeNow, $said);
putText($configFile, $ownText);
unpackOver($tree, $hosted);
mustRun(array('chown', (string)$webAccount['uid'], $configFile));
$beforeNow = installationNow();
list ($status, $said) = application($hosted, array('-fp'));
check('7.3 a config.php another account could have changed is not run by root, & the release is not installed', $status !== 0 && strpos($said, 'NOT DONE') !== FALSE && strpos($said, 'so root did not run it') !== FALSE && installationNow() === $beforeNow, $said);
check('7.4 & a visitor is asked to sign in meanwhile, because the web server reads it as it did', visitorIsTold() === 'sign in', visitorIsTold());
putText($configFile, swapText($ownText, "\$AllowRegistration = FALSE;", "if (TRUE) { \$AllowRegistration = FALSE; }"));
mustRun(array('chown', '0', $configFile));
unpackOver($tree, $hosted);
$inBranch = settingsOf($configFile);
putText($installed.'/Resources/versionInfo.php', swapText($versionText, '$Version = \''.$versionMatch[1].'\';', '$Version = \'v1.0.0\';'));
$beforeNow = installationNow();
list ($status, $said) = application($hosted, array('-fp'));
check('7.5 a config.php that closes the server in a way a merge cannot carry is not merged into a release that would then be open, & the setting is named', $inBranch['AllowRegistration'] === FALSE && $status !== 0 && strpos($said, 'NOT DONE') !== FALSE && strpos($said, '$AllowRegistration') !== FALSE && installationNow() === $beforeNow, $said);
putText($configFile, $ownText);
unpackOver($tree, $hosted);
mustRun(array('cp', $installed.'/'.$entryPoint, $installed.'/UI/ours-cli.php'));
$beforeNow = installationNow();
list ($status, $said) = application($hosted, array('-fp'));
check('7.6 a release that lacks a file of the installation\'s is not installed, & says whose settings it runs with until it is', $status !== 0 && strpos($said, 'NOT DONE') !== FALSE && strpos($said, 'UI/ours-cli.php') !== FALSE && strpos($said, 'with the settings in '.$configFile) !== FALSE && installationNow() === $beforeNow, $said);
check('7.7 & a visitor is asked to sign in while it does', visitorIsTold() === 'sign in', visitorIsTold());
moveFolder($installed.'/UI/ours-cli.php', '/DATA/ours-cli.php');
putText($configFile, $ownText);
setSettings($hosted.'/Resources/config.php', array('DeleteThreshold' => '99;'));
list ($status, $said) = application($hosted, array('-fp'));
check('7.8 a release whose own config.php was changed before it was installed has it named as not used, & the installation\'s settings are kept', $status === 0 && preg_match('/^  Not used +'.preg_quote($hosted.'/Resources/config.php', '/').' /m', $said) === 1 && field(settingsOf($configFile), 'DeleteThreshold') === 47
  && field(settingsOf($configFile), 'EnableAuthentication') === TRUE && is_file($hosted.'/Resources/config.php'), $said);
putAside($hosted);


// Part 8. An install that was stopped after the installation was moved aside & before another was put in its place.
foreach (array('8.1' => $backup, '8.2' => $installed.'.old') as $partNumber => $waitingPath) {
  $ownText = closeServer($configFile, array($listName => 'array(\'zip\', \'tar\'); // Ours, since Part '.$partNumber.'.'));
  if (file_exists($waitingPath)) putAside($waitingPath);
  if ($partNumber === '8.2' && file_exists($backup)) putAside($backup);
  moveFolder($installed, $waitingPath);
  mustRun(array('chmod', $waitingPath === $backup ? '0700' : '0755', $waitingPath));
  if (is_dir($hosted)) putAside($hosted);
  unpackOver($tree, $hosted);
  $toldNow = visitorIsTold();
  list ($status, $said) = application($hosted, array('-fp'));
  check($partNumber.' an installation an install left in '.basename($waitingPath).' keeps the server closed, & the next install takes its settings from there', $toldNow === ($waitingPath === $backup ? 'refused, 28011' : 'sign in') && $status === 0 && (string)@file_get_contents($configFile) === $ownText && visitorIsTold() === 'sign in',
    $toldNow.' '.visitorIsTold().' '.$said); }


// Part 9. An administrator who moved the data location. The release's own config.php names the default one, where there may be nothing or the copy left behind.
// Apache's own configuration says which data location a server uses once a release has taken the loader's place, so -fp must be able to write it here.
$apacheIsHere = (is_dir('/etc/apache2/conf-available') && is_dir('/etc/apache2/conf-enabled'));
if ($apacheIsHere) foreach (array('/etc/apache2/conf-available', '/etc/apache2/conf-enabled') as $apacheFolder) layMemoryOver($apacheFolder);
$movedLocation = mustBeInstallFolder('/DATA/elsewhere');
$movedConfig = $movedLocation.'/Application/Resources/config.php';
closeServer($configFile, array('ConvertLoc' => '\''.$movedLocation.'\';'));
list ($status, $said) = application($installed, array('-fp'));
check('9.1 an installation whose own config.php names a new data location moves there with its settings, as it did', $status === 0 && is_file($movedConfig) && field(settingsOf($movedConfig), 'EnableAuthentication') === TRUE && visitorIsTold() === 'sign in', visitorIsTold().' '.$said);
$movedText = setSettings($movedConfig, array('DeleteThreshold' => '48;'));
setSettings($configFile, array('EnableAuthentication' => 'FALSE;', 'AllowAnonymousVisitors' => 'TRUE;'));
list ($status, $said) = application($installed, array('-fp'));
check('9.2 the copy left behind, whose settings are not the server\'s any more, keeps the server\'s where root runs its -fp', $status === 0 && (string)file_get_contents($movedConfig) === $movedText && visitorIsTold() === 'sign in', visitorIsTold().' '.$said);
putAside($hosted);
unpackOver($tree, $hosted);
$toldNow = visitorIsTold();
if ($apacheIsHere) check('9.3 a release unpacked over that server runs with the settings of the installation it served, & not of the copy left behind', $toldNow === 'sign in', $toldNow);
else print('NOTE  This machine has no Apache, whose configuration names the installation a server uses, so 9.3 was not asked.'.PHP_EOL);
closeServer($movedConfig, array('DeleteThreshold' => '48;'));
putAside($dataLocation);
$elsewhere = unpackOver($tree, $workFolder.'/unpacked');
putAside($hosted);
application($movedLocation.'/Application', array('-fp'));
$movedText = (string)file_get_contents($movedConfig);
$beforeNow = holdings($movedLocation.'/Application');
$hostedBefore = holdings($hosted);
list ($status, $said) = application($elsewhere, array('-fp'));
check('9.4 a release unpacked elsewhere, whose config.php names another data location than the server\'s, takes neither its place nor its page, & says what to set', $status !== 0 && strpos($said, 'NOT DONE') !== FALSE && strpos($said, 'served from the installation at '.$movedLocation.'/Application') !== FALSE
  && strpos($said, '--Data Storage Directory--') !== FALSE && !is_dir($installed) && holdings($movedLocation.'/Application') === $beforeNow && holdings($hosted) === $hostedBefore && visitorIsTold() === 'sign in', visitorIsTold().' '.$said);
setSettings($elsewhere.'/Resources/config.php', array('ConvertLoc' => '\''.$movedLocation.'\';'));
list ($status, $said) = application($elsewhere, array('-fp'));
check('9.5 & once it is set, it is installed there with the server\'s settings', $status === 0 && (string)file_get_contents($movedConfig) === $movedText && visitorIsTold() === 'sign in', visitorIsTold().' '.$said);


// Part 10. A container whose administrator mounted a config.php over the image's. A mount in here stands in for Docker's, & the mark Podman leaves in each of its
// containers says that this is one. The volume holds settings its administrator chose as well, inside the container.
putAside($hosted);
putAside($movedLocation);
if (is_dir($dataLocation)) putAside($dataLocation);
putText('/run/.containerenv', '');
unpackOver($tree, $hosted);
application($hosted, array('-fp'));
$volumeText = closeServer($configFile, array('DeleteThreshold' => '44;'));
putAside($hosted);
$hostConfig = $workFolder.'/config-on-the-host.php';
$mountedConfig = $hosted.'/Resources/config.php';
putText($hostConfig, $releaseText);
$hostText = closeServer($hostConfig, array('DeleteThreshold' => '41;'));
unpackOver($tree, $hosted);
mustRun(array('mount', '--bind', $hostConfig, $mountedConfig));
list ($status, $said) = application($hosted, array('-v'));
check('10.1 a container made anew runs with the config.php its administrator changed & mounted, before it installs anything, & -v says so', visitorIsTold() === 'sign in' && preg_match('/^  Settings +OK, mounted over the image\'s at '.preg_quote($mountedConfig, '/').'$/m', $said) === 1, visitorIsTold().' '.implode(' | ', preg_grep('/^  (Settings|Installation) /m', explode("\n", $said))));
list ($status, $said) = application($hosted, array('-fp'));
$copies = array_keys(keptCopies(), $volumeText, TRUE);
check('10.2 & it is installed with it, byte for byte', $status === 0 && (string)file_get_contents($configFile) === $hostText && visitorIsTold() === 'sign in' && !phpComplained($said), $said);
check('10.3 & what the volume held is kept in the data location, & is named with each setting it holds otherwise', count($copies) === 1 && strpos($said, (string)field($copies, 0)) !== FALSE && preg_match('/It sets 1 setting\(s\) otherwise than the one in use\. \$DeleteThreshold\./', $said) === 1, json_encode($copies).' '.$said);
$hostText = setSettings($hostConfig, array('DeleteThreshold' => '43;'));
list ($status, $said) = application($hosted, array('-fp'));
check('10.4 edited on the host, it is used once the container is started again, & the start says so', $status === 0 && (string)file_get_contents($configFile) === $hostText && preg_match('/^  Settings +config\.php is the one mounted at '.preg_quote($mountedConfig, '/').', /m', $said) === 1 && !phpComplained($said), $said);
$copiesNow = keptCopies();
list ($status, $said) = application($hosted, array('-fp'));
check('10.5 & a start after which nothing was edited changes nothing, says nothing of it & puts nothing aside', $status === 0 && (string)file_get_contents($configFile) === $hostText && strpos($said, $mountedConfig) === FALSE && keptCopies() === $copiesNow, $said);
$ownText = setSettings($configFile, array('DeleteThreshold' => '50;'));
list ($status, $said) = application($hosted, array('-fp'));
check('10.6 what is changed in the container stays while the file on the host does', $status === 0 && (string)file_get_contents($configFile) === $ownText, $said);
putText($hostConfig, "<?php\n\$DeleteThreshold = ;\n");
list ($status, $said) = application($hosted, array('-fp'));
check('10.7 one PHP cannot load is not taken. The settings stay, & the start says why & does not pass for a good one', $status !== 0 && (string)file_get_contents($configFile) === $ownText && preg_match('/^  Not used +'.preg_quote($mountedConfig, '/').' .*PHP could not/m', $said) === 1 && visitorIsTold() === 'sign in', $said);
// The next container is given one that sets only what the image ships, with a comment of its administrator's.
mustRun(array('umount', $mountedConfig));
putAside($hosted);
unpackOver($tree, $hosted);
putText($hostConfig, swapText($releaseText, "\n\$DeleteThreshold = ", "\n// A note of ours.\n\$DeleteThreshold = "));
mustRun(array('mount', '--bind', $hostConfig, $mountedConfig));
$toldNow = visitorIsTold();
list ($status, $said) = application($hosted, array('-fp'));
check('10.8 one that sets only what the image ships is never put over a volume\'s, whatever its comments say, & lets nobody in meanwhile', $toldNow === 'sign in' && $status === 0 && (string)file_get_contents($configFile) === $ownText && visitorIsTold() === 'sign in' && strpos($said, 'Not used') === FALSE, $toldNow.' '.$said);
mustRun(array('umount', $mountedConfig));
$raised = stopServing($served);
check('10.9 & PHP raised nothing of its own while any of it was served', $raised === '', $raised);

finish('test_reinstall');
