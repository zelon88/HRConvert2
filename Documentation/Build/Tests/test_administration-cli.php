<?php
// HRProprietary Engine v5.1.7ur. The unit suite of what the Engine gives an administrator's page, from v5.1.7, held to every rule ABOUT_AUTHENTICATION.txt & ABOUT_LOGGING.txt say it has: the account actions an administrator's
// page sends, the password each asks for again, every account described for that page, --account's disable & enable, the newest
// warnings & errors read out of the log, & the policy that keeps every page out of a frame of a page of another site. From v5.1.7
// it holds the appearance action, which a user's own page sends to keep their interface, language & color, to the same rules.
// From v5.1.7 it lifts claimAttempt() & withdrawAttempt() too, which checkSignInPassword() counts each check with.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_administration-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// It lifts every function of the tree's own Resources/Engine/Cores/authenticationCore.php that keeps an account, signs it in & changes it,
// the Authentication Manager's listAuthenticationRecords(), generateAccountPassword() & changeAccountByAdministrator(), engine.php's
// recentLogWarnings(), & the functions they call out of the tree's kernel, Engine, Environment Core & Encryption Core. Nothing of any is
// copied into this file. Those that remove or rename are lifted with unlink & rename named as calls this suite expects, & every path they
// are handed is beneath the scratch folder.
// It makes an accounts folder, a users folder & a log folder in the scratch folder, makes administrators & users, signs them in, & has
// an administrator's page change each as a page asks, with every refusal a page could meet. Where a check needs a record changed between
// two looks at it, or a write that fails, the function is lifted into a namespace a second time, & a stand-in makes that happen.
// It has the Authentication Manager remove an account, whose folder & what is kept about its workflow go with it, from v5.1.7.
// It writes logfiles as the kernel names & writes them, & links, a FIFO & a file with two names among them, for recentLogWarnings() to read.
// The command line sends no headers, so the policies a page is sent are read through stand-ins for header() & headers_sent().
// It removes nothing itself. What the core removes is what it made, beneath the scratch folder.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
$authenticationCoreFile = $tree.'/Resources/Engine/Cores/authenticationCore.php';
$managerFile = $tree.'/Resources/Engine/Managers/authenticationManager.php';
$engineFile = $tree.'/Resources/Engine/engine.php';
if (!is_file($authenticationCoreFile) or !is_file($managerFile) or !is_file($engineFile)) testStop($tree.' has no Authentication Core, no Authentication Manager or no engine.php.');
if (strpos((string)file_get_contents($authenticationCoreFile), 'function changeAccountByPage(') === FALSE) testStop($tree.'\'s Authentication Core gives an administrator\'s page nothing. This suite tests what it gives, from v5.1.7.');
requireExtension('sodium', 'a user\'s key is made of it');
requireExtension('mbstring', 'the Authentication Core counts the characters of a password with it');
if (!function_exists('posix_mkfifo')) testStop('PHP\'s posix extension is not loaded here, & this suite makes a FIFO with it.');

// What the kernel, the Engine & the application would have set before the Authentication Core was loaded.
$EnableMemoryProtection = TRUE;
$Verbose = TRUE;
$LogFile = '';
$CoreLoaded = TRUE;
$EngineApplicationName = 'TestApp';
$ApplicationName = 'TestApp';
$EngineEnableAuthentication = TRUE;
$SecretKey = bin2hex(random_bytes(32));
$base = makeFolder(scratchPath('administration'), 0700);
$AccountLoc = makeFolder($base.'/Accounts', 0700);
$UserLoc = makeFolder($base.'/Users', 0700);
$LogDir = makeFolder($base.'/Logs', 0700);
$TestAuthenticationOn = TRUE;
$TestRequireConfirmation = FALSE;
$TestRecoveryKeys = 'offered';
$TestTermsFile = $TestPrivacyFile = '';
$TestRequireAgreement = FALSE;
$TestAgreeAgain = TRUE;
$EngineSettingNames = array('EnableAuthentication' => 'TestAuthenticationOn', 'AccountLocation' => 'AccountLoc', 'UserLocation' => 'UserLoc', 'RequireEmailConfirmation' => 'TestRequireConfirmation',
  'RecoveryKeys' => 'TestRecoveryKeys', 'TermsOfServiceFile' => 'TestTermsFile', 'PrivacyPolicyFile' => 'TestPrivacyFile', 'RequireAgreement' => 'TestRequireAgreement',
  'RequireAgreementAgain' => 'TestAgreeAgain');
$_SERVER['REMOTE_ADDR'] = '192.0.2.20';
$SignedInAccount = array();

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'printableText', 'applicationSetting', 'sanitizeString', 'sanitize', 'redeclare',
  'webServerAccountNumbers', 'findAccountDatabaseEntry'), array());
liftFunctions($engineFile, array('authenticationIsOn', 'recentLogWarnings'), array());
liftFunctions($tree.'/Resources/Engine/Cores/environmentCore.php', array('engineApplicationName', 'engineApplicationSlug'), array());
liftFunctions($tree.'/Resources/Engine/Cores/encryptionCore.php', array('encryptionFormat', 'encryptionIsAvailable', 'shredEncryptionBytes', 'dataKeyId', 'userKeysAreAvailable', 'userKeyCost',
  'makeUserKey', 'passwordWrapKey', 'wrapUserKey', 'unwrapUserKey', 'recoveryKeyText', 'makeRecoveryKey', 'readRecoveryKey', 'sealUserKey', 'openSealedUserKey', 'wrapKeyRing', 'openKeyRing'), array());
liftFunctions($authenticationCoreFile, array('authenticationSettings', 'authenticationInput', 'accountUsernameIsUsable', 'accountAddressIsUsable', 'requestAddress', 'authenticationFolder',
  'authenticationRecordText', 'parseAuthenticationRecord', 'authenticationRecordPath', 'readAuthenticationRecord', 'lockAuthenticationRecord', 'saveAuthenticationRecord',
  'releaseAuthenticationRecord', 'accountsSalt', 'accountRecordName', 'accountBcryptCost', 'hashAccountPassword', 'unknownAccountHash', 'verifyAccountPassword', 'attemptIsAllowed', 'recordFailedAttempt',
  'claimAttempt', 'withdrawAttempt', 'forgetFailedAttempts', 'emailCoreIsLoaded', 'accountByUsername', 'keepAccountCode', 'issueAccountCode', 'checkAccountCode', 'sendAccountCode', 'registerAccount', 'resetAccountPassword',
  'signInFingerprint', 'startSignIn', 'signInAccount', 'signInIsLive', 'presentSignInKey', 'sendAccountNotice', 'changeAccountPassword', 'accountFolderPath', 'answerAuthenticationAction',
  'confirmAccount', 'resendAccountCode', 'requestAccountRecovery', 'accountFileLifetimes', 'setAccountFileLifetime', 'requestAddressChange', 'confirmAddressChange',
  'accountKeysAreUsable', 'accountKeysAreOffered', 'emptyAccountKeys', 'accountKeysAreWhole', 'readAccountKeys', 'accountKeyIds', 'settleAccountKeys', 'openAccountKeys', 'rewrapAccountKeys',
  'lockKeysOfAccount', 'keepSignInKeys', 'exchangeKeyRing', 'signedInUserKeys', 'checkSignInPassword', 'checkKeyPassword', 'makeAccountRecoveryKey', 'unlockAccountKeys',
  'readRecoveryKeySetting', 'recoveryKeyPolicy', 'describeRecoveryKeys', 'readAgreementDocument', 'agreementDocuments', 'judgeAgreement', 'webAccountMayReadDocument', 'describeAgreement',
  'describeAccountForAdministrator', 'describeAccountsForAdministrator', 'changeAccountByPage', 'authenticationFieldWasSent', 'appearanceChoiceIsUsable', 'accountAppearance',
  'setAccountAppearance'), array());
liftFunctions($authenticationCoreFile, array('createAuthenticationRecord', 'removeAuthenticationRecord', 'spendAccountCode', 'exchangeSignInKey', 'signOutKey', 'writeAccountKeys', 'removeAccountKeys'),
  array('unlink', 'rename'));
liftFunctions($managerFile, array('listAuthenticationRecords', 'generateAccountPassword', 'changeAccountByAdministrator'), array());

// Stands in for the Storage Core, which says whether a library is at the user level, so an account is given a key as it signs in.
$TestUserLevel = TRUE;
function storageUserLevelIsOffered() {
  return ($GLOBALS['TestUserLevel'] === TRUE); }

// Says whether the log holds a line that holds the text named.
function logHolds($expectedText) {
  foreach ((array)$GLOBALS['TestLog'] as $logLine) if (strpos($logLine, $expectedText) !== FALSE) return TRUE;
  return FALSE; }

// Counts the lines of the log that hold the text named.
function logCount($expectedText) {
  $found = 0;
  foreach ((array)$GLOBALS['TestLog'] as $logLine) if (strpos($logLine, $expectedText) !== FALSE) $found++;
  return $found; }

