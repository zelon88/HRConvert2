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
// / v4.5.0.
// / This file tests that the config.php a release ships is the one its Engine writes.
// /
// / A new installation reads the config.php that came with the release, & one that lost its own is given the one Setup Core writes from
// / the two templates, Resources/Engine/config-template.php & Resources/Contract/config-template.php. Until v4.5.0 the two were not the
// / same file, so an administrator read one thing on one server & another on the next. Purple_Team NCR-0077.
// / The Engine's own functions put the text together here, lifted out of the tree exactly as the tree has them, with the defaults this
// / application gives in its contract. What writes the file is a stand-in that keeps the text, so nothing is written.
// / Where the two differ the first lines that do are printed. Correct the template, & never config.php alone.
// /
// / Run it from the root of the tree, beside convertCore.php. An installation's own config.php is its administrator's, & differs.
// /   php Documentation/Build/hrconvert2-test-config-cli.php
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
// / What the lifted functions call, & what this suite answers in their place.
$EnableMemoryProtection = FALSE;
$ComposedText = '';
$ErrorsRaised = array();
function purgeSensitiveMemory() { return TRUE; }
function redeclare(&$currentValue, $newValue) { $currentValue = $newValue; return TRUE; }
function errorEntry($errorText, $errorNumber, $isFatal) { global $ErrorsRaised; $ErrorsRaised[] = $errorText; return TRUE; }
function logEntry($entryText) { return TRUE; }
function writeConfigFile($configPath, $configText) { global $ComposedText; $ComposedText = $configText; return TRUE; }
// / Gives the text of one function of a file, or an empty string where the file has none of that name.
function functionText($sourcePath, $functionName) { return preg_match('/^function '.preg_quote($functionName, '/').'\(.*?^\/\/ \/ -{20,}$/ms', (string)@file_get_contents($sourcePath), $found) === 1 ? $found[0] : ''; }
$neededFunctions = array('Resources/Kernel/kernel.php' => array('configurationTemplatePaths'), 'Resources/Engine/Cores/setupCore.php' => array('readConfigTemplate', 'applySettingDefaults', 'composeConfigFile', 'generateConfigFile'));
foreach ($neededFunctions as $sourcePath => $functionNames) foreach ($functionNames as $functionName) {
  if (functionText($sourcePath, $functionName) === '') { fwrite(STDERR, 'Run this from the root of an HRConvert2 tree. '.$functionName.'() was not found in '.$sourcePath.'.'.PHP_EOL); exit(2); }
  eval(functionText($sourcePath, $functionName)); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The contract is this application's own & is loaded as the kernel loads it, so its defaults are the ones the Engine is given.
$CoreLoaded = TRUE;
$InstLoc = (string)getcwd();
$EngineSettingDefaults = NULL;
require 'Resources/Contract/app-engine-config.php';
if (!is_array($EngineSettingDefaults) or count($EngineSettingDefaults) === 0) { fwrite(STDERR, 'The contract gives the Engine\'s settings no default, so nothing can be compared.'.PHP_EOL); exit(2); }
list ($fileWasWritten, $settingsWritten) = generateConfigFile('config.php');
$shippedText = (string)@file_get_contents('Resources/config.php');
$failures = 0;
$checks = 0;
function check($label, $passed, $detail = '') { global $checks, $failures; $checks++; if ($passed !== TRUE) { $failures++; print('FAIL  '.$label.($detail === '' ? '' : '  ['.$detail.']').PHP_EOL); } }
check('1.1 the Engine puts a config.php together from the two templates', $fileWasWritten === TRUE && $settingsWritten > 100 && $ErrorsRaised === array(), $settingsWritten.' settings. '.implode(' | ', $ErrorsRaised));
$firstDifference = '';
$shippedLines = explode("\n", $shippedText);
$composedLines = explode("\n", $ComposedText);
foreach ($composedLines as $lineIndex => $composedLine) if (($shippedLines[$lineIndex] ?? NULL) !== $composedLine) {
  $firstDifference = 'line '.($lineIndex + 1).' ships as "'.substr((string)($shippedLines[$lineIndex] ?? 'nothing'), 0, 150).'" & is written as "'.substr($composedLine, 0, 150).'"';
  break; }
if ($firstDifference === '' && $shippedText !== $ComposedText) $firstDifference = 'the shipped file has '.count($shippedLines).' lines & the one written has '.count($composedLines);
check('1.2 the config.php this release ships is that file, line for line', $shippedText !== '' && $shippedText === $ComposedText, $firstDifference);
print('hrconvert2-test-config: '.$checks.' checks, '.($checks - $failures).' passed, '.$failures.' failed.'.PHP_EOL);
exit($failures === 0 ? 0 : 1);
// / -----------------------------------------------------------------------------------
?>
