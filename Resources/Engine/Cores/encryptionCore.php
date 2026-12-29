<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProprietary Engine, Copyright on 11/28/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / File Information ...
// / v5.1.7.
// / The Encryption Core, one of the Engine's cores, from v5.1.0.
// / It encrypts what the Storage Core keeps in a library an administrator puts at the install level or the user level, & decrypts it as it is read.
// / A file is encrypted in chunks of 64 KiB, each sealed with XChaCha20-Poly1305 on its own, so any part of a file can be read &
// / checked without the rest, & a Range request opens only the chunks it asks for.
// / Each file has a random key of its own, sealed in the file's header by the installation's data key. The data key is a file of its
// / own in Secrets beside the install secret, & is never the install secret, so rotating or replacing that secret leaves every file
// / readable. Every function it seals & opens with is PHP's sodium extension's, which the Engine's half of the dependency manifest names.
// / From v5.1.0 it keeps each user's own key too, for a library at the user level. A file's key is sealed by that key in the
// / same header, which names it in the same way, so the format is the same. A user's key is wrapped under their password with Argon2id,
// / under the key a sign in's page holds for as long as it is signed in, & under their recovery key, an X25519 key pair whose secret
// / half only the user keeps, where they made one. reencryptFileStream() moves a file from the data key to a user's key, a chunk at a time.
// / From v5.1.7 a file may be written compressed, as the format's second version, where the Storage Core asks for it.
// / Each chunk is compressed on its own with PHP's zlib, before it is sealed, & an index after the last chunk says where each begins, so a
// / Range request still opens only the chunks it asks for. compressFileStream() & recompressFileStream() write it, & every function that
// / reads a file reads either version.
// / The application pins it exactly via $RequiredEncryptionCoreVersion. The Engine loads it with loadEncryptionCore() wherever a library
// / or a file needs it, & -fp loads it to make the data key.
// / Error block 53000 through 53019 is reserved for the Encryption Core.
// / See Documentation/ABOUT_ENCRYPTION.txt.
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
$EncryptionCoreVersion = 'v5.1.7';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to describe the format every encrypted file is written in.
// / Accepts nothing. Returns the format, keyed by what each value is.
// / Magic opens every encrypted file. Version is the format's, & Domain says which key seals each file's key, 1 being the
// / installation's data key. A file is a header of HeaderBytes, then its chunks, each ChunkBytes of what was stored, the last fewer
// / or none, & each followed by a seal of TagBytes. A file's own key is SealedBytes once it is sealed in its header.
// / From v5.1.7 a file may be written as CompressedVersion, whose header names Method, the way each chunk was compressed,
// / which is 1 for raw deflate, & no dictionary. Each chunk is MarkBytes saying how it is kept, 0 as it was & 1 deflated at Level, then
// / what it keeps, sealed as one. After the last chunk an index holds EntryBytes for each, where it ends, counted from the end of the
// / header, & then FooterBytes, IndexMagic & the count of chunks.
function encryptionFormat() {
  // / Set variables.
  $EncryptionFormat = array();
  $EncryptionFormat = array('Magic' => 'HRPCRYPT', 'Version' => 1, 'Domain' => 1, 'HeaderBytes' => 128, 'ChunkBytes' => 65536, 'TagBytes' => 16, 'SealedBytes' => 48,
    'CompressedVersion' => 2, 'Method' => 1, 'Level' => 6, 'MarkBytes' => 1, 'EntryBytes' => 8, 'FooterBytes' => 16, 'IndexMagic' => 'HRPINDEX');
  return $EncryptionFormat; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this PHP can encrypt & decrypt as this core does.
// / Accepts nothing. Returns TRUE where PHP's sodium extension is loaded & offers every function this core uses.
function encryptionIsAvailable() {
  // / Set variables.
  $EncryptionIsAvailable = FALSE;
  $EncryptionIsAvailable = (extension_loaded('sodium') && function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt')
    && function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_decrypt') && function_exists('sodium_crypto_generichash') && function_exists('sodium_memzero'));
  return $EncryptionIsAvailable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this PHP can compress & read back a compressed file as this core does, from v5.1.7.
// / Accepts nothing. Returns TRUE where PHP's zlib extension is loaded & offers raw deflate.
// / A file is compressed only where this is TRUE as it is written, & one that was cannot be read where it is FALSE.
function compressionIsAvailable() {
  // / Set variables.
  $CompressionIsAvailable = FALSE;
  $CompressionIsAvailable = (extension_loaded('zlib') && function_exists('gzdeflate') && function_exists('gzinflate') && defined('ZLIB_ENCODING_RAW'));
  return $CompressionIsAvailable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a level an administrator gave a library is one this core knows.
// / Accepts the level. Returns TRUE for none, install & user.
// / None keeps a library's files as they are stored. Install encrypts each with a key of its own, sealed by the installation's data key.
// / User, from v5.1.0, seals each file's key with a key of the user's own, which only their password or their recovery key
// / opens, so a copy of the data location & the installation together opens nothing a user has not signed in to open.
function encryptionLevelIsUsable($encryptionLevel) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LevelIsUsable = FALSE;
  $LevelIsUsable = ($encryptionLevel === 'none' or $encryptionLevel === 'install' or $encryptionLevel === 'user');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionLevel);
  return $LevelIsUsable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this PHP can keep a user's keys as this core does, from v5.1.0.
// / Accepts nothing. Returns TRUE where every sodium function a user's key needs is here, as well as every one encryptionIsAvailable()
// / names.
// / A user's key is opened by Argon2id from their password, & sealed for their recovery key to an X25519 public key, so a key made after
// / the recovery key was written down is sealed for it too, without it.
function userKeysAreAvailable() {
  // / Set variables.
  $KeysAreAvailable = FALSE;
  $KeysAreAvailable = (encryptionIsAvailable() && function_exists('sodium_crypto_pwhash') && defined('SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13')
    && defined('SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE') && defined('SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE') && function_exists('sodium_crypto_box_seal')
    && function_exists('sodium_crypto_box_seal_open') && function_exists('sodium_crypto_box_keypair_from_secretkey_and_publickey') && function_exists('sodium_crypto_scalarmult_base'));
  return $KeysAreAvailable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to shred a buffer of bytes this core is done with, the moment it is done with it.
// / Accepts the buffer, as the caller's own variable. Returns TRUE once the variable holds nothing.
// / A chunk is 64 KiB, & several are let go for every chunk of every file read or written, so the byte by byte loop of
// / purgeSensitiveMemory() would cost twelve times what the encryption costs. sodium_memzero() overwrites the buffer in place in one
// / call where nothing else holds it, & leaves the variable empty, so the purge each function ends with finds nothing left to do.
// / A buffer another variable still holds is not overwritten, because that variable still needs it, & is shredded where it is let go.
// / The purge would only copy it to overwrite the copy. Anything but a string is handed to redeclare(), which purges it as usual.
function shredEncryptionBytes(&$sensitiveBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BytesAreShredded = FALSE;
  $shredError = NULL;
  if (is_string($sensitiveBytes) && function_exists('sodium_memzero')) {
    try { sodium_memzero($sensitiveBytes); }
    catch (Throwable $shredError) { $BytesAreShredded = FALSE; } }
  if ($sensitiveBytes !== NULL) redeclare($sensitiveBytes, NULL);
  $BytesAreShredded = ($sensitiveBytes === NULL);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / The buffer is the caller's own variable, & is emptied above rather than purged.
  purgeSensitiveMemory($EnableMemoryProtection, $shredError);
  return $BytesAreShredded; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a count as the eight bytes a header & a nonce hold it in, least significant first.
// / Accepts the count. Returns the eight bytes, or an empty string where it is not a whole number of 0 or more.
// / A PHP that holds integers in 32 bits writes the four bytes it can hold & four zeros, which is the same count.
function encryptionCountBytes($byteCount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CountBytes = '';
  if (is_int($byteCount) && $byteCount >= 0) $CountBytes = (PHP_INT_SIZE >= 8) ? pack('P', $byteCount) : pack('V', $byteCount)."\x00\x00\x00\x00";
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $byteCount);
  return $CountBytes; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a count from the eight bytes a header holds it in.
// / Accepts the eight bytes. Returns whether it is a count PHP can hold & the count, in that order.
// / A count too large for a PHP integer, or for a PHP that holds integers in 32 bits, is not one, so no length is ever misread.
function encryptionBytesCount($countBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $CountIsUsable = FALSE;
  $ByteCount = 0;
  $unpackedCount = array();
  if (is_string($countBytes) && strlen($countBytes) === 8) {
    if (PHP_INT_SIZE >= 8) $unpackedCount = unpack('P', $countBytes);
    else if (substr($countBytes, 4, 4) === "\x00\x00\x00\x00") $unpackedCount = unpack('V', substr($countBytes, 0, 4)); }
  if (is_array($unpackedCount) && isset($unpackedCount[1]) && is_int($unpackedCount[1]) && $unpackedCount[1] >= 0) {
    $CountIsUsable = TRUE;
    $ByteCount = $unpackedCount[1]; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $unpackedCount, $countBytes);
  return array($CountIsUsable, $ByteCount); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say how many bytes a file of some length takes once it is encrypted.
// / Accepts the length. Returns the bytes, or -1 where a file of that length cannot be encrypted.
// / A file is its header, what was stored, & one seal for each chunk. A file of nothing still has one chunk, sealed as the last, so
// / a file cut down to its header is never taken for an empty one. A length past half of what PHP can hold is refused, so nothing
// / here can overflow.
function encryptedFileBytes($plainBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $EncryptedBytes = -1;
  $encryptionFormat = array();
  $chunkCount = 0;
  $encryptionFormat = encryptionFormat();
  if (is_int($plainBytes) && $plainBytes >= 0 && $plainBytes <= intdiv(PHP_INT_MAX, 2)) {
    $chunkCount = max(1, intdiv($plainBytes + $encryptionFormat['ChunkBytes'] - 1, $encryptionFormat['ChunkBytes']));
    $EncryptedBytes = $encryptionFormat['HeaderBytes'] + $plainBytes + $chunkCount * $encryptionFormat['TagBytes']; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $chunkCount, $plainBytes);
  return $EncryptedBytes; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say the most a file of some length can take once it is written compressed, from v5.1.7.
// / Accepts the length. Returns the bytes, or -1 where a file of that length cannot be encrypted.
// / It is what a file takes where no chunk shrank, each kept as it was beside its mark, its seal & its entry in the index, & the
// / index's footer. It is more than encryptedFileBytes() says, so a write that may be compressed is measured with it, & a write
// / that is not compressed takes less. A file is compressed only where its first chunk shrinks, so few ever take this much.
function compressedFileBytesAtMost($plainBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $MostBytes = -1;
  $encryptionFormat = array();
  $chunkCount = 0;
  $encryptionFormat = encryptionFormat();
  if (encryptedFileBytes($plainBytes) > 0) {
    $chunkCount = max(1, intdiv($plainBytes + $encryptionFormat['ChunkBytes'] - 1, $encryptionFormat['ChunkBytes']));
    $MostBytes = encryptedFileBytes($plainBytes) + $chunkCount * ($encryptionFormat['MarkBytes'] + $encryptionFormat['EntryBytes']) + $encryptionFormat['FooterBytes']; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $chunkCount, $plainBytes);
  return $MostBytes; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read exactly some bytes from an open handle, or fewer only where it ends.
// / Accepts the handle & the bytes. Returns what was read.
// / One fread() may hand back less than was asked for, so it is asked again until what was read is whole, the handle ends, or it
// / gives nothing.
function readEncryptionBytes($fileHandle, $byteCount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReadBytes = '';
  $readPart = '';
  $bytesLeft = 0;
  $bytesLeft = is_int($byteCount) ? max(0, $byteCount) : 0;
  while (is_resource($fileHandle) && $bytesLeft > 0) {
    shredEncryptionBytes($readPart);
    $readPart = @fread($fileHandle, $bytesLeft);
    if (!is_string($readPart) or $readPart === '') break;
    $ReadBytes .= $readPart;
    $bytesLeft -= strlen($readPart); }
  shredEncryptionBytes($readPart);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ReadBytes is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $readPart, $bytesLeft, $fileHandle, $byteCount);
  return $ReadBytes; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name a data key by the identifier every file it seals carries.
// / Accepts the key. Returns sixteen hexadecimal digits, or an empty string where the key is not 32 bytes.
// / The identifier is made from the key with BLAKE2b, keyed by it, so it says which key a file needs & nothing of the key, & a key
// / damaged since it was made no longer matches the identifier written beside it.
function dataKeyId($dataKey) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyId = '';
  $keyHash = '';
  $hashError = NULL;
  if (is_string($dataKey) && strlen($dataKey) === 32 && encryptionIsAvailable()) {
    try { $keyHash = sodium_crypto_generichash('HRProprietary data key identifier 1', $dataKey, 16); }
    catch (Throwable $hashError) { $keyHash = ''; } }
  if (is_string($keyHash) && strlen($keyHash) === 16) $KeyId = bin2hex(substr($keyHash, 0, 8));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyId is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $keyHash, $hashError, $dataKey);
  return $KeyId; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe a header's raw bytes as this core reads them.
// / Accepts the header's bytes & the length it names. Returns whether it was described & the header, keyed by what each value is,
// / in that order.
// / Hash is the header's BLAKE2b-256, which every chunk is bound to, so a chunk opens only under the header it was sealed with.
// / Bound is every byte the file's sealed key is bound to, which is everything before the nonce that sealed it.
// / From v5.1.7 Version is the format's version the header names, 1, or 2 where the file is compressed. What reads the file
// / adds where a compressed file's index begins, as Table, & the bytes its chunks take, as Stored.
function describeEncryptionHeader($headerBytes, $plainBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HeaderWasDescribed = FALSE;
  $EncryptionHeader = array();
  $encryptionFormat = array();
  $headerHash = '';
  $hashError = NULL;
  $encryptionFormat = encryptionFormat();
  if (is_string($headerBytes) && strlen($headerBytes) === $encryptionFormat['HeaderBytes'] && is_int($plainBytes) && $plainBytes >= 0) {
    try { $headerHash = sodium_crypto_generichash($headerBytes, '', 32); }
    catch (Throwable $hashError) { $headerHash = ''; } }
  if (is_string($headerHash) && strlen($headerHash) === 32) {
    $EncryptionHeader = array('Length' => $plainBytes, 'Version' => ord($headerBytes[8]), 'KeyId' => bin2hex(substr($headerBytes, 24, 8)), 'Prefix' => substr($headerBytes, 32, 16),
      'Bound' => substr($headerBytes, 0, 48), 'WrapNonce' => substr($headerBytes, 48, 24), 'SealedKey' => substr($headerBytes, 72, $encryptionFormat['SealedBytes']),
      'Hash' => $headerHash, 'Chunks' => max(1, intdiv($plainBytes + $encryptionFormat['ChunkBytes'] - 1, $encryptionFormat['ChunkBytes'])));
    $HeaderWasDescribed = TRUE; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $HeaderWasDescribed & $EncryptionHeader are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $headerHash, $hashError, $headerBytes, $plainBytes);
  return array($HeaderWasDescribed, $EncryptionHeader); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write the header of a file about to be encrypted, & to choose the key its chunks are sealed with.
// / Accepts the length of what is stored, the data key & its identifier. Returns whether it was made, the header's bytes, the header
// / as describeEncryptionHeader() describes it & the file's key, in that order.
// / The file's key & the prefix of every chunk's nonce are random. The key is sealed in the header by the data key, with every byte
// / before it bound to the seal, so a header whose length, prefix or key identifier was changed opens no key at all.
// / From v5.1.7 it writes the first version of the format, as it always did, through makeEncryptionHeaderAt().
// / Returns a sanity check, because makeEncryptionHeaderAt() does. The header is whole & the file's key is 32 bytes where it was made.
function makeEncryptionHeader($plainBytes, $dataKey, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HeaderWasMade = $HeaderIsJudged = FALSE;
  $HeaderBytes = $FileKey = '';
  $EncryptionHeader = array();
  $encryptionFormat = array();
  $encryptionFormat = encryptionFormat();
  list ($HeaderWasMade, $HeaderBytes, $EncryptionHeader, $FileKey, $HeaderIsJudged) = makeEncryptionHeaderAt($plainBytes, $dataKey, $keyId, $encryptionFormat['Version']);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $HeaderWasMade, $HeaderBytes, $EncryptionHeader, $FileKey & $HeaderIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $plainBytes, $dataKey, $keyId);
  return array($HeaderWasMade, $HeaderBytes, $EncryptionHeader, $FileKey, $HeaderIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write the header of a file about to be encrypted at one version of the format, & to choose the key its chunks are
// / sealed with, from v5.1.7.
// / Accepts the length of what is stored, the data key, its identifier & the version, 1, or 2 for a file written compressed. Returns
// / whether it was made, the header's bytes, the header as describeEncryptionHeader() describes it & the file's key, in that order.
// / It is the header makeEncryptionHeader() wrote before v5.1.7. At version 2 the two bytes after the domain name the method,
// / raw deflate, & no dictionary, & are bound to the file's sealed key with the rest, so a header changed to name another opens no key.
// / Returns a sanity check, because it is longer than 35 lines. The header is whole & the file's key is 32 bytes where it was made.
function makeEncryptionHeaderAt($plainBytes, $dataKey, $keyId, $formatVersion) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HeaderWasMade = $HeaderIsJudged = FALSE;
  $HeaderBytes = $FileKey = '';
  $EncryptionHeader = array();
  $encryptionFormat = array();
  $countBytes = $keyIdBytes = $boundBytes = $wrapNonce = $sealedKey = $methodBytes = '';
  $headerWasDescribed = $sealWasMade = FALSE;
  $sealError = NULL;
  $encryptionFormat = encryptionFormat();
  $countBytes = encryptionCountBytes($plainBytes);
  if ($formatVersion === $encryptionFormat['Version']) $methodBytes = "\x00\x00";
  else if ($formatVersion === $encryptionFormat['CompressedVersion']) $methodBytes = chr($encryptionFormat['Method'])."\x00";
  if (is_string($keyId) && preg_match('/^[a-f0-9]{16}$/D', $keyId) === 1) $keyIdBytes = (string)hex2bin($keyId);
  if ($methodBytes !== '' && $countBytes !== '' && strlen($keyIdBytes) === 8 && is_string($dataKey) && strlen($dataKey) === 32 && encryptedFileBytes($plainBytes) > 0 && encryptionIsAvailable()) {
    try {
      $FileKey = random_bytes(32);
      $boundBytes = $encryptionFormat['Magic'].chr($formatVersion).chr($encryptionFormat['Domain']).$methodBytes.pack('V', $encryptionFormat['ChunkBytes']).$countBytes.$keyIdBytes.random_bytes(16);
      $wrapNonce = random_bytes(24);
      $sealedKey = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($FileKey, $boundBytes, $wrapNonce, $dataKey);
      $sealWasMade = TRUE; }
    catch (Throwable $sealError) { $sealWasMade = FALSE; } }
  if ($sealWasMade && is_string($sealedKey) && strlen($sealedKey) === $encryptionFormat['SealedBytes']) $HeaderBytes = $boundBytes.$wrapNonce.$sealedKey.str_repeat("\x00", 8);
  if (strlen($HeaderBytes) === $encryptionFormat['HeaderBytes']) list ($headerWasDescribed, $EncryptionHeader) = describeEncryptionHeader($HeaderBytes, $plainBytes);
  $HeaderWasMade = $headerWasDescribed;
  if (!$HeaderWasMade) {
    purgeSensitiveMemory($EnableMemoryProtection, $FileKey, $HeaderBytes, $EncryptionHeader);
    $FileKey = $HeaderBytes = '';
    $EncryptionHeader = array(); }
  $HeaderIsJudged = ($HeaderWasMade === (strlen($HeaderBytes) === $encryptionFormat['HeaderBytes'] && strlen($FileKey) === 32 && isset($EncryptionHeader['Hash'])
    && ($EncryptionHeader['Version'] ?? 0) === $formatVersion));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $HeaderWasMade, $HeaderBytes, $EncryptionHeader, $FileKey & $HeaderIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $countBytes, $keyIdBytes, $boundBytes, $wrapNonce, $sealedKey, $methodBytes, $headerWasDescribed, $sealWasMade, $sealError, $plainBytes, $dataKey, $keyId, $formatVersion);
  return array($HeaderWasMade, $HeaderBytes, $EncryptionHeader, $FileKey, $HeaderIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the header of a file & say whether it is written in this core's format.
// / Accepts an open handle on the file, at any position, & the file's size. Returns what it is & its header, as describeEncryptionHeader()
// / describes it, in that order.
// / What it is is plain where it is not in this core's format, whole where it is & is exactly the size a file of the length it names
// / takes, & cut where it is in the format & is not that size, as a file cut short or added to is. A header is in the format only
// / where its magic, its version, its domain & its chunk size are this core's & every byte it keeps for later is zero. The header
// / of a cut file carries its key's identifier alone, & a length too large to hold is a cut file.
// / From v5.1.7 a header may name the compressed version, with raw deflate & no dictionary, & such a file is whole where
// / readCompressedIndex() finds its index whole & it holds at least one byte, & is described with Table & Stored as well.
function readEncryptionHeader($fileHandle, $fileBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HeaderState = 'plain';
  $EncryptionHeader = array();
  $encryptionFormat = $chunkBytes = array();
  $headerBytes = $methodBytes = '';
  $lengthIsUsable = $headerWasDescribed = $indexIsWhole = FALSE;
  $plainBytes = $formatVersion = $tableStart = $storedBytes = 0;
  $encryptionFormat = encryptionFormat();
  if (is_resource($fileHandle) && is_int($fileBytes) && $fileBytes >= $encryptionFormat['HeaderBytes'] && @fseek($fileHandle, 0) === 0)
    $headerBytes = readEncryptionBytes($fileHandle, $encryptionFormat['HeaderBytes']);
  if (strlen($headerBytes) === $encryptionFormat['HeaderBytes']) list ($chunkBytes, $formatVersion, $methodBytes) = array(unpack('V', substr($headerBytes, 12, 4)), ord($headerBytes[8]), substr($headerBytes, 10, 2));
  if (is_array($chunkBytes) && isset($chunkBytes[1]) && (int)$chunkBytes[1] === $encryptionFormat['ChunkBytes'] && substr($headerBytes, 0, 8) === $encryptionFormat['Magic']
    && (($formatVersion === $encryptionFormat['Version'] && $methodBytes === "\x00\x00") or ($formatVersion === $encryptionFormat['CompressedVersion'] && $methodBytes === chr($encryptionFormat['Method'])."\x00"))
    && ord($headerBytes[9]) === $encryptionFormat['Domain'] && substr($headerBytes, 120, 8) === str_repeat("\x00", 8)) {
    $HeaderState = 'cut';
    list ($lengthIsUsable, $plainBytes) = encryptionBytesCount(substr($headerBytes, 16, 8));
    if ($lengthIsUsable && $formatVersion === $encryptionFormat['CompressedVersion'] && $plainBytes > 0) list ($indexIsWhole, $tableStart, $storedBytes) = readCompressedIndex($fileHandle, $fileBytes, $plainBytes);
    if ($lengthIsUsable && (($formatVersion === $encryptionFormat['Version'] && encryptedFileBytes($plainBytes) === $fileBytes) or $indexIsWhole))
      list ($headerWasDescribed, $EncryptionHeader) = describeEncryptionHeader($headerBytes, $plainBytes);
    if ($headerWasDescribed && $indexIsWhole) list ($EncryptionHeader['Table'], $EncryptionHeader['Stored']) = array($tableStart, $storedBytes);
    if ($headerWasDescribed) $HeaderState = 'whole';
    else $EncryptionHeader = array('KeyId' => bin2hex(substr($headerBytes, 24, 8))); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $HeaderState & $EncryptionHeader are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $chunkBytes, $headerBytes, $methodBytes, $lengthIsUsable, $headerWasDescribed, $indexIsWhole, $plainBytes, $formatVersion, $tableStart, $storedBytes, $fileHandle, $fileBytes);
  return array($HeaderState, $EncryptionHeader); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether the index a compressed file ends with is whole, from v5.1.7.
// / Accepts an open handle on the file, at any position, the file's size & the length its header names. Returns whether it is whole,
// / where its index begins & the bytes its chunks take, in that order.
// / A file of a length holds one entry in its index for each chunk, so where its index begins is known from its size alone. It is whole
// / where its footer is IndexMagic & the count of its chunks, its last entry says its chunks end where its index begins, & its chunks
// / take no less than a mark & a seal for each, & no more than that & the length, so nothing a file of that length could not hold is
// / ever read. Each entry before the last is judged as its chunk is read.
function readCompressedIndex($fileHandle, $fileBytes, $plainBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $IndexIsWhole = FALSE;
  $TableStart = $StoredBytes = 0;
  $encryptionFormat = array();
  $tailBytes = '';
  $endIsUsable = $countIsUsable = FALSE;
  $chunkCount = $lastEnd = $footerCount = $chunkOverhead = 0;
  $encryptionFormat = encryptionFormat();
  if (is_resource($fileHandle) && is_int($fileBytes) && is_int($plainBytes) && $plainBytes > 0 && encryptedFileBytes($plainBytes) > 0) {
    $chunkCount = intdiv($plainBytes + $encryptionFormat['ChunkBytes'] - 1, $encryptionFormat['ChunkBytes']);
    $chunkOverhead = $encryptionFormat['MarkBytes'] + $encryptionFormat['TagBytes'];
    $TableStart = $fileBytes - $encryptionFormat['FooterBytes'] - $chunkCount * $encryptionFormat['EntryBytes'];
    $StoredBytes = $TableStart - $encryptionFormat['HeaderBytes'];
    if ($StoredBytes >= $chunkCount * $chunkOverhead && $StoredBytes <= $plainBytes + $chunkCount * $chunkOverhead && @fseek($fileHandle, $TableStart + ($chunkCount - 1) * $encryptionFormat['EntryBytes']) === 0)
      $tailBytes = readEncryptionBytes($fileHandle, $encryptionFormat['EntryBytes'] + $encryptionFormat['FooterBytes']);
    if (strlen($tailBytes) === $encryptionFormat['EntryBytes'] + $encryptionFormat['FooterBytes'] && substr($tailBytes, 8, 8) === $encryptionFormat['IndexMagic']) {
      list ($endIsUsable, $lastEnd) = encryptionBytesCount(substr($tailBytes, 0, 8));
      list ($countIsUsable, $footerCount) = encryptionBytesCount(substr($tailBytes, 16, 8)); }
    $IndexIsWhole = ($endIsUsable && $countIsUsable && $lastEnd === $StoredBytes && $footerCount === $chunkCount); }
  if (!$IndexIsWhole) list ($TableStart, $StoredBytes) = array(0, 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $IndexIsWhole, $TableStart & $StoredBytes are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $tailBytes, $endIsUsable, $countIsUsable, $chunkCount, $lastEnd, $footerCount, $chunkOverhead, $fileHandle, $fileBytes, $plainBytes);
  return array($IndexIsWhole, $TableStart, $StoredBytes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether a stored file is one this installation encrypted.
// / Accepts an open handle on the file, its size & the identifiers of the data keys its library records. Returns what it is & its
// / header, in that order.
// / What it is is encrypted where its header is whole & names a key the library records, damaged where its header names one & the
// / file is not the size it says, & plain otherwise. A file a user stored that happens to look like one, or one another installation
// / encrypted, names a key no library here records, so it is read & sent as exactly what was stored.
function classifyEncryptedFile($fileHandle, $fileBytes, $knownKeyIds) {
  // / Set variables.
  global $EnableMemoryProtection;
  $FileState = 'plain';
  $EncryptionHeader = array();
  $headerState = '';
  $keyIsKnown = FALSE;
  list ($headerState, $EncryptionHeader) = readEncryptionHeader($fileHandle, $fileBytes);
  $keyIsKnown = (is_array($knownKeyIds) && isset($EncryptionHeader['KeyId']) && in_array($EncryptionHeader['KeyId'], $knownKeyIds, TRUE));
  if ($keyIsKnown && $headerState === 'whole') $FileState = 'encrypted';
  else if ($keyIsKnown && $headerState === 'cut') $FileState = 'damaged';
  if ($FileState === 'plain') {
    purgeSensitiveMemory($EnableMemoryProtection, $EncryptionHeader);
    $EncryptionHeader = array(); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $FileState & $EncryptionHeader are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $headerState, $keyIsKnown, $fileHandle, $fileBytes, $knownKeyIds);
  return array($FileState, $EncryptionHeader); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open the key a file's chunks are sealed with.
// / Accepts the file's header, the data key & its identifier. Returns whether it was opened, the file's key & what was wrong, in that
// / order. What was wrong is other-key where another data key sealed it, & damaged where the seal does not open, because the header
// / was changed. It is empty where the key was opened.
function openFileKey($encryptionHeader, $dataKey, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyWasOpened = FALSE;
  $FileKey = '';
  $OpenFinding = 'damaged';
  $openError = NULL;
  if (!is_array($encryptionHeader) or !isset($encryptionHeader['KeyId'], $encryptionHeader['SealedKey'], $encryptionHeader['Bound'], $encryptionHeader['WrapNonce'])) $OpenFinding = 'damaged';
  else if (!is_string($keyId) or $keyId === '' or $encryptionHeader['KeyId'] !== $keyId) $OpenFinding = 'other-key';
  else if (is_string($dataKey) && strlen($dataKey) === 32) {
    try { $FileKey = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($encryptionHeader['SealedKey'], $encryptionHeader['Bound'], $encryptionHeader['WrapNonce'], $dataKey); }
    catch (Throwable $openError) { $FileKey = FALSE; }
    $KeyWasOpened = (is_string($FileKey) && strlen($FileKey) === 32);
    if ($KeyWasOpened) $OpenFinding = ''; }
  if (!$KeyWasOpened) {
    purgeSensitiveMemory($EnableMemoryProtection, $FileKey);
    $FileKey = ''; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyWasOpened, $FileKey & $OpenFinding are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $openError, $encryptionHeader, $dataKey, $keyId);
  return array($KeyWasOpened, $FileKey, $OpenFinding); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to seal or open one chunk of a file.
// / Accepts whether to seal it, the chunk, its index, whether it is the file's last, the prefix of the file's nonces, the hash of
// / the file's header & the file's key. Returns whether it was sealed or opened & what that made, in that order.
// / Each chunk's nonce is the file's random prefix & the chunk's index, so a chunk moved anywhere else in its file does not open.
// / Each is bound to the whole header & to whether it is the last, so a file cut short at the end of a chunk, or given chunks it
// / never had, does not open either. A chunk that does not open makes nothing at all, so nothing changed is ever taken for what
// / was stored.
function cryptEncryptionChunk($sealChunk, $chunkBytes, $chunkIndex, $chunkIsLast, $noncePrefix, $headerHash, $fileKey) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ChunkWasCrypted = FALSE;
  $CryptedChunk = '';
  $indexBytes = $chunkNonce = $chunkBound = '';
  $cryptError = NULL;
  $indexBytes = encryptionCountBytes($chunkIndex);
  if ($indexBytes !== '' && is_string($chunkBytes) && is_string($noncePrefix) && strlen($noncePrefix) === 16 && is_string($headerHash) && strlen($headerHash) === 32
    && is_string($fileKey) && strlen($fileKey) === 32) {
    $chunkNonce = $noncePrefix.$indexBytes;
    $chunkBound = $headerHash.($chunkIsLast === TRUE ? "\x01" : "\x00");
    try {
      if ($sealChunk === TRUE) $CryptedChunk = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($chunkBytes, $chunkBound, $chunkNonce, $fileKey);
      else $CryptedChunk = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($chunkBytes, $chunkBound, $chunkNonce, $fileKey); }
    catch (Throwable $cryptError) { $CryptedChunk = FALSE; }
    $ChunkWasCrypted = is_string($CryptedChunk); }
  if (!$ChunkWasCrypted) $CryptedChunk = '';
  // / The chunk handed in is the caller's too, so it is let go here & shredded where the caller lets it go.
  shredEncryptionBytes($chunkBytes);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ChunkWasCrypted & $CryptedChunk are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $indexBytes, $chunkNonce, $chunkBound, $cryptError, $sealChunk, $chunkBytes, $chunkIndex, $chunkIsLast, $noncePrefix, $headerHash, $fileKey);
  return array($ChunkWasCrypted, $CryptedChunk); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to encrypt what an open handle holds into another, as this core writes every file.
// / Accepts the handle read from, the length it holds, the handle written to, the data key & its identifier.
// / Returns whether the whole file was written, how many bytes were & a sanity check, in that order.
// / The header is written first, then each chunk as it is read & sealed, so no more than one chunk is ever held at once. The handle
// / read from must give exactly the length named & nothing after it, or what was written is not taken for a whole file, so a file
// / that grew or shrank while it was read is never kept as though it were whole.
// / From v5.1.7 writeEncryptedStream() writes it, at the first version of the format, as this function did before.
// / Returns a sanity check, because writeEncryptedStream() does. The bytes written are what a file of that length takes where it is whole.
function encryptFileStream($sourceHandle, $plainBytes, $targetHandle, $dataKey, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StreamWasEncrypted = $StreamIsJudged = FALSE;
  $BytesWritten = 0;
  $streamWasCompressed = FALSE;
  list ($StreamWasEncrypted, $BytesWritten, $StreamIsJudged, $streamWasCompressed) = writeEncryptedStream($sourceHandle, array(), '', $plainBytes, $targetHandle, $dataKey, $keyId, FALSE);
  $StreamIsJudged = ($StreamIsJudged && !$streamWasCompressed && (!$StreamWasEncrypted or $BytesWritten === encryptedFileBytes($plainBytes)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $StreamWasEncrypted, $BytesWritten & $StreamIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $streamWasCompressed, $sourceHandle, $plainBytes, $targetHandle, $dataKey, $keyId);
  return array($StreamWasEncrypted, $BytesWritten, $StreamIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to encrypt what an open handle holds into another, compressing each chunk where that saves room, from v5.1.7.
// / Accepts the handle read from, the length it holds, the handle written to, the data key & its identifier.
// / Returns whether the whole file was written, how many bytes were, a sanity check & whether it was written compressed, in that order.
// / It is encryptFileStream() for a space that compresses what is written to it. writeEncryptedStream() writes the second version of
// / the format where the first chunk shrinks, & the first version, exactly as encryptFileStream() would, where it does not.
// / Returns a sanity check, because writeEncryptedStream() does. The bytes written are what the version written takes where it is whole.
function compressFileStream($sourceHandle, $plainBytes, $targetHandle, $dataKey, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StreamWasEncrypted = $StreamIsJudged = $StreamWasCompressed = FALSE;
  $BytesWritten = 0;
  list ($StreamWasEncrypted, $BytesWritten, $StreamIsJudged, $StreamWasCompressed) = writeEncryptedStream($sourceHandle, array(), '', $plainBytes, $targetHandle, $dataKey, $keyId, TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $StreamWasEncrypted, $BytesWritten, $StreamIsJudged & $StreamWasCompressed are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $sourceHandle, $plainBytes, $targetHandle, $dataKey, $keyId);
  return array($StreamWasEncrypted, $BytesWritten, $StreamIsJudged, $StreamWasCompressed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find where one chunk of a compressed file is kept, from its index, from v5.1.7.
// / Accepts the handle on the file, its header as readEncryptionHeader() describes it & the chunk's index. Returns where its sealed chunk
// / begins in the file & how many bytes it takes, in that order, or two zeros where its entries cannot be used.
// / The first chunk begins where the header ends, & each other where the chunk before it ends. A chunk takes no less than a mark & a
// / seal, no more than those & a whole chunk, & ends no further than Stored, so a damaged entry is never followed past what the file
// / holds, & a chunk read from the wrong place does not open.
function compressedChunkPlace($fileHandle, $encryptionHeader, $chunkIndex) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ChunkStart = $ChunkBytes = 0;
  $encryptionFormat = array();
  $entryBytes = '';
  $startIsUsable = $endIsUsable = FALSE;
  $tableStart = $storedBytes = $chunkBegins = $chunkEnds = 0;
  $encryptionFormat = encryptionFormat();
  $tableStart = (int)($encryptionHeader['Table'] ?? 0);
  $storedBytes = (int)($encryptionHeader['Stored'] ?? -1);
  if (is_resource($fileHandle) && is_int($chunkIndex) && $chunkIndex >= 0 && $tableStart > $encryptionFormat['HeaderBytes'] && $storedBytes >= 0
    && @fseek($fileHandle, $tableStart + max(0, $chunkIndex - 1) * $encryptionFormat['EntryBytes']) === 0) $entryBytes = readEncryptionBytes($fileHandle, ($chunkIndex === 0) ? $encryptionFormat['EntryBytes'] : 2 * $encryptionFormat['EntryBytes']);
  if ($chunkIndex === 0 && strlen($entryBytes) === $encryptionFormat['EntryBytes']) {
    list ($startIsUsable, $chunkBegins) = array(TRUE, 0);
    list ($endIsUsable, $chunkEnds) = encryptionBytesCount($entryBytes); }
  else if (strlen($entryBytes) === 2 * $encryptionFormat['EntryBytes']) {
    list ($startIsUsable, $chunkBegins) = encryptionBytesCount(substr($entryBytes, 0, $encryptionFormat['EntryBytes']));
    list ($endIsUsable, $chunkEnds) = encryptionBytesCount(substr($entryBytes, $encryptionFormat['EntryBytes'], $encryptionFormat['EntryBytes'])); }
  if ($startIsUsable && $endIsUsable && $chunkEnds <= $storedBytes && $chunkEnds - $chunkBegins >= $encryptionFormat['MarkBytes'] + $encryptionFormat['TagBytes']
    && $chunkEnds - $chunkBegins <= $encryptionFormat['MarkBytes'] + $encryptionFormat['ChunkBytes'] + $encryptionFormat['TagBytes']) list ($ChunkStart, $ChunkBytes) = array($encryptionFormat['HeaderBytes'] + $chunkBegins, $chunkEnds - $chunkBegins);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ChunkStart & $ChunkBytes are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $entryBytes, $startIsUsable, $endIsUsable, $tableStart, $storedBytes, $chunkBegins, $chunkEnds, $fileHandle, $encryptionHeader, $chunkIndex);
  return array($ChunkStart, $ChunkBytes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read what one opened chunk of a compressed file keeps, from v5.1.7.
// / Accepts the chunk as it was opened & the length it holds. Returns whether it was read & what it holds, in that order.
// / Its mark is 0 where it was kept as it was, & 1 where it was deflated, which is inflated no further than the length it holds. Any other
// / mark, or a chunk that does not hold exactly that length once it is read, is not read, & nothing it holds is handed on. A deflated
// / chunk cannot be read where PHP's zlib extension is missing.
function openChunkBody($chunkBody, $chunkLength) {
  // / Set variables.
  global $EnableMemoryProtection;
  $BodyWasOpened = FALSE;
  $PlainChunk = '';
  $chunkMark = -1;
  $keptBytes = $inflatedBytes = '';
  if (is_string($chunkBody) && strlen($chunkBody) >= 1 && is_int($chunkLength) && $chunkLength > 0) {
    $chunkMark = ord($chunkBody[0]);
    $keptBytes = substr($chunkBody, 1); }
  if ($chunkMark === 0) $PlainChunk = $keptBytes;
  else if ($chunkMark === 1 && compressionIsAvailable()) {
    $inflatedBytes = @gzinflate($keptBytes, $chunkLength);
    if (is_string($inflatedBytes)) $PlainChunk = $inflatedBytes; }
  $BodyWasOpened = (($chunkMark === 0 or $chunkMark === 1) && strlen($PlainChunk) === $chunkLength);
  if (!$BodyWasOpened) shredEncryptionBytes($PlainChunk);
  if (!is_string($PlainChunk)) $PlainChunk = '';
  shredEncryptionBytes($keptBytes);
  shredEncryptionBytes($inflatedBytes);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $BodyWasOpened & $PlainChunk are not purged, because they are the return values. The chunk handed in is purged here as every
  // / argument is, which leaves the caller's own copy for the caller to shred.
  purgeSensitiveMemory($EnableMemoryProtection, $chunkMark, $keptBytes, $inflatedBytes, $chunkBody, $chunkLength);
  return array($BodyWasOpened, $PlainChunk); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read & open one chunk of an encrypted file at either version of the format, from v5.1.7.
// / Accepts the handle on the file, its header as readEncryptionHeader() describes it, the file's key & the chunk's index. Returns whether
// / it was opened & what it holds, in that order.
// / A chunk of the first version is where its index puts it, & one of the compressed version where the file's index says, as
// / compressedChunkPlace() finds it, & is read as openChunkBody() reads it. A header described before v5.1.7 names no Version, &
// / is the first. Each chunk is opened, & so checked, before anything it holds is handed on, & one that does not open, or that does not
// / hold exactly what a chunk at that index holds, hands on nothing.
function readEncryptedChunk($fileHandle, $encryptionHeader, $fileKey, $chunkIndex) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ChunkWasRead = FALSE;
  $PlainChunk = '';
  $encryptionFormat = array();
  $sealedChunk = $chunkBody = '';
  $headerIsUsable = $chunkIsLast = $chunkWasOpened = $bodyWasOpened = FALSE;
  $formatVersion = $chunkLength = $chunkStart = $chunkBytes = 0;
  $encryptionFormat = encryptionFormat();
  $headerIsUsable = (is_resource($fileHandle) && is_array($encryptionHeader) && isset($encryptionHeader['Length'], $encryptionHeader['Chunks'], $encryptionHeader['Prefix'], $encryptionHeader['Hash'])
    && is_int($chunkIndex) && $chunkIndex >= 0 && $chunkIndex < (int)$encryptionHeader['Chunks']);
  $formatVersion = (int)($encryptionHeader['Version'] ?? $encryptionFormat['Version']);
  if ($headerIsUsable) {
    $chunkIsLast = ($chunkIndex === (int)$encryptionHeader['Chunks'] - 1);
    $chunkLength = $chunkIsLast ? (int)$encryptionHeader['Length'] - $chunkIndex * $encryptionFormat['ChunkBytes'] : $encryptionFormat['ChunkBytes'];
    if ($formatVersion === $encryptionFormat['Version']) list ($chunkStart, $chunkBytes) = array($encryptionFormat['HeaderBytes'] + $chunkIndex * ($encryptionFormat['ChunkBytes'] + $encryptionFormat['TagBytes']), $chunkLength + $encryptionFormat['TagBytes']);
    else if ($formatVersion === $encryptionFormat['CompressedVersion']) list ($chunkStart, $chunkBytes) = compressedChunkPlace($fileHandle, $encryptionHeader, $chunkIndex); }
  if ($chunkBytes > 0 && @fseek($fileHandle, $chunkStart) === 0) $sealedChunk = readEncryptionBytes($fileHandle, $chunkBytes);
  if ($chunkBytes > 0 && strlen($sealedChunk) === $chunkBytes) list ($chunkWasOpened, $chunkBody) = cryptEncryptionChunk(FALSE, $sealedChunk, $chunkIndex, $chunkIsLast, $encryptionHeader['Prefix'], $encryptionHeader['Hash'], $fileKey);
  if ($chunkWasOpened && $formatVersion === $encryptionFormat['Version']) list ($bodyWasOpened, $PlainChunk) = array(TRUE, $chunkBody);
  else if ($chunkWasOpened) list ($bodyWasOpened, $PlainChunk) = openChunkBody($chunkBody, $chunkLength);
  $ChunkWasRead = ($bodyWasOpened && is_string($PlainChunk) && strlen($PlainChunk) === $chunkLength);
  if (!$ChunkWasRead) shredEncryptionBytes($PlainChunk);
  if (!is_string($PlainChunk)) $PlainChunk = '';
  shredEncryptionBytes($chunkBody);
  shredEncryptionBytes($sealedChunk);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ChunkWasRead & $PlainChunk are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $sealedChunk, $chunkBody, $headerIsUsable, $chunkIsLast, $chunkWasOpened, $bodyWasOpened, $formatVersion, $chunkLength, $chunkStart, $chunkBytes, $fileHandle, $encryptionHeader, $fileKey, $chunkIndex);
  return array($ChunkWasRead, $PlainChunk); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write an encrypted file at either version of the format, from a plain handle or from an encrypted file, from v5.1.7.
// / Accepts the handle read from, the header of the encrypted file it is, or an empty list where it is plain, that file's own key, the
// / length a plain handle holds, the handle written to, the key the new file's key is sealed with, its identifier & whether to compress.
// / Returns whether the whole file was written, how many bytes were, a sanity check & whether it was written compressed, in that order.
// / It is what encryptFileStream() & reencryptFileStream() did before v5.1.7. A plain handle is read in order, & must hold
// / exactly the length named & nothing after it. An encrypted file is read a chunk at a time, at either version, by readEncryptedChunk(),
// / & a chunk that does not open stops it, so nothing changed is ever sealed again as though it were what was stored. An encrypted file
// / must be exactly as long as its header says, & where it is compressed, end with the footer its index ends with & nothing after it.
// / A file is written compressed only where it is asked for, PHP's zlib extension is here & it holds anything. A file of one chunk is
// / written compressed only where its chunk deflated is smaller by more than a compressed file's mark, entry & footer take, & is written
// / at the first version, exactly as it would be otherwise, where it is not. Each chunk of a compressed file is deflated where that makes
// / it smaller, & kept as it was where it does not, beside its mark, so a longer file that does not shrink takes 9 bytes a chunk & 16 more
// / than it would otherwise. After four chunks in a row that do not shrink, only every sixteenth is tried, until one does, so a file that
// / cannot be compressed costs little more to write, & one that shrinks after a part that does not still shrinks. Where each chunk ends is kept in a temporary stream as it is written, & copied after
// / the last as the file's index. One chunk of what was stored is held at a time, in each form it takes on its way.
// / Returns a sanity check, because it is longer than 35 lines. The bytes written are what the version written takes where it is whole.
function writeEncryptedStream($sourceHandle, $sourceHeader, $sourceFileKey, $plainBytes, $targetHandle, $dataKey, $keyId, $compressChunks) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StreamWasWritten = $StreamIsJudged = $StreamWasCompressed = FALSE;
  $BytesWritten = 0;
  $encryptionFormat = $encryptionHeader = array();
  $headerBytes = $fileKey = $plainChunk = $packedChunk = $chunkBody = $sealedChunk = $trailingByte = '';
  $sourceIsSealed = $headerWasMade = $headerIsJudged = $chunkWasRead = $chunkWasSealed = $streamFailed = $chunkIsLast = $chunkIsTried = FALSE;
  $chunkIndex = $chunkLength = $chunkCount = $formatVersion = $storedBytes = $missedInARow = $indexBytes = $expectedBytes = $sourceVersion = 0;
  $fileLength = -1;
  $indexHandle = NULL;
  $encryptionFormat = encryptionFormat();
  $formatVersion = $encryptionFormat['Version'];
  $sourceIsSealed = (is_array($sourceHeader) && count($sourceHeader) > 0);
  if ($sourceIsSealed) $sourceVersion = (int)($sourceHeader['Version'] ?? $encryptionFormat['Version']);
  if ($sourceIsSealed && isset($sourceHeader['Length'], $sourceHeader['Chunks'], $sourceHeader['Prefix'], $sourceHeader['Hash'])) $fileLength = (int)$sourceHeader['Length'];
  else if (!$sourceIsSealed && is_int($plainBytes)) $fileLength = $plainBytes;
  if ($fileLength >= 0 && encryptedFileBytes($fileLength) > 0 && is_resource($sourceHandle) && is_resource($targetHandle)) {
    $chunkCount = max(1, intdiv($fileLength + $encryptionFormat['ChunkBytes'] - 1, $encryptionFormat['ChunkBytes']));
    $chunkLength = ($chunkCount === 1) ? $fileLength : $encryptionFormat['ChunkBytes'];
    // / The first chunk is read before the header is written, because a file of one chunk is compressed only where it shrinks.
    if ($sourceIsSealed) list ($chunkWasRead, $plainChunk) = readEncryptedChunk($sourceHandle, $sourceHeader, $sourceFileKey, 0);
    else list ($plainChunk, $chunkWasRead) = array(readEncryptionBytes($sourceHandle, $chunkLength), TRUE);
    $chunkWasRead = ($chunkWasRead && strlen($plainChunk) === $chunkLength);
    if ($chunkWasRead && $compressChunks === TRUE && $fileLength > 0 && compressionIsAvailable()) {
      $packedChunk = @gzdeflate($plainChunk, $encryptionFormat['Level'], ZLIB_ENCODING_RAW);
      if ($chunkCount > 1 or (is_string($packedChunk) && strlen($packedChunk) + $encryptionFormat['MarkBytes'] + $encryptionFormat['EntryBytes'] + $encryptionFormat['FooterBytes'] < $chunkLength))
        $formatVersion = $encryptionFormat['CompressedVersion']; }
    if ($formatVersion === $encryptionFormat['CompressedVersion']) $indexHandle = @fopen('php://temp/maxmemory:1048576', 'w+b');
    if ($chunkWasRead && ($formatVersion === $encryptionFormat['Version'] or is_resource($indexHandle)))
      list ($headerWasMade, $headerBytes, $encryptionHeader, $fileKey, $headerIsJudged) = makeEncryptionHeaderAt($fileLength, $dataKey, $keyId, $formatVersion); }
  if ($headerWasMade && $headerIsJudged && @fwrite($targetHandle, $headerBytes) === strlen($headerBytes)) {
    $BytesWritten = strlen($headerBytes);
    for ($chunkIndex = 0; $chunkIndex < $chunkCount && !$streamFailed; $chunkIndex++) {
      redeclare($chunkIsLast, ($chunkIndex === $chunkCount - 1));
      redeclare($chunkLength, $chunkIsLast ? $fileLength - $chunkIndex * $encryptionFormat['ChunkBytes'] : $encryptionFormat['ChunkBytes']);
      // / The first chunk was read already, & each after it is read as its turn comes.
      if ($chunkIndex > 0) {
        shredEncryptionBytes($plainChunk);
        if ($sourceIsSealed) list ($chunkWasRead, $plainChunk) = readEncryptedChunk($sourceHandle, $sourceHeader, $sourceFileKey, $chunkIndex);
        else list ($plainChunk, $chunkWasRead) = array(readEncryptionBytes($sourceHandle, $chunkLength), TRUE); }
      if (!$chunkWasRead or strlen($plainChunk) !== $chunkLength) {
        $streamFailed = TRUE;
        continue; }
      shredEncryptionBytes($chunkBody);
      if ($formatVersion === $encryptionFormat['Version']) $chunkBody = $plainChunk;
      else {
        redeclare($chunkIsTried, ($missedInARow < 4 or $chunkIndex % 16 === 0));
        if ($chunkIndex > 0) shredEncryptionBytes($packedChunk);
        if ($chunkIndex > 0 && $chunkIsTried) $packedChunk = @gzdeflate($plainChunk, $encryptionFormat['Level'], ZLIB_ENCODING_RAW);
        if ($chunkIsTried && is_string($packedChunk) && strlen($packedChunk) < $chunkLength) list ($chunkBody, $missedInARow) = array("\x01".$packedChunk, 0);
        else {
          $chunkBody = "\x00".$plainChunk;
          if ($chunkIsTried) $missedInARow++; } }
      shredEncryptionBytes($sealedChunk);
      list ($chunkWasSealed, $sealedChunk) = cryptEncryptionChunk(TRUE, $chunkBody, $chunkIndex, $chunkIsLast, $encryptionHeader['Prefix'], $encryptionHeader['Hash'], $fileKey);
      if (!$chunkWasSealed or @fwrite($targetHandle, $sealedChunk) !== strlen($sealedChunk)) $streamFailed = TRUE;
      else {
        $BytesWritten += strlen($sealedChunk);
        $storedBytes += strlen($sealedChunk);
        if ($formatVersion === $encryptionFormat['CompressedVersion'] && @fwrite($indexHandle, encryptionCountBytes($storedBytes)) !== $encryptionFormat['EntryBytes']) $streamFailed = TRUE; } }
    // / A handle that holds more than it was said to hold is not the file it was said to be. A plain one is read on from its last chunk,
    // / an encrypted one from where its header says it ends, & a compressed one from its footer, which must still be where its index ends.
    if (!$streamFailed && $sourceIsSealed && $sourceVersion === $encryptionFormat['CompressedVersion']) {
      if (@fseek($sourceHandle, (int)($sourceHeader['Table'] ?? 0) + $chunkCount * $encryptionFormat['EntryBytes']) !== 0
        or readEncryptionBytes($sourceHandle, $encryptionFormat['FooterBytes']) !== $encryptionFormat['IndexMagic'].encryptionCountBytes($chunkCount)) $streamFailed = TRUE; }
    else if (!$streamFailed && $sourceIsSealed && @fseek($sourceHandle, encryptedFileBytes($fileLength)) !== 0) $streamFailed = TRUE;
    if (!$streamFailed) $trailingByte = readEncryptionBytes($sourceHandle, 1);
    if ($trailingByte !== '') $streamFailed = TRUE;
    // / A compressed file's index follows its last chunk, & its footer ends it.
    if (!$streamFailed && $formatVersion === $encryptionFormat['CompressedVersion']) {
      if (@rewind($indexHandle)) $indexBytes = (int)@stream_copy_to_stream($indexHandle, $targetHandle);
      if ($indexBytes !== $chunkCount * $encryptionFormat['EntryBytes'] or @fwrite($targetHandle, $encryptionFormat['IndexMagic'].encryptionCountBytes($chunkCount)) !== $encryptionFormat['FooterBytes']) $streamFailed = TRUE;
      else $BytesWritten += $indexBytes + $encryptionFormat['FooterBytes']; }
    $expectedBytes = ($formatVersion === $encryptionFormat['Version']) ? encryptedFileBytes($fileLength) : $encryptionFormat['HeaderBytes'] + $storedBytes + $chunkCount * $encryptionFormat['EntryBytes'] + $encryptionFormat['FooterBytes'];
    $StreamWasCompressed = ($formatVersion === $encryptionFormat['CompressedVersion']);
    $StreamWasWritten = (!$streamFailed && @fflush($targetHandle) && $BytesWritten === $expectedBytes); }
  if (is_resource($indexHandle)) fclose($indexHandle);
  $StreamIsJudged = (!$StreamWasWritten or ($BytesWritten === $expectedBytes && $BytesWritten <= max(encryptedFileBytes($fileLength), compressedFileBytesAtMost($fileLength))));
  if (!$StreamWasWritten) $StreamWasCompressed = FALSE;
  shredEncryptionBytes($plainChunk);
  shredEncryptionBytes($packedChunk);
  shredEncryptionBytes($chunkBody);
  shredEncryptionBytes($sealedChunk);
  shredEncryptionBytes($fileKey);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $StreamWasWritten, $BytesWritten, $StreamIsJudged & $StreamWasCompressed are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $encryptionHeader, $headerBytes, $fileKey, $plainChunk, $packedChunk, $chunkBody, $sealedChunk, $trailingByte, $sourceIsSealed, $headerWasMade, $headerIsJudged, $chunkWasRead,
    $chunkWasSealed, $streamFailed, $chunkIsLast, $chunkIsTried, $chunkIndex, $chunkLength, $chunkCount, $formatVersion, $storedBytes, $missedInARow, $indexBytes, $expectedBytes, $sourceVersion, $fileLength, $indexHandle, $sourceHandle, $sourceHeader,
    $sourceFileKey, $plainBytes, $targetHandle, $dataKey, $keyId, $compressChunks);
  return array($StreamWasWritten, $BytesWritten, $StreamIsJudged, $StreamWasCompressed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decrypt part of an encrypted file into a handle.
// / Accepts the handle on the file, its header, the file's key, the first & the last byte of what was stored, the handle written to &
// / whether to flush PHP's output after each chunk. Returns whether every byte asked for was written, how many were & a sanity check,
// / in that order.
// / Only the chunks that hold the bytes asked for are read, & each is opened, & so checked, before any of it is written, so nothing
// / that was changed is ever handed on as what was stored. A chunk that does not open stops it there. A file of nothing has its one
// / chunk opened, & the bytes asked for are ignored, so an empty file that was tampered with is told apart from one that is whole.
// / Where the handle written to is PHP's output, each chunk is flushed, so a browser receives a long file as it is read, & a browser
// / that went away stops it.
// / From v5.1.7 each chunk is read by readEncryptedChunk(), so a compressed file is read as one that is not, & a range of
// / one opens only the chunks it asks for too, as its index says where each is.
// / Returns a sanity check, because it is longer than 35 lines. The bytes written are what was asked for where every one was written.
function decryptFileRange($fileHandle, $encryptionHeader, $fileKey, $firstByte, $lastByte, $targetHandle, $flushOutput) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RangeWasDecrypted = $RangeIsJudged = FALSE;
  $BytesWritten = 0;
  $encryptionFormat = array();
  $plainChunk = $sentPart = '';
  $chunkWasOpened = $rangeFailed = $rangeIsUsable = FALSE;
  $chunkIndex = $firstChunk = $lastChunk = $chunkLength = $partStart = $partEnd = $bytesAsked = 0;
  $encryptionFormat = encryptionFormat();
  $rangeIsUsable = (is_resource($fileHandle) && is_resource($targetHandle) && is_array($encryptionHeader) && isset($encryptionHeader['Length'], $encryptionHeader['Chunks'], $encryptionHeader['Prefix'], $encryptionHeader['Hash'])
    && is_int($firstByte) && is_int($lastByte));
  if ($rangeIsUsable && $encryptionHeader['Length'] === 0) {
    // / A file of nothing holds one chunk of nothing, sealed as the last, which is opened & writes nothing.
    list ($chunkWasOpened, $plainChunk) = readEncryptedChunk($fileHandle, $encryptionHeader, $fileKey, 0);
    $RangeWasDecrypted = ($chunkWasOpened && $plainChunk === ''); }
  else if ($rangeIsUsable && $firstByte >= 0 && $lastByte >= $firstByte && $lastByte < $encryptionHeader['Length']) {
    $bytesAsked = $lastByte - $firstByte + 1;
    $firstChunk = intdiv($firstByte, $encryptionFormat['ChunkBytes']);
    $lastChunk = intdiv($lastByte, $encryptionFormat['ChunkBytes']);
    for ($chunkIndex = $firstChunk; $chunkIndex <= $lastChunk && !$rangeFailed; $chunkIndex++) {
      redeclare($chunkLength, ($chunkIndex === $encryptionHeader['Chunks'] - 1) ? $encryptionHeader['Length'] - $chunkIndex * $encryptionFormat['ChunkBytes'] : $encryptionFormat['ChunkBytes']);
      shredEncryptionBytes($plainChunk);
      shredEncryptionBytes($sentPart);
      list ($chunkWasOpened, $plainChunk) = readEncryptedChunk($fileHandle, $encryptionHeader, $fileKey, $chunkIndex);
      if (!$chunkWasOpened or strlen($plainChunk) !== $chunkLength) $rangeFailed = TRUE;
      else {
        redeclare($partStart, ($chunkIndex === $firstChunk) ? $firstByte - $chunkIndex * $encryptionFormat['ChunkBytes'] : 0);
        redeclare($partEnd, ($chunkIndex === $lastChunk) ? $lastByte - $chunkIndex * $encryptionFormat['ChunkBytes'] : $chunkLength - 1);
        $sentPart = ($partStart === 0 && $partEnd === $chunkLength - 1) ? $plainChunk : substr($plainChunk, $partStart, $partEnd - $partStart + 1);
        if (@fwrite($targetHandle, $sentPart) !== strlen($sentPart)) $rangeFailed = TRUE;
        else $BytesWritten += strlen($sentPart);
        if ($flushOutput === TRUE) {
          @fflush($targetHandle);
          flush();
          if (connection_aborted() !== 0) $rangeFailed = TRUE; } } }
    $RangeWasDecrypted = (!$rangeFailed && $BytesWritten === $bytesAsked); }
  $RangeIsJudged = (!$RangeWasDecrypted or $BytesWritten === $bytesAsked);
  shredEncryptionBytes($sentPart);
  shredEncryptionBytes($plainChunk);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $plainChunk, $sentPart, $chunkWasOpened, $rangeFailed, $rangeIsUsable, $chunkIndex, $firstChunk, $lastChunk, $chunkLength, $partStart, $partEnd, $bytesAsked, $fileHandle, $encryptionHeader, $fileKey, $firstByte, $lastByte, $targetHandle, $flushOutput);
  return array($RangeWasDecrypted, $BytesWritten, $RangeIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether one chunk of an encrypted file opens, without handing on anything it holds.
// / Accepts the handle on the file, its header, the file's key & the chunk's index. Returns TRUE when it opens.
// / A download checks the first chunk it sends before it sends anything, so a file damaged there is answered as unavailable, rather
// / than sent as a download that stops.
// / From v5.1.7 the chunk is read by readEncryptedChunk(), so the chunk of a compressed file must open & read back whole too.
function encryptedChunkOpens($fileHandle, $encryptionHeader, $fileKey, $chunkIndex) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ChunkOpens = FALSE;
  $plainChunk = '';
  list ($ChunkOpens, $plainChunk) = readEncryptedChunk($fileHandle, $encryptionHeader, $fileKey, $chunkIndex);
  shredEncryptionBytes($plainChunk);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ChunkOpens is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $plainChunk, $fileHandle, $encryptionHeader, $fileKey, $chunkIndex);
  return $ChunkOpens; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to encrypt an encrypted file again under another key, as this core writes every file, from v5.1.0.
// / Accepts the handle on the encrypted file, its header, its own key, the handle written to, the key it is to be sealed with now & that
// / key's identifier. Returns whether the whole file was written, how many bytes were & a sanity check, in that order.
// / It is how a file the data key encrypted comes to be encrypted with its user's key. Each chunk is opened, & so checked, & sealed again
// / under a new file key at once, so no more than one chunk of what was stored is ever held, & a chunk that does not open stops it, so
// / nothing changed is ever sealed again as though it were what was stored. The file read must be exactly as long as its header says.
// / From v5.1.7 writeEncryptedStream() writes it, at the first version of the format, from a file at either version, so a
// / compressed file is written again as one that is not, & must be exactly as long as its header & its index say.
// / Returns a sanity check, because writeEncryptedStream() does. The bytes written are what a file of that length takes where it is whole.
function reencryptFileStream($sourceHandle, $sourceHeader, $sourceFileKey, $targetHandle, $dataKey, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StreamWasReencrypted = $StreamIsJudged = FALSE;
  $BytesWritten = 0;
  $streamWasCompressed = FALSE;
  list ($StreamWasReencrypted, $BytesWritten, $StreamIsJudged, $streamWasCompressed) = writeEncryptedStream($sourceHandle, (is_array($sourceHeader) ? $sourceHeader : array()), $sourceFileKey, -1, $targetHandle, $dataKey, $keyId, FALSE);
  $StreamIsJudged = ($StreamIsJudged && !$streamWasCompressed && (!$StreamWasReencrypted or $BytesWritten === encryptedFileBytes((int)($sourceHeader['Length'] ?? -1))));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $StreamWasReencrypted, $BytesWritten & $StreamIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $streamWasCompressed, $sourceHandle, $sourceHeader, $sourceFileKey, $targetHandle, $dataKey, $keyId);
  return array($StreamWasReencrypted, $BytesWritten, $StreamIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to encrypt an encrypted file again under another key, compressing each chunk where that saves room, from v5.1.7.
// / Accepts the handle on the encrypted file, its header, its own key, the handle written to, the key it is to be sealed with now & that
// / key's identifier. Returns whether the whole file was written, how many bytes were, a sanity check & whether it was written
// / compressed, in that order.
// / It is reencryptFileStream() for a space that compresses what is written to it, from a file at either version, as
// / writeEncryptedStream() writes it.
// / Returns a sanity check, because writeEncryptedStream() does. The bytes written are what the version written takes where it is whole.
function recompressFileStream($sourceHandle, $sourceHeader, $sourceFileKey, $targetHandle, $dataKey, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StreamWasReencrypted = $StreamIsJudged = $StreamWasCompressed = FALSE;
  $BytesWritten = 0;
  list ($StreamWasReencrypted, $BytesWritten, $StreamIsJudged, $StreamWasCompressed) = writeEncryptedStream($sourceHandle, (is_array($sourceHeader) ? $sourceHeader : array()), $sourceFileKey, -1, $targetHandle, $dataKey, $keyId, TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $StreamWasReencrypted, $BytesWritten, $StreamIsJudged & $StreamWasCompressed are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $sourceHandle, $sourceHeader, $sourceFileKey, $targetHandle, $dataKey, $keyId);
  return array($StreamWasReencrypted, $BytesWritten, $StreamIsJudged, $StreamWasCompressed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the file the installation's data key is kept in.
// / Accepts nothing. Returns the path, in Secrets & named for the application, or an empty string where Secrets is not known.
// / It is named for the application's identity from its contract, as storageKeptName() names a library's own folder, so the name
// / an administrator gives an installation never moves it.
function dataKeyPath() {
  // / Set variables.
  global $SecretLoc;
  $KeyPath = '';
  if (isset($SecretLoc) && is_string($SecretLoc) && trim($SecretLoc) !== '') $KeyPath = rtrim($SecretLoc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.engineApplicationSlug().'-data-key.php';
  return $KeyPath; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the installation's data key.
// / Accepts nothing. Returns whether it was read, the key, its identifier, what was wrong & a sanity check, in that order.
// / The key is read only where its file is a plain file with one name that root owns, that no account but root may change & that no
// / account outside its group may reach, so a key another account planted is never used. Its first line ends PHP, so a web server
// / that ever ran it would send nothing, & it is read as text & never run. The identifier beside the key must be the one the key
// / makes, so a key damaged since it was made is told apart from one that is whole.
// / What was wrong is missing, untrusted, unreadable or damaged, & is empty where it was read.
// / Returns a sanity check, because it is longer than 35 lines. The key is 32 bytes & its identifier is the one it makes where it was read.
function readDataKey() {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyWasRead = $KeyIsJudged = FALSE;
  $DataKey = $KeyId = '';
  $KeyFinding = 'missing';
  $keyPath = $keyText = $readNotice = $readKey = '';
  // / The status is what lstat hands back, which is FALSE until the file is found.
  $keyStatus = FALSE;
  $keyMatches = array();
  $keyWasLoaded = FALSE;
  $keyPath = dataKeyPath();
  if ($keyPath !== '') {
    clearstatcache(TRUE, $keyPath);
    $keyStatus = @lstat($keyPath); }
  if ($keyPath === '' or !is_array($keyStatus)) $KeyFinding = 'missing';
  else if (((int)$keyStatus['mode'] & 0170000) !== 0100000 or (int)$keyStatus['nlink'] !== 1 or (int)$keyStatus['uid'] !== 0 or ((int)$keyStatus['mode'] & 0027) !== 0) $KeyFinding = 'untrusted';
  else {
    list ($keyWasLoaded, $keyText, $readNotice) = readFileWithoutFollowing($keyPath, 4096);
    if (!$keyWasLoaded) $KeyFinding = 'unreadable';
    else if (preg_match('/\A<\?php die\(\); \?>\nHRProprietary data key 1\nKeyId ([a-f0-9]{16})\nKey ([a-f0-9]{64})\n\z/', (string)$keyText, $keyMatches) !== 1) $KeyFinding = 'damaged';
    else {
      $readKey = (string)hex2bin($keyMatches[2]);
      if (strlen($readKey) === 32 && dataKeyId($readKey) === $keyMatches[1]) {
        $DataKey = $readKey;
        $KeyId = $keyMatches[1];
        $KeyWasRead = TRUE;
        $KeyFinding = ''; }
      else $KeyFinding = 'damaged'; } }
  if (!$KeyWasRead) {
    purgeSensitiveMemory($EnableMemoryProtection, $DataKey, $KeyId);
    $DataKey = $KeyId = ''; }
  $KeyIsJudged = ($KeyWasRead === ($KeyFinding === '') && (!$KeyWasRead or (strlen($DataKey) === 32 && dataKeyId($DataKey) === $KeyId)));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyWasRead, $DataKey, $KeyId, $KeyFinding & $KeyIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $keyPath, $keyText, $readNotice, $readKey, $keyStatus, $keyMatches, $keyWasLoaded);
  return array($KeyWasRead, $DataKey, $KeyId, $KeyFinding, $KeyIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a new data key as root, under a name nothing has yet.
// / Accepts the key's file & what it holds. Returns whether the file was put in place & the reason it was not, in that order.
// / It is written as the kernel writes the install secret. A staged copy is made empty beside the name, through the kernel, given the
// / web server account's group & 0640, & judged, & only then is the key written into it, through a handle compared with what was
// / judged. A copy whose group could not be given is never put in place, because a key the web server account cannot read is a key
// / no library can use. The staged copy is then given the name with link(), which fails where anything has the name, so a key is
// / never replaced, & never half there. The staged name is taken away after, without following anything.
// / Returns a sanity check, because it is longer than 35 lines.
function writeDataKeyAsRoot($keyPath, $keyText) {
  // / Set variables.
  global $ApacheUser, $EnableMemoryProtection;
  $KeyWasPlaced = $WriteIsJudged = FALSE;
  $WriteNotice = '';
  $fileWasWritten = $groupWasChanged = $folderIsRootsAlone = $modeWasSet = $stagedWasCreated = $handleIsJudged = $stagedWasRemoved = FALSE;
  $stagedFile = $randomPart = $writeNotice = $groupNotice = $openNotice = $removalNotice = '';
  $folderStatus = $stagedStatus = $handleStatus = array();
  $randomError = NULL;
  $stagedHandle = FALSE;
  $bytesWritten = 0;
  try { $randomPart = bin2hex(random_bytes(6)); }
  catch (Throwable $randomError) { $randomPart = str_replace('.', '', uniqid('', TRUE)); }
  $stagedFile = dirname((string)$keyPath).DIRECTORY_SEPARATOR.'.'.basename((string)$keyPath).'.'.$randomPart.'.staged';
  list ($fileWasWritten, $writeNotice) = writeFileWithoutFollowing($stagedFile, '', 0640);
  if (!$fileWasWritten) $WriteNotice = 'A new copy could not be made beside '.$keyPath.'. '.$writeNotice;
  else {
    // / The owner stays root. Only the group becomes the web server account's, so it may read the key & change nothing.
    list ($groupWasChanged, $groupNotice) = changeOwnerWithoutFollowing($stagedFile, '', (string)$ApacheUser);
    clearstatcache(TRUE, dirname((string)$keyPath));
    $folderStatus = @lstat(dirname((string)$keyPath));
    $folderIsRootsAlone = (is_array($folderStatus) && ((int)$folderStatus['mode'] & 0170000) === 0040000 && (int)$folderStatus['uid'] === 0 && ((int)$folderStatus['mode'] & 0022) === 0);
    if ($groupWasChanged && $folderIsRootsAlone) $modeWasSet = @chmod($stagedFile, 0640);
    clearstatcache(TRUE, $stagedFile);
    $stagedStatus = @lstat($stagedFile);
    if (!$groupWasChanged) $WriteNotice = $groupNotice;
    else if ($folderIsRootsAlone && !$modeWasSet) $WriteNotice = 'The mode of a new copy beside '.$keyPath.' could not be set.';
    else if (!is_array($stagedStatus) or (int)$stagedStatus['uid'] !== 0 or ((int)$stagedStatus['mode'] & 0037) !== 0) $WriteNotice = 'A new copy beside '.$keyPath.' was made wider than 0640, as a default access control list makes it.';
    else {
      list ($stagedHandle, $stagedWasCreated, $openNotice) = openFileWithoutFollowing($stagedFile, 0640);
      if (is_resource($stagedHandle)) $handleStatus = @fstat($stagedHandle);
      $handleIsJudged = (is_resource($stagedHandle) && !$stagedWasCreated && is_array($handleStatus) && $handleStatus['dev'] === $stagedStatus['dev'] && $handleStatus['ino'] === $stagedStatus['ino']
        && (int)$handleStatus['uid'] === 0 && (int)$handleStatus['size'] === 0 && ((int)$handleStatus['mode'] & 0037) === 0);
      if ($handleIsJudged) {
        $bytesWritten = (int)@fwrite($stagedHandle, (string)$keyText);
        @fflush($stagedHandle);
        // / The key is on the disk before it is given its name, so a power cut cannot leave the name holding nothing, while files it
        // / encrypted a moment later survive. PHP has fsync() from 8.1, the oldest PHP this runs on from v5.1.0.
        if (function_exists('fsync') && !@fsync($stagedHandle)) $bytesWritten = 0; }
      if (is_resource($stagedHandle)) @fclose($stagedHandle);
      if (!$handleIsJudged or $bytesWritten !== strlen((string)$keyText)) $WriteNotice = 'A new copy beside '.$keyPath.' could not be filled. '.$openNotice;
      else if (!@link($stagedFile, (string)$keyPath)) $WriteNotice = 'The new key could not be given the name '.$keyPath.', & nothing that had it was replaced.';
      else $KeyWasPlaced = TRUE; }
    // / The staged name is taken away whether or not the key took its name. Removing a name never follows it.
    list ($stagedWasRemoved, $removalNotice) = removeFileWithoutFollowing($stagedFile);
    if (!$stagedWasRemoved) warningEntry('The staged copy of the data key at '.$stagedFile.' could not be removed. '.$removalNotice); }
  $WriteIsJudged = ($KeyWasPlaced === ($WriteNotice === ''));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyWasPlaced, $WriteNotice & $WriteIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $fileWasWritten, $groupWasChanged, $folderIsRootsAlone, $modeWasSet, $stagedWasCreated, $handleIsJudged, $stagedWasRemoved, $stagedFile, $randomPart, $writeNotice, $groupNotice, $openNotice, $removalNotice, $folderStatus, $stagedStatus, $handleStatus, $randomError, $stagedHandle, $bytesWritten, $keyPath, $keyText);
  return array($KeyWasPlaced, $WriteNotice, $WriteIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give an existing data key back the group & the mode the web server account reads it with, as root.
// / Accepts the key's file. Returns whether it has them & the reason it does not, in that order.
// / The group is changed by changeOwnerWithoutFollowing(), which never follows a link, & the mode is set by name only in a folder root
// / owns that no other account can write, as the kernel sets the install secret's. What the file holds is never touched.
function repairDataKeyAsRoot($keyPath) {
  // / Set variables.
  global $ApacheUser, $EnableMemoryProtection;
  $KeyIsRepaired = FALSE;
  $RepairNotice = '';
  $groupWasChanged = $folderIsRootsAlone = $modeWasSet = FALSE;
  $groupNotice = '';
  $folderStatus = $keyStatus = array();
  $webAccountNumber = $webGroupNumber = -1;
  list ($webAccountNumber, $webGroupNumber) = webServerAccountNumbers();
  list ($groupWasChanged, $groupNotice) = changeOwnerWithoutFollowing((string)$keyPath, '', (string)$ApacheUser);
  clearstatcache(TRUE, dirname((string)$keyPath));
  $folderStatus = @lstat(dirname((string)$keyPath));
  $folderIsRootsAlone = (is_array($folderStatus) && ((int)$folderStatus['mode'] & 0170000) === 0040000 && (int)$folderStatus['uid'] === 0 && ((int)$folderStatus['mode'] & 0022) === 0);
  if ($groupWasChanged && $folderIsRootsAlone) $modeWasSet = @chmod((string)$keyPath, 0640);
  clearstatcache(TRUE, (string)$keyPath);
  $keyStatus = @lstat((string)$keyPath);
  $KeyIsRepaired = (is_array($keyStatus) && ((int)$keyStatus['mode'] & 07777) === 0640 && ($webGroupNumber < 0 or (int)$keyStatus['gid'] === $webGroupNumber));
  if (!$KeyIsRepaired && !$groupWasChanged) $RepairNotice = $groupNotice;
  else if (!$KeyIsRepaired) $RepairNotice = 'The mode of '.$keyPath.' could not be set to 0640, because '.dirname((string)$keyPath).' is not root\'s alone.';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyIsRepaired & $RepairNotice are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $groupWasChanged, $folderIsRootsAlone, $modeWasSet, $groupNotice, $folderStatus, $keyStatus, $webAccountNumber, $webGroupNumber, $keyPath);
  return array($KeyIsRepaired, $RepairNotice); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to settle the installation's data key as root, as -fp does, making it where there is none.
// / Accepts the identifiers of the data keys the libraries record their files were encrypted with, & whether every record could be
// / read. Returns what happened, the key's identifier, what root should be told & a sanity check, in that order.
// / kept means a key that can be read is there, & repaired that its group or its mode was put right as well. made means one was made.
// / recorded means none was made, because a library records a key that is not here, which a new key could never stand in for, so
// / the old one must be restored from a backup. unknown means none was made, because what the libraries record could not be read.
// / untrusted, unreadable & damaged mean a file is there that cannot be used, which is never replaced, because it may be the only
// / copy of the key. failed means none could be made, which a Secrets without its role, root:the web server account's group & 0750, is
// / too, because the web server account could not read a key made there.
// / Returns a sanity check, because it is longer than 35 lines. An identifier comes with kept, repaired, made & recorded, & no other.
function settleDataKeyAsRoot($recordedKeyIds, $recordsWereRead) {
  // / Set variables.
  global $RunningAsRoot, $EnableMemoryProtection;
  $KeyOutcome = 'failed';
  $KeyId = $KeyNotice = '';
  $OutcomeIsJudged = FALSE;
  $keyPath = $existingKey = $existingId = $keyFinding = $newKey = $newKeyId = $keyText = $secretsState = $secretsMode = $secretsOwnership = '';
  $keyWasRead = $keyIsJudged = $keyWasPlaced = $writeIsJudged = $keyIsRepaired = $keyIsRight = FALSE;
  $keyStatus = array();
  $randomError = NULL;
  $webAccountNumber = $webGroupNumber = -1;
  $keyPath = dataKeyPath();
  list ($webAccountNumber, $webGroupNumber) = webServerAccountNumbers();
  list ($keyWasRead, $existingKey, $existingId, $keyFinding, $keyIsJudged) = readDataKey();
  if ($keyWasRead) {
    clearstatcache(TRUE, $keyPath);
    $keyStatus = @lstat($keyPath);
    $keyIsRight = (is_array($keyStatus) && ((int)$keyStatus['mode'] & 07777) === 0640 && ($webGroupNumber < 0 or (int)$keyStatus['gid'] === $webGroupNumber));
    if (!$keyIsRight) list ($keyIsRepaired, $KeyNotice) = repairDataKeyAsRoot($keyPath);
    $KeyOutcome = ($keyIsRight or !$keyIsRepaired) ? 'kept' : 'repaired';
    $KeyId = $existingId; }
  else if ($keyFinding !== 'missing') $KeyOutcome = $keyFinding;
  else if ($recordsWereRead !== TRUE) $KeyOutcome = 'unknown';
  else if (is_array($recordedKeyIds) && count($recordedKeyIds) > 0) {
    $KeyOutcome = 'recorded';
    $KeyId = (string)reset($recordedKeyIds); }
  else if ($RunningAsRoot !== TRUE or $keyPath === '' or !encryptionIsAvailable()) $KeyNotice = 'Only root makes the data key, with PHP\'s sodium extension, in Secrets.';
  else list ($secretsState, $secretsMode, $secretsOwnership) = secretFolderStatus(dirname($keyPath));
  if ($KeyOutcome === 'failed' && $KeyNotice === '' && $secretsState !== 'ok') $KeyNotice = dirname($keyPath).' is '.($secretsState === '' ? 'unknown' : $secretsState).', & the data key is made only once it is root\'s, its group the web server account\'s & 0750.';
  else if ($KeyOutcome === 'failed' && $KeyNotice === '') {
    try { $newKey = random_bytes(32); }
    catch (Throwable $randomError) { $newKey = ''; }
    $newKeyId = dataKeyId($newKey);
    if ($newKeyId === '') $KeyNotice = 'No random key could be made.';
    else {
      $keyText = '<?php die(); ?>'."\n".'HRProprietary data key 1'."\n".'KeyId '.$newKeyId."\n".'Key '.bin2hex($newKey)."\n";
      list ($keyWasPlaced, $KeyNotice, $writeIsJudged) = writeDataKeyAsRoot($keyPath, $keyText);
      list ($keyWasRead, $existingKey, $existingId, $keyFinding, $keyIsJudged) = readDataKey();
      // / A key another command made a moment before this one took the name is the key, & this one is let go.
      if ($keyWasRead && $keyWasPlaced && $existingId === $newKeyId) $KeyOutcome = 'made';
      else if ($keyWasRead) $KeyOutcome = 'kept';
      if ($keyWasRead) {
        $KeyId = $existingId;
        $KeyNotice = ''; } } }
  $OutcomeIsJudged = (in_array($KeyOutcome, array('kept', 'repaired', 'made', 'recorded'), TRUE) === (preg_match('/^[a-f0-9]{16}$/D', $KeyId) === 1));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyOutcome, $KeyId, $KeyNotice & $OutcomeIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $keyPath, $existingKey, $existingId, $keyFinding, $newKey, $newKeyId, $keyText, $secretsState, $secretsMode, $secretsOwnership, $keyWasRead, $keyIsJudged, $keyWasPlaced, $writeIsJudged, $keyIsRepaired, $keyIsRight, $keyStatus, $randomError, $webAccountNumber, $webGroupNumber, $recordedKeyIds, $recordsWereRead);
  return array($KeyOutcome, $KeyId, $KeyNotice, $OutcomeIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe the installation's data key, for the report -v prints.
// / Accepts whether a library needs it. Returns the row's text & whether it failed, in that order.
// / The key's identifier is named, because every file it encrypts carries it & it says nothing of the key, so an administrator can
// / tell which backup holds the key a library needs. Only root & the web server account may look in Secrets, so for any other
// / account the key is not judged. A key that is missing fails only where a library needs it, & from v5.1.0 says so, because
// / a library at the user level, or one its users may raise, needs it too. Nothing is made, changed or logged, because -v changes nothing.
function describeDataKey($keyIsNeeded) {
  // / Set variables.
  global $RunningAsRoot, $CurrentUser, $ApacheUser, $EnableMemoryProtection;
  $RowText = '';
  $RowFailed = FALSE;
  $keyWasRead = $keyIsJudged = FALSE;
  $dataKey = $keyId = $keyFinding = $keyPath = '';
  $keyStatus = array();
  $webAccountNumber = $webGroupNumber = -1;
  $keyPath = dataKeyPath();
  if (!encryptionIsAvailable()) $RowText = 'FAILED, PHP\'s sodium extension is not loaded, so nothing can be encrypted or decrypted';
  else if ($RunningAsRoot !== TRUE && (string)$CurrentUser !== (string)$ApacheUser) $RowText = 'NOT JUDGED, only root & '.(string)$ApacheUser.' may look in Secrets';
  else {
    list ($keyWasRead, $dataKey, $keyId, $keyFinding, $keyIsJudged) = readDataKey();
    list ($webAccountNumber, $webGroupNumber) = webServerAccountNumbers();
    clearstatcache(TRUE, $keyPath);
    if ($keyWasRead) $keyStatus = @lstat($keyPath);
    if ($keyWasRead && is_array($keyStatus) && (((int)$keyStatus['mode'] & 07777) !== 0640 or ($webGroupNumber >= 0 && (int)$keyStatus['gid'] !== $webGroupNumber)))
      $RowText = 'FAILED, key '.$keyId.' is mode '.sprintf('%04o', (int)$keyStatus['mode'] & 07777).', expected root:'.(string)$ApacheUser.' 0640. Run -fp as root';
    else if ($keyWasRead) $RowText = 'OK, key '.$keyId.', root:'.(string)$ApacheUser.' 0640. Back it up with the libraries';
    else if ($keyFinding === 'missing') $RowText = ($keyIsNeeded === TRUE ? 'FAILED, missing, & a library needs it. Run -fp as root, which makes it or names the backup to restore' : 'NOT PRESENT, -fp makes it');
    else if ($keyFinding === 'untrusted') $RowText = 'FAILED, '.$keyPath.' is not a file root alone may change & only '.(string)$ApacheUser.'\'s group may read, so it is never used & never replaced';
    else $RowText = 'FAILED, '.$keyPath.' is '.$keyFinding.', & it is never replaced. Restore it from a backup'; }
  $RowFailed = (strpos($RowText, 'FAILED') === 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $keyWasRead, $keyIsJudged, $dataKey, $keyId, $keyFinding, $keyPath, $keyStatus, $webAccountNumber, $webGroupNumber, $keyIsNeeded);
  return array($RowText, $RowFailed); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say what a user's key is wrapped with the cost of, from v5.1.0.
// / Accepts nothing. Returns the cost as operations & memory in bytes, joined by a colon, as an account keeps it.
// / It is libsodium's interactive cost for Argon2id, which a sign in pays once beside the password's own hash, & each account keeps the
// / cost its keys were wrapped with, so a cost changed later still opens what an older one wrapped.
function userKeyCost() {
  // / Set variables.
  $KeyCost = '';
  if (defined('SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE') && defined('SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE')) $KeyCost = (int)SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE.':'.(int)SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE;
  return $KeyCost; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a new key for a user, from v5.1.0.
// / Accepts nothing. Returns whether it was made, the key & its identifier, in that order.
// / A user's key is 32 random bytes, named as dataKeyId() names any key a file's key is sealed with.
function makeUserKey() {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyWasMade = FALSE;
  $UserKey = $KeyId = '';
  $makeError = NULL;
  if (userKeysAreAvailable()) {
    try { $UserKey = random_bytes(32); }
    catch (Throwable $makeError) { $UserKey = ''; } }
  if (strlen($UserKey) === 32) $KeyId = dataKeyId($UserKey);
  $KeyWasMade = ($KeyId !== '');
  if (!$KeyWasMade) shredEncryptionBytes($UserKey);
  if (!$KeyWasMade) $UserKey = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyWasMade, $UserKey & $KeyId are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $makeError);
  return array($KeyWasMade, $UserKey, $KeyId); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make the key a user's keys are wrapped with from their password, from v5.1.0.
// / Accepts the password, the account's salt for its keys, as hexadecimal, & the cost they are wrapped with, as userKeyCost() writes it.
// / Returns whether it was made & the key, in that order.
// / It is Argon2id, with a salt of the account's own that is never the salt of the password's hash, so the hash an account keeps
// / says nothing of this key. A cost outside what libsodium allows, or below its interactive floor, is refused, so an account changed
// / on the disk cannot have its keys wrapped more weakly.
function passwordWrapKey($accountPassword, $keySalt, $keyCost) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyWasMade = FALSE;
  $WrapKey = '';
  $saltBytes = '';
  $costParts = array();
  $costOps = $costMemory = 0;
  $deriveError = NULL;
  if (is_string($keySalt) && preg_match('/^[a-f0-9]{32}$/D', $keySalt) === 1) $saltBytes = (string)hex2bin($keySalt);
  if (is_string($keyCost) && preg_match('/^[0-9]{1,2}:[0-9]{7,10}$/D', $keyCost) === 1) $costParts = explode(':', $keyCost);
  if (count($costParts) === 2) list ($costOps, $costMemory) = array((int)$costParts[0], (int)$costParts[1]);
  if (userKeysAreAvailable() && is_string($accountPassword) && $accountPassword !== '' && strlen($saltBytes) === SODIUM_CRYPTO_PWHASH_SALTBYTES
    && $costOps >= (int)SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE && $costOps <= 10 && $costMemory >= (int)SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE && $costMemory <= 1073741824) {
    try { $WrapKey = sodium_crypto_pwhash(32, $accountPassword, $saltBytes, $costOps, $costMemory, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13); }
    catch (Throwable $deriveError) { $WrapKey = ''; } }
  $KeyWasMade = (is_string($WrapKey) && strlen($WrapKey) === 32);
  if (!$KeyWasMade) $WrapKey = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyWasMade & $WrapKey are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $saltBytes, $costParts, $costOps, $costMemory, $deriveError, $accountPassword, $keySalt, $keyCost);
  return array($KeyWasMade, $WrapKey); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to wrap a user's key, so an account can keep it, from v5.1.0.
// / Accepts the key, its identifier & what wraps it, which is a key from passwordWrapKey(). Returns the wrapped key as hexadecimal, or an
// / empty string where it was not wrapped.
// / It is sealed with XChaCha20-Poly1305 under a random nonce, with its identifier bound to the seal, so a wrapped key moved beside
// / another identifier does not open.
function wrapUserKey($userKey, $keyId, $wrapKey) {
  // / Set variables.
  global $EnableMemoryProtection;
  $WrapText = '';
  $wrapNonce = $sealedKey = '';
  $wrapError = NULL;
  if (is_string($userKey) && strlen($userKey) === 32 && is_string($keyId) && preg_match('/^[a-f0-9]{16}$/D', $keyId) === 1 && is_string($wrapKey) && strlen($wrapKey) === 32 && userKeysAreAvailable()) {
    try {
      $wrapNonce = random_bytes(24);
      $sealedKey = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($userKey, 'HRProprietary user key 1|'.$keyId, $wrapNonce, $wrapKey); }
    catch (Throwable $wrapError) { $sealedKey = ''; } }
  if (is_string($sealedKey) && strlen($sealedKey) === 48) $WrapText = bin2hex($wrapNonce.$sealedKey);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $WrapText is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $wrapNonce, $sealedKey, $wrapError, $userKey, $keyId, $wrapKey);
  return $WrapText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open a user's key an account keeps wrapped, from v5.1.0.
// / Accepts the wrapped key, as hexadecimal, its identifier & what wraps it. Returns whether it was opened & the key, in that order.
// / A key is opened only where its seal opens & the key inside is the one its identifier names.
function unwrapUserKey($wrapText, $keyId, $wrapKey) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyWasOpened = FALSE;
  $UserKey = '';
  $wrapBytes = '';
  $openError = NULL;
  if (is_string($wrapText) && preg_match('/^[a-f0-9]{144}$/D', $wrapText) === 1) $wrapBytes = (string)hex2bin($wrapText);
  if (strlen($wrapBytes) === 72 && is_string($keyId) && preg_match('/^[a-f0-9]{16}$/D', $keyId) === 1 && is_string($wrapKey) && strlen($wrapKey) === 32 && userKeysAreAvailable()) {
    try { $UserKey = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($wrapBytes, 24), 'HRProprietary user key 1|'.$keyId, substr($wrapBytes, 0, 24), $wrapKey); }
    catch (Throwable $openError) { $UserKey = FALSE; } }
  $KeyWasOpened = (is_string($UserKey) && strlen($UserKey) === 32 && dataKeyId($UserKey) === $keyId);
  if (!$KeyWasOpened && is_string($UserKey)) shredEncryptionBytes($UserKey);
  if (!$KeyWasOpened) $UserKey = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyWasOpened & $UserKey are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $wrapBytes, $openError, $wrapText, $keyId, $wrapKey);
  return array($KeyWasOpened, $UserKey); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write a recovery key as the text a user keeps, from v5.1.0.
// / Accepts the recovery key's 32 secret bytes. Returns the text, or an empty string where they are not 32 bytes.
// / The bytes & two of a check made from them are written in Crockford's base32, eleven groups of five, so a key typed back is case
// / blind & takes O for 0 & I or L for 1, & its check refuses a key typed wrong before anything is tried, all but once in 65,536 times,
// / when the key it is taken for opens nothing.
function recoveryKeyText($recoverySecret) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RecoveryText = '';
  $keyBytes = $recoveryAlphabet = '';
  $bitBuffer = $bitCount = $byteIndex = 0;
  $recoveryAlphabet = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
  if (is_string($recoverySecret) && strlen($recoverySecret) === 32 && encryptionIsAvailable()) $keyBytes = $recoverySecret.substr(sodium_crypto_generichash($recoverySecret, '', 32), 0, 2);
  for ($byteIndex = 0; $byteIndex < strlen($keyBytes); $byteIndex++) {
    redeclare($bitBuffer, (($bitBuffer << 8) | ord($keyBytes[$byteIndex])) & 0xFFFF);
    redeclare($bitCount, $bitCount + 8);
    while ($bitCount >= 5) {
      redeclare($bitCount, $bitCount - 5);
      $RecoveryText .= $recoveryAlphabet[($bitBuffer >> $bitCount) & 31]; } }
  if ($bitCount > 0) $RecoveryText .= $recoveryAlphabet[($bitBuffer << (5 - $bitCount)) & 31];
  if (strlen($RecoveryText) === 55) $RecoveryText = implode('-', str_split($RecoveryText, 5));
  else $RecoveryText = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RecoveryText is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $keyBytes, $recoveryAlphabet, $bitBuffer, $bitCount, $byteIndex, $recoverySecret);
  return $RecoveryText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make a recovery key for a user, from v5.1.0.
// / Accepts nothing. Returns whether it was made, the text the user keeps & the public half an account keeps, as hexadecimal, in that order.
// / A recovery key is an X25519 key pair. The account keeps only the public half, so each key a user is given later is sealed for the
// / recovery key without it, & only the text the user keeps opens what was sealed.
function makeRecoveryKey() {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyWasMade = FALSE;
  $RecoveryText = $RecoveryPublic = '';
  $recoverySecret = $publicBytes = '';
  $makeError = NULL;
  if (userKeysAreAvailable()) {
    try {
      $recoverySecret = random_bytes(32);
      $publicBytes = sodium_crypto_scalarmult_base($recoverySecret); }
    catch (Throwable $makeError) { $publicBytes = ''; } }
  if (is_string($publicBytes) && strlen($publicBytes) === 32) $RecoveryText = recoveryKeyText($recoverySecret);
  if ($RecoveryText !== '') $RecoveryPublic = bin2hex($publicBytes);
  $KeyWasMade = ($RecoveryText !== '' && $RecoveryPublic !== '');
  shredEncryptionBytes($recoverySecret);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyWasMade, $RecoveryText & $RecoveryPublic are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $recoverySecret, $publicBytes, $makeError);
  return array($KeyWasMade, $RecoveryText, $RecoveryPublic); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read a recovery key a user typed back, from v5.1.0.
// / Accepts the text. Returns whether it was read, the key's secret bytes & its public half, as hexadecimal, in that order.
// / Case, spaces & dashes are ignored, O is read as 0 & I & L as 1. Text that is not 55 characters of the alphabet, or whose check
// / does not match, is not read, so a key mistyped is refused rather than taken for another.
function readRecoveryKey($recoveryText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyWasRead = FALSE;
  $RecoverySecret = $RecoveryPublic = '';
  $typedText = $recoveryAlphabet = $keyBytes = $publicBytes = '';
  $bitBuffer = $bitCount = $characterIndex = $characterValue = 0;
  $textIsWhole = TRUE;
  $readError = NULL;
  $recoveryAlphabet = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
  if (is_string($recoveryText) && strlen($recoveryText) <= 128) $typedText = strtr(strtoupper(str_replace(array('-', ' ', "\t"), '', $recoveryText)), array('O' => '0', 'I' => '1', 'L' => '1'));
  if (strlen($typedText) !== 55) $textIsWhole = FALSE;
  for ($characterIndex = 0; $textIsWhole && $characterIndex < 55; $characterIndex++) {
    redeclare($characterValue, strpos($recoveryAlphabet, $typedText[$characterIndex]));
    if ($characterValue === FALSE) $textIsWhole = FALSE;
    else {
      redeclare($bitBuffer, (($bitBuffer << 5) | (int)$characterValue) & 0xFFFF);
      redeclare($bitCount, $bitCount + 5);
      if ($bitCount >= 8) {
        redeclare($bitCount, $bitCount - 8);
        $keyBytes .= chr(($bitBuffer >> $bitCount) & 0xFF); } } }
  // / The last character carries three bits beyond the 34 bytes, & each is zero in a key this core wrote.
  if ($textIsWhole && ($bitCount !== 3 or ($bitBuffer & 7) !== 0)) $textIsWhole = FALSE;
  if ($textIsWhole && strlen($keyBytes) === 34 && encryptionIsAvailable() && hash_equals(substr(sodium_crypto_generichash(substr($keyBytes, 0, 32), '', 32), 0, 2), substr($keyBytes, 32, 2)))
    $RecoverySecret = substr($keyBytes, 0, 32);
  if (strlen($RecoverySecret) === 32 && userKeysAreAvailable()) {
    try { $publicBytes = sodium_crypto_scalarmult_base($RecoverySecret); }
    catch (Throwable $readError) { $publicBytes = ''; } }
  if (is_string($publicBytes) && strlen($publicBytes) === 32) $RecoveryPublic = bin2hex($publicBytes);
  $KeyWasRead = ($RecoveryPublic !== '');
  if (!$KeyWasRead) shredEncryptionBytes($RecoverySecret);
  if (!$KeyWasRead) $RecoverySecret = '';
  shredEncryptionBytes($keyBytes);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyWasRead, $RecoverySecret & $RecoveryPublic are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $typedText, $recoveryAlphabet, $keyBytes, $publicBytes, $bitBuffer, $bitCount, $characterIndex, $characterValue, $textIsWhole, $readError, $recoveryText);
  return array($KeyWasRead, $RecoverySecret, $RecoveryPublic); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to seal a user's key for their recovery key, from v5.1.0.
// / Accepts the key & the public half of the recovery key, as hexadecimal. Returns the sealed key as hexadecimal, or an empty string
// / where it was not sealed.
// / It is libsodium's sealed box, which only the recovery key's secret half opens, & which the server makes without it.
function sealUserKey($userKey, $recoveryPublic) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SealText = '';
  $sealedKey = '';
  $sealError = NULL;
  if (is_string($userKey) && strlen($userKey) === 32 && is_string($recoveryPublic) && preg_match('/^[a-f0-9]{64}$/D', $recoveryPublic) === 1 && userKeysAreAvailable()) {
    try { $sealedKey = sodium_crypto_box_seal($userKey, (string)hex2bin($recoveryPublic)); }
    catch (Throwable $sealError) { $sealedKey = ''; } }
  if (is_string($sealedKey) && strlen($sealedKey) === 80) $SealText = bin2hex($sealedKey);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SealText is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $sealedKey, $sealError, $userKey, $recoveryPublic);
  return $SealText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open a user's key sealed for a recovery key, from v5.1.0.
// / Accepts the sealed key, as hexadecimal, the recovery key's secret bytes, its public half, as hexadecimal, & the key's identifier.
// / Returns whether it was opened & the key, in that order.
// / A key is opened only where the seal opens & the key inside is the one its identifier names.
function openSealedUserKey($sealText, $recoverySecret, $recoveryPublic, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyWasOpened = FALSE;
  $UserKey = '';
  $keyPair = '';
  $openError = NULL;
  if (is_string($sealText) && preg_match('/^[a-f0-9]{160}$/D', $sealText) === 1 && is_string($recoverySecret) && strlen($recoverySecret) === 32 && is_string($recoveryPublic)
    && preg_match('/^[a-f0-9]{64}$/D', $recoveryPublic) === 1 && is_string($keyId) && preg_match('/^[a-f0-9]{16}$/D', $keyId) === 1 && userKeysAreAvailable()) {
    try {
      $keyPair = sodium_crypto_box_keypair_from_secretkey_and_publickey($recoverySecret, (string)hex2bin($recoveryPublic));
      $UserKey = sodium_crypto_box_seal_open((string)hex2bin($sealText), $keyPair); }
    catch (Throwable $openError) { $UserKey = FALSE; } }
  $KeyWasOpened = (is_string($UserKey) && strlen($UserKey) === 32 && dataKeyId($UserKey) === $keyId);
  if (!$KeyWasOpened && is_string($UserKey)) shredEncryptionBytes($UserKey);
  if (!$KeyWasOpened) $UserKey = '';
  shredEncryptionBytes($keyPair);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyWasOpened & $UserKey are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $keyPair, $openError, $sealText, $recoverySecret, $recoveryPublic, $keyId);
  return array($KeyWasOpened, $UserKey); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to wrap a user's open keys for one sign in, from v5.1.0.
// / Accepts the keys, keyed by identifier with the key new files are sealed with first, the secret of the sign in's key, as the page holds
// / it, & the sign in's identifier. Returns the wrapped keys as hexadecimal, or an empty string where they were not wrapped.
// / What wraps them is made from the secret with BLAKE2b, keyed by it, & the server keeps only the secret's SHA-256, so the keys a sign in
// / keeps on the disk open only for the page that holds its key. Each key is its identifier's 8 bytes & its own 32, & the sign in's
// / identifier is bound to the seal, so keys wrapped for one sign in never open for another. A key that is not the one its identifier
// / names is never wrapped, as it would never open.
// / From v5.1.0 an identifier PHP keeps as an integer is read as the text it was, because PHP turns an array key that is a
// / whole number written in decimal digits into an integer, & about one identifier in 2,000 is one. Such a key was never wrapped, so
// / its user could never keep it in a sign in.
function wrapKeyRing($userKeys, $ringSecret, $signInId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RingText = '';
  $ringBytes = $ringKey = $ringNonce = $sealedRing = $userKey = '';
  $keyId = '';
  $keysAreWhole = TRUE;
  $wrapError = NULL;
  if (!is_array($userKeys) or count($userKeys) === 0 or count($userKeys) > 64) $keysAreWhole = FALSE;
  else foreach ($userKeys as $keyId => $userKey) {
    if (is_int($keyId)) redeclare($keyId, (string)$keyId);
    if (!is_string($keyId) or preg_match('/^[a-f0-9]{16}$/D', $keyId) !== 1 or !is_string($userKey) or strlen($userKey) !== 32 or dataKeyId($userKey) !== $keyId) $keysAreWhole = FALSE;
    else $ringBytes .= (string)hex2bin($keyId).$userKey; }
  if ($keysAreWhole && is_string($ringSecret) && preg_match('/^[a-f0-9]{64}$/D', $ringSecret) === 1 && is_string($signInId) && preg_match('/^[a-f0-9]{32}$/D', $signInId) === 1 && userKeysAreAvailable()) {
    try {
      $ringKey = sodium_crypto_generichash('HRProprietary sign-in key ring 1', (string)hex2bin($ringSecret), 32);
      $ringNonce = random_bytes(24);
      $sealedRing = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($ringBytes, 'HRProprietary sign-in key ring 1|'.$signInId, $ringNonce, $ringKey); }
    catch (Throwable $wrapError) { $sealedRing = ''; } }
  if (is_string($sealedRing) && strlen($sealedRing) === strlen($ringBytes) + 16 && $ringBytes !== '') $RingText = bin2hex($ringNonce.$sealedRing);
  shredEncryptionBytes($ringBytes);
  shredEncryptionBytes($ringKey);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RingText is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $ringBytes, $ringKey, $ringNonce, $sealedRing, $userKey, $keyId, $keysAreWhole, $wrapError, $userKeys, $ringSecret, $signInId);
  return $RingText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open the keys wrapped for one sign in, from v5.1.0.
// / Accepts the wrapped keys, as hexadecimal, the secret of the key a page presented & the sign in's identifier. Returns whether they
// / were opened & the keys, keyed by identifier in the order they were wrapped in, in that order.
// / Keys open only for the secret they were wrapped for, & each must be the key its identifier names, so nothing is taken from a ring
// / that was changed.
function openKeyRing($ringText, $ringSecret, $signInId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RingWasOpened = FALSE;
  $UserKeys = array();
  $ringData = $ringKey = $ringBytes = $userKey = $keyId = '';
  $keysAreWhole = FALSE;
  $keyOffset = 0;
  $openError = NULL;
  if (is_string($ringText) && strlen($ringText) <= 6000 && preg_match('/^(?:[a-f0-9]{2})+$/D', $ringText) === 1) $ringData = (string)hex2bin($ringText);
  if (strlen($ringData) >= 24 + 40 + 16 && is_string($ringSecret) && preg_match('/^[a-f0-9]{64}$/D', $ringSecret) === 1 && is_string($signInId) && preg_match('/^[a-f0-9]{32}$/D', $signInId) === 1
    && userKeysAreAvailable()) {
    try {
      $ringKey = sodium_crypto_generichash('HRProprietary sign-in key ring 1', (string)hex2bin($ringSecret), 32);
      $ringBytes = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($ringData, 24), 'HRProprietary sign-in key ring 1|'.$signInId, substr($ringData, 0, 24), $ringKey); }
    catch (Throwable $openError) { $ringBytes = FALSE; } }
  $keysAreWhole = (is_string($ringBytes) && strlen($ringBytes) > 0 && strlen($ringBytes) % 40 === 0);
  for ($keyOffset = 0; $keysAreWhole && $keyOffset < strlen($ringBytes); $keyOffset += 40) {
    redeclare($keyId, bin2hex(substr($ringBytes, $keyOffset, 8)));
    shredEncryptionBytes($userKey);
    $userKey = substr($ringBytes, $keyOffset + 8, 32);
    if (dataKeyId($userKey) !== $keyId) $keysAreWhole = FALSE;
    else $UserKeys[$keyId] = $userKey; }
  $RingWasOpened = ($keysAreWhole && count($UserKeys) > 0);
  if (!$RingWasOpened) {
    purgeSensitiveMemory($EnableMemoryProtection, $UserKeys);
    $UserKeys = array(); }
  if (is_string($ringBytes)) shredEncryptionBytes($ringBytes);
  shredEncryptionBytes($ringKey);
  shredEncryptionBytes($userKey);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RingWasOpened & $UserKeys are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $ringData, $ringKey, $ringBytes, $userKey, $keyId, $keysAreWhole, $keyOffset, $openError, $ringText, $ringSecret, $signInId);
  return array($RingWasOpened, $UserKeys); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe the form every sealed name is written in, from v5.1.0.
// / Accepts nothing. Returns the form, keyed by what each value is.
// / A sealed name is Prefix, then TagChars letters naming the key that sealed it, then the name's seal & the name itself, sealed &
// / padded to a whole number of BlockBytes, written in Alphabet, which a disk that ignores case cannot confuse. A name of up to
// / MaxBytes is sealed, so the longest is 236 letters, which every disk keeps. Each folder's names are sealed under IvBytes of its own.
function nameFormat() {
  // / Set variables.
  $NameFormat = array();
  $NameFormat = array('Prefix' => '~', 'TagChars' => 4, 'SivBytes' => 16, 'BlockBytes' => 16, 'MaxBytes' => 127, 'IvBytes' => 16, 'Alphabet' => 'abcdefghijklmnopqrstuvwxyz234567',
    'Context' => 'HRPnames');
  return $NameFormat; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether this PHP can seal names as this core does, from v5.1.0.
// / Accepts nothing. Returns TRUE where every sodium function encryptionIsAvailable() names is here, as well as the XChaCha20 stream
// / & the key derivation a sealed name needs, which PHP 8.1 & later offer.
function nameSealingIsAvailable() {
  // / Set variables.
  $SealingIsAvailable = FALSE;
  $SealingIsAvailable = (encryptionIsAvailable() && function_exists('sodium_crypto_stream_xchacha20_xor') && function_exists('sodium_crypto_kdf_derive_from_key')
    && defined('SODIUM_CRYPTO_KDF_KEYBYTES') && SODIUM_CRYPTO_KDF_KEYBYTES === 32);
  return $SealingIsAvailable; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to write bytes in the letters a sealed name is written in, from v5.1.0.
// / Accepts the bytes. Returns the letters, five bits to a letter, the last padded with zero bits, & nothing more.
function encodeNameText($nameBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameText = '';
  $nameFormat = array();
  $bitBuffer = $bitCount = $byteIndex = 0;
  $nameFormat = nameFormat();
  if (is_string($nameBytes)) for ($byteIndex = 0; $byteIndex < strlen($nameBytes); $byteIndex++) {
    $bitBuffer = (($bitBuffer << 8) | ord($nameBytes[$byteIndex])) & 0xFFFF;
    $bitCount += 8;
    while ($bitCount >= 5) {
      $bitCount -= 5;
      $NameText .= $nameFormat['Alphabet'][($bitBuffer >> $bitCount) & 31]; } }
  if ($bitCount > 0) $NameText .= $nameFormat['Alphabet'][($bitBuffer << (5 - $bitCount)) & 31];
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NameText is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $nameFormat, $bitBuffer, $bitCount, $byteIndex, $nameBytes);
  return $NameText; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the bytes the letters of a sealed name hold, from v5.1.0.
// / Accepts the letters. Returns whether they were read & the bytes, in that order.
// / Only letters encodeNameText() would have written are read, so no two spellings ever hold the same bytes.
function decodeNameText($nameText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $TextWasDecoded = FALSE;
  $NameBytes = '';
  $nameFormat = array();
  $bitBuffer = $bitCount = $letterIndex = 0;
  $letterValue = FALSE;
  $lettersAreKnown = TRUE;
  $nameFormat = nameFormat();
  if (!is_string($nameText) or $nameText === '') $lettersAreKnown = FALSE;
  else for ($letterIndex = 0; $letterIndex < strlen($nameText) && $lettersAreKnown; $letterIndex++) {
    $letterValue = strpos($nameFormat['Alphabet'], $nameText[$letterIndex]);
    if ($letterValue === FALSE) $lettersAreKnown = FALSE;
    else {
      $bitBuffer = (($bitBuffer << 5) | (int)$letterValue) & 0xFFFF;
      $bitCount += 5;
      if ($bitCount >= 8) {
        $bitCount -= 8;
        $NameBytes .= chr(($bitBuffer >> $bitCount) & 255); } } }
  // / The letters are only what encodeNameText() writes for the bytes, so what is left over is under a letter & is zero bits.
  $TextWasDecoded = ($lettersAreKnown && $bitCount < 5 && ($bitBuffer & ((1 << $bitCount) - 1)) === 0 && encodeNameText($NameBytes) === $nameText);
  if (!$TextWasDecoded) $NameBytes = '';
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $TextWasDecoded & $NameBytes are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $nameFormat, $bitBuffer, $bitCount, $letterIndex, $letterValue, $lettersAreKnown, $nameText);
  return array($TextWasDecoded, $NameBytes); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the key that sealed a name by the letters every name it seals begins with, from v5.1.0.
// / Accepts the key's identifier. Returns the letters, the first twenty bits of the identifier, or an empty string where it is not one.
// / The identifier says nothing of the key, as dataKeyId() makes it, & every encrypted file's header names it already.
function nameKeyTag($keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyTag = '';
  $nameFormat = array();
  $nameFormat = nameFormat();
  if (is_int($keyId)) $keyId = (string)$keyId;
  if (is_string($keyId) && preg_match('/^[a-f0-9]{16}$/D', $keyId) === 1) $KeyTag = substr(encodeNameText((string)hex2bin(substr($keyId, 0, 6))), 0, $nameFormat['TagChars']);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyTag is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $nameFormat, $keyId);
  return $KeyTag; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make the key that seals & opens names from a data key or a user's key, from v5.1.0.
// / Accepts the key & its identifier. Returns whether it was made & the name key, which carries Tag, the letters its names begin with,
// / Mac, which seals a name, & Enc, which hides it, in that order.
// / Mac & Enc are made from the key with the sodium key derivation, each for a purpose of its own, so neither is ever the key itself, &
// / a name key opens no file. The caller shreds Mac & Enc once it is done with them.
function makeNameKey($sealKey, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyWasMade = FALSE;
  $NameKey = array();
  $nameFormat = array();
  $keyTag = $macKey = $encKey = '';
  $deriveError = NULL;
  $nameFormat = nameFormat();
  $keyTag = nameKeyTag($keyId);
  if ($keyTag !== '' && is_string($sealKey) && strlen($sealKey) === 32 && nameSealingIsAvailable()) {
    try {
      $macKey = sodium_crypto_kdf_derive_from_key(32, 1, $nameFormat['Context'], $sealKey);
      $encKey = sodium_crypto_kdf_derive_from_key(32, 2, $nameFormat['Context'], $sealKey); }
    catch (Throwable $deriveError) { list ($macKey, $encKey) = array('', ''); } }
  if (is_string($macKey) && strlen($macKey) === 32 && is_string($encKey) && strlen($encKey) === 32) {
    $NameKey = array('Tag' => $keyTag, 'Mac' => $macKey, 'Enc' => $encKey);
    $KeyWasMade = TRUE; }
  else {
    shredEncryptionBytes($macKey);
    shredEncryptionBytes($encKey); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyWasMade & $NameKey are not purged, because they are the return values. The key is the caller's, & the caller shreds it.
  purgeSensitiveMemory($EnableMemoryProtection, $nameFormat, $keyTag, $macKey, $encKey, $deriveError, $sealKey, $keyId);
  return array($KeyWasMade, $NameKey); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to seal one name a user gave a file or a folder, under the IV of the folder it is in, from v5.1.0.
// / Accepts the name key, the folder's IV & the name. Returns the sealed name, or an empty string where it cannot be sealed.
// / A name is padded to a whole number of blocks, its seal is BLAKE2b keyed by Mac over the folder's IV & the padded name, & the padded
// / name is hidden with the XChaCha20 stream under Enc, from a nonce made from the seal. One name in one folder is always sealed the
// / same way, so a folder finds a name by sealing it, & the same name in two folders is sealed two ways. A name sealed is never told
// / from another but by its length, rounded up to 16 bytes, & a name of more than MaxBytes is not sealed.
function sealName($nameKey, $folderIv, $plainName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $SealedName = '';
  $nameFormat = array();
  $paddedName = $nameSeal = $nameNonce = $hiddenName = '';
  $padBytes = 0;
  $sealError = NULL;
  $nameFormat = nameFormat();
  if (is_array($nameKey) && isset($nameKey['Tag'], $nameKey['Mac'], $nameKey['Enc']) && is_string($folderIv) && strlen($folderIv) === $nameFormat['IvBytes'] && is_string($plainName)
    && $plainName !== '' && strlen($plainName) <= $nameFormat['MaxBytes'] && nameSealingIsAvailable()) {
    $padBytes = $nameFormat['BlockBytes'] - (strlen($plainName) % $nameFormat['BlockBytes']);
    $paddedName = $plainName.str_repeat(chr($padBytes), $padBytes);
    try {
      $nameSeal = sodium_crypto_generichash($folderIv.$paddedName, (string)$nameKey['Mac'], $nameFormat['SivBytes']);
      $nameNonce = sodium_crypto_generichash($nameSeal, '', 24);
      $hiddenName = sodium_crypto_stream_xchacha20_xor($paddedName, $nameNonce, (string)$nameKey['Enc']); }
    catch (Throwable $sealError) { $hiddenName = ''; } }
  if (is_string($hiddenName) && $hiddenName !== '' && strlen($hiddenName) === strlen($paddedName)) $SealedName = $nameFormat['Prefix'].(string)$nameKey['Tag'].encodeNameText($nameSeal.$hiddenName);
  shredEncryptionBytes($paddedName);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $SealedName is not purged, because it is the return value. The name key is the caller's, & the caller shreds it.
  purgeSensitiveMemory($EnableMemoryProtection, $nameFormat, $paddedName, $nameSeal, $nameNonce, $hiddenName, $padBytes, $sealError, $nameKey, $folderIv, $plainName);
  return $SealedName; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the letters naming the key that sealed a name, where it is a sealed name, from v5.1.0.
// / Accepts the name as it is on the disk. Returns the letters, or an empty string where the name is not written as sealName() writes one.
// / A name is written as a sealed one where it is the Prefix, the letters of a key & the letters of a seal & a padded name of one to eight
// / blocks, so a name a user gave a file, or another program did, is told apart from one this core sealed by its form alone.
function sealedNameTag($diskName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $KeyTag = '';
  $nameFormat = array();
  $bodyLength = $blockCount = 0;
  $nameFormat = nameFormat();
  if (is_string($diskName) && strlen($diskName) > 1 + $nameFormat['TagChars'] && $diskName[0] === $nameFormat['Prefix'] && strspn($diskName, $nameFormat['Alphabet'], 1) === strlen($diskName) - 1) {
    $bodyLength = strlen($diskName) - 1 - $nameFormat['TagChars'];
    for ($blockCount = 1; $blockCount <= intdiv($nameFormat['MaxBytes'], $nameFormat['BlockBytes']) + 1 && $KeyTag === ''; $blockCount++)
      if ($bodyLength === intdiv(($nameFormat['SivBytes'] + $blockCount * $nameFormat['BlockBytes']) * 8 + 4, 5)) $KeyTag = substr($diskName, 1, $nameFormat['TagChars']); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $KeyTag is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $nameFormat, $bodyLength, $blockCount, $diskName);
  return $KeyTag; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to open a sealed name, under the IV of the folder it is in, with whichever of some name keys sealed it, from v5.1.0.
// / Accepts the name keys, keyed by the identifier of the key each was made from, the folder's IV & the name as it is on the disk.
// / Returns whether it was opened, the name & the identifier of the key that opened it, in that order.
// / Only a key whose letters the name begins with is tried, & a name opens only where its seal is the one its folder's IV & what it
// / hides make, so a name moved to another folder, changed or sealed by another key never opens as anything. A name that does not open
// / is not one this request can read, & its caller shows it as it is on the disk.
// / Returns no sanity check of its own, because the name it opened is one its seal vouches for, or nothing.
function openSealedName($nameKeys, $folderIv, $diskName) {
  // / Set variables.
  global $EnableMemoryProtection;
  $NameWasOpened = FALSE;
  $PlainName = $KeyId = '';
  $nameFormat = $nameKey = array();
  $keyTag = $sealedBytes = $nameSeal = $hiddenName = $nameNonce = $paddedName = $checkSeal = $keyIndex = '';
  $textWasDecoded = FALSE;
  $padBytes = 0;
  $openError = NULL;
  $nameFormat = nameFormat();
  $keyTag = sealedNameTag($diskName);
  if ($keyTag !== '' && is_array($nameKeys) && is_string($folderIv) && strlen($folderIv) === $nameFormat['IvBytes'] && nameSealingIsAvailable())
    list ($textWasDecoded, $sealedBytes) = decodeNameText(substr((string)$diskName, 1 + $nameFormat['TagChars']));
  if ($textWasDecoded && strlen($sealedBytes) > $nameFormat['SivBytes'] && (strlen($sealedBytes) - $nameFormat['SivBytes']) % $nameFormat['BlockBytes'] === 0) {
    $nameSeal = substr($sealedBytes, 0, $nameFormat['SivBytes']);
    $hiddenName = substr($sealedBytes, $nameFormat['SivBytes']);
    foreach ($nameKeys as $keyIndex => $nameKey) {
      if ($NameWasOpened or !is_array($nameKey) or (string)($nameKey['Tag'] ?? '') !== $keyTag or !isset($nameKey['Mac'], $nameKey['Enc'])) continue;
      try {
        redeclare($nameNonce, sodium_crypto_generichash($nameSeal, '', 24));
        shredEncryptionBytes($paddedName);
        $paddedName = sodium_crypto_stream_xchacha20_xor($hiddenName, $nameNonce, (string)$nameKey['Enc']);
        redeclare($checkSeal, sodium_crypto_generichash($folderIv.$paddedName, (string)$nameKey['Mac'], $nameFormat['SivBytes'])); }
      catch (Throwable $openError) { redeclare($checkSeal, ''); }
      if (!is_string($checkSeal) or strlen($checkSeal) !== $nameFormat['SivBytes'] or !hash_equals($nameSeal, $checkSeal)) continue;
      redeclare($padBytes, ord($paddedName[strlen($paddedName) - 1]));
      if ($padBytes >= 1 && $padBytes <= $nameFormat['BlockBytes'] && $padBytes < strlen($paddedName) && substr($paddedName, -$padBytes) === str_repeat(chr($padBytes), $padBytes)) {
        $PlainName = substr($paddedName, 0, strlen($paddedName) - $padBytes);
        $KeyId = (string)$keyIndex;
        $NameWasOpened = TRUE; } } }
  shredEncryptionBytes($paddedName);
  if (!$NameWasOpened) list ($PlainName, $KeyId) = array('', '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $NameWasOpened, $PlainName & $KeyId are not purged, because they are the return values. The name keys are the caller's, & the
  // / caller shreds them.
  purgeSensitiveMemory($EnableMemoryProtection, $nameFormat, $nameKey, $keyTag, $sealedBytes, $nameSeal, $hiddenName, $nameNonce, $paddedName, $checkSeal, $keyIndex, $textWasDecoded, $padBytes, $openError, $nameKeys, $folderIv, $diskName);
  return array($NameWasOpened, $PlainName, $KeyId); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to make the IV the names in one folder are sealed under, from v5.1.0.
// / Accepts nothing. Returns the line a folder keeps it on, IV & its sixteen random bytes as hexadecimal, or an empty string where
// / PHP cannot make random bytes.
function makeNameIvText() {
  // / Set variables.
  global $EnableMemoryProtection;
  $IvText = '';
  $nameFormat = array();
  $randomError = NULL;
  $nameFormat = nameFormat();
  try { $IvText = 'IV '.bin2hex(random_bytes($nameFormat['IvBytes']))."\n"; }
  catch (Throwable $randomError) { $IvText = ''; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $IvText is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $nameFormat, $randomError);
  return $IvText; }
// / -----------------------------------------------------------------------------------
?>
