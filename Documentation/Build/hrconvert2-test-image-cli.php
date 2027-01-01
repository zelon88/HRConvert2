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
// / This file tests the Docker image's smoke test, without Docker.
// /
// / It takes the step named Smoke test out of .github/workflows/docker-build.yml, exactly as the workflow has it, & runs it in
// / bash as GitHub does, with what each architecture's image may lack. docker, curl & sleep are stand-ins, which are functions of
// / that one shell, so nothing here reaches a container or a network. What the container says for -v is one of the reports below.
// / The smoke test must pass a whole image, & must fail one without FFMPEG, one whose every command refuses & one that cannot build
// / its sandbox. It failed none of them until v4.5.0, Purple_Team NCR-0071 & NCR-0018.
// / The workflow loads an AppArmor profile on the machine first & starts the image with two options. Both must be the ones README.md
// / gives for an Ubuntu host, so the image is tested as an administrator runs it.
// / From v4.5.1 it holds each checkout of that workflow to leaving no token behind, Purple_Team NCR-0104. It takes what a container asks
// / of config.php as it starts out of entrypoint.sh as well, & runs it on the config.php this release ships, with resource awareness on
// / & with it off. The first must start the listener, the second must not, & neither may write an error, Purple_Team NCR-0105.
// /
// / Run it from the root of a checkout, beside convertCore.php. An installation has no .github, so it cannot be run there.
// /   php Documentation/Build/hrconvert2-test-image-cli.php
// /
// / It exits zero when every case is judged correctly, one when any is not & two when it could not start. It writes no file.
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
// / The stand-ins, in bash. Each answers as the program it stands for would, by what the case says.
$standIns = <<<'BASH'
docker() {
  case "$1" in
    ps) if [ "$CASE_RUNS" = 1 ]; then echo 0123456789ab; fi ;;
    exec) case "$*" in *'convertCore.php -v'*) printf '%s\n' "$CASE_REPORT"; return "$CASE_STATUS" ;; esac ;;
  esac
  return 0; }
curl() { return "$CASE_PAGE"; }
sleep() { return 0; }

BASH;
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The report of a whole image, shortened. {version} is this tree's, & each case below changes only what it is about.
$wholeReport = <<<'REPORT'

HRConvert2 {version}
  Kernel     5.1.0ur, requires 5.1.0ur
  Machine    x86_64

Detachable components
  Setup Core                  OK, 5.1.2ur
  Bootstrap script            OK, Matches this core.

Installed pipelines
  Conversion pipelines        19 of 19 OK
  3D Model                    NOT OFFERED, Blender is not installed

Dependencies
  Manifest                    OK, {version}
  FFMPEG, media & streams     OK
  LibreOffice, documents      OK
  Blender, scenes & previews  FAILED, not installed, optional
  Rar, archives               FAILED, not installed, optional
  Isohybrid, iso              OK, optional
  Sandbox, Docker             OK
  Sandbox identity            OWN, account 1000 & group 1000
  Sandbox /proc               SHARED, read only, because a sandbox may mount none of its own here. A tool can read the names of the other processes here.

Dependency approvals
  Stream                      NOT YET AUDITED, Curl & Procps

Subsystem readiness
  3D models                   READY

Data directory
  Data location               OK, outside the document root
  Live exposure               UNREACHABLE, This server could not fetch its own address.

2 check(s) failed. See Documentation/ERROR_DESCRIPTIONS.txt.

Core version {version} reported the above.

