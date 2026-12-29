<?php
// HRProprietary Engine v5.1.0. The unit suite of the Encryption Core, held to every rule ABOUT_ENCRYPTION.txt says it has, from
// v5.1.0, & from v5.1.0 to every rule it says a user's own key, its recovery key & the keys a sign in keeps have.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_encryption-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// It lifts every function of the tree's own Resources/Engine/Cores/encryptionCore.php, & the functions they call out of the tree's kernel
// & Environment Core. Nothing of any is copied into this file. Those that remove or rename are lifted with unlink, rename &
// removeFileWithoutFollowing named as calls this suite expects, & every path they are handed is beneath the scratch folder.
// It encrypts, decrypts, damages & classifies files of every length that matters, & opens each file the core wrote again with an opener of
// its own, written from what ABOUT_ENCRYPTION.txt says of the format & nothing of the core's, so a fault the core's two halves share is
// still caught. It makes a data location & a Secrets in the scratch folder, as -fp makes them, & has the core make, keep, repair & refuse
// a data key there, & lifts the two functions that make one into namespaces, where a stand-in makes the moment another command takes
// the name, or a group cannot be given, happen exactly when it must.
// From v5.1.0 it makes users' keys, wraps them under passwords, recovery keys & sign ins, writes recovery keys as text & reads
// them back, & encrypts files again under another key, & opens each with sodium alone, from what ABOUT_ENCRYPTION.txt says, as it opens files.
// From v5.1.0 it seals names, & opens each with sodium alone & a base32 reader of its own, as ABOUT_ENCRYPTION.txt describes a
// sealed name, in Part 13.
// From v5.1.7 it writes files compressed, at the format's second version, & opens each with sodium & zlib alone, as
// ABOUT_ENCRYPTION.txt describes it, damages each part of one, & seals chunks of its own to hand the core what it never writes, in Part 14.
// It removes nothing itself. What the core removes is what it made, beneath the scratch folder.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
$encryptionCoreFile = $tree.'/Resources/Engine/Cores/encryptionCore.php';
if (!is_file($encryptionCoreFile)) testStop($tree.' has no Encryption Core. This suite tests Resources/Engine/Cores/encryptionCore.php, from v5.1.0.');
requireExtension('sodium', 'the Encryption Core is made of it');
if (!is_array(posix_getgrnam('www-data'))) testStop('This host has no www-data group, which Secrets is given here as -fp gives it to the web server account.');

// What the kernel, the Engine & the application would have set before the Encryption Core was loaded.
$EnableMemoryProtection = TRUE;
$Verbose = TRUE;
$LogFile = '';
$CoreLoaded = TRUE;
$EngineApplicationName = 'TestApp';
$ApacheUser = 'www-data';
$RunningAsRoot = TRUE;
$CurrentUser = 'root';
$base = makeFolder(scratchPath('encryption'), 0755);
$DataRootLoc = makeFolder($base.'/DATA', 0755);
$SecretLoc = $DataRootLoc.'/Secrets';
$keyPath = $SecretLoc.'/testapp-data-key.php';

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare', 'findAccountDatabaseEntry', 'identifyRunningAccount', 'pathIsTrustedByRoot',
  'folderIsHeldForRoot', 'webServerAccountNumbers', 'secretFolderStatus', 'readFileWithoutFollowing', 'openFileWithoutFollowing', 'changeOwnerWithoutFollowing', 'temporaryPathBeside'), array());
// The scanner reads the name a function is defined with as a call to it, so removeFileWithoutFollowing() is named among the calls expected.
liftFunctions($tree.'/Resources/Kernel/kernel.php', array('writeFileWithoutFollowing', 'createFileWithoutFollowing', 'removeFileWithoutFollowing'), array('rename', 'unlink', 'removeFileWithoutFollowing'));
liftFunctions($tree.'/Resources/Engine/Cores/environmentCore.php', array('engineApplicationName', 'engineApplicationSlug'), array());
liftFunctions($encryptionCoreFile, array('encryptionFormat', 'encryptionIsAvailable', 'encryptionLevelIsUsable', 'shredEncryptionBytes', 'encryptionCountBytes', 'encryptionBytesCount',
  'encryptedFileBytes', 'readEncryptionBytes', 'dataKeyId', 'describeEncryptionHeader', 'makeEncryptionHeader', 'readEncryptionHeader', 'classifyEncryptedFile', 'openFileKey', 'cryptEncryptionChunk',
  'compressionIsAvailable', 'compressedFileBytesAtMost', 'makeEncryptionHeaderAt', 'readCompressedIndex', 'compressedChunkPlace', 'openChunkBody', 'readEncryptedChunk', 'writeEncryptedStream',
  'compressFileStream', 'recompressFileStream',
  'encryptFileStream', 'decryptFileRange', 'encryptedChunkOpens', 'dataKeyPath', 'readDataKey', 'repairDataKeyAsRoot', 'settleDataKeyAsRoot', 'describeDataKey', 'userKeysAreAvailable',
  'reencryptFileStream', 'userKeyCost', 'makeUserKey', 'passwordWrapKey', 'wrapUserKey', 'unwrapUserKey', 'recoveryKeyText', 'makeRecoveryKey', 'readRecoveryKey', 'sealUserKey', 'openSealedUserKey',
  'wrapKeyRing', 'openKeyRing', 'nameFormat', 'nameSealingIsAvailable', 'encodeNameText', 'decodeNameText', 'nameKeyTag', 'makeNameKey', 'sealName', 'sealedNameTag', 'openSealedName',
  'makeNameIvText'), array());
liftFunctions($encryptionCoreFile, array('writeDataKeyAsRoot'), array('removeFileWithoutFollowing'));

// Opens what the core wrote as ABOUT_ENCRYPTION.txt describes the format, with sodium & nothing of the core's. Gives back what the file holds,
// or NULL where any part of it does not open. The header is 128 bytes: HRPCRYPT, the version, the domain, two zero bytes, the chunk size &
// the length, each least significant first, the key's identifier, the prefix of every chunk's nonce, the nonce the file's key is sealed with,
// the sealed key & eight zero bytes. The key is sealed with the 48 bytes before its nonce bound to it. Each chunk is 64 KiB of what was
// stored & a seal of 16, its nonce the prefix & its index, & the BLAKE2b-256 of the header & whether it is the last bound to it.
function openIndependently($fileBytes, $dataKey) {
  if (!is_string($fileBytes) or strlen($fileBytes) < 144 or substr($fileBytes, 0, 8) !== 'HRPCRYPT' or substr($fileBytes, 120, 8) !== str_repeat("\x00", 8)) return NULL;
  $header = substr($fileBytes, 0, 128);
  $length = unpack('P', substr($header, 16, 8))[1];
  try { $fileKey = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($header, 72, 48), substr($header, 0, 48), substr($header, 48, 24), $dataKey); }
  catch (Throwable $openError) { return NULL; }
  if (!is_string($fileKey) or $length < 0) return NULL;
  $chunkCount = max(1, intdiv($length + 65535, 65536));
  if (strlen($fileBytes) !== 128 + $length + 16 * $chunkCount) return NULL;
  $headerHash = sodium_crypto_generichash($header, '', 32);
  $plainText = '';
  for ($chunkIndex = 0; $chunkIndex < $chunkCount; $chunkIndex++) {
    $isLast = ($chunkIndex === $chunkCount - 1);
    $chunkLength = $isLast ? $length - $chunkIndex * 65536 : 65536;
    $openedChunk = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($fileBytes, 128 + $chunkIndex * 65552, $chunkLength + 16), $headerHash.($isLast ? "\x01" : "\x00"),
      substr($header, 32, 16).pack('P', $chunkIndex), $fileKey);
    if (!is_string($openedChunk)) return NULL;
    $plainText .= $openedChunk; }
  return $plainText; }

// Opens what the core wrote compressed, from v5.1.7, as ABOUT_ENCRYPTION.txt describes the format's second version, with sodium &
// zlib & nothing of the core's. Gives back what the file holds & the mark of each chunk, or NULL & nothing where any part does not open.
// The header is version 2's, with 1 & 0 at bytes 10 & 11, raw deflate & no dictionary. Each chunk opens as at version 1, its nonce the
// prefix & its index, & the header's hash & whether it is the last bound to it, & holds a mark, 0 kept or 1 deflated, & what it keeps.
// After the last chunk come where each ends, counted from the end of the header, 8 bytes each, & HRPINDEX & the count of chunks.
function openCompressedIndependently($fileBytes, $dataKey) {
  if (!is_string($fileBytes) or strlen($fileBytes) < 128 + 17 + 24 or substr($fileBytes, 0, 8) !== 'HRPCRYPT' or ord($fileBytes[8]) !== 2 or substr($fileBytes, 10, 2) !== "\x01\x00"
    or substr($fileBytes, 120, 8) !== str_repeat("\x00", 8)) return array(NULL, array());
  $header = substr($fileBytes, 0, 128);
  $length = unpack('P', substr($header, 16, 8))[1];
  try { $fileKey = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($header, 72, 48), substr($header, 0, 48), substr($header, 48, 24), $dataKey); }
  catch (Throwable $openError) { return array(NULL, array()); }
  if (!is_string($fileKey) or $length < 1) return array(NULL, array());
  $chunkCount = intdiv($length + 65535, 65536);
  if (substr($fileBytes, -16, 8) !== 'HRPINDEX' or unpack('P', substr($fileBytes, -8))[1] !== $chunkCount) return array(NULL, array());
  $indexStart = strlen($fileBytes) - 16 - 8 * $chunkCount;
  $headerHash = sodium_crypto_generichash($header, '', 32);
  $plainText = '';
  $chunkMarks = array();
  $chunkStart = 0;
  for ($chunkIndex = 0; $chunkIndex < $chunkCount; $chunkIndex++) {
    $chunkEnd = unpack('P', substr($fileBytes, $indexStart + 8 * $chunkIndex, 8))[1];
    $isLast = ($chunkIndex === $chunkCount - 1);
    $chunkLength = $isLast ? $length - $chunkIndex * 65536 : 65536;
    if ($chunkEnd <= $chunkStart or 128 + $chunkEnd > $indexStart) return array(NULL, array());
    $openedChunk = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($fileBytes, 128 + $chunkStart, $chunkEnd - $chunkStart), $headerHash.($isLast ? "\x01" : "\x00"),
      substr($header, 32, 16).pack('P', $chunkIndex), $fileKey);
    if (!is_string($openedChunk) or $openedChunk === '' or ord($openedChunk[0]) > 1) return array(NULL, array());
    $keptBytes = (ord($openedChunk[0]) === 1) ? inflate_add(inflate_init(ZLIB_ENCODING_RAW), substr($openedChunk, 1), ZLIB_FINISH) : substr($openedChunk, 1);
    if (!is_string($keptBytes) or strlen($keptBytes) !== $chunkLength) return array(NULL, array());
    $plainText .= $keptBytes;
    $chunkMarks[] = ord($openedChunk[0]);
    $chunkStart = $chunkEnd; }
  if (128 + $chunkStart !== $indexStart) return array(NULL, array());
  return array($plainText, $chunkMarks); }

// Writes the text given with the core, compressed, from v5.1.7. Gives back whether it was whole & judged, how many bytes were
// written, what was written & whether it was written compressed, in that order.
function compressText($plainText, $dataKey, $keyId) {
  $source = memoryHandle($plainText);
  $target = fopen('php://memory', 'w+b');
  list ($wasWritten, $bytesWritten, $isJudged, $wasCompressed) = compressFileStream($source, strlen($plainText), $target, $dataKey, $keyId);
  rewind($target);
  $written = (string)stream_get_contents($target);
  fclose($source);
  fclose($target);
  return array($wasWritten === TRUE && $isJudged === TRUE, $bytesWritten, $written, $wasCompressed); }

// Seals a file of one chunk of version 2 here, from v5.1.7, with the key of a header the core made, so the core is handed what it
// never writes. Gives back the file.
function sealedOneChunk($chunkBody, $plainLength, $dataKey, $keyId) {
  list ($headerMade, $headerBytes, $header, $fileKey) = makeEncryptionHeaderAt($plainLength, $dataKey, $keyId, 2);
  $sealedChunk = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($chunkBody, sodium_crypto_generichash($headerBytes, '', 32)."\x01", substr($headerBytes, 32, 16).pack('P', 0), $fileKey);
  return $headerBytes.$sealedChunk.pack('P', strlen($sealedChunk)).'HRPINDEX'.pack('P', 1); }

// Reads a whole file as a download does, from v5.1.7. Gives back what it was taken for, whether it was read whole & what was read.
function readsBack($fileBytes, $dataKey, $keyId, $plainLength) {
  list ($wasRead, $bytesRead, $read, $fileState) = decryptText($fileBytes, $dataKey, $keyId, 0, $plainLength - 1);
  return array($fileState, $wasRead, $read); }

// Encrypts what the core wrote again under another key, compressed or not, from v5.1.7. Gives back whether it was whole & judged,
// what was written & whether it was written compressed.
function encryptAgainText($fileBytes, $dataKey, $keyId, $newKey, $newId, $compressIt) {
  $handle = memoryHandle($fileBytes);
  list ($fileState, $header) = classifyEncryptedFile($handle, strlen($fileBytes), array($keyId));
  list ($keyWasOpened, $fileKey) = openFileKey($header, $dataKey, $keyId);
  $target = fopen('php://memory', 'w+b');
  $result = $compressIt ? recompressFileStream($handle, $header, $fileKey, $target, $newKey, $newId) : reencryptFileStream($handle, $header, $fileKey, $target, $newKey, $newId);
  rewind($target);
  $written = (string)stream_get_contents($target);
  fclose($handle);
  fclose($target);
  return array($result[0] === TRUE && $result[2] === TRUE, $written, $compressIt ? $result[3] : FALSE); }

// Text that compresses, of the length given, so a chunk of it always shrinks.
function someText($byteCount) {
  $lines = '';
  while (strlen($lines) < $byteCount) $lines .= 'Line '.strlen($lines).' of a report, which says what it says again & again, as reports do.'."\n";
  return substr($lines, 0, $byteCount); }

// Hands back an open handle on a copy of the bytes given, in memory.
function memoryHandle($fileBytes) {
  $handle = fopen('php://memory', 'w+b');
  if (fwrite($handle, $fileBytes) !== strlen($fileBytes)) testStop('A handle in memory could not be written.');
  rewind($handle);
  return $handle; }

