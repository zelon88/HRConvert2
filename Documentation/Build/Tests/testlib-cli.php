<?php
// The HRProprietary Engine's tests. The library every suite loads first, from Documentation/Build/Tests.
// It was HRProtect's, from its v0.0.3, until the Engine gathered its tests here in v4.3.1.
//
// What it is for:
//   1. It refuses to let a suite run anywhere but inside contained.sh, & it finds out where it
//      is by looking, without writing anything to find out.
//   2. It stops a suite at the first warning or notice PHP raises. A variable that was never set
//      is a warning, so it can never go on to be used as a path.
//   3. It hands a suite every path the suite writes, & hands out none outside the two scratch folders.
//   4. It lifts real functions out of the tree under test, & refuses to lift one that removes, renames
//      or runs anything unless the suite names that call as one it expects.
//   5. It can lift them into a namespace, where a suite can stand in for a function the lifted code calls,
//      PHP's own included, for one check. It is how a suite makes happen, at the exact moment, what could
//      otherwise happen only by a race or a fault: a name swapped between two looks at it, a read that
//      stops short, an account that is not root. Not a byte of the lifted code is changed for it.
//   6. It can make PHP remember a path as leading somewhere else, from v0.0.6, with rememberElsewhere().
//      PHP keeps the path it last resolved a name to, & opens a file where the name last led.
//   7. It runs a suite inside contained-install.sh too, from the Engine's v4.3.2. There /DATA, /var/www/html & the folders PHP
//      reads its configuration from are memory made for the run, so a suite can install a whole application & run it. A suite
//      writes there only through mustBeInstallFolder(), & only inside contained-install.sh.
//   8. It copies the application there, runs it, serves it on the loopback & asks it for a page, from v5.1.8, & says what an answer's headers
//      lack of Documentation/Build/engine-headers.txt. From v5.2.1 it has the kernel issue a pair of tokens, for a suite that asks for no page.
//   9. It lifts what gives each run of a tool a folder of its own, from HRConvert2 v4.5.1, with liftToolFolders(), for a suite that runs a pipeline or
//      sandboxCommand() by itself. What asks the listener for a command's time is lifted by liftBudgetRequests(), & what holds a folder by liftFolderHolds().
//
// What it does not have: a function that removes a file or a folder. No suite needs one. A suite makes
// new names & removes nothing, & what it made is memory that is gone when the contained run ends.
// Where a suite needs a name gone, or a folder begun again, setAside() moves what was there to another
// name on the same scratch filesystem. What was there is still there.
//
// A file of PHP in Documentation/Build is run by a web server that serves it, so this one, & every suite, refuses HTTP first.
// See --About Where They Live-- in Documentation/ABOUT_QUALITY_CONTROL.txt.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

error_reporting(E_ALL);
ini_set('display_errors', 'stderr');

$TestChecks = 0;
$TestFailures = 0;
$TestLog = array();
$TestScratch = '';
$TestOther = '';
$TestSetAside = 0;
$TestHooks = array();
$TestHookCalls = array();


// Stops the suite. Nothing after this line of a suite runs.
function testStop($reason) {
  fwrite(STDERR, 'STOPPED. '.$reason.PHP_EOL);
  exit(4); }

// A call written with @ is the code under test saying that call may fail. Anything else PHP raises stops the suite.
function testErrorHandler($errorNumber, $errorText, $errorFile, $errorLine) {
  if ((error_reporting() & $errorNumber) === 0) return TRUE;
  testStop('PHP raised "'.$errorText.'" at '.$errorFile.' line '.$errorLine.'. A suite never goes on past that.');
  return TRUE; }

function testExceptionHandler($thrown) {
  testStop('Nothing caught '.get_class($thrown).', "'.$thrown->getMessage().'", at '.$thrown->getFile().' line '.$thrown->getLine().'.'); }

set_error_handler('testErrorHandler');
set_exception_handler('testExceptionHandler');


// Says whether a path is named from the filesystem root in plain names, at least two of them.
// The filesystem root & a folder directly inside it are never a place a suite works in.
function testPathIsPlain($candidatePath) {
  return (is_string($candidatePath) && preg_match('#^(/[A-Za-z0-9][A-Za-z0-9._-]*){2,}$#D', $candidatePath) === 1); }

// Says whether a path is one of the folders named or lies inside one.
function testIsBeneath($candidatePath, $folders) {
  $isBeneath = FALSE;
  foreach ($folders as $folder) if ($candidatePath === $folder or strpos($candidatePath, $folder.'/') === 0) $isBeneath = TRUE;
  return $isBeneath; }

function testOctalToByte($found) {
  return chr((int)octdec($found[1])); }