REPORT;
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run the smoke test as the workflow has it, on what one container says.
// / Accepts the step's script, what the image may lack, the report, -v's exit status, whether the container runs & curl's exit status.
// / Returns the step's exit status & everything it printed.
function runSmokeTest($stepScript, $mayLack, $imageReport, $reportStatus, $containerRuns, $pageStatus) {
  global $standIns;
  $StepStatus = -1;
  $StepOutput = '';
  $stepEnvironment = array('PATH' => (string)getenv('PATH'), 'CASE_REPORT' => $imageReport, 'CASE_STATUS' => (string)$reportStatus, 'CASE_RUNS' => ($containerRuns ? '1' : '0'), 'CASE_PAGE' => (string)$pageStatus);
  $stepProcess = proc_open(array('bash', '-e', '-c', $standIns.str_replace('${{ matrix.mayLack }}', $mayLack, $stepScript)), array(0 => array('file', '/dev/null', 'r'), 1 => array('pipe', 'w'), 2 => array('redirect', 1)), $stepPipes, getcwd(), $stepEnvironment);
  if (is_resource($stepProcess)) {
    $StepOutput = (string)stream_get_contents($stepPipes[1]);
    fclose($stepPipes[1]);
    $StepStatus = proc_close($stepProcess); }
  return array($StepStatus, $StepOutput); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The step & each architecture's list, out of the workflow.
$workflowText = is_file('.github/workflows/docker-build.yml') ? (string)file_get_contents('.github/workflows/docker-build.yml') : '';
$versionText = is_file('Resources/versionInfo.php') ? (string)file_get_contents('Resources/versionInfo.php') : '';
if (preg_match('/^ {6}- name: Smoke test\n {8}run: \|\n((?: {10}.*\n|\n)+)/m', $workflowText, $stepFound) !== 1 or preg_match("/^\\\$Version = 'v?([0-9.]+)';/m", $versionText, $versionFound) !== 1) {
  fwrite(STDERR, 'Run this from the root of a checkout, beside convertCore.php. The smoke test or the version could not be read.'.PHP_EOL);
  exit(2); }
$stepScript = (string)preg_replace('/^ {10}/m', '', $stepFound[1]);
$wholeReport = str_replace('{version}', $versionFound[1], $wholeReport);
// / A workflow from before v4.5.0 has no list, so each is empty there & the step does not ask for one.
$mayLack = array('linux/amd64' => '', 'linux/arm64' => '');
foreach ($mayLack as $platformName => $platformList) if (preg_match('/- platform: '.preg_quote($platformName, '/').'\n(?: {12}(?!mayLack).*\n)* {12}mayLack: (.*)\n/', $workflowText, $listFound) === 1) $mayLack[$platformName] = trim($listFound[1]);
$armReport = str_replace(array('Isohybrid, iso              OK, optional', '2 check(s)'), array('Isohybrid, iso              FAILED, not supported on arm64, optional', '3 check(s)'), $wholeReport);
$noMediaReport = str_replace(array('FFMPEG, media & streams     OK', '19 of 19 OK', '2 check(s)'), array('FFMPEG, media & streams     FAILED, not installed', '19 of 19 OK'."\n".'  Video                       NOT OFFERED, FFMPEG is not installed', '3 check(s)'), $wholeReport);
$refusedReport = 'ERROR!!! 00000, December 4, 2026, 7:46 pm, HRConvert2-28000, No Session: The config.php file is missing 1 required setting(s).';
// / Each case is the platform, the report, -v's exit status, whether the container runs, curl's exit status & whether the image must pass,
// / then what the smoke test must have named where it must not.
$cases = array(
  'a whole image for amd64' => array('linux/amd64', $wholeReport, 0, TRUE, 0, TRUE, ''),
  'a whole image for arm64, which has no Isohybrid' => array('linux/arm64', $armReport, 0, TRUE, 0, TRUE, ''),
  'an image without FFMPEG' => array('linux/amd64', $noMediaReport, 0, TRUE, 0, FALSE, 'FFMPEG, media & streams     FAILED'),
  'an image whose every command refuses, & whose page answers' => array('linux/amd64', $refusedReport, 1, TRUE, 0, FALSE, 'HRConvert2-28000'),
  'an image that cannot build its sandbox' => array('linux/amd64', str_replace(array('Sandbox, Docker             OK', '2 check(s)'), array('Sandbox, Docker             FAILED, not functional. Start the container as README.md says, with --security-opt seccomp=unconfined & --security-opt apparmor=unconfined.', '3 check(s)'), $wholeReport), 0, TRUE, 0, FALSE, 'Sandbox, Docker             FAILED'),
  'an image for amd64 without Isohybrid' => array('linux/amd64', $armReport, 0, TRUE, 0, FALSE, 'Isohybrid, iso'),
  'an image with an old tool' => array('linux/amd64', str_replace(array('LibreOffice, documents      OK', '2 check(s)'), array('LibreOffice, documents      FAILED, 6.4 found, requires 7.6 or later', '3 check(s)'), $wholeReport), 0, TRUE, 0, FALSE, 'LibreOffice, documents'),
  'an image one of whose pipelines cannot be offered' => array('linux/amd64', str_replace('19 of 19 OK', '19 of 19 OK'."\n".'  Graph                       NOT OFFERED, Graphviz & Blender are not installed', $wholeReport), 0, TRUE, 0, FALSE, 'Graphviz & Blender'),
  'an image that is not ready for a subsystem' => array('linux/amd64', str_replace('3D models                   READY', '3D models                   NOT READY', $wholeReport), 0, TRUE, 0, FALSE, '3D models'),
  'a failure in words nobody foresaw' => array('linux/amd64', str_replace('2 check(s)', '3 check(s)', $wholeReport), 0, TRUE, 0, FALSE, 'counts 3 failure(s) & names 2'),
  'an image of another version' => array('linux/amd64', str_replace('Core version '.$versionFound[1], 'Core version 4.4.2', $wholeReport), 0, TRUE, 0, FALSE, 'Core version 4.4.2'),
  'a report cut short' => array('linux/amd64', substr($wholeReport, 0, (int)strpos($wholeReport, 'Subsystem readiness')), 0, TRUE, 0, FALSE, 'does not end with its version line'),
  'a container that exited' => array('linux/amd64', $wholeReport, 0, FALSE, 0, FALSE, 'exited after'),
  'a whole image whose page does not answer' => array('linux/amd64', $wholeReport, 0, TRUE, 22, FALSE, 'The smoke test failed'));
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The run.
$wrongAnswers = 0;
foreach ($cases as $caseName => $caseData) {
  list ($stepStatus, $stepOutput) = runSmokeTest($stepScript, $mayLack[$caseData[0]], $caseData[1], $caseData[2], $caseData[3], $caseData[4]);
  if (($stepStatus === 0) === $caseData[5] && ($caseData[6] === '' or strpos($stepOutput, $caseData[6]) !== FALSE)) continue;
  $wrongAnswers++;
  print('  WRONG  '.$caseName.': the smoke test '.($stepStatus === 0 ? 'passed it' : 'ended with '.$stepStatus).($caseData[6] === '' ? '' : ' & '.(strpos($stepOutput, $caseData[6]) === FALSE ? 'did not name ' : 'named ').$caseData[6]).'.'.PHP_EOL); }
// / The profile the workflow loads & the options it starts the image with are README.md's, for a host that is Ubuntu's.
$readmeText = is_file('README.md') ? (string)file_get_contents('README.md') : '';
$guideText = is_file('Documentation/INSTALLATION_INSTRUCTIONS.txt') ? (string)file_get_contents('Documentation/INSTALLATION_INSTRUCTIONS.txt') : '';
$profileAsked = (preg_match('/^cat > (\S+) <<\'END\'\n(.*?)^END\napparmor_parser -r (\S+)$/ms', $readmeText, $profileFound) === 1) ? array($profileFound[1], $profileFound[2], $profileFound[3]) : array('README.md gives no profile');
$profileLoaded = (preg_match('/^ {10}sudo tee (\S+) > \/dev\/null <<\'END\'\n(.*?)^ {10}END\n {10}sudo apparmor_parser -r (\S+)$/ms', $workflowText, $profileFound) === 1) ? array($profileFound[1], (string)preg_replace('/^ {10}/m', '', $profileFound[2]), $profileFound[3]) : array('the workflow loads no profile');
$profileInGuide = (preg_match('/^ {9}1\. Write these lines to +(\S+)\n(.*?)^ {9}2\. Run +\'apparmor_parser -r (\S+)\'$/ms', $guideText, $profileFound) === 1) ? array($profileFound[1], (string)preg_replace('/^ {14}/m', '', $profileFound[2]), $profileFound[3]) : array('the guide gives no profile');
$optionsAsked = (preg_match('/^docker run (.*?) zelon88\/hrconvert2$/ms', $readmeText, $commandFound) === 1 && preg_match_all('/--(?:security-opt|cap-add|privileged)\S* ?\S*/', $commandFound[1], $optionsFound) !== FALSE) ? str_replace('apparmor=unconfined', 'apparmor=hrconvert2-docker', $optionsFound[0]) : array();
$optionsGiven = (preg_match('/^docker run (.*) temp-test-image$/m', $stepScript, $commandFound) === 1 && preg_match_all('/--(?:security-opt|cap-add|privileged)\S* ?\S*/', $commandFound[1], $optionsFound) !== FALSE) ? $optionsFound[0] : array();
if ($profileLoaded !== $profileAsked or $profileInGuide !== $profileAsked) {
  $wrongAnswers++;
  print('  WRONG  The AppArmor profile is not one & the same in README.md, INSTALLATION_INSTRUCTIONS.txt & the workflow: '.json_encode(array($profileAsked, $profileInGuide, $profileLoaded)).PHP_EOL); }
if ($optionsAsked === array() or $optionsGiven !== $optionsAsked) {
  $wrongAnswers++;
  print('  WRONG  The workflow does not start the image with the options README.md gives for an Ubuntu host: '.json_encode(array($optionsAsked, $optionsGiven)).PHP_EOL); }
// / Each checkout says that it keeps no token, because one it keeps is in the folder an image is built from.
$checkoutCount = preg_match_all('/^ +(?:- )?uses: actions\/checkout@\S+\n((?: {8,}.*\n)*)/m', $workflowText, $checkoutsFound);
$keptTokens = array();
foreach ((array)$checkoutsFound[1] as $checkoutNumber => $checkoutText) if (preg_match('/^ +persist-credentials: false$/m', $checkoutText) !== 1) $keptTokens[] = 'number '.($checkoutNumber + 1);
if ((int)$checkoutCount === 0 or $keptTokens !== array()) {
  $wrongAnswers++;
  print('  WRONG  A checkout of the workflow keeps the token it was made with: '.((int)$checkoutCount === 0 ? 'none was found' : implode(' & ', $keptTokens).' of '.$checkoutCount).PHP_EOL); }
// / What entrypoint.sh asks of config.php, which is handed over on standard input, so no file is written. The listener's command is a stand-in.
$entrypointText = is_file('Documentation/Build/entrypoint.sh') ? (string)file_get_contents('Documentation/Build/entrypoint.sh') : '';
$configText = is_file('Resources/config.php') ? (string)file_get_contents('Resources/config.php') : '';
$askingScript = (preg_match('/^ {2}if HRC2_CONFIG=.*?^ {2}fi$/ms', $entrypointText, $askingFound) === 1) ? $askingFound[0] : 'exit 9';
$startStandIns = 'say() { echo "[entrypoint] $*"; }'.PHP_EOL.'su() { echo "A listener is started."; return 0; }'.PHP_EOL.'php() { command php -d allow_url_include=1 "$@"; }'.PHP_EOL.'CORE=convertCore.php; CONFIG=php://stdin'.PHP_EOL;
foreach (array('TRUE' => TRUE, 'FALSE' => FALSE) as $settingValue => $listenerIsWanted) {
  $settingText = (string)preg_replace('/^\$EnableResourceAwareness = (?:TRUE|FALSE);$/m', '$EnableResourceAwareness = '.$settingValue.';', $configText, -1, $settingCount);
  $startStatus = -1;
  $startSaid = '';
  $startProcess = proc_open(array('bash', '-c', $startStandIns.$askingScript), array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('redirect', 1)), $startPipes, NULL, array('PATH' => (string)getenv('PATH')));
  if (is_resource($startProcess)) {
    @fwrite($startPipes[0], $settingText);
    fclose($startPipes[0]);
    $startSaid = (string)stream_get_contents($startPipes[1]);
    fclose($startPipes[1]);
    $startStatus = proc_close($startProcess); }
  if ($settingCount === 1 && $startStatus === 0 && strpos($startSaid, 'ERROR!!!') === FALSE && (strpos($startSaid, 'A listener is started.') !== FALSE) === $listenerIsWanted && (strpos($startSaid, 'No listener will be started.') === FALSE) === $listenerIsWanted) continue;
  $wrongAnswers++;
  print('  WRONG  A container that starts with $EnableResourceAwareness '.$settingValue.' says: '.trim(str_replace("\n", ' ', $startSaid)).PHP_EOL); }
print('  '.count($cases).' images tested, the host they are tested on, '.(int)$checkoutCount.' checkouts & what a container asks as it starts, '.$wrongAnswers.' wrong'.PHP_EOL);
exit($wrongAnswers > 0 ? 1 : 0);
// / -----------------------------------------------------------------------------------