// Encrypts the text given with the core, as it encrypts a file. Gives back whether it was whole & judged, how many bytes were written & what
// was written, in that order.
function encryptText($plainText, $dataKey, $keyId) {
  $source = memoryHandle($plainText);
  $target = fopen('php://memory', 'w+b');
  list ($wasEncrypted, $bytesWritten, $isJudged) = encryptFileStream($source, strlen($plainText), $target, $dataKey, $keyId);
  rewind($target);
  $written = (string)stream_get_contents($target);
  fclose($source);
  fclose($target);
  return array($wasEncrypted === TRUE && $isJudged === TRUE, $bytesWritten, $written); }

// Opens what the core wrote as a download does: classified by the keys named, its key opened, & the bytes asked for decrypted. Gives back
// whether every byte was written & judged, how many were, what they were & what the file was taken for, in that order.
function decryptText($fileBytes, $dataKey, $keyId, $firstByte, $lastByte) {
  $handle = memoryHandle($fileBytes);
  list ($fileState, $header) = classifyEncryptedFile($handle, strlen($fileBytes), array($keyId));
  list ($keyWasOpened, $fileKey, $openFinding) = openFileKey($header, $dataKey, $keyId);
  $target = fopen('php://memory', 'w+b');
  list ($wasDecrypted, $bytesWritten, $isJudged) = ($fileState === 'encrypted' && $keyWasOpened) ? decryptFileRange($handle, $header, $fileKey, $firstByte, $lastByte, $target, FALSE) : array(FALSE, 0, TRUE);
  rewind($target);
  $written = (string)stream_get_contents($target);
  fclose($handle);
  fclose($target);
  return array($wasDecrypted === TRUE && $isJudged === TRUE, $bytesWritten, $written, $fileState); }

// Classifies bytes as the core classifies a stored file, against the keys named. Gives back what they were taken for & the header.
function classifyText($fileBytes, $knownKeyIds) {
  $handle = memoryHandle($fileBytes);
  $classified = classifyEncryptedFile($handle, strlen($fileBytes), $knownKeyIds);
  fclose($handle);
  return $classified; }

// Says whether one chunk of what the core wrote opens, as a download asks before it sends anything.
function chunkOpens($fileBytes, $dataKey, $keyId, $chunkIndex) {
  $handle = memoryHandle($fileBytes);
  list ($fileState, $header) = classifyEncryptedFile($handle, strlen($fileBytes), array($keyId));
  list ($keyWasOpened, $fileKey, $openFinding) = openFileKey($header, $dataKey, $keyId);
  $opens = encryptedChunkOpens($handle, $header, $fileKey, $chunkIndex);
  fclose($handle);
  return $opens; }

// Gives back the bytes given with one byte changed.
function flipByte($fileBytes, $offset) {
  $fileBytes[$offset] = chr(ord($fileBytes[$offset]) ^ 0x01);
  return $fileBytes; }

// Gives back random bytes, & none where none are asked for, which random_bytes() refuses.
function someBytes($byteCount) {
  return ($byteCount === 0) ? '' : random_bytes($byteCount); }

// A source that hands back at most seven bytes each time it is read, as a pipe or a socket may, so a read that is short is met on every chunk.
class TrickleSource {
  public $context;
  public static $sourceText = '';
  private $position = 0;
  public function stream_open($path, $mode, $options, &$openedPath) { $this->position = 0; return TRUE; }
  public function stream_read($byteCount) { $part = (string)substr(self::$sourceText, $this->position, min($byteCount, 7)); $this->position += strlen($part); return $part; }
  public function stream_eof() { return $this->position >= strlen(self::$sourceText); }
  public function stream_tell() { return $this->position; }
  public function stream_seek($offset, $whence) { if ($whence !== SEEK_SET or $offset < 0 or $offset > strlen(self::$sourceText)) return FALSE; $this->position = $offset; return TRUE; }
  public function stream_stat() { return array('size' => strlen(self::$sourceText)); } }
if (!stream_wrapper_register('hrptrickle', 'TrickleSource')) testStop('A source that reads seven bytes at a time could not be made.');

// Makes Secrets as -fp gives it its role, root's, the web server account's group & 0750, & hands back its path.
function makeSecrets() {
  global $SecretLoc;
  makeFolder($SecretLoc, 0750);
  if (!chgrp($SecretLoc, 'www-data') or !chmod($SecretLoc, 0750)) testStop($SecretLoc.' could not be given its role.');
  clearstatcache();
  return $SecretLoc; }

// Writes a key's file as the core writes one, & gives it the owner, the group & the mode named.
function writeKeyFile($filePath, $keyText, $ownerNumber, $groupName, $fileMode) {
  writeScratchFile($filePath, $keyText, $fileMode);
  if (!chown($filePath, $ownerNumber) or !chgrp($filePath, $groupName) or !chmod($filePath, $fileMode)) testStop($filePath.' could not be given its owner, group & mode.');
  clearstatcache();
  return $filePath; }

// Writes the text a data key's file holds, for the key given.
function keyFileText($dataKey) {
  return '<?php die(); ?>'."\n".'HRProprietary data key 1'."\n".'KeyId '.bin2hex(substr(sodium_crypto_generichash('HRProprietary data key identifier 1', $dataKey, 16), 0, 8))."\n".'Key '.bin2hex($dataKey)."\n"; }

// Lists the names in a folder, in order, without following a link to it.
function namesIn($folderPath) {
  $folderNames = (is_dir($folderPath) && !is_link($folderPath)) ? @scandir($folderPath) : FALSE;
  if (!is_array($folderNames)) return array('<not a folder>');
  $folderNames = array_values(array_diff($folderNames, array('.', '..')));
  sort($folderNames);
  return $folderNames; }

// Says what lstat says of a name: its owner, its group's name, its mode, how many names it has & its inode.
function nameStatus($path) {
  clearstatcache();
  $status = @lstat($path);
  if (!is_array($status)) return array('missing');
  $group = posix_getgrgid($status['gid']);
  return array($status['uid'], is_array($group) ? $group['name'] : (string)$status['gid'], sprintf('%04o', $status['mode'] & 07777), $status['nlink'], $status['ino']); }

// Says whether the log holds a line that holds the text named.
function logHolds($expectedText) {
  foreach ((array)$GLOBALS['TestLog'] as $logLine) if (strpos($logLine, $expectedText) !== FALSE) return TRUE;
  return FALSE; }


// Part 1. The format. A file is a header of 128 bytes & chunks of 64 KiB, each sealed with 16 bytes, & a file of nothing has one chunk.
// From v5.1.7 the format names its second version too, written compressed, which Part 15 holds.
check('the format is HRPCRYPT, version 1, domain 1, a header of 128 bytes & chunks of 64 KiB sealed with 16 bytes each, & a file key sealed in 48, & version 2 is compressed',
  encryptionFormat() === array('Magic' => 'HRPCRYPT', 'Version' => 1, 'Domain' => 1, 'HeaderBytes' => 128, 'ChunkBytes' => 65536, 'TagBytes' => 16, 'SealedBytes' => 48,
  'CompressedVersion' => 2, 'Method' => 1, 'Level' => 6, 'MarkBytes' => 1, 'EntryBytes' => 8, 'FooterBytes' => 16, 'IndexMagic' => 'HRPINDEX'), json_encode(encryptionFormat()));
check('PHP\'s sodium extension offers here every function the core is made of', encryptionIsAvailable() === TRUE);
check('a library is at none, install or user, as those are written, & at nothing else', encryptionLevelIsUsable('none') === TRUE && encryptionLevelIsUsable('install') === TRUE
  && encryptionLevelIsUsable('user') === TRUE && encryptionLevelIsUsable('Install') === FALSE && encryptionLevelIsUsable('User') === FALSE && encryptionLevelIsUsable('') === FALSE
  && encryptionLevelIsUsable(TRUE) === FALSE && encryptionLevelIsUsable(array('install')) === FALSE);
$expectedSizes = array(0 => 144, 1 => 145, 65535 => 65679, 65536 => 65680, 65537 => 65697, 131072 => 131232, 131073 => 131249, 200000 => 200192);
$wrongSizes = array();
foreach ($expectedSizes as $plainSize => $expectedSize) if (encryptedFileBytes($plainSize) !== $expectedSize) $wrongSizes[] = $plainSize.' takes '.encryptedFileBytes($plainSize);
check('a file of N bytes takes 128 + N + 16 for every chunk of 64 KiB, & a file of nothing takes 144', $wrongSizes === array(), implode(', ', $wrongSizes));
check('a length that is not a whole number of 0 or more, or is past half of what PHP holds, is never encrypted', encryptedFileBytes(-1) === -1 && encryptedFileBytes('5') === -1
  && encryptedFileBytes(1.0) === -1 && encryptedFileBytes(NULL) === -1 && encryptedFileBytes(PHP_INT_MAX) === -1 && encryptedFileBytes(intdiv(PHP_INT_MAX, 2) + 1) === -1
  && encryptedFileBytes(intdiv(PHP_INT_MAX, 2)) > 0);
check('a count is written as eight bytes, least significant first, & read back as it was', encryptionCountBytes(0) === str_repeat("\x00", 8)
  && encryptionCountBytes(258) === "\x02\x01\x00\x00\x00\x00\x00\x00" && encryptionBytesCount(encryptionCountBytes(123456789012)) === array(TRUE, 123456789012)
  && encryptionCountBytes(-1) === '' && encryptionCountBytes('7') === '' && encryptionCountBytes(7.0) === '');
check('eight bytes that hold more than PHP can, or anything but eight bytes, are no count', encryptionBytesCount(str_repeat("\xff", 8)) === array(FALSE, 0)
  && encryptionBytesCount("\x00\x00\x00\x00\x00\x00\x00\x80") === array(FALSE, 0) && encryptionBytesCount('seven b') === array(FALSE, 0) && encryptionBytesCount(8) === array(FALSE, 0));


// Part 2. A data key is named by what it makes, & nothing of it can be read from the name.
$dataKey = random_bytes(32);
$keyId = dataKeyId($dataKey);
check('a data key is named by sixteen hexadecimal digits, the first eight bytes of the BLAKE2b of a fixed text keyed by it, & always the same',
  preg_match('/^[a-f0-9]{16}$/D', $keyId) === 1 && $keyId === bin2hex(substr(sodium_crypto_generichash('HRProprietary data key identifier 1', $dataKey, 16), 0, 8)) && dataKeyId($dataKey) === $keyId, $keyId);
check('another key is named otherwise, & anything but 32 bytes is named nothing', dataKeyId(random_bytes(32)) !== $keyId && dataKeyId(random_bytes(31)) === ''
  && dataKeyId(random_bytes(33)) === '' && dataKeyId(NULL) === '' && dataKeyId(array($dataKey)) === '');


// Part 3. A header. Every byte of it is where ABOUT_ENCRYPTION.txt says, & the file's own key is sealed in it by the data key.
list ($headerWasMade, $headerBytes, $header, $fileKey, $headerIsJudged) = makeEncryptionHeader(70000, $dataKey, $keyId);
check('a header is 128 bytes, a file\'s key is 32, & its sanity check holds', $headerWasMade === TRUE && $headerIsJudged === TRUE && strlen($headerBytes) === 128 && strlen($fileKey) === 32);
check('it is HRPCRYPT, version 1, domain 1, two zero bytes, the chunk size & the length, least significant first, the key\'s identifier & eight zero bytes at its end',
  substr($headerBytes, 0, 8) === 'HRPCRYPT' && ord($headerBytes[8]) === 1 && ord($headerBytes[9]) === 1 && substr($headerBytes, 10, 2) === "\x00\x00"
  && substr($headerBytes, 12, 4) === pack('V', 65536) && substr($headerBytes, 16, 8) === pack('P', 70000) && bin2hex(substr($headerBytes, 24, 8)) === $keyId
  && substr($headerBytes, 120, 8) === str_repeat("\x00", 8), bin2hex($headerBytes));
check('the file\'s key is sealed at byte 72 by the data key, with the 24 bytes at 48 as its nonce & the 48 bytes before them bound to it',
  sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($headerBytes, 72, 48), substr($headerBytes, 0, 48), substr($headerBytes, 48, 24), $dataKey) === $fileKey);
check('the header is described with its length, its key, the prefix at 32, its own BLAKE2b-256 & how many chunks it has', field($header, 'Length') === 70000
  && field($header, 'KeyId') === $keyId && field($header, 'Prefix') === substr($headerBytes, 32, 16) && field($header, 'Hash') === sodium_crypto_generichash($headerBytes, '', 32)
  && field($header, 'Chunks') === 2 && field($header, 'Bound') === substr($headerBytes, 0, 48) && field($header, 'SealedKey') === substr($headerBytes, 72, 48));
list ($secondWasMade, $secondBytes, $secondHeader, $secondKey) = makeEncryptionHeader(70000, $dataKey, $keyId);
check('every file has a key, a prefix & a seal nonce of its own', $secondWasMade === TRUE && $secondKey !== $fileKey && substr($secondBytes, 32, 16) !== substr($headerBytes, 32, 16)
  && substr($secondBytes, 48, 24) !== substr($headerBytes, 48, 24));
list ($badIdMade, $badIdBytes, $badIdHeader, $badIdKey, $badIdJudged) = makeEncryptionHeader(70000, $dataKey, 'not-an-identity');
list ($shortKeyMade) = makeEncryptionHeader(70000, random_bytes(31), $keyId);
list ($negativeMade) = makeEncryptionHeader(-5, $dataKey, $keyId);
list ($upperIdMade) = makeEncryptionHeader(5, $dataKey, strtoupper($keyId));
check('no header is made for an identifier that is not one, a key that is not 32 bytes or a length that is not one, & nothing of one is handed back',
  $badIdMade === FALSE && $badIdBytes === '' && $badIdKey === '' && $badIdHeader === array() && $badIdJudged === TRUE && $shortKeyMade === FALSE && $negativeMade === FALSE
  && ($upperIdMade === FALSE or ctype_digit($keyId)));


// Part 4. A file of every length that matters is encrypted to the size the format says, decrypted whole, & opened by this suite's own opener.
$failedSizes = array();
foreach (array(0, 1, 16, 65535, 65536, 65537, 131072, 200000) as $plainSize) {
  $plainText = someBytes($plainSize);
  list ($wasEncrypted, $bytesWritten, $written) = encryptText($plainText, $dataKey, $keyId);
  list ($wasDecrypted, $bytesRead, $read, $fileState) = decryptText($written, $dataKey, $keyId, 0, max(0, $plainSize - 1));
  if (!$wasEncrypted or $bytesWritten !== encryptedFileBytes($plainSize) or strlen($written) !== $bytesWritten or !$wasDecrypted or $read !== $plainText or $fileState !== 'encrypted'
    or openIndependently($written, $dataKey) !== $plainText) $failedSizes[] = $plainSize; }
