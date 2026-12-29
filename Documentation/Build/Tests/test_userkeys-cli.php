<?php
// HRProprietary Engine v5.1.0. The unit suite of the encryption keys the Authentication Core keeps for each user, from v5.1.0, held
// to every rule ABOUT_AUTHENTICATION.txt & ABOUT_ENCRYPTION.txt say they have. From v5.1.0 it holds the core to what --Recovery Keys--
// says, as TestRecoveryKeys stands in for it: offered, required, forbidden & a value that is none of the three. From v5.1.0 it holds
// the core to the terms of service & the privacy policy an administrator may ask a user to agree to, as TestTermsFile, TestPrivacyFile,
// TestRequireAgreement & TestAgreeAgain stand in for them, in Part 10.
// From v5.1.5 it holds the core to the limit on attempts, in Part 13, to what an attempt that did not fail takes back, & to an attempt
// whose record cannot be opened, which is refused. From v5.1.5 it holds the core to a trade asked again & to a pass for an upload, in
// Part 14, with each upload's $_FILES & REQUEST_TIME_FLOAT made up here, & to a pass given before its account is disabled or takes a new
// password, which signs nothing in. From v5.1.7 it holds the core to a pass that keeps the keys its sign in keeps, in Part 15, & to the
// limit on attempts for the password a signed in page gives again, which checkSignInPassword() counts, in Part 16, as Part 13 holds
// signing in, & to a wrong password that takes as long to refuse whatever the account keeps, in Part 17.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_userkeys-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// It lifts every function of the tree's own Resources/Engine/Cores/authenticationCore.php that keeps an account, signs it in, changes its
// password & keeps its keys, & the functions they call out of the tree's kernel, Engine, Environment Core & Encryption Core. Nothing of any
// is copied into this file. Those that remove or rename are lifted with unlink & rename named as calls this suite expects, & every path
// they are handed is beneath the scratch folder.
// It makes an accounts folder & a users folder in the scratch folder, registers accounts, signs them in & out, exchanges their keys, changes
// & resets their passwords & makes & uses their recovery keys, as a page asks, & reads every record they leave. Each key it is handed back is
// opened again here with sodium alone, from what ABOUT_ENCRYPTION.txt says, so a fault the core's two halves share is still caught.
// The Storage Core is not lifted. storageUserLevelIsOffered() stands in for it, & says what TestUserLevel says.
// It removes nothing itself. What the core removes is what it made, beneath the scratch folder.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
$authenticationCoreFile = $tree.'/Resources/Engine/Cores/authenticationCore.php';
$encryptionCoreFile = $tree.'/Resources/Engine/Cores/encryptionCore.php';
if (!is_file($authenticationCoreFile) or !is_file($encryptionCoreFile)) testStop($tree.' has no Authentication Core or no Encryption Core. This suite tests the keys they keep, from v5.1.0.');
requireExtension('sodium', 'a user\'s key is made of it');
requireExtension('mbstring', 'the Authentication Core counts the characters of a password with it');

// What the kernel, the Engine & the application would have set before the Authentication Core was loaded.
$EnableMemoryProtection = TRUE;
$Verbose = TRUE;
$LogFile = '';
$CoreLoaded = TRUE;
$EngineApplicationName = 'TestApp';
$EngineEnableAuthentication = TRUE;
$SecretKey = bin2hex(random_bytes(32));
$base = makeFolder(scratchPath('userkeys'), 0700);
$AccountLoc = makeFolder($base.'/Accounts', 0700);
$UserLoc = makeFolder($base.'/Users', 0700);
$TestAuthenticationOn = TRUE;
$TestRequireConfirmation = FALSE;
$TestRecoveryKeys = 'offered';
$TestTermsFile = $TestPrivacyFile = '';
$TestRequireAgreement = FALSE;
$TestAgreeAgain = TRUE;
$EngineSettingNames = array('EnableAuthentication' => 'TestAuthenticationOn', 'AccountLocation' => 'AccountLoc', 'UserLocation' => 'UserLoc', 'RequireEmailConfirmation' => 'TestRequireConfirmation',
  'RecoveryKeys' => 'TestRecoveryKeys', 'TermsOfServiceFile' => 'TestTermsFile', 'PrivacyPolicyFile' => 'TestPrivacyFile', 'RequireAgreement' => 'TestRequireAgreement',
  'RequireAgreementAgain' => 'TestAgreeAgain');
$_SERVER['REMOTE_ADDR'] = '192.0.2.10';

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'printableText', 'applicationSetting', 'sanitizeString', 'sanitize', 'redeclare',
  'webServerAccountNumbers', 'findAccountDatabaseEntry'), array());
liftFunctions($tree.'/Resources/Engine/engine.php', array('authenticationIsOn'), array());
liftFunctions($tree.'/Resources/Engine/Cores/environmentCore.php', array('engineApplicationName', 'engineApplicationSlug'), array());
liftFunctions($encryptionCoreFile, array('encryptionFormat', 'encryptionIsAvailable', 'shredEncryptionBytes', 'dataKeyId', 'userKeysAreAvailable', 'userKeyCost', 'makeUserKey', 'passwordWrapKey', 'wrapUserKey',
  'unwrapUserKey', 'recoveryKeyText', 'makeRecoveryKey', 'readRecoveryKey', 'sealUserKey', 'openSealedUserKey', 'wrapKeyRing', 'openKeyRing'), array());
liftFunctions($authenticationCoreFile, array('authenticationSettings', 'authenticationInput', 'accountUsernameIsUsable', 'accountAddressIsUsable', 'requestAddress', 'authenticationFolder',
  'authenticationRecordText', 'parseAuthenticationRecord', 'authenticationRecordPath', 'readAuthenticationRecord', 'lockAuthenticationRecord', 'saveAuthenticationRecord',
  'releaseAuthenticationRecord', 'accountsSalt', 'accountRecordName', 'accountBcryptCost', 'hashAccountPassword', 'unknownAccountHash', 'verifyAccountPassword', 'attemptIsAllowed', 'recordFailedAttempt',
  'claimAttempt', 'withdrawAttempt', 'forgetFailedAttempts', 'emailCoreIsLoaded', 'accountByUsername', 'keepAccountCode', 'issueAccountCode', 'checkAccountCode', 'sendAccountCode', 'registerAccount', 'resetAccountPassword',
  'signInFingerprint', 'startSignIn', 'signInAccount', 'signInIsLive', 'presentSignInKey', 'sendAccountNotice', 'changeAccountPassword', 'accountFolderPath', 'answerAuthenticationAction',
  'confirmAccount', 'resendAccountCode', 'requestAccountRecovery', 'accountFileLifetimes', 'setAccountFileLifetime', 'requestAddressChange', 'confirmAddressChange',
  'accountKeysAreUsable', 'accountKeysAreOffered', 'emptyAccountKeys', 'accountKeysAreWhole', 'readAccountKeys', 'accountKeyIds', 'settleAccountKeys', 'openAccountKeys', 'rewrapAccountKeys',
  'lockKeysOfAccount', 'keepSignInKeys', 'exchangeKeyRing', 'signedInUserKeys', 'checkSignInPassword', 'checkKeyPassword', 'makeAccountRecoveryKey', 'unlockAccountKeys', 'readRecoveryKeySetting', 'recoveryKeyPolicy',
  'describeRecoveryKeys', 'readAgreementDocument', 'agreementDocuments', 'judgeAgreement', 'webAccountMayReadDocument', 'describeAgreement', 'tradeSecret', 'passKeyRing', 'issueUploadPass',
  'requestCarriesUpload', 'spendUploadPass', 'authenticationFieldWasSent', 'appearanceChoiceIsUsable', 'accountAppearance', 'setAccountAppearance'), array());
liftFunctions($authenticationCoreFile, array('createAuthenticationRecord', 'removeAuthenticationRecord', 'spendAccountCode', 'exchangeSignInKey', 'signOutKey', 'writeAccountKeys', 'removeAccountKeys'),
  array('unlink', 'rename'));

// Stands in for the Storage Core, which says whether a library is at the user level, so an account is given a key as it signs in.
$TestUserLevel = TRUE;
function storageUserLevelIsOffered() {
  return ($GLOBALS['TestUserLevel'] === TRUE); }

// Says whether the log holds a line that holds the text named.
function logHolds($expectedText) {
  foreach ((array)$GLOBALS['TestLog'] as $logLine) if (strpos($logLine, $expectedText) !== FALSE) return TRUE;
  return FALSE; }

// Makes an account that may sign in at once, as an administrator's --account --add would, & hands back its record name.
function makeAccount($accountUsername, $accountPassword) {
  $registered = registerAccount($accountUsername, $accountUsername.'@example.com', $accountPassword);
  list ($accountWasFound, $accountRecord, $accountName) = accountByUsername($accountUsername);
  if ($registered !== 'registered-ready' or !$accountWasFound) testStop('The account '.$accountUsername.' could not be made: '.$registered.'.');
  return $accountName; }

// Signs an account in as a page does, & hands back what happened & the key the page is handed.
function signIn($accountUsername, $accountPassword) {
  forgetFailedAttempts('signin', requestAddress());
  return signInAccount($accountUsername, $accountPassword); }

// Asks for the keys a page's sign in keeps, as a request a library answers asks, with the key the page holds.
function keysFor($signInKey) {
  $_POST = array('SignInKey' => $signInKey);
  $handedBack = signedInUserKeys();
  $_POST = array();
  return $handedBack; }

// Reads the record of an account's keys as it is on the disk, without the core.
function keysOnDisk($accountName) {
  $keyText = @file_get_contents($GLOBALS['AccountLoc'].'/Keys/'.$accountName.'.php');
  if (!is_string($keyText)) return NULL;
  $keyRecord = json_decode(substr($keyText, strpos($keyText, "\n") + 1), TRUE);
  return is_array($keyRecord) ? $keyRecord : NULL; }

// Reads a sign in's record as it is on the disk, without the core.
function signInOnDisk($signInKey) {
  $signInText = @file_get_contents($GLOBALS['AccountLoc'].'/SignIns/'.substr($signInKey, 0, 32).'.php');
  if (!is_string($signInText)) return NULL;
  $signInRecord = json_decode(substr($signInText, strpos($signInText, "\n") + 1), TRUE);
  return is_array($signInRecord) ? $signInRecord : NULL; }

// Opens a wrapped key with sodium alone, as ABOUT_ENCRYPTION.txt describes a wrap: a nonce of 24 bytes & the key sealed with
// XChaCha20-Poly1305 under Argon2id of the password & the salt, at the cost the record names, with the key's identifier bound to the seal.
function unwrapIndependently($wrapText, $keyId, $accountPassword, $keySalt, $keyCost) {
  if (!is_string($wrapText) or strlen($wrapText) !== 144 or !is_string($keySalt) or strlen($keySalt) !== 32) return NULL;
  list ($costOps, $costMemory) = explode(':', (string)$keyCost);
  $wrapKey = sodium_crypto_pwhash(32, $accountPassword, hex2bin($keySalt), (int)$costOps, (int)$costMemory, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
  $opened = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr(hex2bin($wrapText), 24), 'HRProprietary user key 1|'.$keyId, substr(hex2bin($wrapText), 0, 24), $wrapKey);
  return is_string($opened) ? $opened : NULL; }

// Finds every file beneath a folder that holds the text named, so a check can say a secret was written nowhere.
function filesHolding($folderPath, $soughtText) {
  $holding = array();
  $walker = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folderPath, FilesystemIterator::SKIP_DOTS));
  foreach ($walker as $walkedFile) if ($walkedFile->isFile() && strpos((string)file_get_contents($walkedFile->getPathname()), $soughtText) !== FALSE) $holding[] = $walkedFile->getPathname();
  return $holding; }


// Part 1. The record of an account's keys. It is kept apart from the account, written whole or not at all, & one that is not whole is never
// written over, because it may hold the only copy of a key.
$emptyKeys = emptyAccountKeys();
check('an account with no key has a record with no salt, no key & no recovery key', $emptyKeys === array('KeySalt' => '', 'KeyCost' => '', 'PreviousSalt' => '', 'PreviousCost' => '', 'Keys' => array(), 'Recovery' => '')
  && accountKeysAreWhole($emptyKeys) === TRUE);
list ($wholeMade, $wholeKey, $wholeId) = makeUserKey();
$wholeRecord = array('KeySalt' => str_repeat('ab', 16), 'KeyCost' => userKeyCost(), 'PreviousSalt' => '', 'PreviousCost' => '', 'Keys' => array(array('Id' => $wholeId, 'Wrap' => str_repeat('0', 144), 'Previous' => '', 'Seal' => '')), 'Recovery' => '');
$notWhole = array('a field it does not write' => array_merge($wholeRecord, array('Extra' => '')), 'its fields in another order' => array_reverse($wholeRecord, TRUE),
  'a wrap without its salt' => array_merge($wholeRecord, array('KeySalt' => '', 'KeyCost' => '')), 'a salt without its cost' => array_merge($wholeRecord, array('KeyCost' => '')),
  'a previous wrap without its salt' => array_merge($wholeRecord, array('Keys' => array(array('Id' => $wholeId, 'Wrap' => '', 'Previous' => str_repeat('0', 144), 'Seal' => '')))),
  'one key twice' => array_merge($wholeRecord, array('Keys' => array($wholeRecord['Keys'][0], $wholeRecord['Keys'][0]))),
  'a wrap in capitals' => array_merge($wholeRecord, array('Keys' => array(array('Id' => $wholeId, 'Wrap' => str_repeat('A', 144), 'Previous' => '', 'Seal' => '')))),
  'a seal cut short' => array_merge($wholeRecord, array('Keys' => array(array('Id' => $wholeId, 'Wrap' => str_repeat('0', 144), 'Previous' => '', 'Seal' => str_repeat('0', 158))))),
  'a recovery key that is not 32 bytes' => array_merge($wholeRecord, array('Recovery' => str_repeat('0', 62))), 'a key that is a list' => array_merge($wholeRecord, array('Keys' => array(array($wholeId, '', '', '')))),
  'more than 64 keys' => array_merge($wholeRecord, array('Keys' => array_map(function ($keyNumber) { return array('Id' => sprintf('%016x', $keyNumber), 'Wrap' => str_repeat('0', 144), 'Previous' => '',
    'Seal' => ''); }, range(1, 65)))));
$wronglyWhole = array();
foreach ($notWhole as $notWholeName => $notWholeRecord) if (accountKeysAreWhole($notWholeRecord) !== FALSE) $wronglyWhole[] = $notWholeName;
check('a record is whole only where it holds exactly what the core writes', accountKeysAreWhole($wholeRecord) === TRUE && count($wronglyWhole) === 0, implode(', ', $wronglyWhole));
$aliceName = makeAccount('alice', 'alice password one');
check('an account that never had a key reads as one with none, & reading makes nothing', readAccountKeys($aliceName) === array(TRUE, $emptyKeys) && keysOnDisk($aliceName) === NULL);
check('a record is written whole, private & under the account\'s own name, & nothing is left beside it', writeAccountKeys($aliceName, $wholeRecord) === TRUE && keysOnDisk($aliceName) === $wholeRecord
  && readAccountKeys($aliceName) === array(TRUE, $wholeRecord) && (fileperms($AccountLoc.'/Keys/'.$aliceName.'.php') & 0777) === 0600 && count(glob($AccountLoc.'/Keys/*.part')) === 0);
check('a record that is not whole is never written', writeAccountKeys($aliceName, $notWhole['a wrap without its salt']) === FALSE && keysOnDisk($aliceName) === $wholeRecord && count(glob($AccountLoc.'/Keys/*.part')) === 0);
writeScratchFile($AccountLoc.'/Keys/'.$aliceName.'.php', '<?php die(\'ERROR!!! Engine-35000, A record cannot be loaded directly!\'.PHP_EOL); ?>'."\n".'{"KeySalt":"damaged"}'."\n", 0600);
$GLOBALS['TestLog'] = array();
$damagedRead = readAccountKeys($aliceName);
list ($damagedOutcome, $damagedKey) = signIn('alice', 'alice password one');
check('a record that cannot be read whole is error 43004, & the account signs in without keys, & the record is never written over', $damagedRead === array(FALSE, $emptyKeys)
  && logHolds('ERROR!!! 43004, The encryption keys of an account, at '.$AccountLoc.'/Keys/'.$aliceName.'.php, cannot be read') && $damagedOutcome === 'signed-in'
  && keysFor($damagedKey)[3] === 'no-keys' && (string)file_get_contents($AccountLoc.'/Keys/'.$aliceName.'.php') === '<?php die(\'ERROR!!! Engine-35000, A record cannot be loaded directly!\'.PHP_EOL); ?>'."\n".'{"KeySalt":"damaged"}'."\n",
  implode("\n", $GLOBALS['TestLog']));
