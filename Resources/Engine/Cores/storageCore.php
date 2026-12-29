<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProprietary Engine, Copyright on 11/27/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / File Information ...
// / v5.1.8.
// / The Storage Core, one of the Engine's cores, from v5.0.0.
// / It keeps what signed in users store, in libraries an administrator names, & is the only part of the Engine that reaches them.
// / A library is a folder an administrator lists, personal or shared. A personal library holds a space of its own for each user,
// / named for the account's random identifier, which nobody else reaches. A shared library is one tree every signed in user reads,
// / & which its administrator lets admins, everyone or nobody write.
// / A space holds its tree, a trash that what is deleted goes to & a folder an upload waits in, so deleting can be undone & an upload
// / is never half there. The trash is emptied after the number of days the administrator sets.
// / A name is kept exactly as its user wrote it. Every folder a request names is walked a name at a time, & a link is never followed.
// / A file leaves only through this core, read as it is sent & never copied where the web server serves it, so nothing stored is
// / ever served as a page, & it is decrypted as it is sent.
// / From v5.1.0, a library an administrator puts at the install level keeps every file it is given encrypted, by the
// / Encryption Core, with the installation's data key. An upload is encrypted as it is taken from where PHP kept it, a copy is
// / encrypted or decrypted as it goes from one library to another, & --storage --encrypt encrypts what a library already holds.
// / Each library records which data keys its files need, in Encryption in its own folder, & a file that names a key no library
// / records is read as exactly what was stored. See Documentation/ABOUT_ENCRYPTION.txt.
// / From v5.1.0 a personal library an administrator puts at the user level keeps every file it is given encrypted with its
// / user's own key, which only their sign in holds, & records which of their keys its files need in Encryption in their space. A page
// / asks for the files it held before to be sealed with the user's key a little at a time, & a file sealed with a key its user cannot
// / open is listed as locked. Whatever encrypts what a space holds takes the space's own lock, Encrypting.lock beside its incoming folder.
// / From v5.1.7 a library whose Compression is on, or offered & chosen by a space's user, has every file written to a space of it
// / at the install or the user level compressed as it is encrypted, by the Encryption Core, but a file whose name says it is compressed
// / already. What is there already is kept as it is. See Documentation/ABOUT_STORAGE.txt.
// / From v5.1.7 a page may keep a file in a personal space under a name it gives, as a new file or over one that is there, &
// / what it keeps that way is never put where the account's rules say, so an app keeps each file where it named it. A file written over
// / is renamed into place whole. See Documentation/ABOUT_APPS.txt.
// / Every write into a personal space is held to --User Storage Quota-- here, whether or not the listener runs, & every write is held
// / to --Storage Reserve--, on the disk the library is on.
// / The application pins it exactly via $RequiredStorageCoreVersion, & offers it with $EngineEnableStorage in its contract.
// / The Engine loads it with loadStorageCore() when a page asks a library for something, to sweep, to remove an account & for -v.
// / Error block 52000 through 52019 is reserved for the Storage Core.
// / See Documentation/ABOUT_STORAGE.txt.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by an application.
// / quickDie is not available here, because a component loaded directly has no core to
// / provide it. This is the one documented exception to quickDie being the only halt.
// / It names the Engine, as every other Engine core does.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! Engine-35000, A core component cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The version of this component. Read by the application without executing this file.
$StorageCoreVersion = 'v5.1.8';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to say whether a string may name a file or a folder in a library.
// / Accepts the name. Returns TRUE when it may.
// / A name is kept exactly as its user wrote it, so it is accepted whole or refused whole & never changed. sanitize() would change
// / one, so the kernel's sanitizePath() checks it instead, which refuses a control character & anything PHP would open as a stream.
// / A name is valid UTF-8 of 1 to 255 bytes, holds no slash, is neither a dot nor two, & neither begins nor ends with a space.
function storageNameIsUsable($itemName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameIsUsable = FALSE;
  $checkedName = '';
  $nameIsChecked = FALSE;
  if (is_string($itemName) && $itemName !== '' && strlen($itemName) <= 255) list ($checkedName, $nameIsChecked) = sanitizePath($itemName, FALSE);
  $NameIsUsable = ($nameIsChecked && $checkedName === $itemName && preg_match('//u', $itemName) === 1 && strpos($itemName, '/') === FALSE
    && $itemName !== '.' && $itemName !== '..' && trim($itemName, " \t") === $itemName);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $checkedName, $nameIsChecked, $itemName);
  return $NameIsUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a string may name a library.
// / Accepts the name. Returns TRUE when it may.
// / A library's name is 1 to 32 letters, digits, dashes & underscores, beginning with a letter or a digit, because it names a
// / folder in the data location & rides in every request a page sends. Every pattern this core holds a name to ends with D, so a
// / line break at the end of a name is refused rather than ignored.
function libraryNameIsUsable($libraryName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameIsUsable = FALSE;
  $NameIsUsable = (is_string($libraryName) && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,31}$/D', $libraryName) === 1);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryName);
  return $NameIsUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to turn the folder a request names into the names it is made of.
// / Accepts the folder as text, its names joined by slashes, with or without a slash at either end. Nothing names the top of the tree.
// / Returns whether every name may be used & the names, in that order.
// / A folder is at most 32 names deep & 4096 bytes long, & a slash beside another leaves an empty name, which is refused.
function storagePathNames($folderText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PathIsUsable = FALSE;
  $PathNames = array();
  $trimmedText = $pathName = '';
  if (is_string($folderText) && strlen($folderText) <= 4096) {
    $PathIsUsable = TRUE;
    $trimmedText = trim($folderText, '/');
    if ($trimmedText !== '') $PathNames = explode('/', $trimmedText);
    if (count($PathNames) > 32) $PathIsUsable = FALSE;
    foreach ($PathNames as $pathName) if (!storageNameIsUsable($pathName)) $PathIsUsable = FALSE; }
  if (!$PathIsUsable) $PathNames = array();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $trimmedText, $pathName, $folderText);
  return array($PathIsUsable, $PathNames); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say why a location an administrator gave a library cannot be used, or nothing where it can.
// / Accepts the location as it was written. Returns the reason, as the end of a sentence, or an empty string.
// / A library given a location of its own is kept out of the data location, the installation, the hosted location & the document
// / root, & out of every folder the operating system keeps its own files in, so nothing a user stores can be served, run or taken
// / for the Engine's own, or the host's. It is never one of the folders pathIsSafeToModifyRecursively() refuses, such as /srv itself.
// / Its location must already be a real folder, & is used as it is written, so a link is never followed to reach it.
function libraryLocationProblem($libraryLocation) {
  // / Set variables.
  global $DataRootLoc, $InstLoc, $HostedLoc, $EnableMemoryProtection;
  $LocationProblem = '';
  $writtenLocation = $checkedLocation = $resolvedLocation = $documentRoot = $systemFolder = '';
  $systemFolders = array('/bin', '/boot', '/dev', '/etc', '/lib', '/lib32', '/lib64', '/libx32', '/proc', '/root', '/run', '/sbin', '/sys', '/tmp', '/usr', '/var/tmp');
  $locationIsChecked = FALSE;
  $writtenLocation = is_string($libraryLocation) ? rtrim($libraryLocation, DIRECTORY_SEPARATOR) : '';
  if ($writtenLocation !== '') list ($checkedLocation, $locationIsChecked) = sanitizePath($writtenLocation, TRUE);
  $documentRoot = (string)applicationSetting('DocumentRoot', '');
  // / Where a location is is judged before whether it is there, so a location an administrator has yet to make is told what is wrong with it.
  if (!$locationIsChecked or $checkedLocation !== $writtenLocation) $LocationProblem = 'its location is not an absolute path without a part that is a dot, two dots or empty';
  else foreach ($systemFolders as $systemFolder) if ($LocationProblem === '' && pathHoldsPath($systemFolder, $writtenLocation)) $LocationProblem = 'its location '.$writtenLocation.' is in '.$systemFolder.', where the operating system keeps its own files';
  if ($LocationProblem !== '') $resolvedLocation = '';
  else if ((string)$DataRootLoc !== '' && (pathHoldsPath($DataRootLoc, $writtenLocation) or pathHoldsPath($writtenLocation, $DataRootLoc))) $LocationProblem = 'its location '.$writtenLocation.' is inside the data location or holds it. Leave its Location empty to keep it in the data location';
  else if ((string)$InstLoc !== '' && (pathHoldsPath($InstLoc, $writtenLocation) or pathHoldsPath($writtenLocation, $InstLoc))) $LocationProblem = 'its location '.$writtenLocation.' is inside the installation or holds it';
  else if ((string)$HostedLoc !== '' && (pathHoldsPath($HostedLoc, $writtenLocation) or pathHoldsPath($writtenLocation, $HostedLoc))) $LocationProblem = 'its location '.$writtenLocation.' is inside the hosted location or holds it, where the web server would serve it';
  else if (trim($documentRoot) !== '' && (pathHoldsPath($documentRoot, $writtenLocation) or pathHoldsPath($writtenLocation, $documentRoot))) $LocationProblem = 'its location '.$writtenLocation.' is inside the document root or holds it, where the web server would serve it';
  else {
    $resolvedLocation = (string)@realpath($writtenLocation);
    if ($resolvedLocation === '' or !is_dir($resolvedLocation)) $LocationProblem = 'its location '.$writtenLocation.' is not a folder';
    else if ($resolvedLocation !== $writtenLocation) $LocationProblem = 'its location '.$writtenLocation.' leads to '.$resolvedLocation.', & a link is never followed';
    else if (!pathIsSafeToModifyRecursively($writtenLocation)) $LocationProblem = 'its location '.$writtenLocation.' is a folder the operating system needs'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $writtenLocation, $checkedLocation, $resolvedLocation, $documentRoot, $systemFolder, $systemFolders, $locationIsChecked, $libraryLocation);
  return $LocationProblem; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say why one library an administrator listed cannot be used, or nothing where it can.
// / Accepts the library's name, its settings, the folder libraries are kept in & the roots of the libraries accepted before it.
// / Returns the reason & the library as this core keeps it, in that order.
// / Kind is personal or shared. Location is empty, which keeps the library in Libraries in the data location, or an absolute path.
// / Writers says who may write a shared library, & is admins, everyone or none. A personal library is written only by its owner.
// / Encryption is none, which keeps every file as it is given, or install, from v5.1.0, which keeps every file encrypted
// / with the installation's data key, or user, from v5.1.0, which keeps every file encrypted with its user's own key, & is
// / none where it is not set. It is the record's Level. Only a personal library may be at the user level, because only a space of
// / its own is sealed with one user's key, & a shared library is read by every user.
// / Two libraries never overlap, so a folder is never in two libraries at once.
function readLibrarySettings($libraryName, $librarySettings, $librariesFolder, $acceptedRoots) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LibraryProblem = '';
  $LibraryRecord = array();
  $libraryKind = $libraryLocation = $libraryWriters = $libraryRoot = $acceptedName = $acceptedRoot = '';
  $libraryLevel = 'none';
  if (is_array($librarySettings)) {
    $libraryKind = (isset($librarySettings['Kind']) && is_string($librarySettings['Kind'])) ? $librarySettings['Kind'] : '';
    $libraryLocation = (isset($librarySettings['Location']) && is_string($librarySettings['Location'])) ? rtrim($librarySettings['Location'], DIRECTORY_SEPARATOR) : '';
    $libraryWriters = (isset($librarySettings['Writers']) && is_string($librarySettings['Writers'])) ? $librarySettings['Writers'] : 'admins';
    $libraryLevel = isset($librarySettings['Encryption']) ? $librarySettings['Encryption'] : 'none'; }
  if (!libraryNameIsUsable($libraryName)) $LibraryProblem = 'its name is not 1 to 32 letters, digits, dashes & underscores beginning with a letter or a digit';
  else if (!is_array($librarySettings)) $LibraryProblem = 'it is not a list of settings';
  else if ($libraryKind !== 'personal' && $libraryKind !== 'shared') $LibraryProblem = 'its Kind is neither personal nor shared';
  else if ($libraryKind === 'shared' && !in_array($libraryWriters, array('admins', 'everyone', 'none'), TRUE)) $LibraryProblem = 'its Writers is not admins, everyone or none';
  else if (!in_array($libraryLevel, array('none', 'install', 'user'), TRUE)) $LibraryProblem = 'its Encryption is not none, install or user';
  else if ($libraryLevel === 'user' && $libraryKind !== 'personal') $LibraryProblem = 'its Encryption is user, which only a personal library may be';
  else if ($libraryLocation === '' && (string)$librariesFolder === '') $LibraryProblem = 'it has no Location, & this installation keeps no Libraries folder in its data location';
  else if ($libraryLocation !== '') $LibraryProblem = libraryLocationProblem($libraryLocation);
  if ($LibraryProblem === '') {
    $libraryRoot = ($libraryLocation === '') ? (string)$librariesFolder.DIRECTORY_SEPARATOR.$libraryName : $libraryLocation;
    foreach ($acceptedRoots as $acceptedName => $acceptedRoot) if ($LibraryProblem === '' && (pathHoldsPath($acceptedRoot, $libraryRoot) or pathHoldsPath($libraryRoot, $acceptedRoot))) $LibraryProblem = 'its location overlaps the library '.$acceptedName;
    if ($LibraryProblem === '') $LibraryRecord = array('Name' => (string)$libraryName, 'Kind' => $libraryKind, 'Root' => $libraryRoot, 'Placed' => ($libraryLocation === ''),
      'Writers' => ($libraryKind === 'shared' ? $libraryWriters : 'owner'), 'Level' => (string)$libraryLevel); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryKind, $libraryLocation, $libraryWriters, $libraryRoot, $acceptedName, $acceptedRoot, $libraryLevel, $libraryName, $librarySettings, $librariesFolder, $acceptedRoots);
  return array($LibraryProblem, $LibraryRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to rank a level of encryption, from v5.1.0.
// / Accepts the level's name. Returns 0 for none, 1 for install & 2 for user, & -1 for anything else.
// / A higher level never seals a file less than a lower one, so the levels a user may choose are compared by rank.
function storageLevelRank($levelName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LevelRank = -1;
  $levelRanks = array('none' => 0, 'install' => 1, 'user' => 2);
  if (is_string($levelName) && isset($levelRanks[$levelName])) $LevelRank = $levelRanks[$levelName];
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LevelRank is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $levelRanks, $levelName);
  return $LevelRank; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read how far an administrator lets the users of one library raise its encryption, from v5.1.0.
// / Accepts the library as readLibrarySettings() keeps it & its settings. Returns the highest level its users may choose & why the
// / setting naming it cannot be used, which is empty where it can, in that order.
// / EncryptionUpTo is none, install or user, & is no lower than Encryption, which is the lowest a user may choose. Only a personal
// / library may have one, because only a space of its own is a user's to choose for. Where it is not set, or cannot be used, the highest
// / is Encryption, so its users choose nothing & the library is used as it would be without it, because a setting that cannot be used
// / falls back before anything fails.
function readLibraryChoice($libraryRecord, $librarySettings) {
  // / Set variables.
  global $EnableMemoryProtection;
  $UpToLevel = 'none';
  $ChoiceProblem = '';
  $configuredLevel = NULL;
  $libraryLevel = 'none';
  $libraryLevel = (string)($libraryRecord['Level'] ?? 'none');
  $UpToLevel = $libraryLevel;
  if (is_array($librarySettings) && array_key_exists('EncryptionUpTo', $librarySettings)) $configuredLevel = $librarySettings['EncryptionUpTo'];
  if ($configuredLevel === NULL) $ChoiceProblem = '';
  else if ((string)($libraryRecord['Kind'] ?? '') !== 'personal') $ChoiceProblem = 'it has an EncryptionUpTo, which only a personal library may have';
  else if (storageLevelRank($configuredLevel) === -1) $ChoiceProblem = 'its EncryptionUpTo is not none, install or user';
  else if (storageLevelRank($configuredLevel) < storageLevelRank($libraryLevel)) $ChoiceProblem = 'its EncryptionUpTo is below its Encryption';
  else $UpToLevel = (string)$configuredLevel;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $UpToLevel & $ChoiceProblem are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $configuredLevel, $libraryLevel, $libraryRecord, $librarySettings);
  return array($UpToLevel, $ChoiceProblem); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read whether an administrator has one library's files compressed, from v5.1.7.
// / Accepts the library as readLibrarySettings() keeps it, with UpTo, & its settings. Returns off, on or offered, & why the setting
// / cannot be used, which is empty where it can, in that order.
// / Compression is off, which compresses nothing, on, which compresses every file written to a space of the library that is encrypted,
// / or offered, which lets each user turn it on for their own space, & is off where it is not set. Only a personal library may offer it,
// / because only a space of its own is a user's to choose for. A file is compressed only inside the encrypted format, so a library at
// / none whose users may raise it to no level compresses nothing, & a setting on it cannot be used. Where it cannot be used it is off,
// / because a setting that cannot be used falls back before anything fails, & off writes every file as it was written before.
function readLibraryCompression($libraryRecord, $librarySettings) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LibraryCompression = 'off';
  $CompressionProblem = '';
  $configuredCompression = NULL;
  if (is_array($librarySettings) && array_key_exists('Compression', $librarySettings)) $configuredCompression = $librarySettings['Compression'];
  if ($configuredCompression === NULL or $configuredCompression === 'off') $CompressionProblem = '';
  else if (!in_array($configuredCompression, array('on', 'offered'), TRUE)) $CompressionProblem = 'its Compression is not off, on or offered';
  else if ($configuredCompression === 'offered' && (string)($libraryRecord['Kind'] ?? '') !== 'personal') $CompressionProblem = 'its Compression is offered, which only a personal library may be';
  else if (storageLevelRank((string)($libraryRecord['UpTo'] ?? ($libraryRecord['Level'] ?? 'none'))) < 1) $CompressionProblem = 'it keeps no file encrypted, & a file is compressed only as it is encrypted';
  else $LibraryCompression = (string)$configuredCompression;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LibraryCompression & $CompressionProblem are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $configuredCompression, $libraryRecord, $librarySettings);
  return array($LibraryCompression, $CompressionProblem); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the levels of encryption the user of a space in one library may choose, from v5.1.0.
// / Accepts the library as the Storage Core keeps it. Returns the levels, lowest first, which are every level from its Encryption up to
// / its EncryptionUpTo where they differ, & none where they do not, so a library that offers no choice lists nothing.
function libraryLevelChoices($libraryRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LevelChoices = array();
  $lowestRank = $highestRank = -1;
  $levelName = '';
  $lowestRank = storageLevelRank((string)($libraryRecord['Level'] ?? 'none'));
  $highestRank = storageLevelRank((string)($libraryRecord['UpTo'] ?? ($libraryRecord['Level'] ?? 'none')));
  if ((string)($libraryRecord['Kind'] ?? '') === 'personal' && $lowestRank >= 0 && $highestRank > $lowestRank) {
    foreach (array('none', 'install', 'user') as $levelName) if (storageLevelRank($levelName) >= $lowestRank && storageLevelRank($levelName) <= $highestRank) $LevelChoices[] = $levelName; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LevelChoices is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $lowestRank, $highestRank, $levelName, $libraryRecord);
  return $LevelChoices; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this server can keep files at a level of encryption, from v5.1.0.
// / Accepts the level. Returns TRUE for none, for install where the Encryption Core can encrypt, & for user where PHP's sodium extension
// / offers what a user's key needs as well, so a user is never offered a level whose files could not be written.
function storageLevelIsUsable($levelName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LevelIsUsable = FALSE;
  if ((string)$levelName === 'none') $LevelIsUsable = TRUE;
  else if ((string)$levelName === 'install') $LevelIsUsable = storageEncryptionIsLoaded();
  else if ((string)$levelName === 'user') $LevelIsUsable = (storageEncryptionIsLoaded() && function_exists('userKeysAreAvailable') && userKeysAreAvailable());
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LevelIsUsable is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $levelName);
  return $LevelIsUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the file the user of a personal space records the level of encryption they chose in, from v5.1.0.
// / Accepts the space's own folder. Returns the path, which is Level in it, beside the record of the keys its files need.
function storageLevelPath($spaceFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LevelPath = '';
  if ((string)$spaceFolder !== '') $LevelPath = rtrim((string)$spaceFolder, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Level';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $spaceFolder);
  return $LevelPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the level of encryption the files of a personal space are written at, from v5.1.0.
// / Accepts the library as the Storage Core keeps it & the space's own folder. Returns the level.
// / A library whose users may choose reads the level its user chose from the space's Level, & holds it between the library's Encryption
// / & EncryptionUpTo, so a level an administrator no longer allows is never used. A space whose user chose nothing is at Encryption.
// / A record that cannot be read, because it is a link, is not a plain file or names no level, is taken as the highest level the
// / library allows, with a warning once in a process, so a damaged one never leaves a file less protected than its user may have
// / chosen. Choosing a level writes it again. Nothing is made, so a space that is not there yet is at Encryption.
function storageSpaceLevel($libraryRecord, $spaceFolder) {
  // / Set variables.
  global $StorageLevelsWarned, $EnableMemoryProtection;
  $SpaceLevel = 'none';
  $levelPath = $recordText = $readNotice = $recordedLevel = $highestLevel = '';
  $recordWasLoaded = $recordIsThere = FALSE;
  if (!isset($StorageLevelsWarned) or !is_array($StorageLevelsWarned)) $StorageLevelsWarned = array();
  $SpaceLevel = (string)($libraryRecord['Level'] ?? 'none');
  $highestLevel = (string)($libraryRecord['UpTo'] ?? $SpaceLevel);
  if (count(libraryLevelChoices($libraryRecord)) > 0) $levelPath = storageLevelPath($spaceFolder);
  if ($levelPath !== '') {
    clearstatcache(TRUE, $levelPath);
    $recordIsThere = (file_exists($levelPath) or is_link($levelPath)); }
  if ($recordIsThere) list ($recordWasLoaded, $recordText, $readNotice) = readFileWithoutFollowing($levelPath, 64);
  if ($recordWasLoaded) $recordedLevel = (string)preg_replace('/\n\z/', '', (string)$recordText, 1);
  if ($recordIsThere && storageLevelRank($recordedLevel) === -1) {
    $SpaceLevel = $highestLevel;
    if (!isset($StorageLevelsWarned[$levelPath])) warningEntry('The level of encryption chosen for a space in the library '.printableText((string)($libraryRecord['Name'] ?? ''), TRUE).', at '.$levelPath.', cannot be read, so its files are written at the '.$highestLevel.' level, the highest its users may choose. Choosing a level in Settings records it again.');
    $StorageLevelsWarned[$levelPath] = TRUE; }
  else if ($recordIsThere && storageLevelRank($recordedLevel) > storageLevelRank($highestLevel)) $SpaceLevel = $highestLevel;
  else if ($recordIsThere && storageLevelRank($recordedLevel) > storageLevelRank($SpaceLevel)) $SpaceLevel = $recordedLevel;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SpaceLevel is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $levelPath, $recordText, $readNotice, $recordedLevel, $highestLevel, $recordWasLoaded, $recordIsThere, $libraryRecord, $spaceFolder);
  return $SpaceLevel; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the file the user of a personal space records whether they chose to compress it in, from v5.1.7.
// / Accepts the space's own folder. Returns the path, which is Compression in it, beside Level.
function storageCompressionPath($spaceFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CompressionPath = '';
  if ((string)$spaceFolder !== '') $CompressionPath = rtrim((string)$spaceFolder, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Compression';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $spaceFolder);
  return $CompressionPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read whether the user of a personal space chose to compress it, where its library offers that, from v5.1.7.
// / Accepts the space's own folder. Returns TRUE where Compression in it says on.
// / A space whose user chose nothing is not compressed. A record that cannot be read, because it is a link, is not a plain file or says
// / neither on nor off, is taken as off, with a warning once in a process, because compressing what a user never chose to is the change
// / a damaged record must not make. Choosing in Settings writes it again. Nothing is made.
function storageCompressionIsChosen($spaceFolder) {
  // / Set variables.
  global $StorageCompressionWarned, $EnableMemoryProtection;
  $CompressionIsChosen = FALSE;
  $choicePath = $recordText = $readNotice = $recordedChoice = '';
  $recordWasLoaded = $recordIsThere = FALSE;
  if (!isset($StorageCompressionWarned) or !is_array($StorageCompressionWarned)) $StorageCompressionWarned = array();
  $choicePath = storageCompressionPath($spaceFolder);
  if ($choicePath !== '') {
    clearstatcache(TRUE, $choicePath);
    $recordIsThere = (file_exists($choicePath) or is_link($choicePath)); }
  if ($recordIsThere) list ($recordWasLoaded, $recordText, $readNotice) = readFileWithoutFollowing($choicePath, 64);
  if ($recordWasLoaded) $recordedChoice = (string)preg_replace('/\n\z/', '', (string)$recordText, 1);
  if ($recordIsThere && $recordedChoice !== 'on' && $recordedChoice !== 'off') {
    if (!isset($StorageCompressionWarned[$choicePath])) warningEntry('Whether a space chose to be compressed, at '.$choicePath.', cannot be read, so what is written to it is not compressed. Choosing in Settings records it again.');
    $StorageCompressionWarned[$choicePath] = TRUE; }
  $CompressionIsChosen = ($recordedChoice === 'on');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CompressionIsChosen is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $choicePath, $recordText, $readNotice, $recordedChoice, $recordWasLoaded, $recordIsThere, $spaceFolder);
  return $CompressionIsChosen; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether what is written to a space is compressed, from v5.1.7.
// / Accepts the library as the Storage Core keeps it, the space's own folder, which is empty for a shared one, & the level the space is at.
// / Returns TRUE where the space is at the install or the user level & its library's Compression is on, or is offered & its user chose
// / it, as storageCompressionIsChosen() reads it. A space at none is never compressed, because a file is compressed only as it is encrypted.
function storageSpaceCompresses($libraryRecord, $spaceFolder, $spaceLevel) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SpaceCompresses = FALSE;
  $libraryCompression = '';
  $libraryCompression = (string)($libraryRecord['Compression'] ?? 'off');
  if (storageLevelRank((string)$spaceLevel) >= 1 && $libraryCompression === 'on') $SpaceCompresses = TRUE;
  else if (storageLevelRank((string)$spaceLevel) >= 1 && $libraryCompression === 'offered' && (string)$spaceFolder !== '') $SpaceCompresses = storageCompressionIsChosen($spaceFolder);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SpaceCompresses is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryCompression, $libraryRecord, $spaceFolder, $spaceLevel);
  return $SpaceCompresses; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a file's name says it is kept in a form that is compressed already, from v5.1.7.
// / Accepts the name its user gave it. Returns TRUE where it ends in the extension of a picture, a sound, a film, an archive or a document
// / that is a compressed container, which deflate would only spend time on.
// / Such a file is written uncompressed, without trying, & any other is tried, so a name that is wrong costs only the time of a try.
function storageCompressionSkips($fileName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameIsSkipped = FALSE;
  $fileExtension = '';
  $skippedExtensions = array('jpg', 'jpeg', 'jpe', 'jfif', 'png', 'apng', 'gif', 'webp', 'heic', 'heif', 'avif', 'jxl', 'jp2', 'mp4', 'm4v', 'mkv', 'webm', 'mov', 'avi', 'wmv', 'flv',
    'mpg', 'mpeg', 'm2ts', 'mts', 'ts', '3gp', 'ogv', 'mp3', 'm4a', 'm4b', 'aac', 'ogg', 'oga', 'opus', 'flac', 'wma', 'zip', '7z', 'rar', 'gz', 'tgz', 'bz2', 'tbz2', 'xz', 'txz', 'zst',
    'lz', 'lzma', 'lz4', 'br', 'cab', 'jar', 'apk', 'ipa', 'xpi', 'whl', 'deb', 'rpm', 'epub', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'odg', 'cbz', 'cbr');
  if (is_string($fileName) && strrpos($fileName, '.') !== FALSE) $fileExtension = strtolower((string)substr($fileName, strrpos($fileName, '.') + 1));
  $NameIsSkipped = ($fileExtension !== '' && in_array($fileExtension, $skippedExtensions, TRUE));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NameIsSkipped is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $fileExtension, $skippedExtensions, $fileName);
  return $NameIsSkipped; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read what the application & its administrator say about storage.
// / Accepts whether to warn about what cannot be used. -v warns about nothing, because -v changes nothing.
// / Returns the settings, keyed by what this core calls them, & a sanity check, in that order.
// / Each setting is read through applicationSetting(), so this core never knows what the application calls one.
// / A library that cannot be used is left out & named, & the others are kept. Where none can be used, the library this core falls
// / back to is Drive, a personal library in the data location, which configuration cannot overwrite.
// / The trash is emptied after the days TrashLifetime names, 0 for never, & a value that is not a whole number up to 3650 is 30.
// / Each message names a setting in plain words, from v5.0.0, because the Engine cannot know the label an application gives it.
// / Each library's UpTo is the highest level its users may choose, from v5.1.0, & UpToProblem why its EncryptionUpTo cannot
// / be used, as readLibraryChoice() says, which is a warning & leaves the library used as it would be without it.
// / From v5.1.7 each library's Compression is off, on or offered, & CompressionProblem why its Compression cannot be used,
// / as readLibraryCompression() says, which is a warning & leaves its files written uncompressed.
// / Returns a sanity check, because it is longer than 35 lines. The settings are whole when at least one library can be used.
function storageSettings($reportProblems) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StorageSettings = array();
  $SettingsAreWhole = FALSE;
  $defaultLibraries = array('Drive' => array('Kind' => 'personal', 'Location' => ''));
  $defaultTrashDays = 30;
  $configuredLibraries = $libraryRecord = $acceptedRoots = $librarySettings = array();
  $libraryName = $libraryProblem = $librariesFolder = '';
  $trashSetting = $quotaSetting = $reserveSetting = 0;
  $librariesFolder = rtrim((string)applicationSetting('LibraryLocation', ''), DIRECTORY_SEPARATOR);
  $configuredLibraries = applicationSetting('StorageLibraries', $defaultLibraries);
  if (!is_array($configuredLibraries) or count($configuredLibraries) === 0) {
    if ($reportProblems === TRUE) warningEntry('No library is listed, so the library this installation falls back to, Drive, is used.');
    $configuredLibraries = $defaultLibraries; }
  $StorageSettings = array('LibraryLoc' => $librariesFolder, 'Libraries' => array(), 'Refused' => array(), 'UserLoc' => rtrim((string)applicationSetting('UserLocation', ''), DIRECTORY_SEPARATOR),
    'TrashDays' => $defaultTrashDays, 'QuotaBytes' => 0, 'ReserveBytes' => 0);
  foreach ($configuredLibraries as $libraryName => $librarySettings) {
    list ($libraryProblem, $libraryRecord) = readLibrarySettings($libraryName, $librarySettings, $librariesFolder, $acceptedRoots);
    if ($libraryProblem !== '') {
      $StorageSettings['Refused'][printableText((string)$libraryName, TRUE)] = $libraryProblem;
      if ($reportProblems === TRUE) warningEntry('The library '.printableText((string)$libraryName, TRUE).' could not be used, because '.$libraryProblem.'.'); }
    else {
      list ($libraryRecord['UpTo'], $libraryRecord['UpToProblem']) = readLibraryChoice($libraryRecord, $librarySettings);
      if ($reportProblems === TRUE && $libraryRecord['UpToProblem'] !== '') warningEntry('The users of the library '.$libraryRecord['Name'].' may choose no level of encryption, because '.$libraryRecord['UpToProblem'].'.');
      list ($libraryRecord['Compression'], $libraryRecord['CompressionProblem']) = readLibraryCompression($libraryRecord, $librarySettings);
      if ($reportProblems === TRUE && $libraryRecord['CompressionProblem'] !== '') warningEntry('Nothing written to the library '.$libraryRecord['Name'].' is compressed, because '.$libraryRecord['CompressionProblem'].'.');
      $StorageSettings['Libraries'][$libraryRecord['Name']] = $libraryRecord;
      $acceptedRoots[$libraryRecord['Name']] = $libraryRecord['Root']; } }
  if (count($StorageSettings['Libraries']) === 0 && $configuredLibraries !== $defaultLibraries) {
    if ($reportProblems === TRUE) warningEntry('No library listed could be used, so the library this installation falls back to, Drive, is used.');
    list ($libraryProblem, $libraryRecord) = readLibrarySettings('Drive', $defaultLibraries['Drive'], $librariesFolder, array());
    if ($libraryProblem === '') list ($libraryRecord['UpTo'], $libraryRecord['UpToProblem']) = readLibraryChoice($libraryRecord, $defaultLibraries['Drive']);
    if ($libraryProblem === '') list ($libraryRecord['Compression'], $libraryRecord['CompressionProblem']) = readLibraryCompression($libraryRecord, $defaultLibraries['Drive']);
    if ($libraryProblem === '') $StorageSettings['Libraries']['Drive'] = $libraryRecord; }
  $trashSetting = applicationSetting('TrashLifetime', $defaultTrashDays);
  if (is_string($trashSetting) && ctype_digit($trashSetting)) $trashSetting = (int)$trashSetting;
  if (is_int($trashSetting) && $trashSetting >= 0 && $trashSetting <= 3650) $StorageSettings['TrashDays'] = $trashSetting;
  else if ($reportProblems === TRUE) warningEntry('The trash lifetime is not a whole number of days from 0 to 3650, so the trash is emptied after '.$defaultTrashDays.' days.');
  $quotaSetting = max(0, (int)applicationSetting('UserStorageQuota', 1024));
  $reserveSetting = max(0, (int)applicationSetting('StorageReserveMegabytes', 1024));
  $StorageSettings['QuotaBytes'] = $quotaSetting * 1048576;
  $StorageSettings['ReserveBytes'] = $reserveSetting * 1048576;
  $SettingsAreWhole = (count($StorageSettings['Libraries']) > 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $defaultLibraries, $defaultTrashDays, $configuredLibraries, $libraryRecord, $acceptedRoots, $librarySettings, $libraryName, $libraryProblem, $librariesFolder, $trashSetting, $quotaSetting, $reserveSetting, $reportProblems);
  return array($StorageSettings, $SettingsAreWhole); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a folder this core keeps, where it is missing.
// / Accepts the folder. Returns TRUE when it is a real folder the web server account may write.
// / A folder is made private, & something at its name that is not a folder, a link included, is never used.
function makeStorageFolder($folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderIsReady = FALSE;
  $folderStatus = array();
  clearstatcache(TRUE, $folderPath);
  if (!file_exists($folderPath) && !is_link($folderPath)) @mkdir($folderPath, 0700);
  clearstatcache(TRUE, $folderPath);
  $folderStatus = @lstat($folderPath);
  $FolderIsReady = (is_array($folderStatus) && ((int)$folderStatus['mode'] & 0170000) === 0040000 && is_writable($folderPath));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderStatus, $folderPath);
  return $FolderIsReady; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a signed in account may write a library.
// / Accepts the library as this core keeps it & the account. Returns TRUE when it may.
// / A personal library is written by its owner, & a shared one by admins, by everyone or by nobody, as its Writers says.
function libraryIsWritableBy($libraryRecord, $storageAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $MayWrite = FALSE;
  $accountRole = '';
  $accountRole = (string)($storageAccount['Role'] ?? '');
  if (($libraryRecord['Kind'] ?? '') === 'personal') $MayWrite = TRUE;
  else if (($libraryRecord['Writers'] ?? '') === 'everyone') $MayWrite = TRUE;
  else if (($libraryRecord['Writers'] ?? '') === 'admins') $MayWrite = ($accountRole === 'admin');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountRole, $libraryRecord, $storageAccount);
  return $MayWrite; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a signed in account may empty a library's trash, & take anything in it out for good.
// / Accepts the library as this core keeps it & the account. Returns TRUE when it may.
// / A user empties their own trash. In a shared library only an admin may, so a user who may write it can delete & restore, & take
// / out for good only what they alone added, which trashRecordIsPurgeable() decides, & what they delete of anybody else's can
// / still be put back until the trash lets it go.
function libraryIsPurgeableBy($libraryRecord, $storageAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $MayPurge = FALSE;
  $MayPurge = (($libraryRecord['Kind'] ?? '') === 'personal' or (libraryIsWritableBy($libraryRecord, $storageAccount) && (string)($storageAccount['Role'] ?? '') === 'admin'));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryRecord, $storageAccount);
  return $MayPurge; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the folder this core keeps at the top of a shared library, for its trash, what is still being written & who
// / added what. Accepts nothing. Returns the name, a dot & the application's name in the form the Engine gives every name on disk,
// / as .hrcloud3. It is the application's identity from its contract, never the name an administrator gives an installation, so it
// / never moves, & each application on the Engine that shares one folder as a library keeps a folder of its own there.
function storageKeptName() {
  // / Set variables.
  $KeptName = '';
  $KeptName = '.'.engineApplicationSlug();
  return $KeptName; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the file a library records which data keys its files need in, from v5.1.0.
// / Accepts the library's folder. Returns the path, which is Encryption in the folder storageKeptName() names at its top.
// / It is beside the library's files, so a backup of the library carries it, & -fp reads it before it makes a data key.
function storageKeyRecordPath($libraryRoot) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyRecordPath = '';
  $KeyRecordPath = rtrim((string)$libraryRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.storageKeptName().DIRECTORY_SEPARATOR.'Encryption';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryRoot);
  return $KeyRecordPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write one of the small records this core keeps, whole, from v5.1.0.
// / Accepts the record's path, its text & whether it must be on the disk before it takes its name. Returns TRUE when it took its name.
// / It is written under a name of its own beside the record, a dot, the record's name, a name storageEntryName() makes & .part, &
// / renamed over the record, so it is never half written, & a link put at the record's name is replaced rather than written through.
// / A record whose loss would cost more than a walk is on the disk before it takes its name, so a power cut cannot leave the name
// / holding nothing, because PHP has fsync() from 8.1, the oldest PHP this runs on from v5.1.0. A part that could not be
// / written whole is taken away.
// / An SMB share may refuse to rename it over a record something is reading, & then takes that record away as it is closed, though it reads
// / as it was until then. A record is read whole at once, so from v5.1.8 the rename is tried again, for about two seconds, until
// / the part has the name.
function writeStorageRecord($recordPath, $recordText, $mustBeOnDisk) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordWasWritten = FALSE;
  $partPath = '';
  $partHandle = NULL;
  $partWasWritten = FALSE;
  $writeTries = 0;
  if ((string)$recordPath !== '' && is_string($recordText)) {
    $partPath = dirname((string)$recordPath).DIRECTORY_SEPARATOR.'.'.basename((string)$recordPath).'.'.storageEntryName().'.part';
    $partHandle = @fopen($partPath, 'xb'); }
  if (is_resource($partHandle)) {
    @chmod($partPath, 0600);
    $partWasWritten = (@fwrite($partHandle, $recordText) === strlen($recordText) && @fflush($partHandle));
    if ($partWasWritten && $mustBeOnDisk === TRUE && function_exists('fsync')) $partWasWritten = @fsync($partHandle);
    if (!@fclose($partHandle)) $partWasWritten = FALSE;
    while ($partWasWritten && !$RecordWasWritten && $writeTries < 100) {
      if ($writeTries > 0) usleep(20000);
      $writeTries++;
      redeclare($RecordWasWritten, @rename($partPath, (string)$recordPath)); }
    if (!$RecordWasWritten) @unlink($partPath); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RecordWasWritten is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $partPath, $partHandle, $partWasWritten, $writeTries, $recordPath, $recordText, $mustBeOnDisk);
  return $RecordWasWritten; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read which data keys a library's files need, from the record it keeps of them, from v5.1.0.
// / Accepts the record's path. Returns whether it was read & the identifiers it names, in that order.
// / A library that has never had a file encrypted keeps no record, which is read as naming none where the folder it would be in is not
// / there either, or is a folder this account can look in. A record that is a link, is not a plain file with one name, or holds anything
// / but one identifier to a line, is not read, & nor is one in a folder that cannot be entered or that is something else, so a damaged
// / one never leads a file to be taken for plain where it is encrypted, or the other way round.
function readStorageKeyIds($keyRecordPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordWasRead = FALSE;
  $KeyIds = array();
  // / Each status is what lstat hands back, which is FALSE until the record or its folder is found.
  $recordStatus = $folderStatus = FALSE;
  $recordText = $readNotice = $recordLine = '';
  $recordWasLoaded = FALSE;
  $recordLines = array();
  if ((string)$keyRecordPath !== '') {
    clearstatcache(TRUE, (string)$keyRecordPath);
    $recordStatus = @lstat((string)$keyRecordPath);
    if (!is_array($recordStatus)) $folderStatus = @lstat(dirname((string)$keyRecordPath)); }
  if (!is_array($recordStatus)) $RecordWasRead = (!is_array($folderStatus) or (((int)$folderStatus['mode'] & 0170000) === 0040000 && @is_executable(dirname((string)$keyRecordPath))));
  else {
    // / A record names 256 keys at most, of 23 bytes a line, so 8192 bytes holds the longest one whole.
    list ($recordWasLoaded, $recordText, $readNotice) = readFileWithoutFollowing((string)$keyRecordPath, 8192);
    if ($recordWasLoaded && preg_match('/\A(?:KeyId [a-f0-9]{16}\n){1,256}\z/', (string)$recordText) === 1) {
      $recordLines = explode("\n", trim((string)$recordText));
      foreach ($recordLines as $recordLine) if (!in_array(substr($recordLine, 6), $KeyIds, TRUE)) $KeyIds[] = substr($recordLine, 6);
      $RecordWasRead = TRUE; } }
  if (!$RecordWasRead) $KeyIds = array();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RecordWasRead & $KeyIds are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $recordStatus, $folderStatus, $recordText, $readNotice, $recordLine, $recordWasLoaded, $recordLines, $keyRecordPath);
  return array($RecordWasRead, $KeyIds); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to record that a library holds files a data key encrypted, before the first of them is put in place, from v5.1.0.
// / Accepts the record's path & the key's identifier. Returns TRUE when the record names the key, which it never does past 256 keys.
// / The folder storageKeptName() names is made at the top of a personal library the first time, as it is at the top of a shared one.
// / A record is written whole by writeStorageRecord(), & is on the disk before it takes its name, so a power cut cannot leave a library
// / holding files a key encrypted & a record that names no key. A record that cannot be read, a link at its name among them, is never
// / written, so nothing it named is ever lost. Every identifier it named before is kept.
function recordStorageKeyId($keyRecordPath, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyIsRecorded = FALSE;
  $recordWasRead = $folderIsReady = $partWasWritten = FALSE;
  $recordedIds = array();
  $recordText = $recordId = '';
  if (preg_match('/^[a-f0-9]{16}$/D', (string)$keyId) === 1 && (string)$keyRecordPath !== '') list ($recordWasRead, $recordedIds) = readStorageKeyIds($keyRecordPath);
  if ($recordWasRead && in_array((string)$keyId, $recordedIds, TRUE)) $KeyIsRecorded = TRUE;
  // / A record that names 256 keys already is full, because a longer one would not be read.
  else if ($recordWasRead && count($recordedIds) < 256) {
    $folderIsReady = makeStorageFolder(dirname((string)$keyRecordPath));
    $recordedIds[] = (string)$keyId;
    foreach ($recordedIds as $recordId) $recordText .= 'KeyId '.$recordId."\n";
    if ($folderIsReady) $partWasWritten = writeStorageRecord((string)$keyRecordPath, $recordText, TRUE);
    list ($recordWasRead, $recordedIds) = readStorageKeyIds($keyRecordPath);
    $KeyIsRecorded = ($recordWasRead && in_array((string)$keyId, $recordedIds, TRUE)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $recordWasRead, $folderIsReady, $partWasWritten, $recordedIds, $recordText, $recordId, $keyRecordPath, $keyId);
  return $KeyIsRecorded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load the Encryption Core where a library needs it, & say whether it can encrypt & decrypt, from v5.1.0.
// / Accepts nothing. Returns TRUE where it is loaded & PHP's sodium extension offers everything it uses.
// / The Engine loads it, at the version the application pins, as it loads every core, & an application that pins none has none.
function storageEncryptionIsLoaded() {
  // / Set variables.
  global $EnableMemoryProtection;
  $EncryptionIsLoaded = FALSE;
  $coreIsLoaded = FALSE;
  if (!function_exists('encryptionFormat') && function_exists('loadEncryptionCore')) list ($coreIsLoaded) = loadEncryptionCore();
  $EncryptionIsLoaded = (function_exists('encryptionFormat') && function_exists('encryptionIsAvailable') && encryptionIsAvailable());
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coreIsLoaded);
  return $EncryptionIsLoaded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether what is written to a library can be compressed, from v5.1.7.
// / Accepts the library's name. Returns TRUE where the Encryption Core is loaded & can encrypt, & PHP's zlib extension is here, as
// / compressionIsAvailable() says.
// / Where it cannot, a write to a space that compresses is written uncompressed, which is read as every file was before, & that is a
// / warning once in a process for each library.
function storageCompressionIsLoaded($libraryName) {
  // / Set variables.
  global $StorageCompressionMissing, $EnableMemoryProtection;
  $CompressionIsLoaded = FALSE;
  if (!isset($StorageCompressionMissing) or !is_array($StorageCompressionMissing)) $StorageCompressionMissing = array();
  $CompressionIsLoaded = (storageEncryptionIsLoaded() && function_exists('compressionIsAvailable') && function_exists('compressFileStream') && compressionIsAvailable());
  if (!$CompressionIsLoaded && !isset($StorageCompressionMissing[(string)$libraryName])) warningEntry('What is written to the library '.printableText((string)$libraryName, TRUE).' is not compressed, because PHP\'s zlib extension is not loaded. Run -v to see what is missing.');
  if (!$CompressionIsLoaded) $StorageCompressionMissing[(string)$libraryName] = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CompressionIsLoaded is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryName);
  return $CompressionIsLoaded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a file is compressed where this PHP cannot read one, & to raise error 53008 where it is, from v5.1.7.
// / Accepts the file's header, as the Encryption Core describes it, & the file's path. Returns TRUE where its header names the compressed
// / version & PHP's zlib extension is not loaded, so nothing it holds can be read.
// / Such a file is whole, & is answered unavailable rather than damaged, because loading PHP's zlib extension is all it needs.
function storedFileNeedsCompression($encryptionHeader, $filePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileNeedsCompression = FALSE;
  $encryptionFormat = array();
  if (function_exists('encryptionFormat')) $encryptionFormat = encryptionFormat();
  if (isset($encryptionFormat['CompressedVersion']) && is_array($encryptionHeader) && (int)($encryptionHeader['Version'] ?? 0) === (int)$encryptionFormat['CompressedVersion'])
    $FileNeedsCompression = !(function_exists('compressionIsAvailable') && compressionIsAvailable());
  if ($FileNeedsCompression) errorEntry('The file '.printableText((string)$filePath, TRUE).' is compressed, & PHP\'s zlib extension is not loaded, so it could not be read. Install or enable it, then run -v.', 53008, FALSE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FileNeedsCompression is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $encryptionHeader, $filePath);
  return $FileNeedsCompression; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the installation's data key for something a library does with an encrypted file, from v5.1.0.
// / Accepts nothing. Returns whether it was read, the key & its identifier, in that order.
// / An Encryption Core or a sodium extension that is not there is error 53000, & a key that cannot be read is error 53001. Neither
// / halts, because a library that encrypts nothing still works, & whatever asked is answered unavailable.
function storageDataKey() {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyWasRead = FALSE;
  $DataKey = $KeyId = '';
  $keyFinding = '';
  $keyIsJudged = FALSE;
  if (!storageEncryptionIsLoaded()) errorEntry('A library needs the Encryption Core, & it or PHP\'s sodium extension is unavailable, so no encrypted file can be written or read. Run -v to see which.', 53000, FALSE);
  else {
    list ($KeyWasRead, $DataKey, $KeyId, $keyFinding, $keyIsJudged) = readDataKey();
    if (!$keyIsJudged) $KeyWasRead = FALSE;
    if (!$KeyWasRead) errorEntry('The data key is '.($keyFinding === '' ? 'unusable' : $keyFinding).', so no encrypted file can be written or read. Run -fp as root, which makes it or says what is wrong with it.', 53001, FALSE); }
  if (!$KeyWasRead) {
    purgeSensitiveMemory($EnableMemoryProtection, $DataKey, $KeyId);
    $DataKey = $KeyId = ''; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyWasRead, $DataKey & $KeyId are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $keyFinding, $keyIsJudged);
  return array($KeyWasRead, $DataKey, $KeyId); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a library here is at the user level & its users' keys can be kept, from v5.1.0.
// / Accepts nothing. Returns TRUE where a library an administrator listed is at the user level, or lets its users raise it to the user
// / level from v5.1.0, & the Encryption Core offers every key a user's key needs. The Authentication Core asks, as a user signs
// / in, whether to give them a key of their own, so one who raises a library to the user level has a key to seal its files with.
function storageUserLevelIsOffered() {
  // / Set variables.
  global $EnableMemoryProtection;
  $LevelIsOffered = FALSE;
  $storageSettings = $libraryRecord = array();
  $settingsAreWhole = FALSE;
  list ($storageSettings, $settingsAreWhole) = storageSettings(FALSE);
  foreach ($storageSettings['Libraries'] as $libraryRecord) if ((string)($libraryRecord['Level'] ?? 'none') === 'user' or (string)($libraryRecord['UpTo'] ?? 'none') === 'user') $LevelIsOffered = TRUE;
  if ($LevelIsOffered) $LevelIsOffered = (storageEncryptionIsLoaded() && function_exists('userKeysAreAvailable') && userKeysAreAvailable());
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSettings, $libraryRecord, $settingsAreWhole);
  return $LevelIsOffered; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read which keys the files of a space need, from the records its library & the space itself keep, from v5.1.0.
// / Accepts the space. Returns whether both records were read, every identifier either names, those the space's own record names & the
// / path of the record that could not be read, which is empty where both were, in that order.
// / A library records the data keys its files need, & a personal space records its user's keys, in Encryption in the space's own folder,
// / because only its user's keys seal anything in it. A file whose key neither records is read as exactly what was stored, so a record
// / that cannot be read leaves nothing to say which files are encrypted.
function storageKeyIds($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $IdsWereRead = FALSE;
  $KnownIds = $SpaceIds = array();
  $UnreadRecord = '';
  $libraryWasRead = $spaceWasRead = FALSE;
  $libraryIds = array();
  $keyId = '';
  list ($libraryWasRead, $libraryIds) = readStorageKeyIds((string)($storageSpace['KeyRecord'] ?? ''));
  list ($spaceWasRead, $SpaceIds) = readStorageKeyIds((string)($storageSpace['SpaceKeyRecord'] ?? ''));
  $IdsWereRead = ($libraryWasRead && $spaceWasRead);
  if (!$libraryWasRead) $UnreadRecord = (string)($storageSpace['KeyRecord'] ?? '');
  else if (!$spaceWasRead) $UnreadRecord = (string)($storageSpace['SpaceKeyRecord'] ?? '');
  if ($IdsWereRead) {
    $KnownIds = $libraryIds;
    foreach ($SpaceIds as $keyId) if (!in_array($keyId, $KnownIds, TRUE)) $KnownIds[] = $keyId; }
  else list ($KnownIds, $SpaceIds) = array(array(), array());
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $IdsWereRead, $KnownIds, $SpaceIds & $UnreadRecord are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryWasRead, $spaceWasRead, $libraryIds, $keyId, $storageSpace);
  return array($IdsWereRead, $KnownIds, $SpaceIds, $UnreadRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say which record of the keys a space's files need could not be read, for a warning, from v5.1.0.
// / Accepts the space & the record. Returns the beginning of the warning, to which its caller adds what was not done.
// / A library's own record names the data keys its files need, as it has from v5.1.0, & a space's names its user's keys.
function unreadKeyRecordText($storageSpace, $unreadRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WarningText = '';
  if ((string)$unreadRecord !== '' && (string)$unreadRecord === (string)($storageSpace['SpaceKeyRecord'] ?? '')) $WarningText = 'The record of the keys of its user the files of a space in the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' need, at '.(string)$unreadRecord.', cannot be read';
  else $WarningText = 'The record of the data keys the files of the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' need, at '.(string)$unreadRecord.', cannot be read';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace, $unreadRecord);
  return $WarningText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open the keys of the user whose personal space this is, for the request they sent, from v5.1.0.
// / Accepts the space. Returns whether they were opened, the keys, keyed by identifier with the one new files are sealed with first, &
// / why none were, in that order. Why is empty where they opened, & no-keys otherwise.
// / The Authentication Core's signedInUserKeys() opens them from what the request's sign in keeps, & they are handed back only where
// / the request is signed in to the account the space is for. They are opened only where something needs them, & the caller shreds them.
function storageUserKeys($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeysWereOpened = FALSE;
  $UserKeys = array();
  $KeysFinding = 'no-keys';
  $accountFolder = $keysFinding = $keyId = $userKey = '';
  if ((string)($storageSpace['Kind'] ?? '') === 'personal' && function_exists('signedInUserKeys')) list ($KeysWereOpened, $UserKeys, $accountFolder, $keysFinding) = signedInUserKeys();
  if ($KeysWereOpened && ($accountFolder === '' or $accountFolder !== (string)($storageSpace['Account'] ?? ''))) {
    foreach ($UserKeys as $keyId => $userKey) shredEncryptionBytes($UserKeys[$keyId]);
    list ($KeysWereOpened, $UserKeys) = array(FALSE, array()); }
  if ($KeysWereOpened) $KeysFinding = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeysWereOpened, $UserKeys & $KeysFinding are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $accountFolder, $keysFinding, $keyId, $userKey, $storageSpace);
  return array($KeysWereOpened, $UserKeys, $KeysFinding); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a stored file is locked to the user whose space it is in, from v5.1.0.
// / Accepts the space & the identifier of the key that seals the file. Returns TRUE where it is one of their keys & they cannot open it.
// / A key is locked where a password reset locked it & no recovery key has unlocked it, or where their account no longer holds it, so a
// / file it seals can be deleted, & nothing else, until their recovery key unlocks it.
function storedKeyIsLocked($storageSpace, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyIsLocked = FALSE;
  $KeyIsLocked = ((string)$keyId !== '' && (in_array((string)$keyId, (array)($storageSpace['LockedKeys'] ?? array()), TRUE) or !in_array((string)$keyId, (array)($storageSpace['AccountKeys'] ?? array()), TRUE)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace, $keyId);
  return $KeyIsLocked; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what a stored file is, as the walk that converts its space judges it, from v5.1.0.
// / Accepts the file's path & the identifiers of the keys its library & its space record. Returns what it is, plain, encrypted or
// / damaged, as classifyEncryptedFile() says, or empty where it is not a file that can be opened & compared with its name, or the
// / Encryption Core cannot be loaded to judge it. It is opened as encryptStoredFile() opens it, so a file the walk could not open is
// / never said to be plain. Where neither records a key, nothing there is encrypted, so an open file is plain without being read.
// / Nothing is decrypted, so no key is needed.
function storedFileState($filePath, $knownKeyIds) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileState = '';
  $fileHandle = NULL;
  $fileIsOpen = FALSE;
  $encryptionHeader = array();
  // / Each status is what lstat & fstat hand back, which is FALSE until a file is found & opened.
  $fileStatus = $handleStatus = FALSE;
  $fileStatus = @lstat((string)$filePath);
  if (is_array($fileStatus) && ((int)$fileStatus['mode'] & 0170000) === 0100000) $fileHandle = @fopen((string)$filePath, 'rb');
  if (is_resource($fileHandle)) $handleStatus = @fstat($fileHandle);
  $fileIsOpen = (is_array($handleStatus) && (int)$handleStatus['dev'] === (int)$fileStatus['dev'] && (int)$handleStatus['ino'] === (int)$fileStatus['ino']);
  if ($fileIsOpen && (!is_array($knownKeyIds) or count($knownKeyIds) === 0)) $FileState = 'plain';
  else if ($fileIsOpen && storageEncryptionIsLoaded()) list ($FileState, $encryptionHeader) = classifyEncryptedFile($fileHandle, (int)$handleStatus['size'], $knownKeyIds);
  if (is_resource($fileHandle)) fclose($fileHandle);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FileState is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $fileHandle, $fileIsOpen, $encryptionHeader, $fileStatus, $handleStatus, $filePath, $knownKeyIds);
  return (string)$FileState; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say how long a stored file is to the user who stored it, & which key seals it, from v5.1.0.
// / Accepts the file's path, its size on the disk & the identifiers of the keys its library & its space record. Returns the length & the
// / identifier of the key that seals it, which is empty for a file that is not encrypted, in that order.
// / An encrypted file is as long as what was encrypted, which its header says, & any other file is as long as it is on the disk. Where
// / neither records a key, nothing is encrypted, so no file is opened to be measured. Nothing is decrypted, so no key is needed.
function describeStoredFile($filePath, $storedBytes, $knownKeyIds) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileLength = 0;
  $KeyId = '';
  $fileHandle = NULL;
  $fileState = '';
  $encryptionHeader = array();
  // / Each status is what lstat & fstat hand back, which is FALSE until a file is found & opened.
  $fileStatus = $handleStatus = FALSE;
  $FileLength = max(0, (int)$storedBytes);
  if (is_array($knownKeyIds) && count($knownKeyIds) > 0 && $FileLength >= 144 && storageEncryptionIsLoaded()) {
    $fileStatus = @lstat((string)$filePath);
    if (is_array($fileStatus) && ((int)$fileStatus['mode'] & 0170000) === 0100000) $fileHandle = @fopen((string)$filePath, 'rb');
    if (is_resource($fileHandle)) $handleStatus = @fstat($fileHandle);
    if (is_array($handleStatus) && (int)$handleStatus['dev'] === (int)$fileStatus['dev'] && (int)$handleStatus['ino'] === (int)$fileStatus['ino']) list ($fileState, $encryptionHeader) = classifyEncryptedFile($fileHandle, (int)$handleStatus['size'], $knownKeyIds);
    if ($fileState === 'encrypted' && isset($encryptionHeader['Length'], $encryptionHeader['KeyId'])) list ($FileLength, $KeyId) = array((int)$encryptionHeader['Length'], (string)$encryptionHeader['KeyId']);
    if (is_resource($fileHandle)) fclose($fileHandle); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FileLength & $KeyId are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $fileHandle, $fileState, $encryptionHeader, $fileStatus, $handleStatus, $filePath, $storedBytes, $knownKeyIds);
  return array($FileLength, $KeyId); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say how long a stored file is to the user who stored it, from v5.1.0.
// / Accepts the file's path, its size on the disk & the identifiers of the keys its library & its space record. Returns the length.
// / An encrypted file is as long as what was encrypted, which its header says, & any other file is as long as it is on the disk, as
// / describeStoredFile() says, from v5.1.0, which says which key seals it as well.
function storedFileLength($filePath, $storedBytes, $knownKeyIds) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileLength = 0;
  $keyId = '';
  list ($FileLength, $keyId) = describeStoredFile($filePath, $storedBytes, $knownKeyIds);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $keyId, $filePath, $storedBytes, $knownKeyIds);
  return $FileLength; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find the space a signed in account works in, in one library, & to make its folders the first time they are needed.
// / Accepts the settings, the library's name & the account, which carries its Name, Role & Folder. Returns whether the space can be
// / used, the space & what was wrong, in that order.
// / A personal space is the account's own folder in the library, named for its random identifier, which holds Files, Trash & Incoming.
// / A shared space is the library's whole folder, & its trash, its incoming folder & Authors, the record of who added what, are in the
// / folder storageKeptName() names at its top, which no user may name. Account names the account the space is opened for.
// / Level is the library's encryption, none, install or user, & KeyRecord the file that records which data keys its files need, from
// / v5.1.0, which is Encryption in the folder storageKeptName() names at the top of every library, personal or shared.
// / SpaceKeyRecord is the file that records which of its user's keys a personal space's files need, from v5.1.0, which is
// / Encryption in the space's own folder, & is empty for a shared one. AccountKeys & LockedKeys name the account's keys & the locked
// / ones, as the Authentication Core named them in the account, so a listing can say which files are locked without opening a key.
// / From v5.1.0 a personal space's Level is the one its user chose where its library lets them, as storageSpaceLevel() reads it,
// / & RecoveryHeld says whether the account holds a recovery key, as the Authentication Core named it in HasRecoveryKey.
// / A library kept in the data location is made in Libraries the first time it is used, & Libraries itself is -fp's to make, which is
// / error 52000 where it is missing. One given a location of its own must be there already, & the web server account must be able to
// / write it for anybody to write it.
// / From v5.1.0 the space carries Names, the keys that open the names it keeps, as openStorageNames() opens them, so whatever it
// / is handed to finds a name as its user gave it, & whoever asked for it shreds them with shredStorageNames(). A space whose names need
// / the data key while it cannot be read is unavailable.
// / From v5.1.7 Compresses says whether what is written to the space is compressed, as storageSpaceCompresses() says.
// / Returns a sanity check, because it is longer than 35 lines. The finding is empty only where the space can be used.
function storageSpace($storageSettings, $libraryName, $storageAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SpaceIsReady = FALSE;
  $StorageSpace = array();
  $SpaceFinding = 'unavailable';
  $libraryRecord = array();
  $libraryRoot = $spaceFolder = $systemFolder = $accountFolder = $shownName = $spaceLevel = '';
  $rootIsReady = $mayWrite = $librariesAreReady = $namesAreJudged = FALSE;
  $shownName = printableText((string)$libraryName, TRUE);
  $accountFolder = (string)($storageAccount['Folder'] ?? '');
  if (!is_string($libraryName) or !isset($storageSettings['Libraries'][$libraryName])) $SpaceFinding = 'library-unknown';
  else if (preg_match('/^[a-f0-9]{18}$/D', $accountFolder) !== 1) $SpaceFinding = 'signed-out';
  else {
    $libraryRecord = $storageSettings['Libraries'][$libraryName];
    $libraryRoot = $libraryRecord['Root'];
    $mayWrite = libraryIsWritableBy($libraryRecord, $storageAccount);
    // / A library kept in the data location is made in Libraries, which -fp makes & gives the web server account.
    $librariesAreReady = ($storageSettings['LibraryLoc'] !== '' && is_dir($storageSettings['LibraryLoc']) && !is_link($storageSettings['LibraryLoc']) && is_writable($storageSettings['LibraryLoc']));
    if ($libraryRecord['Placed'] && !$librariesAreReady) errorEntry('The libraries folder '.$storageSettings['LibraryLoc'].' is missing or cannot be written, so no library kept in the data location can be used. Run -fp as root!', 52000, FALSE);
    else if ($libraryRecord['Placed']) $rootIsReady = makeStorageFolder($libraryRoot);
    else $rootIsReady = (is_dir($libraryRoot) && !is_link($libraryRoot) && is_readable($libraryRoot));
    if (!$rootIsReady && !$libraryRecord['Placed']) warningEntry('The library '.$shownName.' at '.$libraryRoot.' is missing or cannot be read by the web server account.');
    else if (!$rootIsReady && $librariesAreReady) warningEntry('The library '.$shownName.' could not be made at '.$libraryRoot.'.');
    if ($rootIsReady && $libraryRecord['Kind'] === 'personal') {
      $spaceFolder = $libraryRoot.DIRECTORY_SEPARATOR.$accountFolder;
      if (makeStorageFolder($spaceFolder) && makeStorageFolder($spaceFolder.DIRECTORY_SEPARATOR.'Files') && makeStorageFolder($spaceFolder.DIRECTORY_SEPARATOR.'Trash') && makeStorageFolder($spaceFolder.DIRECTORY_SEPARATOR.'Incoming')) {
        $spaceLevel = storageSpaceLevel($libraryRecord, $spaceFolder);
        $StorageSpace = array('Library' => $libraryRecord['Name'], 'Kind' => 'personal', 'Tree' => $spaceFolder.DIRECTORY_SEPARATOR.'Files', 'Trash' => $spaceFolder.DIRECTORY_SEPARATOR.'Trash',
          'Incoming' => $spaceFolder.DIRECTORY_SEPARATOR.'Incoming', 'Authors' => '', 'Account' => $accountFolder, 'MayWrite' => TRUE, 'MayPurge' => TRUE, 'Disk' => $libraryRoot,
          'Level' => $spaceLevel, 'KeyRecord' => storageKeyRecordPath($libraryRoot), 'SpaceKeyRecord' => $spaceFolder.DIRECTORY_SEPARATOR.'Encryption',
          'AccountKeys' => (array)($storageAccount['KeyIds'] ?? array()), 'LockedKeys' => (array)($storageAccount['LockedKeys'] ?? array()), 'RecoveryHeld' => !empty($storageAccount['HasRecoveryKey']),
          'Compresses' => storageSpaceCompresses($libraryRecord, $spaceFolder, $spaceLevel));
        $SpaceIsReady = TRUE; }
      else warningEntry('The space of an account in the library '.$shownName.' could not be made in '.$libraryRoot.'. The web server account must be able to write it.'); }
    else if ($rootIsReady) {
      $systemFolder = $libraryRoot.DIRECTORY_SEPARATOR.storageKeptName();
      // / A library nobody may write needs no trash, & one an account may not write is only read, so neither makes anything.
      if ($mayWrite && !(makeStorageFolder($systemFolder) && makeStorageFolder($systemFolder.DIRECTORY_SEPARATOR.'Trash') && makeStorageFolder($systemFolder.DIRECTORY_SEPARATOR.'Incoming')
        && makeStorageFolder($systemFolder.DIRECTORY_SEPARATOR.'Authors'))) {
        $mayWrite = FALSE;
        warningEntry('The shared library '.$shownName.' at '.$libraryRoot.' cannot be written by the web server account, so it is only read.'); }
      $StorageSpace = array('Library' => $libraryRecord['Name'], 'Kind' => 'shared', 'Tree' => $libraryRoot, 'Trash' => ($mayWrite ? $systemFolder.DIRECTORY_SEPARATOR.'Trash' : ''),
        'Incoming' => ($mayWrite ? $systemFolder.DIRECTORY_SEPARATOR.'Incoming' : ''), 'Authors' => ($mayWrite ? $systemFolder.DIRECTORY_SEPARATOR.'Authors' : ''), 'Account' => $accountFolder,
        'MayWrite' => $mayWrite, 'MayPurge' => ($mayWrite && libraryIsPurgeableBy($libraryRecord, $storageAccount)), 'Disk' => $libraryRoot,
        'Level' => (string)($libraryRecord['Level'] ?? 'none'), 'KeyRecord' => storageKeyRecordPath($libraryRoot), 'SpaceKeyRecord' => '', 'AccountKeys' => array(), 'LockedKeys' => array(),
        'RecoveryHeld' => FALSE, 'Compresses' => storageSpaceCompresses($libraryRecord, '', (string)($libraryRecord['Level'] ?? 'none')));
      $SpaceIsReady = TRUE; } }
  if ($SpaceIsReady) list ($StorageSpace, $namesAreJudged) = openStorageNames($StorageSpace, array());
  // / A space whose names the data key sealed, or may have, cannot find a name while the data key is missing, so it is unavailable, as
  // / every file the data key sealed is, rather than answer that what was asked for is missing. The Encryption Core says why, with 53001.
  if ($SpaceIsReady && !empty($StorageSpace['Names']['Unopened'])) {
    shredStorageNames($StorageSpace);
    $SpaceIsReady = FALSE; }
  if ($SpaceIsReady) $SpaceFinding = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryRecord, $libraryRoot, $spaceFolder, $systemFolder, $accountFolder, $shownName, $spaceLevel, $rootIsReady, $mayWrite, $librariesAreReady, $namesAreJudged, $storageSettings,
    $libraryName, $storageAccount);
  return array($SpaceIsReady, $StorageSpace, $SpaceFinding); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a name is one only this core may use, at the top of a shared library.
// / Accepts the space, the folder's names & the name. Returns TRUE when the name is kept back.
// / A shared library keeps its trash, its incoming folder & who added what in the folder storageKeptName() names at its top, so no
// / user may name anything there by that name. A name is compared with its case folded, because a disk that ignores case, such as
// / one shared from Windows, would open the kept folder by any spelling of it. Without mbstring, only the case of ASCII is folded.
function storageNameIsKept($storageSpace, $pathNames, $itemName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameIsKept = FALSE;
  $foldedName = '';
  if (($storageSpace['Kind'] ?? '') === 'shared' && is_array($pathNames) && count($pathNames) === 0 && is_string($itemName))
    $foldedName = function_exists('mb_convert_case') ? (string)mb_convert_case($itemName, MB_CASE_FOLD, 'UTF-8') : strtolower($itemName);
  $NameIsKept = ($foldedName !== '' && $foldedName === strtolower(storageKeptName()));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $foldedName, $storageSpace, $pathNames, $itemName);
  return $NameIsKept; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find a folder of a space by its names, without following a link.
// / Accepts the space & the folder's names. Returns whether the folder was found, its path & what was wrong, in that order.
// / Each name is looked at with lstat before the next is joined to it, so a link anywhere in the way is found & never followed.
// / A shared library's own folder at its top is never found this way. What was wrong is missing, link or not-folder, & is empty
// / where the folder was found.
// / From v5.1.0 each name is the one its user gave it, & is found under the name it is kept under on the disk, sealed or not,
// / as storageDiskName() finds it.
function resolveStorageFolder($storageSpace, $pathNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderWasFound = FALSE;
  $FolderPath = $FolderFinding = '';
  $pathName = $candidatePath = $candidateKind = $candidateDisk = $candidateKey = '';
  $candidateStatus = array();
  $nameIndex = 0;
  $FolderPath = (string)($storageSpace['Tree'] ?? '');
  $candidateStatus = ($FolderPath === '') ? FALSE : @lstat($FolderPath);
  if (!is_array($candidateStatus) or ((int)$candidateStatus['mode'] & 0170000) !== 0040000) $FolderFinding = 'missing';
  if (!is_array($pathNames)) $FolderFinding = 'missing';
  else foreach (array_values($pathNames) as $nameIndex => $pathName) {
    if ($FolderFinding !== '') break;
    if ($nameIndex === 0 && storageNameIsKept($storageSpace, array(), $pathName)) {
      $FolderFinding = 'missing';
      break; }
    list ($candidateKind, $candidateDisk, $candidatePath, $candidateKey) = storageDiskName($storageSpace, $FolderPath, $pathName);
    if ($candidateKind === 'missing') $FolderFinding = 'missing';
    else if ($candidateKind === 'link') $FolderFinding = 'link';
    else if ($candidateKind !== 'folder') $FolderFinding = 'not-folder';
    else $FolderPath = $candidatePath; }
  if ($FolderFinding === '') $FolderWasFound = TRUE;
  else $FolderPath = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pathName, $candidatePath, $candidateKind, $candidateDisk, $candidateKey, $candidateStatus, $nameIndex, $storageSpace, $pathNames);
  return array($FolderWasFound, $FolderPath, $FolderFinding); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what one name in a folder of a space is, without following a link.
// / Accepts the folder's path & the name. Returns the kind, which is file, folder, link, other or missing, & the path, in that order.
function storageItemKind($folderPath, $itemName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ItemKind = 'missing';
  $ItemPath = '';
  $itemStatus = array();
  $itemType = 0;
  $ItemPath = (string)$folderPath.DIRECTORY_SEPARATOR.(string)$itemName;
  clearstatcache(TRUE, $ItemPath);
  $itemStatus = @lstat($ItemPath);
  if (is_array($itemStatus)) {
    $itemType = (int)$itemStatus['mode'] & 0170000;
    if ($itemType === 0100000) $ItemKind = 'file';
    else if ($itemType === 0040000) $ItemKind = 'folder';
    else if ($itemType === 0120000) $ItemKind = 'link';
    else $ItemKind = 'other'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $itemStatus, $itemType, $folderPath, $itemName);
  return array($ItemKind, $ItemPath); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the file each folder keeps the IV its names are sealed under in, from v5.1.0.
// / Accepts nothing. Returns the name, a space, then the name storageKeptName() gives & -iv, as  .hrcloud3-iv.
// / A name that begins with a space is one no user may give anything, as storageNameIsUsable() says, so no file a user keeps is ever
// / taken for it, no request can name it, & no listing shows it. It never moves, because storageKeptName() never does.
function storageIvName() {
  // / Set variables.
  $IvName = '';
  $IvName = ' '.storageKeptName().'-iv';
  return $IvName; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the IV the names in one folder of a space are sealed under, from v5.1.0.
// / Accepts the folder's path. Returns whether it was read, the IV, what was wrong & when its file last changed, in that order.
// / What was wrong is none where the folder keeps no IV, partial where its file is not whole yet, which it is not for a moment while it
// / is made, damaged where it is something else, & unreadable where it could not be opened. The file is opened only where lstat shows
// / a file, & what was opened is compared with it by device & inode, so a link is never followed.
function readStorageFolderIv($folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $IvWasRead = FALSE;
  $FolderIv = $IvFinding = '';
  $IvChanged = 0;
  $ivPath = $ivText = '';
  $ivHandle = NULL;
  // / Each status is what lstat & fstat hand back, which is FALSE until the file is found & opened.
  $ivStatus = $handleStatus = FALSE;
  $ivPath = (string)$folderPath.DIRECTORY_SEPARATOR.storageIvName();
  clearstatcache(TRUE, $ivPath);
  $ivStatus = @lstat($ivPath);
  if (!is_array($ivStatus)) $IvFinding = 'none';
  else if (((int)$ivStatus['mode'] & 0170000) !== 0100000) $IvFinding = 'damaged';
  else {
    $IvChanged = (int)$ivStatus['mtime'];
    $ivHandle = @fopen($ivPath, 'rb');
    if (is_resource($ivHandle)) $handleStatus = @fstat($ivHandle);
    if (!is_array($handleStatus) or (int)$handleStatus['dev'] !== (int)$ivStatus['dev'] or (int)$handleStatus['ino'] !== (int)$ivStatus['ino']) $IvFinding = 'unreadable';
    else {
      $ivText = (string)@stream_get_contents($ivHandle, 64);
      if (preg_match('/\AIV [a-f0-9]{32}\n\z/', $ivText) === 1) {
        $FolderIv = (string)hex2bin(substr($ivText, 3, 32));
        $IvWasRead = TRUE; }
      else if (preg_match('/\A(?:I(?:V(?: [a-f0-9]{0,32})?)?)?\z/', $ivText) === 1) $IvFinding = 'partial';
      else $IvFinding = 'damaged'; }
    if (is_resource($ivHandle)) fclose($ivHandle); }
  if (!$IvWasRead) $FolderIv = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $IvWasRead, $FolderIv, $IvFinding & $IvChanged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $ivPath, $ivText, $ivHandle, $ivStatus, $handleStatus, $folderPath);
  return array($IvWasRead, $FolderIv, $IvFinding, $IvChanged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make the IV the names in one folder of a space are sealed under, where it has none, & to read it, from v5.1.0.
// / Accepts the space & the folder's path. Returns whether it is ready, the IV & a sanity check, in that order.
// / The file is made with x, which fails where the folder has one, so two requests that make one at once never make two,
// / & the one that loses reads the one that won. A file that is not whole yet is read again for up to 20 milliseconds, because it is
// / whole a moment after it is made. An IV is never replaced, so no name sealed under it is ever lost, except where its file was never
// / whole, which a request that stopped while it made it leaves, or holds anything but an IV. No name was ever sealed under one that was
// / never whole, & none sealed under one that is damaged can be opened again, so either is made anew after a minute, & is a warning.
// / Returns a sanity check, because it is longer than 35 lines. The IV is sixteen bytes exactly where it is ready.
function storageFolderIv($storageSpace, $folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $IvIsReady = $IvIsJudged = FALSE;
  $FolderIv = '';
  $ivWasRead = $textWasWritten = $ivWasReplaced = FALSE;
  $ivFinding = $ivPath = $ivText = '';
  $ivChanged = $tryCount = $makeCount = 0;
  $ivHandle = NULL;
  $ivPath = (string)$folderPath.DIRECTORY_SEPARATOR.storageIvName();
  list ($ivWasRead, $FolderIv, $ivFinding, $ivChanged) = readStorageFolderIv($folderPath);
  for ($makeCount = 0; !$ivWasRead && $makeCount < 2; $makeCount++) {
    for ($tryCount = 0; $ivFinding === 'partial' && $tryCount < 10; $tryCount++) {
      usleep(2000);
      list ($ivWasRead, $FolderIv, $ivFinding, $ivChanged) = readStorageFolderIv($folderPath); }
    // / A file that was never whole a minute after it was made, or holds something else, is made anew.
    if (($ivFinding === 'partial' && $ivChanged + 60 < time()) or ($ivFinding === 'damaged' && is_file($ivPath) && !is_link($ivPath))) {
      $ivWasReplaced = @unlink($ivPath);
      warningEntry('The IV the names in a folder of the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' are sealed under, at '.printableText($ivPath, TRUE).', '.($ivFinding === 'partial' ? 'was never whole' : 'is damaged').', so '.($ivWasReplaced ? 'a new one was made, & a name sealed under it before cannot be opened again' : 'it could not be taken away, & no name can be sealed there until it is').'.');
      if ($ivWasReplaced) $ivFinding = 'none'; }
    if ($ivFinding !== 'none') break;
    redeclare($ivText, function_exists('makeNameIvText') ? makeNameIvText() : '');
    redeclare($ivHandle, ($ivText !== '') ? @fopen($ivPath, 'xb') : NULL);
    if (is_resource($ivHandle)) {
      @chmod($ivPath, 0600);
      $textWasWritten = (@fwrite($ivHandle, $ivText) === strlen($ivText) && @fflush($ivHandle));
      if ($textWasWritten && function_exists('fsync')) $textWasWritten = @fsync($ivHandle);
      if (!@fclose($ivHandle)) $textWasWritten = FALSE;
      $ivHandle = NULL; }
    list ($ivWasRead, $FolderIv, $ivFinding, $ivChanged) = readStorageFolderIv($folderPath); }
  $IvIsReady = $ivWasRead;
  if (!$IvIsReady) {
    $FolderIv = '';
    if ($ivFinding !== 'none' && $ivFinding !== 'partial') warningEntry('The IV the names in a folder of the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' are sealed under, at '.printableText($ivPath, TRUE).', is '.$ivFinding.', so no name was sealed there.');
    else if ($ivFinding === 'none') warningEntry('The IV the names in a folder of the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' are sealed under could not be made at '.printableText($ivPath, TRUE).', so no name was sealed there. The web server account must be able to write '.printableText((string)$folderPath, TRUE).'.'); }
  $IvIsJudged = ($IvIsReady === (strlen($FolderIv) === 16));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $IvIsReady, $FolderIv & $IvIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $ivWasRead, $textWasWritten, $ivWasReplaced, $ivFinding, $ivPath, $ivText, $ivChanged, $tryCount, $makeCount, $ivHandle, $storageSpace, $folderPath);
  return array($IvIsReady, $FolderIv, $IvIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open the keys the names in a space are sealed & opened with, for one request, from v5.1.0.
// / Accepts the space & what a new name is sealed with, as storageWriteEncryption() gathers it, or an empty list where nothing is named.
// / Returns the space, with Names, & a sanity check, in that order. Names carries Keys, a name key for each key that opens a name, keyed
// / by its identifier, Seal, the identifier of the key a new name is sealed with, which is empty where none is, Locked & Keyless, the
// / letters of the user's keys that are locked & that the sign in does not keep, UserIds, the keys of the user whose space it is that its
// / record names, Reseal, the keys whose names the walk seals again with Seal, Plain, which is TRUE where this PHP cannot seal a name,
// / Refused, why no new name may be sealed, where none may, & Unopened, which is TRUE where the space's library records the data key, or
// / the space is at the install level, & the data key cannot be read, so a name it sealed cannot be found.
// / A name is opened as a file is read. The data key opens what the space's library records it sealed, & the user's keys what their
// / space records, so a space lowered to none still opens every name it sealed, & each is opened at the level that seals with it too.
// / At the user level the walk seals again what the data key sealed, as it does a file. The caller shreds every name key with
// / shredStorageNames().
// / Returns a sanity check, because it is longer than 35 lines. Seal names a key Keys holds, or nothing.
function openStorageNames($storageSpace, $nameEncryption) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NamedSpace = array();
  $NamesAreJudged = FALSE;
  $nameKeys = array('Keys' => array(), 'Seal' => '', 'UserIds' => array(), 'Locked' => array(), 'Keyless' => array(), 'Reseal' => array(), 'Plain' => FALSE, 'Refused' => '', 'Unopened' => FALSE);
  $keyIdsWereRead = $keyWasRead = $keysWereOpened = $keyWasMade = $sealingIsHere = FALSE;
  $knownKeyIds = $spaceKeyIds = $libraryKeyIds = $userKeys = $nameKey = array();
  $unreadRecord = $dataKey = $dataKeyId = $keyId = $userKey = $keysFinding = $sealKeyId = '';
  $NamedSpace = is_array($storageSpace) ? $storageSpace : array();
  $sealingIsHere = (storageEncryptionIsLoaded() && function_exists('nameSealingIsAvailable') && nameSealingIsAvailable());
  if (!$sealingIsHere) $nameKeys['Plain'] = TRUE;
  else {
    list ($keyIdsWereRead, $knownKeyIds, $spaceKeyIds, $unreadRecord) = storageKeyIds($storageSpace);
    $libraryKeyIds = array_values(array_diff($knownKeyIds, $spaceKeyIds));
    // / The key a new name is sealed with opens names too, & is tried first.
    $sealKeyId = (string)($nameEncryption['KeyId'] ?? '');
    if (is_array($nameEncryption) && in_array((string)($nameEncryption['Level'] ?? 'none'), array('install', 'user'), TRUE) && $sealKeyId !== '' && (string)($nameEncryption['DataKey'] ?? '') !== '') {
      list ($keyWasMade, $nameKey) = makeNameKey((string)$nameEncryption['DataKey'], $sealKeyId);
      if ($keyWasMade) list ($nameKeys['Keys'][$sealKeyId], $nameKeys['Seal']) = array($nameKey, $sealKeyId); }
    // / A space at the install level seals names with the data key, & one at the user level with its user's, so each is opened there
    // / whether or not a record names it yet.
    if (count($libraryKeyIds) > 0 or (string)($storageSpace['Level'] ?? 'none') === 'install') {
      list ($keyWasRead, $dataKey, $dataKeyId) = storageDataKey();
      $nameKeys['Unopened'] = !$keyWasRead; }
    if ($keyWasRead && !isset($nameKeys['Keys'][$dataKeyId])) {
      list ($keyWasMade, $nameKey) = makeNameKey($dataKey, $dataKeyId);
      if ($keyWasMade) $nameKeys['Keys'][$dataKeyId] = $nameKey; }
    if (count($spaceKeyIds) > 0 or (string)($storageSpace['Level'] ?? 'none') === 'user') list ($keysWereOpened, $userKeys, $keysFinding) = storageUserKeys($storageSpace);
    foreach ($userKeys as $keyId => $userKey) if (!isset($nameKeys['Keys'][(string)$keyId])) {
      list ($keyWasMade, $nameKey) = makeNameKey($userKey, (string)$keyId);
      if ($keyWasMade) $nameKeys['Keys'][(string)$keyId] = $nameKey; }
    foreach ($spaceKeyIds as $keyId) if (!isset($nameKeys['Keys'][(string)$keyId])) {
      if (storedKeyIsLocked($storageSpace, (string)$keyId)) $nameKeys['Locked'][] = nameKeyTag((string)$keyId);
      else $nameKeys['Keyless'][] = nameKeyTag((string)$keyId); }
    if ((string)($storageSpace['Level'] ?? 'none') === 'user') $nameKeys['Reseal'] = $libraryKeyIds;
    $nameKeys['UserIds'] = array_map('strval', $spaceKeyIds);
    foreach ($userKeys as $keyId => $userKey) shredEncryptionBytes($userKeys[$keyId]);
    shredEncryptionBytes($dataKey); }
  if (is_array($nameEncryption) && (string)($nameEncryption['Refused'] ?? '') !== '') $nameKeys['Refused'] = (string)$nameEncryption['Refused'];
  $NamedSpace['Names'] = $nameKeys;
  $NamesAreJudged = ($nameKeys['Seal'] === '' or isset($nameKeys['Keys'][$nameKeys['Seal']]));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NamedSpace & $NamesAreJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $nameKeys, $keyIdsWereRead, $keyWasRead, $keysWereOpened, $keyWasMade, $sealingIsHere, $knownKeyIds, $spaceKeyIds, $libraryKeyIds, $userKeys, $nameKey,
    $unreadRecord, $dataKey, $dataKeyId, $keyId, $userKey, $keysFinding, $sealKeyId, $storageSpace, $nameEncryption);
  return array($NamedSpace, $NamesAreJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a space the key a new name in it is sealed with, from v5.1.0.
// / Accepts the space & what storageWriteEncryption() gathered for a write into it. Returns the space, with that key in Names as Seal, &
// / a sanity check, in that order.
// / A space whose names were not opened yet has them opened, as openStorageNames() opens them, & one whose were has the key added, so
// / each key is opened once a request. The key is the one each file written is sealed with, so a name is sealed as its file is. What was
// / gathered may say why nothing may be written, which Names keeps as Refused.
function sealingStorageSpace($storageSpace, $storageEncryption) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SealingSpace = array();
  $SealIsJudged = $keyWasMade = $namesAreJudged = FALSE;
  $sealKeyId = '';
  $nameKey = array();
  $SealingSpace = is_array($storageSpace) ? $storageSpace : array();
  $sealKeyId = (string)($storageEncryption['KeyId'] ?? '');
  if (!isset($SealingSpace['Names'])) list ($SealingSpace, $namesAreJudged) = openStorageNames($SealingSpace, $storageEncryption);
  else {
    if (in_array((string)($storageEncryption['Level'] ?? 'none'), array('install', 'user'), TRUE) && $sealKeyId !== '' && (string)($storageEncryption['DataKey'] ?? '') !== '' && empty($SealingSpace['Names']['Plain'])) {
      if (!isset($SealingSpace['Names']['Keys'][$sealKeyId])) list ($keyWasMade, $nameKey) = makeNameKey((string)$storageEncryption['DataKey'], $sealKeyId);
      if ($keyWasMade) $SealingSpace['Names']['Keys'][$sealKeyId] = $nameKey;
      if (isset($SealingSpace['Names']['Keys'][$sealKeyId])) $SealingSpace['Names']['Seal'] = $sealKeyId; }
    if ((string)($storageEncryption['Refused'] ?? '') !== '') $SealingSpace['Names']['Refused'] = (string)$storageEncryption['Refused']; }
  $SealIsJudged = ((string)($SealingSpace['Names']['Seal'] ?? '') === '' or isset($SealingSpace['Names']['Keys'][(string)$SealingSpace['Names']['Seal']]));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SealingSpace & $SealIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $keyWasMade, $namesAreJudged, $sealKeyId, $nameKey, $storageSpace, $storageEncryption);
  return array($SealingSpace, $SealIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to gather what a new name in a space is sealed with, where nothing is written but names, from v5.1.0.
// / Accepts the space. Returns whether a name may be given & what it is sealed with, as storageWriteEncryption() gathers it, in that order.
// / Making a folder, renaming, moving & putting something back write only names, & a space at none seals none. Where writes into a space
// / at the user level are held, as storageWritesAreHeld() says, a name is sealed with the data key, as it is at the install level, so a
// / name given meanwhile is never kept less sealed than its file, & the walk seals it again with its user's key once they are not held.
function storageNameEncryption($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameMayGoAhead = FALSE;
  $NameEncryption = array();
  $sealSpace = array();
  $sealSpace = is_array($storageSpace) ? $storageSpace : array();
  if (storageWritesAreHeld($storageSpace) !== '') $sealSpace['Level'] = 'install';
  if (!in_array((string)($sealSpace['Level'] ?? 'none'), array('install', 'user'), TRUE)) list ($NameMayGoAhead, $NameEncryption) = array(TRUE, array('Level' => 'none', 'DataKey' => '', 'KeyId' => '', 'Known' => array(), 'Keys' => array(), 'Refused' => ''));
  else list ($NameMayGoAhead, $NameEncryption) = storageWriteEncryption($sealSpace);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NameMayGoAhead & $NameEncryption are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $sealSpace, $storageSpace);
  return array($NameMayGoAhead, $NameEncryption); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a space the key a new name in it is sealed with, where it seals names & carries no such key yet, from v5.1.0.
// / Accepts the space. Returns the space, with the key in Names, & what storageNameEncryption() gathered, which the caller shreds, in that
// / order. A space that carries the key, or a reason why none may be had, is handed back as it is, so the key is gathered once, & so is
// / one its account may not write, which no name is ever given in.
function sealedStorageSpace($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SealedSpace = $NameEncryption = array();
  $nameMayGoAhead = $sealIsJudged = FALSE;
  $SealedSpace = is_array($storageSpace) ? $storageSpace : array();
  if (!empty($SealedSpace['MayWrite']) && storageSealsNames($SealedSpace) && (string)($SealedSpace['Names']['Seal'] ?? '') === '' && (string)($SealedSpace['Names']['Refused'] ?? '') === '') {
    list ($nameMayGoAhead, $NameEncryption) = storageNameEncryption($SealedSpace);
    list ($SealedSpace, $sealIsJudged) = sealingStorageSpace($SealedSpace, $NameEncryption); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SealedSpace & $NameEncryption are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $nameMayGoAhead, $sealIsJudged, $storageSpace);
  return array($SealedSpace, $NameEncryption); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to shred what storageWriteEncryption() gathered, the moment it is done with, from v5.1.0.
// / Accepts what was gathered, as the caller's own variable. Returns TRUE once it holds no key.
function shredStorageEncryption(&$storageEncryption) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeysAreShredded = FALSE;
  $keyId = $sealKey = '';
  if (is_array($storageEncryption) && isset($storageEncryption['Keys']) && is_array($storageEncryption['Keys'])) foreach ($storageEncryption['Keys'] as $keyId => $sealKey) shredEncryptionBytes($storageEncryption['Keys'][$keyId]);
  if (is_array($storageEncryption) && isset($storageEncryption['DataKey'])) shredEncryptionBytes($storageEncryption['DataKey']);
  if (is_array($storageEncryption)) list ($storageEncryption['Keys'], $storageEncryption['DataKey']) = array(array(), '');
  $KeysAreShredded = (!is_array($storageEncryption) or ((string)($storageEncryption['DataKey'] ?? '') === '' && count((array)($storageEncryption['Keys'] ?? array())) === 0));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / What was gathered is the caller's own variable, & is emptied of its keys above rather than purged.
  purgeSensitiveMemory($EnableMemoryProtection, $keyId, $sealKey);
  return $KeysAreShredded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to shred the name keys openStorageNames() opened for a space, from v5.1.0.
// / Accepts the space, as the caller's own variable. Returns TRUE once it holds no name key.
function shredStorageNames(&$storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NamesAreShredded = FALSE;
  $keyId = '';
  $nameKey = array();
  if (is_array($storageSpace) && isset($storageSpace['Names']['Keys']) && is_array($storageSpace['Names']['Keys'])) foreach ($storageSpace['Names']['Keys'] as $keyId => $nameKey) {
    if (isset($storageSpace['Names']['Keys'][$keyId]['Mac'])) shredEncryptionBytes($storageSpace['Names']['Keys'][$keyId]['Mac']);
    if (isset($storageSpace['Names']['Keys'][$keyId]['Enc'])) shredEncryptionBytes($storageSpace['Names']['Keys'][$keyId]['Enc']); }
  if (is_array($storageSpace) && isset($storageSpace['Names'])) $storageSpace['Names']['Keys'] = array();
  $NamesAreShredded = (!is_array($storageSpace) or !isset($storageSpace['Names']['Keys']) or count($storageSpace['Names']['Keys']) === 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / The space is the caller's own variable, & is emptied of its keys above rather than purged.
  purgeSensitiveMemory($EnableMemoryProtection, $keyId, $nameKey);
  return $NamesAreShredded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a space keeps the names of what it holds sealed, from v5.1.0.
// / Accepts the space. Returns TRUE where it is at the install or the user level, which seal every name a user gives, & this PHP can seal one.
function storageSealsNames($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SpaceSealsNames = FALSE;
  $SpaceSealsNames = (in_array((string)($storageSpace['Level'] ?? 'none'), array('install', 'user'), TRUE) && empty($storageSpace['Names']['Plain']));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SpaceSealsNames is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace);
  return $SpaceSealsNames; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what a name on the disk of a space is to its user, from v5.1.0.
// / Accepts the space, the IV of the folder it is in, or an empty string where it keeps none, & the name as it is on the disk. Returns the
// / name its user gave it, whether it is a sealed name a key of theirs that is locked, or that their sign in does not keep, sealed, & the
// / identifier of the key that opened it, in that order.
// / A name that is not sealed is what it is on the disk, as is a sealed name nothing here opens, which is shown as it is.
function shownStorageName($storageSpace, $folderIv, $diskName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ShownName = '';
  $NameIsSealed = FALSE;
  $OpenedKeyId = '';
  $keyTag = '';
  $nameWasOpened = FALSE;
  $ShownName = (string)$diskName;
  $keyTag = function_exists('sealedNameTag') ? sealedNameTag((string)$diskName) : '';
  if ($keyTag !== '' && (string)$folderIv !== '' && isset($storageSpace['Names']['Keys']) && count($storageSpace['Names']['Keys']) > 0) list ($nameWasOpened, $ShownName, $OpenedKeyId) = openSealedName($storageSpace['Names']['Keys'], (string)$folderIv, (string)$diskName);
  if (!$nameWasOpened) {
    list ($ShownName, $OpenedKeyId) = array((string)$diskName, '');
    $NameIsSealed = ($keyTag !== '' && (in_array($keyTag, (array)($storageSpace['Names']['Locked'] ?? array()), TRUE) or in_array($keyTag, (array)($storageSpace['Names']['Keyless'] ?? array()), TRUE))); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ShownName, $NameIsSealed & $OpenedKeyId are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $keyTag, $nameWasOpened, $storageSpace, $folderIv, $diskName);
  return array($ShownName, $NameIsSealed, $OpenedKeyId); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say why the user of a space cannot act on a sealed name, where they cannot, from v5.1.0.
// / Accepts the space & the name as it is on the disk. Returns locked where a key of theirs that is locked sealed it, sign-in-again where
// / a key their sign in does not keep did, & an empty string otherwise, as a page names each.
// / A name that cannot be opened cannot be sealed again in another folder, so moving, copying & putting back one is refused, & it can
// / still be renamed & deleted.
function sealedNameFinding($storageSpace, $diskName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameFinding = '';
  $keyTag = '';
  $keyTag = function_exists('sealedNameTag') ? sealedNameTag((string)$diskName) : '';
  if ($keyTag !== '' && in_array($keyTag, (array)($storageSpace['Names']['Locked'] ?? array()), TRUE)) $NameFinding = 'locked';
  else if ($keyTag !== '' && in_array($keyTag, (array)($storageSpace['Names']['Keyless'] ?? array()), TRUE)) $NameFinding = 'sign-in-again';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NameFinding is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $keyTag, $storageSpace, $diskName);
  return $NameFinding; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find the name a file or a folder its user named is kept under on the disk, from v5.1.0.
// / Accepts the space, the folder's path & the name its user gave it. Returns the kind, as storageItemKind() says, the name on the disk,
// / the path & the identifier of the key that sealed the name, in that order. The name on the disk & the path are empty where nothing
// / has the name, & the key is empty where the name is kept as it was given.
// / The name sealed under the folder's IV with each key that opens names is looked for, the key a new name is sealed with first, &
// / then the name as it was given, which is how a space that seals nothing keeps it, & how a name nothing could seal or open is kept.
// / A link is never followed, as storageItemKind() never follows one.
function storageDiskName($storageSpace, $folderPath, $itemName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ItemKind = 'missing';
  $DiskName = $ItemPath = $KeyId = '';
  $ivWasRead = FALSE;
  $folderIv = $ivFinding = $keyId = $candidateName = $candidateKind = $candidatePath = '';
  $ivChanged = 0;
  $candidateNames = $nameKeyIds = array();
  if (isset($storageSpace['Names']['Keys']) && count($storageSpace['Names']['Keys']) > 0 && is_string($itemName) && strlen($itemName) <= 127) list ($ivWasRead, $folderIv, $ivFinding, $ivChanged) = readStorageFolderIv($folderPath);
  if ($ivWasRead) {
    $nameKeyIds = array_map('strval', array_keys($storageSpace['Names']['Keys']));
    if ((string)$storageSpace['Names']['Seal'] !== '') $nameKeyIds = array_values(array_unique(array_merge(array((string)$storageSpace['Names']['Seal']), $nameKeyIds)));
    foreach ($nameKeyIds as $keyId) {
      redeclare($candidateName, sealName($storageSpace['Names']['Keys'][$keyId], $folderIv, (string)$itemName));
      if ($candidateName !== '') $candidateNames[$candidateName] = $keyId; } }
  $candidateNames[(string)$itemName] = '';
  foreach ($candidateNames as $candidateName => $keyId) {
    list ($candidateKind, $candidatePath) = storageItemKind($folderPath, (string)$candidateName);
    if ($candidateKind !== 'missing') {
      list ($ItemKind, $DiskName, $ItemPath, $KeyId) = array($candidateKind, (string)$candidateName, $candidatePath, (string)$keyId);
      break; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ItemKind, $DiskName, $ItemPath & $KeyId are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $ivWasRead, $folderIv, $ivFinding, $keyId, $candidateName, $candidateKind, $candidatePath, $ivChanged, $candidateNames, $nameKeyIds, $storageSpace, $folderPath, $itemName);
  return array($ItemKind, $DiskName, $ItemPath, $KeyId); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to rank a key that seals names in a space, from v5.1.0.
// / Accepts the space & the key's identifier. Returns 2 for a key of the user whose space it is, 1 for any other key Names holds, which is
// / a data key, & 0 for no key, as storageLevelRank() ranks the levels they seal at.
function storageNameKeyRank($storageSpace, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyRank = 0;
  if ((string)$keyId !== '' && isset($storageSpace['Names']['Keys'][(string)$keyId])) $KeyRank = in_array((string)$keyId, (array)($storageSpace['Names']['UserIds'] ?? array()), TRUE) ? 2 : 1;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyRank is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace, $keyId);
  return $KeyRank; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to choose the name something a user names is kept under on the disk, in one folder of a space, from v5.1.0.
// / Accepts the space, the folder's path, the name its user gave it, whether a name too long to seal may be kept as it is & the identifier
// / of the key its name was sealed with where it had one, or an empty string. Returns the name on the disk & why there is none, in that
// / order. Exactly one of them is empty.
// / A name is sealed under the folder's IV, which is made where the folder has none, with the key Names says new names are sealed with,
// / or with the one it was sealed with where that one ranks higher, as storageNameKeyRank() ranks them, so a name moved, renamed or put
// / back is never kept less sealed than it was. A space at none keeps a new name as it is given. A name of more than 127 bytes is never
// / sealed, & is refused as name-long where its user chose it, & kept as it is where something already had it. A space whose names
// / cannot be sealed because this PHP cannot seal one keeps each as it is, which is a warning. Why there is none is what a page names.
// / Returns no sanity check of its own, because exactly one of the two it returns is ever empty.
function newStorageDiskName($storageSpace, $folderPath, $itemName, $mayStayPlain, $keptKeyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $DiskName = $NameFinding = '';
  $ivIsReady = $ivIsJudged = $levelSeals = FALSE;
  $folderIv = $sealKeyId = '';
  $levelSeals = in_array((string)($storageSpace['Level'] ?? 'none'), array('install', 'user'), TRUE);
  $sealKeyId = $levelSeals ? (string)($storageSpace['Names']['Seal'] ?? '') : '';
  if (storageNameKeyRank($storageSpace, $keptKeyId) > storageNameKeyRank($storageSpace, $sealKeyId)) $sealKeyId = (string)$keptKeyId;
  if ($sealKeyId !== '' && !isset($storageSpace['Names']['Keys'][$sealKeyId])) $sealKeyId = '';
  if ($sealKeyId === '' && !$levelSeals) $DiskName = (string)$itemName;
  else if ($sealKeyId === '' && !empty($storageSpace['Names']['Plain'])) {
    $DiskName = (string)$itemName;
    warningEntry('A name in the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' was kept as it was given, because PHP\'s sodium extension cannot seal names here. Run -v to see why.'); }
  else if (strlen((string)$itemName) > 127) {
    if ($mayStayPlain === TRUE) $DiskName = (string)$itemName;
    else $NameFinding = 'name-long'; }
  else if ($sealKeyId === '') $NameFinding = ((string)($storageSpace['Names']['Refused'] ?? '') !== '') ? (string)$storageSpace['Names']['Refused'] : 'unavailable';
  else {
    list ($ivIsReady, $folderIv, $ivIsJudged) = storageFolderIv($storageSpace, $folderPath);
    if ($ivIsReady && $ivIsJudged) $DiskName = sealName($storageSpace['Names']['Keys'][$sealKeyId], $folderIv, (string)$itemName);
    if ($DiskName === '') $NameFinding = 'unavailable'; }
  if ($NameFinding !== '') $DiskName = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $DiskName & $NameFinding are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $ivIsReady, $ivIsJudged, $levelSeals, $folderIv, $sealKeyId, $storageSpace, $folderPath, $itemName, $mayStayPlain, $keptKeyId);
  return array($DiskName, $NameFinding); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to choose the name on the disk something keeps where it goes to another folder of its space, from v5.1.0.
// / Accepts the space, the folder it goes into, the name its user sees, the name it has on the disk where it was & the identifier of the
// / key that opened that name, which is empty where none did. Returns the name on the disk & why there is none, in that order. Exactly
// / one of them is empty.
// / A name was sealed under the IV of the folder it was in, so it is sealed again under the IV of the one it goes to, as
// / newStorageDiskName() seals one, never less than it was, or kept as it is where it is too long to seal. A sealed name nothing here
// / could open is kept as it is on the disk, because sealing it again would hide it twice. One a key of the user's that is locked, or
// / that the sign in does not keep, sealed is refused, as sealedNameFinding() says, because it could never be opened in another folder.
function movedStorageDiskName($storageSpace, $folderPath, $shownName, $diskName, $openedKeyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $MovedName = $NameFinding = '';
  // / A name that opened is not what it is on the disk, so only one that did not open is looked at as it is.
  if ((string)$openedKeyId === '') $NameFinding = sealedNameFinding($storageSpace, $diskName);
  if ($NameFinding === '' && (string)$openedKeyId === '' && (string)$shownName === (string)$diskName && function_exists('sealedNameTag') && sealedNameTag((string)$diskName) !== '') $MovedName = (string)$diskName;
  else if ($NameFinding === '') list ($MovedName, $NameFinding) = newStorageDiskName($storageSpace, $folderPath, $shownName, TRUE, $openedKeyId);
  if ($NameFinding !== '') $MovedName = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $MovedName & $NameFinding are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace, $folderPath, $shownName, $diskName, $openedKeyId);
  return array($MovedName, $NameFinding); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find a name nothing in a folder of a space has yet, near the one wanted, & the name it is kept under on the disk,
// / from v5.1.0.
// / Accepts the space, the folder's path, the name wanted, whether a name too long to seal may be kept as it is & the identifier of the
// / key its name was sealed with where it had one, as newStorageDiskName() accepts them. Returns the name, the name on the disk, why there
// / is none, as newStorageDiskName() says, or exists where none up to 999 is free, & a sanity check, in that order.
// / The name wanted is used where it is free, & otherwise a number is put before its extension, as report (2).pdf, as freeStorageName()
// / does, & each is looked for as storageDiskName() looks for one, so a name is free only where neither it nor its seal is there.
// / Returns a sanity check, because the name & the name on the disk are given together or not at all.
function freeStorageDiskName($storageSpace, $folderPath, $wantedName, $mayStayPlain, $keptKeyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FreeName = $DiskName = $NameFinding = '';
  $NameIsJudged = FALSE;
  $nameStem = $nameExtension = $candidateName = $candidateKind = $candidateDisk = $candidatePath = $candidateKey = $candidateFinding = '';
  $dotPosition = $nameNumber = 0;
  $dotPosition = (int)strrpos((string)$wantedName, '.');
  $nameStem = ($dotPosition > 0) ? substr((string)$wantedName, 0, $dotPosition) : (string)$wantedName;
  $nameExtension = ($dotPosition > 0) ? substr((string)$wantedName, $dotPosition) : '';
  for ($nameNumber = 1; $nameNumber <= 999 && $FreeName === '' && $NameFinding === ''; $nameNumber++) {
    redeclare($candidateName, ($nameNumber === 1) ? (string)$wantedName : $nameStem.' ('.$nameNumber.')'.$nameExtension);
    if (!storageNameIsUsable($candidateName)) continue;
    list ($candidateKind, $candidateDisk, $candidatePath, $candidateKey) = storageDiskName($storageSpace, $folderPath, $candidateName);
    if ($candidateKind !== 'missing') continue;
    list ($candidateDisk, $candidateFinding) = newStorageDiskName($storageSpace, $folderPath, $candidateName, $mayStayPlain, $keptKeyId);
    // / A number only makes a name longer, so a name too long to seal is refused once.
    if ($candidateFinding !== '' && ($nameNumber === 1 or $candidateFinding !== 'name-long')) $NameFinding = $candidateFinding;
    else if ($candidateFinding === '') list ($FreeName, $DiskName) = array($candidateName, $candidateDisk); }
  if ($FreeName === '' && $NameFinding === '') $NameFinding = 'exists';
  if ($NameFinding !== '') list ($FreeName, $DiskName) = array('', '');
  $NameIsJudged = (($FreeName === '') === ($DiskName === '') && ($FreeName === '') !== ($NameFinding === ''));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FreeName, $DiskName, $NameFinding & $NameIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $nameStem, $nameExtension, $candidateName, $candidateKind, $candidateDisk, $candidatePath, $candidateKey, $candidateFinding, $dotPosition, $nameNumber, $storageSpace, $folderPath,
    $wantedName, $mayStayPlain, $keptKeyId);
  return array($FreeName, $DiskName, $NameFinding, $NameIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a name in a folder its sealed name, without replacing anything, from v5.1.0.
// / Accepts the folder's path, the name it has & the name it is given. Returns TRUE where it has the new name.
// / A file is given a second name with link(), which fails where the name is taken, & then loses its first, as placeStorageItem() puts
// / one in place. A disk that keeps no second name for a file has it renamed instead, as a folder is, where nothing has the name.
function renameStorageDiskName($folderPath, $oldName, $newName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameWasGiven = FALSE;
  $oldPath = $newPath = $targetKind = $targetPath = '';
  // / The status is what lstat hands back, which is FALSE until the name is found.
  $oldStatus = FALSE;
  $oldPath = (string)$folderPath.DIRECTORY_SEPARATOR.(string)$oldName;
  $newPath = (string)$folderPath.DIRECTORY_SEPARATOR.(string)$newName;
  clearstatcache(TRUE, $oldPath);
  $oldStatus = @lstat($oldPath);
  if (is_array($oldStatus) && ((int)$oldStatus['mode'] & 0170000) === 0100000 && @link($oldPath, $newPath)) $NameWasGiven = @unlink($oldPath);
  else if (is_array($oldStatus) && (((int)$oldStatus['mode'] & 0170000) === 0100000 or ((int)$oldStatus['mode'] & 0170000) === 0040000)) {
    list ($targetKind, $targetPath) = storageItemKind($folderPath, $newName);
    if ($targetKind === 'missing') $NameWasGiven = @rename($oldPath, $newPath); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NameWasGiven is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $oldPath, $newPath, $targetKind, $targetPath, $oldStatus, $folderPath, $oldName, $newName);
  return $NameWasGiven; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to seal every name in one folder of a space that its level would seal, for the walk that converts it, from v5.1.0.
// / Accepts the space, the folder's path & whether it is the top of a shared library. Returns how many names were sealed & how many could
// / have been & were not, in that order.
// / A name that is not sealed is sealed with the key Names says new names are sealed with, & one a key the walk seals again sealed is
// / opened & sealed again with it, each under the folder's IV, by renameStorageDiskName(), so nothing is ever replaced. A name taken by
// / then is given a number, as freeStorageDiskName() gives one. A sealed name nothing here opens, a name no request could name, a link &
// / anything else that is neither a file nor a folder, the folder a shared library keeps at its top & the IV itself are left as they
// / are, & so is a name of more than 127 bytes, which is never sealed, & is a warning. A space whose names are not sealed has nothing to
// / seal.
// / Returns a sanity check, because it is longer than 35 lines. No more names are counted than the folder held, & the IV & the folder.
function sealStorageFolderNames($storageSpace, $folderPath, $atSharedTop) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NamesSealed = $NamesFailed = 0;
  $NamesAreJudged = FALSE;
  $namesConsidered = 0;
  $ivIsReady = $ivIsJudged = $nameWasOpened = $nameIsJudged = FALSE;
  $folderIv = $sealKeyId = $entryName = $plainName = $openedKeyId = $sealedName = $freeName = $freeDisk = $freeFinding = $entryKind = $entryPath = '';
  $folderNames = array();
  $sealKeyId = (string)($storageSpace['Names']['Seal'] ?? '');
  if (storageSealsNames($storageSpace) && $sealKeyId !== '' && isset($storageSpace['Names']['Keys'][$sealKeyId])) {
    list ($ivIsReady, $folderIv, $ivIsJudged) = storageFolderIv($storageSpace, $folderPath);
    if (!$ivIsReady or !$ivIsJudged) $NamesFailed++;
    else $folderNames = @scandir((string)$folderPath, SCANDIR_SORT_NONE);
    if ($ivIsReady && !is_array($folderNames)) $NamesFailed++;
    if (is_array($folderNames)) foreach ($folderNames as $entryName) {
      if ($entryName === '.' or $entryName === '..' or !storageNameIsUsable($entryName) or ($atSharedTop === TRUE && storageNameIsKept($storageSpace, array(), $entryName))) continue;
      // / Only a file or a folder is sealed, because a link & anything else is never listed, followed or acted on.
      list ($entryKind, $entryPath) = storageItemKind($folderPath, $entryName);
      if ($entryKind !== 'file' && $entryKind !== 'folder') continue;
      redeclare($plainName, (string)$entryName);
      if (sealedNameTag((string)$entryName) !== '') {
        list ($nameWasOpened, $plainName, $openedKeyId) = openSealedName($storageSpace['Names']['Keys'], $folderIv, (string)$entryName);
        // / A name sealed with the key new names are, or with any key the walk does not seal again, is as sealed as it is meant to be.
        if (!$nameWasOpened or $openedKeyId === $sealKeyId or !in_array($openedKeyId, (array)($storageSpace['Names']['Reseal'] ?? array()), TRUE)) continue; }
      if (strlen($plainName) > 127) {
        warningEntry('A name of more than 127 bytes in the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).', in '.printableText((string)$folderPath, TRUE).', was kept as it is, because a name that long is never sealed.');
        continue; }
      $namesConsidered++;
      redeclare($sealedName, sealName($storageSpace['Names']['Keys'][$sealKeyId], $folderIv, $plainName));
      if ($sealedName !== '' && renameStorageDiskName($folderPath, $entryName, $sealedName)) $NamesSealed++;
      else if ($sealedName === '') $NamesFailed++;
      else {
        // / Something by that name is there already, as a name sealed while it was not, so a number is put before its extension.
        list ($freeName, $freeDisk, $freeFinding, $nameIsJudged) = freeStorageDiskName($storageSpace, $folderPath, $plainName, TRUE, '');
        if ($freeFinding === '' && $nameIsJudged && renameStorageDiskName($folderPath, $entryName, $freeDisk)) $NamesSealed++;
        else $NamesFailed++; } } }
  $NamesAreJudged = ($NamesSealed >= 0 && $NamesFailed >= 0 && $NamesSealed + $NamesFailed <= $namesConsidered + 2);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NamesSealed, $NamesFailed & $NamesAreJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $namesConsidered, $ivIsReady, $ivIsJudged, $nameWasOpened, $nameIsJudged, $folderIv, $sealKeyId, $entryName, $plainName, $openedKeyId, $sealedName, $freeName, $freeDisk, $freeFinding,
    $entryKind, $entryPath, $folderNames, $storageSpace, $folderPath, $atSharedTop);
  return array($NamesSealed, $NamesFailed, $NamesAreJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether the walk that converts a space reaches one of its folders, from v5.1.0.
// / Accepts the space & the folder's names. Returns TRUE where the space's Files & every folder from it down to the one named are folders
// / on one disk. A walk passes over a folder on another disk, & everything below it, as storageFilesAfter() does, so nothing listed
// / there is said to need the walk, & a space is never walked again for what it would pass over.
// / From v5.1.0 each folder is found under the name it is kept under on the disk, as storageDiskName() finds it.
function walkReachesStorageFolder($storageSpace, $pathNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WalkReachesFolder = FALSE;
  $folderPath = $pathName = $folderKind = $folderDisk = $folderKey = '';
  // / Each status is what lstat hands back, which is FALSE until a folder is found.
  $treeStatus = $folderStatus = FALSE;
  $folderPath = (string)($storageSpace['Tree'] ?? '');
  if ($folderPath !== '') {
    clearstatcache(TRUE, $folderPath);
    $treeStatus = @lstat($folderPath); }
  $WalkReachesFolder = (is_array($treeStatus) && ((int)$treeStatus['mode'] & 0170000) === 0040000 && is_array($pathNames));
  if ($WalkReachesFolder) foreach ($pathNames as $pathName) {
    list ($folderKind, $folderDisk, $folderPath, $folderKey) = storageDiskName($storageSpace, $folderPath, (string)$pathName);
    redeclare($folderStatus, ($folderKind === 'folder') ? @lstat($folderPath) : FALSE);
    if (!is_array($folderStatus) or ((int)$folderStatus['mode'] & 0170000) !== 0040000 or (int)$folderStatus['dev'] !== (int)$treeStatus['dev']) {
      $WalkReachesFolder = FALSE;
      break; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $WalkReachesFolder is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $folderPath, $pathName, $folderKind, $folderDisk, $folderKey, $treeStatus, $folderStatus, $storageSpace, $pathNames);
  return $WalkReachesFolder; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list a folder of a space.
// / Accepts the space & the folder's names. Returns whether it was listed, its entries, whether it holds more than were listed, what
// / was wrong, whether it listed a file its space's walk would encrypt & whether it listed a name its space's walk would seal, in that
// / order.
// / Each entry is a file or a folder, with its name, its size in bytes & when it was last changed. Folders come first, then files,
// / each in the order a person reads them, so 2 comes before 10. An encrypted file's size is the size of what was stored, from
// / v5.1.0, as storedFileLength() says. Each entry says whether it is Locked, from v5.1.0, which a file sealed with
// / a key of its user's that they cannot open is, as storedKeyIsLocked() says.
// / A link, a name no request could name & anything that is neither a file nor a folder is left out, because none can be acted on,
// / & a folder of more than 10,000 entries lists its first 10,000.
// / From v5.1.0 a personal space at the install or the user level says whether it listed a plain file with no second name,
// / which its walk would encrypt, as storedFileState() judges it. Nothing the Storage Core writes there is one, so another program put it
// / there. A file its walk passes over for good, as one with a second name or a damaged one, is not one, so a space is never walked
// / again for it, nor is one in a folder the walk does not reach, as walkReachesStorageFolder() says. Only a file no key encrypts is
// / opened again to be judged, & the first such file is enough. A space whose record of the keys its files need cannot be read says
// / none, because nothing could say which of its files are encrypted.
// / From v5.1.0 each name is the one its user gave it, opened as shownStorageName() opens it, & an entry whose name a key of
// / theirs that is locked, or that their sign in does not keep, sealed is Sealed & Locked, & is shown as it is on the disk. The IV the
// / folder's names are sealed under is never listed, because no user may name it. Such a space says too whether it listed a name that
// / is not sealed & that its walk would seal, which it does only where the folder's IV can be read or made, so it is never walked again
// / for a name it could not seal.
// / Returns a sanity check, because it is longer than 35 lines. The finding is empty only where the folder was listed.
function listStorageFolder($storageSpace, $pathNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderWasListed = $EntriesWereCut = $UnsealedWereListed = $UnsealedNamesWereListed = FALSE;
  $FolderEntries = array();
  $ListFinding = '';
  $folderWasFound = $keyIdsWereRead = $spaceIsWalked = $ivWasRead = $nameIsSealed = $namesAreWalked = FALSE;
  $folderPath = $folderFinding = $entryName = $entryKind = $entryPath = $entryKeyId = $unreadRecord = $folderIv = $ivFinding = $shownName = $openedKeyId = '';
  $folderNames = $entryStatus = $knownKeyIds = $spaceKeyIds = array();
  $entryLength = $ivChanged = 0;
  list ($folderWasFound, $folderPath, $folderFinding) = resolveStorageFolder($storageSpace, $pathNames);
  if (!$folderWasFound) $ListFinding = 'missing';
  else {
    $folderNames = @scandir($folderPath);
    if (!is_array($folderNames)) $ListFinding = 'unavailable';
    else {
      list ($keyIdsWereRead, $knownKeyIds, $spaceKeyIds, $unreadRecord) = storageKeyIds($storageSpace);
      list ($ivWasRead, $folderIv, $ivFinding, $ivChanged) = readStorageFolderIv($folderPath);
      $spaceIsWalked = ($keyIdsWereRead && (string)($storageSpace['Kind'] ?? '') === 'personal' && in_array((string)($storageSpace['Level'] ?? 'none'), array('install', 'user'), TRUE)
        && walkReachesStorageFolder($storageSpace, $pathNames));
      // / The walk seals a name only where this PHP can seal one & the folder's IV can be read or made.
      $namesAreWalked = ($spaceIsWalked && storageSealsNames($storageSpace) && function_exists('nameSealingIsAvailable') && nameSealingIsAvailable() && ($ivWasRead or $ivFinding === 'none'));
      foreach ($folderNames as $entryName) {
        if ($entryName === '.' or $entryName === '..' or !storageNameIsUsable($entryName) or storageNameIsKept($storageSpace, $pathNames, $entryName)) continue;
        if (count($FolderEntries) >= 10000) {
          $EntriesWereCut = TRUE;
          break; }
        list ($shownName, $nameIsSealed, $openedKeyId) = shownStorageName($storageSpace, $folderIv, $entryName);
        if (!storageNameIsUsable($shownName) or storageNameIsKept($storageSpace, $pathNames, $shownName)) continue;
        list ($entryKind, $entryPath) = storageItemKind($folderPath, $entryName);
        if ($entryKind !== 'file' && $entryKind !== 'folder') continue;
        redeclare($entryStatus, @lstat($entryPath));
        if (!is_array($entryStatus)) continue;
        list ($entryLength, $entryKeyId) = ($entryKind === 'file') ? describeStoredFile($entryPath, (int)$entryStatus['size'], $knownKeyIds) : array(0, '');
        if (!$UnsealedWereListed && $spaceIsWalked && $entryKind === 'file' && $entryKeyId === '' && (int)$entryStatus['nlink'] === 1
          && storedFileState($entryPath, $knownKeyIds) === 'plain') $UnsealedWereListed = TRUE;
        if (!$UnsealedNamesWereListed && $namesAreWalked && sealedNameTag((string)$entryName) === '' && strlen((string)$entryName) <= 127) $UnsealedNamesWereListed = TRUE;
        $FolderEntries[] = array('Name' => (string)$shownName, 'Kind' => $entryKind, 'Size' => $entryLength, 'Modified' => (int)$entryStatus['mtime'],
          'Locked' => ($nameIsSealed or (in_array($entryKeyId, $spaceKeyIds, TRUE) && storedKeyIsLocked($storageSpace, $entryKeyId))), 'Sealed' => $nameIsSealed); }
      usort($FolderEntries, 'compareStorageEntries');
      $FolderWasListed = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderWasFound, $keyIdsWereRead, $spaceIsWalked, $ivWasRead, $nameIsSealed, $namesAreWalked, $folderPath, $folderFinding, $entryName, $entryKind, $entryPath, $entryKeyId,
    $unreadRecord, $folderIv, $ivFinding, $shownName, $openedKeyId, $folderNames, $entryStatus, $knownKeyIds, $spaceKeyIds, $entryLength, $ivChanged, $storageSpace, $pathNames);
  return array($FolderWasListed, $FolderEntries, $EntriesWereCut, $ListFinding, $UnsealedWereListed, $UnsealedNamesWereListed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to order two entries of a folder, for usort().
// / Accepts the two entries. Returns below 0 where the first comes first, above 0 where the second does, & 0 where neither does.
// / A folder comes before a file, & two of a kind are in the order a person reads them, without regard to case.
function compareStorageEntries($firstEntry, $secondEntry) {
  // / Set variables.
  global $EnableMemoryProtection;
  $EntryOrder = 0;
  if ($firstEntry['Kind'] === $secondEntry['Kind']) $EntryOrder = strnatcasecmp($firstEntry['Name'], $secondEntry['Name']);
  else $EntryOrder = ($firstEntry['Kind'] === 'folder') ? -1 : 1;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $firstEntry, $secondEntry);
  return $EntryOrder; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find a name nothing in a folder has yet, near the one wanted.
// / Accepts the folder's path & the name wanted. Returns the name, or an empty string where none could be found.
// / The name wanted is used where it is free, & otherwise a number is put before its extension, as report (2).pdf, up to 999.
function freeStorageName($folderPath, $wantedName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FreeName = '';
  $nameStem = $nameExtension = $candidateName = $candidateKind = $candidatePath = '';
  $dotPosition = $nameNumber = 0;
  list ($candidateKind, $candidatePath) = storageItemKind($folderPath, $wantedName);
  if ($candidateKind === 'missing') $FreeName = (string)$wantedName;
  else {
    $dotPosition = (int)strrpos((string)$wantedName, '.');
    $nameStem = ($dotPosition > 0) ? substr((string)$wantedName, 0, $dotPosition) : (string)$wantedName;
    $nameExtension = ($dotPosition > 0) ? substr((string)$wantedName, $dotPosition) : '';
    for ($nameNumber = 2; $nameNumber <= 999 && $FreeName === ''; $nameNumber++) {
      redeclare($candidateName, $nameStem.' ('.$nameNumber.')'.$nameExtension);
      list ($candidateKind, $candidatePath) = storageItemKind($folderPath, $candidateName);
      if ($candidateKind === 'missing' && storageNameIsUsable($candidateName)) $FreeName = $candidateName; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $nameStem, $nameExtension, $candidateName, $candidateKind, $candidatePath, $dotPosition, $nameNumber, $folderPath, $wantedName);
  return $FreeName; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put a file or a folder that is ready in place under a name, without replacing what is there.
// / Accepts the path of what is ready, the folder it goes in & the name. Returns TRUE when it is there under that name.
// / A file is given a second name with link(), which fails where the name is taken, & then loses its first, so two requests putting
// / a file under one name at once can never replace each other's. A disk that keeps no second name for a file has it renamed into
// / place instead, where nothing has the name a moment before. A folder is renamed into place, where nothing has the name.
function placeStorageItem($readyPath, $folderPath, $itemName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ItemWasPlaced = FALSE;
  $targetPath = $targetKind = '';
  $readyStatus = array();
  $targetPath = (string)$folderPath.DIRECTORY_SEPARATOR.(string)$itemName;
  $readyStatus = @lstat($readyPath);
  if (is_array($readyStatus) && ((int)$readyStatus['mode'] & 0170000) === 0100000 && @link($readyPath, $targetPath)) $ItemWasPlaced = @unlink($readyPath);
  else if (is_array($readyStatus) && (((int)$readyStatus['mode'] & 0170000) === 0100000 or ((int)$readyStatus['mode'] & 0170000) === 0040000)) {
    list ($targetKind, $targetPath) = storageItemKind($folderPath, $itemName);
    if ($targetKind === 'missing') $ItemWasPlaced = @rename($readyPath, $targetPath); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $targetPath, $targetKind, $readyStatus, $readyPath, $folderPath, $itemName);
  return $ItemWasPlaced; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a name nothing else will ever pick, for a trash entry or something this core is still writing.
// / Accepts nothing. Returns the name, as 20261127061500-0a1b2c3d4e5f6a7b.
// / It is the moment it was made, to the second, then the microsecond as five hexadecimal digits & eleven random ones, so names made in
// / one second still sort in the order they were made, & a trash read backwards is newest first.
function storageEntryName() {
  // / Set variables.
  global $EnableMemoryProtection;
  $EntryName = '';
  $momentParts = array();
  $momentParts = explode(' ', microtime());
  $EntryName = gmdate('YmdHis', (int)$momentParts[1]).'-'.sprintf('%05x', min(999999, (int)round((float)$momentParts[0] * 1000000))).substr(bin2hex(random_bytes(6)), 0, 11);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $momentParts);
  return $EntryName; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a name for something this core is still writing, which nothing else will ever pick.
// / Accepts the folder it is written in. Returns the path.
function incomingStoragePath($incomingFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $IncomingPath = '';
  $IncomingPath = (string)$incomingFolder.DIRECTORY_SEPARATOR.storageEntryName();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $incomingFolder);
  return $IncomingPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a name in an incoming folder is a folder --storage --encrypt sets a file aside in, from v5.1.0.
// / Accepts the name. Returns TRUE where it is one.
// / Each is named as storageEntryName() names an entry, with .encrypting after it, which no upload & no copy is ever named, so one is
// / told apart from anything else waiting there by its name alone, & never by what it holds, which a copy of a user's folder could match.
function storageEntryIsEncrypting($entryName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $EntryIsEncrypting = FALSE;
  $EntryIsEncrypting = (is_string($entryName) && preg_match('/^[0-9]{14}-[a-f0-9]{16}\.encrypting$/D', $entryName) === 1);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryName);
  return $EntryIsEncrypting; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to add up the bytes a signed in account keeps.
// / Accepts the settings & the account. Returns whether everything was measured & the bytes, in that order.
// / It counts the account's folder in Users & its space in every personal library, its trash included, because a trash full of
// / deleted files still fills the disk. A shared library is the administrator's & is counted against nobody.
// / The Authentication Manager measures each folder, as it measures one for the listener.
function accountStorageBytes($storageSettings, $storageAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BytesWereMeasured = TRUE;
  $StoredBytes = 0;
  $measuredFolders = $libraryRecord = array();
  $libraryName = $accountFolder = $measuredFolder = $managerVersion = '';
  $folderWasMeasured = $managerIsLoaded = FALSE;
  $folderBytes = 0;
  $accountFolder = (string)($storageAccount['Folder'] ?? '');
  if (!function_exists('measureFolderBytes') && function_exists('loadEngineManager')) list ($managerIsLoaded, $managerVersion) = loadEngineManager('authenticationManager.php');
  if (preg_match('/^[a-f0-9]{18}$/D', $accountFolder) !== 1 or !function_exists('measureFolderBytes')) $BytesWereMeasured = FALSE;
  else {
    if ($storageSettings['UserLoc'] !== '') $measuredFolders[] = $storageSettings['UserLoc'].DIRECTORY_SEPARATOR.$accountFolder;
    foreach ($storageSettings['Libraries'] as $libraryName => $libraryRecord) if ($libraryRecord['Kind'] === 'personal') $measuredFolders[] = $libraryRecord['Root'].DIRECTORY_SEPARATOR.$accountFolder;
    foreach ($measuredFolders as $measuredFolder) {
      if (!is_dir($measuredFolder) or is_link($measuredFolder)) continue;
      list ($folderWasMeasured, $folderBytes) = measureFolderBytes($measuredFolder);
      if ($folderWasMeasured) $StoredBytes += (int)$folderBytes;
      else $BytesWereMeasured = FALSE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $measuredFolders, $libraryRecord, $libraryName, $accountFolder, $measuredFolder, $managerVersion, $folderWasMeasured, $managerIsLoaded, $folderBytes, $storageSettings, $storageAccount);
  return array($BytesWereMeasured, $StoredBytes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether a write of some bytes may go into a space.
// / Accepts the settings, the space, the account & the bytes. Returns whether it may & what stops it, in that order.
// / A write into a personal space is held to --User Storage Quota--, which is 0 for none, & is measured here, so the quota holds
// / whether or not the listener runs. What cannot be measured is let through & is a warning, as the listener lets it through.
// / Every write is held to --Storage Reserve--, on the disk of the library it goes to, so no library fills its disk to nothing.
// / What stops it is quota or disk-full, & is empty where it may go ahead.
function storageWriteAllows($storageSettings, $storageSpace, $storageAccount, $writeBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WriteAllowed = FALSE;
  $WriteFinding = '';
  $bytesWereMeasured = FALSE;
  $storedBytes = $incomingBytes = 0;
  $freeBytes = FALSE;
  $incomingBytes = max(0, (int)$writeBytes);
  if (($storageSpace['Kind'] ?? '') === 'personal' && (int)$storageSettings['QuotaBytes'] > 0) {
    list ($bytesWereMeasured, $storedBytes) = accountStorageBytes($storageSettings, $storageAccount);
    if (!$bytesWereMeasured) warningEntry('The files of '.(string)($storageAccount['Username'] ?? '').' could not be measured against --User Storage Quota--, so a write of '.$incomingBytes.' byte(s) was allowed.');
    else if ($storedBytes + $incomingBytes > (int)$storageSettings['QuotaBytes']) $WriteFinding = 'quota'; }
  if ($WriteFinding === '' && (int)$storageSettings['ReserveBytes'] > 0) {
    $freeBytes = @disk_free_space((string)($storageSpace['Disk'] ?? ''));
    if ($freeBytes !== FALSE && (float)$freeBytes - $incomingBytes < (float)$storageSettings['ReserveBytes']) $WriteFinding = 'disk-full'; }
  $WriteAllowed = ($WriteFinding === '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $bytesWereMeasured, $storedBytes, $incomingBytes, $freeBytes, $storageSettings, $storageSpace, $storageAccount, $writeBytes);
  return array($WriteAllowed, $WriteFinding); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a folder in a folder of a space.
// / Accepts the space, the folder's names & the new folder's name. Returns what happened, as an outcome a page names.
// / made means it is there. A name that is taken, kept back or unusable is refused, & a space the account may not write is read-only.
// / In a shared library, the account is recorded as the one that added the folder.
// / From v5.1.0 a space at the install or the user level keeps its name sealed, as newStorageDiskName() seals one, & a name too
// / long to seal is refused there as name-long.
function makeStorageSubfolder($storageSpace, $pathNames, $folderName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderOutcome = 'unavailable';
  $folderWasFound = $authorsWereRecorded = FALSE;
  $folderPath = $folderFinding = $itemKind = $itemDisk = $itemPath = $itemKey = $newDisk = $nameFinding = '';
  $treeEntries = array();
  $sealedSpace = $nameEncryption = array();
  // / From v5.1.0 a space that seals names is given the key a new name is sealed with, where it carries none.
  list ($sealedSpace, $nameEncryption) = sealedStorageSpace($storageSpace);
  if (empty($sealedSpace['MayWrite'])) $FolderOutcome = 'read-only';
  else if (!storageNameIsUsable($folderName) or storageNameIsKept($sealedSpace, $pathNames, $folderName)) $FolderOutcome = 'name-invalid';
  else {
    list ($folderWasFound, $folderPath, $folderFinding) = resolveStorageFolder($sealedSpace, $pathNames);
    if ($folderWasFound) list ($itemKind, $itemDisk, $itemPath, $itemKey) = storageDiskName($sealedSpace, $folderPath, $folderName);
    if ($folderWasFound && $itemKind === 'missing') list ($newDisk, $nameFinding) = newStorageDiskName($sealedSpace, $folderPath, $folderName, FALSE, '');
    if (!$folderWasFound) $FolderOutcome = 'missing';
    else if ($itemKind !== 'missing') $FolderOutcome = 'exists';
    else if ($nameFinding !== '') $FolderOutcome = $nameFinding;
    else if (@mkdir($folderPath.DIRECTORY_SEPARATOR.$newDisk, 0700)) {
      $FolderOutcome = 'made';
      list ($authorsWereRecorded, $treeEntries) = recordStorageAuthors($sealedSpace, $folderPath.DIRECTORY_SEPARATOR.$newDisk); } }
  shredStorageNames($sealedSpace);
  shredStorageEncryption($nameEncryption);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderWasFound, $authorsWereRecorded, $folderPath, $folderFinding, $itemKind, $itemDisk, $itemPath, $itemKey, $newDisk, $nameFinding, $treeEntries, $sealedSpace, $nameEncryption, $storageSpace, $pathNames, $folderName);
  return $FolderOutcome; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to gather what a write into a space needs in order to encrypt, from v5.1.0.
// / Accepts the space. Returns whether a write may go ahead & what it is written with, in that order.
// / What it is written with is the space's Level, the key each file's key is sealed with, as DataKey, & its identifier, as KeyId, &
// / Keys, which holds that key by its identifier, & Refused, which names why a write that may not go ahead may not, as a page names it.
// / At the install level the key is the data key, & the library records that its files need it before anything it encrypts is put in
// / place. At the user level, from v5.1.0, it is the newest key the signed in user's sign in keeps, & their space records that
// / its files need it first, as error 53007 says where it cannot. A sign in that keeps no key is refused as sign-in-again, because one
// / made before the user had a key keeps none. A space whose key cannot be read, or whose record cannot be written, is never written,
// / so nothing is ever kept in it unencrypted. Its record is error 53005.
// / From v5.1.0 a write that storageWritesAreHeld() holds is refused as it says, & a write into a personal space at a level
// / below the one its record of conversion names may put in it what that level would seal, so the record is let go.
// / From v5.1.7 it carries Compresses, which is TRUE where the space compresses what is written to it & this PHP can, as
// / storageCompressionIsLoaded() says, & is missing otherwise.
function storageWriteEncryption($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WriteMayGoAhead = FALSE;
  $StorageEncryption = array();
  $keyWasRead = $keyIsRecorded = $keysWereOpened = $conversionIsForgotten = FALSE;
  $dataKey = $keyId = $keyRecord = $keysFinding = $userKey = $heldFinding = '';
  $userKeys = array();
  $keyRecord = (string)($storageSpace['KeyRecord'] ?? '');
  $StorageEncryption = array('Level' => (string)($storageSpace['Level'] ?? 'none'), 'DataKey' => '', 'KeyId' => '', 'Known' => array(), 'Keys' => array(), 'Refused' => '');
  $heldFinding = storageWritesAreHeld($storageSpace);
  if ((string)($storageSpace['Kind'] ?? '') === 'personal' && storageLevelRank($StorageEncryption['Level']) < storageLevelRank(storageConversionLevel($storageSpace))) $conversionIsForgotten = forgetStorageConversion($storageSpace);
  if ($heldFinding !== '') $StorageEncryption['Refused'] = $heldFinding;
  else if ($StorageEncryption['Level'] === 'none') $WriteMayGoAhead = TRUE;
  else if ($StorageEncryption['Level'] === 'install') {
    list ($keyWasRead, $dataKey, $keyId) = storageDataKey();
    if ($keyWasRead) $keyIsRecorded = recordStorageKeyId($keyRecord, $keyId);
    if ($keyWasRead && !$keyIsRecorded) errorEntry('The library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not record that its files need the data key '.$keyId.', so nothing was written to it. The web server account must be able to write '.dirname($keyRecord).'.', 53005, FALSE);
    if ($keyWasRead && $keyIsRecorded) list ($StorageEncryption['DataKey'], $StorageEncryption['KeyId'], $StorageEncryption['Keys'], $WriteMayGoAhead) = array($dataKey, $keyId, array($keyId => $dataKey), TRUE); }
  else if ($StorageEncryption['Level'] === 'user' && (string)($storageSpace['SpaceKeyRecord'] ?? '') !== '') {
    $keyRecord = (string)$storageSpace['SpaceKeyRecord'];
    list ($keysWereOpened, $userKeys, $keysFinding) = storageUserKeys($storageSpace);
    if (!$keysWereOpened) $StorageEncryption['Refused'] = 'sign-in-again';
    else {
      $keyId = (string)array_key_first($userKeys);
      $keyIsRecorded = recordStorageKeyId($keyRecord, $keyId);
      if (!$keyIsRecorded) errorEntry('A space in the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not record that its files need its user\'s key '.$keyId.', so nothing was written to it. The web server account must be able to write '.dirname($keyRecord).'.', 53007, FALSE);
      else list ($StorageEncryption['DataKey'], $StorageEncryption['KeyId'], $StorageEncryption['Keys'], $WriteMayGoAhead) = array($userKeys[$keyId], $keyId, array($keyId => $userKeys[$keyId]), TRUE); }
    foreach ($userKeys as $keyId => $userKey) shredEncryptionBytes($userKeys[$keyId]); }
  if (!$WriteMayGoAhead && $StorageEncryption['Refused'] === '') $StorageEncryption['Refused'] = 'unavailable';
  // / From v5.1.7 a write to a space that compresses is compressed where PHP's zlib extension is here, & is written uncompressed,
  // / with a warning once in a process, where it is not, because a file written uncompressed is read as it always was.
  if ($WriteMayGoAhead && !empty($storageSpace['Compresses']) && $StorageEncryption['Level'] !== 'none') $StorageEncryption['Compresses'] = storageCompressionIsLoaded((string)($storageSpace['Library'] ?? ''));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $WriteMayGoAhead & $StorageEncryption are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $keyWasRead, $keyIsRecorded, $keysWereOpened, $conversionIsForgotten, $dataKey, $keyId, $keyRecord, $keysFinding, $userKey, $heldFinding, $userKeys, $storageSpace);
  return array($WriteMayGoAhead, $StorageEncryption); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say why nothing may be sealed with the key of the user whose space this is, where nothing may, from v5.1.0.
// / Accepts the space. Returns recovery-needed where the space is at the user level, --Recovery Keys-- is required & its user holds no
// / recovery key, & an empty string otherwise.
// / A file sealed with a user's key before they hold a recovery key would be lost with their password, so it waits until they make one,
// / & what is in the space can still be read, renamed, moved & deleted meanwhile.
function storageWritesAreHeld($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HeldFinding = '';
  if ((string)($storageSpace['Kind'] ?? '') === 'personal' && (string)($storageSpace['Level'] ?? 'none') === 'user' && empty($storageSpace['RecoveryHeld'])
    && function_exists('recoveryKeyPolicy') && recoveryKeyPolicy() === 'required') $HeldFinding = 'recovery-needed';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $HeldFinding is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace);
  return $HeldFinding; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to encrypt one file a page uploaded into the space's incoming folder, from v5.1.0.
// / Accepts where PHP keeps the upload, where it is to wait & what storageWriteEncryption() gathered. Returns TRUE when it is whole there.
// / It is encrypted straight from where PHP kept it, so what was uploaded never reaches the library's disk unencrypted, & where PHP
// / kept it is taken away as soon as it is encrypted, rather than when the request ends. One that is not whole is taken away.
// / From v5.1.7 it is compressed as it is encrypted where what it is encrypted with says Compresses, as compressFileStream()
// / compresses a file.
function encryptStorageUpload($uploadPath, $incomingPath, $storageEncryption) {
  // / Set variables.
  global $EnableMemoryProtection;
  $UploadWasEncrypted = FALSE;
  $uploadHandle = $incomingHandle = NULL;
  // / The status is what fstat hands back, which is FALSE until the upload is opened.
  $uploadStatus = FALSE;
  $streamWasEncrypted = $streamIsJudged = $incomingWasMade = $streamWasCompressed = FALSE;
  $bytesWritten = 0;
  $uploadHandle = @fopen((string)$uploadPath, 'rb');
  if (is_resource($uploadHandle)) $uploadStatus = @fstat($uploadHandle);
  if (is_array($uploadStatus)) $incomingHandle = @fopen((string)$incomingPath, 'xb');
  $incomingWasMade = is_resource($incomingHandle);
  if ($incomingWasMade) {
    @chmod((string)$incomingPath, 0600);
    if (!empty($storageEncryption['Compresses'])) list ($streamWasEncrypted, $bytesWritten, $streamIsJudged, $streamWasCompressed) = compressFileStream($uploadHandle, (int)$uploadStatus['size'], $incomingHandle, (string)($storageEncryption['DataKey'] ?? ''),
      (string)($storageEncryption['KeyId'] ?? ''));
    else list ($streamWasEncrypted, $bytesWritten, $streamIsJudged) = encryptFileStream($uploadHandle, (int)$uploadStatus['size'], $incomingHandle, (string)($storageEncryption['DataKey'] ?? ''), (string)($storageEncryption['KeyId'] ?? ''));
    if (!fclose($incomingHandle)) $streamWasEncrypted = FALSE; }
  if (is_resource($uploadHandle)) fclose($uploadHandle);
  @unlink((string)$uploadPath);
  $UploadWasEncrypted = ($streamWasEncrypted && $streamIsJudged);
  if (!$UploadWasEncrypted && $incomingWasMade) @unlink((string)$incomingPath);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $uploadHandle, $incomingHandle, $uploadStatus, $streamWasEncrypted, $streamIsJudged, $incomingWasMade, $streamWasCompressed, $bytesWritten, $uploadPath, $incomingPath, $storageEncryption);
  return $UploadWasEncrypted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep one file a page uploaded, in a folder of a space whose writes were allowed.
// / Accepts the space, the folder's path & names, the upload & what to do where its name is taken, which is refuse or keep, which
// / keeps both. Returns the name it was kept under & the reason it was not, in that order. Exactly one of them is empty.
// / It gathers what a space at the install level is written with itself, from v5.1.0, & storeUploadedFileAt() keeps it.
function storeUploadedFile($storageSpace, $folderPath, $pathNames, $uploadedFile, $whenTaken) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StoredName = $RefusedReason = '';
  $writeMayGoAhead = $storeIsJudged = $sealIsJudged = FALSE;
  $storageEncryption = $sealingSpace = array();
  list ($writeMayGoAhead, $storageEncryption) = storageWriteEncryption($storageSpace);
  // / From v5.1.0 its name is sealed with the key it is encrypted with.
  if ($writeMayGoAhead) list ($sealingSpace, $sealIsJudged) = sealingStorageSpace($storageSpace, $storageEncryption);
  if ($writeMayGoAhead) list ($StoredName, $RefusedReason, $storeIsJudged) = storeUploadedFileAt($sealingSpace, $folderPath, $pathNames, $uploadedFile, $whenTaken, $storageEncryption);
  else $RefusedReason = ((string)($storageEncryption['Refused'] ?? '') !== '') ? (string)$storageEncryption['Refused'] : 'unavailable';
  // / A store that names both a name & a reason, or neither, is answered as one that failed.
  if ($writeMayGoAhead && !$storeIsJudged) list ($StoredName, $RefusedReason) = array('', 'upload-failed');
  shredStorageNames($sealingSpace);
  if (isset($storageEncryption['DataKey'])) shredEncryptionBytes($storageEncryption['DataKey']);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $writeMayGoAhead, $storeIsJudged, $sealIsJudged, $storageEncryption, $sealingSpace, $storageSpace, $folderPath, $pathNames, $uploadedFile, $whenTaken);
  return array($StoredName, $RefusedReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep one file a page uploaded, in a folder of a space whose writes were allowed, as what it is written with says.
// / Accepts the space, the folder's path & names, the upload, what to do where its name is taken, which is refuse or keep, which
// / keeps both, & what storageWriteEncryption() gathered. Returns the name it was kept under & the reason it was not, in that order.
// / Exactly one of them is empty.
// / It waits in the space's incoming folder until it is whole, & is then put in place, so a half written file is never seen. At the
// / install level it is encrypted as it is taken from where PHP kept it, from v5.1.0, & at the user level too, with its user's
// / key, from v5.1.0, & one that cannot be is never kept.
// / In a shared library, the account is recorded as the one that added it while it waits, & the record goes with it where it cannot
// / be put in place. The reason is an outcome a page names.
// / From v5.1.0 its name is kept sealed with the key it is encrypted with, as newStorageDiskName() seals one, where the space
// / carries that key in Names, as sealingStorageSpace() gives it, & a name too long to seal is refused there as name-long.
// / From v5.1.7 it is compressed where what it is written with says Compresses & its name is not one storageCompressionSkips()
// / skips.
// / From v5.1.8 it returns the version of the file it kept as well, as storageFileVersion() gives it, after what it returned
// / before. It is read before the file has its name, so it is never another's, & the file is given its time by this server, as a file
// / written over is, so a share with a clock of its own does not change it.
// / From v5.1.8 it has a name only once the disk has said that it holds the whole of it, as storageFileIsOnDisk() asks, so whoever is told
// / it was uploaded may delete their own copy. One the disk does not hold is upload-failed, & nothing of it is left. Purple_Team NCR-0065.
// / Returns a sanity check, because it is longer than 35 lines. Exactly one of the name & the reason is empty.
function storeUploadedFileAt($storageSpace, $folderPath, $pathNames, $uploadedFile, $whenTaken, $storageEncryption) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StoredName = $RefusedReason = $StoredVersion = '';
  $StoreIsJudged = FALSE;
  $uploadError = $authorsForgotten = $uploadBytes = 0;
  $uploadName = $incomingPath = $targetKind = $targetPath = $targetDisk = $targetKey = $diskName = $nameFinding = '';
  $authorsWereRecorded = $uploadIsEncrypted = $nameIsJudged = FALSE;
  $treeEntries = array();
  $uploadError = (int)($uploadedFile['Error'] ?? UPLOAD_ERR_NO_FILE);
  $uploadName = (string)($uploadedFile['Name'] ?? '');
  $uploadIsEncrypted = in_array((string)($storageEncryption['Level'] ?? 'none'), array('install', 'user'), TRUE);
  if ($uploadError === UPLOAD_ERR_INI_SIZE or $uploadError === UPLOAD_ERR_FORM_SIZE) $RefusedReason = 'too-large';
  else if ($uploadError !== UPLOAD_ERR_OK or !is_uploaded_file((string)($uploadedFile['Path'] ?? ''))) $RefusedReason = 'upload-failed';
  else if (!storageNameIsUsable($uploadName) or storageNameIsKept($storageSpace, $pathNames, $uploadName)) $RefusedReason = 'name-invalid';
  else if ($uploadIsEncrypted && (string)($storageEncryption['KeyId'] ?? '') === '') $RefusedReason = 'unavailable';
  else {
    if ($whenTaken === 'keep') list ($StoredName, $diskName, $nameFinding, $nameIsJudged) = freeStorageDiskName($storageSpace, $folderPath, $uploadName, FALSE, '');
    else {
      list ($targetKind, $targetDisk, $targetPath, $targetKey) = storageDiskName($storageSpace, $folderPath, $uploadName);
      if ($targetKind !== 'missing') $nameFinding = 'exists';
      else list ($diskName, $nameFinding) = newStorageDiskName($storageSpace, $folderPath, $uploadName, FALSE, '');
      if ($nameFinding === '') list ($StoredName, $nameIsJudged) = array($uploadName, TRUE); }
    $incomingPath = incomingStoragePath($storageSpace['Incoming']);
    // / What the page sent is measured before it is moved, because what the disk kept of it is held to that.
    $uploadBytes = isset($uploadedFile['Bytes']) ? max(0, (int)$uploadedFile['Bytes']) : (int)@filesize((string)$uploadedFile['Path']);
    // / From v5.1.7 a file whose name says it is compressed already is not tried.
    if (!empty($storageEncryption['Compresses']) && storageCompressionSkips($uploadName)) $storageEncryption['Compresses'] = FALSE;
    if ($nameFinding !== '' or !$nameIsJudged or $StoredName === '' or $diskName === '') $RefusedReason = ($nameFinding !== '') ? $nameFinding : 'unavailable';
    else if ($uploadIsEncrypted && !encryptStorageUpload((string)$uploadedFile['Path'], $incomingPath, $storageEncryption)) {
      $RefusedReason = 'upload-failed';
      warningEntry('An upload to the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not be encrypted into '.$incomingPath.', so it was not kept.'); }
    else if (!$uploadIsEncrypted && !@move_uploaded_file((string)$uploadedFile['Path'], $incomingPath)) $RefusedReason = 'upload-failed';
    else {
      @chmod($incomingPath, 0600);
      @touch($incomingPath, time());
      if (!storageFileIsOnDisk($incomingPath, $uploadBytes, $uploadIsEncrypted ? (string)$storageEncryption['KeyId'] : '')) {
        $RefusedReason = 'upload-failed';
        warningEntry('An upload to the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not be kept whole on its disk, at '.$incomingPath.', so it was not kept.');
        @unlink($incomingPath); }
      else {
        $StoredVersion = storagePathVersion($incomingPath);
        list ($authorsWereRecorded, $treeEntries) = recordStorageAuthors($storageSpace, $incomingPath);
        if (!placeStorageItem($incomingPath, $folderPath, $diskName)) {
          list ($targetKind, $targetPath) = storageItemKind($folderPath, $diskName);
          $RefusedReason = ($targetKind === 'missing') ? 'upload-failed' : 'exists';
          if ($targetKind === 'missing') warningEntry('An upload to the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not be put in place from '.$incomingPath.'.');
          $authorsForgotten = forgetStorageAuthors((string)($storageSpace['Authors'] ?? ''), $treeEntries);
          @unlink($incomingPath); } } } }
  if ($RefusedReason !== '') $StoredName = $StoredVersion = '';
  $StoreIsJudged = (($StoredName === '') !== ($RefusedReason === ''));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $uploadError, $authorsForgotten, $uploadBytes, $uploadName, $incomingPath, $targetKind, $targetPath, $targetDisk, $targetKey, $diskName, $nameFinding, $authorsWereRecorded, $uploadIsEncrypted, $nameIsJudged,
    $treeEntries, $storageSpace, $folderPath, $pathNames, $uploadedFile, $whenTaken, $storageEncryption);
  return array($StoredName, $RefusedReason, $StoreIsJudged, $StoredVersion); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep the files a page uploaded, in a folder of a space.
// / Accepts the settings, the space, the account, the folder's names, the uploads & what to do where a name is taken, which is refuse
// / or keep. Returns what happened, the names each file was kept under & the reason each other was not, in that order.
// / Every upload is measured together against the quota & the reserve first, & nothing is kept where they would not allow all of it.
// / At the install level each is measured as the size it takes once it is encrypted, & the data key is read once for all of them. From
// / v5.1.7 each that may be compressed is measured as the most a compressed file of its length takes.
// / uploaded means every file was kept, & partly-uploaded that some were. A file not kept is named with the outcome a page names.
// / From v5.1.8 it returns the version of each file it kept as well, in the order of their names, after what it returned before.
function storeUploadedFiles($storageSettings, $storageSpace, $storageAccount, $pathNames, $uploadedFiles, $whenTaken) {
  // / Set variables.
  global $EnableMemoryProtection;
  $UploadOutcome = 'unavailable';
  $StoredNames = $RefusedNames = $StoredVersions = array();
  $folderWasFound = $writeAllowed = $writeMayGoAhead = $storeIsJudged = $sealIsJudged = FALSE;
  $folderPath = $folderFinding = $writeFinding = $storedName = $refusedReason = $storedVersion = '';
  $uploadedFile = $storageEncryption = $sealingSpace = array();
  $totalBytes = $uploadBytes = 0;
  if (empty($storageSpace['MayWrite'])) $UploadOutcome = 'read-only';
  else if (!is_array($uploadedFiles) or count($uploadedFiles) === 0) $UploadOutcome = 'upload-failed';
  else {
    list ($folderWasFound, $folderPath, $folderFinding) = resolveStorageFolder($storageSpace, $pathNames);
    if ($folderWasFound) list ($writeMayGoAhead, $storageEncryption) = storageWriteEncryption($storageSpace);
    // / From v5.1.0 each name is sealed with the key its file is encrypted with.
    if ($writeMayGoAhead) list ($sealingSpace, $sealIsJudged) = sealingStorageSpace($storageSpace, $storageEncryption);
    foreach ($uploadedFiles as $uploadedFile) {
      redeclare($uploadBytes, max(0, (int)($uploadedFile['Bytes'] ?? 0)));
      // / From v5.1.7 a file that may be compressed is measured as the most a compressed file of its length takes.
      if (!empty($storageEncryption['Compresses']) && function_exists('compressedFileBytesAtMost')) $totalBytes += max($uploadBytes, compressedFileBytesAtMost($uploadBytes));
      else $totalBytes += (in_array((string)($storageEncryption['Level'] ?? 'none'), array('install', 'user'), TRUE) && function_exists('encryptedFileBytes')) ? max($uploadBytes, encryptedFileBytes($uploadBytes)) : $uploadBytes; }
    if ($folderWasFound && $writeMayGoAhead) list ($writeAllowed, $writeFinding) = storageWriteAllows($storageSettings, $storageSpace, $storageAccount, $totalBytes);
    if (!$folderWasFound) $UploadOutcome = 'missing';
    else if (!$writeMayGoAhead) $UploadOutcome = ((string)($storageEncryption['Refused'] ?? '') !== '') ? (string)$storageEncryption['Refused'] : 'unavailable';
    else if (!$writeAllowed) $UploadOutcome = $writeFinding;
    else foreach ($uploadedFiles as $uploadedFile) {
      list ($storedName, $refusedReason, $storeIsJudged, $storedVersion) = storeUploadedFileAt($sealingSpace, $folderPath, $pathNames, $uploadedFile, $whenTaken, $storageEncryption);
      if (!$storeIsJudged) list ($storedName, $refusedReason) = array('', 'upload-failed');
      if ($storedName !== '') $StoredVersions[] = $storedVersion;
      if ($storedName !== '') $StoredNames[] = array('Name' => (string)$uploadedFile['Name'], 'StoredAs' => $storedName);
      else $RefusedNames[] = array('Name' => printableText((string)($uploadedFile['Name'] ?? ''), TRUE), 'Outcome' => $refusedReason); }
    if (count($StoredNames) > 0 && count($RefusedNames) === 0) $UploadOutcome = 'uploaded';
    else if (count($StoredNames) > 0) $UploadOutcome = 'partly-uploaded';
    else if (count($RefusedNames) > 0) $UploadOutcome = (string)$RefusedNames[0]['Outcome']; }
  shredStorageNames($sealingSpace);
  if (isset($storageEncryption['DataKey'])) shredEncryptionBytes($storageEncryption['DataKey']);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderWasFound, $writeAllowed, $writeMayGoAhead, $storeIsJudged, $sealIsJudged, $folderPath, $folderFinding, $writeFinding, $storedName, $refusedReason, $storedVersion, $uploadedFile, $storageEncryption,
    $sealingSpace, $totalBytes, $uploadBytes, $storageSettings, $storageSpace, $storageAccount, $pathNames, $uploadedFiles, $whenTaken);
  return array($UploadOutcome, $StoredNames, $RefusedNames, $StoredVersions); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep one file a page sent in a personal space, under the name the page gives it, from v5.1.7.
// / Accepts the settings, the space, the account, the folder's names, the name, the mode & the uploads. Returns what happened, as an
// / outcome a page names. written means it is there.
// / new keeps it where nothing has the name, as an upload that refuses a name that is taken does, & over writes it over a file that is
// / there, as writeStorageFileOver() says. Either keeps it under the name the page gives, rather than the name the browser sent the file
// / with, & never where the account's rules say, because an app decides where each of its files is kept. Exactly one file is kept.
// / A shared library is never written this way, because who added a file there decides who may delete it for good, & a file written
// / over would change hands. It is answered action-invalid, as a mode that is neither is.
// / The sanity check writeStorageFileOver() returns is consumed here, & one that fails is answered upload-failed, & from v5.1.7
// / is a warning that names what it was answered, because a failed check changes what the page is told (convention 10).
// / From v5.1.8 a file written, new or over another, is answered with its version as Storage-Version, as a file sent is, so a
// / page that keeps writing it can name the version it means to replace each time, from the first. A write that may only replace one
// / version names it in the upload, as Expect, which answerStorageAction() reads from the request, & is answered changed where the file is
// / another version now.
function writeStorageFile($storageSettings, $storageSpace, $storageAccount, $pathNames, $itemName, $writeMode, $uploadedFiles) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WriteOutcome = 'unavailable';
  $writtenVersion = '';
  $namedUpload = $storedNames = $refusedNames = $storedVersions = array();
  $overIsJudged = FALSE;
  if ((string)($storageSpace['Kind'] ?? '') !== 'personal' or !in_array($writeMode, array('new', 'over'), TRUE)) $WriteOutcome = 'action-invalid';
  else if (empty($storageSpace['MayWrite'])) $WriteOutcome = 'read-only';
  else if (!is_array($uploadedFiles) or count($uploadedFiles) !== 1 or !is_array(reset($uploadedFiles))) $WriteOutcome = 'upload-failed';
  else {
    $namedUpload = reset($uploadedFiles);
    $namedUpload['Name'] = (string)$itemName;
    if ($writeMode === 'new') list ($WriteOutcome, $storedNames, $refusedNames, $storedVersions) = storeUploadedFiles($storageSettings, $storageSpace, $storageAccount, $pathNames, array($namedUpload), 'refuse');
    else list ($WriteOutcome, $overIsJudged, $writtenVersion) = writeStorageFileOver($storageSettings, $storageSpace, $storageAccount, $pathNames, $itemName, $namedUpload);
    if ($writeMode === 'new' && $WriteOutcome === 'uploaded') list ($WriteOutcome, $writtenVersion) = array('written', (string)reset($storedVersions));
    if ($writeMode === 'over' && !$overIsJudged) {
      warningEntry('Writing a file over another in the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' answered '.$WriteOutcome.', which its own sanity check does not bear out, so it was answered upload-failed.');
      $WriteOutcome = 'upload-failed'; }
    if ($WriteOutcome === 'written' && $writtenVersion !== '' && !headers_sent()) header('Storage-Version: '.$writtenVersion); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $WriteOutcome is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $writtenVersion, $namedUpload, $storedNames, $refusedNames, $storedVersions, $overIsJudged, $storageSettings, $storageSpace, $storageAccount, $pathNames, $itemName, $writeMode, $uploadedFiles);
  return $WriteOutcome; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find & open the file a write over is to replace, by the name its user gave it, from v5.1.8.
// / Accepts the space, the folder's path & the name. Returns the kind, the name on the disk, the path & the identifier of the key that
// / sealed the name, as storageDiskName() returns them, & a handle on the file, opened to be read, in that order. There is a handle only
// / where the kind is file & the path names the very file it is open on.
// / For the moment a file is set aside, as replaceStoredFileAside() sets one, nothing has its name, & a page told its file is missing would
// / make another. Whatever sets a file aside, or seals its name, holds the space's lock, so a name nothing has is looked for once more
// / with that lock held, when each file of the space has its name. The kind is busy where the lock could not be had, because nobody can
// / say then. Another write may put a file in place between one being found & opened, so it is found again, three times at most.
// / Returns no sanity check of its own, because the handle is one: whoever is handed none has no file to judge, & judges none.
function openStorageFileToReplace($storageSpace, $folderPath, $itemName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ItemKind = 'missing';
  $DiskName = $ItemPath = $KeyId = '';
  $FileHandle = $lockHandle = NULL;
  $fileIsNamed = FALSE;
  $openTries = 0;
  do {
    $openTries++;
    list ($ItemKind, $DiskName, $ItemPath, $KeyId) = storageDiskName($storageSpace, $folderPath, $itemName);
    if ($ItemKind === 'missing') {
      redeclare($lockHandle, waitForStorageSpace($storageSpace));
      if (is_resource($lockHandle)) list ($ItemKind, $DiskName, $ItemPath, $KeyId) = storageDiskName($storageSpace, $folderPath, $itemName);
      else $ItemKind = 'busy';
      releaseStorageSpace($lockHandle); }
    if ($ItemKind === 'file') {
      redeclare($FileHandle, @fopen($ItemPath, 'rb'));
      $fileIsNamed = storageHandleIsNamed($FileHandle, $ItemPath);
      if (!$fileIsNamed && is_resource($FileHandle)) fclose($FileHandle); } }
  while ($ItemKind === 'file' && !$fileIsNamed && $openTries < 3);
  if (!$fileIsNamed) $FileHandle = NULL;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ItemKind, $DiskName, $ItemPath, $KeyId & $FileHandle are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $lockHandle, $fileIsNamed, $openTries, $storageSpace, $folderPath, $itemName);
  return array($ItemKind, $DiskName, $ItemPath, $KeyId, $FileHandle); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hand what a page sent to the disk, & to say whether the disk holds the whole of it, from v5.1.8.
// / From v5.1.8 every upload & every copy is asked of it too, & what a page sent is what the source of a copy holds there.
// / Accepts the path it waits at, how many bytes the page sent & the identifier of the key they were sealed with, or an empty string where
// / they were not sealed. Returns TRUE where the disk has said that it holds the file, & the file holds all that was sent.
// / What a program writes may be in memory alone for half a minute, & a disk may keep a file's new name before the text it names, as XFS
// / does, so a power cut between the two would leave the name holding nothing. An NFS server with no room left for the account keeps the
// / part it had room for, & says so only as the file is closed, which PHP passes over. fsync() waits for the disk & hands on what it says.
// / The size is held to what was sent as well, because a loss is told once, & PHP may have passed over it already. A sealed file's is held
// / to its header, which names what was sent, as it is each time the file is read, because nothing else says how much a compressed one takes.
// / PHP has fsync() from 8.1, the oldest PHP this runs on from v5.1.0. Where php.ini refuses it nobody can say what the disk holds, so
// / nothing is taken to be held.
function storageFileIsOnDisk($filePath, $sentBytes, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileIsOnDisk = FALSE;
  $fileHandle = NULL;
  // / The status is what fstat hands back, which is FALSE until the disk has said that it holds the file.
  $handleStatus = FALSE;
  $fileState = '';
  $encryptionHeader = array();
  $fileHandle = @fopen((string)$filePath, 'r+b');
  if (is_resource($fileHandle) && function_exists('fsync') && @fsync($fileHandle)) $handleStatus = @fstat($fileHandle);
  if (is_array($handleStatus) && (string)$keyId === '') $FileIsOnDisk = ((int)$handleStatus['size'] === (int)$sentBytes);
  else if (is_array($handleStatus)) {
    list ($fileState, $encryptionHeader) = classifyEncryptedFile($fileHandle, (int)$handleStatus['size'], array((string)$keyId));
    $FileIsOnDisk = ($fileState === 'encrypted' && (int)($encryptionHeader['Length'] ?? -1) === (int)$sentBytes); }
  if (is_resource($fileHandle)) fclose($fileHandle);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FileIsOnDisk is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $fileHandle, $handleStatus, $fileState, $encryptionHeader, $filePath, $sentBytes, $keyId);
  return $FileIsOnDisk; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write one file a page sent over a file of a personal space that is there, from v5.1.7.
// / Accepts the settings, the space, the account, the folder's names, the name & the upload. Returns what happened, as an outcome a
// / page names, & a sanity check, in that order.
// / What is written waits in the space's incoming folder until it is whole, encrypted & compressed as an upload is, & is then renamed
// / over the file, so whoever reads it finds what was there or what was written, & never part of either. It keeps the name it is kept
// / under on the disk, sealed or not, so its name is never kept less sealed than it was. What was there is gone, as it is when an editor
// / saves over a file. A file sealed with a key its user cannot open now, or one that cannot be read, is never written over, so nothing a
// / recovery key could still open is lost, & is answered as reading it would be.
// / The quota is held to how much more it takes than the file it replaces, & the reserve to all of it, because both are on the disk
// / until it is in place.
// / missing means nothing has the name, & action-invalid that a folder or anything else that is not a file has it. From v5.1.8
// / a file that is only set aside for a moment is waited for, as openStorageFileToReplace() says, & is never answered missing.
// / From v5.1.8 the file is held while what was written is put in its place, as holdStorageFile() holds it, & an upload that
// / names the version it Expects, as storageFileVersion() gives it, is put in place only where the file is that version still, & is
// / answered changed where it is not, & busy where the file could not be held. It returns the version of what it put in place as well,
// / after the two it returned before, so a caller that reads two reads what it always did. replaceStoredFile() puts it in place, so a
// / write that fails on a share leaves the file as it was. What was written is given its time by this server, because a share has a
// / clock of its own, & the version of a long file holds the time.
// / From v5.1.8 nothing touches the file until the disk has said that it holds the whole of what was written, as
// / storageFileIsOnDisk() asks it, so a power cut leaves the old file or the new one, & never neither. Where the disk does not hold all of
// / it the write is answered upload-failed, which is a warning, & the file is as it was.
// / Returns a sanity check, because it is longer than 35 lines. written is answered where the file was put in place, & nowhere else.
function writeStorageFileOver($storageSettings, $storageSpace, $storageAccount, $pathNames, $itemName, $uploadedFile) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WriteOutcome = 'unavailable';
  $WriteIsJudged = FALSE;
  $WrittenVersion = '';
  $folderWasFound = $writeMayGoAhead = $quotaAllows = $reserveAllows = $uploadIsEncrypted = $fileWasWritten = $fileIsOnDisk = $fileWasPlaced = $holdIsJudged = $replaceIsJudged = FALSE;
  $folderPath = $folderFinding = $itemKind = $itemDisk = $itemPath = $itemKey = $fileState = $fileKey = $quotaFinding = $reserveFinding = $incomingPath = $keyId = $expectedVersion = $holdFinding = $heldVersion = '';
  $storageEncryption = $encryptionHeader = $quotaSettings = $reserveSettings = array();
  $fileHandle = $heldHandle = NULL;
  $expectedVersion = (string)($uploadedFile['Expect'] ?? '');
  // / The status is what fstat hands back, which is FALSE until the file is found & opened.
  $handleStatus = FALSE;
  $uploadError = $uploadBytes = $writeBytes = $fileLength = 0;
  $uploadError = (int)($uploadedFile['Error'] ?? UPLOAD_ERR_NO_FILE);
  $uploadBytes = max(0, (int)($uploadedFile['Bytes'] ?? 0));
  list ($folderWasFound, $folderPath, $folderFinding) = resolveStorageFolder($storageSpace, $pathNames);
  // / The file is judged as reading it would be, through a handle on the file the name names & on nothing put in its place.
  if ($folderWasFound) list ($itemKind, $itemDisk, $itemPath, $itemKey, $fileHandle) = openStorageFileToReplace($storageSpace, $folderPath, $itemName);
  if (is_resource($fileHandle)) $handleStatus = @fstat($fileHandle);
  if (is_array($handleStatus)) list ($fileState, $encryptionHeader, $fileKey, $fileLength) = prepareStoredFileRead($storageSpace, $fileHandle, (int)$handleStatus['size'], $itemPath);
  if (is_resource($fileHandle)) fclose($fileHandle);
  if (!$folderWasFound or $itemKind === 'missing') $WriteOutcome = 'missing';
  else if ($itemKind === 'busy') $WriteOutcome = 'busy';
  else if ($itemKind !== 'file') $WriteOutcome = 'action-invalid';
  else if ($uploadError === UPLOAD_ERR_INI_SIZE or $uploadError === UPLOAD_ERR_FORM_SIZE) $WriteOutcome = 'too-large';
  else if ($uploadError !== UPLOAD_ERR_OK or !is_uploaded_file((string)($uploadedFile['Path'] ?? ''))) $WriteOutcome = 'upload-failed';
  else if ($fileState === 'locked') $WriteOutcome = 'locked';
  else if ($fileState === 'keyless') $WriteOutcome = 'sign-in-again';
  else if ($fileState !== 'plain' && $fileState !== 'encrypted') $WriteOutcome = 'unavailable';
  else {
    list ($writeMayGoAhead, $storageEncryption) = storageWriteEncryption($storageSpace);
    $uploadIsEncrypted = in_array((string)($storageEncryption['Level'] ?? 'none'), array('install', 'user'), TRUE);
    if (!empty($storageEncryption['Compresses']) && storageCompressionSkips((string)$itemName)) $storageEncryption['Compresses'] = FALSE;
    // / It is measured as storeUploadedFiles() measures an upload, as the most it can take once it is encrypted or compressed.
    if (!empty($storageEncryption['Compresses']) && function_exists('compressedFileBytesAtMost')) $writeBytes = max($uploadBytes, compressedFileBytesAtMost($uploadBytes));
    else $writeBytes = ($uploadIsEncrypted && function_exists('encryptedFileBytes')) ? max($uploadBytes, encryptedFileBytes($uploadBytes)) : $uploadBytes;
    list ($quotaSettings, $reserveSettings) = array($storageSettings, $storageSettings);
    list ($quotaSettings['ReserveBytes'], $reserveSettings['QuotaBytes']) = array(0, 0);
    if ($writeMayGoAhead) list ($quotaAllows, $quotaFinding) = storageWriteAllows($quotaSettings, $storageSpace, $storageAccount, max(0, $writeBytes - (int)$handleStatus['size']));
    if ($quotaAllows) list ($reserveAllows, $reserveFinding) = storageWriteAllows($reserveSettings, $storageSpace, $storageAccount, $writeBytes);
    if (!$writeMayGoAhead) $WriteOutcome = ((string)($storageEncryption['Refused'] ?? '') !== '') ? (string)$storageEncryption['Refused'] : 'unavailable';
    else if (!$quotaAllows) $WriteOutcome = $quotaFinding;
    else if (!$reserveAllows) $WriteOutcome = $reserveFinding;
    else if ($uploadIsEncrypted && (string)($storageEncryption['KeyId'] ?? '') === '') $WriteOutcome = 'unavailable';
    else {
      $incomingPath = incomingStoragePath($storageSpace['Incoming']);
      if ($uploadIsEncrypted) $fileWasWritten = encryptStorageUpload((string)$uploadedFile['Path'], $incomingPath, $storageEncryption);
      else $fileWasWritten = @move_uploaded_file((string)$uploadedFile['Path'], $incomingPath);
      if ($fileWasWritten) @chmod($incomingPath, 0600);
      if ($fileWasWritten) @touch($incomingPath, time());
      // / Nothing touches the file before the disk has said that it holds the whole of what was written.
      if ($fileWasWritten) $fileIsOnDisk = storageFileIsOnDisk($incomingPath, $uploadBytes, $uploadIsEncrypted ? (string)$storageEncryption['KeyId'] : '');
      // / It is put in place of the file only where its name on the disk still names a file, which only one that is held does, because rename()
      // / puts it in place of anything. What seals the space sets a file aside under the space's lock & not under the file's, so a file that is
      // / missing as it is held is held once more when the space is let go.
      if ($fileIsOnDisk) list ($heldHandle, $holdFinding, $heldVersion, $holdIsJudged) = holdStorageFile($itemPath, $expectedVersion);
      if ($holdFinding === 'missing') {
        releaseStorageSpace(waitForStorageSpace($storageSpace));
        list ($heldHandle, $holdFinding, $heldVersion, $holdIsJudged) = holdStorageFile($itemPath, $expectedVersion); }
      if ($holdIsJudged && $holdFinding === '') {
        $WrittenVersion = storagePathVersion($incomingPath);
        // / A write that names no version replaces whichever file has the name by then, so none is asked of the file it replaces.
        list ($holdFinding, $replaceIsJudged) = replaceStoredFile($storageSpace, $folderPath, $itemDisk, $incomingPath, ($expectedVersion !== '') ? $heldVersion : '');
        $fileWasPlaced = ($holdFinding === '' && $replaceIsJudged); }
      releaseStorageFile($heldHandle);
      if ($fileWasPlaced) $WriteOutcome = 'written';
      else if (!$fileWasWritten) {
        $WriteOutcome = 'upload-failed';
        if ($uploadIsEncrypted) warningEntry('A file written to the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not be encrypted into '.$incomingPath.', so it was not written.'); }
      else {
        // / What was wrong is what the hold or the replacement found, & upload-failed is the one the page cannot do anything about.
        $WriteOutcome = ($holdFinding !== '') ? $holdFinding : 'upload-failed';
        if (!$fileIsOnDisk) warningEntry('A file written to the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not be kept whole on its disk, at '.$incomingPath.', so it was not written.');
        else if ($WriteOutcome === 'upload-failed') warningEntry('A file written to the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not be put in place of the file it was written over from '.$incomingPath.'.');
        @unlink($incomingPath); } } }
  if (isset($storageEncryption['DataKey']) && function_exists('shredEncryptionBytes')) shredEncryptionBytes($storageEncryption['DataKey']);
  if (isset($storageEncryption['Keys']) && is_array($storageEncryption['Keys']) && function_exists('shredEncryptionBytes')) foreach (array_keys($storageEncryption['Keys']) as $keyId) shredEncryptionBytes($storageEncryption['Keys'][$keyId]);
  if (function_exists('shredEncryptionBytes')) shredEncryptionBytes($fileKey);
  if (!$fileWasPlaced) $WrittenVersion = '';
  $WriteIsJudged = (($WriteOutcome === 'written') === $fileWasPlaced);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $WriteOutcome, $WriteIsJudged & $WrittenVersion are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $folderWasFound, $writeMayGoAhead, $quotaAllows, $reserveAllows, $uploadIsEncrypted, $fileWasWritten, $fileIsOnDisk, $fileWasPlaced, $holdIsJudged, $replaceIsJudged, $folderPath, $folderFinding, $itemKind, $itemDisk,
    $itemPath, $itemKey, $fileState, $fileKey, $quotaFinding, $reserveFinding, $incomingPath, $keyId, $expectedVersion, $holdFinding, $heldVersion, $storageEncryption, $encryptionHeader, $quotaSettings, $reserveSettings, $fileHandle, $heldHandle, $handleStatus, $uploadError, $uploadBytes, $writeBytes,
    $fileLength, $storageSettings, $storageSpace, $storageAccount, $pathNames, $itemName, $uploadedFile);
  return array($WriteOutcome, $WriteIsJudged, $WrittenVersion); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the version of a file of a space, as a page reads it & writes over it, from v5.1.8.
// / Accepts an open handle on the file & what fstat said of it. Returns 32 lowest case hexadecimal digits, or an empty string where it
// / was handed no handle.
// / The version of a file of up to 1 MiB is a digest of all it holds as it is kept on the disk, so it is another as soon as anything in it
// / is, & the same wherever the file is kept, whatever inode & time that disk gives it. A disk may give one file another inode number each
// / time it is read again, as an SMB share mounted with noserverino does, & a share keeps a clock of its own.
// / A longer file is not read whole for its version, which is a digest of the device & the inode it is kept in, its size, when it was
// / last changed & the first 4 KiB it holds. It is written over by renaming a new file into its place, so no write keeps the version of
// / the file it replaced.
// / Renaming a file keeps its version either way. What a space encrypts begins with what was made at random for that write, so there each
// / write is another version, even with the same words. A version holds nothing a page that may read the file could not read already.
// / Where the handle was being read from is left as it was.
function storageFileVersion($fileHandle, $handleStatus) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileVersion = '';
  $versionText = '';
  $versionDigest = NULL;
  $fileIsShort = FALSE;
  // / The position is what ftell hands back, which is FALSE where it cannot say.
  $filePosition = FALSE;
  if (is_resource($fileHandle) && is_array($handleStatus)) {
    $filePosition = ftell($fileHandle);
    $fileIsShort = ((int)$handleStatus['size'] <= 1048576);
    if (!$fileIsShort) $versionText = (int)$handleStatus['dev'].':'.(int)$handleStatus['ino'].':'.(int)$handleStatus['mtime'].':';
    $versionText .= (int)$handleStatus['size'].':';
    $versionDigest = hash_init('sha256');
    hash_update($versionDigest, $versionText);
    if (fseek($fileHandle, 0) === 0) hash_update_stream($versionDigest, $fileHandle, $fileIsShort ? 1048576 : 4096);
    if ($filePosition !== FALSE) fseek($fileHandle, (int)$filePosition);
    $FileVersion = substr(hash_final($versionDigest), 0, 32);
    // / What digested the file holds nothing of it once it is done, so it is let go here, & is not reported as something that cannot be shredded.
    $versionDigest = NULL; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FileVersion is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $versionText, $versionDigest, $fileIsShort, $filePosition, $fileHandle, $handleStatus);
  return $FileVersion; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the version of a file by its path, as storageFileVersion() gives it, from v5.1.8.
// / Accepts the path. Returns the version, or an empty string where it is not a file that can be opened.
// / What was opened is compared with the path by device & inode, so a link put in its place is never what is named. What is not a plain
// / file is never opened, so a pipe with the name never keeps a request waiting.
function storagePathVersion($filePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileVersion = '';
  $fileHandle = NULL;
  clearstatcache(TRUE, (string)$filePath);
  if (is_file((string)$filePath)) $fileHandle = @fopen((string)$filePath, 'rb');
  if (storageHandleIsNamed($fileHandle, $filePath)) $FileVersion = storageFileVersion($fileHandle, @fstat($fileHandle));
  if (is_resource($fileHandle)) fclose($fileHandle);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FileVersion is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $fileHandle, $filePath);
  return $FileVersion; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a name on a disk names the very file a handle is open on, from v5.1.8.
// / Accepts the handle & the path. Returns TRUE where both are one plain file, by device & inode, so a link, or a file put at the name
// / since the handle was opened, is never taken for it.
function storageHandleIsNamed($fileHandle, $filePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HandleIsNamed = FALSE;
  // / Each status is what lstat & fstat hand back, which is FALSE where there is nothing to say.
  $pathStatus = $handleStatus = FALSE;
  clearstatcache(TRUE, (string)$filePath);
  if (is_resource($fileHandle)) list ($pathStatus, $handleStatus) = array(@lstat((string)$filePath), @fstat($fileHandle));
  $HandleIsNamed = (is_array($pathStatus) && is_array($handleStatus) && (int)$pathStatus['dev'] === (int)$handleStatus['dev'] && (int)$pathStatus['ino'] === (int)$handleStatus['ino']
    && ((int)$pathStatus['mode'] & 0170000) === 0100000);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pathStatus, $handleStatus, $fileHandle, $filePath);
  return $HandleIsNamed; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take the lock every write over one file takes, from v5.1.8.
// / Accepts the file's path. Returns the handle that holds the lock & what was wrong, in that order. What was wrong is empty where the lock
// / was taken, busy where another write held it for about two seconds, & unavailable where there is nowhere to take one.
// / The lock is on a file of its own & never on the file it is for. It is in Libraries in the data location, which is this server's own
// / disk wherever the library is, & is named for the file's path, so nothing holds the file itself open while another takes its place, &
// / a share never has to give the lock. It is opened to be written, because Linux gives an exclusive lock on NFS to no other handle.
// / A lock file is taken away as it is let go, so a lock taken on one whose name no longer names it holds nothing, & is taken again.
// / A lock file's name holds a dot, which no library's name may, so it is never taken for a library.
function lockStorageFile($filePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LockHandle = NULL;
  $LockFinding = 'unavailable';
  $librariesFolder = $lockPath = '';
  $lockIsHeld = FALSE;
  $lockTries = 0;
  $librariesFolder = rtrim((string)applicationSetting('LibraryLocation', ''), DIRECTORY_SEPARATOR);
  clearstatcache(TRUE, $librariesFolder);
  if ($librariesFolder !== '' && is_dir($librariesFolder) && !is_link($librariesFolder) && is_writable($librariesFolder)) $lockPath = $librariesFolder.DIRECTORY_SEPARATOR.hash('sha256', (string)$filePath).'.lock';
  while ($lockPath !== '' && !$lockIsHeld && $lockTries < 100) {
    if ($lockTries > 0) usleep(20000);
    $lockTries++;
    if (!is_resource($LockHandle) && !is_link($lockPath)) redeclare($LockHandle, @fopen($lockPath, 'c'));
    if (is_resource($LockHandle)) $LockFinding = 'busy';
    if (is_resource($LockHandle) && flock($LockHandle, LOCK_EX | LOCK_NB)) {
      redeclare($lockIsHeld, storageHandleIsNamed($LockHandle, $lockPath));
      if (!$lockIsHeld) fclose($LockHandle); } }
  if ($lockIsHeld) {
    @chmod($lockPath, 0600);
    $LockFinding = ''; }
  else {
    if (is_resource($LockHandle)) fclose($LockHandle);
    $LockHandle = NULL; }
  if ($LockFinding === 'unavailable') warningEntry('A file could not be written over, because the lock that holds it meanwhile could not be made in '.(($librariesFolder !== '') ? $librariesFolder : 'Libraries in the data location').'. Run -fp as root, which makes that folder & gives it to the web server account.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LockHandle & $LockFinding are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $librariesFolder, $lockPath, $lockIsHeld, $lockTries, $filePath);
  return array($LockHandle, $LockFinding); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hold a file of a space while a write puts another in its place, from v5.1.8.
// / Accepts the file's path & the version the write Expects it to be, or an empty string where it expects none. Returns the handle that
// / holds it, what was wrong, the version the file is & a sanity check, in that order. What was wrong is empty where the file may be
// / written over now, & only then is there a handle & a version.
// / Every write over takes the lock lockStorageFile() takes, so two writes that expect the same version never both find it. The file is
// / read once the lock is held, & is closed again before this returns, so nothing here holds it open while another takes its place. A
// / write that expects a version is answered changed where the file is another version now. What takes no lock, such as a rename, can be
// / at work on the file as it is read, so it is read up to three times before it is answered missing. A lock is held only while a write
// / is put in place, which takes a moment, so a write that cannot take it within about two seconds is answered busy.
// / Returns a sanity check, because a caller acts on what it says of a user's file.
function holdStorageFile($filePath, $expectedVersion) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HeldHandle = NULL;
  $HoldFinding = 'unavailable';
  $HeldVersion = '';
  $HoldIsJudged = FALSE;
  $holdTries = 0;
  list ($HeldHandle, $HoldFinding) = lockStorageFile($filePath);
  while ($HoldFinding === '' && $HeldVersion === '' && $holdTries < 3) {
    $holdTries++;
    redeclare($HeldVersion, storagePathVersion($filePath)); }
  if ($HoldFinding === '' && $HeldVersion === '') $HoldFinding = 'missing';
  else if ($HoldFinding === '' && (string)$expectedVersion !== '' && !hash_equals($HeldVersion, (string)$expectedVersion)) $HoldFinding = 'changed';
  if ($HoldFinding !== '') {
    releaseStorageFile($HeldHandle);
    $HeldHandle = NULL;
    $HeldVersion = ''; }
  $HoldIsJudged = (($HoldFinding === '') === is_resource($HeldHandle) && ($HoldFinding === '') === ($HeldVersion !== ''));
  if (!$HoldIsJudged) {
    warningEntry('A file that was to be written over could not be held in a way its own check bears out, so it was not written over.');
    releaseStorageFile($HeldHandle);
    $HeldHandle = NULL;
    $HoldFinding = 'unavailable';
    $HeldVersion = ''; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $HeldHandle, $HoldFinding, $HeldVersion & $HoldIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $holdTries, $filePath, $expectedVersion);
  return array($HeldHandle, $HoldFinding, $HeldVersion, $HoldIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to let go of a file holdStorageFile() held, from v5.1.8.
// / Accepts the handle. Returns TRUE where there was a file to let go of.
// / The lock file is taken away while its lock is still held, & only where its name names it still, so Libraries keeps none that nothing
// / holds, & a write that was waiting for this one finds its name gone & takes a new one. A write that is stopped leaves its lock file,
// / which holds nothing, & which the next write over the same file takes & then takes away.
function releaseStorageFile($heldHandle) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileWasReleased = FALSE;
  $lockPath = '';
  if (is_resource($heldHandle)) {
    $lockPath = (string)(stream_get_meta_data($heldHandle)['uri'] ?? '');
    if (preg_match('/^[a-f0-9]{64}\.lock$/D', basename($lockPath)) === 1 && storageHandleIsNamed($heldHandle, $lockPath)) @unlink($lockPath);
    flock($heldHandle, LOCK_UN);
    fclose($heldHandle);
    $FileWasReleased = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $lockPath, $heldHandle);
  return $FileWasReleased; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put a file that was written in place of one that is there, whatever the disk does with a file that is open, from
// / v5.1.8.
// / Accepts the space, the folder, the file's name on the disk, what was written, waiting in the space's incoming folder, & the version
// / the file must still be, or an empty string where whichever file has the name is replaced. What was written must be on the disk already,
// / as storageFileIsOnDisk() says, because a rename may reach the disk before what it names does. Returns what was wrong & a sanity check,
// / in that order. What was wrong is empty where it was put in place, busy or changed as replaceStoredFileAside() says, & upload-failed
// / otherwise. What was not put in place is let go, & the file is as it was.
// / Linux puts one file in place of another in one step, whoever has the other open, on a disk of its own & on NFS. On an SMB share it
// / may refuse where anything has the other open, & then the share takes that file away as it is closed, so neither is left, though the
// / file reads as it was until then. So the disk is asked first, with nothing of a user's at stake: what was written is renamed over an
// / empty file held open in the same incoming folder. A disk that does that puts it in place of the user's file the same way. One that
// / will not, or that cannot be asked, has the user's file set aside first, by replaceStoredFileAside().
// / A share can make a rename & lose its answer, so a rename that says it failed is judged by the version of what has the name now, & where
// / that is what was written, the file holds it.
function replaceStoredFile($storageSpace, $folderPath, $itemDisk, $incomingPath, $heldVersion) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReplaceFinding = 'upload-failed';
  $ReplaceIsJudged = FALSE;
  $askedPath = $itemPath = $writtenVersion = '';
  $askedHandle = NULL;
  $diskReplaces = $fileWasPlaced = FALSE;
  $itemPath = (string)$folderPath.DIRECTORY_SEPARATOR.(string)$itemDisk;
  $writtenVersion = storagePathVersion($incomingPath);
  $askedPath = incomingStoragePath((string)($storageSpace['Incoming'] ?? ''));
  $askedHandle = @fopen($askedPath, 'xb');
  if (is_resource($askedHandle)) {
    $diskReplaces = @rename((string)$incomingPath, $askedPath);
    fclose($askedHandle);
    if (!$diskReplaces) @unlink($askedPath); }
  if ($diskReplaces) {
    $fileWasPlaced = (@rename($askedPath, $itemPath) or ($writtenVersion !== '' && hash_equals($writtenVersion, storagePathVersion($itemPath))));
    if ($fileWasPlaced) $ReplaceFinding = '';
    @unlink($askedPath);
    $ReplaceIsJudged = (($ReplaceFinding === '') === $fileWasPlaced); }
  else list ($ReplaceFinding, $ReplaceIsJudged) = replaceStoredFileAside($storageSpace, $folderPath, $itemDisk, $incomingPath, $heldVersion);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ReplaceFinding & $ReplaceIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $askedPath, $itemPath, $writtenVersion, $askedHandle, $diskReplaces, $fileWasPlaced, $storageSpace, $folderPath, $itemDisk, $incomingPath, $heldVersion);
  return array($ReplaceFinding, $ReplaceIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put a file that was written in place of one that is there by setting that one aside first, from v5.1.8.
// / Accepts what replaceStoredFile() accepts, & returns what it returns. busy means something else that sets files aside was at work in the
// / space for about two seconds, & changed that the file set aside was not the version it must still be, so it was put back. Where it may
// / be any, whatever is not a file is put back too, & is upload-failed, as a rename over it would be.
// / A share that will not rename one file over another that is open renames the open one to a free name, & another to the name that
// / leaves free. For the moment between the two nothing has the file's name, which is why this is only for a disk that refused.
// / It is set aside as --storage --encrypt sets one aside, in a folder of its own in the incoming folder, whose name ends .encrypting,
// / with the space's lock held, & only once what was written & recordEncryptingOrigin()'s record beside it are on the disk. So a write
// / that is stopped at any moment, the power going included, leaves the old file or the new one under the name, or the old one for the
// / next sweep to put back. A file that cannot be put back at once stays there, as error 53006, for the same sweep.
// / A share may keep a name for as long as something has its file open, so what is left of the folder then is the sweep's too.
// / Returns a sanity check, because it is longer than 35 lines. Nothing was wrong exactly where what was written has the name.
function replaceStoredFileAside($storageSpace, $folderPath, $itemDisk, $incomingPath, $heldVersion) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReplaceFinding = 'upload-failed';
  $ReplaceIsJudged = FALSE;
  $itemPath = $workFolder = $copyPath = $heldPath = $recordPath = $returnedPath = $asideVersion = '';
  $folderWasMade = $copyIsOnDisk = $fileWasSetAside = $fileWasPlaced = FALSE;
  $lockHandle = $copyHandle = NULL;
  // / The status is what lstat hands back, which is FALSE once nothing is set aside.
  $heldStatus = FALSE;
  $lockHandle = waitForStorageSpace($storageSpace);
  if (!is_resource($lockHandle)) $ReplaceFinding = 'busy';
  else {
    $itemPath = (string)$folderPath.DIRECTORY_SEPARATOR.(string)$itemDisk;
    $workFolder = incomingStoragePath((string)($storageSpace['Incoming'] ?? '')).'.encrypting';
    list ($copyPath, $heldPath, $recordPath) = array($workFolder.DIRECTORY_SEPARATOR.'Copy', $workFolder.DIRECTORY_SEPARATOR.'Held', $workFolder.DIRECTORY_SEPARATOR.'Record.json');
    $folderWasMade = @mkdir($workFolder, 0700);
    if ($folderWasMade && @rename((string)$incomingPath, $copyPath)) $copyHandle = @fopen($copyPath, 'r+b');
    $copyIsOnDisk = (is_resource($copyHandle) && (!function_exists('fsync') or @fsync($copyHandle)));
    if (is_resource($copyHandle)) fclose($copyHandle);
    if ($copyIsOnDisk && recordEncryptingOrigin($storageSpace, $workFolder, $folderPath, $itemDisk, FALSE)) $fileWasSetAside = @rename($itemPath, $heldPath);
    if ($fileWasSetAside) $asideVersion = storagePathVersion($heldPath);
    if ($fileWasSetAside && (string)$heldVersion !== '' && !hash_equals((string)$heldVersion, $asideVersion)) $ReplaceFinding = 'changed';
    else if ($asideVersion !== '') $fileWasPlaced = placeStorageItem($copyPath, (string)$folderPath, (string)$itemDisk);
    if ($fileWasPlaced) {
      $ReplaceFinding = '';
      @unlink($heldPath); }
    else {
      if ($fileWasSetAside) $returnedPath = returnStoredFile($storageSpace, $heldPath, $folderPath, $itemDisk, FALSE);
      if ($folderWasMade) @unlink($copyPath); }
    // / The record goes once nothing is set aside, & the folder once nothing is left in it, as encryptStoredFile() leaves them.
    clearstatcache(TRUE, $heldPath);
    $heldStatus = @lstat($heldPath);
    if ($folderWasMade && !is_array($heldStatus)) @unlink($recordPath);
    if ($folderWasMade) @rmdir($workFolder); }
  releaseStorageSpace($lockHandle);
  $ReplaceIsJudged = (($ReplaceFinding === '') === $fileWasPlaced);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ReplaceFinding & $ReplaceIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $itemPath, $workFolder, $copyPath, $heldPath, $recordPath, $returnedPath, $asideVersion, $folderWasMade, $copyIsOnDisk, $fileWasSetAside, $fileWasPlaced,
    $lockHandle, $copyHandle, $heldStatus, $storageSpace, $folderPath, $itemDisk, $incomingPath, $heldVersion);
  return array($ReplaceFinding, $ReplaceIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the part of a file a request asks for, from its Range header.
// / Accepts the header & the file's size. Returns whole, part or unsatisfiable, & the first & last byte to send, in that order.
// / One range of bytes is honoured, as bytes=first-last, bytes=first- or bytes=-count. Anything else, several ranges included,
// / is answered with the whole file, as a server may. A range that begins past the end of the file cannot be satisfied.
function storageRange($rangeHeader, $fileSize) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RangeKind = 'whole';
  $FirstByte = $LastByte = 0;
  $rangeMatches = array();
  $wholeSize = 0;
  $wholeSize = max(0, (int)$fileSize);
  if (is_string($rangeHeader) && preg_match('/^bytes=([0-9]{0,18})-([0-9]{0,18})$/D', trim($rangeHeader), $rangeMatches) === 1 && ($rangeMatches[1] !== '' or $rangeMatches[2] !== '')) {
    if ($rangeMatches[1] === '' && ((int)$rangeMatches[2] === 0 or $wholeSize === 0)) $RangeKind = 'unsatisfiable';
    else if ($rangeMatches[1] === '') {
      $RangeKind = 'part';
      $FirstByte = max(0, $wholeSize - (int)$rangeMatches[2]); }
    else if ((int)$rangeMatches[1] >= $wholeSize) $RangeKind = 'unsatisfiable';
    else if ($rangeMatches[2] === '' or (int)$rangeMatches[2] >= (int)$rangeMatches[1]) {
      $RangeKind = 'part';
      $FirstByte = (int)$rangeMatches[1]; }
    if ($RangeKind === 'part') $LastByte = ($rangeMatches[1] !== '' && $rangeMatches[2] !== '') ? min($wholeSize - 1, (int)$rangeMatches[2]) : $wholeSize - 1; }
  if ($RangeKind !== 'part') {
    $FirstByte = 0;
    $LastByte = max(0, $wholeSize - 1); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $rangeMatches, $wholeSize, $rangeHeader, $fileSize);
  return array($RangeKind, $FirstByte, $LastByte); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a file's name into a Content-Disposition header.
// / Accepts the name. Returns the header's value.
// / Every browser reads filename*, which carries the name in UTF-8. filename carries it with every character outside plain printable
// / text, a quote & a backslash written as an underscore, for a browser that does not. A name is UTF-8, so a character is one underscore.
function storageDisposition($fileName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $DispositionValue = '';
  $plainName = '';
  $plainName = (string)preg_replace('/[^\x20-\x7E]|["\\\\]/u', '_', (string)$fileName);
  $DispositionValue = 'attachment; filename="'.$plainName.'"; filename*=UTF-8\'\''.rawurlencode((string)$fileName);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $plainName, $fileName);
  return $DispositionValue; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to stop PHP compressing or holding back what is sent next.
// / Accepts nothing. Returns TRUE when nothing will come between what is printed & the browser.
// / Output compression is turned off & every buffer that may be taken away is, because a compressed part of a file is not the part a
// / Range asked for, & a buffer would hold a whole file in memory. A buffer that may not be taken away is left, & the caller is told.
function releaseStorageOutput() {
  // / Set variables.
  $OutputIsReleased = FALSE;
  @ini_set('zlib.output_compression', 'Off');
  while (ob_get_level() > 0 && (ob_get_status()['flags'] & PHP_OUTPUT_HANDLER_REMOVABLE)) ob_end_clean();
  $OutputIsReleased = (ob_get_level() === 0);
  return $OutputIsReleased; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a stored file ready to be read as what its user stored, before anything of it is handed on, from v5.1.0.
// / Accepts the space, an open handle on the file, its size on the disk & its path. Returns what it is, its header, the file's key &
// / the length its user stored, in that order. What it is is plain, encrypted, locked, keyless or unavailable.
// / A file is read as encrypted only where its library or its space records the key it names. One the data key sealed is opened with
// / the data key, & one its user's key sealed, from v5.1.0, with the keys the request's sign in keeps, as storageUserKeys()
// / opens them. locked means it is sealed with a key of its user's that they cannot open, as storedKeyIsLocked() says, & keyless that
// / the sign in keeps no key that opens it, which signing in again mends. One that is damaged, or whose key is not the data key here,
// / is unavailable, & is a warning naming it, so nothing it holds is ever handed on. A data key that cannot be read is error 53001.
// / A record of the keys that cannot be read leaves every file of the space unavailable, because nothing could say which of them are
// / encrypted, & that is a warning too. So does an Encryption Core that cannot be loaded where either records a key, which is error
// / 53000, so a file it encrypted is never sent as though it were what was stored. From v5.1.7 a file written compressed is
// / read as any other, & one that PHP's zlib extension is needed to read where it is not loaded is unavailable, & is error 53008.
// / Returns no sanity check of its own, because its return values are the same four it returned in v5.1.0.
function prepareStoredFileRead($storageSpace, $fileHandle, $storedBytes, $filePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileState = 'plain';
  $EncryptionHeader = array();
  $FileKey = '';
  $FileLength = 0;
  $keyIdsWereRead = $keyWasRead = $fileKeyWasOpened = $keysWereOpened = FALSE;
  $knownKeyIds = $spaceKeyIds = $userKeys = array();
  $headerState = $dataKey = $keyId = $openFinding = $headerKeyId = $keysFinding = $userKey = $unreadRecord = '';
  $FileLength = max(0, (int)$storedBytes);
  list ($keyIdsWereRead, $knownKeyIds, $spaceKeyIds, $unreadRecord) = storageKeyIds($storageSpace);
  if (!$keyIdsWereRead) {
    $headerState = 'unreadable';
    warningEntry(unreadKeyRecordText($storageSpace, $unreadRecord).', so none of its files was read.'); }
  else if (count($knownKeyIds) > 0 && storageEncryptionIsLoaded()) list ($headerState, $EncryptionHeader) = classifyEncryptedFile($fileHandle, $FileLength, $knownKeyIds);
  else if (count($knownKeyIds) > 0) {
    $headerState = 'unclassified';
    errorEntry('A library needs the Encryption Core, & it or PHP\'s sodium extension is unavailable, so no encrypted file can be written or read. Run -v to see which.', 53000, FALSE); }
  if ($headerState === 'encrypted') $headerKeyId = (string)($EncryptionHeader['KeyId'] ?? '');
  // / A file its user's key sealed is opened with the keys the sign in keeps, & one the data key sealed with the data key.
  if ($headerState === 'encrypted' && in_array($headerKeyId, $spaceKeyIds, TRUE)) {
    list ($keysWereOpened, $userKeys, $keysFinding) = storageUserKeys($storageSpace);
    if (isset($userKeys[$headerKeyId])) list ($fileKeyWasOpened, $FileKey, $openFinding) = openFileKey($EncryptionHeader, $userKeys[$headerKeyId], $headerKeyId);
    else $headerState = storedKeyIsLocked($storageSpace, $headerKeyId) ? 'locked' : 'keyless';
    foreach ($userKeys as $keyId => $userKey) shredEncryptionBytes($userKeys[$keyId]); }
  else if ($headerState === 'encrypted') {
    list ($keyWasRead, $dataKey, $keyId) = storageDataKey();
    if ($keyWasRead) list ($fileKeyWasOpened, $FileKey, $openFinding) = openFileKey($EncryptionHeader, $dataKey, $keyId); }
  // / From v5.1.7 a compressed file this PHP cannot read is error 53008, & is unavailable rather than damaged.
  if ($headerState === 'encrypted' && $fileKeyWasOpened && storedFileNeedsCompression($EncryptionHeader, $filePath)) $FileState = 'unavailable';
  else if ($headerState === 'encrypted' && $fileKeyWasOpened) {
    $FileState = 'encrypted';
    $FileLength = (int)$EncryptionHeader['Length']; }
  else if ($headerState === 'locked' or $headerState === 'keyless') $FileState = $headerState;
  else if ($headerState === 'unreadable' or $headerState === 'unclassified') $FileState = 'unavailable';
  else if ($headerState === 'encrypted' or $headerState === 'damaged') {
    $FileState = 'unavailable';
    if ($headerState === 'damaged' or $keyWasRead or $openFinding !== '') warningEntry('The file '.printableText((string)$filePath, TRUE).' '.($openFinding === 'other-key' ? 'needs the data key '.(string)($EncryptionHeader['KeyId'] ?? '').', which is not the one in Secrets' : 'is damaged').', so it could not be read.'); }
  if ($FileState !== 'encrypted') {
    purgeSensitiveMemory($EnableMemoryProtection, $FileKey, $EncryptionHeader);
    $FileKey = '';
    $EncryptionHeader = array(); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FileState, $EncryptionHeader, $FileKey & $FileLength are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $keyIdsWereRead, $keyWasRead, $fileKeyWasOpened, $keysWereOpened, $knownKeyIds, $spaceKeyIds, $userKeys, $headerState, $dataKey, $keyId, $openFinding, $headerKeyId,
    $keysFinding, $userKey, $unreadRecord, $storageSpace, $fileHandle, $storedBytes, $filePath);
  return array($FileState, $EncryptionHeader, $FileKey, $FileLength); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to send a file of a space to the browser that asked for it.
// / Accepts the space, the folder's names, the file's name & the request's Range header. Returns whether it was sent & what was
// / wrong, in that order.
// / The file is opened only where lstat shows a file, & what was opened is compared with it by device & inode, so a link swapped in
// / is never followed. It is handed over as a download that a browser never shows as a page, with nothing sniffed & nothing run.
// / A range that cannot be satisfied is answered with status 416. What was wrong is empty where it was sent.
// / An encrypted file is sent as what its user stored, from v5.1.0. A range is a range of that, & only the chunks it needs are
// / decrypted. The chunk it begins in must open before anything is sent, & a file that cannot be read is answered unavailable. A chunk
// / further on that does not open ends the download there, which is a warning, because the status has already been sent.
// / A file sealed with a key of its user's that they cannot open is answered locked, & one whose key the sign in does not keep is
// / answered sign-in-again, from v5.1.0, as prepareStoredFileRead() says.
// / From v5.1.8 the file is sent with its version as Storage-Version, as storageFileVersion() gives it, which a page sends back
// / with a write that means to replace this file & nothing written since.
// / Returns a sanity check, because it is longer than 35 lines.
function sendStorageFile($storageSpace, $pathNames, $fileName, $rangeHeader) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileWasSent = $SendIsJudged = FALSE;
  $SendFinding = 'unavailable';
  $folderWasFound = $outputIsReleased = $chunkOpens = $rangeWasDecrypted = $rangeIsJudged = FALSE;
  $folderPath = $folderFinding = $itemKind = $itemPath = $rangeKind = $sentChunk = $fileState = $fileKey = $itemDisk = $itemKey = '';
  $fileHandle = $outputHandle = NULL;
  // / Each status is what lstat & fstat hand back, which is FALSE until a file is found & opened.
  $itemStatus = $handleStatus = FALSE;
  $encryptionHeader = $encryptionFormat = array();
  $firstByte = $lastByte = $bytesLeft = $fileLength = $bytesDecrypted = 0;
  list ($folderWasFound, $folderPath, $folderFinding) = resolveStorageFolder($storageSpace, $pathNames);
  // / From v5.1.0 a file is found under the name it is kept under on the disk, sealed or not, & is sent under its user's name.
  if ($folderWasFound && storageNameIsUsable($fileName) && !storageNameIsKept($storageSpace, $pathNames, $fileName)) list ($itemKind, $itemDisk, $itemPath, $itemKey) = storageDiskName($storageSpace, $folderPath, $fileName);
  if ($itemKind === 'file') {
    $itemStatus = @lstat($itemPath);
    $fileHandle = @fopen($itemPath, 'rb'); }
  if (is_resource($fileHandle)) $handleStatus = @fstat($fileHandle);
  if (!is_array($itemStatus) or !is_array($handleStatus) or (int)$itemStatus['dev'] !== (int)$handleStatus['dev'] or (int)$itemStatus['ino'] !== (int)$handleStatus['ino'] or ((int)$handleStatus['mode'] & 0170000) !== 0100000) $SendFinding = 'missing';
  else if (headers_sent()) warningEntry('A file could not be sent, because something was written before its headers.');
  else list ($fileState, $encryptionHeader, $fileKey, $fileLength) = prepareStoredFileRead($storageSpace, $fileHandle, (int)$handleStatus['size'], $itemPath);
  if ($fileState === 'locked') $SendFinding = 'locked';
  else if ($fileState === 'keyless') $SendFinding = 'sign-in-again';
  if ($fileState === 'plain' or $fileState === 'encrypted') list ($rangeKind, $firstByte, $lastByte) = storageRange($rangeHeader, $fileLength);
  if ($fileState === 'encrypted') {
    $encryptionFormat = encryptionFormat();
    $chunkOpens = encryptedChunkOpens($fileHandle, $encryptionHeader, $fileKey, ($rangeKind === 'part') ? intdiv($firstByte, $encryptionFormat['ChunkBytes']) : 0);
    if (!$chunkOpens) $fileState = 'unavailable';
    if (!$chunkOpens) warningEntry('The file '.printableText($itemPath, TRUE).' is damaged, so it could not be read.'); }
  if ($fileState === 'plain' or $fileState === 'encrypted') {
    $outputIsReleased = releaseStorageOutput();
    if (!$outputIsReleased) $rangeKind = ($rangeKind === 'part') ? 'whole' : $rangeKind;
    header('Accept-Ranges: '.($outputIsReleased ? 'bytes' : 'none'));
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Security-Policy: default-src \'none\'; sandbox');
    header('Storage-Version: '.storageFileVersion($fileHandle, $handleStatus));
    if ($rangeKind === 'unsatisfiable') {
      http_response_code(416);
      header('Content-Range: bytes */'.$fileLength); }
    else {
      http_response_code($rangeKind === 'part' ? 206 : 200);
      header('Content-Type: application/octet-stream');
      header('Content-Disposition: '.storageDisposition($fileName));
      if ($rangeKind === 'part') header('Content-Range: bytes '.$firstByte.'-'.$lastByte.'/'.$fileLength);
      $bytesLeft = ($fileLength === 0) ? 0 : $lastByte - $firstByte + 1;
      if ($outputIsReleased) header('Content-Length: '.$bytesLeft);
      if ($fileState === 'encrypted') $outputHandle = @fopen('php://output', 'wb');
      if (is_resource($outputHandle)) list ($rangeWasDecrypted, $bytesDecrypted, $rangeIsJudged) = decryptFileRange($fileHandle, $encryptionHeader, $fileKey, $firstByte, $lastByte, $outputHandle, TRUE);
      if (is_resource($outputHandle)) fclose($outputHandle);
      if ($fileState === 'encrypted' && (!$rangeWasDecrypted or !$rangeIsJudged) && connection_aborted() === 0) warningEntry('The file '.printableText($itemPath, TRUE).' is damaged part of the way through, so only what came before the damage was sent.');
      if ($fileState === 'plain' && $firstByte > 0) fseek($fileHandle, $firstByte);
      while ($fileState === 'plain' && $bytesLeft > 0 && !feof($fileHandle) && connection_aborted() === 0) {
        redeclare($sentChunk, (string)fread($fileHandle, (int)min(65536, $bytesLeft)));
        if ($sentChunk === '') break;
        print($sentChunk);
        flush();
        $bytesLeft -= strlen($sentChunk); } }
    $FileWasSent = TRUE;
    $SendFinding = ''; }
  if (is_resource($fileHandle)) fclose($fileHandle);
  $SendIsJudged = ($FileWasSent xor $SendFinding !== '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderWasFound, $outputIsReleased, $chunkOpens, $rangeWasDecrypted, $rangeIsJudged, $folderPath, $folderFinding, $itemKind, $itemPath, $rangeKind, $sentChunk, $fileState, $fileKey, $itemDisk, $itemKey, $fileHandle, $outputHandle, $itemStatus, $handleStatus, $encryptionHeader, $encryptionFormat, $firstByte, $lastByte, $bytesLeft, $fileLength, $bytesDecrypted, $storageSpace, $pathNames, $fileName, $rangeHeader);
  return array($FileWasSent, $SendFinding, $SendIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find a file or a folder of a space by its folder's names & its own name.
// / Accepts the space, the folder's names & the name. Returns the kind, which is file or folder, the folder's path & what was wrong,
// / in that order. What was wrong is name-invalid, missing or empty where it was found. A link is never something to act on.
// / From v5.1.0 it returns the name it is kept under on the disk & the identifier of the key that sealed it as well, as
// / storageDiskName() finds them, after the three it returned before, so a caller that reads three reads what it always did.
function findStorageItem($storageSpace, $pathNames, $itemName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ItemKind = $FolderPath = $DiskName = $KeyId = '';
  $ItemFinding = 'missing';
  $folderWasFound = FALSE;
  $folderFinding = $itemPath = $foundKind = $foundDisk = $foundKey = '';
  if (!storageNameIsUsable($itemName) or storageNameIsKept($storageSpace, $pathNames, $itemName)) $ItemFinding = 'name-invalid';
  else {
    list ($folderWasFound, $FolderPath, $folderFinding) = resolveStorageFolder($storageSpace, $pathNames);
    if ($folderWasFound) list ($foundKind, $foundDisk, $itemPath, $foundKey) = storageDiskName($storageSpace, $FolderPath, $itemName);
    if ($foundKind === 'file' or $foundKind === 'folder') list ($ItemKind, $DiskName, $KeyId, $ItemFinding) = array($foundKind, $foundDisk, $foundKey, ''); }
  if ($ItemFinding !== '') list ($FolderPath, $DiskName, $KeyId) = array('', '', '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderWasFound, $folderFinding, $itemPath, $foundKind, $foundDisk, $foundKey, $storageSpace, $pathNames, $itemName);
  return array($ItemKind, $FolderPath, $ItemFinding, $DiskName, $KeyId); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a file or a folder of a space a new name, in the folder it is in.
// / Accepts the space, the folder's names, the name it has & the new name. Returns what happened, as an outcome a page names.
// / renamed means it has the new name. A new name that is taken is refused, & nothing is ever replaced.
// / From v5.1.0 the new name is sealed as newStorageDiskName() seals one, never less than the old one was, & a name too long to
// / seal is refused there as name-long. A new name another file or folder has is taken, whatever its case, & only the file itself, on a
// / disk that ignores case, may take a name that differs from its own only by case.
function renameStorageItem($storageSpace, $pathNames, $itemName, $newName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RenameOutcome = 'unavailable';
  $itemKind = $folderPath = $itemFinding = $itemDisk = $itemKey = $targetKind = $targetDisk = $targetPath = $targetKey = $newDisk = $nameFinding = '';
  // / Each status is what lstat hands back, which is FALSE until what it describes is found.
  $itemStatus = $targetStatus = FALSE;
  $sealedSpace = $nameEncryption = array();
  // / From v5.1.0 a space that seals names is given the key a new name is sealed with, where it carries none.
  list ($sealedSpace, $nameEncryption) = sealedStorageSpace($storageSpace);
  list ($itemKind, $folderPath, $itemFinding, $itemDisk, $itemKey) = findStorageItem($sealedSpace, $pathNames, $itemName);
  if (empty($sealedSpace['MayWrite'])) $RenameOutcome = 'read-only';
  else if ($itemFinding !== '') $RenameOutcome = $itemFinding;
  else if (!storageNameIsUsable($newName) or storageNameIsKept($sealedSpace, $pathNames, $newName)) $RenameOutcome = 'name-invalid';
  else if ((string)$newName === (string)$itemName) $RenameOutcome = 'renamed';
  else {
    list ($targetKind, $targetDisk, $targetPath, $targetKey) = storageDiskName($sealedSpace, $folderPath, $newName);
    // / A new name that differs only by case names the same file where the disk ignores case, & is a rename of it there.
    if ($targetKind !== 'missing') {
      $itemStatus = @lstat($folderPath.DIRECTORY_SEPARATOR.$itemDisk);
      $targetStatus = @lstat($targetPath); }
    if ($targetKind !== 'missing' && (strtolower((string)$newName) !== strtolower((string)$itemName) or !is_array($itemStatus) or !is_array($targetStatus)
      or (int)$itemStatus['dev'] !== (int)$targetStatus['dev'] or (int)$itemStatus['ino'] !== (int)$targetStatus['ino'])) $RenameOutcome = 'exists';
    else {
      list ($newDisk, $nameFinding) = newStorageDiskName($sealedSpace, $folderPath, $newName, FALSE, $itemKey);
      if ($nameFinding !== '') $RenameOutcome = $nameFinding;
      else if (@rename($folderPath.DIRECTORY_SEPARATOR.$itemDisk, $folderPath.DIRECTORY_SEPARATOR.$newDisk)) $RenameOutcome = 'renamed'; } }
  shredStorageNames($sealedSpace);
  shredStorageEncryption($nameEncryption);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $itemKind, $folderPath, $itemFinding, $itemDisk, $itemKey, $targetKind, $targetDisk, $targetPath, $targetKey, $newDisk, $nameFinding, $itemStatus, $targetStatus, $sealedSpace,
    $nameEncryption, $storageSpace, $pathNames, $itemName, $newName);
  return $RenameOutcome; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to move a file or a folder to another folder of the same space.
// / Accepts the space, the folder's names, the name & the names of the folder it goes to. Returns what happened, as an outcome a page names.
// / moved means it is in the other folder. A folder is never moved into itself or into a folder inside it, a name that is taken there
// / is refused, & nothing is ever replaced. It never leaves its space, so it costs nothing but a rename.
// / From v5.1.0 its name is sealed again under the IV of the folder it goes to, as movedStorageDiskName() says, & one that
// / cannot be is refused, as locked or sign-in-again.
function moveStorageItem($storageSpace, $pathNames, $itemName, $destinationNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $MoveOutcome = 'unavailable';
  $itemKind = $folderPath = $itemFinding = $itemDisk = $itemKey = $destinationPath = $destinationFinding = $targetKind = $targetDisk = $targetPath = $targetKey = $movedDisk = $nameFinding = '';
  $destinationWasFound = FALSE;
  $itemNames = array();
  $sealedSpace = $nameEncryption = array();
  // / From v5.1.0 a space that seals names is given the key a new name is sealed with, where it carries none.
  list ($sealedSpace, $nameEncryption) = sealedStorageSpace($storageSpace);
  list ($itemKind, $folderPath, $itemFinding, $itemDisk, $itemKey) = findStorageItem($sealedSpace, $pathNames, $itemName);
  $itemNames = array_merge(array_values((array)$pathNames), array((string)$itemName));
  if (empty($sealedSpace['MayWrite'])) $MoveOutcome = 'read-only';
  else if ($itemFinding !== '') $MoveOutcome = $itemFinding;
  else if ($itemKind === 'folder' && is_array($destinationNames) && array_slice(array_values($destinationNames), 0, count($itemNames)) === $itemNames) $MoveOutcome = 'into-itself';
  else {
    list ($destinationWasFound, $destinationPath, $destinationFinding) = resolveStorageFolder($sealedSpace, $destinationNames);
    if ($destinationWasFound) list ($targetKind, $targetDisk, $targetPath, $targetKey) = storageDiskName($sealedSpace, $destinationPath, $itemName);
    if (!$destinationWasFound) $MoveOutcome = 'missing';
    else if ($destinationPath === $folderPath) $MoveOutcome = 'moved';
    else if (storageNameIsKept($sealedSpace, $destinationNames, $itemName)) $MoveOutcome = 'name-invalid';
    else if ($targetKind !== 'missing') $MoveOutcome = 'exists';
    else {
      list ($movedDisk, $nameFinding) = movedStorageDiskName($sealedSpace, $destinationPath, $itemName, $itemDisk, $itemKey);
      if ($nameFinding !== '') $MoveOutcome = $nameFinding;
      else if (@rename($folderPath.DIRECTORY_SEPARATOR.$itemDisk, $destinationPath.DIRECTORY_SEPARATOR.$movedDisk)) $MoveOutcome = 'moved'; } }
  shredStorageNames($sealedSpace);
  shredStorageEncryption($nameEncryption);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $itemKind, $folderPath, $itemFinding, $itemDisk, $itemKey, $destinationPath, $destinationFinding, $targetKind, $targetDisk, $targetPath, $targetKey, $movedDisk, $nameFinding,
    $destinationWasFound, $itemNames, $sealedSpace, $nameEncryption, $storageSpace, $pathNames, $itemName, $destinationNames);
  return $MoveOutcome; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to copy one file without following a link, keeping when it was last changed.
// / Accepts the file & where its copy goes, which must not exist. Returns TRUE when the copy is whole.
// / It copies the bytes as they are, through copyStorageFileAt(), which a copy between libraries uses from v5.1.0.
function copyStorageFile($sourcePath, $copyPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileWasCopied = FALSE;
  $copyFinding = '';
  $copyIsJudged = FALSE;
  list ($FileWasCopied, $copyFinding, $copyIsJudged) = copyStorageFileAt($sourcePath, $copyPath, array('Level' => 'raw'));
  if (!$copyIsJudged) $FileWasCopied = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $copyFinding, $copyIsJudged, $sourcePath, $copyPath);
  return $FileWasCopied; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to copy one file without following a link, keeping when it was last changed, as what it is copied with says, from
// / v5.1.0.
// / Accepts the file, where its copy goes, which must not exist, & what it is copied with, which is its Level, the key each copy's key
// / is sealed with, as DataKey, its KeyId, the keys the source's library & space record, as Known, those its space records, as UserIds,
// / & the keys that open what the source holds, by identifier, as Keys, & DataKeyWasRead, which is FALSE where the data key was needed
// / & could not be read, as error 53001 said, & LockedIds, the user's keys that are locked. Returns whether the copy is whole & what was
// / wrong, in that order.
// / raw copies the bytes as they are. install & user, from v5.1.0, encrypt a plain file, copy a file the key they seal with
// / sealed as it is, & encrypt any other encrypted file again under that key, so a file is never kept under a key its new place does
// / not record. none decrypts an encrypted file & copies a plain file as it is. A copy gathered as one was before users had keys names no Keys,
// / & its one key opens what it copies too. A file that is damaged, or that needs another data key, is never copied, & is a warning
// / naming it. What was wrong is unavailable then, locked where it is sealed with a key of its user's they cannot open, sign-in-again
// / where the sign in keeps no key that opens it, & empty where the copy is whole.
// / The source is opened only where lstat shows a file & is compared with what was opened by device & inode. The copy is created
// / with x, which never writes over a file, under a name its caller made & in a folder only this core works in, & is private.
// / From v5.1.7 what it is copied with may carry Compresses, which compresses a copy that is encrypted or encrypted again, &
// / Name, the name its user gave the file, which storageCompressionSkips() judges. A compressed file a copy must read where PHP's zlib
// / extension is not loaded is not copied, & is error 53008.
// / From v5.1.8 a copy is whole only once the disk has said that it holds all of it, as storageFileIsOnDisk() asks, because what is
// / copied may be deleted next. One the disk does not hold is unavailable, & its caller takes it away. Purple_Team NCR-0065.
// / Returns a sanity check, because it is longer than 35 lines. What was wrong is empty exactly where the copy is whole.
function copyStorageFileAt($sourcePath, $copyPath, $copyEncryption) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileWasCopied = $CopyIsJudged = FALSE;
  $CopyFinding = 'unavailable';
  $sourceHandle = $copyHandle = NULL;
  // / Each status is what lstat & fstat hand back, which is FALSE until a file is found & opened.
  $sourceStatus = $handleStatus = FALSE;
  $bytesCopied = $bytesCrypted = $copyBytes = 0;
  $copyLevel = $fileState = $fileKey = $keyFinding = $sourceKeyId = $copyKind = '';
  $encryptionHeader = $knownKeyIds = $userKeyIds = $sourceKeys = array();
  $streamWasCrypted = $streamIsJudged = $keyWasOpened = $keyIsHere = $levelSeals = $compressCopy = $streamWasCompressed = FALSE;
  $copyLevel = (string)($copyEncryption['Level'] ?? 'raw');
  $knownKeyIds = (isset($copyEncryption['Known']) && is_array($copyEncryption['Known'])) ? $copyEncryption['Known'] : array();
  $userKeyIds = (isset($copyEncryption['UserIds']) && is_array($copyEncryption['UserIds'])) ? $copyEncryption['UserIds'] : array();
  $sourceKeys = (isset($copyEncryption['Keys']) && is_array($copyEncryption['Keys'])) ? $copyEncryption['Keys'] : array();
  $keyIsHere = ((string)($copyEncryption['KeyId'] ?? '') !== '' && (string)($copyEncryption['DataKey'] ?? '') !== '');
  $levelSeals = ($copyLevel === 'install' or $copyLevel === 'user');
  if (count($sourceKeys) === 0 && $keyIsHere) $sourceKeys = array((string)$copyEncryption['KeyId'] => (string)$copyEncryption['DataKey']);
  $sourceStatus = @lstat($sourcePath);
  if (is_array($sourceStatus) && ((int)$sourceStatus['mode'] & 0170000) === 0100000) $sourceHandle = @fopen($sourcePath, 'rb');
  if (is_resource($sourceHandle)) $handleStatus = @fstat($sourceHandle);
  if (is_array($handleStatus) && (int)$handleStatus['dev'] === (int)$sourceStatus['dev'] && (int)$handleStatus['ino'] === (int)$sourceStatus['ino']) {
    $fileState = 'plain';
    if ($copyLevel !== 'raw' && count($knownKeyIds) > 0 && storageEncryptionIsLoaded()) list ($fileState, $encryptionHeader) = classifyEncryptedFile($sourceHandle, (int)$handleStatus['size'], $knownKeyIds);
    // / Where the source records a key & the Encryption Core cannot be loaded, nothing could say which of its files are encrypted, & that
    // / was error 53000 where the copy gathered what it is copied with.
    else if ($copyLevel !== 'raw' && count($knownKeyIds) > 0) $keyFinding = 'no-key';
    if ($fileState === 'encrypted') $sourceKeyId = (string)$encryptionHeader['KeyId'];
    // / A data key that could not be read was error 53001 where it was read, so a file that needs it is not a warning of its own.
    if ($keyFinding !== '' or $fileState === 'damaged') $copyKind = '';
    else if ($fileState === 'plain' && !$levelSeals) $copyKind = 'bytes';
    else if ($fileState === 'plain') list ($copyKind, $keyFinding) = $keyIsHere ? array('encrypt', '') : array('', 'no-key');
    else if ($levelSeals && !$keyIsHere) $keyFinding = 'no-key';
    else if ($levelSeals && $sourceKeyId === (string)$copyEncryption['KeyId']) $copyKind = 'bytes';
    else if (!isset($sourceKeys[$sourceKeyId]) && in_array($sourceKeyId, $userKeyIds, TRUE)) $keyFinding = in_array($sourceKeyId, (array)($copyEncryption['LockedIds'] ?? array()), TRUE) ? 'locked' : 'keyless';
    else if (!isset($sourceKeys[$sourceKeyId])) $keyFinding = (($copyEncryption['DataKeyWasRead'] ?? TRUE) === FALSE) ? 'no-key' : 'other-key';
    else {
      list ($keyWasOpened, $fileKey, $keyFinding) = openFileKey($encryptionHeader, (string)$sourceKeys[$sourceKeyId], $sourceKeyId);
      if ($keyWasOpened) $copyKind = $levelSeals ? 'reencrypt' : 'decrypt'; }
    // / From v5.1.7 a compressed file this PHP cannot read is error 53008 where a copy must read it, & is not a warning of its own.
    if (($copyKind === 'reencrypt' or $copyKind === 'decrypt') && storedFileNeedsCompression($encryptionHeader, $sourcePath)) list ($copyKind, $keyFinding) = array('', 'no-key');
    if ($copyKind === '') $fileState = 'unavailable';
    else if (@fseek($sourceHandle, 0) === 0) $copyHandle = @fopen($copyPath, 'xb'); }
  if ($fileState === 'unavailable' && $keyFinding !== 'no-key' && $keyFinding !== 'locked' && $keyFinding !== 'keyless') warningEntry('The file '.printableText((string)$sourcePath, TRUE).' '.($keyFinding === 'other-key' ? 'needs the data key '.(string)($encryptionHeader['KeyId'] ?? '').', which is not the one in Secrets' : 'is damaged').', so it was not copied.');
  // / From v5.1.7 a copy that is encrypted, or encrypted again, is compressed where the space it goes to compresses & its name
  // / is not one storageCompressionSkips() skips. A copy of the bytes as they are keeps them as they are, compressed or not.
  $compressCopy = (!empty($copyEncryption['Compresses']) && !storageCompressionSkips((string)($copyEncryption['Name'] ?? '')));
  if (is_resource($copyHandle)) {
    @chmod($copyPath, 0600);
    if ($copyKind === 'encrypt') {
      if ($compressCopy) list ($streamWasCrypted, $bytesCrypted, $streamIsJudged, $streamWasCompressed) = compressFileStream($sourceHandle, (int)$handleStatus['size'], $copyHandle, (string)$copyEncryption['DataKey'], (string)$copyEncryption['KeyId']);
      else list ($streamWasCrypted, $bytesCrypted, $streamIsJudged) = encryptFileStream($sourceHandle, (int)$handleStatus['size'], $copyHandle, (string)$copyEncryption['DataKey'], (string)$copyEncryption['KeyId']);
      $FileWasCopied = ($streamWasCrypted && $streamIsJudged); }
    else if ($copyKind === 'decrypt' or $copyKind === 'reencrypt') {
      if ($copyKind === 'decrypt') list ($streamWasCrypted, $bytesCrypted, $streamIsJudged) = decryptFileRange($sourceHandle, $encryptionHeader, $fileKey, 0, max(0, (int)$encryptionHeader['Length'] - 1), $copyHandle, FALSE);
      else if ($compressCopy) list ($streamWasCrypted, $bytesCrypted, $streamIsJudged, $streamWasCompressed) = recompressFileStream($sourceHandle, $encryptionHeader, $fileKey, $copyHandle, (string)$copyEncryption['DataKey'],
        (string)$copyEncryption['KeyId']);
      else list ($streamWasCrypted, $bytesCrypted, $streamIsJudged) = reencryptFileStream($sourceHandle, $encryptionHeader, $fileKey, $copyHandle, (string)$copyEncryption['DataKey'], (string)$copyEncryption['KeyId']);
      $FileWasCopied = ($streamWasCrypted && $streamIsJudged);
      if (!$FileWasCopied) warningEntry('The file '.printableText((string)$sourcePath, TRUE).' is damaged part of the way through, so it was not copied.'); }
    else {
      $bytesCopied = (int)stream_copy_to_stream($sourceHandle, $copyHandle);
      $FileWasCopied = ($bytesCopied === (int)$handleStatus['size']); }
    if (!fclose($copyHandle)) $FileWasCopied = FALSE;
    // / A copy holds what its source does, sealed or not, so the disk is held to the length the source says, or its header.
    if ($FileWasCopied) {
      $copyBytes = ($copyKind === 'decrypt' or $copyKind === 'reencrypt') ? (int)$encryptionHeader['Length'] : (int)$handleStatus['size'];
      $FileWasCopied = storageFileIsOnDisk($copyPath, $copyBytes, ($copyKind === 'encrypt' or $copyKind === 'reencrypt') ? (string)$copyEncryption['KeyId'] : '');
      if (!$FileWasCopied) warningEntry('A copy of the file '.printableText((string)$sourcePath, TRUE).' could not be kept whole on its disk, at '.$copyPath.', so it was not kept.'); }
    if ($FileWasCopied) @touch($copyPath, (int)$sourceStatus['mtime']); }
  if (is_resource($sourceHandle)) fclose($sourceHandle);
  if ($FileWasCopied) $CopyFinding = '';
  else if ($keyFinding === 'locked') $CopyFinding = 'locked';
  else if ($keyFinding === 'keyless') $CopyFinding = 'sign-in-again';
  $CopyIsJudged = ($FileWasCopied === ($CopyFinding === ''));
  if ($keyWasOpened) shredEncryptionBytes($fileKey);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sourceHandle, $copyHandle, $sourceStatus, $handleStatus, $bytesCopied, $bytesCrypted, $copyBytes, $copyLevel, $fileState, $fileKey, $keyFinding, $sourceKeyId, $copyKind, $encryptionHeader,
    $knownKeyIds, $userKeyIds, $sourceKeys, $streamWasCrypted, $streamIsJudged, $keyWasOpened, $keyIsHere, $levelSeals, $compressCopy, $streamWasCompressed, $sourcePath, $copyPath, $copyEncryption);
  return array($FileWasCopied, $CopyFinding, $CopyIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to copy a file or a folder & everything in it, without following a link.
// / Accepts what is copied & where its copy goes, which must not exist. Returns whether the copy is whole & how many links were left
// / out, in that order. It copies the bytes as they are, through copyStorageTreeAt(), which a copy between libraries uses from
// / v5.1.0.
function copyStorageTree($sourcePath, $copyPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TreeWasCopied = FALSE;
  $LinksLeftOut = 0;
  $copyFinding = '';
  $copyIsJudged = FALSE;
  list ($TreeWasCopied, $LinksLeftOut, $copyFinding, $copyIsJudged) = copyStorageTreeAt($sourcePath, $copyPath, array('Level' => 'raw'));
  if (!$copyIsJudged) $TreeWasCopied = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $copyFinding, $copyIsJudged, $sourcePath, $copyPath);
  return array($TreeWasCopied, $LinksLeftOut); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to copy a file or a folder & everything in it, without following a link, as what it is copied with says, from
// / v5.1.0.
// / Accepts what is copied, where its copy goes, which must not exist, & what copyStorageFileAt() copies each file with.
// / Returns whether the copy is whole, how many links were left out, what was wrong & a sanity check, in that order.
// / A link is never copied & never followed, because what it leads to is not what the user stored. The copy stops at the first file
// / that cannot be copied, & what was wrong is what copyStorageFileAt() said of it, or unavailable.
// / The tree is walked with a list rather than by calling itself, so a deep tree cannot exhaust the stack.
// / From v5.1.0 what it is copied with may carry SpaceFrom & SpaceTo, the spaces copied from & to, with their Names, & each
// / name is then opened as shownStorageName() opens it & kept in the copy as newStorageDiskName() keeps a name in the space it goes to,
// / never under the IV of the folder it was in, & the IV each folder keeps is never copied, because each folder of the copy has its own.
// / A name a key of the user's that is locked, or that their sign in does not keep, sealed stops the copy, as locked or sign-in-again.
// / Without them each name is copied as it is, IVs & all, as a copy that names no level copies everything.
// / From v5.1.7 each file in a folder is copied with its Name, the name its user gave it, as copyStorageFileAt() reads it, & a
// / file copied on its own with the Name its caller gave.
// / Returns a sanity check, because it is longer than 35 lines. What was wrong is empty exactly where the copy is whole.
function copyStorageTreeAt($sourcePath, $copyPath, $copyEncryption) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TreeWasCopied = $CopyIsJudged = FALSE;
  $LinksLeftOut = 0;
  $CopyFinding = 'unavailable';
  $folderPairs = $folderPair = $sourceStatus = $entryStatus = $folderNames = array();
  $entryName = $entrySource = $entryCopy = $fileFinding = $sourceIv = $ivFinding = $shownName = $openedKeyId = $copyName = $nameFinding = '';
  $copyFailed = $fileWasCopied = $fileIsJudged = $namesAreKept = $ivWasRead = $nameIsSealed = FALSE;
  $ivChanged = 0;
  $namesAreKept = (isset($copyEncryption['SpaceFrom'], $copyEncryption['SpaceTo']) && is_array($copyEncryption['SpaceFrom']) && is_array($copyEncryption['SpaceTo']));
  $sourceStatus = @lstat($sourcePath);
  if (is_array($sourceStatus) && ((int)$sourceStatus['mode'] & 0170000) === 0100000) list ($TreeWasCopied, $fileFinding, $fileIsJudged) = copyStorageFileAt($sourcePath, $copyPath, $copyEncryption);
  else if (is_array($sourceStatus) && ((int)$sourceStatus['mode'] & 0170000) === 0040000 && @mkdir($copyPath, 0700)) {
    $folderPairs = array(array($sourcePath, $copyPath));
    while (count($folderPairs) > 0 && !$copyFailed) {
      redeclare($folderPair, array_pop($folderPairs));
      redeclare($folderNames, @scandir($folderPair[0]));
      if ($namesAreKept) list ($ivWasRead, $sourceIv, $ivFinding, $ivChanged) = readStorageFolderIv($folderPair[0]);
      if (!is_array($folderNames)) $copyFailed = TRUE;
      else foreach ($folderNames as $entryName) {
        if ($entryName === '.' or $entryName === '..' or $copyFailed or ($namesAreKept && $entryName === storageIvName())) continue;
        redeclare($copyName, (string)$entryName);
        if ($namesAreKept) {
          list ($shownName, $nameIsSealed, $openedKeyId) = shownStorageName($copyEncryption['SpaceFrom'], $sourceIv, $entryName);
          redeclare($nameFinding, $nameIsSealed ? sealedNameFinding($copyEncryption['SpaceFrom'], $entryName) : '');
          if ($nameFinding === '') list ($copyName, $nameFinding) = newStorageDiskName($copyEncryption['SpaceTo'], $folderPair[1], $shownName, TRUE, '');
          if ($nameFinding !== '') {
            $copyFailed = TRUE;
            if ($nameFinding === 'locked' or $nameFinding === 'sign-in-again') $fileFinding = $nameFinding;
            continue; } }
        redeclare($entrySource, $folderPair[0].DIRECTORY_SEPARATOR.$entryName);
        redeclare($entryCopy, $folderPair[1].DIRECTORY_SEPARATOR.$copyName);
        redeclare($entryStatus, @lstat($entrySource));
        if (!is_array($entryStatus)) $copyFailed = TRUE;
        else if (((int)$entryStatus['mode'] & 0170000) === 0040000 && @mkdir($entryCopy, 0700)) $folderPairs[] = array($entrySource, $entryCopy);
        else if (((int)$entryStatus['mode'] & 0170000) === 0040000) $copyFailed = TRUE;
        else if (((int)$entryStatus['mode'] & 0170000) === 0100000) {
          // / From v5.1.7 each file is copied with the name its user gave it, which says whether it is tried for compression.
          $copyEncryption['Name'] = $namesAreKept ? (string)$shownName : (string)$entryName;
          list ($fileWasCopied, $fileFinding, $fileIsJudged) = copyStorageFileAt($entrySource, $entryCopy, $copyEncryption);
          $copyFailed = (!$fileWasCopied or !$fileIsJudged); }
        else $LinksLeftOut++; } }
    $TreeWasCopied = !$copyFailed; }
  if (is_array($sourceStatus) && ((int)$sourceStatus['mode'] & 0170000) === 0100000 && !$fileIsJudged) $TreeWasCopied = FALSE;
  if ($TreeWasCopied) $CopyFinding = '';
  else if ($fileFinding !== '') $CopyFinding = $fileFinding;
  $CopyIsJudged = ($TreeWasCopied === ($CopyFinding === ''));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderPairs, $folderPair, $sourceStatus, $entryStatus, $folderNames, $entryName, $entrySource, $entryCopy, $fileFinding, $sourceIv, $ivFinding, $shownName, $openedKeyId, $copyName,
    $nameFinding, $copyFailed, $fileWasCopied, $fileIsJudged, $namesAreKept, $ivWasRead, $nameIsSealed, $ivChanged, $sourcePath, $copyPath, $copyEncryption);
  return array($TreeWasCopied, $LinksLeftOut, $CopyFinding, $CopyIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away a file or a folder & everything in it, without following a link or crossing a disk.
// / Accepts what is taken away. Returns whether nothing of it is left & how many names were taken away, in that order.
// / Every name is looked at with lstat. A link & a file are taken away as names & never followed, & a folder is emptied before it is.
// / A folder on another disk than the tree, which is something mounted inside it, stops the removal, because it is not the tree's.
// / The tree is walked with a list rather than by calling itself, so a deep tree cannot exhaust the stack. Something already gone counts
// / as taken away. It runs as the web server account, in folders that account writes.
// / Returns a sanity check, because it is longer than 35 lines.
function removeStorageTree($treePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TreeWasRemoved = $RemovalIsJudged = FALSE;
  $NamesRemoved = 0;
  $treeStatus = $entryStatus = $foldersToVisit = $foldersFound = $folderNames = array();
  $folderPath = $entryName = $entryPath = '';
  $treeDevice = -1;
  $removalFailed = FALSE;
  clearstatcache(TRUE, $treePath);
  $treeStatus = @lstat($treePath);
  if (!is_array($treeStatus)) $TreeWasRemoved = TRUE;
  else if (((int)$treeStatus['mode'] & 0170000) !== 0040000) {
    $TreeWasRemoved = @unlink($treePath);
    if ($TreeWasRemoved) $NamesRemoved++; }
  else {
    $treeDevice = (int)$treeStatus['dev'];
    $foldersToVisit = array((string)$treePath);
    while (count($foldersToVisit) > 0 && !$removalFailed) {
      redeclare($folderPath, array_pop($foldersToVisit));
      $foldersFound[] = $folderPath;
      redeclare($folderNames, @scandir($folderPath));
      if (!is_array($folderNames)) $removalFailed = TRUE;
      else foreach ($folderNames as $entryName) {
        if ($entryName === '.' or $entryName === '..' or $removalFailed) continue;
        redeclare($entryPath, $folderPath.DIRECTORY_SEPARATOR.$entryName);
        redeclare($entryStatus, @lstat($entryPath));
        if (!is_array($entryStatus)) continue;
        if (((int)$entryStatus['mode'] & 0170000) === 0040000 && (int)$entryStatus['dev'] !== $treeDevice) $removalFailed = TRUE;
        else if (((int)$entryStatus['mode'] & 0170000) === 0040000) $foldersToVisit[] = $entryPath;
        else if (@unlink($entryPath)) $NamesRemoved++;
        else $removalFailed = TRUE; } }
    // / A folder is found before every folder inside it, so taking them in the opposite order empties each before it is taken away.
    if (!$removalFailed) foreach (array_reverse($foldersFound) as $folderPath) {
      if (@rmdir($folderPath)) $NamesRemoved++;
      else $removalFailed = TRUE; }
    clearstatcache(TRUE, $treePath);
    $TreeWasRemoved = (!$removalFailed && !file_exists($treePath) && !is_link($treePath)); }
  // / What is said of the tree agrees with the disk, so a removal that reports success has left nothing.
  clearstatcache(TRUE, $treePath);
  $RemovalIsJudged = ($TreeWasRemoved === (!file_exists($treePath) && !is_link($treePath)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $treeStatus, $entryStatus, $foldersToVisit, $foldersFound, $folderNames, $folderPath, $entryName, $entryPath, $treeDevice, $removalFailed, $treePath);
  return array($TreeWasRemoved, $NamesRemoved, $RemovalIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to measure what a copy would write, before it is made.
// / Accepts the path of a file or a folder. Returns whether it was measured & the bytes, in that order.
// / A file is its size, & a folder is measured as the Authentication Manager measures one for a quota.
function storageItemBytes($itemPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BytesWereMeasured = FALSE;
  $ItemBytes = 0;
  $itemStatus = array();
  $managerIsLoaded = FALSE;
  $managerVersion = '';
  $itemStatus = @lstat($itemPath);
  if (!function_exists('measureFolderBytes') && function_exists('loadEngineManager')) list ($managerIsLoaded, $managerVersion) = loadEngineManager('authenticationManager.php');
  if (is_array($itemStatus) && ((int)$itemStatus['mode'] & 0170000) === 0100000) {
    $BytesWereMeasured = TRUE;
    $ItemBytes = (int)$itemStatus['size']; }
  else if (is_array($itemStatus) && function_exists('measureFolderBytes')) list ($BytesWereMeasured, $ItemBytes) = measureFolderBytes($itemPath);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $itemStatus, $managerIsLoaded, $managerVersion, $itemPath);
  return array($BytesWereMeasured, $ItemBytes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to measure what a copy would write into a space, before it is made, from v5.1.0.
// / Accepts the path of a file or a folder & the level of the space it goes to. Returns whether it was measured & the bytes, in that order.
// / A copy into a space at the install level, or at the user level from v5.1.0, is measured as though every file in it were
// / encrypted on the way, which is the most it can take. Any other copy is measured as storageItemBytes() measures it, & decrypting only ever makes a file smaller. A link is
// / passed over, as a copy passes it over, & a folder of more than 200,000 names is not measured, as measureFolderBytes() measures one.
// / From v5.1.7 storageCopyBytesAt() measures it, for a copy that is not compressed.
function storageCopyBytes($itemPath, $copyLevel) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BytesWereMeasured = FALSE;
  $CopyBytes = 0;
  list ($BytesWereMeasured, $CopyBytes) = storageCopyBytesAt($itemPath, $copyLevel, FALSE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $BytesWereMeasured & $CopyBytes are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $itemPath, $copyLevel);
  return array($BytesWereMeasured, $CopyBytes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to measure what a copy would write into a space, before it is made, whether or not it may be compressed, from v5.1.7.
// / Accepts the path of a file or a folder, the level of the space it goes to & whether the copy may be compressed. Returns whether it
// / was measured & the bytes, in that order.
// / It is what storageCopyBytes() measured before v5.1.7, & a copy that may be compressed is measured as though every file in
// / it took the most a compressed file of its length takes, as compressedFileBytesAtMost() says, which is the most it can take.
// / The tree is walked with a list rather than by calling itself, so a deep tree cannot exhaust the stack.
function storageCopyBytesAt($itemPath, $copyLevel, $mayCompress) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BytesWereMeasured = FALSE;
  $CopyBytes = 0;
  $itemStatus = $entryStatus = $foldersToVisit = $folderNames = array();
  $folderPath = $entryName = $entryPath = '';
  $entriesCounted = 0;
  $walkFailed = $boundIsCompressed = FALSE;
  $boundIsCompressed = ($mayCompress === TRUE && function_exists('compressedFileBytesAtMost'));
  if (($copyLevel !== 'install' && $copyLevel !== 'user') or !function_exists('encryptedFileBytes')) list ($BytesWereMeasured, $CopyBytes) = storageItemBytes($itemPath);
  else {
    clearstatcache(TRUE, (string)$itemPath);
    $itemStatus = @lstat((string)$itemPath);
    if (is_array($itemStatus) && ((int)$itemStatus['mode'] & 0170000) === 0100000) list ($BytesWereMeasured, $CopyBytes) = array(TRUE, max((int)$itemStatus['size'], $boundIsCompressed ? compressedFileBytesAtMost((int)$itemStatus['size']) : encryptedFileBytes((int)$itemStatus['size'])));
    else if (is_array($itemStatus) && ((int)$itemStatus['mode'] & 0170000) === 0040000) {
      $foldersToVisit = array((string)$itemPath);
      while (count($foldersToVisit) > 0 && !$walkFailed) {
        redeclare($folderPath, array_pop($foldersToVisit));
        redeclare($folderNames, @scandir($folderPath));
        if (!is_array($folderNames)) $walkFailed = TRUE;
        else foreach ($folderNames as $entryName) {
          if ($entryName === '.' or $entryName === '..' or $walkFailed) continue;
          $entriesCounted++;
          redeclare($entryPath, $folderPath.DIRECTORY_SEPARATOR.$entryName);
          redeclare($entryStatus, @lstat($entryPath));
          if ($entriesCounted > 200000) $walkFailed = TRUE;
          else if (is_array($entryStatus) && ((int)$entryStatus['mode'] & 0170000) === 0040000) $foldersToVisit[] = $entryPath;
          else if (is_array($entryStatus) && ((int)$entryStatus['mode'] & 0170000) === 0100000) $CopyBytes += max((int)$entryStatus['size'], $boundIsCompressed ? compressedFileBytesAtMost((int)$entryStatus['size']) : encryptedFileBytes((int)$entryStatus['size'])); } }
      $BytesWereMeasured = !$walkFailed; } }
  if (!$BytesWereMeasured) $CopyBytes = 0;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $BytesWereMeasured & $CopyBytes are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $itemStatus, $entryStatus, $foldersToVisit, $folderNames, $folderPath, $entryName, $entryPath, $entriesCounted, $walkFailed, $boundIsCompressed, $itemPath, $copyLevel, $mayCompress);
  return array($BytesWereMeasured, $CopyBytes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to gather what a copy from one space into another is copied with, from v5.1.0.
// / Accepts the space copied from & the space copied to. Returns whether the copy may go ahead & what copyStorageFileAt() copies each
// / file with, in that order.
// / A copy into a space at the install level, or at the user level from v5.1.0, is encrypted, & storageWriteEncryption()
// / gathers what it is encrypted with, & says why where it may not go ahead. A copy into any other space decrypts. Whatever opens what
// / the space copied from holds is gathered too, which is the data key where its library records a key, & the keys the signed in user's
// / sign in keeps where its space records one of theirs, so one that cannot be read or opened stops only the files that need it. A
// / record of the keys copied from that cannot be read stops the copy, because nothing could say which of its files are encrypted, &
// / is a warning.
function storageCopyEncryption($sourceSpace, $destinationSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CopyMayGoAhead = FALSE;
  $CopyEncryption = array();
  $keyIdsWereRead = $keyWasRead = $keysWereOpened = FALSE;
  $sourceKeyIds = $sourceSpaceIds = $userKeys = array();
  $dataKey = $keyId = $keysFinding = $userKey = $unreadRecord = '';
  list ($keyIdsWereRead, $sourceKeyIds, $sourceSpaceIds, $unreadRecord) = storageKeyIds($sourceSpace);
  if (!$keyIdsWereRead) warningEntry(unreadKeyRecordText($sourceSpace, $unreadRecord).', so none of its files was read.');
  else if (in_array((string)($destinationSpace['Level'] ?? 'none'), array('install', 'user'), TRUE)) list ($CopyMayGoAhead, $CopyEncryption) = storageWriteEncryption($destinationSpace);
  else list ($CopyMayGoAhead, $CopyEncryption) = array(TRUE, array('Level' => 'none', 'DataKey' => '', 'KeyId' => '', 'Known' => array(), 'Keys' => array(), 'Refused' => ''));
  if ($CopyMayGoAhead) {
    // / The data key opens what the source's library records, & the user's own keys what its space records.
    if (count(array_diff($sourceKeyIds, $sourceSpaceIds)) > 0) list ($keyWasRead, $dataKey, $keyId) = storageDataKey();
    if ($keyWasRead && !isset($CopyEncryption['Keys'][$keyId])) $CopyEncryption['Keys'][$keyId] = $dataKey;
    // / A data key that could not be read was error 53001, so a file that needs it is not a warning of its own.
    $CopyEncryption['DataKeyWasRead'] = ($keyWasRead or count(array_diff($sourceKeyIds, $sourceSpaceIds)) === 0);
    if (count($sourceSpaceIds) > 0) list ($keysWereOpened, $userKeys, $keysFinding) = storageUserKeys($sourceSpace);
    foreach ($userKeys as $keyId => $userKey) if (!isset($CopyEncryption['Keys'][$keyId])) $CopyEncryption['Keys'][$keyId] = $userKey;
    foreach ($userKeys as $keyId => $userKey) shredEncryptionBytes($userKeys[$keyId]);
    list ($CopyEncryption['Known'], $CopyEncryption['UserIds'], $CopyEncryption['LockedIds']) = array($sourceKeyIds, $sourceSpaceIds, array());
    foreach ($sourceSpaceIds as $keyId) if (storedKeyIsLocked($sourceSpace, $keyId)) $CopyEncryption['LockedIds'][] = $keyId; }
  else if (!isset($CopyEncryption['Refused'])) $CopyEncryption['Refused'] = 'unavailable';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CopyMayGoAhead & $CopyEncryption are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $keyIdsWereRead, $keyWasRead, $keysWereOpened, $sourceKeyIds, $sourceSpaceIds, $userKeys, $dataKey, $keyId, $keysFinding, $userKey, $unreadRecord, $sourceSpace, $destinationSpace);
  return array($CopyMayGoAhead, $CopyEncryption); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe one file or folder for storageTreeEntries().
// / Accepts what lstat said of it. Returns its inode, its disk, its kind &, for a file, its size & when it was last changed.
function storageTreeEntry($entryStatus) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TreeEntry = array();
  $entryIsFile = FALSE;
  $entryIsFile = (((int)$entryStatus['mode'] & 0170000) === 0100000);
  $TreeEntry = array('Inode' => (int)$entryStatus['ino'], 'Device' => (int)$entryStatus['dev'], 'Kind' => ($entryIsFile ? 'file' : 'folder'),
    'Size' => ($entryIsFile ? (int)$entryStatus['size'] : 0), 'Modified' => ($entryIsFile ? (int)$entryStatus['mtime'] : 0));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryIsFile, $entryStatus);
  return $TreeEntry; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list a file or a folder & everything in it, as this core keeps track of who added each.
// / Accepts the path. Returns whether the list is whole & what storageTreeEntry() says of each, in that order.
// / A link is never followed. A link, anything that is neither a file nor a folder, & a folder on another disk are not listed, & leave
// / the list less than whole, as a name that vanishes while it is read does. At most 200,000 names are listed, as the Authentication
// / Manager measures a folder. The tree is walked with a list rather than by calling itself, so a deep tree cannot exhaust the stack.
// / The IV each folder keeps its names' seals under, from v5.1.0, is left out, because whoever named something first in a
// / folder made it, & it is no account's to add or to delete.
function storageTreeEntries($itemPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TreeIsWhole = FALSE;
  $TreeEntries = array();
  $itemStatus = $entryStatus = $folderNames = $foldersToVisit = array();
  $folderPath = $entryName = $entryPath = '';
  $treeDevice = -1;
  $walkFailed = FALSE;
  clearstatcache(TRUE, $itemPath);
  $itemStatus = @lstat($itemPath);
  if (is_array($itemStatus) && (((int)$itemStatus['mode'] & 0170000) === 0100000 or ((int)$itemStatus['mode'] & 0170000) === 0040000)) {
    $treeDevice = (int)$itemStatus['dev'];
    $TreeEntries[] = storageTreeEntry($itemStatus);
    if (((int)$itemStatus['mode'] & 0170000) === 0040000) $foldersToVisit[] = (string)$itemPath;
    while (count($foldersToVisit) > 0 && !$walkFailed) {
      redeclare($folderPath, array_pop($foldersToVisit));
      redeclare($folderNames, @scandir($folderPath));
      if (!is_array($folderNames)) $walkFailed = TRUE;
      else foreach ($folderNames as $entryName) {
        if ($entryName === '.' or $entryName === '..' or $walkFailed) continue;
        // / The IV a folder's names are sealed under is the folder's own, & nobody's to add, from v5.1.0.
        if ($entryName === storageIvName()) continue;
        redeclare($entryPath, $folderPath.DIRECTORY_SEPARATOR.$entryName);
        redeclare($entryStatus, @lstat($entryPath));
        if (count($TreeEntries) >= 200000 or !is_array($entryStatus) or (int)$entryStatus['dev'] !== $treeDevice) $walkFailed = TRUE;
        else if (((int)$entryStatus['mode'] & 0170000) === 0040000) {
          $TreeEntries[] = storageTreeEntry($entryStatus);
          $foldersToVisit[] = $entryPath; }
        else if (((int)$entryStatus['mode'] & 0170000) === 0100000) $TreeEntries[] = storageTreeEntry($entryStatus);
        else $walkFailed = TRUE; } }
    $TreeIsWhole = !$walkFailed; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $itemStatus, $entryStatus, $folderNames, $foldersToVisit, $folderPath, $entryName, $entryPath, $treeDevice, $walkFailed, $itemPath);
  return array($TreeIsWhole, $TreeEntries); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to record that the account a space is opened for added each file & folder of a list to a shared library.
// / Accepts the space & what storageTreeEntries() listed. Returns whether every one was recorded & how many were, in that order.
// / Each is recorded in the space's Authors folder under its inode, which a rename, a move & the trash keep, with the account, its
// / kind &, for a file, its size & when it was last changed, so a record left behind by something taken away outside this core is
// / not taken for a file that reuses its inode. A record replaces an old one only by being made anew, so a link is never written
// / through. Something on another disk than the Authors folder is not recorded. A space that keeps no authors, as a personal one
// / does not, has nothing to record & is answered TRUE.
function writeStorageAuthors($storageSpace, $treeEntries) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AuthorsWereWritten = TRUE;
  $AuthorsWritten = 0;
  $authorsFolder = $accountFolder = $recordText = $recordPath = '';
  // / The status is what lstat hands back, which is FALSE until the Authors folder is found.
  $authorsStatus = FALSE;
  $treeEntry = array();
  $recordHandle = NULL;
  $recordWasWritten = FALSE;
  $authorsFolder = (string)($storageSpace['Authors'] ?? '');
  $accountFolder = (string)($storageSpace['Account'] ?? '');
  if ($authorsFolder !== '') $authorsStatus = @lstat($authorsFolder);
  if ($authorsFolder !== '' && (!is_array($authorsStatus) or ((int)$authorsStatus['mode'] & 0170000) !== 0040000 or preg_match('/^[a-f0-9]{18}$/D', $accountFolder) !== 1 or !is_array($treeEntries))) $AuthorsWereWritten = FALSE;
  else if ($authorsFolder !== '') foreach ($treeEntries as $treeEntry) {
    redeclare($recordWasWritten, FALSE);
    if ((int)$treeEntry['Device'] === (int)$authorsStatus['dev']) {
      redeclare($recordText, (string)json_encode(array('Author' => $accountFolder, 'Kind' => $treeEntry['Kind'], 'Size' => $treeEntry['Size'], 'Modified' => $treeEntry['Modified'])));
      redeclare($recordPath, $authorsFolder.DIRECTORY_SEPARATOR.(int)$treeEntry['Inode']);
      @unlink($recordPath);
      redeclare($recordHandle, @fopen($recordPath, 'xb'));
      if (is_resource($recordHandle)) {
        $recordWasWritten = (fwrite($recordHandle, $recordText) === strlen($recordText));
        if (!fclose($recordHandle)) $recordWasWritten = FALSE; } }
    if ($recordWasWritten) $AuthorsWritten++;
    else $AuthorsWereWritten = FALSE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authorsFolder, $accountFolder, $recordText, $recordPath, $authorsStatus, $treeEntry, $recordHandle, $recordWasWritten, $storageSpace, $treeEntries);
  return array($AuthorsWereWritten, $AuthorsWritten); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to record who added a file or a folder & everything in it to a shared library, & to say so where it cannot be.
// / Accepts the space & the path of what was added. Returns whether all of it was recorded & what storageTreeEntries() listed of it,
// / in that order, so a caller that cannot put it in place can take the records away again. An upload & a copy are recorded while
// / they wait in the incoming folder, where no request reaches, so a record can never be written for something put in their place.
// / What cannot be recorded can be deleted for good only by an administrator, which is a warning. A personal space records nothing.
function recordStorageAuthors($storageSpace, $itemPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AuthorsWereRecorded = TRUE;
  $TreeEntries = array();
  $treeIsWhole = $authorsWereWritten = FALSE;
  $authorsWritten = 0;
  if ((string)($storageSpace['Authors'] ?? '') !== '') {
    list ($treeIsWhole, $TreeEntries) = storageTreeEntries($itemPath);
    list ($authorsWereWritten, $authorsWritten) = writeStorageAuthors($storageSpace, $TreeEntries);
    $AuthorsWereRecorded = ($treeIsWhole && $authorsWereWritten);
    if (!$AuthorsWereRecorded) warningEntry('Who added something to the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not be recorded, so only an administrator can delete it forever.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $treeIsWhole, $authorsWereWritten, $authorsWritten, $storageSpace, $itemPath);
  return array($AuthorsWereRecorded, $TreeEntries); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find the one account that added a file or a folder & everything in it to a shared library.
// / Accepts the space & the path. Returns the account's folder, its random identifier, or an empty string where anything in it was
// / added by another account or by something other than this core, or cannot be told, so nothing is ever taken for one account's
// / alone that is not. A record is believed only where it is a file, names an account, & agrees with the kind, the size & the time
// / of what it is the record of.
// / Returns a sanity check, because it is longer than 35 lines. The author found is empty, or every record named it.
function readStorageAuthor($storageSpace, $itemPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ItemAuthor = '';
  $AuthorIsJudged = FALSE;
  $authorsFolder = $recordText = $recordPath = $foundAuthor = '';
  // / Each status is what lstat hands back, which is FALSE until what it describes is found.
  $authorsStatus = $recordStatus = FALSE;
  $treeEntries = $treeEntry = $recordFields = array();
  $treeIsWhole = $authorIsSole = FALSE;
  $recordsMatched = 0;
  $authorsFolder = (string)($storageSpace['Authors'] ?? '');
  if ($authorsFolder !== '') list ($treeIsWhole, $treeEntries) = storageTreeEntries($itemPath);
  if ($treeIsWhole) $authorsStatus = @lstat($authorsFolder);
  if (is_array($authorsStatus) && ((int)$authorsStatus['mode'] & 0170000) === 0040000 && count($treeEntries) > 0) {
    $authorIsSole = TRUE;
    foreach ($treeEntries as $treeEntry) {
      if (!$authorIsSole) break;
      redeclare($recordPath, $authorsFolder.DIRECTORY_SEPARATOR.(int)$treeEntry['Inode']);
      redeclare($recordStatus, @lstat($recordPath));
      redeclare($recordText, (is_array($recordStatus) && ((int)$recordStatus['mode'] & 0170000) === 0100000) ? (string)@file_get_contents($recordPath, FALSE, NULL, 0, 4096) : '');
      redeclare($recordFields, json_decode($recordText, TRUE));
      if ((int)$treeEntry['Device'] !== (int)$authorsStatus['dev'] or !is_array($recordFields) or !isset($recordFields['Author'], $recordFields['Kind']) or !is_string($recordFields['Author'])
        or preg_match('/^[a-f0-9]{18}$/D', $recordFields['Author']) !== 1 or $recordFields['Kind'] !== $treeEntry['Kind'] or ($foundAuthor !== '' && $recordFields['Author'] !== $foundAuthor)
        or ($treeEntry['Kind'] === 'file' && ((int)($recordFields['Size'] ?? -1) !== $treeEntry['Size'] or (int)($recordFields['Modified'] ?? -1) !== $treeEntry['Modified']))) $authorIsSole = FALSE;
      else {
        $foundAuthor = $recordFields['Author'];
        $recordsMatched++; } } }
  if ($authorIsSole) $ItemAuthor = $foundAuthor;
  // / An author is found only where every file & folder listed had a record naming it.
  $AuthorIsJudged = ($ItemAuthor === '' or $recordsMatched === count($treeEntries));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authorsFolder, $recordText, $recordPath, $foundAuthor, $authorsStatus, $recordStatus, $treeEntries, $treeEntry, $recordFields, $treeIsWhole, $authorIsSole, $recordsMatched, $storageSpace, $itemPath);
  return array($ItemAuthor, $AuthorIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away the records of who added files & folders this core is about to take away, or could not put in place.
// / Accepts the Authors folder & what storageTreeEntries() listed. Returns how many records were taken away.
// / Records are taken away before what they are the records of, so a file that later reuses an inode is never taken for the one that
// / was there. Only a record of something on the Authors folder's own disk is taken away, because it is the only kind ever written,
// / & only where Authors is a folder, so a link put in its place is never followed.
function forgetStorageAuthors($authorsFolder, $treeEntries) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AuthorsForgotten = 0;
  // / The status is what lstat hands back, which is FALSE until the Authors folder is found.
  $authorsStatus = FALSE;
  $treeEntry = array();
  if ((string)$authorsFolder !== '' && is_array($treeEntries)) $authorsStatus = @lstat((string)$authorsFolder);
  if (is_array($authorsStatus) && ((int)$authorsStatus['mode'] & 0170000) === 0040000) foreach ($treeEntries as $treeEntry)
    if ((int)$treeEntry['Device'] === (int)$authorsStatus['dev'] && @unlink((string)$authorsFolder.DIRECTORY_SEPARATOR.(int)$treeEntry['Inode'])) $AuthorsForgotten++;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authorsStatus, $treeEntry, $authorsFolder, $treeEntries);
  return $AuthorsForgotten; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take a trash entry, or something left in an incoming folder, away for good, with the records of who added it.
// / Accepts the path & the Authors folder of its space, or an empty string where the space keeps none.
// / Returns whether nothing of it is left & the sanity check removeStorageTree() returned, in that order.
function takeAwayStorageTree($treePath, $authorsFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TreeWasRemoved = $RemovalIsJudged = FALSE;
  $treeIsWhole = FALSE;
  $treeEntries = array();
  $authorsForgotten = $namesRemoved = 0;
  if ((string)$authorsFolder !== '') {
    list ($treeIsWhole, $treeEntries) = storageTreeEntries($treePath);
    $authorsForgotten = forgetStorageAuthors($authorsFolder, $treeEntries); }
  list ($TreeWasRemoved, $namesRemoved, $RemovalIsJudged) = removeStorageTree($treePath);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $treeIsWhole, $treeEntries, $authorsForgotten, $namesRemoved, $treePath, $authorsFolder);
  return array($TreeWasRemoved, $RemovalIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to copy a file or a folder of one space into a folder of a space the account may write, the same one or another.
// / Accepts the settings, the account, the source space, its folder's names, the name, the destination space, its folder's names &
// / what to do where the name is taken there, which is refuse or keep. Returns what happened & the copy's name, in that order.
// / The copy is measured against the quota & the reserve of where it goes first, is written in that space's incoming folder, & is put
// / in place only once it is whole, so a half written copy is never seen. copied means it is there. A link inside is left out.
// / From v5.1.0 each file is encrypted on the way into a library at the install level, & decrypted on the way into any other,
// / as storageCopyEncryption() gathers, & from v5.1.0 encrypted with its user's key on the way into one at the user level. A
// / copy that holds a file that cannot be read is never put in place, & is unavailable, or locked where the file is sealed with a key of
// / its user's they cannot open, or sign-in-again where the sign in keeps no key that opens it. A copy refused for want of a key says
// / why, as a write does.
// / In a shared library, the account is recorded as the one that added the copy & everything in it, as copies are new files.
// / From v5.1.0 every name in the copy is kept as the space it goes to keeps a name, sealed with the key its files are
// / encrypted with where that space is at the install or the user level, as copyStorageTreeAt() keeps them, & one that cannot be opened
// / where it is because a key of the user's is locked, or is not kept by their sign in, is refused as locked or sign-in-again.
// / Returns a sanity check, because it is longer than 35 lines.
function copyStorageItem($storageSettings, $storageAccount, $sourceSpace, $pathNames, $itemName, $destinationSpace, $destinationNames, $whenTaken) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CopyOutcome = 'unavailable';
  $CopiedName = '';
  $CopyIsJudged = FALSE;
  $itemKind = $folderPath = $itemFinding = $itemDisk = $itemKey = $destinationPath = $destinationFinding = $incomingPath = $writeFinding = $targetKind = $targetPath = $targetDisk = $targetKey = $copyFinding = $copiedDisk = $nameFinding = '';
  $destinationWasFound = $bytesWereMeasured = $writeAllowed = $treeWasCopied = $treeWasRemoved = $removalIsJudged = $authorsWereRecorded = $copyMayGoAhead = $treeIsJudged = $sealIsJudged = $nameIsJudged = FALSE;
  $itemBytes = $linksLeftOut = $namesRemoved = $authorsForgotten = 0;
  $treeEntries = $copyEncryption = $sealingSpace = array();
  list ($itemKind, $folderPath, $itemFinding, $itemDisk, $itemKey) = findStorageItem($sourceSpace, $pathNames, $itemName);
  if ($itemFinding === '') list ($destinationWasFound, $destinationPath, $destinationFinding) = resolveStorageFolder($destinationSpace, $destinationNames);
  if ($itemFinding === '' && $itemKey === '') $nameFinding = sealedNameFinding($sourceSpace, $itemDisk);
  if (empty($destinationSpace['MayWrite'])) $CopyOutcome = 'read-only';
  else if ($itemFinding !== '') $CopyOutcome = $itemFinding;
  else if (!$destinationWasFound) $CopyOutcome = 'missing';
  else if (storageNameIsKept($destinationSpace, $destinationNames, $itemName)) $CopyOutcome = 'name-invalid';
  else if ($itemKind === 'folder' && pathHoldsPath($folderPath.DIRECTORY_SEPARATOR.$itemDisk, $destinationPath)) $CopyOutcome = 'into-itself';
  else if ($nameFinding !== '') $CopyOutcome = $nameFinding;
  else {
    list ($copyMayGoAhead, $copyEncryption) = storageCopyEncryption($sourceSpace, $destinationSpace);
    // / Each name is opened as the space copied from opens it, & sealed as the space it goes to seals one.
    if ($copyMayGoAhead) list ($sealingSpace, $sealIsJudged) = sealingStorageSpace($destinationSpace, $copyEncryption);
    // / From v5.1.7 a file copied on its own is copied with the name its user gave it, which says whether it is tried for
    // / compression, & a copy that may be compressed is measured as the most a compressed copy takes.
    if ($copyMayGoAhead) list ($copyEncryption['SpaceFrom'], $copyEncryption['SpaceTo'], $copyEncryption['Name']) = array($sourceSpace, $sealingSpace, (string)$itemName);
    if ($copyMayGoAhead) list ($bytesWereMeasured, $itemBytes) = storageCopyBytesAt($folderPath.DIRECTORY_SEPARATOR.$itemDisk, (string)$copyEncryption['Level'], !empty($copyEncryption['Compresses']));
    if ($bytesWereMeasured) list ($writeAllowed, $writeFinding) = storageWriteAllows($storageSettings, $destinationSpace, $storageAccount, $itemBytes);
    if ($bytesWereMeasured && $writeAllowed && $whenTaken === 'keep') list ($CopiedName, $copiedDisk, $nameFinding, $nameIsJudged) = freeStorageDiskName($sealingSpace, $destinationPath, $itemName, TRUE, '');
    else if ($bytesWereMeasured && $writeAllowed) {
      list ($targetKind, $targetDisk, $targetPath, $targetKey) = storageDiskName($sealingSpace, $destinationPath, $itemName);
      if ($targetKind !== 'missing') $nameFinding = 'exists';
      else list ($copiedDisk, $nameFinding) = newStorageDiskName($sealingSpace, $destinationPath, $itemName, TRUE, '');
      if ($nameFinding === '') $CopiedName = (string)$itemName; }
    if ($copyMayGoAhead && !$bytesWereMeasured) warningEntry('Something in the library '.printableText((string)($sourceSpace['Library'] ?? ''), TRUE).' was not copied, because it holds more than can be measured.');
    if (!$copyMayGoAhead) $CopyOutcome = ((string)($copyEncryption['Refused'] ?? '') !== '') ? (string)$copyEncryption['Refused'] : 'unavailable';
    else if (!$bytesWereMeasured) $CopyOutcome = 'too-large';
    else if (!$writeAllowed) $CopyOutcome = $writeFinding;
    else if ($nameFinding !== '') $CopyOutcome = $nameFinding;
    else if ($CopiedName === '' or $copiedDisk === '') $CopyOutcome = 'exists';
    else {
      $incomingPath = incomingStoragePath($destinationSpace['Incoming']);
      list ($treeWasCopied, $linksLeftOut, $copyFinding, $treeIsJudged) = copyStorageTreeAt($folderPath.DIRECTORY_SEPARATOR.$itemDisk, $incomingPath, $copyEncryption);
      if (!$treeIsJudged) $treeWasCopied = FALSE;
      if ($treeWasCopied) list ($authorsWereRecorded, $treeEntries) = recordStorageAuthors($destinationSpace, $incomingPath);
      if ($treeWasCopied && placeStorageItem($incomingPath, $destinationPath, $copiedDisk)) $CopyOutcome = 'copied';
      else {
        $authorsForgotten = forgetStorageAuthors((string)($destinationSpace['Authors'] ?? ''), $treeEntries);
        list ($treeWasRemoved, $namesRemoved, $removalIsJudged) = removeStorageTree($incomingPath);
        list ($targetKind, $targetPath) = storageItemKind($destinationPath, $copiedDisk);
        if ($treeWasCopied && $targetKind !== 'missing') $CopyOutcome = 'exists';
        else if (!$treeWasCopied && ($copyFinding === 'locked' or $copyFinding === 'sign-in-again')) $CopyOutcome = $copyFinding;
        if (!$treeWasRemoved) warningEntry('A copy that did not finish could not be taken away from '.$incomingPath.'. The next sweep takes it away.'); }
      if ($linksLeftOut > 0) warningEntry($linksLeftOut.' link(s) were left out of a copy in the library '.printableText((string)($destinationSpace['Library'] ?? ''), TRUE).', because a link is never followed.'); } }
  if ($CopyOutcome !== 'copied') $CopiedName = '';
  $CopyIsJudged = ($CopyOutcome === 'copied') === ($CopiedName !== '');
  shredStorageNames($sealingSpace);
  if (isset($copyEncryption['SpaceTo'])) shredStorageNames($copyEncryption['SpaceTo']);
  // / The arguments are purged apart from the locals below, because they are many.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSettings, $storageAccount, $sourceSpace, $pathNames, $itemName, $destinationSpace, $destinationNames, $whenTaken);
  purgeSensitiveMemory($EnableMemoryProtection, $itemDisk, $itemKey, $targetDisk, $targetKey, $copiedDisk, $nameFinding, $sealIsJudged, $nameIsJudged, $sealingSpace);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $itemKind, $folderPath, $itemFinding, $destinationPath, $destinationFinding, $incomingPath, $writeFinding, $targetKind, $targetPath, $copyFinding, $destinationWasFound, $bytesWereMeasured, $writeAllowed, $treeWasCopied, $treeWasRemoved, $removalIsJudged, $authorsWereRecorded, $copyMayGoAhead, $treeIsJudged, $itemBytes, $linksLeftOut, $namesRemoved, $authorsForgotten, $treeEntries, $copyEncryption);
  return array($CopyOutcome, $CopiedName, $CopyIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a string may name something in a trash.
// / Accepts the name. Returns TRUE when it may.
// / A trash entry is named for when it was deleted & sixteen hexadecimal digits, as storageEntryName() names it.
function trashIdIsUsable($trashId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $IdIsUsable = FALSE;
  $IdIsUsable = (is_string($trashId) && preg_match('/^[0-9]{14}-[a-f0-9]{16}$/D', $trashId) === 1);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $trashId);
  return $IdIsUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read what a trash entry says about what it holds.
// / Accepts the entry's folder. Returns whether it was read & the record, in that order.
// / The record names what was deleted, the folder it was in, whether it is a file or a folder & when it was deleted. A record that is
// / not whole, or names anything a request could not, is not read, so a damaged one never leads a restore anywhere it should not.
// / In a shared library it names the one account that added what was deleted, as Author, which is empty where none did alone.
// / From v5.1.0 each name is the one it had on the disk, sealed or not, & Ivs names, as hexadecimal, the IV of each folder from
// / the top of the space down to the one it was in, each sealed name being sealed under the IV of the folder it was in, so a name is
// / never opened in deleting it, & a key that is locked never stops a delete. An IV is empty where its folder kept none, & a record
// / written before names were sealed names none, because every name in it is what its user gave it.
function readTrashRecord($entryFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordWasRead = FALSE;
  $TrashRecord = array();
  $recordText = $folderName = $ivText = '';
  $recordFields = $recordIvs = array();
  $namesAreUsable = $ivsAreUsable = TRUE;
  $recordText = (string)@file_get_contents((string)$entryFolder.DIRECTORY_SEPARATOR.'Record.json', FALSE, NULL, 0, 65536);
  $recordFields = json_decode($recordText, TRUE);
  if (is_array($recordFields) && isset($recordFields['Name'], $recordFields['Folder'], $recordFields['Kind'], $recordFields['Deleted']) && is_array($recordFields['Folder']) && count($recordFields['Folder']) <= 32) {
    foreach ($recordFields['Folder'] as $folderName) if (!storageNameIsUsable($folderName)) $namesAreUsable = FALSE;
    $recordIvs = (isset($recordFields['Ivs']) && is_array($recordFields['Ivs'])) ? array_values($recordFields['Ivs']) : array_fill(0, count($recordFields['Folder']) + 1, '');
    if (count($recordIvs) !== count($recordFields['Folder']) + 1) $ivsAreUsable = FALSE;
    foreach ($recordIvs as $ivText) if (!is_string($ivText) or ($ivText !== '' && preg_match('/^[a-f0-9]{32}$/D', $ivText) !== 1)) $ivsAreUsable = FALSE;
    if ($namesAreUsable && $ivsAreUsable && storageNameIsUsable($recordFields['Name']) && in_array($recordFields['Kind'], array('file', 'folder'), TRUE) && is_int($recordFields['Deleted'])) {
      $TrashRecord = array('Name' => (string)$recordFields['Name'], 'Folder' => array_values($recordFields['Folder']), 'Kind' => (string)$recordFields['Kind'], 'Deleted' => (int)$recordFields['Deleted'],
        'Author' => ((isset($recordFields['Author']) && is_string($recordFields['Author']) && preg_match('/^[a-f0-9]{18}$/D', $recordFields['Author']) === 1) ? $recordFields['Author'] : ''), 'Ivs' => $recordIvs);
      $RecordWasRead = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $recordText, $folderName, $ivText, $recordFields, $recordIvs, $namesAreUsable, $ivsAreUsable, $entryFolder);
  return array($RecordWasRead, $TrashRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the folders on the disk from the top of a space down to one of its folders, & the IV each keeps, from v5.1.0.
// / Accepts the space & the folder's path. Returns whether the folder is in the space's tree, the name of each folder below the top as it
// / is on the disk & the IV of the top & of each, as hexadecimal, or empty where it keeps none, in that order, for a trash record.
function storageRecordNames($storageSpace, $folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PathIsInTree = FALSE;
  $FolderNames = $FolderIvs = array();
  $treePath = $relativeText = $walkPath = $folderName = $folderIv = $ivFinding = '';
  $ivWasRead = FALSE;
  $ivChanged = 0;
  $treePath = rtrim((string)($storageSpace['Tree'] ?? ''), DIRECTORY_SEPARATOR);
  if ($treePath !== '' && (string)$folderPath === $treePath) $PathIsInTree = TRUE;
  else if ($treePath !== '' && strpos((string)$folderPath, $treePath.DIRECTORY_SEPARATOR) === 0) {
    $relativeText = (string)substr((string)$folderPath, strlen($treePath) + 1);
    $FolderNames = ($relativeText === '') ? array() : explode(DIRECTORY_SEPARATOR, $relativeText);
    $PathIsInTree = TRUE; }
  if ($PathIsInTree) {
    $walkPath = $treePath;
    list ($ivWasRead, $folderIv, $ivFinding, $ivChanged) = readStorageFolderIv($walkPath);
    $FolderIvs[] = $ivWasRead ? bin2hex($folderIv) : '';
    foreach ($FolderNames as $folderName) {
      $walkPath .= DIRECTORY_SEPARATOR.$folderName;
      list ($ivWasRead, $folderIv, $ivFinding, $ivChanged) = readStorageFolderIv($walkPath);
      $FolderIvs[] = $ivWasRead ? bin2hex($folderIv) : ''; } }
  else $FolderNames = array();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $PathIsInTree, $FolderNames & $FolderIvs are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $treePath, $relativeText, $walkPath, $folderName, $folderIv, $ivFinding, $ivWasRead, $ivChanged, $storageSpace, $folderPath);
  return array($PathIsInTree, $FolderNames, $FolderIvs); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open the names a trash record keeps, from v5.1.0.
// / Accepts the space & the record, as readTrashRecord() reads it. Returns the name of what was deleted & the names of the folders it was
// / in, each as shownStorageName() opens it, why one cannot be acted on, as sealedNameFinding() says, & the identifier of the key that
// / sealed the name of what was deleted, in that order. Why is empty where every name opened or was never sealed.
function openTrashRecordNames($storageSpace, $trashRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ShownName = $NameFinding = $KeptKeyId = '';
  $ShownFolder = array();
  $recordIvs = $folderNames = array();
  $folderName = $shownFolderName = $openedKeyId = $folderFinding = '';
  $nameIndex = 0;
  $nameIsSealed = FALSE;
  $folderNames = (isset($trashRecord['Folder']) && is_array($trashRecord['Folder'])) ? array_values($trashRecord['Folder']) : array();
  $recordIvs = (isset($trashRecord['Ivs']) && is_array($trashRecord['Ivs'])) ? array_values($trashRecord['Ivs']) : array();
  foreach ($folderNames as $nameIndex => $folderName) {
    list ($shownFolderName, $nameIsSealed, $openedKeyId) = shownStorageName($storageSpace, (string)hex2bin((string)($recordIvs[$nameIndex] ?? '')), (string)$folderName);
    if ($nameIsSealed && $NameFinding === '') $NameFinding = sealedNameFinding($storageSpace, (string)$folderName);
    $ShownFolder[] = $shownFolderName; }
  list ($ShownName, $nameIsSealed, $KeptKeyId) = shownStorageName($storageSpace, (string)hex2bin((string)($recordIvs[count($folderNames)] ?? '')), (string)($trashRecord['Name'] ?? ''));
  if ($nameIsSealed && $NameFinding === '') $NameFinding = sealedNameFinding($storageSpace, (string)($trashRecord['Name'] ?? ''));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ShownName, $ShownFolder, $NameFinding & $KeptKeyId are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $recordIvs, $folderNames, $folderName, $shownFolderName, $openedKeyId, $folderFinding, $nameIndex, $nameIsSealed, $storageSpace, $trashRecord);
  return array($ShownName, $ShownFolder, $NameFinding, $KeptKeyId); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether the account a space is opened for may take one entry out of its trash for good.
// / Accepts the space & the entry's record. Returns TRUE when it may.
// / An account that may empty the trash may take out any entry. In a shared library, an account that may write it may take out an
// / entry it alone added, as the record says, so nobody deletes for good what somebody else added.
function trashRecordIsPurgeable($storageSpace, $trashRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordIsPurgeable = FALSE;
  $entryAuthor = '';
  $entryAuthor = (string)($trashRecord['Author'] ?? '');
  $RecordIsPurgeable = (!empty($storageSpace['MayWrite']) && (!empty($storageSpace['MayPurge']) or ($entryAuthor !== '' && $entryAuthor === (string)($storageSpace['Account'] ?? ''))));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryAuthor, $storageSpace, $trashRecord);
  return $RecordIsPurgeable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to move a file or a folder of a space to the space's trash.
// / Accepts the space, the folder's names & the name. Returns what happened, as an outcome a page names.
// / The trash entry is a folder named for when it was deleted, holding what was deleted as Item & a record saying where it was. It is
// / moved there by rename, which never copies, so a deleted folder of any size goes in an instant. trashed means it is in the trash.
// / In a shared library, the one account that added what was deleted is read once it is in the trash, where no request can add to it,
// / & the record is replaced whole with that account in it, so a record is never half written.
// / Returns a sanity check, because it is longer than 35 lines.
function trashStorageItem($storageSpace, $pathNames, $itemName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TrashOutcome = 'unavailable';
  $TrashIsJudged = FALSE;
  $itemKind = $folderPath = $itemFinding = $itemDisk = $itemKey = $entryFolder = $recordText = $authorText = $itemAuthor = '';
  $recordFields = $folderNames = $folderIvs = array();
  $recordWasWritten = $itemWasMoved = $authorIsJudged = $authorWasKept = $pathIsInTree = FALSE;
  list ($itemKind, $folderPath, $itemFinding, $itemDisk, $itemKey) = findStorageItem($storageSpace, $pathNames, $itemName);
  // / From v5.1.0 the record keeps each name as it is on the disk, with the IVs it is sealed under, as readTrashRecord() reads it.
  if ($itemFinding === '') list ($pathIsInTree, $folderNames, $folderIvs) = storageRecordNames($storageSpace, $folderPath);
  if (empty($storageSpace['MayWrite']) or (string)($storageSpace['Trash'] ?? '') === '') $TrashOutcome = 'read-only';
  else if ($itemFinding !== '') $TrashOutcome = $itemFinding;
  else if (!$pathIsInTree) $TrashOutcome = 'missing';
  else {
    $entryFolder = $storageSpace['Trash'].DIRECTORY_SEPARATOR.storageEntryName();
    $recordFields = array('Name' => (string)$itemDisk, 'Folder' => $folderNames, 'Kind' => $itemKind, 'Deleted' => time(), 'Author' => '', 'Ivs' => $folderIvs);
    $recordText = (string)json_encode($recordFields, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (@mkdir($entryFolder, 0700)) $recordWasWritten = (@file_put_contents($entryFolder.DIRECTORY_SEPARATOR.'Record.json', $recordText, LOCK_EX) === strlen($recordText));
    if ($recordWasWritten) $itemWasMoved = @rename($folderPath.DIRECTORY_SEPARATOR.$itemDisk, $entryFolder.DIRECTORY_SEPARATOR.'Item');
    if ($itemWasMoved) $TrashOutcome = 'trashed';
    else {
      @unlink($entryFolder.DIRECTORY_SEPARATOR.'Record.json');
      @rmdir($entryFolder);
      warningEntry('Something in the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not be moved to its trash, so it was left where it was. Something mounted inside a library cannot be moved there.'); }
    if ($itemWasMoved && (string)($storageSpace['Authors'] ?? '') !== '') list ($itemAuthor, $authorIsJudged) = readStorageAuthor($storageSpace, $entryFolder.DIRECTORY_SEPARATOR.'Item');
    if ($itemAuthor !== '' && $authorIsJudged) {
      $recordFields['Author'] = $itemAuthor;
      $authorText = (string)json_encode($recordFields, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $authorWasKept = writeStorageRecord($entryFolder.DIRECTORY_SEPARATOR.'Record.json', $authorText, FALSE); }
    if ($itemAuthor !== '' && !$authorWasKept) warningEntry('The trash of the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not record who added something deleted there, so only an administrator can delete it forever.'); }
  $TrashIsJudged = (($TrashOutcome === 'trashed') === $itemWasMoved);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $itemKind, $folderPath, $itemFinding, $itemDisk, $itemKey, $entryFolder, $recordText, $authorText, $itemAuthor, $recordFields, $folderNames, $folderIvs, $recordWasWritten, $itemWasMoved,
    $authorIsJudged, $authorWasKept, $pathIsInTree, $storageSpace, $pathNames, $itemName);
  return array($TrashOutcome, $TrashIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list what is in a space's trash.
// / Accepts the space. Returns whether it was listed & its entries, newest first, in that order.
// / Each entry carries its Id, what was deleted, the folder it was in, joined by slashes, whether it is a file or a folder, its size
// / where it is a file, when it was deleted & whether the account may take it out for good. An entry whose record cannot be read is
// / left out, & the sweep takes it away in time.
// / From v5.1.0 each name is opened as openTrashRecordNames() opens it, & an entry with a name a key of the user's that is
// / locked, or that their sign in does not keep, sealed is Sealed, & cannot be put back until it is opened.
function listStorageTrash($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TrashWasListed = FALSE;
  $TrashEntries = array();
  // / The names are what scandir() hands back, which is FALSE until a trash is read, so a space without one lists nothing.
  $trashNames = FALSE;
  $trashRecord = $itemStatus = $knownKeyIds = $shownFolder = array();
  $trashId = $shownName = $nameFinding = $keptKeyId = '';
  $recordWasRead = $keyIdsWereRead = FALSE;
  // / An entry is named for when it was deleted, so a listing read backwards is newest first, & the newest 10,000 are listed.
  if ((string)($storageSpace['Trash'] ?? '') !== '') $trashNames = @scandir($storageSpace['Trash'], SCANDIR_SORT_DESCENDING);
  if (is_array($trashNames)) {
    // / An encrypted file in the trash is as long as what was stored, as it is in a folder, from v5.1.0.
    list ($keyIdsWereRead, $knownKeyIds) = readStorageKeyIds((string)($storageSpace['KeyRecord'] ?? ''));
    foreach ($trashNames as $trashId) {
      if (!trashIdIsUsable($trashId) or count($TrashEntries) >= 10000) continue;
      list ($recordWasRead, $trashRecord) = readTrashRecord($storageSpace['Trash'].DIRECTORY_SEPARATOR.$trashId);
      if (!$recordWasRead) continue;
      list ($shownName, $shownFolder, $nameFinding, $keptKeyId) = openTrashRecordNames($storageSpace, $trashRecord);
      redeclare($itemStatus, @lstat($storageSpace['Trash'].DIRECTORY_SEPARATOR.$trashId.DIRECTORY_SEPARATOR.'Item'));
      $TrashEntries[] = array('Id' => $trashId, 'Name' => $shownName, 'Folder' => implode('/', $shownFolder), 'Kind' => $trashRecord['Kind'],
        'Size' => (($trashRecord['Kind'] === 'file' && is_array($itemStatus)) ? storedFileLength($storageSpace['Trash'].DIRECTORY_SEPARATOR.$trashId.DIRECTORY_SEPARATOR.'Item', (int)$itemStatus['size'], $knownKeyIds) : 0),
        'Deleted' => $trashRecord['Deleted'], 'Purgeable' => trashRecordIsPurgeable($storageSpace, $trashRecord), 'Sealed' => ($nameFinding !== '')); }
    $TrashWasListed = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $trashNames, $trashRecord, $itemStatus, $knownKeyIds, $shownFolder, $trashId, $shownName, $nameFinding, $keptKeyId, $recordWasRead, $keyIdsWereRead, $storageSpace);
  return array($TrashWasListed, $TrashEntries); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put something in a space's trash back where it was.
// / Accepts the space & the entry's Id. Returns what happened, the name it was put back under & the folder it was put back in, in
// / that order. It goes back to the folder it was deleted from where that is still a folder, & to the top of the space where it is
// / not. A name that is taken there by now is kept beside it with a number, so nothing is ever replaced. restored means it is back.
// / From v5.1.0 its names are opened as openTrashRecordNames() opens them, & its own is sealed again under the IV of the
// / folder it goes back to, never less than it was, as freeStorageDiskName() seals one. An entry with a name a key of the user's that is
// / locked, or that their sign in does not keep, sealed is refused, as locked or sign-in-again, & can still be deleted forever.
// / Returns a sanity check, because it is longer than 35 lines.
function restoreStorageItem($storageSpace, $trashId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RestoreOutcome = 'unavailable';
  $RestoredName = $RestoredFolder = '';
  $RestoreIsJudged = FALSE;
  $entryFolder = $folderPath = $folderFinding = $itemKind = $itemPath = $topPath = $topFinding = $shownName = $nameFinding = $keptKeyId = $restoredDisk = '';
  $trashRecord = $folderNames = $shownFolder = array();
  $recordWasRead = $folderWasFound = $topWasFound = $nameIsJudged = FALSE;
  $sealedSpace = $nameEncryption = array();
  // / From v5.1.0 a space that seals names is given the key a new name is sealed with, where it carries none.
  list ($sealedSpace, $nameEncryption) = sealedStorageSpace($storageSpace);
  if (empty($sealedSpace['MayWrite']) or (string)($sealedSpace['Trash'] ?? '') === '') $RestoreOutcome = 'read-only';
  else if (!trashIdIsUsable($trashId)) $RestoreOutcome = 'missing';
  else {
    $entryFolder = $sealedSpace['Trash'].DIRECTORY_SEPARATOR.$trashId;
    list ($recordWasRead, $trashRecord) = readTrashRecord($entryFolder);
    if ($recordWasRead) list ($itemKind, $itemPath) = storageItemKind($entryFolder, 'Item');
    if ($recordWasRead) list ($shownName, $shownFolder, $nameFinding, $keptKeyId) = openTrashRecordNames($sealedSpace, $trashRecord);
    if (!$recordWasRead or ($itemKind !== 'file' && $itemKind !== 'folder')) $RestoreOutcome = 'missing';
    else if ($nameFinding !== '') $RestoreOutcome = $nameFinding;
    else {
      list ($folderWasFound, $folderPath, $folderFinding) = resolveStorageFolder($sealedSpace, $shownFolder);
      list ($topWasFound, $topPath, $topFinding) = resolveStorageFolder($sealedSpace, array());
      $folderNames = $folderWasFound ? $shownFolder : array();
      if (!$folderWasFound) $folderPath = $topPath;
      if (($folderWasFound or $topWasFound) && storageNameIsUsable($shownName) && !storageNameIsKept($sealedSpace, $folderNames, $shownName))
        list ($RestoredName, $restoredDisk, $nameFinding, $nameIsJudged) = freeStorageDiskName($sealedSpace, $folderPath, $shownName, TRUE, $keptKeyId);
      if ($nameFinding !== '' && $nameFinding !== 'exists') $RestoreOutcome = $nameFinding;
      else if ($RestoredName !== '' && $nameIsJudged && placeStorageItem($itemPath, $folderPath, $restoredDisk)) {
        @unlink($entryFolder.DIRECTORY_SEPARATOR.'Record.json');
        @rmdir($entryFolder);
        $RestoredFolder = implode('/', $folderNames);
        $RestoreOutcome = 'restored'; } } }
  if ($RestoreOutcome !== 'restored') {
    $RestoredName = '';
    $RestoredFolder = ''; }
  $RestoreIsJudged = (($RestoreOutcome === 'restored') === ($RestoredName !== ''));
  shredStorageNames($sealedSpace);
  shredStorageEncryption($nameEncryption);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryFolder, $folderPath, $folderFinding, $itemKind, $itemPath, $topPath, $topFinding, $shownName, $nameFinding, $keptKeyId, $restoredDisk, $trashRecord, $folderNames, $shownFolder,
    $recordWasRead, $folderWasFound, $topWasFound, $nameIsJudged, $sealedSpace, $nameEncryption, $storageSpace, $trashId);
  return array($RestoreOutcome, $RestoredName, $RestoredFolder, $RestoreIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take something out of a space's trash for good, or everything in it.
// / Accepts the space & the entry's Id, or an empty Id for every entry. Returns what happened & how many entries were taken away, in
// / that order. purged means the entry is gone, & emptied that every entry is. Nothing taken away this way can be put back.
// / Only an account that may empty the trash empties it, & takes any entry out. In a shared library a user who may write it takes
// / out only an entry its record says they alone added, & is answered not-allowed for any other, as for emptying it.
function purgeStorageTrash($storageSpace, $trashId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PurgeOutcome = 'unavailable';
  $EntriesPurged = 0;
  $trashNames = $trashRecord = array();
  $entryId = $entryKind = $entryPath = '';
  $treeWasRemoved = $removalIsJudged = $purgeFailed = $recordWasRead = $mayEmpty = FALSE;
  $mayEmpty = !empty($storageSpace['MayPurge']);
  if ((string)$trashId !== '' && !$mayEmpty && trashIdIsUsable($trashId) && (string)($storageSpace['Trash'] ?? '') !== '') list ($recordWasRead, $trashRecord) = readTrashRecord($storageSpace['Trash'].DIRECTORY_SEPARATOR.$trashId);
  if (empty($storageSpace['MayWrite']) or (string)($storageSpace['Trash'] ?? '') === '') $PurgeOutcome = 'read-only';
  else if ((string)$trashId === '' && !$mayEmpty) $PurgeOutcome = 'not-allowed';
  else if ((string)$trashId !== '' && (!trashIdIsUsable($trashId) or (!$mayEmpty && !$recordWasRead))) $PurgeOutcome = 'missing';
  else if ((string)$trashId !== '' && !$mayEmpty && !trashRecordIsPurgeable($storageSpace, $trashRecord)) $PurgeOutcome = 'not-allowed';
  else {
    $trashNames = ((string)$trashId === '') ? @scandir($storageSpace['Trash']) : array((string)$trashId);
    if (is_array($trashNames)) foreach ($trashNames as $entryId) {
      if (!trashIdIsUsable($entryId)) continue;
      list ($entryKind, $entryPath) = storageItemKind($storageSpace['Trash'], $entryId);
      if ($entryKind !== 'folder') continue;
      list ($treeWasRemoved, $removalIsJudged) = takeAwayStorageTree($entryPath, (string)($storageSpace['Authors'] ?? ''));
      if ($treeWasRemoved) $EntriesPurged++;
      else $purgeFailed = TRUE; }
    if ($purgeFailed) warningEntry('Something in the trash of the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' could not be taken away.');
    else if ((string)$trashId === '') $PurgeOutcome = 'emptied';
    else if ($EntriesPurged === 1) $PurgeOutcome = 'purged';
    else $PurgeOutcome = 'missing'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $trashNames, $trashRecord, $entryId, $entryKind, $entryPath, $treeWasRemoved, $removalIsJudged, $purgeFailed, $recordWasRead, $mayEmpty, $storageSpace, $trashId);
  return array($PurgeOutcome, $EntriesPurged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away what is old in one trash & one incoming folder.
// / Accepts the trash, the incoming folder & the days a trash keeps what it holds, 0 for ever. Returns whether nothing that was due
// / was left & how many entries were taken away, in that order.
// / A trash entry is due once it was deleted longer ago than the days, judged by its record, & by its folder where the record cannot
// / be read. Something waiting in the incoming folder for a day is an upload or a copy that never finished, & is taken away too.
// / A folder --storage --encrypt sets a file aside in is never taken away, because the file in it may be the only copy of what a user
// / stored. recoverEncryptingFolders() puts what one holds back instead.
// / A shared library keeps Authors beside its trash & its incoming folder, & what is taken away from either takes its records along.
function sweepStorageFolders($trashFolder, $incomingFolder, $trashDays) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SweepCompleted = TRUE;
  $EntriesRemoved = 0;
  $entryNames = $trashRecord = array();
  $entryName = $entryPath = $authorsFolder = '';
  $recordWasRead = $treeWasRemoved = $removalIsJudged = FALSE;
  $deletedTime = 0;
  if ((string)$trashFolder !== '') $authorsFolder = dirname((string)$trashFolder).DIRECTORY_SEPARATOR.'Authors';
  if ($authorsFolder !== '' && (!is_dir($authorsFolder) or is_link($authorsFolder))) $authorsFolder = '';
  if ((int)$trashDays > 0 && (string)$trashFolder !== '' && is_dir($trashFolder) && !is_link($trashFolder)) $entryNames = @scandir($trashFolder);
  if (is_array($entryNames)) foreach ($entryNames as $entryName) {
    if (!trashIdIsUsable($entryName)) continue;
    redeclare($entryPath, $trashFolder.DIRECTORY_SEPARATOR.$entryName);
    list ($recordWasRead, $trashRecord) = readTrashRecord($entryPath);
    redeclare($deletedTime, $recordWasRead ? (int)$trashRecord['Deleted'] : (int)@filemtime($entryPath));
    if ($deletedTime + (int)$trashDays * 86400 > time()) continue;
    list ($treeWasRemoved, $removalIsJudged) = takeAwayStorageTree($entryPath, $authorsFolder);
    if ($treeWasRemoved) $EntriesRemoved++;
    else $SweepCompleted = FALSE; }
  redeclare($entryNames, ((string)$incomingFolder !== '' && is_dir($incomingFolder) && !is_link($incomingFolder)) ? @scandir($incomingFolder) : array());
  if (is_array($entryNames)) foreach ($entryNames as $entryName) {
    if ($entryName === '.' or $entryName === '..') continue;
    redeclare($entryPath, $incomingFolder.DIRECTORY_SEPARATOR.$entryName);
    if (storageEntryIsEncrypting($entryName) && is_dir($entryPath) && !is_link($entryPath)) continue;
    if ((int)@filemtime($entryPath) + 86400 > time()) continue;
    list ($treeWasRemoved, $removalIsJudged) = takeAwayStorageTree($entryPath, $authorsFolder);
    if ($treeWasRemoved) $EntriesRemoved++;
    else $SweepCompleted = FALSE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryNames, $trashRecord, $entryName, $entryPath, $authorsFolder, $recordWasRead, $treeWasRemoved, $removalIsJudged, $deletedTime, $trashFolder, $incomingFolder, $trashDays);
  return array($SweepCompleted, $EntriesRemoved); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe the space of every library a sweep reaches, from v5.1.0.
// / Accepts the settings. Returns the spaces, each as storageSpace() describes one, for an account that may write it & empty its trash.
// / A personal library holds one space for each account folder in it, & a shared library one space at its top. Nothing is made, so a
// / space is described whether its folders are there or not, & each use of one looks first.
function sweptStorageSpaces($storageSettings) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SweptSpaces = array();
  $libraryRecord = $spaceNames = array();
  $libraryName = $spaceName = $systemFolder = $spaceFolder = '';
  foreach ($storageSettings['Libraries'] as $libraryName => $libraryRecord) {
    if (!is_dir($libraryRecord['Root']) or is_link($libraryRecord['Root'])) continue;
    redeclare($systemFolder, $libraryRecord['Root'].DIRECTORY_SEPARATOR.storageKeptName());
    if ($libraryRecord['Kind'] === 'shared') $SweptSpaces[] = array('Library' => (string)$libraryName, 'Kind' => 'shared', 'Tree' => (string)$libraryRecord['Root'],
      'Trash' => $systemFolder.DIRECTORY_SEPARATOR.'Trash', 'Incoming' => $systemFolder.DIRECTORY_SEPARATOR.'Incoming', 'Authors' => $systemFolder.DIRECTORY_SEPARATOR.'Authors',
      'Account' => '', 'MayWrite' => TRUE, 'MayPurge' => TRUE);
    else {
      redeclare($spaceNames, @scandir($libraryRecord['Root']));
      if (is_array($spaceNames)) foreach ($spaceNames as $spaceName) if (preg_match('/^[a-f0-9]{18}$/D', (string)$spaceName) === 1) {
        redeclare($spaceFolder, $libraryRecord['Root'].DIRECTORY_SEPARATOR.$spaceName);
        $SweptSpaces[] = array('Library' => (string)$libraryName, 'Kind' => 'personal', 'Tree' => $spaceFolder.DIRECTORY_SEPARATOR.'Files', 'Trash' => $spaceFolder.DIRECTORY_SEPARATOR.'Trash',
          'Incoming' => $spaceFolder.DIRECTORY_SEPARATOR.'Incoming', 'Authors' => '', 'Account' => (string)$spaceName, 'MayWrite' => TRUE, 'MayPurge' => TRUE); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryRecord, $spaceNames, $libraryName, $spaceName, $systemFolder, $spaceFolder, $storageSettings);
  return $SweptSpaces; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put back what runs of --storage --encrypt that stopped left in the spaces a sweep reaches, from v5.1.0.
// / Accepts the settings & the spaces. Returns how many files were put back & how many could not be, in that order.
// / From v5.1.0, whatever encrypts what a space holds takes that space's own lock first, which a page sealing its space with
// / its user's key does too, so where the sweep can take a space's lock without waiting nothing is working in it, & each folder left in it
// / is seen to at once, while the sweep holds the lock. Otherwise only a folder a day old is, which nothing still working could be using.
function recoverSweptStorage($storageSettings, $sweptSpaces) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FilesReturned = $FilesStuck = 0;
  $sweptSpace = $returnedPaths = $stuckPaths = array();
  $spaceIsIdle = $recoveryIsJudged = $lockWasReleased = FALSE;
  $foldersRecovered = 0;
  $lockHandle = NULL;
  foreach ((array)$sweptSpaces as $sweptSpace) {
    $lockHandle = lockStorageSpace($sweptSpace, FALSE);
    $spaceIsIdle = is_resource($lockHandle);
    list ($returnedPaths, $stuckPaths, $foldersRecovered, $recoveryIsJudged) = recoverEncryptingFolders($sweptSpace, $spaceIsIdle);
    $lockWasReleased = releaseStorageSpace($lockHandle);
    $lockHandle = NULL;
    $FilesReturned += count($returnedPaths);
    $FilesStuck += count($stuckPaths); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sweptSpace, $returnedPaths, $stuckPaths, $spaceIsIdle, $recoveryIsJudged, $lockWasReleased, $foldersRecovered, $lockHandle, $storageSettings, $sweptSpaces);
  return array($FilesReturned, $FilesStuck); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to sweep the trash & the incoming folder of every space in every library.
// / Accepts the settings. Returns whether nothing that was due was left & how many entries were taken away, in that order.
// / From v5.1.0, what a run of --storage --encrypt that stopped left in a space is put back first, & is never swept, so a file
// / it set aside is never lost. From v5.1.0 so is what a page sealing its space with its user's key left there. A file that could not be put back is error 53006, & is not something the sweep left, because it never
// / sweeps one.
function sweepStorage($storageSettings) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SweepCompleted = TRUE;
  $EntriesRemoved = 0;
  $sweptSpaces = $sweptSpace = array();
  $foldersWereSwept = FALSE;
  $entriesSwept = $filesReturned = $filesStuck = 0;
  $sweptSpaces = sweptStorageSpaces($storageSettings);
  list ($filesReturned, $filesStuck) = recoverSweptStorage($storageSettings, $sweptSpaces);
  foreach ($sweptSpaces as $sweptSpace) {
    list ($foldersWereSwept, $entriesSwept) = sweepStorageFolders($sweptSpace['Trash'], $sweptSpace['Incoming'], $storageSettings['TrashDays']);
    $EntriesRemoved += $entriesSwept;
    if (!$foldersWereSwept) $SweepCompleted = FALSE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sweptSpaces, $sweptSpace, $foldersWereSwept, $entriesSwept, $filesReturned, $filesStuck, $storageSettings);
  return array($SweepCompleted, $EntriesRemoved); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to sweep every library, where a sweep is due.
// / Accepts the fewest seconds since the last sweep, 0 for a sweep now. Returns whether a sweep ran & how many entries it took away,
// / in that order. The time of the last sweep is a file in Libraries, & a sweep holds a lock on it, so two requests never sweep at once.
// / Whether one is due is decided before the settings are read, so a request that does not sweep reads nothing.
// / Only the web server account sweeps, because the libraries are that account's. The Engine decides that before it calls this.
function sweepStorageIfDue($sweepInterval) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SweepRan = FALSE;
  $EntriesRemoved = 0;
  $storageSettings = array();
  $settingsAreWhole = $sweepCompleted = FALSE;
  $librariesFolder = $markerPath = '';
  $markerHandle = NULL;
  $librariesFolder = rtrim((string)applicationSetting('LibraryLocation', ''), DIRECTORY_SEPARATOR);
  $markerPath = $librariesFolder.DIRECTORY_SEPARATOR.'swept';
  clearstatcache(TRUE, $markerPath);
  if ($librariesFolder !== '' && is_dir($librariesFolder) && !is_link($librariesFolder) && !is_link($markerPath) && (!file_exists($markerPath) or (int)@filemtime($markerPath) + (int)$sweepInterval <= time())) $markerHandle = @fopen($markerPath, 'c');
  if (is_resource($markerHandle)) {
    if (flock($markerHandle, LOCK_EX | LOCK_NB)) {
      @touch($markerPath);
      list ($storageSettings, $settingsAreWhole) = storageSettings(TRUE);
      if ($settingsAreWhole) list ($sweepCompleted, $EntriesRemoved) = sweepStorage($storageSettings);
      $SweepRan = $settingsAreWhole;
      if ($settingsAreWhole && !$sweepCompleted) warningEntry('A sweep of the libraries did not finish, & what it left is swept next time.');
      else if ($EntriesRemoved > 0) logEntry('Swept '.$EntriesRemoved.' entry or entries from the trash & the unfinished uploads of every library.');
      flock($markerHandle, LOCK_UN); }
    fclose($markerHandle); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSettings, $settingsAreWhole, $sweepCompleted, $librariesFolder, $markerPath, $markerHandle, $sweepInterval);
  return array($SweepRan, $EntriesRemoved); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away an account's space in every personal library, once the account is gone.
// / Accepts the account's folder, its random identifier. Returns TRUE when no space of it is left.
// / The Engine's removeAccountLibraries() calls it as an administrator removes the account, beside the account's folder in Users.
// / A library that was taken off the list StorageLibraries names is not reached, & what an account kept there stays where it is.
function removeAccountStorage($accountFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StorageWasRemoved = TRUE;
  $storageSettings = $libraryRecord = array();
  $settingsAreWhole = $treeWasRemoved = $removalIsJudged = FALSE;
  $libraryName = '';
  $namesRemoved = 0;
  list ($storageSettings, $settingsAreWhole) = storageSettings(TRUE);
  if (preg_match('/^[a-f0-9]{18}$/D', (string)$accountFolder) !== 1) $StorageWasRemoved = FALSE;
  else foreach ($storageSettings['Libraries'] as $libraryName => $libraryRecord) {
    if ($libraryRecord['Kind'] !== 'personal') continue;
    list ($treeWasRemoved, $namesRemoved, $removalIsJudged) = removeStorageTree($libraryRecord['Root'].DIRECTORY_SEPARATOR.$accountFolder);
    if (!$treeWasRemoved) {
      $StorageWasRemoved = FALSE;
      warningEntry('The space of a removed account in the library '.$libraryName.' could not be taken away from '.$libraryRecord['Root'].'.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSettings, $libraryRecord, $settingsAreWhole, $treeWasRemoved, $removalIsJudged, $libraryName, $namesRemoved, $accountFolder);
  return $StorageWasRemoved; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find the names a folder of a space is kept under on the disk, from the top of the space down, from v5.1.0.
// / Accepts the space & the folder's names, as its user gave them. Returns whether the folder was found & the names on the disk, in that
// / order. Each is found as storageDiskName() finds it, without following a link, & the names are empty where it was not found.
function storageDiskPath($storageSpace, $pathNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderWasFound = FALSE;
  $DiskNames = array();
  $folderPath = $pathName = $folderKind = $folderDisk = $folderKey = '';
  // / The status is what lstat hands back, which is FALSE until the tree is found.
  $treeStatus = FALSE;
  $folderPath = (string)($storageSpace['Tree'] ?? '');
  if ($folderPath !== '') $treeStatus = @lstat($folderPath);
  $FolderWasFound = (is_array($treeStatus) && ((int)$treeStatus['mode'] & 0170000) === 0040000 && is_array($pathNames) && count($pathNames) <= 32);
  if ($FolderWasFound) foreach (array_values($pathNames) as $pathName) {
    if (storageNameIsKept($storageSpace, $DiskNames, (string)$pathName)) $folderKind = 'missing';
    else list ($folderKind, $folderDisk, $folderPath, $folderKey) = storageDiskName($storageSpace, $folderPath, (string)$pathName);
    if ($folderKind !== 'folder') {
      $FolderWasFound = FALSE;
      break; }
    $DiskNames[] = $folderDisk; }
  if (!$FolderWasFound) $DiskNames = array();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FolderWasFound & $DiskNames are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $folderPath, $pathName, $folderKind, $folderDisk, $folderKey, $treeStatus, $storageSpace, $pathNames);
  return array($FolderWasFound, $DiskNames); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open the names a folder of a space is kept under on the disk, from the top of the space down, from v5.1.0.
// / Accepts the space & the names on the disk. Returns whether the folder is there & the names its user sees, in that order.
// / Each name is opened under the IV of the folder it is in, as shownStorageName() opens one, & is a folder that is no link, so a
// / folder named by names on the disk alone is said to be there only where it is.
function shownStoragePath($storageSpace, $diskNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderIsThere = FALSE;
  $ShownNames = array();
  $folderPath = $diskName = $folderIv = $ivFinding = $shownName = $openedKeyId = $folderKind = $candidatePath = '';
  $ivWasRead = $nameIsSealed = FALSE;
  $ivChanged = 0;
  // / The status is what lstat hands back, which is FALSE until the tree is found.
  $treeStatus = FALSE;
  $folderPath = (string)($storageSpace['Tree'] ?? '');
  if ($folderPath !== '') $treeStatus = @lstat($folderPath);
  $FolderIsThere = (is_array($treeStatus) && ((int)$treeStatus['mode'] & 0170000) === 0040000 && is_array($diskNames) && count($diskNames) <= 32);
  if ($FolderIsThere) foreach (array_values($diskNames) as $diskName) {
    list ($ivWasRead, $folderIv, $ivFinding, $ivChanged) = readStorageFolderIv($folderPath);
    list ($shownName, $nameIsSealed, $openedKeyId) = shownStorageName($storageSpace, $folderIv, (string)$diskName);
    list ($folderKind, $candidatePath) = storageItemKind($folderPath, (string)$diskName);
    if ($folderKind !== 'folder' or !storageNameIsUsable((string)$diskName) or !storageNameIsUsable($shownName)) {
      $FolderIsThere = FALSE;
      break; }
    $ShownNames[] = $shownName;
    $folderPath = $candidatePath; }
  if (!$FolderIsThere) $ShownNames = array();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FolderIsThere & $ShownNames are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $folderPath, $diskName, $folderIv, $ivFinding, $shownName, $openedKeyId, $folderKind, $candidatePath, $ivWasRead, $nameIsSealed, $ivChanged, $treeStatus, $storageSpace, $diskNames);
  return array($FolderIsThere, $ShownNames); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the kinds of file a rule that organizes files may match, & the extensions of each, from v5.1.0.
// / Accepts nothing. Returns the kinds, each with its extensions, lowest case & without a dot. A rule may name extensions of its own too.
function storageRuleKinds() {
  // / Set variables.
  $RuleKinds = array();
  $RuleKinds = array(
    'images' => array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tif', 'tiff', 'svg', 'heic', 'heif', 'avif', 'ico', 'raw', 'dng', 'cr2', 'cr3', 'nef', 'arw', 'orf', 'rw2'),
    'documents' => array('pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'md', 'tex', 'xls', 'xlsx', 'ods', 'csv', 'tsv', 'ppt', 'pptx', 'odp', 'epub', 'mobi', 'pages', 'numbers', 'key'),
    'audio' => array('mp3', 'wav', 'flac', 'ogg', 'oga', 'opus', 'm4a', 'aac', 'wma', 'aif', 'aiff', 'mid', 'midi', 'alac'),
    'video' => array('mp4', 'm4v', 'mkv', 'mov', 'avi', 'webm', 'wmv', 'flv', 'mpg', 'mpeg', '3gp', 'ogv', 'ts', 'mts', 'm2ts'),
    'archives' => array('zip', '7z', 'rar', 'tar', 'gz', 'tgz', 'bz2', 'tbz2', 'xz', 'txz', 'zst', 'lz', 'iso', 'dmg', 'cab'));
  return $RuleKinds; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the file a signed in account's rules for organizing files are kept in, from v5.1.0.
// / Accepts the settings & the account. Returns the path, which is Organize in the account's own folder in Users, or an empty string
// / where there is none. It is the account's own, so it is taken away with the account.
function storageRulesPath($storageSettings, $storageAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RulesPath = '';
  $accountFolder = '';
  $accountFolder = (string)($storageAccount['Folder'] ?? '');
  if ((string)($storageSettings['UserLoc'] ?? '') !== '' && preg_match('/^[a-f0-9]{18}$/D', $accountFolder) === 1) $RulesPath = (string)$storageSettings['UserLoc'].DIRECTORY_SEPARATOR.$accountFolder.DIRECTORY_SEPARATOR.'Organize';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RulesPath is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $accountFolder, $storageSettings, $storageAccount);
  return $RulesPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether one rule for organizing files is whole, from v5.1.0.
// / Accepts the rule. Returns TRUE where it names a Kind storageRuleKinds() names, or extensions, with up to 16 Extensions of 1 to 16
// / lowest case letters & digits, a Library whose name may be used & a Folder of up to 32 names a request could name.
function storageRuleIsWhole($storageRule) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RuleIsWhole = FALSE;
  $ruleExtension = $folderName = '';
  $RuleIsWhole = (is_array($storageRule) && isset($storageRule['Kind'], $storageRule['Extensions'], $storageRule['Library'], $storageRule['Folder']) && is_string($storageRule['Kind'])
    && (array_key_exists($storageRule['Kind'], storageRuleKinds()) or $storageRule['Kind'] === 'extensions') && is_array($storageRule['Extensions']) && count($storageRule['Extensions']) <= 16
    && ($storageRule['Kind'] !== 'extensions' or count($storageRule['Extensions']) > 0) && libraryNameIsUsable($storageRule['Library']) && is_array($storageRule['Folder']) && count($storageRule['Folder']) <= 32);
  if ($RuleIsWhole) foreach ($storageRule['Extensions'] as $ruleExtension) if (!is_string($ruleExtension) or preg_match('/^[a-z0-9]{1,16}$/D', $ruleExtension) !== 1) $RuleIsWhole = FALSE;
  if ($RuleIsWhole) foreach ($storageRule['Folder'] as $folderName) if (!storageNameIsUsable($folderName)) $RuleIsWhole = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RuleIsWhole is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $ruleExtension, $folderName, $storageRule);
  return $RuleIsWhole; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a signed in account's rules for organizing files, from v5.1.0.
// / Accepts the settings & the account. Returns whether they were read, the rules, in the order they are tried, & whether an upload is
// / organized by them as it is kept, in that order.
// / An account that has none keeps no file, which is read as no rules. A file that is not whole, holds a rule that is not, or is a link,
// / is not read, so nothing is ever put where a damaged rule says. A rule's Folder is the names its folder is kept under on the disk, as
// / storageDiskPath() finds them, so a name a library keeps sealed is never written anywhere else unsealed.
function readStorageRules($storageSettings, $storageAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RulesWereRead = $SmartUpload = FALSE;
  $StorageRules = array();
  $rulesPath = $rulesText = $readNotice = '';
  $textWasRead = $rulesAreWhole = FALSE;
  $rulesRecord = NULL;
  $storageRule = array();
  $rulesPath = storageRulesPath($storageSettings, $storageAccount);
  if ($rulesPath !== '') clearstatcache(TRUE, $rulesPath);
  if ($rulesPath !== '' && !file_exists($rulesPath) && !is_link($rulesPath)) $RulesWereRead = TRUE;
  else if ($rulesPath !== '') list ($textWasRead, $rulesText, $readNotice) = readFileWithoutFollowing($rulesPath, 65536);
  if ($textWasRead) $rulesRecord = json_decode((string)$rulesText, TRUE, 6);
  if (is_array($rulesRecord) && array_keys($rulesRecord) === array('Rules', 'SmartUpload') && is_array($rulesRecord['Rules']) && count($rulesRecord['Rules']) <= 32 && is_bool($rulesRecord['SmartUpload'])) {
    $rulesAreWhole = TRUE;
    foreach ($rulesRecord['Rules'] as $storageRule) if (!storageRuleIsWhole($storageRule)) $rulesAreWhole = FALSE; }
  if ($rulesAreWhole) list ($RulesWereRead, $StorageRules, $SmartUpload) = array(TRUE, array_values($rulesRecord['Rules']), $rulesRecord['SmartUpload']);
  else if ($textWasRead) warningEntry('The rules '.printableText((string)($storageAccount['Username'] ?? ''), TRUE).' organizes files by, at '.printableText($rulesPath, TRUE).', cannot be read, so none were used. Saving a rule in Settings writes them again.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RulesWereRead, $StorageRules & $SmartUpload are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $rulesPath, $rulesText, $readNotice, $textWasRead, $rulesAreWhole, $rulesRecord, $storageRule, $storageSettings, $storageAccount);
  return array($RulesWereRead, $StorageRules, $SmartUpload); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a signed in account's rules for organizing files, from v5.1.0.
// / Accepts the settings, the account, the rules & whether an upload is organized by them. Returns TRUE where they were written.
// / They are written whole by writeStorageRecord(), in the account's own folder, which is made where it is missing, & only where every
// / rule is whole, so a rule that is not is never kept.
function writeStorageRules($storageSettings, $storageAccount, $storageRules, $smartUpload) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RulesWereWritten = FALSE;
  $rulesPath = $rulesText = '';
  $rulesAreWhole = $folderIsReady = FALSE;
  $storageRule = array();
  $rulesPath = storageRulesPath($storageSettings, $storageAccount);
  $rulesAreWhole = (is_array($storageRules) && count($storageRules) <= 32 && is_bool($smartUpload));
  if ($rulesAreWhole) foreach ($storageRules as $storageRule) if (!storageRuleIsWhole($storageRule)) $rulesAreWhole = FALSE;
  if ($rulesAreWhole) $rulesText = (string)json_encode(array('Rules' => array_values($storageRules), 'SmartUpload' => $smartUpload), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  if ($rulesPath !== '' && $rulesText !== '' && !is_link($rulesPath)) $folderIsReady = makeStorageFolder(dirname($rulesPath));
  if ($folderIsReady) $RulesWereWritten = writeStorageRecord($rulesPath, $rulesText, TRUE);
  if ($rulesText !== '' && !$RulesWereWritten) warningEntry('The rules '.printableText((string)($storageAccount['Username'] ?? ''), TRUE).' organizes files by could not be written to '.printableText($rulesPath, TRUE).'. The web server account must be able to write '.printableText(dirname($rulesPath), TRUE).'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RulesWereWritten is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $rulesPath, $rulesText, $rulesAreWhole, $folderIsReady, $storageRule, $storageSettings, $storageAccount, $storageRules, $smartUpload);
  return $RulesWereWritten; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find the first rule that organizes a file, from v5.1.0.
// / Accepts the rules & the file's name. Returns the rule's place in the list, from 0, or -1 where none does.
// / A rule matches a file whose extension, what follows the last dot in its name, lowest case, is one its kind or its Extensions name.
// / A name with no dot, or that ends with one, has no extension, & no rule matches it.
function storageRuleFor($storageRules, $fileName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RuleIndex = -1;
  $fileExtension = $ruleIndex = '';
  $dotPosition = 0;
  $ruleKinds = $storageRule = array();
  $ruleKinds = storageRuleKinds();
  $dotPosition = (int)strrpos((string)$fileName, '.');
  if ($dotPosition > 0) $fileExtension = strtolower((string)substr((string)$fileName, $dotPosition + 1));
  if ($fileExtension !== '' && is_array($storageRules)) foreach ($storageRules as $ruleIndex => $storageRule) {
    if (!is_array($storageRule)) continue;
    if ((isset($ruleKinds[(string)($storageRule['Kind'] ?? '')]) && in_array($fileExtension, $ruleKinds[(string)$storageRule['Kind']], TRUE))
      or ((string)($storageRule['Kind'] ?? '') === 'extensions' && in_array($fileExtension, (array)($storageRule['Extensions'] ?? array()), TRUE))) {
      $RuleIndex = (int)$ruleIndex;
      break; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RuleIndex is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $fileExtension, $ruleIndex, $dotPosition, $ruleKinds, $storageRule, $storageRules, $fileName);
  return $RuleIndex; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe a signed in account's rules for organizing files, for a page, from v5.1.0.
// / Accepts the settings, the account & the rules. Returns each rule with its Kind, its Extensions, its Library, its Folder, as the names
// / its user sees joined by slashes, & whether it is Usable, which a rule whose library is gone, or whose folder is not there, is not.
// / Each library's space is found once, with the keys that open its names, as storageSpace() finds it, & they are shredded before it hands
// / back.
function shownStorageRules($storageSettings, $storageAccount, $storageRules) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ShownRules = array();
  $ruleSpaces = $storageRule = $ruleSpace = $shownNames = array();
  $libraryName = $spaceFinding = '';
  $spaceIsReady = $namesAreJudged = $folderIsThere = FALSE;
  if (is_array($storageRules)) foreach ($storageRules as $storageRule) {
    redeclare($libraryName, (string)($storageRule['Library'] ?? ''));
    if (!isset($ruleSpaces[$libraryName])) {
      list ($spaceIsReady, $ruleSpace, $spaceFinding) = storageSpace($storageSettings, $libraryName, $storageAccount);
      $ruleSpaces[$libraryName] = $spaceIsReady ? $ruleSpace : array(); }
    list ($folderIsThere, $shownNames) = (count($ruleSpaces[$libraryName]) > 0) ? shownStoragePath($ruleSpaces[$libraryName], (array)$storageRule['Folder']) : array(FALSE, array());
    $ShownRules[] = array('Kind' => (string)$storageRule['Kind'], 'Extensions' => array_values((array)$storageRule['Extensions']), 'Library' => $libraryName, 'Folder' => implode('/', $shownNames),
      'Usable' => $folderIsThere); }
  foreach ($ruleSpaces as $libraryName => $ruleSpace) shredStorageNames($ruleSpaces[$libraryName]);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ShownRules is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $ruleSpaces, $storageRule, $ruleSpace, $shownNames, $libraryName, $spaceFinding, $spaceIsReady, $namesAreJudged, $folderIsThere, $storageSettings, $storageAccount, $storageRules);
  return $ShownRules; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to answer a page asking to see or to change a signed in account's rules for organizing files, from v5.1.0.
// / Accepts the settings, the action, the account & what the page sent, as storageInput() read it: the rule's Kind, its Extensions, its
// / Library & its Folder, the place of a rule & whether to organize uploads. Returns the reply, which names the outcome, & the rules as
// / shownStorageRules() describes them, the kinds a rule may match & whether uploads are organized, where they could be read.
// / rules lists them. rule-add adds one, last, whose folder must be one the account can open, as its names on the disk, & is refused as
// / missing where it is not, or library-unknown, & rules-full where 32 are kept. rule-remove takes one away, & smart-upload turns organizing
// / uploads on or off. Rules that cannot be read are unavailable, & are never written over.
// / Returns a sanity check, because it is longer than 35 lines. A reply always names an outcome.
function answerStorageRules($storageSettings, $storageAction, $storageAccount, $ruleInput) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StorageReply = array('Outcome' => 'unavailable');
  $ReplyIsJudged = FALSE;
  $rulesWereRead = $smartUpload = $spaceIsReady = $namesAreJudged = $folderWasFound = $rulesWereWritten = FALSE;
  $storageRules = $ruleSpace = $diskNames = array();
  $spaceFinding = '';
  $ruleIndex = 0;
  list ($rulesWereRead, $storageRules, $smartUpload) = readStorageRules($storageSettings, $storageAccount);
  if (!$rulesWereRead) $StorageReply = array('Outcome' => 'unavailable');
  else if ($storageAction === 'rule-add' && empty($ruleInput['KindIsUsable'])) $StorageReply = array('Outcome' => 'rule-invalid');
  else if ($storageAction === 'rule-add' && count($storageRules) >= 32) $StorageReply = array('Outcome' => 'rules-full');
  else if ($storageAction === 'rule-add') {
    list ($spaceIsReady, $ruleSpace, $spaceFinding) = storageSpace($storageSettings, (string)$ruleInput['Library'], $storageAccount);
    if ($spaceIsReady) list ($folderWasFound, $diskNames) = storageDiskPath($ruleSpace, (array)$ruleInput['Folder']);
    shredStorageNames($ruleSpace);
    if (!$spaceIsReady) $StorageReply = array('Outcome' => $spaceFinding);
    else if (!$folderWasFound) $StorageReply = array('Outcome' => 'missing');
    else {
      $storageRules[] = array('Kind' => (string)$ruleInput['Kind'], 'Extensions' => ((string)$ruleInput['Kind'] === 'extensions') ? (array)$ruleInput['Extensions'] : array(), 'Library' => (string)$ruleInput['Library'],
        'Folder' => $diskNames);
      $rulesWereWritten = writeStorageRules($storageSettings, $storageAccount, $storageRules, $smartUpload);
      $StorageReply = array('Outcome' => ($rulesWereWritten ? 'rule-added' : 'unavailable')); } }
  else if ($storageAction === 'rule-remove') {
    $ruleIndex = (int)($ruleInput['Index'] ?? -1);
    if (empty($ruleInput['IndexIsUsable']) or !isset($storageRules[$ruleIndex])) $StorageReply = array('Outcome' => 'missing');
    else {
      array_splice($storageRules, $ruleIndex, 1);
      $rulesWereWritten = writeStorageRules($storageSettings, $storageAccount, $storageRules, $smartUpload);
      $StorageReply = array('Outcome' => ($rulesWereWritten ? 'rule-removed' : 'unavailable')); } }
  else if ($storageAction === 'smart-upload') {
    if (empty($ruleInput['SmartIsUsable'])) $StorageReply = array('Outcome' => 'action-invalid');
    else {
      $rulesWereWritten = writeStorageRules($storageSettings, $storageAccount, $storageRules, ($ruleInput['Smart'] === TRUE));
      $StorageReply = array('Outcome' => ($rulesWereWritten ? 'smart-upload-set' : 'unavailable')); } }
  else $StorageReply = array('Outcome' => 'rules');
  // / Every answer but one that could not read them carries the rules as they are now, so the page draws them again.
  if ($rulesWereRead) list ($rulesWereRead, $storageRules, $smartUpload) = readStorageRules($storageSettings, $storageAccount);
  if ($rulesWereRead) list ($StorageReply['Rules'], $StorageReply['Kinds'], $StorageReply['SmartUpload']) = array(shownStorageRules($storageSettings, $storageAccount, $storageRules), array_keys(storageRuleKinds()), $smartUpload);
  $ReplyIsJudged = (isset($StorageReply['Outcome']) && is_string($StorageReply['Outcome']) && $StorageReply['Outcome'] !== '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $StorageReply & $ReplyIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $rulesWereRead, $smartUpload, $spaceIsReady, $namesAreJudged, $folderWasFound, $rulesWereWritten, $storageRules, $ruleSpace, $diskNames, $spaceFinding, $ruleIndex, $storageSettings,
    $storageAction, $storageAccount, $ruleInput);
  return array($StorageReply, $ReplyIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put one file where a signed in account's rules say it goes, from v5.1.0.
// / Accepts the settings, the account, the space it is in, which carries the key a name is sealed with, its folder's names & its name.
// / Returns what happened, the library & the folder it went to, joined by slashes, in that order.
// / The first rule that matches it, as storageRuleFor() finds it, says where it goes. It is moved there where that is in its own library,
// / as moveStorageItem() moves it, & copied there & then moved to the trash of its own where it is not, as copyStorageItem() &
// / trashStorageItem() do, so nothing is ever lost if the copy cannot be made, & a name taken there is kept beside it with a number.
// / organized means it went where its rule says, & placed that it was there already. no-rule means no rule matches it, & rule-missing
// / that the folder its rule names is gone. A folder is never organized, & is answered no-rule.
// / Returns a sanity check, because it is longer than 35 lines. A library is named exactly where the file went.
function organizeStorageItem($storageSettings, $storageAccount, $storageSpace, $pathNames, $itemName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $OrganizeOutcome = 'unavailable';
  $OrganizedLibrary = $OrganizedFolder = '';
  $OrganizeIsJudged = FALSE;
  $rulesWereRead = $smartUpload = $spaceIsReady = $namesAreJudged = $folderIsThere = $copyIsJudged = $trashIsJudged = FALSE;
  $storageRules = $storageRule = $ruleSpace = $shownNames = array();
  $itemKind = $folderPath = $itemFinding = $itemDisk = $itemKey = $spaceFinding = $moveOutcome = $copyOutcome = $copiedName = $trashOutcome = '';
  $ruleIndex = -1;
  list ($rulesWereRead, $storageRules, $smartUpload) = readStorageRules($storageSettings, $storageAccount);
  list ($itemKind, $folderPath, $itemFinding, $itemDisk, $itemKey) = findStorageItem($storageSpace, $pathNames, $itemName);
  if ($rulesWereRead && $itemFinding === '' && $itemKind === 'file') $ruleIndex = storageRuleFor($storageRules, $itemName);
  if ($ruleIndex >= 0) {
    $storageRule = $storageRules[$ruleIndex];
    list ($spaceIsReady, $ruleSpace, $spaceFinding) = storageSpace($storageSettings, (string)$storageRule['Library'], $storageAccount);
    if ($spaceIsReady) list ($folderIsThere, $shownNames) = shownStoragePath($ruleSpace, (array)$storageRule['Folder']); }
  if (!$rulesWereRead) $OrganizeOutcome = 'unavailable';
  else if ($itemFinding !== '') $OrganizeOutcome = $itemFinding;
  else if ($ruleIndex < 0) $OrganizeOutcome = 'no-rule';
  else if (!$spaceIsReady) $OrganizeOutcome = $spaceFinding;
  else if (!$folderIsThere) $OrganizeOutcome = 'rule-missing';
  else if ((string)$storageRule['Library'] === (string)($storageSpace['Library'] ?? '') && array_values((array)$pathNames) === $shownNames) $OrganizeOutcome = 'placed';
  else if ((string)$storageRule['Library'] === (string)($storageSpace['Library'] ?? '')) {
    $moveOutcome = moveStorageItem($storageSpace, $pathNames, $itemName, $shownNames);
    $OrganizeOutcome = ($moveOutcome === 'moved') ? 'organized' : $moveOutcome; }
  else {
    list ($copyOutcome, $copiedName, $copyIsJudged) = copyStorageItem($storageSettings, $storageAccount, $storageSpace, $pathNames, $itemName, $ruleSpace, $shownNames, 'keep');
    if ($copyOutcome === 'copied' && $copyIsJudged) list ($trashOutcome, $trashIsJudged) = trashStorageItem($storageSpace, $pathNames, $itemName);
    if ($copyOutcome !== 'copied' or !$copyIsJudged) $OrganizeOutcome = $copyOutcome;
    else $OrganizeOutcome = 'organized';
    if ($OrganizeOutcome === 'organized' && ($trashOutcome !== 'trashed' or !$trashIsJudged)) warningEntry('A file organized into the library '.printableText((string)$storageRule['Library'], TRUE).' was copied there, & could not be moved to the trash of the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).', so it is in both.'); }
  if ($OrganizeOutcome === 'organized' or $OrganizeOutcome === 'placed') list ($OrganizedLibrary, $OrganizedFolder) = array((string)$storageRule['Library'], implode('/', $shownNames));
  shredStorageNames($ruleSpace);
  $OrganizeIsJudged = (($OrganizedLibrary !== '') === ($OrganizeOutcome === 'organized' or $OrganizeOutcome === 'placed'));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $OrganizeOutcome, $OrganizedLibrary, $OrganizedFolder & $OrganizeIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $rulesWereRead, $smartUpload, $spaceIsReady, $namesAreJudged, $folderIsThere, $copyIsJudged, $trashIsJudged, $storageRules, $storageRule, $ruleSpace, $shownNames, $itemKind, $folderPath,
    $itemFinding, $itemDisk, $itemKey, $spaceFinding, $moveOutcome, $copyOutcome, $copiedName, $trashOutcome, $ruleIndex, $storageSettings, $storageAccount, $storageSpace, $pathNames, $itemName);
  return array($OrganizeOutcome, $OrganizedLibrary, $OrganizedFolder, $OrganizeIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep the files a page uploaded where a signed in account's rules say each goes, from v5.1.0.
// / Accepts the settings, the account, the space the page uploaded to, its folder's names, the uploads & what to do where a name is taken.
// / Returns what happened, the names each file was kept under & the reason each other was not, in that order, as storeUploadedFiles()
// / returns them, & each name kept carries the Library & the Folder it went to as well.
// / A file the first rule that matches it, as storageRuleFor() finds it, says goes elsewhere is kept there, & every other where the page
// / uploaded it, each group as storeUploadedFiles() keeps one, measured against the quota & the reserve of where it goes. A file whose
// / rule names a library or a folder that is not there is kept where the page uploaded it, as no rule matched it.
// / Returns a sanity check, because it is longer than 35 lines. Every file is either kept or refused.
function storeOrganizedUploads($storageSettings, $storageAccount, $storageSpace, $pathNames, $uploadedFiles, $whenTaken) {
  // / Set variables.
  global $EnableMemoryProtection;
  $UploadOutcome = 'unavailable';
  $StoredNames = $RefusedNames = array();
  $UploadsAreJudged = FALSE;
  $rulesWereRead = $smartUpload = $spaceIsReady = $namesAreJudged = $folderIsThere = FALSE;
  $storageRules = $uploadGroups = $uploadedFile = $uploadGroup = $groupSpace = $shownNames = $groupStored = $groupRefused = $storedName = $ruleSpaces = $ruleFolders = array();
  $groupKey = $spaceFinding = $groupOutcome = $libraryName = '';
  $ruleIndex = -1;
  $uploadCount = 0;
  list ($rulesWereRead, $storageRules, $smartUpload) = readStorageRules($storageSettings, $storageAccount);
  $uploadCount = is_array($uploadedFiles) ? count($uploadedFiles) : 0;
  if (is_array($uploadedFiles)) foreach ($uploadedFiles as $uploadedFile) {
    redeclare($ruleIndex, $rulesWereRead ? storageRuleFor($storageRules, (string)($uploadedFile['Name'] ?? '')) : -1);
    redeclare($groupKey, ($ruleIndex >= 0) ? 'rule-'.$ruleIndex : 'here');
    if ($ruleIndex >= 0 && !isset($ruleSpaces[$groupKey])) {
      list ($spaceIsReady, $groupSpace, $spaceFinding) = storageSpace($storageSettings, (string)$storageRules[$ruleIndex]['Library'], $storageAccount);
      list ($folderIsThere, $shownNames) = $spaceIsReady ? shownStoragePath($groupSpace, (array)$storageRules[$ruleIndex]['Folder']) : array(FALSE, array());
      $ruleSpaces[$groupKey] = ($spaceIsReady && $folderIsThere) ? $groupSpace : array();
      $ruleFolders[$groupKey] = $shownNames;
      if (!$spaceIsReady or !$folderIsThere) shredStorageNames($groupSpace); }
    // / A rule whose library or folder is not there is passed over, & the file is kept where it was uploaded.
    if ($ruleIndex >= 0 && count($ruleSpaces[$groupKey]) === 0) redeclare($groupKey, 'here');
    $uploadGroups[$groupKey][] = $uploadedFile; }
  foreach ($uploadGroups as $groupKey => $uploadGroup) {
    if ($groupKey === 'here') list ($groupOutcome, $groupStored, $groupRefused) = storeUploadedFiles($storageSettings, $storageSpace, $storageAccount, $pathNames, $uploadGroup, $whenTaken);
    else list ($groupOutcome, $groupStored, $groupRefused) = storeUploadedFiles($storageSettings, $ruleSpaces[$groupKey], $storageAccount, $ruleFolders[$groupKey], $uploadGroup, $whenTaken);
    foreach ($groupStored as $storedName) $StoredNames[] = array_merge($storedName, array('Library' => (string)(($groupKey === 'here') ? ($storageSpace['Library'] ?? '') : ($ruleSpaces[$groupKey]['Library'] ?? '')),
      'Folder' => implode('/', ($groupKey === 'here') ? (array)$pathNames : $ruleFolders[$groupKey])));
    // / A group refused whole names its outcome once for each of its files, so every file is accounted for.
    if (count($groupStored) === 0 && count($groupRefused) === 0) foreach ($uploadGroup as $uploadedFile) $RefusedNames[] = array('Name' => printableText((string)($uploadedFile['Name'] ?? ''), TRUE), 'Outcome' => $groupOutcome);
    else $RefusedNames = array_merge($RefusedNames, $groupRefused); }
  foreach ($ruleSpaces as $groupKey => $groupSpace) shredStorageNames($ruleSpaces[$groupKey]);
  if (count($StoredNames) > 0 && count($RefusedNames) === 0) $UploadOutcome = 'uploaded';
  else if (count($StoredNames) > 0) $UploadOutcome = 'partly-uploaded';
  else if (count($RefusedNames) > 0) $UploadOutcome = (string)$RefusedNames[0]['Outcome'];
  else if ($uploadCount === 0) $UploadOutcome = 'upload-failed';
  $UploadsAreJudged = (count($StoredNames) + count($RefusedNames) === $uploadCount);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $UploadOutcome, $StoredNames, $RefusedNames & $UploadsAreJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $rulesWereRead, $smartUpload, $spaceIsReady, $namesAreJudged, $folderIsThere, $storageRules, $uploadGroups, $uploadedFile, $uploadGroup, $groupSpace, $shownNames, $groupStored,
    $groupRefused, $storedName, $ruleSpaces, $ruleFolders, $groupKey, $spaceFinding, $groupOutcome, $libraryName, $ruleIndex, $uploadCount, $storageSettings, $storageAccount, $storageSpace, $pathNames, $uploadedFiles, $whenTaken);
  return array($UploadOutcome, $StoredNames, $RefusedNames, $UploadsAreJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a name its user sees holds some text, ignoring case, from v5.1.0.
// / Accepts the name & the text. Returns TRUE where it does. Case is folded with mbstring where PHP has it, & only for ASCII otherwise.
function storageNameHolds($shownName, $searchText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameHolds = FALSE;
  if (is_string($shownName) && is_string($searchText) && $searchText !== '') $NameHolds = function_exists('mb_stripos') ? (mb_stripos($shownName, $searchText, 0, 'UTF-8') !== FALSE) : (stripos($shownName, $searchText) !== FALSE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NameHolds is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $shownName, $searchText);
  return $NameHolds; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find the files & folders of a space whose names hold some text, from v5.1.0.
// / Accepts the space & the text. Returns whether the space was searched, what was found & whether there may be more than was found, in
// / that order. Each is a file or a folder with its Name, the Folder it is in, its names joined by slashes, its Size & when it was last
// / Modified, as listStorageFolder() lists one, & a name holds the text as storageNameHolds() says, as its user sees it.
// / Folders nearer the top are searched first, & at most 100 are found, among at most 20,000 names, for at most two seconds, so a space
// / of any size answers at once. A link is never followed, a folder on another disk is passed over, & neither the trash nor a name no
// / request could name is ever searched. A sealed name nothing here opens is never found, because nothing could say what it holds.
// / Returns a sanity check, because it is longer than 35 lines. No more are found than the limit.
function searchStorageSpace($storageSpace, $searchText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SpaceWasSearched = $MoreMayBeFound = $SearchIsJudged = FALSE;
  $FoundEntries = array();
  $foldersToSearch = $searchFolder = $folderNames = $knownKeyIds = $spaceKeyIds = array();
  // / Each status is what lstat hands back, which is FALSE until a name or the tree is found.
  $treeStatus = $entryStatus = FALSE;
  $entryName = $folderIv = $ivFinding = $shownName = $openedKeyId = $entryKind = $entryPath = $entryKeyId = $unreadRecord = '';
  $namesLookedAt = $ivChanged = $entryLength = 0;
  $ivWasRead = $nameIsSealed = $keyIdsWereRead = FALSE;
  $stopTime = 0.0;
  $stopTime = microtime(TRUE) + 2;
  $treeStatus = @lstat((string)($storageSpace['Tree'] ?? ''));
  if (is_string($searchText) && $searchText !== '' && is_array($treeStatus) && ((int)$treeStatus['mode'] & 0170000) === 0040000) {
    list ($keyIdsWereRead, $knownKeyIds, $spaceKeyIds, $unreadRecord) = storageKeyIds($storageSpace);
    $foldersToSearch = array(array('Path' => (string)$storageSpace['Tree'], 'Names' => array()));
    $SpaceWasSearched = TRUE; }
  while (count($foldersToSearch) > 0 && count($FoundEntries) < 100 && $namesLookedAt < 20000 && microtime(TRUE) < $stopTime) {
    redeclare($searchFolder, array_shift($foldersToSearch));
    redeclare($folderNames, @scandir($searchFolder['Path']));
    list ($ivWasRead, $folderIv, $ivFinding, $ivChanged) = readStorageFolderIv($searchFolder['Path']);
    if (is_array($folderNames)) foreach ($folderNames as $entryName) {
      if (count($FoundEntries) >= 100 or $namesLookedAt >= 20000) break;
      if ($entryName === '.' or $entryName === '..' or !storageNameIsUsable($entryName) or storageNameIsKept($storageSpace, $searchFolder['Names'], $entryName)) continue;
      $namesLookedAt++;
      list ($shownName, $nameIsSealed, $openedKeyId) = shownStorageName($storageSpace, $folderIv, $entryName);
      if (!storageNameIsUsable($shownName) or storageNameIsKept($storageSpace, $searchFolder['Names'], $shownName)) continue;
      list ($entryKind, $entryPath) = storageItemKind($searchFolder['Path'], $entryName);
      redeclare($entryStatus, ($entryKind === 'file' or $entryKind === 'folder') ? @lstat($entryPath) : FALSE);
      if (!is_array($entryStatus)) continue;
      if ($entryKind === 'folder' && (int)$entryStatus['dev'] === (int)$treeStatus['dev'] && !$nameIsSealed) $foldersToSearch[] = array('Path' => $entryPath, 'Names' => array_merge($searchFolder['Names'], array($shownName)));
      if ($nameIsSealed or !storageNameHolds($shownName, $searchText)) continue;
      list ($entryLength, $entryKeyId) = ($entryKind === 'file') ? describeStoredFile($entryPath, (int)$entryStatus['size'], $knownKeyIds) : array(0, '');
      $FoundEntries[] = array('Name' => (string)$shownName, 'Kind' => $entryKind, 'Folder' => implode('/', $searchFolder['Names']), 'Size' => $entryLength, 'Modified' => (int)$entryStatus['mtime']); } }
  $MoreMayBeFound = ($SpaceWasSearched && count($foldersToSearch) > 0);
  $SearchIsJudged = (count($FoundEntries) <= 100 && ($SpaceWasSearched or count($FoundEntries) === 0));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SpaceWasSearched, $FoundEntries, $MoreMayBeFound & $SearchIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $foldersToSearch, $searchFolder, $folderNames, $knownKeyIds, $spaceKeyIds, $treeStatus, $entryStatus, $entryName, $folderIv, $ivFinding, $shownName, $openedKeyId, $entryKind,
    $entryPath, $entryKeyId, $unreadRecord, $namesLookedAt, $ivChanged, $entryLength, $ivWasRead, $nameIsSealed, $keyIdsWereRead, $stopTime, $storageSpace, $searchText);
  return array($SpaceWasSearched, $FoundEntries, $MoreMayBeFound, $SearchIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read one of this core's own fields from a request.
// / Accepts the field's name & its kind. Returns the value & whether it is one this core may use, in that order.
// / An action, a library, a trash entry, what to do where a name is taken & a level, from v5.1.0, are sanitized, & refused
// / when sanitizing changed them, so a value is never quietly altered. A name & a folder are what a user wrote, which sanitize() would
// / change, so each is checked whole by storageNameIsUsable() instead, as the Authentication Core checks a password, & a folder is
// / handed back as the names it is made of. A folder that is not sent is the top of the tree. A field that is sent as anything but
// / text of up to 4096 bytes is never used.
// / From v5.1.0 a query is checked whole as a name is, once the spaces at either end are taken away, & is up to 128 bytes. A
// / rule's kind, a rule's place, on or off & extensions, joined by dashes, are sanitized, & extensions are handed back as a list of up
// / to 16, each 1 to 16 lowest case letters & digits.
// / From v5.1.7 the mode a write is kept in, new or over, is sanitized as an action is.
// / From v5.1.8 the version a write expects to replace is sanitized as an action is, & is 32 lowest case hexadecimal digits,
// / as storageFileVersion() gives one.
function storageInput($fieldName, $fieldKind) {
  // / Set variables.
  global $EnableMemoryProtection;
  $InputValue = '';
  $InputIsUsable = FALSE;
  $rawValue = $cleanValue = $trimmedValue = $ruleExtension = '';
  $valueWasCleaned = $pathIsUsable = $fieldIsMalformed = FALSE;
  $pathNames = $ruleExtensions = array();
  $storageActions = array('libraries', 'list', 'folder', 'upload', 'download', 'rename', 'move', 'copy', 'delete', 'trash', 'restore', 'purge', 'empty', 'convert', 'level', 'search', 'organize', 'rules', 'rule-add', 'rule-remove',
    'smart-upload', 'compress', 'write');
  if (isset($_POST[$fieldName]) && is_string($_POST[$fieldName]) && strlen($_POST[$fieldName]) <= 4096) $rawValue = (string)$_POST[$fieldName];
  else if (isset($_POST[$fieldName])) $fieldIsMalformed = TRUE;
  if ($fieldIsMalformed) $InputIsUsable = FALSE;
  else if ($fieldKind === 'folder') {
    list ($pathIsUsable, $pathNames) = storagePathNames($rawValue);
    if ($pathIsUsable) {
      $InputValue = $pathNames;
      $InputIsUsable = TRUE; } }
  else if ($fieldKind === 'name') {
    if (storageNameIsUsable($rawValue)) {
      $InputValue = $rawValue;
      $InputIsUsable = TRUE; } }
  else if ($fieldKind === 'query') {
    $trimmedValue = trim($rawValue, " \t");
    if (strlen($trimmedValue) <= 128 && storageNameIsUsable($trimmedValue)) list ($InputValue, $InputIsUsable) = array($trimmedValue, TRUE); }
  else if ($rawValue !== '') {
    list ($cleanValue, $valueWasCleaned) = sanitize($rawValue, TRUE);
    if ($valueWasCleaned && $cleanValue === $rawValue) {
      if ($fieldKind === 'action' && in_array($cleanValue, $storageActions, TRUE)) $InputIsUsable = TRUE;
      else if ($fieldKind === 'library' && libraryNameIsUsable($cleanValue)) $InputIsUsable = TRUE;
      else if ($fieldKind === 'trash-id' && trashIdIsUsable($cleanValue)) $InputIsUsable = TRUE;
      else if ($fieldKind === 'when-taken' && in_array($cleanValue, array('refuse', 'keep'), TRUE)) $InputIsUsable = TRUE;
      else if ($fieldKind === 'write-mode' && in_array($cleanValue, array('new', 'over'), TRUE)) $InputIsUsable = TRUE;
      else if ($fieldKind === 'version' && preg_match('/^[a-f0-9]{32}$/D', $cleanValue) === 1) $InputIsUsable = TRUE;
      else if ($fieldKind === 'level' && storageLevelRank($cleanValue) !== -1) $InputIsUsable = TRUE;
      else if ($fieldKind === 'rule-kind' && (array_key_exists($cleanValue, storageRuleKinds()) or $cleanValue === 'extensions')) $InputIsUsable = TRUE;
      else if ($fieldKind === 'index' && preg_match('/^(?:[0-9]|[12][0-9]|3[01])$/D', $cleanValue) === 1) $InputIsUsable = TRUE;
      else if ($fieldKind === 'switch' && in_array($cleanValue, array('on', 'off'), TRUE)) $InputIsUsable = TRUE;
      else if ($fieldKind === 'extensions' && preg_match('/^[a-z0-9]{1,16}(?:-[a-z0-9]{1,16}){0,15}$/D', $cleanValue) === 1) {
        foreach (explode('-', $cleanValue) as $ruleExtension) if (!in_array($ruleExtension, $ruleExtensions, TRUE)) $ruleExtensions[] = $ruleExtension;
        $InputIsUsable = TRUE; }
      if ($InputIsUsable) $InputValue = ($fieldKind === 'extensions') ? $ruleExtensions : $cleanValue; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $rawValue, $cleanValue, $trimmedValue, $ruleExtension, $valueWasCleaned, $pathIsUsable, $fieldIsMalformed, $pathNames, $ruleExtensions, $storageActions, $fieldName, $fieldKind);
  return array($InputValue, $InputIsUsable); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the files a page uploaded.
// / Accepts nothing. Returns each file as its Name, the Path PHP keeps it at until the request ends, its Error & its Bytes.
// / A page uploads them as StorageUpload, one or many, & at most 100 are read.
function storageUploads() {
  // / Set variables.
  global $EnableMemoryProtection;
  $UploadedFiles = array();
  $uploadField = array();
  $fileIndex = 0;
  if (isset($_FILES['StorageUpload']) && is_array($_FILES['StorageUpload'])) $uploadField = $_FILES['StorageUpload'];
  if (isset($uploadField['name']) && is_array($uploadField['name'])) foreach (array_keys($uploadField['name']) as $fileIndex) {
    if (count($UploadedFiles) >= 100) break;
    if (is_array($uploadField['name'][$fileIndex])) continue;
    $UploadedFiles[] = array('Name' => (string)($uploadField['name'][$fileIndex] ?? ''), 'Path' => (string)($uploadField['tmp_name'][$fileIndex] ?? ''),
      'Error' => (int)($uploadField['error'][$fileIndex] ?? UPLOAD_ERR_NO_FILE), 'Bytes' => (int)($uploadField['size'][$fileIndex] ?? 0)); }
  else if (isset($uploadField['name']) && is_string($uploadField['name'])) $UploadedFiles[] = array('Name' => (string)$uploadField['name'], 'Path' => (string)($uploadField['tmp_name'] ?? ''),
    'Error' => (int)($uploadField['error'] ?? UPLOAD_ERR_NO_FILE), 'Bytes' => (int)($uploadField['size'] ?? 0));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $uploadField, $fileIndex);
  return $UploadedFiles; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a size PHP's configuration writes, such as 5000M, in bytes.
// / Accepts the setting's name. Returns the bytes, or 0 where the setting says nothing a size can be read from or sets no limit.
function storageIniBytes($settingName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SettingBytes = 0;
  $settingText = '';
  $sizeMatches = array();
  $unitBytes = array('' => 1, 'k' => 1024, 'm' => 1048576, 'g' => 1073741824);
  $settingText = trim((string)ini_get((string)$settingName));
  if (preg_match('/^([0-9]{1,12})\s*([KMGkmg]?)$/D', $settingText, $sizeMatches) === 1) $SettingBytes = (int)$sizeMatches[1] * (int)$unitBytes[strtolower($sizeMatches[2])];
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $settingText, $sizeMatches, $unitBytes, $settingName);
  return $SettingBytes; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say how large a file a page may upload in one request.
// / Accepts nothing. Returns the bytes, or 0 where PHP sets no limit.
// / It is the smaller of upload_max_filesize & post_max_size, & a setting of 0 sets no limit of its own.
function storageUploadLimit() {
  // / Set variables.
  global $EnableMemoryProtection;
  $UploadLimit = 0;
  $fileLimit = $postLimit = 0;
  $fileLimit = storageIniBytes('upload_max_filesize');
  $postLimit = storageIniBytes('post_max_size');
  if ($fileLimit > 0 && $postLimit > 0) $UploadLimit = min($fileLimit, $postLimit);
  else $UploadLimit = max($fileLimit, $postLimit);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $fileLimit, $postLimit);
  return $UploadLimit; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the libraries a signed in account may open.
// / Accepts the settings & the account. Returns each library's Name, its Kind, whether the account may write it & empty its trash, & its
// / Level, none, install or user, from v5.1.0, so a page can say which keep their files encrypted & with whose key.
// / From v5.1.0 a personal library's Level is the one the account's own space is at, as storageSpaceLevel() reads it, & Levels
// / lists the levels its user may choose, lowest first, as storageLevelIsUsable() allows them, which is empty where fewer than two
// / are left, because one is no choice. Nothing is made.
// / From v5.1.7 each library says its Compression, off, on or offered, whether what the account writes to it is compressed now,
// / as Compresses, which needs its space to be at the install or the user level, & where it is offered, whether its user chose it, as
// / CompressChosen.
// / Every library is listed, because every signed in account has a space in each personal one & reads every shared one.
function librariesForAccount($storageSettings, $storageAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AccountLibraries = array();
  $libraryRecord = $levelChoices = array();
  $libraryName = $accountFolder = $spaceFolder = $levelName = $spaceLevel = '';
  $accountFolder = (string)($storageAccount['Folder'] ?? '');
  foreach ($storageSettings['Libraries'] as $libraryName => $libraryRecord) {
    redeclare($spaceFolder, ($libraryRecord['Kind'] === 'personal' && preg_match('/^[a-f0-9]{18}$/D', $accountFolder) === 1) ? (string)$libraryRecord['Root'].DIRECTORY_SEPARATOR.$accountFolder : '');
    redeclare($levelChoices, array());
    foreach (libraryLevelChoices($libraryRecord) as $levelName) if (storageLevelIsUsable($levelName)) $levelChoices[] = $levelName;
    if (count($levelChoices) < 2) $levelChoices = array();
    redeclare($spaceLevel, ($spaceFolder !== '') ? storageSpaceLevel($libraryRecord, $spaceFolder) : (string)($libraryRecord['Level'] ?? 'none'));
    $AccountLibraries[] = array('Name' => (string)$libraryName, 'Kind' => $libraryRecord['Kind'], 'Writable' => libraryIsWritableBy($libraryRecord, $storageAccount),
      'Purgeable' => libraryIsPurgeableBy($libraryRecord, $storageAccount), 'Level' => $spaceLevel, 'Levels' => $levelChoices, 'Compression' => (string)($libraryRecord['Compression'] ?? 'off'),
      'Compresses' => storageSpaceCompresses($libraryRecord, $spaceFolder, $spaceLevel), 'CompressChosen' => (($libraryRecord['Compression'] ?? 'off') === 'offered' && $spaceFolder !== '' && storageCompressionIsChosen($spaceFolder))); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AccountLibraries is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryRecord, $levelChoices, $libraryName, $accountFolder, $spaceFolder, $levelName, $spaceLevel, $storageSettings, $storageAccount);
  return $AccountLibraries; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to record the level of encryption the user of a personal space chose for it, from v5.1.0.
// / Accepts the settings, the space & the level. Returns the reply, which names the outcome & the space's Level as it is now.
// / level-set means the level was recorded, & what the space holds is converted to it as the Files page asks, as convertUserStorage()
// / says. A file sealed more than the level needs is kept as it is, so a level lowered seals only what is written after at the lower
// / one. level-refused means the library lets its user choose no level, or not that one. A level this server cannot keep files at, as
// / storageLevelIsUsable() says, & one that cannot be recorded, are unavailable, & the second is a warning.
function chooseStorageLevel($storageSettings, $storageSpace, $chosenLevel) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StorageReply = array('Outcome' => 'unavailable');
  $libraryRecord = $levelChoices = array();
  $spaceFolder = $levelPath = '';
  $levelWasWritten = FALSE;
  if (isset($storageSettings['Libraries'][(string)($storageSpace['Library'] ?? '')])) $libraryRecord = $storageSettings['Libraries'][(string)$storageSpace['Library']];
  $levelChoices = libraryLevelChoices($libraryRecord);
  if ((string)($storageSpace['Kind'] ?? '') !== 'personal' or (string)($storageSpace['Incoming'] ?? '') === '' or !in_array((string)$chosenLevel, $levelChoices, TRUE)) $StorageReply = array('Outcome' => 'level-refused');
  else if (!storageLevelIsUsable($chosenLevel)) $StorageReply = array('Outcome' => 'unavailable');
  else {
    $spaceFolder = dirname((string)$storageSpace['Incoming']);
    $levelPath = storageLevelPath($spaceFolder);
    $levelWasWritten = writeStorageRecord($levelPath, (string)$chosenLevel."\n", TRUE);
    if (!$levelWasWritten) warningEntry('The level of encryption chosen for a space in the library '.printableText((string)$storageSpace['Library'], TRUE).' could not be recorded in '.$levelPath.', so it was left as it was. The web server account must be able to write '.$spaceFolder.'.');
    else {
      $StorageReply = array('Outcome' => 'level-set', 'Level' => storageSpaceLevel($libraryRecord, $spaceFolder));
      logEntry('A space in the library '.printableText((string)$storageSpace['Library'], TRUE).' was set to the '.(string)$chosenLevel.' level.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $StorageReply is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryRecord, $levelChoices, $spaceFolder, $levelPath, $levelWasWritten, $storageSettings, $storageSpace, $chosenLevel);
  return $StorageReply; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to record whether the user of a personal space chose to compress what is written to it, from v5.1.7.
// / Accepts the settings, the space & on or off. Returns the reply, which names the outcome, what was chosen, as Chosen, & whether what is
// / written to the space is compressed now, as Compresses.
// / compression-set means the choice was recorded, & applies to what is written from then on, because nothing already there is written
// / again for it. compression-refused means the space's library does not offer it. A choice that cannot be recorded is unavailable, & is a
// / warning. A user may choose it while their space is at none, & it applies once the space is at the install or the user level.
function chooseStorageCompression($storageSettings, $storageSpace, $chosenSwitch) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StorageReply = array('Outcome' => 'unavailable');
  $libraryRecord = array();
  $spaceFolder = $choicePath = '';
  $choiceWasWritten = FALSE;
  if (isset($storageSettings['Libraries'][(string)($storageSpace['Library'] ?? '')])) $libraryRecord = $storageSettings['Libraries'][(string)$storageSpace['Library']];
  if ((string)($storageSpace['Kind'] ?? '') !== 'personal' or (string)($storageSpace['Incoming'] ?? '') === '' or (string)($libraryRecord['Compression'] ?? 'off') !== 'offered'
    or ($chosenSwitch !== 'on' && $chosenSwitch !== 'off')) $StorageReply = array('Outcome' => 'compression-refused');
  else {
    $spaceFolder = dirname((string)$storageSpace['Incoming']);
    $choicePath = storageCompressionPath($spaceFolder);
    $choiceWasWritten = writeStorageRecord($choicePath, (string)$chosenSwitch."\n", TRUE);
    if (!$choiceWasWritten) warningEntry('Whether a space in the library '.printableText((string)$storageSpace['Library'], TRUE).' is compressed could not be recorded in '.$choicePath.', so it was left as it was. The web server account must be able to write '.$spaceFolder.'.');
    else {
      $StorageReply = array('Outcome' => 'compression-set', 'Chosen' => (string)$chosenSwitch, 'Compresses' => storageSpaceCompresses($libraryRecord, $spaceFolder, (string)($storageSpace['Level'] ?? 'none')));
      logEntry('A space in the library '.printableText((string)$storageSpace['Library'], TRUE).' chose '.($chosenSwitch === 'on' ? 'to compress' : 'not to compress').' what is written to it.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $StorageReply is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryRecord, $spaceFolder, $choicePath, $choiceWasWritten, $storageSettings, $storageSpace, $chosenSwitch);
  return $StorageReply; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to carry out one of the actions a page asks a library for.
// / Accepts the settings, the action & the signed in account. Returns the reply, whether a file was sent in its place, & a sanity
// / check, in that order. The reply names the outcome & carries what the action found.
// / libraries lists the libraries. list lists a folder. folder makes one. upload keeps uploaded files. download sends a file & answers
// / nothing else where it was sent. rename, move & copy do what they say. delete moves to the trash. trash lists it, restore puts back
// / & purge takes away one entry, & empty takes away every one. A field an action needs that cannot be used is answered as the
// / matching failure, without anything being tried. convert seals what the user's personal space at the user level holds with their
// / key, a little at a time, from v5.1.0, as convertUserStorage() says, & a listing says the space's Level & whether it has
// / anything left to Convert. From v5.1.0 a space at the install level is converted too, level records the level a user chose
// / for their space, as chooseStorageLevel() says, & a listing says why writes are Held, as storageWritesAreHeld() says, which is empty
// / where they are not. A space whose writes are held has nothing to Convert until they are not.
// / From v5.1.0 a space carries the keys that open its names, as storageSpace() opens them, & they are shredded before it hands
// / back, & each action that names something gathers the key a name is sealed with itself. search finds names in a space, as searchStorageSpace() finds them. organize puts a file where the
// / account's rules say, as organizeStorageItem() does. rules, rule-add, rule-remove & smart-upload see & change those rules, as
// / answerStorageRules() does, & an upload is kept where they say where the account has them organize uploads. libraries says how many
// / rules the account keeps & whether they organize uploads as well. From v5.1.7 compress records whether the user chose to
// / compress what is written to their space, from StorageCompress, on or off, as chooseStorageCompression() says. From
// / v5.1.7 write keeps one file a page sends in a personal space under the name it gives, new or over a file that is there, from
// / StorageWriteMode, as writeStorageFile() says, which is how an app keeps what it keeps.
// / Returns a sanity check, because it is longer than 35 lines.
function answerStorageAction($storageSettings, $storageAction, $storageAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StorageReply = array('Outcome' => 'unavailable');
  $FileWasSent = $ReplyIsJudged = FALSE;
  $storageSpace = $destinationSpace = $pathNames = $destinationNames = $folderEntries = $storedNames = $refusedNames = $trashEntries = array();
  $libraryName = $destinationLibrary = $itemName = $newName = $trashId = $whenTaken = $spaceFinding = $destinationFinding = $listFinding = $sendFinding = $outcomeText = $resultName = $resultFolder = '';
  $libraryIsUsable = $folderIsUsable = $nameIsUsable = $newNameIsUsable = $idIsUsable = $whenIsUsable = $destinationLibraryIsUsable = $destinationIsUsable = FALSE;
  $spaceIsReady = $destinationIsReady = $folderWasListed = $entriesWereCut = $trashWasListed = $actionIsJudged = $conversionIsDone = $conversionIsClean = FALSE;
  $entriesPurged = 0;
  $conversionPlace = $chosenLevel = $heldFinding = '';
  $conversionNames = array();
  $levelIsUsable = $mayConvert = $unsealedWereListed = $conversionIsForgotten = FALSE;
  $searchText = $ruleKind = $ruleIndex = $smartSwitch = $resultLibrary = $compressSwitch = $writeMode = $expectedVersion = '';
  $compressIsUsable = $modeIsUsable = $expectIsUsable = $expectIsSent = FALSE;
  $writeUploads = array();
  $uploadIndex = 0;
  $ruleExtensions = $foundEntries = $storageRules = $ruleInput = array();
  $searchIsUsable = $ruleKindIsUsable = $extensionsAreUsable = $indexIsUsable = $switchIsUsable = $unsealedNamesWereListed = $spaceWasSearched = $moreMayBeFound = $rulesWereRead = $smartUpload = FALSE;
  list ($libraryName, $libraryIsUsable) = storageInput('StorageLibrary', 'library');
  list ($pathNames, $folderIsUsable) = storageInput('StorageFolder', 'folder');
  list ($itemName, $nameIsUsable) = storageInput('StorageName', 'name');
  list ($newName, $newNameIsUsable) = storageInput('StorageNewName', 'name');
  list ($trashId, $idIsUsable) = storageInput('StorageTrashId', 'trash-id');
  list ($whenTaken, $whenIsUsable) = storageInput('StorageWhenTaken', 'when-taken');
  list ($destinationLibrary, $destinationLibraryIsUsable) = storageInput('StorageDestinationLibrary', 'library');
  list ($destinationNames, $destinationIsUsable) = storageInput('StorageDestinationFolder', 'folder');
  list ($chosenLevel, $levelIsUsable) = storageInput('StorageLevel', 'level');
  list ($searchText, $searchIsUsable) = storageInput('StorageQuery', 'query');
  list ($ruleKind, $ruleKindIsUsable) = storageInput('StorageRuleKind', 'rule-kind');
  list ($ruleExtensions, $extensionsAreUsable) = storageInput('StorageRuleExtensions', 'extensions');
  list ($ruleIndex, $indexIsUsable) = storageInput('StorageRuleIndex', 'index');
  list ($smartSwitch, $switchIsUsable) = storageInput('StorageSmartUpload', 'switch');
  list ($compressSwitch, $compressIsUsable) = storageInput('StorageCompress', 'switch');
  list ($writeMode, $modeIsUsable) = storageInput('StorageWriteMode', 'write-mode');
  list ($expectedVersion, $expectIsUsable) = storageInput('StorageWriteExpect', 'version');
  $expectIsSent = isset($_POST['StorageWriteExpect']);
  if (!$whenIsUsable) $whenTaken = 'refuse';
  if (!$destinationLibraryIsUsable) $destinationLibrary = $libraryName;
  if ($storageAction === 'libraries' or $storageAction === 'upload') list ($rulesWereRead, $storageRules, $smartUpload) = readStorageRules($storageSettings, $storageAccount);
  if ($storageAction === 'libraries') $StorageReply = array('Outcome' => 'libraries', 'Libraries' => librariesForAccount($storageSettings, $storageAccount),
    'UploadLimit' => storageUploadLimit(), 'TrashDays' => (int)$storageSettings['TrashDays'], 'Rules' => count($storageRules), 'SmartUpload' => ($smartUpload && count($storageRules) > 0));
  // / The rules are the account's, & are kept beside no library, so a rule names its library in the destination's fields.
  else if (in_array($storageAction, array('rules', 'rule-add', 'rule-remove', 'smart-upload'), TRUE)) {
    $ruleInput = array('Kind' => (string)$ruleKind, 'KindIsUsable' => ($ruleKindIsUsable && ($ruleKind !== 'extensions' or $extensionsAreUsable) && libraryNameIsUsable($destinationLibrary) && $destinationIsUsable),
      'Extensions' => $extensionsAreUsable ? $ruleExtensions : array(), 'Library' => (string)$destinationLibrary, 'Folder' => $destinationNames, 'Index' => (int)$ruleIndex, 'IndexIsUsable' => $indexIsUsable,
      'Smart' => ($smartSwitch === 'on'), 'SmartIsUsable' => $switchIsUsable);
    list ($StorageReply, $actionIsJudged) = answerStorageRules($storageSettings, $storageAction, $storageAccount, $ruleInput); }
  else if (!$libraryIsUsable) $StorageReply = array('Outcome' => 'library-unknown');
  else if (!$folderIsUsable) $StorageReply = array('Outcome' => 'folder-invalid');
  else {
    // / The space carries the keys that open its names, as storageSpace() opens them, from v5.1.0.
    list ($spaceIsReady, $storageSpace, $spaceFinding) = storageSpace($storageSettings, $libraryName, $storageAccount);
    // / Every action below acts on a space, so a space that is not ready answers what was wrong with it, & nothing else is tried.
    if (!$spaceIsReady) $StorageReply = array('Outcome' => $spaceFinding);
    else if ($storageAction === 'list') {
      list ($folderWasListed, $folderEntries, $entriesWereCut, $listFinding, $unsealedWereListed, $unsealedNamesWereListed) = listStorageFolder($storageSpace, $pathNames);
      $mayConvert = ((string)($storageSpace['Kind'] ?? '') === 'personal' && in_array((string)($storageSpace['Level'] ?? 'none'), array('install', 'user'), TRUE));
      if ($folderWasListed) $heldFinding = storageWritesAreHeld($storageSpace);
      if ($folderWasListed && $mayConvert && $heldFinding === '') list ($conversionIsDone, $conversionPlace, $conversionNames, $conversionIsClean) = readStorageConversion($storageSpace);
      // / From v5.1.0 a space recorded as converted that holds a plain file its walk would encrypt is walked again, & from
      // / v5.1.0 one that holds a name its walk would seal.
      if ($conversionIsDone && $unsealedWereListed) list ($conversionIsDone, $conversionIsForgotten) = forgetConversionForUnsealed($storageSpace);
      else if ($conversionIsDone && $unsealedNamesWereListed) list ($conversionIsDone, $conversionIsForgotten) = forgetConversionForNames($storageSpace);
      $StorageReply = $folderWasListed ? array('Outcome' => 'listed', 'Entries' => $folderEntries, 'Cut' => $entriesWereCut, 'Writable' => !empty($storageSpace['MayWrite']), 'Purgeable' => !empty($storageSpace['MayPurge']),
        'Level' => (string)($storageSpace['Level'] ?? 'none'), 'Convert' => ($mayConvert && $heldFinding === '' && !$conversionIsDone), 'Held' => $heldFinding) : array('Outcome' => $listFinding); }
    else if ($storageAction === 'convert') $StorageReply = convertUserStorage($storageSettings, $storageSpace);
    else if ($storageAction === 'level') $StorageReply = $levelIsUsable ? chooseStorageLevel($storageSettings, $storageSpace, $chosenLevel) : array('Outcome' => 'level-refused');
    else if ($storageAction === 'compress') $StorageReply = $compressIsUsable ? chooseStorageCompression($storageSettings, $storageSpace, $compressSwitch) : array('Outcome' => 'compression-refused');
    else if ($storageAction === 'folder') $StorageReply = array('Outcome' => ($newNameIsUsable ? makeStorageSubfolder($storageSpace, $pathNames, $newName) : 'name-invalid'));
    else if ($storageAction === 'upload') {
      // / From v5.1.0 an account whose rules organize uploads has each file kept where its rule says.
      if ($rulesWereRead && $smartUpload && count($storageRules) > 0) list ($outcomeText, $storedNames, $refusedNames, $actionIsJudged) = storeOrganizedUploads($storageSettings, $storageAccount, $storageSpace, $pathNames, storageUploads(),
        $whenTaken);
      else list ($outcomeText, $storedNames, $refusedNames) = storeUploadedFiles($storageSettings, $storageSpace, $storageAccount, $pathNames, storageUploads(), $whenTaken);
      $StorageReply = array('Outcome' => $outcomeText, 'Stored' => $storedNames, 'Refused' => $refusedNames); }
    // / From v5.1.7 a write is kept under the name it is given, & a mode that cannot be used is answered as writeStorageFile() says.
    // / From v5.1.8 a write over may name the version it expects to replace, which rides with its upload as Expect. One that
    // / names a version that cannot be used, or names one for a new file, is answered action-invalid, & is never written as if it named none.
    else if ($storageAction === 'write') {
      $writeUploads = storageUploads();
      if ($expectIsUsable && $writeMode === 'over') foreach (array_keys($writeUploads) as $uploadIndex) $writeUploads[$uploadIndex]['Expect'] = $expectedVersion;
      if (!$nameIsUsable) $StorageReply = array('Outcome' => 'name-invalid');
      else if ($expectIsSent && (!$expectIsUsable or $writeMode !== 'over')) $StorageReply = array('Outcome' => 'action-invalid');
      else $StorageReply = array('Outcome' => writeStorageFile($storageSettings, $storageSpace, $storageAccount, $pathNames, $itemName, ($modeIsUsable ? $writeMode : ''), $writeUploads)); }
    else if ($storageAction === 'download') {
      list ($FileWasSent, $sendFinding, $actionIsJudged) = $nameIsUsable ? sendStorageFile($storageSpace, $pathNames, $itemName, (string)($_SERVER['HTTP_RANGE'] ?? '')) : array(FALSE, 'name-invalid', TRUE);
      $StorageReply = array('Outcome' => ($FileWasSent ? 'sent' : $sendFinding)); }
    else if ($storageAction === 'rename') $StorageReply = array('Outcome' => (($nameIsUsable && $newNameIsUsable) ? renameStorageItem($storageSpace, $pathNames, $itemName, $newName) : 'name-invalid'));
    else if ($storageAction === 'move') $StorageReply = array('Outcome' => (!$nameIsUsable ? 'name-invalid' : ($destinationIsUsable ? moveStorageItem($storageSpace, $pathNames, $itemName, $destinationNames) : 'folder-invalid')));
    else if ($storageAction === 'copy') {
      if ($nameIsUsable && $destinationIsUsable) list ($destinationIsReady, $destinationSpace, $destinationFinding) = storageSpace($storageSettings, $destinationLibrary, $storageAccount);
      if (!$nameIsUsable) $StorageReply = array('Outcome' => 'name-invalid');
      else if (!$destinationIsUsable) $StorageReply = array('Outcome' => 'folder-invalid');
      else if (!$destinationIsReady) $StorageReply = array('Outcome' => $destinationFinding);
      else {
        list ($outcomeText, $resultName, $actionIsJudged) = copyStorageItem($storageSettings, $storageAccount, $storageSpace, $pathNames, $itemName, $destinationSpace, $destinationNames, $whenTaken);
        $StorageReply = array('Outcome' => $outcomeText, 'Name' => $resultName); } }
    else if ($storageAction === 'delete') {
      list ($outcomeText, $actionIsJudged) = $nameIsUsable ? trashStorageItem($storageSpace, $pathNames, $itemName) : array('name-invalid', TRUE);
      $StorageReply = array('Outcome' => $outcomeText); }
    else if ($storageAction === 'trash') {
      list ($trashWasListed, $trashEntries) = listStorageTrash($storageSpace);
      $StorageReply = $trashWasListed ? array('Outcome' => 'trash-listed', 'Entries' => $trashEntries, 'Writable' => !empty($storageSpace['MayWrite']), 'Purgeable' => !empty($storageSpace['MayPurge'])) : array('Outcome' => ((string)$storageSpace['Trash'] === '' ? 'read-only' : 'unavailable')); }
    else if ($storageAction === 'restore') {
      list ($outcomeText, $resultName, $resultFolder, $actionIsJudged) = $idIsUsable ? restoreStorageItem($storageSpace, $trashId) : array('missing', '', '', TRUE);
      $StorageReply = array('Outcome' => $outcomeText, 'Name' => $resultName, 'Folder' => $resultFolder); }
    else if ($storageAction === 'purge') {
      list ($outcomeText, $entriesPurged) = $idIsUsable ? purgeStorageTrash($storageSpace, $trashId) : array('missing', 0);
      $StorageReply = array('Outcome' => $outcomeText); }
    else if ($storageAction === 'empty') {
      list ($outcomeText, $entriesPurged) = purgeStorageTrash($storageSpace, '');
      $StorageReply = array('Outcome' => $outcomeText, 'Count' => $entriesPurged); }
    else if ($storageAction === 'search') {
      if ($searchIsUsable) list ($spaceWasSearched, $foundEntries, $moreMayBeFound, $actionIsJudged) = searchStorageSpace($storageSpace, $searchText);
      $StorageReply = !$searchIsUsable ? array('Outcome' => 'query-invalid') : ($spaceWasSearched ? array('Outcome' => 'found', 'Entries' => $foundEntries, 'More' => $moreMayBeFound) : array('Outcome' => 'missing')); }
    else if ($storageAction === 'organize') {
      list ($outcomeText, $resultLibrary, $resultFolder, $actionIsJudged) = $nameIsUsable ? organizeStorageItem($storageSettings, $storageAccount, $storageSpace, $pathNames, $itemName) : array('name-invalid', '', '', TRUE);
      $StorageReply = array('Outcome' => $outcomeText, 'Library' => $resultLibrary, 'Folder' => $resultFolder); } }
  $ReplyIsJudged = (isset($StorageReply['Outcome']) && is_string($StorageReply['Outcome']) && $StorageReply['Outcome'] !== '');
  shredStorageNames($storageSpace);
  shredStorageNames($destinationSpace);
  // / The flags & the arguments are purged apart from the locals below, because they are many.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryIsUsable, $folderIsUsable, $nameIsUsable, $newNameIsUsable, $idIsUsable, $whenIsUsable, $destinationLibraryIsUsable, $destinationIsUsable, $spaceIsReady, $destinationIsReady, $folderWasListed, $entriesWereCut, $trashWasListed, $actionIsJudged, $entriesPurged, $storageSettings, $storageAction, $storageAccount);
  purgeSensitiveMemory($EnableMemoryProtection, $conversionIsDone, $conversionIsClean, $conversionPlace, $conversionNames, $chosenLevel, $heldFinding, $levelIsUsable, $mayConvert, $unsealedWereListed,
    $conversionIsForgotten);
  purgeSensitiveMemory($EnableMemoryProtection, $searchText, $ruleKind, $ruleIndex, $smartSwitch, $resultLibrary, $ruleExtensions, $foundEntries, $storageRules, $ruleInput, $searchIsUsable, $ruleKindIsUsable, $extensionsAreUsable,
    $indexIsUsable, $switchIsUsable, $unsealedNamesWereListed, $spaceWasSearched, $moreMayBeFound, $rulesWereRead, $smartUpload, $compressSwitch, $compressIsUsable, $writeMode, $modeIsUsable, $expectedVersion,
    $expectIsUsable, $expectIsSent, $writeUploads, $uploadIndex);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace, $destinationSpace, $pathNames, $destinationNames, $folderEntries, $storedNames, $refusedNames, $trashEntries, $libraryName, $destinationLibrary, $itemName, $newName, $trashId, $whenTaken, $spaceFinding, $destinationFinding, $listFinding, $sendFinding, $outcomeText, $resultName, $resultFolder);
  return array($StorageReply, $FileWasSent, $ReplyIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a library's answer for the page that asked.
// / Accepts the reply. Returns TRUE when it was written.
// / The answer is one line of JSON under Storage, as the Authentication Core's is under SignIn, & is never cached.
// / The characters HTML gives meaning to are escaped, so the line is inert if anything shows it as a page, as a download's frame does.
function printStorageReply($storageReply) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReplyWasPrinted = FALSE;
  $encodedReply = '';
  $encodedReply = (string)json_encode(array('Storage' => $storageReply), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
  if ($encodedReply !== '') {
    if (!headers_sent()) header('Cache-Control: no-store');
    print($encodedReply.PHP_EOL);
    $ReplyWasPrinted = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encodedReply, $storageReply);
  return $ReplyWasPrinted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to answer a request that asks a library for something, where it does.
// / Accepts nothing. Returns answered where the request asked & was answered, & an empty string where it did not ask.
// / A request asks by sending StorageAction. Only a signed in visitor is answered with anything but signed-out, & only the web server
// / account answers, because the libraries are that account's. A visitor is never handed a page in place of an answer, so a script
// / that asked can always read what happened.
// / An action whose sanity check fails is answered unavailable, & that is a warning.
function answerStorageRequest() {
  // / Set variables.
  global $SignedInAccount, $CurrentUser, $ApacheUser, $RunningFromCLI, $EnableMemoryProtection;
  $EngineAnswer = '';
  $storageSettings = $storageReply = array();
  $storageAction = '';
  $actionIsUsable = $settingsAreWhole = $fileWasSent = $replyIsJudged = FALSE;
  if (isset($_POST['StorageAction']) && $RunningFromCLI !== TRUE && (string)$CurrentUser === (string)$ApacheUser) {
    list ($storageAction, $actionIsUsable) = storageInput('StorageAction', 'action');
    if (!$actionIsUsable) $storageReply = array('Outcome' => 'action-invalid');
    else if (!is_array($SignedInAccount) or !isset($SignedInAccount['Folder']) or (string)$SignedInAccount['Folder'] === '') $storageReply = array('Outcome' => 'signed-out');
    else {
      list ($storageSettings, $settingsAreWhole) = storageSettings(TRUE);
      if ($settingsAreWhole) list ($storageReply, $fileWasSent, $replyIsJudged) = answerStorageAction($storageSettings, $storageAction, $SignedInAccount);
      if (!$settingsAreWhole) $storageReply = array('Outcome' => 'unavailable');
      else if (!$replyIsJudged) {
        $storageReply = array('Outcome' => 'unavailable');
        warningEntry('A library answered '.printableText((string)$storageAction, TRUE).' with nothing a page can read, so it was answered unavailable.'); } }
    if ($fileWasSent or printStorageReply($storageReply)) $EngineAnswer = 'answered'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSettings, $storageReply, $storageAction, $actionIsUsable, $settingsAreWhole, $fileWasSent, $replyIsJudged);
  return $EngineAnswer; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find a name nothing in a folder of a space has yet for a file that was set aside, near the one it had, from v5.1.0.
// / Accepts the space, the folder & the name the file had on the disk. Returns the name on the disk to give it, or an empty string where
// / none is free.
// / A name that opens under the folder's IV is given a number as its user sees it, & sealed again, as freeStorageDiskName() gives one,
// / so the file keeps the name its user gave it. Any other is given a number as it is on the disk, as freeStorageName() gives one, which
// / a sweep that holds no key does, & which its user can rename.
function freeReturnedName($storageSpace, $folderPath, $diskName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FreeDisk = '';
  $ivWasRead = $nameIsSealed = $nameIsJudged = FALSE;
  $folderIv = $ivFinding = $shownName = $openedKeyId = $freeName = $freeFinding = '';
  $ivChanged = 0;
  list ($ivWasRead, $folderIv, $ivFinding, $ivChanged) = readStorageFolderIv($folderPath);
  list ($shownName, $nameIsSealed, $openedKeyId) = shownStorageName($storageSpace, $folderIv, $diskName);
  if ($openedKeyId !== '') list ($freeName, $FreeDisk, $freeFinding, $nameIsJudged) = freeStorageDiskName($storageSpace, $folderPath, $shownName, TRUE, $openedKeyId);
  else $FreeDisk = freeStorageName($folderPath, $diskName);
  if ($openedKeyId !== '' && (!$nameIsJudged or $freeFinding !== '')) $FreeDisk = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FreeDisk is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $ivWasRead, $nameIsSealed, $nameIsJudged, $folderIv, $ivFinding, $shownName, $openedKeyId, $freeName, $freeFinding, $ivChanged, $storageSpace, $folderPath, $diskName);
  return $FreeDisk; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put a file that was set aside back in a folder of a space, from v5.1.0.
// / Accepts the space, what was set aside, the folder & the name it had, & whether it was what a trash entry holds. Returns the path it
// / was put back at, or an empty string where it was not.
// / It goes back under its own name, or beside it where something has taken the name since, & to the top of the space where its
// / folder is gone, so nothing is ever replaced. A file a trash entry held as Item is let go where the entry is gone, because a restore
// / answers missing for an entry whose Item is set aside, so only deleting it forever, the sweep or taking its account away can have
// / taken the entry away. A file from inside a folder a trash entry held goes to the trash as an entry of its own where that folder is
// / gone, because the folder may have been put back as well as deleted forever, & the two cannot be told apart, so it is never lost & never
// / shown where it was deleted from. Where it is put in the trash, the trash's folder is the path returned, which is empty exactly where
// / the file is still set aside or was let go.
// / From v5.1.0 the name is the one the file had on the disk, which is sealed where its space seals names, & a name taken is
// / given a number as freeReturnedName() gives one. A file whose folder is gone keeps its name on the disk at the top of its space, where
// / a sealed one shows as it is on the disk, because the IV it was sealed under went with the folder, & its user can rename it.
function returnStoredFile($storageSpace, $heldPath, $folderPath, $itemName, $heldFromTrash) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReturnedPath = '';
  $returnName = $returnFolder = $trashOutcome = '';
  $folderIsThere = $entryIsGone = $trashIsJudged = FALSE;
  clearstatcache(TRUE, (string)$folderPath);
  $folderIsThere = ((string)$folderPath !== '' && is_dir((string)$folderPath) && !is_link((string)$folderPath));
  $entryIsGone = ($heldFromTrash === TRUE && !$folderIsThere);
  if ($entryIsGone && dirname((string)$folderPath) === rtrim((string)($storageSpace['Trash'] ?? ''), DIRECTORY_SEPARATOR)) @unlink((string)$heldPath);
  else {
    $returnFolder = $folderIsThere ? (string)$folderPath : (string)($storageSpace['Tree'] ?? '');
    if ($returnFolder !== '' && placeStorageItem((string)$heldPath, $returnFolder, (string)$itemName)) $returnName = (string)$itemName;
    else if ($returnFolder !== '') {
      $returnName = freeReturnedName($storageSpace, $returnFolder, (string)$itemName);
      if ($returnName !== '' && !placeStorageItem((string)$heldPath, $returnFolder, $returnName)) $returnName = ''; }
    if ($returnName !== '') $ReturnedPath = $returnFolder.DIRECTORY_SEPARATOR.$returnName; }
  if ($entryIsGone && $ReturnedPath !== '') {
    list ($trashOutcome, $trashIsJudged) = trashStorageItem($storageSpace, array(), $returnName);
    if ($trashOutcome === 'trashed' && $trashIsJudged) $ReturnedPath = rtrim((string)$storageSpace['Trash'], DIRECTORY_SEPARATOR);
    if ($trashOutcome === 'trashed' && $trashIsJudged) warningEntry('A file set aside to be encrypted from a folder in the trash of the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' was put in that trash as an entry of its own, named '.printableText($returnName, TRUE).', because the folder was put back or deleted forever while the file was set aside.');
    else warningEntry('A file set aside to be encrypted from a folder in the trash of the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' was put back at '.printableText($ReturnedPath, TRUE).', because the folder was put back or deleted forever while the file was set aside, & it could not be put in the trash.'); }
  // / A file left where it was set aside keeps its own times, & the folder it was set aside in is given the time it was found. It is never
  // / swept, & the record beside it lets the next run or sweep try again to put it back.
  if ($ReturnedPath === '' && file_exists((string)$heldPath)) @touch(dirname((string)$heldPath));
  if ($ReturnedPath === '' && file_exists((string)$heldPath)) errorEntry('A file set aside to be encrypted could not be put back, & is at '.(string)$heldPath.'. Move it back by hand. Nothing takes it away, & the next --storage --encrypt, sweep or page sealing its space tries again to put it back.', 53006, FALSE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $returnName, $returnFolder, $trashOutcome, $folderIsThere, $entryIsGone, $trashIsJudged, $storageSpace, $heldPath, $folderPath, $itemName, $heldFromTrash);
  return $ReturnedPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a string is a name a disk could give a file or a folder, for the record --storage --encrypt keeps of where
// / a file it sets aside is, from v5.1.0.
// / Accepts the name. Returns TRUE where it is 1 to 255 bytes, holds neither a slash nor a NUL, & is neither a dot nor two.
// / It is looser than storageNameIsUsable(), because --storage --encrypt sets aside files another program named too, & a record that
// / could not hold a name would leave such a file nowhere to go back to.
function encryptingNameIsWhole($itemName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameIsWhole = FALSE;
  $NameIsWhole = (is_string($itemName) && $itemName !== '' && strlen($itemName) <= 255 && strpos($itemName, '/') === FALSE && strpos($itemName, "\0") === FALSE
    && $itemName !== '.' && $itemName !== '..');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $itemName);
  return $NameIsWhole; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to record where a file --storage --encrypt is about to set aside is, beside its encrypted copy, from v5.1.0.
// / Accepts the space, the folder made for the file in the space's incoming folder, the folder the file is in, its name & whether it is
// / what a trash entry holds. Returns TRUE where the record is written whole.
// / The record is Record.json, & names where the file goes back to, as the tree or a trash entry & the names of the folders beneath, &
// / which file the copy is, by device & inode, so whatever moment a run stops at, the power going included, the next run or a sweep can
// / put the file back, or see that its copy had taken its place. Each name is kept as hexadecimal, so a name another program gave a file
// / is kept whole. The record is on the disk before the file is set aside.
function recordEncryptingOrigin($storageSpace, $workFolder, $folderPath, $itemName, $heldFromTrash) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordWasWritten = FALSE;
  $placeRoot = $placeEntry = $relativeText = $folderName = $recordText = $recordPath = '';
  $folderNames = $hexNames = $recordFields = array();
  $copyStatus = $namesAreWhole = $textWasWritten = FALSE;
  $recordHandle = NULL;
  $placeRoot = rtrim((string)(($heldFromTrash === TRUE) ? ($storageSpace['Trash'] ?? '') : ($storageSpace['Tree'] ?? '')), DIRECTORY_SEPARATOR);
  if ($placeRoot !== '' && strpos((string)$folderPath.DIRECTORY_SEPARATOR, $placeRoot.DIRECTORY_SEPARATOR) === 0) $relativeText = (string)substr((string)$folderPath, strlen($placeRoot) + 1);
  else $placeRoot = '';
  $folderNames = ($relativeText === '') ? array() : explode(DIRECTORY_SEPARATOR, $relativeText);
  if ($heldFromTrash === TRUE) $placeEntry = (string)array_shift($folderNames);
  $namesAreWhole = ($placeRoot !== '' && encryptingNameIsWhole($itemName) && ($heldFromTrash !== TRUE or trashIdIsUsable($placeEntry)));
  foreach ($folderNames as $folderName) {
    if (!encryptingNameIsWhole($folderName)) $namesAreWhole = FALSE;
    $hexNames[] = bin2hex((string)$folderName); }
  clearstatcache(TRUE, (string)$workFolder.DIRECTORY_SEPARATOR.'Copy');
  $copyStatus = @lstat((string)$workFolder.DIRECTORY_SEPARATOR.'Copy');
  if ($namesAreWhole && is_array($copyStatus) && ((int)$copyStatus['mode'] & 0170000) === 0100000) {
    $recordFields = array('Place' => ($heldFromTrash === TRUE) ? 'trash' : 'tree', 'Entry' => $placeEntry, 'Folder' => $hexNames, 'Name' => bin2hex((string)$itemName),
      'Device' => (int)$copyStatus['dev'], 'Copy' => (int)$copyStatus['ino']);
    $recordText = (string)json_encode($recordFields, JSON_UNESCAPED_SLASHES);
    $recordPath = (string)$workFolder.DIRECTORY_SEPARATOR.'Record.json';
    if ($recordText !== '' && strlen($recordText) <= 65536) $recordHandle = @fopen($recordPath, 'xb'); }
  if (is_resource($recordHandle)) {
    @chmod($recordPath, 0600);
    $textWasWritten = (@fwrite($recordHandle, $recordText) === strlen($recordText) && @fflush($recordHandle));
    if ($textWasWritten && function_exists('fsync')) $textWasWritten = @fsync($recordHandle);
    if (!@fclose($recordHandle)) $textWasWritten = FALSE;
    if (!$textWasWritten) @unlink($recordPath);
    $RecordWasWritten = $textWasWritten; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $placeRoot, $placeEntry, $relativeText, $folderName, $recordText, $recordPath, $folderNames, $hexNames, $recordFields, $copyStatus, $namesAreWhole, $textWasWritten, $recordHandle, $storageSpace, $workFolder, $folderPath, $itemName, $heldFromTrash);
  return $RecordWasWritten; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read where a file --storage --encrypt set aside goes back to, from the record beside it, from v5.1.0.
// / Accepts the space & the folder the file was set aside in. Returns whether the record was read, the folder the file goes back to, its
// / name, whether a trash entry held it, the device & the inode of its encrypted copy & a sanity check, in that order.
// / A record that is not whole, names anything but a place in its own space, or names the folder a shared library keeps for itself, is
// / not read. The folder is found a name at a time without following a link, & is empty where it is not there, so the file goes back to
// / the top of its space, except that a trash entry that is gone is named as it was, so a file it held as Item is let go, as a run that
// / had not stopped would have let it go.
// / Returns a sanity check, because it is longer than 35 lines.
function readEncryptingRecord($storageSpace, $workFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordWasRead = $HeldFromTrash = $RecordIsJudged = FALSE;
  $FolderPath = $ItemName = '';
  $CopyDevice = $CopyInode = -1;
  $recordText = $readNotice = $hexName = $placeBase = $folderFinding = '';
  $recordFields = $folderNames = $diskSpace = array();
  $textWasRead = $namesAreWhole = $folderWasFound = FALSE;
  list ($textWasRead, $recordText, $readNotice) = readFileWithoutFollowing((string)$workFolder.DIRECTORY_SEPARATOR.'Record.json', 65536);
  if ($textWasRead) $recordFields = json_decode((string)$recordText, TRUE);
  if (is_array($recordFields) && array_keys($recordFields) === array('Place', 'Entry', 'Folder', 'Name', 'Device', 'Copy') && in_array($recordFields['Place'], array('tree', 'trash'), TRUE)
    && is_string($recordFields['Entry']) && is_array($recordFields['Folder']) && is_string($recordFields['Name']) && is_int($recordFields['Device']) && is_int($recordFields['Copy'])) {
    $HeldFromTrash = ($recordFields['Place'] === 'trash');
    $namesAreWhole = ($HeldFromTrash ? trashIdIsUsable($recordFields['Entry']) : ($recordFields['Entry'] === ''));
    foreach ($recordFields['Folder'] as $hexName) {
      if (is_string($hexName) && preg_match('/^(?:[a-f0-9]{2})+$/D', $hexName) === 1 && encryptingNameIsWhole((string)hex2bin($hexName))) $folderNames[] = (string)hex2bin($hexName);
      else $namesAreWhole = FALSE; }
    if (preg_match('/^(?:[a-f0-9]{2})+$/D', $recordFields['Name']) === 1) $ItemName = (string)hex2bin($recordFields['Name']);
    // / A trash entry holds a file as Item, or a folder as Item with the file somewhere in it, & the tree of a shared library never holds the
    // / folder it keeps for itself.
    if (!encryptingNameIsWhole($ItemName) or ($HeldFromTrash && count($folderNames) === 0 && $ItemName !== 'Item') or ($HeldFromTrash && count($folderNames) > 0 && $folderNames[0] !== 'Item')
      or (!$HeldFromTrash && storageNameIsKept($storageSpace, array(), (count($folderNames) > 0) ? $folderNames[0] : $ItemName))) $namesAreWhole = FALSE; }
  if ($namesAreWhole) {
    $placeBase = $HeldFromTrash ? rtrim((string)($storageSpace['Trash'] ?? ''), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$recordFields['Entry'] : (string)($storageSpace['Tree'] ?? '');
    // / Each name the record keeps is the one on the disk, so the folder is found by those names alone, & never by a seal of one.
    $diskSpace = $HeldFromTrash ? array('Tree' => $placeBase, 'Kind' => 'trash') : $storageSpace;
    unset($diskSpace['Names']);
    list ($folderWasFound, $FolderPath, $folderFinding) = resolveStorageFolder($diskSpace, $folderNames);
    if (!$folderWasFound) $FolderPath = ($HeldFromTrash && count($folderNames) === 0) ? $placeBase : '';
    $CopyDevice = (int)$recordFields['Device'];
    $CopyInode = (int)$recordFields['Copy'];
    $RecordWasRead = TRUE; }
  if (!$RecordWasRead) {
    $ItemName = $FolderPath = '';
    $HeldFromTrash = FALSE; }
  $RecordIsJudged = ($RecordWasRead === ($ItemName !== ''));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $recordText, $readNotice, $hexName, $placeBase, $folderFinding, $recordFields, $folderNames, $diskSpace, $textWasRead, $namesAreWhole, $folderWasFound, $storageSpace, $workFolder);
  return array($RecordWasRead, $FolderPath, $ItemName, $HeldFromTrash, $CopyDevice, $CopyInode, $RecordIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to see to one folder a run of --storage --encrypt that stopped left in an incoming folder, from v5.1.0, or from
// / v5.1.0 a page that stopped while it sealed its space with its user's key, which sets a file aside in the same way.
// / Accepts the space & the folder. Returns what was done, the path it concerns & a sanity check, in that order. What was done is cleared,
// / where nothing was set aside, finished, where the encrypted copy had taken the file's place, returned, where the file was put back,
// / let-go, where the trash entry that held it was deleted forever meanwhile, or stuck, where it is still there.
// / A run can stop at any moment, the power going included, so what was done is decided by what is there, never by what was meant to be.
// / A file set aside goes back, as returnStoredFile() puts one back, unless its copy is under its name, by device & inode, which means the
// / run had put the copy in place, so the file it took the place of is let go, as the run would have let it go. A file is never let go
// / otherwise, & one with no record that can be read stays where it is, as error 53006.
// / Returns a sanity check, because it is longer than 35 lines.
function recoverEncryptingFolder($storageSpace, $workFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecoveryOutcome = 'stuck';
  $RecoveredPath = '';
  $RecoveryIsJudged = FALSE;
  $heldPath = $folderPath = $itemName = $itemAuthor = '';
  $heldStatus = $placedStatus = FALSE;
  $placedEntries = $heldEntries = $authorSpace = array();
  $recordWasRead = $heldFromTrash = $recordIsJudged = $authorIsJudged = $placedAreWhole = $heldAreWhole = $authorsWereWritten = $folderWasTaken = $removalIsJudged = FALSE;
  $copyDevice = $copyInode = -1;
  $authorsWritten = $authorsForgotten = 0;
  $heldPath = (string)$workFolder.DIRECTORY_SEPARATOR.'Held';
  clearstatcache(TRUE, $heldPath);
  $heldStatus = @lstat($heldPath);
  if (is_array($heldStatus) && ((int)$heldStatus['mode'] & 0170000) === 0100000) list ($recordWasRead, $folderPath, $itemName, $heldFromTrash, $copyDevice, $copyInode, $recordIsJudged) = readEncryptingRecord($storageSpace, $workFolder);
  if ($recordWasRead && $recordIsJudged && $folderPath !== '') $placedStatus = @lstat($folderPath.DIRECTORY_SEPARATOR.$itemName);
  if (!is_array($heldStatus)) $RecoveryOutcome = 'cleared';
  else if (is_array($placedStatus) && ((int)$placedStatus['mode'] & 0170000) === 0100000 && (int)$placedStatus['dev'] === $copyDevice && (int)$placedStatus['ino'] === $copyInode) {
    $RecoveredPath = $folderPath.DIRECTORY_SEPARATOR.$itemName;
    // / In a shared library, who added the file is recorded for its copy, as the run would have recorded it, unless it was already.
    if ((string)($storageSpace['Authors'] ?? '') !== '') {
      list ($itemAuthor, $authorIsJudged) = readStorageAuthor($storageSpace, $heldPath);
      $authorSpace = $storageSpace;
      $authorSpace['Account'] = ($authorIsJudged) ? $itemAuthor : '';
      list ($placedAreWhole, $placedEntries) = storageTreeEntries($RecoveredPath);
      if ($authorSpace['Account'] !== '') list ($authorsWereWritten, $authorsWritten) = writeStorageAuthors($authorSpace, $placedEntries);
      list ($heldAreWhole, $heldEntries) = storageTreeEntries($heldPath);
      $authorsForgotten = forgetStorageAuthors((string)$storageSpace['Authors'], $heldEntries); }
    $RecoveryOutcome = 'finished'; }
  else if ($recordWasRead && $recordIsJudged) {
    $RecoveredPath = returnStoredFile($storageSpace, $heldPath, $folderPath, $itemName, $heldFromTrash);
    clearstatcache(TRUE, $heldPath);
    if ($RecoveredPath !== '') $RecoveryOutcome = 'returned';
    else if (!file_exists($heldPath)) $RecoveryOutcome = 'let-go'; }
  else {
    @touch((string)$workFolder);
    errorEntry('A file set aside to be encrypted could not be put back, & is at '.$heldPath.'. Move it back by hand. Nothing takes it away, & the next --storage --encrypt, sweep or page sealing its space tries again to put it back.', 53006, FALSE); }
  // / Once nothing is set aside, what is left is a copy no file needs & a record of nothing. A copy that took a file's place keeps its name.
  if ($RecoveryOutcome !== 'stuck') list ($folderWasTaken, $removalIsJudged) = takeAwayStorageTree((string)$workFolder, '');
  else @unlink((string)$workFolder.DIRECTORY_SEPARATOR.'Copy');
  if ($RecoveryOutcome === 'returned') warningEntry('A file set aside to be encrypted was put back at '.printableText($RecoveredPath, TRUE).', because what was encrypting it stopped.');
  else if ($RecoveryOutcome === 'finished') logEntry('The encrypted copy of '.printableText($RecoveredPath, TRUE).' was in place before what was encrypting it stopped, so the file it took the place of was let go.');
  else if ($RecoveryOutcome === 'let-go') logEntry('A file set aside to be encrypted was let go, because the trash entry that held it was deleted forever meanwhile.');
  else if ($RecoveryOutcome === 'cleared') logEntry('Took away what something encrypting left in '.(string)$workFolder.', which held no file set aside.');
  clearstatcache(TRUE, $heldPath);
  $RecoveryIsJudged = (($RecoveryOutcome === 'stuck') === is_array(@lstat($heldPath)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $heldPath, $folderPath, $itemName, $itemAuthor, $heldStatus, $placedStatus, $placedEntries, $heldEntries, $authorSpace, $recordWasRead, $heldFromTrash, $recordIsJudged, $authorIsJudged, $placedAreWhole, $heldAreWhole, $authorsWereWritten, $folderWasTaken, $removalIsJudged, $copyDevice, $copyInode, $authorsWritten, $authorsForgotten, $storageSpace, $workFolder);
  return array($RecoveryOutcome, $RecoveredPath, $RecoveryIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to see to every folder runs of --storage --encrypt that stopped left in one space's incoming folder, from v5.1.0.
// / Accepts the space & whether nothing is working in it, which only holding its lock says, from v5.1.0, as lockStorageSpace()
// / takes it. Returns the paths files were put back at, the paths of the files that could not be, how many folders were seen to & a
// / sanity check, in that order. A page sealing its space with its user's key sets files aside in the same way, from v5.1.0.
// / Where something may be working, only a folder unchanged for a day is seen to, which nothing that is still working could be using.
// / Returns a sanity check, because recoverEncryptingFolder() returns one for each folder.
function recoverEncryptingFolders($storageSpace, $everyFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReturnedPaths = $StuckPaths = array();
  $FoldersRecovered = 0;
  $RecoveriesAreJudged = TRUE;
  $incomingFolder = $entryName = $workFolder = $recoveryOutcome = $recoveredPath = '';
  $entryNames = $entryStatus = array();
  $recoveryIsJudged = $conversionIsForgotten = FALSE;
  $incomingFolder = (string)($storageSpace['Incoming'] ?? '');
  if ($incomingFolder !== '' && is_dir($incomingFolder) && !is_link($incomingFolder)) $entryNames = @scandir($incomingFolder);
  if (is_array($entryNames)) foreach ($entryNames as $entryName) {
    if (!storageEntryIsEncrypting($entryName)) continue;
    redeclare($workFolder, $incomingFolder.DIRECTORY_SEPARATOR.$entryName);
    clearstatcache(TRUE, $workFolder);
    redeclare($entryStatus, @lstat($workFolder));
    if (!is_array($entryStatus) or ((int)$entryStatus['mode'] & 0170000) !== 0040000 or ($everyFolder !== TRUE && (int)$entryStatus['mtime'] + 86400 > time())) continue;
    list ($recoveryOutcome, $recoveredPath, $recoveryIsJudged) = recoverEncryptingFolder($storageSpace, $workFolder);
    $FoldersRecovered++;
    if (!$recoveryIsJudged) $RecoveriesAreJudged = FALSE;
    if ($recoveryOutcome === 'returned') $ReturnedPaths[] = $recoveredPath;
    else if ($recoveryOutcome === 'stuck') $StuckPaths[] = $workFolder.DIRECTORY_SEPARATOR.'Held'; }
  // / A file put back is what it was before it was set aside, so a personal space walks again from the top to seal it with its user's key.
  if (count($ReturnedPaths) > 0) $conversionIsForgotten = forgetStorageConversion($storageSpace);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $incomingFolder, $entryName, $workFolder, $recoveryOutcome, $recoveredPath, $entryNames, $entryStatus, $recoveryIsJudged, $conversionIsForgotten, $storageSpace, $everyFolder);
  return array($ReturnedPaths, $StuckPaths, $FoldersRecovered, $RecoveriesAreJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put an encrypted copy of a file in the file's place, without a lock, from v5.1.0.
// / Accepts the space, the folder, the file's name, the encrypted copy waiting in the incoming folder, what lstat said of the file as it
// / was read & whether it is what a trash entry holds. Returns what happened, the name the copy was given & where the file it took the
// / place of was set aside, in that order. What happened is placed, changed or failed.
// / The file is renamed into the folder its copy was made in, in the incoming folder, which is one step, & compared there with what was
// / read, by device, inode, size & the time it was last changed. The sweep judges what an incoming folder holds by the time each of its
// / own entries last changed, & that folder's changed as the file was set aside in it, so neither the file nor its copy, which is given
// / the file's time, is ever taken for something left there a day. One that differs is something put at the name since, & goes back, & the copy is let go. The copy is then
// / given the file's name, or a name beside it where a page took the name in the moment between, so nothing is ever replaced, & the
// / time the file was last changed. A copy that cannot be put in place is let go, & the file goes back.
// / Returns a sanity check, because it is longer than 35 lines. A name is given exactly where the copy was placed.
function placeEncryptedStoredFile($storageSpace, $folderPath, $itemName, $incomingPath, $itemStatus, $heldFromTrash) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PlaceOutcome = 'failed';
  $PlacedName = $HeldPath = '';
  $PlaceIsJudged = FALSE;
  $itemPath = $returnedPath = '';
  // / The status is what lstat hands back, which is FALSE until what was set aside is found.
  $heldStatus = FALSE;
  $itemPath = (string)$folderPath.DIRECTORY_SEPARATOR.(string)$itemName;
  $HeldPath = dirname((string)$incomingPath).DIRECTORY_SEPARATOR.'Held';
  if (!is_array($itemStatus) or !@rename($itemPath, $HeldPath)) {
    $PlaceOutcome = 'changed';
    $HeldPath = ''; }
  else {
    clearstatcache(TRUE, $HeldPath);
    $heldStatus = @lstat($HeldPath);
    if (!is_array($heldStatus) or (int)$heldStatus['dev'] !== (int)$itemStatus['dev'] or (int)$heldStatus['ino'] !== (int)$itemStatus['ino'] or (int)$heldStatus['size'] !== (int)$itemStatus['size']
      or (int)$heldStatus['mtime'] !== (int)$itemStatus['mtime'] or (int)$heldStatus['nlink'] !== 1) {
      $returnedPath = returnStoredFile($storageSpace, $HeldPath, $folderPath, $itemName, $heldFromTrash);
      $PlaceOutcome = 'changed';
      $HeldPath = ''; }
    else {
      @touch((string)$incomingPath, (int)$itemStatus['mtime']);
      if (placeStorageItem((string)$incomingPath, (string)$folderPath, (string)$itemName)) $PlacedName = (string)$itemName;
      else if ($heldFromTrash !== TRUE) {
        $PlacedName = freeReturnedName($storageSpace, (string)$folderPath, (string)$itemName);
        if ($PlacedName === '' or !placeStorageItem((string)$incomingPath, (string)$folderPath, $PlacedName)) $PlacedName = ''; }
      if ($PlacedName !== '') $PlaceOutcome = 'placed';
      else {
        // / A folder that is gone was moved, deleted or emptied from the trash while the file was encrypted.
        clearstatcache(TRUE, (string)$folderPath);
        if (!is_dir((string)$folderPath)) $PlaceOutcome = 'changed';
        $returnedPath = returnStoredFile($storageSpace, $HeldPath, $folderPath, $itemName, $heldFromTrash);
        $HeldPath = ''; } } }
  if ($PlaceOutcome !== 'placed') {
    @unlink((string)$incomingPath);
    $PlacedName = ''; }
  $PlaceIsJudged = (($PlaceOutcome === 'placed') === ($PlacedName !== '' && $HeldPath !== ''));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $itemPath, $returnedPath, $heldStatus, $storageSpace, $folderPath, $itemName, $incomingPath, $itemStatus, $heldFromTrash);
  return array($PlaceOutcome, $PlacedName, $HeldPath, $PlaceIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say the name a user gave a file a walk reaches, where it can be read, from v5.1.7.
// / Accepts the space, the folder the file is in & its name on the disk. Returns the name its user gave it.
// / A sealed name is opened under its folder's IV, as shownStorageName() opens it, & a name that is not sealed, or that cannot be opened,
// / is the name on the disk, as what an entry of the trash holds is, which is Item. It says only whether the name says the file is
// / compressed already, so a name that cannot be read costs a try of the file's first chunk.
function storedItemShownName($storageSpace, $folderPath, $diskName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ShownName = '';
  $ivWasRead = $nameIsSealed = FALSE;
  $folderIv = $ivFinding = $openedKeyId = '';
  $ivChanged = 0;
  $ShownName = (string)$diskName;
  if (function_exists('sealedNameTag') && sealedNameTag((string)$diskName) !== '') list ($ivWasRead, $folderIv, $ivFinding, $ivChanged) = readStorageFolderIv((string)$folderPath);
  if ($ivWasRead) list ($ShownName, $nameIsSealed, $openedKeyId) = shownStorageName($storageSpace, $folderIv, (string)$diskName);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ShownName is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $ivWasRead, $nameIsSealed, $folderIv, $ivFinding, $openedKeyId, $ivChanged, $storageSpace, $folderPath, $diskName);
  return $ShownName; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to encrypt one file a library already holds, where it stands, from v5.1.0.
// / Accepts the space it is in, the folder it is in, its name, whether it is what a trash entry holds, what it is encrypted with & the
// / bytes the disk must keep free. Returns what happened, which is encrypted, kept, linked, changed, damaged, disk-full or failed.
// / What it is encrypted with may name keys to Reseal, from v5.1.0, & a file one of them sealed is opened with the one Keys
// / holds for it & encrypted again under the key it is encrypted with, as a file the data key sealed is in a space at the user level.
// / One whose key Keys does not hold failed, because nothing it holds could be read. A file sealed with any other key Known names is
// / kept as it is, as one its user's key sealed is where the data key encrypts.
// / kept means the data key encrypted it already, linked that it has a second name, which encrypting one would leave as it was,
// / changed that something changed it while it was read, damaged that it is a file the data key encrypted that is not whole, &
// / disk-full that the disk would keep less than it must. It is encrypted into a folder of its own in the space's incoming folder, from
// / a handle compared with the name by device & inode, & read again once it is encrypted, so a file that grew, shrank or was changed is never taken for the
// / one encrypted. placeEncryptedStoredFile() puts the copy in its place. No lock is held, so a page may ask for the file at any
// / moment, & finds it or not. In a shared library, the account that added it is recorded again for the copy, which is a file of its
// / own, so who may delete it forever is as it was.
// / A run may stop at any moment, so before the file is set aside, its copy is on the disk & recordEncryptingOrigin() has recorded beside
// / it where the file goes back to, & the folder's name ends .encrypting, which the sweep never takes away. A file that could not be put
// / back keeps that record, so the next run or a sweep tries again. The copy & the record are on the disk before the file is set aside,
// / because PHP has fsync() from 8.1, the oldest PHP this runs on from v5.1.0.
// / From v5.1.7 a file is compressed as it is encrypted, or encrypted again, where what it is encrypted with says Compresses &
// / the name its user gave it, as storedItemShownName() reads it, is not one storageCompressionSkips() skips, & the disk is judged by the
// / most a compressed file of its size takes. A file the data key or a user's key sealed already is kept as it is, compressed or not. A
// / compressed file to be sealed again where PHP's zlib extension is not loaded failed, & is error 53008.
// / Returns a sanity check, because it is longer than 35 lines.
function encryptStoredFile($storageSpace, $folderPath, $itemName, $heldFromTrash, $storageEncryption, $reserveBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileOutcome = 'failed';
  $OutcomeIsJudged = FALSE;
  $itemPath = $incomingPath = $heldPath = $itemAuthor = $fileState = $placedName = $placeOutcome = $workFolder = '';
  // / Each status is what lstat & fstat hand back, which is FALSE until a file is found & opened.
  $itemStatus = $handleStatus = $readStatus = $freeBytes = $leftStatus = FALSE;
  $sourceHandle = $incomingHandle = NULL;
  $encryptionHeader = $placedEntries = $heldEntries = $authorSpace = $resealIds = array();
  $streamWasEncrypted = $streamIsJudged = $authorIsJudged = $placeIsJudged = $placedAreWhole = $heldAreWhole = $authorsWereWritten = $folderWasMade = $copyWasMade = $recordWasWritten = $fileKeyWasOpened = FALSE;
  $bytesWritten = $authorsWritten = $authorsForgotten = 0;
  $fileKey = $resealKeyId = $openFinding = '';
  $compressFile = $streamWasCompressed = FALSE;
  $itemPath = (string)$folderPath.DIRECTORY_SEPARATOR.(string)$itemName;
  clearstatcache(TRUE, $itemPath);
  $itemStatus = @lstat($itemPath);
  if (is_array($itemStatus) && ((int)$itemStatus['mode'] & 0170000) === 0100000 && (int)$itemStatus['nlink'] === 1) $sourceHandle = @fopen($itemPath, 'rb');
  if (is_resource($sourceHandle)) $handleStatus = @fstat($sourceHandle);
  if (is_array($itemStatus) && ((int)$itemStatus['mode'] & 0170000) === 0100000 && (int)$itemStatus['nlink'] !== 1) $FileOutcome = 'linked';
  else if (!is_array($handleStatus) or (int)$handleStatus['dev'] !== (int)$itemStatus['dev'] or (int)$handleStatus['ino'] !== (int)$itemStatus['ino']) $FileOutcome = 'changed';
  else {
    list ($fileState, $encryptionHeader) = classifyEncryptedFile($sourceHandle, (int)$handleStatus['size'], (array)($storageEncryption['Known'] ?? array()));
    $freeBytes = @disk_free_space((string)($storageSpace['Disk'] ?? ''));
    // / A file a key to reseal sealed is opened with that key, to be encrypted again under the key it is encrypted with.
    $resealIds = (isset($storageEncryption['Reseal']) && is_array($storageEncryption['Reseal'])) ? $storageEncryption['Reseal'] : array();
    if ($fileState === 'encrypted') $resealKeyId = (string)($encryptionHeader['KeyId'] ?? '');
    if ($fileState === 'encrypted' && in_array($resealKeyId, $resealIds, TRUE) && $resealKeyId !== (string)($storageEncryption['KeyId'] ?? '')) {
      if (isset($storageEncryption['Keys'][$resealKeyId])) list ($fileKeyWasOpened, $fileKey, $openFinding) = openFileKey($encryptionHeader, (string)$storageEncryption['Keys'][$resealKeyId], $resealKeyId);
      $fileState = $fileKeyWasOpened ? 'reseal' : ($openFinding === 'damaged' ? 'damaged' : 'unopened'); }
    // / From v5.1.7 a compressed file this PHP cannot read cannot be sealed again, which error 53008 says.
    if ($fileState === 'reseal' && storedFileNeedsCompression($encryptionHeader, $itemPath)) $fileState = 'unopened';
    $compressFile = (($fileState === 'plain' or $fileState === 'reseal') && !empty($storageEncryption['Compresses']) && !storageCompressionSkips(storedItemShownName($storageSpace, $folderPath, $itemName)));
    if ($fileState === 'unopened') $FileOutcome = 'failed';
    else if ($fileState === 'encrypted') $FileOutcome = 'kept';
    else if ($fileState === 'damaged') $FileOutcome = 'damaged';
    else if ($freeBytes !== FALSE && (float)$freeBytes - ($compressFile ? compressedFileBytesAtMost((int)$handleStatus['size']) : encryptedFileBytes((int)$handleStatus['size'])) < (float)$reserveBytes) $FileOutcome = 'disk-full';
    else {
      // / The copy is made in a folder of its own, which the file is set aside in too, so nothing the sweep judges by its time is old.
      $workFolder = incomingStoragePath((string)($storageSpace['Incoming'] ?? '')).'.encrypting';
      $folderWasMade = @mkdir($workFolder, 0700);
      if ($folderWasMade) $incomingHandle = @fopen($workFolder.DIRECTORY_SEPARATOR.'Copy', 'xb');
      $copyWasMade = is_resource($incomingHandle);
      if ($copyWasMade) $incomingPath = $workFolder.DIRECTORY_SEPARATOR.'Copy';
      if ($copyWasMade && @fseek($sourceHandle, 0) === 0) {
        @chmod($incomingPath, 0600);
        if ($fileState === 'reseal' && $compressFile) list ($streamWasEncrypted, $bytesWritten, $streamIsJudged, $streamWasCompressed) = recompressFileStream($sourceHandle, $encryptionHeader, $fileKey, $incomingHandle,
          (string)$storageEncryption['DataKey'], (string)$storageEncryption['KeyId']);
        else if ($fileState === 'reseal') list ($streamWasEncrypted, $bytesWritten, $streamIsJudged) = reencryptFileStream($sourceHandle, $encryptionHeader, $fileKey, $incomingHandle, (string)$storageEncryption['DataKey'], (string)$storageEncryption['KeyId']);
        else if ($compressFile) list ($streamWasEncrypted, $bytesWritten, $streamIsJudged, $streamWasCompressed) = compressFileStream($sourceHandle, (int)$handleStatus['size'], $incomingHandle, (string)$storageEncryption['DataKey'],
          (string)$storageEncryption['KeyId']);
        else list ($streamWasEncrypted, $bytesWritten, $streamIsJudged) = encryptFileStream($sourceHandle, (int)$handleStatus['size'], $incomingHandle, (string)$storageEncryption['DataKey'], (string)$storageEncryption['KeyId']); }
      // / The copy is on the disk before the file it takes the place of is let go, so a power cut a moment later cannot take both.
      if ($streamWasEncrypted && function_exists('fsync') && !@fsync($incomingHandle)) $streamWasEncrypted = FALSE;
      if (is_resource($incomingHandle) && !fclose($incomingHandle)) $streamWasEncrypted = FALSE;
      $readStatus = @fstat($sourceHandle);
      if (!is_array($readStatus) or (int)$readStatus['size'] !== (int)$itemStatus['size'] or (int)$readStatus['mtime'] !== (int)$itemStatus['mtime']) $FileOutcome = 'changed';
      else if ($streamWasEncrypted && $streamIsJudged) {
        $recordWasWritten = recordEncryptingOrigin($storageSpace, $workFolder, $folderPath, $itemName, $heldFromTrash);
        if (!$recordWasWritten) warningEntry('The file '.printableText($itemPath, TRUE).' was not encrypted, because where it is could not be recorded in '.$workFolder.', which it would be set aside in.'); }
      if ($recordWasWritten) {
        if ((string)($storageSpace['Authors'] ?? '') !== '') list ($itemAuthor, $authorIsJudged) = readStorageAuthor($storageSpace, $itemPath);
        list ($placeOutcome, $placedName, $heldPath, $placeIsJudged) = placeEncryptedStoredFile($storageSpace, $folderPath, $itemName, $incomingPath, $itemStatus, $heldFromTrash);
        $FileOutcome = ($placeOutcome === 'placed' && $placeIsJudged) ? 'encrypted' : $placeOutcome;
        $incomingPath = ''; }
      if ($incomingPath !== '') @unlink($incomingPath); } }
  if (is_resource($sourceHandle)) fclose($sourceHandle);
  if ($FileOutcome === 'encrypted' && $placedName !== (string)$itemName) warningEntry('A file was put back beside where it was as '.printableText((string)$folderPath.DIRECTORY_SEPARATOR.$placedName, TRUE).', encrypted, because something took its name while it was encrypted.');
  // / The copy is a file of its own, so the account that added the file is recorded for it, & the record of the file is let go with it.
  if ($FileOutcome === 'encrypted' && (string)($storageSpace['Authors'] ?? '') !== '') {
    $authorSpace = $storageSpace;
    $authorSpace['Account'] = ($authorIsJudged) ? $itemAuthor : '';
    list ($placedAreWhole, $placedEntries) = storageTreeEntries((string)$folderPath.DIRECTORY_SEPARATOR.$placedName);
    if ($authorSpace['Account'] !== '') list ($authorsWereWritten, $authorsWritten) = writeStorageAuthors($authorSpace, $placedEntries);
    list ($heldAreWhole, $heldEntries) = storageTreeEntries($heldPath);
    $authorsForgotten = forgetStorageAuthors((string)$storageSpace['Authors'], $heldEntries); }
  if ($FileOutcome === 'encrypted') @unlink($heldPath);
  // / The record goes once nothing is set aside, & the folder once nothing is left in it. One that still holds a file that could not be
  // / put back keeps both, as error 53006 says, so the next run or a sweep can put it back.
  if ($workFolder !== '') clearstatcache(TRUE, $workFolder.DIRECTORY_SEPARATOR.'Held');
  if ($workFolder !== '') $leftStatus = @lstat($workFolder.DIRECTORY_SEPARATOR.'Held');
  if ($recordWasWritten && !is_array($leftStatus)) @unlink($workFolder.DIRECTORY_SEPARATOR.'Record.json');
  if ($folderWasMade) @rmdir($workFolder);
  $OutcomeIsJudged = in_array($FileOutcome, array('encrypted', 'kept', 'linked', 'changed', 'damaged', 'disk-full', 'failed'), TRUE);
  if ($fileKeyWasOpened) shredEncryptionBytes($fileKey);
  purgeSensitiveMemory($EnableMemoryProtection, $resealIds, $fileKeyWasOpened, $fileKey, $resealKeyId, $openFinding, $compressFile, $streamWasCompressed);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $itemPath, $incomingPath, $heldPath, $itemAuthor, $fileState, $placedName, $placeOutcome, $workFolder, $folderWasMade, $copyWasMade, $recordWasWritten, $itemStatus, $handleStatus, $readStatus, $freeBytes, $leftStatus, $sourceHandle, $incomingHandle, $encryptionHeader, $placedEntries, $heldEntries, $authorSpace, $streamWasEncrypted, $streamIsJudged, $authorIsJudged, $placeIsJudged, $placedAreWhole, $heldAreWhole, $authorsWereWritten, $bytesWritten, $authorsWritten, $authorsForgotten, $storageSpace, $folderPath, $itemName, $heldFromTrash, $storageEncryption, $reserveBytes);
  return array($FileOutcome, $OutcomeIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to encrypt every file in a folder of a space & everything in it, from v5.1.0.
// / Accepts the space, the folder, whether what it holds is held by trash entries, what each file is encrypted with & the bytes the
// / disk must keep free. Returns how many files were encrypted, how many already were, the paths of those passed over, each with why,
// / how many failed & whether it stopped because the disk was full, in that order.
// / A link is never followed, a folder on another disk is passed over, as storageTreeEntries() passes one over, & the folder
// / storageKeptName() names at the top of a shared library is never walked. The tree is walked with a list rather than by calling
// / itself, so a deep tree cannot exhaust the stack.
// / From v5.1.0 the names in each folder are sealed before it is walked, as sealStorageFolderNames() seals them, where the
// / space carries the key a new name is sealed with in Names, & it returns how many names were sealed & how many could have been & were
// / not as well, after the six it returned before. The IV each folder keeps is never encrypted, because it is the folder's own.
// / Returns a sanity check, because it is longer than 35 lines.
function encryptStorageFolder($storageSpace, $treePath, $heldFromTrash, $storageEncryption, $reserveBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FilesEncrypted = $FilesKept = $FilesFailed = $NamesSealed = $NamesFailed = 0;
  $FilesPassedOver = array();
  $DiskIsFull = $FolderIsJudged = FALSE;
  $foldersToVisit = $folderNames = $entryStatus = $treeStatus = array();
  $folderPath = $entryName = $entryPath = $fileOutcome = '';
  $outcomeIsJudged = $namesAreJudged = FALSE;
  $treeDevice = $namesSealed = $namesFailed = -1;
  clearstatcache(TRUE, (string)$treePath);
  $treeStatus = @lstat((string)$treePath);
  if (is_array($treeStatus) && ((int)$treeStatus['mode'] & 0170000) === 0040000) {
    $treeDevice = (int)$treeStatus['dev'];
    $foldersToVisit = array((string)$treePath); }
  while (count($foldersToVisit) > 0 && !$DiskIsFull) {
    redeclare($folderPath, array_pop($foldersToVisit));
    list ($namesSealed, $namesFailed, $namesAreJudged) = sealStorageFolderNames($storageSpace, $folderPath, ($folderPath === (string)$treePath && $heldFromTrash !== TRUE && (string)($storageSpace['Kind'] ?? '') === 'shared'));
    $NamesSealed += $namesSealed;
    $NamesFailed += $namesFailed + ($namesAreJudged ? 0 : 1);
    redeclare($folderNames, @scandir($folderPath));
    if (!is_array($folderNames)) $FilesFailed++;
    else foreach ($folderNames as $entryName) {
      if ($entryName === '.' or $entryName === '..' or $entryName === storageIvName() or $DiskIsFull) continue;
      if ($folderPath === (string)$treePath && $heldFromTrash !== TRUE && storageNameIsKept($storageSpace, array(), $entryName)) continue;
      redeclare($entryPath, $folderPath.DIRECTORY_SEPARATOR.$entryName);
      redeclare($entryStatus, @lstat($entryPath));
      if (!is_array($entryStatus)) continue;
      else if (((int)$entryStatus['mode'] & 0170000) === 0040000 && (int)$entryStatus['dev'] === $treeDevice) $foldersToVisit[] = $entryPath;
      else if (((int)$entryStatus['mode'] & 0170000) === 0040000) $FilesPassedOver[] = array('Path' => $entryPath, 'Why' => 'another-disk');
      else if (((int)$entryStatus['mode'] & 0170000) === 0100000) {
        list ($fileOutcome, $outcomeIsJudged) = encryptStoredFile($storageSpace, $folderPath, $entryName, $heldFromTrash, $storageEncryption, $reserveBytes);
        if (!$outcomeIsJudged) $FilesFailed++;
        else if ($fileOutcome === 'encrypted') $FilesEncrypted++;
        else if ($fileOutcome === 'kept') $FilesKept++;
        else if ($fileOutcome === 'disk-full') $DiskIsFull = TRUE;
        else if ($fileOutcome === 'failed') $FilesFailed++;
        else $FilesPassedOver[] = array('Path' => $entryPath, 'Why' => $fileOutcome); } } }
  // / A walk that did not stop for want of room went through every folder it found.
  $FolderIsJudged = (($DiskIsFull or count($foldersToVisit) === 0) && $NamesSealed >= 0 && $NamesFailed >= 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $foldersToVisit, $folderNames, $entryStatus, $treeStatus, $folderPath, $entryName, $entryPath, $fileOutcome, $outcomeIsJudged, $namesAreJudged, $treeDevice, $namesSealed, $namesFailed,
    $storageSpace, $treePath, $heldFromTrash, $storageEncryption, $reserveBytes);
  return array($FilesEncrypted, $FilesKept, $FilesPassedOver, $FilesFailed, $DiskIsFull, $FolderIsJudged, $NamesSealed, $NamesFailed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the lock whatever encrypts what a space holds takes, from v5.1.0.
// / Accepts the space. Returns the path, or an empty string for a space with no incoming folder.
// / It is Encrypting.lock beside the space's incoming folder, which is in the space's own folder, or in the folder storageKeptName() names
// / at the top of a shared library, so no user may name it.
function storageSpaceLockPath($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LockPath = '';
  if ((string)($storageSpace['Incoming'] ?? '') !== '') $LockPath = dirname((string)$storageSpace['Incoming']).DIRECTORY_SEPARATOR.'Encrypting.lock';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace);
  return $LockPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take the lock whatever encrypts what a space holds takes, from v5.1.0.
// / Accepts the space & whether to wait for it. Returns the handle that holds it, which is not a resource where it was not taken.
// / One thing at a time encrypts what a space holds, so a folder a file is set aside in is never seen to while whatever set it aside may
// / still be working there. --storage --encrypt waits for it, & a page asking for its space to be converted & a sweep do not. The lock
// / is made where it is missing, beside the space's incoming folder, & one at a name that is a link is never opened.
function lockStorageSpace($storageSpace, $waitForIt) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LockHandle = NULL;
  $lockPath = '';
  $lockWasTaken = FALSE;
  $lockPath = storageSpaceLockPath($storageSpace);
  if ($lockPath !== '') clearstatcache(TRUE, $lockPath);
  if ($lockPath !== '' && is_dir(dirname($lockPath)) && !is_link(dirname($lockPath)) && !is_link($lockPath)) $LockHandle = @fopen($lockPath, 'c');
  if (is_resource($LockHandle)) {
    @chmod($lockPath, 0600);
    $lockWasTaken = flock($LockHandle, ($waitForIt === TRUE) ? LOCK_EX : (LOCK_EX | LOCK_NB));
    if (!$lockWasTaken) {
      fclose($LockHandle);
      $LockHandle = NULL; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LockHandle is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $lockPath, $lockWasTaken, $storageSpace, $waitForIt);
  return $LockHandle; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take the lock lockStorageSpace() takes, trying again for about two seconds, from v5.1.8.
// / Accepts the space. Returns the handle that holds it, which is not a resource where it could not be taken.
// / A page may wait for whatever sets one file aside, & never for all --storage --encrypt does, so it is tried 100 times 20 ms apart.
function waitForStorageSpace($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LockHandle = NULL;
  $lockTries = 0;
  while (!is_resource($LockHandle) && $lockTries < 100) {
    if ($lockTries > 0) usleep(20000);
    $lockTries++;
    redeclare($LockHandle, lockStorageSpace($storageSpace, FALSE)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LockHandle is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $lockTries, $storageSpace);
  return $LockHandle; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to let go of the lock lockStorageSpace() took, from v5.1.0.
// / Accepts the handle. Returns TRUE where there was a lock to let go of.
function releaseStorageSpace($lockHandle) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LockWasReleased = FALSE;
  if (is_resource($lockHandle)) {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
    $LockWasReleased = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $lockHandle);
  return $LockWasReleased; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the file a personal space records how far converting it to its level got in, from v5.1.0.
// / Accepts the space. Returns the path, which is Conversion in the space's own folder, or an empty string for a shared space.
function storageConversionPath($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConversionPath = '';
  if ((string)($storageSpace['Kind'] ?? '') === 'personal' && (string)($storageSpace['Incoming'] ?? '') !== '') $ConversionPath = dirname((string)$storageSpace['Incoming']).DIRECTORY_SEPARATOR.'Conversion';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace);
  return $ConversionPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the record of how far converting a personal space got, & the level it was converted to, from v5.1.0.
// / Accepts the space. Returns whether the record is whole, its level, whether everything in the space was at that level when it was
// / last walked, where the next walk is, the names of the file it begins after, from there down, & whether the walk passed nothing
// / over that might be converted yet, in that order. Where it is is Files or Trash.
// / Its level is install or user. A record that names none, as an application's did before the Engine recorded a level, is at the user level,
// / because sealing with its user's key was the only conversion then. A space with no record, or with one that is not what writeStorageConversion() writes,
// / is not whole, & nothing is read from it. Each name is kept in hexadecimal, so none is ever read as anything but a name.
// / From v5.1.0 it returns whether the walk that wrote it sealed names as well, after the six it returned before, which a
// / record written before names were sealed did not, so its space is walked again from the top to seal them.
function readStorageConversionRecord($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordIsWhole = $ConversionIsDone = $NamesAreSealed = FALSE;
  $RecordLevel = '';
  $ConversionPlace = 'Files';
  $ConversionNames = array();
  $ConversionIsClean = TRUE;
  $conversionPath = $recordText = $readNotice = $hexName = $recordedLevel = '';
  $recordWasLoaded = $namesAreWhole = FALSE;
  $conversionRecord = NULL;
  $readNames = $recordKeys = array();
  $conversionPath = storageConversionPath($storageSpace);
  if ($conversionPath !== '') {
    clearstatcache(TRUE, $conversionPath);
    if (file_exists($conversionPath) or is_link($conversionPath)) list ($recordWasLoaded, $recordText, $readNotice) = readFileWithoutFollowing($conversionPath, 131072); }
  if ($recordWasLoaded) $conversionRecord = json_decode((string)$recordText, TRUE, 4);
  if (is_array($conversionRecord)) $recordKeys = array_keys($conversionRecord);
  if ($recordKeys === array('Done', 'Place', 'Names', 'Clean')) $recordedLevel = 'user';
  else if ($recordKeys === array('Level', 'Done', 'Place', 'Names', 'Clean') && in_array($conversionRecord['Level'], array('install', 'user'), TRUE)) $recordedLevel = (string)$conversionRecord['Level'];
  else if ($recordKeys === array('Level', 'Done', 'Place', 'Names', 'Clean', 'Sealed') && in_array($conversionRecord['Level'], array('install', 'user'), TRUE) && $conversionRecord['Sealed'] === TRUE)
    list ($recordedLevel, $NamesAreSealed) = array((string)$conversionRecord['Level'], TRUE);
  if ($recordedLevel !== '' && is_bool($conversionRecord['Done']) && is_bool($conversionRecord['Clean']) && in_array($conversionRecord['Place'], array('Files', 'Trash'), TRUE)
    && is_array($conversionRecord['Names']) && count($conversionRecord['Names']) <= 256) {
    $namesAreWhole = TRUE;
    foreach ($conversionRecord['Names'] as $hexName) {
      if (!is_string($hexName) or preg_match('/^(?:[a-f0-9]{2}){1,255}$/D', $hexName) !== 1) $namesAreWhole = FALSE;
      else $readNames[] = (string)hex2bin($hexName); } }
  if ($namesAreWhole) list ($RecordIsWhole, $RecordLevel, $ConversionIsDone, $ConversionPlace, $ConversionNames, $ConversionIsClean) = array(TRUE, $recordedLevel, $conversionRecord['Done'], $conversionRecord['Place'], $readNames,
    $conversionRecord['Clean']);
  if (!$RecordIsWhole) $NamesAreSealed = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RecordIsWhole, $RecordLevel, $ConversionIsDone, $ConversionPlace, $ConversionNames, $ConversionIsClean & $NamesAreSealed are not
  // / purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $conversionPath, $recordText, $readNotice, $hexName, $recordedLevel, $recordWasLoaded, $namesAreWhole, $conversionRecord, $readNames, $recordKeys, $storageSpace);
  return array($RecordIsWhole, $RecordLevel, $ConversionIsDone, $ConversionPlace, $ConversionNames, $ConversionIsClean, $NamesAreSealed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read how far converting a personal space to its level got, from v5.1.0.
// / Accepts the space. Returns whether everything in it was at its level when it was last walked, where the next walk is, the names of the
// / file it begins after, from there down, & whether the walk passed nothing over that might be converted yet, in that order. Where it
// / is is Files or Trash. A space whose record is not whole is walked from the top, so a damaged record costs a walk & nothing else.
// / From v5.1.0 a record of another level than the space's says nothing of this one, so that space is walked from the top too.
// / From v5.1.0 so is a record of a walk that did not seal names, as every one written before names were sealed did not.
function readStorageConversion($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConversionIsDone = FALSE;
  $ConversionPlace = 'Files';
  $ConversionNames = array();
  $ConversionIsClean = TRUE;
  $recordIsWhole = $namesAreSealed = FALSE;
  $recordLevel = '';
  list ($recordIsWhole, $recordLevel, $ConversionIsDone, $ConversionPlace, $ConversionNames, $ConversionIsClean, $namesAreSealed) = readStorageConversionRecord($storageSpace);
  if (!$recordIsWhole or !$namesAreSealed or $recordLevel !== (string)($storageSpace['Level'] ?? 'none')) list ($ConversionIsDone, $ConversionPlace, $ConversionNames, $ConversionIsClean) = array(FALSE, 'Files', array(), TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ConversionIsDone, $ConversionPlace, $ConversionNames & $ConversionIsClean are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $recordIsWhole, $namesAreSealed, $recordLevel, $storageSpace);
  return array($ConversionIsDone, $ConversionPlace, $ConversionNames, $ConversionIsClean); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say the level a personal space's record of conversion names, from v5.1.0.
// / Accepts the space. Returns install or user, or an empty string where the space keeps no record that is whole.
function storageConversionLevel($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordLevel = '';
  $recordIsWhole = $conversionIsDone = $conversionIsClean = FALSE;
  $conversionPlace = $recordLevel = '';
  $conversionNames = array();
  list ($recordIsWhole, $recordLevel, $conversionIsDone, $conversionPlace, $conversionNames, $conversionIsClean) = readStorageConversionRecord($storageSpace);
  if ($recordIsWhole) $RecordLevel = $recordLevel;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RecordLevel is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $recordIsWhole, $conversionIsDone, $conversionIsClean, $conversionPlace, $recordLevel, $conversionNames, $storageSpace);
  return $RecordLevel; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to record how far converting a personal space to its level got, from v5.1.0.
// / Accepts the space, whether everything in it is at its level, where the next walk is, the names of the file it begins after & whether
// / the walk passed nothing over that might be converted yet. Returns TRUE when it was recorded.
// / The record names the space's level, from v5.1.0, which is install or user, because nothing is converted at none. It is
// / written whole by writeStorageRecord(), & a record lost costs a walk from the top, so it is not handed to the disk before it takes
// / its name. One is never written where a link is at its name. From v5.1.0 it says the walk sealed names too, as Sealed.
function writeStorageConversion($storageSpace, $conversionIsDone, $conversionPlace, $conversionNames, $conversionIsClean) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConversionWasRecorded = FALSE;
  $conversionPath = $recordText = $conversionName = $spaceLevel = '';
  $hexNames = array();
  $conversionPath = storageConversionPath($storageSpace);
  $spaceLevel = (string)($storageSpace['Level'] ?? 'none');
  if (is_array($conversionNames)) foreach ($conversionNames as $conversionName) $hexNames[] = bin2hex((string)$conversionName);
  $recordText = (string)json_encode(array('Level' => $spaceLevel, 'Done' => ($conversionIsDone === TRUE), 'Place' => ($conversionPlace === 'Trash' ? 'Trash' : 'Files'), 'Names' => $hexNames, 'Clean' => ($conversionIsClean === TRUE),
    'Sealed' => TRUE));
  if ($conversionPath !== '' && $recordText !== '' && in_array($spaceLevel, array('install', 'user'), TRUE) && count($hexNames) <= 256 && !is_link($conversionPath)) $ConversionWasRecorded = writeStorageRecord($conversionPath, $recordText, FALSE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ConversionWasRecorded is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $conversionPath, $recordText, $conversionName, $spaceLevel, $hexNames, $storageSpace, $conversionIsDone, $conversionPlace, $conversionNames, $conversionIsClean);
  return $ConversionWasRecorded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to let go of what a personal space recorded of converting it to its level, from v5.1.0.
// / Accepts the space. Returns TRUE when no record is left.
// / Something its level does not seal may be in it now, as a file written while it was at a lower level, one a sweep put back or one
// / --storage --encrypt encrypted with the data key where it is at the user level, so its next walk begins at the top.
function forgetStorageConversion($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConversionIsForgotten = FALSE;
  $conversionPath = '';
  $conversionPath = storageConversionPath($storageSpace);
  if ($conversionPath !== '') clearstatcache(TRUE, $conversionPath);
  if ($conversionPath === '' or (!file_exists($conversionPath) && !is_link($conversionPath))) $ConversionIsForgotten = TRUE;
  else $ConversionIsForgotten = (@unlink($conversionPath) or (!file_exists($conversionPath) && !is_link($conversionPath)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $conversionPath, $storageSpace);
  return $ConversionIsForgotten; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to let go of what a personal space recorded of converting it, where a listing found something its walk would convert,
// / from v5.1.0.
// / Accepts the space & what was found, as the beginning of a sentence. Returns whether the space is still recorded as converted & whether
// / the record was let go, in that order.
// / Nothing the Storage Core writes leaves such a thing in a space recorded as converted, so something else put it there, & it is a warning.
// / With the record let go, its user's page walks the space again from the top & converts it. A record that cannot be let go leaves the
// / space as it is until it can be, which is a warning that names the folder the web server account must be able to write.
function forgetConversionFor($storageSpace, $foundText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConversionIsDone = TRUE;
  $ConversionIsForgotten = FALSE;
  $libraryText = $levelText = $conversionPath = '';
  $libraryText = printableText((string)($storageSpace['Library'] ?? ''), TRUE);
  $levelText = (string)($storageSpace['Level'] ?? 'none');
  $conversionPath = storageConversionPath($storageSpace);
  $ConversionIsForgotten = forgetStorageConversion($storageSpace);
  if ($ConversionIsForgotten) {
    $ConversionIsDone = FALSE;
    warningEntry((string)$foundText.' was found in a space of the library '.$libraryText.', which was recorded as encrypted at the '.$levelText.' level, so the record was let go & its user\'s page encrypts the space again.'); }
  else warningEntry((string)$foundText.' was found in a space of the library '.$libraryText.', which was recorded as encrypted at the '.$levelText.' level, but the record, '.printableText($conversionPath, TRUE).', could not be let go, so the space is not encrypted again until it can be. The web server account must be able to write '.printableText(dirname($conversionPath), TRUE).'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ConversionIsDone & $ConversionIsForgotten are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryText, $levelText, $conversionPath, $storageSpace, $foundText);
  return array($ConversionIsDone, $ConversionIsForgotten); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to let go of what a personal space recorded of converting it, where a listing found a plain file its walk would encrypt,
// / from v5.1.0.
// / Accepts the space. Returns whether the space is still recorded as converted & whether the record was let go, in that order.
// / Nothing the Storage Core writes leaves such a file in a space recorded as converted, so something else put it there, & it is a warning.
// / With the record let go, its user's page walks the space again from the top & encrypts it. A record that cannot be let go leaves
// / the space as it is until it can be, which is a warning that names the folder the web server account must be able to write.
// / From v5.1.0 forgetConversionFor() lets it go.
function forgetConversionForUnsealed($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConversionIsDone = TRUE;
  $ConversionIsForgotten = FALSE;
  list ($ConversionIsDone, $ConversionIsForgotten) = forgetConversionFor($storageSpace, 'A file that is not encrypted');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ConversionIsDone & $ConversionIsForgotten are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace);
  return array($ConversionIsDone, $ConversionIsForgotten); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to let go of what a personal space recorded of converting it, where a listing found a name its walk would seal, from
// / v5.1.0.
// / Accepts the space. Returns whether the space is still recorded as converted & whether the record was let go, in that order, as
// / forgetConversionFor() lets it go, so its user's page walks the space again & seals the name.
function forgetConversionForNames($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConversionIsDone = TRUE;
  $ConversionIsForgotten = FALSE;
  list ($ConversionIsDone, $ConversionIsForgotten) = forgetConversionFor($storageSpace, 'A name that is not sealed');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ConversionIsDone & $ConversionIsForgotten are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace);
  return array($ConversionIsDone, $ConversionIsForgotten); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what converting a space to its level does to a file, for a message, from v5.1.0.
// / Accepts the space. Returns sealed with its user's key where it is at the user level, & encrypted with the data key otherwise.
function storageSealingText($storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SealingText = '';
  $SealingText = ((string)($storageSpace['Level'] ?? 'none') === 'user') ? 'sealed with its user\'s key' : 'encrypted with the data key';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SealingText is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSpace);
  return $SealingText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the names a folder holds, in the order of their bytes, from v5.1.0.
// / Accepts the folder. Returns whether it was read & the names, in that order.
// / The order is the same on every host & in every language, so a walk that stops can begin again after the last name it reached.
function storageNamesInOrder($folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderWasRead = FALSE;
  $FolderNames = array();
  $readNames = array();
  $readName = '';
  $readNames = @scandir((string)$folderPath, SCANDIR_SORT_NONE);
  if (is_array($readNames)) {
    foreach ($readNames as $readName) if ($readName !== '.' && $readName !== '..') $FolderNames[] = (string)$readName;
    sort($FolderNames, SORT_STRING);
    $FolderWasRead = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FolderWasRead & $FolderNames are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $readNames, $readName, $folderPath);
  return array($FolderWasRead, $FolderNames); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the next files a folder of a space & everything in it hold after one, in the order a walk of it meets them, sealing
// / the names in each folder it lists first, from v5.1.0.
// / Accepts the space, the folder, the names of the file to begin after, from the folder down, the most files to list & how many folders
// / down from the folder a name is first sealed, or -1 for none. Returns whether every folder it met could be read, the files, each as its
// / names from the folder down, whether the walk reached the end & how many names could have been sealed & were not, in that order.
// / Each folder is walked in the order storageNamesInOrder() gives, folders & files together, so a walk that stops can begin again after
// / the last file it listed, whatever was added or taken away since. A name on the way that is gone is begun after as though it were
// / there. A link is never followed, a folder on another disk is passed over, & only files are listed. A folder that is not there holds
// / nothing. The tree is walked with a list rather than by calling itself, so a deep tree cannot exhaust the stack.
// / Each folder at that depth or below has its names sealed by sealStorageFolderNames() before it is listed, so every name a walk lists &
// / records where it got to is the one it keeps, & a walk begun again finds it. The IV each folder keeps is never listed, because it is
// / the folder's own, & no user's file.
// / Returns a sanity check, because it is longer than 35 lines. The walk reached the end exactly where nothing is left to walk.
function storageFilesAfterIn($storageSpace, $treePath, $afterNames, $fileLimit, $sealDepth) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FoldersWereRead = TRUE;
  $TreeFiles = array();
  $WalkReachedEnd = FALSE;
  $NamesFailed = 0;
  $walkFrames = $folderNames = $frameNames = $afterList = array();
  $namesSealed = $namesFailed = 0;
  $namesAreJudged = $atSharedTop = FALSE;
  // / Each status is what lstat hands back, which is FALSE until a name is found.
  $treeStatus = $entryStatus = FALSE;
  $framePath = $entryName = $entryPath = '';
  $frameIndex = $entryIndex = $depthIndex = 0;
  $treeDevice = -1;
  $folderWasRead = $walkIsPlaced = FALSE;
  $afterList = is_array($afterNames) ? array_values($afterNames) : array();
  clearstatcache(TRUE, (string)$treePath);
  $treeStatus = @lstat((string)$treePath);
  if (!is_array($treeStatus)) $walkIsPlaced = TRUE;
  else if (((int)$treeStatus['mode'] & 0170000) !== 0040000) list ($FoldersWereRead, $walkIsPlaced) = array(FALSE, TRUE);
  else $treeDevice = (int)$treeStatus['dev'];
  // / The walk is placed again along the names it last reached, a folder at a time, & each folder goes on after the name it was on.
  list ($framePath, $frameNames) = array((string)$treePath, array());
  for ($depthIndex = 0; !$walkIsPlaced; $depthIndex++) {
    // / A folder's names are sealed before it is listed, so the walk is placed again along the names it keeps.
    if ((int)$sealDepth >= 0 && $depthIndex >= (int)$sealDepth) {
      redeclare($atSharedTop, ($depthIndex === 0 && (string)($storageSpace['Kind'] ?? '') === 'shared' && (string)$treePath === (string)($storageSpace['Tree'] ?? '')));
      list ($namesSealed, $namesFailed, $namesAreJudged) = sealStorageFolderNames($storageSpace, $framePath, $atSharedTop);
      $NamesFailed += $namesFailed; }
    list ($folderWasRead, $folderNames) = storageNamesInOrder($framePath);
    if (!$folderWasRead) list ($FoldersWereRead, $walkIsPlaced) = array(FALSE, TRUE);
    else if ($depthIndex >= count($afterList)) {
      $walkFrames[] = array('Path' => $framePath, 'Names' => $frameNames, 'Entries' => $folderNames, 'Index' => 0);
      $walkIsPlaced = TRUE; }
    else {
      for ($entryIndex = 0; $entryIndex < count($folderNames) && strcmp($folderNames[$entryIndex], (string)$afterList[$depthIndex]) < 0; $entryIndex++);
      redeclare($entryStatus, ($entryIndex < count($folderNames) && $folderNames[$entryIndex] === (string)$afterList[$depthIndex]) ? @lstat($framePath.DIRECTORY_SEPARATOR.$folderNames[$entryIndex]) : FALSE);
      $walkFrames[] = array('Path' => $framePath, 'Names' => $frameNames, 'Entries' => $folderNames, 'Index' => ($entryIndex + (is_array($entryStatus) ? 1 : 0)));
      if (is_array($entryStatus) && $depthIndex < count($afterList) - 1 && ((int)$entryStatus['mode'] & 0170000) === 0040000 && (int)$entryStatus['dev'] === $treeDevice) {
        $framePath .= DIRECTORY_SEPARATOR.$folderNames[$entryIndex];
        $frameNames[] = $folderNames[$entryIndex]; }
      else $walkIsPlaced = TRUE; } }
  while (count($walkFrames) > 0 && count($TreeFiles) < (int)$fileLimit) {
    $frameIndex = count($walkFrames) - 1;
    if ($walkFrames[$frameIndex]['Index'] >= count($walkFrames[$frameIndex]['Entries'])) {
      array_pop($walkFrames);
      continue; }
    redeclare($entryName, (string)$walkFrames[$frameIndex]['Entries'][$walkFrames[$frameIndex]['Index']]);
    $walkFrames[$frameIndex]['Index']++;
    if ($entryName === storageIvName()) continue;
    redeclare($entryPath, $walkFrames[$frameIndex]['Path'].DIRECTORY_SEPARATOR.$entryName);
    redeclare($entryStatus, @lstat($entryPath));
    if (!is_array($entryStatus)) continue;
    else if (((int)$entryStatus['mode'] & 0170000) === 0100000) $TreeFiles[] = array_merge($walkFrames[$frameIndex]['Names'], array($entryName));
    else if (((int)$entryStatus['mode'] & 0170000) === 0040000 && (int)$entryStatus['dev'] === $treeDevice) {
      if ((int)$sealDepth >= 0 && count($walkFrames[$frameIndex]['Names']) + 1 >= (int)$sealDepth) {
        list ($namesSealed, $namesFailed, $namesAreJudged) = sealStorageFolderNames($storageSpace, $entryPath, FALSE);
        $NamesFailed += $namesFailed; }
      list ($folderWasRead, $folderNames) = storageNamesInOrder($entryPath);
      if (!$folderWasRead) $FoldersWereRead = FALSE;
      else $walkFrames[] = array('Path' => $entryPath, 'Names' => array_merge($walkFrames[$frameIndex]['Names'], array($entryName)), 'Entries' => $folderNames, 'Index' => 0); } }
  $WalkReachedEnd = (count($walkFrames) === 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FoldersWereRead, $TreeFiles, $WalkReachedEnd & $NamesFailed are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $walkFrames, $folderNames, $frameNames, $afterList, $treeStatus, $entryStatus, $framePath, $entryName, $entryPath, $frameIndex, $entryIndex, $depthIndex, $treeDevice,
    $folderWasRead, $walkIsPlaced, $namesSealed, $namesFailed, $namesAreJudged, $atSharedTop, $storageSpace, $treePath, $afterNames, $fileLimit, $sealDepth);
  return array($FoldersWereRead, $TreeFiles, $WalkReachedEnd, $NamesFailed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the next files a folder & everything in it hold after one, in the order a walk of it meets them, from v5.1.0.
// / Accepts the folder, the names of the file to begin after, from the folder down, & the most files to list. Returns whether every folder
// / it met could be read, the files, each as its names from the folder down, & whether the walk reached the end, in that order.
// / Each folder is walked in the order storageNamesInOrder() gives, folders & files together, so a walk that stops can begin again after
// / the last file it listed, whatever was added or taken away since. A name on the way that is gone is begun after as though it were
// / there. A link is never followed, a folder on another disk is passed over, & only files are listed. A folder that is not there holds
// / nothing. From v5.1.0 it is storageFilesAfterIn(), sealing nothing, which leaves out the IV each folder keeps.
// / Returns a sanity check, because storageFilesAfterIn() returns one. The walk reached the end exactly where nothing is left to walk.
function storageFilesAfter($treePath, $afterNames, $fileLimit) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FoldersWereRead = $WalkReachedEnd = FALSE;
  $TreeFiles = array();
  $namesFailed = 0;
  list ($FoldersWereRead, $TreeFiles, $WalkReachedEnd, $namesFailed) = storageFilesAfterIn(array(), $treePath, $afterNames, $fileLimit, -1);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FoldersWereRead, $TreeFiles & $WalkReachedEnd are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $namesFailed, $treePath, $afterNames, $fileLimit);
  return array($FoldersWereRead, $TreeFiles, $WalkReachedEnd); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to seal the names a trash record keeps, as the walk that converts its space seals a name, from v5.1.0.
// / Accepts the space & the trash entry's folder. Returns how many names were sealed & how many could have been & were not, in that order.
// / Each name the record keeps that is not sealed is sealed with the key Names says new names are sealed with, & one a key the walk seals
// / again sealed is opened & sealed again with it, each under the IV the record keeps for it, or a new one where it keeps none, so a name
// / a record kept before its space was raised is never kept unsealed. A name nothing here opens, & one of more than 127 bytes, is kept as
// / it is. The record is replaced whole, as writeStorageRecord() replaces one, so it is never half written.
// / Returns a sanity check, because it is longer than 35 lines. No more names are counted than the record holds.
function sealTrashRecordNames($storageSpace, $entryFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NamesSealed = $NamesFailed = 0;
  $SealIsJudged = FALSE;
  $recordWasRead = $nameWasOpened = $recordWasWritten = FALSE;
  $trashRecord = $recordNames = $recordIvs = array();
  $sealKeyId = $recordName = $plainName = $openedKeyId = $nameIv = $sealedName = $ivText = $recordText = '';
  $nameIndex = 0;
  $sealKeyId = (string)($storageSpace['Names']['Seal'] ?? '');
  if (storageSealsNames($storageSpace) && $sealKeyId !== '' && isset($storageSpace['Names']['Keys'][$sealKeyId])) list ($recordWasRead, $trashRecord) = readTrashRecord($entryFolder);
  if ($recordWasRead) {
    $recordNames = array_merge($trashRecord['Folder'], array($trashRecord['Name']));
    $recordIvs = $trashRecord['Ivs'];
    foreach ($recordNames as $nameIndex => $recordName) {
      redeclare($plainName, (string)$recordName);
      redeclare($nameIv, ((string)$recordIvs[$nameIndex] !== '') ? (string)hex2bin((string)$recordIvs[$nameIndex]) : '');
      if (sealedNameTag((string)$recordName) !== '') {
        if ($nameIv === '') continue;
        list ($nameWasOpened, $plainName, $openedKeyId) = openSealedName($storageSpace['Names']['Keys'], $nameIv, (string)$recordName);
        if (!$nameWasOpened or $openedKeyId === $sealKeyId or !in_array($openedKeyId, (array)($storageSpace['Names']['Reseal'] ?? array()), TRUE)) continue; }
      if (strlen($plainName) > 127) continue;
      if ($nameIv === '') {
        redeclare($ivText, makeNameIvText());
        redeclare($nameIv, ($ivText !== '') ? (string)hex2bin(substr($ivText, 3, 32)) : ''); }
      redeclare($sealedName, ($nameIv !== '') ? sealName($storageSpace['Names']['Keys'][$sealKeyId], $nameIv, $plainName) : '');
      if ($sealedName === '') $NamesFailed++;
      else {
        $recordNames[$nameIndex] = $sealedName;
        $recordIvs[$nameIndex] = bin2hex($nameIv);
        $NamesSealed++; } }
    if ($NamesSealed > 0) {
      list ($trashRecord['Folder'], $trashRecord['Name'], $trashRecord['Ivs']) = array(array_slice($recordNames, 0, -1), (string)$recordNames[count($recordNames) - 1], $recordIvs);
      $recordText = (string)json_encode(array('Name' => $trashRecord['Name'], 'Folder' => $trashRecord['Folder'], 'Kind' => $trashRecord['Kind'], 'Deleted' => $trashRecord['Deleted'], 'Author' => $trashRecord['Author'],
        'Ivs' => $trashRecord['Ivs']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      $recordWasWritten = ($recordText !== '' && writeStorageRecord((string)$entryFolder.DIRECTORY_SEPARATOR.'Record.json', $recordText, FALSE));
      if (!$recordWasWritten) list ($NamesFailed, $NamesSealed) = array($NamesFailed + $NamesSealed, 0); } }
  $SealIsJudged = ($NamesSealed >= 0 && $NamesFailed >= 0 && $NamesSealed + $NamesFailed <= 33);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NamesSealed, $NamesFailed & $SealIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $recordWasRead, $nameWasOpened, $recordWasWritten, $trashRecord, $recordNames, $recordIvs, $sealKeyId, $recordName, $plainName, $openedKeyId, $nameIv, $sealedName, $ivText,
    $recordText, $nameIndex, $storageSpace, $entryFolder);
  return array($NamesSealed, $NamesFailed, $SealIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to convert what a personal space holds to its level, for as long as one request may take, from v5.1.0.
// / Accepts the space, what each file is sealed with, the bytes the disk must keep free & the time to stop by. Returns how many files
// / were sealed, how many could not be, whether more is left, whether the disk would keep less than it must & a sanity check, in that order.
// / What each file is sealed with carries the user's key, the keys its library & its space record, as Known, those the data key sealed,
// / as Reseal, & the data key, in Keys. encryptStoredFile() encrypts a plain file with the user's key & a file the data key sealed again
// / with it, & sets each aside & puts its copy in its place, so nothing is lost if the request stops. A file any of the user's keys
// / seals, a locked one's among them, is kept as it is. At the install level, from v5.1.0, it carries the data key & reseals
// / nothing, so only a plain file is encrypted, & a file the data key or the user's key sealed is kept as it is. The walk begins after
// / the last file the walk before it reached, as the space records, its Files first & then what its trash holds, so a space of any
// / size is sealed over as many requests as it takes. A walk that reaches the end having passed nothing over that might be sealed yet
// / records the space as done, & one that did begins at the top next time. A file that has a second name or is damaged is passed over
// / for good, & is a warning.
// / From v5.1.0 the names in each folder the walk reaches are sealed before it is listed, as sealStorageFolderNames() seals
// / them, & the names a trash record keeps as sealTrashRecordNames() seals them, so a space converted holds no name a user gave in
// / the clear. A name that could not be sealed keeps the space from being recorded as done, & a name too long to seal does not.
// / The caller holds the space's lock, so nothing else works in the space meanwhile.
// / Returns a sanity check, because it is longer than 35 lines.
function convertStorageSpace($storageSpace, $storageEncryption, $reserveBytes, $stopTime) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FilesConverted = $FilesFailed = 0;
  $MoreIsLeft = $DiskIsFull = $ConversionIsJudged = FALSE;
  $conversionIsDone = $conversionIsClean = $foldersWereRead = $walkReachedEnd = $outcomeIsJudged = $batchWasFinished = $walkIsOver = $recordWasWritten = $recordIsForgotten = $recordIsJudged = FALSE;
  $conversionPlace = $rootPath = $fileOutcome = $folderPath = $itemName = '';
  $conversionNames = $treeFiles = $fileNames = array();
  $namesFailed = $recordSealed = $recordFailed = 0;
  list ($conversionIsDone, $conversionPlace, $conversionNames, $conversionIsClean) = readStorageConversion($storageSpace);
  while (!$conversionIsDone && !$walkIsOver && !$DiskIsFull && microtime(TRUE) < (float)$stopTime) {
    redeclare($rootPath, ($conversionPlace === 'Trash') ? (string)($storageSpace['Trash'] ?? '') : (string)($storageSpace['Tree'] ?? ''));
    // / From v5.1.0 the names in each folder are sealed before it is listed, & in the trash only those inside what an entry holds.
    list ($foldersWereRead, $treeFiles, $walkReachedEnd, $namesFailed) = storageFilesAfterIn($storageSpace, $rootPath, $conversionNames, 64, ($conversionPlace === 'Trash') ? 2 : 0);
    if (!$foldersWereRead or $namesFailed > 0) $conversionIsClean = FALSE;
    redeclare($batchWasFinished, TRUE);
    foreach ($treeFiles as $fileNames) {
      if (microtime(TRUE) >= (float)$stopTime) {
        $batchWasFinished = FALSE;
        break; }
      // / The record beside what an entry of the trash holds keeps its names, which are sealed as a folder's are, from v5.1.0.
      if ($conversionPlace === 'Trash' && count($fileNames) === 2 && trashIdIsUsable((string)$fileNames[0]) && $fileNames[1] === 'Record.json') {
        list ($recordSealed, $recordFailed, $recordIsJudged) = sealTrashRecordNames($storageSpace, $rootPath.DIRECTORY_SEPARATOR.$fileNames[0]);
        if ($recordFailed > 0 or !$recordIsJudged) $conversionIsClean = FALSE; }
      // / Only what an entry of the trash holds is a user's, & the record beside it is the trash's own.
      if ($conversionPlace === 'Trash' && (count($fileNames) < 2 or !trashIdIsUsable((string)$fileNames[0]) or $fileNames[1] !== 'Item')) {
        $conversionNames = $fileNames;
        continue; }
      redeclare($folderPath, $rootPath.(count($fileNames) > 1 ? DIRECTORY_SEPARATOR.implode(DIRECTORY_SEPARATOR, array_slice($fileNames, 0, -1)) : ''));
      redeclare($itemName, (string)$fileNames[count($fileNames) - 1]);
      list ($fileOutcome, $outcomeIsJudged) = encryptStoredFile($storageSpace, $folderPath, $itemName, ($conversionPlace === 'Trash'), $storageEncryption, $reserveBytes);
      if ($outcomeIsJudged && $fileOutcome === 'disk-full') {
        list ($DiskIsFull, $batchWasFinished) = array(TRUE, FALSE);
        break; }
      if ($outcomeIsJudged && $fileOutcome === 'encrypted') $FilesConverted++;
      else if ($outcomeIsJudged && ($fileOutcome === 'linked' or $fileOutcome === 'damaged')) {
        $FilesFailed++;
        warningEntry('The file '.printableText($folderPath.DIRECTORY_SEPARATOR.$itemName, TRUE).' was not '.storageSealingText($storageSpace).', because '.($fileOutcome === 'linked' ? 'it has a second name, & encrypting one would leave the other as it was' : 'it is damaged').'.'); }
      else if (!$outcomeIsJudged or $fileOutcome !== 'kept') {
        $FilesFailed++;
        $conversionIsClean = FALSE; }
      $conversionNames = $fileNames; }
    // / A walk of Files that reached its end goes on in the trash, & one of the trash that reached its end is over.
    if ($batchWasFinished && $walkReachedEnd && $conversionPlace === 'Files') list ($conversionPlace, $conversionNames) = array('Trash', array());
    else if ($batchWasFinished && $walkReachedEnd) $walkIsOver = TRUE; }
  // / A walk the disk stopped goes on from where it stopped, once the disk has room, & the file it stopped at was not passed over.
  if ($conversionIsDone) $MoreIsLeft = FALSE;
  else if ($walkIsOver && $conversionIsClean) $recordWasWritten = writeStorageConversion($storageSpace, TRUE, 'Files', array(), TRUE);
  else if ($walkIsOver) $recordIsForgotten = forgetStorageConversion($storageSpace);
  else {
    $MoreIsLeft = !$DiskIsFull;
    $recordWasWritten = writeStorageConversion($storageSpace, FALSE, $conversionPlace, $conversionNames, $conversionIsClean);
    if (!$recordWasWritten) warningEntry('How far a space in the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' got in being '.storageSealingText($storageSpace).' could not be recorded in '.storageConversionPath($storageSpace).', so its next walk begins at the top.'); }
  $ConversionIsJudged = ($FilesConverted >= 0 && $FilesFailed >= 0 && !($MoreIsLeft && ($DiskIsFull or $walkIsOver)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FilesConverted, $FilesFailed, $MoreIsLeft, $DiskIsFull & $ConversionIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $conversionIsDone, $conversionIsClean, $foldersWereRead, $walkReachedEnd, $outcomeIsJudged, $batchWasFinished, $walkIsOver, $recordWasWritten, $recordIsForgotten, $recordIsJudged,
    $conversionPlace, $rootPath, $fileOutcome, $folderPath, $itemName, $conversionNames, $treeFiles, $fileNames, $namesFailed, $recordSealed, $recordFailed, $storageSpace, $storageEncryption, $reserveBytes, $stopTime);
  return array($FilesConverted, $FilesFailed, $MoreIsLeft, $DiskIsFull, $ConversionIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to answer a page asking for its user's personal space in a library to be converted to its level, from v5.1.0.
// / Accepts the settings & the space. Returns the reply, which names the outcome, how many files were converted & could not be, & More,
// / whether more is left.
// / At the user level each file is sealed with the user's key. At the install level, from v5.1.0, where its user may have
// / raised it from none, each plain file is encrypted with the data key, & a file sealed with the user's key is kept as it is.
// / converted means the walk went as far as it could in about two seconds, & More says whether the page should ask again. busy means
// / something else is encrypting the space, as --storage --encrypt or another of the user's pages may be, & the page asks again later.
// / disk-full means the disk would keep less than --Storage Reserve-- & the walk stopped. A space that is not a personal one at the
// / install or the user level, or that is converted already, is answered converted with nothing left. What converting needs that
// / cannot be had is answered as a write would be, recovery-needed among it. What a request that stopped left set aside in the space is
// / put back first, because nothing else works in it then. Every key it gathered is shredded before it hands back.
function convertUserStorage($storageSettings, $storageSpace) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StorageReply = array('Outcome' => 'unavailable');
  $writeMayGoAhead = $keyIdsWereRead = $keyWasRead = $conversionIsDone = $conversionIsClean = $recoveryIsJudged = $moreIsLeft = $diskIsFull = $conversionIsJudged = $lockWasReleased = $sealIsJudged = FALSE;
  $storageEncryption = $knownKeyIds = $spaceKeyIds = $libraryKeyIds = $conversionNames = $returnedPaths = $stuckPaths = $sealingSpace = array();
  $dataKey = $dataKeyId = $conversionPlace = $keyId = $sealKey = $unreadRecord = '';
  $lockHandle = NULL;
  $filesConverted = $filesFailed = $foldersRecovered = 0;
  list ($conversionIsDone, $conversionPlace, $conversionNames, $conversionIsClean) = readStorageConversion($storageSpace);
  if ((string)($storageSpace['Kind'] ?? '') !== 'personal' or !in_array((string)($storageSpace['Level'] ?? 'none'), array('install', 'user'), TRUE) or $conversionIsDone) $StorageReply = array('Outcome' => 'converted', 'Converted' => 0, 'Failed' => 0,
    'More' => FALSE);
  else {
    list ($writeMayGoAhead, $storageEncryption) = storageWriteEncryption($storageSpace);
    list ($keyIdsWereRead, $knownKeyIds, $spaceKeyIds, $unreadRecord) = storageKeyIds($storageSpace);
    if (!$writeMayGoAhead) $StorageReply = array('Outcome' => ((string)($storageEncryption['Refused'] ?? '') !== '' ? (string)$storageEncryption['Refused'] : 'unavailable'));
    else if (!$keyIdsWereRead) warningEntry(unreadKeyRecordText($storageSpace, $unreadRecord).', so none of its files was '.storageSealingText($storageSpace).'.');
    else {
      // / What the data key sealed is sealed again with the user's key, so the data key is read where the library records one. At the
      // / install level nothing is sealed again, because the data key is what every file is encrypted with.
      if ((string)$storageSpace['Level'] === 'user') $libraryKeyIds = array_values(array_diff($knownKeyIds, $spaceKeyIds));
      // / A space at the install level seals names with the data key, & one at the user level with its user's, so each is opened there
    // / whether or not a record names it yet.
    if (count($libraryKeyIds) > 0 or (string)($storageSpace['Level'] ?? 'none') === 'install') list ($keyWasRead, $dataKey, $dataKeyId) = storageDataKey();
      if ($keyWasRead) $storageEncryption['Keys'][$dataKeyId] = $dataKey;
      list ($storageEncryption['Known'], $storageEncryption['Reseal']) = array($knownKeyIds, $libraryKeyIds);
      // / From v5.1.0 the walk seals every name with the key it seals every file with.
      list ($sealingSpace, $sealIsJudged) = sealingStorageSpace($storageSpace, $storageEncryption);
      $lockHandle = lockStorageSpace($storageSpace, FALSE);
      if (!is_resource($lockHandle)) $StorageReply = array('Outcome' => 'busy', 'Converted' => 0, 'Failed' => 0, 'More' => TRUE);
      else {
        list ($returnedPaths, $stuckPaths, $foldersRecovered, $recoveryIsJudged) = recoverEncryptingFolders($sealingSpace, TRUE);
        list ($filesConverted, $filesFailed, $moreIsLeft, $diskIsFull, $conversionIsJudged) = convertStorageSpace($sealingSpace, $storageEncryption, (int)($storageSettings['ReserveBytes'] ?? 0), microtime(TRUE) + 2);
        $lockWasReleased = releaseStorageSpace($lockHandle);
        if (!$conversionIsJudged) warningEntry('Converting a space in the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' to the '.(string)$storageSpace['Level'].' level answered with nothing a page can read, so it was answered unavailable.');
        else $StorageReply = array('Outcome' => ($diskIsFull ? 'disk-full' : 'converted'), 'Converted' => $filesConverted, 'Failed' => $filesFailed, 'More' => $moreIsLeft);
        if ($filesConverted > 0) logEntry($filesConverted.' file(s) in a space in the library '.printableText((string)($storageSpace['Library'] ?? ''), TRUE).' were '.storageSealingText($storageSpace).'.'); } } }
  if (isset($storageEncryption['Keys']) && is_array($storageEncryption['Keys'])) foreach ($storageEncryption['Keys'] as $keyId => $sealKey) shredEncryptionBytes($storageEncryption['Keys'][$keyId]);
  if (isset($storageEncryption['DataKey']) && function_exists('shredEncryptionBytes')) shredEncryptionBytes($storageEncryption['DataKey']);
  shredStorageNames($sealingSpace);
  purgeSensitiveMemory($EnableMemoryProtection, $sealingSpace, $sealIsJudged);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $StorageReply is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $writeMayGoAhead, $keyIdsWereRead, $keyWasRead, $conversionIsDone, $conversionIsClean, $recoveryIsJudged, $moreIsLeft, $diskIsFull, $conversionIsJudged, $lockWasReleased,
    $storageEncryption, $knownKeyIds, $spaceKeyIds, $libraryKeyIds, $conversionNames, $returnedPaths, $stuckPaths, $dataKey, $dataKeyId, $conversionPlace, $keyId, $sealKey, $unreadRecord, $lockHandle, $filesConverted,
    $filesFailed, $foldersRecovered, $storageSettings, $storageSpace);
  return $StorageReply; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a library keeps anything encrypted, or may once its users choose, from v5.1.0.
// / Accepts the library as the Storage Core keeps it. Returns TRUE where its Encryption, or the highest level its users may choose, is
// / install or user, so --storage --encrypt, -v & the data key look at it.
function storageLibraryEncrypts($libraryRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LibraryEncrypts = FALSE;
  $LibraryEncrypts = (storageLevelRank((string)($libraryRecord['Level'] ?? 'none')) >= 1 or storageLevelRank((string)($libraryRecord['UpTo'] ?? 'none')) >= 1);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LibraryEncrypts is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryRecord);
  return $LibraryEncrypts; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe the spaces a library holds, for --storage --encrypt, from v5.1.0.
// / Accepts the library as the Storage Core keeps it. Returns whether its folders could be made & its spaces, in that order.
// / A personal library holds a space for each account folder in it, & a shared library one space, its whole folder, as storageSpace()
// / describes them. Each space is described as the web server account sees it, with nobody signed in. An incoming folder that is
// / missing is made, because a file is encrypted there before it takes the place of the one it encrypts. A personal space names the
// / record of its user's keys, from v5.1.0, so a file one of them sealed is never taken for plain. A personal space's Level is
// / the one its user chose, from v5.1.0, as storageSpaceLevel() reads it. From v5.1.7 each space says whether what is
// / written to it is compressed, as Compresses, as storageSpaceCompresses() says.
function storageLibrarySpaces($libraryRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FoldersAreReady = TRUE;
  $LibrarySpaces = array();
  $libraryRoot = $systemFolder = $spaceName = $spaceFolder = $spaceLevel = '';
  $spaceNames = array();
  $libraryRoot = (string)($libraryRecord['Root'] ?? '');
  if ($libraryRoot === '' or !is_dir($libraryRoot) or is_link($libraryRoot)) $FoldersAreReady = TRUE;
  else if (($libraryRecord['Kind'] ?? '') === 'shared') {
    $systemFolder = $libraryRoot.DIRECTORY_SEPARATOR.storageKeptName();
    $FoldersAreReady = (makeStorageFolder($systemFolder) && makeStorageFolder($systemFolder.DIRECTORY_SEPARATOR.'Trash') && makeStorageFolder($systemFolder.DIRECTORY_SEPARATOR.'Incoming') && makeStorageFolder($systemFolder.DIRECTORY_SEPARATOR.'Authors'));
    if ($FoldersAreReady) $LibrarySpaces[] = array('Library' => (string)$libraryRecord['Name'], 'Kind' => 'shared', 'Tree' => $libraryRoot, 'Trash' => $systemFolder.DIRECTORY_SEPARATOR.'Trash',
      'Incoming' => $systemFolder.DIRECTORY_SEPARATOR.'Incoming', 'Authors' => $systemFolder.DIRECTORY_SEPARATOR.'Authors', 'Account' => '', 'MayWrite' => TRUE, 'MayPurge' => TRUE, 'Disk' => $libraryRoot,
      'Level' => (string)($libraryRecord['Level'] ?? 'none'), 'KeyRecord' => storageKeyRecordPath($libraryRoot), 'SpaceKeyRecord' => '',
      'Compresses' => storageSpaceCompresses($libraryRecord, '', (string)($libraryRecord['Level'] ?? 'none'))); }
  else {
    $spaceNames = @scandir($libraryRoot);
    if (!is_array($spaceNames)) $FoldersAreReady = FALSE;
    else foreach ($spaceNames as $spaceName) {
      if (preg_match('/^[a-f0-9]{18}$/D', (string)$spaceName) !== 1) continue;
      redeclare($spaceFolder, $libraryRoot.DIRECTORY_SEPARATOR.$spaceName);
      if (!is_dir($spaceFolder) or is_link($spaceFolder) or !is_dir($spaceFolder.DIRECTORY_SEPARATOR.'Files') or is_link($spaceFolder.DIRECTORY_SEPARATOR.'Files')) continue;
      if (!makeStorageFolder($spaceFolder.DIRECTORY_SEPARATOR.'Trash') or !makeStorageFolder($spaceFolder.DIRECTORY_SEPARATOR.'Incoming')) $FoldersAreReady = FALSE;
      else {
        redeclare($spaceLevel, storageSpaceLevel($libraryRecord, $spaceFolder));
        $LibrarySpaces[] = array('Library' => (string)$libraryRecord['Name'], 'Kind' => 'personal', 'Tree' => $spaceFolder.DIRECTORY_SEPARATOR.'Files', 'Trash' => $spaceFolder.DIRECTORY_SEPARATOR.'Trash',
          'Incoming' => $spaceFolder.DIRECTORY_SEPARATOR.'Incoming', 'Authors' => '', 'Account' => (string)$spaceName, 'MayWrite' => TRUE, 'MayPurge' => TRUE, 'Disk' => $libraryRoot,
          'Level' => $spaceLevel, 'KeyRecord' => storageKeyRecordPath($libraryRoot), 'SpaceKeyRecord' => $spaceFolder.DIRECTORY_SEPARATOR.'Encryption',
          'Compresses' => storageSpaceCompresses($libraryRecord, $spaceFolder, $spaceLevel)); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryRoot, $systemFolder, $spaceName, $spaceFolder, $spaceLevel, $spaceNames, $libraryRecord);
  return array($FoldersAreReady, $LibrarySpaces); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to encrypt every file one space of a library holds, its trash included, from v5.1.0.
// / Accepts the space, what each file is encrypted with & the bytes the disk must keep free. Returns what encryptStorageFolder()
// / returns, for the whole space.
// / Its tree is encrypted, & then what each entry of its trash holds, which a page can still put back.
// / From v5.1.0 the names each trash record keeps are sealed too, as sealTrashRecordNames() seals them, & what was sealed is
// / counted with what encryptStorageFolder() sealed.
function encryptStorageSpace($storageSpace, $storageEncryption, $reserveBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FilesEncrypted = $FilesKept = $FilesFailed = $NamesSealed = $NamesFailed = 0;
  $FilesPassedOver = array();
  $DiskIsFull = $SpaceIsJudged = FALSE;
  $trashNames = $passedOver = array();
  $trashId = $entryFolder = $itemKind = $itemPath = $fileOutcome = '';
  $filesEncrypted = $filesKept = $filesFailed = $namesSealed = $namesFailed = 0;
  $diskIsFull = $folderIsJudged = $outcomeIsJudged = $recordIsJudged = FALSE;
  list ($FilesEncrypted, $FilesKept, $FilesPassedOver, $FilesFailed, $DiskIsFull, $folderIsJudged, $NamesSealed, $NamesFailed) = encryptStorageFolder($storageSpace, (string)$storageSpace['Tree'], FALSE, $storageEncryption, $reserveBytes);
  if (!$folderIsJudged) $FilesFailed++;
  $trashNames = ((string)($storageSpace['Trash'] ?? '') !== '' && !$DiskIsFull) ? @scandir((string)$storageSpace['Trash']) : array();
  if (is_array($trashNames)) foreach ($trashNames as $trashId) {
    if (!trashIdIsUsable($trashId) or $DiskIsFull) continue;
    redeclare($entryFolder, (string)$storageSpace['Trash'].DIRECTORY_SEPARATOR.$trashId);
    list ($namesSealed, $namesFailed, $recordIsJudged) = sealTrashRecordNames($storageSpace, $entryFolder);
    $NamesSealed += $namesSealed;
    $NamesFailed += $namesFailed + ($recordIsJudged ? 0 : 1);
    list ($itemKind, $itemPath) = storageItemKind($entryFolder, 'Item');
    if ($itemKind === 'file') {
      list ($fileOutcome, $outcomeIsJudged) = encryptStoredFile($storageSpace, $entryFolder, 'Item', TRUE, $storageEncryption, $reserveBytes);
      if (!$outcomeIsJudged or $fileOutcome === 'failed') $FilesFailed++;
      else if ($fileOutcome === 'encrypted') $FilesEncrypted++;
      else if ($fileOutcome === 'kept') $FilesKept++;
      else if ($fileOutcome === 'disk-full') $DiskIsFull = TRUE;
      else $FilesPassedOver[] = array('Path' => $itemPath, 'Why' => $fileOutcome); }
    else if ($itemKind === 'folder') {
      list ($filesEncrypted, $filesKept, $passedOver, $filesFailed, $diskIsFull, $folderIsJudged, $namesSealed, $namesFailed) = encryptStorageFolder($storageSpace, $itemPath, TRUE, $storageEncryption, $reserveBytes);
      $NamesSealed += $namesSealed;
      $NamesFailed += $namesFailed;
      $FilesEncrypted += $filesEncrypted;
      $FilesKept += $filesKept;
      $FilesFailed += $filesFailed + ($folderIsJudged ? 0 : 1);
      $FilesPassedOver = array_merge($FilesPassedOver, $passedOver);
      if ($diskIsFull) $DiskIsFull = TRUE; } }
  // / A space whose trash could not be read was not walked whole, unless the walk stopped for want of room first.
  $SpaceIsJudged = ($DiskIsFull or is_array($trashNames));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $trashNames, $passedOver, $trashId, $entryFolder, $itemKind, $itemPath, $fileOutcome, $filesEncrypted, $filesKept, $filesFailed, $namesSealed, $namesFailed, $diskIsFull, $folderIsJudged,
    $outcomeIsJudged, $recordIsJudged, $storageSpace, $storageEncryption, $reserveBytes);
  return array($FilesEncrypted, $FilesKept, $FilesPassedOver, $FilesFailed, $DiskIsFull, $SpaceIsJudged, $NamesSealed, $NamesFailed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to encrypt every file the libraries at the install level hold, or one of them, for --storage --encrypt, from v5.1.0.
// / Accepts the library's name, or an empty string for every library at the install level. Returns the exit status, which is 0 where
// / every file is encrypted & nothing was passed over.
// / From v5.1.0 a library whose users may raise it to the install or the user level is walked as well, & each space in it at
// / the level its user chose, so a space at none is left as it is & counted.
// / From v5.1.0 a library at the user level is encrypted as well, with the data key, because no user's key is here. A file one
// / of its users' keys sealed is kept as it is, because each space's own record names their keys, & each user's page seals the rest
// / with their key, as convertUserStorage() says. Each space is encrypted while this run holds its lock, as lockStorageSpace() takes it,
// / waiting where a page is sealing it, so whatever it left set aside is seen to at once, & a space whose lock or whose record of keys
// / cannot be had is passed over.
// / Only the web server account runs it, because the libraries are that account's, & root hands it over. One runs at a time, because
// / it holds a lock in Libraries. Each library records that its files need the data key before any is encrypted, & what each was
// / done to is printed, with every file passed over & why. A file passed over is left as it was, & a later run tries it again, so a run
// / that was stopped, or that stopped for want of room, is finished by running it again. What a run that stopped left set aside in a
// / space is put back before the space is walked, & each file put back, or not, is printed.
// / Returns a sanity check, because it is longer than 35 lines.
function encryptStorageLibraries($libraryName) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $CommandStatus = 1;
  $storageSettings = $libraryRecord = $librarySpaces = $storageSpace = $storageEncryption = $passedOver = $passedFile = $knownKeyIds = $returnedPaths = $stuckPaths = $spaceKeyIds = array();
  $settingsAreWhole = $keyWasRead = $keyIsRecorded = $foldersAreReady = $diskIsFull = $spaceIsJudged = $runFailed = $keyIdsWereRead = $recoveryIsJudged = $spaceIdsWereRead = $spaceLockWasReleased = $conversionIsForgotten = FALSE;
  $spaceLock = NULL;
  $dataKey = $keyId = $recordedName = $lockPath = $returnedPath = $stuckPath = '';
  $lockHandle = NULL;
  $filesEncrypted = $filesKept = $filesFailed = $libraryEncrypted = $libraryKept = $libraryFailed = $librariesAtInstall = $foldersRecovered = $spacesLeft = $namesSealed = $namesFailed = $libraryNamesSealed = 0;
  $namesAreJudged = FALSE;
  $passedWhy = array('linked' => 'it has a second name, & encrypting one would leave the other as it was', 'changed' => 'it changed while it was read, & is tried again next time',
    'damaged' => 'it is a file the data key encrypted, & it is not whole', 'another-disk' => 'it is a folder on another disk, which is never walked');
  list ($storageSettings, $settingsAreWhole) = storageSettings(TRUE);
  // / The lock's name holds a dot, which no library's name may, so it is never taken for one.
  $lockPath = ((string)$storageSettings['LibraryLoc'] !== '') ? $storageSettings['LibraryLoc'].DIRECTORY_SEPARATOR.'encrypting.lock' : '';
  if ($lockPath !== '' && is_dir((string)$storageSettings['LibraryLoc']) && !is_link($lockPath)) $lockHandle = @fopen($lockPath, 'c');
  if ($libraryName !== '' && !isset($storageSettings['Libraries'][$libraryName])) print($Lol.'There is no library named '.printableText((string)$libraryName, TRUE).' that can be used. Run -v to see each library.'.$Lol);
  else if ($libraryName !== '' && !storageLibraryEncrypts($storageSettings['Libraries'][$libraryName])) print($Lol.'The library '.$libraryName.' is at neither the install nor the user level, & its users may raise it to neither, so nothing in it is encrypted. Set its Encryption or its EncryptionUpTo to install or user first.'.$Lol);
  else if (is_resource($lockHandle) && !flock($lockHandle, LOCK_EX | LOCK_NB)) print($Lol.'The libraries are being encrypted already. Wait for that to finish.'.$Lol);
  else {
    list ($keyWasRead, $dataKey, $keyId) = storageDataKey();
    if (!$keyWasRead) print($Lol.'The data key cannot be read, so nothing was encrypted. Run -fp as root, which makes it or says what is wrong with it.'.$Lol);
    else {
      print($Lol.'Encrypting with the data key '.$keyId.$Lol);
      foreach ($storageSettings['Libraries'] as $recordedName => $libraryRecord) {
        if (($libraryName !== '' && $recordedName !== $libraryName) or !storageLibraryEncrypts($libraryRecord)) continue;
        $librariesAtInstall++;
        redeclare($spacesLeft, 0);
        redeclare($libraryEncrypted, 0);
        redeclare($libraryKept, 0);
        redeclare($libraryNamesSealed, 0);
        redeclare($libraryFailed, 0);
        redeclare($keyIsRecorded, FALSE);
        redeclare($keyIdsWereRead, FALSE);
        redeclare($knownKeyIds, array());
        list ($foldersAreReady, $librarySpaces) = storageLibrarySpaces($libraryRecord);
        if (is_dir((string)$libraryRecord['Root'])) $keyIsRecorded = recordStorageKeyId(storageKeyRecordPath((string)$libraryRecord['Root']), $keyId);
        if ($keyIsRecorded) list ($keyIdsWereRead, $knownKeyIds) = readStorageKeyIds(storageKeyRecordPath((string)$libraryRecord['Root']));
        if (!is_dir((string)$libraryRecord['Root'])) print('  '.str_pad($recordedName, 28).'NOTHING TO ENCRYPT, it is made on first use'.$Lol);
        else if (!$foldersAreReady or !$keyIsRecorded or !$keyIdsWereRead) {
          $runFailed = TRUE;
          print('  '.str_pad($recordedName, 28).'FAILED, the web server account cannot write its own folder in '.(string)$libraryRecord['Root'].', so nothing in it was encrypted'.$Lol); }
        else {
          foreach ($librarySpaces as $storageSpace) {
            // / A space whose user chose no encryption is left as it is, & counted.
            if ((string)($storageSpace['Level'] ?? 'none') === 'none') {
              $spacesLeft++;
              continue; }
            // / A space's own record names the keys of its user, & a file one of them sealed is kept as it is.
            list ($spaceIdsWereRead, $spaceKeyIds) = readStorageKeyIds((string)($storageSpace['SpaceKeyRecord'] ?? ''));
            redeclare($storageEncryption, array('Level' => 'install', 'DataKey' => $dataKey, 'KeyId' => $keyId, 'Known' => array_values(array_unique(array_merge($knownKeyIds, $spaceKeyIds)))));
            // / From v5.1.7 a space that compresses has each file it encrypts compressed too.
            if (!empty($storageSpace['Compresses'])) $storageEncryption['Compresses'] = storageCompressionIsLoaded((string)$recordedName);
            if (!$spaceIdsWereRead) $spaceLock = NULL;
            else $spaceLock = lockStorageSpace($storageSpace, TRUE);
            if (!is_resource($spaceLock)) {
              $runFailed = TRUE;
              print('  PASSED OVER '.printableText((string)$storageSpace['Tree'], TRUE).', because '.($spaceIdsWereRead ? 'its lock, '.storageSpaceLockPath($storageSpace).', could not be taken' : 'the record of its user\'s keys, '.(string)$storageSpace['SpaceKeyRecord'].', cannot be read').$Lol);
              continue; }
            // / From v5.1.0 every name is sealed with the data key too, which each user's page seals again with their own key at
            // / the user level, as it does each file.
            list ($storageSpace, $namesAreJudged) = openStorageNames($storageSpace, $storageEncryption);
            // / This run holds the space's lock, so nothing else is working in it, & every folder something left in it is seen to.
            list ($returnedPaths, $stuckPaths, $foldersRecovered, $recoveryIsJudged) = recoverEncryptingFolders($storageSpace, TRUE);
            foreach ($returnedPaths as $returnedPath) print('  PUT BACK '.printableText((string)$returnedPath, TRUE).', which was left set aside'.$Lol);
            foreach ($stuckPaths as $stuckPath) print('  NOT PUT BACK '.printableText((string)$stuckPath, TRUE).', which was left set aside. See error 53006'.$Lol);
            if (count($stuckPaths) > 0 or !$recoveryIsJudged) $runFailed = TRUE;
            if ($diskIsFull) $spaceLockWasReleased = releaseStorageSpace($spaceLock);
            if ($diskIsFull) shredStorageNames($storageSpace);
            if ($diskIsFull) continue;
            list ($filesEncrypted, $filesKept, $passedOver, $filesFailed, $diskIsFull, $spaceIsJudged, $namesSealed, $namesFailed) = encryptStorageSpace($storageSpace, $storageEncryption, (int)$storageSettings['ReserveBytes']);
            // / What the data key encrypted or sealed in a personal space is sealed with its user's key once they next open it.
            if (($filesEncrypted > 0 or $namesSealed > 0) && (string)$storageSpace['Kind'] === 'personal') $conversionIsForgotten = forgetStorageConversion($storageSpace);
            $spaceLockWasReleased = releaseStorageSpace($spaceLock);
            shredStorageNames($storageSpace);
            $libraryEncrypted += $filesEncrypted;
            $libraryKept += $filesKept;
            $libraryNamesSealed += $namesSealed;
            $libraryFailed += $filesFailed + $namesFailed + ($spaceIsJudged ? 0 : 1);
            foreach ($passedOver as $passedFile) print('  PASSED OVER '.printableText((string)$passedFile['Path'], TRUE).', because '.(string)($passedWhy[$passedFile['Why']] ?? $passedFile['Why']).$Lol);
            if (count($passedOver) > 0) $runFailed = TRUE; }
          if ($libraryFailed > 0 or $diskIsFull) $runFailed = TRUE;
          print('  '.str_pad($recordedName, 28).$libraryEncrypted.' file(s) encrypted, '.$libraryKept.' already were, '.$libraryNamesSealed.' name(s) sealed, '.$libraryFailed.' failed'.($spacesLeft > 0 ? ', '.$spacesLeft.' space(s) at no encryption were left as they are' : '')
            .($diskIsFull ? '. STOPPED, the disk would keep less than --Storage Reserve--' : '').$Lol); } }
      if ($librariesAtInstall === 0) print('  No library is at the install or the user level, or lets its users raise it to either. Set a library\'s Encryption or EncryptionUpTo to install or user in config.php first.'.$Lol);
      if (!$runFailed && $librariesAtInstall > 0) $CommandStatus = 0; } }
  if (is_resource($lockHandle)) {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle); }
  if ($CommandStatus !== 0 && $keyWasRead && $librariesAtInstall > 0) warningEntry('--storage --encrypt left something in the libraries as it was. What it printed says what & why, & running it again tries each again.');
  purgeSensitiveMemory($EnableMemoryProtection, $spaceKeyIds, $spaceIdsWereRead, $spaceLockWasReleased, $conversionIsForgotten, $spaceLock, $spacesLeft, $namesSealed, $namesFailed, $libraryNamesSealed, $namesAreJudged);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSettings, $libraryRecord, $librarySpaces, $storageSpace, $storageEncryption, $passedOver, $passedFile, $knownKeyIds, $returnedPaths, $stuckPaths, $settingsAreWhole, $keyWasRead, $keyIsRecorded, $foldersAreReady, $diskIsFull, $spaceIsJudged, $runFailed, $keyIdsWereRead, $recoveryIsJudged, $dataKey, $keyId, $recordedName, $lockPath, $returnedPath, $stuckPath, $lockHandle, $filesEncrypted, $filesKept, $filesFailed, $libraryEncrypted, $libraryKept, $libraryFailed, $librariesAtInstall, $foldersRecovered, $passedWhy, $libraryName);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to print which data keys each library records its files need, for -fp, which has the web server account run it, from
// / v5.1.0.
// / Accepts nothing. Returns the exit status, which is 0 where every record could be read.
// / Each key a library records is a line, KeyId, the identifier & the library, & the last line says whether every record could be read,
// / because root makes no data key where a library needs one it cannot see. Root reads nothing inside a library itself, because each is
// / the web server account's.
function printStorageKeyRecords() {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $CommandStatus = 1;
  $storageSettings = $libraryRecord = $keyIds = array();
  $settingsAreWhole = $recordWasRead = $recordsWereRead = FALSE;
  $libraryName = $keyId = '';
  list ($storageSettings, $settingsAreWhole) = storageSettings(FALSE);
  $recordsWereRead = TRUE;
  foreach ($storageSettings['Libraries'] as $libraryName => $libraryRecord) {
    list ($recordWasRead, $keyIds) = readStorageKeyIds(storageKeyRecordPath((string)$libraryRecord['Root']));
    if (!$recordWasRead) $recordsWereRead = FALSE;
    foreach ($keyIds as $keyId) print('KeyId '.$keyId.' '.$libraryName.$Lol); }
  print('Records '.($recordsWereRead ? 'read' : 'unreadable').$Lol);
  if ($recordsWereRead) $CommandStatus = 0;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSettings, $libraryRecord, $keyIds, $settingsAreWhole, $recordWasRead, $recordsWereRead, $libraryName, $keyId);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe one library an administrator listed, for the report -v prints.
// / Accepts the settings, the library as this core keeps it, the web server account's number, the disk Secrets is on & whether the
// / Encryption Core can encrypt. Returns the row's text.
// / A library is OK where its folder is there & is the web server account's, & is named as made on first use where it is kept in
// / the data location & no account has used it yet. A shared library nobody writes need only be there. From v5.1.0 a library
// / at the install level says it is encrypted, & says so where it is on the disk its data key is on, because a copy of that disk carries
// / both, & one whose Encryption Core cannot encrypt fails. From v5.1.0 a library at the user level says it is encrypted with
// / each user's key, & fails where PHP's sodium extension offers no Argon2id or no sealed boxes, which a user's key needs.
// / From v5.1.0 a library says how far its users may raise it, & fails where they may raise it to a level that cannot be used,
// / as a library at that level would. One whose EncryptionUpTo cannot be used says why, & does not fail, because it is used without it.
// / From v5.1.0 a library above none says its names are sealed, or kept as they are where PHP's sodium extension cannot seal
// / them, as nameSealingIsAvailable() says, which does not fail it, because its files are encrypted still.
// / From v5.1.7 a library says whether what is written to it is compressed, or why nothing is, & fails where its Compression is
// / on or offered & PHP's zlib extension is not loaded, because a file compressed already cannot be read then.
function describeStorageLibrary($storageSettings, $libraryRecord, $webNumber, $secretDevice, $encryptionIsLoaded) {
  // / Set variables.
  global $ApacheUser, $EnableMemoryProtection;
  $RowText = '';
  $levelText = $diskPath = $libraryLevel = $highestLevel = $choiceText = $libraryCompression = '';
  $compressionIsHere = FALSE;
  $ownerNumber = $libraryDevice = -1;
  // / The status is what lstat hands back, which is FALSE until a folder is found.
  $diskStatus = FALSE;
  $ownerNumber = (is_dir($libraryRecord['Root']) && !is_link($libraryRecord['Root'])) ? (int)@fileowner($libraryRecord['Root']) : -1;
  $diskPath = ($ownerNumber !== -1) ? $libraryRecord['Root'] : ($libraryRecord['Placed'] ? (string)$storageSettings['LibraryLoc'] : '');
  if ($diskPath !== '') $diskStatus = @lstat($diskPath);
  $libraryDevice = is_array($diskStatus) ? (int)$diskStatus['dev'] : -2;
  $libraryLevel = (string)($libraryRecord['Level'] ?? 'none');
  $highestLevel = (string)($libraryRecord['UpTo'] ?? $libraryLevel);
  if ($libraryLevel === 'install') $levelText = ', encrypted';
  else if ($libraryLevel === 'user') $levelText = ', encrypted with each user\'s key';
  if ($levelText !== '') $levelText .= (function_exists('nameSealingIsAvailable') && nameSealingIsAvailable()) ? ', its names sealed' : ', its names kept as they are, because PHP\'s sodium extension cannot seal them';
  if (storageLevelRank($highestLevel) > storageLevelRank($libraryLevel)) $choiceText = ', users may raise it to the '.$highestLevel.' level';
  else if ((string)($libraryRecord['UpToProblem'] ?? '') !== '') $choiceText = ', its users may choose no level, because '.(string)$libraryRecord['UpToProblem'];
  // / From v5.1.7 a library says whether what is written to it is compressed.
  $libraryCompression = (string)($libraryRecord['Compression'] ?? 'off');
  if ($libraryCompression === 'on') $choiceText .= ', its files compressed as they are written';
  else if ($libraryCompression === 'offered') $choiceText .= ', each user may have their files compressed as they are written';
  else if ((string)($libraryRecord['CompressionProblem'] ?? '') !== '') $choiceText .= ', its files not compressed, because '.(string)$libraryRecord['CompressionProblem'];
  $compressionIsHere = ($libraryCompression === 'off' or ($encryptionIsLoaded === TRUE && function_exists('compressionIsAvailable') && compressionIsAvailable()));
  if ($levelText !== '' && $encryptionIsLoaded !== TRUE) $RowText = 'FAILED, it is at the '.$libraryLevel.' level, & the Encryption Core or PHP\'s sodium extension is unavailable, so nothing can be written to it';
  else if (storageLevelRank($highestLevel) >= 1 && $encryptionIsLoaded !== TRUE) $RowText = 'FAILED, its users may raise it to the '.$highestLevel.' level, & the Encryption Core or PHP\'s sodium extension is unavailable, so nothing can be written to a space raised';
  else if ($libraryLevel === 'user' && !(function_exists('userKeysAreAvailable') && userKeysAreAvailable())) $RowText = 'FAILED, it is at the user level, & PHP\'s sodium extension offers no Argon2id or no sealed boxes, so no user can be given a key';
  else if ($highestLevel === 'user' && !(function_exists('userKeysAreAvailable') && userKeysAreAvailable())) $RowText = 'FAILED, its users may raise it to the user level, & PHP\'s sodium extension offers no Argon2id or no sealed boxes, so no user can be given a key';
  else if (!$compressionIsHere) $RowText = 'FAILED, its Compression is '.$libraryCompression.', & PHP\'s zlib extension is not loaded, so nothing more is compressed, & a file compressed already cannot be read';
  else if ($libraryRecord['Placed'] && ($storageSettings['LibraryLoc'] === '' or !is_dir($storageSettings['LibraryLoc']))) $RowText = 'FAILED, '.$storageSettings['LibraryLoc'].' is missing. Run -fp as root';
  else if ($libraryRecord['Placed'] && $ownerNumber === -1) $RowText = 'OK, '.$libraryRecord['Kind'].$levelText.$choiceText.', made on first use at '.$libraryRecord['Root'];
  else if ($ownerNumber === -1) $RowText = 'FAILED, '.$libraryRecord['Root'].' is missing';
  else if ($webNumber !== -1 && $ownerNumber !== $webNumber && $libraryRecord['Writers'] !== 'none') $RowText = 'FAILED, '.$libraryRecord['Root'].' is not '.$ApacheUser.'\'s, & must be for it to be written';
  else $RowText = 'OK, '.$libraryRecord['Kind'].$levelText.$choiceText.($libraryRecord['Kind'] === 'shared' ? ', '.($libraryRecord['Writers'] === 'none' ? 'nobody writes' : $libraryRecord['Writers'].' write') : '').', '.$libraryRecord['Root'];
  if (strpos($RowText, 'OK') === 0 && ($libraryLevel === 'install' or in_array('install', libraryLevelChoices($libraryRecord), TRUE)) && $libraryDevice === (int)$secretDevice) $RowText .= ', on the disk its data key is on';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RowText is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $levelText, $diskPath, $libraryLevel, $highestLevel, $choiceText, $libraryCompression, $compressionIsHere, $ownerNumber, $libraryDevice, $diskStatus, $storageSettings, $libraryRecord, $webNumber,
    $secretDevice, $encryptionIsLoaded);
  return $RowText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe every library an administrator listed, for the report -v prints.
// / Accepts nothing. Returns the report's sections, each a list of rows with a label, a text & whether the row failed.
// / describeStorageLibrary() describes each library. From v5.1.0 the data key has a row of its own, which fails where it is
// / missing & a library is at the install level, or at the user level from v5.1.0, whose files the data key encrypts until
// / each user's page seals them with their own key, or lets its users raise it to either from v5.1.0. Where a library is at
// / the user level, or lets its users raise it to it, recovery keys have a row of their own, from v5.1.0, as
// / describeRecoveryKeys() in the Authentication Core describes them.
// / A library that cannot be used says why. Nothing is made, changed or logged, because -v changes nothing.
function storageReportSections() {
  // / Set variables.
  global $ApacheUser, $SecretLoc, $EnableMemoryProtection;
  $ReportSections = array('Libraries' => array());
  $storageSettings = $libraryRecord = $webRecord = array();
  $settingsAreWhole = $encryptionIsLoaded = $keyIsNeeded = $keyRowFailed = $userLevelIsHere = FALSE;
  $libraryName = $rowText = $problemText = $keyRowText = '';
  $webNumber = $secretDevice = -1;
  // / The status is what lstat hands back, which is FALSE until Secrets is found.
  $secretStatus = FALSE;
  list ($storageSettings, $settingsAreWhole) = storageSettings(FALSE);
  if (function_exists('posix_getpwnam')) $webRecord = @posix_getpwnam((string)$ApacheUser);
  $webNumber = is_array($webRecord) ? (int)$webRecord['uid'] : -1;
  $encryptionIsLoaded = storageEncryptionIsLoaded();
  if (isset($SecretLoc) && (string)$SecretLoc !== '') $secretStatus = @lstat((string)$SecretLoc);
  $secretDevice = is_array($secretStatus) ? (int)$secretStatus['dev'] : -1;
  foreach ($storageSettings['Libraries'] as $libraryName => $libraryRecord) {
    redeclare($rowText, describeStorageLibrary($storageSettings, $libraryRecord, $webNumber, $secretDevice, $encryptionIsLoaded));
    if (storageLibraryEncrypts($libraryRecord)) $keyIsNeeded = TRUE;
    if ((string)($libraryRecord['Level'] ?? 'none') === 'user' or (string)($libraryRecord['UpTo'] ?? 'none') === 'user') $userLevelIsHere = TRUE;
    $ReportSections['Libraries'][] = array('Label' => (string)$libraryName, 'Text' => $rowText, 'Failed' => (strpos($rowText, 'FAILED') === 0)); }
  foreach ($storageSettings['Refused'] as $libraryName => $problemText) $ReportSections['Libraries'][] = array('Label' => (string)$libraryName, 'Text' => 'FAILED, '.$problemText, 'Failed' => TRUE);
  if (function_exists('describeDataKey')) list ($keyRowText, $keyRowFailed) = describeDataKey($keyIsNeeded);
  if ($keyRowText !== '') $ReportSections['Libraries'][] = array('Label' => 'Data key', 'Text' => $keyRowText, 'Failed' => $keyRowFailed);
  if ($userLevelIsHere && function_exists('describeRecoveryKeys')) $ReportSections['Libraries'][] = array('Label' => 'Recovery keys', 'Text' => describeRecoveryKeys(), 'Failed' => FALSE);
  $ReportSections['Libraries'][] = array('Label' => 'Trash', 'Text' => ((int)$storageSettings['TrashDays'] === 0 ? 'Kept until it is emptied' : 'Emptied after '.(int)$storageSettings['TrashDays'].' day(s)'), 'Failed' => !$settingsAreWhole);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSettings, $libraryRecord, $webRecord, $settingsAreWhole, $encryptionIsLoaded, $keyIsNeeded, $keyRowFailed, $userLevelIsHere, $libraryName, $rowText, $problemText, $keyRowText, $webNumber, $secretDevice, $secretStatus);
  return $ReportSections; }
// / -----------------------------------------------------------------------------------
?>
