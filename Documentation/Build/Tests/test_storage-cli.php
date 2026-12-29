<?php
// HRProprietary Engine v5.1.8, as v5.1.8 carries it. The unit suite of the Storage Core, held to every rule ABOUT_STORAGE.txt
// says it has, & from v5.1.0 to every rule ABOUT_ENCRYPTION.txt says a library at the install level has, & from v5.1.0 at the user level.
// From v5.1.0 it holds each user's choice of level, & from v5.1.0 what a listing finds that the walk would encrypt.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_storage-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// It lifts every function of the tree's own Resources/Engine/Cores/storageCore.php but printStorageReply(), answerStorageRequest() &
// writeStorageFile(), which answer a web request, & the functions they call out of the tree's kernel, Engine, Environment Core &
// Authentication Manager. Nothing of
// any is copied into this file. Those that remove or rename are lifted
// with unlink, rmdir & rename named as calls this suite expects, & every path they are handed is beneath the scratch folder.
// It makes a data location, libraries, spaces, links that lead out of them & a trash, in the scratch folder, & asks the core of each.
// An upload & a download need a web request, so an application's own suite asks those of its loader, as HRCloud3's does, & this suite asks
// everything else.
// From v5.1.0 it lifts the Encryption Core too, & the kernel's functions that read a file without following anything, & makes a
// data key in a Secrets of its own. It keeps libraries at the install level, & has --storage --encrypt encrypt what they hold. It lifts
// the functions that encrypt a file in place into namespaces, where a stand-in for one call makes a page change, take, swap or delete
// what is being encrypted at exactly the moment that matters, & then lets the call go ahead.
// From v5.1.7 it keeps libraries that compress what they keep encrypted, & each user's choice of it, in Part 18, & reads what each
// wrote with the Encryption Core's own readers, which test_encryption-cli.php holds to the format.
// From v5.1.8 it holds what the version of a file is made of, & writes over the files & the records of a library kept on shares
// that do with a file that is open what NFS & SMB mounts do, in Part 19, which needs no network: a stand-in plays each.
// It removes nothing itself. What the Storage Core removes is what it made, beneath the scratch folder.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
$storageCoreFile = $tree.'/Resources/Engine/Cores/storageCore.php';
if (!is_file($storageCoreFile)) testStop($tree.' has no Storage Core. This suite tests Resources/Engine/Cores/storageCore.php, from v5.0.0.');

// What the kernel, the Engine & the application would have set before the Storage Core was loaded.
$EnableMemoryProtection = TRUE;
$Verbose = TRUE;
$LogFile = '';
$CoreLoaded = TRUE;
$EngineApplicationName = 'TestApp';
$ApacheUser = 'www-data';
$RunningAsRoot = TRUE;
$CurrentUser = 'root';
$Lol = PHP_EOL;
$base = makeFolder(scratchPath('storage'), 0700);
$DataRootLoc = makeFolder($base.'/data', 0755);
$InstLoc = makeFolder($base.'/install', 0755);
$HostedLoc = makeFolder($base.'/hosted', 0755);
$documentRoot = makeFolder($base.'/www', 0755);
$LibraryLoc = makeFolder($DataRootLoc.'/Libraries', 0700);
$UserLoc = makeFolder($DataRootLoc.'/Users', 0700);
// Secrets is made in Part 13, where a library is first kept at the install level.
$SecretLoc = $DataRootLoc.'/Secrets';
$EngineSettingNames = array('LibraryLocation' => 'LibraryLoc', 'UserLocation' => 'UserLoc', 'StorageLibraries' => 'TestLibraries', 'TrashLifetime' => 'TestTrashLifetime',
  'UserStorageQuota' => 'TestQuota', 'StorageReserveMegabytes' => 'TestReserve', 'DocumentRoot' => 'TestDocumentRoot');
$TestDocumentRoot = $documentRoot;
// What --Recovery Keys-- says, from v5.1.0, as recoveryKeyPolicy() stands in for the Authentication Core's in Part 15.
$TestRecoveryPolicy = 'offered';

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'printableText', 'applicationSetting', 'sanitizeString', 'sanitize', 'sanitizePath', 'redeclare',
  'findAccountDatabaseEntry', 'identifyRunningAccount', 'pathIsTrustedByRoot', 'folderIsHeldForRoot', 'readFileWithoutFollowing', 'webServerAccountNumbers'), array());
liftFunctions($tree.'/Resources/Engine/engine.php', array('pathIsSafeToModifyRecursively'), array());
liftFunctions($tree.'/Resources/Engine/Cores/environmentCore.php', array('pathTextIsBelow', 'pathForms', 'pathHoldsPath', 'engineApplicationName', 'engineApplicationSlug'), array());
liftFunctions($tree.'/Resources/Engine/Managers/authenticationManager.php', array('measureFolderBytes'), array());
liftFunctions($storageCoreFile, array('storageNameIsUsable', 'libraryNameIsUsable', 'storagePathNames', 'libraryLocationProblem', 'readLibrarySettings', 'storageSettings',
  'makeStorageFolder', 'libraryIsWritableBy', 'libraryIsPurgeableBy', 'storageKeptName', 'storageSpace', 'storageNameIsKept', 'resolveStorageFolder', 'storageItemKind', 'listStorageFolder',
  'compareStorageEntries', 'freeStorageName', 'storageEntryName', 'incomingStoragePath', 'accountStorageBytes', 'storageWriteAllows', 'makeStorageSubfolder', 'storageRange', 'storageDisposition',
  'findStorageItem', 'copyStorageFile', 'copyStorageTree', 'storageItemBytes', 'copyStorageItem', 'trashIdIsUsable', 'readTrashRecord', 'listStorageTrash', 'sweepStorage',
  'sweepStorageIfDue', 'storageInput', 'storageUploads', 'storageIniBytes', 'storageUploadLimit', 'librariesForAccount', 'storageReportSections', 'releaseStorageOutput', 'sendStorageFile',
  'storeUploadedFiles', 'storageTreeEntry', 'storageTreeEntries', 'recordStorageAuthors', 'readStorageAuthor', 'takeAwayStorageTree', 'trashRecordIsPurgeable',
  'storageKeyRecordPath', 'readStorageKeyIds', 'storageEncryptionIsLoaded', 'storageDataKey', 'storedFileLength', 'storageWriteEncryption', 'prepareStoredFileRead', 'storageCopyBytes',
  'storageCopyEncryption', 'copyStorageFileAt', 'copyStorageTreeAt', 'encryptStorageFolder', 'storageLibrarySpaces', 'encryptStorageSpace', 'encryptStorageLibraries',
  'printStorageKeyRecords', 'describeStorageLibrary', 'storageEntryIsEncrypting', 'encryptingNameIsWhole', 'readEncryptingRecord', 'recoverEncryptingFolders', 'sweptStorageSpaces',
  'recoverSweptStorage', 'storageUserLevelIsOffered', 'storageKeyIds', 'storageUserKeys', 'storedKeyIsLocked', 'describeStoredFile', 'storageSpaceLockPath', 'lockStorageSpace', 'releaseStorageSpace',
  'storageConversionPath', 'readStorageConversion', 'storageNamesInOrder', 'storageFilesAfter', 'convertStorageSpace', 'convertUserStorage', 'unreadKeyRecordText',
  'storageLevelRank', 'readLibraryChoice', 'libraryLevelChoices', 'storageLevelPath', 'storageSpaceLevel', 'storageLevelIsUsable', 'storageWritesAreHeld', 'readStorageConversionRecord',
  'storageConversionLevel', 'storageSealingText', 'storageLibraryEncrypts', 'chooseStorageLevel', 'storedFileState', 'walkReachesStorageFolder', 'forgetConversionForUnsealed',
  'storageIvName', 'readStorageFolderIv', 'openStorageNames', 'sealingStorageSpace', 'storageNameEncryption', 'shredStorageNames', 'storageSealsNames', 'shownStorageName', 'sealedNameFinding',
  'storageDiskName', 'storageNameKeyRank', 'newStorageDiskName', 'movedStorageDiskName', 'freeStorageDiskName', 'sealStorageFolderNames', 'storageRecordNames', 'openTrashRecordNames',
  'freeReturnedName', 'storageFilesAfterIn', 'sealTrashRecordNames', 'forgetConversionFor', 'forgetConversionForNames', 'storageDiskPath', 'shownStoragePath', 'storageRuleKinds',
  'storageRulesPath', 'storageRuleIsWhole', 'readStorageRules', 'writeStorageRules', 'storageRuleFor', 'shownStorageRules', 'answerStorageRules', 'organizeStorageItem',
  'storeOrganizedUploads', 'storageNameHolds', 'searchStorageSpace', 'sealedStorageSpace', 'shredStorageEncryption', 'readLibraryCompression', 'storageCompressionPath',
  'storageCompressionIsChosen', 'storageSpaceCompresses', 'storageCompressionSkips', 'storageCompressionIsLoaded', 'storedFileNeedsCompression', 'storageCopyBytesAt', 'storedItemShownName',
  'chooseStorageCompression'), array());
liftFunctions($storageCoreFile, array('placeStorageItem', 'renameStorageItem', 'moveStorageItem', 'removeStorageTree', 'trashStorageItem', 'restoreStorageItem', 'purgeStorageTrash',
  'sweepStorageFolders', 'removeAccountStorage', 'answerStorageAction', 'storeUploadedFile', 'writeStorageAuthors', 'forgetStorageAuthors', 'recordStorageKeyId', 'encryptStorageUpload',
  'storeUploadedFileAt', 'returnStoredFile', 'placeEncryptedStoredFile', 'encryptStoredFile', 'recordEncryptingOrigin', 'recoverEncryptingFolder', 'writeStorageConversion', 'forgetStorageConversion',
  'writeStorageRecord', 'storageFolderIv', 'renameStorageDiskName'), array('unlink', 'rmdir', 'rename'));
// Every upload & every copy asks the disk, from v5.1.8. A tree from before is held to what it has.
liftFunctions($storageCoreFile, functionsHeld($storageCoreFile, array('storageFileIsOnDisk')), array());
// The Encryption Core, from v5.1.0, but for the three functions that make a data key as root, which test_encryption-cli.php tests.
$encryptionCoreFile = $tree.'/Resources/Engine/Cores/encryptionCore.php';
if (!is_file($encryptionCoreFile)) testStop($tree.' has no Encryption Core, which the Storage Core uses from v5.1.0.');
liftFunctions($encryptionCoreFile, array('encryptionFormat', 'encryptionIsAvailable', 'encryptionLevelIsUsable', 'shredEncryptionBytes', 'encryptionCountBytes', 'encryptionBytesCount',
  'encryptedFileBytes', 'readEncryptionBytes', 'dataKeyId', 'describeEncryptionHeader', 'makeEncryptionHeader', 'readEncryptionHeader', 'classifyEncryptedFile', 'openFileKey', 'cryptEncryptionChunk',
  'encryptFileStream', 'decryptFileRange', 'encryptedChunkOpens', 'dataKeyPath', 'readDataKey', 'describeDataKey', 'userKeysAreAvailable', 'reencryptFileStream', 'makeUserKey',
  'nameFormat', 'nameSealingIsAvailable', 'encodeNameText', 'decodeNameText', 'nameKeyTag', 'makeNameKey', 'sealName', 'sealedNameTag', 'openSealedName', 'makeNameIvText',
  'compressionIsAvailable', 'compressedFileBytesAtMost', 'makeEncryptionHeaderAt', 'readCompressedIndex', 'compressedChunkPlace', 'openChunkBody', 'readEncryptedChunk', 'writeEncryptedStream',
  'compressFileStream', 'recompressFileStream'), array());
// The web server account's numbers are kept for the life of the process the first time they are asked for, so they are asked for once
// here, as the web server account's, before Part 12 names root as that account for the folders this suite owns.
if (webServerAccountNumbers()[1] < 0) testStop('This host has no www-data group, which a data key is given here as -fp gives it to the web server account.');

// Sets the administrator's settings for the checks that follow. Anything not named takes the value HRCloud3 ships with, as an application
// that offers libraries would.
function testSettings($settings) {
  $GLOBALS['TestLibraries'] = array('Drive' => array('Kind' => 'personal', 'Location' => ''), 'Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'admins'));
  $GLOBALS['TestTrashLifetime'] = 30;
  $GLOBALS['TestQuota'] = 1024;
  $GLOBALS['TestReserve'] = 0;
  foreach ($settings as $settingName => $settingValue) $GLOBALS[$settingName] = $settingValue;
  $GLOBALS['TestLog'] = array();
  list ($storageSettings, $settingsAreWhole) = storageSettings(TRUE);
  return $storageSettings; }

// Says whether the log holds a line that holds the text named.
function logHolds($expectedText) {
  foreach ((array)$GLOBALS['TestLog'] as $logLine) if (strpos($logLine, $expectedText) !== FALSE) return TRUE;
  return FALSE; }

// Writes a file beneath the scratch folder, making the folders it is in.
function storageFile($filePath, $fileText) {
  makeFolder(dirname($filePath), 0700);
  return writeScratchFile($filePath, $fileText, 0600); }

// Makes a link beneath the scratch folder, pointing wherever it is told to.
function storageLink($linkPath, $target) {
  mustBeScratch($linkPath);
  if (!symlink($target, $linkPath)) testStop($linkPath.' could not be made.');
  clearstatcache();
  return $linkPath; }

// Sets the fields of a request, as a page posts them, for storageInput() & answerStorageAction().
function testRequest($fields) {
  $_POST = $fields;
  $_FILES = array();
  $_SERVER['HTTP_RANGE'] = '';
  return TRUE; }

// Lists the names in a folder, in order, without following a link to it.
function namesIn($folderPath) {
  $folderNames = (is_dir($folderPath) && !is_link($folderPath)) ? @scandir($folderPath) : FALSE;
  if (!is_array($folderNames)) return array('<not a folder>');
  $folderNames = array_values(array_diff($folderNames, array('.', '..')));
  sort($folderNames);
  return $folderNames; }

// Names the entries a listing gives, in its order.
function namesOf($entries) {
  $names = array();
  foreach ((array)$entries as $entry) $names[] = (string)field($entry, 'Name');
  return $names; }

// Stands in for the Authentication Core's signedInUserKeys(), from v5.1.0, which opens the keys a request's sign in keeps. It hands
// back the keys TestSessionKeys holds, for the account folder TestSessionFolder names, as a sign in that keeps them would, & none otherwise.
$TestSessionKeys = array();
$TestSessionFolder = '';
function signedInUserKeys() {
  $sessionKeys = (array)$GLOBALS['TestSessionKeys'];
  return array(count($sessionKeys) > 0, $sessionKeys, (string)$GLOBALS['TestSessionFolder'], (count($sessionKeys) > 0 ? '' : 'no-keys')); }

// Makes a name key of every key this suite has made, from v5.1.0, so a check can open a name a library sealed with any of them: each
// key of 32 bytes the suite keeps in a variable whose name ends Key, as the data key, the other key & each user's do, each key a sign in
// keeps & each in TestNameRawKeys.
$TestNameRawKeys = array();
function testNameKeys() {
  $rawKeys = $nameKeys = array();
  foreach ($GLOBALS as $keyName => $rawKey) if (is_string($keyName) && preg_match('/Key$/', $keyName) === 1 && is_string($rawKey) && strlen($rawKey) === 32) $rawKeys[] = $rawKey;
  foreach (array_merge(array_values((array)$GLOBALS['TestSessionKeys']), array_values((array)$GLOBALS['TestNameRawKeys'])) as $rawKey) $rawKeys[] = $rawKey;
  foreach ($rawKeys as $rawKey) {
    if (!is_string($rawKey) or strlen($rawKey) !== 32) continue;
    list ($keyWasMade, $nameKey) = makeNameKey($rawKey, dataKeyId($rawKey));
    if ($keyWasMade) $nameKeys[dataKeyId($rawKey)] = $nameKey; }
  return $nameKeys; }

// Finds where a path a user would name is kept on the disk, from v5.1.0, where a library seals the names in it. Each part that is not
// there as it is written is looked for among the sealed names of the folder above it, opened with every key testNameKeys() makes, under
// that folder's IV, as sealedNameTag() & openSealedName() open one, so a check reads what the core sealed by the name its user gave it, &
// never by a name the core looked up. A part found neither way is kept as it is written, so a check that nothing is there still holds.
function onDisk($plainPath) {
  $nameKeys = testNameKeys();
  $pathParts = explode('/', (string)$plainPath);
  $walkedPath = (string)array_shift($pathParts);
  foreach ($pathParts as $pathPart) {
    clearstatcache();
    $foundName = '';
    if (!file_exists($walkedPath.'/'.$pathPart) && !is_link($walkedPath.'/'.$pathPart) && is_dir($walkedPath) && !is_link($walkedPath)) {
      list ($ivWasRead, $folderIv) = readStorageFolderIv($walkedPath);
      foreach (($ivWasRead ? (array)scandir($walkedPath) : array()) as $entryName) {
        if ($foundName !== '' or sealedNameTag((string)$entryName) === '') continue;
        list ($nameWasOpened, $plainName) = openSealedName($nameKeys, $folderIv, (string)$entryName);
        if ($nameWasOpened && $plainName === $pathPart) $foundName = (string)$entryName; } }
    $walkedPath .= '/'.($foundName !== '' ? $foundName : $pathPart); }
  return $walkedPath; }

// Lists the names in a folder, in order, as its user sees them, from v5.1.0: each sealed name opened as onDisk() opens one, & the
// IV the folder keeps left out, as a listing leaves it out. A sealed name nothing opens is listed as it is on the disk.
function shownNamesIn($folderPath) {
  $folderPath = onDisk($folderPath);
  $nameKeys = testNameKeys();
  $shownNames = array();
  list ($ivWasRead, $folderIv) = readStorageFolderIv($folderPath);
  foreach (namesIn($folderPath) as $entryName) {
    if ($entryName === storageIvName()) continue;
    list ($nameWasOpened, $plainName) = ($ivWasRead && sealedNameTag($entryName) !== '') ? openSealedName($nameKeys, $folderIv, $entryName) : array(FALSE, '');
    $shownNames[] = $nameWasOpened ? $plainName : $entryName; }
  sort($shownNames);
  return $shownNames; }

// Finds where a file another program puts in a folder a user would name lands, from v5.1.0: in the folder onDisk() finds, under the
// name the program gives it, which no program seals.
function onDiskParent($plainPath) {
  return onDisk(dirname((string)$plainPath)).'/'.basename((string)$plainPath); }

// Opens the names a space keeps again, from v5.1.0, as the next request would find its space, where a check changed which keys the
// sign in keeps or the space records since the space was found.
function fresh($storageSpace) {
  list ($freshSpace) = openStorageNames($storageSpace, array());
  return $freshSpace; }

// Seals the names in one folder of a space as its walk would, from v5.1.0, for a check that puts something there by hand as
// the Storage Core would have kept it, & hands back how many were sealed.
function sealNamesIn($storageSpace, $plainFolder) {
  list ($nameMayGoAhead, $nameEncryption) = storageNameEncryption($storageSpace);
  list ($sealingSpace) = sealingStorageSpace($storageSpace, $nameEncryption);
  list ($namesSealed) = sealStorageFolderNames($sealingSpace, onDisk($plainFolder), FALSE);
  return $namesSealed; }

$alice = array('Name' => 'alice-record', 'Username' => 'alice', 'Role' => 'admin', 'Folder' => 'aaaaaaaaaaaaaaaaaa');
$bob = array('Name' => 'bob-record', 'Username' => 'bob', 'Role' => 'user', 'Folder' => 'bbbbbbbbbbbbbbbbbb');


// Part 1. Names. A name is kept exactly as its user wrote it, so it is accepted whole or refused whole.
$acceptedNames = array('report.pdf', 'a b', '.hidden', 'Ünïcödé 10.txt', '<i>bold', 'a&b;c$d`e', 'tab-less', str_repeat('n', 255), 'x:y', '-starts-with-a-dash');
$refusedNames = array('', '.', '..', 'a/b', ' lead', 'trail ', "line\nbreak", "nul\0byte", "\x01control", str_repeat('n', 256), "\xff\xfe", 'data:x', "\xC2\x85next-line", 'ab://x');
$wrongNames = array();
foreach ($acceptedNames as $name) if (storageNameIsUsable($name) !== TRUE) $wrongNames[] = 'refused '.json_encode($name);
foreach ($refusedNames as $name) if (storageNameIsUsable($name) !== FALSE) $wrongNames[] = 'accepted '.json_encode($name, JSON_INVALID_UTF8_SUBSTITUTE);
check('a name is any UTF-8 of 1 to 255 bytes with no slash or control character, that is not a dot or two, begins & ends with no space, & PHP would not open as a stream',
  $wrongNames === array(), implode(', ', $wrongNames));
check('a name that is not a string is refused', storageNameIsUsable(array('a')) === FALSE && storageNameIsUsable(5) === FALSE && storageNameIsUsable(NULL) === FALSE);
$wrongNames = array();
foreach (array('Drive', 'my-lib_2', 'A', str_repeat('L', 32)) as $name) if (libraryNameIsUsable($name) !== TRUE) $wrongNames[] = 'refused '.$name;
foreach (array('', '-Drive', '_Drive', 'My Drive', str_repeat('L', 33), "Drive\n", 'Dr.ve', 'Dr/ve', 'Ünï') as $name) if (libraryNameIsUsable($name) !== FALSE) $wrongNames[] = 'accepted '.json_encode($name);
check('a library is named with 1 to 32 letters, digits, dashes & underscores, beginning with a letter or a digit, & a line break after one is refused', $wrongNames === array(), implode(', ', $wrongNames));
list ($topIsUsable, $topNames) = storagePathNames('');
list ($pathIsUsable, $pathNames) = storagePathNames('/Photos/2026/');
list ($doubleIsUsable, $doubleNames) = storagePathNames('Photos//2026');
list ($climbIsUsable, $climbNames) = storagePathNames('Photos/../../Accounts');
list ($deepIsUsable, $deepNames) = storagePathNames(implode('/', array_fill(0, 33, 'd')));
list ($longIsUsable, $longNames) = storagePathNames(str_repeat('l/', 2049));
check('a folder is its names joined by slashes, nothing is the top, & an empty name, a climb, more than 32 names or 4096 bytes is refused', $topIsUsable === TRUE && $topNames === array()
  && $pathIsUsable === TRUE && $pathNames === array('Photos', '2026') && $doubleIsUsable === FALSE && $climbIsUsable === FALSE && $deepIsUsable === FALSE && $longIsUsable === FALSE
  && $climbNames === array());
$entryNames = array();
for ($nameNumber = 0; $nameNumber < 200; $nameNumber++) $entryNames[] = storageEntryName();
$sortedNames = $entryNames;
sort($sortedNames);
check('a name made for an entry is usable as a trash entry\'s, is never made twice, & sorts in the order the names were made', count(array_filter($entryNames, 'trashIdIsUsable')) === 200
  && count(array_unique($entryNames)) === 200 && $sortedNames === $entryNames, implode(' ', array_slice($entryNames, 0, 5)));
check('a trash entry is named for when it was deleted & sixteen hexadecimal digits', trashIdIsUsable('20261127061500-1a2b3c4d5e6f7a8b') === TRUE
  && trashIdIsUsable('20261127061500-1a2b3c4d') === FALSE && trashIdIsUsable("20261127061500-1a2b3c4d5e6f7a8b\n") === FALSE && trashIdIsUsable('../20261127061500-1a2b3c4d5e6f7a8b') === FALSE);


// Part 2. Ranges & names in a download's headers.
$rangeCases = array(array('', 10, 'whole', 0, 9), array('bytes=0-4', 10, 'part', 0, 4), array('bytes=5-', 10, 'part', 5, 9), array('bytes=-3', 10, 'part', 7, 9),
  array('bytes=-30', 10, 'part', 0, 9), array('bytes=0-100', 10, 'part', 0, 9), array('bytes=-0', 10, 'unsatisfiable', 0, 9), array('bytes=10-', 10, 'unsatisfiable', 0, 9),
  array('bytes=4-2', 10, 'whole', 0, 9), array('bytes=0-1,4-5', 10, 'whole', 0, 9), array('bytes=-', 10, 'whole', 0, 9), array('items=0-4', 10, 'whole', 0, 9),
  array('bytes=0-', 0, 'unsatisfiable', 0, 0), array('', 0, 'whole', 0, 0), array('bytes=-5', 0, 'unsatisfiable', 0, 0));
$wrongRanges = array();
foreach ($rangeCases as $rangeCase) {
  list ($rangeKind, $firstByte, $lastByte) = storageRange($rangeCase[0], $rangeCase[1]);
  if (array($rangeKind, $firstByte, $lastByte) !== array($rangeCase[2], $rangeCase[3], $rangeCase[4])) $wrongRanges[] = $rangeCase[0].' of '.$rangeCase[1].' was '.$rangeKind.' '.$firstByte.'-'.$lastByte; }
check('one range of bytes is honoured & held to the file, several or a malformed one sends the whole file, & one past the end cannot be satisfied', $wrongRanges === array(), implode(', ', $wrongRanges));
check('a name is carried in UTF-8 in filename*, & as plain text without quotes or backslashes in filename', storageDisposition('Ünï "q" \\b.txt') === "attachment; filename=\"_n_ _q_ _b.txt\"; filename*=UTF-8''%C3%9Cn%C3%AF%20%22q%22%20%5Cb.txt",
  storageDisposition('Ünï "q" \\b.txt'));


// Part 3. What an administrator lists, & what is refused.
$storageSettings = testSettings(array());
check('as HRCloud3 ships, Drive is personal & Shared is shared & written by admins, both in Libraries, & the trash keeps what it holds 30 days', array_keys($storageSettings['Libraries']) === array('Drive', 'Shared')
  && $storageSettings['Libraries']['Drive']['Root'] === $LibraryLoc.'/Drive' && $storageSettings['Libraries']['Drive']['Placed'] === TRUE && $storageSettings['Libraries']['Drive']['Writers'] === 'owner'
  && $storageSettings['Libraries']['Shared']['Writers'] === 'admins' && $storageSettings['TrashDays'] === 30 && $storageSettings['QuotaBytes'] === 1024 * 1048576
  && $storageSettings['Refused'] === array() && $GLOBALS['TestLog'] === array(), json_encode($storageSettings));
$elsewhere = makeFolder($base.'/elsewhere', 0700);
$linkedLibrary = storageLink($base.'/linked', $elsewhere);
$storageSettings = testSettings(array('TestLibraries' => array('Drive' => array('Kind' => 'personal', 'Location' => ''), 'Mine' => array('Kind' => 'shared', 'Location' => $elsewhere, 'Writers' => 'everyone'),
  'Overlap' => array('Kind' => 'shared', 'Location' => $elsewhere), 'InData' => array('Kind' => 'shared', 'Location' => $DataRootLoc.'/Elsewhere'), 'HoldsData' => array('Kind' => 'shared', 'Location' => $base),
  'Linked' => array('Kind' => 'shared', 'Location' => $linkedLibrary), 'Missing' => array('Kind' => 'shared', 'Location' => $base.'/nothing'), 'System' => array('Kind' => 'shared', 'Location' => '/etc/testapp'),
  'Temporary' => array('Kind' => 'shared', 'Location' => '/tmp/testapp'), 'Boot' => array('Kind' => 'shared', 'Location' => '/boot'), 'Var' => array('Kind' => 'shared', 'Location' => '/var'), 'Served' => array('Kind' => 'shared', 'Location' => $documentRoot.'/files'), 'Relative' => array('Kind' => 'shared', 'Location' => 'files/here'),
  'Climbs' => array('Kind' => 'shared', 'Location' => $elsewhere.'/../elsewhere'), 'Kindless' => array('Kind' => 'public', 'Location' => ''), 'Writable' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'all'),
  'Bad Name' => array('Kind' => 'personal', 'Location' => ''), 'Plain' => 'personal', 'Installed' => array('Kind' => 'shared', 'Location' => $InstLoc), 'Hosted' => array('Kind' => 'shared', 'Location' => $HostedLoc))));
$refusals = $storageSettings['Refused'];
check('a library with a location of its own is used where it is a real folder outside everything the Engine keeps, & named as it is written', array_keys($storageSettings['Libraries']) === array('Drive', 'Mine')
  && $storageSettings['Libraries']['Mine']['Root'] === $elsewhere && $storageSettings['Libraries']['Mine']['Placed'] === FALSE && $storageSettings['Libraries']['Mine']['Writers'] === 'everyone',
  json_encode($storageSettings['Libraries']));
$expectedRefusals = array('Overlap' => 'its location overlaps the library Mine', 'InData' => 'is inside the data location or holds it', 'HoldsData' => 'is inside the data location or holds it',
  'Linked' => 'leads to '.$elsewhere.', & a link is never followed', 'Missing' => 'is not a folder', 'System' => 'is in /etc, where the operating system keeps its own files',
  'Temporary' => 'is in /tmp, where the operating system keeps its own files', 'Boot' => 'is in /boot, where the operating system keeps its own files',
  'Var' => 'is a folder the operating system needs', 'Served' => 'is inside the document root or holds it', 'Relative' => 'is not an absolute path', 'Climbs' => 'is not an absolute path',
  'Kindless' => 'its Kind is neither personal nor shared', 'Writable' => 'its Writers is not admins, everyone or none', 'Bad Name' => 'its name is not 1 to 32 letters',
  'Plain' => 'it is not a list of settings', 'Installed' => 'is inside the installation or holds it', 'Hosted' => 'is inside the hosted location or holds it');
$wrongRefusals = array();
foreach ($expectedRefusals as $libraryName => $expectedReason) if (!isset($refusals[$libraryName]) or strpos($refusals[$libraryName], $expectedReason) === FALSE) $wrongRefusals[] = $libraryName.': '.field($refusals, $libraryName);
check('each library that cannot be used is left out with the reason it cannot, & the others are kept', $wrongRefusals === array() && count($refusals) === count($expectedRefusals),
  implode(' | ', $wrongRefusals).' '.json_encode(array_keys($refusals)));
check('& each is a warning', count(preg_grep('/^WARNING!!! The library .* could not be used, because /', $GLOBALS['TestLog'])) === count($expectedRefusals), implode("\n", $GLOBALS['TestLog']));
$GLOBALS['TestLog'] = array();
list ($quietSettings, $quietAreWhole) = storageSettings(FALSE);
check('read for -v, the same settings warn about nothing', $GLOBALS['TestLog'] === array() && count($quietSettings['Refused']) === count($expectedRefusals) && $quietAreWhole === TRUE);
$storageSettings = testSettings(array('TestLibraries' => array('System' => array('Kind' => 'shared', 'Location' => '/etc/x')), 'TestTrashLifetime' => 'forever'));
check('where no library can be used, Drive is, which configuration cannot overwrite, & a trash lifetime that is not a whole number of days is 30', array_keys($storageSettings['Libraries']) === array('Drive')
  && $storageSettings['Libraries']['Drive']['Kind'] === 'personal' && $storageSettings['TrashDays'] === 30 && logHolds('No library listed could be used')
  && logHolds('The trash lifetime is not a whole number of days from 0 to 3650'), implode("\n", $GLOBALS['TestLog']));
$storageSettings = testSettings(array('TestLibraries' => 'Drive', 'TestTrashLifetime' => '7'));
check('a list of libraries that is not a list is the fallback, & a lifetime written as digits is read', array_keys($storageSettings['Libraries']) === array('Drive') && $storageSettings['TrashDays'] === 7
  && logHolds('No library is listed, so the library'));


// Part 4. Spaces. A personal space is made the first time it is needed, & a shared library's own folder only where its user may write it.
$storageSettings = testSettings(array());
list ($spaceIsReady, $bobDrive, $spaceFinding) = storageSpace($storageSettings, 'Drive', $bob);
check('bob\'s space in Drive is made, named for his account\'s folder, with its tree, its trash & its upload folder, each private, & no record of who added what', $spaceIsReady === TRUE && $spaceFinding === ''
  && $bobDrive['Tree'] === $LibraryLoc.'/Drive/bbbbbbbbbbbbbbbbbb/Files' && $bobDrive['MayWrite'] === TRUE && $bobDrive['MayPurge'] === TRUE && $bobDrive['Authors'] === ''
  && $bobDrive['Account'] === 'bbbbbbbbbbbbbbbbbb' && namesIn($LibraryLoc.'/Drive/bbbbbbbbbbbbbbbbbb') === array('Files', 'Incoming', 'Trash')
  && (fileperms($LibraryLoc.'/Drive/bbbbbbbbbbbbbbbbbb/Trash') & 0777) === 0700 && (fileperms($LibraryLoc.'/Drive') & 0777) === 0700, json_encode($bobDrive));
list ($spaceIsReady, $bobShared, $spaceFinding) = storageSpace($storageSettings, 'Shared', $bob);
check('bob only reads Shared, so nothing is made in it for him', $spaceIsReady === TRUE && $bobShared['MayWrite'] === FALSE && $bobShared['Trash'] === '' && $bobShared['Authors'] === ''
  && namesIn($LibraryLoc.'/Shared') === array(),
  json_encode($bobShared));
list ($spaceIsReady, $aliceShared, $spaceFinding) = storageSpace($storageSettings, 'Shared', $alice);
check('alice, an administrator, writes Shared & empties its trash, which are kept with who added what in .testapp, named for the application, at its top',
  $spaceIsReady === TRUE && $aliceShared['MayWrite'] === TRUE && $aliceShared['MayPurge'] === TRUE && $aliceShared['Trash'] === $LibraryLoc.'/Shared/.testapp/Trash'
  && $aliceShared['Authors'] === $LibraryLoc.'/Shared/.testapp/Authors' && $aliceShared['Account'] === 'aaaaaaaaaaaaaaaaaa'
  && namesIn($LibraryLoc.'/Shared/.testapp') === array('Authors', 'Incoming', 'Trash'), json_encode($aliceShared));
list ($spaceIsReady, $unknownSpace, $spaceFinding) = storageSpace($storageSettings, 'Elsewhere', $bob);
list ($signedOutReady, $signedOutSpace, $signedOutFinding) = storageSpace($storageSettings, 'Drive', array('Folder' => '../../etc'));
check('a library that is not listed is unknown, & an account whose folder is not eighteen hexadecimal digits is signed out', $spaceFinding === 'library-unknown' && $signedOutFinding === 'signed-out'
  && namesIn($LibraryLoc.'/Drive') === array('bbbbbbbbbbbbbbbbbb'));
$storageSettings = testSettings(array('TestLibraries' => array('Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone'))));
list ($spaceIsReady, $bobEveryone, $spaceFinding) = storageSpace($storageSettings, 'Shared', $bob);
check('where everyone writes a shared library, bob writes it & does not empty its trash', $bobEveryone['MayWrite'] === TRUE && $bobEveryone['MayPurge'] === FALSE, json_encode($bobEveryone));
$storageSettings = testSettings(array('TestLibraries' => array('Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'none'))));
list ($spaceIsReady, $aliceNone, $spaceFinding) = storageSpace($storageSettings, 'Shared', $alice);
check('where nobody writes it, not even an administrator does', $aliceNone['MayWrite'] === FALSE && $aliceNone['MayPurge'] === FALSE, json_encode($aliceNone));
$storageSettings = testSettings(array());
$storageSettings['LibraryLoc'] = $DataRootLoc.'/NoLibraries';
list ($spaceIsReady, $noSpace, $spaceFinding) = storageSpace($storageSettings, 'Drive', $alice);
check('where Libraries is missing, no library kept in the data location is used, & that is error 52000, which says to run -fp', $spaceIsReady === FALSE && $spaceFinding === 'unavailable'
  && logHolds('52000') && logHolds('Run -fp as root!') && !file_exists($DataRootLoc.'/NoLibraries'), implode("\n", $GLOBALS['TestLog']));
$storageSettings = testSettings(array());
list ($spaceIsReady, $aliceDrive, $spaceFinding) = storageSpace($storageSettings, 'Drive', $alice);


// Part 5. Folders are walked a name at a time, & a link is never followed, listed or acted on.
$bobTree = $bobDrive['Tree'];
makeFolder($bobTree.'/Photos/2026', 0700);
storageFile($bobTree.'/Photos/2026/beach.jpg', 'sand');
storageFile($bobTree.'/notes.txt', 'notes');
storageFile($base.'/outside/secret.txt', 'secret');
storageLink($bobTree.'/escape', $base.'/outside');
storageLink($bobTree.'/secret.txt', $base.'/outside/secret.txt');
storageLink($bobTree.'/Photos/up', '..');
list ($found, $path, $finding) = resolveStorageFolder($bobDrive, array('Photos', '2026'));
list ($linkFound, $linkPath, $linkFinding) = resolveStorageFolder($bobDrive, array('escape'));
list ($upFound, $upPath, $upFinding) = resolveStorageFolder($bobDrive, array('Photos', 'up', 'Photos'));
list ($fileFound, $filePath, $fileFinding) = resolveStorageFolder($bobDrive, array('notes.txt'));
list ($missingFound, $missingPath, $missingFinding) = resolveStorageFolder($bobDrive, array('Nothing'));
check('a folder is found by its names, & a link, a file or nothing in the way is said to be so, & no path is handed back', $found === TRUE && $path === $bobTree.'/Photos/2026'
  && $linkFound === FALSE && $linkFinding === 'link' && $linkPath === '' && $upFinding === 'link' && $fileFinding === 'not-folder' && $missingFinding === 'missing');
list ($keptFound, $keptPath, $keptFinding) = resolveStorageFolder($aliceShared, array('.testapp', 'Trash'));
list ($deeperFound, $deeperPath, $deeperFinding) = resolveStorageFolder($aliceShared, array());
check('the top of a shared library is found, & its own folder never is', $keptFound === FALSE && $keptFinding === 'missing' && $deeperFound === TRUE);
for ($fileNumber = 1; $fileNumber <= 12; $fileNumber++) storageFile($bobTree.'/Photos/IMG '.$fileNumber.'.jpg', (string)$fileNumber);
makeFolder($bobTree.'/Photos/b-folder', 0700);
makeFolder($bobTree.'/Photos/A-folder', 0700);
list ($folderWasListed, $folderEntries, $entriesWereCut, $listFinding) = listStorageFolder($bobDrive, array('Photos'));
check('a listing gives folders first, then files, each in the order a person reads them, & leaves out a link', $folderWasListed === TRUE && $entriesWereCut === FALSE
  && namesOf($folderEntries) === array('2026', 'A-folder', 'b-folder', 'IMG 1.jpg', 'IMG 2.jpg', 'IMG 3.jpg', 'IMG 4.jpg', 'IMG 5.jpg', 'IMG 6.jpg', 'IMG 7.jpg', 'IMG 8.jpg', 'IMG 9.jpg',
  'IMG 10.jpg', 'IMG 11.jpg', 'IMG 12.jpg') && field($folderEntries[3], 'Size') === 1 && field($folderEntries[0], 'Size') === 0, implode(', ', namesOf($folderEntries)));
list ($topWasListed, $topEntries, $topWasCut, $topFinding) = listStorageFolder($bobDrive, array());
list ($escapeWasListed, $escapeEntries, $escapeWasCut, $escapeFinding) = listStorageFolder($bobDrive, array('escape'));
check('neither link at the top is listed, & a link is never entered', namesOf($topEntries) === array('Photos', 'notes.txt') && $escapeWasListed === FALSE && $escapeFinding === 'missing', implode(', ', namesOf($topEntries)));
makeFolder($LibraryLoc.'/Shared/Team', 0700);
list ($sharedWasListed, $sharedEntries, $sharedWasCut, $sharedFinding) = listStorageFolder($aliceShared, array());
check('a shared library\'s own folder is never listed', namesOf($sharedEntries) === array('Team'), implode(', ', namesOf($sharedEntries)));
$manyFolder = makeFolder($bobTree.'/Many', 0700);
for ($fileNumber = 0; $fileNumber <= 10000; $fileNumber++) touch($manyFolder.'/'.sprintf('%05d', $fileNumber));
list ($manyWasListed, $manyEntries, $manyWasCut, $manyFinding) = listStorageFolder($bobDrive, array('Many'));
check('a folder of more than 10,000 names lists 10,000, & says it was cut', $manyWasListed === TRUE && count($manyEntries) === 10000 && $manyWasCut === TRUE);


// Part 6. Nothing is ever replaced.
check('a free name is the one wanted, & otherwise is numbered before its extension', freeStorageName($bobTree, 'free.txt') === 'free.txt' && freeStorageName($bobTree, 'notes.txt') === 'notes (2).txt'
  && freeStorageName($bobTree, 'Photos') === 'Photos (2)' && freeStorageName($bobTree, 'secret.txt') === 'secret (2).txt');
storageFile($bobTree.'/notes (2).txt', 'second');
check('& counts past what is taken', freeStorageName($bobTree, 'notes.txt') === 'notes (3).txt');
$readyFile = storageFile($bobDrive['Incoming'].'/ready', 'ready');
$placedOver = placeStorageItem($readyFile, $bobTree, 'notes.txt');
check('a file is never put in place over one that is there, & what was ready is left as it was', $placedOver === FALSE && file_get_contents($bobTree.'/notes.txt') === 'notes' && file_get_contents($readyFile) === 'ready');
$placedOverLink = placeStorageItem($readyFile, $bobTree, 'secret.txt');
check('nor over a link, which is left leading where it led', $placedOverLink === FALSE && is_link($bobTree.'/secret.txt') && file_get_contents($base.'/outside/secret.txt') === 'secret');
check('& one with a free name is put in place, & is gone from where it was ready', placeStorageItem($readyFile, $bobTree, 'ready.txt') === TRUE && file_get_contents($bobTree.'/ready.txt') === 'ready'
  && !file_exists($readyFile));
check('a folder is made where its name is free', makeStorageSubfolder($bobDrive, array(), 'New') === 'made' && makeStorageSubfolder($bobDrive, array(), 'New') === 'exists'
  && makeStorageSubfolder($bobDrive, array(), 'escape') === 'exists' && makeStorageSubfolder($bobDrive, array('Nothing'), 'New') === 'missing'
  && makeStorageSubfolder($bobShared, array(), 'Mine') === 'read-only' && makeStorageSubfolder($aliceShared, array(), '.testapp') === 'name-invalid');
check('a rename never replaces, & a rename to another case of the same name is one', renameStorageItem($bobDrive, array(), 'notes.txt', 'ready.txt') === 'exists'
  && renameStorageItem($bobDrive, array(), 'notes.txt', 'Notes.txt') === 'renamed' && file_get_contents($bobTree.'/Notes.txt') === 'notes'
  && renameStorageItem($bobDrive, array(), 'secret.txt', 'mine.txt') === 'missing' && is_link($bobTree.'/secret.txt') && renameStorageItem($bobDrive, array(), 'Notes.txt', 'a/b') === 'name-invalid');
check('a folder is never moved into itself or a folder inside it, & is moved into one that only begins with its name', moveStorageItem($bobDrive, array(), 'Photos', array('Photos', '2026')) === 'into-itself'
  && moveStorageItem($bobDrive, array(), 'Photos', array('Photos')) === 'into-itself' && makeStorageSubfolder($bobDrive, array(), 'Photos2') === 'made'
  && moveStorageItem($bobDrive, array(), 'New', array('Photos2')) === 'moved' && is_dir($bobTree.'/Photos2/New'));
check('a move to where a name is taken never replaces it, & one to a link never follows it', moveStorageItem($bobDrive, array(), 'ready.txt', array('Photos2')) === 'moved'
  && storageFile($bobTree.'/ready.txt', 'again') !== '' && moveStorageItem($bobDrive, array(), 'ready.txt', array('Photos2')) === 'exists'
  && moveStorageItem($bobDrive, array(), 'ready.txt', array('escape')) === 'missing' && !file_exists($base.'/outside/ready.txt'));


// Part 7. Copies. A copy is whole before it is seen, is measured first, & never carries a link.
storageLink($bobTree.'/Photos/2026/link-out', $base.'/outside');
list ($copyOutcome, $copiedName, $copyIsJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'Photos', $bobDrive, array(), 'keep');
check('a folder is copied beside itself, numbered, with every file in it & no link', $copyOutcome === 'copied' && $copiedName === 'Photos (2)' && $copyIsJudged === TRUE
  && file_get_contents($bobTree.'/Photos (2)/2026/beach.jpg') === 'sand' && !file_exists($bobTree.'/Photos (2)/2026/link-out') && !is_link($bobTree.'/Photos (2)/2026/link-out')
  && !is_link($bobTree.'/Photos (2)/up') && namesIn($bobDrive['Incoming']) === array() && logHolds('link(s) were left out of a copy'), $copyOutcome.' '.$copiedName);
list ($intoOutcome, $intoName, $intoJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'Photos', $bobDrive, array('Photos', '2026'), 'keep');
list ($refuseOutcome, $refuseName, $refuseJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'Notes.txt', $bobDrive, array(), 'refuse');
list ($sharedOutcome, $sharedName, $sharedJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'Notes.txt', $bobShared, array(), 'keep');
list ($aliceOutcome, $aliceName, $aliceJudged) = copyStorageItem($storageSettings, $alice, $bobShared, array('Team'), 'Missing.txt', $aliceDrive, array(), 'keep');
check('a folder is never copied into itself, a taken name is refused where it is told to be, a library its user only reads takes nothing, & nothing missing is copied',
  $intoOutcome === 'into-itself' && $refuseOutcome === 'exists' && $sharedOutcome === 'read-only' && $aliceOutcome === 'missing' && namesIn($bobDrive['Incoming']) === array());
storageFile($LibraryLoc.'/Shared/Team/plan.txt', 'the plan');
list ($teamOutcome, $teamName, $teamJudged) = copyStorageItem($storageSettings, $bob, $bobShared, array('Team'), 'plan.txt', $bobDrive, array(), 'keep');
check('a reader copies out of a shared library into his own', $teamOutcome === 'copied' && file_get_contents($bobTree.'/plan.txt') === 'the plan');
$storageSettings = testSettings(array('TestQuota' => 1));
storageFile($bobTree.'/big.bin', str_repeat('b', 700000));
list ($quotaOutcome, $quotaName, $quotaJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'big.bin', $bobDrive, array(), 'keep');
list ($writeAllowed, $writeFinding) = storageWriteAllows($storageSettings, $bobDrive, $bob, 100);
list ($sharedAllowed, $sharedFinding) = storageWriteAllows($storageSettings, $aliceShared, $bob, 700000);
check('with a quota of 1 MB, a copy that would pass it is refused, a small write is not, & a shared library is counted against nobody', $quotaOutcome === 'quota'
  && !file_exists($bobTree.'/big (2).bin') && $writeAllowed === TRUE && $sharedAllowed === TRUE);
$userFolder = makeFolder($UserLoc.'/bbbbbbbbbbbbbbbbbb', 0700);
storageFile($userFolder.'/kept.bin', str_repeat('u', 400000));
list ($bytesWereMeasured, $storedBytes) = accountStorageBytes($storageSettings, $bob);
list ($smallAllowed, $smallFinding) = storageWriteAllows($storageSettings, $bobDrive, $bob, 100);
check('a user\'s folder in Users counts against the quota with every personal space of theirs, their trash included', $bytesWereMeasured === TRUE && $storedBytes > 1100000
  && $smallAllowed === FALSE && $smallFinding === 'quota', (string)$storedBytes);
$storageSettings = testSettings(array('TestReserve' => 1000000000));
list ($reserveAllowed, $reserveFinding) = storageWriteAllows($storageSettings, $aliceShared, $alice, 1);
check('a write that would take a disk within --Storage Reserve-- is refused, in any library', $reserveAllowed === FALSE && $reserveFinding === 'disk-full');
$storageSettings = testSettings(array());


// Part 8. The trash. What is deleted is kept whole, beside where it was, until its lifetime is over, & is put back without replacing anything.
list ($trashOutcome, $trashIsJudged) = trashStorageItem($bobDrive, array('Photos'), '2026');
list ($trashWasListed, $trashEntries) = listStorageTrash($bobDrive);
$trashEntry = isset($trashEntries[0]) ? $trashEntries[0] : array();
check('a folder goes to the trash whole, with a record of where it was', $trashOutcome === 'trashed' && $trashIsJudged === TRUE && !file_exists($bobTree.'/Photos/2026') && count($trashEntries) === 1
  && field($trashEntry, 'Name') === '2026' && field($trashEntry, 'Folder') === 'Photos' && field($trashEntry, 'Kind') === 'folder'
  && is_file($bobDrive['Trash'].'/'.field($trashEntry, 'Id').'/Item/beach.jpg') && is_link($bobDrive['Trash'].'/'.field($trashEntry, 'Id').'/Item/link-out'), json_encode($trashEntries));
list ($linkTrashOutcome, $linkTrashJudged) = trashStorageItem($bobDrive, array(), 'escape');
check('a link is never deleted, so what it leads to is never reached', $linkTrashOutcome === 'missing' && is_link($bobTree.'/escape') && file_get_contents($base.'/outside/secret.txt') === 'secret');
setAside($bobTree.'/Photos');
list ($restoreOutcome, $restoredName, $restoredFolder, $restoreIsJudged) = restoreStorageItem($bobDrive, field($trashEntry, 'Id'));
check('put back where its folder is gone, it goes to the top of the space', $restoreOutcome === 'restored' && $restoredName === '2026' && $restoredFolder === '' && is_file($bobTree.'/2026/beach.jpg')
  && listStorageTrash($bobDrive)[1] === array());
trashStorageItem($bobDrive, array(), '2026');
makeFolder($bobTree.'/2026', 0700);
list ($trashWasListed, $trashEntries) = listStorageTrash($bobDrive);
list ($restoreOutcome, $restoredName, $restoredFolder, $restoreIsJudged) = restoreStorageItem($bobDrive, field($trashEntries[0], 'Id'));
check('& beside what took its name since, replacing nothing', $restoreOutcome === 'restored' && $restoredName === '2026 (2)' && is_file($bobTree.'/2026 (2)/beach.jpg') && is_dir($bobTree.'/2026'));
check('an entry that is not there, or not named as one is, is missing', restoreStorageItem($bobDrive, '20000101000000-0000000000000000')[0] === 'missing'
  && restoreStorageItem($bobDrive, '../../Files')[0] === 'missing' && restoreStorageItem($bobShared, '20000101000000-0000000000000000')[0] === 'read-only');
trashStorageItem($bobDrive, array(), 'Notes.txt');
list ($trashWasListed, $trashEntries) = listStorageTrash($bobDrive);
$tamperedRecord = $bobDrive['Trash'].'/'.field($trashEntries[0], 'Id').'/Record.json';
$keptRecord = (string)file_get_contents($tamperedRecord);
$tamperedReads = array();
foreach (array('{"Name":"Notes.txt","Folder":[".."],"Kind":"file","Deleted":1}', '{"Name":"../Notes.txt","Folder":[],"Kind":"file","Deleted":1}', '{"Name":"Notes.txt","Folder":[],"Kind":"link","Deleted":1}',
  '{"Name":"Notes.txt","Folder":"Photos","Kind":"file","Deleted":1}', '{"Name":"Notes.txt","Folder":[],"Kind":"file","Deleted":"1"}', 'not json') as $tamperedText) {
  writeScratchFile($tamperedRecord, $tamperedText, 0600);
  list ($tamperedWasListed, $tamperedEntries) = listStorageTrash($bobDrive);
  if ($tamperedEntries !== array() or restoreStorageItem($bobDrive, field($trashEntries[0], 'Id'))[0] !== 'missing') $tamperedReads[] = $tamperedText; }
check('a trash record that names what no request could is never read, & never leads a restore', $tamperedReads === array()
  && is_file($bobDrive['Trash'].'/'.field($trashEntries[0], 'Id').'/Item'), implode(' | ', $tamperedReads));
writeScratchFile($tamperedRecord, $keptRecord, 0600);
check('only an account that may takes something out of the trash for good', purgeStorageTrash($bobEveryone, '')[0] === 'not-allowed' && purgeStorageTrash($bobShared, '')[0] === 'read-only'
  && purgeStorageTrash($bobDrive, 'not-an-id')[0] === 'missing' && purgeStorageTrash($bobDrive, '20000101000000-0000000000000000')[0] === 'missing');
list ($purgeOutcome, $entriesPurged) = purgeStorageTrash($bobDrive, field($trashEntries[0], 'Id'));
check('& what it takes is gone, & nothing else', $purgeOutcome === 'purged' && $entriesPurged === 1 && listStorageTrash($bobDrive)[1] === array() && is_file($bobTree.'/2026/beach.jpg') === FALSE && is_dir($bobTree.'/2026'));
trashStorageItem($bobDrive, array(), '2026 (2)');
trashStorageItem($bobDrive, array(), 'plan.txt');
list ($emptyOutcome, $entriesEmptied) = purgeStorageTrash($bobDrive, '');
check('emptying takes every entry, & a link inside one is taken away as a link, never followed', $emptyOutcome === 'emptied' && $entriesEmptied === 2 && namesIn($bobDrive['Trash']) === array()
  && file_get_contents($base.'/outside/secret.txt') === 'secret');


// Part 9. Who added what to a shared library. An administrator, or whoever alone added something, deletes it forever, & nobody else.
$sharedRoot = $LibraryLoc.'/Shared';
$authorsFolder = $sharedRoot.'/.testapp/Authors';
$foldedNames = (storageNameIsKept($bobEveryone, array(), '.TestApp') === TRUE && storageNameIsKept($bobEveryone, array(), '.testapp') === TRUE
  && storageNameIsKept($bobEveryone, array('Team'), '.testapp') === FALSE && storageNameIsKept($bobDrive, array(), '.testapp') === FALSE);
$teamKeptOutcome = makeStorageSubfolder($bobEveryone, array('Team'), '.testapp');
check('the folder a shared library keeps is named for the application, no spelling of it may be used at the top, & it is an ordinary name anywhere else',
  storageKeptName() === '.testapp' && $foldedNames && makeStorageSubfolder($bobEveryone, array(), '.TESTAPP') === 'name-invalid' && $teamKeptOutcome === 'made');
storageFile($bobTree.'/bobs.txt', 'by bob');
storageFile($bobTree.'/bobs-too.txt', 'also by bob');
storageFile($aliceDrive['Tree'].'/alices.txt', 'by alice');
// Reads the record of who added something to Shared, by what it is.
$recordOf = function ($itemPath) use ($authorsFolder) {
  $itemStatus = lstat($itemPath);
  return json_decode((string)@file_get_contents($authorsFolder.'/'.$itemStatus['ino']), TRUE); };
// Says, for each entry of a trash listing, whether it may be deleted forever.
$purgeableIn = function ($entries) {
  $purgeable = array();
  foreach ((array)$entries as $entry) $purgeable[(string)field($entry, 'Name')] = field($entry, 'Purgeable');
  ksort($purgeable);
  return $purgeable; };
// Finds the Id of a trash entry by the name of what was deleted.
$entryIdIn = function ($entries, $entryName) {
  foreach ((array)$entries as $entry) if (field($entry, 'Name') === $entryName) return (string)field($entry, 'Id');
  return ''; };
list ($bobCopy, $bobCopyName, $bobCopyJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'bobs.txt', $bobEveryone, array(), 'keep');
$madeOutcome = makeStorageSubfolder($bobEveryone, array(), 'Bobs Folder');
list ($innerCopy, $innerName, $innerJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'bobs-too.txt', $bobEveryone, array('Bobs Folder'), 'keep');
check('what bob copies into it & the folder he makes are recorded as his, by what each is, & his own library records nothing', $bobCopy === 'copied' && $madeOutcome === 'made' && $innerCopy === 'copied'
  && field($recordOf($sharedRoot.'/bobs.txt'), 'Author') === 'bbbbbbbbbbbbbbbbbb' && field($recordOf($sharedRoot.'/bobs.txt'), 'Size') === 6
  && field($recordOf($sharedRoot.'/Bobs Folder'), 'Author') === 'bbbbbbbbbbbbbbbbbb' && field($recordOf($sharedRoot.'/Bobs Folder'), 'Kind') === 'folder'
  && field($recordOf($sharedRoot.'/Bobs Folder/bobs-too.txt'), 'Author') === 'bbbbbbbbbbbbbbbbbb' && namesIn($sharedRoot.'/.testapp/Incoming') === array()
  && !file_exists($LibraryLoc.'/Drive/bbbbbbbbbbbbbbbbbb/Authors'), json_encode($recordOf($sharedRoot.'/bobs.txt')));
list ($aliceCopy, $aliceCopyName, $aliceCopyJudged) = copyStorageItem($storageSettings, $alice, $aliceDrive, array(), 'alices.txt', $aliceShared, array(), 'keep');
list ($aliceInner, $aliceInnerName, $aliceInnerJudged) = copyStorageItem($storageSettings, $alice, $aliceDrive, array(), 'alices.txt', $aliceShared, array('Bobs Folder'), 'keep');
setAside($aliceDrive['Tree'].'/alices.txt');
storageFile($sharedRoot.'/by-another-program.txt', 'nobody recorded this');
$deletedOutcomes = array();
foreach (array('bobs.txt', 'Bobs Folder', 'alices.txt', 'by-another-program.txt') as $deletedName) $deletedOutcomes[] = trashStorageItem($bobEveryone, array(), $deletedName)[0];
list ($bobTrashListed, $bobTrashEntries) = listStorageTrash($bobEveryone);
list ($aliceTrashListed, $aliceTrashEntries) = listStorageTrash($aliceShared);
check('bob deletes all four, & the trash says he may delete forever only what he alone added, while alice may delete anything forever', $aliceCopy === 'copied' && $aliceInner === 'copied'
  && $deletedOutcomes === array('trashed', 'trashed', 'trashed', 'trashed')
  && $purgeableIn($bobTrashEntries) === array('Bobs Folder' => FALSE, 'alices.txt' => FALSE, 'bobs.txt' => TRUE, 'by-another-program.txt' => FALSE)
  && $purgeableIn($aliceTrashEntries) === array('Bobs Folder' => TRUE, 'alices.txt' => TRUE, 'bobs.txt' => TRUE, 'by-another-program.txt' => TRUE), json_encode($bobTrashEntries));
$bobsEntry = $entryIdIn($bobTrashEntries, 'bobs.txt');
$bobsStatus = lstat($bobEveryone['Trash'].'/'.$bobsEntry.'/Item');
$bobsRecordWasThere = is_file($authorsFolder.'/'.$bobsStatus['ino']);
list ($ownPurge, $ownPurged) = purgeStorageTrash($bobEveryone, $bobsEntry);
list ($mixedPurge, $mixedPurged) = purgeStorageTrash($bobEveryone, $entryIdIn($bobTrashEntries, 'Bobs Folder'));
list ($othersPurge, $othersPurged) = purgeStorageTrash($bobEveryone, $entryIdIn($bobTrashEntries, 'alices.txt'));
list ($unknownPurge, $unknownPurged) = purgeStorageTrash($bobEveryone, $entryIdIn($bobTrashEntries, 'by-another-program.txt'));
list ($bobEmpty, $bobEmptied) = purgeStorageTrash($bobEveryone, '');
check('bob deletes forever what he alone added, with its record, & neither alice\'s, nor a folder he shares with her, nor what no account added, & does not empty the trash',
  $ownPurge === 'purged' && $bobsRecordWasThere && !file_exists($authorsFolder.'/'.$bobsStatus['ino']) && $mixedPurge === 'not-allowed' && $othersPurge === 'not-allowed'
  && $unknownPurge === 'not-allowed' && $bobEmpty === 'not-allowed' && count(namesIn($bobEveryone['Trash'])) === 3, $ownPurge.' '.$mixedPurge.' '.$othersPurge.' '.$unknownPurge.' '.$bobEmpty);
list ($againCopy, $againName, $againJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'bobs.txt', $bobEveryone, array(), 'keep');
$renameOutcome = renameStorageItem($bobEveryone, array(), 'bobs.txt', 'renamed.txt');
$moveOutcome = moveStorageItem($bobEveryone, array(), 'renamed.txt', array('Team'));
trashStorageItem($bobEveryone, array('Team'), 'renamed.txt');
list ($renamedListed, $renamedEntries) = listStorageTrash($bobEveryone);
list ($restoreOutcome, $restoredName, $restoredFolder, $restoreIsJudged) = restoreStorageItem($bobEveryone, $entryIdIn($renamedEntries, 'renamed.txt'));
trashStorageItem($bobEveryone, array('Team'), 'renamed.txt');
list ($renamedListed, $renamedEntries) = listStorageTrash($bobEveryone);
check('what bob added stays his through a rename, a move, the trash & a restore', $againCopy === 'copied' && $renameOutcome === 'renamed' && $moveOutcome === 'moved'
  && $restoreOutcome === 'restored' && $restoredFolder === 'Team' && field($purgeableIn($renamedEntries), 'renamed.txt') === TRUE, json_encode($renamedEntries));
list ($changedCopy, $changedName, $changedJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'bobs-too.txt', $bobEveryone, array(), 'keep');
writeScratchFile($sharedRoot.'/bobs-too.txt', 'changed by another program', 0600);
trashStorageItem($bobEveryone, array(), 'bobs-too.txt');
list ($changedListed, $changedEntries) = listStorageTrash($bobEveryone);
check('a file another program changed is no longer taken for what was recorded, so only an administrator deletes it forever', $changedCopy === 'copied'
  && field($purgeableIn($changedEntries), 'bobs-too.txt') === FALSE, json_encode($changedEntries));
list ($aliceEmpty, $aliceEmptied) = purgeStorageTrash($aliceShared, '');
check('alice empties the trash, & every record of what it held goes with it, leaving only the records of what is still there', $aliceEmpty === 'emptied' && $aliceEmptied === 5
  && namesIn($aliceShared['Trash']) === array() && namesIn($authorsFolder) === array((string)(is_dir($sharedRoot.'/Team/.testapp') ? lstat($sharedRoot.'/Team/.testapp')['ino'] : -1)),
  implode(' ', namesIn($authorsFolder)));
list ($oldCopy, $oldName, $oldJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'bobs.txt', $bobEveryone, array(), 'keep');
trashStorageItem($bobEveryone, array(), 'bobs.txt');
list ($oldListed, $oldEntries) = listStorageTrash($bobEveryone);
$oldSharedEntry = $bobEveryone['Trash'].'/'.$entryIdIn($oldEntries, 'bobs.txt');
$oldSharedStatus = lstat($oldSharedEntry.'/Item');
$oldSharedRecord = $oldSharedEntry.'/Record.json';
writeScratchFile($oldSharedRecord, preg_replace('/"Deleted":[0-9]+/', '"Deleted":'.(time() - 40 * 86400), (string)file_get_contents($oldSharedRecord)), 0600);
$recordBeforeSweep = is_file($authorsFolder.'/'.$oldSharedStatus['ino']);
list ($sharedSweepCompleted, $sharedSwept) = sweepStorageFolders($bobEveryone['Trash'], $bobEveryone['Incoming'], 30);
check('a sweep of a shared library\'s trash takes the record of who added what it takes', $oldCopy === 'copied' && $recordBeforeSweep && $sharedSweepCompleted === TRUE && $sharedSwept === 1
  && !file_exists($oldSharedEntry) && !file_exists($authorsFolder.'/'.$oldSharedStatus['ino']), implode(' ', namesIn($authorsFolder)));


// Part 10. Sweeps & removal. Only what is due is taken, a link is taken as a link, & something mounted inside is never crossed.
trashStorageItem($bobDrive, array(), 'Photos2');
trashStorageItem($bobDrive, array(), 'big.bin');
list ($trashWasListed, $trashEntries) = listStorageTrash($bobDrive);
$oldEntry = $bobDrive['Trash'].'/'.field($trashEntries[0], 'Id');
$youngEntry = $bobDrive['Trash'].'/'.field($trashEntries[1], 'Id');
$oldRecord = $oldEntry.'/Record.json';
writeScratchFile($oldRecord, preg_replace('/"Deleted":[0-9]+/', '"Deleted":'.(time() - 8 * 86400), (string)file_get_contents($oldRecord)), 0600);
$unfinished = storageFile($bobDrive['Incoming'].'/20000101000000-0000000000000000', 'unfinished');
touch($unfinished, time() - 90000);
$young = storageFile($bobDrive['Incoming'].'/20990101000000-0000000000000000', 'young');
list ($sweepCompleted, $entriesSwept) = sweepStorageFolders($bobDrive['Trash'], $bobDrive['Incoming'], 7);
check('a sweep takes a trash entry deleted longer ago than the days it keeps them, & an upload that never finished, & nothing younger', $sweepCompleted === TRUE && $entriesSwept === 2
  && !file_exists($oldEntry) && is_dir($youngEntry) && !file_exists($unfinished) && file_exists($young), implode(' ', namesIn($bobDrive['Trash'])));
list ($foreverCompleted, $foreverSwept) = sweepStorageFolders($bobDrive['Trash'], $bobDrive['Incoming'], 0);
check('a trash kept for ever is never swept, & its upload folder still is', $foreverCompleted === TRUE && $foreverSwept === 0 && count(namesIn($bobDrive['Trash'])) === 1);
$GLOBALS['TestLog'] = array();
list ($sweepRan, $entriesRemoved) = sweepStorageIfDue(600);
list ($sweepRanAgain, $entriesRemovedAgain) = sweepStorageIfDue(600);
list ($sweepRanNow, $entriesRemovedNow) = sweepStorageIfDue(0);
check('a sweep is due once its interval has passed since the last, which a file in Libraries keeps', $sweepRan === TRUE && $sweepRanAgain === FALSE && $sweepRanNow === TRUE && is_file($LibraryLoc.'/swept'));
$outsideTree = makeFolder($base.'/outside-tree', 0700);
storageFile($outsideTree.'/keep.txt', 'keep');
$doomed = makeFolder($bobTree.'/Doomed/deeper/deepest', 0700);
storageFile($doomed.'/file.txt', 'file');
storageLink($bobTree.'/Doomed/out', $outsideTree);
storageLink($bobTree.'/Doomed/deeper/dangling', $base.'/nowhere');
list ($treeWasRemoved, $namesRemoved, $removalIsJudged) = removeStorageTree($bobTree.'/Doomed');
check('a tree is removed whole, its links as links, & nothing a link led to', $treeWasRemoved === TRUE && $removalIsJudged === TRUE && $namesRemoved === 6 && !file_exists($bobTree.'/Doomed')
  && file_get_contents($outsideTree.'/keep.txt') === 'keep', (string)$namesRemoved);
$linkAtTop = storageLink($bobTree.'/TopLink', $outsideTree);
list ($linkWasRemoved, $linkNamesRemoved, $linkIsJudged) = removeStorageTree($linkAtTop);
check('& a link handed to it is removed as a link', $linkWasRemoved === TRUE && $linkNamesRemoved === 1 && !is_link($linkAtTop) && is_file($outsideTree.'/keep.txt'));
list ($goneWasRemoved, $goneNamesRemoved, $goneIsJudged) = removeStorageTree($bobTree.'/NeverThere');
check('& something already gone counts as removed', $goneWasRemoved === TRUE && $goneNamesRemoved === 0 && $goneIsJudged === TRUE);
list ($aliceSpaceReady, $aliceDriveAgain, $aliceFinding) = storageSpace($storageSettings, 'Drive', $alice);
check('removing an account takes its space in every personal library, & no other account\'s', removeAccountStorage('bbbbbbbbbbbbbbbbbb') === TRUE && !file_exists($LibraryLoc.'/Drive/bbbbbbbbbbbbbbbbbb')
  && is_dir($LibraryLoc.'/Drive/aaaaaaaaaaaaaaaaaa') && is_dir($LibraryLoc.'/Shared/Team') && file_get_contents($base.'/outside/secret.txt') === 'secret' && removeAccountStorage('../..') === FALSE);


// Part 11. A request, as answerStorageAction() reads one. Every field is checked before anything is tried.
testRequest(array('StorageAction' => 'list', 'StorageLibrary' => 'Drive', 'StorageFolder' => ''));
list ($storageReply, $fileWasSent, $replyIsJudged) = answerStorageAction($storageSettings, 'list', $alice);
check('a list is answered with its entries & what the user may do', field($storageReply, 'Outcome') === 'listed' && field($storageReply, 'Entries') === array() && field($storageReply, 'Writable') === TRUE
  && field($storageReply, 'Purgeable') === TRUE && $fileWasSent === FALSE && $replyIsJudged === TRUE, json_encode($storageReply));
$fieldCases = array(array(array('StorageLibrary' => 'Dr:ive'), 'list', 'library-unknown'), array(array('StorageLibrary' => 'Elsewhere'), 'list', 'library-unknown'),
  array(array('StorageLibrary' => 'Drive', 'StorageFolder' => '../x'), 'list', 'folder-invalid'), array(array('StorageLibrary' => 'Drive', 'StorageFolder' => array('x')), 'list', 'folder-invalid'),
  array(array('StorageLibrary' => 'Drive', 'StorageNewName' => 'a/b'), 'folder', 'name-invalid'), array(array('StorageLibrary' => 'Drive', 'StorageNewName' => 'a&b;$c.txt'), 'folder', 'made'),
  array(array('StorageLibrary' => 'Drive', 'StorageName' => 'a&b;$c.txt', 'StorageNewName' => 'Ok'), 'rename', 'renamed'),
  array(array('StorageLibrary' => 'Drive', 'StorageName' => 'Ok', 'StorageDestinationFolder' => '../..'), 'move', 'folder-invalid'),
  array(array('StorageLibrary' => 'Drive', 'StorageName' => 'Ok'), 'copy', 'exists'), array(array('StorageLibrary' => 'Drive', 'StorageName' => 'Ok', 'StorageWhenTaken' => 'keep'), 'copy', 'copied'), array(array('StorageLibrary' => 'Drive', 'StorageName' => 'Ok', 'StorageDestinationLibrary' => 'Nowhere'), 'copy', 'library-unknown'),
  array(array('StorageLibrary' => 'Drive', 'StorageName' => 'Ok'), 'delete', 'trashed'), array(array('StorageLibrary' => 'Drive', 'StorageTrashId' => 'x'), 'restore', 'missing'),
  array(array('StorageLibrary' => 'Drive'), 'trash', 'trash-listed'), array(array('StorageLibrary' => 'Drive'), 'empty', 'emptied'),
  array(array('StorageLibrary' => 'Drive', 'StorageName' => 'none.txt'), 'download', 'missing'), array(array('StorageLibrary' => 'Drive'), 'upload', 'upload-failed'));
$wrongAnswers = array();
foreach ($fieldCases as $fieldCase) {
  testRequest($fieldCase[0]);
  list ($storageReply, $fileWasSent, $replyIsJudged) = answerStorageAction($storageSettings, $fieldCase[1], $alice);
  if (field($storageReply, 'Outcome') !== $fieldCase[2] or $replyIsJudged !== TRUE) $wrongAnswers[] = $fieldCase[1].' '.json_encode($fieldCase[0]).' was '.json_encode($storageReply); }
check('each action answers what its fields allow, & a name is used exactly as it was written', $wrongAnswers === array() && is_dir($LibraryLoc.'/Drive/aaaaaaaaaaaaaaaaaa/Files/Ok (2)'), implode("\n", $wrongAnswers));
testRequest(array());
list ($storageReply, $fileWasSent, $replyIsJudged) = answerStorageAction($storageSettings, 'libraries', $bob);
// From v5.1.7 each says its Compression, whether what the account writes to it is compressed, & whether they chose it.
check('the libraries are listed with what each user may do, & how long the trash keeps what it holds', field($storageReply, 'Outcome') === 'libraries' && field($storageReply, 'TrashDays') === 30
  && json_encode(field($storageReply, 'Libraries')) === '[{"Name":"Drive","Kind":"personal","Writable":true,"Purgeable":true,"Level":"none","Levels":[],"Compression":"off","Compresses":false,"CompressChosen":false},'
  .'{"Name":"Shared","Kind":"shared","Writable":false,"Purgeable":false,"Level":"none","Levels":[],"Compression":"off","Compresses":false,"CompressChosen":false}]',
  json_encode($storageReply));
testRequest(array('StorageAction' => 'list', 'StorageName' => "name\0", 'StorageTrashId' => '20261127061500-1a2b3c4d5e6f7a8b', 'StorageWhenTaken' => 'keep '));
check('a field is read only where it is exactly what it must be', storageInput('StorageAction', 'action') === array('list', TRUE) && storageInput('StorageName', 'name') === array('', FALSE)
  && storageInput('StorageTrashId', 'trash-id') === array('20261127061500-1a2b3c4d5e6f7a8b', TRUE) && storageInput('StorageWhenTaken', 'when-taken') === array('', FALSE)
  && storageInput('StorageMissing', 'library') === array('', FALSE) && storageInput('StorageFolder', 'folder') === array(array(), TRUE));


// Part 12. What -v says of each library. Nothing is made, changed or logged.
$storageSettings = testSettings(array('TestLibraries' => array('Drive' => array('Kind' => 'personal', 'Location' => ''), 'Fresh' => array('Kind' => 'personal', 'Location' => ''),
  'Mine' => array('Kind' => 'shared', 'Location' => $elsewhere, 'Writers' => 'none'), 'System' => array('Kind' => 'shared', 'Location' => '/etc/x')), 'TestTrashLifetime' => 0));
$GLOBALS['TestLog'] = array();
$ApacheUser = 'root';
$reportSections = storageReportSections();
$reportRows = array();
foreach ($reportSections['Libraries'] as $reportRow) $reportRows[] = $reportRow['Label'].': '.$reportRow['Text'].($reportRow['Failed'] ? ' (failed)' : '');
check('-v names a library in use, one made on first use, one of its own location, one refused & the trash, & logs & makes nothing', $reportRows === array(
  'Drive: OK, personal, '.$LibraryLoc.'/Drive', 'Fresh: OK, personal, made on first use at '.$LibraryLoc.'/Fresh', 'Mine: OK, shared, nobody writes, '.$elsewhere,
  'System: FAILED, its location /etc/x is in /etc, where the operating system keeps its own files (failed)', 'Data key: NOT PRESENT, -fp makes it', 'Trash: Kept until it is emptied')
  && $GLOBALS['TestLog'] === array()
  && !file_exists($LibraryLoc.'/Fresh'), implode("\n", $reportRows));


// Part 13. Libraries at the install level, from v5.1.0. Each records which data keys its files need, what is written to one is
// encrypted with the data key, what is read from one is decrypted, a copy encrypts or decrypts as it goes, & --storage --encrypt encrypts
// what one already holds, without a lock, whatever a page does to a file while it is encrypted.

// Writes the text a data key's file holds, as -fp writes it, for the key given.
function keyFileText($dataKey) {
  return '<?php die(); ?>'."\n".'HRProprietary data key 1'."\n".'KeyId '.dataKeyId($dataKey)."\n".'Key '.bin2hex($dataKey)."\n"; }

// Encrypts the text given into a new file beneath the scratch folder with the key named, as an upload is encrypted, & hands back its path.
function storeEncrypted($filePath, $plainText, $dataKey) {
  mustBeScratch($filePath);
  makeFolder(dirname($filePath), 0700);
  $source = fopen('php://memory', 'w+b');
  fwrite($source, $plainText);
  rewind($source);
  $target = fopen($filePath, 'xb');
  if (!is_resource($target)) testStop($filePath.' could not be made.');
  list ($wasEncrypted, $bytesWritten, $isJudged) = encryptFileStream($source, strlen($plainText), $target, $dataKey, dataKeyId($dataKey));
  fclose($source);
  fclose($target);
  if ($wasEncrypted !== TRUE or $isJudged !== TRUE or !chmod($filePath, 0600)) testStop($filePath.' could not be encrypted.');
  clearstatcache();
  return $filePath; }

// Reads what a file the data key encrypted holds, as a download decrypts it, or hands back NULL where it is not a whole file the key encrypted.
function openStored($filePath) {
  global $testDataKey, $testKeyId;
  $filePath = onDisk($filePath);
  clearstatcache();
  if (!is_file($filePath) or is_link($filePath)) return NULL;
  $handle = fopen($filePath, 'rb');
  list ($fileState, $header) = classifyEncryptedFile($handle, filesize($filePath), array($testKeyId));
  list ($keyWasOpened, $fileKey) = openFileKey($header, $testDataKey, $testKeyId);
  $target = fopen('php://memory', 'w+b');
  list ($wasDecrypted, $bytesWritten, $isJudged) = ($fileState === 'encrypted' && $keyWasOpened) ? decryptFileRange($handle, $header, $fileKey, 0, max(0, $header['Length'] - 1), $target, FALSE)
    : array(FALSE, 0, FALSE);
  rewind($target);
  $plainText = (string)stream_get_contents($target);
  fclose($handle);
  fclose($target);
  return ($wasDecrypted === TRUE && $isJudged === TRUE) ? $plainText : NULL; }

// Asks how a file would be read, as a download asks before it sends anything. Hands back what prepareStoredFileRead() hands back.
function readAs($storageSpace, $filePath, $preparer = 'prepareStoredFileRead') {
  $filePath = onDisk($filePath);
  $handle = fopen($filePath, 'rb');
  $prepared = $preparer($storageSpace, $handle, filesize($filePath), $filePath);
  fclose($handle);
  return $prepared; }

// Runs --storage --encrypt as the web server account would, & hands back its exit status & what it printed, in that order.
function encryptLibraries($libraryName) {
  ob_start();
  $commandStatus = encryptStorageLibraries($libraryName);
  return array($commandStatus, (string)ob_get_clean()); }

// Says what lstat says of a name that a check compares before & after: its inode, its size & when it was last changed.
function sameFile($filePath) {
  clearstatcache();
  $status = @lstat(onDisk($filePath));
  return is_array($status) ? array($status['ino'], $status['size'], $status['mtime'], $status['nlink']) : array('missing'); }

// Leaves a file as a run of --storage --encrypt that stopped the moment it set the file aside leaves it: encrypted into a folder made for it,
// where it is recorded beside its copy, & renamed into that folder. Hands back the folder.
function setAsideAsRunWould($storageSpace, $folderPath, $itemName, $heldFromTrash) {
  global $testDataKey;
  // / From v5.1.0 a run records the names on the disk, which onDisk() finds, as a run would have listed them.
  $diskPath = onDisk($folderPath.'/'.$itemName);
  list ($folderPath, $itemName) = array(dirname($diskPath), basename($diskPath));
  $workFolder = makeFolder(incomingStoragePath($storageSpace['Incoming']).'.encrypting', 0700);
  storeEncrypted($workFolder.'/Copy', (string)file_get_contents($folderPath.'/'.$itemName), $testDataKey);
  if (recordEncryptingOrigin($storageSpace, $workFolder, $folderPath, $itemName, $heldFromTrash) !== TRUE) testStop('Where '.$itemName.' is could not be recorded in '.$workFolder.'.');
  if (!rename($folderPath.'/'.$itemName, $workFolder.'/Held')) testStop($folderPath.'/'.$itemName.' could not be set aside.');
  clearstatcache();
  return $workFolder; }

// Leaves a file set aside with a record written as given, as a record damaged on the disk would be. Hands back the folder.
function setAsideWithRecord($storageSpace, $plainText, $recordText) {
  $workFolder = makeFolder(incomingStoragePath($storageSpace['Incoming']).'.encrypting', 0700);
  writeScratchFile($workFolder.'/Held', $plainText, 0600);
  writeScratchFile($workFolder.'/Record.json', $recordText, 0600);
  return $workFolder; }

// Runs what the code under test is given to run in a process of its own, & hands back how that process ended. A hook kills the process
// at the moment a check needs, as a power cut or kill -9 would end a run there, so nothing after that moment in it ever runs.
function runUntilKilled($toRun) {
  if (!function_exists('pcntl_fork') or !function_exists('posix_kill')) testStop('A run cannot be killed at a moment here, because PHP has no pcntl & posix, which --storage takes too.');
  $childId = pcntl_fork();
  if ($childId === -1) testStop('A process could not be started to be killed.');
  // / A run its hook never killed is ended another way, so it is never taken for one that was killed where the check meant.
  if ($childId === 0) {
    $toRun();
    posix_kill(posix_getpid(), SIGTERM); }
  $childStatus = 0;
  pcntl_waitpid($childId, $childStatus);
  clearstatcache();
  return (pcntl_wifsignaled($childStatus) && pcntl_wtermsig($childStatus) === SIGKILL) ? 'killed' : 'ended'; }

// Kills the process it is called in, as a hook does at the moment a check names.
function killThisRun() {
  posix_kill(posix_getpid(), SIGKILL); }

$ApacheUser = 'www-data';
makeFolder($SecretLoc, 0750);
if (!chgrp($SecretLoc, 'www-data')) testStop($SecretLoc.' could not be given its role.');
$testDataKey = random_bytes(32);
$testKeyId = dataKeyId($testDataKey);
$otherKey = random_bytes(32);
$otherId = dataKeyId($otherKey);
$keyFile = writeScratchFile($SecretLoc.'/testapp-data-key.php', keyFileText($testDataKey), 0640);
if (!chgrp($keyFile, 'www-data')) testStop($keyFile.' could not be given its group.');
clearstatcache();
$encryptedLibraries = array('Drive' => array('Kind' => 'personal', 'Location' => ''), 'Vault' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install'),
  'Locked' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone', 'Encryption' => 'install'), 'Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'admins', 'Encryption' => 'none'));
$storageSettings = testSettings(array('TestLibraries' => array_merge($encryptedLibraries, array('Jammed' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install'),
  'Mine' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user'), 'Odd' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone', 'Encryption' => 'user'),
  'Cased' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'Install'), 'Flagged' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => TRUE)))));
check('a library is at the install level where its Encryption says install, at the user level where it says user & it is personal, at none where it says none or nothing, & is refused where it says anything else',
  field($storageSettings['Libraries']['Vault'], 'Level') === 'install' && field($storageSettings['Libraries']['Locked'], 'Level') === 'install'
  && field($storageSettings['Libraries']['Drive'], 'Level') === 'none' && field($storageSettings['Libraries']['Shared'], 'Level') === 'none' && field($storageSettings['Libraries']['Mine'], 'Level') === 'user'
  && (string)field($storageSettings['Refused'], 'Odd') === 'its Encryption is user, which only a personal library may be'
  && (string)field($storageSettings['Refused'], 'Cased') === 'its Encryption is not none, install or user'
  && (string)field($storageSettings['Refused'], 'Flagged') === 'its Encryption is not none, install or user' && count($storageSettings['Refused']) === 3, json_encode($storageSettings));
list ($vaultReady, $bobVault) = storageSpace($storageSettings, 'Vault', $bob);
list ($driveReady, $bobDrive) = storageSpace($storageSettings, 'Drive', $bob);
list ($lockedReady, $bobLocked) = storageSpace($storageSettings, 'Locked', $bob);
check('every space carries its library\'s level & the record of the keys its files need, in .testapp at the top of its library, personal or shared', $vaultReady === TRUE
  && $bobVault['Level'] === 'install' && $bobVault['KeyRecord'] === $LibraryLoc.'/Vault/.testapp/Encryption' && $driveReady === TRUE && $bobDrive['Level'] === 'none'
  && $bobDrive['KeyRecord'] === $LibraryLoc.'/Drive/.testapp/Encryption' && $lockedReady === TRUE && $bobLocked['Level'] === 'install'
  && $bobLocked['KeyRecord'] === $LibraryLoc.'/Locked/.testapp/Encryption' && !file_exists($LibraryLoc.'/Vault/.testapp'), json_encode($bobVault));
$vaultTree = $bobVault['Tree'];
$driveTree = $bobDrive['Tree'];

$vaultRecord = $bobVault['KeyRecord'];
check('a library that never had a file encrypted keeps no record, which is read as naming no key', readStorageKeyIds($vaultRecord) === array(TRUE, array()));
check('a key is recorded in .testapp, which is made at the top of a personal library the first time, & both are private', recordStorageKeyId($vaultRecord, $testKeyId) === TRUE
  && (string)file_get_contents($vaultRecord) === 'KeyId '.$testKeyId."\n" && (fileperms($vaultRecord) & 0777) === 0600 && (fileperms(dirname($vaultRecord)) & 0777) === 0700
  && namesIn(dirname($vaultRecord)) === array('Encryption'));
check('a key is recorded once, another is added after it, & what is not an identifier never is', recordStorageKeyId($vaultRecord, $testKeyId) === TRUE
  && recordStorageKeyId($vaultRecord, '0123456789abcdef') === TRUE && recordStorageKeyId($vaultRecord, 'ABCDEF0123456789') === FALSE && recordStorageKeyId($vaultRecord, '') === FALSE
  && recordStorageKeyId($vaultRecord, $testKeyId."\n") === FALSE && readStorageKeyIds($vaultRecord) === array(TRUE, array($testKeyId, '0123456789abcdef'))
  && namesIn(dirname($vaultRecord)) === array('Encryption'), (string)file_get_contents($vaultRecord));
$manyIds = '';
for ($idNumber = 0; $idNumber < 257; $idNumber++) $manyIds .= 'KeyId '.sprintf('%016x', $idNumber)."\n";
$recordCases = array('naming no key' => "KeyId zz\n", 'without its line end' => 'KeyId '.$testKeyId, 'empty' => '', 'with a blank line' => 'KeyId '.$testKeyId."\n\n",
  'in capitals' => 'KEYID '.$testKeyId."\n", 'naming 257 keys' => $manyIds, 'with a key in capitals' => 'KeyId '.strtoupper(sprintf('%016x', 3054198966))."\n");
$wronglyRead = array();
foreach ($recordCases as $caseName => $recordText) {
  $casePath = writeScratchFile(makeFolder($base.'/records/'.preg_replace('/[^a-z0-9]+/', '-', $caseName), 0700).'/Encryption', $recordText, 0600);
  if (readStorageKeyIds($casePath) !== array(FALSE, array()) or recordStorageKeyId($casePath, $testKeyId) !== FALSE or (string)file_get_contents($casePath) !== $recordText) $wronglyRead[] = $caseName; }
$fullRecord = writeScratchFile(makeFolder($base.'/records/full', 0700).'/Encryption', substr($manyIds, 0, 256 * 23), 0600);
$linkedRecord = storageLink(makeFolder($base.'/records/linked', 0700).'/Encryption', $fullRecord);
$firstName = writeScratchFile(makeFolder($base.'/records/first-name', 0700).'/Encryption', 'KeyId '.$testKeyId."\n", 0600);
$secondRecord = makeFolder($base.'/records/second-name', 0700).'/Encryption';
if (!link($firstName, $secondRecord)) testStop('A second name for a record could not be made.');
check('a record that names anything but one key to a line, or more than 256, is never read & never written, so nothing it named is lost', $wronglyRead === array(),
  implode(', ', $wronglyRead));
check('a record of 256 keys is read whole, & is full', count(readStorageKeyIds($fullRecord)[1]) === 256 && recordStorageKeyId($fullRecord, $testKeyId) === FALSE
  && strlen((string)file_get_contents($fullRecord)) === 256 * 23);
liftFunctionsInto('closed', $storageCoreFile, array('readStorageKeyIds'), array());
standInFor('closed', array('is_executable'));
setHooks(array('is_executable' => function ($arguments) { return array('answer', FALSE); }));
$closedRead = closed\readStorageKeyIds($base.'/records/closed/Encryption');
$closedMissing = closed\readStorageKeyIds(makeFolder($base.'/records/closed', 0700).'/Encryption');
setHooks(array());
check('a record missing from a folder that is not there is none, & one missing from a folder that cannot be entered, or that is a file, is never read', $closedRead === array(TRUE, array())
  && $closedMissing === array(FALSE, array()) && readStorageKeyIds(writeScratchFile($base.'/records/a-file', 'a file', 0600).'/Encryption') === array(FALSE, array()));
check('a link at a record, or a record with a second name, is never read & never written through', readStorageKeyIds($linkedRecord) === array(FALSE, array())
  && recordStorageKeyId($linkedRecord, $testKeyId) === FALSE && is_link($linkedRecord) && readStorageKeyIds($secondRecord) === array(FALSE, array())
  && readStorageKeyIds($firstName) === array(FALSE, array()) && recordStorageKeyId($secondRecord, $otherId) === FALSE
  && (string)file_get_contents($firstName) === 'KeyId '.$testKeyId."\n");

liftFunctionsInto('unjudged', $storageCoreFile, array('storageDataKey'), array());
standInFor('unjudged', array('readDataKey'));
setHooks(array('readDataKey' => function ($arguments) use ($testDataKey, $testKeyId) { return array('answer', array(TRUE, $testDataKey, $testKeyId, '', FALSE)); }));
$GLOBALS['TestLog'] = array();
$unjudgedKey = unjudged\storageDataKey();
setHooks(array());
check('a data key whose reading fails its own sanity check is never used, & that is error 53001', $unjudgedKey === array(FALSE, '', '')
  && logHolds('ERROR!!! 53001, The data key is unusable, so no encrypted file can be written or read.'), implode("\n", $GLOBALS['TestLog']));
list ($driveMayWrite, $driveEncryption) = storageWriteEncryption($bobDrive);
list ($vaultMayWrite, $vaultEncryption) = storageWriteEncryption($bobVault);
check('a write to a library at none needs no key, & one at the install level reads the data key', $driveMayWrite === TRUE
  && $driveEncryption === array('Level' => 'none', 'DataKey' => '', 'KeyId' => '', 'Known' => array(), 'Keys' => array(), 'Refused' => '') && $vaultMayWrite === TRUE && field($vaultEncryption, 'Level') === 'install'
  && field($vaultEncryption, 'DataKey') === $testDataKey && field($vaultEncryption, 'KeyId') === $testKeyId && field($vaultEncryption, 'Keys') === array($testKeyId => $testDataKey)
  && field($vaultEncryption, 'Refused') === '');
makeFolder($LibraryLoc.'/Jammed', 0700);
writeScratchFile($LibraryLoc.'/Jammed/.testapp', 'a file where the folder goes', 0600);
list ($jammedReady, $bobJammed) = storageSpace($storageSettings, 'Jammed', $bob);
$GLOBALS['TestLog'] = array();
list ($jammedMayWrite, $jammedEncryption) = storageWriteEncryption($bobJammed);
check('a library at the install level whose record cannot be written is never written, which is error 53005', $jammedReady === TRUE && $jammedMayWrite === FALSE
  && field($jammedEncryption, 'DataKey') === '' && logHolds('ERROR!!! 53005, The library Jammed could not record that its files need the data key '.$testKeyId.', so nothing was written to it.'),
  implode("\n", $GLOBALS['TestLog']));
$keyAside = setAside($keyFile);
$GLOBALS['TestLog'] = array();
list ($keylessMayWrite, $keylessEncryption) = storageWriteEncryption($bobVault);
check('& nor is one whose data key cannot be read, which is error 53001', $keylessMayWrite === FALSE && field($keylessEncryption, 'DataKey') === ''
  && logHolds('ERROR!!! 53001, The data key is missing, so no encrypted file can be written or read. Run -fp as root, which makes it or says what is wrong with it.'), implode("\n", $GLOBALS['TestLog']));
if (!rename($keyAside, $keyFile)) testStop('The data key could not be put back.');

$uploadText = random_bytes(150000);
$upload = writeScratchFile($base.'/php-upload', $uploadText, 0600);
$incomingCopy = $bobVault['Incoming'].'/20990101000000-aaaaaaaaaaaaaaaa';
check('an upload is encrypted straight from where PHP kept it, which is taken away at once, into the incoming folder, & is private there',
  encryptStorageUpload($upload, $incomingCopy, $vaultEncryption) === TRUE && !file_exists($upload) && openStored($incomingCopy) === $uploadText && (fileperms($incomingCopy) & 0777) === 0600
  && filesize($incomingCopy) === encryptedFileBytes(150000) && strpos((string)file_get_contents($incomingCopy), substr($uploadText, 1000, 64)) === FALSE);
$secondUpload = writeScratchFile($base.'/php-upload-2', 'second', 0600);
check('one that cannot be encrypted where it is to wait is taken away all the same, & leaves nothing behind', encryptStorageUpload($secondUpload, $bobVault['Incoming'].'/Nothing/here', $vaultEncryption) === FALSE
  && !file_exists($secondUpload) && !file_exists($bobVault['Incoming'].'/Nothing'));
liftFunctionsInto('halfupload', $storageCoreFile, array('encryptStorageUpload'), array('unlink'));
standInFor('halfupload', array('encryptFileStream'));
setHooks(array('encryptFileStream' => function ($arguments) { return array('answer', array(FALSE, 0, TRUE)); }));
$halfUpload = writeScratchFile($base.'/php-upload-3', 'third', 0600);
$halfIncoming = $bobVault['Incoming'].'/20990101000000-bbbbbbbbbbbbbbbb';
$halfWasEncrypted = halfupload\encryptStorageUpload($halfUpload, $halfIncoming, $vaultEncryption);
setHooks(array());
check('an upload that could not be encrypted whole leaves nothing half encrypted behind, & where PHP kept it is taken away', $halfWasEncrypted === FALSE
  && !file_exists($halfIncoming) && !file_exists($halfUpload));
check('& one that was encrypted is put in place as any upload is', placeStorageItem($incomingCopy, $vaultTree, 'uploaded.bin') === TRUE && openStored(onDisk($vaultTree.'/uploaded.bin')) === $uploadText
  && namesIn($bobVault['Incoming']) === array());

storeEncrypted($vaultTree.'/secret.txt', str_repeat('s', 1000), $testDataKey);
$plainText = 'stored before the library was encrypted';
storageFile($vaultTree.'/plain.txt', $plainText);
storeEncrypted($vaultTree.'/lookalike.bin', 'another installation encrypted this', $otherKey);
$lookalikeBytes = (string)file_get_contents(onDisk($vaultTree.'/lookalike.bin'));
storeEncrypted($vaultTree.'/damaged.bin', random_bytes(70000), $testDataKey);
writeScratchFile($vaultTree.'/damaged.bin', substr((string)file_get_contents(onDisk($vaultTree.'/damaged.bin')), 0, -1), 0600);
list ($vaultListed, $vaultEntries) = listStorageFolder($bobVault, array());
$listedSizes = array();
foreach ($vaultEntries as $vaultEntry) $listedSizes[(string)$vaultEntry['Name']] = $vaultEntry['Size'];
check('a listing gives an encrypted file the size its user stored, & any other file its size on the disk', $listedSizes === array('damaged.bin' => encryptedFileBytes(70000) - 1,
  'lookalike.bin' => encryptedFileBytes(35), 'plain.txt' => strlen($plainText), 'secret.txt' => 1000, 'uploaded.bin' => 150000), json_encode($listedSizes));
$GLOBALS['TestLog'] = array();
list ($secretState, $secretHeader, $secretKey, $secretLength) = readAs($bobVault, $vaultTree.'/secret.txt');
list ($plainState, $plainHeader, $plainKey, $plainLength) = readAs($bobVault, $vaultTree.'/plain.txt');
list ($lookalikeState, $lookalikeHeader, $lookalikeKey, $lookalikeLength) = readAs($bobVault, $vaultTree.'/lookalike.bin');
check('a file the data key encrypted is read as encrypted, with its own key & the length that was stored, & any other as it is, & nothing is a warning', $secretState === 'encrypted'
  && field($secretHeader, 'Length') === 1000 && strlen($secretKey) === 32 && $secretLength === 1000 && $plainState === 'plain' && $plainHeader === array() && $plainKey === ''
  && $plainLength === strlen($plainText) && $lookalikeState === 'plain' && $lookalikeLength === encryptedFileBytes(35) && $GLOBALS['TestLog'] === array(), implode("\n", $GLOBALS['TestLog']));
list ($damagedState, $damagedHeader, $damagedKey) = readAs($bobVault, $vaultTree.'/damaged.bin');
check('a file it encrypted that is not whole is unavailable, & a warning names it', $damagedState === 'unavailable' && $damagedHeader === array() && $damagedKey === ''
  && logHolds('WARNING!!! The file '.$vaultTree.'/damaged.bin is damaged, so it could not be read.'), implode("\n", $GLOBALS['TestLog']));
$otherSpace = array('Library' => 'Other', 'KeyRecord' => writeScratchFile(makeFolder($base.'/records/other', 0700).'/Encryption', 'KeyId '.$testKeyId."\nKeyId ".$otherId."\n", 0600));
list ($otherState) = readAs($otherSpace, $vaultTree.'/lookalike.bin');
check('one that names another data key its library records is unavailable, & a warning names the key', $otherState === 'unavailable'
  && logHolds('WARNING!!! The file '.$vaultTree.'/lookalike.bin needs the data key '.$otherId.', which is not the one in Secrets, so it could not be read.'), implode("\n", $GLOBALS['TestLog']));
$unreadableSpace = array('Library' => 'Unreadable', 'KeyRecord' => $base.'/records/naming-no-key/Encryption');
list ($unreadablePlainState) = readAs($unreadableSpace, $vaultTree.'/plain.txt');
check('where its library\'s record cannot be read, even a plain file is unavailable, because nothing can say it is plain, & that is a warning', $unreadablePlainState === 'unavailable'
  && logHolds('WARNING!!! The record of the data keys the files of the library Unreadable need, at '.$base.'/records/naming-no-key/Encryption, cannot be read, so none of its files was read.'));
liftFunctionsInto('nocore', $storageCoreFile, array('prepareStoredFileRead'), array());
standInFor('nocore', array('storageEncryptionIsLoaded'));
setHooks(array('storageEncryptionIsLoaded' => function ($arguments) { return array('answer', FALSE); }));
$GLOBALS['TestLog'] = array();
list ($nocoreState, $nocoreHeader, $nocoreKey, $nocoreLength) = readAs($bobVault, $vaultTree.'/secret.txt', 'nocore\prepareStoredFileRead');
list ($nocoreDriveState) = readAs($bobDrive, writeScratchFile($driveTree.'/drive.txt', 'in Drive', 0600), 'nocore\prepareStoredFileRead');
setHooks(array());
check('where the Encryption Core cannot be loaded, a library that records a key sends nothing, which is error 53000, & one that records none is read as it always was',
  $nocoreState === 'unavailable' && $nocoreKey === '' && logHolds('ERROR!!! 53000, A library needs the Encryption Core') && $nocoreDriveState === 'plain', implode("\n", $GLOBALS['TestLog']));

storageFile($driveTree.'/report.txt', 'a plain report');
touch(onDisk($driveTree.'/report.txt'), 1500000000);
list ($inOutcome, $inName, $inJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'report.txt', $bobVault, array(), 'keep');
check('a copy into a library at the install level is encrypted on the way, keeps when it was last changed, & leaves nothing waiting', $inOutcome === 'copied' && $inName === 'report.txt'
  && $inJudged === TRUE && openStored(onDisk($vaultTree.'/report.txt')) === 'a plain report' && strpos((string)file_get_contents(onDisk($vaultTree.'/report.txt')), 'plain report') === FALSE
  && filemtime(onDisk($vaultTree.'/report.txt')) === 1500000000 && namesIn($bobVault['Incoming']) === array(), $inOutcome);
list ($outOutcome, $outName) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'secret.txt', $bobDrive, array(), 'keep');
check('a copy out of one, into a library at none, is decrypted on the way', $outOutcome === 'copied' && (string)file_get_contents(onDisk($driveTree.'/secret.txt')) === str_repeat('s', 1000)
  && namesIn($bobDrive['Incoming']) === array(), $outOutcome);
$secretBytes = (string)file_get_contents(onDisk($vaultTree.'/secret.txt'));
list ($withinOutcome, $withinName) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'secret.txt', $bobVault, array(), 'keep');
check('a copy within a library at the install level copies what the data key encrypted exactly as it is', $withinOutcome === 'copied' && $withinName === 'secret (2).txt'
  && (string)file_get_contents(onDisk($vaultTree.'/secret (2).txt')) === $secretBytes, $withinOutcome);
storeEncrypted($vaultTree.'/Mixed/Inner/deep.txt', 'deep', $testDataKey);
storageFile($vaultTree.'/Mixed/flat.txt', 'flat');
list ($mixedOutOutcome) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'Mixed', $bobDrive, array(), 'keep');
list ($mixedInOutcome, $mixedInName) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'Mixed', $bobVault, array(), 'keep');
check('a folder copied out is decrypted file by file, a plain file in it is copied as it is, & copied back in, every file in it is encrypted', $mixedOutOutcome === 'copied'
  && (string)file_get_contents(onDisk($driveTree.'/Mixed/Inner/deep.txt')) === 'deep' && (string)file_get_contents(onDisk($driveTree.'/Mixed/flat.txt')) === 'flat' && $mixedInOutcome === 'copied'
  && $mixedInName === 'Mixed (2)' && openStored(onDisk($vaultTree.'/Mixed (2)/flat.txt')) === 'flat' && openStored(onDisk($vaultTree.'/Mixed (2)/Inner/deep.txt')) === 'deep', $mixedOutOutcome.' '.$mixedInOutcome);
list ($installMeasured, $installBytes) = storageCopyBytes($driveTree.'/Mixed', 'install');
list ($noneMeasured, $noneBytes) = storageCopyBytes($driveTree.'/Mixed', 'none');
check('a copy into a library at the install level is measured as though every file in it were encrypted, & any other as it always was', $installMeasured === TRUE
  && $installBytes === 2 * encryptedFileBytes(4) && $noneMeasured === TRUE && $noneBytes === storageItemBytes($driveTree.'/Mixed')[1], $installBytes.' '.$noneBytes);
$GLOBALS['TestLog'] = array();
list ($damagedOutcome) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'damaged.bin', $bobDrive, array(), 'keep');
storageFile($vaultTree.'/Broken/fine.txt', 'fine');
writeScratchFile($vaultTree.'/Broken/damaged.bin', (string)file_get_contents(onDisk($vaultTree.'/damaged.bin')), 0600);
list ($brokenOutcome) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'Broken', $bobDrive, array(), 'keep');
check('a damaged file is never copied, nor a folder that holds one, & a warning names it', $damagedOutcome === 'unavailable' && !file_exists(onDisk($driveTree.'/damaged.bin'))
  && $brokenOutcome === 'unavailable' && !file_exists(onDisk($driveTree.'/Broken')) && namesIn($bobDrive['Incoming']) === array()
  && logHolds('WARNING!!! The file '.$vaultTree.'/damaged.bin is damaged, so it was not copied.'), $damagedOutcome.' '.$brokenOutcome.' '.implode("\n", $GLOBALS['TestLog']));
$GLOBALS['TestLog'] = array();
list ($otherCopied, $otherFinding, $otherJudged) = copyStorageFileAt($vaultTree.'/lookalike.bin', $bobVault['Incoming'].'/other-copy',
  array('Level' => 'install', 'DataKey' => $testDataKey, 'KeyId' => $testKeyId, 'Known' => array($testKeyId, $otherId)));
check('a file another data key encrypted, where its library records that key, is never copied into a library at the install level either, & a warning names the key',
  $otherCopied === FALSE && $otherFinding === 'unavailable' && $otherJudged === TRUE && !file_exists($bobVault['Incoming'].'/other-copy')
  && logHolds('WARNING!!! The file '.$vaultTree.'/lookalike.bin needs the data key '.$otherId.', which is not the one in Secrets, so it was not copied.'), implode("\n", $GLOBALS['TestLog']));
liftFunctionsInto('nocopycore', $storageCoreFile, array('copyStorageFileAt'), array());
standInFor('nocopycore', array('storageEncryptionIsLoaded'));
setHooks(array('storageEncryptionIsLoaded' => function ($arguments) { return array('answer', FALSE); }));
list ($nocoreCopied, $nocoreFinding) = nocopycore\copyStorageFileAt($vaultTree.'/secret.txt', $bobDrive['Incoming'].'/nocore-copy', array('Level' => 'none', 'DataKey' => '', 'KeyId' => '',
  'Known' => array($testKeyId)));
list ($nocorePlainCopied) = nocopycore\copyStorageFileAt($driveTree.'/drive.txt', $bobDrive['Incoming'].'/nocore-plain', array('Level' => 'none', 'DataKey' => '', 'KeyId' => '', 'Known' => array()));
setHooks(array());
check('where the Encryption Core cannot be loaded, nothing a library that records a key holds is copied, & a library that records none copies as it always did',
  $nocoreCopied === FALSE && $nocoreFinding === 'unavailable' && !file_exists($bobDrive['Incoming'].'/nocore-copy') && $nocorePlainCopied === TRUE
  && (string)file_get_contents($bobDrive['Incoming'].'/nocore-plain') === 'in Drive');
setAside($bobDrive['Incoming'].'/nocore-plain');
$keyAside = setAside($keyFile);
$GLOBALS['TestLog'] = array();
list ($keylessOutcome) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'secret.txt', $bobDrive, array(), 'keep');
list ($keylessPlainOutcome, $keylessPlainName) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'plain.txt', $bobDrive, array(), 'keep');
list ($keylessInOutcome) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'report.txt', $bobVault, array(), 'keep');
if (!rename($keyAside, $keyFile)) testStop('The data key could not be put back.');
check('where the data key cannot be read, a file it encrypted is not copied out, a plain one is, nothing is copied in, & only error 53001 says why', $keylessOutcome === 'unavailable'
  && $keylessPlainOutcome === 'copied' && (string)file_get_contents(onDisk($driveTree.'/'.$keylessPlainName)) === $plainText && $keylessInOutcome === 'unavailable' && logHolds('ERROR!!! 53001, ')
  && !logHolds('so it was not copied'), implode("\n", $GLOBALS['TestLog']));

// --storage --encrypt, on everything above, & on a library a page has been writing to while it was at none.
$storageSettings = testSettings(array('TestLibraries' => array_merge($encryptedLibraries, array('Locked' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone', 'Encryption' => 'none')))));
list ($lockedReady, $bobLockedNone) = storageSpace($storageSettings, 'Locked', $bob);
list ($teamOutcome) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'report.txt', $bobLockedNone, array(), 'keep');
$teamBefore = sameFile(onDisk($LibraryLoc.'/Locked/report.txt'));
$authorsBefore = namesIn($LibraryLoc.'/Locked/.testapp/Authors');
$storageSettings = testSettings(array('TestLibraries' => $encryptedLibraries));
list ($lockedReady, $bobLocked) = storageSpace($storageSettings, 'Locked', $bob);
storageFile($vaultTree.'/old.txt', 'kept since 2020');
touch(onDisk($vaultTree.'/old.txt'), 1600000000);
storageFile($vaultTree.'/empty.txt', '');
storageFile($vaultTree.'/linked.txt', 'one file, two names');
if (!link(onDisk($vaultTree.'/linked.txt'), $vaultTree.'/linked-too.txt')) testStop('A second name could not be made.');
storageLink($vaultTree.'/outlink', $base.'/outside/secret.txt');
storageFile($vaultTree.'/trashed.txt', 'deleted, & still a user\'s');
storageFile($vaultTree.'/Trashed Folder/inside.txt', 'deleted with its folder');
trashStorageItem($bobVault, array(), 'trashed.txt');
trashStorageItem($bobVault, array(), 'Trashed Folder');
$keptBefore = array('uploaded.bin' => sameFile(onDisk($vaultTree.'/uploaded.bin')), 'secret.txt' => sameFile(onDisk($vaultTree.'/secret.txt')), 'damaged.bin' => sameFile(onDisk($vaultTree.'/damaged.bin')),
  'linked.txt' => sameFile(onDisk($vaultTree.'/linked.txt')), 'drive.txt' => sameFile(onDisk($driveTree.'/drive.txt')));
$GLOBALS['TestLog'] = array();
list ($firstStatus, $firstSaid) = encryptLibraries('');
list ($trashListed, $trashEntries) = listStorageTrash($bobVault);
$trashSizes = array();
foreach ($trashEntries as $trashEntry) $trashSizes[(string)$trashEntry['Name']] = $trashEntry['Size'];
check('--storage --encrypt names the data key, & encrypts every plain file in every library at the install level, keeping when each was last changed',
  strpos($firstSaid, PHP_EOL.'Encrypting with the data key '.$testKeyId.PHP_EOL) === 0 && openStored(onDisk($vaultTree.'/plain.txt')) === $plainText && openStored(onDisk($vaultTree.'/old.txt')) === 'kept since 2020'
  && filemtime(onDisk($vaultTree.'/old.txt')) === 1600000000 && openStored(onDisk($vaultTree.'/empty.txt')) === '' && filesize(onDisk($vaultTree.'/empty.txt')) === 144
  && openStored(onDisk($vaultTree.'/Mixed/flat.txt')) === 'flat' && openStored(onDisk($vaultTree.'/Broken/fine.txt')) === 'fine' && (fileperms(onDisk($vaultTree.'/plain.txt')) & 0777) === 0600, $firstSaid);
check('a file another installation encrypted is encrypted as any other, & read back exactly as it was stored', openStored(onDisk($vaultTree.'/lookalike.bin')) === $lookalikeBytes
  && strlen($lookalikeBytes) === encryptedFileBytes(35));
check('what the trash holds is encrypted, & listed with the size that was stored', $trashSizes === array('Trashed Folder' => 0, 'trashed.txt' => strlen('deleted, & still a user\'s'))
  && count(namesIn($bobVault['Trash'])) === 2, json_encode($trashEntries));
check('a file already encrypted, a damaged one, one with a second name, a link & a library at none are left exactly as they were',
  sameFile(onDisk($vaultTree.'/uploaded.bin')) === $keptBefore['uploaded.bin'] && sameFile(onDisk($vaultTree.'/secret.txt')) === $keptBefore['secret.txt']
  && sameFile(onDisk($vaultTree.'/damaged.bin')) === $keptBefore['damaged.bin'] && sameFile(onDisk($vaultTree.'/linked.txt')) === $keptBefore['linked.txt'] && is_link(onDisk($vaultTree.'/outlink'))
  && (string)file_get_contents($base.'/outside/secret.txt') === 'secret' && sameFile(onDisk($driveTree.'/drive.txt')) === $keptBefore['drive.txt']);
check('& each it passed over is named with why, & the run ends 1', $firstStatus === 1
  && strpos($firstSaid, '  PASSED OVER '.onDisk($vaultTree.'/linked.txt').', because it has a second name, & encrypting one would leave the other as it was'.PHP_EOL) !== FALSE
  && strpos($firstSaid, '  PASSED OVER '.onDisk($vaultTree.'/linked-too.txt').', because it has a second name') !== FALSE
  && strpos($firstSaid, '  PASSED OVER '.onDisk($vaultTree.'/Broken/damaged.bin').', because it is a file the data key encrypted, & it is not whole'.PHP_EOL) !== FALSE
  && strpos($firstSaid, '  PASSED OVER '.onDisk($vaultTree.'/damaged.bin').', because it is a file the data key encrypted, & it is not whole'.PHP_EOL) !== FALSE
  && preg_match('/^  Vault {23}[0-9]+ file\(s\) encrypted, [0-9]+ already were, [1-9][0-9]* name\(s\) sealed, 0 failed$/m', $firstSaid) === 1
  && preg_match('/^  Locked {22}1 file\(s\) encrypted, 0 already were, [1-9][0-9]* name\(s\) sealed, 0 failed$/m', $firstSaid) === 1 && strpos($firstSaid, 'Drive') === FALSE && strpos($firstSaid, 'Shared') === FALSE
  && logHolds('WARNING!!! --storage --encrypt left something in the libraries as it was.'), $firstSaid);
check('in a shared library, who added a file is recorded again for the file that takes its place, & the record of the file it replaced goes', $teamOutcome === 'copied'
  && openStored(onDisk($LibraryLoc.'/Locked/report.txt')) === 'a plain report' && sameFile(onDisk($LibraryLoc.'/Locked/report.txt'))[0] !== $teamBefore[0]
  && readStorageAuthor($bobLocked, onDisk($LibraryLoc.'/Locked/report.txt')) === array('bbbbbbbbbbbbbbbbbb', TRUE) && count(namesIn($LibraryLoc.'/Locked/.testapp/Authors')) === count($authorsBefore)
  && !in_array((string)$teamBefore[0], namesIn($LibraryLoc.'/Locked/.testapp/Authors'), TRUE), json_encode(readStorageAuthor($bobLocked, onDisk($LibraryLoc.'/Locked/report.txt'))));
check('both libraries record the key, nothing is left waiting in an incoming folder, & the lock is kept in Libraries, where no library can be named for it',
  readStorageKeyIds($vaultRecord)[1] === array($testKeyId, '0123456789abcdef') && readStorageKeyIds($bobLocked['KeyRecord']) === array(TRUE, array($testKeyId))
  && namesIn($bobVault['Incoming']) === array() && namesIn($bobLocked['Incoming']) === array() && is_file($LibraryLoc.'/encrypting.lock'));
list ($restoreOutcome, $restoredName) = restoreStorageItem($bobVault, $trashEntries[1]['Name'] === 'trashed.txt' ? $trashEntries[1]['Id'] : $trashEntries[0]['Id']);
check('what is put back from the trash stays encrypted, & is read as it was stored', $restoreOutcome === 'restored' && openStored(onDisk($vaultTree.'/'.$restoredName)) === 'deleted, & still a user\'s', $restoreOutcome);
// A name set aside is still a name of the file, so both are set aside, as an administrator would take the file out of the library.
setAside(onDisk($vaultTree.'/linked.txt'));
setAside(onDisk($vaultTree.'/linked-too.txt'));
setAside(onDisk($vaultTree.'/damaged.bin'));
setAside(onDisk($vaultTree.'/Broken/damaged.bin'));
storageFile($vaultTree.'/late.txt', 'added after the first run');
list ($secondStatus, $secondSaid) = encryptLibraries('');
list ($thirdStatus, $thirdSaid) = encryptLibraries('');
check('with the file with two names & the damaged files taken away, a second run encrypts the one file added since & ends 0, & a third finds nothing to do', $secondStatus === 0
  && preg_match('/^  Vault {23}1 file\(s\) encrypted, [1-9][0-9]* already were, [0-9]+ name\(s\) sealed, 0 failed$/m', $secondSaid) === 1 && openStored(onDisk($vaultTree.'/late.txt')) === 'added after the first run'
  && $thirdStatus === 0 && preg_match('/^  Vault {23}0 file\(s\) encrypted, [1-9][0-9]* already were, [0-9]+ name\(s\) sealed, 0 failed$/m', $thirdSaid) === 1
  && preg_match('/^  Locked {22}0 file\(s\) encrypted, 1 already were, [0-9]+ name\(s\) sealed, 0 failed$/m', $thirdSaid) === 1, $secondSaid.$thirdSaid);
list ($driveStatus, $driveSaid) = encryptLibraries('Drive');
list ($nowhereStatus, $nowhereSaid) = encryptLibraries('Nowhere');
list ($vaultStatus, $vaultSaid) = encryptLibraries('Vault');
check('one library is named to encrypt it alone, & one not at the install level, or not there, is refused', $driveStatus === 1
  && trim($driveSaid) === 'The library Drive is at neither the install nor the user level, & its users may raise it to neither, so nothing in it is encrypted. Set its Encryption or its EncryptionUpTo to install or user first.' && $nowhereStatus === 1
  && trim($nowhereSaid) === 'There is no library named Nowhere that can be used. Run -v to see each library.' && $vaultStatus === 0 && strpos($vaultSaid, '  Vault') !== FALSE
  && strpos($vaultSaid, 'Locked') === FALSE, $driveSaid.$nowhereSaid.$vaultSaid);
$heldLock = fopen($LibraryLoc.'/encrypting.lock', 'c');
flock($heldLock, LOCK_EX);
list ($lockedOutStatus, $lockedOutSaid) = encryptLibraries('');
flock($heldLock, LOCK_UN);
fclose($heldLock);
check('one runs at a time', $lockedOutStatus === 1 && trim($lockedOutSaid) === 'The libraries are being encrypted already. Wait for that to finish.', $lockedOutSaid);
storageFile($vaultTree.'/more.txt', 'more');
$storageSettings = testSettings(array('TestLibraries' => $encryptedLibraries, 'TestReserve' => 1000000000));
list ($fullStatus, $fullSaid) = encryptLibraries('');
check('a run that would leave the disk less than --Storage Reserve-- stops there, says so, & encrypts nothing', $fullStatus === 1
  && preg_match('/^  Vault {23}0 file\(s\) encrypted, [0-9]+ already were, [0-9]+ name\(s\) sealed, 0 failed\. STOPPED, the disk would keep less than --Storage Reserve--$/m', $fullSaid) === 1
  && (string)file_get_contents(onDisk($vaultTree.'/more.txt')) === 'more', $fullSaid);
$storageSettings = testSettings(array('TestLibraries' => $encryptedLibraries));
$keyAside = setAside($keyFile);
list ($keylessStatus, $keylessSaid) = encryptLibraries('');
$moreWithoutKey = (string)file_get_contents(onDisk($vaultTree.'/more.txt'));
if (!rename($keyAside, $keyFile)) testStop('The data key could not be put back.');
$storageSettings = testSettings(array('TestLibraries' => array('Drive' => array('Kind' => 'personal', 'Location' => ''))));
list ($noneStatus, $noneSaid) = encryptLibraries('');
$storageSettings = testSettings(array('TestLibraries' => array_merge($encryptedLibraries, array('Jammed' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install'),
  'Fresh' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install')))));
list ($jammedStatus, $jammedSaid) = encryptLibraries('');
check('nothing is encrypted without the data key, there is nothing to do where no library is at the install level, & a library that cannot record the key is passed over whole',
  $keylessStatus === 1 && trim($keylessSaid) === 'The data key cannot be read, so nothing was encrypted. Run -fp as root, which makes it or says what is wrong with it.'
  && $moreWithoutKey === 'more' && $noneStatus === 1 && strpos($noneSaid, 'No library is at the install or the user level, or lets its users raise it to either.') !== FALSE && $jammedStatus === 1
  && strpos($jammedSaid, '  '.str_pad('Jammed', 28).'FAILED, the web server account cannot write its own folder in '.$LibraryLoc.'/Jammed, so nothing in it was encrypted'.PHP_EOL) !== FALSE
  && strpos($jammedSaid, '  '.str_pad('Fresh', 28).'NOTHING TO ENCRYPT, it is made on first use'.PHP_EOL) !== FALSE && openStored(onDisk($vaultTree.'/more.txt')) === 'more',
  $keylessSaid.$noneSaid.$jammedSaid);
$storageSettings = testSettings(array('TestLibraries' => $encryptedLibraries));

// The moments that matter, each made to happen by a stand-in for one call, in a namespace that holds its own copy of the functions that make it.
$vaultEncryption = array('Level' => 'install', 'DataKey' => $testDataKey, 'KeyId' => $testKeyId, 'Known' => array($testKeyId, '0123456789abcdef'));
liftFunctionsInto('grown', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile'), array('unlink', 'rmdir', 'rename'));
standInFor('grown', array('fstat', 'rename'));
storageFile($vaultTree.'/growing.txt', 'before');
setHooks(array('fstat' => function ($arguments, $callNumber) use ($vaultTree) { if ($callNumber === 2) file_put_contents($vaultTree.'/growing.txt', ' & after', FILE_APPEND); }));
list ($grownOutcome, $grownJudged) = grown\encryptStoredFile($bobVault, $vaultTree, 'growing.txt', FALSE, $vaultEncryption, 0);
$grownRenames = (int)($TestHookCalls['rename'] ?? 0);
setHooks(array());
check('a file a page changed while it was encrypted is never set aside, is left as the page left it, plain, & is tried again next time', $grownOutcome === 'changed'
  && $grownJudged === TRUE && $grownRenames === 0
  && (string)file_get_contents(onDisk($vaultTree.'/growing.txt')) === 'before & after' && namesIn($bobVault['Incoming']) === array(), $grownOutcome);
liftFunctionsInto('taken', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile'), array('unlink', 'rmdir', 'rename'));
standInFor('taken', array('rename'));
storageFile($vaultTree.'/taken.txt', 'the first file');
setHooks(array('rename' => function ($arguments) use ($vaultTree) { $renamed = rename($arguments[0], $arguments[1]); writeScratchFile($vaultTree.'/taken.txt', 'a page put this here', 0600);
  return array('answer', $renamed); }));
$GLOBALS['TestLog'] = array();
list ($takenOutcome, $takenJudged) = taken\encryptStoredFile($bobVault, $vaultTree, 'taken.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
check('a file whose name a page took while it was encrypted is put beside it, encrypted, & what the page put there is left as it is, & that is a warning', $takenOutcome === 'encrypted'
  && (string)file_get_contents(onDisk($vaultTree.'/taken.txt')) === 'a page put this here' && openStored(onDisk($vaultTree.'/taken (2).txt')) === 'the first file' && namesIn($bobVault['Incoming']) === array()
  && logHolds('WARNING!!! A file was put back beside where it was as '.$vaultTree.'/taken (2).txt, encrypted, because something took its name while it was encrypted.'), $takenOutcome);
liftFunctionsInto('swapped', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile'), array('unlink', 'rmdir', 'rename'));
standInFor('swapped', array('rename'));
storageFile($vaultTree.'/swapped.txt', 'the file that was read');
touch(onDisk($vaultTree.'/swapped.txt'), 1400000000);
$swappedAside = '';
$swappedIn = str_pad('its stand-in', strlen('the file that was read'), '.');
setHooks(array('rename' => function ($arguments, $callNumber) use ($vaultTree, &$swappedAside, $swappedIn) { if ($callNumber === 1) { $swappedAside = setAside(onDisk($vaultTree.'/swapped.txt'));
  writeScratchFile($vaultTree.'/swapped.txt', $swappedIn, 0600); touch(onDisk($vaultTree.'/swapped.txt'), 1400000000); } }));
list ($swappedOutcome, $swappedJudged) = swapped\encryptStoredFile($bobVault, $vaultTree, 'swapped.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
check('a file swapped for another of the same size & time, between the read & the moment it is set aside, is told apart by what it is, & goes back as it was',
  $swappedOutcome === 'changed' && (string)file_get_contents(onDisk($vaultTree.'/swapped.txt')) === $swappedIn && (string)file_get_contents($swappedAside) === 'the file that was read'
  && namesIn($bobVault['Incoming']) === array(), $swappedOutcome);
liftFunctionsInto('heldchange', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile'), array('unlink', 'rmdir', 'rename'));
standInFor('heldchange', array('rename'));
storageFile($vaultTree.'/appended.txt', 'written once');
touch(onDisk($vaultTree.'/appended.txt'), 1300000000);
setHooks(array('rename' => function ($arguments, $callNumber) use ($vaultTree) { if ($callNumber === 1) { file_put_contents($vaultTree.'/appended.txt', ', & added to', FILE_APPEND);
  touch(onDisk($vaultTree.'/appended.txt'), 1300000000); } }));
list ($appendedOutcome) = heldchange\encryptStoredFile($bobVault, $vaultTree, 'appended.txt', FALSE, $vaultEncryption, 0);
storageFile($vaultTree.'/second.txt', 'about to have two names');
setHooks(array('rename' => function ($arguments, $callNumber) use ($vaultTree) { if ($callNumber === 1 && !link(onDisk($vaultTree.'/second.txt'), $vaultTree.'/second-name.txt')) testStop('A second name could not be made.'); }));
list ($secondOutcome) = heldchange\encryptStoredFile($bobVault, $vaultTree, 'second.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
check('a file added to in the moment before it is set aside, its time put back, or given a second name in that moment, goes back as it is, plain, & nothing is lost',
  $appendedOutcome === 'changed' && (string)file_get_contents(onDisk($vaultTree.'/appended.txt')) === 'written once, & added to' && $secondOutcome === 'changed'
  && (string)file_get_contents(onDisk($vaultTree.'/second.txt')) === 'about to have two names' && fileinode(onDisk($vaultTree.'/second.txt')) === fileinode(onDisk($vaultTree.'/second-name.txt'))
  && namesIn($bobVault['Incoming']) === array(), $appendedOutcome.' '.$secondOutcome);
setAside(onDisk($vaultTree.'/second.txt'));
setAside(onDisk($vaultTree.'/second-name.txt'));
liftFunctionsInto('vanished', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile', 'placeStorageItem'), array('unlink', 'rmdir', 'rename'));
standInFor('vanished', array('link'));
storageFile($vaultTree.'/Going/going.txt', 'its folder is going');
touch(onDisk($vaultTree.'/Going/going.txt'), 1550000000);
$goingAside = '';
setHooks(array('link' => function ($arguments, $callNumber) use ($vaultTree, &$goingAside) { if ($callNumber === 1) $goingAside = setAside(onDisk($vaultTree.'/Going')); }));
list ($vanishedOutcome, $vanishedJudged) = vanished\encryptStoredFile($bobVault, $vaultTree.'/Going', 'going.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
check('a file whose folder a page moved or deleted while it was encrypted is put back at the top of its space, as it was, so nothing is left where a sweep would take it',
  $vanishedOutcome === 'changed' && (string)file_get_contents(onDisk($vaultTree.'/going.txt')) === 'its folder is going' && filemtime(onDisk($vaultTree.'/going.txt')) === 1550000000
  && namesIn($goingAside) === array() && namesIn($bobVault['Incoming']) === array(), $vanishedOutcome.' '.implode(' ', namesIn($bobVault['Incoming'])));
liftFunctionsInto('stuck', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile', 'placeStorageItem'), array('unlink', 'rmdir', 'rename'));
standInFor('stuck', array('link', 'rename'));
storageFile($vaultTree.'/stuck.txt', 'nowhere to go back to');
touch(onDisk($vaultTree.'/stuck.txt'), 1450000000);
setHooks(array('link' => function ($arguments) { return array('answer', FALSE); }, 'rename' => function ($arguments, $callNumber) { if ($callNumber > 1) return array('answer', FALSE); }));
$GLOBALS['TestLog'] = array();
list ($stuckOutcome, $stuckJudged) = stuck\encryptStoredFile($bobVault, $vaultTree, 'stuck.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
$stuckFolders = namesIn($bobVault['Incoming']);
$stuckHeld = $bobVault['Incoming'].'/'.(string)reset($stuckFolders).'/Held';
check('a file that could not be put back is left in the folder it was set aside in, with its own times & the record of where it goes back, the folder is given the time it was found, & that is error 53006, which names it',
  $stuckOutcome === 'failed' && $stuckJudged === TRUE && count($stuckFolders) === 1 && storageEntryIsEncrypting((string)reset($stuckFolders))
  && namesIn(dirname($stuckHeld)) === array('Held', 'Record.json') && (string)file_get_contents($stuckHeld) === 'nowhere to go back to' && filemtime($stuckHeld) === 1450000000
  && filemtime(dirname($stuckHeld)) >= time() - 60 && !file_exists(onDisk($vaultTree.'/stuck.txt'))
  && logHolds('ERROR!!! 53006, A file set aside to be encrypted could not be put back, & is at '.$stuckHeld.'. Move it back by hand. Nothing takes it away, & the next --storage --encrypt, sweep or page sealing its space tries again to put it back.'),
  $stuckOutcome.' '.implode("\n", $GLOBALS['TestLog']));
touch(dirname($stuckHeld), time() - 2 * 86400);
list ($stuckSwept, $stuckSweptCount) = sweepStorageFolders($bobVault['Trash'], $bobVault['Incoming'], 30);
check('& the sweep never takes it, two days on as on the first', $stuckSwept === TRUE && $stuckSweptCount === 0 && is_file($stuckHeld) && is_file(dirname($stuckHeld).'/Record.json'));
$GLOBALS['TestLog'] = array();
list ($stuckReturned, $stuckLeft, $stuckSeen, $stuckRecoveryJudged) = recoverEncryptingFolders($bobVault, TRUE);
check('& once it can be, the next run or a sweep puts it back from its record, as it was, says so, & takes the folder away', $stuckReturned === array($vaultTree.'/stuck.txt')
  && $stuckLeft === array() && $stuckSeen === 1 && $stuckRecoveryJudged === TRUE && (string)file_get_contents(onDisk($vaultTree.'/stuck.txt')) === 'nowhere to go back to'
  && filemtime(onDisk($vaultTree.'/stuck.txt')) === 1450000000 && namesIn($bobVault['Incoming']) === array()
  && logHolds('WARNING!!! A file set aside to be encrypted was put back at '.$vaultTree.'/stuck.txt, because what was encrypting it stopped.'), implode("\n", $GLOBALS['TestLog']));
trashStorageItem($bobVault, array(), 'stuck.txt');
list ($trashListed, $trashEntries) = listStorageTrash($bobVault);
$stuckEntry = $bobVault['Trash'].'/'.$trashEntries[0]['Id'];
liftFunctionsInto('purged', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile', 'placeStorageItem'), array('unlink', 'rmdir', 'rename'));
standInFor('purged', array('link'));
$purgedAside = '';
setHooks(array('link' => function ($arguments, $callNumber) use ($stuckEntry, &$purgedAside) { if ($callNumber === 1) $purgedAside = setAside($stuckEntry); }));
$GLOBALS['TestLog'] = array();
list ($purgedOutcome, $purgedJudged) = purged\encryptStoredFile($bobVault, $stuckEntry, 'Item', TRUE, $vaultEncryption, 0);
setHooks(array());
check('what a trash entry held is let go where the entry was deleted forever while it was encrypted, so nothing deleted forever comes back', $purgedOutcome === 'changed'
  && !file_exists($stuckEntry) && namesIn($bobVault['Incoming']) === array() && !in_array(basename($stuckEntry), namesIn($bobVault['Trash']), TRUE)
  && !logHolds('53006') && !file_exists(onDisk($vaultTree.'/stuck.txt')), $purgedOutcome.' '.implode("\n", $GLOBALS['TestLog']));

// A run that stops at any moment loses nothing, & the next run or a sweep finds what it left. Each moment is left as a run that stopped
// there leaves it, & two are made by killing a run there, in a process of its own, as a power cut or kill -9 would.
storageFile($vaultTree.'/Crash/left.txt', 'set aside when the run stopped');
touch(onDisk($vaultTree.'/Crash/left.txt'), 1500000000);
$leftFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Crash', 'left.txt', FALSE);
$leftRecord = json_decode((string)file_get_contents($leftFolder.'/Record.json'), TRUE);
$leftCopy = lstat($leftFolder.'/Copy');
check('before a file is set aside, where it goes back to & which file its copy is are recorded beside the copy, each name as hexadecimal, & the record is private',
  $leftRecord === array('Place' => 'tree', 'Entry' => '', 'Folder' => array(bin2hex('Crash')), 'Name' => bin2hex('left.txt'), 'Device' => $leftCopy['dev'], 'Copy' => $leftCopy['ino'])
  && (fileperms($leftFolder.'/Record.json') & 0777) === 0600 && storageEntryIsEncrypting(basename($leftFolder)) && !storageEntryIsEncrypting(basename($leftFolder, '.encrypting'))
  && !storageEntryIsEncrypting(basename($leftFolder).'.part'), json_encode($leftRecord));
touch($leftFolder, time() - 3 * 86400);
list ($leftSwept, $leftSweptCount) = sweepStorageFolders($bobVault['Trash'], $bobVault['Incoming'], 30);
check('the sweep never takes a folder a file was set aside in, however long ago it was left', $leftSwept === TRUE && $leftSweptCount === 0 && is_file($leftFolder.'/Held'));
storageFile($vaultTree.'/Crash/fresh.txt', 'set aside a moment ago');
$freshFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Crash', 'fresh.txt', FALSE);
$GLOBALS['TestLog'] = array();
list ($agedReturned, $agedStuck, $agedSeen) = recoverEncryptingFolders($bobVault, FALSE);
$freshWasLeft = is_file($freshFolder.'/Held');
check('where a run may be working, a folder unchanged for a day is seen to, & its file put back where it was, as it was, & one changed since is left to the run',
  $agedReturned === array($vaultTree.'/Crash/left.txt') && $agedStuck === array() && $agedSeen === 1 && $freshWasLeft
  && (string)file_get_contents(onDisk($vaultTree.'/Crash/left.txt')) === 'set aside when the run stopped' && filemtime(onDisk($vaultTree.'/Crash/left.txt')) === 1500000000
  && namesIn($bobVault['Incoming']) === array(basename($freshFolder)) && logHolds('WARNING!!! A file set aside to be encrypted was put back at '.$vaultTree.'/Crash/left.txt, because what was encrypting it stopped.'),
  json_encode($agedReturned).' '.implode("\n", $GLOBALS['TestLog']));
list ($idleReturned, $idleStuck, $idleSeen, $idleJudged) = recoverEncryptingFolders($bobVault, TRUE);
check('& where no run is working, every one is seen to at once', $idleReturned === array($vaultTree.'/Crash/fresh.txt') && $idleStuck === array() && $idleSeen === 1 && $idleJudged === TRUE
  && (string)file_get_contents(onDisk($vaultTree.'/Crash/fresh.txt')) === 'set aside a moment ago' && namesIn($bobVault['Incoming']) === array(), json_encode($idleReturned));
storageFile($vaultTree.'/Crash/placed.txt', 'its copy had its name, & a second in the folder');
$placedFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Crash', 'placed.txt', FALSE);
if (!link($placedFolder.'/Copy', $vaultTree.'/Crash/placed.txt')) testStop('A copy could not be given the name of the file it was made from.');
storageFile($vaultTree.'/Crash/renamed.txt', 'its copy had its name, & no other');
$renamedFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Crash', 'renamed.txt', FALSE);
if (!rename($renamedFolder.'/Copy', $vaultTree.'/Crash/renamed.txt')) testStop('A copy could not be renamed into the place of the file it was made from.');
$GLOBALS['TestLog'] = array();
list ($placedReturned, $placedStuck, $placedSeen) = recoverEncryptingFolders($bobVault, TRUE);
check('where the copy had taken the file\'s name, by its device & inode, the file it took the place of is let go, as the run would have, & nothing is put back',
  $placedReturned === array() && $placedStuck === array() && $placedSeen === 2 && openStored(onDisk($vaultTree.'/Crash/placed.txt')) === 'its copy had its name, & a second in the folder'
  && sameFile(onDisk($vaultTree.'/Crash/placed.txt'))[3] === 1 && openStored(onDisk($vaultTree.'/Crash/renamed.txt')) === 'its copy had its name, & no other' && namesIn($bobVault['Incoming']) === array()
  && logHolds('The encrypted copy of '.$vaultTree.'/Crash/placed.txt was in place before what was encrypting it stopped, so the file it took the place of was let go.')
  && !logHolds('WARNING!!!'), implode("\n", $GLOBALS['TestLog']));
storageFile($vaultTree.'/Crash/early.txt', 'never set aside');
$earlyBefore = sameFile(onDisk($vaultTree.'/Crash/early.txt'));
$earlyFolder = makeFolder(incomingStoragePath($bobVault['Incoming']).'.encrypting', 0700);
storeEncrypted($earlyFolder.'/Copy', 'never set aside', $testDataKey);
$earlyRecorded = recordEncryptingOrigin($bobVault, $earlyFolder, $vaultTree.'/Crash', 'early.txt', FALSE);
list ($earlyReturned, $earlyStuck, $earlySeen) = recoverEncryptingFolders($bobVault, TRUE);
check('a folder a run that stopped before it set its file aside left holds nothing a file needs, & is taken away, the file left as it was', $earlyRecorded === TRUE
  && $earlyReturned === array() && $earlyStuck === array() && $earlySeen === 1 && namesIn($bobVault['Incoming']) === array() && sameFile(onDisk($vaultTree.'/Crash/early.txt')) === $earlyBefore);
storageFile($vaultTree.'/Crash/taken.txt', 'the file set aside');
$takenFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Crash', 'taken.txt', FALSE);
storageFile($vaultTree.'/Crash/taken.txt', 'a page put this here since');
storageFile($vaultTree.'/Leaving/left-behind.txt', 'its folder went');
$leavingFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Leaving', 'left-behind.txt', FALSE);
$leavingAside = setAside(onDisk($vaultTree.'/Leaving'));
storageFile($vaultTree.'/Pointed/Inner/pointed.txt', 'a folder on its way is a link now');
$pointedFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Pointed/Inner', 'pointed.txt', FALSE);
$pointedAside = setAside(onDisk($vaultTree.'/Pointed'));
makeFolder($base.'/elsewhere/Inner', 0700);
storageLink($vaultTree.'/Pointed', $base.'/elsewhere');
list ($movedReturned, $movedStuck, $movedSeen) = recoverEncryptingFolders($bobVault, TRUE);
sort($movedReturned);
check('a file whose name was taken since goes back beside it, & one whose folder went, or has a link on its way now, which is never followed, goes to the top of its space, & nothing is replaced',
  $movedReturned === array($vaultTree.'/Crash/taken (2).txt', $vaultTree.'/left-behind.txt', $vaultTree.'/pointed.txt') && $movedStuck === array() && $movedSeen === 3
  && (string)file_get_contents(onDisk($vaultTree.'/Crash/taken.txt')) === 'a page put this here since' && (string)file_get_contents(onDisk($vaultTree.'/Crash/taken (2).txt')) === 'the file set aside'
  && (string)file_get_contents(onDisk($vaultTree.'/left-behind.txt')) === 'its folder went' && (string)file_get_contents(onDisk($vaultTree.'/pointed.txt')) === 'a folder on its way is a link now'
  && namesIn($base.'/elsewhere/Inner') === array() && namesIn($leavingAside) === array() && namesIn($bobVault['Incoming']) === array(), json_encode($movedReturned));
list ($aliceVaultReady, $aliceVault) = storageSpace($storageSettings, 'Vault', $alice);
$recordShape = array('Place' => 'tree', 'Entry' => '', 'Folder' => array(), 'Name' => bin2hex('kept.txt'), 'Device' => 1, 'Copy' => 1);
$badRecords = array('that is not JSON' => 'not a record', 'naming a folder of two dots' => json_encode(array_merge($recordShape, array('Folder' => array(bin2hex('..'))))),
  'naming a file with a slash in its name' => json_encode(array_merge($recordShape, array('Name' => bin2hex('a/b')))),
  'naming neither the tree nor the trash' => json_encode(array_merge($recordShape, array('Place' => 'elsewhere'))),
  'naming a trash entry for the tree' => json_encode(array_merge($recordShape, array('Entry' => '20260101000000-0123456789abcdef'))),
  'naming a trash entry that is not one' => json_encode(array_merge($recordShape, array('Place' => 'trash', 'Entry' => '../Files', 'Name' => bin2hex('Item')))),
  'naming a file of a trash entry that is not its Item' => json_encode(array_merge($recordShape, array('Place' => 'trash', 'Entry' => '20260101000000-0123456789abcdef'))),
  'naming its file in capitals' => json_encode(array_merge($recordShape, array('Name' => strtoupper(bin2hex('kept.txt'))))),
  'with a field more' => json_encode(array_merge($recordShape, array('More' => 1))), 'with its device as text' => json_encode(array_merge($recordShape, array('Device' => '1'))),
  'with its fields in another order' => json_encode(array_reverse($recordShape, TRUE)));
$badlyRead = array();
$GLOBALS['TestLog'] = array();
foreach ($badRecords as $caseName => $recordText) {
  $badFolder = setAsideWithRecord($aliceVault, 'kept '.$caseName, $recordText);
  list ($badOutcome, $badPath, $badJudged) = recoverEncryptingFolder($aliceVault, $badFolder);
  if ($badOutcome !== 'stuck' or $badJudged !== TRUE or $badPath !== '' or (string)file_get_contents($badFolder.'/Held') !== 'kept '.$caseName or (string)file_get_contents($badFolder.'/Record.json') !== $recordText
    or !logHolds('ERROR!!! 53006, A file set aside to be encrypted could not be put back, & is at '.$badFolder.'/Held.')) $badlyRead[] = $caseName;
  // An administrator moves it by hand, as error 53006 says, so nothing is left for a later run.
  setAside($badFolder); }
$keptFolder = setAsideWithRecord($bobLocked, 'kept for the library', json_encode(array_merge($recordShape, array('Name' => bin2hex('.testapp')))));
list ($keptOutcome) = recoverEncryptingFolder($bobLocked, $keptFolder);
$keptStill = (string)file_get_contents($keptFolder.'/Held');
setAside($keptFolder);
check('a file whose record is damaged, or names anything but a place in its own space, is never moved or let go, & that is error 53006, which names it',
  $aliceVaultReady === TRUE && $badlyRead === array() && $keptOutcome === 'stuck' && $keptStill === 'kept for the library' && namesIn($aliceVault['Incoming']) === array(), implode(', ', $badlyRead));
storageFile($vaultTree.'/binned.txt', 'in the trash when the run stopped');
storageFile($vaultTree.'/purged-meanwhile.txt', 'deleted forever while it was set aside');
storageFile($vaultTree.'/Album/photo.txt', 'a photo');
storageFile($vaultTree.'/Album/other.txt', 'another photo');
trashStorageItem($bobVault, array(), 'binned.txt');
trashStorageItem($bobVault, array(), 'purged-meanwhile.txt');
trashStorageItem($bobVault, array(), 'Album');
list ($trashListed, $trashNow) = listStorageTrash($bobVault);
$trashIds = array();
foreach ($trashNow as $trashEntry) $trashIds[$trashEntry['Name']] = $trashEntry['Id'];
$binnedEntry = $bobVault['Trash'].'/'.$trashIds['binned.txt'];
$purgedEntry = $bobVault['Trash'].'/'.$trashIds['purged-meanwhile.txt'];
$albumEntry = $bobVault['Trash'].'/'.$trashIds['Album'];
setAsideAsRunWould($bobVault, $binnedEntry, 'Item', TRUE);
setAsideAsRunWould($bobVault, $purgedEntry, 'Item', TRUE);
setAsideAsRunWould($bobVault, $albumEntry.'/Item', 'photo.txt', TRUE);
setAside($purgedEntry);
list ($albumOutcome, $albumName) = restoreStorageItem($bobVault, $trashIds['Album']);
$GLOBALS['TestLog'] = array();
list ($trashReturned, $trashStuck, $trashSeen) = recoverEncryptingFolders($bobVault, TRUE);
list ($trashListed, $trashAfter) = listStorageTrash($bobVault);
$photoId = '';
foreach ($trashAfter as $trashEntry) if ($trashEntry['Name'] === 'photo.txt') $photoId = $trashEntry['Id'];
check('a file the trash held goes back into its entry, one whose entry was deleted forever meanwhile is let go, & one from a folder put back meanwhile goes to the trash as an entry of its own, so it is never lost',
  count($trashReturned) === 2 && in_array($binnedEntry.'/Item', $trashReturned, TRUE) && in_array($bobVault['Trash'], $trashReturned, TRUE) && $trashStuck === array() && $trashSeen === 3
  && (string)file_get_contents($binnedEntry.'/Item') === 'in the trash when the run stopped' && $albumOutcome === 'restored' && shownNamesIn($vaultTree.'/'.$albumName) === array('other.txt')
  && $photoId !== '' && (string)file_get_contents($bobVault['Trash'].'/'.$photoId.'/Item') === 'a photo' && !in_array('purged-meanwhile.txt', namesOf($trashAfter), TRUE)
  && !file_exists(onDisk($vaultTree.'/photo.txt')) && namesIn($bobVault['Incoming']) === array()
  && logHolds('A file set aside to be encrypted was let go, because the trash entry that held it was deleted forever meanwhile.')
  && logHolds('WARNING!!! A file set aside to be encrypted from a folder in the trash of the library Vault was put in that trash as an entry of its own, named photo.txt, because the folder was put back or deleted forever while the file was set aside.'),
  json_encode($trashReturned).' '.implode("\n", $GLOBALS['TestLog']));
storageFile($vaultTree.'/Holiday/beach.txt', 'a beach');
storageFile($vaultTree.'/Holiday/hill.txt', 'a hill');
trashStorageItem($bobVault, array(), 'Holiday');
list ($trashListed, $trashNow) = listStorageTrash($bobVault);
$holidayId = '';
foreach ($trashNow as $trashEntry) if ($trashEntry['Name'] === 'Holiday') $holidayId = $trashEntry['Id'];
liftFunctionsInto('restored', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile', 'placeStorageItem'), array('unlink', 'rmdir', 'rename'));
standInFor('restored', array('link'));
$holidayOutcome = '';
setHooks(array('link' => function ($arguments, $callNumber) use ($bobVault, $holidayId, &$holidayOutcome) { if ($callNumber === 1) list ($holidayOutcome) = restoreStorageItem($bobVault, $holidayId); }));
$GLOBALS['TestLog'] = array();
list ($restoredOutcome, $restoredJudged) = restored\encryptStoredFile($bobVault, $bobVault['Trash'].'/'.$holidayId.'/Item', 'beach.txt', TRUE, $vaultEncryption, 0);
setHooks(array());
list ($trashListed, $trashAfter) = listStorageTrash($bobVault);
$beachId = '';
foreach ($trashAfter as $trashEntry) if ($trashEntry['Name'] === 'beach.txt') $beachId = $trashEntry['Id'];
check('& a folder the trash held, put back while a file of it was encrypted, comes back without the file, which goes to the trash as an entry of its own, as it was',
  $holidayOutcome === 'restored' && $restoredOutcome === 'changed' && $restoredJudged === TRUE && shownNamesIn($vaultTree.'/Holiday') === array('hill.txt') && $beachId !== ''
  && (string)file_get_contents($bobVault['Trash'].'/'.$beachId.'/Item') === 'a beach' && !file_exists(onDisk($vaultTree.'/beach.txt')) && namesIn($bobVault['Incoming']) === array()
  && logHolds('WARNING!!! A file set aside to be encrypted from a folder in the trash of the library Vault was put in that trash as an entry of its own, named beach.txt'),
  $holidayOutcome.' '.$restoredOutcome.' '.implode("\n", $GLOBALS['TestLog']));
liftFunctionsInto('killed', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile'), array('unlink', 'rmdir', 'rename'));
standInFor('killed', array('rename'));
storageFile($vaultTree.'/Killed/killed.txt', 'the run was killed with this set aside');
touch(onDisk($vaultTree.'/Killed/killed.txt'), 1600000000);
setHooks(array('rename' => function ($arguments) { $renamed = rename($arguments[0], $arguments[1]); killThisRun(); return array('answer', $renamed); }));
$killedRun = runUntilKilled(function () use ($bobVault, $vaultTree, $vaultEncryption) { killed\encryptStoredFile($bobVault, $vaultTree.'/Killed', 'killed.txt', FALSE, $vaultEncryption, 0); });
setHooks(array());
$killedFolders = namesIn($bobVault['Incoming']);
check('a run killed the moment it set a file aside leaves the file, its copy & the record of where it goes back, together, & nothing where the file was',
  $killedRun === 'killed' && count($killedFolders) === 1 && storageEntryIsEncrypting((string)reset($killedFolders))
  && namesIn($bobVault['Incoming'].'/'.(string)reset($killedFolders)) === array('Copy', 'Held', 'Record.json') && !file_exists(onDisk($vaultTree.'/Killed/killed.txt')), $killedRun.' '.json_encode($killedFolders));
liftFunctionsInto('killedlate', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'placeStorageItem'), array('unlink', 'rmdir', 'rename'));
standInFor('killedlate', array('link'));
storageFile($vaultTree.'/Killed/late.txt', 'killed once its copy had its name');
setHooks(array('link' => function ($arguments) { $linked = link($arguments[0], $arguments[1]); killThisRun(); return array('answer', $linked); }));
$lateRun = runUntilKilled(function () use ($bobVault, $vaultTree, $vaultEncryption) { killedlate\encryptStoredFile($bobVault, $vaultTree.'/Killed', 'late.txt', FALSE, $vaultEncryption, 0); });
setHooks(array());
check('& one killed the moment its copy took the file\'s name leaves the copy under two names & the file set aside', $lateRun === 'killed'
  && openStored(onDisk($vaultTree.'/Killed/late.txt')) === 'killed once its copy had its name' && sameFile(onDisk($vaultTree.'/Killed/late.txt'))[3] === 2 && count(namesIn($bobVault['Incoming'])) === 2, $lateRun);
$GLOBALS['TestLog'] = array();
list ($afterKillStatus, $afterKillSaid) = encryptLibraries('Vault');
check('the next run puts back what a killed run set aside, & says so, sees as done the copy that had the file\'s name, encrypts what it put back, & ends 0',
  $afterKillStatus === 0 && strpos($afterKillSaid, '  PUT BACK '.$vaultTree.'/Killed/killed.txt, which was left set aside'.PHP_EOL) !== FALSE && substr_count($afterKillSaid, 'PUT BACK') === 1
  && openStored(onDisk($vaultTree.'/Killed/killed.txt')) === 'the run was killed with this set aside' && filemtime(onDisk($vaultTree.'/Killed/killed.txt')) === 1600000000
  && openStored(onDisk($vaultTree.'/Killed/late.txt')) === 'killed once its copy had its name' && sameFile(onDisk($vaultTree.'/Killed/late.txt'))[3] === 1 && namesIn($bobVault['Incoming']) === array(),
  $afterKillSaid.implode("\n", $GLOBALS['TestLog']));
liftFunctionsInto('synced', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'recordEncryptingOrigin'), array('unlink', 'rmdir', 'rename'));
standInFor('synced', array('fsync', 'rename'));
storageFile($vaultTree.'/synced.txt', 'on the disk before it is set aside');
$syncsBeforeAside = -1;
setHooks(array('rename' => function ($arguments, $callNumber) use (&$syncsBeforeAside) { if ($callNumber === 1) $syncsBeforeAside = (int)($GLOBALS['TestHookCalls']['fsync'] ?? 0); }));
list ($syncedOutcome) = synced\encryptStoredFile($bobVault, $vaultTree, 'synced.txt', FALSE, $vaultEncryption, 0);
// The copy is handed to the disk first & the record second, so a stand-in that refuses one call refuses one of them alone.
setHooks(array('fsync' => function ($arguments, $callNumber) { if ($callNumber === 1) return array('answer', FALSE); }));
storageFile($vaultTree.'/unsynced.txt', 'the disk would not take its copy');
$unsyncedBefore = sameFile(onDisk($vaultTree.'/unsynced.txt'));
list ($unsyncedOutcome) = synced\encryptStoredFile($bobVault, $vaultTree, 'unsynced.txt', FALSE, $vaultEncryption, 0);
$unsyncedRenames = (int)($TestHookCalls['rename'] ?? 0);
setHooks(array('fsync' => function ($arguments, $callNumber) { if ($callNumber === 2) return array('answer', FALSE); }));
storageFile($vaultTree.'/unsynced-record.txt', 'the disk would not take its record');
$unsyncedRecordBefore = sameFile(onDisk($vaultTree.'/unsynced-record.txt'));
$GLOBALS['TestLog'] = array();
list ($unsyncedRecordOutcome) = synced\encryptStoredFile($bobVault, $vaultTree, 'unsynced-record.txt', FALSE, $vaultEncryption, 0);
$unsyncedRecordRenames = (int)($TestHookCalls['rename'] ?? 0);
setHooks(array());
check('the copy & the record of where its file goes back are each on the disk before the file is set aside, & a file whose copy, or record, the disk would not take is never set aside',
  $syncedOutcome === 'encrypted' && $syncsBeforeAside === 2 && openStored(onDisk($vaultTree.'/synced.txt')) === 'on the disk before it is set aside' && $unsyncedOutcome === 'failed'
  && $unsyncedRenames === 0 && sameFile(onDisk($vaultTree.'/unsynced.txt')) === $unsyncedBefore && $unsyncedRecordOutcome === 'failed' && $unsyncedRecordRenames === 0
  && sameFile(onDisk($vaultTree.'/unsynced-record.txt')) === $unsyncedRecordBefore && namesIn($bobVault['Incoming']) === array()
  && logHolds('WARNING!!! The file '.$vaultTree.'/unsynced-record.txt was not encrypted, because where it is could not be recorded in '),
  $syncedOutcome.' '.$syncsBeforeAside.' '.$unsyncedOutcome.' '.$unsyncedRecordOutcome);
liftFunctionsInto('unrecorded', $storageCoreFile, array('recordStorageKeyId', 'writeStorageRecord'), array('unlink', 'rename'));
standInFor('unrecorded', array('fsync'));
$unrecordedPath = makeFolder($base.'/records/unsynced', 0700).'/Encryption';
setHooks(array('fsync' => function ($arguments) { return array('answer', FALSE); }));
$unrecordedKept = unrecorded\recordStorageKeyId($unrecordedPath, $testKeyId);
setHooks(array());
check('a record of the keys the disk would not take is never put in place, so it never names a key it may not hold', $unrecordedKept === FALSE && !file_exists($unrecordedPath)
  && namesIn(dirname($unrecordedPath)) === array());
storageFile($vaultTree.'/Swept/swept.txt', 'the sweep puts this back');
$sweptFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Swept', 'swept.txt', FALSE);
storageFile($LibraryLoc.'/Locked/notes.txt', 'the sweep puts this back too');
$sharedFolder = setAsideAsRunWould($bobLocked, $LibraryLoc.'/Locked', 'notes.txt', FALSE);
// From v5.1.0 whatever encrypts what a space holds takes the space's own lock, so the sweep asks each space's lock, not the run's.
$heldSpaceLock = fopen(dirname($bobVault['Incoming']).'/Encrypting.lock', 'c');
$heldSharedLock = fopen(dirname($bobLocked['Incoming']).'/Encrypting.lock', 'c');
flock($heldSpaceLock, LOCK_EX);
flock($heldSharedLock, LOCK_EX);
list ($busySwept) = sweepStorage($storageSettings);
$busyLeft = (is_file($sweptFolder.'/Held') && is_file($sharedFolder.'/Held'));
flock($heldSpaceLock, LOCK_UN);
flock($heldSharedLock, LOCK_UN);
fclose($heldSpaceLock);
fclose($heldSharedLock);
$heldLock = fopen($LibraryLoc.'/encrypting.lock', 'c');
flock($heldLock, LOCK_EX);
$GLOBALS['TestLog'] = array();
list ($idleSwept) = sweepStorage($storageSettings);
flock($heldLock, LOCK_UN);
fclose($heldLock);
check('a sweep leaves what something may still be using in a space whose lock is held, & puts back what runs left, personal & shared, once none is, whatever the run\'s own lock says',
  $busySwept === TRUE && $busyLeft
  && $idleSwept === TRUE && (string)file_get_contents(onDisk($vaultTree.'/Swept/swept.txt')) === 'the sweep puts this back' && (string)file_get_contents(onDisk($LibraryLoc.'/Locked/notes.txt')) === 'the sweep puts this back too'
  && namesIn($bobVault['Incoming']) === array() && namesIn($bobLocked['Incoming']) === array(), implode("\n", $GLOBALS['TestLog']));
storageFile($LibraryLoc.'/Locked/credited.txt', 'bob added this');
list ($creditWasRecorded) = recordStorageAuthors($bobLocked, $LibraryLoc.'/Locked/credited.txt');
$creditedBefore = sameFile(onDisk($LibraryLoc.'/Locked/credited.txt'));
$creditedFolder = setAsideAsRunWould($bobLocked, $LibraryLoc.'/Locked', 'credited.txt', FALSE);
if (!link($creditedFolder.'/Copy', $LibraryLoc.'/Locked/credited.txt')) testStop('A copy could not be given the name of the file it was made from.');
list ($creditedReturned, $creditedStuck, $creditedSeen) = recoverEncryptingFolders($bobLocked, TRUE);
check('in a shared library, where the copy had taken the file\'s name, who added the file is recorded for the copy, as the run would have, & the record of the file it took the place of goes',
  $creditWasRecorded === TRUE && $creditedSeen === 1 && $creditedReturned === array() && openStored(onDisk($LibraryLoc.'/Locked/credited.txt')) === 'bob added this'
  && readStorageAuthor($bobLocked, onDisk($LibraryLoc.'/Locked/credited.txt')) === array('bbbbbbbbbbbbbbbbbb', TRUE)
  && !in_array((string)$creditedBefore[0], namesIn($LibraryLoc.'/Locked/.testapp/Authors'), TRUE) && namesIn($bobLocked['Incoming']) === array(),
  json_encode(readStorageAuthor($bobLocked, onDisk($LibraryLoc.'/Locked/credited.txt'))));
liftFunctionsInto('unwritten', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'recordEncryptingOrigin'), array('unlink', 'rmdir', 'rename'));
standInFor('unwritten', array('fopen'));
storageFile($vaultTree.'/unrecorded.txt', 'where it is could not be written down');
$unrecordedBefore = sameFile(onDisk($vaultTree.'/unrecorded.txt'));
setHooks(array('fopen' => function ($arguments) { if (substr((string)$arguments[0], -12) === '/Record.json') return array('answer', FALSE); }));
$GLOBALS['TestLog'] = array();
list ($unwrittenOutcome, $unwrittenJudged) = unwritten\encryptStoredFile($bobVault, $vaultTree, 'unrecorded.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
check('a file is never set aside where it cannot be recorded first, & is left as it was, & that is a warning', $unwrittenOutcome === 'failed' && $unwrittenJudged === TRUE
  && sameFile(onDisk($vaultTree.'/unrecorded.txt')) === $unrecordedBefore && (string)file_get_contents(onDisk($vaultTree.'/unrecorded.txt')) === 'where it is could not be written down'
  && namesIn($bobVault['Incoming']) === array() && logHolds('WARNING!!! The file '.$vaultTree.'/unrecorded.txt was not encrypted, because where it is could not be recorded in '),
  $unwrittenOutcome.' '.implode("\n", $GLOBALS['TestLog']));

// What -v says, & what -fp reads, of libraries at the install level.
$secretDevice = lstat($SecretLoc)['dev'];
$storageSettings = testSettings(array('TestLibraries' => array_merge($encryptedLibraries, array('Fresh' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install')))));
$vaultRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Vault'], 0, $secretDevice, TRUE);
$lockedRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Locked'], 0, $secretDevice, TRUE);
$freshRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Fresh'], 0, $secretDevice, TRUE);
$apartRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Vault'], 0, -5, TRUE);
$driveRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Drive'], 0, $secretDevice, TRUE);
$unloadedRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Vault'], 0, $secretDevice, FALSE);
check('-v says which libraries are encrypted, & which of those are on the disk the data key is on, because a copy of that disk carries both',
  $vaultRow === 'OK, personal, encrypted, its names sealed, '.$LibraryLoc.'/Vault, on the disk its data key is on'
  && $lockedRow === 'OK, shared, encrypted, its names sealed, everyone write, '.$LibraryLoc.'/Locked, on the disk its data key is on'
  && $freshRow === 'OK, personal, encrypted, its names sealed, made on first use at '.$LibraryLoc.'/Fresh, on the disk its data key is on' && $apartRow === 'OK, personal, encrypted, its names sealed, '.$LibraryLoc.'/Vault'
  && $driveRow === 'OK, personal, '.$LibraryLoc.'/Drive', $vaultRow.' | '.$lockedRow.' | '.$freshRow.' | '.$apartRow.' | '.$driveRow);
check('& that one fails where the Encryption Core cannot encrypt', $unloadedRow === 'FAILED, it is at the install level, & the Encryption Core or PHP\'s sodium extension is unavailable, so nothing can be written to it',
  $unloadedRow);
list ($keyRowText, $keyRowFailed) = describeDataKey(TRUE);
check('& says the data key is there, by its identifier', $keyRowText === 'OK, key '.$testKeyId.', root:www-data 0640. Back it up with the libraries' && $keyRowFailed === FALSE, $keyRowText);
list ($keysStatus, $keysSaid) = (function () { ob_start(); $keysStatus = printStorageKeyRecords(); return array($keysStatus, (string)ob_get_clean()); })();
check('--storage --keys prints each key each library records, a line each, & last that every record was read', $keysStatus === 0
  && $keysSaid === 'KeyId '.$testKeyId.' Vault'.PHP_EOL.'KeyId 0123456789abcdef Vault'.PHP_EOL.'KeyId '.$testKeyId.' Locked'.PHP_EOL.'Records read'.PHP_EOL, $keysSaid);
$keptRecord = (string)file_get_contents($vaultRecord);
writeScratchFile($vaultRecord, 'not a record', 0600);
list ($badKeysStatus, $badKeysSaid) = (function () { ob_start(); $keysStatus = printStorageKeyRecords(); return array($keysStatus, (string)ob_get_clean()); })();
list ($badListed, $badEntries, $badCut, $badFinding) = listStorageFolder($bobVault, array());
$GLOBALS['TestLog'] = array();
list ($badReadState) = readAs($bobVault, $vaultTree.'/plain.txt');
writeScratchFile($vaultRecord, $keptRecord, 0600);
check('& where a record cannot be read, says so last & ends 1, so -fp makes no key, while the library still lists & sends nothing', $badKeysStatus === 1
  && $badKeysSaid === 'KeyId '.$testKeyId.' Locked'.PHP_EOL.'Records unreadable'.PHP_EOL && $badListed === TRUE && $badReadState === 'unavailable', $badKeysSaid);

// Part 14. Libraries at the user level, from v5.1.0. What is written to a personal space at the user level is sealed with its user's
// own key, which only their sign in keeps, & the space records which of their keys its files need. A file a key of theirs they cannot open
// seals is locked, a page seals what the space held before a little at a time, & --storage --encrypt keeps every file a user's key sealed.
// The Authentication Core is not lifted here. signedInUserKeys() stands in for it, & hands back the keys a check names, as a sign in would.

// Opens what a file holds with the key given, as a download would, or hands back NULL where it is not a whole file that key sealed.
function openStoredWith($filePath, $sealKey) {
  $filePath = onDisk($filePath);
  clearstatcache();
  if (!is_file($filePath) or is_link($filePath)) return NULL;
  $handle = fopen($filePath, 'rb');
  list ($fileState, $header) = classifyEncryptedFile($handle, filesize($filePath), array(dataKeyId($sealKey)));
  list ($keyWasOpened, $fileKey) = openFileKey($header, $sealKey, dataKeyId($sealKey));
  $target = fopen('php://memory', 'w+b');
  list ($wasDecrypted, $bytesWritten, $isJudged) = ($fileState === 'encrypted' && $keyWasOpened) ? decryptFileRange($handle, $header, $fileKey, 0, max(0, $header['Length'] - 1), $target, FALSE)
    : array(FALSE, 0, FALSE);
  rewind($target);
  $plainText = (string)stream_get_contents($target);
  fclose($handle);
  fclose($target);
  return ($wasDecrypted === TRUE && $isJudged === TRUE) ? $plainText : NULL; }

// Names the key a stored file's header says seals it, or nothing where it is not a file the format describes.
function sealedBy($filePath) {
  clearstatcache();
  $filePath = onDisk($filePath);
  $handle = fopen($filePath, 'rb');
  list ($headerState, $header) = readEncryptionHeader($handle, filesize($filePath));
  fclose($handle);
  return ($headerState === 'whole' && is_array($header) && isset($header['KeyId'])) ? (string)$header['KeyId'] : ''; }

// Seals what a user's page asks to be sealed, as many times as it asks, & hands back the replies, the last first.
function convertUntilDone($storageSettings, $storageSpace) {
  $replies = array();
  for ($asked = 0; $asked < 20; $asked++) {
    $reply = convertUserStorage($storageSettings, $storageSpace);
    array_unshift($replies, $reply);
    if (field($reply, 'More') !== TRUE) break; }
  return $replies; }

$userLibraries = array_merge($encryptedLibraries, array('Mine' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user')));
$storageSettings = testSettings(array('TestLibraries' => $userLibraries));
list ($bobKeyMade, $bobUserKey, $bobUserId) = makeUserKey();
list ($bobOldMade, $bobOldKey, $bobOldId) = makeUserKey();
list ($bobLaterMade, $bobLaterKey, $bobLaterId) = makeUserKey();
$bobKeyed = array_merge($bob, array('KeyIds' => array($bobUserId, $bobLaterId, $bobOldId), 'LockedKeys' => array($bobOldId), 'KeysWereRead' => TRUE));
list ($mineReady, $bobMine) = storageSpace($storageSettings, 'Mine', $bobKeyed);
list ($driveReady, $bobDriveKeyed) = storageSpace($storageSettings, 'Drive', $bobKeyed);
list ($vaultReady, $bobVaultKeyed) = storageSpace($storageSettings, 'Vault', $bobKeyed);
$mineTree = $bobMine['Tree'];
check('a personal space at the user level names the record of its user\'s keys in its own folder, & the keys their account holds & the locked ones, & a shared one names none',
  $mineReady === TRUE && $bobMine['Level'] === 'user' && $bobMine['SpaceKeyRecord'] === $LibraryLoc.'/Mine/bbbbbbbbbbbbbbbbbb/Encryption'
  && $bobMine['AccountKeys'] === array($bobUserId, $bobLaterId, $bobOldId) && $bobMine['LockedKeys'] === array($bobOldId) && storageUserLevelIsOffered() === TRUE
  && storageSpace($storageSettings, 'Locked', $bobKeyed)[1]['SpaceKeyRecord'] === '' && storageSpace($storageSettings, 'Locked', $bobKeyed)[1]['AccountKeys'] === array(), json_encode($bobMine));
list ($keylessMayWrite, $keylessEncryption) = storageWriteEncryption($bobMine);
$TestSessionKeys = array($bobUserId => $bobUserKey, $bobLaterId => $bobLaterKey);
$TestSessionFolder = 'aaaaaaaaaaaaaaaaaa';
list ($strangerMayWrite, $strangerEncryption) = storageWriteEncryption($bobMine);
$TestSessionFolder = 'bbbbbbbbbbbbbbbbbb';
list ($mineMayWrite, $mineEncryption) = storageWriteEncryption($bobMine);
check('a write at the user level is refused as sign-in-again where the sign in keeps no key, or keeps another account\'s, & is otherwise sealed with the newest key it keeps, which the space records first & the library never does',
  $keylessMayWrite === FALSE && field($keylessEncryption, 'Refused') === 'sign-in-again' && $strangerMayWrite === FALSE && field($strangerEncryption, 'Refused') === 'sign-in-again'
  && $mineMayWrite === TRUE && field($mineEncryption, 'KeyId') === $bobUserId && field($mineEncryption, 'DataKey') === $bobUserKey && field($mineEncryption, 'Keys') === array($bobUserId => $bobUserKey)
  && field($mineEncryption, 'Refused') === '' && readStorageKeyIds($bobMine['SpaceKeyRecord']) === array(TRUE, array($bobUserId)) && readStorageKeyIds($bobMine['KeyRecord']) === array(TRUE, array()));
storageFile($bobDriveKeyed['Tree'].'/to-mine.txt', 'plain in Drive, & bob\'s alone in Mine');
storeEncrypted($bobVaultKeyed['Tree'].'/vault-to-mine.txt', 'the data key sealed this in Vault', $testDataKey);
list ($plainInOutcome, $plainInName) = copyStorageItem($storageSettings, $bobKeyed, $bobDriveKeyed, array(), 'to-mine.txt', $bobMine, array(), 'refuse');
list ($vaultInOutcome, $vaultInName) = copyStorageItem($storageSettings, $bobKeyed, $bobVaultKeyed, array(), 'vault-to-mine.txt', $bobMine, array(), 'refuse');
check('a copy into a space at the user level is sealed with its user\'s key, whether it was plain or the data key sealed it, & opens with that key alone', $plainInOutcome === 'copied'
  && $vaultInOutcome === 'copied' && sealedBy($mineTree.'/to-mine.txt') === $bobUserId && openStoredWith($mineTree.'/to-mine.txt', $bobUserKey) === 'plain in Drive, & bob\'s alone in Mine'
  && sealedBy($mineTree.'/vault-to-mine.txt') === $bobUserId && openStoredWith($mineTree.'/vault-to-mine.txt', $bobUserKey) === 'the data key sealed this in Vault'
  && openStored(onDisk($mineTree.'/vault-to-mine.txt')) === NULL && namesIn($bobMine['Incoming']) === array(), $plainInOutcome.' '.$vaultInOutcome);
storeEncrypted($mineTree.'/before-reset.txt', 'sealed before a password reset locked the key', $bobOldKey);
storeEncrypted($mineTree.'/unlocked-since.txt', 'sealed with a key unlocked after this sign in', $bobLaterKey);
if (!recordStorageKeyId($bobMine['SpaceKeyRecord'], $bobOldId) or !recordStorageKeyId($bobMine['SpaceKeyRecord'], $bobLaterId)) testStop('The space could not record the keys its files need.');
// A key the space records & the account no longer holds, as one a full record let go of, is locked as well.
list ($goneMade, $goneKey, $goneId) = makeUserKey();
storeEncrypted($mineTree.'/gone-key.txt', 'sealed with a key the account no longer holds', $goneKey);
if (!recordStorageKeyId($bobMine['SpaceKeyRecord'], $goneId)) testStop('The space could not record the keys its files need.');
$TestSessionKeys = array($bobUserId => $bobUserKey);
$bobMine = fresh($bobMine);
list ($mineListed, $mineEntries) = listStorageFolder($bobMine, array());
$lockedNames = array();
foreach ($mineEntries as $mineEntry) if (field($mineEntry, 'Locked') === TRUE) $lockedNames[] = field($mineEntry, 'Name');
list ($openState, $openHeader, $openKey, $openLength) = readAs($bobMine, $mineTree.'/to-mine.txt');
list ($lockedState) = readAs($bobMine, $mineTree.'/before-reset.txt');
list ($laterState) = readAs($bobMine, $mineTree.'/unlocked-since.txt');
$TestSessionKeys = array();
list ($keylessState) = readAs($bobMine, $mineTree.'/to-mine.txt');
$TestSessionKeys = array($bobUserId => $bobUserKey);
list ($goneState) = readAs($bobMine, $mineTree.'/gone-key.txt');
check('a listing says which files are locked to their user without opening a key, & each is as long as what was stored', $mineListed === TRUE
  && $lockedNames === array('before-reset.txt', 'gone-key.txt') && $goneState === 'locked'
  && field($mineEntries[array_search('to-mine.txt', namesOf($mineEntries), TRUE)], 'Size') === strlen('plain in Drive, & bob\'s alone in Mine'), json_encode($mineEntries));
check('a file their key seals is read with the key the sign in keeps, a locked one is locked, one the sign in keeps no key for is keyless, & neither hands on anything',
  $openState === 'encrypted' && $openLength === strlen('plain in Drive, & bob\'s alone in Mine') && strlen($openKey) === 32 && $lockedState === 'locked' && $laterState === 'keyless'
  && $keylessState === 'keyless', $openState.' '.$lockedState.' '.$laterState.' '.$keylessState);
list ($lockedSent, $lockedFinding, $lockedJudged) = sendStorageFile($bobMine, array(), 'before-reset.txt', '');
list ($laterSent, $laterFinding, $laterJudged) = sendStorageFile($bobMine, array(), 'unlocked-since.txt', '');
check('a download of a locked file is answered locked, & of one the sign in keeps no key for sign-in-again, before anything is sent', $lockedSent === FALSE && $lockedFinding === 'locked'
  && $lockedJudged === TRUE && $laterSent === FALSE && $laterFinding === 'sign-in-again' && $laterJudged === TRUE && headers_sent() === FALSE, $lockedFinding.' '.$laterFinding);
$bobMine = fresh($bobMine);
list ($outToDrive, $outToDriveName) = copyStorageItem($storageSettings, $bobKeyed, $bobMine, array(), 'to-mine.txt', $bobDriveKeyed, array(), 'keep');
list ($outToVault, $outToVaultName) = copyStorageItem($storageSettings, $bobKeyed, $bobMine, array(), 'to-mine.txt', $bobVaultKeyed, array(), 'keep');
list ($lockedOut) = copyStorageItem($storageSettings, $bobKeyed, $bobMine, array(), 'before-reset.txt', $bobDriveKeyed, array(), 'keep');
list ($laterOut) = copyStorageItem($storageSettings, $bobKeyed, $bobMine, array(), 'unlocked-since.txt', $bobDriveKeyed, array(), 'keep');
check('a copy out of a space at the user level is decrypted into a library at none & sealed with the data key into one at the install level, & a locked file or one with no key kept is never copied',
  $outToDrive === 'copied' && (string)file_get_contents($bobDriveKeyed['Tree'].'/'.$outToDriveName) === 'plain in Drive, & bob\'s alone in Mine' && $outToVault === 'copied'
  && sealedBy($bobVaultKeyed['Tree'].'/'.$outToVaultName) === $testKeyId && openStored($bobVaultKeyed['Tree'].'/'.$outToVaultName) === 'plain in Drive, & bob\'s alone in Mine'
  && $lockedOut === 'locked' && $laterOut === 'sign-in-again' && namesIn($bobDriveKeyed['Incoming']) === array(), $outToDrive.' '.$outToVault.' '.$lockedOut.' '.$laterOut);
testRequest(array('StorageLibrary' => 'Mine'));
list ($listReply) = answerStorageAction($storageSettings, 'list', $bobKeyed);
check('a listing of a space at the user level says so, & whether it has anything left to seal', field($listReply, 'Level') === 'user' && field($listReply, 'Convert') === TRUE, json_encode($listReply));

// A page seals what a space held before with its user's key, a little at a time, & a walk that stops begins again where it stopped.
makeFolder($base.'/walk', 0700);
foreach (array('B', 'Z/q', 'a/x', 'a/y', 'a/deeper/z', 'c') as $walkName) storageFile($base.'/walk/'.$walkName, $walkName);
storageLink($base.'/walk/link', $base.'/walk/c');
$walkOrder = array();
$walkAfter = array();
for ($walkStep = 0; $walkStep < 10; $walkStep++) {
  list ($walkRead, $walkFiles, $walkEnded) = storageFilesAfter($base.'/walk', $walkAfter, 2);
  foreach ($walkFiles as $walkFile) $walkOrder[] = implode('/', $walkFile);
  if (count($walkFiles) > 0) $walkAfter = $walkFiles[count($walkFiles) - 1];
  if ($walkEnded) break; }
list ($goneRead, $goneFiles) = storageFilesAfter($base.'/walk', array('a', 'w'), 2);
list ($pastRead, $pastFiles) = storageFilesAfter($base.'/walk', array('b', 'gone', 'x'), 5);
list ($missingRead, $missingFiles, $missingEnded) = storageFilesAfter($base.'/nowhere', array(), 5);
check('a walk meets every file in the order of the bytes of their names, a few at a time, never follows a link, & begins again after a name that is gone as though it were there',
  $walkOrder === array('B', 'Z/q', 'a/deeper/z', 'a/x', 'a/y', 'c') && $goneFiles === array(array('a', 'x'), array('a', 'y')) && $pastFiles === array(array('c'))
  && $goneRead === TRUE && $missingRead === TRUE && $missingFiles === array() && $missingEnded === TRUE, json_encode(array($walkOrder, $goneFiles, $pastFiles)));
list ($aliceKeyMade, $aliceUserKey, $aliceUserId) = makeUserKey();
$aliceKeyed = array_merge($alice, array('KeyIds' => array($aliceUserId), 'LockedKeys' => array(), 'KeysWereRead' => TRUE));
list ($aliceReady, $aliceMine) = storageSpace($storageSettings, 'Mine', $aliceKeyed);
$aliceTree = $aliceMine['Tree'];
$aliceTexts = array('top.txt' => 'plain at the top', 'Docs/notes.txt' => 'plain in a folder', 'Docs/Deep/deep.txt' => 'plain deep down', 'empty.txt' => '');
foreach ($aliceTexts as $aliceName => $aliceText) storageFile($aliceTree.'/'.$aliceName, $aliceText);
storeEncrypted($aliceTree.'/Docs/sealed-by-data-key.txt', 'the data key sealed this while Mine was at the install level', $testDataKey);
if (!recordStorageKeyId($aliceMine['KeyRecord'], $testKeyId)) testStop('Mine could not record the data key.');
storeEncrypted($aliceTree.'/already-hers.txt', 'her own key sealed this', $aliceUserKey);
if (!recordStorageKeyId($aliceMine['SpaceKeyRecord'], $aliceUserId)) testStop('Her space could not record her key.');
storageFile($aliceTree.'/Linked/one.txt', 'a file with two names');
if (!link(onDisk($aliceTree.'/Linked/one.txt'), $aliceTree.'/Linked/two.txt')) testStop('A second name could not be given.');
storageFile($aliceTree.'/Trashed/gone.txt', 'deleted, & still hers');
storageFile($aliceTree.'/trashed-file.txt', 'a deleted file');
$TestSessionKeys = array($aliceUserId => $aliceUserKey);
$TestSessionFolder = 'aaaaaaaaaaaaaaaaaa';
list ($trashOutcome) = trashStorageItem($aliceMine, array(), 'Trashed');
list ($trashFileOutcome) = trashStorageItem($aliceMine, array(), 'trashed-file.txt');
storageFile($aliceTree.'/Returned/back.txt', 'set aside by a request that stopped');
$returnedFolder = setAsideAsRunWould($aliceMine, $aliceTree.'/Returned', 'back.txt', FALSE);
$heldAliceLock = fopen(dirname($aliceMine['Incoming']).'/Encrypting.lock', 'c');
flock($heldAliceLock, LOCK_EX);
$busyReply = convertUserStorage($storageSettings, $aliceMine);
$busyLeft = is_file($returnedFolder.'/Held');
flock($heldAliceLock, LOCK_UN);
fclose($heldAliceLock);
check('a page asking for its space to be sealed while something else works in it is answered busy, & asks again later, & nothing is touched', field($busyReply, 'Outcome') === 'busy'
  && field($busyReply, 'More') === TRUE && $busyLeft && sealedBy($aliceTree.'/top.txt') === '', json_encode($busyReply));
liftFunctionsInto('timed', $storageCoreFile, array('convertStorageSpace'), array());
standInFor('timed', array('microtime'));
list ($timedMayWrite, $timedEncryption) = storageWriteEncryption($aliceMine);
$timedEncryption['Known'] = array($testKeyId, $aliceUserId);
$timedEncryption['Reseal'] = array($testKeyId);
$timedEncryption['Keys'][$testKeyId] = $testDataKey;
setHooks(array('microtime' => function ($arguments, $callNumber) { return array('answer', ($callNumber > 3) ? 1000000.0 : 1.0); }));
list ($timedSealed, $timedFailed, $timedMore, $timedFull, $timedJudged) = timed\convertStorageSpace($aliceMine, $timedEncryption, 0, 10.0);
setHooks(array());
list ($timedDone, $timedPlace, $timedNames) = readStorageConversion($aliceMine);
check('a walk that runs out of time stops between files, records the last it reached, & says more is left', $timedJudged === TRUE && $timedMore === TRUE && $timedFull === FALSE
  && $timedSealed >= 1 && $timedSealed <= 2 && $timedDone === FALSE && $timedPlace === 'Files' && count($timedNames) > 0 && is_file(dirname($aliceMine['Incoming']).'/Conversion'),
  $timedSealed.' '.json_encode(array($timedPlace, $timedNames)));
$GLOBALS['TestLog'] = array();
$aliceReplies = convertUntilDone($storageSettings, $aliceMine);
$wrongSeals = array();
foreach ($aliceTexts as $aliceName => $aliceText) if (sealedBy($aliceTree.'/'.$aliceName) !== $aliceUserId or openStoredWith($aliceTree.'/'.$aliceName, $aliceUserKey) !== $aliceText) $wrongSeals[] = $aliceName;
foreach (array('Docs/sealed-by-data-key.txt' => 'the data key sealed this while Mine was at the install level', 'already-hers.txt' => 'her own key sealed this', 'Returned/back.txt' => 'set aside by a request that stopped')
  as $aliceName => $aliceText) if (sealedBy($aliceTree.'/'.$aliceName) !== $aliceUserId or openStoredWith($aliceTree.'/'.$aliceName, $aliceUserKey) !== $aliceText) $wrongSeals[] = $aliceName;
list ($aliceTrashListed, $aliceTrash) = listStorageTrash($aliceMine);
$trashSeals = array();
foreach (namesIn($aliceMine['Trash']) as $trashId) {
  if (is_file($aliceMine['Trash'].'/'.$trashId.'/Item')) $trashSeals[] = sealedBy($aliceMine['Trash'].'/'.$trashId.'/Item').' '.openStoredWith($aliceMine['Trash'].'/'.$trashId.'/Item', $aliceUserKey);
  else $trashSeals[] = sealedBy($aliceMine['Trash'].'/'.$trashId.'/Item/gone.txt').' '.openStoredWith($aliceMine['Trash'].'/'.$trashId.'/Item/gone.txt', $aliceUserKey); }
sort($trashSeals);
$expectedTrash = array($aliceUserId.' a deleted file', $aliceUserId.' deleted, & still hers');
sort($expectedTrash);
list ($doneAfter) = readStorageConversion($aliceMine);
$againReply = convertUserStorage($storageSettings, $aliceMine);
list ($aliceTrashListed, $aliceTrash) = listStorageTrash($aliceMine);
check('every file a space held, in folders & in its trash, plain or sealed by the data key, is sealed with its user\'s key as it was stored, & one a request left set aside is put back first',
  count($wrongSeals) === 0 && $trashSeals === $expectedTrash && !is_dir($returnedFolder) && namesIn($aliceMine['Incoming']) === array(), implode(' ', $wrongSeals).' '.json_encode($trashSeals));
check('& the trash\'s own record of each entry is left as it was, so the trash still lists both', $aliceTrashListed === TRUE && count($aliceTrash) === 2, json_encode($aliceTrash));
check('the walk records the space as sealed, the last reply says nothing is left, & asking again does nothing', field($aliceReplies[0], 'Outcome') === 'converted' && field($aliceReplies[0], 'More') === FALSE
  && $doneAfter === TRUE && $againReply === array('Outcome' => 'converted', 'Converted' => 0, 'Failed' => 0, 'More' => FALSE), json_encode($aliceReplies));
check('a file with a second name is left as it was & is a warning, & does not keep the space from being recorded as sealed', sealedBy($aliceTree.'/Linked/one.txt') === ''
  && (string)file_get_contents(onDisk($aliceTree.'/Linked/one.txt')) === 'a file with two names' && logHolds('WARNING!!! The file '.onDisk($aliceTree.'/Linked/one.txt').' was not sealed with its user\'s key, because it has a second name'),
  implode("\n", $GLOBALS['TestLog']));
testRequest(array('StorageLibrary' => 'Mine'));
list ($sealedList) = answerStorageAction($storageSettings, 'list', $aliceKeyed);
$storageSettings = testSettings(array('TestLibraries' => array_merge($userLibraries, array('Mine' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install')))));
list ($installReady, $aliceAtInstall) = storageSpace($storageSettings, 'Mine', $aliceKeyed);
list ($installMayWrite) = storageWriteEncryption($aliceAtInstall);
$storageSettings = testSettings(array('TestLibraries' => $userLibraries));
list ($loweredList) = answerStorageAction($storageSettings, 'list', $aliceKeyed);
check('a write at another level means the space may hold something its user\'s key does not seal, so its next walk begins at the top', field($sealedList, 'Convert') === FALSE
  && $installMayWrite === TRUE && field($loweredList, 'Convert') === TRUE && !is_file(dirname($aliceMine['Incoming']).'/Conversion'), json_encode($loweredList));
testRequest(array('StorageLibrary' => 'Mine'));
list ($convertReply) = answerStorageAction($storageSettings, 'convert', $aliceKeyed);
check('a page asks for convert as for any action', field($convertReply, 'Outcome') === 'converted' && field($convertReply, 'More') === FALSE, json_encode($convertReply));

// A page killed while it seals what its space held loses nothing, & the next request it sends finishes what the killed one began. Each
// is killed in a process of its own, at the moment the file is set aside & at the moment its copy takes its name, as kill -9 would end it.
storeEncrypted($aliceTree.'/Killed/data-sealed.txt', 'the data key sealed this, & a page was killed sealing it', $testDataKey);
touch(onDisk($aliceTree.'/Killed/data-sealed.txt'), 1600000000);
if (!forgetStorageConversion($aliceMine)) testStop('The record of how far her space was sealed could not be let go.');
liftFunctionsInto('killseal', $storageCoreFile, array('convertUserStorage', 'convertStorageSpace', 'encryptStoredFile', 'placeEncryptedStoredFile'), array('unlink', 'rmdir', 'rename'));
standInFor('killseal', array('rename'));
setHooks(array('rename' => function ($arguments) { $renamed = rename($arguments[0], $arguments[1]); killThisRun(); return array('answer', $renamed); }));
$killedSeal = runUntilKilled(function () use ($storageSettings, $aliceMine) { killseal\convertUserStorage($storageSettings, $aliceMine); });
setHooks(array());
$killedSealFolders = namesIn($aliceMine['Incoming']);
$killedSealFolder = $aliceMine['Incoming'].'/'.(string)reset($killedSealFolders);
$sealLock = fopen(dirname($aliceMine['Incoming']).'/Encrypting.lock', 'c');
$sealLockFree = flock($sealLock, LOCK_EX | LOCK_NB);
flock($sealLock, LOCK_UN);
fclose($sealLock);
check('a page killed the moment it set a file aside to seal it with its user\'s key leaves the file, its sealed copy & the record of where it goes back together, & its lock free',
  $killedSeal === 'killed' && count($killedSealFolders) === 1 && storageEntryIsEncrypting((string)reset($killedSealFolders)) && namesIn($killedSealFolder) === array('Copy', 'Held', 'Record.json')
  && sealedBy($killedSealFolder.'/Copy') === $aliceUserId && sealedBy($killedSealFolder.'/Held') === $testKeyId && !file_exists(onDisk($aliceTree.'/Killed/data-sealed.txt')) && $sealLockFree === TRUE,
  $killedSeal.' '.json_encode($killedSealFolders));
liftFunctionsInto('killseallate', $storageCoreFile, array('convertUserStorage', 'convertStorageSpace', 'encryptStoredFile', 'placeEncryptedStoredFile', 'placeStorageItem'), array('unlink', 'rmdir', 'rename'));
standInFor('killseallate', array('link'));
setHooks(array('link' => function ($arguments) { $linked = link($arguments[0], $arguments[1]); killThisRun(); return array('answer', $linked); }));
$lateSeal = runUntilKilled(function () use ($storageSettings, $aliceMine) { killseallate\convertUserStorage($storageSettings, $aliceMine); });
setHooks(array());
check('the next request puts back what the killed one set aside before it walks, & one killed the moment its copy took the file\'s name leaves the copy under two names',
  $lateSeal === 'killed' && !is_dir($killedSealFolder) && sealedBy($aliceTree.'/Killed/data-sealed.txt') === $aliceUserId
  && openStoredWith($aliceTree.'/Killed/data-sealed.txt', $aliceUserKey) === 'the data key sealed this, & a page was killed sealing it' && sameFile(onDisk($aliceTree.'/Killed/data-sealed.txt'))[3] === 2
  && count(namesIn($aliceMine['Incoming'])) === 1, $lateSeal.' '.json_encode(namesIn($aliceMine['Incoming'])));
$GLOBALS['TestLog'] = array();
$finishReplies = convertUntilDone($storageSettings, $aliceMine);
check('& the one after sees the copy had taken its name, lets the file set aside go, & leaves it sealed with her key, as it was stored & when it was changed',
  field($finishReplies[0], 'Outcome') === 'converted' && field($finishReplies[0], 'More') === FALSE && sealedBy($aliceTree.'/Killed/data-sealed.txt') === $aliceUserId
  && openStoredWith($aliceTree.'/Killed/data-sealed.txt', $aliceUserKey) === 'the data key sealed this, & a page was killed sealing it' && filemtime(onDisk($aliceTree.'/Killed/data-sealed.txt')) === 1600000000
  && sameFile(onDisk($aliceTree.'/Killed/data-sealed.txt'))[3] === 1 && namesIn($aliceMine['Incoming']) === array() && readStorageConversion($aliceMine)[0] === TRUE
  && logHolds('The encrypted copy of '.onDisk($aliceTree.'/Killed/data-sealed.txt').' was in place before what was encrypting it stopped, so the file it took the place of was let go.'),
  json_encode($finishReplies).implode("\n", $GLOBALS['TestLog']));
// A walk that meets a file it cannot seal, here one another data key sealed, records nothing as sealed, so the space is walked again.
storeEncrypted($aliceTree.'/other-key.txt', 'another data key sealed this', $otherKey);
$aliceLibraryRecord = (string)file_get_contents($aliceMine['KeyRecord']);
if (!recordStorageKeyId($aliceMine['KeyRecord'], $otherId) or !forgetStorageConversion($aliceMine)) testStop('Her space could not be made to hold a file it cannot seal.');
$uncleanReplies = convertUntilDone($storageSettings, $aliceMine);
check('a walk that meets a file it cannot seal leaves it as it was & records nothing as sealed, so the next listing asks for another walk',
  field($uncleanReplies[0], 'Outcome') === 'converted' && field($uncleanReplies[0], 'Failed') >= 1 && field($uncleanReplies[0], 'More') === FALSE
  && sealedBy($aliceTree.'/other-key.txt') === $otherId && readStorageConversion($aliceMine)[0] === FALSE && !is_file(dirname($aliceMine['Incoming']).'/Conversion'), json_encode($uncleanReplies));
if (!rename(onDisk($aliceTree.'/other-key.txt'), $base.'/other-key-aside.txt')) testStop('The file her space cannot seal could not be moved out of it.');
writeScratchFile($aliceMine['KeyRecord'], $aliceLibraryRecord, 0600);
$cleanAgain = convertUntilDone($storageSettings, $aliceMine);
// A file a sweep puts back is as it was, so a space recorded as sealed lets the record go & is walked again.
$doneBeforeSweep = readStorageConversion($aliceMine)[0];
storageFile($aliceTree.'/Swept/back.txt', 'set aside, & put back by a sweep');
$sweptFolder = setAsideAsRunWould($aliceMine, $aliceTree.'/Swept', 'back.txt', FALSE);
list ($sweptReturned) = recoverEncryptingFolders($aliceMine, TRUE);
check('a file put back in a space recorded as sealed lets the record go, because it is as it was, so the next walk seals it', $doneBeforeSweep === TRUE && count($sweptReturned) === 1
  && (string)file_get_contents(onDisk($aliceTree.'/Swept/back.txt')) === 'set aside, & put back by a sweep' && readStorageConversion($aliceMine)[0] === FALSE, json_encode($sweptReturned));
$sweptReplies = convertUntilDone($storageSettings, $aliceMine);
check('& the next walk seals it with her key', sealedBy($aliceTree.'/Swept/back.txt') === $aliceUserId && readStorageConversion($aliceMine)[0] === TRUE, json_encode($sweptReplies));

// --storage --encrypt on a library at the user level encrypts with the data key what no user's key seals, & keeps what one does.
storageFile($mineTree.'/by-hand.txt', 'put in place by hand');
storageFile($aliceTree.'/alice-by-hand.txt', 'put in her space by hand');
$aliceDoneBeforeRun = readStorageConversion($aliceMine)[0];
$bobBeforeRun = sameFile(onDisk($mineTree.'/to-mine.txt'));
$storageSettings = testSettings(array('TestLibraries' => $userLibraries));
list ($mineStatus, $mineSaid) = encryptLibraries('Mine');
$bobLock = fopen(dirname($bobMine['Incoming']).'/Encrypting.lock', 'c');
$bobLockFree = flock($bobLock, LOCK_EX | LOCK_NB);
flock($bobLock, LOCK_UN);
fclose($bobLock);
check('--storage --encrypt brings a library at the user level up to the data key, keeps every file a user\'s key seals as it is, & lets go of each space\'s lock',
  sealedBy($mineTree.'/by-hand.txt') === $testKeyId && openStored(onDisk($mineTree.'/by-hand.txt')) === 'put in place by hand' && sameFile(onDisk($mineTree.'/to-mine.txt')) === $bobBeforeRun
  && sealedBy($mineTree.'/before-reset.txt') === $bobOldId && sealedBy($aliceTree.'/top.txt') === $aliceUserId && $bobLockFree === TRUE
  && preg_match('/^  Mine {24}2 file\(s\) encrypted, [1-9][0-9]* already were, [0-9]+ name\(s\) sealed, 0 failed$/m', $mineSaid) === 1, $mineSaid);
check('& lets go of the record of a space it encrypted something in, so its user\'s page walks it again', $aliceDoneBeforeRun === TRUE && sealedBy($aliceTree.'/alice-by-hand.txt') === $testKeyId
  && readStorageConversion($aliceMine)[0] === FALSE);
$TestSessionKeys = array($bobUserId => $bobUserKey);
$TestSessionFolder = 'bbbbbbbbbbbbbbbbbb';
$bobReplies = convertUntilDone($storageSettings, $bobMine);
check('& the user\'s page then seals with their key what the data key sealed, & leaves a locked file as it is', sealedBy($mineTree.'/by-hand.txt') === $bobUserId
  && openStoredWith($mineTree.'/by-hand.txt', $bobUserKey) === 'put in place by hand' && sealedBy($mineTree.'/before-reset.txt') === $bobOldId && field($bobReplies[0], 'More') === FALSE, json_encode($bobReplies));
$TestSessionKeys = array($aliceUserId => $aliceUserKey);
$TestSessionFolder = 'aaaaaaaaaaaaaaaaaa';
$aliceAgain = convertUntilDone($storageSettings, $aliceMine);
storageFile($aliceTree.'/waited.txt', 'encrypted once the page let go');
$pageLock = fopen(dirname($aliceMine['Incoming']).'/Encrypting.lock', 'c');
if (!is_resource($pageLock) or !flock($pageLock, LOCK_EX)) testStop('The lock of her space could not be held as a page holds it.');
$runChild = pcntl_fork();
if ($runChild === -1) testStop('A run could not be started beside a page.');
// / The run is a process of its own, which ends without running anything this suite does when it ends.
if ($runChild === 0) {
  encryptLibraries('Mine');
  posix_kill(posix_getpid(), SIGKILL); }
usleep(800000);
$runStatus = 0;
$runEndedEarly = (pcntl_waitpid($runChild, $runStatus, WNOHANG) !== 0);
$sealedWhileHeld = sealedBy($aliceTree.'/waited.txt');
flock($pageLock, LOCK_UN);
fclose($pageLock);
pcntl_waitpid($runChild, $runStatus);
check('a run waits for a page that holds its space\'s lock, & encrypts what the space holds once the page lets go', sealedBy($aliceTree.'/alice-by-hand.txt') === $aliceUserId
  && $runEndedEarly === FALSE && $sealedWhileHeld === '' && sealedBy($aliceTree.'/waited.txt') === $testKeyId, json_encode($aliceAgain));
$mineRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Mine'], 0, $secretDevice, TRUE);
check('-v says a library at the user level is encrypted with each user\'s key, & from v5.1.0 that its names are sealed', $mineRow === 'OK, personal, encrypted with each user\'s key, its names sealed, '.$LibraryLoc.'/Mine', $mineRow);
$TestSessionKeys = array();
$TestSessionFolder = '';


// Part 15. A level each user chooses, from v5.1.0. A personal library's Encryption is the lowest level its users may choose, & its
// EncryptionUpTo the highest. Each space records the level its user chose in Level, which is held between the two, & what the space holds is
// converted to it as its user's page asks. No file is ever kept less encrypted than it was, & a write at a level below the one its record of
// conversion names lets that record go. Where a recovery key is required, nothing is sealed with a user's key until they hold one.
// The Authentication Core is not lifted here. recoveryKeyPolicy() & describeRecoveryKeys() stand in for it, & say what TestRecoveryPolicy says.
function recoveryKeyPolicy() {
  return (string)$GLOBALS['TestRecoveryPolicy']; }
function describeRecoveryKeys() {
  return 'Recovery keys are '.(string)$GLOBALS['TestRecoveryPolicy']; }

// Reads a space's record of conversion as it is on the disk, without the core.
function conversionOnDisk($storageSpace) {
  $recordText = @file_get_contents(dirname($storageSpace['Incoming']).'/Conversion');
  $record = is_string($recordText) ? json_decode($recordText, TRUE) : NULL;
  return is_array($record) ? $record : NULL; }

$choiceLibraries = array('Choose' => array('Kind' => 'personal', 'Location' => '', 'EncryptionUpTo' => 'user'),
  'Raise' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'EncryptionUpTo' => 'user'),
  'Fixed' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'EncryptionUpTo' => 'install'),
  'Lower' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user', 'EncryptionUpTo' => 'none'),
  'Cased' => array('Kind' => 'personal', 'Location' => '', 'EncryptionUpTo' => 'User'),
  'Common' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone', 'EncryptionUpTo' => 'install'));
$storageSettings = testSettings(array('TestLibraries' => $choiceLibraries));
$readChoices = array();
foreach ($storageSettings['Libraries'] as $libraryName => $libraryRecord) $readChoices[$libraryName] = array($libraryRecord['Level'], $libraryRecord['UpTo'], $libraryRecord['UpToProblem'], libraryLevelChoices($libraryRecord));
check('a library\'s EncryptionUpTo is the highest level its users may choose, & one that cannot be used is a warning, & leaves the library used as it would be without it',
  count($storageSettings['Refused']) === 0 && $readChoices === array('Choose' => array('none', 'user', '', array('none', 'install', 'user')), 'Raise' => array('install', 'user', '', array('install', 'user')),
  'Fixed' => array('install', 'install', '', array()), 'Lower' => array('user', 'user', 'its EncryptionUpTo is below its Encryption', array()),
  'Cased' => array('none', 'none', 'its EncryptionUpTo is not none, install or user', array()), 'Common' => array('none', 'none', 'it has an EncryptionUpTo, which only a personal library may have', array()))
  && logHolds('WARNING!!! The users of the library Lower may choose no level of encryption, because its EncryptionUpTo is below its Encryption.')
  && logHolds('WARNING!!! The users of the library Cased may choose no level of encryption, because its EncryptionUpTo is not none, install or user.')
  && logHolds('WARNING!!! The users of the library Common may choose no level of encryption, because it has an EncryptionUpTo, which only a personal library may have.')
  && array(storageLevelRank('none'), storageLevelRank('install'), storageLevelRank('user'), storageLevelRank('User'), storageLevelRank(NULL)) === array(0, 1, 2, -1, -1)
  && storageUserLevelIsOffered() === TRUE && storageLibraryEncrypts($storageSettings['Libraries']['Choose']) === TRUE && storageLibraryEncrypts($storageSettings['Libraries']['Cased']) === FALSE,
  json_encode($readChoices));
$storageSettings = testSettings(array('TestLibraries' => array('Plain' => array('Kind' => 'personal', 'Location' => '', 'EncryptionUpTo' => 'install'))));
$installOnlyOffered = storageUserLevelIsOffered();
$storageSettings = testSettings(array('TestLibraries' => array('Choose' => $choiceLibraries['Choose'])));
$userOnlyRaised = storageUserLevelIsOffered();
$storageSettings = testSettings(array('TestLibraries' => $choiceLibraries));
check('a user is given a key of their own where a library lets its users raise it to the user level, & not where it lets them raise it only to install',
  $installOnlyOffered === FALSE && $userOnlyRaised === TRUE && storageUserLevelIsOffered() === TRUE);
liftFunctionsInto('levelusable', $storageCoreFile, array('storageLevelIsUsable'), array());
standInFor('levelusable', array('storageEncryptionIsLoaded', 'userKeysAreAvailable'));
$usableLevels = array();
foreach (array(array(), array('userKeysAreAvailable'), array('storageEncryptionIsLoaded')) as $missingParts) {
  $missingHooks = array();
  foreach ($missingParts as $missingPart) $missingHooks[$missingPart] = function ($arguments) { return array('answer', FALSE); };
  setHooks($missingHooks);
  $usableLevels[] = array(levelusable\storageLevelIsUsable('none'), levelusable\storageLevelIsUsable('install'), levelusable\storageLevelIsUsable('user'), levelusable\storageLevelIsUsable('User')); }
setHooks(array());
check('only a personal library offers a choice, even where a record names a higher level, & each level is usable only where what it needs is there',
  libraryLevelChoices(array('Kind' => 'shared', 'Level' => 'none', 'UpTo' => 'user')) === array() && libraryLevelChoices(array('Kind' => 'personal', 'Level' => 'none', 'UpTo' => 'user')) === array('none', 'install', 'user')
  && $usableLevels === array(array(TRUE, TRUE, TRUE, FALSE), array(TRUE, TRUE, FALSE, FALSE), array(TRUE, FALSE, FALSE, FALSE)), json_encode($usableLevels));

// bob chooses for his space in Choose. What he may not choose is refused, & nothing is recorded.
list ($chooseReady, $bobChoose) = storageSpace($storageSettings, 'Choose', $bob);
$chooseFolder = dirname($bobChoose['Incoming']);
testRequest(array('StorageLibrary' => 'Choose', 'StorageLevel' => 'install'));
list ($installReply) = answerStorageAction($storageSettings, 'level', $bob);
$installRecord = (string)@file_get_contents($chooseFolder.'/Level');
$installMode = fileperms($chooseFolder.'/Level') & 0777;
$bobChooseInstall = storageSpace($storageSettings, 'Choose', $bob)[1];
$refusedReplies = array();
foreach (array(array('Choose', 'secret'), array('Choose', 'Install'), array('Raise', 'none'), array('Fixed', 'user'), array('Common', 'install'), array('Lower', 'user')) as $refusedAsk) {
  testRequest(array('StorageLibrary' => $refusedAsk[0], 'StorageLevel' => $refusedAsk[1]));
  $refusedReplies[] = field(answerStorageAction($storageSettings, 'level', $bob)[0], 'Outcome'); }
testRequest(array('StorageLibrary' => 'Choose'));
$missingReply = field(answerStorageAction($storageSettings, 'level', $bob)[0], 'Outcome');
testRequest(array());
check('a user chooses a level their library offers, which their space records & is written at, & a level it does not offer, or anything that is not a level, is refused',
  $chooseReady === TRUE && $bobChoose['Level'] === 'none' && field($installReply, 'Outcome') === 'level-set' && field($installReply, 'Level') === 'install' && $installRecord === "install\n"
  && $installMode === 0600 && $bobChooseInstall['Level'] === 'install' && $refusedReplies === array_fill(0, 6, 'level-refused') && $missingReply === 'level-refused'
  && namesIn($chooseFolder) === array('Files', 'Incoming', 'Level', 'Trash') && !file_exists($LibraryLoc.'/Raise/bbbbbbbbbbbbbbbbbb/Level')
  && !file_exists($LibraryLoc.'/Fixed/bbbbbbbbbbbbbbbbbb/Level') && logHolds('A space in the library Choose was set to the install level.'), json_encode(array($installReply, $refusedReplies, $missingReply)));
list ($librariesReply) = answerStorageAction($storageSettings, 'libraries', $bob);
$listedLevels = array();
foreach ((array)field($librariesReply, 'Libraries') as $listedLibrary) $listedLevels[$listedLibrary['Name']] = array($listedLibrary['Level'], $listedLibrary['Levels']);
list ($aliceLibrariesReply) = answerStorageAction($storageSettings, 'libraries', $alice);
liftFunctionsInto('nousable', $storageCoreFile, array('librariesForAccount', 'chooseStorageLevel'), array());
standInFor('nousable', array('storageLevelIsUsable'));
setHooks(array('storageLevelIsUsable' => function ($arguments) { return array('answer', $arguments[0] !== 'user'); }));
$withoutUser = nousable\librariesForAccount($storageSettings, $bob);
$unusableReply = nousable\chooseStorageLevel($storageSettings, $bobChooseInstall, 'user');
setHooks(array());
check('the libraries say the level of each user\'s own space & the levels they may choose, offer none this server cannot keep files at, & listing them makes nothing',
  $listedLevels === array('Choose' => array('install', array('none', 'install', 'user')), 'Raise' => array('install', array('install', 'user')), 'Fixed' => array('install', array()),
  'Lower' => array('user', array()), 'Cased' => array('none', array()), 'Common' => array('none', array())) && field(field($aliceLibrariesReply, 'Libraries')[0], 'Level') === 'none'
  && !is_dir($LibraryLoc.'/Choose/aaaaaaaaaaaaaaaaaa') && $withoutUser[0]['Levels'] === array('none', 'install') && $withoutUser[1]['Levels'] === array()
  && field($unusableReply, 'Outcome') === 'unavailable' && (string)file_get_contents($chooseFolder.'/Level') === "install\n", json_encode(array($listedLevels, $withoutUser, $unusableReply)));

// What an administrator changes later holds the level a user chose between the two, & a library that offers no choice reads no record.
chooseStorageLevel($storageSettings, $bobChoose, 'user');
$cappedSettings = testSettings(array('TestLibraries' => array_merge($choiceLibraries, array('Choose' => array('Kind' => 'personal', 'Location' => '', 'EncryptionUpTo' => 'install')))));
$cappedLevel = storageSpace($cappedSettings, 'Choose', $bob)[1]['Level'];
$storageSettings = testSettings(array('TestLibraries' => $choiceLibraries));
chooseStorageLevel($storageSettings, $bobChoose, 'none');
$flooredSettings = testSettings(array('TestLibraries' => array_merge($choiceLibraries, array('Choose' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'EncryptionUpTo' => 'user')))));
$flooredLevel = storageSpace($flooredSettings, 'Choose', $bob)[1]['Level'];
$storageSettings = testSettings(array('TestLibraries' => $choiceLibraries));
list ($fixedReady, $bobFixed) = storageSpace($storageSettings, 'Fixed', $bob);
writeScratchFile(dirname($bobFixed['Incoming']).'/Level', "none\n", 0600);
$fixedLevel = storageSpace($storageSettings, 'Fixed', $bob)[1]['Level'];
check('a level an administrator no longer allows is held between the library\'s Encryption & its EncryptionUpTo, & a library that offers no choice reads no record',
  $cappedLevel === 'install' && $flooredLevel === 'install' && $fixedLevel === 'install' && storageSpace($storageSettings, 'Choose', $bob)[1]['Level'] === 'none');
writeScratchFile(dirname($bobFixed['Incoming']).'/Level', "secret\n", 0600);
$TestLog = array();
$fixedDamaged = storageSpace($storageSettings, 'Fixed', $bob)[1]['Level'];
check('a record that cannot be read in a library that offers no choice is never read, so it is no warning', $fixedDamaged === 'install' && !logHolds('chosen for a space in the library Fixed'),
  implode("\n", $TestLog));

// A record that cannot be read is taken as the highest level its users may choose, & choosing writes it again, never through a link.
writeScratchFile($chooseFolder.'/Level', "secret\n", 0600);
$TestLog = array();
$damagedLevels = array(storageSpace($storageSettings, 'Choose', $bob)[1]['Level'], storageSpace($storageSettings, 'Choose', $bob)[1]['Level']);
$damagedWarnings = count(preg_grep('/^WARNING!!! The level of encryption chosen for a space in the library Choose, at '.preg_quote($chooseFolder, '/').'\/Level, cannot be read, so its files are written at the user level, the highest its users may choose\./', $TestLog));
if (!rename($chooseFolder.'/Level', $base.'/level-aside')) testStop('The damaged record of a level could not be moved aside.');
writeScratchFile($base.'/level-target', "none\n", 0600);
storageLink($chooseFolder.'/Level', $base.'/level-target');
$linkedLevel = storageSpace($storageSettings, 'Choose', $bob)[1]['Level'];
$relinkedReply = chooseStorageLevel($storageSettings, $bobChoose, 'install');
check('a record of a level that cannot be read, or is a link, is taken as the highest level its users may choose, with one warning, & choosing replaces it without writing through it',
  $damagedLevels === array('user', 'user') && $damagedWarnings === 1 && $linkedLevel === 'user' && field($relinkedReply, 'Outcome') === 'level-set' && !is_link($chooseFolder.'/Level')
  && (string)file_get_contents($chooseFolder.'/Level') === "install\n" && (string)file_get_contents($base.'/level-target') === "none\n", json_encode(array($damagedLevels, $damagedWarnings, $linkedLevel)));
if (!rename($chooseFolder.'/Level', $base.'/level-aside-again')) testStop('The record of a level could not be moved aside.');
storageLink($chooseFolder.'/Level', $base.'/level-nowhere');
$danglingLevel = storageSpace($storageSettings, 'Choose', $bob)[1]['Level'];
$danglingReply = chooseStorageLevel($storageSettings, $bobChoose, 'install');
check('a record of a level that is a link leading nowhere is taken as the highest level its users may choose too, & choosing replaces it without making what it leads to',
  $danglingLevel === 'user' && field($danglingReply, 'Outcome') === 'level-set' && !is_link($chooseFolder.'/Level') && (string)file_get_contents($chooseFolder.'/Level') === "install\n"
  && !file_exists($base.'/level-nowhere'), json_encode(array($danglingLevel, $danglingReply)));
liftFunctionsInto('levelrecord', $storageCoreFile, array('writeStorageRecord'), array('unlink', 'rename'));
standInFor('levelrecord', array('fsync'));
makeFolder($base.'/records-level', 0700);
setHooks(array('fsync' => function ($arguments) { return array('answer', FALSE); }));
$unsyncedLevel = levelrecord\writeStorageRecord($base.'/records-level/Level', "user\n", TRUE);
$unsyncedCalls = (int)($TestHookCalls['fsync'] ?? 0);
setHooks(array());
$walkRecord = levelrecord\writeStorageRecord($base.'/records-level/Walk', 'walked', FALSE);
check('a record that must be on the disk before it takes its name is never put in place where the disk would not take it, & one that need not be is never handed to it',
  $unsyncedLevel === FALSE && $unsyncedCalls === 1 && $walkRecord === TRUE && namesIn($base.'/records-level') === array('Walk') && (string)file_get_contents($base.'/records-level/Walk') === 'walked'
  && (int)($TestHookCalls['fsync'] ?? 0) === 0, json_encode(namesIn($base.'/records-level')));
liftFunctionsInto('shortrecord', $storageCoreFile, array('writeStorageRecord'), array('unlink', 'rename'));
standInFor('shortrecord', array('fwrite', 'fclose'));
makeFolder($base.'/records-short', 0700);
setHooks(array('fwrite' => function ($arguments) { return array('answer', max(0, strlen((string)$arguments[1]) - 1)); }));
$shortRecord = shortrecord\writeStorageRecord($base.'/records-short/Level', "user\n", TRUE);
$shortNames = namesIn($base.'/records-short');
setHooks(array('fclose' => function ($arguments) { fclose($arguments[0]); return array('answer', FALSE); }));
$unclosedRecord = shortrecord\writeStorageRecord($base.'/records-short/Level', "user\n", TRUE);
$unclosedNames = namesIn($base.'/records-short');
setHooks(array());
$wholeRecord = shortrecord\writeStorageRecord($base.'/records-short/Level', "user\n", TRUE);
check('a record written short, or whose file would not close, is never put in place, & leaves nothing beside where it would be',
  $shortRecord === FALSE && $shortNames === array() && $unclosedRecord === FALSE && $unclosedNames === array() && $wholeRecord === TRUE && namesIn($base.'/records-short') === array('Level')
  && (string)file_get_contents($base.'/records-short/Level') === "user\n", json_encode(array($shortNames, $unclosedNames)));
liftFunctionsInto('levelrecord', $storageCoreFile, array('chooseStorageLevel'), array());
setHooks(array('fsync' => function ($arguments) { return array('answer', FALSE); }));
$TestLog = array();
$unsyncedChoice = levelrecord\chooseStorageLevel($storageSettings, $bobChoose, 'none');
$unsyncedChoiceCalls = (int)($TestHookCalls['fsync'] ?? 0);
setHooks(array());
check('a level the disk would not take is never recorded, is a warning, & is answered unavailable, & the level chosen before stands', field($unsyncedChoice, 'Outcome') === 'unavailable'
  && $unsyncedChoiceCalls === 1 && (string)file_get_contents($chooseFolder.'/Level') === "install\n" && namesIn($chooseFolder) === array('Files', 'Incoming', 'Level', 'Trash')
  && logHolds('WARNING!!! The level of encryption chosen for a space in the library Choose could not be recorded in '.$chooseFolder.'/Level, so it was left as it was. The web server account must be able to write '.$chooseFolder.'.'),
  json_encode($unsyncedChoice).' '.implode("\n", $TestLog));

// Where a recovery key is required, nothing is sealed with a user's key until they hold one. Reading, & every level but the user level, go on.
list ($chooserMade, $chooserKey, $chooserId) = makeUserKey();
$chooser = array_merge($bob, array('KeyIds' => array($chooserId), 'LockedKeys' => array(), 'KeysWereRead' => TRUE, 'HasRecoveryKey' => FALSE));
$TestSessionKeys = array($chooserId => $chooserKey);
$TestSessionFolder = 'bbbbbbbbbbbbbbbbbb';
$TestRecoveryPolicy = 'required';
chooseStorageLevel($storageSettings, $bobChoose, 'user');
$heldSpace = storageSpace($storageSettings, 'Choose', $chooser)[1];
list ($heldGoesAhead, $heldEncryption) = storageWriteEncryption($heldSpace);
testRequest(array('StorageLibrary' => 'Choose'));
list ($heldList) = answerStorageAction($storageSettings, 'list', $chooser);
testRequest(array());
$heldConvert = convertUserStorage($storageSettings, $heldSpace);
$raiseHeld = storageWritesAreHeld(storageSpace($storageSettings, 'Raise', $chooser)[1]);
list ($freeGoesAhead) = storageWriteEncryption(storageSpace($storageSettings, 'Choose', array_merge($chooser, array('HasRecoveryKey' => TRUE)))[1]);
$TestRecoveryPolicy = 'offered';
list ($offeredGoesAhead) = storageWriteEncryption($heldSpace);
$TestRecoveryPolicy = 'forbidden';
list ($forbiddenGoesAhead) = storageWriteEncryption($heldSpace);
$TestRecoveryPolicy = 'offered';
check('where a recovery key is required & its user holds none, nothing is sealed with their key, a listing says why & asks for nothing to be sealed, & every other level goes on',
  $heldGoesAhead === FALSE && $heldEncryption['Refused'] === 'recovery-needed' && field($heldList, 'Outcome') === 'listed' && field($heldList, 'Held') === 'recovery-needed'
  && field($heldList, 'Convert') === FALSE && field($heldConvert, 'Outcome') === 'recovery-needed' && $raiseHeld === '' && $freeGoesAhead === TRUE && $offeredGoesAhead === TRUE
  && $forbiddenGoesAhead === TRUE && $heldSpace['RecoveryHeld'] === FALSE, json_encode(array($heldEncryption, $heldList, $heldConvert)));

// Converting at the install level encrypts each plain file with the data key, & keeps a file the user's key sealed as it is.
chooseStorageLevel($storageSettings, $bobChoose, 'none');
$chooseTree = $bobChoose['Tree'];
storageFile($chooseTree.'/plain.txt', 'kept plain until raised');
storageFile($chooseTree.'/Deep/deeper.txt', 'deeper, & plain');
storeEncrypted($chooseTree.'/mine.txt', 'sealed with his own key', $chooserKey);
storeEncrypted($chooseTree.'/data.txt', 'encrypted with the data key already', $testDataKey);
$dataBytesBefore = (string)file_get_contents(onDisk($chooseTree.'/data.txt'));
if (!recordStorageKeyId($bobChoose['SpaceKeyRecord'], $chooserId)) testStop('The record of his keys could not name the key his file is sealed with.');
testRequest(array('StorageLibrary' => 'Choose'));
list ($noneList) = answerStorageAction($storageSettings, 'list', $chooser);
chooseStorageLevel($storageSettings, $bobChoose, 'install');
list ($installList) = answerStorageAction($storageSettings, 'list', $chooser);
$atInstall = storageSpace($storageSettings, 'Choose', $chooser)[1];
liftFunctionsInto('nojudge', $storageCoreFile, array('convertUserStorage'), array());
standInFor('nojudge', array('convertStorageSpace'));
setHooks(array('convertStorageSpace' => function ($arguments) { return array('answer', array(0, 0, FALSE, FALSE, FALSE)); }));
$TestLog = array();
$unjudgedReply = nojudge\convertUserStorage($storageSettings, $atInstall);
setHooks(array());
check('a walk that answers nothing a page can read is answered unavailable, is a warning, & records nothing', field($unjudgedReply, 'Outcome') === 'unavailable'
  && logHolds('WARNING!!! Converting a space in the library Choose to the install level answered with nothing a page can read, so it was answered unavailable.') && conversionOnDisk($atInstall) === NULL,
  json_encode($unjudgedReply).' '.implode("\n", $TestLog));
$TestLog = array();
$installReplies = convertUntilDone($storageSettings, $atInstall);
list ($installedList) = answerStorageAction($storageSettings, 'list', $chooser);
testRequest(array());
check('a space raised to the install level asks to be converted, & converting encrypts each plain file with the data key, keeps a file its user\'s key sealed, & records the walk at that level',
  field($noneList, 'Convert') === FALSE && field($installList, 'Convert') === TRUE && field($installList, 'Level') === 'install' && field($installReplies[0], 'More') === FALSE
  && sealedBy($chooseTree.'/plain.txt') === $testKeyId && openStored(onDisk($chooseTree.'/plain.txt')) === 'kept plain until raised' && sealedBy($chooseTree.'/Deep/deeper.txt') === $testKeyId
  && sealedBy($chooseTree.'/mine.txt') === $chooserId && openStoredWith($chooseTree.'/mine.txt', $chooserKey) === 'sealed with his own key'
  && (string)file_get_contents(onDisk($chooseTree.'/data.txt')) === $dataBytesBefore
  && conversionOnDisk($atInstall) === array('Level' => 'install', 'Done' => TRUE, 'Place' => 'Files', 'Names' => array(), 'Clean' => TRUE, 'Sealed' => TRUE) && field($installedList, 'Convert') === FALSE
  && logHolds('2 file(s) in a space in the library Choose were encrypted with the data key.'), json_encode(array($installReplies, conversionOnDisk($atInstall))));
// Raised again, to the user level, the record of the install level says nothing of it, & the walk seals what the data key encrypted.
chooseStorageLevel($storageSettings, $bobChoose, 'user');
$atUser = storageSpace($storageSettings, 'Choose', $chooser)[1];
$userDoneBefore = readStorageConversion($atUser)[0];
$userReplies = convertUntilDone($storageSettings, $atUser);
check('a space raised to the user level is walked from the top, & each file the data key encrypted is sealed with its user\'s key', $userDoneBefore === FALSE
  && sealedBy($chooseTree.'/plain.txt') === $chooserId && openStoredWith($chooseTree.'/plain.txt', $chooserKey) === 'kept plain until raised' && sealedBy($chooseTree.'/Deep/deeper.txt') === $chooserId
  && conversionOnDisk($atUser)['Level'] === 'user' && conversionOnDisk($atUser)['Done'] === TRUE, json_encode($userReplies));
// A write at the install level, below the level its record names, lets the record go. One at the level it names keeps it.
chooseStorageLevel($storageSettings, $bobChoose, 'install');
$belowWrite = storageWriteEncryption(storageSpace($storageSettings, 'Choose', $chooser)[1])[0];
$userRecordLeft = conversionOnDisk($atUser);
$installAgain = convertUntilDone($storageSettings, storageSpace($storageSettings, 'Choose', $chooser)[1]);
$sameWrite = storageWriteEncryption(storageSpace($storageSettings, 'Choose', $chooser)[1])[0];
$installRecordKept = conversionOnDisk($atUser);
chooseStorageLevel($storageSettings, $bobChoose, 'user');
$aboveWrite = storageWriteEncryption(storageSpace($storageSettings, 'Choose', $chooser)[1])[0];
$installRecordAbove = conversionOnDisk($atUser);
chooseStorageLevel($storageSettings, $bobChoose, 'none');
$noneWrite = storageWriteEncryption(storageSpace($storageSettings, 'Choose', $chooser)[1])[0];
$recordAfterNone = conversionOnDisk($atUser);
check('a write below the level a space\'s record of conversion names lets the record go, & one at that level or above keeps it, & lowering the level changes no file',
  $belowWrite === TRUE && $userRecordLeft === NULL && $sameWrite === TRUE && $installRecordKept['Level'] === 'install' && $installRecordKept['Done'] === TRUE && $aboveWrite === TRUE
  && $installRecordAbove === $installRecordKept && $noneWrite === TRUE && $recordAfterNone === NULL && sealedBy($chooseTree.'/plain.txt') === $chooserId
  && sealedBy($chooseTree.'/mine.txt') === $chooserId, json_encode(array($userRecordLeft, $installRecordKept, $installRecordAbove, $recordAfterNone)));
// A record that names no level, as HRCloud3's did before it recorded one, is read as one of the user level.
writeScratchFile(dirname($atUser['Incoming']).'/Conversion', '{"Done":true,"Place":"Files","Names":[],"Clean":true}', 0600);
chooseStorageLevel($storageSettings, $bobChoose, 'user');
$olderAtUser = readStorageConversion(storageSpace($storageSettings, 'Choose', $chooser)[1]);
$olderRecord = readStorageConversionRecord(storageSpace($storageSettings, 'Choose', $chooser)[1]);
$olderLevel = storageConversionLevel(storageSpace($storageSettings, 'Choose', $chooser)[1]);
chooseStorageLevel($storageSettings, $bobChoose, 'install');
$olderAtInstall = readStorageConversion(storageSpace($storageSettings, 'Choose', $chooser)[1]);
writeScratchFile(dirname($atUser['Incoming']).'/Conversion', '{"Level":"none","Done":true,"Place":"Files","Names":[],"Clean":true}', 0600);
$noneRecordLevel = storageConversionLevel(storageSpace($storageSettings, 'Choose', $chooser)[1]);
$noneRecordWritten = writeStorageConversion(array_merge($atUser, array('Level' => 'none')), TRUE, 'Files', array(), TRUE);
check('a record that names no level is read as one of the user level, a record of any level but install or user is not whole, & none is written at none',
  $olderRecord[0] === TRUE && $olderRecord[1] === 'user' && $olderRecord[2] === TRUE && $olderLevel === 'user' && $olderAtInstall[0] === FALSE && $noneRecordLevel === '' && $noneRecordWritten === FALSE,
  json_encode(array($olderRecord, $olderAtUser, $olderAtInstall)));
check('& from v5.1.0 a record written before it is never taken for one of a space converted, because its walk sealed no name, & one written since says it did',
  $olderAtUser[0] === FALSE && $olderRecord[6] === FALSE, json_encode(array($olderRecord, $olderAtUser)));

// --storage --encrypt walks each space of a library its users may raise at the level its user chose, & leaves one at none as it is.
chooseStorageLevel($storageSettings, $bobChoose, 'install');
storageFile($chooseTree.'/by-hand at install.txt', 'put in place by hand, at the install level');
list ($aliceChooseReady, $aliceChoose) = storageSpace($storageSettings, 'Choose', $alice);
storageFile($aliceChoose['Tree'].'/plain of alice.txt', 'hers, & at no encryption');
list ($chooseStatus, $chooseSaid) = encryptLibraries('Choose');
list ($casedStatus, $casedSaid) = encryptLibraries('Cased');
check('--storage --encrypt walks each space of a library its users may raise, at the level its user chose, & leaves a space at none as it is, & counts it',
  $chooseStatus === 0 && sealedBy($chooseTree.'/by-hand at install.txt') === $testKeyId && (string)file_get_contents($aliceChoose['Tree'].'/plain of alice.txt') === 'hers, & at no encryption'
  && preg_match('/^  Choose {22}1 file\(s\) encrypted, [1-9][0-9]* already were, [0-9]+ name\(s\) sealed, 0 failed, 1 space\(s\) at no encryption were left as they are$/m', $chooseSaid) === 1 && $casedStatus === 1
  && strpos($casedSaid, 'The library Cased is at neither the install nor the user level, & its users may raise it to neither, so nothing in it is encrypted.') !== FALSE, $chooseSaid.$casedSaid);
$storageSettings = testSettings(array('TestLibraries' => array_merge($choiceLibraries, array('Also' => array('Kind' => 'personal', 'Location' => '', 'EncryptionUpTo' => 'install')))));
list ($aliceAlsoReady, $aliceAlso) = storageSpace($storageSettings, 'Also', $alice);
storageFile($aliceAlso['Tree'].'/plain in also.txt', 'hers, & at no encryption, in another library');
list ($everyStatus, $everySaid) = encryptLibraries('');
$storageSettings = testSettings(array('TestLibraries' => $choiceLibraries));
check('--storage --encrypt counts the spaces at no encryption it leaves in each library on its own', $aliceAlsoReady === TRUE
  && preg_match('/^  Choose {22}0 file\(s\) encrypted, [1-9][0-9]* already were, [0-9]+ name\(s\) sealed, 0 failed, 1 space\(s\) at no encryption were left as they are$/m', $everySaid) === 1
  && preg_match('/^  Raise {23}[0-9]+ file\(s\) encrypted, [0-9]+ already were, [0-9]+ name\(s\) sealed, 0 failed$/m', $everySaid) === 1
  && preg_match('/^  Also {24}0 file\(s\) encrypted, 0 already were, [0-9]+ name\(s\) sealed, 0 failed, 1 space\(s\) at no encryption were left as they are$/m', $everySaid) === 1
  && (string)file_get_contents($aliceAlso['Tree'].'/plain in also.txt') === 'hers, & at no encryption, in another library', $everySaid);

// -v says how far each library's users may raise it, & fails one they may raise to a level this server cannot keep files at.
$chooseRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Choose'], 0, -5, TRUE);
$chooseOnKeyDisk = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Choose'], 0, $secretDevice, TRUE);
$lowerRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Lower'], 0, -5, TRUE);
$fixedRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Fixed'], 0, -5, TRUE);
$withoutCore = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Choose'], 0, -5, FALSE);
liftFunctionsInto('nouserkeys', $storageCoreFile, array('describeStorageLibrary'), array());
standInFor('nouserkeys', array('userKeysAreAvailable'));
setHooks(array('userKeysAreAvailable' => function ($arguments) { return array('answer', FALSE); }));
$withoutUserKeys = nouserkeys\describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Choose'], 0, -5, TRUE);
setHooks(array());
$sections = storageReportSections();
$sectionLabels = array_column($sections['Libraries'], 'Label');
$recoveryRow = array_values(array_filter($sections['Libraries'], function ($row) { return $row['Label'] === 'Recovery keys'; }));
$storageSettings = testSettings(array('TestLibraries' => array('Fixed' => $choiceLibraries['Fixed'], 'Plain' => array('Kind' => 'personal', 'Location' => '', 'EncryptionUpTo' => 'install'))));
$installSections = storageReportSections();
$storageSettings = testSettings(array('TestLibraries' => $choiceLibraries));
check('-v says how far a library\'s users may raise it, why they may not, & fails one they may raise to a level that cannot be used, & names recovery keys where a user level is offered',
  $chooseRow === 'OK, personal, users may raise it to the user level, '.$LibraryLoc.'/Choose' && $chooseOnKeyDisk === $chooseRow.', on the disk its data key is on'
  && $lowerRow === 'OK, personal, encrypted with each user\'s key, its names sealed, its users may choose no level, because its EncryptionUpTo is below its Encryption, '.$LibraryLoc.'/Lower'
  && $fixedRow === 'OK, personal, encrypted, its names sealed, '.$LibraryLoc.'/Fixed'
  && $withoutCore === 'FAILED, its users may raise it to the user level, & the Encryption Core or PHP\'s sodium extension is unavailable, so nothing can be written to a space raised'
  && $withoutUserKeys === 'FAILED, its users may raise it to the user level, & PHP\'s sodium extension offers no Argon2id or no sealed boxes, so no user can be given a key'
  && in_array('Data key', $sectionLabels, TRUE) && array_search('Recovery keys', $sectionLabels, TRUE) === array_search('Data key', $sectionLabels, TRUE) + 1
  && count($recoveryRow) === 1 && $recoveryRow[0]['Text'] === 'Recovery keys are offered' && $recoveryRow[0]['Failed'] === FALSE
  && in_array('Recovery keys', array_column($installSections['Libraries'], 'Label'), TRUE) === FALSE && in_array('Data key', array_column($installSections['Libraries'], 'Label'), TRUE) === TRUE,
  json_encode(array($chooseRow, $lowerRow, $fixedRow, $withoutCore, $withoutUserKeys, $sectionLabels)));
liftFunctionsInto('keyneed', $storageCoreFile, array('storageReportSections'), array());
standInFor('keyneed', array('describeDataKey'));
$keyNeeds = array();
setHooks(array('describeDataKey' => function ($arguments) { $GLOBALS['keyNeeds'][] = $arguments[0]; return array('answer', array('OK, stood in', FALSE)); }));
$raisedLabels = array();
foreach (array(array('Plain' => array('Kind' => 'personal', 'Location' => '', 'EncryptionUpTo' => 'install')), array('Bare' => array('Kind' => 'personal', 'Location' => '')),
  array('Choose' => $choiceLibraries['Choose'])) as $reportLibraries) {
  $storageSettings = testSettings(array('TestLibraries' => $reportLibraries));
  $raisedLabels[] = array_column(keyneed\storageReportSections()['Libraries'], 'Label'); }
setHooks(array());
$storageSettings = testSettings(array('TestLibraries' => $choiceLibraries));
check('-v needs the data key where a library\'s users may raise it to a level that encrypts, & names recovery keys where they may raise it to the user level',
  $keyNeeds === array(TRUE, FALSE, TRUE) && !in_array('Recovery keys', $raisedLabels[0], TRUE) && !in_array('Recovery keys', $raisedLabels[1], TRUE) && in_array('Recovery keys', $raisedLabels[2], TRUE),
  json_encode(array($keyNeeds, $raisedLabels)));
$TestSessionKeys = array();
$TestSessionFolder = '';


// Part 16. A plain file a listing finds, from v5.1.0. A listing of a folder of a personal space at the install or the user level says
// whether it holds a plain file with one name that the walk would encrypt, & where the space is recorded as converted, the record is let go,
// which is a warning, & the listing asks for the space to be converted again. A file the walk passes over for good, a folder on another disk,
// a space whose writes are held & a space whose records of keys cannot be read let nothing go.

// Lists a folder of a library as the account's page would, & hands back the reply.
function listAs($storageSettings, $libraryName, $folderText, $storageAccount) {
  testRequest(array('StorageLibrary' => $libraryName, 'StorageFolder' => $folderText));
  list ($listReply) = answerStorageAction($storageSettings, 'list', $storageAccount);
  testRequest(array());
  return $listReply; }

// Counts the warnings the log holds that a listing gives where it finds a plain file in a space recorded as converted.
function foundWarnings() {
  return count(preg_grep('/^WARNING!!! A file that is not encrypted was found in a space of the library /', (array)$GLOBALS['TestLog'])); }

// Counts the warnings the log holds that a listing gives where it finds a name that is not sealed in a space recorded as converted, from
// v5.1.0.
function namesWarnings() {
  return count(preg_grep('/^WARNING!!! A name that is not sealed was found in a space of the library /', (array)$GLOBALS['TestLog'])); }

$foundLibraries = array('Found' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install'), 'Sealed' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user'),
  'Bare' => array('Kind' => 'personal', 'Location' => ''), 'Open' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone', 'Encryption' => 'install'));
$storageSettings = testSettings(array('TestLibraries' => $foundLibraries));
$finder = array_merge($chooser, array('HasRecoveryKey' => TRUE));
$TestSessionKeys = array($chooserId => $chooserKey);
$TestSessionFolder = 'bbbbbbbbbbbbbbbbbb';
$TestRecoveryPolicy = 'offered';
list ($foundReady, $bobFound) = storageSpace($storageSettings, 'Found', $finder);
$foundTree = $bobFound['Tree'];
storeEncrypted($foundTree.'/kept.txt', 'encrypted as it was uploaded', $testDataKey);
if (!recordStorageKeyId($bobFound['KeyRecord'], $testKeyId)) testStop('The library Found could not record that its files need the data key.');
$foundDone = convertUntilDone($storageSettings, $bobFound);
$TestLog = array();
$doneList = listAs($storageSettings, 'Found', '', $finder);
$doneRecord = conversionOnDisk($bobFound);
storageFile($foundTree.'/dropped.txt', 'put here by another program');
$foundList = listAs($storageSettings, 'Found', '', $finder);
$foundRecord = conversionOnDisk($bobFound);
$foundAgain = listAs($storageSettings, 'Found', '', $finder);
$foundOnce = foundWarnings();
$refoundReplies = convertUntilDone($storageSettings, $bobFound);
$refoundList = listAs($storageSettings, 'Found', '', $finder);
check('a listing that finds a plain file in a space recorded as converted lets the record go, with one warning, & asks for the space to be converted again, which encrypts it',
  $foundReady === TRUE && field($foundDone[0], 'More') === FALSE && field($doneList, 'Convert') === FALSE && field($doneRecord, 'Done') === TRUE && field($foundList, 'Outcome') === 'listed'
  && namesOf(field($foundList, 'Entries')) === array('dropped.txt', 'kept.txt') && field($foundList, 'Convert') === TRUE && $foundRecord === NULL && field($foundAgain, 'Convert') === TRUE
  && $foundOnce === 1 && logHolds('WARNING!!! A file that is not encrypted was found in a space of the library Found, which was recorded as encrypted at the install level, so the record was let go & its user\'s page encrypts the space again.')
  && sealedBy($foundTree.'/dropped.txt') === $testKeyId && openStored(onDisk($foundTree.'/dropped.txt')) === 'put here by another program' && field(conversionOnDisk($bobFound), 'Done') === TRUE
  && field($refoundList, 'Convert') === FALSE && foundWarnings() === 1, json_encode(array($doneList, $foundList, $foundRecord, $refoundReplies)).' '.implode("\n", $TestLog));

// At the user level, the folder listed is the one looked in, & what is found is sealed with its user's key as the space is converted again.
list ($sealedReady, $bobSealed) = storageSpace($storageSettings, 'Sealed', $finder);
$sealedTree = $bobSealed['Tree'];
storageFile($sealedTree.'/Deep/plain before.txt', 'plain, before the space was converted');
$sealedReplies = convertUntilDone($storageSettings, $bobSealed);
$TestLog = array();
storageFile(onDiskParent($sealedTree.'/Deep/dropped deeper.txt'), 'put deeper by another program');
$topList = listAs($storageSettings, 'Sealed', '', $finder);
$topRecord = conversionOnDisk($bobSealed);
$deepList = listAs($storageSettings, 'Sealed', 'Deep', $finder);
$deepRecord = conversionOnDisk($bobSealed);
$deepReplies = convertUntilDone($storageSettings, $bobSealed);
check('only the folder listed is looked in, & a plain file found in a space at the user level lets its record go, & is sealed with its user\'s key as it is converted again',
  $sealedReady === TRUE && sealedBy($sealedTree.'/Deep/plain before.txt') === $chooserId && field($topList, 'Convert') === FALSE && field($topRecord, 'Done') === TRUE
  && field($deepList, 'Convert') === TRUE && $deepRecord === NULL && foundWarnings() === 1
  && logHolds('WARNING!!! A file that is not encrypted was found in a space of the library Sealed, which was recorded as encrypted at the user level, so the record was let go & its user\'s page encrypts the space again.')
  && sealedBy($sealedTree.'/Deep/dropped deeper.txt') === $chooserId && openStoredWith($sealedTree.'/Deep/dropped deeper.txt', $chooserKey) === 'put deeper by another program'
  && field(conversionOnDisk($bobSealed), 'Done') === TRUE, json_encode(array($sealedReplies, $topList, $deepList, $deepReplies)).' '.implode("\n", $TestLog));

// A file the walk passes over for good never lets the record go, so a space is never walked again & again for what the walk leaves as it is.
// From v5.1.0 the name each was given lets it go once, because the walk seals a name whatever it does with what it names.
$TestLog = array();
storageFile($foundTree.'/linked.txt', 'one file with two names');
if (!link(onDisk($foundTree.'/linked.txt'), $base.'/linked elsewhere.txt')) testStop('A second name could not be given to a file in the space.');
storeEncrypted($foundTree.'/damaged.txt', str_repeat('damaged, ', 20000), $testDataKey);
$damagedBytes = (string)file_get_contents(onDisk($foundTree.'/damaged.txt'));
writeScratchFile($foundTree.'/damaged.txt', substr($damagedBytes, 0, strlen($damagedBytes) - 1000), 0600);
$passedList = listAs($storageSettings, 'Found', '', $finder);
$passedRecord = conversionOnDisk($bobFound);
$passedReplies = convertUntilDone($storageSettings, $bobFound);
$passedAgain = listAs($storageSettings, 'Found', '', $finder);
check('a file with a second name & a damaged file never let a space\'s record go for what they hold, & once the walk has sealed their names & passed over each, the space is recorded as converted, so neither is found again',
  field($passedList, 'Convert') === TRUE && $passedRecord === NULL && namesWarnings() === 1 && field($passedReplies[0], 'More') === FALSE && field($passedReplies[0], 'Failed') === 2
  && field(conversionOnDisk($bobFound), 'Done') === TRUE && field($passedAgain, 'Convert') === FALSE && foundWarnings() === 0 && namesWarnings() === 1
  && logHolds('WARNING!!! The file '.onDisk($foundTree.'/linked.txt').' was not encrypted with the data key, because it has a second name') && logHolds('WARNING!!! The file '.onDisk($foundTree.'/damaged.txt').' was not encrypted with the data key, because it is damaged')
  && onDisk($foundTree.'/linked.txt') !== $foundTree.'/linked.txt' && (string)file_get_contents(onDisk($foundTree.'/linked.txt')) === 'one file with two names', json_encode(array($passedList, $passedReplies, $passedAgain)).' '.implode("\n", $TestLog));

// A folder on another disk is never walked, so nothing listed in it, or in any folder below it, is counted. lstat() stands in to say so.
liftFunctionsInto('elsewhere', $storageCoreFile, array('walkReachesStorageFolder', 'listStorageFolder'), array());
standInFor('elsewhere', array('lstat'));
storageFile($foundTree.'/Elsewhere/Below/mounted.txt', 'on another disk');
storageFile($foundTree.'/Elsewhere/also mounted.txt', 'on another disk too');
setHooks(array());
$sameDisk = array(elsewhere\walkReachesStorageFolder($bobFound, array()), elsewhere\walkReachesStorageFolder($bobFound, array('Elsewhere')), elsewhere\walkReachesStorageFolder($bobFound, array('Elsewhere', 'Below')));
$sameListed = elsewhere\listStorageFolder($bobFound, array('Elsewhere'));
setHooks(array('lstat' => function ($arguments) {
  $status = lstat((string)$arguments[0]);
  if (is_array($status) && basename((string)$arguments[0]) === 'Elsewhere') list ($status['dev'], $status[0]) = array((int)$status['dev'] + 1, (int)$status['dev'] + 1);
  return array('answer', $status); }));
$otherDisk = array(elsewhere\walkReachesStorageFolder($bobFound, array()), elsewhere\walkReachesStorageFolder($bobFound, array('Elsewhere')), elsewhere\walkReachesStorageFolder($bobFound, array('Elsewhere', 'Below')));
$otherListed = elsewhere\listStorageFolder($bobFound, array('Elsewhere'));
$belowListed = elsewhere\listStorageFolder($bobFound, array('Elsewhere', 'Below'));
setHooks(array());
storageLink($foundTree.'/Linked', $foundTree.'/Elsewhere');
check('the walk reaches a folder only where every folder down to it is on the disk its space\'s Files are on, & a plain file listed where it does not is never counted',
  $sameDisk === array(TRUE, TRUE, TRUE) && field($sameListed, 4) === TRUE && $otherDisk === array(TRUE, FALSE, FALSE) && field($otherListed, 0) === TRUE
  && namesOf(field($otherListed, 1)) === array('Below', 'also mounted.txt') && field($otherListed, 4) === FALSE && field($belowListed, 0) === TRUE && field($belowListed, 4) === FALSE
  && walkReachesStorageFolder($bobFound, array('Nowhere')) === FALSE && walkReachesStorageFolder($bobFound, array('Linked')) === FALSE && walkReachesStorageFolder($bobFound, array('kept.txt')) === FALSE
  && walkReachesStorageFolder(array_merge($bobFound, array('Tree' => '')), array()) === FALSE && walkReachesStorageFolder($bobFound, 'Elsewhere') === FALSE
  && walkReachesStorageFolder(array_merge($bobFound, array('Tree' => $foundTree.'/kept.txt')), array()) === FALSE,
  json_encode(array($sameDisk, $otherDisk, $sameListed, $otherListed)));

// Nothing is let go while a space's writes are held, where its records of keys cannot be read, at no encryption, or in a shared library.
$unrecovered = array_merge($finder, array('HasRecoveryKey' => FALSE));
storageFile($sealedTree.'/held back.txt', 'put here while writes are held');
$TestRecoveryPolicy = 'required';
$TestLog = array();
$heldList = listAs($storageSettings, 'Sealed', '', $unrecovered);
$heldRecord = conversionOnDisk($bobSealed);
$TestRecoveryPolicy = 'offered';
$foundKeyText = (string)file_get_contents($bobFound['KeyRecord']);
storageFile($foundTree.'/unread.txt', 'put here while the record of keys cannot be read');
writeScratchFile($bobFound['KeyRecord'], 'not a record', 0600);
$unreadList = listAs($storageSettings, 'Found', '', $finder);
$unreadRecord = conversionOnDisk($bobFound);
$unreadWarnings = foundWarnings();
writeScratchFile($bobFound['KeyRecord'], $foundKeyText, 0600);
$readAgainList = listAs($storageSettings, 'Found', '', $finder);
$readAgainReplies = convertUntilDone($storageSettings, $bobFound);
list ($bareReady, $bobBare) = storageSpace($storageSettings, 'Bare', $finder);
storageFile($bobBare['Tree'].'/plain at none.txt', 'kept plain, as its level says');
writeScratchFile(dirname($bobBare['Incoming']).'/Conversion', '{"Level":"install","Done":true,"Place":"Files","Names":[],"Clean":true}', 0600);
$bareListed = listStorageFolder($bobBare, array());
$bareList = listAs($storageSettings, 'Bare', '', $finder);
list ($openReady, $aliceOpen) = storageSpace($storageSettings, 'Open', $alice);
storageFile($aliceOpen['Tree'].'/plain in common.txt', 'put in a shared library by another program');
$openListed = listStorageFolder($aliceOpen, array());
check('nothing is let go while a space\'s writes are held, or where its records of keys cannot be read, & a space at no encryption or in a shared library is never looked in',
  field($heldList, 'Held') === 'recovery-needed' && field($heldList, 'Convert') === FALSE && field($heldRecord, 'Done') === TRUE && field($unreadList, 'Outcome') === 'listed'
  && field($unreadList, 'Convert') === FALSE && field($unreadRecord, 'Done') === TRUE && $unreadWarnings === 0 && field($readAgainList, 'Convert') === TRUE && foundWarnings() === 1
  && sealedBy($foundTree.'/unread.txt') === $testKeyId && sealedBy($foundTree.'/Elsewhere/Below/mounted.txt') === $testKeyId && field(conversionOnDisk($bobFound), 'Done') === TRUE
  && $bareReady === TRUE && field($bareListed, 0) === TRUE && field($bareListed, 4) === FALSE && field($bareList, 'Convert') === FALSE
  && field(conversionOnDisk($bobBare), 'Done') === TRUE && $openReady === TRUE && field($openListed, 0) === TRUE && field($openListed, 4) === FALSE,
  json_encode(array($heldList, $unreadList, $readAgainList, $readAgainReplies, $bareList)).' '.implode("\n", $TestLog));

// A record that cannot be let go leaves the space as it is, & is a warning each time a plain file is found, naming the record & its folder.
liftFunctionsInto('keptrecord', $storageCoreFile, array('forgetConversionForUnsealed', 'forgetConversionForNames', 'forgetConversionFor', 'answerStorageAction'), array('unlink', 'rmdir', 'rename'));
standInFor('keptrecord', array('forgetStorageConversion'));
$conversionPath = dirname($bobFound['Incoming']).'/Conversion';
storageFile($foundTree.'/stuck.txt', 'put here where the record cannot be let go');
$TestLog = array();
setHooks(array('forgetStorageConversion' => function ($arguments) { return array('answer', FALSE); }));
testRequest(array('StorageLibrary' => 'Found'));
list ($stuckList) = keptrecord\answerStorageAction($storageSettings, 'list', $finder);
list ($stuckAgain) = keptrecord\answerStorageAction($storageSettings, 'list', $finder);
testRequest(array());
$stuckForget = keptrecord\forgetConversionForUnsealed($bobFound);
$stuckCalls = (int)($TestHookCalls['forgetStorageConversion'] ?? 0);
setHooks(array());
$stuckWarnings = count(preg_grep('/^'.preg_quote('WARNING!!! A file that is not encrypted was found in a space of the library Found, which was recorded as encrypted at the install level, but the record, '
  .$conversionPath.', could not be let go, so the space is not encrypted again until it can be. The web server account must be able to write '.dirname($conversionPath).'.', '/').'$/', $TestLog));
$freedForget = forgetConversionForUnsealed($bobFound);
$freedRecord = conversionOnDisk($bobFound);
$freedReplies = convertUntilDone($storageSettings, $bobFound);
check('a record that cannot be let go leaves the space recorded as converted, & is a warning that names it & the folder that must be written, each time one is found',
  field($stuckList, 'Outcome') === 'listed' && field($stuckList, 'Convert') === FALSE && field($stuckAgain, 'Convert') === FALSE && $stuckForget === array(TRUE, FALSE) && $stuckCalls === 3
  && $stuckWarnings === 3 && foundWarnings() === 4 && $freedForget === array(FALSE, TRUE) && $freedRecord === NULL && sealedBy($foundTree.'/stuck.txt') === $testKeyId
  && field(conversionOnDisk($bobFound), 'Done') === TRUE, json_encode(array($stuckList, $stuckForget, $freedForget, $freedReplies)).' '.implode("\n", $TestLog));

// storedFileState() judges a file as the walk does, & says nothing of what the walk could not open, or of what it cannot judge.
$stateFolder = makeFolder($base.'/states', 0700);
storageFile($stateFolder.'/plain.txt', 'plain');
storeEncrypted($stateFolder.'/encrypted.txt', 'encrypted with a key a record names', $testDataKey);
storeEncrypted($stateFolder.'/foreign.txt', 'encrypted with a key no record names', $otherKey);
storeEncrypted($stateFolder.'/cut.txt', str_repeat('cut short, ', 20000), $testDataKey);
$cutBytes = (string)file_get_contents($stateFolder.'/cut.txt');
writeScratchFile($stateFolder.'/cut.txt', substr($cutBytes, 0, strlen($cutBytes) - 1000), 0600);
storageLink($stateFolder.'/link.txt', $stateFolder.'/plain.txt');
makeFolder($stateFolder.'/Folder', 0700);
$knownIds = array($testKeyId);
$judgedStates = array(storedFileState($stateFolder.'/plain.txt', $knownIds), storedFileState($stateFolder.'/encrypted.txt', $knownIds), storedFileState($stateFolder.'/foreign.txt', $knownIds),
  storedFileState($stateFolder.'/cut.txt', $knownIds), storedFileState($stateFolder.'/link.txt', $knownIds), storedFileState($stateFolder.'/Folder', $knownIds),
  storedFileState($stateFolder.'/missing.txt', $knownIds), storedFileState($stateFolder.'/encrypted.txt', array()), storedFileState($stateFolder.'/encrypted.txt', 'not a list'),
  storedFileState($stateFolder.'/Folder', array()), storedFileState('/dev/null', array()));
liftFunctionsInto('foundstate', $storageCoreFile, array('storedFileState'), array());
standInFor('foundstate', array('fopen', 'storageEncryptionIsLoaded'));
setHooks(array('fopen' => function ($arguments) { return array('answer', FALSE); }));
$unopenedStates = array(foundstate\storedFileState($stateFolder.'/plain.txt', $knownIds), foundstate\storedFileState($stateFolder.'/plain.txt', array()));
setHooks(array('fopen' => function ($arguments) { return array('answer', fopen($GLOBALS['stateFolder'].'/encrypted.txt', 'rb')); }));
$swappedState = foundstate\storedFileState($stateFolder.'/plain.txt', array());
setHooks(array('storageEncryptionIsLoaded' => function ($arguments) { return array('answer', FALSE); }));
$unloadedStates = array(foundstate\storedFileState($stateFolder.'/plain.txt', $knownIds), foundstate\storedFileState($stateFolder.'/plain.txt', array()));
setHooks(array());
check('a file is plain, encrypted or damaged as the walk judges it, & a link, a folder, what is not there, what could not be opened as its name & what cannot be judged are nothing',
  $judgedStates === array('plain', 'encrypted', 'plain', 'damaged', '', '', '', 'plain', 'plain', '', '') && $unopenedStates === array('', '') && $swappedState === ''
  && $unloadedStates === array('', 'plain'), json_encode(array($judgedStates, $unopenedStates, $swappedState, $unloadedStates)));

// Only a file no key encrypts is judged again, & the first plain one is enough, so a listing opens no more than it must.
liftFunctionsInto('judgecount', $storageCoreFile, array('listStorageFolder'), array());
standInFor('judgecount', array('storedFileState', 'lstat'));
storeEncrypted($foundTree.'/Many/1 encrypted.txt', 'encrypted, & one of many', $testDataKey);
storeEncrypted($foundTree.'/Many/2 damaged.txt', str_repeat('damaged among many, ', 10000), $testDataKey);
$manyBytes = (string)file_get_contents(onDisk($foundTree.'/Many/2 damaged.txt'));
writeScratchFile($foundTree.'/Many/2 damaged.txt', substr($manyBytes, 0, strlen($manyBytes) - 1000), 0600);
storageFile($foundTree.'/Many/3 linked.txt', 'one of many, with two names');
if (!link(onDisk($foundTree.'/Many/3 linked.txt'), $base.'/many linked elsewhere.txt')) testStop('A second name could not be given to a file among many.');
storageFile($foundTree.'/Many/4 plain.txt', 'plain, & the first of three');
storageFile($foundTree.'/Many/5 plain.txt', 'plain, & the second');
storageFile($foundTree.'/Many/6 plain.txt', 'plain, & the third');
storeEncrypted($foundTree.'/Many/7 encrypted.txt', 'encrypted, & the last of many', $testDataKey);
setHooks(array());
$manyListed = judgecount\listStorageFolder($bobFound, array('Many'));
$manyCalls = (int)($TestHookCalls['storedFileState'] ?? 0);
setHooks(array());
$keptListed = judgecount\listStorageFolder($bobFound, array());
$keptCalls = (int)($TestHookCalls['storedFileState'] ?? 0);
// A folder on btrfs has one link, as a file does, & is never judged either. lstat() stands in to say so.
setHooks(array('lstat' => function ($arguments) {
  $status = lstat((string)$arguments[0]);
  if (is_array($status) && ((int)$status['mode'] & 0170000) === 0040000) list ($status['nlink'], $status[3]) = array(1, 1);
  return array('answer', $status); }));
$oneLinkListed = judgecount\listStorageFolder($bobFound, array());
$oneLinkCalls = (int)($TestHookCalls['storedFileState'] ?? 0);
setHooks(array());
check('only a file no key encrypts is opened again, a file with a second name & a folder are not, & the first plain one ends the search, so a listing opens no more than it must',
  field($manyListed, 4) === TRUE && count(field($manyListed, 1)) === 7 && $manyCalls === 2 && field($keptListed, 4) === FALSE && $keptCalls === 1 && field($oneLinkListed, 4) === FALSE
  && count(field($oneLinkListed, 1)) === count(field($keptListed, 1)) && $oneLinkCalls === 1, json_encode(array($manyCalls, $keptCalls, $oneLinkCalls)));
$TestSessionKeys = array();
$TestSessionFolder = '';


// Part 17. Sealed names, from v5.1.0. A space at the install or the user level keeps every name its user gives anything sealed,
// each on its own, under the IV of the folder it is in, which that folder keeps in a file no user may name, so the same name in two folders
// is sealed two ways & a name moved is sealed again. A listing, a search & the trash show each as its user gave it. A name a key that is
// locked sealed is shown as it is on the disk & is never sealed again. The walk seals what another program, or a lower level, left plain,
// & a copy keeps each name as the space it goes to keeps one. A rule for organizing files keeps its folder as its names on the disk.

// Says whether any name in a folder, or below it, holds some text, as a disk read without any key would show it.
function diskHolds($folderPath, $plainText) {
  $foundText = FALSE;
  $folderNames = (is_dir($folderPath) && !is_link($folderPath)) ? (array)scandir($folderPath) : array();
  foreach ($folderNames as $entryName) {
    if ($entryName === '.' or $entryName === '..') continue;
    if (strpos((string)$entryName, $plainText) !== FALSE) $foundText = TRUE;
    if (is_dir($folderPath.'/'.$entryName) && !is_link($folderPath.'/'.$entryName) && diskHolds($folderPath.'/'.$entryName, $plainText)) $foundText = TRUE; }
  return $foundText; }

// Reads the IV a folder keeps, as its file holds it, or NULL where it keeps none.
function ivTextIn($folderPath) {
  clearstatcache();
  $ivPath = $folderPath.'/'.storageIvName();
  return (is_file($ivPath) && !is_link($ivPath)) ? (string)file_get_contents($ivPath) : NULL; }

$nameLibraries = array('Hidden' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install'), 'Kin' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user'),
  'Plainly' => array('Kind' => 'personal', 'Location' => ''), 'Common' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone', 'Encryption' => 'install'),
  'Lowered' => array('Kind' => 'personal', 'Location' => '', 'EncryptionUpTo' => 'install'));
$storageSettings = testSettings(array('TestLibraries' => $nameLibraries));
list ($namerMade, $namerKey, $namerId) = makeUserKey();
list ($namerOldMade, $namerOldKey, $namerOldId) = makeUserKey();
$namer = array('Name' => 'namer-record', 'Username' => 'namer', 'Role' => 'admin', 'Folder' => 'cccccccccccccccccc', 'KeyIds' => array($namerId, $namerOldId), 'LockedKeys' => array($namerOldId),
  'KeysWereRead' => TRUE, 'HasRecoveryKey' => TRUE);
$TestSessionKeys = array($namerId => $namerKey);
$TestSessionFolder = 'cccccccccccccccccc';
$TestRecoveryPolicy = 'offered';
$TestLog = array();
list ($hiddenReady, $namerHidden) = storageSpace($storageSettings, 'Hidden', $namer);
$hiddenTree = $namerHidden['Tree'];
$madeTaxes = makeStorageSubfolder($namerHidden, array(), 'Taxes');
$madeAgain = makeStorageSubfolder($namerHidden, array(), 'Taxes');
$hiddenDisk = namesIn($hiddenTree);
$hiddenIv = ivTextIn($hiddenTree);
$madeLong = makeStorageSubfolder($namerHidden, array(), str_repeat('l', 128));
$madeEdge = makeStorageSubfolder($namerHidden, array(), str_repeat('e', 127));
list ($hiddenListed, $hiddenEntries) = listStorageFolder($namerHidden, array());
check('a folder made in a space at the install level is kept under a sealed name, & its folder keeps the IV it is sealed under, which no listing shows',
  $hiddenReady === TRUE && $madeTaxes === 'made' && $madeAgain === 'exists' && in_array(storageIvName(), $hiddenDisk, TRUE) && !in_array('Taxes', $hiddenDisk, TRUE)
  && count(preg_grep('/^~[a-z2-7]{4}[a-z2-7]{52}$/', $hiddenDisk)) === 1 && preg_match('/\AIV [a-f0-9]{32}\n\z/', (string)$hiddenIv) === 1 && $hiddenListed === TRUE
  && namesOf($hiddenEntries) === array(str_repeat('e', 127), 'Taxes') && !diskHolds($hiddenTree, 'Taxes'), json_encode(array($hiddenDisk, $hiddenEntries)));
$edgeRenamed = renameStorageItem($namerHidden, array(), str_repeat('e', 127), 'Edge');
$edgeBack = renameStorageItem($namerHidden, array(), 'Edge', str_repeat('e', 127));
check('a new name of more than 127 bytes is refused there as name-long, & one of 127 is sealed in 236 letters, & is found again by its name', $madeLong === 'name-long' && $madeEdge === 'made'
  && strlen(basename(onDisk($hiddenTree.'/'.str_repeat('e', 127)))) === 236 && storageNameIsUsable(storageIvName()) === FALSE && $edgeRenamed === 'renamed' && $edgeBack === 'renamed',
  json_encode(array($madeLong, $edgeRenamed, $edgeBack)));
storageFile($LibraryLoc.'/Plainly/cccccccccccccccccc/Files/report.pdf', 'a report');
list ($plainlyReady, $namerPlainly) = storageSpace($storageSettings, 'Plainly', $namer);
list ($inOutcome, $inName) = copyStorageItem($storageSettings, $namer, $namerPlainly, array(), 'report.pdf', $namerHidden, array('Taxes'), 'keep');
list ($topOutcome, $topName) = copyStorageItem($storageSettings, $namer, $namerPlainly, array(), 'report.pdf', $namerHidden, array(), 'keep');
list ($twiceOutcome, $twiceName) = copyStorageItem($storageSettings, $namer, $namerPlainly, array(), 'report.pdf', $namerHidden, array(), 'keep');
$taxesDisk = basename(onDisk($hiddenTree.'/Taxes'));
$inTaxes = basename(onDisk($hiddenTree.'/Taxes/report.pdf'));
$atTop = basename(onDisk($hiddenTree.'/report.pdf'));
check('a copy into it is sealed under the IV of the folder it lands in, so one name is sealed two ways in two folders, & a name taken is given a number before it is sealed',
  $inOutcome === 'copied' && $topOutcome === 'copied' && $twiceOutcome === 'copied' && $twiceName === 'report (2).pdf' && sealedNameTag($inTaxes) !== '' && sealedNameTag($atTop) !== ''
  && $inTaxes !== $atTop && openStored($hiddenTree.'/Taxes/report.pdf') === 'a report' && openStored($hiddenTree.'/report (2).pdf') === 'a report'
  && namesOf(listStorageFolder($namerHidden, array('Taxes'))[1]) === array('report.pdf') && !diskHolds($hiddenTree, 'report'), json_encode(namesIn($hiddenTree)));
$renamedOutcome = renameStorageItem($namerHidden, array(), 'Taxes', '2026 Taxes');
$renamedDisk = basename(onDisk($hiddenTree.'/2026 Taxes'));
$caseOutcome = renameStorageItem($namerHidden, array(), 'report.pdf', 'Report.pdf');
$takenOutcome = renameStorageItem($namerHidden, array(), 'Report.pdf', 'report (2).pdf');
$longRename = renameStorageItem($namerHidden, array(), 'Report.pdf', str_repeat('r', 128));
check('a rename seals the new name under the same IV in one rename, a name that differs by case is a name of its own, & a name taken is refused',
  $renamedOutcome === 'renamed' && $renamedDisk !== $taxesDisk && sealedNameTag($renamedDisk) !== '' && !file_exists($hiddenTree.'/'.$taxesDisk) && ivTextIn($hiddenTree.'/'.$renamedDisk) !== NULL
  && $caseOutcome === 'renamed' && $takenOutcome === 'exists' && $longRename === 'name-long' && openStored($hiddenTree.'/2026 Taxes/report.pdf') === 'a report'
  && namesOf(listStorageFolder($namerHidden, array())[1]) === array('2026 Taxes', str_repeat('e', 127), 'report (2).pdf', 'Report.pdf'), $renamedOutcome.' '.$caseOutcome.' '.$takenOutcome);
$movedOutcome = moveStorageItem($namerHidden, array(), 'Report.pdf', array('2026 Taxes', str_repeat('e', 127)));
$renamedBack = renameStorageItem($namerHidden, array(), 'report (2).pdf', 'report.pdf');
$movedTaken = moveStorageItem($namerHidden, array(), 'report.pdf', array('2026 Taxes'));
$movedInto = moveStorageItem($namerHidden, array(), 'Report.pdf', array('2026 Taxes'));
check('a move seals its name again under the IV of the folder it goes to, & a name taken there is refused, so nothing is replaced', $movedOutcome === 'missing' && $renamedBack === 'renamed'
  && $movedTaken === 'exists' && $movedInto === 'moved' && shownNamesIn($hiddenTree.'/2026 Taxes') === array('Report.pdf', 'report.pdf')
  && basename(onDisk($hiddenTree.'/2026 Taxes/Report.pdf')) !== $atTop && openStored($hiddenTree.'/2026 Taxes/Report.pdf') === 'a report'
  && namesOf(listStorageFolder($namerHidden, array())[1]) === array('2026 Taxes', str_repeat('e', 127), 'report.pdf'), $movedOutcome.' '.$renamedBack.' '.$movedTaken.' '.$movedInto);
list ($searchedWhole, $searchFound, $searchMore) = searchStorageSpace($namerHidden, 'REPORT');
list ($searchedNone, $searchNone) = searchStorageSpace($namerHidden, '~');
check('a search finds a name as its user sees it, without regard to case, & names the folder it is in, & never finds what a name is on the disk', $searchedWhole === TRUE && $searchMore === FALSE
  && count($searchFound) === 3 && in_array(array('report.pdf', '2026 Taxes'), array_map(function ($found) { return array($found['Name'], $found['Folder']); }, $searchFound), TRUE)
  && $searchedNone === TRUE && $searchNone === array(), json_encode($searchFound));

// The trash keeps a name as it was on the disk, with the IVs it was sealed under, & shows & puts it back as its user gave it.
list ($binned, $binnedJudged) = trashStorageItem($namerHidden, array('2026 Taxes'), 'Report.pdf');
list ($hiddenTrashListed, $hiddenTrash) = listStorageTrash($namerHidden);
$binnedId = (string)field($hiddenTrash[0], 'Id');
$binnedRecord = (string)file_get_contents($namerHidden['Trash'].'/'.$binnedId.'/Record.json');
$binnedFields = json_decode($binnedRecord, TRUE);
check('what is deleted keeps its names on the disk & their IVs in its record, which holds no name a user gave, & the trash lists it as they gave it',
  $binned === 'trashed' && $hiddenTrashListed === TRUE && field($hiddenTrash[0], 'Name') === 'Report.pdf' && field($hiddenTrash[0], 'Folder') === '2026 Taxes' && field($hiddenTrash[0], 'Sealed') === FALSE
  && strpos($binnedRecord, 'Report') === FALSE && strpos($binnedRecord, 'Taxes') === FALSE && count((array)field($binnedFields, 'Ivs')) === 2
  && field($binnedFields, 'Ivs')[0] === substr((string)ivTextIn($hiddenTree), 3, 32), $binnedRecord);
$hiddenTreeIv = ivTextIn($hiddenTree);
list ($restored, $restoredName, $restoredFolder) = restoreStorageItem($namerHidden, $binnedId);
list ($binnedAgain) = trashStorageItem($namerHidden, array('2026 Taxes'), 'Report.pdf');
$secondId = (string)field(listStorageTrash($namerHidden)[1][0], 'Id');
list ($binnedFolder) = trashStorageItem($namerHidden, array(), '2026 Taxes');
list ($restoredTop, $restoredTopName, $restoredTopFolder) = restoreStorageItem($namerHidden, $secondId);
check('it goes back sealed under the IV of the folder it goes to, & to the top of the space where its folder is gone, never under an IV it was not sealed under',
  $restored === 'restored' && $restoredName === 'Report.pdf' && $restoredFolder === '2026 Taxes' && $binnedAgain === 'trashed' && $binnedFolder === 'trashed' && $restoredTop === 'restored'
  && $restoredTopName === 'Report.pdf' && $restoredTopFolder === '' && openStored($hiddenTree.'/Report.pdf') === 'a report' && sealedNameTag(basename(onDisk($hiddenTree.'/Report.pdf'))) !== ''
  && ivTextIn($hiddenTree) === $hiddenTreeIv, json_encode(array($restored, $restoredTop, namesIn($hiddenTree))));
list ($folderBack, $folderBackName) = restoreStorageItem($namerHidden, (string)field(listStorageTrash($namerHidden)[1][0], 'Id'));
check('a folder put back keeps the names in it, because its IV goes with it', $folderBack === 'restored' && $folderBackName === '2026 Taxes'
  && openStored($hiddenTree.'/2026 Taxes/report.pdf') === 'a report' && namesOf(listStorageFolder($namerHidden, array('2026 Taxes'))[1]) === array('report.pdf'), $folderBack);

// An IV that is damaged, or was never whole, is made anew, & one that is whole is never replaced.
$damagedFolder = makeFolder($base.'/ivs/damaged', 0700);
writeScratchFile($damagedFolder.'/'.storageIvName(), 'not an IV at all, & long enough to be one', 0600);
$TestLog = array();
list ($damagedReady, $damagedIv) = storageFolderIv($namerHidden, $damagedFolder);
$partialFolder = makeFolder($base.'/ivs/partial', 0700);
writeScratchFile($partialFolder.'/'.storageIvName(), 'IV 0123', 0600);
list ($partialReady) = storageFolderIv($namerHidden, $partialFolder);
$unendedFolder = makeFolder($base.'/ivs/unended', 0700);
writeScratchFile($unendedFolder.'/'.storageIvName(), 'IV '.str_repeat('ab', 16), 0600);
list ($unendedReady) = storageFolderIv($namerHidden, $unendedFolder);
touch($partialFolder.'/'.storageIvName(), time() - 600);
list ($staleReady, $staleIv) = storageFolderIv($namerHidden, $partialFolder);
$keptText = (string)ivTextIn($damagedFolder);
list ($keptReady, $keptIv) = storageFolderIv($namerHidden, $damagedFolder);
check('an IV that holds something else is made anew, one not yet whole is left for a minute, then made anew, each a warning, & a whole one is never replaced',
  $damagedReady === TRUE && strlen($damagedIv) === 16 && $partialReady === FALSE && $unendedReady === FALSE && $staleReady === TRUE && strlen($staleIv) === 16 && $keptReady === TRUE && $keptIv === $damagedIv
  && (string)ivTextIn($damagedFolder) === $keptText && logHolds('is damaged, so a new one was made, & a name sealed under it before cannot be opened again') && logHolds('was never whole, so a new one was made'),
  implode("\n", $TestLog));

// At the user level a name is sealed with its user's key, & one a key of theirs that is locked sealed is shown as it is on the disk.
list ($kinReady, $namerKin) = storageSpace($storageSettings, 'Kin', $namer);
$kinTree = $namerKin['Tree'];
$kinFolder = makeStorageSubfolder($namerKin, array(), 'Letters');
$kinTag = sealedNameTag(basename(onDisk($kinTree.'/Letters')));
if (!recordStorageKeyId($namerKin['SpaceKeyRecord'], $namerOldId)) testStop('The space could not record the key its names need.');
list ($oldNameKeyMade, $oldNameKey) = makeNameKey($namerOldKey, $namerOldId);
list ($kinIvReady, $kinIv) = storageFolderIv($namerKin, $kinTree);
$lockedName = sealName($oldNameKey, $kinIv, 'sealed before the reset.txt');
storeEncrypted($kinTree.'/'.$lockedName, 'sealed before a reset locked its key', $namerOldKey);
$namerKin = fresh($namerKin);
list ($kinListed, $kinEntries) = listStorageFolder($namerKin, array());
list ($lockedSearched, $lockedFound) = searchStorageSpace($namerKin, substr($lockedName, 0, 6));
$lockedEntry = array();
foreach ($kinEntries as $kinEntry) if (field($kinEntry, 'Name') === $lockedName) $lockedEntry = $kinEntry;
$lockedMove = moveStorageItem($namerKin, array(), $lockedName, array('Letters'));
list ($lockedCopy) = copyStorageItem($storageSettings, $namer, $namerKin, array(), $lockedName, $namerPlainly, array(), 'keep');
list ($lockedBinned) = trashStorageItem($namerKin, array(), $lockedName);
list ($lockedRestore) = restoreStorageItem($namerKin, (string)field(listStorageTrash($namerKin)[1][0], 'Id'));
check('at the user level a name is sealed with its user\'s key, & one a locked key sealed is listed as it is on the disk, Sealed & Locked, & is never moved, copied or put back',
  $kinReady === TRUE && $kinFolder === 'made' && $kinTag === nameKeyTag($namerId) && $kinListed === TRUE && field($lockedEntry, 'Sealed') === TRUE && field($lockedEntry, 'Locked') === TRUE
  && $lockedMove === 'locked' && $lockedCopy === 'locked' && $lockedBinned === 'trashed' && $lockedRestore === 'locked' && field(listStorageTrash($namerKin)[1][0], 'Sealed') === TRUE
  && $lockedSearched === TRUE && $lockedFound === array(), json_encode(array($kinEntries, $lockedMove, $lockedCopy, $lockedBinned, $lockedRestore, $lockedFound)));
$TestSessionKeys = array($namerId => $namerKey, $namerOldId => $namerOldKey);
$namerUnlocked = array_merge($namer, array('LockedKeys' => array()));
list ($unlockedReady, $namerKinOpen) = storageSpace($storageSettings, 'Kin', $namerUnlocked);
list ($openRestore, $openRestoreName) = restoreStorageItem($namerKinOpen, (string)field(listStorageTrash($namerKinOpen)[1][0], 'Id'));
check('& once the key is unlocked, it is put back as its user named it, sealed with their newest key, which seals no less than the one that sealed it before',
  $openRestore === 'restored' && $openRestoreName === 'sealed before the reset.txt' && sealedNameTag(basename(onDisk($kinTree.'/sealed before the reset.txt'))) === nameKeyTag($namerId), $openRestore);
$TestSessionKeys = array($namerId => $namerKey);

// The walk seals what another program left plain, folders, files, what the trash holds & its records, & leaves a long name plain.
storageFile($hiddenTree.'/Dropped/inside.txt', 'put here by another program');
storageFile($hiddenTree.'/'.str_repeat('x', 130), 'a name too long to seal');
storageFile($namerHidden['Trash'].'/20260101000000-0123456789abcdef/Item/kept in the bin.txt', 'in a folder in the trash');
writeScratchFile($namerHidden['Trash'].'/20260101000000-0123456789abcdef/Record.json', json_encode(array('Name' => 'Old Bin', 'Folder' => array('Where It Was'), 'Kind' => 'folder', 'Deleted' => time())), 0600);
$TestLog = array();
$hiddenReplies = convertUntilDone($storageSettings, $namerHidden);
$walkedRecord = (string)file_get_contents($namerHidden['Trash'].'/20260101000000-0123456789abcdef/Record.json');
$walkedTrash = listStorageTrash($namerHidden)[1];
$oldBin = array();
foreach ($walkedTrash as $walkedEntry) if (field($walkedEntry, 'Id') === '20260101000000-0123456789abcdef') $oldBin = $walkedEntry;
check('the walk seals every name another program left plain, in folders, inside what the trash holds & in its records, & the trash still lists each as it was',
  field($hiddenReplies[0], 'More') === FALSE && !diskHolds($hiddenTree, 'Dropped') && !diskHolds($hiddenTree, 'inside') && openStored($hiddenTree.'/Dropped/inside.txt') === 'put here by another program'
  && !diskHolds($namerHidden['Trash'], 'kept in the bin') && strpos($walkedRecord, 'Old Bin') === FALSE && strpos($walkedRecord, 'Where It Was') === FALSE && field($oldBin, 'Name') === 'Old Bin'
  && field($oldBin, 'Folder') === 'Where It Was' && field(conversionOnDisk($namerHidden), 'Sealed') === TRUE, $walkedRecord.' '.json_encode($walkedTrash));
check('& a name of more than 127 bytes is left as it is, which is a warning, & does not keep the space from being recorded as converted', is_file($hiddenTree.'/'.str_repeat('x', 130))
  && logHolds('WARNING!!! A name of more than 127 bytes in the library Hidden, in '.$hiddenTree.', was kept as it is, because a name that long is never sealed.')
  && field(conversionOnDisk($namerHidden), 'Done') === TRUE, implode("\n", $TestLog));
storeEncrypted($hiddenTree.'/also dropped.txt', 'dropped after the walk, & encrypted as an upload is', $testDataKey);
$TestLog = array();
$hiddenAccount = $namer;
$hiddenFoundList = listAs($storageSettings, 'Hidden', '', $hiddenAccount);
check('a listing that finds a name its walk would seal lets the record go, & says so', field($hiddenFoundList, 'Convert') === TRUE && namesWarnings() === 1 && foundWarnings() === 0
  && conversionOnDisk($namerHidden) === NULL, json_encode($hiddenFoundList).' '.implode("\n", $TestLog));
convertUntilDone($storageSettings, $namerHidden);

// A space lowered to none still opens every name it sealed, keeps new names as they are given, & never keeps a sealed one less sealed.
list ($loweredReady, $namerLowered) = storageSpace($storageSettings, 'Lowered', $namer);
$loweredLevel = chooseStorageLevel($storageSettings, $namerLowered, 'install');
list ($loweredReady, $namerLowered) = storageSpace($storageSettings, 'Lowered', $namer);
$loweredFolder = makeStorageSubfolder($namerLowered, array(), 'Sealed Before');
$plainBefore = makeStorageSubfolder($namerLowered, array(), 'Plain After');
chooseStorageLevel($storageSettings, $namerLowered, 'none');
list ($noneReady, $namerNone) = storageSpace($storageSettings, 'Lowered', $namer);
$noneFolder = makeStorageSubfolder($namerNone, array(), 'Plain After Too');
$noneMove = moveStorageItem($namerNone, array(), 'Sealed Before', array('Plain After'));
check('a space lowered to none still lists the names it sealed, keeps a new name as it is given, & seals a sealed name it moves again with the key that sealed it',
  $loweredFolder === 'made' && $noneReady === TRUE && field($namerNone, 'Level') === 'none' && $noneFolder === 'made' && is_dir($LibraryLoc.'/Lowered/cccccccccccccccccc/Files/Plain After Too')
  && $noneMove === 'moved' && sealedNameTag(basename(onDisk($LibraryLoc.'/Lowered/cccccccccccccccccc/Files/Plain After/Sealed Before'))) === nameKeyTag($testKeyId)
  && namesOf(listStorageFolder($namerNone, array())[1]) === array('Plain After', 'Plain After Too'), json_encode(namesIn($LibraryLoc.'/Lowered/cccccccccccccccccc/Files')));

// A copy keeps each name as the space it goes to keeps one, & never copies an IV.
list ($outOfHidden, $outName) = copyStorageItem($storageSettings, $namer, $namerHidden, array(), '2026 Taxes', $namerPlainly, array(), 'keep');
list ($commonReady, $namerCommon) = storageSpace($storageSettings, 'Common', $namer);
list ($intoCommon, $commonName) = copyStorageItem($storageSettings, $namer, $namerHidden, array(), '2026 Taxes', $namerCommon, array(), 'keep');
check('a folder copied out to a space at none keeps every name as its user gave it, & copied into another that seals names, seals each anew under IVs of its own',
  $outOfHidden === 'copied' && in_array('report.pdf', namesIn($LibraryLoc.'/Plainly/cccccccccccccccccc/Files/2026 Taxes'), TRUE) && ivTextIn($LibraryLoc.'/Plainly/cccccccccccccccccc/Files/2026 Taxes') === NULL
  && $intoCommon === 'copied' && !diskHolds($namerCommon['Tree'], 'Taxes') && openStored($namerCommon['Tree'].'/2026 Taxes/report.pdf') === 'a report'
  && ivTextIn(onDisk($namerCommon['Tree'].'/2026 Taxes')) !== ivTextIn(onDisk($hiddenTree.'/2026 Taxes')), json_encode(namesIn($namerCommon['Tree'])));

// --storage --encrypt seals every name with the data key, & leaves a name a user's key sealed as it is.
storageFile($namerCommon['Tree'].'/Team Notes/plan.txt', 'a shared plan');
storageFile($kinTree.'/Kin Drop/kin.txt', 'dropped in a space at the user level');
list ($nameRunStatus, $nameRunSaid) = encryptLibraries('');
check('--storage --encrypt seals each plain name with the data key, in a shared library & at the user level, & keeps a name a user\'s key sealed', $nameRunStatus === 0
  && !diskHolds($namerCommon['Tree'], 'Team Notes') && openStored($namerCommon['Tree'].'/Team Notes/plan.txt') === 'a shared plan' && is_dir($namerCommon['Tree'].'/.testapp')
  && sealedNameTag(basename(onDisk($kinTree.'/Kin Drop'))) === nameKeyTag($testKeyId) && sealedNameTag(basename(onDisk($kinTree.'/Letters'))) === nameKeyTag($namerId), $nameRunSaid);
$namerKin = fresh($namerKin);
$kinDropMoved = moveStorageItem($namerKin, array(), 'Kin Drop', array('Letters'));
$kinDropTag = sealedNameTag(basename(onDisk($kinTree.'/Letters/Kin Drop')));
$kinDropBack = moveStorageItem($namerKin, array('Letters'), 'Kin Drop', array());
check('a name the data key sealed, moved in a space at the user level, is sealed again with its user\'s key, which outranks the data key, & never less', $kinDropMoved === 'moved'
  && $kinDropTag === nameKeyTag($namerId) && $kinDropBack === 'moved' && sealedNameTag(basename(onDisk($kinTree.'/Kin Drop'))) === nameKeyTag($namerId), json_encode(array($kinDropMoved, $kinDropTag, $kinDropBack)));
$kinReplies = convertUntilDone($storageSettings, $namerKin);
check('& a user\'s page seals again with their key each name the data key sealed in their space at the user level', field($kinReplies[0], 'More') === FALSE
  && sealedNameTag(basename(onDisk($kinTree.'/Kin Drop'))) === nameKeyTag($namerId) && sealedNameTag(basename(onDisk($kinTree.'/Kin Drop/kin.txt'))) === nameKeyTag($namerId), json_encode($kinReplies));

// Rules for organizing files keep their folder as its names on the disk, & put a file where the first that matches it says.
testRequest(array('StorageRuleKind' => 'documents', 'StorageDestinationLibrary' => 'Hidden', 'StorageDestinationFolder' => '2026 Taxes'));
list ($addedReply) = answerStorageAction($storageSettings, 'rule-add', $namer);
testRequest(array('StorageRuleKind' => 'extensions', 'StorageRuleExtensions' => 'jpg-heic', 'StorageDestinationLibrary' => 'Plainly', 'StorageDestinationFolder' => 'Photos'));
list ($missingRule) = answerStorageAction($storageSettings, 'rule-add', $namer);
makeStorageSubfolder($namerPlainly, array(), 'Photos');
list ($photoRule) = answerStorageAction($storageSettings, 'rule-add', $namer);
testRequest(array('StorageSmartUpload' => 'on'));
list ($smartReply) = answerStorageAction($storageSettings, 'smart-upload', $namer);
$rulesText = (string)file_get_contents($UserLoc.'/cccccccccccccccccc/Organize');
testRequest(array());
check('a rule names a kind or extensions, a library & a folder that must be there, which it keeps as its names on the disk, & the rules come back as their user named them',
  field($addedReply, 'Outcome') === 'rule-added' && field($missingRule, 'Outcome') === 'missing' && field($photoRule, 'Outcome') === 'rule-added' && field($smartReply, 'Outcome') === 'smart-upload-set'
  && field($smartReply, 'SmartUpload') === TRUE && count(field($smartReply, 'Rules')) === 2 && field(field($smartReply, 'Rules')[0], 'Folder') === '2026 Taxes'
  && field(field($smartReply, 'Rules')[1], 'Extensions') === array('jpg', 'heic') && field(field($smartReply, 'Rules')[0], 'Usable') === TRUE && strpos($rulesText, 'Taxes') === FALSE
  && strpos($rulesText, 'Photos') !== FALSE, json_encode(array($addedReply, $missingRule, $smartReply)).' '.$rulesText);
check('the first rule that matches a file says where it goes, by its kind or its extensions, without regard to case', storageRuleFor(readStorageRules($storageSettings, $namer)[1], 'a.PDF') === 0
  && storageRuleFor(readStorageRules($storageSettings, $namer)[1], 'b.heic') === 1 && storageRuleFor(readStorageRules($storageSettings, $namer)[1], 'c.zip') === -1
  && storageRuleFor(readStorageRules($storageSettings, $namer)[1], 'pdf') === -1 && storageRuleFor(readStorageRules($storageSettings, $namer)[1], 'd.') === -1
  && storageRuleFor(array(array('Kind' => 'extensions', 'Extensions' => array('pdf')), array('Kind' => 'documents')), 'e.pdf') === 0
  && storageRuleFor(array(array('Kind' => 'audio'), array('Kind' => 'documents'), array('Kind' => 'extensions', 'Extensions' => array('pdf'))), 'f.pdf') === 1);
storageFile($LibraryLoc.'/Plainly/cccccccccccccccccc/Files/statement.pdf', 'a statement');
storageFile($LibraryLoc.'/Plainly/cccccccccccccccccc/Files/beach.JPG', 'a beach');
storageFile($LibraryLoc.'/Plainly/cccccccccccccccccc/Files/song.mp3', 'a song');
list ($namerPlainly) = array(storageSpace($storageSettings, 'Plainly', $namer)[1]);
list ($organizedAcross, $acrossLibrary, $acrossFolder) = organizeStorageItem($storageSettings, $namer, $namerPlainly, array(), 'statement.pdf');
list ($organizedWithin, $withinLibrary, $withinFolder) = organizeStorageItem($storageSettings, $namer, $namerPlainly, array(), 'beach.JPG');
list ($organizedAgain) = organizeStorageItem($storageSettings, $namer, $namerPlainly, array('Photos'), 'beach.JPG');
list ($organizedNone) = organizeStorageItem($storageSettings, $namer, $namerPlainly, array(), 'song.mp3');
list ($organizedFolder) = organizeStorageItem($storageSettings, $namer, $namerPlainly, array(), 'Photos');
check('a file is moved within its library, & copied to another & moved to its own trash, where its rule says, & one no rule matches, or a folder, is left where it is',
  $organizedAcross === 'organized' && $acrossLibrary === 'Hidden' && $acrossFolder === '2026 Taxes' && openStored($hiddenTree.'/2026 Taxes/statement.pdf') === 'a statement'
  && !file_exists($LibraryLoc.'/Plainly/cccccccccccccccccc/Files/statement.pdf') && field(listStorageTrash($namerPlainly)[1][0], 'Name') === 'statement.pdf'
  && $organizedWithin === 'organized' && $withinFolder === 'Photos' && is_file($LibraryLoc.'/Plainly/cccccccccccccccccc/Files/Photos/beach.JPG') && $organizedAgain === 'placed'
  && $organizedNone === 'no-rule' && $organizedFolder === 'no-rule', json_encode(array($organizedAcross, $organizedWithin, $organizedAgain, $organizedNone, $organizedFolder)));
renameStorageItem(storageSpace($storageSettings, 'Hidden', $namer)[1], array(), '2026 Taxes', 'Taxes Moved');
list ($movedRuleOutcome) = organizeStorageItem($storageSettings, $namer, $namerPlainly, array(), 'song.mp3');
storageFile($LibraryLoc.'/Plainly/cccccccccccccccccc/Files/form.pdf', 'a form');
list ($goneRuleOutcome) = organizeStorageItem($storageSettings, $namer, $namerPlainly, array(), 'form.pdf');
testRequest(array('StorageRuleIndex' => '0'));
list ($removedReply) = answerStorageAction($storageSettings, 'rule-remove', $namer);
testRequest(array('StorageRuleIndex' => '9'));
list ($removedNone) = answerStorageAction($storageSettings, 'rule-remove', $namer);
testRequest(array());
check('a rule whose folder is gone is answered rule-missing & is listed as not usable, & a rule is taken away by its place', $goneRuleOutcome === 'rule-missing' && $movedRuleOutcome === 'no-rule'
  && field($removedReply, 'Outcome') === 'rule-removed' && count(field($removedReply, 'Rules')) === 1 && field($removedNone, 'Outcome') === 'missing', json_encode(array($goneRuleOutcome, $removedReply)));
$keptRules = readStorageRules($storageSettings, $namer);
writeStorageRules($storageSettings, $namer, array_fill(0, 32, array('Kind' => 'audio', 'Extensions' => array(), 'Library' => 'Plainly', 'Folder' => array())), FALSE);
testRequest(array('StorageRuleKind' => 'video', 'StorageDestinationLibrary' => 'Plainly', 'StorageDestinationFolder' => ''));
list ($fullReply) = answerStorageAction($storageSettings, 'rule-add', $namer);
testRequest(array());
writeStorageRules($storageSettings, $namer, $keptRules[1], $keptRules[2]);
check('thirty two rules are as many as an account keeps, & one more is answered rules-full', field($fullReply, 'Outcome') === 'rules-full' && count(field($fullReply, 'Rules')) === 32,
  json_encode(field($fullReply, 'Outcome')));
writeScratchFile($UserLoc.'/cccccccccccccccccc/Organize', '{"Rules":[{"Kind":"nothing"}],"SmartUpload":true}', 0600);
$TestLog = array();
list ($badRulesRead, $badRules) = readStorageRules($storageSettings, $namer);
check('rules that are not whole are never used, & are a warning', $badRulesRead === FALSE && $badRules === array() && logHolds('organizes files by, at '.$UserLoc.'/cccccccccccccccccc/Organize, cannot be read'),
  implode("\n", $TestLog));
check('a query, a rule\'s kind, its extensions, its place & on or off are each read whole or not at all', storageInput('StorageQuery', 'query') === array('', FALSE)
  && (testRequest(array('StorageQuery' => '  tax  ', 'StorageRuleKind' => 'audio', 'StorageRuleExtensions' => 'pdf-PDF', 'StorageRuleIndex' => '32', 'StorageSmartUpload' => 'yes')) === TRUE)
  && storageInput('StorageQuery', 'query') === array('tax', TRUE) && storageInput('StorageRuleKind', 'rule-kind') === array('audio', TRUE)
  && storageInput('StorageRuleExtensions', 'extensions') === array('', FALSE) && storageInput('StorageRuleIndex', 'index') === array('', FALSE) && storageInput('StorageSmartUpload', 'switch') === array('', FALSE)
  && (testRequest(array('StorageQuery' => 'a/b', 'StorageRuleExtensions' => 'pdf-epub-pdf', 'StorageRuleIndex' => '31', 'StorageSmartUpload' => 'off')) === TRUE)
  && storageInput('StorageQuery', 'query') === array('', FALSE) && storageInput('StorageRuleExtensions', 'extensions') === array(array('pdf', 'epub'), TRUE)
  && storageInput('StorageRuleIndex', 'index') === array('31', TRUE) && storageInput('StorageSmartUpload', 'switch') === array('off', TRUE));
// A space whose names the data key sealed cannot find one while the data key is missing, so it is unavailable, as its files are.
$keyAside = $keyFile.'.aside';
if (!rename($keyFile, $keyAside)) testStop('The data key could not be set aside.');
$TestLog = array();
list ($keylessReady, $keylessSpace, $keylessFinding) = storageSpace($storageSettings, 'Hidden', $namer);
list ($plainlyStillReady) = storageSpace($storageSettings, 'Plainly', $namer);
if (!rename($keyAside, $keyFile)) testStop('The data key could not be put back.');
check('a space whose names the data key seals is unavailable while the data key is missing, which is error 53001, & a space at none is not', $keylessReady === FALSE
  && $keylessFinding === 'unavailable' && (array)($keylessSpace['Names']['Keys'] ?? array()) === array() && logHolds('ERROR!!! 53001, The data key is') && $plainlyStillReady === TRUE, implode("\n", $TestLog));
// -v says a library's names are kept as they are where PHP's sodium extension cannot seal them, & does not fail it.
liftFunctionsInto('plainnames', $storageCoreFile, array('describeStorageLibrary'), array());
standInFor('plainnames', array('nameSealingIsAvailable'));
setHooks(array('nameSealingIsAvailable' => function ($arguments) { return array('answer', FALSE); }));
$plainNamesRow = plainnames\describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Hidden'], -1, -1, TRUE);
setHooks(array());
check('-v says the names of a library above none are kept as they are where sodium cannot seal them, & does not fail it',
  strpos($plainNamesRow, 'OK, personal, encrypted, its names kept as they are, because PHP\'s sodium extension cannot seal them, ') === 0, $plainNamesRow);
testRequest(array());
$TestSessionKeys = array();
$TestSessionFolder = '';


// Part 18. Compression, from v5.1.7. A library whose Compression is on has each file written to a space of it above none compressed
// as it is encrypted, & one whose Compression is offered lets each user choose for their own space. A file whose name says it is compressed
// already is never tried, what a space holds already is kept as it is, & a compressed file this PHP cannot read is error 53008.

// Says which version of the format a stored file is written at, 1 or 2, or 0 where it is in neither, as its header's ninth byte says.
function versionOf($plainPath) {
  clearstatcache();
  $diskPath = onDisk($plainPath);
  $headerBytes = (is_file($diskPath) && !is_link($diskPath)) ? (string)file_get_contents($diskPath, FALSE, NULL, 0, 9) : '';
  return (strlen($headerBytes) === 9 && substr($headerBytes, 0, 8) === 'HRPCRYPT') ? ord($headerBytes[8]) : 0; }

// Text that compresses, of the length given.
function squeezable($byteCount) {
  return substr(str_repeat('A line that says the same thing again, as a log does. ', intdiv($byteCount, 50) + 1), 0, $byteCount); }

$zipLibraries = array('Squeezed' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'Compression' => 'on'),
  'Choosy' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user', 'Compression' => 'offered'), 'Loose' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install'),
  'Bare' => array('Kind' => 'personal', 'Location' => ''), 'Team' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone', 'Encryption' => 'install', 'Compression' => 'on'),
  'Raisable' => array('Kind' => 'personal', 'Location' => '', 'EncryptionUpTo' => 'install', 'Compression' => 'offered'),
  'RaisableOn' => array('Kind' => 'personal', 'Location' => '', 'EncryptionUpTo' => 'install', 'Compression' => 'on'),
  'WrongWord' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'Compression' => 'yes'),
  'SharedOffer' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'admins', 'Encryption' => 'install', 'Compression' => 'offered'),
  'PlainOn' => array('Kind' => 'personal', 'Location' => '', 'Compression' => 'on'), 'Unset' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'Compression' => 'off'));
$storageSettings = testSettings(array('TestLibraries' => $zipLibraries));
$zipCompression = array();
foreach ($storageSettings['Libraries'] as $zipName => $zipRecord) $zipCompression[$zipName] = (string)field($zipRecord, 'Compression');
check('a library\'s Compression is off, on or offered, offered by a personal library alone, & only where its files are encrypted, & one that cannot be used compresses nothing & is a warning',
  $zipCompression === array('Squeezed' => 'on', 'Choosy' => 'offered', 'Loose' => 'off', 'Bare' => 'off', 'Team' => 'on', 'Raisable' => 'offered', 'RaisableOn' => 'on', 'WrongWord' => 'off', 'SharedOffer' => 'off',
  'PlainOn' => 'off', 'Unset' => 'off') && count($storageSettings['Refused']) === 0
  && logHolds('WARNING!!! Nothing written to the library WrongWord is compressed, because its Compression is not off, on or offered.')
  && logHolds('WARNING!!! Nothing written to the library SharedOffer is compressed, because its Compression is offered, which only a personal library may be.')
  && logHolds('WARNING!!! Nothing written to the library PlainOn is compressed, because it keeps no file encrypted, & a file is compressed only as it is encrypted.')
  && count(preg_grep('/ is compressed, because /', $TestLog)) === 3 && field($storageSettings['Libraries']['Unset'], 'CompressionProblem') === '', json_encode(array($zipCompression, $TestLog)));
list ($zipUserMade, $zipUserKey, $zipUserId) = makeUserKey();
$zipper = array('Name' => 'zipper-record', 'Username' => 'zipper', 'Role' => 'user', 'Folder' => 'dddddddddddddddddd', 'KeyIds' => array($zipUserId), 'LockedKeys' => array(), 'KeysWereRead' => TRUE,
  'HasRecoveryKey' => TRUE);
$TestSessionKeys = array($zipUserId => $zipUserKey);
$TestSessionFolder = 'dddddddddddddddddd';
list ($squeezedReady, $zipSqueezed) = storageSpace($storageSettings, 'Squeezed', $zipper);
list ($choosyReady, $zipChoosy) = storageSpace($storageSettings, 'Choosy', $zipper);
list ($looseReady, $zipLoose) = storageSpace($storageSettings, 'Loose', $zipper);
list ($bareReady, $zipBare) = storageSpace($storageSettings, 'Bare', $zipper);
list ($teamReady, $zipTeam) = storageSpace($storageSettings, 'Team', $zipper);
list ($raisableReady, $zipRaisable) = storageSpace($storageSettings, 'Raisable', $zipper);
list ($raisableOnReady, $zipRaisableOn) = storageSpace($storageSettings, 'RaisableOn', $zipper);
list ($squeezedMay, $squeezedEncryption) = storageWriteEncryption($zipSqueezed);
list ($looseMay, $looseEncryption) = storageWriteEncryption($zipLoose);
check('what is written to a space is compressed where its library\'s Compression is on & it is above none, or offered & its user chose it, & never at none',
  $squeezedReady === TRUE && $choosyReady === TRUE && $teamReady === TRUE && $raisableReady === TRUE && field($zipSqueezed, 'Compresses') === TRUE && field($zipChoosy, 'Compresses') === FALSE
  && field($zipLoose, 'Compresses') === FALSE && field($zipBare, 'Compresses') === FALSE && field($zipTeam, 'Compresses') === TRUE && field($zipRaisable, 'Compresses') === FALSE
  && $raisableOnReady === TRUE && field($zipRaisableOn, 'Level') === 'none' && field($zipRaisableOn, 'Compresses') === FALSE
  && $squeezedMay === TRUE && field($squeezedEncryption, 'Compresses') === TRUE && $looseMay === TRUE && !isset($looseEncryption['Compresses']));
$zipUploadText = squeezable(300000);
$zipUploadPath = writeScratchFile($base.'/zip-upload', $zipUploadText, 0600);
$zipIncoming = incomingStoragePath($zipSqueezed['Incoming']);
$zipUploaded = encryptStorageUpload($zipUploadPath, $zipIncoming, $squeezedEncryption);
$plainUploadPath = writeScratchFile($base.'/plain-upload', $zipUploadText, 0600);
$plainIncoming = incomingStoragePath($zipLoose['Incoming']);
$plainUploaded = encryptStorageUpload($plainUploadPath, $plainIncoming, $looseEncryption);
check('an upload to a space that compresses is compressed as it is encrypted, from where PHP kept it, which is taken away, & one to a space that does not is written as it always was',
  $zipUploaded === TRUE && versionOf($zipIncoming) === 2 && filesize($zipIncoming) < intdiv(encryptedFileBytes(300000), 10) && openStored($zipIncoming) === $zipUploadText && !file_exists($zipUploadPath)
  && $plainUploaded === TRUE && versionOf($plainIncoming) === 1 && filesize($plainIncoming) === encryptedFileBytes(300000) && openStored($plainIncoming) === $zipUploadText);
setAside($zipIncoming);
setAside($plainIncoming);
check('a name says a file is compressed already where it ends in a picture\'s, a sound\'s, a film\'s, an archive\'s or a compressed document\'s extension, whatever its case',
  storageCompressionSkips('photo.JPG') === TRUE && storageCompressionSkips('song.mp3') === TRUE && storageCompressionSkips('backup.tar.gz') === TRUE && storageCompressionSkips('book.epub') === TRUE
  && storageCompressionSkips('letter.docx') === TRUE && storageCompressionSkips('notes.txt') === FALSE && storageCompressionSkips('jpg') === FALSE && storageCompressionSkips('xjpg') === FALSE
  && storageCompressionSkips('Azip') === FALSE && storageCompressionSkips('archive.zip.txt') === FALSE
  && storageCompressionSkips('') === FALSE && storageCompressionSkips(NULL) === FALSE);
$bareTree = $zipBare['Tree'];
$squeezedTree = $zipSqueezed['Tree'];
$notesText = squeezable(200000);
storageFile($bareTree.'/notes.txt', $notesText);
storageFile($bareTree.'/photo.jpg', $notesText);
storageFile($bareTree.'/Docs/a.txt', squeezable(70000));
storageFile($bareTree.'/Docs/b.zip', squeezable(70000));
list ($notesOutcome) = copyStorageItem($storageSettings, $zipper, $zipBare, array(), 'notes.txt', $zipSqueezed, array(), 'keep');
list ($photoOutcome) = copyStorageItem($storageSettings, $zipper, $zipBare, array(), 'photo.jpg', $zipSqueezed, array(), 'keep');
list ($docsOutcome) = copyStorageItem($storageSettings, $zipper, $zipBare, array(), 'Docs', $zipSqueezed, array(), 'keep');
check('a copy into a space that compresses is compressed as it is encrypted, file by file in a folder, but a file whose name says it is compressed already, which is never tried',
  $notesOutcome === 'copied' && $photoOutcome === 'copied' && $docsOutcome === 'copied' && versionOf($squeezedTree.'/notes.txt') === 2 && versionOf($squeezedTree.'/photo.jpg') === 1
  && versionOf($squeezedTree.'/Docs/a.txt') === 2 && versionOf($squeezedTree.'/Docs/b.zip') === 1 && openStored($squeezedTree.'/notes.txt') === $notesText
  && openStored($squeezedTree.'/photo.jpg') === $notesText && openStored($squeezedTree.'/Docs/a.txt') === squeezable(70000) && openStored($squeezedTree.'/Docs/b.zip') === squeezable(70000),
  json_encode(array($notesOutcome, $photoOutcome, $docsOutcome)));
$squeezedNotesBytes = (string)file_get_contents(onDisk($squeezedTree.'/notes.txt'));
list ($looseOutcome) = copyStorageItem($storageSettings, $zipper, $zipSqueezed, array(), 'notes.txt', $zipLoose, array(), 'keep');
list ($bareOutcome, $bareName) = copyStorageItem($storageSettings, $zipper, $zipSqueezed, array(), 'notes.txt', $zipBare, array(), 'keep');
list ($choosyOutcome) = copyStorageItem($storageSettings, $zipper, $zipSqueezed, array(), 'notes.txt', $zipChoosy, array(), 'keep');
check('a compressed file copied where the same key seals it is copied as its bytes, compressed still, & copied out is decrypted whole, & sealed again for a space that does not compress is not compressed',
  $looseOutcome === 'copied' && (string)file_get_contents(onDisk($zipLoose['Tree'].'/notes.txt')) === $squeezedNotesBytes && $bareOutcome === 'copied' && $bareName === 'notes (2).txt'
  && (string)file_get_contents($bareTree.'/notes (2).txt') === $notesText && $choosyOutcome === 'copied' && versionOf($zipChoosy['Tree'].'/notes.txt') === 1
  && sealedBy($zipChoosy['Tree'].'/notes.txt') === $zipUserId && openStoredWith($zipChoosy['Tree'].'/notes.txt', $zipUserKey) === $notesText, json_encode(array($looseOutcome, $bareOutcome, $choosyOutcome)));
$refusedChoice = chooseStorageCompression($storageSettings, $zipSqueezed, 'on');
$wrongChoice = chooseStorageCompression($storageSettings, $zipChoosy, 'yes');
$sharedChoice = chooseStorageCompression($storageSettings, $zipTeam, 'on');
$TestLog = array();
$onChoice = chooseStorageCompression($storageSettings, $zipChoosy, 'on');
$choicePath = $LibraryLoc.'/Choosy/dddddddddddddddddd/Compression';
list ($choosyAgainReady, $zipChoosyOn) = storageSpace($storageSettings, 'Choosy', $zipper);
check('a user chooses to compress their own space only where its library offers it, the choice is Compression in their space\'s own folder, & what they write from then on is compressed',
  field($refusedChoice, 'Outcome') === 'compression-refused' && field($wrongChoice, 'Outcome') === 'compression-refused' && field($sharedChoice, 'Outcome') === 'compression-refused'
  && field($onChoice, 'Outcome') === 'compression-set' && field($onChoice, 'Chosen') === 'on' && field($onChoice, 'Compresses') === TRUE && (string)file_get_contents($choicePath) === "on\n"
  && field($zipChoosyOn, 'Compresses') === TRUE && logHolds('chose to compress what is written to it'), json_encode(array($refusedChoice, $wrongChoice, $sharedChoice, $onChoice)));
list ($choosyAgain) = copyStorageItem($storageSettings, $zipper, $zipSqueezed, array(), 'notes.txt', $zipChoosyOn, array(), 'keep');
check('a compressed file sealed again for a space that compresses is compressed again under its new key', $choosyAgain === 'copied' && versionOf($zipChoosyOn['Tree'].'/notes (2).txt') === 2
  && sealedBy($zipChoosyOn['Tree'].'/notes (2).txt') === $zipUserId && openStoredWith($zipChoosyOn['Tree'].'/notes (2).txt', $zipUserKey) === $notesText, $choosyAgain);
$zipListed = array();
foreach (librariesForAccount($storageSettings, $zipper) as $zipEntry) $zipListed[(string)field($zipEntry, 'Name')] = array(field($zipEntry, 'Compression'), field($zipEntry, 'Compresses'), field($zipEntry, 'CompressChosen'));
check('the libraries action says each library\'s Compression, whether what the account writes to it is compressed now, & whether they chose it where it is offered',
  $zipListed['Squeezed'] === array('on', TRUE, FALSE) && $zipListed['Choosy'] === array('offered', TRUE, TRUE) && $zipListed['Raisable'] === array('offered', FALSE, FALSE)
  && $zipListed['Bare'] === array('off', FALSE, FALSE) && $zipListed['Team'] === array('on', TRUE, FALSE), json_encode($zipListed));
testRequest(array('StorageLibrary' => 'Choosy', 'StorageCompress' => 'off'));
list ($offReply) = answerStorageAction($storageSettings, 'compress', $zipper);
testRequest(array('StorageLibrary' => 'Choosy', 'StorageCompress' => 'On'));
list ($casedReply) = answerStorageAction($storageSettings, 'compress', $zipper);
testRequest(array('StorageLibrary' => 'Choosy'));
list ($missingReply) = answerStorageAction($storageSettings, 'compress', $zipper);
testRequest(array());
check('a page turns it off & on with the compress action & StorageCompress, on or off, & anything else is refused & changes nothing', field($offReply, 'Outcome') === 'compression-set'
  && field($offReply, 'Chosen') === 'off' && field($offReply, 'Compresses') === FALSE && (string)file_get_contents($choicePath) === "off\n" && field($casedReply, 'Outcome') === 'compression-refused'
  && field($missingReply, 'Outcome') === 'compression-refused' && (string)file_get_contents($choicePath) === "off\n", json_encode(array($offReply, $casedReply, $missingReply)));
writeScratchFile($choicePath.'.next', "maybe\n", 0600);
if (!rename($choicePath.'.next', $choicePath)) testStop($choicePath.' could not be replaced.');
$StorageCompressionWarned = array();
$TestLog = array();
list ($damagedChoiceReady, $zipChoosyDamaged) = storageSpace($storageSettings, 'Choosy', $zipper);
list ($damagedChoiceAgain) = storageSpace($storageSettings, 'Choosy', $zipper);
check('a choice that cannot be read is taken as off, which nobody chose to change, & is a warning once', field($zipChoosyDamaged, 'Compresses') === FALSE
  && count(preg_grep('/Whether a space chose to be compressed, at '.preg_quote($choicePath, '/').', cannot be read, so what is written to it is not compressed\./', $TestLog)) === 1, implode("\n", $TestLog));
chooseStorageCompression($storageSettings, $zipChoosy, 'on');
// --storage --encrypt compresses what it encrypts in a space that compresses, & a page's walk compresses what it seals again.
storageFile($squeezedTree.'/walked.txt', squeezable(150000));
storageFile($squeezedTree.'/walked.png', squeezable(150000));
list ($walkStatus, $walkSaid) = encryptLibraries('Squeezed');
check('--storage --encrypt compresses each file it encrypts in a space that compresses, but one whose name says it is compressed already, & reads its name sealed',
  $walkStatus === 0 && versionOf($squeezedTree.'/walked.txt') === 2 && versionOf($squeezedTree.'/walked.png') === 1 && openStored($squeezedTree.'/walked.txt') === squeezable(150000)
  && openStored($squeezedTree.'/walked.png') === squeezable(150000) && preg_match('/^  Squeezed +2 file\(s\) encrypted, 4 already were, [0-9]+ name\(s\) sealed, 0 failed$/m', $walkSaid) === 1
  && storedItemShownName($zipSqueezed, onDisk($squeezedTree), basename(onDisk($squeezedTree.'/walked.txt'))) === 'walked.txt'
  && storedItemShownName($zipSqueezed, $squeezedTree, 'Item') === 'Item', $walkSaid);
$choosyTree = $LibraryLoc.'/Choosy/dddddddddddddddddd/Files';
recordStorageKeyId(storageKeyRecordPath($LibraryLoc.'/Choosy'), $testKeyId);
storeEncrypted($choosyTree.'/old.txt', squeezable(140000), $testDataKey);
storeEncrypted($choosyTree.'/old.zip', squeezable(140000), $testDataKey);
forgetStorageConversion($zipChoosy);
list ($choosyWalkReady, $zipChoosyWalk) = storageSpace($storageSettings, 'Choosy', $zipper);
$choosyReplies = convertUntilDone($storageSettings, $zipChoosyWalk);
check('a user\'s page sealing what the data key sealed with their key compresses it where they chose it, but a file whose name says it is compressed already',
  field($choosyReplies[0], 'Outcome') === 'converted' && sealedBy($choosyTree.'/old.txt') === $zipUserId && versionOf($choosyTree.'/old.txt') === 2 && versionOf($choosyTree.'/old.zip') === 1
  && sealedBy($choosyTree.'/old.zip') === $zipUserId && openStoredWith($choosyTree.'/old.txt', $zipUserKey) === squeezable(140000), json_encode($choosyReplies));
list ($readState, $readHeader, $readKey, $readLength) = readAs($zipSqueezed, $squeezedTree.'/notes.txt');
check('a compressed file is read as any other, as the length its user stored', $readState === 'encrypted' && $readLength === 200000 && field($readHeader, 'Version') === 2);
list ($zipCopyMeasured, $zipCopyBytes) = storageCopyBytesAt($bareTree.'/Docs', 'install', TRUE);
list ($plainCopyMeasured, $plainCopyBytes) = storageCopyBytes($bareTree.'/Docs', 'install');
check('a copy that may be compressed is measured as the most each file of it takes compressed, & any other as it always was', $zipCopyMeasured === TRUE
  && $zipCopyBytes === 2 * compressedFileBytesAtMost(70000) && $plainCopyMeasured === TRUE && $plainCopyBytes === 2 * encryptedFileBytes(70000), $zipCopyBytes.' '.$plainCopyBytes);
$zipRows = array();
foreach (array('Squeezed', 'Choosy', 'WrongWord', 'Loose') as $zipName) $zipRows[$zipName] = describeStorageLibrary($storageSettings, $storageSettings['Libraries'][$zipName], -1, -1, TRUE);
check('-v says a library compresses what is written to it, or lets each user, or why it cannot, which fails nothing', strpos($zipRows['Squeezed'], 'OK, personal, encrypted, its names sealed, its files compressed as they are written, ') === 0
  && strpos($zipRows['Choosy'], ', each user may have their files compressed as they are written, ') !== FALSE && strpos($zipRows['WrongWord'], 'OK, ') === 0
  && strpos($zipRows['WrongWord'], ', its files not compressed, because its Compression is not off, on or offered, ') !== FALSE && strpos($zipRows['Loose'], 'compress') === FALSE, json_encode($zipRows));
// Without zlib: the functions that ask whether this PHP can compress are lifted into a namespace where it cannot.
liftFunctionsInto('nozip', $storageCoreFile, array('storedFileNeedsCompression', 'prepareStoredFileRead', 'storageCompressionIsLoaded', 'describeStorageLibrary', 'copyStorageFileAt'), array());
standInFor('nozip', array('compressionIsAvailable'));
setHooks(array('compressionIsAvailable' => function ($arguments) { return array('answer', FALSE); }));
$StorageCompressionMissing = array();
$TestLog = array();
list ($nozipState) = readAs($zipSqueezed, $squeezedTree.'/notes.txt', 'nozip\prepareStoredFileRead');
list ($nozipPlainState) = readAs($zipSqueezed, $squeezedTree.'/photo.jpg', 'nozip\prepareStoredFileRead');
$nozipLoaded = nozip\storageCompressionIsLoaded('Squeezed');
$nozipLoadedAgain = nozip\storageCompressionIsLoaded('Squeezed');
$nozipRow = nozip\describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Squeezed'], -1, -1, TRUE);
list ($nozipCopied, $nozipFinding) = nozip\copyStorageFileAt(onDisk($squeezedTree.'/notes.txt'), $zipBare['Incoming'].'/nozip-copy', array('Level' => 'none', 'DataKey' => '', 'KeyId' => '',
  'Known' => array($testKeyId), 'Keys' => array($testKeyId => $testDataKey)));
list ($nozipBytesCopied) = nozip\copyStorageFileAt(onDisk($squeezedTree.'/notes.txt'), $zipLoose['Incoming'].'/nozip-bytes', array('Level' => 'install', 'DataKey' => $testDataKey, 'KeyId' => $testKeyId,
  'Known' => array($testKeyId), 'Keys' => array($testKeyId => $testDataKey)));
setHooks(array());
check('without zlib a compressed file is unavailable, which is error 53008 & never said to be damaged, a file at version 1 is read as always, & one copied as its bytes is copied still',
  $nozipState === 'unavailable' && $nozipPlainState === 'encrypted' && logHolds('ERROR!!! 53008, The file '.onDisk($squeezedTree.'/notes.txt').' is compressed, & PHP\'s zlib extension is not loaded, so it could not be read.')
  && $nozipCopied === FALSE && $nozipFinding === 'unavailable' && !file_exists($zipBare['Incoming'].'/nozip-copy') && $nozipBytesCopied === TRUE
  && (string)file_get_contents($zipLoose['Incoming'].'/nozip-bytes') === $squeezedNotesBytes && count(preg_grep('/damaged/', $TestLog)) === 0, implode("\n", $TestLog));
setAside($zipLoose['Incoming'].'/nozip-bytes');
check('without zlib nothing more is compressed, which is a warning once for each library, & -v fails a library that compresses, because a compressed file cannot be read',
  $nozipLoaded === FALSE && $nozipLoadedAgain === FALSE && count(preg_grep('/What is written to the library Squeezed is not compressed, because PHP\'s zlib extension is not loaded\. Run -v to see what is missing\./', $TestLog)) === 1
  && strpos($nozipRow, 'FAILED, its Compression is on, & PHP\'s zlib extension is not loaded, so nothing more is compressed, & a file compressed already cannot be read') === 0, $nozipRow);
$TestSessionKeys = array();
$TestSessionFolder = '';


// Part 19. A write over a file of a library on a share, from v5.1.8, for NCR-0041. A library may be kept on a mount of its own, &
// not every disk Linux mounts lets a file be replaced while something has it open. Two stand-ins do what two mounts did under Linux 6.8 on
// 12/22/2026. nfs gives no exclusive lock to a handle opened only to be read. smb, as Linux's cifs client & Samba, refuses a rename over a
// file anything has open, & takes that file away as the last handle on it is closed, though it reads as it was until then. It lets an
// open file be renamed to a free name, & keeps the name of one deleted while it is open until it is closed. Every function that touches a
// file on the way is lifted into a namespace for each, so it meets the stand-in, & each that a tree does not have is left out, so the
// tree is judged by what a write does & not by how. The library is on the other scratch filesystem, as one on a mount of its own is.
// An upload is a file of this suite's, because only a web request has one, so the two calls that ask PHP of it are stood in for.

// What a stand-in knows of each file a lifted function has open, by the handle's number, & of each name smb keeps for a file that goes as
// it is closed.
$ShareOpen = $ShareLeaving = $ShareLocks = $ShareReplaced = array();
function shareOpen($arguments) {
  $openedHandle = @fopen((string)$arguments[0], (string)$arguments[1]);
  $openedStatus = is_resource($openedHandle) ? fstat($openedHandle) : FALSE;
  if (is_array($openedStatus)) $GLOBALS['ShareOpen'][(int)$openedHandle] = array('Handle' => $openedHandle, 'Path' => (string)$arguments[0], 'Mode' => (string)$arguments[1], 'File' => $openedStatus['dev'].':'.$openedStatus['ino']);
  return array('answer', $openedHandle); }
// Names the file a path names, as its device & inode, or nothing where there is none.
function shareFileAt($filePath) {
  clearstatcache();
  $fileStatus = @lstat((string)$filePath);
  return is_array($fileStatus) ? $fileStatus['dev'].':'.$fileStatus['ino'] : ''; }
// Says whether anything the stand-in knows of, but the handle numbered, has a file open.
function shareHasOpen($fileName, $passedOver) {
  foreach ($GLOBALS['ShareOpen'] as $handleNumber => $openFile) if ($handleNumber !== $passedOver && is_resource($openFile['Handle']) && $openFile['File'] === $fileName) return TRUE;
  return FALSE; }
// As a handle is closed, a file that was to go & that nothing else has open goes.
function shareClose($arguments) {
  $closedNumber = is_resource($arguments[0]) ? (int)$arguments[0] : -1;
  foreach ($GLOBALS['ShareLeaving'] as $leavingPath => $leavingFile) if (!shareHasOpen($leavingFile, $closedNumber)) {
    unset($GLOBALS['ShareLeaving'][$leavingPath]);
    if (shareFileAt($leavingPath) === $leavingFile) setAside($leavingPath); }
  unset($GLOBALS['ShareOpen'][$closedNumber]); }
function nfsLock($arguments) {
  $openFile = $GLOBALS['ShareOpen'][(int)$arguments[0]] ?? array('Path' => '', 'Mode' => 'c');
  if (((int)$arguments[1] & LOCK_UN) === LOCK_UN or ((int)$arguments[1] & LOCK_EX) !== LOCK_EX) return NULL;
  $GLOBALS['ShareLocks'][] = $openFile['Path'];
  if (strpbrk($openFile['Mode'], 'waxc+') === FALSE) return array('answer', FALSE); }
function smbRename($arguments) {
  list ($fromPath, $toPath) = array((string)$arguments[0], (string)$arguments[1]);
  if (isset($GLOBALS['ShareLeaving'][$fromPath]) or isset($GLOBALS['ShareLeaving'][$toPath])) return array('answer', FALSE);
  if (shareFileAt($toPath) !== '') $GLOBALS['ShareReplaced'][] = $toPath;
  if (shareFileAt($toPath) === '' or !shareHasOpen(shareFileAt($toPath), -1)) return NULL;
  $GLOBALS['ShareLeaving'][$toPath] = shareFileAt($toPath);
  return array('answer', FALSE); }
function smbUnlink($arguments) {
  if (shareFileAt($arguments[0]) === '' or !shareHasOpen(shareFileAt($arguments[0]), -1)) return NULL;
  $GLOBALS['ShareLeaving'][(string)$arguments[0]] = shareFileAt($arguments[0]);
  return array('answer', TRUE); }
// Writes what a check uploads, & hands back the upload as storageUploads() would, naming the version it expects to replace where one is given.
$ShareUploads = 0;
function shareUpload($uploadText, $expectedVersion = '') {
  $GLOBALS['ShareUploads']++;
  $uploadPath = writeScratchFile(makeFolder(otherPath('uploads'), 0700).'/'.$GLOBALS['ShareUploads'], $uploadText, 0600);
  return array('Name' => 'upload', 'Path' => $uploadPath, 'Error' => UPLOAD_ERR_OK, 'Bytes' => strlen($uploadText), 'Expect' => (string)$expectedVersion); }
$shareUploadHooks = array('is_uploaded_file' => function ($arguments) { return array('answer', is_file((string)$arguments[0])); },
  'move_uploaded_file' => function ($arguments) { return array('answer', rename((string)$arguments[0], (string)$arguments[1])); });
// Sets the hooks for the checks that follow, with nothing open & nothing going, & forgets what was asked of the share before.
function onShare($shareHooks) {
  $GLOBALS['ShareOpen'] = $GLOBALS['ShareLeaving'] = $GLOBALS['ShareLocks'] = $GLOBALS['ShareReplaced'] = $GLOBALS['TestLog'] = array();
  return setHooks(($shareHooks === array()) ? array() : array_merge($GLOBALS['shareUploadHooks'], $shareHooks)); }
// Lists the lock files Libraries holds, which are named for a path, & each warning & error the log holds.
function shareLockFiles() { return array_values(preg_grep('/^[a-f0-9]{64}\.lock$/D', namesIn($GLOBALS['LibraryLoc']))); }
function shareComplaints() { return array_values(preg_grep('/^(?:WARNING|ERROR)!!!/', $GLOBALS['TestLog'])); }

$shareFunctions = array('writeStorageFileOver', 'storageFileIsOnDisk', 'openStorageFileToReplace', 'storageHandleIsNamed', 'storageFileVersion', 'storagePathVersion', 'lockStorageFile', 'holdStorageFile', 'releaseStorageFile', 'replaceStoredFile',
  'replaceStoredFileAside', 'recordEncryptingOrigin', 'placeStorageItem', 'returnStoredFile', 'lockStorageSpace', 'waitForStorageSpace', 'releaseStorageSpace', 'recoverSweptStorage', 'recoverEncryptingFolders', 'recoverEncryptingFolder',
  'takeAwayStorageTree', 'removeStorageTree', 'writeStorageRecord');
preg_match_all('/^function ([A-Za-z]+)\(/m', (string)file_get_contents($storageCoreFile), $coreFunctions);
$shareFunctions = array_values(array_intersect($shareFunctions, $coreFunctions[1]));
liftFunctions($storageCoreFile, array_values(array_intersect(array('storageHandleIsNamed', 'storageFileVersion', 'storagePathVersion'), $coreFunctions[1])), array());
foreach (array('nfs' => array('fopen', 'fclose', 'flock'), 'smb' => array('fopen', 'fclose', 'flock', 'rename', 'unlink', 'link', 'fsync'), 'plain' => array('fopen', 'rename', 'touch', 'lstat', 'fstat', 'fsync', 'function_exists')) as $shareName => $shareCalls) {
  liftFunctionsInto($shareName, $storageCoreFile, $shareFunctions, array('unlink', 'rmdir', 'rename'));
  standInFor($shareName, array_merge($shareCalls, array('is_uploaded_file', 'move_uploaded_file'))); }
$nfsHooks = array('fopen' => 'shareOpen', 'fclose' => 'shareClose', 'flock' => 'nfsLock');
$smbHooks = array('fopen' => 'shareOpen', 'fclose' => 'shareClose', 'rename' => 'smbRename', 'unlink' => 'smbUnlink');

// What a version is made of. Up to 1 MiB it is what the file holds, & past that which file it is, because a longer one is not read whole.
$versionFolder = makeFolder(otherPath('versions'), 0700);
$versionShort = str_repeat("a line of a note that says the same again\n", 25000);
$versionShort = substr($versionShort, 0, 1048576);
$versions = array();
foreach (array('short' => $versionShort, 'short again' => $versionShort, 'short, its last byte another' => substr($versionShort, 0, -1).'x', 'long' => $versionShort."\n", 'long again' => $versionShort."\n",
  'empty' => '', 'one byte' => 'x') as $versionName => $versionText) {
  storageFile($versionFolder.'/'.$versionName, $versionText);
  touch($versionFolder.'/'.$versionName, 1700000000 + strlen($versionName));
  $versions[$versionName] = storagePathVersion($versionFolder.'/'.$versionName); }
touch($versionFolder.'/short', 1600000000);
touch($versionFolder.'/long', 1600000000);
$versionTouched = array(storagePathVersion($versionFolder.'/short'), storagePathVersion($versionFolder.'/long'));
rename($versionFolder.'/long again', $versionFolder.'/long, renamed');
$versionRenamed = storagePathVersion($versionFolder.'/long, renamed');
$versionHandle = fopen($versionFolder.'/short', 'rb');
fseek($versionHandle, 100000);
$versionByHandle = storageFileVersion($versionHandle, fstat($versionHandle));
$versionPosition = ftell($versionHandle);
fclose($versionHandle);
symlink($versionFolder.'/short', $versionFolder.'/link');
check('the version of a file of up to 1 MiB is what it holds, to its last byte, wherever it is & whenever it was written, & reading it leaves the handle where it was',
  count(preg_grep('/^[a-f0-9]{32}$/D', $versions)) === 7 && $versions['short'] === $versions['short again'] && $versionTouched[0] === $versions['short'] && $versionByHandle === $versions['short']
  && $versionPosition === 100000 && count(array_unique(array($versions['short'], $versions['short, its last byte another'], $versions['long'], $versions['empty'], $versions['one byte']))) === 5,
  json_encode(array($versions, $versionTouched, $versionByHandle, $versionPosition)));
check('& that of a longer file is which file it is, so another that holds the same is another version, one written again is, & one renamed keeps its own, & neither a link nor nothing has one',
  $versions['long'] !== $versions['long again'] && $versionTouched[1] !== $versions['long'] && $versionRenamed === $versions['long again'] && storagePathVersion($versionFolder.'/link') === ''
  && storagePathVersion($versionFolder.'/nothing') === '', json_encode(array($versions, $versionTouched, $versionRenamed)));

$mountedFolder = makeFolder(otherPath('mounted'), 0700);
$storageSettings = testSettings(array('TestLibraries' => array('Drive' => array('Kind' => 'personal', 'Location' => ''), 'Mounted' => array('Kind' => 'personal', 'Location' => $mountedFolder))));
list ($mountedReady, $mounted) = storageSpace($storageSettings, 'Mounted', $bob);
$listPath = storageFile($mounted['Tree'].'/List.txt', 'eggs');
$listLock = $LibraryLoc.'/'.hash('sha256', $listPath).'.lock';
check('a library on a mount of its own is kept there, on another disk than the data location is on', $mountedReady === TRUE && strpos($mounted['Tree'], $mountedFolder.'/') === 0
  && stat($listPath)['dev'] !== stat($LibraryLoc)['dev'], json_encode($mounted));

// nfs.
onShare($nfsHooks);
list ($firstOutcome, $firstJudged, $firstVersion) = nfs\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('eggs, milk'));
list ($nextOutcome, $nextJudged, $nextVersion) = nfs\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('eggs, milk & bread', $firstVersion));
list ($staleOutcome) = nfs\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('eggs', $firstVersion));
$nfsLocks = array_values(array_unique($ShareLocks));
$nfsComplaints = shareComplaints();
onShare(array());
check('where no file opened only to be read is given an exclusive lock, as on NFS, a write over is written, so is one that names the version that wrote, & one that names an older is changed',
  $firstOutcome === 'written' && $firstJudged === TRUE && preg_match('/^[a-f0-9]{32}$/D', $firstVersion) === 1 && $nextOutcome === 'written' && $nextJudged === TRUE && $nextVersion !== $firstVersion
  && $nextVersion === storagePathVersion($listPath) && $staleOutcome === 'changed' && (string)file_get_contents($listPath) === 'eggs, milk & bread' && namesIn($mounted['Incoming']) === array()
  && $nfsComplaints === array(), $firstOutcome.' '.$nextOutcome.' '.$staleOutcome.' '.implode("\n", $nfsComplaints));
check('& each takes its lock on a file of its own in Libraries, on this server\'s disk, named for the path of the file it replaces, which is gone once the write is', $nfsLocks === array($listLock)
  && shareLockFiles() === array(), json_encode($nfsLocks).' '.implode(' ', shareLockFiles()));

// Another write under way: this suite holds the lock a write over List.txt takes, & then lets go of it while a write waits.
$suiteLock = fopen($listLock, 'c');
$suiteHolds = (is_resource($suiteLock) && flock($suiteLock, LOCK_EX));
$waitingVersion = storagePathVersion($listPath);
onShare(array());
setHooks($shareUploadHooks);
$waitStarted = microtime(TRUE);
list ($waitOutcome) = plain\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('written over one under way', $waitingVersion));
$waitSeconds = microtime(TRUE) - $waitStarted;
$waitText = (string)file_get_contents($listPath);
$waitLocks = shareLockFiles();
check('a write over waits about two seconds for one under way, is answered busy, changes nothing & leaves the other its lock', $suiteHolds === TRUE && $waitOutcome === 'busy' && $waitSeconds >= 1.8
  && $waitSeconds < 6 && $waitText === 'eggs, milk & bread' && $waitLocks === array(basename($listLock)) && namesIn($mounted['Incoming']) === array(), $waitOutcome.' '.round($waitSeconds, 2).'s '.implode(' ', $waitLocks));
$letGoTries = 0;
onShare(array('fopen' => 'shareOpen', 'fclose' => 'shareClose', 'flock' => function ($arguments) use ($suiteLock, $listLock) {
  if (((int)$arguments[1] & LOCK_EX) !== LOCK_EX or ($GLOBALS['ShareOpen'][(int)$arguments[0]]['Path'] ?? '') !== $listLock) return NULL;
  $GLOBALS['letGoTries']++;
  if ($GLOBALS['letGoTries'] === 8) { setAside($listLock); fclose($suiteLock); } }));
list ($letGoOutcome, $letGoJudged) = nfs\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('written once the other let go', $waitingVersion));
onShare(array());
if (is_resource($suiteLock)) fclose($suiteLock);
check('& one that lets go while a write waits, & takes its lock file away as it does, is waited for, & the write takes a lock that is named & is written', $letGoOutcome === 'written' && $letGoJudged === TRUE
  && $letGoTries > 8 && (string)file_get_contents($listPath) === 'written once the other let go' && shareLockFiles() === array(), $letGoOutcome.' '.$letGoTries.' '.implode(' ', shareLockFiles()));
foreach (shareLockFiles() as $lockName) setAside($LibraryLoc.'/'.$lockName);

// smb. Each check begins from the file written again, whatever the one before it left.
storageFile($listPath, 'eggs');
onShare($smbHooks);
list ($firstOutcome, $firstJudged, $firstVersion) = smb\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('eggs, milk'));
list ($nextOutcome, $nextJudged, $nextVersion) = smb\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('eggs, milk & bread', $firstVersion));
list ($staleOutcome) = smb\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('eggs', $firstVersion));
$smbReplaced = $ShareReplaced;
$smbComplaints = shareComplaints();
onShare(array());
check('where a file is taken away when another is renamed over it while it is open, as on SMB, a write over is written, so is one that names the version that wrote, & one that names an older is changed',
  $firstOutcome === 'written' && $firstJudged === TRUE && $nextOutcome === 'written' && $nextJudged === TRUE && $nextVersion === storagePathVersion($listPath) && $staleOutcome === 'changed'
  && (string)@file_get_contents($listPath) === 'eggs, milk & bread' && namesIn($mounted['Tree']) === array('List.txt') && namesIn($mounted['Incoming']) === array() && $smbComplaints === array(),
  $firstOutcome.' '.$nextOutcome.' '.$staleOutcome.' '.implode(' ', namesIn($mounted['Tree'])).' '.implode("\n", $smbComplaints));
check('& nothing is ever renamed over the user\'s file there, but only over an empty one of the write\'s own, which is how the disk is asked', $smbReplaced !== array() && !in_array($listPath, $smbReplaced, TRUE)
  && count(preg_grep('#^'.preg_quote($mounted['Incoming'], '#').'/[^/]+$#D', $smbReplaced)) === count($smbReplaced), implode(' ', $smbReplaced));

// Something else has the file open as it is written over, as a download of it does, & reads on after.
storageFile($listPath, 'read while it is written over');
onShare($smbHooks);
$readVersion = storagePathVersion($listPath);
$readerHandle = smb\fopen($listPath, 'rb');
$readFirst = is_resource($readerHandle) ? (string)fread($readerHandle, 4) : '';
list ($readOutcome, $readJudged, $readWritten) = smb\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('written while it is read', $readVersion));
$readMeanwhile = (string)@file_get_contents($listPath);
$readRest = is_resource($readerHandle) ? (string)stream_get_contents($readerHandle) : '';
if (is_resource($readerHandle)) smb\fclose($readerHandle);
$readAfter = (string)@file_get_contents($listPath);
list ($sweptReturned, $sweptStuck) = smb\recoverSweptStorage($storageSettings, sweptStorageSpaces($storageSettings));
$readComplaints = shareComplaints();
onShare(array());
check('a file something else has open there is written over too, reads as what was written at once & once it is closed, & whoever had it open reads the whole of what it was', $readOutcome === 'written'
  && $readJudged === TRUE && $readMeanwhile === 'written while it is read' && $readAfter === 'written while it is read' && $readFirst.$readRest === 'read while it is written over'
  && $readWritten === storagePathVersion($listPath), $readOutcome.' '.$readMeanwhile.' | '.$readAfter.' | '.$readFirst.$readRest);
check('& the next sweep takes away what the share kept in the incoming folder meanwhile, & says nothing is wrong', namesIn($mounted['Incoming']) === array() && namesIn($mounted['Tree']) === array('List.txt')
  && $sweptReturned === 0 && $sweptStuck === 0 && $readComplaints === array(), implode(' ', namesIn($mounted['Incoming'])).' '.implode("\n", $readComplaints));

// A write that fails there. Something takes the name in the moment it is free, the disk will not take what was written, the file is no
// longer the one that was held, & something else is setting files aside.
storageFile($listPath, 'as it was');
onShare(array_merge($smbHooks, array('link' => function ($arguments, $callNumber) use ($listPath) { if ($callNumber === 1) storageFile($listPath, 'put there in between'); })));
list ($takenOutcome, $takenJudged) = smb\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('what was written'));
$takenTree = array();
foreach (namesIn($mounted['Tree']) as $takenName) $takenTree[$takenName] = (string)file_get_contents($mounted['Tree'].'/'.$takenName);
onShare(array());
check('where something takes the name in the moment nothing has it, the write is answered upload-failed, & the file as it was is put back beside what took its name', $takenOutcome === 'upload-failed'
  && $takenJudged === TRUE && $takenTree === array('List (2).txt' => 'as it was', 'List.txt' => 'put there in between') && namesIn($mounted['Incoming']) === array(), $takenOutcome.' '.json_encode($takenTree));
foreach (namesIn($mounted['Tree']) as $takenName) setAside($mounted['Tree'].'/'.$takenName);
storageFile($listPath, 'as it was');
onShare(array_merge($smbHooks, array('fsync' => function ($arguments) { return array('answer', FALSE); })));
list ($unsyncedOutcome) = smb\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('what the disk would not take'));
$unsyncedText = (string)@file_get_contents($listPath);
$unsyncedCalls = (int)($TestHookCalls['fsync'] ?? 0);
$swapHooks = array_merge($smbHooks, array('rename' => function ($arguments) use ($listPath) {
  if ((string)$arguments[0] === $listPath) { setAside($listPath); storageFile($listPath, 'written by a program that takes no lock'); }
  return smbRename($arguments); }));
onShare($swapHooks);
list ($swappedOutcome) = smb\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('written over what was held', storagePathVersion($listPath)));
$swappedText = (string)@file_get_contents($listPath);
onShare(array());
check('& where the disk will not take what was written the file is never set aside, & where what is set aside is not the version the write named it goes back & the write is answered changed',
  $unsyncedOutcome === 'upload-failed' && $unsyncedCalls > 0 && $unsyncedText === 'as it was' && $swappedOutcome === 'changed' && $swappedText === 'written by a program that takes no lock'
  && namesIn($mounted['Tree']) === array('List.txt') && namesIn($mounted['Incoming']) === array(), $unsyncedOutcome.' '.$unsyncedCalls.' '.$unsyncedText.' | '.$swappedOutcome.' '.$swappedText);
// A write that names no version replaces whichever file has the name by then, as it does on any other disk, & never what is not a file.
onShare($swapHooks);
list ($unnamedOutcome, $unnamedJudged, $unnamedVersion) = smb\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('written over whatever is there'));
$unnamedText = (string)@file_get_contents($listPath);
$unnamedReads = storagePathVersion($listPath);
onShare(array_merge($smbHooks, array('rename' => function ($arguments) use ($listPath) {
  if ((string)$arguments[0] === $listPath) { setAside($listPath); mkdir($listPath, 0700); writeScratchFile($listPath.'/inside.txt', 'a folder took the name', 0600); }
  return smbRename($arguments); })));
list ($folderOutcome, $folderJudged) = smb\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('written over a folder'));
$folderText = (string)@file_get_contents($listPath.'/inside.txt');
onShare(array());
check('& one that names no version replaces whichever file has the name by then, as on any other disk, & is upload-failed where a folder has it, which goes back', $unnamedOutcome === 'written'
  && $unnamedJudged === TRUE && $unnamedText === 'written over whatever is there' && $unnamedVersion === $unnamedReads && $unnamedReads !== '' && $folderOutcome === 'upload-failed' && $folderJudged === TRUE
  && $folderText === 'a folder took the name' && namesIn($mounted['Tree']) === array('List.txt') && namesIn($mounted['Incoming']) === array(), $unnamedOutcome.' '.$unnamedText.' | '.$folderOutcome.' '.$folderText);
foreach (namesIn($mounted['Tree']) as $leftName) setAside($mounted['Tree'].'/'.$leftName);
storageFile($listPath, 'written by a program that takes no lock');
$asideLock = lockStorageSpace($mounted, FALSE);
onShare($smbHooks);
$asideStarted = microtime(TRUE);
list ($asideOutcome) = smb\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('while a sweep works there'));
$asideSeconds = microtime(TRUE) - $asideStarted;
onShare(array());
releaseStorageSpace($asideLock);
check('& while whatever else sets files aside in the space is at work, as a page sealing it is, the write waits about two seconds & is answered busy, & the file is as it was', $asideOutcome === 'busy'
  && $asideSeconds >= 1.8 && (string)file_get_contents($listPath) === 'written by a program that takes no lock' && namesIn($mounted['Incoming']) === array(), $asideOutcome.' '.round($asideSeconds, 2).'s');

// A file that is set aside for a moment is not missing. Another write over a file of an SMB share sets it aside, & sealing the space sets one
// aside on any disk, each with the space's lock held. This suite does, before a write looks for the file, as it opens it & as it holds it, &
// puts it back & lets go as the write tries that lock for the fifth time, or never.
$momentPath = otherPath('moment');
$momentAside = function () use ($mounted, $listPath, $momentPath) {
  $GLOBALS['momentLock'] = lockStorageSpace($mounted, FALSE);
  rename($listPath, $momentPath); };
$momentHooks = array('fclose' => 'shareClose', 'fopen' => function ($arguments) use ($listPath, $momentAside) {
    if ($GLOBALS['momentName'] === 'opened' && $GLOBALS['momentLock'] === NULL && (string)$arguments[0] === $listPath) $momentAside();
    return shareOpen($arguments); },
  'move_uploaded_file' => function ($arguments) use ($momentAside) {
    $uploadWasMoved = rename((string)$arguments[0], (string)$arguments[1]);
    if ($GLOBALS['momentName'] === 'held') $momentAside();
    return array('answer', $uploadWasMoved); },
  'flock' => function ($arguments) use ($listPath, $momentPath) {
    if (((int)$arguments[1] & LOCK_EX) !== LOCK_EX or basename((string)($GLOBALS['ShareOpen'][(int)$arguments[0]]['Path'] ?? '')) !== 'Encrypting.lock') return NULL;
    $GLOBALS['momentTries']++;
    if ($GLOBALS['momentTries'] !== 5 or !$GLOBALS['momentEnds']) return NULL;
    rename($momentPath, $listPath);
    releaseStorageSpace($GLOBALS['momentLock']); });
$momentFound = array();
foreach (array('looked for', 'opened', 'held') as $momentName) foreach (array('its version', 'an older one') as $momentNames) {
  storageFile($listPath, 'an older version');
  $olderVersion = storagePathVersion($listPath);
  storageFile($listPath, 'set aside');
  list ($momentLock, $momentTries, $momentEnds) = array(NULL, 0, TRUE);
  $momentUpload = shareUpload('written once it was back', ($momentNames === 'its version') ? storagePathVersion($listPath) : $olderVersion);
  onShare($momentHooks);
  if ($momentName === 'looked for') $momentAside();
  list ($momentOutcome, $momentJudged) = nfs\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', $momentUpload);
  onShare(array());
  if ($momentTries < 5) rename($momentPath, $listPath);
  releaseStorageSpace($momentLock);
  $momentFound[] = $momentName.', '.$momentNames.': '.$momentOutcome.', '.(string)@file_get_contents($listPath).(($momentJudged === TRUE && $momentTries >= 5) ? '' : ', not judged or not waited for'); }
check('a file that is set aside for a moment as a write over it looks for it, opens it or holds it is waited for, so the write is written, or changed where it names an older version, & never missing',
  $momentFound === array('looked for, its version: written, written once it was back', 'looked for, an older one: changed, set aside', 'opened, its version: written, written once it was back',
  'opened, an older one: changed, set aside', 'held, its version: written, written once it was back', 'held, an older one: changed, set aside') && namesIn($mounted['Tree']) === array('List.txt')
  && namesIn($mounted['Incoming']) === array(), json_encode($momentFound));
storageFile($listPath, 'set aside');
list ($momentName, $momentLock, $momentTries, $momentEnds) = array('looked for', NULL, 0, FALSE);
$momentUpload = shareUpload('never written');
onShare($momentHooks);
$momentAside();
$momentStarted = microtime(TRUE);
list ($momentOutcome) = nfs\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', $momentUpload);
$momentSeconds = microtime(TRUE) - $momentStarted;
releaseStorageSpace($momentLock);
$momentStarted = microtime(TRUE);
list ($nothingOutcome) = nfs\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('nor this'));
$nothingSeconds = microtime(TRUE) - $momentStarted;
onShare(array());
rename($momentPath, $listPath);
check('& where it is not back in about two seconds the write is answered busy, & where nothing has the name & nothing is at work it is missing at once, & neither leaves anything', $momentOutcome === 'busy'
  && $momentSeconds >= 1.8 && $momentSeconds < 6 && $nothingOutcome === 'missing' && $nothingSeconds < 1 && (string)file_get_contents($listPath) === 'set aside' && namesIn($mounted['Tree']) === array('List.txt')
  && namesIn($mounted['Incoming']) === array() && shareLockFiles() === array(), $momentOutcome.' '.round($momentSeconds, 2).'s '.$nothingOutcome.' '.round($nothingSeconds, 2).'s '.implode(' ', shareLockFiles()));

// A write that is stopped there, the moment the file is set aside & the moment after what was written took its name, & the sweep after each.
foreach (array('before' => 'rename', 'after' => 'link') as $stoppedWhen => $stoppedCall) {
  storageFile($listPath, 'stopped '.$stoppedWhen);
  onShare(array_merge($smbHooks, array($stoppedCall => function ($arguments) use ($stoppedCall, $listPath) {
    if ($stoppedCall === 'rename' && (string)$arguments[0] !== $listPath) return smbRename($arguments);
    $callAnswer = $stoppedCall((string)$arguments[0], (string)$arguments[1]);
    killThisRun();
    return array('answer', $callAnswer); })));
  $stoppedRun[$stoppedWhen] = runUntilKilled(function () use ($storageSettings, $mounted, $bob) { smb\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('what was being written')); });
  $stoppedLeft[$stoppedWhen] = is_file($listPath) ? (string)file_get_contents($listPath) : '<nothing>';
  onShare(array());
  list ($stoppedReturned[$stoppedWhen]) = recoverSweptStorage($storageSettings, sweptStorageSpaces($storageSettings));
  $stoppedText[$stoppedWhen] = (string)@file_get_contents($listPath);
  $stoppedIncoming[$stoppedWhen] = namesIn($mounted['Incoming']); }
$stoppedLocks = shareLockFiles();
onShare(array());
setHooks($shareUploadHooks);
list ($afterStopOutcome) = plain\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('written after it'));
onShare(array());
check('a write stopped the moment it set the file aside has the file put back by the next sweep, & one stopped once what was written had the name keeps what was written, so neither is ever lost',
  $stoppedRun === array('before' => 'killed', 'after' => 'killed') && $stoppedLeft === array('before' => '<nothing>', 'after' => 'what was being written') && $stoppedReturned === array('before' => 1, 'after' => 0)
  && $stoppedText === array('before' => 'stopped before', 'after' => 'what was being written') && $stoppedIncoming === array('before' => array(), 'after' => array()) && namesIn($mounted['Tree']) === array('List.txt'),
  json_encode(array($stoppedRun, $stoppedLeft, $stoppedReturned, $stoppedText, $stoppedIncoming)));
check('& the lock file a stopped write leaves holds nothing, & the next write over the file takes it, & takes it away', $stoppedLocks === array(basename($listLock)) && $afterStopOutcome === 'written'
  && (string)file_get_contents($listPath) === 'written after it' && shareLockFiles() === array(), implode(' ', $stoppedLocks).' '.$afterStopOutcome.' '.implode(' ', shareLockFiles()));

// A record a library keeps of itself, replaced while something reads it, as a page may read the level of a space while its user sets another.
// The reader closes it as the record is tried for the third time. One a folder has the name of can never be written.
$recordPath = writeScratchFile(dirname($mounted['Incoming']).'/Level', "install\n", 0600);
$recordTries = 0;
onShare(array_merge($smbHooks, array('rename' => function ($arguments) {
  $GLOBALS['recordTries']++;
  if ($GLOBALS['recordTries'] === 3) smb\fclose($GLOBALS['recordReader']);
  return smbRename($arguments); })));
$recordReader = smb\fopen($recordPath, 'rb');
$recordWritten = smb\writeStorageRecord($recordPath, "user\n", TRUE);
if (is_resource($recordReader)) smb\fclose($recordReader);
$recordText = (string)@file_get_contents($recordPath);
$recordBeside = array_values(preg_grep('/^\.Level\./', namesIn(dirname($recordPath))));
onShare(array());
if (is_file($recordPath)) setAside($recordPath);
check('a record of a library that is read as it is replaced is written once whoever read it is done, & is never lost, & no part of it is left', $recordWritten === TRUE && $recordText === "user\n" && $recordTries === 3
  && $recordBeside === array(), json_encode(array($recordWritten, $recordText, $recordTries, $recordBeside)));

// Any disk. A rename that is refused leaves the file, one whose answer is lost was made, & a disk that cannot be asked is taken for one that
// takes files away.
onShare(array('rename' => function ($arguments) use ($listPath) { if ((string)$arguments[1] === $listPath) return array('answer', FALSE); }));
list ($refusedOutcome, $refusedJudged) = plain\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('refused'));
$refusedText = (string)@file_get_contents($listPath);
$refusedSays = logHolds('WARNING!!! A file written to the library Mounted could not be put in place of the file it was written over from ');
onShare(array('rename' => function ($arguments) use ($listPath) { if ((string)$arguments[1] === $listPath) { rename((string)$arguments[0], (string)$arguments[1]); return array('answer', FALSE); } }));
list ($lostOutcome, $lostJudged, $lostVersion) = plain\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('made, & its answer lost'));
$lostText = (string)@file_get_contents($listPath);
$lostComplaints = shareComplaints();
$unaskedRenames = array();
onShare(array('fopen' => function ($arguments) { if ((string)$arguments[1] === 'xb' && strpos((string)$arguments[0], '.encrypting') === FALSE) return array('answer', FALSE); },
  'rename' => function ($arguments) use ($listPath) { if ((string)$arguments[1] === $listPath && is_file($listPath)) $GLOBALS['unaskedRenames'][] = $arguments; }));
list ($unaskedOutcome) = plain\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('written without asking'));
$unaskedText = (string)@file_get_contents($listPath);
onShare(array());
check('a rename that is refused on any disk leaves the file as it was, is answered upload-failed & is a warning, & one that was made & said it was not is judged by what has the name now', $refusedOutcome === 'upload-failed'
  && $refusedJudged === TRUE && $refusedText === 'written after it' && $refusedSays && $lostOutcome === 'written' && $lostJudged === TRUE && $lostText === 'made, & its answer lost' && $lostComplaints === array()
  && preg_match('/^[a-f0-9]{32}$/D', $lostVersion) === 1, $refusedOutcome.' '.$refusedText.' '.$lostOutcome.' '.$lostText.' '.implode("\n", $lostComplaints));
check('& where the disk cannot be asked the file is set aside first, as on SMB, so nothing is renamed over it', $unaskedOutcome === 'written' && $unaskedText === 'written without asking' && $unaskedRenames === array()
  && namesIn($mounted['Tree']) === array('List.txt') && namesIn($mounted['Incoming']) === array() && shareLockFiles() === array(), $unaskedOutcome.' '.$unaskedText.' '.json_encode($unaskedRenames));

// A disk that does not keep what it is handed, for NCR-0064. A rename may reach a disk before the text it names does, as it did on XFS on
// 12/22/2026, & an NFS server that has no room left for the account keeps a part & says so only where it is asked. So what was sent is handed
// to the disk, & held to all that was sent, before anything else. The stand-in for fsync() is a disk that keeps it, one that says it could
// not, & one that says it did & lost the last byte, & the one for function_exists() is a php.ini that refuses fsync(). Each is tried where a
// library encrypts nothing, where it encrypts & where it compresses too. A step is what was done, to which file, & what the user's held then.
$keptSettings = testSettings(array('TestLibraries' => array('Drive' => array('Kind' => 'personal', 'Location' => ''), 'Mounted' => array('Kind' => 'personal', 'Location' => $mountedFolder),
  'Sealed' => array('Kind' => 'personal', 'Location' => makeFolder(otherPath('sealed'), 0700), 'Encryption' => 'install'),
  'Squeezed' => array('Kind' => 'personal', 'Location' => makeFolder(otherPath('squeezed'), 0700), 'Encryption' => 'install', 'Compression' => 'on'))));
$keptDisks = array('keeps it' => array(),
  'says it could not' => array('fsync' => function ($arguments) { return array('answer', FALSE); }),
  'loses a byte' => array('fsync' => function ($arguments) { return array('answer', ftruncate($arguments[0], fstat($arguments[0])['size'] - 1)); }),
  'cannot be asked' => array('function_exists' => function ($arguments) { return ((string)$arguments[0] === 'fsync') ? array('answer', FALSE) : NULL; }));
$keptText = squeezable(100000);
$keptFound = array();
foreach (array('Mounted' => 0, 'Sealed' => 1, 'Squeezed' => 2) as $keptLibrary => $keptFormat) foreach ($keptDisks as $keptDisk => $keptHooks) {
  list ($keptReady, $keptSpace) = storageSpace($keptSettings, $keptLibrary, $bob);
  $keptPath = storageFile($keptSpace['Tree'].'/List.txt', 'as it was');
  $keptWas = shareFileAt($keptPath);
  $keptSteps = array();
  onShare(array_merge($keptHooks, array('rename' => function ($arguments) use ($keptPath) { $GLOBALS['keptSteps'][] = array('renamed', shareFileAt($arguments[0]), (string)file_get_contents($keptPath)); },
    'fsync' => function ($arguments) use ($keptPath, $keptHooks) {
      $GLOBALS['keptSteps'][] = array('handed', shareFileAt(stream_get_meta_data($arguments[0])['uri']), (string)file_get_contents($keptPath));
      return isset($keptHooks['fsync']) ? $keptHooks['fsync']($arguments) : NULL; })));
  list ($keptOutcome, $keptJudged, $keptVersion) = plain\writeStorageFileOver($keptSettings, $keptSpace, $bob, array(), 'List.txt', shareUpload($keptText));
  $keptSays = shareComplaints();
  onShare(array());
  $keptNow = shareFileAt($keptPath);
  $keptReads = ($keptFormat === 0 or $keptNow === $keptWas) ? (string)file_get_contents($keptPath) : (string)openStored($keptPath);
  $keptLeft = array_merge(namesIn($keptSpace['Incoming']), shareLockFiles());
  if ($keptDisk === 'keeps it') $keptFound[$keptDisk][$keptLibrary] = ($keptOutcome === 'written' && $keptJudged === TRUE && $keptVersion === storagePathVersion($keptPath) && $keptNow !== $keptWas && $keptReads === $keptText
    && versionOf($keptPath) === $keptFormat && $keptSteps === array(array('handed', $keptNow, 'as it was'), array('renamed', $keptNow, 'as it was'), array('renamed', $keptNow, 'as it was')) && $keptSays === array() && $keptLeft === array());
  else $keptFound[$keptDisk][$keptLibrary] = ($keptOutcome === 'upload-failed' && $keptJudged === TRUE && $keptVersion === '' && $keptNow === $keptWas && $keptReads === 'as it was' && array_column($keptSteps, 0) === (($keptDisk === 'cannot be asked') ? array() : array('handed'))
    && count($keptSays) === 1 && preg_match('#^WARNING!!! A file written to the library '.$keptLibrary.' could not be kept whole on its disk, at '.preg_quote($keptSpace['Incoming'], '#').'/[^/ ]+, so it was not written\.#', $keptSays[0]) === 1
    && $keptLeft === array() && $keptReady === TRUE);
  if ($keptFound[$keptDisk][$keptLibrary] !== TRUE) $keptFound[$keptDisk][$keptLibrary] = $keptOutcome.', the file '.(($keptNow === $keptWas) ? 'as it was' : 'another').', '.strlen($keptReads).' bytes, '.implode(' & ', array_column($keptSteps, 0)).' '.implode(' ', $keptLeft).' '.implode(' ', $keptSays); }
$keptEverywhere = array('Mounted' => TRUE, 'Sealed' => TRUE, 'Squeezed' => TRUE);
check('what a write over was sent is handed to the disk before anything is renamed, while the file is as it was, & is what has its name after, whole, where a library encrypts nothing, encrypts & compresses',
  $keptFound['keeps it'] === $keptEverywhere, json_encode($keptFound['keeps it']));
check('& where the disk says it could not keep it, or cannot be asked, nothing is renamed, the file is as it was, the write is answered upload-failed & is a warning that says why, & nothing is left',
  $keptFound['says it could not'] === $keptEverywhere && $keptFound['cannot be asked'] === $keptEverywhere, json_encode(array($keptFound['says it could not'], $keptFound['cannot be asked'])));
check('& so it is where the disk says it kept it & the last byte of it is gone, however the library keeps it', $keptFound['loses a byte'] === $keptEverywhere, json_encode($keptFound['loses a byte']));

// An upload, & a copy of a file or a folder, ask the disk too, from v5.1.8, for NCR-0065. An NFS server that held the account to a quota kept the
// first part of an upload on 12/23/2026, & the upload was answered as uploaded. The same four disks are asked of each, in the same three
// libraries. A folder's second file is the one the disk does not keep, so what was copied before it goes too. Nobody is told that a file is
// kept until the disk has said so, so whoever deletes their own copy then loses nothing.
liftFunctionsInto('plain', $storageCoreFile, array('storeUploadedFile', 'storeUploadedFileAt', 'encryptStorageUpload', 'copyStorageFileAt', 'copyStorageTreeAt', 'copyStorageItem'), array('unlink', 'rmdir', 'rename'));
list ($keptDriveReady, $keptDrive) = storageSpace($keptSettings, 'Drive', $bob);
storageFile($keptDrive['Tree'].'/Copied.txt', $keptText);
storageFile($keptDrive['Tree'].'/Folder/First.txt', $keptText.'first');
storageFile($keptDrive['Tree'].'/Folder/Second.txt', $keptText.'second');
// Says what a file in a library of the kind numbered holds, or nothing where it is not there. Its name may be sealed, as onDisk() finds it.
function keptReads($keptPath, $keptFormat) {
  clearstatcache();
  if (!is_file(onDisk($keptPath))) return '';
  return ($keptFormat === 0) ? (string)file_get_contents($keptPath) : (string)openStored($keptPath); }
// Lists what a folder of a library keeps, but the file its names are sealed with, which is made as the first name is.
function keptNames($folderPath) { return array_values(array_diff(namesIn($folderPath), array(storageIvName()))); }
$uploadFound = $copyFound = $folderFound = array();
foreach (array('Mounted' => 0, 'Sealed' => 1, 'Squeezed' => 2) as $keptLibrary => $keptFormat) foreach ($keptDisks as $keptDisk => $keptHooks) {
  list ($keptReady, $keptSpace) = storageSpace($keptSettings, $keptLibrary, $bob);
  $keptBefore = keptNames($keptSpace['Tree']);
  $diskKeeps = ($keptDisk === 'keeps it');
  // Each time the disk is asked, the names the library held then are kept. The disk is the one named from the time asked for on, which is the
  // second for a folder.
  $askedNames = array();
  $askedHooks = function ($askedFrom) use ($keptHooks, $keptSpace) {
    return array('fsync' => function ($arguments, $callNumber) use ($keptHooks, $keptSpace, $askedFrom) {
      $GLOBALS['askedNames'][] = keptNames($keptSpace['Tree']);
      return ($callNumber >= $askedFrom && isset($keptHooks['fsync'])) ? $keptHooks['fsync']($arguments) : NULL; }) + $keptHooks; };
  onShare($askedHooks(1));
  list ($uploadName, $uploadReason) = plain\storeUploadedFile($keptSpace, $keptSpace['Tree'], array(), shareUpload($keptText), 'refuse');
  $uploadSays = shareComplaints();
  onShare(array());
  $uploadWhole = ($uploadName === 'upload' && $uploadReason === '' && keptReads($keptSpace['Tree'].'/upload', $keptFormat) === $keptText && versionOf($keptSpace['Tree'].'/upload') === $keptFormat && $uploadSays === array());
  $uploadRefused = ($uploadName === '' && $uploadReason === 'upload-failed' && keptNames($keptSpace['Tree']) === $keptBefore && count($uploadSays) === 1
    && preg_match('#^WARNING!!! An upload to the library '.$keptLibrary.' could not be kept whole on its disk, at '.preg_quote($keptSpace['Incoming'], '#').'/[^/ ]+, so it was not kept\.#', $uploadSays[0]) === 1);
  $uploadFound[$keptDisk][$keptLibrary] = (($diskKeeps ? $uploadWhole : $uploadRefused) && namesIn($keptSpace['Incoming']) === array() && $askedNames === (($keptDisk === 'cannot be asked') ? array() : array($keptBefore)));
  if ($uploadFound[$keptDisk][$keptLibrary] !== TRUE) $uploadFound[$keptDisk][$keptLibrary] = $uploadName.' '.$uploadReason.' '.strlen(keptReads($keptSpace['Tree'].'/upload', $keptFormat)).' bytes '.json_encode($askedNames).' '.implode(' ', $uploadSays);
  // A copy of one file, & then of a folder, whose second file is the one its disk is asked to keep.
  foreach (array('Copied.txt' => 1, 'Folder' => 2) as $copiedItem => $askedFrom) {
    $keptBefore = keptNames($keptSpace['Tree']);
    $askedNames = array();
    onShare($askedHooks($askedFrom));
    list ($copyOutcome, $copyName, $copyJudged) = plain\copyStorageItem($keptSettings, $bob, $keptDrive, array(), $copiedItem, $keptSpace, array(), 'refuse');
    $copySays = shareComplaints();
    onShare(array());
    $copiedTo = $keptSpace['Tree'].'/'.$copiedItem;
    $copyReads = ($copiedItem === 'Folder') ? array(keptReads($copiedTo.'/First.txt', $keptFormat), keptReads($copiedTo.'/Second.txt', $keptFormat)) : array(keptReads($copiedTo, $keptFormat));
    $copyWants = ($copiedItem === 'Folder') ? array($keptText.'first', $keptText.'second') : array($keptText);
    $copyWhole = ($copyOutcome === 'copied' && $copyName === $copiedItem && $copyReads === $copyWants && $copySays === array());
    $copyRefused = ($copyOutcome === 'unavailable' && $copyName === '' && keptNames($keptSpace['Tree']) === $keptBefore && count($copySays) === 1
      && preg_match('#^WARNING!!! A copy of the file '.preg_quote($keptDrive['Tree'], '#').'/[A-Za-z/]+\.txt could not be kept whole on its disk, at '.preg_quote($keptSpace['Incoming'], '#').'/[^ ]+, so it was not kept\.#', $copySays[0]) === 1);
    // Every file is asked of while nothing of the copy has a name yet. Where nobody can ask, nothing is.
    $askedTimes = ($keptDisk === 'cannot be asked') ? 0 : $askedFrom;
    $copyIsRight = (($diskKeeps ? $copyWhole : $copyRefused) && $copyJudged === TRUE && namesIn($keptSpace['Incoming']) === array() && $askedNames === array_fill(0, $askedTimes, $keptBefore));
    if (!$copyIsRight) $copyIsRight = $copyOutcome.' '.$copyName.' '.json_encode(array_map('strlen', $copyReads)).' '.json_encode($askedNames).' '.implode(' ', $copySays);
    if ($copiedItem === 'Folder') $folderFound[$keptDisk][$keptLibrary] = $copyIsRight;
    else $copyFound[$keptDisk][$keptLibrary] = $copyIsRight; }
  foreach (array_diff(namesIn($keptSpace['Tree']), array('List.txt')) as $keptName) setAside($keptSpace['Tree'].'/'.$keptName); }
check('an upload has its name only once the disk has said that it holds all of it, however the library keeps it', $uploadFound['keeps it'] === $keptEverywhere, json_encode($uploadFound['keeps it']));
check('& where the disk says it could not keep it, kept a part & said it kept it, or cannot be asked, it is answered upload-failed, which is a warning that says why, & nothing of it is left',
  $uploadFound['says it could not'] === $keptEverywhere && $uploadFound['loses a byte'] === $keptEverywhere && $uploadFound['cannot be asked'] === $keptEverywhere, json_encode($uploadFound));
check('a copy of a file, & of each file in a folder, is held to the disk the same way before any of it has a name', $keptDriveReady === TRUE && $copyFound['keeps it'] === $keptEverywhere
  && $folderFound['keeps it'] === $keptEverywhere, json_encode(array($copyFound['keeps it'], $folderFound['keeps it'])));
check('& one the disk does not hold all of is unavailable, which is a warning that names the file, & nothing of it is left, though the folder\'s first file was kept',
  $copyFound['says it could not'] === $keptEverywhere && $copyFound['loses a byte'] === $keptEverywhere && $copyFound['cannot be asked'] === $keptEverywhere && $folderFound['says it could not'] === $keptEverywhere
  && $folderFound['loses a byte'] === $keptEverywhere && $folderFound['cannot be asked'] === $keptEverywhere && (string)file_get_contents($keptDrive['Tree'].'/Copied.txt') === $keptText
  && namesIn($keptDrive['Tree'].'/Folder') === array('First.txt', 'Second.txt'), json_encode(array($copyFound, $folderFound)));

// A share with a clock of its own. A file has this server's time until it is renamed, & the share's after, unless it was given one, as a
// file did on 12/22/2026 where the share's clock was 7 seconds behind. Each write is longer than 1 MiB, because only then does a file's
// version hold its time.
$ShareTimed = array();
onShare(array('touch' => function ($arguments) { if (count($arguments) > 1) $GLOBALS['ShareTimed'][] = shareFileAt($arguments[0]); },
  'rename' => function ($arguments) { if (!in_array(shareFileAt($arguments[0]), $GLOBALS['ShareTimed'], TRUE)) touch((string)$arguments[0], (int)filemtime((string)$arguments[0]) - 7); clearstatcache(); }));
$clockVersions = array();
for ($clockTry = 1; $clockTry <= 3; $clockTry++) {
  list ($clockOutcome, $clockJudged, $clockVersion) = plain\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload($versionShort.'clock '.$clockTry, ($clockTry === 1) ? '' : $clockVersion));
  $clockVersions[] = $clockOutcome.' '.(($clockVersion !== '' && $clockVersion === storagePathVersion($listPath)) ? 'as it reads' : 'another'); }
onShare(array());
check('a file written on a share whose clock is not this server\'s reads back at the version its write was answered with, so a page that goes on writing it is never told somebody changed it',
  $clockVersions === array('written as it reads', 'written as it reads', 'written as it reads'), json_encode($clockVersions));

// A share that gives a file another inode number as it is renamed or read again, as an SMB share mounted with noserverino did on 12/22/2026.
$ShareMoves = 0;
$movingHooks = array('rename' => function ($arguments) { $GLOBALS['ShareMoves']++; });
foreach (array('lstat', 'fstat') as $statusCall) $movingHooks[$statusCall] = function ($arguments) use ($statusCall) {
  $movingStatus = @$statusCall($arguments[0]);
  if (is_array($movingStatus)) $movingStatus['ino'] += $GLOBALS['ShareMoves'];
  return array('answer', $movingStatus); };
onShare($movingHooks);
$movingVersions = array();
for ($movingTry = 1; $movingTry <= 3; $movingTry++) {
  list ($movingOutcome, $movingJudged, $movingVersion) = plain\writeStorageFileOver($storageSettings, $mounted, $bob, array(), 'List.txt', shareUpload('moving '.$movingTry, ($movingTry === 1) ? '' : $movingVersion));
  $ShareMoves++;
  $movingVersions[] = $movingOutcome.' '.(($movingVersion !== '' && $movingVersion === plain\storagePathVersion($listPath)) ? 'as it reads' : 'another'); }
$movingLeft = shareLockFiles();
onShare(array());
check('& so does one written where a file is given another inode number each time it is read again, as on an SMB share mounted with noserverino', $ShareMoves > 3 && $movingLeft === array()
  && $movingVersions === array('written as it reads', 'written as it reads', 'written as it reads') && (string)file_get_contents($listPath) === 'moving 3', json_encode($movingVersions));
$TestLog = array();

finish('test_storage');