check('& taking an account\'s keys away leaves no record of them', removeAccountKeys($aliceName) === TRUE && !file_exists($AccountLoc.'/Keys/'.$aliceName.'.php') && removeAccountKeys($aliceName) === TRUE);


// Part 2. Signing in. Where a library is at the user level, an account is given a key as it signs in, wrapped under its password, & the sign in
// keeps it for the page that holds its key, & for nothing else.
$TestUserLevel = FALSE;
$bobName = makeAccount('bob', 'bob password one');
list ($quietOutcome, $quietKey) = signIn('bob', 'bob password one');
check('where no library is at the user level, an account with no key is given none, & its sign in keeps none', $quietOutcome === 'signed-in' && keysOnDisk($bobName) === NULL
  && (string)(signInOnDisk($quietKey)['KeyRing'] ?? '') === '' && keysFor($quietKey) === array(FALSE, array(), (string)accountByUsername('bob')[1]['Folder'], 'no-keys'));
$TestUserLevel = TRUE;
list ($firstOutcome, $firstSignIn) = signIn('bob', 'bob password one');
$bobKeys = keysOnDisk($bobName);
$bobKeyId = (string)($bobKeys['Keys'][0]['Id'] ?? '');
$bobKey = unwrapIndependently((string)($bobKeys['Keys'][0]['Wrap'] ?? ''), $bobKeyId, 'bob password one', (string)($bobKeys['KeySalt'] ?? ''), (string)($bobKeys['KeyCost'] ?? ''));
$bobFolder = (string)accountByUsername('bob')[1]['Folder'];
check('where one is, the account is given a key as it signs in, wrapped under its password with a salt of its own & libsodium\'s interactive cost, with nothing else kept but its identifier',
  $firstOutcome === 'signed-in' && is_array($bobKeys) && count($bobKeys['Keys']) === 1 && strlen((string)$bobKey) === 32 && dataKeyId((string)$bobKey) === $bobKeyId && $bobKeys['Keys'][0]['Seal'] === ''
  && $bobKeys['Keys'][0]['Previous'] === '' && $bobKeys['KeyCost'] === SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE.':'.SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE && $bobKeys['Recovery'] === ''
  && $bobKeys['PreviousSalt'] === '' && strpos((string)file_get_contents($AccountLoc.'/Users/'.$bobName.'.php'), $bobKeyId) === FALSE, json_encode($bobKeys));
check('the sign in keeps the key for the page that holds its key, & hands it to that page\'s requests alone', keysFor($firstSignIn) === array(TRUE, array($bobKeyId => $bobKey), $bobFolder, '')
  && keysFor($quietKey) === array(FALSE, array(), $bobFolder, 'no-keys') && keysFor(substr($firstSignIn, 0, 32).bin2hex(random_bytes(32)))[3] === 'signed-out' && keysFor('nonsense')[3] === 'signed-out');
check('nothing on the disk holds the key, or anything the page holds, so a copy of the accounts folder opens nothing', count(filesHolding($AccountLoc, bin2hex((string)$bobKey))) === 0
  && count(filesHolding($AccountLoc, (string)$bobKey)) === 0 && count(filesHolding($AccountLoc, substr($firstSignIn, 32))) === 0);
list ($secondOutcome, $secondSignIn) = signIn('bob', 'bob password one');
check('signing in again opens the key it has, & gives it no other', $secondOutcome === 'signed-in' && count(keysOnDisk($bobName)['Keys']) === 1 && keysFor($secondSignIn)[1] === array($bobKeyId => $bobKey));
list ($exchangeOutcome, $exchangedKey) = exchangeSignInKey($secondSignIn);
check('an exchange hands the keys on to the new key, & the key before it keeps them for its grace', $exchangeOutcome === 'exchanged' && keysFor($exchangedKey)[1] === array($bobKeyId => $bobKey)
  && keysFor($secondSignIn)[1] === array($bobKeyId => $bobKey) && (string)signInOnDisk($exchangedKey)['KeyRing'] !== (string)signInOnDisk($exchangedKey)['PreviousKeyRing']);
$ringBeforeKeeping = (string)signInOnDisk($exchangedKey)['KeyRing'];
check('keys handed to a sign in through the key before it are kept for that key alone, & the key now keeps the ring it had', keepSignInKeys($secondSignIn, array($bobKeyId => $bobKey)) === TRUE
  && (string)signInOnDisk($exchangedKey)['KeyRing'] === $ringBeforeKeeping && keysFor($exchangedKey)[1] === array($bobKeyId => $bobKey) && keysFor($secondSignIn)[1] === array($bobKeyId => $bobKey));
list ($nextOutcome, $nextKey) = exchangeSignInKey($exchangedKey);
check('a key two exchanges old has no keys, because it signs nothing in', $nextOutcome === 'exchanged' && keysFor($nextKey)[1] === array($bobKeyId => $bobKey) && keysFor($secondSignIn)[3] === 'signed-out');
$damagedSignIn = signInOnDisk($nextKey);
$lockedSignIn = lockAuthenticationRecord($AccountLoc.'/SignIns/'.substr($nextKey, 0, 32).'.php', FALSE);
$damagedSignIn['KeyRing'] = substr((string)$damagedSignIn['KeyRing'], 0, -2).((substr((string)$damagedSignIn['KeyRing'], -2) === '00') ? '01' : '00');
saveAuthenticationRecord($lockedSignIn[0], $damagedSignIn);
$GLOBALS['TestLog'] = array();
$damagedKeys = keysFor($nextKey);
list ($damagedExchange, $afterDamage) = exchangeSignInKey($nextKey);
check('keys a sign in keeps that were changed open nothing, are a warning, & are let go at the next exchange, so the page is asked to sign in again', $damagedKeys === array(FALSE, array(), $bobFolder, 'no-keys')
  && logHolds('WARNING!!! The encryption keys the sign in of bob keeps could not be opened') && $damagedExchange === 'exchanged' && (string)signInOnDisk($afterDamage)['KeyRing'] === ''
  && logHolds('WARNING!!! The encryption keys a sign in kept could not be opened as its key was exchanged'), implode("\n", $GLOBALS['TestLog']));


// Part 3. Changing a password. Every key is wrapped under the new password before the account takes it, & keeps its wrap under the old one
// until a sign in sees the change through, so a change cut short at any moment loses no key.
list ($changeOutcome, $changeIsJudged) = changeAccountPassword($firstSignIn, 'bob password one', 'bob password two');
$changedKeys = keysOnDisk($bobName);
check('a new password wraps every key under a new salt, keeps the old wrap beside it, & ends every sign in', $changeOutcome === 'password-changed' && $changeIsJudged === TRUE
  && $changedKeys['KeySalt'] !== $bobKeys['KeySalt'] && $changedKeys['PreviousSalt'] === $bobKeys['KeySalt'] && $changedKeys['Keys'][0]['Previous'] === $bobKeys['Keys'][0]['Wrap']
  && unwrapIndependently($changedKeys['Keys'][0]['Wrap'], $bobKeyId, 'bob password two', $changedKeys['KeySalt'], $changedKeys['KeyCost']) === $bobKey && keysFor($firstSignIn)[3] === 'signed-out', json_encode($changedKeys));
list ($newPasswordOutcome, $newPasswordKey) = signIn('bob', 'bob password two');
$seenThroughKeys = keysOnDisk($bobName);
check('the first sign in with the new password opens the same key & lets the old wrap go', $newPasswordOutcome === 'signed-in' && keysFor($newPasswordKey)[1] === array($bobKeyId => $bobKey)
  && $seenThroughKeys['PreviousSalt'] === '' && $seenThroughKeys['Keys'][0]['Previous'] === '' && $seenThroughKeys['Keys'][0]['Wrap'] === $changedKeys['Keys'][0]['Wrap'], json_encode($seenThroughKeys));
list ($halfRecord, $halfIsJudged) = rewrapAccountKeys($seenThroughKeys, 'bob password two', 'bob password three');
if (!$halfIsJudged or !writeAccountKeys($bobName, $halfRecord)) testStop('A change of password cut short could not be made.');
list ($cutShortOutcome, $cutShortKey) = signIn('bob', 'bob password two');
$recoveredKeys = keysOnDisk($bobName);
check('a change cut short after the keys were wrapped & before the account took the new password leaves the key opening under the password the account kept, which is wrapped again under it alone',
  $cutShortOutcome === 'signed-in' && keysFor($cutShortKey)[1] === array($bobKeyId => $bobKey) && $recoveredKeys['PreviousSalt'] === '' && $recoveredKeys['KeySalt'] !== $halfRecord['KeySalt']
  && unwrapIndependently($recoveredKeys['Keys'][0]['Wrap'], $bobKeyId, 'bob password two', $recoveredKeys['KeySalt'], $recoveredKeys['KeyCost']) === $bobKey
  && unwrapIndependently($recoveredKeys['Keys'][0]['Wrap'], $bobKeyId, 'bob password three', $recoveredKeys['KeySalt'], $recoveredKeys['KeyCost']) === NULL, json_encode($recoveredKeys));
$keptKeyText = (string)file_get_contents($AccountLoc.'/Keys/'.$bobName.'.php');
writeScratchFile($AccountLoc.'/Keys/'.$bobName.'.php', 'not a record', 0600);
$GLOBALS['TestLog'] = array();
list ($unreadChange) = changeAccountPassword($cutShortKey, 'bob password two', 'bob password four');
writeScratchFile($AccountLoc.'/Keys/'.$bobName.'.php', $keptKeyText, 0600);
check('a password is not changed where the keys cannot be wrapped under the new one, & that is a warning', $unreadChange === 'unavailable' && signIn('bob', 'bob password two')[0] === 'signed-in'
  && logHolds('WARNING!!! The password of bob was not changed, because their encryption keys could not be wrapped under the new one.'), implode("\n", $GLOBALS['TestLog']));


// Part 4. A recovery key. Its user makes it with their password, is handed its text once, & the account keeps only its public half.
list ($bobSignedIn, $bobSignInKey) = signIn('bob', 'bob password two');
list ($wrongRecoveryOutcome) = makeAccountRecoveryKey($bobSignInKey, 'not bob\'s password');
list ($recoveryOutcome, $recoveryText, $recoveryIsJudged) = makeAccountRecoveryKey($bobSignInKey, 'bob password two');
$sealedKeys = keysOnDisk($bobName);
list ($recoveryRead, $recoverySecret, $recoveryPublic) = readRecoveryKey($recoveryText);
check('a recovery key needs the password, seals every key the password opens for itself, & leaves only its public half & the seals on the disk', $wrongRecoveryOutcome === 'credentials-wrong'
  && $recoveryOutcome === 'recovery-made' && $recoveryIsJudged === TRUE && $recoveryRead === TRUE && $sealedKeys['Recovery'] === $recoveryPublic
  && sodium_crypto_box_seal_open(hex2bin($sealedKeys['Keys'][0]['Seal']), sodium_crypto_box_keypair_from_secretkey_and_publickey($recoverySecret, hex2bin($recoveryPublic))) === $bobKey
  && count(filesHolding($base, str_replace('-', '', $recoveryText))) === 0 && count(filesHolding($base, $recoveryText)) === 0 && count(filesHolding($base, bin2hex($recoverySecret))) === 0, json_encode($sealedKeys));
$_POST = array('SignInKey' => $bobSignInKey, 'SignInPassword' => 'bob password two');
$madeReply = answerAuthenticationAction('recovery-make');
$_POST = array('SignInKey' => $bobSignInKey, 'SignInPassword' => 'bob password two', 'SignInNewPassword' => 'short');
$otherReply = answerAuthenticationAction('password');
$_POST = array();
list ($pageRecoveryRead, $pageRecoverySecret, $pageRecoveryPublic) = readRecoveryKey((string)($madeReply['RecoveryKey'] ?? ''));
check('a page that asks for a recovery key is handed its text in the reply, which no other reply carries, & a new one takes the place of the one before for every key the password opens',
  field($madeReply, 'Outcome') === 'recovery-made' && $pageRecoveryRead === TRUE && keysOnDisk($bobName)['Recovery'] === $pageRecoveryPublic && !isset($otherReply['RecoveryKey'])
  && openSealedUserKey(keysOnDisk($bobName)['Keys'][0]['Seal'], $recoverySecret, $recoveryPublic, $bobKeyId) === array(FALSE, ''), json_encode(array_keys($madeReply)));
$recoveryText = (string)$madeReply['RecoveryKey'];
list ($recoveryRead, $recoverySecret, $recoveryPublic) = readRecoveryKey($recoveryText);
// A recovery key made while a change of password is cut short seals the keys the password the account kept opens by their wrap before too.
list ($halfAgain, $halfAgainJudged) = rewrapAccountKeys(keysOnDisk($bobName), 'bob password two', 'bob password five');
if (!$halfAgainJudged or !writeAccountKeys($bobName, $halfAgain)) testStop('A change of password cut short could not be made.');
list ($halfMadeOutcome, $halfMadeText) = makeAccountRecoveryKey($bobSignInKey, 'bob password two');
list ($halfMadeRead, $halfMadeSecret, $halfMadePublic) = readRecoveryKey($halfMadeText);
check('a recovery key made while a change of password is cut short seals each key the password the account kept opens only by its wrap before',
  $halfMadeOutcome === 'recovery-made' && openSealedUserKey(keysOnDisk($bobName)['Keys'][0]['Seal'], $halfMadeSecret, $halfMadePublic, $bobKeyId) === array(TRUE, $bobKey)
  && keysOnDisk($bobName)['Keys'][0]['Previous'] !== '', json_encode(keysOnDisk($bobName)));
list ($recoveryText, $recoveryRead, $recoverySecret, $recoveryPublic) = array($halfMadeText, $halfMadeRead, $halfMadeSecret, $halfMadePublic);
list ($settledOutcome) = signIn('bob', 'bob password two');
if ($settledOutcome !== 'signed-in' or keysOnDisk($bobName)['PreviousSalt'] !== '') testStop('The change cut short was not seen through.');


// Part 5. A password reset locks every key, because the old password may be what was lost or learned, & keeps each seal for the recovery key.
list ($codeWasKept, $recoverCode) = issueAccountCode($bobName, 'recover', 1800);
$GLOBALS['TestLog'] = array();
$resetOutcome = resetAccountPassword('bob', $recoverCode, 'bob password reset');
$lockedKeys = keysOnDisk($bobName);
check('a reset lets go of every wrap & salt, keeps every seal & the recovery key, & is a warning', $resetOutcome === 'reset-done' && $lockedKeys['KeySalt'] === '' && $lockedKeys['PreviousSalt'] === ''
  && $lockedKeys['Keys'][0]['Wrap'] === '' && $lockedKeys['Keys'][0]['Previous'] === '' && $lockedKeys['Keys'][0]['Seal'] !== '' && $lockedKeys['Recovery'] === $recoveryPublic
  && accountKeyIds($lockedKeys) === array(array($bobKeyId), array($bobKeyId))
  && logHolds('WARNING!!! The encryption keys of bob were locked with their new password'), json_encode($lockedKeys).implode("\n", $GLOBALS['TestLog']));
$TestUserLevel = FALSE;
list ($quietResetOutcome) = signIn('bob', 'bob password reset');
$TestUserLevel = TRUE;
check('where no library is at the user level, an account whose every key is locked is given no new one', $quietResetOutcome === 'signed-in' && count(keysOnDisk($bobName)['Keys']) === 1
  && keysOnDisk($bobName)['Keys'][0]['Wrap'] === '', json_encode(keysOnDisk($bobName)));