// Reads the mounts this process can see, in the order the kernel lists them.
// Each is its mount point, its options & the kind of filesystem. Nothing is written to learn any of it.
function testMounts() {
  $mounts = array();
  $lines = @file('/proc/self/mountinfo', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  if (!is_array($lines) or count($lines) === 0) testStop('/proc/self/mountinfo could not be read, so nothing can be said about where this is running.');
  foreach ($lines as $line) {
    $halves = explode(' - ', $line, 2);
    $left = explode(' ', $halves[0]);
    $right = (count($halves) === 2) ? explode(' ', $halves[1]) : array();
    if (count($left) < 6 or count($right) < 1) testStop('A line of /proc/self/mountinfo is not laid out as expected: '.$line);
    $mounts[] = array('Point' => preg_replace_callback('/\\\\([0-7]{3})/', 'testOctalToByte', $left[4]), 'Options' => explode(',', $left[5]), 'Type' => $right[0]); }
  return $mounts; }

// Finds the mount a path is on. The longest mount point that holds the path wins, & of two alike the later one, which is the one on top.
function testMountOf($candidatePath) {
  $holding = array('Point' => '', 'Options' => array(), 'Type' => '');
  foreach (testMounts() as $mount) {
    if ($mount['Point'] !== '/' && !testIsBeneath($candidatePath, array($mount['Point']))) continue;
    if (strlen($mount['Point']) >= strlen($holding['Point'])) $holding = $mount; }
  return $holding; }

// Refuses to go on anywhere but inside contained.sh.
// It looks at every filesystem this process can see & asks the kernel whether it could be written.
// Asking changes nothing. Outside the contained run the filesystem root can be written, & that alone stops the suite.
function requireContainment() {
  global $TestScratch, $TestOther;
  $refusal = '';
  $ownFolders = array('/tmp', '/mnt', '/dev', '/proc', '/sys', '/run');
  $scratch = getenv('HRP_SCRATCH');
  $other = getenv('HRP_OTHER');
  if (getenv('HRP_CONTAINED') !== '1') $refusal = 'It was not started by contained.sh.';
  else if (!function_exists('posix_geteuid') or posix_geteuid() !== 0) $refusal = 'It is not running as root, & what it tests is root\'s to do.';
  else if (!testPathIsPlain($scratch) or !testPathIsPlain($other) or $scratch === $other) $refusal = 'contained.sh did not name two scratch folders.';
  else if (!testIsBeneath($scratch, array('/mnt')) or !testIsBeneath($other, array('/mnt'))) $refusal = 'The scratch folders are not beneath /mnt, where contained.sh puts them.';
  else if (is_writable('/')) $refusal = 'The filesystem root can be written here.';
  else {
    foreach (testMounts() as $mount) {
      if ($refusal !== '') break;
      // A mount point that is not a folder here is hidden beneath another, or is one file. Neither can be walked into.
      if (!is_dir($mount['Point']) or testIsBeneath($mount['Point'], $ownFolders)) continue;
      // Inside contained-install.sh, a folder an installation is made in is memory made for the run, & may be written.
      if (getenv('HRP_INSTALL') === '1' && $mount['Type'] === 'tmpfs' && testIsInstallFolder($mount['Point'])) continue;
      if (is_writable($mount['Point'])) $refusal = $mount['Point'].' can be written here.'; } }
  if ($refusal === '') {
    $rootStatus = @stat('/');
    $scratchStatus = @stat($scratch);
    $otherStatus = @stat($other);
    $scratchMount = testMountOf($scratch);
    $otherMount = testMountOf($other);
    if (!is_array($rootStatus) or !is_array($scratchStatus) or !is_array($otherStatus)) $refusal = 'A scratch folder does not exist.';
    else if (!is_dir($scratch) or is_link($scratch) or !is_dir($other) or is_link($other)) $refusal = 'A scratch folder is not a folder.';
    else if (!is_writable($scratch) or !is_writable($other)) $refusal = 'A scratch folder cannot be written.';
    else if ($scratchMount['Type'] !== 'tmpfs' or $otherMount['Type'] !== 'tmpfs' or $scratchMount['Point'] === '/' or $otherMount['Point'] === '/') $refusal = 'A scratch folder is not on a filesystem made for this run.';
    else if ($scratchStatus['dev'] === $rootStatus['dev'] or $otherStatus['dev'] === $rootStatus['dev']) $refusal = 'A scratch folder is on the filesystem the root is on.';
    else if ($scratchStatus['dev'] === $otherStatus['dev']) $refusal = 'The two scratch folders are on one filesystem, & a suite needs two.'; }
  if ($refusal !== '') testStop('This suite runs only inside contained.sh, where nothing but its own scratch folders can be written. '.$refusal.' Nothing was run. See Documentation/Build/Tests/README.txt.');
  $TestScratch = $scratch;
  $TestOther = $other;
  return $scratch; }

// Says whether a mount point is one contained-install.sh makes in memory for an installation: /DATA, /var/www/html, /var/lib/clamav,
// & each folder PHP reads its configuration from.
function testIsInstallFolder($mountPoint) {
  return in_array($mountPoint, array('/DATA', '/var/www/html', '/var/lib/clamav', '/usr/local/etc/php/conf.d'), TRUE) or preg_match('#^/etc/php/[^/]+/[^/]+/conf\.d$#D', $mountPoint) === 1; }

// Hands back a path only where it lies beneath /DATA or /var/www/html, each memory contained-install.sh made for the run, & only
// inside contained-install.sh. A suite that installs an application asks this before anything it runs writes there.
function mustBeInstallFolder($candidatePath) {
  $isInstall = (getenv('HRP_INSTALL') === '1' && is_string($candidatePath) && testIsBeneath($candidatePath, array('/DATA', '/var/www/html')) && !in_array($candidatePath, array('/DATA', '/var/www/html'), TRUE));
  if ($isInstall && (strpos($candidatePath, '/../') !== FALSE or substr($candidatePath, -3) === '/..' or strpos($candidatePath, '//') !== FALSE or strpos($candidatePath, "\0") !== FALSE)) $isInstall = FALSE;
  if ($isInstall && testMountOf($candidatePath)['Type'] !== 'tmpfs') $isInstall = FALSE;
  if (!$isInstall) testStop('A suite tried to write "'.(is_string($candidatePath) ? $candidatePath : gettype($candidatePath)).'", which is not beneath a folder contained-install.sh made for an installation.');
  return $candidatePath; }

// Checks the tree a suite was told to test, & refuses one the suite could change.
function testTree($treePath) {
  if (!testPathIsPlain($treePath)) testStop('Name the tree to test from the filesystem root, in plain names. See Documentation/Build/Tests/README.txt.');
  if (@realpath($treePath) !== $treePath) testStop($treePath.' is not where its name says. Name the tree by its own path, without a link in it.');
  if (!is_file($treePath.'/Resources/Kernel/kernel.php')) testStop($treePath.' holds no Resources/Kernel/kernel.php, so it is not a tree of an application built on the Engine.');
  if (is_writable($treePath) or is_writable($treePath.'/Resources/Kernel/kernel.php')) testStop($treePath.' can be written here, & a suite must not be able to change what it tests. See Documentation/Build/Tests/README.txt.');
  return $treePath; }

// Builds a path beneath a scratch folder out of plain names. A name that is not plain stops the suite.
function testPathBeneath($scratchFolder, $relativePath) {
  if (!is_string($scratchFolder) or $scratchFolder === '') testStop('A suite asked for a path before requireContainment() had named the scratch folders.');
  if (!is_string($relativePath) or preg_match('#^[A-Za-z0-9][A-Za-z0-9._-]*(/[A-Za-z0-9][A-Za-z0-9._-]*)*$#D', $relativePath) !== 1) testStop('A suite asked for the path "'.(is_string($relativePath) ? $relativePath : gettype($relativePath)).'", which is not plain names beneath a scratch folder.');
  return $scratchFolder.'/'.$relativePath; }

function scratchPath($relativePath) {
  global $TestScratch;
  return testPathBeneath($TestScratch, $relativePath); }

function otherPath($relativePath) {
  global $TestOther;
  return testPathBeneath($TestOther, $relativePath); }

// Hands back a path only where it lies beneath a scratch folder. Every helper that writes asks this first.
function mustBeScratch($candidatePath) {
  global $TestScratch, $TestOther;
  $isScratch = (is_string($candidatePath) && $TestScratch !== '' && $TestOther !== '' && testIsBeneath($candidatePath, array($TestScratch, $TestOther)) && $candidatePath !== $TestScratch && $candidatePath !== $TestOther);
  if ($isScratch && (strpos($candidatePath, '/../') !== FALSE or substr($candidatePath, -3) === '/..' or strpos($candidatePath, '//') !== FALSE or strpos($candidatePath, "\0") !== FALSE)) $isScratch = FALSE;
  if (!$isScratch) testStop('A suite tried to write "'.(is_string($candidatePath) ? $candidatePath : gettype($candidatePath)).'", which is not beneath its scratch folders.');
  return $candidatePath; }

// Makes a folder beneath a scratch folder, with the folders above it where they are missing, & gives it the mode asked for.
function makeFolder($folderPath, $folderMode) {
  mustBeScratch($folderPath);
  if (!is_dir($folderPath) && !mkdir($folderPath, 0755, TRUE)) testStop($folderPath.' could not be made.');
  if (!chmod($folderPath, $folderMode)) testStop($folderPath.' could not be given its mode.');
  clearstatcache();
  return $folderPath; }

// Writes a file beneath a scratch folder & gives it the mode asked for.
function writeScratchFile($filePath, $fileContents, $fileMode) {
  mustBeScratch($filePath);
  if (file_put_contents($filePath, $fileContents) !== strlen($fileContents)) testStop($filePath.' could not be written.');
  if (!chmod($filePath, $fileMode)) testStop($filePath.' could not be given its mode.');
  clearstatcache();
  return $filePath; }

// Moves a file, a link or a folder beneath a scratch folder to a new name in a folder of things set aside, on the same scratch filesystem.
// It is how a suite makes a name vanish or begins a folder again. Nothing is removed, & a link is moved & never followed.
function setAside($asidePath) {
  global $TestScratch, $TestOther, $TestSetAside;
  mustBeScratch($asidePath);
  $asideFolder = (testIsBeneath($asidePath, array($TestOther)) ? $TestOther : $TestScratch).'/set-aside';
  if (testIsBeneath($asidePath, array($asideFolder))) testStop('A suite tried to set aside "'.$asidePath.'", which was set aside already.');
  if (!is_dir($asideFolder) && !mkdir($asideFolder, 0700)) testStop($asideFolder.' could not be made.');
  $TestSetAside++;
  if (!rename($asidePath, $asideFolder.'/'.$TestSetAside)) testStop($asidePath.' could not be set aside.');
  clearstatcache();
  return $asideFolder.'/'.$TestSetAside; }

// Records one check. Only TRUE passes, so a check that is merely not empty does not pass by accident.
// A mutation run asks for a suite to end at its first failed check, with HRP_STOP_AT_FIRST_FAILURE, because one is enough to kill a mutant.
function check($label, $passed, $detail = '') {
  global $TestChecks, $TestFailures;
  $TestChecks++;
  if ($passed !== TRUE) {
    $TestFailures++;
    fwrite(STDOUT, 'FAIL  '.$label.($detail !== '' ? '  ['.$detail.']' : '').PHP_EOL);
    if (getenv('HRP_STOP_AT_FIRST_FAILURE') === '1') exit(1); } }

// Says how the suite went & ends it. The exit status is 0 only where every check passed.
function finish($suiteName) {
  global $TestChecks, $TestFailures;
  fwrite(STDOUT, $suiteName.': '.$TestChecks.' checks, '.($TestChecks - $TestFailures).' passed, '.$TestFailures.' failed.'.PHP_EOL);
  exit($TestFailures === 0 ? 0 : 1); }

// Gives a field of a list, or a word nothing else is, so a check can compare without PHP raising anything.
function field($list, $key) {
  return (is_array($list) && array_key_exists($key, $list)) ? $list[$key] : '<no such field>'; }


// The calls no lifted function may make unless a suite says it expects them.
function forbiddenCalls() {
  return array('unlink', 'rmdir', 'rename', 'exec', 'shell_exec', 'system', 'passthru', 'popen', 'proc_open', 'pcntl_exec', 'removetreewithoutfollowing', 'removefilewithoutfollowing'); }

// Names the forbidden calls a run of tokens makes. A name is a call where an opening bracket follows it.
function forbiddenCallsIn($tokens, $expectedCalls) {
  $found = array();
  $forbidden = array_diff(forbiddenCalls(), array_map('strtolower', $expectedCalls));
  $tokenCount = count($tokens);
  for ($index = 0; $index < $tokenCount; $index++) {
    $token = $tokens[$index];
    if ($token === '`') $found['a command between backticks'] = TRUE;
    if (is_array($token) && $token[0] === T_EVAL) $found['eval'] = TRUE;
    if (!is_array($token) or !in_array($token[0], array(T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED), TRUE)) continue;
    $name = strtolower(ltrim($token[1], '\\'));
    if (!in_array($name, $forbidden, TRUE)) continue;
    $next = $index + 1;
    while ($next < $tokenCount && is_array($tokens[$next]) && in_array($tokens[$next][0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), TRUE)) $next++;
    if ($next < $tokenCount && $tokens[$next] === '(') $found[$name] = TRUE; }
  return array_keys($found); }

// The functions of a list a file defines, so a tree from before one of them is held to what it has instead of stopping the suite.
function functionsHeld($sourceFile, $functionNames) {
  $held = array();
  $source = (string)@file_get_contents($sourceFile);
  foreach ($functionNames as $functionName) if (preg_match('/^function '.$functionName.'\(/m', $source) === 1) $held[] = $functionName;
  return $held; }

// Lifts functions out of a file of the tree & defines them here, each exactly as the tree has it.
// A function that is already defined, one the file does not hold & one that makes a forbidden call each stop the suite.
function liftFunctions($sourceFile, $functionNames, $expectedCalls) {
  liftFunctionsInto('', $sourceFile, $functionNames, $expectedCalls); }

// Lifts functions as liftFunctions() does, into a namespace where one is named, & beside everything else where none is.
// PHP looks for a function that is called without a namespace in the caller's own namespace first, & only then among
// its own & the suite's. So a function lifted into a namespace calls a stand-in of that namespace wherever
// standInFor() made one, & the real function everywhere else. Each function is still exactly as the tree has it.
function liftFunctionsInto($namespaceName, $sourceFile, $functionNames, $expectedCalls) {
  if (!is_string($namespaceName) or ($namespaceName !== '' && preg_match('/^[A-Za-z][A-Za-z0-9]*$/D', $namespaceName) !== 1)) testStop('A suite named a namespace that is not one plain word.');
  $source = @file_get_contents($sourceFile);
  if (!is_string($source) or $source === '') testStop($sourceFile.' could not be read.');
  $tokens = token_get_all($source);
  $tokenCount = count($tokens);
  foreach ($functionNames as $functionName) {
    $definedName = ($namespaceName === '' ? '' : $namespaceName.'\\').$functionName;
    if (function_exists($definedName)) testStop('The function '.$definedName.' is already defined, & a suite never puts one in the place of another.');
    $start = -1;
    for ($index = 0; $index < $tokenCount && $start < 0; $index++) {
      if (!is_array($tokens[$index]) or $tokens[$index][0] !== T_FUNCTION) continue;
      $next = $index + 1;
      while ($next < $tokenCount && is_array($tokens[$next]) && $tokens[$next][0] === T_WHITESPACE) $next++;
      if ($next < $tokenCount && is_array($tokens[$next]) && $tokens[$next][0] === T_STRING && $tokens[$next][1] === $functionName) $start = $index; }
    if ($start < 0) testStop($sourceFile.' defines no function '.$functionName.'.');
    $depth = 0;
    $end = -1;
    for ($index = $start; $index < $tokenCount && $end < 0; $index++) {
      $token = $tokens[$index];
      if ($token === '{' or (is_array($token) && ($token[0] === T_CURLY_OPEN or $token[0] === T_DOLLAR_OPEN_CURLY_BRACES))) $depth++;
      else if ($token === '}') {
        $depth--;
        if ($depth === 0) $end = $index; } }
    if ($end < 0) testStop('The end of the function '.$functionName.' was not found in '.$sourceFile.'.');
    $piece = array_slice($tokens, $start, $end - $start + 1);
    $calls = forbiddenCallsIn($piece, $expectedCalls);
    if (count($calls) > 0) testStop('The function '.$functionName.' in '.$sourceFile.' calls '.implode(', ', $calls).', & this suite did not say it expects that. It was not lifted & nothing was run.');
    $text = '';
    foreach ($piece as $token) $text .= is_array($token) ? $token[1] : $token;
    eval(($namespaceName === '' ? '' : 'namespace '.$namespaceName.'; ').$text);
    if (!function_exists($definedName)) testStop('The function '.$functionName.' could not be lifted out of '.$sourceFile.'.'); } }

// Lifts what asks the listener for the time a command may take, from HRConvert2 v4.5.1, beside everything else, so whatever is lifted into any namespace calls the
// tree's own. limitCommand(), what runs a command, renewToolFolder(), verifyFile() & placeSessionFile() each ask, & where no budget is held nobody is asked. A suite
// lifts purgeSensitiveMemory() first. It may be asked for more than once, & a tree from before them has none.
function liftBudgetRequests($treePath) {
  $engineFile = $treePath.'/Resources/Engine/engine.php';
  foreach (functionsHeld($engineFile, array('describeRuntimeLimit', 'lastCommandLimit', 'renewOperationBudget', 'budgetCommandRuntime', 'renewCommandTime', 'copyingRuntime')) as $functionName) if (!function_exists($functionName)) liftFunctions($engineFile, array($functionName), array());
  return function_exists('renewOperationBudget'); }

// Lifts what holds a folder for as long as something works in it, from HRConvert2 v4.5.1, beside everything else. A suite lifts purgeSensitiveMemory() & redeclare() first.
// It may be asked for more than once, & a tree from before them has none, as liftBudgetRequests() says.
function liftFolderHolds($treePath) {
  $engineFile = $treePath.'/Resources/Engine/engine.php';
  foreach (functionsHeld($engineFile, array('folderHoldPath', 'lockFolderHold', 'holdFolder', 'letGoOfFolder', 'openFolderTree')) as $functionName) if (!function_exists($functionName)) liftFunctions($engineFile, array($functionName), array('unlink', 'rename'));
  return function_exists('holdFolder'); }

// Lifts what makes a folder for a tool, hands it to one run & takes it away, & what holds a name in a session, from HRConvert2 v4.5.1. They are defined
// beside everything else, so whatever is lifted into any namespace calls the tree's own. A suite sets $ConvertLoc & $SesHash first, because the folders
// go in the day's folder those two name, & lifts purgeSensitiveMemory(), redeclare() & sanitizeString(). Says whether the tree has them. A tree from
// before them has none, & its pipelines name the folder their tools write in themselves.
function liftToolFolders($treePath) {
  global $ConvertLoc, $SesHash;
  $engineFile = $treePath.'/Resources/Engine/engine.php';
  $names = functionsHeld($engineFile, array('noteToolFolder', 'makeToolFolder', 'handToolFolder', 'renewToolFolder', 'removeToolFolder', 'removeToolFoldersLeft', 'toolFolderProcesses', 'endToolFolderProcesses',
    'toolFolderIsHeld', 'sweepToolFolders', 'outputNameHold', 'outputNameIsTaken', 'holdSessionName', 'waitForHeldName', 'findCompanionName'));
  if (count($names) === 0) return FALSE;
  if (!isset($ConvertLoc, $SesHash) or !is_dir($ConvertLoc)) testStop('A suite lifted the folders tools write in without a data location for them to be in.');
  foreach (array('is_dir_empty', 'cleanFolderTree', 'cleanFiles', 'findFreeOutputName') as $needed) if (!function_exists($needed)) liftFunctions($engineFile, array($needed), array('unlink', 'rmdir'));
  liftBudgetRequests($treePath);
  liftFolderHolds($treePath);
  liftFunctions($engineFile, $names, array('rename', 'exec'));
  return TRUE; }

// Lifts what says why a tool was not run for want of a sandbox, from HRConvert2 v4.5.1, into a namespace where one is named & beside everything else where
// none is. The error of every pipeline ends with answerSandboxRefusal()'s sentence, & sandboxCommand() tells sandboxWasRefused() how it ended. A tree from
// before them has none, & its pipelines say it themselves. A suite that sets $RunningInContainer TRUE lifts describeContainerSandbox() too.
function liftSandboxRefusals($namespaceName, $treePath) {
  $engineFile = $treePath.'/Resources/Engine/engine.php';
  liftFunctionsInto($namespaceName, $engineFile, functionsHeld($engineFile, array('describeSandboxFix', 'describeSandboxCost', 'answerSandboxRefusal', 'sandboxWasRefused')), array()); }

// Defines a stand-in, in a namespace, for each function named. A stand-in hands its call to hookedCall().
// A function that takes an argument by reference is not one to name here, because a stand-in is handed copies.
function standInFor($namespaceName, $functionNames) {
  if (!is_string($namespaceName) or preg_match('/^[A-Za-z][A-Za-z0-9]*$/D', $namespaceName) !== 1) testStop('A suite named a namespace that is not one plain word.');
  foreach ($functionNames as $functionName) {
    if (!is_string($functionName) or preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $functionName) !== 1 or !function_exists($functionName)) testStop('A suite asked for a stand-in for something that is not a function here.');
    if (function_exists($namespaceName.'\\'.$functionName)) testStop('The function '.$namespaceName.'\\'.$functionName.' is already defined, & a suite never puts one in the place of another.');
    eval('namespace '.$namespaceName.'; function '.$functionName.'(...$arguments) { return \\hookedCall(\''.$functionName.'\', $arguments); }'); } }

