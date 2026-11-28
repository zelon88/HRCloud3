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
// / v5.0.0ur.
// / The Encryption Core, one of the Engine's cores, from HRCloud3 v1.0.2.
// / It encrypts what the Storage Core keeps in a library an administrator puts at the install level, & decrypts it as it is read.
// / A file is encrypted in chunks of 64 KiB, each sealed with XChaCha20-Poly1305 on its own, so any part of a file can be read &
// / checked without the rest, & a Range request opens only the chunks it asks for.
// / Each file has a random key of its own, sealed in the file's header by the installation's data key. The data key is a file of its
// / own in Secrets beside the install secret, & is never the install secret, so rotating or replacing that secret leaves every file
// / readable. Every function it seals & opens with is PHP's sodium extension's, which the Engine's half of the dependency manifest names.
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
$EncryptionCoreVersion = 'v5.0.0ur';
// / -----------------------------------------------------------------------------------


// / -----------------------------------------------------------------------------------
// / A function to describe the format every encrypted file is written in.
// / Accepts nothing. Returns the format, keyed by what each value is.
// / Magic opens every encrypted file. Version is the format's, & Domain says which key seals each file's key, 1 being the
// / installation's data key. A file is a header of HeaderBytes, then its chunks, each ChunkBytes of what was stored, the last fewer
// / or none, & each followed by a seal of TagBytes. A file's own key is SealedBytes once it is sealed in its header.
function encryptionFormat() {
  // / Set variables.
  $EncryptionFormat = array();
  $EncryptionFormat = array('Magic' => 'HRPCRYPT', 'Version' => 1, 'Domain' => 1, 'HeaderBytes' => 128, 'ChunkBytes' => 65536, 'TagBytes' => 16, 'SealedBytes' => 48);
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
// / A function to say whether a level an administrator gave a library is one this core knows.
// / Accepts the level. Returns TRUE for none & install.
// / None keeps a library's files as they are stored. Install encrypts each with a key of its own, sealed by the installation's data key.
function encryptionLevelIsUsable($encryptionLevel) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LevelIsUsable = FALSE;
  $LevelIsUsable = ($encryptionLevel === 'none' or $encryptionLevel === 'install');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionLevel);
  return $LevelIsUsable; }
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
    $EncryptionHeader = array('Length' => $plainBytes, 'KeyId' => bin2hex(substr($headerBytes, 24, 8)), 'Prefix' => substr($headerBytes, 32, 16),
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
// / Returns a sanity check, because it is longer than 35 lines. The header is whole & the file's key is 32 bytes where it was made.
function makeEncryptionHeader($plainBytes, $dataKey, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HeaderWasMade = $HeaderIsJudged = FALSE;
  $HeaderBytes = $FileKey = '';
  $EncryptionHeader = array();
  $encryptionFormat = array();
  $countBytes = $keyIdBytes = $boundBytes = $wrapNonce = $sealedKey = '';
  $headerWasDescribed = $sealWasMade = FALSE;
  $sealError = NULL;
  $encryptionFormat = encryptionFormat();
  $countBytes = encryptionCountBytes($plainBytes);
  if (is_string($keyId) && preg_match('/^[a-f0-9]{16}$/D', $keyId) === 1) $keyIdBytes = (string)hex2bin($keyId);
  if ($countBytes !== '' && strlen($keyIdBytes) === 8 && is_string($dataKey) && strlen($dataKey) === 32 && encryptedFileBytes($plainBytes) > 0 && encryptionIsAvailable()) {
    try {
      $FileKey = random_bytes(32);
      $boundBytes = $encryptionFormat['Magic'].chr($encryptionFormat['Version']).chr($encryptionFormat['Domain'])."\x00\x00".pack('V', $encryptionFormat['ChunkBytes']).$countBytes.$keyIdBytes.random_bytes(16);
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
  $HeaderIsJudged = ($HeaderWasMade === (strlen($HeaderBytes) === $encryptionFormat['HeaderBytes'] && strlen($FileKey) === 32 && isset($EncryptionHeader['Hash'])));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $HeaderWasMade, $HeaderBytes, $EncryptionHeader, $FileKey & $HeaderIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $countBytes, $keyIdBytes, $boundBytes, $wrapNonce, $sealedKey, $headerWasDescribed, $sealWasMade, $sealError, $plainBytes, $dataKey, $keyId);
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
function readEncryptionHeader($fileHandle, $fileBytes) {
  // / Set variables.
  global $EnableMemoryProtection;
  $HeaderState = 'plain';
  $EncryptionHeader = array();
  $encryptionFormat = $chunkBytes = array();
  $headerBytes = '';
  $lengthIsUsable = $headerWasDescribed = FALSE;
  $plainBytes = 0;
  $encryptionFormat = encryptionFormat();
  if (is_resource($fileHandle) && is_int($fileBytes) && $fileBytes >= $encryptionFormat['HeaderBytes'] && @fseek($fileHandle, 0) === 0)
    $headerBytes = readEncryptionBytes($fileHandle, $encryptionFormat['HeaderBytes']);
  if (strlen($headerBytes) === $encryptionFormat['HeaderBytes']) $chunkBytes = unpack('V', substr($headerBytes, 12, 4));
  if (is_array($chunkBytes) && isset($chunkBytes[1]) && (int)$chunkBytes[1] === $encryptionFormat['ChunkBytes'] && substr($headerBytes, 0, 8) === $encryptionFormat['Magic']
    && ord($headerBytes[8]) === $encryptionFormat['Version'] && ord($headerBytes[9]) === $encryptionFormat['Domain'] && substr($headerBytes, 10, 2) === "\x00\x00"
    && substr($headerBytes, 120, 8) === str_repeat("\x00", 8)) {
    $HeaderState = 'cut';
    list ($lengthIsUsable, $plainBytes) = encryptionBytesCount(substr($headerBytes, 16, 8));
    if ($lengthIsUsable && encryptedFileBytes($plainBytes) === $fileBytes) list ($headerWasDescribed, $EncryptionHeader) = describeEncryptionHeader($headerBytes, $plainBytes);
    if ($headerWasDescribed) $HeaderState = 'whole';
    else $EncryptionHeader = array('KeyId' => bin2hex(substr($headerBytes, 24, 8))); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $HeaderState & $EncryptionHeader are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $chunkBytes, $headerBytes, $lengthIsUsable, $headerWasDescribed, $plainBytes, $fileHandle, $fileBytes);
  return array($HeaderState, $EncryptionHeader); }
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
// / Returns a sanity check, because it is longer than 35 lines. The bytes written are what a file of that length takes where it is whole.
function encryptFileStream($sourceHandle, $plainBytes, $targetHandle, $dataKey, $keyId) {
  // / Set variables.
  global $EnableMemoryProtection;
  $StreamWasEncrypted = $StreamIsJudged = FALSE;
  $BytesWritten = 0;
  $encryptionFormat = $encryptionHeader = array();
  $headerBytes = $fileKey = $plainChunk = $sealedChunk = $trailingByte = '';
  $headerWasMade = $headerIsJudged = $chunkWasSealed = $streamFailed = $chunkIsLast = FALSE;
  $chunkIndex = $chunkLength = 0;
  $encryptionFormat = encryptionFormat();
  if (is_resource($sourceHandle) && is_resource($targetHandle)) list ($headerWasMade, $headerBytes, $encryptionHeader, $fileKey, $headerIsJudged) = makeEncryptionHeader($plainBytes, $dataKey, $keyId);
  if ($headerWasMade && $headerIsJudged && @fwrite($targetHandle, $headerBytes) === strlen($headerBytes)) {
    $BytesWritten = strlen($headerBytes);
    for ($chunkIndex = 0; $chunkIndex < $encryptionHeader['Chunks'] && !$streamFailed; $chunkIndex++) {
      redeclare($chunkIsLast, ($chunkIndex === $encryptionHeader['Chunks'] - 1));
      redeclare($chunkLength, $chunkIsLast ? $plainBytes - $chunkIndex * $encryptionFormat['ChunkBytes'] : $encryptionFormat['ChunkBytes']);
      shredEncryptionBytes($plainChunk);
      $plainChunk = readEncryptionBytes($sourceHandle, $chunkLength);
      if (strlen($plainChunk) !== $chunkLength) $streamFailed = TRUE;
      else {
        shredEncryptionBytes($sealedChunk);
        list ($chunkWasSealed, $sealedChunk) = cryptEncryptionChunk(TRUE, $plainChunk, $chunkIndex, $chunkIsLast, $encryptionHeader['Prefix'], $encryptionHeader['Hash'], $fileKey);
        if (!$chunkWasSealed or @fwrite($targetHandle, $sealedChunk) !== strlen($sealedChunk)) $streamFailed = TRUE;
        else $BytesWritten += strlen($sealedChunk); } }
    // / A handle that holds more than the length it was said to hold is not the file it was said to be.
    if (!$streamFailed) $trailingByte = readEncryptionBytes($sourceHandle, 1);
    if ($trailingByte !== '') $streamFailed = TRUE;
    $StreamWasEncrypted = (!$streamFailed && @fflush($targetHandle) && $BytesWritten === encryptedFileBytes($plainBytes)); }
  $StreamIsJudged = (!$StreamWasEncrypted or $BytesWritten === encryptedFileBytes($plainBytes));
  shredEncryptionBytes($plainChunk);
  shredEncryptionBytes($sealedChunk);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $encryptionHeader, $headerBytes, $fileKey, $plainChunk, $sealedChunk, $trailingByte, $headerWasMade, $headerIsJudged, $chunkWasSealed, $streamFailed, $chunkIsLast, $chunkIndex, $chunkLength, $sourceHandle, $plainBytes, $targetHandle, $dataKey, $keyId);
  return array($StreamWasEncrypted, $BytesWritten, $StreamIsJudged); }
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
// / Returns a sanity check, because it is longer than 35 lines. The bytes written are what was asked for where every one was written.
function decryptFileRange($fileHandle, $encryptionHeader, $fileKey, $firstByte, $lastByte, $targetHandle, $flushOutput) {
  // / Set variables.
  global $EnableMemoryProtection;
  $RangeWasDecrypted = $RangeIsJudged = FALSE;
  $BytesWritten = 0;
  $encryptionFormat = array();
  $sealedChunk = $plainChunk = $sentPart = '';
  $chunkWasOpened = $rangeFailed = $chunkIsLast = $rangeIsUsable = FALSE;
  $chunkIndex = $firstChunk = $lastChunk = $chunkLength = $partStart = $partEnd = $bytesAsked = 0;
  $encryptionFormat = encryptionFormat();
  $rangeIsUsable = (is_resource($fileHandle) && is_resource($targetHandle) && is_array($encryptionHeader) && isset($encryptionHeader['Length'], $encryptionHeader['Chunks'], $encryptionHeader['Prefix'], $encryptionHeader['Hash'])
    && is_int($firstByte) && is_int($lastByte));
  if ($rangeIsUsable && $encryptionHeader['Length'] === 0) {
    // / A file of nothing holds one chunk of nothing, sealed as the last, which is opened & writes nothing.
    if (@fseek($fileHandle, $encryptionFormat['HeaderBytes']) === 0) $sealedChunk = readEncryptionBytes($fileHandle, $encryptionFormat['TagBytes']);
    list ($chunkWasOpened, $plainChunk) = cryptEncryptionChunk(FALSE, $sealedChunk, 0, TRUE, $encryptionHeader['Prefix'], $encryptionHeader['Hash'], $fileKey);
    $RangeWasDecrypted = ($chunkWasOpened && $plainChunk === ''); }
  else if ($rangeIsUsable && $firstByte >= 0 && $lastByte >= $firstByte && $lastByte < $encryptionHeader['Length']) {
    $bytesAsked = $lastByte - $firstByte + 1;
    $firstChunk = intdiv($firstByte, $encryptionFormat['ChunkBytes']);
    $lastChunk = intdiv($lastByte, $encryptionFormat['ChunkBytes']);
    for ($chunkIndex = $firstChunk; $chunkIndex <= $lastChunk && !$rangeFailed; $chunkIndex++) {
      redeclare($chunkIsLast, ($chunkIndex === $encryptionHeader['Chunks'] - 1));
      redeclare($chunkLength, $chunkIsLast ? $encryptionHeader['Length'] - $chunkIndex * $encryptionFormat['ChunkBytes'] : $encryptionFormat['ChunkBytes']);
      shredEncryptionBytes($sealedChunk);
      shredEncryptionBytes($plainChunk);
      shredEncryptionBytes($sentPart);
      if (@fseek($fileHandle, $encryptionFormat['HeaderBytes'] + $chunkIndex * ($encryptionFormat['ChunkBytes'] + $encryptionFormat['TagBytes'])) !== 0) $rangeFailed = TRUE;
      else {
        $sealedChunk = readEncryptionBytes($fileHandle, $chunkLength + $encryptionFormat['TagBytes']);
        list ($chunkWasOpened, $plainChunk) = cryptEncryptionChunk(FALSE, $sealedChunk, $chunkIndex, $chunkIsLast, $encryptionHeader['Prefix'], $encryptionHeader['Hash'], $fileKey);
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
            if (connection_aborted() !== 0) $rangeFailed = TRUE; } } } }
    $RangeWasDecrypted = (!$rangeFailed && $BytesWritten === $bytesAsked); }
  $RangeIsJudged = (!$RangeWasDecrypted or $BytesWritten === $bytesAsked);
  shredEncryptionBytes($sentPart);
  shredEncryptionBytes($plainChunk);
  shredEncryptionBytes($sealedChunk);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $sealedChunk, $plainChunk, $sentPart, $chunkWasOpened, $rangeFailed, $chunkIsLast, $rangeIsUsable, $chunkIndex, $firstChunk, $lastChunk, $chunkLength, $partStart, $partEnd, $bytesAsked, $fileHandle, $encryptionHeader, $fileKey, $firstByte, $lastByte, $targetHandle, $flushOutput);
  return array($RangeWasDecrypted, $BytesWritten, $RangeIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to say whether one chunk of an encrypted file opens, without handing on anything it holds.
// / Accepts the handle on the file, its header, the file's key & the chunk's index. Returns TRUE when it opens.
// / A download checks the first chunk it sends before it sends anything, so a file damaged there is answered as unavailable, rather
// / than sent as a download that stops.
function encryptedChunkOpens($fileHandle, $encryptionHeader, $fileKey, $chunkIndex) {
  // / Set variables.
  global $EnableMemoryProtection;
  $ChunkOpens = FALSE;
  $encryptionFormat = array();
  $sealedChunk = $plainChunk = '';
  $chunkIsLast = $chunkWasOpened = FALSE;
  $chunkLength = 0;
  $encryptionFormat = encryptionFormat();
  if (is_resource($fileHandle) && is_array($encryptionHeader) && isset($encryptionHeader['Length'], $encryptionHeader['Chunks'], $encryptionHeader['Prefix'], $encryptionHeader['Hash'])
    && is_int($chunkIndex) && $chunkIndex >= 0 && $chunkIndex < $encryptionHeader['Chunks']) {
    $chunkIsLast = ($chunkIndex === $encryptionHeader['Chunks'] - 1);
    $chunkLength = $chunkIsLast ? $encryptionHeader['Length'] - $chunkIndex * $encryptionFormat['ChunkBytes'] : $encryptionFormat['ChunkBytes'];
    if (@fseek($fileHandle, $encryptionFormat['HeaderBytes'] + $chunkIndex * ($encryptionFormat['ChunkBytes'] + $encryptionFormat['TagBytes'])) === 0) $sealedChunk = readEncryptionBytes($fileHandle, $chunkLength + $encryptionFormat['TagBytes']);
    list ($chunkWasOpened, $plainChunk) = cryptEncryptionChunk(FALSE, $sealedChunk, $chunkIndex, $chunkIsLast, $encryptionHeader['Prefix'], $encryptionHeader['Hash'], $fileKey);
    $ChunkOpens = ($chunkWasOpened && strlen($plainChunk) === $chunkLength); }
  shredEncryptionBytes($plainChunk);
  shredEncryptionBytes($sealedChunk);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $encryptionFormat, $sealedChunk, $plainChunk, $chunkIsLast, $chunkWasOpened, $chunkLength, $fileHandle, $encryptionHeader, $fileKey, $chunkIndex);
  return $ChunkOpens; }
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
        // / The key is on the disk before it is given its name, where PHP has fsync(), from 8.1, so a power cut cannot leave the name
        // / holding nothing, while files it encrypted a moment later survive.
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
// / account the key is not judged. A key that is missing fails only where a library needs it. Nothing is made, changed or logged,
// / because -v changes nothing.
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
    else if ($keyFinding === 'missing') $RowText = ($keyIsNeeded === TRUE ? 'FAILED, missing, & a library is at the install level. Run -fp as root, which makes it or names the backup to restore' : 'NOT PRESENT, -fp makes it');
    else if ($keyFinding === 'untrusted') $RowText = 'FAILED, '.$keyPath.' is not a file root alone may change & only '.(string)$ApacheUser.'\'s group may read, so it is never used & never replaced';
    else $RowText = 'FAILED, '.$keyPath.' is '.$keyFinding.', & it is never replaced. Restore it from a backup'; }
  $RowFailed = (strpos($RowText, 'FAILED') === 0);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $keyWasRead, $keyIsJudged, $dataKey, $keyId, $keyFinding, $keyPath, $keyStatus, $webAccountNumber, $webGroupNumber, $keyIsNeeded);
  return array($RowText, $RowFailed); }
// / -----------------------------------------------------------------------------------
?>