list ($afterResetOutcome, $afterResetKey) = signIn('bob', 'bob password reset');
$afterResetKeys = keysOnDisk($bobName);
$newBobId = (string)$afterResetKeys['Keys'][0]['Id'];
list ($afterResetOpened, $afterResetRing) = keysFor($afterResetKey);
check('signing in after a reset gives the account a new key, put first & sealed for the recovery key at once, & keeps the locked one listed as locked', $afterResetOutcome === 'signed-in'
  && count($afterResetKeys['Keys']) === 2 && $newBobId !== $bobKeyId && $afterResetKeys['Keys'][1]['Id'] === $bobKeyId && $afterResetKeys['Keys'][1]['Wrap'] === ''
  && $afterResetOpened === TRUE && array_keys($afterResetRing) === array($newBobId)
  && openSealedUserKey($afterResetKeys['Keys'][0]['Seal'], $recoverySecret, $recoveryPublic, $newBobId) === array(TRUE, $afterResetRing[$newBobId])
  && accountKeyIds($afterResetKeys) === array(array($newBobId, $bobKeyId), array($bobKeyId)), json_encode($afterResetKeys));


// Part 6. Unlocking. The recovery key opens what it sealed, the password wraps it again, & the page's sign in keeps it at once.
list ($mistypedOutcome) = unlockAccountKeys($afterResetKey, substr($recoveryText, 0, -1).(substr($recoveryText, -1) === '0' ? '1' : '0'), 'bob password reset');
list ($strangeOutcome) = unlockAccountKeys($afterResetKey, makeRecoveryKey()[1], 'bob password reset');
list ($noPasswordOutcome) = unlockAccountKeys($afterResetKey, $recoveryText, 'not the password');
check('a recovery key that is mistyped or is another one unlocks nothing, & the password is still needed', $mistypedOutcome === 'recovery-wrong' && $strangeOutcome === 'recovery-wrong'
  && $noPasswordOutcome === 'credentials-wrong' && keysOnDisk($bobName)['Keys'][1]['Wrap'] === '');
forgetFailedAttempts('signin', requestAddress());
forgetFailedAttempts('signin', $bobName);
$wrongRecoveries = $wrongPasswords = array();
for ($wrongIndex = 0; $wrongIndex < 5; $wrongIndex++) $wrongRecoveries[] = unlockAccountKeys($afterResetKey, makeRecoveryKey()[1], 'bob password reset')[0];
$limitedUnlock = unlockAccountKeys($afterResetKey, $recoveryText, 'bob password reset')[0];
forgetFailedAttempts('signin', requestAddress());
forgetFailedAttempts('signin', $bobName);
for ($wrongIndex = 0; $wrongIndex < 5; $wrongIndex++) $wrongPasswords[] = makeAccountRecoveryKey($afterResetKey, 'not bob\'s password')[0];
list ($limitedMake, $limitedText) = makeAccountRecoveryKey($afterResetKey, 'bob password reset');
forgetFailedAttempts('signin', requestAddress());
forgetFailedAttempts('signin', $bobName);
check('a recovery key that unlocks nothing & a wrong password each count as a failed sign in, so the limit on attempts stops both', $wrongRecoveries === array_fill(0, 5, 'recovery-wrong')
  && $limitedUnlock === 'too-many' && $wrongPasswords === array_fill(0, 5, 'credentials-wrong') && $limitedMake === 'too-many' && $limitedText === ''
  && keysOnDisk($bobName)['Recovery'] === $recoveryPublic, json_encode(array($wrongRecoveries, $limitedUnlock, $wrongPasswords, $limitedMake)));
$_POST = array('SignInKey' => $afterResetKey, 'SignInPassword' => 'bob password reset', 'SignInRecoveryKey' => strtolower(str_replace('-', ' ', $recoveryText)));
$unlockReply = answerAuthenticationAction('recovery-unlock');
$_POST = array();
$unlockedKeys = keysOnDisk($bobName);
list ($unlockedOpened, $unlockedRing) = keysFor($afterResetKey);
check('the recovery key, typed back however its user types it, unlocks every key it sealed, which the password wraps again & the page\'s sign in keeps at once',
  field($unlockReply, 'Outcome') === 'recovery-unlocked' && field($unlockReply, 'Unlocked') === 1 && !isset($unlockReply['RecoveryKey'])
  && unwrapIndependently($unlockedKeys['Keys'][1]['Wrap'], $bobKeyId, 'bob password reset', $unlockedKeys['KeySalt'], $unlockedKeys['KeyCost']) === $bobKey
  && $unlockedOpened === TRUE && array_keys($unlockedRing) === array($newBobId, $bobKeyId) && $unlockedRing[$bobKeyId] === $bobKey && accountKeyIds($unlockedKeys)[1] === array(), json_encode($unlockReply));
list ($laterOutcome, $laterKey) = signIn('bob', 'bob password reset');
check('& every sign in after keeps both', $laterOutcome === 'signed-in' && array_keys(keysFor($laterKey)[1]) === array($newBobId, $bobKeyId));
// A recovery key made while some keys are locked is sealed only for the keys the password opens. Where the one before unlocks the others,
// each is sealed for the new one as it is unlocked, so the recovery key its user keeps opens every key again.
list ($secondCodeKept, $secondCode) = issueAccountCode($bobName, 'recover', 1800);
$secondReset = resetAccountPassword('bob', $secondCode, 'bob password reset two');
list ($thirdOutcome, $thirdSignInKey) = signIn('bob', 'bob password reset two');
$thirdBobId = (string)keysOnDisk($bobName)['Keys'][0]['Id'];
list ($newerOutcome, $newerText) = makeAccountRecoveryKey($thirdSignInKey, 'bob password reset two');
list ($newerRead, $newerSecret, $newerPublic) = readRecoveryKey($newerText);
list ($olderUnlockOutcome, $olderUnlocked) = unlockAccountKeys($thirdSignInKey, $recoveryText, 'bob password reset two');
$resealedKeys = keysOnDisk($bobName);
$resealedBy = array();
foreach ($resealedKeys['Keys'] as $resealedEntry) $resealedBy[] = openSealedUserKey($resealedEntry['Seal'], $newerSecret, $newerPublic, $resealedEntry['Id'])[0];
check('a key the recovery key before unlocks is sealed for the one the account has now, so the newer one alone opens every key', $secondReset === 'reset-done' && $thirdOutcome === 'signed-in'
  && $newerOutcome === 'recovery-made' && $olderUnlockOutcome === 'recovery-unlocked' && $olderUnlocked === 2 && count($resealedKeys['Keys']) === 3 && $resealedKeys['Keys'][0]['Id'] === $thirdBobId
  && $resealedBy === array(TRUE, TRUE, TRUE) && openSealedUserKey($resealedKeys['Keys'][2]['Seal'], $recoverySecret, $recoveryPublic, $bobKeyId) === array(FALSE, '')
  && $resealedKeys['Recovery'] === $newerPublic, json_encode($resealedKeys));
list ($thirdCodeKept, $thirdCode) = issueAccountCode($bobName, 'recover', 1800);
$thirdReset = resetAccountPassword('bob', $thirdCode, 'bob password reset three');
list ($fourthOutcome, $fourthSignInKey) = signIn('bob', 'bob password reset three');
list ($allUnlockOutcome, $allUnlocked) = unlockAccountKeys($fourthSignInKey, $newerText, 'bob password reset three');
list ($allOpened, $allRing) = keysFor($fourthSignInKey);
check('& after another reset the newer one unlocks all three', $thirdReset === 'reset-done' && $allUnlockOutcome === 'recovery-unlocked' && $allUnlocked === 3 && $allOpened === TRUE
  && count($allRing) === 4 && isset($allRing[$bobKeyId], $allRing[$newBobId], $allRing[$thirdBobId]) && $allRing[$bobKeyId] === $bobKey, $allUnlockOutcome.' '.$allUnlocked);


// Part 7. Limits. A record never holds more than 64 keys, & a locked key no recovery key can unlock is let go first to make room for a new one.
list ($fullMade, $fullKey, $fullId) = makeUserKey();
$fullRecord = emptyAccountKeys();
for ($fullIndex = 0; $fullIndex < 64; $fullIndex++) $fullRecord['Keys'][] = array('Id' => sprintf('%016x', $fullIndex + 1), 'Wrap' => '', 'Previous' => '', 'Seal' => ($fullIndex === 63 ? '' : str_repeat('a', 160)));
list ($roomRecord, $roomKeys, $roomNewId, $roomChanged, $roomJudged) = settleAccountKeys($fullRecord, 'a password', TRUE);
$sealedFull = $fullRecord;
$sealedFull['Keys'][63]['Seal'] = str_repeat('a', 160);
list ($noRoomRecord, $noRoomKeys, $noRoomNewId, $noRoomChanged, $noRoomJudged) = settleAccountKeys($sealedFull, 'a password', TRUE);
check('a full record lets go of a locked key nothing can unlock to make room for a new one, & makes none where every locked key may still be unlocked', $roomJudged === TRUE
  && count($roomRecord['Keys']) === 64 && $roomRecord['Keys'][0]['Id'] === $roomNewId && !in_array(sprintf('%016x', 64), array_column($roomRecord['Keys'], 'Id'), TRUE) && count($roomKeys) === 1
  && $noRoomJudged === TRUE && $noRoomNewId === '' && count($noRoomKeys) === 0 && count($noRoomRecord['Keys']) === 64, $roomNewId);
list ($laterMade, $laterKey, $laterId) = makeUserKey();
$laterSalt = bin2hex(random_bytes(16));
$laterRecord = array_merge(emptyAccountKeys(), array('KeySalt' => $laterSalt, 'KeyCost' => userKeyCost(), 'Recovery' => $recoveryPublic));
$laterRecord['Keys'][] = array('Id' => $laterId, 'Wrap' => wrapUserKey($laterKey, $laterId, passwordWrapKey('a later password', $laterSalt, userKeyCost())[1]), 'Previous' => '', 'Seal' => '');
list ($sealedLater, $sealedLaterKeys, $sealedLaterId, $sealedLaterChanged, $sealedLaterJudged) = settleAccountKeys($laterRecord, 'a later password', FALSE);
check('a key the recovery key cannot open is sealed for it as soon as it is open', $sealedLaterJudged === TRUE && $sealedLaterChanged === TRUE && $sealedLaterKeys === array($laterId => $laterKey)
  && openSealedUserKey($sealedLater['Keys'][0]['Seal'], $recoverySecret, $recoveryPublic, $laterId) === array(TRUE, $laterKey), json_encode($sealedLater));
list ($cutRecord, $cutJudged) = rewrapAccountKeys($laterRecord, 'a later password', 'a password never taken');
liftFunctionsInto('nowrap', $authenticationCoreFile, array('settleAccountKeys'), array());
standInFor('nowrap', array('wrapUserKey'));
setHooks(array('wrapUserKey' => function () { return array('answer', ''); }));
list ($unwrappedRecord, $unwrappedKeys, $unwrappedId, $unwrappedChanged, $unwrappedJudged) = nowrap\settleAccountKeys($cutRecord, 'a later password', TRUE);
setHooks(array());
check('a key the record would no longer wrap is never handed back, so nothing is sealed with a key nothing keeps', $cutJudged === TRUE && $unwrappedJudged === FALSE
  && $unwrappedKeys === array() && $unwrappedId === '' && $unwrappedChanged === FALSE && $unwrappedRecord === $cutRecord);


// Part 8. What an administrator allows of recovery keys, from v5.1.0. A value that is none of the three is offered, with one warning
// in a process. Where they are forbidden, none is made or used, & one made before is let go, with every seal made for it, as its user signs in.
$readSettings = array();
foreach (array('offered', 'required', 'forbidden', 'sometimes', TRUE, NULL) as $testedValue) {
  $TestRecoveryKeys = $testedValue;
  $readSettings[] = readRecoveryKeySetting(); }
$TestRecoveryKeys = 'sometimes';
$RecoveryPolicyWasWarned = FALSE;
$TestLog = array();
$wrongPolicies = array(recoveryKeyPolicy(), recoveryKeyPolicy());
$wrongWarnings = count(preg_grep('/^WARNING!!! --Recovery Keys-- is not offered, required or forbidden, so recovery keys are offered/', $TestLog));
$describedRows = array();
foreach (array('offered', 'required', 'forbidden', 'sometimes') as $testedValue) {
  $TestRecoveryKeys = $testedValue;
  $describedRows[] = describeRecoveryKeys(); }
$TestRecoveryKeys = 'required';
$settingsRead = authenticationSettings();
check('--Recovery Keys-- is read as offered, required or forbidden, & anything else is offered, with one warning in a process, & -v says which',
  $readSettings === array(array('offered', TRUE), array('required', TRUE), array('forbidden', TRUE), array('offered', FALSE), array('offered', FALSE), array('offered', FALSE))
  && $wrongPolicies === array('offered', 'offered') && $wrongWarnings === 1 && $settingsRead['RecoveryKeys'] === 'required'
  && $describedRows === array('Offered', 'Required, so nothing is sealed with a user\'s key until they make one', 'Forbidden, so a password reset loses what a user\'s key seals',
  'Offered, because --Recovery Keys-- is not offered, required or forbidden'), json_encode(array($readSettings, $wrongPolicies, $wrongWarnings, $describedRows)));
// carol makes a recovery key while they are offered, & they are forbidden before she signs in again.
$TestRecoveryKeys = 'offered';
$TestUserLevel = TRUE;
$carolName = makeAccount('carol', 'carol password');
list ($carolOutcome, $carolSignInKey) = signIn('carol', 'carol password');
list ($carolMade, $carolText) = makeAccountRecoveryKey($carolSignInKey, 'carol password');
$carolBefore = keysOnDisk($carolName);
$TestRecoveryKeys = 'forbidden';
list ($attemptsAllowed, $attemptsBefore) = attemptIsAllowed('signin', $carolName);
list ($forbiddenMake, $forbiddenText, $forbiddenMakeJudged) = makeAccountRecoveryKey($carolSignInKey, 'carol password');
list ($forbiddenUnlock, $forbiddenUnlocked, $forbiddenUnlockJudged) = unlockAccountKeys($carolSignInKey, $carolText, 'carol password');
list ($wrongForbidden) = makeAccountRecoveryKey($carolSignInKey, 'not carol\'s password');
list ($wrongUnlockForbidden) = unlockAccountKeys($carolSignInKey, $carolText, 'not carol\'s password');
list ($attemptsStillAllowed, $attemptsAfter) = attemptIsAllowed('signin', $carolName);
$_POST = array('SignInKey' => $carolSignInKey, 'SignInPassword' => 'not carol\'s password');
$forbiddenMakeReply = answerAuthenticationAction('recovery-make');
$_POST = array('SignInKey' => $carolSignInKey, 'SignInPassword' => '');
$emptyMakeReply = answerAuthenticationAction('recovery-make');
$_POST = array('SignInKey' => $carolSignInKey, 'SignInPassword' => 'carol password', 'SignInRecoveryKey' => 'not a recovery key');
$forbiddenUnlockReply = answerAuthenticationAction('recovery-unlock');
$_POST = array();
check('where recovery keys are forbidden, none is made or used, whatever the password or the recovery key, nothing is counted as a failure, & nothing changes until a sign in',
  $carolOutcome === 'signed-in' && $carolMade === 'recovery-made' && $carolBefore['Recovery'] !== '' && $carolBefore['Keys'][0]['Seal'] !== ''
  && $forbiddenMake === 'recovery-forbidden' && $forbiddenText === '' && $forbiddenMakeJudged === TRUE && $forbiddenUnlock === 'recovery-forbidden' && $forbiddenUnlocked === 0
  && $forbiddenUnlockJudged === TRUE && $wrongForbidden === 'recovery-forbidden' && $wrongUnlockForbidden === 'recovery-forbidden' && $attemptsAfter === $attemptsBefore
  && field($forbiddenMakeReply, 'Outcome') === 'recovery-forbidden' && !isset($forbiddenMakeReply['RecoveryKey']) && field($emptyMakeReply, 'Outcome') === 'recovery-forbidden'
  && field($forbiddenUnlockReply, 'Outcome') === 'recovery-forbidden' && keysOnDisk($carolName) === $carolBefore,
  json_encode(array($forbiddenMake, $forbiddenUnlock, $wrongForbidden, $wrongUnlockForbidden, $attemptsBefore, $attemptsAfter, $forbiddenMakeReply, $emptyMakeReply, $forbiddenUnlockReply)));
