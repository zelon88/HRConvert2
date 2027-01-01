<?php
// HRProprietary Engine v5.2.1ur. The suite of a session, from v5.2.1: the time zone it is timed in, the pair of tokens that opens it, the day it
// began, & what a request does with a file that is gone. Purple_Team WO-0024, NCR-0076 & NCR-0078.
//
//   bash Documentation/Build/Tests/assemble-example.sh /path/to/a/new/folder
//   cd /path/to/a/new/folder
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_sessions-cli.php
// Run it from the root of the assembled Example, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//
// Every machine these suites had run on kept UTC, & none was asked anything on the day after. So Part 1 sets PHP to every zone it lists, one
// after another, & Part 5 serves one installation twice at once: from a zone where the day the session began has not ended, & from one where
// the next has begun, whatever the hour is as the suite runs.
//
// Part 1 asks the kernel's own verifyTime() about each zone. Part 2 has the kernel issue a pair of tokens, holds the folders it names to what
// v5.1.8 named, & hands the pair back on other days & with every part of it changed. Part 3 counts the characters of what a workflow's step
// names, with the Workflow Core's own functions. Part 4 asks verifyFile() for files that are there, gone & in the way. It is the Engine's, & an
// application whose core still carries one is asked with that. Any application runs those four. Parts 5 to 7 ask an application that converts files, over HTTP, as a page does. It is installed as an
// administrator would, & served with PHP's own web server as the web server account, on the loopback alone. A conversion is one of those listed
// below, the first this machine has the tool for, & a scan is ScanCore's, with a definition of this suite's for a file this suite made.
//
// It removes nothing. The web servers it starts are stopped, & what it wrote is memory that is gone when the contained run ends.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & serves it, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
requireContainment();
$kernelFile = $tree.'/Resources/Kernel/kernel.php';
$engineFile = $tree.'/Resources/Engine/engine.php';
$workflowFile = $tree.'/Resources/Engine/Cores/workflowCore.php';
$entryFile = $tree.'/'.testEntryPoint($tree);

// What the kernel would have set before any of these functions ran.
$EnableMemoryProtection = TRUE;
$Verbose = FALSE;
$LogFile = '';
$DirSep = DIRECTORY_SEPARATOR;
$Lol = PHP_EOL;
liftFunctions($kernelFile, array_merge(array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'sanitizeString', 'sanitize', 'getExtension', 'applicationSetting', 'verifyTime', 'generateRandomNumber', 'verifyTokens', 'verifySesHash'),
  functionsHeld($kernelFile, array('signSessionToken'))), array());


// Part 1. The time zone. PHP lists the zones it offers, & older names it still runs with. Each is set as php.ini would set it. A PHP that reads its
// zones from the system's files, as Debian's & Ubuntu's do, also lists two of those files that are no zone. Set to one it throws where it is asked
// which zone it is in, & PHP 8.3 itself crashes where it is asked for the date, so nothing here asks it for one.
$zoneBefore = date_default_timezone_get();
$phpCanRead = function ($zoneName) {
  if (!@date_default_timezone_set($zoneName)) return FALSE;
  try { return date_default_timezone_get() !== ''; }
  catch (Throwable $thrown) { return FALSE; } };
$zonesOffered = DateTimeZone::listIdentifiers();
$zonesRefused = array();
foreach ($zonesOffered as $zoneName) {
  date_default_timezone_set($zoneName);
  list ($zoneIsKnown, $dayTold) = verifyTime();
  if ($zoneIsKnown !== TRUE or $dayTold !== date('m_d_y') or date_default_timezone_get() !== $zoneName) $zonesRefused[] = $zoneName; }
check('1.1 each of the '.count($zonesOffered).' time zones this PHP offers is accepted, & the day is told in it', count($zonesOffered) > 300 && $zonesRefused === array(), count($zonesRefused).' refused: '.implode(' ', array_slice($zonesRefused, 0, 12)));
$namesBeside = array_values(array_diff(DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), $zonesOffered));
$olderNames = array_values(array_filter($namesBeside, $phpCanRead));
$zonesRefused = array();
foreach (array_merge($olderNames, array('utc', 'america/new_york', 'EUROPE/KYIV')) as $zoneName) {
  date_default_timezone_set($zoneName);
  list ($zoneIsKnown) = verifyTime();
  if ($zoneIsKnown !== TRUE) $zonesRefused[] = $zoneName; }
check('1.2 & so are the '.count($olderNames).' older names it still runs with, & a name in another case', count($olderNames) > 50 && $zonesRefused === array(), count($zonesRefused).' refused: '.implode(' ', array_slice($zonesRefused, 0, 12)));
// PHP puts UTC in the place of a name in php.ini that is nothing at all, so what it can still hand over & not know is made to happen here, in a
// namespace, where a class is not looked for anywhere else, so it is given a fault it can catch. Where this PHP lists a name it cannot read,
// that name is set as well, & the kernel's function is asked as it is.
eval('namespace zone; interface Throwable {} class Fault extends \Exception implements Throwable {} class DateTimeZone extends \DateTimeZone {}');
standInFor('zone', array('date_default_timezone_get'));
liftFunctionsInto('zone', $kernelFile, array('verifyTime'), array());
// Asks for the time where the zone is not one PHP knows. Gives back what went wrong, or nothing where the zone is said not to be known & the day & the
// time are told in UTC.
$unknownZoneSaid = function ($zoneSet, $zoneHook) {
  date_default_timezone_set($zoneSet);
  setHooks(($zoneHook === NULL) ? array() : array('date_default_timezone_get' => $zoneHook));
  try { $answer = array_slice(($zoneHook === NULL) ? verifyTime() : zone\verifyTime(), 0, 3); }
  catch (Throwable $thrown) { $answer = array('it threw', $thrown->getMessage()); }
  setHooks(array());
  date_default_timezone_set('UTC');
  return ($answer === array(FALSE, date('m_d_y'), date('F j, Y, g:i a'))) ? '' : $zoneSet.' '.json_encode($answer); };
