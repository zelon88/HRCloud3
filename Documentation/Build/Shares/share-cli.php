<?php
// HRCloud3 v1.1.6. The share test: HRCloud3 itself, with every library on one folder it is handed, such as a network share. HRCloud3's
// own, from v1.1.6. Every other tool here keeps its libraries on this machine's own disk, where Linux renames one file over another
// whoever has it open. A share may not, & NCR-0041 is what that cost.
//
//   cd /path/to/HRCloud3
//   sudo HRC3_OUT=/path/to/the/share bash Documentation/Build/Browser/contained-out.sh php Documentation/Build/Shares/share-cli.php <tree>
//
// HRC3_OUT names the folder, which contained-out.sh binds at /mnt/out, the one thing of this machine it can write. A share is mounted
// there first, as an administrator mounts one for a library, so that www-data, the web server account, can write it. A folder of a disk
// does as well, & shows what a share is held against. The tree is a whole release, & is not changed. Nothing here mounts anything.
// It installs the tree as README.md says, with Drive, which encrypts nothing at first, Vault, at the install level & compressing, Mine,
// at the user level, & Shared, each in a folder of its own on the share, adds alice, & asks the loader through php-cgi as her pages do.
// She writes one note over again & again by its version, from two pages at once, & while another program reads it, writes over a file
// while it is downloaded, does everything else her Files page does, & raises Drive to the user level while its record is read.
// Whatever looks at the share itself does so as the web server account, because a share may not let root.
// It prints which kind of disk the folder is on, each check, as ok or FAIL, & how many passed & failed, & exits 0 only where every check
// passed, 1 where one failed & 4 where it could not run. It removes nothing. What it made on the share is in one new folder there, named
// hrcloud3-share-test- & eight digits, which is left for whoever ran it. Everything else is in the memory the runner gives it.
// See Documentation/Build/Tests/README.txt.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }
if (getenv('HRP_INSTALL') !== '1') { fwrite(STDERR, "Run this inside Documentation/Build/Browser/contained-out.sh, which gives it an installation of its own. Nothing was run.\n"); exit(64); }

// What this script does as the web server account, when it runs itself. It writes nothing.
// read reads one file over & over until what it reads from ends, & says how many reads it made, how many found nothing by the name, &
// how many found anything but one whole text, which is all this test ever writes between < & >.
if ($argc === 3 && $argv[1] === 'read') {
  $reads = $missing = $torn = 0;
  stream_set_blocking(STDIN, FALSE);
  while (!feof(STDIN)) {
    fread(STDIN, 16);
    clearstatcache();
    $text = @file_get_contents($argv[2]);
    $reads++;
    if ($text === FALSE) $missing++;
    else if (preg_match('/^<[a-z0-9 ]+>$/D', $text) !== 1) $torn++;
    usleep(1000); }
  print(json_encode(array($reads, $missing, $torn)));
  exit(0); }
// hold opens one file, says so, & keeps it open until something else has its name, or has been trying to take it for a third of a second,
// as the part a record is written to beside it shows, or for ten seconds. Then it says what it read.
if ($argc === 3 && $argv[1] === 'hold') {
  $heldHandle = fopen($argv[2], 'rb');
  $heldStatus = fstat($heldHandle);
  $seen = 0;
  print("open\n");
  for ($look = 0; $look < 2000 && $seen < 60; $look++) {
    usleep(5000);
    clearstatcache();
    $namedStatus = @lstat($argv[2]);
    if (!is_array($namedStatus) or $namedStatus['ino'] !== $heldStatus['ino']) break;
    if (glob(dirname($argv[2]).'/.'.basename($argv[2]).'.*.part') !== array()) $seen++; }
  print(trim((string)stream_get_contents($heldHandle)));
  fclose($heldHandle);
  exit(0); }
