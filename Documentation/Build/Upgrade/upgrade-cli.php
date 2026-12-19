<?php
// HRCloud3 v1.1.5. The upgrade test, from the release before this one, v1.1.4, to this one. HRCloud3's own, from v1.0.4, & in the
// repository from v1.1.3. Each release changes it to begin at the release before it, & to hold what that release changes.
//
//   cd /path/to/HRCloud3
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Upgrade/upgrade-cli.php <v1.1.4 tree> <v1.1.5 tree>
//
// Run it from the root of either tree, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run. Each tree is
// a whole release, as git archive gives one: v1.1.4 is commit b86982c of zelon88/HRCloud3, & c4d20bd, which adds only the release gate's
// workflow, installs the same. Neither tree is changed.
// It installs v1.1.4 as an administrator would, with one value changed, Drive at the user level & Vault at the install level, compressing,
// & adds alice, a user, & dana, whom --account --admin makes an administrator. alice uploads to both, makes a recovery key & types her
// password wrong once.
// Then v1.1.5 is unpacked into Application. config.php lacks --Sign In Upload Pass Window--, which canon v5.1.5 adds, so every command
// but --config --repair halts with 28000 & names it, until --config --repair adds it & -fp runs, as README.md says. config.php keeps every
// value set & stays v1.1.1, & -v finds nothing failed & names canon v5.1.5's Engine & Authentication Core as HRCloud3 carries them, & the
// Storage Core 5.1.5ur. The sign in alice held under v1.1.4 is traded as it was, & again with a trade's number, & a trade asked again is
// answered with the same key. It gives a pass, which signs in an upload to Drive sent with a key two trades spent, sealed with her key.
// The password she typed wrong under v1.1.4 keeps her from nothing, & she reads every file as it was.
// Mail is handed to /bin/true, so nothing leaves the machine. It prints each check, as ok or FAIL, & how many passed & failed, & exits 0
// only where every check passed. It removes nothing itself. Everything it installs is in the memory the runner gives /DATA & /var/www/html.
// See Documentation/Build/Tests/README.txt.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }
if ($argc !== 3 or !is_file($argv[1].'/cloudCore.php') or !is_file($argv[2].'/cloudCore.php')) { fwrite(STDERR, "Usage: php upgrade-cli.php <v1.1.4 tree> <v1.1.5 tree>\n"); exit(64); }
if (getenv('HRP_INSTALL') !== '1') { fwrite(STDERR, "Run this inside Documentation/Build/Tests/contained-install.sh, which gives it an installation of its own. Nothing was run.\n"); exit(64); }
list (, $oldTree, $newTree) = $argv;
$hosted = '/var/www/html/HRProprietary/HRCloud3';
$installed = '/DATA/HRCloud3/Application';
$passed = $failed = 0;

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
function cgi($body, $contentType) {
  global $hosted;
  $environment = array('REDIRECT_STATUS=200', 'GATEWAY_INTERFACE=CGI/1.1', 'REQUEST_METHOD=POST', 'QUERY_STRING=', 'SCRIPT_FILENAME='.$hosted.'/cloudCore.php',
    'SCRIPT_NAME=/HRProprietary/HRCloud3/cloudCore.php', 'REQUEST_URI=/HRProprietary/HRCloud3/cloudCore.php', 'SERVER_NAME=localhost', 'SERVER_PORT=80',
    'REMOTE_ADDR=127.0.0.1', 'HTTP_HOST=localhost', 'HTTP_USER_AGENT=upgrade-cli', 'SERVER_PROTOCOL=HTTP/1.1', 'CONTENT_TYPE='.$contentType,
    'CONTENT_LENGTH='.strlen($body));
  list ($status, $answer) = run(array_merge(array('runuser', '-u', 'www-data', '--', 'env', '-i'), $environment, array('php-cgi', '-d', 'sendmail_path=/bin/true')), '/tmp', $body);
  $split = strpos($answer, "\r\n\r\n");
  return ($split === FALSE) ? $answer : substr($answer, $split + 4); }

// Sends a form as a page's script sends one.
function web($fields) {
  return cgi(http_build_query($fields), 'application/x-www-form-urlencoded'); }

// Uploads one file into a folder of a library, as the Files page does, & from v1.1.5 with the pass its page took for it, where one is given.
function upload($signInKey, $library, $folder, $name, $text, $uploadPass = '') {
  $boundary = '----up'.bin2hex(random_bytes(6));
  $body = '';
  $fields = array('StorageAction' => 'upload', 'StorageLibrary' => $library, 'StorageFolder' => $folder, 'SignInKey' => $signInKey) + (($uploadPass !== '') ? array('SignInPass' => $uploadPass) : array());
  foreach ($fields as $field => $value) {
    $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"".$field."\"\r\n\r\n".$value."\r\n"; }
  $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"StorageUpload[]\"; filename=\"".$name."\"\r\nContent-Type: application/octet-stream\r\n\r\n".$text."\r\n--".$boundary."--\r\n";
  return cgi($body, 'multipart/form-data; boundary='.$boundary); }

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