check('files of 0, 1, 16, 65535, 65536, 65537, 131072 & 200000 bytes are encrypted to the size the format says, decrypted whole, & opened by an opener written from ABOUT_ENCRYPTION.txt alone',
  $failedSizes === array(), implode(', ', $failedSizes));
$sentence = str_repeat('The quick brown fox jumps over the lazy dog. ', 3000);
list ($wasEncrypted, $bytesWritten, $sentenceWritten) = encryptText($sentence, $dataKey, $keyId);
check('nothing of what was stored can be read in what is written', $wasEncrypted === TRUE && strpos($sentenceWritten, 'quick brown') === FALSE && strpos($sentenceWritten, 'lazy dog') === FALSE);
list ($againEncrypted, $againWritten, $sentenceAgain) = encryptText($sentence, $dataKey, $keyId);
check('the same file encrypted twice is written twice differently, so equal files are never seen to be equal', $againEncrypted === TRUE && $sentenceAgain !== $sentenceWritten
  && substr($sentenceAgain, 128, 64) !== substr($sentenceWritten, 128, 64));
$otherKey = random_bytes(32);
$otherId = dataKeyId($otherKey);
list ($otherWasEncrypted, $otherBytes, $otherWritten) = encryptText('for another key', $otherKey, $otherId);
check('a file another data key encrypted opens with that key & not with this one', $otherWasEncrypted === TRUE && openIndependently($otherWritten, $otherKey) === 'for another key'
  && openIndependently($otherWritten, $dataKey) === NULL);


// Part 5. Any part of a file is decrypted without the rest, & a part that is not in the file decrypts nothing.
$plainText = random_bytes(200000);
list ($wasEncrypted, $bytesWritten, $written) = encryptText($plainText, $dataKey, $keyId);
$wrongRanges = array();
foreach (array(array(0, 0), array(0, 65535), array(65535, 65536), array(65536, 65536), array(1000, 150000), array(131071, 131072), array(199999, 199999), array(196608, 199999),
  array(0, 199999), array(65536, 131071)) as $range) {
  list ($rangeWasDecrypted, $rangeBytes, $rangeText) = decryptText($written, $dataKey, $keyId, $range[0], $range[1]);
  if (!$rangeWasDecrypted or $rangeBytes !== $range[1] - $range[0] + 1 or $rangeText !== substr($plainText, $range[0], $range[1] - $range[0] + 1)) $wrongRanges[] = $range[0].'-'.$range[1]; }
check('every range is decrypted exactly, within a chunk, across the end of one, & of the last, which is shorter', $wrongRanges === array(), implode(' ', $wrongRanges));
$wronglyDecrypted = array();
foreach (array(array(0, 200000), array(5, 4), array(-1, 3), array(200000, 200000), array('0', '9'), array(0, 9.0)) as $range) {
  list ($rangeWasDecrypted, $rangeBytes, $rangeText) = decryptText($written, $dataKey, $keyId, $range[0], $range[1]);
  if ($rangeWasDecrypted !== FALSE or $rangeText !== '') $wronglyDecrypted[] = json_encode($range); }
check('a range past the end, backwards, before the start or not written in whole numbers decrypts nothing', $wronglyDecrypted === array(), implode(' ', $wronglyDecrypted));
list ($emptyEncrypted, $emptyBytes, $emptyWritten) = encryptText('', $dataKey, $keyId);
list ($emptyDecrypted, $emptyCount, $emptyText) = decryptText($emptyWritten, $dataKey, $keyId, 0, -1);
check('a file of nothing is its header & one seal, & opens to nothing whatever is asked of it', $emptyEncrypted === TRUE && strlen($emptyWritten) === 144 && $emptyDecrypted === TRUE
  && $emptyCount === 0 && $emptyText === '' && chunkOpens($emptyWritten, $dataKey, $keyId, 0) === TRUE && chunkOpens($emptyWritten, $dataKey, $keyId, 1) === FALSE);


// Part 6. Nothing that was changed is ever handed on. A chunk is opened, & so checked, before any of it is written.
$damaged = flipByte($written, 128 + 65552 + 100);
list ($firstWasDecrypted, $firstCount, $firstText) = decryptText($damaged, $dataKey, $keyId, 0, 65535);
list ($secondWasDecrypted, $secondCount, $secondText) = decryptText($damaged, $dataKey, $keyId, 65536, 70000);
list ($wholeWasDecrypted, $wholeCount, $wholeText) = decryptText($damaged, $dataKey, $keyId, 0, 199999);
list ($thirdWasDecrypted, $thirdCount, $thirdText) = decryptText($damaged, $dataKey, $keyId, 140000, 150000);
check('a byte changed in the second chunk leaves the first & the third readable, & a range into the second ends where it begins', $firstWasDecrypted === TRUE
  && $firstText === substr($plainText, 0, 65536) && $secondWasDecrypted === FALSE && $secondText === '' && $wholeWasDecrypted === FALSE && $wholeCount === 65536
  && $wholeText === substr($plainText, 0, 65536) && $thirdWasDecrypted === TRUE && $thirdText === substr($plainText, 140000, 10001));
check('& a download asks which chunk opens before it sends anything', chunkOpens($damaged, $dataKey, $keyId, 0) === TRUE && chunkOpens($damaged, $dataKey, $keyId, 1) === FALSE
  && chunkOpens($damaged, $dataKey, $keyId, 3) === TRUE && chunkOpens($damaged, $dataKey, $keyId, 4) === FALSE && chunkOpens($damaged, $dataKey, $keyId, -1) === FALSE);
$swapped = substr($written, 0, 128).substr($written, 128 + 65552, 65552).substr($written, 128, 65552).substr($written, 128 + 2 * 65552);
list ($swappedFirst, $swappedFirstCount, $swappedFirstText) = decryptText($swapped, $dataKey, $keyId, 0, 10);
list ($swappedSecond, $swappedSecondCount, $swappedSecondText) = decryptText($swapped, $dataKey, $keyId, 65536, 65546);
check('two chunks swapped in a file open in neither place', $swappedFirst === FALSE && $swappedFirstText === '' && $swappedSecond === FALSE && $swappedSecondText === '');
list ($anotherEncrypted, $anotherBytes, $anotherWritten) = encryptText(random_bytes(200000), $dataKey, $keyId);
$spliced = substr($written, 0, 128 + 65552).substr($anotherWritten, 128 + 65552, 65552).substr($written, 128 + 2 * 65552);
list ($splicedWasDecrypted, $splicedCount, $splicedText) = decryptText($spliced, $dataKey, $keyId, 65536, 65600);
check('a chunk of another file the same data key encrypted does not open in this one', $anotherEncrypted === TRUE && strlen($spliced) === strlen($written) && $splicedWasDecrypted === FALSE
  && $splicedText === '');
list ($prefixState, $prefixHeader) = classifyText(flipByte($written, 32), array($keyId));
list ($prefixOpened, $prefixKey, $prefixFinding) = openFileKey($prefixHeader, $dataKey, $keyId);
list ($lengthState) = classifyText(substr_replace($written, pack('P', 199999), 16, 8), array($keyId));
check('a header whose nonce prefix was changed opens no key at all, & one whose length was changed is not the size it says', $prefixState === 'encrypted' && $prefixOpened === FALSE
  && $prefixFinding === 'damaged' && $prefixKey === '' && $lengthState === 'damaged');
$sealedFirst = substr($written, 128, 65552);
list ($writtenState, $writtenHeader) = classifyText($written, array($keyId));
list ($writtenKeyOpened, $writtenKey) = openFileKey($writtenHeader, $dataKey, $keyId);
list ($asLastWasOpened, $asLastText) = cryptEncryptionChunk(FALSE, $sealedFirst, 0, TRUE, $writtenHeader['Prefix'], $writtenHeader['Hash'], $writtenKey);
list ($asItselfWasOpened, $asItselfText) = cryptEncryptionChunk(FALSE, $sealedFirst, 0, FALSE, $writtenHeader['Prefix'], $writtenHeader['Hash'], $writtenKey);
check('a chunk opens only as the last where it was sealed as the last, so a file cut at the end of a chunk is never taken for a whole one', $asLastWasOpened === FALSE && $asLastText === ''
  && $asItselfWasOpened === TRUE && $asItselfText === substr($plainText, 0, 65536));
$tamperedEmpty = flipByte($emptyWritten, 130);
list ($tamperedEmptyWasDecrypted, $tamperedEmptyCount, $tamperedEmptyText) = decryptText($tamperedEmpty, $dataKey, $keyId, 0, -1);
check('a file of nothing whose seal was changed is told apart from a whole one', $tamperedEmptyWasDecrypted === FALSE && chunkOpens($tamperedEmpty, $dataKey, $keyId, 0) === FALSE);
$callerChunk = str_repeat('c', 1000);
list ($chunkWasSealed, $sealedChunk) = cryptEncryptionChunk(TRUE, $callerChunk, 3, TRUE, random_bytes(16), random_bytes(32), random_bytes(32));
list ($wrongPrefixWasSealed) = cryptEncryptionChunk(TRUE, $callerChunk, 3, TRUE, random_bytes(15), random_bytes(32), random_bytes(32));
check('a chunk is sealed with 16 bytes, its caller\'s own copy is left as it was, & nothing is sealed with a prefix, a hash or a key of the wrong size', $chunkWasSealed === TRUE
  && strlen($sealedChunk) === 1016 && $callerChunk === str_repeat('c', 1000) && $wrongPrefixWasSealed === FALSE);


// Part 7. What a stored file is taken for. Only a whole file in the format, naming a key its library records, is encrypted.
$classifications = array(
  'whole, with a key the library records' => array($written, array($keyId), 'encrypted'),
  'whole, with a key no library here records' => array($written, array($otherId), 'plain'),
  'with nothing recorded' => array($written, array(), 'plain'),
  'a byte short' => array(substr($written, 0, -1), array($keyId), 'damaged'),
  'a byte long' => array($written.'x', array($keyId), 'damaged'),
  'cut at the end of a chunk' => array(substr($written, 0, 128 + 2 * 65552), array($keyId), 'damaged'),
  'a byte short, with a key no library records' => array(substr($written, 0, -1), array($otherId), 'plain'),
  'a byte kept for later that is not zero' => array(flipByte($written, 125), array($keyId), 'plain'),
  'a reserved byte after the domain that is not zero' => array(flipByte($written, 11), array($keyId), 'plain'),
  'another version' => array(substr_replace($written, chr(2), 8, 1), array($keyId), 'plain'),
  'another domain' => array(substr_replace($written, chr(2), 9, 1), array($keyId), 'plain'),
  'another chunk size' => array(substr_replace($written, pack('V', 32768), 12, 4), array($keyId), 'plain'),
  'another magic' => array(substr_replace($written, 'HRPCRYPS', 0, 8), array($keyId), 'plain'),
  'shorter than a header' => array(substr($written, 0, 100), array($keyId), 'plain'),
  'a length too large to hold' => array(substr_replace($written, str_repeat("\xff", 8), 16, 8), array($keyId), 'damaged'),
  'a text a user wrote that begins as one does' => array('HRPCRYPT is how this format begins, & this is a note about it.'.str_repeat(' ', 100), array($keyId), 'plain'));
$wrongClassifications = array();
foreach ($classifications as $caseName => $classification) {
  list ($fileState, $classifiedHeader) = classifyText($classification[0], $classification[1]);
  if ($fileState !== $classification[2] or ($fileState === 'plain' && $classifiedHeader !== array())) $wrongClassifications[] = $caseName.' was '.$fileState; }
check('a file is encrypted only where it is whole in the format & names a key its library records, damaged where it names one & is not its size, & plain otherwise',
  $wrongClassifications === array(), implode(', ', $wrongClassifications));
list ($otherFileState, $otherFileHeader) = classifyText($otherWritten, array($keyId, $otherId));
list ($otherKeyOpened, $otherFileKey, $otherFinding) = openFileKey($otherFileHeader, $dataKey, $keyId);
list ($missingOpened, $missingKey, $missingFinding) = openFileKey(array(), $dataKey, $keyId);
list ($wrongDataOpened, $wrongDataKey, $wrongDataFinding) = openFileKey(classifyText($written, array($keyId))[1], random_bytes(32), $keyId);
check('a file another data key sealed is other-key, a header that is not one is damaged, & a key that does not open the seal is damaged', $otherFileState === 'encrypted'
  && $otherKeyOpened === FALSE && $otherFinding === 'other-key' && $otherFileKey === '' && $missingOpened === FALSE && $missingFinding === 'damaged' && $wrongDataOpened === FALSE
  && $wrongDataFinding === 'damaged' && $wrongDataKey === '');


// Part 8. Reading & writing streams. A read that comes back short is asked again, & a source that is not the length it was said to be is never
// kept as a whole file.
TrickleSource::$sourceText = random_bytes(150000);
// PHP reads a stream a wrapper serves once for each fread(), so every read of it comes back with seven bytes at most.
$trickle = fopen('hrptrickle://source', 'rb');
$trickleTarget = fopen('php://memory', 'w+b');
list ($trickleWasEncrypted, $trickleBytes, $trickleJudged) = encryptFileStream($trickle, 150000, $trickleTarget, $dataKey, $keyId);
rewind($trickleTarget);
$trickleWritten = (string)stream_get_contents($trickleTarget);
check('a source that hands back seven bytes at a time is read whole, & encrypted exactly as any other', $trickleWasEncrypted === TRUE && $trickleJudged === TRUE
  && $trickleBytes === encryptedFileBytes(150000) && openIndependently($trickleWritten, $dataKey) === TrickleSource::$sourceText);
$longer = memoryHandle(random_bytes(1001));
$shorter = memoryHandle(random_bytes(999));
list ($longerWasEncrypted, $longerBytes, $longerJudged) = encryptFileStream($longer, 1000, fopen('php://memory', 'w+b'), $dataKey, $keyId);
list ($shorterWasEncrypted, $shorterBytes, $shorterJudged) = encryptFileStream($shorter, 1000, fopen('php://memory', 'w+b'), $dataKey, $keyId);
$readOnlyTarget = fopen(writeScratchFile($base.'/read-only', '', 0600), 'rb');
list ($refusedWasEncrypted, $refusedBytes, $refusedJudged) = encryptFileStream(memoryHandle('stored'), 6, $readOnlyTarget, $dataKey, $keyId);
check('a source that holds a byte more or a byte less than it was said to, or a target that cannot be written, is never taken for a whole file', $longerWasEncrypted === FALSE
  && $longerJudged === TRUE && $shorterWasEncrypted === FALSE && $shorterJudged === TRUE && $refusedWasEncrypted === FALSE && $refusedJudged === TRUE);