$carolKeyId = (string)$carolBefore['Keys'][0]['Id'];
$TestLog = array();
list ($forbiddenSignIn, $forbiddenSignInKey) = signIn('carol', 'carol password');
$carolAfter = keysOnDisk($carolName);
list ($carolOpened, $carolRing) = keysFor($forbiddenSignInKey);
$letGoWarnings = count(preg_grep('/^WARNING!!! The recovery key of carol was let go as they signed in, because --Recovery Keys-- is forbidden, so it opens none of their keys\./', $TestLog));
list ($againSignIn) = signIn('carol', 'carol password');
$letGoAgain = count(preg_grep('/^WARNING!!! The recovery key of carol was let go/', $TestLog));
list ($oldStillOpens) = openSealedUserKey((string)$carolBefore['Keys'][0]['Seal'], readRecoveryKey($carolText)[1], readRecoveryKey($carolText)[2], $carolKeyId);
check('& as she signs in, her recovery key & every seal made for it are let go, once, with a warning, while her key opens with her password as before',
  $forbiddenSignIn === 'signed-in' && $carolAfter['Recovery'] === '' && array_column($carolAfter['Keys'], 'Seal') === array('') && $carolAfter['Keys'][0]['Id'] === $carolKeyId
  && $carolAfter['Keys'][0]['Wrap'] === $carolBefore['Keys'][0]['Wrap'] && $carolOpened === TRUE && array_keys($carolRing) === array($carolKeyId) && $letGoWarnings === 1
  && $againSignIn === 'signed-in' && $letGoAgain === 1 && $oldStillOpens === TRUE && count(filesHolding($AccountLoc, (string)$carolBefore['Keys'][0]['Seal'])) === 0,
  json_encode(array($carolAfter, $letGoWarnings, $letGoAgain)));
// dave keeps a recovery key & no key at all, where no library is at the user level, & then they are forbidden.
$TestRecoveryKeys = 'offered';
$TestUserLevel = FALSE;
$daveName = makeAccount('dave', 'dave password');
$daveRecovery = makeRecoveryKey();
if (!$daveRecovery[0] or !writeAccountKeys($daveName, array_merge(emptyAccountKeys(), array('Recovery' => (string)$daveRecovery[2])))) testStop('dave\'s recovery key could not be kept.');
$TestRecoveryKeys = 'forbidden';
list ($daveSignIn) = signIn('dave', 'dave password');
$daveAfter = keysOnDisk($daveName);
check('a record holding a recovery key & no key is let go of it too, where no library is at the user level', $daveSignIn === 'signed-in' && is_array($daveAfter) && $daveAfter['Recovery'] === ''
  && $daveAfter['Keys'] === array(), json_encode($daveAfter));
// erin has a key & a recovery key, & her password is reset while they are forbidden.
$TestRecoveryKeys = 'offered';
$TestUserLevel = TRUE;
$erinName = makeAccount('erin', 'erin password');
list ($erinOutcome, $erinSignInKey) = signIn('erin', 'erin password');
list ($erinMade, $erinText) = makeAccountRecoveryKey($erinSignInKey, 'erin password');
$TestRecoveryKeys = 'forbidden';
$TestLog = array();
list ($erinCodeKept, $erinCode) = issueAccountCode($erinName, 'recover', 1800);
$erinReset = resetAccountPassword('erin', $erinCode, 'erin password reset');
$erinLocked = keysOnDisk($erinName);
list ($erinAfterReset, $erinAfterKey) = signIn('erin', 'erin password reset');
$erinNow = keysOnDisk($erinName);
check('a reset while recovery keys are forbidden lets go of every seal & the recovery key with every wrap, so her old key is locked for good, & she is given a new one',
  $erinMade === 'recovery-made' && $erinReset === 'reset-done' && $erinLocked['Recovery'] === '' && array_column($erinLocked['Keys'], 'Seal') === array('')
  && array_column($erinLocked['Keys'], 'Wrap') === array('') && logHolds('WARNING!!! The encryption keys of erin were locked with their new password, & recovery keys are forbidden, so what they keep at the user level is locked for good.')
  && $erinAfterReset === 'signed-in' && count($erinNow['Keys']) === 2 && $erinNow['Keys'][1]['Wrap'] === '' && $erinNow['Keys'][1]['Seal'] === '' && $erinNow['Keys'][0]['Seal'] === ''
  && unlockAccountKeys($erinAfterKey, $erinText, 'erin password reset')[0] === 'recovery-forbidden', json_encode(array($erinLocked, $erinNow)));
// A sign in mails its user only where it let their recovery key go. carol's was let go before, & gina's record cannot be written as she signs in.
liftFunctionsInto('letgo', $authenticationCoreFile, array('signInAccount', 'openAccountKeys', 'settleAccountKeys'), array());
liftFunctionsInto('letgo', $authenticationCoreFile, array('writeAccountKeys'), array('unlink', 'rename'));
standInFor('letgo', array('sendAccountNotice', 'rename'));
$TestRecoveryKeys = 'offered';
$TestUserLevel = TRUE;
forgetFailedAttempts('register', requestAddress());
$ginaName = makeAccount('gina', 'gina password');
list ($ginaOutcome, $ginaSignInKey) = signIn('gina', 'gina password');
list ($ginaMade) = makeAccountRecoveryKey($ginaSignInKey, 'gina password');
$ginaBefore = keysOnDisk($ginaName);
$TestRecoveryKeys = 'forbidden';
setHooks(array('sendAccountNotice' => function ($arguments) { return array('answer', TRUE); }));
forgetFailedAttempts('signin', requestAddress());
list ($carolQuiet) = letgo\signInAccount('carol', 'carol password');
$carolNotices = (int)($TestHookCalls['sendAccountNotice'] ?? 0);
setHooks(array('sendAccountNotice' => function ($arguments) { return array('answer', TRUE); },
  'rename' => function ($arguments) { return (strpos((string)$arguments[1], '/Keys/') !== FALSE) ? array('answer', FALSE) : NULL; }));
forgetFailedAttempts('signin', requestAddress());
list ($ginaUnwritten) = letgo\signInAccount('gina', 'gina password');
$ginaUnwrittenNotices = (int)($TestHookCalls['sendAccountNotice'] ?? 0);
$ginaKept = keysOnDisk($ginaName);
setHooks(array('sendAccountNotice' => function ($arguments) { return array('answer', TRUE); }));
forgetFailedAttempts('signin', requestAddress());
list ($ginaLetGo) = letgo\signInAccount('gina', 'gina password');
$ginaNotices = (int)($TestHookCalls['sendAccountNotice'] ?? 0);
$ginaAfter = keysOnDisk($ginaName);
setHooks(array());
check('a sign in mails its user a notice where it lets their recovery key go, & not where they held none or it could not be let go',
  $ginaMade === 'recovery-made' && $ginaBefore['Recovery'] !== '' && $carolQuiet === 'signed-in' && $carolNotices === 0 && $ginaUnwritten === 'signed-in' && $ginaUnwrittenNotices === 0
  && $ginaKept === $ginaBefore && logHolds('ERROR!!! 43003, The encryption keys of gina could not be written') && $ginaLetGo === 'signed-in' && $ginaNotices === 1 && $ginaAfter['Recovery'] === '' && array_column($ginaAfter['Keys'], 'Seal') === array(''),
  json_encode(array($carolNotices, $ginaUnwrittenNotices, $ginaNotices, $ginaKept, $ginaAfter)));
// What is let go is written even where nothing else in a record changes. dave's holds a salt & a recovery key & no key, & ivy's a seal & no recovery key.
$TestRecoveryKeys = 'offered';
$TestUserLevel = FALSE;
$daveSalt = bin2hex(random_bytes(16));
$daveRecoveryAgain = makeRecoveryKey();
if (!$daveRecoveryAgain[0] or !writeAccountKeys($daveName, array_merge(emptyAccountKeys(), array('KeySalt' => $daveSalt, 'KeyCost' => userKeyCost(), 'Recovery' => (string)$daveRecoveryAgain[2]))))
  testStop('dave\'s recovery key could not be kept again.');
$TestUserLevel = TRUE;
$ivyName = makeAccount('ivy', 'ivy password');
list ($ivyOutcome, $ivySignInKey) = signIn('ivy', 'ivy password');
list ($ivyMade) = makeAccountRecoveryKey($ivySignInKey, 'ivy password');
$ivyBefore = keysOnDisk($ivyName);
if (!is_array($ivyBefore) or !writeAccountKeys($ivyName, array_merge($ivyBefore, array('Recovery' => '')))) testStop('ivy\'s record could not be left with a seal & no recovery key.');
$TestRecoveryKeys = 'forbidden';
$TestUserLevel = FALSE;
list ($daveAgain) = signIn('dave', 'dave password');
$daveAgainKeys = keysOnDisk($daveName);
$TestUserLevel = TRUE;
list ($ivyForbidden) = signIn('ivy', 'ivy password');
$ivyAfter = keysOnDisk($ivyName);
check('a recovery key, or a seal, let go is written even where nothing else in the record changes', $daveAgain === 'signed-in' && $daveAgainKeys['Recovery'] === ''
  && $daveAgainKeys['KeySalt'] === $daveSalt && $daveAgainKeys['Keys'] === array() && $ivyMade === 'recovery-made' && $ivyForbidden === 'signed-in' && $ivyAfter['Recovery'] === ''
  && array_column($ivyAfter['Keys'], 'Seal') === array('') && array_column($ivyAfter['Keys'], 'Wrap') === array_column($ivyBefore['Keys'], 'Wrap'),
  json_encode(array($daveAgainKeys, $ivyAfter)));
$TestRecoveryKeys = 'required';
list ($fullRequired, $fullRequiredKeys, $fullRequiredId) = settleAccountKeys(array_merge(emptyAccountKeys(), array('Recovery' => $recoveryPublic)), 'a password', TRUE);
check('where a recovery key is required, a key made for an account is sealed for the one it holds, as where they are offered', $fullRequiredId !== ''
  && openSealedUserKey($fullRequired['Keys'][0]['Seal'], $recoverySecret, $recoveryPublic, $fullRequiredId) === array(TRUE, $fullRequiredKeys[$fullRequiredId]));
$TestRecoveryKeys = 'offered';

// Part 9. An identifier PHP keeps as an integer, from v5.1.0. PHP turns an array key that is a whole number written in decimal
// digits into an integer, & about one identifier in 2,000 is one. A key such as that was never wrapped for a sign in before, so its user
// could never keep it. frank's record holds one, wrapped under his password, as a sign in would have made it.
$TestUserLevel = TRUE;
$digitKey = $digitId = '';
for ($digitTries = 0; $digitTries < 200000 && preg_match('/^[1-9][0-9]{15}$/D', $digitId) !== 1; $digitTries++) list ($digitMade, $digitKey, $digitId) = makeUserKey();
// Each account this suite makes is registered from one address, which may register only so many, so what it registered before is forgotten.
forgetFailedAttempts('register', requestAddress());
$frankName = makeAccount('frank', 'frank password');
$frankSalt = bin2hex(random_bytes(16));
$frankCost = userKeyCost();
list ($frankWrapMade, $frankWrapKey) = passwordWrapKey('frank password', $frankSalt, $frankCost);
$frankWritten = writeAccountKeys($frankName, array_merge(emptyAccountKeys(), array('KeySalt' => $frankSalt, 'KeyCost' => $frankCost,
  'Keys' => array(array('Id' => $digitId, 'Wrap' => wrapUserKey($digitKey, $digitId, $frankWrapKey), 'Previous' => '', 'Seal' => '')))));
$logBeforeFrank = count($TestLog);
list ($frankOutcome, $frankSignIn) = signIn('frank', 'frank password');
list ($frankExchange, $frankExchanged) = exchangeSignInKey($frankSignIn);
$frankLog = array_slice($TestLog, $logBeforeFrank);
check('a key whose identifier is a whole number in decimal digits is kept by a sign in & handed on at an exchange, as any other is',
  preg_match('/^[1-9][0-9]{15}$/D', $digitId) === 1 && $frankWrapMade && $frankWritten === TRUE && $frankOutcome === 'signed-in' && keysFor($frankSignIn)[1] === array($digitId => $digitKey)
  && $frankExchange === 'exchanged' && keysFor($frankExchanged)[1] === array($digitId => $digitKey) && count(preg_grep('/^(WARNING|ERROR)!!! /', $frankLog)) === 0,
  $digitId.' '.implode("\n", $frankLog));
// Part 10. Agreeing to this server's terms of service & privacy policy, from v5.1.0. A document is offered only where it can be
// read, a user agrees by sending the hash of what their page showed, & an account keeps the hash of each document & when, & never the text.
// An account that never agreed, & one whose documents changed where agreeing again is required, agrees before it is signed in, & only a
// correct password learns that it must.
$TestUserLevel = FALSE;
$documentsFolder = makeFolder($base.'/Documents', 0700);
writeScratchFile($documentsFolder.'/terms.txt', "\xEF\xBB\xBFThese are the terms.\r\nRule one: be kind.\r\n", 0600);
writeScratchFile($documentsFolder.'/privacy.txt', "We keep your files & nothing about you.\n", 0600);
writeScratchFile($documentsFolder.'/binary.txt', "not\0text", 0600);
writeScratchFile($documentsFolder.'/large.txt', str_repeat('a', 262145), 0600);
writeScratchFile($documentsFolder.'/largest.txt', str_repeat('a', 262144), 0600);
writeScratchFile($documentsFolder.'/marked.txt', "\xEF\xBB\xBF".str_repeat('a', 262144), 0600);
symlink($documentsFolder.'/terms.txt', $documentsFolder.'/link.txt');
list ($termsRead, $termsText, $termsHash) = readAgreementDocument($documentsFolder.'/terms.txt');
check('a document is read with its byte order mark dropped & each line ended as a page shows it, & its hash is of that text', $termsRead === TRUE
  && $termsText === "These are the terms.\nRule one: be kind.\n" && $termsHash === hash('sha256', "These are the terms.\nRule one: be kind.\n"));
// The limit is the file's, so one of 256 KiB is read, & one a byte order mark takes past it is not, though what it holds without the mark fits.
check('a document that holds a NUL, is larger than 256 KiB, is a link, is empty, is missing or is a folder is never read',
  readAgreementDocument($documentsFolder.'/binary.txt')[0] === FALSE && readAgreementDocument($documentsFolder.'/large.txt')[0] === FALSE
  && readAgreementDocument($documentsFolder.'/link.txt')[0] === FALSE && readAgreementDocument($documentsFolder.'/missing.txt')[0] === FALSE
  && readAgreementDocument($documentsFolder)[0] === FALSE && readAgreementDocument('')[0] === FALSE && readAgreementDocument(writeScratchFile($documentsFolder.'/empty.txt', " \n", 0600) ? $documentsFolder.'/empty.txt' : '')[0] === FALSE
  && readAgreementDocument($documentsFolder.'/marked.txt')[0] === FALSE && readAgreementDocument($documentsFolder.'/largest.txt')[0] === TRUE);
list ($noDocuments, $noHash, $noneWhole) = agreementDocuments();
check('where no document is named, none is offered, nobody must agree & -v says none is offered', $noDocuments['terms']['Offered'] === FALSE && $noDocuments['privacy']['Offered'] === FALSE
  && $noHash === '' && $noneWhole === TRUE && judgeAgreement(array())[0] === FALSE && describeAgreement() === array('None offered', FALSE));
$TestTermsFile = $documentsFolder.'/terms.txt';
$TestPrivacyFile = $documentsFolder.'/privacy.txt';
list ($bothDocuments, $bothHash, $bothWhole) = agreementDocuments();
$privacyHash = hash('sha256', "We keep your files & nothing about you.\n");
check('both are offered with their text & their hashes, & a user agrees to the hash of both, which nobody must while agreement is not required',
  $bothDocuments['terms'] === array('Offered' => TRUE, 'Text' => $termsText, 'Hash' => $termsHash) && $bothDocuments['privacy']['Hash'] === $privacyHash && $bothWhole === TRUE
  && $bothHash === hash('sha256', 'terms:'.$termsHash.'|privacy:'.$privacyHash) && judgeAgreement(array())[0] === FALSE
  && describeAgreement() === array('Terms of service offered, privacy policy offered', FALSE));
