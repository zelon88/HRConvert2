<?php
// HRProprietary Engine v5.1.8ur. The suite of an update itself, -u, from v5.1.8. It installs the application, has an administrator change its
// settings, & updates it to releases made for the run, one that brings a config.php & ones that bring none. Purple_Team NCR-0042.
//
//   bash Documentation/Build/Tests/assemble-example.sh /path/to/a/new/folder
//   cd /path/to/a/new/folder
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_updater-cli.php
// Run it from the root of the assembled application, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//
// Until v5.1.8 an update stopped at a release that brings no config.php, as HRCloud3's bring none, so that unpacking one over an installation
// keeps the settings there. test_update-cli.php holds what a merge keeps, setting by setting. This one walks -u from end to end.
// Each release is the tree under test with a number of its own, packed as GitHub packs one: a folder of its own, with the modes 0664 & 0775.
// One needs a setting the installation has never had. The network is the one thing made up: a curl of this suite's, found first on the PATH,
// answers for GitHub & keeps each address it was asked for. The commands are the application's own, & what config.php sets is PHP's answer.
//
// Part 6, from HRConvert2 v4.5.1, is the config.php an earlier install put aside, which an update keeps before it replaces the backup that holds it.
//
// It removes nothing itself. What an update removes, & the installation, are memory that is gone when the contained run ends.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & updates it, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
requireContainment();
$contractText = (string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php');
if (preg_match('/^\$EngineApplicationName = \'([A-Za-z0-9]+)\';$/m', $contractText, $nameMatch) !== 1) testStop($tree.' holds no contract that names its application.');
$applicationName = $nameMatch[1];
$entryPoint = testEntryPoint($tree);
$hosted = mustBeInstallFolder('/var/www/html/HRProprietary/'.$applicationName);
$installed = mustBeInstallFolder('/DATA/'.$applicationName.'/Application');
$configFile = $installed.'/Resources/config.php';
$workFolder = makeFolder(scratchPath('updater'), 0755);
$stubFolder = makeFolder($workFolder.'/bin', 0755);
$askedFile = writeScratchFile($workFolder.'/asked.txt', '', 0644);
writeScratchFile($stubFolder.'/curl', '#!/bin/sh
out=; previous=; last=
for word in "$@"; do if [ "$previous" = "-o" ]; then out="$word"; fi; previous="$word"; last="$word"; done
echo "$last" >> "$UPDATER_ASKED"
case "$last" in
  https://api.github.com/*) printf "{\"tag_name\": \"%s\"}\n" "$UPDATER_TAG";;
  *) cat "$UPDATER_PACKAGE" > "$out";;
esac
', 0755);

// Runs the application's entry point in the folder named, as root, with this suite's curl first on the PATH & what it is to answer.
function application($folderPath, $arguments, $tagName = '', $packagePath = '') {
  global $entryPoint, $stubFolder, $askedFile;
  if (!chdir($folderPath)) testStop($folderPath.' could not be entered.');
  return runCommand(array_merge(array('env', 'PATH='.$stubFolder.':'.getenv('PATH'), 'UPDATER_ASKED='.$askedFile, 'UPDATER_TAG='.$tagName, 'UPDATER_PACKAGE='.$packagePath, PHP_BINARY, $entryPoint), $arguments)); }

// Says whether PHP itself raised anything while a command ran, which no command of the Engine's should ever print.
function phpComplained($said) {
  return preg_match('/^(PHP )?(Fatal error|Warning|Notice|Deprecated|Parse error): /m', $said) === 1; }

// Asks PHP what a configuration sets, in a process of its own that loads it as the application does. Gives back each setting by name.
function settingsOf($configPath) {
  list ($readStatus, $said) = runCommand(array(PHP_BINARY, '-r', '(function ($settingsFile) { $CoreLoaded = TRUE; require $settingsFile; unset($settingsFile, $CoreLoaded); echo json_encode(get_defined_vars()); })($argv[1]);', $configPath));
  $settings = ($readStatus === 0 ? json_decode($said, TRUE) : NULL);
  return is_array($settings) ? $settings : array('unread' => $said); }

// Puts one piece of a text in another's place, where it is there once, or stops the suite.
function swapText($text, $oldPiece, $newPiece) {
  if (substr_count($text, $oldPiece) !== 1) testStop('A piece this suite changes is there '.substr_count($text, $oldPiece).' times, not once: '.$oldPiece);
  return str_replace($oldPiece, $newPiece, $text); }

// Changes a file of a release while it is made.
function changeFile($filePath, $oldPiece, $newPiece) {
  return writeScratchFile($filePath, swapText((string)file_get_contents($filePath), $oldPiece, $newPiece), 0644); }

// Runs a command that must succeed for the suite to go on.
function mustRun($commandParts) {
  list ($status, $said) = runCommand($commandParts);
  if ($status !== 0) testStop(implode(' ', $commandParts).' ended with '.$status.'. '.$said);
  return $said; }

// What a release holds that says which it is: its number, in versionInfo.php & in the entry point, & the settings it needs.
$versionText = (string)file_get_contents($tree.'/Resources/versionInfo.php');
$entryText = (string)file_get_contents($tree.'/'.$entryPoint);
if (preg_match('/^\$Version = \'(v[0-9.]+(?:u?r)?)\';$/m', $versionText, $versionMatch) !== 1 or preg_match('/^\s*\$EngineApplicationVersion = \$([A-Za-z0-9_]+);$/m', $entryText, $holderMatch) !== 1
  or preg_match('/^\s*\$'.$holderMatch[1].' = \''.preg_quote($versionMatch[1], '/').'\';/m', $entryText, $numberMatch) !== 1) testStop('The application\'s version could not be read out of the tree.');
if (preg_match('/^\s*\$RequiredConfigVersion = \'(v[0-9.]+)\';/m', $entryText, $requiredMatch) !== 1) testStop('The configuration version the application requires could not be read out of the tree.');

// Makes a release of the tree, packed as GitHub packs one. A release may need a setting nobody has had, which its utility may know of or not,
// may bring a config.php, or may bring a link in its place. Gives back the package's path.
function makeRelease($releaseVersion, $setsNeeded, $brings) {
  global $tree, $workFolder, $applicationName, $entryPoint, $numberMatch, $versionMatch, $requiredMatch;
  $releaseFolder = $workFolder.'/release-'.$releaseVersion.'/'.$applicationName.'-'.ltrim($releaseVersion, 'v');
  makeFolder(dirname($releaseFolder), 0755);
  mustRun(array('cp', '-a', $tree, $releaseFolder));
  // An application may ship a config.php in its tree, as HRConvert2 does, so a release that is to bring none has it moved out of the way.
  if ($brings !== 'a config.php' && is_file($releaseFolder.'/Resources/config.php')
    && !rename(mustBeScratch($releaseFolder.'/Resources/config.php'), mustBeScratch(dirname($releaseFolder).'/config-set-aside.php'))) testStop('A release\'s own config.php could not be set aside.');
  changeFile($releaseFolder.'/Resources/versionInfo.php', '$Version = \''.$versionMatch[1].'\';', '$Version = \''.$releaseVersion.'\';');
  changeFile($releaseFolder.'/'.$entryPoint, $numberMatch[0], str_replace($versionMatch[1], $releaseVersion, $numberMatch[0]));
  if ($setsNeeded !== '') {
    $templateFile = $releaseFolder.'/Resources/Engine/config-template.php';
    if (preg_match('/^\$WorkerReapInterval = [0-9]+;$/m', (string)file_get_contents($templateFile), $reapMatch) !== 1) testStop('The Engine\'s template has no setting this suite can add one beside.');
    // A setting its utility knows is one the first release brought, & one it does not is another, so no installation has that one.
    $neededName = ($setsNeeded === 'known') ? 'SettingOfThisSuite' : 'SettingNobodyKnows';
    changeFile($templateFile, $reapMatch[0], $reapMatch[0]."\n// /  --".$neededName."--\n\$".$neededName." = 7;");
    if ($setsNeeded === 'known') changeFile($releaseFolder.'/Resources/Engine/engine.php', "      'WorkerReapInterval' => array('Type' => 'int',", "      'SettingOfThisSuite' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Setting Of This Suite\\'s'),\n      'WorkerReapInterval' => array('Type' => 'int',");
    changeFile($releaseFolder.'/'.$entryPoint, $requiredMatch[0], str_replace($requiredMatch[1], 'v99.0.0', $requiredMatch[0]));
    changeFile($releaseFolder.'/Resources/Contract/config-template.php', '$ConfigVersion = \''.$requiredMatch[1].'\';', '$ConfigVersion = \'v99.0.0\';'); }
  if ($brings === 'a config.php') {
    list ($status, $said) = runCommand(array(PHP_BINARY, $releaseFolder.'/'.$entryPoint, '--config', '--repair', '-y'));
    if (!is_file($releaseFolder.'/Resources/config.php')) testStop('A release could not be given a config.php. '.$said); }
  if ($brings === 'a link' && !symlink('/etc/hostname', mustBeScratch($releaseFolder.'/Resources/config.php'))) testStop('A link could not be made.');
  mustRun(array('chmod', '-R', 'u=rwX,g=rwX,o=rX', $releaseFolder));
  mustRun(array('tar', '-czf', $releaseFolder.'.tar.gz', '-C', dirname($releaseFolder), basename($releaseFolder)));
  return $releaseFolder.'.tar.gz'; }

// Empties the list of addresses asked for & gives back what it held.
function askedFor() {
  global $askedFile;
  $askedAddresses = array_values(array_filter(explode("\n", (string)file_get_contents($askedFile))));
  writeScratchFile($askedFile, '', 0644);
  return $askedAddresses; }

// What an installation is that an update must not change where it stops: its config.php, whole, & which release answers.
function installationNow() {
  global $installed, $configFile, $applicationName;
  clearstatcache();
  list ($status, $said) = application($installed, array('-v'));
  return array((string)@file_get_contents($configFile), $status === 0 && preg_match('/^'.$applicationName.' ([0-9.]+(?:u?r)?)$/m', $said, $sayMatch) === 1 ? $sayMatch[1] : 'exit '.$status.' '.substr($said, 0, 300)); }


// Part 1. The application, installed as an administrator installs it, & the settings they then change.
mustRun(array('mkdir', '-p', $hosted));
mustRun(array('cp', '-a', $tree.'/.', $hosted.'/'));
application($hosted, array('--config', '--repair', '-y'));
list ($status, $said) = application($hosted, array('-fp'));
check('1.1 the application is installed in its data location, & answers there', is_file($installed.'/'.$entryPoint) && is_file($configFile) && installationNow()[1] === ltrim($versionMatch[1], 'v') && !phpComplained($said), substr($said, -1200));
$ownText = (string)file_get_contents($configFile);
$ownText = swapText($ownText, "\$EnableAutoUpdates = FALSE;", "\$EnableAutoUpdates = TRUE; // Ours, since the move.");
$ownText = preg_replace('/^\$UpdateSourceRepository = \'[^\']*\';$/m', '$UpdateSourceRepository = \'made-up/application\';', $ownText);
$ownText = swapText($ownText, '$DeleteThreshold = 60;', '$DeleteThreshold = 45;');
$ownText = swapText($ownText, "\$MaximumPerConversionResources = array(\n", "\$MaximumPerConversionResources = array(\n  'Ours'     => '70,700', // A type of our own.\n");
$ownText = rtrim($ownText)."\n// Added by the administrator.\n\$SettingOfOurs = array('kept', 'whole');\n";
if (file_put_contents($configFile, $ownText) !== strlen($ownText)) testStop('config.php could not be written.');
$ownSettings = settingsOf($configFile);
check('1.2 & runs with the settings an administrator changed, in arrays, beside comments & of their own', installationNow() === array($ownText, ltrim($versionMatch[1], 'v')) && field($ownSettings, 'DeleteThreshold') === 45 && field($ownSettings, 'SettingOfOurs') === array('kept', 'whole')
  && field(field($ownSettings, 'MaximumPerConversionResources'), 'Ours') === '70,700', json_encode($ownSettings));


// Part 2. An update to the newest release, which brings no config.php & needs a setting the installation has never had.
$newestRelease = makeRelease('v99.9.8', 'known', 'nothing');
askedFor();
list ($status, $said) = application($installed, array('-u'), 'v99.9.8', $newestRelease);
$askedAddresses = askedFor();
check('2.1 -u installs it', $status === 0 && strpos($said, 'Keeping configuration ...') !== FALSE && strpos($said, 'Updated to v99.9.8.') !== FALSE && installationNow()[1] === '99.9.8' && !phpComplained($said), $said);
check('2.2 & asked for the newest release\'s name & that release\'s package, & for nothing else', $askedAddresses === array('https://api.github.com/repos/made-up/application/releases/latest', 'https://github.com/made-up/application/archive/refs/tags/v99.9.8.tar.gz'), json_encode($askedAddresses));
$newText = (string)file_get_contents($configFile);
$newSettings = settingsOf($configFile);
$expectedSettings = array_merge($ownSettings, array('ConfigVersion' => 'v99.0.0', 'SettingOfThisSuite' => 7));
ksort($newSettings);
ksort($expectedSettings);
check('2.3 every setting is as the administrator had it, arrays & their own among them, & the one the release needs is there at its default', $newSettings === $expectedSettings, json_encode(array_diff_key($newSettings, $ownSettings)));
$ownStamp = '$ConfigVersion = \''.$requiredMatch[1].'\';';
$ownPieces = explode($ownStamp, $ownText);
check('2.4 every line they wrote is there as they wrote it, comments & all', count($ownPieces) === 2 && strpos($newText, $ownPieces[0]) === 0 && strpos($newText, substr($ownPieces[1], 0, strpos($ownPieces[1], '$WorkerReapInterval'))) !== FALSE
  && strpos($newText, "\n// Added by the administrator.\n\$SettingOfOurs = array('kept', 'whole');\n") !== FALSE, substr($newText, 0, 400));
check('2.5 & it says what it added, & names nothing as reset or dropped', strpos($said, 'config.php was kept as it was. This release needs 1 setting(s) it lacked, so each was added at its default.') !== FALSE && strpos($said, '  $SettingOfThisSuite') !== FALSE
  && strpos($said, 'RESET') === FALSE && strpos($said, 'dropped') === FALSE && strpos($said, 'carried over') === FALSE, $said);
$configStatus = stat($configFile);
check('2.6 config.php is root\'s & 0644, & the installation before is kept with its own, byte for byte', $configStatus['uid'] === 0 && ($configStatus['mode'] & 07777) === 0644 && preg_match('/^The previous installation is preserved at (\S+)\.$/m', $said, $backupMatch) === 1
  && (string)@file_get_contents($backupMatch[1].'/Resources/config.php') === $ownText, $said);


// Part 3. An update to a release that needs nothing new. config.php is the same file, byte for byte.
list ($status, $said) = application($installed, array('-u=v99.9.9'), '', makeRelease('v99.9.9', 'known', 'nothing'));
check('3.1 an update to a release that needs nothing new leaves config.php byte for byte', $status === 0 && installationNow() === array($newText, '99.9.9') && strpos($said, 'config.php was kept as it was.'.PHP_EOL) !== FALSE && !phpComplained($said), $said);


// Part 4. Releases that cannot be installed. The installation is what it was, & says so.
$beforeText = array($newText, '99.9.9');
list ($status, $said) = application($installed, array('-u=v99.9.10'), '', makeRelease('v99.9.10', 'unknown', 'nothing'));
check('4.1 a release that needs a setting it cannot add is rolled back, & the installation is as it was, its config.php byte for byte', $status !== 0 && strpos($said, 'The update failed validation & was rolled back.') !== FALSE && installationNow() === $beforeText && !phpComplained($said), $said);
list ($status, $said) = application($installed, array('-u=v99.9.11'), '', makeRelease('v99.9.11', '', 'a link'));
check('4.2 a release that brings a link as its config.php is not installed, nothing is written through it, & whoever ran the update is told', $status !== 0 && installationNow() === $beforeText && strpos($said, 'Swapping') === FALSE
  && strpos($said, 'The update was not installed, & the installation is as it was. The logfile says why.') !== FALSE && !phpComplained($said), $said);
list ($status, $said) = application($installed, array('-u=not-a-version'));
check('4.3 & so are they where the target is no version', $status !== 0 && askedFor() !== array() && strpos($said, 'The update was not installed, & the installation is as it was. The logfile says why.') !== FALSE && installationNow() === $beforeText, $said);


// Part 5. A release that brings a config.php has the settings merged into it, as before, & says which arrays it put back.
list ($status, $said) = application($installed, array('-u=v99.9.12'), '', makeRelease('v99.9.12', 'known', 'a config.php'));
$mergedSettings = settingsOf($configFile);
check('5.1 a release that brings a config.php has the settings merged into its own, & each array & setting it put back or dropped is named', $status === 0 && strpos($said, 'Merging configuration ...') !== FALSE && installationNow()[1] === '99.9.12'
  && field($mergedSettings, 'DeleteThreshold') === 45 && field($mergedSettings, 'UpdateSourceRepository') === 'made-up/application' && !array_key_exists('Ours', (array)field($mergedSettings, 'MaximumPerConversionResources'))
  && strpos($said, '  $MaximumPerConversionResources') !== FALSE && strpos($said, '  $SettingOfOurs') !== FALSE && strpos($said, 'was kept as it was') === FALSE && !phpComplained($said), $said);


// Part 6. A config.php an install before HRConvert2 v4.5.1 put aside, which is in the backup alone, where an update used to remove it. Purple_Team NCR-0101.
$backupConfig = dirname($installed).'/Last-Installed-Version/Resources/config.php';
$asideText = swapText((string)file_get_contents($configFile), '$DeleteThreshold = 45;', '$DeleteThreshold = 44; // In the backup alone.');
if (!is_file($backupConfig) or file_put_contents($backupConfig, $asideText) !== strlen($asideText)) testStop('The backup\'s config.php could not be written.');
$beforeText = (string)file_get_contents($configFile);
$copiesBefore = (array)glob(dirname($installed).'/Engine/config-*.php');
list ($status, $said) = application($installed, array('-u=v99.9.13'), '', makeRelease('v99.9.13', 'known', 'nothing'));
$copiesMade = array_values(array_diff((array)glob(dirname($installed).'/Engine/config-*.php'), $copiesBefore));
check('6.1 an update keeps a config.php an earlier install put aside, whole & as root\'s alone, before it replaces the backup that held it, & names it', $status === 0 && installationNow()[1] === '99.9.13' && count($copiesMade) === 1 && (string)@file_get_contents($copiesMade[0]) === $asideText
  && fileowner($copiesMade[0]) === 0 && (fileperms($copiesMade[0]) & 07777) === 0600 && strpos($said, 'is kept as '.$copiesMade[0].'.') !== FALSE && strpos($said, '$DeleteThreshold') !== FALSE && !phpComplained($said), json_encode($copiesMade).' '.$said);
check('6.2 & the backup holds the installation it replaced, as before', (string)@file_get_contents($backupConfig) === $beforeText && (string)file_get_contents($configFile) === $beforeText, $said);

finish('test_updater');
