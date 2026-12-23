<?php
// HRProprietary Engine v5.1.7. The suite of what an update keeps of an administrator's settings, & of what it names, Purple_Team
// NCR-0043.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_update-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// readConfigSettings() & mergeConfigFile() are lifted out of the tree's own Resources/Engine/Cores/setupCore.php, exactly as the tree
// has them, & are handed configuration files this suite writes: the one an installation has, with an administrator's changes, & the
// one a release brings. Each merged file is then read by PHP itself, in a process of its own, so what it sets is PHP's answer. The last
// part hands them the Engine's own config-template.php.
//
// It removes nothing. Every file it writes is beneath its scratch folder.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
$setupFile = $tree.'/Resources/Engine/Cores/setupCore.php';
$templateFile = $tree.'/Resources/Engine/config-template.php';

// What the kernel & the Engine would have set before any function here ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$TestLog = array();

// A tree from before readConfigSettings() has mergeConfigFile() alone, so it is held to what it has instead of stopping the suite.
$readerIsHeld = (preg_match('/^function readConfigSettings\(/m', (string)@file_get_contents($setupFile)) === 1);
liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory'), array());
liftFunctions($setupFile, $readerIsHeld ? array('readConfigSettings', 'mergeConfigFile') : array('mergeConfigFile'), array());

$mergeNumber = 0;
// Merges an installation's settings into a release's, as -u does. Gives back whether it worked, the settings carried over, the arrays
// reset, the settings dropped, the merged file's text, & what PHP says the merged file sets.
function mergeSettings($oldText, $newText) {
  global $mergeNumber;
  $mergeNumber++;
  $oldPath = writeScratchFile(makeFolder(scratchPath('merge-'.$mergeNumber.'/installed'), 0700).'/config.php', $oldText, 0600);
  $newPath = writeScratchFile(makeFolder(scratchPath('merge-'.$mergeNumber.'/release'), 0700).'/config.php', $newText, 0600);
  $answer = mergeConfigFile($oldPath, $newPath);
  list ($readStatus, $said) = runCommand(array(PHP_BINARY, '-r', '(function ($settingsFile) { require $settingsFile; unset($settingsFile); echo json_encode(get_defined_vars()); })($argv[1]);', $newPath));
  $settings = ($readStatus === 0 ? json_decode($said, TRUE) : NULL);
  return array(field($answer, 0), field($answer, 1), field($answer, 2), field($answer, 3), (string)file_get_contents($newPath), is_array($settings) ? $settings : array('unread' => $said)); }

// The release's file. Each setting is of a shape its neighbours are not, & each carries a comment & an alignment a merge must keep.
$releaseText = <<<'RELEASE'
<?php
// / The settings of a release.
// / $CommentedOut = 'never a setting';
$ConfigVersion = 'v9.9.9';
$Number   = 10;   // / A number, aligned.
$Words = 'plain words';
$WithMarks = 'a; b $c } "d"';
$Joined = 'one'
  .'two'; // / A value on two lines.
$ShortList = array('a', 'b');
$ShortListUnchanged = array('a', 'b');
$LongList = array(
  'Document' => '50,512',   // / Half a processor.
  'Image'    => '75,1024',
  'Video'    => '90,2048');
$LongListUnchanged = array(
  'One' => 1,
  'Two' => 2);
$NestedList = array(
  'en' => array('Name' => 'English', 'Direction' => 'ltr'),
  'ar' => array('Name' => 'Arabic', 'Direction' => 'rtl'));
$BracketList = [
  'first',
  'second' ];
$NewSetting = 'new here';
$Last = TRUE;
RELEASE;
// The same settings as an administrator left them, over two that the release no longer has & one the administrator wrote.
$installedText = <<<'INSTALLED'
<?php
// / The settings of an installation.
$ConfigVersion = 'v1.0.0';
$Number = 45;
$Words = 'the administrator\'s words';
$WithMarks = 'x; y $z { "w"';
$Joined = 'three'
  .'four'
  .'five';
