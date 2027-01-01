<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRConvert2, Copyright on 12/30/2026 by Justin Grimes, www.github.com/zelon88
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
// / This file reads every message this tree prints or logs where it refuses something for want of a sandbox, & every entry of
// / Documentation/ERROR_DESCRIPTIONS.txt for such a refusal, & holds each to one rule. Purple_Team WO-0026 & MN-0027.
// /
// / THE RULE. A message names one fix, & an error keeps its number. In a container the fix is to start the container as README.md says, &
// / anywhere else it is to install or repair Bubblewrap. No message offers a setting. An entry names that fix, & says whether a setting
// / releases what was refused at all. Where one does it is a workaround that compromises the host's security, & the entry says what that
// / exposes. Where the sandbox profile requires a sandbox the entry offers none.
// /
// / Part 1  Every statement of the application whose words say no sandbox could be built. Each must be handed the fix by the Engine, which
// /         is the only place that writes it, & none may name a setting. Each that fails is named by its file & its line.
// / Part 2  What the Engine's own three sentences say, in a container & outside one, & on a host that restricts user namespaces.
// / Part 3  The errors the contract says each sandbox profile's tool is refused with, held to the errors the code raises.
// / Part 4  The entry of each of those errors, & every warning of the catalogue that speaks of a sandbox.
// / Part 5  What an administrator is told the two settings do, in config.php, README.md, INSTALLATION_INSTRUCTIONS.txt,
// /         DOCKER_BUILD_INSTRUCTIONS.txt & the security policy. Each says what turning one off costs, & no document says that a server
// /         without a sandbox runs anything as it ships.
// / Part 6  The sentence a page shows, in every language of both interfaces.
// / test_no_sandbox-cli.php asks a running installation for each of these refusals, & holds each entry to what the code did.
// /
// / Run it from the root of the tree to be read, beside its convertCore.php. A tree from before v4.5.1 fails here.
// /   php Documentation/Build/hrconvert2-test-refusals-cli.php [--list]
// /
// /   --list   Print each message & each entry that was read as well.
// /
// / It exits zero when every check passed, one when any did not & two when it could not start. It writes no file & runs nothing of the tree
// / but the three functions of Part 2, the one that names the sandbox profiles & the contract's two lists of Part 3.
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
// / What is asked for, & how a check is counted.
$listIsWanted = in_array('--list', array_slice($argv, 1), TRUE);
if (array_diff(array_slice($argv, 1), array('--list')) !== array()) { fwrite(STDERR, 'php Documentation/Build/hrconvert2-test-refusals-cli.php [--list], from the root of an HRConvert2 tree.'.PHP_EOL); exit(2); }
if (!is_file('convertCore.php') or !is_file('Resources/Engine/engine.php') or !is_file('Documentation/ERROR_DESCRIPTIONS.txt')) { fwrite(STDERR, 'Run this from the root of an HRConvert2 tree.'.PHP_EOL); exit(2); }
$checks = $failures = 0;
function check($label, $passed, $detail = '') { global $checks, $failures; $checks++; if ($passed !== TRUE) { $failures++; print('FAIL  '.$label.($detail === '' ? '' : '  ['.substr($detail, 0, 900).']').PHP_EOL); } }
function purgeSensitiveMemory() { return TRUE; }
// / Gives the text of one function of a file, or an empty string where the file has none of that name.
function functionText($sourcePath, $functionName) { return preg_match('/^function '.preg_quote($functionName, '/').'\(.*?^\/\/ \/ -{20,}$/ms', (string)@file_get_contents($sourcePath), $found) === 1 ? $found[0] : ''; }
// / Words that say no sandbox could be built, in what the code writes & in the catalogue, & words that hand a reader a setting.
$refusalWords = '/no sandbox could be built|sandbox(ing)? is (still )?(unavailable|required)|Bubblewrap (is (missing|unavailable)|could not build a sandbox|cannot build)|could not be sandboxed|cannot be isolated|in isolation|runs? unprotected|FAILED, not functional/i';
$settingWords = '/Require\s*Sandbox|<SETTING>|(either|the relevant|that|those) settings?|\bto FALSE\b|config\.php/i';
$costWords = '/every user.?s files, its settings (&|and) data, (&|and) the network/i';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 1. Every message. A statement is read whole, so one written in several pieces is read as the one message it is. What a comment says is
// / no message, & the sandbox profiles name the errors rather than write one.
$phpFiles = array('convertCore.php');
foreach (array('Resources', 'UI') as $folder) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $found) if (substr((string)$found, -4) === '.php' && strpos((string)$found, '/Languages/') === FALSE) $phpFiles[] = (string)$found;
sort($phpFiles);
$messages = $raisedNumbers = array();
foreach ($phpFiles as $phpFile) {
  $statement = array('Line' => 0, 'Words' => '', 'Code' => '');
  $lineNow = 1;
  foreach (token_get_all((string)file_get_contents($phpFile)) as $token) {
    if (is_array($token)) {
      $lineNow = $token[2];
      if (in_array($token[0], array(T_COMMENT, T_DOC_COMMENT, T_INLINE_HTML, T_WHITESPACE, T_OPEN_TAG, T_CLOSE_TAG), TRUE)) continue;
      if ($token[0] === T_CONSTANT_ENCAPSED_STRING or $token[0] === T_ENCAPSED_AND_WHITESPACE) {
        if ($statement['Line'] === 0 && preg_match($refusalWords, $token[1]) === 1) $statement['Line'] = $lineNow;
        $statement['Words'] .= trim($token[1], '\'"').' '; }
      $statement['Code'] .= $token[1]; }
    else if (in_array($token, array(';', '{', '}'), TRUE)) {
      if ($statement['Line'] > 0 && strpos($statement['Code'], '\'OperationType\'') === FALSE) $messages[] = array_merge($statement, array('File' => $phpFile));
      $statement = array('Line' => 0, 'Words' => '', 'Code' => ''); }
    else $statement['Code'] .= $token; } }
