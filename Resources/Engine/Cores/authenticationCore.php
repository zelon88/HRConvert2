<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProprietary Engine, Copyright on 11/13/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / File Information ...
// / v5.1.8.
// / The Authentication Core, one of the Engine's cores.
// / It keeps accounts, signs users in & out, confirms an address, recovers an account & limits how often each may be tried.
// / A signed in page holds a key in its memory & nowhere a browser keeps for a site, so no cookie is ever set.
// / The page presents its key with every request, & exchanges it on a timer for a new one. A key is spent by the exchange.
// / Every account, sign in, code & count of failures is a file below Accounts in the data location, outside the web root.
// / Each is read as text & never executed, & each is changed under a lock on the file itself.
// / A signed in user's files are kept in a folder of their own below Users, which no sweep removes.
// / A signed in user may choose how long their files are kept, from v4.2.3, & the Authentication Manager's sweep removes a file kept longer.
// / A signed in user may change their own password & their own address, from v5.0.0, with the password they have now.
// / From v5.1.0, where a library is at the user level, each user is given a key of their own as they sign in, wrapped under
// / their password with Argon2id & kept in Keys, apart from their account. A sign in keeps it for its page, wrapped for the key the page
// / holds, & a change of password wraps it again. A password reset locks it, & a recovery key the user chose to make unlocks it.
// / From v5.1.1 every page is kept out of a frame of a page of another site.
// / From v5.1.7 an administrator's page may see every account, & confirm, disable or enable one, or end every sign in it has,
// / each change with the administrator's own password again. An administrator's own account & every other administrator's are changed
// / only at --account, so no page can lock an administrator out.
// / From v5.1.7 a signed in user may keep the interface, the language & the color their pages are drawn in, in their account,
// / which the Page Core draws every page they are signed in to with, where each is still offered.
// / From v5.1.5 an attempt is counted before it is judged, a trade of a key asked again is answered with the same key, & an upload
// / is signed in by a pass its page took for it, however long it takes.
// / The Email Core sends each code. Without it, signing in with valid credentials still works, & every email that would
// / have been sent & every incorrect password is a warning in the log.
// / The application pins it exactly via $RequiredAuthenticationCoreVersion, & the Engine loads it where authentication is on.
// / Error block 43000 through 43019 is reserved for the Authentication Core.
// / See Documentation/ABOUT_AUTHENTICATION.txt.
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
$AuthenticationCoreVersion = 'v5.1.8';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to read what the application & its administrator say about accounts.
// / Accepts nothing. Returns the settings, keyed by what this core calls them.
// / Each is read through applicationSetting(), so this core never knows what the application calls a setting.
// / Authentication is on only where the Engine's capability is on & the administrator set it to TRUE, as authenticationIsOn() decides.
// / The address an email names is the server's full address where the application has worked it out, & the server's name before it has.
// / Each number is held to a floor, so a value too small to work cannot lock every user out.
// / A key lives at least ten seconds & is exchanged at least twice in its life, & the grace for the key before it is a third of its life.
// / RecoveryKeys is offered, required or forbidden, from v5.1.0, as readRecoveryKeySetting() reads it, so reading the settings
// / logs nothing.
// / TermsFile & PrivacyFile name the text files holding this server's terms of service & privacy policy, from v5.1.0, & are empty
// / where none is offered. RequireAgreement says whether a user must agree to them, & AgreeAgain whether they agree again once either
// / changes, as agreementDocuments() reads them.
// / PassWindow is --Sign In Upload Pass Window--, the seconds within which an upload must begin once its page is given a pass for it,
// / from v5.1.5, as spendUploadPass() judges it. It covers the pass reaching the page & the upload's first line reaching the server,
// / & none of the time the upload takes. It is at least 1, & at most a key's life, so a pass never lets an upload begin later than
// / the key that asked for it could have begun one.
function authenticationSettings() {
  // / Set variables.
  global $EnableMemoryProtection;
  $AuthenticationSettings = array();
  $keyLifetime = $exchangeInterval = 0;
  $serverAddress = $recoveryPolicy = '';
  $policyIsValid = FALSE;
  $serverAddress = (string)applicationSetting('ServerURL', '');
  if (trim($serverAddress) === '') $serverAddress = (string)applicationSetting('ServerName', '');
  $keyLifetime = max(10, (int)applicationSetting('SignInKeyLifetime', 30));
  $exchangeInterval = min(max(2, (int)applicationSetting('SignInExchangeInterval', 6)), (int)floor($keyLifetime / 2));
  list ($recoveryPolicy, $policyIsValid) = readRecoveryKeySetting();
  $AuthenticationSettings = array(
    'Enabled' => authenticationIsOn(),
    'AllowAnonymous' => (applicationSetting('AllowAnonymousVisitors', TRUE) === TRUE),
    'AllowRegistration' => (applicationSetting('AllowRegistration', TRUE) === TRUE),
    'RequireConfirmation' => (applicationSetting('RequireEmailConfirmation', TRUE) !== FALSE),
    'QuotaMegabytes' => max(0, (int)applicationSetting('UserStorageQuota', 1024)),
    'KeyLifetime' => $keyLifetime,
    'ExchangeInterval' => $exchangeInterval,
    'KeyGrace' => max(3, (int)floor($keyLifetime / 3)),
    'PassWindow' => min(max(1, (int)applicationSetting('SignInUploadPassWindow', 5)), $keyLifetime),
    'MaximumLifetime' => max(0, (int)applicationSetting('SignInMaximumLifetime', 43200)),
    'MinimumPasswordLength' => max(8, (int)applicationSetting('MinimumPasswordLength', 12)),
    'AttemptLimit' => max(1, (int)applicationSetting('SignInAttemptLimit', 5)),
    'AttemptWindow' => max(60, (int)applicationSetting('SignInAttemptWindow', 900)),
    'UnconfirmedLifetime' => max(600, (int)applicationSetting('UnconfirmedAccountLifetime', 86400)),
    'RecoveryLifetime' => max(300, (int)applicationSetting('RecoveryCodeLifetime', 1800)),
    'RecoveryKeys' => $recoveryPolicy,
    'TermsFile' => is_string(applicationSetting('TermsOfServiceFile', '')) ? trim((string)applicationSetting('TermsOfServiceFile', '')) : '',
    'PrivacyFile' => is_string(applicationSetting('PrivacyPolicyFile', '')) ? trim((string)applicationSetting('PrivacyPolicyFile', '')) : '',
    'RequireAgreement' => (applicationSetting('RequireAgreement', FALSE) === TRUE),
    'AgreeAgain' => (applicationSetting('RequireAgreementAgain', TRUE) !== FALSE),
    'AccountLoc' => rtrim((string)applicationSetting('AccountLocation', ''), DIRECTORY_SEPARATOR),
    'UserLoc' => rtrim((string)applicationSetting('UserLocation', ''), DIRECTORY_SEPARATOR),
    'Title' => (string)applicationSetting('ApplicationTitle', engineApplicationName()),
    'Address' => $serverAddress);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $keyLifetime, $exchangeInterval, $serverAddress, $recoveryPolicy, $policyIsValid);
  return $AuthenticationSettings; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read one of this core's own fields from a request.