$ShortList = array('a', 'b', 'c');
$ShortListUnchanged = array( 'a', 'b' ); // / Spaced otherwise.
$LongList = array(
  'Document' => '50,512',
  'Image'    => '20,256',
  'Video'    => '90,2048');
$LongListUnchanged = array(
  // / A comment the release does not have.
  'One' => 1, 'Two' => 2);
$NestedList = array(
  'en' => array('Name' => 'English', 'Direction' => 'ltr'),
  'ar' => array('Name' => 'Arabic', 'Direction' => 'ltr'));
$BracketList = [
  'first',
  'third' ];
$RetiredNumber = 45;
$RetiredList = array(
  'kept' => FALSE);
$OwnSetting = 'written by hand';
$Last = FALSE;
INSTALLED;


// Part 1. A file's settings are read whole, whatever shape each has.
$settings = array();
$wasRead = FALSE;
if ($readerIsHeld) list ($wasRead, $settings) = readConfigSettings($releaseText);
$names = array_column($settings, 'Name');
check('1.1 every setting of a file is found, in order, & nothing in a comment or a string is one', $wasRead === TRUE && $names === array('ConfigVersion', 'Number', 'Words', 'WithMarks', 'Joined', 'ShortList', 'ShortListUnchanged', 'LongList', 'LongListUnchanged', 'NestedList', 'BracketList', 'NewSetting', 'Last'), implode(' ', $names));
$arraysFound = array_column(array_filter($settings, function ($setting) { return $setting['IsArray']; }), 'Name');
check('1.2 an array is known as one on one line, on several, nested & in brackets', $arraysFound === array('ShortList', 'ShortListUnchanged', 'LongList', 'LongListUnchanged', 'NestedList', 'BracketList'), implode(' ', $arraysFound));
$valuesAreWhere = (count($settings) > 0);
foreach ($settings as $setting) if (substr($releaseText, $setting['Start'], $setting['Length']) !== $setting['Text'] or substr($releaseText, $setting['Start'] + $setting['Length'], 1) !== ';') $valuesAreWhere = FALSE;
check('1.3 each value is where it is said to be, up to its own semicolon', $valuesAreWhere);
$otherShapes = "<?php\nif (TRUE) { \$InsideBraces = 1; }\nfunction aFunction() { \$InsideAFunction = 2; }\n\$AList['key'] = 3;\n\$Added .= 'more';\n\$Compared == 4;\n\$Before = <<<'TEXT'\n\$NotOne = 5;\nTEXT;\n\$After = 6;\n?>\n\$OutsidePHP = 7;\n<?php \$Again = 8;\n";
$wasRead = FALSE;
$settings = array();
if ($readerIsHeld) list ($wasRead, $settings) = readConfigSettings($otherShapes);
check('1.4 only an assignment that begins a statement outside every brace is a setting', $wasRead === TRUE && array_column($settings, 'Name') === array('Before', 'After', 'Again'), implode(' ', array_column($settings, 'Name')));
$wasRead = TRUE;
if ($readerIsHeld) list ($wasRead) = readConfigSettings("<?php\n\$Whole = 1;\n\$Cut = array('a',\n");
check('1.5 a file cut short in the middle of a setting is not taken as read', $wasRead === FALSE);