$offered = $unanswered = $misnumbered = array();
foreach ($messages as $message) {
  $where = $message['File'].' line '.$message['Line'];
  $said = preg_replace('/\s+/', ' ', trim($message['Words']));
  if ($listIsWanted) print('READ  '.$where.'  '.substr($said, 0, 200).PHP_EOL);
  if (preg_match($settingWords, $said) === 1) $offered[] = $where.' says "'.substr($said, 0, 260).'"';
  // / The Engine writes the fix. A message is handed it, is the reason such an error is given, or is what the kernel of this host is set to.
  if (preg_match('/answerSandboxRefusal\(|describeSandboxFix\(|describeContainerSandbox\(|\$commandHint\b|sandboxWasRefused\(|\$SandboxCost=/', $message['Code']) !== 1 && strpos($message['Code'], '$KernelFindings') === FALSE) $unanswered[] = $where.' says "'.substr($said, 0, 160).'"';
  if (preg_match('/errorEntry\(.*,([0-9]+),(?:TRUE|FALSE)\)$/s', $message['Code'], $numberMatch) === 1) {
    $raisedNumbers[(int)$numberMatch[1]] = TRUE;
    if (preg_match('/answerSandboxRefusal\(([0-9]+)\)/', $message['Code'], $answeredMatch) !== 1 or $answeredMatch[1] !== $numberMatch[1]) $misnumbered[] = $where.' raises '.$numberMatch[1].' & '.(isset($answeredMatch[1]) ? 'hands the page '.$answeredMatch[1] : 'hands the page no number'); } }