// look lists every file beneath a folder, each by its path within it, with its inode number & whether it holds a text.
if ($argc === 4 && $argv[1] === 'look') {
  $found = array();
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($argv[2], FilesystemIterator::SKIP_DOTS)) as $foundPath => $foundInfo) {
    if (!$foundInfo->isFile()) continue;
    $foundStatus = lstat($foundPath);
    $found[substr($foundPath, strlen($argv[2]) + 1)] = array($foundStatus['ino'], strpos((string)file_get_contents($foundPath), $argv[3]) !== FALSE); }
  ksort($found);
  print(json_encode($found));
  exit(0); }

if ($argc !== 2 or !is_file($argv[1].'/cloudCore.php')) { fwrite(STDERR, "Usage: php share-cli.php <tree>\n"); exit(64); }
$tree = $argv[1];
$hosted = '/var/www/html/HRProprietary/HRCloud3';
$installed = '/DATA/HRCloud3/Application';
$share = '/mnt/out/hrcloud3-share-test-'.bin2hex(random_bytes(4));
$webAccount = array('runuser', '-u', 'www-data', '--');
$passed = $failed = 0;
$lastHeaders = $signInKey = '';
$keyTaken = 0;

// Stops the test where it cannot go on.
function stop($reason) {
  fwrite(STDERR, 'STOPPED. '.$reason."\n");
  exit(4); }