// Makes an account that may sign in at once, as --account --add would, & an administrator's as --account --admin would after it, &
// hands back its record name. What registering counts against this address is forgotten first, because the suite makes many.
function makeAccount($accountUsername, $accountPassword, $accountRole) {
  forgetFailedAttempts('register', requestAddress());
  $registered = registerAccount($accountUsername, $accountUsername.'@example.com', $accountPassword);
  list ($accountWasFound, $accountRecord, $accountName, $accountPath) = accountByUsername($accountUsername);
  if (!in_array($registered, array('registered-ready', 'registered-confirm', 'registered-unsent'), TRUE) or !$accountWasFound) testStop('The account '.$accountUsername.' could not be made: '.$registered.'.');
  if ($accountRole === 'admin') {
    list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord($accountPath, FALSE);
    $lockedRecord['Role'] = 'admin';
    if (!$recordWasRead or !saveAuthenticationRecord($accountHandle, $lockedRecord)) testStop('The account '.$accountUsername.' could not be made an administrator\'s.'); }
  return $accountName; }

// Signs an account in as a page does, & hands back the key the page is handed, or an empty string. What signing in counts against
// this address & the account is forgotten first, so a check of a wrong password never stops a later sign in.
function signedIn($accountUsername, $accountPassword) {
  forgetFailedAttempts('signin', requestAddress());
  forgetFailedAttempts('signin', (string)accountByUsername($accountUsername)[2]);
  list ($signInOutcome, $signInKey) = signInAccount($accountUsername, $accountPassword);
  return ($signInOutcome === 'signed-in') ? $signInKey : ''; }

// Sends one of the Engine's actions as a page does, with the fields given, & hands back the reply.
function pageAsks($authenticationAction, $requestFields) {
  $_POST = $requestFields;
  $actionReply = answerAuthenticationAction($authenticationAction);
  $_POST = array();
  return $actionReply; }

// Reads an account's record as it is on the disk, without the core.
function accountOnDisk($accountName) {
  $accountText = @file_get_contents($GLOBALS['AccountLoc'].'/Users/'.$accountName.'.php');
  if (!is_string($accountText)) return NULL;
  $accountRecord = json_decode(substr($accountText, strpos($accountText, "\n") + 1), TRUE);
  return is_array($accountRecord) ? $accountRecord : NULL; }

// The text of an account's record as it is on the disk.
function accountTextOnDisk($accountName) {
  return (string)@file_get_contents($GLOBALS['AccountLoc'].'/Users/'.$accountName.'.php'); }

// Says whether a key still signs its page in.
function signsIn($signInKey) {
  return (presentSignInKey($signInKey)[0] === TRUE); }

// How many failures of signing in are counted against a subject, an account's record name or an address.
function failuresAgainst($attemptSubject) {
  return (int)attemptIsAllowed('signin', $attemptSubject)[1]; }

// Forgets every failure of signing in counted against the address & the accounts named.
function forgetFailures($accountNames) {
  forgetFailedAttempts('signin', requestAddress());
  foreach ($accountNames as $accountName) forgetFailedAttempts('signin', $accountName); }

// Says whether a record can be locked at once by another opening of it, which it can only once every lock this process took is released.
function recordIsFree($accountName) {
  $recordHandle = @fopen($GLOBALS['AccountLoc'].'/Users/'.$accountName.'.php', 'r');
  if (!is_resource($recordHandle)) return FALSE;
  $isFree = flock($recordHandle, LOCK_EX | LOCK_NB);
  if ($isFree) flock($recordHandle, LOCK_UN);
  fclose($recordHandle);
  return $isFree; }

// The names an account described for an administrator's page carries, in the order the core writes them.
$entryFields = array('Username', 'Role', 'State', 'Address', 'LastSignIn', 'Keys', 'Locked', 'Recovery', 'KeysRead', 'You');


// Part 1. What a page may send. The four account actions are actions a page may send, & nothing like them is, & SignInAccount is a
// username like any other, so a value sanitizing would change is never used.
$usableActions = $refusedActions = array();
foreach (array('account-confirm', 'account-disable', 'account-enable', 'account-signout') as $testedAction) {
  $_POST = array('SignInAction' => $testedAction);
  if (authenticationInput('SignInAction', 'action') === array($testedAction, TRUE)) $usableActions[] = $testedAction; }
foreach (array('account-remove', 'account-add', 'account-admin', 'account-user', 'account-password', 'accounts', 'account-', 'account', 'ACCOUNT-DISABLE', 'account-disable ',
  'account_disable', 'account-disable-all') as $testedAction) {
  $_POST = array('SignInAction' => $testedAction);
  if (authenticationInput('SignInAction', 'action')[1] !== FALSE) $refusedActions[] = $testedAction; }
$_POST = array();
check('confirm, disable, enable & signout of an account are actions a page may send, & no other action named for an account is', count($usableActions) === 4 && count($refusedActions) === 0,
  implode(', ', $refusedActions));
$unusableAccounts = array();
foreach (array('../bob', 'bob@example.com', 'bo', '.bob', 'bob bob', str_repeat('a', 65), "bob\n", '<b>bob</b>') as $testedAccount) {
  $_POST = array('SignInAccount' => $testedAccount);
  if (authenticationInput('SignInAccount', 'username')[1] !== FALSE) $unusableAccounts[] = $testedAccount; }
$_POST = array('SignInAccount' => array('bob'));
$listAccount = authenticationInput('SignInAccount', 'username');
$_POST = array('SignInAccount' => 'bob.smith-2_x');
$plainAccount = authenticationInput('SignInAccount', 'username');
$_POST = array();
check('SignInAccount is a username, & one that is not, or is not a string, is never used', count($unusableAccounts) === 0 && $listAccount === array('', FALSE)
  && $plainAccount === array('bob.smith-2_x', TRUE), json_encode($unusableAccounts));


// Part 2. The password a signed in page gives again. For administration, an account that is not an administrator's is refused before its
// password is checked or counted, & for anything else it is checked as signing in checks it.
$aliceName = makeAccount('alice', 'alice password one', 'admin');
$bobName = makeAccount('bob', 'bob password one', 'user');
$daveName = makeAccount('dave', 'dave password one', 'admin');
$aliceKey = signedIn('alice', 'alice password one');
$bobKey = signedIn('bob', 'bob password one');
if ($aliceKey === '' or $bobKey === '') testStop('alice & bob could not be signed in.');
$TestLog = array();
check('a purpose that is neither keys nor administration is answered signed-out, & nothing is read or counted', checkSignInPassword($aliceKey, 'alice password one', 'everything') === array('signed-out', array(), '', TRUE)
  && checkSignInPassword($aliceKey, 'alice password one', array('administration')) === array('signed-out', array(), '', TRUE) && checkSignInPassword($aliceKey, 'alice password one', '') === array('signed-out', array(), '', TRUE)
  && failuresAgainst($aliceName) === 0 && failuresAgainst(requestAddress()) === 0 && count($TestLog) === 0, implode("\n", $TestLog));
$TestLog = array();
$bobRight = checkSignInPassword($bobKey, 'bob password one', 'administration');
$bobWrong = checkSignInPassword($bobKey, 'not bob\'s password', 'administration');
check('for administration, an account that is not an administrator\'s is answered admin-only whatever password it gave, which is never checked or counted, & each is a warning',
  $bobRight === array('admin-only', array(), '', TRUE) && $bobWrong === array('admin-only', array(), '', TRUE) && failuresAgainst($bobName) === 0 && failuresAgainst(requestAddress()) === 0
  && logCount('WARNING!!! The account bob is not an administrator\'s, & its page asked for what only an administrator may do. It was refused.') === 2 && !logHolds('incorrect password'),
  implode("\n", $TestLog));
$TestLog = array();
$aliceWrong = checkSignInPassword($aliceKey, 'not alice\'s password', 'administration');
check('an administrator\'s wrong password is credentials-wrong, counted against the account & the address alike, & logged as signing in logs one', $aliceWrong === array('credentials-wrong', array(), '', TRUE)
  && failuresAgainst($aliceName) === 1 && failuresAgainst(requestAddress()) === 1 && logHolds('Op-Act: An incorrect password was entered for alice to act as an administrator.')
  && !logHolds('WARNING!!!'), implode("\n", $TestLog));
$aliceRight = checkSignInPassword($aliceKey, 'alice password one', 'administration');
check('an administrator\'s own password hands back the account & its record name', $aliceRight[0] === '' && (string)($aliceRight[1]['Username'] ?? '') === 'alice'
  && (string)($aliceRight[1]['Role'] ?? '') === 'admin' && $aliceRight[2] === $aliceName && $aliceRight[3] === TRUE);