$TestRequireAgreement = TRUE;
forgetFailedAttempts('register', requestAddress());
$_POST = array();
$refusedRegistration = registerAccount('harriet', 'harriet@example.com', 'harriet password');
$_POST = array('SignInAgreement' => str_repeat('0', 64));
$staleRegistration = registerAccount('harriet', 'harriet@example.com', 'harriet password');
$_POST = array('SignInAgreement' => $bothHash);
$agreedRegistration = registerAccount('harriet', 'harriet@example.com', 'harriet password');
$_POST = array();
list ($harrietFound, $harrietRecord, $harrietName) = accountByUsername('harriet');
check('where agreement is required, an account is made only once the request agrees to what the documents say now, & keeps the hash of each & when',
  $refusedRegistration === 'agreement-needed' && $staleRegistration === 'agreement-changed' && $agreedRegistration === 'registered-ready' && $harrietFound === TRUE
  && array_keys((array)$harrietRecord['Agreed']) === array('terms', 'privacy', 'At') && $harrietRecord['Agreed']['terms'] === $termsHash && $harrietRecord['Agreed']['privacy'] === $privacyHash
  && abs((int)$harrietRecord['Agreed']['At'] - time()) < 60 && filesHolding($AccountLoc, 'Rule one') === array(),
  json_encode(array($refusedRegistration, $staleRegistration, $agreedRegistration, $harrietRecord['Agreed'] ?? NULL)));
check('& -v says both are offered, & that a user must agree again once either changes', describeAgreement() === array('Terms of service offered, privacy policy offered, & a user must agree again once either changes', FALSE));
list ($harrietOutcome, $harrietKey) = signIn('harriet', 'harriet password');
check('an account that agreed to what the documents say now signs in as it always did', $harrietOutcome === 'signed-in' && strlen($harrietKey) === 96, $harrietOutcome);
// An account an administrator made has agreed to nothing, so it agrees as it first signs in, & a wrong password learns nothing of it.
$TestRequireAgreement = FALSE;
$ivanName = makeAccount('ivan', 'ivan password');
$TestRequireAgreement = TRUE;
list ($ivanWrong) = signIn('ivan', 'not ivan password');
list ($ivanNeeds, $ivanNoKey) = signIn('ivan', 'ivan password');
$_POST = array('SignInAgreement' => strtoupper($bothHash));
list ($ivanCapitals) = signIn('ivan', 'ivan password');
$_POST = array('SignInAgreement' => $bothHash);
list ($ivanAgrees, $ivanKey) = signIn('ivan', 'ivan password');
$_POST = array();
list ($ivanFound, $ivanRecord) = accountByUsername('ivan');
check('an account that never agreed is answered agreement-needed & not signed in, a wrong password is answered as always, & once it agrees it is signed in & its record keeps it',
  $ivanWrong === 'credentials-wrong' && $ivanNeeds === 'agreement-needed' && $ivanNoKey === '' && $ivanCapitals === 'agreement-needed' && $ivanAgrees === 'signed-in' && strlen($ivanKey) === 96
  && (string)($ivanRecord['Agreed']['terms'] ?? '') === $termsHash && logHolds('The account ivan agreed to this server\'s terms of service & privacy policy.'),
  json_encode(array($ivanWrong, $ivanNeeds, $ivanCapitals, $ivanAgrees)));
$_POST = array('SignInAction' => 'signin', 'SignInUsername' => 'ivan', 'SignInPassword' => 'not ivan password');
forgetFailedAttempts('signin', requestAddress());
$wrongReply = answerAuthenticationAction('signin');
$_POST = array();
check('a reply to a wrong password carries nothing of what an account must agree to', $wrongReply['Outcome'] === 'credentials-wrong' && !isset($wrongReply['Agreement']), json_encode($wrongReply));
// A document that changes asks every account to agree again, where that is required, & a request agreeing to the old one is answered
// agreement-changed with the new hash, which agreeing to signs it in.
writeScratchFile($documentsFolder.'/terms.txt', "These are the new terms.\n", 0600);
list ($newDocuments, $newHash) = agreementDocuments();
$_POST = array('SignInAction' => 'signin', 'SignInUsername' => 'harriet', 'SignInPassword' => 'harriet password', 'SignInAgreement' => $bothHash);
forgetFailedAttempts('signin', requestAddress());
$changedReply = answerAuthenticationAction('signin');
$_POST = array('SignInAction' => 'signin', 'SignInUsername' => 'harriet', 'SignInPassword' => 'harriet password', 'SignInAgreement' => (string)($changedReply['Agreement'] ?? ''));
$againReply = answerAuthenticationAction('signin');
$_POST = array();
list ($harrietFound, $harrietAgain) = accountByUsername('harriet');
check('once a document changes, an account agrees again, a request agreeing to the old one is answered agreement-changed with the new hash, & agreeing to that signs it in',
  $newHash !== $bothHash && $changedReply['Outcome'] === 'agreement-changed' && ($changedReply['Agreement'] ?? '') === $newHash && $changedReply['Key'] === ''
  && $againReply['Outcome'] === 'signed-in' && $harrietAgain['Agreed']['terms'] === hash('sha256', "These are the new terms.\n") && $harrietAgain['Agreed']['privacy'] === $privacyHash,
  json_encode(array($changedReply, $againReply['Outcome'])));
// Where agreeing again is not required, only a document an account never agreed to is asked for.
$TestAgreeAgain = FALSE;
writeScratchFile($documentsFolder.'/terms.txt', "These are the newest terms.\n", 0600);
list ($harrietOnce) = signIn('harriet', 'harriet password');
$TestPrivacyFile = '';
$TestTermsFile = $documentsFolder.'/terms.txt';
check('where agreeing again is not required, a changed document is not asked for again, & -v says a user agrees once', $harrietOnce === 'signed-in'
  && describeAgreement() === array('Terms of service offered, & a user must agree once', FALSE), $harrietOnce);
$TestAgreeAgain = TRUE;
// A document named that cannot be read is not offered, so nobody is asked to agree to what they cannot be shown, which is a warning
// once in a process & a failure in -v. An account agrees to it as it next signs in once it can be read, because it never agreed to it.
$TestPrivacyFile = $documentsFolder.'/missing.txt';
$TestLog = array();
list ($partDocuments, $partHash, $partWhole) = agreementDocuments();
list ($partAgain) = agreementDocuments();
$partWarnings = count(preg_grep('/^WARNING!!! The privacy policy, at /', $TestLog));
list ($missingRow, $missingFailed) = describeAgreement();
$_POST = array('SignInAgreement' => $partHash);
$jessRegistered = registerAccount('jess', 'jess@example.com', 'jess password');
$_POST = array();
list ($jessFound, $jessRecord) = accountByUsername('jess');
writeScratchFile($documentsFolder.'/missing.txt', "The privacy policy, at last.\n", 0600);
list ($jessLater) = signIn('jess', 'jess password');
check('a document that cannot be read is not offered & is warned of once, -v fails its row, & an account that agreed without it agrees to it once it can be read',
  $partDocuments['privacy']['Offered'] === FALSE && $partWhole === FALSE && $partWarnings === 1 && $missingFailed === TRUE
  && $missingRow === 'FAILED, terms of service offered, the privacy policy cannot be read, & a user must agree again once either changes' && $jessRegistered === 'registered-ready'
  && (string)$jessRecord['Agreed']['privacy'] === '' && $jessLater === 'agreement-needed', json_encode(array($missingRow, $partWarnings, $jessRecord['Agreed'] ?? NULL, $jessLater)));
// -v is root's, which reads what a page could not, so it judges whether the web server account may read a document by its owner, its group
// & its mode, & those of every folder above it, & says one it may not cannot be read.
$ApacheUser = 'www-data';
$RunningAsRoot = TRUE;
chmod($base, 0755);
chmod($documentsFolder, 0755);
chmod($documentsFolder.'/terms.txt', 0644);
writeScratchFile($documentsFolder.'/missing.txt', "The privacy policy, at last.\n", 0600);
list ($rootOnlyRow, $rootOnlyFailed) = describeAgreement();
chmod($documentsFolder.'/missing.txt', 0644);
chmod($documentsFolder, 0700);
list ($closedRow, $closedFailed) = describeAgreement();
chmod($documentsFolder, 0755);
list ($openRow, $openFailed) = describeAgreement();
chmod($base, 0700);
$RunningAsRoot = FALSE;
check('as root, -v says a document only root may read, or in a folder the web server account cannot enter, cannot be read, & one it may read is offered',
  $rootOnlyFailed === TRUE && $rootOnlyRow === 'FAILED, terms of service offered, the privacy policy cannot be read, & a user must agree again once either changes'
  && $closedFailed === TRUE && $closedRow === 'FAILED, the terms of service cannot be read, the privacy policy cannot be read'
  && $openFailed === FALSE && $openRow === 'Terms of service offered, privacy policy offered, & a user must agree again once either changes', json_encode(array($rootOnlyRow, $closedRow, $openRow)));
// Where accounts are off nothing is offered, so nothing is asked, however it is set.
$TestAuthenticationOn = FALSE;
list ($offDocuments, $offHash) = agreementDocuments();
check('where accounts are off no document is offered & nobody must agree', $offDocuments['terms']['Offered'] === FALSE && $offHash === '' && judgeAgreement(array())[0] === FALSE);
$TestAuthenticationOn = TRUE;
check('an agreement is sixty four lowest case hexadecimal digits & nothing else', authenticationInput('SignInAgreement', 'agreement') === array('', FALSE)
  && (($_POST = array('SignInAgreement' => $bothHash.' ')) !== NULL) && authenticationInput('SignInAgreement', 'agreement') === array('', FALSE)
  && (($_POST = array('SignInAgreement' => substr($bothHash, 1))) !== NULL) && authenticationInput('SignInAgreement', 'agreement') === array('', FALSE)
  && (($_POST = array('SignInAgreement' => strtoupper($bothHash))) !== NULL) && authenticationInput('SignInAgreement', 'agreement') === array('', FALSE)
  && (($_POST = array('SignInAgreement' => $bothHash)) !== NULL) && authenticationInput('SignInAgreement', 'agreement') === array($bothHash, TRUE)
  && (($_POST = array('SignInPage' => 'terms')) !== NULL) && authenticationInput('SignInPage', 'page') === array('terms', TRUE)
  && (($_POST = array('SignInPage' => 'contract')) !== NULL) && authenticationInput('SignInPage', 'page') === array('', FALSE));
$_POST = array();
$TestRequireAgreement = FALSE;
$TestTermsFile = $TestPrivacyFile = '';

// Part 11. An administrator disabling an account, & enabling it again, ends every sign in it had, from v5.1.1, as -h says --account
// --disable does. Both move the account's Generation on, as a new password does, so a key held before either revives nothing.
liftFunctions($tree.'/Resources/Engine/Managers/authenticationManager.php', array('changeAccountByAdministrator'), array());
list ($TestRequireAgreement, $TestTermsFile, $TestPrivacyFile) = array(FALSE, '', '');
makeAccount('victor', 'victor password one');
list ($victorOutcome, $victorKey) = signIn('victor', 'victor password one');
$liveBefore = presentSignInKey($victorKey)[0];
$generationBefore = (int)(accountByUsername('victor')[1]['Generation'] ?? 1);
list ($victorDisabled) = changeAccountByAdministrator('victor', 'disable');
$liveWhileDisabled = presentSignInKey($victorKey)[0];
list ($victorEnabled) = changeAccountByAdministrator('victor', 'enable');
$liveAfterEnable = presentSignInKey($victorKey)[0];
$victorRecord = accountByUsername('victor')[1];
check('disabling an account & enabling it again ends every sign in it had, & moves its Generation on once for each',
  $liveBefore === TRUE && $victorDisabled === TRUE && $liveWhileDisabled === FALSE && $victorEnabled === TRUE && $liveAfterEnable === FALSE
  && (int)($victorRecord['Generation'] ?? 0) === $generationBefore + 2 && empty($victorRecord['Disabled']),
  json_encode(array($victorOutcome, $liveBefore, $victorDisabled, $liveWhileDisabled, $victorEnabled, $liveAfterEnable, $generationBefore, $victorRecord['Generation'] ?? NULL)));
list ($againOutcome, $againKey) = signIn('victor', 'victor password one');
check('an account enabled again signs in anew', presentSignInKey($againKey)[0] === TRUE, (string)$againOutcome);
// An administrator's new password ends every sign in made with the old one, from v5.1.1, because it moves the account's Generation
// on too, as the two changes above do. Its record's new hash alone would leave a key held before it alive. Purple_Team NCR-0014
// asked for this check, from v5.1.7.
liftFunctions($tree.'/Resources/Engine/Managers/authenticationManager.php', array('generateAccountPassword'), array());
makeAccount('rosa', 'rosa password one');
list ($rosaOutcome, $rosaKey) = signIn('rosa', 'rosa password one');
$rosaLiveBefore = presentSignInKey($rosaKey)[0];
$rosaGenerationBefore = (int)(accountByUsername('rosa')[1]['Generation'] ?? 1);
list ($rosaChanged, $rosaNewPassword) = changeAccountByAdministrator('rosa', 'password');
$rosaLiveAfter = presentSignInKey($rosaKey)[0];
$rosaGenerationAfter = (int)(accountByUsername('rosa')[1]['Generation'] ?? 0);
check('an administrator\'s new password ends every sign in made with the old one, & moves the Generation on once',
  $rosaLiveBefore === TRUE && $rosaChanged === TRUE && (string)$rosaNewPassword !== '' && $rosaLiveAfter === FALSE && $rosaGenerationAfter === $rosaGenerationBefore + 1,
  json_encode(array($rosaOutcome, $rosaLiveBefore, $rosaChanged, $rosaLiveAfter, $rosaGenerationBefore, $rosaGenerationAfter)));
list ($rosaNewOutcome, $rosaNewKey) = signIn('rosa', (string)$rosaNewPassword);
check('the new password signs in, & the old one does not', presentSignInKey($rosaNewKey)[0] === TRUE
  && presentSignInKey(signIn('rosa', 'rosa password one')[1])[0] !== TRUE, (string)$rosaNewOutcome);

// Part 12. Every page is kept out of a frame of a page of another site, from v5.1.1, beside its opener policy. Both functions are lifted
// into Frame, where a stand-in for header() notes every header sent, & one for headers_sent() says whether something was written.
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
check('where something was written before the headers, neither policy is sent, & each returns FALSE', $framingSent === FALSE && $openerSent === FALSE && $sentHeaders === array(),
  json_encode($sentHeaders));
setHooks(array());
check('every request the core judges is sent the framing policy right after its opener policy, & is warned of where it could not be',
  preg_match('/if \(!sendOpenerPolicy\(\)\) warningEntry\([^\n]*\);\n\s*if \(!sendFramingPolicy\(\)\) warningEntry\(\'This page was sent without a policy that keeps it out of a frame of another site, because something was written before its headers\. A page of another site could hold it in a frame\.\'\);\n/',
  (string)file_get_contents($authenticationCoreFile)) === 1);

// Part 13. The limit on attempts, from v5.1.5. Each attempt is counted as it is made, before its password is checked. Twice the limit
// of processes, forked here, each send kim a wrong password at one moment, & each writes what it was answered to a file of its own.
forgetFailedAttempts('register', requestAddress());
$kimName = makeAccount('kim', 'kim password');
$attemptSettings = authenticationSettings();
$burstSize = 2 * $attemptSettings['AttemptLimit'];
forgetFailedAttempts('signin', requestAddress());
forgetFailedAttempts('signin', $kimName);
$burstOutcomes = array();
if (!function_exists('pcntl_fork') or !function_exists('pcntl_waitpid')) $burstOutcomes[] = 'PHP\'s pcntl extension is not loaded here, so no attempts could be sent at once.';
else {
  $burstFolder = makeFolder(scratchPath('burst'), 0700);
  $burstStart = microtime(TRUE) + 1;
  $burstChildren = array();
  for ($burstIndex = 0; $burstIndex < $burstSize; $burstIndex++) {
    $burstChild = pcntl_fork();
    if ($burstChild === -1) testStop('A process could not be forked to send an attempt.');
    if ($burstChild === 0) {
      while (microtime(TRUE) < $burstStart) usleep(1000);
      list ($childOutcome) = signInAccount('kim', 'not kim password');
      writeScratchFile($burstFolder.'/'.$burstIndex, (string)$childOutcome, 0600);
      exit(0); }
    $burstChildren[] = $burstChild; }
  foreach ($burstChildren as $burstChild) pcntl_waitpid($burstChild, $childStatus);
  for ($burstIndex = 0; $burstIndex < $burstSize; $burstIndex++) $burstOutcomes[] = (string)@file_get_contents($burstFolder.'/'.$burstIndex); }
