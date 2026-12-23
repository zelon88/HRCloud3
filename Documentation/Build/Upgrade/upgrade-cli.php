<?php
// HRCloud3 v1.1.6. The upgrade test, from the release before this one, v1.1.5, to this one. HRCloud3's own, from v1.0.4, & in the
// repository from v1.1.3. Each release changes it to begin at the release before it, & to hold what that release changes.
//
//   cd /path/to/HRCloud3
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Upgrade/upgrade-cli.php <v1.1.5 tree> <v1.1.6 tree>
//
// Run it from the root of either tree, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run. Each tree is
// a whole release, as git archive gives one: v1.1.5 is commit 32d0d3d of zelon88/HRCloud3, whose tree is 46e1b3c. Neither tree is
// changed.
// It installs v1.1.5 as an administrator would, with one value changed, Drive at the user level & Vault at the install level, compressing,
// & adds alice, a user, & dana, whom --account --admin makes an administrator. alice uploads to both, a picture to Drive among them, &
// writes a note into Apps/Notes in Drive, as Notes keeps one.
// Then v1.1.6 is unpacked into Application. It adds no setting, so -v finds none missing before the repair, --config --repair adds
// nothing, & -fp runs, as README.md says. config.php keeps every value set & stays v1.1.1, & -v finds nothing failed & names the Storage
// Core 5.1.0ur, its own number in canon, the App Core 5.1.4ur, & Notes 1.0.1, Images & Music, which may be served. The sign in alice
// held under v1.1.5 is traded as it was, & gives a pass, which signs in an upload sent with a key two trades spent, sealed with her key.
// Her Files page is told of Images & Music, & the app page opens her picture with Images. Her picture is read as Images reads it, with
// its version, & her note, kept under v1.1.5, is read with its version & written over with it, & a write that names the version it
// was before is refused, changed. She reads every file as it was.
// Mail is handed to /bin/true, so nothing leaves the machine. It prints each check, as ok or FAIL, & how many passed & failed, & exits 0
// only where every check passed. It removes nothing itself. Everything it installs is in the memory the runner gives /DATA & /var/www/html.
// See Documentation/Build/Tests/README.txt.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }
if ($argc !== 3 or !is_file($argv[1].'/cloudCore.php') or !is_file($argv[2].'/cloudCore.php')) { fwrite(STDERR, "Usage: php upgrade-cli.php <v1.1.5 tree> <v1.1.6 tree>\n"); exit(64); }
if (getenv('HRP_INSTALL') !== '1') { fwrite(STDERR, "Run this inside Documentation/Build/Tests/contained-install.sh, which gives it an installation of its own. Nothing was run.\n"); exit(64); }
list (, $oldTree, $newTree) = $argv;
$hosted = '/var/www/html/HRProprietary/HRCloud3';
$installed = '/DATA/HRCloud3/Application';
$passed = $failed = 0;
$lastHeaders = '';

// Runs a command without a shell, in a folder, with what it reads handed to it, & hands back its exit status & everything it said.
function run($arguments, $folder, $input = '') {
  $pipes = array();
  $process = proc_open($arguments, array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, $folder);
  fwrite($pipes[0], $input);
  fclose($pipes[0]);
  $said = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
  fclose($pipes[1]);
  fclose($pipes[2]);
  return array(proc_close($process), $said); }

// Sends the loader one request through php-cgi as the web server account, as Apache would hand it over, & hands back what it answered.
// The headers it was answered with are kept in $lastHeaders, from v1.1.6, where a version is read.
function cgi($body, $contentType) {
  global $hosted, $lastHeaders;
  $environment = array('REDIRECT_STATUS=200', 'GATEWAY_INTERFACE=CGI/1.1', 'REQUEST_METHOD=POST', 'QUERY_STRING=', 'SCRIPT_FILENAME='.$hosted.'/cloudCore.php',
    'SCRIPT_NAME=/HRProprietary/HRCloud3/cloudCore.php', 'REQUEST_URI=/HRProprietary/HRCloud3/cloudCore.php', 'SERVER_NAME=localhost', 'SERVER_PORT=80',
    'REMOTE_ADDR=127.0.0.1', 'HTTP_HOST=localhost', 'HTTP_USER_AGENT=upgrade-cli', 'SERVER_PROTOCOL=HTTP/1.1', 'CONTENT_TYPE='.$contentType,
    'CONTENT_LENGTH='.strlen($body));
  list ($status, $answer) = run(array_merge(array('runuser', '-u', 'www-data', '--', 'env', '-i'), $environment, array('php-cgi', '-d', 'sendmail_path=/bin/true')), '/tmp', $body);
  $split = strpos($answer, "\r\n\r\n");
  $lastHeaders = ($split === FALSE) ? '' : substr($answer, 0, $split);
  return ($split === FALSE) ? $answer : substr($answer, $split + 4); }