// v1.1.4, as an administrator installs it, with one value changed, Drive at the user level & Vault at the install level, compressing.
run(array('mkdir', '-p', $hosted), '/');
run(array('cp', '-a', $oldTree.'/.', $hosted.'/'), '/');
list ($status, $said) = run(array('php', 'cloudCore.php', '--config', '--repair'), $hosted);
$configPath = $hosted.'/Resources/config.php';
file_put_contents($configPath, str_replace("\n\$DeleteThreshold = 60;\n", "\n\$DeleteThreshold = 61;\n", (string)file_get_contents($configPath)));
$driveNone = "'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none')";
$driveUser = "'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user'),\n  'Vault' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'Compression' => 'on')";
file_put_contents($configPath, str_replace($driveNone, $driveUser, (string)file_get_contents($configPath)));
list ($status, $said) = run(array('php', 'cloudCore.php', '-fp'), $hosted);
check('v1.1.4 installs, with Drive at the user level & Vault at the install level, compressing', $status === 0 && strpos((string)file_get_contents($installed.'/Resources/versionInfo.php'), "'v1.1.4'") !== FALSE
  && strpos((string)file_get_contents($installed.'/Resources/config.php'), $driveUser) !== FALSE, $said);
$alicePassword = account('alice', 'alice@example.com');
$danaPassword = account('dana', 'dana@example.com');
list ($adminStatus, $adminSaid) = run(array('php', $installed.'/cloudCore.php', '--account', '--admin', 'dana'), '/');
$aliceOld = (string)(reply(web(array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => $alicePassword)))['Key'] ?? '');
$danaOld = (string)(reply(web(array('SignInAction' => 'signin', 'SignInUsername' => 'dana', 'SignInPassword' => $danaPassword)))['Key'] ?? '');
$aliceUploaded = reply(upload($aliceOld, 'Drive', '', 'before.txt', 'kept before the upgrade'));
$aliceVaulted = reply(upload($aliceOld, 'Vault', '', 'vault.txt', $ledger));
$aliceRecovery = reply(web(array('SignInAction' => 'recovery-make', 'SignInKey' => $aliceOld, 'SignInPassword' => $alicePassword)));
$aliceWrong = reply(web(array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => 'not her password')));
check('under v1.1.4 alice uploads to Drive & to Vault, makes a recovery key & types her password wrong once, & dana, an administrator, signs in',
  $adminStatus === 0 && $aliceOld !== '' && $danaOld !== '' && ($aliceUploaded['Outcome'] ?? '') === 'uploaded' && ($aliceVaulted['Outcome'] ?? '') === 'uploaded'
  && ($aliceRecovery['Outcome'] ?? '') === 'recovery-made' && ($aliceWrong['Outcome'] ?? '') === 'credentials-wrong',
  json_encode(array($aliceUploaded, $aliceVaulted, $aliceRecovery['Outcome'] ?? '', $aliceWrong['Outcome'] ?? '')));

// The upgrade, as README.md says: the release unpacked over Application, --config --repair & -fp. Until the repair, every command but it
// halts, because config.php lacks a setting v1.1.5 needs.
run(array('cp', '-a', $newTree.'/.', $installed.'/'), '/');
list ($beforeStatus, $beforeSaid) = run(array('php', $installed.'/cloudCore.php', '-v'), '/');
check('before the repair -v halts with 28000, & names the one setting config.php lacks, --Sign In Upload Pass Window--', $beforeStatus !== 0
  && preg_match('/-28000, .*The config\.php file is missing 1 required setting\(s\)\..* Missing Variables: SignInUploadPassWindow$/m', $beforeSaid) === 1,
  implode(' | ', array_slice(explode("\n", trim($beforeSaid)), -4)));
list ($repairStatus, $repairSaid) = run(array('php', $installed.'/cloudCore.php', '--config', '--repair'), '/', "YES\n");
list ($fpStatus, $fpSaid) = run(array('php', $installed.'/cloudCore.php', '-fp'), '/');
list ($verboseStatus, $verboseSaid) = run(array('php', $installed.'/cloudCore.php', '-v'), '/');
$configText = (string)file_get_contents($installed.'/Resources/config.php');
check('v1.1.5 is unpacked, repaired & installed, & -fp exits 0 & says the repair finished', $repairStatus === 0 && $fpStatus === 0
  && strpos((string)file_get_contents($installed.'/Resources/versionInfo.php'), "'v1.1.5'") !== FALSE && strpos($fpSaid, 'the repair is not finished') === FALSE,
  'repair '.$repairStatus.' fp '.$fpStatus.' | '.implode(' | ', array_slice(explode("\n", trim($repairSaid.$fpSaid)), -8)));
check('the repair adds --Sign In Upload Pass Window--, 5, & nothing else, & config.php keeps every value set & stays v1.1.1',
  preg_match('/^\$ConfigVersion = \'v1\.1\.1\';$/m', $configText) === 1 && preg_match('/^\$SignInUploadPassWindow = 5;$/m', $configText) === 1
  && substr_count($configText, 'Added automatically on ') === 1 && strpos($configText, "\n\$DeleteThreshold = 61;\n") !== FALSE && strpos($configText, $driveUser) !== FALSE,
  implode(' | ', preg_grep('/ConfigVersion|Added automatically|DeleteThreshold|SignInUploadPassWindow/', explode("\n", $configText))));