// Part 2. What an update keeps, what it resets & what it names.
list ($wasMerged, $carriedOver, $arraysReset, $settingsDropped, $mergedText, $merged) = mergeSettings($installedText, $releaseText);
check('2.1 the settings are merged, & PHP reads the merged file', $wasMerged === TRUE && !isset($merged['unread']) && $TestLog === array(), json_encode($merged).' '.implode(' | ', $TestLog));
check('2.2 every value that is not an array is the administrator\'s, on one line or several, marks & all', field($merged, 'Number') === 45 && field($merged, 'Words') === 'the administrator\'s words' && field($merged, 'WithMarks') === 'x; y $z { "w"' && field($merged, 'Joined') === 'threefourfive' && field($merged, 'Last') === FALSE, json_encode($merged));
check('2.3 & each is named as carried over', $carriedOver === array('Number', 'Words', 'WithMarks', 'Joined', 'Last'), json_encode($carriedOver));
check('2.4 the stamp is the release\'s, & a setting new in the release keeps its value', field($merged, 'ConfigVersion') === 'v9.9.9' && field($merged, 'NewSetting') === 'new here', json_encode($merged));
check('2.5 every array is the release\'s', field($merged, 'ShortList') === array('a', 'b') && field(field($merged, 'LongList'), 'Image') === '75,1024' && field(field(field($merged, 'NestedList'), 'ar'), 'Direction') === 'rtl' && field($merged, 'BracketList') === array('first', 'second'), json_encode($merged));
check('2.6 & every one the administrator had changed is named, on one line, on several, nested & in brackets', $arraysReset === array('ShortList', 'LongList', 'NestedList', 'BracketList'), json_encode($arraysReset));
check('2.7 an array whose comments or spaces alone differ is not named', is_array($arraysReset) && !in_array('ShortListUnchanged', $arraysReset, TRUE) && !in_array('LongListUnchanged', $arraysReset, TRUE), json_encode($arraysReset));
check('2.8 every setting the release does not have is named as dropped', $settingsDropped === array('RetiredNumber', 'RetiredList', 'OwnSetting'), json_encode($settingsDropped));
check('2.9 & none of them is in the merged file', !array_key_exists('RetiredNumber', $merged) && !array_key_exists('RetiredList', $merged) && !array_key_exists('OwnSetting', $merged) && strpos($mergedText, 'Retired') === FALSE, implode(' ', array_keys($merged)));
$expectedText = str_replace(array('$Number   = 10;', "'plain words'", "'a; b \$c } \"d\"'", "'one'\n  .'two'", '$Last = TRUE;'), array('$Number   = 45;', "'the administrator\\'s words'", "'x; y \$z { \"w\"'", "'three'\n  .'four'\n  .'five'", '$Last = FALSE;'), $releaseText);
check('2.10 nothing else in the release\'s file is touched, comments & alignment included', $mergedText === $expectedText, substr($mergedText, 0, 200));
list ($wasMerged, $carriedOver, $arraysReset, $settingsDropped, $mergedText) = mergeSettings($releaseText, $releaseText);
check('2.11 settings nobody changed are merged to the same file, & nothing is named', $wasMerged === TRUE && $carriedOver === array() && $arraysReset === array() && $settingsDropped === array() && $mergedText === $releaseText, json_encode(array($carriedOver, $arraysReset, $settingsDropped)));
$TestLog = array();
list ($wasMerged, , , , $mergedText) = mergeSettings("<?php\n\$Number = 45;\n\$Cut = array('a',\n", $releaseText);
check('2.12 an installed file that cannot be read as settings stops the merge, with error 29007, & the release\'s file is left as it was', $wasMerged === FALSE && $mergedText === $releaseText && count($TestLog) === 1 && strpos((string)field($TestLog, 0), 'ERROR!!! 29007') === 0, implode(' | ', $TestLog));


// Part 3. The Engine's own settings, as an installation has them, with each array it writes on several lines changed.
$templateText = (string)@file_get_contents($templateFile);
preg_match_all('/^\$([A-Za-z_][A-Za-z0-9_]*)\s*=\s*array\(\s*$/m', $templateText, $arrayMatches);
check('3.1 the Engine\'s template writes arrays on several lines, so there is something here to ask', count($arrayMatches[1]) > 1, implode(' ', $arrayMatches[1]));
$changedText = $templateText;
foreach ($arrayMatches[1] as $arrayName) $changedText = (string)preg_replace('/^(\$'.$arrayName.'\s*=\s*array\()\s*$/m', '$1'."\n".'  \'AddedByTheAdministrator\' => \'1\',', $changedText, 1);
$TestLog = array();
list ($wasMerged, , $arraysReset, $settingsDropped, $mergedText, $merged) = mergeSettings($changedText, $templateText);
check('3.2 each of them an administrator changed is named', $wasMerged === TRUE && $arraysReset === $arrayMatches[1] && $settingsDropped === array(), json_encode(array($arraysReset, $settingsDropped)).' '.implode(' | ', $TestLog));
check('3.3 & the merged file is the template', $mergedText === $templateText);

finish('test_update');
?>