// Sends a form as a page's script sends one.
function web($fields) {
  return cgi(http_build_query($fields), 'application/x-www-form-urlencoded'); }

// Sends a form with one file, as a page's script sends an upload or a write.
function withFile($fields, $name, $text) {
  $boundary = '----up'.bin2hex(random_bytes(6));
  $body = '';
  foreach ($fields as $field => $value) {
    $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"".$field."\"\r\n\r\n".$value."\r\n"; }
  $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"StorageUpload[]\"; filename=\"".$name."\"\r\nContent-Type: application/octet-stream\r\n\r\n".$text."\r\n--".$boundary."--\r\n";
  return cgi($body, 'multipart/form-data; boundary='.$boundary); }

// Uploads one file into a folder of a library, as the Files page does, with the pass its page took for it, where one is given.
function upload($signInKey, $library, $folder, $name, $text, $uploadPass = '') {
  return withFile(array('StorageAction' => 'upload', 'StorageLibrary' => $library, 'StorageFolder' => $folder, 'SignInKey' => $signInKey)
    + (($uploadPass !== '') ? array('SignInPass' => $uploadPass) : array()), $name, $text); }

// Writes one note into Apps/Notes in Drive, as Notes keeps one, new or over the one that is there, & from v1.1.6 naming the version it
// expects to replace, where one is given.
function writeNote($signInKey, $name, $text, $writeMode, $expectedVersion = '') {
  return withFile(array('StorageAction' => 'write', 'StorageLibrary' => 'Drive', 'StorageFolder' => 'Apps/Notes', 'StorageName' => $name, 'StorageWriteMode' => $writeMode,
    'SignInKey' => $signInKey) + (($expectedVersion !== '') ? array('StorageWriteExpect' => $expectedVersion) : array()), $name, $text); }

// The version the last answer carried, as Storage-Version, or nothing where it carried none.
function lastVersion() {
  global $lastHeaders;
  return (preg_match('/^Storage-Version: ([a-f0-9]{32})\r?$/mi', $lastHeaders, $versionMatch) === 1) ? $versionMatch[1] : ''; }

// Reads the one line of JSON an action is answered with, which is the last line of what the loader sent, or nothing where there is none.
function reply($page) {
  $lines = explode("\n", trim($page));
  $decoded = json_decode((string)end($lines), TRUE);
  if (!is_array($decoded)) return array();
  if (isset($decoded['Storage'])) return $decoded['Storage'];
  if (isset($decoded['SignIn'])) return $decoded['SignIn'];
  return isset($decoded['Assistant']) ? $decoded['Assistant'] : $decoded; }

// Says whether a check held, & counts it.
function check($name, $condition, $detail = '') {
  global $passed, $failed;
  if ($condition) { $passed++; print('  ok    '.$name."\n"); }
  else { $failed++; print('  FAIL  '.$name.'  ['.substr(str_replace("\n", ' | ', $detail), 0, 1600)."]\n"); } }

// Adds an account from the command line, as root, & hands back the password --account --add shows once.
function account($accountUsername, $accountAddress) {
  global $installed;
  list ($status, $said) = run(array('php', $installed.'/cloudCore.php', '--account', '--add', $accountUsername, $accountAddress), '/');
  return (preg_match('/\b[A-Za-z0-9]{20}\b/', $said, $found) === 1) ? $found[0] : ''; }

$ledger = str_repeat("A line of a ledger that says the same thing again, as ledgers do.\n", 3000);
$picture = "\x89PNG\r\n\x1a\n".str_repeat("a picture kept before the upgrade\n", 40);