list ($nothingWasEncrypted, $nothingBytes) = encryptFileStream(NULL, 0, fopen('php://memory', 'w+b'), $dataKey, $keyId);
check('nothing is encrypted from a source that is not open', $nothingWasEncrypted === FALSE && $nothingBytes === 0);
$readHandle = memoryHandle('0123456789');
check('exactly what is asked for is read, or what there is where the source ends', readEncryptionBytes($readHandle, 4) === '0123' && readEncryptionBytes($readHandle, 100) === '456789'
  && readEncryptionBytes($readHandle, 5) === '' && readEncryptionBytes($readHandle, -3) === '' && readEncryptionBytes(NULL, 3) === '');


// Part 9. Shredding. A buffer the core is done with is emptied, & one another variable still holds is left whole for it.
$aloneBuffer = str_repeat('a', 4096);
$sharedBuffer = str_repeat('s', 4096);
$sharingVariable = $sharedBuffer;
$listBuffer = array('x', 'y');
$countBuffer = 12;
$nothingBuffer = NULL;
check('a buffer is shredded & left holding nothing', shredEncryptionBytes($aloneBuffer) === TRUE && $aloneBuffer === NULL);
check('a buffer another variable shares is let go & left whole for that variable', shredEncryptionBytes($sharedBuffer) === TRUE && $sharedBuffer === NULL
  && $sharingVariable === str_repeat('s', 4096));
check('anything but a string is emptied too, & nothing is nothing', shredEncryptionBytes($listBuffer) === TRUE && $listBuffer === NULL && shredEncryptionBytes($countBuffer) === TRUE
  && $countBuffer === NULL && shredEncryptionBytes($nothingBuffer) === TRUE && $nothingBuffer === NULL);


// Part 10. The data key, made by root in a Secrets that has its role, as -fp makes it.
$TestLog = array();
check('the data key is named for the application, beside the install secret in Secrets, & is nowhere where Secrets is not known', dataKeyPath() === $keyPath
  && (function () { global $SecretLoc; $kept = $SecretLoc; $SecretLoc = ''; $path = dataKeyPath(); $SecretLoc = $kept; return $path; })() === '');
list ($outcome, $madeId, $notice, $outcomeIsJudged) = settleDataKeyAsRoot(array(), TRUE);
check('no key is made where Secrets is missing, & root is told why', $outcome === 'failed' && $madeId === '' && strpos($notice, $SecretLoc.' is missing') === 0 && $outcomeIsJudged === TRUE
  && !file_exists($keyPath), $outcome.' '.$notice);
makeFolder($SecretLoc, 0755);
list ($outcome, $madeId, $notice, $outcomeIsJudged) = settleDataKeyAsRoot(array(), TRUE);
check('& none where Secrets is not root\'s, the web server account\'s group & 0750, because that account could not read a key made there', $outcome === 'failed'
  && strpos($notice, $SecretLoc.' is wrong') === 0 && $outcomeIsJudged === TRUE && namesIn($SecretLoc) === array(), $outcome.' '.$notice);
makeSecrets();
$RunningAsRoot = FALSE;
list ($outcome, $madeId, $notice) = settleDataKeyAsRoot(array(), TRUE);
$RunningAsRoot = TRUE;
check('& none by anybody but root', $outcome === 'failed' && $notice === 'Only root makes the data key, with PHP\'s sodium extension, in Secrets.' && namesIn($SecretLoc) === array(), $notice);
list ($outcome, $madeId, $notice, $outcomeIsJudged) = settleDataKeyAsRoot(array(), TRUE);
list ($keyWasRead, $readKey, $readId, $readFinding, $readIsJudged) = readDataKey();
check('root makes it in a Secrets that has its role, root\'s, the web server account\'s group & 0640, with one name', $outcome === 'made' && $notice === '' && $outcomeIsJudged === TRUE
  && preg_match('/^[a-f0-9]{16}$/D', $madeId) === 1 && array_slice(nameStatus($keyPath), 0, 4) === array(0, 'www-data', '0640', 1), $outcome.' '.$notice.' '.json_encode(nameStatus($keyPath)));
check('it holds a line that ends PHP, what it is, its identifier & 64 hexadecimal digits, & nothing else', preg_match('/\A<\?php die\(\); \?>\nHRProprietary data key 1\nKeyId '.$madeId.'\nKey [a-f0-9]{64}\n\z/',
  (string)file_get_contents($keyPath)) === 1);
check('it is read back as the key it names, & its sanity check holds', $keyWasRead === TRUE && strlen($readKey) === 32 && $readId === $madeId && dataKeyId($readKey) === $madeId && $readFinding === ''
  && $readIsJudged === TRUE);
check('nothing is left in Secrets but the key, so the copy it was staged in is gone', namesIn($SecretLoc) === array('testapp-data-key.php'), implode(' ', namesIn($SecretLoc)));
$madeStatus = nameStatus($keyPath);
$madeText = (string)file_get_contents($keyPath);
list ($outcome, $keptId, $notice, $outcomeIsJudged) = settleDataKeyAsRoot(array($madeId), TRUE);
check('it is never made again, nor replaced, & a library that records it needs nothing more', $outcome === 'kept' && $keptId === $madeId && $notice === '' && $outcomeIsJudged === TRUE
  && nameStatus($keyPath) === $madeStatus && (string)file_get_contents($keyPath) === $madeText);
list ($outcome, $keptId) = settleDataKeyAsRoot(array('0123456789abcdef'), TRUE);
check('a key that is there is kept even where a library records another, which -fp then warns of, because the files of either need their own', $outcome === 'kept' && $keptId === $madeId
  && (string)file_get_contents($keyPath) === $madeText);
list ($rowText, $rowFailed) = describeDataKey(TRUE);
check('-v says it is there, with its identifier, its owner, its group & its mode, & to back it up', $rowText === 'OK, key '.$madeId.', root:www-data 0640. Back it up with the libraries'
  && $rowFailed === FALSE, $rowText);
chmod($keyPath, 0600);
list ($rowText, $rowFailed) = describeDataKey(TRUE);
list ($outcome, $repairedId, $notice, $outcomeIsJudged) = settleDataKeyAsRoot(array(), TRUE);
check('a key root alone may read is one the web server account cannot, which -v says, & root gives back its mode', $rowText === 'FAILED, key '.$madeId.' is mode 0600, expected root:www-data 0640. Run -fp as root'
  && $rowFailed === TRUE && $outcome === 'repaired' && $repairedId === $madeId && $outcomeIsJudged === TRUE && array_slice(nameStatus($keyPath), 0, 3) === array(0, 'www-data', '0640')
  && (string)file_get_contents($keyPath) === $madeText, $rowText.' '.$outcome);
chgrp($keyPath, 'root');
list ($outcome, $repairedId) = settleDataKeyAsRoot(array(), TRUE);
check('& its group', $outcome === 'repaired' && $repairedId === $madeId && array_slice(nameStatus($keyPath), 0, 3) === array(0, 'www-data', '0640'), $outcome);
$RunningAsRoot = FALSE;
$CurrentUser = 'nobody';
list ($nobodyRow, $nobodyFailed) = describeDataKey(TRUE);
$CurrentUser = 'www-data';
list ($webRow, $webFailed) = describeDataKey(TRUE);
$RunningAsRoot = TRUE;
$CurrentUser = 'root';
check('only root & the web server account may look in Secrets, so for any other account -v does not judge the key', $nobodyRow === 'NOT JUDGED, only root & www-data may look in Secrets'
  && $nobodyFailed === FALSE && $webRow === 'OK, key '.$madeId.', root:www-data 0640. Back it up with the libraries' && $webFailed === FALSE, $nobodyRow.' | '.$webRow);


// Part 11. A key's file that cannot be trusted or read is never used & never replaced, because it may be the only copy of the key.
$madeKeyAside = setAside($keyPath);
list ($missingRow, $missingFailed) = describeDataKey(TRUE);
list ($absentRow, $absentFailed) = describeDataKey(FALSE);
check('a key that is missing fails -v only where a library needs it', $missingRow === 'FAILED, missing, & a library needs it. Run -fp as root, which makes it or names the backup to restore'
  && $missingFailed === TRUE && $absentRow === 'NOT PRESENT, -fp makes it' && $absentFailed === FALSE, $missingRow.' | '.$absentRow);
list ($outcome, $recordedId, $notice, $outcomeIsJudged) = settleDataKeyAsRoot(array('0123456789abcdef', 'fedcba9876543210'), TRUE);
check('no key is made where a library records one that is not here, because a new key could never stand in for it', $outcome === 'recorded' && $recordedId === '0123456789abcdef'
  && $outcomeIsJudged === TRUE && namesIn($SecretLoc) === array(), $outcome.' '.$recordedId);
list ($outcome, $recordedId, $notice, $outcomeIsJudged) = settleDataKeyAsRoot(array(1234567890123456), TRUE);
check('& an identifier made only of digits, which PHP keeps as a number where it is a key of a list, is named as it was written', $outcome === 'recorded' && $recordedId === '1234567890123456'
  && $outcomeIsJudged === TRUE, $outcome.' '.var_export($recordedId, TRUE));
list ($outcome, $unknownId, $notice, $outcomeIsJudged) = settleDataKeyAsRoot(array(), FALSE);
list ($yesOutcome) = settleDataKeyAsRoot(array(), 'yes');
check('& none where what the libraries record could not be read, & only TRUE says it was', $outcome === 'unknown' && $unknownId === '' && $outcomeIsJudged === TRUE && $yesOutcome === 'unknown'
  && namesIn($SecretLoc) === array(), $outcome.' '.$yesOutcome);
$plantedKey = random_bytes(32);
$plantedText = keyFileText($plantedKey);
$elsewhereKey = writeKeyFile($base.'/elsewhere-key.php', $plantedText, 0, 'www-data', 0640);
$webAccount = posix_getpwnam('www-data');
$plantings = array(
  'readable by every account' => function () use ($keyPath, $plantedText) { writeKeyFile($keyPath, $plantedText, 0, 'www-data', 0644); },
  'writable by its group' => function () use ($keyPath, $plantedText) { writeKeyFile($keyPath, $plantedText, 0, 'www-data', 0660); },
  'the web server account\'s' => function () use ($keyPath, $plantedText, $webAccount) { writeKeyFile($keyPath, $plantedText, $webAccount['uid'], 'www-data', 0640); },
  'a link to a whole key' => function () use ($keyPath, $elsewhereKey) { if (!symlink($elsewhereKey, $keyPath)) testStop('A link could not be made.'); },
  'a second name of a whole key' => function () use ($keyPath, $plantedText, $SecretLoc) { writeKeyFile($SecretLoc.'/second-name', $plantedText, 0, 'www-data', 0640); if (!link($SecretLoc.'/second-name', $keyPath)) testStop('A second name could not be made.'); },
  'a folder' => function () use ($keyPath) { makeFolder($keyPath, 0750); });
$wrongPlantings = array();
foreach ($plantings as $plantingName => $planting) {
  $planting();
  $plantedStatus = nameStatus($keyPath);
  list ($outcome, $plantedId, $notice, $outcomeIsJudged) = settleDataKeyAsRoot(array(), TRUE);
  list ($keyWasRead, $readKey, $readId, $readFinding) = readDataKey();
  list ($rowText, $rowFailed) = describeDataKey(TRUE);
  if ($outcome !== 'untrusted' or $plantedId !== '' or $outcomeIsJudged !== TRUE or $keyWasRead !== FALSE or $readKey !== '' or $readFinding !== 'untrusted' or nameStatus($keyPath) !== $plantedStatus
    or $rowText !== 'FAILED, '.$keyPath.' is not a file root alone may change & only www-data\'s group may read, so it is never used & never replaced' or $rowFailed !== TRUE)
    $wrongPlantings[] = $plantingName.': '.$outcome.' '.$readFinding.' '.$rowText;
  setAside($keyPath);
  if (file_exists($SecretLoc.'/second-name')) setAside($SecretLoc.'/second-name'); }
check('a key\'s file another account may change or read, that is another account\'s, a link, a second name or a folder is untrusted, never read, never replaced & never repaired',
  $wrongPlantings === array(), implode(' | ', $wrongPlantings));
$damagedTexts = array(
  'naming another key' => str_replace('KeyId '.dataKeyId($plantedKey), 'KeyId 0123456789abcdef', $plantedText),
  'with a key of 31 bytes' => preg_replace('/^Key ([a-f0-9]{62})[a-f0-9]{2}$/m', 'Key $1', $plantedText),
  'with a space after it' => $plantedText.' ',
  'without the line that ends PHP' => substr($plantedText, strlen("<?php die(); ?>\n")),
  'empty' => '',
  'in capitals' => strtoupper($plantedText));
$wrongDamage = array();
foreach ($damagedTexts as $damageName => $damagedText) {
  writeKeyFile($keyPath, $damagedText, 0, 'www-data', 0640);
  list ($outcome, $damagedId, $notice, $outcomeIsJudged) = settleDataKeyAsRoot(array(), TRUE);
  list ($keyWasRead, $readKey, $readId, $readFinding) = readDataKey();
  list ($rowText) = describeDataKey(TRUE);
  if ($outcome !== 'damaged' or $keyWasRead !== FALSE or $readFinding !== 'damaged' or (string)file_get_contents($keyPath) !== $damagedText
    or $rowText !== 'FAILED, '.$keyPath.' is damaged, & it is never replaced. Restore it from a backup') $wrongDamage[] = $damageName.': '.$outcome.' '.$readFinding.' '.$rowText;
  setAside($keyPath); }
check('a key\'s file that names another key, holds a key of another size, holds anything more or less, or is not as written is damaged, never read & never replaced',
  $wrongDamage === array(), implode(' | ', $wrongDamage));
writeKeyFile($keyPath, $plantedText, 0, 'www-data', 0640);
chmod($DataRootLoc, 0777);
list ($outcome, $unreadableId, $notice) = settleDataKeyAsRoot(array(), TRUE);
list ($keyWasRead, $readKey, $readId, $readFinding) = readDataKey();
chmod($DataRootLoc, 0755);
check('a key in a Secrets another account could swap is not read, because what root reads there might not be what is there', $outcome === 'unreadable' && $keyWasRead === FALSE
  && $readFinding === 'unreadable' && (string)file_get_contents($keyPath) === $plantedText, $outcome.' '.$readFinding);
list ($keyWasRead, $readKey, $readId, $readFinding) = readDataKey();
check('& the same key is read where nobody but root can swap it', $keyWasRead === TRUE && $readKey === $plantedKey && $readId === dataKeyId($plantedKey), $readFinding);
setAside($keyPath);
if (!rename($madeKeyAside, $keyPath)) testStop('The key that was made could not be put back.');
list ($outcome, $backId) = settleDataKeyAsRoot(array($madeId), TRUE);
check('the key that was made, put back, is kept as it was', $outcome === 'kept' && $backId === $madeId && (string)file_get_contents($keyPath) === $madeText, $outcome);