// What a stand-in does. It counts the call, asks the suite's hook for that function where there is one, & otherwise calls the real function.
// A hook is handed the arguments & how many times the function has been called since the hooks were last set.
// It answers nothing to let the real call go ahead, once it has done whatever the check needs done at that moment,
// or it answers array('answer', value) to have that value handed back in the place of the real call.
function hookedCall($functionName, $arguments) {
  global $TestHooks, $TestHookCalls;
  $TestHookCalls[$functionName] = (isset($TestHookCalls[$functionName]) ? $TestHookCalls[$functionName] : 0) + 1;
  if (isset($TestHooks[$functionName])) {
    $answer = call_user_func($TestHooks[$functionName], $arguments, $TestHookCalls[$functionName]);
    if (is_array($answer) && count($answer) === 2 && array_key_exists(0, $answer) && $answer[0] === 'answer') return $answer[1]; }
  return call_user_func_array($functionName, $arguments); }

// Sets the hooks for the checks that follow, & begins the count of calls again. An empty list takes every hook away.
function setHooks($hooks) {
  global $TestHooks, $TestHookCalls;
  $TestHooks = $hooks;
  $TestHookCalls = array();
  return TRUE; }


// Makes PHP remember a path as leading somewhere else, from HRProtect's v0.0.6. PHP keeps the path it last resolved a name to, & fopen(),
// file_get_contents() & hash_file() go where the name last led for as long as it does. test_kernel-cli.php measures that on the PHP that runs it.
// What is at the name is set aside, a link to somewhere else takes its place while PHP resolves it, & then the link is moved away & what was
// there is moved back. Another process does those two moves, with mv & without a shell, because PHP forgets every path when it renames
// anything itself. Nothing is removed. Returns whether PHP now takes the name to lead elsewhere, which it does unless it is set to remember no path.
function rememberElsewhere($path, $elsewhere) {
  global $TestSetAside;
  mustBeScratch($path);
  mustBeScratch($elsewhere);
  $keptAt = setAside($path);
  if (!symlink($elsewhere, $path)) testStop('A link could not be made at '.$path.'.');
  $resolvedTo = realpath($path);
  $TestSetAside++;
  list ($awayStatus, $awaySaid) = runCommand(array('mv', '-T', $path, dirname($keptAt).'/'.$TestSetAside));
  list ($backStatus, $backSaid) = runCommand(array('mv', '-T', $keptAt, $path));
  if ($resolvedTo !== $elsewhere or $awayStatus !== 0 or $backStatus !== 0) testStop('What was at '.$path.' could not be put back after PHP resolved a link there. '.$awaySaid.$backSaid);
  return (realpath($path) === $elsewhere); }