$said = $unknownZoneSaid('Asia/Tokyo', function () { return array('answer', 'Nowhere/At_All'); });
check('1.3 a zone PHP cannot open is not known, & the day & the time are told in UTC', $said === '', $said);
$said = $unknownZoneSaid('Asia/Tokyo', function () { throw new zone\Fault('Timezone database is corrupt.'); });
foreach (array_diff($namesBeside, $olderNames) as $zoneName) $said .= $unknownZoneSaid($zoneName, NULL);
check('1.4 & neither is one PHP cannot read, which throws as it is asked for'.(count($namesBeside) > count($olderNames) ? ', as '.implode(' & ', array_diff($namesBeside, $olderNames)).' do here' : ''), $said === '', $said);
date_default_timezone_set($zoneBefore);


// Part 2. The pair of tokens. The kernel issues one on a day this suite names, & is handed it back on others.
$SecretKey = bin2hex(random_bytes(32));
$UniqueDailyLogHash = TRUE;
$_SERVER['SERVER_NAME'] = 'one.example';
// Hands the kernel a pair on a day, as a request does, & gives back whether it took it, the pair it gave back & what it named: the day's folder,
// the session's, the two together & the logfile.
function present($tokenOne, $tokenTwo, $dayAsked) {
  global $Date, $TestLog;
  $Date = $dayAsked;
  $TestLog = array();
  list ($pairIsUsable, $givenOne, $givenTwo) = verifyTokens($tokenOne, $tokenTwo);
  list ($namesAreUsable, $dayName, $sessionName, $bothNames, $logName) = verifySesHash($givenOne);
  return array('Usable' => ($pairIsUsable === TRUE && $namesAreUsable === TRUE), 'Pair' => array((string)$givenOne, (string)$givenTwo), 'Day' => $dayName, 'Session' => $sessionName, 'Both' => $bothNames, 'Log' => $logName, 'Said' => implode(' | ', $TestLog)); }
// What v5.1.8 named a day's folder, a session's & a day's logfile, worked out here on its own.
function namedAsBefore($tokenOne, $dayNamed, $serverName) {
  global $SecretKey;
  $dayName = substr(hash_hmac('sha256', 'HRC2-DAILY|'.$dayNamed.'|'.$serverName, $SecretKey), -18);
  return array($dayName, substr(hash_hmac('sha256', 'HRC2-SESSION|'.$dayName.'|'.$tokenOne, $SecretKey), -18), substr(hash_hmac('sha256', 'HRC2-LOG|HRC2-DAILY|'.$dayNamed.'|'.$serverName, $SecretKey), -18)); }

$first = present('', '', '12_23_26');
list ($pairOne, $pairTwo) = $first['Pair'];
check('2.1 a first visit is given a pair, the first 18 digits & the second 64 hexadecimal ones, & is not warned of', $first['Usable'] && preg_match('/^[0-9]{18}$/D', $pairOne) === 1 && preg_match('/^[0-9a-f]{64}$/D', $pairTwo) === 1 && strpos($first['Said'], 'WARNING') === FALSE, json_encode($first));
check('2.2 what it names on the day it began is what v5.1.8 named, so no logfile & no folder is renamed by an update', array($first['Day'], $first['Session'], $first['Log']) === namedAsBefore($pairOne, '12_23_26', 'one.example') && $first['Both'] === $first['Day'].'/'.$first['Session'], json_encode($first));
$foundElsewhere = array();
foreach (array('12_23_26', '12_24_26', '01_01_27', '12_23_27') as $dayAsked) {
  $again = present($pairOne, $pairTwo, $dayAsked);
  if (!$again['Usable'] or $again['Pair'] !== array($pairOne, $pairTwo) or $again['Both'] !== $first['Both'] or $again['Said'] !== '') $foundElsewhere[] = $dayAsked.' '.json_encode($again); }
