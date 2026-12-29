<?php
// HRProprietary Engine v5.1.8. The suite of the shared checkers in Documentation/Build, from v5.1.8. It hands each a tree made to be caught,
// & one it cannot check, because a checker that says every check passed of what it did not read is worse than none. It has the runner of
// a whole installation refuse each folder it must not hand a command to write in.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_checkers-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// The checkers are the tree's own, run as programs as a developer runs them. Each tree they are handed is written here, beneath the scratch
// folder, & holds only what that check reads. engine-messages-cli.php drops root before it reads, so a tree of root's that no other account
// may read is one it cannot check. It said every check passed of one until v5.1.8. test_approvals-cli.php holds engine-approvals.py.
//
// It removes nothing.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
$messageChecker = $tree.'/Documentation/Build/engine-messages-cli.php';
if (!is_file($messageChecker)) testStop($tree.' holds no Documentation/Build/engine-messages-cli.php.');

// Runs a program from the folder named, as root. Gives back its exit status & what it said.
function runFrom($folderPath, $commandParts) {
  $startedFrom = (string)getcwd();
  if (!chdir($folderPath)) testStop($folderPath.' could not be entered.');
  $answer = runCommand($commandParts);
  if (!chdir($startedFrom)) testStop($startedFrom.' could not be entered again.');
  return $answer; }

// Makes a tree the message checker takes for an application, with one warning & one error, each with a line in its catalogue. Each file &
// folder is given the modes named, so a tree can be one another account cannot read.
$treeNumber = 0;
function messageTree($fileMode, $folderMode, $kernelText = NULL) {
  global $treeNumber;
  $treeNumber++;
  $madeTree = makeFolder(scratchPath('message-tree-'.$treeNumber), 0755);
  if ($kernelText === NULL) $kernelText = "<?php\nfunction warningEntry(\$entry) { return TRUE; }\nfunction checkIt(\$path) {\n  warningEntry('The made up file at '.\$path.' is not there.');\n  errorEntry('The made up file could not be written!', 12345, FALSE); }\n";
  foreach (array('Documentation', 'Resources', 'Resources/Kernel', 'Resources/Contract') as $madeFolder) makeFolder($madeTree.'/'.$madeFolder, 0755);
  writeScratchFile($madeTree.'/app.php', "<?php\n", 0644);
  writeScratchFile($madeTree.'/Resources/Contract/app-engine-config.php', "<?php\n\$EngineEntryPoint = 'app.php';\n", 0644);
  writeScratchFile($madeTree.'/Resources/Kernel/kernel.php', $kernelText, $fileMode);
  writeScratchFile($madeTree.'/Documentation/ERROR_DESCRIPTIONS.txt', "  The kernel raises these, from Resources/Kernel/kernel.php.\n    WARNING!!! The made up file at <PATH> is not there.\n  ERROR!!! <TIMESTAMP>, <APPLICATION_NAME>-12345, <SESSION_IDENTIFIER>: The made up file could not be written!\n", 0644);
  makeFolder($madeTree.'/Resources/Kernel', $folderMode);
  return $madeTree; }