// Says whether this PHP remembers the paths it resolves, by trying it once. It does unless it is set to remember none,
// & a check that depends on it holds the PHP that runs it to whichever it is.
function phpRemembersPaths() {
  static $remembers = NULL;
  if ($remembers === NULL) {
    $folder = makeFolder(scratchPath('php-remembers'), 0700);
    $remembers = rememberElsewhere(writeScratchFile($folder.'/name', 'the name', 0600), writeScratchFile($folder.'/elsewhere', 'elsewhere', 0600)); }
  return $remembers; }


// What the kernel's log functions are here: a list a suite can read. Nothing is written anywhere.
function logEntry($entry) {
  global $TestLog;
  $TestLog[] = 'Op-Act: '.$entry;
  return TRUE; }

function warningEntry($entry) {
  global $TestLog;
  $TestLog[] = 'WARNING!!! '.$entry;
  return TRUE; }

// An error that would have ended the command ends the suite, unless the suite catches it. Nothing the code under test does after one ever runs.
function errorEntry($entry, $errorNumber, $die) {
  global $TestLog;
  $TestLog[] = 'ERROR!!! '.$errorNumber.', '.$entry;
  if ($die === TRUE) throw new RuntimeException('The code under test raised error '.$errorNumber.' as one that ends the command: '.$entry);
  return TRUE; }

