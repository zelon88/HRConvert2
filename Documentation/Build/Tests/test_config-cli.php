<?php
// HRProprietary Engine v5.1.8. The suite of the configuration utility, from v5.1.8. It gives --config a config.php an administrator has
// written in, repairs it, resets settings in it & has PHP say what it sets before & after. Purple_Team NCR-0069, WO-0020.
//
//   bash Documentation/Build/Tests/assemble-example.sh /path/to/a/new/folder
//   cd /path/to/a/new/folder
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_config-cli.php
// Run it from the root of the assembled application, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//
// Until v5.1.8 the utility took a setting to end where a line ends with a semicolon. The setting after one with a comment behind its value
// was taken for a part of it & for missing, so a repair added it again at its default, & a reset took it out with the one it was asked for.
// This suite copies the tree to /var/www/html/HRProprietary, has --config --repair write its config.php, & hands the application's own
// commands that file as an administrator might have left it: with a comment behind a value, by each of PHP's three marks, with one behind an
// array on several lines, & with two settings on a line. Each setting it changes is one of the Engine's, so it runs on every application.
// What a file sets is PHP's answer, from a process of its own, & what the utility did to the text is compared byte for byte.
// Then the reading v5.1.7 had is put into the copy in memory, & the look the utility takes before it writes must stop what follows from it.
//
// It removes nothing. The copy is memory that is gone when the contained run ends.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite runs the application\'s own commands on a copy of it, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
requireContainment();
$contractText = (string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php');
if (preg_match('/^\$EngineApplicationName = \'([A-Za-z0-9]+)\';$/m', $contractText, $nameMatch) !== 1) testStop($tree.' holds no contract that names its application.');
$applicationName = $nameMatch[1];
$entryPoint = testEntryPoint($tree);
$hosted = mustBeInstallFolder('/var/www/html/HRProprietary/'.$applicationName);
$configFile = $hosted.'/Resources/config.php';
$setupFile = $hosted.'/Resources/Engine/Cores/setupCore.php';

// Runs the application's entry point in its hosted folder, as root, with the arguments named. Gives back its exit status & what it said.
function application($arguments) {
  global $hosted, $entryPoint;
  if (!chdir($hosted)) testStop($hosted.' could not be entered.');
  return runCommand(array_merge(array(PHP_BINARY, $entryPoint), $arguments)); }

// Says whether PHP itself raised anything while a command ran, which no command of the Engine's should ever print.
function phpComplained($said) {
  return preg_match('/^(PHP )?(Fatal error|Warning|Notice|Deprecated|Parse error): /m', $said) === 1; }

// Writes a file of the copy in memory.
function writeInstalled($filePath, $fileText) {
  mustBeInstallFolder($filePath);
  if (file_put_contents($filePath, $fileText) !== strlen($fileText)) testStop($filePath.' could not be written.');
  clearstatcache();
  return TRUE; }

// Asks PHP what a configuration sets, in a process of its own that loads it as the application does. Gives back each setting by name.
function settingsOf($configPath) {
  list ($readStatus, $said) = runCommand(array(PHP_BINARY, '-r', '(function ($settingsFile) { $CoreLoaded = TRUE; require $settingsFile; unset($settingsFile, $CoreLoaded); echo json_encode(get_defined_vars()); })($argv[1]);', $configPath));
  $settings = ($readStatus === 0 ? json_decode($said, TRUE) : NULL);
  return is_array($settings) ? $settings : array('unread' => $said); }

// Lists the names two sets of settings differ in, in order.
function differingNames($oneSet, $otherSet) {
  $differing = array();
  foreach (array_unique(array_merge(array_keys($oneSet), array_keys($otherSet))) as $settingName) if (!array_key_exists($settingName, $oneSet) or !array_key_exists($settingName, $otherSet) or $oneSet[$settingName] !== $otherSet[$settingName]) $differing[] = $settingName;
  sort($differing);
  return $differing; }

// Puts one piece of a text in another's place, where it is there once, or stops the suite.
function swapText($text, $oldPiece, $newPiece) {
  if (substr_count($text, $oldPiece) !== 1) testStop('A piece of config.php this suite changes is there '.substr_count($text, $oldPiece).' times, not once: '.$oldPiece);
  return str_replace($oldPiece, $newPiece, $text); }

// The whole statement that gives a setting its value, from its dollar sign to the semicolon that ends a line, as the release writes it.
function statementOf($text, $settingName) {
  if (preg_match('/^\$'.$settingName.' = .*?;$/ms', $text, $statementMatch) !== 1) testStop('config.php has no '.$settingName.' this suite can read.');
  return $statementMatch[0]; }

// The names beside config.php, but for the backups the utility takes, so a staged file left behind is seen.
function besideConfig() {
  global $hosted;
  return array_values(array_filter((array)scandir($hosted.'/Resources'), function ($fileName) { return strpos($fileName, 'config.php') === 0 && substr($fileName, -4) !== '.bak'; })); }

// The lines a repair adds for one setting.
function addedLines($settingName, $settingValue) {
  return PHP_EOL.PHP_EOL.'// /   Added automatically on '.date('F j, Y').' because this release requires it.'.PHP_EOL.'// /   The value below is the shipped default. Read the documentation for this setting'.PHP_EOL
    .'// /   before relying on it.'.PHP_EOL.'$'.$settingName.' = '.$settingValue.';'; }

list ($madeStatus, $madeSaid) = runCommand(array('mkdir', '-p', $hosted));
list ($copyStatus, $copySaid) = runCommand(array('cp', '-a', $tree.'/.', $hosted.'/'));
if ($madeStatus !== 0 or $copyStatus !== 0) testStop('The '.$applicationName.' could not be copied to '.$hosted.'. '.$madeSaid.$copySaid);


// Part 1. The release's own file, & what the pieces this suite changes look like in it.
list ($status, $said) = application(array('--config', '--repair'));
$shippedText = (string)@file_get_contents($configFile);
check('1.1 --config --repair writes config.php', $status === 0 && $shippedText !== '' && !phpComplained($said), $said);
$shippedSettings = settingsOf($configFile);
$stampStatement = statementOf($shippedText, 'ConfigVersion');
$sessionArray = statementOf($shippedText, 'MaximumPerConversionResources');
$missingStatement = statementOf($shippedText, 'WorkerReapInterval');
$missingValue = substr($missingStatement, strlen('$WorkerReapInterval = '), -1);
// An application may give a setting of the Engine's a default of its own, so what an administrator turned it to is the other of the two.
$exportDefault = (field($shippedSettings, 'EnableWorkflowImportExport') === TRUE) ? 'TRUE' : 'FALSE';
$exportOther = ($exportDefault === 'TRUE') ? 'FALSE' : 'TRUE';
$limitsDefault = (field($shippedSettings, 'EnablePerConversionLimits') === TRUE) ? 'TRUE' : 'FALSE';
$limitsOther = ($limitsDefault === 'TRUE') ? 'FALSE' : 'TRUE';
check('1.2 the settings this suite changes are as it expects them', is_bool(field($shippedSettings, 'EnableWorkflowImportExport')) && field($shippedSettings, 'DeleteThreshold') === 60 && is_bool(field($shippedSettings, 'EnablePerConversionLimits'))
  && is_array(field($shippedSettings, 'MaximumPerConversionResources')) && substr_count($sessionArray, "\n") > 1 && substr($sessionArray, -2) === ');' && field($shippedSettings, 'DefaultPerConversionResources') === '50,512', json_encode($shippedSettings));
list ($status, $said) = application(array('--config', '--repair', '-y'));
check('1.3 a file with every setting is left as it is, & is said to have them all', $status === 0 && strpos($said, 'Every setting is present. Nothing was written.') !== FALSE && (string)file_get_contents($configFile) === $shippedText, $said);

// An administrator's file. It lacks a setting & carries an older stamp, so a repair has something to write. Each shape has the setting
// whose value something stands behind, that piece of the file, what a reset leaves of it, & the setting after it with its new value.
$ownText = swapText($shippedText, $missingStatement.PHP_EOL, '');
$ownText = swapText($ownText, $stampStatement, '$ConfigVersion = \'v4.0.0\'; // Ours since the move.');
$nextNumber = '$DeleteThreshold = 60;';
$nextText = '$DefaultPerConversionResources = \'50,512\';';
$longerArray = substr($sessionArray, 0, -2).', \'Ours\' => \'70,700\');';
$shapes = array(
  'a comment by //' => array('EnableWorkflowImportExport', '$EnableWorkflowImportExport = '.$exportOther.'; // since March', '$EnableWorkflowImportExport = '.$exportDefault.';', $nextNumber, '$DeleteThreshold = 0;', 'DeleteThreshold', 0),
  'a comment by #' => array('EnableWorkflowImportExport', '$EnableWorkflowImportExport = '.$exportOther.';# since March; really', '$EnableWorkflowImportExport = '.$exportDefault.';', $nextNumber, '$DeleteThreshold = 0;', 'DeleteThreshold', 0),
  'a comment by /* */ on two lines' => array('EnableWorkflowImportExport', '$EnableWorkflowImportExport = '.$exportOther.'; /* since March,'.PHP_EOL.'   by hand */', '$EnableWorkflowImportExport = '.$exportDefault.';', $nextNumber, '$DeleteThreshold = 0;', 'DeleteThreshold', 0),
  'a comment behind an array on several lines' => array('MaximumPerConversionResources', $longerArray.' // ours is the last', $sessionArray, $nextText, '$DefaultPerConversionResources = \'60,600\';', 'DefaultPerConversionResources', '60,600'),
  'a comment behind a value whose next setting is an array on several lines' => array('EnablePerConversionLimits', '$EnablePerConversionLimits = '.$limitsOther.'; // since March', '$EnablePerConversionLimits = '.$limitsDefault.';', $sessionArray, $longerArray, 'MaximumPerConversionResources', array_merge((array)$shippedSettings['MaximumPerConversionResources'], array('Ours' => '70,700'))),
  'a value that holds a semicolon & two slashes' => array('EmailSender', '$EmailSender = \'a;b // c\';', '$EmailSender = \'\';', '$EmailConfirmationSubject = \'\';', '$EmailConfirmationSubject = \'Yes; // no\';', 'EmailConfirmationSubject', 'Yes; // no'));


// Part 2. A repair of each file. It adds the one setting the file lacks, raises the stamp & changes nothing else, in PHP's eyes & in the text.
// Part 3. A reset of the setting something stands behind. It is back at its default, what stood behind it is gone & nothing else moved.
$shapeNumber = 0;
foreach ($shapes as $shapeName => $shape) {
  $shapeNumber++;
  list ($resetName, $writtenPiece, $resetPiece, $nextPiece, $nextWritten, $nextName, $nextValue) = $shape;
  $shapeText = swapText(swapText($ownText, statementOf($shippedText, $resetName), $writtenPiece), $nextPiece, $nextWritten);
  writeInstalled($configFile, $shapeText);
  $settingsBefore = settingsOf($configFile);
  if (field($settingsBefore, $nextName) !== $nextValue) testStop('PHP does not read '.$nextName.' as this suite wrote it, with '.$shapeName.'.');
  list ($status, $said) = application(array('--config', '--repair', '-y'));
  $settingsAfter = settingsOf($configFile);
  $textAfter = (string)file_get_contents($configFile);
  check('2.'.$shapeNumber.'.1 with '.$shapeName.', a repair changes the stamp, adds the setting the file lacks & leaves every other as PHP read it', $status === 0
    && differingNames($settingsBefore, $settingsAfter) === array('ConfigVersion', 'WorkerReapInterval') && field($settingsAfter, 'ConfigVersion') === field($shippedSettings, 'ConfigVersion') && field($settingsAfter, 'WorkerReapInterval') === field($shippedSettings, 'WorkerReapInterval')
    && field($settingsAfter, $nextName) === $nextValue && !phpComplained($said), json_encode(differingNames($settingsBefore, $settingsAfter)).' '.$said);
  // The text is the old one with the stamp's value replaced, its own comment kept, & the lines a repair adds put into it once.
  $expectedText = swapText($shapeText, '$ConfigVersion = \'v4.0.0\'; // Ours since the move.', $stampStatement.' // Ours since the move.');
  check('2.'.$shapeNumber.'.2 & the text is what it was, but for those two', substr_count($textAfter, addedLines('WorkerReapInterval', $missingValue)) === 1 && str_replace(addedLines('WorkerReapInterval', $missingValue), '', $textAfter) === $expectedText);
  check('2.'.$shapeNumber.'.3 & it says that PHP reads every other setting as it did', strpos($said, 'Wrote 2 change(s) to ') !== FALSE && strpos($said, 'PHP reads every other setting as it did before.') !== FALSE && strpos($said, 'set more than once') === FALSE, $said);

  writeInstalled($configFile, $textAfter);
  list ($status, $said) = application(array('--config', '--reset-default-variable='.$resetName, '-y'));
  $settingsReset = settingsOf($configFile);
  check('3.'.$shapeNumber.'.1 with '.$shapeName.', a reset puts that setting at its default & leaves every other as PHP read it', $status === 0 && differingNames($settingsAfter, $settingsReset) === array($resetName)
    && field($settingsReset, $resetName) === field($shippedSettings, $resetName) && field($settingsReset, $nextName) === $nextValue && !phpComplained($said), json_encode(differingNames($settingsAfter, $settingsReset)).' '.$said);
  check('3.'.$shapeNumber.'.2 & takes out what stood behind the value & nothing else of the text', (string)file_get_contents($configFile) === swapText($textAfter, $writtenPiece, $resetPiece)); }


// Part 4. Two settings on one line, with a comment behind each. A reset of the first leaves the second & what is behind it.
$linedText = swapText($ownText, statementOf($shippedText, 'EnableWorkflowImportExport'), '$EnableWorkflowImportExport = '.$exportOther.'; /* the first */ $DeleteThreshold = 0; // the second');
$linedText = swapText($linedText, $nextNumber.PHP_EOL, '');
writeInstalled($configFile, $linedText);
$settingsBefore = settingsOf($configFile);
list ($status, $said) = application(array('--config', '--repair', '-y'));
$settingsAfter = settingsOf($configFile);
$textAfter = (string)file_get_contents($configFile);
check('4.1 with two settings on one line, a repair keeps both', $status === 0 && differingNames($settingsBefore, $settingsAfter) === array('ConfigVersion', 'WorkerReapInterval') && field($settingsAfter, 'DeleteThreshold') === 0 && substr_count($textAfter, '$DeleteThreshold') === substr_count($linedText, '$DeleteThreshold'), $said);
list ($status, $said) = application(array('--config', '--reset-default-variable=EnableWorkflowImportExport', '-y'));
$settingsReset = settingsOf($configFile);
check('4.2 a reset of the first leaves the second & its comment', $status === 0 && differingNames($settingsAfter, $settingsReset) === array('EnableWorkflowImportExport')
  && (string)file_get_contents($configFile) === swapText($textAfter, '$EnableWorkflowImportExport = '.$exportOther.'; /* the first */ $DeleteThreshold = 0; // the second', '$EnableWorkflowImportExport = '.$exportDefault.'; $DeleteThreshold = 0; // the second'), $said);
list ($status, $said) = application(array('--config', '--reset-default-variable=DeleteThreshold', '-y'));
check('4.3 & a reset of the second leaves the first', $status === 0 && strpos((string)file_get_contents($configFile), '$EnableWorkflowImportExport = '.$exportDefault.'; $DeleteThreshold = 60;'.PHP_EOL) !== FALSE && differingNames($settingsReset, settingsOf($configFile)) === array('DeleteThreshold'), $said);

// Part 5. Other shapes PHP reads & a file may have: Windows line ends, an indented setting, & a closing tag at the end.
$windowsText = str_replace("\n", "\r\n", swapText(swapText($ownText, statementOf($shippedText, 'EnableWorkflowImportExport'), '$EnableWorkflowImportExport = '.$exportOther.'; // since March'), $nextNumber, '  $DeleteThreshold = 0;'))."\r\n?>\r\n";
writeInstalled($configFile, $windowsText);
$settingsBefore = settingsOf($configFile);
list ($status, $said) = application(array('--config', '--repair', '-y'));
$settingsAfter = settingsOf($configFile);
$textAfter = (string)file_get_contents($configFile);
$expectedText = swapText($windowsText, '$ConfigVersion = \'v4.0.0\'; // Ours since the move.', $stampStatement.' // Ours since the move.');
check('5.1 a file with Windows line ends, an indented setting & a closing tag keeps every byte a repair did not change', $status === 0 && differingNames($settingsBefore, $settingsAfter) === array('ConfigVersion', 'WorkerReapInterval') && field($settingsAfter, 'DeleteThreshold') === 0
  && strpos($textAfter, 'Added automatically on') !== FALSE && preg_replace('/\r?\n\n\/\/ \/   Added automatically on [^\n]*\n\/\/ [^\n]*\n\/\/ [^\n]*\n\$WorkerReapInterval = [0-9]+;/', '', str_replace("\r\n\n", "\n\n", $textAfter)) !== $textAfter, $said);
check('5.2 & the setting it added is above the closing tag', strpos($textAfter, '$WorkerReapInterval = ') !== FALSE && strpos($textAfter, '$WorkerReapInterval = ') < strpos($textAfter, "\r\n?>") && strpos($expectedText, '?>') !== FALSE);
$ownSection = swapText($shippedText, $missingStatement.PHP_EOL, '').'$OursAlone = \'kept\'; ?>'.PHP_EOL;
writeInstalled($configFile, $ownSection);
list ($status, $said) = application(array('--config', '--repair', '-y'));
check('5.3 a setting & the closing tag on the last line are left there', $status === 0 && field(settingsOf($configFile), 'OursAlone') === 'kept' && field(settingsOf($configFile), 'WorkerReapInterval') === field($shippedSettings, 'WorkerReapInterval'), $said);


// Part 6. A setting written from another follows it, & the utility says so.
writeInstalled($configFile, swapText($shippedText, statementOf($shippedText, 'ConvertLoc'), '$ConvertLoc = \'/DATA/Elsewhere\'; // moved'));
$settingsBefore = settingsOf($configFile);
list ($status, $said) = application(array('--config', '--reset-default-variable=ConvertLoc', '-y'));
$settingsReset = settingsOf($configFile);
check('6.1 a reset of the data location moves the folders written from it, & no other setting', $status === 0 && differingNames($settingsBefore, $settingsReset) === array('BackupLoc', 'ConvertLoc', 'HomeLoc', 'LogDir') && (string)file_get_contents($configFile) === $shippedText, json_encode(differingNames($settingsBefore, $settingsReset)).' '.$said);
check('6.2 & it names them', strpos($said, '$LogDir & $HomeLoc & $BackupLoc changed too, because the value is written from one that did.') !== FALSE, $said);


// Part 7. A setting set twice, as an earlier repair may have left one. PHP takes the last, so that is the one a reset changes.
$ownLine = 1 + substr_count(substr($shippedText, 0, (int)strpos($shippedText, $nextNumber)), "\n");
$twiceText = swapText($shippedText, $nextNumber, '$DeleteThreshold = 0;');
$twiceText = swapText($twiceText, statementOf($shippedText, 'Verbose'), statementOf($shippedText, 'Verbose').PHP_EOL.'$DeleteThreshold = 45;');
$laterLine = 1 + substr_count(substr($twiceText, 0, (int)strpos($twiceText, '$DeleteThreshold = 45;')), "\n");
list ($status, $said) = application(array('-v'));
check('7.1 -v says nothing of the kind where each setting is set once', strpos($said, '  Config     ') !== FALSE && strpos($said, ' is set twice') === FALSE && !phpComplained($said), $said);
$statusBefore = $status;
writeInstalled($configFile, $twiceText);
$twiceSentence = '$DeleteThreshold is set twice, on lines '.$ownLine.' & '.$laterLine.'. Line '.$laterLine.' counts.';
list ($status, $said) = application(array('-v'));
check('7.2 -v names a setting set twice, both its lines & the one that counts, & fails no more than before', $status === $statusBefore && preg_match('/^  Config     [^\n]*\n {13}'.preg_quote($twiceSentence, '/').'$/m', $said) === 1 && !phpComplained($said), $said);
list ($status, $said) = application(array('--config', '--view', '-y'));
check('7.3 --config names it too', $status === 0 && strpos($said, 'Settings set more than once'.PHP_EOL.'  '.$twiceSentence) !== FALSE && !phpComplained($said), $said);
list ($status, $said) = application(array('--config', '--reset-default-variable=DeleteThreshold', '-y'));
check('7.4 a reset changes the one that counts & leaves the other', $status === 0 && field(settingsOf($configFile), 'DeleteThreshold') === 60 && (string)file_get_contents($configFile) === swapText($twiceText, '$DeleteThreshold = 45;', '$DeleteThreshold = 60;'), $said);


// Part 8. What PHP sets & the utility cannot see is not changed either. The file sets the threshold inside a brace, which is no setting to the
// utility, so a repair would add it at its default. PHP is asked before anything is written, & it is not.
$hiddenText = swapText($shippedText, $nextNumber, 'if (TRUE) { $DeleteThreshold = 0; }');
writeInstalled($configFile, $hiddenText);
list ($status, $said) = application(array('--config', '--repair', '-y'));
check('8.1 a repair that would change a setting it cannot see writes nothing, names it & fails', $status === 1 && strpos($said, 'It would have changed $DeleteThreshold, which was not asked for.') !== FALSE && strpos($said, 'The original is untouched.') !== FALSE && !phpComplained($said), $said);
check('8.2 & config.php is as it was, with nothing staged left beside it', (string)file_get_contents($configFile) === $hiddenText && besideConfig() === array('config.php'), json_encode(besideConfig()));

// The reading v5.1.7 had, in the copy in memory: a setting runs to the first line that ends with a semicolon.
$oldReading = <<<'READING'
function readConfigSections($configContents) {
  $DetectedSections = array('Unsectioned' => array('Variables' => array(), 'FirstLine' => 0));
  $currentSection = 'Unsectioned';
  $offset = $begin = 0;
  $variableName = '';
  foreach (explode("\n", $configContents) as $lineIndex => $lineText) {
    if ($variableName === '' && preg_match('/^\/\/ \/ ---([A-Za-z][A-Za-z0-9 &]*)---\s*$/', $lineText, $headerMatch)) {
      $currentSection = trim($headerMatch[1]);
      if (!isset($DetectedSections[$currentSection])) $DetectedSections[$currentSection] = array('Variables' => array(), 'FirstLine' => $lineIndex + 1); }
    if ($variableName === '' && preg_match('/^\$([A-Za-z_]\w*)\s*=\s*(.*)$/', $lineText, $variableMatch)) {
      $variableName = $variableMatch[1];
      $begin = $offset; }
    if ($variableName !== '' && preg_match('/;\s*$/', $lineText)) {
      $end = $offset + strlen($lineText);
      $DetectedSections[$currentSection]['Variables'][$variableName] = array('Value' => trim(substr($configContents, strpos($configContents, '=', $begin) + 1, $end - strpos($configContents, '=', $begin) - 1), " \t\n\r;"), 'Comment' => '', 'StartLine' => $lineIndex, 'EndLine' => $lineIndex,
        'Begin' => $begin, 'End' => $end, 'CommentEnd' => $end, 'AssignedLines' => array($lineIndex + 1));
      $variableName = ''; }
    $offset = $offset + strlen($lineText) + 1; }
  return array(TRUE, $DetectedSections); }
READING;
$setupText = (string)file_get_contents($setupFile);
$oldSetupText = swapText($setupText, 'function readConfigSections($configContents) {', $oldReading.PHP_EOL.PHP_EOL.'function readConfigSectionsNow($configContents) {');
writeInstalled($setupFile, $oldSetupText);
$behindWhole = swapText(swapText($shippedText, statementOf($shippedText, 'EnableWorkflowImportExport'), '$EnableWorkflowImportExport = '.$exportOther.'; // since March'), $nextNumber, '$DeleteThreshold = 0;');
$behindText = swapText($behindWhole, $missingStatement.PHP_EOL, '');
writeInstalled($configFile, $behindText);
list ($status, $said) = application(array('--config', '--repair', '-y'));
check('8.3 with v5.1.7\'s reading put back, the repair is stopped & names the setting after the comment', $status === 1 && strpos($said, 'It would have changed $DeleteThreshold, which was not asked for.') !== FALSE && !phpComplained($said), $said);
check('8.4 & config.php is as it was, with nothing staged left beside it', (string)file_get_contents($configFile) === $behindText && besideConfig() === array('config.php'), json_encode(besideConfig()));
writeInstalled($configFile, $behindWhole);
list ($status, $said) = application(array('--config', '--reset-default-variable=EnableWorkflowImportExport', '-y'));
check('8.5 & so is the reset, which would have taken the setting out of the file', $status === 1 && strpos($said, 'It would have changed $DeleteThreshold, which was not asked for.') !== FALSE && (string)file_get_contents($configFile) === $behindWhole, $said);
writeInstalled($setupFile, $setupText);


// Part 9. The functions by themselves, lifted out of the tree. What the application's commands cannot bring about is handed to them here.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$Lol = PHP_EOL;
$DirSep = DIRECTORY_SEPARATOR;
$RunningAsRoot = TRUE;
$ApacheUser = 'www-data';
$TestLog = array();
$InstLoc = makeFolder(scratchPath('own'), 0755);
makeFolder($InstLoc.'/Resources', 0755);
function collectConfigModel() { return array('Ours' => array('Variables' => array(), 'Writable' => TRUE)); }
function engineApplicationSlug() { return 'testapp'; }
// A file from anywhere but the installation is loaded as another account. The command is kept, & is answered as that account would.
$handedOver = array();
function runAsAccount($command, $accountName) {
  global $handedOver;
  $handedOver[] = array($accountName, $command);
  return array(array('The command was not run, because this process could not become '.$accountName.' & nothing else.'), 126); }
liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare'), array());
liftFunctions($tree.'/Resources/Engine/Cores/setupCore.php', array('readConfigSettings', 'readConfigSections', 'parseConfigFile', 'describeRepeatedSettings', 'findConfigVariable', 'backupConfigFile', 'configLoaderProgram', 'stageConfigFile', 'placeConfigFile', 'writeConfigFile',
  'loadConfigSettings', 'listFollowingSettings', 'proveConfigChange', 'configAdditionOffset', 'appendConfigAssignment', 'replaceConfigAssignment', 'applyConfigChanges'), array('exec', 'unlink', 'rename', 'copy'));

// Applies a change set to a file of its own & gives back what applyConfigChanges() answered, the file's text & what was printed.
function applyTo($configText, $pendingChanges, $configPath = '') {
  global $InstLoc;
  if ($configPath === '') $configPath = $InstLoc.'/Resources/config.php';
  writeScratchFile($configPath, $configText, 0644);
  ob_start();
  $answer = applyConfigChanges($configPath, $pendingChanges);
  $said = (string)ob_get_clean();
  return array($answer, (string)file_get_contents($configPath), $said); }

$smallText = "<?php\n// / ---Ours---\n// / The first.\n\$First = 1; // one\n// / The second.\n\$Second = array('a',\n  'b'); # two\n\$Third = \$First.' & more';\n";
list ($answer, $text, $said) = applyTo($smallText, array('First' => array('Section' => 'Ours', 'Value' => '5', 'Record' => array('Begin' => 1))));
check('9.1 a value set by hand keeps the comment behind it, & what is written from it follows', $answer === array(TRUE, 1) && $text === str_replace('$First = 1;', '$First = 5;', $smallText) && strpos($said, '$Third changed too') !== FALSE, $text.$said);
list ($answer, $text, $said) = applyTo($smallText, array('Second' => array('Section' => 'Ours', 'Value' => "array('c')", 'Record' => array('Begin' => 1), 'IsReset' => TRUE), 'First' => array('Section' => 'Ours', 'Value' => '5', 'Record' => array('Begin' => 1), 'IsReset' => TRUE),
  'Fourth' => array('Section' => 'Ours', 'Value' => '4', 'Record' => array()), 'Fifth' => array('Section' => 'Ours', 'Value' => '5', 'Record' => array()), 'Sixth' => array('Section' => 'New', 'Value' => '6', 'Record' => array()), 'Seventh' => array('Section' => 'New', 'Value' => '7', 'Record' => array())));
$expectedText = str_replace(array("\$First = 1; // one", "\$Second = array('a',\n  'b'); # two"), array('$First = 5;', "\$Second = array('c');"), substr($smallText, 0, -1)).addedLines('Fourth', '4').addedLines('Fifth', '5')
  .PHP_EOL.PHP_EOL.'// / ------------------------------'.PHP_EOL.'// / ---New---'.substr(addedLines('Sixth', '6'), 1).addedLines('Seventh', '7')."\n";
check('9.2 several changes at once each land where they belong, & the settings added keep their order', $answer === array(TRUE, 6) && $text === $expectedText, $text.$said);
list ($answer, $text, $said) = applyTo($smallText, array('Third' => array('Section' => 'Ours', 'Value' => '3; $First = 9', 'Record' => array('Begin' => 1))));
check('9.3 a value that would set another setting too is refused, & names it', $answer[0] === FALSE && $text === $smallText && strpos($said, 'It would have changed $First, which was not asked for.') !== FALSE && preg_grep('/^ERROR!!! 32019, /', $TestLog) !== array(), $said);
list ($answer, $text, $said) = applyTo($smallText, array('First' => array('Section' => 'Ours', 'Value' => '5; exit', 'Record' => array('Begin' => 1))));
check('9.4 a file PHP cannot load to its end is refused, & the error says so', $answer[0] === FALSE && $text === $smallText && strpos($said, 'PHP could not load the new file. PHP said nothing & ended with status 0.') !== FALSE && preg_grep('/^ERROR!!! 32018, /', $TestLog) !== array(), $said);
list ($answer, $text, $said) = applyTo($smallText, array('First' => array('Section' => 'Ours', 'Value' => '5; noSuchFunction()', 'Record' => array('Begin' => 1))));
check('9.5 & where PHP says why it could not, that is in the error', $answer[0] === FALSE && $text === $smallText && strpos($said, 'Call to undefined function noSuchFunction()') !== FALSE, $said);
list ($answer, $text, $said) = applyTo($smallText, array('First' => array('Section' => 'Ours', 'Value' => '5 5', 'Record' => array('Begin' => 1))));
check('9.6 a file that does not parse is refused before PHP is asked to load it', $answer[0] === FALSE && $text === $smallText && preg_grep('/^ERROR!!! 32005, /', $TestLog) !== array());
check('9.7 & nothing staged is left beside any of them', glob($InstLoc.'/Resources/*-pending') === array());
$elsewhereFile = makeFolder(scratchPath('elsewhere'), 0755).'/config.php';
list ($answer, $text, $said) = applyTo($smallText, array('First' => array('Section' => 'Ours', 'Value' => '5', 'Record' => array('Begin' => 1))), $elsewhereFile);
check('9.8 a file from outside the installation is loaded as the web server user & never as root, & is left as it is where that cannot be', $answer[0] === FALSE && $text === $smallText && count($handedOver) === 2 && field($handedOver[0], 0) === 'www-data' && strpos((string)field($handedOver[0], 1), $elsewhereFile) !== FALSE
  && strpos($said, 'this process could not become www-data') !== FALSE, json_encode($handedOver).$said);
// A value that is a secret is compared & never handed back.
$secretFile = writeScratchFile($InstLoc.'/Resources/secret.php', "<?php\n\$Secret = 'TheVerySecretValue';\nprint('A file that prints.');\n", 0644);
$loaded = loadConfigSettings($secretFile);
check('9.9 what comes back of a setting is its hash & nothing of its value', field($loaded, 0) === TRUE && field($loaded, 1) === array('Secret' => hash('sha256', serialize('TheVerySecretValue'))) && strpos(json_encode($loaded), 'TheVerySecretValue') === FALSE, json_encode($loaded));
$TestLog = array();
list ($wasRead, $sections) = parseConfigFile(writeScratchFile(scratchPath('cut.php'), "<?php\n\$Whole = 1;\n\$Cut = array('a',\n", 0644));
check('9.10 a file that ends inside a value is refused, & that is said', $wasRead === FALSE && preg_grep('/ends inside an unterminated assignment\.$/', $TestLog) !== array(), json_encode($TestLog));
list ($wasRead, $sections) = readConfigSections("<?php\n\$Often = 1;\n\$Often = 2; \$Often = 3;\n\$Same = 1; \$Same = 2;\n");
check('9.11 a setting set three times, & one set twice on a line, are each said as they are', describeRepeatedSettings($sections) === array('$Often is set 3 times, on lines 2 & 3. Line 3 counts.', '$Same is set twice on line 4. The last of them counts.'), json_encode(describeRepeatedSettings($sections)));

// The readers of a template take a setting to end its line, so every template must be written so.
foreach (array($tree.'/Resources/Engine/config-template.php', $tree.'/Resources/Contract/config-template.php') as $templateIndex => $templateFile) {
  $templateText = (string)@file_get_contents($templateFile);
  list ($wasRead, $templateSettings) = readConfigSettings($templateText);
  $notAlone = array();
  foreach ($templateSettings as $templateSetting) if ($templateSetting['CommentEnd'] !== $templateSetting['End'] or substr($templateText, $templateSetting['End'], 1) !== "\n" or ($templateSetting['Begin'] > 0 && substr($templateText, $templateSetting['Begin'] - 1, 1) !== "\n")) $notAlone[] = $templateSetting['Name'];
  check('9.'.(12 + $templateIndex).' every setting of '.substr($templateFile, strlen($tree) + 1).' begins a line & ends one, with nothing behind it', $wasRead === TRUE && count($templateSettings) > 1 && $notAlone === array(), implode(', ', $notAlone)); }

// A closing tag ends the PHP, so nothing may be added behind one: in a section whose last setting shares the tag's line, or at the end of the file.
foreach (array('on the line of a section\'s last setting' => substr($smallText, 0, -1)." ?>\n", 'on a line of its own' => $smallText."?>\n") as $tagPlace => $closedText) {
  list ($answer, $text, $said) = applyTo($closedText, array('Fourth' => array('Section' => 'Ours', 'Value' => '4', 'Record' => array()), 'Sixth' => array('Section' => 'New', 'Value' => '6', 'Record' => array())));
  $loaded = loadConfigSettings($InstLoc.'/Resources/config.php');
  check('9.14 with a closing tag '.$tagPlace.', what is added is above it, & PHP reads every setting', $answer === array(TRUE, 2) && count((array)field($loaded, 1)) === 5
    && strpos($text, '$Sixth = 6;') < strrpos($text, '?>') && strpos($text, '$Fourth = 4;') < strrpos($text, '?>'), $text.$said); }

finish('test_config');