// Runs a command without a shell, in a folder, & hands back its exit status & everything it said.
function run($arguments, $folder) {
  $pipes = array();
  $process = proc_open($arguments, array(0 => array('file', '/dev/null', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, $folder);
  $said = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
  fclose($pipes[1]);
  fclose($pipes[2]);
  return array(proc_close($process), $said); }

// Starts a command that goes on while this script does something else, & hands back its process & its pipes.
function begin($arguments) {
  $pipes = array();
  $process = proc_open($arguments, array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('file', '/dev/null', 'w')), $pipes, '/tmp');
  return array($process, $pipes); }

// Waits for one begin() started, & hands back everything it said.
function finish($begun) {
  list ($process, $pipes) = $begun;
  if (is_resource($pipes[0])) fclose($pipes[0]);
  $said = (string)stream_get_contents($pipes[1]);
  fclose($pipes[1]);
  proc_close($process);
  return $said; }

// Starts one request of the loader's, through php-cgi as the web server account, as Apache would hand it over.
function beginRequest($body, $contentType) {
  global $hosted, $webAccount;
  $environment = array('REDIRECT_STATUS=200', 'GATEWAY_INTERFACE=CGI/1.1', 'REQUEST_METHOD=POST', 'QUERY_STRING=', 'SCRIPT_FILENAME='.$hosted.'/cloudCore.php',
    'SCRIPT_NAME=/HRProprietary/HRCloud3/cloudCore.php', 'REQUEST_URI=/HRProprietary/HRCloud3/cloudCore.php', 'SERVER_NAME=localhost', 'SERVER_PORT=80',
    'REMOTE_ADDR=127.0.0.1', 'HTTP_HOST=localhost', 'HTTP_USER_AGENT=share-cli', 'SERVER_PROTOCOL=HTTP/1.1', 'CONTENT_TYPE='.$contentType, 'CONTENT_LENGTH='.strlen($body));
  $begun = begin(array_merge($webAccount, array('env', '-i'), $environment, array('php-cgi', '-d', 'sendmail_path=/bin/true', '-d', 'upload_max_filesize=64M', '-d', 'post_max_size=65M')));
  fwrite($begun[1][0], $body);
  fclose($begun[1][0]);
  return $begun; }

// Takes the headers off what php-cgi said, keeps them in $lastHeaders, & hands back the rest.
function answer($said) {
  global $lastHeaders;
  $split = strpos($said, "\r\n\r\n");
  $lastHeaders = ($split === FALSE) ? '' : substr($said, 0, $split);
  return ($split === FALSE) ? $said : substr($said, $split + 4); }

// The version the last answer carried, as Storage-Version, or nothing where it carried none.
function lastVersion() {
  global $lastHeaders;
  return (preg_match('/^Storage-Version: ([a-f0-9]{32})\r?$/mi', $lastHeaders, $versionMatch) === 1) ? $versionMatch[1] : ''; }

// Reads the one line of JSON an action is answered with, which is the last line of what the loader sent.
function reply($page) {
  $lines = explode("\n", trim($page));
  $decoded = json_decode((string)end($lines), TRUE);
  if (!is_array($decoded)) return array('Outcome' => 'not JSON: '.substr($page, 0, 200));
  return isset($decoded['Storage']) ? $decoded['Storage'] : (isset($decoded['SignIn']) ? $decoded['SignIn'] : $decoded); }

// alice's key, traded where it is more than seven seconds old, or than the age given, as her page trades it.
function signInKey($oldestKey = 7) {
  global $signInKey, $keyTaken;
  if (microtime(TRUE) - $keyTaken > $oldestKey) {
    $traded = reply(answer(finish(beginRequest(http_build_query(array('SignInAction' => 'exchange', 'SignInKey' => $signInKey)), 'application/x-www-form-urlencoded'))));
    if (($traded['Outcome'] ?? '') !== 'exchanged') stop('alice\'s key could not be traded, so she is signed out: '.json_encode($traded));
    list ($signInKey, $keyTaken) = array($traded['Key'], microtime(TRUE)); }
  return $signInKey; }

// Starts a storage action, as her page sends one, with one file where it sends one.
function beginAction($action, $library, $folder, $fields, $file = NULL) {
  $fields += array('StorageAction' => $action, 'StorageLibrary' => $library, 'StorageFolder' => $folder, 'SignInKey' => signInKey());
  if (!is_array($file)) return beginRequest(http_build_query($fields), 'application/x-www-form-urlencoded');
  $boundary = '----share'.bin2hex(random_bytes(6));
  $body = '';
  foreach ($fields as $field => $value) $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"".$field."\"\r\n\r\n".$value."\r\n";
  $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"StorageUpload[]\"; filename=\"".$file[0]."\"\r\nContent-Type: application/octet-stream\r\n\r\n".$file[1]."\r\n--".$boundary."--\r\n";
  return beginRequest($body, 'multipart/form-data; boundary='.$boundary); }

// Asks for a storage action & hands back what it was answered.
function ask($action, $library, $folder = '', $fields = array(), $file = NULL) {
  return reply(answer(finish(beginAction($action, $library, $folder, $fields, $file)))); }

// Reads a file as her page does.
function readFileOf($library, $folder, $name) {
  return answer(finish(beginAction('download', $library, $folder, array('StorageName' => $name)))); }

// Starts a write of a file, new or over the one that is there, naming the version it means to replace where one is given.
function beginWrite($library, $folder, $name, $text, $writeMode, $expectedVersion = '') {
  return beginAction('write', $library, $folder, array('StorageName' => $name, 'StorageWriteMode' => $writeMode) + (($expectedVersion !== '') ? array('StorageWriteExpect' => $expectedVersion) : array()),
    array($name, $text)); }

// Writes a file & hands back its outcome.
function writeFile($library, $folder, $name, $text, $writeMode = 'over', $expectedVersion = '') {
  $written = reply(answer(finish(beginWrite($library, $folder, $name, $text, $writeMode, $expectedVersion))));
  return (string)($written['Outcome'] ?? ''); }

// The names a listing of a folder holds, in order.
function names($library, $folder = '') {
  $names = array_column((array)(ask('list', $library, $folder)['Entries'] ?? array()), 'Name');
  sort($names);
  return $names; }

// Every file beneath a folder of the share, as the web server account finds it.
function look($folder, $text) {
  global $webAccount;
  $found = json_decode(finish(begin(array_merge($webAccount, array('php', __FILE__, 'look', $folder, $text)))), TRUE);
  return is_array($found) ? $found : array(); }

// Says whether a check held, & counts it.
function check($name, $condition, $detail = '') {
  global $passed, $failed;
  if ($condition) { $passed++; print('  ok    '.$name."\n"); }
  else { $failed++; print('  FAIL  '.$name.'  ['.substr(str_replace("\n", ' | ', $detail), 0, 1200)."]\n"); } }

// What the folder is on, by the last mount the kernel lists at /mnt/out, & how a share there was mounted.
$folderIsOn = 'a disk /proc/self/mountinfo does not name';
foreach ((array)file('/proc/self/mountinfo', FILE_IGNORE_NEW_LINES) as $mountLine) {
  list ($mountLeft, $mountRight) = explode(' - ', $mountLine, 2);
  $mountRight = explode(' ', $mountRight);
  if ((explode(' ', $mountLeft)[4] ?? '') === '/mnt/out') $folderIsOn = $mountRight[0].' '.implode(',', preg_grep('/^(vers|proto|cache|serverino|noserverino|noperm|soft|hard|actimeo)(=|$)/', explode(',', (string)end($mountRight)))); }
print('The libraries are in '.$share.', on '.trim($folderIsOn).".\n");

// HRCloud3 is installed as README.md says, with each library's Location on the share.
list ($madeStatus, $madeSaid) = run(array_merge($webAccount, array('mkdir', '-p', $share.'/drive', $share.'/vault', $share.'/mine', $share.'/shared')), '/');
if ($madeStatus !== 0) stop('www-data, the web server account, cannot write the folder HRC3_OUT names: '.trim($madeSaid));
run(array('mkdir', '-p', $hosted), '/');
run(array('cp', '-a', $tree.'/.', $hosted.'/'), '/');
run(array('php', 'cloudCore.php', '--config', '--repair'), $hosted);
$configText = (string)file_get_contents($hosted.'/Resources/config.php');
$driveLine = "'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none')";
$sharedLine = "'Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'admins'";
if (substr_count($configText, $driveLine) !== 1 or substr_count($configText, $sharedLine) !== 1) stop('config.php names Drive & Shared in another way than this test expects.');
$configText = str_replace($driveLine, "'Drive' => array('Kind' => 'personal', 'Location' => '".$share."/drive', 'Encryption' => 'none', 'EncryptionUpTo' => 'user'),
  'Vault' => array('Kind' => 'personal', 'Location' => '".$share."/vault', 'Encryption' => 'install', 'Compression' => 'on'),
  'Mine' => array('Kind' => 'personal', 'Location' => '".$share."/mine', 'Encryption' => 'user')", $configText);
file_put_contents($hosted.'/Resources/config.php', str_replace($sharedLine, "'Shared' => array('Kind' => 'shared', 'Location' => '".$share."/shared', 'Writers' => 'everyone'", $configText));
list ($fpStatus, $fpSaid) = run(array('php', 'cloudCore.php', '-fp'), $hosted);
list ($verboseStatus, $verboseSaid) = run(array('php', $installed.'/cloudCore.php', '-v'), '/');
list ($addStatus, $addSaid) = run(array('php', $installed.'/cloudCore.php', '--account', '--add', 'alice', 'alice@example.com'), '/');
preg_match('/\b[A-Za-z0-9]{20}\b/', $addSaid, $passwordMatch);
$signedIn = reply(answer(finish(beginRequest(http_build_query(array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => $passwordMatch[0] ?? '')), 'application/x-www-form-urlencoded'))));
list ($signInKey, $keyTaken) = array((string)($signedIn['Key'] ?? ''), microtime(TRUE));
check('HRCloud3 installs with every library on the share, -v finds nothing wrong with one, & alice signs in', $fpStatus === 0 && substr_count($verboseSaid, $share.'/') >= 4
  && preg_grep('#FAILED.*'.preg_quote($share, '#').'#', explode("\n", $verboseSaid)) === array() && $signInKey !== '',
  $fpStatus.' '.json_encode($signedIn).' '.implode(' | ', preg_grep('/FAILED|Drive|Vault|Mine|Shared/', explode("\n", $verboseSaid))));
if ($signInKey === '') stop('Nobody is signed in, so nothing else can be asked.');

// One note in each of her own libraries, written over & over by its version, as Notes keeps one, & from two pages at once, five times over.
// Both pages have one key, taken just before, so neither is signed out by the other's trade of it.
foreach (array('Drive', 'Vault', 'Mine') as $library) {
  $outcomes = array(ask('folder', $library, '', array('StorageNewName' => 'Notes'))['Outcome'] ?? '', writeFile($library, 'Notes', 'Plans.txt', '<new>', 'new'));
  $noteVersion = lastVersion();
  $readBack = 0;
  for ($write = 1; $write <= 5; $write++) {
    $outcomes[] = writeFile($library, 'Notes', 'Plans.txt', '<write '.$write.'>', 'over', $noteVersion);
    $noteVersion = lastVersion();
    if (readFileOf($library, 'Notes', 'Plans.txt') === '<write '.$write.'>' && $noteVersion !== '' && lastVersion() === $noteVersion) $readBack++; }
  $outcomes[] = writeFile($library, 'Notes', 'Plans.txt', '<written by another page>');
  $outcomes[] = writeFile($library, 'Notes', 'Plans.txt', '<too late>', 'over', $noteVersion);
  $noteText = readFileOf($library, 'Notes', 'Plans.txt');
  check($library.': a note is written over five times, each naming the version the last was answered with, & once more naming none, & one that names an older is changed',
    $outcomes === array('made', 'written', 'written', 'written', 'written', 'written', 'written', 'written', 'changed') && $readBack === 5 && $noteText === '<written by another page>'
    && names($library, 'Notes') === array('Plans.txt'), json_encode(array($outcomes, $readBack, $noteText)));
  $atOnce = array();
  for ($round = 1; $round <= 5; $round++) {
    readFileOf($library, 'Notes', 'Plans.txt');
    $noteVersion = lastVersion();
    signInKey(3);
    $pages = array();
    foreach (array('one', 'two') as $page) $pages[$page] = beginWrite($library, 'Notes', 'Plans.txt', '<page '.$page.' of '.$round.'>', 'over', $noteVersion);
    foreach ($pages as $page => $begun) $pages[$page] = reply(answer(finish($begun)))['Outcome'] ?? '';
    $noteText = readFileOf($library, 'Notes', 'Plans.txt');
    $written = array_search('written', $pages, TRUE);
    sort($pages);
    $atOnce[] = ($pages === array('changed', 'written') && $noteText === '<page '.$written.' of '.$round.'>') ? 'as it should be' : implode(' & ', $pages).', '.$noteText; }
  check($library.': of two pages that write it at once, five times, each naming the version it is, one is written & the other changed, & it holds what that one wrote',
    $atOnce === array_fill(0, 5, 'as it should be') && names($library, 'Notes') === array('Plans.txt'), json_encode($atOnce)); }

// What a share may lose: a file written over while something has it open, by a download of it & by another program.
$longText = str_repeat(str_repeat('A line of a long file. ', 3)."\n", 120000);
$sent = ask('upload', 'Drive', '', array(), array('long.bin', $longText));
$download = beginAction('download', 'Drive', '', array('StorageName' => 'long.bin'));
$downloaded = (string)fread($download[1][1], 2000);
$overOutcome = writeFile('Drive', '', 'long.bin', '<written while it is downloaded>');
$textMeanwhile = readFileOf('Drive', '', 'long.bin');
$downloaded .= finish($download);
$textAfter = readFileOf('Drive', '', 'long.bin');
$downloadIsWhole = (answer($downloaded) === $longText);
check('a file is written over while it is being downloaded, & reads so at once & after, & the download is whole', ($sent['Outcome'] ?? '') === 'uploaded' && $overOutcome === 'written'
  && $textMeanwhile === '<written while it is downloaded>' && $textAfter === $textMeanwhile && $downloadIsWhole,
  json_encode(array($sent, $overOutcome, substr($textMeanwhile, 0, 80), substr($textAfter, 0, 80), $downloadIsWhole)));
$driveFiles = array_keys(look($share.'/drive', '<'));
$spaceFolder = $share.'/drive/'.(preg_match('#^([a-f0-9]{18})/#m', implode("\n", $driveFiles), $spaceMatch) === 1 ? $spaceMatch[1] : '');
$reader = begin(array_merge($webAccount, array('php', __FILE__, 'read', $spaceFolder.'/Files/Notes/Plans.txt')));
$writes = array();
for ($write = 1; $write <= 12; $write++) $writes[] = writeFile('Drive', 'Notes', 'Plans.txt', '<watched '.$write.'>');
list ($reads, $missing, $torn) = (array)json_decode(finish($reader), TRUE) + array(0, 0, 1);
check('a note is written over twelve times while another program reads it over & over, which finds one whole text or none, & never part of one: '.$reads.' reads, '.$missing.' of none',
  $writes === array_fill(0, 12, 'written') && $reads > 0 && $missing < $reads && $torn === 0 && readFileOf('Drive', 'Notes', 'Plans.txt') === '<watched 12>', json_encode(array($writes, $reads, $missing, $torn)));

// Everything else her Files page does.
$done = array(ask('upload', 'Drive', '', array(), array('a.txt', 'alpha')), ask('upload', 'Drive', '', array(), array('b.txt', 'beta')),
  ask('rename', 'Drive', '', array('StorageName' => 'a.txt', 'StorageNewName' => 'c.txt')), ask('move', 'Drive', '', array('StorageName' => 'c.txt', 'StorageDestinationFolder' => 'Notes')),
  ask('copy', 'Drive', 'Notes', array('StorageName' => 'c.txt', 'StorageDestinationLibrary' => 'Vault', 'StorageDestinationFolder' => '')), ask('delete', 'Drive', '', array('StorageName' => 'b.txt')));
$done[] = ask('restore', 'Drive', '', array('StorageTrashId' => ask('trash', 'Drive')['Entries'][0]['Id'] ?? ''));
$restoredText = readFileOf('Drive', '', 'b.txt');
$done[] = ask('delete', 'Drive', '', array('StorageName' => 'b.txt'));
$done[] = ask('purge', 'Drive', '', array('StorageTrashId' => ask('trash', 'Drive')['Entries'][0]['Id'] ?? ''));
$done[] = ask('delete', 'Drive', '', array('StorageName' => 'long.bin'));
$done[] = ask('empty', 'Drive');
check('files are uploaded, renamed, moved, copied to a library that encrypts, deleted, restored & deleted forever, & the trash is emptied',
  array_column($done, 'Outcome') === array('uploaded', 'uploaded', 'renamed', 'moved', 'copied', 'trashed', 'restored', 'trashed', 'purged', 'trashed', 'emptied') && $restoredText === 'beta'
  && names('Drive') === array('Notes') && names('Drive', 'Notes') === array('Plans.txt', 'c.txt') && readFileOf('Drive', 'Notes', 'c.txt') === 'alpha' && readFileOf('Vault', '', 'c.txt') === 'alpha', json_encode($done));

// Who added what to a shared library is recorded by its inode, so where the disk gave the file another since, only an administrator deletes
// it forever, as ABOUT_STORAGE.txt says of exFAT & of a share mounted with noserverino.
$sent = ask('upload', 'Shared', '', array(), array('for all.txt', 'shared'));
$inodes = array();
$recorded = array();
foreach (look($share.'/shared', 'shared') as $foundPath => $foundFile) {
  if (preg_match('#/Authors/(\d+)$#D', $foundPath, $authorMatch) === 1) $recorded[] = (int)$authorMatch[1];
  if (basename($foundPath) === 'for all.txt') $inodes[] = (int)$foundFile[0]; }
$inodeIsKept = (count($inodes) === 1 && in_array($inodes[0], $recorded, TRUE));
$trashed = ask('delete', 'Shared', '', array('StorageName' => 'for all.txt'));
$trashEntry = ask('trash', 'Shared')['Entries'][0] ?? array();
check('a file alice added to Shared '.($inodeIsKept ? 'is hers to delete forever, because this disk kept its inode' : 'is only an administrator\'s to delete forever, because this disk gave it another inode'),
  ($sent['Outcome'] ?? '') === 'uploaded' && ($trashed['Outcome'] ?? '') === 'trashed' && ($trashEntry['Name'] ?? '') === 'for all.txt' && ($trashEntry['Purgeable'] ?? NULL) === $inodeIsKept,
  json_encode(array($sent, $trashed, $trashEntry, $inodes, $recorded)));

// A library's own records are replaced as they are read, as the record of the level she chose is.
$raised = array(ask('level', 'Drive', '', array('StorageLevel' => 'install'))['Outcome'] ?? '');
$holder = begin(array_merge($webAccount, array('php', __FILE__, 'hold', $spaceFolder.'/Level')));
$holderSaid = (string)fgets($holder[1][1]);
$raised[] = ask('level', 'Drive', '', array('StorageLevel' => 'user'))['Outcome'] ?? '';
$holderRead = finish($holder);
$driveLevel = (string)(ask('list', 'Drive')['Level'] ?? '');
check('Drive is raised to the user level while another program reads the record of its level, & the level is kept', $raised === array('level-set', 'level-set') && $holderSaid === "open\n" && $holderRead === 'install'
  && $driveLevel === 'user' && isset(look($share.'/drive', '<')[basename($spaceFolder).'/Level']), json_encode(array($raised, $holderSaid, $holderRead, $driveLevel)));
ask('delete', 'Drive', 'Notes', array('StorageName' => 'c.txt'));
$turns = 0;
do { $turns++; $converted = ask('convert', 'Drive'); } while (($converted['More'] ?? FALSE) === TRUE && $turns < 40);
$plainFiles = array_keys(array_filter(look($spaceFolder.'/Files', '<watched'), function ($foundFile) { return $foundFile[1]; }));
$noteText = readFileOf('Drive', 'Notes', 'Plans.txt');
$sealedOutcome = writeFile('Drive', 'Notes', 'Plans.txt', '<sealed>', 'over', lastVersion());
$sealedVersion = lastVersion();
$sealedText = readFileOf('Drive', 'Notes', 'Plans.txt');
check('& all it holds is sealed in place: its note reads as it was, is written over by its version & reads back, & its trash names what it holds', ($converted['Outcome'] ?? '') === 'converted'
  && ($converted['Failed'] ?? NULL) === 0 && ($converted['More'] ?? NULL) !== TRUE && $plainFiles === array() && $noteText === '<watched 12>' && $sealedOutcome === 'written' && $sealedText === '<sealed>'
  && $sealedVersion !== '' && lastVersion() === $sealedVersion && names('Drive', 'Notes') === array('Plans.txt') && array_column((array)(ask('trash', 'Drive')['Entries'] ?? array()), 'Name') === array('c.txt'),
  json_encode(array($converted, $plainFiles, $noteText, $sealedOutcome, $sealedText)));

// A request sweeps once the last sweep is old, so it is made old. Then nothing is left that a write or a conversion made for itself.
touch('/DATA/HRCloud3/Libraries/swept', 1000000000);
ask('list', 'Drive');
clearstatcache();
$leftFiles = preg_grep('#/Incoming/#', array_keys(look($share, '<')));
$leftLocks = preg_grep('/^[a-f0-9]{64}\.lock$/D', scandir('/DATA/HRCloud3/Libraries'));
$logText = '';
foreach (glob('/DATA/HRCloud3/Logs/*') as $logPath) if (is_file($logPath)) $logText .= (string)file_get_contents($logPath);
$complaints = preg_grep('/Command line invocation|CLI user detected/', preg_grep('/WARNING!!!|ERROR!!!/', explode("\n", $logText)), PREG_GREP_INVERT);
check('once a request has swept, nothing is left in an incoming folder, Libraries keeps no lock of a file, & the log holds no warning & no error', filemtime('/DATA/HRCloud3/Libraries/swept') > 1000000000
  && $leftFiles === array() && $leftLocks === array() && strpos($logText, 'Op-Act') !== FALSE && $complaints === array(),
  json_encode(array(filemtime('/DATA/HRCloud3/Libraries/swept'), array_values($leftFiles), array_values($leftLocks), array_slice(array_values($complaints), 0, 4), substr($logText, 0, 300))));
print('share-cli: '.($passed + $failed).' checks, '.$passed.' passed, '.$failed." failed.\n");
exit($failed === 0 ? 0 : 1);
