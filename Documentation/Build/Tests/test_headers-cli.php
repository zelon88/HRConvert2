<?php
// HRProprietary Engine v5.1.8. The suite of the headers that keep a signed in page out of the reach of a page of another site. Purple_Team
// CAPA-0001 & ASP-0001.
//
//   bash Documentation/Build/Tests/assemble-example.sh /path/to/a/new/folder
//   cd /path/to/a/new/folder
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_headers-cli.php
// Run it from the root of the assembled Example, or of any application, inside contained-install.sh, where /DATA & /var/www/html are memory made
// for the run.
//
// Documentation/Build/engine-headers.txt lists every header an answer must carry while accounts are on. This suite installs the application,
// turns its accounts on, serves it with PHP's own web server as the web server's account, on the loopback alone, & holds what it answers to that
// list: what a visitor is answered, each page the sign in has, a sign in that is refused, one that is let in, what the user who signed in is
// answered, & what a visitor is where nobody may enter without signing in. Part 1 holds the comparison itself to what it should find.
// An application that offers no accounts keeps no key in a page, & one that serves no page hands nobody one. Each is held to that alone.
// Canon's Example has no interface to draw a page with, so it answers with the error that says so, & the headers go out before it all the same.
//
// It cannot see a page only its application knows how to ask for. That application's own suite hands headersLacking() the headers of each. Nor
// can it see what a browser does with them, which the browser checks of HRConvert2 & HRCloud3 do.
//
// It removes nothing. The web server it starts is stopped, & what it wrote is memory that is gone when the contained run ends.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs the application & serves it, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
requireContainment();
$contractText = (string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php');

// Names the application's own setting the Engine reads as the one named, as its contract maps them, or gives back an empty string.
function settingNamed($sharedName) {
  global $contractText;
  return (preg_match('/^\s*\''.$sharedName.'\' => \'([A-Z][A-Za-z0-9]*)\',?\s*$/m', (string)strstr($contractText, '$EngineSettingNames = array('), $nameMatch) === 1) ? $nameMatch[1] : ''; }

// Turns settings on or off in the configuration the application is served with, & installs it with them as root.
function installWith($settings) {
  global $hosted, $entryPoint, $applicationName;
  foreach (array($hosted, '/DATA/'.$applicationName.'/Application') as $folder) if (is_file($folder.'/Resources/config.php')) {
    $configText = (string)file_get_contents($folder.'/Resources/config.php');
    foreach ($settings as $sharedName => $isOn) {
      $configText = (string)preg_replace('/^(\$'.settingNamed($sharedName).' = )(?:TRUE|FALSE);/m', '${1}'.($isOn ? 'TRUE' : 'FALSE').';', $configText, -1, $found);
      if ($found !== 1) testStop($folder.'/Resources/config.php does not set '.$sharedName.' on a line of its own.'); }
    if (file_put_contents(mustBeInstallFolder($folder.'/Resources/config.php'), $configText) !== strlen($configText)) testStop($folder.'/Resources/config.php could not be written.'); }
  list ($fixStatus, $fixSaid) = runHosted($hosted, $entryPoint, array('-fp'));
  if (!is_file('/DATA/'.$applicationName.'/Application/'.$entryPoint)) testStop('The application could not be installed. '.substr($fixSaid, -1500)); }

// Holds one answer to the list, & to being what it should be.
function held($label, $answered, $isWanted) {
  list ($status, $headerLines, $answer) = $answered;
  $lacking = headersLacking($headerLines);
  check($label.' is what it should be', $isWanted($status, $headerLines, $answer), $status.' '.substr(trim(strip_tags($answer)), 0, 300));
  check($label.' carries every header the list names', $lacking === array(), implode(', ', $lacking)); }

// Reads what the sign in answered an action with.
function replied($answer) {
  $lines = explode("\n", trim($answer));
  $reply = json_decode((string)end($lines), TRUE);
  return (is_array($reply) && isset($reply['SignIn']) && is_array($reply['SignIn'])) ? $reply['SignIn'] : array(); }


// Part 1. What the comparison finds. Every other check here rests on it.
$whole = array('HTTP/1.0 200 OK', 'Content-Type: text/html; charset=utf-8', 'Cross-Origin-Opener-Policy: same-origin', 'Content-Security-Policy: frame-ancestors \'self\'', 'X-Frame-Options: SAMEORIGIN');
check('1.1 the list names the three headers CAPA-0001 does', array_column(headersRequired(), 'Name') === array('Cross-Origin-Opener-Policy', 'Content-Security-Policy', 'X-Frame-Options')
  && array_column(headersRequired(), 'Value') === array('same-origin', 'frame-ancestors \'self\'', 'SAMEORIGIN'), json_encode(headersRequired()));
check('1.2 an answer that carries each lacks nothing, handed over as lines or as text', headersLacking($whole) === array() && headersLacking(implode("\r\n", $whole)) === array() && headersLacking(implode("\n", $whole)) === array());
foreach (array_slice($whole, 2) as $index => $headerLine) {
  $without = $whole;
  unset($without[$index + 2]);
  $loosened = array_replace($whole, array($index + 2 => strstr($headerLine, ':', TRUE).': unsafe-none'));
  check('1.'.($index + 3).' one that lost '.strstr($headerLine, ':', TRUE).', or says something else in it, lacks that & nothing else', count(headersLacking($without)) === 1 && count(headersLacking($loosened)) === 1
    && strpos(headersLacking($without)[0], 'no '.strstr($headerLine, ':', TRUE)) !== FALSE && strpos(headersLacking($loosened)[0], 'unsafe-none') !== FALSE, json_encode(array(headersLacking($without), headersLacking($loosened)))); }
check('1.6 a second policy may stand beside the first, & one that holds more directives will do, but a second opener policy cancels the first', headersLacking(array_merge($whole, array('Content-Security-Policy: frame-ancestors \'none\''))) === array()
  && headersLacking(array_replace($whole, array(3 => 'content-security-policy: default-src \'self\'; frame-ancestors \'self\''))) === array() && headersLacking(array_merge($whole, array($whole[2]))) === array('Cross-Origin-Opener-Policy is sent 2 times'));

// An application that offers no accounts is asked nothing more.
if (preg_match('/^\$EngineEnableAuthentication = TRUE;/m', $contractText) !== 1 or settingNamed('EnableAuthentication') === '') {
  check('2.1 the application offers no accounts, so no page of its holds a key', settingNamed('EnableAuthentication') === '');
  finish('test_headers'); }
$webAccount = posix_getpwnam('www-data');
if (!is_array($webAccount)) testStop('This machine has no www-data account to serve the application as. Nothing was run.');
list ($applicationName, $entryPoint, $hosted) = hostApplication($tree);
$page = '/HRProprietary/'.$applicationName.'/'.$entryPoint;

// Part 2. Accounts on, where a visitor may enter without signing in, as an application's own pages allow.
installWith(array('EnableAuthentication' => TRUE, 'AllowAnonymousVisitors' => TRUE));
$served = startServing($webAccount);
$visited = askServed($served, $page);
if ($visited[0] === 403 && preg_grep('/^Content-Type: text\/plain/i', $visited[1]) !== array()) {
  $tried = askServed($served, $page, array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => 'nothing'));
  check('2.1 the application serves no page & signs nobody in through one, so none holds a key', $tried[0] === 403 && $tried[2] === $visited[2] && replied($tried[2]) === array(), $tried[0].' '.substr($tried[2], 0, 300));
  check('2.2 PHP raised nothing of its own while the application answered', ($raised = stopServing($served)) === '', $raised);
  finish('test_headers'); }