forgetFailures(array($aliceName, $bobName));
$TestLog = array();
$keysWrong = checkSignInPassword($bobKey, 'not bob\'s password', 'keys');
$keysRight = checkSignInPassword($bobKey, 'bob password one', 'keys');
$wrapperWrong = checkKeyPassword($bobKey, 'not bob\'s password');
$wrapperRight = checkKeyPassword($bobKey, 'bob password one');
check('for keys, any account\'s own password is its own, a wrong one is counted & logged as v5.1.0 logs it, & checkKeyPassword() is the same', $keysWrong === array('credentials-wrong', array(), '', TRUE)
  && $keysRight[0] === '' && $keysRight[2] === $bobName && $wrapperWrong === $keysWrong && $wrapperRight === $keysRight && failuresAgainst($bobName) === 2
  && logCount('Op-Act: An incorrect password was entered for bob to change its encryption keys.') === 2, implode("\n", $TestLog));
forgetFailures(array($aliceName, $bobName));
$strangeKey = substr($aliceKey, 0, 32).bin2hex(random_bytes(32));
check('a key that signs nothing in is answered signed-out for either purpose, & nothing is counted', checkSignInPassword($strangeKey, 'alice password one', 'administration') === array('signed-out', array(), '', TRUE)
  && checkSignInPassword('nonsense', 'alice password one', 'keys') === array('signed-out', array(), '', TRUE) && failuresAgainst($aliceName) === 0 && failuresAgainst(requestAddress()) === 0);
for ($failureNumber = 0; $failureNumber < 5; $failureNumber++) recordFailedAttempt('signin', $aliceName);
$accountLimited = checkSignInPassword($aliceKey, 'alice password one', 'administration');
$bobStillOnly = checkSignInPassword($bobKey, 'bob password one', 'administration');
forgetFailures(array($aliceName));
for ($failureNumber = 0; $failureNumber < 5; $failureNumber++) recordFailedAttempt('signin', requestAddress());
$addressLimited = checkSignInPassword($aliceKey, 'alice password one', 'administration');
forgetFailures(array($aliceName));
check('too many failures against the administrator\'s account, or against the address, is too-many even with the right password, & a user who is not one is still admin-only',
  $accountLimited === array('too-many', array(), '', TRUE) && $addressLimited === array('too-many', array(), '', TRUE) && $bobStillOnly === array('admin-only', array(), '', TRUE));


// Part 3. An administrator's page changes an account, as a page asks, with the page's key, the administrator's password & SignInAccount.
$TestRequireConfirmation = TRUE;
$carolName = makeAccount('carol', 'carol password one', 'user');
$TestRequireConfirmation = FALSE;
$alicePage = function ($signInKey, $accountPassword, $accountUsername) { return array('SignInKey' => $signInKey, 'SignInPassword' => $accountPassword, 'SignInAccount' => $accountUsername); };
$TestLog = array();
$daveBefore = accountTextOnDisk($daveName);
$bobAsks = pageAsks('account-disable', $alicePage($bobKey, 'bob password one', 'dave'));
check('a user\'s page that asks to change an account is answered admin-only, the account is not touched, & that is a warning', ($bobAsks['Outcome'] ?? '') === 'admin-only'
  && !array_key_exists('Account', $bobAsks) && accountTextOnDisk($daveName) === $daveBefore && logHolds('WARNING!!! The account bob is not an administrator\'s'), json_encode($bobAsks));
$bobBefore = accountTextOnDisk($bobName);
$noKey = pageAsks('account-disable', array('SignInPassword' => 'alice password one', 'SignInAccount' => 'bob'));
$noPassword = pageAsks('account-disable', array('SignInKey' => $aliceKey, 'SignInAccount' => 'bob'));
$noAccount = pageAsks('account-disable', $alicePage($aliceKey, 'alice password one', '../bob'));
$emptyAccount = pageAsks('account-disable', array('SignInKey' => $aliceKey, 'SignInPassword' => 'alice password one'));
$noAccountWrong = pageAsks('account-disable', $alicePage($aliceKey, 'not alice\'s password', '../bob'));
check('a page that sends no key is signed-out, no password credentials-wrong & no usable account account-unknown, whatever password it sent, & none of them checks or counts anything',
  ($noKey['Outcome'] ?? '') === 'signed-out' && ($noPassword['Outcome'] ?? '') === 'credentials-wrong' && ($noAccount['Outcome'] ?? '') === 'account-unknown'
  && ($emptyAccount['Outcome'] ?? '') === 'account-unknown' && ($noAccountWrong['Outcome'] ?? '') === 'account-unknown' && failuresAgainst($aliceName) === 0
  && failuresAgainst(requestAddress()) === 0 && accountTextOnDisk($bobName) === $bobBefore, json_encode(array($noKey, $noPassword, $noAccount, $emptyAccount, $noAccountWrong)));
$wrongPassword = pageAsks('account-disable', $alicePage($aliceKey, 'not alice\'s password', 'bob'));
check('an administrator\'s wrong password changes nothing, & is counted', ($wrongPassword['Outcome'] ?? '') === 'credentials-wrong' && !array_key_exists('Account', $wrongPassword)
  && accountTextOnDisk($bobName) === $bobBefore && failuresAgainst($aliceName) === 1, json_encode($wrongPassword));
forgetFailures(array($aliceName));
$bobGeneration = (int)(accountOnDisk($bobName)['Generation'] ?? 0);
$TestLog = array();
$disabled = pageAsks('account-disable', $alicePage($aliceKey, 'alice password one', 'bob'));
$disabledRecord = accountOnDisk($bobName);
check('disable disables the account & moves its Generation on, so every sign in it had ends, & is a warning naming the account, the administrator & the change',
  ($disabled['Outcome'] ?? '') === 'account-disabled' && ($disabled['Key'] ?? 'x') === '' && !empty($disabledRecord['Disabled']) && (int)$disabledRecord['Generation'] === $bobGeneration + 1
  && !signsIn($bobKey) && signInAccount('bob', 'bob password one')[0] === 'disabled' && logHolds('WARNING!!! The account bob was changed by the administrator alice on a page: disable.'),
  json_encode(array($disabled, $disabledRecord)).implode("\n", $TestLog));
check('& the reply carries what the page may show of the account, & nothing else of it', array_keys($disabled) === array('Outcome', 'Key', 'Life', 'Interval', 'Account')
  && array_keys((array)$disabled['Account']) === $entryFields && $disabled['Account']['Username'] === 'bob' && $disabled['Account']['State'] === 'disabled'
  && $disabled['Account']['Role'] === 'user' && $disabled['Account']['Address'] === 'bob@example.com' && $disabled['Account']['You'] === FALSE
  && strpos(json_encode($disabled, JSON_UNESCAPED_SLASHES), (string)$disabledRecord['PasswordHash']) === FALSE && strpos(json_encode($disabled, JSON_UNESCAPED_SLASHES), (string)$disabledRecord['Folder']) === FALSE, json_encode($disabled));
$disabledText = accountTextOnDisk($bobName);
$TestLog = array();
$disabledAgain = pageAsks('account-disable', $alicePage($aliceKey, 'alice password one', 'bob'));
check('disabling a disabled account is account-unchanged, writes nothing & warns of nothing, & still carries the account', ($disabledAgain['Outcome'] ?? '') === 'account-unchanged'
  && accountTextOnDisk($bobName) === $disabledText && ($disabledAgain['Account']['State'] ?? '') === 'disabled' && !logHolds('WARNING!!!') && recordIsFree($bobName), json_encode($disabledAgain));
$enabled = pageAsks('account-enable', $alicePage($aliceKey, 'alice password one', 'bob'));
$enabledRecord = accountOnDisk($bobName);
$bobSecondKey = signedIn('bob', 'bob password one');
check('enable lets the account sign in again & moves its Generation on as well, so no sign in it had before comes back', ($enabled['Outcome'] ?? '') === 'account-enabled'
  && empty($enabledRecord['Disabled']) && (int)$enabledRecord['Generation'] === $bobGeneration + 2 && ($enabled['Account']['State'] ?? '') === 'active' && !signsIn($bobKey)
  && $bobSecondKey !== '' && signsIn($bobSecondKey), json_encode(array($enabled, $enabledRecord)));
$enabledText = accountTextOnDisk($bobName);
$enabledAgain = pageAsks('account-enable', $alicePage($aliceKey, 'alice password one', 'bob'));
check('enabling an account that is not disabled is account-unchanged, & writes nothing', ($enabledAgain['Outcome'] ?? '') === 'account-unchanged' && accountTextOnDisk($bobName) === $enabledText
  && signsIn($bobSecondKey));
