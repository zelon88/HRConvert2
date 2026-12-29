<?php
// HRProprietary Engine v5.1.7. The unit suite of the App Core, held to every rule ABOUT_APPS.txt says it has.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_apps-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// It loads the tree's own Resources/Engine/Cores/appCore.php, & lifts the kernel functions that core calls out of the tree's own
// Resources/Kernel/kernel.php. Nothing of either is copied into this file. engineApplicationEntryPoint() is a stand-in, because it is the
// Environment Core's & reads the contract.
// It writes an installation's Resources/Apps of its own into the scratch folder: the tree's own Notes, copied, or a Notes of its own where
// the tree carries none, as canon's examples carry none, an app that asks for nothing,
// & one app for each way an app is refused, & holds the core to them.
// What the core answers a browser is asked of sendAppFile(), answerAppFileRequest() & sendAppFramePolicy() lifted a second time into a
// namespace of their own, where header(), http_response_code(), headers_sent() & fpassthru() are stand-ins that keep what they were asked,
// so every header & status is read as a web server would send it, & every body as it is written.
// It removes nothing. Every file it writes is beneath the scratch folder, & a file it changes is one it wrote.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
$appCoreFile = $tree.'/Resources/Engine/Cores/appCore.php';
if (!is_file($appCoreFile)) testStop($tree.' has no App Core. This suite tests Resources/Engine/Cores/appCore.php, from v5.1.7.');

// What the kernel, the Engine & the application would have set before the App Core was loaded.
$EnableMemoryProtection = TRUE;
$Verbose = TRUE;
$LogFile = '';
$CoreLoaded = TRUE;
$InstLoc = makeFolder(scratchPath('apps'), 0700);
$TestLog = array();

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'printableText', 'redeclare', 'sanitizeString', 'sanitize', 'sanitizePath'), array());
require $appCoreFile;
liftFunctionsInto('AppWeb', $appCoreFile, array('sendAppFile', 'answerAppFileRequest', 'sendAppFramePolicy'), array());
standInFor('AppWeb', array('header', 'http_response_code', 'headers_sent', 'fpassthru'));

// The Environment Core's name for the entry point, which reads the contract. Here it is the Engine's default, app.php.
function engineApplicationEntryPoint() {
  return 'app.php'; }

// Says whether the log holds a line that holds the text named.
function logHolds($expectedText) {
  foreach ((array)$GLOBALS['TestLog'] as $logLine) if (strpos($logLine, $expectedText) !== FALSE) return TRUE;
  return FALSE; }

// Writes one file of an app beneath Resources/Apps, making the folders it is in.
function appFile($relativePath, $fileText) {
  $filePath = $GLOBALS['InstLoc'].'/Resources/Apps/'.$relativePath;
  $folderPath = $GLOBALS['InstLoc'].'/Resources/Apps';
  if (!is_dir($folderPath)) makeFolder($folderPath, 0700);
  foreach (explode('/', dirname($relativePath)) as $folderName) {
    $folderPath .= '/'.$folderName;
    if (!is_dir($folderPath)) makeFolder($folderPath, 0700); }
  return writeScratchFile($filePath, $fileText, 0600); }