check('2.3 the pair opens the same folder on the day it began, the next, the next year & a year on, & comes back as it was sent', $foundElsewhere === array(), implode(' ', $foundElsewhere));
$logsNamed = array(present($pairOne, $pairTwo, '12_23_26')['Log'], present($pairOne, $pairTwo, '12_24_26')['Log']);
check('2.4 & the logfile is still each day\'s own', $logsNamed === array(namedAsBefore($pairOne, '12_23_26', 'one.example')[2], namedAsBefore($pairOne, '12_24_26', 'one.example')[2]) && $logsNamed[0] !== $logsNamed[1], json_encode($logsNamed));
$UniqueDailyLogHash = FALSE;
check('2.5 unless an administrator has it keep one name, which it does', present($pairOne, $pairTwo, '12_23_26')['Log'] === present($pairOne, $pairTwo, '12_24_26')['Log']);
$UniqueDailyLogHash = TRUE;
$second = present('', '', '12_24_26');
check('2.6 a session that begins the day after has a folder of that day\'s', $second['Usable'] && $second['Day'] === namedAsBefore('', '12_24_26', 'one.example')[0] && $second['Day'] !== $first['Day'] && $second['Session'] !== $first['Session'], json_encode($second));
// Everything a pair can be handed back as but itself. Each is refused whole, warned of & given a session of its own, which begins on the day asked.
$changedPairs = array('another session\'s second token' => array($pairOne, $second['Pair'][1]), 'another session\'s first token' => array($second['Pair'][0], $pairTwo),
  'the next day\'s date in it' => array($pairOne, '122426'.substr($pairTwo, 6)), 'a first token one higher' => array((string)((int)$pairOne + 1), $pairTwo),
  'its last character changed' => array($pairOne, substr($pairTwo, 0, 63).($pairTwo[63] === '0' ? '1' : '0')), 'its last character gone' => array($pairOne, substr($pairTwo, 0, 63)),
  'a character more' => array($pairOne, $pairTwo.'0'), 'its letters in capitals' => array($pairOne, strtoupper($pairTwo)), 'no second token' => array($pairOne, ''),
  'a second token v5.1.8 signed, which says no day' => array($pairOne, hash_hmac('sha256', $pairOne, $SecretKey)));
// One pair in very many holds no letter at all, so it has none to change.
if (strtoupper($pairTwo) === $pairTwo) unset($changedPairs['its letters in capitals']);
$opened = array();
foreach ($changedPairs as $changedAs => list ($sentOne, $sentTwo)) {
  $answer = present($sentOne, $sentTwo, '12_24_26');
  if (!$answer['Usable'] or $answer['Pair'][0] === $sentOne or $answer['Pair'][1] === $sentTwo or in_array($answer['Session'], array($first['Session'], $second['Session']), TRUE) or $answer['Day'] !== $second['Day']
    or strpos($answer['Said'], 'WARNING!!! A session token arrived & did not verify, so a new session was issued.') !== 0) $opened[] = $changedAs.': '.json_encode($answer); }
check('2.7 a pair changed in any of '.count($changedPairs).' ways opens nothing, is warned of & is given a new session', $opened === array(), implode(' ', $opened));
$keptKey = $SecretKey;
$SecretKey = bin2hex(random_bytes(32));
$answer = present($pairOne, $pairTwo, '12_23_26');
check('2.8 & so does a pair another installation\'s secret signed', $answer['Usable'] && $answer['Pair'][0] !== $pairOne && strpos($answer['Said'], 'WARNING') === 0, json_encode($answer));
$SecretKey = $keptKey;
$raisedByPhp = array();
set_error_handler(function ($errorNumber, $errorText) use (&$raisedByPhp) { $raisedByPhp[] = $errorText; return TRUE; });
$answer = present($pairOne, array($pairTwo), '12_23_26');
restore_error_handler();
check('2.9 & so does one whose second token is sent as a list, of which PHP has nothing to say', $answer['Usable'] && $answer['Pair'][0] !== $pairOne && $raisedByPhp === array(), implode(', ', $raisedByPhp).' '.json_encode($answer));
$_SERVER['SERVER_NAME'] = 'two.example';
$answer = present($pairOne, $pairTwo, '12_24_26');
check('2.10 the server\'s own name still parts one site\'s folders from another\'s', $answer['Usable'] && array($answer['Day'], $answer['Session']) !== array($first['Day'], $first['Session']), json_encode($answer));
$_SERVER['SERVER_NAME'] = 'one.example';
// The pair is judged before the disk is asked anything, so a stranger's token costs a server nothing.
$kernelText = (string)file_get_contents($kernelFile);
$askTheDisk = array();
foreach (array_merge(array('verifyTokens', 'verifySesHash'), functionsHeld($kernelFile, array('signSessionToken'))) as $functionName) {
  $functionText = (preg_match('/^function '.$functionName.'\(.*?^\/\/ \/ -{83}$/ms', $kernelText, $textMatch) === 1) ? $textMatch[0] : '';
  foreach (token_get_all('<?php '.$functionText) as $token) if (is_array($token) && $token[0] === T_STRING && preg_match('/^(is_|file|f?stat$|lstat$|scandir|glob|opendir|readdir|realpath|touch|fopen|mkdir|clearstatcache|readlink)/', $token[1]) === 1 && $token[1] !== 'is_string') $askTheDisk[] = $functionName.'() calls '.$token[1].'()';
  if ($functionText === '') $askTheDisk[] = $functionName.'() was not found'; }
check('2.11 neither half is held to anything on the disk', $askTheDisk === array(), implode(', ', $askTheDisk));