$burstCounts = array_count_values($burstOutcomes);
check('of twice the limit of wrong passwords sent at once, only the limit are judged, & the rest are refused before their password is read',
  ($burstCounts['credentials-wrong'] ?? 0) === $attemptSettings['AttemptLimit'] && ($burstCounts['too-many'] ?? 0) === $burstSize - $attemptSettings['AttemptLimit']
  && attemptIsAllowed('signin', $kimName) === array(FALSE, $attemptSettings['AttemptLimit']) && attemptIsAllowed('signin', requestAddress()) === array(FALSE, $attemptSettings['AttemptLimit']),
  json_encode($burstOutcomes));
// Only a wrong password is a failure, so an attempt whose password was right takes back what it counted, whatever it was answered,
// & a sign in forgets its account's failures, as before. An attempt one subject refuses counts nothing against the other.
forgetFailedAttempts('signin', requestAddress());
forgetFailedAttempts('signin', $kimName);
list ($kimSignedIn, $kimKey) = signInAccount('kim', 'kim password');
$kimWrong = array(signInAccount('kim', 'not kim password')[0], signInAccount('kim', 'not kim password')[0]);
$countsAfterWrong = array(attemptIsAllowed('signin', $kimName)[1], attemptIsAllowed('signin', requestAddress())[1]);
list ($kimShort) = changeAccountPassword($kimKey, 'kim password', 'short');
list ($kimChecked) = checkKeyPassword($kimKey, 'kim password');
$countsAfterRight = array(attemptIsAllowed('signin', $kimName)[1], attemptIsAllowed('signin', requestAddress())[1]);
list ($kimAgain) = signInAccount('kim', 'kim password');
$countsAfterSignIn = array(attemptIsAllowed('signin', $kimName)[1], attemptIsAllowed('signin', requestAddress())[1]);
for ($wrongIndex = 0; $wrongIndex < $attemptSettings['AttemptLimit'] - 2; $wrongIndex++) $kimWrong[] = signInAccount('kim', 'not kim password')[0];
list ($kimRefused) = signInAccount('kim', 'not kim password');
$countsAfterRefused = array(attemptIsAllowed('signin', $kimName)[1], attemptIsAllowed('signin', requestAddress())[1]);
check('an attempt whose password was right counts nothing, a sign in forgets its account\'s failures, & one the address refuses counts nothing against the account',
  $kimSignedIn === 'signed-in' && $kimWrong === array_fill(0, $attemptSettings['AttemptLimit'], 'credentials-wrong') && $countsAfterWrong === array(2, 2) && $kimShort === 'password-short'
  && $kimChecked === '' && $countsAfterRight === array(2, 2) && $kimAgain === 'signed-in' && $countsAfterSignIn === array(0, 2) && $kimRefused === 'too-many'
  && $countsAfterRefused === array($attemptSettings['AttemptLimit'] - 2, $attemptSettings['AttemptLimit']),
  json_encode(array($kimSignedIn, $kimWrong, $countsAfterWrong, $kimShort, $kimChecked, $countsAfterRight, $kimAgain, $countsAfterSignIn, $kimRefused, $countsAfterRefused)));
// A code is the same. A wrong one is counted, & a right one, & a request refused before its code is read, take back what each counted.
forgetFailedAttempts('signin', requestAddress());
forgetFailedAttempts('code', requestAddress());
$codeWrong = confirmAccount('kim', '000000');
list ($kimCodeKept, $kimCode) = issueAccountCode($kimName, 'recover', 1800);
$codeRight = resetAccountPassword('kim', $kimCode, 'kim password two');
$codeShort = resetAccountPassword('kim', '000000', 'short');
list ($codeAllowed, $codeCounted) = attemptIsAllowed('code', requestAddress());
check('a wrong code is counted, & a right one, or one sent with a password too short, counts nothing', $codeWrong === 'code-wrong' && $kimCodeKept === TRUE
  && $codeRight === 'reset-done' && $codeShort === 'password-short' && $codeAllowed === TRUE && $codeCounted === 1, json_encode(array($codeWrong, $codeRight, $codeShort, $codeCounted)));
forgetFailedAttempts('code', requestAddress());
// An attempt whose record cannot be opened is refused, & that is a warning. A folder stands where its record would be.
list ($blockedSaltIsReady, $blockedSalt) = accountsSalt();
makeFolder(authenticationRecordPath('Limits', accountRecordName($blockedSalt, 'limit|signin', 'a subject whose record cannot be opened')), 0700);
$logBeforeBlocked = count($TestLog);
list ($blockedAllowed, $blockedCounted, $blockedClaim) = claimAttempt('signin', 'a subject whose record cannot be opened');
check('an attempt whose record cannot be opened is refused, counts nothing & is a warning', $blockedSaltIsReady === TRUE && $blockedAllowed === FALSE && $blockedClaim === 0
  && count(preg_grep('/^WARNING!!! An attempt of the kind signin could not be counted, because the record that counts it could not be opened or written, so it was refused\./', array_slice($TestLog, $logBeforeBlocked))) === 1,
  implode("\n", array_slice($TestLog, $logBeforeBlocked)));

// Part 14. A trade asked again, & a pass for an upload, from v5.1.5. A page sends each trade with a number of its own, & asks again
// with the same key & the same number where it had no answer, & is answered with the key it was answered with, while that key lives &
// has not been traded. A spent key with any other number, or with none, still ends the sign in. A pass signs in the one upload that
// presents it, begun within PassWindow seconds of the pass being given, however long it takes, & is spent as it is judged.
$TestUserLevel = TRUE;
forgetFailedAttempts('register', requestAddress());
$lenaName = makeAccount('lena', 'lena password one');
$tradeNonce = bin2hex(random_bytes(16));
list ($lenaOutcome, $lenaKey) = signIn('lena', 'lena password one');
list ($tradeOutcome, $tradedKey, $tradeIsJudged) = exchangeSignInKey($lenaKey, $tradeNonce);
$tradedRecord = signInOnDisk($tradedKey);
list ($againOutcome, $againKey, $againIsJudged) = exchangeSignInKey($lenaKey, $tradeNonce);
check('a trade asked again with its number is answered with the key it was answered with, which opens the keys the sign in keeps, & nothing is changed',
  $lenaOutcome === 'signed-in' && $tradeOutcome === 'exchanged' && $tradeIsJudged === TRUE && $againOutcome === 'exchanged' && $againIsJudged === TRUE && $againKey === $tradedKey
  && signInOnDisk($tradedKey) === $tradedRecord && preg_match('/^[a-f0-9]{64}$/D', (string)($tradedRecord['TradeSalt'] ?? '')) === 1 && keysFor($tradedKey)[0] === TRUE,
  json_encode(array($tradeOutcome, $againOutcome, $againKey === $tradedKey)));
check('the sign in keeps neither the number nor any secret, so a copy of the accounts folder works out no key', count(filesHolding($AccountLoc, $tradeNonce)) === 0
  && count(filesHolding($AccountLoc, substr($tradedKey, 32))) === 0 && count(filesHolding($AccountLoc, substr($lenaKey, 32))) === 0);
$logBeforeOther = count($TestLog);
list ($otherOutcome) = exchangeSignInKey($lenaKey, bin2hex(random_bytes(16)));
check('the spent key with any other number ends the sign in, as a copy of a key does, & that is a warning', $otherOutcome === 'ended' && signInOnDisk($tradedKey) === NULL
  && count(preg_grep('/^WARNING!!! A spent sign in key for lena was presented to be exchanged again/', array_slice($TestLog, $logBeforeOther))) === 1);
list ($plainSignedIn, $plainKey) = signIn('lena', 'lena password one');
list ($plainOutcome, $plainTraded) = exchangeSignInKey($plainKey, '');
$plainSalt = (string)(signInOnDisk($plainTraded)['TradeSalt'] ?? 'missing');
list ($plainAgain) = exchangeSignInKey($plainKey, $tradeNonce);
check('a trade sent without a number keeps no random bytes for one, & cannot be asked again', $plainSignedIn === 'signed-in' && $plainOutcome === 'exchanged' && $plainSalt === ''
  && $plainAgain === 'ended', json_encode(array($plainOutcome, $plainSalt, $plainAgain)));
list ($onwardSignedIn, $onwardKey) = signIn('lena', 'lena password one');
$onwardNonce = bin2hex(random_bytes(16));
list ($onwardFirst, $onwardOne) = exchangeSignInKey($onwardKey, $onwardNonce);
list ($onwardSecond, $onwardTwo) = exchangeSignInKey($onwardOne, bin2hex(random_bytes(16)));
list ($onwardAgain) = exchangeSignInKey($onwardKey, $onwardNonce);
check('a trade asked again once the key it handed out has been traded ends the sign in', $onwardFirst === 'exchanged' && $onwardSecond === 'exchanged' && $onwardAgain === 'ended'
  && signInOnDisk($onwardTwo) === NULL, json_encode(array($onwardFirst, $onwardSecond, $onwardAgain)));
list ($lateSignedIn, $lateKey) = signIn('lena', 'lena password one');
$lateNonce = bin2hex(random_bytes(16));
list ($lateFirst, $lateTraded) = exchangeSignInKey($lateKey, $lateNonce);
$lateLock = lockAuthenticationRecord($AccountLoc.'/SignIns/'.substr($lateKey, 0, 32).'.php', FALSE);
$lateLock[2]['CurrentIssued'] = time() - authenticationSettings()['KeyLifetime'] - 5;
saveAuthenticationRecord($lateLock[0], $lateLock[2]);
$logBeforeLate = count($TestLog);
list ($lateAgain) = exchangeSignInKey($lateKey, $lateNonce);
check('a trade asked again once the key it handed out has outlived its life is signed-out, because the sign in lapsed, & no warning says a copy was held',
  $lateFirst === 'exchanged' && $lateAgain === 'signed-out' && signInOnDisk($lateTraded) === NULL && count(preg_grep('/^WARNING!!! /', array_slice($TestLog, $logBeforeLate))) === 0,
  implode("\n", array_slice($TestLog, $logBeforeLate)));
$_POST = array('SignInNonce' => str_repeat('a1', 16), 'SignInNonceUpper' => str_repeat('A1', 16), 'SignInNonceShort' => str_repeat('a1', 15));
$noncesRead = array(authenticationInput('SignInNonce', 'nonce'), authenticationInput('SignInNonceUpper', 'nonce'), authenticationInput('SignInNonceShort', 'nonce'), authenticationInput('SignInNonceMissing', 'nonce'));
$_POST = array();
check('a trade\'s number is read only as 32 lower case hexadecimal digits, & the secret it makes needs all three of its parts', $noncesRead === array(array(str_repeat('a1', 16), TRUE), array('', FALSE), array('', FALSE), array('', FALSE))
  && tradeSecret(str_repeat('a', 64), str_repeat('b', 32), str_repeat('c', 64)) !== '' && tradeSecret(str_repeat('a', 64), str_repeat('B', 32), str_repeat('c', 64)) === ''
  && tradeSecret(str_repeat('a', 64), str_repeat('b', 31), str_repeat('c', 64)) === '' && tradeSecret(str_repeat('a', 64), str_repeat('b', 32), '') === ''
  && tradeSecret(str_repeat('a', 64), str_repeat('b', 32), str_repeat('c', 64)) !== tradeSecret(str_repeat('a', 64), str_repeat('b', 32), str_repeat('d', 64)), json_encode($noncesRead));
// A pass for an upload. Each request is made up here: $_FILES holds a field, as an upload's does, & REQUEST_TIME_FLOAT says when it began.
$passSettings = authenticationSettings();
list ($passSignedIn, $passKey) = signIn('lena', 'lena password one');
list ($passOutcome, $uploadPass) = issueUploadPass($passKey);
$passGiven = (float)(signInOnDisk($passKey)['Passes'][0]['Given'] ?? 0);
$_FILES = array('file' => array('name' => 'upload.txt', 'type' => 'text/plain', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0));
$_SERVER['REQUEST_TIME_FLOAT'] = $passGiven + 0.5;
list ($passIsValid, $passAccount, $passName, $passSignIn) = spendUploadPass($uploadPass);
list ($passAgain) = spendUploadPass($uploadPass);
check('a pass signs in the upload that presents it as the account whose sign in gave it, & is spent as it is judged, so a copy of the upload sent again is not signed in',
  $passSignedIn === 'signed-in' && $passOutcome === 'pass' && substr($uploadPass, 0, 32) === substr($passKey, 0, 32) && $uploadPass !== $passKey && $passIsValid === TRUE
  && $passName === $lenaName && (string)($passAccount['Username'] ?? '') === 'lena' && $passSignIn === substr($passKey, 0, 32) && $passAgain === FALSE
  && signInOnDisk($passKey)['Passes'] === array(), json_encode(array($passOutcome, $passIsValid, $passName === $lenaName, $passAgain)));
check('the sign in keeps only a hash of a pass, so a copy of the accounts folder holds no pass that works', count(filesHolding($AccountLoc, substr($uploadPass, 32))) === 0);
list ($earlyOutcome, $earlyPass) = issueUploadPass($passKey);
$_SERVER['REQUEST_TIME_FLOAT'] = (float)(signInOnDisk($passKey)['Passes'][0]['Given'] ?? 0) - 1;
list ($earlyIsValid) = spendUploadPass($earlyPass);
list ($lateOutcome, $latePass) = issueUploadPass($passKey);
$_SERVER['REQUEST_TIME_FLOAT'] = (float)(signInOnDisk($passKey)['Passes'][0]['Given'] ?? 0) + $passSettings['PassWindow'] + 1;
list ($latePassIsValid) = spendUploadPass($latePass);
check('a request begun before its pass was given, or more than PassWindow seconds after, is not signed in by it, & the pass is spent all the same',
  $earlyOutcome === 'pass' && $earlyIsValid === FALSE && $lateOutcome === 'pass' && $latePassIsValid === FALSE && $passSettings['PassWindow'] === 5 && signInOnDisk($passKey)['Passes'] === array());
// --Sign In Upload Pass Window-- is read through the contract's name for it, is 5 where it is not set, & is held to at least 1 & at most a key's life.
$EngineSettingNames['SignInUploadPassWindow'] = 'TestPassWindow';
$windowsRead = array();
foreach (array(12, 0, -4, 9999) as $TestPassWindow) $windowsRead[] = authenticationSettings()['PassWindow'];
unset($EngineSettingNames['SignInUploadPassWindow'], $TestPassWindow);
check('--Sign In Upload Pass Window-- sets the window, which is never under 1 second or over a key\'s life', $windowsRead === array(12, 1, 1, authenticationSettings()['KeyLifetime'])
  && authenticationSettings()['PassWindow'] === 5, json_encode($windowsRead));
list ($bareOutcome, $barePass) = issueUploadPass($passKey);
$_SERVER['REQUEST_TIME_FLOAT'] = (float)(signInOnDisk($passKey)['Passes'][0]['Given'] ?? 0) + 0.5;
$_FILES = array();
list ($bareIsValid) = spendUploadPass($barePass);
$barePassesKept = count(signInOnDisk($passKey)['Passes']);
$_FILES = array('file' => array('name' => 'upload.txt', 'type' => 'text/plain', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0));
list ($bareThenValid) = spendUploadPass($barePass);
check('a pass signs in only a request that carries an upload, & one that carries none leaves it unspent', $bareOutcome === 'pass' && $bareIsValid === FALSE && $barePassesKept === 1 && $bareThenValid === TRUE);
$passesGiven = array();
for ($passNumber = 0; $passNumber < 17; $passNumber++) $passesGiven[] = issueUploadPass($passKey)[1];
$_SERVER['REQUEST_TIME_FLOAT'] = microtime(TRUE);
$passesKept = count(signInOnDisk($passKey)['Passes']);
list ($oldestIsValid) = spendUploadPass($passesGiven[0]);
list ($newestIsValid) = spendUploadPass($passesGiven[16]);
check('a sign in keeps its newest 16 passes, & the oldest given before them signs nothing in', $passesKept === 16 && $oldestIsValid === FALSE && $newestIsValid === TRUE);
list ($endedPassOutcome, $endedPass) = issueUploadPass($passKey);
$_SERVER['REQUEST_TIME_FLOAT'] = microtime(TRUE);
signOutKey($passKey);
list ($endedIsValid) = spendUploadPass($endedPass);
list ($strangerOutcome, $strangerPass) = issueUploadPass(substr($passKey, 0, 32).bin2hex(random_bytes(32)));
check('a pass signs nothing in once its sign in is over, & a key that signs nothing in is given none', $endedPassOutcome === 'pass' && $endedIsValid === FALSE && $strangerOutcome === 'signed-out'
  && $strangerPass === '');
