<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProprietary Engine, Copyright on 9/4/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application Information ...
// / The HRProprietary Engine provides a coherent application environment. It is bundled
// / with an application rather than installed beside one, & it is paired to the release
// / that carries it.
// /
// / File Information ...
// / v5.2.1ur.
// / The Engine. It provides the environment an application runs in.
// / The application pins it exactly via $RequiredEngineVersion.
// / Error block 35000 through 35019 is reserved. 35000 is the direct load guard every component shares, the kernel's included.
// / See Documentation/ABOUT_ENGINE_CONTRACT.txt for what an application must supply.
// /
// / It answers where an application is, whether it runs as root & whether a terminal is attached.
// / It finds binaries, writes logs, shreds variables & proves that a process it started is its own.
// / It is not a framework. The application is the entry point, & it boots, verifies its components, loads this file & calls into it.
// / The Engine never calls application code, because an Engine that did would only work for one application.
// /
// / Three tiers exist.
// /   The kernel   Resources/Kernel/kernel.php, beside this directory, because it loads this file & reports when that fails.
// /                What runs before this file is verified is the kernel's, so it boots the installation & reads config.php.
// /   The Engine   This file. The environment every application needs, with its settings, its repair, its -v report & its prompts.
// /                Its half of config.php is Resources/Engine/config-template.php & engineConfigModel(). Its constants are engineConfig.php.
// /   The app      Its version pins, its own settings & its logic. Everything that makes one application different from another.
// /                What the Engine calls in it is named in Resources/Contract/app-engine-config.php & nowhere else.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A component may only be loaded by an application.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! Engine-35000, The Engine cannot be loaded directly!'.PHP_EOL);
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / The version of this Engine. Read by the application WITHOUT executing this file.
$EngineVersion = 'v5.2.1';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to report whether systemd is actually running this host.
// / Accepts no arguments.
// / Returns a usability boolean & the reason, in that order.
// /
// / The binary being present proves nothing, because official PHP container images ship the systemd client tools without systemd.
// / /run/systemd/system exists only when systemd is PID 1.
// / That is the test the systemd documentation gives & what sd_booted does.
// / It is correct in a container, in a chroot & under any other init.
function systemdIsUsable() {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  static $cachedUsable = NULL;
  static $cachedReason = '';
  $SystemdIsUsable = FALSE;
  $SystemdReason = '';
  if ($cachedUsable !== NULL) {
    $SystemdIsUsable = $cachedUsable;
    $SystemdReason = $cachedReason; }
  else {
    if (!is_dir('/run/systemd/system')) $SystemdReason = 'systemd is not running.';
    else if (locateDependency('systemctl') === '') $SystemdReason = 'systemd is running but systemctl is not installed.';
    else {
      $SystemdIsUsable = TRUE;
      $SystemdReason = 'systemd is running & systemctl is available.'; }
    if ($Verbose) logEntry('Systemd Check: '.($SystemdIsUsable ? 'AVAILABLE' : 'UNAVAILABLE').', '.$SystemdReason);
    $cachedUsable = $SystemdIsUsable;
    $cachedReason = $SystemdReason; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / Neither value is purged, because both are return values.
  // / Neither static is purged either. The answer is kept for the life of the process, because systemd does not
  // / start or stop underneath one, & purging a static empties it. Neither holds anything secret.
  purgeSensitiveMemory($EnableMemoryProtection);
  return array($SystemdIsUsable, $SystemdReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the folder an administrator's own systemd units are kept in, from v4.3.1.
// / Accepts nothing. Returns the path.
// / systemd reads /etc/systemd/system before any folder a package writes to, & it is where the
// / units of the listener & the Environment Manager are written.
// / Everything that writes or reads a timer of an application's own asks here, so the folder is named once.
function systemdUnitFolder() {
  // / Set variables.
  global $EnableMemoryProtection;
  $UnitFolder = '/etc/systemd/system';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $UnitFolder is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $UnitFolder; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a name is one a timer of an application's own may have, from v4.3.1.
// / Accepts the name. Returns TRUE when it is.
// / A name is lower case letters, digits & dashes, begins with a letter & is 32 characters at most.
// / It becomes part of the names of two files root writes & of a unit systemd obeys, so every
// / function that puts it into either asks here first, whoever called it.
// / environment & listener are the Engine's own, & no timer of an application's is named for either.
function applicationTimerNameIsValid($timerKey) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameIsValid = FALSE;
  $NameIsValid = (is_string($timerKey) && preg_match('/^[a-z][a-z0-9-]{0,31}$/D', $timerKey) === 1 && !in_array($timerKey, array('environment', 'listener'), TRUE));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $timerKey);
  return $NameIsValid; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read one property from what systemctl show printed, from v5.1.0.
// / Accepts the lines it printed, its exit status & the property's name, in that order.
// / Returns the property's value, trimmed, or an empty string where it left with a status other than 0 or never named it.
// / systemctl prints a property once, as Name=value, so the first line that names it is the one read.
function systemctlProperty($showOutput, $showExitCode, $propertyName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PropertyValue = '';
  $showLine = '';
  if ($showExitCode === 0 && is_array($showOutput)) foreach ($showOutput as $showLine) {
    if (strpos((string)$showLine, (string)$propertyName.'=') !== 0) continue;
    $PropertyValue = trim(substr((string)$showLine, strlen((string)$propertyName) + 1));
    break; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $showLine, $showOutput, $showExitCode, $propertyName);
  return $PropertyValue; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say where one timer of an application's own stands with systemd, from v4.3.1.
// / Accepts the name of the timer, as the function --Engine Timer Provider-- names keys it.
// / Returns whether systemd could be asked & what is known, in that order.
// / What is known is a list keyed by name. Installed, Enabled & Active are each TRUE or FALSE,
// / & Next is when systemd says the timer runs next, as systemd writes a time.
// / Last is when systemd says the timer last ran, Result how the service it starts last ended, in systemd's word, such
// / as success or exit-code, & Status the exit status that service's command last left with, each from v5.1.0.
// / Result & Status are what systemd keeps of a service, so they say success & 0 of one that never ran, & mean something
// / beside a Last that is not empty. HRProtect asked for them, so a row can tell a timer that runs its command from one that
// / starts a unit which fails before the command is reached.
// /
// / An application asks this to say whether a command it put on a schedule is really on one.
// / The Setup Core writes the units, & this only reads. It lives here, so it answers where the Setup Core is not loaded.
// / Installed is whether the timer is a file where the Setup Core writes it, which needs no systemd.
// / The rest is asked of systemctl, which answers for what systemd has loaded. Where systemd is
// / not running nothing is asked, & the first return says so.
// / Enabled is TRUE only where systemctl says enabled or enabled-runtime, & Active only where it says active.
// / Next is empty where systemd names no time, as it does for a timer that is not running.
// / A name applicationTimerNameIsValid() refuses is asked about nowhere.
function applicationTimerState($timerKey) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $StateWasAsked = $systemdIsReady = FALSE;
  $TimerState = array('Installed' => FALSE, 'Enabled' => FALSE, 'Active' => FALSE, 'Next' => '', 'Last' => '', 'Result' => '', 'Status' => '');
  $systemdReason = $timerUnit = $serviceUnit = $systemctlBinary = $nextText = $lastText = $resultText = $statusText = '';
  $enabledOutput = $activeOutput = $nextOutput = $lastOutput = $serviceOutput = array();
  $enabledExitCode = $activeExitCode = $nextExitCode = $lastExitCode = $serviceExitCode = 1;
  if (applicationTimerNameIsValid($timerKey)) {
    $timerUnit = engineApplicationSlug().'-'.$timerKey.'.timer';
    $serviceUnit = engineApplicationSlug().'-'.$timerKey.'.service';
    clearstatcache(TRUE);
    $TimerState['Installed'] = is_file(systemdUnitFolder().$DirSep.$timerUnit);
    list ($systemdIsReady, $systemdReason) = systemdIsUsable();
    $systemctlBinary = $systemdIsReady ? locateDependency('systemctl') : '';
    if ($systemctlBinary !== '') {
      $StateWasAsked = TRUE;
      // / Each of these five does not use sandboxCommand(), & convention 22 requires the reason to be said.
      // / Each asks the host's own service manager about one unit, which nothing inside a namespace could answer.
      // / None changes anything. The one value each is handed is made of a name that was just held to what a name may be, & is escaped.
      exec(escapeshellarg($systemctlBinary).' is-enabled '.escapeshellarg($timerUnit).' 2>/dev/null', $enabledOutput, $enabledExitCode);
      exec(escapeshellarg($systemctlBinary).' is-active '.escapeshellarg($timerUnit).' 2>/dev/null', $activeOutput, $activeExitCode);
      exec(escapeshellarg($systemctlBinary).' show --property=NextElapseUSecRealtime '.escapeshellarg($timerUnit).' 2>/dev/null', $nextOutput, $nextExitCode);
      exec(escapeshellarg($systemctlBinary).' show --property=LastTriggerUSec '.escapeshellarg($timerUnit).' 2>/dev/null', $lastOutput, $lastExitCode);
      exec(escapeshellarg($systemctlBinary).' show --property=Result --property=ExecMainStatus '.escapeshellarg($serviceUnit).' 2>/dev/null', $serviceOutput, $serviceExitCode);
      $TimerState['Enabled'] = ($enabledExitCode === 0 && isset($enabledOutput[0]) && in_array(trim((string)$enabledOutput[0]), array('enabled', 'enabled-runtime'), TRUE));
      $TimerState['Active'] = ($activeExitCode === 0 && isset($activeOutput[0]) && trim((string)$activeOutput[0]) === 'active');
      $nextText = systemctlProperty($nextOutput, $nextExitCode, 'NextElapseUSecRealtime');
      $lastText = systemctlProperty($lastOutput, $lastExitCode, 'LastTriggerUSec');
      $resultText = systemctlProperty($serviceOutput, $serviceExitCode, 'Result');
      $statusText = systemctlProperty($serviceOutput, $serviceExitCode, 'ExecMainStatus');
      // / systemd writes n/a, infinity or nothing at all where a timer has no next run, or has never run, & none of those is a time.
      if (in_array($nextText, array('n/a', 'infinity', '0'), TRUE) or strlen($nextText) > 64) $nextText = '';
      if (in_array($lastText, array('n/a', 'infinity', '0'), TRUE) or strlen($lastText) > 64) $lastText = '';
      $TimerState['Next'] = printableText($nextText, TRUE);
      $TimerState['Last'] = printableText($lastText, TRUE);
      // / A result is one of systemd's words, & a status a number of three digits at most. Anything else is not kept.
      $TimerState['Result'] = (preg_match('/^[a-z][a-z-]{0,31}$/', $resultText) === 1) ? $resultText : '';
      $TimerState['Status'] = (preg_match('/^[0-9]{1,3}$/', $statusText) === 1) ? $statusText : ''; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TimerState is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $systemdIsReady, $systemdReason, $timerUnit, $serviceUnit, $systemctlBinary, $nextText, $lastText, $resultText, $statusText, $enabledOutput, $activeOutput, $nextOutput, $lastOutput, $serviceOutput, $enabledExitCode, $activeExitCode, $nextExitCode, $lastExitCode, $serviceExitCode, $timerKey);
  return array($StateWasAsked, $TimerState); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read one check's status back out of an environment report.
// / Accepts the findings array & the name of the check, in that order.
// / Returns the status word, or an empty string when that check is not in the report.
// / A caller that needs to say more about one finding than a single line allows should not
// / have to run the check a second time to find out what it said.
function environmentFindingStatus($environmentFindings, $checkName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FindingStatus = '';
  $finding = array();
  if (is_array($environmentFindings)) {
    foreach ($environmentFindings as $finding) {
      if (isset($finding['Check']) && $finding['Check'] === $checkName && isset($finding['Status'])) $FindingStatus = (string)$finding['Status']; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $finding, $environmentFindings, $checkName);
  return $FindingStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a limit pair out of its configured string.
// / Accepts a string of a processor percentage & a memory ceiling in megabytes, comma separated.
// / Returns a validity boolean, the processor percentage & the memory megabytes, in that order.
// / A pair that cannot be read is refused rather than guessed at, because a guessed ceiling
// / is worse than no ceiling. The caller falls back to the configured default.
function parseConversionLimit($limitString) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LimitIsValid = FALSE;
  $CpuPercentage = 0;
  $MemoryMegabytes = 0;
  $limitParts = array();
  $limitParts = explode(',', trim((string)$limitString));
  if (count($limitParts) === 2 && ctype_digit(trim($limitParts[0])) && ctype_digit(trim($limitParts[1]))) {
    $CpuPercentage = (int)trim($limitParts[0]);
    $MemoryMegabytes = (int)trim($limitParts[1]);
    // / A percentage of zero & a ceiling of zero both mean no limit, which is not a limit.
    if ($CpuPercentage > 0 && $MemoryMegabytes > 0) $LimitIsValid = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $limitParts, $limitString);
  return array($LimitIsValid, $CpuPercentage, $MemoryMegabytes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a startup key out of the environment & clear it immediately.
// / Accepts no arguments. Returns the key, or an empty string when none was supplied.
// / A startup key travels in the environment, because /proc/PID/environ is readable only by the process owner.
// / /proc/PID/cmdline is world readable, so a key on the command line could be read from ps for the life of the process.
// / The variable is cleared the moment it is read, so a converter the manager launches later does not inherit it.
function readTransportedStartupKey() {
  // / Set variables.
  global $EnableMemoryProtection;
  $TransportedKey = '';
  $rawKey = $keyVariable = '';
  $keyVariable = engineStartupKeyVariable();
  $rawKey = (string)getenv($keyVariable);
  if ($rawKey !== '') {
    $TransportedKey = preg_replace('/[^a-f0-9]/', '', strtolower($rawKey));
    putenv($keyVariable);
    unset($_ENV[$keyVariable], $_SERVER[$keyVariable]); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $rawKey, $keyVariable);
  return $TransportedKey; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the environment variable a workflow worker's session travels in.
// / Accepts nothing. Returns the application's slug upper cased, followed by _WORKER_CONTEXT.
// / For HRConvert2 it is HRCONVERT2_WORKER_CONTEXT.
function engineWorkerContextVariable() {
  // / Set variables.
  $WorkerContextVariable = strtoupper(engineApplicationSlug()).'_WORKER_CONTEXT';
  return $WorkerContextVariable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the session a workflow worker was handed & clear it from the environment.
// / Accepts nothing. Returns the session as the application wrote it, or an empty string when none was handed over.
// / It is also kept in $TransportedWorkerContext, because the worker's startup key is bound to it & is checked once the Workflow Core loads.
// / It is cleared from the environment at once, so a converter the worker starts does not inherit it.
// / It lives here rather than in the Workflow Core, because the application adopts the session before the globals that hang off one are built, & that is before any core loads.
// / A worker started for a signed in user was handed that user's account after the session, as engineWorkerContext() writes it.
// / The account is kept in $TransportedWorkerIdentity for the Authentication Core, & the application is handed its own session alone.
// / $TransportedWorkerContext keeps the whole, so the startup key binds the account as well as the session.
function readTransportedWorkerContext() {
  // / Set variables.
  global $TransportedWorkerContext, $TransportedWorkerIdentity, $EnableMemoryProtection;
  $WorkerContext = '';
  $contextVariable = '';
  $contextParts = array();
  $contextVariable = engineWorkerContextVariable();
  $TransportedWorkerContext = (string)getenv($contextVariable);
  putenv($contextVariable);
  unset($_ENV[$contextVariable], $_SERVER[$contextVariable]);
  $TransportedWorkerIdentity = '';
  if (preg_match('/^(.*)\|([a-f0-9]{64})$/s', $TransportedWorkerContext, $contextParts) === 1) list ($WorkerContext, $TransportedWorkerIdentity) = array($contextParts[1], $contextParts[2]);
  else $WorkerContext = $TransportedWorkerContext;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $contextVariable, $contextParts);
  return $WorkerContext; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name what a workflow worker is handed.
// / Accepts the session as the application names it. Returns that session, followed by | & the signed in user's account where there is one.
// / The account is the name of its record, which grants nothing by itself, & the worker's startup key is bound to the whole.
// / A worker handed no account is anonymous, exactly as every worker was before accounts existed.
function engineWorkerContext($sessionContext) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WorkerContext = '';
  $quotaOwner = '';
  $quotaOwner = storageQuotaOwner();
  $WorkerContext = (string)$sessionContext;
  if (preg_match('/^[a-f0-9]{64}$/', $quotaOwner) === 1) $WorkerContext .= '|'.$quotaOwner;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $quotaOwner, $sessionContext);
  return $WorkerContext; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to spend a startup key so it can never be presented a second time.
// / Accepts the purpose & the key. Returns TRUE when the key had not been spent before.
// / Time alone cannot make a leaked key dead, because its holder validates it against the same clock.
// / Spending the key is a property this application controls.
// / The ledger holds hashes rather than keys, so reading it grants nothing.
// / Entries older than three windows are dropped, because a key that old cannot validate anyway.
// /
// / It defends against a key that leaked, which cannot be spent twice, or at all once its process has used it.
// / It does not defend against an account holding the install secret, which can mint a valid key directly.
// / Root & the web server user can delete the ledger, & both can already read the secret, so deleting it gains them nothing.
// / The ledger sits in the socket folder, 0700 & the web server user's, so an unprivileged local account cannot reach it.
// / It is read & written again under one lock, because the listener's managers spend their keys at the same moment.
// / Until v4.1.9 each read it, & wrote back what it read with its own key, so all but the last key written were lost.
// / A ledger that cannot be opened or locked spends nothing, & says so, because a key it could not record could be replayed.
function consumeStartupKey($keyPurpose, $suppliedKey) {
  // / Set variables.
  global $ManagerSocketDir, $DirSep, $StartupKeyWindow, $EnableMemoryProtection;
  $KeyWasUnspent = TRUE;
  $ledgerPath = $ledgerContents = $keyFingerprint = $rebuiltLedger = $ledgerLine = '';
  $ledgerLines = array();
  $cutoffTime = 0;
  $ledgerHandle = FALSE;
  $ledgerIsLocked = FALSE;
  if (is_dir((string)$ManagerSocketDir)) {
    $ledgerPath = rtrim((string)$ManagerSocketDir, $DirSep).$DirSep.'startup-keys.ledger';
    $keyFingerprint = hash('sha256', (string)$keyPurpose.'|'.(string)$suppliedKey);
    $cutoffTime = time() - (max(1, (int)$StartupKeyWindow) * 3);
    $ledgerHandle = @fopen($ledgerPath, 'c+');
    if (is_resource($ledgerHandle)) $ledgerIsLocked = @flock($ledgerHandle, LOCK_EX);
    if (!$ledgerIsLocked) warningEntry('The ledger of spent startup keys at '.$ledgerPath.' could not be opened & locked, so a startup key for '.$keyPurpose.' was accepted without being recorded as spent.');
    else {
      $ledgerContents = (string)stream_get_contents($ledgerHandle);
      $ledgerLines = ($ledgerContents === '' ? array() : explode(PHP_EOL, $ledgerContents));
      // / A line is a timestamp & a fingerprint. Anything older than the cutoff is dropped
      // / rather than carried, so the ledger cannot grow without bound.
      foreach ($ledgerLines as $ledgerLine) {
        if (trim($ledgerLine) === '' or (int)substr($ledgerLine, 0, strpos($ledgerLine, ' ')) < $cutoffTime) continue;
        if (substr($ledgerLine, strpos($ledgerLine, ' ') + 1) === $keyFingerprint) $KeyWasUnspent = FALSE;
        $rebuiltLedger = $rebuiltLedger.$ledgerLine.PHP_EOL; }
      if ($KeyWasUnspent && @ftruncate($ledgerHandle, 0) && @rewind($ledgerHandle)) @fwrite($ledgerHandle, $rebuiltLedger.time().' '.$keyFingerprint.PHP_EOL);
      @fflush($ledgerHandle);
      @flock($ledgerHandle, LOCK_UN); }
    if (is_resource($ledgerHandle)) @fclose($ledgerHandle);
    if (file_exists($ledgerPath)) @chmod($ledgerPath, 0600); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $ledgerPath, $ledgerContents, $keyFingerprint, $rebuiltLedger, $ledgerLine, $ledgerLines, $cutoffTime, $ledgerHandle, $ledgerIsLocked, $keyPurpose, $suppliedKey);
  return $KeyWasUnspent; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to derive a time bucketed startup key for an internal core invocation.
// / Accepts the purpose the key authorizes.
// / Returns the key, or an empty string when no install secret is available.
// / The bucket bounds the window in which a captured key can be reused.
// / A key is a launch number of 32 hexadecimal characters drawn at random, then a signature of 64 over the purpose, the bucket & that number.
// / So every key minted is a key of its own, & a second launch inside one window is not a replay of the first.
// / A host that cannot supply random bytes mints the signature alone, as releases before v4.1.9 did, & says so.
// / Two launches of one purpose inside one window then share a key, & the second is refused as a replay.
function deriveStartupKey($keyPurpose) {
  // / Set variables.
  global $SecretKey, $StartupKeyWindow, $EnableMemoryProtection;
  $StartupKey = '';
  $timeBucket = 0;
  $keyMaterial = $launchNumber = '';
  $randomError = NULL;
  if (is_string($SecretKey) && strlen($SecretKey) === 64) {
    $timeBucket = (int)floor(time() / max(1, (int)$StartupKeyWindow));
    try { $launchNumber = bin2hex(random_bytes(16)); }
    catch (Throwable $randomError) { $launchNumber = ''; }
    if ($launchNumber === '') {
      warningEntry('A startup key for '.$keyPurpose.' carries no launch number, because this host could not supply random bytes. A second launch inside the same window will be refused as a replay.');
      $keyMaterial = 'startup|'.$keyPurpose.'|'.$timeBucket; }
    else $keyMaterial = 'startup|'.$keyPurpose.'|'.$timeBucket.'|'.$launchNumber;
    $StartupKey = $launchNumber.hash_hmac('sha256', $keyMaterial, $SecretKey); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $timeBucket, $keyMaterial, $launchNumber, $randomError, $keyPurpose);
  return $StartupKey; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to validate a startup key supplied on the command line.
// / Accepts the purpose the key must authorize & the key that was supplied.
// / Accepts a third argument requesting that the key be spent once it validates.
// / Returns TRUE when the key matches the current or the previous window.
// / The previous window is accepted because process launch is not instant.
// / A key that crossed a process boundary is spent, so presenting it again is refused
// / however soon it happens. A key derived & checked inside one process never leaves it &
// / is not spent, because there is nothing to replay & four such keys minted in the same
// / second would otherwise refuse each other.
// / The default is not to spend, so a component built against an older core still works.
// / A key of 96 characters is a launch number & the signature over it, as deriveStartupKey mints it.
// / A key of 64 is a signature alone. A release before v4.1.9 mints that, & so does a listener it started, after an update, until the listener is restarted.
// / So it is still accepted, & both are spent the same way, by the whole key.
function validateStartupKey($keyPurpose, $suppliedKey, $singleUse = FALSE) {
  // / Set variables.
  global $SecretKey, $StartupKeyWindow, $EnableMemoryProtection;
  $KeyIsValid = FALSE;
  $timeBucket = 0;
  $keyWasUnspent = TRUE;
  $currentKey = $previousKey = $cleanKey = $keySignature = $launchContext = '';
  $cleanKey = preg_replace('/[^a-f0-9]/', '', strtolower((string)$suppliedKey));
  if (strlen($cleanKey) === 96) {
    $launchContext = '|'.substr($cleanKey, 0, 32);
    $keySignature = substr($cleanKey, 32); }
  else if (strlen($cleanKey) === 64) $keySignature = $cleanKey;
  if (is_string($SecretKey) && strlen($SecretKey) === 64 && $keySignature !== '') {
    $timeBucket = (int)floor(time() / max(1, (int)$StartupKeyWindow));
    $currentKey = hash_hmac('sha256', 'startup|'.$keyPurpose.'|'.$timeBucket.$launchContext, $SecretKey);
    $previousKey = hash_hmac('sha256', 'startup|'.$keyPurpose.'|'.($timeBucket - 1).$launchContext, $SecretKey);
    if (hash_equals($currentKey, $keySignature) or hash_equals($previousKey, $keySignature)) $KeyIsValid = TRUE; }
  // / The key is only spent once it has proved genuine, so a wrong guess cannot fill the
  // / ledger & cannot deny the real one.
  if ($KeyIsValid && $singleUse) {
    $keyWasUnspent = consumeStartupKey($keyPurpose, $cleanKey);
    if (!$keyWasUnspent) {
      $KeyIsValid = FALSE;
      errorEntry('A startup key for '.$keyPurpose.' was presented a second time & refused as a replay!', 31017, FALSE); } }
  if (!$KeyIsValid && $keyWasUnspent) warningEntry('A startup key for '.$keyPurpose.' was refused.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $timeBucket, $currentKey, $previousKey, $cleanKey, $keySignature, $launchContext, $keyWasUnspent, $keyPurpose, $suppliedKey, $singleUse);
  return $KeyIsValid; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to look up a tool's verified path by its manifest name.
// / Accepts the manifest name. Returns the path, or FALSE when the tool is unusable.
// / The manifest is the only owner of a tool's minimum. This asks it through verifiedToolPath,
// / so -v gets the same answer the pipelines & --check-depends get.
// / verifiedToolPath lives in the Pipeline Core, which may have failed to load. -v is what an
// / operator runs to find out why, so this must not fatal: a missing Pipeline Core reads as every
// / tool unusable, & -v's own component check reports the Pipeline Core itself.
// / The Engine is checked as well as the Pipeline Core, & testing only the function in front of
// / us was not enough. verifiedToolPath asks the Pipeline Core, which asks Dependency Core,
// / which asks the Engine for the application name. Every one of those exists while the Engine
// / is loaded, so the guard looked complete & -v died four frames deeper than it was reading.
// / An application's report provider asks for its tools through here. It was the application's until v4.2.4.
function toolPath($manifestName) {
  // / Set variables.
  global $EnableMemoryProtection, $EngineActive;
  $ToolPath = FALSE;
  if (isset($EngineActive) && $EngineActive && function_exists('verifiedToolPath')) $ToolPath = verifiedToolPath($manifestName);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $manifestName);
  return $ToolPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the minimum version the manifest requires of a tool.
// / Accepts the manifest name. Returns the minimum, or the word unknown when it cannot be read.
// / This is the sibling of toolPath & exists for the same reason. toolMinimum lives in the
// / Engine, the manifest is its only owner, & -v prints the minimum beside every dependency
// / that failed. An operator running -v because the Engine is broken must still get the report.
// / The word unknown is deliberate. An empty string would print as "requires  or later".
function toolRequirement($manifestName) {
  // / Set variables.
  global $EnableMemoryProtection, $EngineActive;
  $ToolRequirement = 'unknown';
  if (isset($EngineActive) && $EngineActive && function_exists('toolMinimum')) $ToolRequirement = toolMinimum($manifestName);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $manifestName);
  return $ToolRequirement; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say how a tool toolPath() refused falls short, for the line -v prints beside it, from v5.1.0.
// / Accepts the manifest name. Returns text such as not installed, or 7.6 found, requires 9.13 or later.
// / It reads the verdict verifiedToolPath() kept, so a tool asked about says what was found, & one never asked says what is required,
// / as every line did until then. A tool that was missing & one that was too old read alike that way, & an operator told only that
// / 9.13 is required could not tell that the 7.6 a package manager installed had been found at all.
function toolShortfall($manifestName) {
  // / Set variables.
  global $ToolVerdicts, $HostArchitecture, $EnableMemoryProtection;
  $ShortfallText = '';
  $verdictStatus = $foundVersion = $toolMinimum = $requirementText = '';
  $toolMinimum = trim((string)toolRequirement($manifestName));
  $requirementText = (($toolMinimum === '' or $toolMinimum === 'unknown') ? '' : 'requires '.$toolMinimum.' or later');
  if (isset($ToolVerdicts) && is_array($ToolVerdicts) && isset($ToolVerdicts[(string)$manifestName]) && is_array($ToolVerdicts[(string)$manifestName])) {
    $verdictStatus = (string)($ToolVerdicts[(string)$manifestName][0] ?? '');
    $foundVersion = (string)($ToolVerdicts[(string)$manifestName][2] ?? ''); }
  if ($verdictStatus === 'absent') $ShortfallText = 'not installed';
  else if ($verdictStatus === 'outdated') $ShortfallText = ($foundVersion === '' ? 'too old' : $foundVersion.' found').($requirementText === '' ? '' : ', '.$requirementText);
  else if ($verdictStatus === 'too-new') $ShortfallText = ($foundVersion === '' ? 'too new' : $foundVersion.' found').', newer than this release supports';
  else if ($verdictStatus === 'unknown-version') $ShortfallText = 'its version cannot be read'.($requirementText === '' ? '' : ', '.$requirementText);
  else if ($verdictStatus === 'unsupported') $ShortfallText = 'not supported on '.(string)$HostArchitecture;
  else if ($verdictStatus === 'misconfigured' or $verdictStatus === 'refused') $ShortfallText = $verdictStatus.', --setup --check-depends says why';
  else $ShortfallText = ($requirementText === '' ? 'not usable' : $requirementText);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $verdictStatus, $foundVersion, $toolMinimum, $requirementText, $manifestName);
  return $ShortfallText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to print the rows an application's report provider gives for one place in the report.
// / Accepts the rows. Returns how many of them failed, which the report counts with its own.
// / A row is a Label, a Text & whether it Failed. A row with no Label is a line of text on its own.
// / A row that is not an array is skipped rather than printed, because a provider is the application's & may be wrong.
function printReportRows($reportRows) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $RowsFailed = 0;
  $reportRow = array();
  $rowLabel = '';
  $rowText = '';
  foreach ((array)$reportRows as $reportRow) {
    if (!is_array($reportRow)) continue;
    $rowLabel = isset($reportRow['Label']) ? (string)$reportRow['Label'] : '';
    $rowText = isset($reportRow['Text']) ? (string)$reportRow['Text'] : '';
    // / Every line the closing count includes says FAILED, from v5.1.0, so the count is the number of such lines. A failed row
    // / that does not begin with the word is given it, because the provider is the application's & the count is the report's.
    if (!empty($reportRow['Failed']) && strpos($rowText, 'FAILED') !== 0) $rowText = 'FAILED, '.$rowText;
    print('  '.($rowLabel === '' ? '' : str_pad($rowLabel, 28)).$rowText.$Lol);
    if (!empty($reportRow['Failed'])) $RowsFailed++; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $reportRow, $rowLabel, $rowText, $reportRows);
  return $RowsFailed; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to print the titled sections an application's report provider gives for one place in the report.
// / Accepts the sections, keyed by title. Returns how many of their rows failed.
function printReportSections($reportSections) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $RowsFailed = 0;
  $sectionTitle = '';
  $sectionRows = array();
  foreach ((array)$reportSections as $sectionTitle => $sectionRows) {
    print($Lol.(string)$sectionTitle.$Lol);
    $RowsFailed = $RowsFailed + printReportRows($sectionRows); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sectionTitle, $sectionRows, $reportSections);
  return $RowsFailed; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name every dependency approval record the application uses, from v5.1.0.
// / Accepts nothing. Returns each record's path keyed by what it covers. The application's own record comes first, named as the
// / application is, & then the record of each pipeline the Pipeline Core verified, named as the pipeline shows itself, in its order.
// / A pipeline that was not verified is offered nowhere & runs nowhere, so its record decides nothing & is not named.
function approvalRecordsInUse() {
  // / Set variables.
  global $Pipelines, $EnableMemoryProtection;
  $RecordsInUse = array();
  $pipelineName = $recordLabel = '';
  $pipelineRecord = array();
  if (function_exists('applicationApprovalRecordPath')) $RecordsInUse[engineApplicationName()] = applicationApprovalRecordPath();
  if (is_array($Pipelines) && function_exists('pipelineApprovalRecordPath')) foreach ($Pipelines as $pipelineName => $pipelineRecord) {
    $recordLabel = (is_array($pipelineRecord) && isset($pipelineRecord['DisplayName'])) ? (string)$pipelineRecord['DisplayName'] : (string)$pipelineName;
    // / Two pipelines may show one name, & where they do the second is named by its folder as well.
    if (isset($RecordsInUse[$recordLabel])) $recordLabel = $recordLabel.' ('.(string)$pipelineName.')';
    $RecordsInUse[$recordLabel] = pipelineApprovalRecordPath($pipelineName); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineName, $recordLabel, $pipelineRecord);
  return $RecordsInUse; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to print the section of -v that says where the dependency approvals stand, from v5.1.0.
// / Accepts nothing. Returns TRUE where it was printed, which is wherever the Dependency Core can read the records.
// / One line counts what is current, & each record that holds an approval that is not names those approvals in a line of its own, by
// / state. Every line is a fact & none is a failure, because an approval that is not current is work to do, as the approvals tool's
// / --check says. What one costs where --Require Current Dependency Approvals-- is TRUE is said under Installed pipelines.
function printApprovalSection() {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $SectionWasPrinted = FALSE;
  $approvalRecords = $approvalFindings = $approvalFinding = $recordStates = $recordState = $stateLabels = $stateTexts = array();
  $recordLabel = $stateName = $stateLabel = '';
  $approvalCount = $currentCount = 0;
  if (function_exists('checkApprovals') && function_exists('namesInSentence')) {
    $SectionWasPrinted = TRUE;
    $approvalRecords = approvalRecordsInUse();
    $approvalFindings = checkApprovals($approvalRecords, '');
    $stateLabels = array('unread' => 'NO RECORD', 'lapsed' => 'LAPSED', 'invalid' => 'INVALID', 'unaudited' => 'NOT YET AUDITED');
    foreach ($approvalFindings as $approvalFinding) {
      if ((string)$approvalFinding['State'] !== 'unread') $approvalCount++;
      if ((string)$approvalFinding['State'] === 'current') $currentCount++;
      else if (isset($stateLabels[(string)$approvalFinding['State']])) $recordStates[(string)$approvalFinding['Record']][(string)$approvalFinding['State']][] = (string)$approvalFinding['Name']; }
    print($Lol.'Dependency approvals'.$Lol);
    print('  '.str_pad('Approvals', 28).$currentCount.' of '.$approvalCount.' current, in '.count($approvalRecords).' record'.(count($approvalRecords) === 1 ? '' : 's').$Lol);
    foreach ($recordStates as $recordLabel => $recordState) {
      redeclare($stateTexts, array());
      foreach ($stateLabels as $stateName => $stateLabel) {
        if (!isset($recordState[$stateName])) continue;
        $stateTexts[] = $stateLabel.', '.($stateName === 'unread' ? 'its DEPENDENCY_APPROVALS.txt cannot be read' : namesInSentence($recordState[$stateName])); }
      // / A name as long as the column is still followed by a space, as Optical Character Recognition is.
      print('  '.str_pad((string)$recordLabel, 27).' '.implode('. ', $stateTexts).$Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $approvalRecords, $approvalFindings, $approvalFinding, $recordStates, $recordState, $stateLabels, $stateTexts, $recordLabel, $stateName, $stateLabel, $approvalCount, $currentCount);
  return $SectionWasPrinted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to display version information about this installation, which is what -v prints.
// / Accepts nothing. Returns TRUE once the report has been printed.
// / Reports the version of every component that carries one, & the state of every
// / dependency the application enforces a minimum version against.
// / Every check performed here is the IDENTICAL check the matching converter performs.
// / This answers whether an installation will actually work rather than what is configured.
// / A dependency reported here as OK is one whose located binary satisfied its minimum, &
// / the path that was verified is the path the converter will run.
// / Bubblewrap is the exception. It is a capability check rather than a version check,
// / because a working binary is not the same thing as a working sandbox.
// /
// / The report is the Engine's, so every application prints the same one & none writes its own.
// / What only the application knows, its dependencies, its subsystems, its interfaces & what it converts, comes from the
// / provider it names in $EngineReportProvider, & is placed among the Engine's sections where the provider says.
// / The provider is asked before anything is printed, because it runs the dependency checks & they log.
// / It was the application's showVersionInfo until v4.2.4. Without an Engine, the kernel's showKernelVersionReport prints a short report instead.
function showVersionReport() {
  // / Set variables.
  global $EngineActive, $Verbose, $DependsManifest, $KernelVersion, $ApacheUser, $RequiredKernelVersion, $RequiredEngineVersion, $RequiredStorageCoreVersion, $RequiredEncryptionCoreVersion, $RequiredAppCoreVersion, $ManagerSocketDir, $InstLoc, $HostedLoc, $ApplicationLoc, $InstalledConfigFile, $InstalledConfigNotice, $MountedConfigFile, $ServerRootDir, $EngineApplicationVersion, $ConfigVersion, $RequiredConfigVersion, $RequiredSetupCoreVersion, $RequiredDependencyCoreVersion, $RequiredDependsVersion, $RequiredPipelineCoreVersion, $PipelineCoreActive, $ApplicationName, $DirSep, $Lol, $RunningInContainer, $RunningAsRoot, $CurrentUser, $EnableMemoryProtection, $EnableResourceAwareness, $RequireResourceAwareness, $ResourceAwarenessActive, $TotalResourceBudget, $ReserveResourcePercentage, $MaxConcurrentWorkers, $MaxExpectedRuntime, $ConvertTemp, $MaintainHTAccess, $EngineVersion, $HostArchitecture, $HostMachineString, $EnvironmentManagerMayRepair, $EnablePerConversionLimits, $Pipelines, $RequiredWorkflowCoreVersion, $RequiredAuthenticationCoreVersion, $RequiredEmailCoreVersion, $EnableAutoUpdates, $EngineReportProvider, $EngineSettingNames, $RequiredPageCoreVersion, $RequiredGateCoreVersion, $GateCoreActive, $RequireCurrentDependencyApprovals;
  $VersionInfoDisplayed = FALSE;
  $pageCoreIsPinned = $pageCoreIsLoaded = $storageIsOffered = $storageCoreIsLoaded = $appsAreOffered = $appCoreIsLoaded = FALSE;
  $reportFunction = $applicationVersion = $apacheConfigName = '';
  $reportSections = array();
  $pipelineIsOffered = $approvalRecordWasRead = FALSE;
  $pipelineName = '';
  $unmetRequirements = $lackingApprovals = $offerReasons = array();
  $listenerIsRunning = $bwrapBinary = $listenerIsAsked = $launcherMakesUserNamespace = $identityIsOwn = FALSE;
  $sandboxLauncher = $identityFlags = $identityReason = $procFlags = $ownProc = $refusedText = '';
  $refusalNumbers = array();
  $listenerStatus = array();
  // / The report collapses each group to a count & names only what failed.
  $componentChecks = array();
  $componentPair = array();
  $componentName = $scriptStatus = $scriptDisplayStatus = $scriptDetail = $hostedStatus = $hostedDetail = $setupVersion = '';
  $eventCoreState = $eventCoreVersion = $eventCoreNotice = '';
  $acceptedEnvironmentCore = array();
  $environmentPinned = $environmentFound = '';
  $misplacedRoots = array();
  $hostedWritten = $hostedRemoved = 0;
  $setupIsAvailable = $treeIsServed = $configIsRead = FALSE;
  $configSections = array();
  $repeatedSetting = '';
  $scriptIsValid = FALSE;
  $failureCount = 0;
  $maintainHtaccess = $apacheConfigIsInstalled = $dataIsProtected = FALSE;
  $exposureStatus = $exposureDetail = $socketMode = $manifestVersion = $engineManifestVersion = $pipelineKind = '';
  $acceptedEngineManifest = array();
  $secretRows = $secretRow = array();
  $secretGroupWasFound = FALSE;
  $pipelineKindCounts = $pipelineKindLabels = $pipelineRecord = $disabledFeatures = $disabledFeature = $manifestEntry = $serviceEntry = $gateReports = $gateReport = array();
  $servicePath = $choiceVersion = $choiceStatus = $choiceOutput = $choicePath = $choiceOrigin = '';
  $choiceIsPresent = FALSE;
  $pipelineKindCount = 0;
  $requiredProfiles = array();
  // / The application is asked first, so it runs its dependency checks before anything is printed.
  // / A provider that is named & missing is a warning, & the report is printed without what it would have added.
  $reportSections = array('Dependencies' => array(), 'DependencyNotes' => array(), 'SectionsAfterDependencies' => array(), 'SwitchedOff' => array(), 'SectionsAfterSwitchedOff' => array(), 'SectionsAfterResources' => array());
  $reportFunction = (isset($EngineReportProvider) && is_string($EngineReportProvider)) ? trim($EngineReportProvider) : '';
  if ($reportFunction !== '' && function_exists($reportFunction)) $reportSections = array_merge($reportSections, (array)$reportFunction());
  else if ($reportFunction !== '') warningEntry('A report provider named '.$reportFunction.' was declared & does not exist. The report carries nothing of the application\'s own.');
  // / An application that serves pages through the Page Core pins it, from v5.0.0, & the Engine reports its interfaces & their language packs.
  // / They come before the application's own sections, so a report provider need not describe its interfaces.
  // / An application that offers libraries has the Engine report each, from v5.0.0, after its interfaces. It is loaded where
  // / accounts are off as well, so a library that is wrong is said before anybody signs in to it.
  // / An application that offers apps has the Engine report each, from v5.1.7, after its libraries.
  $appsAreOffered = appsAreOffered();
  if ($appsAreOffered) list ($appCoreIsLoaded) = loadAppCore();
  if ($appCoreIsLoaded && function_exists('appReportSections')) $reportSections['SectionsAfterSwitchedOff'] = array_merge(appReportSections(), (array)$reportSections['SectionsAfterSwitchedOff']);
  $storageIsOffered = storageIsOffered();
  if ($storageIsOffered) list ($storageCoreIsLoaded) = loadStorageCore(TRUE);
  if ($storageCoreIsLoaded && function_exists('storageReportSections')) $reportSections['SectionsAfterSwitchedOff'] = array_merge(storageReportSections(), (array)$reportSections['SectionsAfterSwitchedOff']);
  $pageCoreIsPinned = (isset($RequiredPageCoreVersion) && is_string($RequiredPageCoreVersion) && trim($RequiredPageCoreVersion) !== '');
  if ($pageCoreIsPinned) list ($pageCoreIsLoaded) = loadPageCore();
  if ($pageCoreIsLoaded && function_exists('pageCoreReportSections')) $reportSections['SectionsAfterSwitchedOff'] = array_merge(pageCoreReportSections(), (array)$reportSections['SectionsAfterSwitchedOff']);
  // / The application handed the Engine its version as it started.
  $applicationVersion = ltrim((string)$EngineApplicationVersion, 'vV');
  // / The launcher says whether a sandbox runs the application's own copy of bubblewrap, which is how a kernel restricting unprivileged namespaces is kept restricted.
  // / The report is the Engine's, so what the Engine defines needs no guard here. A Core it loads, the Pipeline Core & Dependency Core among them, still does.
  list ($bwrapBinary, $sandboxLauncher, , $launcherMakesUserNamespace, , $procFlags) = verifySandboxLauncher();
  // / Report what is installed & what state it is in.
  // / Every line is a fact. An explanation belongs in Documentation, not in this output.
  print($Lol.$ApplicationName.' '.$applicationVersion.$Lol);
  // / The Engine sits with the application rather than under detachable components.
  // / It is what this application RUNS ON. Listing it beside the things that can be
  // / removed suggested it was one of them.
  // / The kernel line reports the version that is RUNNING, from the variable the kernel set
  // / when it loaded, rather than reading a file. $InstLoc may name another installation, & the
  // / kernel is always the one beside this file, so reading through $InstLoc could report a
  // / kernel that is not the one in use.
  print('  Kernel     '.ltrim((string)$KernelVersion, 'vV').', requires '.ltrim((string)$RequiredKernelVersion, 'vV').$Lol);
  print('  Engine     '.ltrim((string)readComponentVersion('Engine'.$DirSep.'engine.php', 'EngineVersion'), 'vV').', requires '.ltrim((string)$RequiredEngineVersion, 'vV').$Lol);
  // / The Environment Core is the Engine's own, pinned by it in getAcceptedEnvironmentCore() from v4.3.1, so it is reported with the Engine.
  // / An Engine that could not load it did not start & the kernel reports instead, so a difference here is a file changed since it loaded.
  $acceptedEnvironmentCore = getAcceptedEnvironmentCore();
  $environmentPinned = isset($acceptedEnvironmentCore['environmentCore.php']) ? ltrim((string)$acceptedEnvironmentCore['environmentCore.php'], 'vV') : '';
  $environmentFound = ltrim((string)readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'environmentCore.php', 'EnvironmentCoreVersion'), 'vV');
  if ($environmentFound !== $environmentPinned) $failureCount++;
  // / A line the closing count includes says FAILED, from v5.1.0, so the count is the number of such lines.
  print('             & its Environment Core '.($environmentFound === $environmentPinned ? '' : 'FAILED, reports ').$environmentFound.', requires '.$environmentPinned.$Lol);
  print('  Config     '.$ConfigVersion.', requires '.$RequiredConfigVersion.' or later'.$Lol);
  // / A setting config.php sets twice is named beneath it, from v5.1.8, with the line that counts. An earlier repair may have left one so.
  // / It is said & is no failure, because every setting has a value. Whether it is the one that was meant is the administrator's to say.
  // / Setup Core reads the file, so it is loaded here. It calls the Engine's own functions, so without an Engine it is not loaded at all.
  if (isset($EngineActive) && $EngineActive) list ($setupIsAvailable, $setupVersion) = verifyCoreComponent('Setup Core', 'Engine'.$DirSep.'Cores'.$DirSep.'setupCore.php', 'SetupCoreVersion', $RequiredSetupCoreVersion);
  if ($setupIsAvailable && function_exists('describeRepeatedSettings')) {
    list ($configIsRead, $configSections) = parseConfigFile($InstLoc.$DirSep.'Resources'.$DirSep.'config.php');
    if ($configIsRead) foreach (describeRepeatedSettings($configSections) as $repeatedSetting) print('             '.$repeatedSetting.$Lol); }
  // / The machine, because a dependency that is unsupported here is unsupported because
  // / of this line & an operator reading a report needs to see it before the reasons.
  print('  Machine    '.$HostArchitecture.($HostMachineString !== '' && $HostMachineString !== $HostArchitecture ? ' ('.$HostMachineString.')' : '').$Lol);

  // / Detachable components. Each is an EXACT match & a mismatch removes what it provides.
  print($Lol.'Detachable components'.$Lol);
  $componentChecks = array(
    'Setup Core' => array(readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'setupCore.php', 'SetupCoreVersion'), $RequiredSetupCoreVersion),
    'Dependency Core' => array(readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'dependencyCore.php', 'DependencyCoreVersion'), $RequiredDependencyCoreVersion),
    'Pipeline Core' => array(readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'pipelineCore.php', 'PipelineCoreVersion'), $RequiredPipelineCoreVersion),
    'Workflow Core' => array(readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'workflowCore.php', 'WorkflowCoreVersion'), $RequiredWorkflowCoreVersion),
    'Authentication Core' => array(readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'authenticationCore.php', 'AuthenticationCoreVersion'), $RequiredAuthenticationCoreVersion),
    'Email Core' => array(readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'emailCore.php', 'EmailCoreVersion'), $RequiredEmailCoreVersion));
  // / The Page Core is reported only where the application pins it, because an application that serves no pages needs none.
  if ($pageCoreIsPinned) $componentChecks['Page Core'] = array(readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'pageCore.php', 'PageCoreVersion'), $RequiredPageCoreVersion);
  // / The Storage Core is reported only where the application offers libraries, from v5.0.0.
  if ($storageIsOffered) $componentChecks['Storage Core'] = array(readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'storageCore.php', 'StorageCoreVersion'), $RequiredStorageCoreVersion);
  // / The Gate Core is reported only where the application pins it, from v5.1.0, as the Page Core is.
  if (isset($RequiredGateCoreVersion) && is_string($RequiredGateCoreVersion) && trim($RequiredGateCoreVersion) !== '') $componentChecks['Gate Core'] = array(readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'gateCore.php', 'GateCoreVersion'), $RequiredGateCoreVersion);
  // / The Encryption Core is reported only where the application pins it as well, from v5.1.0.
  if (encryptionIsOffered()) $componentChecks['Encryption Core'] = array(readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'encryptionCore.php', 'EncryptionCoreVersion'), $RequiredEncryptionCoreVersion);
  // / The App Core is reported only where the application pins it, from v5.1.7, as the Gate Core is.
  if ($appsAreOffered) $componentChecks['App Core'] = array(readComponentVersion('Engine'.$DirSep.'Cores'.$DirSep.'appCore.php', 'AppCoreVersion'), $RequiredAppCoreVersion);
  foreach ($componentChecks as $componentName => $componentPair) {
    if (ltrim((string)$componentPair[0], 'vV') === ltrim((string)$componentPair[1], 'vV')) print('  '.str_pad($componentName, 28).'OK, '.ltrim((string)$componentPair[0], 'vV').$Lol);
    else {
      $failureCount++;
      print('  '.str_pad($componentName, 28).'FAILED, reports '.($componentPair[0] === '' ? 'no version' : ltrim((string)$componentPair[0], 'vV')).', requires '.$componentPair[1].$Lol); } }
  // / The Event Core is one too, from v4.3.1. It is asked where it stands & is not loaded, so -v changes nothing & answers any account.
  // / It is never load bearing, so one switched off is named below with what else is, & one not installed or refused is a failure.
  // / Whether its folder is root's alone is found only by a command that loads it.
  list ($eventCoreState, $eventCoreVersion, $eventCoreNotice) = eventCoreStanding();
  if ($eventCoreState === 'ready') print('  '.str_pad('Event Core', 28).'OK, '.$eventCoreVersion.$Lol);
  else if ($eventCoreState === 'off') print('  '.str_pad('Event Core', 28).'SWITCHED OFF, so nothing is recorded'.$Lol);
  else {
    $failureCount++;
    print('  '.str_pad('Event Core', 28).'FAILED, '.($eventCoreState === 'detached' ? 'not installed' : 'refused').', so nothing is recorded. '.$eventCoreNotice.$Lol); }
  // / The bootstrap script is a component too, pinned exactly, though it is bash & the Engine judges it rather than reading it like a core.
  // / A script that needs attention is a failure, & one disabled because it does not match is the safe state & is not.
  if (!function_exists('findingIsBenign')) {
    $failureCount++;
    print('  '.str_pad('Bootstrap script', 28).'FAILED, unknown, the Engine environment is missing'.$Lol); }
  else {
    list ($scriptIsValid, $scriptStatus) = verifyBootstrapScript();
    list ($scriptDisplayStatus, $scriptDetail) = describeBootstrapStatus($scriptStatus);
    if (!findingIsBenign($scriptDisplayStatus)) $failureCount++;
    print('  '.str_pad('Bootstrap script', 28).(findingIsBenign($scriptDisplayStatus) ? strtoupper($scriptDisplayStatus) : 'FAILED, '.strtolower($scriptDisplayStatus)).', '.$scriptDetail.$Lol); }
  // / Pipelines are listed as a SECTION with a line per kind, the same shape the language
  // / packs use. One line saying thirteen verified hid that two of them scan rather than
  // / convert, & a scanner missing is a different problem from a converter missing.
  // / The kinds are counted from what enumeratePipelines already returned rather than
  // / counted again here, so this cannot disagree with what was loaded.
  print($Lol.'Installed pipelines'.$Lol);
  if (!$PipelineCoreActive) print('  '.str_pad('Conversion pipelines', 28).'UNAVAILABLE, no conversion can run'.$Lol);
  else {
    // / A line per KIND, & a kind with none installed is not shown at all rather than shown
    // / as zero. An application with no scanners should not be told it has none.
    $pipelineKindCounts = array('conversion' => 0, 'file' => 0, 'operation' => 0, 'scanner' => 0);
    if (is_array($Pipelines)) foreach ($Pipelines as $pipelineRecord) {
      if (isset($pipelineKindCounts[$pipelineRecord['Kind']])) $pipelineKindCounts[$pipelineRecord['Kind']]++;
      else $pipelineKindCounts['conversion']++; }
    $pipelineKindLabels = array('conversion' => 'Conversion pipelines', 'file' => 'File pipelines',
      'operation' => 'Operation pipelines', 'scanner' => 'Security pipelines');
    foreach ($pipelineKindCounts as $pipelineKind => $pipelineKindCount) {
      if ($pipelineKindCount === 0) continue;
      print('  '.str_pad($pipelineKindLabels[$pipelineKind], 28).$pipelineKindCount.' of '.$pipelineKindCount.' OK'.$Lol); }
    // / An application that accepts no pipeline converts nothing, from v4.3.2, & is told so in one line, which is no failure.
    if (array_sum($pipelineKindCounts) === 0) print('  '.str_pad('Pipelines', 28).'NONE, this application accepts none'.$Lol);
    // / A pipeline whose tools are not installed is verified & still not offered, from v4.2.1, so it is named with the tool to install.
    // / It is not a failure, because an optional tool that is missing costs a feature rather than the application.
    // / One whose record does not approve what it runs is not offered where --Require Current Dependency Approvals-- is TRUE, from
    // / v5.1.0, & is named with what its record does not approve, as pipelineMayBeOffered() decides.
    if (is_array($Pipelines) && function_exists('pipelineMayBeOffered')) foreach ($Pipelines as $pipelineName => $pipelineRecord) {
      list ($pipelineIsOffered, $unmetRequirements, $lackingApprovals, $approvalRecordWasRead) = pipelineMayBeOffered($pipelineName);
      if ($pipelineIsOffered) continue;
      redeclare($offerReasons, array());
      if (count($unmetRequirements) > 0) $offerReasons[] = implode(' & ', $unmetRequirements).' '.(count($unmetRequirements) === 1 ? 'is' : 'are').' not installed';
      if (!$approvalRecordWasRead) $offerReasons[] = 'its DEPENDENCY_APPROVALS.txt cannot be read';
      else if (count($lackingApprovals) > 0 && function_exists('namesInSentence')) $offerReasons[] = namesInSentence(array_keys($lackingApprovals)).' '.(count($lackingApprovals) === 1 ? 'holds' : 'hold').' no current approval';
      print('  '.str_pad((string)$pipelineRecord['DisplayName'], 27).' NOT OFFERED, '.implode(', & ', $offerReasons).$Lol); } }
  // / Each gate program the application accepts is listed where the Gate Core is loaded, from v5.1.0, & one that would not
  // / load is a failure, because no file it judges is converted until it is repaired.
  if ($GateCoreActive && function_exists('reportGatePrograms')) {
    print($Lol.'Gate programs'.$Lol);
    $gateReports = reportGatePrograms();
    if ($gateReports === array()) print('  '.str_pad('Gate programs', 28).'NONE accepted'.$Lol);
    foreach ($gateReports as $gateReport) {
      if (!$gateReport[1]) $failureCount++;
      print('  '.str_pad($gateReport[0], 28).$gateReport[2].$Lol); } }

  // / Dependencies. An optional one says so, because losing it costs a feature rather than
  // / a subsystem.
  print($Lol.'Dependencies'.$Lol);
  // / The manifest is the first thing listed because everything below it is read FROM it.
  // / A manifest that failed its version check makes every line under it unreliable.
  // / Read relative to Resources, as readComponentVersion requires. contractPath is the location's
  // / one definition & this is the one place it cannot be used, because it returns an absolute path.
  $manifestVersion = readComponentVersion('Contract'.$DirSep.'depends.php', 'DependsVersion');
  if (ltrim((string)$manifestVersion, 'vV') === ltrim((string)$RequiredDependsVersion, 'vV')) print('  '.str_pad('Manifest', 28).'OK, '.ltrim((string)$manifestVersion, 'vV').$Lol);
  else { $failureCount++; print('  '.str_pad('Manifest', 28).'FAILED, reports '.($manifestVersion === '' ? 'no version' : ltrim((string)$manifestVersion, 'vV')).' & this core requires '.ltrim((string)$RequiredDependsVersion, 'vV').$Lol); }
  // / The Engine's half of the manifest, from v4.2.4, is the Engine's own & pinned by it, as each manager is.
  $engineManifestVersion = readComponentVersion('Engine'.$DirSep.'depends.php', 'EngineDependsVersion');
  $acceptedEngineManifest = getAcceptedEngineManifest();
  if (ltrim((string)$engineManifestVersion, 'vV') !== '' && ltrim((string)$engineManifestVersion, 'vV') === ltrim((string)($acceptedEngineManifest['depends.php'] ?? ''), 'vV')) print('  '.str_pad('Engine manifest', 28).'OK, '.ltrim((string)$engineManifestVersion, 'vV').$Lol);
  else { $failureCount++; print('  '.str_pad('Engine manifest', 28).'FAILED, reports '.($engineManifestVersion === '' ? 'no version' : ltrim((string)$engineManifestVersion, 'vV')).' & this Engine requires '.ltrim((string)($acceptedEngineManifest['depends.php'] ?? ''), 'vV').$Lol); }
  // / A row for every dependency the application runs, as its provider checked each.
  $failureCount = $failureCount + printReportRows($reportSections['Dependencies']);
  // / A program this application built for itself, because the package manager's falls short on this
  // / host, is named with where it is, so it is never taken for the copy the host keeps current. The
  // / manifest is the one verifiedToolPath() read for the checks above. It is named only while it is the
  // / program a conversion runs, which resolveDependencyChoice() decides, & --setup --check-depends says
  // / why one that is there is not.
  if (function_exists('ownBuildInService') && function_exists('resolveDependencyChoice') && isset($DependsManifest) && is_array($DependsManifest)) {
    foreach ($DependsManifest as $manifestEntry) {
      list ($serviceEntry, $servicePath) = ownBuildInService($manifestEntry);
      if ($servicePath !== '') list ($choiceIsPresent, $choiceVersion, $choiceStatus, $choiceOutput, $choicePath, $choiceOrigin) = resolveDependencyChoice($manifestEntry);
      if ($servicePath !== '' && $choiceOrigin === 'own' && $choiceStatus === 'ok') print('  '.str_pad((string)$manifestEntry['Name'].', own build', 28).$servicePath.$Lol); } }
  // / Where none can be built the line says what puts that right, in a container from v5.2.1 & anywhere from HRConvert2 v4.5.1.
  print('  '.str_pad(($RunningInContainer ? 'Sandbox, Docker' : 'Sandbox, Bubblewrap'), 28).($bwrapBinary === FALSE ? 'FAILED, not functional. '.describeSandboxFix() : 'OK'.((function_exists('privateBwrapPath') && $bwrapBinary === privateBwrapPath()) ? ', '.privateBwrapPath().', AppArmor profile '.sandboxApparmorProfileName() : '')).$Lol);
  if ($bwrapBinary === FALSE) $failureCount++;
  // / What a tool sees of the host's identity, as sandboxIdentityFlags() decides it for every conversion, from v4.3.0.
  if ($bwrapBinary !== FALSE) {
    list ($identityIsOwn, $identityFlags, $identityReason) = sandboxIdentityFlags($launcherMakesUserNamespace);
    print('  '.str_pad('Sandbox identity', 28).($identityIsOwn ? 'OWN, '.$identityReason : 'HOST, '.$identityReason).$Lol);
    // / A sandbox that shares its /proc says so & what a tool can see in it, from v5.2.1. One with a /proc of its own has no line.
    list ($ownProc) = sandboxProcFlags();
    if ($procFlags !== $ownProc) print('  '.str_pad('Sandbox /proc', 28).'SHARED, read only, because a sandbox may mount none of its own here. A tool can read the names, command lines, mounts & connections of the other processes here, & not their memory, environment or open files.'.$Lol); }
  $failureCount = $failureCount + printReportRows($reportSections['DependencyNotes']);
  // / Where the dependency approvals stand follows the dependencies, from v5.1.0. No line of it is a failure.
  printApprovalSection();

  // / The application's own sections, its subsystems among them, follow its dependencies.
  $failureCount = $failureCount + printReportSections($reportSections['SectionsAfterDependencies']);

  // / Features that are installed & switched off.
  // / A gated feature is invisible when it is off, so nothing tells an operator it exists.
  // / Only the ones that are OFF are listed. A feature doing its job needs no announcement,
  // / & a list of everything that is on is a list nobody reads.
  // / The application's own come first, from its provider, each a feature & the setting that switches it on, & the Engine's follow.
  // / Workflows are the Engine's, & are named only where the application offers them, which is where its contract maps their settings.
  $disabledFeatures = array();
  foreach ((array)$reportSections['SwitchedOff'] as $disabledFeature) if (is_array($disabledFeature) && count($disabledFeature) === 2) $disabledFeatures[] = array_values($disabledFeature);
  if (is_array($EngineSettingNames) && isset($EngineSettingNames['EnableWorkflows'])) {
    if (!applicationSetting('EnableWorkflows', FALSE)) $disabledFeatures[] = array('Workflows', 'Enable Workflows');
    // / The builder & import & export are parts of workflows, so neither is named while workflows themselves are off.
    else {
      if (isset($EngineSettingNames['EnableWorkflowBuilder']) && !applicationSetting('EnableWorkflowBuilder', FALSE)) $disabledFeatures[] = array('Workflow builder', 'Enable Workflow Builder');
      if (isset($EngineSettingNames['EnableWorkflowImportExport']) && !applicationSetting('EnableWorkflowImportExport', FALSE)) $disabledFeatures[] = array('Workflow import & export', 'Enable Workflow Import & Export'); } }
  // / Libraries need accounts, so an application that offers them names them here while accounts are off, from v5.0.0.
  if ($storageIsOffered && !authenticationIsOn()) $disabledFeatures[] = array('Libraries', 'Enable Authentication');
  if (!$EnvironmentManagerMayRepair) $disabledFeatures[] = array('Environment repair', 'Environment Manager May Repair');
  if (!$EnablePerConversionLimits) $disabledFeatures[] = array('Per conversion limits', 'Enable Per Conversion Limits');
  // / Refusing a pipeline whose record does not approve what it runs is the Engine's, from v5.1.0.
  if (!isset($RequireCurrentDependencyApprovals) or $RequireCurrentDependencyApprovals !== TRUE) $disabledFeatures[] = array('Approval enforcement', 'Require Current Dependency Approvals');
  if (!$EnableAutoUpdates) $disabledFeatures[] = array('Automatic updates', 'Enable Automatic Updates');
  // / The event record is the Engine's from v4.3.1, & is named wherever --Record Events-- is FALSE.
  if ($eventCoreState === 'off') $disabledFeatures[] = array('Event record', 'Record Events');
  if (!empty($disabledFeatures)) {
    print($Lol.'Available & switched off'.$Lol);
    foreach ($disabledFeatures as $disabledFeature) print('  '.str_pad((string)$disabledFeature[0], 28).'--'.(string)$disabledFeature[1].'-- in config.php'.$Lol); }

  // / The application's own sections, its interfaces & language packs among them, follow what is switched off.
  $failureCount = $failureCount + printReportSections($reportSections['SectionsAfterSwitchedOff']);

  // / The three paths the manager security model rests on.
  // / The install secret & Secrets, which the kernel keeps & judges in describeInstallSecret, & the socket directory, which is the web server account's & 0700.
  // / A startup key is only worth anything because those hold, & an installation never repaired as root, or widened by a restore, loses that silently.
  list ($secretGroupWasFound, $secretRows) = describeInstallSecret();
  // / A group that could not be looked up is said in the rows, & recorded here as what it means for the report.
  if (!$secretGroupWasFound && $Verbose) logEntry('The group '.$ApacheUser.' could not be looked up, so the install secret\'s group & the group of Secrets were not judged.');
  if (isset($ManagerSocketDir) && $ManagerSocketDir !== '' && is_dir($ManagerSocketDir)) $socketMode = substr(sprintf('%o', fileperms($ManagerSocketDir)), -4);

  // / The environment every conversion runs in.
  print($Lol.'Environment'.$Lol);
  foreach ($secretRows as $secretRow) {
    if ($secretRow['Failed']) $failureCount++;
    print('  '.str_pad($secretRow['Label'], 28).$secretRow['Text'].$Lol); }
  if ($socketMode === '') print('  '.str_pad('Manager socket directory', 28).'NOT PRESENT, created with the listener'.$Lol);
  else if ($socketMode !== '0700') {
    $failureCount++;
    print('  '.str_pad('Manager socket directory', 28).'FAILED, mode '.$socketMode.', expected 0700. Run -fp as root'.$Lol); }
  else print('  '.str_pad('Manager socket directory', 28).'OK, 0700'.$Lol);
  // / Where the application runs from & what the web server serves.
  // / The application is installed outside the web root, & the hosted location holds its loader.
  // / A copy running from outside the web root is a release unpacked to be installed, & is not served.
  // / The Engine judges that when it has loaded, & a copy without one is judged against the hosted location alone.
  if ((string)@realpath($InstLoc) === (string)@realpath($ApplicationLoc)) {
    print('  '.str_pad('Installation', 28).'OK, '.$InstLoc.$Lol);
    // / What an administrator changes in the container is not what the next one is given where theirs is mounted over the image's, from HRConvert2 v4.5.1.
    if (configIsTheAdministrators($HostedLoc.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php', $HostedLoc, $InstLoc)) print('  '.str_pad('Settings', 28).'OK, a config.php is mounted at '.$HostedLoc.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'config.php. Change it on the host, because every new container is given it'.$Lol); }
  else {
    $failureCount++;
    $treeIsServed = (function_exists('pathHoldsPath') ? (pathHoldsPath($HostedLoc, $InstLoc) or (trim((string)$ServerRootDir) !== '' && pathHoldsPath($ServerRootDir, $InstLoc))) : ((string)@realpath($InstLoc) === (string)@realpath($HostedLoc)));
    if ($treeIsServed) print('  '.str_pad('Installation', 28).'FAILED, not moved, runs from '.$InstLoc.', which the web server serves. Run -fp as root'.$Lol);
    else print('  '.str_pad('Installation', 28).'FAILED, not installed, runs from '.$InstLoc.', which is not the installed copy. Run -fp as root'.$Lol);
    // / Such a release runs with the settings of the installation it is to replace, from HRConvert2 v4.5.1, so whose they are is said.
    if ((string)$InstalledConfigNotice !== '') print('  '.str_pad('Settings', 28).'FAILED, its own. '.$InstalledConfigNotice.$Lol);
    else if ((string)$InstalledConfigFile !== '') print('  '.str_pad('Settings', 28).'OK, the installation\'s, in '.$InstalledConfigFile.$Lol);
    else if ((string)$MountedConfigFile !== '') print('  '.str_pad('Settings', 28).'OK, mounted over the image\'s at '.$MountedConfigFile.$Lol); }
  // / Setup Core compares the two, & was loaded above to read config.php.
  if ((string)@realpath($InstLoc) === (string)@realpath($ApplicationLoc)) {
    if ($setupIsAvailable && function_exists('publishHostedLocation')) list ($hostedStatus, $hostedDetail, $hostedWritten, $hostedRemoved) = publishHostedLocation($HostedLoc, $InstLoc, FALSE);
    else {
      $hostedStatus = 'UNKNOWN';
      $hostedDetail = ((isset($EngineActive) && $EngineActive) ? 'The Setup Core is unavailable' : 'The Engine is unavailable').'.'; }
    // / A location in step that names what a release left beside it is kept, which is not a failure.
    if ($hostedStatus !== 'ok' && $hostedStatus !== 'kept') $failureCount++;
    print('  '.str_pad('Hosted location', 28).(($hostedStatus === 'ok' or $hostedStatus === 'kept') ? strtoupper($hostedStatus) : 'FAILED, '.strtolower($hostedStatus)).', '.$HostedLoc.'. '.$hostedDetail.$Lol); }
  print('  '.str_pad('Current user', 28).$CurrentUser.($RunningAsRoot ? ', running as root' : '').$Lol);
  print('  '.str_pad('Container detected', 28).($RunningInContainer ? 'YES' : 'NO').$Lol);
  // / The Engine's rule is the one sandboxCommand() follows, so the line says what a conversion meets.
  // / A profile its application never runs without a sandbox is named where the settings would let others run, because they do not decide it.
  // / Where none can be built it says what is refused & the errors that say so, & where a setting is off what that costs, from HRConvert2 v4.5.1.
  $requiredProfiles = sandboxRequiredProfiles();
  $refusalNumbers = sandboxRefusalNumbers();
  $refusedText = ($bwrapBinary === FALSE && count($refusalNumbers) > 0) ? ', with error '.implode(', ', $refusalNumbers) : '';
  if (sandboxIsRequired()) print('  '.str_pad('Sandbox required', 28).'YES'.($bwrapBinary === FALSE ? ', so everything that runs a tool is refused until one can be built'.$refusedText : '').$Lol);
  else print('  '.str_pad('Sandbox required', 28).'NO'.(count($requiredProfiles) > 0 ? ', except for '.implode(', ', $requiredProfiles).($refusedText === '' ? '' : ', which are refused'.$refusedText) : '').'. '.describeSandboxCost().$Lol);

  // / The data directory. The exposure line is the only one here that is evidence.
  // / A protection file being present proves nothing, because a .htaccess is read only where
  // / AllowOverride permits it & is ignored in silence where it does not. The exposure
  // / result comes from asking the web server for a canary, not from reading the disk.
  $maintainHtaccess = TRUE;
  if (isset($MaintainHTAccess)) $maintainHtaccess = (bool)$MaintainHTAccess;
  // / The Apache configuration is named after the application's slug, as verifyApacheConfiguration names it.
  $apacheConfigName = (function_exists('engineApplicationSlug') ? engineApplicationSlug().'.conf' : '');
  $apacheConfigIsInstalled = ($apacheConfigName !== '' && (file_exists('/etc/apache2/conf-enabled/'.$apacheConfigName) or file_exists('/etc/apache2/conf.d/'.$apacheConfigName) or file_exists('/etc/httpd/conf.d/'.$apacheConfigName)));
  // / Both checks are the Engine's, so without an Engine neither is made & each says so.
  if (function_exists('verifyDataExposure')) list ($dataIsProtected, $exposureStatus, $exposureDetail) = verifyDataExposure();
  else {
    $exposureStatus = 'unverified';
    $exposureDetail = 'The Engine is unavailable.'; }
  print($Lol.'Data directory'.$Lol);
  print('  '.str_pad('Location', 28).$ConvertTemp.$Lol);
  // / The data location itself is never served, because inside the document root its sessions, caches & logs could be fetched, so that is a failure.
  if (function_exists('misplacedDataRoots')) {
    $misplacedRoots = misplacedDataRoots();
    if (count($misplacedRoots) > 0) $failureCount++;
    print('  '.str_pad('Data location', 28).(count($misplacedRoots) === 0 ? 'OK, outside the document root' : 'FAILED, misplaced, '.implode(' & ', $misplacedRoots).' inside '.$ServerRootDir.'. Move '.(count($misplacedRoots) === 1 ? 'it' : 'them').' outside the document root').$Lol); }
  else print('  '.str_pad('Data location', 28).'UNKNOWN, the Engine is unavailable'.$Lol);
  print('  '.str_pad('Maintain .htaccess', 28).($maintainHtaccess ? 'YES' : 'NO, disabled in config.php').$Lol);
  print('  '.str_pad('Apache configuration', 28).($apacheConfigIsInstalled ? 'INSTALLED' : 'NOT INSTALLED, run -fp as root').$Lol);
  print('  '.str_pad('Live exposure', 28).strtoupper($exposureStatus).', '.$exposureDetail.$Lol);

  // / Resource awareness & the listener it depends on.
  print($Lol.'Resource awareness'.$Lol);
  if (!$EnableResourceAwareness) print('  '.str_pad('Configured', 28).'DISABLED in config.php'.$Lol);
  else if (!$ResourceAwarenessActive) print('  '.str_pad('Component', 28).'DISABLED, the Engine is unavailable'.$Lol);
  else {
    // / The listener lives in the Engine, & reporting on it needs the Engine to ask.
    // / Only the web server account may read its socket folder & the state it writes, so every other account, root included, names --status rather than asking.
    // / Asking anyway reads nothing & reports a running listener as STOPPED.
    $listenerIsAsked = (!$RunningAsRoot && (string)$CurrentUser === (string)$ApacheUser);
    if (!$listenerIsAsked) { $listenerIsRunning = FALSE; $listenerStatus = array(); }
    else list ($listenerIsRunning, $listenerStatus) = reportListenerStatus();
    print('  '.str_pad('Component', 28).'OK, supplied by Engine '.ltrim((string)$EngineVersion, 'vV').$Lol);
    print('  '.str_pad('Enforced', 28).($RequireResourceAwareness ? 'YES' : 'NO').$Lol);
    print('  '.str_pad('Total budget', 28).((int)$TotalResourceBudget < 1 ? 'AUTO, from the processor count' : (int)$TotalResourceBudget.' cost units').$Lol);
    print('  '.str_pad('Reserved share', 28).(int)$ReserveResourcePercentage.'%'.$Lol);
    print('  '.str_pad('Concurrent worker limit', 28).((int)$MaxConcurrentWorkers < 1 ? 'NONE, the budget decides' : (int)$MaxConcurrentWorkers).$Lol);
    print('  '.str_pad('Maximum runtime', 28).(int)$MaxExpectedRuntime.'s'.$Lol);
    if ($RunningAsRoot) print('  '.str_pad('Listener', 28).'NOT ASKED, root does not read the listener state. --status asks '.$ApacheUser.'.'.$Lol);
    else if (!$listenerIsAsked) print('  '.str_pad('Listener', 28).'NOT ASKED, only '.$ApacheUser.' may read the listener state. Run --status as root.'.$Lol);
    else if (!$listenerIsRunning) print('  '.str_pad('Listener', 28).'STOPPED, start it with -l'.$Lol);
    else {
      print('  '.str_pad('Listener', 28).'RUNNING as process '.$listenerStatus['CoreManagerPid'].$Lol);
      print('  '.str_pad('Subordinate managers', 28).count($listenerStatus['Subordinates']).' of 3'.$Lol);
      print('  '.str_pad('Tracked workers', 28).$listenerStatus['TrackedWorkers'].$Lol);
      if (isset($listenerStatus['Budget']['RemainingBudget'])) print('  '.str_pad('Remaining budget', 28).$listenerStatus['Budget']['RemainingBudget'].' of '.$listenerStatus['Budget']['TotalBudget'].$Lol); } }

  // / The application's own sections, what it converts among them, end the report.
  $failureCount = $failureCount + printReportSections($reportSections['SectionsAfterResources']);
  // / Only say what a failure means when there is one.
  if ($failureCount > 0) print($Lol.$failureCount.' check(s) failed. See Documentation/ERROR_DESCRIPTIONS.txt.'.$Lol);
  // / The updater in every release from v3.9.9 to v4.0.0 accepts a new installation only when its -v prints the words Core version.
  // / This line is what lets an installation of those releases update to this one with -u.
  print($Lol.'Core version '.$applicationVersion.' reported the above.'.$Lol);
  print($Lol);
  $VersionInfoDisplayed = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $configIsRead, $configSections, $repeatedSetting, $pageCoreIsPinned, $pageCoreIsLoaded, $storageIsOffered, $storageCoreIsLoaded, $appsAreOffered, $appCoreIsLoaded, $engineManifestVersion, $acceptedEngineManifest, $reportFunction, $applicationVersion, $apacheConfigName, $reportSections, $listenerIsAsked, $secretRows, $secretRow, $secretGroupWasFound, $manifestEntry, $serviceEntry, $servicePath, $choiceIsPresent, $choiceVersion, $choiceStatus, $choiceOutput, $choicePath, $choiceOrigin, $sandboxLauncher, $treeIsServed, $pipelineKindCounts, $pipelineKindLabels, $pipelineKind, $pipelineKindCount, $pipelineRecord, $pipelineIsOffered, $pipelineName, $unmetRequirements, $lackingApprovals, $approvalRecordWasRead, $offerReasons, $manifestVersion, $disabledFeatures, $disabledFeature, $misplacedRoots, $procFlags, $ownProc, $hostedStatus, $hostedDetail, $setupVersion, $hostedWritten, $hostedRemoved, $setupIsAvailable, $scriptIsValid, $scriptStatus, $scriptDisplayStatus, $scriptDetail, $bwrapBinary, $listenerStatus, $listenerIsRunning, $socketMode, $componentChecks, $componentPair, $componentName, $failureCount, $maintainHtaccess, $apacheConfigIsInstalled, $dataIsProtected, $exposureStatus, $exposureDetail, $requiredProfiles, $refusalNumbers, $refusedText, $launcherMakesUserNamespace, $identityIsOwn, $identityFlags, $identityReason, $eventCoreState, $eventCoreVersion, $eventCoreNotice, $acceptedEnvironmentCore, $environmentPinned, $environmentFound, $gateReports, $gateReport);
  return $VersionInfoDisplayed; }
// / -----------------------------------------------------------------------------------
// / A function to check that this host can actually do the work, without changing it.
// / Accepts no arguments.
// / Returns a readiness boolean & an array of findings, in that order.
// / This never repairs anything. Repair needs root & the listener does not have it, so a
// / validator that tried would fail confusingly on every pass. It reports, & -fp fixes.
// / Readiness is FALSE only for a condition that stops conversions outright. A policy that
// / has drifted is reported & does not fail the check, because conversions still run.
function validateOperatingEnvironment() {
  // / Set variables.
  global $EngineEnvironmentProvider, $EnginePolicyChecks, $InstLoc, $ApplicationLoc, $RequiredSetupCoreVersion, $DirSep, $CurrentUser, $ApacheUser, $EnableMemoryProtection;
  $EnvironmentIsReady = TRUE;
  $EnvironmentFindings = array();
  $sandboxIsRequired = $providerIsReady = $scriptIsValid = $locationIsProtected = $setupIsAvailable = FALSE;
  $environmentProvider = $scriptStatus = $scriptDisplayStatus = $scriptDetail = $servedPath = $exposureStatus = $exposureDetail = $hostedStatus = $hostedDetail = $setupVersion = $hostedLocation = $documentRoot = '';
  $providerFindings = $providerFinding = $misplacedRoots = $kernelFindings = $kernelFinding = array();
  $hostedWritten = $hostedRemoved = 0;
  $kernelIsReady = $policyIsValid = $bwrapBinary = $procIsShared = FALSE;
  $policyStatus = $sandboxLauncher = $scratchMode = $policyName = $policyFunction = $policyLabel = $procFlags = $ownProc = '';
  $policyRecord = $requiredProfiles = array();
  // / The sandbox is the one thing a conversion cannot proceed without when it is required.
  // / sandboxIsRequired() is the rule sandboxCommand() follows, so this finding says what a conversion meets.
  $sandboxIsRequired = sandboxIsRequired();
  // / The Engine checks what the ENGINE provides & nothing else.
  // / Bubblewrap is one of the things here that belong to it, because sandboxCommand is what
  // / builds the namespace & this is that namespace being proved.
  // / The launcher says how, so a host that keeps its namespace restriction can see that it does.
  // / A sandbox that shares the /proc here is said to, from v5.2.1, & one that cannot be built is answered by what puts that right.
  list ($bwrapBinary, $sandboxLauncher, , , $scratchMode, $procFlags) = verifySandboxLauncher();
  list ($ownProc) = sandboxProcFlags();
  $procIsShared = ($procFlags !== $ownProc);
  // / An administrator who is neither root nor the web server's account cannot run this application's
  // / own copy of bubblewrap, so a sandbox it cannot build says nothing of the one conversions get.
  if ($bwrapBinary === FALSE && !sandboxCopyIsJudgedHere() && namespaceRestriction() === '1' && sandboxBinaryIsNeeded()) $EnvironmentFindings[] = array('Check' => 'Sandbox', 'Status' => 'n/a', 'Detail' => 'Only root & group '.$ApacheUser.' may run '.engineApplicationName().'\'s own bubblewrap. Run -v as root.');
  else if ($bwrapBinary === FALSE) {
    $requiredProfiles = sandboxRequiredProfiles();
    $EnvironmentFindings[] = array('Check' => 'Sandbox', 'Status' => 'FAILED', 'Detail' => 'Bubblewrap cannot build a namespace.'.($sandboxIsRequired ? ' Everything that runs a tool will be refused.' : ' Tools will run unprotected'.(count($requiredProfiles) > 0 ? ', except those of the '.implode(', ', $requiredProfiles).' sandbox profiles, which will be refused' : '').'. '.describeSandboxCost()).' '.describeSandboxFix());
    if ($sandboxIsRequired) $EnvironmentIsReady = FALSE; }
  else $EnvironmentFindings[] = array('Check' => 'Sandbox', 'Status' => 'ok', 'Detail' => 'Bubblewrap can build a namespace'.($bwrapBinary === privateBwrapPath() ? ', through '.privateBwrapPath().' & AppArmor profile '.sandboxApparmorProfileName().'.' : '.').(strpos((string)$sandboxLauncher, '--disable-userns') !== FALSE ? ' A sandbox cannot make a user namespace.' : ' A sandbox can make user namespaces. '.($procIsShared ? 'Bubblewrap cannot stop that while /proc/sys is read only.' : 'Bubblewrap 0.8 or later stops that.')).($procIsShared ? ' It shares the /proc here, read only, because it may mount none of its own.' : '').($scratchMode === '' ? ' Its scratch folders cannot be given a size. Bubblewrap 0.7.0 or later can.' : ''));
  // / The bootstrap script is another. The Engine pins it exactly, & one left by another
  // / release hands arguments to a core that may no longer accept them. It is reported here so
  // / -v, the listener & the Environment Manager all see it, & -fp changes it as root. It never
  // / stops a conversion, so it never makes the environment unready.
  list ($scriptIsValid, $scriptStatus) = verifyBootstrapScript();
  list ($scriptDisplayStatus, $scriptDetail) = describeBootstrapStatus($scriptStatus);
  $EnvironmentFindings[] = array('Check' => 'Bootstrap script', 'Status' => $scriptDisplayStatus, 'Detail' => $scriptDetail);
  // / What every sandbox needs from the host is the Engine's, & is reported first among the findings.
  // / A kernel that refuses every namespace stops every conversion, so it makes the environment unready.
  // / A drifted AppArmor profile is reported.
  list ($kernelIsReady, $kernelFindings) = verifySandboxKernel(FALSE);
  foreach ($kernelFindings as $kernelFinding) $EnvironmentFindings[] = $kernelFinding;
  if (!$kernelIsReady) $EnvironmentIsReady = FALSE;
  list ($policyIsValid, $policyStatus) = verifySandboxPolicy(FALSE);
  $EnvironmentFindings[] = array('Check' => 'Sandbox AppArmor', 'Status' => policyDisplayStatus($policyStatus), 'Detail' => describePolicyStatus('Sandbox AppArmor', $policyStatus));
  // / The policies the application keeps on the host follow the sandbox profile, each checked by the function its contract names in $EnginePolicyChecks.
  // / Each is validated & never repaired here. A drifted policy is reported & does not fail readiness, because conversions still run.
  // / The status word is reported as it is, rather than flattened to ok, & the sentence beside it says whether anything needs doing.
  // / The policies a tool's own conversions carry are the application's, so no other application is asked about ImageMagick.
  if (isset($EnginePolicyChecks) && is_array($EnginePolicyChecks)) foreach ($EnginePolicyChecks as $policyName => $policyRecord) {
    $policyFunction = (is_array($policyRecord) && isset($policyRecord['Check'])) ? trim((string)$policyRecord['Check']) : '';
    $policyLabel = (is_array($policyRecord) && isset($policyRecord['Finding']) && trim((string)$policyRecord['Finding']) !== '') ? trim((string)$policyRecord['Finding']) : (string)$policyName;
    if ($policyFunction !== '' && function_exists($policyFunction)) {
      list ($policyIsValid, $policyStatus) = $policyFunction(FALSE);
      $EnvironmentFindings[] = array('Check' => $policyLabel, 'Status' => policyDisplayStatus($policyStatus), 'Detail' => describePolicyStatus((string)$policyName, $policyStatus)); }
    else $EnvironmentFindings[] = array('Check' => $policyLabel, 'Status' => 'UNKNOWN', 'Detail' => 'The check '.($policyFunction === '' ? 'for this policy' : $policyFunction).' is declared & not defined.'); }
  // / Whatever else the application keeps on this host is the application's to check, through the provider it names.
  // / A provider returns a readiness boolean & a list of findings, the shape this function returns, & the two lists are joined.
  // / An installation that declares none gets the Engine's own checks & nothing else, which is correct rather than degraded.
  $environmentProvider = (isset($EngineEnvironmentProvider) && is_string($EngineEnvironmentProvider)) ? trim($EngineEnvironmentProvider) : '';
  if ($environmentProvider !== '' && function_exists($environmentProvider)) {
    list ($providerIsReady, $providerFindings) = $environmentProvider();
    if (is_array($providerFindings)) foreach ($providerFindings as $providerFinding) $EnvironmentFindings[] = $providerFinding;
    if ($providerIsReady === FALSE) $EnvironmentIsReady = FALSE; }
  else if ($environmentProvider !== '') warningEntry('An environment provider named '.$environmentProvider.' was declared & is not defined. Only the Engine checks ran.');
  // / What the web server serves.
  // / Each served location is asked whether it hands its files over inert.
  // / The data location must sit outside the document root, & the hosted location is compared with the installation.
  // / An application without a hosted location serves nothing, so it is asked none of this.
  // / A served location such an application declares is named as misplaced.
  // / These come after the application's own findings.
  // / None of these stops a conversion, so none makes the environment unready, & each is reported loudly.
  // / The hosted location & the document root are the application's, read through the map as HostedLocation & DocumentRoot.
  $hostedLocation = (string)applicationSetting('HostedLocation', '');
  $documentRoot = (string)applicationSetting('DocumentRoot', '');
  foreach (servedLocations() as $servedPath) {
    list ($locationIsProtected, $exposureStatus, $exposureDetail) = verifyServedExposure($servedPath);
    $EnvironmentFindings[] = array('Check' => basename($servedPath).' exposure', 'Status' => ($exposureStatus === 'protected' ? 'ok' : strtoupper($exposureStatus)), 'Detail' => $exposureDetail); }
  // / A served location anywhere but inside the hosted location is refused, so no rule is written
  // / for it & nothing tests it. That is a mistake in the contract, & it is named here on a line of
  // / its own. It never shares an exposure line's name, because -fp & the listener read a location's
  // / exposure by that name, & a refused location named alike would stand in for the real answer.
  foreach (misplacedServedLocations() as $servedPath) $EnvironmentFindings[] = array('Check' => (basename($servedPath) === '' ? $servedPath : basename($servedPath)).' placement', 'Status' => 'MISPLACED', 'Detail' => $servedPath.' is served & is outside the hosted location'.($hostedLocation === '' ? ', which is not set' : ' '.$hostedLocation).'. No rule is written for it & its exposure is not tested.');
  if ($hostedLocation !== '') {
    // / The data location itself is never served, & is named here when it sits inside the
    // / document root, where its sessions, caches & logs could be fetched.
    $misplacedRoots = misplacedDataRoots();
    if (count($misplacedRoots) === 0) $EnvironmentFindings[] = array('Check' => 'Data location', 'Status' => 'ok', 'Detail' => 'Outside the document root.');
    else $EnvironmentFindings[] = array('Check' => 'Data location', 'Status' => 'MISPLACED', 'Detail' => implode(' & ', $misplacedRoots).' '.(count($misplacedRoots) === 1 ? 'is' : 'are').' inside the document root '.$documentRoot.', so sessions, caches & logs could be fetched. Move '.(count($misplacedRoots) === 1 ? 'it' : 'them').' outside it.');
    // / The application runs from Application in the data location, & the web server serves only the hosted location.
    // / The hosted location holds the loader. Both are reported & neither is repaired here.
    // / An application still running from inside the web root is NOT MOVED, & -fp moves it.
    // / A copy running from anywhere else is NOT INSTALLED, a release unpacked to be installed, which -fp installs as it ends.
    if ((string)@realpath($InstLoc) !== (string)@realpath($ApplicationLoc)) {
      if (pathHoldsPath($hostedLocation, $InstLoc) or ($documentRoot !== '' && pathHoldsPath($documentRoot, $InstLoc))) $EnvironmentFindings[] = array('Check' => 'Hosted location', 'Status' => 'NOT MOVED', 'Detail' => 'The application runs from '.$InstLoc.', which the web server serves. Run -fp as root to install it into '.$ApplicationLoc.'.');
      else $EnvironmentFindings[] = array('Check' => 'Hosted location', 'Status' => 'NOT INSTALLED', 'Detail' => 'The application runs from '.$InstLoc.', which is not the installed copy. Run -fp as root to install it into '.$ApplicationLoc.'.'); }
    else {
      list ($setupIsAvailable, $setupVersion) = verifyCoreComponent('Setup Core', 'Engine'.$DirSep.'Cores'.$DirSep.'setupCore.php', 'SetupCoreVersion', $RequiredSetupCoreVersion);
      if ($setupIsAvailable && function_exists('publishHostedLocation')) list ($hostedStatus, $hostedDetail, $hostedWritten, $hostedRemoved) = publishHostedLocation($hostedLocation, $InstLoc, FALSE);
      else {
        $hostedStatus = 'UNKNOWN';
        $hostedDetail = 'The Setup Core is unavailable.'; }
      $EnvironmentFindings[] = array('Check' => 'Hosted location', 'Status' => $hostedStatus, 'Detail' => $hostedDetail); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $procFlags, $ownProc, $procIsShared, $kernelFindings, $kernelFinding, $kernelIsReady, $policyIsValid, $policyStatus, $policyName, $policyFunction, $policyLabel, $policyRecord, $requiredProfiles, $bwrapBinary, $sandboxLauncher, $sandboxIsRequired, $environmentProvider, $providerIsReady, $providerFindings, $providerFinding, $scriptIsValid, $scriptStatus, $scriptDisplayStatus, $scriptDetail, $locationIsProtected, $setupIsAvailable, $servedPath, $exposureStatus, $exposureDetail, $hostedStatus, $hostedDetail, $setupVersion, $misplacedRoots, $hostedWritten, $hostedRemoved, $hostedLocation, $documentRoot, $scratchMode);
  return array($EnvironmentIsReady, $EnvironmentFindings); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the bootstrap script.
// / Accepts nothing. Returns its absolute path, whether or not anything is there.
// / The script is the Engine's & ships in the application's Documentation/Build folder, named
// / for the application, so HRConvert2's is hrconvert2-setup.sh. There is no search & no
// / fallback, because a check that guessed which file to judge would one day judge another.
function bootstrapScriptPath() {
  // / Set variables.
  global $InstLoc, $EnableMemoryProtection;
  $ScriptPath = '';
  $ScriptPath = rtrim((string)$InstLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Documentation'.DIRECTORY_SEPARATOR.'Build'.DIRECTORY_SEPARATOR.engineApplicationSlug().'-setup.sh';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ScriptPath is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $ScriptPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to validate the bootstrap script without changing it.
// / Accepts nothing. Returns a validity boolean & a status word, in that order.
// / The status is one of these.
// /   absent       No script is installed. It is a convenience, so that is not a fault.
// /   ok           It matches this core & is enabled.
// /   disabled     It does not match & is already disabled, which is the safe state.
// /   mismatched   It does not match & would still run. -fp disables it.
// /   stale        It matches again & is still disabled. -fp enables it.
// /   unmarked     It does not match & carries no DisabledByCore line to set.
// /   unreadable   It could not be read.
// / A script that reports no parseable version is judged as not matching, because an unknown
// / build cannot be cleared.
// / It never writes. repairBootstrapScript() writes the script, as root, from -fp.
// / It is the Engine's, so -v, -fp & the Environment Manager can all ask it.
function verifyBootstrapScript() {
  // / Set variables.
  global $RequiredConfigScript, $Verbose, $EnableMemoryProtection;
  $ScriptIsValid = FALSE;
  $ScriptStatus = 'absent';
  $scriptPath = $scriptContents = $readNotice = $detectedVersion = $cleanDetected = $cleanRequired = '';
  $versionMatches = array();
  $scriptWasRead = $scriptIsDisabled = $scriptIsMarked = $scriptMatches = FALSE;
  $scriptPath = bootstrapScriptPath();
  clearstatcache(TRUE, $scriptPath);
  if (!file_exists($scriptPath) && !is_link($scriptPath)) {
    $ScriptIsValid = TRUE;
    $ScriptStatus = 'absent'; }
  else {
    // / Read through the kernel, which follows no link & cannot be held by a FIFO.
    list ($scriptWasRead, $scriptContents, $readNotice) = readFileWithoutFollowing($scriptPath, 1048576);
    if (!$scriptWasRead or $scriptContents === '') $ScriptStatus = 'unreadable';
    else {
      if (preg_match('/^SCRIPT_VERSION="([^"]+)"/m', $scriptContents, $versionMatches)) $detectedVersion = $versionMatches[1];
      $scriptIsDisabled = (preg_match('/^DisabledByCore="TRUE"/m', $scriptContents) === 1);
      $scriptIsMarked = (preg_match('/^DisabledByCore="(TRUE|FALSE)"/m', $scriptContents) === 1);
      $cleanDetected = ltrim(trim($detectedVersion), 'vV');
      $cleanRequired = ltrim(trim((string)$RequiredConfigScript), 'vV');
      $scriptMatches = ($cleanDetected !== '' && $cleanDetected === $cleanRequired);
      if ($scriptMatches && !$scriptIsDisabled) {
        $ScriptIsValid = TRUE;
        $ScriptStatus = 'ok'; }
      else if ($scriptMatches) $ScriptStatus = 'stale';
      else if ($scriptIsDisabled) {
        $ScriptIsValid = TRUE;
        $ScriptStatus = 'disabled'; }
      else if (!$scriptIsMarked) $ScriptStatus = 'unmarked';
      else $ScriptStatus = 'mismatched'; } }
  if ($Verbose) logEntry('Bootstrap Script: '.$scriptPath.', Reports: '.($detectedVersion === '' ? 'none' : $detectedVersion).', Status: '.$ScriptStatus.'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scriptPath, $scriptContents, $readNotice, $detectedVersion, $cleanDetected, $cleanRequired, $versionMatches, $scriptWasRead, $scriptIsDisabled, $scriptIsMarked, $scriptMatches);
  return array($ScriptIsValid, $ScriptStatus); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to disable a bootstrap script that does not match this core, & to enable one
// / that matches again.
// / Accepts nothing. Returns a validity boolean & a status word, in that order.
// / The status is any word verifyBootstrapScript() returns, 'repaired' when a matching script was
// / enabled again, or 'failed' when a change could not be made.
// / Only root changes it, because the installation is root's, & -fp calls this only once root may
// / run the installation, so no other account can replace the folder holding it. The kernel
// / reads it & writes a new copy renamed into place, so nothing planted at the name is followed.
// / The DisabledByCore line is the only thing changed. The script is never deleted & is not
// / otherwise altered, so an operator can read exactly what was disabled & reinstall the match.
function repairBootstrapScript() {
  // / Set variables.
  global $RunningAsRoot, $EnableMemoryProtection;
  $ScriptIsValid = FALSE;
  $ScriptStatus = 'absent';
  $scriptPath = $scriptContents = $readNotice = $writeNotice = $detectedVersion = '';
  $updatedContents = NULL;
  $versionMatches = array();
  $scriptWasRead = $scriptWasWritten = FALSE;
  list ($ScriptIsValid, $ScriptStatus) = verifyBootstrapScript();
  if (($ScriptStatus === 'mismatched' or $ScriptStatus === 'stale') && !$RunningAsRoot) warningEntry('Only root may change the bootstrap script, because the installation is root\'s. Nothing was changed.');
  else if ($ScriptStatus === 'mismatched' or $ScriptStatus === 'stale') {
    $scriptPath = bootstrapScriptPath();
    list ($scriptWasRead, $scriptContents, $readNotice) = readFileWithoutFollowing($scriptPath, 1048576);
    if ($scriptWasRead && preg_match('/^SCRIPT_VERSION="([^"]+)"/m', $scriptContents, $versionMatches)) $detectedVersion = $versionMatches[1];
    if ($scriptWasRead && $ScriptStatus === 'mismatched') $updatedContents = preg_replace('/^DisabledByCore="FALSE"/m', 'DisabledByCore="TRUE"', $scriptContents, 1);
    else if ($scriptWasRead) $updatedContents = preg_replace('/^DisabledByCore="TRUE"/m', 'DisabledByCore="FALSE"', $scriptContents, 1);
    if (!is_string($updatedContents) or $updatedContents === $scriptContents) {
      $ScriptStatus = 'failed';
      warningEntry('The bootstrap script could not be read back to change it. '.$readNotice); }
    else {
      list ($scriptWasWritten, $writeNotice) = writeFileWithoutFollowing($scriptPath, $updatedContents, 0644);
      if (!$scriptWasWritten) {
        $ScriptStatus = 'failed';
        warningEntry('The bootstrap script reports '.($detectedVersion === '' ? 'no version' : $detectedVersion).' & could not be changed. '.$writeNotice.' Remove it by hand.'); }
      else if ($ScriptStatus === 'mismatched') {
        $ScriptIsValid = TRUE;
        $ScriptStatus = 'disabled';
        warningEntry('The bootstrap script reports '.($detectedVersion === '' ? 'no version' : $detectedVersion).' & does not match this core. It has been disabled. Reinstall the script from the matching release.'); }
      else {
        $ScriptIsValid = TRUE;
        $ScriptStatus = 'repaired';
        warningEntry('The bootstrap script now matches this core & was enabled again.'); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scriptPath, $scriptContents, $readNotice, $writeNotice, $detectedVersion, $updatedContents, $versionMatches, $scriptWasRead, $scriptWasWritten);
  return array($ScriptIsValid, $ScriptStatus); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe a bootstrap script status for an operator.
// / Accepts the status word. Returns the word to display & a sentence, in that order.
// / A state that needs nothing is lower case & a state that needs attention is upper case, as
// / for every other finding, so findingIsBenign() & the eye agree about which is which.
function describeBootstrapStatus($scriptStatus) {
  // / Set variables.
  global $RequiredConfigScript, $EnableMemoryProtection;
  $DisplayStatus = 'UNKNOWN';
  $StatusDetail = 'This status is not one the Engine knows.';
  $requiredText = '';
  $requiredText = 'This core requires '.ltrim(trim((string)$RequiredConfigScript), 'vV').'.';
  if ($scriptStatus === 'absent') {
    $DisplayStatus = 'ok';
    $StatusDetail = 'Not installed.'; }
  else if ($scriptStatus === 'ok') {
    $DisplayStatus = 'ok';
    $StatusDetail = 'Matches this core.'; }
  else if ($scriptStatus === 'disabled') {
    $DisplayStatus = 'disabled';
    $StatusDetail = 'It does not match this core & refuses to run. '.$requiredText.' Reinstall it from the matching release.'; }
  else if ($scriptStatus === 'repaired') {
    $DisplayStatus = 'repaired';
    $StatusDetail = 'Matches this core again. Enabled.'; }
  else if ($scriptStatus === 'mismatched') {
    $DisplayStatus = 'MISMATCHED';
    $StatusDetail = 'It does not match this core & would still run. '.$requiredText.' Run -fp as root to disable it.'; }
  else if ($scriptStatus === 'stale') {
    $DisplayStatus = 'STILL DISABLED';
    $StatusDetail = 'It matches this core & is still disabled. Run -fp as root to enable it.'; }
  else if ($scriptStatus === 'unmarked') {
    $DisplayStatus = 'UNMARKED';
    $StatusDetail = 'It does not match this core & carries no DisabledByCore line to set. '.$requiredText.' Remove it by hand.'; }
  else if ($scriptStatus === 'unreadable') {
    $DisplayStatus = 'UNREADABLE';
    $StatusDetail = 'It could not be read. Check it by hand.'; }
  else if ($scriptStatus === 'failed') {
    $DisplayStatus = 'FAILED';
    $StatusDetail = 'It could not be changed. Root\'s log says why.'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $requiredText, $scriptStatus);
  return array($DisplayStatus, $StatusDetail); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report the manager subcomponents this Engine accepts.
// / Accepts nothing. Returns an array of file name to required version.
// / A manager is a role a long lived process runs under rather than a file the application
// / loads, & each one lives in Resources/Engine/Managers named for the role it serves.
// / This list is an allowlist rather than a convenience.
// / A file that is not named here is never read, never required & never dispatched to, so
// / a file somebody drops into that directory cannot be executed by being present.
// / Each is pinned EXACTLY, the same way this Engine is pinned by the application & the
// / same way Pipeline Core pins a pipeline.
// / Two files here are not roles. The Authentication Manager is a library of the Authentication Core's, & the looking glass, from v5.1.8, is
// / loaded for --status --watch alone. dispatchManagerRole() keeps its own table of the roles, so the listener starts neither.
// / Raise the Engine version whenever this list changes, because the list moving means the
// / Engine moved.
function getAcceptedManagers() {
  // / Set variables.
  global $EnableMemoryProtection;
  $AcceptedManagers = array();
  $AcceptedManagers = array(
    'coreManager.php' => 'v5.1.7',
    'resourceManager.php' => 'v5.1.8',
    'workerManager.php' => 'v5.1.7',
    'requestManager.php' => 'v5.1.8',
    'authenticationManager.php' => 'v5.1.7',
    'lookingGlass.php' => 'v5.1.8');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AcceptedManagers is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $AcceptedManagers; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report the Engine's own half of the dependency manifest & the version this Engine accepts.
// / Accepts nothing. Returns the file below Resources/Engine, keyed to the version it must report.
// / The Engine's half ships with the Engine & is pinned EXACTLY here, as each manager is, so an Engine laid over another
// / release's half is caught rather than read. The application pins its own half with $RequiredDependsVersion.
// / Raise the Engine version whenever this moves, because the manifest moving means the Engine moved.
function getAcceptedEngineManifest() {
  // / Set variables.
  global $EnableMemoryProtection;
  $AcceptedManifest = array();
  $AcceptedManifest = array(
    'depends.php' => 'v5.1.7');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AcceptedManifest is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $AcceptedManifest; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report the Environment Core & the version this Engine accepts, from v4.3.1.
// / Accepts nothing. Returns the file below Resources/Engine/Cores, keyed to the version it must report.
// / The Environment Core is the Engine's own & is pinned EXACTLY here, as each manager is, because the Engine loads it as it starts
// / & an application should not have to know which files the Engine is made of.
// / Raise the Engine version whenever this moves, because the Environment Core moving means the Engine moved.
function getAcceptedEnvironmentCore() {
  // / Set variables.
  global $EnableMemoryProtection;
  $AcceptedEnvironmentCore = array();
  $AcceptedEnvironmentCore = array(
    'environmentCore.php' => 'v5.2.1');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AcceptedEnvironmentCore is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $AcceptedEnvironmentCore; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load the whole dependency manifest into $DependsManifest, where nothing has loaded it yet.
// / Accepts nothing. Returns whether it is loaded.
// / The manifest is the Dependency Core's to read, with the version checks it makes, so the Dependency Core is loaded here at
// / the version the application pins & asked. What it returns is kept in $DependsManifest for every reader after.
// / Until v4.2.4 three readers each required the application's half themselves, & read no version & no Engine half.
// / A manifest that could not be loaded is not asked for again in the same process, because a report reads it once for each
// / tool it lists, & the warning saying why was given the first time. The static that remembers it is never purged, because
// / purging a static empties it, & it holds nothing secret.
function loadDependsManifest() {
  // / Set variables.
  global $DependsManifest, $RequiredDependsVersion, $RequiredDependencyCoreVersion, $EnableMemoryProtection;
  static $loadWasRefused = FALSE;
  $ManifestIsLoaded = $dependencyCoreIsLoaded = $manifestIsAvailable = FALSE;
  $dependencyCoreVersion = $detectedDependsVersion = '';
  $manifestEntries = array();
  if (isset($DependsManifest) && is_array($DependsManifest)) $ManifestIsLoaded = TRUE;
  else if (!$loadWasRefused) {
    if (!function_exists('verifyDependsManifest')) list ($dependencyCoreIsLoaded, $dependencyCoreVersion) = verifyCoreComponent('Dependency Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'dependencyCore.php', 'DependencyCoreVersion', (string)$RequiredDependencyCoreVersion);
    if (function_exists('verifyDependsManifest')) list ($manifestIsAvailable, $manifestEntries, $detectedDependsVersion) = verifyDependsManifest((string)$RequiredDependsVersion);
    if ($manifestIsAvailable) {
      $DependsManifest = $manifestEntries;
      $ManifestIsLoaded = TRUE; }
    else $loadWasRefused = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $dependencyCoreIsLoaded, $manifestIsAvailable, $dependencyCoreVersion, $detectedDependsVersion, $manifestEntries);
  return $ManifestIsLoaded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report the managers this Engine runs as root, & only as root.
// / Accepts nothing. Returns an array of file name to required version.
// / A root manager is pinned exactly like the others & kept off getAcceptedManagers() on
// / purpose. That list is what the listener dispatches from, & a root role the listener could
// / reach is exactly what the Environment Manager's design refuses to have. Nothing but
// / loadEngineRootManager() reads this list, & only a root command calls that.
// / Raise the Engine version whenever this list changes, for the reason given above.
function getAcceptedRootManagers() {
  // / Set variables.
  global $EnableMemoryProtection;
  $AcceptedRootManagers = array();
  $AcceptedRootManagers = array(
    'environmentManager.php' => 'v4.2.4');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AcceptedRootManagers is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $AcceptedRootManagers; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to verify & load one manager subcomponent.
// / Accepts the file name. Returns an availability boolean & the detected version.
// / A manager is judged before it is loaded, never after, because a manager built for
// / another Engine may accept an argument this one has dropped.
// / A manager that is absent or mismatched is a warning rather than a halt. What is lost
// / is the role that manager serves & the loss is named rather than guessed at.
// / The path uses DIRECTORY_SEPARATOR rather than $DirSep, because a web request asks for the Authentication Manager before verifyGlobals sets $DirSep.
function loadEngineManager($managerFileName) {
  // / Set variables.
  global $InstLoc, $CoreLoaded, $EnableMemoryProtection;
  $ManagerIsAvailable = FALSE;
  $ManagerVersion = '';
  $acceptedManagers = array();
  $managerPath = $requiredVersion = '';
  $acceptedManagers = getAcceptedManagers();
  if (!isset($acceptedManagers[(string)$managerFileName])) warningEntry('The manager subcomponent '.$managerFileName.' is not one this Engine accepts. It was not loaded.');
  else {
    $requiredVersion = ltrim((string)$acceptedManagers[(string)$managerFileName], 'vV');
    $managerPath = rtrim((string)$InstLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'Engine'.DIRECTORY_SEPARATOR.'Managers'.DIRECTORY_SEPARATOR.(string)$managerFileName;
    // / readComponentVersion is a kernel service & reads the version without executing the
    // / file, which is the whole reason a mismatched manager can be refused safely.
    $ManagerVersion = readComponentVersion('Engine'.DIRECTORY_SEPARATOR.'Managers'.DIRECTORY_SEPARATOR.(string)$managerFileName, 'ManagerVersion');
    if (!file_exists($managerPath)) warningEntry('The manager subcomponent '.$managerFileName.' is not installed. The role it serves is unavailable.');
    else if ($ManagerVersion === '') warningEntry('The manager subcomponent '.$managerFileName.' reports no version. An unknown build cannot be cleared & it was not loaded.');
    else if (ltrim((string)$ManagerVersion, 'vV') !== $requiredVersion) warningEntry('The manager subcomponent '.$managerFileName.' reports '.$ManagerVersion.' & this Engine requires '.$requiredVersion.'. It was not loaded.');
    else {
      require_once ($managerPath);
      $ManagerIsAvailable = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $acceptedManagers, $managerPath, $requiredVersion, $managerFileName);
  return array($ManagerIsAvailable, $ManagerVersion); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to verify & load one manager this Engine runs as root.
// / Accepts the file name. Returns an availability boolean & the detected version.
// / It judges a manager the way loadEngineManager() does, before it is loaded, against
// / getAcceptedRootManagers() rather than the list the listener dispatches from.
// / $CoreLoaded is declared global, because the manager is required inside this function & its guard reads $CoreLoaded at file scope.
function loadEngineRootManager($managerFileName) {
  // / Set variables.
  global $InstLoc, $DirSep, $CoreLoaded, $RunningAsRoot, $EnableMemoryProtection;
  $ManagerIsAvailable = FALSE;
  $ManagerVersion = '';
  $acceptedManagers = array();
  $managerPath = $requiredVersion = '';
  $acceptedManagers = getAcceptedRootManagers();
  if (!$RunningAsRoot) warningEntry('The root manager '.$managerFileName.' was asked for by an account other than root. It was not loaded.');
  else if (!isset($acceptedManagers[(string)$managerFileName])) warningEntry('The root manager '.$managerFileName.' is not one this Engine accepts. It was not loaded.');
  else {
    $requiredVersion = ltrim((string)$acceptedManagers[(string)$managerFileName], 'vV');
    $managerPath = rtrim((string)$InstLoc, $DirSep).$DirSep.'Resources'.$DirSep.'Engine'.$DirSep.'Managers'.$DirSep.(string)$managerFileName;
    // / The version is read without executing the file, so a mismatched one is refused unrun.
    $ManagerVersion = readComponentVersion('Engine'.$DirSep.'Managers'.$DirSep.(string)$managerFileName, 'ManagerVersion');
    if (!file_exists($managerPath)) warningEntry('The root manager '.$managerFileName.' is not installed. It cannot run.');
    else if ($ManagerVersion === '') warningEntry('The root manager '.$managerFileName.' reports no version. An unknown build cannot be cleared & it was not loaded.');
    else if (ltrim((string)$ManagerVersion, 'vV') !== $requiredVersion) warningEntry('The root manager '.$managerFileName.' reports '.$ManagerVersion.' & this Engine requires '.$requiredVersion.'. It was not loaded.');
    else {
      require_once ($managerPath);
      $ManagerIsAvailable = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $acceptedManagers, $managerPath, $requiredVersion, $managerFileName);
  return array($ManagerIsAvailable, $ManagerVersion); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Filesystem helpers the data location functions depend on.
// / None of these know what the files they are looking at are for.
// / They sit beside cleanDataLocation(), which depends on them.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to return the file time of a specified file.
// / Only returns a value if the specified file exists.
// / Returns FALSE when the path cannot be read.
function fileTime($filePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $Stat = FALSE;
  if (file_exists($filePath)) $Stat = @filemtime($filePath);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $filePath);
  return $Stat; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to determine whether a folder holds nothing but protected file objects.
// / A hosted session directory always contains an index.html file for document root protection.
// / This overlooks the required files and only looks to see if any user requested files remain.
// / A folder that is gone, or that cannot be read, is not known to be empty, so it is not said to be, from HRConvert2 v4.5.1. Another sweep may take one
// / away between the two questions asked of it here, & until then that ended the request that asked. Purple_Team NCR-0095.
function isDirEmptyOfUserFiles($path) {
  // / Set variables.
  // / Every filesystem lists these two & neither is ever a file somebody uploaded.
  // / This was a global named for the application. It is a local here, because a directory
  // / listing means the same thing to every application there has ever been.
  global $EnableMemoryProtection;
  $defaultApps = array('.', '..');
  $DirIsEmptyOfUserFiles = FALSE;
  $remaining = FALSE;
  if (is_dir($path)) $remaining = @scandir($path);
  // / Discard every protected file object. Whatever is left belongs to a user.
  if (is_array($remaining)) $DirIsEmptyOfUserFiles = (count(array_diff($remaining, $defaultApps)) === 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $defaultApps, $remaining, $path);
  return $DirIsEmptyOfUserFiles; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to remove a session directory, or a day's, once nothing remains in it.
// / Accepts its path. Returns TRUE where it was empty & is gone.
// / A folder that holds something cannot be removed, so what another request puts in it after it was found to be empty is kept, from HRConvert2 v4.5.1. Until
// / then the folder was read once more & each file in it was removed, & another sweep that took the folder in between ended the request. Purple_Team NCR-0095.
function removeEmptiedSessionDir($sessionPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SessionDirRemoved = FALSE;
  if (isDirEmptyOfUserFiles($sessionPath)) {
    @rmdir($sessionPath);
    clearstatcache(TRUE, $sessionPath);
    $SessionDirRemoved = !is_dir($sessionPath); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sessionPath);
  return $SessionDirRemoved; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to test if a folder is empty.
// / Returns TRUE only when the folder exists & holds nothing at all.
// / Returns FALSE when the folder holds anything, when it cannot be read, or when the path is not a folder.
// / Every directory contains a . and a .. entry, so both are discarded before testing.
function is_dir_empty($dir) {
  // / Set variables.
  global $EnableMemoryProtection;
  $Check = TRUE;
  $listing = $contents = array();
  // / Make sure the selected directory is actually a directory.
  if (is_dir($dir)) {
    // / Gather the contents of the directory, discarding the two entries every directory has.
    // / A folder that cannot be read is not known to be empty. scandir() returns FALSE for one,
    // / & handing FALSE to array_diff() is a fatal error in PHP 8.
    $listing = @scandir($dir);
    if (!is_array($listing)) $Check = FALSE;
    else $contents = array_diff($listing, array('.', '..'));
    // / Anything left over means the directory holds something.
    if (!empty($contents)) $Check = FALSE; }
  // / A path that is not a directory at all must never be reported as an empty one.
  else $Check = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $dir, $listing, $contents);
  return $Check; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to clean a selection of files.
// / Recursively deletes files, & is dangerous enough to handle with care.
// / It refuses anything outside a root the caller named.
// / Both sides of the comparison pass through realpath() first, so a path containing .. cannot walk out of an approved root.
// / A wrong variable handed to it therefore does nothing & returns FALSE.
// / The second argument is the list of roots this caller may clean under, so the cleaner knows no application's directories.
// / The path a caller hands over is sanitized here, once, & cleanFolderTree() does the walk.
function cleanFiles($path, $allowedRoots) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CleanSuccess = $variableIsSanitized = FALSE;
  list ($path, $variableIsSanitized) = sanitize($path, FALSE);
  if ($variableIsSanitized) $CleanSuccess = cleanFolderTree($path, $allowedRoots);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $variableIsSanitized, $path, $allowedRoots);
  return $CleanSuccess; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to empty & remove a folder, & every folder inside it, within the roots a caller named.
// / Accepts the folder & the roots it may clean under, in that order. Returns TRUE when nothing is left of the folder.
// / It is cleanFiles() without the sanitizing. cleanFiles() calls it once with the path it was handed,
// / & it calls itself for every folder it finds, by the name that folder actually has.
// / A name a folder listing returns is the folder's own, & sanitizing it would name a different folder or none.
// / Every folder is still resolved & held to the roots, so a name cannot lead anywhere the roots do not.
function cleanFolderTree($path, $allowedRoots) {
  // / Set variables.
  // / Every filesystem lists these two & neither is ever a file somebody uploaded.
  global $DirSep, $EnableMemoryProtection;
  $defaultApps = array('.', '..');
  $CleanSuccess = $pathCheck = $pathIsContained = FALSE;
  $loopCheck = TRUE;
  // / $allowedRoots is a PARAMETER & is not initialized here. Listing it beside the locals
  // / emptied the caller's authorization before a single root was read, so nothing was ever
  // / contained & nothing was ever cleaned. The directory then failed its emptiness check &
  // / the caller reported a failure on work that had succeeded.
  $dirListing = $dirContents = array();
  $dirEntry = $childPath = $realPath = $realRoot = $allowedRoot = '';
  // / Assemble every location this function is permitted to operate inside.
  // / The caller's list already holds every maintenance location it needs cleaned.
  // / Resolve the supplied path to its true location before any comparison is made.
  // / realpath() returns FALSE for anything that does not exist, which fails the check below.
  $realPath = realpath($path);
  // / Confirm the resolved path sits inside an approved root & is not the root itself.
  // / The trailing separator on the root is required. Without it a sibling directory named
  // / like a sibling directory would match a root as a prefix & be accepted.
  if ($realPath !== FALSE) {
    foreach ($allowedRoots as $allowedRoot) {
      if (empty($allowedRoot)) continue;
      $realRoot = realpath($allowedRoot);
      // / A path is contained by a root it is EQUAL to as well as one it sits beneath.
      // / Requiring a separator meant a caller authorizing exactly the directory it wanted
      // / cleaned was refused, which is the most obvious way to call this function.
      if ($realRoot !== FALSE && ($realPath === $realRoot or strpos($realPath, $realRoot.$DirSep) === 0)) {
        $pathIsContained = TRUE;
        break; } } }
  // / Make sure the selected directory is contained & actually a directory.
  if ($pathIsContained && is_dir($path)) {
    // / Iterate through each file object in the directory.
    // / A folder that cannot be read is a failure rather than a fault. scandir() returns FALSE for one,
    // / & handing FALSE to array_diff() is a fatal error in PHP 8, which would end the listener's sweep along with it.
    $dirListing = @scandir($path);
    if (!is_array($dirListing)) $loopCheck = FALSE;
    else $dirContents = array_diff($dirListing, array('..', '.'));
    foreach ($dirContents as $dirEntry) {
      // / Build the full path to this child ONCE. Every check below refers to the CHILD,
      // / never to the parent. Testing the parent here would choose the wrong branch.
      $childPath = $path.$DirSep.$dirEntry;
      // / Protected file objects are never touched at any depth.
      if (in_array(basename($childPath), $defaultApps)) continue;
      // / A link of any kind is removed without being followed, & this test comes first because
      // / is_file() & is_dir() both follow a link. A link to a directory would otherwise be
      // / recursed into & walk this cleaner out of the approved tree, & a dangling link is
      // / neither a file nor a directory, so it would be skipped & then block the parent rmdir.
      if (is_link($childPath)) @unlink($childPath);
      // / If the selected file object is a file, delete it.
      elseif (is_file($childPath)) @unlink($childPath);
      // / If the selected file object is an empty directory, remove it outright.
      elseif (is_dir($childPath) && is_dir_empty($childPath)) @rmdir($childPath);
      // / If the selected file object is a directory with contents, recurse into it.
      // / A failure anywhere below must propagate up, so $loopCheck is never reset to TRUE here.
      elseif (is_dir($childPath)) {
        if (!cleanFolderTree($childPath, $allowedRoots)) $loopCheck = FALSE; }
      // / A file object that is neither a link, a file nor a directory is a FIFO, a socket or a
      // / device node. It is removed rather than skipped, so no such object can survive the sweep
      // / & leave the parent directory un-removable.
      else @unlink($childPath); }
    // / Once all file objects in the selected directory have been deleted, attempt to delete the selected directory.
    // / The containment check above already prevents reaching any approved root, but this
    // / explicit comparison is retained so the intent survives any future change to that check.
    if (!in_array($path, $allowedRoots, TRUE)) @rmdir($path); }
  // / Check if the function was successful. Note that approved root locations are never deleted.
  $pathCheck = is_dir($path);
  if ($pathCheck && is_dir_empty($path)) $CleanSuccess = TRUE;
  if (!$pathCheck) $CleanSuccess = TRUE;
  // / A failure in any recursive call invalidates the whole operation regardless of what is left here.
  if (!$loopCheck) $CleanSuccess = FALSE;
  // / An uncontained path is never a success. Nothing was cleaned & nothing should report otherwise.
  if (!$pathIsContained) $CleanSuccess = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $defaultApps, $path, $dirListing, $dirContents, $dirEntry, $childPath, $realPath, $realRoot, $allowedRoot, $allowedRoots, $pathCheck, $pathIsContained, $loopCheck);
  return $CleanSuccess; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Data locations.
// / An application keeps its working files somewhere & may keep them in several places.
// / HRConvert2 calls that a Convert Location & ScanCore would call it a quarantine.
// / The concept is the same & the code below knows nothing about either name.
// / A location carries a Path & a Type. The primary is always first in the pool.
// / A type of roundrobin, leastactive or redundant decides how work is distributed.
// / An unrecognized type becomes redundant, because a typo must never silently start
// / sending user data somewhere unintended.
// / Everything an application knows is passed in rather than read from a global.
// / That is why these functions carry more arguments than they otherwise would, & it is
// / what lets a second application use them without renaming any of its own settings.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to count the sessions currently held in one data location.
// / Accepts the absolute path of the location.
// / Returns the number of session directories across every daily directory it holds.
// / A folder whose name begins with a dot is one the Engine or a pipeline works in beside a session, & is not counted.
// / This is the measure least active selection compares. It is only called when a session
// / is new, because an established session never chooses a location again.
// / A sweep may take a day away as it is counted, & a day that is gone holds no session, from HRConvert2 v4.5.1. Purple_Team NCR-0095.
function countDataLocationSessions($locationPath, $protectedRootDirs) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $SessionCount = 0;
  $dailyDirs = $sessionDirs = array();
  $dailyDir = $dailyPath = '';
  if (is_dir($locationPath)) $dailyDirs = @scandir($locationPath);
  if (is_array($dailyDirs)) foreach (array_diff($dailyDirs, array('..', '.')) as $dailyDir) {
    $dailyPath = $locationPath.$DirSep.$dailyDir;
    // / A protected root directory is not a daily directory & holds no sessions.
    if (in_array($dailyDir, $protectedRootDirs, TRUE) or !is_dir($dailyPath)) continue;
    redeclare($sessionDirs, @scandir($dailyPath));
    if (is_array($sessionDirs)) $SessionCount = $SessionCount + count(preg_grep('/^\./', $sessionDirs, PREG_GREP_INVERT)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $protectedRootDirs, $dailyDirs, $sessionDirs, $dailyDir, $dailyPath, $locationPath);
  return $SessionCount; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to ask the listener which data location this session must use.
// / Accepts the daily hash & the session hash, in that order.
// / Returns an absolute path as a string, ALWAYS.
// / The managers hold the session map, so the answer is the same for every front end that
// / shares this secret. With no listener the configured location is used, which is exactly
// / how a standalone installation has always behaved.
// / A command line invocation never asks. Administrative work operates on the configured
// / location & must not stall waiting on a listener that may not be running.
function requestConvertLoc($dailyHash, $sessionHash) {
  // / Set variables.
  global $ResourceAwarenessActive, $RunningFromCLI, $ManagerSocketTimeout, $DirSep, $Verbose, $EnableMemoryProtection, $PrimaryConvertLoc, $AdditionalConvertLocs, $ProtectedRootDirs, $ConvertLoc;
  $ResolvedConvertLoc = '';
  $requestPayload = $replyPayload = array();
  $messageWasDelivered = FALSE;
  $answerSource = 'config.php';
  // / The fallback is discovery, not the configured location.
  // / resolveConvertLoc reads the pool from disk & returns the location holding this session before it distributes anything.
  // / An unanswered request therefore degrades to the correct answer rather than to a plausible one.
  $ResolvedConvertLoc = rtrim(resolveDataLocation($dailyHash, $sessionHash, $PrimaryConvertLoc, $ConvertLoc, $AdditionalConvertLocs, $ProtectedRootDirs), $DirSep);
  if (!$ResourceAwarenessActive) $answerSource = 'discovery, no listener component';
  else if ($RunningFromCLI) $answerSource = 'discovery, command line context';
  else {
    $requestPayload = array('RequestType' => 'convertloc', 'DailyHash' => (string)$dailyHash, 'SessionHash' => (string)$sessionHash, 'WorkerPid' => getmypid());
    list ($messageWasDelivered, $replyPayload) = sendManagerMessage(buildManagerSocketPath('request-manager'), $requestPayload, 'worker', (int)$ManagerSocketTimeout * 3);
    // / An unanswered request is a listener that is slow or absent, not an instruction to
    // / move this session somewhere else. The configured location is the safe answer.
    // / A location discovered on disk is not a guess. It is where this session's files are.
    if (!$messageWasDelivered) { warningEntry('The Core Manager listener did not answer a data location request. Using '.$ResolvedConvertLoc.', located by searching the configured pool for this session.'); $answerSource = 'discovery, listener silent'; }
    else if (!isset($replyPayload['ConvertLoc']) or !is_string($replyPayload['ConvertLoc']) or trim($replyPayload['ConvertLoc']) === '') { warningEntry('The Core Manager listener returned no usable data location. Using '.$ResolvedConvertLoc.', located by searching the configured pool for this session.'); $answerSource = 'discovery, listener unusable'; }
    else {
      $ResolvedConvertLoc = rtrim(trim($replyPayload['ConvertLoc']), $DirSep);
      $answerSource = 'listener'; } }
  if ($Verbose) logEntry('Data Location: '.$ResolvedConvertLoc.', Source: '.$answerSource.'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ResolvedConvertLoc is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $requestPayload, $replyPayload, $messageWasDelivered, $answerSource, $dailyHash, $sessionHash);
  return $ResolvedConvertLoc; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report whether a path is one of the configured data locations.
// / Accepts the absolute path to test.
// / Returns TRUE only when the path appears in the configured set.
// / A scheduled sweep uses this so it can clean a location this worker is not using, while
// / an arbitrary path is still refused.
function convertLocIsConfigured($candidatePath) {
  // / Set variables.
  global $PrimaryConvertLoc, $ConvertLoc, $AdditionalConvertLocs, $DirSep, $EnableMemoryProtection;
  $PathIsConfigured = FALSE;
  $convertLocPool = $poolEntry = array();
  $cleanCandidate = rtrim(trim((string)$candidatePath), $DirSep);
  $convertLocPool = enumerateDataLocations($PrimaryConvertLoc, $ConvertLoc, $AdditionalConvertLocs);
  if ($cleanCandidate !== '') {
    foreach ($convertLocPool as $poolEntry) { if ($poolEntry['Path'] === $cleanCandidate) $PathIsConfigured = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $convertLocPool, $poolEntry, $cleanCandidate, $candidatePath);
  return $PathIsConfigured; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to enumerate every data location this installation may use.
// / Accepts no arguments.
// / Returns an array of entries, each carrying a Path & a Type, with the primary first.
// / The primary is the data location the application declares, & is always present.
// / An entry that is not an array of a path & a type is skipped & reported.
// / A duplicate path is skipped, because the same location twice would double its share.
function enumerateDataLocations($primaryPath, $activePath, $additionalLocations) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $DataLocationPool = array();
  $additionalEntry = $seenPaths = array();
  $entryPath = $entryType = '';
  // / $primaryPath is a parameter & is deliberately not initialized here, because blanking it would discard the configured primary.
  // / $activePath is $ConvertLoc, which a web request has already reassigned to the pool location the listener handed out.
  // / The caller passes the configured primary & the location this session settled on.
  // / The configured one wins, because the active one would otherwise nominate itself as the primary of a pool it only belongs to.
  if (!is_string($primaryPath) or $primaryPath === '') $primaryPath = (string)$activePath;
  $primaryPath = rtrim($primaryPath, $DirSep);
  $DataLocationPool[] = array('Path' => $primaryPath, 'Type' => 'primary');
  $seenPaths[] = $primaryPath;
  if (is_array($additionalLocations)) {
    foreach ($additionalLocations as $additionalEntry) {
      if (!is_array($additionalEntry) or count($additionalEntry) < 2) warningEntry('An entry in Additional Data Locations is not an array of a path & a type. It was skipped.');
      else {
        $entryPath = rtrim(trim((string)$additionalEntry[0]), $DirSep);
        $entryType = strtolower(trim((string)$additionalEntry[1]));
        // / An unrecognized type becomes a standby rather than joining the distribution.
        // / A typo must not silently start sending user data somewhere unintended.
        if ($entryType !== 'roundrobin' && $entryType !== 'leastactive' && $entryType !== 'redundant') {
          warningEntry('The data location at '.$entryPath.' declares an unrecognized type of '.$entryType.'. It will be treated as redundant.');
          $entryType = 'redundant'; }
        if ($entryPath === '') warningEntry('An entry in Additional Data Locations has an empty path. It was skipped.');
        else if (in_array($entryPath, $seenPaths, TRUE)) warningEntry('The data location at '.$entryPath.' is listed more than once. The duplicate was skipped.');
        else {
          $DataLocationPool[] = array('Path' => $entryPath, 'Type' => $entryType);
          $seenPaths[] = $entryPath; } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $DataLocationPool is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $activePath, $additionalLocations, $additionalEntry, $seenPaths, $entryPath, $entryType, $primaryPath);
  return $DataLocationPool; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide which data location this session will use.
// / Accepts the daily hash & the session hash, in that order.
// / Returns an absolute path as a string, ALWAYS. Every failure falls back to the location
// / config.php declares, so a caller never has to test the result before using it.
// / An established session is discovered, not chosen.
// / A session that already holds a directory somewhere keeps that location for its whole life.
// / Choosing again on a later request would send the worker looking for the user's files where they are not.
// / Only a session with no directory anywhere is distributed, & only then does type matter.
// / A location marked leastactive puts the whole pool into least active selection.
// / Otherwise the pool is distributed by session identifier, which needs no shared counter between front ends.
// / A location marked redundant is a standby, which takes a session only when every other location is unusable.
function resolveDataLocation($dailyHash, $sessionHash, $primaryPath, $activePath, $additionalLocations, $protectedRootDirs) {
  // / Set variables.
  global $DirSep, $Verbose, $EnableMemoryProtection;
  $ResolvedDataLocation = '';
  $convertLocPool = $distributionPool = $redundantPool = $poolEntry = array();
  $selectionMode = $cleanDailyHash = $cleanSessionHash = '';
  $sessionCount = $lowestSessionCount = $selectionIndex = 0;
  $sessionIsDiscovered = FALSE;
  // / The fallback is established first, so every path below can only improve on it.
  $ResolvedDataLocation = (isset($primaryPath) && is_string($primaryPath) && $primaryPath !== '') ? $primaryPath : (string)$activePath;
  $ResolvedDataLocation = rtrim($ResolvedDataLocation, $DirSep);
  $cleanDailyHash = preg_replace('/[^A-Za-z0-9]/', '', (string)$dailyHash);
  $cleanSessionHash = preg_replace('/[^A-Za-z0-9]/', '', (string)$sessionHash);
  $convertLocPool = enumerateDataLocations($primaryPath, $activePath, $additionalLocations);
  // / Discovery. An existing session directory decides the answer outright.
  if ($cleanDailyHash !== '' && $cleanSessionHash !== '') {
    foreach ($convertLocPool as $poolEntry) {
      if (!$sessionIsDiscovered && is_dir($poolEntry['Path'].$DirSep.$cleanDailyHash.$DirSep.$cleanSessionHash)) {
        $ResolvedDataLocation = $poolEntry['Path'];
        $sessionIsDiscovered = TRUE; } } }
  // / A new session is distributed across whatever is usable right now.
  if (!$sessionIsDiscovered) {
    foreach ($convertLocPool as $poolEntry) {
      if (is_dir($poolEntry['Path']) && is_writable($poolEntry['Path'])) {
        if ($poolEntry['Type'] === 'redundant') $redundantPool[] = $poolEntry;
        else $distributionPool[] = $poolEntry;
        if ($poolEntry['Type'] === 'leastactive') $selectionMode = 'leastactive'; } }
    if ($selectionMode === '') $selectionMode = 'distributed';
    // / One usable candidate is not a distribution. It is the answer.
    if (count($distributionPool) === 1) $ResolvedDataLocation = $distributionPool[0]['Path'];
    else if (count($distributionPool) > 1 && $selectionMode === 'leastactive') {
      $lowestSessionCount = -1;
      foreach ($distributionPool as $poolEntry) {
        $sessionCount = countDataLocationSessions($poolEntry['Path'], $protectedRootDirs);
        if ($lowestSessionCount < 0 or $sessionCount < $lowestSessionCount) {
          $lowestSessionCount = $sessionCount;
          $ResolvedDataLocation = $poolEntry['Path']; } } }
    else if (count($distributionPool) > 1) {
      // / Derived from the session identifier rather than from a counter, so two front ends
      // / that share storage & never speak to each other still agree on the answer.
      $selectionIndex = abs((int)crc32($cleanSessionHash)) % count($distributionPool);
      $ResolvedDataLocation = $distributionPool[$selectionIndex]['Path']; }
    // / Nothing in the distribution pool is usable, so a standby takes the session.
    else if (!empty($redundantPool)) {
      $ResolvedDataLocation = $redundantPool[0]['Path'];
      warningEntry('Every distributed data location is unusable. The redundant location at '.$ResolvedDataLocation.' has taken this session.'); }
    // / Nothing at all is usable. The configured location is returned & will fail loudly
    // / at directory verification, which is a better failure than a silent wrong path.
    else warningEntry('No configured data location is usable. Falling back to '.$ResolvedDataLocation.'.'); }
  if ($Verbose) logEntry('Data Location: '.$ResolvedDataLocation.', Pool: '.count($convertLocPool).', Session: '.($sessionIsDiscovered ? 'DISCOVERED' : 'NEW, selected by '.$selectionMode).'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ResolvedDataLocation is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $activePath, $additionalLocations, $primaryPath, $protectedRootDirs, $convertLocPool, $distributionPool, $redundantPool, $poolEntry, $selectionMode, $cleanDailyHash, $cleanSessionHash, $sessionCount, $lowestSessionCount, $selectionIndex, $sessionIsDiscovered, $dailyHash, $sessionHash);
  return $ResolvedDataLocation; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Holding a folder, from HRConvert2 v4.5.1. Purple_Team NCR-0095 & NCR-0100.
// / Whatever works in a folder holds it for as long as it does, & a sweep takes a folder only where nothing else holds it. A request holds both folders of its
// / session until it ends, so does a workflow's worker, & the folder a tool writes in is held for as long as the process that made it runs.
// / What is held is a lock on a file of no bytes beside the folder, at the path folderHoldPath() gives. The kernel lets go of a lock as its process ends, however
// / it ends, so nothing a killed process held stays held. Those who work in a folder share its lock, & a sweep asks to have it alone.
// / The lock is on a file & not on the folder itself, because servers that share a data location see each other's locks on a file, & never one on a folder.
// / Where a filesystem takes no such lock nothing is known to be held, & a sweep goes by a folder's age alone, as it did until v4.5.1.
// / $HeldFolders holds the lock on each folder this process holds, by the folder's path.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the file that says a folder is held, from HRConvert2 v4.5.1.
// / Accepts the folder's path. Returns the file's path. It is beside the folder, & is named .held- & the folder's whole name.
// / A sweep takes no name that begins with a dot for a session, & no tool may write in a folder that holds one of these.
function folderHoldPath($folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HoldPath = '';
  $cleanFolder = '';
  $cleanFolder = rtrim((string)$folderPath, DIRECTORY_SEPARATOR);
  $HoldPath = dirname($cleanFolder).DIRECTORY_SEPARATOR.'.held-'.basename($cleanFolder);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanFolder, $folderPath);
  return $HoldPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to ask for the lock on the file that says a folder is held, from HRConvert2 v4.5.1.
// / Accepts the folder's path, whether the lock is asked for alone, whether the file is made where it is not there & the seconds to go on asking, in that order.
// / Returns whether it is known who holds the folder, whether this process does now & the lock it was given, in that order.
// / A sweep that takes a folder away takes its file too. So one that was opened before that & locked after it is a file nobody else can find, & holds nothing. The
// / path is looked at again once the lock is given, & where it leads to another file, or to none, the lock is asked for again.
// / The folder the file goes in is a sweep's to take once nothing is in it, so it is made where it is not there, & again where a sweep took it in between.
function lockFolderHold($folderPath, $isAlone, $isMade, $secondsToWait) {
  // / Set variables.
  global $PermissionLevels, $EnableMemoryProtection;
  $HoldIsKnown = $HoldIsOurs = $lockWasGiven = $askingIsOver = FALSE;
  $FolderHold = FALSE;
  $holdPath = '';
  $lockStatus = $pathStatus = array();
  $lockIsHeld = $timesMissed = 0;
  $giveUpAt = 0.0;
  $holdPath = folderHoldPath($folderPath);
  $giveUpAt = microtime(TRUE) + (float)$secondsToWait;
  while (!$HoldIsOurs && !$askingIsOver) {
    clearstatcache(TRUE, $holdPath);
    clearstatcache(TRUE, dirname($holdPath));
    if ($isMade && !is_dir(dirname($holdPath))) @mkdir(dirname($holdPath), $PermissionLevels);
    $FolderHold = is_link($holdPath) ? FALSE : @fopen($holdPath, $isMade ? 'c+ne' : 'r+ne');
    $lockWasGiven = ($FolderHold !== FALSE && @flock($FolderHold, ($isAlone ? LOCK_EX : LOCK_SH) | LOCK_NB, $lockIsHeld));
    $HoldIsKnown = ($lockWasGiven or ($FolderHold !== FALSE && (int)$lockIsHeld === 1));
    if ($lockWasGiven) {
      clearstatcache(TRUE, $holdPath);
      redeclare($lockStatus, @fstat($FolderHold));
      redeclare($pathStatus, @lstat($holdPath));
      $HoldIsOurs = (is_array($lockStatus) && is_array($pathStatus) && $lockStatus['dev'] === $pathStatus['dev'] && $lockStatus['ino'] === $pathStatus['ino']);
      // / Nobody but this account has any use for it, & an account that could open it could keep a session from ever being swept.
      if ($HoldIsOurs && ((int)$lockStatus['mode'] & 07777) !== 0600) @chmod($holdPath, 0600); }
    if (!$HoldIsOurs) {
      if ($lockWasGiven or $FolderHold === FALSE) $timesMissed++;
      // / A file that is held is asked for until the time is up. One that was not there is looked for a few times, & one that takes no lock is not asked again.
      if ($lockWasGiven or ($FolderHold === FALSE && $isMade)) $askingIsOver = ($timesMissed >= 10);
      else if ($HoldIsKnown && microtime(TRUE) < $giveUpAt) usleep(10000);
      else $askingIsOver = TRUE;
      if ($FolderHold !== FALSE) @fclose($FolderHold);
      $FolderHold = FALSE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FolderHold is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $lockWasGiven, $askingIsOver, $holdPath, $lockStatus, $pathStatus, $lockIsHeld, $timesMissed, $giveUpAt, $folderPath, $isAlone, $isMade, $secondsToWait);
  return array($HoldIsKnown, $HoldIsOurs, $FolderHold); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hold a folder until letGoOfFolder() is called or this process ends, from HRConvert2 v4.5.1.
// / Accepts the folder's path, whether it is to be held alone & the seconds to go on asking, in that order.
// / Returns whether it is known who holds the folder & whether this process does, in that order.
// / What works in a folder holds it with others, & does so before it makes it, so no sweep takes it between the two. A sweep asks to have it alone, & waits for nobody.
// / A folder this process holds already is still held, & is never given to it alone as well, so a sweep cannot take what its own process works in.
function holdFolder($folderPath, $isAlone, $secondsToWait) {
  // / Set variables.
  global $HeldFolders, $EnableMemoryProtection;
  $HoldIsKnown = $FolderIsOurs = FALSE;
  $cleanFolder = '';
  $folderHold = FALSE;
  $cleanFolder = rtrim((string)$folderPath, DIRECTORY_SEPARATOR);
  if (!isset($HeldFolders) or !is_array($HeldFolders)) $HeldFolders = array();
  if (isset($HeldFolders[$cleanFolder])) list ($HoldIsKnown, $FolderIsOurs) = array(TRUE, !$isAlone);
  else if ($cleanFolder !== '') list ($HoldIsKnown, $FolderIsOurs, $folderHold) = lockFolderHold($cleanFolder, $isAlone, TRUE, $secondsToWait);
  if ($folderHold !== FALSE) $HeldFolders[$cleanFolder] = $folderHold;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $HeldFolders has the lock from here, so letting go of this name for it leaves the folder held.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanFolder, $folderHold, $folderPath, $isAlone, $secondsToWait);
  return array($HoldIsKnown, $FolderIsOurs); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to let go of a folder this process holds, from HRConvert2 v4.5.1.
// / Accepts the folder's path. Returns whether it was held.
// / The file that says so goes with its folder, & while the lock is still held, so nobody can be given one that is about to go.
function letGoOfFolder($folderPath) {
  // / Set variables.
  global $HeldFolders, $EnableMemoryProtection;
  $FolderWasHeld = FALSE;
  $cleanFolder = '';
  $cleanFolder = rtrim((string)$folderPath, DIRECTORY_SEPARATOR);
  $FolderWasHeld = (isset($HeldFolders) && is_array($HeldFolders) && isset($HeldFolders[$cleanFolder]));
  clearstatcache(TRUE, $cleanFolder);
  if ($cleanFolder !== '' && !file_exists($cleanFolder) && !is_link($cleanFolder)) @unlink(folderHoldPath($cleanFolder));
  if ($FolderWasHeld) {
    if (is_resource($HeldFolders[$cleanFolder])) @fclose($HeldFolders[$cleanFolder]);
    unset($HeldFolders[$cleanFolder]); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanFolder, $folderPath);
  return $FolderWasHeld; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hold both folders of the session this process works in, for as long as it runs, from HRConvert2 v4.5.1.
// / Accepts nothing. Returns whether both are held.
// / prepareWebRequest() asks this once it has swept, & a workflow's worker as it begins, so a session is swept only once nothing works in it, however long
// / that takes. A signed in user's files are in a folder of their own, & that one is held in the session's place. Purple_Team NCR-0100.
// / A sweep that is taking the session away at that moment is waited for, for a minute at most, & the session is then made anew by whoever asked.
function holdSessionFolders() {
  // / Set variables.
  global $ConvertDir, $ConvertTempDir, $Verbose, $EnableMemoryProtection;
  $FoldersAreHeld = TRUE;
  $folderPath = '';
  $holdIsKnown = $folderIsOurs = FALSE;
  foreach (array($ConvertDir, $ConvertTempDir) as $folderPath) {
    list ($holdIsKnown, $folderIsOurs) = holdFolder($folderPath, FALSE, 60);
    if (!$folderIsOurs) $FoldersAreHeld = FALSE;
    if ($holdIsKnown && !$folderIsOurs) warningEntry('A sweep has had the folder at '.$folderPath.' for a minute, so this goes on without holding it.');
    else if (!$holdIsKnown && $Verbose) logEntry('The folder at '.$folderPath.' could not be held, so a sweep goes by its age alone.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderPath, $holdIsKnown, $folderIsOurs);
  return $FoldersAreHeld; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open every folder in a tree that this account made & closed, from HRConvert2 v4.5.1.
// / Accepts the path of the folder at the top. Returns whether that one can be read.
// / A tool may leave a folder that nobody can look in, or one inside another until no path is long enough to name the last. So each folder is opened, & one too deep
// / is moved to the top, & cleanFolderTree() can then walk the whole of it. A folder another account made cannot be opened here, & is left as it is.
function openFolderTree($folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderIsOpen = FALSE;
  $cleanFolder = $closedFolder = $movedFolder = $entryName = '';
  $closedFolders = array();
  $cleanFolder = rtrim((string)$folderPath, DIRECTORY_SEPARATOR);
  if ($cleanFolder !== '') $closedFolders = array($cleanFolder);
  while (count($closedFolders) > 0) {
    redeclare($closedFolder, (string)array_pop($closedFolders));
    // / It is opened before it is moved, because moving a folder writes in it.
    if (!is_link($closedFolder)) @chmod($closedFolder, 0700);
    redeclare($movedFolder, $cleanFolder.DIRECTORY_SEPARATOR.bin2hex(random_bytes(8)));
    if (strlen($closedFolder) > 2048 && @rename($closedFolder, $movedFolder)) redeclare($closedFolder, $movedFolder);
    foreach ((array)@scandir($closedFolder) as $entryName) if (is_string($entryName) && $entryName !== '.' && $entryName !== '..' && is_dir($closedFolder.DIRECTORY_SEPARATOR.$entryName) && !is_link($closedFolder.DIRECTORY_SEPARATOR.$entryName)) $closedFolders[] = $closedFolder.DIRECTORY_SEPARATOR.$entryName; }
  $FolderIsOpen = ($cleanFolder !== '' && is_array(@scandir($cleanFolder)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanFolder, $closedFolder, $movedFolder, $entryName, $closedFolders, $folderPath);
  return $FolderIsOpen; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name what a sweep could not take away, from HRConvert2 v4.5.1.
// / Accepts the folder it is in & the most names to give, in that order. Returns the names, each by its path below that folder, & how many there are, in that order.
// / A folder that holds something else that was left is not named, because it was left for that alone. A walk past 10,000 names ends there.
function namesLeftIn($folderPath, $nameLimit) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LeftNames = array();
  $LeftCount = $namesRead = 0;
  $foldersToRead = array('');
  $currentFolder = $entryName = $entryPath = '';
  $entryNames = array();
  $folderIsNamed = FALSE;
  while (count($foldersToRead) > 0 && $namesRead < 10000) {
    redeclare($currentFolder, (string)array_pop($foldersToRead));
    redeclare($entryNames, @scandir((string)$folderPath.$currentFolder));
    // / One that cannot be read, or that nothing is left in, is itself what was left.
    $folderIsNamed = (!is_array($entryNames) or count(array_diff($entryNames, array('.', '..'))) === 0);
    if ($folderIsNamed) $LeftCount++;
    if ($folderIsNamed && $currentFolder !== '' && count($LeftNames) < (int)$nameLimit) $LeftNames[] = substr($currentFolder, 1);
    if (!$folderIsNamed) foreach (array_diff($entryNames, array('.', '..')) as $entryName) {
      $namesRead++;
      redeclare($entryPath, $currentFolder.DIRECTORY_SEPARATOR.$entryName);
      if (is_dir((string)$folderPath.$entryPath) && !is_link((string)$folderPath.$entryPath)) $foldersToRead[] = $entryPath;
      else {
        $LeftCount++;
        if (count($LeftNames) < (int)$nameLimit) $LeftNames[] = substr($entryPath, 1); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LeftNames is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $namesRead, $foldersToRead, $currentFolder, $entryName, $entryPath, $entryNames, $folderIsNamed, $folderPath, $nameLimit);
  return array($LeftNames, $LeftCount); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to sweep one session, or one folder beside a session, from HRConvert2 v4.5.1.
// / Accepts its path, the age in minutes past which it goes & the paths the sweep may clean, in that order. Returns whether it was due & whether all of it
// / that was due is gone, in that order.
// / It is held alone while it is taken, & its age is read again then. So two sweeps never take one session at once, a request that has just made its own anew keeps it,
// / & a session something works in stays, however old it is, until the first sweep after that has ended. Purple_Team NCR-0095 & NCR-0100.
// / Until v4.5.1 a sweep that found a file or a folder another had just taken ended its request with a fatal error, & so did one that found a folder it could
// / not open. Such a folder is opened now where this account made it, & goes with the session. Purple_Team NCR-0102.
// / An age of 0 takes every session, & one something works in too, because only -c now asks for that, & what it says of itself is that it does.
// / What nothing could take away is named in the log. The session is given the time then, so it is tried & named again once it is old enough again, & not by every
// / request in between.
function sweepSession($sessionPath, $deleteThreshold, $authorizedPaths) {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  $SessionWasDue = $holdIsKnown = $sessionIsOurs = FALSE;
  $NothingIsLeft = TRUE;
  $longestAge = $leftCount = 0;
  $leftNames = array();
  // / A threshold of zero expires everything, because every session is older than nothing.
  $longestAge = (int)$deleteThreshold * 60;
  clearstatcache(TRUE, $sessionPath);
  if (time() - (int)fileTime($sessionPath) > $longestAge) {
    list ($holdIsKnown, $sessionIsOurs) = holdFolder($sessionPath, TRUE, 0);
    if ($holdIsKnown && !$sessionIsOurs && $longestAge > 0) {
      if ($Verbose) logEntry('The sweep left '.$sessionPath.', because something is still working in it.'); }
    else {
      clearstatcache(TRUE, $sessionPath);
      if (is_dir($sessionPath) && time() - (int)fileTime($sessionPath) > $longestAge) {
        $SessionWasDue = TRUE;
        cleanFiles($sessionPath, $authorizedPaths);
        clearstatcache(TRUE, $sessionPath);
        if (is_dir($sessionPath)) {
          // / What is left may be closed, or set so that nothing can change it. Both are undone where this account may, & it is asked once more.
          // / This does not use sandboxCommand(), because chattr changes the attributes of the application's own data, which only the host can.
          @shell_exec('chattr -R -i -a '.escapeshellarg($sessionPath).' 2>&1');
          openFolderTree($sessionPath);
          cleanFiles($sessionPath, $authorizedPaths); }
        removeEmptiedSessionDir($sessionPath);
        clearstatcache(TRUE, $sessionPath);
        $NothingIsLeft = (!file_exists($sessionPath) && !is_link($sessionPath));
        if (!$NothingIsLeft) {
          list ($leftNames, $leftCount) = namesLeftIn($sessionPath, 5);
          @touch($sessionPath);
          warningEntry('The sweep could not take away everything in '.$sessionPath.'. The account sweeping can neither open nor remove '.$leftCount.' of what is in it'.(count($leftNames) > 0 ? ', '.printableText(implode(', ', $leftNames), TRUE).($leftCount > count($leftNames) ? ' among them' : '') : '').'. The rest is gone, & this is tried again once that folder is as old again.'); } }
      letGoOfFolder($sessionPath); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $holdIsKnown, $sessionIsOurs, $longestAge, $leftNames, $leftCount, $sessionPath, $deleteThreshold, $authorizedPaths);
  return array($SessionWasDue, $NothingIsLeft); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to remove expired session data from a data location.
// / A data location holds daily directories, & each daily directory holds session
// / directories. Only a session directory is ever swept, & only once it is older than the
// / delete threshold & nothing works in it any more, as sweepSession() says. A daily directory is removed once every session inside it is gone.
// / A folder a pipeline worked in beside a session is swept as a session is, from v5.1.7, & so is the one workflowFolderPath() names, once
// / the session it is named for is gone.
// / A folder a tool writes in is judged by whether it is still worked in, from HRConvert2 v4.5.1, as sweepToolFolders() says. One that is stays however
// / old it is, & one whose maker was killed goes at the next sweep. Only where nothing says which does its age decide, as a session's does.
// / The location being cleaned is authorized in two independent ways before anything is
// / read. The name must be one this function recognizes, & the path must be the one that
// / name refers to. A caller that supplies a valid name with any other path is refused,
// / which is what stops a mistake elsewhere in the core from sweeping the wrong tree.
// / Only what the sweeping account owns is swept, so an account identifyRunningAccount cannot identify sweeps nothing.
// / The sweep runs as the web server account, which made every session & cannot remove what another account put there.
// / Such a folder is left, is not a failure, & -fp names it.
// / Many requests may sweep at once, so a day or a session may be gone by the time it is read, & then there is nothing in it to sweep, from HRConvert2 v4.5.1.
// / --File Deletion Age Threshold-- reaches this through resolveDeleteThreshold(), from v5.0.0, which keeps files forever at 0 &
// / never hands this a 0 of its own. A 0 handed here is a caller asking for every session, as -c now does.
function cleanDataLocation($dataLoc, $locationName, $deleteThreshold, $protectedRootDirs, $authorizedPaths) {
  // / Set variables.
  global $DirSep, $Verbose, $EnableMemoryProtection;
  $LocationDeepCleaned = $cleanAuthorized = FALSE;
  $CleanedLocation = TRUE;
  // / Every filesystem lists these two & neither is ever a session.
  $defaultApps = array('.', '..');
  $dailyDirs = $sessionDirs = $workflowDirs = $entryStatus = array();
  $dailyDir = $sessionDir = $dailyPath = $sessionPath = '';
  $heldFolders = array();
  $eachIsGone = TRUE;
  $sessionWasDue = $nothingIsLeft = FALSE;
  $sweeperUid = -1;
  list ($sweeperUid) = identifyRunningAccount();
  // / Determine whether this clean operation is being requested on a valid target.
  // / The caller supplies the paths it may clean, & the target must be one of them, so an arbitrary path is refused.
  // / $locationName is only a label for the messages below.
  if (is_array($authorizedPaths) && in_array($dataLoc, $authorizedPaths, TRUE)) $cleanAuthorized = TRUE;
  // / An unauthorized target is a failure of the caller & must be reported as one.
  // / Reporting success here would let the core log that a location was cleaned when it was
  // / refused, which is the one outcome this check exists to make visible.
  if (!$cleanAuthorized) {
    $CleanedLocation = FALSE;
    errorEntry('An invalid clean operation has been blocked!', 29, FALSE); }
  // / A location that does not exist is not an error. There is simply nothing to clean.
  else if (!file_exists($dataLoc)) warningEntry('The '.$locationName.' location does not exist at '.$dataLoc.'. Nothing to clean.');
  else if ($sweeperUid < 0) {
    $CleanedLocation = FALSE;
    warningEntry('The '.$locationName.' location at '.$dataLoc.' was not swept, because the account sweeping could not be identified.'); }
  else {
    if ($Verbose) logEntry('The valid clean operation has been authorized.');
    $dailyDirs = @scandir($dataLoc);
    if (!is_array($dailyDirs)) {
      $CleanedLocation = FALSE;
      $dailyDirs = array();
      warningEntry('The '.$locationName.' location at '.$dataLoc.' was not swept, because the account sweeping cannot read it.'); }
    // / Iterate through each daily folder in the location.
    foreach ($dailyDirs as $dailyDir) {
      // / Validate the folder.
      if (in_array($dailyDir, $defaultApps)) continue;
      // / A protected directory at this level is not a daily session parent & is never swept.
      // / The LibreOffice profile, the log directory & the update backup live at this level.
      if (in_array($dailyDir, $protectedRootDirs, TRUE)) continue;
      $dailyPath = $dataLoc.$DirSep.$dailyDir;
      // / Only directories hold sessions.
      // / Files at this level are left alone entirely.
      if (!is_dir($dailyPath)) continue;
      // / A day another account made is not this account's to sweep.
      $entryStatus = @lstat($dailyPath);
      if (!is_array($entryStatus) or (int)$entryStatus['uid'] !== $sweeperUid) {
        if ($Verbose) logEntry('The sweep left '.$dailyPath.', which the account sweeping does not own.');
        continue; }
      // / A day this account made & cannot look in is opened, as a session is.
      if (((int)$entryStatus['mode'] & 0700) !== 0700) @chmod($dailyPath, ((int)$entryStatus['mode'] & 07777) | 0700);
      // / What a run that was killed left goes first, however old the session is, & what a run is still working in stays.
      list ($heldFolders, $eachIsGone) = sweepToolFolders($dailyPath, $sweeperUid);
      if (!$eachIsGone) $CleanedLocation = FALSE;
      // / The last name is first, so every session is judged before a folder beside it, whose name begins with a dot.
      redeclare($sessionDirs, @scandir($dailyPath, SCANDIR_SORT_DESCENDING));
      // / Another sweep may have taken the day by now, & then no session is in it.
      if (!is_array($sessionDirs)) $sessionDirs = array();
      $workflowDirs = array();
      // / Iterate through each session folder inside this day.
      foreach ($sessionDirs as $sessionDir) {
        if (in_array($sessionDir, $defaultApps)) continue;
        $sessionPath = $dailyPath.$DirSep.$sessionDir;
        // / What says a folder is held goes with that folder. One whose folder is gone was left by a process that was killed between the two, so it goes here.
        if (strpos((string)$sessionDir, '.held-') === 0) {
          redeclare($sessionPath, $dailyPath.$DirSep.substr((string)$sessionDir, 6));
          clearstatcache(TRUE, $sessionPath);
          if (!file_exists($sessionPath) && holdFolder($sessionPath, TRUE, 0) !== array(TRUE, FALSE)) letGoOfFolder($sessionPath);
          continue; }
        if (!is_dir($sessionPath)) continue;
        // / What the Engine keeps about a session's workflow stays while the session does, however long one step of it takes.
        if (in_array($sessionPath, $workflowDirs, TRUE)) continue;
        // / So is a session another account made.
        $entryStatus = @lstat($sessionPath);
        if (!is_array($entryStatus) or (int)$entryStatus['uid'] !== $sweeperUid) {
          if ($Verbose) logEntry('The sweep left '.$sessionPath.', which the account sweeping does not own.');
          continue; }
        if (in_array($sessionPath, $heldFolders, TRUE)) continue;
        if (sweepToolFolders($sessionPath, $sweeperUid)[1] === FALSE) $CleanedLocation = FALSE;
        // / See if this individual session is due for deletion.
        list ($sessionWasDue, $nothingIsLeft) = sweepSession($sessionPath, $deleteThreshold, $authorizedPaths);
        if ($sessionWasDue) $LocationDeepCleaned = TRUE;
        if (!$nothingIsLeft) $CleanedLocation = FALSE;
        clearstatcache(TRUE, $sessionPath);
        if (is_dir($sessionPath)) $workflowDirs[] = workflowFolderPath($sessionPath); }
      // / Remove the daily parent only once every session inside it is gone.
      if (isDirEmptyOfUserFiles($dailyPath)) removeEmptiedSessionDir($dailyPath); }
    // / Log the result.
    if ($Verbose) logEntry('Cleaned the '.$locationName.' location. Removed Files: '.($LocationDeepCleaned ? 'TRUE' : 'FALSE').'.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authorizedPaths, $defaultApps, $protectedRootDirs, $dailyDirs, $dailyDir, $dailyPath, $sessionDirs, $workflowDirs, $sessionDir, $sessionPath, $heldFolders, $eachIsGone, $sessionWasDue, $nothingIsLeft, $entryStatus, $sweeperUid, $dataLoc, $locationName, $deleteThreshold, $cleanAuthorized);
  return array($CleanedLocation, $LocationDeepCleaned); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the age past which a session is swept, from v5.0.0.
// / Accepts nothing. Returns whether sessions are swept at all & that age in minutes, in that order.
// / --File Deletion Age Threshold-- of 0 keeps files forever, as its template entry says, so nothing is swept.
// / Until v5.0.0 a 0 reached cleanDataLocation(), where every session is older than nothing, so every request & every
// / scheduled sweep removed every session, one still being converted included.
// / A value that is not a whole number of minutes is warned of, & the default of 60 is used in its place.
// / -c now hands cleanDataLocation() a 0 of its own & asks this nothing, because it asks for every session.
function resolveDeleteThreshold() {
  // / Set variables.
  global $DeleteThreshold, $EnableMemoryProtection;
  $SessionsAreSwept = TRUE;
  $ThresholdMinutes = 60;
  $thresholdIsWhole = FALSE;
  $thresholdIsWhole = (isset($DeleteThreshold) && (is_int($DeleteThreshold) or (is_string($DeleteThreshold) && ctype_digit($DeleteThreshold))) && (int)$DeleteThreshold >= 0);
  if (!$thresholdIsWhole) warningEntry('--File Deletion Age Threshold-- is not a whole number of minutes, so sessions older than '.$ThresholdMinutes.' minutes are swept. Set it in config.php, or set it to 0 to keep files forever.');
  else if ((int)$DeleteThreshold === 0) $SessionsAreSwept = FALSE;
  else $ThresholdMinutes = (int)$DeleteThreshold;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $thresholdIsWhole);
  return array($SessionsAreSwept, $ThresholdMinutes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Manager machinery.
// / Everything below is shared by every manager role & by anything that starts or stops
// / one. The roles themselves live in Resources/Engine/Managers, one file each.
// / A message between two managers is encrypted with AES-256-GCM under a key derived from
// / the install secret, carries a random initialization vector & an authentication tag, &
// / is refused when its timestamp falls outside the configured skew.
// / A worker is identified by its process number AND the kernel start time recorded when it
// / was registered, because the kernel reuses numbers & a number alone would eventually
// / name a process this application never started.
// / A budget is a number of cost units rather than a number of workers.
// / None of this is about converting a file & all of it would serve a virus scanner or a
// / job dispatcher without a line changing.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to derive a message encryption key for one purpose from the install secret.
// / Accepts a purpose string that separates one message channel from another.
// / Returns a raw 32 byte key, or an empty string when no secret is available.
function deriveManagerKey($keyPurpose) {
  // / Set variables.
  global $SecretKey, $EnableMemoryProtection;
  $DerivedKey = '';
  $keyMaterial = '';
  if (is_string($SecretKey) && strlen($SecretKey) === 64) {
    $keyMaterial = $SecretKey.'|coreManager|'.$keyPurpose;
    $DerivedKey = hash('sha256', $keyMaterial, TRUE); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $keyMaterial, $keyPurpose);
  return $DerivedKey; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to encrypt a message payload for transport over a manager socket.
// / Accepts an array payload & the channel purpose.
// / Returns a single line base64 string, or an empty string on failure.
// / A timestamp & a nonce are added so a captured message cannot be replayed later.
function encryptManagerMessage($messagePayload, $keyPurpose) {
  // / Set variables.
  global $EnableMemoryProtection;
  $EncryptedMessage = '';
  $messageKey = deriveManagerKey($keyPurpose);
  $messageJson = $messageTag = $messageCipher = '';
  $messageIv = '';
  if ($messageKey !== '' && is_array($messagePayload)) {
    $messagePayload['MessageTime'] = time();
    $messagePayload['MessageNonce'] = bin2hex(random_bytes(8));
    $messageJson = json_encode($messagePayload);
    $messageIv = random_bytes(12);
    $messageCipher = openssl_encrypt($messageJson, 'aes-256-gcm', $messageKey, OPENSSL_RAW_DATA, $messageIv, $messageTag);
    if ($messageCipher !== FALSE) $EncryptedMessage = base64_encode($messageIv.$messageTag.$messageCipher); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $messageKey, $messageJson, $messageIv, $messageTag, $messageCipher, $messagePayload, $keyPurpose);
  return $EncryptedMessage; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decrypt & validate a message received over a manager socket.
// / Accepts the base64 payload & the channel purpose.
// / Returns a validity boolean, the decoded array & the request type of a message refused for its age alone, in that order.
// / A message older than the configured skew window is refused as a replay. Its type is given from v5.1.8, so a manager that was busy for
// / longer than the window can tell a question nobody is waiting for any more from a message it should warn of. Nothing else of it is.
function decryptManagerMessage($encryptedPayload, $keyPurpose) {
  // / Set variables.
  global $ManagerMessageSkew, $EnableMemoryProtection;
  $MessageIsValid = FALSE;
  $MessagePayload = array();
  $StaleRequestType = '';
  $messageKey = deriveManagerKey($keyPurpose);
  $rawPayload = $messageIv = $messageTag = $messageCipher = $messageJson = '';
  $decodedPayload = array();
  $messageAge = 0;
  if ($messageKey !== '' && is_string($encryptedPayload) && $encryptedPayload !== '') {
    $rawPayload = base64_decode(trim($encryptedPayload), TRUE);
    if (is_string($rawPayload) && strlen($rawPayload) > 28) {
      $messageIv = substr($rawPayload, 0, 12);
      $messageTag = substr($rawPayload, 12, 16);
      $messageCipher = substr($rawPayload, 28);
      $messageJson = openssl_decrypt($messageCipher, 'aes-256-gcm', $messageKey, OPENSSL_RAW_DATA, $messageIv, $messageTag);
      if (is_string($messageJson) && $messageJson !== '') {
        $decodedPayload = json_decode($messageJson, TRUE);
        if (is_array($decodedPayload) && isset($decodedPayload['MessageTime'])) {
          $messageAge = abs(time() - (int)$decodedPayload['MessageTime']);
          if ($messageAge <= (int)$ManagerMessageSkew) {
            $MessagePayload = $decodedPayload;
            $MessageIsValid = TRUE; }
          else if (isset($decodedPayload['RequestType']) && is_string($decodedPayload['RequestType'])) $StaleRequestType = $decodedPayload['RequestType']; } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $MessageIsValid, $MessagePayload & $StaleRequestType are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $messageKey, $rawPayload, $messageIv, $messageTag, $messageCipher, $messageJson, $decodedPayload, $messageAge, $encryptedPayload, $keyPurpose);
  return array($MessageIsValid, $MessagePayload, $StaleRequestType); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build the absolute path of a named manager socket.
// / Accepts the short socket name.
// / Returns the absolute path. Sockets live in the data location & never in the web root.
function buildManagerSocketPath($socketName) {
  // / Set variables.
  global $ManagerSocketDir, $DirSep, $EnableMemoryProtection;
  $ManagerSocketPath = '';
  $cleanSocketName = preg_replace('/[^A-Za-z0-9\-]/', '', (string)$socketName);
  if ($cleanSocketName !== '') $ManagerSocketPath = $ManagerSocketDir.$DirSep.$cleanSocketName.'.sock';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanSocketName, $socketName);
  return $ManagerSocketPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report whether this application opens a listening socket at all.
// / Accepts nothing. Returns TRUE when it does.
// / An application that hands work downward to less privileged workers never needs one.
// / Nothing untrusted has to reach anything privileged in that shape, so a socket would be
// / an attack surface with no purpose. A socket that does not exist cannot be
// / authenticated to, forged against or replayed.
// / An application that has not declared a direction is assumed to want one, because that
// / is the shape the first application using this Engine had & silently withholding a
// / socket from it would break every conversion with no message worth reading.
function engineOpensSocket() {
  // / Set variables.
  global $EngineDispatchDirection, $EnableMemoryProtection;
  $SocketIsWanted = TRUE;
  if (isset($EngineDispatchDirection) && (string)$EngineDispatchDirection === 'work-downward') $SocketIsWanted = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $SocketIsWanted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open a listening unix domain socket for a manager.
// / Accepts the absolute socket path.
// / Returns a success boolean & the stream resource, in that order.
// / A stale socket file from a crashed manager is removed before binding.
function openManagerSocketServer($socketPath) {
  // / Set variables.
  global $EnableMemoryProtection, $Verbose;
  $ServerIsOpen = FALSE;
  $SocketServer = FALSE;
  $socketError = '';
  $socketErrorNumber = 0;
  // / An application that hands work downward opens nothing & says so once.
  // / This is a wrapper rather than an early return, because one exit per function is
  // / what makes the cleanup at the bottom reliable.
  if (!engineOpensSocket()) warningEntry('A listening socket was requested & this application is declared work-downward, so none was opened.');
  else {
    if (file_exists($socketPath)) @unlink($socketPath);
    $SocketServer = @stream_socket_server('unix://'.$socketPath, $socketErrorNumber, $socketError);
    if ($SocketServer !== FALSE) {
      @chmod($socketPath, 0600);
      stream_set_blocking($SocketServer, FALSE);
      $ServerIsOpen = TRUE;
      if ($Verbose) logEntry('Bound a manager socket at '.$socketPath.'.'); }
    else warningEntry('Could not open the manager socket at '.$socketPath.'. '.$socketError); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $socketError, $socketErrorNumber, $socketPath);
  return array($ServerIsOpen, $SocketServer); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to send one encrypted message to a manager socket & read the reply.
// / Accepts the socket path, the array payload, the channel purpose & a timeout in seconds.
// / Returns a delivery boolean & the decoded reply array, in that order.
// / The reply travels back on the connection the sender opened, so no process ever needs
// / to be addressable by another. A worker cannot be reached by anything it did not call.
function sendManagerMessage($socketPath, $messagePayload, $keyPurpose, $timeoutSeconds) {
  // / Set variables.
  global $EnableMemoryProtection, $Verbose;
  $MessageWasDelivered = FALSE;
  $ReplyPayload = array();
  $socketClient = FALSE;
  $socketError = $encryptedMessage = $rawReply = '';
  $socketErrorNumber = $bytesWritten = 0;
  $replyIsValid = FALSE;
  $encryptedMessage = encryptManagerMessage($messagePayload, $keyPurpose);
  if ($encryptedMessage !== '' && file_exists($socketPath)) {
    $socketClient = @stream_socket_client('unix://'.$socketPath, $socketErrorNumber, $socketError, (float)$timeoutSeconds);
    if ($socketClient !== FALSE) {
      stream_set_timeout($socketClient, (int)$timeoutSeconds);
      $bytesWritten = @fwrite($socketClient, $encryptedMessage.PHP_EOL);
      if ($bytesWritten > 0) {
        $MessageWasDelivered = TRUE;
        if ($Verbose) logEntry('Sent a '.(isset($messagePayload['RequestType']) ? $messagePayload['RequestType'] : 'unknown').' message to '.basename($socketPath).'.');
        $rawReply = @fgets($socketClient, 65536);
        if (is_string($rawReply) && trim($rawReply) !== '') list ($replyIsValid, $ReplyPayload) = decryptManagerMessage($rawReply, $keyPurpose); }
      @fclose($socketClient); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $socketClient, $socketError, $socketErrorNumber, $encryptedMessage, $rawReply, $bytesWritten, $replyIsValid, $socketPath, $messagePayload, $keyPurpose, $timeoutSeconds);
  return array($MessageWasDelivered, $ReplyPayload); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to send one encrypted message to a manager socket & wait for nothing, from v5.1.8.
// / Accepts the socket path, the array payload & the channel purpose, in that order. Returns whether it was handed over.
// / It is for what a manager is only told. The whole message is in the socket before the connection closes, so a manager reads it when it
// / comes to it, & whoever sent it never waits on a manager that is busy, held up or gone.
// / A socket with no room left refuses the connection at once, & the notice is lost, so nothing may rest on one arriving.
function sendManagerNotice($socketPath, $messagePayload, $keyPurpose) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NoticeWasSent = FALSE;
  $socketClient = FALSE;
  $socketError = $encryptedMessage = '';
  $socketErrorNumber = 0;
  $encryptedMessage = encryptManagerMessage($messagePayload, $keyPurpose);
  if ($encryptedMessage !== '' && file_exists($socketPath)) $socketClient = @stream_socket_client('unix://'.$socketPath, $socketErrorNumber, $socketError, 0.1);
  if ($socketClient !== FALSE) {
    stream_set_blocking($socketClient, FALSE);
    $NoticeWasSent = (@fwrite($socketClient, $encryptedMessage.PHP_EOL) === strlen($encryptedMessage.PHP_EOL));
    @fclose($socketClient); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $socketClient, $socketError, $socketErrorNumber, $encryptedMessage, $socketPath, $messagePayload, $keyPurpose);
  return $NoticeWasSent; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a message is one nothing routine is written of, from v5.1.8.
// / Accepts the message's request type. Returns TRUE where it is.
// / The looking glass asks for a look about once a second for as long as somebody leaves it open, & a job says which pipeline it runs each
// / time that changes. With --Enhanced Logging Verbosity-- on, a line for each would bury every other line.
function managerMessageIsQuiet($requestType) {
  // / Set variables.
  global $EnableMemoryProtection;
  $MessageIsQuiet = in_array($requestType, array('look', 'name'), TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $requestType);
  return $MessageIsQuiet; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to accept & decrypt a batch of pending messages from a listening socket.
// / Accepts the server stream, the channel purpose, a message ceiling & a wait in seconds.
// / Returns the count accepted, the decoded messages & their open connections, in that order.
// / Connections are returned open so the caller can write a reply to the correct sender.
// / Nothing is written of a message managerMessageIsQuiet() names, from v5.1.8, nor of one that came too late to be answered, because
// / whoever sent it has gone.
function receiveManagerMessages($socketServer, $keyPurpose, $maxMessages, $waitSeconds) {
  // / Set variables.
  global $EnableMemoryProtection, $Verbose;
  $MessagesReceived = 0;
  $ManagerMessages = array();
  $ManagerConnections = array();
  $socketConnection = FALSE;
  $rawMessage = $staleRequestType = '';
  $messageIsValid = FALSE;
  $messagePayload = array();
  $messageCounter = $messagesToName = 0;
  while ($messageCounter < (int)$maxMessages) {
    $socketConnection = @stream_socket_accept($socketServer, (float)$waitSeconds);
    if ($socketConnection === FALSE) break;
    stream_set_timeout($socketConnection, (int)$waitSeconds + 1);
    $rawMessage = @fgets($socketConnection, 65536);
    list ($messageIsValid, $messagePayload, $staleRequestType) = decryptManagerMessage($rawMessage, $keyPurpose);
    if ($messageIsValid) {
      $ManagerMessages[] = $messagePayload;
      $ManagerConnections[] = $socketConnection;
      if (!managerMessageIsQuiet($messagePayload['RequestType'] ?? '')) $messagesToName++;
      $MessagesReceived++; }
    else {
      if (!managerMessageIsQuiet($staleRequestType)) warningEntry('A manager socket message failed decryption or replay validation & was discarded.');
      @fclose($socketConnection); }
    $messageCounter++;
    $waitSeconds = 0; }
  if ($Verbose && $messagesToName > 0) logEntry('Accepted '.$messagesToName.' message(s) on the '.$keyPurpose.' channel.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $socketConnection, $socketServer, $rawMessage, $staleRequestType, $messageIsValid, $messagePayload, $messageCounter, $messagesToName, $keyPurpose, $maxMessages, $waitSeconds);
  return array($MessagesReceived, $ManagerMessages, $ManagerConnections); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write an encrypted reply onto an accepted connection & close it.
// / Accepts the open connection, the array payload & the channel purpose.
// / Returns TRUE when the reply was written.
function replyToManagerMessage($socketConnection, $replyPayload, $keyPurpose) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReplyWasSent = FALSE;
  $encryptedReply = encryptManagerMessage($replyPayload, $keyPurpose);
  $bytesWritten = 0;
  if ($encryptedReply !== '' && is_resource($socketConnection)) {
    $bytesWritten = @fwrite($socketConnection, $encryptedReply.PHP_EOL);
    if ($bytesWritten > 0) $ReplyWasSent = TRUE; }
  if (is_resource($socketConnection)) @fclose($socketConnection);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $socketConnection, $encryptedReply, $bytesWritten, $replyPayload, $keyPurpose);
  return $ReplyWasSent; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take a resource budget for an expensive operation & arm its return.
// / Accepts a human readable operation name used only for logging.
// / Returns TRUE when the operation may proceed.
// /
// / Every expensive operation takes a budget, not only conversion.
// / Tesseract on a large PDF, 7-Zip on a large folder & a ClamAV scan are each as heavy as a conversion.
// / An operation that takes nothing also counts for nothing, & a saturated host would report itself idle.
// / Every operation takes the same $DefaultConversionCost & $DefaultExpectedRuntime, however many an application has.
// / No measurement supports weighting them separately, & the per conversion limit table already gives finer control.
// / The runtime it takes is for what it does before its first command, & each command asks for its own, from HRConvert2 v4.5.1, as renewOperationBudget() says. It
// / asks for no more than --Maximum Expected Runtime--, so it is never refused for its time.
// / It fails open exactly as requestConversionBudget() does, which refuses instead when resource awareness is required.
function takeOperationBudget($operationName) {
  // / Set variables.
  global $BudgetToken, $BudgetTokenIsReleased, $BudgetReleaseIsArmed, $BudgetEnds, $DefaultConversionCost, $DefaultExpectedRuntime, $MaxExpectedRuntime, $Verbose, $EnableMemoryProtection;
  $BudgetWasApproved = FALSE;
  $firstRuntime = $askedAt = 0;
  $firstRuntime = min(max(1, (int)$DefaultExpectedRuntime), max(1, (int)$MaxExpectedRuntime));
  $askedAt = time();
  list ($BudgetWasApproved, $BudgetToken) = requestConversionBudget($DefaultConversionCost, $firstRuntime);
  // / Every message names the operation the same way, so $operationName is a bare noun &
  // / the sentence supplies the rest. A name of 'OCR operation' rendered 'The OCR operation
  // / operation holds', & an article written into the sentence rendered 'A OCR'.
  if (!$BudgetWasApproved) warningEntry('The '.$operationName.' operation was refused because the server is at its resource budget.');
  else {
    // / The token is out from here. Register its return before anything can die.
    // / Every one of these operations has a fatal exit between taking a budget & returning
    // / it, so the release cannot live only at the bottom of the caller's block.
    $BudgetTokenIsReleased = FALSE;
    $BudgetEnds = $askedAt + $firstRuntime;
    // / The return is armed once a process, because a workflow worker takes a budget for every file it converts.
    // / The guard inside releaseBudgetOnShutdown() returns whichever token is out when the process ends.
    if (empty($BudgetReleaseIsArmed)) {
      register_shutdown_function('releaseBudgetOnShutdown');
      $BudgetReleaseIsArmed = TRUE; }
    if ($Verbose) logEntry('The '.$operationName.' operation holds budget token '.$BudgetToken.'.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $firstRuntime, $askedAt, $operationName);
  return $BudgetWasApproved; }
// / -----------------------------------------------------------------------------------
// / A function to return a conversion budget token however the request ends.
// / Registered as a shutdown handler the moment a budget is approved, & also called
// / directly on the normal completion path. The guard makes it safe to run twice.
// /
// / A conversion has three fatal exits between taking a budget & returning it.
// / They are error 21, & errors 5002 & 5003 from the scan of the result.
// / Each halts through quickDie, so a release placed after the conversion would never be reached.
// / An unreturned token waits for findStaleWorkers(), which on a small host refuses the next conversion meanwhile.
// / A failed conversion is a normal outcome, so it returns what it borrowed on the way out, & the reaper stays a fallback.
// / PHP runs a registered shutdown function after die(), so this is reached from a fatal exit as well as a clean one.
// / It writes to the log & to the manager socket only, because the connection to the user is already closed.
function releaseBudgetOnShutdown() {
  // / Set variables.
  global $BudgetToken, $BudgetTokenIsReleased;
  $BudgetWasReleased = TRUE;
  // / Nothing is done when the token was already returned, or there was never one to return.
  // / The flag is set before the attempt, not after.
  // / A release that fails has already warned & handed the token to the reaper, so a second attempt would warn again.
  if (empty($BudgetTokenIsReleased) && isset($BudgetToken) && (string)$BudgetToken !== '') {
    $BudgetTokenIsReleased = TRUE;
    $BudgetWasReleased = releaseConversionBudget($BudgetToken); }
  return $BudgetWasReleased; }
// / -----------------------------------------------------------------------------------
// / A function to return the resource budget an operation took.
// / Accepts a human readable operation name used only for logging.
// / Returns TRUE when the release was acknowledged, or when there was nothing to release.
// / Safe to call when the budget was refused & safe to call twice, because the guard inside
// / releaseBudgetOnShutdown() is what decides whether there is anything to do.
function giveBackOperationBudget($operationName) {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  $BudgetWasReleased = releaseBudgetOnShutdown();
  // / releaseConversionBudget() has already warned if it could not deliver, so a failure
  // / here is noted at the normal activity tier only.
  if ($Verbose && !$BudgetWasReleased) logEntry('The '.$operationName.' operation budget token was not confirmed as returned. The reaper remains as the fallback.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $operationName);
  return $BudgetWasReleased; }
// / -----------------------------------------------------------------------------------
// / A function to have the listener let an operation run on for as long as what it does next may take, from HRConvert2 v4.5.1.
// / Accepts the seconds that may take, or 0 for something no limit ends. Returns the seconds until the listener would end the operation, or 0 where none would.
// /
// / An operation holds one budget for all its files, & the listener ends a worker that outlives the running time it was given. Nothing can say at its start how long
// / an operation will take, so until v4.5.1 each was ended about three minutes after it began, whatever --Maximum Per Conversion Runtime-- allowed its command.
// / Purple_Team NCR-0094 found it of a group of files being scanned, & NCR-0096 of everything else.
// / So the time is asked for as the operation goes. limitCommand() asks for a command's own time limit as it builds that command, renewCommandTime() asks for it again
// / where the command is run, & renewToolFolder() before the same command is run once more. A file taken in or placed asks for what copying it may take, as
// / copyingRuntime() says, & a command that has ended for --Default Expected Runtime--.
// / What was given is never taken back, so nothing is asked while enough of it is left. Half the grace period counts as left, so a group of small files asks seldom.
// / No more is given at once than --Maximum Expected Runtime--, whatever is asked for, & a command that may take longer is held to that by budgetCommandRuntime().
// / It is still one budget, so what the operation costs the server does not change.
function renewOperationBudget($secondsNeeded) {
  // / Set variables.
  global $BudgetToken, $BudgetTokenIsReleased, $BudgetEnds, $MaxExpectedRuntime, $WorkerStaleGracePeriod, $Verbose, $EnableMemoryProtection;
  $SecondsLeft = 0;
  $longestRuntime = $askedSeconds = $askedAt = $gracePeriod = $spareSeconds = 0;
  $allIsNeeded = FALSE;
  if (empty($BudgetTokenIsReleased) && isset($BudgetToken) && (string)$BudgetToken !== '') {
    $longestRuntime = max(1, (int)$MaxExpectedRuntime);
    $gracePeriod = max(0, (int)$WorkerStaleGracePeriod);
    // / What needs longer than may be given asks for all of it, from now, whatever is left.
    $allIsNeeded = ((int)$secondsNeeded < 1 or (int)$secondsNeeded > $longestRuntime);
    $askedSeconds = $allIsNeeded ? $longestRuntime : (int)$secondsNeeded;
    $spareSeconds = (int)floor($gracePeriod / 2);
    $askedAt = time();
    if (($allIsNeeded or (int)$BudgetEnds - $askedAt + $spareSeconds <= $askedSeconds) && requestRuntimeExtension((string)$BudgetToken, $askedSeconds, TRUE)) {
      $BudgetEnds = $askedAt + $askedSeconds;
      if ($Verbose) logEntry('The listener gave this operation '.$askedSeconds.' seconds from now.'); }
    // / They are counted from when it asked, as the listener counts them, so what a command is given does not turn on how soon the listener answered.
    $SecondsLeft = max(1, (int)$BudgetEnds - $askedAt + $gracePeriod); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $longestRuntime, $askedSeconds, $askedAt, $gracePeriod, $spareSeconds, $allIsNeeded, $secondsNeeded);
  return $SecondsLeft; }
// / -----------------------------------------------------------------------------------
// / A function to have the listener let a command take as long as its own time limit allows, from HRConvert2 v4.5.1.
// / Accepts whether the command is limited & its limit in seconds, in that order, as resolveConversionRuntime() finds them. Returns both, as they are to be used.
// / Where the listener gives an operation less than that, as a --Maximum Expected Runtime-- below the type's figure does, the command is limited to what it gives,
// / with the grace period. So it is the command that ends then, & what ran it goes on, says so & clears up after it. A worker the listener ends does none of that,
// / & leaves its command running with nobody to wait for it. Purple_Team NCR-0090 & NCR-0096.
// / $CommandRuntime keeps the limit, 0 for none, for another run of the same command, $CommandLimit the one it was given & $CommandIsCutShort whether that is the
// / listener's, because it was the shorter.
function budgetCommandRuntime($runtimeIsLimited, $runtimeSeconds) {
  // / Set variables.
  global $CommandRuntime, $CommandLimit, $CommandIsCutShort, $Verbose, $EnableMemoryProtection;
  $RuntimeIsLimited = (bool)$runtimeIsLimited;
  $RuntimeSeconds = (int)$runtimeSeconds;
  $secondsLeft = 0;
  $CommandRuntime = $RuntimeIsLimited ? $RuntimeSeconds : 0;
  $secondsLeft = renewOperationBudget($CommandRuntime);
  $CommandIsCutShort = ($secondsLeft > 0 && (!$RuntimeIsLimited or $RuntimeSeconds > $secondsLeft));
  if ($CommandIsCutShort) {
    list ($RuntimeIsLimited, $RuntimeSeconds) = array(TRUE, $secondsLeft);
    if ($Verbose) logEntry('Conversion Time Limit: '.$RuntimeSeconds.' seconds, which is all the listener gives an operation for one command. '.describeRuntimeLimit()); }
  $CommandLimit = $RuntimeIsLimited ? $RuntimeSeconds : 0;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $secondsLeft, $runtimeIsLimited, $runtimeSeconds);
  return array($RuntimeIsLimited, $RuntimeSeconds); }
// / -----------------------------------------------------------------------------------
// / A function to have the listener let a command run that was built a while ago, from HRConvert2 v4.5.1.
// / Accepts the command, as sandboxCommand() returned it, with anything a pipeline put before or after it. Returns what renewOperationBudget() does.
// / limitCommand() asks as it builds a command, & most are run at once. A pipeline that builds several before it runs the first, as the Data pipeline does, or runs
// / one more than once, has less of that left for each, so the functions that run a pipeline's commands ask again as they do.
// / How long the command may take is what limitCommand() wrote in front of it. One it wrote nothing in front of has no limit, & asks for all that may be given.
function renewCommandTime($command) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SecondsLeft = 0;
  $limitMatch = array();
  if (preg_match('/(?:^|\s)\'[^\']*\/timeout\' ([0-9]+) /', (string)$command, $limitMatch) !== 1) $limitMatch = array('', '0');
  $SecondsLeft = renewOperationBudget((int)$limitMatch[1]);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $limitMatch, $command);
  return $SecondsLeft; }
// / -----------------------------------------------------------------------------------
// / A function to say which setting held the last command to its time, from HRConvert2 v4.5.1.
// / Accepts nothing. Returns a sentence for the log, naming what an administrator raises to give such a command longer.
function describeRuntimeLimit() {
  // / Set variables.
  global $CommandIsCutShort;
  $LimitSentence = !empty($CommandIsCutShort) ? '--Maximum Expected Runtime-- gives it less than --Maximum Per Conversion Runtime-- allows its type. Raise the first to the longest time any type is allowed.'
    : '--Maximum Per Conversion Runtime-- sets how long each type of conversion may run.';
  return $LimitSentence; }
// / -----------------------------------------------------------------------------------
// / A function to say how long the last command was given & which setting gave it that, for a pipeline that says so in words of its own, from HRConvert2 v4.5.1.
// / Accepts nothing. Returns the seconds, 0 where it had no limit, & the setting's name as config.php gives it, in that order.
function lastCommandLimit() {
  // / Set variables.
  global $CommandLimit, $CommandIsCutShort;
  $LimitSeconds = (int)$CommandLimit;
  $LimitSetting = !empty($CommandIsCutShort) ? '--Maximum Expected Runtime--' : '--Maximum Per Conversion Runtime--';
  return array($LimitSeconds, $LimitSetting); }
// / -----------------------------------------------------------------------------------
// / A function to say how long an operation may need to take a file in or to place it, from HRConvert2 v4.5.1.
// / Accepts the file's path. Returns the seconds, which are --Default Expected Runtime-- or one for each MiB, whichever is more.
// / A file is copied into a session's temporary folder, & on to a tool's, & an output to a disk a signed in user's files are on. A disk slow enough to copy one
// / MiB in a second is slower than any this has run on, so a copy that is still being made is not ended for its time.
function copyingRuntime($filePath) {
  // / Set variables.
  global $DefaultExpectedRuntime, $EnableMemoryProtection;
  $CopyingSeconds = max(1, (int)$DefaultExpectedRuntime);
  $fileStatus = array();
  clearstatcache(TRUE, (string)$filePath);
  $fileStatus = @stat((string)$filePath);
  if (is_array($fileStatus)) $CopyingSeconds = max($CopyingSeconds, (int)ceil((int)$fileStatus['size'] / 1048576));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $fileStatus, $filePath);
  return $CopyingSeconds; }
// / -----------------------------------------------------------------------------------
// / A function to say whether a name is that of a pipeline this application accepts, from v5.1.8.
// / Accepts the name. Returns TRUE where the contract's $EngineAcceptedPipelines names it.
// / A name is kept & drawn only where it is one of the contract's own, so nothing anybody else wrote is ever taken for one.
function pipelineNameIsKnown($pipelineName) {
  // / Set variables.
  global $EngineAcceptedPipelines, $EnableMemoryProtection;
  $NameIsKnown = (is_string($pipelineName) && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/D', $pipelineName) === 1 && isset($EngineAcceptedPipelines) && is_array($EngineAcceptedPipelines) && isset($EngineAcceptedPipelines[$pipelineName]));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineName);
  return $NameIsKnown; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to tell the listener which pipeline this job runs now, from v5.1.8.
// / Accepts the pipeline's name. Returns whether the listener was told.
// / A job takes its budget before its pipeline is chosen & may run several, so the Pipeline Core calls this as each begins.
// / It is a notice, so the job waits for nobody, & a listener that never reads it costs the job nothing. The Request Manager hands it on.
// / Nothing is sent where the job holds no budget, where the listener was told the same name last, or where the listener is still running an
// / earlier release, which would warn of a request it does not know each time.
function nameRunningJob($pipelineName) {
  // / Set variables.
  global $BudgetToken, $BudgetTokenIsReleased, $ListenerTakesNames, $JobNameGiven, $EnableMemoryProtection;
  $ListenerWasTold = FALSE;
  if (isset($BudgetToken) && (string)$BudgetToken !== '' && empty($BudgetTokenIsReleased) && !empty($ListenerTakesNames) && $JobNameGiven !== $pipelineName && pipelineNameIsKnown($pipelineName)) {
    $JobNameGiven = $pipelineName;
    $ListenerWasTold = sendManagerNotice(buildManagerSocketPath('request-manager'), array('RequestType' => 'name', 'BudgetToken' => (string)$BudgetToken, 'PipelineName' => $pipelineName), 'worker'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / What the job is called is kept as a copy, so this purge reaches no other.
  purgeSensitiveMemory($EnableMemoryProtection, $pipelineName);
  return $ListenerWasTold; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to gather how this job's work ended, to go with the budget it hands back, from v5.1.8.
// / Accepts nothing. Returns Done, Failed, FellBack & GateRefused, each a count.
// / The Pipeline Core counts them, in $JobOutcomes, as it judges each conversion & operation. One that had begun & was not judged when the
// / budget goes back was cut short, as one PHP died in is, so it is counted as failed.
// / The counts begin again here, whether or not the listener answers, because a count may be lost & is never given twice.
function takeJobOutcomes() {
  // / Set variables.
  global $JobOutcomes, $EnableMemoryProtection;
  $GatheredOutcomes = array();
  $outcomeName = '';
  foreach (array('Done', 'Failed', 'FellBack', 'GateRefused') as $outcomeName) $GatheredOutcomes[$outcomeName] = max(0, (int)($JobOutcomes[$outcomeName] ?? 0));
  $GatheredOutcomes['Failed'] = $GatheredOutcomes['Failed'] + max(0, (int)($JobOutcomes['Begun'] ?? 0));
  $JobOutcomes = array();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $GatheredOutcomes is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $outcomeName);
  return $GatheredOutcomes; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The conversion budget clients.
// / Asking for a budget, extending one & handing it back are one conversation, so they sit with the protocol they speak.
// / A manager runs as its own process & is never loaded in a request, so they cannot live in one.
// / Nothing in them knows what a conversion is. They send a message & read a reply.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to request permission to consume resources before a conversion begins.
// / Accepts the conversion cost & the expected runtime in seconds.
// / Returns an approval boolean & the issued budget token, in that order.
// / This FAILS OPEN. When resource awareness is unavailable the request is approved & the
// / core behaves exactly as it did before this component existed.
// / An application that requires resource awareness fails closed instead when the listener does
// / not answer, because a conversion nothing accounted for is what that setting refuses.
function requestConversionBudget($conversionCost, $expectedRuntime) {
  // / Set variables.
  global $ResourceAwarenessActive, $ManagerSocketTimeout, $EffectiveConversionLimits, $ListenerTakesNames, $JobNameGiven, $EnableMemoryProtection, $Verbose, $ConvertLoc;
  $BudgetWasApproved = $ListenerTakesNames = FALSE;
  $BudgetToken = $JobNameGiven = '';
  $requestPayload = $replyPayload = array();
  $messageWasDelivered = $awarenessIsRequired = FALSE;
  $requestSocket = '';
  $awarenessIsRequired = (bool)applicationSetting('RequireResourceAwareness', FALSE);
  if (!$ResourceAwarenessActive) $BudgetWasApproved = TRUE;
  else {
    $requestSocket = buildManagerSocketPath('request-manager');
    // / The data location is the one this session writes to, so the listener can refuse work on a disk within its reserve.
    $requestPayload = array(
      'RequestType' => 'budget',
      'ConversionCost' => (int)$conversionCost,
      'ExpectedRuntime' => (int)$expectedRuntime,
      'ConvertLoc' => (string)$ConvertLoc,
      'QuotaOwner' => storageQuotaOwner(),
      'WorkerPid' => getmypid());
    // / The worker waits longer than the chain it is waiting on. The request crosses three
    // / processes & each inner hop waits less than the one outside it, so a slow manager
    // / times out inside rather than leaving the worker with half an answer.
    list ($messageWasDelivered, $replyPayload) = sendManagerMessage($requestSocket, $requestPayload, 'worker', (int)$ManagerSocketTimeout * 3);
    // / A listener that cannot be reached must not stop a conversion that would have run, unless
    // / the application requires resource awareness.
    if (!$messageWasDelivered) {
      warningEntry('The Core Manager listener did not answer a budget request. '.($awarenessIsRequired ? 'Resource awareness is required, so the conversion was refused.' : 'Proceeding without resource awareness.'));
      $BudgetWasApproved = !$awarenessIsRequired; }
    // / A delivered message with no usable reply is a listener that is slow or broken rather
    // / than a budget that declined. Only an explicit answer refuses a conversion, unless the
    // / application requires resource awareness.
    else if (!isset($replyPayload['Approved'])) {
      warningEntry('The Core Manager listener returned no usable answer to a budget request. '.($awarenessIsRequired ? 'Resource awareness is required, so the conversion was refused.' : 'Proceeding without resource awareness.'));
      $BudgetWasApproved = !$awarenessIsRequired; }
    else if ($replyPayload['Approved'] === TRUE) {
      $BudgetWasApproved = TRUE;
      $BudgetToken = isset($replyPayload['BudgetToken']) ? (string)$replyPayload['BudgetToken'] : '';
      // / A listener says whether it takes a job's name, from v5.1.8, because one still running an earlier release does not.
      $ListenerTakesNames = (isset($replyPayload['TakesNames']) && $replyPayload['TakesNames'] === TRUE);
      // / The listener scales the configured maxima against current load & hands back the
      // / table this session converts under. It is used for every file in this request.
      if (isset($replyPayload['Limits']) && is_array($replyPayload['Limits'])) $EffectiveConversionLimits = $replyPayload['Limits']; 
      if ($Verbose) logEntry('Worker '.getmypid().' was granted budget token '.$BudgetToken.'.'); }
    else logEntry('A conversion was refused by the resource budget. '.(isset($replyPayload['Reason']) && $replyPayload['Reason'] !== '' ? $replyPayload['Reason'] : 'No reason was supplied.')); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $requestPayload, $replyPayload, $messageWasDelivered, $awarenessIsRequired, $requestSocket, $conversionCost, $expectedRuntime);
  return array($BudgetWasApproved, $BudgetToken); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to ask the listener whether a write that takes no budget may go ahead.
// / Accepts the data location the write goes to & the bytes it would write, in that order.
// / Returns whether it may & the reason it may not, in that order.
// / An upload takes no budget, because it is the network that limits it & not the processor.
// / It still writes, so it asks before it does, & the listener refuses one that would leave the disk within its reserve.
// / This fails open, as a budget request does. With no listener nothing is measured & every write may go ahead.
// / An answer that measured nothing is no answer, so a listener started before storage requests refuses nothing either.
// / A command line invocation never asks, because administrative work must not wait on a listener that may not be running.
// / An application that requires resource awareness fails closed instead when the listener does not answer.
function requestStorageSpace($dataLocation, $requestedBytes) {
  // / Set variables.
  global $ResourceAwarenessActive, $RunningFromCLI, $ManagerSocketTimeout, $EnableMemoryProtection, $Verbose;
  $StorageWasGranted = FALSE;
  $StorageReason = '';
  $requestPayload = $replyPayload = array();
  $messageWasDelivered = $awarenessIsRequired = FALSE;
  $awarenessIsRequired = (bool)applicationSetting('RequireResourceAwareness', FALSE);
  if (!$ResourceAwarenessActive or $RunningFromCLI) $StorageWasGranted = TRUE;
  else {
    $requestPayload = array('RequestType' => 'storage', 'ConvertLoc' => (string)$dataLocation, 'RequestedBytes' => max(0, (int)$requestedBytes), 'QuotaOwner' => storageQuotaOwner(), 'WorkerPid' => getmypid());
    list ($messageWasDelivered, $replyPayload) = sendManagerMessage(buildManagerSocketPath('request-manager'), $requestPayload, 'worker', (int)$ManagerSocketTimeout * 3);
    if (!$messageWasDelivered or !isset($replyPayload['Approved'])) {
      warningEntry('The Core Manager listener did not answer a storage request. '.($awarenessIsRequired ? 'Resource awareness is required, so the write was refused.' : 'Proceeding without resource awareness.'));
      $StorageWasGranted = !$awarenessIsRequired;
      if ($awarenessIsRequired) $StorageReason = 'The listener did not answer, & resource awareness is required.'; }
    // / Every answer the Resource Manager gives a storage request names the disk's state.
    // / An answer that names none measured nothing, & is treated as no answer.
    // / A listener still running a release from before storage requests answers this way, because its Request Manager refuses a type it does not know.
    // / A drop in leaves that listener running until it is restarted, & an upload must not be refused for it meanwhile.
    else if (!isset($replyPayload['StorageState'])) {
      warningEntry('The Core Manager listener answered a storage request without measuring the disk. A listener still running a release from before storage requests answers this way until it is restarted. It said: '.((isset($replyPayload['Reason']) && is_string($replyPayload['Reason']) && $replyPayload['Reason'] !== '') ? $replyPayload['Reason'] : 'No reason was supplied.').' '.($awarenessIsRequired ? 'Resource awareness is required, so the write was refused.' : 'Proceeding without resource awareness.'));
      $StorageWasGranted = !$awarenessIsRequired;
      if ($awarenessIsRequired) $StorageReason = 'The listener did not measure the disk, & resource awareness is required.'; }
    else if ($replyPayload['Approved'] === TRUE) {
      $StorageWasGranted = TRUE;
      if ($Verbose) logEntry('Worker '.getmypid().' was granted storage for '.max(0, (int)$requestedBytes).' byte(s).'); }
    else $StorageReason = (isset($replyPayload['Reason']) && is_string($replyPayload['Reason']) && $replyPayload['Reason'] !== '') ? $replyPayload['Reason'] : 'No reason was supplied.'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $requestPayload, $replyPayload, $messageWasDelivered, $awarenessIsRequired, $dataLocation, $requestedBytes);
  return array($StorageWasGranted, $StorageReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the owner a write is charged to.
// / Accepts no arguments.
// / Returns the owner, or an empty string for a request nobody has signed in to.
// / The owner is the signed in account's record name, which names nobody, & the Authentication Core sets it when a key signs a request in.
// / The listener charges an owner's writes against their quota, & charges an anonymous write to nobody.
function storageQuotaOwner() {
  // / Set variables.
  global $SignedInAccount;
  $QuotaOwner = (isset($SignedInAccount) && is_array($SignedInAccount) && isset($SignedInAccount['Name']) && is_string($SignedInAccount['Name'])) ? $SignedInAccount['Name'] : '';
  return $QuotaOwner; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this installation has accounts.
// / Accepts nothing. Returns TRUE where this application offers them & its administrator turned them on.
// / A capability a missing Engine configuration leaves unset counts as on, as every other capability does, & the administrator still decides.
function authenticationIsOn() {
  // / Set variables.
  global $EngineEnableAuthentication;
  $AuthenticationIsOn = ((!isset($EngineEnableAuthentication) or $EngineEnableAuthentication === TRUE) && applicationSetting('EnableAuthentication', FALSE) === TRUE);
  return $AuthenticationIsOn; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load the Authentication Core & the Email Core, where this installation has accounts.
// / Accepts whether to load them where accounts are off, as --account does so an administrator may prepare accounts first.
// / Returns whether the Authentication Core is loaded & whether the Email Core is, in that order.
// / Each is pinned exactly by the application, as every Engine core is, & verifyCoreComponent() names what was refused & why.
// / The Authentication Core goes on without the Email Core, because signing in needs no email. It warns every time an email is not sent.
function loadAuthenticationCores($loadWhenOff) {
  // / Set variables.
  global $RequiredAuthenticationCoreVersion, $RequiredEmailCoreVersion, $AuthenticationCoreActive, $EmailCoreActive, $EnableMemoryProtection;
  $authenticationVersion = $emailVersion = '';
  if (!isset($AuthenticationCoreActive) or !is_bool($AuthenticationCoreActive)) $AuthenticationCoreActive = FALSE;
  if (!isset($EmailCoreActive) or !is_bool($EmailCoreActive)) $EmailCoreActive = FALSE;
  if (($loadWhenOff === TRUE or authenticationIsOn()) && !$AuthenticationCoreActive) {
    list ($AuthenticationCoreActive, $authenticationVersion) = verifyCoreComponent('Authentication Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'authenticationCore.php', 'AuthenticationCoreVersion', (string)$RequiredAuthenticationCoreVersion);
    list ($EmailCoreActive, $emailVersion) = verifyCoreComponent('Email Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'emailCore.php', 'EmailCoreVersion', (string)$RequiredEmailCoreVersion); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationVersion, $emailVersion, $loadWhenOff);
  return array($AuthenticationCoreActive, $EmailCoreActive); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load the Page Core, which builds a page for a browser from an interface's components, from v5.0.0.
// / Accepts nothing. Returns whether it is loaded.
// / An application that serves pages pins it via $RequiredPageCoreVersion, as every Engine core is pinned, & calls this as it
// / decides to draw a page. It is loaded once, & verifyCoreComponent() names what was refused & why.
// / An application that pins none serves no page through it, & asking is a warning, because the application asked for a page.
function loadPageCore() {
  // / Set variables.
  global $RequiredPageCoreVersion, $PageCoreActive, $EnableMemoryProtection;
  $pageCoreVersion = '';
  if (!isset($PageCoreActive) or !is_bool($PageCoreActive)) $PageCoreActive = FALSE;
  if (!$PageCoreActive && isset($RequiredPageCoreVersion) && is_string($RequiredPageCoreVersion) && trim($RequiredPageCoreVersion) !== '') list ($PageCoreActive, $pageCoreVersion) = verifyCoreComponent('Page Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'pageCore.php', 'PageCoreVersion', (string)$RequiredPageCoreVersion);
  else if (!$PageCoreActive) warningEntry('A page was asked for & this application pins no Page Core, so no page can be drawn through it.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pageCoreVersion);
  return array($PageCoreActive); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this application offers its users libraries to keep files in, from v5.0.0.
// / Accepts nothing. Returns TRUE where its contract turns storage on & it pins a Storage Core.
// / A capability a missing Engine configuration leaves unset counts as on, as every other capability does, & an application that pins
// / no Storage Core offers none, whatever its contract says. Whether accounts are on is storageIsOn()'s to say.
function storageIsOffered() {
  // / Set variables.
  global $EngineEnableStorage, $RequiredStorageCoreVersion;
  $StorageIsOffered = ((!isset($EngineEnableStorage) or $EngineEnableStorage === TRUE) && isset($RequiredStorageCoreVersion) && is_string($RequiredStorageCoreVersion) && trim($RequiredStorageCoreVersion) !== '');
  return $StorageIsOffered; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this installation keeps its users' files in libraries, from v5.0.0.
// / Accepts nothing. Returns TRUE where the application offers libraries & accounts are on, because a library is kept for a signed in user.
function storageIsOn() {
  // / Set variables.
  $StorageIsOn = (storageIsOffered() && authenticationIsOn());
  return $StorageIsOn; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load the Storage Core, which keeps signed in users' files in libraries, from v5.0.0.
// / Accepts whether to load it where accounts are off, as removing an account & -v do, so a library is never left unreached.
// / Returns whether it is loaded. It is loaded once, at the version the application pins, as every Engine core is, & verifyCoreComponent()
// / names what was refused & why. An application that offers no libraries never loads it.
function loadStorageCore($loadWhenOff) {
  // / Set variables.
  global $RequiredStorageCoreVersion, $StorageCoreActive, $EnableMemoryProtection;
  $storageCoreVersion = '';
  if (!isset($StorageCoreActive) or !is_bool($StorageCoreActive)) $StorageCoreActive = FALSE;
  if (!$StorageCoreActive && (storageIsOn() or ($loadWhenOff === TRUE && storageIsOffered()))) list ($StorageCoreActive, $storageCoreVersion) = verifyCoreComponent('Storage Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'storageCore.php', 'StorageCoreVersion', (string)$RequiredStorageCoreVersion);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageCoreVersion, $loadWhenOff);
  return array($StorageCoreActive); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this application can keep what its libraries hold encrypted, from v5.1.0.
// / Accepts nothing. Returns TRUE where it offers libraries & pins an Encryption Core.
// / An application that pins none offers no encryption, & a library its administrator puts at the install level is never written.
function encryptionIsOffered() {
  // / Set variables.
  global $RequiredEncryptionCoreVersion;
  $EncryptionIsOffered = (storageIsOffered() && isset($RequiredEncryptionCoreVersion) && is_string($RequiredEncryptionCoreVersion) && trim($RequiredEncryptionCoreVersion) !== '');
  return $EncryptionIsOffered; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a library an administrator listed keeps its files encrypted, or may once its users choose, from
// / v5.1.0. Accepts nothing. Returns TRUE where the Storage Core says one is at, or lets its users raise it to, the install or
// / the user level, as storageLibraryEncrypts() says. Only the settings are read, so root may ask, & nothing is made or logged.
function libraryNeedsDataKey() {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyIsNeeded = FALSE;
  $storageIsLoaded = $settingsAreWhole = FALSE;
  $storageSettings = $libraryRecord = array();
  if (storageIsOffered()) list ($storageIsLoaded) = loadStorageCore(TRUE);
  if ($storageIsLoaded && function_exists('storageSettings') && function_exists('storageLibraryEncrypts')) list ($storageSettings, $settingsAreWhole) = storageSettings(FALSE);
  foreach ((array)($storageSettings['Libraries'] ?? array()) as $libraryRecord) if (storageLibraryEncrypts($libraryRecord)) $KeyIsNeeded = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyIsNeeded is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $storageIsLoaded, $settingsAreWhole, $storageSettings, $libraryRecord);
  return $KeyIsNeeded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load the Encryption Core, which encrypts what a library at the install level keeps, from v5.1.0.
// / Accepts nothing. Returns whether it is loaded. It is loaded once, at the version the application pins, as every Engine core is,
// / & verifyCoreComponent() names what was refused & why. The Storage Core asks for it where a library needs it, & -fp & -v ask for it.
// / It is tried once in a process, because the Storage Core asks for it for every file it lists or sends, & a core that was refused
// / once is refused every time, so a listing would otherwise log the same warning for each of its files.
function loadEncryptionCore() {
  // / Set variables.
  global $RequiredEncryptionCoreVersion, $EncryptionCoreActive, $EncryptionCoreTried, $EnableMemoryProtection;
  $encryptionCoreVersion = '';
  if (!isset($EncryptionCoreActive) or !is_bool($EncryptionCoreActive)) $EncryptionCoreActive = FALSE;
  if (!isset($EncryptionCoreTried) or !is_bool($EncryptionCoreTried)) $EncryptionCoreTried = FALSE;
  if (!$EncryptionCoreActive && !$EncryptionCoreTried && encryptionIsOffered()) {
    $EncryptionCoreTried = TRUE;
    list ($EncryptionCoreActive, $encryptionCoreVersion) = verifyCoreComponent('Encryption Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'encryptionCore.php', 'EncryptionCoreVersion', (string)$RequiredEncryptionCoreVersion); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionCoreVersion);
  return array($EncryptionCoreActive); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the folder libraries are kept in, from v5.0.0.
// / Accepts nothing. Returns TRUE where it was named.
// / It is Libraries in the data location, beside Accounts & Users, & is named whether or not storage is on, as the kernel names every
// / data location. An application that offers libraries declares LibraryLoc in its contract with the web role, so -fp makes it & gives it
// / to the web server account, & maps LibraryLocation to it, so the Storage Core reads it as it reads every setting.
function establishStorageLocation() {
  // / Set variables.
  global $DataRootLoc, $LibraryLoc;
  $LocationIsNamed = FALSE;
  $LibraryLoc = ((string)$DataRootLoc !== '') ? rtrim((string)$DataRootLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Libraries' : '';
  $LocationIsNamed = ($LibraryLoc !== '');
  return $LocationIsNamed; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to answer a request that asks a library for something, from v5.0.0.
// / Accepts nothing. Returns answered where it was answered, & an empty string where the request did not ask or libraries are off.
// / A request asks by sending StorageAction, & is answered with what the library says & nothing drawn, signed in or not, so the script
// / that asked can always read what happened. A Storage Core that could not be loaded answers nothing, & the page is drawn as it would
// / have been, which the script reads as no answer.
function answerStorageWhenAsked() {
  // / Set variables.
  global $RunningFromCLI, $EnableMemoryProtection;
  $EngineAnswer = '';
  $storageIsLoaded = FALSE;
  if ($RunningFromCLI !== TRUE && isset($_POST['StorageAction']) && storageIsOn()) list ($storageIsLoaded) = loadStorageCore(FALSE);
  if ($storageIsLoaded && function_exists('answerStorageRequest')) $EngineAnswer = answerStorageRequest();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageIsLoaded);
  return $EngineAnswer; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this application offers apps, from v5.1.7.
// / Accepts nothing. Returns TRUE where it pins an App Core, as an application that pins a Gate Core offers the gate.
// / Which apps it offers is its contract's to say, in $EngineAcceptedApps, & the App Core's getAcceptedApps() reads them.
function appsAreOffered() {
  // / Set variables.
  global $RequiredAppCoreVersion;
  $AppsAreOffered = (isset($RequiredAppCoreVersion) && is_string($RequiredAppCoreVersion) && trim($RequiredAppCoreVersion) !== '');
  return $AppsAreOffered; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load the App Core, which serves the apps the application offers, from v5.1.7.
// / Accepts nothing. Returns whether it is loaded. It is loaded once, at the version the application pins, as every Engine core is, &
// / verifyCoreComponent() names what was refused & why. An application that offers no apps never loads it.
function loadAppCore() {
  // / Set variables.
  global $RequiredAppCoreVersion, $AppCoreActive, $EnableMemoryProtection;
  $appCoreVersion = '';
  if (!isset($AppCoreActive) or !is_bool($AppCoreActive)) $AppCoreActive = FALSE;
  if (!$AppCoreActive && appsAreOffered()) list ($AppCoreActive, $appCoreVersion) = verifyCoreComponent('App Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'appCore.php', 'AppCoreVersion', (string)$RequiredAppCoreVersion);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $appCoreVersion);
  return array($AppCoreActive); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to answer a request for one of an app's files, from v5.1.7.
// / Accepts nothing. Returns answered where it was answered, & an empty string where the request did not ask or apps are not offered.
// / A request asks by naming AppFile in its address, & is answered by the App Core with the file or why it was not sent, signed in or
// / not, because an app's files are code, as an interface's are, & hold nothing of anybody's. An App Core that could not be loaded is
// / answered 503 in one sentence of plain text, so a frame never shows a page of the application in place of an app. The sanity check
// / answerAppFileRequest() hands back is consumed here, & one that fails is a warning, because the file was not sent whole.
function answerAppWhenAsked() {
  // / Set variables.
  global $RunningFromCLI, $EnableMemoryProtection;
  $EngineAnswer = '';
  $appCoreIsLoaded = $answerIsJudged = FALSE;
  if ($RunningFromCLI !== TRUE && isset($_GET['AppFile']) && appsAreOffered()) {
    list ($appCoreIsLoaded) = loadAppCore();
    if ($appCoreIsLoaded && function_exists('answerAppFileRequest')) list ($EngineAnswer, $answerIsJudged) = answerAppFileRequest();
    else {
      $EngineAnswer = 'answered';
      warningEntry('An app\'s file was asked for & the App Core could not be loaded, so it was answered unavailable. Run -v to see why.');
      if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Content-Type-Options: nosniff'); }
      print('This app is unavailable. Its administrator\'s log says why.'.PHP_EOL); }
    if ($appCoreIsLoaded && !$answerIsJudged) warningEntry('One of an app\'s files was not sent whole.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $appCoreIsLoaded, $answerIsJudged);
  return $EngineAnswer; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to sweep the trash & the unfinished uploads of every library, where libraries are on & a sweep is due, from v5.0.0.
// / Accepts the fewest seconds since the last sweep. Returns how many entries were removed.
// / Only a web request served as the web server account sweeps, because the libraries are that account's, as sweepAccountsWhenDue()
// / says of accounts, & root never works by path inside a folder another account can change.
function sweepStorageWhenDue($sweepInterval) {
  // / Set variables.
  global $CurrentUser, $ApacheUser, $RunningAsRoot, $RunningFromCLI, $EnableMemoryProtection;
  $EntriesRemoved = 0;
  $storageIsLoaded = $sweepRan = FALSE;
  if (storageIsOn() && $RunningFromCLI !== TRUE && $RunningAsRoot !== TRUE && (string)$CurrentUser !== '' && (string)$CurrentUser === (string)$ApacheUser) list ($storageIsLoaded) = loadStorageCore(FALSE);
  if ($storageIsLoaded && function_exists('sweepStorageIfDue')) list ($sweepRan, $EntriesRemoved) = sweepStorageIfDue((int)$sweepInterval);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageIsLoaded, $sweepRan, $sweepInterval);
  return $EntriesRemoved; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away the space a removed account kept in every personal library, from v5.0.0.
// / Accepts the account's folder, its random identifier. Returns TRUE when none is left, or where this application offers no libraries.
// / The Authentication Manager calls it as an administrator removes the account, so what the user kept goes with them wherever accounts
// / are now on or off. A Storage Core that could not be loaded leaves every space where it is, & that is a warning.
function removeAccountLibraries($accountFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LibrariesWereRemoved = TRUE;
  $storageIsLoaded = FALSE;
  if (storageIsOffered()) list ($storageIsLoaded) = loadStorageCore(TRUE);
  if ($storageIsLoaded && function_exists('removeAccountStorage')) $LibrariesWereRemoved = removeAccountStorage($accountFolder);
  else if (storageIsOffered()) {
    $LibrariesWereRemoved = FALSE;
    warningEntry('What a removed account kept in its libraries was left where it is, because the Storage Core could not be loaded.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageIsLoaded, $accountFolder);
  return $LibrariesWereRemoved; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make sure a folder an application keeps to itself is there, & is root's alone, from v4.3.1.
// / Accepts the folder. Returns whether it is & the reason it is not, in that order.
// / -fp makes each folder the contract gives the root-only role. One that is missing is made here, 0700, so a command run before
// / -fp still has somewhere to work, but only below a folder nothing but root can change.
// / A folder that exists is never changed here, because giving a location its owner & its mode is -fp's to do.
// / It was HRProtect's until v4.3.1. It makes the Event Core's folder, & an application may use it for a folder of its own.
function claimPrivateFolder($folderPath) {
  // / Set variables.
  global $RunningAsRoot, $EnableMemoryProtection;
  $FolderIsPrivate = $parentIsTrusted = FALSE;
  $FolderNotice = $resolvedParent = $trustNotice = '';
  $folderStatus = array();
  $folderPath = rtrim((string)$folderPath, DIRECTORY_SEPARATOR);
  list ($parentIsTrusted, $resolvedParent, $trustNotice) = pathIsTrustedByRoot(dirname($folderPath));
  if ($RunningAsRoot && $parentIsTrusted && $resolvedParent === dirname($folderPath) && !file_exists($folderPath) && !is_link($folderPath)) @mkdir($folderPath, 0700);
  clearstatcache(TRUE, $folderPath);
  $folderStatus = @lstat($folderPath);
  if (!$RunningAsRoot) $FolderNotice = 'Only root keeps a folder to itself.';
  else if (!$parentIsTrusted or $resolvedParent !== dirname($folderPath)) $FolderNotice = 'Another account could replace '.$folderPath.'. '.$trustNotice;
  else if (!is_array($folderStatus) or ((int)$folderStatus['mode'] & 0170000) !== 0040000) $FolderNotice = $folderPath.' is not a folder & could not be made.';
  else if ((int)$folderStatus['uid'] !== 0 or ((int)$folderStatus['mode'] & 0077) !== 0) $FolderNotice = $folderPath.' can be opened by an account other than root. Run -fp as root.';
  else $FolderIsPrivate = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $parentIsTrusted, $resolvedParent, $trustNotice, $folderStatus, $folderPath);
  return array($FolderIsPrivate, $FolderNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say where the Event Core stands, without loading it, from v4.3.1.
// / Accepts nothing. Returns its state, the version it reports & what an administrator should be told, in that order.
// /   off        --Record Events-- is FALSE. Nothing is recorded or read, & a command that only records says nothing about it.
// /   detached   Resources/Engine/Cores/eventCore.php is not installed.
// /   refused    It is installed, & it reports no version or one the application does not pin.
// /   ready      It is installed & it is the version the application pins.
// / The version is read by the kernel's readComponentVersion(), so nothing of the file is executed.
// / -v asks this, & so does loadEventCore() before it loads anything. A fifth state, unable, is loadEventCore()'s to find.
// / It was HRProtect's until v4.3.1. An application that pins no version of the core is told so, from v4.3.1.
function eventCoreStanding() {
  // / Set variables.
  global $RecordEvents, $RequiredEventCoreVersion, $EnableMemoryProtection;
  $CoreState = 'ready';
  $CoreVersion = $CoreNotice = '';
  $pinnedVersion = '';
  $pinnedVersion = ltrim(trim((string)$RequiredEventCoreVersion), 'vV');
  $CoreVersion = readComponentVersion('Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'eventCore.php', 'EventCoreVersion');
  if (!isset($RecordEvents) or !$RecordEvents) {
    $CoreState = 'off';
    $CoreNotice = '--Record Events-- is FALSE in config.php.'; }
  else if ($CoreVersion === 'not installed') {
    $CoreState = 'detached';
    $CoreNotice = 'Resources/Engine/Cores/eventCore.php is not installed.'; }
  else if ($CoreVersion === 'no version') {
    $CoreState = 'refused';
    $CoreNotice = 'It reports no version.'; }
  else if ($pinnedVersion === '') {
    $CoreState = 'refused';
    $CoreNotice = 'The application pins no version of it.'; }
  else if ($CoreVersion !== $pinnedVersion) {
    $CoreState = 'refused';
    $CoreNotice = 'It reports v'.$CoreVersion.' & the application requires v'.$pinnedVersion.'.'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pinnedVersion);
  return array($CoreState, $CoreVersion, $CoreNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load the Event Core, & to make sure the folder it keeps the record in is root's alone, from v4.3.1.
// / Accepts nothing. Returns whether an event can be kept or read, the state of the core & what an administrator should be told, in that order.
// / It is decided once for a command, in $EventCoreState, so a command with a thousand events to keep asks once.
// / The core is loaded by the kernel's verifyCoreComponent(), which reads its version again & refuses a mismatch.
// / A core that is ready with a folder that cannot be made root's alone is the state unable, & so is one in a command that is not root's.
// / Where the core is neither ready nor switched off, a warning says once that this command neither writes to the event record nor reads it.
// / Nothing fails because of it. A command does its work & reports it exactly as it would have.
// / It sets $EventCoreState & $EventCoreNotice itself the first time it is asked, as loadAuthenticationCores() sets its own.
function loadEventCore() {
  // / Set variables.
  global $EventCoreState, $EventCoreNotice, $EventLoc, $RequiredEventCoreVersion, $EnableMemoryProtection;
  $EventCoreIsReady = $coreIsLoaded = $folderIsPrivate = FALSE;
  $coreState = $coreVersion = $coreNotice = $loadedVersion = $folderNotice = '';
  if (!isset($EventCoreState) or !is_string($EventCoreState)) $EventCoreState = '';
  if (!isset($EventCoreNotice) or !is_string($EventCoreNotice)) $EventCoreNotice = '';
  if ($EventCoreState === '') {
    list ($coreState, $coreVersion, $coreNotice) = eventCoreStanding();
    if ($coreState === 'ready') {
      list ($coreIsLoaded, $loadedVersion) = verifyCoreComponent('Event Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'eventCore.php', 'EventCoreVersion', (string)$RequiredEventCoreVersion);
      if ($coreIsLoaded) list ($folderIsPrivate, $folderNotice) = claimPrivateFolder($EventLoc);
      if (!$coreIsLoaded) {
        $coreState = 'refused';
        $coreNotice = 'It could not be loaded.'; }
      else if (!$folderIsPrivate) {
        $coreState = 'unable';
        $coreNotice = $folderNotice; } }
    $EventCoreState = $coreState;
    $EventCoreNotice = $coreNotice;
    if ($EventCoreState !== 'ready' && $EventCoreState !== 'off') warningEntry('The event record is neither written to nor read by this command, because the Event Core is '.$EventCoreState.'. '.$EventCoreNotice); }
  $EventCoreIsReady = ($EventCoreState === 'ready');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coreIsLoaded, $folderIsPrivate, $coreState, $coreVersion, $coreNotice, $loadedVersion, $folderNotice);
  return array($EventCoreIsReady, $EventCoreState, $EventCoreNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hand an event to the Event Core, & to say once where one could not be written, from v4.3.1.
// / Accepts the facts of the event, as the Event Core's recordEvent() takes them. Returns whether the event was kept.
// / It is the one place an application keeps an event from, so whether the core is there is asked in one place.
// / An event that could not be written is a warning, once for a command, with the reason. A thousand events on a full disk are said once.
// / Nothing that calls this need do anything differently because of what it returns. What a command found belongs in its report either way.
// / It sets $EventRecordFailed itself the first time it is asked.
function noteEvent($eventFacts) {
  // / Set variables.
  global $EventRecordFailed, $EnableMemoryProtection;
  $EventWasNoted = $coreIsReady = FALSE;
  $coreState = $coreNotice = $eventIdentifier = $recordNotice = '';
  if (!isset($EventRecordFailed) or !is_bool($EventRecordFailed)) $EventRecordFailed = FALSE;
  list ($coreIsReady, $coreState, $coreNotice) = loadEventCore();
  if ($coreIsReady && function_exists('recordEvent')) {
    list ($EventWasNoted, $eventIdentifier, $recordNotice) = recordEvent($eventFacts);
    if (!$EventWasNoted && !$EventRecordFailed) {
      $EventRecordFailed = TRUE;
      warningEntry('An event could not be written to the event record, & no other that cannot be is said by this command. '.$recordNotice); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coreIsReady, $coreState, $coreNotice, $eventIdentifier, $recordNotice, $eventFacts);
  return $EventWasNoted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to let the Engine answer a request before the application serves it.
// / Accepts nothing. Returns an empty string when the application serves it, page when the Engine names a page of its own to draw in place
// / of the application's, or answered when the Engine wrote the whole answer, in which case the application draws nothing & runs nothing.
// / Only the Authentication Core answers anything. Where accounts are off, every request is the application's, exactly as it was.
// / From v5.1.7, the App Core answers a request for one of an app's files too, as answerAppWhenAsked() says.
// / $EnginePageState is what a page may show about the Engine's part of a request, & says Enabled FALSE where accounts are off.
function answerEngineRequest() {
  // / Set variables.
  global $RunningFromCLI, $TransportedWorkerIdentity, $EnginePageState, $EnableMemoryProtection;
  $EngineAnswer = $storageAnswer = $appAnswer = '';
  $authenticationIsLoaded = $emailIsLoaded = FALSE;
  $EnginePageState = array('Enabled' => FALSE, 'SignedIn' => FALSE, 'Username' => '', 'Role' => '', 'Page' => '');
  list ($authenticationIsLoaded, $emailIsLoaded) = loadAuthenticationCores(FALSE);
  if ($authenticationIsLoaded && function_exists('adoptAuthenticationIdentity')) $EngineAnswer = adoptAuthenticationIdentity();
  // / A workflow worker continues as the signed in user who started it, where it was handed one.
  if ($authenticationIsLoaded && $RunningFromCLI === TRUE && isset($TransportedWorkerIdentity) && is_string($TransportedWorkerIdentity) && $TransportedWorkerIdentity !== '' && function_exists('adoptWorkerIdentity')) adoptWorkerIdentity($TransportedWorkerIdentity);
  // / Accounts are swept from here at most once in ten minutes, so an installation with no listener still sweeps them.
  // / Only a web request sweeps from here, because a command line has no visitor & may be root's, which never works in the accounts folder.
  if ($authenticationIsLoaded && $RunningFromCLI !== TRUE) sweepAccountsWhenDue(600);
  // / A visitor who must sign in where the Authentication Core could not be loaded is shown the page that says signing in is unavailable,
  // / rather than let through, because an administrator who requires accounts did not choose to serve anonymous visitors.
  // / A command line has no visitor, & -v & --config name a core that could not be loaded.
  else if (!$authenticationIsLoaded && $RunningFromCLI !== TRUE && authenticationIsOn() && applicationSetting('AllowAnonymousVisitors', TRUE) !== TRUE) {
    list ($EnginePageState['Enabled'], $EnginePageState['Page'], $EnginePageState['Available'], $EngineAnswer) = array(TRUE, 'signin', FALSE, 'page');
    errorEntry('A visitor must sign in & nobody can, because the Authentication Core could not be loaded!', 43002, FALSE); }
  // / A page that asks a library for something is answered here, from v5.0.0, once the request is known to be signed in or not.
  // / It is answered even where a visitor must sign in first, so its script reads signed-out rather than a page, & a request one of the
  // / Authentication Core's actions answered never reaches a library. Libraries are swept from here as accounts are.
  // / A request for one of an app's files is answered here as well, from v5.1.7, before a library is
  // / asked anything, & even where a visitor must sign in first, because an app's files are code & hold nothing of anybody's.
  if ($EngineAnswer !== 'answered') $appAnswer = answerAppWhenAsked();
  if ($appAnswer !== '') $EngineAnswer = $appAnswer;
  if ($authenticationIsLoaded && $EngineAnswer !== 'answered') $storageAnswer = answerStorageWhenAsked();
  if ($storageAnswer !== '') $EngineAnswer = $storageAnswer;
  if ($authenticationIsLoaded && $RunningFromCLI !== TRUE) sweepStorageWhenDue(600);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationIsLoaded, $emailIsLoaded, $storageAnswer, $appAnswer);
  return $EngineAnswer; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a workflow is starting or running in a folder of files, for a sweep about to remove some of them, from v4.2.3.
// / Accepts the folder. Returns TRUE when one is, or when workflows are on & the Workflow Core that would say cannot be loaded.
// / The Workflow Core is loaded here where the application has not loaded it yet, because an account sweep in a web request runs before it does.
// / It is loaded at the version the application pins, as the application loads it, & only once.
function engineFolderIsBusy($folderPath) {
  // / Set variables.
  global $RequiredWorkflowCoreVersion, $EnableMemoryProtection;
  $FolderIsBusy = FALSE;
  $workflowsAreOn = $coreIsLoaded = FALSE;
  $coreVersion = '';
  $workflowsAreOn = (applicationSetting('EnableWorkflows', FALSE) === TRUE);
  if ($workflowsAreOn && !function_exists('workflowSessionIsBusy') && isset($RequiredWorkflowCoreVersion)) list ($coreIsLoaded, $coreVersion) = verifyCoreComponent('Workflow Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'workflowCore.php', 'WorkflowCoreVersion', (string)$RequiredWorkflowCoreVersion);
  if (function_exists('workflowSessionIsBusy')) $FolderIsBusy = workflowSessionIsBusy($folderPath);
  else if ($workflowsAreOn) $FolderIsBusy = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workflowsAreOn, $coreIsLoaded, $coreVersion, $folderPath);
  return $FolderIsBusy; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to sweep every account, code, sign in & count of failures that is over, where accounts are on & a sweep is due.
// / Each file an account kept longer than its user chose is removed with them, from v4.2.3.
// / Accepts the fewest seconds since the last sweep, 0 for a sweep now. Returns how many records were removed.
// / The listener sweeps on its storage schedule, & a web request at most once in ten minutes, so one runs whichever is there.
// / Only the web server account sweeps. The accounts folder is that account's, & root never works by path inside a folder another account can change.
function sweepAccountsWhenDue($sweepInterval) {
  // / Set variables.
  global $CurrentUser, $ApacheUser, $RunningAsRoot, $EnableMemoryProtection;
  $RecordsRemoved = 0;
  $authenticationIsLoaded = $emailIsLoaded = $managerIsLoaded = $sweepRan = FALSE;
  $managerVersion = '';
  if (authenticationIsOn() && $RunningAsRoot !== TRUE && (string)$CurrentUser !== '' && (string)$CurrentUser === (string)$ApacheUser) {
    list ($authenticationIsLoaded, $emailIsLoaded) = loadAuthenticationCores(FALSE);
    if ($authenticationIsLoaded && !function_exists('sweepAuthenticationIfDue')) list ($managerIsLoaded, $managerVersion) = loadEngineManager('authenticationManager.php');
    if (function_exists('sweepAuthenticationIfDue')) list ($sweepRan, $RecordsRemoved) = sweepAuthenticationIfDue((int)$sweepInterval); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationIsLoaded, $emailIsLoaded, $managerIsLoaded, $sweepRan, $managerVersion, $sweepInterval);
  return $RecordsRemoved; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether a signed in user's quota allows a write, for the Resource Manager.
// / Accepts the owner & the bytes the write would add. Returns whether it may & the reason it may not, in that order.
// / An owner is only ever named where accounts are on, so an owner where they are off, or where the Authentication Manager is missing, allows the write
// / & is a warning, as a disk that cannot be measured is.
function evaluateOwnerQuota($quotaOwner, $requestedBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $QuotaAllows = TRUE;
  $QuotaReason = '';
  $authenticationIsLoaded = $emailIsLoaded = $managerIsLoaded = FALSE;
  $managerVersion = '';
  list ($authenticationIsLoaded, $emailIsLoaded) = loadAuthenticationCores(FALSE);
  if ($authenticationIsLoaded && !function_exists('evaluateAccountQuota')) list ($managerIsLoaded, $managerVersion) = loadEngineManager('authenticationManager.php');
  if (function_exists('evaluateAccountQuota')) list ($QuotaAllows, $QuotaReason) = evaluateAccountQuota($quotaOwner, $requestedBytes);
  else warningEntry('A write was charged to a signed in user & their quota could not be read, because accounts are off or the Authentication Manager is unavailable. It was allowed.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationIsLoaded, $emailIsLoaded, $managerIsLoaded, $managerVersion, $quotaOwner, $requestedBytes);
  return array($QuotaAllows, $QuotaReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the folder a request's files are kept in.
// / Accepts the folder the application derived for its session. Returns the folder its files are kept in.
// / A signed in request keeps its files in the user's own folder, & every other request in its session's, as it always has.
// / The application asks before it builds anything on the folder, so every path it derives from it follows.
function engineSessionFolder($sessionFolder) {
  // / Set variables.
  global $SignedInFolder, $EnableMemoryProtection;
  $SessionFolder = (isset($SignedInFolder) && is_string($SignedInFolder) && $SignedInFolder !== '') ? $SignedInFolder : (string)$sessionFolder;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sessionFolder);
  return $SessionFolder; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the folder a session's workflow files are kept in, a workflow's job, its status & a request to stop it.
// / Accepts the session folder. Returns the folder, which is beside the session's own from v5.1.7. Its name is a dot, workflow, a dash & the
// / name of the session's.
// / A session's folder holds the user's files, & what the Engine keeps about a workflow is kept out of it. A visitor's is in the day's
// / folder, which holds every session of that day, & a signed in user's is in Users, which holds every user's folder.
// / It is named for the session's folder, so the worker & every later request find it. The sweep takes a visitor's after the session, as
// / cleanDataLocation() says, & the Authentication Manager takes a user's away with their account.
// / It names the separator as PHP does rather than as $DirSep, because an account sweep asks before the application has set $DirSep.
// / It was the Workflow Core's until v5.1.7.
function workflowFolderPath($sessionFolder) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WorkflowFolder = '';
  $ownFolder = '';
  $ownFolder = rtrim((string)$sessionFolder, DIRECTORY_SEPARATOR);
  $WorkflowFolder = dirname($ownFolder).DIRECTORY_SEPARATOR.'.workflow-'.basename($ownFolder);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $ownFolder, $sessionFolder);
  return $WorkflowFolder; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the names & the extensions no file of a user's may have.
// / Accepts nothing. Returns the list the contract maps to DangerousFiles, & the Engine's own where it maps none.
// / An entry with a dot is an extension, one without is a name, & NULL is a file with no extension at all.
// / The Engine's own is what a web server would run or a browser would run as the server's own page, & the two files calibre runs. An
// / application that hands users their files back gives a list of its own, because only it knows what it serves & to what.
function dangerousFileNames() {
  // / Set variables.
  $DangerousNames = array();
  $DangerousNames = applicationSetting('DangerousFiles', NULL);
  if (!is_array($DangerousNames)) $DangerousNames = array(NULL, '.js', '.mjs', '.php', '.phps', '.pht', '.phtml', '.phar', '.html', '.htm', '.xhtml', '.shtml', '.css', '.cgi', '.htaccess', '.htpasswd', '.recipe', '.opf', '..', 'index.php', 'index.html', '--');
  return $DangerousNames; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether an extension is one this application handles.
// / Accepts an extension as getExtension() returns it. Returns TRUE where the list the contract maps to AllowedExtensions names it.
// / An application that maps none has every extension judged by extensionIsDangerous(), its scanner & its pipelines alone, as a fetched file is.
function extensionIsHandled($extension) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ExtensionIsHandled = FALSE;
  $handledExtensions = applicationSetting('AllowedExtensions', NULL);
  $ExtensionIsHandled = (!is_array($handledExtensions) or in_array(strtolower((string)$extension), array_map('strval', $handledExtensions), TRUE));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $handledExtensions, $extension);
  return $ExtensionIsHandled; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether an extension is one this application refuses to touch.
// / Accepts an extension as getExtension() returns it. Returns TRUE when it is dangerous.
// / getExtension() returns an extension with no leading dot & dangerousFileNames() holds dotted extensions alongside bare filenames,
// / so both spellings are tested here, once, for every caller.
// / An empty extension matches the NULL entry, so a file with no extension is dangerous.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function extensionIsDangerous($extension) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ExtensionIsDangerous = FALSE;
  $lowercaseExtension = strtolower((string)$extension);
  $dangerousNames = dangerousFileNames();
  if (in_array($lowercaseExtension, $dangerousNames) or in_array('.'.$lowercaseExtension, $dangerousNames)) $ExtensionIsDangerous = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $extension, $lowercaseExtension, $dangerousNames);
  return $ExtensionIsDangerous; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to load the Files pipeline, which does the work on disk for an upload, a
// / delete & a file listing.
// / Accepts nothing. Returns a readiness boolean & the entry point name, in that order.
// / The Pipeline Core is what loads a pipeline, & loadPipelineCore does not exist at all when
// / the Pipeline Core is absent or mismatched. Calling it regardless was a fatal error on
// / every page, because the page lists files, & an installation without the component must
// / still be served. Every caller already reports a Files pipeline that is not ready.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function loadFilesPipeline() {
  // / Set variables.
  $FilesPipelineIsReady = FALSE;
  $FilesEntryPoint = '';
  if (function_exists('loadPipelineCore')) list ($FilesPipelineIsReady, $FilesEntryPoint) = loadPipelineCore('Files');
  return array($FilesPipelineIsReady, $FilesEntryPoint); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the files in a directory that this application is willing to show.
// / Accepts the directory. Returns the names of the files, leaving out every dangerous one.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function getFiles($pathToFiles) {
  // / Set variables.
  global $EnableMemoryProtection;
  $Files = array();
  $listedNames = $dangerousNames = array();
  $directoryWasRead = FALSE;
  $candidateName = $candidateExtension = '';
  $candidateIsDangerous = FALSE;
  $filesPipelineIsReady = FALSE;
  $filesEntryPoint = '';
  // / Listing is the component & filtering is the policy.
  // / The Files pipeline reads the directory & returns plain names, & which names this application shows is its own to say, in the list its contract maps to DangerousFiles.
  // / The pipeline omits directories & the dot entries, so nothing here has to.
  // / A pipeline's code is loaded on demand & is not loaded by enumeration.
  // / Enumeration reads pipelineConfig.php, & the functions live in pipeline.php, which loadPipelineCore requires.
  // / So function_exists is asked only after loading, because without that a page render finds no lister & the file list comes back empty.
  // / loadPipelineCore requires once, so asking every time costs nothing.
  list ($filesPipelineIsReady, $filesEntryPoint) = loadFilesPipeline();
  if ($filesPipelineIsReady && function_exists('listFilesInDirectory')) list ($directoryWasRead, $listedNames) = listFilesInDirectory($pathToFiles);
  else warningEntry('The Files pipeline could not be loaded, so no file list could be built.');
  $dangerousNames = dangerousFileNames();
  if ($directoryWasRead) foreach ($listedNames as $candidateName) {
    // / A name that begins with a dot is never a user's, because sanitize() leaves none, so it is a file the Engine is still writing, as
    // / placeSessionFile() writes a copy, & it is not shown, from HRConvert2 v4.5.1.
    if (strpos((string)$candidateName, '.') === 0) continue;
    $candidateExtension = getExtension($candidateName);
    $candidateIsDangerous = FALSE;
    if (extensionIsDangerous($candidateExtension)) $candidateIsDangerous = TRUE;
    if (in_array(strtolower($candidateName), $dangerousNames)) $candidateIsDangerous = TRUE;
    if (!$candidateIsDangerous) array_push($Files, $candidateName); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $filesPipelineIsReady, $filesEntryPoint, $pathToFiles, $listedNames, $directoryWasRead, $candidateName, $candidateExtension, $candidateIsDangerous, $dangerousNames);
  return $Files; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the folder that holds a name in a session for a file still being made, from HRConvert2 v4.5.1.
// / Accepts the path the file is to have. Returns the folder's path, which is in the day's folder & is named for the file's.
// / Every request of the session finds it by the path alone. holdSessionName() makes it.
function outputNameHold($outputPath) {
  // / Set variables.
  global $ConvertLoc, $SesHash, $EnableMemoryProtection;
  $HoldFolder = '';
  $outputKey = '';
  $outputKey = rtrim(dirname((string)$outputPath), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.basename((string)$outputPath);
  $HoldFolder = rtrim((string)$ConvertLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.(string)$SesHash.DIRECTORY_SEPARATOR.'.name-'.substr(hash('sha256', $outputKey), 0, 16);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $outputKey, $outputPath);
  return $HoldFolder; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether something has a path already, or is to have it, from HRConvert2 v4.5.1.
// / Accepts the path. Returns TRUE where it is taken.
// / A link is a taken name even when it resolves nowhere, because writing to it would follow it.
// / So is a name a stream still being recorded is to have, for as long as the request waiting for it lasts. The user was told that name, & nothing is
// / there yet. What a request that was killed held is free, as toolFolderIsHeld() says of any folder.
function outputNameIsTaken($outputPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameIsTaken = $holdIsKnown = $folderIsHeld = FALSE;
  $holdFolder = '';
  $holdFolder = outputNameHold($outputPath);
  clearstatcache(TRUE, (string)$outputPath);
  clearstatcache(TRUE, $holdFolder);
  if (file_exists((string)$outputPath) or is_link((string)$outputPath)) $NameIsTaken = TRUE;
  else if (is_dir($holdFolder)) {
    list ($holdIsKnown, $folderIsHeld) = toolFolderIsHeld($holdFolder);
    $NameIsTaken = (!$holdIsKnown or $folderIsHeld); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $holdIsKnown, $folderIsHeld, $holdFolder, $outputPath);
  return $NameIsTaken; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hold a name in the session for a file that is still being made, from HRConvert2 v4.5.1.
// / Accepts the name. Returns the path of the folder that holds it, or an empty string where it could not be held.
// / A user is told what a stream's file is called as the stream begins, & the file is placed once it has ended. Until v4.5.1 FFMPEG wrote it in the
// / session, so its name was taken from the start, & it still is.
// / The folder that says so is held, & goes, as one a tool writes in is, so no name is held for a request that has ended. No tool is handed it.
// / It is held before it is made, because its name is worked out from the file's, & a sweep may be taking away the one another request left there.
function holdSessionName($fileName) {
  // / Set variables.
  global $ConvertDir, $ToolFolders, $EnableMemoryProtection;
  $HoldFolder = '';
  $candidateFolder = '';
  $candidateFolder = outputNameHold($ConvertDir.(string)$fileName);
  // / One a request that was killed left is taken away first. One that is held is another file's, which verifyFile() would have passed over.
  if (is_dir($candidateFolder) && toolFolderIsHeld($candidateFolder) === array(TRUE, FALSE)) removeToolFolder($candidateFolder);
  noteToolFolder($candidateFolder);
  if (@mkdir($candidateFolder, 0700)) $HoldFolder = $candidateFolder;
  else {
    letGoOfFolder($candidateFolder);
    unset($ToolFolders[$candidateFolder]); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $candidateFolder, $fileName);
  return $HoldFolder; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find a name for an output that nothing in its folder already has.
// / Accepts the folder, the name the output was asked for without its extension, & the extension.
// / A taken name is given _1 before its extension, then _2, & so on.
// / The suffix is an underscore & a number, because sanitize() turns a space & brackets into exactly that.
// / Returns whether a free name was found, the free path & the free name, in that order.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function findFreeOutputName($directory, $baseName, $extension) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameWasFound = FALSE;
  $FreePathname = $FreeName = $candidateName = $candidatePathname = '';
  $suffixNumber = 0;
  // / A session never holds this many copies of one name, so reaching the limit means something is wrong.
  $suffixLimit = 1000;
  for ($suffixNumber = 1; $suffixNumber <= $suffixLimit && !$NameWasFound; $suffixNumber++) {
    // / Each candidate replaces the one before it through redeclare(), so a name that was taken is shredded rather than left behind.
    // / sanitizeString() is what sanitize() runs on one string, & it returns the string alone, which redeclare() can take.
    redeclare($candidateName, sanitizeString($baseName.'_'.$suffixNumber.'.'.$extension, TRUE));
    redeclare($candidatePathname, sanitizeString($directory.$candidateName, FALSE));
    // / A name a link has, or one held for a file still being made, is taken too, as outputNameIsTaken() says.
    if (!outputNameIsTaken($candidatePathname)) {
      $NameWasFound = TRUE;
      $FreeName = $candidateName;
      $FreePathname = $candidatePathname; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $directory, $baseName, $extension, $candidateName, $candidatePathname, $suffixNumber, $suffixLimit);
  return array($NameWasFound, $FreePathname, $FreeName); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to wait until a file that is still being made is in the session, from HRConvert2 v4.5.1.
// / Accepts its name. Returns whether nothing holds that name any more, which is so at once of every name but a running stream's.
// / A page asks for a stream's file as soon as it is told its name. Where PHP ends its answer before the stream is over, as PHP-FPM does, there is no file
// / yet. Until v4.5.1 the page was told so, or was given what FFMPEG had written by then. It is given the file once it is whole now.
// / The first request to ask waits, for as long as a stream may run, & any other is answered at once, so a visitor cannot keep the server's processes
// / waiting by asking many times. What the first one leaves goes with the folder that holds the name.
function waitForHeldName($fileName) {
  // / Set variables.
  global $ConvertDir, $StreamWatchTimeout, $EnableMemoryProtection;
  $NameIsFree = $thisOneWaits = $waitIsOver = FALSE;
  $outputPath = $holdFolder = '';
  $giveUpAt = $attemptNumber = 0;
  $outputPath = $ConvertDir.(string)$fileName;
  $holdFolder = outputNameHold($outputPath);
  $giveUpAt = time() + (max(1, (int)$StreamWatchTimeout) * 60);
  while (!$NameIsFree && !$waitIsOver) {
    clearstatcache(TRUE, $holdFolder);
    if (!is_dir($holdFolder) or toolFolderIsHeld($holdFolder) !== array(TRUE, TRUE)) $NameIsFree = TRUE;
    else if (!$thisOneWaits) {
      $thisOneWaits = @mkdir($holdFolder.DIRECTORY_SEPARATOR.'waiting', 0700);
      $waitIsOver = !$thisOneWaits; }
    else if (time() >= $giveUpAt) $waitIsOver = TRUE;
    else sleep(1); }
  // / The name is let go of a moment before the file takes it, & for longer where that has to be copied to another disk.
  if ($NameIsFree && $thisOneWaits) for ($attemptNumber = 0; $attemptNumber < 100; $attemptNumber++) {
    clearstatcache(TRUE, $outputPath);
    if (file_exists($outputPath)) break;
    usleep(100000); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $thisOneWaits, $waitIsOver, $outputPath, $holdFolder, $giveUpAt, $attemptNumber, $fileName);
  return $NameIsFree; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find the name a file that goes with an output may have in the session, from HRConvert2 v4.5.1, as a gltf's buffer does.
// / Accepts the name asked for, without its extension, & its extension, in that order.
// / Returns whether a name was found & that name, without its extension, in that order. It is the one asked for where nothing in the session has
// / that, & the next free one where something does, as an output's own is.
// / A pipeline asks this before it runs its tool, because the output names the file that goes with it & is written first. The Pipeline Core places
// / both, & the file under this name or not at all.
function findCompanionName($baseName, $extension) {
  // / Set variables.
  global $ConvertDir, $EnableMemoryProtection;
  $NameWasFound = FALSE;
  $CompanionName = '';
  $requestedPath = $freePath = $freeName = '';
  $requestedPath = $ConvertDir.sanitizeString((string)$baseName.'.'.(string)$extension, TRUE);
  if (!outputNameIsTaken($requestedPath)) $NameWasFound = TRUE;
  else {
    list ($NameWasFound, $freePath, $freeName) = findFreeOutputName($ConvertDir, (string)$baseName, (string)$extension);
    $CompanionName = (string)pathinfo($freeName, PATHINFO_FILENAME); }
  if ($NameWasFound && $CompanionName === '') $CompanionName = (string)$baseName;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $requestedPath, $freePath, $freeName, $baseName, $extension);
  return array($NameWasFound, $CompanionName); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to put a file an operation made into the session, under the name given or the next free one.
// / Accepts the file's path, the name to give it & whether it has that name or none, in that order. The last is left out for all but one kind of file.
// / Returns whether it was placed, the name it was placed under & whether its name or its format was refused, in that order.
// / It is the one way a file an operation or a conversion made reaches the session, from HRConvert2 v4.5.1, & each is whole before it has a name there.
// / A name is held to what an upload's is. It is sanitized, & a name or a format this application refuses to show or to handle is refused here too.
// / A name already taken is given _1 before its extension, then _2, & so on, by findFreeOutputName(), as an output is.
// / Nothing in the session is ever written over. A name is taken by linking the file to it, which fails rather than replaces when the name was taken in the meantime.
// / A file on another filesystem cannot be linked to, as where a signed in user's files are on another disk. The kernel's
// / copyFileWithoutFollowing() copies it into the session first, from v5.1.7, under a name nothing could know, & the copy takes the name.
// / A filesystem that cannot link falls back to a rename of that copy, once the name is found to be free.
// / The Pipeline Core places what every conversion made through it, from HRConvert2 v4.5.1, & the Archiver, Extractor, Identify, Metadata, OCR, PDF, Preview & Scan
// / pipelines each place what they make, from a folder of their own beside the session's. Until then a converter wrote in the session itself.
// / A file another one names, as a gltf names its buffer, is of no use under another name, so it is given the one asked for or is not placed, from
// / HRConvert2 v4.5.1. No user asked for its format, so it is held to the list of dangerous ones alone.
// / A placed file is given the time it was placed, from v4.2.3, as an upload is. A file an archive held keeps the time the archive gave it,
// / so a signed in user's lifetime, which counts from a file's time, would have removed a file extracted a moment before.
// / It is given its time & its permissions where it was made, from v5.1.7, before it has a name in the session. Only a plain file is placed.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function placeSessionFile($sourcePath, $fileName, $nameIsFixed = FALSE) {
  // / Set variables.
  global $Verbose, $ConvertDir, $PermissionLevels, $EnableMemoryProtection;
  $FileWasPlaced = $NameWasRefused = FALSE;
  $PlacedName = '';
  $cleanName = $fileExtension = $baseName = $candidateName = $candidatePath = $freePath = $heldPath = $copyNotice = '';
  $nameIsSanitized = $nameWasFound = $fileWasCopied = FALSE;
  $attemptNumber = 0;
  list ($cleanName, $nameIsSanitized) = sanitize((string)$fileName, TRUE);
  if ($nameIsSanitized && is_string($cleanName)) $fileExtension = getExtension($cleanName);
  if (!$nameIsSanitized or !is_string($cleanName) or $cleanName === '' or $cleanName === '.' or $cleanName === '..' or strtolower($cleanName) === 'index.html' or in_array(strtolower($cleanName), dangerousFileNames()) or extensionIsDangerous($fileExtension) or (!$nameIsFixed && !extensionIsHandled($fileExtension)) or ($nameIsFixed && $cleanName !== (string)$fileName)) $NameWasRefused = TRUE;
  else if (is_file((string)$sourcePath) && !is_link((string)$sourcePath)) {
    $baseName = (string)pathinfo($cleanName, PATHINFO_FILENAME);
    $candidateName = $cleanName;
    @chmod((string)$sourcePath, $PermissionLevels);
    @touch((string)$sourcePath);
    // / What is given the name, which is the file itself until it is found that it has to be copied.
    $heldPath = (string)$sourcePath;
    // / The operation is given the time that would take, where it holds a budget, so the listener does not end it part way.
    renewOperationBudget(copyingRuntime($heldPath));
    for ($attemptNumber = 0; $attemptNumber < 5 && !$FileWasPlaced; $attemptNumber++) {
      redeclare($candidatePath, $ConvertDir.$candidateName);
      // / A name that is taken is passed over for the next free one, or ends it where no other will do.
      if (outputNameIsTaken($candidatePath)) {
        if ($nameIsFixed) break;
        // / The name before it is shredded first, as redeclare() would, because a list() cannot pass through redeclare().
        purgeSensitiveMemory($EnableMemoryProtection, $candidateName, $freePath);
        list ($nameWasFound, $freePath, $candidateName) = findFreeOutputName($ConvertDir, $baseName, $fileExtension);
        if (!$nameWasFound) break;
        redeclare($candidatePath, $freePath); }
      if (@link($heldPath, $candidatePath)) $FileWasPlaced = TRUE;
      else {
        clearstatcache(TRUE, $candidatePath);
        // / A name that was taken in the meantime is passed over by the next attempt. Where it is still free, it is the file that cannot be linked.
        if (file_exists($candidatePath) or is_link($candidatePath)) continue;
        if ($fileWasCopied) $FileWasPlaced = @rename($heldPath, $candidatePath);
        else {
          redeclare($heldPath, $ConvertDir.'.placed-'.bin2hex(random_bytes(8)));
          list ($fileWasCopied, $copyNotice) = copyFileWithoutFollowing((string)$sourcePath, $heldPath, $PermissionLevels);
          // / A file that could not be copied once is not tried again.
          if (!$fileWasCopied) {
            if ($Verbose) logEntry('The file '.$candidateName.' was not placed in the session. '.$copyNotice);
            break; } } } }
    // / The copy has done its work, & the file is no longer needed once it is placed.
    if ($fileWasCopied) @unlink($heldPath);
    if ($FileWasPlaced) {
      @unlink((string)$sourcePath);
      $PlacedName = $candidateName; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanName, $fileExtension, $baseName, $candidateName, $candidatePath, $freePath, $heldPath, $copyNotice, $nameIsSanitized, $nameWasFound, $fileWasCopied, $attemptNumber, $sourcePath, $fileName, $nameIsFixed);
  return array($FileWasPlaced, $PlacedName, $NameWasRefused); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to verify files before performing operations on them.
// / Accepts the file, the output name & extension the user asked for, & three switches.
// / $clean removes a stale staged copy & gives an output whose name is taken the next free one.
// / $copy stages the file in the temporary location & $skip tolerates a file that was not staged.
// / A caller that adds to an output it already named passes $clean as FALSE, so the name stays.
// / Returns a verification boolean, the staged path, the original path, the original
// / extension, the output path & the output name, in that order.
// / A file this refuses is skipped rather than halted on. Every caller reports a file that
// / failed verification & moves on, so a bad name costs that file & nothing else.
// / A file that is gone is refused so too, from v5.2.1, & so is one whose stale staged copy could not be deleted. The names of the files
// / refused are kept in $FilesLeftOut, & takeFilesLeftOut() hands them to whoever answers the user.
// / An output format on the list of dangerous ones is no file's fault, so it is the one thing here that halts.
// / An output with no name of its own is named for the file, without its last extension.
// / It was every application's own until v5.1.8, one copy in each, & nothing kept them alike.
function verifyFile($file, $UserFilename, $UserExtension, $clean, $copy, $skip) {
  // / Set variables.
  global $ConvertDir, $ConvertTempDir, $FilesLeftOut, $Verbose, $EnableMemoryProtection;
  $FileIsVerified = $Pathname = $OldPathname = $NewPathname = $variableIsSanitized = $freeNameWasFound = $fileWasCopied = FALSE;
  $outputBaseName = $requestedName = $requestedPathname = $freePathname = $freeName = $neededPathname = $copyNotice = '';
  // / If the $UserFilename is blank then use the original filename instead, without its last extension, whatever case it is in.
  $OldExtension = getExtension($file);
  if ($UserFilename === '') $UserFilename = trim((string)pathinfo((string)$file, PATHINFO_FILENAME), '.');
  // / Check to make sure all iteration specific required variables are properly sanitized.
  list ($file, $variableIsSanitized) = sanitize($file, FALSE);
  list ($Pathname, $variableIsSanitized) = sanitize($ConvertTempDir.$file, FALSE);
  list ($OldPathname, $variableIsSanitized) = sanitize($ConvertDir.$file, FALSE);
  // / Check if the selected file is safe to handle.
  if ($UserExtension == '' or extensionIsHandled($UserExtension)) if (extensionIsHandled($OldExtension) && !extensionIsDangerous($OldExtension) && $file !== '.' && $file !== '..' && $file !== 'index.html') $FileIsVerified = TRUE;
  // / A file refused here is a request this application handled correctly, so it is a
  // / warning rather than error 14000, which halted every request that carried one.
  if (!$FileIsVerified) warningEntry('The file '.$file.' failed first stage validation & was refused.');
  if ($FileIsVerified) {
    if ($Verbose && file_exists($Pathname) && $clean) logEntry('Deleting stale file '.$Pathname.'.');
    // / Remove the temp file if one already exists.
    if (file_exists($Pathname) && $clean) @unlink($Pathname);
    // / What the operation needs is the file itself where it is staged now, & its staged copy where it is not.
    $neededPathname = $copy ? $OldPathname : $Pathname;
    clearstatcache(TRUE, $neededPathname);
    // / Check to make sure that the stale file was deleted if required or creating a new one will cause problems.
    if (file_exists($Pathname) && $clean) {
      $FileIsVerified = FALSE;
      errorEntry('Could not delete stale file '.$Pathname.'!', 14001, FALSE); }
    // / A file that is gone was swept, or was deleted by another page of the session, so it is refused as any other is, from v5.2.1.
    // / A link to nothing is there, & the copy below says what it is.
    else if (!file_exists($neededPathname) && !($copy && is_link($neededPathname))) {
      if (!$skip) {
        $FileIsVerified = FALSE;
        warningEntry('The file '.$file.' is not in this session & was refused.'); } }
    // / Copy the file to the working directory.
    // / From v5.1.7 only a plain file with one name is copied, from the handle checked to be the file examined, by the kernel's
    // / copyFileWithoutFollowing(). Anything else is refused with a warning, as a file that fails first stage validation is, &
    // / the caller reports it under its own number.
    else if ($copy) {
      if ($Verbose) logEntry('Copying file '.$file.' to '.$Pathname.'.');
      // / The operation is given the time the copy may take, from HRConvert2 v4.5.1, so each file it takes in begins its time again.
      renewOperationBudget(copyingRuntime($OldPathname));
      list ($fileWasCopied, $copyNotice) = copyFileWithoutFollowing($OldPathname, $Pathname, 0666 & ~umask());
      if ($fileWasCopied && $Verbose) logEntry('Copied file '.$file.'.');
      if (!$fileWasCopied) {
        $FileIsVerified = FALSE;
        warningEntry('The file '.$file.' could not be copied as a plain file & was refused. '.$copyNotice); } } }
  if ($FileIsVerified) {
    // / If the $UserFilename & $UserExtension variables are valid we can prepare for a $NewPathname.
    // / The name is compared with an empty one, from v5.2.1, because PHP reads a name of 0 as false, & 0.png has one.
    if ((string)$UserFilename !== '' && $UserExtension) {
      $outputBaseName = $UserFilename;
      list ($requestedName, $variableIsSanitized) = sanitize($UserFilename.'.'.$UserExtension, TRUE);
      // / Define the path the output asked for.
      list ($requestedPathname, $variableIsSanitized) = sanitize($ConvertDir.$requestedName, FALSE);
      // / Make sure the output is not a dangerous file.
      if (extensionIsDangerous($UserExtension) or !extensionIsHandled($UserExtension)) errorEntry('The file '.$file.' failed third stage validation!', 14003, TRUE);
      // / An output whose name is taken is given the next free one, so nothing a user already has is replaced.
      // / A converter skips an output it finds, so a taken name would otherwise hand the user the old file unchanged.
      // / The original holds its own name, so this also keeps an output from ever being the file it was made from.
      if ($clean && outputNameIsTaken($requestedPathname)) {
        list ($freeNameWasFound, $freePathname, $freeName) = findFreeOutputName($ConvertDir, $outputBaseName, $UserExtension);
        if ($freeNameWasFound && $Verbose) logEntry('The name '.$requestedName.' is taken, so the output will be '.$freeName.'.');
        if (!$freeNameWasFound) {
          $FileIsVerified = FALSE;
          errorEntry('No free name was found for the output of '.$file.', so it was refused!', 14006, FALSE); } }
      // / The name asked for & the free one are held under names of their own, so the output is named once.
      $NewPathname = ($freeNameWasFound ? $freePathname : $requestedPathname);
      $UserFilename = ($freeNameWasFound ? $freeName : $requestedName);
      // / An output that IS the original is refused, because writing it would write over the only copy.
      // / A caller adding to an output it already named keeps that name, so this is still checked.
      if ($FileIsVerified && $NewPathname === $OldPathname) {
        $FileIsVerified = FALSE;
        errorEntry('The output for '.$file.' would replace the original, so it was refused!', 14005, FALSE); } } }
  // / Every file refused above is one the operation goes on without.
  if (!$FileIsVerified) $FilesLeftOut[] = (string)$file;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FilesLeftOut is not purged, because takeFilesLeftOut() reads it.
  purgeSensitiveMemory($EnableMemoryProtection, $clean, $copy, $skip, $file, $variableIsSanitized, $outputBaseName, $requestedName, $requestedPathname, $neededPathname, $freeNameWasFound, $freePathname, $freeName, $fileWasCopied, $copyNotice);
  return array($FileIsVerified, $Pathname, $OldPathname, $OldExtension, $NewPathname, $UserFilename); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hand over the names of the files verifyFile() refused since this was last asked, from v5.2.1.
// / Accepts nothing. Returns each name once, in the order they were refused, & forgets them.
// / An operation goes on without a file it cannot use, & what it returns names only what it made. So the application asks this once an
// / operation is done, & tells whoever asked for the operation which files it left out.
function takeFilesLeftOut() {
  // / Set variables.
  global $FilesLeftOut;
  $LeftOutNames = array();
  if (isset($FilesLeftOut) && is_array($FilesLeftOut)) $LeftOutNames = array_values(array_unique($FilesLeftOut));
  // / The list is begun again, so an operation after this one names its own alone.
  $FilesLeftOut = array();
  return $LeftOutNames; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to adopt the session a workflow worker was handed.
// / Accepts nothing. Returns TRUE when a session was handed over & adopted.
// / A session is handed over as the two halves $SesHash3 joins, the day's folder & the session's, each 18 hexadecimal digits.
// / Anything else is refused, & the worker is left in the empty session it made for itself, so it finds no job & stops.
// / Nothing is trusted yet. The Workflow Core checks the worker's startup key, which is bound to this session & its job, before anything is acted on.
// / It was the application's until v4.2.4, & startEngine() calls it for --run-workflow.
function adoptWorkflowSession() {
  // / Set variables.
  global $SesHash, $SesHash2, $SesHash3, $EnableMemoryProtection;
  $SessionWasAdopted = FALSE;
  $workerContext = '';
  $contextParts = array();
  $workerContext = readTransportedWorkerContext();
  if (preg_match('/^([a-f0-9]{18})\/([a-f0-9]{18})$/', $workerContext, $contextParts) === 1) {
    $SesHash = $contextParts[1];
    $SesHash2 = $contextParts[2];
    $SesHash3 = $SesHash.DIRECTORY_SEPARATOR.$SesHash2;
    $SessionWasAdopted = TRUE; }
  else warningEntry('A workflow worker was started without a session it can continue.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workerContext, $contextParts);
  return $SessionWasAdopted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to establish the session a request runs in, & the folders it is served from & kept in.
// / Accepts nothing. Returns whether every path was sanitized.
// / It was the application's verifyGlobals() until v4.2.4. The data locations themselves are the kernel's establishDataLocations(), which
// / derived them as the installation was verified, so they are not derived a second time here.
// / The data location config.php declared is the root, & sessions live in Sessions below it. The pool is the session areas, not the roots.
// / $PrimaryConvertLoc is the primary session area, & $AdditionalConvertLocs is rewritten to each additional root's session area.
// / So a worker & the Resource Manager place & sweep sessions in Sessions, & root keeps the rest of each root to itself.
// / $ConvertLoc becomes the session area this session uses. The listener is asked which, once, when the session is first seen, & the answer
// / is sticky for the life of the session. With no listener requestConvertLoc() returns the configured location, as it always has.
// / A signed in request keeps its files in its user's folder, which engineSessionFolder() names before anything is built on the folder, so
// / every path below follows it. The served folder stays the session's.
// / Every session holds each folder the application names in $EngineSessionFolders. What a request fetches is kept beside the session, as fetchFolder() says, from v5.1.8.
// / Each is made with the session & is never swept at the root of a data location, & each of the application's has a global of its own name holding its path.
// / The hosted location's address is worked out here too, as ServerURL reads it. Its path below the document root is the URL path, removed as
// / a prefix of whole folders, because only the hosted location is served. A hosted location outside the document root is taken to be served
// / at the root of --Server URL--, which is right when a virtual host serves it directly, & the exposure check says so plainly when it is not.
// / The host & the path are joined with exactly one separator, because sanitizeString deletes every //.
// / Its scheme is https where the request arrived over it, from v4.2.4. The scheme was read after the address was built until then, so it was always http.
// / The stream timeouts are left in the units config.php documents them in. $StreamWatchTimeout is stated in minutes & $StreamConnectionTimeout
// / in seconds. Each point of use converts once, where the required unit is actually known. Converting here as well produced a fifteen
// / hour watch timeout & a ten million second connect timeout.
function establishEngineSession() {
  // / Set variables.
  global $URL, $URLEcho, $FullURL, $ServerRootDir, $HostedLoc, $InstLoc, $ProprietaryLoc, $ConvertLoc, $SessionLoc, $CacheLoc, $LogDir, $PrimaryConvertLoc, $AdditionalConvertLocs, $ManagerSocketDir, $SesHash, $SesHash2, $ConvertDir, $ConvertTemp, $ConvertTempDir, $RequiredDirs, $RequiredSessionDirs, $RequiredIndexes, $RequiredCleanupFolders, $ProtectedRootDirs, $EngineSessionFolders, $EffectiveConversionLimits, $WaitForStream, $DetachedWorkers, $RunningFromCLI, $Verbose, $DirSep, $EnableMemoryProtection;
  $SessionIsEstablished = $encryptionIsVerified = $convertDirIsSanitized = $sessionDirIsSanitized = $convertTempIsSanitized = $tempDirIsSanitized = $sessionTempIsSanitized = FALSE;
  $serverRootPrefix = $subDir = $partURL = $webRoot = $convertDir0 = $convertTempDir0 = $sessionFolderName = '';
  $sessionFolders = $sessionFolderPaths = $additionalEntry = array();
  $additionalIndex = 0;
  // / A pipeline that launches a process outliving the request reports its PID through the sixth value of the pipeline contract.
  // / The application says in the first, still named for streaming, that it has, so what it makes is not looked for yet. runConversion() keeps each process
  // / in the second, from HRConvert2 v4.5.1, & finishWebRequest() reaps them all after the connection to the user has closed.
  $WaitForStream = FALSE;
  $DetachedWorkers = array();
  // / The limits the listener grants each conversion, filled in when it answers.
  $EffectiveConversionLimits = array();
  // / The folders the application asks for in every session. A name a global cannot carry is refused rather than made.
  if (isset($EngineSessionFolders) && is_array($EngineSessionFolders)) foreach ($EngineSessionFolders as $sessionFolderName) {
    if (preg_match('/^[A-Z][A-Za-z0-9_]*$/', (string)$sessionFolderName) === 1 && (string)$sessionFolderName !== 'StreamTemp') $sessionFolders[] = (string)$sessionFolderName;
    else warningEntry('The session folder '.$sessionFolderName.' the application contract names is not a name a global can carry, or is the Engine\'s, so it is not made.'); }
  // / The scheme is decided first, because the address below is built from it. A command line arrived over nothing, so its address is http.
  $URLEcho = '';
  if (!$RunningFromCLI) {
    list ($encryptionIsVerified, $URLEcho) = verifyEncryption();
    if (!$encryptionIsVerified) errorEntry('Could not verify connection!', 10, TRUE);
    else if ($Verbose) logEntry('Verified inbound connection.'); }
  $serverRootPrefix = rtrim((string)$ServerRootDir, $DirSep).$DirSep;
  $subDir = (strpos(rtrim((string)$HostedLoc, $DirSep).$DirSep, $serverRootPrefix) === 0) ? (string)substr(rtrim((string)$HostedLoc, $DirSep), strlen($serverRootPrefix)) : '';
  $subDir = trim(sanitizeString($subDir, FALSE), '/');
  $partURL = rtrim(sanitizeString($URL, FALSE), '/').($subDir === '' ? '' : '/'.$subDir);
  $FullURL = 'http'.$URLEcho.'://'.$partURL;
  $webRoot = $DirSep.'var'.$DirSep.'www';
  // / The pool. Each additional data location is a root too, so its session area is the pool member.
  $PrimaryConvertLoc = $SessionLoc;
  if (is_array($AdditionalConvertLocs)) {
    foreach ($AdditionalConvertLocs as $additionalIndex => $additionalEntry) {
      if (is_array($additionalEntry) && isset($additionalEntry[0]) && trim((string)$additionalEntry[0]) !== '')
        $AdditionalConvertLocs[$additionalIndex][0] = rtrim(trim((string)$additionalEntry[0]), $DirSep).$DirSep.'Sessions'; } }
  // / Directories at the root of a data location that are never sessions & must never be swept.
  // / The LibreOffice profile lives here because HOME resolved to the data location in earlier releases. Rebuilding that profile is
  // / expensive, so it is deliberately preserved between requests. A session's own folders are named too, because earlier releases made them here.
  $ProtectedRootDirs = array_merge(array('.cache', '.config', 'Logs', 'StreamTemp', 'lost+found', 'Last-Installed-Version', 'Sockets', $ManagerSocketDir), $sessionFolders);
  $ConvertLoc = requestConvertLoc($SesHash, $SesHash2);
  list ($convertDir0, $convertDirIsSanitized) = sanitize($ConvertLoc.$DirSep.$SesHash, FALSE);
  list ($ConvertDir, $sessionDirIsSanitized) = sanitize($convertDir0.$DirSep.$SesHash2.$DirSep, FALSE);
  $ConvertDir = engineSessionFolder($ConvertDir);
  list ($ConvertTemp, $convertTempIsSanitized) = sanitize($HostedLoc.$DirSep.'DATA', FALSE);
  list ($convertTempDir0, $tempDirIsSanitized) = sanitize($ConvertTemp.$DirSep.$SesHash, FALSE);
  list ($ConvertTempDir, $sessionTempIsSanitized) = sanitize($convertTempDir0.$DirSep.$SesHash2.$DirSep, FALSE);
  foreach ($sessionFolders as $sessionFolderName) {
    $GLOBALS[$sessionFolderName] = $ConvertDir.$sessionFolderName;
    $sessionFolderPaths[] = $ConvertDir.$sessionFolderName; }
  // / The cache folder is the web server account's home & holds the capability cache, so it is confirmed. It & the log folder hang off
  // / the root, which root provisions, so a web request only confirms they exist rather than creating them. The session & temporary
  // / folders below them are the ones a request creates, inside folders the web server account owns.
  $RequiredDirs = array_merge(array($CacheLoc, $convertDir0, $ConvertDir, $ConvertTemp, $convertTempDir0, $ConvertTempDir), $sessionFolderPaths, array($LogDir));
  // / The folders a request makes inside the one its files are kept in, each of which verifyRequiredDirs() holds to a real folder, from v5.1.7.
  $RequiredSessionDirs = $sessionFolderPaths;
  $RequiredIndexes = array($ConvertTemp, $convertTempDir0, $ConvertTempDir);
  // / Folders an earlier layout left behind, which a web request empties & removes where it can.
  // / The folders an older layout left inside the installation are looked for in the hosted location as well, because older releases were installed there.
  $RequiredCleanupFolders = array_values(array_unique(array($webRoot.$DirSep.'.cache', $webRoot.$DirSep.'.config', $InstLoc.$DirSep.'Logs', $InstLoc.$DirSep.'.cache', $InstLoc.$DirSep.'.config', $ProprietaryLoc.$DirSep.'.cache', $ProprietaryLoc.$DirSep.'.config', $InstLoc.$DirSep.'.github'.$DirSep.'workflows', $InstLoc.$DirSep.'.github', $InstLoc.$DirSep.'.git', $HostedLoc.$DirSep.'Logs', $HostedLoc.$DirSep.'.cache', $HostedLoc.$DirSep.'.config', $HostedLoc.$DirSep.'.github'.$DirSep.'workflows', $HostedLoc.$DirSep.'.github', $HostedLoc.$DirSep.'.git')));
  $SessionIsEstablished = ($convertDirIsSanitized && $sessionDirIsSanitized && $convertTempIsSanitized && $tempDirIsSanitized && $sessionTempIsSanitized);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionIsVerified, $convertDirIsSanitized, $sessionDirIsSanitized, $convertTempIsSanitized, $tempDirIsSanitized, $sessionTempIsSanitized, $serverRootPrefix, $subDir, $partURL, $webRoot, $convertDir0, $convertTempDir0, $sessionFolderName, $sessionFolders, $sessionFolderPaths, $additionalEntry, $additionalIndex);
  return $SessionIsEstablished; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the values strict contract mode requires an application's contract to set, from v4.3.4.
// / Accepts nothing. Returns the names, without their dollar signs, in the order they are reported.
// / Each is a value the Engine cannot default correctly for a real application. The name & the entry point name its units, its
// / sandbox profiles, its startup key & the file its managers start, so two applications left on the defaults collide on one host.
// / The managed locations, the layout & the pin sources are what -fp installs & holds, & the setting defaults are the title, the
// / folders & the update source. The Starter sets all six, so the smallest application the Engine runs passes.
// / The list is a function's rather than a setting's, so no contract can shorten it, & both code checkers read it from here, so
// / the Engine & the checkers cannot disagree about it. Each name stays on the one line below for that reason.
function strictContractNames() {
  // / Set variables.
  $StrictContractNames = array('EngineApplicationName', 'EngineEntryPoint', 'EngineManagedLocations', 'EngineApplicationLayout', 'EnginePinSources', 'EngineSettingDefaults');
  return $StrictContractNames; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether the application's contract sets every value strict contract mode requires, from v4.3.4.
// / Accepts nothing. Returns whether it does & the names it does not set, in that order. Where $EngineStrictContract is not TRUE
// / nothing is read, & the contract is complete with nothing unset.
// / engineConfig.php gives most contract values a default before it loads the contract, so a value the contract never set is
// / present by the time anything reads it, & nothing can be missing at that point. The contract's text is read instead, without
// / executing it, as every version is read. A name is set where a line of the contract begins by assigning it, unindented, as every
// / contract is written. A comment that mentions it, a comparison & an assignment that is indented or inside a condition do not set it.
// / A contract that cannot be read sets nothing.
function verifyStrictContract() {
  // / Set variables.
  global $EngineStrictContract, $EnableMemoryProtection;
  $ContractIsComplete = TRUE;
  $UnsetContractNames = array();
  $contractText = $contractName = '';
  if (isset($EngineStrictContract) && $EngineStrictContract === TRUE) {
    $contractText = (string)@file_get_contents(contractPath('app-engine-config.php'));
    foreach (strictContractNames() as $contractName) if (preg_match('/^\$'.$contractName.'[ \t]*=(?!=)/m', $contractText) !== 1) $UnsetContractNames[] = $contractName;
    $ContractIsComplete = (count($UnsetContractNames) === 0); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $contractText, $contractName);
  return array($ContractIsComplete, $UnsetContractNames); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to verify & load the Environment Core, from v4.3.1.
// / Accepts nothing. Returns whether it is loaded & why it is not, in that order.
// / Its version is read first, without executing it, so a refusal is said in the Engine's words. The kernel's verifyCoreComponent()
// / then loads it, & reads the version again.
// / It is decided once for a process, in $EnvironmentCoreActive, which this sets itself the first time it is asked.
// / startEngine() asks this, & so does the kernel where it writes a missing config.php, because that starts no Engine.
function loadEnvironmentCore() {
  // / Set variables.
  global $EnvironmentCoreActive, $EnableMemoryProtection;
  $EnvironmentNotice = '';
  $acceptedEnvironmentCore = array();
  $environmentFile = $pinnedVersion = $foundVersion = $loadedVersion = '';
  if (!isset($EnvironmentCoreActive) or !is_bool($EnvironmentCoreActive)) $EnvironmentCoreActive = FALSE;
  if (!$EnvironmentCoreActive) {
    $acceptedEnvironmentCore = getAcceptedEnvironmentCore();
    $environmentFile = 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'environmentCore.php';
    $pinnedVersion = isset($acceptedEnvironmentCore['environmentCore.php']) ? ltrim(trim((string)$acceptedEnvironmentCore['environmentCore.php']), 'vV') : '';
    $foundVersion = readComponentVersion($environmentFile, 'EnvironmentCoreVersion');
    if ($foundVersion === 'not installed') $EnvironmentNotice = 'It is not installed.';
    else if ($foundVersion === 'no version') $EnvironmentNotice = 'It reports no version.';
    else if ($foundVersion !== $pinnedVersion) $EnvironmentNotice = 'It reports v'.$foundVersion.' & the Engine requires v'.$pinnedVersion.'.';
    else {
      list ($EnvironmentCoreActive, $loadedVersion) = verifyCoreComponent('Environment Core', $environmentFile, 'EnvironmentCoreVersion', $pinnedVersion);
      if (!$EnvironmentCoreActive) $EnvironmentNotice = 'It could not be loaded.'; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $acceptedEnvironmentCore, $environmentFile, $pinnedVersion, $foundVersion, $loadedVersion);
  return array($EnvironmentCoreActive, $EnvironmentNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to start the Engine, once the kernel has verified & loaded it.
// / Accepts nothing. Returns TRUE once the Engine has started.
// / The kernel's loadEngine() calls this. The Environment Core comes first, from v4.3.1, & startEngineSteps() takes every other step.
// / An Engine whose Environment Core was refused does not start, because nearly every step calls into it. The kernel then says the Engine
// / is unavailable, answers -v & -h itself, refuses every other command & halts a web request with error 28005.
// / Until v4.3.1 engine.php required its Environment Core as it was loaded, & a missing one ended even -v & -h with a PHP fatal error.
// / Strict contract mode is asked first, from v4.3.4, & an Engine whose contract leaves out a value it requires does not start either,
// / so nothing runs on a default the developer asked to be told about. ERROR 31027 names every value left out at once.
function startEngine() {
  // / Set variables.
  global $EnableMemoryProtection;
  $EngineIsStarted = $environmentIsLoaded = $contractIsComplete = FALSE;
  $environmentNotice = '';
  $unsetContractNames = array();
  list ($contractIsComplete, $unsetContractNames) = verifyStrictContract();
  if (!$contractIsComplete) errorEntry('The Engine did not start, because $EngineStrictContract is TRUE & the application contract at Resources/Contract/app-engine-config.php does not set $'.implode(', $', $unsetContractNames).'.', 31027, FALSE);
  else {
    list ($environmentIsLoaded, $environmentNotice) = loadEnvironmentCore();
    if ($environmentIsLoaded) $EngineIsStarted = startEngineSteps();
    else warningEntry('The Engine did not start, because its Environment Core, Resources/Engine/Cores/environmentCore.php, was refused. '.$environmentNotice.' Put it back from the Engine\'s release.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $environmentIsLoaded, $environmentNotice, $contractIsComplete, $unsetContractNames);
  return $EngineIsStarted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take the steps that start the Engine, once startEngine() has loaded its Environment Core.
// / Accepts nothing. Returns TRUE once the Engine has started.
// / startEngine() calls this, from v4.3.1. Every step it takes was the application's main logic until v4.2.4, in the order kept here,
// / because each depends on the one before it, & every application built on the Engine needs every one of them.
// /   What kind of machine this is, decided once & read everywhere. The dependency manifest uses it to know that a bundled x86 binary
// /   cannot run here, & that a package has a different name or a different download on arm, so it is needed before any dependency is probed.
// /   The sandbox profiles the application declares, from the function its contract names in $EngineSandboxProvider. The Engine assembles
// /   a sandbox from them & knows nothing about any tool named in them.
// /   The AppArmor profile bubblewrap needs, checked & not repaired, & resource awareness, which is the Engine's.
// /   The kernel's gate on resource awareness, before anything below can serve a request.
// /   A workflow's worker continues a session a request handed it, rather than one a browser presented, & the Engine may answer a
// /   request itself, as it does to sign a user in. Both come before the session's folders, because each decides where they are.
// /   The session's folders, by establishEngineSession().
// /   The Pipeline Core & what each pipeline declares, & the Workflow Core where workflows are enabled or are being checked.
function startEngineSteps() {
  // / Set variables.
  global $HostArchitecture, $HostMachineString, $EngineSandboxProfiles, $EngineSandboxProvider, $EnableResourceAwareness, $ResourceAwarenessActive, $EngineConfigVersion, $EngineManagedLocations, $EngineReportsItsOwnLoad, $EngineVersion, $EngineApplicationName, $ApplicationName, $WorkflowSessionAdopted, $EngineAnswer, $EnginePageState, $CapabilityCacheWasRead, $CapabilityRecords, $PipelineCoreActive, $PipelineCoreVersion, $PipelinesAreEnumerated, $Pipelines, $PipelineCount, $RequiredPipelineCoreVersion, $WorkflowCoreActive, $WorkflowCoreVersion, $RequiredWorkflowCoreVersion, $EnableWorkflows, $RunningFromCLI, $Verbose, $EnableMemoryProtection, $GateCoreActive, $GateCoreVersion, $RequiredGateCoreVersion;
  $EngineIsStarted = $sandboxPolicyIsValid = $resourceAwarenessIsSettled = $sessionIsEstablished = $storageLocationIsNamed = FALSE;
  $sandboxPolicyStatus = $sandboxProvider = '';
  // / The capability cache is read once per request & carried, so a conversion of ten files does not read the same file ten times.
  // / The Pipeline Core fills these on first use.
  $CapabilityCacheWasRead = FALSE;
  $CapabilityRecords = array();
  list ($HostArchitecture, $HostMachineString) = detectHostArchitecture();
  // / The one line that connects what the application knows about its tools to what the Engine does with them.
  // / A provider that is named & missing is a warning, & the application's tools then have no profile of their own.
  $EngineSandboxProfiles = array();
  $sandboxProvider = (isset($EngineSandboxProvider) && is_string($EngineSandboxProvider)) ? trim($EngineSandboxProvider) : '';
  if ($sandboxProvider !== '' && function_exists($sandboxProvider)) $EngineSandboxProfiles = (array)$sandboxProvider();
  else if ($sandboxProvider !== '') warningEntry('A sandbox provider named '.$sandboxProvider.' was declared & does not exist. The application\'s tools have no sandbox profile of their own.');
  // / The AppArmor profile those profiles depend on is checked as soon as the Engine has loaded, & not repaired.
  // / Only -fp writes the host's files, & -fp repairs this profile itself, as does an Environment Manager pass whose repair is permitted & due.
  // / The check lives in the Environment Core, which startEngine() has loaded by now, from v4.3.1. The Engine ran on without it until then.
  // / Until v4.1.2 it was called regardless, so a drop-in carrying the Engine without its Environment Core, unpacked over the web root by
  // / mistake, stopped with a PHP fatal error before -fp could say where the drop-in belongs. Nothing acts on the answer, because the check
  // / has logged whatever it found, & convention 9 says the caller need not log it twice.
  if (function_exists('verifySandboxPolicy')) list ($sandboxPolicyIsValid, $sandboxPolicyStatus) = verifySandboxPolicy(FALSE);
  // / Resource awareness belongs to the Engine, where every manager role lives.
  if ($EnableResourceAwareness) $ResourceAwarenessActive = TRUE;
  // / The configuration was read before verifyLogs & is already in scope. Its absence is reported here rather than there, because there is
  // / nowhere to write a warning until the logging environment exists.
  if (!isset($EngineConfigVersion)) warningEntry('The Engine loaded & its configuration is missing. Every capability it gates is treated as enabled & every logging option it carries is treated as disabled.');
  // / The contract is the application's own, & without it the Engine knows no location, no served folder & no mapped setting, so it protects
  // / & checks nothing that depends on one. That is said here, on every request, rather than read as an application that serves nothing.
  // / The Engine's configuration is what loads the contract, so a missing configuration is said above instead.
  if (isset($EngineConfigVersion) && (!isset($EngineManagedLocations) or !is_array($EngineManagedLocations))) warningEntry('The application contract at Resources/Contract/app-engine-config.php was not loaded, so the Engine knows no managed location, no served folder & no mapped setting. Restore it from the release this core came from.');
  if ($Verbose && (!isset($EngineReportsItsOwnLoad) or $EngineReportsItsOwnLoad)) logEntry('Engine '.ltrim((string)$EngineVersion, 'vV').' loaded for '.(isset($EngineApplicationName) ? $EngineApplicationName : $ApplicationName).'.');
  // / An administrator may refuse to run rather than accept work they cannot account for. The kernel's gate does not return when it refuses.
  $resourceAwarenessIsSettled = enforceResourceAwareness();
  $WorkflowSessionAdopted = FALSE;
  if ($RunningFromCLI && isset($_SERVER['argv'][1]) && $_SERVER['argv'][1] === '--run-workflow') $WorkflowSessionAdopted = adoptWorkflowSession();
  // / $EngineAnswer is empty for a request the application serves, page for one it draws the Engine's page for & runs no operation for,
  // / & answered for one the Engine wrote the whole answer to, which draws nothing & runs nothing. What a page may show is in $EnginePageState.
  // / The folder libraries are kept in is named before anything may ask a library for something, & before -fp makes it, from v5.0.0.
  $storageLocationIsNamed = establishStorageLocation();
  $EnginePageState = array();
  $EngineAnswer = answerEngineRequest();
  $sessionIsEstablished = establishEngineSession();
  if (!$sessionIsEstablished) errorEntry('Could not verify globals!', 11, TRUE);
  // / The Pipeline Core & what each pipeline declares. No pipeline code is executed here, & a pipeline's pipeline.php is loaded once a
  // / conversion is about to be dispatched. Enumeration warns about every pipeline it refuses, which verifyLogs() gave somewhere to go.
  // / A missing or mismatched Pipeline Core is a warning rather than an error, because the interface, the command line & every report
  // / still work without it. Nothing converts without it.
  $PipelineCoreActive = $PipelinesAreEnumerated = FALSE;
  $Pipelines = array();
  $PipelineCount = 0;
  list ($PipelineCoreActive, $PipelineCoreVersion) = verifyCoreComponent('Pipeline Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'pipelineCore.php', 'PipelineCoreVersion', $RequiredPipelineCoreVersion);
  if ($PipelineCoreActive && function_exists('enumeratePipelines')) {
    list ($PipelinesAreEnumerated, $Pipelines, $PipelineCount) = enumeratePipelines();
    // / A manager that verified nothing is worse than no manager, because it would send every conversion to a dispatcher with nothing
    // / behind it. Stand it down & use the fallback. An application that accepts no pipeline verified all it asked for, from v4.3.2.
    if (!$PipelinesAreEnumerated) $PipelineCoreActive = FALSE; }
  if (!$PipelineCoreActive) warningEntry('The Pipeline Core is unavailable. No conversion can run until it is repaired.');
  else if ($Verbose) logEntry('Verified the Pipeline Core. '.$PipelineCount.' conversion pipeline(s) are available.');
  // / The Gate Core judges what a file holds before the pipeline that will read it opens it, from v5.1.0. It is loaded where
  // / the application pins it & the Pipeline Core is loaded, because it runs the programs the pipelines name, with the Pipeline Core's
  // / allowlist filter. A missing or mismatched Gate Core is a warning, & a conversion whose pipeline names a gate program for its input
  // / is refused until it is repaired, because such a pipeline is never handed that input unjudged.
  $GateCoreActive = FALSE;
  $GateCoreVersion = '';
  if ($PipelineCoreActive && isset($RequiredGateCoreVersion) && is_string($RequiredGateCoreVersion) && trim($RequiredGateCoreVersion) !== '') {
    list ($GateCoreActive, $GateCoreVersion) = verifyCoreComponent('Gate Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'gateCore.php', 'GateCoreVersion', $RequiredGateCoreVersion);
    if (!$GateCoreActive) warningEntry('The Gate Core is unavailable. A conversion whose pipeline names a gate program for its input is refused until it is repaired.');
    else if ($Verbose) logEntry('Verified the Gate Core.'); }
  // / The Workflow Core reads, checks & runs workflows. It is loaded where workflows are enabled, & for --workflow, so an administrator can
  // / check a workflow before enabling them. A missing or mismatched Workflow Core costs workflows & nothing else, so it is a warning.
  $WorkflowCoreActive = FALSE;
  $WorkflowCoreVersion = '';
  if ($EnableWorkflows or ($RunningFromCLI && isset($_SERVER['argv'][1]) && $_SERVER['argv'][1] === '--workflow')) list ($WorkflowCoreActive, $WorkflowCoreVersion) = verifyCoreComponent('Workflow Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'workflowCore.php', 'WorkflowCoreVersion', $RequiredWorkflowCoreVersion);
  if ($EnableWorkflows && !$WorkflowCoreActive) warningEntry('The Workflow Core is unavailable. No workflow can run until it is repaired.');
  else if ($WorkflowCoreActive && $Verbose) logEntry('Verified the Workflow Core.');
  $EngineIsStarted = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sandboxPolicyIsValid, $sandboxPolicyStatus, $sandboxProvider, $resourceAwarenessIsSettled, $sessionIsEstablished, $storageLocationIsNamed);
  return $EngineIsStarted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a logo the page that keeps a folder from being listed may show, from v4.3.1.
// / Accepts the path, whether sanitizePath() accepted it & the hash it must have, which may be empty.
// / Returns the logo's bytes, its media type & why it was refused, in that order. Nothing was refused where the last is empty.
// / A logo is a PNG, a JPEG, a GIF or a WebP of 256 KiB at most, in a file that is not a link & lies inside the installation.
// / Its type is judged by what the file begins with & never by its name.
function readProtectionLogo($logoPath, $pathAccepted, $expectedHash) {
  // / Set variables.
  global $InstLoc, $EnableMemoryProtection;
  $LogoBytes = $LogoType = $LogoRefusal = '';
  $resolvedPath = $installationRoot = '';
  $logoSize = 0;
  if (!$pathAccepted) $LogoRefusal = 'its path is not one a file may have';
  else if (is_link((string)$logoPath) or !is_file((string)$logoPath)) $LogoRefusal = 'it is not a file, or it is a link';
  else {
    $resolvedPath = (string)@realpath((string)$logoPath);
    $installationRoot = rtrim((string)@realpath((string)$InstLoc), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
    $logoSize = (int)@filesize($resolvedPath);
    if ($resolvedPath === '' or strpos($resolvedPath, $installationRoot) !== 0) $LogoRefusal = 'it is not inside the installation';
    else if ($logoSize < 12 or $logoSize > 262144) $LogoRefusal = 'it is empty or larger than 256 KiB';
    else {
      $LogoBytes = (string)@file_get_contents($resolvedPath);
      if (strncmp($LogoBytes, "\x89PNG\r\n\x1a\n", 8) === 0) $LogoType = 'image/png';
      else if (strncmp($LogoBytes, "\xFF\xD8\xFF", 3) === 0) $LogoType = 'image/jpeg';
      else if (strncmp($LogoBytes, 'GIF8', 4) === 0) $LogoType = 'image/gif';
      else if (strncmp($LogoBytes, 'RIFF', 4) === 0 && substr($LogoBytes, 8, 4) === 'WEBP') $LogoType = 'image/webp';
      else $LogoRefusal = 'it is not a PNG, a JPEG, a GIF or a WebP';
      if ($LogoRefusal === '' && (string)$expectedHash !== '' && !hash_equals((string)$expectedHash, hash('sha256', $LogoBytes))) $LogoRefusal = 'it is not the file the Engine was distributed with'; } }
  // / A refused logo hands back nothing of itself.
  if ($LogoRefusal !== '') $LogoBytes = $LogoType = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $resolvedPath, $installationRoot, $logoSize, $logoPath, $pathAccepted, $expectedHash);
  return array($LogoBytes, $LogoType, $LogoRefusal); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build the page that keeps a folder from being listed, from v4.3.1.
// / Accepts nothing. Returns the page, whether it shows a logo & whether a page was built, in that order.
// / The page is the template component Resources/Engine/UI/protectionPage.html, so the Engine holds none of its markup.
// / It shows the logo the contract names in $EngineProtectionLogo, a file of the application's kept beside the
// / Engine's own. Otherwise it shows the Engine's own, Resources/Engine/UI/HRProprietary_logo.png, which is held
// / to its hash, because an application adds a logo beside it & never removes it or writes over it.
// / A logo is written into the page as a data URI, so the page asks for nothing else, works at any depth &
// / never names a file a web server will not serve. Where neither logo can be shown the page has none,
// / because a folder still needs its page.
// / Where the template cannot be read, the page rendered from it beside it, Resources/Engine/UI/index.html, is used.
function buildProtectionPage() {
  // / Set variables.
  global $InstLoc, $EngineProtectionLogo, $EnableMemoryProtection;
  $ProtectionPage = '';
  $PageShowsLogo = $PageWasBuilt = FALSE;
  $uiFolder = rtrim((string)$InstLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'Engine'.DIRECTORY_SEPARATOR.'UI';
  $defaultLogo = $uiFolder.DIRECTORY_SEPARATOR.'HRProprietary_logo.png';
  // / The hash the Engine's own logo is held to. It is a local, so no setting can change what the logo is held to,
  // / & because engine.php is required inside a function, where nothing set at the top of the file is global.
  $engineLogoSha256 = '6d75f246f3ee857b261023a7469a552087349c134f8969ef4228daf92a086e3e';
  $logoPath = $logoBytes = $logoType = $logoRefusal = $logoAlt = $templateText = '';
  $pathAccepted = FALSE;
  // / A transparent pixel stands in for a logo that cannot be shown, so the page never shows a broken image.
  $logoSource = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
  // / The application's own logo is tried first, where its contract names one.
  if (is_string($EngineProtectionLogo) && trim($EngineProtectionLogo) !== '') {
    list ($logoPath, $pathAccepted) = sanitizePath(rtrim((string)$InstLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.ltrim($EngineProtectionLogo, DIRECTORY_SEPARATOR), TRUE);
    list ($logoBytes, $logoType, $logoRefusal) = readProtectionLogo($logoPath, $pathAccepted, '');
    if ($logoRefusal === '') {
      $logoAlt = engineApplicationName();
      $PageShowsLogo = TRUE; }
    else warningEntry('The protection page logo '.printableText($EngineProtectionLogo, TRUE).' cannot be shown, because '.$logoRefusal.', so the Engine\'s own is shown in its place.'); }
  // / The Engine's own is shown otherwise.
  if (!$PageShowsLogo) {
    list ($logoBytes, $logoType, $logoRefusal) = readProtectionLogo($defaultLogo, TRUE, $engineLogoSha256);
    if ($logoRefusal === '') {
      $logoAlt = 'HRProprietary';
      $PageShowsLogo = TRUE; }
    else warningEntry('The Engine\'s own logo, Resources/Engine/UI/HRProprietary_logo.png, cannot be shown, because '.$logoRefusal.'. The protection page is built without a logo.'); }
  if ($PageShowsLogo) $logoSource = 'data:'.$logoType.';base64,'.base64_encode($logoBytes);
  // / The template is read, & where it cannot be, the page rendered from it is used whole.
  $templateText = (string)@file_get_contents($uiFolder.DIRECTORY_SEPARATOR.'protectionPage.html');
  if (strpos($templateText, '{{LOGO_SOURCE}}') !== FALSE && strpos($templateText, '{{LOGO_ALT}}') !== FALSE) {
    $ProtectionPage = str_replace(array('{{LOGO_SOURCE}}', '{{LOGO_ALT}}'), array($logoSource, htmlspecialchars($logoAlt, ENT_QUOTES | ENT_HTML5, 'UTF-8')), $templateText);
    $PageWasBuilt = TRUE; }
  else {
    warningEntry('The protection page template, Resources/Engine/UI/protectionPage.html, cannot be read, so the page rendered from it beside it is used.');
    $ProtectionPage = (string)@file_get_contents($uiFolder.DIRECTORY_SEPARATOR.'index.html');
    if (strpos($ProtectionPage, 'content="HRProprietary protection page"') !== FALSE) $PageWasBuilt = TRUE;
    else {
      $ProtectionPage = '';
      warningEntry('Neither the protection page template nor the page rendered from it can be read, so no protection page can be written.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $uiFolder, $defaultLogo, $engineLogoSha256, $logoPath, $logoBytes, $logoType, $logoRefusal, $logoAlt, $templateText, $pathAccepted, $logoSource);
  return array($ProtectionPage, $PageShowsLogo, $PageWasBuilt); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a folder the page that keeps it from being listed, from v4.3.1.
// / Accepts the folder. Returns whether it is protected & whether a page was written, in that order.
// / An index.html that is there already is left alone, because an application may have a real one.
// / The page is written by writeFileWithoutFollowing(), so a link put where it goes is replaced rather than
// / written through, & root writes it only in a folder held for root. What it refuses is said in a warning.
function writeProtectionPage($folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LocationIsProtected = $PageWasWritten = FALSE;
  $indexPath = $pageText = $writeNotice = '';
  $pageShowsLogo = $pageWasBuilt = $fileWasWritten = FALSE;
  $indexPath = rtrim((string)$folderPath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'index.html';
  if (is_link((string)$folderPath) or !is_dir((string)$folderPath) or is_link($indexPath)) $LocationIsProtected = FALSE;
  else if (file_exists($indexPath)) $LocationIsProtected = TRUE;
  else {
    list ($pageText, $pageShowsLogo, $pageWasBuilt) = buildProtectionPage();
    if ($pageWasBuilt) list ($fileWasWritten, $writeNotice) = writeFileWithoutFollowing($indexPath, $pageText, 0644);
    if ($fileWasWritten) $LocationIsProtected = $PageWasWritten = TRUE;
    else if ($writeNotice !== '') warningEntry('A protection page could not be written. '.$writeNotice); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $indexPath, $pageText, $writeNotice, $pageShowsLogo, $pageWasBuilt, $fileWasWritten, $folderPath);
  return array($LocationIsProtected, $PageWasWritten); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to create the folders a web request needs if they do not exist.
// / Accepts nothing. Returns whether every folder exists, the folders & how many were verified, in that order.
// / Maintenance folders are emptied by passing their children to cleanFiles().
// / cleanFiles() refuses to operate on an approved root, so the root itself is never passed.
// / Root never reaches this, so nothing here changes an owner.
// / Only a web request calls it, through prepareWebRequest(), after the kernel's admitWebRequest() has refused root with error 28.
// / It was the application's until v4.2.4.
// / Each folder a request makes inside the one its files are kept in, as $EngineSessionFolders names, is held to a real folder, from v5.1.7. A link at
// / its name is removed as a link & never followed, & a folder is made in its place. Every other folder may be where an administrator
// / chose to put it, through a link or not, so it is used as it was made.
function verifyRequiredDirs() {
  // / Set variables.
  global $ConvertLoc, $RequiredDirs, $RequiredSessionDirs, $RequiredIndexes, $RequiredCleanupFolders, $Verbose, $PermissionLevels, $DirSep, $InstLoc, $EnableMemoryProtection;
  $DirectoriesVerified = $directoriesProtected = 0;
  $locationIsProtected = $protectionWasWritten = $indexIsProtected = $indexWasWritten = FALSE;
  $protectionIsCurrent = $RequiredDirsExist = TRUE;
  $mustBeFolder = $linkWasRemoved = $folderIsReal = FALSE;
  $cleanupContents = $sessionDirs = array();
  $requiredDir = $requiredIndex = $requiredCleanupFolder = $cleanupEntry = $cleanupPath = '';
  $sessionDirs = (isset($RequiredSessionDirs) && is_array($RequiredSessionDirs)) ? $RequiredSessionDirs : array();
  // / The roots this sweep may clean under, named rather than assumed.
  // / cleanFiles refuses anything outside them, so this list is the whole of its authority
  // / & an empty list would refuse everything rather than allow everything.
  $allowedCleanupRoots = array($ConvertLoc);
  if (is_array($RequiredCleanupFolders)) $allowedCleanupRoots = array_merge($allowedCleanupRoots, $RequiredCleanupFolders);
  // / If the $ConvertLoc does not exist we stop execution rather than create one.
  if (!is_dir($ConvertLoc)) errorEntry('The specified Data Storage Directory does not exist at '.$ConvertLoc.'!', 1000, TRUE);
  // / Iterate through the array of required directories.
  foreach ($RequiredDirs as $requiredDir) {
    // / A folder of these is never a link. Removing one never follows it.
    $mustBeFolder = in_array($requiredDir, $sessionDirs, TRUE);
    clearstatcache(TRUE, $requiredDir);
    if ($mustBeFolder && is_link($requiredDir)) {
      $linkWasRemoved = @unlink($requiredDir);
      clearstatcache(TRUE, $requiredDir);
      if ($linkWasRemoved) warningEntry('A link was found where a folder a request makes belongs, at '.$requiredDir.'. It was removed, & a folder is made in its place.');
      else warningEntry('A link was found where a folder a request makes belongs, at '.$requiredDir.'. It could not be removed.'); }
    // / Try to create the currently selected directory if it does not already exist.
    if (!is_dir($requiredDir)) {
      @mkdir($requiredDir, $PermissionLevels);
      clearstatcache(TRUE, $requiredDir);
      if ($Verbose) logEntry('Created a directory at '.$requiredDir.'.'); }
    // / Re-check to see if our attempt to create the directory was successful.
    // / A folder of these is examined as it is, so a link at its name is not a folder here.
    $folderIsReal = (is_dir($requiredDir) && (!$mustBeFolder or !is_link($requiredDir)));
    if ($folderIsReal) {
      // / A directory that was ALREADY there is not news. Ten of these on every request
      // / buries the one line that matters, which is the summary at the end saying every
      // / required directory is present.
      // / A directory that had to be CREATED is still logged, because that is a change.
      $DirectoriesVerified++;
      // / Every directory this application creates is treated as HOSTED.
      // / Deciding which of them a web server can actually reach means knowing that
      // / server's configuration, which changes without this application being told.
      // / Protecting all of them costs one small file each & removes the question.
      // / The Engine writes it & the setting decides whether it does. Only a directory
      // / without an index is touched, so an application with a real one keeps it.
      if (function_exists('protectHostedLocation')) {
        list ($locationIsProtected, $protectionWasWritten) = protectHostedLocation($requiredDir);
        if ($protectionWasWritten) $directoriesProtected++;
        if (!$locationIsProtected) warningEntry('A required directory has no document root protection: '.$requiredDir); } }
    // / A single missing directory invalidates the whole check.
    else {
      $RequiredDirsExist = FALSE;
      errorEntry('Could not create a directory at '.$requiredDir.'!', 1001, TRUE); } }
  // / Make sure that each required directory has an index.html file for document root protection.
  // / It is the Engine's protection page, written where a folder has none, from v4.3.1. Until v4.3.1 the
  // / application's own index.html was copied over each of them on every request.
  foreach ($RequiredIndexes as $requiredIndex) {
    list ($indexIsProtected, $indexWasWritten) = writeProtectionPage($requiredIndex);
    if (!$indexIsProtected) warningEntry('A required directory has no document root protection: '.$requiredIndex); }
  // / Keep the DATA protection file correct on every request, beside the index files.
  // / It is the Engine's, & a request without an Engine was refused long before this line.
  // / A file that is not current does not stop a request, because the Engine has said why & the exposure check establishes whether it matters.
  // / A contract that gives no location the served role has nothing to keep current, so its application is not warned on every page it draws.
  // / One that gives a location the role & has it refused is still asked, so maintainDataProtection() still warns about it.
  if (function_exists('maintainDataProtection') && servedRoleIsGiven()) $protectionIsCurrent = maintainDataProtection();
  if (!$protectionIsCurrent && $Verbose) logEntry('The DATA protection file is not current. Run the -fp argument as root & read what it reports for DATA.');
  // / Clear the contents of each maintenance folder, then delete the folder itself.
  foreach ($RequiredCleanupFolders as $requiredCleanupFolder) {
    if (!is_dir($requiredCleanupFolder)) continue;
    // / Another request may have removed it by now, & then there is nothing in it to clear, from HRConvert2 v4.5.1. Purple_Team NCR-0095.
    redeclare($cleanupContents, @scandir($requiredCleanupFolder));
    if (is_array($cleanupContents)) foreach (array_diff($cleanupContents, array('.', '..')) as $cleanupEntry) {
      $cleanupPath = $requiredCleanupFolder.$DirSep.$cleanupEntry;
      @chmod($cleanupPath, $PermissionLevels);
      if (is_file($cleanupPath)) @unlink($cleanupPath);
      elseif (is_dir($cleanupPath)) cleanFiles($cleanupPath, $allowedCleanupRoots); }
    // / The folder itself is removed only once its contents are gone.
    @rmdir($requiredCleanupFolder); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $directoriesProtected, $locationIsProtected, $protectionWasWritten, $indexIsProtected, $indexWasWritten, $protectionIsCurrent, $allowedCleanupRoots, $requiredDir, $requiredIndex, $requiredCleanupFolder, $cleanupEntry, $cleanupPath, $cleanupContents, $mustBeFolder, $linkWasRemoved, $folderIsReal, $sessionDirs);
  return array($RequiredDirsExist, $RequiredDirs, $DirectoriesVerified); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a web request ready to be served, once the kernel has admitted it.
// / Accepts nothing. Returns TRUE once the request may be served.
// / Expired sessions are swept from the served folder & from the data location, & then the folders the request needs are made.
// / They are made last, from v5.2.1, because the sweep takes the folders of the request's own session too, once they are old enough, & a
// / session's served folder can be older than the files the session keeps.
// / The request holds both once it has swept & before it makes them, from HRConvert2 v4.5.1, so no other request's sweep, & not the listener's, takes them until
// / it has ended, as holdSessionFolders() says. Purple_Team NCR-0095 & NCR-0100.
// / A --File Deletion Age Threshold-- of 0 keeps files forever, so nothing is swept, from v5.0.0.
// / A sweep that cannot finish does not stop a request, because a session it missed is retried by the next one.
// / The build environment is removed by -fp as root, & an update runs -fp as it ends.
// / It was the application's main logic until v4.2.4.
function prepareWebRequest() {
  // / Set variables.
  global $ConvertTemp, $ConvertLoc, $ProtectedRootDirs, $RequiredDirs, $Verbose, $EnableMemoryProtection;
  $RequestIsPrepared = $requiredDirsExist = $temporaryFilesAreCleaned = $temporaryFilesAreDeepCleaned = $dataLocationIsCleaned = $dataLocationIsDeepCleaned = $sessionsAreSwept = FALSE;
  $requiredDirsVerified = $thresholdMinutes = 0;
  list ($sessionsAreSwept, $thresholdMinutes) = resolveDeleteThreshold();
  if (!$sessionsAreSwept) {
    if ($Verbose) logEntry('--File Deletion Age Threshold-- is 0, so files are kept forever & nothing was swept.'); }
  else {
    // / The following code removes old files from the whole DATA folder.
    list ($temporaryFilesAreCleaned, $temporaryFilesAreDeepCleaned) = cleanDataLocation($ConvertTemp, 'Temporary files', $thresholdMinutes, $ProtectedRootDirs, array($ConvertTemp));
    if (!$temporaryFilesAreCleaned) warningEntry('Could not fully clean the temporary location. Some expired sessions may remain & will be retried next request. Serving this request anyway.');
    else if ($Verbose) logEntry('Cleaned temporary location.');
    // / The following code removes old files from the $ConvertLoc.
    list ($dataLocationIsCleaned, $dataLocationIsDeepCleaned) = cleanDataLocation($ConvertLoc, 'Data location', $thresholdMinutes, $ProtectedRootDirs, array($ConvertLoc));
    if (!$dataLocationIsCleaned) warningEntry('Could not fully clean the data location. Some expired sessions may remain & will be retried next request. Serving this request anyway.');
    else if ($Verbose) logEntry('Cleaned convert location.'); }
  holdSessionFolders();
  list ($requiredDirsExist, $RequiredDirs, $requiredDirsVerified) = verifyRequiredDirs();
  if (!$requiredDirsExist) errorEntry('Could not verify required directories!', 12, TRUE);
  // / One line rather than one per directory. It says how many, so a count that drops is
  // / visible without every path being printed on every request.
  else if ($Verbose) logEntry('Verified '.$requiredDirsVerified.' required directories.');
  $RequestIsPrepared = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $requiredDirsExist, $temporaryFilesAreCleaned, $temporaryFilesAreDeepCleaned, $dataLocationIsCleaned, $dataLocationIsDeepCleaned, $requiredDirsVerified, $sessionsAreSwept, $thresholdMinutes);
  return $RequestIsPrepared; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to finish a web request once everything it serves has been printed.
// / Accepts nothing. Returns TRUE once the connection is closed & every detached worker has been waited for.
// / Nothing after the connection closes may produce any output, because the user has already been served.
// / This is the supervision half of the detached worker passthrough. A pipeline that launched a process which outlives the request
// / reported its PID through the sixth value of the pipeline contract, & runConversion() kept it in $DetachedWorkers. finishDetachedWorkers() reaps each
// / one & places what it made, from HRConvert2 v4.5.1. It is entirely generic, so it works for ANY pipeline that hands back a worker, not only for streaming.
// / The names are historical. Streaming was the first & for a long time the only user of this path, so the timeout is still
// / $StreamWatchTimeout. It was not renamed because an administrator's config.php names it & a rename would silently reset it on every
// / installation in the world.
// / See Documentation/ABOUT_PIPELINE_COMPONENTS.txt, contract 5, before writing a pipeline that uses this. Doing it by hand instead is how a process gets orphaned.
// / It was the application's main logic until v4.2.4.
function finishWebRequest() {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  $RequestIsFinished = $everyWorkerEnded = FALSE;
  $placedNames = array();
  if ($Verbose) logEntry('Closing connection.');
  closeClientConnection();
  // / What each file is called was told to the user when its worker began, & a worker that was ended has been logged where it was.
  list ($everyWorkerEnded, $placedNames) = finishDetachedWorkers();
  $RequestIsFinished = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $everyWorkerEnded, $placedNames);
  return $RequestIsFinished; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to request more runtime for a conversion that is still working.
// / Accepts the budget token, the number of seconds required & whether they are counted from now, in that order.
// / Seconds that are not counted from now are added to what the conversion already has.
// / Seconds that are begin its running time again, from HRConvert2 v4.5.1, as renewOperationBudget() asks before each command an operation runs.
// / A listener an earlier release started reads that as a request for more, & grants it as far as it grants any. Restarting it makes it this release's.
// / Returns TRUE when the extension was granted or was not needed.
function requestRuntimeExtension($budgetToken, $requestedSeconds, $countFromNow = FALSE) {
  // / Set variables.
  global $ResourceAwarenessActive, $ManagerSocketTimeout, $EnableMemoryProtection;
  $ExtensionWasGranted = FALSE;
  $requestPayload = $replyPayload = array();
  $messageWasDelivered = FALSE;
  if (!$ResourceAwarenessActive or (string)$budgetToken === '') $ExtensionWasGranted = TRUE;
  else {
    $requestPayload = array('RequestType' => 'extend', 'BudgetToken' => (string)$budgetToken, 'RequestedSeconds' => (int)$requestedSeconds, 'CountFromNow' => (bool)$countFromNow, 'WorkerPid' => getmypid());
    list ($messageWasDelivered, $replyPayload) = sendManagerMessage(buildManagerSocketPath('request-manager'), $requestPayload, 'worker', (int)$ManagerSocketTimeout * 3);
    // / An extension that was never answered is granted, for the same reason a budget request is.
    if (!isset($replyPayload['Approved'])) $ExtensionWasGranted = TRUE;
    else if ($replyPayload['Approved'] === TRUE) $ExtensionWasGranted = TRUE;
    else warningEntry('A runtime extension was refused. This worker may be reaped.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $requestPayload, $replyPayload, $messageWasDelivered, $budgetToken, $requestedSeconds, $countFromNow);
  return $ExtensionWasGranted; }
// / -----------------------------------------------------------------------------------
// / A function to report that a conversion has finished & release its budget.
// / Accepts the budget token issued at approval.
// / Returns TRUE when the release was acknowledged, or when there was nothing to release.
// / How the job's work ended goes with it, from v5.1.8, as takeJobOutcomes() gathers it, so the listener's totals cost no message of their own.
function releaseConversionBudget($budgetToken) {
  // / Set variables.
  global $ResourceAwarenessActive, $ManagerSocketTimeout, $EnableMemoryProtection, $Verbose;
  $BudgetWasReleased = FALSE;
  $requestPayload = $replyPayload = array();
  $messageWasDelivered = FALSE;
  if (!$ResourceAwarenessActive or (string)$budgetToken === '') $BudgetWasReleased = TRUE;
  else {
    $requestPayload = array('RequestType' => 'release', 'BudgetToken' => (string)$budgetToken, 'WorkerPid' => getmypid(), 'Outcomes' => takeJobOutcomes());
    list ($messageWasDelivered, $replyPayload) = sendManagerMessage(buildManagerSocketPath('request-manager'), $requestPayload, 'worker', (int)$ManagerSocketTimeout * 3);
    if ($messageWasDelivered && isset($replyPayload['Approved']) && $replyPayload['Approved'] === TRUE) $BudgetWasReleased = TRUE;
    else warningEntry('A budget token could not be released. The reaper will reclaim it.'); 
    if ($Verbose && $BudgetWasReleased) logEntry('Worker '.getmypid().' released budget token '.(string)$budgetToken.'.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $requestPayload, $replyPayload, $messageWasDelivered, $budgetToken);
  return $BudgetWasReleased; }
// / -----------------------------------------------------------------------------------
// / A function to ask the listener to terminate one tracked worker.
// / Accepts the budget token or the process identifier of the worker.
// / Returns TRUE when the worker was terminated.
// / It is a client of readManagerState, sendManagerMessage & buildManagerSocketPath, so it sits beside them.
function killTargetedWorker($workerTarget) {
  // / Set variables.
  global $ResourceAwarenessActive, $ManagerSocketTimeout, $Lol, $EnableMemoryProtection;
  $WorkerWasKilled = FALSE;
  $requestPayload = $replyPayload = $workerRegistry = array();
  $messageWasDelivered = $registryWasRead = FALSE;
  $cleanTarget = trim((string)$workerTarget);
  $targetPid = 0;
  $targetToken = '';
  if (!$ResourceAwarenessActive) print($Lol.'Resource awareness is unavailable, so no worker is tracked.'.$Lol);
  else if ($cleanTarget === '') print($Lol.'Supply a worker identifier or process identifier.'.$Lol);
  else {
    // / A numeric target is a process identifier. Anything else is treated as a token.
    if (ctype_digit($cleanTarget)) $targetPid = (int)$cleanTarget;
    else {
      $targetToken = preg_replace('/[^a-f0-9]/', '', strtolower($cleanTarget));
      list ($registryWasRead, $workerRegistry) = readManagerState('workers');
      if (isset($workerRegistry[$targetToken])) $targetPid = (int)$workerRegistry[$targetToken]['WorkerPid']; }
    if ($targetPid < 2) print($Lol.'That worker is not tracked.'.$Lol);
    else {
      $requestPayload = array('RequestType' => 'kill', 'WorkerPid' => $targetPid, 'BudgetToken' => $targetToken);
      list ($messageWasDelivered, $replyPayload) = sendManagerMessage(buildManagerSocketPath('core-manager'), $requestPayload, 'core', (int)$ManagerSocketTimeout);
      if ($messageWasDelivered && isset($replyPayload['Approved']) && $replyPayload['Approved'] === TRUE) $WorkerWasKilled = TRUE;
      print($Lol.($WorkerWasKilled ? 'Worker '.$targetPid.' terminated.' : 'Worker '.$targetPid.' could not be terminated.').$Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $requestPayload, $replyPayload, $workerRegistry, $messageWasDelivered, $registryWasRead, $cleanTarget, $targetPid, $targetToken, $workerTarget);
  return $WorkerWasKilled; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to start a worker of the application's own, from v4.3.1.
// / Accepts the argument beginning --app that the worker runs & one value for it, in that order.
// / Returns whether it started & what went wrong if it did not, in that order.
// / The worker is this application's entry point with that argument, run as the account this command runs as.
// / It is started through setsid -f, as a workflow's worker is, so it leads a session of its own & outlives the command that started it.
// / Only an argument beginning --app is started, so a worker runs nothing but what the handler the contract names answers.
// / Nothing passes through a shell. The value travels on the command line, which every account can read, so it holds only letters, digits & dashes.
// / An application hands over the name of a job, & keeps what the job is where only it can read.
// / This returns once the worker has been started. It does not wait for what the worker does, & the worker reports for itself.
// / No listener is asked, because a listener is the web server account's & the account that starts a worker may be root.
function startApplicationWorker($applicationArgument, $workerValue) {
  // / Set variables.
  global $InstLoc, $DirSep, $Verbose, $EnableMemoryProtection;
  $WorkerWasStarted = FALSE;
  $StartNotice = '';
  $cleanArgument = $cleanValue = $setsidPath = $phpPath = $entryPath = '';
  $commandParts = $processPipes = $processDescriptors = array();
  $workerProcess = FALSE;
  $exitStatus = -1;
  $cleanArgument = strtolower(trim((string)$applicationArgument));
  // / The value is handed over as it is or not at all. One with a space or a line break at either end is refused, & is not trimmed into another.
  $cleanValue = (string)$workerValue;
  $setsidPath = locateDependency('setsid');
  $phpPath = locateDependency('php');
  $entryPath = rtrim((string)$InstLoc, $DirSep).$DirSep.engineApplicationEntryPoint();
  if (preg_match('/^--app[a-z0-9-]*$/D', $cleanArgument) !== 1) $StartNotice = 'Only an argument beginning --app is started as a worker.';
  else if (preg_match('/^[A-Za-z0-9][A-Za-z0-9-]{0,63}$/D', $cleanValue) !== 1) $StartNotice = 'A worker is handed a value of letters, digits & dashes, 64 at most.';
  else if ($setsidPath === '' or $phpPath === '') $StartNotice = 'setsid or php could not be found, so the worker could not be started.';
  else if (!function_exists('proc_open')) $StartNotice = 'PHP has proc_open disabled, so the worker could not be started.';
  else {
    $commandParts = array($setsidPath, '-f', $phpPath, $entryPath, $cleanArgument, $cleanValue);
    $processDescriptors = array(0 => array('file', '/dev/null', 'r'), 1 => array('file', '/dev/null', 'w'), 2 => array('file', '/dev/null', 'w'));
    // / This does not use sandboxCommand(), because it starts a worker of the application's own code, which is not a dependency.
    $workerProcess = @proc_open($commandParts, $processDescriptors, $processPipes, (string)$InstLoc);
    if (!is_resource($workerProcess)) $StartNotice = 'The worker process could not be created.';
    else {
      $exitStatus = proc_close($workerProcess);
      $WorkerWasStarted = ($exitStatus === 0);
      if (!$WorkerWasStarted) $StartNotice = 'setsid exited with status '.$exitStatus.', so the worker may not have started.';
      else if ($Verbose) logEntry('Started a worker for '.$cleanArgument.' '.$cleanValue.'.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanArgument, $cleanValue, $setsidPath, $phpPath, $entryPath, $commandParts, $processPipes, $processDescriptors, $workerProcess, $exitStatus, $applicationArgument, $workerValue);
  return array($WorkerWasStarted, $StartNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a shared manager state file.
// / Accepts the short state name.
// / Returns a success boolean & the state array, in that order.
// / State is shared through the filesystem because every manager is a separate process.
// / Root reads none of it. The web server account writes every state file, in a folder it
// / owns, so root hands each command that needs one to that account instead.
function readManagerState($stateName) {
  // / Set variables.
  global $ManagerSocketDir, $DirSep, $RunningAsRoot, $EnableMemoryProtection;
  $StateWasRead = FALSE;
  $ManagerState = array();
  $statePath = $stateContents = '';
  $decodedState = array();
  $cleanStateName = preg_replace('/[^A-Za-z0-9\-]/', '', (string)$stateName);
  if ($RunningAsRoot) warningEntry('Root does not read the '.$cleanStateName.' state, because the web server account writes it. Nothing was read.');
  else if ($cleanStateName !== '') {
    $statePath = $ManagerSocketDir.$DirSep.$cleanStateName.'.state';
    if (file_exists($statePath)) {
      $stateContents = @file_get_contents($statePath);
      if (is_string($stateContents) && $stateContents !== '') {
        $decodedState = json_decode($stateContents, TRUE);
        if (is_array($decodedState)) {
          $ManagerState = $decodedState;
          $StateWasRead = TRUE; } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $statePath, $stateContents, $decodedState, $cleanStateName, $stateName);
  return array($StateWasRead, $ManagerState); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a shared manager state file.
// / Accepts the short state name & the array to store.
// / Returns TRUE when the file was written completely.
// /
// / Root writes none of it, because the socket folder is the web server account's & root could not write there safely.
// / -k is handed to the web server account.
// / The Environment Manager keeps its state at the top of the data root, which root owns, through writeEnvironmentState().
function writeManagerState($stateName, $stateData) {
  // / Set variables.
  global $ManagerSocketDir, $DirSep, $RunningAsRoot, $EnableMemoryProtection;
  $StateWasWritten = FALSE;
  $statePath = $stateContents = '';
  $bytesWritten = 0;
  $cleanStateName = preg_replace('/[^A-Za-z0-9\-]/', '', (string)$stateName);
  if ($RunningAsRoot) warningEntry('Root does not write the '.$cleanStateName.' state, because it belongs to the web server account. Nothing was written.');
  else if ($cleanStateName !== '' && is_array($stateData)) {
    $statePath = $ManagerSocketDir.$DirSep.$cleanStateName.'.state';
    $stateContents = json_encode($stateData);
    $bytesWritten = @file_put_contents($statePath, $stateContents, LOCK_EX);
    if ($bytesWritten === strlen($stateContents)) {
      @chmod($statePath, 0600);
      $StateWasWritten = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $statePath, $stateContents, $bytesWritten, $cleanStateName, $stateName, $stateData);
  return $StateWasWritten; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the Environment Manager's state file.
// / Accepts nothing. Returns the path, or an empty string when the data root is not known.
// / It sits at the top of the data root, root owned & readable by the web server account's
// / group. Root owns that folder, so no other account can replace a name in it, & the web
// / server account can read what a pass found, which is how --status reports the last one.
// / The Engine folder would hide it from every account the state is for, because only root can read inside it.
// / It is not a secret, & Secrets holds secrets alone.
// / The install secret is kept in Secrets, with a copy beside this file.
function environmentStatePath() {
  // / Set variables.
  global $DataRootLoc, $EnableMemoryProtection;
  $StatePath = '';
  if (isset($DataRootLoc) && is_string($DataRootLoc) && trim($DataRootLoc) !== '') $StatePath = rtrim($DataRootLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.engineApplicationSlug().'-environment.state';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $StatePath is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $StatePath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the Environment Manager's state file.
// / Accepts nothing. Returns whether it was read, the state & a status word, in that order.
// / The status is 'read', 'absent', 'unreadable' or 'corrupt'.
// / Root & every other account read it through the kernel alike. A name that is not a plain
// / file cannot redirect or hold a reader, & a state file is a few kilobytes, so a megabyte is
// / a generous bound on what is read.
function readEnvironmentState() {
  // / Set variables.
  global $EnableMemoryProtection;
  $StateWasRead = FALSE;
  $EnvironmentState = array();
  $StateStatus = 'absent';
  $statePath = $stateContents = $readNotice = '';
  $fileWasRead = FALSE;
  $decodedState = NULL;
  $statePath = environmentStatePath();
  if ($statePath !== '') clearstatcache(TRUE, $statePath);
  if ($statePath === '' or (!file_exists($statePath) && !is_link($statePath))) $StateStatus = 'absent';
  else {
    list ($fileWasRead, $stateContents, $readNotice) = readFileWithoutFollowing($statePath, 1048576);
    if (!$fileWasRead) $StateStatus = 'unreadable';
    else {
      $decodedState = json_decode($stateContents, TRUE);
      if (!is_array($decodedState)) $StateStatus = 'corrupt';
      else {
        $EnvironmentState = $decodedState;
        $StateWasRead = TRUE;
        $StateStatus = 'read'; } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $statePath, $stateContents, $readNotice, $fileWasRead, $decodedState);
  return array($StateWasRead, $EnvironmentState, $StateStatus); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write the Environment Manager's state file.
// / Accepts the state to record. Returns TRUE when it was written.
// / Only root writes it. The kernel writes a new file & renames it into place, so a reader
// / sees the old state or the new one & never part of either, & nothing planted at the name
// / is followed. The owner stays root & only the group becomes the web server account's, so
// / that account can read what a pass found & can never change it.
function writeEnvironmentState($stateData) {
  // / Set variables.
  global $RunningAsRoot, $ApacheUser, $EnableMemoryProtection;
  $StateWasWritten = FALSE;
  $statePath = $writeNotice = $groupNotice = '';
  $stateContents = FALSE;
  $fileWasWritten = $groupWasChanged = FALSE;
  $statePath = environmentStatePath();
  if (!$RunningAsRoot) warningEntry('Only root writes the Environment Manager\'s state. Nothing was written.');
  else if ($statePath === '' or !is_array($stateData)) warningEntry('The Environment Manager\'s state has nowhere to go, because the data location is not known. Nothing was written.');
  else {
    $stateContents = json_encode($stateData, JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($stateContents)) warningEntry('The Environment Manager\'s state could not be encoded. Nothing was written.');
    else {
      list ($fileWasWritten, $writeNotice) = writeFileWithoutFollowing($statePath, $stateContents, 0640);
      if (!$fileWasWritten) warningEntry('The Environment Manager\'s state could not be written. '.$writeNotice);
      else {
        list ($groupWasChanged, $groupNotice) = changeOwnerWithoutFollowing($statePath, '', (string)$ApacheUser);
        if (!$groupWasChanged) warningEntry($groupNotice.' The web server account cannot read the Environment Manager\'s state until it is.');
        $StateWasWritten = TRUE; } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $statePath, $writeNotice, $groupNotice, $stateContents, $fileWasWritten, $groupWasChanged, $stateData);
  return $StateWasWritten; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to remove root's own logfiles once they are older than a number of days.
// / Accepts the number of days to keep. Returns whether the folder was examined & how many
// / files were removed, in that order.
// / Root's log folder is Engine, which no other account can read or clean, so nothing but root
// / would ever remove an old one. The Environment Manager calls this every pass, watching or
// / repairing, because removing root's own files from root's own folder changes nothing about
// / the host. Only a name shaped like one of root's logfiles is considered, so the state, the
// / lock & the supply chain report are never touched, & each file is removed through the
// / kernel, which never follows a link.
function pruneRootLogs($retentionDays) {
  // / Set variables.
  global $EngineDir, $ApplicationName, $RunningAsRoot, $EnableMemoryProtection;
  $FolderWasExamined = FALSE;
  $FilesRemoved = 0;
  $folderIsHeld = $fileWasRemoved = FALSE;
  $holdNotice = $removalNotice = $logPattern = $candidateName = $candidatePath = '';
  $candidateNames = $candidateStatus = array();
  $oldestKept = $candidateType = 0;
  if (!$RunningAsRoot) warningEntry('Only root prunes root\'s logfiles. Nothing was removed.');
  else if (!isset($EngineDir) or !is_string($EngineDir) or $EngineDir === '' or !is_dir($EngineDir)) warningEntry('Root\'s log folder does not exist yet, so no old logfile was removed. Run -fp to create it.');
  else {
    list ($folderIsHeld, $holdNotice) = folderIsHeldForRoot($EngineDir);
    if (!$folderIsHeld) warningEntry('Root\'s old logfiles were not removed. '.$holdNotice);
    else {
      $FolderWasExamined = TRUE;
      $oldestKept = time() - (max(1, (int)$retentionDays) * 86400);
      // / The name verifyLogs gives a logfile. The application, the role, the increment, the
      // / date & an optional hash, in that order.
      $logPattern = '/^'.preg_quote((string)$ApplicationName, '/').'_[A-Za-z0-9-]+_[0-9]+_[0-9_]+(_[A-Za-z0-9]+)?\.txt$/';
      $candidateNames = @scandir($EngineDir);
      if (!is_array($candidateNames)) $candidateNames = array();
      foreach ($candidateNames as $candidateName) {
        if (preg_match($logPattern, (string)$candidateName) !== 1) continue;
        $candidatePath = rtrim($EngineDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.(string)$candidateName;
        clearstatcache(TRUE, $candidatePath);
        $candidateStatus = @lstat($candidatePath);
        if (!is_array($candidateStatus)) continue;
        // / A plain file or a link & nothing else, & only once it is older than the retention.
        $candidateType = ((int)$candidateStatus['mode'] & 0170000);
        if (($candidateType !== 0100000 && $candidateType !== 0120000) or (int)$candidateStatus['mtime'] >= $oldestKept) continue;
        list ($fileWasRemoved, $removalNotice) = removeFileWithoutFollowing($candidatePath);
        if ($fileWasRemoved) $FilesRemoved++;
        else warningEntry('An old logfile of root\'s could not be removed. '.$removalNotice); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderIsHeld, $fileWasRemoved, $holdNotice, $removalNotice, $logPattern, $candidateName, $candidatePath, $candidateNames, $candidateStatus, $oldestKept, $candidateType, $retentionDays);
  return array($FolderWasExamined, $FilesRemoved); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the newest warnings & errors in the logfiles this request's account writes, for an administrator's page, from v5.1.7.
// / Accepts the most entries to hand back, from 1 to 200. Returns whether every logfile was read, the entries, newest first, & a sanity
// / check, in that order.
// / Each entry is its Tier, warning or error, its Time as the log wrote it & its Text, which is the rest of its first line, at most 500
// / characters, with whatever is not UTF-8 replaced, so a page shows it as text.
// / Only the folder this request logs to is read, & in it only a logfile named as verifyLogs() names this application's, for today's date
// / or yesterday's. So root's logfiles, which are in Engine & are root's alone, are never read, & neither is anything else in the folder.
// / Each is opened as readFileWithoutFollowing() opens a file: a plain file with one name, opened without waiting, & refused where the name
// / changed while it was opened. At most 16 logfiles are read, the one written last first, & at most the last 128 KiB of each, so a logfile
// / grown large is never read whole, & what is kept is trimmed after each, so a page is drawn as quickly as ever.
// / Entries are newest first by the minute each was written, then by the logfile written last & the line written last.
// / Nothing is logged here, because a page that reads the log would otherwise write to it each time it is drawn. A logfile that cannot be
// / read is what the first value says.
// / Returns a sanity check, because it is longer than 35 lines. No more entries are handed back than were asked for, & each is a warning or an error.
function recentLogWarnings($maximumEntries) {
  // / Set variables.
  global $LogDir, $ApplicationName, $EnableMemoryProtection;
  $LogsWereRead = TRUE;
  $LogEntries = array();
  $EntriesAreJudged = FALSE;
  $logFolder = $namePattern = $logName = $logPath = $logText = $logLine = $entryText = '';
  $folderEntries = $logTimes = $logStatuses = $pathStatus = $handleStatus = $logLines = $lineMatch = $minuteKeys = $fileKeys = $lineKeys = $logEntry = $entryMoment = array();
  $logHandle = FALSE;
  $entryLimit = $logTime = $readFrom = $lineIndex = 0;
  $entryLimit = max(1, min(200, (int)$maximumEntries));
  $logFolder = rtrim((string)$LogDir, DIRECTORY_SEPARATOR);
  // / The name verifyLogs() gives a logfile, for today & yesterday alone. The application, the role, the increment, the date & an optional hash.
  $namePattern = '/^'.preg_quote((string)$ApplicationName, '/').'_[A-Za-z0-9-]{1,64}_[0-9]{1,9}_(?:'.preg_quote(date('m_d_y'), '/').'|'.preg_quote(date('m_d_y', time() - 86400), '/').')(?:_[A-Za-z0-9]{1,64})?\.txt$/D';
  // / A folder that is missing, or is a link, is never read, & says not every logfile was.
  if ($logFolder !== '' && is_dir($logFolder) && !is_link($logFolder)) $folderEntries = @scandir($logFolder);
  else $folderEntries = FALSE;
  if (!is_array($folderEntries)) list ($LogsWereRead, $folderEntries) = array(FALSE, array());
  foreach ($folderEntries as $logName) if (preg_match($namePattern, (string)$logName) === 1) {
    redeclare($logPath, $logFolder.DIRECTORY_SEPARATOR.(string)$logName);
    clearstatcache(TRUE, $logPath);
    $pathStatus = @lstat($logPath);
    if (is_array($pathStatus) && ((int)$pathStatus['mode'] & 0170000) === 0100000 && (int)$pathStatus['nlink'] === 1) list ($logTimes[$logPath], $logStatuses[$logPath]) = array((int)$pathStatus['mtime'], $pathStatus);
    else $LogsWereRead = FALSE; }
  arsort($logTimes, SORT_NUMERIC);
  foreach (array_slice($logTimes, 0, 16, TRUE) as $logPath => $logTime) {
    $logHandle = @fopen($logPath, 'rn');
    $handleStatus = ($logHandle === FALSE) ? FALSE : @fstat($logHandle);
    if (!is_array($handleStatus) or ((int)$handleStatus['mode'] & 0170000) !== 0100000 or $handleStatus['dev'] !== $logStatuses[$logPath]['dev'] or $handleStatus['ino'] !== $logStatuses[$logPath]['ino']) $LogsWereRead = FALSE;
    else {
      $readFrom = max(0, (int)$handleStatus['size'] - 131072);
      redeclare($logText, ($readFrom === 0 or @fseek($logHandle, $readFrom) === 0) ? (string)@stream_get_contents($logHandle, 131072) : '');
      $logLines = explode("\n", $logText);
      // / A logfile read from part of the way through begins part of the way through a line, which is let go.
      if ($readFrom > 0) array_shift($logLines);
      foreach ($logLines as $lineIndex => $logLine) {
        if (preg_match('/^(WARNING|ERROR)!!! [0-9]{5,}, ([A-Z][a-z]+ [0-9]{1,2}, [0-9]{4}, [0-9]{1,2}:[0-9]{2} [ap]m|Unknown Time), (.+)$/D', rtrim((string)$logLine, "\r"), $lineMatch) !== 1) continue;
        redeclare($entryText, (string)mb_scrub((string)$lineMatch[3], 'UTF-8'));
        if (mb_strlen($entryText, 'UTF-8') > 500) redeclare($entryText, mb_substr($entryText, 0, 499, 'UTF-8').'…');
        // / The minute is read as composeLogEntry() wrote it, & a time it could not write sorts last.
        $entryMoment = date_parse_from_format('F j, Y, g:i a', (string)$lineMatch[2]);
        $LogEntries[] = array('Tier' => strtolower((string)$lineMatch[1]), 'Time' => (string)$lineMatch[2], 'Text' => $entryText);
        list ($minuteKeys[], $fileKeys[], $lineKeys[]) = array((is_array($entryMoment) && (int)($entryMoment['error_count'] ?? 1) === 0) ? (int)mktime((int)$entryMoment['hour'],
          (int)$entryMoment['minute'], 0, (int)$entryMoment['month'], (int)$entryMoment['day'], (int)$entryMoment['year']) : 0, (int)$logTime, (int)$lineIndex); }
      // / What is kept is trimmed after each logfile, so it never holds more than one logfile's entries beyond what is asked for.
      if (count($LogEntries) > 0) array_multisort($minuteKeys, SORT_DESC, SORT_NUMERIC, $fileKeys, SORT_DESC, SORT_NUMERIC, $lineKeys, SORT_DESC, SORT_NUMERIC, $LogEntries);
      list ($LogEntries, $minuteKeys, $fileKeys, $lineKeys) = array(array_slice($LogEntries, 0, $entryLimit), array_slice($minuteKeys, 0, $entryLimit), array_slice($fileKeys, 0, $entryLimit), array_slice($lineKeys, 0, $entryLimit)); }
    if ($logHandle !== FALSE) @fclose($logHandle); }
  $EntriesAreJudged = (count($LogEntries) <= $entryLimit);
  foreach ($LogEntries as $logEntry) if (!in_array($logEntry['Tier'], array('warning', 'error'), TRUE)) $EntriesAreJudged = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LogsWereRead, $LogEntries & $EntriesAreJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $logFolder, $namePattern, $logName, $logPath, $logText, $logLine, $entryText, $folderEntries, $logTimes, $logStatuses, $pathStatus, $handleStatus, $logLines, $lineMatch, $minuteKeys, $fileKeys, $lineKeys, $logEntry, $logHandle, $entryMoment, $entryLimit, $logTime, $readFrom, $lineIndex, $maximumEntries);
  return array($LogsWereRead, $LogEntries, $EntriesAreJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to poll actual system resource consumption.
// / Accepts no arguments.
// / Returns a success boolean & an array describing the host, in that order.
// / Load average is the primary signal because it reflects queued work, not just used memory.
// / LoadWasRead & MemoryWasRead say which figures were measured, from v5.1.8, because the zero that stands for one that was not is no reading.
function pollSystemResources() {
  // / Set variables.
  global $EnableMemoryProtection;
  $ResourcesPolled = FALSE;
  $SystemResources = array('CpuCount' => 1, 'LoadAverage' => 0.0, 'LoadPercentage' => 0.0, 'LoadWasRead' => FALSE, 'MemoryTotalKb' => 0, 'MemoryAvailableKb' => 0, 'MemoryUsedPercentage' => 0.0, 'MemoryWasRead' => FALSE);
  $loadAverages = array();
  $memoryInfo = $cpuInfo = '';
  $memoryMatches = array();
  $cpuCount = 1;
  $memoryWasRead = FALSE;
  // / Processor count. nproc is not always present, so cpuinfo is the fallback.
  $cpuInfo = @file_get_contents('/proc/cpuinfo');
  // / Only a line that begins with the processor field is counted. substr_count matched the
  // / word anywhere in the file, including inside a model name that contains it, & every
  // / spurious match inflated the budget this host is willing to hand out.
  if (is_string($cpuInfo) && $cpuInfo !== '') $cpuCount = max(1, preg_match_all('/^processor\s*:/m', $cpuInfo));
  $SystemResources['CpuCount'] = $cpuCount;
  // / Load average over one minute.
  if (function_exists('sys_getloadavg')) {
    $loadAverages = sys_getloadavg();
    if (is_array($loadAverages) && isset($loadAverages[0])) {
      $SystemResources['LoadAverage'] = (float)$loadAverages[0];
      $SystemResources['LoadPercentage'] = round(((float)$loadAverages[0] / $cpuCount) * 100, 2);
      $SystemResources['LoadWasRead'] = TRUE;
      $ResourcesPolled = TRUE; } }
  // / Available memory rather than free memory. Free memory excludes reclaimable cache.
  $memoryInfo = @file_get_contents('/proc/meminfo');
  if (is_string($memoryInfo) && $memoryInfo !== '') {
    if (preg_match('/MemTotal:\s+(\d+)/', $memoryInfo, $memoryMatches)) $SystemResources['MemoryTotalKb'] = (int)$memoryMatches[1];
    if (preg_match('/MemAvailable:\s+(\d+)/', $memoryInfo, $memoryMatches)) {
      $SystemResources['MemoryAvailableKb'] = (int)$memoryMatches[1];
      $memoryWasRead = TRUE; }
    // / The percentage is only calculated when MemAvailable was actually found.
    // / MemAvailable arrived in Linux 3.14 & some container runtimes still do not expose it.
    // / Calculating regardless read the initialized zero as no memory available, reported
    // / 100 percent pressure, & drove the usable budget to zero. Every conversion on such a
    // / host was then refused for insufficient budget, permanently, with nothing in the log
    // / that pointed at the cause.
    if ($memoryWasRead && $SystemResources['MemoryTotalKb'] > 0) {
      $SystemResources['MemoryUsedPercentage'] = round((1 - ($SystemResources['MemoryAvailableKb'] / $SystemResources['MemoryTotalKb'])) * 100, 2);
      $SystemResources['MemoryWasRead'] = TRUE; }
    else if (!$memoryWasRead) warningEntry('This kernel does not report MemAvailable, so the resource budget is governed by load average alone.');
    $ResourcesPolled = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $loadAverages, $memoryInfo, $cpuInfo, $memoryMatches, $cpuCount, $memoryWasRead);
  return array($ResourcesPolled, $SystemResources); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to recalculate the resource budget against observed system load.
// / Accepts the polled resource array & the currently allocated budget.
// / Returns a success boolean & the budget array, in that order.
// / The budget shrinks when the host is already busy, so an idle server is not throttled
// / & a loaded server stops accepting work before it falls over.
function calculateResourceBudget($systemResources, $allocatedBudget) {
  // / Set variables.
  global $TotalResourceBudget, $ReserveResourcePercentage, $EnableMemoryProtection;
  $BudgetCalculated = FALSE;
  $ResourceBudget = array('TotalBudget' => 0, 'ReserveBudget' => 0, 'AllocatedBudget' => 0, 'RemainingBudget' => 0, 'ConsumedBudget' => 0, 'AllowNextWorker' => FALSE, 'BudgetTime' => time());
  $baseBudget = $reserveBudget = $pressurePenalty = $usableBudget = $reserveShare = 0;
  $highestPressure = 0.0;
  if (is_array($systemResources)) {
    // / A configured budget of zero derives the budget from the processor count.
    $baseBudget = (int)$TotalResourceBudget;
    if ($baseBudget < 1) $baseBudget = max(1, (int)$systemResources['CpuCount']) * 100;
    // / A reserve outside nought to a hundred is a configuration mistake rather than an
    // / instruction. Left unclamped, a value above a hundred reserved more than the whole
    // / budget & refused every conversion without ever saying why.
    $reserveShare = (int)$ReserveResourcePercentage;
    if ($reserveShare < 0) $reserveShare = 0;
    if ($reserveShare > 100) {
      warningEntry('The configured reserve share is above 100 percent. It was treated as 100.');
      $reserveShare = 100; }
    $reserveBudget = (int)floor($baseBudget * ($reserveShare / 100));
    // / Whichever of load or memory is under more pressure governs the budget.
    $highestPressure = max((float)$systemResources['LoadPercentage'], (float)$systemResources['MemoryUsedPercentage']);
    if ($highestPressure > 100) $highestPressure = 100;
    $pressurePenalty = (int)floor($baseBudget * ($highestPressure / 100));
    $usableBudget = $baseBudget - $reserveBudget - $pressurePenalty;
    if ($usableBudget < 0) $usableBudget = 0;
    $ResourceBudget['TotalBudget'] = $baseBudget;
    $ResourceBudget['ReserveBudget'] = $reserveBudget;
    $ResourceBudget['AllocatedBudget'] = (int)$allocatedBudget;
    $ResourceBudget['ConsumedBudget'] = (int)$allocatedBudget + $pressurePenalty;
    $ResourceBudget['RemainingBudget'] = $usableBudget - (int)$allocatedBudget;
    if ($ResourceBudget['RemainingBudget'] < 0) $ResourceBudget['RemainingBudget'] = 0;
    if ($ResourceBudget['RemainingBudget'] > 0) $ResourceBudget['AllowNextWorker'] = TRUE;
    $BudgetCalculated = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $baseBudget, $reserveBudget, $pressurePenalty, $usableBudget, $reserveShare, $highestPressure, $systemResources, $allocatedBudget);
  return array($BudgetCalculated, $ResourceBudget); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether one budget request may proceed.
// / Accepts the budget array, the tracked worker registry, the conversion cost & the
// / expected runtime, in that order.
// / Returns an approval boolean & a denial reason string, in that order.
// / Nothing is refused for its expected runtime, from HRConvert2 v4.5.1. registerTrackedWorker() gives it no more than --Maximum Expected Runtime--, & until
// / then one that asked for more was refused here. Purple_Team NCR-0096.
function evaluateBudgetRequest($resourceBudget, $workerRegistry, $conversionCost, $expectedRuntime) {
  // / Set variables.
  global $MaxConcurrentWorkers, $EnableMemoryProtection;
  $RequestApproved = FALSE;
  $DenialReason = '';
  $requestedCost = (int)$conversionCost;
  $trackedWorkers = count($workerRegistry);
  if ($requestedCost < 1) $requestedCost = 1;
  if ((int)$MaxConcurrentWorkers > 0 && $trackedWorkers >= (int)$MaxConcurrentWorkers) $DenialReason = 'The concurrent worker limit has been reached.';
  else if (!isset($resourceBudget['RemainingBudget'])) $DenialReason = 'The resource budget is unavailable.';
  else if ((int)$resourceBudget['RemainingBudget'] < $requestedCost) $DenialReason = 'The remaining resource budget is insufficient.';
  else $RequestApproved = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $requestedCost, $trackedWorkers, $resourceBudget, $workerRegistry, $conversionCost, $expectedRuntime);
  return array($RequestApproved, $DenialReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to add up the budget every tracked worker holds.
// / Accepts the tracked worker registry. Returns the total, in cost units.
// / The Resource Manager works its budget out from this each time it is asked for one, so what is
// / left is always what the conversions in flight have not taken.
function trackedWorkerCost($workerRegistry) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TrackedCost = 0;
  $workerRecord = array();
  if (is_array($workerRegistry)) foreach ($workerRegistry as $workerRecord) $TrackedCost = $TrackedCost + (int)($workerRecord['ConversionCost'] ?? 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workerRecord, $workerRegistry);
  return $TrackedCost; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to add an approved worker to the tracked registry.
// / Accepts the worker process identifier, the cost & the expected runtime.
// / Returns a success boolean & the issued budget token, in that order.
// / It is given no more than --Maximum Expected Runtime--, from HRConvert2 v4.5.1, & never less than a second, because findStaleWorkers() would judge a worker given
// / none overdue on its very first sweep.
function registerTrackedWorker(&$workerRegistry, $workerPid, $conversionCost, $expectedRuntime) {
  // / Set variables.
  global $MaxExpectedRuntime, $EnableMemoryProtection;
  $WorkerWasRegistered = FALSE;
  $BudgetToken = bin2hex(random_bytes(12));
  // / The kernel start time is recorded beside the number, so the worker can still be
  // / identified after the number itself has been reused by something else.
  $workerRegistry[$BudgetToken] = array(
    'WorkerPid' => (int)$workerPid,
    'ProcessStartTime' => readProcessStartTime((int)$workerPid),
    'ConversionCost' => (int)$conversionCost,
    'ExpectedRuntime' => min(max(1, (int)$expectedRuntime), max(1, (int)$MaxExpectedRuntime)),
    'StartTime' => time(),
    'CheckTime' => time(),
    'Extensions' => 0);
  // / The assignment above cannot fail, so the registration is confirmed by reading the
  // / record back rather than by testing that the key exists.
  if (isset($workerRegistry[$BudgetToken]['WorkerPid']) && $workerRegistry[$BudgetToken]['WorkerPid'] === (int)$workerPid) $WorkerWasRegistered = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workerPid, $conversionCost, $expectedRuntime);
  return array($WorkerWasRegistered, $BudgetToken); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to remove a completed worker from the tracked registry.
// / Accepts the budget token issued at registration.
// / Returns TRUE when the worker was found & released.
function releaseTrackedWorker(&$workerRegistry, $budgetToken) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WorkerWasReleased = FALSE;
  $cleanToken = preg_replace('/[^a-f0-9]/', '', (string)$budgetToken);
  if ($cleanToken !== '' && isset($workerRegistry[$cleanToken])) {
    unset($workerRegistry[$cleanToken]);
    $WorkerWasReleased = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanToken, $budgetToken);
  return $WorkerWasReleased; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to extend the expected runtime of a tracked worker.
// / Accepts the budget token & the number of seconds requested.
// / Returns an approval boolean & the new expected runtime, in that order.
function extendTrackedWorker(&$workerRegistry, $budgetToken, $requestedSeconds) {
  // / Set variables.
  global $MaxRuntimeExtensions, $MaxExpectedRuntime, $EnableMemoryProtection;
  $ExtensionApproved = FALSE;
  $NewExpectedRuntime = 0;
  $cleanToken = preg_replace('/[^a-f0-9]/', '', (string)$budgetToken);
  $proposedRuntime = 0;
  if ($cleanToken !== '' && isset($workerRegistry[$cleanToken])) {
    $NewExpectedRuntime = (int)$workerRegistry[$cleanToken]['ExpectedRuntime'];
    $proposedRuntime = $NewExpectedRuntime + max(1, (int)$requestedSeconds);
    if ((int)$workerRegistry[$cleanToken]['Extensions'] < (int)$MaxRuntimeExtensions && $proposedRuntime <= (int)$MaxExpectedRuntime) {
      $workerRegistry[$cleanToken]['ExpectedRuntime'] = $proposedRuntime;
      $workerRegistry[$cleanToken]['Extensions'] = (int)$workerRegistry[$cleanToken]['Extensions'] + 1;
      $workerRegistry[$cleanToken]['CheckTime'] = time();
      $NewExpectedRuntime = $proposedRuntime;
      $ExtensionApproved = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanToken, $proposedRuntime, $budgetToken, $requestedSeconds);
  return array($ExtensionApproved, $NewExpectedRuntime); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to begin the running time of a tracked worker again, from HRConvert2 v4.5.1.
// / Accepts the tracked worker registry, by reference, the budget token & the number of seconds it may take from now, in that order.
// / Returns an approval boolean & the new expected runtime, in that order.
// / A worker that asks is working, & is about to run a command, to take a file in or to place one. It is given what it asks for from now, & no more than
// / --Maximum Expected Runtime--, however much it asks for, so it is never refused for its time. What it has left already is never cut short.
// / The second it asks in is counted whole, so a command that is given all of that time ends before its worker is overdue.
// / The extensions it was given are left as they are, because an operation on a hundred files may ask a hundred times.
// / When it began is left as it was, so how long the job has run is still told truly, & what it is expected to take in all grows instead.
// / A worker that is not tracked here took its budget from a listener that was running before this one. Nothing here will end it, so it is told to go on.
function renewTrackedWorker(&$workerRegistry, $budgetToken, $requestedSeconds) {
  // / Set variables.
  global $MaxExpectedRuntime, $EnableMemoryProtection;
  $RenewalApproved = FALSE;
  $NewExpectedRuntime = 0;
  $cleanToken = preg_replace('/[^a-f0-9]/', '', (string)$budgetToken);
  $nextRuntime = min(max(1, (int)$requestedSeconds), max(1, (int)$MaxExpectedRuntime));
  $RenewalApproved = ($cleanToken !== '');
  if ($RenewalApproved && isset($workerRegistry[$cleanToken])) {
    $NewExpectedRuntime = max((int)$workerRegistry[$cleanToken]['ExpectedRuntime'], max(0, time() - (int)$workerRegistry[$cleanToken]['StartTime']) + 1 + $nextRuntime);
    $workerRegistry[$cleanToken]['ExpectedRuntime'] = $NewExpectedRuntime;
    $workerRegistry[$cleanToken]['CheckTime'] = time(); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanToken, $nextRuntime, $budgetToken, $requestedSeconds);
  return array($RenewalApproved, $NewExpectedRuntime); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the kernel start time of one process.
// / Accepts the process identifier. Returns the start time in clock ticks, or zero.
// / A process identifier on its own does not identify a process.
// / The kernel reuses numbers, & a worker that exited can have its number taken by
// / something unrelated within the life of one conversion. Pairing the number with the
// / start time the kernel recorded gives an identity that cannot be inherited, because a
// / new process occupying the same number necessarily started later.
// / Field 22 of /proc/PID/stat is that start time. It is read from the end of the line
// / rather than by splitting on spaces, because field 2 is the executable name & a
// / process may legitimately have spaces or brackets in it.
function readProcessStartTime($processId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ProcessStartTime = 0;
  $cleanPid = (int)$processId;
  $statContents = $statTail = '';
  $statFields = array();
  if ($cleanPid > 1) {
    $statContents = @file_get_contents('/proc/'.$cleanPid.'/stat');
    if (is_string($statContents) && strrpos($statContents, ')') !== FALSE) {
      $statTail = trim(substr($statContents, strrpos($statContents, ')') + 1));
      $statFields = preg_split('/\s+/', $statTail);
      // / The tail begins at field 3, so field 22 sits at offset 19.
      if (is_array($statFields) && isset($statFields[19])) $ProcessStartTime = (int)$statFields[19]; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanPid, $statContents, $statTail, $statFields, $processId);
  return $ProcessStartTime; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find tracked workers that have outlived their expected runtime.
// / Accepts a grace period in seconds added to every expected runtime.
// / Returns a scan boolean & an array of stale token to process identifier pairs.
// / A worker whose process has already exited is reported so its budget can be reclaimed.
// / IsOverdue says which outlived its runtime & has to be ended, from v5.1.8, because the others are gone already.
function findStaleWorkers($workerRegistry, $graceSeconds) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ScanCompleted = TRUE;
  $StaleWorkers = array();
  $workerToken = '';
  $workerRecord = array();
  $workerAge = $workerDeadline = $recordedStart = $currentStart = 0;
  foreach ($workerRegistry as $workerToken => $workerRecord) {
    $workerAge = time() - (int)$workerRecord['StartTime'];
    $workerDeadline = (int)$workerRecord['ExpectedRuntime'] + (int)$graceSeconds;
    // / A process that no longer exists never sent its completion message.
    // / A number that is alive but no longer carries the start time recorded at
    // / registration belongs to something else entirely. The worker is gone & its budget is
    // / reclaimed, but the reason says so plainly, because the alternative is signalling a
    // / process this application never started.
    $recordedStart = isset($workerRecord['ProcessStartTime']) ? (int)$workerRecord['ProcessStartTime'] : 0;
    $currentStart = readProcessStartTime((int)$workerRecord['WorkerPid']);
    if (!managerProcessIsAlive((int)$workerRecord['WorkerPid'])) $StaleWorkers[$workerToken] = array('WorkerPid' => (int)$workerRecord['WorkerPid'], 'ProcessStartTime' => $recordedStart, 'IsOverdue' => FALSE, 'StaleReason' => 'Process has exited');
    else if ($recordedStart > 0 && $currentStart > 0 && $currentStart !== $recordedStart) $StaleWorkers[$workerToken] = array('WorkerPid' => 0, 'ProcessStartTime' => $recordedStart, 'IsOverdue' => FALSE, 'StaleReason' => 'Process has exited & its identifier has been reused');
    else if ($workerAge > $workerDeadline) $StaleWorkers[$workerToken] = array('WorkerPid' => (int)$workerRecord['WorkerPid'], 'ProcessStartTime' => $recordedStart, 'IsOverdue' => TRUE, 'StaleReason' => 'Runtime exceeded by '.($workerAge - $workerDeadline).' second(s)'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workerToken, $workerRecord, $workerAge, $workerDeadline, $recordedStart, $currentStart, $workerRegistry, $graceSeconds);
  return array($ScanCompleted, $StaleWorkers); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to terminate one worker process.
// / Accepts the process identifier, a boolean requesting an immediate kill & the kernel
// / start time recorded when the worker was registered, in that order.
// / Returns TRUE when the process is no longer present after the attempt.
// / A start time of zero skips the identity check, for a caller that has none to offer.
// / This is the only place in the component that acts on a process without negotiation.
function terminateWorkerProcess($workerPid, $forceKill, $expectedStartTime) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ProcessWasTerminated = FALSE;
  $cleanPid = (int)$workerPid;
  $killSignal = 15;
  $killOutput = array();
  $killExitCode = 1;
  $currentStart = 0;
  if ($forceKill) $killSignal = 9;
  // / Never signal the whole process group & never signal process zero.
  if ($cleanPid > 1 && $cleanPid !== getmypid()) {
    $currentStart = readProcessStartTime($cleanPid);
    if (!file_exists('/proc/'.$cleanPid)) $ProcessWasTerminated = TRUE;
    // / The number is alive but is not the process that was registered against it.
    // / Signalling here would kill something this application never started, as root.
    // / The worker is gone either way, so the caller is told the process is no longer
    // / present & nothing is signalled.
    else if ((int)$expectedStartTime > 0 && $currentStart > 0 && $currentStart !== (int)$expectedStartTime) {
      warningEntry('Worker '.$cleanPid.' was not terminated because its identifier now belongs to a different process. The worker had already exited.');
      $ProcessWasTerminated = TRUE; }
    else {
      // / This does not use sandboxCommand(), because it signals a process by its number, which only the host can.
      exec('kill -'.$killSignal.' '.escapeshellarg((string)$cleanPid).' 2>&1', $killOutput, $killExitCode);
      usleep(250000);
      if (!file_exists('/proc/'.$cleanPid)) $ProcessWasTerminated = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanPid, $killSignal, $killOutput, $killExitCode, $currentStart, $workerPid, $forceKill, $expectedStartTime);
  return $ProcessWasTerminated; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to terminate every tracked worker.
// / Accepts no arguments.
// / Returns the number of processes terminated.
function killTrackedWorkers(&$workerRegistry) {
  // / Set variables.
  global $ManagerSocketTimeout, $EnableMemoryProtection;
  $WorkersKilled = 0;
  $workerToken = '';
  $workerRecord = $replyPayload = array();
  $messageWasDelivered = FALSE;
  foreach ($workerRegistry as $workerToken => $workerRecord) {
    // / The recorded start time travels with the request, so the worker manager can refuse
    // / to signal a number that now belongs to something else.
    list ($messageWasDelivered, $replyPayload) = sendManagerMessage(buildManagerSocketPath('worker-manager'), array('RequestType' => 'kill', 'WorkerPid' => (int)$workerRecord['WorkerPid'], 'ProcessStartTime' => (isset($workerRecord['ProcessStartTime']) ? (int)$workerRecord['ProcessStartTime'] : 0)), 'internal', (int)$ManagerSocketTimeout);
    if ($messageWasDelivered && isset($replyPayload['Approved']) && $replyPayload['Approved'] === TRUE) $WorkersKilled++; }
  $workerRegistry = array();
  warningEntry('Every tracked worker was ended on request. '.$WorkersKilled.' process(es) ended.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workerToken, $workerRecord, $replyPayload, $messageWasDelivered);
  return $WorkersKilled; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run the Core Manager in the FOREGROUND, for a supervisor to own.
// / Accepts no arguments & does not return until the listener is stopped.
// / Returns TRUE when the loop exited on a stop instruction rather than a failure.
// / This is the entry point a service manager uses. It does not fork & does not return, so
// / systemd can watch the actual process, restart it when it dies & report its true state.
// / startCoreManagerListener spawns & returns instead, which leaves nothing watching Core
// / Manager itself. Core Manager supervises its three subordinates either way.
// / The startup key is derived here rather than supplied, because a service manager has no
// / way to compute one. The authorization it proves is preserved regardless. A standard
// / user holds a per user secret, so the key they derive cannot validate & this refuses.
function runCoreManagerForeground() {
  // / Set variables.
  global $ApacheUser, $CurrentUser, $RunningAsRoot, $EnableMemoryProtection;
  $ListenerExitedCleanly = $environmentIsReady = FALSE;
  $startupKey = '';
  $callerIsAuthorized = FALSE;
  $environmentFindings = array();
  // / Root does not run the listener, & is refused here rather than warned.
  // / The listener sweeps the web server account's folders & keeps its state there, & root never works by name in those.
  // / The unit runs it as the web server account, & -l starts it by hand as that account.
  if ($CurrentUser === $ApacheUser && !$RunningAsRoot) $callerIsAuthorized = TRUE;
  if (!$callerIsAuthorized) errorEntry('The foreground listener was started by an account that may not operate it!', 31014, TRUE);
  else {
    $startupKey = deriveStartupKey('start-core-manager');
    if ($startupKey === '') errorEntry('The foreground listener could not derive a startup key. No install secret is available!', 31015, TRUE);
    else {
      logEntry('The Core Manager listener was started in the foreground as process '.getmypid().'.');
      // / Report the environment once at startup. A listener metering a server that cannot
      // / convert anything is worth knowing about before the first request arrives, not
      // / after. This never refuses to start, because the listener is not what is broken.
      list ($environmentIsReady, $environmentFindings) = validateOperatingEnvironment();
      if (!$environmentIsReady) warningEntry('The listener is starting into a degraded environment. The sandbox is unavailable, so everything that must run in one will be refused. '.describeSandboxFix());
      prepareManagerSocketDir();
      // / This key is derived & checked inside this process & never leaves it, so it is
      // / not spent, because there is nothing anybody else could replay.
      $ListenerExitedCleanly = dispatchManagerRole('core-manager', $startupKey, FALSE); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $startupKey, $callerIsAuthorized, $environmentIsReady, $environmentFindings);
  return $ListenerExitedCleanly; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report whether a service unit owns this listener.
// / Accepts no arguments.
// / Returns TRUE when a unit named hrconvert2-listener is installed & enabled.
// / Two ways to start one listener produces two listeners. When a unit owns the lifecycle,
// / the -l argument defers to it rather than starting a second one beside it.
function listenerUnitIsInstalled() {
  // / Set variables.
  global $EnableMemoryProtection;
  $UnitIsInstalled = FALSE;
  $systemctlBinary = '';
  $commandOutput = array();
  $commandExitCode = 1;
  // / A unit can only own this listener when systemd is actually running. Deferring to a
  // / service manager that is not there meant the listener never started at all, & the
  // / start reported success because systemctl was on the PATH.
  $systemctlBinary = systemdIsUsable()[0] ? locateDependency('systemctl') : '';
  if ($systemctlBinary !== '') {
    // / This does not use sandboxCommand(), because it asks the host's own service manager about the application's listener.
    exec(escapeshellarg($systemctlBinary).' is-enabled '.engineApplicationSlug().'-listener 2>/dev/null', $commandOutput, $commandExitCode);
    if ($commandExitCode === 0) $UnitIsInstalled = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $systemctlBinary, $commandOutput, $commandExitCode);
  return $UnitIsInstalled; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to start the listener from an authorized command line invocation.
// / Accepts no arguments.
// / Returns TRUE when the Core Manager process was launched & recorded itself.
// / A listener that is already running is not started twice.
// / A service unit that owns this listener is started through the service manager instead.
// /
// / Root never runs the listener itself, & hands the whole start to the web server account through runAsAccount.
// / The managers sweep that account's folders by name, which root must never do, & bind sockets its web workers must reach.
// / This does not use sandboxCommand(), because it starts the Engine's own listener, through systemd or by itself, & neither is a dependency.
function startCoreManagerListener() {
  // / Set variables.
  global $InstLoc, $ManagerSocketDir, $ApacheUser, $CurrentUser, $RunningAsRoot, $TotalResourceBudget, $ReserveResourcePercentage, $MaxConcurrentWorkers, $Verbose, $Lol, $EnableMemoryProtection;
  $ListenerWasStarted = FALSE;
  $managerState = $chownOutput = $listenerStatus = array();
  $stateWasRead = $directoryIsReady = $listenerIsRunning = FALSE;
  $startupKey = $spawnCommand = $innerCommand = $managerRole = '';
  $chownExitCode = $listenerPid = $waitCounter = $managerPid = $unitExitCode = 0;
  $unitOwnsListener = $handedToAccount = FALSE;
  $unitOutput = $accountOutput = array();
  $accountExitCode = 1;
  // / A service unit that owns this listener is the only thing that should start it.
  // / Starting a second one beside it produces two Core Managers fighting over one socket.
  if (listenerUnitIsInstalled()) {
    $unitOwnsListener = TRUE;
    print($Lol.'A service unit owns this listener. Starting it through systemd.'.$Lol);
    exec('systemctl start '.engineApplicationSlug().'-listener 2>&1', $unitOutput, $unitExitCode);
    if ($unitExitCode === 0) print('  systemctl start '.engineApplicationSlug().'-listener'.$Lol.$Lol);
    else {
      print('  systemctl start '.engineApplicationSlug().'-listener FAILED'.$Lol);
      print('  '.implode($Lol.'  ', $unitOutput).$Lol.$Lol); } }
  // / The web server account runs this same argument & reports for itself.
  else if ($RunningAsRoot) {
    $handedToAccount = TRUE;
    list ($accountOutput, $accountExitCode) = runAsAccount('php '.escapeshellarg($InstLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint()).' -l 2>&1', (string)$ApacheUser);
    print(implode($Lol, $accountOutput).$Lol); }
  else $directoryIsReady = prepareManagerSocketDir();
  // / Hand the socket directory to the web server user before anything binds inside it.
  // / A root owned directory is unreachable to the workers that must connect.
  // / The socket directory is not chowned here, because ownership of every path this application manages belongs to -fp, which runs as root once & exits.
  // / Doing it here would mean the listener had to be root to start, & then had to give that up.
  // / The wrong owner is reported rather than corrected, because correcting it needs a privilege this process should not be holding.
  if ($directoryIsReady && !is_writable($ManagerSocketDir)) warningEntry('The manager socket directory at '.$ManagerSocketDir.' is not writable by this account. Run -fp as root to correct it.');
  // / Only the account that runs the listener reads its state. Root handed the start over
  // / above, & a unit that owns the listener is asked through systemctl instead.
  if (!$unitOwnsListener && !$handedToAccount) list ($stateWasRead, $managerState) = readManagerState('managers');
  // / A unit that failed to start, or an account that reported failure, is a failure.
  if ($unitOwnsListener) $ListenerWasStarted = ($unitExitCode === 0);
  else if ($handedToAccount) $ListenerWasStarted = ($accountExitCode === 0);
  else if ($stateWasRead && isset($managerState['CoreManagerPid']) && managerProcessIsAlive((int)$managerState['CoreManagerPid'])) {
    print($Lol.'The listener is already running as process '.(int)$managerState['CoreManagerPid'].'.'.$Lol);
    print('Stop it with -k before starting another.'.$Lol.$Lol); }
  else if (!$directoryIsReady) errorEntry('The Core Manager socket directory could not be prepared!', 31004, FALSE);
  else {
    // / A stale record from a listener that died leaves a pid that no longer exists.
    writeManagerState('managers', array());
    $startupKey = deriveStartupKey('start-core-manager');
    // / The key travels in the environment for the same reason it does for a subordinate.
    // / The assignment sits inside the inner command, so it survives the su that follows.
    $innerCommand = engineStartupKeyVariable().'='.escapeshellarg($startupKey)
      .' nohup php '.escapeshellarg($InstLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint())
      .' --start-core-manager'
      .' > /dev/null 2>&1 &';
    // / Only the web server account reaches this. A unit starts its own listener, & root
    // / handed the start to the web server account above.
    $spawnCommand = $innerCommand;
    if ($Verbose) logEntry('Launching the Core Manager listener as '.$CurrentUser.'.');
    shell_exec($spawnCommand);
    // / The listener records its own pid, so wait for that rather than reading one back
    // / from the spawn. Five seconds is generous for a process that only opens a socket.
    while ($waitCounter < 20 && $listenerPid < 1) {
      usleep(250000);
      list ($stateWasRead, $managerState) = readManagerState('managers');
      if ($stateWasRead && isset($managerState['CoreManagerPid'])) $listenerPid = (int)$managerState['CoreManagerPid'];
      $waitCounter++; }
    if ($listenerPid > 0 && file_exists('/proc/'.$listenerPid)) {
      $ListenerWasStarted = TRUE;
      logEntry('The Core Manager listener was started as process '.$listenerPid.' after '.round($waitCounter * 0.25, 2).' second(s).');
      // / Give the subordinates a moment to bind before reporting what came up.
      sleep(1);
      if ($Verbose) logEntry('Stop instruction sent to the Core Manager. Confirming every manager has ended.');
      list ($listenerIsRunning, $listenerStatus) = reportListenerStatus();
      print($Lol.'Listener started.'.$Lol);
      print($Lol.'  '.str_pad('Core Manager', 24).'process '.$listenerPid.$Lol);
      if (isset($listenerStatus['Subordinates'])) {
        foreach ($listenerStatus['Subordinates'] as $managerRole => $managerPid) print('  '.str_pad($managerRole, 24).'process '.(int)$managerPid.(file_exists('/proc/'.(int)$managerPid) ? '' : '  NOT RUNNING').$Lol); }
      print($Lol.'  '.str_pad('Running as', 24).$CurrentUser.$Lol);
      print('  '.str_pad('Socket directory', 24).$ManagerSocketDir.$Lol);
      print('  '.str_pad('Total budget', 24).((int)$TotalResourceBudget < 1 ? 'AUTO, from the processor count' : (int)$TotalResourceBudget.' cost units').$Lol);
      print('  '.str_pad('Reserved share', 24).(int)$ReserveResourcePercentage.'%'.$Lol);
      print('  '.str_pad('Concurrent limit', 24).((int)$MaxConcurrentWorkers < 1 ? 'NONE, the budget decides' : (int)$MaxConcurrentWorkers).$Lol);
      print($Lol.'Check it with --status & stop it with -k.'.$Lol.$Lol);
      if (count($listenerStatus['Subordinates']) < 3) print('One or more subordinate managers did not start. See the log.'.$Lol.$Lol); }
    else {
      errorEntry('The Core Manager listener could not be started!', 31005, FALSE);
      // / The startup key is NEVER printed & never written to the log. It authorizes a
      // / manager process for the length of a key window, & anything that captures console
      // / output or a logfile would be handed a working one.
      print($Lol.'The listener did not record itself within five seconds. See the log.'.$Lol);
      print('Confirm '.$ApacheUser.' can read the install secret & write the logfile,'.$Lol);
      print('then run -fp as root & try again.'.$Lol.$Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $managerState, $chownOutput, $listenerStatus, $stateWasRead, $directoryIsReady, $listenerIsRunning, $startupKey, $spawnCommand, $innerCommand, $managerRole, $chownExitCode, $listenerPid, $waitCounter, $managerPid, $unitOwnsListener, $unitOutput, $unitExitCode, $handedToAccount, $accountOutput, $accountExitCode);
  return $ListenerWasStarted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to stop the listener & every subordinate manager.
// / Accepts no arguments.
// / Returns TRUE when no manager process remains.
// / Every process is asked first, then signalled, then verified. A process is only reported
// / as surviving once it has been checked several times, because a process that has been
// / signalled does not disappear from the process table instantly.
// / A recorded process identifier that no longer belongs to a manager is treated as stopped
// / rather than reported as an orphan, because a stale record is not a running process.
function stopCoreManagerListener() {
  // / Set variables.
  global $Lol, $ManagerSocketTimeout, $Verbose, $EnableMemoryProtection;
  $ListenerWasStopped = TRUE;
  $managerState = $replyPayload = $survivingProcesses = $recordedProcesses = array();
  $stateWasRead = $messageWasDelivered = FALSE;
  $managerRole = $processCommand = '';
  $managerPid = $waitCounter = 0;
  list ($stateWasRead, $managerState) = readManagerState('managers');
  if (!$stateWasRead or !isset($managerState['CoreManagerPid'])) {
    print($Lol.'No listener is recorded as running.'.$Lol.$Lol);
    // / A listener nobody started is stopped, which is what was asked for, so this is success, as systemctl stop finds it.
    // / Processes that survive termination, further down, are still a failure & still return FALSE.
    $ListenerWasStopped = TRUE; }
  else {
    // / Collect every recorded process. The Core Manager is stopped last so it does not
    // / restart a subordinate that has already been ended.
    if (isset($managerState['Subordinates'])) {
      foreach ($managerState['Subordinates'] as $managerRole => $managerPid) $recordedProcesses[$managerRole] = (int)$managerPid; }
    $recordedProcesses['core-manager'] = (int)$managerState['CoreManagerPid'];
    // / Ask first. The Core Manager stops its subordinates in order when it is told to.
    list ($messageWasDelivered, $replyPayload) = sendManagerMessage(buildManagerSocketPath('core-manager'), array('RequestType' => 'stop'), 'core', (int)$ManagerSocketTimeout);
    if ($Verbose) logEntry('Stop instruction '.($messageWasDelivered ? 'delivered' : 'could not be delivered').'. Confirming every manager has ended.');
    // / Give a manager that accepted the instruction a moment to unwind on its own.
    $waitCounter = 0;
    while ($waitCounter < 8) {
      usleep(250000);
      $survivingProcesses = array();
      foreach ($recordedProcesses as $managerRole => $managerPid) { if (managerProcessIsAlive($managerPid)) $survivingProcesses[$managerRole] = $managerPid; }
      if (empty($survivingProcesses)) break;
      $waitCounter++; }
    // / Signal whatever did not leave. Subordinates first, then the Core Manager.
    foreach ($recordedProcesses as $managerRole => $managerPid) {
      if (managerProcessIsAlive($managerPid)) terminateWorkerProcess($managerPid, TRUE, 0); }
    // / Verify. A process that is still present after this is reported by name.
    $survivingProcesses = array();
    foreach ($recordedProcesses as $managerRole => $managerPid) {
      if (managerProcessIsAlive($managerPid)) $survivingProcesses[$managerRole] = $managerPid; }
    writeManagerState('managers', array());
    if (empty($survivingProcesses)) {
      logEntry('The Core Manager listener was stopped.');
      print($Lol.'Listener stopped.'.$Lol.$Lol); }
    else {
      $ListenerWasStopped = FALSE;
      warningEntry(count($survivingProcesses).' manager process(es) survived a stop instruction & a kill signal.');
      print($Lol.'The listener could not be fully stopped.'.$Lol);
      foreach ($survivingProcesses as $managerRole => $managerPid) {
        $processCommand = trim((string)@file_get_contents('/proc/'.(int)$managerPid.'/comm'));
        print('  '.str_pad($managerRole, 20).'process '.(int)$managerPid.' is still present, running '.($processCommand === '' ? 'an unknown command' : $processCommand).$Lol); }
      print($Lol.'Kill them by hand, then run -l again.'.$Lol.$Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $managerState, $replyPayload, $survivingProcesses, $recordedProcesses, $stateWasRead, $messageWasDelivered, $managerRole, $processCommand, $managerPid, $waitCounter);
  return $ListenerWasStopped; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report whether a recorded process identifier is a live manager process.
// / Accepts the process identifier.
// / Returns TRUE only when the process exists & is not a zombie awaiting collection.
// / A killed process whose parent has not reaped it keeps its entry under /proc, so testing
// / for the directory alone reports a process that has already ended as still running.
function managerProcessIsAlive($processId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ProcessIsAlive = FALSE;
  $cleanPid = (int)$processId;
  $processState = $stateField = '';
  $stateMatches = array();
  if ($cleanPid > 1 && file_exists('/proc/'.$cleanPid.'/stat')) {
    $processState = (string)@file_get_contents('/proc/'.$cleanPid.'/stat');
    // / The state letter follows the command name, which may itself contain spaces & brackets.
    if (preg_match('/\)\s+(\S)/', $processState, $stateMatches)) $stateField = $stateMatches[1];
    if ($stateField !== '' && $stateField !== 'Z' && $stateField !== 'X') $ProcessIsAlive = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanPid, $processState, $stateField, $stateMatches, $processId);
  return $ProcessIsAlive; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep a manager writing to the logfile it should be writing now.
// / Accepts the time it last did so. Returns the time it last did so, which is now once a minute.
// / A manager runs for weeks & names its logfile as it starts.
// / The application names its logfiles by date & by size, & says how to move on through $EngineLogProvider.
// / That provider is asked here once a minute, & an application that names none leaves a manager on its first logfile.
function refreshProcessLog($lastRefreshTime) {
  // / Set variables.
  global $EngineLogProvider, $EnableMemoryProtection;
  // / Whether a problem was reported is kept for the life of the process. It holds a boolean & nothing secret.
  static $problemWasReported = FALSE;
  $RefreshTime = (int)$lastRefreshTime;
  $logFunction = $logPath = '';
  $logIsReady = FALSE;
  if ((time() - $RefreshTime) >= 60) {
    $RefreshTime = time();
    $logFunction = (isset($EngineLogProvider) && is_string($EngineLogProvider)) ? trim($EngineLogProvider) : '';
    if ($logFunction !== '' && function_exists($logFunction)) list ($logIsReady, $logPath) = $logFunction();
    // / A problem is reported once for the life of the process, because this runs every minute.
    if (!$problemWasReported && $logFunction !== '' && !function_exists($logFunction)) {
      $problemWasReported = TRUE;
      warningEntry('A log provider named '.$logFunction.' was declared & does not exist, so this manager keeps the logfile it started with.'); }
    else if (!$problemWasReported && $logFunction !== '' && !$logIsReady) {
      $problemWasReported = TRUE;
      warningEntry('This manager could not move on to the logfile it should be writing now. It keeps the one it has.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $logFunction, $logPath, $logIsReady, $lastRefreshTime);
  return $RefreshTime; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to create & secure the socket directory.
// / Accepts no arguments.
// / Returns TRUE when the directory exists & is writable.
// / Root never changes its mode by name. The folder is the web server account's, which can
// / swap it for a link, & a chmod by name lands on whatever the link points at. Root started
// / the listener through here with -l, so 0700 could have landed on /etc. The web server
// / account secures its own folder, & -fp secures it through that account. A folder root has
// / to create is given to the web server account by changeOwnerWithoutFollowing, which
// / changes the name itself.
function prepareManagerSocketDir() {
  // / Set variables.
  global $ManagerSocketDir, $RunningAsRoot, $ApacheUser, $EnableMemoryProtection;
  $DirectoryIsReady = $ownerWasChanged = FALSE;
  $folderStatus = array();
  $ownerNotice = '';
  if (!is_dir($ManagerSocketDir) && @mkdir($ManagerSocketDir, 0700, TRUE) && $RunningAsRoot) {
    list ($ownerWasChanged, $ownerNotice) = changeOwnerWithoutFollowing($ManagerSocketDir, (string)$ApacheUser, (string)$ApacheUser);
    if (!$ownerWasChanged) warningEntry('The socket folder '.$ManagerSocketDir.' was created & could not be given to '.$ApacheUser.'. '.$ownerNotice); }
  clearstatcache(TRUE, $ManagerSocketDir);
  $folderStatus = @lstat($ManagerSocketDir);
  if (is_array($folderStatus) && ((int)$folderStatus['mode'] & 0170000) === 0040000) {
    if (!$RunningAsRoot) @chmod($ManagerSocketDir, 0700);
    if (is_writable($ManagerSocketDir)) $DirectoryIsReady = TRUE; }
  if (!$DirectoryIsReady) warningEntry('The manager socket directory at '.$ManagerSocketDir.' is not usable.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderStatus, $ownerWasChanged, $ownerNotice);
  return $DirectoryIsReady; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to dispatch an internal manager role after its startup key is validated.
// / Accepts the role name & the supplied startup key.
// / Returns TRUE when a role ran to completion.
// / This is the single entry point convertCore.php uses to enter a manager process.
// / The third argument says whether the key reached this process from another one.
// / A key that crossed a boundary is spent, because a copy of it may exist elsewhere.
// / A key derived & checked inside one process is NOT spent, because it never left that
// / process & there is nothing anybody else could replay.
function dispatchManagerRole($managerRole, $suppliedKey, $keyWasTransported = TRUE) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RoleWasDispatched = FALSE;
  $keyIsValid = FALSE;
  $cleanRole = preg_replace('/[^a-z\-]/', '', strtolower((string)$managerRole));
  $keyPurpose = $managerVersion = '';
  $managerFiles = array();
  $managerIsAvailable = FALSE;
  if ($cleanRole === 'core-manager') $keyPurpose = 'start-core-manager';
  else $keyPurpose = 'start-manager-'.$cleanRole;
  $keyIsValid = validateStartupKey($keyPurpose, $suppliedKey, $keyWasTransported);
  if (!$keyIsValid) errorEntry('A manager process was started with an invalid startup key!', 31006, TRUE);
  else {
    prepareManagerSocketDir();
    logEntry('A '.$cleanRole.' process started as '.getmypid().' & validated its startup key.');
    // / The role's own file is loaded here & nowhere else.
    // / A process running as one role never parses the other three, & a request that is
    // / not a manager at all never parses any of them.
    // / A role name maps to its file by a table rather than by assembling a filename from
    // / the role, because a name that assembles into a path is a name somebody can steer.
    $managerFiles = array(
      'core-manager' => 'coreManager.php',
      'resource-manager' => 'resourceManager.php',
      'worker-manager' => 'workerManager.php',
      'request-manager' => 'requestManager.php');
    if (!isset($managerFiles[$cleanRole])) errorEntry('An unrecognized manager role was requested!', 31007, TRUE);
    else {
      list ($managerIsAvailable, $managerVersion) = loadEngineManager($managerFiles[$cleanRole]);
      if (!$managerIsAvailable) errorEntry('The manager subcomponent for this role could not be loaded!', 31007, TRUE);
      else if ($cleanRole === 'core-manager') $RoleWasDispatched = runCoreManager();
      else if ($cleanRole === 'request-manager') $RoleWasDispatched = runRequestManager();
      else if ($cleanRole === 'resource-manager') $RoleWasDispatched = runResourceManager();
      else $RoleWasDispatched = runWorkerManager(); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $managerFiles, $managerIsAvailable, $managerVersion, $keyIsValid, $cleanRole, $keyPurpose, $managerRole, $suppliedKey, $keyWasTransported);
  return $RoleWasDispatched; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report listener status for the command line.
// / Accepts no arguments.
// / Returns a running boolean & a status array, in that order.
function reportListenerStatus() {
  // / Set variables.
  global $ManagerSocketTimeout, $EnableMemoryProtection;
  $ListenerIsRunning = FALSE;
  $ListenerStatus = array('CoreManagerPid' => 0, 'Subordinates' => array(), 'TrackedWorkers' => 0, 'SessionLocations' => 0, 'Budget' => array(), 'Storage' => array(), 'StorageReserveBytes' => 0, 'StorageWarningPercentage' => 0, 'Answered' => FALSE);
  $managerState = $replyPayload = array();
  $stateWasRead = $messageWasDelivered = FALSE;
  list ($stateWasRead, $managerState) = readManagerState('managers');
  if ($stateWasRead && isset($managerState['CoreManagerPid'])) {
    $ListenerStatus['CoreManagerPid'] = (int)$managerState['CoreManagerPid'];
    if (managerProcessIsAlive((int)$managerState['CoreManagerPid'])) $ListenerIsRunning = TRUE;
    if (isset($managerState['Subordinates'])) $ListenerStatus['Subordinates'] = $managerState['Subordinates']; }
  if ($ListenerIsRunning) {
    list ($messageWasDelivered, $replyPayload) = sendManagerMessage(buildManagerSocketPath('core-manager'), array('RequestType' => 'status'), 'core', (int)$ManagerSocketTimeout * 3);
    if ($messageWasDelivered && isset($replyPayload['TrackedWorkers'])) {
      $ListenerStatus['TrackedWorkers'] = (int)$replyPayload['TrackedWorkers'];
      $ListenerStatus['SessionLocations'] = (int)($replyPayload['SessionLocations'] ?? 0);
      $ListenerStatus['Budget'] = (isset($replyPayload['Budget']) && is_array($replyPayload['Budget'])) ? $replyPayload['Budget'] : array();
      $ListenerStatus['Storage'] = (isset($replyPayload['Storage']) && is_array($replyPayload['Storage'])) ? $replyPayload['Storage'] : array();
      $ListenerStatus['StorageReserveBytes'] = (int)($replyPayload['StorageReserveBytes'] ?? 0);
      $ListenerStatus['StorageWarningPercentage'] = (int)($replyPayload['StorageWarningPercentage'] ?? 0);
      $ListenerStatus['Answered'] = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $managerState, $replyPayload, $stateWasRead, $messageWasDelivered);
  return array($ListenerIsRunning, $ListenerStatus); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Network & remote content.
// / Everything below reaches an address somebody else controls, & every line of it exists
// / because that is dangerous.
// / A URL is resolved, the address behind it is checked against every range that is not
// / publicly routable, & the content that arrives is inspected for addresses of its own
// / before anything is allowed to act on it.
// / A refusal here is a WARNING rather than an error. An attacker who was stopped is this
// / application working correctly & is not a fault.
// / None of this knows what a conversion is. An application that fetches a virus
// / definition or a job description wants exactly the same guards.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report the network policy this installation runs under.
// / Accepts nothing. Returns an array of the four settings every fetch obeys. Where a fetched file is written is fetchFolder()'s to say, from v5.1.8.
// / An Engine that reaches a remote address needs a policy & the policy is per
// / installation rather than per Engine, so it comes from configuration.
// /
// / Each setting is read from an Engine name first & from the application's own name second, deliberately.
// / HRConvert2's names mention streams, & renaming a setting in config.php would silently reset it at the next update.
// / A new application sets the Engine names & has no stream shaped settings at all.
// / Every fallback ends in a literal configuration cannot overwrite, so a fetch is never left deciding for itself.
function networkPolicy() {
  // / Set variables.
  global $EngineAllowPlainHTTP, $EngineMaxInspectionBytes, $EngineConnectionTimeout, $EngineWatchTimeout, $AllowStreamOverHTTP, $MaxStreamInspectionFileSize, $StreamConnectionTimeout, $StreamWatchTimeout, $EnableMemoryProtection;
  $NetworkPolicy = array();
  $NetworkPolicy = array(
    'AllowPlainHTTP' => isset($EngineAllowPlainHTTP) ? (bool)$EngineAllowPlainHTTP : (isset($AllowStreamOverHTTP) ? (bool)$AllowStreamOverHTTP : FALSE),
    'MaxInspectionBytes' => isset($EngineMaxInspectionBytes) ? (int)$EngineMaxInspectionBytes : (isset($MaxStreamInspectionFileSize) ? (int)$MaxStreamInspectionFileSize : 1048576),
    'ConnectionTimeout' => isset($EngineConnectionTimeout) ? (int)$EngineConnectionTimeout : (isset($StreamConnectionTimeout) ? (int)$StreamConnectionTimeout : 10),
    'WatchTimeout' => isset($EngineWatchTimeout) ? (int)$EngineWatchTimeout : (isset($StreamWatchTimeout) ? (int)$StreamWatchTimeout : 15));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NetworkPolicy is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $NetworkPolicy; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a request the folder it fetches into, from v5.1.8.
// / Accepts nothing. Returns the folder's path, or an empty string where none could be made, which is warned about.
// / A folder the contract names in $EngineFetchTemp is used as it is. Where it names none the folder is this request's own. It is made as the first
// / file is fetched, so a request that fetches nothing makes none, & only the account that made it can open it.
// / It is in the day's folder, which holds every session of that day & is given to no converter, & is on the disk the sessions are on. A signed
// / in user's files are kept elsewhere, & what is fetched for them is fetched here too. Its name begins with a dot & ends in sixteen random hex
// / digits. makeToolFolder() makes it, from HRConvert2 v4.5.1, so what a request leaves in it goes as the request ends, & the sweep takes one whose
// / request was killed. No tool is handed it. curl writes in a folder of its own inside it, as downloadRemoteFileForInspection() says.
// / A command that has no session is given one in the system's temporary folder, named for the application.
// / Until v5.1.8 every session held a folder for it, which every request made.
function fetchFolder() {
  // / Set variables.
  global $EngineFetchTemp, $RequestFetchFolder, $ConvertLoc, $SesHash, $DirSep, $EnableMemoryProtection;
  $FetchFolder = '';
  $parentFolder = $folderPrefix = $candidateFolder = '';
  $requestHasSession = $folderWasMade = FALSE;
  $attemptNumber = 0;
  if (isset($EngineFetchTemp) && trim((string)$EngineFetchTemp) !== '') $FetchFolder = rtrim((string)$EngineFetchTemp, $DirSep);
  else {
    if (!isset($RequestFetchFolder) or !is_string($RequestFetchFolder)) $RequestFetchFolder = '';
    // / One that was taken away since is made again, & one that is no longer a folder is not used.
    if ($RequestFetchFolder !== '') clearstatcache(TRUE, $RequestFetchFolder);
    if ($RequestFetchFolder !== '' && (is_link($RequestFetchFolder) or !is_dir($RequestFetchFolder))) $RequestFetchFolder = '';
    $requestHasSession = (trim((string)$ConvertLoc) !== '' && trim((string)$SesHash) !== '');
    $parentFolder = $requestHasSession ? rtrim((string)$ConvertLoc, $DirSep).$DirSep.(string)$SesHash : rtrim(sys_get_temp_dir(), $DirSep);
    $folderPrefix = $requestHasSession ? '.fetch-' : engineApplicationSlug().'-fetch-';
    for ($attemptNumber = 0; $attemptNumber < 3 && $RequestFetchFolder === ''; $attemptNumber++) {
      // / The day's folder may have been swept, & makeToolFolder() makes it again.
      if ($requestHasSession) list ($folderWasMade, $RequestFetchFolder) = makeToolFolder('', 'fetch');
      else {
        redeclare($candidateFolder, $parentFolder.$DirSep.$folderPrefix.bin2hex(random_bytes(8)));
        if (@mkdir($candidateFolder, 0700)) $RequestFetchFolder = $candidateFolder; } }
    $FetchFolder = $RequestFetchFolder;
    if ($FetchFolder === '') warningEntry('A folder to fetch into could not be made in '.$parentFolder.', so nothing was fetched.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FetchFolder is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $parentFolder, $folderPrefix, $candidateFolder, $requestHasSession, $folderWasMade, $attemptNumber);
  return $FetchFolder; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away the folder fetchFolder() made for this request, once nothing is left in it.
// / Accepts nothing. Returns TRUE where the request has none any more. One that still holds a file is left, & goes as the request ends.
function releaseFetchFolder() {
  // / Set variables.
  global $RequestFetchFolder;
  $FolderIsReleased = TRUE;
  if (isset($RequestFetchFolder) && is_string($RequestFetchFolder) && $RequestFetchFolder !== '') {
    clearstatcache(TRUE, $RequestFetchFolder);
    $FolderIsReleased = (is_dir($RequestFetchFolder) && is_dir_empty($RequestFetchFolder) && removeToolFolder($RequestFetchFolder));
    if ($FolderIsReleased) $RequestFetchFolder = ''; }
  return $FolderIsReleased; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether an address may be reached, allowing for an administrator who
// / has permitted particular private ranges.
// / Accepts the address. Returns whether it may be reached & whether it was allowed only
// / because a range permitted it, in that order.
// /
// / It wraps isPubliclyRoutableIP().
// / A publicly routable address is permitted, & a private one only when an administrator named the range it sits in.
// / Three ranges are refused whatever is configured, because a setting that can open a serious hole should refuse it.
// /   127.0.0.0/8 & ::1     This host. A service bound to localhost was bound there so nothing off the machine could reach it.
// /   169.254.0.0/16        Link local, where cloud metadata answers. 169.254.169.254 returns credentials to anything that asks.
// / The address is judged after the IPv4 in IPv6 unwrapping isPubliclyRoutableIP performs, so ::ffff:7f00:1 is loopback here.
// / A host that needs to fetch from itself has a local path, which needs no network.
function addressMayBeReached($ipAddress) {
  // / Set variables.
  global $PermittedPrivateRanges, $EnableMemoryProtection;
  $AddressIsPermitted = FALSE;
  $PermittedByRange = FALSE;
  $neverPermitted = array('127.0.0.0/8', '169.254.0.0/16', '::1/128', 'fe80::/10');
  $refusedRange = $permittedRange = '';
  $addressIsRefusedOutright = FALSE;
  if (isPubliclyRoutableIP($ipAddress)) $AddressIsPermitted = TRUE;
  else {
    foreach ($neverPermitted as $refusedRange) {
      if (!addressIsInRange($ipAddress, $refusedRange)) continue;
      $addressIsRefusedOutright = TRUE;
      break; }
    if ($addressIsRefusedOutright) warningEntry('An address in '.$refusedRange.' was refused. That range is never permitted, whatever is configured.');
    else if (isset($PermittedPrivateRanges) && is_array($PermittedPrivateRanges)) {
      foreach ($PermittedPrivateRanges as $permittedRange) {
        if (trim((string)$permittedRange) === '') continue;
        if (!addressIsInRange($ipAddress, trim((string)$permittedRange))) continue;
        $AddressIsPermitted = TRUE;
        $PermittedByRange = TRUE;
        break; } } }
  // / An allowance an administrator forgot they made should be visible in a log rather than
  // / only in a configuration file nobody has opened this year.
  if ($PermittedByRange) warningEntry('A private address was reached because '.$permittedRange.' is a permitted range.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $neverPermitted, $refusedRange, $permittedRange, $addressIsRefusedOutright, $ipAddress);
  return array($AddressIsPermitted, $PermittedByRange); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether an address is one this application may ever connect to.
// / Accepts the address as a string. Returns TRUE only for a public unicast address.
// /
// / PHP's filter flags are the first layer & are NOT enough on their own.
// / FILTER_FLAG_NO_PRIV_RANGE refuses 10/8, 172.16/12, 192.168/16 & fc00::/7.
// / FILTER_FLAG_NO_RES_RANGE refuses 0/8, 127/8, 169.254/16, 240/4 & a few IPv6 ranges.
// / Everything below is what those flags let through & what an attacker reaches for next.
// /
// /   100.64.0.0/10     Shared address space, carrier NAT. Private in every sense that
// /                     matters & absent from the PHP flags.
// /   192.0.0.0/24      IETF protocol assignments.
// /   192.0.2.0/24      Documentation. Never routable.
// /   198.51.100.0/24   Documentation.
// /   203.0.113.0/24    Documentation.
// /   198.18.0.0/15     Benchmarking.
// /   224.0.0.0/4       Multicast. A connection to it reaches every host that listens.
// /   255.255.255.255   Broadcast.
// /   ::/128, ::1/128   Unspecified & loopback.
// /   fe80::/10         Link local. The PHP flags miss it.
// /   ::ffff:0:0/96     IPv4 mapped in IPv6. ::ffff:127.0.0.1 is the loopback address
// /                     written in a form the IPv4 flags never see. This one is the
// /                     classic bypass & is refused by unwrapping it & testing the IPv4.
// /   64:ff9b::/96      NAT64. An IPv4 address reached through an IPv6 prefix, tested the
// /                     same way for the same reason.
// /   2001:db8::/32     Documentation.
// /
// / A range list is data & belongs in one place. Nothing else in the Engine or the
// / application decides what is private, & a new range is added here & nowhere else.
function isPubliclyRoutableIP($ipAddress) {
  // / Set variables.
  global $EnableMemoryProtection;
  $Check = FALSE;
  $cleanAddress = $mappedAddress = $packedAddress = $refusedRange = '';
  $refusedRanges = array();
  $cleanAddress = trim((string)$ipAddress, "[] \t");
  // / An IPv4 address carried inside IPv6 is unwrapped & judged as the IPv4 it is.
  // / A judgement on the wrapper alone lets loopback & every private range through.
  // / The unwrapping works on the PACKED bytes rather than on the text, because the same
  // / address is written ::ffff:127.0.0.1 in one place & ::ffff:7f00:1 in another & a
  // / pattern that matched only the dotted form let the hexadecimal one straight through.
  $packedAddress = @inet_pton($cleanAddress);
  if ($packedAddress !== FALSE && strlen($packedAddress) === 16) {
    if (addressIsInRange($cleanAddress, '::ffff:0:0/96') or addressIsInRange($cleanAddress, '64:ff9b::/96')) $mappedAddress = inet_ntop(substr($packedAddress, 12, 4)); }
  if ($mappedAddress !== '' && $mappedAddress !== FALSE) $cleanAddress = $mappedAddress;
  if (filter_var($cleanAddress, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== FALSE) {
    $Check = TRUE;
    $refusedRanges = array(
      '100.64.0.0/10', '192.0.0.0/24', '192.0.2.0/24', '198.51.100.0/24', '203.0.113.0/24',
      '198.18.0.0/15', '224.0.0.0/4', '255.255.255.255/32',
      '::/128', '::1/128', 'fe80::/10', '2001:db8::/32');
    foreach ($refusedRanges as $refusedRange) {
      if (addressIsInRange($cleanAddress, $refusedRange)) {
        $Check = FALSE;
        break; } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanAddress, $mappedAddress, $packedAddress, $refusedRanges, $refusedRange, $ipAddress);
  return $Check; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether a path may be handed to a RECURSIVE operation.
// / Accepts the path. Returns TRUE only when a recursive change to it cannot wreck the host.
// /
// / chown -R & chmod -R are the two most destructive things this application can do, & they run as root.
// / A path that is empty, missing or a system directory would take the operating system with it.
// / Links & .. are resolved before judging, because /srv/data/../../ is / & a comparison of the text would miss it.
// / A refused path is reported rather than skipped silently, because an installation pointing at it is misconfigured.
function pathIsSafeToModifyRecursively($candidatePath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PathIsSafe = FALSE;
  $resolvedPath = $refusedPath = '';
  $refusedPaths = array();
  // / An EMPTY path is refused before realpath ever sees it.
  // / realpath('') returns the current working directory rather than nothing, so an unset
  // / configuration value resolved to wherever the process happened to be standing & passed
  // / every check below. For the command line that is the installation root.
  if (trim((string)$candidatePath) !== '') $resolvedPath = (string)@realpath((string)$candidatePath);
  // / Everything below assumes a real directory. Nothing else is worth judging.
  if ($resolvedPath !== '' && is_dir($resolvedPath)) {
    $PathIsSafe = TRUE;
    // / The filesystem root & every directory an operating system needs to boot.
    // / A recursive change to any of these is unrecoverable on a running host.
    $refusedPaths = array('/', '/bin', '/boot', '/dev', '/etc', '/home', '/lib', '/lib32',
      '/lib64', '/media', '/mnt', '/opt', '/proc', '/root', '/run', '/sbin', '/srv', '/sys',
      '/tmp', '/usr', '/var');
    foreach ($refusedPaths as $refusedPath) {
      if ($resolvedPath === $refusedPath) {
        $PathIsSafe = FALSE;
        break; } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $resolvedPath, $refusedPaths, $refusedPath, $candidatePath);
  return $PathIsSafe; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to test whether an address falls inside a range written in CIDR notation.
// / Accepts the address & the range. Returns TRUE when it does.
// / IPv4 & IPv6 are compared as packed bytes, so a range of either family is written the
// / same way & an address of the other family never matches it.
function addressIsInRange($ipAddress, $cidrRange) {
  // / Set variables.
  global $EnableMemoryProtection;
  $IsInRange = FALSE;
  $rangeParts = array();
  $rangeAddress = $packedAddress = $packedRange = '';
  $prefixLength = $byteIndex = $bitsLeft = $mask = 0;
  $rangeParts = explode('/', (string)$cidrRange, 2);
  $rangeAddress = $rangeParts[0];
  $prefixLength = isset($rangeParts[1]) ? (int)$rangeParts[1] : (strpos($rangeAddress, ':') !== FALSE ? 128 : 32);
  $packedAddress = @inet_pton((string)$ipAddress);
  $packedRange = @inet_pton($rangeAddress);
  // / Two addresses of different families have different lengths & never compare.
  if ($packedAddress !== FALSE && $packedRange !== FALSE && strlen($packedAddress) === strlen($packedRange)) {
    $IsInRange = TRUE;
    $bitsLeft = $prefixLength;
    for ($byteIndex = 0; $byteIndex < strlen($packedAddress) && $bitsLeft > 0; $byteIndex++) {
      $mask = $bitsLeft >= 8 ? 0xFF : (0xFF << (8 - $bitsLeft)) & 0xFF;
      if ((ord($packedAddress[$byteIndex]) & $mask) !== (ord($packedRange[$byteIndex]) & $mask)) {
        $IsInRange = FALSE;
        break; }
      $bitsLeft = $bitsLeft - 8; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $rangeParts, $rangeAddress, $packedAddress, $packedRange, $prefixLength, $byteIndex, $bitsLeft, $mask, $ipAddress, $cidrRange);
  return $IsInRange; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to perform DNS lookups without following redirects.
// / Also used to detect if a host resolves to a LAN segment or private IP range.
// / Note that this has an intentionally redundant check for whether or not the IP is private.
// / A private/reserved answer means this host is untrustworthy regardless of what else it returned.
// / $URLIP will return FALSE if the lookup failed or if a DNS rebind attack is suspected.
// / $StreamContainsLAN will return TRUE if the response contained a local or reserved IP address.
// / $LookupFailed will return TRUE if no DNS response was received or FALSE if DNS succeeded.
function dnsLookup($URLHost) {
  // / Set variables.
  global $EnableMemoryProtection;
  $permittedByRange = FALSE;
  $records = $record = array();
  $urlIP = $URLIP = $LookupFailed = $StreamContainsLAN = $isPublic = FALSE;
  // / Perform the actual DNS lookup against the $URLHost.
  $records = @dns_get_record($URLHost, DNS_A + DNS_AAAA);
  // / Check that the records received from the DNS provider were formed properly.
  if (is_array($records) && !empty($records)) {
    foreach ($records as $record) {
      // / Parse the received DNS records.
      $urlIP = $record['ip'] ?? $record['ipv6'] ?? NULL;
      if ($urlIP === NULL) continue;
      // / A resolved address may be reached because it is public, or because an
      // / administrator permitted the private range it sits in. Both paths end here, so
      // / both stream inspection & user fetches get the same answer.
      list ($isPublic, $permittedByRange) = addressMayBeReached($urlIP);
      if ($isPublic) $URLIP = $urlIP;
      else {
        // / A private/reserved answer means this host is untrustworthy regardless of what else it returned.
        // / Discard any safe IP already found. A host answering with both is a rebinding setup, not a partial success.
        $StreamContainsLAN = TRUE;
        $URLIP = FALSE;
        break; } } }
  // / Set a flag to tell if the lookup failed outright.
  else $LookupFailed = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $permittedByRange, $records, $record, $urlIP, $isPublic);
  return array($URLIP, $StreamContainsLAN, $LookupFailed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to count how many files a session has already fetched, & to record one more.
// / Accepts the session directory & whether this call is recording rather than asking.
// / Returns the count, including the one just recorded when recording.
// /
// / The tally lives in the session directory as a file. It is not held in memory because
// / each request is a separate process, & a counter that does not survive the request
// / counts to one forever.
// / A session ending removes its directory & takes the tally with it, which is the reset.
// /
// / A tally that cannot be read counts as zero rather than as a refusal. Failing to count
// / should not stop somebody using the application, & the operation budget is a second
// / limit underneath this one.
// / The tally is read & written through the kernel, from v5.1.7. It is read only where it is a plain file with one name, a name that
// / holds nothing counts as zero, & it is written as a new file renamed over the name, so nothing at the name is ever followed.
function countSessionURLDownloads($sessionDirectory, $recordOne = FALSE) {
  // / Set variables.
  global $DirSep, $EnableMemoryProtection;
  $DownloadCount = 0;
  $tallyPath = $tallyContents = $readNotice = $writeNotice = '';
  $tallyWasRead = $tallyWasWritten = FALSE;
  $tallyPath = rtrim((string)$sessionDirectory, $DirSep).$DirSep.'.hrc2-url-downloads';
  clearstatcache(TRUE, $tallyPath);
  if (is_array(@lstat($tallyPath))) {
    list ($tallyWasRead, $tallyContents, $readNotice) = readFileWithoutFollowing($tallyPath, 64);
    if ($tallyWasRead) $DownloadCount = (int)trim((string)$tallyContents);
    else warningEntry('The tally of files this session fetched could not be read, so it counts from zero. '.$readNotice); }
  if ($recordOne) {
    $DownloadCount++;
    list ($tallyWasWritten, $writeNotice) = writeFileWithoutFollowing($tallyPath, (string)$DownloadCount, 0600);
    if (!$tallyWasWritten) warningEntry('The tally of files this session fetched could not be written. '.$writeNotice); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $tallyPath, $tallyContents, $readNotice, $writeNotice, $tallyWasRead, $tallyWasWritten, $sessionDirectory, $recordOne);
  return $DownloadCount; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to fetch a URL an operator typed & place it in their session.
// / Accepts the raw URL & the session's folder. Returns whether it worked, the path
// / it wrote & a reason.
// /
// / This is the one place an operator can make this server reach out on their behalf, so every existing protection is used.
// / normalizeStreamBaseURL rebuilds the text into a URL, because sanitize() would return a filename rather than an address.
// / gatherRemoteHostInfo resolves the name & refuses anything not publicly routable, as for a URL inside a playlist.
// / downloadRemoteFileForInspection pins the address with curl --resolve, follows no redirect, stops at the byte ceiling & keeps only a 200 or 206.
// / It runs inside a namespace with a network & no resolver.
// / The file is fetched beside the session & then placed in it by placeSessionFile(), as what an operation makes is, from v5.1.8, so a fetch
// / that failed leaves nothing behind & one that worked writes over nothing.
// / The name is taken from the URL path & passed through sanitize(), which is what sanitize() is for.
// / A URL naming no file gets one, & a file of no type gets one, because a session file with neither cannot be listed, converted or deleted.
function fetchUserSuppliedURL($suppliedURL, $sessionDirectory) {
  // / Set variables.
  global $DirSep, $ConvertDir, $EnableMemoryProtection, $URLDownloadMaximumBytes, $ScanURLDownloads;
  $FetchSucceeded = FALSE;
  $FetchedPath = $FetchReason = '';
  $baseIsUsable = $inspectionFailed = $resolutionFailed = $containsLAN = $lookupFailed = FALSE;
  $downloadFailed = $wasTruncated = $nameIsSanitized = FALSE;
  $cleanURL = $urlHost = $urlPort = $urlScheme = $urlIP = '';
  $temporaryPath = $suggestedName = $placedName = '';
  $fileWasPlaced = $nameWasRefused = FALSE;
  $scanCompleted = $threatWasFound = FALSE;
  $scanFindings = array();
  $scannerUsed = $scanFinding = '';
  $fetchedExtension = '';
  $urlParts = array();
  $ceilingSetting = 0;
  // / The default config.php documents for --URL Download Maximum Bytes--, which configuration cannot overwrite.
  $defaultCeiling = 2147483648;
  list ($baseIsUsable, $cleanURL, $FetchReason) = normalizeStreamBaseURL($suppliedURL);
  if ($baseIsUsable) {
    list ($inspectionFailed, $resolutionFailed, $containsLAN, $lookupFailed, $urlHost, $urlPort, $urlScheme, $urlIP) = gatherRemoteHostInfo($cleanURL);
    if ($inspectionFailed) $FetchReason = 'The address was refused. '.($containsLAN ? 'It resolves to a private, reserved or loopback address.' : ($lookupFailed ? 'Its name could not be resolved.' : 'It did not pass inspection.'));
    else {
      // / A user's fetch gets the ceiling an administrator set for user fetches, which is a
      // / different question from how much of a playlist is worth reading.
      // / config.php says 0 is no ceiling, which downloadRemoteFileForInspection() is told with -1, because its own 0 keeps the inspection ceiling.
      // / A value that is not a whole number of 0 or more falls back to two gigabytes, the default config.php documents, & says so.
      $ceilingSetting = filter_var((isset($URLDownloadMaximumBytes) ? $URLDownloadMaximumBytes : $defaultCeiling), FILTER_VALIDATE_INT, array('options' => array('min_range' => 0)));
      if ($ceilingSetting === FALSE) {
        warningEntry('--URL Download Maximum Bytes-- is not a whole number of 0 or more, so the default of '.$defaultCeiling.' bytes is used.');
        $ceilingSetting = $defaultCeiling; }
      list ($downloadFailed, $temporaryPath, $wasTruncated) = downloadRemoteFileForInspection($cleanURL, $urlHost, $urlPort, $urlIP, $urlScheme, 'user-'.bin2hex(random_bytes(8)), ($ceilingSetting === 0 ? -1 : $ceilingSetting));
      if ($downloadFailed && sandboxWasRefused()) $FetchReason = 'The address was accepted & no sandbox could be built to fetch it in. '.describeSandboxFix();
      else if ($downloadFailed or $temporaryPath === '') $FetchReason = 'The address was accepted & nothing could be fetched from it.';
      else {
        // / A fetched file is scanned before it is placed, as an upload is, so fetching is not a way around the scanner.
        // / A file that fails is not placed & the temporary copy is removed.
        // / A scanner that could not run is not a file that failed, & the fetch is refused, because a scan was asked for.
        // / A Pipeline Core that did not load is a scanner that could not run, & is refused the same way.
        if (isset($ScanURLDownloads) && $ScanURLDownloads === TRUE) {
          if (!function_exists('runVirusScan')) $scanFindings = array('No scanner could run, because the Pipeline Core is not loaded.');
          else list ($scanCompleted, $threatWasFound, $scanFindings, $scannerUsed) = runVirusScan(array($temporaryPath), '');
          if (!$scanCompleted or $threatWasFound) {
            @unlink($temporaryPath);
            foreach ($scanFindings as $scanFinding) warningEntry('A fetched file was refused. '.$scanFinding);
            $FetchReason = $threatWasFound ? 'The fetched file was refused by the '.$scannerUsed.' scanner & was not kept.' : 'The fetched file could not be scanned, so it was not kept.'; } }
        if ($FetchReason !== '' && !$FetchSucceeded && $temporaryPath !== '' && !file_exists($temporaryPath)) {
          // / The scan refused it. Nothing further happens & the reason above is what is
          // / reported.
          $temporaryPath = ''; }
        else {
        $urlParts = @parse_url($cleanURL);
        $suggestedName = isset($urlParts['path']) ? basename((string)$urlParts['path']) : '';
        // / A fetched file must be a format this installation accepts, as an upload must.
        // / Otherwise fetching a file would be the way around what an administrator decided this installation handles.
        // / The list is every extension any enabled subsystem reads or writes, which is the
        // / same list an upload is judged against. A format nobody enabled is refused here
        // / for the same reason it is refused there. It is the application's, & is read as
        // / AllowedExtensions through its contract's map, from v4.2.4. An application that
        // / maps nothing to it has every fetched format judged by its scanner & its pipelines alone.
        // / The extension comes from the URL path & is the only thing available before the
        // / file exists. Content is judged afterwards, by the scanner & by whichever
        // / pipeline is eventually asked to read it.
        $fetchedExtension = strtolower((string)pathinfo($suggestedName, PATHINFO_EXTENSION));
        if (!extensionIsHandled($fetchedExtension)) {
          @unlink($temporaryPath);
          $FetchReason = ($fetchedExtension === '') ? 'That address names no file type, so there is nothing to convert.' : 'This server does not handle '.$fetchedExtension.' files.'; }
        else {
        list ($suggestedName, $nameIsSanitized) = sanitize($suggestedName, TRUE);
        if (!$nameIsSanitized or trim($suggestedName) === '' or $suggestedName === '.') $suggestedName = 'download-'.bin2hex(random_bytes(4));
        if ($fetchedExtension === '') $suggestedName = $suggestedName.'.download';
        // / A name that is taken is given the next free one. The folder handed in is the session's, which is where a file is placed.
        if (rtrim((string)$sessionDirectory, $DirSep) === rtrim((string)$ConvertDir, $DirSep)) list ($fileWasPlaced, $placedName, $nameWasRefused) = placeSessionFile($temporaryPath, $suggestedName);
        if (!$fileWasPlaced) {
          @unlink($temporaryPath);
          $FetchReason = $nameWasRefused ? 'This server does not keep a file by the name that address gives it.' : 'The file was fetched & could not be placed in the session.'; }
        else {
          $FetchedPath = rtrim((string)$sessionDirectory, $DirSep).$DirSep.$placedName;
          $FetchSucceeded = TRUE;
          $FetchReason = 'Fetched '.$placedName.' from '.$urlHost.'.'.($wasTruncated ? ' It reached the size ceiling & was truncated.' : ''); } } } } } }
  // / Nothing of this fetch is left in the folder it was fetched into, so the folder goes too.
  releaseFetchFolder();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $fetchedExtension, $scanCompleted, $threatWasFound, $scanFindings, $scannerUsed, $scanFinding, $baseIsUsable, $inspectionFailed, $resolutionFailed, $containsLAN, $lookupFailed, $downloadFailed, $wasTruncated, $nameIsSanitized, $cleanURL, $urlHost, $urlPort, $urlScheme, $urlIP, $temporaryPath, $suggestedName, $placedName, $fileWasPlaced, $nameWasRefused, $urlParts, $ceilingSetting, $defaultCeiling, $suppliedURL, $sessionDirectory);
  return array($FetchSucceeded, $FetchedPath, $FetchReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to scan a stream URL received from a stream file such as .m3u8.
// / This function determines whether that URL is safe for FFMPEG to handle.
// / This function performs a DNS lookup on the provided URL but DOES NOT follow redirects.
// / Not following redirects is critical.
// / To perform adequate SSRF protection we must obtain a non-redirected lookup for each remote host.
// / The information obtained here binds downstream dependencies like CURL & FFMPEG to these locations.
function gatherRemoteHostInfo($StreamURL) {
  // / Set variables.
  global $Verbose, $EnableMemoryProtection;
  // / The resolved policy values are locals & are deliberately not declared global.
  // / Each is lowercase, so convention three keeps it inside this function, & every caller assigns them from networkPolicy().
  // / The network policy is resolved once & every setting below comes from it.
  $permittedByRange = $hostIsPublic = FALSE;
  $networkPolicy = networkPolicy();
  $engineAllowPlainHTTP = $networkPolicy['AllowPlainHTTP'];
  $LookupFailed = $InspectionFailed = TRUE;
  $URLIP = $URLHost = $URLPort = $URLScheme = $StreamContainsLAN = $StreamDNSContainsLAN = $StreamURLResolutionFailed = FALSE;
  $urlIsWellFormed = $partsAreSanitized = $schemeIsSanitized = $hostIsSanitized = FALSE;
  $allowedSchemes = array('https');
  $urlParts = array();
  $parsedHost = '';
  // / A URL is judged as it was given & is never passed through sanitize(), which removes the characters a URL is built from.
  // / One holding anything a URL may not hold is refused, so nothing below meets a space, a quote, a backslash or a control character.
  // / The parts parse_url() finds are sanitized below, one by one.
  $urlIsWellFormed = (is_string($StreamURL) && $StreamURL !== '' && strlen($StreamURL) <= 2048 && preg_match('#^[A-Za-z0-9._~:/?\#\[\]@!$&()*+,;=%-]+\z#', $StreamURL) === 1);
  if ($Verbose) logEntry('Inspecting Stream URL: '.($urlIsWellFormed ? $StreamURL : 'one holding characters a URL cannot').'.');
  // / Check if plain http stream URLs are allowed by config.php.
  if ($engineAllowPlainHTTP) array_push($allowedSchemes, 'http');
  // / A URL that is not well formed is unresolvable before we even parse it.
  if (!$urlIsWellFormed) $StreamURLResolutionFailed = TRUE;
  else {
    // / Parse the provided URL to gather DNS information.
    // / parse_url returns FALSE if the response was seriously malformed.
    $urlParts = @parse_url($StreamURL);
    // / If the parse_url response is malformed, then consider the URL unresolvable.
    if (!is_array($urlParts)) $StreamURLResolutionFailed = TRUE;
    // / If the parse_url response makes sense, then keep going.
    else {
      // / The host as the URL names it is kept, so a host sanitize() changes can be told apart below.
      $parsedHost = isset($urlParts['host']) ? strtolower((string)$urlParts['host']) : '';
      list ($urlParts, $partsAreSanitized) = sanitize($urlParts, TRUE);
      // / If the parse_url response is incomplete, then consider the URL unresolvable.
      if (!$partsAreSanitized or empty($urlParts['scheme']) or empty($urlParts['host'])) $StreamURLResolutionFailed = TRUE;
      // / If the parse_url response makes sense, then keep going.
      else {
        // / If the scheme is not supported by config.php, then consider the URL unresolvable.
        list ($URLScheme, $schemeIsSanitized) = sanitize(strtolower($urlParts['scheme']), TRUE);
        if (!$schemeIsSanitized or !in_array($URLScheme, $allowedSchemes, TRUE)) $StreamURLResolutionFailed = TRUE;
        // / If the scheme is supported by config.php, then keep going.
        else {
          // / Detect the host.
          // / A host sanitize() had to change is not the host the URL names, so it is refused rather than looked up.
          // / curl & FFMPEG read the host from the URL itself, & a pin made for another name would not bind them.
          list ($URLHost, $hostIsSanitized) = sanitize(strtolower($urlParts['host']), TRUE);
          if (!$hostIsSanitized or $URLHost === '' or $URLHost !== $parsedHost) $StreamURLResolutionFailed = TRUE;
          // / Detect the port where applicable.
          // / Be very careful making changes to this code.
          // / This uses the port supplied by the request when available.
          // / When no port was supplied it falls back to 443 for https & 80 for http.
          // / This code prevents dependencies from silently performing their own DNS lookups.
          // / If this code fails to produce a valid host or port, dependencies will ignore our binding.
          // / CURL & FFMPEG cannot be allowed to do lookups that could be spoofed into following redirects.
          else $URLPort = isset($urlParts['port']) ? (int)$urlParts['port'] : ($URLScheme === 'https' ? 443 : 80); } } } }
  // / If we have successfully obtained a host, port & scheme, then resolve the address.
  if (!$StreamURLResolutionFailed) {
    // / If the host is already a literal IP, validate it directly & skip DNS entirely.
    if (filter_var($URLHost, FILTER_VALIDATE_IP)) {
      // / A literal address gets the same treatment as a resolved one. An operator who
      // / permitted a range means it whether they typed a name or an address.
      list ($hostIsPublic, $permittedByRange) = addressMayBeReached($URLHost);
      if ($hostIsPublic) {
        $URLIP = $URLHost;
        $LookupFailed = FALSE; }
      else $StreamContainsLAN = TRUE; }
    // / Otherwise it is a hostname, so resolve it without following redirects.
    else list($URLIP, $StreamDNSContainsLAN, $LookupFailed) = dnsLookup($URLHost);
    // / A DNS result that was not publicly routable is treated as LAN & will be denied.
    // / This condenses the DNS finding into one flag because anything containing LAN is denied.
    if ($StreamDNSContainsLAN) $StreamContainsLAN = TRUE; }
  // / If any check failed or any required value is empty, then the whole inspection failed.
  if ($StreamURLResolutionFailed or $StreamContainsLAN or $LookupFailed or empty($URLHost) or empty($URLPort) or empty($URLScheme) or empty($URLIP)) $InspectionFailed = TRUE;
  // / If everything passed then consider the inspection to have passed.
  else $InspectionFailed = FALSE;
  // / Write the information obtained to the log file.
  if ($Verbose) logEntry('URL Inspection Result: '.($InspectionFailed ? 'FAILED' : 'PASSED').', Host: '.$URLHost.', Port: '.$URLPort.', Scheme: '.$URLScheme.', Contains LAN: '.($StreamContainsLAN ? 'TRUE' : 'FALSE').', URL Resolution Failed: '.($StreamURLResolutionFailed ? 'TRUE' : 'FALSE').', Lookup Failed: '.($LookupFailed ? 'TRUE' : 'FALSE').'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $permittedByRange, $hostIsPublic, $networkPolicy, $engineAllowPlainHTTP, $allowedSchemes, $urlParts, $parsedHost, $StreamDNSContainsLAN, $urlIsWellFormed, $partsAreSanitized, $schemeIsSanitized, $hostIsSanitized);
  return array($InspectionFailed, $StreamURLResolutionFailed, $StreamContainsLAN, $LookupFailed, $URLHost, $URLPort, $URLScheme, $URLIP); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make an operator supplied base URL safe to resolve stream URIs against.
// / Accepts the raw text. Returns whether it is usable, the rebuilt URL & a reason.
// /
// / sanitize() cannot be used on a URL, because it removes the characters a URL is built from.
// / https://example.com/hls/master.m3u8 would come back as example.comhlsmaster.m3u8, a filename & not an address.
// / So this rebuilds rather than filters, judging each component & assembling a new URL from the parts that passed.
// / The scheme must be http or https, because file, gopher & dict are how an SSRF reaches what a fetch never could.
// / The host goes through sanitize(), because a host is filename shaped, as gatherRemoteHostInfo() treats it.
// / The path keeps only what a path may contain, & a traversal segment is removed rather than resolved.
// / A query string & a fragment are discarded, because a base is a directory to resolve against.
// / Nothing here decides whether an address may be reached.
// / Every URL this produces still goes through gatherRemoteHostInfo() & isPubliclyRoutableIP(), as one from a playlist does.
function normalizeStreamBaseURL($suppliedBaseURL) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BaseIsUsable = FALSE;
  $BaseURL = $BaseReason = '';
  $urlParts = array();
  $cleanHost = $cleanPath = $cleanPort = '';
  $hostIsSanitized = FALSE;
  $suppliedBaseURL = trim((string)$suppliedBaseURL);
  if ($suppliedBaseURL === '') $BaseReason = 'No base address was supplied.';
  else if (strlen($suppliedBaseURL) > 2048) $BaseReason = 'The base address is longer than any real one.';
  else {
    $urlParts = @parse_url($suppliedBaseURL);
    if (!is_array($urlParts)) $BaseReason = 'The base address could not be read as a URL.';
    else if (empty($urlParts['scheme']) or !in_array(strtolower($urlParts['scheme']), array('http', 'https'), TRUE)) $BaseReason = 'The base address must begin with http:// or https://.';
    else if (empty($urlParts['host'])) $BaseReason = 'The base address names no host.';
    else {
      list ($cleanHost, $hostIsSanitized) = sanitize(strtolower($urlParts['host']), TRUE);
      if (!$hostIsSanitized or $cleanHost === '' or $cleanHost !== strtolower($urlParts['host'])) $BaseReason = 'The host in the base address contains something a host name cannot.';
      else {
        // / A port is a number & anything else in that position is not a port.
        if (isset($urlParts['port'])) $cleanPort = ':'.(int)$urlParts['port'];
        $cleanPath = isset($urlParts['path']) ? (string)$urlParts['path'] : '/';
        $cleanPath = preg_replace('#[^A-Za-z0-9._~/%+-]#', '', $cleanPath);
        $cleanPath = str_replace('..', '', $cleanPath);
        $cleanPath = preg_replace('#/+#', '/', $cleanPath);
        if ($cleanPath === '' or $cleanPath[0] !== '/') $cleanPath = '/'.$cleanPath;
        $BaseURL = strtolower($urlParts['scheme']).'://'.$cleanHost.$cleanPort.$cleanPath;
        $BaseIsUsable = TRUE;
        $BaseReason = 'The base address was accepted as '.$BaseURL.'.'; } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $urlParts, $cleanHost, $cleanPath, $cleanPort, $hostIsSanitized, $suppliedBaseURL);
  return array($BaseIsUsable, $BaseURL, $BaseReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to turn a URI found inside a stream file into a complete, absolute URL.
// / Stream files routinely reference segments & nested playlists by relative path, which
// / inherit their missing parts from the URL the PARENT manifest was downloaded from.
// / $ParentURL is empty for the file the user uploaded, because nobody fetched it. A relative
// / URI at that layer therefore resolves against nothing & is refused rather than guessed at.
// / Returns an empty string when the URI cannot be honestly resolved. The caller must deny on empty.
function resolveRemoteURI($StreamURI, $ParentURL) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AbsoluteURL = '';
  $parentParts = array();
  $parentScheme = $parentHost = $parentPort = $parentDir = '';
  $uriIsAbsolute = $parentIsUsable = FALSE;
  $StreamURI = trim($StreamURI);
  // / Case 1. The URI already carries its own scheme, so nothing is inherited & we are done.
  // / Note this deliberately matches ANY scheme, including file: and gopher:, so that
  // / gatherRemoteHostInfo() sees & rejects them rather than us silently mangling them.
  if ($StreamURI !== '' && preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*:#', $StreamURI)) {
    $uriIsAbsolute = TRUE;
    $AbsoluteURL = $StreamURI; }
  // / Everything below here is relative & needs a parent to inherit from.
  // / The user's uploaded file has no parent, so a relative URI at layer 0 is unresolvable.
  if (!$uriIsAbsolute && $StreamURI !== '' && $ParentURL !== '') {
    $parentParts = parse_url($ParentURL);
    if ($parentParts && !empty($parentParts['scheme']) && !empty($parentParts['host'])) $parentIsUsable = TRUE; }
  // / Inherit whatever the relative form is missing from the parent it was found in.
  if ($parentIsUsable) {
    $parentScheme = strtolower($parentParts['scheme']);
    $parentHost = strtolower($parentParts['host']);
    $parentPort = isset($parentParts['port']) ? ':'.(int)$parentParts['port'] : '';
    // / Case 2. Protocol-relative (//cdn.example.com/seg.ts). Inherits the scheme only.
    if (substr($StreamURI, 0, 2) === '//') $AbsoluteURL = $parentScheme.':'.$StreamURI;
    // / Case 3. Root-relative (/hls/seg.ts). Inherits scheme, host & port. The path is replaced outright.
    elseif ($StreamURI[0] === '/') $AbsoluteURL = $parentScheme.'://'.$parentHost.$parentPort.$StreamURI;
    // / Case 4. Plain relative (seg003.ts). Appended to the parent's DIRECTORY, never to its filename.
    else {
      $parentDir = rtrim(dirname($parentParts['path'] ?? '/'), '/');
      $AbsoluteURL = $parentScheme.'://'.$parentHost.$parentPort.$parentDir.'/'.$StreamURI; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $parentParts, $parentScheme, $parentHost, $parentPort, $parentDir, $uriIsAbsolute, $parentIsUsable);
  return $AbsoluteURL; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to gather & validate IPv4 & IPv6 addresses from ANY block of content.
// / Does not perform DNS or any remote validation.
// / It validates only the syntax of each address & whether it may be reached.
// / An address may be reached by the rule addressMayBeReached() applies everywhere else, so a range an administrator permitted is permitted here too.
// / This is SSRF machinery, & it knows nothing about streams, playlists or any other format.
// / A pipeline that must decide whether a reference is safe to follow calls this rather than writing its own.
// / A pipeline must never own SSRF protection, so one that fetches something gets it & cannot opt out by accident.
function inspectContentForIPs($streamFileContents) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ipMatch = '';
  $IPCount = 0;
  $ipMatchesTemp = $ip4Temp = $ip6Temp = $IPMatches = array();
  $StreamContainsLAN = $StreamContainsIP = FALSE;
  // / Regex pattern to extract matching IPv4 formats.
  $ip4Pattern = '/\b(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\b/';
  // / Regex pattern to extract matching IPv6 formats.
  // / Loose candidate matcher. Finds hex-and-colon runs that MIGHT be IPv6.
  // / Deliberately over-matches; filter_var() (called below) is the authority on validity.
  $ip6Pattern = '/(?<![0-9A-Fa-f:])(?:[0-9A-Fa-f]{0,4}:){2,7}[0-9A-Fa-f]{0,4}(?::[0-9]{1,3}(?:\.[0-9]{1,3}){3})?(?![0-9A-Fa-f:])/';
  // / Check if the $streamFile contains any IP addresses, if those addresses are valid, & if they fall into a private subnet.
  // / $ipMatchesTemp = flat array of every potential IP string matched by either pattern.
  // / $IPMatches = flat array of every valid address confirmed by filter_var that may be reached.
  preg_match_all($ip4Pattern, $streamFileContents, $ip4Temp);
  preg_match_all($ip6Pattern, $streamFileContents, $ip6Temp);
  // / Each address is judged once, so a playlist naming one permitted server a thousand times writes one warning & not a thousand.
  $ipMatchesTemp = array_values(array_unique(array_merge($ip4Temp[0], $ip6Temp[0])));
  if (!empty($ipMatchesTemp)) {
    foreach ($ipMatchesTemp as $ipMatch) {
      // / Strip brackets from URL-form IPv6 (https://[::1]/) before validating.
      $ipMatch = trim($ipMatch, '[]');
      // / Not a real IP at all. Probably a regex over-match. Discard silently, do NOT flag.
      if (!filter_var($ipMatch, FILTER_VALIDATE_IP)) continue;
      // / Set a flag if the entry that was found is a genuine raw IP address.
      $StreamContainsIP = TRUE;
      // / Check whether each extracted IP is on a local / private subnet, or something we should not be probing.
      if (addressMayBeReached($ipMatch)[0]) array_push($IPMatches, $ipMatch);
      else {
        // / Set a flag if the IP address that was found appears to be on a local or private subnet.
        $StreamContainsLAN = TRUE;
        // / Stop as soon as we find a dangerous IP address. There is no need to continue validating a malicious file.
        break; } } }
  // / Count the number of addresses that may be reached found before we stopped.
  $IPCount = count($IPMatches);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $ipMatch, $ipMatchesTemp, $ip4Pattern, $ip6Pattern, $streamFileContents, $ip4Temp, $ip6Temp);
  return array($IPMatches, $IPCount, $StreamContainsLAN, $StreamContainsIP); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to gather & validate domain names from ANY block of content.
// / Does not perform DNS or any remote validation.
// / This function only validates the syntactical form of domain names.
// / Preserves http:// and https:// as the only allowed protocols.
// /
// / This is SSRF machinery & it lives in the core on purpose. See inspectContentForIPs().
function inspectContentForDomains($streamFileContents) {
  // / Set variables.
  global $EnableMemoryProtection;
  $DomainCount = 0;
  $DomainNames = $domainMatches = array();
  $StreamContainsDomain = FALSE;
  // / Matches only absolute http/https URLs & captures the hostname portion in group 1.
  // / Skips any userinfo (user:pass@) so the REAL host is captured, not the decoy before the @.
  $domainPattern = '/\bhttps?:\/\/(?:[^\/?#@\s]*@)?([a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)*\.[a-zA-Z]{2,63})(?=[:\/?#]|\s|$)/i';
  // / Check if the $streamFile contains any domain names, and whether those domain names are valid.
  if (preg_match_all($domainPattern, $streamFileContents, $domainMatches)) {
    // / Set a flag if the entry that was found appears to be a domain name.
    $StreamContainsDomain = TRUE;
    // / $domainMatches[1] holds the bare hostnames & is the only row safe to hand to DNS.
    $DomainNames = $domainMatches[1];
    // / $domainMatches[0] holds the FULL match, including scheme & any user:pass@ decoy.
    // / $domainMatches[0] is NOT safe to use for DNS. It is only referenced here for counting.
    $DomainCount = count($domainMatches[0]); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $domainPattern, $streamFileContents, $domainMatches);
  return array($DomainNames, $DomainCount, $StreamContainsDomain); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to download a single remote file to local disk for inspection.
// /
// / This is the only place the application fetches a remote file for a pipeline.
// / It pins the resolved address, refuses redirects, error pages & DNS rebinding, & reads a bounded number of bytes.
// / Every one of those is something a pipeline author writing their own curl call would forget.
// / $engineAllowPlainHTTP, $engineConnectionTimeout & $engineMaxInspectionBytes govern every caller, & fetchFolder() says where a file is written.
// / A second pipeline that fetches remote files therefore shares them, which should be a deliberate decision.
// / Files are saved with a numeric name & no extension, so nothing downstream is fooled by a filename.
// / The original URI is kept in the stream record, not on disk.
// / Only the first $engineMaxInspectionBytes bytes are fetched, because this classifies files rather than streaming them.
// / $engineConnectionTimeout is in seconds & used directly, & $engineWatchTimeout is in minutes & converted once here.
// / $ByteCeiling overrides the inspection ceiling for a caller fetching a file rather than reading a playlist.
// / Zero or absent keeps the inspection ceiling.
// / A negative ceiling is no ceiling at all, so the whole file is fetched & is never reported as truncated.
// / An inspection reads enough of a playlist to understand it, while a fetched file is only useful whole.
// / Each fetch writes in a folder of its own, from HRConvert2 v4.5.1, inside the one fetchFolder() gives the request, & the file is moved out once curl has ended.
// / Until then every fetch of a request wrote in that one, beside the files the others had left & the addresses FFMPEG is held to.
function downloadRemoteFileForInspection($StreamURL, $URLHost, $URLPort, $URLIP, $URLScheme, $FileNumber, $ByteCeiling = 0) {
  // / Set variables.
  global $Verbose, $DirSep, $EnableMemoryProtection;
  // / The network policy is resolved once & every setting below comes from it.
  $networkPolicy = networkPolicy();
  $engineAllowPlainHTTP = $networkPolicy['AllowPlainHTTP'];
  $engineMaxInspectionBytes = $networkPolicy['MaxInspectionBytes'];
  // / A caller that named its own ceiling gets it, & zero keeps the inspection ceiling.
  // / A negative ceiling lifts the limit, which curl is told by being given no range & no size limit.
  $ceilingIsLifted = ((int)$ByteCeiling < 0);
  if ((int)$ByteCeiling > 0) $engineMaxInspectionBytes = (int)$ByteCeiling;
  $engineConnectionTimeout = $networkPolicy['ConnectionTimeout'];
  $engineWatchTimeout = $networkPolicy['WatchTimeout'];
  $engineFetchTemp = fetchFolder();
  $DownloadFailed = $StreamFileTruncated = TRUE;
  $pinIsComplete = FALSE;
  $curlOutput = array();
  $curlCommand = '';
  $curlExitCode = 1;
  $commandMayRun = $folderWasMade = FALSE;
  $downloadedBytes = $httpStatus = 0;
  $outputLine = $curlFolder = $curlPath = '';
  // / Sequential name for every file saved to the request's fetch folder.
  // / This number never resets during a walk.
  // / A layer 2 file must never overwrite a layer 1 file.
  $LocalStreamPath = ($engineFetchTemp === '') ? '' : $engineFetchTemp.$DirSep.$FileNumber;
  $protoString = 'https';
  // / Only widen to plain http when config allows it AND this specific URL actually uses it.
  if ($engineAllowPlainHTTP && $URLScheme === 'http') $protoString = 'http,https';
  // / Refuse outright if any component needed for the DNS pin is missing.
  // / An empty component produces a malformed --resolve entry which CURL silently ignores.
  // / CURL would then perform its own lookup & every rebinding protection would be lost.
  if (!empty($URLHost) && !empty($URLPort) && !empty($URLIP) && !empty($StreamURL)) $pinIsComplete = TRUE;
  else if ($Verbose) logEntry('Stream download refused: incomplete validation data for '.$StreamURL.'.');
  if ($pinIsComplete && $LocalStreamPath !== '') {
    list ($folderWasMade, $curlFolder) = makeToolFolder($engineFetchTemp, 'curl');
    $curlPath = $curlFolder.$DirSep.$FileNumber;
    // / Build the command with every user influenced value escaped.
    // / -q reads no .curlrc & has to come first, so no configuration file can follow a redirect or widen --proto.
    // / There is no -L flag, so redirects are never followed.
    // / The -r flag requests only the first chunk of the file.
    // / The --max-filesize flag enforces the same ceiling when a host ignores -r, by failing the fetch.
    // / A lifted ceiling passes neither flag.
    $curlCommand = 'curl -q'
      .' --resolve '.escapeshellarg($URLHost.':'.$URLPort.':'.$URLIP)
      .' --proto '.escapeshellarg('='.$protoString)
      .' --proto-redir '.escapeshellarg('='.$protoString)
      .($ceilingIsLifted ? '' : ' -r '.escapeshellarg('0-'.((int)$engineMaxInspectionBytes - 1)).' --max-filesize '.(int)$engineMaxInspectionBytes)
      .' --connect-timeout '.(int)$engineConnectionTimeout
      .' -m '.((int)$engineWatchTimeout * 60)
      .' -sS -o '.escapeshellarg($curlPath)
      .' -w '.escapeshellarg('\n%{http_code}\n')
      .' -- '.escapeshellarg($StreamURL).' 2>&1';
    // / The fetch runs inside the sandbox, with a network & without a resolver.
    // / curl needs no resolver, because --resolve above hands it the one address the application inspected.
    // / A malformed pin therefore fails rather than letting curl resolve for itself.
    // / The generic profile is used, because curl needs nothing beyond the base sandbox.
    // / The output path is also given as the input path, because the sandbox requires a directory to bind.
    // / sandboxCommand returns whether the command may run & the command, in that order.
    if ($folderWasMade) list ($commandMayRun, $curlCommand) = sandboxCommand($curlCommand, $curlPath, $curlPath, TRUE, 'generic');
    // / A command that may not run is not run, & the download counts as failed.
    if ($commandMayRun) exec($curlCommand, $curlOutput, $curlExitCode);
    else if ($folderWasMade) warningEntry('A download was not attempted, because curl was not allowed to run. The warning above says why.');
    else warningEntry('A folder to fetch into could not be made in '.$engineFetchTemp.', so nothing was fetched.');
    // / Only a plain file curl left is moved out of its folder, & the folder goes with anything else.
    if ($commandMayRun && is_file($curlPath) && !is_link($curlPath)) @rename($curlPath, $LocalStreamPath);
    if ($folderWasMade) removeToolFolder($curlFolder);
    clearstatcache(TRUE, $LocalStreamPath);
    // / -w printed the status the server answered with on a line of its own, & the body went to the file.
    foreach ($curlOutput as $outputLine) if (preg_match('/^[0-9]{3}$/', trim((string)$outputLine)) === 1) redeclare($httpStatus, (int)trim((string)$outputLine));
    // / A successful download requires exit code 0, a status of 200 or 206, AND a file that exists with content.
    // / None of them alone is proof of success.
    // / curl exits 0 for an error page & for a redirect it was not allowed to follow, & neither body is the file.
    if ($curlExitCode === 0 && ($httpStatus === 200 or $httpStatus === 206) && file_exists($LocalStreamPath)) {
      $downloadedBytes = filesize($LocalStreamPath);
      if ($downloadedBytes > 0) $DownloadFailed = FALSE;
      // / A file that filled the entire budget was almost certainly cut short.
      // / We are only holding part of it, so we cannot claim to have inspected the whole thing.
      // / A fetch with no ceiling was never cut short.
      if ($ceilingIsLifted or $downloadedBytes < (int)$engineMaxInspectionBytes) $StreamFileTruncated = FALSE; }
    else if ($Verbose) logEntry('Stream download failed for '.$StreamURL.'. CURL exit code: '.$curlExitCode.', HTTP status: '.$httpStatus.'.');
    // / Log the outcome of this single download.
    if ($Verbose) logEntry('Stream Download Result: '.($DownloadFailed ? 'FAILED' : 'SUCCESS').', File: '.$FileNumber.', Bytes: '.$downloadedBytes.', Truncated: '.($StreamFileTruncated ? 'TRUE' : 'FALSE').'.'); }
  // / Never report a path we did not successfully write to.
  // / The caller reads this file immediately after this function returns.
  // / Whatever a failed fetch wrote is removed, so a failure leaves nothing behind.
  if ($DownloadFailed) {
    if ($LocalStreamPath !== '' && file_exists($LocalStreamPath)) @unlink($LocalStreamPath);
    $LocalStreamPath = ''; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $ByteCeiling, $ceilingIsLifted, $httpStatus, $outputLine, $networkPolicy, $engineAllowPlainHTTP, $engineMaxInspectionBytes, $engineConnectionTimeout, $engineWatchTimeout, $engineFetchTemp, $curlCommand, $curlOutput, $protoString, $curlExitCode, $curlFolder, $curlPath, $folderWasMade, $downloadedBytes, $pinIsComplete, $commandMayRun);
  return array($DownloadFailed, $LocalStreamPath, $StreamFileTruncated); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to supervise a backgrounded FFMPEG stream conversion after the user has been served.
// / Accepts the process, the path it writes, when it began & how many seconds to watch it for, in that order.
// / Returns whether it ended by itself, whether it was ended & how many seconds it ran, in that order.
// / Polls the process & kills it once $engineWatchTimeout minutes have elapsed.
// / They are counted from when it began, from HRConvert2 v4.5.1, where that is given, because a request may have begun several.
// / It is watched until it ends, or from v4.5.1 for as many seconds as are given, by a caller with something else to see to. 0 looks once. One that is
// / still running then has neither ended nor been ended.
// / This is the only thing preventing an abandoned stream from running until PHP or the OS intervenes.
// / This does not use sandboxCommand(), because it watches a stream's process by its number & stops it, which only the host can.
function waitForStream($StreamPID, $newPathname, $beganAt = 0, $watchSeconds = NULL) {
  // / Set variables.
  // / The timeout is a local read from the network policy. It was also declared global, so
  // / the cleanup below destroyed a global of that name on every stream it supervised.
  global $Verbose, $EnableMemoryProtection;
  // / The network policy is resolved once & every setting below comes from it.
  $networkPolicy = networkPolicy();
  $engineWatchTimeout = $networkPolicy['WatchTimeout'];
  $StreamCompleted = $StreamKilled = $pidIsUsable = $watchIsOver = FALSE;
  $psOutput = array();
  $ElapsedSeconds = $watchedSeconds = 0;
  $pollInterval = 2;
  // / Config states this value in MINUTES. Convert once, here, so the loop reads in seconds.
  $timeoutSeconds = (int)$engineWatchTimeout * 60;
  // / Nothing to supervise without a real process id.
  if ((int)$StreamPID > 0) $pidIsUsable = TRUE;
  if ((int)$beganAt > 0) $ElapsedSeconds = max(0, time() - (int)$beganAt);
  if ($pidIsUsable) {
    if ($Verbose && $watchSeconds === NULL) logEntry('Supervising stream PID '.$StreamPID.' for up to '.$timeoutSeconds.' seconds.');
    // / It is looked for once at least, because one whose time is over may have ended within it.
    while (!$StreamCompleted && !$StreamKilled && !$watchIsOver) {
      $psOutput = array();
      // / A ps listing with only its header row means the process is gone.
      exec('ps -p '.(int)$StreamPID, $psOutput);
      if (count($psOutput) < 2) $StreamCompleted = TRUE;
      // / Still running after the full watch window. Terminate it.
      else if ($ElapsedSeconds >= $timeoutSeconds) {
        exec('kill -9 '.(int)$StreamPID);
        $StreamKilled = TRUE; }
      else if ($watchSeconds !== NULL && $watchedSeconds >= (int)$watchSeconds) $watchIsOver = TRUE;
      else {
        sleep($pollInterval);
        $watchedSeconds += $pollInterval;
        $ElapsedSeconds += $pollInterval; } }
    if ($Verbose && $StreamKilled) logEntry('Stream PID '.$StreamPID.' exceeded the watch timeout & was terminated.');
    else if ($Verbose && $StreamCompleted) logEntry('Stream PID '.$StreamPID.' finished after '.$ElapsedSeconds.' seconds. Output exists: '.(file_exists($newPathname) ? 'TRUE' : 'FALSE').'.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $newPathname, $networkPolicy, $engineWatchTimeout, $psOutput, $pollInterval, $timeoutSeconds, $pidIsUsable, $watchIsOver, $watchedSeconds, $beganAt, $watchSeconds);
  return array($StreamCompleted, $StreamKilled, $ElapsedSeconds); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to wait for every process a conversion left running, & finish what each of them made, from HRConvert2 v4.5.1.
// / Accepts nothing. Returns whether each ended by itself, & the name each file was placed under, by the name it was asked for, in that order.
// / runConversion() keeps each in $DetachedWorkers by its process, with the folder it writes in, the path it writes there, the name what it makes is
// / to have, the folder that holds that name & when it began. waitForStream() watches one until it ends, or ends it once it has run for as long as
// / $StreamWatchTimeout allows. A request may have begun several, so each is looked at in turn & finishDetachedWorker() finishes one as it ends,
// / whichever ends first. So the folder of a stream lasts as long as that stream does, & no longer.
// / The listener ends a worker that outlives the time it was given, so one that holds a budget, as a workflow's does, asks for its time again as it
// / waits, as renewOperationBudget() says. Half the time it is given is long enough to be heard in.
function finishDetachedWorkers() {
  // / Set variables.
  global $DetachedWorkers, $DefaultExpectedRuntime, $StreamWatchTimeout, $EnableMemoryProtection;
  $EveryWorkerEnded = TRUE;
  $PlacedNames = array();
  $workerPid = $elapsedSeconds = $renewalDue = 0;
  $workerRecord = array();
  $workerEnded = $workerWasKilled = $oneIsLeft = FALSE;
  $placedName = '';
  if (!isset($DetachedWorkers) or !is_array($DetachedWorkers)) $DetachedWorkers = array();
  foreach (array_keys($DetachedWorkers) as $workerPid) logEntry('Waiting up to '.$StreamWatchTimeout.' minutes for detached worker '.(int)$workerPid.' to finish.');
  while (count($DetachedWorkers) > 0) {
    $oneIsLeft = (count($DetachedWorkers) === 1);
    foreach ($DetachedWorkers as $workerPid => $workerRecord) {
      // / The values before them are shredded first, as redeclare() would, because a list() cannot pass through redeclare().
      purgeSensitiveMemory($EnableMemoryProtection, $workerEnded, $workerWasKilled, $elapsedSeconds);
      list ($workerEnded, $workerWasKilled, $elapsedSeconds) = waitForStream($workerPid, $workerRecord['Path'], $workerRecord['Began'], ($oneIsLeft ? 10 : 0));
      if (!$workerEnded && !$workerWasKilled && (int)$workerPid > 0) continue;
      // / Its number may be another process's from here, so it is off the list before anything can end this one.
      unset($DetachedWorkers[$workerPid]);
      if ($workerWasKilled) $EveryWorkerEnded = FALSE;
      logEntry('Detached worker '.(int)$workerPid.' '.($workerWasKilled ? 'was killed.' : 'completed after '.$elapsedSeconds.' seconds.'));
      redeclare($placedName, finishDetachedWorker($workerPid, $workerRecord));
      if ($placedName !== '') $PlacedNames[$workerRecord['Name']] = $placedName; }
    if (count($DetachedWorkers) > 0 && !$oneIsLeft) sleep(2);
    if (count($DetachedWorkers) > 0 && time() >= $renewalDue) {
      renewOperationBudget((int)$DefaultExpectedRuntime);
      $renewalDue = time() + min(60, (int)((int)$DefaultExpectedRuntime / 2)); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workerPid, $elapsedSeconds, $renewalDue, $workerRecord, $workerEnded, $workerWasKilled, $oneIsLeft, $placedName);
  return array($EveryWorkerEnded, $PlacedNames); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to place what one detached worker made & take away the folder it wrote in, once it has ended, from HRConvert2 v4.5.1.
// / Accepts its process & what runConversion() kept of it, in that order. Returns the name its file was given, or an empty string where it was given none,
// / which is warned about.
// / What a worker started may outlive it for a moment, or for longer where it was ended as its sandbox was being built, so that is ended first. So a file a
// / stream writes is in the session once nothing writes it any more, & not before.
// / One that was ended is placed as far as it got, as it was kept until v4.5.1, because a stream that never ends by itself is recorded for that long.
// / The name was held for it from the start, as holdSessionName() says, & is let go of as the file takes it.
function finishDetachedWorker($workerPid, $workerRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PlacedName = '';
  $outputNotice = $givenName = '';
  $outputIsUsable = $fileWasPlaced = FALSE;
  endToolFolderProcesses($workerRecord['Folder']);
  list ($outputIsUsable, $outputNotice) = pipelineOutputIsUsable($workerRecord['Path']);
  if ($workerRecord['Hold'] !== '') removeToolFolder($workerRecord['Hold']);
  if ($outputIsUsable) list ($fileWasPlaced, $givenName) = placeSessionFile($workerRecord['Path'], $workerRecord['Name']);
  if ($fileWasPlaced) $PlacedName = $givenName;
  else warningEntry('What detached worker '.(int)$workerPid.' was making was not placed in the session as '.$workerRecord['Name'].'. '.($outputIsUsable ? 'It could not be given a name there.' : $outputNotice));
  removeToolFolder($workerRecord['Folder']);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $outputNotice, $givenName, $outputIsUsable, $fileWasPlaced, $workerPid, $workerRecord);
  return $PlacedName; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to close every handle a forked child was given, & open the three standard ones again on /dev/null.
// / Accepts one handle to keep, or NULL. Returns the three it opened, which the caller holds for as long as the child runs.
// / A child root forks holds root's terminal, log & locks until it calls this, so it calls this before it does anything else.
// / PHP opens on the lowest number free, so the three take the places the standard ones had.
function closeInheritedStreams($keptStream = NULL) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NullHandles = $inheritedStreams = array();
  $inheritedStream = NULL;
  $openedFor = '';
  $inheritedStreams = get_resources('stream');
  foreach ($inheritedStreams as $inheritedStream) if ($inheritedStream !== $keptStream) @fclose($inheritedStream);
  foreach (array('rb', 'wb', 'wb') as $openedFor) $NullHandles[] = @fopen('/dev/null', $openedFor);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NullHandles is not purged, because it is a return value.
  purgeSensitiveMemory($EnableMemoryProtection, $inheritedStreams, $inheritedStream, $openedFor, $keptStream);
  return $NullHandles; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a child root has forked another account & nothing more, for good.
// / Accepts the account's record, as posix_getpwnam() gives it, & its name, in that order.
// / Returns TRUE where this process is that account, holds none of root's groups & has left root's session. A caller told anything else runs nothing.
// / A new session leaves root's terminal behind. Groups are dropped first & the account second, because changing the account first removes the
// / ability to change the group, & none of it can be undone, because posix_setuid called as root sets the real, effective & saved identity together.
// / posix_initgroups gives the child the account's own groups & nothing else.
function becomeAccountForGood($accountRecord, $accountName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ProcessIsAccount = FALSE;
  $ProcessIsAccount = (posix_setsid() !== -1 && posix_initgroups((string)$accountName, (int)$accountRecord['gid']) && posix_setgid((int)$accountRecord['gid']) && posix_setuid((int)$accountRecord['uid']));
  if ($ProcessIsAccount && (posix_getuid() !== (int)$accountRecord['uid'] or posix_geteuid() !== (int)$accountRecord['uid'] or posix_getgid() !== (int)$accountRecord['gid'] or posix_getegid() !== (int)$accountRecord['gid'] or in_array(0, posix_getgroups(), TRUE))) $ProcessIsAccount = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountRecord, $accountName);
  return $ProcessIsAccount; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run one command as another account, permanently dropping to it first.
// / Accepts the command & the account name. Returns the output & the exit code, in order.
// / A caller that is not root runs the command as itself & nothing is dropped.
// /
// / It forks, & the child drops privilege & never regains it, unlike su, which holds root for the whole call, as becomeAccountForGood() says.
// / The child confirms who it is before it runs anything, & a child that cannot report back is a failure.
// / The output file stays root's, & the child opens it while still root & writes through that handle.
// / The exit code is the child's own exit status, which no account can write, & a child a signal ended did not finish.
// / The child closes every handle it was given, uses /dev/null in their place, as closeInheritedStreams() says, & leaves root's session as it drops.
// / A host without the pcntl or posix extension is refused, because running a command as root that was meant not to is worse.
function runAsAccount($command, $accountName) {
  // / Set variables.
  global $RunningAsRoot, $EnableMemoryProtection;
  $CommandOutput = array();
  $CommandExitCode = 1;
  $accountRecord = $nullHandles = array();
  $outputPath = $outputContents = '';
  $childPid = $childStatus = $waitedPid = 0;
  $dropSucceeded = FALSE;
  $outputHandle = NULL;
  if (!$RunningAsRoot) exec((string)$command, $CommandOutput, $CommandExitCode);
  else if (!function_exists('pcntl_fork') or !function_exists('pcntl_wifexited') or !function_exists('posix_setsid') or !function_exists('posix_setuid') or !function_exists('posix_getpwnam') or !function_exists('posix_initgroups')) {
    warningEntry('A command had to run as '.$accountName.' & this PHP has no pcntl or posix extension. It was not run at all, because running it as root would be worse.');
    $CommandExitCode = 1; }
  else {
    $accountRecord = posix_getpwnam((string)$accountName);
    if (!is_array($accountRecord)) warningEntry('The account '.$accountName.' does not exist on this host, so a command that had to run as it was not run.');
    else {
      // / The child writes to a file rather than a pipe, because the parent must not read
      // / from a descriptor the child still owns while it is changing identity.
      // / tempnam creates the file 0600 for root in a folder where nobody else can replace it, &
      // / it stays root's.
      $outputPath = (string)tempnam(sys_get_temp_dir(), 'hrc2run');
      $childPid = ($outputPath === '') ? -1 : pcntl_fork();
      if ($childPid === -1) warningEntry('A command that had to run as '.$accountName.' could not be forked.');
      else if ($childPid === 0) {
        // / Inside the child. The command holds no terminal, lock or log of root's.
        $nullHandles = closeInheritedStreams();
        // / The output is opened while this is still root, & is closed to the command that runs.
        $outputHandle = @fopen($outputPath, 'wbe');
        // / Nothing runs unless the child is the account & nothing more.
        $dropSucceeded = becomeAccountForGood($accountRecord, $accountName);
        if ($dropSucceeded) exec((string)$command, $CommandOutput, $CommandExitCode);
        else {
          $CommandOutput = array('The command was not run, because this process could not become '.$accountName.' & nothing else.');
          $CommandExitCode = 126; }
        if (is_resource($outputHandle)) @fwrite($outputHandle, implode(PHP_EOL, $CommandOutput));
        // / The exit code goes back as this process's own exit status, which only the parent reads.
        exit((is_int($CommandExitCode) && $CommandExitCode >= 0 && $CommandExitCode <= 255) ? $CommandExitCode : 1); }
      else {
        $waitedPid = (int)pcntl_waitpid($childPid, $childStatus);
        $outputContents = (string)@file_get_contents($outputPath);
        @unlink($outputPath);
        if ($outputContents !== '') $CommandOutput = explode(PHP_EOL, $outputContents);
        // / The exit code is the child's own exit status. A child that was not waited for, or that a
        // / signal ended, did not finish, & silence is not success.
        if ($waitedPid === $childPid && pcntl_wifexited($childStatus)) $CommandExitCode = (int)pcntl_wexitstatus($childStatus);
        else {
          $CommandExitCode = 128 + (($waitedPid === $childPid && pcntl_wifsignaled($childStatus)) ? (int)pcntl_wtermsig($childStatus) : 0);
          warningEntry('A command that had to run as '.$accountName.' was ended before it finished, so it is treated as failed.'); } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountRecord, $nullHandles, $outputPath, $outputContents, $childPid, $childStatus, $waitedPid, $dropSucceeded, $outputHandle, $command, $accountName);
  return array($CommandOutput, $CommandExitCode); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Resource limits.
// / A limit is a share of the host granted to one operation & is expressed as a percentage
// / of a processor & a quantity of memory.
// / limitCommand depends on both of these, so they sit beside it.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide the limits one conversion runs under.
// / Accepts the sandbox profile about to run & whether to say nothing of the answer, in that order.
// / Returns a validity boolean, the processor percentage & the memory megabytes, in that order.
// / sandboxScratchFlags() asks quietly, from v5.1.7, because limitCommand() asks the same of the same command & logs the answer.
// / The listener supplies the table when one is running, because only it knows how loaded
// / the host is & how many conversions are already in flight. Its figures are already
// / scaled & floored. With no listener the configured maxima are used unchanged, which is
// / the same behaviour a standalone installation has always had.
function resolveConversionLimit($sandboxProfile, $isQuiet = FALSE) {
  // / Set variables.
  // / The limit tables are named by the application & are read rather than requested.
  // / They are globals rather than arguments because the effective table is rewritten by
  // / the resource manager while this process runs, & a value passed in at boot would be
  // / the value from boot rather than the value now.
  // / An application that supplies none of them gets an empty table, & the caller treats
  // / an empty table as no limit rather than as a limit of nothing.
  global $EffectiveConversionLimits, $MaximumPerConversionResources, $DefaultPerConversionResources, $Verbose, $EnableMemoryProtection;
  $LimitIsValid = FALSE;
  $CpuPercentage = 0;
  $MemoryMegabytes = 0;
  $conversionType = $limitString = $limitSource = '';
  // / A ceiling this core knows a type cannot run below, consulted only when the
  // / administrator has named no ceiling for that type at all. Anything they DO set wins.
  // /
  // / It exists because a core can be updated without config.php, which is accepted at or above a minimum version.
  // / A type this core learned about since that file was written would otherwise fall to the general default.
  // / For Scan that default is fatal, because a loaded ClamAV signature database is over a gigabyte & 512M gets it killed.
  // / A local fallback the configuration cannot lower by omission stops a version skew from turning a working scanner off.
  $builtInLimits = array('Scan' => '50,2048');
  $conversionType = conversionTypeForProfile($sandboxProfile);
  // / A table supplied by the listener wins, because it reflects the host right now.
  if (is_array($EffectiveConversionLimits) && isset($EffectiveConversionLimits[$conversionType])) {
    $limitString = (string)$EffectiveConversionLimits[$conversionType];
    $limitSource = 'listener'; }
  else if (is_array($MaximumPerConversionResources) && isset($MaximumPerConversionResources[$conversionType])) {
    $limitString = (string)$MaximumPerConversionResources[$conversionType];
    $limitSource = 'config.php'; }
  else if (isset($builtInLimits[$conversionType])) {
    $limitString = (string)$builtInLimits[$conversionType];
    $limitSource = 'core built-in';
    if (!$isQuiet) warningEntry('config.php names no per conversion ceiling for '.$conversionType.'. Using this core\'s built-in '.$limitString.' rather than the general default, which is too small for that type. Add a '.$conversionType.' entry to --Maximum Per Conversion Resources-- to set this yourself.'); }
  else {
    $limitString = (string)$DefaultPerConversionResources;
    $limitSource = 'config.php default'; }
  list ($LimitIsValid, $CpuPercentage, $MemoryMegabytes) = parseConversionLimit($limitString);
  // / An unreadable entry falls back to the default rather than running unlimited.
  if (!$LimitIsValid && $limitSource !== 'config.php default') {
    if (!$isQuiet) warningEntry('The per conversion limit for '.$conversionType.' could not be read from '.$limitSource.'. Using the configured default.');
    list ($LimitIsValid, $CpuPercentage, $MemoryMegabytes) = parseConversionLimit((string)$DefaultPerConversionResources);
    $limitSource = 'config.php default'; }
  if ($Verbose && $LimitIsValid && !$isQuiet) logEntry('Conversion Limit: '.$conversionType.', CPU '.$CpuPercentage.'%, Memory '.$MemoryMegabytes.'M, Source: '.$limitSource.'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $conversionType, $limitString, $limitSource, $builtInLimits, $sandboxProfile, $isQuiet);
  return array($LimitIsValid, $CpuPercentage, $MemoryMegabytes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide how long one conversion command may run, from v5.0.0.
// / Accepts the sandbox profile about to run.
// / Returns whether a time limit applies & the seconds it allows, in that order.
// / The figure is read under the profile's type from --Maximum Per Conversion Runtime--, & a type it does not name takes
// / --Default Per Conversion Runtime--. A figure of 0 sets no time limit for that type.
// / A figure that is not a whole number of seconds is reported & the default is used. A default that is not one is reported &
// / this function's own is used, which configuration cannot change, so a mistake never leaves a conversion without a limit.
// / The listener never scales a time limit as it scales a ceiling. A loaded host makes a conversion slower rather than cheaper, &
// / a smaller limit would stop the very work the load is slowing.
// / Where two or more pipelines claim a conversion, every attempt at it shares a window of time, & a command is given no more than its
// / pipeline's turn in the window has left, from v5.1.8, in HRConvert2 v4.4.9. The Pipeline Core's windowRuntime() says how much.
// / Where the listener gives an operation less time than this, budgetCommandRuntime() holds the command to that, from HRConvert2 v4.5.1.
function resolveConversionRuntime($sandboxProfile) {
  // / Set variables.
  global $MaximumPerConversionRuntime, $DefaultPerConversionRuntime, $Verbose, $EnableMemoryProtection;
  $RuntimeIsLimited = FALSE;
  $RuntimeSeconds = 0;
  $conversionType = $runtimeSource = '';
  $runtimeFigure = NULL;
  // / A local fallback configuration cannot overwrite, for a default that is missing or is not a whole number of seconds.
  $defaultRuntime = 600;
  $conversionType = conversionTypeForProfile($sandboxProfile);
  if (is_array($MaximumPerConversionRuntime) && isset($MaximumPerConversionRuntime[$conversionType])) {
    $runtimeFigure = $MaximumPerConversionRuntime[$conversionType];
    $runtimeSource = 'config.php'; }
  // / A figure that cannot be read takes the default, & never no limit at all.
  if ($runtimeSource !== '' && !(is_int($runtimeFigure) && $runtimeFigure >= 0) && !(is_string($runtimeFigure) && ctype_digit(trim($runtimeFigure)))) {
    warningEntry('The '.$conversionType.' time limit in --Maximum Per Conversion Runtime-- is not a whole number of seconds, so --Default Per Conversion Runtime-- is used.');
    $runtimeSource = ''; }
  if ($runtimeSource === '') {
    $runtimeFigure = isset($DefaultPerConversionRuntime) ? $DefaultPerConversionRuntime : NULL;
    $runtimeSource = 'config.php default'; }
  if (!(is_int($runtimeFigure) && $runtimeFigure >= 0) && !(is_string($runtimeFigure) && ctype_digit(trim($runtimeFigure)))) {
    warningEntry('--Default Per Conversion Runtime-- is missing or is not a whole number of seconds, so '.$defaultRuntime.' is used.');
    $runtimeFigure = $defaultRuntime;
    $runtimeSource = 'core built-in'; }
  $RuntimeSeconds = (int)trim((string)$runtimeFigure);
  $RuntimeIsLimited = ($RuntimeSeconds > 0);
  if ($Verbose) logEntry('Conversion Time Limit: '.$conversionType.', '.($RuntimeIsLimited ? $RuntimeSeconds.' seconds' : 'none').', Source: '.$runtimeSource.'.');
  if (function_exists('windowRuntime')) list ($RuntimeIsLimited, $RuntimeSeconds) = windowRuntime($RuntimeIsLimited, $RuntimeSeconds);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $conversionType, $runtimeSource, $runtimeFigure, $defaultRuntime, $sandboxProfile);
  return array($RuntimeIsLimited, $RuntimeSeconds); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this kernel will delegate cgroup controllers to a user.
// / Accepts nothing. Returns TRUE when a user scope could hold a real limit.
// /
// / This is the difference between a host an administrator can fix & one they cannot.
// / An ordinary Linux box that cannot make a scope usually needs lingering enabled, which
// / --fix-permissions does. A NAS or appliance kernel frequently ships with cgroup
// / controllers unavailable to users at all, & no amount of configuration changes that.
// / Telling the second operator to run --fix-permissions sends them round a loop with no
// / end, & they conclude the application is broken when the kernel simply cannot do it.
// /
// / The test is whether the unified cgroup hierarchy exists & offers controllers to
// / delegate. cgroup.controllers listing nothing means the kernel has the hierarchy &
// / hands out no controllers, which is exactly the appliance case.
// / A host with no unified hierarchy at all is the older cgroup v1 layout, which cannot
// / delegate to a user either.
// /
// / A limit is never the only protection. Scheduling priority still applies & a conversion
// / is still bounded, just less precisely, so a FALSE here degrades rather than fails.
function cgroupDelegationIsAvailable() {
  // / Set variables.
  global $EnableMemoryProtection;
  $DelegationIsAvailable = FALSE;
  $controllerFile = $controllerList = '';
  $controllerFile = '/sys/fs/cgroup/cgroup.controllers';
  if (file_exists($controllerFile)) {
    $controllerList = trim((string)@file_get_contents($controllerFile));
    // / A kernel that lists controllers can delegate at least one of them.
    if ($controllerList !== '') $DelegationIsAvailable = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $controllerFile, $controllerList);
  return $DelegationIsAvailable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to verify how, or whether, a resource scope can be created.
// / Accepts no arguments.
// / Returns the mode, the systemd-run binary & the environment prefix, in that order.
// / The mode is 'user', 'system' or 'none'.
// / The answer is kept for the life of the process, because the probe launches a process.
// / A web request, a command, a worker & an Environment Manager pass are each one process, so each probes once.
// /
// / A user scope is preferred & is tried first.
// / A user manager controls only its own cgroup subtree, which systemd delegates to it. It
// / cannot start a unit as another account, so nothing here can become a way to gain
// / privilege. It needs lingering enabled for the web server user, which -fp does as root.
// /
// / A system scope is accepted but is not recommended.
// / Creating a transient unit on the system bus requires manage-units, & an account holding
// / manage-units can start a transient service with User=root. Granting that to the account
// / which parses uploaded documents hands an attacker a direct route to root. It is
// / supported only because an operator may already have configured it deliberately.
// / This does not use sandboxCommand(), because it tests systemd-run, which limits a command from outside every sandbox.
function verifySystemdRun() {
  // / Set variables.
  global $ApacheUser, $Verbose, $EnableMemoryProtection;
  // / The probe result survives the call so it runs once per process rather than once per conversion.
  // / It is never purged, because purging a static empties it & the next call would probe again.
  // / It holds a mode, a path & an environment prefix, & nothing secret.
  static $probedMode = NULL;
  static $probedBinary = '';
  static $probedEnvironment = '';
  $ScopeMode = 'none';
  $ScopeBinary = $ScopeEnvironment = '';
  $locatedBinary = $probeCommand = $runtimeDirectory = '';
  $probeOutput = array();
  $probeExitCode = 1;
  $accountUid = 0;
  if ($probedMode !== NULL) {
    $ScopeMode = $probedMode;
    $ScopeBinary = $probedBinary;
    $ScopeEnvironment = $probedEnvironment; }
  else {
    $locatedBinary = locateDependency('systemd-run');
    if ($locatedBinary === '') warningEntry('systemd-run is not installed. Per conversion limits fall back to scheduling priority & a data limit on each process.');
    else {
      // / Build the environment a user manager needs. Without these systemd-run cannot find
      // / the bus for this account & falls straight through to the system bus.
      // / The account's number is the kernel's, read without another program.
      list ($accountUid) = webServerAccountNumbers();
      if ($accountUid > 0) {
        $runtimeDirectory = '/run/user/'.$accountUid;
        $ScopeEnvironment = 'XDG_RUNTIME_DIR='.escapeshellarg($runtimeDirectory)
          .' DBUS_SESSION_BUS_ADDRESS='.escapeshellarg('unix:path='.$runtimeDirectory.'/bus').' '; }
      // / Try the user manager first. Create the smallest possible scope & throw it away.
      $probeCommand = $ScopeEnvironment.'timeout 10 '.escapeshellarg($locatedBinary)
        .' --user --scope --quiet --collect -p MemoryMax=64M -- /bin/true 2>&1';
      exec($probeCommand, $probeOutput, $probeExitCode);
      if ($probeExitCode === 0) {
        $ScopeMode = 'user';
        $ScopeBinary = $locatedBinary;
        if ($Verbose) logEntry('Verified systemd-run in user mode. Per conversion limits are available without any privileged permission.'); }
      else {
        // / Fall back to the system bus only if the operator has already permitted it.
        $probeOutput = array();
        $probeCommand = 'timeout 10 '.escapeshellarg($locatedBinary).' --scope --quiet --collect -p CPUQuota=100% -- /bin/true 2>&1';
        exec($probeCommand, $probeOutput, $probeExitCode);
        if ($probeExitCode === 0) {
          $ScopeMode = 'system';
          $ScopeBinary = $locatedBinary;
          $ScopeEnvironment = '';
          warningEntry('Per conversion limits are using a SYSTEM scope. This account holds systemd manage-units, which is enough to start a unit as root. Enable lingering for '.$ApacheUser.' with the -fp argument & remove that permission.'); }
        // / The reason matters more than the failure. Two hosts reach this line for
        // / completely different causes & only one of them is fixable.
        // / An ordinary Linux box gets here because lingering is off, & -fp turns it on.
        // / A NAS or appliance kernel frequently ships without cgroup controllers delegated
        // / to a user, & nothing an administrator does will change that. Telling them to run
        // / -fp sends them round a loop that cannot end.
        // / Scheduling priority & a data limit on each process still apply either way, so a conversion is still bounded,
        // / just less precisely.
        else warningEntry('A resource scope could not be created. '.(cgroupDelegationIsAvailable() ? 'Run the -fp argument as root to enable lingering for '.$ApacheUser.'.' : 'This kernel does not delegate cgroup controllers, which many NAS & appliance kernels do not. There is nothing to fix here & no scope can be made on this host.').' Per conversion limits fall back to scheduling priority & a data limit on each process.'); } }
    $probedMode = $ScopeMode;
    $probedBinary = $ScopeBinary;
    $probedEnvironment = $ScopeEnvironment; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $locatedBinary, $probeCommand, $runtimeDirectory, $probeOutput, $probeExitCode, $accountUid);
  return array($ScopeMode, $ScopeBinary, $ScopeEnvironment); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The sandbox.
// / Every command an application runs against a file somebody else supplied goes through
// / here. The namespace has no network, no devices beyond a minimal set, a tmpfs for
// / everything writable & read only access to the two directories the command was given.
// /
// / A profile is DATA the application supplies & is never knowledge this file holds.
// / $EngineSandboxProfiles is filled by the application before a conversion runs.
// / Nothing here knows what LibreOffice or MeshLab is & nothing here needs to.
// / An application with different tools declares different profiles & this file does not
// / change. An application that declares nothing gets the base sandbox, which is the
// / tightest outcome rather than the loosest.
// /
// / A command is never assembled with a shell in mind. bwrap execs directly, so an
// / environment variable goes through --setenv & a NAME=value prefix would be read as the
// / name of a program to run.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report which operation type a sandbox profile belongs to.
// / Accepts the profile name. Returns the type the resource limit is looked up under.
// / A profile this application does not declare is Generic, which is the most conservative
// / limit rather than the most generous, because an unknown tool has not been measured.
function conversionTypeForProfile($sandboxProfile) {
  // / Set variables.
  // / The profile array is supplied by the application rather than fetched from it.
  // / An Engine that called back into the application would be an Engine that works for
  // / exactly one application. It reads a global the application filled instead.
  global $EngineSandboxProfiles, $EnableMemoryProtection;
  $ConversionType = 'Generic';
  $cleanProfile = strtolower(trim((string)$sandboxProfile));
  $sandboxProfiles = (isset($EngineSandboxProfiles) && is_array($EngineSandboxProfiles)) ? $EngineSandboxProfiles : array();
  if (isset($sandboxProfiles[$cleanProfile]['OperationType'])) $ConversionType = (string)$sandboxProfiles[$cleanProfile]['OperationType'];
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanProfile, $sandboxProfiles, $sandboxProfile);
  return $ConversionType; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build the launcher that mounts one tmpfs of a size around a sandbox, from v5.1.7.
// / Accepts the launcher that builds the sandbox & the bytes the tmpfs may hold, in that order. Returns the launcher, escaped.
// / It is for a bubblewrap older than 0.7.0, which cannot give a tmpfs a size. unshare gives the command a user & a mount
// / namespace of its own, the tmpfs is mounted there over /dev/shm, & the shell becomes bubblewrap, which builds its sandbox inside.
// / The host never sees the mount, & it is gone with the last process in the namespace.
// / The account is mapped to root in the outer namespace alone, because a mount needs it. The sandbox inside runs its tool as the
// / account that asked, with every capability dropped, as it does without the outer one. A profile mapping its tool to root says so after it.
function sandboxMountLauncher($sandboxLauncher, $scratchBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $MountLauncher = $mountCommand = '';
  $mountCommand = escapeshellarg(locateDependency('mount')).' -t tmpfs -o size='.(int)$scratchBytes.',nosuid,nodev,mode=0755 tmpfs /dev/shm && exec "$@"';
  $MountLauncher = escapeshellarg(locateDependency('unshare')).' --user --map-root-user --mount -- /bin/sh -c '.escapeshellarg($mountCommand).' sh '
    .(string)$sandboxLauncher.' --unshare-user --cap-drop ALL';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $mountCommand, $sandboxLauncher, $scratchBytes);
  return $MountLauncher; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hold what a sandbox's scratch folders may take to the memory its conversion is allowed, from v5.1.7.
// / Accepts the launcher, the sandbox profile about to run & how the launcher holds a tmpfs, as verifySandboxLauncher() answers it,
// / in that order. Returns the launcher to build the sandbox with, the flags that make one scratch folder & the figure it is held to in
// / megabytes, or 0 where none applies, in that order. The path of the folder inside the namespace goes straight after the flags,
// / which begin with a space.
// /
// / /tmp, /run, /dev/shm & a tmpfs a profile asks for are memory for as long as the sandbox runs. The figure they are held to is the
// / one limitCommand() holds the conversion's processes to. A tool that fills one is told no space is left, & its exit status is the
// / verdict on what it left. One that keeps what it works on there does better stopping itself first, which MemoryVariables in its
// / profile has it do.
// / 'size' has bubblewrap give each its size, which 0.7.0 & later can. 'mount' has one tmpfs hold them all, through
// / sandboxMountLauncher(), where an older bubblewrap runs. Where neither can be done a resource scope holds what is written
// / there, & where no scope can be made either, a warning says so on every conversion.
// / It applies wherever limitCommand() applies a memory figure, so a host whose administrator turned the limits off has none here.
// / A pipeline that builds its own sandbox, as Scad's does, asks this for its own.
function sandboxScratchFlags($sandboxLauncher, $sandboxProfile, $scratchMode) {
  // / Set variables.
  global $EnablePerConversionLimits, $EnableMemoryProtection;
  $ScratchLauncher = (string)$sandboxLauncher;
  $ScratchFlags = ' --tmpfs';
  $ScratchMegabytes = 0;
  $limitIsValid = FALSE;
  $cpuPercentage = $memoryMegabytes = $scratchBytes = $accountId = 0;
  $scopeMode = $scopeBinary = $scopeEnvironment = '';
  if ($EnablePerConversionLimits or sandboxProfileAsks($sandboxProfile, 'AddressSpaceLimit')) list ($limitIsValid, $cpuPercentage, $memoryMegabytes) = resolveConversionLimit($sandboxProfile, TRUE);
  if ($limitIsValid) {
    $ScratchMegabytes = (int)$memoryMegabytes;
    $scratchBytes = $ScratchMegabytes * 1048576;
    if ($scratchMode === 'size') $ScratchFlags = ' --size '.$scratchBytes.' --tmpfs';
    else {
      if ($scratchMode === 'mount') {
        $ScratchLauncher = sandboxMountLauncher($sandboxLauncher, $scratchBytes);
        // / The tool keeps the account it has in a sandbox built without the outer namespace. PHP may have no posix functions, & the
        // / group is only a number shown to the tool, so the account's own number stands in for it there.
        list ($accountId) = identifyRunningAccount();
        // / A launcher that makes the user namespace itself runs its tool as the Engine's own account, which sandboxIdentityFlags() names.
        if (!sandboxProfileAsks($sandboxProfile, 'MapToRoot') && strpos((string)$sandboxLauncher, ' --unshare-user') === FALSE) $ScratchLauncher = $ScratchLauncher.' --uid '.(int)$accountId.' --gid '.(function_exists('posix_getegid') ? (int)posix_getegid() : (int)$accountId);
        $ScratchFlags = ' --bind /dev/shm'; }
      else if ($EnablePerConversionLimits) {
        list ($scopeMode, $scopeBinary, $scopeEnvironment) = verifySystemdRun();
        if ($scopeMode === 'none') warningEntry('A sandbox\'s scratch folders could not be held to the '.(int)$memoryMegabytes.'M its conversion is allowed, because this bubblewrap cannot give a tmpfs a size, no mount could be made around the sandbox & no resource scope can be made. Bubblewrap 0.7.0 or later can.'); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $limitIsValid, $cpuPercentage, $memoryMegabytes, $scratchBytes, $accountId, $scopeMode, $scopeBinary, $scopeEnvironment, $sandboxLauncher, $sandboxProfile, $scratchMode);
  return array($ScratchLauncher, $ScratchFlags, $ScratchMegabytes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a sandbox's own root & /dev read only, before the folders it was handed are bound, from v5.1.7.
// / Accepts the paths inside the namespace those folders are bound at. Returns the flags, beginning with a space.
// / The root bubblewrap builds & the /dev --dev makes are memory, & a tool needs to write in neither. Every place a tool writes
// / is a mount of its own, & sandboxScratchFlags() holds what each of those may take.
// / A mount point cannot be made in a folder that is read only, so the ones the handed folders are bound at are made first.
// / Every mount point is made before the folder an upload is in is bound, & that folder is still bound last.
// / A pipeline that builds its own sandbox, as Scad's does, asks this for its own.
function sandboxSealFlags($mountPoints) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SealFlags = '';
  $mountPoint = '';
  foreach ((array)$mountPoints as $mountPoint) $SealFlags = $SealFlags.' --dir '.escapeshellarg((string)$mountPoint);
  $SealFlags = $SealFlags.' --remount-ro /dev --remount-ro /';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $mountPoint, $mountPoints);
  return $SealFlags; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to assemble the bwrap flags one sandbox profile asks for.
// / Accepts the profile name, &, from v5.1.7, the flags that make a scratch folder & the figure it is held to in megabytes, as
// / sandboxScratchFlags() answers them, in that order. Returns the flags as a string, which may be empty.
// / Nothing here knows what any profile is for. It reads the record the application
// / declared & turns each field into the flag that expresses it.
// / A profile this application does not declare produces no extra flags at all, which
// / leaves the base sandbox in force rather than loosening anything.
function sandboxProfileFlags($sandboxProfile, $scratchFlags = ' --tmpfs', $scratchMegabytes = 0) {
  // / Set variables.
  // / The profile array is supplied by the application, for the reason given above.
  // / An application that supplies nothing gets the base sandbox & no extra flags, which
  // / is the tightest outcome rather than the loosest.
  global $EngineSandboxProfiles, $EnableMemoryProtection;
  $ProfileFlags = '';
  $cleanProfile = strtolower(trim((string)$sandboxProfile));
  $sandboxProfiles = (isset($EngineSandboxProfiles) && is_array($EngineSandboxProfiles)) ? $EngineSandboxProfiles : array();
  $profileRecord = array();
  $profilePath = $profileName = $profileValue = '';
  if (isset($sandboxProfiles[$cleanProfile])) {
    $profileRecord = $sandboxProfiles[$cleanProfile];
    // / A read only bind uses the try form, so a tool installed without its data does not
    // / take the whole sandbox down with it.
    if (isset($profileRecord['ReadOnlyPaths'])) {
      foreach ((array)$profileRecord['ReadOnlyPaths'] as $profilePath) $ProfileFlags = $ProfileFlags.' --ro-bind-try '.escapeshellarg($profilePath).' '.escapeshellarg($profilePath); }
    // / Mapping to root happens before any tmpfs is created, so a directory this profile
    // / asks for is owned by the namespace root rather than by the calling account.
    if (isset($profileRecord['MapToRoot']) && $profileRecord['MapToRoot']) $ProfileFlags = $ProfileFlags.' --uid 0 --gid 0';
    // / A tmpfs the profile asks for is held as every other scratch folder is, from v5.1.7.
    if (isset($profileRecord['Tmpfs'])) {
      foreach ((array)$profileRecord['Tmpfs'] as $profilePath) $ProfileFlags = $ProfileFlags.$scratchFlags.' '.escapeshellarg($profilePath); }
    // / An environment variable is set with --setenv & is never prefixed onto the command.
    // / bwrap execs without a shell, so a NAME=value prefix is read as a program to run.
    if (isset($profileRecord['Environment'])) {
      foreach ((array)$profileRecord['Environment'] as $profileName => $profileValue) $ProfileFlags = $ProfileFlags.' --setenv '.escapeshellarg($profileName).' '.escapeshellarg((string)$profileValue); }
    // / A tool that can hold itself to an amount of memory is told its share of the figure, from v5.1.7, so it stops itself there & says so
    // / in its exit status, which one that met a full scratch folder may not. Each share is a whole percentage, given in mebibytes.
    if ((int)$scratchMegabytes > 0 && isset($profileRecord['MemoryVariables'])) {
      foreach ((array)$profileRecord['MemoryVariables'] as $profileName => $profileValue) $ProfileFlags = $ProfileFlags.' --setenv '.escapeshellarg($profileName).' '.max(1, (int)floor((int)$scratchMegabytes * min(100, max(0, (int)$profileValue)) / 100)).'MiB'; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanProfile, $sandboxProfiles, $profileRecord, $profilePath, $profileName, $profileValue, $sandboxProfile, $scratchFlags, $scratchMegabytes);
  return $ProfileFlags; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a sandbox profile turns one of its settings on, from v5.0.0.
// / Accepts the profile name & the setting's name, in that order. Returns TRUE where the profile gives that setting a true value.
// / A setting is read as sandboxProfileFlags() reads MapToRoot, so both answer alike. A profile this application does not declare
// / turns nothing on, which leaves the base sandbox & the host's limits as they are.
function sandboxProfileAsks($sandboxProfile, $settingName) {
  // / Set variables.
  // / The profile array is supplied by the application, for the reason given above.
  global $EngineSandboxProfiles, $EnableMemoryProtection;
  $ProfileAsks = FALSE;
  $cleanProfile = strtolower(trim((string)$sandboxProfile));
  $cleanSetting = (string)$settingName;
  $ProfileAsks = (isset($EngineSandboxProfiles) && is_array($EngineSandboxProfiles) && isset($EngineSandboxProfiles[$cleanProfile][$cleanSetting]) && (bool)$EngineSandboxProfiles[$cleanProfile][$cleanSetting]);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanProfile, $cleanSetting, $sandboxProfile, $settingName);
  return $ProfileAsks; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to wrap a command in its time limit & its resource ceilings.
// / Accepts the command to wrap & the sandbox profile about to run, in that order.
// / Returns the wrapped command, or the command unchanged where nothing applies or nothing can be applied.
// / Everything wraps the SANDBOX, not the tool inside it, so each limit covers bubblewrap
// / & every process it goes on to create.
// / The time limit is applied to every command, from v5.0.0, whatever --Enable Per Conversion Limits-- says, because a converter
// / that never finishes holds its worker for ever. resolveConversionRuntime() decides it, & timeout enforces it from outside
// / everything else, so the scope, the niceness & the ceilings are stopped with the sandbox.
// / timeout sends TERM & never KILL. Bubblewrap ends on TERM, & the sandbox ends with it. A command it stops exits 124, which
// / pipelineCommandWasStopped() does not count, so it is not attempted again, because it would run out of time again. A command KILL
// / ends exits 137, which is attempted again, so KILL would have made one hang into as many hangs as attempts are allowed.
// / The process a shell reports for the command is timeout. One that supervises it, as waitForStream() does, may kill it, because
// / bubblewrap dies with its parent & takes everything in the sandbox with it. systemd-run, nice & prlimit each become the command
// / they run, so bubblewrap's parent is timeout whichever of them is used. env does too, & hands a user scope the variables its
// / manager is found by, because timeout runs the word after its figure as a program. An assignment there names no program, so
// / every command a user scope held failed with 127 until v5.0.0 put env in front of them.
// / CPUQuota is a percentage of ONE processor. 200% is two whole cores.
// / MemoryMax is a hard ceiling. A conversion that reaches it is killed by the kernel &
// / will report a conversion failure rather than a memory error, which is why the
// / configured ceilings should be generous.
// / With no scope mechanism the command is deprioritized, which needs no permission at all & still keeps a conversion from starving
// / the web server under contention. From v5.0.0 its memory is held as well, to the same figure, as a data limit on each process, set
// / by prlimit, which needs no permission either. A data limit counts the memory a process has allocated to write to, & not address
// / space it has only reserved, so a tool that reserves far more than it uses still runs under one, as it would not under an address
// / space limit. A tool that reaches it is refused the memory it asked for & fails at once. Each process has the whole figure, where
// / a scope holds them all to it together. What a tool writes in its sandbox's scratch folders is no process's data, & is held to the
// / same figure by sandboxScratchFlags(), from v5.1.7.
// / This never refuses. A ceiling or a time limit that cannot be applied is warned of, & the conversion runs without it.
// / A profile setting AddressSpaceLimit is given an address space ceiling as well, from v5.0.0, of the memory its type is allowed.
// / prlimit sets it on the command it runs, & every process beneath that inherits it, so the ceiling holds per process where no
// / scope can be made, & with per conversion limits turned off, because the profile asked for it & the host did not.
// / It goes nearest the command, inside any scope, so the scope's own processes are never limited by it. The data limit goes with it.
// / A tool that reserves far more address space than it uses would be stopped by it, so only a profile that has been measured asks.
// / A tool that reaches it is refused the memory it asked for & fails at once, where the scope's ceiling kills only once memory is used.
function limitCommand($command, $sandboxProfile) {
  // / Set variables.
  global $EnablePerConversionLimits, $Verbose, $EnableMemoryProtection;
  $LimitedCommand = (string)$command;
  $scopeMode = $scopeBinary = $scopeEnvironment = $scopePrefix = $prlimitBinary = $prlimitFlags = $memoryNote = $timeoutBinary = '';
  $limitIsValid = $addressSpaceIsAsked = $dataLimitIsWanted = $runtimeIsLimited = FALSE;
  $cpuPercentage = $memoryMegabytes = $nicePriority = $runtimeSeconds = 0;
  $addressSpaceIsAsked = sandboxProfileAsks($sandboxProfile, 'AddressSpaceLimit');
  if ($EnablePerConversionLimits or $addressSpaceIsAsked) {
    list ($limitIsValid, $cpuPercentage, $memoryMegabytes) = resolveConversionLimit($sandboxProfile);
    if (!$limitIsValid) warningEntry('No usable per conversion limit could be resolved. This conversion runs unlimited.');
    else {
      if ($EnablePerConversionLimits) list ($scopeMode, $scopeBinary, $scopeEnvironment) = verifySystemdRun();
      else $scopeMode = 'off';
      // / The memory a scope would hold is held per process where no scope can be made.
      $dataLimitIsWanted = ($scopeMode === 'none');
      // / Both ceilings are numbers of bytes, & prlimit is found as every other tool the Engine runs is found.
      if ($addressSpaceIsAsked or $dataLimitIsWanted) {
        $prlimitBinary = locateDependency('prlimit');
        if ($prlimitBinary === '' && $addressSpaceIsAsked) warningEntry('The '.strtolower(trim((string)$sandboxProfile)).' sandbox profile asks for an address space limit & prlimit is not installed, so its conversion runs without one. util-linux provides prlimit.');
        else if ($prlimitBinary === '') warningEntry('No resource scope can be made & prlimit is not installed, so this conversion runs with no memory ceiling. util-linux provides prlimit.');
        else {
          if ($addressSpaceIsAsked) $prlimitFlags = ' --as='.((int)$memoryMegabytes * 1048576);
          if ($dataLimitIsWanted) $prlimitFlags = $prlimitFlags.' --data='.((int)$memoryMegabytes * 1048576);
          $LimitedCommand = escapeshellarg($prlimitBinary).$prlimitFlags.' -- '.$LimitedCommand;
          $memoryNote = ($addressSpaceIsAsked ? ', address space '.(int)$memoryMegabytes.'M per process' : '').($dataLimitIsWanted ? ', data '.(int)$memoryMegabytes.'M per process' : ''); } }
      // / --quiet keeps the unit name off stderr, which several callers capture as output.
      // / --collect releases the unit when it exits, so a failed conversion leaves nothing.
      // / Swap is pinned to zero so a memory ceiling cannot be evaded by swapping.
      if ($scopeMode === 'user' or $scopeMode === 'system') {
        // / The variables a user manager is found by go to env, never in front of systemd-run, because timeout comes first.
        $scopePrefix = ($scopeEnvironment === '' ? '' : 'env '.$scopeEnvironment).escapeshellarg($scopeBinary)
          .($scopeMode === 'user' ? ' --user' : '')
          .' --scope --quiet --collect'
          .' -p CPUQuota='.(int)$cpuPercentage.'%'
          .' -p MemoryMax='.(int)$memoryMegabytes.'M'
          .' -p MemorySwapMax=0'
          .' -- ';
        $LimitedCommand = $scopePrefix.$LimitedCommand; }
      else if ($scopeMode === 'none') {
        // / No cgroup is available, so the processor share cannot be enforced. The conversion is
        // / deprioritized instead, which is weaker but needs nothing from the operator.
        // / A smaller processor share becomes a larger niceness.
        $nicePriority = (int)round(19 - (($cpuPercentage / 100) * 19));
        if ($nicePriority < 0) $nicePriority = 0;
        if ($nicePriority > 19) $nicePriority = 19;
        $LimitedCommand = 'nice -n '.$nicePriority.' '.$LimitedCommand; }
      if ($Verbose) logEntry('Conversion Scope: '.$scopeMode.', CPU '.$cpuPercentage.'%, Memory '.$memoryMegabytes.'M'.($scopeMode === 'none' ? ', the processor share enforced as niceness '.$nicePriority : '').$memoryNote.'.'); } }
  // / The time limit goes outside everything else, whatever else applies. The command is about to run, so the listener is asked for as long, from HRConvert2 v4.5.1.
  list ($runtimeIsLimited, $runtimeSeconds) = resolveConversionRuntime($sandboxProfile);
  list ($runtimeIsLimited, $runtimeSeconds) = budgetCommandRuntime($runtimeIsLimited, $runtimeSeconds);
  if ($runtimeIsLimited) {
    $timeoutBinary = locateDependency('timeout');
    if ($timeoutBinary === '') warningEntry('timeout is not installed, so this conversion runs with no time limit. coreutils provides timeout.');
    else $LimitedCommand = escapeshellarg($timeoutBinary).' '.(int)$runtimeSeconds.' '.$LimitedCommand; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $scopeMode, $scopeBinary, $scopeEnvironment, $scopePrefix, $prlimitBinary, $prlimitFlags, $memoryNote, $timeoutBinary, $limitIsValid, $addressSpaceIsAsked, $dataLimitIsWanted, $runtimeIsLimited, $cpuPercentage, $memoryMegabytes, $nicePriority, $runtimeSeconds, $command, $sandboxProfile);
  return $LimitedCommand; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to ask the operator a question, through whatever the application provides.
// / Accepts the question. Returns their answer, or an empty string when nobody can be asked.
// /
// / A command line reads a line from the terminal, & a web request has no operator & must not block waiting for one.
// / The Engine asks on the terminal itself, so an application names nothing for that. It is the Engine's because
// / Setup Core & Dependency Core both prompt, & a helper two components need belongs to neither of them. It lived in
// / HRConvert2 until v4.2.4, & before that in Setup Core, where Dependency Core calling it fataled every dependency install.
// / An application that reaches its operator some other way names a function in $EngineOperatorPrompt, & this calls that instead.
// / An empty answer is a refusal, & every caller must treat it as one.
// / A question nobody could be asked has not been answered yes, so the destructive branch waiting on a yes does not run.
function promptOperator($operatorQuestion) {
  // / Set variables.
  global $EngineOperatorPrompt, $RunningFromCLI, $EnableMemoryProtection;
  $OperatorAnswer = '';
  $promptFunction = '';
  $inputHandle = FALSE;
  $promptFunction = (isset($EngineOperatorPrompt) && is_string($EngineOperatorPrompt)) ? trim($EngineOperatorPrompt) : '';
  if ($promptFunction !== '' && function_exists($promptFunction)) $OperatorAnswer = (string)$promptFunction($operatorQuestion);
  else if ($promptFunction !== '') warningEntry('An operator prompt named '.$promptFunction.' was declared & does not exist. Every question will be refused.');
  // / The Engine's own prompt, on the terminal. A web request is never asked anything.
  else if (isset($RunningFromCLI) && $RunningFromCLI) {
    print($operatorQuestion);
    $inputHandle = @fopen('php://stdin', 'r');
    if ($inputHandle !== FALSE) {
      $OperatorAnswer = trim((string)fgets($inputHandle));
      @fclose($inputHandle); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $promptFunction, $inputHandle, $operatorQuestion);
  return $OperatorAnswer; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to repair the installation as root, which is what -fp runs.
// / Accepts no arguments & must be run as root.
// / Returns a success boolean & the number of paths corrected, in that order.
// / Success means root may run the tree & the application's repair finished, &, from v5.1.0, that the install secret & a
// / data key the installation needs are settled, so -fp exits 1 where either is not.
// / -fp, --setup & an Environment Manager pass whose repair is permitted & due all run this, so there is one definition of a repair.
// / Everything here is the Engine's: the managed locations, the install secret, root's trust in the tree, the build environment,
// / the bootstrap script, the hosted location, the PHP & Apache configuration, the sandbox kernel & profile, the protection
// / file, the per conversion limits, the listener's & the Environment Manager's units, & the environment verified afterwards.
// / The application adds two things through its contract, & nothing else.
// /   $EnginePolicyChecks    The policies it keeps on the host beside the sandbox profile, each checked & repaired with the rest.
// /   $EngineRepairProvider  Optional. A repair of anything else it keeps, run before the environment is verified.
// / It was the application's fixManagedPermissions until v4.2.4, & every application would otherwise have written its own copy.
function repairInstallation() {
  // / Set variables.
  global $ApacheUser, $InstalledConfigFile, $RunningInContainer, $Lol, $RunningAsRoot, $EnablePerConversionLimits, $RequiredSetupCoreVersion, $EnableMemoryProtection, $DirSep, $DeleteBuildEnvironment, $DeleteDevelopmentDocumentation, $InstLoc, $EngineRepairIsUnattended, $EnvironmentManagerMayRewriteConfigs, $HostedLoc, $ApplicationLoc, $ConvertTemp, $SecretFile, $SecretKey, $SecretLoc, $EnginePolicyChecks, $EngineRepairProvider;
  $buildEnvCleaned = $buildEnvDeleted = $devDocsDeleted = $codeIsTrustedNow = $repairIsUnattended = $configsMayChange = $scriptIsValid = $secretIsReady = $secretIsPlaced = $dataKeyIsReady = $dataKeyIsNeeded = FALSE;
  $dataKeyIsJudged = TRUE;
  $placedSecretKey = '';
  $codeTrustNotice = $scriptStatus = $scriptDisplayStatus = $scriptDetail = $hostedStatus = $hostedDetail = '';
  $hostedWritten = $hostedRemoved = 0;
  // / The policy sweep collapses to a count & names only what is not in place.
  $policyLines = $policyChecks = $policyRecord = array();
  $policyName = $policyLine = $policyFunction = $repairFunction = '';
  $policiesOk = $policiesTotal = $applicationCorrected = 0;
  $applicationRepaired = TRUE;
  $PermissionsWereFixed = $limitsWereEnabled = $policyIsValid = $setupIsAvailable = $environmentIsReady = FALSE;
  $exposureStatus = '';
  $setupVersion = '';
  $environmentFindings = $kernelFindings = array();
  $kernelIsReady = $phpConfigIsValid = $apacheConfigIsValid = FALSE;
  $phpConfigsWritten = $apacheConfigsWritten = 0;
  $PathsCorrected = $limitSteps = 0;
  $applicationTimersAreCurrent = TRUE;
  $applicationTimerStatuses = array();
  $policyStatus = '';
  $pathCorrectionRan = $provisioningReady = FALSE;
  $pathsRefused = $sessionsMoved = 0;
  if (!$RunningAsRoot) errorEntry('Permissions can only be corrected while running as root!', 31008, FALSE);
  else {
    // / An unattended repair is the Environment Manager's, & nobody is watching it.
    // / The Engine says so through $EngineRepairIsUnattended.
    // / Such a repair starts & enables no service, because an administrator who stopped one has a reason.
    // / It rewrites the host configuration files this application owns only when --Environment Manager May Rewrite Configs-- allows.
    // / Those are the PHP drop in, the Apache configuration, the sandbox kernel settings & the three policies.
    // / Everything else is exactly what -fp does, so there is still one definition of a repair.
    $repairIsUnattended = (isset($EngineRepairIsUnattended) && $EngineRepairIsUnattended === TRUE);
    $configsMayChange = (!$repairIsUnattended or (isset($EnvironmentManagerMayRewriteConfigs) && $EnvironmentManagerMayRewriteConfigs === TRUE));
    if ($repairIsUnattended) print($Lol.'Unattended repair. No service is started or enabled.'.($configsMayChange ? '' : ' Host configuration files are checked & left as they are.').$Lol);
    // / Setup Core is loaded before anything asks it for something.
    list ($setupIsAvailable, $setupVersion) = verifyCoreComponent('Setup Core', 'Engine'.$DirSep.'Cores'.$DirSep.'setupCore.php', 'SetupCoreVersion', $RequiredSetupCoreVersion);
    // / Which locations this application keeps & what each one is are in its contract, as
    // / $EngineManagedLocations. What a role means for an owner & a mode is Setup Core's.
    // / The install secret is not one of them. Root's boot has already read it & rewritten it
    // / without following anything, before this function was ever called. The folder it is kept
    // / in, Secrets, is one, & the secret is copied into it below once the folder has its role.
    print($Lol.'Managed locations'.$Lol);
    // / Create the data root's folders & move an older layout's sessions into Sessions before
    // / the roles are applied, so -fp after an upgrade reaches the same shape as a fresh install
    // / & keeps every open session. This is the one creating & migrating step; correctManagedLocations
    // / only corrects what exists. It is skipped in silence when Setup Core is unavailable, which
    // / the location pass reports on its own line below.
    if ($setupIsAvailable && function_exists('provisionAndMigrateDataRoot')) list ($provisioningReady, $sessionsMoved) = provisionAndMigrateDataRoot($ApacheUser);
    if ($setupIsAvailable && function_exists('correctManagedLocations')) list ($pathCorrectionRan, $PathsCorrected, $pathsRefused) = correctManagedLocations($ApacheUser);
    // / correctManagedLocations names its own reason when it runs & refuses, so only the case
    // / where it never ran is reported here.
    if (!$setupIsAvailable or !function_exists('correctManagedLocations')) warningEntry('Setup Core is unavailable, so no managed location could be corrected.');
    print('  '.$PathsCorrected.' location(s) corrected'.($pathsRefused > 0 ? ', '.$pathsRefused.' refused or incomplete. See the lines above.' : '.').$Lol);
    // / The install secret is copied into Secrets with its key, now that the folder has its role.
    // / Root's boot read it where an older release kept it, before this command made the folder, so an upgrade finishes in this one run.
    // / The copy at the top is kept with the same key, & a copy that is already right is left as it is.
    // / The kernel settles it, as it settled it at boot, in settleInstallSecretAsRoot.
    // / $SecretKey is the documented exception to convention 3, & is assigned here because the key root holds must be the one on disk.
    if ($setupIsAvailable) {
      list ($secretIsReady, $placedSecretKey) = settleInstallSecretAsRoot(FALSE);
      if ($secretIsReady) $SecretKey = $placedSecretKey;
      // / The secret is settled once it is a file in Secrets, from v5.1.0. One read only from where an older release kept it,
      // / because something else holds its name in Secrets, leaves the repair unfinished.
      $secretIsPlaced = ($secretIsReady && is_file($SecretFile));
      if ($secretIsPlaced) print('  Install secret in '.$SecretLoc.'. Group '.$ApacheUser.' may read it.'.$Lol);
      else print('  Install secret NOT in '.$SecretLoc.' yet. See the lines above & root\'s log.'.$Lol); }
    // / The data key the Encryption Core encrypts with is settled beside it, from v5.1.0, once Secrets has its role.
    // / It is never the install secret, so a rotation or a replaced secret leaves every encrypted file readable.
    if ($setupIsAvailable && encryptionIsOffered()) list ($dataKeyIsReady, $dataKeyIsJudged) = settleDataKeyForRepair();
    if (!$dataKeyIsJudged) $dataKeyIsReady = FALSE;
    // / The data key is needed wherever it could be used, from v5.1.0, which is wherever sodium is here or a library encrypts.
    $dataKeyIsNeeded = ($setupIsAvailable && encryptionIsOffered() && ((function_exists('encryptionIsAvailable') && encryptionIsAvailable()) or libraryNeedsDataKey()));
    // / Whether root may run the installation now, read exactly as every command run as root reads it before anything is loaded.
    // / A tree that still fails is named here, once.
    // / -fp gives every name root's owner & mode, & leaves a link or a file with more than one name where it is, so what fails now is something to remove.
    list ($codeIsTrustedNow, $codeTrustNotice) = treeIsTrustedByRoot($InstLoc, array($InstLoc.$DirSep.'DATA'));
    if ($codeIsTrustedNow) print('  Installation is root\'s. Root may run it.'.$Lol);
    else {
      warningEntry('-fp did not leave the installation one root may run. '.$codeTrustNotice.' -fp leaves links, files with more than one name & other filesystems as they are. Remove or put right what is named & run -fp again.');
      print('  Root may NOT run the installation yet. '.$codeTrustNotice.$Lol.'  -fp leaves links, hard links & other filesystems as they are.'.$Lol.'  Remove or correct what is named & run -fp again.'.$Lol); }
    // / The build environment & the development documentation go here, when config.php asks for them to go.
    // / Only root can remove them, because the code is root's, & straight after the code was given to root is the moment.
    // / A release that is not installed is left whole, from HRConvert2 v4.5.1, because the settings it runs with are the installation's.
    // / The installed copy's own -fp, which the run ends with, removes them there.
    if (($DeleteBuildEnvironment or $DeleteDevelopmentDocumentation) && (string)$InstalledConfigFile === '') {
      print($Lol.'Build environment'.$Lol);
      // / The cleanup is Setup Core's, loaded at the top of this function.
      if ($setupIsAvailable && function_exists('cleanBuildEnvironment')) list ($buildEnvCleaned, $buildEnvDeleted, $devDocsDeleted) = cleanBuildEnvironment();
      else warningEntry('Setup Core is unavailable, so the build environment was not cleaned.');
      if (!$buildEnvCleaned) errorEntry('Could not clean the build environment!', 26, FALSE);
      if ($DeleteBuildEnvironment) print('  '.str_pad('Build & Dockerfile', 28).($buildEnvDeleted ? 'NOT PRESENT' : 'FAILED, see the log').$Lol);
      if ($DeleteDevelopmentDocumentation) print('  '.str_pad('README.md & CHANGELOG.txt', 28).($devDocsDeleted ? 'NOT PRESENT' : 'FAILED, see the log').$Lol); }
    // / The bootstrap script, which the Engine pins exactly.
    // / One from another release is disabled where it stands, & one that matches again is enabled.
    // / It lives inside the installation, so this waits until root may run the installation.
    // / It is not host configuration, so an unattended repair does it too.
    print($Lol.'Bootstrap script'.$Lol);
    if (!$codeIsTrustedNow) print('  Skipped     Root may not change the installation yet. See the lines above.'.$Lol);
    else {
      list ($scriptIsValid, $scriptStatus) = repairBootstrapScript();
      list ($scriptDisplayStatus, $scriptDetail) = describeBootstrapStatus($scriptStatus);
      print('  '.str_pad($scriptDisplayStatus, 12).$scriptDetail.$Lol); }
    // / The hosted location is what the web server serves. Once the application runs from its
    // / folder in the data location, the loader, the protection page & the static files there are
    // / put in step, & every copy of the application left there is removed. A tree that is not
    // / installed yet is installed as this command ends, & the installed copy does this then. It
    // / is this application's own files rather than host configuration, so an unattended repair
    // / does it too, as it keeps the DATA protection file.
    print($Lol.'Hosted location'.$Lol);
    if (!$codeIsTrustedNow) print('  Skipped     Root may not change the installation yet. See the lines above.'.$Lol);
    else if (!function_exists('publishHostedLocation')) print('  Skipped     The Setup Core is unavailable.'.$Lol);
    else if ((string)@realpath($InstLoc) !== (string)@realpath($ApplicationLoc)) print('  '.str_pad('Not yet', 12).'Installed into '.$ApplicationLoc.' as -fp ends.'.$Lol);
    else {
      list ($hostedStatus, $hostedDetail, $hostedWritten, $hostedRemoved) = publishHostedLocation($HostedLoc, $InstLoc, TRUE);
      print('  '.str_pad(($hostedStatus === 'repaired' ? 'Published' : $hostedStatus), 12).$hostedDetail.$Lol);
      // / DATA is the one name in the hosted location the web server account owns. A hosted location
      // / made just now has none, & every role was given before it existed, so DATA is made & given
      // / its role here, before anything else writes into it as root.
      if (!is_dir($ConvertTemp) && is_dir($HostedLoc) && function_exists('applyWebRole') && createHeldFolder($ConvertTemp) && applyWebRole($ConvertTemp, $ApacheUser)) print('  '.str_pad('Created', 12).$ConvertTemp.', owned by '.$ApacheUser.'.'.$Lol); }
    // / Install or repair every policy file while we are still root. A conversion pipeline
    // / reports a broken policy on every request & can never fix one, because rewriting a
    // / system policy from a web request is not something this application should ever do.
    print($Lol.'PHP configuration'.$Lol);
    list ($phpConfigIsValid, $phpConfigsWritten) = verifyPhpConfiguration($configsMayChange);
    // / The DATA rules belong in server configuration rather than in a .htaccess, so they
    // / are written, tested & activated here. The .htaccess further down stays as the
    // / fallback for an installation this cannot configure.
    print($Lol.'Apache configuration'.$Lol);
    // / The configuration is Setup Core's, loaded at the top of this function.
    if ($setupIsAvailable && function_exists('verifyApacheConfiguration')) list ($apacheConfigIsValid, $apacheConfigsWritten) = verifyApacheConfiguration($configsMayChange);
    else print('  Skipped     The Setup Core is unavailable.'.$Lol);
    print($Lol.'Sandbox kernel'.$Lol);
    list ($kernelIsReady, $kernelFindings) = verifySandboxKernel($configsMayChange);
    showEnvironmentFindings($kernelFindings, FALSE);
    // / Policy files, as a count when every one is in place & a named line when one is not.
    // / Half of these status words read like a fault & are not one, so a line that does appear carries the explanation with it.
    // / A policy this run changed on the host is named too, including one an earlier release wrote & this one put back.
    // / The operator is owed that whether or not a terminal shows the warning that says it.
    // / The sandbox profile is the Engine's, & every other policy is one the application names in $EnginePolicyChecks, checked by the function it names.
    $policyChecks = array('Sandbox AppArmor' => '');
    if (isset($EnginePolicyChecks) && is_array($EnginePolicyChecks)) foreach ($EnginePolicyChecks as $policyName => $policyRecord) $policyChecks[$policyName] = (is_array($policyRecord) && isset($policyRecord['Check'])) ? trim((string)$policyRecord['Check']) : '';
    foreach ($policyChecks as $policyName => $policyFunction) {
      $policiesTotal++;
      $policyIsValid = FALSE;
      $policyStatus = 'unchecked';
      if ($policyName === 'Sandbox AppArmor') list ($policyIsValid, $policyStatus) = verifySandboxPolicy($configsMayChange);
      else if ($policyFunction !== '' && function_exists($policyFunction)) list ($policyIsValid, $policyStatus) = $policyFunction($configsMayChange);
      else warningEntry('The policy check named '.($policyFunction === '' ? 'for '.$policyName : $policyFunction).' was declared & does not exist, so the '.$policyName.' policy was not checked.');
      if ($policyIsValid) $policiesOk++;
      if (!$policyIsValid or in_array($policyStatus, array('installed', 'repaired', 'retired', 'kept'), TRUE)) array_push($policyLines, '  '.str_pad($policyName, 22).str_pad(policyDisplayStatus($policyStatus), 14).describePolicyStatus($policyName, $policyStatus)); }
    print($Lol.'Policy files     '.$policiesOk.' of '.$policiesTotal.' OK'.$Lol);
    foreach ($policyLines as $policyLine) print($policyLine.$Lol);
    // / The DATA tree protection file.
    // / It is the only policy this application maintains that governs its own web root rather than a converter.
    // / It is also the only one whose installation proves nothing on its own, so it is verified separately below.
    // / The protection file is the Engine's, as policyDisplayStatus & describePolicyStatus are.
    if (function_exists('verifyDataProtectionPolicy')) {
      list ($policyIsValid, $policyStatus) = verifyDataProtectionPolicy(TRUE);
      print('  '.str_pad('DATA Directory', 22).str_pad(policyDisplayStatus($policyStatus), 14).describePolicyStatus('DATA Directory', $policyStatus).$Lol); }
    // / Give the web server user its own systemd manager while we are still root.
    // / This is the only moment the application legitimately holds the privilege needed,
    // / & it is what lets an unprivileged account set a resource ceiling later.
    // / An unattended repair skips this, because lingering starts the web server account's own
    // / service manager, & an administrator who stopped it has a reason.
    if ($EnablePerConversionLimits) {
      print($Lol.'Per conversion resource limits'.$Lol);
      // / Setup Core owns the limits work now. It was loaded at the top of this function.
      if ($repairIsUnattended) print('  Skipped     An unattended repair starts nothing. Run -fp to set these up.'.$Lol);
      else if (!$setupIsAvailable) print('  Skipped     The Setup Core component is unavailable.'.$Lol);
      else list ($limitsWereEnabled, $limitSteps) = enableConversionLimits();
      if (!$limitsWereEnabled && !$repairIsUnattended) warningEntry('Per conversion resource limits could not be fully enabled. '.$limitSteps.' step(s) completed.'); }
    // / The listener service unit, generated from this configuration. Setup Core owns it,
    // / so it is loaded on demand. An installation without that component simply skips it.
    // / An unattended repair writes the unit & neither enables nor starts it, so a listener an
    // / administrator stopped or disabled stays that way & is reported rather than restarted.
    print($Lol.'Listener service'.$Lol);
    if (!$setupIsAvailable) print('  Skipped     The Setup Core component is unavailable.'.$Lol);
    else installListenerService(!$repairIsUnattended, !$repairIsUnattended);
    // / The Environment Manager's units are written by --setup --install-complete, which may run from
    // / a copy it then installs, so they are written again wherever they are installed & name the
    // / installed copy, as the listener's does. Nothing enables or starts them here.
    if ($setupIsAvailable && function_exists('refreshEnvironmentTimer')) refreshEnvironmentTimer();
    // / The timers an application asks for are written again in the same way, from v4.3.1, wherever they are installed,
    // / so each names the installed copy & holds the calendar config.php now asks for. Nothing enables or starts one here.
    // / One that could not be written has been logged & printed by the Setup Core, & a repair is not failed for it,
    // / as it is not failed for the listener's unit.
    if ($setupIsAvailable && function_exists('installApplicationTimers')) list ($applicationTimersAreCurrent, $applicationTimerStatuses) = installApplicationTimers(FALSE);
    // / Whatever else the application keeps is its own to repair, through the provider it names, before the environment is verified.
    // / An application that names none has nothing more to repair.
    $repairFunction = (isset($EngineRepairProvider) && is_string($EngineRepairProvider)) ? trim($EngineRepairProvider) : '';
    if ($repairFunction !== '' && function_exists($repairFunction)) {
      print($Lol.'Application repair'.$Lol);
      list ($applicationRepaired, $applicationCorrected) = $repairFunction();
      $PathsCorrected = $PathsCorrected + (int)$applicationCorrected;
      if (!$applicationRepaired) warningEntry('The application\'s own repair, '.$repairFunction.', did not complete.'); }
    else if ($repairFunction !== '') {
      $applicationRepaired = FALSE;
      warningEntry('A repair provider named '.$repairFunction.' was declared & does not exist.'); }
    // / Prove the repairs worked. Writing an AppArmor profile & never re-testing the
    // / sandbox is how an operator ends up with a green permissions run & a server that
    // / refuses every conversion.
    print($Lol.'Verifying the operating environment.'.$Lol);
    list ($environmentIsReady, $environmentFindings) = validateOperatingEnvironment();
    showEnvironmentFindings($environmentFindings, TRUE);
    // / Nothing -fp does inside a container lets one be built there, so only a server is told what its AppArmor profile may still need.
    if (!$environmentIsReady) print($Lol.'The sandbox is still unavailable. '.describeSandboxFix().($RunningInContainer ? '' : $Lol.'A new AppArmor profile may need an AppArmor reload or a reboot.').$Lol);
    // / Writing the protection file above proved nothing, & the check that proves it is
    // / part of the environment report printed directly above this.
    // / A .htaccess is read only where AllowOverride is enabled, & where it is not, Apache
    // / ignores it in complete silence, so the tree is asked over HTTP with a canary rather
    // / than believed. The status is read back here only to decide whether an operator needs
    // / the longer explanation, which does not belong in a one line finding.
    $exposureStatus = environmentFindingStatus($environmentFindings, 'DATA exposure');
    if ($exposureStatus === 'BROKEN') {
      print($Lol.'  THE DATA DIRECTORY IS RETURNING A SERVER ERROR.'.$Lol);
      print('  Downloads & share links are down. This is an outage, not exposure.'.$Lol);
      print('  Likely cause: a directive in DATA/.htaccess that AllowOverride does not permit.'.$Lol);
      print('  The web server error log names the line. Removing DATA/.htaccess restores'.$Lol);
      print('  service. Put the rules in the server configuration instead.'.$Lol); }
    else if ($exposureStatus === 'EXPOSED') {
      print($Lol.'  THE DATA DIRECTORY IS EXPOSED.'.$Lol);
      print('  Uploads are served as documents, not downloads. An uploaded SVG runs script'.$Lol);
      print('  in this origin. DATA/.htaccess is ignored where AllowOverride does not permit it.'.$Lol);
      print('  Put the rules in the server configuration.'.$Lol);
      print('  See Documentation/ABOUT_DATA_DIRECTORY_PROTECTION.txt.'.$Lol); }
    else if ($exposureStatus === 'UNREACHABLE' or $exposureStatus === 'UNVERIFIED') {
      print($Lol.'  THE EXPOSURE OF THIS INSTALLATION WAS NOT ESTABLISHED.'.$Lol);
      print('  This is not a pass. Open the DATA URL of an uploaded file in a browser.'.$Lol);
      print('  It must download, not render.'.$Lol); }
    // / A repair that leaves an installation root may not run has not finished its job, so it
    // / does not report success. Everything else above it still ran. Nor has one whose application repair failed.
    // / Nor, from v5.1.0, has one that left the install secret, or a data key the installation needs, unsettled, because
    // / each is printed & logged above, & an exit status of 0 told a script that called -fp otherwise.
    $PermissionsWereFixed = ($codeIsTrustedNow && $applicationRepaired && $secretIsPlaced && ($dataKeyIsReady or !$dataKeyIsNeeded));
    logEntry('Permissions were corrected on '.$PathsCorrected.' managed path(s).'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $secretIsReady, $secretIsPlaced, $dataKeyIsReady, $dataKeyIsJudged, $dataKeyIsNeeded, $placedSecretKey, $hostedStatus, $hostedDetail, $hostedWritten, $hostedRemoved, $buildEnvCleaned, $buildEnvDeleted, $devDocsDeleted, $codeIsTrustedNow, $repairIsUnattended, $configsMayChange, $scriptIsValid, $scriptStatus, $scriptDisplayStatus, $scriptDetail, $codeTrustNotice, $pathCorrectionRan, $pathsRefused, $provisioningReady, $sessionsMoved, $limitsWereEnabled, $limitSteps, $policyIsValid, $policyStatus, $exposureStatus, $setupIsAvailable, $setupVersion, $environmentIsReady, $environmentFindings, $kernelIsReady, $kernelFindings, $phpConfigIsValid, $phpConfigsWritten, $apacheConfigIsValid, $apacheConfigsWritten, $policyLines, $policyChecks, $policyRecord, $policyName, $policyLine, $policyFunction, $repairFunction, $policiesOk, $policiesTotal, $applicationCorrected, $applicationRepaired, $applicationTimersAreCurrent, $applicationTimerStatuses);
  return array($PermissionsWereFixed, $PathsCorrected); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hold the configuration utility's understanding of the Engine's half of config.php.
// / Accepts no arguments. Returns a multidimensional array of sections, each holding its variables.
// / collectConfigModel() joins it to the model of the application's half, which the application names in $EngineConfigModelProvider.
// / Every setting in the Engine's template, Resources/Engine/config-template.php, is modelled here & nowhere else.
// / A setting the kernel or the Engine reads is added there & here, & to nothing an application keeps.
// / The defaults are the template's, & an application's contract may give one of its own in $EngineSettingDefaults.
// /
// / The section names are config.php's, & must match it exactly, including any typo.
// / Security Informations is spelled that way in the file & here, & correcting it here alone would orphan every setting in that section.
// / A section the application's half shares is one section, with the Engine's settings first.
// /
// / Each variable carries the following.
// /   Type              bool, int, string, array, path, expression or version.
// /   Default           Optional. The value a reset writes, where the template's is not the one to write.
// /   Depends           Another variable this one is meaningless without. Empty when free standing.
// /   Conflict          Optional. What follows when this is on & the variable it depends on is off, for a variable that is not ignored then.
// /   NamedWhenChanged  Optional. Named as having no effect only once it differs from its default.
// /   ByHand            Optional. Changed only by editing config.php, from v5.1.0. The configuration utility shows it &
// /                     never sets or resets it, & a repair still adds it where it is missing. Each lets the application change
// /                     itself or the host without a person, so turning one on is a decision made in the file, deliberately.
// /   Description       The label config.php gives it. The comment block is shown alongside.
function engineConfigModel() {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConfigModel = array();
  $ConfigModel = array(
    'General Information' => array('Writable' => TRUE, 'Variables' => array(
      'ApplicationName' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Application Name String'),
      'ApplicationTitle' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Application Title String'),
      // / Automatic updates are off by default from v4.2.3, so each setting that needs them is named as having no effect only once it differs from its default.
      'EnableAutoUpdates' => array('Type' => 'bool', 'Depends' => '', 'ByHand' => TRUE, 'Description' => 'Enable Automatic Updates'),
      'AutoUpdateTargetVersion' => array('Type' => 'string', 'Depends' => 'EnableAutoUpdates', 'NamedWhenChanged' => TRUE, 'ByHand' => TRUE, 'Description' => 'Automatic Update Target Version'),
      'UpdateSourceRepository' => array('Type' => 'string', 'Depends' => 'EnableAutoUpdates', 'NamedWhenChanged' => TRUE, 'ByHand' => TRUE, 'Description' => 'Update Source Repository'),
      'MaxUpdatePackageSize' => array('Type' => 'int', 'Depends' => 'EnableAutoUpdates', 'NamedWhenChanged' => TRUE, 'ByHand' => TRUE, 'Description' => 'Maximum Update Package Size'),
      'UpdateConnectionTimeout' => array('Type' => 'int', 'Depends' => 'EnableAutoUpdates', 'NamedWhenChanged' => TRUE, 'ByHand' => TRUE, 'Description' => 'Update Connection Timeout'),
      'EnableWorkflows' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Enable Workflows'),
      'EnableWorkflowBuilder' => array('Type' => 'bool', 'Depends' => 'EnableWorkflows', 'Description' => 'Enable Workflow Builder'),
      'EnableWorkflowImportExport' => array('Type' => 'bool', 'Depends' => 'EnableWorkflows', 'Description' => 'Enable Workflow Import & Export'),
      'DeleteThreshold' => array('Type' => 'int', 'Depends' => '', 'Description' => 'File Deletion Age Threshold'),
      'Verbose' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Enhanced Logging Verbosity'),
      'MaxLogSize' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Maximum Log File Size'),
      'SupportedFormatDetectionType' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Supported Format Detection Type'),
      'WarnOnCapabilityMismatch' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Warn On Capability Mismatch'),
      'RetryCount' => array('Type' => 'int', 'Depends' => '', 'Description' => 'File Operation Retry Count'))),
    'Directory Information' => array('Writable' => TRUE, 'Variables' => array(
      'InstLoc' => array('Type' => 'path', 'Depends' => '', 'Description' => 'Installation Directory'),
      'ProprietaryLoc' => array('Type' => 'path', 'Depends' => '', 'Description' => 'Proprietary Directory'),
      'ServerRootDir' => array('Type' => 'path', 'Depends' => '', 'Description' => 'Server Root Directory'),
      'ConvertLoc' => array('Type' => 'path', 'Depends' => '', 'Description' => 'Data Storage Directory'),
      'LogDir' => array('Type' => 'expression', 'Default' => '$ConvertLoc.\'/Logs\'', 'Depends' => '', 'Description' => 'Log Storage Directory'),
      'HomeLoc' => array('Type' => 'expression', 'Default' => '$ConvertLoc.\'/Cache\'', 'Depends' => '', 'Description' => 'Home Directory'),
      'BackupLoc' => array('Type' => 'expression', 'Default' => '$ConvertLoc.\'/Last-Installed-Version\'', 'Depends' => '', 'Description' => 'Backup Location'),
      'AppendLogHashToLogFiles' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Append Log Hash To Log Files'),
      'UniqueDailyLogHash' => array('Type' => 'bool', 'Depends' => 'AppendLogHashToLogFiles', 'Description' => 'Unique Daily Log Hash Rotation'),
      'AdditionalConvertLocs' => array('Type' => 'array', 'Default' => 'array()', 'Depends' => '', 'Description' => 'Additional Data Locations'),
      'StorageCleanupInterval' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Storage Cleanup Interval'))),
    'Security Informations' => array('Writable' => TRUE, 'Variables' => array(
      'MaintainHTAccess' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Maintain HTAccess'),
      'URL' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Server URL'),
      'EnableMemoryProtection' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Enable Memory Protection'),
      'DeleteBuildEnvironment' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Delete Build Environment'),
      'DeleteDevelopmentDocumentation' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Delete Development Documentation'),
      // / Allowing unprivileged namespaces lets -fp switch a restriction of the host's kernel off, so it is changed only by editing config.php.
      // / The two sandbox requirements change nothing on the host, & a reset puts each back to its default, which is the safe one.
      'AllowUnprivilegedNamespaces' => array('Type' => 'bool', 'Depends' => '', 'ByHand' => TRUE, 'Description' => 'Allow Unprivileged Namespaces'),
      'RequireSandbox' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Require Sandbox'),
      'RequireSandboxOnDocker' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Require Sandbox On Docker'),
      // / Whether a pipeline is offered only while its record approves what it runs, from v5.1.0.
      'RequireCurrentDependencyApprovals' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Require Current Dependency Approvals'),
      // / The Environment Manager settings belong to the model as well as to config.php, because a repair can only add a setting this utility knows about.
      'EnvironmentManagerMayRepair' => array('Type' => 'bool', 'Depends' => '', 'ByHand' => TRUE, 'Description' => 'Environment Manager May Repair'),
      'EnvironmentManagerMayRewriteConfigs' => array('Type' => 'bool', 'Depends' => 'EnvironmentManagerMayRepair', 'ByHand' => TRUE, 'Description' => 'Environment Manager May Rewrite Configs'),
      // / Accounts are the Engine's. These are what the Authentication Core & the Email Core read, through the names an application's contract maps.
      // / Each that needs accounts is named as having no effect only once it differs from its default, because most installations leave accounts off.
      'EnableAuthentication' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Enable Authentication'),
      'AllowAnonymousVisitors' => array('Type' => 'bool', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Allow Anonymous Visitors'),
      'AllowRegistration' => array('Type' => 'bool', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Allow Registration'),
      'RequireEmailConfirmation' => array('Type' => 'bool', 'Depends' => 'AllowRegistration', 'Description' => 'Require Email Confirmation'),
      'UserStorageQuota' => array('Type' => 'int', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'User Storage Quota'),
      'SignInKeyLifetime' => array('Type' => 'int', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Sign In Key Lifetime'),
      'SignInExchangeInterval' => array('Type' => 'int', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Sign In Exchange Interval'),
      // / The seconds an upload has to begin once its page is given a pass for it, from v5.1.5.
      'SignInUploadPassWindow' => array('Type' => 'int', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Sign In Upload Pass Window'),
      'SignInMaximumLifetime' => array('Type' => 'int', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Sign In Maximum Lifetime'),
      'MinimumPasswordLength' => array('Type' => 'int', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Minimum Password Length'),
      'SignInAttemptLimit' => array('Type' => 'int', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Sign In Attempt Limit'),
      'SignInAttemptWindow' => array('Type' => 'int', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Sign In Attempt Window'),
      'UnconfirmedAccountLifetime' => array('Type' => 'int', 'Depends' => 'RequireEmailConfirmation', 'Description' => 'Unconfirmed Account Lifetime'),
      'RecoveryCodeLifetime' => array('Type' => 'int', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Recovery Code Lifetime'),
      'RecoveryKeys' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Recovery Keys'),
      'EmailSender' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Email Sender'),
      'EmailConfirmationSubject' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Email Confirmation Subject'),
      'EmailConfirmationBody' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Email Confirmation Body'),
      'EmailRecoverySubject' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Email Recovery Subject'),
      'EmailRecoveryBody' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Email Recovery Body'),
      // / The emails a signed in user's own change of address or password sends, from v5.0.0.
      'EmailAddressSubject' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Email Address Subject'),
      'EmailAddressBody' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Email Address Body'),
      'EmailNoticeSubject' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Email Notice Subject'),
      'EmailNoticeBody' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'NamedWhenChanged' => TRUE, 'Description' => 'Email Notice Body'),
      'ThrowSandboxWarning' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Throw Sandbox Warning'),
      'StreamWatchTimeout' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Stream Duration Timeout'),
      'StreamConnectionTimeout' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Stream Connection Timeout'),
      'AllowStreamOverHTTP' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Allow Streams Over HTTP'),
      'MaxStreamInspectionFileSize' => array('Type' => 'int', 'Depends' => 'StreamInspectionLayers', 'Description' => 'Maximum Stream Inspection Size'),
      'ScanURLDownloads' => array('Type' => 'bool', 'Depends' => 'AllowUserURLDownload', 'Description' => 'Scan URL Downloads'),
      'URLDownloadMaximumBytes' => array('Type' => 'int', 'Depends' => 'AllowUserURLDownload', 'Description' => 'URL Download Maximum Bytes'),
      'DefaultVirusScanner' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Default Virus Scanner'),
      'RecordEvents' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Record Events'),
      'PermittedPrivateRanges' => array('Type' => 'array', 'Depends' => '', 'Description' => 'Permitted Private Ranges'))),
    'Resource Management Information' => array('Writable' => TRUE, 'Variables' => array(
      'EnablePerConversionLimits' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Enable Per Conversion Limits'),
      'MaximumPerConversionResources' => array('Type' => 'array', 'Default' => 'array( \'Document\' => \'50,512\', \'Image\' => \'75,1024\', \'Video\' => \'90,2048\', \'Archive\' => \'50,512\', \'Model\' => \'75,2048\', \'Scad\' => \'75,1024\', \'Drawing\' => \'50,512\', \'SVG\' => \'50,512\', \'OCR\' => \'75,1024\', \'Ebook\' => \'50,768\', \'Scan\' => \'50,2048\')', 'Depends' => 'EnablePerConversionLimits', 'Description' => 'Maximum Per Conversion Resources'),
      'DefaultPerConversionResources' => array('Type' => 'string', 'Depends' => 'EnablePerConversionLimits', 'Description' => 'Default Per Conversion Resources'),
      'MinimumPerConversionResources' => array('Type' => 'string', 'Depends' => 'EnablePerConversionLimits', 'Description' => 'Minimum Per Conversion Resources'),
      'MaximumPerConversionRuntime' => array('Type' => 'array', 'Depends' => '', 'Description' => 'Maximum Per Conversion Runtime'),
      'DefaultPerConversionRuntime' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Default Per Conversion Runtime'),
      // / How many times a type's time limit every attempt at one conversion shares, where two or more pipelines claim it, from v5.1.8.
      'MaximumFallbackRuntime' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Maximum Fallback Runtime'),
      'EnableResourceAwareness' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Enable Resource Awareness'),
      'RequireResourceAwareness' => array('Type' => 'bool', 'Depends' => 'EnableResourceAwareness', 'Conflict' => 'so every request & every command but --config is refused with error 31013.', 'Description' => 'Require Resource Awareness'),
      'CoreManagerSubprocessPollInterval' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Core Manager Subprocess Poll Interval'),
      'ResourcePollInterval' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Resource Poll Interval'),
      'WorkerReapInterval' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Worker Reap Interval'),
      'WorkerStaleGracePeriod' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Worker Stale Grace Period'),
      'TotalResourceBudget' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Total Resource Budget'),
      'ReserveResourcePercentage' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Reserve Resource Percentage'),
      'MaxConcurrentWorkers' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Maximum Concurrent Workers'),
      'MaxExpectedRuntime' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Maximum Expected Runtime'),
      'MaxRuntimeExtensions' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Maximum Runtime Extensions'),
      'DefaultConversionCost' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Default Conversion Cost'),
      'DefaultExpectedRuntime' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Default Expected Runtime'),
      'LowStorageWarning' => array('Type' => 'int', 'Depends' => 'EnableResourceAwareness', 'Description' => 'Low Storage Warning'),
      // / An application that offers libraries keeps the reserve for every write to one, listener or not, from v5.0.0, so it depends on nothing there.
      'StorageReserve' => array('Type' => 'int', 'Depends' => (storageIsOffered() ? '' : 'EnableResourceAwareness'), 'Description' => 'Storage Reserve'),
      'MaxWorkflowSteps' => array('Type' => 'int', 'Depends' => '', 'Description' => 'Maximum Workflow Steps'),
      'MaxWorkflowFiles' => array('Type' => 'int', 'Depends' => 'EnableWorkflows', 'Description' => 'Maximum Workflow Files'),
      'MaxWorkflowRuntime' => array('Type' => 'int', 'Depends' => 'EnableWorkflows', 'Description' => 'Maximum Workflow Runtime'),
      'MaxConcurrentWorkflows' => array('Type' => 'int', 'Depends' => 'EnableWorkflows', 'Description' => 'Maximum Concurrent Workflows'))));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $ConfigModel; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to join the Engine's configuration model to the application's.
// / Accepts the Engine's model & the application's, in that order. Returns the joined model.
// / The application's Unsectioned comes first, because it is the top of the file, & the Engine's sections follow in the
// / Engine's order, each holding the Engine's settings first & the application's after. A section only the application
// / has follows them in its own order. A section either marks as not writable is not writable.
function joinConfigModels($engineModel, $applicationModel) {
  // / Set variables.
  global $EnableMemoryProtection;
  $JoinedModel = array();
  $sectionName = '';
  $sectionModel = array();
  if (isset($applicationModel['Unsectioned'])) $JoinedModel['Unsectioned'] = $applicationModel['Unsectioned'];
  foreach ((array)$engineModel as $sectionName => $sectionModel) {
    $JoinedModel[$sectionName] = $sectionModel;
    if (isset($applicationModel[$sectionName]) && is_array($applicationModel[$sectionName])) {
      $JoinedModel[$sectionName]['Writable'] = ($sectionModel['Writable'] && $applicationModel[$sectionName]['Writable']);
      $JoinedModel[$sectionName]['Variables'] = array_merge((array)$sectionModel['Variables'], (array)$applicationModel[$sectionName]['Variables']); } }
  foreach ((array)$applicationModel as $sectionName => $sectionModel) if (!isset($JoinedModel[$sectionName])) $JoinedModel[$sectionName] = $sectionModel;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sectionName, $sectionModel, $engineModel, $applicationModel);
  return $JoinedModel; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to fetch the configuration model, the Engine's half joined to the application's.
// / Accepts nothing. Returns the model, which is empty when neither half could be modelled.
// /
// / An empty model is not an error & is not repaired around. Every caller must check it &
// / refuse the work rather than proceed on nothing. A config utility that repaired against
// / an empty model would delete every setting it could not find.
// / An application that names no model has only the Engine's half modelled, so the utility judges its own settings unaccounted & writes nothing to a section that holds them.
function collectConfigModel() {
  // / Set variables.
  global $EngineConfigModelProvider, $EngineSettingDefaults, $InstLoc, $EnableMemoryProtection;
  $ConfigModel = $engineModel = $applicationModel = array();
  $modelFunction = $templatePath = $sectionName = $variableName = $templateText = $defaultValue = $engineTemplate = $applicationTemplate = '';
  $templateValues = $templateMatches = $templateMatch = $sectionRecord = $variableModel = array();
  $engineModel = engineConfigModel();
  $modelFunction = (isset($EngineConfigModelProvider) && is_string($EngineConfigModelProvider)) ? trim($EngineConfigModelProvider) : '';
  if ($modelFunction !== '' && function_exists($modelFunction)) $applicationModel = (array)$modelFunction();
  else if ($modelFunction !== '') warningEntry('A configuration model provider named '.$modelFunction.' was declared & does not exist. Only the Engine\'s settings can be repaired or generated.');
  else warningEntry('This application declares no configuration model. Only the Engine\'s settings can be repaired or generated.');
  $ConfigModel = joinConfigModels($engineModel, $applicationModel);
  // / The defaults come from the two templates & are not in the model at all.
  // / Each template is a real configuration at default values, so every default is already in the form it is written back.
  // / Holding the defaults twice would let a model & a config file drift apart.
  // / The model keeps what a config file cannot say about itself: a type, a dependency between settings & an operator owned section.
  // / A template that cannot be read leaves the model as it was given, so its own defaults still work.
  // / The templates are read with a plain match, because parseConfigFile asks for the model this function returns & would loop.
  // / A setting name is unique across both, so the section it sits in does not have to be worked out again.
  // / A default the application gives one of the Engine's settings in its contract is the one a reset writes, as it is the one a generated file holds.
  list ($engineTemplate, $applicationTemplate) = configurationTemplatePaths($InstLoc);
  foreach (array($engineTemplate, $applicationTemplate) as $templatePath) {
    $templateText = (string)@file_get_contents($templatePath);
    if ($templateText === '') warningEntry('The configuration template at '.$templatePath.' could not be read, so the model carries none of its defaults.');
    else {
      preg_match_all('/^\\$([A-Za-z_][A-Za-z0-9_]*)\\s*=\\s*(.*?);\\s*$/ms', $templateText, $templateMatches, PREG_SET_ORDER);
      foreach ($templateMatches as $templateMatch) $templateValues[$templateMatch[1]] = trim($templateMatch[2]);
      // / A default is applied once the Engine's half has been read & before the application's is, so it reaches the Engine's settings alone, as it does in a generated file.
      if ($templatePath === $engineTemplate && isset($EngineSettingDefaults) && is_array($EngineSettingDefaults)) foreach ($EngineSettingDefaults as $variableName => $defaultValue) if (isset($templateValues[(string)$variableName])) $templateValues[(string)$variableName] = trim((string)$defaultValue); } }
  foreach ($ConfigModel as $sectionName => $sectionRecord) {
    foreach ($sectionRecord['Variables'] as $variableName => $variableModel) {
      if (!isset($templateValues[$variableName])) continue;
      $ConfigModel[$sectionName]['Variables'][$variableName]['Default'] = $templateValues[$variableName]; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $engineModel, $applicationModel, $modelFunction, $templatePath, $sectionName, $variableName, $templateText, $defaultValue, $templateValues, $templateMatches, $templateMatch, $sectionRecord, $variableModel, $engineTemplate, $applicationTemplate);
  return $ConfigModel; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report whether each served location is exposed, for a person to read.
// / Accepts nothing. Returns display rows, which are empty when the application serves nothing.
// / A row with a Label is a status line. A row with only Text is a paragraph.
// /
// / Whether a data tree is reachable by a web server is a question only an application with a web server has.
// / An application that serves nothing has nothing to answer, so the section is not shown at all.
// / The Engine answers it for each location the contract gives the served role.
// / A contract that still names $EngineDataPolicyProvider is not read, because that provider is retired.
// / The protection file is repaired as it is checked, because only --setup asks for these rows, as root, while preparing the locations.
function collectDataPolicyFindings() {
  // / Set variables.
  global $EnableMemoryProtection;
  $PolicyFindings = $servedPaths = array();
  $servedPath = $locationName = $policyStatus = $exposureStatus = $exposureDetail = '';
  $policyIsValid = $locationIsProtected = FALSE;
  $servedPaths = servedLocations();
  foreach ($servedPaths as $servedPath) {
    $locationName = basename($servedPath);
    // / Two locations are told apart by a line naming each. One needs no such line.
    if (count($servedPaths) > 1) $PolicyFindings[] = array('Text' => '  '.$servedPath);
    list ($policyIsValid, $policyStatus) = verifyServedProtection($servedPath, TRUE);
    $PolicyFindings[] = array('Label' => 'Protection file', 'Status' => policyDisplayStatus($policyStatus), 'Detail' => describePolicyStatus($locationName.' Directory', $policyStatus));
    list ($locationIsProtected, $exposureStatus, $exposureDetail) = verifyServedExposure($servedPath);
    $PolicyFindings[] = array('Label' => 'Live exposure', 'Status' => strtoupper($exposureStatus), 'Detail' => $exposureDetail);
    if ($exposureStatus === 'exposed') {
      $PolicyFindings[] = array('Text' => '');
      $PolicyFindings[] = array('Text' => '  THE '.strtoupper($locationName).' DIRECTORY IS EXPOSED. A file a user uploads is served back as a');
      $PolicyFindings[] = array('Text' => '  document rather than as a download, so an uploaded SVG runs its own script');
      $PolicyFindings[] = array('Text' => '  in this origin. The protection file is being ignored; Apache reads one only');
      $PolicyFindings[] = array('Text' => '  where AllowOverride is enabled & nginx never reads one at all. Put the rules');
      $PolicyFindings[] = array('Text' => '  in the server configuration. See Documentation/ABOUT_DATA_DIRECTORY_PROTECTION.txt.'); }
    else if ($exposureStatus !== 'protected') {
      $PolicyFindings[] = array('Text' => '');
      $PolicyFindings[] = array('Text' => '  Exposure was NOT established, which is not a pass. If the web server is not');
      $PolicyFindings[] = array('Text' => '  running yet this is expected; re-run the -fp argument once it is.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $PolicyFindings is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $servedPaths, $servedPath, $locationName, $policyStatus, $exposureStatus, $exposureDetail, $policyIsValid, $locationIsProtected);
  return $PolicyFindings; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to compare two version numbers numerically & report a minimum match.
// / Accepts the detected version & the minimum version required, in that order.
// / Returns TRUE when the detected version is the same as, or newer than, the required one.
// / A leading v is stripped before comparison, because casting 'v3' to an integer yields 0
// / & silently reduces a three part comparison to a two part one.
// / Comparison is numeric part by part, because a string comparison ranks 24.2 below 7.6 &
// / ranks 3.10 below 3.9.
// / A version that cannot be parsed is REFUSED. An unknown build cannot be cleared.
function compareVersionMinimum($detectedVersion, $requiredVersion) {
  // / Set variables.
  global $EnableMemoryProtection;
  $VersionIsCurrent = FALSE;
  $cleanDetected = $cleanRequired = '';
  $detectedParts = $requiredParts = array();
  $detectedMajor = $detectedMinor = $detectedPatch = 0;
  $requiredMajor = $requiredMinor = $requiredPatch = 0;
  $cleanDetected = ltrim(trim((string)$detectedVersion), 'vV');
  $cleanRequired = ltrim(trim((string)$requiredVersion), 'vV');
  // / A lineage mark, r or ur after the three numbers, says whose copy of the Engine a stamp is from, from v4.3.1.
  // / It says nothing of order, so a minimum is judged by the numbers alone.
  redeclare($cleanDetected, preg_replace('/^([0-9]+\.[0-9]+\.[0-9]+)u?r$/', '$1', $cleanDetected));
  redeclare($cleanRequired, preg_replace('/^([0-9]+\.[0-9]+\.[0-9]+)u?r$/', '$1', $cleanRequired));
  // / A blank requirement means any version will do.
  if ($cleanRequired === '') $VersionIsCurrent = TRUE;
  else if ($cleanDetected === '') $VersionIsCurrent = FALSE;
  else {
    $detectedParts = explode('.', $cleanDetected);
    $requiredParts = explode('.', $cleanRequired);
    // / A version whose leading part is not a number is not a version.
    if (!ctype_digit(trim($detectedParts[0]))) $VersionIsCurrent = FALSE;
    else {
      $detectedMajor = (int)$detectedParts[0];
      $detectedMinor = isset($detectedParts[1]) ? (int)$detectedParts[1] : 0;
      $detectedPatch = isset($detectedParts[2]) ? (int)$detectedParts[2] : 0;
      $requiredMajor = (int)$requiredParts[0];
      $requiredMinor = isset($requiredParts[1]) ? (int)$requiredParts[1] : 0;
      $requiredPatch = isset($requiredParts[2]) ? (int)$requiredParts[2] : 0;
      if ($detectedMajor > $requiredMajor) $VersionIsCurrent = TRUE;
      else if ($detectedMajor === $requiredMajor) {
        if ($detectedMinor > $requiredMinor) $VersionIsCurrent = TRUE;
        else if ($detectedMinor === $requiredMinor && $detectedPatch >= $requiredPatch) $VersionIsCurrent = TRUE; } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanDetected, $cleanRequired, $detectedParts, $requiredParts, $detectedMajor, $detectedMinor, $detectedPatch, $requiredMajor, $requiredMinor, $requiredPatch, $detectedVersion, $requiredVersion);
  return $VersionIsCurrent; }
// / -----------------------------------------------------------------------------------
// / A function to report what kind of machine this is.
// / Accepts nothing. Returns a short architecture name & the raw machine string, in that
// / order.
// /
// / The short name is one of x86_64, arm64, arm or unknown, & it is what a manifest entry
// / matches against. The raw string is kept because a host reports itself in more ways than
// / are worth enumerating & an operator reading a log wants to see what the machine
// / actually said.
// /
// / This exists because not every dependency runs EVERYWHERE.
// / A bundled binary is built for one architecture. A package has a different name, or no
// / package at all, on another. An application that assumes x86 tells a Raspberry Pi owner
// / their installation is broken when the truth is that one optional tool was never going
// / to work there.
// / Knowing the architecture is what lets a dependency say so instead.
// /
// / uname is used rather than php_uname(), because php_uname('m') reports what PHP was
// / BUILT for rather than what it is running on. A 32 bit PHP on a 64 bit ARM host answers
// / armv7l & the host is arm64, which is exactly the case this needs to get right.
function detectHostArchitecture() {
  // / Set variables.
  global $EnableMemoryProtection;
  $ArchitectureName = 'unknown';
  $MachineString = '';
  $commandOutput = array();
  $commandExitCode = 1;
  // / This does not use sandboxCommand(), because it asks the host what it is.
  exec('uname -m 2>/dev/null', $commandOutput, $commandExitCode);
  if ($commandExitCode === 0 && isset($commandOutput[0])) $MachineString = strtolower(trim($commandOutput[0]));
  if ($MachineString === '') $MachineString = strtolower(trim((string)php_uname('m')));
  // / Each family answers to several names & the list is what hosts actually report.
  if (in_array($MachineString, array('x86_64', 'amd64'), TRUE)) $ArchitectureName = 'x86_64';
  else if (in_array($MachineString, array('aarch64', 'arm64', 'aarch64_be', 'armv8b', 'armv8l'), TRUE)) $ArchitectureName = 'arm64';
  else if (strpos($MachineString, 'arm') === 0) $ArchitectureName = 'arm';
  else if (in_array($MachineString, array('i386', 'i486', 'i586', 'i686'), TRUE)) $ArchitectureName = 'x86';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $commandOutput, $commandExitCode);
  return array($ArchitectureName, $MachineString); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the two ways a sandbox is given a /proc, from v5.2.1.
// / Accepts nothing. Returns the flags for one of its own & the flags for the one it stands in, read only, in that order.
// / In one of its own a tool sees the processes in its sandbox & no other.
// / In a shared one it can read the name, the command line, the mounts & the connections of every process there, & so the folder of a
// / conversion that runs at the same moment. It can read the memory, the environment & the open files of none outside its sandbox,
// / because the kernel asks for a privilege over them it does not hold, & can write nothing there & signal none of them.
// / verifySandboxLauncher() says which of the two a sandbox gets here.
function sandboxProcFlags() {
  // / Set variables.
  $OwnProc = ' --proc /proc';
  $SharedProc = ' --ro-bind /proc /proc';
  return array($OwnProc, $SharedProc); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say how a container is started to build a sandbox, from v5.2.1.
// / Accepts nothing. Returns a sentence for whoever starts it, or an empty string outside a container.
// / Docker's seccomp filter refuses pivot_root, which bubblewrap always calls, & its AppArmor profile refuses every mount.
// / No capability given to the container lifts either, SYS_ADMIN included, & no program in it can.
// / A host whose kernel restricts user namespaces to programs under a profile that grants them, as Ubuntu 23.10 & later do, refuses a
// / container that has no profile as well, so there a profile of the host's takes the place of unconfined.
// / README.md says how a container is started & what that costs, so it is named, from HRConvert2 v4.5.1, & what a container needs is changed there.
function describeContainerSandbox() {
  // / Set variables.
  global $RunningInContainer;
  $ContainerAdvice = '';
  if ($RunningInContainer && namespaceRestriction() === '1') $ContainerAdvice = 'Start the container as README.md says for a host that restricts user namespaces, as this one does, with --security-opt seccomp=unconfined & under an AppArmor profile of the host\'s that grants userns.';
  else if ($RunningInContainer) $ContainerAdvice = 'Start the container as README.md says, with --security-opt seccomp=unconfined & --security-opt apparmor=unconfined.';
  return $ContainerAdvice; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what has this server build a sandbox, from HRConvert2 v4.5.1. Purple_Team MN-0027 & WO-0026.
// / Accepts nothing. Returns the one sentence every message ends with that says something was refused, or run unprotected, for want of one.
// / In a container it is how the container is started, because nothing inside one can change that. Anywhere else it is Bubblewrap.
// / There is one fix, so no message offers a setting that has a tool run without a sandbox. Each error's entry in ERROR_DESCRIPTIONS.txt says
// / whether one releases what was refused at all, & what it costs where it does.
function describeSandboxFix() {
  // / Set variables.
  global $RunningInContainer;
  $SandboxFix = 'Install or repair Bubblewrap, as README.md says.';
  if ($RunningInContainer) $SandboxFix = describeContainerSandbox();
  return $SandboxFix; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what it costs to let a tool run without a sandbox, from HRConvert2 v4.5.1.
// / Accepts nothing. Returns the one sentence every message says it in that speaks of --Require Sandbox-- or --Require Sandbox On Docker-- turned off.
// / A folder of its own holds nothing back without a sandbox, because the tool runs as the web server account, which every file here is open to.
function describeSandboxCost() {
  // / Set variables.
  $SandboxCost = 'Without a sandbox a file crafted to take over a converter runs with everything this application can reach, every user\'s files, its settings & data, & the network.';
  return $SandboxCost; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to answer whoever was refused for want of a sandbox, from HRConvert2 v4.5.1.
// / Accepts the number of the error that says so. Returns describeSandboxFix()'s sentence, for the error to end with.
// / The number is kept until takeSandboxRefusals() hands it over, because an error is written to the log & a user reads a page. So the page can say
// / why nothing was made, what puts it right & which error the log & ERROR_DESCRIPTIONS.txt answer.
// / A pipeline calls it in the error it raises where sandboxCommand() let nothing run, & nowhere else.
function answerSandboxRefusal($errorNumber) {
  // / Set variables.
  global $SandboxRefusals, $EnableMemoryProtection;
  if (!isset($SandboxRefusals) or !is_array($SandboxRefusals)) $SandboxRefusals = array();
  if ((int)$errorNumber > 0 && !in_array((int)$errorNumber, $SandboxRefusals, TRUE)) $SandboxRefusals[] = (int)$errorNumber;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SandboxRefusals is not purged, because takeSandboxRefusals() reads it.
  purgeSensitiveMemory($EnableMemoryProtection, $errorNumber);
  return describeSandboxFix(); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hand over the numbers of the errors answerSandboxRefusal() answered since this was last asked, from HRConvert2 v4.5.1.
// / Accepts nothing. Returns each number once, in the order they were raised, & forgets them, as takeFilesLeftOut() does with names.
function takeSandboxRefusals() {
  // / Set variables.
  global $SandboxRefusals;
  $RefusalNumbers = array();
  if (isset($SandboxRefusals) && is_array($SandboxRefusals)) $RefusalNumbers = $SandboxRefusals;
  // / The list is begun again, so an operation after this one names its own alone.
  $SandboxRefusals = array();
  return $RefusalNumbers; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to confirm this server can actually isolate a dependency invocation, & to say how.
// / Accepts nothing.
// / Returns the absolute path of a WORKING bubblewrap binary or FALSE, the launcher that built the
// / sandbox, whether an attempt was cut short, whether the launcher makes the user namespace itself,
// / how a sandbox's scratch folders can be held to a size & the flags that give a sandbox its /proc, in that order.
// / The launcher is escaped already, carries --unshare-user --disable-userns where they
// / build a sandbox too, & goes where the binary would have gone. The fourth answer is TRUE exactly
// / where it carries --unshare-user, from v4.3.0, because --uid needs it, & sandboxIdentityFlags()
// / chooses the account a tool runs as only there.
// / A path is returned only when a real sandbox was launched, so a caller holding one may build a command with it directly.
// / This is a capability check, because bubblewrap may be installed & still be unable to build a namespace.
// / The kernel, an AppArmor profile or a container runtime can each refuse unprivileged user namespaces.
// / A dependency that cannot be isolated is refused rather than run unprotected, so FALSE here is the strongest signal there is.
// /
// / On a restricting kernel every sandbox runs this application's own copy of bubblewrap.
// / Ubuntu 23.10 & later permit an unprivileged namespace only to a program under an AppArmor profile that grants userns.
// / This application's profile is attached to its own copy, which root alone can change & only root & the web server's account can run.
// / The host keeps the restriction every other program relies on, & bubblewrap stays as it was for each of them.
// / The copy is tried first wherever the restriction is in force, & the system's bubblewrap after it.
// / A copy that is not root's alone is never tried.
// /
// / The fifth answer is for sandboxScratchFlags(), from v5.1.7. It is 'size' where bubblewrap gives a tmpfs a size, as 0.7.0 & later
// / does, 'mount' where an older one builds a sandbox inside sandboxMountLauncher()'s, & empty where neither works.
// / Each is proved as --disable-userns is, by building the same sandbox again that way.
// /
// / The sixth answer is one of the two sandboxProcFlags() names, from v5.2.1, & goes into every command built around the launcher.
// / A sandbox with a /proc of its own is asked of every bubblewrap first, & where one builds it everything here is as it was before.
// / The kernel refuses it wherever a part of the /proc the sandbox stands in is covered, as Docker covers several. Only where each
// / was refused, & none was cut short, is the same sandbox asked for sharing the /proc it stands in, read only.
// / --disable-userns writes beneath /proc/sys, which is read only in such a place, so --unshare-user is then asked for alone after it.
// /
// / The third answer says whether an attempt was cut short rather than refused.
// / Bubblewrap that refuses a sandbox exits 1, while a time limit, a signal or a program that could not start ends it otherwise.
// / The kernel check never lifts the restriction on an attempt that ended that way, because it says nothing about the kernel.
// / This does not use sandboxCommand(), because it tests the sandbox itself, which no sandbox can do.
function verifySandboxLauncher() {
  // / Set variables.
  global $Verbose, $RunningAsRoot, $RunningInContainer, $CurrentUser, $ApacheUser, $EnableMemoryProtection;
  $BwrapBinary = FALSE;
  $SandboxLauncher = $commandHint = '';
  $ScratchMode = $ProcFlags = $ownProc = $sharedProc = $procChoice = $refusedReason = '';
  $ProbeWasInterrupted = $LauncherMakesUserNamespace = FALSE;
  $bwrapReasons = $refusedReasons = $candidateBinaries = $userNamespaceLocks = $bwrapOutput = $lockOutput = $sizeOutput = array();
  $locatedBinary = $privateBinary = $candidateBinary = $bwrapCommand = $candidateLabel = $probeArguments = $lockCommand = $sizeCommand = $userNamespaceLock = '';
  $bwrapExitCode = $copyExitCode = $lockExitCode = $sizeExitCode = 1;
  $probeAsAccount = $copyIsTried = $privateIsSafe = $copyIsJudged = FALSE;
  list ($ownProc, $sharedProc) = sandboxProcFlags();
  $ProcFlags = $ownProc;
  $locatedBinary = locateDependency('bwrap');
  $privateBinary = privateBwrapPath();
  $probeAsAccount = ($RunningAsRoot && $CurrentUser !== $ApacheUser);
  $copyIsJudged = sandboxCopyIsJudgedHere();
  // / The copy is tried first wherever the restriction is in force, & never anywhere else, where the
  // / system's bubblewrap needs nothing the copy has. A copy of a bubblewrap since removed is left
  // / alone, because nothing keeps it current, & so is one the account asking can neither run nor
  // / hand to an account that can.
  $copyIsTried = (namespaceRestriction() === '1' && sandboxBinaryIsNeeded() && $locatedBinary !== '' && $copyIsJudged);
  if ($copyIsTried) {
    $privateIsSafe = sandboxBinaryIsSafe($privateBinary);
    if ($privateIsSafe) $candidateBinaries[engineApplicationName().'\'s own bubblewrap'] = $privateBinary;
    else array_push($bwrapReasons, engineApplicationName().'\'s own bubblewrap is not installed at '.$privateBinary.', or is not root\'s alone.'); }
  if ($locatedBinary !== '' && $locatedBinary !== $privateBinary) $candidateBinaries['The system\'s bubblewrap'] = $locatedBinary;
  if (count($candidateBinaries) > 0) {
    foreach (array($ownProc, $sharedProc) as $procChoice) foreach ($candidateBinaries as $candidateLabel => $candidateBinary) {
      if ($BwrapBinary !== FALSE or ($procChoice === $sharedProc && $ProbeWasInterrupted)) continue;
      // / Launch the smallest possible sandbox & run a command that does nothing but exit.
      // / This proves the kernel will actually grant the namespaces a real render depends on.
      // / The ro-bind-try entries are optional & are skipped on systems that do not have them.
      $probeArguments = ' --unshare-all'
        .' --die-with-parent'
        .' --ro-bind /usr /usr'
        .' --ro-bind-try /lib /lib'
        .' --ro-bind-try /lib64 /lib64'
        .' --ro-bind-try /bin /bin'
        .$procChoice
        .' --dev /dev'
        .' --tmpfs /tmp'
        .' /usr/bin/true 2>&1';
      $bwrapCommand = 'timeout -k 5 10 '.escapeshellarg($candidateBinary).$probeArguments;
      // / A probe run as root proves nothing. Root can always create a namespace, so a check
      // / made by -fp would report a working sandbox while every web request still failed.
      // / When this is running as root the probe is re-run as the account that will actually
      // / run conversions, which is the only answer worth reporting.
      // / runAsAccount forks & drops rather than spawning a shell through su, so the
      // / privilege this call exists to give up is not held while the command runs.
      // / stderr is KEPT. bwrap names the exact reason it could not build a namespace, &
      // / discarding it left an operator with an exit code & nothing to act on.
      $bwrapOutput = array();
      if ($probeAsAccount) list ($bwrapOutput, $bwrapExitCode) = runAsAccount($bwrapCommand, $ApacheUser);
      else exec($bwrapCommand, $bwrapOutput, $bwrapExitCode);
      if ($candidateBinary === $privateBinary) $copyExitCode = $bwrapExitCode;
      if ($bwrapExitCode !== 0 && $bwrapExitCode !== 1) $ProbeWasInterrupted = TRUE;
      if ($bwrapExitCode === 0) {
        $BwrapBinary = $candidateBinary;
        $SandboxLauncher = escapeshellarg($candidateBinary);
        $ProcFlags = $procChoice;
        // / A sandbox that can make user namespaces can spend every one the web server account has.
        // / Bubblewrap 0.8 & later stops that with --disable-userns, which needs --unshare-user. The
        // / same sandbox is built again with both, & the launcher carries them only where it was built.
        // / Where /proc is shared that is refused, & --unshare-user alone still has a tool run as the Engine's own account.
        $userNamespaceLocks = array(' --unshare-user --disable-userns');
        if ($procChoice === $sharedProc) $userNamespaceLocks[] = ' --unshare-user';
        foreach ($userNamespaceLocks as $userNamespaceLock) if (!$LauncherMakesUserNamespace) {
          $lockCommand = 'timeout -k 5 10 '.escapeshellarg($candidateBinary).$userNamespaceLock.$probeArguments;
          $lockOutput = array();
          if ($probeAsAccount) list ($lockOutput, $lockExitCode) = runAsAccount($lockCommand, $ApacheUser);
          else exec($lockCommand, $lockOutput, $lockExitCode);
          if ($lockExitCode === 0) {
            $SandboxLauncher = $SandboxLauncher.$userNamespaceLock;
            $LauncherMakesUserNamespace = TRUE; }
          else if ($Verbose && $userNamespaceLock === $userNamespaceLocks[0]) logEntry('Bubblewrap could not stop a sandbox making user namespaces. '.rtrim(trim((string)(isset($lockOutput[0]) ? $lockOutput[0] : 'No reason was reported')), '.').'. Sandboxes run without --disable-userns.'); }
        // / Bubblewrap 0.7.0 & later gives the --tmpfs after --size that size. Where it does not, the sandbox is built inside a
        // / mount of a size instead. The first of the two that builds the same sandbox is the one conversions use.
        $sizeCommand = 'timeout -k 5 10 '.$SandboxLauncher.str_replace(' --tmpfs /tmp', ' --size 1048576 --tmpfs /tmp', $probeArguments);
        $sizeOutput = array();
        if ($probeAsAccount) list ($sizeOutput, $sizeExitCode) = runAsAccount($sizeCommand, $ApacheUser);
        else exec($sizeCommand, $sizeOutput, $sizeExitCode);
        if ($sizeExitCode === 0) $ScratchMode = 'size';
        else if (locateDependency('unshare') !== '' && locateDependency('mount') !== '') {
          $sizeCommand = 'timeout -k 5 10 '.sandboxMountLauncher($SandboxLauncher, 1048576).str_replace(' --tmpfs /tmp', ' --bind /dev/shm /tmp', $probeArguments);
          $sizeOutput = array();
          if ($probeAsAccount) list ($sizeOutput, $sizeExitCode) = runAsAccount($sizeCommand, $ApacheUser);
          else exec($sizeCommand, $sizeOutput, $sizeExitCode);
          if ($sizeExitCode === 0) $ScratchMode = 'mount'; }
        if ($ScratchMode === '' && $Verbose) logEntry('A sandbox\'s scratch folders cannot be given a size here. '.trim((string)(isset($sizeOutput[0]) ? $sizeOutput[0] : 'No reason was reported.'))); }
      // / A bubblewrap refused a second time for the reason it was refused the first is named once.
      else {
        $refusedReason = rtrim(trim((string)(isset($bwrapOutput[0]) ? $bwrapOutput[0] : 'no reason was reported')), '.').'.';
        if (!isset($refusedReasons[$candidateLabel]) or $refusedReasons[$candidateLabel] !== $refusedReason) array_push($bwrapReasons, $candidateLabel.($procChoice === $sharedProc ? ', sharing the /proc here' : '').': '.$refusedReason);
        $refusedReasons[$candidateLabel] = $refusedReason; } } }
  // / The warning names what answers the failure. A copy that is not there is installed with the
  // / dependencies & never by -fp, one that could not be started is explained by -v, & an account
  // / that cannot run the copy is sent to root, who can see what the web server's account can build.
  // / A container is let build a sandbox by whoever starts it, & never by -fp, from v5.2.1.
  if (!$copyIsJudged && namespaceRestriction() === '1' && sandboxBinaryIsNeeded()) $commandHint = ' Only root & '.$ApacheUser.'\'s group may run '.engineApplicationName().'\'s own bubblewrap, so run -v as root to see what '.$ApacheUser.' can build.';
  else if ($copyIsTried && !$privateIsSafe) $commandHint = ' Run --setup --update-depends as root to install '.engineApplicationName().'\'s own bubblewrap & the AppArmor profile attached to it.';
  else if ($copyIsTried && ($copyExitCode === 126 or $copyExitCode === 127)) $commandHint = ' '.engineApplicationName().'\'s own bubblewrap could not be started, & -v run as root says why.';
  else if ($RunningInContainer) $commandHint = ' '.describeContainerSandbox();
  else $commandHint = ' Run the -fp argument as root to install the AppArmor profile an unprivileged user namespace needs.';
  if ($BwrapBinary === FALSE && count($bwrapReasons) > 0) warningEntry('Bubblewrap could not build a sandbox'.($probeAsAccount ? ' as '.$ApacheUser : '').'. '.implode(' ', $bwrapReasons).$commandHint);
  if ($Verbose) logEntry('Bubblewrap Sandbox Check: '.($BwrapBinary === FALSE ? 'FAILED, Reason: '.rtrim(implode(' ', $bwrapReasons), '.') : 'PASSED, Using: '.$SandboxLauncher.', Scratch: '.($ScratchMode === '' ? 'NOT HELD' : $ScratchMode).($ProcFlags === $sharedProc ? ', /proc: SHARED' : '')).'.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $commandHint, $bwrapReasons, $refusedReasons, $refusedReason, $candidateBinaries, $bwrapOutput, $lockOutput, $sizeOutput, $locatedBinary, $privateBinary, $candidateBinary, $bwrapCommand, $candidateLabel, $probeArguments, $ownProc, $sharedProc, $procChoice, $lockCommand, $sizeCommand, $userNamespaceLock, $userNamespaceLocks, $bwrapExitCode, $copyExitCode, $lockExitCode, $sizeExitCode, $probeAsAccount, $copyIsTried, $privateIsSafe, $copyIsJudged);
  return array($BwrapBinary, $SandboxLauncher, $ProbeWasInterrupted, $LauncherMakesUserNamespace, $ScratchMode, $ProcFlags); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to confirm this server can actually isolate a dependency invocation.
// / Returns the absolute path of a WORKING bubblewrap binary, or FALSE.
// / A path is returned ONLY when a real sandbox was launched successfully.
// / It asks verifySandboxLauncher(), which also says how the sandbox was built.
// / A caller that builds a command asks that function instead, because the launcher is what the command runs.
// / Nothing in this application calls it, & it is kept for anything built on the Engine that does.
function verifyBwrap() {
  // / Set variables.
  global $EnableMemoryProtection;
  $BwrapBinary = FALSE;
  $sandboxLauncher = '';
  list ($BwrapBinary, $sandboxLauncher) = verifySandboxLauncher();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sandboxLauncher);
  return $BwrapBinary; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to assemble the binds that put a calling pipeline's own files in place of host files.
// / Accepts the profile name & the read only resource the call carries, in that order.
// / Returns the flags as a string, which may be empty.
// / A profile declares Overlays as host paths, each naming the file within the call's read only
// / resource that takes its place inside the namespace, & only there. The host file is never
// / touched. Each pipeline passes its own resource, so each pipeline's policy is the one its own
// / conversions see, & two pipelines that need different policies for one tool each get theirs.
// / A host path that is not a plain file here is skipped, because a bind needs somewhere to land,
// / & so is one reached through a link, because a link may lead somewhere the namespace does not
// / show & bubblewrap would then refuse the whole sandbox. A name that is not a plain file inside
// / the resource is skipped too.
// / These are emitted after the profile's own binds, so a host path the profile shows is covered,
// / & one it does not show, as the tesseract profile shows no ImageMagick folder, is made inside the
// / namespace to hold the pipeline's file.
function sandboxOverlayFlags($sandboxProfile, $readOnlyResourcePath) {
  // / Set variables.
  global $EngineSandboxProfiles, $EnableMemoryProtection;
  $OverlayFlags = '';
  $cleanProfile = strtolower(trim((string)$sandboxProfile));
  $sandboxProfiles = (isset($EngineSandboxProfiles) && is_array($EngineSandboxProfiles)) ? $EngineSandboxProfiles : array();
  $resourcePath = rtrim(trim((string)$readOnlyResourcePath), DIRECTORY_SEPARATOR);
  $hostPath = $resourceName = $overlayPath = '';
  if ($resourcePath !== '' && is_dir($resourcePath) && isset($sandboxProfiles[$cleanProfile]['Overlays']) && is_array($sandboxProfiles[$cleanProfile]['Overlays'])) {
    foreach ($sandboxProfiles[$cleanProfile]['Overlays'] as $hostPath => $resourceName) {
      $overlayPath = $resourcePath.DIRECTORY_SEPARATOR.(string)$resourceName;
      if ((string)$resourceName === '' or strpos((string)$resourceName, '..') !== FALSE or substr((string)$resourceName, 0, 1) === DIRECTORY_SEPARATOR) continue;
      if (substr((string)$hostPath, 0, 1) !== DIRECTORY_SEPARATOR or !is_file((string)$hostPath) or (string)@realpath((string)$hostPath) !== (string)$hostPath) continue;
      if (is_file($overlayPath) && !is_link($overlayPath)) $OverlayFlags = $OverlayFlags.' --ro-bind '.escapeshellarg($overlayPath).' '.escapeshellarg((string)$hostPath); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanProfile, $sandboxProfiles, $resourcePath, $hostPath, $resourceName, $overlayPath, $sandboxProfile, $readOnlyResourcePath);
  return $OverlayFlags; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide whether a conversion is refused when no sandbox can be built.
// / Accepts nothing. Returns TRUE when a sandbox is required.
// /
// / In a container --Require Sandbox On Docker-- decides & --Require Sandbox-- is not read.
// / Anywhere else --Require Sandbox-- decides & --Require Sandbox On Docker-- is not read.
// / sandboxCommand(), the operating environment check & -v all ask this one function, so none of them can disagree.
function sandboxIsRequired() {
  // / Set variables.
  global $RequireSandbox, $RequireSandboxOnDocker, $RunningInContainer;
  $SandboxIsRequired = !empty($RunningInContainer) ? (bool)$RequireSandboxOnDocker : (bool)$RequireSandbox;
  return $SandboxIsRequired; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the sandbox profiles whose tool is never run without a sandbox.
// / Accepts nothing. Returns the names, lowercase, in the order the application declared them.
// / A profile says so with RequireSandbox set to TRUE. A value that is not TRUE is not a request.
// / One whose pipeline builds a sandbox of its own & refuses by itself is named in the contract's $EngineOwnSandboxes, from HRConvert2 v4.5.1.
// / Its tool reads a file an upload names, or runs code one carries, & nothing passed with its command stops that.
// / --Require Sandbox-- & --Require Sandbox On Docker-- accept the risk of a tool's own bugs, & this is no bug, so they do not decide it.
// / sandboxCommand(), the operating environment check & -v all ask this one function, as they ask sandboxIsRequired().
function sandboxRequiredProfiles() {
  // / Set variables.
  global $EngineSandboxProfiles, $EngineOwnSandboxes, $EnableMemoryProtection;
  $RequiredProfiles = array();
  $sandboxProfiles = (isset($EngineSandboxProfiles) && is_array($EngineSandboxProfiles)) ? $EngineSandboxProfiles : array();
  $ownSandboxes = (isset($EngineOwnSandboxes) && is_array($EngineOwnSandboxes)) ? $EngineOwnSandboxes : array();
  $profileName = '';
  $profileRecord = array();
  foreach ($sandboxProfiles as $profileName => $profileRecord) if ((is_array($profileRecord) && isset($profileRecord['RequireSandbox']) && $profileRecord['RequireSandbox'] === TRUE) or in_array($profileName, $ownSandboxes, TRUE)) $RequiredProfiles[] = strtolower(trim((string)$profileName));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RequiredProfiles is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $sandboxProfiles, $ownSandboxes, $profileName, $profileRecord);
  return $RequiredProfiles; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list the errors that say something was refused for want of a sandbox, as the settings stand, from HRConvert2 v4.5.1.
// / Accepts nothing. Returns the numbers, each once & in order, which is an empty list where the application's contract names none.
// / The contract's $EngineSandboxRefusals names, for each sandbox profile, the errors its tool's refusal is raised as. Where a sandbox is required every
// / profile's count, & where a setting has tools run without one only those of a profile that is never run so. -v prints them, so an error a page or a
// / log gives is found beside its cause. They are no field of the profile, because a dependency is approved under its profile & no tool runs otherwise for them.
function sandboxRefusalNumbers() {
  // / Set variables.
  global $EngineSandboxRefusals, $EnableMemoryProtection;
  $RefusalNumbers = array();
  $sandboxRefusals = (isset($EngineSandboxRefusals) && is_array($EngineSandboxRefusals)) ? $EngineSandboxRefusals : array();
  $requiredProfiles = array();
  $profileName = '';
  $profileNumbers = $errorNumber = NULL;
  $sandboxIsRequired = sandboxIsRequired();
  $requiredProfiles = sandboxRequiredProfiles();
  foreach ($sandboxRefusals as $profileName => $profileNumbers) if (is_array($profileNumbers) && ($sandboxIsRequired or in_array(strtolower(trim((string)$profileName)), $requiredProfiles, TRUE)))
    foreach ($profileNumbers as $errorNumber) if ((int)$errorNumber > 0 && !in_array((int)$errorNumber, $RefusalNumbers, TRUE)) $RefusalNumbers[] = (int)$errorNumber;
  sort($RefusalNumbers);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RefusalNumbers is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $sandboxRefusals, $requiredProfiles, $profileName, $profileNumbers, $errorNumber, $sandboxIsRequired);
  return $RefusalNumbers; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to assemble the binds that give a sandbox the Engine's own identity, from v4.3.0.
// / Accepts whether the launcher makes the user namespace itself, as verifySandboxLauncher() answers it.
// / Returns whether a tool sees the Engine's own identity & none of the host's, the flags, & a sentence saying what it sees, in that order.
// / A dependency looks up the account it runs as, & LibreOffice aborts without one, so a sandbox has always shown a passwd & a group.
// / Until v4.3.0 they were the host's, with the host's machine-id & host name, & Calibre copied the host's passwd into a book an EPUB
// / named it in. A tool now sees the passwd, group & machine-id in Resources/Engine/Sandbox, & runs as the one account they name,
// / sandbox, 1000, & its host is named sandbox.
// / An account can be chosen only where the launcher makes the user namespace itself, as bubblewrap 0.8 & later does, because --uid
// / needs --unshare-user. Elsewhere a tool runs as the web server's account, which only the host's passwd names, so it is shown the
// / host's passwd & group, as before, & -v says so. The machine-id & the host name are the Engine's either way.
// / A file missing from Resources/Engine/Sandbox is warned of & the host's is shown in its place, so a conversion still runs.
// / The account's flags are sandboxAccountFlags()'s, from v5.0.0, so sandboxCommand() can take them away for a profile mapping to root.
function sandboxIdentityFlags($launcherMakesUserNamespace) {
  // / Set variables.
  global $InstLoc, $DirSep, $ApacheUser, $EnableMemoryProtection;
  $IdentityIsOwn = FALSE;
  $IdentityFlags = $IdentityReason = '';
  $identityFolder = $identityName = $accountFlags = '';
  $missingFiles = array();
  $accountIsOwn = $machineIsOwn = FALSE;
  $sandboxAccount = 0;
  list ($sandboxAccount, $accountFlags) = sandboxAccountFlags();
  $identityFolder = rtrim((string)$InstLoc, $DirSep).$DirSep.'Resources'.$DirSep.'Engine'.$DirSep.'Sandbox';
  foreach (array('passwd', 'group', 'machine-id') as $identityName) if (!is_file($identityFolder.$DirSep.$identityName) or !is_readable($identityFolder.$DirSep.$identityName)) $missingFiles[] = $identityName;
  if (count($missingFiles) > 0) warningEntry('The Engine\'s own '.implode(', ', $missingFiles).' for a sandbox could not be read from '.$identityFolder.', so a sandbox shows the host\'s in place of each.');
  $accountIsOwn = ((bool)$launcherMakesUserNamespace && !in_array('passwd', $missingFiles, TRUE) && !in_array('group', $missingFiles, TRUE));
  $machineIsOwn = !in_array('machine-id', $missingFiles, TRUE);
  // / --unshare-all always makes the namespace the host name lives in, so the host name is the Engine's in every sandbox.
  $IdentityFlags = ' --hostname sandbox';
  if ($accountIsOwn) $IdentityFlags = $IdentityFlags.$accountFlags
    .' --ro-bind '.escapeshellarg($identityFolder.$DirSep.'passwd').' /etc/passwd'
    .' --ro-bind '.escapeshellarg($identityFolder.$DirSep.'group').' /etc/group';
  else $IdentityFlags = $IdentityFlags.' --ro-bind-try /etc/passwd /etc/passwd --ro-bind-try /etc/group /etc/group';
  if ($machineIsOwn) $IdentityFlags = $IdentityFlags.' --ro-bind '.escapeshellarg($identityFolder.$DirSep.'machine-id').' /etc/machine-id';
  else $IdentityFlags = $IdentityFlags.' --ro-bind-try /etc/machine-id /etc/machine-id';
  $IdentityIsOwn = ($accountIsOwn && $machineIsOwn);
  if ($IdentityIsOwn) $IdentityReason = 'a tool runs as sandbox, '.$sandboxAccount.', & sees none of the host\'s accounts, its machine-id or its name.';
  else if (!$accountIsOwn && !(bool)$launcherMakesUserNamespace) $IdentityReason = 'a tool runs as '.$ApacheUser.' & sees the host\'s passwd & group, because bubblewrap here cannot make a user namespace of its own. Bubblewrap 0.8 & later can.';
  else $IdentityReason = 'a tool sees the host\'s '.implode(', ', $missingFiles).', because '.$identityFolder.' is missing '.(count($missingFiles) === 1 ? 'it' : 'them').'.';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $identityFolder, $identityName, $accountFlags, $missingFiles, $accountIsOwn, $machineIsOwn, $sandboxAccount, $launcherMakesUserNamespace);
  return array($IdentityIsOwn, $IdentityFlags, $IdentityReason); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the account a sandbox runs its tool as, from v5.0.0.
// / Accepts nothing. Returns the account's number & the bubblewrap flags choosing it, in that order.
// / The number matches the one account Resources/Engine/Sandbox's passwd & group name besides root & nobody, sandbox, & is the only
// / one the namespace maps. sandboxIdentityFlags() names it, & sandboxCommand() takes the flags away for a profile mapping to root,
// / because bubblewrap 0.9 warns where --uid or --gid is given twice, & that warning reached the output of every MeshLab conversion.
function sandboxAccountFlags() {
  // / Set variables.
  $AccountNumber = 1000;
  $AccountFlags = ' --uid '.$AccountNumber.' --gid '.$AccountNumber;
  return array($AccountNumber, $AccountFlags); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether the last command sandboxCommand() returned runs in a sandbox, from v5.0.0.
// / Accepts the answer, which sandboxCommand() alone passes, or nothing, to ask. Returns the answer.
// / sandboxCommand() limits every command it lets run, sandboxed or not, so the command it returns is never the one it was
// / handed, & comparing the two says nothing. A caller that builds its command differently where no sandbox was built,
// / as the shared LibreOffice module does, asks this straight after sandboxCommand() returns.
// / A refused command is never a sandboxed one, & nothing is sandboxed until sandboxCommand() has said so.
// / A sandbox a pipeline builds for itself, as Scad's does, is not sandboxCommand()'s, & this says nothing of it.
function sandboxWasBuilt($builtAnswer = NULL) {
  // / Set variables.
  global $EnableMemoryProtection;
  // / The answer survives the call, so a caller reads what sandboxCommand() set.
  // / It is never purged, because purging a static empties it. It holds one boolean & nothing secret.
  static $lastAnswer = FALSE;
  $SandboxWasBuilt = FALSE;
  if ($builtAnswer !== NULL) $lastAnswer = ($builtAnswer === TRUE);
  $SandboxWasBuilt = $lastAnswer;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $builtAnswer);
  return $SandboxWasBuilt; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether the last command sandboxCommand() was handed was refused for want of a sandbox, from HRConvert2 v4.5.1.
// / Accepts the answer, which sandboxCommand() alone passes, or nothing, to ask. Returns the answer.
// / A fetch tells its caller only that nothing was fetched, & a caller that must say why asks this straight after.
// / A command refused for the folder it was to write in was not refused for this, & sandboxCommand() has said so.
function sandboxWasRefused($refusedAnswer = NULL) {
  // / Set variables.
  global $EnableMemoryProtection;
  // / The answer survives the call, as sandboxWasBuilt()'s does, & is never purged, because purging a static empties it.
  static $lastAnswer = FALSE;
  $SandboxWasRefused = FALSE;
  if ($refusedAnswer !== NULL) $lastAnswer = ($refusedAnswer === TRUE);
  $SandboxWasRefused = $lastAnswer;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $refusedAnswer);
  return $SandboxWasRefused; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The folders tools write in, from HRConvert2 v4.5.1. Purple_Team WO-0026 & NCR-0073.
// / Every tool the Engine runs for a file writes in a folder of its own. makeToolFolder() makes it, handToolFolder() hands it to one run, &
// / removeToolFolder() takes it away once that run has ended, with whatever the tool left that nothing took out of it.
// / Three things make that hold a tool that has been taken over. It may write in its folder & in nothing above it. The folder is new for each run,
// / so it finds nothing an earlier run left & leaves nothing for a later one. No other tool may write in the folder that holds it.
// / sandboxCommand() hands a tool no other folder, so a pipeline that names one itself, the session's or a shared one among them, is refused, & a
// / tool that only reads is handed none. Until v4.5.1 each pipeline named the folder its tool wrote in, & 16 of them named the session's own.
// / $ToolFolders holds each folder this process made & has not removed, by its path, with whether a run was handed it & the process that made it.
// / Each is held, as holdFolder() says, from before it is there until it is gone.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep a folder of this process's as one a tool may be handed, from HRConvert2 v4.5.1.
// / Accepts the folder's path. Returns whether it is held.
// / It is held as holdFolder() says, so the sweep can tell a folder that is worked in from one whose maker was killed, as toolFolderIsHeld() does.
// / The lock is closed in every program this process starts, so a tool that outlives its maker keeps nothing held.
// / Where the filesystem takes no such lock the folder is kept all the same, & the sweep goes by its age.
function noteToolFolder($folderPath) {
  // / Set variables.
  global $ToolFolders, $Verbose, $EnableMemoryProtection;
  $FolderIsHeld = $holdIsKnown = FALSE;
  if (!isset($ToolFolders) or !is_array($ToolFolders)) $ToolFolders = array();
  // / The sweep takes the lock for a moment to see whether it is free, so one that is held is asked for again until that moment is over.
  list ($holdIsKnown, $FolderIsHeld) = holdFolder($folderPath, FALSE, 1);
  $ToolFolders[(string)$folderPath] = array('Handed' => FALSE, 'Maker' => getmypid());
  if ($Verbose && !$FolderIsHeld) logEntry('The folder '.basename((string)$folderPath).' could not be held, so the sweep goes by its age.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $holdIsKnown, $folderPath);
  return $FolderIsHeld; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a folder for one run of one tool, from HRConvert2 v4.5.1.
// / Accepts the folder it goes in & a short word naming what it is for, in that order. Returns whether it was made & its path, in that order. The
// / path is empty where none was made.
// / An empty first argument makes it in the day's folder, which holds every session of that day & is handed to no tool. It is on the disk the
// / sessions are on, so a file made there takes its name in a session without being copied. A signed in user's files are kept elsewhere, & may be
// / on another disk, & theirs is made there too. The sweep takes a day's folder no session is in, so that is made where it is not there, & again
// / where the sweep took it in between.
// / The folder is new, only the account running this can open it, & its name begins with a dot & ends in sixteen random hex digits. A name that is
// / taken is never reused, because mkdir refuses one, so nothing another run left is ever written into.
// / None is made where a tool may still write, so one asked for inside a folder a run was handed is refused. A warning says why there is none.
// / What is left of them as this process ends goes with it, as removeToolFoldersLeft() says.
function makeToolFolder($holdingFolder, $folderPurpose) {
  // / Set variables.
  global $ConvertLoc, $SesHash, $PermissionLevels, $ToolFolders, $ToolFoldersAreWatched, $EnableMemoryProtection;
  $FolderWasMade = FALSE;
  $ToolFolder = '';
  $parentFolder = $cleanPurpose = $candidateFolder = $notedFolder = '';
  $notedRecord = array();
  $parentIsDay = $parentIsHanded = FALSE;
  $attemptNumber = 0;
  $parentIsDay = ((string)$holdingFolder === '');
  $parentFolder = ($parentIsDay ? rtrim((string)$ConvertLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.(string)$SesHash : rtrim((string)$holdingFolder, DIRECTORY_SEPARATOR));
  $cleanPurpose = (string)preg_replace('/[^a-z]/', '', strtolower((string)$folderPurpose));
  if ($cleanPurpose === '') $cleanPurpose = 'work';
  if (isset($ToolFolders) && is_array($ToolFolders)) foreach ($ToolFolders as $notedFolder => $notedRecord) if ($notedRecord['Handed'] && strpos($parentFolder.DIRECTORY_SEPARATOR, $notedFolder.DIRECTORY_SEPARATOR) === 0) $parentIsHanded = TRUE;
  if ($parentIsHanded) warningEntry('A folder for '.$cleanPurpose.' was not made, because a tool may write in the folder it was to go in.');
  else for ($attemptNumber = 0; $attemptNumber < 3 && !$FolderWasMade; $attemptNumber++) {
    if ($parentIsDay) {
      clearstatcache(TRUE, $parentFolder);
      if (!is_dir($parentFolder)) @mkdir($parentFolder, $PermissionLevels); }
    redeclare($candidateFolder, $parentFolder.DIRECTORY_SEPARATOR.'.'.$cleanPurpose.'-'.bin2hex(random_bytes(8)));
    $FolderWasMade = @mkdir($candidateFolder, 0700); }
  if ($FolderWasMade) {
    $ToolFolder = $candidateFolder;
    noteToolFolder($ToolFolder);
    if (empty($ToolFoldersAreWatched)) {
      register_shutdown_function('removeToolFoldersLeft');
      $ToolFoldersAreWatched = TRUE; } }
  else if (!$parentIsHanded) warningEntry('A folder for '.$cleanPurpose.' could not be made in '.$parentFolder.', so what was to be made in it was not.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $parentFolder, $cleanPurpose, $candidateFolder, $notedFolder, $notedRecord, $parentIsDay, $parentIsHanded, $attemptNumber, $holdingFolder, $folderPurpose);
  return array($FolderWasMade, $ToolFolder); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hand a folder to one run of a tool, from HRConvert2 v4.5.1.
// / Accepts the folder's path. Returns TRUE where the run may write there. Where it may not, a warning says why, & nothing is to be run.
// / A folder is handed once. The next run is handed another, or the new one renewToolFolder() makes at its path.
// / One that holds another run's folder is not handed, because the tool could put something else in that one's place.
// / A folder the Engine did not make, as a session's own or one every conversion shares, is never handed.
// / sandboxCommand() asks this for every command that writes. A pipeline that builds its own sandbox, as Scad's does, asks it for its own.
function handToolFolder($folderPath) {
  // / Set variables.
  global $ToolFolders, $EnableMemoryProtection;
  $FolderWasHanded = FALSE;
  $cleanFolder = $notedFolder = $handingFault = '';
  $cleanFolder = rtrim((string)$folderPath, DIRECTORY_SEPARATOR);
  clearstatcache(TRUE, $cleanFolder);
  if (!isset($ToolFolders) or !is_array($ToolFolders) or !isset($ToolFolders[$cleanFolder])) $handingFault = 'the Engine did not make it for that run';
  else if ($ToolFolders[$cleanFolder]['Handed']) $handingFault = 'an earlier run was handed it';
  else if (is_link($cleanFolder) or !is_dir($cleanFolder)) $handingFault = 'it is not there as a folder any more';
  else foreach (array_keys($ToolFolders) as $notedFolder) if (strpos((string)$notedFolder, $cleanFolder.DIRECTORY_SEPARATOR) === 0) $handingFault = 'it holds the folder of another run';
  if ($handingFault === '') $FolderWasHanded = $ToolFolders[$cleanFolder]['Handed'] = TRUE;
  else warningEntry('A tool was not run, because the folder it was to write in is not one of its own. It was '.$cleanFolder.', & '.$handingFault.'. A pipeline has its tools write in a folder makeToolFolder() made for that run, & nowhere else.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanFolder, $notedFolder, $handingFault, $folderPath);
  return $FolderWasHanded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the next run a new folder at the path the last one had, from HRConvert2 v4.5.1.
// / Accepts the folder's path & the names in it the next run is given again, in that order. Returns whether the next run may be handed what is there.
// / A command that names the folder runs again as it is, & finds a folder made for it that holds those names & nothing else the last run left.
// / Only a plain file or a folder is carried over, & each is moved by its name, so nothing is opened & a link is left behind.
// / Another folder is made first & takes the path once the last one is gone, so the path never leads to a folder with something in it that was
// / not asked for. Where that cannot be done it is warned about, & nothing more may be run there.
// / A folder makeToolFolder() did not make is nothing of this function's & is left as it is.
// / The listener is asked for the command's time again, because it is about to run once more. limitCommand() asked for it as the command was built.
function renewToolFolder($folderPath, $carriedNames = array()) {
  // / Set variables.
  global $ToolFolders, $CommandRuntime, $EnableMemoryProtection;
  $FolderIsReady = FALSE;
  $cleanFolder = $newFolder = $carriedName = '';
  $folderWasMade = FALSE;
  $carriedStatus = array();
  $cleanFolder = rtrim((string)$folderPath, DIRECTORY_SEPARATOR);
  if (!isset($ToolFolders) or !is_array($ToolFolders) or !isset($ToolFolders[$cleanFolder])) $FolderIsReady = TRUE;
  else list ($folderWasMade, $newFolder) = makeToolFolder(dirname($cleanFolder), 'next');
  if ($folderWasMade) {
    foreach ((array)$carriedNames as $carriedName) {
      if (!is_string($carriedName) or $carriedName === '' or basename($carriedName) !== $carriedName) continue;
      clearstatcache(TRUE, $cleanFolder.DIRECTORY_SEPARATOR.$carriedName);
      redeclare($carriedStatus, @lstat($cleanFolder.DIRECTORY_SEPARATOR.$carriedName));
      if (is_array($carriedStatus) && in_array((int)$carriedStatus['mode'] & 0170000, array(0100000, 0040000), TRUE)) @rename($cleanFolder.DIRECTORY_SEPARATOR.$carriedName, $newFolder.DIRECTORY_SEPARATOR.$carriedName); }
    // / What says a folder is held goes by the folder's name, so the path it is to have is held first, & the one it had is let go of after.
    if (removeToolFolder($cleanFolder)) {
      noteToolFolder($cleanFolder);
      $FolderIsReady = @rename($newFolder, $cleanFolder);
      if (!$FolderIsReady) removeToolFolder($cleanFolder); }
    if ($FolderIsReady) {
      letGoOfFolder($newFolder);
      unset($ToolFolders[$newFolder]); }
    else removeToolFolder($newFolder); }
  if ($FolderIsReady) renewOperationBudget((int)($CommandRuntime ?? 0));
  else warningEntry('No new folder could be made in the place of '.basename($cleanFolder).', so nothing more is run in it.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanFolder, $newFolder, $carriedName, $folderWasMade, $carriedStatus, $folderPath, $carriedNames);
  return $FolderIsReady; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away a folder a tool wrote in, & everything in it, from HRConvert2 v4.5.1.
// / Accepts the folder's path. Returns whether nothing is left at that path.
// / The Engine's cleanFiles() does the removal, & is held to the folder that holds this one, so a path it is handed cannot reach anything else.
// / A tool may have left a folder that nobody can open, or one inside another until no path is long enough to name the last, or something of it may still
// / run & write there. So where something is still there whatever runs in it is ended, openFolderTree() opens each folder in it, & it is asked once more.
// / A folder that is already gone counts as removed. One that could not be removed is warned about, & the sweep takes it later.
function removeToolFolder($folderPath) {
  // / Set variables.
  global $ToolFolders, $EnableMemoryProtection;
  $FolderWasRemoved = FALSE;
  $cleanFolder = $notedFolder = '';
  $cleanerWasAsked = FALSE;
  $cleanFolder = rtrim((string)$folderPath, DIRECTORY_SEPARATOR);
  clearstatcache(TRUE, $cleanFolder);
  if ($cleanFolder !== '' && is_dir($cleanFolder) && !is_link($cleanFolder)) {
    $cleanerWasAsked = TRUE;
    cleanFiles($cleanFolder, array(dirname($cleanFolder)));
    clearstatcache(TRUE, $cleanFolder);
    if (is_dir($cleanFolder)) {
      endToolFolderProcesses($cleanFolder);
      openFolderTree($cleanFolder);
      cleanFiles($cleanFolder, array(dirname($cleanFolder))); } }
  clearstatcache(TRUE, $cleanFolder);
  $FolderWasRemoved = (!file_exists($cleanFolder) && !is_link($cleanFolder));
  if ($cleanerWasAsked && !$FolderWasRemoved) warningEntry('The work folder '.basename($cleanFolder).' could not be removed, & the sweep will take it away later.');
  // / It is let go of only once it is gone, & each folder in it with it, so the sweep never takes one that is still being taken away.
  if (isset($ToolFolders) && is_array($ToolFolders)) foreach (array_keys($ToolFolders) as $notedFolder) if (strpos($notedFolder.DIRECTORY_SEPARATOR, $cleanFolder.DIRECTORY_SEPARATOR) === 0) {
    letGoOfFolder($notedFolder);
    unset($ToolFolders[$notedFolder]); }
  letGoOfFolder($cleanFolder);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanFolder, $notedFolder, $cleanerWasAsked, $folderPath);
  return $FolderWasRemoved; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away every folder this process made for a tool & did not remove, as it ends, from HRConvert2 v4.5.1.
// / Accepts nothing. Returns whether none of them is left.
// / makeToolFolder() has PHP run this however the process ends, after a halt, a fault PHP ends a request for or a visitor who left. Nothing runs in a
// / process that is killed, & what one of those left is the sweep's, as cleanDataLocation() says.
// / A process this one started without replacing itself has these folders on its own list, & they are not its to remove.
// / Whatever still runs in one has nobody left to wait for it or to take what it makes, as a stream has whose request halts once it has begun, so
// / it is ended first. Until v4.5.1 a stream like that ran on, with nobody watching it, until its own time limit.
function removeToolFoldersLeft() {
  // / Set variables.
  global $ToolFolders, $EnableMemoryProtection;
  $NoneIsLeft = TRUE;
  $notedFolder = '';
  if (isset($ToolFolders) && is_array($ToolFolders)) foreach (array_keys($ToolFolders) as $notedFolder) if (isset($ToolFolders[$notedFolder]) && $ToolFolders[$notedFolder]['Maker'] === getmypid()) {
    endToolFolderProcesses($notedFolder);
    if (!removeToolFolder($notedFolder)) $NoneIsLeft = FALSE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $notedFolder);
  return $NoneIsLeft; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find the processes that were started with the name of a folder a tool writes in, from HRConvert2 v4.5.1.
// / Accepts the folder's path. Returns the number of each one that is still running.
// / The sandbox a tool runs in is started with the path of the folder it writes in, & runs for as long as the tool does. So is a tool that runs without
// / one. The folder's name is random, so no other command holds it.
function toolFolderProcesses($folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ProcessNumbers = array();
  $commandPath = $folderName = '';
  $folderName = basename((string)$folderPath);
  if ($folderName !== '') foreach ((array)glob('/proc/[0-9]*/cmdline') as $commandPath) if (strpos((string)@file_get_contents((string)$commandPath), $folderName) !== FALSE) $ProcessNumbers[] = (int)basename(dirname((string)$commandPath));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $commandPath, $folderName, $folderPath);
  return $ProcessNumbers; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to end whatever still runs in a folder a tool was handed, from HRConvert2 v4.5.1.
// / Accepts the folder's path. Returns whether nothing runs there any more. It is waited for, for five seconds at most.
// / Bubblewrap ends what is in a sandbox as whoever started it ends, but only once the sandbox is built. One whose starter is ended before that goes on
// / with nobody to end it, so each process is ended by its own number. Ending the first one inside a sandbox ends the rest.
// / This does not use sandboxCommand(), because it stops processes by their numbers, which only the host can.
function endToolFolderProcesses($folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NoneIsLeft = FALSE;
  $processNumbers = $killOutput = array();
  $attemptNumber = 0;
  for ($attemptNumber = 0; $attemptNumber < 50 && !$NoneIsLeft; $attemptNumber++) {
    $processNumbers = array_diff(toolFolderProcesses($folderPath), array(getmypid()));
    if ($processNumbers === array()) $NoneIsLeft = TRUE;
    else {
      exec('kill -9 '.implode(' ', $processNumbers).' 2>&1', $killOutput);
      usleep(100000); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $processNumbers, $killOutput, $attemptNumber, $folderPath);
  return $NoneIsLeft; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a folder a tool writes in is still worked in, from HRConvert2 v4.5.1.
// / Accepts the folder's path. Returns whether that is known & whether it is, in that order.
// / Its maker holds it for as long as that process runs, as holdFolder() says, on this server or on another that shares the data location, so a folder
// / nothing holds has lost its maker. The tool may still be running, because ending a process does not end what it started, so toolFolderProcesses() is asked as well.
// / Nothing is known of a folder no file says is held, or one on a filesystem that takes no such lock, & its age decides, as it did before.
function toolFolderIsHeld($folderPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HoldIsKnown = $FolderIsHeld = $lockIsOurs = FALSE;
  $folderLock = FALSE;
  // / The lock is asked for & given back at once, because all that is asked here is whether anybody has it.
  list ($HoldIsKnown, $lockIsOurs, $folderLock) = lockFolderHold($folderPath, TRUE, FALSE, 0);
  if ($folderLock !== FALSE) @fclose($folderLock);
  $FolderIsHeld = ($HoldIsKnown && !$lockIsOurs);
  if ($HoldIsKnown && !$FolderIsHeld) $FolderIsHeld = (toolFolderProcesses($folderPath) !== array());
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $lockIsOurs, $folderLock, $folderPath);
  return array($HoldIsKnown, $FolderIsHeld); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away the folders of runs that ended with nobody left to take them, from HRConvert2 v4.5.1.
// / Accepts the folder they are in & the account sweeping, in that order.
// / Returns the path of each one that is still worked in & whether each one that was due is gone, in that order.
// / A process that is killed takes nothing away, so what it was having made is left in the folder makeToolFolder() gave its tool. One such folder
// / is due once nothing holds it, as toolFolderIsHeld() says, & it has not changed for a minute, which is far longer than its maker takes to hold it.
// / How long ago it changed is what the kernel says of the folder itself, because a tool may give its folder any time it likes.
// / It is held alone while it is taken away, so whoever makes a folder of the same name then, as holdSessionName() may, waits until it is gone.
// / A folder beside a session is in the day's folder, & one a scanner writes in may be inside a session's, so the sweep asks for each.
function sweepToolFolders($holdingFolder, $sweeperUid) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HeldFolders = array();
  $EachIsGone = TRUE;
  $entryName = $entryPath = '';
  $entryStatus = array();
  $holdIsKnown = $folderIsHeld = FALSE;
  foreach ((array)@scandir((string)$holdingFolder) as $entryName) {
    // / A workflow's folder is named for its session's, so it is passed over even where that name is as long as a tool folder's.
    if (!is_string($entryName) or preg_match('/^\.(?!workflow-)[a-z]+-[0-9a-f]{16}$/D', $entryName) !== 1) continue;
    redeclare($entryPath, (string)$holdingFolder.DIRECTORY_SEPARATOR.$entryName);
    clearstatcache(TRUE, $entryPath);
    redeclare($entryStatus, @lstat($entryPath));
    if (!is_array($entryStatus) or ((int)$entryStatus['mode'] & 0170000) !== 0040000 or (int)$entryStatus['uid'] !== (int)$sweeperUid) continue;
    // / A tool may have closed the folder it was given, so that nobody can look in it. It is this account's, so it is opened again.
    if (((int)$entryStatus['mode'] & 0700) !== 0700) @chmod($entryPath, 0700);
    list ($holdIsKnown, $folderIsHeld) = toolFolderIsHeld($entryPath);
    if ($holdIsKnown && $folderIsHeld) $HeldFolders[] = $entryPath;
    else if ($holdIsKnown && time() - (int)$entryStatus['ctime'] > 60 && holdFolder($entryPath, TRUE, 0) === array(TRUE, TRUE) && !removeToolFolder($entryPath)) $EachIsGone = FALSE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $entryName, $entryPath, $entryStatus, $holdIsKnown, $folderIsHeld, $holdingFolder, $sweeperUid);
  return array($HeldFolders, $EachIsGone); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to wrap a dependency invocation in a bubblewrap sandbox.
// / Accepts a finished command, the real path of the input, the real path of the output,
// / & a boolean granting network access.
// / THE FOLDER THE OUTPUT GOES IN IS ONE makeToolFolder() MADE FOR THIS RUN, from HRConvert2 v4.5.1. The session's folder, a shared one & one an
// / earlier run was handed are each refused with a warning, whether or not a sandbox can be built, as handToolFolder() decides.
// / A tool that writes nothing is handed an empty output path, & then has no folder to write in at all but its own scratch.
// / Both paths must appear in the command exactly as escapeshellarg() rendered them,
// / because that is the form matched when they are rewritten for the namespace.
// / A path built any other way will not be matched & the command will refer to a location
// / that does not exist inside the sandbox.
// / Returns a permission boolean & a command string ready to run unmodified.
// / The boolean reports whether the command MAY RUN, not whether a sandbox was built.
// / A sandbox that was built returns TRUE with a bwrap command.
// / A sandbox that could not be built returns FALSE when sandboxing is required, so every
// / caller refuses without any caller needing to know why. The command it returns then is empty, from v5.1.8, so a caller that
// / forgot to ask whether it may run runs nothing.
// / A sandbox that could not be built returns TRUE with the command unsandboxed when
// / sandboxing is not required, & writes a warning naming the conversion as unprotected & what that costs.
// / Every command that may run is limited by limitCommand(), sandboxed or not, so the command returned is never
// / the one handed in. sandboxWasBuilt() says which a caller got, from v5.0.0.
// / A profile setting RequireSandbox is refused whenever no sandbox could be built, whatever the settings say,
// / because its tool reads a file an upload names, & a warning names the profile.
// / A refusal's warning ends with describeSandboxFix()'s sentence, from HRConvert2 v4.5.1, & the caller's own error ends with it as well.
// / A container blocks what bubblewrap needs unless it was started as describeContainerSandbox() says,
// / so a separate setting governs that case.
// / The directory holding the input is mounted read only at /in.
// / The directory holding the output is mounted writable at /out.
// / When both paths share a directory it is mounted once, writable, at /work.
// / Where there is no output nothing the tool may write is mounted, & it runs in /tmp.
// / Nothing else from the data location is visible inside the namespace.
// / The mounts are derived from the supplied paths, so the caller never names one.
// / Its /proc is its own wherever it may mount one, & the one it stands in, read only, where it may not, from v5.2.1, as
// / verifySandboxLauncher() found. Where root builds the sandbox, /proc/sys is bound read only over either.
// / Its scratch folders hold no more than the memory the conversion's type is allowed, & its own root & /dev are read only,
// / from v5.1.7. sandboxScratchFlags() & sandboxSealFlags() say why.
// / Network access is unshared unless requested, which closes every URL handler at once.
// / OpenSCAD does NOT use this. It needs a whole directory visible to resolve includes.
// / The sixth argument is a directory the command needs that is neither its input nor its output, bound read only.
// / A converter loading a module, a template or a profile from the installation reaches it only this way.
// / A caller with nothing to bind passes nothing & is unaffected.
// / A profile's Overlays are found in this directory, so a pipeline that carries its own policy passes the folder holding it.
// / The seventh argument is a set of environment variables the command needs, keyed by name.
// / A caller must never prefix them onto the command, because bwrap execs it without a shell.
// / A NAME=value prefix would be read as the name of a binary, & the failure would look like a missing program.
// / A value naming the read only resource is rewritten to its path inside the namespace.
// / An unsandboxed command takes the same variables through env, because nice or systemd-run in front of it runs its first word.
// / It takes those its profile sets the same way, from v5.1.8, because they are what its tool needs, sandboxed or not.
// / The eighth argument is a hosts file the application wrote, bound at /etc/hosts.
// / It is the ONLY name resolution a networked command is permitted. The application
// / resolves every name itself, inspects the address, & writes the approved pairs here.
// / A name absent from the file cannot resolve, because no resolver is bound either.
// / A redirect to an unapproved name therefore fails at lookup, & a certificate still
// / validates, because the tool connects by the real name & only the address was pinned.
function sandboxCommand($command, $inputPath, $outputPath, $allowNetwork, $sandboxProfile, $readOnlyResourcePath = '', $environmentVariables = array(), $pinnedHostsFile = '') {
  // / Set variables.
  global $Verbose, $ThrowSandboxWarning, $RunningAsRoot, $EngineSandboxProfiles, $EnableMemoryProtection;
  $CommandMayRun = FALSE;
  $bwrapBinary = $sandboxWasWanting = FALSE;
  // / This initializes TRUE rather than FALSE, because for this variable TRUE is the safe
  // / state. It is overwritten unconditionally below & the initial value is never read.
  $sandboxIsRequired = TRUE;
  // / The same is true of this one, for the same reason.
  $profileRequiresSandbox = TRUE;
  $SandboxedCommand = $networkFlag = $mountFlags = $workingDir = $profileFlags = $resourceFlags = $overlayFlags = $sandboxLauncher = $identityFlags = $accountFlags = '';
  $environmentFlags = $environmentPrefix = $environmentName = $environmentValue = $kernelSettingsFlag = '';
  $launcherMakesUserNamespace = $identityIsOwn = FALSE;
  $scratchMode = $sealFlags = $procFlags = '';
  $scratchFlags = ' --tmpfs';
  $scratchMegabytes = 0;
  $rewriteSearch = $rewriteReplace = array();
  $inputDir = $outputDir = $sandboxInput = $sandboxOutput = '';
  $sandboxAccount = 0;
  $accountAt = $outputIsGiven = FALSE;
  $folderIsItsOwn = TRUE;
  $outputIsGiven = ((string)$outputPath !== '');
  // / The launcher is what built the proving sandbox, so it is what builds this one. On a kernel that
  // / restricts unprivileged namespaces it is this application's own copy of bubblewrap.
  list ($bwrapBinary, $sandboxLauncher, , $launcherMakesUserNamespace, $scratchMode, $procFlags) = verifySandboxLauncher();
  // / The account, the machine & the host name a tool sees are the Engine's, from v4.3.0, & never the host's where the launcher allows it.
  list ($identityIsOwn, $identityFlags) = sandboxIdentityFlags($launcherMakesUserNamespace);
  // / A profile mapping its tool to root chooses that account itself, so the Engine's own is not chosen as well, from v5.0.0.
  // / Only the first occurrence is taken, which is where sandboxIdentityFlags() put it, ahead of every path it binds.
  if (sandboxProfileAsks($sandboxProfile, 'MapToRoot')) {
    list ($sandboxAccount, $accountFlags) = sandboxAccountFlags();
    $accountAt = strpos($identityFlags, $accountFlags);
    if ($accountAt !== FALSE) $identityFlags = substr_replace($identityFlags, '', $accountAt, strlen($accountFlags)); }
  // / A sandbox root builds is shown /proc/sys read only, bound over its /proc. A tool reads there & writes nothing there.
  if ($RunningAsRoot === TRUE) $kernelSettingsFlag = ' --ro-bind /proc/sys /proc/sys';
  // / The scratch folders hold no more than the memory the conversion's type is allowed, from v5.1.7. sandboxScratchFlags() says how,
  // / & answers with the launcher that does it. A command run without a sandbox has none of them.
  if ($bwrapBinary !== FALSE) list ($sandboxLauncher, $scratchFlags, $scratchMegabytes) = sandboxScratchFlags($sandboxLauncher, $sandboxProfile, $scratchMode);
  // / Collect the mounts this one dependency needs. Nothing else receives them.
  $profileFlags = sandboxProfileFlags($sandboxProfile, $scratchFlags, $scratchMegabytes);
  // / The files the calling pipeline carries in place of host files, such as its own policy.
  $overlayFlags = sandboxOverlayFlags($sandboxProfile, $readOnlyResourcePath);
  // / A container that CAN build a sandbox still gets one. This only decides what happens
  // / when it cannot.
  $sandboxIsRequired = sandboxIsRequired();
  // / A profile whose tool reads a file an upload names is never run without a sandbox, whatever the settings say.
  $profileRequiresSandbox = in_array(strtolower(trim((string)$sandboxProfile)), sandboxRequiredProfiles(), TRUE);
  // / Resolve each path to the directory holding it.
  // / The output file does not exist yet, so its directory is used rather than the file.
  $inputDir = dirname($inputPath);
  if ($outputIsGiven) $outputDir = dirname($outputPath);
  // / The folder a tool writes in is its own, or the command is refused below & nothing is run.
  if ($outputIsGiven) $folderIsItsOwn = handToolFolder($outputDir);
  // / Build the mounts & the paths the two files carry inside the namespace.
  // / One directory means one writable mount, because the output has to be written somewhere.
  // / Two directories means a read only input & a writable output, so a dependency that is
  // / exploited while parsing a hostile file cannot modify the file it came from.
  // / A tool with no output has the input alone, read only.
  if (!$outputIsGiven) {
    $workingDir = '/tmp';
    $mountFlags = ' --ro-bind '.escapeshellarg($inputDir).' /in';
    $sandboxInput = escapeshellarg('/in/'.basename($inputPath));
    $sealFlags = sandboxSealFlags(array('/in')); }
  else if ($inputDir === $outputDir) {
    $workingDir = '/work';
    $mountFlags = ' --bind '.escapeshellarg($outputDir).' /work';
    $sandboxInput = escapeshellarg('/work/'.basename($inputPath));
    $sandboxOutput = escapeshellarg('/work/'.basename($outputPath));
    $sealFlags = sandboxSealFlags(array('/work')); }
  else {
    $workingDir = '/out';
    $mountFlags = ' --ro-bind '.escapeshellarg($inputDir).' /in'
      .' --bind '.escapeshellarg($outputDir).' /out';
    $sandboxInput = escapeshellarg('/in/'.basename($inputPath));
    $sandboxOutput = escapeshellarg('/out/'.basename($outputPath));
    $sealFlags = sandboxSealFlags(array('/in', '/out')); }
  // / The rewrite pairs are built rather than assumed, because a pair is only correct when
  // / there is something to bind. escapeshellarg('') returns two quote characters, so an
  // / unconditional pair would search the command for an empty quoted argument & replace
  // / every one it found with nothing.
  // / Both forms are built & which one is used depends on whether bwrap is available.
  // / A sandboxed command takes --setenv & an unsandboxed one takes them through env.
  if (is_array($environmentVariables)) {
    foreach ($environmentVariables as $environmentName => $environmentValue) {
      $environmentPrefix = $environmentPrefix.$environmentName.'='.escapeshellarg((string)$environmentValue).' ';
      if (trim((string)$readOnlyResourcePath) !== '') $environmentValue = str_replace((string)$readOnlyResourcePath, '/res', (string)$environmentValue);
      $environmentFlags = $environmentFlags.' --setenv '.escapeshellarg($environmentName).' '.escapeshellarg((string)$environmentValue); } }
  $rewriteSearch = array(escapeshellarg($inputPath));
  $rewriteReplace = array($sandboxInput);
  if ($outputIsGiven) {
    array_push($rewriteSearch, escapeshellarg($outputPath));
    array_push($rewriteReplace, $sandboxOutput); }
  if (trim((string)$readOnlyResourcePath) !== '' && is_dir((string)$readOnlyResourcePath)) {
    $resourceFlags = ' --ro-bind '.escapeshellarg((string)$readOnlyResourcePath).' /res';
    array_push($rewriteSearch, escapeshellarg((string)$readOnlyResourcePath));
    array_push($rewriteReplace, escapeshellarg('/res')); }
  // / A command that would hand a tool any other folder to write in is a fault in the pipeline that asked, whatever this host can build. It has been
  // / warned about, & the command is not returned, so there is nothing to run.
  if (!$folderIsItsOwn) $SandboxedCommand = '';
  // / A sandbox that could not be built is a policy decision rather than a technical one.
  // / An operator who has deliberately accepted the risk gets the command & a warning.
  // / An operator who has not gets a refusal, & every caller already handles that.
  else if ($bwrapBinary === FALSE) {
    // / env runs unsandboxed, as the command it carries does here, & takes nothing but the variables the caller named & those the
    // / profile sets, each escaped. The profile's come last, because a sandbox is given them last & the last one named wins.
    foreach ((array)($EngineSandboxProfiles[strtolower(trim((string)$sandboxProfile))]['Environment'] ?? array()) as $environmentName => $environmentValue) {
      $environmentPrefix = $environmentPrefix.$environmentName.'='.escapeshellarg((string)$environmentValue).' '; }
    $SandboxedCommand = ($environmentPrefix === '' ? '' : 'env '.$environmentPrefix).$command;
    // / Each refusal names the one fix, from HRConvert2 v4.5.1, & never a setting that has a tool run without a sandbox, which is no fix.
    $sandboxWasWanting = ($profileRequiresSandbox or $sandboxIsRequired);
    if ($profileRequiresSandbox) warningEntry('No sandbox could be built & the '.strtolower(trim((string)$sandboxProfile)).' sandbox profile is never run without it, so a tool was not run. '.describeSandboxFix());
    else if ($sandboxIsRequired) warningEntry('No sandbox could be built & every tool is required to run in one, so a tool was not run. '.describeSandboxFix());
    else {
      $CommandMayRun = TRUE;
      if ($ThrowSandboxWarning) warningEntry('No sandbox could be built & a setting lets a tool run without one, so one runs unprotected. '.describeSandboxCost().' '.describeSandboxFix()); } }
  else {
    $CommandMayRun = TRUE;
    // / --unshare-all removes every namespace the command has no business holding.
    // / --share-net gives back ONLY the network, for the one caller that needs it.
    // / The network is shared & the resolver configuration is NOT. That is deliberate & it
    // / is a security boundary rather than an oversight.
    // / A tool given this application's resolver would resolve names for itself, at the
    // / moment of use, after the application had already inspected & approved the address.
    // / A name that answered one way to the inspection & another way to the tool is the
    // / whole of a DNS rebinding attack, & a redirect the tool follows on its own is the
    // / whole of a redirect based one.
    // / A namespace with a network & no resolver can reach an address it is given & cannot
    // / look one up. That is exactly the capability the application means to grant.
    if ($allowNetwork) {
      $networkFlag = ' --share-net';
      if (trim((string)$pinnedHostsFile) !== '' && is_file((string)$pinnedHostsFile)) $networkFlag = $networkFlag.' --ro-bind '.escapeshellarg((string)$pinnedHostsFile).' /etc/hosts'; }
    // / The rewrite is an exact match on the escaped paths rather than a pattern, so nothing
    // / else in the command can be altered by accident. Neither escaped path can appear
    // / inside the other's replacement, so a single pass is safe.
    $SandboxedCommand = $sandboxLauncher
      .' --unshare-all'.$networkFlag
      .' --die-with-parent'
      .' --new-session'
      .$resourceFlags
      .' --ro-bind /usr /usr'
      .' --ro-bind-try /lib /lib'
      .' --ro-bind-try /lib64 /lib64'
      .' --ro-bind-try /bin /bin'
      .' --ro-bind-try /sbin /sbin'
      .' --ro-bind-try /etc/alternatives /etc/alternatives'
      .' --ro-bind-try /etc/fonts /etc/fonts'
      .' --ro-bind-try /etc/ld.so.cache /etc/ld.so.cache'
      .' --ro-bind-try /etc/ssl/certs /etc/ssl/certs'
      // / /opt is not shown, from v4.3.0. Nothing every dependency needs is installed beneath it, & a profile names the folder of one
      // / that is.
      .$procFlags
      .$kernelSettingsFlag
      .' --dev /dev'
      .$scratchFlags.' /tmp'
      .$scratchFlags.' /run'
      // / A dependency resolves the running user with getpwuid() during startup & throws
      // / out of its configuration backend when the lookup fails. --unshare-all unshares
      // / the user namespace, so without a passwd & a group the lookup has nothing to read &
      // / LibreOffice aborts with Signal 6 before it opens a file. Both are the Engine's own
      // / where the launcher allows it, from v4.3.0, & so are the machine-id & the host name.
      .$identityFlags
      .' --ro-bind-try /etc/localtime /etc/localtime'
      // / --dev builds a minimal device tree with no /dev/shm, which several dependencies
      // / require for shared memory. A tmpfs is enough & stays inside the namespace.
      .$scratchFlags.' /dev/shm'
      .' --setenv HOME /tmp'
      // / Every writable location a dependency reaches for is pointed at the tmpfs.
      // / Nothing tries to create state outside the namespace & fail.
      .' --setenv XDG_RUNTIME_DIR /tmp'
      .' --setenv XDG_CONFIG_HOME /tmp/.config'
      .' --setenv XDG_CACHE_HOME /tmp/.cache'
      .' --setenv XDG_DATA_HOME /tmp/.local'
      // / The caller's variables come last, so a caller may override anything above.
      .$environmentFlags
      // / Headless rendering with no display server & no OpenCL probing.
      .$profileFlags
      // / A pipeline's own file covers the host's only after the profile has bound the host's.
      .$overlayFlags
      // / The sandbox's own root & /dev are read only from here, from v5.1.7, & sandboxSealFlags() says why. The folders the
      // / command was handed are bound after it, at mount points it has made, & the folder an upload is in is still bound last.
      .$sealFlags
      .$mountFlags
      .' --chdir '.$workingDir
      .' '
      // / The resource is rewritten alongside the input & the output when there is one,
      // / so a command naming it is corrected by the same single pass.
      .str_replace(
        $rewriteSearch,
        $rewriteReplace,
        $command);
    if ($Verbose) logEntry('Sandbox prepared for a dependency invocation.'); }
  // / Wrap whatever was built in its resource ceiling. This is applied to the sandbox
  // / rather than to the tool, so the ceiling covers bubblewrap & everything under it.
  // / An unsandboxed command is still limited, because the host deserves protection even
  // / when the administrator has turned the sandbox off.
  if ($CommandMayRun) $SandboxedCommand = limitCommand($SandboxedCommand, $sandboxProfile);
  // / A refused command is not handed back, so nothing runs it by mistake.
  else $SandboxedCommand = '';
  // / The answer is kept for a caller that builds its command differently where no sandbox was built, & so is whether that is why nothing may run.
  sandboxWasBuilt($CommandMayRun && $bwrapBinary !== FALSE);
  sandboxWasRefused($sandboxWasWanting);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sealFlags, $procFlags, $scratchFlags, $scratchMode, $scratchMegabytes, $pinnedHostsFile, $environmentFlags, $environmentPrefix, $environmentName, $environmentValue, $kernelSettingsFlag, $environmentVariables, $resourceFlags, $rewriteSearch, $rewriteReplace, $readOnlyResourcePath, $bwrapBinary, $sandboxLauncher, $launcherMakesUserNamespace, $identityIsOwn, $identityFlags, $accountFlags, $sandboxAccount, $accountAt, $overlayFlags, $sandboxIsRequired, $profileRequiresSandbox, $networkFlag, $mountFlags, $profileFlags, $workingDir, $inputDir, $outputDir, $sandboxInput, $sandboxOutput, $folderIsItsOwn, $outputIsGiven, $sandboxWasWanting, $command, $inputPath, $outputPath, $allowNetwork, $sandboxProfile);
  return array($CommandMayRun, $SandboxedCommand); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The Engine's own commands.
// / Every application of this shape needs the listener, the managers, setup, configuration, the pipelines, repair, cleaning & updates.
// / The kernel's runCommandLine() reads the command line, answers -v & -h, hands anything beginning --app to the application, & hands
// / every other command to runEngineCommandLine(), which runs it with dispatchEngineCommand() or reports it unrecognized.
// / A branch reads the application's name & entry point from the contract, & -fp reaches the repair through the declared provider.
// / It passes question three of ABOUT_ENGINE_CONTRACT.txt, because every command here needs the Engine.
// / The kernel refuses all of them before calling here when there is no Engine.
// / Until v4.2.4 the application read the command line, & answered -u & a mistake itself.
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the options --setup accepts, as rows of the help's table.
// / Accepts nothing. Returns an array of rows, each the option followed by the lines that describe it.
// / --setup on its own & --help-all both print these, from v5.1.7, so each option is described in one place.
function engineSetupOptionRows() {
  // / Set variables.
  $SetupOptionRows = array();
  $SetupOptionRows = array(
    array('--check-depends', 'Report the state of every dependency & approval.'),
    array('--install-depends', 'Install everything absent or too old.'),
    array('--update-depends', 'Upgrade everything already installed.'),
    array('--uninstall-depends', 'Remove a subsystem. Requires --subsystem.'),
    array('--detect-capabilities', 'Ask every installed tool what it can read & write.'),
    array('--output-supply-chain[=path]', 'Write a supply chain audit template.'),
    array('--install-service', 'Install the listener service, the Environment Manager timer', '& every timer the application asks for. No timer is enabled.'),
    array('--install-complete', 'Install '.engineApplicationName().' & every dependency.'),
    array('--reinstall-existing', 'Reinstall this installation in place.'),
    array('--subsystem=<Name>', 'Restrict the operation to one subsystem.'),
    array('-y, --yes', 'Skip the confirmation prompt.'));
  return $SetupOptionRows; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the options --config accepts, as rows of the help's table.
// / Accepts nothing. Returns an array of rows, each the option followed by the lines that describe it.
// / --config on its own walks every section, so --help-all is where these are listed, from v5.1.7.
function engineConfigOptionRows() {
  // / Set variables.
  $ConfigOptionRows = array();
  $ConfigOptionRows = array(
    array('--view', 'Display every setting, its value, its default & what it depends on.'),
    array('--repair', 'Restore only the settings that are absent or unreadable.'),
    array('--reset-all-defaults', 'Restore every setting this utility holds a default for.'),
    array('--reset-default-section=<Name>', 'Restore one section.'),
    array('--reset-default-variable=<Var>', 'Restore one setting.'),
    array('--backup=<path>', 'Copy config.php somewhere before changing anything.'),
    array('-y, --yes', 'Skip the confirmation prompt.'));
  return $ConfigOptionRows; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the options --pipeline accepts, as rows of the help's table.
// / Accepts nothing. Returns an array of rows, each the option followed by the lines that describe it.
// / --pipeline with no option it knows & --help-all both print these, from v5.1.7.
function enginePipelineOptionRows() {
  // / Set variables.
  $PipelineOptionRows = array();
  $PipelineOptionRows = array(
    array('--list', 'Every loaded pipeline with its kind, usage & version.'),
    array('--describe <Name>', 'One pipeline in full: what it reads, what it writes', '& what it cannot run without.'),
    array('--verify', 'Compare the pinned pipelines against those that loaded.'),
    array('--check-depends', 'Compare what each pipeline needs with the dependency manifest.'));
  return $PipelineOptionRows; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to indent rows of the help's table beneath the command they belong to.
// / Accepts the rows. Returns the same rows, each option indented by two spaces.
function indentHelpRows($helpRows) {
  // / Set variables.
  global $EnableMemoryProtection;
  $IndentedRows = array();
  $helpRow = array();
  foreach ((array)$helpRows as $helpRow) {
    $helpRow = array_values((array)$helpRow);
    if (isset($helpRow[0])) $helpRow[0] = '  '.(string)$helpRow[0];
    $IndentedRows[] = $helpRow; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $helpRow, $helpRows);
  return $IndentedRows; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to print rows of the help's table, each option in its column & what describes it beside it.
// / Accepts the rows. Returns the number of lines printed.
// / Every description begins at the same column, so -h, --help-all & a command's own list read as one table.
// / An option too long for its column is printed alone, & what describes it on the lines after, under the column.
function printHelpRows($helpRows) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $LinesPrinted = 0;
  $helpRow = $describingLines = array();
  $optionField = $describingLine = '';
  foreach ((array)$helpRows as $helpRow) {
    $helpRow = array_values((array)$helpRow);
    $optionField = '  '.(string)($helpRow[0] ?? '');
    $describingLines = array_slice($helpRow, 1);
    if ($describingLines === array()) $describingLines = array('');
    if (strlen($optionField) < 30) print(str_pad($optionField, 30).(string)array_shift($describingLines).$Lol);
    else print($optionField.$Lol);
    $LinesPrinted++;
    foreach ($describingLines as $describingLine) {
      print(str_repeat(' ', 30).(string)$describingLine.$Lol);
      $LinesPrinted++; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $helpRow, $describingLines, $optionField, $describingLine, $helpRows);
  return $LinesPrinted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the help's table: every command the Engine answers, by section, with what each takes.
// / Accepts whether every option of every command is wanted, as --help-all asks. Returns an array of sections, each keyed by its title
// / & holding rows, each the option followed by the lines that describe it, & whether every row holds both, in that order.
// / -h & --help-all print the same table, from v5.1.7. -h holds every command & the targets of -c, -u & -k, as it always did.
// / --help-all adds the options of --setup, --config & --pipeline beneath each, from the functions those commands print them with.
function engineHelpSections($showEveryOption) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HelpSections = $helpRows = $helpRow = array();
  $SectionsAreWhole = FALSE;
  $HelpSections['Information'] = array(
    array('-v, --version', 'Display version & dependency information.'),
    array('-h, --help', 'Display this message.'),
    array('--help-all', 'Display every option of every command, by section.'),
    array('--status', 'Report listener & resource budget state.'),
    array('--status --watch', 'Watch it live. Root or the web server user.', 'Ctrl-C ends it, & so does q & Enter.'));
  $HelpSections['Installation'] = array(array('-fp, --fix-permissions', 'Correct ownership, permissions & policy files.'));
  $HelpSections['Installation'][] = array('--setup', 'Install, check & audit dependencies.');
  if ($showEveryOption) $HelpSections['Installation'] = array_merge($HelpSections['Installation'], indentHelpRows(engineSetupOptionRows()));
  $HelpSections['Installation'][] = array('--config', 'Configure this installation without a text editor.');
  if ($showEveryOption) $HelpSections['Installation'] = array_merge($HelpSections['Installation'], indentHelpRows(engineConfigOptionRows()));
  $HelpSections['Installation'][] = array('--run-environment-manager', 'Run one Environment Manager pass. Root only.', 'It watches, & repairs only when config.php allows.');
  $HelpSections['Installation'][] = array('--rotate-secret', 'Replace the install secret. Every session ends.', 'Asks first. -y answers in advance. Root only.');
  $HelpSections['Updates'] = array(
    array('-u, --update', 'Update the application from the configured source.'),
    array('  -u', 'Install the target set in config.php.'),
    array('  -u=latest', 'Install the newest tagged release.'),
    array('  -u=edge', 'Install the current state of the default branch.', 'Not a release. Its version may match no release.'),
    array('  -u=v#.#.#', 'Install that tagged release, such as v3.6.8.', 'A partial version, such as v3.6, is refused.'));
  $HelpSections['Sessions'] = array(
    array('-c, --clean', 'Sweep expired sessions from both data locations.', 'Root or the web server user may sweep. Root hands the sweep to that user.'),
    array('  -c', 'Sweep using the configured Delete Threshold.'),
    array('  -c=<minutes>', 'Sweep sessions older than that many minutes.'),
    array('  -c=now', 'Sweep EVERY session, including sessions in use.', 'A user mid conversion loses their files.'));
  $HelpSections['Listener'] = array(
    array('-l, --listen', 'Start the resource listener.'),
    array('--run-core-manager', 'Run the listener in the foreground. For a service unit.'),
    array('-k, --kill', 'Stop the resource listener.'),
    array('  -k', 'Stop the listener & every manager it started.'),
    array('  -k <worker-id>', 'End one worker by budget token or process id.'),
    array('  --kill-all-workers', 'End EVERY tracked conversion in progress.', 'Every user mid conversion loses their files.'),
    array('  --kill-every-worker', 'End EVERY PHP process owned by the web server user.', 'Other applications on this host lose every session.'),
    array('  -y, --yes', 'Skip the confirmation prompt on the two above.'));
  $HelpSections['Accounts'] = array(
    array('--account --list', 'List every account. Root or the web server user.'),
    array('--account --add NAME EMAIL', 'Add a confirmed account & show its password once.'),
    array('--account --confirm NAME', 'Confirm an account\'s address for it.'),
    array('--account --disable NAME', 'Stop an account signing in & end its sign ins.'),
    array('--account --enable NAME', 'Let a disabled account sign in again.'),
    array('--account --admin NAME', 'Make an account an administrator\'s.'),
    array('--account --user NAME', 'Make an account an ordinary user\'s.'),
    array('--account --password NAME', 'Show a new password once & end its sign ins.'),
    array('--account --remove NAME', 'Remove an account & its user\'s files. Asks first.'));
  $HelpSections['Pipelines & workflows'] = array(array('--pipeline', 'Inspect & verify the installed pipelines. Any user may run it.'));
  if ($showEveryOption) $HelpSections['Pipelines & workflows'] = array_merge($HelpSections['Pipelines & workflows'], indentHelpRows(enginePipelineOptionRows()));
  $HelpSections['Pipelines & workflows'] = array_merge($HelpSections['Pipelines & workflows'], array(
    array('--workflow', 'List the workflow library & what is wrong with any of it.'),
    array('--workflow --check=FILE', 'Check a workflow file against this installation.'),
    array('--workflow --export=ID', 'Print a workflow from the library as a file a page can import.'),
    array('--workflow --install=FILE', 'Check a workflow & install it. Root only.'),
    array('--workflow --install-staged=ID', 'Install a workflow an administrator staged. Root only.'),
    array('--workflow --discard-staged=ID', 'Discard a staged workflow. Root hands it to the web server account.'),
    array('--workflow --remove=ID', 'Remove an installed workflow. Root only.')));
  // / The storage commands are listed only where the application keeps its libraries encrypted, from v5.1.0.
  if (encryptionIsOffered()) $HelpSections['Storage'] = array(
    array('--storage --encrypt', 'Encrypt what the libraries at the install or the user level hold.', 'Asks first. -y answers in advance. Root hands it to the web server account.'),
    array('--storage --encrypt NAME', 'Encrypt what one library at the install or the user level holds.'),
    array('--storage --keys', 'Print which data keys the libraries need. -fp runs it.'));
  $HelpSections['Development'] = array(
    array('--build --pins', 'Check every version pin against what ships.'),
    array('--build --pins --write', 'Rewrite every pin that differs. A developer step.'));
  // / The sanity check. A row with no option or nothing describing it would print a line that says nothing.
  $SectionsAreWhole = TRUE;
  foreach ($HelpSections as $helpRows) foreach ((array)$helpRows as $helpRow) if (!is_array($helpRow) || count($helpRow) < 2 || trim((string)$helpRow[0]) === '' || trim((string)$helpRow[1]) === '') $SectionsAreWhole = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $showEveryOption, $helpRows, $helpRow);
  return array($HelpSections, $SectionsAreWhole); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to display the list of supported command line arguments, which is what -h & --help-all print.
// / Accepts whether every option of every command is wanted, which --help-all asks for. Returns TRUE once the help has been printed.
// / Called by -h & --help, by a command line with no argument, by any unrecognized argument, & by --help-all from v5.1.7.
// / This is a summary & deliberately not a manual. Everything is documented at length in the Documentation folder, & this points there
// / rather than attempting to reproduce it.
// / The help is the Engine's, so every application prints the same one & none writes its own. What only the application knows comes from
// / the provider it names in $EngineHelpProvider, which returns Description, the line under its name, Arguments, its own lines listed after
// / the Engine's, Sections, its titled lines printed after the Engine's, & Address, the line printed last. Each is optional.
// / From v5.1.7 the arguments are one table, by section, & the application's own lines are a section of it, named after the application.
// / It was the application's showHelpInfo until v4.2.4. Without an Engine, the kernel's showKernelHelpInfo prints a short help instead.
function showHelpInfo($showEveryOption = FALSE) {
  // / Set variables.
  global $ApplicationName, $EngineApplicationVersion, $EngineHelpProvider, $Lol, $EnableMemoryProtection;
  $HelpInfoDisplayed = FALSE;
  $helpFunction = $entryPoint = $sectionTitle = $sectionLine = $helpAddress = '';
  $applicationHelp = $sectionLines = $helpSections = $helpRows = array();
  $linesPrinted = 0;
  $sectionsAreWhole = FALSE;
  $showEveryOption = ($showEveryOption === TRUE);
  // / The application is asked first. A provider that is named & missing is a warning, & the help is printed without what it would have added.
  $applicationHelp = array('Description' => '', 'Arguments' => array(), 'Sections' => array(), 'Address' => '');
  $helpFunction = (isset($EngineHelpProvider) && is_string($EngineHelpProvider)) ? trim($EngineHelpProvider) : '';
  if ($helpFunction !== '' && function_exists($helpFunction)) $applicationHelp = array_merge($applicationHelp, (array)$helpFunction());
  else if ($helpFunction !== '') warningEntry('A help provider named '.$helpFunction.' was declared & does not exist. The help carries nothing of the application\'s own.');
  $entryPoint = engineApplicationEntryPoint();
  $helpAddress = trim((string)$applicationHelp['Address']);
  list ($helpSections, $sectionsAreWhole) = engineHelpSections($showEveryOption);
  if (!$sectionsAreWhole) warningEntry('The help holds a row with no option or nothing to describe it, & is printed as it is.');
  print($Lol);
  print($ApplicationName.' '.ltrim((string)$EngineApplicationVersion, 'vV').$Lol);
  if (trim((string)$applicationHelp['Description']) !== '') print(trim((string)$applicationHelp['Description']).$Lol);
  print($Lol);
  print('Usage'.$Lol);
  print('  php '.$entryPoint.' [argument]'.$Lol);
  if (!$showEveryOption) print('  php '.$entryPoint.' --help-all   Lists every option of every command.'.$Lol);
  foreach ($helpSections as $sectionTitle => $helpRows) {
    print($Lol.$sectionTitle.$Lol);
    $linesPrinted += printHelpRows($helpRows); }
  // / The application's own arguments are its own section, after the Engine's, so an operator sees whose each command is.
  if ((array)$applicationHelp['Arguments'] !== array()) {
    print($Lol.$ApplicationName.$Lol);
    foreach ((array)$applicationHelp['Arguments'] as $sectionLine) print((string)$sectionLine.$Lol); }
  print($Lol);
  print('Notes'.$Lol);
  print('  Command line & web requests are mutually exclusive.'.$Lol);
  print('  A command line run starts no session.'.$Lol);
  print('  Listener commands require root or the web server user.'.$Lol);
  print('  -l requires --Enable Resource Awareness-- in config.php.'.$Lol);
  print('  Without a listener, conversions run without a resource budget.'.$Lol);
  print('  --Require Resource Awareness-- refuses them instead.'.$Lol);
  print('  -u requires --Enable Automatic Updates-- in config.php, which is off by default.'.$Lol);
  print('  -u keeps the previous installation & restores it if the new one fails validation.'.$Lol);
  print('  An option of --setup, --config or --pipeline is used WITH its command, never on its own.'.$Lol);
  foreach ((array)$applicationHelp['Sections'] as $sectionTitle => $sectionLines) {
    print($Lol);
    print((string)$sectionTitle.$Lol);
    foreach ((array)$sectionLines as $sectionLine) print((string)$sectionLine.$Lol); }
  print($Lol);
  if ($helpAddress !== '') print('  '.$helpAddress.$Lol.$Lol);
  // / A table that printed nothing is not a help, & is said to have failed.
  $HelpInfoDisplayed = ($linesPrinted > 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $helpFunction, $entryPoint, $sectionTitle, $sectionLine, $helpAddress, $applicationHelp, $sectionLines, $helpSections, $helpRows, $linesPrinted, $sectionsAreWhole, $showEveryOption);
  return $HelpInfoDisplayed; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to explain an argument nothing recognizes.
// / Accepts the argument that was typed & the map of options to their owning command, in that order.
// / Returns TRUE when the argument was an option belonging to a command.
// / An option typed on its own is the most common command line mistake there is, & telling an operator only that it is unrecognized sends
// / them looking for a typo that is not there. Naming the command it belongs to answers the question instead of restating it.
// / It was the application's until v4.2.4.
function reportUnrecognizedArgument($cliCommand, $subOptionOwners) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $ArgumentWasAnOption = $helpWasShown = FALSE;
  $owningCommand = '';
  if (isset($subOptionOwners[$cliCommand])) {
    $owningCommand = (string)$subOptionOwners[$cliCommand];
    $ArgumentWasAnOption = TRUE;
    print($Lol.$cliCommand.' is an option of '.$owningCommand.', not a command of its own.'.$Lol);
    print($Lol.'  sudo php '.engineApplicationEntryPoint().' '.$owningCommand.' '.$cliCommand.$Lol);
    // / --status on its own prints a report rather than its options.
    if ($owningCommand === '--status') print($Lol.'Run --help-all to list every option of every command.'.$Lol.$Lol);
    else print($Lol.'Run '.$owningCommand.' on its own to list every option it accepts.'.$Lol.$Lol); }
  else {
    print($Lol.'Unrecognized argument.'.$Lol);
    $helpWasShown = showHelpInfo(); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $helpWasShown, $owningCommand, $cliCommand, $subOptionOwners);
  return $ArgumentWasAnOption; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to update the application, which is what -u runs.
// / Accepts the target, which is empty, latest, edge or a version. Returns the exit status the command earned.
// / The updater is Setup Core's, loaded only for the command that needs it, as -fp & --setup load it.
// / It is root's alone, & dispatchEngineCommand() refuses it to anybody else before this is reached. It was the application's until v4.2.4.
function runEngineUpdateCommand($cliTarget) {
  // / Set variables.
  global $Lol, $RequiredSetupCoreVersion, $EnableMemoryProtection;
  $CommandStatus = 0;
  $setupIsAvailable = FALSE;
  $setupVersion = '';
  logEntry('Command line invocation. Performing an application update.');
  list ($setupIsAvailable, $setupVersion) = verifyCoreComponent('Setup Core', 'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'setupCore.php', 'SetupCoreVersion', $RequiredSetupCoreVersion);
  if (!$setupIsAvailable or !function_exists('updateApplication')) {
    $CommandStatus = 1;
    warningEntry('The Setup Core is unavailable, so no update was attempted.');
    print($Lol.'The Setup Core is unavailable, so no update was attempted. Run -v to see why.'.$Lol.$Lol); }
  else if (!updateApplication(strtolower($cliTarget))) $CommandStatus = 1;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $setupIsAvailable, $setupVersion, $cliTarget);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report which command each of the Engine's options belongs to.
// / Accepts nothing. Returns an array keyed by option & valued by the command that owns it.
// / An option typed on its own is the most common command line mistake there is.
// / reportUnrecognizedArgument() names the owning command from this map, because the
// / Engine is what knows which options its own commands take.
function engineSubOptionOwners() {
  // / Set variables.
  global $EnableMemoryProtection;
  $SubOptionOwners = array();
  $SubOptionOwners = array(
    '--check-depends' => '--setup', '--install-depends' => '--setup', '--install-deps' => '--setup',
    '--update-depends' => '--setup', '--uninstall-depends' => '--setup', '--output-supply-chain' => '--setup',
    '--detect-capabilities' => '--setup',
    '--install-complete' => '--setup', '--reinstall-existing' => '--setup', '--subsystem' => '--setup',
    '--install-service' => '--setup',
    '--reset-all-defaults' => '--config', '--reset-default-section' => '--config',
    '--reset-default-variable' => '--config', '--backup' => '--config', '--repair' => '--config',
    '--view' => '--config',
    // / --pipeline reaches into the components themselves, the way --setup reaches into
    // / dependencies & --config reaches into settings. Same shape, same place.
    // / --check-depends is --pipeline's too, & is named once, as --setup's, from v5.1.0. A key named twice keeps the second, so until
    // / then --check-depends typed on its own was said to be --pipeline's, where --setup --check-depends is the one that checks everything.
    '--list' => '--pipeline', '--describe' => '--pipeline', '--verify' => '--pipeline',
    // / --workflow reads, checks, exports & installs workflows, the way --pipeline reads pipelines.
    '--check' => '--workflow', '--export' => '--workflow', '--install' => '--workflow', '--install-staged' => '--workflow', '--discard-staged' => '--workflow', '--remove' => '--workflow',
    // / --storage encrypts what the libraries hold, & tells -fp which data keys they need, from v5.1.0.
    '--encrypt' => '--storage', '--keys' => '--storage',
    // / --status --watch is the looking glass, from v5.1.8.
    '--watch' => '--status');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $SubOptionOwners; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to refuse a command to a user who may not run it, & say how to run it.
// / Accepts the command, the user it was refused to & the warning to log, in that order.
// / Returns the exit status a refusal earns, which is 1.
// / Every root only command & every command for root & the web server account is refused this way with the same three lines,
// / so the wording lives here once. -u is one of them, from v4.2.4, when it became the Engine's.
function refuseCommandForUser($cliCommand, $cliWhoami, $refusalWarning) {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $RefusalStatus = 1;
  warningEntry((string)$refusalWarning);
  print($Lol.'The '.$cliCommand.' command is only available to root.'.$Lol);
  print('You are running as '.$cliWhoami.'.'.$Lol);
  print($Lol.'  sudo php '.engineApplicationEntryPoint().' '.$cliCommand.$Lol.$Lol);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cliCommand, $cliWhoami, $refusalWarning);
  return $RefusalStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --account, the administrator's command for accounts.
// / Accepts the argument list, the action & whether the operator confirmed in advance, in that order. Returns the exit status.
// / Every account & every user's files are the web server account's, & root never works inside a folder that account can change.
// / So root asks before a removal, because an administrator is at the terminal, & hands the command to that account with the answer given,
// / as it hands -k over. The arguments are handed as they were typed, each quoted for the shell.
// / The web server account loads the Authentication Core & the Authentication Manager, even where accounts are off, & runs it.
function runEngineAccountCommand($cliArguments, $cliTarget, $cliConfirmed) {
  // / Set variables.
  global $RunningAsRoot, $ApacheUser, $InstLoc, $Lol, $EnableMemoryProtection;
  $CommandStatus = 1;
  $actionIsConfirmed = $authenticationIsLoaded = $emailIsLoaded = $managerIsLoaded = FALSE;
  $handedCommand = $handedArgument = $managerVersion = $accountUsername = '';
  $accountOutput = array();
  $accountExit = 1;
  if ($RunningAsRoot) {
    // / A removal asks first & names the account it removes. One naming no account is handed over unasked, & the web server user says what is missing.
    $accountUsername = (is_array($cliArguments) && isset($cliArguments[2]) && is_string($cliArguments[2])) ? trim($cliArguments[2]) : '';
    if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/', $accountUsername) !== 1) $accountUsername = '';
    $actionIsConfirmed = ($cliTarget !== '--remove' or $accountUsername === '') ? TRUE : confirmDestructiveAction('This removes the account '.$accountUsername.' & every file its user keeps.', $cliConfirmed);
    if ($actionIsConfirmed) {
      logEntry('Command line invocation. Handing --account to '.$ApacheUser.'.');
      $handedCommand = 'php '.escapeshellarg($InstLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint()).' --account';
      foreach (array_slice((array)$cliArguments, 1, 3) as $handedArgument) $handedCommand .= ' '.escapeshellarg((string)$handedArgument);
      $handedCommand .= (($cliTarget === '--remove' && $accountUsername !== '') ? ' -y' : '').' 2>&1';
      list ($accountOutput, $accountExit) = runAsAccount($handedCommand, (string)$ApacheUser);
      print(implode($Lol, $accountOutput).$Lol);
      if ($accountExit === 0) $CommandStatus = 0; } }
  else {
    list ($authenticationIsLoaded, $emailIsLoaded) = loadAuthenticationCores(TRUE);
    if ($authenticationIsLoaded) list ($managerIsLoaded, $managerVersion) = loadEngineManager('authenticationManager.php');
    if (!$authenticationIsLoaded or !$managerIsLoaded) print($Lol.'The Authentication Core or the Authentication Manager is unavailable. Run  php '.engineApplicationEntryPoint().' -v  to see which.'.$Lol.$Lol);
    else $CommandStatus = runAccountCommand($cliArguments, $cliTarget, $cliConfirmed); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $actionIsConfirmed, $authenticationIsLoaded, $emailIsLoaded, $managerIsLoaded, $handedCommand, $handedArgument, $managerVersion, $accountUsername, $accountOutput, $accountExit, $cliArguments, $cliTarget, $cliConfirmed);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to ask the web server account which data keys the libraries record their files need, for -fp, from v5.1.0.
// / Accepts nothing. Returns whether every record was read & the identifiers, each with the libraries that record it, in that order.
// / Root never reads inside a library, because each is the web server account's, so it hands --storage --keys to that account, as it
// / hands --account over, & reads what it prints. A command that does not end by saying every record was read counts as one that
// / could not read them, so a data key is never made where a library might need another.
function recordedStorageKeyIds() {
  // / Set variables.
  global $RunningAsRoot, $ApacheUser, $InstLoc, $EnableMemoryProtection;
  $RecordsWereRead = FALSE;
  $RecordedKeyIds = array();
  $commandOutput = $lineMatch = array();
  $commandExit = 1;
  $outputLine = $handedCommand = '';
  if ($RunningAsRoot) {
    $handedCommand = 'php '.escapeshellarg($InstLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint()).' --storage --keys 2>&1';
    list ($commandOutput, $commandExit) = runAsAccount($handedCommand, (string)$ApacheUser);
    foreach ((array)$commandOutput as $outputLine) {
      if (preg_match('/^KeyId ([a-f0-9]{16}) ([A-Za-z0-9][A-Za-z0-9_-]{0,31})$/D', (string)$outputLine, $lineMatch) === 1) $RecordedKeyIds[$lineMatch[1]][] = $lineMatch[2];
      else if ((string)$outputLine === 'Records read' && $commandExit === 0) $RecordsWereRead = TRUE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RecordsWereRead & $RecordedKeyIds are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $commandOutput, $lineMatch, $commandExit, $outputLine, $handedCommand);
  return array($RecordsWereRead, $RecordedKeyIds); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to settle the data key the Encryption Core encrypts with, for -fp, & say what it did, from v5.1.0.
// / Accepts nothing. Returns whether a key is there that the web server account reads & a sanity check, in that order.
// / The key is made beside the install secret in Secrets, by settleDataKeyAsRoot(), & is never the install secret. One a library
// / records & that is not here is error 53002, & no key is made, because a new key could never stand in for it. One that is there &
// / cannot be used is error 53003, & is never replaced, because it may be the only copy. One that cannot be written is error 53004.
// / A library that records a key that is not the one here is a warning, because the files that key encrypted cannot be read.
// / An Encryption Core or a sodium extension that is unavailable is error 53000 where a library is at, or lets its users raise it to, the
// / install or the user level, as libraryNeedsDataKey() says, from v5.1.0, & is said & nothing else where none is, because no
// / key is needed then & none could be used.
// / Returns a sanity check, because it is longer than 35 lines. What happened is one of the outcomes settleDataKeyAsRoot() names.
function settleDataKeyForRepair() {
  // / Set variables.
  global $SecretLoc, $ApacheUser, $Lol, $EnableMemoryProtection;
  $DataKeyIsReady = $SettleIsJudged = FALSE;
  $coreIsLoaded = $recordsWereRead = $outcomeIsJudged = FALSE;
  $recordedKeyIds = $libraryNames = array();
  $keyOutcome = $keyId = $keyNotice = $libraryList = $recordedId = '';
  list ($coreIsLoaded) = loadEncryptionCore();
  if ((!$coreIsLoaded or !function_exists('settleDataKeyAsRoot') or !encryptionIsAvailable()) && !libraryNeedsDataKey()) print('  No data key. The Encryption Core or PHP\'s sodium extension is unavailable, & no library encrypts, so none is needed.'.$Lol);
  else if (!$coreIsLoaded or !function_exists('settleDataKeyAsRoot') or !encryptionIsAvailable()) {
    errorEntry('A library needs the Encryption Core, & it or PHP\'s sodium extension is unavailable, so no encrypted file can be written or read. Run -v to see which.', 53000, FALSE);
    print('  Data key NOT settled. The Encryption Core or PHP\'s sodium extension is unavailable. Run -v.'.$Lol); }
  else {
    list ($recordsWereRead, $recordedKeyIds) = recordedStorageKeyIds();
    list ($keyOutcome, $keyId, $keyNotice, $outcomeIsJudged) = settleDataKeyAsRoot(array_keys($recordedKeyIds), $recordsWereRead);
    if (!$outcomeIsJudged) $keyOutcome = 'failed';
    $libraryList = ($keyId !== '' && isset($recordedKeyIds[$keyId])) ? implode(' & ', $recordedKeyIds[$keyId]) : '';
    if ($keyOutcome === 'made') print('  Data key made in '.$SecretLoc.', key '.$keyId.'. Group '.$ApacheUser.' may read it. Back it up with the libraries.'.$Lol);
    else if ($keyOutcome === 'kept' or $keyOutcome === 'repaired') print('  Data key in '.$SecretLoc.', key '.$keyId.($keyOutcome === 'repaired' ? ', given back group '.$ApacheUser.' & mode 0640' : '').'. Group '.$ApacheUser.' may read it.'.$Lol);
    else if ($keyOutcome === 'recorded') {
      errorEntry('No data key was made, because the library '.$libraryList.' records that its files need the data key '.$keyId.', which is not in '.$SecretLoc.'. Restore '.dataKeyPath().' from the backup that holds it, & run -fp again.', 53002, FALSE);
      print('  Data key NOT made. The library '.$libraryList.' needs the key '.$keyId.'. Restore it from the backup that holds it.'.$Lol); }
    else if ($keyOutcome === 'unknown') {
      warningEntry('No data key was made, because which data keys the libraries need could not be read. Run  php '.engineApplicationEntryPoint().' --storage --keys  as root to see why.');
      print('  Data key NOT made. Which keys the libraries need could not be read. See root\'s log.'.$Lol); }
    else if (in_array($keyOutcome, array('untrusted', 'unreadable', 'damaged'), TRUE)) {
      errorEntry('The data key at '.dataKeyPath().' is '.$keyOutcome.', & it is never replaced, because it may be the only copy of the key. Restore it from a backup, or take it away where no library needs it, & run -fp again.', 53003, FALSE);
      print('  Data key at '.dataKeyPath().' is '.$keyOutcome.', & it is never replaced. See root\'s log.'.$Lol); }
    else {
      errorEntry('The data key could not be written in '.$SecretLoc.'. '.$keyNotice, 53004, FALSE);
      print('  Data key NOT made in '.$SecretLoc.'. See root\'s log.'.$Lol); }
    if ($keyOutcome === 'kept' && $keyNotice !== '') warningEntry($keyNotice.' The web server account cannot read the data key until it is.');
    foreach ($recordedKeyIds as $recordedId => $libraryNames) if (in_array($keyOutcome, array('made', 'kept', 'repaired'), TRUE) && (string)$recordedId !== $keyId) warningEntry('The library '.implode(' & ', (array)$libraryNames).' records that some of its files need the data key '.(string)$recordedId.', which is not the one in '.$SecretLoc.', so those files cannot be read.');
    $DataKeyIsReady = (in_array($keyOutcome, array('made', 'kept', 'repaired'), TRUE) && $keyNotice === ''); }
  $SettleIsJudged = (!$coreIsLoaded or in_array($keyOutcome, array('made', 'kept', 'repaired', 'recorded', 'unknown', 'untrusted', 'unreadable', 'damaged', 'failed'), TRUE));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coreIsLoaded, $recordsWereRead, $outcomeIsJudged, $recordedKeyIds, $libraryNames, $keyOutcome, $keyId, $keyNotice, $libraryList, $recordedId);
  return array($DataKeyIsReady, $SettleIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run --storage, the administrator's command for what the libraries hold, from v5.1.0.
// / Accepts the argument list, the option & whether the operator confirmed in advance, in that order. Returns the exit status.
// / --encrypt encrypts what every library at the install or the user level holds, or what the one named holds, with the data key, &
// / keeps every file a user's own key sealed as it is, from v5.1.0, & --keys prints which data keys
// / the libraries record their files need, which -fp reads. Every library is the web server account's, & root never works inside a
// / folder that account can change, so root asks before --encrypt, because an administrator is at the terminal, & hands either to that
// / account with the answer given, as it hands --account over. The library is read as it was typed, because parseArgumentVector
// / lowercases a target, & a library's name keeps its case.
function runEngineStorageCommand($cliArguments, $cliTarget, $cliConfirmed) {
  // / Set variables.
  global $RunningAsRoot, $ApacheUser, $InstLoc, $Lol, $EnableMemoryProtection;
  $CommandStatus = 1;
  $actionIsConfirmed = $storageIsLoaded = FALSE;
  $libraryName = $handedCommand = $actionText = '';
  $storageOutput = array();
  $storageExit = 1;
  $argumentIndex = 2;
  // / An option written as --storage=--encrypt puts the library one place sooner.
  $argumentIndex = (is_array($cliArguments) && isset($cliArguments[0]) && strpos((string)$cliArguments[0], '=') !== FALSE) ? 1 : 2;
  $libraryName = (is_array($cliArguments) && isset($cliArguments[$argumentIndex]) && is_string($cliArguments[$argumentIndex])) ? trim($cliArguments[$argumentIndex]) : '';
  if (in_array(strtolower($libraryName), array('-y', '--yes'), TRUE)) $libraryName = '';
  $actionText = 'This encrypts every file '.($libraryName === '' ? 'the libraries at the install or the user level hold' : 'the library '.$libraryName.' holds').' with the data key in Secrets. A file it encrypts can be read only with that key, so keep a copy of the key with every backup of the libraries.';
  if ($libraryName !== '' && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,31}$/D', $libraryName) !== 1) print($Lol.'A library\'s name is 1 to 32 letters, digits, dashes & underscores beginning with a letter or a digit.'.$Lol.$Lol);
  else if ($cliTarget !== '--encrypt' && $cliTarget !== '--keys') print($Lol.'--storage takes --encrypt, with the name of one library or without one, or --keys.'.$Lol.$Lol);
  else if (!encryptionIsOffered()) print($Lol.'This application keeps no library encrypted, so --storage has nothing to do.'.$Lol.$Lol);
  else if ($RunningAsRoot) {
    $actionIsConfirmed = ($cliTarget === '--keys') ? TRUE : confirmDestructiveAction($actionText, $cliConfirmed);
    if ($actionIsConfirmed) {
      logEntry('Command line invocation. Handing --storage '.$cliTarget.' to '.$ApacheUser.'.');
      $handedCommand = 'php '.escapeshellarg($InstLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint()).' --storage '.escapeshellarg($cliTarget).($libraryName === '' ? '' : ' '.escapeshellarg($libraryName)).($cliTarget === '--encrypt' ? ' -y' : '').' 2>&1';
      list ($storageOutput, $storageExit) = runAsAccount($handedCommand, (string)$ApacheUser);
      print(implode($Lol, $storageOutput).$Lol);
      if ($storageExit === 0) $CommandStatus = 0; } }
  else {
    $actionIsConfirmed = ($cliTarget === '--keys') ? TRUE : confirmDestructiveAction($actionText, $cliConfirmed);
    if ($actionIsConfirmed) list ($storageIsLoaded) = loadStorageCore(TRUE);
    if ($actionIsConfirmed && (!$storageIsLoaded or !function_exists('encryptStorageLibraries'))) print($Lol.'The Storage Core is unavailable. Run  php '.engineApplicationEntryPoint().' -v  to see why.'.$Lol.$Lol);
    else if ($actionIsConfirmed && $cliTarget === '--keys') $CommandStatus = printStorageKeyRecords();
    else if ($actionIsConfirmed) {
      logEntry('Command line invocation. Encrypting what the libraries at the install or the user level hold.');
      $CommandStatus = encryptStorageLibraries($libraryName); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $actionIsConfirmed, $storageIsLoaded, $libraryName, $handedCommand, $actionText, $storageOutput, $storageExit, $argumentIndex, $cliArguments, $cliTarget, $cliConfirmed);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to start one of the manager processes the listener runs.
// / Accepts the command, its target & a second target, in that order.
// / Returns the exit status, which is 0 unless the process halted. A manager that starts
// / does not return until it stops.
function runEngineManagerEntry($cliCommand, $cliTarget, $cliSecondTarget) {
  // / Set variables.
  global $ResourceAwarenessActive, $EnableMemoryProtection;
  $CommandStatus = 0;
  $cliStartupKey = '';
  // / Handle the internal Core Manager entry point.
  // / This is never typed by an administrator. It is invoked by the -l argument with a
  // / key derived from the install secret & is refused without one.
  if ($cliCommand === '--start-core-manager') {
    if (!$ResourceAwarenessActive) errorEntry('A Core Manager start was requested but the component is unavailable!', 31009, TRUE);
    else {
      // / The key arrives in the environment. A key on the command line is still read,
      // / so a listener launched by the previous release can still start its children.
      $cliStartupKey = readTransportedStartupKey();
      if ($cliStartupKey === '') $cliStartupKey = (string)$cliTarget;
      dispatchManagerRole('core-manager', $cliStartupKey); } }
  // / Handle the foreground listener entry point.
  // / A service manager runs this. It does not fork & does not return, so systemd can
  // / watch the real process, restart it when it dies & report its true state.
  // / It derives its own key rather than being handed one, because a unit file cannot
  // / compute a time bucketed HMAC. Authorization is unchanged. A standard user holds
  // / a per user secret & the key they derive will not validate.
  else if ($cliCommand === '--run-core-manager') {
    if (!$ResourceAwarenessActive) errorEntry('The foreground listener was requested but the Core Manager component is unavailable!', 31016, TRUE);
    else runCoreManagerForeground(); }
  // / Handle the internal subordinate manager entry point.
  else if ($cliCommand === '--start-manager') {
    if (!$ResourceAwarenessActive) errorEntry('A subordinate manager start was requested but the component is unavailable!', 31012, TRUE);
    else {
      // / The key arrives in the environment. A key on the command line is still
      // / accepted, because a listener spawned by the previous release is still running
      // / when this one is installed & its children must be able to start.
      $cliStartupKey = readTransportedStartupKey();
      if ($cliStartupKey === '') $cliStartupKey = (string)$cliSecondTarget;
      dispatchManagerRole($cliTarget, $cliStartupKey); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cliStartupKey, $cliCommand, $cliTarget, $cliSecondTarget);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report what is running, for the --status command.
  // / Handle the --status argument. Available to any user, reports what is running.
  // / The identity is reported because a standard user cannot read the socket directory
  // / & would otherwise be told the listener is stopped whether it is or not.
// / Accepts the user it is reported to & whether that user may run the listener.
// / Returns the exit status. A report is produced or the request was refused before it got here.
function showEngineStatus($cliWhoami, $cliListenerAuthorized) {
  // / Set variables.
  global $Lol, $InstLoc, $ApacheUser, $RunningAsRoot, $ResourceAwarenessActive, $EnableMemoryProtection;
  $CommandStatus = 0;
  $cliListenerRunning = $cliStateWasRead = FALSE;
  $cliStatus = $cliAccountOutput = $cliEnvironmentState = $cliDisk = array();
  $cliAccountExit = 1;
  $cliStateStatus = $cliPassLine = '';
  // / Root reports none of this itself, because the listener state lives in the web server
  // / account's folder & readManagerState refuses root. It hands --status to that account &
  // / relays what the account saw, which is the truth about a listener that account runs.
  if ($RunningAsRoot) {
    print($Lol.'Running as          '.$cliWhoami.'. Asking '.$ApacheUser.'.'.$Lol);
    list ($cliAccountOutput, $cliAccountExit) = runAsAccount('php '.escapeshellarg($InstLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint()).' --status 2>&1', (string)$ApacheUser);
    print(implode($Lol, $cliAccountOutput).$Lol);
    if ($cliAccountExit !== 0) $CommandStatus = 1; }
  else {
    print($Lol.'Running as          '.$cliWhoami.$Lol);
    print('Listener commands   '.($cliListenerAuthorized ? 'AVAILABLE' : 'NOT AVAILABLE to this user').$Lol);
    if (!$ResourceAwarenessActive) print('Resource awareness  UNAVAILABLE, the Core Manager component is missing or does not match this core.'.$Lol);
    // / An account that cannot read the socket folder cannot ask, so it is not asked.
    else if (!$cliListenerAuthorized) print('Listener            NOT ASKED, only '.$ApacheUser.' may read the listener state. Run --status as root.'.$Lol);
    else {
      list ($cliListenerRunning, $cliStatus) = reportListenerStatus();
      print('Listener            '.($cliListenerRunning ? 'RUNNING as process '.$cliStatus['CoreManagerPid'] : 'STOPPED').$Lol);
      print('Subordinates        '.count($cliStatus['Subordinates']).$Lol);
      print('Tracked workers     '.$cliStatus['TrackedWorkers'].$Lol);
      if (isset($cliStatus['SessionLocations'])) print('Mapped sessions     '.$cliStatus['SessionLocations'].$Lol);
      if (isset($cliStatus['Budget']['RemainingBudget'])) print('Remaining budget    '.$cliStatus['Budget']['RemainingBudget'].' of '.$cliStatus['Budget']['TotalBudget'].$Lol);
      // / Each disk holding a data location, as the listener last measured it, & the reserve it keeps on each.
      // / A listener that has not polled yet has measured nothing, & says so rather than printing nothing.
      if ($cliStatus['Answered']) {
        if (empty($cliStatus['Storage'])) print('Storage             NOT MEASURED YET'.$Lol);
        foreach ($cliStatus['Storage'] as $cliDisk) print('Storage             '.strtoupper((string)($cliDisk['State'] ?? 'unknown')).', '.describeByteCount((int)($cliDisk['FreeBytes'] ?? 0)).' free of '.describeByteCount((int)($cliDisk['TotalBytes'] ?? 0)).', '.implode(' & ', (array)($cliDisk['Locations'] ?? array())).$Lol);
        print('Storage reserve     '.($cliStatus['StorageReserveBytes'] > 0 ? describeByteCount($cliStatus['StorageReserveBytes']) : 'NONE').', warned at '.($cliStatus['StorageWarningPercentage'] > 0 ? $cliStatus['StorageWarningPercentage'].'% free' : 'NOTHING').$Lol); } }
    // / The last Environment Manager pass, from the state file root writes for every reader.
    // / It answers whether anything has been quietly wrong since somebody last looked.
    list ($cliStateWasRead, $cliEnvironmentState, $cliStateStatus) = readEnvironmentState();
    if ($cliStateWasRead) {
      $cliPassLine = (isset($cliEnvironmentState['LastPassHuman']) ? (string)$cliEnvironmentState['LastPassHuman'] : 'At an unknown time').'. '.(isset($cliEnvironmentState['ProblemCount']) ? (int)$cliEnvironmentState['ProblemCount'] : 0).' problem(s), repair '.((isset($cliEnvironmentState['RepairIsPermitted']) && $cliEnvironmentState['RepairIsPermitted'] === TRUE) ? 'permitted' : 'not permitted').'.';
      if (isset($cliEnvironmentState['LastRepairDay']) && (string)$cliEnvironmentState['LastRepairDay'] !== '') $cliPassLine = $cliPassLine.' Last repair '.(string)$cliEnvironmentState['LastRepairDay'].'.';
      print('Environment pass    '.$cliPassLine.$Lol); }
    else if ($cliStateStatus === 'absent') print('Environment pass    NONE RECORDED'.$Lol);
    else if ($cliStateStatus === 'unreadable') print('Environment pass    NOT READABLE by this user.'.$Lol);
    else print('Environment pass    UNREADABLE, not written by the Environment Manager'.$Lol);
    print($Lol); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cliListenerRunning, $cliStateWasRead, $cliStatus, $cliAccountOutput, $cliEnvironmentState, $cliAccountExit, $cliStateStatus, $cliPassLine, $cliDisk, $cliWhoami, $cliListenerAuthorized);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to show the looking glass, for --status --watch, from v5.1.8.
// / Accepts nothing. Returns the exit status, which is 0 once a frame was drawn or printed.
// / It draws what the listener holds about once a second, & shows nothing sensitive or personal. Where its output is no terminal it prints one
// / plain frame & ends. The file that draws it is loaded for this command alone. dispatchEngineCommand() refuses it to anybody but root & the
// / web server account before this is reached, because no other account can ask the listener anything.
function watchEngineStatus() {
  // / Set variables.
  global $Lol, $EnableMemoryProtection;
  $CommandStatus = 1;
  $glassIsAvailable = FALSE;
  $glassVersion = '';
  list ($glassIsAvailable, $glassVersion) = loadEngineManager('lookingGlass.php');
  if (!$glassIsAvailable) print($Lol.'The looking glass is unavailable, so nothing is shown. Run -v to see why.'.$Lol.$Lol);
  else $CommandStatus = runLookingGlass();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $glassIsAvailable, $glassVersion);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to report on the installed pipelines, for the --pipeline command.
  // / --pipeline reaches into the components the way --setup reaches into dependencies.
  // / It reports what is INSTALLED & verified rather than what is pinned, because a
  // / pinned pipeline that does not load is exactly the failure worth surfacing. Two
  // / scanner pipelines were pinned, installed, valid & never enumerated for an entire
  // / release, & nothing reported it.
// / Accepts the action & the pipeline it names, in that order. Returns the exit status.
function runEnginePipelineCommand($cliTarget, $cliSecondTarget) {
  // / Set variables.
  global $Lol, $Pipelines, $DependsManifest, $EnableMemoryProtection;
  $CommandStatus = 0;
  $manifestIsLoaded = $actionIsKnown = FALSE;
  $pipelineAction = $pipelineWanted = $pipelineName = $pinnedVersion = '';
  $declaredDependency = $missingDependency = $requiredName = '';
  $pipelineRecord = $pinnedPipelines = $manifestNames = $missingDependencies = $manifestEntry = $declaredNames = $requiredGroup = $requiredTexts = array();
  $pipelineFailures = $declaringCount = 0;
  $pipelineAction = ($cliTarget !== '') ? $cliTarget : '--list';
  // / An option it does not know is answered with every option it does, from v5.1.7, as --setup on its own is, & before whether a
  // / pipeline loaded is asked, so a mistyped option is never reported as a Pipeline Core that loaded nothing.
  $actionIsKnown = in_array($pipelineAction, array('--list', '--describe', '--verify', '--check-depends'), TRUE);
  if (!$actionIsKnown) $CommandStatus = 2;
  else if (!is_array($Pipelines) or empty($Pipelines)) $CommandStatus = 1;
  if (!$actionIsKnown) {
    print($Lol.'Unrecognized. --pipeline accepts these.'.$Lol);
    printHelpRows(enginePipelineOptionRows());
    print($Lol.'  php '.engineApplicationEntryPoint().' --pipeline --verify'.$Lol.$Lol); }
  else if (!is_array($Pipelines) or empty($Pipelines)) print($Lol.'No pipeline is loaded. The Pipeline Core reports why.'.$Lol.$Lol);
  else if ($pipelineAction === '--list') {
    print($Lol.'Installed pipelines'.$Lol.$Lol);
    printf('  %-14s %-11s %-18s %s'.$Lol, 'PIPELINE', 'KIND', 'USAGE', 'VERSION');
    foreach ($Pipelines as $pipelineName => $pipelineRecord) printf('  %-14s %-11s %-18s %s'.$Lol, $pipelineName, $pipelineRecord['Kind'], implode(', ', $pipelineRecord['Usage']), $pipelineRecord['Version']);
    print($Lol); }
  else if ($pipelineAction === '--describe') {
    $pipelineWanted = ($cliSecondTarget !== '') ? $cliSecondTarget : '';
    // / A pipeline is named without regard to case, because every target is lowercased & a pipeline is keyed by its declared name.
    // / The declared name is printed.
    foreach (array_keys($Pipelines) as $pipelineName) {
      if (strcasecmp((string)$pipelineName, $pipelineWanted) === 0) $pipelineWanted = (string)$pipelineName; }
    if ($pipelineWanted === '') print($Lol.'Name a pipeline to describe. --pipeline --describe Image'.$Lol.$Lol);
    else if (!isset($Pipelines[$pipelineWanted])) {
      $CommandStatus = 1;
      print($Lol.'No pipeline named '.$pipelineWanted.' is loaded.'.$Lol.$Lol); }
    else {
      $pipelineRecord = $Pipelines[$pipelineWanted];
      print($Lol.$pipelineWanted.$Lol.$Lol);
      printf('  %-16s %s'.$Lol, 'Kind', $pipelineRecord['Kind']);
      printf('  %-16s %s'.$Lol, 'Usage', implode(', ', $pipelineRecord['Usage']));
      printf('  %-16s %s'.$Lol, 'Version', $pipelineRecord['Version']);
      printf('  %-16s %s'.$Lol, 'Entry point', $pipelineRecord['EntryPoint']);
      printf('  %-16s %s'.$Lol, 'Subsystem', isset($pipelineRecord['Subsystem']) ? $pipelineRecord['Subsystem'] : 'none');
      // / What it cannot run without, from v4.2.1, which decides where it is offered.
      redeclare($requiredTexts, array());
      foreach ((array)($pipelineRecord['Required'] ?? array()) as $requiredGroup) $requiredTexts[] = implode(' or ', (array)$requiredGroup);
      printf('  %-16s %s'.$Lol, 'Needs', empty($requiredTexts) ? 'nothing it names' : implode(' & ', $requiredTexts));
      // / The record keeps the declared formats as Input & Output.
      printf('  %-16s %s'.$Lol, 'Reads', empty($pipelineRecord['Input']) ? 'every file' : implode(' ', $pipelineRecord['Input']));
      printf('  %-16s %s'.$Lol, 'Writes', empty($pipelineRecord['Output']) ? 'nothing' : implode(' ', $pipelineRecord['Output']));
      print($Lol); } }
  else if ($pipelineAction === '--verify') {
    // / Pinned against loaded, which is the one comparison nothing else makes.
    $pinnedPipelines = getAcceptedPipelines();
    $pipelineFailures = 0;
    print($Lol.'Pinned against loaded'.$Lol.$Lol);
    foreach ($pinnedPipelines as $pipelineName => $pinnedVersion) {
      if (isset($Pipelines[$pipelineName])) printf('  %-14s %s'.$Lol, $pipelineName, 'OK, '.$Pipelines[$pipelineName]['Version']);
      else { $pipelineFailures++; printf('  %-14s %s'.$Lol, $pipelineName, 'PINNED & NOT LOADED, expected '.$pinnedVersion); } }
    if ($pipelineFailures > 0) $CommandStatus = 1;
    if ($pipelineFailures > 0) print($Lol.$pipelineFailures.' pinned pipeline(s) did not load. See the warnings above.'.$Lol.$Lol);
    else print($Lol.'All '.count($pinnedPipelines).' pinned pipeline(s) loaded.'.$Lol.$Lol); }
  else if ($pipelineAction === '--check-depends') {
    // / What the pipelines declare, against what the manifest holds.
    // / A pipeline names the binaries it shells out to. The manifest decides what
    // / gets installed. Nothing compared the two, so a pipeline could depend on a
    // / tool no installation would ever be told to install.
    // / It REPORTS rather than writes. Adding an entry to the manifest is an edit to
    // / a file the application owns, & doing it silently during a boot that happens
    // / on every request is not a repair, it is a surprise.
    $manifestNames = array();
    // / The manifest is a global the Dependency Core has already loaded. There is no
    // / accessor for it & inventing one here would be a second way to read the same
    // / array, which is how two readers drift.
    // / The manifest is loaded by the Dependency Core & the Dependency Core only loads
    // / for --setup, so at this point the global is empty. loadDependsManifest() loads both
    // / halves when it is not already present, from v4.2.4.
    // / Checked rather than assumed: reporting every dependency as missing, including
    // / two that were plainly in the manifest, is what surfaced this.
    $manifestIsLoaded = loadDependsManifest();
    if ($manifestIsLoaded && isset($DependsManifest) && is_array($DependsManifest)) foreach ($DependsManifest as $manifestEntry) $manifestNames[] = (string)$manifestEntry['Name'];
    else {
      $CommandStatus = 1;
      warningEntry('The dependency manifest could not be read, so nothing could be compared against it.'); }
    $missingDependencies = array();
    // / What a pipeline cannot run without is compared too, from v4.2.1, because a name the manifest does not have is believed installed & would never hide anything.
    foreach ($Pipelines as $pipelineName => $pipelineRecord) {
      redeclare($declaredNames, (array)($pipelineRecord['Dependencies'] ?? array()));
      foreach ((array)($pipelineRecord['Required'] ?? array()) as $requiredGroup) foreach ((array)$requiredGroup as $requiredName) $declaredNames[] = (string)$requiredName;
      foreach (array_values(array_unique($declaredNames)) as $declaredDependency) {
        if (in_array($declaredDependency, $manifestNames, TRUE)) continue;
        $missingDependencies[] = $pipelineName.' needs '.$declaredDependency; } }
    print($Lol.'Pipeline dependencies against the manifest'.$Lol.$Lol);
    $declaringCount = 0;
    foreach ($Pipelines as $pipelineName => $pipelineRecord) {
      if (empty($pipelineRecord['Dependencies']) && empty($pipelineRecord['Required'])) continue;
      $declaringCount++;
      printf('  %-14s %s'.$Lol, $pipelineName, (empty($pipelineRecord['Dependencies']) ? 'Names no dependency of its own.' : implode(', ', $pipelineRecord['Dependencies'])));
      redeclare($requiredTexts, array());
      foreach ((array)($pipelineRecord['Required'] ?? array()) as $requiredGroup) $requiredTexts[] = implode(' or ', (array)$requiredGroup);
      if (!empty($requiredTexts)) printf('  %-14s %s'.$Lol, '', 'Offered where '.implode(' & ', $requiredTexts).' '.(count($requiredTexts) === 1 ? 'is' : 'are').' installed.'); }
    if ($declaringCount === 0) print('  No pipeline declares a dependency yet.'.$Lol);
    if (!empty($missingDependencies)) $CommandStatus = 1;
    if (empty($missingDependencies)) print($Lol.'Every declared dependency is in the manifest.'.$Lol.$Lol);
    else {
      print($Lol.'Not in the manifest. These would never be installed.'.$Lol);
      foreach ($missingDependencies as $missingDependency) print('  '.$missingDependency.$Lol);
      print($Lol.'Add them to Resources/Contract/depends.php.'.$Lol.$Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $manifestIsLoaded, $actionIsKnown, $pipelineAction, $pipelineWanted, $pipelineName, $pinnedVersion, $declaredDependency, $missingDependency, $requiredName, $pipelineRecord, $pinnedPipelines, $manifestNames, $missingDependencies, $manifestEntry, $declaredNames, $requiredGroup, $requiredTexts, $pipelineFailures, $declaringCount, $cliTarget, $cliSecondTarget);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run the configuration utility, for the --config command.
  // / The configuration utility. Setup Core owns the model, so it is the only
  // / component this path requires.
// / Accepts the argument list & whether the operator confirmed in advance, in that order.
// / Returns the exit status.
function runEngineConfigCommand($cliArguments, $cliConfirmed) {
  // / Set variables.
  global $Lol, $DirSep, $RequiredSetupCoreVersion, $EnableMemoryProtection;
  $CommandStatus = 0;
  $cliSetupIsAvailable = $cliCommandSucceeded = FALSE;
  $cliSetupVersion = '';
  list ($cliSetupIsAvailable, $cliSetupVersion) = verifyCoreComponent('Setup Core', 'Engine'.$DirSep.'Cores'.$DirSep.'setupCore.php', 'SetupCoreVersion', $RequiredSetupCoreVersion);
  if (!$cliSetupIsAvailable) {
    print($Lol.'The Setup Core component is unavailable.'.$Lol);
    $CommandStatus = 1;
    if ($cliSetupVersion === '') print('Resources/Engine/Cores/setupCore.php is missing, unreadable, or reports no version.'.$Lol.$Lol);
    else print('It reports v'.ltrim($cliSetupVersion, 'vV').' & this core requires v'.ltrim((string)$RequiredSetupCoreVersion, 'vV').'.'.$Lol.$Lol); }
  else {
    logEntry('Command line invocation. Running the configuration utility.');
    // / Every mode is resolved from the argument list, so the order they were typed
    // / in does not matter.
    if (in_array('--reset-all-defaults', $cliArguments, TRUE)) $cliCommandSucceeded = runConfigUtility('', 'reset-all', '', $cliConfirmed);
    else if (extractCliOption($cliArguments, '--reset-default-section') !== '') $cliCommandSucceeded = runConfigUtility('', 'reset-section', extractCliOption($cliArguments, '--reset-default-section'), $cliConfirmed);
    else if (extractCliOption($cliArguments, '--reset-default-variable') !== '') $cliCommandSucceeded = runConfigUtility('', 'reset-variable', extractCliOption($cliArguments, '--reset-default-variable'), $cliConfirmed);
    else if (extractCliOption($cliArguments, '--backup') !== '') $cliCommandSucceeded = runConfigUtility('', 'backup', extractCliOption($cliArguments, '--backup'), $cliConfirmed);
    else if (in_array('--repair', $cliArguments, TRUE)) $cliCommandSucceeded = runConfigUtility('', 'repair', '', $cliConfirmed);
    else if (in_array('--view', $cliArguments, TRUE)) $cliCommandSucceeded = runConfigUtility('', 'view', '', $cliConfirmed);
    else $cliCommandSucceeded = runConfigUtility('', 'interactive', '', $cliConfirmed);
    if (!$cliCommandSucceeded) $CommandStatus = 1; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cliSetupIsAvailable, $cliCommandSucceeded, $cliSetupVersion, $cliArguments, $cliConfirmed);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to manage dependencies & installation, for the --setup command.
  // / Everything --setup owns. Dependency Core is required. Setup Core is loaded only
  // / by the two options that also configure & repair.
// / Accepts the argument list, the target & whether the operator confirmed in advance, in
// / that order. Returns the exit status.
// / The application's pins for Setup Core & Dependency Core are read as globals, as they
// / were here before the move. Who pins an Engine core is recorded as an open question.
function runEngineSetupCommand($cliArguments, $cliTarget, $cliConfirmed) {
  // / Set variables.
  global $Lol, $DirSep, $RunningAsRoot, $RequiredSetupCoreVersion, $RequiredDependencyCoreVersion, $RequiredDependsVersion, $EnableResourceAwareness, $EnableMemoryProtection;
  $CommandStatus = 0;
  $cliSchedulesAreCurrent = TRUE;
  $cliScheduleStatuses = array();
  $cliDependencyIsAvailable = $cliManifestIsAvailable = $cliDependenciesReady = $cliCommandSucceeded = FALSE;
  $cliCacheWasBuilt = $cliSetupSucceeded = $cliSetupIsAvailable = $cliTimerInstalled = FALSE;
  $cliSubsystemIsKnown = TRUE;
  $cliDependencyVersion = $cliSubsystem = $cliManifestVersion = $cliSubsystemName = $cliCommandDetail = $cliTimerStatus = '';
  $cliDependencyToken = $cliSetupVersion = '';
  $cliManifestEntries = $cliManifestEntry = $cliSubsystemNames = $cliDependencyFindings = array();
  $cliOptionalProblems = $cliDetectedCount = $cliSetupCount = 0;
  list ($cliDependencyIsAvailable, $cliDependencyVersion) = verifyCoreComponent('Dependency Core', 'Engine'.$DirSep.'Cores'.$DirSep.'dependencyCore.php', 'DependencyCoreVersion', $RequiredDependencyCoreVersion);
  $cliSubsystem = extractCliOption($cliArguments, '--subsystem');
  // / A subsystem is checked against the manifest before anything acts on it.
  // / Every --setup option that takes one matches it loosely, so a name that matched nothing would act on nothing & exit 0.
  // / It is only judged when the manifest loads, because a manifest that does not is reported by the command itself.
  if ($cliDependencyIsAvailable && $cliSubsystem !== '' && file_exists(contractPath('depends.php')) && function_exists('verifyDependsManifest')) {
    list ($cliManifestIsAvailable, $cliManifestEntries, $cliManifestVersion) = verifyDependsManifest($RequiredDependsVersion);
    if ($cliManifestIsAvailable && is_array($cliManifestEntries)) {
      $cliSubsystemIsKnown = FALSE;
      foreach ($cliManifestEntries as $cliManifestEntry) {
        if (!isset($cliManifestEntry['Subsystem'])) continue;
        $cliSubsystemNames[] = (string)$cliManifestEntry['Subsystem'];
        if (subsystemIsNamed((string)$cliManifestEntry['Subsystem'], $cliSubsystem)) $cliSubsystemIsKnown = TRUE; } } }
  if (!$cliDependencyIsAvailable) {
    print($Lol.'The Dependency Core component is unavailable.'.$Lol);
    $CommandStatus = 1;
    if ($cliDependencyVersion === '') print('Resources/Engine/Cores/dependencyCore.php is missing, unreadable, or reports no version.'.$Lol.$Lol);
    else print('It reports v'.ltrim($cliDependencyVersion, 'vV').' & this core requires v'.ltrim((string)$RequiredDependencyCoreVersion, 'vV').'.'.$Lol.$Lol); }
  // / A subsystem nothing belongs to is an argument that was not understood.
  else if (!$cliSubsystemIsKnown) {
    warningEntry('A --setup command named a subsystem the dependency manifest does not declare.');
    $CommandStatus = 2;
    print($Lol.'No dependency belongs to a subsystem named '.$cliSubsystem.'. Nothing was done.'.$Lol);
    // / One per line, because a subsystem name can itself contain a comma.
    print('Subsystems the manifest declares.'.$Lol);
    foreach (array_values(array_unique($cliSubsystemNames)) as $cliSubsystemName) print('  '.$cliSubsystemName.$Lol);
    print($Lol); }
  // / Reading the machine needs no authorization at all.
  else if (in_array('--check-depends', $cliArguments, TRUE)) {
    logEntry('Command line invocation. Checking dependencies.');
    // / Two of these three are not read & are still named, because list() assigns by
    // / position & dropping one would silently shift the others.
    // / checkDepends returns the verdict as well as the findings, & this block uses
    // / only the findings. Do not narrow the call to suit the caller.
    list ($cliDependenciesReady, $cliDependencyFindings, $cliOptionalProblems) = checkDepends($cliSubsystem);
    // / A check fails when what it checks is not ready, the way a configuration test does.
    // / An optional dependency that is missing costs a feature & does not fail the check.
    if (!$cliDependenciesReady) $CommandStatus = 1;
    showDependencyFindings($cliDependencyFindings);
    // / The verdict is printed by showDependencyFindings(), because the component that owns the table owns its summary.
    // / The approvals the records hold follow, from v5.1.0, & none changes the exit status, because none is a fault.
    if (function_exists('checkApprovals') && function_exists('showApprovalFindings')) showApprovalFindings(checkApprovals(approvalRecordsInUse(), $cliSubsystem));
    print($Lol); }
  else if (in_array('--output-supply-chain', $cliArguments, TRUE) or extractCliOption($cliArguments, '--output-supply-chain') !== '') {
    logEntry('Command line invocation. Writing a supply chain report.');
    list ($cliCommandSucceeded, $cliCommandDetail) = outputSupplyChain(extractCliOption($cliArguments, '--output-supply-chain'));
    if (!$cliCommandSucceeded) $CommandStatus = 1; }
  // / Capability detection asks every installed tool what it can read & write, &
  // / writes the answer to a cache. It reads the machine & changes nothing else, so
  // / it needs no authorization token. It does spawn a process for every dependency
  // / that can answer, which is exactly why it happens here & never in a request.
  else if (in_array('--detect-capabilities', $cliArguments, TRUE)) {
    logEntry('Command line invocation. Detecting dependency capabilities.');
    if (!function_exists('buildCapabilityCache')) $CommandStatus = 1;
    if (!function_exists('buildCapabilityCache')) errorEntry('Capability detection was requested but the Dependency Core component is unavailable!', 33002, FALSE);
    else {
      list ($cliCacheWasBuilt, $cliDetectedCount) = buildCapabilityCache();
      if (!$cliCacheWasBuilt) $CommandStatus = 1;
      if (!$cliCacheWasBuilt) print($Lol.'The capability cache could not be written. The log says why.'.$Lol.$Lol);
      else {
        print($Lol.'Capability detection complete.'.$Lol);
        print('  '.str_pad('Dependencies asked', 28).$cliDetectedCount.' answered'.$Lol);
        print($Lol.'A dependency that cannot answer is recorded as unknown. Its pipeline declaration stands.'.$Lol.$Lol); } } }
  // / Everything below rewrites the machine & carries a token derived from the
  // / install secret. The token proves the request came through this core.
  else if (in_array('--install-depends', $cliArguments, TRUE) or in_array('--install-deps', $cliArguments, TRUE)) {
    logEntry('Command line invocation. Installing dependencies.');
    $cliDependencyToken = deriveStartupKey('dependency-write');
    list ($cliSetupSucceeded, $cliSetupCount) = installDepends($cliDependencyToken, $cliSubsystem, $cliConfirmed);
    if (!$cliSetupSucceeded) $CommandStatus = 1; }
  else if (in_array('--update-depends', $cliArguments, TRUE)) {
    logEntry('Command line invocation. Upgrading dependencies.');
    $cliDependencyToken = deriveStartupKey('dependency-write');
    list ($cliSetupSucceeded, $cliSetupCount) = updateDepends($cliDependencyToken, $cliSubsystem, $cliConfirmed);
    if (!$cliSetupSucceeded) $CommandStatus = 1; }
  else if (in_array('--uninstall-depends', $cliArguments, TRUE)) {
    warningEntry('Command line invocation. Removing dependencies.');
    $cliDependencyToken = deriveStartupKey('dependency-write');
    list ($cliSetupSucceeded, $cliSetupCount) = uninstallDepends($cliDependencyToken, $cliSubsystem, $cliConfirmed);
    if (!$cliSetupSucceeded) $CommandStatus = 1; }
  // / The listener service unit, generated from the live configuration, the Environment Manager's timer & every timer the
  // / application asks for through --Engine Timer Provider--. No timer is enabled here.
  // / Setup Core owns them all. Dependency Core is already loaded by the time we get here.
  else if (in_array('--install-service', $cliArguments, TRUE)) {
    list ($cliSetupIsAvailable, $cliSetupVersion) = verifyCoreComponent('Setup Core', 'Engine'.$DirSep.'Cores'.$DirSep.'setupCore.php', 'SetupCoreVersion', $RequiredSetupCoreVersion);
    if (!$cliSetupIsAvailable) {
      $CommandStatus = 1;
      print($Lol.'This operation needs the Setup Core component, which is unavailable.'.$Lol.$Lol); }
    else if (!$RunningAsRoot) {
      warningEntry('A service unit installation was refused for an unauthorized user.');
      $CommandStatus = 1;
      print($Lol.'Installing a service unit is only available to root.'.$Lol);
      print($Lol.'  sudo php '.engineApplicationEntryPoint().' --setup --install-service'.$Lol.$Lol); }
    else {
      logEntry('Command line invocation. Installing the listener service unit & the Environment Manager timer.');
      print($Lol.'Installing the listener service unit.'.$Lol);
      list ($cliCommandSucceeded, $cliCommandDetail) = installListenerService(TRUE, TRUE);
      // / An application that runs no listener has none to install, & that is not a failure, from v4.3.1.
      // / Until then this command could only fail for one, because a listener that is skipped is not one that was installed.
      // / A listener that is wanted & skipped, as it is where systemd is not running, fails the command as it always did.
      if (!$cliCommandSucceeded && !($cliCommandDetail === 'skipped' && !$EnableResourceAwareness)) $CommandStatus = 1;
      print($Lol.'Installing the Environment Manager timer.'.$Lol);
      list ($cliTimerInstalled, $cliTimerStatus) = installEnvironmentTimer(FALSE);
      // / A host without systemd skips the timer & says so, & that is not a failure.
      if (!$cliTimerInstalled && $cliTimerStatus !== 'skipped') $CommandStatus = 1;
      // / The timers an application asks for are installed with it, from v4.3.1, & none is enabled.
      // / A host without systemd skips them too. One that was refused or could not be written fails the command.
      if (function_exists('installApplicationTimers')) list ($cliSchedulesAreCurrent, $cliScheduleStatuses) = installApplicationTimers(TRUE);
      if (!$cliSchedulesAreCurrent) $CommandStatus = 1;
      print($Lol); } }
  // / These two install dependencies AND configure, so both components are needed.
  else if (in_array('--install-complete', $cliArguments, TRUE) or in_array('--reinstall-existing', $cliArguments, TRUE)) {
    list ($cliSetupIsAvailable, $cliSetupVersion) = verifyCoreComponent('Setup Core', 'Engine'.$DirSep.'Cores'.$DirSep.'setupCore.php', 'SetupCoreVersion', $RequiredSetupCoreVersion);
    if (!$cliSetupIsAvailable) {
      print($Lol.'This operation also needs the Setup Core component, which is unavailable.'.$Lol);
      $CommandStatus = 1;
      print('Dependencies can still be managed with --setup --check-depends & --install-depends.'.$Lol.$Lol); }
    else {
      $cliDependencyToken = deriveStartupKey('dependency-write');
      if (in_array('--install-complete', $cliArguments, TRUE)) {
        logEntry('Command line invocation. Performing a complete installation.');
        list ($cliCommandSucceeded, $cliCommandDetail) = runCompleteInstall($cliDependencyToken, $cliConfirmed);
        if (!$cliCommandSucceeded) $CommandStatus = 1; }
      else {
        logEntry('Command line invocation. Reinstalling in place.');
        $cliCommandSucceeded = runReinstallExisting($cliTarget, $cliConfirmed);
        if (!$cliCommandSucceeded) $CommandStatus = 1; } } }
  // / --setup with no option is a request to see what --setup can do.
  // / The options come from engineSetupOptionRows(), which --help-all prints them from too, from v5.1.7.
  else {
    print($Lol.'Setup options'.$Lol);
    printHelpRows(engineSetupOptionRows());
    print($Lol.'Every option above is used WITH --setup, never on its own.'.$Lol);
    print('  sudo php '.engineApplicationEntryPoint().' --setup --check-depends'.$Lol.$Lol); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cliDependencyIsAvailable, $cliManifestIsAvailable, $cliDependenciesReady, $cliCommandSucceeded, $cliCacheWasBuilt, $cliSetupSucceeded, $cliSetupIsAvailable, $cliTimerInstalled, $cliSubsystemIsKnown, $cliDependencyVersion, $cliSubsystem, $cliManifestVersion, $cliSubsystemName, $cliCommandDetail, $cliTimerStatus, $cliDependencyToken, $cliSetupVersion, $cliManifestEntries, $cliManifestEntry, $cliSubsystemNames, $cliDependencyFindings, $cliOptionalProblems, $cliDetectedCount, $cliSetupCount, $cliSchedulesAreCurrent, $cliScheduleStatuses, $cliArguments, $cliTarget, $cliConfirmed);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to operate the listener & the workers it tracks.
  // / Handle every listener command through one gate.
  // / Refusing here rather than falling through means a real command is never reported
  // / as an unrecognized one, which sent an authorized user hunting for a typo.
// / Accepts the command, its target, whether the operator confirmed in advance, the user
// / & whether that user may run the listener, in that order. Returns the exit status.
function runEngineListenerCommand($cliCommand, $cliTarget, $cliConfirmed, $cliWhoami, $cliListenerAuthorized) {
  // / Set variables.
  global $Lol, $InstLoc, $ApacheUser, $RunningAsRoot, $ResourceAwarenessActive, $ManagerSocketTimeout, $EnableMemoryProtection;
  $CommandStatus = 0;
  $cliActionConfirmed = $cliMessageDelivered = $cliWorkerManagerLoaded = FALSE;
  $cliMessageReply = $cliAccountOutput = array();
  $cliWorkerManagerVersion = $cliHandedCommand = '';
  $cliAccountExit = 1;
  if (!$cliListenerAuthorized) {
    warningEntry('A listener command was refused for an unauthorized user.');
    $CommandStatus = 1;
    print($Lol.'The '.$cliCommand.' command is only available to root or '.$ApacheUser.'.'.$Lol);
    print('You are running as '.$cliWhoami.'.'.$Lol);
    print($Lol.'  sudo php '.engineApplicationEntryPoint().' '.$cliCommand.$Lol);
    print('  sudo -u '.$ApacheUser.' php '.engineApplicationEntryPoint().' '.$cliCommand.$Lol.$Lol);
    print('A standard user\'s secret cannot start a listener a worker can reach.'.$Lol.$Lol); }
  else if (!$ResourceAwarenessActive) {
    $CommandStatus = 1;
    print($Lol.'Resource awareness is unavailable. The Core Manager component is missing or does not match this core.'.$Lol.$Lol); }
  // / Root operates none of the running listener, because the manager list & the processes it names are the web server account's.
  // / Root confirms a destructive command itself, because an administrator is at the terminal.
  // / It then hands the command to that account, as -l is handed over, with the answer already given.
  // / The account signals only what it could already signal.
  // / -l is not here, because startCoreManagerListener already hands it over.
  // / -k with no target stops through that same account below, once it is no longer root.
  else if ($RunningAsRoot && ($cliCommand === '-k' or $cliCommand === '--kill' or $cliCommand === '--kill-all-workers' or $cliCommand === '--kill-every-worker')) {
    if ($cliCommand === '--kill-all-workers') $cliActionConfirmed = confirmDestructiveAction('This ends every tracked conversion in progress. Users will lose work.', $cliConfirmed);
    else if ($cliCommand === '--kill-every-worker') $cliActionConfirmed = confirmDestructiveAction('This ends EVERY PHP process owned by '.$ApacheUser.' on this host. Other applications sharing this server, such as WordPress or OwnCloud, will lose every session in progress.', $cliConfirmed);
    else $cliActionConfirmed = TRUE;
    if (!$cliActionConfirmed) $CommandStatus = 1;
    else {
      logEntry('Command line invocation. Handing '.$cliCommand.' to '.$ApacheUser.'.');
      // / -y is appended ONLY for the two commands that prompt, so the account does not ask
      // / again with no terminal to answer on. -k never prompts, & -k reads its target from the
      // / second argument, so appending -y there made the account read -y as a worker to kill.
      $cliHandedCommand = 'php '.escapeshellarg($InstLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint()).' '.escapeshellarg($cliCommand)
        .($cliTarget !== '' ? ' '.escapeshellarg($cliTarget) : '')
        .(($cliCommand === '--kill-all-workers' or $cliCommand === '--kill-every-worker') ? ' -y' : '').' 2>&1';
      list ($cliAccountOutput, $cliAccountExit) = runAsAccount($cliHandedCommand, (string)$ApacheUser);
      print(implode($Lol, $cliAccountOutput).$Lol);
      if ($cliAccountExit !== 0) $CommandStatus = 1; } }
  // / Start the listener.
  else if ($cliCommand === '-l' or $cliCommand === '--listen') {
    logEntry('Command line invocation. Starting the Core Manager listener.');
    if (!startCoreManagerListener()) $CommandStatus = 1; }
  // / Stop the listener with no target, or end one worker with a target.
  else if ($cliCommand === '-k' or $cliCommand === '--kill') {
    if ($cliTarget === '') {
      logEntry('Command line invocation. Stopping the Core Manager listener.');
      if (!stopCoreManagerListener()) $CommandStatus = 1; }
    else {
      logEntry('Command line invocation. Terminating worker '.$cliTarget.'.');
      if (!killTargetedWorker($cliTarget)) $CommandStatus = 1; } }
  // / End every TRACKED worker.
  else if ($cliCommand === '--kill-all-workers') {
    $cliActionConfirmed = confirmDestructiveAction('This ends every tracked conversion in progress. Users will lose work.', $cliConfirmed);
    // / Declining a destructive action aborts it, & an abort exits 1, as it does for apt.
    if (!$cliActionConfirmed) $CommandStatus = 1;
    if ($cliActionConfirmed) {
      warningEntry('Command line invocation. Terminating every tracked worker.');
      // / The Resource Manager is asked to do this rather than the registry being walked from here, because it owns the registry.
      // / kill-tracked is a request type the Resource Manager already answers, & the Worker Manager sends it for the same purpose.
      // / The Resource Manager listens on the internal channel, which is what the Worker Manager uses.
      list ($cliMessageDelivered, $cliMessageReply) = sendManagerMessage(buildManagerSocketPath('resource-manager'), array('RequestType' => 'kill-tracked'), 'internal', (int)$ManagerSocketTimeout);
      if ($cliMessageDelivered && isset($cliMessageReply['Reason'])) print($Lol.$cliMessageReply['Reason'].$Lol);
      else if ($cliMessageDelivered) print($Lol.'The Resource Manager accepted the request & said nothing about it.'.$Lol);
      else {
        warningEntry('The Resource Manager could not be reached, so no tracked worker was ended.');
        $CommandStatus = 1;
        print($Lol.'The Resource Manager is not reachable. Nothing was ended.'.$Lol);
        print('Start the listener, or use --kill-every-worker to end every process directly.'.$Lol); } } }
  // / End every PHP process owned by the web server user.
  // / This reaches unrelated applications sharing the host & says so before it runs.
  else if ($cliCommand === '--kill-every-worker') {
    $cliActionConfirmed = confirmDestructiveAction('This ends EVERY PHP process owned by '.$ApacheUser.' on this host. Other applications sharing this server, such as WordPress or OwnCloud, will lose every session in progress.', $cliConfirmed);
    if (!$cliActionConfirmed) $CommandStatus = 1;
    if ($cliActionConfirmed) {
      warningEntry('Command line invocation. Terminating every process owned by the web server user.');
      // / killEveryWorker lives in the Worker Manager, which only a manager process loads.
      // / This called it without loading it, so a confirmed --kill-every-worker was a fatal
      // / undefined function every time, the worst moment to fail. It is loaded here the
      // / version checked way every manager is, & a refusal is said rather than thrown.
      if (!function_exists('killEveryWorker') && function_exists('loadEngineManager')) list ($cliWorkerManagerLoaded, $cliWorkerManagerVersion) = loadEngineManager('workerManager.php');
      if (!function_exists('killEveryWorker')) {
        $CommandStatus = 1;
        print($Lol.'The Worker Manager could not be loaded, so nothing was ended. The log says why.'.$Lol.$Lol); }
      else print($Lol.'Terminated '.killEveryWorker().' process(es).'.$Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cliActionConfirmed, $cliMessageDelivered, $cliWorkerManagerLoaded, $cliMessageReply, $cliAccountOutput, $cliWorkerManagerVersion, $cliHandedCommand, $cliAccountExit, $cliCommand, $cliTarget, $cliConfirmed, $cliWhoami, $cliListenerAuthorized);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to answer the two workflow commands.
// / Accepts the arguments, the command, its target & whether it was confirmed, in that order. Returns the exit status.
// / --run-workflow is how a request starts a workflow's worker, & is never typed by a person. Its target is the job.
// / --workflow lists, checks, installs & removes workflows, & the dispatcher has already refused a write to anybody but root.
// / Both need the Workflow Core, which the application loads & pins, so neither runs without it.
function runEngineWorkflowCommand($cliArguments, $cliCommand, $cliTarget, $cliConfirmed) {
  // / Set variables.
  global $WorkflowCoreActive, $Lol, $EnableMemoryProtection;
  $CommandStatus = 1;
  $workerRanJob = FALSE;
  if (empty($WorkflowCoreActive) or !function_exists('runWorkflowWorker') or !function_exists('runWorkflowAdminCommand')) {
    warningEntry('The command '.$cliCommand.' was refused because the Workflow Core is unavailable.');
    print($Lol.'The Workflow Core is unavailable. Run  php '.engineApplicationEntryPoint().' -v  to see why.'.$Lol.$Lol); }
  else if ($cliCommand === '--run-workflow') list ($workerRanJob, $CommandStatus) = runWorkflowWorker((string)$cliTarget);
  else $CommandStatus = runWorkflowAdminCommand($cliArguments, $cliTarget, $cliConfirmed);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $workerRanJob, $cliArguments, $cliCommand, $cliTarget, $cliConfirmed);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list what the running tree lacks that installing it needs.
// / Accepts no arguments.
// / Returns the paths it lacks, each relative to the running tree.
// / -fp installs the running tree when it is not the installation, & three files decide whether it can.
// / The Engine's configuration loads the application's contract, which names the repair & everything the installer copies.
// / Setup Core holds the installer, which compares the tree with the installation before it copies anything.
// / Without any one of them -fp would correct nothing & install nothing, & still report success.
function listMissingInstallEssentials() {
  // / Set variables.
  global $InstLoc, $EnableMemoryProtection;
  $MissingEssentials = array();
  $essentialPaths = array('Resources'.DIRECTORY_SEPARATOR.'Engine'.DIRECTORY_SEPARATOR.'engineConfig.php', 'Resources'.DIRECTORY_SEPARATOR.'Contract'.DIRECTORY_SEPARATOR.'app-engine-config.php', 'Resources'.DIRECTORY_SEPARATOR.'Engine'.DIRECTORY_SEPARATOR.'Cores'.DIRECTORY_SEPARATOR.'setupCore.php');
  $essentialPath = '';
  foreach ($essentialPaths as $essentialPath) if (!is_file(rtrim((string)$InstLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$essentialPath)) $MissingEssentials[] = $essentialPath;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $essentialPaths, $essentialPath);
  return $MissingEssentials; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run one of the Engine's root only commands.
// / Accepts the command & its target, in that order. Returns the exit status.
// / The caller has already refused these to anybody but root.
// / -u is root only too, & the application dispatches it, because it loads Setup Core for it.
function runEngineRootCommand($cliCommand, $cliTarget) {
  // / Set variables.
  global $Lol, $InstLoc, $ApplicationLoc, $EnableMemoryProtection;
  $CommandStatus = 0;
  $cliPermissionsFixed = $cliManagerAvailable = $cliPassCompleted = FALSE;
  $cliPathsCorrected = 0;
  $cliManagerVersion = '';
  $cliPassFindings = $cliMissingEssentials = array();
  // / -fp from a tree that is not the installation installs that tree, so the tree must hold what installing it needs.
  if (($cliCommand === '-fp' or $cliCommand === '--fix-permissions') && (string)$ApplicationLoc !== '' && (string)@realpath((string)$InstLoc) !== (string)@realpath((string)$ApplicationLoc)) $cliMissingEssentials = listMissingInstallEssentials();
  // / The Environment Manager is loaded here by name, through loadEngineRootManager(), & never through loadEngineManager().
  // / getAcceptedManagers() is what the listener dispatches from, & a root role the listener could reach is what its design refuses.
  // / A pass that could not complete exits 1, so a timer reports it as failed.
  // / A pass that found drift has completed & exits 0, & what it found is in root's log, its state file & --status.
  // / See Documentation/ABOUT_ENVIRONMENT_MANAGER.txt.
  if ($cliCommand === '--run-environment-manager') {
    list ($cliManagerAvailable, $cliManagerVersion) = loadEngineRootManager('environmentManager.php');
    if (!$cliManagerAvailable or !function_exists('runEnvironmentManager')) {
      $CommandStatus = 1;
      print($Lol.'The Environment Manager could not be loaded. Root\'s log says why. Nothing was checked or changed.'.$Lol.$Lol); }
    else {
      list ($cliPassCompleted, $cliPassFindings) = runEnvironmentManager();
      if (!$cliPassCompleted) {
        $CommandStatus = 1;
        print($Lol.'The Environment Manager pass did not complete. Root\'s log says why.'.$Lol.$Lol); }
      // / The findings are what the pass found before any repair it made. A repair prints its own
      // / report as it runs, ending with the environment checked again, so that is above these.
      else {
        print($Lol.'Environment Manager pass complete. Findings, before repair:'.$Lol);
        showEnvironmentFindings($cliPassFindings, FALSE);
        print($Lol); } } }
  // / -fp installs the running tree when it is not the installation.
  // / A drop-in carries only the files its release changed, so one unpacked over the web root by mistake is not a whole release.
  // / Without Setup Core there is no installer, & without the Engine's configuration or the contract there is no repair & nothing to copy.
  // / -fp would then correct nothing & install nothing, & report success while the installation runs the release before.
  // / A tree lacking any of the three is refused here, with the direction a tree without an Engine is given.
  // / A tree holding all three reaches the installer, which refuses one that lacks code the installation holds.
  else if (count($cliMissingEssentials) > 0) {
    warningEntry('The command '.$cliCommand.' was refused because '.$InstLoc.' is not the installation & lacks '.implode(' & ', $cliMissingEssentials).'.');
    $CommandStatus = 1;
    print($Lol.'This folder lacks '.implode(' & ', $cliMissingEssentials).', so it is not a whole release & cannot be installed.'.$Lol);
    if (is_dir((string)$ApplicationLoc)) print('The installation is '.$ApplicationLoc.'. Unpack a drop-in into '.$ApplicationLoc.' & run -fp there.'.$Lol.$Lol);
    else print('Install from a whole release.'.$Lol.$Lol); }
  // / Handle the -fp or --fix-permissions arguments.
  // / The repair is the Engine's repairInstallation, with the policies & any further repair the application names in its contract.
  else if ($cliCommand === '-fp' or $cliCommand === '--fix-permissions') {
    logEntry('Command line invocation. Correcting managed permissions.');
    print($Lol.'Correcting permissions on managed paths.'.$Lol);
    list ($cliPermissionsFixed, $cliPathsCorrected) = repairInstallation();
    if (!$cliPermissionsFixed) $CommandStatus = 1;
    print($Lol.($cliPermissionsFixed ? 'Corrected '.$cliPathsCorrected.' path(s).' : 'Corrected '.$cliPathsCorrected.' path(s), & the repair is not finished. See the lines above.').$Lol.$Lol); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cliPermissionsFixed, $cliManagerAvailable, $cliPassCompleted, $cliPathsCorrected, $cliManagerVersion, $cliPassFindings, $cliMissingEssentials, $cliCommand, $cliTarget);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to sweep expired sessions from the command line.
// / Accepts the threshold the operator supplied, if any. Returns the exit status.
// / The caller has already refused this to anybody but root & the web server account.
// /
// / A bare -c sweeps by --File Deletion Age Threshold--, & sweeps nothing where it is 0, which keeps files forever, from v5.0.0.
// / -c now & -c with a number of minutes sweep by what they name, 0 included, because the operator named it.
// / Root does not sweep, & hands the sweep to the web server account instead.
// / Every name in a session folder belongs to that account, which could swap it for a link between examination & removal.
// / Run through runAsAccount, the sweep can only remove what that account could already remove.
// / The temporary location is swept whole, not one request's session folder.
function runEngineCleanCommand($cliTarget) {
  // / Set variables.
  global $Lol, $InstLoc, $DirSep, $ConvertTemp, $ConvertLoc, $ProtectedRootDirs, $RunningAsRoot, $ApacheUser, $EnableMemoryProtection;
  $CommandStatus = 0;
  $cliTempCleaned = $cliTempDeepCleaned = $cliDataCleaned = $cliDataDeepCleaned = FALSE;
  $sessionsAreSwept = TRUE;
  $cliThreshold = 0;
  $accountOutput = array();
  $accountExitCode = 1;
  $cliTarget = strtolower((string)$cliTarget);
  if ($RunningAsRoot) {
    logEntry('Command line invocation. Handing the manual clean to '.$ApacheUser.'.');
    list ($accountOutput, $accountExitCode) = runAsAccount('php '.escapeshellarg($InstLoc.$DirSep.engineApplicationEntryPoint()).' -c'.($cliTarget === '' ? '' : ' '.escapeshellarg($cliTarget)).' 2>&1', (string)$ApacheUser);
    print(implode($Lol, $accountOutput).$Lol);
    if ($accountExitCode !== 0) $CommandStatus = 1; }
  else {
    logEntry('Command line invocation. Performing a manual clean.');
    // / A threshold of zero expires everything, because every session is older than nothing.
    if ($cliTarget === 'now') $cliThreshold = 0;
    // / ctype_digit rather than is_numeric, because is_numeric accepts a negative & a
    // / negative threshold would expire every session while looking like a normal number.
    else if ($cliTarget !== '' && ctype_digit($cliTarget)) $cliThreshold = (int)$cliTarget;
    else {
      if ($cliTarget !== '') {
        warningEntry('An unrecognized clean threshold was supplied. Using the configured default.');
        print($Lol.'Unrecognized threshold. Supply a whole number of minutes, or now.'.$Lol); }
      list ($sessionsAreSwept, $cliThreshold) = resolveDeleteThreshold(); }
    if (!$sessionsAreSwept) {
      print($Lol.'--File Deletion Age Threshold-- is 0, which keeps files forever, so nothing was swept. Supply a number of minutes, or now, to sweep anyway.'.$Lol.$Lol);
      logEntry('Manual clean requested. --File Deletion Age Threshold-- is 0, which keeps files forever, so nothing was swept.'); }
    else {
      print($Lol.'Cleaning sessions older than '.$cliThreshold.' minute(s).'.$Lol);
      logEntry('Manual clean requested. Threshold set to '.$cliThreshold.' minute(s).');
      list ($cliTempCleaned, $cliTempDeepCleaned) = cleanDataLocation($ConvertTemp, 'Temporary files', $cliThreshold, $ProtectedRootDirs, array($ConvertTemp));
      print('  Temporary location   '.($cliTempCleaned ? 'OK' : 'FAILED').($cliTempDeepCleaned ? ', removed expired sessions' : ', nothing was expired').$Lol);
      list ($cliDataCleaned, $cliDataDeepCleaned) = cleanDataLocation($ConvertLoc, 'Data location', $cliThreshold, $ProtectedRootDirs, array($ConvertLoc));
      print('  Data location        '.($cliDataCleaned ? 'OK' : 'FAILED').($cliDataDeepCleaned ? ', removed expired sessions' : ', nothing was expired').$Lol);
      if (!$cliTempCleaned or !$cliDataCleaned) print($Lol.'One or more locations could not be cleaned. See the log for the reason.'.$Lol);
      if (!$cliTempCleaned or !$cliDataCleaned) $CommandStatus = 1;
      print($Lol); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cliTempCleaned, $cliTempDeepCleaned, $cliDataCleaned, $cliDataDeepCleaned, $cliThreshold, $sessionsAreSwept, $accountOutput, $accountExitCode, $cliTarget);
  return $CommandStatus; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the version every file matching a pattern declares.
// / Accepts a pattern relative to the installation & the name the version is declared under.
// / Returns the versions keyed by path, & whether every matching file declared one, in that order.
// / SCRIPT_VERSION is read the way a shell script declares it. Every other name is read the
// / way a PHP file declares it, at the start of a line, so a version quoted in a comment is
// / never mistaken for a declaration. From v5.1.7, AppVersion is read as an app's manifest
// / names its Version, which is JSON, & which the App Core holds to naming it once.
function readDeclaredVersions($sourcePattern, $versionName) {
  // / Set variables.
  global $InstLoc, $EnableMemoryProtection;
  $DeclaredVersions = array();
  $EveryFileDeclares = FALSE;
  $sourcePaths = $versionMatches = array();
  $sourcePath = $sourceContents = $versionPattern = '';
  // / A pattern that climbs out of the installation, or a name that is not a plain word, is
  // / refused. Both come from the contract, & neither ever needs to.
  if (strpos((string)$sourcePattern, '..') === FALSE && preg_match('/^\w+$/', (string)$versionName) === 1) {
    $versionPattern = ($versionName === 'SCRIPT_VERSION') ? '/^SCRIPT_VERSION="v?([0-9]+\.[0-9]+\.[0-9]+(?:u?r)?)"/m' : '/^\s*\$'.$versionName.'\s*=\s*\'v?([0-9]+\.[0-9]+\.[0-9]+(?:u?r)?)\';/m';
    // / An app's manifest is JSON, from v5.1.7, & names its Version once, as the App Core holds it to.
    if ($versionName === 'AppVersion') $versionPattern = '/"Version"\s*:\s*"v?([0-9]+\.[0-9]+\.[0-9]+(?:u?r)?)"/';
    $sourcePaths = glob(rtrim((string)$InstLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.ltrim((string)$sourcePattern, DIRECTORY_SEPARATOR));
    if (is_array($sourcePaths) && !empty($sourcePaths)) $EveryFileDeclares = TRUE;
    if (is_array($sourcePaths)) foreach ($sourcePaths as $sourcePath) {
      $sourceContents = (string)@file_get_contents($sourcePath);
      if (preg_match($versionPattern, $sourceContents, $versionMatches) === 1) $DeclaredVersions[$sourcePath] = $versionMatches[1];
      else $EveryFileDeclares = FALSE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $sourcePaths, $versionMatches, $sourcePath, $sourceContents, $versionPattern, $sourcePattern, $versionName);
  return array($DeclaredVersions, $EveryFileDeclares); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide what one pin should say.
// / Accepts the pin's current version, & the pattern & name its version is declared under.
// / Returns the status, the version that ships & a detail, in that order.
// / The status is 'ok', 'differs', 'hand', 'refused' or 'absent'. A pin nothing declares is set by
// / hand. A pin whose components disagree, or where one of them declares nothing, cannot be
// / built, because writing either version would hide the disagreement rather than settle it.
// / A bootstrap script the application does not ship is absent, from v5.1.0, & is no failure, because an application need not
// / ship one, as the kit's Starter ships none, & a script that is not there is never run. Every other pin names what ships.
function resolvePinVersion($pinnedVersion, $sourcePattern, $versionName) {
  // / Set variables.
  global $InstLoc, $EnableMemoryProtection;
  $PinStatus = 'hand';
  $ShippedVersion = $PinDetail = '';
  $declaredVersions = $distinctVersions = array();
  $everyFileDeclares = FALSE;
  if ($sourcePattern === '') $PinDetail = 'no shipped file declares it';
  else if ($versionName === 'SCRIPT_VERSION' && strpos((string)$sourcePattern, '..') === FALSE
    && empty(glob(rtrim((string)$InstLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.ltrim((string)$sourcePattern, DIRECTORY_SEPARATOR)))) {
    $PinStatus = 'absent';
    $PinDetail = 'the application ships no bootstrap script'; }
  else {
    list ($declaredVersions, $everyFileDeclares) = readDeclaredVersions($sourcePattern, $versionName);
    $distinctVersions = array_values(array_unique($declaredVersions));
    $PinStatus = 'refused';
    if (empty($declaredVersions)) $PinDetail = 'nothing matching '.$sourcePattern.' declares '.$versionName;
    else if (!$everyFileDeclares) $PinDetail = 'a file matching '.$sourcePattern.' declares no '.$versionName;
    else if (count($distinctVersions) > 1) $PinDetail = 'the files matching '.$sourcePattern.' declare '.implode(' & ', $distinctVersions);
    else {
      $ShippedVersion = $distinctVersions[0];
      $PinStatus = ($ShippedVersion === ltrim((string)$pinnedVersion, 'vV')) ? 'ok' : 'differs'; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $declaredVersions, $distinctVersions, $everyFileDeclares, $pinnedVersion, $sourcePattern, $versionName);
  return array($PinStatus, $ShippedVersion, $PinDetail); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe the line one pin is written on.
// / Accepts the pin's style & its key. Returns the pattern that finds the pin's version.
// / A variable pin is written as $Required<Key> = 'v#.#.#'; in the application's entry point.
// / An entry pin is written as '<Key>' => 'v#.#.#' in a pin table. The key is matched as a
// / whole name, so writing one pin can never move its neighbour.
// / The pattern captures what comes before the version, the version, & what comes after it.
function pinLinePattern($pinStyle, $pinKey) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PinPattern = '';
  $quotedKey = preg_quote((string)$pinKey, '/');
  if ($pinStyle === 'variable') $PinPattern = '/^(\s*\$Required'.$quotedKey.'\s*=\s*\'v?)([0-9]+\.[0-9]+\.[0-9]+(?:u?r)?)(\';)/m';
  else $PinPattern = '/^(\s*\''.$quotedKey.'\'\s*=>\s*\'v?)([0-9]+\.[0-9]+\.[0-9]+(?:u?r)?)(\')/m';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $quotedKey, $pinStyle, $pinKey);
  return $PinPattern; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list every version pin the build is responsible for.
// / Accepts nothing. Returns the pins, & whether the entry point's pins could be read, in that order.
// / Each pin is the file it is written in, its style & key there, the version it says now,
// / & the pattern & name its version is declared under. Pins live in four places.
// /   The application's entry point pins the kernel, the Engine, its cores & the bootstrap
// /   script, & whatever $EnginePinSources in the contract names.
// /   getAcceptedManagers() pins each manager, getAcceptedEngineManifest() the Engine's half of the dependency manifest, & from v4.3.1
// /   getAcceptedEnvironmentCore() the Environment Core.
// /   $EngineAcceptedPipelines in the contract pins each pipeline.
// /   $EngineAcceptedSharedModules in the contract pins each shared module.
// /   $EngineAcceptedApps in the contract pins each app, from v5.1.7, & each reads its
// /   version from its manifest, app.json.
// / The Engine knows where its own components live, so the contract names only the
// / application's, & an entry there can never redirect a pin the Engine owns.
function listEnginePins() {
  // / Set variables.
  global $InstLoc, $DirSep, $EnginePinSources, $EngineAcceptedPipelines, $EngineAcceptedSharedModules, $EngineAcceptedGates, $EngineAcceptedApps, $EnableMemoryProtection;
  $EnginePins = array();
  $EntryPinsReadable = FALSE;
  $engineSources = $pinSources = $pinMatches = $pinMatch = array();
  $entryPath = $entryContents = $enginePath = $contractFile = $pinKey = $pinVersion = '';
  $engineSources = array('KernelVersion' => 'Resources/Kernel/kernel.php', 'EngineVersion' => 'Resources/Engine/engine.php', 'SetupCoreVersion' => 'Resources/Engine/Cores/setupCore.php',
    'DependencyCoreVersion' => 'Resources/Engine/Cores/dependencyCore.php', 'PipelineCoreVersion' => 'Resources/Engine/Cores/pipelineCore.php', 'WorkflowCoreVersion' => 'Resources/Engine/Cores/workflowCore.php', 'AuthenticationCoreVersion' => 'Resources/Engine/Cores/authenticationCore.php', 'EmailCoreVersion' => 'Resources/Engine/Cores/emailCore.php', 'EventCoreVersion' => 'Resources/Engine/Cores/eventCore.php', 'PageCoreVersion' => 'Resources/Engine/Cores/pageCore.php', 'StorageCoreVersion' => 'Resources/Engine/Cores/storageCore.php', 'EncryptionCoreVersion' => 'Resources/Engine/Cores/encryptionCore.php', 'GateCoreVersion' => 'Resources/Engine/Cores/gateCore.php', 'AppCoreVersion' => 'Resources/Engine/Cores/appCore.php', 'ConfigScript' => 'Documentation/Build/'.engineApplicationSlug().'-setup.sh');
  $pinSources = array_merge((isset($EnginePinSources) && is_array($EnginePinSources)) ? $EnginePinSources : array(), $engineSources);
  $entryPath = $InstLoc.$DirSep.engineApplicationEntryPoint();
  $enginePath = $InstLoc.$DirSep.'Resources'.$DirSep.'Engine'.$DirSep.'engine.php';
  $contractFile = contractPath('app-engine-config.php');
  $entryContents = (string)@file_get_contents($entryPath);
  if ($entryContents !== '') $EntryPinsReadable = TRUE;
  preg_match_all('/^\s*\$Required(\w+?(?:Version|Script))\s*=\s*\'v?([0-9]+\.[0-9]+\.[0-9]+(?:u?r)?)\';/m', $entryContents, $pinMatches, PREG_SET_ORDER);
  foreach ($pinMatches as $pinMatch) $EnginePins[] = array('File' => $entryPath, 'Style' => 'variable', 'Key' => $pinMatch[1], 'Label' => '$Required'.$pinMatch[1], 'Pinned' => $pinMatch[2],
    'Pattern' => isset($pinSources[$pinMatch[1]]) ? $pinSources[$pinMatch[1]] : '', 'Name' => ($pinMatch[1] === 'ConfigScript') ? 'SCRIPT_VERSION' : $pinMatch[1]);
  foreach (getAcceptedManagers() as $pinKey => $pinVersion) $EnginePins[] = array('File' => $enginePath, 'Style' => 'entry', 'Key' => $pinKey, 'Label' => 'Manager '.$pinKey, 'Pinned' => ltrim($pinVersion, 'vV'),
    'Pattern' => 'Resources/Engine/Managers/'.basename($pinKey), 'Name' => 'ManagerVersion');
  foreach (getAcceptedRootManagers() as $pinKey => $pinVersion) $EnginePins[] = array('File' => $enginePath, 'Style' => 'entry', 'Key' => $pinKey, 'Label' => 'Manager '.$pinKey, 'Pinned' => ltrim($pinVersion, 'vV'),
    'Pattern' => 'Resources/Engine/Managers/'.basename($pinKey), 'Name' => 'ManagerVersion');
  foreach (getAcceptedEngineManifest() as $pinKey => $pinVersion) $EnginePins[] = array('File' => $enginePath, 'Style' => 'entry', 'Key' => $pinKey, 'Label' => 'Engine manifest', 'Pinned' => ltrim($pinVersion, 'vV'),
    'Pattern' => 'Resources/Engine/'.basename($pinKey), 'Name' => 'EngineDependsVersion');
  foreach (getAcceptedEnvironmentCore() as $pinKey => $pinVersion) $EnginePins[] = array('File' => $enginePath, 'Style' => 'entry', 'Key' => $pinKey, 'Label' => 'Environment Core', 'Pinned' => ltrim($pinVersion, 'vV'),
    'Pattern' => 'Resources/Engine/Cores/'.basename($pinKey), 'Name' => 'EnvironmentCoreVersion');
  if (isset($EngineAcceptedPipelines) && is_array($EngineAcceptedPipelines)) foreach ($EngineAcceptedPipelines as $pinKey => $pinVersion) $EnginePins[] = array('File' => $contractFile, 'Style' => 'entry', 'Key' => $pinKey,
    'Label' => 'Pipeline '.$pinKey, 'Pinned' => ltrim($pinVersion, 'vV'), 'Pattern' => 'Resources/Pipelines/'.basename($pinKey).'/pipelineConfig.php', 'Name' => 'PipelineVersion');
  if (isset($EngineAcceptedSharedModules) && is_array($EngineAcceptedSharedModules)) foreach ($EngineAcceptedSharedModules as $pinKey => $pinVersion) $EnginePins[] = array('File' => $contractFile, 'Style' => 'entry', 'Key' => $pinKey,
    'Label' => 'Shared '.$pinKey, 'Pinned' => ltrim($pinVersion, 'vV'), 'Pattern' => 'Resources/Pipelines/Shared/'.basename($pinKey), 'Name' => 'SharedModuleVersion');
  // / Each gate program the application accepts is pinned in its contract, as a shared module is, from v5.1.0.
  if (isset($EngineAcceptedGates) && is_array($EngineAcceptedGates)) foreach ($EngineAcceptedGates as $pinKey => $pinVersion) $EnginePins[] = array('File' => $contractFile, 'Style' => 'entry', 'Key' => $pinKey,
    'Label' => 'Gate '.$pinKey, 'Pinned' => ltrim($pinVersion, 'vV'), 'Pattern' => 'Resources/Pipelines/Gates/'.basename($pinKey), 'Name' => 'GateProgramVersion');
  // / Each app the application accepts is pinned in its contract, from v5.1.7, & reads its version from its manifest.
  if (isset($EngineAcceptedApps) && is_array($EngineAcceptedApps)) foreach ($EngineAcceptedApps as $pinKey => $pinVersion) $EnginePins[] = array('File' => $contractFile, 'Style' => 'entry', 'Key' => $pinKey,
    'Label' => 'App '.$pinKey, 'Pinned' => ltrim((string)$pinVersion, 'vV'), 'Pattern' => 'Resources/Apps/'.basename((string)$pinKey).'/app.json', 'Name' => 'AppVersion');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $engineSources, $pinSources, $pinMatches, $pinMatch, $entryPath, $entryContents, $enginePath, $contractFile, $pinKey, $pinVersion);
  return array($EnginePins, $EntryPinsReadable); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write new versions into the pins one file holds.
// / Accepts the file & the new versions, keyed by style & then by pin key.
// / Returns whether every pin was found once & written.
// / Only the version between the quotes changes. The line, its leading v & the rest of the
// / file stay exactly as they were, & the file is read back to prove the write landed.
function writePinsToFile($pinFile, $newVersions) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PinsWereWritten = FALSE;
  $fileContents = $updatedContents = $pinStyle = $pinKey = $newVersion = '';
  $styleVersions = array();
  $replacementCount = $bytesWritten = 0;
  $fileContents = (string)@file_get_contents($pinFile);
  $updatedContents = $fileContents;
  if ($fileContents !== '') {
    $PinsWereWritten = TRUE;
    foreach ($newVersions as $pinStyle => $styleVersions) foreach ($styleVersions as $pinKey => $newVersion) {
      $updatedContents = preg_replace(pinLinePattern($pinStyle, $pinKey), '${1}'.$newVersion.'${3}', $updatedContents, 1, $replacementCount);
      if ($replacementCount !== 1) $PinsWereWritten = FALSE; }
    if ($PinsWereWritten && $updatedContents !== $fileContents) {
      $bytesWritten = @file_put_contents($pinFile, $updatedContents, LOCK_EX);
      if ($bytesWritten !== strlen($updatedContents) or (string)@file_get_contents($pinFile) !== $updatedContents) $PinsWereWritten = FALSE; } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $fileContents, $updatedContents, $pinStyle, $pinKey, $newVersion, $styleVersions, $replacementCount, $bytesWritten, $pinFile, $newVersions);
  return $PinsWereWritten; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to build every version pin from the components that ship, for --build.
// / Accepts the action & a second target, which is --write or nothing.
// / Returns the exit status & whether every pin now matches what ships, in that order.
// / A pin is never edited by hand. Each one is read from the component it names, so a pin
// / & its component can only disagree when the components themselves do, & the build
// / refuses that rather than choosing a side. Without --write nothing is changed & a pin
// / that would change exits 1, so the same command is the check a release runs before it
// / is tagged. With --write every pin that differs is rewritten & the result is checked.
// / This rewrites source files. It is the developer's build step & never an operator's.
// / Raising a component's version is still the developer's decision. The build only makes
// / every pin agree with the versions the developer chose.
function runEngineBuildCommand($cliTarget, $cliSecondTarget) {
  // / Set variables.
  global $Lol, $InstLoc, $DirSep, $EnableMemoryProtection;
  $CommandStatus = 0;
  $PinsMatch = FALSE;
  $buildAction = $pinStatus = $shippedVersion = $pinDetail = $statusText = $managerPath = $managerName = $pinFile = '';
  $enginePins = $enginePin = $pendingWrites = $pinRows = $pinRow = $pinnedManagers = $newVersions = $managerPaths = array();
  $managerPin = '';
  $entryPinsReadable = $writePins = $fileWritten = FALSE;
  $pinsChecked = $pinsMatching = $pinsChanged = $pinsRefused = $pinsByHand = $pinsDiffering = $pinsAbsent = 0;
  $buildAction = ($cliTarget === '') ? '--pins' : $cliTarget;
  $writePins = ($cliSecondTarget === '--write');
  if ($buildAction !== '--pins' or ($cliSecondTarget !== '' && !$writePins)) {
    print($Lol.'Usage: --build --pins            Check every version pin against what ships.'.$Lol.'       --build --pins --write    Rewrite every pin that differs.'.$Lol.$Lol);
    $CommandStatus = 2; }
  else {
    list ($enginePins, $entryPinsReadable) = listEnginePins();
    if (!$entryPinsReadable) {
      warningEntry('The build could not read the pins in '.engineApplicationEntryPoint().'.');
      print($Lol.'The pins in '.engineApplicationEntryPoint().' could not be read.'.$Lol); }
    foreach ($enginePins as $enginePin) {
      list ($pinStatus, $shippedVersion, $pinDetail) = resolvePinVersion($enginePin['Pinned'], $enginePin['Pattern'], $enginePin['Name']);
      if ($pinStatus === 'differs') $pendingWrites[$enginePin['File']][$enginePin['Style']][$enginePin['Key']] = $shippedVersion;
      $pinRows[] = array($enginePin['Label'], $enginePin['Pinned'], $shippedVersion, $pinStatus, $pinDetail, $enginePin['File']); }
    if ($writePins) foreach ($pendingWrites as $pinFile => $newVersions) {
      $fileWritten = writePinsToFile($pinFile, $newVersions);
      if (!$fileWritten) warningEntry('The build could not write the pins in '.$pinFile.'.');
      foreach ($pinRows as $pinRow) if ($pinRow[5] === $pinFile && $pinRow[3] === 'differs') $pinsChanged += ($fileWritten ? 1 : 0); }
    print($Lol.'Version pins'.($writePins ? '' : '. Nothing is changed without --write.').$Lol.$Lol);
    printf('  %-36s %-9s %-9s %s'.$Lol, 'PIN', 'PINNED', 'SHIPS', 'STATUS');
    foreach ($pinRows as $pinRow) {
      $pinsChecked++;
      if ($pinRow[3] === 'ok') $pinsMatching++;
      if ($pinRow[3] === 'refused') $pinsRefused++;
      if ($pinRow[3] === 'hand') $pinsByHand++;
      if ($pinRow[3] === 'differs') $pinsDiffering++;
      if ($pinRow[3] === 'absent') $pinsAbsent++;
      if ($pinRow[3] === 'ok') $statusText = 'OK';
      else if ($pinRow[3] === 'hand') $statusText = 'SET BY HAND, '.$pinRow[4];
      else if ($pinRow[3] === 'refused') $statusText = 'CANNOT BUILD, '.$pinRow[4];
      else if ($pinRow[3] === 'absent') $statusText = 'NOT SHIPPED, '.$pinRow[4];
      else $statusText = $writePins ? 'CHANGED' : 'WOULD CHANGE';
      printf('  %-36s %-9s %-9s %s'.$Lol, $pinRow[0], $pinRow[1], ($pinRow[2] === '' ? '-' : $pinRow[2]), $statusText); }
    // / A manager nothing pins is reported, because nothing refuses it when it is wrong.
    foreach (getAcceptedManagers() as $managerName => $managerPin) $pinnedManagers[] = basename($managerName);
    foreach (getAcceptedRootManagers() as $managerName => $managerPin) $pinnedManagers[] = basename($managerName);
    $managerPaths = glob($InstLoc.$DirSep.'Resources'.$DirSep.'Engine'.$DirSep.'Managers'.$DirSep.'*.php');
    if (!is_array($managerPaths)) $managerPaths = array();
    foreach ($managerPaths as $managerPath) if (!in_array(basename($managerPath), $pinnedManagers, TRUE)) printf('  %-36s %-9s %-9s %s'.$Lol, 'Manager '.basename($managerPath), '-', readComponentVersion('Engine'.$DirSep.'Managers'.$DirSep.basename($managerPath), 'ManagerVersion'), 'NOT PINNED, nothing refuses it when it is wrong');
    $PinsMatch = ($entryPinsReadable && $pinsRefused === 0 && ($pinsMatching + $pinsByHand + $pinsAbsent + ($writePins ? $pinsChanged : 0)) === $pinsChecked);
    if (!$PinsMatch) $CommandStatus = 1;
    print($Lol.'  '.$pinsChecked.' pin(s). '.$pinsMatching.' match, '.($writePins ? $pinsChanged.' changed' : $pinsDiffering.' would change').', '.$pinsRefused.' cannot be built'.($pinsAbsent > 0 ? ', '.$pinsAbsent.' not shipped' : '').' & '.$pinsByHand.' are set by hand.'.$Lol.$Lol);
    logEntry('The build checked '.$pinsChecked.' pin(s)'.($writePins ? ' & changed '.$pinsChanged : '').'. '.$pinsRefused.' could not be built.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $buildAction, $pinStatus, $shippedVersion, $pinDetail, $statusText, $managerPath, $managerName, $pinFile, $enginePins, $enginePin, $pendingWrites, $pinRows, $pinRow, $pinnedManagers, $newVersions, $managerPaths, $managerPin, $entryPinsReadable, $writePins, $fileWritten, $pinsChecked, $pinsMatching, $pinsChanged, $pinsRefused, $pinsByHand, $pinsDiffering, $pinsAbsent, $cliTarget, $cliSecondTarget);
  return array($CommandStatus, $PinsMatch); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to replace the install wide secret with a new one.
// / Accepts whether the action was confirmed in advance with -y. Returns a success boolean.
// / Called by --rotate-secret, never reachable from the web, & root only.
// /
// / Every session ends.
// / Every session folder, token & startup key derives from the secret, so a visitor is given a new session on their next visit & cannot reach their earlier files.
// / Those folders stay where they are & expire on the delete threshold like any other.
// / That is what rotating a secret is for, so the operator is asked first, or answers with -y.
// /
// / The listener holds keys derived from the old secret, so one that is running must be stopped & started again, & root never does either through the web server account's files.
// /   Ask whether a listener is running & stop it before the secret is rewritten.
// /   A service unit that owns the listener is asked through systemctl.
// /   Otherwise the web server account is asked, & it answers & stops with the old key, which is still the one on disk.
// /   A listener that could not be stopped would keep answering with the old key, so nothing is rotated & the operator is told.
// /   Rewrite the secret as root, which is the one part that is root's. The kernel keeps the secret & rewrites it, in settleInstallSecretAsRoot.
// /   Start it again through startCoreManagerListener(), which uses the unit when one owns the listener & hands the start to the web server account when none does.
// / A listener that was not running is left stopped.
// / A container from an image built before v4.0.1 carries the secret that image was built with, & every container started from it shares it.
// / Running this once in each ends that.
// / This does not use sandboxCommand(), because it asks the host's own service manager about the application's units & stops them.
function rotateInstallSecret($rotationConfirmed) {
  // / Set variables.
  global $InstLoc, $SecretKey, $ResourceAwarenessActive, $ApacheUser, $Lol, $EnableMemoryProtection;
  $SecretWasRotated = FALSE;
  $actionIsConfirmed = $listenerWasRunning = $listenerWasStopped = $listenerWasStarted = $secretIsReady = $unitOwnsListener = FALSE;
  $newSecretKey = $entryPath = $unitName = '';
  $statusOutput = $stopOutput = array();
  $statusExit = $stopExit = 1;
  $actionIsConfirmed = confirmDestructiveAction('Rotating the install secret ends every session. Visitors are given a new one & cannot reach their earlier files.', $rotationConfirmed);
  if ($actionIsConfirmed) {
    $entryPath = $InstLoc.DIRECTORY_SEPARATOR.engineApplicationEntryPoint();
    $unitName = engineApplicationSlug().'-listener';
    if ($ResourceAwarenessActive && function_exists('listenerUnitIsInstalled')) $unitOwnsListener = listenerUnitIsInstalled();
    // / Learn whether a listener is running, & stop it, BEFORE the secret is rewritten.
    if ($ResourceAwarenessActive && $unitOwnsListener) {
      exec('systemctl is-active --quiet '.escapeshellarg($unitName).' 2>&1', $statusOutput, $statusExit);
      $listenerWasRunning = ($statusExit === 0);
      if ($listenerWasRunning) {
        exec('systemctl stop '.escapeshellarg($unitName).' 2>&1', $stopOutput, $stopExit);
        $listenerWasStopped = ($stopExit === 0); } }
    else if ($ResourceAwarenessActive && function_exists('runAsAccount')) {
      list ($statusOutput, $statusExit) = runAsAccount('php '.escapeshellarg($entryPath).' --status 2>&1', (string)$ApacheUser);
      $listenerWasRunning = (stripos(implode(' ', $statusOutput), 'RUNNING as process') !== FALSE);
      if ($listenerWasRunning) {
        list ($stopOutput, $stopExit) = runAsAccount('php '.escapeshellarg($entryPath).' -k 2>&1', (string)$ApacheUser);
        $listenerWasStopped = ($stopExit === 0); } }
    if ($listenerWasRunning && !$listenerWasStopped) {
      warningEntry('The install secret was not rotated, because the running listener could not be stopped first. It would have kept answering with the old key.');
      errorEntry('The install secret could not be rotated! The secret in place is unchanged.', 31022, FALSE);
      print($Lol.'The listener is running & could not be stopped, so the install secret was NOT rotated.'.$Lol);
      print('Stop it with  sudo php '.engineApplicationEntryPoint().' -k  & run this again.'.$Lol); }
    else {
      list ($secretIsReady, $newSecretKey) = settleInstallSecretAsRoot(TRUE);
      if (!$secretIsReady) {
        errorEntry('The install secret could not be rotated! The secret in place is unchanged.', 31022, FALSE);
        print($Lol.'The install secret could not be rotated. The secret in place is unchanged.'.$Lol); }
      else {
        $SecretWasRotated = TRUE;
        print($Lol.'The install secret was rotated. Every earlier session has ended.'.$Lol);
        // / $SecretKey is the documented exception to convention 3 & is assigned here because
        // / nothing in this process derives a key again, but a reader that did would get the new one.
        $SecretKey = $newSecretKey; }
      // / A listener that was running is started again whether or not the rotation took, because
      // / it was stopped above & the secret on disk is whichever one is in place now.
      if ($listenerWasRunning) $listenerWasStarted = startCoreManagerListener();
      if ($listenerWasRunning && !$listenerWasStarted) print('The listener could not be restarted. Run  sudo php '.engineApplicationEntryPoint().' -l'.$Lol); }
    print($Lol); }
  // / Manually clean up sensitive memory. Every target is passed directly by reference.
  purgeSensitiveMemory($EnableMemoryProtection, $actionIsConfirmed, $listenerWasRunning, $listenerWasStopped, $listenerWasStarted, $secretIsReady, $unitOwnsListener, $newSecretKey, $entryPath, $unitName, $statusOutput, $stopOutput, $statusExit, $stopExit, $rotationConfirmed);
  return $SecretWasRotated; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to move this process out of the folder the operator started it in, for a command that moves the installation.
// / Accepts nothing. Returns whether the process now works from the filesystem root.
// / -fp, -u & --setup --install-complete move the installation aside, & each run removes what the last one moved aside, so a
// / shell that was inside the installation is left in the installation it replaced, & after another run in no folder at all.
// / A process working in a folder that is gone hands it to every program it starts, & dash says getcwd() failed for each.
// / The filesystem root is never moved, so each of these works from there, from v5.1.0. None of them takes a path an
// / operator names, so nothing is read from the folder that is left. The kernel keeps that folder in $OperatorFolder.
function leaveOperatorFolder() {
  // / Set variables.
  $RootWasEntered = FALSE;
  $RootWasEntered = @chdir(DIRECTORY_SEPARATOR);
  if (!$RootWasEntered) warningEntry('The filesystem root could not be entered, so this command works in the folder it was started in.');
  return $RootWasEntered; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run one of the Engine's commands, or say that the command is not one.
// / Accepts the argument list, the command, its target, a second target & whether the
// / operator confirmed in advance, in that order.
// / Returns whether the command was the Engine's & the exit status it earned, in that order.
// / A command that is not the Engine's returns FALSE & 0 & has done nothing, so runEngineCommandLine()
// / reports it unrecognized. The order of the tests is the order the application's own chain used,
// / so every command meets the same refusal it always did. -u is tested last, as it was.
function dispatchEngineCommand($cliArguments, $cliCommand, $cliTarget, $cliSecondTarget, $cliConfirmed) {
  // / Set variables.
  global $RunningAsRoot, $CurrentUser, $ApacheUser, $EnableMemoryProtection;
  $CommandWasHandled = TRUE;
  $CommandStatus = 0;
  $cliListenerAuthorized = $cliPinsMatch = $rootWasEntered = FALSE;
  $cliWhoami = $typedTarget = '';
  // / Every command the listener owns. Recognized for all users & refused for the wrong one.
  $listenerCommands = array('-l', '--listen', '-k', '--kill', '--kill-all-workers', '--kill-every-worker');
  // / Every command Setup Core, Dependency Core & Pipeline Core answer.
  $setupCommands = array('--config', '--setup', '--pipeline');
  // / Every Engine command that needs root & nothing less.
  $rootCommands = array('-fp', '--fix-permissions', '--run-environment-manager');
  // / The sweep removes the web server account's own files, so root & that account may ask for it, & root hands it over.
  $cleanCommands = array('-c', '--clean');
  // / The developer's build commands. They rewrite source files, so they need write access to
  // / the tree & nothing more. An operator never has a reason to run one.
  $buildCommands = array('--build');
  // / The entry points the listener starts its managers through. Never typed by a person.
  $managerCommands = array('--start-core-manager', '--run-core-manager', '--start-manager');
  // / The entry point a request starts a workflow's worker through, & the command an administrator reads & installs workflows with.
  $workflowCommands = array('--run-workflow', '--workflow');
  // / The updater, which installs a release of the application. Root only.
  $updateCommands = array('-u', '--update');
  // / Only the web server user & root may operate the listener.
  // / A standard user holds a per user secret, which cannot derive a valid startup key.
  // / The web server user must hold the install secret for every listener command, every
  // / manager entry point & --status, or the keys they derive are refused. Which secret an
  // / account holds is the kernel's to decide, before this Engine is loaded.
  if ($RunningAsRoot or $CurrentUser === $ApacheUser) $cliListenerAuthorized = TRUE;
  $cliWhoami = ($CurrentUser === '' ? 'an unidentified user' : $CurrentUser);
  // / parseArgumentVector lowercases a target, & a refusal that suggests a command repeats the target as it was typed, because an identifier & a path keep their case.
  $typedTarget = (isset($cliArguments[0]) && strpos((string)$cliArguments[0], '=') !== FALSE) ? trim(explode('=', (string)$cliArguments[0], 2)[1]) : trim((string)($cliArguments[1] ?? ''));
  // / --help-all is answered for any user, as -h is, from v5.1.7. The kernel answers -h itself, & hands this one here.
  if ($cliCommand === '--help-all') $CommandStatus = (showHelpInfo(TRUE) ? 0 : 1);
  else if (in_array($cliCommand, $managerCommands, TRUE)) $CommandStatus = runEngineManagerEntry($cliCommand, $cliTarget, $cliSecondTarget);
  // / The looking glass asks the listener for as long as it is open, so it is root's & the web server account's, as the listener is.
  else if ($cliCommand === '--status' && $cliTarget === '--watch' && !$cliListenerAuthorized) $CommandStatus = refuseCommandForUser('--status --watch', $cliWhoami, 'The looking glass was refused for an unauthorized user.');
  else if ($cliCommand === '--status' && $cliTarget === '--watch') $CommandStatus = watchEngineStatus();
  else if ($cliCommand === '--status') $CommandStatus = showEngineStatus($cliWhoami, $cliListenerAuthorized);
  // / A build that reports no failure but no match is still a failure, so the second value is
  // / held against the first rather than trusted to agree with it.
  else if (in_array($cliCommand, $buildCommands, TRUE)) {
    list ($CommandStatus, $cliPinsMatch) = runEngineBuildCommand($cliTarget, $cliSecondTarget);
    if (!$cliPinsMatch && $CommandStatus === 0) $CommandStatus = 1; }
  // / Every setup & config command is root only, & is refused here rather than partway through its own work.
  // / --detect-capabilities writes a cache & --config writes config.php, & a standard user can write neither.
  // / --pipeline is exempt, because it only reads, & any user may run it.
  else if (in_array($cliCommand, $setupCommands, TRUE) && $cliCommand !== '--pipeline' && !$RunningAsRoot) $CommandStatus = refuseCommandForUser($cliCommand, $cliWhoami, 'A setup command was refused for an unauthorized user.');
  else if ($cliCommand === '--pipeline') $CommandStatus = runEnginePipelineCommand($cliTarget, $cliSecondTarget);
  else if ($cliCommand === '--config') $CommandStatus = runEngineConfigCommand($cliArguments, $cliConfirmed);
  // / --install-complete installs the tree that runs, as -fp does, so it works from the filesystem root too, from v5.1.0.
  else if ($cliCommand === '--setup') {
    if (in_array('--install-complete', $cliArguments, TRUE)) $rootWasEntered = leaveOperatorFolder();
    $CommandStatus = runEngineSetupCommand($cliArguments, $cliTarget, $cliConfirmed); }
  else if (in_array($cliCommand, $listenerCommands, TRUE)) $CommandStatus = runEngineListenerCommand($cliCommand, $cliTarget, $cliConfirmed, $cliWhoami, $cliListenerAuthorized);
  // / A root only command issued by a standard user is named rather than dismissed, & told
  // / it needs root rather than being allowed to run & quietly achieve nothing.
  else if (in_array($cliCommand, $cleanCommands, TRUE) && !$cliListenerAuthorized) $CommandStatus = refuseCommandForUser($cliCommand, $cliWhoami, 'A clean was refused for an unauthorized user.');
  else if (in_array($cliCommand, $cleanCommands, TRUE)) $CommandStatus = runEngineCleanCommand($cliTarget);
  else if (in_array($cliCommand, $rootCommands, TRUE) && !$RunningAsRoot) $CommandStatus = refuseCommandForUser($cliCommand, $cliWhoami, 'A root only command was refused for an unauthorized user.');
  // / -fp installs the tree that runs where it is not the installation, & removes what an earlier run moved aside, so it works from the
  // / filesystem root, from v5.1.0. The Environment Manager's pass moves nothing.
  else if (in_array($cliCommand, $rootCommands, TRUE)) {
    if ($cliCommand !== '--run-environment-manager') $rootWasEntered = leaveOperatorFolder();
    $CommandStatus = runEngineRootCommand($cliCommand, $cliTarget); }
  // / Rotating the install secret stops & starts the listener, so it is the Engine's command, & root's alone.
  // / The kernel rewrites the secret itself.
  // / Accounts are the web server account's, so --account is that account's & root's, & root hands it to that account.
  else if ($cliCommand === '--account' && !$cliListenerAuthorized) $CommandStatus = refuseCommandForUser($cliCommand, $cliWhoami, 'An account command was refused for an unauthorized user.');
  else if ($cliCommand === '--account') $CommandStatus = runEngineAccountCommand($cliArguments, $cliTarget, $cliConfirmed);
  // / What the libraries hold is the web server account's, so --storage is that account's & root's, & root hands it to that account, from v5.1.0.
  else if ($cliCommand === '--storage' && !$cliListenerAuthorized) $CommandStatus = refuseCommandForUser($cliCommand, $cliWhoami, 'A storage command was refused for an unauthorized user.');
  else if ($cliCommand === '--storage') $CommandStatus = runEngineStorageCommand($cliArguments, $cliTarget, $cliConfirmed);
  else if ($cliCommand === '--rotate-secret' && !$RunningAsRoot) $CommandStatus = refuseCommandForUser($cliCommand, $cliWhoami, 'A root only command was refused for an unauthorized user.');
  else if ($cliCommand === '--rotate-secret') {
    warningEntry('Command line invocation. Rotating the install secret.');
    if (!rotateInstallSecret($cliConfirmed)) $CommandStatus = 1; }
  // / Installing & removing a workflow write the installed library, which is root's, so both are refused here for anybody else.
  // / --install-staged begins with --install, so a workflow an administrator staged is installed by root alone too.
  // / --workflow is refused by what it was asked to do, because --list & --check are anybody's & only a write is root's.
  // / So the refusal names the option as typed, & the command it suggests is the whole one.
  else if ($cliCommand === '--workflow' && !$RunningAsRoot && (strpos((string)$cliTarget, '--install') === 0 or strpos((string)$cliTarget, '--remove') === 0)) $CommandStatus = refuseCommandForUser($cliCommand.' '.$typedTarget, $cliWhoami, 'A workflow command that writes the installed library was refused for an unauthorized user.');
  // / Discarding a staged workflow removes names in Staged, which is the web server account's, so root hands it to that account & nobody else may run it, as --account.
  else if ($cliCommand === '--workflow' && !$cliListenerAuthorized && strpos((string)$cliTarget, '--discard-staged') === 0) $CommandStatus = refuseCommandForUser($cliCommand.' '.$typedTarget, $cliWhoami, 'A workflow command that discards a staged workflow was refused for an unauthorized user.');
  else if (in_array($cliCommand, $workflowCommands, TRUE)) $CommandStatus = runEngineWorkflowCommand($cliArguments, $cliCommand, $cliTarget, $cliConfirmed);
  // / -u installs a release of the application from where its updates come from, & it is root's alone.
  else if (in_array($cliCommand, $updateCommands, TRUE) && !$RunningAsRoot) $CommandStatus = refuseCommandForUser($cliCommand, $cliWhoami, 'A root only command was refused for an unauthorized user.');
  // / An update moves the installation it replaces aside, so it works from the filesystem root, from v5.1.0.
  else if (in_array($cliCommand, $updateCommands, TRUE)) {
    $rootWasEntered = leaveOperatorFolder();
    $CommandStatus = runEngineUpdateCommand($cliTarget); }
  else $CommandWasHandled = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $rootWasEntered, $cliListenerAuthorized, $cliPinsMatch, $cliWhoami, $typedTarget, $listenerCommands, $setupCommands, $rootCommands, $cleanCommands, $buildCommands, $managerCommands, $workflowCommands, $updateCommands, $cliArguments, $cliCommand, $cliTarget, $cliSecondTarget, $cliConfirmed);
  return array($CommandWasHandled, $CommandStatus); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to run a command line the kernel hands the Engine, which is every command but -v, -h & --app.
// / Accepts the argument list, the command, its target, a second target & whether the operator confirmed in advance, in that order.
// / Returns the exit status the command earned.
// / dispatchEngineCommand() runs the command, & one it does not recognize is a mistake rather than a web request.
// / An option belonging to one of the Engine's commands is named with its owner, from the Engine's own map, because an option typed
// / alone is the commonest mistake there is. It was the application's parseCommandLine() until v4.2.4.
function runEngineCommandLine($cliArguments, $cliCommand, $cliTarget, $cliSecondTarget, $cliConfirmed) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CommandStatus = 0;
  $commandWasHandled = $argumentWasAnOption = FALSE;
  list ($commandWasHandled, $CommandStatus) = dispatchEngineCommand($cliArguments, $cliCommand, $cliTarget, $cliSecondTarget, $cliConfirmed);
  if (!$commandWasHandled) {
    warningEntry('Command line invocation with an unrecognized argument.');
    $CommandStatus = 2;
    $argumentWasAnOption = reportUnrecognizedArgument($cliCommand, engineSubOptionOwners()); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $commandWasHandled, $argumentWasAnOption, $cliArguments, $cliCommand, $cliTarget, $cliSecondTarget, $cliConfirmed);
  return (int)$CommandStatus; }
// / -----------------------------------------------------------------------------------
?>
