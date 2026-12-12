<?php
// HRCloud3 v1.1.4. The upgrade test, from the release before this one, v1.1.3, to this one. HRCloud3's own, from v1.0.4, & in the
// repository from v1.1.3. Each release changes it to begin at the release before it, & to hold what that release changes.
//
//   cd /path/to/HRCloud3
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Upgrade/upgrade-cli.php <v1.1.3 tree> <v1.1.4 tree>
//
// Run it from the root of either tree, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run. Each tree is
// a whole release, as git archive gives one: v1.1.3 is commit 45847f0 of zelon88/HRCloud3. Neither tree is changed.
// It installs v1.1.3 as an administrator would, with one value changed, Drive at the user level & Vault at the install level, compressing,
// & adds alice & victor, users, & dana, whom --account --admin makes an administrator. alice uploads to both, makes a recovery key & keeps
// green as her color, & root disables victor while he is signed in. v1.1.3's own approval record of the Engine approves nothing.
// Then v1.1.4 is unpacked into Application, & --config --repair & -fp run, as README.md says. config.php keeps every value & needs
// nothing new, -v finds nothing failed & names canon v5.1.4's Engine, Setup Core & Authentication Core as HRCloud3 carries them, & the
// App Core, Notes & the Storage Core that writes what Notes keeps, & the record approves Bubblewrap & Tar. The sign in alice held under v1.1.3 is traded as it was, & every page she is signed in to is still green.
// victor, enabled again by v1.1.4's --account --enable, signs in anew, & the sign in he held before v1.1.3 disabled him revives nothing,
// as canon's Authentication Manager has it. alice reads every file as it was, & -h says -u=edge installs the default branch.
// Mail is handed to /bin/true, so nothing leaves the machine. It prints each check, as ok or FAIL, & how many passed & failed, & exits 0
// only where every check passed. It removes nothing itself. Everything it installs is in the memory the runner gives /DATA & /var/www/html.
// See Documentation/Build/Tests/README.txt.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }
if ($argc !== 3 or !is_file($argv[1].'/cloudCore.php') or !is_file($argv[2].'/cloudCore.php')) { fwrite(STDERR, "Usage: php upgrade-cli.php <v1.1.3 tree> <v1.1.4 tree>\n"); exit(64); }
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

