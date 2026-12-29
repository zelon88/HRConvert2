<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProprietary Engine, Copyright on 12/11/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / File Information ...
// / v5.1.8.
// / The App Core, one of the Engine's cores, from v5.1.7.
// / An app is a folder of files a browser runs, in Resources/Apps, described by its manifest, app.json. It is pages, scripts, styles,
// / images & fonts, & nothing a server runs, so no app ever reaches the disk, a library, a key or another app itself.
// / This core serves an app's files through the application's entry point, every one with a policy that keeps it in a sandbox. An app's
// / page is sent only into a frame of a page of this site, where it may run only the scripts it ships, may connect to nothing, & cannot
// / reach the page around it. The page that frames it is sent a policy that keeps its frames on this site, so an app cannot leave for
// / another site with what it was shown.
// / An app asks the page around it for what it needs, by a message the interface answers. The Engine says what each app may ask for,
// / from its manifest, & the interface holds it to that, because the page is the only thing that holds the key that signs its user in.
// / Documentation/ABOUT_APPS.txt says what an app may ask & how it is answered.
// / The application names each app it accepts, & the exact version it must report, in $EngineAcceptedApps in its contract, & a folder
// / in Resources/Apps that is not named there is never read.
// / The application pins it exactly via $RequiredAppCoreVersion, & the Engine loads it with loadAppCore() when an app's file is asked
// / for, when the application lists its apps & for -v.
// / It raises no error of its own. An app it refuses is a warning, because the application's own folder caused it & it was handled.
// / From v5.1.8 an app may ask to open a user's files, of the kinds its manifest names. The application's Files page offers it
// / for each file of those kinds, & the page that frames it is handed the one file its user opened it with, which that page reads for it.
// / See Documentation/ABOUT_APPS.txt.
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
$AppCoreVersion = 'v5.1.8';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to report which apps this application accepts & at what version.
// / Accepts nothing. Returns an array keyed by the app's name, valued by the exact version it must report.
// / An app is code a browser runs for the application's users, so this is an allowlist for the same reason getAcceptedPipelines() is one,
// / & a folder in Resources/Apps that is not named here is never read. It is read from $EngineAcceptedApps, which the application's
// / contract sets, & an application that sets none accepts no app. A name is a capital letter & up to 31 letters & digits, because it
// / names a folder & rides in an address, & a version is v & three numbers. An entry that is neither costs that entry, & is a warning.
// / A list is read once a request, & what was accepted from it is kept in a static, so a request that asks often warns once. The static
// / holds nothing secret & is never purged, because purging a static empties it.
function getAcceptedApps() {
  // / Set variables.
  global $EngineAcceptedApps, $EnableMemoryProtection;
  static $listsRead = array();
  $AcceptedApps = array();
  $appName = $appVersion = $listKey = '';
  $listKey = isset($EngineAcceptedApps) ? hash('sha256', serialize($EngineAcceptedApps)) : 'unset';
  if (isset($listsRead[$listKey])) $AcceptedApps = $listsRead[$listKey];
  else {
    if (isset($EngineAcceptedApps) && !is_array($EngineAcceptedApps)) warningEntry('The application\'s list of accepted apps is not a list, so no app was accepted.');
    else if (isset($EngineAcceptedApps)) foreach ($EngineAcceptedApps as $appName => $appVersion) {
      if (!is_string($appName) or preg_match('/^[A-Z][A-Za-z0-9]{0,31}$/D', $appName) !== 1) warningEntry('The application\'s list of accepted apps names '.printableText((string)$appName, TRUE).', which is not a plain name. It was refused.');
      else if (!is_string($appVersion) or preg_match('/^v[0-9]+\.[0-9]+\.[0-9]+$/D', trim($appVersion)) !== 1) warningEntry('The application\'s list of accepted apps pins '.$appName.' to something that is not a version. It was refused.');
      else $AcceptedApps[$appName] = trim($appVersion); }
    $listsRead[$listKey] = $AcceptedApps; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AcceptedApps is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $appName, $appVersion, $listKey);
  return $AcceptedApps; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name what an app may ask the page around it for.
// / Accepts nothing. Returns each permission an app's manifest may name.
// / storage is a folder of the user's own, in their first personal library they may write, which the app reads & writes through the
// / page. An app that names nothing may still run, & is given nothing but the page's color & language.
// / From v5.1.8 open is the one file its user opened it with from the Files page, of a kind its manifest's Opens names, which
// / the page reads for it. The app may read that file & nothing else of the user's, & may change nothing.
function appPermissions() {
  // / Set variables.
  $AppPermissions = array('storage', 'open');
  return $AppPermissions; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the kinds of file an app may hold, & the type each is sent as.
// / Accepts nothing. Returns the types, keyed by the lowest case extension.
// / An app is what a browser runs & shows, so it holds pages, scripts, styles, JSON, images & fonts, & nothing a server would run or a
// / browser would hand to another program. A page is the only kind a browser runs as a page, & it is sent only into a frame.
function appFileTypes() {
  // / Set variables.
  $AppFileTypes = array('html' => 'text/html; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'css' => 'text/css; charset=utf-8', 'json' => 'application/json; charset=utf-8',
    'svg' => 'image/svg+xml', 'png' => 'image/png', 'webp' => 'image/webp', 'woff2' => 'font/woff2');
  return $AppFileTypes; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a path may name one of an app's files.
// / Accepts the path, relative to the app's folder. Returns TRUE where it may.
// / A path is up to 8 names joined by slashes, each beginning with a letter or a digit & made of up to 64 letters, digits, dots, dashes &
// / underscores, so none is . or .. or hidden, & the last ends with a kind of file appFileTypes() names. index.html is never one,
// / because every folder holds one, & it keeps the folder from being listed rather than belonging to an app.
function appFilePathIsUsable($relativePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PathIsUsable = FALSE;
  $pathNames = array();
  $pathName = $lastName = '';
  if (is_string($relativePath) && $relativePath !== '' && strlen($relativePath) <= 255) {
    $pathNames = explode('/', $relativePath);
    $PathIsUsable = (count($pathNames) <= 8);
    foreach ($pathNames as $pathName) if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/D', $pathName) !== 1) $PathIsUsable = FALSE;
    $lastName = (string)end($pathNames);
    if ($PathIsUsable) $PathIsUsable = (array_key_exists(strtolower(pathinfo($lastName, PATHINFO_EXTENSION)), appFileTypes()) && strtolower($lastName) !== 'index.html'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $PathIsUsable is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $pathNames, $pathName, $lastName, $relativePath);
  return $PathIsUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find an app's folder, without following a link.
// / Accepts the app's name. Returns whether it was found, its path & what was wrong, in that order.
// / Resources/Apps & the app's folder are each looked at with lstat, so a link in either place is found & never followed.
function findAppFolder($appName) {
  // / Set variables.
  global $InstLoc, $EnableMemoryProtection;
  $FolderWasFound = FALSE;
  $FolderPath = $FolderProblem = '';
  $appsPath = '';
  // / Each status is what lstat hands back, which is FALSE until a folder is found.
  $appsStatus = $folderStatus = FALSE;
  $appsPath = rtrim((string)$InstLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'Apps';
  $FolderPath = $appsPath.DIRECTORY_SEPARATOR.(string)$appName;
  clearstatcache(TRUE, $appsPath);
  clearstatcache(TRUE, $FolderPath);
  $appsStatus = @lstat($appsPath);
  if (is_array($appsStatus) && ((int)$appsStatus['mode'] & 0170000) === 0040000) $folderStatus = @lstat($FolderPath);
  if (!is_array($appsStatus) or ((int)$appsStatus['mode'] & 0170000) !== 0040000) $FolderProblem = 'Resources/Apps is not a folder';
  else if (!is_array($folderStatus)) $FolderProblem = 'its folder is not there';
  else if (((int)$folderStatus['mode'] & 0170000) !== 0040000) $FolderProblem = 'its folder is a link or a file';
  else $FolderWasFound = TRUE;
  if (!$FolderWasFound) $FolderPath = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FolderWasFound, $FolderPath & $FolderProblem are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $appsPath, $appsStatus, $folderStatus, $appName);
  return array($FolderWasFound, $FolderPath, $FolderProblem); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list every file an app's folder holds, without following a link.
// / Accepts the folder's path. Returns whether all it holds may be an app's, its files keyed by their path below the folder & valued by
// / their size, & what was wrong, in that order.
// / Every name is looked at with lstat, so a link is found & never followed. An app that holds a link, or anything but folders & the files
// / appFilePathIsUsable() allows, is refused whole, because what it holds is then not what was reviewed. Each folder's index.html is passed
// / over, because it keeps the folder from being listed. An app holds at most 256 files, each of at most 8 MiB & 64 MiB in all, in
// / folders at most 8 deep, so serving one of its files never walks more than that.
// / Returns a sanity check, because it is longer than 35 lines. A folder that is not clean lists no file, & names what was wrong.
function listAppFiles($folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderIsClean = TRUE;
  $AppFiles = array();
  $FolderProblem = '';
  $ListIsJudged = FALSE;
  $pendingFolders = $childNames = array();
  $currentFolder = $childName = $relativePath = $childPath = '';
  // / The status is what lstat hands back, which is FALSE until a name is found.
  $childStatus = FALSE;
  $childType = $totalBytes = 0;
  $pendingFolders = array('');
  while (count($pendingFolders) > 0 && $FolderIsClean) {
    $currentFolder = array_shift($pendingFolders);
    redeclare($childNames, @scandir($folderPath.($currentFolder === '' ? '' : DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $currentFolder))));
    if (!is_array($childNames)) list ($FolderIsClean, $FolderProblem) = array(FALSE, 'its folder '.($currentFolder === '' ? '' : printableText($currentFolder, TRUE).' ').'cannot be read');
    else foreach (array_diff($childNames, array('.', '..')) as $childName) {
      if (!$FolderIsClean) break;
      redeclare($relativePath, ($currentFolder === '' ? '' : $currentFolder.'/').(string)$childName);
      redeclare($childPath, $folderPath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
      clearstatcache(TRUE, $childPath);
      redeclare($childStatus, @lstat($childPath));
      redeclare($childType, is_array($childStatus) ? ((int)$childStatus['mode'] & 0170000) : 0);
      if ($childType === 0100000 && strtolower((string)$childName) === 'index.html') continue;
      if ($childType === 0040000 && substr_count($relativePath, '/') < 7 && preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/D', (string)$childName) === 1) $pendingFolders[] = $relativePath;
      else if ($childType !== 0100000 or !appFilePathIsUsable($relativePath)) list ($FolderIsClean, $FolderProblem) = array(FALSE, 'it holds '.printableText($relativePath, TRUE).', which no app may hold');
      else if ((int)$childStatus['size'] > 8388608 or count($AppFiles) >= 256 or $totalBytes + (int)$childStatus['size'] > 67108864) list ($FolderIsClean, $FolderProblem) = array(FALSE, 'it holds more than an app may');
      else {
        $AppFiles[$relativePath] = (int)$childStatus['size'];
        $totalBytes += (int)$childStatus['size']; } } }
  if (!$FolderIsClean) $AppFiles = array();
  $ListIsJudged = ($FolderIsClean === ($FolderProblem === ''));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FolderIsClean, $AppFiles, $FolderProblem & $ListIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $pendingFolders, $childNames, $currentFolder, $childName, $relativePath, $childPath, $childStatus, $childType, $totalBytes, $folderPath);
  return array($FolderIsClean, $AppFiles, $FolderProblem, $ListIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a manifest's text is text an app may show, from its manifest.
// / Accepts the value & the most characters it may hold. Returns TRUE where it is UTF-8 text of at most that many characters, with no
// / control character, & with something in it where it must hold at least one.
// / Accepts the least as well, which is 0 or 1.
function appTextIsUsable($textValue, $leastCharacters, $mostCharacters) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TextIsUsable = (is_string($textValue) && preg_match('/^.{'.(int)$leastCharacters.','.(int)$mostCharacters.'}$/uD', $textValue) === 1 && preg_match('/[\x00-\x1F\x7F]/', $textValue) !== 1
    && ((int)$leastCharacters === 0 or trim($textValue) !== ''));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TextIsUsable is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $textValue, $leastCharacters, $mostCharacters);
  return $TextIsUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a manifest's Opens may name the kinds of file an app opens, from v5.1.8.
// / Accepts the value. Returns TRUE where it is a list of 1 to 16 kinds, each once, & each 1 to 16 lowest case letters & digits, as an
// / extension is written without its dot, so a kind is compared with the end of a file's name one way only.
function appOpensAreUsable($openedKinds) {
  // / Set variables.
  global $EnableMemoryProtection;
  $OpensAreUsable = FALSE;
  $openedKind = '';
  if (is_array($openedKinds) && array_values($openedKinds) === $openedKinds && count($openedKinds) >= 1 && count($openedKinds) <= 16) {
    $OpensAreUsable = (count(array_unique(array_filter($openedKinds, 'is_string'))) === count($openedKinds));
    foreach ($openedKinds as $openedKind) if (!is_string($openedKind) or preg_match('/^[a-z0-9]{1,16}$/D', $openedKind) !== 1) $OpensAreUsable = FALSE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $OpensAreUsable is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $openedKind, $openedKinds);
  return $OpensAreUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a request may name a folder or a file to open an app with, as the Storage Core's storageNameIsUsable()
// / checks a name, from v5.1.8.
// / Accepts the name. Returns TRUE where it is up to 255 bytes of UTF-8 text that sanitizePath() leaves as it is, with no slash, & with
// / no space or tab at either end, & is not . or ..
// / It is checked whole, because sanitize() would change a name a user wrote, & the Storage Core checks it again before it is read.
function openedNameIsUsable($itemName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameIsUsable = FALSE;
  $checkedName = '';
  $nameIsChecked = FALSE;
  if (is_string($itemName) && $itemName !== '' && strlen($itemName) <= 255) list ($checkedName, $nameIsChecked) = sanitizePath($itemName, FALSE);
  $NameIsUsable = ($nameIsChecked && $checkedName === $itemName && preg_match('//u', $itemName) === 1 && strpos($itemName, '/') === FALSE
    && $itemName !== '.' && $itemName !== '..' && trim($itemName, " \t") === $itemName);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NameIsUsable is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $checkedName, $nameIsChecked, $itemName);
  return $NameIsUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read an app's manifest, app.json, without executing anything.
// / Accepts the app's folder, its name & the version the application pins it to. Returns whether the manifest may be used, what it says &
// / what was wrong, in that order.
// / A manifest is one JSON object of at most 16 KiB, with nothing nested in it but its list of permissions, & its Opens below, that names
// / each of Name, Version, Title, Description, Author & License, Entry, Icon & Permissions once, & nothing else, so what it says is read
// / only one way.
// / Name is the folder's name, & Version is exactly the version the application pins. Title is 1 to 40 characters, Description up to
// / 200, Author 1 to 80 & License 1 to 40, each without a control character. Entry is the app's page & Icon its picture, each a path
// / below its folder that appFilePathIsUsable() allows, an html file & an svg, png or webp file. Permissions lists what it may ask for,
// / each once, from appPermissions().
// / From v5.1.8 a manifest whose Permissions name open names Opens as well, once, & no other manifest names it. Opens lists the
// / kinds of file the app opens, as appOpensAreUsable() says, & a manifest that may be used always carries it, as an empty list where the
// / app opens nothing, so a manifest written before Opens is read as it always was.
// / Returns a sanity check, because it is longer than 35 lines. A manifest that may not be used says nothing, & names what was wrong.
function readAppManifest($folderPath, $appName, $pinnedVersion) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ManifestIsUsable = $ManifestIsJudged = FALSE;
  $AppManifest = array();
  $ManifestProblem = '';
  $manifestPath = $manifestText = $manifestKey = '';
  $manifestKeys = $manifestValue = $allowedKeys = array();
  // / The status is what lstat hands back, which is FALSE until the manifest is found.
  $manifestStatus = FALSE;
  $keysAreOnce = TRUE;
  $opensIsNamed = $opensIsAsked = FALSE;
  $manifestKeys = array('Name', 'Version', 'Title', 'Description', 'Author', 'License', 'Entry', 'Icon', 'Permissions');
  $manifestPath = (string)$folderPath.DIRECTORY_SEPARATOR.'app.json';
  clearstatcache(TRUE, $manifestPath);
  $manifestStatus = @lstat($manifestPath);
  if (is_array($manifestStatus) && ((int)$manifestStatus['mode'] & 0170000) === 0100000 && (int)$manifestStatus['size'] <= 16384) $manifestText = (string)@file_get_contents($manifestPath, FALSE, NULL, 0, 16385);
  if ($manifestText !== '') $manifestValue = json_decode($manifestText, TRUE, 3);
  $opensIsNamed = (is_array($manifestValue) && array_key_exists('Opens', $manifestValue));
  $opensIsAsked = (is_array($manifestValue) && isset($manifestValue['Permissions']) && is_array($manifestValue['Permissions']) && in_array('open', $manifestValue['Permissions'], TRUE));
  $allowedKeys = $opensIsNamed ? array_merge($manifestKeys, array('Opens')) : $manifestKeys;
  foreach ($allowedKeys as $manifestKey) if (preg_match_all('/"'.$manifestKey.'"\s*:/', $manifestText) !== 1) $keysAreOnce = FALSE;
  if (!$opensIsNamed && preg_match_all('/"Opens"\s*:/', $manifestText) !== 0) $keysAreOnce = FALSE;
  if (!is_array($manifestStatus)) $ManifestProblem = 'it has no manifest';
  else if (((int)$manifestStatus['mode'] & 0170000) !== 0100000 or (int)$manifestStatus['size'] > 16384) $ManifestProblem = 'its manifest is a link, a folder or larger than 16 KiB';
  else if (!is_array($manifestValue) or count(array_diff(array_keys($manifestValue), $allowedKeys)) > 0 or count(array_diff($manifestKeys, array_keys($manifestValue))) > 0 or !$keysAreOnce)
    $ManifestProblem = 'its manifest is not JSON naming each of '.implode(', ', $manifestKeys).' once, & Opens once where it asks to open files, & nothing else';
  else if ($manifestValue['Name'] !== (string)$appName) $ManifestProblem = 'its manifest names another app';
  else if (!is_string($manifestValue['Version']) or $manifestValue['Version'] !== (string)$pinnedVersion) $ManifestProblem = 'it reports '.printableText(is_string($manifestValue['Version']) ? $manifestValue['Version'] : 'no version', TRUE).' & the application requires '.$pinnedVersion;
  else if (!appTextIsUsable($manifestValue['Title'], 1, 40) or !appTextIsUsable($manifestValue['Description'], 0, 200) or !appTextIsUsable($manifestValue['Author'], 1, 80) or !appTextIsUsable($manifestValue['License'], 1, 40))
    $ManifestProblem = 'its manifest\'s Title, Description, Author or License is not text an app may show';
  else if (!appFilePathIsUsable($manifestValue['Entry']) or strtolower(pathinfo((string)$manifestValue['Entry'], PATHINFO_EXTENSION)) !== 'html') $ManifestProblem = 'its manifest\'s Entry is not a page an app may hold';
  else if (!appFilePathIsUsable($manifestValue['Icon']) or !in_array(strtolower(pathinfo((string)$manifestValue['Icon'], PATHINFO_EXTENSION)), array('svg', 'png', 'webp'), TRUE)) $ManifestProblem = 'its manifest\'s Icon is not a picture an app may hold';
  else if (!is_array($manifestValue['Permissions']) or array_values($manifestValue['Permissions']) !== $manifestValue['Permissions'] or count(array_unique(array_filter($manifestValue['Permissions'], 'is_string'))) !== count($manifestValue['Permissions'])
    or count(array_diff($manifestValue['Permissions'], appPermissions())) > 0) $ManifestProblem = 'its manifest asks for something no app may have, or asks twice';
  else if ($opensIsAsked !== $opensIsNamed or ($opensIsNamed && !appOpensAreUsable($manifestValue['Opens']))) $ManifestProblem = 'its manifest\'s Opens is not 1 to 16 kinds of file, each once, beside the open permission';
  else list ($ManifestIsUsable, $AppManifest) = array(TRUE, $manifestValue + array('Opens' => array()));
  $ManifestIsJudged = ($ManifestIsUsable === ($ManifestProblem === '') && $ManifestIsUsable === (count($AppManifest) === count($manifestKeys) + 1));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ManifestIsUsable, $AppManifest, $ManifestProblem & $ManifestIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $manifestPath, $manifestText, $manifestKey, $manifestKeys, $manifestValue, $allowedKeys, $manifestStatus, $keysAreOnce, $opensIsNamed, $opensIsAsked, $folderPath, $appName,
    $pinnedVersion);
  return array($ManifestIsUsable, $AppManifest, $ManifestProblem, $ManifestIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether an app may be served, & to remember it for the rest of the request.
// / Accepts the app's name. Returns whether it may, what is known of it & why it may not, in that order.
// / An app may be served where the application accepts it, its folder is found & holds nothing an app may not, as listAppFiles() says,
// / & its manifest says what it must at the version the application pins, as readAppManifest() says, & names a page & an icon the
// / folder holds. What is known of it is its manifest, its Folder & its Files. One the application accepts that may not be served is a
// / warning, once a request, naming why, because the application's own folder is wrong. The sanity checks both hand back are consumed
// / here, & one that fails refuses the app. Each answer is kept in a static, which holds nothing secret & is never purged, because
// / purging a static empties it.
function verifyApp($appName) {
  // / Set variables.
  global $EnableMemoryProtection;
  static $verifiedApps = array();
  $AppIsUsable = FALSE;
  $AppRecord = array();
  $AppProblem = '';
  $acceptedApps = $appFiles = $appManifest = array();
  $isAccepted = $folderWasFound = $folderIsClean = $listIsJudged = $manifestIsUsable = $manifestIsJudged = FALSE;
  $folderPath = $folderProblem = $walkProblem = $manifestProblem = '';
  if (is_string($appName) && isset($verifiedApps[$appName])) list ($AppIsUsable, $AppRecord, $AppProblem) = $verifiedApps[$appName];
  else {
    $acceptedApps = getAcceptedApps();
    $isAccepted = (is_string($appName) && isset($acceptedApps[$appName]));
    if ($isAccepted) list ($folderWasFound, $folderPath, $folderProblem) = findAppFolder($appName);
    if ($folderWasFound) list ($folderIsClean, $appFiles, $walkProblem, $listIsJudged) = listAppFiles($folderPath);
    if ($folderIsClean && $listIsJudged) list ($manifestIsUsable, $appManifest, $manifestProblem, $manifestIsJudged) = readAppManifest($folderPath, $appName, $acceptedApps[$appName]);
    if (!$isAccepted) $AppProblem = 'the application does not accept it';
    else if (!$folderWasFound) $AppProblem = $folderProblem;
    else if (!$folderIsClean or !$listIsJudged) $AppProblem = ($walkProblem !== '') ? $walkProblem : 'what its folder holds could not be listed';
    else if (!$manifestIsUsable or !$manifestIsJudged) $AppProblem = ($manifestProblem !== '') ? $manifestProblem : 'its manifest could not be read';
    else if (!isset($appFiles[$appManifest['Entry']])) $AppProblem = 'its manifest names '.$appManifest['Entry'].' as its page, & it holds no such file';
    else if (!isset($appFiles[$appManifest['Icon']])) $AppProblem = 'its manifest names '.$appManifest['Icon'].' as its icon, & it holds no such file';
    else list ($AppIsUsable, $AppRecord) = array(TRUE, array_merge($appManifest, array('Folder' => $folderPath, 'Files' => $appFiles)));
    // / An app the application does not accept is no fault of its folder, because any request may name anything, so it is no warning.
    if ($isAccepted && !$AppIsUsable) warningEntry('The app '.$appName.' was refused, because '.$AppProblem.'.');
    if (is_string($appName)) $verifiedApps[$appName] = array($AppIsUsable, $AppRecord, $AppProblem); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AppIsUsable, $AppRecord & $AppProblem are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $acceptedApps, $appFiles, $appManifest, $isAccepted, $folderWasFound, $folderIsClean, $listIsJudged, $manifestIsUsable, $manifestIsJudged, $folderPath, $folderProblem, $walkProblem, $manifestProblem, $appName);
  return array($AppIsUsable, $AppRecord, $AppProblem); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the address a browser fetches one of an app's files at.
// / Accepts the app's name & the file's path below its folder. Returns the address, relative to the page, through the application's
// / entry point, with the app as App & the file as AppFile. An app names its own files the same way, as ?App=Name&AppFile=path, which a
// / browser reads against the address of the page that asks, so it reaches the entry point too.
function appAddress($appName, $relativePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileAddress = engineApplicationEntryPoint().'?App='.rawurlencode((string)$appName).'&AppFile='.str_replace('%2F', '/', rawurlencode((string)$relativePath));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FileAddress is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $appName, $relativePath);
  return $FileAddress; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe an app that may be served, for a page to show.
// / Accepts what verifyApp() knows of it. Returns its Name, Version, Title, Description, Author, License & Permissions, & the addresses of
// / its Page & its Icon, & never where it is on the disk, because a page shows what it is handed.
// / From v5.1.8 it returns the kinds of file the app Opens as well, which is an empty list where it opens none.
function describeAppForPage($appRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AppDescription = array();
  $AppDescription = array('Name' => (string)$appRecord['Name'], 'Version' => (string)$appRecord['Version'], 'Title' => (string)$appRecord['Title'], 'Description' => (string)$appRecord['Description'],
    'Author' => (string)$appRecord['Author'], 'License' => (string)$appRecord['License'], 'Permissions' => array_values((array)$appRecord['Permissions']),
    'Opens' => array_values((array)($appRecord['Opens'] ?? array())), 'Page' => appAddress($appRecord['Name'], $appRecord['Entry']), 'Icon' => appAddress($appRecord['Name'], $appRecord['Icon']));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AppDescription is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $appRecord);
  return $AppDescription; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the apps a page may offer, in the order the application accepts them.
// / Accepts nothing. Returns each app that may be served, as verifyApp() decides & describeAppForPage() describes it.
// / An app that may not be served is left out, & verifyApp() has said why in the log.
function usableApps() {
  // / Set variables.
  global $EnableMemoryProtection;
  $UsableApps = array();
  $appName = $appVersion = '';
  $appIsUsable = FALSE;
  $appRecord = array();
  foreach (getAcceptedApps() as $appName => $appVersion) {
    list ($appIsUsable, $appRecord) = verifyApp($appName);
    if ($appIsUsable) $UsableApps[] = describeAppForPage($appRecord); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $UsableApps is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $appName, $appVersion, $appIsUsable, $appRecord);
  return $UsableApps; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read which app a page was asked to open.
// / Accepts nothing. Returns whether the request names an app that may be served, & that app, as describeAppForPage() describes it,
// / in that order.
// / The name is sent as App, in a form or in the address, as a page's name is, & is sanitized & refused where sanitizing changed it, so a
// / name is never quietly altered. A name the application does not accept is no app, & is no warning, because any request may name anything.
function requestedApp() {
  // / Set variables.
  global $EnableMemoryProtection;
  $AppIsNamed = FALSE;
  $AppDescription = $appRecord = array();
  $rawName = $cleanName = '';
  $nameWasCleaned = $appIsUsable = FALSE;
  if (isset($_POST['App']) && is_string($_POST['App'])) $rawName = (string)$_POST['App'];
  else if (isset($_GET['App']) && is_string($_GET['App'])) $rawName = (string)$_GET['App'];
  if ($rawName !== '' && strlen($rawName) <= 32) list ($cleanName, $nameWasCleaned) = sanitize($rawName, TRUE);
  if ($nameWasCleaned && $cleanName === $rawName && preg_match('/^[A-Z][A-Za-z0-9]{0,31}$/D', $cleanName) === 1 && array_key_exists($cleanName, getAcceptedApps())) list ($appIsUsable, $appRecord) = verifyApp($cleanName);
  if ($appIsUsable) list ($AppIsNamed, $AppDescription) = array(TRUE, describeAppForPage($appRecord));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AppIsNamed & $AppDescription are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $appRecord, $rawName, $cleanName, $nameWasCleaned, $appIsUsable);
  return array($AppIsNamed, $AppDescription); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the apps a page may offer to open a user's file with, from v5.1.8, in the order the application accepts
// / them.
// / Accepts nothing. Returns each app that may be served & asks to open files, as its Name, its Title & the kinds of file it Opens.
// / An app that may not be served is left out, as usableApps() leaves it out, & verifyApp() has said why in the log.
function openingApps() {
  // / Set variables.
  global $EnableMemoryProtection;
  $OpeningApps = array();
  $appDescription = array();
  foreach (usableApps() as $appDescription) if (in_array('open', (array)$appDescription['Permissions'], TRUE) && count((array)$appDescription['Opens']) > 0)
    $OpeningApps[] = array('Name' => (string)$appDescription['Name'], 'Title' => (string)$appDescription['Title'], 'Opens' => array_values((array)$appDescription['Opens']));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $OpeningApps is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $appDescription);
  return $OpeningApps; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read which file a page was asked to open an app with, from v5.1.8.
// / Accepts the app, as describeAppForPage() describes it. Returns whether the request names a file the app may open, & the file, as its
// / Library, its Folder, its Name & its Kind, in that order.
// / The Files page sends a file as AppOpenLibrary, AppOpenFolder & AppOpenName, in a form & never in the address, so the name of a user's
// / file never reaches a server's log or a browser's history. The library is sanitized & refused where sanitizing changed it. The folder,
// / its names joined by slashes with none at either end, & the name are each checked whole by openedNameIsUsable(), because sanitize()
// / would change a name a user wrote, & the Storage Core checks each again when the page reads the file. A file is named only for an app
// / whose manifest asks to open files, & only where its kind, the lowest case extension of its name, is one the app Opens. Anything else
// / names no file, & is no warning, because any request may name anything.
function requestedAppOpen($appDescription) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileIsNamed = FALSE;
  $OpenedFile = array();
  $rawLibrary = $rawFolder = $rawName = $cleanLibrary = $fileKind = $folderName = '';
  $fieldsAreText = $libraryWasCleaned = $folderIsUsable = FALSE;
  $folderNames = array();
  // / All three are sent, each as text, or none is used, so a field sent as anything else never falls back to the top of a library.
  $fieldsAreText = (isset($_POST['AppOpenLibrary'], $_POST['AppOpenFolder'], $_POST['AppOpenName']) && is_string($_POST['AppOpenLibrary']) && is_string($_POST['AppOpenFolder'])
    && is_string($_POST['AppOpenName']) && strlen($_POST['AppOpenLibrary']) <= 32 && strlen($_POST['AppOpenFolder']) <= 4096);
  if ($fieldsAreText) list ($rawLibrary, $rawFolder, $rawName) = array((string)$_POST['AppOpenLibrary'], (string)$_POST['AppOpenFolder'], (string)$_POST['AppOpenName']);
  if ($rawLibrary !== '') list ($cleanLibrary, $libraryWasCleaned) = sanitize($rawLibrary, TRUE);
  $folderNames = ($rawFolder === '') ? array() : explode('/', $rawFolder);
  $folderIsUsable = ($fieldsAreText && count($folderNames) <= 32);
  foreach ($folderNames as $folderName) if (!openedNameIsUsable($folderName)) $folderIsUsable = FALSE;
  $fileKind = strtolower((string)pathinfo($rawName, PATHINFO_EXTENSION));
  if ($libraryWasCleaned && $cleanLibrary === $rawLibrary && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,31}$/D', $cleanLibrary) === 1 && $folderIsUsable && openedNameIsUsable($rawName)
    && in_array('open', (array)($appDescription['Permissions'] ?? array()), TRUE) && in_array($fileKind, (array)($appDescription['Opens'] ?? array()), TRUE))
    list ($FileIsNamed, $OpenedFile) = array(TRUE, array('Library' => $cleanLibrary, 'Folder' => $rawFolder, 'Name' => $rawName, 'Kind' => $fileKind));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FileIsNamed & $OpenedFile are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $rawLibrary, $rawFolder, $rawName, $cleanLibrary, $fileKind, $folderName, $fieldsAreText, $libraryWasCleaned, $folderIsUsable, $folderNames, $appDescription);
  return array($FileIsNamed, $OpenedFile); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to send the page that frames an app a policy that keeps its frames on this site.
// / Accepts nothing. Returns TRUE where it was sent.
// / A page in a sandboxed frame may still send its own frame to another address, carrying whatever it was shown, so the page around it is
// / sent frame-src 'self', which a browser holds every page loaded into its frames to, whoever asks. It is sent beside the policy
// / sendFramingPolicy() sends, & never in its place. A page whose headers were sent already cannot be sent it, which is a warning, & the
// / application draws no app's frame where this was not sent.
function sendAppFramePolicy() {
  // / Set variables.
  $PolicyWasSent = FALSE;
  if (!headers_sent()) {
    header('Content-Security-Policy: frame-src \'self\'', FALSE);
    $PolicyWasSent = TRUE; }
  else warningEntry('A page that frames an app was drawn after its headers were sent, so it could not be sent the policy that keeps its frames on this site, & no app was framed.');
  return $PolicyWasSent; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the policy one of an app's files is sent with.
// / Accepts whether it is a page. Returns the value of its Content-Security-Policy header.
// / A page runs in a sandbox that allows its scripts & nothing else, so it is never of this site, & cannot reach the page around it, a
// / form, a window of its own or anything a browser keeps for this site. It may load only scripts, styles, images, media & fonts from this
// / site, images & media it made itself, & connect to nothing, frame nothing & start no worker. It may be framed only by this site.
// / Any other file is a sandbox that allows nothing, so an image or a script opened on its own runs nothing.
// / A policy on a file a page loads is ignored by a browser, so this matters only where a file is opened as a page of its own.
function appFilePolicy($fileIsPage) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FilePolicy = 'sandbox; default-src \'none\'; frame-ancestors \'none\'';
  if ($fileIsPage === TRUE) $FilePolicy = 'sandbox allow-scripts; default-src \'none\'; script-src \'self\'; style-src \'self\'; img-src \'self\' data: blob:; media-src \'self\' data: blob:; font-src \'self\'; '.
    'connect-src \'none\'; frame-src \'none\'; worker-src \'none\'; manifest-src \'none\'; form-action \'none\'; base-uri \'none\'; frame-ancestors \'self\'';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FilePolicy is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $fileIsPage);
  return $FilePolicy; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to send one of an app's files, or say in one sentence why it was not.
// / Accepts the status, an open handle on the file, what fstat said of it, whether it is a page, its type & whether only its headers are
// / asked for. Returns TRUE where the answer was sent.
// / Every answer is sent nosniff, no-store & Cross-Origin-Resource-Policy cross-origin. An app's page is a page of no site, so a browser
// / takes every request it makes for its own scripts, styles & images as another site's, & refuses what is sent same-origin or same-site.
// / An app's files are code sent to whoever asks, & hold nothing of anybody's, so any site may load them, & no browser guesses what one is.
// / A file is sent with its type & the policy appFilePolicy() gives it, beside the one sendFramingPolicy() sent.
// / A refusal is plain text, sent the policy any file is, with 404, 403 or 405.
function sendAppFile($answerStatus, $fileHandle, $handleStatus, $fileIsPage, $fileType, $headersOnly) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileWasSent = FALSE;
  $refusalTexts = array();
  $refusalTexts = array(403 => 'An app\'s page opens only inside the page that frames it.', 404 => 'That is not one of this server\'s apps.', 405 => 'An app\'s file is only fetched.');
  if (!isset($refusalTexts[$answerStatus]) && $answerStatus !== 200) $answerStatus = 404;
  if (!headers_sent()) {
    http_response_code((int)$answerStatus);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    header('Cross-Origin-Resource-Policy: cross-origin');
    header('Referrer-Policy: no-referrer');
    header('Content-Security-Policy: '.appFilePolicy($answerStatus === 200 && $fileIsPage === TRUE), FALSE);
    if ($answerStatus === 405) header('Allow: GET, HEAD');
    header('Content-Type: '.($answerStatus === 200 ? (string)$fileType : 'text/plain; charset=utf-8'));
    header('Content-Length: '.($answerStatus === 200 ? (int)$handleStatus['size'] : strlen($refusalTexts[$answerStatus].PHP_EOL)));
    if ($headersOnly !== TRUE && $answerStatus === 200) $FileWasSent = (@fpassthru($fileHandle) === (int)$handleStatus['size']);
    else if ($headersOnly !== TRUE) $FileWasSent = (print($refusalTexts[$answerStatus].PHP_EOL)) === 1;
    else $FileWasSent = TRUE; }
  else warningEntry('One of an app\'s files could not be sent, because something was written before its headers.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FileWasSent is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $refusalTexts, $answerStatus, $fileHandle, $handleStatus, $fileIsPage, $fileType, $headersOnly);
  return $FileWasSent; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to answer a request for one of an app's files.
// / Accepts nothing. Returns answered, & a sanity check, in that order.
// / A file is asked for as App & AppFile in the address, by GET or HEAD, & each is sanitized & refused where sanitizing changed it. It
// / is sent where verifyApp() says its app may be served & the file is one listAppFiles() found, through a handle on the file the path names
// / & on nothing put in its place. An app's page is sent only to a browser that says it is going into a frame of a page of this site, as
// / Sec-Fetch-Dest & Sec-Fetch-Site say, which every current browser says, so it never runs as a page of its own in a tab whose page holds
// / a key. A file asked for any other way is answered 404, a page 403 & a method that does not fetch 405, & none is a warning, because any
// / request may ask for anything.
// / Every request this is asked is answered, even one that is refused, so nothing is drawn after it.
// / Returns a sanity check, because it is longer than 35 lines. It says the answer was sent.
function answerAppFileRequest() {
  // / Set variables.
  global $EnableMemoryProtection;
  $EngineAnswer = 'answered';
  $AnswerIsJudged = FALSE;
  $requestMethod = $rawName = $rawPath = $cleanName = $cleanPath = $fileKind = $filePath = '';
  $nameWasCleaned = $pathWasCleaned = $appIsUsable = $fileIsPage = $goesIntoFrame = FALSE;
  $appRecord = $fileTypes = array();
  $fileHandle = NULL;
  // / Each status is what lstat & fstat hand back, which is FALSE until the file is found & opened.
  $fileStatus = $handleStatus = FALSE;
  $answerStatus = 404;
  $requestMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
  $rawName = (isset($_GET['App']) && is_string($_GET['App'])) ? (string)$_GET['App'] : '';
  $rawPath = (isset($_GET['AppFile']) && is_string($_GET['AppFile'])) ? (string)$_GET['AppFile'] : '';
  if ($rawName !== '' && strlen($rawName) <= 32) list ($cleanName, $nameWasCleaned) = sanitize($rawName, TRUE);
  if ($rawPath !== '' && strlen($rawPath) <= 255) list ($cleanPath, $pathWasCleaned) = sanitizePath($rawPath, FALSE);
  if ($nameWasCleaned && $pathWasCleaned && $cleanName === $rawName && $cleanPath === $rawPath && appFilePathIsUsable($cleanPath) && array_key_exists($cleanName, getAcceptedApps())) list ($appIsUsable, $appRecord) = verifyApp($cleanName);
  $fileTypes = appFileTypes();
  $fileKind = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));
  $fileIsPage = ($fileKind === 'html');
  $goesIntoFrame = (strtolower((string)($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '')) === 'iframe' && strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')) === 'same-origin');
  if ($requestMethod !== 'GET' && $requestMethod !== 'HEAD') $answerStatus = 405;
  else if (!$appIsUsable or !isset($appRecord['Files'][$cleanPath]) or !isset($fileTypes[$fileKind])) $answerStatus = 404;
  else if ($fileIsPage && !$goesIntoFrame) $answerStatus = 403;
  else {
    $filePath = (string)$appRecord['Folder'].DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $cleanPath);
    $fileHandle = @fopen($filePath, 'rb');
    if (is_resource($fileHandle)) list ($fileStatus, $handleStatus) = array(@lstat($filePath), @fstat($fileHandle));
    if (is_array($fileStatus) && is_array($handleStatus) && (int)$fileStatus['dev'] === (int)$handleStatus['dev'] && (int)$fileStatus['ino'] === (int)$handleStatus['ino'] && ((int)$handleStatus['mode'] & 0170000) === 0100000) $answerStatus = 200; }
  $AnswerIsJudged = sendAppFile($answerStatus, $fileHandle, $handleStatus, $fileIsPage, (string)($fileTypes[$fileKind] ?? ''), ($requestMethod === 'HEAD'));
  if (is_resource($fileHandle)) fclose($fileHandle);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $EngineAnswer & $AnswerIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $requestMethod, $rawName, $rawPath, $cleanName, $cleanPath, $fileKind, $filePath, $nameWasCleaned, $pathWasCleaned, $appIsUsable, $fileIsPage, $goesIntoFrame, $appRecord, $fileTypes, $fileHandle, $fileStatus, $handleStatus, $answerStatus);
  return array($EngineAnswer, $AnswerIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe every app the application accepts, for the report -v prints.
// / Accepts nothing. Returns the report's sections, each a list of rows with a label, a text & whether the row failed.
// / An app is OK where it may be served, with its version, its title & what it may ask for, & FAILED with why where it may not.
// / From v5.1.8 an app that may open files is said to open the kinds its manifest names, rather than to ask for open.
// / An application that accepts no app says so, & that is no failure. Nothing is changed, & a refused app is a warning as it always is.
function appReportSections() {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReportSections = array('Apps' => array());
  $appName = $appVersion = $appProblem = '';
  $appIsUsable = FALSE;
  $appRecord = $appAsks = array();
  foreach (getAcceptedApps() as $appName => $appVersion) {
    list ($appIsUsable, $appRecord, $appProblem) = verifyApp($appName);
    if ($appIsUsable) redeclare($appAsks, array_values(array_diff((array)$appRecord['Permissions'], array('open'))));
    if ($appIsUsable) $ReportSections['Apps'][] = array('Label' => $appName, 'Text' => 'OK, '.ltrim($appVersion, 'v').', '.$appRecord['Title'].(count($appAsks) > 0 ? ', may ask for '.implode(' & ', $appAsks) : '')
      .(count((array)$appRecord['Opens']) > 0 ? ', opens '.implode(', ', (array)$appRecord['Opens']) : ''), 'Failed' => FALSE);
    else $ReportSections['Apps'][] = array('Label' => $appName, 'Text' => 'FAILED, '.$appProblem, 'Failed' => TRUE); }
  if (count($ReportSections['Apps']) === 0) $ReportSections['Apps'][] = array('Label' => 'Accepted', 'Text' => 'None', 'Failed' => FALSE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ReportSections is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $appName, $appVersion, $appProblem, $appIsUsable, $appRecord, $appAsks);
  return $ReportSections; }
// / -----------------------------------------------------------------------------------
?>