// v1.1.5, as an administrator installs it, with one value changed, Drive at the user level & Vault at the install level, compressing.
run(array('mkdir', '-p', $hosted), '/');
run(array('cp', '-a', $oldTree.'/.', $hosted.'/'), '/');
list ($status, $said) = run(array('php', 'cloudCore.php', '--config', '--repair'), $hosted);
$configPath = $hosted.'/Resources/config.php';
file_put_contents($configPath, str_replace("\n\$DeleteThreshold = 60;\n", "\n\$DeleteThreshold = 61;\n", (string)file_get_contents($configPath)));
$driveNone = "'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none')";
$driveUser = "'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user'),\n  'Vault' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'Compression' => 'on')";
file_put_contents($configPath, str_replace($driveNone, $driveUser, (string)file_get_contents($configPath)));
list ($status, $said) = run(array('php', 'cloudCore.php', '-fp'), $hosted);
check('v1.1.5 installs, with Drive at the user level & Vault at the install level, compressing', $status === 0 && strpos((string)file_get_contents($installed.'/Resources/versionInfo.php'), "'v1.1.5'") !== FALSE
  && strpos((string)file_get_contents($installed.'/Resources/config.php'), $driveUser) !== FALSE, $said);
$alicePassword = account('alice', 'alice@example.com');
$danaPassword = account('dana', 'dana@example.com');
list ($adminStatus, $adminSaid) = run(array('php', $installed.'/cloudCore.php', '--account', '--admin', 'dana'), '/');
$aliceOld = (string)(reply(web(array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => $alicePassword)))['Key'] ?? '');
$danaOld = (string)(reply(web(array('SignInAction' => 'signin', 'SignInUsername' => 'dana', 'SignInPassword' => $danaPassword)))['Key'] ?? '');
$aliceUploaded = reply(upload($aliceOld, 'Drive', '', 'before.txt', 'kept before the upgrade'));
$pictureUploaded = reply(upload($aliceOld, 'Drive', '', 'beach.png', $picture));
$aliceVaulted = reply(upload($aliceOld, 'Vault', '', 'vault.txt', $ledger));
$appsMade = reply(web(array('StorageAction' => 'folder', 'StorageLibrary' => 'Drive', 'StorageFolder' => '', 'StorageNewName' => 'Apps', 'SignInKey' => $aliceOld)));
$notesMade = reply(web(array('StorageAction' => 'folder', 'StorageLibrary' => 'Drive', 'StorageFolder' => 'Apps', 'StorageNewName' => 'Notes', 'SignInKey' => $aliceOld)));
$noteWritten = reply(writeNote($aliceOld, 'Plans.txt', 'kept under v1.1.5', 'new'));
check('under v1.1.5 alice uploads to Drive, a picture among it, & to Vault, Notes keeps a note of hers in Drive, & dana, an administrator, signs in',
  $adminStatus === 0 && $aliceOld !== '' && $danaOld !== '' && ($aliceUploaded['Outcome'] ?? '') === 'uploaded' && ($pictureUploaded['Outcome'] ?? '') === 'uploaded'
  && ($aliceVaulted['Outcome'] ?? '') === 'uploaded' && ($appsMade['Outcome'] ?? '') === 'made' && ($notesMade['Outcome'] ?? '') === 'made' && ($noteWritten['Outcome'] ?? '') === 'written',
  json_encode(array($aliceUploaded, $pictureUploaded, $aliceVaulted, $appsMade, $notesMade, $noteWritten)));

// The upgrade, as README.md says: the release unpacked over Application, --config --repair & -fp. v1.1.6 adds no setting, so nothing
// halts before the repair, & the repair adds nothing.
run(array('cp', '-a', $newTree.'/.', $installed.'/'), '/');
list ($beforeStatus, $beforeSaid) = run(array('php', $installed.'/cloudCore.php', '-v'), '/');
check('before the repair -v names v1.1.6, & finds no setting missing, because v1.1.6 adds none', strpos($beforeSaid, "HRCloud3 1.1.6\n") !== FALSE
  && strpos($beforeSaid, '28000') === FALSE && strpos($beforeSaid, 'Missing Variables') === FALSE, implode(' | ', array_slice(explode("\n", trim($beforeSaid)), -4)));