check('1.1 the tree says somewhere that no sandbox could be built', count($messages) > 20, count($messages).' message(s)');
check('1.2 no message offers a setting as the fix', $offered === array(), implode(' | ', $offered));
check('1.3 each message names the one fix, in the Engine\'s words', $unanswered === array(), count($unanswered).' do not: '.implode(' | ', $unanswered));
check('1.4 each error that says so hands its own number on, for the page', $misnumbered === array(), count($misnumbered).' do not: '.implode(' | ', $misnumbered));
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 2. The Engine's own sentences.
$RunningInContainer = FALSE;
$HostRestricts = '0';
$EnableMemoryProtection = FALSE;
function namespaceRestriction() { global $HostRestricts; return $HostRestricts; }
$sentences = array();
foreach (array('describeContainerSandbox', 'describeSandboxFix', 'describeSandboxCost') as $functionName) if (functionText('Resources/Engine/engine.php', $functionName) !== '') eval(functionText('Resources/Engine/engine.php', $functionName));
if (function_exists('describeSandboxFix')) {
  $sentences['on a server'] = describeSandboxFix();
  $RunningInContainer = TRUE;
  $sentences['in a container'] = describeSandboxFix();
  $HostRestricts = '1';
  $sentences['in a container on a host that restricts user namespaces'] = describeSandboxFix(); }
check('2.1 on a server the fix is to install or repair Bubblewrap, as README.md says', isset($sentences['on a server']) && $sentences['on a server'] === 'Install or repair Bubblewrap, as README.md says.', json_encode($sentences));
check('2.2 in a container it is to start the container as README.md says', isset($sentences['in a container']) && strpos($sentences['in a container'], 'Start the container as README.md says') === 0 && strpos($sentences['in a container on a host that restricts user namespaces'], 'Start the container as README.md says') === 0, json_encode($sentences));
check('2.3 & neither names a setting, or a capability', $sentences !== array() && preg_grep($settingWords, $sentences) === array() && preg_grep('/SYS_ADMIN|cap-add|privileged/', $sentences) === array(), json_encode($sentences));
check('2.4 what a tool reaches without a sandbox is said in full, in one place', function_exists('describeSandboxCost') && preg_match('/^Without a sandbox a file crafted to take over a converter runs with everything this application can reach, /', describeSandboxCost()) === 1 && preg_match($costWords, describeSandboxCost()) === 1, function_exists('describeSandboxCost') ? describeSandboxCost() : 'no function says it');
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 3. The errors. The contract names the errors each profile's tool is refused with, so -v can print them. The code is where they are raised.
// / Both lists are taken out of the contract's text, because the contract runs nowhere but inside the core.
$DirSep = DIRECTORY_SEPARATOR;
$InstLoc = (string)getcwd();
if (functionText('convertCore.php', 'getSandboxProfiles') === '') { fwrite(STDERR, 'getSandboxProfiles() was not found in convertCore.php, so nothing says what each tool is allowed.'.PHP_EOL); exit(2); }
eval(functionText('convertCore.php', 'getSandboxProfiles'));
$profiles = getSandboxProfiles();
$EngineSandboxRefusals = $EngineOwnSandboxes = array();
$contractText = (string)file_get_contents('Resources/Contract/app-engine-config.php');
foreach (array('EngineSandboxRefusals', 'EngineOwnSandboxes') as $listName) if (preg_match('/^\$'.$listName.' = array\(.*?\);$/ms', $contractText, $listMatch) === 1) eval($listMatch[0]);
$profilesOf = array();
$undeclared = array();
foreach ($profiles as $profileName => $profile) {
  $profileNumbers = isset($EngineSandboxRefusals[$profileName]) ? (array)$EngineSandboxRefusals[$profileName] : array();
  if ($profileNumbers === array()) $undeclared[] = $profileName;
  $isNeverReleased = ((isset($profile['RequireSandbox']) && $profile['RequireSandbox'] === TRUE) or in_array($profileName, $EngineOwnSandboxes, TRUE));
  foreach ($profileNumbers as $errorNumber) $profilesOf[(int)$errorNumber][$profileName] = $isNeverReleased; }