// Part 12. Making a key, at the moment something else happens. Each function that makes one is lifted into a namespace of its own, where a
// stand-in for one call it makes does what the check needs at exactly that moment, & then lets the call go ahead.
$madeKeyAside = setAside($keyPath);
$racingKey = random_bytes(32);
liftFunctionsInto('race', $encryptionCoreFile, array('settleDataKeyAsRoot', 'writeDataKeyAsRoot'), array('removeFileWithoutFollowing'));
standInFor('race', array('link'));
setHooks(array('link' => function ($arguments) use ($keyPath, $racingKey) { writeKeyFile($keyPath, keyFileText($racingKey), 0, 'www-data', 0640); }));
list ($outcome, $racedId, $notice, $outcomeIsJudged) = race\settleDataKeyAsRoot(array(), TRUE);
setHooks(array());
check('a key another command made a moment before this one took the name is the key, & the one this command made is let go & leaves nothing behind', $outcome === 'kept'
  && $racedId === dataKeyId($racingKey) && $notice === '' && $outcomeIsJudged === TRUE && (string)file_get_contents($keyPath) === keyFileText($racingKey)
  && namesIn($SecretLoc) === array('testapp-data-key.php'), $outcome.' '.$notice.' '.implode(' ', namesIn($SecretLoc)));
setAside($keyPath);
liftFunctionsInto('nogroup', $encryptionCoreFile, array('settleDataKeyAsRoot', 'writeDataKeyAsRoot'), array('removeFileWithoutFollowing'));
standInFor('nogroup', array('changeOwnerWithoutFollowing'));
setHooks(array('changeOwnerWithoutFollowing' => function ($arguments) { return array('answer', array(FALSE, 'The group could not be given here.')); }));
list ($outcome, $noGroupId, $notice, $outcomeIsJudged) = nogroup\settleDataKeyAsRoot(array(), TRUE);
setHooks(array());
check('a key whose group could not be given is never put in place, because the web server account could not read it, & its staged copy is gone',
  $outcome === 'failed' && $noGroupId === '' && $notice === 'The group could not be given here.' && $outcomeIsJudged === TRUE && namesIn($SecretLoc) === array(),
  $outcome.' '.$notice.' '.implode(' ', namesIn($SecretLoc)));
liftFunctionsInto('nofill', $encryptionCoreFile, array('settleDataKeyAsRoot', 'writeDataKeyAsRoot'), array('removeFileWithoutFollowing'));
standInFor('nofill', array('fwrite'));
setHooks(array('fwrite' => function ($arguments) { return array('answer', 3); }));
list ($outcome, $noFillId, $notice, $outcomeIsJudged) = nofill\settleDataKeyAsRoot(array(), TRUE);
setHooks(array());
check('& a key that could be written only in part is never put in place either', $outcome === 'failed' && strpos($notice, 'could not be filled') !== FALSE && namesIn($SecretLoc) === array(),
  $outcome.' '.$notice);
liftFunctionsInto('nomode', $encryptionCoreFile, array('settleDataKeyAsRoot', 'writeDataKeyAsRoot'), array('removeFileWithoutFollowing'));
standInFor('nomode', array('chmod'));
setHooks(array('chmod' => function ($arguments) { return array('answer', FALSE); }));
list ($outcome, $noModeId, $notice, $outcomeIsJudged) = nomode\settleDataKeyAsRoot(array(), TRUE);
setHooks(array());
check('& nor is one whose mode could not be set, in a Secrets root alone may change', $outcome === 'failed' && strpos($notice, 'The mode of a new copy beside') === 0
  && $outcomeIsJudged === TRUE && namesIn($SecretLoc) === array(), $outcome.' '.$notice);
liftFunctionsInto('nosync', $encryptionCoreFile, array('settleDataKeyAsRoot', 'writeDataKeyAsRoot'), array('removeFileWithoutFollowing'));
standInFor('nosync', array('fsync', 'link'));
$syncsBeforeName = -1;
setHooks(array('link' => function ($arguments, $callNumber) use (&$syncsBeforeName) { if ($callNumber === 1) $syncsBeforeName = (int)($GLOBALS['TestHookCalls']['fsync'] ?? 0); }));
list ($outcome, $syncedId, $notice, $outcomeIsJudged) = nosync\settleDataKeyAsRoot(array(), TRUE);
setHooks(array());
$syncedKeyText = (string)@file_get_contents($keyPath);
$syncedKeyAside = setAside($keyPath);
setHooks(array('fsync' => function ($arguments) { return array('answer', FALSE); }));
list ($unsyncedOutcome, $unsyncedId, $unsyncedNotice, $unsyncedJudged) = nosync\settleDataKeyAsRoot(array(), TRUE);
setHooks(array());
check('a key is on the disk before it is given its name, & one the disk would not take is never put in place', $outcome === 'made' && $outcomeIsJudged === TRUE
  && $syncsBeforeName === 1 && $syncedKeyText !== '' && strpos($syncedKeyText, 'KeyId '.$syncedId."\n") !== FALSE && $unsyncedOutcome === 'failed'
  && strpos($unsyncedNotice, 'could not be filled') !== FALSE && $unsyncedJudged === TRUE && namesIn($SecretLoc) === array(), $outcome.' '.$notice.' '.$unsyncedOutcome.' '.$unsyncedNotice);
if (!rename($madeKeyAside, $keyPath)) testStop('The key that was made could not be put back.');
// Part 13. A user's own key, from v5.1.0. It is wrapped under their password with Argon2id, sealed for their recovery key, & kept by a
// sign in for the key its page holds, & each is opened here with sodium alone, as ABOUT_ENCRYPTION.txt says, as well as with the core.
check('PHP\'s sodium extension offers here everything a user\'s key needs', userKeysAreAvailable() === TRUE);
list ($firstMade, $firstUserKey, $firstUserId) = makeUserKey();
list ($secondMade, $secondUserKey, $secondUserId) = makeUserKey();
check('a user\'s key is 32 random bytes, named as a data key is named', $firstMade === TRUE && strlen($firstUserKey) === 32 && $firstUserId === dataKeyId($firstUserKey)
  && $secondMade === TRUE && $secondUserKey !== $firstUserKey && $secondUserId !== $firstUserId);
$userCost = userKeyCost();
$userSalt = bin2hex(random_bytes(16));
list ($wrapKeyMade, $wrapKey) = passwordWrapKey('correct horse battery staple', $userSalt, $userCost);
list ($againMade, $againKey) = passwordWrapKey('correct horse battery staple', $userSalt, $userCost);
list ($otherSaltMade, $otherSaltKey) = passwordWrapKey('correct horse battery staple', bin2hex(random_bytes(16)), $userCost);
list ($otherPasswordMade, $otherPasswordKey) = passwordWrapKey('correct horse battery stapler', $userSalt, $userCost);
$independentWrapKey = sodium_crypto_pwhash(32, 'correct horse battery staple', hex2bin($userSalt), SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
check('what wraps a user\'s key is Argon2id of their password & a salt of the account\'s own, at libsodium\'s interactive cost, & only the same password & salt make it again',
  $userCost === SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE.':'.SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE && $wrapKeyMade === TRUE && $wrapKey === $independentWrapKey && $againKey === $wrapKey
  && $otherSaltMade === TRUE && $otherSaltKey !== $wrapKey && $otherPasswordMade === TRUE && $otherPasswordKey !== $wrapKey, $userCost);
$refusedCosts = array();
foreach (array('1:'.SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE.':8192',
  SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE.':'.intdiv(SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE, 2), '11:67108864', '2:2147483648', '2-67108864', '', '02:67108864x') as $refusedCost)
  if (passwordWrapKey('correct horse battery staple', $userSalt, $refusedCost)[0] !== FALSE) $refusedCosts[] = $refusedCost;
check('a cost below libsodium\'s interactive floor, past what it allows or not as the core writes it, a salt that is not 16 bytes & an empty password are refused, so a record changed on the disk cannot weaken a wrap',
  count($refusedCosts) === 0 && passwordWrapKey('correct horse battery staple', substr($userSalt, 2), $userCost)[0] === FALSE && passwordWrapKey('correct horse battery staple', strtoupper($userSalt), $userCost)[0] === FALSE
  && passwordWrapKey('', $userSalt, $userCost)[0] === FALSE, implode(' ', $refusedCosts));
$userWrap = wrapUserKey($firstUserKey, $firstUserId, $wrapKey);
$independentlyUnwrapped = (strlen($userWrap) === 144) ? sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr(hex2bin($userWrap), 24), 'HRProprietary user key 1|'.$firstUserId, substr(hex2bin($userWrap), 0, 24), $wrapKey) : FALSE;
check('a user\'s key is wrapped with XChaCha20-Poly1305 under a random nonce, its identifier bound to the seal, as 144 hexadecimal digits, & two wraps of it differ',
  strlen($userWrap) === 144 && ctype_xdigit($userWrap) && $independentlyUnwrapped === $firstUserKey && wrapUserKey($firstUserKey, $firstUserId, $wrapKey) !== $userWrap);
check('a wrapped key opens only with what wrapped it & under its own identifier, & a wrap with one byte changed opens nothing', unwrapUserKey($userWrap, $firstUserId, $wrapKey) === array(TRUE, $firstUserKey)
  && unwrapUserKey($userWrap, $firstUserId, $otherPasswordKey) === array(FALSE, '') && unwrapUserKey($userWrap, $secondUserId, $wrapKey) === array(FALSE, '')
  && unwrapUserKey(bin2hex(flipByte(hex2bin($userWrap), 40)), $firstUserId, $wrapKey) === array(FALSE, '') && unwrapUserKey(strtoupper($userWrap), $firstUserId, $wrapKey) === array(FALSE, '')
  && wrapUserKey($firstUserKey, $secondUserId, $wrapKey) !== '' && unwrapUserKey(wrapUserKey($firstUserKey, $secondUserId, $wrapKey), $secondUserId, $wrapKey) === array(FALSE, ''));
// A key holding both a 0 & a 1 is used, so the look-alikes typed for them are tried every time the suite runs.
for ($recoveryTries = 0; $recoveryTries < 200; $recoveryTries++) {
  list ($recoveryMade, $recoveryText, $recoveryPublic) = makeRecoveryKey();
  if (strpos($recoveryText, '0') !== FALSE && strpos($recoveryText, '1') !== FALSE) break; }
list ($recoveryRead, $recoverySecret, $recoveryReadPublic) = readRecoveryKey($recoveryText);
$crockford = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
$independentBits = '';
foreach (str_split($recoverySecret.substr(sodium_crypto_generichash($recoverySecret, '', 32), 0, 2)) as $recoveryByte) $independentBits .= str_pad(decbin(ord($recoveryByte)), 8, '0', STR_PAD_LEFT);
$independentText = '';
foreach (str_split(str_pad($independentBits, 275, '0'), 5) as $fiveBits) $independentText .= $crockford[bindec($fiveBits)];
check('a recovery key is an X25519 key pair, written as its 32 secret bytes & 2 of a BLAKE2b check in Crockford\'s base32, eleven groups of five joined by dashes, & the account keeps only the public half',
  $recoveryMade === TRUE && preg_match('/^[0-9A-HJKMNP-TV-Z]{5}(?:-[0-9A-HJKMNP-TV-Z]{5}){10}$/D', $recoveryText) === 1 && $recoveryRead === TRUE && strlen($recoverySecret) === 32
  && $recoveryReadPublic === $recoveryPublic && $recoveryPublic === bin2hex(sodium_crypto_scalarmult_base($recoverySecret)) && str_replace('-', '', $recoveryText) === $independentText
  && recoveryKeyText($recoverySecret) === $recoveryText, $recoveryText);
$typedBack = strtolower(str_replace('-', ' ', $recoveryText));
$lookAlikes = strtr($recoveryText, array('0' => 'O', '1' => 'l'));
$otherLookAlike = strtr($recoveryText, array('1' => 'I'));
$mistyped = $recoveryText;
$mistyped[7] = ($mistyped[7] === 'A') ? 'B' : 'A';
// The last character carries the last 2 bits of the check & 3 more that are always 0, so setting one of those changes no byte.
$lastChanged = substr($recoveryText, 0, -1).$crockford[strpos($crockford, $recoveryText[64]) | 1];
check('a recovery key typed back is read whatever its case & spacing, with O read as 0 & I or L as 1, & one with a character wrong, too long, too short or with a character outside the alphabet is refused',
  $lookAlikes !== $recoveryText && $otherLookAlike !== $recoveryText && readRecoveryKey($otherLookAlike)[2] === $recoveryPublic
  && readRecoveryKey($typedBack)[2] === $recoveryPublic && readRecoveryKey($lookAlikes)[2] === $recoveryPublic && readRecoveryKey($mistyped) === array(FALSE, '', '')
  && readRecoveryKey($lastChanged) === array(FALSE, '', '') && readRecoveryKey($recoveryText.'-0') === array(FALSE, '', '') && readRecoveryKey(substr($recoveryText, 6)) === array(FALSE, '', '')
  && readRecoveryKey(str_replace('-', 'U', $recoveryText)) === array(FALSE, '', '') && readRecoveryKey(array($recoveryText)) === array(FALSE, '', ''));
$userSeal = sealUserKey($firstUserKey, $recoveryPublic);
$independentSeal = (strlen($userSeal) === 160) ? sodium_crypto_box_seal_open(hex2bin($userSeal), sodium_crypto_box_keypair_from_secretkey_and_publickey($recoverySecret, hex2bin($recoveryPublic))) : FALSE;
list ($otherRecoveryMade, $otherRecoveryText, $otherRecoveryPublic) = makeRecoveryKey();
list ($otherRecoveryRead, $otherRecoverySecret) = readRecoveryKey($otherRecoveryText);
check('a user\'s key is sealed for a recovery key with libsodium\'s sealed box, which only the recovery key\'s secret half opens, & only as the key its identifier names', strlen($userSeal) === 160
  && $independentSeal === $firstUserKey && openSealedUserKey($userSeal, $recoverySecret, $recoveryPublic, $firstUserId) === array(TRUE, $firstUserKey)
  && openSealedUserKey($userSeal, $otherRecoverySecret, $otherRecoveryPublic, $firstUserId) === array(FALSE, '') && openSealedUserKey($userSeal, $recoverySecret, $recoveryPublic, $secondUserId) === array(FALSE, '')
  && openSealedUserKey(bin2hex(flipByte(hex2bin($userSeal), 50)), $recoverySecret, $recoveryPublic, $firstUserId) === array(FALSE, '') && sealUserKey($firstUserKey, 'nothing') === '');