function applicationLabel() {
  return 'Application'; }

// Names the application's entry point, as its contract declares it in $EngineEntryPoint, or app.php where it declares none, as the Engine does.
function testEntryPoint($treePath) {
  $contract = (string)@file_get_contents($treePath.'/Resources/Contract/app-engine-config.php');
  return (preg_match('/^\$EngineEntryPoint\s*=\s*\'([A-Za-z0-9._-]+\.php)\'\s*;/m', $contract, $match) === 1) ? $match[1] : 'app.php'; }


// Starts a command without a shell. Standard error joins standard output, so one pipe holds everything it says.
function startCommand($commandParts) {
  $pipes = array();
  $process = proc_open($commandParts, array(0 => array('file', '/dev/null', 'r'), 1 => array('pipe', 'w'), 2 => array('redirect', 1)), $pipes);
  if (!is_resource($process)) testStop('The command '.implode(' ', $commandParts).' could not be started.');
  return array($process, $pipes[1]); }

// Waits for a command startCommand() began. Returns its exit status & what it said, in that order.
function waitCommand($started) {
  $said = (string)stream_get_contents($started[1]);
  fclose($started[1]);
  $status = proc_close($started[0]);
  return array($status, $said); }

function runCommand($commandParts) {
  return waitCommand(startCommand($commandParts)); }