$unknownNames = array_diff(array_merge(array_keys($EngineSandboxRefusals), $EngineOwnSandboxes), array_keys($profiles));
// / A tool is never run by a program that does not name its profile, so each pair is held to the files that name both.
$sourceTexts = array();
foreach ($phpFiles as $phpFile) $sourceTexts[$phpFile] = (string)file_get_contents($phpFile);
$unraised = array();
foreach ($profilesOf as $errorNumber => $profileNames) foreach ($profileNames as $profileName => $isRequired) {
  $pairIsRaised = FALSE;
  foreach ($sourceTexts as $phpFile => $sourceText) if ($phpFile !== 'convertCore.php' && strpos($sourceText, 'answerSandboxRefusal('.$errorNumber.')') !== FALSE && strpos($sourceText, '\''.$profileName.'\'') !== FALSE) $pairIsRaised = TRUE;
  // / The Engine fetches with curl for the Stream pipeline & for a user, & each of the two raises its own error.
  if (!$pairIsRaised && $profileName === 'generic') $pairIsRaised = (($errorNumber === 21001 && strpos($sourceTexts['Resources/Pipelines/Stream/pipeline.php'], 'answerSandboxRefusal(21001)') !== FALSE) or ($errorNumber === 39 && strpos($sourceTexts['convertCore.php'], '$URLFetchReason, 39, TRUE)') !== FALSE));
  if (!$pairIsRaised) $unraised[] = $profileName.' with '.$errorNumber; }
$answeredNumbers = array();
foreach ($sourceTexts as $sourceText) if (preg_match_all('/^(?!\s*\/\/).*answerSandboxRefusal\(([0-9]+)\)/m', $sourceText, $answeredMatches) > 0) foreach ($answeredMatches[1] as $errorNumber) $answeredNumbers[(int)$errorNumber] = TRUE;
check('3.1 the contract names, for each sandbox profile, the errors its tool is refused with', $undeclared === array(), 'None named for '.implode(', ', $undeclared));
check('3.2 & each is raised where that profile is named', $unraised === array(), implode(', ', $unraised));
check('3.3 & every error the code hands a page is named for a profile', array_diff_key($answeredNumbers, $profilesOf) === array() && $answeredNumbers !== array(), implode(', ', array_keys(array_diff_key($answeredNumbers, $profilesOf))));
check('3.4 & it names no profile there is none of', $unknownNames === array(), implode(', ', $unknownNames));
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 4. The catalogue. Each entry is read as one text, without its line breaks.
$catalogueText = (string)file_get_contents('Documentation/ERROR_DESCRIPTIONS.txt');
$entries = $entryLines = array();
$entryStart = 1;
foreach (preg_split('/^(-{40,}\n)/m', $catalogueText, -1, PREG_SPLIT_DELIM_CAPTURE) as $entryText) {
  if (preg_match('/^  ERROR!!! <TIMESTAMP>, <APPLICATION_NAME>-([0-9]+), /m', $entryText, $numberMatch) === 1) {
    $entries[(int)$numberMatch[1]] = preg_replace('/\s+/', ' ', $entryText);
    $entryLines[(int)$numberMatch[1]] = $entryStart; }
  $entryStart += substr_count($entryText, "\n"); }