$signedOut = pageAsks('account-signout', $alicePage($aliceKey, 'alice password one', 'bob'));
$signedOutRecord = accountOnDisk($bobName);
$bobThirdKey = signedIn('bob', 'bob password one');
$signedOutAgain = pageAsks('account-signout', $alicePage($aliceKey, 'alice password one', 'bob'));
check('signout ends every sign in the account has, each time it is asked, & moves its Generation on each time, & the account signs in again after it',
  ($signedOut['Outcome'] ?? '') === 'account-signed-out' && !signsIn($bobSecondKey) && empty($signedOutRecord['Disabled']) && (int)$signedOutRecord['Generation'] === $bobGeneration + 3
  && ($signedOut['Account']['State'] ?? '') === 'active' && $bobThirdKey !== '' && ($signedOutAgain['Outcome'] ?? '') === 'account-signed-out' && !signsIn($bobThirdKey)
  && (int)accountOnDisk($bobName)['Generation'] === $bobGeneration + 4, json_encode(array($signedOut, $signedOutAgain)));
$carolGeneration = (int)(accountOnDisk($carolName)['Generation'] ?? 0);
$carolUnconfirmed = signInAccount('carol', 'carol password one')[0];
$confirmed = pageAsks('account-confirm', $alicePage($aliceKey, 'alice password one', 'carol'));
$carolKey = signedIn('carol', 'carol password one');
$confirmedText = accountTextOnDisk($carolName);
$confirmedAgain = pageAsks('account-confirm', $alicePage($aliceKey, 'alice password one', 'carol'));
check('confirm confirms an account that is waiting, which can then sign in, & leaves its Generation, & confirming it again is account-unchanged', $carolUnconfirmed === 'unconfirmed'
  && ($confirmed['Outcome'] ?? '') === 'account-confirmed' && !empty(accountOnDisk($carolName)['Confirmed']) && (int)accountOnDisk($carolName)['Generation'] === $carolGeneration
  && ($confirmed['Account']['State'] ?? '') === 'active' && $carolKey !== '' && ($confirmedAgain['Outcome'] ?? '') === 'account-unchanged' && accountTextOnDisk($carolName) === $confirmedText,
  json_encode(array($carolUnconfirmed, $confirmed, $confirmedAgain)));
$aliceBefore = accountTextOnDisk($aliceName);
$daveBefore = accountTextOnDisk($daveName);
$TestLog = array();
$selfAsks = array();
foreach (array('account-disable', 'account-signout', 'account-confirm', 'account-enable') as $testedAction) $selfAsks[] = (string)(pageAsks($testedAction, $alicePage($aliceKey, 'alice password one', 'alice'))['Outcome'] ?? '');
$adminAsks = array();
foreach (array('account-disable', 'account-signout', 'account-confirm', 'account-enable') as $testedAction) $adminAsks[] = (string)(pageAsks($testedAction, $alicePage($aliceKey, 'alice password one', 'dave'))['Outcome'] ?? '');
$unknownAsks = pageAsks('account-disable', $alicePage($aliceKey, 'alice password one', 'nobody'));
check('an administrator\'s own account is account-self, another administrator\'s account-admin & one that does not exist account-unknown, & none is touched or warned of',
  $selfAsks === array_fill(0, 4, 'account-self') && $adminAsks === array_fill(0, 4, 'account-admin') && ($unknownAsks['Outcome'] ?? '') === 'account-unknown'
  && accountTextOnDisk($aliceName) === $aliceBefore && accountTextOnDisk($daveName) === $daveBefore && signsIn($aliceKey) && !logHolds('WARNING!!!') && recordIsFree($daveName),
  json_encode(array($selfAsks, $adminAsks, $unknownAsks)).implode("\n", $TestLog));
changeAccountByAdministrator('alice', 'user');
$TestLog = array();
$demotedAsks = pageAsks('account-disable', $alicePage($aliceKey, 'alice password one', 'bob'));
check('an administrator made a user\'s at the command line, & still signed in, is answered admin-only from then on, read from the account each time', signsIn($aliceKey)
  && ($demotedAsks['Outcome'] ?? '') === 'admin-only' && empty(accountOnDisk($bobName)['Disabled']) && logHolds('WARNING!!! The account alice is not an administrator\'s'), json_encode($demotedAsks));
changeAccountByAdministrator('alice', 'admin');
changeAccountByAdministrator('alice', 'disable');
$disabledAdminAsks = pageAsks('account-disable', $alicePage($aliceKey, 'alice password one', 'bob'));
changeAccountByAdministrator('alice', 'enable');
$aliceKey = signedIn('alice', 'alice password one');
check('an administrator disabled at the command line is signed-out, & changes nothing', ($disabledAdminAsks['Outcome'] ?? '') === 'signed-out' && empty(accountOnDisk($bobName)['Disabled'])
  && $aliceKey !== '', json_encode($disabledAdminAsks));
$TestLog = array();
$unknownAction = pageAsks('account-remove', $alicePage($aliceKey, 'alice password one', 'bob'));
check('an action the core does not know, sent straight to it, is unavailable, & nothing is touched', ($unknownAction['Outcome'] ?? '') === 'unavailable' && !array_key_exists('Account', $unknownAction)
  && file_exists($AccountLoc.'/Users/'.$bobName.'.php'), json_encode($unknownAction));


// Part 4. Between two looks. Whether an account is an administrator's is read again under the lock its change is made under, a record that
// cannot be opened or written changes nothing & is a warning, & a check that cannot be judged is answered unavailable.
liftFunctionsInto('Race', $authenticationCoreFile, array('changeAccountByPage'), array());
standInFor('Race', array('lockAuthenticationRecord', 'saveAuthenticationRecord', 'checkSignInPassword'));
$bobBefore = accountTextOnDisk($bobName);
setHooks(array('lockAuthenticationRecord' => function ($arguments) { $locked = call_user_func_array('lockAuthenticationRecord', $arguments); $locked[2]['Role'] = 'admin'; return array('answer', $locked); }));
$promoted = Race\changeAccountByPage($aliceKey, 'alice password one', 'bob', 'disable');
check('an account made an administrator\'s after it was found & before it was locked is account-admin, is released & is not touched', $promoted === array('account-admin', array(), TRUE)
  && accountTextOnDisk($bobName) === $bobBefore && recordIsFree($bobName), json_encode($promoted));
$TestLog = array();
setHooks(array('lockAuthenticationRecord' => function () { return array('answer', array(FALSE, FALSE, array())); }));
$unopened = Race\changeAccountByPage($aliceKey, 'alice password one', 'bob', 'disable');
check('a record that cannot be opened is unavailable, & a warning', $unopened === array('unavailable', array(), TRUE) && accountTextOnDisk($bobName) === $bobBefore
  && logHolds('WARNING!!! The account bob could not be changed by the administrator alice, because it could not be opened.'), json_encode($unopened).implode("\n", $TestLog));
setHooks(array('lockAuthenticationRecord' => function ($arguments) { $locked = call_user_func_array('lockAuthenticationRecord', $arguments); return array('answer', array($locked[0], FALSE, array())); }));
$vanished = Race\changeAccountByPage($aliceKey, 'alice password one', 'bob', 'disable');
check('a record removed while its lock was waited for is account-unknown, & is released', $vanished === array('account-unknown', array(), TRUE) && recordIsFree($bobName), json_encode($vanished));
$TestLog = array();
setHooks(array('saveAuthenticationRecord' => function ($arguments) { releaseAuthenticationRecord($arguments[0]); return array('answer', FALSE); }));
$unwritten = Race\changeAccountByPage($aliceKey, 'alice password one', 'bob', 'disable');
check('a change that cannot be written is unavailable, carries no account & is a warning, & the account is as it was', $unwritten === array('unavailable', array(), TRUE)
  && accountTextOnDisk($bobName) === $bobBefore && logHolds('WARNING!!! The account bob could not be changed by the administrator alice, because it could not be written.')
  && !logHolds('was changed by the administrator'), json_encode($unwritten).implode("\n", $TestLog));
setHooks(array('checkSignInPassword' => function () { return array('answer', array('', array(), '', FALSE)); }));
$unjudgedCheck = Race\changeAccountByPage($aliceKey, 'alice password one', 'bob', 'disable');
setHooks(array('checkSignInPassword' => function () { return array('answer', array('whatever', array(), '', TRUE)); }));
$strangeCheck = Race\changeAccountByPage($aliceKey, 'alice password one', 'bob', 'disable');
setHooks(array());
$strangeChange = Race\changeAccountByPage($aliceKey, 'alice password one', 'bob', 'remove');
check('a password check whose sanity check failed is unavailable, one that names an outcome no page names is not judged, & a change that is none of the four checks nothing',
  $unjudgedCheck === array('unavailable', array(), TRUE) && $strangeCheck === array('whatever', array(), FALSE) && $strangeChange === array('unavailable', array(), TRUE)
  && accountTextOnDisk($bobName) === $bobBefore && failuresAgainst($aliceName) === 0, json_encode(array($unjudgedCheck, $strangeCheck, $strangeChange)));