// Part 3. What a workflow's step names, counted in characters. A character of Japanese takes three bytes & an emoji four.
if (is_file($workflowFile)) {
  liftFunctions($workflowFile, array_merge(functionsHeld($workflowFile, array('textIsWithin')), array('parseByteSize', 'normalizeStepFilter', 'normalizeStepOptions')), array());
  $nameSchema = array('Filename' => array('Type' => 'name', 'Default' => ''));
  $nameIsTaken = function ($nameGiven) use ($nameSchema) {
    list ($isUsable, $optionsKept) = normalizeStepOptions(1, 'Convert', array('Filename' => $nameGiven), $nameSchema);
    return ($isUsable === TRUE && isset($optionsKept['Filename']) && $optionsKept['Filename'] === $nameGiven); };
  $japanese = "\u{65E5}";
  $emoji = "\u{1F600}";
  check('3.1 a name of 64 characters of three bytes each is taken, & one of 65 is not', $nameIsTaken(str_repeat($japanese, 64)) && !$nameIsTaken(str_repeat($japanese, 65)));
  check('3.2 & so it is with characters of one byte', $nameIsTaken(str_repeat('a', 64)) && !$nameIsTaken(str_repeat('a', 65)) && $nameIsTaken(''));
  check('3.3 a name no disk could keep with an extension & a number behind it is not taken, which only one of 61 emoji or more is', $nameIsTaken(str_repeat($emoji, 60)) && !$nameIsTaken(str_repeat($emoji, 61)));
  $namesTaken = array_values(array_filter(array('a/b', 'a\\b', '.hidden', "a\nb", "a\n", "a\0b", "a\x7Fb", "\xFF\xFE", str_repeat($japanese, 3).'/'), $nameIsTaken));
  check('3.4 a slash, a backslash, a dot before it & a control character are each refused as before, & so is what is not UTF-8', $namesTaken === array(), json_encode($namesTaken, JSON_INVALID_UTF8_SUBSTITUTE));
  $filterIsTaken = function ($filterKey, $patternGiven) {
    list ($isUsable, $filterKept) = normalizeStepFilter(1, array($filterKey => $patternGiven), array());
    return ($isUsable === TRUE && $filterKept[$filterKey] === $patternGiven); };
  check('3.5 a Glob of 128 such characters is taken, & one of 129 is not', $filterIsTaken('Glob', str_repeat($japanese, 128)) && !$filterIsTaken('Glob', str_repeat($japanese, 129)) && !$filterIsTaken('Glob', ''));
  check('3.6 & so is a Regex of 256, & not of 257', $filterIsTaken('Regex', '/'.str_repeat($japanese, 253).'/u') && !$filterIsTaken('Regex', '/'.str_repeat($japanese, 254).'/u')); }