$refusalNumbers = array_keys($profilesOf + $raisedNumbers);
sort($refusalNumbers);
foreach ($refusalNumbers as $index => $errorNumber) {
  $entry = isset($entries[$errorNumber]) ? $entries[$errorNumber] : '';
  $where = 'Documentation/ERROR_DESCRIPTIONS.txt line '.(isset($entryLines[$errorNumber]) ? $entryLines[$errorNumber] : 0);
  if ($listIsWanted) print('READ  '.$where.'  the entry of '.$errorNumber.PHP_EOL);
  // / What is left once the workaround is taken out, with what it costs, & each sentence that says a setting decides nothing.
  $rest = preg_replace('/A WORKAROUND COMPROMISES THE HOST\'S SECURITY\..*?the network\.|NO SETTING RELEASES .*?On Docker-- say\.|[^.]*(do not decide (this|it)|whatever (those|the) settings say|whatever --Require Sandbox--)[^.]*\./', ' ', $entry);
  $offersSetting = (preg_match('/Require Sandbox|RequireSandbox[^,;]{0,60}FALSE|setting (the|it|either)|either setting|the relevant setting/i', (string)$rest) === 1);
  check('4.'.($index + 1).' the entry of '.$errorNumber.' offers no setting as the fix', $entry !== '' && !$offersSetting, $where.' says "'.(preg_match('/[^.]*(Require Sandbox|setting (the|it|either)|either setting|the relevant setting)[^.]*\./i', (string)$rest, $offerMatch) === 1 ? trim($offerMatch[0]) : 'nothing').'"');
  check('4.'.($index + 1).'a it names the fix, in a container & anywhere else', strpos($entry, 'THE FIX is ') !== FALSE && strpos($entry, 'start the container as README.md says') !== FALSE && strpos($entry, 'install or repair Bubblewrap, as README.md says.') !== FALSE, $where);
  $kinds = isset($profilesOf[$errorNumber]) ? $profilesOf[$errorNumber] : array();
  $isReleased = in_array(FALSE, $kinds, TRUE);
  $isKept = in_array(TRUE, $kinds, TRUE);
  // / A stream whose address could be fetched without a sandbox is still refused, because FFMPEG is, so no setting releases it.
  if ($errorNumber === 21001) list ($isReleased, $isKept) = array(FALSE, TRUE);
  $saysReleased = (preg_match('/A WORKAROUND COMPROMISES THE HOST\'S SECURITY\..*?set to FALSE in config\.php .*?everything the application can reach, every user\'s files, its settings & data, & the network\./', $entry) === 1);
  $saysKept = (strpos($entry, 'NO SETTING RELEASES ') !== FALSE);
  check('4.'.($index + 1).'b it says whether a setting releases it, as its sandbox profile has it, & what that exposes where one does', $kinds !== array() && $saysReleased === $isReleased && $saysKept === $isKept, $where.'. Its profiles: '.json_encode($kinds).'. It says a setting releases it: '.json_encode($saysReleased).', & that none does: '.json_encode($saysKept)); }
$warningsOffered = array();
$catalogueLines = explode("\n", $catalogueText);
foreach ($catalogueLines as $lineIndex => $line) if (preg_match('/^    WARNING!!! /', $line) === 1 && preg_match($refusalWords, $line) === 1 && preg_match($settingWords, $line) === 1) $warningsOffered[] = 'line '.($lineIndex + 1).' says "'.substr(trim($line), 0, 200).'"';
check('4.'.(count($refusalNumbers) + 1).' no warning the catalogue documents offers a setting', $warningsOffered === array(), implode(' | ', $warningsOffered));
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 5. The two settings, where an administrator reads of them. Both ship TRUE, & a text that says what one does says what turning it off costs.
$configText = (string)file_get_contents('Resources/config.php');
foreach (array('RequireSandbox' => 'Require Sandbox', 'RequireSandboxOnDocker' => 'Require Sandbox On Docker') as $settingName => $settingLabel) {
  $sectionText = preg_match('/^\/\/ \/  --'.$settingLabel.'--$.*?^\$'.$settingName.' = (TRUE|FALSE);/ms', $configText, $sectionMatch) === 1 ? preg_replace('/\s*\n\/\/ \/\s*/', ' ', $sectionMatch[0]) : '';
  check('5.'.($settingName === 'RequireSandbox' ? '1' : '2').' $'.$settingName.' ships TRUE, & config.php says what turning it off costs', $sectionText !== '' && $sectionMatch[1] === 'TRUE' && preg_match('/COMPROMISES THE HOST\'S SECURITY/', $sectionText) === 1 && preg_match($costWords, $sectionText) === 1, $sectionText === '' ? 'the setting was not found' : 'it is '.$sectionMatch[1]); }
foreach (array('README.md', 'Documentation/INSTALLATION_INSTRUCTIONS.txt', 'Documentation/DOCKER_BUILD_INSTRUCTIONS.txt', 'Documentation/SECURITY.txt', 'Documentation/SECURITY.md') as $index => $documentPath) {
  $documentText = preg_replace('/\s+/', ' ', (string)@file_get_contents($documentPath));
  check('5.'.($index + 3).' '.$documentPath.' says what a tool reaches where one is turned off', strpos($documentText, 'Require Sandbox') !== FALSE && preg_match($costWords, $documentText) === 1, 'it does not'); }