// Part 1. The message checker, on a tree it can read & on ones it cannot.
list ($status, $said) = runFrom(messageTree(0644, 0755), array(PHP_BINARY, $messageChecker));
check('1.1 a tree the account it drops to can read, with a line for each message, passes', $status === 0 && strpos($said, '1 warnings & 1 errors each have a line of their own') !== FALSE && strpos($said, 'Every check passed.') !== FALSE, $status.' '.$said);
list ($status, $said) = runFrom(messageTree(0644, 0755, "<?php\nfunction checkIt() {\n  warningEntry('Nobody wrote this one down.'); }\n"), array(PHP_BINARY, $messageChecker));
check('1.2 a message with no line is a finding, & so is a line with no message', $status === 1 && strpos($said, 'UNDOCUMENTED') !== FALSE && strpos($said, 'STALE') !== FALSE, $status.' '.$said);
list ($status, $said) = runFrom(messageTree(0600, 0755), array(PHP_BINARY, $messageChecker));
check('1.3 a tree with a file it cannot read is not checked. It fails, names the file & the account, & says nothing passed', $status === 2 && strpos($said, 'NOT CHECKED. 1 of 4 files cannot be read as user 65534, Resources/Kernel/kernel.php the first.') !== FALSE && strpos($said, 'passed') === FALSE, $status.' '.$said);
list ($status, $said) = runFrom(messageTree(0644, 0711), array(PHP_BINARY, $messageChecker));
check('1.4 so does one with a folder it cannot list', $status === 2 && strpos($said, 'NOT CHECKED. A folder in Resources cannot be listed as user 65534.') !== FALSE && strpos($said, 'passed') === FALSE, $status.' '.$said);
list ($status, $said) = runFrom(messageTree(0644, 0755, "<?php\n// Nothing is said here.\n"), array(PHP_BINARY, $messageChecker));
check('1.5 so does one in which it finds no message at all', $status === 2 && strpos($said, 'NOT CHECKED. No warning & no error was found in 3 files') !== FALSE && strpos($said, 'passed') === FALSE, $status.' '.$said);
$shutCatalogue = messageTree(0644, 0755);
if (!chmod(mustBeScratch($shutCatalogue.'/Documentation/ERROR_DESCRIPTIONS.txt'), 0600)) testStop('The catalogue could not be given its mode.');
list ($status, $said) = runFrom($shutCatalogue, array(PHP_BINARY, $messageChecker));
check('1.6 so does one whose catalogue it cannot read', $status === 2 && strpos($said, 'Documentation/ERROR_DESCRIPTIONS.txt the first.') !== FALSE && strpos($said, 'passed') === FALSE, $status.' '.$said);
$shutContract = messageTree(0644, 0755);
if (!chmod(mustBeScratch($shutContract.'/Resources/Contract/app-engine-config.php'), 0600)) testStop('The contract could not be given its mode.');
list ($status, $said) = runFrom($shutContract, array(PHP_BINARY, $messageChecker));
check('1.7 & one whose contract it cannot read, which names the entry point', $status === 2 && strpos($said, 'NOT CHECKED. Resources/Contract/app-engine-config.php cannot be read as user 65534.') !== FALSE, $status.' '.$said);


// Part 2. The folder contained-install.sh hands a command to write in, HRP_OUT. One of the system's, a link & one that is not there are each
// refused before anything runs. That a folder of a command's own is handed over is seen by running it, because a sandbox is not begun in one here.
$runnerFile = $tree.'/Documentation/Build/Tests/contained-install.sh';
$outLink = scratchPath('out-link');
$outFolder = makeFolder(scratchPath('out-folder'), 0755);
if (!symlink($outFolder, mustBeScratch($outLink))) testStop('A link could not be made.');
$outRefused = array();
foreach (array('/' => '/', '/etc' => '/etc', '/usr/share' => '/usr/share', '/etc/../usr' => '/usr', $outLink => '', scratchPath('out-nowhere') => '') as $namedFolder => $settledFolder) {
  list ($status, $said) = runCommand(array('env', 'HRP_OUT='.$namedFolder, 'bash', $runnerFile, 'echo', 'the command ran'));
  $outReason = ($settledFolder === '') ? 'HRP_OUT names '.$namedFolder.', which is not a folder, or is a link, & nothing was run.' : 'HRP_OUT names '.$settledFolder.', which is the system\'s or is laid over inside, & nothing was run.';
  if ($status !== 66 or strpos($said, $outReason) === FALSE or strpos($said, 'the command ran') !== FALSE) $outRefused[] = $namedFolder.': '.$status.' '.$said; }
check('2.1 a folder of the system, however it is named, a link & a folder that is not there are each refused as HRP_OUT, & nothing is run', $outRefused === array(), implode(' | ', $outRefused));


// Part 3. The marks check of engine-doccheck.py. A mark names a release there was. What the tree carries says which there were, so one that
// carries no ENGINE_CHANGELOG.txt is held to nothing. Purple_Team NCR-0070.
$treeNumber = 0;
function markedTree($documentText, $changelogs) {
  global $treeNumber;
  $treeNumber++;
  $madeTree = makeFolder(scratchPath('marked-tree-'.$treeNumber), 0755);
  makeFolder($madeTree.'/Documentation', 0755);
  writeScratchFile($madeTree.'/app.php', "<?php\n", 0644);
  writeScratchFile($madeTree.'/Documentation/ABOUT_THIS.txt', $documentText."\n", 0644);
  foreach ($changelogs as $changelogName => $releaseNames) writeScratchFile($madeTree.'/Documentation/'.$changelogName, implode("\n", array_map(function ($releaseName) { return "COMMIT 1/1/2026\n".$releaseName." - A release.\n\n-Something."; }, $releaseNames))."\n", 0644);
  return $madeTree; }