// / Accepts the field's name & its kind. Returns the value & whether it is one this core may use, in that order.
// / A field that is missing, is not a string or is longer than any field this core takes is not usable.
// / A username, a code, a key, an action & a lifetime are sanitized, & refused when sanitizing changed them, so a value is never quietly altered.
// / A lifetime is usable only where accountFileLifetimes() offers it, from v4.2.3.
// / An address is checked rather than sanitized, because sanitize() removes the @ every address has.
// / A password is the one field that is neither. It is checked for its length & its encoding, hashed at once, & never written,
// / logged or shown. sanitize() removes characters, & two different passwords it reduced to one would both open the account.
// / A recovery key, from v5.1.0, is a secret as a password is, & is checked the same way. It is letters, digits, dashes &
// / spaces, as readRecoveryKey() reads it, & is never written, logged or shown.
// / An agreement, from v5.1.0, is the hash of the documents a page showed its user, which it sends once they tick that they
// / agree, as judgeAgreement() reads it. A page is terms or privacy as well, from v5.1.0, which shows one of them.
// / An action may be account-confirm, account-disable, account-enable or account-signout as well, from v5.1.7, which an
// / administrator's page sends with the username of the account it changes as SignInAccount, a username like any other.
// / An action may be appearance as well, from v5.1.7, which a user's own page sends with the interface, the language or the
// / color they chose, each a choice, as appearanceChoiceIsUsable() reads it, sanitized & refused where sanitizing changed it.
// / A trade's number, from v5.1.5, is the 32 hexadecimal digits a page sends with a trade of its key, as exchangeSignInKey() reads
// / it. An action is pass as well, from v5.1.5, which asks for a pass for an upload, & a pass is read as a key is.
function authenticationInput($fieldName, $fieldKind) {
  // / Set variables.
  global $EnableMemoryProtection;
  $InputValue = '';
  $InputIsUsable = FALSE;
  $rawValue = $cleanValue = '';
  $valueWasCleaned = FALSE;
  if (isset($_POST[$fieldName]) && is_string($_POST[$fieldName]) && strlen($_POST[$fieldName]) <= 2048) $rawValue = (string)$_POST[$fieldName];
  if ($rawValue !== '') {
    if ($fieldKind === 'password') {
      if (strlen($rawValue) <= 1024 && mb_check_encoding($rawValue, 'UTF-8') && strpos($rawValue, "\0") === FALSE) list ($InputValue, $InputIsUsable) = array($rawValue, TRUE); }
    else if ($fieldKind === 'recovery') {
      if (preg_match('/^[0-9A-Za-z \-]{55,128}$/D', $rawValue) === 1) list ($InputValue, $InputIsUsable) = array($rawValue, TRUE); }
    else if ($fieldKind === 'email') {
      if (accountAddressIsUsable($rawValue)) list ($InputValue, $InputIsUsable) = array($rawValue, TRUE); }
    else {
      list ($cleanValue, $valueWasCleaned) = sanitize($rawValue, TRUE);
      if ($valueWasCleaned && $cleanValue === $rawValue) {
        if ($fieldKind === 'username' && accountUsernameIsUsable($cleanValue)) list ($InputValue, $InputIsUsable) = array($cleanValue, TRUE);
        else if ($fieldKind === 'code' && preg_match('/^[A-HJ-NP-Z2-9]{10}$/', strtoupper($cleanValue)) === 1) list ($InputValue, $InputIsUsable) = array(strtoupper($cleanValue), TRUE);
        else if ($fieldKind === 'key' && preg_match('/^[a-f0-9]{96}$/', $cleanValue) === 1) list ($InputValue, $InputIsUsable) = array($cleanValue, TRUE);
        else if ($fieldKind === 'action' && in_array($cleanValue, array('signin', 'signout', 'register', 'confirm', 'resend', 'recover', 'reset', 'exchange', 'pass', 'page', 'lifetime', 'password', 'address', 'address-confirm', 'recovery-make', 'recovery-unlock',
          'account-confirm', 'account-disable', 'account-enable', 'account-signout', 'appearance'), TRUE)) list ($InputValue, $InputIsUsable) = array($cleanValue, TRUE);
        else if ($fieldKind === 'nonce' && preg_match('/^[a-f0-9]{32}$/', $cleanValue) === 1) list ($InputValue, $InputIsUsable) = array($cleanValue, TRUE);
        else if ($fieldKind === 'page' && in_array($cleanValue, array('signin', 'register', 'confirm', 'recover', 'reset', 'terms', 'privacy'), TRUE)) list ($InputValue, $InputIsUsable) = array($cleanValue, TRUE);
        else if ($fieldKind === 'lifetime' && preg_match('/^[0-9]{1,8}$/', $cleanValue) === 1 && in_array((int)$cleanValue, accountFileLifetimes(), TRUE)) list ($InputValue, $InputIsUsable) = array($cleanValue, TRUE);
        else if ($fieldKind === 'agreement' && preg_match('/^[a-f0-9]{64}$/', $cleanValue) === 1) list ($InputValue, $InputIsUsable) = array($cleanValue, TRUE);
        else if ($fieldKind === 'choice' && appearanceChoiceIsUsable($cleanValue)) list ($InputValue, $InputIsUsable) = array($cleanValue, TRUE); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $rawValue, $cleanValue, $valueWasCleaned, $fieldName, $fieldKind);
  return array($InputValue, $InputIsUsable); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a request sent one of this core's own fields at all, from v5.1.7.
// / Accepts the field's name. Returns TRUE where the request holds it with anything but an empty string, whatever it holds.
// / An action that takes a field or leaves it, as appearance does, refuses a request that sent one authenticationInput() cannot use,
// / rather than act as if it had not been sent. Nothing the field holds is read, so it is never logged or kept.
function authenticationFieldWasSent($fieldName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FieldWasSent = (is_string($fieldName) && isset($_POST[$fieldName]) && $_POST[$fieldName] !== '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $fieldName);
  return $FieldWasSent; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a string may be a username.
// / Accepts the username. Returns TRUE when it may.
// / A username is 3 to 64 letters, digits, dots, dashes & underscores, & begins with a letter or a digit.
// / It is sanitized too, & refused when sanitizing would change it, so a username is never quietly altered.
function accountUsernameIsUsable($accountUsername) {
  // / Set variables.
  global $EnableMemoryProtection;
  $UsernameIsUsable = FALSE;
  $cleanUsername = '';
  $usernameWasCleaned = FALSE;
  if (is_string($accountUsername) && preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,63}$/', $accountUsername) === 1) {
    list ($cleanUsername, $usernameWasCleaned) = sanitize($accountUsername, TRUE);
    $UsernameIsUsable = ($usernameWasCleaned && $cleanUsername === $accountUsername); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanUsername, $usernameWasCleaned, $accountUsername);
  return $UsernameIsUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a string may be an account's email address.
// / Accepts the address. Returns TRUE when it may.
// / Only the plain form is accepted, with no display name, no comment, no quotes & nothing that could end a line of an email.
// / The Email Core checks an address again before it sends to it, because it may be loaded where this core is not.
function accountAddressIsUsable($emailAddress) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AddressIsUsable = FALSE;
  $candidateAddress = is_string($emailAddress) ? $emailAddress : '';
  if (strlen($candidateAddress) >= 6 && strlen($candidateAddress) <= 254 && preg_match('/^[A-Za-z0-9._%+-]{1,64}@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,63}$/', $candidateAddress) === 1 && filter_var($candidateAddress, FILTER_VALIDATE_EMAIL) !== FALSE) $AddressIsUsable = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $candidateAddress, $emailAddress);
  return $AddressIsUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a string may be an interface, a language or a color a user keeps for their pages, from v5.1.7.
// / Accepts the choice. Returns TRUE when it may.
// / A choice is 1 to 64 letters, digits, underscores & dashes. Every name of an interface, code of a language & name of a color
// / the Page Core takes is within that, & the Page Core holds each to its own pattern, & to what is offered, as it draws a page,
// / so this core keeps nothing a page could not be drawn with & never needs the Page Core to be loaded.
function appearanceChoiceIsUsable($choiceValue) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ChoiceIsUsable = (is_string($choiceValue) && preg_match('/^[A-Za-z0-9_\-]{1,64}$/D', $choiceValue) === 1);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $choiceValue);
  return $ChoiceIsUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the interface, the language & the color an account keeps for its pages, from v5.1.7.
// / Accepts the account's record. Returns them, keyed Interface, Language & Color, each an empty string where it keeps none it may.
// / A record that keeps none, keeps something that is not a choice, or was written by an Engine before v5.1.7 keeps none.
function accountAppearance($accountRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AccountAppearance = array('Interface' => '', 'Language' => '', 'Color' => '');
  $keptAppearance = array();
  $choiceName = '';
  $keptAppearance = (is_array($accountRecord) && isset($accountRecord['Appearance']) && is_array($accountRecord['Appearance'])) ? $accountRecord['Appearance'] : array();
  foreach (array('Interface', 'Language', 'Color') as $choiceName) if (isset($keptAppearance[$choiceName]) && appearanceChoiceIsUsable($keptAppearance[$choiceName])) $AccountAppearance[$choiceName] = (string)$keptAppearance[$choiceName];
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $keptAppearance, $choiceName, $accountRecord);
  return $AccountAppearance; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the address a request came from, for counting failures.
// / Accepts nothing. Returns the address, or the word unknown.
// / It is the address the web server saw, & a forwarded header is never trusted, because anybody can send one.
function requestAddress() {
  // / Set variables.
  global $EnableMemoryProtection;
  $RequestAddress = 'unknown';
  $remoteAddress = '';
  $remoteAddress = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
  if (filter_var($remoteAddress, FILTER_VALIDATE_IP) !== FALSE) $RequestAddress = $remoteAddress;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $remoteAddress);
  return $RequestAddress; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the folder one kind of record is kept in, & to make it when it is missing.
// / Accepts the kind, which is Users, Codes, SignIns, Limits or Keys. Returns whether the folder is there & its path, in that order.
// / Keys holds each account's encryption keys, wrapped, from v5.1.0, apart from the account itself, which every sign in rewrites.
// / Accounts itself is made by -fp as root & given to the web server account, & this makes only the folders below it.
// / A folder is the web server account's & 0700, & one that is a link is never used.
function authenticationFolder($recordKind) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderIsReady = FALSE;
  $FolderPath = '';
  $authenticationSettings = array();
  $authenticationSettings = authenticationSettings();
  if ($authenticationSettings['AccountLoc'] !== '' && in_array($recordKind, array('Users', 'Codes', 'SignIns', 'Limits', 'Keys'), TRUE) && is_dir($authenticationSettings['AccountLoc']) && !is_link($authenticationSettings['AccountLoc'])) {
    $FolderPath = $authenticationSettings['AccountLoc'].DIRECTORY_SEPARATOR.$recordKind;
    if (!file_exists($FolderPath) && !is_link($FolderPath)) @mkdir($FolderPath, 0700);
    clearstatcache(TRUE, $FolderPath);
    $FolderIsReady = (is_dir($FolderPath) && !is_link($FolderPath) && is_writable($FolderPath)); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $recordKind);
  return array($FolderIsReady, $FolderPath); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to turn a record into the text of its file.
// / Accepts the record. Returns the text.
// / The first line ends any attempt to run the file as PHP, & the second holds the record as JSON.
// / A record is never included, & the first line is there for a mistake elsewhere rather than for this core.
function authenticationRecordText($authenticationRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordText = '';
  $RecordText = '<?php die(\'ERROR!!! Engine-35000, A record cannot be loaded directly!\'.PHP_EOL); ?>'."\n".(string)json_encode($authenticationRecord, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationRecord);
  return $RecordText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a record from the text of its file.
// / Accepts the text. Returns whether it held a record & the record, in that order.
// / The text must begin with the line authenticationRecordText() writes, so a file that is anything else is never read as a record.
function parseAuthenticationRecord($recordText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordWasParsed = FALSE;
  $AuthenticationRecord = array();
  $headerLine = $recordBody = '';
  $decodedRecord = NULL;
  $lineBreak = 0;
  $headerLine = '<?php die(\'ERROR!!! Engine-35000, A record cannot be loaded directly!\'.PHP_EOL); ?>';
  $lineBreak = strpos((string)$recordText, "\n");
  if ($lineBreak !== FALSE && substr((string)$recordText, 0, $lineBreak) === $headerLine) {
    $recordBody = (string)substr((string)$recordText, $lineBreak + 1);
    $decodedRecord = json_decode($recordBody, TRUE, 16);
    if (is_array($decodedRecord)) list ($RecordWasParsed, $AuthenticationRecord) = array(TRUE, $decodedRecord); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $headerLine, $recordBody, $decodedRecord, $lineBreak, $recordText);
  return array($RecordWasParsed, $AuthenticationRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the file a record is kept in.
// / Accepts the kind of record & its name. Returns the path, or an empty string when either cannot be used.
// / A name is only ever hexadecimal, so no name a user typed can reach a path.
function authenticationRecordPath($recordKind, $recordName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordPath = '';
  $folderIsReady = FALSE;
  $folderPath = '';
  if (preg_match('/^[a-f0-9]{32,64}$/', (string)$recordName) === 1) {
    list ($folderIsReady, $folderPath) = authenticationFolder($recordKind);
    if ($folderIsReady) $RecordPath = $folderPath.DIRECTORY_SEPARATOR.$recordName.'.php'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $folderIsReady, $folderPath, $recordKind, $recordName);
  return $RecordPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a record without changing it.
// / Accepts the path. Returns whether it held a record & the record, in that order.
// / It reads under a shared lock, so it never sees a record half written.
// / A record that is a link, or is larger than any record this core writes, is not read.
function readAuthenticationRecord($recordPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordWasRead = FALSE;
  $AuthenticationRecord = array();
  $recordHandle = NULL;
  $recordText = '';
  clearstatcache(TRUE, (string)$recordPath);
  if ((string)$recordPath !== '' && is_file($recordPath) && !is_link($recordPath) && (int)@filesize($recordPath) <= 65536) $recordHandle = @fopen($recordPath, 'rb');
  if (is_resource($recordHandle)) {
    if (flock($recordHandle, LOCK_SH)) {
      $recordText = (string)stream_get_contents($recordHandle, 65536);
      flock($recordHandle, LOCK_UN); }
    fclose($recordHandle);
    list ($RecordWasRead, $AuthenticationRecord) = parseAuthenticationRecord($recordText); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $recordHandle, $recordText, $recordPath);
  return array($RecordWasRead, $AuthenticationRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a record that must not exist yet.
// / Accepts the path & the record. Returns TRUE when this call made it.
// / The file is created exclusively, so two requests making the same record cannot both succeed.
// / That is what keeps a username unique, without reading a list of every account first.
// / It is written under a lock taken before anything else could open it, so a reader waits for the whole record.
function createAuthenticationRecord($recordPath, $authenticationRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordWasCreated = FALSE;
  $recordHandle = NULL;
  $recordText = '';
  $bytesWritten = 0;
  if ((string)$recordPath !== '') $recordHandle = @fopen($recordPath, 'xb');
  if (is_resource($recordHandle)) {
    @chmod($recordPath, 0600);
    $recordText = authenticationRecordText($authenticationRecord);
    if (flock($recordHandle, LOCK_EX)) {
      $bytesWritten = (int)fwrite($recordHandle, $recordText);
      fflush($recordHandle);
      flock($recordHandle, LOCK_UN); }
    fclose($recordHandle);
    $RecordWasCreated = ($bytesWritten === strlen($recordText));
    // / A record that could not be written whole is removed, so nothing reads half of one.
    if (!$RecordWasCreated) @unlink($recordPath); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $recordHandle, $recordText, $bytesWritten, $recordPath, $authenticationRecord);
  return $RecordWasCreated; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open a record for changing, & hold it until it is saved or released.
// / Accepts the path & whether a missing record may be started empty. Returns the handle, whether a record was read & the record, in that order.
// / The lock is exclusive & on the file itself, so a change is never lost to another made at the same moment.
// / A record removed while this waited for the lock reads as empty, & so reads as missing.
// / A handle that is not a resource means the record could not be opened, & there is nothing to release.
function lockAuthenticationRecord($recordPath, $startMissing) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordHandle = NULL;
  $RecordWasRead = FALSE;
  $AuthenticationRecord = array();
  $recordText = '';
  clearstatcache(TRUE, (string)$recordPath);
  if ((string)$recordPath !== '' && !is_link($recordPath) && ($startMissing or is_file($recordPath))) $RecordHandle = @fopen($recordPath, ($startMissing ? 'c+b' : 'r+b'));
  if (is_resource($RecordHandle)) {
    if ($startMissing) @chmod($recordPath, 0600);
    if (!flock($RecordHandle, LOCK_EX)) {
      fclose($RecordHandle);
      $RecordHandle = NULL; }
    else {
      $recordText = (string)stream_get_contents($RecordHandle, 65536);
      list ($RecordWasRead, $AuthenticationRecord) = parseAuthenticationRecord($recordText); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $recordText, $recordPath, $startMissing);
  return array($RecordHandle, $RecordWasRead, $AuthenticationRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to save a record opened by lockAuthenticationRecord(), & release it.
// / Accepts the handle & the record. Returns TRUE when the whole record was written.
// / The file is emptied & written from its start, while the lock is still held.
function saveAuthenticationRecord($recordHandle, $authenticationRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordWasSaved = FALSE;
  $recordText = '';
  $bytesWritten = 0;
  if (is_resource($recordHandle)) {
    $recordText = authenticationRecordText($authenticationRecord);
    if (ftruncate($recordHandle, 0) && rewind($recordHandle)) $bytesWritten = (int)fwrite($recordHandle, $recordText);
    fflush($recordHandle);
    $RecordWasSaved = ($bytesWritten === strlen($recordText));
    flock($recordHandle, LOCK_UN);
    fclose($recordHandle); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $recordText, $bytesWritten, $recordHandle, $authenticationRecord);
  return $RecordWasSaved; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to release a record opened by lockAuthenticationRecord() without changing it.
// / Accepts the handle. Returns TRUE when there was a record to release.
function releaseAuthenticationRecord($recordHandle) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordWasReleased = FALSE;
  if (is_resource($recordHandle)) {
    flock($recordHandle, LOCK_UN);
    fclose($recordHandle);
    $RecordWasReleased = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $recordHandle);
  return $RecordWasReleased; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to remove a record opened by lockAuthenticationRecord(), & release it.
// / Accepts the handle & the path. Returns TRUE when the record is gone.
// / It is emptied before its name is removed, so a request that was waiting for the lock reads nothing rather than what was removed.
function removeAuthenticationRecord($recordHandle, $recordPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordWasRemoved = FALSE;
  if (is_resource($recordHandle)) {
    ftruncate($recordHandle, 0);
    fflush($recordHandle);
    $RecordWasRemoved = (@unlink($recordPath) or !file_exists($recordPath));
    flock($recordHandle, LOCK_UN);
    fclose($recordHandle); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $recordHandle, $recordPath);
  return $RecordWasRemoved; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read this installation's accounts salt, & to make it the first time it is asked for.
// / Accepts nothing. Returns whether the salt is ready & the salt, in that order.
// / Every record's name is a hash of the salt & what it is about, so a folder listing names no account & no address.
// / It is this installation's own & is never the install secret, so a rotation of the secret keeps every account.
// / It is made exclusively & under a lock, so two first requests cannot make two salts.
function accountsSalt() {
  // / Set variables.
  global $EnableMemoryProtection;
  $SaltIsReady = FALSE;
  $AccountsSalt = '';
  $authenticationSettings = array();
  $saltPath = $newSalt = '';
  $saltWasRead = FALSE;
  $saltRecord = array();
  $authenticationSettings = authenticationSettings();
  if ($authenticationSettings['AccountLoc'] !== '' && is_dir($authenticationSettings['AccountLoc']) && !is_link($authenticationSettings['AccountLoc'])) {
    $saltPath = $authenticationSettings['AccountLoc'].DIRECTORY_SEPARATOR.'salt.php';
    if (!file_exists($saltPath) && !is_link($saltPath)) {
      $newSalt = bin2hex(random_bytes(32));
      if (createAuthenticationRecord($saltPath, array('Salt' => $newSalt))) logEntry('The accounts salt was made at '.$saltPath.'.'); }
    list ($saltWasRead, $saltRecord) = readAuthenticationRecord($saltPath);
    if ($saltWasRead && isset($saltRecord['Salt']) && preg_match('/^[a-f0-9]{64}$/', (string)$saltRecord['Salt']) === 1) list ($SaltIsReady, $AccountsSalt) = array(TRUE, (string)$saltRecord['Salt']);
    else warningEntry('The accounts salt at '.$saltPath.' could not be read or made, so no account can be found.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $saltPath, $newSalt, $saltWasRead, $saltRecord);
  return array($SaltIsReady, $AccountsSalt); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name a record from what it is about.
// / Accepts the salt, the kind of name & its subject. Returns 64 hexadecimal digits.
// / A username & an address are lower cased first, so one name cannot be taken twice by its case.
function accountRecordName($accountsSalt, $nameKind, $nameSubject) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecordName = '';
  $RecordName = hash('sha256', (string)$accountsSalt.'|'.(string)$nameKind.'|'.strtolower((string)$nameSubject));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountsSalt, $nameKind, $nameSubject);
  return $RecordName; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the cost bcrypt hashes a password at, from v5.1.7. Accepts nothing. Returns the cost.
// / It is PHP's own default from 8.4, given here so every PHP hashes at one cost. Each step of it doubles the work, & until v5.1.7 it
// / was the default of the PHP that hashed, which was 10 before 8.4. verifyAccountPassword() adds the work a hash of a lower cost lacks.
function accountBcryptCost() {
  // / Set variables.
  $BcryptCost = 12;
  return $BcryptCost; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hash a password for keeping.
// / Accepts the password. Returns the hash & the scheme that made it, in that order.
// / Argon2id is used where PHP has it. Otherwise bcrypt is used over an HMAC of the password, because bcrypt reads
// / only the first 72 bytes of what it is given, & two passwords that differ after them would otherwise both open the account.
// / The command line's PHP uses bcrypt over an HMAC always, from v5.1.7, because the web server's PHP checks what it hashes, & may
// / be another PHP, built without Argon2id. Every PHP has bcrypt. Until v5.1.7 an account made or given a password at the command line
// / by a PHP with Argon2id could not sign in where the web server's PHP had none, & was told its credentials were wrong.
// / A password a web request hashes is checked by the same PHP, so it is Argon2id wherever that PHP has it.
// / Whichever made a hash, verifyAccountPassword() takes as long to check it.
function hashAccountPassword($accountPassword) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PasswordHash = $PasswordScheme = '';
  $hashedValue = '';
  if (defined('PASSWORD_ARGON2ID') && PHP_SAPI !== 'cli') list ($hashedValue, $PasswordScheme) = array(password_hash((string)$accountPassword, PASSWORD_ARGON2ID), 'argon2id');
  else list ($hashedValue, $PasswordScheme) = array(password_hash(base64_encode(hash_hmac('sha256', (string)$accountPassword, 'HRC2-PASSWORD', TRUE)), PASSWORD_BCRYPT, array('cost' => accountBcryptCost())), 'bcrypt-hmac');
  $PasswordHash = is_string($hashedValue) ? $hashedValue : '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $hashedValue, $accountPassword);
  return array($PasswordHash, $PasswordScheme); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a hash that no password opens, to be checked where an account has none of its kind.
// / Accepts the scheme it is of & the cost of one bcrypt makes, in that order. Returns the hash.
// / It is written from the parameters a new hash is made with & from random bytes, & nothing is hashed to make it, so checking a
// / password against it costs what checking one against a kept hash costs. Until v4.2.1 a hash was made for every sign in without an
// / account, which took as long again as checking it, so how long a wrong password took to refuse said whether the username had one.
function unknownAccountHash($passwordScheme, $bcryptCost) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PasswordHash = '';
  $bcryptAlphabet = './ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
  $bcryptText = '';
  $memoryCost = $timeCost = $threadCount = $characterIndex = 0;
  if ((string)$passwordScheme === 'argon2id') {
    $memoryCost = defined('PASSWORD_ARGON2_DEFAULT_MEMORY_COST') ? (int)PASSWORD_ARGON2_DEFAULT_MEMORY_COST : 65536;
    $timeCost = defined('PASSWORD_ARGON2_DEFAULT_TIME_COST') ? (int)PASSWORD_ARGON2_DEFAULT_TIME_COST : 4;
    $threadCount = defined('PASSWORD_ARGON2_DEFAULT_THREADS') ? (int)PASSWORD_ARGON2_DEFAULT_THREADS : 1;
    $PasswordHash = '$argon2id$v=19$m='.$memoryCost.',t='.$timeCost.',p='.$threadCount.'$'.rtrim(base64_encode(random_bytes(16)), '=').'$'.rtrim(base64_encode(random_bytes(32)), '='); }
  else {
    for ($characterIndex = 0; $characterIndex < 53; $characterIndex++) $bcryptText .= $bcryptAlphabet[random_int(0, 63)];
    $PasswordHash = '$2y$'.sprintf('%02d', (int)$bcryptCost).'$'.$bcryptText; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $bcryptAlphabet, $bcryptText, $memoryCost, $timeCost, $threadCount, $characterIndex, $passwordScheme, $bcryptCost);
  return $PasswordHash; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to check a password against the hash kept for it.
// / Accepts the password, the hash & its scheme. Returns TRUE when the password is the one the hash was made from.
// / Every check does the same work, whichever scheme the kept hash is of & whether there is one, so how long a wrong password takes to
// / refuse says nothing of the account. The command line hashes with bcrypt & a web request with Argon2id, so accounts of both are kept
// / at once. The work is one check with Argon2id, wherever this PHP has it, & bcrypt's at accountBcryptCost(). A kept hash is checked in
// / its own half, & a hash from unknownAccountHash() in each half that has none.
// / A bcrypt hash of a lower cost is followed by one check at that cost & at each cost from it to the last below ours, which adds up to ours.
// / A hash kept with Argon2id cannot be checked by a PHP without it, & says so, from v5.1.7, rather than reading as a wrong password alone.
function verifyAccountPassword($accountPassword, $passwordHash, $passwordScheme) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PasswordIsCorrect = FALSE;
  $argonAnswer = $bcryptAnswer = $workAnswer = FALSE;
  $checkedPassword = $keptAlgorithm = '';
  $hashFacts = array();
  $checkedCost = 0;
  $checkedPassword = ((string)$passwordScheme === 'bcrypt-hmac') ? base64_encode(hash_hmac('sha256', (string)$accountPassword, 'HRC2-PASSWORD', TRUE)) : (string)$accountPassword;
  // / PHP names no algorithm where there is no hash, or one it cannot read, & then neither half is a kept hash's & neither can be right.
  $hashFacts = password_get_info((string)$passwordHash);
  $keptAlgorithm = (string)($hashFacts['algoName'] ?? '');
  $checkedCost = ($keptAlgorithm === 'bcrypt') ? (int)($hashFacts['options']['cost'] ?? 0) : accountBcryptCost();
  if (defined('PASSWORD_ARGON2ID')) $argonAnswer = password_verify($checkedPassword, ($keptAlgorithm === 'argon2id') ? (string)$passwordHash : unknownAccountHash('argon2id', 0));
  $bcryptAnswer = password_verify($checkedPassword, ($keptAlgorithm === 'bcrypt') ? (string)$passwordHash : unknownAccountHash('bcrypt-hmac', $checkedCost));
  while ($checkedCost < accountBcryptCost()) {
    $workAnswer = password_verify($checkedPassword, unknownAccountHash('bcrypt-hmac', $checkedCost));
    $checkedCost++; }
  if ($keptAlgorithm === 'argon2id') $PasswordIsCorrect = $argonAnswer;
  if ($keptAlgorithm === 'bcrypt') $PasswordIsCorrect = $bcryptAnswer;
  if ((string)$passwordHash !== '' && (string)$passwordScheme === 'argon2id' && !defined('PASSWORD_ARGON2ID')) warningEntry('A password kept with Argon2id could not be checked, because this PHP has no Argon2id. An administrator\'s --account --password gives the account one every PHP can check.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $argonAnswer, $bcryptAnswer, $workAnswer, $checkedPassword, $keptAlgorithm, $hashFacts, $checkedCost, $accountPassword, $passwordHash, $passwordScheme);
  return $PasswordIsCorrect; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a kind of attempt may be made again, from one subject.
// / Accepts the kind & the subject. Returns whether it may & the failures counted, in that order.
// / Failures older than the window are forgotten, & a subject at the limit waits until its oldest failure is.
// / The subject is an account's record name or a request's address, & is hashed with the salt before it names a file.
function attemptIsAllowed($attemptKind, $attemptSubject) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AttemptIsAllowed = FALSE;
  $FailuresCounted = 0;
  $authenticationSettings = $limitRecord = array();
  $saltIsReady = $limitWasRead = FALSE;
  $accountsSalt = $limitPath = '';
  $failureTime = 0;
  $authenticationSettings = authenticationSettings();
  list ($saltIsReady, $accountsSalt) = accountsSalt();
  if ($saltIsReady) {
    $limitPath = authenticationRecordPath('Limits', accountRecordName($accountsSalt, 'limit|'.$attemptKind, $attemptSubject));
    list ($limitWasRead, $limitRecord) = readAuthenticationRecord($limitPath);
    if ($limitWasRead && isset($limitRecord['Failures']) && is_array($limitRecord['Failures'])) foreach ($limitRecord['Failures'] as $failureTime) if ((int)$failureTime > time() - $authenticationSettings['AttemptWindow']) $FailuresCounted++;
    $AttemptIsAllowed = ($FailuresCounted < $authenticationSettings['AttemptLimit']); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $limitRecord, $saltIsReady, $limitWasRead, $accountsSalt, $limitPath, $failureTime, $attemptKind, $attemptSubject);
  return array($AttemptIsAllowed, $FailuresCounted); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to count one failed attempt against a subject.
// / Accepts the kind & the subject. Returns the failures now counted inside the window.
// / The record keeps only the failures inside the window, so it never grows past the limit by much.
// / A subject that reaches the limit is a warning, because it is what an attack that guesses looks like.
function recordFailedAttempt($attemptKind, $attemptSubject) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FailuresCounted = 0;
  $authenticationSettings = $limitRecord = $keptFailures = array();
  $saltIsReady = $limitWasRead = FALSE;
  $accountsSalt = $limitPath = '';
  $limitHandle = NULL;
  $failureTime = 0;
  $authenticationSettings = authenticationSettings();
  list ($saltIsReady, $accountsSalt) = accountsSalt();
  if ($saltIsReady) {
    $limitPath = authenticationRecordPath('Limits', accountRecordName($accountsSalt, 'limit|'.$attemptKind, $attemptSubject));
    list ($limitHandle, $limitWasRead, $limitRecord) = lockAuthenticationRecord($limitPath, TRUE);
    if (is_resource($limitHandle)) {
      if ($limitWasRead && isset($limitRecord['Failures']) && is_array($limitRecord['Failures'])) foreach ($limitRecord['Failures'] as $failureTime) if ((int)$failureTime > time() - $authenticationSettings['AttemptWindow']) $keptFailures[] = (int)$failureTime;
      $keptFailures[] = time();
      $keptFailures = array_slice($keptFailures, -1 * ($authenticationSettings['AttemptLimit'] + 1));
      $FailuresCounted = count($keptFailures);
      saveAuthenticationRecord($limitHandle, array('Kind' => (string)$attemptKind, 'Failures' => $keptFailures));
      if ($FailuresCounted === $authenticationSettings['AttemptLimit']) warningEntry('Attempts of the kind '.$attemptKind.' reached the limit of '.$authenticationSettings['AttemptLimit'].' in '.$authenticationSettings['AttemptWindow'].' seconds, & are refused until the oldest is that old.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $limitRecord, $keptFailures, $saltIsReady, $limitWasRead, $accountsSalt, $limitPath, $limitHandle, $failureTime, $attemptKind, $attemptSubject);
  return $FailuresCounted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to count an attempt against a subject before it is made, from v5.1.5.
// / Accepts the kind & the subject. Returns whether the attempt may be made, the failures counted before it & the time it was counted
// / at, in that order.
// / The failures are counted & the attempt is added to them under the record's lock, before the attempt is judged, & no more than the
// / limit are judged inside the window. An attempt that did not fail is taken back with withdrawAttempt(), & a refused attempt counts
// / nothing. A claim that brings a subject to the limit is a warning, as a failure that brought it there was.
// / Where the accounts salt is not ready, nothing is allowed, as before. Where the record cannot be opened or written, the attempt is
// / refused, & that is a warning, because the limit cannot be held until the accounts folder is put right. Its page is answered as
// / though there were too many attempts, & the warning tells the administrator why.
function claimAttempt($attemptKind, $attemptSubject) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AttemptIsAllowed = FALSE;
  $FailuresCounted = $ClaimTime = 0;
  $authenticationSettings = $limitRecord = $keptFailures = array();
  $saltIsReady = $limitWasRead = $recordWasOpened = $claimWasSaved = FALSE;
  $accountsSalt = $limitPath = '';
  $limitHandle = NULL;
  $failureTime = 0;
  $authenticationSettings = authenticationSettings();
  list ($saltIsReady, $accountsSalt) = accountsSalt();
  if ($saltIsReady) $limitPath = authenticationRecordPath('Limits', accountRecordName($accountsSalt, 'limit|'.$attemptKind, $attemptSubject));
  if ($limitPath !== '') list ($limitHandle, $limitWasRead, $limitRecord) = lockAuthenticationRecord($limitPath, TRUE);
  $recordWasOpened = is_resource($limitHandle);
  if ($recordWasOpened) {
    if ($limitWasRead && isset($limitRecord['Failures']) && is_array($limitRecord['Failures'])) foreach ($limitRecord['Failures'] as $failureTime) if ((int)$failureTime > time() - $authenticationSettings['AttemptWindow']) $keptFailures[] = (int)$failureTime;
    $FailuresCounted = count($keptFailures);
    $AttemptIsAllowed = ($FailuresCounted < $authenticationSettings['AttemptLimit']);
    if (!$AttemptIsAllowed) releaseAuthenticationRecord($limitHandle);
    else {
      $ClaimTime = time();
      $keptFailures[] = $ClaimTime;
      $claimWasSaved = saveAuthenticationRecord($limitHandle, array('Kind' => (string)$attemptKind, 'Failures' => $keptFailures)); } }
  if ($saltIsReady && (!$recordWasOpened or ($AttemptIsAllowed && !$claimWasSaved))) {
    list ($AttemptIsAllowed, $ClaimTime) = array(FALSE, 0);
    warningEntry('An attempt of the kind '.$attemptKind.' could not be counted, because the record that counts it could not be opened or written, so it was refused.'); }
  else if ($claimWasSaved && count($keptFailures) === $authenticationSettings['AttemptLimit']) warningEntry('Attempts of the kind '.$attemptKind.' reached the limit of '.$authenticationSettings['AttemptLimit'].' in '.$authenticationSettings['AttemptWindow'].' seconds, & are refused until the oldest is that old.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $limitRecord, $keptFailures, $saltIsReady, $limitWasRead, $recordWasOpened, $claimWasSaved, $accountsSalt, $limitPath, $limitHandle, $failureTime, $attemptKind, $attemptSubject);
  return array($AttemptIsAllowed, $FailuresCounted, $ClaimTime); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take back an attempt claimAttempt() counted, once it did not fail, from v5.1.5.
// / Accepts the kind, the subject & the time the attempt was counted at. Returns TRUE when it was taken back, or nothing was counted.
// / Only that one attempt is taken back, so the failures counted before it, & the attempts counted beside it, stay counted.
// / The record is kept even where nothing is left in it, because a record removed while another attempt waits for its lock would lose
// / what that attempt counts. The Authentication Manager's sweep removes it once nothing in it is inside the window.
function withdrawAttempt($attemptKind, $attemptSubject, $claimTime) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AttemptWasWithdrawn = FALSE;
  $limitRecord = $keptFailures = array();
  $saltIsReady = $limitWasRead = $claimWasFound = FALSE;
  $accountsSalt = $limitPath = '';
  $limitHandle = NULL;
  $failureTime = 0;
  $AttemptWasWithdrawn = ((int)$claimTime <= 0);
  if (!$AttemptWasWithdrawn) list ($saltIsReady, $accountsSalt) = accountsSalt();
  if ($saltIsReady) $limitPath = authenticationRecordPath('Limits', accountRecordName($accountsSalt, 'limit|'.$attemptKind, $attemptSubject));
  if ($limitPath !== '') list ($limitHandle, $limitWasRead, $limitRecord) = lockAuthenticationRecord($limitPath, FALSE);
  if ($limitWasRead && isset($limitRecord['Failures']) && is_array($limitRecord['Failures'])) foreach ($limitRecord['Failures'] as $failureTime) {
    if (!$claimWasFound && (int)$failureTime === (int)$claimTime) $claimWasFound = TRUE;
    else $keptFailures[] = (int)$failureTime; }
  if ($claimWasFound) $AttemptWasWithdrawn = saveAuthenticationRecord($limitHandle, array('Kind' => (string)$attemptKind, 'Failures' => $keptFailures));
  else releaseAuthenticationRecord($limitHandle);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $limitRecord, $keptFailures, $saltIsReady, $limitWasRead, $claimWasFound, $accountsSalt, $limitPath, $limitHandle, $failureTime, $attemptKind, $attemptSubject, $claimTime);
  return $AttemptWasWithdrawn; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to forget the failed attempts counted against a subject.
// / Accepts the kind & the subject. Returns TRUE when nothing is counted against it afterwards.
// / A user who signs in forgets their account's failures, & a request's address keeps its own, so one success does not clear an attack.
function forgetFailedAttempts($attemptKind, $attemptSubject) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FailuresWereForgotten = FALSE;
  $saltIsReady = $limitWasRead = FALSE;
  $accountsSalt = $limitPath = '';
  $limitHandle = NULL;
  $limitRecord = array();
  list ($saltIsReady, $accountsSalt) = accountsSalt();
  if ($saltIsReady) {
    $limitPath = authenticationRecordPath('Limits', accountRecordName($accountsSalt, 'limit|'.$attemptKind, $attemptSubject));
    if ($limitPath !== '' && !file_exists($limitPath)) $FailuresWereForgotten = TRUE;
    else {
      list ($limitHandle, $limitWasRead, $limitRecord) = lockAuthenticationRecord($limitPath, FALSE);
      $FailuresWereForgotten = removeAuthenticationRecord($limitHandle, $limitPath); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $saltIsReady, $limitWasRead, $accountsSalt, $limitPath, $limitHandle, $limitRecord, $attemptKind, $attemptSubject);
  return $FailuresWereForgotten; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether the Email Core is loaded, so a code can be sent.
// / Accepts nothing. Returns TRUE when it is.
function emailCoreIsLoaded() {
  // / Set variables.
  $EmailCoreIsLoaded = function_exists('sendEngineEmail');
  return $EmailCoreIsLoaded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find an account by its username.
// / Accepts the username. Returns whether it was found, the account, its record name & the path to its record, in that order.
// / The record name is returned even for an account that does not exist, so a caller can count failures against it all the same.
function accountByUsername($accountUsername) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AccountWasFound = FALSE;
  $AccountRecord = array();
  $AccountName = $AccountPath = '';
  $saltIsReady = FALSE;
  $accountsSalt = '';
  list ($saltIsReady, $accountsSalt) = accountsSalt();
  if ($saltIsReady && (string)$accountUsername !== '') {
    $AccountName = accountRecordName($accountsSalt, 'account', $accountUsername);
    $AccountPath = authenticationRecordPath('Users', $AccountName);
    list ($AccountWasFound, $AccountRecord) = readAuthenticationRecord($AccountPath);
    if ($AccountWasFound && (!isset($AccountRecord['Username']) or strtolower((string)$AccountRecord['Username']) !== strtolower((string)$accountUsername))) list ($AccountWasFound, $AccountRecord) = array(FALSE, array()); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $saltIsReady, $accountsSalt, $accountUsername);
  return array($AccountWasFound, $AccountRecord, $AccountName, $AccountPath); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep a new code for an account, & only its hash, with anything the purpose must remember until it is used.
// / Accepts the account's record name, the purpose, how many seconds it may be used for & what it must remember. Returns whether it was kept & the code, in that order.
// / The purpose is confirm, recover or address, & a new code replaces the account's last one for the same purpose.
// / address remembers the new address a signed in user asked for, from v5.0.0, because the account keeps its old one until the code is used.
// / A code is ten characters from 32 that cannot be mistaken for each other, so it carries 50 bits & is easy to type.
function keepAccountCode($accountName, $codePurpose, $codeLifetime, $codeMemory) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CodeWasKept = FALSE;
  $AccountCode = '';
  $codeAlphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  $saltIsReady = $codeWasRead = FALSE;
  $accountsSalt = $codePath = '';
  $codeHandle = NULL;
  $codeRecord = array();
  $characterIndex = 0;
  list ($saltIsReady, $accountsSalt) = accountsSalt();
  if ($saltIsReady && in_array($codePurpose, array('confirm', 'recover', 'address'), TRUE)) {
    for ($characterIndex = 0; $characterIndex < 10; $characterIndex++) $AccountCode .= $codeAlphabet[random_int(0, 31)];
    $codePath = authenticationRecordPath('Codes', accountRecordName($accountsSalt, 'code|'.$codePurpose, $accountName));
    list ($codeHandle, $codeWasRead, $codeRecord) = lockAuthenticationRecord($codePath, TRUE);
    if (is_resource($codeHandle)) $CodeWasKept = saveAuthenticationRecord($codeHandle, array('Purpose' => $codePurpose, 'Account' => (string)$accountName, 'CodeHash' => hash('sha256', $accountsSalt.'|code|'.$AccountCode), 'Expires' => time() + (int)$codeLifetime, 'Tries' => 0, 'Memory' => (string)$codeMemory)); }
  if (!$CodeWasKept) $AccountCode = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $codeAlphabet, $saltIsReady, $codeWasRead, $accountsSalt, $codePath, $codeHandle, $codeRecord, $characterIndex, $accountName, $codePurpose, $codeLifetime, $codeMemory);
  return array($CodeWasKept, $AccountCode); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to issue a code for an account, & keep only its hash.
// / Accepts the account's record name, the purpose & how many seconds it may be used for. Returns whether it was kept & the code, in that order.
// / The purpose is confirm or recover, & a new code replaces the account's last one for the same purpose. keepAccountCode() keeps it.
function issueAccountCode($accountName, $codePurpose, $codeLifetime) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CodeWasKept = FALSE;
  $AccountCode = '';
  $noMemory = '';
  if (in_array($codePurpose, array('confirm', 'recover'), TRUE)) list ($CodeWasKept, $AccountCode) = keepAccountCode($accountName, $codePurpose, $codeLifetime, $noMemory);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $noMemory, $accountName, $codePurpose, $codeLifetime);
  return array($CodeWasKept, $AccountCode); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to check a code a user typed against the one kept for their account, & hand back what the code remembered.
// / Accepts the account's record name, the purpose & the code. Returns whether it was right, what was found & what it remembered, in that order.
// / What was found is correct, wrong, expired or missing. A code is spent when it is right, & removed once it expires or has been tried five times.
// / The fifth wrong try is answered as expired, because the code can no longer be used & the user must ask for another.
// / Five tries of 50 bits each is a chance too small to matter, & the count of a request's failures stops anybody trying more codes.
// / What it remembered is handed back only for a code that was right, from v5.0.0.
function spendAccountCode($accountName, $codePurpose, $accountCode) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CodeIsCorrect = FALSE;
  $CodeFinding = 'missing';
  $CodeMemory = '';
  $saltIsReady = $codeWasRead = FALSE;
  $accountsSalt = $codePath = '';
  $codeHandle = NULL;
  $codeRecord = array();
  list ($saltIsReady, $accountsSalt) = accountsSalt();
  if ($saltIsReady) {
    $codePath = authenticationRecordPath('Codes', accountRecordName($accountsSalt, 'code|'.$codePurpose, $accountName));
    list ($codeHandle, $codeWasRead, $codeRecord) = lockAuthenticationRecord($codePath, FALSE);
    if (!is_resource($codeHandle)) $CodeFinding = 'missing';
    else if (!$codeWasRead or !isset($codeRecord['CodeHash'], $codeRecord['Expires'], $codeRecord['Tries']) or (string)($codeRecord['Purpose'] ?? '') !== (string)$codePurpose) {
      removeAuthenticationRecord($codeHandle, $codePath);
      $CodeFinding = 'missing'; }
    else if ((int)$codeRecord['Expires'] < time() or (int)$codeRecord['Tries'] >= 5) {
      removeAuthenticationRecord($codeHandle, $codePath);
      $CodeFinding = 'expired'; }
    else if (hash_equals((string)$codeRecord['CodeHash'], hash('sha256', $accountsSalt.'|code|'.strtoupper((string)$accountCode)))) {
      removeAuthenticationRecord($codeHandle, $codePath);
      list ($CodeIsCorrect, $CodeFinding, $CodeMemory) = array(TRUE, 'correct', (string)($codeRecord['Memory'] ?? '')); }
    else {
      $codeRecord['Tries'] = (int)$codeRecord['Tries'] + 1;
      if ($codeRecord['Tries'] >= 5) list ($CodeFinding, $codeWasRead) = array('expired', removeAuthenticationRecord($codeHandle, $codePath));
      else list ($CodeFinding, $codeWasRead) = array('wrong', saveAuthenticationRecord($codeHandle, $codeRecord)); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $saltIsReady, $codeWasRead, $accountsSalt, $codePath, $codeHandle, $codeRecord, $accountName, $codePurpose, $accountCode);
  return array($CodeIsCorrect, $CodeFinding, $CodeMemory); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to check a code a user typed against the one kept for their account.
// / Accepts the account's record name, the purpose & the code. Returns whether it was right & what was found, in that order.
// / What was found is correct, wrong, expired or missing, as spendAccountCode() finds it.
function checkAccountCode($accountName, $codePurpose, $accountCode) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CodeIsCorrect = FALSE;
  $CodeFinding = 'missing';
  $codeMemory = '';
  list ($CodeIsCorrect, $CodeFinding, $codeMemory) = spendAccountCode($accountName, $codePurpose, $accountCode);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $codeMemory, $accountName, $codePurpose, $accountCode);
  return array($CodeIsCorrect, $CodeFinding); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to send a code to the address an account keeps.
// / Accepts the account, the purpose, the code & how many seconds it may be used for. Returns TRUE when it was handed to the mail system.
// / Without the Email Core nothing can be sent, & that is a warning every time, because a user is now waiting for a code that will not come.
function sendAccountCode($accountRecord, $codePurpose, $accountCode, $codeLifetime) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CodeWasSent = FALSE;
  $authenticationSettings = array();
  $sendReason = $accountUsername = '';
  $authenticationSettings = authenticationSettings();
  $accountUsername = (string)($accountRecord['Username'] ?? '');
  if (!emailCoreIsLoaded()) warningEntry('The '.$codePurpose.' email for '.$accountUsername.' was not sent, because the Email Core is not loaded. Confirming an address & recovering an account are impossible until it is restored.');
  else list ($CodeWasSent, $sendReason) = sendEngineEmail((string)($accountRecord['Email'] ?? ''), $codePurpose, array('APPLICATION' => $authenticationSettings['Title'], 'USERNAME' => $accountUsername, 'CODE' => $accountCode, 'MINUTES' => (string)max(1, (int)floor((int)$codeLifetime / 60)), 'ADDRESS' => $authenticationSettings['Address']));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $sendReason, $accountUsername, $accountRecord, $codePurpose, $accountCode, $codeLifetime);
  return $CodeWasSent; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to register a new account.
// / Accepts the username, the address & the password. Returns what happened, as one of the outcomes the page names.
// / registered-confirm means a code was sent, registered-unsent that it could not be, & registered-ready that no code is needed.
// / Every attempt is counted against the request's address, so one address cannot make accounts or test usernames without end.
// / A username another account holds is said to be taken, because the user must choose another. An address is never said to be in use,
// / because an address may hold several accounts, so registering tells nobody whether an address is known.
// / The account is made exclusively, so two requests for one username cannot both have it.
// / From v5.1.0 a visitor agrees to the terms of service & the privacy policy as they register, where the setting mapped as
// / RequireAgreement says they must, as judgeAgreement() reads from the request, & the account keeps what they agreed to from the moment it is made.
// / From v5.1.5 an attempt that reaches the account is counted as it is made, by claimAttempt(). The count is read first as well, so a
// / limit already reached is still said before anything else.
function registerAccount($accountUsername, $emailAddress, $accountPassword) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RegistrationOutcome = 'unavailable';
  $authenticationSettings = $accountRecord = $existingRecord = $agreementRecord = array();
  $attemptIsAllowed = $saltIsReady = $accountWasMade = $codeWasKept = $codeWasSent = $accountExists = $agreementIsNeeded = $agreementIsGiven = FALSE;
  $accountsSalt = $accountName = $accountPath = $passwordHash = $passwordScheme = $accountCode = $existingName = $existingPath = $agreementOutcome = '';
  $failuresCounted = $claimTime = 0;
  $authenticationSettings = authenticationSettings();
  list ($attemptIsAllowed, $failuresCounted) = attemptIsAllowed('register', requestAddress());
  list ($saltIsReady, $accountsSalt) = accountsSalt();
  list ($agreementIsNeeded, $agreementIsGiven, $agreementOutcome, $agreementRecord) = judgeAgreement(array());
  if (!$authenticationSettings['AllowRegistration']) $RegistrationOutcome = 'registration-closed';
  else if (!$attemptIsAllowed) $RegistrationOutcome = 'too-many';
  else if (mb_strlen((string)$accountPassword, 'UTF-8') < $authenticationSettings['MinimumPasswordLength']) $RegistrationOutcome = 'password-short';
  else if ($agreementOutcome !== '') $RegistrationOutcome = $agreementOutcome;
  else if ($saltIsReady) list ($attemptIsAllowed, $failuresCounted, $claimTime) = claimAttempt('register', requestAddress());
  if ($saltIsReady && $RegistrationOutcome === 'unavailable' && !$attemptIsAllowed) $RegistrationOutcome = 'too-many';
  else if ($saltIsReady && $RegistrationOutcome === 'unavailable') {
    $accountName = accountRecordName($accountsSalt, 'account', $accountUsername);
    $accountPath = authenticationRecordPath('Users', $accountName);
    list ($passwordHash, $passwordScheme) = hashAccountPassword($accountPassword);
    $accountRecord = array('Username' => (string)$accountUsername, 'Email' => (string)$emailAddress, 'PasswordHash' => $passwordHash, 'PasswordScheme' => $passwordScheme,
      'Role' => 'user', 'Confirmed' => !$authenticationSettings['RequireConfirmation'], 'Disabled' => FALSE, 'Created' => time(), 'LastSignIn' => 0,
      'Folder' => bin2hex(random_bytes(9)), 'Generation' => 1);
    if ($agreementIsGiven) $accountRecord['Agreed'] = $agreementRecord;
    if ($accountPath !== '' && $passwordHash !== '') $accountWasMade = createAuthenticationRecord($accountPath, $accountRecord);
    list ($accountExists, $existingRecord, $existingName, $existingPath) = accountByUsername($accountUsername);
    if (!$accountWasMade) $RegistrationOutcome = $accountExists ? 'username-taken' : 'unavailable';
    else if (!$authenticationSettings['RequireConfirmation']) $RegistrationOutcome = 'registered-ready';
    else {
      list ($codeWasKept, $accountCode) = issueAccountCode($accountName, 'confirm', $authenticationSettings['UnconfirmedLifetime']);
      if ($codeWasKept) $codeWasSent = sendAccountCode($accountRecord, 'confirm', $accountCode, $authenticationSettings['UnconfirmedLifetime']);
      $RegistrationOutcome = $codeWasSent ? 'registered-confirm' : 'registered-unsent'; }
    if ($accountWasMade) logEntry('An account was registered for '.$accountUsername.'. Outcome: '.$RegistrationOutcome.'.'); }
  if ($RegistrationOutcome === 'unavailable') warningEntry('An account could not be registered for '.(string)$accountUsername.', because the accounts folder could not be written.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $accountRecord, $existingRecord, $agreementRecord, $attemptIsAllowed, $saltIsReady, $accountWasMade, $codeWasKept, $codeWasSent, $accountExists, $agreementIsNeeded, $agreementIsGiven, $accountsSalt, $accountName, $accountPath, $passwordHash, $passwordScheme, $accountCode, $existingName, $existingPath, $agreementOutcome, $failuresCounted, $claimTime, $accountUsername, $emailAddress, $accountPassword);
  return $RegistrationOutcome; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to confirm a new account's address with the code sent to it.
// / Accepts the username & the code. Returns what happened, as one of the outcomes the page names.
// / A username that has no account, & an account that has confirmed already, are answered as a wrong code is, so confirming
// / tells nobody which usernames exist. Until v4.2.1 an account that had confirmed was answered confirmed whatever code was sent.
// / Every wrong code is counted against the request's address. The fifth wrong try at a code that was sent is answered as expired.
// / From v5.1.5 each try is counted as it is made, by claimAttempt(), & taken back where the code was not wrong.
function confirmAccount($accountUsername, $accountCode) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConfirmationOutcome = 'code-wrong';
  $accountRecord = $lockedRecord = array();
  $attemptIsAllowed = $accountWasFound = $codeIsCorrect = $recordWasRead = FALSE;
  $accountName = $accountPath = $codeFinding = '';
  $accountHandle = NULL;
  $failuresCounted = $claimTime = 0;
  list ($attemptIsAllowed, $failuresCounted, $claimTime) = claimAttempt('code', requestAddress());
  if (!$attemptIsAllowed) $ConfirmationOutcome = 'too-many';
  else {
    list ($accountWasFound, $accountRecord, $accountName, $accountPath) = accountByUsername($accountUsername);
    if ($accountWasFound && empty($accountRecord['Confirmed'])) list ($codeIsCorrect, $codeFinding) = checkAccountCode($accountName, 'confirm', $accountCode);
    if ($codeIsCorrect) {
      list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord($accountPath, FALSE);
      if ($recordWasRead) {
        $lockedRecord['Confirmed'] = TRUE;
        if (saveAuthenticationRecord($accountHandle, $lockedRecord)) $ConfirmationOutcome = 'confirmed';
        logEntry('The account '.$accountUsername.' confirmed its address.'); }
      else releaseAuthenticationRecord($accountHandle); }
    else if ($codeFinding === 'expired') $ConfirmationOutcome = 'code-expired';
    if ($ConfirmationOutcome !== 'code-wrong' && $ConfirmationOutcome !== 'code-expired') withdrawAttempt('code', requestAddress(), $claimTime); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountRecord, $lockedRecord, $attemptIsAllowed, $accountWasFound, $codeIsCorrect, $recordWasRead, $accountName, $accountPath, $codeFinding, $accountHandle, $failuresCounted, $claimTime, $accountUsername, $accountCode);
  return $ConfirmationOutcome; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to send a new confirmation code to an account that has not confirmed its address.
// / Accepts the username. Returns resent, or too-many when the request's address has asked too often.
// / The answer is the same whether or not the account exists, so asking tells nobody which usernames exist.
// / From v5.1.5 each request is counted as it is made, by claimAttempt().
function resendAccountCode($accountUsername) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ResendOutcome = 'resent';
  $authenticationSettings = $accountRecord = array();
  $attemptIsAllowed = $accountWasFound = $codeWasKept = FALSE;
  $accountName = $accountPath = $accountCode = '';
  $failuresCounted = $claimTime = 0;
  $authenticationSettings = authenticationSettings();
  list ($attemptIsAllowed, $failuresCounted, $claimTime) = claimAttempt('resend', requestAddress());
  if (!$attemptIsAllowed) $ResendOutcome = 'too-many';
  else {
    list ($accountWasFound, $accountRecord, $accountName, $accountPath) = accountByUsername($accountUsername);
    if ($accountWasFound && empty($accountRecord['Confirmed']) && empty($accountRecord['Disabled'])) {
      list ($codeWasKept, $accountCode) = issueAccountCode($accountName, 'confirm', $authenticationSettings['UnconfirmedLifetime']);
      if ($codeWasKept) sendAccountCode($accountRecord, 'confirm', $accountCode, $authenticationSettings['UnconfirmedLifetime']); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $accountRecord, $attemptIsAllowed, $accountWasFound, $codeWasKept, $accountName, $accountPath, $accountCode, $failuresCounted, $claimTime, $accountUsername);
  return $ResendOutcome; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to send a recovery code to the address an account keeps.
// / Accepts the username. Returns recovery-sent, or too-many when the request's address has asked too often.
// / The answer is the same whether or not the account exists, so asking tells nobody which usernames exist.
// / Only a confirmed account that may sign in is sent a code, because an unconfirmed address may not be its owner's.
// / From v5.1.5 each request is counted as it is made, by claimAttempt().
function requestAccountRecovery($accountUsername) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecoveryOutcome = 'recovery-sent';
  $authenticationSettings = $accountRecord = array();
  $attemptIsAllowed = $accountWasFound = $codeWasKept = FALSE;
  $accountName = $accountPath = $accountCode = '';
  $failuresCounted = $claimTime = 0;
  $authenticationSettings = authenticationSettings();
  list ($attemptIsAllowed, $failuresCounted, $claimTime) = claimAttempt('recover', requestAddress());
  if (!$attemptIsAllowed) $RecoveryOutcome = 'too-many';
  else {
    list ($accountWasFound, $accountRecord, $accountName, $accountPath) = accountByUsername($accountUsername);
    if ($accountWasFound && !empty($accountRecord['Confirmed']) && empty($accountRecord['Disabled'])) {
      list ($codeWasKept, $accountCode) = issueAccountCode($accountName, 'recover', $authenticationSettings['RecoveryLifetime']);
      if ($codeWasKept) sendAccountCode($accountRecord, 'recover', $accountCode, $authenticationSettings['RecoveryLifetime']); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $accountRecord, $attemptIsAllowed, $accountWasFound, $codeWasKept, $accountName, $accountPath, $accountCode, $failuresCounted, $claimTime, $accountUsername);
  return $RecoveryOutcome; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give an account a new password with the recovery code sent to it.
// / Accepts the username, the code & the new password. Returns what happened, as one of the outcomes the page names.
// / A new password ends every sign in made with the old one, because the account's generation moves on.
// / A username that has no account is answered as a wrong code is, & every wrong code is counted against the request's address.
// / From v5.1.0 the account's encryption keys are locked as it takes the new password, as lockKeysOfAccount() says, & its
// / recovery key unlocks them once its user signs in.
// / From v5.1.5 each try is counted as it is made, by claimAttempt(), & taken back where the code was not wrong.
function resetAccountPassword($accountUsername, $accountCode, $accountPassword) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ResetOutcome = 'code-wrong';
  $authenticationSettings = $accountRecord = $lockedRecord = array();
  $attemptIsAllowed = $accountWasFound = $codeIsCorrect = $recordWasRead = $keysAreLocked = FALSE;
  $accountName = $accountPath = $codeFinding = $passwordHash = $passwordScheme = '';
  $accountHandle = NULL;
  $failuresCounted = $claimTime = 0;
  $authenticationSettings = authenticationSettings();
  list ($attemptIsAllowed, $failuresCounted, $claimTime) = claimAttempt('code', requestAddress());
  if (!$attemptIsAllowed) $ResetOutcome = 'too-many';
  else if (mb_strlen((string)$accountPassword, 'UTF-8') < $authenticationSettings['MinimumPasswordLength']) $ResetOutcome = 'password-short';
  else {
    list ($accountWasFound, $accountRecord, $accountName, $accountPath) = accountByUsername($accountUsername);
    if ($accountWasFound) list ($codeIsCorrect, $codeFinding) = checkAccountCode($accountName, 'recover', $accountCode);
    if ($codeIsCorrect) {
      list ($passwordHash, $passwordScheme) = hashAccountPassword($accountPassword);
      list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord($accountPath, FALSE);
      if ($recordWasRead && $passwordHash !== '') {
        // / The account's encryption keys are locked first, from v5.1.0, because the old password may be what was lost or learned.
        $keysAreLocked = lockKeysOfAccount($accountName, $accountUsername);
        $lockedRecord['PasswordHash'] = $passwordHash;
        $lockedRecord['PasswordScheme'] = $passwordScheme;
        $lockedRecord['Generation'] = (int)($lockedRecord['Generation'] ?? 1) + 1;
        if (saveAuthenticationRecord($accountHandle, $lockedRecord)) $ResetOutcome = 'reset-done';
        forgetFailedAttempts('signin', $accountName);
        warningEntry('The account '.$accountUsername.' was given a new password with a recovery code, & every sign in made before it was ended.'); }
      else releaseAuthenticationRecord($accountHandle); }
    else if ($codeFinding === 'expired') $ResetOutcome = 'code-expired'; }
  if ($attemptIsAllowed && $ResetOutcome !== 'code-wrong' && $ResetOutcome !== 'code-expired') withdrawAttempt('code', requestAddress(), $claimTime);
  purgeSensitiveMemory($EnableMemoryProtection, $keysAreLocked);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $accountRecord, $lockedRecord, $attemptIsAllowed, $accountWasFound, $codeIsCorrect, $recordWasRead, $accountName, $accountPath, $codeFinding, $passwordHash, $passwordScheme, $accountHandle, $failuresCounted, $claimTime, $accountUsername, $accountCode, $accountPassword);
  return $ResetOutcome; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to bind a sign in to the install secret in use.
// / Accepts the sign in's identifier. Returns an HMAC of it under the install secret.
// / A rotation of the install secret changes every fingerprint, so it ends every sign in & keeps every account.
function signInFingerprint($signInId) {
  // / Set variables.
  global $SecretKey, $EnableMemoryProtection;
  $SignInFingerprint = '';
  $SignInFingerprint = hash_hmac('sha256', 'HRC2-SIGNIN|'.(string)$signInId, (string)$SecretKey);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $signInId);
  return $SignInFingerprint; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this installation can keep its users' encryption keys, from v5.1.0.
// / Accepts nothing. Returns TRUE where the Encryption Core is loaded & PHP's sodium extension offers everything a user's key needs.
// / The Engine loads the Encryption Core at the version the application pins, as it loads every core, & one that pins none keeps no keys.
function accountKeysAreUsable() {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeysAreUsable = FALSE;
  $coreIsLoaded = FALSE;
  if (!function_exists('userKeysAreAvailable') && function_exists('loadEncryptionCore')) list ($coreIsLoaded) = loadEncryptionCore();
  $KeysAreUsable = (function_exists('userKeysAreAvailable') && userKeysAreAvailable());
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $coreIsLoaded);
  return $KeysAreUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether signing in here gives a user a key of their own, from v5.1.0.
// / Accepts nothing. Returns TRUE where accountKeysAreUsable() does & a library is at the user level, as the Storage Core says.
// / A user is given a key only where something would use it, so signing in costs nothing more where no library is at the user level.
function accountKeysAreOffered() {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeysAreOffered = FALSE;
  $storageIsLoaded = FALSE;
  if (!function_exists('storageUserLevelIsOffered') && function_exists('loadStorageCore')) list ($storageIsLoaded) = loadStorageCore(FALSE);
  $KeysAreOffered = (function_exists('storageUserLevelIsOffered') && accountKeysAreUsable() && storageUserLevelIsOffered());
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $storageIsLoaded);
  return $KeysAreOffered; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read which recovery keys an administrator allows, as --Recovery Keys-- says, from v5.1.0.
// / Accepts nothing. Returns offered, required or forbidden, & whether the setting is one of the three, in that order.
// / A value that is none of the three is read as offered, the default, because a setting that cannot be used falls back before anything
// / fails. Nothing is logged, so -v & authenticationSettings() can read it. recoveryKeyPolicy() warns where it is wrong.
function readRecoveryKeySetting() {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecoveryPolicy = 'offered';
  $SettingIsValid = FALSE;
  $configuredPolicy = '';
  $configuredPolicy = applicationSetting('RecoveryKeys', 'offered');
  $SettingIsValid = (is_string($configuredPolicy) && in_array($configuredPolicy, array('offered', 'required', 'forbidden'), TRUE));
  if ($SettingIsValid) $RecoveryPolicy = $configuredPolicy;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RecoveryPolicy & $SettingIsValid are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $configuredPolicy);
  return array($RecoveryPolicy, $SettingIsValid); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say which recovery keys an administrator allows, for whatever acts on them, from v5.1.0.
// / Accepts nothing. Returns offered, required or forbidden, as readRecoveryKeySetting() reads it.
// / offered lets a user make one. required lets nothing be sealed with a user's key until they have one, which the Storage Core holds
// / to. forbidden makes & uses none, & lets go of one made before as its user signs in. A value that is none of the three is offered,
// / with a warning once in a process.
function recoveryKeyPolicy() {
  // / Set variables.
  global $RecoveryPolicyWasWarned, $EnableMemoryProtection;
  $RecoveryPolicy = 'offered';
  $settingIsValid = FALSE;
  if (!isset($RecoveryPolicyWasWarned) or !is_bool($RecoveryPolicyWasWarned)) $RecoveryPolicyWasWarned = FALSE;
  list ($RecoveryPolicy, $settingIsValid) = readRecoveryKeySetting();
  if (!$settingIsValid && !$RecoveryPolicyWasWarned) {
    $RecoveryPolicyWasWarned = TRUE;
    warningEntry('--Recovery Keys-- is not offered, required or forbidden, so recovery keys are offered, as they are by default. Set it to one of the three.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RecoveryPolicy is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $settingIsValid);
  return $RecoveryPolicy; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe which recovery keys an administrator allows, for the report -v prints, from v5.1.0.
// / Accepts nothing. Returns the row's text. The Storage Core shows it among the libraries where a user may keep files at the user level.
// / A value that is none of the three is said, & does not fail the report, because recovery keys are offered then, as by default.
function describeRecoveryKeys() {
  // / Set variables.
  global $EnableMemoryProtection;
  $RowText = '';
  $recoveryPolicy = '';
  $settingIsValid = FALSE;
  list ($recoveryPolicy, $settingIsValid) = readRecoveryKeySetting();
  if (!$settingIsValid) $RowText = 'Offered, because --Recovery Keys-- is not offered, required or forbidden';
  else if ($recoveryPolicy === 'required') $RowText = 'Required, so nothing is sealed with a user\'s key until they make one';
  else if ($recoveryPolicy === 'forbidden') $RowText = 'Forbidden, so a password reset loses what a user\'s key seals';
  else $RowText = 'Offered';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RowText is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $recoveryPolicy, $settingIsValid);
  return $RowText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read one document a user may be asked to agree to, from v5.1.0.
// / Accepts the path an administrator named. Returns whether it was read, its text & its hash, in that order.
// / A document is a regular file, never a link, of 1 byte to 256 KiB of UTF-8 text without a NUL. A byte order mark it opens with is
// / dropped & each line ends as a page shows it, so its hash is the SHA-256 of exactly the text a user is shown.
// / The file is judged by the handle it was opened with, so it cannot be swapped for a link or a larger file once it was judged.
// / Nothing is logged here, because agreementDocuments() says what could not be read.
function readAgreementDocument($documentPath) {
  // / Set variables.
  global $EnableMemoryProtection;
  $DocumentWasRead = FALSE;
  $DocumentText = $DocumentHash = '';
  $documentHandle = NULL;
  $documentBytes = '';
  $documentStatus = array();
  clearstatcache();
  if (is_string($documentPath) && $documentPath !== '' && strpos($documentPath, "\0") === FALSE && is_file($documentPath) && !is_link($documentPath) && is_readable($documentPath)) $documentHandle = @fopen($documentPath, 'rb');
  if (is_resource($documentHandle)) {
    $documentStatus = fstat($documentHandle);
    if (is_array($documentStatus) && ((int)$documentStatus['mode'] & 0170000) === 0100000 && (int)$documentStatus['size'] <= 262144) $documentBytes = (string)stream_get_contents($documentHandle, 262145);
    fclose($documentHandle); }
  if (strncmp($documentBytes, "\xEF\xBB\xBF", 3) === 0) $documentBytes = (string)substr($documentBytes, 3);
  $documentBytes = str_replace(array("\r\n", "\r"), "\n", $documentBytes);
  if (trim($documentBytes) !== '' && strlen($documentBytes) <= 262144 && mb_check_encoding($documentBytes, 'UTF-8') && strpos($documentBytes, "\0") === FALSE) list ($DocumentWasRead, $DocumentText, $DocumentHash) = array(TRUE, $documentBytes, hash('sha256', $documentBytes));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $DocumentWasRead, $DocumentText & $DocumentHash are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $documentHandle, $documentBytes, $documentStatus, $documentPath);
  return array($DocumentWasRead, $DocumentText, $DocumentHash); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the documents a user may be asked to agree to, this server's terms of service & its privacy policy, from v5.1.0.
// / Accepts nothing. Returns each document, the hash of what a user agrees to & whether every document an administrator named could be
// / read, in that order.
// / Each document is keyed terms or privacy, & says whether it is Offered, & its Text & its Hash where it is.
// / A document is offered only where accounts are on & the setting mapped as TermsOfServiceFile or PrivacyPolicyFile names one readAgreementDocument()
// / can read. One that cannot be read is not offered, so nobody is asked to agree to what they cannot be shown, & is a warning once in a
// / process for each document. A user who agreed while it could not be read agrees to it as they next sign in once it can, because what
// / they agreed to did not hold it.
// / The hash of what a user agrees to is the SHA-256 of both documents' hashes, & is empty where neither is offered.
function agreementDocuments() {
  // / Set variables.
  global $AgreementDocumentsWereWarned, $EnableMemoryProtection;
  $AgreementDocuments = array('terms' => array('Offered' => FALSE, 'Text' => '', 'Hash' => ''), 'privacy' => array('Offered' => FALSE, 'Text' => '', 'Hash' => ''));
  $AgreementHash = '';
  $DocumentsAreWhole = TRUE;
  $authenticationSettings = $documentSettings = array();
  $documentKind = $documentSetting = $documentPath = $documentText = $documentHash = '';
  $documentWasRead = FALSE;
  if (!isset($AgreementDocumentsWereWarned) or !is_array($AgreementDocumentsWereWarned)) $AgreementDocumentsWereWarned = array();
  $authenticationSettings = authenticationSettings();
  // / Each document is named in plain words, because the label of the setting that names it is the application's, through the contract's map.
  $documentSettings = array('terms' => array('TermsFile', 'The terms of service'), 'privacy' => array('PrivacyFile', 'The privacy policy'));
  foreach ($documentSettings as $documentKind => $documentSetting) {
    redeclare($documentPath, (string)$authenticationSettings[$documentSetting[0]]);
    redeclare($documentWasRead, FALSE);
    if ($authenticationSettings['Enabled'] && $documentPath !== '') {
      list ($documentWasRead, $documentText, $documentHash) = readAgreementDocument($documentPath);
      if ($documentWasRead) $AgreementDocuments[$documentKind] = array('Offered' => TRUE, 'Text' => $documentText, 'Hash' => $documentHash);
      else $DocumentsAreWhole = FALSE;
      if (!$documentWasRead && !isset($AgreementDocumentsWereWarned[$documentKind])) {
        $AgreementDocumentsWereWarned[$documentKind] = TRUE;
        warningEntry($documentSetting[1].', at '.printableText($documentPath, TRUE).', is not a regular file of 1 byte to 256 KiB of UTF-8 text the web server account can read, so it is not offered, & nobody is asked to agree to it until it can be read.'); } } }
  if ($AgreementDocuments['terms']['Offered'] or $AgreementDocuments['privacy']['Offered']) $AgreementHash = hash('sha256', 'terms:'.$AgreementDocuments['terms']['Hash'].'|privacy:'.$AgreementDocuments['privacy']['Hash']);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AgreementDocuments, $AgreementHash & $DocumentsAreWhole are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $documentSettings, $documentKind, $documentSetting, $documentPath, $documentText, $documentHash, $documentWasRead);
  return array($AgreementDocuments, $AgreementHash, $DocumentsAreWhole); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to judge whether a user must agree to this server's terms of service & privacy policy, & whether they did, from v5.1.0.
// / Accepts the account, or an empty array for one being registered. Returns whether it must agree, whether the request agrees, the
// / outcome a page is answered with where it must & does not, & what its record keeps once it does, in that order.
// / An account must agree where the setting mapped as RequireAgreement is TRUE & a document is offered it never agreed to, or, where
// / the one mapped as RequireAgreementAgain is TRUE, one that changed since it agreed. An account an administrator made has agreed to nothing.
// / A request agrees by sending SignInAgreement, the hash of what its page showed, which the page has from $EnginePageState. One that
// / sends none is answered agreement-needed. One that sends another is answered agreement-changed, because a document changed after
// / its page was drawn, & a user never agrees to what they were not shown.
// / The agreement is read from the request here, because only a correct password may learn that an account must agree, so the
// / functions that call this keep the arguments they always took.
// / The record keeps the hash of each document, empty for one not offered, & when they were agreed to, & never their text.
function judgeAgreement($accountRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AgreementIsNeeded = $AgreementIsGiven = FALSE;
  $AgreementOutcome = '';
  $AgreementRecord = $authenticationSettings = $agreementDocuments = $agreedBefore = $agreementDocument = array();
  $agreementHash = $sentHash = $documentKind = '';
  $documentsAreWhole = $hashWasSent = FALSE;
  $authenticationSettings = authenticationSettings();
  if ($authenticationSettings['RequireAgreement']) list ($agreementDocuments, $agreementHash, $documentsAreWhole) = agreementDocuments();
  $agreedBefore = (is_array($accountRecord) && isset($accountRecord['Agreed']) && is_array($accountRecord['Agreed'])) ? $accountRecord['Agreed'] : array();
  if ($agreementHash !== '') foreach ($agreementDocuments as $documentKind => $agreementDocument) {
    if ($agreementDocument['Offered'] && (!isset($agreedBefore[$documentKind]) or !is_string($agreedBefore[$documentKind]) or $agreedBefore[$documentKind] === '')) $AgreementIsNeeded = TRUE;
    else if ($agreementDocument['Offered'] && $authenticationSettings['AgreeAgain'] && !hash_equals($agreementDocument['Hash'], (string)$agreedBefore[$documentKind])) $AgreementIsNeeded = TRUE; }
  if ($AgreementIsNeeded) {
    list ($sentHash, $hashWasSent) = authenticationInput('SignInAgreement', 'agreement');
    $AgreementIsGiven = ($hashWasSent && hash_equals($agreementHash, $sentHash));
    if ($AgreementIsGiven) $AgreementRecord = array('terms' => $agreementDocuments['terms']['Hash'], 'privacy' => $agreementDocuments['privacy']['Hash'], 'At' => time());
    else $AgreementOutcome = $hashWasSent ? 'agreement-changed' : 'agreement-needed'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AgreementIsNeeded, $AgreementIsGiven, $AgreementOutcome & $AgreementRecord are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $agreementDocuments, $agreedBefore, $agreementDocument, $agreementHash, $sentHash, $documentKind, $documentsAreWhole, $hashWasSent, $accountRecord);
  return array($AgreementIsNeeded, $AgreementIsGiven, $AgreementOutcome, $AgreementRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether the web server account may read a document a user may be asked to agree to, for the report -v prints, from
// / v5.1.0.
// / Accepts the path. Returns TRUE where it may.
// / Root reads whatever it is handed, so where root asks, the document & every folder above it are judged by their owners, their groups &
// / their modes, as the kernel's webServerCanReadSecretCopy() judges a copy of the install secret: the owner's bits for the web server
// / account, the group's for its group, & the rest's for anybody else. Where the account or its group cannot be looked up, nothing can be
// / judged, & it may. Any other account is the one that reads it, so its own is_readable() decides.
function webAccountMayReadDocument($documentPath) {
  // / Set variables.
  global $RunningAsRoot, $EnableMemoryProtection;
  $MayRead = FALSE;
  $webAccountNumber = $webGroupNumber = -1;
  $pathStatus = array();
  $folderPath = '';
  $neededBits = 0;
  clearstatcache();
  if ($RunningAsRoot !== TRUE) $MayRead = is_readable((string)$documentPath);
  else {
    if (function_exists('webServerAccountNumbers')) list ($webAccountNumber, $webGroupNumber) = webServerAccountNumbers();
    $MayRead = ($webAccountNumber < 0 or $webGroupNumber < 0);
    if (!$MayRead) {
      $pathStatus = @stat((string)$documentPath);
      $MayRead = (is_array($pathStatus) && ((int)$pathStatus['mode'] & ((int)$pathStatus['uid'] === $webAccountNumber ? 0400 : ((int)$pathStatus['gid'] === $webGroupNumber ? 0040 : 0004))) !== 0);
      $folderPath = dirname((string)$documentPath);
      while ($MayRead && $folderPath !== '' && $folderPath !== '.') {
        redeclare($pathStatus, @stat($folderPath));
        redeclare($neededBits, (is_array($pathStatus) && (int)$pathStatus['uid'] === $webAccountNumber) ? 0100 : ((is_array($pathStatus) && (int)$pathStatus['gid'] === $webGroupNumber) ? 0010 : 0001));
        $MayRead = (is_array($pathStatus) && ((int)$pathStatus['mode'] & $neededBits) !== 0);
        redeclare($folderPath, ($folderPath === DIRECTORY_SEPARATOR) ? '' : dirname($folderPath)); } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $MayRead is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $webAccountNumber, $webGroupNumber, $pathStatus, $folderPath, $neededBits, $documentPath);
  return $MayRead; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe the documents a user may be asked to agree to, for the report -v prints, from v5.1.0.
// / Accepts nothing. Returns the row's text & whether it failed, in that order.
// / It names each document that is offered & each that is named & cannot be read, which fails the row, & whether a user must agree.
// / Each is read as readAgreementDocument() reads it, & one the web server account may not read, as webAccountMayReadDocument() judges,
// / cannot be read, because root reads what a page could not. Nothing is logged, because -v changes nothing.
function describeAgreement() {
  // / Set variables.
  global $EnableMemoryProtection;
  $RowText = '';
  $RowFailed = FALSE;
  $authenticationSettings = $rowParts = $documentNames = array();
  $documentKind = $documentText = $documentHash = '';
  $documentWasRead = $documentIsOffered = FALSE;
  $authenticationSettings = authenticationSettings();
  foreach (array('terms' => array('TermsFile', 'terms of service'), 'privacy' => array('PrivacyFile', 'privacy policy')) as $documentKind => $documentNames) {
    redeclare($documentWasRead, FALSE);
    if ((string)$authenticationSettings[$documentNames[0]] !== '') list ($documentWasRead, $documentText, $documentHash) = readAgreementDocument((string)$authenticationSettings[$documentNames[0]]);
    if ($documentWasRead && !webAccountMayReadDocument((string)$authenticationSettings[$documentNames[0]])) $documentWasRead = FALSE;
    if ($documentWasRead) list ($rowParts[], $documentIsOffered) = array($documentNames[1].' offered', TRUE);
    else if ((string)$authenticationSettings[$documentNames[0]] !== '') list ($rowParts[], $RowFailed) = array('the '.$documentNames[1].' cannot be read', TRUE); }
  if (count($rowParts) > 0) $RowText = implode(', ', $rowParts);
  if ($documentIsOffered && $authenticationSettings['RequireAgreement']) $RowText .= ', & a user must agree'.($authenticationSettings['AgreeAgain'] ? ' again once either changes' : ' once');
  // / A row that failed begins with FAILED, as every row of the report does.
  if ($RowText === '') $RowText = 'None offered';
  else $RowText = $RowFailed ? 'FAILED, '.$RowText : ucfirst($RowText);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RowText & $RowFailed are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $rowParts, $documentNames, $documentKind, $documentText, $documentHash, $documentWasRead, $documentIsOffered);
  return array($RowText, $RowFailed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe the keys of an account that has none, from v5.1.0.
// / Accepts nothing. Returns the record.
// / KeySalt & KeyCost are what each key is wrapped with under the account's password, & PreviousSalt & PreviousCost what they were
// / wrapped with under the password before it, while a change of password is not yet seen through. Keys lists each key, the one new
// / files are sealed with first, & Recovery is the public half of the account's recovery key, where it has one.
function emptyAccountKeys() {
  // / Set variables.
  $KeyRecord = array();
  $KeyRecord = array('KeySalt' => '', 'KeyCost' => '', 'PreviousSalt' => '', 'PreviousCost' => '', 'Keys' => array(), 'Recovery' => '');
  return $KeyRecord; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a record of an account's keys is whole, from v5.1.0.
// / Accepts the record. Returns TRUE where it holds exactly what this core writes.
// / Each key is its identifier, its wrap under the password, its wrap under the password before it & its seal for the recovery key,
// / each of which may be empty. A record holding a wrap without the salt that made it, two keys of one identifier, more than 64 keys
// / or anything this core does not write is not whole, & is never written over, because it may still hold the only copy of a key.
function accountKeysAreWhole($keyRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeysAreWhole = FALSE;
  $keyEntry = $keyIds = array();
  $wrapIsHere = $previousIsHere = FALSE;
  if (is_array($keyRecord) && array_keys($keyRecord) === array('KeySalt', 'KeyCost', 'PreviousSalt', 'PreviousCost', 'Keys', 'Recovery') && is_array($keyRecord['Keys']) && count($keyRecord['Keys']) <= 64
    && is_string($keyRecord['KeySalt']) && preg_match('/^(?:[a-f0-9]{32})?$/D', $keyRecord['KeySalt']) === 1 && is_string($keyRecord['PreviousSalt']) && preg_match('/^(?:[a-f0-9]{32})?$/D', $keyRecord['PreviousSalt']) === 1
    && is_string($keyRecord['KeyCost']) && preg_match('/^(?:[0-9]{1,2}:[0-9]{7,10})?$/D', $keyRecord['KeyCost']) === 1 && ($keyRecord['KeySalt'] === '') === ($keyRecord['KeyCost'] === '')
    && is_string($keyRecord['PreviousCost']) && preg_match('/^(?:[0-9]{1,2}:[0-9]{7,10})?$/D', $keyRecord['PreviousCost']) === 1 && ($keyRecord['PreviousSalt'] === '') === ($keyRecord['PreviousCost'] === '')
    && is_string($keyRecord['Recovery']) && preg_match('/^(?:[a-f0-9]{64})?$/D', $keyRecord['Recovery']) === 1) {
    $KeysAreWhole = TRUE;
    foreach ($keyRecord['Keys'] as $keyEntry) {
      if (!is_array($keyEntry) or array_keys($keyEntry) !== array('Id', 'Wrap', 'Previous', 'Seal') or !is_string($keyEntry['Id']) or preg_match('/^[a-f0-9]{16}$/D', $keyEntry['Id']) !== 1
        or in_array($keyEntry['Id'], $keyIds, TRUE) or !is_string($keyEntry['Wrap']) or preg_match('/^(?:[a-f0-9]{144})?$/D', $keyEntry['Wrap']) !== 1 or !is_string($keyEntry['Previous'])
        or preg_match('/^(?:[a-f0-9]{144})?$/D', $keyEntry['Previous']) !== 1 or !is_string($keyEntry['Seal']) or preg_match('/^(?:[a-f0-9]{160})?$/D', $keyEntry['Seal']) !== 1) $KeysAreWhole = FALSE;
      else {
        $keyIds[] = $keyEntry['Id'];
        if ($keyEntry['Wrap'] !== '') $wrapIsHere = TRUE;
        if ($keyEntry['Previous'] !== '') $previousIsHere = TRUE; } }
    if (($wrapIsHere && $keyRecord['KeySalt'] === '') or ($previousIsHere && $keyRecord['PreviousSalt'] === '')) $KeysAreWhole = FALSE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $keyEntry, $keyIds, $wrapIsHere, $previousIsHere, $keyRecord);
  return $KeysAreWhole; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read an account's keys, from v5.1.0.
// / Accepts the account's record name. Returns whether they were read & the record of them, in that order.
// / They are kept in Keys, apart from the account, so a sign in, which rewrites the account, never rewrites them. An account that has
// / never had a key has no record of them, which reads as one that holds none. A record that is there & cannot be read whole is error
// / 43004, & is never written over, because it may hold the only copy of a key.
function readAccountKeys($accountName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeysWereRead = FALSE;
  $KeyRecord = array();
  $keyPath = '';
  $recordWasRead = FALSE;
  $storedRecord = array();
  $keyPath = authenticationRecordPath('Keys', $accountName);
  if ($keyPath !== '') clearstatcache(TRUE, $keyPath);
  if ($keyPath !== '' && !file_exists($keyPath) && !is_link($keyPath)) list ($KeysWereRead, $KeyRecord) = array(TRUE, emptyAccountKeys());
  else if ($keyPath !== '') {
    list ($recordWasRead, $storedRecord) = readAuthenticationRecord($keyPath);
    if ($recordWasRead && accountKeysAreWhole($storedRecord)) list ($KeysWereRead, $KeyRecord) = array(TRUE, $storedRecord);
    else errorEntry('The encryption keys of an account, at '.$keyPath.', cannot be read, so none of its files at the user level can be, & the record is never written over. Restore it from a backup!', 43004, FALSE); }
  if (!$KeysWereRead) $KeyRecord = emptyAccountKeys();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeysWereRead & $KeyRecord are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $keyPath, $recordWasRead, $storedRecord, $accountName);
  return array($KeysWereRead, $KeyRecord); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write an account's keys, whole or not at all, from v5.1.0.
// / Accepts the account's record name & the record of its keys. Returns TRUE when the record on the disk is the one given.
// / It is called only while the account itself is locked, so two changes to one account's keys never cross. The record is written
// / whole under a name of its own, handed to the disk & renamed over the one before it, so a power cut leaves one or the other & never
// / neither, & a request reading the one before it reads it whole. A record that is not whole is never written.
function writeAccountKeys($accountName, $keyRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeysWereWritten = FALSE;
  $keyPath = $partPath = $recordText = '';
  $partHandle = NULL;
  $partWasWritten = FALSE;
  $keyPath = authenticationRecordPath('Keys', $accountName);
  if ($keyPath !== '' && !is_link($keyPath) && accountKeysAreWhole($keyRecord)) {
    $partPath = $keyPath.'.'.bin2hex(random_bytes(8)).'.part';
    $partHandle = @fopen($partPath, 'xb'); }
  if (is_resource($partHandle)) {
    @chmod($partPath, 0600);
    $recordText = authenticationRecordText($keyRecord);
    $partWasWritten = (@fwrite($partHandle, $recordText) === strlen($recordText) && @fflush($partHandle) && @fsync($partHandle));
    if (!@fclose($partHandle)) $partWasWritten = FALSE;
    if ($partWasWritten && @rename($partPath, $keyPath)) $KeysWereWritten = TRUE;
    else @unlink($partPath); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $keyPath, $partPath, $recordText, $partHandle, $partWasWritten, $accountName, $keyRecord);
  return $KeysWereWritten; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to take away an account's keys, as an administrator takes the account away, from v5.1.0.
// / Accepts the account's record name. Returns TRUE when no record of its keys is left.
// / Nothing its keys sealed can be read once they are gone, & its spaces in the libraries are taken away with it.
function removeAccountKeys($accountName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeysWereRemoved = FALSE;
  $keyPath = '';
  $keyPath = authenticationRecordPath('Keys', $accountName);
  if ($keyPath !== '') {
    clearstatcache(TRUE, $keyPath);
    $KeysWereRemoved = (@unlink($keyPath) or (!file_exists($keyPath) && !is_link($keyPath))); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $keyPath, $accountName);
  return $KeysWereRemoved; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name an account's keys & the ones that are locked, from v5.1.0.
// / Accepts the record of its keys. Returns the identifier of every key it holds & of each its password does not wrap, in that order.
// / A key is locked once a password its user did not choose with the old one left it unwrapped, until the recovery key unlocks it.
function accountKeyIds($keyRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyIds = $LockedIds = array();
  $keyEntry = array();
  if (accountKeysAreWhole($keyRecord)) foreach ($keyRecord['Keys'] as $keyEntry) {
    $KeyIds[] = $keyEntry['Id'];
    if ($keyEntry['Wrap'] === '' && $keyEntry['Previous'] === '') $LockedIds[] = $keyEntry['Id']; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $keyEntry, $keyRecord);
  return array($KeyIds, $LockedIds); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open an account's keys with the password that just signed it in, from v5.1.0.
// / Accepts the record of its keys, the password & whether to give the account a key where none opens. Returns the record, the keys
// / that opened, keyed by identifier with the one new files are sealed with first, the identifier of a key made here, whether the
// / record changed & a sanity check, in that order.
// / A key that opens only under PreviousSalt was wrapped before a change of password that did not finish, because the account kept
// / the password before it, so every key is wrapped again under the password that signed in, & nothing of the other is kept. Where
// / every key opens under KeySalt the change finished, & what PreviousSalt wrapped is let go. A key made here is wrapped, & sealed for
// / the recovery key where there is one, & must not seal anything until the record holding it is written. A key that opens is sealed
// / for the recovery key where it was not. A record that is not whole is handed back as it was, & nothing opens.
// / Where recovery keys are forbidden, from v5.1.0, the recovery key & every seal made for it are let go first, so one made
// / before opens nothing, even in a copy of the server made later, & no key is sealed for one again.
// / Returns a sanity check, because it is longer than 35 lines. Every key handed back is one the record wraps.
function settleAccountKeys($keyRecord, $accountPassword, $giveKeyWhereNone) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyRecord = $OpenKeys = array();
  $NewKeyId = '';
  $RecordChanged = $SettleIsJudged = FALSE;
  $wrapKey = $previousKey = $userKey = $newKey = '';
  $wrapWasMade = $previousWasMade = $keyWasOpened = $previousWasTried = $openedByPrevious = $keyWasMade = $previousIsHere = FALSE;
  $keyIndex = 0;
  $keyEntry = array();
  $KeyRecord = $keyRecord;
  if (accountKeysAreWhole($KeyRecord) && recoveryKeyPolicy() === 'forbidden') {
    if ($KeyRecord['Recovery'] !== '') list ($KeyRecord['Recovery'], $RecordChanged) = array('', TRUE);
    foreach ($KeyRecord['Keys'] as $keyIndex => $keyEntry) if ($keyEntry['Seal'] !== '') list ($KeyRecord['Keys'][$keyIndex]['Seal'], $RecordChanged) = array('', TRUE); }
  if (accountKeysAreWhole($KeyRecord) && accountKeysAreUsable()) {
    if ($KeyRecord['KeySalt'] === '') list ($KeyRecord['KeySalt'], $KeyRecord['KeyCost'], $RecordChanged) = array(bin2hex(random_bytes(16)), userKeyCost(), TRUE);
    list ($wrapWasMade, $wrapKey) = passwordWrapKey($accountPassword, $KeyRecord['KeySalt'], $KeyRecord['KeyCost']); }
  if ($wrapWasMade) {
    foreach ($KeyRecord['Keys'] as $keyIndex => $keyEntry) {
      redeclare($keyWasOpened, FALSE);
      shredEncryptionBytes($userKey);
      if ($keyEntry['Wrap'] !== '') list ($keyWasOpened, $userKey) = unwrapUserKey($keyEntry['Wrap'], $keyEntry['Id'], $wrapKey);
      if (!$keyWasOpened && $keyEntry['Previous'] !== '' && !$previousWasTried) {
        $previousWasTried = TRUE;
        list ($previousWasMade, $previousKey) = passwordWrapKey($accountPassword, $KeyRecord['PreviousSalt'], $KeyRecord['PreviousCost']); }
      if (!$keyWasOpened && $keyEntry['Previous'] !== '' && $previousWasMade) {
        list ($keyWasOpened, $userKey) = unwrapUserKey($keyEntry['Previous'], $keyEntry['Id'], $previousKey);
        if ($keyWasOpened) $openedByPrevious = TRUE; }
      if ($keyEntry['Previous'] !== '') $previousIsHere = TRUE;
      if ($keyWasOpened) $OpenKeys[$keyEntry['Id']] = $userKey;
      $userKey = ''; }
    // / The password before a change that did not finish signed in, so everything is wrapped again under it, with a salt of its own.
    if ($openedByPrevious) {
      shredEncryptionBytes($wrapKey);
      list ($KeyRecord['KeySalt'], $KeyRecord['KeyCost']) = array(bin2hex(random_bytes(16)), userKeyCost());
      list ($wrapWasMade, $wrapKey) = passwordWrapKey($accountPassword, $KeyRecord['KeySalt'], $KeyRecord['KeyCost']); }
    if ($openedByPrevious or $previousIsHere or $KeyRecord['PreviousSalt'] !== '') {
      foreach ($KeyRecord['Keys'] as $keyIndex => $keyEntry) {
        if ($openedByPrevious) $KeyRecord['Keys'][$keyIndex]['Wrap'] = (isset($OpenKeys[$keyEntry['Id']]) && $wrapWasMade) ? wrapUserKey($OpenKeys[$keyEntry['Id']], $keyEntry['Id'], $wrapKey) : '';
        $KeyRecord['Keys'][$keyIndex]['Previous'] = ''; }
      list ($KeyRecord['PreviousSalt'], $KeyRecord['PreviousCost'], $RecordChanged) = array('', '', TRUE); }
    // / A record of 64 keys lets go of a locked key no recovery key can unlock, the oldest first, before another is added.
    if (count($OpenKeys) === 0 && $giveKeyWhereNone === TRUE && $wrapWasMade) {
      for ($keyIndex = count($KeyRecord['Keys']) - 1; $keyIndex >= 0 && count($KeyRecord['Keys']) >= 64; $keyIndex--) {
        if ($KeyRecord['Keys'][$keyIndex]['Wrap'] === '' && $KeyRecord['Keys'][$keyIndex]['Previous'] === '' && $KeyRecord['Keys'][$keyIndex]['Seal'] === '') array_splice($KeyRecord['Keys'], $keyIndex, 1); }
      if (count($KeyRecord['Keys']) < 64) list ($keyWasMade, $newKey, $NewKeyId) = makeUserKey(); }
    if ($keyWasMade) {
      array_unshift($KeyRecord['Keys'], array('Id' => $NewKeyId, 'Wrap' => wrapUserKey($newKey, $NewKeyId, $wrapKey), 'Previous' => '', 'Seal' => ($KeyRecord['Recovery'] !== '' ? sealUserKey($newKey, $KeyRecord['Recovery']) : '')));
      $OpenKeys = array($NewKeyId => $newKey);
      $newKey = '';
      $RecordChanged = TRUE; }
    // / A key the recovery key cannot open is sealed for it as soon as it is open.
    if ($KeyRecord['Recovery'] !== '') foreach ($KeyRecord['Keys'] as $keyIndex => $keyEntry) if ($keyEntry['Seal'] === '' && isset($OpenKeys[$keyEntry['Id']])) {
      $KeyRecord['Keys'][$keyIndex]['Seal'] = sealUserKey($OpenKeys[$keyEntry['Id']], $KeyRecord['Recovery']);
      $RecordChanged = TRUE; } }
  // / A key handed back that the record does not wrap could seal what nothing could open again, so none is handed back then.
  $SettleIsJudged = ($wrapWasMade && accountKeysAreWhole($KeyRecord));
  foreach ($KeyRecord['Keys'] as $keyEntry) if (isset($OpenKeys[$keyEntry['Id']]) && $keyEntry['Wrap'] === '') $SettleIsJudged = FALSE;
  if (!$SettleIsJudged) {
    foreach ($OpenKeys as $keyIndex => $userKey) shredEncryptionBytes($OpenKeys[$keyIndex]);
    list ($KeyRecord, $OpenKeys, $NewKeyId, $RecordChanged) = array($keyRecord, array(), '', FALSE); }
  if (function_exists('shredEncryptionBytes')) {
    shredEncryptionBytes($wrapKey);
    shredEncryptionBytes($previousKey); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyRecord, $OpenKeys, $NewKeyId, $RecordChanged & $SettleIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $wrapKey, $previousKey, $userKey, $newKey, $wrapWasMade, $previousWasMade, $keyWasOpened, $previousWasTried, $openedByPrevious, $keyWasMade, $previousIsHere,
    $keyIndex, $keyEntry, $keyRecord, $accountPassword, $giveKeyWhereNone);
  return array($KeyRecord, $OpenKeys, $NewKeyId, $RecordChanged, $SettleIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open an account's keys for a sign in, while the account is locked, from v5.1.0.
// / Accepts the account's record name, the password that signed it in & its username. Returns the keys that opened, keyed by identifier
// / with the one new files are sealed with first.
// / An account is given its first key, & a key after a password reset left every key it had locked, only where a library is at the
// / user level, so an account that has none costs a sign in nothing more where none is. A key made here is used only once the record
// / holding it is written, & one that cannot be is error 43003, so nothing is ever sealed with a key nothing keeps.
// / Where recovery keys are forbidden, from v5.1.0, a record that holds a recovery key is settled whatever else it holds, so
// / the recovery key is let go, & the log says so.
function openAccountKeys($accountName, $accountPassword, $accountUsername) {
  // / Set variables.
  global $EnableMemoryProtection;
  $OpenKeys = array();
  $keyRecord = $settledRecord = array();
  $keysWereRead = $keysAreOffered = $recordChanged = $settleIsJudged = $keysWereWritten = FALSE;
  $newKeyId = '';
  if (accountKeysAreUsable()) list ($keysWereRead, $keyRecord) = readAccountKeys($accountName);
  if ($keysWereRead) $keysAreOffered = accountKeysAreOffered();
  if ($keysWereRead && (count($keyRecord['Keys']) > 0 or $keysAreOffered or ($keyRecord['Recovery'] !== '' && recoveryKeyPolicy() === 'forbidden'))) list ($settledRecord, $OpenKeys, $newKeyId,
    $recordChanged, $settleIsJudged) = settleAccountKeys($keyRecord, $accountPassword, $keysAreOffered);
  if ($recordChanged && $settleIsJudged) $keysWereWritten = writeAccountKeys($accountName, $settledRecord);
  if ($recordChanged && $settleIsJudged && !$keysWereWritten) {
    errorEntry('The encryption keys of '.(string)$accountUsername.' could not be written to '.authenticationRecordPath('Keys', $accountName).', so they were left as they were. The web server account must be able to write '.dirname(authenticationRecordPath('Keys', $accountName)).'!', 43003, FALSE);
    if ($newKeyId !== '' && isset($OpenKeys[$newKeyId])) {
      shredEncryptionBytes($OpenKeys[$newKeyId]);
      unset($OpenKeys[$newKeyId]); } }
  else if ($settleIsJudged && $newKeyId !== '') logEntry('The account '.(string)$accountUsername.' was given a new encryption key, '.$newKeyId.'.');
  else if ($keysWereRead && count($keyRecord['Keys']) > 0 && !$settleIsJudged) warningEntry('The encryption keys of '.(string)$accountUsername.' could not be opened as they signed in, so what they keep at the user level cannot be read.');
  if ($keysWereWritten && $keyRecord['Recovery'] !== '' && (string)($settledRecord['Recovery'] ?? '') === '') warningEntry('The recovery key of '.(string)$accountUsername.' was let go as they signed in, because --Recovery Keys-- is forbidden, so it opens none of their keys.');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $OpenKeys is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $keyRecord, $settledRecord, $keysWereRead, $keysAreOffered, $recordChanged, $settleIsJudged, $keysWereWritten, $newKeyId, $accountName, $accountPassword, $accountUsername);
  return $OpenKeys; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to wrap an account's keys under a new password, & keep the wraps under the old one until a sign in sees it through,
// / from v5.1.0.
// / Accepts the record of its keys, the password it has now & the new one. Returns the record & a sanity check, in that order.
// / Each key the password it has now opens is wrapped under the new one with a new salt, & what wrapped it before is kept as its
// / Previous, so a change that is cut short before the account takes the new password leaves every key opening under the one it kept.
// / A key the password it has now does not open is locked already, & stays so. An account with no key has nothing to wrap.
function rewrapAccountKeys($keyRecord, $currentPassword, $newPassword) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyRecord = array();
  $RewrapIsJudged = FALSE;
  $currentKey = $newKey = $userKey = $newSalt = $newCost = '';
  $currentWasMade = $newWasMade = $keyWasOpened = FALSE;
  $keyIndex = 0;
  $keyEntry = array();
  $KeyRecord = $keyRecord;
  if (!accountKeysAreWhole($KeyRecord)) $RewrapIsJudged = FALSE;
  else if ($KeyRecord['KeySalt'] === '') $RewrapIsJudged = TRUE;
  else if (accountKeysAreUsable()) {
    list ($newSalt, $newCost) = array(bin2hex(random_bytes(16)), userKeyCost());
    list ($currentWasMade, $currentKey) = passwordWrapKey($currentPassword, $KeyRecord['KeySalt'], $KeyRecord['KeyCost']);
    list ($newWasMade, $newKey) = passwordWrapKey($newPassword, $newSalt, $newCost);
    $RewrapIsJudged = ($currentWasMade && $newWasMade);
    if ($RewrapIsJudged) {
      foreach ($KeyRecord['Keys'] as $keyIndex => $keyEntry) {
        redeclare($keyWasOpened, FALSE);
        shredEncryptionBytes($userKey);
        if ($keyEntry['Wrap'] !== '') list ($keyWasOpened, $userKey) = unwrapUserKey($keyEntry['Wrap'], $keyEntry['Id'], $currentKey);
        $KeyRecord['Keys'][$keyIndex]['Previous'] = $keyWasOpened ? $keyEntry['Wrap'] : '';
        $KeyRecord['Keys'][$keyIndex]['Wrap'] = $keyWasOpened ? wrapUserKey($userKey, $keyEntry['Id'], $newKey) : '';
        if ($keyWasOpened && $KeyRecord['Keys'][$keyIndex]['Wrap'] === '') $RewrapIsJudged = FALSE; }
      list ($KeyRecord['PreviousSalt'], $KeyRecord['PreviousCost'], $KeyRecord['KeySalt'], $KeyRecord['KeyCost']) = array($KeyRecord['KeySalt'], $KeyRecord['KeyCost'], $newSalt, $newCost); } }
  if ($RewrapIsJudged && !accountKeysAreWhole($KeyRecord)) $RewrapIsJudged = FALSE;
  if (!$RewrapIsJudged) $KeyRecord = $keyRecord;
  if (function_exists('shredEncryptionBytes')) {
    shredEncryptionBytes($currentKey);
    shredEncryptionBytes($newKey);
    shredEncryptionBytes($userKey); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyRecord & $RewrapIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $currentKey, $newKey, $userKey, $newSalt, $newCost, $currentWasMade, $newWasMade, $keyWasOpened, $keyIndex, $keyEntry, $keyRecord, $currentPassword, $newPassword);
  return array($KeyRecord, $RewrapIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to lock every key of an account, as a password its user did not choose with the old one leaves them, from v5.1.0.
// / Accepts the account's record name & its username. Returns TRUE where it has no key, or every key it has is locked on the disk.
// / Every wrap is let go, & the salts with them, so nothing the old password opened is kept, because a password is reset where its
// / user lost it or somebody else learned it. Each key's seal for the recovery key is kept, so the recovery key unlocks every key once
// / its user signs in with the new password, & until then each file a key seals shows as locked & can still be deleted.
// / Where recovery keys are forbidden, from v5.1.0, every seal & the recovery key are let go too, so nothing unlocks a key.
// / A record of keys that cannot be read is left as it is, & cannot be read with either password.
function lockKeysOfAccount($accountName, $accountUsername) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeysAreLocked = FALSE;
  $keyRecord = array();
  $keysWereRead = $recoveryIsForbidden = FALSE;
  $keyIndex = 0;
  $keyEntry = array();
  list ($keysWereRead, $keyRecord) = readAccountKeys($accountName);
  if ($keysWereRead && count($keyRecord['Keys']) === 0) $KeysAreLocked = TRUE;
  else if ($keysWereRead) {
    $recoveryIsForbidden = (recoveryKeyPolicy() === 'forbidden');
    foreach ($keyRecord['Keys'] as $keyIndex => $keyEntry) list ($keyRecord['Keys'][$keyIndex]['Wrap'], $keyRecord['Keys'][$keyIndex]['Previous']) = array('', '');
    list ($keyRecord['KeySalt'], $keyRecord['KeyCost'], $keyRecord['PreviousSalt'], $keyRecord['PreviousCost']) = array('', '', '', '');
    if ($recoveryIsForbidden) foreach ($keyRecord['Keys'] as $keyIndex => $keyEntry) $keyRecord['Keys'][$keyIndex]['Seal'] = '';
    if ($recoveryIsForbidden) $keyRecord['Recovery'] = '';
    $KeysAreLocked = writeAccountKeys($accountName, $keyRecord);
    if ($KeysAreLocked && $recoveryIsForbidden) warningEntry('The encryption keys of '.(string)$accountUsername.' were locked with their new password, & recovery keys are forbidden, so what they keep at the user level is locked for good.');
    else if ($KeysAreLocked) warningEntry('The encryption keys of '.(string)$accountUsername.' were locked with their new password, & what they keep at the user level is locked until their recovery key unlocks it.');
    else errorEntry('The encryption keys of '.(string)$accountUsername.' could not be written to '.authenticationRecordPath('Keys', $accountName).', so they were left as they were. The web server account must be able to write '.dirname(authenticationRecordPath('Keys', $accountName)).'!', 43003, FALSE); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $keyRecord, $keysWereRead, $recoveryIsForbidden, $keyIndex, $keyEntry, $accountName, $accountUsername);
  return $KeysAreLocked; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep the keys that opened for a sign in, for the page that holds its key, from v5.1.0.
// / Accepts the key the page holds & the keys. Returns TRUE when the sign in keeps them.
// / They are wrapped by wrapKeyRing(), which only the page's key opens, & the sign in keeps only the hash of that key, so a copy of
// / the accounts folder opens none of them. They are kept for the key the page holds now, or for the one it held a moment ago where that
// / is the key it sent, & the sign in is changed under its lock.
function keepSignInKeys($signInKey, $openKeys) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeysWereKept = FALSE;
  $signInId = $signInPath = $ringText = $secretHash = '';
  $signInHandle = NULL;
  $signInWasRead = FALSE;
  $signInRecord = array();
  if (preg_match('/^[a-f0-9]{96}$/D', (string)$signInKey) === 1 && is_array($openKeys) && count($openKeys) > 0 && accountKeysAreUsable()) {
    $signInId = substr($signInKey, 0, 32);
    $secretHash = hash('sha256', substr($signInKey, 32));
    $ringText = wrapKeyRing($openKeys, substr($signInKey, 32), $signInId);
    $signInPath = authenticationRecordPath('SignIns', $signInId); }
  if ($ringText !== '' && $signInPath !== '') list ($signInHandle, $signInWasRead, $signInRecord) = lockAuthenticationRecord($signInPath, FALSE);
  if ($signInWasRead && hash_equals((string)($signInRecord['CurrentHash'] ?? ''), $secretHash)) {
    $signInRecord['KeyRing'] = $ringText;
    $KeysWereKept = saveAuthenticationRecord($signInHandle, $signInRecord); }
  else if ($signInWasRead && (string)($signInRecord['PreviousHash'] ?? '') !== '' && hash_equals((string)$signInRecord['PreviousHash'], $secretHash)) {
    $signInRecord['PreviousKeyRing'] = $ringText;
    $KeysWereKept = saveAuthenticationRecord($signInHandle, $signInRecord); }
  else releaseAuthenticationRecord($signInHandle);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $signInId, $signInPath, $ringText, $secretHash, $signInHandle, $signInWasRead, $signInRecord, $signInKey, $openKeys);
  return $KeysWereKept; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to wrap the keys a sign in keeps for the key its page is handed in an exchange, from v5.1.0.
// / Accepts what the sign in keeps, the secret of the key the page sent, the secret of its new key & the sign in's identifier.
// / Returns what the sign in keeps for the new key & for the one before it, in that order.
// / The keys are opened with the key the page sent & wrapped again for the new one, & what was kept for the one it sent is kept as
// / the one before, for the grace that key is still good for. Keys that do not open are let go, which is a warning, & the page is asked
// / to sign in again before anything at the user level is read or written.
function exchangeKeyRing($ringText, $currentSecret, $newSecret, $signInId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NewRingText = $PreviousRingText = '';
  $ringWasOpened = FALSE;
  $userKeys = array();
  $keyId = $userKey = '';
  if ((string)$ringText !== '' && accountKeysAreUsable()) list ($ringWasOpened, $userKeys) = openKeyRing((string)$ringText, $currentSecret, $signInId);
  if ($ringWasOpened) list ($NewRingText, $PreviousRingText) = array(wrapKeyRing($userKeys, $newSecret, $signInId), (string)$ringText);
  if ((string)$ringText !== '' && $NewRingText === '') warningEntry('The encryption keys a sign in kept could not be opened as its key was exchanged, so its page must sign in again before anything at the user level is read or written.');
  if ($NewRingText === '') $PreviousRingText = '';
  foreach ($userKeys as $keyId => $userKey) shredEncryptionBytes($userKeys[$keyId]);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NewRingText & $PreviousRingText are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $ringWasOpened, $userKeys, $keyId, $userKey, $ringText, $currentSecret, $newSecret, $signInId);
  return array($NewRingText, $PreviousRingText); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to hand over the keys a signed in page's sign in keeps, for the request it sent, from v5.1.0.
// / Accepts nothing. Returns whether they were opened, the keys, keyed by identifier with the one new files are sealed with first,
// / the folder of the account they are for & why none were, in that order.
// / Why is empty where they opened, no-keys where the sign in keeps none, as one made before its account had a key keeps none, &
// / signed-out where the request is not signed in. The key the page sent is read again here rather than kept anywhere, so keys are
// / opened only where a library needs them, & are held no longer than whatever asked for them holds them.
// / From v5.1.7 an upload its pass signed in, once its key was spent while it was sent, opens the keys the pass keeps with the
// / pass it presented, as spendUploadPass() left them in $UploadPassRing, for the account & the sign in the pass signed in.
function signedInUserKeys() {
  // / Set variables.
  global $EnableMemoryProtection, $SignedInAccount, $UploadPassRing;
  $KeysWereOpened = FALSE;
  $UserKeys = array();
  $AccountFolder = $KeysFinding = '';
  $presentedKey = $signInId = $secretHash = $ringText = $accountName = $presentedPass = '';
  $keyIsUsable = $keyIsValid = $signInWasRead = $passIsUsable = FALSE;
  $accountRecord = $signInRecord = array();
  $KeysFinding = 'signed-out';
  list ($presentedKey, $keyIsUsable) = authenticationInput('SignInKey', 'key');
  if ($keyIsUsable) list ($keyIsValid, $accountRecord, $accountName, $signInId) = presentSignInKey($presentedKey);
  if ($keyIsValid) {
    $KeysFinding = 'no-keys';
    $AccountFolder = (string)($accountRecord['Folder'] ?? '');
    $secretHash = hash('sha256', substr($presentedKey, 32));
    list ($signInWasRead, $signInRecord) = readAuthenticationRecord(authenticationRecordPath('SignIns', $signInId));
    if ($signInWasRead && hash_equals((string)($signInRecord['CurrentHash'] ?? ''), $secretHash)) $ringText = (string)($signInRecord['KeyRing'] ?? '');
    else if ($signInWasRead && (string)($signInRecord['PreviousHash'] ?? '') !== '' && hash_equals((string)$signInRecord['PreviousHash'], $secretHash)) $ringText = (string)($signInRecord['PreviousKeyRing'] ?? '');
    if ($ringText !== '' && accountKeysAreUsable()) list ($KeysWereOpened, $UserKeys) = openKeyRing($ringText, substr($presentedKey, 32), $signInId);
    if ($ringText !== '' && !$KeysWereOpened) warningEntry('The encryption keys the sign in of '.(string)($accountRecord['Username'] ?? '').' keeps could not be opened, so its page is asked to sign in again.'); }
  else if (is_array($SignedInAccount) && (string)($SignedInAccount['SignIn'] ?? '') !== '' && requestCarriesUpload()) {
    list ($presentedPass, $passIsUsable) = authenticationInput('SignInPass', 'key');
    if ($passIsUsable && hash_equals((string)$SignedInAccount['SignIn'], substr($presentedPass, 0, 32))) {
      list ($KeysFinding, $AccountFolder, $ringText) = array('no-keys', (string)($SignedInAccount['Folder'] ?? ''), (string)$UploadPassRing);
      if ($ringText !== '' && accountKeysAreUsable()) list ($KeysWereOpened, $UserKeys) = openKeyRing($ringText, substr($presentedPass, 32), (string)$SignedInAccount['SignIn']);
      if ($ringText !== '' && !$KeysWereOpened) warningEntry('The encryption keys the pass of an upload by '.(string)($SignedInAccount['Username'] ?? '').' keeps could not be opened, so its page is asked to sign in again.'); } }
  if ($KeysWereOpened) $KeysFinding = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeysWereOpened, $UserKeys, $AccountFolder & $KeysFinding are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $presentedKey, $signInId, $secretHash, $ringText, $accountName, $keyIsUsable, $keyIsValid, $signInWasRead, $accountRecord, $signInRecord, $presentedPass, $passIsUsable);
  return array($KeysWereOpened, $UserKeys, $AccountFolder, $KeysFinding); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to check the password a signed in page gave again, for something its account may do only with it, from v5.1.7.
// / Accepts the key of the page asking, the password & what it is for, which is keys or administration. Returns what happened, the
// / account, its record name & a sanity check, in that order.
// / What happened is signed-out, admin-only, too-many, credentials-wrong or empty where the password is the account's. The password is
// / checked as signing in checks it, & a wrong one is counted against the account & the request's address alike, as
// / changeAccountPassword() counts it, so a page left signed in cannot be used to guess the password it was signed in with.
// / For administration, an account that is not an administrator's is answered admin-only, & is a warning, before its password is
// / checked or counted, so its page is never told whether the password it sent is right. The role is read from the account's record,
// / as presentSignInKey() read it for this request, & never from anything a page sends.
// / A purpose that is neither is answered signed-out, & nothing is read.
// / checkKeyPassword() is this, for keys, as v5.1.0 had it.
// / From v5.1.7 each check is counted as it is made, by claimAttempt(), & taken back where the password was not wrong, as
// / canon counts its own from v5.1.5.
// / Returns a sanity check, because it is longer than 35 lines. An account is handed back exactly where the password is its own.
function checkSignInPassword($signInKey, $accountPassword, $passwordPurpose) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CheckOutcome = 'signed-out';
  $AccountRecord = array();
  $AccountName = '';
  $CheckIsJudged = FALSE;
  $keyIsValid = $accountAllowed = $addressAllowed = $passwordIsCorrect = FALSE;
  $signInId = $purposeWords = '';
  $purposePhrases = array();
  $accountFailures = $addressFailures = $accountClaim = $addressClaim = 0;
  // / The words each purpose is logged with, after the account's username.
  $purposePhrases = array('keys' => 'to change its encryption keys', 'administration' => 'to act as an administrator');
  if (is_string($passwordPurpose) && isset($purposePhrases[$passwordPurpose])) $purposeWords = $purposePhrases[$passwordPurpose];
  if ($purposeWords !== '') list ($keyIsValid, $AccountRecord, $AccountName, $signInId) = presentSignInKey($signInKey);
  if ($keyIsValid && $passwordPurpose === 'administration' && (string)($AccountRecord['Role'] ?? '') !== 'admin') {
    $CheckOutcome = 'admin-only';
    warningEntry('The account '.(string)($AccountRecord['Username'] ?? '').' is not an administrator\'s, & its page asked for what only an administrator may do. It was refused.'); }
  else if ($keyIsValid) {
    list ($accountAllowed, $accountFailures, $accountClaim) = claimAttempt('signin', $AccountName);
    if ($accountAllowed) list ($addressAllowed, $addressFailures, $addressClaim) = claimAttempt('signin', requestAddress());
    if (!$accountAllowed or !$addressAllowed) $CheckOutcome = 'too-many';
    else {
      $passwordIsCorrect = verifyAccountPassword($accountPassword, (string)($AccountRecord['PasswordHash'] ?? ''), (string)($AccountRecord['PasswordScheme'] ?? ''));
      if ($passwordIsCorrect) $CheckOutcome = '';
      else {
        $CheckOutcome = 'credentials-wrong';
        logEntry('An incorrect password was entered for '.(string)($AccountRecord['Username'] ?? '').' '.$purposeWords.'.'); } }
    if ($CheckOutcome !== 'credentials-wrong') {
      withdrawAttempt('signin', $AccountName, $accountClaim);
      withdrawAttempt('signin', requestAddress(), $addressClaim); } }
  if ($CheckOutcome !== '') list ($AccountRecord, $AccountName) = array(array(), '');
  $CheckIsJudged = ($CheckOutcome === '') === ($AccountName !== '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CheckOutcome, $AccountRecord, $AccountName & $CheckIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $keyIsValid, $accountAllowed, $addressAllowed, $passwordIsCorrect, $signInId, $purposeWords, $purposePhrases, $accountFailures, $addressFailures, $accountClaim, $addressClaim, $signInKey, $accountPassword, $passwordPurpose);
  return array($CheckOutcome, $AccountRecord, $AccountName, $CheckIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to check the password a signed in page gave to change something about its account's keys, from v5.1.0.
// / Accepts the key of the page asking & the password. Returns what happened, the account, its record name & a sanity check, in that order.
// / What happened is signed-out, too-many, credentials-wrong or empty where the password is the account's. The password is checked as
// / signing in checks it, & a wrong one is counted against the account & the request's address alike, as changeAccountPassword() counts
// / it, so a page left signed in cannot be used to guess the password it was signed in with.
// / From v5.1.7 it is checkSignInPassword() for keys, which does what this did, so a page that asks for administration is
// / checked the same way. From v5.1.5 each check is counted as it is made, & taken back where the password was not wrong, there.
function checkKeyPassword($signInKey, $accountPassword) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CheckOutcome = 'signed-out';
  $AccountRecord = array();
  $AccountName = '';
  $CheckIsJudged = FALSE;
  list ($CheckOutcome, $AccountRecord, $AccountName, $CheckIsJudged) = checkSignInPassword($signInKey, $accountPassword, 'keys');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $CheckOutcome, $AccountRecord, $AccountName & $CheckIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $signInKey, $accountPassword);
  return array($CheckOutcome, $AccountRecord, $AccountName, $CheckIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a recovery key for a signed in user, with the password their account has now, from v5.1.0.
// / Accepts the key of the page asking & the password. Returns what happened, the recovery key as the text its user keeps & a sanity
// / check, in that order.
// / recovery-made means every key the password opens is sealed for the new recovery key, & every key the account is given later will
// / be too. A key the password opens only by its wrap before a change of password that was cut short is sealed as well. Its text is
// / handed back this once & never kept, written or logged, & the account keeps only its public half, so a copy of the accounts folder
// / opens nothing with it. A recovery key made before no longer opens a key the password opens, & still opens a key that was locked
// / when this one was made, because only it was sealed for that key. A notice goes to the account's address.
// / recovery-forbidden, from v5.1.0, means --Recovery Keys-- forbids them, which is said before a password is checked or counted.
// / Returns a sanity check, because it is longer than 35 lines.
function makeAccountRecoveryKey($signInKey, $accountPassword) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecoveryOutcome = 'signed-out';
  $RecoveryText = '';
  $RecoveryIsJudged = $checkIsJudged = $recordWasRead = $keysWereRead = $wrapWasMade = $previousWasMade = $recoveryWasMade = $keyWasOpened = $keysWereWritten = $noticeWasSent = $recoveryIsForbidden = FALSE;
  $accountRecord = $lockedRecord = $keyRecord = $keyEntry = array();
  $checkOutcome = $accountName = $accountUsername = $recoveryPublic = $wrapKey = $previousKey = $userKey = '';
  $accountHandle = NULL;
  $keyIndex = 0;
  $recoveryIsForbidden = (recoveryKeyPolicy() === 'forbidden');
  if (!$recoveryIsForbidden) list ($checkOutcome, $accountRecord, $accountName, $checkIsJudged) = checkKeyPassword($signInKey, $accountPassword);
  $accountUsername = (string)($accountRecord['Username'] ?? '');
  if ($recoveryIsForbidden) $RecoveryOutcome = 'recovery-forbidden';
  else if (!$checkIsJudged) $RecoveryOutcome = 'unavailable';
  else if ($checkOutcome !== '') $RecoveryOutcome = $checkOutcome;
  else if (!accountKeysAreUsable()) $RecoveryOutcome = 'unavailable';
  else {
    $RecoveryOutcome = 'unavailable';
    // / The account is locked while its keys change, as every change to its keys is, so no two cross.
    list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord(authenticationRecordPath('Users', $accountName), FALSE);
    if ($recordWasRead) list ($keysWereRead, $keyRecord) = readAccountKeys($accountName);
    if ($keysWereRead && $keyRecord['KeySalt'] !== '') list ($wrapWasMade, $wrapKey) = passwordWrapKey($accountPassword, $keyRecord['KeySalt'], $keyRecord['KeyCost']);
    // / A change of password cut short leaves keys the password the account kept opens only by their wrap before, so that is tried too.
    if ($keysWereRead && $keyRecord['PreviousSalt'] !== '') list ($previousWasMade, $previousKey) = passwordWrapKey($accountPassword, $keyRecord['PreviousSalt'], $keyRecord['PreviousCost']);
    if ($keysWereRead && ($wrapWasMade or $keyRecord['KeySalt'] === '')) list ($recoveryWasMade, $RecoveryText, $recoveryPublic) = makeRecoveryKey();
    if ($recoveryWasMade) {
      $keyRecord['Recovery'] = $recoveryPublic;
      foreach ($keyRecord['Keys'] as $keyIndex => $keyEntry) {
        redeclare($keyWasOpened, FALSE);
        shredEncryptionBytes($userKey);
        if ($wrapWasMade && $keyEntry['Wrap'] !== '') list ($keyWasOpened, $userKey) = unwrapUserKey($keyEntry['Wrap'], $keyEntry['Id'], $wrapKey);
        if (!$keyWasOpened && $previousWasMade && $keyEntry['Previous'] !== '') list ($keyWasOpened, $userKey) = unwrapUserKey($keyEntry['Previous'], $keyEntry['Id'], $previousKey);
        if ($keyWasOpened) $keyRecord['Keys'][$keyIndex]['Seal'] = sealUserKey($userKey, $recoveryPublic);
        if ($keyWasOpened && $keyRecord['Keys'][$keyIndex]['Seal'] === '') $recoveryWasMade = FALSE; } }
    if ($recoveryWasMade) $keysWereWritten = writeAccountKeys($accountName, $keyRecord);
    releaseAuthenticationRecord($accountHandle);
    if ($keysWereWritten) {
      $RecoveryOutcome = 'recovery-made';
      logEntry('The account '.$accountUsername.' made a recovery key for its encryption keys.');
      $noticeWasSent = sendAccountNotice($accountRecord, 'A recovery key was made for the files your account encrypts. Any recovery key made before it no longer opens them.'); }
    else warningEntry('A recovery key could not be made for '.$accountUsername.', because their encryption keys could not be read or written.'); }
  if ($RecoveryOutcome !== 'recovery-made') $RecoveryText = '';
  $RecoveryIsJudged = (in_array($RecoveryOutcome, array('signed-out', 'too-many', 'credentials-wrong', 'unavailable', 'recovery-made', 'recovery-forbidden'), TRUE) && ($RecoveryOutcome === 'recovery-made') === ($RecoveryText !== ''));
  if (function_exists('shredEncryptionBytes')) {
    shredEncryptionBytes($wrapKey);
    shredEncryptionBytes($previousKey);
    shredEncryptionBytes($userKey); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RecoveryOutcome, $RecoveryText & $RecoveryIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $checkIsJudged, $recordWasRead, $keysWereRead, $wrapWasMade, $previousWasMade, $recoveryWasMade, $keyWasOpened, $keysWereWritten, $noticeWasSent, $recoveryIsForbidden,
    $accountRecord, $lockedRecord, $keyRecord, $keyEntry, $checkOutcome, $accountName, $accountUsername, $recoveryPublic, $wrapKey, $previousKey, $userKey, $accountHandle, $keyIndex, $signInKey, $accountPassword);
  return array($RecoveryOutcome, $RecoveryText, $RecoveryIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to unlock a signed in user's locked keys with their recovery key, from v5.1.0.
// / Accepts the key of the page asking, the recovery key as its user typed it & the password their account has now. Returns what happened,
// / how many keys were unlocked & a sanity check, in that order.
// / recovery-unlocked means each locked key the recovery key's seal opened is wrapped under the password again, & the page's sign in
// / keeps every key the password opens, so what they seal opens at once. A key a recovery key older than the account's unlocked is
// / sealed for the account's recovery key as it is unlocked, so the recovery key its user keeps now opens every key the password
// / opens. recovery-wrong means it unlocked none, because the recovery key was mistyped, is not one any locked key was sealed for, or
// / no key is locked. Each is counted as a wrong password is, although a recovery key is far too long to be guessed. A notice goes to
// / the account's address. recovery-forbidden, from v5.1.0, means --Recovery Keys-- forbids them, which is said first.
// / Returns a sanity check, because it is longer than 35 lines.
function unlockAccountKeys($signInKey, $recoveryText, $accountPassword) {
  // / Set variables.
  global $EnableMemoryProtection;
  $UnlockOutcome = 'signed-out';
  $KeysUnlocked = 0;
  $UnlockIsJudged = $checkIsJudged = $recoveryWasRead = $recordWasRead = $keysWereRead = $wrapWasMade = $keyWasOpened = $keysWereWritten = $ringWasKept = $noticeWasSent = $recoveryIsForbidden = FALSE;
  $accountRecord = $lockedRecord = $keyRecord = $keyEntry = $openKeys = array();
  $checkOutcome = $accountName = $accountUsername = $recoverySecret = $recoveryPublic = $wrapKey = $userKey = $keyId = $newSeal = '';
  $accountHandle = NULL;
  $keyIndex = 0;
  $recoveryIsForbidden = (recoveryKeyPolicy() === 'forbidden');
  if (!$recoveryIsForbidden) list ($checkOutcome, $accountRecord, $accountName, $checkIsJudged) = checkKeyPassword($signInKey, $accountPassword);
  $accountUsername = (string)($accountRecord['Username'] ?? '');
  if ($recoveryIsForbidden) $UnlockOutcome = 'recovery-forbidden';
  else if (!$checkIsJudged) $UnlockOutcome = 'unavailable';
  else if ($checkOutcome !== '') $UnlockOutcome = $checkOutcome;
  else if (!accountKeysAreUsable()) $UnlockOutcome = 'unavailable';
  else {
    $UnlockOutcome = 'recovery-wrong';
    list ($recoveryWasRead, $recoverySecret, $recoveryPublic) = readRecoveryKey($recoveryText);
    if ($recoveryWasRead) list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord(authenticationRecordPath('Users', $accountName), FALSE);
    if ($recordWasRead) list ($keysWereRead, $keyRecord) = readAccountKeys($accountName);
    if ($keysWereRead && $keyRecord['KeySalt'] === '') list ($keyRecord['KeySalt'], $keyRecord['KeyCost']) = array(bin2hex(random_bytes(16)), userKeyCost());
    if ($keysWereRead) list ($wrapWasMade, $wrapKey) = passwordWrapKey($accountPassword, $keyRecord['KeySalt'], $keyRecord['KeyCost']);
    if ($wrapWasMade) foreach ($keyRecord['Keys'] as $keyIndex => $keyEntry) {
      redeclare($keyWasOpened, FALSE);
      shredEncryptionBytes($userKey);
      if ($keyEntry['Wrap'] === '' && $keyEntry['Previous'] === '' && $keyEntry['Seal'] !== '') list ($keyWasOpened, $userKey) = openSealedUserKey($keyEntry['Seal'], $recoverySecret, $recoveryPublic, $keyEntry['Id']);
      if ($keyWasOpened) $keyRecord['Keys'][$keyIndex]['Wrap'] = wrapUserKey($userKey, $keyEntry['Id'], $wrapKey);
      // / A key an older recovery key unlocked is sealed for the account's recovery key now, & keeps its seal where that cannot be done.
      if ($keyWasOpened && $keyRecord['Recovery'] !== '' && $keyRecord['Recovery'] !== $recoveryPublic) redeclare($newSeal, sealUserKey($userKey, $keyRecord['Recovery']));
      if ($keyWasOpened && $newSeal !== '') $keyRecord['Keys'][$keyIndex]['Seal'] = $newSeal;
      redeclare($newSeal, '');
      if ($keyWasOpened && $keyRecord['Keys'][$keyIndex]['Wrap'] !== '') $KeysUnlocked++; }
    if ($KeysUnlocked > 0) $keysWereWritten = writeAccountKeys($accountName, $keyRecord);
    // / The page's sign in keeps every key the password opens now, the ones just unlocked among them.
    if ($keysWereWritten) foreach ($keyRecord['Keys'] as $keyEntry) {
      redeclare($keyWasOpened, FALSE);
      shredEncryptionBytes($userKey);
      if ($keyEntry['Wrap'] !== '') list ($keyWasOpened, $userKey) = unwrapUserKey($keyEntry['Wrap'], $keyEntry['Id'], $wrapKey);
      if ($keyWasOpened) $openKeys[$keyEntry['Id']] = $userKey;
      $userKey = ''; }
    if ($keysWereWritten) $ringWasKept = keepSignInKeys($signInKey, $openKeys);
    releaseAuthenticationRecord($accountHandle);
    if ($recoveryWasRead && (!$recordWasRead or !$keysWereRead or !$wrapWasMade)) $UnlockOutcome = 'unavailable';
    else if ($KeysUnlocked > 0 && !$keysWereWritten) $UnlockOutcome = 'unavailable';
    else if ($keysWereWritten) {
      $UnlockOutcome = 'recovery-unlocked';
      logEntry('The account '.$accountUsername.' unlocked '.$KeysUnlocked.' encryption key(s) with its recovery key.');
      $noticeWasSent = sendAccountNotice($accountRecord, 'The recovery key of your account unlocked the files it had locked.'); }
    else {
      recordFailedAttempt('signin', $accountName);
      recordFailedAttempt('signin', requestAddress());
      logEntry('A recovery key that unlocks nothing was entered for '.$accountUsername.'.'); } }
  if ($UnlockOutcome !== 'recovery-unlocked') $KeysUnlocked = 0;
  $UnlockIsJudged = (in_array($UnlockOutcome, array('signed-out', 'too-many', 'credentials-wrong', 'unavailable', 'recovery-wrong', 'recovery-unlocked', 'recovery-forbidden'), TRUE) && ($UnlockOutcome === 'recovery-unlocked') === ($KeysUnlocked > 0));
  if (function_exists('shredEncryptionBytes')) {
    foreach ($openKeys as $keyId => $userKey) shredEncryptionBytes($openKeys[$keyId]);
    shredEncryptionBytes($recoverySecret);
    shredEncryptionBytes($wrapKey);
    shredEncryptionBytes($userKey); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $UnlockOutcome, $KeysUnlocked & $UnlockIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $checkIsJudged, $recoveryWasRead, $recordWasRead, $keysWereRead, $wrapWasMade, $keyWasOpened, $keysWereWritten, $ringWasKept, $noticeWasSent, $accountRecord, $lockedRecord,
    $keyRecord, $keyEntry, $openKeys, $checkOutcome, $accountName, $accountUsername, $recoverySecret, $recoveryPublic, $wrapKey, $userKey, $keyId, $newSeal, $accountHandle, $keyIndex, $signInKey, $recoveryText,
    $accountPassword, $recoveryIsForbidden);
  return array($UnlockOutcome, $KeysUnlocked, $UnlockIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to start a sign in for an account, & hand back its first key.
// / Accepts the account's record name & the account. Returns whether it was started & the key, in that order.
// / A key is the sign in's identifier, 32 hexadecimal digits, followed by its secret, 64 more.
// / Only the hash of the secret is kept, so a copy of the folder holds no key that works.
function startSignIn($accountName, $accountRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SignInWasStarted = FALSE;
  $SignInKey = '';
  $authenticationSettings = array();
  $signInId = $keySecret = $signInPath = '';
  $authenticationSettings = authenticationSettings();
  $signInId = bin2hex(random_bytes(16));
  $keySecret = bin2hex(random_bytes(32));
  $signInPath = authenticationRecordPath('SignIns', $signInId);
  if ($signInPath !== '') $SignInWasStarted = createAuthenticationRecord($signInPath, array('Account' => (string)$accountName, 'Generation' => (int)($accountRecord['Generation'] ?? 1),
    'Fingerprint' => signInFingerprint($signInId), 'Created' => time(), 'Until' => ($authenticationSettings['MaximumLifetime'] > 0 ? time() + $authenticationSettings['MaximumLifetime'] : 0),
    'CurrentHash' => hash('sha256', $keySecret), 'CurrentIssued' => time(), 'PreviousHash' => '', 'PreviousRetired' => 0, 'Spent' => array()));
  if ($SignInWasStarted) $SignInKey = $signInId.$keySecret;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $signInId, $keySecret, $signInPath, $accountName, $accountRecord);
  return array($SignInWasStarted, $SignInKey); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to sign a user in with a username & a password.
// / Accepts the username & the password. Returns what happened & the first key of the sign in, in that order.
// / Failures are counted against the account & against the request's address, & either at its limit refuses the attempt before the password is read.
// / A username with no account is checked against a hash made for nothing & counted the same, so a guess learns nothing from the time or the answer.
// / Only a correct password learns that an account is unconfirmed or disabled.
// / Without the Email Core an account cannot be recovered, so every incorrect password is a warning, because its owner has no way back in but the administrator.
// / From v5.1.0 the account's encryption keys are opened with the password as it signs in, while the account is locked, &
// / the sign in keeps them for the page that holds its key, as openAccountKeys() & keepSignInKeys() say.
// / From v5.1.0 an account that must agree to the terms of service & the privacy policy, as judgeAgreement() says, is answered
// / agreement-needed or agreement-changed & is not signed in until the request agrees, which its record keeps while it is locked.
// / What an account must agree to is worked out for every attempt, so a wrong password takes as long whether it must or not.
// / From v5.1.5 each attempt is counted against the account & the address before its password is checked, by claimAttempt(), & what
// / an attempt counted is taken back below wherever its password was not wrong.
function signInAccount($accountUsername, $accountPassword) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SignInOutcome = 'credentials-wrong';
  $SignInKey = '';
  $accountRecord = $lockedRecord = $openKeys = $keysBefore = $keysAfter = $agreementRecord = array();
  $accountAllowed = $addressAllowed = $accountWasFound = $passwordIsCorrect = $signInWasStarted = $recordWasRead = $keysWereKept = FALSE;
  $keysWereReadBefore = $keysWereReadAfter = $recoveryWasLetGo = $noticeWasSent = $agreementIsNeeded = $agreementIsGiven = FALSE;
  $accountName = $accountPath = $newHash = $newScheme = $keyId = $userKey = $agreementOutcome = '';
  $accountHandle = NULL;
  $accountFailures = $addressFailures = $accountClaim = $addressClaim = 0;
  list ($accountWasFound, $accountRecord, $accountName, $accountPath) = accountByUsername($accountUsername);
  if ($accountName !== '') list ($accountAllowed, $accountFailures, $accountClaim) = claimAttempt('signin', $accountName);
  if ($accountAllowed) list ($addressAllowed, $addressFailures, $addressClaim) = claimAttempt('signin', requestAddress());
  list ($agreementIsNeeded, $agreementIsGiven, $agreementOutcome, $agreementRecord) = judgeAgreement($accountWasFound ? $accountRecord : array());
  if ($accountName === '') $SignInOutcome = 'unavailable';
  else if (!$accountAllowed or !$addressAllowed) $SignInOutcome = 'too-many';
  else {
    $passwordIsCorrect = verifyAccountPassword($accountPassword, ($accountWasFound ? (string)($accountRecord['PasswordHash'] ?? '') : ''), (string)($accountRecord['PasswordScheme'] ?? ''));
    if (!$passwordIsCorrect) {
      if (!emailCoreIsLoaded()) warningEntry('An incorrect password was entered for '.(string)$accountUsername.'. The account cannot be recovered, because the Email Core is not loaded.');
      else logEntry('An incorrect password was entered for '.(string)$accountUsername.'.'); }
    else if (empty($accountRecord['Confirmed'])) $SignInOutcome = 'unconfirmed';
    else if (!empty($accountRecord['Disabled'])) $SignInOutcome = 'disabled';
    else if ($agreementOutcome !== '') $SignInOutcome = $agreementOutcome;
    else {
      list ($signInWasStarted, $SignInKey) = startSignIn($accountName, $accountRecord);
      $SignInOutcome = $signInWasStarted ? 'signed-in' : 'unavailable';
      forgetFailedAttempts('signin', $accountName);
      // / A hash made by a scheme this host would no longer choose is replaced while the password is known.
      if ((string)($accountRecord['PasswordScheme'] ?? '') === 'bcrypt-hmac' && defined('PASSWORD_ARGON2ID')) list ($newHash, $newScheme) = hashAccountPassword($accountPassword);
      else if ((string)($accountRecord['PasswordScheme'] ?? '') === 'argon2id' && password_needs_rehash((string)$accountRecord['PasswordHash'], PASSWORD_ARGON2ID)) list ($newHash, $newScheme) = hashAccountPassword($accountPassword);
      else if ((string)($accountRecord['PasswordScheme'] ?? '') === 'bcrypt-hmac' && password_needs_rehash((string)$accountRecord['PasswordHash'], PASSWORD_BCRYPT, array('cost' => accountBcryptCost()))) list ($newHash, $newScheme) = hashAccountPassword($accountPassword);
      list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord($accountPath, FALSE);
      if ($recordWasRead) {
        $lockedRecord['LastSignIn'] = time();
        if ($newHash !== '') list ($lockedRecord['PasswordHash'], $lockedRecord['PasswordScheme']) = array($newHash, $newScheme);
        // / What the account agreed to as it signed in, from v5.1.0.
        if ($signInWasStarted && $agreementIsGiven) $lockedRecord['Agreed'] = $agreementRecord;
        // / The account's keys are opened with the password while the account is locked, from v5.1.0, & the sign in keeps them.
        // / Where recovery keys are forbidden, from v5.1.0, whether one is held is read first, so its address is told it was
        // / let go.
        if ($signInWasStarted && recoveryKeyPolicy() === 'forbidden' && accountKeysAreUsable()) list ($keysWereReadBefore, $keysBefore) = readAccountKeys($accountName);
        if ($signInWasStarted) $openKeys = openAccountKeys($accountName, $accountPassword, (string)$accountUsername);
        if ($keysWereReadBefore && (string)($keysBefore['Recovery'] ?? '') !== '') list ($keysWereReadAfter, $keysAfter) = readAccountKeys($accountName);
        $recoveryWasLetGo = ($keysWereReadAfter && (string)($keysAfter['Recovery'] ?? '') === '');
        saveAuthenticationRecord($accountHandle, $lockedRecord); }
      else releaseAuthenticationRecord($accountHandle);
      if ($recoveryWasLetGo) $noticeWasSent = sendAccountNotice($accountRecord, 'Recovery keys are turned off here, so the recovery key of your account was let go & no longer opens its files.');
      if (count($openKeys) > 0) $keysWereKept = keepSignInKeys($SignInKey, $openKeys);
      if (count($openKeys) > 0 && !$keysWereKept) warningEntry('The sign in of '.(string)$accountUsername.' could not keep their encryption keys, so what they keep at the user level cannot be read or written until they sign in again.');
      foreach ($openKeys as $keyId => $userKey) shredEncryptionBytes($openKeys[$keyId]);
      if ($agreementIsGiven && $recordWasRead) logEntry('The account '.(string)$accountUsername.' agreed to this server\'s terms of service & privacy policy.');
      logEntry('The account '.(string)$accountUsername.' signed in.'); } }
  // / Only a wrong password is a failure, so every other attempt takes back what it counted, a refused one included.
  if ($SignInOutcome !== 'credentials-wrong') {
    withdrawAttempt('signin', $accountName, $accountClaim);
    withdrawAttempt('signin', requestAddress(), $addressClaim); }
  purgeSensitiveMemory($EnableMemoryProtection, $openKeys, $keysWereKept, $keyId, $userKey, $keysBefore, $keysAfter, $keysWereReadBefore, $keysWereReadAfter, $recoveryWasLetGo, $noticeWasSent, $agreementRecord, $agreementIsNeeded, $agreementIsGiven, $agreementOutcome, $accountClaim, $addressClaim);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountRecord, $lockedRecord, $accountAllowed, $addressAllowed, $accountWasFound, $passwordIsCorrect, $signInWasStarted, $recordWasRead, $accountName, $accountPath, $newHash, $newScheme, $accountHandle, $accountFailures, $addressFailures, $accountUsername, $accountPassword);
  return array($SignInOutcome, $SignInKey); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to judge whether a sign in may go on, apart from the key it was presented with.
// / Accepts the sign in. Returns whether it may, the account & the account's record name, in that order.
// / It may not once the install secret has rotated, its longest life has passed, or its account is missing, unconfirmed, disabled or
// / has moved to a new generation with a new password.
function signInIsLive($signInRecord, $signInId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SignInIsLive = FALSE;
  $AccountRecord = array();
  $AccountName = '';
  $accountPath = '';
  $accountWasRead = FALSE;
  $AccountName = (string)($signInRecord['Account'] ?? '');
  $accountPath = authenticationRecordPath('Users', $AccountName);
  list ($accountWasRead, $AccountRecord) = readAuthenticationRecord($accountPath);
  if ($accountWasRead && hash_equals((string)($signInRecord['Fingerprint'] ?? ''), signInFingerprint($signInId)) && ((int)($signInRecord['Until'] ?? 0) === 0 or (int)$signInRecord['Until'] > time())
    && !empty($AccountRecord['Confirmed']) && empty($AccountRecord['Disabled']) && (int)($AccountRecord['Generation'] ?? 1) === (int)($signInRecord['Generation'] ?? 0)) $SignInIsLive = TRUE;
  if (!$SignInIsLive) $AccountRecord = array();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountPath, $accountWasRead, $signInRecord, $signInId);
  return array($SignInIsLive, $AccountRecord, $AccountName); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to judge a key presented with an ordinary request, without spending it.
// / Accepts the key. Returns whether it signs the request in, the account, its record name & the sign in's identifier, in that order.
// / The current key is good until its life is over, & the key before it for a short grace after it was exchanged, so a request sent
// / just before an exchange is still signed in when it arrives.
function presentSignInKey($signInKey) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyIsValid = FALSE;
  $AccountRecord = array();
  $AccountName = $SignInId = '';
  $authenticationSettings = $signInRecord = array();
  $signInPath = $secretHash = '';
  $signInWasRead = $signInIsLive = FALSE;
  $authenticationSettings = authenticationSettings();
  if (preg_match('/^[a-f0-9]{96}$/', (string)$signInKey) === 1) {
    $SignInId = substr($signInKey, 0, 32);
    $secretHash = hash('sha256', substr($signInKey, 32));
    $signInPath = authenticationRecordPath('SignIns', $SignInId);
    list ($signInWasRead, $signInRecord) = readAuthenticationRecord($signInPath);
    if ($signInWasRead) list ($signInIsLive, $AccountRecord, $AccountName) = signInIsLive($signInRecord, $SignInId);
    if ($signInIsLive && hash_equals((string)($signInRecord['CurrentHash'] ?? ''), $secretHash) && (int)($signInRecord['CurrentIssued'] ?? 0) + $authenticationSettings['KeyLifetime'] >= time()) $KeyIsValid = TRUE;
    else if ($signInIsLive && (string)($signInRecord['PreviousHash'] ?? '') !== '' && hash_equals((string)$signInRecord['PreviousHash'], $secretHash) && (int)($signInRecord['PreviousRetired'] ?? 0) + $authenticationSettings['KeyGrace'] >= time()) $KeyIsValid = TRUE; }
  if (!$KeyIsValid) list ($AccountRecord, $AccountName, $SignInId) = array(array(), '', '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $signInRecord, $signInPath, $secretHash, $signInWasRead, $signInIsLive, $signInKey);
  return array($KeyIsValid, $AccountRecord, $AccountName, $SignInId); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to exchange a page's key for a new one, which spends it.
// / Accepts the key & the number the page sent with the trade, from v5.1.5, which is an empty string where it sent none.
// / Returns what happened, the new key & a sanity check, in that order. The sanity check is from v5.1.5, because the function grew
// / longer than 35 lines.
// / exchanged hands back a new key. signed-out means the key does not sign anything in, & the page should say so.
// / ended means the key had already been spent. Only a copy of it could be presented now, so the sign in is ended for every holder,
// / the page included, & that is a warning, because somebody else may have held the key.
// / The sign in is changed under its lock, so two exchanges of one key cannot both succeed.
// / The encryption keys a sign in keeps are wrapped for the new key as it is handed out, from v5.1.0, by exchangeKeyRing().
// / A TRADE ASKED AGAIN IS ANSWERED WITH THE SAME KEY, FROM v5.1.5. A page sends each trade with a number of its own, made at random,
// / & where it had no answer it asks again with the same key & the same number. A trade with a number makes the new secret from the
// / secret it spends, the number & 32 random bytes the sign in keeps as TradeSalt, as tradeSecret() makes it, so the same trade asked
// / again works out the same key. While that key lives & has not been traded, the trade asked again is answered with it, & nothing is
// / changed. One asked again once that key's life is over is signed-out, because its sign in lapsed. Until v5.1.5 a trade whose answer
// / was lost, to the network or to a page left during it, left the page holding the key it spent, & its next trade ended the sign in
// / with the warning that somebody else may have held a copy. A spent key presented with any other number, or with none, still ends
// / the sign in, so a copy of a key alone is caught as it was. The number is never kept, & neither is any secret, so a copy of the
// / folder works out no key. The number may be left out, which is a trade with none, so a caller that passes only the key is
// / answered as before.
function exchangeSignInKey($signInKey, $tradeNonce = '') {
  // / Set variables.
  global $EnableMemoryProtection;
  $ExchangeOutcome = 'signed-out';
  $NewSignInKey = '';
  $ExchangeIsJudged = FALSE;
  $authenticationSettings = $signInRecord = $accountRecord = $spentHashes = array();
  $signInId = $secretHash = $signInPath = $newSecret = $accountName = $tradeSalt = $retrySecret = '';
  $signInHandle = NULL;
  $signInWasRead = $signInIsLive = $nonceIsUsable = $tradeIsAskedAgain = FALSE;
  $authenticationSettings = authenticationSettings();
  $nonceIsUsable = (preg_match('/^[a-f0-9]{32}$/D', (string)$tradeNonce) === 1);
  if (preg_match('/^[a-f0-9]{96}$/', (string)$signInKey) === 1) {
    $signInId = substr($signInKey, 0, 32);
    $secretHash = hash('sha256', substr($signInKey, 32));
    $signInPath = authenticationRecordPath('SignIns', $signInId);
    list ($signInHandle, $signInWasRead, $signInRecord) = lockAuthenticationRecord($signInPath, FALSE);
    if ($signInWasRead) list ($signInIsLive, $accountRecord, $accountName) = signInIsLive($signInRecord, $signInId);
    $spentHashes = ($signInWasRead && isset($signInRecord['Spent']) && is_array($signInRecord['Spent'])) ? $signInRecord['Spent'] : array();
    // / A trade asked again presents the key the trade spent & the number it was sent with, & works out the key it was answered with.
    if ($signInWasRead && $nonceIsUsable && (string)($signInRecord['PreviousHash'] ?? '') !== '' && hash_equals((string)$signInRecord['PreviousHash'], $secretHash)) $retrySecret = tradeSecret(substr($signInKey, 32), $tradeNonce, (string)($signInRecord['TradeSalt'] ?? ''));
    $tradeIsAskedAgain = ($retrySecret !== '' && hash_equals((string)($signInRecord['CurrentHash'] ?? ''), hash('sha256', $retrySecret)));
    if (!is_resource($signInHandle)) $ExchangeOutcome = 'signed-out';
    else if (!$signInWasRead or !$signInIsLive) {
      removeAuthenticationRecord($signInHandle, $signInPath);
      $ExchangeOutcome = 'signed-out'; }
    else if (hash_equals((string)($signInRecord['CurrentHash'] ?? ''), $secretHash) && (int)($signInRecord['CurrentIssued'] ?? 0) + $authenticationSettings['KeyLifetime'] >= time()) {
      $tradeSalt = $nonceIsUsable ? bin2hex(random_bytes(32)) : '';
      $newSecret = $nonceIsUsable ? tradeSecret(substr($signInKey, 32), $tradeNonce, $tradeSalt) : bin2hex(random_bytes(32));
      if ((string)($signInRecord['PreviousHash'] ?? '') !== '') $spentHashes[] = (string)$signInRecord['PreviousHash'];
      $signInRecord['Spent'] = array_slice($spentHashes, -8);
      list ($signInRecord['PreviousHash'], $signInRecord['PreviousRetired']) = array((string)$signInRecord['CurrentHash'], time());
      list ($signInRecord['CurrentHash'], $signInRecord['CurrentIssued'], $signInRecord['TradeSalt']) = array(hash('sha256', $newSecret), time(), $tradeSalt);
      // / The keys the sign in keeps go with the new key, & stay with the old one for its grace, from v5.1.0.
      if ((string)($signInRecord['KeyRing'] ?? '') !== '') list ($signInRecord['KeyRing'], $signInRecord['PreviousKeyRing']) = exchangeKeyRing((string)$signInRecord['KeyRing'], substr($signInKey, 32), $newSecret, $signInId);
      if ($newSecret !== '' && saveAuthenticationRecord($signInHandle, $signInRecord)) list ($ExchangeOutcome, $NewSignInKey) = array('exchanged', $signInId.$newSecret);
      else releaseAuthenticationRecord($signInHandle); }
    else if ($tradeIsAskedAgain && (int)($signInRecord['CurrentIssued'] ?? 0) + $authenticationSettings['KeyLifetime'] >= time()) {
      releaseAuthenticationRecord($signInHandle);
      list ($ExchangeOutcome, $NewSignInKey) = array('exchanged', $signInId.$retrySecret);
      logEntry('A trade of the sign in key for '.(string)($accountRecord['Username'] ?? 'an account').' was asked again, & was answered with the key it was answered with before.'); }
    else if ($tradeIsAskedAgain) {
      removeAuthenticationRecord($signInHandle, $signInPath);
      $ExchangeOutcome = 'signed-out'; }
    else if (hash_equals((string)($signInRecord['PreviousHash'] ?? ''), $secretHash) or in_array($secretHash, $spentHashes, TRUE)) {
      removeAuthenticationRecord($signInHandle, $signInPath);
      $ExchangeOutcome = 'ended';
      warningEntry('A spent sign in key for '.(string)($accountRecord['Username'] ?? 'an account').' was presented to be exchanged again, so the sign in was ended. Somebody else may have held a copy of the key.'); }
    else if ((int)($signInRecord['CurrentIssued'] ?? 0) + $authenticationSettings['KeyLifetime'] < time()) {
      removeAuthenticationRecord($signInHandle, $signInPath);
      $ExchangeOutcome = 'signed-out'; }
    else releaseAuthenticationRecord($signInHandle); }
  // / A new key is only ever handed out with exchanged, & is always a key.
  $ExchangeIsJudged = in_array($ExchangeOutcome, array('exchanged', 'signed-out', 'ended'), TRUE) && (($ExchangeOutcome === 'exchanged') === (preg_match('/^[a-f0-9]{96}$/D', $NewSignInKey) === 1));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $signInRecord, $accountRecord, $spentHashes, $signInId, $secretHash, $signInPath, $newSecret, $accountName, $tradeSalt, $retrySecret, $signInHandle, $signInWasRead, $signInIsLive, $nonceIsUsable, $tradeIsAskedAgain, $signInKey, $tradeNonce);
  return array($ExchangeOutcome, $NewSignInKey, $ExchangeIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make the secret of the key a trade with a number hands out, from v5.1.5.
// / Accepts the secret the trade spends, the number the page sent with it & the random bytes the sign in keeps for it, as hexadecimal.
// / Returns the new secret, 64 hexadecimal digits, or an empty string where any of the three is not what a trade sends & keeps.
// / It is an HMAC-SHA256 of the spent secret & the number, keyed with the random bytes, so the same trade asked again works out the same
// / secret, & nobody works it out without both the spent secret & the number, which the sign in never keeps.
function tradeSecret($spentSecret, $tradeNonce, $tradeSalt) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TradeSecret = '';
  if (preg_match('/^[a-f0-9]{64}$/D', (string)$spentSecret) === 1 && preg_match('/^[a-f0-9]{32}$/D', (string)$tradeNonce) === 1 && preg_match('/^[a-f0-9]{64}$/D', (string)$tradeSalt) === 1) $TradeSecret = hash_hmac('sha256', $spentSecret.$tradeNonce, $tradeSalt);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TradeSecret is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $spentSecret, $tradeNonce, $tradeSalt);
  return $TradeSecret; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to sign a page out, which ends its sign in.
// / Accepts the key. Returns TRUE when the sign in it named is over, whether or not it had been already.
// / Only a key that signs a request in can end a sign in, so a spent copy cannot sign anybody out.
function signOutKey($signInKey) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SignInWasEnded = FALSE;
  $accountRecord = $signInRecord = array();
  $keyIsValid = $signInWasRead = FALSE;
  $accountName = $signInId = $signInPath = '';
  $signInHandle = NULL;
  list ($keyIsValid, $accountRecord, $accountName, $signInId) = presentSignInKey($signInKey);
  if (!$keyIsValid) $SignInWasEnded = TRUE;
  else {
    $signInPath = authenticationRecordPath('SignIns', $signInId);
    list ($signInHandle, $signInWasRead, $signInRecord) = lockAuthenticationRecord($signInPath, FALSE);
    $SignInWasEnded = removeAuthenticationRecord($signInHandle, $signInPath);
    logEntry('The account '.(string)($accountRecord['Username'] ?? '').' signed out.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountRecord, $signInRecord, $keyIsValid, $signInWasRead, $accountName, $signInId, $signInPath, $signInHandle, $signInKey);
  return $SignInWasEnded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to wrap the keys a sign in keeps for the key that asks for a pass, for the pass's own secret, from v5.1.7.
// / Accepts what the sign in keeps for that key, the key's secret, the pass's secret & the sign in's identifier. Returns what the pass
// / keeps, or an empty string where the sign in keeps nothing or its keys did not open.
// / The keys are opened with the key that asks & wrapped again for the pass, as exchangeKeyRing() wraps them for a new key, so an upload
// / the pass signs in can be sealed at the user level once that key is spent. The sign in keeps only a hash of the pass's secret, so the
// / keys a pass carries open only for the page that holds it. Keys that do not open are a warning, & the pass is given without them.
function passKeyRing($ringText, $keySecret, $passSecret, $signInId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PassRingText = '';
  $ringWasOpened = FALSE;
  $userKeys = array();
  $keyId = $userKey = '';
  if ((string)$ringText !== '' && accountKeysAreUsable()) list ($ringWasOpened, $userKeys) = openKeyRing((string)$ringText, $keySecret, $signInId);
  if ($ringWasOpened) $PassRingText = wrapKeyRing($userKeys, $passSecret, $signInId);
  if ((string)$ringText !== '' && $PassRingText === '') warningEntry('The encryption keys a sign in kept could not be wrapped for a pass it gave, so an upload the pass signs in cannot be sealed at the user level, & its page must sign in again.');
  foreach ($userKeys as $keyId => $userKey) shredEncryptionBytes($userKeys[$keyId]);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $PassRingText is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $ringWasOpened, $userKeys, $keyId, $userKey, $ringText, $keySecret, $passSecret, $signInId);
  return $PassRingText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a signed in page a pass for one upload, from v5.1.5.
// / Accepts the page's key. Returns what happened & the pass, in that order.
// / An upload is judged once the whole of it has arrived, & its page goes on trading its key while it is sent, so until v5.1.5 a
// / long upload was judged by a key spent before it arrived, & was kept as a visitor's or refused. A page takes a pass just before it
// / sends an upload, & the pass signs that upload in however long it takes, as spendUploadPass() judges it.
// / A pass is the sign in's identifier & a secret of its own, 96 hexadecimal digits as a key is. The sign in keeps only a hash of the
// / secret & when the pass was given, & its newest 16, so a copy of the folder holds no pass that works.
// / What happened is pass, or signed-out where the key signs nothing in, or is no longer the sign in's once its lock is held.
// / From v5.1.7 a pass also keeps the encryption keys the sign in keeps for the key that asks, wrapped for the pass's secret by
// / passKeyRing(), so an upload it signs in can be sealed at the user level. A sign in that keeps none gives a pass that keeps none.
function issueUploadPass($signInKey) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PassOutcome = 'signed-out';
  $UploadPass = '';
  $accountRecord = $signInRecord = $keptPasses = array();
  $keyIsValid = $signInWasRead = $keyIsKept = FALSE;
  $accountName = $signInId = $signInPath = $secretHash = $passSecret = $ringText = $passRing = '';
  $signInHandle = NULL;
  list ($keyIsValid, $accountRecord, $accountName, $signInId) = presentSignInKey($signInKey);
  if ($keyIsValid) {
    $secretHash = hash('sha256', substr($signInKey, 32));
    $signInPath = authenticationRecordPath('SignIns', $signInId);
    list ($signInHandle, $signInWasRead, $signInRecord) = lockAuthenticationRecord($signInPath, FALSE); }
  $keyIsKept = ($signInWasRead && (hash_equals((string)($signInRecord['CurrentHash'] ?? ''), $secretHash) or ((string)($signInRecord['PreviousHash'] ?? '') !== '' && hash_equals((string)$signInRecord['PreviousHash'], $secretHash))));
  if (!$keyIsKept) releaseAuthenticationRecord($signInHandle);
  else {
    $passSecret = bin2hex(random_bytes(32));
    $ringText = hash_equals((string)($signInRecord['CurrentHash'] ?? ''), $secretHash) ? (string)($signInRecord['KeyRing'] ?? '') : (string)($signInRecord['PreviousKeyRing'] ?? '');
    $passRing = passKeyRing($ringText, substr($signInKey, 32), $passSecret, $signInId);
    $keptPasses = (isset($signInRecord['Passes']) && is_array($signInRecord['Passes'])) ? array_values($signInRecord['Passes']) : array();
    $keptPasses[] = array('Hash' => hash('sha256', $passSecret), 'Given' => floor(microtime(TRUE) * 1000) / 1000) + (($passRing !== '') ? array('KeyRing' => $passRing) : array());
    $signInRecord['Passes'] = array_slice($keptPasses, -16);
    if (saveAuthenticationRecord($signInHandle, $signInRecord)) list ($PassOutcome, $UploadPass) = array('pass', $signInId.$passSecret); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountRecord, $signInRecord, $keptPasses, $keyIsValid, $signInWasRead, $keyIsKept, $accountName, $signInId, $signInPath, $secretHash, $passSecret, $ringText, $passRing, $signInHandle, $signInKey);
  return array($PassOutcome, $UploadPass); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a request carries an upload, from v5.1.5.
// / Accepts nothing. Returns TRUE where PHP was sent a file field with the request, whether or not the file was kept.
function requestCarriesUpload() {
  // / Set variables.
  $RequestCarriesUpload = FALSE;
  $RequestCarriesUpload = (isset($_FILES) && is_array($_FILES) && count($_FILES) > 0);
  return $RequestCarriesUpload; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to judge the pass an upload presents, & spend it, from v5.1.5.
// / Accepts the pass. Returns whether it signs the upload in, the account, its record name & the sign in's identifier, in that order.
// / A pass signs in only a request that carries an upload, where its sign in is live, the pass is one the sign in gave & has not spent,
// / & the request began no earlier than the pass was given & no later than PassWindow seconds after. The window covers the pass reaching
// / the page & the upload's first line reaching the server, & none of the time the upload takes. When a request began is
// / REQUEST_TIME_FLOAT, which PHP's Apache module takes from the moment Apache read the request's first line, before its body. Where PHP
// / is run another way that takes it later, a long upload's pass is late, & the upload is refused rather than signed in.
// / A pass is spent as it is judged, under the sign in's lock, whether it signs the upload in or not, so it signs in one upload at most,
// / & a copy of an upload sent again signs nothing in. A request held open from before a pass was given cannot take it up.
// / From v5.1.7 the keys a pass keeps, as issueUploadPass() wrapped them, are left in $UploadPassRing for this request alone,
// / where the pass signs its upload in, so signedInUserKeys() can open them with the pass. They leave the sign in's record with it.
function spendUploadPass($uploadPass) {
  // / Set variables.
  global $EnableMemoryProtection, $UploadPassRing;
  $PassIsValid = FALSE;
  $AccountRecord = array();
  $AccountName = $SignInId = '';
  $authenticationSettings = $signInRecord = $keptPasses = $keptPass = array();
  $signInPath = $passHash = $passRing = '';
  $signInHandle = NULL;
  $signInWasRead = $passWasSpent = $signInIsLive = FALSE;
  $requestBegan = $passGiven = 0.0;
  $passIndex = 0;
  $authenticationSettings = authenticationSettings();
  if (preg_match('/^[a-f0-9]{96}$/D', (string)$uploadPass) === 1 && requestCarriesUpload()) {
    $SignInId = substr($uploadPass, 0, 32);
    $passHash = hash('sha256', substr($uploadPass, 32));
    $requestBegan = floor((float)($_SERVER['REQUEST_TIME_FLOAT'] ?? 0) * 1000) / 1000;
    $signInPath = authenticationRecordPath('SignIns', $SignInId);
    list ($signInHandle, $signInWasRead, $signInRecord) = lockAuthenticationRecord($signInPath, FALSE); }
  $keptPasses = ($signInWasRead && isset($signInRecord['Passes']) && is_array($signInRecord['Passes'])) ? array_values($signInRecord['Passes']) : array();
  foreach ($keptPasses as $passIndex => $keptPass) if (!$passWasSpent && is_array($keptPass) && hash_equals((string)($keptPass['Hash'] ?? ''), $passHash)) {
    $passGiven = (float)($keptPass['Given'] ?? 0);
    $passRing = (string)($keptPass['KeyRing'] ?? '');
    unset($keptPasses[$passIndex]);
    $signInRecord['Passes'] = array_values($keptPasses);
    $passWasSpent = saveAuthenticationRecord($signInHandle, $signInRecord); }
  if (!$passWasSpent) releaseAuthenticationRecord($signInHandle);
  else list ($signInIsLive, $AccountRecord, $AccountName) = signInIsLive($signInRecord, $SignInId);
  $PassIsValid = ($signInIsLive && $requestBegan >= $passGiven && $requestBegan <= $passGiven + $authenticationSettings['PassWindow']);
  $UploadPassRing = $PassIsValid ? $passRing : '';
  if (!$PassIsValid) list ($AccountRecord, $AccountName, $SignInId) = array(array(), '', '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $signInRecord, $keptPasses, $keptPass, $signInPath, $passHash, $passRing, $signInHandle, $signInWasRead, $passWasSpent, $signInIsLive, $requestBegan, $passGiven, $passIndex, $uploadPass);
  return array($PassIsValid, $AccountRecord, $AccountName, $SignInId); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to list how long a signed in user may choose to keep their files, from v4.2.3.
// / Accepts nothing. Returns the lifetimes in seconds, 0 first, which keeps them until the user deletes them.
// / The choices are fixed, so a page can name each in its own language, & 0 is every account's until its user chooses another.
// / An application offers fewer by naming them in $EngineFileLifetimes in its contract, from v5.0.0.
// / A lifetime the Engine does not offer is never offered, & 0 always is, so a contract cannot take a user's choice of keeping away.
// / A file is removed once it has gone unchanged for longer than its account's lifetime. See expireAccountFiles().
function accountFileLifetimes() {
  // / Set variables.
  global $EngineFileLifetimes, $EnableMemoryProtection;
  $FileLifetimes = array();
  $engineLifetimes = array(0, 3600, 86400, 604800, 2592000);
  $FileLifetimes = $engineLifetimes;
  if (isset($EngineFileLifetimes) && is_array($EngineFileLifetimes)) $FileLifetimes = array_values(array_unique(array_merge(array(0), array_intersect($engineLifetimes, $EngineFileLifetimes))));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $engineLifetimes);
  return $FileLifetimes; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep a signed in user's choice of how long their files are kept, from v4.2.3.
// / Accepts the key of the page asking & the lifetime in seconds, one accountFileLifetimes() offers. Returns what happened, as one of the outcomes the page names.
// / lifetime-saved means the account holds the choice, signed-out that the key signs nobody in, & unavailable that the account could not be written.
// / The key is presented & not spent, as every request a page sends presents it, & the account is changed under its lock.
function setAccountFileLifetime($signInKey, $fileLifetime) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LifetimeOutcome = 'signed-out';
  $accountRecord = $lockedRecord = array();
  $keyIsValid = $recordWasRead = FALSE;
  $accountName = $signInId = $accountPath = '';
  $accountHandle = NULL;
  list ($keyIsValid, $accountRecord, $accountName, $signInId) = presentSignInKey($signInKey);
  if ($keyIsValid) {
    $LifetimeOutcome = 'unavailable';
    $accountPath = authenticationRecordPath('Users', $accountName);
    list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord($accountPath, FALSE);
    if (!$recordWasRead) releaseAuthenticationRecord($accountHandle);
    else {
      $lockedRecord['FileLifetime'] = (int)$fileLifetime;
      if (saveAuthenticationRecord($accountHandle, $lockedRecord)) {
        $LifetimeOutcome = 'lifetime-saved';
        logEntry('The account '.(string)($accountRecord['Username'] ?? '').' keeps its files '.(((int)$fileLifetime > 0) ? 'for '.(int)$fileLifetime.' second(s)' : 'until they are deleted').'.'); } }
    if ($LifetimeOutcome === 'unavailable') warningEntry('How long '.(string)($accountRecord['Username'] ?? '').' keeps their files could not be saved, because their account could not be written.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountRecord, $lockedRecord, $keyIsValid, $recordWasRead, $accountName, $signInId, $accountPath, $accountHandle, $signInKey, $fileLifetime);
  return $LifetimeOutcome; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep the interface, the language & the color a signed in user chose for their pages, from v5.1.7.
// / Accepts the key of the page asking, & the interface, the language & the color, each a choice appearanceChoiceIsUsable() takes, or an
// / empty string to keep what the account keeps now. Returns what happened, as one of the outcomes the page names.
// / appearance-saved means the account keeps the choices, appearance-invalid that none was given, signed-out that the key signs
// / nobody in, & unavailable that the account could not be written. Nothing is written where none was given.
// / The key is presented & not spent, as every request a page sends presents it, & the account is changed under its lock, so two
// / choices a page sends at once are both kept. Whether a choice is offered is the Page Core's to judge as it draws a page, so one
// / an administrator stops offering is passed over until it is offered again, & is kept meanwhile.
function setAccountAppearance($signInKey, $chosenInterface, $chosenLanguage, $chosenColor) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AppearanceOutcome = 'signed-out';
  $accountRecord = $lockedRecord = $keptAppearance = $choicesKept = array();
  $keyIsValid = $recordWasRead = FALSE;
  $accountName = $signInId = $accountPath = $choiceName = $choiceValue = '';
  $accountHandle = NULL;
  if (!appearanceChoiceIsUsable($chosenInterface) && !appearanceChoiceIsUsable($chosenLanguage) && !appearanceChoiceIsUsable($chosenColor)) $AppearanceOutcome = 'appearance-invalid';
  else list ($keyIsValid, $accountRecord, $accountName, $signInId) = presentSignInKey($signInKey);
  if ($keyIsValid) {
    $AppearanceOutcome = 'unavailable';
    $accountPath = authenticationRecordPath('Users', $accountName);
    list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord($accountPath, FALSE);
    if (!$recordWasRead) releaseAuthenticationRecord($accountHandle);
    else {
      $keptAppearance = accountAppearance($lockedRecord);
      foreach (array('Interface' => $chosenInterface, 'Language' => $chosenLanguage, 'Color' => $chosenColor) as $choiceName => $choiceValue) if (appearanceChoiceIsUsable($choiceValue)) {
        $keptAppearance[$choiceName] = (string)$choiceValue;
        $choicesKept[] = 'the '.strtolower($choiceName).' '.$choiceValue; }
      $lockedRecord['Appearance'] = $keptAppearance;
      if (saveAuthenticationRecord($accountHandle, $lockedRecord)) {
        $AppearanceOutcome = 'appearance-saved';
        logEntry('The account '.(string)($accountRecord['Username'] ?? '').' keeps '.implode(', ', $choicesKept).' for its pages.'); } }
    if ($AppearanceOutcome === 'unavailable') warningEntry('The appearance '.(string)($accountRecord['Username'] ?? '').' chose could not be saved, because their account could not be written.'); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountRecord, $lockedRecord, $keptAppearance, $choicesKept, $keyIsValid, $recordWasRead, $accountName, $signInId, $accountPath, $accountHandle, $choiceName, $choiceValue, $signInKey, $chosenInterface, $chosenLanguage, $chosenColor);
  return $AppearanceOutcome; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to tell the owner of an account it was changed, from v5.0.0.
// / Accepts the account, as it holds the address the notice goes to, & the sentence that says what was changed. Returns TRUE when it was handed to the mail system.
// / A notice is how an owner learns of a change somebody else made with their password, so a notice that could not be sent is a warning.
function sendAccountNotice($accountRecord, $noticeChange) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NoticeWasSent = FALSE;
  $authenticationSettings = array();
  $sendReason = $accountUsername = '';
  $authenticationSettings = authenticationSettings();
  $accountUsername = (string)($accountRecord['Username'] ?? '');
  if (!emailCoreIsLoaded()) warningEntry('The notice email for '.$accountUsername.' was not sent, because the Email Core is not loaded. Its owner was not told their account was changed.');
  else list ($NoticeWasSent, $sendReason) = sendEngineEmail((string)($accountRecord['Email'] ?? ''), 'notice', array('APPLICATION' => $authenticationSettings['Title'], 'USERNAME' => $accountUsername, 'CHANGE' => (string)$noticeChange, 'ADDRESS' => $authenticationSettings['Address']));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $sendReason, $accountUsername, $accountRecord, $noticeChange);
  return $NoticeWasSent; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a signed in user's account a new password, with the password it has now, from v5.0.0.
// / Accepts the key of the page asking, the password the account has now & the new one. Returns what happened, as one of the outcomes the page names.
// / password-changed means the account holds the new password. Its generation moves on, so every sign in it had is over, this one included,
// / & the user signs in again with the new password, by the one way anybody signs in. A notice goes to the account's address.
// / The password it has now is checked as signing in checks it, & a wrong one is counted against the account & the request's address alike,
// / so a page left signed in cannot be used to guess the password it was signed in with.
// / From v5.1.0 the account's encryption keys are wrapped under the new password first, as rewrapAccountKeys() says, & the
// / password is not changed where they cannot be, which is a warning, because a key left wrapped under neither would be lost.
// / From v5.1.5 each change is counted as it is made, by claimAttempt(), & taken back where the password was not wrong.
// / Returns a sanity check, because it is longer than 35 lines.
function changeAccountPassword($signInKey, $currentPassword, $newPassword) {
  // / Set variables.
  global $EnableMemoryProtection;
  $PasswordOutcome = 'signed-out';
  $PasswordIsJudged = FALSE;
  $authenticationSettings = $accountRecord = $lockedRecord = $keyRecord = $rewrappedRecord = array();
  $keyIsValid = $accountAllowed = $addressAllowed = $passwordIsCorrect = $recordWasRead = $noticeWasSent = $keysWereRead = $keysAreReady = $rewrapIsJudged = FALSE;
  $accountName = $signInId = $accountPath = $passwordHash = $passwordScheme = $accountUsername = '';
  $accountHandle = NULL;
  $accountFailures = $addressFailures = $accountClaim = $addressClaim = 0;
  $authenticationSettings = authenticationSettings();
  list ($keyIsValid, $accountRecord, $accountName, $signInId) = presentSignInKey($signInKey);
  $accountUsername = (string)($accountRecord['Username'] ?? '');
  if ($keyIsValid) {
    list ($accountAllowed, $accountFailures, $accountClaim) = claimAttempt('signin', $accountName);
    if ($accountAllowed) list ($addressAllowed, $addressFailures, $addressClaim) = claimAttempt('signin', requestAddress());
    if (!$accountAllowed or !$addressAllowed) $PasswordOutcome = 'too-many';
    else if (mb_strlen((string)$newPassword, 'UTF-8') < $authenticationSettings['MinimumPasswordLength']) $PasswordOutcome = 'password-short';
    else {
      $passwordIsCorrect = verifyAccountPassword($currentPassword, (string)($accountRecord['PasswordHash'] ?? ''), (string)($accountRecord['PasswordScheme'] ?? ''));
      if (!$passwordIsCorrect) {
        $PasswordOutcome = 'credentials-wrong';
        logEntry('An incorrect password was entered for '.$accountUsername.' to change its password.'); }
      else {
        $PasswordOutcome = 'unavailable';
        list ($passwordHash, $passwordScheme) = hashAccountPassword($newPassword);
        $accountPath = authenticationRecordPath('Users', $accountName);
        list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord($accountPath, FALSE);
        // / The account's encryption keys are wrapped under the new password before the account takes it, from v5.1.0, & keep
        // / their wraps under the one it has now until a sign in sees the change through, so a change cut short at any moment loses none.
        if ($recordWasRead && $passwordHash !== '') list ($keysWereRead, $keyRecord) = readAccountKeys($accountName);
        if ($keysWereRead && count($keyRecord['Keys']) === 0) $keysAreReady = TRUE;
        else if ($keysWereRead) list ($rewrappedRecord, $rewrapIsJudged) = rewrapAccountKeys($keyRecord, $currentPassword, $newPassword);
        if ($rewrapIsJudged) $keysAreReady = writeAccountKeys($accountName, $rewrappedRecord);
        if ($recordWasRead && $passwordHash !== '' && $keysAreReady) {
          $lockedRecord['PasswordHash'] = $passwordHash;
          $lockedRecord['PasswordScheme'] = $passwordScheme;
          $lockedRecord['Generation'] = (int)($lockedRecord['Generation'] ?? 1) + 1;
          if (saveAuthenticationRecord($accountHandle, $lockedRecord)) $PasswordOutcome = 'password-changed'; }
        else releaseAuthenticationRecord($accountHandle);
        if ($recordWasRead && $passwordHash !== '' && !$keysAreReady) warningEntry('The password of '.$accountUsername.' was not changed, because their encryption keys could not be wrapped under the new one.');
        else if ($PasswordOutcome !== 'password-changed') warningEntry('The password of '.$accountUsername.' could not be changed, because their account could not be written.');
        else {
          forgetFailedAttempts('signin', $accountName);
          logEntry('The account '.$accountUsername.' changed its own password, & every sign in made before it was ended.');
          $noticeWasSent = sendAccountNotice($lockedRecord, 'The password of your account was changed, & every sign in made with the old one was ended.'); } } }
    if ($PasswordOutcome !== 'credentials-wrong') {
      withdrawAttempt('signin', $accountName, $accountClaim);
      withdrawAttempt('signin', requestAddress(), $addressClaim); } }
  // / Every outcome is one the page names, & a key that signs nobody in reaches none of the checks.
  $PasswordIsJudged = in_array($PasswordOutcome, array('signed-out', 'too-many', 'password-short', 'credentials-wrong', 'password-changed', 'unavailable'), TRUE);
  purgeSensitiveMemory($EnableMemoryProtection, $keyRecord, $rewrappedRecord, $keysWereRead, $keysAreReady, $rewrapIsJudged, $accountClaim, $addressClaim);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $accountRecord, $lockedRecord, $keyIsValid, $accountAllowed, $addressAllowed, $passwordIsCorrect, $recordWasRead, $noticeWasSent, $accountName, $signInId, $accountPath, $passwordHash, $passwordScheme, $accountUsername, $accountHandle, $accountFailures, $addressFailures, $signInKey, $currentPassword, $newPassword);
  return array($PasswordOutcome, $PasswordIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to begin changing a signed in user's address, with the password their account has now, from v5.0.0.
// / Accepts the key of the page asking, the password the account has now & the new address. Returns what happened, as one of the outcomes the page names.
// / A code is sent to the new address, & the account keeps the address it has until the code is entered, so an address nobody reads
// / never replaces one somebody does. address-code-sent means it was sent, & address-unsent that it could not be.
// / The password is checked as signing in checks it, & every code sent is counted against the request's address, as sending a
// / confirmation again is, so no page can send codes to addresses without end. A code may be used for --Recovery Code Lifetime--.
// / From v5.1.5 the password check & the code are each counted as the request is made, by claimAttempt(). What the password
// / check counted is taken back where the password was not wrong, & what the code counted where no code was asked for.
// / Returns a sanity check, because it is longer than 35 lines.
function requestAddressChange($signInKey, $currentPassword, $newAddress) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AddressOutcome = 'signed-out';
  $AddressIsJudged = FALSE;
  $authenticationSettings = $accountRecord = array();
  $keyIsValid = $accountAllowed = $addressAllowed = $sendAllowed = $passwordIsCorrect = $codeWasKept = $codeWasSent = FALSE;
  $accountName = $signInId = $accountCode = $accountUsername = '';
  $accountFailures = $addressFailures = $sendFailures = $accountClaim = $addressClaim = $sendClaim = 0;
  $authenticationSettings = authenticationSettings();
  list ($keyIsValid, $accountRecord, $accountName, $signInId) = presentSignInKey($signInKey);
  $accountUsername = (string)($accountRecord['Username'] ?? '');
  if ($keyIsValid) {
    list ($accountAllowed, $accountFailures, $accountClaim) = claimAttempt('signin', $accountName);
    if ($accountAllowed) list ($addressAllowed, $addressFailures, $addressClaim) = claimAttempt('signin', requestAddress());
    if ($addressAllowed) list ($sendAllowed, $sendFailures, $sendClaim) = claimAttempt('resend', requestAddress());
    if (!$accountAllowed or !$addressAllowed or !$sendAllowed) $AddressOutcome = 'too-many';
    else if (!accountAddressIsUsable($newAddress)) $AddressOutcome = 'email-invalid';
    else {
      $passwordIsCorrect = verifyAccountPassword($currentPassword, (string)($accountRecord['PasswordHash'] ?? ''), (string)($accountRecord['PasswordScheme'] ?? ''));
      if (!$passwordIsCorrect) {
        $AddressOutcome = 'credentials-wrong';
        logEntry('An incorrect password was entered for '.$accountUsername.' to change its address.'); }
      else {
        list ($codeWasKept, $accountCode) = keepAccountCode($accountName, 'address', $authenticationSettings['RecoveryLifetime'], (string)$newAddress);
        if (!$codeWasKept) {
          $AddressOutcome = 'unavailable';
          warningEntry('A code to change the address of '.$accountUsername.' could not be kept, because the accounts folder could not be written.'); }
        else {
          $codeWasSent = sendAccountCode(array_merge($accountRecord, array('Email' => (string)$newAddress)), 'address', $accountCode, $authenticationSettings['RecoveryLifetime']);
          $AddressOutcome = $codeWasSent ? 'address-code-sent' : 'address-unsent';
          logEntry('The account '.$accountUsername.' asked to change its address. Outcome: '.$AddressOutcome.'.'); } } }
    if ($AddressOutcome !== 'credentials-wrong') {
      withdrawAttempt('signin', $accountName, $accountClaim);
      withdrawAttempt('signin', requestAddress(), $addressClaim); }
    if (!$passwordIsCorrect) withdrawAttempt('resend', requestAddress(), $sendClaim); }
  // / Every outcome is one the page names.
  $AddressIsJudged = in_array($AddressOutcome, array('signed-out', 'too-many', 'email-invalid', 'credentials-wrong', 'address-code-sent', 'address-unsent', 'unavailable'), TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $accountRecord, $keyIsValid, $accountAllowed, $addressAllowed, $sendAllowed, $passwordIsCorrect, $codeWasKept, $codeWasSent, $accountName, $signInId, $accountCode, $accountUsername, $accountFailures, $addressFailures, $sendFailures, $accountClaim, $addressClaim, $sendClaim, $signInKey, $currentPassword, $newAddress);
  return array($AddressOutcome, $AddressIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to finish changing a signed in user's address with the code sent to the new one, from v5.0.0.
// / Accepts the key of the page asking & the code. Returns what happened, as one of the outcomes the page names.
// / address-changed means the account holds the new address, & a notice went to the old one, so an owner whose password somebody
// / else used learns of it where they still read their email. Every wrong code is counted against the request's address.
// / From v5.1.5 each try is counted as it is made, by claimAttempt(), & taken back where the code was not wrong.
// / Returns a sanity check, because it is longer than 35 lines.
function confirmAddressChange($signInKey, $accountCode) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConfirmOutcome = 'signed-out';
  $ConfirmIsJudged = FALSE;
  $accountRecord = $lockedRecord = array();
  $keyIsValid = $attemptIsAllowed = $codeIsCorrect = $recordWasRead = $noticeWasSent = FALSE;
  $accountName = $signInId = $codeFinding = $newAddress = $oldAddress = $accountPath = $accountUsername = '';
  $accountHandle = NULL;
  $failuresCounted = $claimTime = 0;
  list ($keyIsValid, $accountRecord, $accountName, $signInId) = presentSignInKey($signInKey);
  $accountUsername = (string)($accountRecord['Username'] ?? '');
  if ($keyIsValid) {
    list ($attemptIsAllowed, $failuresCounted, $claimTime) = claimAttempt('code', requestAddress());
    if (!$attemptIsAllowed) $ConfirmOutcome = 'too-many';
    else {
      $ConfirmOutcome = 'code-wrong';
      list ($codeIsCorrect, $codeFinding, $newAddress) = spendAccountCode($accountName, 'address', $accountCode);
      if ($codeIsCorrect && accountAddressIsUsable($newAddress)) {
        $ConfirmOutcome = 'unavailable';
        $accountPath = authenticationRecordPath('Users', $accountName);
        list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord($accountPath, FALSE);
        if (!$recordWasRead) releaseAuthenticationRecord($accountHandle);
        else {
          $oldAddress = (string)($lockedRecord['Email'] ?? '');
          $lockedRecord['Email'] = $newAddress;
          if (saveAuthenticationRecord($accountHandle, $lockedRecord)) $ConfirmOutcome = 'address-changed'; }
        if ($ConfirmOutcome !== 'address-changed') warningEntry('The address of '.$accountUsername.' could not be changed, because their account could not be written.');
        else {
          logEntry('The account '.$accountUsername.' changed its own address.');
          $noticeWasSent = sendAccountNotice(array_merge($lockedRecord, array('Email' => $oldAddress)), 'The address of your account was changed, so emails for it no longer come to this address.'); } }
      else if ($codeFinding === 'expired') $ConfirmOutcome = 'code-expired';
      if ($ConfirmOutcome !== 'code-wrong' && $ConfirmOutcome !== 'code-expired') withdrawAttempt('code', requestAddress(), $claimTime); } }
  // / Every outcome is one the page names.
  $ConfirmIsJudged = in_array($ConfirmOutcome, array('signed-out', 'too-many', 'code-wrong', 'code-expired', 'address-changed', 'unavailable'), TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $accountRecord, $lockedRecord, $keyIsValid, $attemptIsAllowed, $codeIsCorrect, $recordWasRead, $noticeWasSent, $accountName, $signInId, $codeFinding, $newAddress, $oldAddress, $accountPath, $accountUsername, $accountHandle, $failuresCounted, $claimTime, $signInKey, $accountCode);
  return array($ConfirmOutcome, $ConfirmIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the folder a signed in user's files are kept in, & to make it the first time it is needed.
// / Accepts the account. Returns whether the folder is there & its path with a separator at its end, in that order.
// / The folder is named for the account's own random identifier, never for its username, so a path names nobody.
function accountFolderPath($accountRecord) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FolderIsReady = FALSE;
  $FolderPath = '';
  $authenticationSettings = array();
  $folderName = '';
  $authenticationSettings = authenticationSettings();
  $folderName = (string)($accountRecord['Folder'] ?? '');
  if ($authenticationSettings['UserLoc'] !== '' && preg_match('/^[a-f0-9]{18}$/', $folderName) === 1 && is_dir($authenticationSettings['UserLoc']) && !is_link($authenticationSettings['UserLoc'])) {
    $FolderPath = $authenticationSettings['UserLoc'].DIRECTORY_SEPARATOR.$folderName;
    if (!file_exists($FolderPath) && !is_link($FolderPath)) @mkdir($FolderPath, 0700);
    clearstatcache(TRUE, $FolderPath);
    $FolderIsReady = (is_dir($FolderPath) && !is_link($FolderPath) && is_writable($FolderPath));
    $FolderPath .= DIRECTORY_SEPARATOR; }
  if (!$FolderIsReady) $FolderPath = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $folderName, $accountRecord);
  return array($FolderIsReady, $FolderPath); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what an administrator's page may show of one account, from v5.1.7.
// / Accepts the account's record & its record name. Returns Username, Role, State, Address, LastSignIn, Keys, Locked, Recovery, KeysRead
// / & You, keyed by those names.
// / State is disabled, unconfirmed or active, as --account --list says, & LastSignIn when it last signed in, 0 for never. Keys is how
// / many encryption keys it has, Locked how many a password it did not choose left locked, Recovery whether a recovery key could unlock
// / them & KeysRead whether its record of keys could be read, as readAccountKeys() says. You is whether it is the signed in account.
// / A password's hash, a sign in, a key, a wrap & a seal are never handed back, & neither is anything a key opens.
function describeAccountForAdministrator($accountRecord, $accountName) {
  // / Set variables.
  global $SignedInAccount, $EnableMemoryProtection;
  $AccountEntry = array();
  $keyRecord = $keyIds = $lockedIds = array();
  $keysWereRead = FALSE;
  list ($keysWereRead, $keyRecord) = readAccountKeys((string)$accountName);
  list ($keyIds, $lockedIds) = accountKeyIds($keyRecord);
  $AccountEntry = array('Username' => (string)($accountRecord['Username'] ?? ''), 'Role' => (((string)($accountRecord['Role'] ?? '') === 'admin') ? 'admin' : 'user'),
    'State' => (!empty($accountRecord['Disabled']) ? 'disabled' : (!empty($accountRecord['Confirmed']) ? 'active' : 'unconfirmed')), 'Address' => (string)($accountRecord['Email'] ?? ''),
    'LastSignIn' => max(0, (int)($accountRecord['LastSignIn'] ?? 0)), 'Keys' => count($keyIds), 'Locked' => count($lockedIds),
    'Recovery' => ($keysWereRead && (string)($keyRecord['Recovery'] ?? '') !== ''), 'KeysRead' => $keysWereRead,
    'You' => (is_array($SignedInAccount) && (string)($SignedInAccount['Name'] ?? '') !== '' && (string)$SignedInAccount['Name'] === (string)$accountName));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AccountEntry is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $keyRecord, $keyIds, $lockedIds, $keysWereRead, $accountRecord, $accountName);
  return $AccountEntry; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what the signed in administrator's page may show of every account, from v5.1.7.
// / Accepts nothing. Returns whether every account was read, each as describeAccountForAdministrator() says, in the order of their
// / usernames, how many accounts there are & a sanity check, in that order.
// / Only a request whose signed in account is an administrator's is answered, as adoptAuthenticationIdentity() read it from the account's
// / record for this request. Any other is a warning & is handed nothing, because only a fault in the application could ask.
// / The records are listed by the Authentication Manager's listAuthenticationRecords(), which is loaded where it is not, as the Storage Core
// / loads it to measure a folder, & a manager that cannot be loaded is a warning. At most 1000 accounts are described, so a page never
// / grows without limit, & how many there are says where there are more. A record that cannot be read is left out, & is a warning.
// / Returns a sanity check, because it is longer than 35 lines. Nothing is handed back to a request that is not an administrator's, &
// / every account handed back has a username.
function describeAccountsForAdministrator() {
  // / Set variables.
  global $SignedInAccount, $EnableMemoryProtection;
  $AccountsWereRead = $ListIsJudged = FALSE;
  $AccountEntries = array();
  $AccountsCounted = 0;
  $recordPaths = $accountRecord = $sortedEntries = $accountEntry = array();
  $recordName = $recordPath = $managerVersion = $sortName = '';
  $isAdministrator = $managerIsLoaded = $accountWasRead = $entriesAreNamed = FALSE;
  $isAdministrator = (is_array($SignedInAccount) && (string)($SignedInAccount['Role'] ?? '') === 'admin' && (string)($SignedInAccount['Name'] ?? '') !== '');
  if (!$isAdministrator) warningEntry('Every account was asked for by a request whose signed in account is not an administrator\'s, so it was handed none.');
  else {
    if (!function_exists('listAuthenticationRecords') && function_exists('loadEngineManager')) list ($managerIsLoaded, $managerVersion) = loadEngineManager('authenticationManager.php');
    if (!function_exists('listAuthenticationRecords')) warningEntry('An administrator\'s page asked for every account, & the Authentication Manager, which lists them, is unavailable, so none were shown.');
    else {
      $recordPaths = listAuthenticationRecords('Users');
      $AccountsCounted = count($recordPaths);
      $AccountsWereRead = TRUE;
      foreach (array_slice($recordPaths, 0, 1000, TRUE) as $recordName => $recordPath) {
        list ($accountWasRead, $accountRecord) = readAuthenticationRecord($recordPath);
        // / A record removed since it was listed is an account removed meanwhile, & says nothing.
        clearstatcache(TRUE, $recordPath);
        if (!$accountWasRead && !file_exists($recordPath) && !is_link($recordPath)) $AccountsCounted--;
        else if (!$accountWasRead) {
          $AccountsWereRead = FALSE;
          warningEntry('The account recorded at '.$recordPath.' could not be read, so an administrator\'s page was not shown it.'); }
        else {
          redeclare($sortName, strtolower((string)($accountRecord['Username'] ?? '')).'|'.(string)$recordName);
          $sortedEntries[$sortName] = describeAccountForAdministrator($accountRecord, (string)$recordName); } }
      ksort($sortedEntries, SORT_STRING);
      $AccountEntries = array_values($sortedEntries); } }
  $entriesAreNamed = TRUE;
  foreach ($AccountEntries as $accountEntry) if (!is_array($accountEntry) or (string)($accountEntry['Username'] ?? '') === '') $entriesAreNamed = FALSE;
  $ListIsJudged = ($entriesAreNamed && ($isAdministrator or count($AccountEntries) === 0) && count($AccountEntries) <= 1000);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AccountsWereRead, $AccountEntries, $AccountsCounted & $ListIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $recordPaths, $accountRecord, $sortedEntries, $accountEntry, $recordName, $recordPath, $managerVersion, $sortName, $isAdministrator, $managerIsLoaded, $accountWasRead, $entriesAreNamed);
  return array($AccountsWereRead, $AccountEntries, $AccountsCounted, $ListIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to confirm, disable or enable an account, or end every sign in it has, on an administrator's page, from v5.1.7.
// / Accepts the key of the page asking, the administrator's password, the account's username & the change, which is confirm, disable,
// / enable or signout. Returns what happened, what the page may show of the account once it is done, as describeAccountForAdministrator()
// / says, & a sanity check, in that order.
// / The page's account must be an administrator's & the password theirs, as checkSignInPassword() says, before anything about the account
// / is read, so a page holding a key alone changes nothing. account-unknown means there is no such account, account-self that it is the
// / administrator's own & account-admin that it is another administrator's. Either of those is changed only at --account, so no page can
// / lock an administrator out. account-unchanged means it was already as asked, & nothing was written.
// / disable, enable & signout end every sign in the account has, because each moves its Generation on, & a disabled account signs nothing
// / in until it is enabled. So enabling an account revives no sign in it had, even one an older Engine left when it disabled it.
// / confirm confirms its address, because the administrator vouches for it. Nothing is sent to the account's address, as --account sends
// / nothing. Each change is a warning naming the account, the administrator & the change, as --account's is.
// / The account is changed under a lock on its record, & whether it is an administrator's is read again under that lock.
// / Returns a sanity check, because it is longer than 35 lines. What happened is one a page names, & an account is handed back exactly
// / where it was changed or was already as asked.
function changeAccountByPage($signInKey, $accountPassword, $accountUsername, $accountChange) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ChangeOutcome = 'unavailable';
  $AccountEntry = array();
  $ChangeIsJudged = FALSE;
  $changeOutcomes = $adminRecord = $accountRecord = $lockedRecord = array();
  $checkOutcome = $adminName = $accountName = $accountPath = '';
  $checkIsJudged = $accountWasFound = $recordWasRead = $recordChanged = FALSE;
  $accountHandle = NULL;
  // / The outcome each change answers once it is made.
  $changeOutcomes = array('confirm' => 'account-confirmed', 'disable' => 'account-disabled', 'enable' => 'account-enabled', 'signout' => 'account-signed-out');
  if (is_string($accountChange) && isset($changeOutcomes[$accountChange])) list ($checkOutcome, $adminRecord, $adminName, $checkIsJudged) = checkSignInPassword($signInKey, $accountPassword, 'administration');
  if (!$checkIsJudged) $ChangeOutcome = 'unavailable';
  else if ($checkOutcome !== '') $ChangeOutcome = $checkOutcome;
  else {
    list ($accountWasFound, $accountRecord, $accountName, $accountPath) = accountByUsername($accountUsername);
    if (!$accountWasFound) $ChangeOutcome = 'account-unknown';
    else if ((string)$accountName === (string)$adminName) $ChangeOutcome = 'account-self';
    else {
      list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord($accountPath, FALSE);
      if (!is_resource($accountHandle)) warningEntry('The account '.(string)($accountRecord['Username'] ?? '').' could not be changed by the administrator '.(string)($adminRecord['Username'] ?? '').', because it could not be opened.');
      else if (!$recordWasRead) {
        releaseAuthenticationRecord($accountHandle);
        $ChangeOutcome = 'account-unknown'; }
      else if ((string)($lockedRecord['Role'] ?? '') === 'admin') {
        releaseAuthenticationRecord($accountHandle);
        $ChangeOutcome = 'account-admin'; }
      else {
        if ($accountChange === 'confirm' && empty($lockedRecord['Confirmed'])) list ($lockedRecord['Confirmed'], $recordChanged) = array(TRUE, TRUE);
        else if ($accountChange === 'disable' && empty($lockedRecord['Disabled'])) list ($lockedRecord['Disabled'], $recordChanged) = array(TRUE, TRUE);
        else if ($accountChange === 'enable' && !empty($lockedRecord['Disabled'])) list ($lockedRecord['Disabled'], $recordChanged) = array(FALSE, TRUE);
        else if ($accountChange === 'signout') $recordChanged = TRUE;
        // / Every sign in made before is ended, as a new password ends them.
        if ($recordChanged && $accountChange !== 'confirm') $lockedRecord['Generation'] = (int)($lockedRecord['Generation'] ?? 1) + 1;
        if (!$recordChanged) {
          releaseAuthenticationRecord($accountHandle);
          $ChangeOutcome = 'account-unchanged'; }
        else if (saveAuthenticationRecord($accountHandle, $lockedRecord)) {
          $ChangeOutcome = $changeOutcomes[$accountChange];
          warningEntry('The account '.(string)($lockedRecord['Username'] ?? '').' was changed by the administrator '.(string)($adminRecord['Username'] ?? '').' on a page: '.$accountChange.'.'); }
        else warningEntry('The account '.(string)($lockedRecord['Username'] ?? '').' could not be changed by the administrator '.(string)($adminRecord['Username'] ?? '').', because it could not be written.');
        if ($ChangeOutcome !== 'unavailable') $AccountEntry = describeAccountForAdministrator($lockedRecord, $accountName); } } }
  $ChangeIsJudged = (in_array($ChangeOutcome, array('account-confirmed', 'account-disabled', 'account-enabled', 'account-signed-out', 'account-unchanged', 'account-unknown', 'account-self',
    'account-admin', 'admin-only', 'signed-out', 'too-many', 'credentials-wrong', 'unavailable'), TRUE)
    && ((count($AccountEntry) > 0) === in_array($ChangeOutcome, array('account-confirmed', 'account-disabled', 'account-enabled', 'account-signed-out', 'account-unchanged'), TRUE)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ChangeOutcome, $AccountEntry & $ChangeIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $changeOutcomes, $adminRecord, $accountRecord, $lockedRecord, $checkOutcome, $adminName, $accountName, $accountPath, $checkIsJudged, $accountWasFound, $recordWasRead, $recordChanged, $accountHandle, $signInKey, $accountPassword, $accountUsername, $accountChange);
  return array($ChangeOutcome, $AccountEntry, $ChangeIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to carry out one of the actions a page asks this core for.
// / Accepts the action. Returns the reply, which names the outcome & carries a key, its life & how often to exchange it where there is one.
// / A field the action needs that cannot be used is answered as the matching failure, without anything being tried.
// / An action that would tell a stranger whether a username exists answers the same either way.
// / lifetime keeps how long a signed in user's files are kept, from v4.2.3, & is answered lifetime-invalid for a lifetime not offered.
// / password, address & address-confirm change a signed in user's own password & address, from v5.0.0. Each takes the page's key,
// / & the first two take the password the account has now, so a page left signed in cannot change either alone.
// / recovery-make & recovery-unlock make a recovery key for a signed in user's encryption keys & unlock their locked keys with one,
// / from v5.1.0. Each takes the page's key & the password, & the reply to recovery-make carries the recovery key, this once.
// / Each answers recovery-forbidden where --Recovery Keys-- forbids them, from v5.1.0, whatever else it was sent.
// / A sanity check a function hands back is consumed here. One that fails names its outcome unavailable, & is a warning.
// / A reply answering agreement-needed or agreement-changed, from v5.1.0, carries the hash of what its user would agree to as
// / Agreement, so a page that was drawn before a document changed sends what it shows now.
// / account-confirm, account-disable, account-enable & account-signout change the account SignInAccount names, from v5.1.7, as
// / changeAccountByPage() says. Each takes the page's key & the administrator's password, & a reply that names the account changed, or
// / already as asked, carries what the page may show of it as Account.
// / appearance keeps the interface, the language & the color a signed in user chose for their pages, from v5.1.7, each sent
// / as SignInInterface, SignInLanguage & SignInColor, & any of them left out, as setAccountAppearance() says. A request that sends
// / none, or one that is not a choice, is answered appearance-invalid, & nothing is kept, so no choice is ever kept in part.
// / exchange takes the number a page sends with its trade as SignInNonce, from v5.1.5, & a trade whose sanity check failed is
// / answered unavailable, which is a warning. pass gives a page a pass for one upload, from v5.1.5, & the reply carries it as Pass.
function answerAuthenticationAction($authenticationAction) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AuthenticationReply = array();
  $authenticationSettings = $agreementDocuments = $changedAccount = array();
  $agreementHash = '';
  $documentsAreWhole = FALSE;
  $actionOutcome = $signInKey = $recoveryText = $typedRecovery = $targetUsername = $tradeNonce = $uploadPass = '';
  $accountUsername = $emailAddress = $accountPassword = $accountCode = $presentedKey = $fileLifetime = $newPassword = '';
  $usernameIsUsable = $addressIsUsable = $passwordIsUsable = $codeIsUsable = $keyIsUsable = $lifetimeIsUsable = $newPasswordIsUsable = $outcomeIsJudged = $changeWasTried = $recoveryIsUsable = $targetIsUsable = $nonceIsUsable = FALSE;
  $exchangeIsJudged = TRUE;
  $chosenInterface = $chosenLanguage = $chosenColor = '';
  $interfaceIsUsable = $languageIsUsable = $colorIsUsable = $interfaceWasSent = $languageWasSent = $colorWasSent = FALSE;
  $keysUnlocked = 0;
  $authenticationSettings = authenticationSettings();
  list ($accountUsername, $usernameIsUsable) = authenticationInput('SignInUsername', 'username');
  list ($emailAddress, $addressIsUsable) = authenticationInput('SignInEmail', 'email');
  list ($accountPassword, $passwordIsUsable) = authenticationInput('SignInPassword', 'password');
  list ($accountCode, $codeIsUsable) = authenticationInput('SignInCode', 'code');
  list ($presentedKey, $keyIsUsable) = authenticationInput('SignInKey', 'key');
  list ($fileLifetime, $lifetimeIsUsable) = authenticationInput('SignInFileLifetime', 'lifetime');
  list ($newPassword, $newPasswordIsUsable) = authenticationInput('SignInNewPassword', 'password');
  list ($typedRecovery, $recoveryIsUsable) = authenticationInput('SignInRecoveryKey', 'recovery');
  list ($targetUsername, $targetIsUsable) = authenticationInput('SignInAccount', 'username');
  list ($chosenInterface, $interfaceIsUsable) = authenticationInput('SignInInterface', 'choice');
  list ($chosenLanguage, $languageIsUsable) = authenticationInput('SignInLanguage', 'choice');
  list ($chosenColor, $colorIsUsable) = authenticationInput('SignInColor', 'choice');
  list ($interfaceWasSent, $languageWasSent, $colorWasSent) = array(authenticationFieldWasSent('SignInInterface'), authenticationFieldWasSent('SignInLanguage'), authenticationFieldWasSent('SignInColor'));
  list ($tradeNonce, $nonceIsUsable) = authenticationInput('SignInNonce', 'nonce');
  if ($authenticationAction === 'signin') list ($actionOutcome, $signInKey) = ($usernameIsUsable && $passwordIsUsable) ? signInAccount($accountUsername, $accountPassword) : array('credentials-wrong', '');
  else if ($authenticationAction === 'exchange') {
    if (!$keyIsUsable) $actionOutcome = 'signed-out';
    else list ($actionOutcome, $signInKey, $exchangeIsJudged) = exchangeSignInKey($presentedKey, ($nonceIsUsable ? $tradeNonce : ''));
    // / A trade whose sanity check failed answered with something no page can use, from v5.1.5.
    if (!$exchangeIsJudged) {
      warningEntry('A trade of a sign in key answered with an outcome no page names, or a key that is not one, so it is answered unavailable.');
      list ($actionOutcome, $signInKey) = array('unavailable', ''); } }
  else if ($authenticationAction === 'pass') list ($actionOutcome, $uploadPass) = $keyIsUsable ? issueUploadPass($presentedKey) : array('signed-out', '');
  else if ($authenticationAction === 'signout') {
    // / A page that signs out is answered signed out whatever its key was, because it is signed out either way.
    if ($keyIsUsable) signOutKey($presentedKey);
    $actionOutcome = 'signed-out'; }
  else if ($authenticationAction === 'register') {
    if (!$usernameIsUsable) $actionOutcome = 'username-invalid';
    else if (!$addressIsUsable) $actionOutcome = 'email-invalid';
    else if (!$passwordIsUsable) $actionOutcome = 'password-short';
    else $actionOutcome = registerAccount($accountUsername, $emailAddress, $accountPassword); }
  else if ($authenticationAction === 'confirm') $actionOutcome = ($usernameIsUsable && $codeIsUsable) ? confirmAccount($accountUsername, $accountCode) : 'code-wrong';
  else if ($authenticationAction === 'resend') $actionOutcome = $usernameIsUsable ? resendAccountCode($accountUsername) : 'resent';
  else if ($authenticationAction === 'recover') $actionOutcome = $usernameIsUsable ? requestAccountRecovery($accountUsername) : 'recovery-sent';
  else if ($authenticationAction === 'reset') {
    if (!$passwordIsUsable) $actionOutcome = 'password-short';
    else $actionOutcome = ($usernameIsUsable && $codeIsUsable) ? resetAccountPassword($accountUsername, $accountCode, $accountPassword) : 'code-wrong'; }
  else if ($authenticationAction === 'lifetime') {
    if (!$keyIsUsable) $actionOutcome = 'signed-out';
    else if (!$lifetimeIsUsable) $actionOutcome = 'lifetime-invalid';
    else $actionOutcome = setAccountFileLifetime($presentedKey, (int)$fileLifetime); }
  else if ($authenticationAction === 'password') {
    if (!$keyIsUsable) $actionOutcome = 'signed-out';
    else if (!$passwordIsUsable) $actionOutcome = 'credentials-wrong';
    else if (!$newPasswordIsUsable) $actionOutcome = 'password-short';
    else {
      $changeWasTried = TRUE;
      list ($actionOutcome, $outcomeIsJudged) = changeAccountPassword($presentedKey, $accountPassword, $newPassword); } }
  else if ($authenticationAction === 'address') {
    if (!$keyIsUsable) $actionOutcome = 'signed-out';
    else if (!$passwordIsUsable) $actionOutcome = 'credentials-wrong';
    else if (!$addressIsUsable) $actionOutcome = 'email-invalid';
    else {
      $changeWasTried = TRUE;
      list ($actionOutcome, $outcomeIsJudged) = requestAddressChange($presentedKey, $accountPassword, $emailAddress); } }
  else if ($authenticationAction === 'address-confirm') {
    if (!$keyIsUsable) $actionOutcome = 'signed-out';
    else if (!$codeIsUsable) $actionOutcome = 'code-wrong';
    else {
      $changeWasTried = TRUE;
      list ($actionOutcome, $outcomeIsJudged) = confirmAddressChange($presentedKey, $accountCode); } }
  else if ($authenticationAction === 'recovery-make') {
    if (!$keyIsUsable) $actionOutcome = 'signed-out';
    else if (recoveryKeyPolicy() === 'forbidden') $actionOutcome = 'recovery-forbidden';
    else if (!$passwordIsUsable) $actionOutcome = 'credentials-wrong';
    else {
      $changeWasTried = TRUE;
      list ($actionOutcome, $recoveryText, $outcomeIsJudged) = makeAccountRecoveryKey($presentedKey, $accountPassword); } }
  else if ($authenticationAction === 'recovery-unlock') {
    if (!$keyIsUsable) $actionOutcome = 'signed-out';
    else if (recoveryKeyPolicy() === 'forbidden') $actionOutcome = 'recovery-forbidden';
    else if (!$passwordIsUsable) $actionOutcome = 'credentials-wrong';
    else if (!$recoveryIsUsable) $actionOutcome = 'recovery-wrong';
    else {
      $changeWasTried = TRUE;
      list ($actionOutcome, $keysUnlocked, $outcomeIsJudged) = unlockAccountKeys($presentedKey, $typedRecovery, $accountPassword); } }
  else if (in_array($authenticationAction, array('account-confirm', 'account-disable', 'account-enable', 'account-signout'), TRUE)) {
    if (!$keyIsUsable) $actionOutcome = 'signed-out';
    else if (!$passwordIsUsable) $actionOutcome = 'credentials-wrong';
    else if (!$targetIsUsable) $actionOutcome = 'account-unknown';
    else {
      $changeWasTried = TRUE;
      list ($actionOutcome, $changedAccount, $outcomeIsJudged) = changeAccountByPage($presentedKey, $accountPassword, $targetUsername, substr($authenticationAction, 8)); } }
  else if ($authenticationAction === 'appearance') {
    if (!$keyIsUsable) $actionOutcome = 'signed-out';
    else if (($interfaceWasSent && !$interfaceIsUsable) or ($languageWasSent && !$languageIsUsable) or ($colorWasSent && !$colorIsUsable) or (!$interfaceIsUsable && !$languageIsUsable && !$colorIsUsable)) $actionOutcome = 'appearance-invalid';
    else $actionOutcome = setAccountAppearance($presentedKey, $chosenInterface, $chosenLanguage, $chosenColor); }
  else $actionOutcome = 'unavailable';
  // / A change of password or address whose sanity check failed answered with an outcome the page cannot name.
  if ($changeWasTried && !$outcomeIsJudged) {
    warningEntry('A change to an account answered with an outcome no page names, so it is answered unavailable.');
    $actionOutcome = 'unavailable'; }
  $AuthenticationReply = array('Outcome' => $actionOutcome, 'Key' => $signInKey, 'Life' => $authenticationSettings['KeyLifetime'], 'Interval' => $authenticationSettings['ExchangeInterval']);
  // / A recovery key is handed to the page that made it this once, from v5.1.0, & to nothing else, ever.
  if ($actionOutcome === 'recovery-made' && $recoveryText !== '') $AuthenticationReply['RecoveryKey'] = $recoveryText;
  if ($actionOutcome === 'recovery-unlocked') $AuthenticationReply['Unlocked'] = (int)$keysUnlocked;
  // / A pass is handed to the page that asked for it, from v5.1.5, for the one upload it is about to send.
  if ($actionOutcome === 'pass' && $uploadPass !== '') $AuthenticationReply['Pass'] = $uploadPass;
  if ($actionOutcome === 'agreement-needed' or $actionOutcome === 'agreement-changed') list ($agreementDocuments, $agreementHash, $documentsAreWhole) = agreementDocuments();
  if ($agreementHash !== '') $AuthenticationReply['Agreement'] = $agreementHash;
  // / What an administrator's page may show of the account it changed, from v5.1.7, so it is shown as it is now.
  if ($actionOutcome !== 'unavailable' && count($changedAccount) > 0) $AuthenticationReply['Account'] = $changedAccount;
  purgeSensitiveMemory($EnableMemoryProtection, $recoveryText, $typedRecovery, $recoveryIsUsable, $keysUnlocked, $agreementDocuments, $agreementHash, $documentsAreWhole, $changedAccount, $targetUsername, $targetIsUsable, $tradeNonce, $uploadPass, $nonceIsUsable, $exchangeIsJudged);
  purgeSensitiveMemory($EnableMemoryProtection, $chosenInterface, $chosenLanguage, $chosenColor, $interfaceIsUsable, $languageIsUsable, $colorIsUsable, $interfaceWasSent, $languageWasSent, $colorWasSent);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $actionOutcome, $signInKey, $accountUsername, $emailAddress, $accountPassword, $accountCode, $presentedKey, $fileLifetime, $newPassword, $usernameIsUsable, $addressIsUsable, $passwordIsUsable, $codeIsUsable, $keyIsUsable, $lifetimeIsUsable, $newPasswordIsUsable, $outcomeIsJudged, $changeWasTried, $authenticationAction);
  return $AuthenticationReply; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write the one line a page reads as this core's answer.
// / Accepts the reply. Returns TRUE when it was written.
// / It is one line of JSON under the key SignIn, as the Workflow Core answers under Workflow, & the page reads the last such line.
// / The characters HTML gives meaning to are escaped, so the line is inert if anything shows it as a page.
function printAuthenticationReply($authenticationReply) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReplyWasPrinted = FALSE;
  $encodedReply = '';
  $encodedReply = (string)json_encode(array('SignIn' => $authenticationReply), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
  if ($encodedReply !== '') {
    if (!headers_sent()) header('Cache-Control: no-store');
    print($encodedReply.PHP_EOL);
    $ReplyWasPrinted = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encodedReply, $authenticationReply);
  return $ReplyWasPrinted; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to keep a page that may hold a key out of the reach of a page of another site.
// / Accepts nothing. Returns TRUE when the policy was sent.
// / A signed in page keeps its key in window.name, which belongs to the tab. A browser keeps that name when another site sends the
// / tab here or a page of another site opens it, so such a page could name the tab with a key of its own, which the tab would take
// / up, or keep its hold on the tab & later send it to a page of its own, which would read the key. Cross-Origin-Opener-Policy
// / same-origin gives a page of this site a browsing context of its own whenever it is reached from another site or leaves for one,
// / so the name is cleared & no other site keeps a hold. A browser enforces it over HTTPS & on localhost. Over plain HTTP, HRC2-SignIn.js
// / takes up a key only in a tab no page of another site came before or holds, & a key there can still be read, so accounts want HTTPS.
function sendOpenerPolicy() {
  // / Set variables.
  $PolicyWasSent = FALSE;
  if (!headers_sent()) {
    header('Cross-Origin-Opener-Policy: same-origin');
    $PolicyWasSent = TRUE; }
  return $PolicyWasSent; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to let only a page of this site hold one of its pages in a frame, from v5.1.1.
// / Accepts nothing. Returns TRUE when the policy was sent.
// / Content-Security-Policy frame-ancestors 'self' lets only a page of this site hold one of its pages in a frame, & X-Frame-Options
// / SAMEORIGIN says the same to a browser that reads only that. A response that sends a policy of its own later, as a download does,
// / replaces the first, & keeps the second.
// / Documentation/Build/engine-headers.txt lists what is sent here & by sendOpenerPolicy(), from v5.1.8, & test_headers-cli.php holds every
// / application to it. A header added here is added there.
function sendFramingPolicy() {
  // / Set variables.
  $PolicyWasSent = FALSE;
  if (!headers_sent()) {
    header('Content-Security-Policy: frame-ancestors \'self\'');
    header('X-Frame-Options: SAMEORIGIN');
    $PolicyWasSent = TRUE; }
  return $PolicyWasSent; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide who a request is from, & whether this core answers it.
// / Accepts nothing. Returns how the request is answered: an empty string for the application, page to draw a page of this core's, or answered.
// / answered means the request was one of this core's actions & its reply was written, so the application draws nothing & runs nothing.
// / page means the request may not reach the application, because a visitor must sign in first or asked for one of this core's pages.
// / A request presenting a key that signs it in names its account in $SignedInAccount, & its files are kept in $SignedInFolder.
// / $EnginePageState holds everything a page may show about it, & nothing a page could use to sign in.
// / It holds FileLifetimes, the lifetimes a signed in user may choose for their files, & FileLifetime, the one their account holds, from v4.2.3.
// / It holds Address, the address the signed in user's account keeps, from v5.0.0.
// / It holds UserKeys, whether the user has or may be given an encryption key of their own, HasRecoveryKey & LockedKeys, how many of
// / their keys a password reset left locked, from v5.1.0, & $SignedInAccount names their keys & the locked ones, as KeyIds &
// / LockedKeys, & says whether they could be read, as KeysWereRead.
// / It holds RecoveryKeys, which recovery keys an administrator allows, from v5.1.0, & $SignedInAccount says whether the user
// / holds one, as HasRecoveryKey, because the Storage Core seals nothing with their key until they do where one is required.
// / A visitor who must sign in where nobody can, because the accounts folder is missing, is error 43000. The page still says signing in is unavailable.
// / Only a web request served as the web server account is judged. The command line signs nobody in.
// / Every such request is sent Cross-Origin-Opener-Policy first, from v4.2.1, as sendOpenerPolicy() says why, & from v5.1.1 a policy
// / that keeps it out of a frame of a page of another site, as sendFramingPolicy() says.
// / It holds Agreement, from v5.1.0, which says which of the terms of service & the privacy policy are offered, whether a user
// / must agree to them & the hash a page sends where they do, as agreementDocuments() works it out, & never their text. A request for
// / the page terms or privacy is drawn that page, signed in or not, because a visitor must read them before they register, & it holds
// / Document, which is the one document asked for & its text where it is offered.
// / $SignedInAccount holds Appearance, from v5.1.7, the interface, the language & the color the account keeps for its pages,
// / as accountAppearance() reads them, which the Page Core draws its pages with where each is offered.
// / An upload carries the pass its page took for it, from v5.1.5, which is spent here whether or not its key still signs it in, &
// / which signs it in where its key was spent while it was sent, as spendUploadPass() judges it. A page sends a pass only with an
// / upload it means to be signed in, so an upload that presents one & is not signed in is refused with 403 & answered signed-out,
// / & reaches nothing of the application, rather than being kept as a visitor's. That is a warning.
// / $UploadPassRing holds the encryption keys the pass of an upload keeps, from v5.1.7, still wrapped for the pass, where the
// / pass signed the upload in, & is empty on every other request.
function adoptAuthenticationIdentity() {
  // / Set variables.
  global $RunningFromCLI, $CurrentUser, $ApacheUser, $SignedInAccount, $SignedInFolder, $EnginePageState, $EnableMemoryProtection, $UploadPassRing;
  $EngineAnswer = '';
  $agreementDocuments = array();
  $agreementHash = '';
  $documentsAreWhole = FALSE;
  $authenticationSettings = $authenticationReply = $accountRecord = $keyRecord = $keyIds = $lockedIds = $passRecord = array();
  $authenticationAction = $presentedKey = $requestedPage = $accountName = $signInId = $folderPath = $emailReason = $presentedPass = $passName = $passSignIn = '';
  $actionIsUsable = $keyIsUsable = $pageIsUsable = $keyIsValid = $folderIsReady = $saltIsReady = $accountsAreAvailable = $emailIsAvailable = $keysWereRead = $passIsUsable = $passIsValid = FALSE;
  $accountsSalt = '';
  $authenticationSettings = authenticationSettings();
  $SignedInAccount = array();
  $SignedInFolder = $UploadPassRing = '';
  if (function_exists('emailIsAvailable')) list ($emailIsAvailable, $emailReason) = emailIsAvailable();
  $EnginePageState = array('Enabled' => $authenticationSettings['Enabled'], 'SignedIn' => FALSE, 'Username' => '', 'Role' => '', 'Page' => '', 'Available' => FALSE,
    'AllowAnonymous' => $authenticationSettings['AllowAnonymous'], 'AllowRegistration' => $authenticationSettings['AllowRegistration'], 'RequireConfirmation' => $authenticationSettings['RequireConfirmation'],
    'EmailAvailable' => (emailCoreIsLoaded() && $emailIsAvailable), 'MinimumPasswordLength' => $authenticationSettings['MinimumPasswordLength'],
    'KeyLifetime' => $authenticationSettings['KeyLifetime'], 'ExchangeInterval' => $authenticationSettings['ExchangeInterval'],
    'FileLifetimes' => accountFileLifetimes(), 'FileLifetime' => 0, 'Address' => '', 'UserKeys' => FALSE, 'HasRecoveryKey' => FALSE, 'LockedKeys' => 0,
    'RecoveryKeys' => $authenticationSettings['RecoveryKeys'], 'Agreement' => array('Terms' => FALSE, 'Privacy' => FALSE, 'Required' => FALSE, 'Hash' => ''),
    'Document' => array('Kind' => '', 'Offered' => FALSE, 'Text' => ''));
  if ($authenticationSettings['Enabled'] && !$RunningFromCLI && (string)$CurrentUser === (string)$ApacheUser) {
    if (!sendOpenerPolicy()) warningEntry('This page was sent without Cross-Origin-Opener-Policy, because something was written before its headers. A page of another site could reach the key a signed in tab holds.');
    if (!sendFramingPolicy()) warningEntry('This page was sent without a policy that keeps it out of a frame of another site, because something was written before its headers. A page of another site could hold it in a frame.');
    list ($saltIsReady, $accountsSalt) = accountsSalt();
    $accountsAreAvailable = ($saltIsReady && $authenticationSettings['UserLoc'] !== '' && is_dir($authenticationSettings['UserLoc']) && !is_link($authenticationSettings['UserLoc']) && is_writable($authenticationSettings['UserLoc']));
    $EnginePageState['Available'] = $accountsAreAvailable;
    list ($authenticationAction, $actionIsUsable) = authenticationInput('SignInAction', 'action');
    list ($presentedKey, $keyIsUsable) = authenticationInput('SignInKey', 'key');
    list ($requestedPage, $pageIsUsable) = authenticationInput('SignInPage', 'page');
    list ($presentedPass, $passIsUsable) = authenticationInput('SignInPass', 'key');
    if ($actionIsUsable && $authenticationAction !== 'page') {
      $authenticationReply = $accountsAreAvailable ? answerAuthenticationAction($authenticationAction) : array('Outcome' => 'unavailable', 'Key' => '', 'Life' => $authenticationSettings['KeyLifetime'], 'Interval' => $authenticationSettings['ExchangeInterval']);
      if (printAuthenticationReply($authenticationReply)) $EngineAnswer = 'answered'; }
    else {
      // / The documents a user may be asked to agree to, from v5.1.0.
      list ($agreementDocuments, $agreementHash, $documentsAreWhole) = agreementDocuments();
      $EnginePageState['Agreement'] = array('Terms' => $agreementDocuments['terms']['Offered'], 'Privacy' => $agreementDocuments['privacy']['Offered'],
        'Required' => ($authenticationSettings['RequireAgreement'] && $agreementHash !== ''), 'Hash' => $agreementHash);
      if ($accountsAreAvailable && $keyIsUsable) list ($keyIsValid, $accountRecord, $accountName, $signInId) = presentSignInKey($presentedKey);
      // / An upload's pass is spent whether or not its key still signs it in, & signs it in where the key does not, from v5.1.5.
      if ($accountsAreAvailable && $passIsUsable && requestCarriesUpload()) list ($passIsValid, $passRecord, $passName, $passSignIn) = spendUploadPass($presentedPass);
      if (!$keyIsValid && $passIsValid) list ($keyIsValid, $accountRecord, $accountName, $signInId) = array(TRUE, $passRecord, $passName, $passSignIn);
      if ($keyIsValid) list ($folderIsReady, $folderPath) = accountFolderPath($accountRecord);
      if ($keyIsValid && !$folderIsReady) errorEntry('The folder for the files of '.(string)($accountRecord['Username'] ?? '').' could not be made in '.$authenticationSettings['UserLoc'].', so they were not signed in!', 43001, FALSE);
      else if ($keyIsValid) {
        $SignedInAccount = array('Name' => $accountName, 'Username' => (string)($accountRecord['Username'] ?? ''), 'Role' => (((string)($accountRecord['Role'] ?? '') === 'admin') ? 'admin' : 'user'), 'Folder' => (string)($accountRecord['Folder'] ?? ''), 'SignIn' => $signInId,
          'Appearance' => accountAppearance($accountRecord));
        $SignedInFolder = $folderPath;
        list ($EnginePageState['SignedIn'], $EnginePageState['Username'], $EnginePageState['Role']) = array(TRUE, $SignedInAccount['Username'], $SignedInAccount['Role']);
        $EnginePageState['FileLifetime'] = in_array((int)($accountRecord['FileLifetime'] ?? 0), accountFileLifetimes(), TRUE) ? (int)($accountRecord['FileLifetime'] ?? 0) : 0;
        // / The address the account keeps, so the signed in user's own page can show it, from v5.0.0. It is never logged.
        $EnginePageState['Address'] = (string)($accountRecord['Email'] ?? '');
        // / Which encryption keys the account has & which are locked, from v5.1.0, so a library can say which of its files are
        // / locked without opening a key, & what the user's own page may show of them. No key is read here.
        list ($keysWereRead, $keyRecord) = readAccountKeys($accountName);
        list ($keyIds, $lockedIds) = accountKeyIds($keyRecord);
        list ($SignedInAccount['KeyIds'], $SignedInAccount['LockedKeys'], $SignedInAccount['KeysWereRead']) = array($keyIds, $lockedIds, $keysWereRead);
        $SignedInAccount['HasRecoveryKey'] = ($keysWereRead && (string)$keyRecord['Recovery'] !== '');
        $EnginePageState['UserKeys'] = (count($keyIds) > 0 or accountKeysAreOffered());
        list ($EnginePageState['HasRecoveryKey'], $EnginePageState['LockedKeys']) = array($SignedInAccount['HasRecoveryKey'], count($lockedIds)); }
      // / An upload that presents a pass & is not signed in is refused, from v5.1.5, because its page meant it to be.
      if ($passIsUsable && requestCarriesUpload() && !$EnginePageState['SignedIn']) {
        if (!headers_sent()) http_response_code(403);
        warningEntry('An upload that presented a pass was refused, because neither its key nor its pass signed it in. A pass that was spent, that this server did not give, or that was taken up too late signs nothing in, & a copy of an upload sent again is refused this way.');
        if (printAuthenticationReply(array('Outcome' => 'signed-out', 'Key' => '', 'Life' => $authenticationSettings['KeyLifetime'], 'Interval' => $authenticationSettings['ExchangeInterval']))) $EngineAnswer = 'answered'; }
      else if ($actionIsUsable && $pageIsUsable && ($requestedPage === 'terms' or $requestedPage === 'privacy')) {
        list ($EnginePageState['Page'], $EngineAnswer) = array($requestedPage, 'page');
        $EnginePageState['Document'] = array('Kind' => $requestedPage, 'Offered' => $agreementDocuments[$requestedPage]['Offered'], 'Text' => $agreementDocuments[$requestedPage]['Text']); }
      else if (!$EnginePageState['SignedIn'] && $actionIsUsable && $pageIsUsable) list ($EnginePageState['Page'], $EngineAnswer) = array($requestedPage, 'page');
      else if (!$EnginePageState['SignedIn'] && !$authenticationSettings['AllowAnonymous']) list ($EnginePageState['Page'], $EngineAnswer) = array('signin', 'page');
      if (!$accountsAreAvailable && !$authenticationSettings['AllowAnonymous']) errorEntry('A visitor must sign in & nobody can, because the accounts folder or the users folder is missing or cannot be written. Run -fp as root!', 43000, FALSE); } }
  purgeSensitiveMemory($EnableMemoryProtection, $keyRecord, $keyIds, $lockedIds, $keysWereRead, $agreementDocuments, $agreementHash, $documentsAreWhole, $passRecord, $presentedPass, $passName, $passSignIn, $passIsUsable, $passIsValid);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $authenticationReply, $accountRecord, $authenticationAction, $presentedKey, $requestedPage, $accountName, $signInId, $folderPath, $emailReason, $actionIsUsable, $keyIsUsable, $pageIsUsable, $keyIsValid, $folderIsReady, $saltIsReady, $accountsAreAvailable, $emailIsAvailable, $accountsSalt);
  return $EngineAnswer; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to continue as the signed in user a workflow worker was started for.
// / Accepts the name of the account's record, as the Engine handed it to the worker. Returns TRUE when the worker acts for that user.
// / Only a worker running as the web server account adopts one, & nothing is trusted yet. The Workflow Core checks the worker's startup key,
// / which is bound to the account as well as to the session & the job, before anything is acted on.
// / The request that started the job was signed in, so no sign in is needed here, & a user who signs out does not stop a workflow they started.
// / An account that is gone or disabled, or whose folder cannot be made, leaves the worker acting for nobody, so it finds no job & stops.
function adoptWorkerIdentity($accountName) {
  // / Set variables.
  global $RunningFromCLI, $RunningAsRoot, $CurrentUser, $ApacheUser, $SignedInAccount, $SignedInFolder, $EnableMemoryProtection;
  $IdentityWasAdopted = FALSE;
  $authenticationSettings = $accountRecord = array();
  $accountWasRead = $folderIsReady = FALSE;
  $folderPath = '';
  $authenticationSettings = authenticationSettings();
  if ($authenticationSettings['Enabled'] && $RunningFromCLI === TRUE && $RunningAsRoot !== TRUE && (string)$CurrentUser === (string)$ApacheUser && preg_match('/^[a-f0-9]{64}$/', (string)$accountName) === 1) {
    list ($accountWasRead, $accountRecord) = readAuthenticationRecord(authenticationRecordPath('Users', (string)$accountName));
    if ($accountWasRead && empty($accountRecord['Disabled'])) list ($folderIsReady, $folderPath) = accountFolderPath($accountRecord);
    if (!$folderIsReady) warningEntry('A workflow worker was handed an account that is gone or disabled or has no folder, so it acts for nobody.');
    else {
      $SignedInAccount = array('Name' => (string)$accountName, 'Username' => (string)($accountRecord['Username'] ?? ''), 'Role' => (((string)($accountRecord['Role'] ?? '') === 'admin') ? 'admin' : 'user'), 'Folder' => (string)($accountRecord['Folder'] ?? ''), 'SignIn' => '', 'KeyIds' => array(), 'LockedKeys' => array(), 'KeysWereRead' => FALSE,
        'HasRecoveryKey' => FALSE);
      $SignedInFolder = $folderPath;
      $IdentityWasAdopted = TRUE;
      logEntry('A workflow worker acts for '.$SignedInAccount['Username'].'.'); } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $authenticationSettings, $accountRecord, $accountWasRead, $folderIsReady, $folderPath, $accountName);
  return $IdentityWasAdopted; }
// / -----------------------------------------------------------------------------------
?>