// Stops the suite where this PHP lacks an extension it needs, & says what for, from v5.1.8. A check that fails for want of one says nothing of
// it. Purple_Team NCR-0034.
function requireExtension($extensionName, $neededFor) {
  if (!extension_loaded($extensionName)) testStop('PHP\'s '.$extensionName.' extension is not loaded here, & '.$neededFor.'. Distributions package it as php-'.$extensionName.'.');
  return TRUE; }

// Stops the suite where the account named cannot build a sandbox with this machine's bubblewrap inside the runner, & says why, from v5.1.8.
// Ubuntu 24.04 denies an account no AppArmor profile speaks for every capability in a user namespace it makes. On an installation -fp answers
// that with a copy of bubblewrap & a profile of the application's own, which nothing can install in here. Purple_Team NCR-0034.
// A sandbox with a /proc of its own is asked for first, & one that shares the /proc here where that is refused, from v5.2.1, as the Engine asks.
function requireSandboxAs($userNumber, $groupNumber, $accountName) {
  $probeStatus = 1;
  foreach (array(array('--proc', '/proc'), array('--ro-bind', '/proc', '/proc')) as $procArguments) if ($probeStatus !== 0) list ($probeStatus, $probeSaid) = runCommand(array_merge(
    array('setpriv', '--reuid='.(int)$userNumber, '--regid='.(int)$groupNumber, '--clear-groups', '--', 'bwrap', '--unshare-all', '--die-with-parent', '--new-session', '--ro-bind', '/', '/'), $procArguments, array('--dev', '/dev', '--tmpfs', '/tmp', 'true')));
  if ($probeStatus !== 0) testStop('The account '.$accountName.' cannot build a sandbox with bubblewrap in here, & what this suite tests runs one as that account.'
    .' Where the host keeps user namespaces from unprivileged accounts, as Ubuntu 24.04 does by AppArmor, run it as Documentation/Build/Tests/README.txt says under WHAT THEY NEED OF THE HOST. bubblewrap said: '.trim($probeSaid));
  return TRUE; }

// Waits until no more of this machine's processors are busy than the share named, for five minutes at most, & stops the suite where more still
// are, from v5.1.8. A listener lets no job in on a machine that is busy, which is what it is for, so beside other work a suite of the listener
// would fail checks that say nothing of the reason. The load is the one minute average, as the Engine reads it.
// It ends the suite with 75, & not with testStop()'s 4, because the same command passes once the machine is quiet, where one that ends with 4
// is asked of a machine or a tree that lacks something.
function requireQuietMachine($busiestShare = 40) {
  $processorCount = max(1, preg_match_all('/^processor\s*:/m', (string)@file_get_contents('/proc/cpuinfo')));
  for ($waitedSeconds = 0; ($loadShare = (int)round(sys_getloadavg()[0] * 100 / $processorCount)) > $busiestShare && $waitedSeconds < 300; $waitedSeconds += 5) sleep(5);
  if ($loadShare > $busiestShare) {
    fwrite(STDERR, 'STOPPED. This machine is busy, at '.$loadShare.'% of its '.$processorCount.' processor(s) after five minutes of waiting, & a listener lets no job in on a busy one. Run this suite with nothing else going.'.PHP_EOL);
    exit(75); }
  return TRUE; }