// Part 4. What verifyFile() does with a file that is gone, & the name it gives a result. Each function is the Engine's where it holds one, & the
// application's own where its core still does, so the same is asked of both.
$verifyingFunctions = array('dangerousFileNames', 'extensionIsHandled', 'extensionIsDangerous', 'findFreeOutputName', 'verifyFile', 'takeFilesLeftOut');
$engineHolds = functionsHeld($engineFile, $verifyingFunctions);
$coreHolds = array_values(array_diff(functionsHeld($entryFile, $verifyingFunctions), $engineHolds));
if (in_array('verifyFile', array_merge($engineHolds, $coreHolds), TRUE)) {
  liftFunctions($kernelFile, array('identifyRunningAccount', 'pathIsTrustedByRoot', 'folderIsHeldForRoot', 'openFileWithoutFollowing', 'temporaryPathBeside', 'copyFileWithoutFollowing'), array('rename', 'unlink'));
  if ($engineHolds !== array()) liftFunctions($engineFile, $engineHolds, array('unlink'));
  if ($coreHolds !== array()) liftFunctions($entryFile, $coreHolds, array('unlink'));
  // A name is taken as well where a file still being made holds it, from HRConvert2 v4.5.1, which the tree's own functions say.
  $ConvertLoc = makeFolder(scratchPath('data'), 0700);
  $SesHash = 'day';
  $PermissionLevels = 0755;
  liftToolFolders($tree);
  $ConvertDir = makeFolder(scratchPath('session'), 0700).'/';
  $ConvertTempDir = makeFolder(scratchPath('staged'), 0700).'/';
  $Allowed = array('png', 'gif', 'gz', 'zip', 'txt', 'js');
  $DangerousFiles = array(NULL, '.js');
  $EngineSettingNames = array('AllowedExtensions' => 'Allowed', 'DangerousFiles' => 'DangerousFiles');
  // Asks for one file as an operation does. Gives back whether it may go on, the name of its result, what was logged, what a halt said & who is left out.
  function askFor($fileName, $resultName, $resultExtension, $clean = TRUE, $copy = TRUE, $skip = FALSE) {
    global $TestLog;
    $TestLog = array();
    $halted = '';
    $fileIsVerified = NULL;
    $verifiedFilename = '';
    try { list ($fileIsVerified, $pathname, $oldPathname, $oldExtension, $newPathname, $verifiedFilename) = verifyFile($fileName, $resultName, $resultExtension, $clean, $copy, $skip); }
    catch (RuntimeException $thrown) { $halted = $thrown->getMessage(); }
    return array('Verified' => $fileIsVerified, 'Result' => $verifiedFilename, 'Said' => implode(' | ', $TestLog), 'Halted' => $halted, 'LeftOut' => function_exists('takeFilesLeftOut') ? takeFilesLeftOut() : array()); }
  $namesWrong = array();
  foreach (array(array('v1.pngs.png', 'gif', 'v1.pngs.gif'), array('Photo.PNG', 'gif', 'Photo.gif'), array('backup.tar.gz', 'zip', 'backup.tar.zip'), array('a.png.png', 'gif', 'a.png.gif'),
    array("\u{5199}\u{771F}.png", 'gif', "\u{5199}\u{771F}.gif"), array('0.png', 'gif', '0.gif'), array('plain.txt', 'gif', 'plain.gif'), array('named.txt', 'zip', '0.zip', '0')) as $nameRow) {
    list ($sourceName, $resultExtension, $nameExpected, $nameGiven) = array_pad($nameRow, 4, '');
    writeScratchFile($ConvertDir.$sourceName, 'contents', 0600);
    $answer = askFor($sourceName, $nameGiven, $resultExtension);
    if ($answer['Verified'] !== TRUE or $answer['Result'] !== $nameExpected) $namesWrong[] = $sourceName.' gave '.$answer['Result'].' & not '.$nameExpected.' '.$answer['Said'].$answer['Halted']; }
  check('4.1 a result with no name of its own is named for its file, which loses its last extension & nothing else, & 0 is a name as any other', $namesWrong === array(), implode(', ', $namesWrong));
  $answers = array();
  writeScratchFile($ConvertDir.'one.txt', 'one', 0600);
  writeScratchFile($ConvertDir.'three.txt', 'three', 0600);
  foreach (array('one.txt', 'two.txt', 'three.txt') as $sourceName) $answers[$sourceName] = askFor($sourceName, '', 'gif');
  check('4.2 of three files with the second gone, the first & the third are ready', $answers['one.txt']['Verified'] === TRUE && $answers['three.txt']['Verified'] === TRUE && $answers['one.txt']['LeftOut'] === array() && $answers['three.txt']['LeftOut'] === array(), json_encode($answers));
  check('4.3 the second is refused with a warning that names it, & nothing halts', $answers['two.txt']['Verified'] === FALSE && $answers['two.txt']['Halted'] === '' && $answers['two.txt']['Said'] === 'WARNING!!! The file two.txt is not in this session & was refused.', json_encode($answers['two.txt']));
  check('4.4 & whoever answers the user is told its name, once', $answers['two.txt']['LeftOut'] === array('two.txt') && function_exists('takeFilesLeftOut') && takeFilesLeftOut() === array(), json_encode($answers['two.txt']));
  writeScratchFile($ConvertTempDir.'staged-before.txt', 'a copy an earlier request staged', 0600);
  $answer = askFor('staged-before.txt', 'made', 'zip', FALSE);
  check('4.5 a file that is gone is refused so, though an earlier request staged a copy of it', $answer['Verified'] === FALSE && $answer['Said'] === 'WARNING!!! The file staged-before.txt is not in this session & was refused.' && $answer['LeftOut'] === array('staged-before.txt'), json_encode($answer));
  $answer = askFor('two.txt', '', '', FALSE, FALSE, TRUE);
  check('4.6 & is no fault where the caller says it need not have been staged, as a scan does', $answer['Verified'] === TRUE && $answer['Said'] === '' && $answer['LeftOut'] === array(), json_encode($answer));
  writeScratchFile($ConvertDir.'stuck.txt', 'stuck', 0600);
  makeFolder($ConvertTempDir.'stuck.txt', 0700);
  $answer = askFor('stuck.txt', '', 'gif');
  check('4.7 a stale staged copy that cannot be deleted costs that file alone, with error 14001', $answer['Verified'] === FALSE && $answer['Halted'] === '' && strpos($answer['Said'], 'ERROR!!! 14001, Could not delete stale file ') === 0 && $answer['LeftOut'] === array('stuck.txt'), json_encode($answer));
  $answer = askFor('one.txt', 'page', 'js');
  check('4.8 an output format on the list of dangerous ones halts, as it did, because that is the configuration\'s fault & no file\'s', strpos($answer['Halted'], '14003') !== FALSE, json_encode($answer));
  // What an application prints of a name is markup, & the name is a user's. sanitize() leaves none of these characters in one, so this is the second thing that does.
  if (functionsHeld($entryFile, array('leftOutNoticeLines')) !== array()) {
    liftFunctions($entryFile, array('leftOutNoticeLines'), array());
    $FilesLeftOut = array('a"b<c>&d\'ERROR!!!.txt', 'plain.txt', 'plain.txt');
    $noticeLines = leftOutNoticeLines();
    check('4.9 a name is escaped where it is printed, so it is neither markup nor the tag an interface reads as an error, & each is named once', $noticeLines === array('<hrc2-notice data-kind="left-out" data-file="a&quot;b&lt;c&gt;&amp;d&#039;ERROR&#33;&#33;&#33;.txt" data-lacks=""></hrc2-notice>',
      '<hrc2-notice data-kind="left-out" data-file="plain.txt" data-lacks=""></hrc2-notice>') && leftOutNoticeLines() === array(), json_encode($noticeLines)); } }