$ringSecret = bin2hex(random_bytes(32));
$ringSignIn = bin2hex(random_bytes(16));
$keyRing = wrapKeyRing(array($secondUserId => $secondUserKey, $firstUserId => $firstUserKey), $ringSecret, $ringSignIn);
$ringBytes = hex2bin($keyRing);
$independentRing = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($ringBytes, 24), 'HRProprietary sign-in key ring 1|'.$ringSignIn, substr($ringBytes, 0, 24),
  sodium_crypto_generichash('HRProprietary sign-in key ring 1', hex2bin($ringSecret), 32));
check('the keys a sign in keeps are each identifier\'s 8 bytes & its key, in order, sealed with XChaCha20-Poly1305 under BLAKE2b of the page\'s secret, keyed by it, with the sign in bound to the seal',
  $independentRing === hex2bin($secondUserId).$secondUserKey.hex2bin($firstUserId).$firstUserKey && openKeyRing($keyRing, $ringSecret, $ringSignIn) === array(TRUE, array($secondUserId => $secondUserKey, $firstUserId => $firstUserKey)));
check('they open only for the secret they were wrapped for & the sign in they belong to, & keys changed by a byte, or one key named for another, open none',
  openKeyRing($keyRing, bin2hex(random_bytes(32)), $ringSignIn) === array(FALSE, array()) && openKeyRing($keyRing, $ringSecret, bin2hex(random_bytes(16))) === array(FALSE, array())
  && openKeyRing(bin2hex(flipByte($ringBytes, 30)), $ringSecret, $ringSignIn) === array(FALSE, array()) && wrapKeyRing(array($secondUserId => $firstUserKey), $ringSecret, $ringSignIn) === ''
  && wrapKeyRing(array(), $ringSecret, $ringSignIn) === '' && wrapKeyRing(array($firstUserId => $firstUserKey), 'not a secret', $ringSignIn) === '');
// A ring sealed by hand, as the core would seal it but for a key under another's identifier, hands back none of its keys.
$ringKey = sodium_crypto_generichash('HRProprietary sign-in key ring 1', hex2bin($ringSecret), 32);
$forgedNonce = random_bytes(24);
$forgedRing = bin2hex($forgedNonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(hex2bin($firstUserId).$firstUserKey.hex2bin($secondUserId).$firstUserKey,
  'HRProprietary sign-in key ring 1|'.$ringSignIn, $forgedNonce, $ringKey));
$manyKeys = array();
for ($manyIndex = 0; $manyIndex < 65; $manyIndex++) {
  list ($manyMade, $manyKey, $manyId) = makeUserKey();
  $manyKeys[$manyId] = $manyKey; }
check('a ring whose keys are not each the one its identifier names hands back none, & a ring holds no more than 64 keys', openKeyRing($forgedRing, $ringSecret, $ringSignIn) === array(FALSE, array())
  && count($manyKeys) === 65 && wrapKeyRing($manyKeys, $ringSecret, $ringSignIn) === '' && wrapKeyRing(array_slice($manyKeys, 0, 64, TRUE), $ringSecret, $ringSignIn) !== '');
// From v5.1.0. PHP turns an array key that is a whole number written in decimal digits into an integer, & about one identifier
// in 2,000 is one. A ring that holds such a key is wrapped, & opened & wrapped again for an exchange, as any other is.
$digitKey = $digitId = '';
for ($digitTries = 0; $digitTries < 200000 && preg_match('/^[1-9][0-9]{15}$/D', $digitId) !== 1; $digitTries++) list ($digitMade, $digitKey, $digitId) = makeUserKey();
$digitKeys = array($digitId => $digitKey, $firstUserId => $firstUserKey);
$digitRing = wrapKeyRing($digitKeys, $ringSecret, $ringSignIn);
$digitOpened = openKeyRing($digitRing, $ringSecret, $ringSignIn);
$digitSecret = bin2hex(random_bytes(32));
$digitAgain = wrapKeyRing($digitOpened[1], $digitSecret, $ringSignIn);
check('a key whose identifier is a whole number in decimal digits, which PHP keeps as an integer, is wrapped in a ring & opens from it, & is wrapped again',
  preg_match('/^[1-9][0-9]{15}$/D', $digitId) === 1 && is_int(array_key_first($digitKeys)) && $digitRing !== '' && $digitOpened === array(TRUE, $digitKeys)
  && $digitAgain !== '' && openKeyRing($digitAgain, $digitSecret, $ringSignIn) === array(TRUE, $digitKeys), $digitId.' after '.$digitTries.' tries');
// A file moves from the data key to a user's key one chunk at a time, & is checked as it goes.
list ($movedDataMade, $movedDataKey, $movedDataId) = makeUserKey();
$wrongMoves = array();
foreach (array(0, 1, 65535, 65536, 65537, 200000) as $plainSize) {
  $plainText = someBytes($plainSize);
  list ($wasEncrypted, $bytesWritten, $sourceBytes) = encryptText($plainText, $movedDataKey, $movedDataId);
  $sourceHandle = memoryHandle($sourceBytes);
  list ($sourceState, $sourceHeader) = classifyEncryptedFile($sourceHandle, strlen($sourceBytes), array($movedDataId));
  list ($sourceKeyOpened, $sourceFileKey) = openFileKey($sourceHeader, $movedDataKey, $movedDataId);
  $movedHandle = fopen('php://memory', 'w+b');
  list ($wasMoved, $movedBytes, $moveIsJudged) = reencryptFileStream($sourceHandle, $sourceHeader, $sourceFileKey, $movedHandle, $firstUserKey, $firstUserId);
  rewind($movedHandle);
  $movedText = (string)stream_get_contents($movedHandle);
  if (!$wasEncrypted or !$wasMoved or !$moveIsJudged or $movedBytes !== encryptedFileBytes($plainSize) or strlen($movedText) !== $movedBytes or openIndependently($movedText, $firstUserKey) !== $plainText
    or classifyText($movedText, array($firstUserId))[1]['KeyId'] !== $firstUserId or openIndependently($movedText, $movedDataKey) !== NULL or substr($movedText, 24, 16) === substr($sourceBytes, 24, 16)) $wrongMoves[] = $plainSize;
  fclose($sourceHandle);
  fclose($movedHandle); }
check('a file the data key sealed is encrypted again under a user\'s key, with a key & a nonce of its own, at every length that matters, & opens with that key alone', count($wrongMoves) === 0, implode(' ', $wrongMoves));
list ($wasEncrypted, $bytesWritten, $sourceBytes) = encryptText(someBytes(200000), $movedDataKey, $movedDataId);
$movingWrong = array();
foreach (array('second chunk' => 128 + 65552 + 9, 'last chunk' => strlen($sourceBytes) - 3) as $changedPlace => $changedOffset) {
  $changedHandle = memoryHandle(flipByte($sourceBytes, $changedOffset));
  list ($changedState, $changedHeader) = classifyEncryptedFile($changedHandle, strlen($sourceBytes), array($movedDataId));
  list ($changedKeyOpened, $changedFileKey) = openFileKey($changedHeader, $movedDataKey, $movedDataId);
  $changedTarget = fopen('php://memory', 'w+b');
  list ($changedMoved, $changedBytes, $changedJudged) = reencryptFileStream($changedHandle, $changedHeader, $changedFileKey, $changedTarget, $firstUserKey, $firstUserId);
  if ($changedMoved !== FALSE or $changedJudged !== TRUE) $movingWrong[] = $changedPlace;
  fclose($changedHandle);
  fclose($changedTarget); }
$longerHandle = memoryHandle($sourceBytes.'x');
list ($longerState, $longerHeader) = classifyEncryptedFile($longerHandle, strlen($sourceBytes), array($movedDataId));
list ($longerKeyOpened, $longerFileKey) = openFileKey($longerHeader, $movedDataKey, $movedDataId);
$longerTarget = fopen('php://memory', 'w+b');
list ($longerMoved) = reencryptFileStream($longerHandle, $longerHeader, $longerFileKey, $longerTarget, $firstUserKey, $firstUserId);
list ($emptyEncrypted, $emptyBytes, $emptySource) = encryptText('', $movedDataKey, $movedDataId);
$emptyHandle = memoryHandle(flipByte($emptySource, strlen($emptySource) - 3));
list ($emptyState, $emptyHeader) = classifyEncryptedFile($emptyHandle, strlen($emptySource), array($movedDataId));
list ($emptyKeyOpened, $emptyFileKey) = openFileKey($emptyHeader, $movedDataKey, $movedDataId);
list ($emptyMoved) = reencryptFileStream($emptyHandle, $emptyHeader, $emptyFileKey, fopen('php://memory', 'w+b'), $firstUserKey, $firstUserId);
if ($emptyMoved !== FALSE) $movingWrong[] = 'an empty file\'s only chunk';
check('a file with a chunk changed, or more than its header says, is never encrypted again as though it were what was stored', count($movingWrong) === 0 && $longerMoved === FALSE
  && reencryptFileStream(memoryHandle($sourceBytes), array(), '', fopen('php://memory', 'w+b'), $firstUserKey, $firstUserId)[0] === FALSE, implode(' ', $movingWrong));

// Part 13. Sealed names, from v5.1.0. A name is ~, four letters naming the key that sealed it, & RFC 4648 base32, in lowest case &
// without padding, of a seal of 16 bytes & the name padded to a whole number of 16 bytes, hidden. Each is opened here with sodium alone &
// a base32 reader of this suite's own, as ABOUT_ENCRYPTION.txt describes one, so a fault the core's sealing & opening share is still caught.
// Reads base32 as RFC 4648 writes it, a letter at a time as five bits written out, & hands back the bytes, or NULL where a letter is not one.
function base32Independently($letters) {
  $bits = '';
  for ($letterIndex = 0; $letterIndex < strlen($letters); $letterIndex++) {
    $letterValue = strpos('abcdefghijklmnopqrstuvwxyz234567', $letters[$letterIndex]);
    if ($letterValue === FALSE) return NULL;
    $bits .= str_pad(decbin($letterValue), 5, '0', STR_PAD_LEFT); }
  $bytes = '';
  for ($bitIndex = 0; $bitIndex + 8 <= strlen($bits); $bitIndex += 8) $bytes .= chr(bindec(substr($bits, $bitIndex, 8)));
  return $bytes; }
// Opens a sealed name with sodium alone: the seal is BLAKE2b of the folder's IV & the padded name, keyed by a key derived from the key for
// purpose 1 with the context HRPnames, & the padded name is hidden with XChaCha20 under one derived for purpose 2, from a nonce that is
// BLAKE2b of the seal, 24 bytes long. Hands back the name, or NULL where it does not open.
function openNameIndependently($diskName, $sealKey, $folderIv) {
  if (preg_match('/^~[a-z2-7]{4}([a-z2-7]+)$/D', $diskName, $nameMatch) !== 1) return NULL;
  $sealedBytes = base32Independently($nameMatch[1]);
  if (!is_string($sealedBytes) or strlen($sealedBytes) < 32 or (strlen($sealedBytes) - 16) % 16 !== 0) return NULL;
  $nameSeal = substr($sealedBytes, 0, 16);
  $paddedName = sodium_crypto_stream_xchacha20_xor(substr($sealedBytes, 16), sodium_crypto_generichash($nameSeal, '', 24), sodium_crypto_kdf_derive_from_key(32, 2, 'HRPnames', $sealKey));
  if (!hash_equals($nameSeal, sodium_crypto_generichash($folderIv.$paddedName, sodium_crypto_kdf_derive_from_key(32, 1, 'HRPnames', $sealKey), 16))) return NULL;
  $padBytes = ord(substr($paddedName, -1));
  return ($padBytes >= 1 && $padBytes <= 16 && substr($paddedName, -$padBytes) === str_repeat(chr($padBytes), $padBytes)) ? substr($paddedName, 0, -$padBytes) : NULL; }

check('this PHP seals names, & a sealed name is written in the form ABOUT_ENCRYPTION.txt gives it', nameSealingIsAvailable() === TRUE && nameFormat() === array('Prefix' => '~', 'TagChars' => 4,
  'SivBytes' => 16, 'BlockBytes' => 16, 'MaxBytes' => 127, 'IvBytes' => 16, 'Alphabet' => 'abcdefghijklmnopqrstuvwxyz234567', 'Context' => 'HRPnames'));
$vectorsWrong = array();
foreach (array('' => '', 'f' => 'my', 'fo' => 'mzxq', 'foo' => 'mzxw6', 'foob' => 'mzxw6yq', 'fooba' => 'mzxw6ytb', 'foobar' => 'mzxw6ytboi') as $vectorBytes => $vectorText) {
  if (encodeNameText((string)$vectorBytes) !== $vectorText) $vectorsWrong[] = 'wrote '.$vectorBytes;
  if ($vectorText !== '' && decodeNameText($vectorText) !== array(TRUE, (string)$vectorBytes)) $vectorsWrong[] = 'read '.$vectorText; }
for ($roundTrip = 0; $roundTrip < 300; $roundTrip++) {
  $tripBytes = random_bytes(random_int(1, 160));
  if (decodeNameText(encodeNameText($tripBytes)) !== array(TRUE, $tripBytes) or base32Independently(encodeNameText($tripBytes)) !== $tripBytes) $vectorsWrong[] = 'round trip '.bin2hex($tripBytes); }
check('names are written in RFC 4648 base32 in lowest case without padding, as its own examples say, & read back whole, & this suite reads them the same way', $vectorsWrong === array(),
  implode(' ', $vectorsWrong));
check('only what the core would write is read, so no two spellings hold the same bytes: no capital, no letter outside the alphabet, nothing left over that is not zero & nothing empty',
  decodeNameText('MY')[0] === FALSE && decodeNameText('m1')[0] === FALSE && decodeNameText('mz')[0] === FALSE && decodeNameText('m')[0] === FALSE && decodeNameText('')[0] === FALSE
  && decodeNameText('my=')[0] === FALSE && decodeNameText('mzxw6ytbo')[0] === FALSE);