// Uploads one file into a folder of a library, as the Files page does.
function upload($signInKey, $library, $folder, $name, $text) {
  $boundary = '----up'.bin2hex(random_bytes(6));
  $body = '';
  foreach (array('StorageAction' => 'upload', 'StorageLibrary' => $library, 'StorageFolder' => $folder, 'SignInKey' => $signInKey) as $field => $value) {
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

// The color a page is drawn in, as its html element names it, or nothing where it is no page.
function colorOf($page) {
  return (preg_match("/<html lang='[a-z-]+' dir='[a-z]+' data-color='([a-z0-9]+)'>/", $page, $found) === 1) ? $found[1] : ''; }

// The Status, Approved on & Expires on of one dependency in the Engine's own approval record an installation holds, as one line.
function approvalOf($dependencyName) {
  global $installed;
  $recordText = (string)@file_get_contents($installed.'/Documentation/DEPENDENCY_APPROVALS.txt');
  $pattern = '/^--'.preg_quote($dependencyName, '/').'--\n\n  Approval record\n    Status +(.+)\n    Approved on +(.+)\n    Expires on +(.+)\n/m';
  return (preg_match($pattern, $recordText, $found) === 1) ? $found[1].', '.$found[2].', '.$found[3] : ''; }

$ledger = str_repeat("A line of a ledger that says the same thing again, as ledgers do.\n", 3000);

// v1.1.3, as an administrator installs it, with one value changed, Drive at the user level & Vault at the install level, compressing.
run(array('mkdir', '-p', $hosted), '/');
run(array('cp', '-a', $oldTree.'/.', $hosted.'/'), '/');
list ($status, $said) = run(array('php', 'cloudCore.php', '--config', '--repair'), $hosted);
$configPath = $hosted.'/Resources/config.php';
file_put_contents($configPath, str_replace("\n\$DeleteThreshold = 60;\n", "\n\$DeleteThreshold = 61;\n", (string)file_get_contents($configPath)));
$driveNone = "'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none')";
$driveUser = "'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user'),\n  'Vault' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'Compression' => 'on')";
file_put_contents($configPath, str_replace($driveNone, $driveUser, (string)file_get_contents($configPath)));
list ($status, $said) = run(array('php', 'cloudCore.php', '-fp'), $hosted);
check('v1.1.3 installs, with Drive at the user level & Vault at the install level, compressing', $status === 0 && strpos((string)file_get_contents($installed.'/Resources/versionInfo.php'), "'v1.1.3'") !== FALSE
  && strpos((string)file_get_contents($installed.'/Resources/config.php'), $driveUser) !== FALSE, $said);
$alicePassword = account('alice', 'alice@example.com');
$danaPassword = account('dana', 'dana@example.com');
$victorPassword = account('victor', 'victor@example.com');
list ($adminStatus, $adminSaid) = run(array('php', $installed.'/cloudCore.php', '--account', '--admin', 'dana'), '/');
$aliceOld = (string)(reply(web(array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => $alicePassword)))['Key'] ?? '');
$danaOld = (string)(reply(web(array('SignInAction' => 'signin', 'SignInUsername' => 'dana', 'SignInPassword' => $danaPassword)))['Key'] ?? '');
$aliceUploaded = reply(upload($aliceOld, 'Drive', '', 'before.txt', 'kept before the upgrade'));
$aliceVaulted = reply(upload($aliceOld, 'Vault', '', 'vault.txt', $ledger));
$aliceRecovery = reply(web(array('SignInAction' => 'recovery-make', 'SignInKey' => $aliceOld, 'SignInPassword' => $alicePassword)));
$aliceGreen = reply(web(array('SignInAction' => 'appearance', 'SignInKey' => $aliceOld, 'SignInColor' => 'green')));
$oldHome = web(array('page' => 'home', 'color' => 'dark', 'SignInKey' => $aliceOld));
check('under v1.1.3 alice uploads to Drive & to Vault, makes a recovery key & keeps green, which her page is drawn in, & dana, an administrator, signs in',
  $adminStatus === 0 && $aliceOld !== '' && $danaOld !== '' && ($aliceUploaded['Outcome'] ?? '') === 'uploaded' && ($aliceVaulted['Outcome'] ?? '') === 'uploaded'
  && ($aliceRecovery['Outcome'] ?? '') === 'recovery-made' && ($aliceGreen['Outcome'] ?? '') === 'appearance-saved' && colorOf($oldHome) === 'green',
  json_encode(array($aliceUploaded, $aliceVaulted, $aliceRecovery['Outcome'] ?? '', $aliceGreen, colorOf($oldHome))));
$victorOld = (string)(reply(web(array('SignInAction' => 'signin', 'SignInUsername' => 'victor', 'SignInPassword' => $victorPassword)))['Key'] ?? '');
list ($disableStatus, $disableSaid) = run(array('php', $installed.'/cloudCore.php', '--account', '--disable', 'victor'), '/');
$oldApprovals = array(approvalOf('Bubblewrap'), approvalOf('Tar'));
check('under v1.1.3 root disables victor while he is signed in, & the Engine\'s own record has Bubblewrap & Tar not yet audited',
  $victorOld !== '' && $disableStatus === 0 && $oldApprovals === array('NOT YET AUDITED, NOT YET AUDITED, NOT YET AUDITED', 'NOT YET AUDITED, NOT YET AUDITED, NOT YET AUDITED'),
  'disable '.$disableStatus.' | '.json_encode($oldApprovals).' | '.implode(' | ', array_slice(explode("\n", trim($disableSaid)), -2)));

// The upgrade, as README.md says: the release unpacked over Application, --config --repair & -fp.
run(array('cp', '-a', $newTree.'/.', $installed.'/'), '/');
list ($repairStatus, $repairSaid) = run(array('php', $installed.'/cloudCore.php', '--config', '--repair'), '/', "YES\n");
list ($fpStatus, $fpSaid) = run(array('php', $installed.'/cloudCore.php', '-fp'), '/');
list ($verboseStatus, $verboseSaid) = run(array('php', $installed.'/cloudCore.php', '-v'), '/');
$configText = (string)file_get_contents($installed.'/Resources/config.php');
check('v1.1.4 is unpacked, repaired & installed, & -fp exits 0 & says the repair finished', $repairStatus === 0 && $fpStatus === 0
  && strpos((string)file_get_contents($installed.'/Resources/versionInfo.php'), "'v1.1.4'") !== FALSE && strpos($fpSaid, 'the repair is not finished') === FALSE,
  'repair '.$repairStatus.' fp '.$fpStatus.' | '.implode(' | ', array_slice(explode("\n", trim($repairSaid.$fpSaid)), -8)));
check('config.php needs nothing new: it stays v1.1.1, keeps every value set, & the repair adds nothing', preg_match('/^\$ConfigVersion = \'v1\.1\.1\';$/m', $configText) === 1
  && substr_count($configText, 'Added automatically on ') === 0 && strpos($configText, "\n\$DeleteThreshold = 61;\n") !== FALSE && strpos($configText, $driveUser) !== FALSE,
  implode(' | ', preg_grep('/ConfigVersion|Added automatically|DeleteThreshold/', explode("\n", $configText))));
check('-v finds nothing failed, & names v1.1.4, the Engine 5.1.4ur with its Environment Core 5.1.2, & the Setup Core 5.1.2 & the Authentication Core 5.1.4ur',
  strpos($verboseSaid, 'check(s) failed') === FALSE && strpos($verboseSaid, "HRCloud3 1.1.4\n") !== FALSE
  && preg_match('/^  Engine +5\.1\.4ur, requires 5\.1\.4ur$/m', $verboseSaid) === 1 && preg_match('/^ +& its Environment Core 5\.1\.2, requires 5\.1\.2$/m', $verboseSaid) === 1
  && preg_match('/^  Setup Core +OK, 5\.1\.2$/m', $verboseSaid) === 1 && preg_match('/^  Authentication Core +OK, 5\.1\.4ur$/m', $verboseSaid) === 1,
  implode(' | ', preg_grep('/FAILED|failed|HRCloud3 1|Engine|Environment Core|Setup Core|Authentication Core/', explode("\n", $verboseSaid))));
check('-v names the App Core 5.1.4ur & Notes, which may be served, & the Storage Core 5.1.4ur, which writes what an app keeps',
  preg_match('/^  App Core +OK, 5\.1\.4ur$/m', $verboseSaid) === 1 && strpos($verboseSaid, "Apps\n  Notes                       OK, 1.0.0, Notes, may ask for storage\n") !== FALSE
  && preg_match('/^  Storage Core +OK, 5\.1\.4ur$/m', $verboseSaid) === 1, implode(' | ', preg_grep('/App Core|Notes|Storage Core/', explode("\n", $verboseSaid))));
$newApprovals = array(approvalOf('Bubblewrap'), approvalOf('Tar'), approvalOf('PHP Zlib'));
check('the Engine\'s own record now approves Bubblewrap & Tar, on 12/10/2026, to 01/01/2028, as canon v5.1.4 does, & still has PHP Zlib not yet audited',
  $newApprovals === array('ADOPTED, 12/10/2026, 01/01/2028', 'ADOPTED, 12/10/2026, 01/01/2028', 'NOT YET AUDITED, NOT YET AUDITED, NOT YET AUDITED'), json_encode($newApprovals));

// alice's sign in from v1.1.3 is traded as it was, & her account keeps green through the upgrade.
$aliceTraded = reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $aliceOld)));
$aliceKey = (string)($aliceTraded['Key'] ?? '');
$aliceHome = web(array('page' => 'home', 'color' => 'dark', 'SignInKey' => $aliceKey));
$danaTraded = reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $danaOld)));
$danaHome = web(array('page' => 'home', 'color' => 'red', 'SignInKey' => (string)($danaTraded['Key'] ?? '')));
check('her sign in from v1.1.3 is traded, & every page she is signed in to is still green whatever it carries, & dana\'s, kept by no choice, are as each carries',
  ($aliceTraded['Outcome'] ?? '') === 'exchanged' && colorOf($aliceHome) === 'green' && ($danaTraded['Outcome'] ?? '') === 'exchanged' && colorOf($danaHome) === 'red',
  json_encode(array($aliceTraded['Outcome'] ?? '', colorOf($aliceHome), $danaTraded['Outcome'] ?? '', colorOf($danaHome))));