liftFunctionsInto('Unjudged', $authenticationCoreFile, array('answerAuthenticationAction'), array());
standInFor('Unjudged', array('changeAccountByPage'));
setHooks(array('changeAccountByPage' => function () { return array('answer', array('account-disabled', array('Username' => 'bob'), FALSE)); }));
$TestLog = array();
$_POST = $alicePage($aliceKey, 'alice password one', 'bob');
$unjudgedReply = Unjudged\answerAuthenticationAction('account-disable');
$_POST = array();
setHooks(array());
check('a change whose sanity check failed is answered unavailable with no account, & that is a warning', ($unjudgedReply['Outcome'] ?? '') === 'unavailable' && !array_key_exists('Account', $unjudgedReply)
  && logHolds('WARNING!!! A change to an account answered with an outcome no page names, so it is answered unavailable.'), json_encode($unjudgedReply));


// Part 5. Every account, described for the signed in administrator's page. Nothing for any other request, & nothing of an account a page
// may not show.
$TestLog = array();
$SignedInAccount = array();
$nobodyAsks = describeAccountsForAdministrator();
$SignedInAccount = array('Name' => $bobName, 'Username' => 'bob', 'Role' => 'user');
$userAsks = describeAccountsForAdministrator();
$SignedInAccount = array('Name' => '', 'Username' => 'alice', 'Role' => 'admin');
$namelessAsks = describeAccountsForAdministrator();
check('a request that is not a signed in administrator\'s is handed nothing, & each is a warning', $nobodyAsks === array(FALSE, array(), 0, TRUE) && $userAsks === array(FALSE, array(), 0, TRUE)
  && $namelessAsks === array(FALSE, array(), 0, TRUE) && logCount('WARNING!!! Every account was asked for by a request whose signed in account is not an administrator\'s, so it was handed none.') === 3,
  implode("\n", $TestLog));
lockKeysOfAccount($bobName, 'bob');
$carolMade = makeAccountRecoveryKey($carolKey, 'carol password one');
$SignedInAccount = array('Name' => $aliceName, 'Username' => 'alice', 'Role' => 'admin', 'Folder' => '', 'SignIn' => '');
$TestLog = array();
list ($everyRead, $everyEntry, $everyCounted, $everyJudged) = describeAccountsForAdministrator();
$entryNames = $entryShapes = array();
foreach ($everyEntry as $describedEntry) {
  $entryNames[] = (string)($describedEntry['Username'] ?? '');
  if (array_keys((array)$describedEntry) !== $entryFields) $entryShapes[] = (string)($describedEntry['Username'] ?? ''); }
$describedBy = array();
foreach ($everyEntry as $describedEntry) $describedBy[(string)$describedEntry['Username']] = $describedEntry;
check('an administrator is handed every account, in the order of their usernames, each with exactly what a page may show', $everyRead === TRUE && $everyJudged === TRUE && $everyCounted === 4
  && $entryNames === array('alice', 'bob', 'carol', 'dave') && count($entryShapes) === 0 && !logHolds('WARNING!!!'), json_encode($everyEntry).implode("\n", $TestLog));
check('& each says its role, its state, its address, when it last signed in & whether it is the administrator\'s own', ($describedBy['alice']['You'] ?? NULL) === TRUE
  && ($describedBy['bob']['You'] ?? NULL) === FALSE && ($describedBy['alice']['Role'] ?? '') === 'admin' && ($describedBy['dave']['Role'] ?? '') === 'admin' && ($describedBy['bob']['Role'] ?? '') === 'user'
  && ($describedBy['carol']['State'] ?? '') === 'active' && ($describedBy['bob']['Address'] ?? '') === 'bob@example.com' && (int)($describedBy['alice']['LastSignIn'] ?? 0) > time() - 600
  && (int)($describedBy['dave']['LastSignIn'] ?? -1) === 0, json_encode($describedBy));
check('& how many keys it has, how many a password it did not choose locked & whether a recovery key could unlock them, as its record of keys says', ($describedBy['bob']['Keys'] ?? 0) === 1
  && ($describedBy['bob']['Locked'] ?? 0) === 1 && ($describedBy['bob']['Recovery'] ?? NULL) === FALSE && ($describedBy['bob']['KeysRead'] ?? NULL) === TRUE && ($carolMade[0] ?? '') === 'recovery-made'
  && ($describedBy['carol']['Keys'] ?? 0) === 1 && ($describedBy['carol']['Locked'] ?? -1) === 0 && ($describedBy['carol']['Recovery'] ?? NULL) === TRUE && ($describedBy['dave']['Keys'] ?? -1) === 0,
  json_encode($describedBy));
$everyText = json_encode($everyEntry, JSON_UNESCAPED_SLASHES);
$leaks = array();
foreach (array($aliceName, $bobName, $carolName, $daveName) as $describedName) foreach (array('PasswordHash', 'Folder') as $secretField) if (strpos($everyText, (string)(accountOnDisk($describedName)[$secretField] ?? 'none')) !== FALSE) $leaks[] = $secretField;
foreach (array('Generation', 'PasswordHash', 'PasswordScheme', 'Folder', 'Email', 'Confirmed', 'Disabled', $aliceName, $bobName) as $hiddenText) if (strpos($everyText, (string)$hiddenText) !== FALSE) $leaks[] = $hiddenText;
check('& no hash, folder, record name or anything else of a record that is not shown', count($leaks) === 0, implode(', ', $leaks));
$damagedPath = writeScratchFile($AccountLoc.'/Users/'.str_repeat('ab', 16).'.php', '<?php die(); ?>'."\n".'not a record', 0600);
$TestLog = array();
$damagedListing = describeAccountsForAdministrator();
setAside($damagedPath);
check('an account record that cannot be read is left out, counted, & a warning naming it, & the rest are described', $damagedListing[0] === FALSE && count($damagedListing[1]) === 4
  && $damagedListing[2] === 5 && $damagedListing[3] === TRUE && logHolds('WARNING!!! The account recorded at '.$damagedPath.' could not be read, so an administrator\'s page was not shown it.'),
  json_encode($damagedListing).implode("\n", $TestLog));
liftFunctionsInto('Listing', $authenticationCoreFile, array('describeAccountsForAdministrator'), array());
standInFor('Listing', array('listAuthenticationRecords'));
setHooks(array('listAuthenticationRecords' => function ($arguments) { $listed = call_user_func_array('listAuthenticationRecords', $arguments); $listed[str_repeat('cd', 16)] = $GLOBALS['AccountLoc'].'/Users/'.str_repeat('cd', 16).'.php'; return array('answer', $listed); }));
$TestLog = array();
$goneListing = Listing\describeAccountsForAdministrator();
setHooks(array());
check('an account removed after it was listed & before it was read is neither counted nor warned of', $goneListing[0] === TRUE && count($goneListing[1]) === 4 && $goneListing[2] === 4
  && $goneListing[3] === TRUE && !logHolds('WARNING!!!'), json_encode($goneListing).implode("\n", $TestLog));


// Part 6. --account's disable & enable, from v5.1.1, each end every sign in the account had, as a page's do & as -h says.
$bobKeyBefore = signedIn('bob', 'bob password one');
$bobGeneration = (int)(accountOnDisk($bobName)['Generation'] ?? 0);
$TestLog = array();
list ($commandDisabled, $commandPassword) = changeAccountByAdministrator('bob', 'disable');
$commandDisabledGeneration = (int)(accountOnDisk($bobName)['Generation'] ?? 0);
$keyWhileDisabled = signsIn($bobKeyBefore);
list ($commandEnabled) = changeAccountByAdministrator('bob', 'enable');
check('--account --disable moves the account\'s Generation on, so its sign ins end, & --account --enable moves it on again, so none comes back',
  $commandDisabled === TRUE && $commandPassword === '' && $commandDisabledGeneration === $bobGeneration + 1 && $keyWhileDisabled === FALSE && $commandEnabled === TRUE
  && (int)accountOnDisk($bobName)['Generation'] === $bobGeneration + 2 && !signsIn($bobKeyBefore) && empty(accountOnDisk($bobName)['Disabled'])
  && logHolds('WARNING!!! Command line invocation. The account bob was changed by an administrator: disable.') && logHolds('WARNING!!! Command line invocation. The account bob was changed by an administrator: enable.'),
  implode("\n", $TestLog));
$bobKeyAfter = signedIn('bob', 'bob password one');
$bobGeneration = (int)(accountOnDisk($bobName)['Generation'] ?? 0);
changeAccountByAdministrator('bob', 'confirm');
changeAccountByAdministrator('bob', 'admin');
changeAccountByAdministrator('bob', 'user');
check('confirming an account & changing its role at the command line leave its sign ins', (int)accountOnDisk($bobName)['Generation'] === $bobGeneration && signsIn($bobKeyAfter));