list ($repairStatus, $repairSaid) = run(array('php', $installed.'/cloudCore.php', '--config', '--repair'), '/', "YES\n");
list ($fpStatus, $fpSaid) = run(array('php', $installed.'/cloudCore.php', '-fp'), '/');
list ($verboseStatus, $verboseSaid) = run(array('php', $installed.'/cloudCore.php', '-v'), '/');
$configText = (string)file_get_contents($installed.'/Resources/config.php');
check('v1.1.6 is unpacked, repaired & installed, & -fp exits 0 & says the repair finished', $repairStatus === 0 && $fpStatus === 0
  && strpos((string)file_get_contents($installed.'/Resources/versionInfo.php'), "'v1.1.6'") !== FALSE && strpos($fpSaid, 'the repair is not finished') === FALSE,
  'repair '.$repairStatus.' fp '.$fpStatus.' | '.implode(' | ', array_slice(explode("\n", trim($repairSaid.$fpSaid)), -8)));
check('the repair adds nothing, & config.php keeps every value set & stays v1.1.1', preg_match('/^\$ConfigVersion = \'v1\.1\.1\';$/m', $configText) === 1
  && preg_match('/^\$SignInUploadPassWindow = 5;$/m', $configText) === 1 && substr_count($configText, 'Added automatically on ') === 0
  && strpos($configText, "\n\$DeleteThreshold = 61;\n") !== FALSE && strpos($configText, $driveUser) !== FALSE,
  implode(' | ', preg_grep('/ConfigVersion|Added automatically|DeleteThreshold|SignInUploadPassWindow/', explode("\n", $configText))));
check('-v finds nothing failed, & names v1.1.6, the Engine 5.1.5ur, the Authentication Core 5.1.5ur, the Storage Core 5.1.0ur, its own number in canon, & the App Core 5.1.4ur',
  strpos($verboseSaid, 'check(s) failed') === FALSE && strpos($verboseSaid, "HRCloud3 1.1.6\n") !== FALSE && preg_match('/^  Engine +5\.1\.5ur, requires 5\.1\.5ur$/m', $verboseSaid) === 1
  && preg_match('/^  Authentication Core +OK, 5\.1\.5ur$/m', $verboseSaid) === 1 && preg_match('/^  Storage Core +OK, 5\.1\.0ur$/m', $verboseSaid) === 1
  && preg_match('/^  App Core +OK, 5\.1\.4ur$/m', $verboseSaid) === 1,
  implode(' | ', preg_grep('/FAILED|failed|HRCloud3 1|Engine|Authentication Core|Storage Core|App Core/', explode("\n", $verboseSaid))));
check('-v names Notes 1.0.1, Images & Music, which may be served, & what each opens', strpos($verboseSaid, "Apps\n  Notes                       OK, 1.0.1, Notes, may ask for storage\n") !== FALSE
  && strpos($verboseSaid, "  Images                      OK, 1.0.0, Images, opens png, jpg, jpeg, gif, webp, avif, bmp, svg, ico\n") !== FALSE
  && strpos($verboseSaid, "  Music                       OK, 1.0.0, Music, opens mp3, m4a, aac, ogg, oga, opus, wav, flac, weba\n") !== FALSE,
  implode(' | ', preg_grep('/Apps|Notes|Images|Music/', explode("\n", $verboseSaid))));

// alice's sign in from v1.1.5 is traded as it was, & gives a pass, as v1.1.5 gave one.
$aliceTraded = reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $aliceOld)));
$aliceKey = (string)($aliceTraded['Key'] ?? '');
$danaTraded = reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $danaOld)));
check('her sign in from v1.1.5 is traded as it was, & so is dana\'s', ($aliceTraded['Outcome'] ?? '') === 'exchanged' && $aliceKey !== '' && ($danaTraded['Outcome'] ?? '') === 'exchanged',
  json_encode(array($aliceTraded['Outcome'] ?? '', $danaTraded['Outcome'] ?? '')));
$alicePass = reply(web(array('SignInAction' => 'pass', 'SignInKey' => $aliceKey)));
$passKey = $aliceKey;
$aliceKey = (string)(reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $aliceKey)))['Key'] ?? '');
$aliceKey = (string)(reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $aliceKey)))['Key'] ?? '');
$passUploaded = reply(upload($passKey, 'Drive', '', 'passed.txt', 'sent with a pass after the upgrade', (string)($alicePass['Pass'] ?? '')));
$passSent = web(array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'passed.txt', 'SignInKey' => $aliceKey));
check('it gives a pass, which signs in an upload to Drive sent with a key two trades spent, & Drive keeps it sealed with her key, as it reads back',
  ($alicePass['Outcome'] ?? '') === 'pass' && $aliceKey !== '' && ($passUploaded['Outcome'] ?? '') === 'uploaded' && $passSent === 'sent with a pass after the upgrade',
  json_encode(array($alicePass['Outcome'] ?? '', $passUploaded, strlen($passSent))));