// Copies the application under test to /var/www/html/HRProprietary & writes its configuration there with --config --repair, as root, as an
// administrator would, inside contained-install.sh alone, from v5.1.8. Returns its name, its entry point & the folder it is served from.
// The suite changes what settings it needs & then installs it with -fp, through runHosted().
function hostApplication($treePath) {
  $contractText = (string)@file_get_contents($treePath.'/Resources/Contract/app-engine-config.php');
  if (preg_match('/^\$EngineApplicationName = \'([A-Za-z0-9]+)\';$/m', $contractText, $nameMatch) !== 1) testStop($treePath.' holds no contract that names its application.');
  $hosted = mustBeInstallFolder('/var/www/html/HRProprietary/'.$nameMatch[1]);
  list ($madeStatus, $madeSaid) = runCommand(array('mkdir', '-p', $hosted));
  list ($copyStatus, $copySaid) = runCommand(array('cp', '-a', $treePath.'/.', $hosted.'/'));
  if ($madeStatus !== 0 or $copyStatus !== 0) testStop('The '.$nameMatch[1].' could not be copied to '.$hosted.'. '.$madeSaid.$copySaid);
  list ($configStatus, $configSaid) = runHosted($hosted, testEntryPoint($treePath), array('--config', '--repair'));
  if ($configStatus !== 0 or !is_file($hosted.'/Resources/config.php')) testStop('The configuration could not be written. '.substr($configSaid, -1500));
  return array($nameMatch[1], testEntryPoint($treePath), $hosted); }

// Runs an entry point in the folder hostApplication() gave, as root, with the arguments named. Returns its exit status & what it said.
function runHosted($hosted, $entryPoint, $arguments) {
  if (!chdir(mustBeInstallFolder($hosted))) testStop($hosted.' could not be entered.');
  return runCommand(array_merge(array(PHP_BINARY, $entryPoint), $arguments)); }

// Reads the install secret out of the file an installation keeps it in, from v5.2.1, as PHP's tokenizer finds it, so nothing in a comment is taken.
function readInstallSecret($secretPath) {
  $secretFound = '';
  $tokens = token_get_all((string)@file_get_contents($secretPath));
  foreach ($tokens as $index => $token) if (is_array($token) && $token[0] === T_VARIABLE && $token[1] === '$SecretKey') {
    $next = $index + 1;
    while (isset($tokens[$next]) && ($tokens[$next] === '=' or (is_array($tokens[$next]) && $tokens[$next][0] === T_WHITESPACE))) $next++;
    if (isset($tokens[$next]) && is_array($tokens[$next]) && $tokens[$next][0] === T_CONSTANT_ENCAPSED_STRING) $secretFound = trim($tokens[$next][1], '\'"'); }
  if (preg_match('/^[0-9a-f]{64}$/D', $secretFound) !== 1) testStop($secretPath.' holds no install secret this suite can read.');
  return $secretFound; }

// Has the kernel of the tree issue the pair of tokens a new session is given, from v5.2.1, under the install secret named. The session begins today,
// or on the day named, which is written as the kernel's $Date is. A page hands a visitor such a pair, & a suite that asks for no page is given one
// here, so no suite knows how a pair is signed. Returns the two tokens.
function issueTokens($treePath, $secretKey, $dayBegan = '') {
  global $SecretKey, $Date, $SessionDay, $EnableMemoryProtection, $Verbose;
  $kernelFile = $treePath.'/Resources/Kernel/kernel.php';
  if (!function_exists('issued\\verifyTokens')) liftFunctionsInto('issued', $kernelFile, array_merge(array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'generateRandomNumber', 'verifyTokens'), functionsHeld($kernelFile, array('signSessionToken'))), array());
  $setBefore = array($SecretKey, $Date, $SessionDay, $EnableMemoryProtection, $Verbose);
  list ($SecretKey, $Date, $EnableMemoryProtection, $Verbose) = array($secretKey, ($dayBegan === '') ? date('m_d_y') : $dayBegan, TRUE, FALSE);
  list ($pairWasIssued, $tokenOne, $tokenTwo) = \issued\verifyTokens('', '');
  list ($SecretKey, $Date, $SessionDay, $EnableMemoryProtection, $Verbose) = $setBefore;
  if ($pairWasIssued !== TRUE) testStop('The kernel of '.$treePath.' issued no pair of tokens.');
  return array($tokenOne, $tokenTwo); }

// Serves /var/www/html with PHP's own web server, as the account named & on the loopback alone, from v5.1.8. Returns its process, its port & the
// file it logs in, for askServed() & stopServing(). From v5.2.1 it is given the PHP settings named, as date.timezone, each beside its value.
function startServing($webAccount, $phpSettings = array()) {
  $settingArguments = array();
  foreach ($phpSettings as $settingName => $settingValue) $settingArguments = array_merge($settingArguments, array('-d', $settingName.'='.$settingValue));
  $listening = stream_socket_server('tcp://127.0.0.1:0', $listenNumber, $listenText);
  if ($listening === FALSE) testStop('No port could be had on the loopback. '.$listenText);
  $serverPort = (int)substr(strrchr((string)stream_socket_get_name($listening, FALSE), ':'), 1);
  fclose($listening);
  $serverLog = writeScratchFile(scratchPath('served-'.$serverPort.'.log'), '', 0600);
  $server = proc_open(array_merge(array('setsid', 'setpriv', '--reuid='.$webAccount['uid'], '--regid='.$webAccount['gid'], '--clear-groups', '--', PHP_BINARY), $settingArguments, array('-S', '127.0.0.1:'.$serverPort, '-t', '/var/www/html')),
    array(0 => array('file', '/dev/null', 'r'), 1 => array('file', $serverLog, 'a'), 2 => array('file', $serverLog, 'a')), $serverPipes, '/var/www/html', array('PATH' => '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin'));
  if (!is_resource($server)) testStop('PHP\'s own web server could not be started.');
  for ($attempt = 0; $attempt < 50; $attempt++) {
    $probe = @stream_socket_client('tcp://127.0.0.1:'.$serverPort, $probeNumber, $probeText, 1);
    if ($probe !== FALSE) break;
    usleep(100000); }
  if ($probe === FALSE) testStop('PHP\'s own web server never answered. '.file_get_contents($serverLog));
  fclose($probe);
  return array('Process' => $server, 'Port' => $serverPort, 'Log' => $serverLog); }

