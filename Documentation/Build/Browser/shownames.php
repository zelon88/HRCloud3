<?php
// HRCloud3 v1.1.3. Opens every name beneath a folder of a library as its user sees it, with sodium alone, as ABOUT_ENCRYPTION.txt
// describes a sealed name, & prints them as one line of JSON, so the browser check finds on the disk a file a page shows. HRCloud3's
// own, from v1.1.0, & in the repository from v1.1.3. Nothing of the Engine's is loaded, so a name it opens is one the document describes.
// Usage: php shownames.php <folder> <data key file or ''> <keys record or ''> <password or ''>
// browsercheck.py runs it inside the sandbox, as root. It reads what it is handed & writes nothing.
// Each entry is the path on the disk & the path a user sees beneath the folder, whether it is a folder, whether its name was sealed &
// opened, & the key its file's header names. Plain lists every name on the disk that is not sealed, & never a folder's IV file.

// Reads RFC 4648 base32 in lowest case without padding, or NULL where a letter is not one or what is left over is not zero.
function base32Read($letters) {
  $bits = '';
  for ($letterIndex = 0; $letterIndex < strlen($letters); $letterIndex++) {
    $letterValue = strpos('abcdefghijklmnopqrstuvwxyz234567', $letters[$letterIndex]);
    if ($letterValue === FALSE) return NULL;
    $bits .= str_pad(decbin($letterValue), 5, '0', STR_PAD_LEFT); }
  $bytes = '';
  for ($bitIndex = 0; $bitIndex + 8 <= strlen($bits); $bitIndex += 8) $bytes .= chr(bindec(substr($bits, $bitIndex, 8)));
  if (strpos(substr($bits, strlen($bytes) * 8), '1') !== FALSE) return NULL;
  return $bytes; }

// Writes bytes as RFC 4648 base32 in lowest case without padding.
function base32Write($bytes) {
  $bits = '';
  for ($byteIndex = 0; $byteIndex < strlen($bytes); $byteIndex++) $bits .= str_pad(decbin(ord($bytes[$byteIndex])), 8, '0', STR_PAD_LEFT);
  $letters = '';
  for ($bitIndex = 0; $bitIndex < strlen($bits); $bitIndex += 5) $letters .= 'abcdefghijklmnopqrstuvwxyz234567'[bindec(str_pad(substr($bits, $bitIndex, 5), 5, '0'))];
  return $letters; }

// Names a key as ABOUT_ENCRYPTION.txt names one, by BLAKE2b of a fixed text keyed by the key.
function keyIdOf($someKey) {
  return bin2hex(substr(sodium_crypto_generichash('HRProprietary data key identifier 1', $someKey, 16), 0, 8)); }

// Makes the two halves that seal & open the names a key seals, & the four letters a sealed name names it by.
function nameKeyOf($sealKey, $keyId) {
  return array('Tag' => substr(base32Write(hex2bin(substr($keyId, 0, 6))), 0, 4), 'Id' => $keyId,
    'Mac' => sodium_crypto_kdf_derive_from_key(32, 1, 'HRPnames', $sealKey), 'Enc' => sodium_crypto_kdf_derive_from_key(32, 2, 'HRPnames', $sealKey)); }

// Opens one name a key sealed under a folder's IV, or hands back NULL where no key it is handed opens it.
function openName($nameKeys, $folderIv, $diskName) {
  if (strlen($folderIv) !== 16 or strlen($diskName) < 5 or $diskName[0] !== '~') return NULL;
  $sealedBytes = base32Read(substr($diskName, 5));
  if (!is_string($sealedBytes) or strlen($sealedBytes) < 32 or (strlen($sealedBytes) - 16) % 16 !== 0) return NULL;
  $syntheticIv = substr($sealedBytes, 0, 16);
  foreach ($nameKeys as $nameKey) {
    if ($nameKey['Tag'] !== substr($diskName, 1, 4)) continue;
    $paddedName = sodium_crypto_stream_xchacha20_xor(substr($sealedBytes, 16), sodium_crypto_generichash($syntheticIv, '', 24), $nameKey['Enc']);
    if (!hash_equals(sodium_crypto_generichash($folderIv.$paddedName, $nameKey['Mac'], 16), $syntheticIv)) continue;
    $padLength = ord(substr($paddedName, -1));
    if ($padLength < 1 or $padLength > 16 or substr($paddedName, -$padLength) !== str_repeat(chr($padLength), $padLength)) continue;
    return array(substr($paddedName, 0, -$padLength), $nameKey['Id']); }
  return NULL; }