// From v1.1.6 her Files page is told of the apps that open files, & the app page opens her picture with Images, as her Files page posts it.
$filesPage = web(array('page' => 'files', 'SignInKey' => $aliceKey));
check('her Files page is told of Images & Music, & what each opens', strpos($filesPage, '"openers":[{"Name":"Images","Title":"Images","Opens":["png","jpg","jpeg","gif","webp","avif","bmp","svg","ico"]},'
  .'{"Name":"Music","Title":"Music","Opens":["mp3","m4a","aac","ogg","oga","opus","wav","flac","weba"]}]') !== FALSE, substr($filesPage, 0, 1600));
$appPage = web(array('page' => 'app', 'App' => 'Images', 'AppOpenLibrary' => 'Drive', 'AppOpenFolder' => '', 'AppOpenName' => 'beach.png', 'SignInKey' => $aliceKey));
check('the app page opens her picture from before the upgrade with Images, & names it in its bar', strpos($appPage, "class='hrc3-app-bar'") !== FALSE
  && strpos($appPage, '"opened":{"Library":"Drive","Folder":"","Name":"beach.png","Kind":"png"}') !== FALSE && strpos($appPage, '<title>Images - HRCloud3</title>') !== FALSE,
  substr($appPage, 0, 1600));
$pictureSent = web(array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageFolder' => '', 'StorageName' => 'beach.png', 'SignInKey' => $aliceKey));
$pictureVersion = lastVersion();
check('her picture is read as Images reads it, whole, with its version', $pictureSent === $picture && $pictureVersion !== '', $GLOBALS['lastHeaders']);

// From v1.1.6 her note, kept under v1.1.5, is read with its version, is written over with it, & a write that names the version it was
// before is refused, changed, & keeps what was written since.
$noteSent = web(array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageFolder' => 'Apps/Notes', 'StorageName' => 'Plans.txt', 'SignInKey' => $aliceKey));
$firstVersion = lastVersion();
$noteOver = reply(writeNote($aliceKey, 'Plans.txt', 'written after the upgrade', 'over', $firstVersion));
$secondVersion = lastVersion();
check('her note from v1.1.5 is read with its version, & a write over that names it is written, & answered with the version it wrote', $noteSent === 'kept under v1.1.5'
  && $firstVersion !== '' && ($noteOver['Outcome'] ?? '') === 'written' && $secondVersion !== '' && $secondVersion !== $firstVersion,
  json_encode(array(strlen($noteSent), $firstVersion, $noteOver, $secondVersion)));
$noteStale = reply(writeNote($aliceKey, 'Plans.txt', 'written over what was written since', 'over', $firstVersion));
$noteNow = web(array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageFolder' => 'Apps/Notes', 'StorageName' => 'Plans.txt', 'SignInKey' => $aliceKey));
check('a write that names the version her note was before is refused, changed, & what was written since is kept', ($noteStale['Outcome'] ?? '') === 'changed'
  && $noteNow === 'written after the upgrade' && lastVersion() === $secondVersion, json_encode(array($noteStale, $noteNow)));

// She reads every file as it was.
$beforeSent = web(array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'before.txt', 'SignInKey' => $aliceKey));
$vaultSent = web(array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'vault.txt', 'SignInKey' => $aliceKey));
check('alice reads every file as it was', $beforeSent === 'kept before the upgrade' && $vaultSent === $ledger, json_encode(array(strlen($beforeSent), strlen($vaultSent))));
list ($fpStatus, $fpSaid) = run(array('php', $installed.'/cloudCore.php', '-fp'), '/');
check('-fp still exits 0', $fpStatus === 0 && strpos($fpSaid, 'the repair is not finished') === FALSE, implode(' | ', array_slice(explode("\n", trim($fpSaid)), -4)));
print($passed.' check(s) passed, '.$failed." failed.\n");
exit($failed === 0 ? 0 : 1);