// victor, whom v1.1.3 disabled, is enabled by v1.1.4, whose Authentication Manager is canon's.
list ($enableStatus, $enableSaid) = run(array('php', $installed.'/cloudCore.php', '--account', '--enable', 'victor'), '/');
$victorOldTraded = reply(web(array('SignInAction' => 'exchange', 'SignInKey' => $victorOld)));
$victorAgain = reply(web(array('SignInAction' => 'signin', 'SignInUsername' => 'victor', 'SignInPassword' => $victorPassword)));
check('victor, enabled again by v1.1.4\'s --account --enable, signs in anew, & the sign in he held before v1.1.3 disabled him revives nothing',
  $enableStatus === 0 && ($victorOldTraded['Outcome'] ?? '') === 'signed-out' && ($victorAgain['Outcome'] ?? '') === 'signed-in',
  'enable '.$enableStatus.' '.json_encode(array($victorOldTraded['Outcome'] ?? '', $victorAgain['Outcome'] ?? '')).' | '.implode(' | ', array_slice(explode("\n", trim($enableSaid)), -3)));
$beforeSent = web(array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'before.txt', 'SignInKey' => $aliceKey));
$vaultSent = web(array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'vault.txt', 'SignInKey' => $aliceKey));
check('alice reads every file as it was', $beforeSent === 'kept before the upgrade' && $vaultSent === $ledger, json_encode(array(strlen($beforeSent), strlen($vaultSent))));
list ($helpStatus, $helpSaid) = run(array('php', $installed.'/cloudCore.php', '-h'), '/');
check('-h says -u=edge installs the default branch, as canon v5.1.2 has it', preg_match('/^  -u=edge +Install the current state of the default branch\.$/m', $helpSaid) === 1,
  implode(' | ', preg_grep('/-u=edge/', explode("\n", $helpSaid))));
list ($fpStatus, $fpSaid) = run(array('php', $installed.'/cloudCore.php', '-fp'), '/');
check('-fp still exits 0', $fpStatus === 0 && strpos($fpSaid, 'the repair is not finished') === FALSE, implode(' | ', array_slice(explode("\n", trim($fpSaid)), -4)));
print($passed.' check(s) passed, '.$failed." failed.\n");
exit($failed === 0 ? 0 : 1);