check('-v finds nothing failed, & names v1.1.5, the Engine 5.1.5ur with its Environment Core 5.1.2, & the Setup Core 5.1.2 & the Authentication Core 5.1.5ur',
  strpos($verboseSaid, 'check(s) failed') === FALSE && strpos($verboseSaid, "HRCloud3 1.1.5\n") !== FALSE
  && preg_match('/^  Engine +5\.1\.5ur, requires 5\.1\.5ur$/m', $verboseSaid) === 1 && preg_match('/^ +& its Environment Core 5\.1\.2, requires 5\.1\.2$/m', $verboseSaid) === 1
  && preg_match('/^  Setup Core +OK, 5\.1\.2$/m', $verboseSaid) === 1 && preg_match('/^  Authentication Core +OK, 5\.1\.5ur$/m', $verboseSaid) === 1,
  implode(' | ', preg_grep('/FAILED|failed|HRCloud3 1|Engine|Environment Core|Setup Core|Authentication Core/', explode("\n", $verboseSaid))));
check('-v names the Storage Core 5.1.5ur, & the App Core 5.1.4ur & Notes, which may be served',
  preg_match('/^  Storage Core +OK, 5\.1\.5ur$/m', $verboseSaid) === 1 && preg_match('/^  App Core +OK, 5\.1\.4ur$/m', $verboseSaid) === 1
  && strpos($verboseSaid, "Apps\n  Notes                       OK, 1.0.0, Notes, may ask for storage\n") !== FALSE, implode(' | ', preg_grep('/App Core|Notes|Storage Core/', explode("\n", $verboseSaid))));

// alice's sign in from v1.1.4 is traded as it was, & again with a trade's number, & gives a pass.
$aliceTraded = reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $aliceOld)));
$aliceKey = (string)($aliceTraded['Key'] ?? '');
$tradeNonce = bin2hex(random_bytes(16));
$aliceNumbered = reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $aliceKey, 'SignInNonce' => $tradeNonce)));
$aliceAgain = reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $aliceKey, 'SignInNonce' => $tradeNonce)));
$aliceKey = (string)($aliceNumbered['Key'] ?? '');
check('her sign in from v1.1.4 is traded as it was, & again with a trade\'s number, & the trade asked again is answered with the same key',
  ($aliceTraded['Outcome'] ?? '') === 'exchanged' && ($aliceNumbered['Outcome'] ?? '') === 'exchanged' && ($aliceAgain['Outcome'] ?? '') === 'exchanged'
  && $aliceKey !== '' && (string)($aliceAgain['Key'] ?? '') === $aliceKey,
  json_encode(array($aliceTraded['Outcome'] ?? '', $aliceNumbered['Outcome'] ?? '', $aliceAgain['Outcome'] ?? '', $aliceKey !== '' && (string)($aliceAgain['Key'] ?? '') === $aliceKey)));
$alicePass = reply(web(array('SignInAction' => 'pass', 'SignInKey' => $aliceKey)));
$passKey = $aliceKey;
$aliceKey = (string)(reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $aliceKey)))['Key'] ?? '');
$aliceKey = (string)(reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $aliceKey)))['Key'] ?? '');
$passUploaded = reply(upload($passKey, 'Drive', '', 'passed.txt', 'sent with a pass after the upgrade', (string)($alicePass['Pass'] ?? '')));
$passSent = web(array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'passed.txt', 'SignInKey' => $aliceKey));
check('it gives a pass, which signs in an upload to Drive sent with a key two trades spent, & Drive keeps it sealed with her key, as it reads back',
  ($alicePass['Outcome'] ?? '') === 'pass' && $aliceKey !== '' && ($passUploaded['Outcome'] ?? '') === 'uploaded' && $passSent === 'sent with a pass after the upgrade',
  json_encode(array($alicePass['Outcome'] ?? '', $passUploaded, strlen($passSent))));

// The password she typed wrong under v1.1.4 keeps her from nothing, & she reads every file as it was.
$aliceAnew = reply(web(array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => $alicePassword)));
check('the password she typed wrong under v1.1.4 keeps her from nothing, & she signs in anew', ($aliceAnew['Outcome'] ?? '') === 'signed-in', json_encode($aliceAnew));
$beforeSent = web(array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'before.txt', 'SignInKey' => $aliceKey));
$vaultSent = web(array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'vault.txt', 'SignInKey' => $aliceKey));
check('alice reads every file as it was', $beforeSent === 'kept before the upgrade' && $vaultSent === $ledger, json_encode(array(strlen($beforeSent), strlen($vaultSent))));
list ($fpStatus, $fpSaid) = run(array('php', $installed.'/cloudCore.php', '-fp'), '/');
check('-fp still exits 0', $fpStatus === 0 && strpos($fpSaid, 'the repair is not finished') === FALSE, implode(' | ', array_slice(explode("\n", trim($fpSaid)), -4)));
print($passed.' check(s) passed, '.$failed." failed.\n");
exit($failed === 0 ? 0 : 1);
