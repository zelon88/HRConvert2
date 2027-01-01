<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 12/23/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application Information ...
// / This application is designed to provide a web-interface for converting file formats
// / on a server for users of any web browser without authentication.
// /
// / File Information ...
// / v4.5.1.
// / This file tests what the core makes of a request, without a web server.
// /
// / Part 1  Every input the core acts on is in the one list of requests that are answered without a page. The core draws a page for a
// /         request that asks it to do nothing, & requestedOperations() lists what does. An input missing from that list is acted on, &
// /         its answer carries a whole page, whose lines an interface takes for the names of files, as a fetch's did until v4.5.0.
// /         Purple_Team NCR-0078. The function is asked about each input the main logic reads, one at a time. It says as well whether a
// /         request acts on a session's files, which the core refuses where the tokens it sent did not verify, so an input that names a
// /         file must say so.
// / Part 2  A rename's pattern is counted in characters, & the administrator's default interface is tried before Default where the one a
// /         user chose cannot be used. NCR-0078.
// / Part 3  Each type --Allowed Conversion Types-- in Resources/config.php lists, taken out in turn. What belongs to it is not run, not
// /         offered to a page & not offered to a workflow, & everything else still is. The pipelines are stand-ins that say they were
// /         reached.
// / Part 4  The lines that tell an interface why a file was refused, & which an operation left out, hold a name that would end one early as
// /         text, & each page has words for every kind.
// / Part 5  Each list of formats Resources/config.php keeps decides what a request gets. A made up format is put in each list in turn, & only
// /         then does the conversion family whose list it is convert it, OCR read or write it, or an archive of files be made in it. A list
// /         this suite does not know fails, so a new one is asked about too. Extract & Preview refuse a format in their own pipelines.
// / Part 6  How the main logic refuses a request for an operation whose tokens did not verify, or that signed nobody in where every visitor
// /         must sign in. NCR-0078. The refusals are read out of the main logic & asked about each kind of request.
// /
// / Each function is lifted out of convertCore.php & the kernel exactly as the tree has it.
// /
// / Run it from the root of the tree, beside convertCore.php.
// /   php Documentation/Build/hrconvert2-test-requests-cli.php
// /
// / It exits zero when every check passed, one when any did not & two when it could not start. It writes no file.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A build tool may only run from the command line, & never on behalf of a web request.
// / Documentation/Build sits inside the web root, so a php file here is EXECUTED by the web server rather than served as text.
if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }
// / PHP_SAPI says which interface php was built to speak & not who started it, so the environment is asked as well.
if (isset($_SERVER['REQUEST_METHOD']) or isset($_SERVER['HTTP_HOST']) or isset($_SERVER['GATEWAY_INTERFACE'])
  or isset($_SERVER['SERVER_SOFTWARE']) or isset($_SERVER['REMOTE_ADDR']) or getenv('APACHE_RUN_USER') !== FALSE) {
  if (!headers_sent()) http_response_code(404);
  die(); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Root is dropped if it was given, the group before the user, because this test has no use for it.
if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
  $targetUid = (int)(getenv('SUDO_UID') !== FALSE ? getenv('SUDO_UID') : 65534);
  $targetGid = (int)(getenv('SUDO_GID') !== FALSE ? getenv('SUDO_GID') : 65534);
  posix_setgid($targetGid > 0 ? $targetGid : 65534);
  posix_setuid($targetUid > 0 ? $targetUid : 65534);
  print('This test does not need root & dropped to uid '.posix_geteuid().'.'.PHP_EOL); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The inputs that ask about workflows, or about one that is running, & name no file. Every other input acts on a session's files.
$inputsThatNameNoFile = array('workflowStatus', 'workflowStop', 'workflowLibrary', 'workflowOperations', 'workflowCheck', 'workflowExport', 'workflowStage');
$EnableMemoryProtection = FALSE;
$checks = $failures = 0;
function purgeSensitiveMemory($isEnabled, &...$variables) { return TRUE; }
function check($label, $passed, $detail = '') { global $checks, $failures; $checks++; if ($passed !== TRUE) { $failures++; print('FAIL  '.$label.($detail === '' ? '' : '  ['.$detail.']').PHP_EOL); } }
$coreText = (string)@file_get_contents('convertCore.php');
// / The main logic is what follows the one line that admits a web request.
$mainStart = strpos($coreText, 'admitWebRequest(basename(__FILE__))');
if ($mainStart === FALSE) { fwrite(STDERR, 'Run this from the root of an HRConvert2 tree. The main logic was not found in convertCore.php.'.PHP_EOL); exit(2); }
preg_match_all('/\$_POST\[\'([A-Za-z0-9]+)\'\]/', substr($coreText, $mainStart), $found);
$inputsActedOn = array_values(array_unique($found[1]));
check('1.1 the main logic reads the inputs this suite asks about', count($inputsActedOn) > 20 && in_array('convertSelected', $inputsActedOn, TRUE) && in_array('userURLDownload', $inputsActedOn, TRUE), implode(', ', $inputsActedOn));
// / A tree without the function holds its list somewhere else, or holds none, so there is nothing here to hold the main logic to.
$functionWasFound = (preg_match('/^function requestedOperations\(.*?^\/\/ \/ -{20,}$/ms', $coreText, $functionFound) === 1);
check('1.2 the core holds one list of what is answered without a page', $functionWasFound);
if ($functionWasFound) {
  eval($functionFound[0]);
  foreach ($inputsActedOn as $inputName) {
    $_POST = array('Token1' => '1', 'Token2' => '2', $inputName => 'x');
    $_FILES = array();
    list ($isRequested, $actsOnFiles) = requestedOperations();
    check('1.3 a request that sends '.$inputName.' is answered without a page', $isRequested === TRUE);
    check('1.4 & is '.(in_array($inputName, $inputsThatNameNoFile, TRUE) ? 'not ' : '').'one that acts on a session\'s files, for '.$inputName, $actsOnFiles === !in_array($inputName, $inputsThatNameNoFile, TRUE)); }
  $_POST = array('Token1' => '1', 'Token2' => '2');
  $_FILES = array('file' => array('name' => 'a.txt'));
  check('1.5 an upload is answered without a page & acts on a session\'s files, by its files alone', requestedOperations() === array(TRUE, TRUE));
  $_FILES = array();
  // / What a page sends when it only wants to be drawn again. The accounts\' own inputs are the Engine\'s, which answers them itself.
  $_POST = array('Token1' => '1', 'Token2' => '2', 'language' => 'de', 'color' => 'blue', 'gui' => 'Default', 'SignInKey' => 'x');
  $_GET = array('showFiles' => '1', 'fileListOnly' => '1', 'noGui' => 'TRUE', 'sort' => 'name');
  check('1.6 a request that only asks for a page is drawn one', requestedOperations() === array(FALSE, FALSE)); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Lifts a function out of a file of the tree, where the file has it. Returns whether it did.
function lift($sourcePath, $functionName) {
  if (function_exists($functionName)) return TRUE;
  if (preg_match('/^function '.preg_quote($functionName, '/').'\(.*?^\/\/ \/ -{20,}$/ms', (string)@file_get_contents($sourcePath), $found) !== 1) return FALSE;
  eval($found[0]);
  return TRUE; }
$warningsRaised = array();
function warningEntry($text) { global $warningsRaised; $warningsRaised[] = (string)$text; return TRUE; }
function errorEntry($text, $number, $isFatal) { global $warningsRaised; $warningsRaised[] = $number.' '.$text; return TRUE; }
function logEntry($text) { return TRUE; }
$kernel = 'Resources/Kernel/kernel.php';
$core = 'convertCore.php';
$DirSep = DIRECTORY_SEPARATOR;
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 2. A pattern in Japanese is three bytes to a character. The kernel's own sanitize() cleans it, as it cleans one from a page.
foreach (array('redeclare', 'sanitizeString', 'sanitize', 'getExtension') as $functionName) if (!lift($kernel, $functionName)) { fwrite(STDERR, $functionName.'() was not found in the kernel.'.PHP_EOL); exit(2); }
if (!lift($core, 'sanitizeNamePattern') or !lift($core, 'verifyGui')) { fwrite(STDERR, 'sanitizeNamePattern() or verifyGui() was not found in convertCore.php.'.PHP_EOL); exit(2); }
$longPattern = str_repeat('写', 61).'{n}';
check('2.1 a pattern of 64 characters is taken, whatever alphabet it is in', sanitizeNamePattern($longPattern) === array($longPattern, TRUE), json_encode(sanitizeNamePattern($longPattern)));
check('2.2 & one of 65 is refused', sanitizeNamePattern('写'.$longPattern) === array('', FALSE) && sanitizeNamePattern(str_repeat('a', 65)) === array('', FALSE));
check('2.3 & so is one that is not UTF-8, & one that ends its line', sanitizeNamePattern("a\xC3{n}") === array('', FALSE) && sanitizeNamePattern("a{n}\n") === array('', FALSE));
$SupportedGuis = array('Default', 'Original', 'Gone');
$AllowUserSelectableGui = TRUE;
$CoreLoaded = TRUE;
$RequiredGuiVersion = '';
$ColorToUse = $ButtonStyle = '';
if (preg_match('/^  \$RequiredGuiVersion = \'v?([^\']+)\';$/m', $coreText, $versionFound) === 1) $RequiredGuiVersion = $versionFound[1];
foreach (array('Original', 'Default') as $DefaultGui) {
  $GUI = 'Gone';
  list ($guiIsSet, $guiInUse) = verifyGui();
  check('2.4 where the interface a user chose cannot be used, the administrator\'s, '.$DefaultGui.', is', $guiIsSet === TRUE && $guiInUse === $DefaultGui, json_encode(array($guiIsSet, $guiInUse, array_slice($warningsRaised, -2)))); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 3. Every pipeline is installed here, may be offered & says that it was reached, so only the type decides.
$pipelinesReached = array();
$pipelineWasGiven = array();
function runOperationPipeline($family) { global $pipelinesReached, $pipelineWasGiven; $pipelinesReached[] = $family; $pipelineWasGiven = func_get_args(); return array(TRUE, FALSE, array('made.txt')); }
function dispatchOperationPipeline($operation, $family) { global $pipelinesReached; $pipelinesReached[] = $family; return array(TRUE, FALSE, array('made.jpg')); }
function familyHasPipeline() { return TRUE; }
function runConversion($family, $pathname, $newPathname, $extension) { global $pipelinesReached; $pipelinesReached[] = $family; return array(TRUE, FALSE, $newPathname, $extension, 'made', 0); }
function operationPipelineIsOffered() { return TRUE; }
function pipelineIsOffered() { return TRUE; }
function filesPipelineIsInstalled() { return TRUE; }
function offeredScanners() { return array('scancore'); }
function operationFamilyFormats($family) { return array('zip', 'tar'); }
function extractOperationFormats() { return array('zip'); }
function metadataOperationFormats() { return array('png'); }
function previewOperationFormats() { return array('obj'); }
function applicationFileTypes() { return array(); }
function offeredConversionFamilies() { return array('Document' => array(array('txt'), array('pdf'))); }
function convertOperationGroups() { return array(); }
function applicationConversionFamilies() { return array('Document' => array(array('txt'), array('pdf'))); }
$PipelineCoreActive = $AllowUserIdentify = $AllowUserVirusScan = TRUE;
$ArchiveArray = array('zip', 'tar');
$DocumentOutputArray = array('txt', 'pdf');
$PDFWorkArr = array('pdf', 'png');
$allTypes = $Pipelines = array();
if (preg_match('/^\$SupportedConversionTypes = array\(([^)]*)\);$/m', (string)@file_get_contents('Resources/config.php'), $typesFound) === 1) $allTypes = array_map(function ($typeText) { return trim($typeText, " '"); }, explode(',', $typesFound[1]));
check('3.0 config.php lists the types a request may ask for', count($allTypes) > 10 && array_diff(array('Document', 'OCR', 'Archive', 'Model', 'Image'), $allTypes) === array(), implode(', ', $allTypes));
$allFamilies = array_values(array_diff($allTypes, array('OCR')));
foreach ($allFamilies as $family) $Pipelines[$family] = array('Kind' => 'conversion', 'Family' => $family);
foreach (array('operationTypeIsAllowed', 'operationMayRun', 'offeredOperations', 'operationMayWrite', 'ocrOperationFormats', 'pipelineCoreList') as $functionName) lift($core, $functionName);
foreach (array('offeredConversionTypes', 'archiveOperationFormats', 'applicationOperations', 'convert', 'invokeArchiveOperation', 'invokeExtractOperation', 'invokeOcrOperation', 'invokePreviewOperation') as $functionName)
  if (!lift($core, $functionName)) { fwrite(STDERR, $functionName.'() was not found in convertCore.php.'.PHP_EOL); exit(2); }
// / What belongs to each type, by the names a workflow & a page know the operations by.
$belongsTo = array('Archive' => array('Archive', 'Extract'), 'OCR' => array('OCR'), 'Document' => array('OCR'), 'Model' => array('Preview'));
$adapters = array('Archive' => 'invokeArchiveOperation', 'Extract' => 'invokeExtractOperation', 'OCR' => 'invokeOcrOperation', 'Preview' => 'invokePreviewOperation');
$fileFor = array('Archive' => 'a.txt', 'Extract' => 'a.zip', 'OCR' => 'a.png', 'Preview' => 'a.obj');
foreach (array_merge(array(''), $allTypes) as $typeTakenOut) {
  $SupportedConversionTypes = array_values(array_diff($allTypes, array($typeTakenOut)));
  $mayNotRun = $belongsTo[$typeTakenOut] ?? array();
  $with = $typeTakenOut === '' ? 'every type allowed' : $typeTakenOut.' taken out';
  $workflowOffers = applicationOperations()['Operations'];
  $pageOffers = function_exists('offeredOperations') ? offeredOperations() : array();
  foreach ($adapters as $operationName => $adapterName) {
    $isRefused = in_array($operationName, $mayNotRun, TRUE);
    $pipelinesReached = $warningsRaised = array();
    list ($succeeded, $failed, $made) = $adapterName(array($fileFor[$operationName]), array());
    check('3.1 with '.$with.', '.$operationName.' is '.($isRefused ? 'not run, & the log says why' : 'run'), $isRefused ? ($succeeded === FALSE && $failed === TRUE && $made === array() && $pipelinesReached === array() && count(preg_grep('/^'.$operationName.' was requested & --Allowed Conversion Types--/', $warningsRaised)) === 1)
      : ($succeeded === TRUE && count($pipelinesReached) === 1), json_encode(array($succeeded, $pipelinesReached, $warningsRaised)));
    check('3.2 & is '.($isRefused ? 'not ' : '').'offered to a workflow & to a page', ($workflowOffers[$operationName]['Enabled'] ?? NULL) === !$isRefused && ($pageOffers[$operationName] ?? NULL) === !$isRefused, json_encode(array($workflowOffers[$operationName]['Enabled'] ?? NULL, $pageOffers[$operationName] ?? NULL))); }
  foreach ($allFamilies as $family) {
    $pipelinesReached = $warningsRaised = array();
    list ($succeeded) = convert($family, '/tmp/a.in', '/tmp/a.out', 'out', 0, 0, 0, 0);
    check('3.3 & a conversion of '.$family.' is '.($family === $typeTakenOut ? 'not run, & the log says why' : 'run'), $family === $typeTakenOut ? ($succeeded === FALSE && $pipelinesReached === array() && count($warningsRaised) === 1) : ($succeeded === TRUE && $pipelinesReached === array($family)), json_encode(array($succeeded, $pipelinesReached, $warningsRaised))); }
  check('3.4 & a page draws '.($typeTakenOut === '' ? 'every type' : 'none of '.$typeTakenOut), !in_array($typeTakenOut, offeredConversionTypes(), TRUE) && in_array('OCR', offeredConversionTypes(), TRUE) === !in_array('OCR', $mayNotRun, TRUE), implode(', ', offeredConversionTypes())); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 4. The name in a notice is text, & a kind that is no word is written as failed.
if (lift($core, 'refusalNoticeLine')) {
  check('4.1 a notice holds the name, the reason & the most there may be', refusalNoticeLine('a b.gif', 'too-many', 127) === '<hrc2-notice data-kind="too-many" data-file="a b.gif" data-limit="127"></hrc2-notice>');
  $line = refusalNoticeLine('"><script>!</script>', 'x"y', 0);
  check('4.2 a name & a kind that would end it early are written as text', preg_match('/^<hrc2-notice data-kind="failed" data-file="[^"<>!]*" data-limit=""><\/hrc2-notice>$/D', $line) === 1, $line); }
else check('4.1 the core has a line that tells an interface why a file was refused', FALSE);
if (lift('Resources/Engine/engine.php', 'takeFilesLeftOut') && lift($core, 'leftOutNoticeLines')) {
  $FilesLeftOut = array('a b.txt', 'a b.txt', '"><b>!.txt');
  $lines = leftOutNoticeLines();
  check('4.3 a file an operation left out is named once, & its name is written as text', $lines === array('<hrc2-notice data-kind="left-out" data-file="a b.txt" data-lacks=""></hrc2-notice>', '<hrc2-notice data-kind="left-out" data-file="&quot;&gt;&lt;b&gt;&#33;.txt" data-lacks=""></hrc2-notice>'), implode(' ', $lines));
  check('4.4 & the operation after it names its own alone', leftOutNoticeLines() === array()); }
else check('4.3 the core has a line that names a file an operation left out', FALSE);
// / An interface tells its user nothing of a kind its page has no words for, so each page that lists files has words for each a reply may hold.
foreach ((array)glob('UI/*/convertGui2.php') as $pagePath) {
  preg_match('/\'refusalText\' => array\((.*?)\)\)\); \?>/s', (string)@file_get_contents($pagePath), $wordsFound);
  preg_match_all('/\'([a-z-]+)\' => \$Gui2Text[0-9]+/', $wordsFound[1] ?? '', $kindsFound);
  check('4.5 '.$pagePath.' has words for each', array_diff(array('infected', 'too-many', 'too-large', 'cut-short', 'left-out', 'no-sandbox-container', 'no-sandbox'), $kindsFound[1]) === array(), implode(', ', $kindsFound[1])); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 5. The lists are config.php's own, & the core's own verifyGlobals() hands them to what is asked. zzz is a format no list has.
$shippedLists = array();
preg_match_all('/^\$(User\w*Arr(?:ay)?) *= *array\(([^)]*)\);$/m', (string)@file_get_contents('Resources/config.php'), $listsFound, PREG_SET_ORDER);
foreach ($listsFound as $listFound) $shippedLists[$listFound[1]] = array_map(function ($formatText) { return trim($formatText, " '"); }, explode(',', $listFound[2]));
check('5.0 config.php keeps its lists of formats', count($shippedLists) > 40 && isset($shippedLists['UserPDFWorkArr'], $shippedLists['UserArchiveArray']), implode(', ', array_keys($shippedLists)));
// / What a file may never be named is asked of the contract, from v4.5.0, & where the contract names nothing the Engine has a list of its own.
$EngineSettingNames = array('DangerousFiles' => 'DangerousFiles');
foreach (array('applicationSetting' => $kernel, 'dangerousFileNames' => 'Resources/Engine/engine.php') as $functionName => $sourcePath) lift($sourcePath, $functionName);
foreach (array('extensionIsDangerous', 'withoutRefusedFormats', 'conversionFamilyClaims', 'verifyGlobals') as $functionName)
  if (!lift($core, $functionName) && !lift($kernel, $functionName) && !lift('Resources/Engine/engine.php', $functionName)) { fwrite(STDERR, $functionName.'() was not found.'.PHP_EOL); exit(2); }
// / Part 3 has a stand-in of this name, so the core's own is given another here.
if (preg_match('/^function applicationConversionFamilies\(.*?^\/\/ \/ -{20,}$/ms', $coreText, $familiesFound) !== 1) { fwrite(STDERR, 'applicationConversionFamilies() was not found in convertCore.php.'.PHP_EOL); exit(2); }
eval(str_replace('function applicationConversionFamilies(', 'function configuredConversionFamilies(', $familiesFound[0]));
// / Sets every list as config.php ships it, with one more format in the one named, & has the core take them up.
function configureLists($listName) {
  global $shippedLists;
  foreach ($shippedLists as $name => $formats) $GLOBALS[$name] = ($name === $listName) ? array_merge($formats, array('zzz')) : $formats;
  return verifyGlobals(); }
// / The families that convert a pair, by the lists in force.
function familiesClaiming($inputFormat, $outputFormat) { return array_keys(array_filter(configuredConversionFamilies(), function ($familyFormats) use ($inputFormat, $outputFormat) { return conversionFamilyClaims($familyFormats, $inputFormat, $outputFormat); })); }
list ($SupportedConversionTypes, $AllowBootableIsoImage, $InstLoc, $RetryCount) = array($allTypes, TRUE, '', 5);
// / The lists that are not named for a family & a direction, each with its family, whether it is read or written, & a list of the other direction.
$listsByName = array('UserDearchiveArray' => array('Archive', 'Input', 'UserArchiveArray'), 'UserArchiveArray' => array('Archive', 'Output', 'UserDearchiveArray'), 'UserBootableIsoArray' => array('Archive', 'Output', 'UserDearchiveArray'),
  'UserStreamArray' => array('Stream', 'Input', 'UserMediaOutputArray'));
$familiesByList = array('Spreadsheet' => 'Document', 'XPS' => 'Document', 'Presentation' => 'Document', 'Media' => 'Audio', 'SCAD' => 'Scad');
foreach ($shippedLists as $listName => $formats) {
  // / The one list decides what OCR reads, & the other only what may be uploaded. Both are asked about below.
  if ($listName === 'UserPDFWorkArr' or $listName === 'UserModelArray') continue;
  $asked = $listsByName[$listName] ?? array();
  if ($asked === array() && preg_match('/^User(\w+)(Input|Output)Array$/', $listName, $nameFound) === 1) $asked = array($familiesByList[$nameFound[1]] ?? $nameFound[1], $nameFound[2], 'User'.$nameFound[1].($nameFound[2] === 'Input' ? 'Output' : 'Input').'Array');
  configureLists('');
  check('5.1 '.$listName.' is a list this suite knows', $asked !== array() && isset(configuredConversionFamilies()[$asked[0]], $shippedLists[$asked[2]]), json_encode($asked));
  if ($asked === array() or !isset($shippedLists[$asked[2]])) continue;
  $pair = ($asked[1] === 'Input') ? array('zzz', $shippedLists[$asked[2]][0]) : array($shippedLists[$asked[2]][0], 'zzz');
  $claimedWithout = familiesClaiming($pair[0], $pair[1]);
  configureLists($listName);
  $claimedWith = familiesClaiming($pair[0], $pair[1]);
  check('5.2 a conversion of '.$pair[0].' to '.$pair[1].' is '.$asked[0].'\'s where '.$listName.' lists zzz, & nobody\'s where it does not', $claimedWithout === array() && $claimedWith === array($asked[0]), json_encode(array($claimedWithout, $claimedWith))); }
configureLists('UserModelArray');
check('5.3 a format only UserModelArray lists may be uploaded, & is converted by nothing', in_array('zzz', $Allowed, TRUE) && familiesClaiming('zzz', 'stl') === array() && familiesClaiming('stl', 'zzz') === array());
configureLists('');
check('5.4 & one no list has may not be uploaded', !in_array('zzz', $Allowed, TRUE) && in_array('png', $Allowed, TRUE));
// / Asks an adapter for one operation. Returns whether it succeeded, whether it had errors, the files its pipeline was given, FALSE where it was not reached, & the warnings.
function askAdapter($adapterName, $files, $options) {
  global $pipelinesReached, $pipelineWasGiven, $warningsRaised;
  $pipelinesReached = $pipelineWasGiven = $warningsRaised = array();
  list ($succeeded, $failed) = $adapterName($files, $options);
  return array($succeeded, $failed, $pipelinesReached === array() ? FALSE : $pipelineWasGiven[1], $warningsRaised); }
foreach (array('UserPDFWorkArr' => TRUE, '' => FALSE) as $listName => $isListed) {
  configureLists($listName);
  $answer = askAdapter('invokeOcrOperation', array('a.zzz'), array('Extension' => 'pdf'));
  check('5.5 OCR '.($isListed ? 'reads' : 'does not read').' a format --Supported OCR Formats-- '.($isListed ? 'lists' : 'does not list'), $isListed ? ($answer === array(TRUE, FALSE, array('a.zzz'), array())) : ($answer[0] === FALSE && $answer[1] === TRUE && $answer[2] === FALSE && count($answer[3]) === 1), json_encode($answer)); }
$FilesLeftOut = array();
$answer = askAdapter('invokeOcrOperation', array('a.zzz', 'B.PNG'), array('Extension' => 'pdf'));
check('5.6 a file it does not read is left out of a selection, & named in the log & to the user, & the rest are read', $answer[0] === TRUE && $answer[1] === TRUE && $answer[2] === array('B.PNG') && count(preg_grep('/ a\.zzz /', $answer[3])) === 1 && $FilesLeftOut === array('a.zzz'), json_encode(array($answer, $FilesLeftOut)));
// / Each operation that writes a format an administrator lists, the list, a file it reads & what it may write whatever the list says.
foreach (array(array('OCR', 'invokeOcrOperation', 'UserDocumentOutputArray', 'a.png', 'pdf'), array('Archive', 'invokeArchiveOperation', 'UserArchiveArray', 'a.txt', '')) as list ($operationName, $adapterName, $listName, $fileName, $ownFormat)) {
  foreach (array($listName => TRUE, '' => FALSE) as $changedList => $isListed) {
    configureLists($changedList);
    $answer = askAdapter($adapterName, array($fileName), array('Extension' => 'ZZZ'));
    check('5.7 '.$operationName.' '.($isListed ? 'writes' : 'does not write').' a format '.$listName.' '.($isListed ? 'lists' : 'does not list'), $isListed ? ($answer === array(TRUE, FALSE, array($fileName), array())) : ($answer[0] === FALSE && $answer[1] === TRUE && $answer[2] === FALSE && count($answer[3]) === 1), json_encode($answer)); }
  $answer = askAdapter($adapterName, array($fileName), array('Extension' => ''));
  check('5.8 '.$operationName.' asked for no format does nothing, & the log says why', $answer[0] === FALSE && $answer[1] === TRUE && $answer[2] === FALSE && count($answer[3]) === 1, json_encode($answer));
  // / An administrator may list one format, & then nothing else is written, but for what is the operation's own.
  configureLists('');
  $GLOBALS[$listName] = array('tar');
  verifyGlobals();
  foreach (array('pdf', 'zip', 'tar') as $formatName) {
    $isWritten = ($formatName === 'tar' or $formatName === $ownFormat);
    $answer = askAdapter($adapterName, array($fileName), array('Extension' => $formatName));
    check('5.9 where '.$listName.' lists tar alone, '.$operationName.' '.($isWritten ? 'writes ' : 'does not write ').$formatName, ($answer[2] !== FALSE) === $isWritten, json_encode($answer)); } }
$offered = applicationOperations()['Operations']['Archive'];
check('5.10 & a page & a workflow are offered tar alone for an archive of files', archiveOperationFormats() === array('tar') && ($offered['Options']['Extension']['Offered'] ?? NULL) === array('tar') && ($offered['Enabled'] ?? NULL) === TRUE, json_encode(array(archiveOperationFormats(), $offered['Enabled'] ?? NULL)));
$GLOBALS['UserArchiveArray'] = array('tar', 'zip');
verifyGlobals();
check('5.11 zip is the first of them wherever it is listed', archiveOperationFormats() === array('zip', 'tar'), json_encode(archiveOperationFormats()));
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 6. A refusal in the main logic is one statement on one line that asks $EngineAnswer first & halts with a number.
preg_match_all('/^  (if \(\$EngineAnswer === [^\n]* errorEntry\([^\n]*, (\d+), TRUE\);)$/m', substr($coreText, $mainStart), $refusals, PREG_SET_ORDER);
// / Each kind of request, what it is, & the number it is refused with, or 0. The Engine answers page where it has a page of its own to show.
$signIn = array('Enabled' => TRUE, 'SignedIn' => FALSE, 'Page' => 'signin', 'Available' => TRUE, 'AllowAnonymous' => FALSE);
foreach (array(
  array('an upload with its tokens', '', TRUE, TRUE, TRUE, array('SignedIn' => FALSE, 'AllowAnonymous' => TRUE), 0),
  array('an upload without them', '', TRUE, TRUE, FALSE, array('SignedIn' => FALSE, 'AllowAnonymous' => TRUE), 38),
  array('a signed in user\'s without them', '', TRUE, TRUE, FALSE, array('SignedIn' => TRUE, 'AllowAnonymous' => FALSE), 0),
  array('one that asks which workflows there are without them', '', TRUE, FALSE, FALSE, array('SignedIn' => FALSE, 'AllowAnonymous' => TRUE), 0),
  array('one that asks for a page', '', FALSE, FALSE, FALSE, array('SignedIn' => FALSE, 'AllowAnonymous' => TRUE), 0),
  array('one the Engine answered', 'answered', TRUE, TRUE, FALSE, $signIn, 0),
  array('an upload that signs nobody in, where every visitor must', 'page', TRUE, TRUE, TRUE, $signIn, 40),
  array('the same without tokens', 'page', TRUE, TRUE, FALSE, $signIn, 40),
  array('one that asks which workflows there are, there', 'page', TRUE, FALSE, TRUE, $signIn, 40),
  array('an upload where every visitor must sign in & the accounts cannot be read', 'page', TRUE, TRUE, TRUE, array('Enabled' => TRUE, 'SignedIn' => FALSE, 'Page' => 'signin', 'Available' => FALSE), 40),
  array('one that asks for a page, there', 'page', FALSE, FALSE, TRUE, $signIn, 0),
  array('one that asks for a page of the Engine\'s & an operation, where nobody need sign in', 'page', TRUE, TRUE, TRUE, array('SignedIn' => FALSE, 'AllowAnonymous' => TRUE), 0)) as list ($kind, $EngineAnswer, $OperationIsRequested, $FilesAreActedOn, $SessionWasSent, $EnginePageState, $expected)) {
  $warningsRaised = array();
  foreach ($refusals as $refusal) eval($refusal[1]);
  check('6.1 '.$kind.' is '.($expected === 0 ? 'not refused' : 'refused with '.$expected), $expected === 0 ? $warningsRaised === array() : count($warningsRaised) === 1 && strpos($warningsRaised[0], $expected.' ') === 0, json_encode($warningsRaised)); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
print('hrconvert2-test-requests: '.$checks.' checks, '.($checks - $failures).' passed, '.$failures.' failed.'.PHP_EOL);
exit($failures === 0 ? 0 : 1);
// / -----------------------------------------------------------------------------------
?>