// A pass given before its account is disabled, or before the account takes a new password, signs nothing in, because either ends the sign
// in & leaves its record on the disk, where the pass is found & spent all the same. Each upload begins half a second after its pass was
// given, so only the sign in decides. Purple_Team REL-HRConvert2-v4.4.7 finding 6 asked for both, from v5.1.7.
list ($disabledSignedIn, $disabledKey) = signIn('lena', 'lena password one');
list ($disabledPassOutcome, $disabledPass) = issueUploadPass($disabledKey);
list ($lenaDisabled) = changeAccountByAdministrator('lena', 'disable');
$_SERVER['REQUEST_TIME_FLOAT'] = (float)(signInOnDisk($disabledKey)['Passes'][0]['Given'] ?? 0) + 0.5;
$disabledSpent = spendUploadPass($disabledPass);
list ($lenaEnabled) = changeAccountByAdministrator('lena', 'enable');
check('a pass given before its account is disabled signs nothing in, though its sign in\'s record is still on the disk, & is spent all the same',
  $disabledSignedIn === 'signed-in' && $disabledPassOutcome === 'pass' && $lenaDisabled === TRUE && $lenaEnabled === TRUE && $disabledSpent === array(FALSE, array(), '', '')
  && (signInOnDisk($disabledKey)['Passes'] ?? NULL) === array(), json_encode(array($disabledPassOutcome, $lenaDisabled, $disabledSpent[0], $disabledSpent[2] === $lenaName)));
list ($renewedSignedIn, $renewedKey) = signIn('lena', 'lena password one');
list ($renewedPassOutcome, $renewedPass) = issueUploadPass($renewedKey);
list ($renewedOutcome) = changeAccountPassword($renewedKey, 'lena password one', 'lena password two');
$_SERVER['REQUEST_TIME_FLOAT'] = (float)(signInOnDisk($renewedKey)['Passes'][0]['Given'] ?? 0) + 0.5;
$renewedSpent = spendUploadPass($renewedPass);
check('a pass given before its account takes a new password signs nothing in, though its sign in\'s record is still on the disk, & is spent all the same',
  $renewedSignedIn === 'signed-in' && $renewedPassOutcome === 'pass' && $renewedOutcome === 'password-changed' && $renewedSpent === array(FALSE, array(), '', '')
  && (signInOnDisk($renewedKey)['Passes'] ?? NULL) === array(), json_encode(array($renewedPassOutcome, $renewedOutcome, $renewedSpent[0], $renewedSpent[2] === $lenaName)));
$_FILES = array();
unset($_SERVER['REQUEST_TIME_FLOAT']);

// Part 15. A pass that keeps keys, from v5.1.7. A pass keeps the encryption keys its sign in keeps for the key that asks for it,
// opened with that key & wrapped again for the pass's own secret, so the upload the pass signs in opens them with the pass once its page's
// key is spent. Each upload is made up as Part 14 makes one up, & sends SignInPass beside its key, as a page does. $SignedInAccount is set
// as adoptAuthenticationIdentity() sets it where a pass signs an upload in, because that function is not lifted. Every key opened is held
// to the one lena's password opens with sodium alone. Her password is the one the checks above gave her, from v5.1.7, where canon's suite
// changed it before this part, as HRCloud3's did not.
$TestUserLevel = TRUE;
$madeUpload = array('file' => array('name' => 'upload.txt', 'type' => 'text/plain', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0));
$lenaKeys = keysOnDisk($lenaName);
$lenaKeyId = (string)($lenaKeys['Keys'][0]['Id'] ?? '');
$lenaKey = unwrapIndependently((string)($lenaKeys['Keys'][0]['Wrap'] ?? ''), $lenaKeyId, 'lena password two', (string)($lenaKeys['KeySalt'] ?? ''), (string)($lenaKeys['KeyCost'] ?? ''));
list ($ringSignedIn, $ringKey) = signIn('lena', 'lena password two');
$ringSignIn = substr($ringKey, 0, 32);
list ($ringOutcome, $ringPass) = issueUploadPass($ringKey);
$ringKept = signInOnDisk($ringKey);
$ringGiven = $ringKept['Passes'][0] ?? array();
check('a pass keeps the keys its sign in keeps, wrapped for the pass alone, so the key that asked for it opens nothing of it, & the disk holds neither key nor pass',
  $ringSignedIn === 'signed-in' && $ringOutcome === 'pass' && strlen((string)$lenaKey) === 32 && keysFor($ringKey)[1] === array($lenaKeyId => $lenaKey)
  && openKeyRing((string)($ringGiven['KeyRing'] ?? ''), substr($ringPass, 32), $ringSignIn) === array(TRUE, array($lenaKeyId => $lenaKey))
  && openKeyRing((string)($ringGiven['KeyRing'] ?? ''), substr($ringKey, 32), $ringSignIn)[0] === FALSE && (string)($ringGiven['KeyRing'] ?? '') !== (string)($ringKept['KeyRing'] ?? '')
  && count(filesHolding($AccountLoc, bin2hex((string)$lenaKey))) === 0 && count(filesHolding($AccountLoc, (string)$lenaKey)) === 0 && count(filesHolding($AccountLoc, substr($ringPass, 32))) === 0,
  json_encode(array($ringOutcome, array_keys($ringGiven))));
list ($firstTrade, $ringOnce) = exchangeSignInKey($ringKey, bin2hex(random_bytes(16)));
list ($secondTrade, $ringTwice) = exchangeSignInKey($ringOnce, bin2hex(random_bytes(16)));
$_FILES = $madeUpload;
$_SERVER['REQUEST_TIME_FLOAT'] = (float)($ringGiven['Given'] ?? 0) + 0.5;
list ($ringPassIsValid, $ringAccount, $ringName, $ringPassSignIn) = spendUploadPass($ringPass);
$ringLeft = $UploadPassRing;
$SignedInAccount = array('Name' => $ringName, 'Username' => (string)($ringAccount['Username'] ?? ''), 'Folder' => (string)($ringAccount['Folder'] ?? ''), 'SignIn' => $ringPassSignIn);
$_POST = array('SignInKey' => $ringKey, 'SignInPass' => $ringPass);
$passKeys = signedInUserKeys();
$_POST = array();
check('an upload sent with a key two trades spent is signed in by its pass, & opens the keys the pass keeps with it, which leave the sign in\'s record with the pass',
  $firstTrade === 'exchanged' && $secondTrade === 'exchanged' && presentSignInKey($ringKey)[0] === FALSE && $ringPassIsValid === TRUE && $ringLeft === (string)($ringGiven['KeyRing'] ?? 'x')
  && $passKeys === array(TRUE, array($lenaKeyId => $lenaKey), (string)($ringAccount['Folder'] ?? ''), '') && signInOnDisk($ringTwice)['Passes'] === array()
  && keysFor($ringTwice)[1] === array($lenaKeyId => $lenaKey), json_encode(array($firstTrade, $secondTrade, $ringPassIsValid, $passKeys[0], $passKeys[3])));
list ($graceTrade, $ringThrice) = exchangeSignInKey($ringTwice, bin2hex(random_bytes(16)));
list ($graceOutcome, $gracePass) = issueUploadPass($ringTwice);
$graceGiven = signInOnDisk($ringThrice)['Passes'][0] ?? array();
check('a pass asked for with the key before the newest, while that key is still good, keeps the keys it opens', $graceTrade === 'exchanged' && $graceOutcome === 'pass'
  && openKeyRing((string)($graceGiven['KeyRing'] ?? ''), substr($gracePass, 32), $ringSignIn) === array(TRUE, array($lenaKeyId => $lenaKey)), json_encode(array($graceTrade, $graceOutcome)));
$_SERVER['REQUEST_TIME_FLOAT'] = (float)($graceGiven['Given'] ?? 0) + authenticationSettings()['PassWindow'] + 1;
list ($lateRingIsValid) = spendUploadPass($gracePass);
$lateLeft = $UploadPassRing;
$SignedInAccount = array('Name' => $ringName, 'Username' => 'lena', 'Folder' => (string)($ringAccount['Folder'] ?? ''), 'SignIn' => $ringSignIn);
$_POST = array('SignInKey' => $ringKey, 'SignInPass' => $gracePass);
$lateKeys = signedInUserKeys();
$_POST = array();
check('a pass taken up too late leaves no keys for its request, so nothing it kept opens, even for a request held as its sign in\'s', $lateRingIsValid === FALSE && $lateLeft === ''
  && $lateKeys[0] === FALSE && $lateKeys[1] === array() && signInOnDisk($ringThrice)['Passes'] === array(), json_encode(array($lateRingIsValid, $lateKeys[3])));
list ($damageOutcome, $damagePass) = issueUploadPass($ringThrice);
$damageLock = lockAuthenticationRecord($AccountLoc.'/SignIns/'.$ringSignIn.'.php', FALSE);
$damagedRing = (string)($damageLock[2]['Passes'][0]['KeyRing'] ?? '');
$damageLock[2]['Passes'][0]['KeyRing'] = substr($damagedRing, 0, -2).((substr($damagedRing, -2) === '00') ? '01' : '00');
saveAuthenticationRecord($damageLock[0], $damageLock[2]);
$_SERVER['REQUEST_TIME_FLOAT'] = (float)($damageLock[2]['Passes'][0]['Given'] ?? 0) + 0.5;
list ($damagedIsValid, $damagedAccount, $damagedName, $damagedSignIn) = spendUploadPass($damagePass);
$SignedInAccount = array('Name' => $damagedName, 'Username' => (string)($damagedAccount['Username'] ?? ''), 'Folder' => (string)($damagedAccount['Folder'] ?? ''), 'SignIn' => $damagedSignIn);
$logBeforeDamage = count($TestLog);
$_POST = array('SignInKey' => $ringKey, 'SignInPass' => $damagePass);
$damagedKeys = signedInUserKeys();
$_POST = array();
check('keys a pass keeps that were changed on the disk open nothing, & that is a warning, as the page is asked to sign in again', $damageOutcome === 'pass' && $damagedRing !== ''
  && $damagedIsValid === TRUE && $damagedKeys === array(FALSE, array(), (string)($damagedAccount['Folder'] ?? ''), 'no-keys')
  && count(preg_grep('/^WARNING!!! The encryption keys the pass of an upload by lena keeps could not be opened, so its page is asked to sign in again\.$/', array_slice($TestLog, $logBeforeDamage))) === 1,
  implode("\n", array_slice($TestLog, $logBeforeDamage)));
$brokenLock = lockAuthenticationRecord($AccountLoc.'/SignIns/'.$ringSignIn.'.php', FALSE);
$brokenRing = (string)($brokenLock[2]['KeyRing'] ?? '');
$brokenLock[2]['KeyRing'] = substr($brokenRing, 0, -2).((substr($brokenRing, -2) === '00') ? '01' : '00');
saveAuthenticationRecord($brokenLock[0], $brokenLock[2]);
$logBeforeBroken = count($TestLog);
list ($brokenOutcome, $brokenPass) = issueUploadPass($ringThrice);
$brokenGiven = (array)(signInOnDisk($ringThrice)['Passes'] ?? array());
$brokenLast = (array)end($brokenGiven);
check('a sign in whose keys do not open gives a pass that keeps none, & that is a warning', $brokenOutcome === 'pass' && $brokenRing !== '' && array_key_exists('Hash', $brokenLast)
  && !array_key_exists('KeyRing', $brokenLast)
  && count(preg_grep('/^WARNING!!! The encryption keys a sign in kept could not be wrapped for a pass it gave, so an upload the pass signs in cannot be sealed at the user level, & its page must sign in again\.$/',
  array_slice($TestLog, $logBeforeBroken))) === 1, implode("\n", array_slice($TestLog, $logBeforeBroken)));
// From v5.1.8, REL-HRCloud3-v1.1.5 finding 2. A pass whose account was disabled, or given a new password, since the pass was given
// signs nothing in, & leaves no keys for its request, though its sign in's record still holds it, because spendUploadPass() asks
// signInIsLive() of the sign in. Each pass is spent all the same. changeAccountByAdministrator() was lifted for Part 11.
forgetFailedAttempts('register', requestAddress());
makeAccount('pia', 'pia password one');
list ($piaSignedIn, $piaKey) = signIn('pia', 'pia password one');
list ($piaOutcome, $piaPass) = issueUploadPass($piaKey);
$piaGiven = signInOnDisk($piaKey)['Passes'][0] ?? array();
list ($piaDisabled) = changeAccountByAdministrator('pia', 'disable');
$piaHeld = count((array)(signInOnDisk($piaKey)['Passes'] ?? array()));
$_FILES = $madeUpload;
$_SERVER['REQUEST_TIME_FLOAT'] = (float)($piaGiven['Given'] ?? 0) + 0.5;
list ($piaIsValid, $piaAccount, $piaName, $piaSignIn) = spendUploadPass($piaPass);
$piaLeft = $UploadPassRing;
check('a pass whose account was disabled since it was given signs nothing in, & leaves no keys, though its sign in\'s record held it, & is spent',
  $piaSignedIn === 'signed-in' && $piaOutcome === 'pass' && (string)($piaGiven['KeyRing'] ?? '') !== '' && $piaDisabled === TRUE && $piaHeld === 1 && $piaIsValid === FALSE && $piaLeft === ''
  && $piaAccount === array() && $piaName === '' && $piaSignIn === '' && (array)(signInOnDisk($piaKey)['Passes'] ?? array('x')) === array(), json_encode(array($piaSignedIn, $piaOutcome, $piaDisabled, $piaHeld, $piaIsValid)));
forgetFailedAttempts('register', requestAddress());
makeAccount('quill', 'quill password one');
list ($quillSignedIn, $quillKey) = signIn('quill', 'quill password one');
list ($quillOtherIn, $quillOtherKey) = signIn('quill', 'quill password one');
list ($quillOutcome, $quillPass) = issueUploadPass($quillKey);
$quillGiven = signInOnDisk($quillKey)['Passes'][0] ?? array();
list ($quillChange) = changeAccountPassword($quillOtherKey, 'quill password one', 'quill password two');
$quillHeld = count((array)(signInOnDisk($quillKey)['Passes'] ?? array()));
$_SERVER['REQUEST_TIME_FLOAT'] = (float)($quillGiven['Given'] ?? 0) + 0.5;
list ($quillIsValid, $quillAccount, $quillName, $quillSignIn) = spendUploadPass($quillPass);
$quillLeft = $UploadPassRing;
check('& so does one whose account was given a new password since, from another sign in', $quillSignedIn === 'signed-in' && $quillOtherIn === 'signed-in' && $quillOutcome === 'pass'
  && (string)($quillGiven['KeyRing'] ?? '') !== '' && $quillChange === 'password-changed' && $quillHeld === 1 && $quillIsValid === FALSE && $quillLeft === '' && $quillAccount === array()
  && $quillSignIn === '', json_encode(array($quillSignedIn, $quillOtherIn, $quillOutcome, $quillChange, $quillHeld, $quillIsValid)));
// From v5.1.8, the Inspector's I115-06. A pass's keys are opened only for a request held as the pass's own sign in, so a request
// held as one sign in that presents the pass of another, with that pass's keys left for it, opens nothing, & is answered signed-out.
list ($otherIn, $otherKey) = signIn('lena', 'lena password two');
list ($otherOutcome, $otherPass) = issueUploadPass($otherKey);
$otherGiven = signInOnDisk($otherKey)['Passes'][0] ?? array();
$UploadPassRing = (string)($otherGiven['KeyRing'] ?? '');
$SignedInAccount = array('Name' => $ringName, 'Username' => 'lena', 'Folder' => (string)($ringAccount['Folder'] ?? ''), 'SignIn' => $ringSignIn);
$logBeforeOther = count($TestLog);
$_POST = array('SignInKey' => $ringKey, 'SignInPass' => $otherPass);
$crossedKeys = signedInUserKeys();
$_POST = array('SignInKey' => $ringKey, 'SignInPass' => $otherPass);
$SignedInAccount['SignIn'] = substr($otherKey, 0, 32);
$ownKeys = signedInUserKeys();
$_POST = array();
check('a request held as one sign in that presents the pass of another opens none of its keys, & is answered signed-out, with no warning, where the pass\'s own sign in opens them',
  $otherIn === 'signed-in' && $otherOutcome === 'pass' && $UploadPassRing !== '' && substr($otherKey, 0, 32) !== $ringSignIn && $crossedKeys === array(FALSE, array(), '', 'signed-out')
  && $ownKeys === array(TRUE, array($lenaKeyId => $lenaKey), (string)($ringAccount['Folder'] ?? ''), '') && count(array_slice($TestLog, $logBeforeOther)) === 0,
  json_encode(array($crossedKeys[0], $crossedKeys[3], $ownKeys[0], $ownKeys[3])).implode("\n", array_slice($TestLog, $logBeforeOther)));