$nameDataKey = random_bytes(32);
$nameDataId = dataKeyId($nameDataKey);
$nameOtherKey = random_bytes(32);
$nameOtherId = dataKeyId($nameOtherKey);
list ($nameKeyMade, $dataNameKey) = makeNameKey($nameDataKey, $nameDataId);
list ($otherKeyMade, $otherNameKey) = makeNameKey($nameOtherKey, $nameOtherId);
check('a name key is made from a key & its identifier, & neither of its halves is the key, & its letters are the first twenty bits of the identifier', $nameKeyMade === TRUE && $otherKeyMade === TRUE
  && $dataNameKey['Tag'] === substr(encodeNameText(hex2bin(substr($nameDataId, 0, 6))), 0, 4) && $dataNameKey['Tag'] === nameKeyTag($nameDataId) && strlen($dataNameKey['Mac']) === 32
  && strlen($dataNameKey['Enc']) === 32 && $dataNameKey['Mac'] !== $nameDataKey && $dataNameKey['Enc'] !== $nameDataKey && $dataNameKey['Mac'] !== $dataNameKey['Enc']
  && makeNameKey(random_bytes(31), $nameDataId)[0] === FALSE && makeNameKey($nameDataKey, 'not an identifier')[0] === FALSE && nameKeyTag('0123456789ABCDEF') === '');
$nameIv = random_bytes(16);
$otherIv = random_bytes(16);
$namesWrong = array();
foreach (array('a', 'report.pdf', str_repeat('x', 15), str_repeat('y', 16), str_repeat('z', 127), "\u{00DC}n\u{00EF}c\u{00F6}d\u{00E9} \u{540D}\u{524D}.txt", '~'.str_repeat('a', 56), ' leading space', 'a.b.c') as $plainName) {
  $sealedName = sealName($dataNameKey, $nameIv, $plainName);
  if (openNameIndependently($sealedName, $nameDataKey, $nameIv) !== $plainName) $namesWrong[] = 'sodium opens '.$plainName;
  if (openSealedName(array($nameOtherId => $otherNameKey, $nameDataId => $dataNameKey), $nameIv, $sealedName) !== array(TRUE, $plainName, $nameDataId)) $namesWrong[] = 'core opens '.$plainName;
  if (strlen($sealedName) !== 1 + 4 + intdiv((16 + 16 * (intdiv(strlen($plainName), 16) + 1)) * 8 + 4, 5)) $namesWrong[] = 'length of '.$plainName;
  if (sealName($dataNameKey, $nameIv, $plainName) !== $sealedName or sealName($dataNameKey, $otherIv, $plainName) === $sealedName or sealName($otherNameKey, $nameIv, $plainName) === $sealedName) $namesWrong[] = 'sameness of '.$plainName;
  if (sealedNameTag($sealedName) !== $dataNameKey['Tag'] or strpos($sealedName, '~'.$dataNameKey['Tag']) !== 0) $namesWrong[] = 'letters of '.$plainName;
  if (openSealedName(array($nameDataId => $dataNameKey), $otherIv, $sealedName)[0] !== FALSE or openSealedName(array($nameOtherId => $otherNameKey), $nameIv, $sealedName)[0] !== FALSE) $namesWrong[] = 'wrong opening of '.$plainName;
  for ($letterIndex = 5; $letterIndex < strlen($sealedName); $letterIndex += 7) {
    $changedName = substr_replace($sealedName, ($sealedName[$letterIndex] === 'a') ? 'b' : 'a', $letterIndex, 1);
    if (openSealedName(array($nameDataId => $dataNameKey), $nameIv, $changedName)[0] !== FALSE) $namesWrong[] = 'changed letter '.$letterIndex.' of '.$plainName; } }
check('a name is sealed under its folder\'s IV, opened by its key alone & by sodium alone, the same way each time, another way in another folder or by another key, & never opened changed',
  $namesWrong === array(), implode(' | ', $namesWrong));
check('a sealed name is as long as its name rounded up to 16 bytes says, so the longest is 236 letters, & a name of more than 127 bytes, or none, is never sealed',
  strlen(sealName($dataNameKey, $nameIv, 'n')) === 57 && strlen(sealName($dataNameKey, $nameIv, str_repeat('n', 16))) === 82 && strlen(sealName($dataNameKey, $nameIv, str_repeat('n', 32))) === 108
  && strlen(sealName($dataNameKey, $nameIv, str_repeat('n', 127))) === 236 && sealName($dataNameKey, $nameIv, str_repeat('n', 128)) === '' && sealName($dataNameKey, $nameIv, '') === ''
  && sealName($dataNameKey, random_bytes(15), 'n') === '' && sealName(array('Tag' => 'aaaa'), $nameIv, 'n') === '');
check('only a name written as one is sealed is taken for one, by its form alone, so a name a user gave a file is never opened as something else',
  sealedNameTag('report.pdf') === '' && sealedNameTag('~abcd') === '' && sealedNameTag('~'.str_repeat('a', 56)) === 'aaaa' && sealedNameTag('~'.str_repeat('a', 55)) === ''
  && sealedNameTag('~'.str_repeat('a', 57)) === '' && sealedNameTag('~'.str_repeat('A', 56)) === '' && sealedNameTag('~'.str_repeat('a', 237)) === '' && sealedNameTag('~aaaa'.str_repeat('1', 52)) === ''
  && openSealedName(array($nameDataId => $dataNameKey), $nameIv, '~'.$dataNameKey['Tag'].str_repeat('a', 52))[0] === FALSE);
// A name of nothing, which sealName() never writes, sealed here with sodium alone as one would be, a block of padding & nothing else.
$emptyPadded = str_repeat(chr(16), 16);
$emptySeal = sodium_crypto_generichash($nameIv.$emptyPadded, sodium_crypto_kdf_derive_from_key(32, 1, 'HRPnames', $nameDataKey), 16);
$emptyHidden = sodium_crypto_stream_xchacha20_xor($emptyPadded, sodium_crypto_generichash($emptySeal, '', 24), sodium_crypto_kdf_derive_from_key(32, 2, 'HRPnames', $nameDataKey));
$emptySealed = '~'.$dataNameKey['Tag'].encodeNameText($emptySeal.$emptyHidden);
check('a name of nothing, which the core never seals, sealed here with sodium alone, is taken for a sealed name by its form, & never opened',
  sealedNameTag($emptySealed) === $dataNameKey['Tag'] && openNameIndependently($emptySealed, $nameDataKey, $nameIv) === '' && openSealedName(array($nameDataId => $dataNameKey), $nameIv, $emptySealed)[0] === FALSE);
$digitId = '';
$digitKey = '';
for ($digitTries = 0; $digitTries < 200000 && preg_match('/^[1-9][0-9]{15}$/D', $digitId) !== 1; $digitTries++) { $digitKey = random_bytes(32); $digitId = dataKeyId($digitKey); }
list ($digitMade, $digitNameKey) = makeNameKey($digitKey, $digitId);
$digitKeys = array();
$digitKeys[$digitId] = $digitNameKey;
$digitSealed = sealName($digitNameKey, $nameIv, 'kept by a key named in digits');
check('a key whose identifier is only digits, which PHP keeps as a whole number where it names an array\'s key, opens what it sealed & is named as text',
  preg_match('/^[1-9][0-9]{15}$/D', $digitId) === 1 && $digitMade === TRUE && is_int(array_key_first($digitKeys)) && openSealedName($digitKeys, $nameIv, $digitSealed) === array(TRUE, 'kept by a key named in digits', $digitId)
  && nameKeyTag((int)$digitId) === nameKeyTag($digitId), $digitId);
$firstIvText = makeNameIvText();
check('a folder\'s IV is a line of its own, IV & sixteen random bytes as hexadecimal, & no two are the same', preg_match('/\AIV [a-f0-9]{32}\n\z/', $firstIvText) === 1 && makeNameIvText() !== $firstIvText);
shredEncryptionBytes($dataNameKey['Mac']);
shredEncryptionBytes($dataNameKey['Enc']);
check('a name key is shredded as any key is, & each half is left holding nothing', $dataNameKey['Mac'] === NULL && $dataNameKey['Enc'] === NULL);


// Part 14. The compressed format, from v5.1.7. A file written compressed is version 2: chunks of a mark & what each keeps, then an
// index of where each ends & a footer. Each is opened here with sodium & zlib alone, & each part of one is damaged.
$zipKey = random_bytes(32);
$zipId = dataKeyId($zipKey);
check('PHP\'s zlib extension offers here everything the core compresses & reads back with', compressionIsAvailable() === TRUE);
$mostSizes = array(0 => 169, 1 => 170, 65536 => 65705, 65537 => 65731, 200000 => 200000 + 128 + 4 * 25 + 16);
$wrongMost = array();
foreach ($mostSizes as $plainSize => $mostSize) if (compressedFileBytesAtMost($plainSize) !== $mostSize) $wrongMost[] = $plainSize.' takes at most '.compressedFileBytesAtMost($plainSize);
check('a file of N bytes written compressed takes at most 128 + N + 25 for every chunk + 16, & a length that is not one takes nothing', $wrongMost === array()
  && compressedFileBytesAtMost(-1) === -1 && compressedFileBytesAtMost('5') === -1 && compressedFileBytesAtMost(intdiv(PHP_INT_MAX, 2) + 1) === -1, implode(', ', $wrongMost));
$failedZip = array();
foreach (array(300, 4096, 65535, 65536, 131072, 200000, 700000) as $plainSize) {
  $plainText = someText($plainSize);
  list ($wasWritten, $bytesWritten, $written, $wasCompressed) = compressText($plainText, $zipKey, $zipId);
  list ($opened, $chunkMarks) = openCompressedIndependently($written, $zipKey);
  list ($wasDecrypted, $bytesRead, $read, $fileState) = decryptText($written, $zipKey, $zipId, 0, $plainSize - 1);
  if (!$wasWritten or !$wasCompressed or strlen($written) !== $bytesWritten or $bytesWritten > compressedFileBytesAtMost($plainSize) or $bytesWritten >= encryptedFileBytes($plainSize)
    or $opened !== $plainText or in_array(0, $chunkMarks, TRUE) or !$wasDecrypted or $read !== $plainText or $fileState !== 'encrypted') $failedZip[] = $plainSize; }
check('text of 300, 4096, 65535, 65536, 131072, 200000 & 700000 bytes is written compressed, smaller than uncompressed, every chunk deflated, opened by an opener written from ABOUT_ENCRYPTION.txt alone, & read back whole by the core',
  $failedZip === array(), implode(', ', $failedZip));
list ($oddWritten, $oddBytes, $oddFile, $oddCompressed) = compressText(someText(65537), $zipKey, $zipId);
list ($oddOpened, $oddMarks) = openCompressedIndependently($oddFile, $zipKey);
list ($shortWritten, $shortBytes, $shortFile, $shortCompressed) = compressText(someText(47), $zipKey, $zipId);
check('a last chunk of one byte, which deflate cannot make smaller, is kept as it was beside a first that shrank, & 47 bytes of text that shrink by 3 are written at version 1',
  $oddWritten === TRUE && $oddCompressed === TRUE && $oddOpened === someText(65537) && $oddMarks === array(1, 0) && $shortWritten === TRUE && $shortCompressed === FALSE
  && $shortBytes === encryptedFileBytes(47) && openIndependently($shortFile, $zipKey) === someText(47), json_encode($oddMarks));
list ($oneWritten, $oneBytes, $oneText, $oneCompressed) = compressText(random_bytes(30000), $zipKey, $zipId);
list ($tinyWritten, $tinyBytes, $tinyText, $tinyCompressed) = compressText('x', $zipKey, $zipId);
list ($emptyZipWritten, $emptyZipBytes, $emptyZipText, $emptyZipCompressed) = compressText('', $zipKey, $zipId);
check('a file of one chunk that would not be smaller compressed, & a file of nothing, are written at version 1, exactly as they would be otherwise',
  $oneWritten === TRUE && $oneCompressed === FALSE && ord($oneText[8]) === 1 && $oneBytes === encryptedFileBytes(30000) && $tinyWritten === TRUE && $tinyCompressed === FALSE && $tinyBytes === 145
  && $emptyZipWritten === TRUE && $emptyZipCompressed === FALSE && $emptyZipBytes === 144 && openIndependently($emptyZipText, $zipKey) === '');
$noiseText = random_bytes(5 * 65536);
list ($noiseWritten, $noiseBytes, $noiseFile, $noiseCompressed) = compressText($noiseText, $zipKey, $zipId);
list ($noiseOpened, $noiseMarks) = openCompressedIndependently($noiseFile, $zipKey);
check('a longer file that does not shrink is written at version 2 all the same, every chunk kept as it was, & takes 9 bytes a chunk & 16 more than uncompressed',
  $noiseWritten === TRUE && $noiseCompressed === TRUE && $noiseOpened === $noiseText && $noiseMarks === array(0, 0, 0, 0, 0) && $noiseBytes === encryptedFileBytes(5 * 65536) + 5 * 9 + 16);
$mixedText = random_bytes(5 * 65536).someText(30 * 65536);
list ($mixedWritten, $mixedBytes, $mixedFile) = compressText($mixedText, $zipKey, $zipId);
list ($mixedOpened, $mixedMarks) = openCompressedIndependently($mixedFile, $zipKey);
check('after four chunks in a row that do not shrink only every sixteenth is tried, & once one shrinks each is tried again, so text after noise still shrinks',
  $mixedWritten === TRUE && $mixedOpened === $mixedText && array_slice($mixedMarks, 0, 16) === array_fill(0, 16, 0) && array_slice($mixedMarks, 16) === array_fill(0, 19, 1), json_encode($mixedMarks));
$thenText = someText(3 * 65536).random_bytes(3 * 65536);
list ($thenWritten, $thenBytes, $thenFile) = compressText($thenText, $zipKey, $zipId);
list ($thenOpened, $thenMarks) = openCompressedIndependently($thenFile, $zipKey);
check('each chunk is deflated where that makes it smaller, & kept as it was where it does not', $thenWritten === TRUE && $thenOpened === $thenText && $thenMarks === array(1, 1, 1, 0, 0, 0), json_encode($thenMarks));
list ($zipHeaderMade, $zipHeaderBytes, $zipHeader, $zipFileKey, $zipHeaderJudged) = makeEncryptionHeaderAt(70000, $zipKey, $zipId, 2);
list ($badVersionMade, $badVersionBytes, $badVersionHeader, $badVersionKey, $badVersionJudged) = makeEncryptionHeaderAt(70000, $zipKey, $zipId, 3);
check('a header of version 2 names raw deflate & no dictionary in the two bytes after its domain, & the file\'s key is sealed with them bound to it, & no other version is written',
  $zipHeaderMade === TRUE && $zipHeaderJudged === TRUE && ord($zipHeaderBytes[8]) === 2 && substr($zipHeaderBytes, 10, 2) === "\x01\x00" && field($zipHeader, 'Version') === 2
  && sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($zipHeaderBytes, 72, 48), substr($zipHeaderBytes, 0, 48), substr($zipHeaderBytes, 48, 24), $zipKey) === $zipFileKey
  && sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($zipHeaderBytes, 72, 48), substr($zipHeaderBytes, 0, 10)."\x01\x01".substr($zipHeaderBytes, 12, 36), substr($zipHeaderBytes, 48, 24), $zipKey) === FALSE
  && $badVersionMade === FALSE && $badVersionBytes === '' && $badVersionJudged === TRUE);