function marksFound($documentText, $changelogs) {
  global $tree;
  list ($status, $said) = runFrom(markedTree($documentText, $changelogs), array('python3', '-I', '-B', $tree.'/Documentation/Build/engine-doccheck.py', '--only', 'marks'));
  preg_match_all('/^  MARKS +(\S+) dates something by (v[0-9.]+),/m', $said, $found);
  if (($status === 0) !== ($found[0] === array())) return array('exit '.$status.' '.$said);
  return array_map(function ($where, $release) { return $where.' '.$release; }, $found[1], $found[2]); }
$engineReleases = array('ENGINE_CHANGELOG.txt' => array('v5.1.8', 'v5.1.7', 'v5.0.0', 'v4.3.1'));
$marksWanted = array('From v5.1.7 it is so. It was not until v5.0.0, or before v4.3.1.' => array(), 'It is so from HRConvert2 v4.4.9, & ScanCore is v2.0.0.' => array(), 'It was so until v4.2.0 & since v3.9.9.' => array(),
  "Until v4.4.4 it was not so.\nFrom\nv4.4.6 it is." => array('Documentation/ABOUT_THIS.txt:1 v4.4.4', 'Documentation/ABOUT_THIS.txt:2 v4.4.6'), 'It is so FROM v5.0.2.' => array('Documentation/ABOUT_THIS.txt:1 v5.0.2'),
  'It will be so from v5.2.0, & the tool is so since v24.2.1.' => array());
$marksWrong = array();
foreach ($marksWanted as $documentText => $wantedFindings) if (($foundMarks = marksFound($documentText, $engineReleases)) !== $wantedFindings) $marksWrong[] = json_encode(array($documentText, $foundMarks));
check('3.1 a mark that names a release no changelog holds is found, by its line, & one before canon began, another product\'s, or a later number is not', $marksWrong === array(), implode(' | ', $marksWrong));
check('3.2 an application\'s own CHANGELOG.txt says which releases of its own there were', marksFound('From v4.4.4 it is so, & until v4.4.5 it was.', $engineReleases + array('CHANGELOG.txt' => array('v4.4.4', 'v4.4.3'))) === array('Documentation/ABOUT_THIS.txt:1 v4.4.5'),
  json_encode(marksFound('From v4.4.4 it is so, & until v4.4.5 it was.', $engineReleases + array('CHANGELOG.txt' => array('v4.4.4', 'v4.4.3')))));
check('3.3 & a tree with no ENGINE_CHANGELOG.txt is held to nothing, because nothing there says which releases canon had', marksFound('From v5.0.2 it is so.', array('CHANGELOG.txt' => array('v4.4.4'))) === array());

// Part 4. The tools check of both code checkers, on suites. One calls requireContainment() before anything it lifts, runs, reads or writes, so a
// suite run by mistake outside its runner stops first. Purple_Team NCR-0070.
function toolsFound($suiteText) {
  global $tree;
  static $toolTree = 0;
  $toolTree++;
  $madeTree = makeFolder(scratchPath('tool-tree-'.$toolTree), 0755);
  makeFolder($madeTree.'/Documentation/Build/Tests', 0755);
  writeScratchFile($madeTree.'/app.php', "<?php\n", 0644);
  writeScratchFile($madeTree.'/Documentation/Build/Tests/test_made-cli.php', "<?php\n// A suite made to be checked.\nif (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }\n"
    ."if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root.'.PHP_EOL); exit(64); }\n".$suiteText."finish('test_made');\n", 0644);
  $foundBy = array();
  foreach (array('python' => array('python3', '-I', '-B', $tree.'/Documentation/Build/engine-check.py', '--only', 'tools'), 'bash' => array('bash', $tree.'/Documentation/Build/engine-check.sh', '--only', 'tools')) as $checkerName => $checkerCommand) {
    list ($status, $said) = runFrom($madeTree, $checkerCommand);
    $foundBy[$checkerName] = (strpos($said, 'above requireContainment(), which must come first') !== FALSE) ? 'late' : (($status === 0 && strpos($said, 'Every check passed.') !== FALSE) ? 'passed' : 'exit '.$status.' '.$said); }
  return $foundBy; }