// Sends what startServing() serves a request for a page, as a visitor does, or a form where any field or file is named, as a page does. A file is its name & its contents. Returns the
// connection it is answered on, or FALSE where nothing listens, from HRConvert2 v4.5.1, so a suite may ask for several things at once & read each answer as it comes.
function sendServed($served, $pagePath, $fields = array(), $files = array()) {
  $boundary = 'suite'.bin2hex(random_bytes(12));
  $body = '';
  foreach ($fields as $fieldName => $fieldValue) $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"".$fieldName."\"\r\n\r\n".$fieldValue."\r\n";
  foreach ($files as $fileName => $fileContents) $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"file[]\"; filename=\"".$fileName."\"\r\nContent-Type: application/octet-stream\r\n\r\n".$fileContents."\r\n";
  $isForm = ($body !== '');
  if ($isForm) $body .= '--'.$boundary."--\r\n";
  $request = ($isForm ? 'POST ' : 'GET ').$pagePath." HTTP/1.0\r\nHost: 127.0.0.1:".$served['Port']."\r\nUser-Agent: HRProprietary test suite\r\n"
    .($isForm ? 'Content-Type: multipart/form-data; boundary='.$boundary."\r\nContent-Length: ".strlen($body)."\r\n" : '')."\r\n".$body;
  $connection = @stream_socket_client('tcp://127.0.0.1:'.$served['Port'], $askNumber, $askText, 10);
  if ($connection === FALSE) return FALSE;
  for ($sent = 0; $sent < strlen($request); $sent += $written) {
    $written = (int)@fwrite($connection, substr($request, $sent, 65536));
    if ($written < 1) break; }
  return $connection; }

// Takes an answer apart, as it came. Returns the status, the headers as lines & the answer, in that order. One that never came has the status 0.
function partsOfAnswer($answered) {
  list ($answerHead, $answer) = array_pad(explode("\r\n\r\n", (string)$answered, 2), 2, '');
  return array((preg_match('/^HTTP\/[0-9.]+ ([0-9]{3})/', $answerHead, $statusMatch) === 1) ? (int)$statusMatch[1] : 0, explode("\r\n", $answerHead), $answer); }

// Asks for one thing with sendServed(), & waits for its answer for five minutes at most. Returns what partsOfAnswer() does.
function askServed($served, $pagePath, $fields = array(), $files = array()) {
  $connection = sendServed($served, $pagePath, $fields, $files);
  if ($connection === FALSE) return array(0, array(), 'Nothing answered at port '.$served['Port'].'.');
  stream_set_timeout($connection, 300);
  $answered = (string)stream_get_contents($connection);
  fclose($connection);
  return partsOfAnswer($answered); }

// Stops what startServing() began, & gives back what PHP raised of its own while it answered, or an empty string.
function stopServing($served) {
  proc_terminate($served['Process']);
  $serverStatus = proc_get_status($served['Process']);
  for ($attempt = 0; $attempt < 50 && $serverStatus['running']; $attempt++) {
    usleep(100000);
    $serverStatus = proc_get_status($served['Process']); }
  preg_match_all('/PHP (?:Fatal error|Warning|Notice|Deprecated|Parse error).*/', (string)file_get_contents($served['Log']), $raised);
  return implode(' | ', array_slice($raised[0], 0, 4)); }


// Reads the headers every answer must carry while accounts are on out of Documentation/Build/engine-headers.txt, from v5.1.8. Returns a list, each
// with its Name, its Value & whether it Repeats. A list that is missing, is empty or holds a line this cannot read stops the suite, because
// nothing could be found lacking of it.
function headersRequired() {
  static $required = NULL;
  if ($required !== NULL) return $required;
  $required = array();
  $listPath = dirname(__DIR__).'/engine-headers.txt';
  foreach (explode("\n", (string)@file_get_contents($listPath)) as $lineNumber => $line) {
    if (trim($line) === '' or $line[0] === '#') continue;
    if (preg_match('/^HEADER ([A-Za-z]+(?:-[A-Za-z]+)*)$/D', $line, $found) === 1) $required[] = array('Name' => $found[1], 'Value' => '', 'Repeats' => '');
    else if ($required !== array() && preg_match('/^(Value|Repeats|Since|Against): (\S.*)$/D', $line, $found) === 1) $required[count($required) - 1][$found[1]] = $found[2];
    else testStop('Line '.($lineNumber + 1).' of '.$listPath.' cannot be read: '.$line); }
  foreach ($required as $entry) if ($entry['Value'] === '' or !in_array($entry['Repeats'], array('never', 'may'), TRUE)) testStop($listPath.' does not say what '.$entry['Name'].' must be, or whether it may be sent twice.');
  if ($required === array()) testStop($listPath.' is not there, or names no header, so nothing could be held to it.');
  return $required; }

// Says what an answer's headers lack of that list, in a few words each, & gives back an empty list where they lack nothing. Accepts the headers as
// lines, or as the text a server sent. An application's own suite hands it the headers of each page the application draws.
// A header may say more after a semicolon, as a policy of several directives does.
function headersLacking($headerLines) {
  $lacking = array();
  foreach (headersRequired() as $entry) {
    $saidEach = array();
    foreach (is_array($headerLines) ? $headerLines : preg_split('/\r?\n/', (string)$headerLines) as $headerLine) if (stripos($headerLine, $entry['Name'].':') === 0) $saidEach[] = trim(substr($headerLine, strlen($entry['Name']) + 1));
    $isSaid = (array_filter($saidEach, function ($said) use ($entry) { return in_array($entry['Value'], array_map('trim', explode(';', $said)), TRUE); }) !== array());
    if ($saidEach === array()) $lacking[] = 'there is no '.$entry['Name'];
    else if (!$isSaid) $lacking[] = $entry['Name'].' says '.implode(' & ', $saidEach).', & not '.$entry['Value'];
    else if ($entry['Repeats'] === 'never' && count($saidEach) > 1) $lacking[] = $entry['Name'].' is sent '.count($saidEach).' times'; }
  return $lacking; }