// Reads the IV a folder keeps its names sealed under, as 16 bytes, or an empty string where it keeps none.
function folderIvOf($folderPath) {
  clearstatcache();
  return (preg_match('/\AIV ([a-f0-9]{32})\n\z/', (string)@file_get_contents($folderPath.'/ .hrcloud3-iv'), $ivMatch) === 1) ? hex2bin($ivMatch[1]) : ''; }

// Names the key a stored file's header says sealed it, or an empty string where it is not encrypted.
function sealedWith($filePath) {
  $headerStart = (string)@file_get_contents($filePath, FALSE, NULL, 0, 32);
  return (strlen($headerStart) === 32 && substr($headerStart, 0, 8) === 'HRPCRYPT') ? bin2hex(substr($headerStart, 24, 8)) : ''; }

// Walks a folder, & every folder in it, & gathers each entry as its user sees it.
function walkShown($nameKeys, $rootPath, $diskRelative, $shownRelative, &$entries, &$plainNames) {
  $folderPath = $rootPath.($diskRelative === '' ? '' : '/'.$diskRelative);
  $folderIv = folderIvOf($folderPath);
  $folderNames = @scandir($folderPath);
  if (!is_array($folderNames)) return;
  foreach ($folderNames as $diskName) {
    if ($diskName === '.' or $diskName === '..' or $diskName === ' .hrcloud3-iv') continue;
    $openedName = openName($nameKeys, $folderIv, $diskName);
    $shownName = is_array($openedName) ? $openedName[0] : $diskName;
    $entryDisk = ($diskRelative === '' ? '' : $diskRelative.'/').$diskName;
    $entryShown = ($shownRelative === '' ? '' : $shownRelative.'/').$shownName;
    $isFolder = is_dir($rootPath.'/'.$entryDisk) && !is_link($rootPath.'/'.$entryDisk);
    if ($diskName[0] !== '~') $plainNames[] = $entryDisk;
    $entries[] = array('Disk' => $entryDisk, 'Shown' => $entryShown, 'Folder' => $isFolder, 'Opened' => is_array($openedName),
      'NameKey' => is_array($openedName) ? $openedName[1] : '', 'FileKey' => $isFolder ? '' : sealedWith($rootPath.'/'.$entryDisk));
    if ($isFolder) walkShown($nameKeys, $rootPath, $entryDisk, $entryShown, $entries, $plainNames); } }

// It is a tool for the command line alone, & a web server that hands it a request is answered 404.
if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }
$rootPath = rtrim((string)($argv[1] ?? ''), '/');
$dataKeyPath = (string)($argv[2] ?? '');
$keysPath = (string)($argv[3] ?? '');
$password = (string)($argv[4] ?? '');
$nameKeys = $keyIds = array();
if ($dataKeyPath !== '' && preg_match('/^Key ([a-f0-9]{64})$/m', (string)@file_get_contents($dataKeyPath), $keyMatch) === 1) {
  $dataKey = hex2bin($keyMatch[1]);
  $nameKeys[] = nameKeyOf($dataKey, keyIdOf($dataKey)); }
if ($keysPath !== '' && $password !== '') {
  $keysText = (string)@file_get_contents($keysPath);
  $keyRecord = (strpos($keysText, "\n") !== FALSE) ? json_decode(substr($keysText, strpos($keysText, "\n") + 1), TRUE) : NULL;
  foreach ((is_array($keyRecord) ? (array)($keyRecord['Keys'] ?? array()) : array()) as $keyEntry) {
    $wrapText = (string)($keyEntry['Wrap'] ?? '');
    $keyCost = (string)($keyRecord['KeyCost'] ?? '');
    if (strlen($wrapText) !== 144 or substr_count($keyCost, ':') !== 1) continue;
    list ($costOps, $costMemory) = explode(':', $keyCost);
    $wrapKey = sodium_crypto_pwhash(32, $password, hex2bin((string)($keyRecord['KeySalt'] ?? '')), (int)$costOps, (int)$costMemory, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
    $userKey = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr(hex2bin($wrapText), 24), 'HRProprietary user key 1|'.(string)$keyEntry['Id'], substr(hex2bin($wrapText), 0, 24), $wrapKey);
    if (is_string($userKey) && keyIdOf($userKey) === (string)$keyEntry['Id']) $nameKeys[] = nameKeyOf($userKey, (string)$keyEntry['Id']); } }
foreach ($nameKeys as $nameKey) $keyIds[] = $nameKey['Id'];
$entries = $plainNames = array();
walkShown($nameKeys, $rootPath, '', '', $entries, $plainNames);
echo json_encode(array('Keys' => $keyIds, 'Entries' => $entries, 'Plain' => $plainNames), JSON_UNESCAPED_SLASHES)."\n";