$loadsLibrary = "require 'Documentation/Build/Tests/testlib-cli.php';\n\$tree = testTree(isset(\$argv[1]) ? \$argv[1] : (string)getcwd());\n";
$suitesWrong = array();
foreach (array('asks first' => array($loadsLibrary."requireContainment();\nliftFunctions(\$tree.'/a.php', array('b'), array());\n", 'passed'),
  'lifts first' => array($loadsLibrary."liftFunctions(\$tree.'/a.php', array('b'), array());\nrequireContainment();\n", 'late'), 'runs first' => array($loadsLibrary."runCommand(array('id'));\nrequireContainment();\n", 'late'),
  'reads first' => array($loadsLibrary."\$read = file_get_contents(\$tree.'/a.php');\nrequireContainment();\n", 'late'), 'writes first' => array($loadsLibrary."writeScratchFile('a', 'b', 0600);\nrequireContainment();\n", 'late'),
  'loads more first' => array($loadsLibrary."require \$tree.'/a.php';\nrequireContainment();\n", 'late'), 'says it would in a comment' => array($loadsLibrary."// It calls liftFunctions() below.\nrequireContainment();\n", 'passed')) as $suiteDoes => list ($suiteText, $suiteWanted)) {
  $foundBy = toolsFound($suiteText);
  if ($foundBy !== array('python' => $suiteWanted, 'bash' => $suiteWanted)) $suitesWrong[] = $suiteDoes.' '.json_encode($foundBy); }
check('4.1 a suite that lifts, runs, reads, writes or loads anything but the library before it asks for its runner is found by both checkers, & one that asks first passes', $suitesWrong === array(), implode(' | ', $suitesWrong));


// Part 5. engine-changelog.py, on repositories made here. A change to the code wants a line in a changelog, & only git is asked what changed.
// Purple_Team ASP-0010.
$changelogChecker = array('python3', '-I', '-B', $tree.'/Documentation/Build/engine-changelog.py');
function inRepository($folderPath, $arguments) {
  list ($status, $said) = runCommand(array_merge(array('git', '-C', $folderPath, '-c', 'user.name=A suite', '-c', 'user.email=suite@example.com', '-c', 'commit.gpgsign=false', '-c', 'core.hooksPath=/dev/null'), $arguments));
  if ($status !== 0) testStop('git '.implode(' ', $arguments).' failed in '.$folderPath.'. '.$said); }
// Makes a repository of the steps given. Each writes the files it names & then stages them, commits them or leaves them as they are.
function madeRepository($steps) {
  static $repositoryNumber = 0;
  $repositoryNumber++;
  $madeTree = makeFolder(scratchPath('repository-'.$repositoryNumber), 0755);
  inRepository($madeTree, array('init', '-q'));
  foreach ($steps as list ($does, $files)) {
    foreach ($files as $fileName => $fileContents) {
      makeFolder($madeTree.'/'.dirname('Documentation/'.$fileName), 0755);
      writeScratchFile($madeTree.'/Documentation/'.$fileName, $fileContents, 0644);
      if ($does !== 'leave') inRepository($madeTree, array('add', '--', 'Documentation/'.$fileName)); }
    if ($does === 'commit') inRepository($madeTree, array('commit', '-q', '-m', 'A step.'));
    if ($does === 'commit') inRepository($madeTree, array('tag', 'step-'.trim(runCommand(array('git', '-C', $madeTree, 'rev-list', '--count', 'HEAD'))[1]))); }
  return $madeTree; }