$readmeText = preg_replace('/\s+/', ' ', (string)@file_get_contents('README.md'));
check('5.8 README.md says how to start a container that can build the sandbox & what that costs, & how to install or repair Bubblewrap', preg_match('/docker run [^`]*--security-opt seccomp=unconfined --security-opt apparmor=unconfined/', $readmeText) === 1 && preg_match('/take two of Docker\'s protections off/', $readmeText) === 1
  && preg_match('/(install|repair)[^.]*Bubblewrap/i', $readmeText) === 1 && strpos($readmeText, '--setup --install-depends') !== FALSE, 'one of the four is not there');
// / A document of today's that still says a container without the options runs some of it. What was so before is for the changelogs & the notes, & Part 4 reads the catalogue.
$saidOtherwise = array();
foreach (array_merge(array('README.md'), (array)glob('Documentation/*.txt'), (array)glob('Documentation/*.md')) as $documentPath) {
  if (preg_match('/CHANGELOG|ENGINE_|DEVELOPMENT_NOTES|DEPENDENCY_APPROVALS|ERROR_DESCRIPTIONS/', $documentPath) === 1) continue;
  if (preg_match('/[^.]*\bruns? [^.]{0,80}\bunprotected\b/', preg_replace('/\s+/', ' ', (string)@file_get_contents($documentPath)), $saidMatch) === 1) $saidOtherwise[] = $documentPath.' says "'.trim($saidMatch[0]).'"'; }
check('5.9 no document says that a server or a container without a sandbox runs anything unprotected as it ships', $saidOtherwise === array(), implode(' | ', $saidOtherwise));
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Part 6. What a page shows. Each language has both sentences, names what stays as it is, has a place for the errors & offers no setting.
$packs = glob('UI/*/Languages/*/languageStrings.php');
$wrongPacks = array();
foreach ($packs as $packPath) {
  $packText = (string)file_get_contents($packPath);
  $sentence = array();
  foreach (array('271', '272') as $stringNumber) $sentence[$stringNumber] = preg_match('/^\$Gui2Text'.$stringNumber.' = \'((?:[^\'\\\\]|\\\\.)*)\';/m', $packText, $packMatch) === 1 ? $packMatch[1] : '';
  if (strpos($sentence['271'], 'README.md') === FALSE or strpos($sentence['271'], '{errors}') === FALSE or strpos($sentence['271'], 'Bubblewrap') !== FALSE) $wrongPacks[] = $packPath.', in a container';
  if (strpos($sentence['272'], 'README.md') === FALSE or strpos($sentence['272'], '{errors}') === FALSE or strpos($sentence['272'], 'Bubblewrap') === FALSE) $wrongPacks[] = $packPath.', on a server';
  if (preg_grep($settingWords, $sentence) !== array()) $wrongPacks[] = $packPath.', which names a setting'; }
check('6.1 every language of every interface says what puts it right & has a place for the errors', count($packs) > 0 && $wrongPacks === array(), count($wrongPacks).' of '.count($packs).' packs: '.implode(' | ', array_slice($wrongPacks, 0, 6)));
$pagesWithout = array();
foreach (glob('UI/*/convertGui[12].php') as $pagePath) if (strpos((string)file_get_contents($pagePath), '\'no-sandbox-container\' => $Gui2Text271, \'no-sandbox\' => $Gui2Text272') === FALSE) $pagesWithout[] = $pagePath;
foreach (glob('UI/*/convertGui2.php') as $pagePath) if (strpos((string)file_get_contents($pagePath), '\'noSandboxContainer\' => $Gui2Text271, \'noSandbox\' => $Gui2Text272') === FALSE) $pagesWithout[] = $pagePath.', for a workflow';
check('6.2 & each page is given them, for what a user asks for & for a workflow', $pagesWithout === array(), implode(', ', $pagesWithout));
print('hrconvert2-test-refusals: '.count($messages).' message(s) & '.count($refusalNumbers).' entries read. '.$checks.' checks, '.($checks - $failures).' passed, '.$failures.' failed.'.PHP_EOL);
exit($failures === 0 ? 0 : 1);
// / -----------------------------------------------------------------------------------