// A manifest, as JSON written one key to a line, with what is named changed & every key named null left out.
function manifest($appName, $changes) {
  $fields = array_merge(array('Name' => $appName, 'Version' => 'v1.0.0', 'Title' => $appName, 'Description' => 'A test app.', 'Author' => 'The suite', 'License' => 'GPLv3',
    'Entry' => 'app.html', 'Icon' => 'icon.svg', 'Permissions' => array()), $changes);
  foreach ($fields as $fieldName => $fieldValue) if ($fieldValue === NULL) unset($fields[$fieldName]);
  return json_encode($fields, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n"; }

// An app that may be served, but for what is changed in its manifest, & whatever else a check writes into its folder.
function simpleApp($appName, $changes) {
  appFile($appName.'/app.json', manifest($appName, $changes));
  appFile($appName.'/app.html', "<!DOCTYPE html>\n<html lang=\"en\"><head><meta charset=\"utf-8\"><title>".$appName."</title></head><body></body></html>\n");
  appFile($appName.'/icon.svg', "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 8 8\"></svg>\n");
  return TRUE; }

// What a web server would have been asked to send, by the stand-ins: the status, every header with whether it replaced one, & the body.
function webAnswer($callAnswer) {
  $GLOBALS['TestWeb'] = array('Status' => 0, 'Headers' => array(), 'Sent' => FALSE);
  setHooks(array(
    'headers_sent' => function ($arguments, $calls) { return array('answer', $GLOBALS['TestWeb']['Sent']); },
    'http_response_code' => function ($arguments, $calls) { $GLOBALS['TestWeb']['Status'] = (int)$arguments[0]; return array('answer', TRUE); },
    'header' => function ($arguments, $calls) { $GLOBALS['TestWeb']['Headers'][] = array((string)$arguments[0], (isset($arguments[1]) ? (bool)$arguments[1] : TRUE)); return array('answer', NULL); }));
  ob_start();
  $answered = $callAnswer();
  $body = ob_get_clean();
  setHooks(array());
  return array($answered, $GLOBALS['TestWeb']['Status'], $GLOBALS['TestWeb']['Headers'], $body); }

// The value of one header in what was sent, or every value of it joined by | where it was sent more than once.
function sentHeader($headers, $headerName) {
  $values = array();
  foreach ($headers as $header) if (stripos($header[0], $headerName.':') === 0) $values[] = trim(substr($header[0], strlen($headerName) + 1));
  return implode('|', $values); }

// Asks for a file of an app as a browser would, by GET unless another method is named, saying where it is going as the headers named say.
function askForAppFile($appName, $relativePath, $fetchHeaders, $requestMethod = 'GET') {
  $_GET = array('App' => $appName, 'AppFile' => $relativePath);
  $_POST = array();
  $_SERVER['REQUEST_METHOD'] = $requestMethod;
  unset($_SERVER['HTTP_SEC_FETCH_DEST'], $_SERVER['HTTP_SEC_FETCH_SITE']);
  foreach ($fetchHeaders as $headerName => $headerValue) $_SERVER[$headerName] = $headerValue;
  return webAnswer(function () { return \AppWeb\answerAppFileRequest(); }); }


// The installation's apps. Notes is the tree's own, copied whole, or, where the tree carries none, one the suite writes with the files &
// the manifest the checks below ask of it. Plain asks for nothing & holds a folder. Each other is refused for one reason.
if (is_dir($tree.'/Resources/Apps/Notes')) foreach (scandir($tree.'/Resources/Apps/Notes') as $notesName) if (is_file($tree.'/Resources/Apps/Notes/'.$notesName)) appFile('Notes/'.$notesName, (string)file_get_contents($tree.'/Resources/Apps/Notes/'.$notesName));
if (!is_dir($tree.'/Resources/Apps/Notes')) {
  appFile('Notes/app.json', manifest('Notes', array('Entry' => 'notes.html', 'Permissions' => array('storage'))));
  appFile('Notes/notes.html', "<!DOCTYPE html>\n<html lang=\"en\"><head><meta charset=\"utf-8\"><title>Notes</title><link rel=\"stylesheet\" href=\"notes.css\"></head><body><script src=\"notes.js\"></script></body></html>\n");
  appFile('Notes/notes.css', "body { margin: 0; }\n");
  appFile('Notes/notes.js', "'use strict';\n");
  appFile('Notes/icon.svg', "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 8 8\"></svg>\n"); }
// The version Notes says it is, which the application pins it at, so a tree may carry any build of its own.
$notesPin = (string)(json_decode((string)file_get_contents($InstLoc.'/Resources/Apps/Notes/app.json'), TRUE)['Version'] ?? '');
appFile('index.html', "<!DOCTYPE html>\n<title>Nothing is served from this folder.</title>\n");
simpleApp('Plain', array());
appFile('Plain/index.html', "<!DOCTYPE html>\n<title>Nothing is served from this folder.</title>\n");
appFile('Plain/css/look.css', "body { color: black; }\n");
appFile('Plain/css/index.html', "<!DOCTYPE html>\n<title>Nothing is served from this folder.</title>\n");
simpleApp('Script', array());
appFile('Script/run.php', "<?php echo 'Never run.';\n");
simpleApp('Hidden', array());
appFile('Hidden/.htaccess', "Options +ExecCGI\n");
simpleApp('Linked', array());
if (!symlink('/etc/hostname', $InstLoc.'/Resources/Apps/Linked/hostname.txt')) testStop('A link could not be made in the scratch folder.');
simpleApp('Deep', array());
appFile('Deep/a/b/c/d/e/f/g/h/deep.css', "body { color: black; }\n");
simpleApp('Wrong', array('Version' => 'v2.0.0'));
simpleApp('Twice', array());
appFile('Twice/app.json', str_replace("\"Title\": \"Twice\",", "\"Title\": \"Twice\",\n    \"Title\": \"Once more\",", manifest('Twice', array())));
simpleApp('Extra', array('Network' => 'everywhere'));
simpleApp('Nested', array('Permissions' => array(array('storage' => TRUE))));
simpleApp('Asks', array('Permissions' => array('storage', 'network')));
simpleApp('AsksTwice', array('Permissions' => array('storage', 'storage')));
simpleApp('NoPage', array('Entry' => 'missing.html'));
simpleApp('BadIcon', array('Icon' => 'app.html'));
simpleApp('BadTitle', array('Title' => "Two\nlines"));
simpleApp('Other', array('Name' => 'Notes'));
simpleApp('Big', array('Description' => 'A test app.'));
appFile('Big/app.json', manifest('Big', array())."\n".str_repeat(' ', 16384));
$EngineAcceptedApps = array('Notes' => $notesPin, 'Plain' => 'v1.0.0', 'Script' => 'v1.0.0', 'Hidden' => 'v1.0.0', 'Linked' => 'v1.0.0', 'Deep' => 'v1.0.0', 'Wrong' => 'v1.0.0',
  'Twice' => 'v1.0.0', 'Extra' => 'v1.0.0', 'Nested' => 'v1.0.0', 'Asks' => 'v1.0.0', 'AsksTwice' => 'v1.0.0', 'NoPage' => 'v1.0.0', 'BadIcon' => 'v1.0.0', 'BadTitle' => 'v1.0.0',
  'Other' => 'v1.0.0', 'Big' => 'v1.0.0', 'Absent' => 'v1.0.0', 'lower' => 'v1.0.0', 'Vers' => 'one', 7 => 'v1.0.0');


// Part 1. What may name one of an app's files, what an app may hold & what it may ask for.
check('a path is up to 8 plain names, each beginning with a letter or a digit, ending with a kind an app may hold', appFilePathIsUsable('notes.js') && appFilePathIsUsable('css/look.css')
  && appFilePathIsUsable('a/b/c/d/e/f/g/h.svg') && !appFilePathIsUsable('a/b/c/d/e/f/g/h/i.svg') && !appFilePathIsUsable('../app.json') && !appFilePathIsUsable('./notes.js')
  && !appFilePathIsUsable('.htaccess') && !appFilePathIsUsable('/notes.js') && !appFilePathIsUsable('css//look.css') && !appFilePathIsUsable('run.php') && !appFilePathIsUsable('notes js')
  && !appFilePathIsUsable('') && !appFilePathIsUsable(array('notes.js')) && !appFilePathIsUsable(str_repeat('a', 61).'.js'.'/'.str_repeat('b', 200).'.js'));
check('every folder\'s index.html is never one of an app\'s files', !appFilePathIsUsable('index.html') && !appFilePathIsUsable('css/INDEX.HTML') && appFilePathIsUsable('notes.html'));
check('an app holds pages, scripts, styles, JSON, pictures & fonts, & nothing else', array_keys(appFileTypes()) === array('html', 'js', 'css', 'json', 'svg', 'png', 'webp', 'woff2')
  && appFileTypes()['html'] === 'text/html; charset=utf-8' && appFileTypes()['js'] === 'text/javascript; charset=utf-8');
check('an app may ask for storage, & from v5.1.8 to open the file its user opened it with, & for nothing else', appPermissions() === array('storage', 'open'));


// Part 2. The application's allowlist, $EngineAcceptedApps.
$accepted = getAcceptedApps();
check('every plain name pinned to v & three numbers is accepted, in the order the contract names them', array_keys($accepted) === array('Notes', 'Plain', 'Script', 'Hidden', 'Linked', 'Deep', 'Wrong',
  'Twice', 'Extra', 'Nested', 'Asks', 'AsksTwice', 'NoPage', 'BadIcon', 'BadTitle', 'Other', 'Big', 'Absent') && $accepted['Notes'] === $notesPin, json_encode(array_keys($accepted)));
check('a name that is not plain, & a pin that is not a version, each cost that entry, with a warning', logHolds('WARNING!!! The application\'s list of accepted apps names lower, which is not a plain name. It was refused.')
  && logHolds('WARNING!!! The application\'s list of accepted apps names 7, which is not a plain name. It was refused.')
  && logHolds('WARNING!!! The application\'s list of accepted apps pins Vers to something that is not a version. It was refused.'), implode("\n", $TestLog));
$TestLog = array();
check('a list is read once a request, so asking again warns again about nothing', getAcceptedApps() === $accepted && count($TestLog) === 0, implode("\n", $TestLog));
$keptList = $EngineAcceptedApps;
$EngineAcceptedApps = 'Notes';
check('a list that is not a list accepts nothing, with a warning', getAcceptedApps() === array() && logHolds('WARNING!!! The application\'s list of accepted apps is not a list, so no app was accepted.'));
unset($EngineAcceptedApps);
check('an application that names no list accepts no app, & says nothing', getAcceptedApps() === array() && count($TestLog) === 1);
$EngineAcceptedApps = $keptList;
$TestLog = array();


// Part 3. What an app's folder may hold. Every name is looked at with lstat, & one thing an app may not hold refuses it whole.
list ($folderIsClean, $appFiles, $folderProblem, $listIsJudged) = listAppFiles($InstLoc.'/Resources/Apps/Plain');
check('an app\'s files are listed by their path below its folder, with their size, & every folder\'s index.html is passed over', $folderIsClean && $listIsJudged && $folderProblem === ''
  && array_keys($appFiles) == array('app.html', 'app.json', 'icon.svg', 'css/look.css') && $appFiles['css/look.css'] === 23, json_encode($appFiles));
foreach (array('Script' => 'it holds run.php, which no app may hold', 'Hidden' => 'it holds .htaccess, which no app may hold', 'Linked' => 'it holds hostname.txt, which no app may hold',
  'Deep' => 'it holds a/b/c/d/e/f/g/h, which no app may hold') as $appName => $expectedProblem) {
  list ($folderIsClean, $appFiles, $folderProblem, $listIsJudged) = listAppFiles($InstLoc.'/Resources/Apps/'.$appName);
  check('an app that holds what '.$appName.' holds lists nothing, & says '.$expectedProblem, !$folderIsClean && $listIsJudged && $appFiles === array() && $folderProblem === $expectedProblem, $folderProblem); }
list ($folderIsClean, $appFiles, $folderProblem, $listIsJudged) = listAppFiles($InstLoc.'/Resources/Apps/Nowhere');
check('a folder that cannot be read lists nothing, & says so', !$folderIsClean && $listIsJudged && $folderProblem === 'its folder cannot be read', $folderProblem);
for ($fileNumber = 0; $fileNumber < 257; $fileNumber++) appFile('Crowded/f'.$fileNumber.'.css', "a {}\n");
list ($folderIsClean, $appFiles, $folderProblem, $listIsJudged) = listAppFiles($InstLoc.'/Resources/Apps/Crowded');
check('an app of more than 256 files is more than an app may hold', !$folderIsClean && $folderProblem === 'it holds more than an app may', $folderProblem);


// Part 4. The manifest, app.json, which names each of nine keys once & nothing else.
list ($manifestIsUsable, $appManifest, $manifestProblem, $manifestIsJudged) = readAppManifest($InstLoc.'/Resources/Apps/Notes', 'Notes', $notesPin);
check('Notes\'s manifest says who it is, its page, its icon & that it asks for storage', $manifestIsUsable && $manifestIsJudged && $manifestProblem === '' && $appManifest['Entry'] === 'notes.html'
  && $appManifest['Icon'] === 'icon.svg' && $appManifest['Permissions'] === array('storage') && $appManifest['Title'] === 'Notes', $manifestProblem);
$expectedProblems = array(
  'Wrong' => 'it reports v2.0.0 & the application requires v1.0.0',
  'Twice' => 'its manifest is not JSON naming each of Name, Version, Title, Description, Author, License, Entry, Icon, Permissions once, & Opens once where it asks to open files, & nothing else',
  'Extra' => 'its manifest is not JSON naming each of Name, Version, Title, Description, Author, License, Entry, Icon, Permissions once, & Opens once where it asks to open files, & nothing else',
  'Nested' => 'its manifest is not JSON naming each of Name, Version, Title, Description, Author, License, Entry, Icon, Permissions once, & Opens once where it asks to open files, & nothing else',
  'Asks' => 'its manifest asks for something no app may have, or asks twice',
  'AsksTwice' => 'its manifest asks for something no app may have, or asks twice',
  'BadIcon' => 'its manifest\'s Icon is not a picture an app may hold',
  'BadTitle' => 'its manifest\'s Title, Description, Author or License is not text an app may show',
  'Other' => 'its manifest names another app',
  'Big' => 'its manifest is a link, a folder or larger than 16 KiB');
foreach ($expectedProblems as $appName => $expectedProblem) {
  list ($manifestIsUsable, $appManifest, $manifestProblem, $manifestIsJudged) = readAppManifest($InstLoc.'/Resources/Apps/'.$appName, $appName, 'v1.0.0');
  check('a manifest like '.$appName.'\'s says nothing, & says '.$expectedProblem, !$manifestIsUsable && $manifestIsJudged && $appManifest === array() && $manifestProblem === $expectedProblem, $manifestProblem); }
list ($manifestIsUsable, $appManifest, $manifestProblem, $manifestIsJudged) = readAppManifest($InstLoc.'/Resources/Apps/Nowhere', 'Nowhere', 'v1.0.0');
check('a folder with no manifest says so', !$manifestIsUsable && $manifestIsJudged && $manifestProblem === 'it has no manifest', $manifestProblem);
check('a title is 1 to 40 characters of text, & a description up to 200, with no control character', appTextIsUsable(str_repeat('é', 40), 1, 40) && !appTextIsUsable(str_repeat('é', 41), 1, 40)
  && !appTextIsUsable('', 1, 40) && !appTextIsUsable('   ', 1, 40) && appTextIsUsable('', 0, 200) && !appTextIsUsable("tab\there", 0, 200) && !appTextIsUsable("\xC3\x28", 0, 200) && !appTextIsUsable(7, 0, 200));


// Part 5. Whether an app may be served, which is decided once a request, & a warning naming why where it may not.
$TestLog = array();
list ($appIsUsable, $appRecord, $appProblem) = verifyApp('Notes');
check('Notes may be served, with its manifest, its folder & its files', $appIsUsable && $appProblem === '' && $appRecord['Name'] === 'Notes' && $appRecord['Folder'] === $InstLoc.'/Resources/Apps/Notes'
  && isset($appRecord['Files']['notes.html'], $appRecord['Files']['notes.js'], $appRecord['Files']['notes.css'], $appRecord['Files']['icon.svg'], $appRecord['Files']['app.json'])
  && !isset($appRecord['Files']['index.html']) && count($TestLog) === 0, $appProblem);
list ($appIsUsable, $appRecord, $appProblem) = verifyApp('Plain');
check('an app that asks for nothing may be served', $appIsUsable && $appRecord['Permissions'] === array(), $appProblem);
foreach (array('Script' => 'it holds run.php, which no app may hold', 'Wrong' => 'it reports v2.0.0 & the application requires v1.0.0',
  'NoPage' => 'its manifest names missing.html as its page, & it holds no such file', 'Absent' => 'its folder is not there') as $appName => $expectedProblem) {
  $TestLog = array();
  list ($appIsUsable, $appRecord, $appProblem) = verifyApp($appName);
  list ($againIsUsable, $againRecord, $againProblem) = verifyApp($appName);
  check($appName.' may not be served, because '.$expectedProblem.', which is a warning once a request', !$appIsUsable && $appRecord === array() && $appProblem === $expectedProblem && !$againIsUsable
    && $againProblem === $expectedProblem && $TestLog === array('WARNING!!! The app '.$appName.' was refused, because '.$expectedProblem.'.'), implode("\n", $TestLog)); }
$TestLog = array();
list ($appIsUsable, $appRecord, $appProblem) = verifyApp('Stranger');
check('an app the application does not accept is not served, & is no warning, because any request may name anything', !$appIsUsable && $appProblem === 'the application does not accept it' && count($TestLog) === 0);
check('a name that is not text is not served either', verifyApp(array('Notes'))[0] === FALSE && verifyApp(NULL)[0] === FALSE && count($TestLog) === 0);


// Part 6. What a page is told of each app, & where its files are fetched.
$TestLog = array();
$usable = usableApps();
check('the App Launcher is told of each app that may be served, in the order the contract names them, & of no other', array_column($usable, 'Name') === array('Notes', 'Plain'), json_encode(array_column($usable, 'Name')));
check('each is described by its manifest, with the kinds of file it opens, the addresses of its page & its icon, & never where it is on the disk', isset($usable[0]) && array_keys($usable[0]) === array('Name', 'Version', 'Title',
  'Description', 'Author', 'License', 'Permissions', 'Opens', 'Page', 'Icon') && $usable[0]['Opens'] === array() && $usable[0]['Page'] === 'app.php?App=Notes&AppFile=notes.html'
  && $usable[0]['Icon'] === 'app.php?App=Notes&AppFile=icon.svg' && strpos(json_encode($usable), $InstLoc) === FALSE, json_encode($usable));
check('a file in a folder keeps its slash in its address, & everything else is encoded', appAddress('Plain', 'css/look.css') === 'app.php?App=Plain&AppFile=css/look.css'
  && appAddress('Plain', 'a b.css') === 'app.php?App=Plain&AppFile=a%20b.css');
check('the apps refused were said once this request, & listing them again says nothing more', !logHolds('The app Notes') && !logHolds('The app Plain'), implode("\n", $TestLog));


// Part 7. The app a request names, as App in a form or in the address.
$_POST = array('App' => 'Notes');
$_GET = array('App' => 'Plain');
list ($appIsNamed, $appDescription) = requestedApp();
check('what a form names is read before what the address names', $appIsNamed && $appDescription['Name'] === 'Notes' && $appDescription['Page'] === 'app.php?App=Notes&AppFile=notes.html');
$_POST = array();
check('the address names one where the form does not', requestedApp()[1]['Name'] === 'Plain');
$TestLog = array();
foreach (array('Notes ', 'notes', 'Notes/../Plain', 'Stranger', 'Script', '') as $namedApp) {
  $_GET = array('App' => $namedApp);
  check('a request naming '.json_encode($namedApp).' names no app, & says nothing', requestedApp() === array(FALSE, array()) && count($TestLog) === 0, implode("\n", $TestLog)); }
$_GET = array('App' => array('Notes'));
check('a name sent as a list names no app', requestedApp() === array(FALSE, array()));


// Part 8. What a browser is sent for one of an app's files.
$frame = array('HTTP_SEC_FETCH_DEST' => 'iframe', 'HTTP_SEC_FETCH_SITE' => 'same-origin');
$pagePolicy = 'sandbox allow-scripts; default-src \'none\'; script-src \'self\'; style-src \'self\'; img-src \'self\' data: blob:; media-src \'self\' data: blob:; font-src \'self\'; '
  .'connect-src \'none\'; frame-src \'none\'; worker-src \'none\'; manifest-src \'none\'; form-action \'none\'; base-uri \'none\'; frame-ancestors \'self\'';
$filePolicy = 'sandbox; default-src \'none\'; frame-ancestors \'none\'';
list ($answered, $status, $headers, $body) = askForAppFile('Notes', 'notes.html', $frame);
check('an app\'s page asked for into a frame of this site is sent whole, as a page', $answered === array('answered', TRUE) && $status === 200 && sentHeader($headers, 'Content-Type') === 'text/html; charset=utf-8'
  && $body === file_get_contents($InstLoc.'/Resources/Apps/Notes/notes.html') && sentHeader($headers, 'Content-Length') === (string)strlen($body), $status.' '.json_encode($headers));
check('& in a sandbox that runs its own scripts & nothing else, connects to nothing & may be framed only by this site', sentHeader($headers, 'Content-Security-Policy') === $pagePolicy, sentHeader($headers, 'Content-Security-Policy'));
$addsPolicy = FALSE;
foreach ($headers as $header) if (stripos($header[0], 'Content-Security-Policy:') === 0 && $header[1] === FALSE) $addsPolicy = TRUE;
check('its policy is sent beside the one that keeps every page out of another site\'s frame, & never in its place', $addsPolicy);
check('& nosniff, no-store, loadable by the page of no site it runs as, & with no referrer', sentHeader($headers, 'X-Content-Type-Options') === 'nosniff' && sentHeader($headers, 'Cache-Control') === 'no-store'
  && sentHeader($headers, 'Cross-Origin-Resource-Policy') === 'cross-origin' && sentHeader($headers, 'Referrer-Policy') === 'no-referrer', json_encode($headers));
foreach (array('opened in a tab of its own' => array('HTTP_SEC_FETCH_DEST' => 'document', 'HTTP_SEC_FETCH_SITE' => 'none'),
  'asked for into a frame of another site' => array('HTTP_SEC_FETCH_DEST' => 'iframe', 'HTTP_SEC_FETCH_SITE' => 'cross-site'),
  'asked for by a browser that says nothing of where it is going' => array()) as $howAsked => $fetchHeaders) {
  list ($answered, $status, $headers, $body) = askForAppFile('Notes', 'notes.html', $fetchHeaders);
  check('an app\'s page '.$howAsked.' is refused, 403, in a sentence in a sandbox', $answered === array('answered', TRUE) && $status === 403 && $body === 'An app\'s page opens only inside the page that frames it.'.PHP_EOL
    && sentHeader($headers, 'Content-Type') === 'text/plain; charset=utf-8' && sentHeader($headers, 'Content-Security-Policy') === $filePolicy, $status.' '.$body); }
list ($answered, $status, $headers, $body) = askForAppFile('Notes', 'notes.js', array('HTTP_SEC_FETCH_DEST' => 'script', 'HTTP_SEC_FETCH_SITE' => 'cross-site'));
check('a script is sent to the page of no site that asks for it, as a script, in a sandbox that runs nothing where it is opened on its own', $status === 200 && sentHeader($headers, 'Content-Type') === 'text/javascript; charset=utf-8'
  && sentHeader($headers, 'Content-Security-Policy') === $filePolicy && $body === file_get_contents($InstLoc.'/Resources/Apps/Notes/notes.js'), $status.' '.sentHeader($headers, 'Content-Security-Policy'));
list ($answered, $status, $headers, $body) = askForAppFile('Plain', 'css/look.css', array());
check('a file in a folder of an app is sent too', $status === 200 && $body === "body { color: black; }\n" && sentHeader($headers, 'Content-Type') === 'text/css; charset=utf-8');
list ($answered, $status, $headers, $body) = askForAppFile('Notes', 'icon.svg', array('HTTP_SEC_FETCH_DEST' => 'image', 'HTTP_SEC_FETCH_SITE' => 'same-origin'), 'HEAD');
check('HEAD is sent the headers alone', $answered === array('answered', TRUE) && $status === 200 && $body === '' && sentHeader($headers, 'Content-Type') === 'image/svg+xml'
  && sentHeader($headers, 'Content-Length') === (string)filesize($InstLoc.'/Resources/Apps/Notes/icon.svg'));
list ($answered, $status, $headers, $body) = askForAppFile('Notes', 'notes.js', array(), 'POST');
check('a method that does not fetch is refused, 405, naming the two that do', $status === 405 && sentHeader($headers, 'Allow') === 'GET, HEAD' && $body === 'An app\'s file is only fetched.'.PHP_EOL);
$TestLog = array();
foreach (array(array('Notes', '../Notes/notes.js'), array('Notes', 'index.html'), array('Notes', 'missing.js'), array('Script', 'app.html'), array('Script', 'run.php'), array('Stranger', 'notes.js'),
  array('notes', 'notes.js'), array('Notes ', 'notes.js'), array('Notes', ' notes.js'), array('Notes', '/etc/hostname'), array('Linked', 'hostname.txt')) as $askedFor) {
  list ($answered, $status, $headers, $body) = askForAppFile($askedFor[0], $askedFor[1], $frame);
  check('asking for '.json_encode($askedFor).' is answered 404, in a sentence in a sandbox', $answered === array('answered', TRUE) && $status === 404 && $body === 'That is not one of this server\'s apps.'.PHP_EOL
    && sentHeader($headers, 'Content-Security-Policy') === $filePolicy, $status.' '.$body); }
check('& none of those is a warning, because any request may ask for anything', !logHolds('WARNING!!! One of') && !logHolds('was not sent'), implode("\n", $TestLog));
$GLOBALS['TestWeb'] = array('Status' => 0, 'Headers' => array(), 'Sent' => TRUE);
setHooks(array('headers_sent' => function ($arguments, $calls) { return array('answer', TRUE); }, 'header' => function ($arguments, $calls) { $GLOBALS['TestWeb']['Headers'][] = $arguments; return array('answer', NULL); }));
$TestLog = array();
ob_start();
$wasSent = \AppWeb\sendAppFile(200, NULL, array('size' => 3), TRUE, 'text/html; charset=utf-8', FALSE);
$printed = ob_get_clean();
setHooks(array());
check('a file whose headers could not be sent first is not sent at all, & is a warning', $wasSent === FALSE && $printed === '' && $GLOBALS['TestWeb']['Headers'] === array()
  && logHolds('WARNING!!! One of an app\'s files could not be sent, because something was written before its headers.'));


// Part 9. The policy the page that frames an app is sent.
list ($policyWasSent, $status, $headers, $body) = webAnswer(function () { return \AppWeb\sendAppFramePolicy(); });
check('the page that frames an app keeps its frames on this site, beside the policy every page is sent', $policyWasSent === TRUE && $headers === array(array('Content-Security-Policy: frame-src \'self\'', FALSE)), json_encode($headers));
$TestLog = array();
setHooks(array('headers_sent' => function ($arguments, $calls) { return array('answer', TRUE); }));
$policyWasSent = \AppWeb\sendAppFramePolicy();
setHooks(array());
check('one whose headers were sent already is not, which is a warning, & the application frames no app there', $policyWasSent === FALSE
  && logHolds('WARNING!!! A page that frames an app was drawn after its headers were sent, so it could not be sent the policy that keeps its frames on this site, & no app was framed.'));


// Part 10. What -v says of each app.
$TestLog = array();
$reportSections = appReportSections();
$rows = array();
foreach ($reportSections['Apps'] as $reportRow) $rows[$reportRow['Label']] = $reportRow;
check('-v names each app the application accepts, OK with its version, its title & what it may ask for, or FAILED with why', array_keys($reportSections) === array('Apps') && count($rows) === 18
  && $rows['Notes'] === array('Label' => 'Notes', 'Text' => 'OK, '.ltrim($notesPin, 'v').', Notes, may ask for storage', 'Failed' => FALSE) && $rows['Plain']['Text'] === 'OK, 1.0.0, Plain' && $rows['Plain']['Failed'] === FALSE
  && $rows['Script'] === array('Label' => 'Script', 'Text' => 'FAILED, it holds run.php, which no app may hold', 'Failed' => TRUE) && $rows['Absent']['Text'] === 'FAILED, its folder is not there',
  json_encode(array_column($reportSections['Apps'], 'Text')));
check('& what it already said this request it does not say again', count($TestLog) === 0, implode("\n", $TestLog));
$EngineAcceptedApps = array();
check('an application that accepts no app says so, & that is no failure', appReportSections() === array('Apps' => array(array('Label' => 'Accepted', 'Text' => 'None', 'Failed' => FALSE))));
$EngineAcceptedApps = $keptList;


// Part 11. The core reads its version without executing, as every component is read.
check('the App Core declares its version as every core does, so the kernel can read it without running it', preg_match('/^\$AppCoreVersion = \'v[0-9]+\.[0-9]+\.[0-9]+(?:u?r)?\';$/m', (string)file_get_contents($appCoreFile)) === 1);


// Part 12. Opening a user's file with an app, from v5.1.8. An app that asks to open files names the kinds it opens, as Opens,
// & the Files page posts the one file its user chose, which requestedAppOpen() reads from the form alone.
$kinds = function ($count) { return array_map(function ($number) { return 'k'.$number; }, range(1, $count)); };
check('a manifest\'s Opens is 1 to 16 kinds, each once, each 1 to 16 lowest case letters & digits', appOpensAreUsable(array('png')) && appOpensAreUsable(array('png', 'jpg', 'mp3', 'm4a'))
  && appOpensAreUsable($kinds(16)) && !appOpensAreUsable($kinds(17)) && !appOpensAreUsable(array()) && !appOpensAreUsable(array('png', 'png')) && !appOpensAreUsable(array('PNG'))
  && !appOpensAreUsable(array('.png')) && !appOpensAreUsable(array('p g')) && !appOpensAreUsable(array(str_repeat('a', 17))) && !appOpensAreUsable(array('')) && !appOpensAreUsable(array(7))
  && !appOpensAreUsable(array('one' => 'png')) && !appOpensAreUsable('png') && !appOpensAreUsable(array(array('png'))) && !appOpensAreUsable(NULL));
simpleApp('Opener', array('Permissions' => array('open'), 'Opens' => array('png', 'jpg')));
simpleApp('Both', array('Permissions' => array('storage', 'open'), 'Opens' => array('txt')));
simpleApp('Sneaky', array('Description' => 'It "Opens": nothing at all.'));
simpleApp('OpensAlone', array('Opens' => array('png')));
simpleApp('OpenAlone', array('Permissions' => array('open')));
simpleApp('OpensBad', array('Permissions' => array('open'), 'Opens' => array('PNG')));
simpleApp('OpensEmpty', array('Permissions' => array('open'), 'Opens' => array()));
simpleApp('OpensNested', array('Permissions' => array('open'), 'Opens' => array(array('png'))));
simpleApp('OpensTwice', array());
appFile('OpensTwice/app.json', str_replace('"Opens": [', '"Opens": ["jpg"],'."\n    ".'"Opens": [', manifest('OpensTwice', array('Permissions' => array('open'), 'Opens' => array('png')))));
$EngineAcceptedApps = array('Notes' => $notesPin, 'Plain' => 'v1.0.0', 'Opener' => 'v1.0.0', 'Both' => 'v1.0.0', 'Sneaky' => 'v1.0.0', 'OpensAlone' => 'v1.0.0', 'OpenAlone' => 'v1.0.0',
  'OpensBad' => 'v1.0.0', 'OpensEmpty' => 'v1.0.0', 'OpensNested' => 'v1.0.0', 'OpensTwice' => 'v1.0.0');
list ($manifestIsUsable, $appManifest, $manifestProblem, $manifestIsJudged) = readAppManifest($InstLoc.'/Resources/Apps/Opener', 'Opener', 'v1.0.0');
check('an app that asks to open files names the kinds it opens, & its manifest carries them', $manifestIsUsable && $manifestIsJudged && $manifestProblem === '' && $appManifest['Permissions'] === array('open')
  && $appManifest['Opens'] === array('png', 'jpg'), $manifestProblem);
list ($manifestIsUsable, $appManifest, $manifestProblem, $manifestIsJudged) = readAppManifest($InstLoc.'/Resources/Apps/Notes', 'Notes', $notesPin);
check('a manifest that names no Opens is read as it always was, & opens nothing', $manifestIsUsable && $manifestIsJudged && $appManifest['Opens'] === array() && count($appManifest) === 10, $manifestProblem);
list ($manifestIsUsable, $appManifest, $manifestProblem, $manifestIsJudged) = readAppManifest($InstLoc.'/Resources/Apps/Sneaky', 'Sneaky', 'v1.0.0');
check('a description that holds the word Opens & a colon is not taken for the key', $manifestIsUsable && $manifestIsJudged && $appManifest['Opens'] === array(), $manifestProblem);
$opensProblem = 'its manifest\'s Opens is not 1 to 16 kinds of file, each once, beside the open permission';
$keysProblem = 'its manifest is not JSON naming each of Name, Version, Title, Description, Author, License, Entry, Icon, Permissions once, & Opens once where it asks to open files, & nothing else';
foreach (array('OpensAlone' => $opensProblem, 'OpenAlone' => $opensProblem, 'OpensBad' => $opensProblem, 'OpensEmpty' => $opensProblem, 'OpensNested' => $keysProblem, 'OpensTwice' => $keysProblem)
  as $appName => $expectedProblem) {
  list ($manifestIsUsable, $appManifest, $manifestProblem, $manifestIsJudged) = readAppManifest($InstLoc.'/Resources/Apps/'.$appName, $appName, 'v1.0.0');
  check('a manifest like '.$appName.'\'s says nothing, & says '.$expectedProblem, !$manifestIsUsable && $manifestIsJudged && $appManifest === array() && $manifestProblem === $expectedProblem, $manifestProblem); }
$TestLog = array();
$opener = describeAppForPage(verifyApp('Opener')[1]);
check('a page is told the kinds an app opens', $opener['Opens'] === array('png', 'jpg') && $opener['Permissions'] === array('open'), json_encode($opener));
check('the Files page is told of each app that may be served & opens files, in the order the contract names them, by its name, its title & what it opens alone',
  openingApps() === array(array('Name' => 'Opener', 'Title' => 'Opener', 'Opens' => array('png', 'jpg')), array('Name' => 'Both', 'Title' => 'Both', 'Opens' => array('txt'))), json_encode(openingApps()));
$_GET = array();
$_POST = array('AppOpenLibrary' => 'Drive', 'AppOpenFolder' => 'Photos/2026', 'AppOpenName' => 'Beach day.JPG');
check('a file the form names, of a kind the app opens, is the file it opens, by its library, its folder, its name & its kind', requestedAppOpen($opener) === array(TRUE, array('Library' => 'Drive',
  'Folder' => 'Photos/2026', 'Name' => 'Beach day.JPG', 'Kind' => 'jpg')), json_encode(requestedAppOpen($opener)));
$_POST = array('AppOpenLibrary' => 'Drive', 'AppOpenFolder' => '', 'AppOpenName' => 'é.png');
check('a file at the top of its library has no folder', requestedAppOpen($opener) === array(TRUE, array('Library' => 'Drive', 'Folder' => '', 'Name' => 'é.png', 'Kind' => 'png')));
$_GET = array('AppOpenLibrary' => 'Drive', 'AppOpenFolder' => 'Photos', 'AppOpenName' => 'beach.png');
$_POST = array();
check('a file the address names is never opened, so a file\'s name never reaches a log or a browser\'s history', requestedAppOpen($opener) === array(FALSE, array()));
$_GET = array();
$_POST = array('AppOpenLibrary' => 'Drive', 'AppOpenFolder' => 'Photos', 'AppOpenName' => 'beach.png');
check('a file is opened only with an app that asks to open files', requestedAppOpen(describeAppForPage(verifyApp('Notes')[1])) === array(FALSE, array()) && requestedAppOpen(array()) === array(FALSE, array()));
$_POST['AppOpenName'] = 'notes.txt';
check('& only where its kind is one the app opens', requestedAppOpen($opener) === array(FALSE, array()) && requestedAppOpen(describeAppForPage(verifyApp('Both')[1]))[1]['Kind'] === 'txt');
$TestLog = array();
foreach (array(array('AppOpenLibrary', 'Dr/ive'), array('AppOpenLibrary', '../Drive'), array('AppOpenLibrary', 'Drive '), array('AppOpenLibrary', ''), array('AppOpenLibrary', str_repeat('a', 33)),
  array('AppOpenLibrary', array('Drive')), array('AppOpenFolder', '/Photos'), array('AppOpenFolder', 'Photos/'), array('AppOpenFolder', 'Photos//2026'), array('AppOpenFolder', '../Photos'),
  array('AppOpenFolder', 'Photos/..'), array('AppOpenFolder', "Pho\ntos"), array('AppOpenFolder', ' Photos'), array('AppOpenFolder', str_repeat('a/', 32).'a'), array('AppOpenFolder', array('Photos')),
  array('AppOpenName', 'a/b.png'), array('AppOpenName', '..'), array('AppOpenName', ' beach.png'), array('AppOpenName', "beach\x01.png"), array('AppOpenName', "\xC3\x28.png"),
  array('AppOpenName', str_repeat('a', 252).'.png'), array('AppOpenName', array('beach.png')), array('AppOpenName', ''), array('AppOpenName', 'png')) as $changed) {
  $_POST = array('AppOpenLibrary' => 'Drive', 'AppOpenFolder' => 'Photos', 'AppOpenName' => 'beach.png');
  $_POST[$changed[0]] = $changed[1];
  check('a form whose '.$changed[0].' is '.json_encode($changed[1]).' names no file', requestedAppOpen($opener) === array(FALSE, array())); }
check('& none of those is a warning, because any request may name anything', count($TestLog) === 0, implode("\n", $TestLog));
$_POST = array();
check('a name is checked whole, as the Storage Core checks one', openedNameIsUsable('beach.png') && openedNameIsUsable(str_repeat('a', 251).'.png') && openedNameIsUsable('.png') && !openedNameIsUsable(str_repeat('a', 252).'.png')
  && !openedNameIsUsable('.') && !openedNameIsUsable("tab\t") && !openedNameIsUsable('') && !openedNameIsUsable(7));
$rows = array();
foreach (appReportSections()['Apps'] as $reportRow) $rows[$reportRow['Label']] = $reportRow['Text'];
check('-v says what an app opens, & what else it may ask for', $rows['Opener'] === 'OK, 1.0.0, Opener, opens png, jpg' && $rows['Both'] === 'OK, 1.0.0, Both, may ask for storage, opens txt'
  && $rows['Notes'] === 'OK, '.ltrim($notesPin, 'v').', Notes, may ask for storage', json_encode($rows));
$EngineAcceptedApps = $keptList;

finish('apps');