list ($status, $said) = runFrom(makeFolder(scratchPath('no-repository'), 0755), $changelogChecker);
list ($nakedStatus, $nakedSaid) = runCommand(array_merge(array('env', 'PATH=/nowhere', trim(runCommand(array('sh', '-c', 'command -v python3'))[1])), array_slice($changelogChecker, 1)));
check('5.1 where git keeps no tree, or there is no git, it says NOT CHECKED & ends with 2, which is no pass', $status === 2 && strpos($said, 'NOT CHECKED. git keeps no tree here.') === 0 && $nakedStatus === 2 && strpos($nakedSaid, 'NOT CHECKED. git could not be run here.') === 0, $status.' '.$said.$nakedStatus.' '.$nakedSaid);
if (runCommand(array('sh', '-c', 'command -v git'))[0] !== 0) fwrite(STDOUT, 'SKIP  git is not installed here, so nothing was asked of a repository.'.PHP_EOL);
else {
  $began = array('commit', array('a.php' => 'one', 'CHANGELOG.txt' => "A line.\nAnother.\n", 'ENGINE_CHANGELOG.txt' => "A line.\n"));
  $logged = array('CHANGELOG.txt' => "A line.\nAnother.\nOne more.\n");
  $changesWrong = array();
  foreach (array(
    'code alone' => array(array($began, array('leave', array('a.php' => 'two'))), array(), 1, "FAIL  1 code file changed since the last commit, & neither CHANGELOG.txt nor ENGINE_CHANGELOG.txt gained a line.\n  Documentation/a.php\n"),
    'code & an application\'s changelog' => array(array($began, array('leave', array('a.php' => 'two') + $logged)), array(), 0, '1 code file changed since the last commit, & Documentation/CHANGELOG.txt gained a line.'),
    'code & the Engine\'s changelog' => array(array($began, array('stage', array('a.php' => 'two', 'ENGINE_CHANGELOG.txt' => "A line.\nTwo.\n"))), array(), 0, 'Documentation/ENGINE_CHANGELOG.txt gained a line.'),
    'a changelog that only lost a line' => array(array($began, array('leave', array('a.php' => 'two', 'CHANGELOG.txt' => "A line.\n"))), array(), 1, 'FAIL  1 code file changed'),
    'a document & a picture' => array(array($began, array('leave', array('b.md' => 'two', 'c.png' => 'two'))), array(), 0, 'No code file changed since the last commit'),
    'new files of kinds it does not know' => array(array($began, array('leave', array('Policy/policy.xml' => 'two', 'machine-id' => 'two'))), array(), 1, "FAIL  2 code files changed since the last commit, & neither CHANGELOG.txt nor ENGINE_CHANGELOG.txt gained a line.\n  Documentation/Policy/policy.xml\n  Documentation/machine-id\n"),
    'the same, of what is staged' => array(array($began, array('leave', array('Policy/policy.xml' => 'two'))), array('--staged'), 0, 'No code file changed in what is staged'),
    'staged code whose changelog is not staged' => array(array($began, array('stage', array('a.php' => 'two')), array('leave', $logged)), array('--staged'), 1, 'FAIL  1 code file changed in what is staged'),
    'a repository with no commit yet' => array(array(array('stage', array('a.php' => 'one'))), array(), 1, 'FAIL  1 code file changed since the last commit'),
    'a release whose changelog has it' => array(array($began, array('commit', array('a.php' => 'two')), array('commit', $logged)), array('--since=step-1'), 0, '1 code file changed since step-1, & Documentation/CHANGELOG.txt gained a line.'),
    'a release whose changelog has not' => array(array($began, array('commit', $logged), array('commit', array('a.php' => 'two'))), array('--since=step-2'), 1, 'FAIL  1 code file changed since step-2'),
    'a revision there is not' => array(array($began), array('--since=nowhere'), 2, 'NOT CHECKED. git could not compare this tree with nowhere.')) as $changeIs => list ($steps, $arguments, $statusWanted, $wordsWanted)) {
    list ($status, $said) = runFrom(madeRepository($steps), array_merge($changelogChecker, $arguments));
    if ($status !== $statusWanted or strpos($said, $wordsWanted) === FALSE) $changesWrong[] = $changeIs.': '.$status.' '.$said; }
  check('5.2 a change to the code that no changelog gained a line for fails, by its file, whether it is staged, committed or neither, & one that is in either passes', $changesWrong === array(), implode(' | ', $changesWrong)); }

finish('test_checkers');