// Part 7. The newest warnings & errors in the logfiles this request's account writes. Only this application's logfiles for today &
// yesterday, each a plain file with one name, & only the last of each. Each moment is worked out once, as composeLogEntry() writes one,
// so a minute that turns while the suite runs changes nothing it expects.
$secondsAgo = array();
foreach (array(5, 10, 15, 30, 60, 120, 300, 3600) as $agoSeconds) $secondsAgo[$agoSeconds] = date('F j, Y, g:i a', time() - $agoSeconds);
$today = date('m_d_y');
$yesterday = date('m_d_y', time() - 86400);
$olderDay = date('m_d_y', time() - 3 * 86400);
$webLog = writeScratchFile($LogDir.'/TestApp_Web_0_'.$today.'.txt', 'Op-Act, 00000, '.$secondsAgo[300].', aaaa: ordinary activity'."\n"
  .'WARNING!!! 00001, '.$secondsAgo[300].', aaaa: a web warning five minutes old'."\n".'ERROR!!! 00002, '.$secondsAgo[60].', TestApp-43004, aaaa: a web error a minute old'."\n"
  .'  a line that goes on from the one before'."\n".'WARNING!!! 00003, Unknown Time, No Session: a warning written before the time was'."\n", 0600);
touch($webLog, time() - 30);
$cliLog = writeScratchFile($LogDir.'/TestApp_Cli_0_'.$yesterday.'_'.str_repeat('a1', 9).'.txt', 'WARNING!!! 00000, '.$secondsAgo[120].', bbbb: a command line warning two minutes old'."\n", 0600);
touch($cliLog, time() - 100);
writeScratchFile($LogDir.'/TestApp_Web_0_'.$olderDay.'.txt', 'WARNING!!! 00000, '.$secondsAgo[10].', cccc: three days old by its name'."\n", 0600);
writeScratchFile($LogDir.'/OtherApp_Web_0_'.$today.'.txt', 'WARNING!!! 00000, '.$secondsAgo[10].', cccc: another application'."\n", 0600);
writeScratchFile($LogDir.'/TestApp_Web_0_'.$today.'.txt.old', 'WARNING!!! 00000, '.$secondsAgo[10].', cccc: not a logfile\'s name'."\n", 0600);
writeScratchFile($LogDir.'/TestApp_Web_0_'.$today, 'WARNING!!! 00000, '.$secondsAgo[10].', cccc: not a logfile\'s name either'."\n", 0600);
list ($plainRead, $plainEntries, $plainJudged) = recentLogWarnings(50);
$plainTexts = array();
foreach ($plainEntries as $plainEntry) $plainTexts[] = $plainEntry['Tier'].' | '.$plainEntry['Time'].' | '.$plainEntry['Text'];
check('the warnings & errors of this application\'s logfiles for today & yesterday are handed back newest first, & a time the log could not write last, & nothing else',
  $plainRead === TRUE && $plainJudged === TRUE && $plainTexts === array('error | '.$secondsAgo[60].' | TestApp-43004, aaaa: a web error a minute old',
  'warning | '.$secondsAgo[120].' | bbbb: a command line warning two minutes old', 'warning | '.$secondsAgo[300].' | aaaa: a web warning five minutes old',
  'warning | Unknown Time | No Session: a warning written before the time was'), json_encode($plainTexts));
list ($twoRead, $twoEntries, $twoJudged) = recentLogWarnings(2);
list ($oneRead, $oneEntries) = recentLogWarnings(0);
list ($manyRead, $manyEntries, $manyJudged) = recentLogWarnings(100000);
check('no more are handed back than are asked for, at least one is asked for, & at most 200', count($twoEntries) === 2 && $twoJudged === TRUE && $twoEntries[1]['Text'] === 'bbbb: a command line warning two minutes old'
  && count($oneEntries) === 1 && $oneEntries[0]['Tier'] === 'error' && count($manyEntries) === 4 && $manyJudged === TRUE);
$elsewhere = writeScratchFile($base.'/elsewhere.txt', 'WARNING!!! 00000, '.$secondsAgo[5].', dddd: read through a link'."\n", 0600);
symlink($elsewhere, $LogDir.'/TestApp_Web_1_'.$today.'.txt');
$twiceNamed = writeScratchFile($LogDir.'/TestApp_Web_2_'.$today.'.txt', 'WARNING!!! 00000, '.$secondsAgo[5].', dddd: a file with two names'."\n", 0600);
link($twiceNamed, $base.'/second-name.txt');
posix_mkfifo($LogDir.'/TestApp_Web_3_'.$today.'.txt', 0600);
// The function is lifted a second time into Swap, where a stand-in for fopen() notes every file opened, & opens it.
liftFunctionsInto('Swap', $engineFile, array('recentLogWarnings'), array());
standInFor('Swap', array('fopen'));
$openedPaths = array();
setHooks(array('fopen' => function ($arguments) { $GLOBALS['openedPaths'][] = basename((string)$arguments[0]); return NULL; }));
$startedAt = microtime(TRUE);
list ($oddRead, $oddEntries, $oddJudged) = Swap\recentLogWarnings(50);
$oddTook = microtime(TRUE) - $startedAt;
setHooks(array());
$oddTexts = array();
foreach ($oddEntries as $oddEntry) $oddTexts[] = $oddEntry['Text'];
check('a link, a file with two names & a FIFO named like a logfile are never opened, read or waited on, & say not every logfile was read', $oddRead === FALSE && $oddJudged === TRUE
  && count($oddEntries) === 4 && count(preg_grep('/^dddd:/', $oddTexts)) === 0 && $oddTook < 5 && count($openedPaths) === 2
  && count(preg_grep('/^TestApp_Web_[123]_/', $openedPaths)) === 0, json_encode(array($oddTexts, $openedPaths)));
setAside($LogDir.'/TestApp_Web_1_'.$today.'.txt');
setAside($LogDir.'/TestApp_Web_2_'.$today.'.txt');
setAside($LogDir.'/TestApp_Web_3_'.$today.'.txt');
// A large logfile. Reading begins 128 KiB before its end, which is made to fall exactly where WARNING!!! begins part of the way through a
// line, so what is left of that line reads as a whole warning, & is let go only because reading began part of the way through it.
$bigHead = 'WARNING!!! 00000, '.$secondsAgo[30].', eeee: the start of a large logfile'."\n";
$bigTail = 'WARNING!!! 00900, '.$secondsAgo[30].', eeee: the end of a large logfile'."\n";
$cutLine = 'Op-Act, 00800, '.$secondsAgo[30].', eeee: a line cut in two where reading begins WARNING!!! 00801, '.$secondsAgo[30].', eeee: the second half of a line cut in two'."\n";
$cutAt = strpos($cutLine, 'WARNING!!!');
$fillerLine = 'Op-Act, 00001, '.$secondsAgo[30].', eeee: '.str_repeat('filler ', 12)."\n";
$windowNeeds = 131072 - (strlen($cutLine) - $cutAt) - strlen($bigTail);
$windowFill = str_repeat($fillerLine, (int)floor(($windowNeeds - 1) / strlen($fillerLine)));
$windowFill .= str_repeat('x', $windowNeeds - strlen($windowFill) - 1)."\n";
$bigLog = writeScratchFile($LogDir.'/TestApp_Big_0_'.$today.'.txt', $bigHead.str_repeat($fillerLine, 400).$cutLine.$windowFill.$bigTail, 0600);
touch($bigLog, time() - 20);
list ($bigRead, $bigEntries) = recentLogWarnings(200);
$bigTexts = array();
foreach ($bigEntries as $bigEntry) $bigTexts[] = $bigEntry['Text'];
check('only the last 128 KiB of a logfile are read, & a line reading began part of the way through is let go, even where what is left of it reads as a whole warning',
  $bigRead === TRUE && filesize($bigLog) - 131072 === strlen($bigHead) + 400 * strlen($fillerLine) + $cutAt && in_array('eeee: the end of a large logfile', $bigTexts, TRUE)
  && !in_array('eeee: the start of a large logfile', $bigTexts, TRUE) && count(preg_grep('/second half of a line cut in two/', $bigTexts)) === 0, json_encode(array(filesize($bigLog), $bigTexts)));
$longText = str_repeat('long ', 200);
$oddLog = writeScratchFile($LogDir.'/TestApp_Odd_0_'.$today.'.txt', 'WARNING!!! 00000, '.$secondsAgo[15].', ffff: '.$longText."\n".'WARNING!!! 00001, '.$secondsAgo[15].', ffff: bytes '."\xff\xfe".' that are not UTF-8'."\n", 0600);
touch($oddLog, time() - 10);
list ($oddRead, $oddEntries) = recentLogWarnings(200);
$oddFound = array();
foreach ($oddEntries as $oddEntry) if (strpos($oddEntry['Text'], 'ffff:') === 0) $oddFound[] = $oddEntry['Text'];
check('a line is cut to 500 characters, & bytes that are not UTF-8 are replaced, so a page can show either as text, & of two lines of one minute in one logfile the later is first',
  count($oddFound) === 2 && mb_check_encoding($oddFound[0], 'UTF-8') && strpos($oddFound[0], 'ffff: bytes ') === 0 && mb_strlen($oddFound[1], 'UTF-8') === 500
  && mb_substr($oddFound[1], -1, 1, 'UTF-8') === '…' && strpos($oddFound[1], 'ffff: long long') === 0 && json_encode($oddEntries) !== FALSE, json_encode($oddFound));