$UploadPassRing = '';
$TestUserLevel = FALSE;
forgetFailedAttempts('register', requestAddress());
makeAccount('nora', 'nora password');
list ($noraSignedIn, $noraKey) = signIn('nora', 'nora password');
$logBeforeNora = count($TestLog);
list ($noraOutcome, $noraPass) = issueUploadPass($noraKey);
$noraGiven = signInOnDisk($noraKey)['Passes'][0] ?? array();
check('a sign in that keeps no keys gives a pass that keeps none, & warns of nothing', $noraSignedIn === 'signed-in' && $noraOutcome === 'pass'
  && (string)(signInOnDisk($noraKey)['KeyRing'] ?? '') === '' && array_keys($noraGiven) === array('Hash', 'Given') && count(preg_grep('/^WARNING!!! /', array_slice($TestLog, $logBeforeNora))) === 0,
  json_encode(array_keys($noraGiven)));
$TestUserLevel = TRUE;
$_FILES = $_POST = $SignedInAccount = array();
$UploadPassRing = '';
unset($_SERVER['REQUEST_TIME_FLOAT']);

// Part 16. The limit on attempts for the password a signed in page gives again, from v5.1.7, which checkSignInPassword() counts,
// for keys & for administration. Each check is counted as it is made, before its password is checked, as Part 13
// holds signing in to. Twice the limit of processes, forked here, each send a wrong password with one page's key at one moment.
forgetFailedAttempts('register', requestAddress());
$oscarName = makeAccount('oscar', 'oscar password');
list ($oscarSignedIn, $oscarKey) = signIn('oscar', 'oscar password');
forgetFailedAttempts('signin', requestAddress());
forgetFailedAttempts('signin', $oscarName);
$checkOutcomes = array();
if (!function_exists('pcntl_fork') or !function_exists('pcntl_waitpid')) $checkOutcomes[] = 'PHP\'s pcntl extension is not loaded here, so no checks could be sent at once.';
else {
  $checkFolder = makeFolder(scratchPath('checkburst'), 0700);
  $checkStart = microtime(TRUE) + 1;
  $checkChildren = array();
  for ($checkIndex = 0; $checkIndex < $burstSize; $checkIndex++) {
    $checkChild = pcntl_fork();
    if ($checkChild === -1) testStop('A process could not be forked to check a password.');
    if ($checkChild === 0) {
      while (microtime(TRUE) < $checkStart) usleep(1000);
      list ($childOutcome) = checkKeyPassword($oscarKey, 'not oscar password');
      writeScratchFile($checkFolder.'/'.$checkIndex, (string)$childOutcome, 0600);
      exit(0); }
    $checkChildren[] = $checkChild; }
  foreach ($checkChildren as $checkChild) pcntl_waitpid($checkChild, $childStatus);
  for ($checkIndex = 0; $checkIndex < $burstSize; $checkIndex++) $checkOutcomes[] = (string)@file_get_contents($checkFolder.'/'.$checkIndex); }
$checkCounts = array_count_values($checkOutcomes);
check('of twice the limit of wrong passwords a signed in page gives again at once, only the limit are judged, & the rest are refused before their password is read',
  $oscarSignedIn === 'signed-in' && ($checkCounts['credentials-wrong'] ?? 0) === $attemptSettings['AttemptLimit'] && ($checkCounts['too-many'] ?? 0) === $burstSize - $attemptSettings['AttemptLimit']
  && attemptIsAllowed('signin', $oscarName) === array(FALSE, $attemptSettings['AttemptLimit']) && attemptIsAllowed('signin', requestAddress()) === array(FALSE, $attemptSettings['AttemptLimit']),
  json_encode($checkOutcomes));
forgetFailedAttempts('signin', requestAddress());
forgetFailedAttempts('signin', $oscarName);

// Part 17. How long a wrong password takes to refuse, from v5.1.7. The command line hashes with bcrypt & a web request with Argon2id, so
// accounts of both are kept at once, & a username may have no account. Each check is held to one amount of work: one check with Argon2id, at what
// PHP makes a new hash with, & bcrypt's at a cost of 12. The functions that hash, check & sign in are lifted twice more: into WebPhp, where they run as
// a web request's PHP runs them, & into OldPhp, where defined() & password_get_info() answer as a PHP built without Argon2id answers.
// password_verify() is counted in both. Then the time itself is measured, through signing in.
$passwordFunctions = array('accountBcryptCost', 'hashAccountPassword', 'unknownAccountHash', 'verifyAccountPassword', 'signInAccount');
define('WebPhp\\PHP_SAPI', 'apache2handler');
define('OldPhp\\PHP_SAPI', 'apache2handler');
standInFor('WebPhp', array('password_verify'));
standInFor('OldPhp', array('password_verify', 'password_get_info', 'defined'));
liftFunctionsInto('WebPhp', $authenticationCoreFile, $passwordFunctions, array());
liftFunctionsInto('OldPhp', $authenticationCoreFile, $passwordFunctions, array());
$oldPhpHooks = array(
  'defined' => function ($arguments) { return array('answer', $arguments[0] !== 'PASSWORD_ARGON2ID' && defined($arguments[0])); },
  'password_get_info' => function ($arguments) { return (strpos((string)$arguments[0], '$argon2') === 0) ? array('answer', array('algo' => NULL, 'algoName' => 'unknown', 'options' => array())) : NULL; },
  'password_verify' => function ($arguments) { return (strpos((string)$arguments[1], '$argon2') === 0) ? array('answer', FALSE) : NULL; });

// Says what work a wrong password is refused with: the parameters of each check with Argon2id, & bcrypt's as two to the power of each cost, added up.
function workOfWrongPassword($checkFunction, $keptHash, $keptScheme, $phpHooks) {
  $checkedHashes = array();
  $phpHooks['password_verify'] = function ($arguments) use (&$checkedHashes) { $checkedHashes[] = (string)$arguments[1]; return array('answer', FALSE); };
  setHooks($phpHooks);
  $wrongIsRight = $checkFunction('not the password', $keptHash, $keptScheme);
  setHooks(array());
  $argonChecks = array();
  $bcryptWork = 0;
  foreach ($checkedHashes as $checkedHash) {
    $hashFacts = password_get_info($checkedHash);
    if ($hashFacts['algoName'] === 'bcrypt') $bcryptWork += 2 ** $hashFacts['options']['cost'];
    else $argonChecks[] = ($hashFacts['algoName'] === 'argon2id') ? $hashFacts['options'] : $checkedHash; }
  return array($wrongIsRight, $argonChecks, $bcryptWork); }

// Gives an account a password hash as it would have been kept, & hands back its record name.
function keepPasswordHash($accountUsername, $keptHash, $keptScheme) {
  list ($accountWasFound, $accountRecord, $accountName, $accountPath) = accountByUsername($accountUsername);
  list ($accountHandle, $recordWasRead, $lockedRecord) = lockAuthenticationRecord($accountPath, FALSE);
  if (!$accountWasFound or !$recordWasRead) testStop('The account '.$accountUsername.' could not be given a password hash.');
  $lockedRecord['PasswordHash'] = $keptHash;
  $lockedRecord['PasswordScheme'] = $keptScheme;
  saveAuthenticationRecord($accountHandle, $lockedRecord);
  return $accountName; }

// Reads the password hash & the scheme an account keeps.
function keptPasswordHash($accountUsername) {
  list ($accountWasFound, $accountRecord) = accountByUsername($accountUsername);
  return array((string)($accountRecord['PasswordHash'] ?? ''), (string)($accountRecord['PasswordScheme'] ?? '')); }

$keyedPassword = base64_encode(hash_hmac('sha256', 'paula password', 'HRC2-PASSWORD', TRUE));
list ($commandLineHash, $commandLineScheme) = hashAccountPassword('paula password');
list ($webHash, $webScheme) = WebPhp\hashAccountPassword('paula password');
setHooks($oldPhpHooks);
list ($oldWebHash, $oldWebScheme) = OldPhp\hashAccountPassword('paula password');
setHooks(array());
$argonDefaults = array('memory_cost' => PASSWORD_ARGON2_DEFAULT_MEMORY_COST, 'time_cost' => PASSWORD_ARGON2_DEFAULT_TIME_COST, 'threads' => PASSWORD_ARGON2_DEFAULT_THREADS);
check('the command line, & a web request whose PHP has no Argon2id, hash with bcrypt over an HMAC at a cost of 12, & any other web request with Argon2id',
  $commandLineScheme === 'bcrypt-hmac' && strpos($commandLineHash, '$2y$12$') === 0 && $oldWebScheme === 'bcrypt-hmac' && strpos($oldWebHash, '$2y$12$') === 0
  && $webScheme === 'argon2id' && password_get_info($webHash)['options'] === $argonDefaults,
  implode(' ', array($commandLineScheme, $commandLineHash, $oldWebScheme, $oldWebHash, $webScheme, $webHash)));

$keptHashes = array('no account' => array('', ''), 'the hash a web request keeps' => array($webHash, $webScheme), 'the hash the command line keeps' => array($commandLineHash, $commandLineScheme),
  'a bcrypt hash of cost 10' => array(password_hash($keyedPassword, PASSWORD_BCRYPT, array('cost' => 10)), 'bcrypt-hmac'),
  'a bcrypt hash of cost 11' => array(password_hash($keyedPassword, PASSWORD_BCRYPT, array('cost' => 11)), 'bcrypt-hmac'), 'a hash PHP cannot read' => array('damaged', 'bcrypt-hmac'));
$webWork = $oldWork = array();
foreach ($keptHashes as $keptWhat => $keptHash) {
  $webWork[$keptWhat] = workOfWrongPassword('WebPhp\verifyAccountPassword', $keptHash[0], $keptHash[1], array());
  $oldWork[$keptWhat] = workOfWrongPassword('OldPhp\verifyAccountPassword', $keptHash[0], $keptHash[1], $oldPhpHooks); }
check('a wrong password is refused with the same work whatever is kept: one check with Argon2id as PHP makes a new hash, & bcrypt\'s at a cost of 12',
  count($webWork) === 6 && count(array_filter($webWork, function ($checkedWork) use ($argonDefaults) { return $checkedWork === array(FALSE, array($argonDefaults), 4096); })) === 6, json_encode($webWork));
check('where the web server\'s PHP has no Argon2id, a wrong password is refused with bcrypt\'s work at a cost of 12, whatever is kept, & nothing is asked of Argon2id',
  count($oldWork) === 6 && count(array_filter($oldWork, function ($checkedWork) { return $checkedWork === array(FALSE, array(), 4096); })) === 6, json_encode($oldWork));

$rightAnswers = $wrongAnswers = array();
foreach (array('the hash a web request keeps', 'the hash the command line keeps', 'a bcrypt hash of cost 10') as $keptWhat) {
  $rightAnswers[] = WebPhp\verifyAccountPassword('paula password', $keptHashes[$keptWhat][0], $keptHashes[$keptWhat][1]);
  $wrongAnswers[] = WebPhp\verifyAccountPassword('paula passwore', $keptHashes[$keptWhat][0], $keptHashes[$keptWhat][1]);
  $wrongAnswers[] = WebPhp\verifyAccountPassword('paula password', $keptHashes[$keptWhat][0], ($keptHashes[$keptWhat][1] === 'argon2id') ? 'bcrypt-hmac' : 'argon2id'); }
list ($longHash, $longScheme) = hashAccountPassword(str_repeat('p', 80).'a');
$rightAnswers[] = WebPhp\verifyAccountPassword(str_repeat('p', 80).'a', $longHash, $longScheme);
$wrongAnswers[] = WebPhp\verifyAccountPassword(str_repeat('p', 80).'b', $longHash, $longScheme);
check('the right password is right with each hash an account may keep, & nothing else is, nor two long passwords that differ at their ends',
  $rightAnswers === array(TRUE, TRUE, TRUE, TRUE) && $wrongAnswers === array_fill(0, 7, FALSE), json_encode(array($rightAnswers, $wrongAnswers)));

forgetFailedAttempts('register', requestAddress());
makeAccount('paula', 'paula password');
makeAccount('quinn', 'paula password');
makeAccount('ruben', 'paula password');
keepPasswordHash('quinn', $webHash, $webScheme);
keepPasswordHash('ruben', $keptHashes['a bcrypt hash of cost 10'][0], 'bcrypt-hmac');
$paulaBefore = keptPasswordHash('paula');
$TestLog = array_values($TestLog);
$linesBefore = count($TestLog);
setHooks($oldPhpHooks);
$oldPhpOutcomes = array();
foreach (array('paula', 'quinn', 'ruben') as $signingIn) {
  forgetFailedAttempts('signin', requestAddress());
  list ($oldPhpOutcomes[]) = OldPhp\signInAccount($signingIn, 'paula password'); }
setHooks(array());
$argonWarnings = preg_grep('/^WARNING!!! A password kept with Argon2id could not be checked/', array_slice($TestLog, $linesBefore));
check('an account the command line gave its password signs in where the web server\'s PHP has no Argon2id, & one kept with Argon2id is refused & says why',
  $oldPhpOutcomes === array('signed-in', 'credentials-wrong', 'signed-in') && count($argonWarnings) === 1, json_encode(array($oldPhpOutcomes, $argonWarnings)));
check('there, a bcrypt hash of a lower cost is replaced by one of 12 as its user signs in, & one of 12 is kept as it is',
  keptPasswordHash('paula') === $paulaBefore && strpos(keptPasswordHash('ruben')[0], '$2y$12$') === 0 && keptPasswordHash('ruben')[1] === 'bcrypt-hmac',
  json_encode(array($paulaBefore, keptPasswordHash('paula'), keptPasswordHash('ruben'))));
forgetFailedAttempts('signin', requestAddress());
list ($webPhpOutcome) = WebPhp\signInAccount('paula', 'paula password');
check('where the web server\'s PHP has Argon2id, the same account signs in, & keeps a hash made with it from then on',
  $webPhpOutcome === 'signed-in' && keptPasswordHash('paula')[1] === 'argon2id' && strpos(keptPasswordHash('paula')[0], '$argon2id$') === 0, json_encode(array($webPhpOutcome, keptPasswordHash('paula'))));

// The time itself, as a page sees it. Each kind of account is refused in turn, so a machine that slows down slows them all.
keepPasswordHash('paula', $commandLineHash, $commandLineScheme);
keepPasswordHash('quinn', $webHash, $webScheme);
keepPasswordHash('ruben', $keptHashes['a bcrypt hash of cost 10'][0], 'bcrypt-hmac');
$refusalTimes = $refusalOutcomes = array();
for ($timedRound = 0; $timedRound < 5; $timedRound++) foreach (array('paula', 'quinn', 'ruben', 'nobodyhere') as $refusedName) {
  forgetFailedAttempts('signin', requestAddress());
  forgetFailedAttempts('signin', accountByUsername($refusedName)[2]);
  $refusalStart = hrtime(TRUE);
  list ($refusalOutcomes[]) = signInAccount($refusedName, 'not the password');
  $refusalTimes[$refusedName][] = (hrtime(TRUE) - $refusalStart) / 1000000; }
$refusalMedians = array();
foreach ($refusalTimes as $refusedName => $timesTaken) {
  sort($timesTaken);
  $refusalMedians[$refusedName] = round($timesTaken[2], 1); }
check('signing in with a wrong password takes as long for an account the command line gave its password, one a web request did, one of an earlier version & a username no account has',
  array_unique($refusalOutcomes) === array('credentials-wrong') && max($refusalMedians) < min($refusalMedians) * 1.5, json_encode(array(array_unique($refusalOutcomes), $refusalMedians)).' ms');
forgetFailedAttempts('signin', requestAddress());

check('nothing was ever logged as an error but the one record of keys this suite damaged on purpose, & the one it kept from being written',
  count(preg_grep('/^ERROR!!! (?!43004|43003, The encryption keys of gina could not be written)/', $TestLog)) === 0, implode("\n", $TestLog));

finish('test_userkeys');