// Parts 5 to 7 ask an application that converts files. One that takes no such request is held to the parts above.
$contractText = (string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php');
if (preg_match('/^\$EngineApplicationName = \'([A-Za-z0-9]+)\';$/m', $contractText, $nameMatch) !== 1) testStop($tree.' holds no contract that names its application.');
$entryText = (string)@file_get_contents($entryFile);
if (strpos($entryText, '$_POST[\'convertSelected\']') === FALSE or strpos($entryText, '$_POST[\'workflowPreviewDocument\']') === FALSE) {
  check('the '.$nameMatch[1].' takes no request to convert a file, so nothing more is asked of it', is_file($entryFile));
  finish('test_sessions'); }
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account to serve the application as. Parts 1 to 4 ran, & nothing after them.');
requireSandboxAs($webAccount['uid'], $webAccount['gid'], 'www-data');

// Sends one request of a session to one of the two servers, as a page sends a form, & gives back the lines of the answer.
function ask($served, $pair, $fields, $files = array()) {
  global $applicationName, $entryPoint;
  list ($status, $headerLines, $answer) = askServed($served, '/HRProprietary/'.$applicationName.'/'.$entryPoint.'?noGui=1', array_merge(array('Token1' => $pair[0], 'Token2' => $pair[1]), $fields), $files);
  return array_values(array_filter(array_map('trim', explode("\n", $answer)), function ($line) { return ($line !== '' && stripos($line, '<!DOCTYPE') !== 0); })); }
// The files an answer names, each on a line of its own, & the files it says were left out.
function filesNamed($lines) { return array_values(preg_grep('/^[^<>]+$/', preg_grep('/ERROR!!!/', $lines, PREG_GREP_INVERT))); }
function filesLeftOut($lines) {
  $names = array();
  foreach ($lines as $line) if (preg_match('/^<hrc2-notice data-kind="left-out" data-file="([^"<>]*)" data-lacks=""><\/hrc2-notice>$/D', $line, $found) === 1) $names[] = html_entity_decode($found[1], ENT_QUOTES, 'UTF-8');
  return $names; }
// The files the application lists for a session. A preview of a workflow that selects every file names them, & runs nothing.
function listed($served, $pair) {
  $document = json_encode(array('Format' => 'HRProprietary Workflow', 'Version' => 1, 'Name' => 'List', 'Steps' => array(array('Operation' => 'Select'))));
  $lines = ask($served, $pair, array('workflowPreviewDocument' => $document));
  foreach ($lines as $line) {
    $reply = json_decode($line, TRUE);
    if (isset($reply['Workflow']['Steps'][0]['Takes'])) return $reply['Workflow']['Steps'][0]['Takes']; }
  // An application may refuse a request whose pair does not verify, as HRConvert2 does from its v4.5.0. One that is refused is told of no file.
  return (preg_grep('/ERROR!!!/', $lines) !== array()) ? array() : array('no answer'); }
// Every folder a session has, in the data location & in the served one. A folder kept beside a session has a name with a dot before it.
function sessionFolders($location) { return array_values(preg_grep('/\/\.[^\/]*$/', glob($location.'/*/*', GLOB_ONLYDIR), PREG_GREP_INVERT)); }
// Makes a session's folder as old as one nothing has gone into for a time, which is what the sweep reads.
function madeOlder($folders, $minutes) { foreach ($folders as $folder) if (!touch(mustBeInstallFolder($folder), time() - $minutes * 60)) testStop($folder.' could not be made older.'); }
// The warnings & errors logged since this was last asked, for a check that fails to show. No listener runs here, so what is said of that is left out.
function newFaults() {
  global $ConvertLoc, $LinesRead;
  $lines = '';
  foreach (glob($ConvertLoc.'/Logs/*.txt') as $logFile) {
    $logText = (string)file_get_contents($logFile);
    $lines .= substr($logText, isset($LinesRead[$logFile]) ? $LinesRead[$logFile] : 0);
    $LinesRead[$logFile] = strlen($logText); }
  return implode(' | ', array_slice(preg_grep('/Core Manager listener|resource scope/', preg_grep('/WARNING!!!|ERROR!!!/', explode("\n", $lines)), PREG_GREP_INVERT), -6)); }

// The application is installed, with one definition more for ScanCore, & served twice. The one zone is twelve hours behind UTC & the other
// fourteen ahead of it, so at no hour of any day is it one date in both.
list ($applicationName, $entryPoint, $hosted) = hostApplication($tree);
$configFile = mustBeInstallFolder($hosted.'/Resources/config.php');
$configText = (string)@file_get_contents($configFile);
if (preg_match('/^\$ConvertLoc = \'(\/DATA\/[A-Za-z0-9]+)\';/m', $configText, $locationMatch) !== 1) testStop('The configuration names no data location this suite can read.');
$ConvertLoc = mustBeInstallFolder($locationMatch[1]);
// What the parts below rest on is set here, whatever the application ships.
foreach (array('DeleteThreshold' => '60', 'EnableWorkflows' => 'TRUE', 'AllowUserVirusScan' => 'TRUE', 'VirusScan' => 'FALSE', 'EnableAuthentication' => 'FALSE') as $settingName => $settingValue) {
  $configText = (string)preg_replace('/^\$'.$settingName.' = [^;]*;/m', '$'.$settingName.' = '.$settingValue.';', $configText, 1, $settingsFound);
  if ($settingsFound !== 1) testStop('The configuration has no $'.$settingName.' for this suite to set.'); }
if (file_put_contents($configFile, $configText) === FALSE) testStop('The configuration could not be written.');
$markedContents = 'This file is marked by the suite of a session, & is nothing else.';
$definitionsPath = mustBeInstallFolder($hosted.'/Resources/Pipelines/ScanCore/ScanCore/ScanCore_Combined_Definitions.def');
$scanCoreIsHere = (is_file($definitionsPath) && file_put_contents($definitionsPath, 'sha256 Test.Marked.Session = '.hash('sha256', $markedContents).' src=test_sessions added=2026-12-23 confidence=high'."\n", FILE_APPEND) !== FALSE);
list ($fixStatus, $fixSaid) = runHosted($hosted, $entryPoint, array('-fp'));
if (!is_file($ConvertLoc.'/Application/'.$entryPoint)) testStop('The application could not be installed. '.substr($fixSaid, -1500));
$installSecret = readInstallSecret($ConvertLoc.'/Secrets/'.$applicationName.'-secret.php');
$LinesRead = array();
$todayServed = startServing($webAccount, array('date.timezone' => 'Etc/GMT+12'));
$tomorrowServed = startServing($webAccount, array('date.timezone' => 'Pacific/Kiritimati'));
$dayBegan = (new DateTime('now', new DateTimeZone('Etc/GMT+12')))->format('m_d_y');
$dayAfter = (new DateTime('now', new DateTimeZone('Pacific/Kiritimati')))->format('m_d_y');

// The conversion this machine has a tool for, found in a session of its own that nothing below asks about.
$picture = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAIAAAACUFjqAAAAEklEQVR4nGP8z4APMOGVHbHSAEEsAROxCnMTAAAAAElFTkSuQmCC');
$conversions = array(array('png', 'gif', $picture), array('srt', 'vtt', "1\n00:00:01,000 --> 00:00:02,000\nA line\n"), array('svg', 'png', '<svg xmlns="http://www.w3.org/2000/svg" width="9" height="9"><rect width="9" height="9"/></svg>'), array('txt', 'odt', 'A line.'));
$inputFormat = $outputFormat = $inputContents = '';
$lines = array();
$tryPair = issueTokens($tree, $installSecret, $dayBegan);
foreach ($conversions as list ($fromFormat, $toFormat, $contents)) {
  ask($todayServed, $tryPair, array(), array('try.'.$fromFormat => $contents));
  $lines = ask($todayServed, $tryPair, array('convertSelected' => 'try.'.$fromFormat, 'extension' => $toFormat, 'userconvertfilename' => 'made-'.$toFormat));
  if (filesNamed($lines) === array('made-'.$toFormat.'.'.$toFormat)) {
    list ($inputFormat, $outputFormat, $inputContents) = array($fromFormat, $toFormat, $contents);
    break; } }
if ($inputFormat === '') testStop('This machine has none of ImageMagick, FFMPEG, Inkscape & LibreOffice as the application asks for them, so nothing here can be converted. It answered '.json_encode($lines).' '.newFaults());
$foldersBefore = array(count(sessionFolders($ConvertLoc.'/Sessions')), count(sessionFolders($hosted.'/DATA')));


// Part 5. The turn of the day. A visitor uploads two files, the server's day turns, & the page is still open.
newFaults();
$pair = issueTokens($tree, $installSecret, $dayBegan);
$otherPair = issueTokens($tree, $installSecret, $dayBegan);
$sourceName = 'kept.'.$inputFormat;
$markedName = ($inputFormat === 'txt') ? 'marked.zip' : 'marked.txt';
ask($todayServed, $pair, array(), array($sourceName => $inputContents, $markedName => $markedContents));
check('5.1 two files a visitor uploads are listed on the day the session began', listed($todayServed, $pair) === array($sourceName, $markedName), json_encode(listed($todayServed, $pair)).' '.newFaults());
check('5.2 & on the next, to the same page', $dayBegan !== $dayAfter && listed($tomorrowServed, $pair) === array($sourceName, $markedName), json_encode(listed($tomorrowServed, $pair)).' '.newFaults());
$lines = ask($tomorrowServed, $pair, array('convertSelected' => $sourceName, 'extension' => $outputFormat, 'userconvertfilename' => 'made'));
check('5.3 & converted, here from '.$inputFormat.' to '.$outputFormat, filesNamed($lines) === array('made.'.$outputFormat) && in_array('made.'.$outputFormat, listed($todayServed, $pair), TRUE), json_encode($lines).' '.newFaults());
ask($tomorrowServed, $pair, array('filesToScan' => $markedName, 'userscantype' => 'scancore'));
$reports = glob($hosted.'/DATA/*/*/User_Consolidated_Virus_Scan_Report.txt');
$reportText = ($reports === array() or !$scanCoreIsHere) ? '' : (string)file_get_contents(end($reports));
check('5.4 & scanned, by a scanner that read the file, for it found what this suite marked it with', strpos($reportText, 'Potentially infected file detected at '.$markedName.'!') !== FALSE, substr(str_replace("\n", ' | ', $reportText), 0, 700).' '.newFaults());
check('5.5 the session has one folder where files are kept, & one where they are served from', array(count(sessionFolders($ConvertLoc.'/Sessions')) - $foldersBefore[0], count(sessionFolders($hosted.'/DATA')) - $foldersBefore[1]) === array(1, 1), json_encode(array(sessionFolders($ConvertLoc.'/Sessions'), sessionFolders($hosted.'/DATA'))));
$logsWritten = array_map('basename', glob($ConvertLoc.'/Logs/*Web*.txt'));
$daysLogged = array_map(function ($logName) { return (preg_match('/_([0-9]{2}_[0-9]{2}_[0-9]{2})(?:_|\.)/', $logName, $dayMatch) === 1) ? $dayMatch[1] : $logName; }, $logsWritten);
check('5.6 while each day has a logfile of its own, named for it', count($daysLogged) > 1 && $daysLogged === array_unique($daysLogged) && in_array($dayBegan, $daysLogged, TRUE), json_encode($logsWritten));
$seenByOthers = array();
foreach (array('the second token of another session' => array($pair[0], $otherPair[1]), 'the first token of another session' => array($otherPair[0], $pair[1]), 'a pair of another session' => $otherPair, 'the next day\'s date written into it' => array($pair[0], str_replace('_', '', $dayAfter).substr($pair[1], 6))) as $sentAs => $sentPair)
  foreach (array($todayServed, $tomorrowServed) as $served) if (listed($served, $sentPair) !== array()) $seenByOthers[] = $sentAs;
check('5.7 no other pair opens it, on either day', $seenByOthers === array(), implode(', ', $seenByOthers));
// What the sweep reads is when something last went into a folder. A page may be open for longer than files are kept while more are uploaded to it, &
// the folder files are served from is touched only as one is staged. So the sweep takes that one folder, & a conversion asked for in the same request
// needs it.
newFaults();
$ownFolders = array_values(array_filter(sessionFolders($hosted.'/DATA'), function ($folder) use ($ConvertLoc, $markedName) { return is_file($ConvertLoc.'/Sessions/'.substr($folder, strpos($folder, '/DATA/') + 6).'/'.$markedName); }));
madeOlder($ownFolders, 90);
$lines = ask($tomorrowServed, $pair, array('convertSelected' => $sourceName, 'extension' => $outputFormat, 'userconvertfilename' => 'later'));
check('5.8 a file the sweep keeps is converted at once, though the session\'s served folder was old enough to be swept', count($ownFolders) === 1 && filesNamed($lines) === array('later.'.$outputFormat), json_encode($lines).' '.newFaults());
madeOlder(sessionFolders($hosted.'/DATA'), 90);
madeOlder(sessionFolders($ConvertLoc.'/Sessions'), 90);
check('5.9 a session older than the sweep keeps is not found again', listed($tomorrowServed, $pair) === array(), json_encode(listed($tomorrowServed, $pair)));
madeOlder(sessionFolders($hosted.'/DATA'), 90);
madeOlder(sessionFolders($ConvertLoc.'/Sessions'), 90);
$lines = ask($tomorrowServed, $pair, array(), array('new.'.$inputFormat => $inputContents));
check('5.10 & the page left open takes an upload at once, into the one folder it has', preg_grep('/ERROR!!!/', $lines) === array() && listed($tomorrowServed, $pair) === array('new.'.$inputFormat) && count(sessionFolders($ConvertLoc.'/Sessions')) === 1, json_encode($lines).' '.json_encode(sessionFolders($ConvertLoc.'/Sessions')).' '.newFaults());


// Part 6. A request for three files, the second of which another page of the session has deleted.
$pair = issueTokens($tree, $installSecret, $dayBegan);
newFaults();
ask($todayServed, $pair, array(), array('a.'.$inputFormat => $inputContents, 'b & co.'.$inputFormat => $inputContents, 'c.'.$inputFormat => $inputContents));
// What the application lists them as, which is what a page asks for them by.
$three = listed($todayServed, $pair);
$goneName = isset($three[1]) ? $three[1] : '';
ask($todayServed, $pair, array('filesToDelete' => $goneName));
$asked = function ($fieldName) use ($three) { return array($fieldName.'[0]' => field($three, 0), $fieldName.'[1]' => field($three, 1), $fieldName.'[2]' => field($three, 2)); };
$lines = ask($todayServed, $pair, array_merge($asked('convertSelected'), array('extension' => $outputFormat)));
check('6.1 three files are asked for & the second is gone: two are converted, & the answer names the one it left out', count($three) === 3 && filesNamed($lines) === array('a.'.$outputFormat, 'c.'.$outputFormat) && filesLeftOut($lines) === array($goneName) && preg_grep('/ERROR!!!/', $lines) === array(), json_encode(array($three, $lines)));
check('6.2 & so does the log', strpos(newFaults(), 'WARNING!!!') !== FALSE && strpos((string)implode('', array_map('file_get_contents', glob($ConvertLoc.'/Logs/*.txt'))), 'The file '.$goneName.' is not in this session & was refused.') !== FALSE);
$lines = ask($todayServed, $pair, $asked('download'));
$servedNames = array_map('basename', glob($hosted.'/DATA/*/*/[ac].'.$inputFormat));
sort($servedNames);
check('6.3 the two that are there are handed over for a download, & the answer names the one that is not', $servedNames === array('a.'.$inputFormat, 'c.'.$inputFormat) && filesLeftOut($lines) === array($goneName) && preg_grep('/ERROR!!!/', $lines) === array(), json_encode(array($servedNames, $lines)));
foreach (array('6.4 the one that is gone, asked for alone, is a conversion that failed, & is named' => array('convertSelected' => $goneName, 'extension' => $outputFormat), '6.5 & a download that failed' => array('download' => $goneName)) as $label => $fields) {
  $lines = ask($todayServed, $pair, $fields);
  check($label, count(preg_grep('/ERROR!!!/', $lines)) === 1 && filesNamed($lines) === array() && filesLeftOut($lines) === array($goneName), json_encode($lines)); }


// Part 7. The name a result is given where nobody gave it one.
$pair = issueTokens($tree, $installSecret, $dayBegan);
$longName = 'v1.'.$inputFormat.'s.'.$inputFormat;
$loudName = 'LOUD.'.strtoupper($inputFormat);
ask($todayServed, $pair, array(), array($longName => $inputContents, $loudName => $inputContents));
$lines = ask($todayServed, $pair, array('convertSelected' => $longName, 'extension' => $outputFormat));
check('7.1 '.$longName.' becomes v1.'.$inputFormat.'s.'.$outputFormat, filesNamed($lines) === array('v1.'.$inputFormat.'s.'.$outputFormat), json_encode($lines));
$lines = ask($todayServed, $pair, array('convertSelected' => $loudName, 'extension' => $outputFormat));
check('7.2 & '.$loudName.' becomes LOUD.'.$outputFormat, filesNamed($lines) === array('LOUD.'.$outputFormat), json_encode($lines));

$raised = array_filter(array(stopServing($todayServed), stopServing($tomorrowServed)));
check('PHP raised nothing of its own while the application answered', $raised === array(), implode(' | ', $raised));
finish('test_sessions');