$reportText = someText(200000);
list ($reportWritten, $reportBytes, $reportFile) = compressText($reportText, $zipKey, $zipId);
$wrongZipRanges = array();
foreach (array(array(0, 0), array(0, 65535), array(65535, 65536), array(65536, 65536), array(1000, 150000), array(131071, 131072), array(199999, 199999), array(196608, 199999), array(0, 199999)) as $range) {
  list ($rangeWasDecrypted, $rangeBytes, $rangeText) = decryptText($reportFile, $zipKey, $zipId, $range[0], $range[1]);
  if (!$rangeWasDecrypted or $rangeBytes !== $range[1] - $range[0] + 1 or $rangeText !== substr($reportText, $range[0], $range[1] - $range[0] + 1)) $wrongZipRanges[] = $range[0].'-'.$range[1]; }
check('every range of a compressed file is decrypted exactly, as at version 1', $reportWritten === TRUE && $wrongZipRanges === array(), implode(' ', $wrongZipRanges));
$reportChunks = 4;
$reportIndex = strlen($reportFile) - 16 - 8 * $reportChunks;
list ($middleState) = classifyText(flipByte($reportFile, $reportIndex + 8 + 1), array($zipId));
list ($middleFirst, $middleFirstBytes, $middleFirstText) = decryptText(flipByte($reportFile, $reportIndex + 8 + 1), $zipKey, $zipId, 0, 65535);
list ($middleWhole) = decryptText(flipByte($reportFile, $reportIndex + 8 + 1), $zipKey, $zipId, 0, 199999);
list ($lastEntryState) = classifyText(flipByte($reportFile, $reportIndex + 3 * 8), array($zipId));
list ($footerState) = classifyText(flipByte($reportFile, strlen($reportFile) - 8), array($zipId));
list ($magicState) = classifyText(flipByte($reportFile, strlen($reportFile) - 16), array($zipId));
list ($cutState) = classifyText(substr($reportFile, 0, -1), array($zipId));
list ($longState) = classifyText($reportFile."\x00", array($zipId));
list ($methodState) = classifyText(substr($reportFile, 0, 10)."\x02".substr($reportFile, 11), array($zipId));
list ($dictionaryState) = classifyText(substr($reportFile, 0, 11)."\x01".substr($reportFile, 12), array($zipId));
check('an entry of the index that was changed leaves a file taken for encrypted, & the chunk it names, & so the whole, does not open, & the chunk before it still does',
  $middleState === 'encrypted' && $middleFirst === TRUE && $middleFirstText === substr($reportText, 0, 65536) && $middleWhole === FALSE);
check('a last entry, a count or a footer that was changed, & a file cut short or added to, are damaged, & a header naming another method or a dictionary is not in the format',
  $lastEntryState === 'damaged' && $footerState === 'damaged' && $magicState === 'damaged' && $cutState === 'damaged' && $longState === 'damaged' && $methodState === 'plain' && $dictionaryState === 'plain',
  $lastEntryState.' '.$footerState.' '.$magicState.' '.$cutState.' '.$longState.' '.$methodState.' '.$dictionaryState);
$craftText = someText(5000);
$markTwo = readsBack(sealedOneChunk("\x02".$craftText, 5000, $zipKey, $zipId), $zipKey, $zipId, 5000);
$longer = readsBack(sealedOneChunk("\x01".gzdeflate($craftText.'!', 6), 5000, $zipKey, $zipId), $zipKey, $zipId, 5000);
$shorter = readsBack(sealedOneChunk("\x01".gzdeflate(substr($craftText, 0, 4999), 6), 5000, $zipKey, $zipId), $zipKey, $zipId, 5000);
$keptShort = readsBack(sealedOneChunk("\x00".substr($craftText, 0, 4999), 5000, $zipKey, $zipId), $zipKey, $zipId, 5000);
$noMark = readsBack(sealedOneChunk('', 5000, $zipKey, $zipId), $zipKey, $zipId, 5000);
$notDeflate = readsBack(sealedOneChunk("\x01".'this is not deflate at all', 5000, $zipKey, $zipId), $zipKey, $zipId, 5000);
$keptWhole = readsBack(sealedOneChunk("\x00".$craftText, 5000, $zipKey, $zipId), $zipKey, $zipId, 5000);
$deflatedWhole = readsBack(sealedOneChunk("\x01".gzdeflate($craftText, 9), 5000, $zipKey, $zipId), $zipKey, $zipId, 5000);
check('a chunk that opens & bears a mark but 0 or 1, or what is not raw deflate, or that does not hold exactly its length once read, hands on nothing, & one that does is read at any level',
  $markTwo === array('encrypted', FALSE, '') && $longer === array('encrypted', FALSE, '') && $shorter === array('encrypted', FALSE, '') && $keptShort === array('encrypted', FALSE, '')
  && $notDeflate === array('encrypted', FALSE, '') && $keptWhole === array('encrypted', TRUE, $craftText) && $deflatedWhole === array('encrypted', TRUE, $craftText),
  json_encode(array($markTwo[1], $longer[1], $shorter[1], $keptShort[1], $notDeflate[1], $keptWhole[1], $deflatedWhole[1])));
check('a chunk too short to hold a mark leaves its file damaged, because its index says it takes less than a mark & a seal', $noMark === array('damaged', FALSE, ''), json_encode($noMark));
check('what a chunk keeps is read only where its mark is 0 or 1 & it holds exactly the length asked for, & nothing else is handed back',
  openChunkBody("\x00abc", 3) === array(TRUE, 'abc') && openChunkBody("\x00abc", 4) === array(FALSE, '') && openChunkBody("\x00abc", 2) === array(FALSE, '')
  && openChunkBody("\x01".gzdeflate('abcd', 6), 4) === array(TRUE, 'abcd') && openChunkBody("\x01".gzdeflate('abcde', 6), 4) === array(FALSE, '')
  && openChunkBody("\x01".gzdeflate('abc', 6), 4) === array(FALSE, '') && openChunkBody("\x02abc", 3) === array(FALSE, '') && openChunkBody('', 3) === array(FALSE, '')
  && openChunkBody("\x00", 0) === array(FALSE, '') && openChunkBody(NULL, 3) === array(FALSE, ''));
// Entries of 40, 60 & 50, at 200, where an index whose chunks take 50 or 70 bytes would begin.
$placeHandle = memoryHandle(str_repeat("\x00", 200).pack('P', 40).pack('P', 60).pack('P', 50));
check('a chunk is placed only where its index has it begin where the one before ends, take a mark & a seal at least, & end within what the chunks take',
  compressedChunkPlace($placeHandle, array('Table' => 200, 'Stored' => 50), 0) === array(128, 40) && compressedChunkPlace($placeHandle, array('Table' => 200, 'Stored' => 50), 1) === array(0, 0)
  && compressedChunkPlace($placeHandle, array('Table' => 200, 'Stored' => 70), 1) === array(168, 20) && compressedChunkPlace($placeHandle, array('Table' => 200, 'Stored' => 70), 2) === array(0, 0)
  && compressedChunkPlace($placeHandle, array('Table' => 200, 'Stored' => 70), 3) === array(0, 0) && compressedChunkPlace($placeHandle, array('Table' => 100, 'Stored' => 70), 0) === array(0, 0)
  && compressedChunkPlace($placeHandle, array('Table' => 200, 'Stored' => 70), -1) === array(0, 0));
// 16 MiB of zeros deflates to about 16 KiB, which a file of one whole chunk may hold.
$bombBody = "\x01".gzdeflate(str_repeat("\x00", 16 << 20), 9);
// The peak is begun again where PHP can, from 8.2, so making the bomb above is not counted as reading it.
if (function_exists('memory_reset_peak_usage')) memory_reset_peak_usage();
$memoryBefore = memory_get_peak_usage(TRUE);
$bomb = readsBack(sealedOneChunk($bombBody, 65536, $zipKey, $zipId), $zipKey, $zipId, 65536);
check('a chunk that would inflate to 16 MiB is inflated little further than a chunk holds, & hands on nothing', $bomb === array('encrypted', FALSE, '') && memory_get_peak_usage(TRUE) - $memoryBefore < (4 << 20),
  (string)(memory_get_peak_usage(TRUE) - $memoryBefore));
list ($nothingHeaderMade, $nothingHeaderBytes, $nothingHeader, $nothingFileKey) = makeEncryptionHeaderAt(0, $zipKey, $zipId, 2);
$nothingSealed = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt("\x00", sodium_crypto_generichash($nothingHeaderBytes, '', 32)."\x01", substr($nothingHeaderBytes, 32, 16).pack('P', 0), $nothingFileKey);
list ($nothingState) = classifyText($nothingHeaderBytes.$nothingSealed.pack('P', strlen($nothingSealed)).'HRPINDEX'.pack('P', 1), array($zipId));
check('a file of version 2 that names a length of nothing, which the core never writes, is damaged', $nothingHeaderMade === TRUE && $nothingState === 'damaged', $nothingState);
// A compressed file encrypted again under another key, uncompressed & compressed, & a file of version 1 compressed as it is encrypted again.
$movedKey = random_bytes(32);
$movedId = dataKeyId($movedKey);
list ($plainAgain, $plainAgainFile) = encryptAgainText($reportFile, $zipKey, $zipId, $movedKey, $movedId, FALSE);
list ($zipAgain, $zipAgainFile, $zipAgainCompressed) = encryptAgainText($reportFile, $zipKey, $zipId, $movedKey, $movedId, TRUE);
list ($versionOneFile) = array(encryptText($reportText, $zipKey, $zipId)[2]);
list ($oneToTwo, $oneToTwoFile, $oneToTwoCompressed) = encryptAgainText($versionOneFile, $zipKey, $zipId, $movedKey, $movedId, TRUE);
check('a compressed file encrypted again is written uncompressed, or compressed, under the new key, & a file of version 1 is compressed as it is encrypted again, each opened here alone',
  $plainAgain === TRUE && strlen($plainAgainFile) === encryptedFileBytes(200000) && openIndependently($plainAgainFile, $movedKey) === $reportText
  && $zipAgain === TRUE && $zipAgainCompressed === TRUE && openCompressedIndependently($zipAgainFile, $movedKey)[0] === $reportText && openCompressedIndependently($zipAgainFile, $zipKey)[0] === NULL
  && $oneToTwo === TRUE && $oneToTwoCompressed === TRUE && openCompressedIndependently($oneToTwoFile, $movedKey)[0] === $reportText);
// A compressed file that holds more than it was taken for when it was classified, or whose footer changed after, is never encrypted again.
$longerZipHandle = memoryHandle($reportFile.'x');
list ($longerZipState, $longerZipHeader) = classifyEncryptedFile($longerZipHandle, strlen($reportFile), array($zipId));
list ($longerZipOpened, $longerZipKey) = openFileKey($longerZipHeader, $zipKey, $zipId);
list ($longerZipMoved) = recompressFileStream($longerZipHandle, $longerZipHeader, $longerZipKey, fopen('php://memory', 'w+b'), $movedKey, $movedId);
list ($longerUnzipMoved) = reencryptFileStream($longerZipHandle, $longerZipHeader, $longerZipKey, fopen('php://memory', 'w+b'), $movedKey, $movedId);
$footerZipHandle = memoryHandle($reportFile);
list ($footerZipState, $footerZipHeader) = classifyEncryptedFile($footerZipHandle, strlen($reportFile), array($zipId));
list ($footerZipOpened, $footerZipKey) = openFileKey($footerZipHeader, $zipKey, $zipId);
if (fseek($footerZipHandle, strlen($reportFile) - 1) !== 0 or fwrite($footerZipHandle, chr(ord(substr($reportFile, -1)) ^ 0x01)) !== 1) testStop('A footer in memory could not be changed.');
list ($footerZipMoved) = recompressFileStream($footerZipHandle, $footerZipHeader, $footerZipKey, fopen('php://memory', 'w+b'), $movedKey, $movedId);
check('a compressed file that holds more than it was taken for, or whose footer changed after it was, is never encrypted again, compressed or not',
  $longerZipState === 'encrypted' && $longerZipOpened === TRUE && $longerZipMoved === FALSE && $longerUnzipMoved === FALSE && $footerZipState === 'encrypted' && $footerZipOpened === TRUE
  && $footerZipMoved === FALSE);
// Without zlib: the functions that ask for it are lifted into a namespace where the question is answered no.
liftFunctionsInto('nozlib', $encryptionCoreFile, array('compressFileStream', 'writeEncryptedStream', 'readEncryptedChunk', 'openChunkBody'), array());
standInFor('nozlib', array('compressionIsAvailable'));
setHooks(array('compressionIsAvailable' => function ($arguments) { return array('answer', FALSE); }));
$withoutSource = memoryHandle($reportText);
$withoutTarget = fopen('php://memory', 'w+b');
list ($withoutWritten, $withoutBytes, $withoutJudged, $withoutCompressed) = \nozlib\compressFileStream($withoutSource, 200000, $withoutTarget, $zipKey, $zipId);
$reportHandle = memoryHandle($reportFile);
list ($reportState, $reportHeader) = classifyEncryptedFile($reportHandle, strlen($reportFile), array($zipId));
list ($reportKeyOpened, $reportFileKey) = openFileKey($reportHeader, $zipKey, $zipId);
list ($withoutRead) = \nozlib\readEncryptedChunk($reportHandle, $reportHeader, $reportFileKey, 0);
$noiseHandle = memoryHandle($noiseFile);
list ($noiseState, $noiseHeader) = classifyEncryptedFile($noiseHandle, strlen($noiseFile), array($zipId));
list ($noiseKeyOpened, $noiseFileKey) = openFileKey($noiseHeader, $zipKey, $zipId);
list ($keptRead, $keptChunk) = \nozlib\readEncryptedChunk($noiseHandle, $noiseHeader, $noiseFileKey, 0);
setHooks(array());
check('without zlib a file asked to be compressed is written at version 1, a deflated chunk is never read, & a chunk kept as it was still is',
  $withoutWritten === TRUE && $withoutJudged === TRUE && $withoutCompressed === FALSE && $withoutBytes === encryptedFileBytes(200000) && $withoutRead === FALSE && $keptRead === TRUE
  && $keptChunk === substr($noiseText, 0, 65536));

check('nothing was ever logged as an error by the core', count(preg_grep('/^ERROR!!! /', $TestLog)) === 0, implode("\n", $TestLog));

finish('test_encryption');