// Seventeen logfiles more, each with a warning of one minute, each written a second before the last. With the four above, which were
// written later, the sixteen read are those four & the first twelve of these.
for ($fileNumber = 0; $fileNumber < 17; $fileNumber++) {
  $manyPath = writeScratchFile($LogDir.'/TestApp_Many'.$fileNumber.'_0_'.$today.'.txt', 'WARNING!!! 00000, '.$secondsAgo[3600].', gggg: logfile '.$fileNumber."\n", 0600);
  touch($manyPath, time() - 1000 - $fileNumber); }
list ($manyRead, $manyEntries) = recentLogWarnings(200);
$manyFound = array();
foreach ($manyEntries as $manyEntry) if (strpos($manyEntry['Text'], 'gggg:') === 0) $manyFound[] = $manyEntry['Text'];
check('at most 16 logfiles are read, the ones written last, & of entries of one minute the one in the logfile written last is first', $manyRead === TRUE && count($manyFound) === 12
  && $manyFound[0] === 'gggg: logfile 0' && $manyFound[11] === 'gggg: logfile 11' && !in_array('gggg: logfile 12', $manyFound, TRUE), json_encode($manyFound));
// A logfile swapped for another file between the look at its name & its opening is refused unread, as a stand-in for fopen() opens
// the other file at that moment.
setHooks(array('fopen' => function ($arguments) { return (strpos((string)$arguments[0], '/TestApp_Many0_0_') !== FALSE) ? array('answer', fopen($GLOBALS['elsewhere'], 'rb')) : NULL; }));
list ($swappedRead, $swappedEntries) = Swap\recentLogWarnings(200);
setHooks(array());
$swappedFound = array();
foreach ($swappedEntries as $swappedEntry) $swappedFound[] = $swappedEntry['Text'];
check('a logfile whose name leads to another file once it is opened is refused unread, & says not every logfile was read', $swappedRead === FALSE
  && !in_array('gggg: logfile 0', $swappedFound, TRUE) && in_array('gggg: logfile 1', $swappedFound, TRUE) && count(preg_grep('/^dddd:/', $swappedFound)) === 0, json_encode($swappedFound));
$crowdedLog = writeScratchFile($LogDir.'/TestApp_Crowded_0_'.$today.'.txt', str_repeat('WARNING!!! 00000, '.$secondsAgo[5].', hhhh: one of many'."\n", 250), 0600);
touch($crowdedLog, time() - 5);
list ($crowdedRead, $crowdedEntries, $crowdedJudged) = recentLogWarnings(100000);
check('of more than 200, 200 are handed back however many are asked for', $crowdedRead === TRUE && $crowdedJudged === TRUE && count($crowdedEntries) === 200
  && $crowdedEntries[0]['Text'] === 'hhhh: one of many', (string)count($crowdedEntries));
$keptFolder = $LogDir;
$LogDir = $base.'/LogsThroughALink';
symlink($keptFolder, $LogDir);
$linkedFolder = recentLogWarnings(50);
$LogDir = $base.'/NoLogsHere';
$missingFolder = recentLogWarnings(50);
$LogDir = $keptFolder;
check('a log folder that is a link, or is missing, is never read, & says so', $linkedFolder === array(FALSE, array(), TRUE) && $missingFolder === array(FALSE, array(), TRUE));


// Part 8. At most 1000 accounts are described, & how many there are says there are more. The records are made in an accounts folder of
// their own, as the core writes one.
$keptAccounts = $AccountLoc;
$AccountLoc = makeFolder($base.'/ManyAccounts', 0700);
makeFolder($AccountLoc.'/Users', 0700);
for ($accountNumber = 0; $accountNumber < 1002; $accountNumber++) createAuthenticationRecord($AccountLoc.'/Users/'.hash('sha256', 'many '.$accountNumber).'.php', array('Username' => sprintf('user%04d', $accountNumber),
  'Email' => 'user'.$accountNumber.'@example.com', 'PasswordHash' => 'not a hash', 'PasswordScheme' => 'none', 'Role' => 'user', 'Confirmed' => TRUE, 'Disabled' => FALSE, 'Created' => time(),
  'LastSignIn' => 0, 'Folder' => bin2hex(random_bytes(9)), 'Generation' => 1));
$SignedInAccount = array('Name' => hash('sha256', 'many 0'), 'Username' => 'user0000', 'Role' => 'admin');
$TestLog = array();
list ($manyRead, $manyAccounts, $manyCounted, $manyJudged) = describeAccountsForAdministrator();
$AccountLoc = $keptAccounts;
check('of 1002 accounts, 1000 are described, in the order of their usernames, & 1002 are counted', $manyRead === TRUE && $manyJudged === TRUE && count($manyAccounts) === 1000
  && $manyCounted === 1002 && !logHolds('WARNING!!!') && $manyAccounts[0]['Username'] < $manyAccounts[999]['Username'], json_encode(array(count($manyAccounts), $manyCounted)));

// Part 9. Every page is kept out of a frame of a page of another site, from v5.1.1, beside its opener policy. Both functions are
// lifted into Frame, where a stand-in for header() notes every header sent, & one for headers_sent() says whether something was written.
liftFunctionsInto('Frame', $authenticationCoreFile, array('sendFramingPolicy', 'sendOpenerPolicy'), array());
standInFor('Frame', array('header', 'headers_sent'));
list ($sentHeaders, $somethingWritten) = array(array(), FALSE);
setHooks(array('header' => function ($arguments) { $GLOBALS['sentHeaders'][] = (string)$arguments[0]; return array('answer', NULL); },
  'headers_sent' => function () { return array('answer', $GLOBALS['somethingWritten']); }));
$framingSent = Frame\sendFramingPolicy();
$openerSent = Frame\sendOpenerPolicy();
check('a page is sent Content-Security-Policy frame-ancestors \'self\' & X-Frame-Options SAMEORIGIN, & then its opener policy, & nothing more',
  $framingSent === TRUE && $openerSent === TRUE && $sentHeaders === array('Content-Security-Policy: frame-ancestors \'self\'', 'X-Frame-Options: SAMEORIGIN', 'Cross-Origin-Opener-Policy: same-origin'),
  json_encode($sentHeaders));
list ($sentHeaders, $somethingWritten) = array(array(), TRUE);
$framingSent = Frame\sendFramingPolicy();
$openerSent = Frame\sendOpenerPolicy();
check('where something was written before the headers, neither policy is sent, & each says so', $framingSent === FALSE && $openerSent === FALSE && $sentHeaders === array(),
  json_encode($sentHeaders));
setHooks(array());


// Part 10. A user's own page keeps their interface, language & color in their account, from v5.1.7, with the page's key alone.
// A choice is checked for its shape & nothing else, because whether it is offered is the Page Core's to judge as it draws a page.
$_POST = array('SignInAction' => 'appearance');
$appearanceIsAction = (authenticationInput('SignInAction', 'action') === array('appearance', TRUE));
$usableChoices = $refusedChoices = array();
foreach (array('Default', 'My_Look2', 'pt-BR', 'en', 'night', str_repeat('a', 64)) as $testedChoice) {
  $_POST = array('SignInColor' => $testedChoice);
  if (authenticationInput('SignInColor', 'choice') === array($testedChoice, TRUE)) $usableChoices[] = $testedChoice; }
foreach (array('../Default', 'two words', str_repeat('a', 65), "night\n", '<b>night</b>', 'look.php', '-night', 'night-', "night'", 'ni/ght') as $testedChoice) {
  $_POST = array('SignInColor' => $testedChoice);
  if (authenticationInput('SignInColor', 'choice')[1] !== FALSE) $refusedChoices[] = $testedChoice; }
$_POST = array('SignInColor' => array('night'));
$listChoice = authenticationInput('SignInColor', 'choice');
$_POST = array();
check('appearance is an action a page may send, & a choice is 1 to 64 letters, digits, underscores & dashes that sanitizing leaves as they are', $appearanceIsAction
  && count($usableChoices) === 6 && count($refusedChoices) === 0 && $listChoice === array('', FALSE), json_encode(array($usableChoices, $refusedChoices)));
$sentFields = array();
foreach (array(array(), array('SignInColor' => ''), array('SignInColor' => 'night'), array('SignInColor' => array('night')), array('SignInColor' => '0')) as $testedRequest) {
  $_POST = $testedRequest;
  $sentFields[] = authenticationFieldWasSent('SignInColor'); }