held('2.1 what a visitor is answered', $visited, function ($status, $headerLines, $answer) { return $status === 200; });
foreach (array('signin', 'register', 'confirm', 'recover', 'reset', 'terms', 'privacy') as $index => $signInPage) held('2.'.($index + 2).' the '.$signInPage.' page',
  askServed($served, $page, array('SignInAction' => 'page', 'SignInPage' => $signInPage)), function ($status, $headerLines, $answer) { return $status === 200 && replied($answer) === array(); });
list ($addStatus, $addSaid) = runHosted($hosted, $entryPoint, array('--account', '--add', 'alice', 'alice@example.com'));
if ($addStatus !== 0 or preg_match('/\b([A-Za-z0-9]{20})\b/', $addSaid, $passwordMatch) !== 1) testStop('No account could be added. '.substr($addSaid, -600));
held('2.9 a sign in that is refused', askServed($served, $page, array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => 'Not.her.password.1')),
  function ($status, $headerLines, $answer) { return field(replied($answer), 'Outcome') === 'credentials-wrong'; });
$entered = askServed($served, $page, array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => $passwordMatch[1]));
$key = (string)field(replied($entered[2]), 'Key');
held('2.10 the answer that hands a page its key', $entered, function ($status, $headerLines, $answer) { return field(replied($answer), 'Outcome') === 'signed-in' && preg_match('/^[a-f0-9]{96}$/D', (string)field(replied($answer), 'Key')) === 1; });
held('2.11 what a signed in user is answered', askServed($served, $page, array('SignInKey' => $key)), function ($status, $headerLines, $answer) use ($key) { return $status === 200 && strpos($answer, $key) === FALSE; });
check('2.12 PHP raised nothing of its own while the application answered', ($raised = stopServing($served)) === '', $raised);

// Part 3. Accounts on, where nobody may enter without signing in, so a visitor is drawn the sign in's page for whatever they ask.
installWith(array('AllowAnonymousVisitors' => FALSE));
$served = startServing($webAccount);
held('3.1 what a visitor is answered where they must sign in', askServed($served, $page), function ($status, $headerLines, $answer) { return $status === 200; });
check('3.2 PHP raised nothing of its own while the application answered', ($raised = stopServing($served)) === '', $raised);

finish('test_headers');