$_POST = array();
check('a field is sent where the request holds it with anything but an empty string, whatever it holds', $sentFields === array(FALSE, FALSE, TRUE, TRUE, TRUE), json_encode($sentFields));
check('an account keeps no choice where its record keeps none, keeps something that is no choice, or keeps no list of them', accountAppearance(array('Username' => 'x')) === array('Interface' => '', 'Language' => '', 'Color' => '')
  && accountAppearance(array('Appearance' => array('Interface' => '../x', 'Language' => array('fr'), 'Color' => 7))) === array('Interface' => '', 'Language' => '', 'Color' => '')
  && accountAppearance(array('Appearance' => 'night')) === array('Interface' => '', 'Language' => '', 'Color' => '') && accountAppearance('not a record') === array('Interface' => '', 'Language' => '', 'Color' => '')
  && accountAppearance(array('Appearance' => array('Color' => 'night', 'Extra' => 'x'))) === array('Interface' => '', 'Language' => '', 'Color' => 'night'));
$erinName = makeAccount('erin', 'erin password one', 'user');
$erinKey = signedIn('erin', 'erin password one');
$TestLog = array();
$colorKept = pageAsks('appearance', array('SignInKey' => $erinKey, 'SignInColor' => 'night'));
$erinRecord = accountOnDisk($erinName);
check('a signed in page keeps a color with its key alone, & the account keeps it, & nothing else of it', ($colorKept['Outcome'] ?? '') === 'appearance-saved'
  && ($erinRecord['Appearance'] ?? NULL) === array('Interface' => '', 'Language' => '', 'Color' => 'night') && logHolds('Op-Act: The account erin keeps the color night for its pages.')
  && recordIsFree($erinName), json_encode(array($colorKept, $erinRecord['Appearance'] ?? NULL)).implode("\n", $TestLog));
$languageKept = pageAsks('appearance', array('SignInKey' => $erinKey, 'SignInLanguage' => 'fr'));
$allKept = pageAsks('appearance', array('SignInKey' => $erinKey, 'SignInInterface' => 'Night', 'SignInLanguage' => 'pt-BR'));
check('a choice the page does not send is kept as it was, & two sent at once are kept together', ($languageKept['Outcome'] ?? '') === 'appearance-saved' && ($allKept['Outcome'] ?? '') === 'appearance-saved'
  && (accountOnDisk($erinName)['Appearance'] ?? NULL) === array('Interface' => 'Night', 'Language' => 'pt-BR', 'Color' => 'night') && signsIn($erinKey), json_encode(accountOnDisk($erinName)['Appearance'] ?? NULL));
$erinBefore = accountTextOnDisk($erinName);
$TestLog = array();
$noneSent = pageAsks('appearance', array('SignInKey' => $erinKey));
$badSent = pageAsks('appearance', array('SignInKey' => $erinKey, 'SignInColor' => 'Not a color!'));
$partBad = pageAsks('appearance', array('SignInKey' => $erinKey, 'SignInColor' => 'dark', 'SignInLanguage' => '../fr'));
$listSent = pageAsks('appearance', array('SignInKey' => $erinKey, 'SignInInterface' => array('Night')));
check('a page that sends no choice, or one that is not a choice beside one that is, is appearance-invalid, & nothing of either is kept', ($noneSent['Outcome'] ?? '') === 'appearance-invalid'
  && ($badSent['Outcome'] ?? '') === 'appearance-invalid' && ($partBad['Outcome'] ?? '') === 'appearance-invalid' && ($listSent['Outcome'] ?? '') === 'appearance-invalid'
  && accountTextOnDisk($erinName) === $erinBefore && !logHolds('WARNING!!!'), json_encode(array($noneSent, $badSent, $partBad, $listSent)));
$noKeySent = pageAsks('appearance', array('SignInColor' => 'dark'));
$strangerKey = pageAsks('appearance', array('SignInKey' => str_repeat('ab', 48), 'SignInColor' => 'dark'));
check('a page that sends no key, or one that signs nobody in, is signed-out, & no account is touched', ($noKeySent['Outcome'] ?? '') === 'signed-out' && ($strangerKey['Outcome'] ?? '') === 'signed-out'
  && accountTextOnDisk($erinName) === $erinBefore, json_encode(array($noKeySent, $strangerKey)));
check('setAccountAppearance() given no choice is appearance-invalid before the key is presented', setAccountAppearance(str_repeat('ab', 48), '', '', '') === 'appearance-invalid'
  && setAccountAppearance($erinKey, '', '../fr', array()) === 'appearance-invalid' && accountTextOnDisk($erinName) === $erinBefore);
liftFunctionsInto('Kept', $authenticationCoreFile, array('setAccountAppearance'), array());
standInFor('Kept', array('lockAuthenticationRecord', 'saveAuthenticationRecord'));
$TestLog = array();
setHooks(array('saveAuthenticationRecord' => function ($arguments) { releaseAuthenticationRecord($arguments[0]); return array('answer', FALSE); }));
$unwrittenAppearance = Kept\setAccountAppearance($erinKey, '', '', 'dark');
check('an appearance that cannot be written is unavailable, is a warning, & the account is as it was', $unwrittenAppearance === 'unavailable' && accountTextOnDisk($erinName) === $erinBefore
  && logHolds('WARNING!!! The appearance erin chose could not be saved, because their account could not be written.') && recordIsFree($erinName), $unwrittenAppearance.implode("\n", $TestLog));
$TestLog = array();
setHooks(array('lockAuthenticationRecord' => function ($arguments) { $locked = call_user_func_array('lockAuthenticationRecord', $arguments); return array('answer', array($locked[0], FALSE, array())); }));
$unreadAppearance = Kept\setAccountAppearance($erinKey, '', '', 'dark');
setHooks(array());
check('& so is one whose record could not be read, which is released', $unreadAppearance === 'unavailable' && accountTextOnDisk($erinName) === $erinBefore
  && logHolds('WARNING!!! The appearance erin chose could not be saved, because their account could not be written.') && recordIsFree($erinName), $unreadAppearance.implode("\n", $TestLog));

// An account an administrator removes takes the folder its files are in with it, &, from v5.1.7, what the Engine keeps beside that folder
// about its workflow, & the record of its encryption keys. Nobody else's is touched. Purple_Team NCR-0070 found the last held by no suite.
$DirSep = DIRECTORY_SEPARATOR;
liftFunctions($managerFile, array('removeAccountByAdministrator'), array());
liftFunctions($engineFile, functionsHeld($engineFile, array('is_dir_empty', 'cleanFolderTree', 'cleanFiles', 'workflowFolderPath')), array('unlink', 'rmdir'));
liftFolderHolds($tree);
$ownFolders = $keyRecords = array();
foreach (array('leaver', 'stayer') as $accountUsername) {
  makeAccount($accountUsername, 'a password long enough '.$accountUsername, 'user');
  $ownFolders[$accountUsername] = rtrim((string)field(accountFolderPath(accountByUsername($accountUsername)[1]), 1), '/');
  writeScratchFile($ownFolders[$accountUsername].'/letter.txt', 'a file of theirs', 0600);
  writeScratchFile(makeFolder(dirname($ownFolders[$accountUsername]).'/.workflow-'.basename($ownFolders[$accountUsername]), 0700).'/status.json', '{"State":"finished"}', 0600);
  $keyRecords[$accountUsername] = authenticationRecordPath('Keys', accountByUsername($accountUsername)[2]);
  makeFolder(dirname($keyRecords[$accountUsername]), 0700);
  writeScratchFile($keyRecords[$accountUsername], 'the record of their keys', 0600); }
$wasRemoved = removeAccountByAdministrator('leaver');
clearstatcache();
$leftInUsers = array_values(array_intersect(scandir($UserLoc), array(basename($ownFolders['leaver']), '.workflow-'.basename($ownFolders['leaver']), basename($ownFolders['stayer']), '.workflow-'.basename($ownFolders['stayer']))));
sort($leftInUsers);
$expectedLeft = array(basename($ownFolders['stayer']), '.workflow-'.basename($ownFolders['stayer']));
sort($expectedLeft);
check('an account that is removed takes its files & what is kept about its workflow with it, & nobody else\'s', $wasRemoved === TRUE && accountByUsername('leaver')[0] === FALSE && $leftInUsers === $expectedLeft && is_file($ownFolders['stayer'].'/letter.txt') && is_file(dirname($ownFolders['stayer']).'/.workflow-'.basename($ownFolders['stayer']).'/status.json'),
  json_encode(array($wasRemoved, $leftInUsers)).' '.implode(' | ', $TestLog));
check('& the record of its encryption keys, & nobody else\'s', $keyRecords['leaver'] !== $keyRecords['stayer'] && !file_exists($keyRecords['leaver']) && is_file($keyRecords['stayer']) && !logHolds('could not be taken away from'),
  json_encode($keyRecords).' '.implode(' | ', $TestLog));

finish('test_administration');
