<?php
// HRCloud3 v1.1.6. HRCloud3's acceptance test. It installs HRCloud3 & runs it as an administrator & a user would.
//
//   cd /path/to/HRCloud3
//   sudo bash Documentation/Build/Tests/contained-install.sh php Documentation/Build/Tests/test_hrcloud3-cli.php
// Run it from the root of the HRCloud3 tree, inside contained-install.sh, where /DATA & /var/www/html are memory made for the run.
//
// It is the Engine's test_starter-cli.php, held to what HRCloud3's contract says rather than to the Starter's.
// It copies the tree to /var/www/html/HRProprietary/HRCloud3, where HRCloud3's contract installs it, & runs cloudCore.php there as
// root, each command a process of its own without a shell: --config --repair, -v, -h, an --app argument, & -fp, which installs it
// into /DATA/HRCloud3/Application & publishes the loader & the interface's assets. Then it runs the installed copy & the loader, manages
// an account from the command line, & from v0.9.9 sends the loader web requests through php-cgi as the web server account: the sign in
// page, signing in, home, settings, changing the address & the password, the log of what each page was built from, the component
// markers & a base interface of the wrong version. From v1.0.0 it asks the libraries every action a page's script asks, as an
// administrator & as a user who is not, through multipart forms & ranges as Apache would hand them over. It removes the accounts, with
// their spaces, & runs the installed copy in strict contract mode with its contract whole & with two values left out. From v1.0.1 it
// gives the installed copy the folder v1.0.0 kept ScanCore in, for -fp to take away, & sweeps every session with -c now. From v1.0.2 it
// checks the data key -fp makes, keeps a library encrypted at the install level, uploads to it, downloads & copies from it whole & by
// range, damages a file in it, has root encrypt what it already held with --storage --encrypt, & sets the key aside to see -fp refuse to
// make another while a library needs it. From v1.0.3 it keeps a personal library at the user level: a sign in giving bob a key of his
// own, what he uploads sealed with it & opened as it is sent, what the library held before sealed by root with the data key & then by
// his page with his key, his password changed, a recovery key made, his password reset by an administrator, his files locked, & his
// recovery key unlocking them, & it opens each key with sodium alone, as ABOUT_ENCRYPTION.txt describes it. From v1.0.4 it lets the users
// of Drive raise it, & bob raises his space to the install level & then the user level, as his page converts what it holds, & lowers it
// again, & it sets --Recovery Keys-- to required, forbidden & a value that is none of the three, as a user & -v see each, & -fp's exit status.
// From v1.0.5 it puts a plain file in bob's space as another program would, for a listing to find, & reads the name each settings form
// that asks for a password carries.
// From v1.1.1 it keeps a library that compresses what it keeps encrypted & one that lets each user choose, uploads to each, downloads & copies
// what was written compressed whole & by range, damages its index, has root compress what --storage --encrypt encrypts, & repairs a
// config.php from v1.1.0, which names no --Require Current Dependency Approvals--.
// From v1.1.2 it draws the Admin page for alice, who is an administrator, & for nobody else, reads what it shows, & has her page confirm,
// disable, enable & sign out an account through the loader, each with her password, as HRC3-Admin.js sends each.
// From v1.1.3 alice keeps a color & an interface in her account with her page's key alone, every page she is signed in to is drawn with
// them whatever its request carries, a visitor's page with none of them, & an interface she kept that is no longer offered is passed over.
// From v1.1.4 the App Launcher draws Notes, the app page frames it in a sandbox, the loader answers each of Notes's files to whoever asks,
// & an app's page only into a frame of this site, & bob keeps a file through the Storage Core's write action, new & over one that is there.
// It reads every version it checks from the tree's own files.
// Mail is handed to a stand-in in the scratch folder that keeps every message, so nothing leaves the machine.
// It removes nothing of its own. config.php, the contract, the base interface's version file & a trash record are changed only in the
// copy in memory, & each is put back as it was. The data key is set aside on the same filesystem & put back. --account --remove removes the accounts the suite made, -fp the folder it gave the
// installed copy & -c now every session, which is what each command is for, & the Storage Core removes what the suite asks it to, in the
// libraries in memory.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
if (getenv('HRP_INSTALL') !== '1') testStop('This suite installs HRCloud3, so it runs only inside contained-install.sh. See Documentation/Build/Tests/README.txt.');
requireContainment();
if (!is_file($tree.'/cloudCore.php') or strpos((string)@file_get_contents($tree.'/Resources/Contract/app-engine-config.php'), "\$EngineApplicationName = 'HRCloud3';") === FALSE) testStop($tree.' is not HRCloud3. Run this from the root of the HRCloud3 tree.');

// The versions under test, as the tree's own files say them, so a release that changes nothing a check reads needs no change here.
// A component's stamp is the version its header says it was last changed in, which the Page Core reads as readFileStamp() does.
$versionIn = function ($relativePath, $variableName) use ($tree) {
  return (preg_match('/\\$'.$variableName.' = \'v([0-9]+\.[0-9]+\.[0-9]+)\';/', (string)@file_get_contents($tree.'/'.$relativePath), $versionMatch) === 1) ? $versionMatch[1] : ''; };
$release = $versionIn('Resources/versionInfo.php', 'Version');
$configVersion = $versionIn('Resources/Contract/config-template.php', 'ConfigVersion');
$interfaceVersion = $versionIn('UI/Default/uiVersionInfo.php', 'InterfaceVersion');
$languageVersion = $versionIn('UI/Default/Languages/en/languageStrings.php', 'LanguageVersion');
if ($release === '' or $configVersion === '' or $interfaceVersion === '' or $languageVersion === '') testStop('The tree does not say which versions it is.');
// From v1.0.1 the kernel, the Engine & each of its cores are read from the tree as well, each from the version its file declares, so an
// Engine a release takes changes nothing here. A ur is read with the rest. A pin in cloudCore.php that is not the version its file
// declares stops the suite, because every row below says the two are the same.
$declaredIn = function ($relativePath, $variableName) use ($tree) {
  return (preg_match('/^[ \t]*\$'.$variableName.' = \'v([0-9]+\.[0-9]+\.[0-9]+(?:u?r)?)\';/m', (string)@file_get_contents($tree.'/'.$relativePath), $versionMatch) === 1) ? $versionMatch[1] : ''; };
$componentVersions = array();
foreach (array('Kernel' => 'Resources/Kernel/kernel.php', 'Engine' => 'Resources/Engine/engine.php', 'SetupCore' => 'Resources/Engine/Cores/setupCore.php',
  'DependencyCore' => 'Resources/Engine/Cores/dependencyCore.php', 'PipelineCore' => 'Resources/Engine/Cores/pipelineCore.php', 'WorkflowCore' => 'Resources/Engine/Cores/workflowCore.php',
  'AuthenticationCore' => 'Resources/Engine/Cores/authenticationCore.php', 'EmailCore' => 'Resources/Engine/Cores/emailCore.php', 'PageCore' => 'Resources/Engine/Cores/pageCore.php',
  'StorageCore' => 'Resources/Engine/Cores/storageCore.php', 'EncryptionCore' => 'Resources/Engine/Cores/encryptionCore.php', 'EventCore' => 'Resources/Engine/Cores/eventCore.php',
  'AppCore' => 'Resources/Engine/Cores/appCore.php')
  as $componentName => $componentFile) {
  $componentVersions[$componentName] = $declaredIn($componentFile, $componentName.'Version');
  if ($componentVersions[$componentName] === '' or $declaredIn('cloudCore.php', 'Required'.$componentName.'Version') !== $componentVersions[$componentName])
    testStop('cloudCore.php pins '.$componentFile.' at '.$declaredIn('cloudCore.php', 'Required'.$componentName.'Version').', & it declares '.$componentVersions[$componentName].'.'); }
$environmentVersion = $declaredIn('Resources/Engine/Cores/environmentCore.php', 'EnvironmentCoreVersion');
$environmentPin = (preg_match('/\'environmentCore\.php\' => \'v([0-9]+\.[0-9]+\.[0-9]+(?:u?r)?)\'/', (string)@file_get_contents($tree.'/Resources/Engine/engine.php'), $environmentMatch) === 1) ? $environmentMatch[1] : '';
if ($environmentVersion === '' or $environmentPin !== $environmentVersion) testStop('The Engine pins its Environment Core at '.$environmentPin.', & it declares '.$environmentVersion.'.');
$engineRow = "  Engine     ".$componentVersions['Engine'].", requires ".$componentVersions['Engine'];
$stampOf = function ($relativePath) use ($tree) {
  return (preg_match('/^[ \t]*(?:\/\/ \/|\/\/|\*|#|<!--)?[ \t]*v([0-9]+\.[0-9]+\.[0-9]+(?:u?r)?)\.[ \t]*(?:-->)?[ \t]*\r?$/m', (string)@file_get_contents($tree.'/UI/Default/'.$relativePath, FALSE, NULL, 0, 8192), $stampMatch) === 1) ? $stampMatch[1] : 'unstamped'; };

$hosted = mustBeInstallFolder('/var/www/html/HRProprietary/HRCloud3');
$installed = mustBeInstallFolder('/DATA/HRCloud3/Application');
makeFolder(scratchPath('hrcloud3'), 0700);

// Runs cloudCore.php in the folder named, as root, with the arguments named. Gives back its exit status & everything it said, in that order.
function hrcloud3($folderPath, $arguments) {
  if (!chdir($folderPath)) testStop($folderPath.' could not be entered.');
  return runCommand(array_merge(array(PHP_BINARY, 'cloudCore.php'), $arguments)); }

// Says whether PHP itself raised anything while a command ran, which no command of the Engine's should ever print.
function phpComplained($said) {
  return preg_match('/^(PHP )?(Fatal error|Warning|Notice|Deprecated|Parse error): /m', $said) === 1; }

// Says whether what a command said names an example of the kit's, which nothing said for HRCloud3 should.
function namesAnExample($said) {
  return stripos($said, 'HRConvert2') !== FALSE or strpos($said, 'convertCore') !== FALSE or strpos($said, 'Starter') !== FALSE or strpos($said, 'app.php') !== FALSE; }

// Says whether every line named is in what a command said.
function allIn($expectedLines, $said) {
  foreach ($expectedLines as $expectedLine) if (strpos($said, $expectedLine) === FALSE) return FALSE;
  return TRUE; }

// Writes a file of the installation in memory, which a check changes & puts back.
function rewriteInstalled($filePath, $fileText) {
  mustBeInstallFolder($filePath);
  if (file_put_contents($filePath, $fileText) !== strlen($fileText)) testStop($filePath.' could not be written.');
  clearstatcache();
  return TRUE; }

// Says whether a logfile root wrote in HRCloud3's Engine folder holds every line named. Root logs there & nowhere else.
function engineLogSays($expectedLines) {
  foreach (namesIn('/DATA/HRCloud3/Engine') as $logName) {
    $logPath = '/DATA/HRCloud3/Engine/'.$logName;
    if (!is_link($logPath) && is_file($logPath) && allIn($expectedLines, (string)file_get_contents($logPath))) return TRUE; }
  return FALSE; }

// Lists the names in a folder, in order.
function namesIn($folderPath) {
  $folderNames = @scandir($folderPath);
  if (!is_array($folderNames)) return array('<not a folder>');
  $folderNames = array_values(array_diff($folderNames, array('.', '..')));
  sort($folderNames);
  return $folderNames; }

// Lists every name beneath a folder, at any depth.
function namesBeneath($folderPath) {
  $foundNames = array();
  foreach (namesIn($folderPath) as $entryName) {
    if ($entryName === '<not a folder>') continue;
    $foundNames[] = $entryName;
    if (is_dir($folderPath.'/'.$entryName) && !is_link($folderPath.'/'.$entryName)) $foundNames = array_merge($foundNames, namesBeneath($folderPath.'/'.$entryName)); }
  return $foundNames; }

// Lists every name beneath a folder that is not in the form a sealed name is written in, from v1.1.6: ~ & letters of the alphabet
// nameFormat() names, made at random, in which a short word may be found by chance, as big is in about one run in two hundred.
function unsealedNamesBeneath($folderPath) {
  return array_values(array_filter(namesBeneath($folderPath), function ($foundName) { return preg_match('/^~[a-z2-7]+$/D', (string)$foundName) !== 1; })); }

// Says whether a logfile the web server account wrote holds every line named. A web request logs there & nowhere else.
function webLogSays($expectedLines) {
  foreach (namesIn('/DATA/HRCloud3/Logs') as $logName) {
    $logPath = '/DATA/HRCloud3/Logs/'.$logName;
    if (!is_link($logPath) && is_file($logPath) && allIn($expectedLines, (string)file_get_contents($logPath))) return TRUE; }
  return FALSE; }

// Gives back every line a logfile the web server account wrote that holds the text named, so a failed check can show what was logged.
function webLogLinesWith($expectedText) {
  $foundLines = array();
  foreach (namesIn('/DATA/HRCloud3/Logs') as $logName) {
    $logPath = '/DATA/HRCloud3/Logs/'.$logName;
    if (!is_link($logPath) && is_file($logPath)) foreach (explode("\n", (string)file_get_contents($logPath)) as $logLine) if (strpos($logLine, $expectedText) !== FALSE) $foundLines[] = $logLine; }
  return implode("\n", $foundLines); }

// Sends the loader one request through php-cgi as the web server account, as Apache would hand it over, & with mail handed to the
// stand-in. Gives back the status, the headers, the page & whatever PHP wrote to its own error stream, in that order.
function webRequest($method, $query, $fields) {
  return webExchange($method, $query, 'application/x-www-form-urlencoded', ($method === 'POST') ? http_build_query($fields) : '', array(), array()); }

// Sends the loader a form with files through php-cgi as webRequest() does, from v1.0.0, as a page's script uploads them. Each file is a
// name & its contents, & every one is sent as StorageUpload[]. The further variables Apache would set, such as a Range header, & the
// further PHP settings, such as output compression, are given as they are written. Gives back what webRequest() gives back.
function webForm($fields, $files, $extraEnvironment, $phpSettings) {
  $boundary = '----hrc3'.bin2hex(random_bytes(8));
  $body = '';
  foreach ($fields as $fieldName => $fieldValue) $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"".$fieldName."\"\r\n\r\n".$fieldValue."\r\n";
  foreach ($files as $fileRecord) $body .= '--'.$boundary."\r\nContent-Disposition: form-data; name=\"StorageUpload[]\"; filename=\"".str_replace('"', '%22', $fileRecord[0])."\"\r\n"
    ."Content-Type: application/octet-stream\r\n\r\n".$fileRecord[1]."\r\n";
  $body .= '--'.$boundary."--\r\n";
  return webExchange('POST', '', 'multipart/form-data; boundary='.$boundary, $body, $extraEnvironment, $phpSettings); }

// Hands php-cgi one request as the web server account, with the body & the content type given, & gives back what webRequest() does.
function webExchange($method, $query, $contentType, $body, $extraEnvironment, $phpSettings) {
  global $hosted, $mailStandIn;
  $environment = array_merge(array('REDIRECT_STATUS=200', 'GATEWAY_INTERFACE=CGI/1.1', 'REQUEST_METHOD='.$method, 'QUERY_STRING='.$query, 'SCRIPT_FILENAME='.$hosted.'/cloudCore.php',
    'SCRIPT_NAME=/HRProprietary/HRCloud3/cloudCore.php', 'REQUEST_URI=/HRProprietary/HRCloud3/cloudCore.php'.($query === '' ? '' : '?'.$query), 'SERVER_NAME=localhost',
    'SERVER_PORT=80', 'REMOTE_ADDR=127.0.0.1', 'HTTP_HOST=localhost', 'HTTP_USER_AGENT=test_hrcloud3', 'SERVER_PROTOCOL=HTTP/1.1',
    'CONTENT_TYPE='.$contentType, 'CONTENT_LENGTH='.strlen($body)), $extraEnvironment);
  $settings = array('-d', 'sendmail_path='.$mailStandIn);
  foreach ($phpSettings as $phpSetting) array_push($settings, '-d', $phpSetting);
  $pipes = array();
  $process = proc_open(array_merge(array('runuser', '-u', 'www-data', '--', 'env', '-i'), $environment, array('php-cgi'), $settings),
    array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes);
  if (!is_resource($process)) testStop('php-cgi could not be started as the web server account.');
  fwrite($pipes[0], $body);
  fclose($pipes[0]);
  $answer = (string)stream_get_contents($pipes[1]);
  $complaint = (string)stream_get_contents($pipes[2]);
  fclose($pipes[1]);
  fclose($pipes[2]);
  proc_close($process);
  $split = strpos($answer, "\r\n\r\n");
  $gap = 4;
  if ($split === FALSE) list ($split, $gap) = array(strpos($answer, "\n\n"), 2);
  $headers = ($split === FALSE) ? '' : substr($answer, 0, $split);
  $page = ($split === FALSE) ? $answer : substr($answer, $split + $gap);
  $status = (preg_match('/^Status: ([0-9]{3})/mi', $headers, $statusMatch) === 1) ? (int)$statusMatch[1] : 200;
  return array($status, $headers, $page, $complaint); }

// Names the outcome an answer to one of the Engine's actions gives, or an empty string.
function outcomeIn($page) {
  return (preg_match('/"Outcome":"([a-z-]+)"/', $page, $outcomeMatch) === 1) ? $outcomeMatch[1] : ''; }

// Hands back the key an answer gives, which signing in & a trade both do, or an empty string.
function keyIn($page) {
  return (preg_match('/"Outcome":"(?:signed-in|exchanged)","Key":"([a-f0-9]{96})"/', $page, $keyMatch) === 1) ? $keyMatch[1] : ''; }

// Trades a key for a new one, as a page does on its timer, so a key the suite holds never outlives its life between checks.
function tradedKey($signInKey) {
  list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'exchange', 'SignInKey' => $signInKey));
  return keyIn($page); }

// The last code the mail stand-in was handed, or an empty string.
function lastMailedCode() {
  preg_match_all('/ is ([A-HJ-NP-Z2-9]{10})\b/', (string)file_get_contents($GLOBALS['mailbox']), $codeMatches);
  return (count($codeMatches[1]) > 0) ? (string)end($codeMatches[1]) : ''; }

// The rows -v prints for each tier & each of the Engine's cores, as HRCloud3 pins them. A component HRCloud3 changed carries ur.
$tierRows = array("HRCloud3 ".$release."\n", "  Kernel     ".$componentVersions['Kernel'].", requires ".$componentVersions['Kernel']."\n", $engineRow."\n",
  "             & its Environment Core ".$environmentVersion.", requires ".$environmentPin."\n", "  Config     ".$configVersion.", requires ".$configVersion." or later\n");
$coreRows = array("  Setup Core                  OK, ".$componentVersions['SetupCore']."\n", "  Dependency Core             OK, ".$componentVersions['DependencyCore']."\n",
  "  Pipeline Core               OK, ".$componentVersions['PipelineCore']."\n", "  Workflow Core               OK, ".$componentVersions['WorkflowCore']."\n",
  "  Authentication Core         OK, ".$componentVersions['AuthenticationCore']."\n", "  Email Core                  OK, ".$componentVersions['EmailCore']."\n",
  "  Page Core                   OK, ".$componentVersions['PageCore']."\n", "  Storage Core                OK, ".$componentVersions['StorageCore']."\n",
  '  '.str_pad('Encryption Core', 28).'OK, '.$componentVersions['EncryptionCore']."\n", '  '.str_pad('App Core', 28).'OK, '.$componentVersions['AppCore']."\n",
  "  Event Core                  OK, ".$componentVersions['EventCore']."\n");
$noPipelines = "  Pipelines                   NONE, this application accepts none\n";
// Counts what -v says failed, which it says only where something did.
$failedIn = function ($said) { return (preg_match('/([0-9]+) check\(s\) failed\./', $said, $failedMatch) === 1) ? (int)$failedMatch[1] : 0; };
$interfaceRows = array("Installed interfaces\n  Default                     OK, ".$interfaceVersion.", the base\n", "Language packs\n  Default                     1 of 1 OK\n");

list ($madeStatus, $madeSaid) = runCommand(array('mkdir', '-p', $hosted));
// A release is unpacked into the hosted location, as README.md says. From v1.1.3 the repository's own .github, & a .git where the tree
// is a clone, are left out, because -fp keeps either where it finds one, & -v asks for it to be moved out of the web root.
$releaseNames = array_values(array_diff((array)scandir($tree), array('.', '..', '.git', '.github')));
list ($copyStatus, $copySaid) = runCommand(array_merge(array('cp', '-a'), array_map(function ($releaseName) use ($tree) { return $tree.'/'.$releaseName; }, $releaseNames), array($hosted.'/')));
if ($madeStatus !== 0 or $copyStatus !== 0) testStop('HRCloud3 could not be copied to '.$hosted.'. '.$madeSaid.$copySaid);
if (file_exists($hosted.'/Resources/config.php')) testStop('The tree holds a config.php, which no release ships. Test a tree without one.');


// Part 1. --config --repair writes config.php from the two halves of the template, with HRCloud3's defaults.
list ($status, $said) = hrcloud3($hosted, array('--config', '--repair'));
check('--config --repair writes config.php from both halves of the template', $status === 0 && strpos($said, 'No config.php was found. Writing the defaults from the template.') !== FALSE
  && preg_match('/Wrote [0-9]+ setting\(s\), all defaults\./', $said) === 1 && !phpComplained($said), $said);
$configText = (string)@file_get_contents($hosted.'/Resources/config.php');
check('config.php holds HRCloud3\'s version, name, folders & update source', strpos($configText, "\$ConfigVersion = 'v".$configVersion."';") !== FALSE
  && strpos($configText, "\$ConvertLoc = '/DATA/HRCloud3';") !== FALSE && strpos($configText, "\$InstLoc = '/var/www/html/HRProprietary/HRCloud3';") !== FALSE
  && strpos($configText, "\$ApplicationName = 'HRCloud3';") !== FALSE && strpos($configText, "\$UpdateSourceRepository = 'zelon88/HRCloud3';") !== FALSE, $configText);
check('accounts are on, every visitor signs in & only an administrator makes an account, by default', strpos($configText, "\$EnableAuthentication = TRUE;") !== FALSE
  && strpos($configText, "\$AllowAnonymousVisitors = FALSE;") !== FALSE && strpos($configText, "\$AllowRegistration = FALSE;") !== FALSE, $configText);
check('config.php holds nothing of the Starter\'s', strpos($configText, 'Greeting') === FALSE && !namesAnExample($configText));
check('the interface is Default in English, users may choose, & no component is marked, by default', strpos($configText, "\$SupportedInterfaces = array('Default');") !== FALSE
  && strpos($configText, "\$DefaultInterface = 'Default';") !== FALSE && strpos($configText, "\$SupportedLanguages = array('en' => 'English');") !== FALSE
  && strpos($configText, "\$DefaultColor = 'blue';") !== FALSE && strpos($configText, "\$AllowUserSelectableColor = TRUE;") !== FALSE
  && strpos($configText, "\$MarkPageComponents = FALSE;") !== FALSE, $configText);


// Part 2. -v, before HRCloud3 is installed.
list ($status, $said) = hrcloud3($hosted, array('-v'));
check('-v names HRCloud3 & each tier, at the version each pin requires', $status === 0 && allIn($tierRows, $said), $said);
check('each of the Engine\'s cores is the version HRCloud3 pins', allIn($coreRows, $said), $said);
check('-v judges the Default interface & its English pack', allIn($interfaceRows, $said), $said);
check('HRCloud3 accepts no pipeline, & nothing about that is a warning, an error or a failure', strpos($said, $noPipelines) !== FALSE
  && strpos($said, '34001') === FALSE && preg_match('/^(WARNING|ERROR)!!! .*accepts no pipeline/m', $said) === 0, $said);
check('-v says nothing of the kit\'s examples, & PHP raised nothing', !namesAnExample($said) && !phpComplained($said), $said);
check('there is no data key yet, & that fails nothing, because no library is at the install level', strpos($said, '  '.str_pad('Data key', 28).'NOT PRESENT, -fp makes it'."\n") !== FALSE,
  $said);


// Part 3. -h, which the Engine prints & HRCloud3 adds to.
list ($status, $said) = hrcloud3($hosted, array('-h'));
check('-h describes HRCloud3, names cloudCore.php & its repository', $status === 0
  && strpos($said, "HRCloud3 ".$release."\nA home-hosted cloud storage platform built on the HRProprietary Engine.") !== FALSE
  && strpos($said, "  php cloudCore.php [argument]\n") !== FALSE && strpos($said, 'https://github.com/zelon88/HRCloud3') !== FALSE, $said);
check('-h lists the Engine\'s commands, the account commands among them, & no command of HRCloud3\'s own', strpos($said, '  -fp, --fix-permissions') !== FALSE
  && strpos($said, '--account') !== FALSE && strpos($said, '  --app-') === FALSE, $said);
check('-h lists HRCloud3\'s documents', strpos($said, 'Documentation/CHANGELOG.txt') !== FALSE && strpos($said, 'Documentation/ABOUT_AUTHENTICATION.txt') !== FALSE
  && strpos($said, 'Documentation/ABOUT_PAGES.txt') !== FALSE && strpos($said, 'Documentation/CREATING_INTERFACES.txt') !== FALSE
  && strpos($said, 'Documentation/ABOUT_ENCRYPTION.txt') !== FALSE, $said);
check('-h lists --storage, because HRCloud3 keeps libraries it can encrypt', strpos($said, '  --storage --encrypt ') !== FALSE && strpos($said, '  --storage --keys ') !== FALSE, $said);
check('-h says nothing of the kit\'s examples, & PHP raised nothing', !namesAnExample($said) && !phpComplained($said), $said);


// Part 4. HRCloud3 has no command of its own, so the kernel refuses every argument beginning --app.
list ($status, $said) = hrcloud3($hosted, array('--app-nothing'));
check('an argument beginning --app is refused with status 2, & PHP raised nothing', $status === 2 && strpos($said, '--app-nothing') !== FALSE && !phpComplained($said), $said);


// Part 5. -fp installs HRCloud3 into the data location & publishes the loader & the interface's assets.
list ($status, $said) = hrcloud3($hosted, array('-fp'));
check('-fp installs HRCloud3 into Application in the data location, & runs the installed copy\'s -fp', $status === 0
  && preg_match('#  Installed   Installed [0-9]+ file\(s\) from /var/www/html/HRProprietary/HRCloud3 into /DATA/HRCloud3/Application\.\n#', $said) === 1
  && strpos($said, "  Running     /DATA/HRCloud3/Application/cloudCore.php -fp\n") !== FALSE && !phpComplained($said), $said);
check('the installed copy publishes the loader & the interface\'s 17 files a browser fetches', preg_match('#  Published   Wrote 1 & removed [0-9]+ name\(s\)\. Serves the loader & 17 other file\(s\)\.\n#', $said) === 1
  && namesIn($hosted) === array('DATA', 'UI', 'cloudCore.php'), implode(' ', namesIn($hosted)));
$hostedInterface = namesBeneath($hosted.'/UI');
check('the hosted location holds the stylesheet, the scripts & the icon, & no component, pack or other PHP file', count(preg_grep('/\.php$/', $hostedInterface)) === 0
  && count(array_intersect(array('HRCloud3.css', 'HRC3-Functions.js', 'HRC3-SignIn.js', 'HRC3-SignInTimer.js', 'HRC3-Files.js', 'HRC3-Home.js', 'HRC3-Admin.js', 'HRC3-Apps.js', 'favicon.svg'), $hostedInterface)) === 9, implode(' ', $hostedInterface));
clearstatcache();
check('the installation is whole, & root\'s', is_file($installed.'/cloudCore.php') && is_file($installed.'/Resources/Engine/engine.php') && is_file($installed.'/Resources/config.php')
  && is_file($installed.'/Documentation/CHANGELOG.txt') && fileowner($installed) === 0 && fileowner($installed.'/cloudCore.php') === 0 && (fileperms($installed) & 0022) === 0,
  implode(' ', namesIn($installed)));
$webAccount = posix_getpwnam('www-data');
check('Accounts & Users are made, the web server account\'s & 0700', is_array($webAccount) && is_dir('/DATA/HRCloud3/Accounts') && is_dir('/DATA/HRCloud3/Users')
  && fileowner('/DATA/HRCloud3/Accounts') === $webAccount['uid'] && fileowner('/DATA/HRCloud3/Users') === $webAccount['uid']
  && (fileperms('/DATA/HRCloud3/Accounts') & 0777) === 0700 && (fileperms('/DATA/HRCloud3/Users') & 0777) === 0700, implode(' ', namesIn('/DATA/HRCloud3')));
check('-fp says nothing of the kit\'s examples', !namesAnExample($said), $said);
$dataKeyPath = '/DATA/HRCloud3/Secrets/hrcloud3-data-key.php';
$dataKeyText = (string)@file_get_contents($dataKeyPath);
$dataKeyId = (preg_match('/^KeyId ([a-f0-9]{16})$/m', $dataKeyText, $keyIdMatch) === 1) ? $keyIdMatch[1] : '';
$dataKeyStatus = @lstat($dataKeyPath);
$webGroup = posix_getgrnam('www-data');
// The install secret is named for the name an administrator gives the installation, & the data key for HRCloud3's identity, which never moves.
check('-fp makes the data key beside the install secret in Secrets, root\'s, the web server account\'s group & 0640, with one name, & names it', $dataKeyId !== ''
  && strpos($said, '  Data key made in /DATA/HRCloud3/Secrets, key '.$dataKeyId.'. Group www-data may read it. Back it up with the libraries.'."\n") !== FALSE
  && preg_match('/\A<\?php die\(\); \?>\nHRProprietary data key 1\nKeyId [a-f0-9]{16}\nKey [a-f0-9]{64}\n\z/', $dataKeyText) === 1 && is_array($dataKeyStatus)
  && $dataKeyStatus['uid'] === 0 && is_array($webGroup) && $dataKeyStatus['gid'] === $webGroup['gid'] && ($dataKeyStatus['mode'] & 07777) === 0640 && $dataKeyStatus['nlink'] === 1
  && namesIn('/DATA/HRCloud3/Secrets') === array('HRCloud3-secret.php', 'hrcloud3-data-key.php'), $said.implode(' ', namesIn('/DATA/HRCloud3/Secrets')));
// From v1.0.1, an installation a v1.0.0 release left ScanCore in, beside the Kernel & the Engine. No release ships that folder now.
$retiredScanCore = mustBeInstallFolder($installed.'/Resources/ScanCore');
if (!mkdir(mustBeInstallFolder($retiredScanCore.'/Logs'), 0755, TRUE)) testStop($retiredScanCore.' could not be made.');
rewriteInstalled($retiredScanCore.'/ScanCore.php', "<?php\n");
rewriteInstalled($retiredScanCore.'/Logs/index.html', "\n");
list ($status, $said) = hrcloud3($installed, array('-fp'));
clearstatcache();
check('-fp takes away the folder v1.0.0 kept ScanCore in, & leaves ScanCore in the ScanCore pipeline\'s folder', $status === 0
  && strpos($said, '  REMOVED     '.$retiredScanCore.', which no release of HRCloud3 ships.'."\n") !== FALSE && !file_exists($retiredScanCore)
  && is_file($installed.'/Resources/Pipelines/ScanCore/ScanCore/ScanCore.php') && !phpComplained($said), $said);
check('& a second -fp keeps the data key exactly as it was', strpos($said, '  Data key in /DATA/HRCloud3/Secrets, key '.$dataKeyId.'. Group www-data may read it.'."\n") !== FALSE
  && (string)file_get_contents($dataKeyPath) === $dataKeyText && is_array(@lstat($dataKeyPath)) && lstat($dataKeyPath)['ino'] === $dataKeyStatus['ino'], $said);


// Part 6. The installed copy, & the loader that runs it.
list ($status, $said) = hrcloud3($installed, array('-v'));
check('the installed copy\'s -v reports the installation & the hosted location as they are', $status === 0 && allIn(array_merge($tierRows, $coreRows, array($noPipelines,
  "  Installation                OK, /DATA/HRCloud3/Application\n",
  "  Hosted location             OK, /var/www/html/HRProprietary/HRCloud3. Serves the loader & 17 other file(s) from /DATA/HRCloud3/Application.\n")), $said)
  && !namesAnExample($said) && !phpComplained($said), $said);
list ($status, $said) = hrcloud3($hosted, array('-v'));
check('the loader runs the installed copy', $status === 0 && strpos($said, "HRCloud3 ".$release."\n") !== FALSE && strpos($said, "  Installation                OK, /DATA/HRCloud3/Application\n") !== FALSE
  && !phpComplained($said), $said);


// Part 7. An account, managed from the command line. Root hands each command to the web server account.
list ($status, $said) = hrcloud3($installed, array('--account', '--add', 'alice', 'alice@example.com'));
check('--account --add makes an account & shows its password once', $status === 0 && preg_match('/[A-Za-z0-9]{20}/', $said, $passwordMatch) === 1 && !phpComplained($said), $said);
$alicePassword = isset($passwordMatch[0]) ? $passwordMatch[0] : '';
list ($status, $listSaid) = hrcloud3($installed, array('--account', '--list'));
check('--account --list names the account, confirmed, with its address', $status === 0 && strpos($listSaid, 'alice') !== FALSE && strpos($listSaid, 'alice@example.com') !== FALSE
  && !phpComplained($listSaid), $listSaid);
check('--account --list shows no hash', preg_match('/\$argon2|\$2y\$|[0-9a-f]{64}/', $listSaid) === 0, $listSaid);
$accountNames = namesBeneath('/DATA/HRCloud3/Accounts');
check('no name in Accounts reveals the username or the address', count($accountNames) > 0 && count(preg_grep('/alice|example/i', $accountNames)) === 0, implode(' ', $accountNames));
check('Users holds nothing until the user first signs in, because accountFolderPath() makes a folder the first time it is needed', namesIn('/DATA/HRCloud3/Users') === array(),
  implode(' ', namesIn('/DATA/HRCloud3/Users')));
list ($status, $said) = hrcloud3($installed, array('--account', '--admin', 'alice'));
list ($listStatus, $listSaid) = hrcloud3($installed, array('--account', '--list'));
check('--account --admin makes the account an administrator', $status === 0 && $listStatus === 0 && preg_match('/alice.*admin/i', $listSaid) === 1 && !phpComplained($said), $said.$listSaid);
list ($status, $said) = hrcloud3($installed, array('--account', '--disable', 'alice'));
list ($listStatus, $listSaid) = hrcloud3($installed, array('--account', '--list'));
check('--account --disable disables it', $status === 0 && preg_match('/alice.*disabled/i', $listSaid) === 1 && !phpComplained($said), $said.$listSaid);
list ($status, $said) = hrcloud3($installed, array('--account', '--enable', 'alice'));
list ($listStatus, $listSaid) = hrcloud3($installed, array('--account', '--list'));
check('--account --enable enables it again', $status === 0 && preg_match('/alice.*disabled/i', $listSaid) === 0 && strpos($listSaid, 'alice') !== FALSE && !phpComplained($said), $said.$listSaid);


// Part 8. The pages, through the loader, as Apache would hand a request to it. Each request is a php-cgi process of its own, run as
// the web server account. Mail is handed to a stand-in that keeps every message in the scratch folder.
$mailFolder = makeFolder(scratchPath('mail'), 0755);
$mailbox = writeScratchFile($mailFolder.'/mailbox.txt', '', 0666);
$mailStandIn = writeScratchFile($mailFolder.'/sendmail', "#!/bin/sh\ncat >> ".$mailbox."\nprintf '%s\\n' '----END----' >> ".$mailbox."\n", 0755);
$fingerprintOf = function ($relativePath) use ($installed) { return substr((string)hash_file('sha256', $installed.'/UI/Default/'.$relativePath), 0, 12); };
$configPath = mustBeInstallFolder($installed.'/Resources/config.php');
$shippedConfig = (string)file_get_contents($configPath);
check('HRCloud3 ships with verbose logging on while it is in development, & marks no component', substr_count($shippedConfig, "\n\$Verbose = TRUE;\n") === 1
  && substr_count($shippedConfig, "\n\$MarkPageComponents = FALSE;\n") === 1);
if (substr_count($shippedConfig, "\n\$MarkPageComponents = FALSE;\n") !== 1 or substr_count($shippedConfig, "\n\$Verbose = TRUE;\n") !== 1) testStop('The installed config.php is not as --config --repair wrote it.');
list ($status, $headers, $page, $complaint) = webRequest('GET', '', array());
check('a visitor is drawn the sign in page, with the policy that keeps its key from another site', $status === 200 && stripos($headers, 'Cross-Origin-Opener-Policy: same-origin') !== FALSE
  && strpos($page, '<title>Sign in - HRCloud3</title>') !== FALSE && strpos($page, "data-hrc3-page='signin'") !== FALSE && $complaint === '' && !phpComplained($page)
  && !namesAnExample($page), $headers.$page.$complaint);
preg_match_all("#(?:href|src)='(UI/[^'?]+)\\?v=[0-9]+'#", $page, $assetMatches);
$assetsServed = array_filter($assetMatches[1], function ($assetPath) use ($hosted) { return is_file($hosted.'/'.$assetPath); });
check('every asset the page links is in the hosted location, at the address the page names, with its time', count($assetMatches[1]) === 4 && count($assetsServed) === 4,
  implode(' ', $assetMatches[1]));
list ($status, $headers, $page, $complaint) = webRequest('GET', 'page=settings', array());
check('an address naming settings asks a visitor to sign in first, & leads to settings once they have', $status === 200 && strpos($page, '<title>Sign in - HRCloud3</title>') !== FALSE
  && strpos($page, 'cloudCore.php?page=settings') !== FALSE, $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => $alicePassword));
$aliceKey = keyIn($page);
check('alice signs in with the password --account --add showed, & is handed a key', $status === 200 && $aliceKey !== '' && $complaint === '', $page.$complaint);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => $aliceKey));
check('signed in, settings shows her account, offers to change the password & the address, & offers no file lifetime', $status === 200
  && strpos($page, '<title>Settings - HRCloud3</title>') !== FALSE && strpos($page, '>alice@example.com</dd>') !== FALSE && strpos($page, "data-hrc3-action='password'") !== FALSE
  && strpos($page, "data-hrc3-action='address'") !== FALSE && strpos($page, 'SignInFileLifetime') === FALSE && $complaint === '' && !phpComplained($page), $page.$complaint);
$builtFrom = function ($label, $relativePath) use ($fingerprintOf, $stampOf) { return $label.' from Default '.$stampOf($relativePath).' #'.$fingerprintOf($relativePath); };
$settingsLine = 'Built the settings page with the Page Core '.$componentVersions['PageCore'].' for HRCloud3 '.$release.'. Interface Default '.$interfaceVersion.', language en '.$languageVersion.', color blue. Components: '
  .$builtFrom('header.php', 'header.php').', '.$builtFrom('taskbar.php', 'taskbar.php').', '.$builtFrom('settingsGui.php', 'settingsGui.php').', '.$builtFrom('footer.php', 'footer.php')
  .', '.$builtFrom('styleCore.php', 'styleCore.php').', '.$builtFrom('Languages/en', 'Languages/en/languageStrings.php').'. Assets: '.$builtFrom('Stylesheet', 'Resources/CSS/HRCloud3.css')
  .', '.$builtFrom('Library', 'Resources/JS/HRC3-Functions.js').', '.$builtFrom('SignIn', 'Resources/JS/HRC3-SignIn.js').', '.$builtFrom('SignInTimer', 'Resources/JS/HRC3-SignInTimer.js')
  .', '.$builtFrom('Files', 'Resources/JS/HRC3-Files.js').', '.$builtFrom('Home', 'Resources/JS/HRC3-Home.js').', '.$builtFrom('Admin', 'Resources/JS/HRC3-Admin.js')
  .', '.$builtFrom('Apps', 'Resources/JS/HRC3-Apps.js').', '.$builtFrom('Icon', 'Resources/Image/favicon.svg').'.';
check('with --Enhanced Logging Verbosity-- on, as HRCloud3 ships it, each page is logged with every file it was built from, its layer, its stamp & its fingerprint', webLogSays(array($settingsLine)),
  'expected '.$settingsLine."\nlogged ".webLogLinesWith('Built the settings page'));
rewriteInstalled($configPath, str_replace("\n\$Verbose = TRUE;\n", "\n\$Verbose = FALSE;\n", $shippedConfig));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'apps', 'interface' => '../../Default', 'language' => 'fr', 'color' => 'dark', 'SignInKey' => $aliceKey));
check('apps is the App Launcher, from v1.1.0, with a tile for Notes from v1.1.4, in the color asked for, in English where the language asked for is not offered, & in Default', $status === 200
  && strpos($page, "<html lang='en' dir='ltr' data-color='dark'>") !== FALSE && strpos($page, "data-hrc3-go='app' data-hrc3-app='Notes'") !== FALSE && strpos($page, "href='UI/Default/") !== FALSE
  && strpos($page, '<title>Apps - HRCloud3</title>') !== FALSE && $complaint === '', $page.$complaint);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'home', 'SignInKey' => $aliceKey));
preg_match_all("/data-hrc3-go='([a-z]+)'/", $page, $taskbarMatches);
check('home welcomes her & holds HRAI, & the taskbar offers Home, Apps, Files & Settings, in that order, & from v1.1.2 Admin last, because she is an administrator', $status === 200 && strpos($page, '<h1 class=\'hrc3-page-heading\'>Welcome, alice</h1>') !== FALSE
  && strpos($page, "id='hrc3AssistantForm' action='about:blank'") !== FALSE && strpos($page, "<div class='hrc3-assistant-log' id='hrc3AssistantLog' role='log'") !== FALSE && strpos($page, "<ol class='hrc3-assistant-thread' id='hrc3AssistantThread'>") !== FALSE && strpos($page, 'HRC3-Home.js?v=') !== FALSE
  && $taskbarMatches[1] === array('home', 'apps', 'files', 'settings', 'admin') && strpos($page, "data-hrc3-go='home' aria-current='page'") !== FALSE && $complaint === '' && !phpComplained($page), $page.$complaint);
check('with it off, no page is logged', !webLogSays(array('Built the home page')), webLogLinesWith('Built the home page'));
list ($madeStatus, $madeSaid) = runCommand(array('mkdir', '-p', $installed.'/UI/Second', $installed.'/UI/Broken'));
rewriteInstalled($installed.'/UI/Second/uiVersionInfo.php', "<?php\n\$InterfaceVersion = 'v".$interfaceVersion."';\n");
rewriteInstalled($installed.'/UI/Broken/uiVersionInfo.php', "<?php\n\$InterfaceVersion = 'v0.0.1';\n");
if (substr_count($shippedConfig, "\$SupportedInterfaces = array('Default');") !== 1) testStop('The installed config.php does not offer Default alone, as HRCloud3 ships it.');
rewriteInstalled($configPath, str_replace("\$SupportedInterfaces = array('Default');", "\$SupportedInterfaces = array('Default', 'Second', 'Broken');", $shippedConfig));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => $aliceKey));
check('the appearance form offers each interface that can be used, & never one that cannot', $madeStatus === 0 && $status === 200
  && strpos($page, "<option value='Default' selected>Default</option>") !== FALSE && strpos($page, "<option value='Second'>Second</option>") !== FALSE
  && strpos($page, 'Broken') === FALSE && $complaint === '' && !phpComplained($page), $madeSaid.$page.$complaint);
// From v1.1.3 each choice of appearance is kept in the signed in user's account as it is made, & every page she is signed in to is drawn with it.
check('the appearance card keeps each choice in her account as it is made, & posts no form, & a library\'s level is changed only once she confirms it in a dialog',
  strpos($page, "id='hrc3AppearanceCard' aria-labelledby='hrc3AppearanceHeading' data-hrc3-keeps='account'") !== FALSE && strpos($page, "<select data-hrc3-choice='interface'>") !== FALSE
  && strpos($page, "<select data-hrc3-choice='color'>") !== FALSE && strpos($page, "<form class='hrc3-form' id='hrc3AppearanceForm' action='about:blank'>") !== FALSE
  && strpos($page, "name='interface'") === FALSE && strpos($page, "name='color'") === FALSE && strpos($page, "id='hrc3AppearanceShow' hidden>Show it now</button>") !== FALSE
  && strpos($page, "<dialog class='hrc3-dialog' id='hrc3LevelDialog' aria-labelledby='hrc3LevelDialogMessage' aria-describedby='hrc3LevelDialogNote'>") !== FALSE, $page);
list ($status, $headers, $colorPage, $colorComplaint) = webRequest('POST', '', array('SignInAction' => 'appearance', 'SignInKey' => $aliceKey, 'SignInColor' => 'dark'));
list ($status, $headers, $interfacePage, $interfaceComplaint) = webRequest('POST', '', array('SignInAction' => 'appearance', 'SignInKey' => $aliceKey, 'SignInInterface' => 'Second'));
check('her page keeps a color & an interface in her account, each with the key alone', outcomeIn($colorPage) === 'appearance-saved' && outcomeIn($interfacePage) === 'appearance-saved'
  && $colorComplaint === '' && $interfaceComplaint === '', $colorPage.$colorComplaint.$interfacePage.$interfaceComplaint);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'settings', 'interface' => 'Default', 'color' => 'red', 'SignInKey' => $aliceKey));
check('every page she is signed in to is drawn with them, whatever its request carries', $status === 200 && strpos($page, "data-color='dark'>") !== FALSE
  && strpos($page, "<option value='Second' selected>Second</option>") !== FALSE && strpos($page, "<option value='dark' selected>Dark</option>") !== FALSE && $complaint === ''
  && !phpComplained($page), $page.$complaint);
check('& is logged as drawn with them', webLogSays(array('Built the settings page with the Page Core '.$componentVersions['PageCore'].' for HRCloud3 '.$release.'. Interface Second '.$interfaceVersion
  .' over Default '.$interfaceVersion.', language en '.$languageVersion.', color dark.')), webLogLinesWith('Built the settings page'));
list ($status, $headers, $page, $complaint) = webRequest('GET', 'color=red', array());
check('a visitor\'s page is drawn with the choices its request carries, & none of hers', $status === 200 && strpos($page, "data-color='red'>") !== FALSE
  && strpos($page, '<title>Sign in - HRCloud3</title>') !== FALSE && $complaint === '', $page.$complaint);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'appearance', 'SignInKey' => $aliceKey, 'SignInColor' => '../dark'));
check('a choice that is not one is refused', outcomeIn($page) === 'appearance-invalid' && $complaint === '', $page.$complaint);
rewriteInstalled($configPath, $shippedConfig);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => $aliceKey));
check('an interface she kept that is no longer offered is passed over without a word, & the color she kept is still hers', $status === 200 && strpos($page, "data-color='dark'>") !== FALSE
  && strpos($page, 'Second') === FALSE && !webLogSays(array('The interface Second')) && $complaint === '', $page.webLogLinesWith('Second'));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'appearance', 'SignInKey' => $aliceKey, 'SignInInterface' => 'Default', 'SignInColor' => 'blue'));
check('& she keeps Default & blue again, as HRCloud3 ships them, in one request', outcomeIn($page) === 'appearance-saved' && $complaint === '', $page.$complaint);
check('no web request is warned about a served location, because HRCloud3 serves none', !webLogSays(array('No served location is set inside the hosted location')));
$aliceKey = tradedKey($aliceKey);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'address', 'SignInKey' => $aliceKey, 'SignInPassword' => $alicePassword, 'SignInEmail' => 'alice2@example.org'));
$mailed = (string)file_get_contents($mailbox);
check('asking for a new address mails a code to the new address & to nobody else', outcomeIn($page) === 'address-code-sent' && strpos($mailed, 'To: alice2@example.org') !== FALSE
  && strpos($mailed, 'alice@example.com') === FALSE && lastMailedCode() !== '' && $complaint === '', $page.$mailed.$complaint);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'address-confirm', 'SignInKey' => $aliceKey, 'SignInCode' => 'AAAAAAAAAA'));
check('a wrong code changes nothing', outcomeIn($page) === 'code-wrong', $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'address-confirm', 'SignInKey' => $aliceKey, 'SignInCode' => lastMailedCode()));
$mailed = (string)file_get_contents($mailbox);
check('the right code changes the address, & a notice goes to the old one', outcomeIn($page) === 'address-changed' && strpos($mailed, 'To: alice@example.com') !== FALSE
  && strpos($mailed, 'Subject: HRCloud3: your account was changed') !== FALSE && $complaint === '', $page.$mailed.$complaint);
list ($listStatus, $listSaid) = hrcloud3($installed, array('--account', '--list'));
check('--account --list shows the new address', strpos($listSaid, 'alice2@example.org') !== FALSE && strpos($listSaid, 'alice@example.com') === FALSE, $listSaid);
$aliceKey = tradedKey($aliceKey);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'password', 'SignInKey' => $aliceKey, 'SignInPassword' => 'not-her-password', 'SignInNewPassword' => 'correct-horse-battery-staple'));
check('a wrong current password changes nothing', outcomeIn($page) === 'credentials-wrong', $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'password', 'SignInKey' => $aliceKey, 'SignInPassword' => $alicePassword, 'SignInNewPassword' => 'short'));
check('a new password that is too short is refused', outcomeIn($page) === 'password-short', $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'password', 'SignInKey' => $aliceKey, 'SignInPassword' => $alicePassword, 'SignInNewPassword' => 'correct-horse-battery-staple'));
check('the right one changes it', outcomeIn($page) === 'password-changed' && $complaint === '', $page.$complaint);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => $aliceKey));
check('every sign in the account had is over, so the key she held draws the sign in page', strpos($page, '<title>Sign in - HRCloud3</title>') !== FALSE, $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => $alicePassword));
check('the old password no longer signs in', outcomeIn($page) === 'credentials-wrong', $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'signin', 'SignInUsername' => 'alice', 'SignInPassword' => 'correct-horse-battery-staple'));
$aliceKey = keyIn($page);
check('the new one does', $aliceKey !== '', $page);
rewriteInstalled($configPath, str_replace("\n\$MarkPageComponents = FALSE;\n", "\n\$MarkPageComponents = TRUE;\n", $shippedConfig));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'home', 'SignInKey' => $aliceKey));
check('with --Mark Page Components-- on, each component is marked in the page, & named as the log names it', $status === 200
  && strpos($page, '<!-- Page component begins: '.$builtFrom('homeGui.php', 'homeGui.php').' -->') !== FALSE
  && strpos($page, '<!-- Page component ends: footer.php -->') !== FALSE && substr_count($page, '<!-- Page component begins: ') === 4, $page);
rewriteInstalled($configPath, $shippedConfig);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'home', 'SignInKey' => $aliceKey));
check('with it off, as it ships, nothing is marked', strpos($page, '<!-- Page component') === FALSE && strpos($page, "id='hrc3Assistant'") !== FALSE, $page);
$versionPath = mustBeInstallFolder($installed.'/UI/Default/uiVersionInfo.php');
$shippedVersion = (string)file_get_contents($versionPath);
if (substr_count($shippedVersion, "\$InterfaceVersion = 'v".$interfaceVersion."';") !== 1) testStop('The installed UI/Default/uiVersionInfo.php is not as it ships.');
rewriteInstalled($versionPath, str_replace("\$InterfaceVersion = 'v".$interfaceVersion."';", "\$InterfaceVersion = 'v0.9.8';", $shippedVersion));
list ($status, $headers, $page, $complaint) = webRequest('GET', '', array());
check('with the base interface at another version, a visitor is answered 503 in one sentence of plain text', $status === 503 && stripos($headers, 'Content-Type: text/plain') !== FALSE
  && trim($page) === 'HRCloud3 could not draw this page. Its administrator\'s log says why.' && $complaint === '', $headers.$page.$complaint);
check('& the log says why, with error 51000', webLogSays(array('The interface Default reports version 0.9.8 & this application requires '.$interfaceVersion.'. It was not used.', 'HRCloud3-51000, ',
  'A page could not be drawn, so the visitor was told so in plain text.')));
list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v says the interface failed & why, & counts it', strpos($said, "  Default                     FAILED, reports 0.9.8\n") !== FALSE && preg_match('/[1-9][0-9]* check\(s\) failed\./', $said) === 1, $said);
rewriteInstalled($versionPath, $shippedVersion);
list ($status, $headers, $page, $complaint) = webRequest('GET', '', array());
check('put back, the sign in page is drawn again', $status === 200 && strpos($page, '<title>Sign in - HRCloud3</title>') !== FALSE && (string)file_get_contents($versionPath) === $shippedVersion, $page);


// Part 9. The Files page & the Engine's Storage Core, from v1.0.0. A library is asked through the loader as the page's script asks it,
// as alice, who is an administrator, & bob, who is not. config.php is changed only in the copy in memory, & each change is put back.
$librariesFolder = '/DATA/HRCloud3/Libraries';
$webAccount = posix_getpwnam('www-data');
$librariesStatus = @lstat($librariesFolder);
check('-fp made Libraries in the data location, the web server account\'s & 0700, because the contract gives LibraryLoc the web role', is_array($librariesStatus)
  && ($librariesStatus['mode'] & 0170000) === 0040000 && $librariesStatus['uid'] === $webAccount['uid'] && ($librariesStatus['mode'] & 0777) === 0700, implode(' ', namesIn($librariesFolder)));
check('the web requests above made no library, & left only the time of their last sweep in Libraries', namesIn($librariesFolder) === array('swept'), implode(' ', namesIn($librariesFolder)));
list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v names each library, where it is made, & how long the trash keeps what it holds', allIn(array("  Storage Core                OK, ".$componentVersions['StorageCore']."\n",
  "Libraries\n  Drive                       OK, personal, made on first use at /DATA/HRCloud3/Libraries/Drive\n",
  "  Shared                      OK, shared, made on first use at /DATA/HRCloud3/Libraries/Shared\n", "  Trash                       Emptied after 30 day(s)\n",
  '  '.str_pad('Data key', 28).'OK, key '.$dataKeyId.', root:www-data 0640. Back it up with the libraries'."\n"), $said)
  && !phpComplained($said), $said);
$failedBefore = (preg_match('/([0-9]+) check\(s\) failed\./', $said, $failedMatch) === 1) ? (int)$failedMatch[1] : 0;

// Holds each user's key, & trades it for a new one once it is ten seconds old, as a page's timer does.
$storageKeys = array();
function signInFor($username, $password) {
  global $storageKeys;
  list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'signin', 'SignInUsername' => $username, 'SignInPassword' => $password));
  $storageKeys[$username] = array('Key' => keyIn($page), 'Issued' => time());
  return $storageKeys[$username]['Key']; }
function keyFor($username) {
  global $storageKeys;
  if (time() - $storageKeys[$username]['Issued'] >= 10) $storageKeys[$username] = array('Key' => tradedKey($storageKeys[$username]['Key']), 'Issued' => time());
  return $storageKeys[$username]['Key']; }

// Asks a library for something as a user, with the files & the further variables & settings given. Gives back what webForm() gives back,
// & the reply read out of the answer, or NULL where there is none.
function storageAsk($username, $fields, $files = array(), $extraEnvironment = array(), $phpSettings = array()) {
  $fields['SignInKey'] = keyFor($username);
  list ($status, $headers, $page, $complaint) = webForm($fields, $files, $extraEnvironment, $phpSettings);
  $lines = explode("\n", trim($page));
  $reply = json_decode((string)end($lines), TRUE);
  if ($complaint !== '' or phpComplained($page)) $GLOBALS['storageComplaints'][] = $complaint.$page;
  return array($status, $headers, $page, $complaint, (is_array($reply) && isset($reply['Storage']) && is_array($reply['Storage'])) ? $reply['Storage'] : NULL); }
$storageComplaints = array();

// Names the entries a listing gives, in its order.
function entryNames($reply) {
  $names = array();
  foreach ((array)field($reply, 'Entries') as $entry) $names[] = (string)field($entry, 'Name');
  return $names; }

// Says whether a path is a real folder or file the web server account owns, with the mode given.
function webOwns($path, $mode) {
  global $webAccount;
  clearstatcache();
  $status = @lstat($path);
  return is_array($status) && ($status['mode'] & 0120000) !== 0120000 && $status['uid'] === $webAccount['uid'] && ($status['mode'] & 0777) === $mode; }

list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive'));
check('a library asked without a key answers signed-out in one line of JSON, & never draws the sign in page', $status === 200 && trim($page) === '{"Storage":{"Outcome":"signed-out"}}', $page);
list ($status, $said) = hrcloud3($installed, array('--account', '--add', 'bob', 'bob@example.com'));
$bobPassword = (preg_match('/[A-Za-z0-9]{20}/', $said, $passwordMatch) === 1) ? $passwordMatch[0] : '';
check('bob is added, who is not an administrator', $status === 0 && $bobPassword !== '', $said);
check('alice & bob each sign in', signInFor('alice', 'correct-horse-battery-staple') !== '' && signInFor('bob', $bobPassword) !== '');
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'explode'));
check('an action no library has is answered action-invalid', field($reply, 'Outcome') === 'action-invalid', $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'files', 'SignInKey' => keyFor('bob')));
check('the Files page is drawn for a signed in user, with its shell & its script, & the taskbar offers it', $status === 200 && strpos($page, '<title>Files - HRCloud3</title>') !== FALSE
  && strpos($page, "id='hrc3FilesCard'") !== FALSE && strpos($page, "HRC3-Files.js") !== FALSE && strpos($page, "data-hrc3-go='files' aria-current='page'") !== FALSE
  && $complaint === '' && !phpComplained($page), $page.$complaint);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'home', 'SignInKey' => keyFor('bob')));
check('every other page\'s taskbar offers Files too', strpos($page, "data-hrc3-go='files'>Files</button>") !== FALSE, $page);

list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'libraries'));
$bobLibraries = array();
foreach ((array)field($reply, 'Libraries') as $libraryRecord) $bobLibraries[(string)field($libraryRecord, 'Name')] = $libraryRecord;
check('bob is offered Drive, his own to write & to empty, & Shared, which he only reads, each with its level', field($reply, 'Outcome') === 'libraries' && array_keys($bobLibraries) === array('Drive', 'Shared')
  && field($bobLibraries['Drive'], 'Level') === 'none' && field($bobLibraries['Shared'], 'Level') === 'none'
  && field($bobLibraries['Drive'], 'Kind') === 'personal' && field($bobLibraries['Drive'], 'Writable') === TRUE && field($bobLibraries['Drive'], 'Purgeable') === TRUE
  && field($bobLibraries['Shared'], 'Kind') === 'shared' && field($bobLibraries['Shared'], 'Writable') === FALSE && field($bobLibraries['Shared'], 'Purgeable') === FALSE
  && (int)field($reply, 'UploadLimit') > 0 && field($reply, 'TrashDays') === 30, $page);
check('asking for the libraries makes nothing', namesIn($librariesFolder) === array('swept'), implode(' ', namesIn($librariesFolder)));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('alice', array('StorageAction' => 'libraries'));
check('alice, an administrator, may write Shared & empty its trash', strpos($page, '{"Name":"Shared","Kind":"shared","Writable":true,"Purgeable":true,"Level":"none","Levels":[],"Compression":"off","Compresses":false,"CompressChosen":false}') !== FALSE, $page);

list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive', 'StorageFolder' => ''));
$bobSpaces = namesIn($librariesFolder.'/Drive');
$bobFolder = (string)reset($bobSpaces);
$bobSpace = $librariesFolder.'/Drive/'.$bobFolder;
check('the first listing makes Drive & bob\'s space in it, named for his account\'s random folder, each the web server account\'s & 0700', field($reply, 'Outcome') === 'listed'
  && field($reply, 'Entries') === array() && field($reply, 'Writable') === TRUE && count($bobSpaces) === 1 && preg_match('/^[a-f0-9]{18}$/D', $bobFolder) === 1
  && namesIn($bobSpace) === array('Files', 'Incoming', 'Trash') && webOwns($librariesFolder.'/Drive', 0700) && webOwns($bobSpace, 0700) && webOwns($bobSpace.'/Files', 0700), $page);
check('bob\'s space is named as his folder in Users is, so no path names him', in_array($bobFolder, namesIn('/DATA/HRCloud3/Users'), TRUE), implode(' ', namesIn('/DATA/HRCloud3/Users')));

list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'folder', 'StorageLibrary' => 'Drive', 'StorageNewName' => 'Photos'));
check('a folder is made', field($reply, 'Outcome') === 'made' && webOwns($bobSpace.'/Files/Photos', 0700), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'folder', 'StorageLibrary' => 'Drive', 'StorageNewName' => 'Photos'));
check('a name that is taken is refused', field($reply, 'Outcome') === 'exists', $page);
$refusedNames = array();
foreach (array('..', '.', 'a/b', ' Leading', 'Trailing ', "Line\nBreak", '') as $badName) {
  list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'folder', 'StorageLibrary' => 'Drive', 'StorageNewName' => $badName));
  if (field($reply, 'Outcome') !== 'name-invalid') $refusedNames[] = json_encode($badName).' '.$page; }
check('a name that is a dot or two, holds a slash or a control character, begins or ends with a space, or is empty is refused', $refusedNames === array(), implode(' ', $refusedNames));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive', 'StorageFolder' => '../../../Accounts'));
check('a folder that climbs out of the space is refused before anything is looked at', field($reply, 'Outcome') === 'folder-invalid', $page);

$hello = "Hello, world!\n";
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Drive', 'StorageWhenTaken' => 'keep'), array(array('hello world.txt', $hello)));
check('a file is uploaded, kept under its own name, the web server account\'s & 0600', field($reply, 'Outcome') === 'uploaded'
  && field(field(field($reply, 'Stored'), 0), 'StoredAs') === 'hello world.txt' && (string)@file_get_contents($bobSpace.'/Files/hello world.txt') === $hello
  && webOwns($bobSpace.'/Files/hello world.txt', 0600) && namesIn($bobSpace.'/Incoming') === array(), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Drive', 'StorageWhenTaken' => 'keep'), array(array('hello world.txt', 'second')));
check('a second upload of the name is kept beside the first, numbered before its extension, & the first is untouched', field($reply, 'Outcome') === 'uploaded'
  && field(field(field($reply, 'Stored'), 0), 'StoredAs') === 'hello world (2).txt' && (string)@file_get_contents($bobSpace.'/Files/hello world.txt') === $hello, $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Drive', 'StorageWhenTaken' => 'refuse'), array(array('hello world.txt', 'third')));
check('& one that is told to refuse a taken name is refused, & replaces nothing', field($reply, 'Outcome') === 'exists' && (string)@file_get_contents($bobSpace.'/Files/hello world.txt') === $hello, $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Drive', 'StorageWhenTaken' => 'keep'),
  array(array('<i>bold.txt', 'markup'), array('Ünïcödé 10.txt', 'ten'), array('Ünïcödé 2.txt', 'two')));
check('several files go in one request, & a name like markup or in any script is kept exactly', field($reply, 'Outcome') === 'uploaded' && count((array)field($reply, 'Stored')) === 3
  && is_file($bobSpace.'/Files/<i>bold.txt') && is_file($bobSpace.'/Files/Ünïcödé 10.txt'), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive'));
check('a listing gives folders first, then files in the order a person reads them, with sizes, & escapes markup in a name', field($reply, 'Outcome') === 'listed'
  && entryNames($reply) === array('Photos', '<i>bold.txt', 'hello world (2).txt', 'hello world.txt', 'Ünïcödé 2.txt', 'Ünïcödé 10.txt')
  && field(field(field($reply, 'Entries'), 3), 'Size') === strlen($hello) && strpos($page, '<i>') === FALSE, $page);

list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'hello world.txt'));
check('a download is the file itself, as an attachment a browser never shows as a page, sniffs or runs', $status === 200 && $page === $hello
  && stripos($headers, 'Content-Type: application/octet-stream') !== FALSE && strpos($headers, "Content-Disposition: attachment; filename=\"hello world.txt\"; filename*=UTF-8''hello%20world.txt") !== FALSE
  && strpos($headers, 'X-Content-Type-Options: nosniff') !== FALSE && strpos($headers, "Content-Security-Policy: default-src 'none'; sandbox") !== FALSE
  && strpos($headers, 'Cache-Control: private, no-store') !== FALSE && strpos($headers, 'Accept-Ranges: bytes') !== FALSE && strpos($headers, 'Content-Length: '.strlen($hello)) !== FALSE, $headers.$page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'hello world.txt'), array(), array('HTTP_RANGE=bytes=0-4'));
check('a range is sent as part of the file, with status 206', $status === 206 && $page === 'Hello' && strpos($headers, 'Content-Range: bytes 0-4/'.strlen($hello)) !== FALSE, $headers.$page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'hello world.txt'), array(), array('HTTP_RANGE=bytes=-7'));
check('& so are its last bytes', $status === 206 && $page === substr($hello, -7), $headers.$page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'hello world.txt'), array(), array('HTTP_RANGE=bytes=100-'));
check('a range past the end is answered 416, & sends nothing', $status === 416 && $page === '' && strpos($headers, 'Content-Range: bytes */'.strlen($hello)) !== FALSE, $headers.$page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'hello world.txt'),
  array(), array('HTTP_ACCEPT_ENCODING=gzip', 'HTTP_RANGE=bytes=7-'), array('zlib.output_compression=On'));
check('where PHP compresses its output, a download is sent as it is, so a range is the part it names', $status === 206 && $page === substr($hello, 7)
  && stripos($headers, 'Content-Encoding') === FALSE, $headers.$page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'nothing.txt'));
check('a file that is not there answers missing, in JSON a page can read', field($reply, 'Outcome') === 'missing', $page);

list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'rename', 'StorageLibrary' => 'Drive', 'StorageName' => 'hello world.txt', 'StorageNewName' => 'greeting.txt'));
check('a file is renamed', field($reply, 'Outcome') === 'renamed' && (string)@file_get_contents($bobSpace.'/Files/greeting.txt') === $hello, $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'rename', 'StorageLibrary' => 'Drive', 'StorageName' => 'greeting.txt', 'StorageNewName' => 'hello world (2).txt'));
check('a rename to a taken name is refused, & replaces nothing', field($reply, 'Outcome') === 'exists' && (string)@file_get_contents($bobSpace.'/Files/hello world (2).txt') === 'second', $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'move', 'StorageLibrary' => 'Drive', 'StorageName' => 'greeting.txt', 'StorageDestinationFolder' => 'Photos'));
check('a file is moved into a folder', field($reply, 'Outcome') === 'moved' && is_file($bobSpace.'/Files/Photos/greeting.txt') && !file_exists($bobSpace.'/Files/greeting.txt'), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'folder', 'StorageLibrary' => 'Drive', 'StorageFolder' => 'Photos', 'StorageNewName' => 'Sub'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'move', 'StorageLibrary' => 'Drive', 'StorageName' => 'Photos', 'StorageDestinationFolder' => 'Photos/Sub'));
check('a folder is never moved into a folder inside it', field($reply, 'Outcome') === 'into-itself' && is_dir($bobSpace.'/Files/Photos/Sub'), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'copy', 'StorageLibrary' => 'Drive', 'StorageName' => 'Photos', 'StorageDestinationFolder' => '', 'StorageWhenTaken' => 'keep'));
check('a folder is copied beside itself, numbered, with everything in it', field($reply, 'Outcome') === 'copied' && field($reply, 'Name') === 'Photos (2)'
  && (string)@file_get_contents($bobSpace.'/Files/Photos (2)/greeting.txt') === $hello && is_dir($bobSpace.'/Files/Photos (2)/Sub') && namesIn($bobSpace.'/Incoming') === array(), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'copy', 'StorageLibrary' => 'Drive', 'StorageName' => 'Photos', 'StorageDestinationLibrary' => 'Shared', 'StorageDestinationFolder' => ''));
check('nothing is copied into a library its user only reads', field($reply, 'Outcome') === 'read-only' && !is_dir($librariesFolder.'/Shared/Photos'), $page);

$configPath = mustBeInstallFolder($installed.'/Resources/config.php');
$shippedConfig = (string)file_get_contents($configPath);
if (substr_count($shippedConfig, "\n\$UserStorageQuota = 1024;\n") !== 1) testStop('The installed config.php is not as the suite wrote it.');
rewriteInstalled($configPath, str_replace("\n\$UserStorageQuota = 1024;\n", "\n\$UserStorageQuota = 1;\n", $shippedConfig));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Drive'), array(array('big.bin', str_repeat('x', 1100000))));
check('with a quota of 1 MB & no listener, an upload that would pass it is refused & kept nowhere', field($reply, 'Outcome') === 'quota' && !file_exists($bobSpace.'/Files/big.bin')
  && namesIn($bobSpace.'/Incoming') === array(), $page);
rewriteInstalled($configPath, $shippedConfig);
list ($status, $said) = hrcloud3($installed, array('--config'));
check('--config does not call the quota inert where the listener is off, because the Storage Core keeps it', strpos($said, '$UserStorageQuota has no effect') === FALSE
  && strpos($said, '$StorageReserve has no effect') === FALSE, $said);

list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'delete', 'StorageLibrary' => 'Drive', 'StorageName' => 'Photos (2)'));
$bobTrash = namesIn($bobSpace.'/Trash');
check('a folder is deleted into the trash, whole, beside a record of where it was', field($reply, 'Outcome') === 'trashed' && !file_exists($bobSpace.'/Files/Photos (2)')
  && count($bobTrash) === 1 && preg_match('/^[0-9]{14}-[a-f0-9]{16}$/D', (string)reset($bobTrash)) === 1 && namesIn($bobSpace.'/Trash/'.reset($bobTrash)) === array('Item', 'Record.json')
  && is_file($bobSpace.'/Trash/'.reset($bobTrash).'/Item/greeting.txt'), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'trash', 'StorageLibrary' => 'Drive'));
$trashEntry = field(field($reply, 'Entries'), 0);
check('the trash lists it, with the folder it was in & when', field($reply, 'Outcome') === 'trash-listed' && field($trashEntry, 'Name') === 'Photos (2)' && field($trashEntry, 'Folder') === ''
  && field($trashEntry, 'Kind') === 'folder' && abs((int)field($trashEntry, 'Deleted') - time()) < 120 && field($trashEntry, 'Id') === reset($bobTrash), $page);
storageAsk('bob', array('StorageAction' => 'folder', 'StorageLibrary' => 'Drive', 'StorageNewName' => 'Photos (2)'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'restore', 'StorageLibrary' => 'Drive', 'StorageTrashId' => (string)field($trashEntry, 'Id')));
check('it is put back where it was, & beside what took its name since, replacing nothing', field($reply, 'Outcome') === 'restored' && field($reply, 'Name') === 'Photos (2) (2)'
  && is_file($bobSpace.'/Files/Photos (2) (2)/greeting.txt') && is_dir($bobSpace.'/Files/Photos (2)') && namesIn($bobSpace.'/Trash') === array(), $page);
storageAsk('bob', array('StorageAction' => 'delete', 'StorageLibrary' => 'Drive', 'StorageName' => 'hello world (2).txt'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'trash', 'StorageLibrary' => 'Drive'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'purge', 'StorageLibrary' => 'Drive', 'StorageTrashId' => (string)field(field(field($reply, 'Entries'), 0), 'Id')));
check('something in the trash is deleted forever', field($reply, 'Outcome') === 'purged' && namesIn($bobSpace.'/Trash') === array(), $page);
storageAsk('bob', array('StorageAction' => 'delete', 'StorageLibrary' => 'Drive', 'StorageName' => 'Photos (2)'));
storageAsk('bob', array('StorageAction' => 'delete', 'StorageLibrary' => 'Drive', 'StorageName' => 'Photos (2) (2)'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'empty', 'StorageLibrary' => 'Drive'));
check('the trash is emptied', field($reply, 'Outcome') === 'emptied' && field($reply, 'Count') === 2 && namesIn($bobSpace.'/Trash') === array(), $page);

storageAsk('bob', array('StorageAction' => 'delete', 'StorageLibrary' => 'Drive', 'StorageName' => 'Ünïcödé 2.txt'));
$bobTrash = namesIn($bobSpace.'/Trash');
$tamperedEntry = $bobSpace.'/Trash/'.(string)reset($bobTrash);
$tamperedRecord = (string)file_get_contents(mustBeInstallFolder($tamperedEntry.'/Record.json'));
rewriteInstalled($tamperedEntry.'/Record.json', str_replace('"Folder":[]', '"Folder":[".."]', $tamperedRecord));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'trash', 'StorageLibrary' => 'Drive'));
list ($restoreStatus, $restoreHeaders, $restorePage, $restoreComplaint, $restoreReply) = storageAsk('bob', array('StorageAction' => 'restore', 'StorageLibrary' => 'Drive', 'StorageTrashId' => basename($tamperedEntry)));
check('a trash record that names a folder no request could is never read, so a restore is never led out of the space', field($reply, 'Entries') === array()
  && field($restoreReply, 'Outcome') === 'missing' && is_file($tamperedEntry.'/Item'), $page.$restorePage);
rewriteInstalled($tamperedEntry.'/Record.json', $tamperedRecord);

list ($linkStatus, $linkSaid) = runCommand(array('ln', '-s', '/etc', $bobSpace.'/Files/escape'));
list ($fileLinkStatus, $fileLinkSaid) = runCommand(array('ln', '-s', '/etc/passwd', $bobSpace.'/Files/passwd'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive'));
list ($inStatus, $inHeaders, $inPage, $inComplaint, $inReply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive', 'StorageFolder' => 'escape'));
list ($getStatus, $getHeaders, $getPage, $getComplaint, $getReply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'passwd'));
check('a link put in a space is never listed, never entered & never sent', $linkStatus === 0 && $fileLinkStatus === 0 && !in_array('escape', entryNames($reply), TRUE)
  && !in_array('passwd', entryNames($reply), TRUE) && field($inReply, 'Outcome') === 'missing' && field($getReply, 'Outcome') === 'missing' && strpos($getPage, 'root:') === FALSE,
  $page.$inPage.$getPage);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'delete', 'StorageLibrary' => 'Drive', 'StorageName' => 'escape'));
check('& never deleted, because nothing a request names is a link', field($reply, 'Outcome') === 'missing' && is_link($bobSpace.'/Files/escape') && is_file('/etc/passwd'), $page);

list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Shared'));
check('Shared is made the first time it is listed, & bob only reads it', field($reply, 'Outcome') === 'listed' && field($reply, 'Writable') === FALSE
  && webOwns($librariesFolder.'/Shared', 0700) && namesIn($librariesFolder.'/Shared') === array(), $page.implode(' ', namesIn($librariesFolder.'/Shared')));
$readOnlyAnswers = array();
foreach (array(array('StorageAction' => 'folder', 'StorageNewName' => 'Mine'), array('StorageAction' => 'delete', 'StorageName' => 'Anything'), array('StorageAction' => 'trash'),
  array('StorageAction' => 'empty')) as $readOnlyFields) {
  list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge(array('StorageLibrary' => 'Shared'), $readOnlyFields));
  $readOnlyAnswers[] = field($reply, 'Outcome'); }
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Shared'), array(array('mine.txt', 'mine')));
$readOnlyAnswers[] = field($reply, 'Outcome');
check('& every change he asks of it is answered read-only', $readOnlyAnswers === array('read-only', 'read-only', 'read-only', 'read-only', 'read-only')
  && namesIn($librariesFolder.'/Shared') === array(), implode(' ', $readOnlyAnswers));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('alice', array('StorageAction' => 'folder', 'StorageLibrary' => 'Shared', 'StorageNewName' => 'Team'));
list ($upStatus, $upHeaders, $upPage, $upComplaint, $upReply) = storageAsk('alice', array('StorageAction' => 'upload', 'StorageLibrary' => 'Shared', 'StorageFolder' => 'Team'), array(array('plan.txt', 'the plan')));
check('alice, an administrator, writes Shared, & its trash, its upload folder & who added what are kept in .hrcloud3, named for HRCloud3, at its top',
  field($reply, 'Outcome') === 'made' && field($upReply, 'Outcome') === 'uploaded' && namesIn($librariesFolder.'/Shared') === array('.hrcloud3', 'Team')
  && namesIn($librariesFolder.'/Shared/.hrcloud3') === array('Authors', 'Incoming', 'Trash') && count(namesIn($librariesFolder.'/Shared/.hrcloud3/Authors')) === 2, $page.$upPage);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Shared'));
list ($getStatus, $getHeaders, $getPage, $getComplaint, $getReply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Shared', 'StorageFolder' => 'Team', 'StorageName' => 'plan.txt'));
list ($keptStatus, $keptHeaders, $keptPage, $keptComplaint, $keptReply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Shared', 'StorageFolder' => '.hrcloud3'));
check('bob reads what alice wrote there, & never sees or enters .hrcloud3', entryNames($reply) === array('Team') && $getPage === 'the plan' && field($keptReply, 'Outcome') === 'missing',
  $page.$getPage.$keptPage);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('alice', array('StorageAction' => 'folder', 'StorageLibrary' => 'Shared', 'StorageNewName' => '.hrcloud3'));
check('nobody may name anything .hrcloud3 at the top of a shared library', field($reply, 'Outcome') === 'name-invalid', $page);
if (substr_count($shippedConfig, "'Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'admins', 'Encryption' => 'none')") !== 1) testStop('The installed config.php does not list Shared as HRCloud3 ships it.');
rewriteInstalled($configPath, str_replace("'Writers' => 'admins', 'Encryption' => 'none')", "'Writers' => 'everyone', 'Encryption' => 'none')", $shippedConfig));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'delete', 'StorageLibrary' => 'Shared', 'StorageFolder' => 'Team', 'StorageName' => 'plan.txt'));
list ($ownStatus, $ownHeaders, $ownPage, $ownComplaint, $ownReply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Shared', 'StorageFolder' => 'Team'), array(array('bobs.txt', 'by bob')));
storageAsk('bob', array('StorageAction' => 'delete', 'StorageLibrary' => 'Shared', 'StorageFolder' => 'Team', 'StorageName' => 'bobs.txt'));
list ($trashStatus, $trashHeaders, $trashPage, $trashComplaint, $trashReply) = storageAsk('bob', array('StorageAction' => 'trash', 'StorageLibrary' => 'Shared'));
$sharedEntries = array();
foreach ((array)field($trashReply, 'Entries') as $sharedEntry) $sharedEntries[(string)field($sharedEntry, 'Name')] = array((string)field($sharedEntry, 'Id'), field($sharedEntry, 'Purgeable'));
list ($purgeStatus, $purgeHeaders, $purgePage, $purgeComplaint, $purgeReply) = storageAsk('bob', array('StorageAction' => 'purge', 'StorageLibrary' => 'Shared', 'StorageTrashId' => (string)field(field($sharedEntries, 'plan.txt'), 0)));
list ($emptyStatus, $emptyHeaders, $emptyPage, $emptyComplaint, $emptyReply) = storageAsk('bob', array('StorageAction' => 'empty', 'StorageLibrary' => 'Shared'));
check('where everyone writes Shared, bob deletes there, & may delete forever only what he added, never what alice added, & never empties its trash', field($reply, 'Outcome') === 'trashed'
  && field($ownReply, 'Outcome') === 'uploaded' && field($trashReply, 'Purgeable') === FALSE && field(field($sharedEntries, 'plan.txt'), 1) === FALSE && field(field($sharedEntries, 'bobs.txt'), 1) === TRUE
  && field($purgeReply, 'Outcome') === 'not-allowed' && field($emptyReply, 'Outcome') === 'not-allowed' && count(namesIn($librariesFolder.'/Shared/.hrcloud3/Trash')) === 2,
  $page.$ownPage.$trashPage.$purgePage.$emptyPage);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'purge', 'StorageLibrary' => 'Shared', 'StorageTrashId' => (string)field(field($sharedEntries, 'bobs.txt'), 0)));
check('& he deletes forever what he added', field($reply, 'Outcome') === 'purged' && count(namesIn($librariesFolder.'/Shared/.hrcloud3/Trash')) === 1, $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('alice', array('StorageAction' => 'purge', 'StorageLibrary' => 'Shared', 'StorageTrashId' => (string)field(field($sharedEntries, 'plan.txt'), 0)));
check('& alice, an administrator, deletes anything forever, & each record of who added what goes with it', field($reply, 'Outcome') === 'purged'
  && namesIn($librariesFolder.'/Shared/.hrcloud3/Trash') === array() && count(namesIn($librariesFolder.'/Shared/.hrcloud3/Authors')) === 1, $page);
rewriteInstalled($configPath, $shippedConfig);

storageAsk('bob', array('StorageAction' => 'delete', 'StorageLibrary' => 'Drive', 'StorageName' => 'Ünïcödé 10.txt'));
$bobTrash = namesIn($bobSpace.'/Trash');
$oldEntry = $bobSpace.'/Trash/'.$bobTrash[0];
$oldRecord = (string)file_get_contents(mustBeInstallFolder($oldEntry.'/Record.json'));
rewriteInstalled($oldEntry.'/Record.json', preg_replace('/"Deleted":[0-9]+/', '"Deleted":'.(time() - 31 * 86400), $oldRecord));
$leftover = mustBeInstallFolder($bobSpace.'/Incoming/20000101000000-0000000000000000');
rewriteInstalled($leftover, 'an upload that never finished');
touch($leftover, time() - 2 * 86400);
touch(mustBeInstallFolder($librariesFolder.'/swept'), time() - 3600);
list ($status, $headers, $page, $complaint) = webRequest('GET', '', array());
check('a request sweeps the libraries once ten minutes have passed, taking what the trash kept past its lifetime & an upload that never finished', !file_exists($oldEntry)
  && file_exists($bobSpace.'/Trash/'.$bobTrash[1]) && !file_exists($leftover) && webLogSays(array('Swept 2 entry or entries from the trash & the unfinished uploads of every library.')),
  implode(' ', namesIn($bobSpace.'/Trash')).' '.webLogLinesWith('Swept'));
// A threshold of 0 keeps every session, from the Engine's v5.0.0, so -c now is what sweeps them all, from v1.0.1.
list ($status, $said) = hrcloud3($installed, array('-c', 'now'));
check('the session sweep never reaches a library, even where -c now sweeps every session', $status === 0
  && strpos($said, "  Data location        OK, removed expired sessions\n") !== FALSE && is_file($bobSpace.'/Files/Photos/greeting.txt')
  && is_file($bobSpace.'/Files/hello world.txt') === FALSE && is_dir($librariesFolder.'/Shared/Team') && count(namesIn($bobSpace.'/Trash')) === 1
  && !phpComplained($said), $said.' '.implode(' ', namesBeneath($bobSpace)));

if (substr_count($shippedConfig, "\$Libraries = array(\n  'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none'),\n") !== 1) testStop('The installed config.php does not list Drive as HRCloud3 ships it.');
rewriteInstalled($configPath, str_replace("\$Libraries = array(\n  'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none'),\n", "\$Libraries = array(\n  'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none'),\n"
  ."  'System' => array('Kind' => 'shared', 'Location' => '/etc/hrcloud3'),\n  'Inside' => array('Kind' => 'shared', 'Location' => '/DATA/HRCloud3/Libraries/Drive'),\n"
  ."  'Bad Name' => array('Kind' => 'personal', 'Location' => ''),\n", $shippedConfig));
list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v names each library that cannot be used & why, & counts each as failed', strpos($said, "  System                      FAILED, its location /etc/hrcloud3 is in /etc, where the operating system keeps its own files\n") !== FALSE
  && strpos($said, "  Inside                      FAILED, its location /DATA/HRCloud3/Libraries/Drive is inside the data location or holds it. Leave its Location empty to keep it in the data location\n") !== FALSE
  && strpos($said, "  Bad Name                    FAILED, its name is not 1 to 32 letters, digits, dashes & underscores beginning with a letter or a digit\n") !== FALSE
  && strpos($said, ($failedBefore + 3).' check(s) failed.') !== FALSE && !phpComplained($said), $said);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'libraries'));
check('& a page is offered only the libraries that can be used, & the log says why the others were left out', strpos($page, '"Name":"System"') === FALSE && strpos($page, '"Name":"Inside"') === FALSE
  && field(field(field($reply, 'Libraries'), 0), 'Name') === 'Drive' && webLogSays(array('The library System could not be used, because its location /etc/hrcloud3 is in /etc, where the operating system keeps its own files.')), $page);
rewriteInstalled($configPath, $shippedConfig);

$storageStart = strpos($shippedConfig, "\n// / ------------------------------\n// / ---Storage Information---\n");
$storageEnd = strpos($shippedConfig, "\n\$TrashLifetime = 30;\n// / ------------------------------\n");
if ($storageStart === FALSE or $storageEnd === FALSE or $storageEnd < $storageStart) testStop('The installed config.php has no Storage Information as HRCloud3 ships it.');
$olderConfig = str_replace("\$ConfigVersion = 'v".$configVersion."';", "\$ConfigVersion = 'v0.9.9';",
  substr($shippedConfig, 0, $storageStart).substr($shippedConfig, $storageEnd + strlen("\n\$TrashLifetime = 30;\n// / ------------------------------")));
rewriteInstalled($configPath, $olderConfig);
list ($status, $said) = hrcloud3($installed, array('-v'));
check('a config.php from v0.9.9 is refused, because it lacks the libraries & the trash lifetime', $status !== 0 && strpos($said, 'missing 2 required setting(s)') !== FALSE, $said);
list ($status, $said) = hrcloud3($installed, array('--config', '--repair', '-y'));
$repairedConfig = (string)file_get_contents($configPath);
check('& --config --repair adds both, at their defaults, under a Storage Information header it adds, & raises its version', $status === 0 && strpos($repairedConfig, "\$TrashLifetime = 30;") !== FALSE
  && strpos($repairedConfig, "'Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'admins', 'Encryption' => 'none')") !== FALSE && substr_count($repairedConfig, "// / ---Storage Information---") === 1
  && strpos($repairedConfig, "\$ConfigVersion = 'v".$configVersion."';") !== FALSE && !phpComplained($said), $said.$repairedConfig);
list ($status, $said) = hrcloud3($installed, array('-v'));
check('& the repaired file runs, & offers the same libraries', $status === 0 && strpos($said, "  Drive                       OK, personal") !== FALSE && strpos($said, "  Shared                      OK, shared") !== FALSE, $said);
rewriteInstalled($configPath, $shippedConfig);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('alice', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive'));
check('alice has a space of her own in Drive, which bob never reaches', field($reply, 'Outcome') === 'listed' && field($reply, 'Entries') === array() && count(namesIn($librariesFolder.'/Drive')) === 2,
  $page.implode(' ', namesIn($librariesFolder.'/Drive')));
check('no request to a library made PHP complain', $storageComplaints === array(), implode("\n", $storageComplaints));


// From v1.1.0 a library above none seals every name a user gives a file or a folder, each under the IV the folder it is in keeps in a
// file no user can name, so a path a user sees is found on the disk by opening each name in it with the keys that may have sealed it.
// The tree's own Encryption Core opens them, lifted here, with each key this suite has opened itself, which knowNameKey() keeps.
$EnableMemoryProtection = TRUE;
liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'redeclare'), array());
liftFunctions($tree.'/Resources/Engine/Cores/encryptionCore.php', array('encryptionFormat', 'encryptionIsAvailable', 'shredEncryptionBytes', 'nameFormat', 'nameSealingIsAvailable', 'encodeNameText', 'decodeNameText', 'nameKeyTag',
  'makeNameKey', 'sealedNameTag', 'openSealedName'), array());
$NameKeys = array();

// Keeps the keys that open the names a key sealed, by the key's identifier.
function knowNameKey($sealKey, $keyId) {
  list ($nameKeyMade, $nameKey) = (is_string($sealKey) && strlen($sealKey) === 32) ? makeNameKey($sealKey, (string)$keyId) : array(FALSE, array());
  if ($nameKeyMade) $GLOBALS['NameKeys'][(string)$keyId] = $nameKey;
  return $nameKeyMade; }

// Reads the IV a folder keeps its names sealed under, as 16 bytes, or an empty string where it keeps none.
function folderIvOf($folderPath) {
  clearstatcache();
  return (preg_match('/\AIV ([a-f0-9]{32})\n\z/', (string)@file_get_contents($folderPath.'/ .hrcloud3-iv'), $ivMatch) === 1) ? hex2bin($ivMatch[1]) : ''; }

// Gives the name a user sees for a name on the disk, opened with every key this suite knows, or the name as it is where none opens it.
function shownNameOf($folderIv, $diskName) {
  $openedName = '';
  if ($folderIv !== '' && sealedNameTag($diskName) !== '') list ($nameWasOpened, $openedName) = openSealedName($GLOBALS['NameKeys'], $folderIv, $diskName);
  return (isset($nameWasOpened) && $nameWasOpened === TRUE) ? (string)$openedName : $diskName; }

// Finds what a path a user sees is on the disk, beneath a space's Files, by each name in it, & hands it back, or the path as it was
// beneath the first name that is not found, so a check that it is not there still reads as it did.
function onDisk($plainPath) {
  $filesAt = strpos($plainPath, '/Files/');
  if ($filesAt === FALSE) return $plainPath;
  $diskPath = substr($plainPath, 0, $filesAt + 6);
  foreach (explode('/', substr($plainPath, $filesAt + 7)) as $plainName) {
    if ($plainName === '') continue;
    $foundName = '';
    clearstatcache();
    if (file_exists($diskPath.'/'.$plainName) or is_link($diskPath.'/'.$plainName)) $foundName = $plainName;
    else foreach (namesIn($diskPath) as $diskName) if ($foundName === '' && shownNameOf(folderIvOf($diskPath), $diskName) === $plainName) $foundName = $diskName;
    $diskPath .= '/'.($foundName !== '' ? $foundName : $plainName); }
  return $diskPath; }

// Gives every name beneath a folder as a user sees it, by its path beneath the folder, & never the file each folder keeps its IV in.
function shownNamesBeneath($folderPath) {
  $shownNames = array();
  $folderIv = folderIvOf($folderPath);
  foreach (namesIn($folderPath) as $diskName) {
    if ($diskName === ' .hrcloud3-iv') continue;
    $shownNames[] = shownNameOf($folderIv, $diskName);
    if (is_dir($folderPath.'/'.$diskName) && !is_link($folderPath.'/'.$diskName)) foreach (shownNamesBeneath($folderPath.'/'.$diskName) as $innerName) $shownNames[] = shownNameOf($folderIv, $diskName).'/'.$innerName; }
  sort($shownNames, SORT_STRING);
  return $shownNames; }

// Part 10. A library kept encrypted at the install level, from v1.0.2. Vault is added to config.php in the copy in memory, & taken out again
// once the accounts are removed. Every file a page stores there is encrypted before it reaches the disk & decrypted as it is sent.
$vaultFolder = $librariesFolder.'/Vault';
$bobVault = $vaultFolder.'/'.$bobFolder;
if (preg_match('/^Key ([a-f0-9]{64})$/m', $dataKeyText, $dataKeyMatch) !== 1 or !knowNameKey(hex2bin($dataKeyMatch[1]), $dataKeyId)) testStop('The data key could not be read, so the names it seals cannot be opened here.');
$shippedLibraries = "\$Libraries = array(\n  'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none'),\n";
if (substr_count($shippedConfig, $shippedLibraries) !== 1) testStop('The installed config.php does not list Drive as HRCloud3 ships it.');
$vaultConfig = str_replace($shippedLibraries, $shippedLibraries."  'Vault' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install'),\n", $shippedConfig);
rewriteInstalled($configPath, $vaultConfig);
list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v says Vault is encrypted & made on first use, on the disk its data key is on, & that the key is there, by its identifier',
  strpos($said, '  '.str_pad('Vault', 28).'OK, personal, encrypted, its names sealed, made on first use at /DATA/HRCloud3/Libraries/Vault, on the disk its data key is on'."\n") !== FALSE
  && strpos($said, '  '.str_pad('Data key', 28).'OK, key '.$dataKeyId.', root:www-data 0640. Back it up with the libraries'."\n") !== FALSE
  && $failedIn($said) === $failedBefore && !phpComplained($said), $said);
$bigFile = random_bytes(200000);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Vault', 'StorageWhenTaken' => 'keep'),
  array(array('big.bin', $bigFile), array('hello.txt', $hello), array('empty.txt', '')));
$storedBig = (string)@file_get_contents(onDisk($bobVault.'/Files/big.bin'));
check('files uploaded to Vault are kept encrypted, each the size the format says, & nothing of what was uploaded is on the disk, its names neither', field($reply, 'Outcome') === 'uploaded'
  && strlen($storedBig) === 200192 && substr($storedBig, 0, 8) === 'HRPCRYPT' && strpos($storedBig, substr($bigFile, 5000, 32)) === FALSE
  && strpos((string)@file_get_contents(onDisk($bobVault.'/Files/hello.txt')), 'Hello') === FALSE && filesize(onDisk($bobVault.'/Files/hello.txt')) === 128 + strlen($hello) + 16
  && filesize(onDisk($bobVault.'/Files/empty.txt')) === 144 && webOwns(onDisk($bobVault.'/Files/big.bin'), 0600) && namesIn($bobVault.'/Incoming') === array()
  && onDisk($bobVault.'/Files/big.bin') !== $bobVault.'/Files/big.bin' && count(preg_grep('/big|hello|empty/', unsealedNamesBeneath($bobVault))) === 0
  && shownNamesBeneath($bobVault.'/Files') === array('big.bin', 'empty.txt', 'hello.txt'), $page.implode(' ', namesBeneath($bobVault)));
check('Vault records the key its files need, in .hrcloud3 at its top, beside the space of each account', (string)@file_get_contents($vaultFolder.'/.hrcloud3/Encryption') === 'KeyId '.$dataKeyId."\n"
  && webOwns($vaultFolder.'/.hrcloud3/Encryption', 0600) && webOwns($vaultFolder.'/.hrcloud3', 0700) && namesIn($vaultFolder) === array('.hrcloud3', $bobFolder), implode(' ', namesIn($vaultFolder)));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Vault'));
$vaultSizes = array();
foreach ((array)field($reply, 'Entries') as $vaultEntry) $vaultSizes[(string)field($vaultEntry, 'Name')] = field($vaultEntry, 'Size');
check('a listing gives each the size that was uploaded', $vaultSizes === array('big.bin' => 200000, 'empty.txt' => 0, 'hello.txt' => strlen($hello)), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'big.bin'));
check('a download is decrypted as it is sent, whole, with the length that was uploaded', $status === 200 && $page === $bigFile && strpos($headers, 'Content-Length: 200000') !== FALSE
  && strpos($headers, 'Accept-Ranges: bytes') !== FALSE && stripos($headers, 'Content-Type: application/octet-stream') !== FALSE && $complaint === '', $headers);
$rangeAnswers = array();
foreach (array(array('bytes=65530-65545', 65530, 16), array('bytes=0-0', 0, 1), array('bytes=-7', 199993, 7), array('bytes=199990-', 199990, 10), array('bytes=131070-196610', 131070, 65541)) as $rangeCase) {
  list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'big.bin'), array(), array('HTTP_RANGE='.$rangeCase[0]));
  if ($status !== 206 or $page !== substr($bigFile, $rangeCase[1], $rangeCase[2]) or strpos($headers, 'Content-Range: bytes '.$rangeCase[1].'-'.($rangeCase[1] + $rangeCase[2] - 1).'/200000') === FALSE
    or strpos($headers, 'Content-Length: '.$rangeCase[2]) === FALSE) $rangeAnswers[] = $rangeCase[0].' '.$status.' '.strlen($page); }
check('a range is a range of what was uploaded, within a chunk, across the end of one & of the last, & is sent with status 206', $rangeAnswers === array(), implode(', ', $rangeAnswers));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'big.bin'), array(), array('HTTP_RANGE=bytes=200000-'));
check('a range past the end of what was uploaded is answered 416, & sends nothing', $status === 416 && $page === '' && strpos($headers, 'Content-Range: bytes */200000') !== FALSE, $headers.$page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'empty.txt'));
list ($helloStatus, $helloHeaders, $helloPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'hello.txt'),
  array(), array('HTTP_ACCEPT_ENCODING=gzip', 'HTTP_RANGE=bytes=7-'), array('zlib.output_compression=On'));
check('an empty file is sent empty, & where PHP compresses its output, a range of an encrypted file is the part it names', $status === 200 && $page === ''
  && strpos($headers, 'Content-Length: 0') !== FALSE && $helloStatus === 206 && $helloPage === substr($hello, 7) && stripos($helloHeaders, 'Content-Encoding') === FALSE, $headers.$helloHeaders);

list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'copy', 'StorageLibrary' => 'Vault', 'StorageName' => 'big.bin', 'StorageDestinationLibrary' => 'Drive',
  'StorageDestinationFolder' => '', 'StorageWhenTaken' => 'keep'));
check('a file copied out of Vault into Drive is decrypted on the way', field($reply, 'Outcome') === 'copied' && (string)@file_get_contents($bobSpace.'/Files/big.bin') === $bigFile, $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'copy', 'StorageLibrary' => 'Drive', 'StorageName' => 'Photos', 'StorageDestinationLibrary' => 'Vault',
  'StorageDestinationFolder' => '', 'StorageWhenTaken' => 'keep'));
list ($getStatus, $getHeaders, $getPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageFolder' => 'Photos', 'StorageName' => 'greeting.txt'));
check('& a folder copied into Vault is encrypted file by file, & sent decrypted', field($reply, 'Outcome') === 'copied'
  && substr((string)@file_get_contents(onDisk($bobVault.'/Files/Photos/greeting.txt')), 0, 8) === 'HRPCRYPT' && $getPage === $hello && count(preg_grep('/Photos|greeting/', unsealedNamesBeneath($bobVault))) === 0,
  $page.$getPage);

$storedBigPath = mustBeInstallFolder(onDisk($bobVault.'/Files/big.bin'));
rewriteInstalled($storedBigPath, substr_replace($storedBig, chr(ord($storedBig[128 + 65552 + 50]) ^ 1), 128 + 65552 + 50, 1));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'big.bin'));
check('a file damaged in its second chunk is sent no further than its first, & the log says so', $status === 200 && $page === substr($bigFile, 0, 65536)
  && webLogSays(array('is damaged part of the way through, so only what came before the damage was sent.')), strlen($page).' '.webLogLinesWith('damaged'));
list ($firstStatus, $firstHeaders, $firstPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'big.bin'), array(), array('HTTP_RANGE=bytes=10-20'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'big.bin'), array(), array('HTTP_RANGE=bytes=70000-70010'));
check('a range in the chunk before the damage is sent, & one that begins in it is answered unavailable before anything is sent', $firstStatus === 206 && $firstPage === substr($bigFile, 10, 11)
  && field($reply, 'Outcome') === 'unavailable' && webLogSays(array('/Files/'.basename($storedBigPath).' is damaged, so it could not be read.')), $firstPage.' '.$page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'copy', 'StorageLibrary' => 'Vault', 'StorageName' => 'big.bin', 'StorageDestinationLibrary' => 'Drive',
  'StorageDestinationFolder' => '', 'StorageWhenTaken' => 'keep'));
check('& it is never copied', field($reply, 'Outcome') === 'unavailable' && !file_exists($bobSpace.'/Files/big (2).bin') && namesIn($bobSpace.'/Incoming') === array(), $page);
rewriteInstalled($storedBigPath, $storedBig);

$beforeVault = mustBeInstallFolder($bobVault.'/Files/before.txt');
rewriteInstalled($beforeVault, 'kept here before Vault was encrypted');
chown($beforeVault, 'www-data');
chmod($beforeVault, 0600);
touch($beforeVault, 1500000000);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'before.txt'));
check('a file Vault held before it was at the install level is sent as it is', $status === 200 && $page === 'kept here before Vault was encrypted', $headers.$page);
list ($status, $said) = hrcloud3($installed, array('--storage', '--encrypt'));
check('--storage --encrypt asks first, & encrypts nothing where nobody answers', $status === 1 && strpos($said, 'Type YES to continue.') !== FALSE && strpos($said, 'Cancelled.') !== FALSE
  && (string)file_get_contents($beforeVault) === 'kept here before Vault was encrypted' && !phpComplained($said), $said);
list ($status, $said) = hrcloud3($installed, array('--storage', '--encrypt', '-y'));
clearstatcache();
check('with -y, root hands it to the web server account, which encrypts the file, keeps when it was last changed, & says so', $status === 0
  && strpos($said, 'Encrypting with the data key '.$dataKeyId."\n") !== FALSE && preg_match('/^  Vault {23}1 file\(s\) encrypted, [1-9][0-9]* already were, 1 name\(s\) sealed, 0 failed$/m', $said) === 1
  && substr((string)file_get_contents(onDisk($beforeVault)), 0, 8) === 'HRPCRYPT' && filemtime(onDisk($beforeVault)) === 1500000000 && webOwns(onDisk($beforeVault), 0600)
  && namesIn($bobVault.'/Incoming') === array() && !file_exists($beforeVault) && onDisk($beforeVault) !== $beforeVault && !phpComplained($said), $said);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'before.txt'));
check('& it is sent as it was stored', $status === 200 && $page === 'kept here before Vault was encrypted', $headers.$page);
$lockStatus = @lstat($librariesFolder.'/encrypting.lock');
check('the lock it held is a file of the web server account\'s in Libraries, whose name no library can have', is_array($lockStatus) && ($lockStatus['mode'] & 0170000) === 0100000
  && $lockStatus['uid'] === $webAccount['uid'] && ($lockStatus['mode'] & 0022) === 0, implode(' ', namesIn($librariesFolder)));
list ($status, $said) = hrcloud3($installed, array('--storage', '--keys'));
list ($driveStatus, $driveSaid) = hrcloud3($installed, array('--storage', '--encrypt', 'Drive', '-y'));
check('--storage --keys prints the key Vault records, & encrypting Drive is refused, because it is at neither the install nor the user level', $status === 0
  && strpos($said, 'KeyId '.$dataKeyId." Vault\n") !== FALSE && strpos($said, "Records read\n") !== FALSE && $driveStatus === 1
  && strpos($driveSaid, 'The library Drive is at neither the install nor the user level, & its users may raise it to neither, so nothing in it is encrypted.') !== FALSE, $said.$driveSaid);

$keyAside = mustBeInstallFolder('/DATA/HRCloud3/data-key-aside');
if (!rename($dataKeyPath, $keyAside)) testStop('The data key could not be set aside.');
list ($status, $said) = hrcloud3($installed, array('-fp'));
check('-fp makes no new key where a library records one that is not there, & names the library & the key, with error 53002, & from v1.0.4 exits 1, & says the repair is not finished',
  strpos($said, '  Data key NOT made. The library Vault needs the key '.$dataKeyId.'. Restore it from the backup that holds it.'."\n") !== FALSE && !file_exists($dataKeyPath) && $status === 1
  && preg_match('/\nCorrected [0-9]+ path\(s\), & the repair is not finished\. See the lines above\.\n/', $said) === 1
  && engineLogSays(array('HRCloud3-53002, ', 'No data key was made, because the library Vault records that its files need the data key '.$dataKeyId)) && !phpComplained($said), $said);
list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v says the key is missing & a library needs it, & counts it as failed', strpos($said, '  '.str_pad('Data key', 28)
  .'FAILED, missing, & a library needs it. Run -fp as root, which makes it or names the backup to restore'."\n") !== FALSE
  && $failedIn($said) === $failedBefore + 1, $said);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'hello.txt'));
list ($upStatus, $upHeaders, $upPage, $upComplaint, $upReply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Vault'), array(array('while-missing.txt', 'no key')));
check('without it nothing in Vault is sent & nothing is kept, & the log says why, with error 53001', field($reply, 'Outcome') === 'unavailable' && field($upReply, 'Outcome') === 'unavailable'
  && !file_exists(onDisk($bobVault.'/Files/while-missing.txt')) && webLogSays(array('HRCloud3-53001, ', 'The data key is missing, so no encrypted file can be written or read.')), $page.$upPage);
if (!rename($keyAside, $dataKeyPath)) testStop('The data key could not be put back.');
list ($status, $said) = hrcloud3($installed, array('-fp'));
list ($getStatus, $getHeaders, $getPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageName' => 'hello.txt'));
check('put back, the key is kept as it was, & Vault is read again, & -fp exits 0', strpos($said, '  Data key in /DATA/HRCloud3/Secrets, key '.$dataKeyId.'. Group www-data may read it.'."\n") !== FALSE
  && (string)file_get_contents($dataKeyPath) === $dataKeyText && $getPage === $hello && $status === 0 && preg_match('/\nCorrected [0-9]+ path\(s\)\.\n/', $said) === 1, $said.$getPage);
check('no request to an encrypted library made PHP complain', $storageComplaints === array(), implode("\n", $storageComplaints));


// Part 11. A personal library at the user level, from v1.0.3. Mine is added to config.php beside Vault, in the copy in memory, & taken
// out with it. Each file a page stores there is sealed with its user's own key, which only their sign in keeps, & what Mine held before
// is sealed by root with the data key & then by the user's page with their key. A password changed, a recovery key made, a password
// reset by an administrator & a recovery key used are each seen through the loader as a page sees them, & every key is opened again
// here with sodium alone, as ABOUT_ENCRYPTION.txt describes it.
$mineFolder = $librariesFolder.'/Mine';
$bobMine = $mineFolder.'/'.$bobFolder;
$keysFolder = '/DATA/HRCloud3/Accounts/Keys';
$mineConfig = str_replace($shippedLibraries, $shippedLibraries."  'Vault' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install'),\n"
  ."  'Mine' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user'),\n", $shippedConfig);
rewriteInstalled($configPath, $mineConfig);

// Reads a record of an account's keys as it is on the disk, the JSON on its second line, or NULL.
function keysIn($recordPath) {
  clearstatcache();
  $keyText = @file_get_contents($recordPath);
  if (!is_string($keyText) or strpos($keyText, "\n") === FALSE) return NULL;
  $keyRecord = json_decode(substr($keyText, strpos($keyText, "\n") + 1), TRUE);
  return is_array($keyRecord) ? $keyRecord : NULL; }

// Opens a wrapped key with sodium alone, as ABOUT_ENCRYPTION.txt describes a wrap: a nonce of 24 bytes & the key sealed with
// XChaCha20-Poly1305 under Argon2id of the password & the salt, at the cost the record names, with the key's identifier bound to the seal.
function openWrapped($wrapText, $keyId, $password, $keySalt, $keyCost) {
  if (!is_string($wrapText) or strlen($wrapText) !== 144 or !is_string($keySalt) or strlen($keySalt) !== 32 or substr_count((string)$keyCost, ':') !== 1) return NULL;
  list ($costOps, $costMemory) = explode(':', (string)$keyCost);
  $wrapKey = sodium_crypto_pwhash(32, $password, hex2bin($keySalt), (int)$costOps, (int)$costMemory, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
  $opened = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr(hex2bin($wrapText), 24), 'HRProprietary user key 1|'.$keyId, substr(hex2bin($wrapText), 0, 24), $wrapKey);
  return is_string($opened) ? $opened : NULL; }

// Names a key as ABOUT_ENCRYPTION.txt says a key is named, by BLAKE2b of a fixed text keyed by the key.
function keyIdOf($someKey) {
  return bin2hex(substr(sodium_crypto_generichash('HRProprietary data key identifier 1', $someKey, 16), 0, 8)); }

// Names the key a stored file's header says sealed it, as ABOUT_ENCRYPTION.txt places it, or an empty string where it is not encrypted.
function sealedWith($filePath) {
  clearstatcache();
  $headerStart = (string)@file_get_contents($filePath, FALSE, NULL, 0, 32);
  return (strlen($headerStart) === 32 && substr($headerStart, 0, 8) === 'HRPCRYPT') ? bin2hex(substr($headerStart, 24, 8)) : ''; }

// Gives each entry a listing names whether it is locked, by its name, in the order of their names.
function lockedIn($reply) {
  $lockedByName = array();
  foreach ((array)field($reply, 'Entries') as $listedEntry) $lockedByName[(string)field($listedEntry, 'Name')] = field($listedEntry, 'Locked');
  ksort($lockedByName, SORT_STRING);
  return $lockedByName; }

list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v says Mine is encrypted with each user\'s key & made on first use', strpos($said, '  '.str_pad('Mine', 28)
  .'OK, personal, encrypted with each user\'s key, its names sealed, made on first use at /DATA/HRCloud3/Libraries/Mine'."\n") !== FALSE && $failedIn($said) === $failedBefore && !phpComplained($said), $said);
check('every signed in request found the folder accounts keep their keys in, & no account has a key yet', webOwns($keysFolder, 0700) && namesIn($keysFolder) === array(), implode(' ', namesIn($keysFolder)));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Mine'), array(array('early.txt', 'written before a key')));
check('a sign in made before Mine was at the user level keeps no key, so a write to Mine is answered sign-in-again, & nothing is kept', field($reply, 'Outcome') === 'sign-in-again'
  && !file_exists($bobMine.'/Files/early.txt') && namesIn($keysFolder) === array(), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'libraries'));
check('the libraries say each one\'s level', strpos($page, '{"Name":"Mine","Kind":"personal","Writable":true,"Purgeable":true,"Level":"user","Levels":[],"Compression":"off","Compresses":false,"CompressChosen":false}') !== FALSE
  && strpos($page, '{"Name":"Vault","Kind":"personal","Writable":true,"Purgeable":true,"Level":"install","Levels":[],"Compression":"off","Compresses":false,"CompressChosen":false}') !== FALSE, $page);

signInFor('bob', $bobPassword);
$keyNames = namesIn($keysFolder);
$bobKeysPath = $keysFolder.'/'.(string)reset($keyNames);
$bobKeys = keysIn($bobKeysPath);
$bobKeyId = (string)($bobKeys['Keys'][0]['Id'] ?? '');
$bobUserKey = openWrapped($bobKeys['Keys'][0]['Wrap'] ?? '', $bobKeyId, $bobPassword, $bobKeys['KeySalt'] ?? '', $bobKeys['KeyCost'] ?? '');
knowNameKey($bobUserKey, $bobKeyId);
check('signing in again gives bob a key of his own, in a record of its own in Keys, the web server account\'s & 0600, whose name says nothing of him',
  count($keyNames) === 1 && preg_match('/^[0-9a-f]{64}\.php$/', (string)reset($keyNames)) === 1 && webOwns($bobKeysPath, 0600) && count($bobKeys['Keys'] ?? array()) === 1
  && preg_match('/^[0-9a-f]{16}$/', $bobKeyId) === 1 && ($bobKeys['Recovery'] ?? 'x') === '', implode(' ', $keyNames).json_encode($bobKeys));
check('& its wrap opens with sodium alone under his password, at libsodium\'s interactive cost, to the key its identifier names', is_string($bobUserKey) && strlen($bobUserKey) === 32
  && keyIdOf($bobUserKey) === $bobKeyId && $bobKeyId !== $dataKeyId && ($bobKeys['KeyCost'] ?? '') === SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE.':'.SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE,
  json_encode($bobKeys));
$mineBig = random_bytes(150000);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Mine'), array(array('mine.txt', $hello), array('mine-big.bin', $mineBig)));
check('what bob uploads to Mine is sealed with his key, which each header names, & nothing of what he uploaded is on the disk', field($reply, 'Outcome') === 'uploaded'
  && sealedWith(onDisk($bobMine.'/Files/mine.txt')) === $bobKeyId && sealedWith(onDisk($bobMine.'/Files/mine-big.bin')) === $bobKeyId
  && strpos((string)@file_get_contents(onDisk($bobMine.'/Files/mine-big.bin')), substr($mineBig, 3000, 32)) === FALSE && strpos((string)@file_get_contents(onDisk($bobMine.'/Files/mine.txt')), 'Hello') === FALSE
  && webOwns(onDisk($bobMine.'/Files/mine.txt'), 0600) && namesIn($bobMine.'/Incoming') === array() && count(preg_grep('/mine/', unsealedNamesBeneath($bobMine.'/Files'))) === 0
  && sealedNameTag(basename(onDisk($bobMine.'/Files/mine.txt'))) === nameKeyTag($bobKeyId), $page);
check('his space records the key its files need, in Encryption beside Files, & Mine records no data key, because none was used',
  (string)@file_get_contents($bobMine.'/Encryption') === 'KeyId '.$bobKeyId."\n" && webOwns($bobMine.'/Encryption', 0600) && !file_exists($mineFolder.'/.hrcloud3/Encryption'),
  (string)@file_get_contents($bobMine.'/Encryption').implode(' ', namesIn($bobMine)));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Mine', 'StorageName' => 'mine-big.bin'), array(), array('HTTP_RANGE=bytes=65530-65545'));
list ($wholeStatus, $wholeHeaders, $wholePage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Mine', 'StorageName' => 'mine.txt'));
check('a download is opened with the key his sign in keeps, whole & by range', $status === 206 && $page === substr($mineBig, 65530, 16) && $wholeStatus === 200 && $wholePage === $hello,
  $headers.$wholeHeaders.$wholePage);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Mine'));
check('a listing of Mine says it is at the user level, that nothing is locked, & that it has not been walked yet', field($reply, 'Level') === 'user' && field($reply, 'Convert') === TRUE
  && lockedIn($reply) === array('mine-big.bin' => FALSE, 'mine.txt' => FALSE), $page);

$oldPlain = mustBeInstallFolder($bobMine.'/Files/old-plain.txt');
rewriteInstalled($oldPlain, 'kept in Mine before it was at the user level');
chown($oldPlain, 'www-data');
chmod($oldPlain, 0600);
touch($oldPlain, 1500000000);
$oldFolder = mustBeInstallFolder($bobMine.'/Files/Old');
if (!mkdir($oldFolder, 0700) or !chown($oldFolder, 'www-data')) testStop($oldFolder.' could not be made.');
$oldInner = mustBeInstallFolder($oldFolder.'/inner.txt');
rewriteInstalled($oldInner, 'kept in a folder of Mine before');
chown($oldInner, 'www-data');
chmod($oldInner, 0600);
$storedMineText = (string)file_get_contents(onDisk($bobMine.'/Files/mine.txt'));
list ($status, $said) = hrcloud3($installed, array('--storage', '--encrypt', 'Mine', '-y'));
clearstatcache();
check('--storage --encrypt brings what Mine held before up to the data key, keeps when each was changed, & keeps what bob\'s key sealed as it was', $status === 0
  && preg_match('/^  Mine {24}2 file\(s\) encrypted, 2 already were, 3 name\(s\) sealed, 0 failed$/m', $said) === 1 && sealedWith(onDisk($oldPlain)) === $dataKeyId
  && sealedWith(onDisk($bobMine.'/Files/Old/inner.txt')) === $dataKeyId && sealedNameTag(basename(onDisk($oldPlain))) === nameKeyTag($dataKeyId)
  && filemtime(onDisk($oldPlain)) === 1500000000 && (string)file_get_contents(onDisk($bobMine.'/Files/mine.txt')) === $storedMineText
  && (string)@file_get_contents($mineFolder.'/.hrcloud3/Encryption') === 'KeyId '.$dataKeyId."\n" && !phpComplained($said), $said);
$sealReplies = array();
$sealedCount = 0;
for ($sealRound = 0; $sealRound < 20; $sealRound++) {
  list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'convert', 'StorageLibrary' => 'Mine'));
  $sealReplies[] = $page;
  $sealedCount += (int)field($reply, 'Converted');
  if (field($reply, 'Outcome') !== 'converted' or field($reply, 'More') !== TRUE) break; }
list ($oldStatus, $oldHeaders, $oldPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Mine', 'StorageName' => 'old-plain.txt'));
list ($innerStatus, $innerHeaders, $innerPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Mine', 'StorageFolder' => 'Old', 'StorageName' => 'inner.txt'));
clearstatcache();
check('bob\'s page asks Mine to convert until nothing is left, & each file the data key sealed is sealed with his key, keeping when it was changed', field($reply, 'Outcome') === 'converted'
  && field($reply, 'More') === FALSE && field($reply, 'Failed') === 0 && $sealedCount === 2 && sealedWith(onDisk($oldPlain)) === $bobKeyId
  && sealedWith(onDisk($bobMine.'/Files/Old/inner.txt')) === $bobKeyId && sealedNameTag(basename(onDisk($oldPlain))) === nameKeyTag($bobKeyId)
  && sealedNameTag(basename(onDisk($bobMine.'/Files/Old'))) === nameKeyTag($bobKeyId) && filemtime(onDisk($oldPlain)) === 1500000000
  && $oldPage === 'kept in Mine before it was at the user level' && $innerPage === 'kept in a folder of Mine before'
  && namesIn($bobMine.'/Incoming') === array(), implode("\n", $sealReplies).$oldPage.$innerPage);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Mine'));
check('his space records that it is sealed, so its listing asks for nothing more, & the space\'s lock is a file of the web server account\'s beside his incoming folder',
  webOwns($bobMine.'/Conversion', 0600) && strpos((string)@file_get_contents($bobMine.'/Conversion'), '"Done":true') !== FALSE && field($reply, 'Convert') === FALSE
  && is_file($bobMine.'/Encrypting.lock') && webOwns($bobMine.'/Encrypting.lock', 0600), (string)@file_get_contents($bobMine.'/Conversion').$page.implode(' ', namesIn($bobMine)));

$bobNewPassword = 'bobs-second-password-'.bin2hex(random_bytes(4));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'password', 'SignInKey' => keyFor('bob'), 'SignInPassword' => $bobPassword, 'SignInNewPassword' => $bobNewPassword));
$changedKeys = keysIn($bobKeysPath);
check('bob changes his password, & his key is wrapped under the new one with a new salt before the account takes it, & the wrap under the old one is kept',
  outcomeIn($page) === 'password-changed' && ($changedKeys['KeySalt'] ?? '') !== ($bobKeys['KeySalt'] ?? '') && ($changedKeys['PreviousSalt'] ?? '') === ($bobKeys['KeySalt'] ?? '')
  && openWrapped($changedKeys['Keys'][0]['Wrap'] ?? '', $bobKeyId, $bobNewPassword, $changedKeys['KeySalt'] ?? '', $changedKeys['KeyCost'] ?? '') === $bobUserKey
  && openWrapped($changedKeys['Keys'][0]['Previous'] ?? '', $bobKeyId, $bobPassword, $changedKeys['PreviousSalt'] ?? '', $changedKeys['PreviousCost'] ?? '') === $bobUserKey,
  $page.json_encode($changedKeys));
signInFor('bob', $bobNewPassword);
$settledKeys = keysIn($bobKeysPath);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Mine', 'StorageName' => 'mine.txt'));
check('signing in with the new password sees the change through, lets the old wrap go, & opens what his key sealed', ($settledKeys['PreviousSalt'] ?? 'x') === ''
  && ($settledKeys['Keys'][0]['Previous'] ?? 'x') === '' && openWrapped($settledKeys['Keys'][0]['Wrap'] ?? '', $bobKeyId, $bobNewPassword, $settledKeys['KeySalt'] ?? '', $settledKeys['KeyCost'] ?? '') === $bobUserKey
  && $page === $hello, json_encode($settledKeys).$page);

list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => keyFor('bob')));
check('settings shows bob his key, that he has no recovery key, & offers to make one', strpos($page, "<h2 id='hrc3KeysHeading'>Your encryption key</h2>") !== FALSE
  && strpos($page, "<p id='hrc3RecoveryState'>You have no recovery key.</p>") !== FALSE && strpos($page, "data-hrc3-action='recovery-make'") !== FALSE
  && strpos($page, "id='hrc3LockedKeys'") === FALSE && $complaint === '' && !phpComplained($page), $page.$complaint);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'recovery-make', 'SignInKey' => keyFor('bob'), 'SignInPassword' => 'not-his-password'));
check('a recovery key is never made with the wrong password', outcomeIn($page) === 'credentials-wrong' && strpos($page, 'RecoveryKey') === FALSE, $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'recovery-make', 'SignInKey' => keyFor('bob'), 'SignInPassword' => $bobNewPassword));
$recoveryText = (preg_match('/"RecoveryKey":"([0-9A-HJKMNP-TV-Z]{5}(?:-[0-9A-HJKMNP-TV-Z]{5}){10})"/', $page, $recoveryMatch) === 1) ? $recoveryMatch[1] : '';
$recoveryKeys = keysIn($bobKeysPath);
$mailed = (string)file_get_contents($mailbox);
check('with his password he is handed a recovery key once, eleven groups of five, the account keeps its public half, his key is sealed for it, & a notice is mailed',
  outcomeIn($page) === 'recovery-made' && $recoveryText !== '' && preg_match('/^[0-9a-f]{64}$/', (string)($recoveryKeys['Recovery'] ?? '')) === 1
  && preg_match('/^[0-9a-f]{160}$/', (string)($recoveryKeys['Keys'][0]['Seal'] ?? '')) === 1 && strpos($mailed, 'A recovery key was made for the files your account encrypts.') !== FALSE
  && $complaint === '', $page.json_encode($recoveryKeys));
$recoveryCompact = str_replace('-', '', $recoveryText);
$holdingRecovery = array();
foreach (array('/DATA', '/var/www/html', dirname($mailbox)) as $searchRoot) {
  $walker = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($searchRoot, FilesystemIterator::SKIP_DOTS));
  foreach ($walker as $walkedFile) {
    if ($walkedFile->isLink() or !$walkedFile->isFile()) continue;
    $walkedText = (string)@file_get_contents($walkedFile->getPathname());
    if ($recoveryText === '' or strpos($walkedText, $recoveryText) !== FALSE or stripos($walkedText, $recoveryCompact) !== FALSE) $holdingRecovery[] = $walkedFile->getPathname(); } }
check('the recovery key is written nowhere, with its dashes or without, in no log, record or mail', $holdingRecovery === array(), implode(' ', $holdingRecovery));

list ($status, $said) = hrcloud3($installed, array('--account', '--password', 'bob'));
$resetPassword = (preg_match('/[A-Za-z0-9]{20}/', $said, $passwordMatch) === 1) ? $passwordMatch[0] : '';
$lockedKeys = keysIn($bobKeysPath);
check('--account --password gives bob a new password & locks his key, keeping only its seal for his recovery key, & the log says so', $status === 0 && $resetPassword !== ''
  && ($lockedKeys['KeySalt'] ?? 'x') === '' && ($lockedKeys['Keys'][0]['Wrap'] ?? 'x') === '' && ($lockedKeys['Keys'][0]['Previous'] ?? 'x') === ''
  && ($lockedKeys['Keys'][0]['Seal'] ?? '') === ($recoveryKeys['Keys'][0]['Seal'] ?? 'y') && ($lockedKeys['Recovery'] ?? '') === ($recoveryKeys['Recovery'] ?? 'y')
  && webLogSays(array('The encryption keys of bob were locked with their new password')) && !phpComplained($said), $said.json_encode($lockedKeys));
signInFor('bob', $resetPassword);
$resetKeys = keysIn($bobKeysPath);
$newKeyId = (string)($resetKeys['Keys'][0]['Id'] ?? '');
$newUserKey = openWrapped($resetKeys['Keys'][0]['Wrap'] ?? '', $newKeyId, $resetPassword, $resetKeys['KeySalt'] ?? '', $resetKeys['KeyCost'] ?? '');
knowNameKey($newUserKey, $newKeyId);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Mine'), array(array('after-reset.txt', 'written after the reset')));
check('signing in with it gives him a new key, sealed for his recovery key as well, & what he writes now, & its name, are sealed with it', count($resetKeys['Keys'] ?? array()) === 2
  && preg_match('/^[0-9a-f]{16}$/', $newKeyId) === 1 && $newKeyId !== $bobKeyId && ($resetKeys['Keys'][1]['Id'] ?? '') === $bobKeyId
  && preg_match('/^[0-9a-f]{160}$/', (string)($resetKeys['Keys'][0]['Seal'] ?? '')) === 1 && field($reply, 'Outcome') === 'uploaded'
  && sealedWith(onDisk($bobMine.'/Files/after-reset.txt')) === $newKeyId && sealedNameTag(basename(onDisk($bobMine.'/Files/after-reset.txt'))) === nameKeyTag($newKeyId), $page.json_encode($resetKeys));
// From v1.1.0 a name his locked key sealed is hidden until it is unlocked, & is listed as it is on the disk, sealed & locked.
$hiddenMine = basename(onDisk($bobMine.'/Files/mine.txt'));
$hiddenOld = basename(onDisk($bobMine.'/Files/Old'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Mine'));
$shownMine = $hiddenEntries = array();
foreach ((array)field($reply, 'Entries') as $listedEntry) {
  if (field($listedEntry, 'Sealed') === TRUE) $hiddenEntries[(string)field($listedEntry, 'Name')] = field($listedEntry, 'Locked');
  else $shownMine[] = (string)field($listedEntry, 'Name'); }
ksort($hiddenEntries, SORT_STRING);
check('a listing shows what his new key sealed by its name, & each name his locked key sealed as it is on the disk, sealed & locked, without opening a key',
  $shownMine === array('after-reset.txt') && count($hiddenEntries) === 4 && array_unique(array_values($hiddenEntries)) === array(TRUE) && isset($hiddenEntries[$hiddenMine], $hiddenEntries[$hiddenOld])
  && count(preg_grep('/^~'.nameKeyTag($bobKeyId).'/', array_keys($hiddenEntries))) === 4, $page);
list ($missingStatus, $missingHeaders, $missingPage, $missingComplaint, $missingReply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Mine', 'StorageName' => 'mine.txt'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Mine', 'StorageName' => $hiddenMine));
list ($copyStatus, $copyHeaders, $copyPage, $copyComplaint, $copyReply) = storageAsk('bob', array('StorageAction' => 'copy', 'StorageLibrary' => 'Mine', 'StorageName' => $hiddenMine,
  'StorageDestinationLibrary' => 'Drive', 'StorageDestinationFolder' => '', 'StorageWhenTaken' => 'keep'));
check('a locked file is never found by the name it is hidden behind, & by the name it is shown by it is never sent or copied, & each is answered locked',
  field($missingReply, 'Outcome') === 'missing' && field($reply, 'Outcome') === 'locked' && strpos($page, $hello) === FALSE && field($copyReply, 'Outcome') === 'locked'
  && !file_exists($bobSpace.'/Files/mine.txt') && namesIn($bobSpace.'/Incoming') === array(), $missingPage.$page.$copyPage);
// From v1.1.5 a write over a locked file, by the name it is shown by, is shown to be refused, as reading it would be.
$lockedPath = onDisk($bobMine.'/Files/mine.txt');
$lockedBytes = (string)@file_get_contents($lockedPath);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'write', 'StorageLibrary' => 'Mine', 'StorageName' => $hiddenMine, 'StorageWriteMode' => 'over'),
  array(array('upload', 'written over a locked file')));
check('a write over a locked file, by the name it is shown by, is answered locked, & leaves the file as it was, sealed with his old key', field($reply, 'Outcome') === 'locked'
  && $lockedBytes !== '' && (string)@file_get_contents($lockedPath) === $lockedBytes && sealedWith($lockedPath) === $bobKeyId && namesIn($bobMine.'/Incoming') === array(), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'delete', 'StorageLibrary' => 'Mine', 'StorageName' => $hiddenOld));
list ($trashStatus, $trashHeaders, $trashPage, $trashComplaint, $trashReply) = storageAsk('bob', array('StorageAction' => 'trash', 'StorageLibrary' => 'Mine'));
$trashEntries = (array)field($trashReply, 'Entries');
$oldTrashId = (string)field(isset($trashEntries[0]) ? $trashEntries[0] : array(), 'Id');
list ($restoreStatus, $restoreHeaders, $restorePage, $restoreComplaint, $restoreReply) = storageAsk('bob', array('StorageAction' => 'restore', 'StorageLibrary' => 'Mine', 'StorageTrashId' => $oldTrashId));
check('a folder whose name is hidden is deleted to the trash, which lists it hidden, & is not put back until its key is unlocked', field($reply, 'Outcome') === 'trashed'
  && field(isset($trashEntries[0]) ? $trashEntries[0] : array(), 'Sealed') === TRUE && field($restoreReply, 'Outcome') === 'locked' && !file_exists(onDisk($bobMine.'/Files/Old')),
  $page.$trashPage.$restorePage);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => keyFor('bob')));
check('settings tells bob some of his files are locked, & offers to unlock them with his recovery key & his password',
  strpos($page, "<p class='hrc3-warning' id='hrc3LockedKeys'>Some of your files are locked") !== FALSE && strpos($page, "data-hrc3-action='recovery-unlock'") !== FALSE
  && strpos($page, "<p id='hrc3RecoveryState'>You have a recovery key. Making a new one replaces it.</p>") !== FALSE && !phpComplained($page), $page);

$mistypedRecovery = substr_replace($recoveryText, ($recoveryText[0] === 'A') ? 'B' : 'A', 0, 1);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'recovery-unlock', 'SignInKey' => keyFor('bob'), 'SignInRecoveryKey' => $mistypedRecovery,
  'SignInPassword' => $resetPassword));
$stillLocked = keysIn($bobKeysPath);
check('a recovery key typed wrong unlocks nothing', outcomeIn($page) === 'recovery-wrong' && ($stillLocked['Keys'][1]['Wrap'] ?? 'x') === '', $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'recovery-unlock', 'SignInKey' => keyFor('bob'),
  'SignInRecoveryKey' => strtolower(str_replace('-', ' ', $recoveryText)), 'SignInPassword' => $resetPassword));
$unlockedKeys = keysIn($bobKeysPath);
list ($getStatus, $getHeaders, $getPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Mine', 'StorageName' => 'mine.txt'));
$mailed = (string)file_get_contents($mailbox);
check('typed back in lower case with spaces, it unlocks his old key, which his password wraps again, & the page signed in reads what it sealed at once',
  outcomeIn($page) === 'recovery-unlocked' && strpos($page, '"Unlocked":1') !== FALSE
  && openWrapped($unlockedKeys['Keys'][1]['Wrap'] ?? '', $bobKeyId, $resetPassword, $unlockedKeys['KeySalt'] ?? '', $unlockedKeys['KeyCost'] ?? '') === $bobUserKey
  && $getPage === $hello && strpos($mailed, 'The recovery key of your account unlocked the files it had locked.') !== FALSE, $page.$getPage.json_encode($unlockedKeys));
list ($restoreStatus, $restoreHeaders, $restorePage, $restoreComplaint, $restoreReply) = storageAsk('bob', array('StorageAction' => 'restore', 'StorageLibrary' => 'Mine', 'StorageTrashId' => $oldTrashId));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Mine'));
check('& nothing is listed as locked or hidden, & the folder he deleted is put back by its name, sealed with his newest key, & what it holds as it was',
  lockedIn($reply) === array('Old' => FALSE, 'after-reset.txt' => FALSE, 'mine-big.bin' => FALSE, 'mine.txt' => FALSE, 'old-plain.txt' => FALSE) && field($restoreReply, 'Outcome') === 'restored'
  && field($restoreReply, 'Name') === 'Old' && sealedNameTag(basename(onDisk($bobMine.'/Files/Old'))) === nameKeyTag($newKeyId) && sealedWith(onDisk($bobMine.'/Files/Old/inner.txt')) === $bobKeyId,
  $restorePage.$page);
// From v1.1.5 an upload to Mine sent with a key two trades spent, as a long upload's is, is signed in by the pass its page took for it,
// & sealed with his newest key, because the pass keeps his keys. The same upload sent again with the spent pass is refused & kept nowhere.
$passKey = keyFor('bob');
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'pass', 'SignInKey' => $passKey));
$uploadPass = (preg_match('/"Pass":"([a-f0-9]{96})"/', $page, $passMatch) === 1) ? $passMatch[1] : '';
$storageKeys['bob'] = array('Key' => tradedKey(tradedKey($passKey)), 'Issued' => time());
list ($status, $headers, $page, $complaint) = webForm(array('StorageAction' => 'upload', 'StorageLibrary' => 'Mine', 'SignInKey' => $passKey, 'SignInPass' => $uploadPass),
  array(array('long.txt', 'sent while its key was traded twice')), array(), array());
$passLines = explode("\n", trim($page));
$passReply = json_decode((string)end($passLines), TRUE);
list ($readStatus, $readHeaders, $readPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Mine', 'StorageName' => 'long.txt'));
check('an upload to Mine sent with a key two trades spent is signed in by the pass its page took, & sealed with his newest key, which the pass kept for it',
  $status === 200 && $uploadPass !== '' && field(field($passReply, 'Storage'), 'Outcome') === 'uploaded' && sealedWith(onDisk($bobMine.'/Files/long.txt')) === $newKeyId
  && $readPage === 'sent while its key was traded twice' && $complaint === '', $page.$readPage);
list ($againStatus, $againHeaders, $againPage, $againComplaint) = webForm(array('StorageAction' => 'upload', 'StorageLibrary' => 'Mine', 'SignInKey' => $passKey, 'SignInPass' => $uploadPass),
  array(array('again.txt', 'sent again')), array(), array());
check('& the same upload sent again with its spent pass is refused, 403, answered signed-out, kept nowhere & logged', $againStatus === 403 && outcomeIn($againPage) === 'signed-out'
  && !file_exists(onDisk($bobMine.'/Files/again.txt')) && namesIn($bobMine.'/Incoming') === array() && webLogSays(array('An upload that presented a pass was refused')), $againStatus.' '.$againPage);
check('no request to Mine made PHP complain', $storageComplaints === array(), implode("\n", $storageComplaints));


// Part 12. A level each user chooses, & what an administrator allows of recovery keys, from v1.0.4. Drive is given an EncryptionUpTo in
// the copy of config.php in memory, & --Recovery Keys-- is set to required, forbidden & a value that is none of the three, & each is put back.
if (substr_count($mineConfig, "  'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none'),\n") !== 1 or substr_count($mineConfig, "\$RecoveryKeys = 'offered';") !== 1)
  testStop('The installed config.php does not list Drive, or --Recovery Keys--, as HRCloud3 ships them.');
$choiceConfig = str_replace("  'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none'),\n",
  "  'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none', 'EncryptionUpTo' => 'user'),\n", $mineConfig);
rewriteInstalled($configPath, $choiceConfig);

// Gives the key each file beneath a folder is sealed with, by its path beneath the folder as a user sees it, from v1.1.0, an empty string for
// one that is not encrypted.
function sealsBeneath($folderPath) {
  $seals = array();
  if (!is_dir($folderPath)) return $seals;
  foreach (shownNamesBeneath($folderPath) as $shownPath) if (is_file(onDisk($folderPath.'/'.$shownPath)) && !is_link(onDisk($folderPath.'/'.$shownPath))) $seals[$shownPath] = sealedWith(onDisk($folderPath.'/'.$shownPath));
  ksort($seals, SORT_STRING);
  return $seals; }

// Asks a space to be converted until it says nothing more is left, as a page asks, & gives back the replies, the last first.
function convertFor($username, $library) {
  $replies = array();
  for ($asked = 0; $asked < 30; $asked++) {
    list ($status, $headers, $page, $complaint, $reply) = storageAsk($username, array('StorageAction' => 'convert', 'StorageLibrary' => $library));
    array_unshift($replies, $reply);
    if (field($reply, 'More') !== TRUE) break; }
  return $replies; }

list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v says Drive\'s users may raise it to the user level, on the disk the data key is on, & that recovery keys are offered, & fails nothing more',
  strpos($said, '  '.str_pad('Drive', 28).'OK, personal, users may raise it to the user level, /DATA/HRCloud3/Libraries/Drive, on the disk its data key is on'."\n") !== FALSE
  && strpos($said, '  '.str_pad('Recovery keys', 28).'Offered'."\n") !== FALSE && $failedIn($said) === $failedBefore && !phpComplained($said), $said);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'libraries'));
check('the libraries tell bob the level his space in Drive is at, & the levels he may choose', strpos($page,
  '{"Name":"Drive","Kind":"personal","Writable":true,"Purgeable":true,"Level":"none","Levels":["none","install","user"],"Compression":"off","Compresses":false,"CompressChosen":false}') !== FALSE, $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => keyFor('bob')));
check('settings draws the card a choice of level is drawn in, hidden until its script finds one, with each level\'s words & from v1.1.3 what changing one asks & says, & says nothing of a recovery key being required or forbidden',
  strpos($page, "<section class='hrc3-card' id='hrc3LevelsCard' aria-labelledby='hrc3LevelsHeading' data-hrc3-needs-recovery='0' data-hrc3-level-none='Not encrypted' data-hrc3-level-install='Encrypted with the server&#039;s key' data-hrc3-level-user='Encrypted with your own key' data-hrc3-compress='Compress what I add to {library}' data-hrc3-compress-note='Your files take less room, and less of your storage, while the library keeps them encrypted. What you add is compressed from then on, and what is there already stays as it is. The server can tell how far each part of a file shrank, though never what it holds.'") !== FALSE
  && strpos($page, "data-hrc3-change='Change level' data-hrc3-change-ask='Change how {library} keeps your files to “{level}”?'") !== FALSE
  && strpos($page, "data-hrc3-change-raise='What {library} holds of yours is encrypted this way the next time you open it in Files.' data-hrc3-change-lower='Only what you add to {library} from now on is kept this way. What is encrypted now stays encrypted.' hidden>") !== FALSE
  && strpos($page, "<div id='hrc3Levels'></div>") !== FALSE && strpos($page, "<p class='hrc3-note' id='hrc3LevelsMore' hidden>Choosing a higher level encrypts what the library already holds the next time you open it. Choosing a lower one changes only what you add after.</p>") !== FALSE && strpos($page, 'hrc3RecoveryRequired') === FALSE && strpos($page, 'hrc3RecoveryForbidden') === FALSE
  && strpos($page, "data-hrc3-action='recovery-make'") !== FALSE && $complaint === '' && !phpComplained($page), $page);
// From v1.0.5 each form that asks for a password names the account first, in a field drawn hidden that has no name, so nothing sends it.
preg_match_all('/<form [^>]*>.*?<\/form>/s', $page, $settingsForms);
$passwordForms = $namedForms = 0;
foreach ($settingsForms[0] as $settingsForm) if (strpos($settingsForm, "type='password'") !== FALSE) {
  $passwordForms++;
  if (preg_match("/^<form [^>]*>\\s*<input type='text' autocomplete='username' value='bob' hidden>\\s*<label>/", $settingsForm) === 1) $namedForms++; }
check('each settings form that asks for a password names the account first, in a field drawn hidden that has no name, & no other form does',
  $passwordForms === 3 && $namedForms === 3 && substr_count($page, "autocomplete='username'") === 3 && count($settingsForms[0]) > $passwordForms, $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'files', 'SignInKey' => keyFor('bob')));
check('the Files page hands its script the words for encrypting a space raised to the install level, & for writes held for a recovery key',
  strpos($page, '"convertingInstall":{"one":"Encrypting your older files.') !== FALSE && strpos($page, '"convertedInstall":{"one":"') !== FALSE
  && strpos($page, '"recovery-needed":"Make a recovery key in Settings first.') !== FALSE && !phpComplained($page), $page);

// bob raises his space in Drive to the install level, & his page encrypts what it holds with the data key.
$drivePlainBefore = sealsBeneath($bobSpace.'/Files');
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'level', 'StorageLibrary' => 'Drive', 'StorageLevel' => 'install'));
list ($listStatus, $listHeaders, $listPage, $listComplaint, $listReply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive'));
check('bob raises his space in Drive to the install level, which his space records, & the listing says so & asks for what it holds to be converted',
  field($reply, 'Outcome') === 'level-set' && field($reply, 'Level') === 'install' && (string)@file_get_contents($bobSpace.'/Level') === "install\n" && webOwns($bobSpace.'/Level', 0600)
  && field($listReply, 'Level') === 'install' && field($listReply, 'Convert') === TRUE && field($listReply, 'Held') === '' && count($drivePlainBefore) > 0
  && array_unique(array_values($drivePlainBefore)) === array(''), $page.$listPage.json_encode($drivePlainBefore));
$installReplies = convertFor('bob', 'Drive');
$driveAtInstall = sealsBeneath($bobSpace.'/Files');
$firstDriveFile = (string)array_key_first(array_filter($drivePlainBefore, function ($seal, $name) { return strpos($name, '/') === FALSE; }, ARRAY_FILTER_USE_BOTH));
list ($getStatus, $getHeaders, $getPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => $firstDriveFile));
list ($listStatus, $listHeaders, $listPage, $listComplaint, $listReply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive'));
check('& his page encrypts every file it held with the data key, a download is decrypted as it was, & the listing asks for nothing more',
  field($installReplies[0], 'Outcome') === 'converted' && field($installReplies[0], 'More') === FALSE && array_keys($driveAtInstall) === array_keys($drivePlainBefore)
  && array_unique(array_values($driveAtInstall)) === array($dataKeyId) && $firstDriveFile !== '' && $getStatus === 200 && strlen($getPage) > 0 && field($listReply, 'Convert') === FALSE
  && webLogSays(array('file(s) in a space in the library Drive were encrypted with the data key.')), json_encode(array($installReplies, $driveAtInstall)).$getPage);
$firstDriveText = $getPage;
// & then to the user level, & his page seals with his own key what the data key encrypted.
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'level', 'StorageLibrary' => 'Drive', 'StorageLevel' => 'user'));
$userReplies = convertFor('bob', 'Drive');
$driveAtUser = sealsBeneath($bobSpace.'/Files');
list ($getStatus, $getHeaders, $getPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => $firstDriveFile));
check('raised to the user level, his page seals with his own key every file the data key encrypted, & a download is as it was', field($reply, 'Outcome') === 'level-set'
  && field($reply, 'Level') === 'user' && field($userReplies[0], 'More') === FALSE && array_unique(array_values($driveAtUser)) === array($newKeyId) && $getPage === $firstDriveText
  && (string)@file_get_contents($bobSpace.'/Encryption') === 'KeyId '.$newKeyId."\n", json_encode(array($userReplies, $driveAtUser)));
// From v1.0.5 a plain file another program puts in his space, as a backup restored over it would, is found as he lists its folder, which
// the log says, & his page seals it with his key as it converts the space again.
$restoredPath = mustBeInstallFolder($bobSpace.'/Files/restored by hand.txt');
rewriteInstalled($restoredPath, 'restored over the space by another program');
chown($restoredPath, 'www-data');
chmod($restoredPath, 0600);
$recordBeforeFound = file_exists($bobSpace.'/Conversion');
list ($listStatus, $listHeaders, $listPage, $listComplaint, $foundReply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive'));
$recordAfterFound = file_exists($bobSpace.'/Conversion');
$foundReplies = convertFor('bob', 'Drive');
list ($getStatus, $getHeaders, $restoredPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => 'restored by hand.txt'));
list ($listStatus, $listHeaders, $settledPage, $listComplaint, $settledReply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive'));
check('a plain file put in his space by another program is found as he lists its folder, which the log says, & his page seals it with his key as it converts the space again',
  $recordBeforeFound === TRUE && field($foundReply, 'Convert') === TRUE && in_array('restored by hand.txt', entryNames($foundReply), TRUE) && $recordAfterFound === FALSE
  && field($foundReplies[0], 'Outcome') === 'converted' && field($foundReplies[0], 'More') === FALSE && sealedWith(onDisk($restoredPath)) === $newKeyId && !file_exists($restoredPath)
  && $restoredPage === 'restored over the space by another program' && field($settledReply, 'Convert') === FALSE && file_exists($bobSpace.'/Conversion')
  && webLogSays(array('A file that is not encrypted was found in a space of the library Drive, which was recorded as encrypted at the user level, so the record was let go & its user\'s page encrypts the space again.'))
  && strpos(webLogLinesWith('A file that is not encrypted was found in a space of the library Drive'), 'WARNING!!! ') === 0,
  json_encode(array($recordBeforeFound, $recordAfterFound, sealedWith(onDisk($restoredPath)), $newKeyId, $getStatus, $restoredPage, file_exists($bobSpace.'/Conversion'), $foundReplies))
  .$listPage.$settledPage.webLogLinesWith('was found in a space'));
// & lowered to none, what he adds after is kept as it was given, & nothing already there is kept less encrypted.
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'level', 'StorageLibrary' => 'Drive', 'StorageLevel' => 'none'));
list ($upStatus, $upHeaders, $upPage, $upComplaint, $upReply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Drive'), array(array('after-none.txt', 'added at none')));
list ($getStatus, $getHeaders, $getPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => $firstDriveFile));
list ($listStatus, $listHeaders, $listPage, $listComplaint, $listReply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive'));
check('lowered to none, what he adds after is kept as it was given, every file sealed before is still sealed with his key, & nothing asks to be converted',
  field($reply, 'Outcome') === 'level-set' && field($reply, 'Level') === 'none' && field($upReply, 'Outcome') === 'uploaded'
  && (string)@file_get_contents($bobSpace.'/Files/after-none.txt') === 'added at none' && sealedWith(onDisk($bobSpace.'/Files/'.$firstDriveFile)) === $newKeyId && $getPage === $firstDriveText
  && sealedNameTag(basename(onDisk($bobSpace.'/Files/'.$firstDriveFile))) === nameKeyTag($newKeyId)
  && field($listReply, 'Convert') === FALSE && !file_exists($bobSpace.'/Conversion'), $page.$upPage.$listPage);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'level', 'StorageLibrary' => 'Vault', 'StorageLevel' => 'user'));
list ($oddStatus, $oddHeaders, $oddPage, $oddComplaint, $oddReply) = storageAsk('bob', array('StorageAction' => 'level', 'StorageLibrary' => 'Drive', 'StorageLevel' => 'everything'));
check('a level a library does not offer, or anything that is not a level, is refused', field($reply, 'Outcome') === 'level-refused' && field($oddReply, 'Outcome') === 'level-refused'
  && !file_exists($bobVault.'/Level') && (string)@file_get_contents($bobSpace.'/Level') === "none\n", $page.$oddPage);

// --Recovery Keys-- is required. alice holds no recovery key, so nothing is sealed with her key until she makes one.
rewriteInstalled($configPath, str_replace("\$RecoveryKeys = 'offered';", "\$RecoveryKeys = 'required';", $choiceConfig));
$aliceNowPassword = 'correct-horse-battery-staple';
signInFor('alice', $aliceNowPassword);
$aliceKeysPath = '';
foreach (namesIn($keysFolder) as $keyRecordName) if ($keysFolder.'/'.$keyRecordName !== $bobKeysPath) $aliceKeysPath = $keysFolder.'/'.$keyRecordName;
$aliceSpace = $librariesFolder.'/Drive/'.(string)(array_values(preg_grep('/^[a-f0-9]{18}$/D', array_diff(namesIn($librariesFolder.'/Drive'), array($bobFolder))))[0] ?? 'none');
list ($status, $headers, $page, $complaint, $reply) = storageAsk('alice', array('StorageAction' => 'level', 'StorageLibrary' => 'Drive', 'StorageLevel' => 'user'));
list ($upStatus, $upHeaders, $upPage, $upComplaint, $upReply) = storageAsk('alice', array('StorageAction' => 'upload', 'StorageLibrary' => 'Drive'), array(array('held.txt', 'held for a recovery key')));
list ($listStatus, $listHeaders, $listPage, $listComplaint, $listReply) = storageAsk('alice', array('StorageAction' => 'list', 'StorageLibrary' => 'Drive'));
list ($pageStatus, $pageHeaders, $settingsPage, $pageComplaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => keyFor('alice')));
$aliceKeys = keysIn($aliceKeysPath);
check('where a recovery key is required, alice may raise her space to the user level, but nothing is kept there until she makes one, & the listing & settings say why',
  $aliceKeysPath !== '' && count($aliceKeys['Keys'] ?? array()) === 1 && ($aliceKeys['Recovery'] ?? 'x') === '' && field($reply, 'Outcome') === 'level-set'
  && field($upReply, 'Outcome') === 'recovery-needed' && !file_exists($aliceSpace.'/Files/held.txt') && namesIn($aliceSpace.'/Incoming') === array()
  && field($listReply, 'Held') === 'recovery-needed' && field($listReply, 'Convert') === FALSE
  && strpos($settingsPage, "<p class='hrc3-warning' id='hrc3RecoveryRequired'>This server keeps nothing encrypted with your own key until you have a recovery key. Make one below.</p>") !== FALSE
  && strpos($settingsPage, "data-hrc3-needs-recovery='1'") !== FALSE && !phpComplained($settingsPage), $page.$upPage.$listPage.$settingsPage);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'recovery-make', 'SignInKey' => keyFor('alice'), 'SignInPassword' => $aliceNowPassword));
list ($upStatus, $upHeaders, $upPage, $upComplaint, $upReply) = storageAsk('alice', array('StorageAction' => 'upload', 'StorageLibrary' => 'Drive'), array(array('held.txt', 'held for a recovery key')));
list ($pageStatus, $pageHeaders, $settingsPage, $pageComplaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => keyFor('alice')));
$aliceKeys = keysIn($aliceKeysPath);
knowNameKey(openWrapped($aliceKeys['Keys'][0]['Wrap'] ?? '', (string)($aliceKeys['Keys'][0]['Id'] ?? ''), $aliceNowPassword, $aliceKeys['KeySalt'] ?? '', $aliceKeys['KeyCost'] ?? ''), (string)($aliceKeys['Keys'][0]['Id'] ?? ''));
check('once she makes one, what she adds is sealed with her key, & settings no longer asks for one', outcomeIn($page) === 'recovery-made' && field($upReply, 'Outcome') === 'uploaded'
  && sealedWith(onDisk($aliceSpace.'/Files/held.txt')) === (string)($aliceKeys['Keys'][0]['Id'] ?? 'x') && strpos($settingsPage, 'hrc3RecoveryRequired') === FALSE
  && strpos($settingsPage, "data-hrc3-needs-recovery='0'") !== FALSE, $page.$upPage);

// --Recovery Keys-- is forbidden. None is made or used, & bob's is let go of as he signs in, & he is told.
rewriteInstalled($configPath, str_replace("\$RecoveryKeys = 'offered';", "\$RecoveryKeys = 'forbidden';", $choiceConfig));
$sealedBefore = keysIn($bobKeysPath);
list ($pageStatus, $pageHeaders, $settingsPage, $pageComplaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => keyFor('bob')));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'recovery-make', 'SignInKey' => keyFor('bob'), 'SignInPassword' => $resetPassword));
check('where recovery keys are forbidden, settings says what a reset loses & offers neither to make one nor to use one, & none is made',
  strpos($settingsPage, "<p class='hrc3-warning' id='hrc3RecoveryForbidden'>This server makes no recovery keys.") !== FALSE && strpos($settingsPage, "data-hrc3-action='recovery-make'") === FALSE
  && strpos($settingsPage, "data-hrc3-action='recovery-unlock'") === FALSE && strpos($settingsPage, "id='hrc3RecoveryBox'") === FALSE && outcomeIn($page) === 'recovery-forbidden'
  && strpos($page, 'RecoveryKey') === FALSE && keysIn($bobKeysPath) === $sealedBefore && ($sealedBefore['Recovery'] ?? '') !== '' && !phpComplained($settingsPage), $settingsPage.$page);
signInFor('bob', $resetPassword);
$letGoKeys = keysIn($bobKeysPath);
$mailed = (string)file_get_contents($mailbox);
list ($getStatus, $getHeaders, $getPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Drive', 'StorageName' => $firstDriveFile));
check('as bob signs in, his recovery key & every seal made for it are let go, he is mailed a notice, the log says so, & his key opens his files as before',
  ($letGoKeys['Recovery'] ?? 'x') === '' && count($letGoKeys['Keys'] ?? array()) === 2 && array_unique(array_column($letGoKeys['Keys'], 'Seal')) === array('')
  && array_column($letGoKeys['Keys'], 'Wrap') === array_column($sealedBefore['Keys'], 'Wrap')
  && strpos($mailed, 'Recovery keys are turned off here, so the recovery key of your account was let go & no longer opens its files.') !== FALSE
  && webLogSays(array('The recovery key of bob was let go as they signed in, because --Recovery Keys-- is forbidden, so it opens none of their keys.')) && $getPage === $firstDriveText,
  json_encode($letGoKeys));
list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v says recovery keys are forbidden, & what that loses', strpos($said, '  '.str_pad('Recovery keys', 28).'Forbidden, so a password reset loses what a user\'s key seals'."\n") !== FALSE
  && $failedIn($said) === $failedBefore, $said);
// A value that is none of the three is offered, with a warning, & -v says why, & fails nothing.
rewriteInstalled($configPath, str_replace("\$RecoveryKeys = 'offered';", "\$RecoveryKeys = 'sometimes';", $choiceConfig));
list ($status, $said) = hrcloud3($installed, array('-v'));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'recovery-make', 'SignInKey' => keyFor('bob'), 'SignInPassword' => $resetPassword));
check('a --Recovery Keys-- that is none of the three is offered, with a warning, & -v says why & fails nothing',
  strpos($said, '  '.str_pad('Recovery keys', 28).'Offered, because --Recovery Keys-- is not offered, required or forbidden'."\n") !== FALSE && $failedIn($said) === $failedBefore
  && outcomeIn($page) === 'recovery-made' && webLogSays(array('--Recovery Keys-- is not offered, required or forbidden, so recovery keys are offered, as they are by default.')), $said.$page);
rewriteInstalled($configPath, $mineConfig);
// -fp exits 1 where it leaves the install secret, or a data key a library may need, unsettled, & 0 where nothing it needs is left.
// PHP is started with sodium_memzero() disabled, which leaves the Encryption Core without sodium, as a PHP without the extension would.
if (!chdir($installed)) testStop($installed.' could not be entered.');
rewriteInstalled($configPath, $shippedConfig);
list ($plainStatus, $plainSaid) = runCommand(array(PHP_BINARY, '-d', 'disable_functions=sodium_memzero', 'cloudCore.php', '-fp'));
rewriteInstalled($configPath, $choiceConfig);
list ($raisedStatus, $raisedSaid) = runCommand(array(PHP_BINARY, '-d', 'disable_functions=sodium_memzero', 'cloudCore.php', '-fp'));
rewriteInstalled($configPath, $mineConfig);
check('without sodium, -fp exits 0 where no library encrypts or may be raised to a level that does, & says none is needed, & 1 where one may be, & says the repair is not finished',
  $plainStatus === 0 && strpos($plainSaid, "  No data key. The Encryption Core or PHP's sodium extension is unavailable, & no library encrypts, so none is needed.\n") !== FALSE
  && preg_match('/\nCorrected [0-9]+ path\(s\)\.\n/', $plainSaid) === 1 && $raisedStatus === 1
  && strpos($raisedSaid, "  Data key NOT settled. The Encryption Core or PHP's sodium extension is unavailable. Run -v.\n") !== FALSE
  && preg_match('/\nCorrected [0-9]+ path\(s\), & the repair is not finished\. See the lines above\.\n/', $raisedSaid) === 1 && !phpComplained($plainSaid.$raisedSaid), $plainSaid.$raisedSaid);
$secretPath = '/DATA/HRCloud3/Secrets/HRCloud3-secret.php';
$secretAside = mustBeInstallFolder('/DATA/HRCloud3/secret-aside');
$secretFolderAside = mustBeInstallFolder('/DATA/HRCloud3/secret-folder-aside');
if (!rename($secretPath, $secretAside) or !mkdir($secretPath, 0700)) testStop('A folder could not be put where the install secret is kept.');
list ($heldStatus, $heldSaid) = hrcloud3($installed, array('-fp'));
if (!rename($secretPath, $secretFolderAside) or !rename($secretAside, $secretPath)) testStop('The install secret could not be put back.');
list ($backStatus, $backSaid) = hrcloud3($installed, array('-fp'));
check('-fp exits 1 where something else holds the install secret\'s name in Secrets, & says the repair is not finished, & 0 once the secret is back',
  $heldStatus === 1 && strpos($heldSaid, "  Install secret NOT in /DATA/HRCloud3/Secrets yet. See the lines above & root's log.\n") !== FALSE
  && preg_match('/\nCorrected [0-9]+ path\(s\), & the repair is not finished\. See the lines above\.\n/', $heldSaid) === 1 && $backStatus === 0
  && strpos($backSaid, "  Install secret in /DATA/HRCloud3/Secrets. Group www-data may read it.\n") !== FALSE && !phpComplained($heldSaid.$backSaid), $heldSaid.$backSaid);
// A config.php from v1.0.3 has no --Recovery Keys--, which --config --repair adds at its default. Where accounts are off, --config names it only
// once it is changed from its default, because it has no effect without them.
$recoveryStart = strpos($shippedConfig, "// /  --Recovery Keys--\n");
$recoveryEnd = strpos($shippedConfig, "\n\$RecoveryKeys = 'offered';\n");
if ($recoveryStart === FALSE or $recoveryEnd === FALSE or $recoveryEnd < $recoveryStart) testStop('The installed config.php has no --Recovery Keys-- as HRCloud3 ships it.');
$olderRecoveryConfig = str_replace("\$ConfigVersion = 'v".$configVersion."';", "\$ConfigVersion = 'v1.0.3';",
  substr($shippedConfig, 0, $recoveryStart).substr($shippedConfig, $recoveryEnd + strlen("\n\$RecoveryKeys = 'offered';\n")));
rewriteInstalled($configPath, $olderRecoveryConfig);
list ($olderStatus, $olderSaid) = hrcloud3($installed, array('-v'));
list ($repairStatus, $repairSaid) = hrcloud3($installed, array('--config', '--repair', '-y'));
$repairedConfig = (string)file_get_contents($configPath);
check('a config.php from v1.0.3 is refused for want of --Recovery Keys--, & --config --repair adds it, offered, & raises its version', $olderStatus !== 0
  && strpos($olderSaid, 'Missing Variables: RecoveryKeys') !== FALSE && $repairStatus === 0 && substr_count($repairedConfig, "\n\$RecoveryKeys = 'offered';\n") === 1
  && strpos($repairedConfig, "\$ConfigVersion = 'v".$configVersion."';") !== FALSE && !phpComplained($olderSaid.$repairSaid),
  $olderSaid.$repairSaid);
if (substr_count($shippedConfig, "\n\$EnableAuthentication = TRUE;\n") !== 1) testStop('The installed config.php does not turn accounts on as the suite wrote it.');
$accountsOffConfig = str_replace("\n\$EnableAuthentication = TRUE;\n", "\n\$EnableAuthentication = FALSE;\n", $shippedConfig);
rewriteInstalled($configPath, $accountsOffConfig);
list ($offStatus, $offSaid) = hrcloud3($installed, array('--config'));
rewriteInstalled($configPath, str_replace("\$RecoveryKeys = 'offered';", "\$RecoveryKeys = 'forbidden';", $accountsOffConfig));
list ($changedStatus, $changedSaid) = hrcloud3($installed, array('--config'));
rewriteInstalled($configPath, $mineConfig);
check('where accounts are off, --config names --Recovery Keys-- as having no effect only once it is changed from offered', strpos($offSaid, '$RecoveryKeys has no effect') === FALSE
  && strpos($changedSaid, '$RecoveryKeys has no effect, because $EnableAuthentication is FALSE.') !== FALSE && !phpComplained($offSaid.$changedSaid), $offSaid.$changedSaid);
check('no request made PHP complain while users chose their levels & recovery keys were required & forbidden', $storageComplaints === array(), implode("\n", $storageComplaints));


// Part 13. What v1.1.0 adds to a page: HRAI on the home page, a user's rules for organizing files & organizing what they upload, & this
// server's terms of service & privacy policy, which an administrator may ask every user to agree to. bob's password is the one his reset
// gave him, & Drive is where Part 12 left it, at none, with Vault & Mine beside it.
$bobPasswordNow = $resetPassword;
signInFor('bob', $bobPasswordNow);

// Asks HRAI something as a user, or as a visitor where the user is empty, as the home page's script asks. Gives back what webForm() gives
// back, & the reply read out of the answer, or NULL where there is none.
function assistantAsk($username, $requestText) {
  $fields = array('AssistantRequest' => $requestText);
  if ($username !== '') $fields['SignInKey'] = keyFor($username);
  list ($status, $headers, $page, $complaint) = webForm($fields, array(), array(), array());
  $lines = explode("\n", trim($page));
  $reply = json_decode((string)end($lines), TRUE);
  if ($complaint !== '' or phpComplained($page)) $GLOBALS['storageComplaints'][] = $complaint.$page;
  return array($status, $headers, $page, $complaint, (is_array($reply) && isset($reply['Assistant']) && is_array($reply['Assistant'])) ? $reply['Assistant'] : NULL); }

list ($status, $headers, $page, $complaint, $reply) = assistantAsk('bob', 'What can you do?');
list ($goStatus, $goHeaders, $goPage, $goComplaint, $goReply) = assistantAsk('bob', 'please open settings');
list ($libraryStatus, $libraryHeaders, $libraryPage, $libraryComplaint, $libraryReply) = assistantAsk('bob', 'open my vault library');
list ($unknownStatus, $unknownHeaders, $unknownPage, $unknownComplaint, $unknownReply) = assistantAsk('bob', 'open the pod bay doors');
check('HRAI says what it can do, & opens a page or a library it is asked to, whatever the case it is named in, & says where there is no such library', $status === 200
  && field($reply, 'Outcome') === 'help' && $goReply === array('Outcome' => 'go', 'Page' => 'settings') && $libraryReply === array('Outcome' => 'library', 'Library' => 'Vault')
  && $unknownReply === array('Outcome' => 'library-unknown', 'Library' => 'pod bay doors') && stripos($headers, 'Cache-Control: no-store') !== FALSE && !phpComplained($page.$goPage.$libraryPage),
  $page.$goPage.$libraryPage.$unknownPage);
list ($status, $headers, $page, $complaint, $reply) = assistantAsk('bob', 'find greeting');
$foundPlaces = array();
foreach ((array)field($reply, 'Entries') as $foundEntry) $foundPlaces[] = field($foundEntry, 'Library').'/'.(field($foundEntry, 'Folder') === '' ? '' : field($foundEntry, 'Folder').'/').field($foundEntry, 'Name');
sort($foundPlaces);
list ($noneStatus, $noneHeaders, $nonePage, $noneComplaint, $noneReply) = assistantAsk('bob', 'where is my unicorn collection?');
list ($slashStatus, $slashHeaders, $slashPage, $slashComplaint, $slashReply) = assistantAsk('bob', 'find a/b');
check('HRAI finds files by what their names hold in every library he may open, the one sealed in Vault among them, says where nothing is, & searches for no slash',
  field($reply, 'Outcome') === 'found' && field($reply, 'Query') === 'greeting' && in_array('Drive/Photos/greeting.txt', $foundPlaces, TRUE) && in_array('Vault/Photos/greeting.txt', $foundPlaces, TRUE)
  && field($reply, 'More') === FALSE && $noneReply === array('Outcome' => 'found-none', 'Query' => 'unicorn collection') && $slashReply === array('Outcome' => 'query-invalid'),
  $page.$nonePage.$slashPage);
// From v1.1.6 HRAI takes only quotation marks, straight or curly, from the ends of what it is asked to find. Until then it took 0, 1, 2, 8,
// 9, C, D, x, the braces & the backslash too, so a name that began or ended with one was not found as asked. NCR-0039. Each is asked for
// among six names in a folder of their own, the last of which ends in an accented letter, which a byte taken from its end would break.
list ($folderStatus, $folderHeaders, $folderPage, $folderComplaint, $folderReply) = storageAsk('bob', array('StorageAction' => 'folder', 'StorageLibrary' => 'Drive', 'StorageNewName' => 'Finds'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Drive', 'StorageFolder' => 'Finds', 'StorageWhenTaken' => 'keep'),
  array(array('2018 taxes.txt', 'taxes'), array('invoice-2021.txt', 'paid'), array('invoice-2025.txt', 'due'), array('CD list.txt', 'albums'), array('notes.txt', 'notes'),
  array("voil\u{00C0}.txt", 'there')));
$findsAsked = function ($requestTexts) {
  $askedFinds = array();
  foreach ($requestTexts as $requestText) {
    list ($findStatus, $findHeaders, $findPage, $findComplaint, $findReply) = assistantAsk('bob', $requestText);
    $foundNames = array();
    foreach ((array)field($findReply, 'Entries') as $foundEntry) if (field($foundEntry, 'Library') === 'Drive' && field($foundEntry, 'Folder') === 'Finds') $foundNames[] = field($foundEntry, 'Name');
    sort($foundNames);
    $askedFinds[$requestText] = array(field($findReply, 'Outcome'), field($findReply, 'Query'), $foundNames); }
  return $askedFinds; };
$ncrFinds = $findsAsked(array('find 2018', 'find 2021', 'find CD', 'find invoice-2021', 'find notes'));
check('HRAI finds a name that begins or ends with a digit or a letter as it is asked for, & nothing it was not asked for', field($folderReply, 'Outcome') === 'made'
  && field($reply, 'Outcome') === 'uploaded' && $ncrFinds === array('find 2018' => array('found', '2018', array('2018 taxes.txt')), 'find 2021' => array('found', '2021', array('invoice-2021.txt')),
  'find CD' => array('found', 'CD', array('CD list.txt')), 'find invoice-2021' => array('found', 'invoice-2021', array('invoice-2021.txt')), 'find notes' => array('found', 'notes', array('notes.txt'))),
  json_encode($ncrFinds).$page);
$quotedFinds = $findsAsked(array("find voil\u{00C0}", "find \u{201C}2018\u{201D}", "find \u{2018}CD\u{2019}", "find '2021'", 'find "invoice-2025"'));
check('& a name that ends in an accented letter, & one asked for in quotes, straight or curly', $quotedFinds === array("find voil\u{00C0}" => array('found', "voil\u{00C0}", array("voil\u{00C0}.txt")),
  "find \u{201C}2018\u{201D}" => array('found', '2018', array('2018 taxes.txt')), "find \u{2018}CD\u{2019}" => array('found', 'CD', array('CD list.txt')),
  "find '2021'" => array('found', '2021', array('invoice-2021.txt')), 'find "invoice-2025"' => array('found', 'invoice-2025', array('invoice-2025.txt'))), json_encode($quotedFinds));
list ($status, $headers, $page, $complaint, $reply) = assistantAsk('bob', 'How much space am I using?');
check('HRAI says how much space bob keeps & the quota he may keep, as the quota counts them', field($reply, 'Outcome') === 'space' && is_int(field($reply, 'Used')) && field($reply, 'Used') > 200000
  && field($reply, 'Quota') === 1024 * 1048576, $page);
list ($status, $headers, $page, $complaint, $reply) = assistantAsk('bob', 'Make a folder called "Rock in Roll" in Vault');
list ($listStatus, $listHeaders, $listPage, $listComplaint, $listReply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Vault'));
list ($againStatus, $againHeaders, $againPage, $againComplaint, $againReply) = assistantAsk('bob', 'make a folder called Rock in Roll in Vault');
list ($namelessStatus, $namelessHeaders, $namelessPage, $namelessComplaint, $namelessReply) = assistantAsk('bob', 'new folder');
check('HRAI makes a folder he names in the library he names, after the last in where it is not in quotes, which is sealed there as any name is, & says what kept it from making one',
  $reply === array('Outcome' => 'folder-made', 'Library' => 'Vault', 'Folder' => 'Rock in Roll', 'Reason' => 'made') && in_array('Rock in Roll', entryNames($listReply), TRUE)
  && is_dir(onDisk($bobVault.'/Files/Rock in Roll')) && onDisk($bobVault.'/Files/Rock in Roll') !== $bobVault.'/Files/Rock in Roll'
  && $againReply === array('Outcome' => 'folder-failed', 'Library' => 'Vault', 'Folder' => 'Rock in Roll', 'Reason' => 'exists')
  && $namelessReply === array('Outcome' => 'folder-named'), $page.$listPage.$againPage.$namelessPage);
list ($status, $headers, $page, $complaint, $reply) = assistantAsk('', 'find greeting');
list ($visitorStatus, $visitorHeaders, $visitorPage, $visitorComplaint, $visitorReply) = assistantAsk('', 'Hello, HRAI!');
list ($longStatus, $longHeaders, $longPage, $longComplaint, $longReply) = assistantAsk('bob', str_repeat('find ', 60));
list ($helloStatus, $helloHeaders, $helloPage, $helloComplaint, $helloReply) = assistantAsk('bob', 'Hello, HRAI!');
list ($edgeStatus, $edgeHeaders, $edgePage, $edgeComplaint, $edgeReply) = assistantAsk('bob', 'find '.str_repeat('x', 251));
list ($pastStatus, $pastHeaders, $pastPage, $pastComplaint, $pastReply) = assistantAsk('bob', 'find '.str_repeat('x', 252));
list ($controlStatus, $controlHeaders, $controlPage, $controlComplaint, $controlReply) = assistantAsk('bob', "find\x01greeting");
check('a visitor who must sign in first is answered signed-out, even to a greeting, & draws no page, a request of more than 256 characters, or with a control character, cannot be read, & HRAI greets a greeting',
  $reply === array('Outcome' => 'signed-out') && $visitorReply === array('Outcome' => 'signed-out') && strpos($page.$visitorPage, '<html') === FALSE && $longReply === array('Outcome' => 'request-invalid') && $helloReply === array('Outcome' => 'greeting')
  && field($edgeReply, 'Outcome') !== 'request-invalid' && field($edgeReply, 'Outcome') !== '' && $pastReply === array('Outcome' => 'request-invalid') && $controlReply === array('Outcome' => 'request-invalid'),
  $page.$longPage.$helloPage.$edgePage.$pastPage.$controlPage);
check('nothing a user asked HRAI is in a log', !webLogSays(array('unicorn collection')) && !webLogSays(array('Rock in Roll')) && !webLogSays(array('pod bay doors')));

// A user's rules for organizing files, & organizing what they upload, from v1.1.0. A rule keeps its folder as its names on the disk.
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'rule-add', 'StorageRuleKind' => 'documents', 'StorageDestinationLibrary' => 'Vault',
  'StorageDestinationFolder' => 'Rock in Roll'));
list ($smartStatus, $smartHeaders, $smartPage, $smartComplaint, $smartReply) = storageAsk('bob', array('StorageAction' => 'smart-upload', 'StorageSmartUpload' => 'on'));
$bobRulesPath = '/DATA/HRCloud3/Users/'.$bobFolder.'/Organize';
check('bob adds a rule that puts documents in a folder of Vault, & turns organizing his uploads on, which his own folder in Users keeps, with no name of the folder as he named it',
  field($reply, 'Outcome') === 'rule-added' && field($smartReply, 'Outcome') === 'smart-upload-set' && field($smartReply, 'SmartUpload') === TRUE
  && count((array)field($smartReply, 'Rules')) === 1 && field(field($smartReply, 'Rules')[0], 'Folder') === 'Rock in Roll' && field(field($smartReply, 'Rules')[0], 'Usable') === TRUE
  && webOwns($bobRulesPath, 0600) && strpos((string)@file_get_contents($bobRulesPath), 'Rock') === FALSE, $page.$smartPage.(string)@file_get_contents($bobRulesPath));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Drive', 'StorageWhenTaken' => 'keep'),
  array(array('minutes.pdf', 'the minutes of a meeting'), array('song.mp3', 'a song')));
list ($getStatus, $getHeaders, $getPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Vault', 'StorageFolder' => 'Rock in Roll', 'StorageName' => 'minutes.pdf'));
check('an upload a rule matches goes where it says, encrypted & sealed there, & one no rule matches stays where it was uploaded', field($reply, 'Outcome') === 'uploaded'
  && $getPage === 'the minutes of a meeting' && sealedWith(onDisk($bobVault.'/Files/Rock in Roll/minutes.pdf')) === $dataKeyId && !file_exists($bobSpace.'/Files/minutes.pdf')
  && (string)@file_get_contents($bobSpace.'/Files/song.mp3') === 'a song', $page.$getPage);
rewriteInstalled(mustBeInstallFolder($bobSpace.'/Files/agenda.txt'), 'an agenda');
chown($bobSpace.'/Files/agenda.txt', 'www-data');
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'organize', 'StorageLibrary' => 'Drive', 'StorageName' => 'agenda.txt'));
list ($noRuleStatus, $noRuleHeaders, $noRulePage, $noRuleComplaint, $noRuleReply) = storageAsk('bob', array('StorageAction' => 'organize', 'StorageLibrary' => 'Drive', 'StorageName' => 'song.mp3'));
list ($trashStatus, $trashHeaders, $trashPage, $trashComplaint, $trashReply) = storageAsk('bob', array('StorageAction' => 'trash', 'StorageLibrary' => 'Drive'));
check('organizing a file puts it where its rule says, copied to another library & moved to its own trash, & one no rule matches is left where it is',
  $reply === array('Outcome' => 'organized', 'Library' => 'Vault', 'Folder' => 'Rock in Roll') && !file_exists($bobSpace.'/Files/agenda.txt') && in_array('agenda.txt', entryNames($trashReply), TRUE)
  && field($noRuleReply, 'Outcome') === 'no-rule' && is_file($bobSpace.'/Files/song.mp3'), $page.$noRulePage.$trashPage);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'libraries'));
list ($pageStatus, $pageHeaders, $settingsPage, $pageComplaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => keyFor('bob')));
list ($filesStatus, $filesHeaders, $filesPage, $filesComplaint) = webRequest('POST', '', array('page' => 'files', 'SignInKey' => keyFor('bob')));
check('the libraries say how many rules he has & that his uploads are organized, settings draws the card for his rules, & the Files page draws the bar for what he chooses',
  field($reply, 'Rules') === 1 && field($reply, 'SmartUpload') === TRUE && strpos($settingsPage, "<section class='hrc3-card' id='hrc3OrganizeCard' aria-labelledby='hrc3OrganizeHeading'>") !== FALSE
  && strpos($settingsPage, "<input type='checkbox' id='hrc3SmartUpload' aria-describedby='hrc3SmartUploadNote' disabled>") !== FALSE && strpos($settingsPage, '"extensionsWhat":"Files ending in {extensions}"') !== FALSE
  && strpos($filesPage, "<div class='hrc3-selection' id='hrc3FilesSelection' hidden>") !== FALSE && strpos($filesPage, '"sealedName":"Hidden name"') !== FALSE
  && !phpComplained($settingsPage.$filesPage) && $pageComplaint === '' && $filesComplaint === '', $page.$settingsPage.$filesPage);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'rule-remove', 'StorageRuleIndex' => '0'));
list ($emptyStatus, $emptyHeaders, $emptyPage, $emptyComplaint, $emptyReply) = storageAsk('bob', array('StorageAction' => 'libraries'));
check('& with his rule taken away, nothing he uploads is organized, though he left it on', field($reply, 'Outcome') === 'rule-removed' && field($reply, 'Rules') === array()
  && field($emptyReply, 'Rules') === 0 && field($emptyReply, 'SmartUpload') === FALSE, $page.$emptyPage);

// This server's terms of service & privacy policy, from v1.1.0. Each is a text file an administrator names, which every page offers to
// show in a page of its own, as text, & which a user may be asked to agree to before they sign in.
$documentsFolder = mustBeInstallFolder('/DATA/HRCloud3/Documents');
if (!mkdir($documentsFolder, 0755)) testStop($documentsFolder.' could not be made.');
$termsPath = $documentsFolder.'/terms.txt';
$privacyPath = $documentsFolder.'/privacy.txt';
rewriteInstalled($termsPath, "These are the terms of <b>this</b> server.\nBe kind.\n");
rewriteInstalled($privacyPath, "We keep your files, & nothing else about you.\n");
chmod($termsPath, 0644);
chmod($privacyPath, 0644);
$agreedHash = hash('sha256', 'terms:'.hash('sha256', "These are the terms of <b>this</b> server.\nBe kind.\n").'|privacy:'.hash('sha256', "We keep your files, & nothing else about you.\n"));
if (substr_count($mineConfig, "\$TermsOfServiceFile = '';") !== 1 or substr_count($mineConfig, "\$PrivacyPolicyFile = '';") !== 1 or substr_count($mineConfig, "\$RequireAgreement = FALSE;") !== 1)
  testStop('The installed config.php does not name the documents as HRCloud3 ships them.');
$documentsConfig = str_replace(array("\$TermsOfServiceFile = '';", "\$PrivacyPolicyFile = '';"), array("\$TermsOfServiceFile = '".$termsPath."';", "\$PrivacyPolicyFile = '".$privacyPath."';"), $mineConfig);
rewriteInstalled($configPath, $documentsConfig);
list ($status, $headers, $page, $complaint) = webRequest('GET', '', array());
list ($termsStatus, $termsHeaders, $termsPage, $termsComplaint) = webRequest('POST', '', array('SignInAction' => 'page', 'SignInPage' => 'terms'));
list ($privacyStatus, $privacyHeaders, $privacyPage, $privacyComplaint) = webRequest('POST', '', array('SignInAction' => 'page', 'SignInPage' => 'privacy', 'SignInKey' => keyFor('bob')));
check('every page offers both, each in a form of its own that opens it in a new tab, & each is shown alone, as text, to a visitor & to a user signed in alike',
  strpos($page, "<form id='hrc3DocumentTerms' class='hrc3-footer-form'") !== FALSE && strpos($page, "<form id='hrc3DocumentPrivacy' class='hrc3-footer-form'") !== FALSE
  && strpos($page, "method='post' target='_blank'>") !== FALSE && strpos($page, "name='SignInAgreement' value='".$agreedHash."'") !== FALSE && strpos($page, 'data-hrc3-agreement hidden') !== FALSE
  && strpos($termsPage, '<title>Terms of Service - HRCloud3</title>') !== FALSE && strpos($termsPage, 'These are the terms of &lt;b&gt;this&lt;/b&gt; server.'."\n".'Be kind.') !== FALSE
  && strpos($termsPage, "data-hrc3-signin='signin'") === FALSE && strpos($privacyPage, '<title>Privacy Policy - HRCloud3</title>') !== FALSE
  && strpos($privacyPage, 'We keep your files, &amp; nothing else about you.') !== FALSE && $complaint.$termsComplaint.$privacyComplaint === '' && !phpComplained($page.$termsPage.$privacyPage),
  $page.$termsPage.$privacyPage);
list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v says both are offered, & that nobody is asked to agree to them yet', strpos($said, '  '.str_pad('Documents', 28).'Terms of service offered, privacy policy offered'."\n") !== FALSE
  && $failedIn($said) === $failedBefore, $said);
$agreeingConfig = str_replace("\$RequireAgreement = FALSE;", "\$RequireAgreement = TRUE;", $documentsConfig);
rewriteInstalled($configPath, $agreeingConfig);
// Each sign in here comes from an address of its own, because the suite's own address has failed often enough before now to be held to
// --Sign In Attempt Limit--.
function signInFrom($fields) {
  return webExchange('POST', '', 'application/x-www-form-urlencoded', http_build_query(array_merge(array('SignInAction' => 'signin', 'SignInUsername' => 'bob'), $fields)),
    array('REMOTE_ADDR=192.0.2.13'), array()); }
list ($status, $headers, $page, $complaint) = signInFrom(array('SignInPassword' => 'not his password'));
list ($needStatus, $needHeaders, $needPage, $needComplaint) = signInFrom(array('SignInPassword' => $bobPasswordNow));
list ($oldStatus, $oldHeaders, $oldPage, $oldComplaint) = signInFrom(array('SignInPassword' => $bobPasswordNow, 'SignInAgreement' => str_repeat('a', 64)));
list ($agreeStatus, $agreeHeaders, $agreePage, $agreeComplaint) = signInFrom(array('SignInPassword' => $bobPasswordNow, 'SignInAgreement' => $agreedHash));
$bobAccounts = glob('/DATA/HRCloud3/Accounts/Users/*.php');
$bobAgreed = FALSE;
foreach ((array)$bobAccounts as $accountPath) { $accountRecord = json_decode(substr((string)file_get_contents($accountPath), strpos((string)file_get_contents($accountPath), "\n") + 1), TRUE);
  if (is_array($accountRecord) && ($accountRecord['Username'] ?? '') === 'bob') $bobAgreed = $accountRecord['Agreed'] ?? FALSE; }
check('where an administrator requires it, bob must agree before he is signed in, which only his password learns, & agreeing to the documents as they are signs him in & is kept',
  outcomeIn($page) === 'credentials-wrong' && strpos($page, 'Agreement') === FALSE && outcomeIn($needPage) === 'agreement-needed' && strpos($needPage, '"Agreement":"'.$agreedHash.'"') !== FALSE
  && keyIn($needPage) === '' && outcomeIn($oldPage) === 'agreement-changed' && outcomeIn($agreePage) === 'signed-in' && keyIn($agreePage) !== '' && is_array($bobAgreed)
  && ($bobAgreed['terms'] ?? '') === hash('sha256', "These are the terms of <b>this</b> server.\nBe kind.\n") && $needComplaint.$agreeComplaint === '', $page.$needPage.$oldPage.$agreePage.json_encode($bobAgreed));
list ($status, $said) = hrcloud3($installed, array('-v'));
rewriteInstalled($termsPath, "These are the new terms of this server.\n");
list ($changedStatus, $changedHeaders, $changedPage) = signInFrom(array('SignInPassword' => $bobPasswordNow, 'SignInAgreement' => $agreedHash));
check('-v says a user must agree, & again once either changes, & once the terms change, he agrees again', strpos($said, '  '.str_pad('Documents', 28)
  .'Terms of service offered, privacy policy offered, & a user must agree again once either changes'."\n") !== FALSE && outcomeIn($changedPage) === 'agreement-changed'
  && strpos($changedPage, '"Agreement":"'.hash('sha256', 'terms:'.hash('sha256', "These are the new terms of this server.\n").'|privacy:'.hash('sha256', "We keep your files, & nothing else about you.\n")).'"') !== FALSE,
  $said.$changedPage);
chmod($termsPath, 0600);
list ($status, $said) = hrcloud3($installed, array('-v'));
list ($pageStatus, $pageHeaders, $page, $complaint) = webRequest('GET', '', array());
chmod($termsPath, 0644);
check('terms the web server account cannot read are not offered, which -v fails & a page warns of', strpos($said, '  '.str_pad('Documents', 28)
  .'FAILED, the terms of service cannot be read, privacy policy offered, & a user must agree again once either changes'."\n") !== FALSE && $failedIn($said) === $failedBefore + 1
  && strpos($page, 'hrc3DocumentTerms') === FALSE && strpos($page, 'hrc3DocumentPrivacy') !== FALSE
  && webLogSays(array('The terms of service, at '.$termsPath.', is not a regular file of 1 byte to 256 KiB of UTF-8 text the web server account can read')),
  $said.webLogLinesWith('The terms of service, at '));
rewriteInstalled($configPath, $mineConfig);
signInFor('bob', $bobPasswordNow);
// A config.php from v1.0.5 names no document, which --config --repair adds, each at its default, & raises its version.
$agreementStart = strpos($shippedConfig, "// / ------------------------------\n// / ---Agreement Information---\n");
$agreementEnd = strpos($shippedConfig, "\$RequireAgreementAgain = TRUE;\n// / ------------------------------\n");
if ($agreementStart === FALSE or $agreementEnd === FALSE) testStop('The installed config.php has no Agreement Information as HRCloud3 ships it.');
$olderAgreementConfig = str_replace("\$ConfigVersion = 'v".$configVersion."';", "\$ConfigVersion = 'v1.0.4';",
  substr($shippedConfig, 0, $agreementStart).substr($shippedConfig, $agreementEnd + strlen("\$RequireAgreementAgain = TRUE;\n// / ------------------------------\n")));
rewriteInstalled($configPath, $olderAgreementConfig);
list ($olderStatus, $olderSaid) = hrcloud3($installed, array('-v'));
list ($repairStatus, $repairSaid) = hrcloud3($installed, array('--config', '--repair', '-y'));
$repairedConfig = (string)file_get_contents($configPath);
rewriteInstalled($configPath, $mineConfig);
check('a config.php from v1.0.5 is refused for want of the documents, & --config --repair adds all four, at their defaults, & raises its version', $olderStatus !== 0
  && strpos($olderSaid, 'Missing Variables: ') !== FALSE && strpos($olderSaid, 'TermsOfServiceFile') !== FALSE && $repairStatus === 0
  && substr_count($repairedConfig, "\n\$TermsOfServiceFile = '';\n") === 1 && substr_count($repairedConfig, "\n\$RequireAgreementAgain = TRUE;\n") === 1
  && strpos($repairedConfig, "\$ConfigVersion = 'v".$configVersion."';") !== FALSE && !phpComplained($olderSaid.$repairSaid), $olderSaid.$repairSaid);
check('no request made PHP complain while HRAI answered, files were organized & documents were agreed to', $storageComplaints === array(), implode("\n", $storageComplaints));


// Part 14. Compression, from v1.1.1. Packed compresses what it keeps encrypted, & Choice lets each user choose, as config.php says in the copy
// in memory, beside Vault & Mine, where they stay until the accounts are removed. What bob uploads to each is written compressed where it
// should be, & is read back & copied whole & by range, & --storage --encrypt compresses what it encrypts in Packed.
$packedFolder = $librariesFolder.'/Packed';
$choiceFolder = $librariesFolder.'/Choice';
$bobPacked = $packedFolder.'/'.$bobFolder;
$bobChoice = $choiceFolder.'/'.$bobFolder;
$mineLine = "  'Mine' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user'),\n";
$packedConfig = str_replace($mineLine, $mineLine."  'Packed' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'Compression' => 'on'),\n"
  ."  'Choice' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install', 'Compression' => 'offered'),\n", $mineConfig);
if (substr_count($mineConfig, $mineLine) !== 1 or $packedConfig === $mineConfig) testStop('The config.php Part 11 wrote does not list Mine as it wrote it.');
rewriteInstalled($configPath, $packedConfig);
list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v says Packed compresses its files as they are written, & each user of Choice may have theirs compressed, & fails nothing more',
  strpos($said, '  '.str_pad('Packed', 28).'OK, personal, encrypted, its names sealed, its files compressed as they are written, made on first use at /DATA/HRCloud3/Libraries/Packed, on the disk its data key is on'."\n") !== FALSE
  && strpos($said, '  '.str_pad('Choice', 28).'OK, personal, encrypted, its names sealed, each user may have their files compressed as they are written, made on first use at /DATA/HRCloud3/Libraries/Choice, on the disk its data key is on'."\n") !== FALSE
  && $failedIn($said) === $failedBefore && !phpComplained($said), $said);
$ledgerText = str_repeat("A report line that says the same thing again, as reports do.\n", 4000);
$ledgerChunks = intdiv(strlen($ledgerText) + 65535, 65536);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Packed', 'StorageWhenTaken' => 'keep'),
  array(array('ledger.txt', $ledgerText), array('photo.jpg', $ledgerText), array('note.txt', 'short')));
$storedLedger = (string)@file_get_contents(onDisk($bobPacked.'/Files/ledger.txt'));
$storedPhoto = (string)@file_get_contents(onDisk($bobPacked.'/Files/photo.jpg'));
$storedNote = (string)@file_get_contents(onDisk($bobPacked.'/Files/note.txt'));
check('what bob uploads to Packed is written compressed, at the second version of the format, but a photo, which is never tried, & a file too short to shrink',
  field($reply, 'Outcome') === 'uploaded' && substr($storedLedger, 0, 12) === "HRPCRYPT\x02\x01\x01\x00" && substr($storedLedger, -16) === 'HRPINDEX'.pack('P', $ledgerChunks)
  && strlen($storedLedger) < 20000 && strpos($storedLedger, 'report line') === FALSE && substr($storedPhoto, 0, 12) === "HRPCRYPT\x01\x01\x00\x00"
  && strlen($storedPhoto) === 128 + strlen($ledgerText) + 16 * $ledgerChunks && substr($storedNote, 0, 9) === "HRPCRYPT\x01" && strlen($storedNote) === 128 + 5 + 16
  && webOwns(onDisk($bobPacked.'/Files/ledger.txt'), 0600) && namesIn($bobPacked.'/Incoming') === array() && count(preg_grep('/ledger|photo|note/', unsealedNamesBeneath($bobPacked))) === 0,
  $page.implode(' ', namesBeneath($bobPacked)));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'list', 'StorageLibrary' => 'Packed'));
$packedSizes = array();
foreach ((array)field($reply, 'Entries') as $packedEntry) $packedSizes[(string)field($packedEntry, 'Name')] = field($packedEntry, 'Size');
check('a listing gives each the size that was uploaded, compressed or not', $packedSizes === array('ledger.txt' => strlen($ledgerText), 'note.txt' => 5, 'photo.jpg' => strlen($ledgerText)), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Packed', 'StorageName' => 'ledger.txt'));
check('a file written compressed is downloaded whole, as it was uploaded, with its length', $status === 200 && $page === $ledgerText
  && strpos($headers, 'Content-Length: '.strlen($ledgerText)) !== FALSE && $complaint === '', $headers);
$packedRanges = array();
foreach (array(array('bytes=65530-65545', 65530, 16), array('bytes=0-0', 0, 1), array('bytes=-7', strlen($ledgerText) - 7, 7), array('bytes=131070-196610', 131070, 65541)) as $rangeCase) {
  list ($status, $headers, $page) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Packed', 'StorageName' => 'ledger.txt'), array(), array('HTTP_RANGE='.$rangeCase[0]));
  if ($status !== 206 or $page !== substr($ledgerText, $rangeCase[1], $rangeCase[2]) or strpos($headers, 'Content-Length: '.$rangeCase[2]) === FALSE) $packedRanges[] = $rangeCase[0].' '.$status.' '.strlen($page); }
check('& by range, within a chunk, across the end of one & of the last, which its index finds', $packedRanges === array(), implode(', ', $packedRanges));
$storedLedgerPath = mustBeInstallFolder(onDisk($bobPacked.'/Files/ledger.txt'));
rewriteInstalled($storedLedgerPath, substr_replace($storedLedger, chr(ord($storedLedger[strlen($storedLedger) - 17]) ^ 1), strlen($storedLedger) - 17, 1));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Packed', 'StorageName' => 'ledger.txt'));
check('one whose index was changed sends nothing, & the log says it is damaged', field($reply, 'Outcome') === 'unavailable' && strpos($page, 'report line') === FALSE
  && webLogSays(array('/Files/'.basename($storedLedgerPath).' is damaged, so it could not be read.')), $page);
rewriteInstalled($storedLedgerPath, $storedLedger);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'copy', 'StorageLibrary' => 'Packed', 'StorageName' => 'ledger.txt', 'StorageDestinationLibrary' => 'Drive',
  'StorageDestinationFolder' => '', 'StorageWhenTaken' => 'keep'));
list ($backStatus, $backHeaders, $backPage, $backComplaint, $backReply) = storageAsk('bob', array('StorageAction' => 'copy', 'StorageLibrary' => 'Drive', 'StorageName' => 'ledger.txt',
  'StorageDestinationLibrary' => 'Packed', 'StorageDestinationFolder' => '', 'StorageWhenTaken' => 'keep'));
check('copied out into Drive it is decrypted whole on the way, & copied back in it is compressed again as it is encrypted', field($reply, 'Outcome') === 'copied'
  && (string)@file_get_contents($bobSpace.'/Files/ledger.txt') === $ledgerText && field($backReply, 'Outcome') === 'copied' && field($backReply, 'Name') === 'ledger (2).txt'
  && substr((string)@file_get_contents(onDisk($bobPacked.'/Files/ledger (2).txt')), 0, 9) === "HRPCRYPT\x02", $page.$backPage);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'libraries'));
check('the libraries tell bob that what he writes to Packed is compressed, & that Choice offers it & he has not chosen it', strpos($page,
  '{"Name":"Packed","Kind":"personal","Writable":true,"Purgeable":true,"Level":"install","Levels":[],"Compression":"on","Compresses":true,"CompressChosen":false}') !== FALSE && strpos($page,
  '{"Name":"Choice","Kind":"personal","Writable":true,"Purgeable":true,"Level":"install","Levels":[],"Compression":"offered","Compresses":false,"CompressChosen":false}') !== FALSE, $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Choice', 'StorageWhenTaken' => 'keep'), array(array('before.txt', $ledgerText)));
$beforeChoice = (string)@file_get_contents(onDisk($bobChoice.'/Files/before.txt'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'compress', 'StorageLibrary' => 'Choice', 'StorageCompress' => 'on'));
check('until he chooses it, what he uploads to Choice is not compressed, & what he chooses is kept in his space\'s own folder, beside its level', substr($beforeChoice, 0, 9) === "HRPCRYPT\x01"
  && field($reply, 'Outcome') === 'compression-set' && field($reply, 'Chosen') === 'on' && field($reply, 'Compresses') === TRUE && (string)@file_get_contents($bobChoice.'/Compression') === "on\n"
  && webOwns($bobChoice.'/Compression', 0600), $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'upload', 'StorageLibrary' => 'Choice', 'StorageWhenTaken' => 'keep'), array(array('after.txt', $ledgerText)));
list ($getStatus, $getHeaders, $getPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Choice', 'StorageName' => 'after.txt'));
list ($listStatus, $listHeaders, $listPage) = storageAsk('bob', array('StorageAction' => 'libraries'));
check('& what he uploads after is compressed, what was there already is left as it was, & the libraries say he chose it',
  substr((string)@file_get_contents(onDisk($bobChoice.'/Files/after.txt')), 0, 9) === "HRPCRYPT\x02" && (string)@file_get_contents(onDisk($bobChoice.'/Files/before.txt')) === $beforeChoice
  && $getPage === $ledgerText && strpos($listPage, '"Name":"Choice","Kind":"personal","Writable":true,"Purgeable":true,"Level":"install","Levels":[],"Compression":"offered","Compresses":true,"CompressChosen":true}') !== FALSE,
  $page.$getPage.$listPage);
list ($status, $headers, $page, $complaint, $offReply) = storageAsk('bob', array('StorageAction' => 'compress', 'StorageLibrary' => 'Choice', 'StorageCompress' => 'off'));
list ($status, $headers, $page, $complaint, $packedReply) = storageAsk('bob', array('StorageAction' => 'compress', 'StorageLibrary' => 'Packed', 'StorageCompress' => 'off'));
list ($status, $headers, $page, $complaint, $wrongReply) = storageAsk('bob', array('StorageAction' => 'compress', 'StorageLibrary' => 'Choice', 'StorageCompress' => 'yes'));
check('he turns it off again, & a library that does not offer it, or a choice that is neither on nor off, is refused & changes nothing', field($offReply, 'Outcome') === 'compression-set'
  && field($offReply, 'Compresses') === FALSE && field($packedReply, 'Outcome') === 'compression-refused' && field($wrongReply, 'Outcome') === 'compression-refused'
  && (string)@file_get_contents($bobChoice.'/Compression') === "off\n", json_encode(array($offReply, $packedReply, $wrongReply)));
$plainPacked = mustBeInstallFolder($bobPacked.'/Files/plain-log.txt');
rewriteInstalled($plainPacked, $ledgerText);
chown($plainPacked, 'www-data');
chmod($plainPacked, 0600);
list ($status, $said) = hrcloud3($installed, array('--storage', '--encrypt', 'Packed', '-y'));
list ($getStatus, $getHeaders, $getPage) = storageAsk('bob', array('StorageAction' => 'download', 'StorageLibrary' => 'Packed', 'StorageName' => 'plain-log.txt'));
check('--storage --encrypt compresses what it encrypts in Packed, which is sent as it was', $status === 0
  && preg_match('/^  Packed {22}1 file\(s\) encrypted, 4 already were, 1 name\(s\) sealed, 0 failed$/m', $said) === 1 && !file_exists($plainPacked)
  && substr((string)@file_get_contents(onDisk($plainPacked)), 0, 9) === "HRPCRYPT\x02" && $getPage === $ledgerText && !phpComplained($said), $said.$getPage);
// A config.php from v1.1.0 names no --Require Current Dependency Approvals--, which --config --repair adds, at its default, & raises its version.
$approvalsStart = strpos($shippedConfig, "// /  --Require Current Dependency Approvals--\n");
$approvalsEnd = strpos($shippedConfig, "\$RequireCurrentDependencyApprovals = FALSE;\n");
if ($approvalsStart === FALSE or $approvalsEnd === FALSE or $approvalsEnd < $approvalsStart) testStop('The installed config.php does not set --Require Current Dependency Approvals-- as HRCloud3 ships it.');
$olderApprovalsConfig = str_replace("\$ConfigVersion = 'v".$configVersion."';", "\$ConfigVersion = 'v1.1.0';",
  substr($shippedConfig, 0, $approvalsStart).substr($shippedConfig, $approvalsEnd + strlen("\$RequireCurrentDependencyApprovals = FALSE;\n")));
rewriteInstalled($configPath, $olderApprovalsConfig);
list ($olderStatus, $olderSaid) = hrcloud3($installed, array('-v'));
list ($repairStatus, $repairSaid) = hrcloud3($installed, array('--config', '--repair', '-y'));
$repairedConfig = (string)file_get_contents($configPath);
rewriteInstalled($configPath, $packedConfig);
check('a config.php from v1.1.0 is refused for want of --Require Current Dependency Approvals--, & --config --repair adds it, at FALSE, & raises its version', $olderStatus !== 0
  && strpos($olderSaid, 'Missing Variables: ') !== FALSE && strpos($olderSaid, 'RequireCurrentDependencyApprovals') !== FALSE && $repairStatus === 0
  && substr_count($repairedConfig, "\n\$RequireCurrentDependencyApprovals = FALSE;\n") === 1 && strpos($repairedConfig, "\$ConfigVersion = 'v".$configVersion."';") !== FALSE
  && !phpComplained($olderSaid.$repairSaid), $olderSaid.$repairSaid);
check('no request made PHP complain while files were compressed', $storageComplaints === array(), implode("\n", $storageComplaints));


// Part 15. The Admin page, from v1.1.2. It is drawn for an administrator & for nobody else, & shows what this server runs, every account,
// every library & the newest warnings. Her page changes an account through the loader, as HRC3-Admin.js sends each change, with her
// password each time. carol registers while registration is opened in the copy in memory, is confirmed by alice rather than by the code
// mailed to her, & is removed before the accounts are.
// Sends one of the Engine's account actions through the loader with a user's key, as HRC3-Admin.js sends one, from an address of its own,
// so a wrong password it sends is counted against nothing the parts before counted against. Gives back everything that was answered &
// the reply read out of it, or NULL where there is none.
function accountAsk($username, $fields) {
  list ($status, $headers, $page, $complaint) = webExchange('POST', '', 'application/x-www-form-urlencoded', http_build_query(array_merge(array('SignInKey' => keyFor($username)), $fields)),
    array('REMOTE_ADDR=192.0.2.15'), array());
  $lines = explode("\n", trim($page));
  $reply = json_decode((string)end($lines), TRUE);
  return array($page.$complaint, (is_array($reply) && isset($reply['SignIn']) && is_array($reply['SignIn'])) ? $reply['SignIn'] : NULL); }
// Says whether what was answered carries the policies that keep a page out of the reach of a page of another site, from a tab by
// Cross-Origin-Opener-Policy & from a frame, from v1.1.2, by Content-Security-Policy frame-ancestors 'self' & X-Frame-Options SAMEORIGIN.
function framingHeld($headers) {
  return preg_match("/^Content-Security-Policy: frame-ancestors 'self'\r?$/mi", $headers) === 1 && preg_match('/^X-Frame-Options: SAMEORIGIN\r?$/mi', $headers) === 1
    && preg_match('/^Cross-Origin-Opener-Policy: same-origin\r?$/mi', $headers) === 1; }
// The row the Admin page draws for an account, from its start to its end, or an empty string.
function adminRowOf($page, $username) {
  return (preg_match("#<tr data-hrc3-account='".preg_quote($username, '#')."' data-hrc3-state='[a-z]+'>.*?</tr>#s", $page, $rowMatch) === 1) ? $rowMatch[0] : ''; }
// The changes a row of the Admin page offers, as buttons that are not hidden, in order.
function offeredIn($adminRow) {
  preg_match_all("#<button type='button' class='[^']*' data-hrc3-change='([a-z]+)' aria-describedby='[A-Za-z0-9]+'( hidden)?>#", $adminRow, $buttonMatches, PREG_SET_ORDER);
  $offered = array();
  foreach ($buttonMatches as $buttonMatch) if (!isset($buttonMatch[2]) or $buttonMatch[2] === '') $offered[] = $buttonMatch[1];
  return $offered; }
signInFor('alice', $aliceNowPassword);
signInFor('bob', $bobPasswordNow);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'admin', 'SignInKey' => keyFor('bob')));
preg_match_all("/data-hrc3-go='([a-z]+)'/", $page, $bobTaskbar);
check('bob, who is not an administrator, asking for the Admin page is drawn home, & his taskbar offers no Admin', $status === 200 && strpos($page, '<title>Home - HRCloud3</title>') !== FALSE
  && $bobTaskbar[1] === array('home', 'apps', 'files', 'settings') && strpos($page, 'hrc3AdminAccounts') === FALSE && $complaint === '' && !phpComplained($page), $page.$complaint);
$bobHeaders = $headers;
list ($status, $headers, $page, $complaint, $bobGo) = assistantAsk('bob', 'open admin');
list ($status, $headers, $page, $complaint, $aliceGo) = assistantAsk('alice', 'open the admin page');
check('HRAI opens the Admin page for alice, & never for bob', field($aliceGo, 'Outcome') === 'go' && field($aliceGo, 'Page') === 'admin' && field($bobGo, 'Outcome') !== 'go',
  json_encode(array($aliceGo, $bobGo)));
list ($pageSaid, $bobAsks) = accountAsk('bob', array('SignInAction' => 'account-disable', 'SignInPassword' => $bobPasswordNow, 'SignInAccount' => 'alice'));
check('bob\'s page asking to disable alice is answered admin-only, & she is not', field($bobAsks, 'Outcome') === 'admin-only' && !isset($bobAsks['Account']) && !phpComplained($pageSaid), $pageSaid);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'admin', 'SignInKey' => keyFor('alice')));
$aliceRow = adminRowOf($page, 'alice');
$bobRow = adminRowOf($page, 'bob');
check('alice is drawn the Admin page, last in her taskbar, with HRCloud3\'s version, the Engine\'s & the kernel\'s, & how accounts are kept here', $status === 200
  && strpos($page, '<title>Admin - HRCloud3</title>') !== FALSE && strpos($page, "<h1 class='hrc3-page-heading'>Administration</h1>") !== FALSE
  && strpos($page, "data-hrc3-go='admin' aria-current='page'") !== FALSE && strpos($page, "<dd dir='ltr'>v".$release.'</dd>') !== FALSE
  && strpos($page, "<dd dir='ltr'>v".$componentVersions['Engine'].'</dd>') !== FALSE && strpos($page, "<dd dir='ltr'>v".$componentVersions['Kernel'].'</dd>') !== FALSE
  && strpos($page, '<dd>Only made at the command line</dd>') !== FALSE && strpos($page, '<dd>Must sign in</dd>') !== FALSE && strpos($page, '<dd>Each user may make one</dd>') !== FALSE
  && $complaint === '' && !phpComplained($page), $page.$complaint);
check('every page is sent with a policy that keeps it out of a frame of a page of another site, beside its opener policy, bob\'s Home & alice\'s Admin page alike',
  framingHeld($bobHeaders) && framingHeld($headers), $bobHeaders."\n".$headers);
$earlyFolder = makeFolder(scratchPath('early'), 0755);
$earlyFile = writeScratchFile($earlyFolder.'/early.php', "<?php echo 'written early';\n", 0644);
list ($earlyStatus, $earlyHeaders, $earlyPage, $earlyComplaint) = webExchange('GET', '', '', '', array(), array('auto_prepend_file='.$earlyFile, 'output_buffering=0'));
check('a page something was written before is sent with neither policy, & a warning says so of each', strpos($earlyPage, 'written early') === 0
  && stripos($earlyHeaders, 'frame-ancestors') === FALSE && stripos($earlyHeaders, 'X-Frame-Options') === FALSE && stripos($earlyHeaders, 'Cross-Origin-Opener-Policy') === FALSE
  && strpos(webLogLinesWith('This page was sent without a policy that keeps it out of a frame of another site, because something was written before its headers.'), 'WARNING!!!') !== FALSE
  && strpos(webLogLinesWith('This page was sent without Cross-Origin-Opener-Policy, because something was written before its headers.'), 'WARNING!!!') !== FALSE,
  $earlyHeaders."\n".substr($earlyPage, 0, 300));
check('every account is a row, alice\'s marked hers & an administrator\'s, changed only at the command line, & bob\'s offering to disable him or sign him out everywhere',
  $aliceRow !== '' && strpos($aliceRow, "<span class='hrc3-note'>(you)</span>") !== FALSE && strpos($aliceRow, "<span class='hrc3-badge'>Administrator</span>") !== FALSE
  && strpos($aliceRow, 'At the command line') !== FALSE && strpos($aliceRow, 'data-hrc3-change') === FALSE && $bobRow !== '' && strpos($bobRow, "data-hrc3-state='active'") !== FALSE
  && offeredIn($bobRow) === array('disable', 'signout') && strpos($bobRow, '<td data-hrc3-state-words>Active</td>') !== FALSE && strpos($bobRow, 'bob@example.com') !== FALSE
  && strpos($bobRow, 'Cannot be read') === FALSE && strpos($page, '$argon2') === FALSE, $aliceRow.$bobRow);
check('every library is a row, saying who sees it, who adds to it, how it is encrypted & compressed, & that each is in the data location',
  preg_match("#<th scope='row'>Shared</th>\s*<td>Everybody</td>\s*<td>Administrators</td>\s*<td>Not encrypted</td>\s*<td>Off</td>\s*<td>The data location</td>#", $page) === 1
  && preg_match("#<th scope='row'>Mine</th>\s*<td>Each user sees their own</td>\s*<td>Its owner</td>\s*<td>Each user&\#039;s own key</td>\s*<td>Off</td>#", $page) === 1
  && preg_match("#<th scope='row'>Packed</th>\s*<td>Each user sees their own</td>\s*<td>Its owner</td>\s*<td>The server&\#039;s key</td>\s*<td>On</td>#", $page) === 1
  && preg_match("#<th scope='row'>Choice</th>\s*<td>Each user sees their own</td>\s*<td>Its owner</td>\s*<td>The server&\#039;s key</td>\s*<td>Each user chooses</td>#", $page) === 1
  && strpos($page, "data-hrc3-bytes='1073741824'") !== FALSE && substr_count($page, 'data-hrc3-bytes=') === 3
  && preg_match("#aria-labelledby='hrc3AdminLibrariesHeading'>(.*?)</section>#s", $page, $librariesCard) === 1 && strpos($librariesCard[1], '/DATA') === FALSE, $page);
preg_match("#<ol class='hrc3-admin-log'>\s*<li class='hrc3-admin-log-([a-z]+)'>(.*?)</li>#s", $page, $firstWarning);
check('the newest warning is the first, & is the one bob\'s page caused a moment ago, written as text', ($firstWarning[1] ?? '') === 'warning'
  && strpos((string)($firstWarning[2] ?? ''), htmlspecialchars('The account bob is not an administrator\'s, & its page asked for what only an administrator may do. It was refused.', ENT_QUOTES, 'UTF-8')) !== FALSE,
  json_encode($firstWarning));
check('the page links its own script, which is in the hosted location, & asks for a password in a dialog that carries alice\'s name for a password manager & sends nothing itself',
  preg_match("#<script src='(UI/Default/Resources/JS/HRC3-Admin\.js)\?v=[0-9]+'></script>#", $page, $adminScript) === 1 && is_file($hosted.'/'.$adminScript[1])
  && strpos($page, "<form class='hrc3-form' id='hrc3AdminDialogForm' action='about:blank'>") !== FALSE && strpos($page, "<input type='text' autocomplete='username' value='alice' hidden>") !== FALSE
  && strpos($page, "<input type='password' id='hrc3AdminPassword' autocomplete='current-password' maxlength='1024' required>") !== FALSE, $page);
$adminLine = 'Built the admin page with the Page Core '.$componentVersions['PageCore'].' for HRCloud3 '.$release.'. Interface Default '.$interfaceVersion.', language en '.$languageVersion.', color blue. Components: '
  .$builtFrom('header.php', 'header.php').', '.$builtFrom('taskbar.php', 'taskbar.php').', '.$builtFrom('adminGui.php', 'adminGui.php').', '.$builtFrom('footer.php', 'footer.php');
check('& it is logged with every file it was built from, as every page is', webLogSays(array($adminLine)), 'expected '.$adminLine."\nlogged ".webLogLinesWith('Built the admin page'));
list ($pageSaid, $wrongAsk) = accountAsk('alice', array('SignInAction' => 'account-disable', 'SignInPassword' => 'not her password', 'SignInAccount' => 'bob'));
list ($listStatus, $listSaid) = hrcloud3($installed, array('--account', '--list'));
check('her wrong password disables nobody', field($wrongAsk, 'Outcome') === 'credentials-wrong' && preg_match('/bob.*disabled/i', $listSaid) === 0, $pageSaid.$listSaid);
$bobHeldKey = (string)$storageKeys['bob']['Key'];
list ($pageSaid, $disableAsk) = accountAsk('alice', array('SignInAction' => 'account-disable', 'SignInPassword' => $aliceNowPassword, 'SignInAccount' => 'bob'));
list ($listStatus, $listSaid) = hrcloud3($installed, array('--account', '--list'));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => $bobHeldKey));
list ($status, $headers, $signInPage, $complaint) = webRequest('POST', '', array('SignInAction' => 'signin', 'SignInUsername' => 'bob', 'SignInPassword' => $bobPasswordNow));
check('with her password her page disables bob, whose page is signed out at once & who cannot sign in, & the reply shows him disabled & holds nothing else of his', field($disableAsk, 'Outcome') === 'account-disabled'
  && field(field($disableAsk, 'Account'), 'State') === 'disabled' && field(field($disableAsk, 'Account'), 'Username') === 'bob' && preg_match('/bob.*disabled/i', $listSaid) === 1
  && strpos($page, '<title>Sign in - HRCloud3</title>') !== FALSE && outcomeIn($signInPage) === 'disabled' && strpos($pageSaid, '$argon2') === FALSE
  && webLogSays(array('WARNING!!! ', 'The account bob was changed by the administrator alice on a page: disable.')), $pageSaid.$listSaid.$signInPage);
list ($pageSaid, $enableAsk) = accountAsk('alice', array('SignInAction' => 'account-enable', 'SignInPassword' => $aliceNowPassword, 'SignInAccount' => 'bob'));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => $bobHeldKey));
$bobNewKey = signInFor('bob', $bobPasswordNow);
check('enabling him lets him sign in again, & the page he was signed out of stays signed out', field($enableAsk, 'Outcome') === 'account-enabled' && field(field($enableAsk, 'Account'), 'State') === 'active'
  && strpos($page, '<title>Sign in - HRCloud3</title>') !== FALSE && $bobNewKey !== '', $pageSaid.$page);
list ($pageSaid, $signOutAsk) = accountAsk('alice', array('SignInAction' => 'account-signout', 'SignInPassword' => $aliceNowPassword, 'SignInAccount' => 'bob'));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'settings', 'SignInKey' => $bobNewKey));
check('signing him out everywhere ends the sign in he had just made', field($signOutAsk, 'Outcome') === 'account-signed-out' && strpos($page, '<title>Sign in - HRCloud3</title>') !== FALSE, $pageSaid.$page);
hrcloud3($installed, array('--account', '--admin', 'bob'));
list ($pageSaid, $adminAsk) = accountAsk('alice', array('SignInAction' => 'account-disable', 'SignInPassword' => $aliceNowPassword, 'SignInAccount' => 'bob'));
hrcloud3($installed, array('--account', '--user', 'bob'));
list ($pageSaid, $selfAsk) = accountAsk('alice', array('SignInAction' => 'account-disable', 'SignInPassword' => $aliceNowPassword, 'SignInAccount' => 'alice'));
list ($pageSaid, $nobodyAsk) = accountAsk('alice', array('SignInAction' => 'account-disable', 'SignInPassword' => $aliceNowPassword, 'SignInAccount' => 'nobody'));
list ($listStatus, $listSaid) = hrcloud3($installed, array('--account', '--list'));
check('another administrator is changed only at the command line, her own account too, & an account that is not there is said to be not there', field($adminAsk, 'Outcome') === 'account-admin'
  && field($selfAsk, 'Outcome') === 'account-self' && field($nobodyAsk, 'Outcome') === 'account-unknown' && preg_match('/(alice|bob).*disabled/i', $listSaid) === 0, json_encode(array($adminAsk, $selfAsk, $nobodyAsk)).$listSaid);
if (substr_count($packedConfig, "\$AllowRegistration = FALSE;") !== 1) testStop('The config.php Part 14 wrote does not close registration, as HRCloud3 ships it.');
rewriteInstalled($configPath, str_replace("\$AllowRegistration = FALSE;", "\$AllowRegistration = TRUE;", $packedConfig));
$carolPassword = 'carols-password-'.bin2hex(random_bytes(4));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'register', 'SignInUsername' => 'carol', 'SignInEmail' => 'carol@example.com', 'SignInPassword' => $carolPassword));
$carolRegistered = outcomeIn($page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('SignInAction' => 'signin', 'SignInUsername' => 'carol', 'SignInPassword' => $carolPassword));
$carolBefore = outcomeIn($page);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'admin', 'SignInKey' => keyFor('alice')));
$carolRow = adminRowOf($page, 'carol');
check('carol registers while registration is open, & cannot sign in until she is confirmed, & the Admin page says so & offers to confirm or disable her', $carolRegistered === 'registered-confirm'
  && $carolBefore === 'unconfirmed' && strpos($carolRow, "data-hrc3-state='unconfirmed'") !== FALSE && offeredIn($carolRow) === array('confirm', 'disable')
  && strpos($carolRow, '<td data-hrc3-state-words>Not confirmed</td>') !== FALSE && strpos($page, '<dd>Anybody can make one</dd>') !== FALSE, $carolRow);
list ($pageSaid, $confirmAsk) = accountAsk('alice', array('SignInAction' => 'account-confirm', 'SignInPassword' => $aliceNowPassword, 'SignInAccount' => 'carol'));
$carolKey = signInFor('carol', $carolPassword);
rewriteInstalled($configPath, $packedConfig);
check('alice confirms her, without the code mailed to her, & she signs in', field($confirmAsk, 'Outcome') === 'account-confirmed' && field(field($confirmAsk, 'Account'), 'State') === 'active'
  && $carolKey !== '', $pageSaid);
list ($status, $said) = hrcloud3($installed, array('--account', '--remove', 'carol', '-y'));
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'admin', 'SignInKey' => keyFor('alice')));
check('--account --remove takes carol away, with her keys, & the Admin page shows alice & bob alone, bob active, & lists each change her page made among the warnings',
  adminRowOf($page, 'carol') === '' && adminRowOf($page, 'alice') !== '' && strpos(adminRowOf($page, 'bob'), "data-hrc3-state='active'") !== FALSE
  && substr_count($page, '<tr data-hrc3-account=') === 2 && strpos($page, 'The account carol was changed by the administrator alice on a page: confirm.') !== FALSE
  && strpos($page, 'The account bob was changed by the administrator alice on a page: signout.') !== FALSE && $complaint === '' && !phpComplained($page), $page);
check('no request made PHP complain while the Admin page was used', $storageComplaints === array(), implode("\n", $storageComplaints));


// Part 16. Apps, from v1.1.4. The App Launcher draws Notes, the app page frames it in a sandbox & keeps its frames on this site, every page
// is kept out of every frame & Notes's page is not, the loader answers each of Notes's files as ABOUT_APPS.txt says, signed in or not, &
// the Storage Core's write action keeps a file under the name a page gives it, new or over one that is there, as Notes keeps each note.
// -v names the App Core & each app. bob signs in again first, because alice signed him out everywhere in Part 15.
signInFor('bob', $bobPasswordNow);
list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v names the App Core, & Notes, which may be served & asks for storage', $status === 0 && strpos($said, '  '.str_pad('App Core', 28).'OK, '.$componentVersions['AppCore']."\n") !== FALSE
  && strpos($said, "Apps\n  Notes                       OK, 1.0.1, Notes, may ask for storage\n") !== FALSE && !phpComplained($said), $said);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'apps', 'SignInKey' => keyFor('bob')));
check('the App Launcher draws a tile for each app, Notes first, with its icon from the loader', $status === 200 && substr_count($page, "class='hrc3-app-tile'") === 3 && strpos($page, "data-hrc3-go='app' data-hrc3-app='Notes'") !== FALSE
  && strpos($page, "src='cloudCore.php?App=Notes&amp;AppFile=icon.svg'") !== FALSE && strpos($page, 'Write notes, kept in your own library.') !== FALSE && strpos($page, 'No app can be opened') === FALSE
  && strpos($page, "data-hrc3-app='Notes'") < strpos($page, "data-hrc3-app='Images'") && strpos($page, "data-hrc3-app='Images'") < strpos($page, "data-hrc3-app='Music'")
  && $complaint === '' && !phpComplained($page), $page);
$launcherHeaders = $headers;
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'app', 'App' => 'Notes', 'SignInKey' => keyFor('bob')));
$appPageHeaders = $headers;
check('the app page frames Notes, sandboxed to its scripts alone, titled for it, & tells its script that bob is signed in', $status === 200 && strpos($page, '<title>Notes - HRCloud3</title>') !== FALSE
  && strpos($page, "<iframe class='hrc3-app-frame' id='hrc3AppFrame' title='Notes' src='cloudCore.php?App=Notes&amp;AppFile=notes.html' sandbox='allow-scripts' referrerpolicy='no-referrer'></iframe>") !== FALSE
  && strpos($page, 'HRC3-Apps.js') !== FALSE && strpos($page, '"signedIn":true') !== FALSE && strpos($page, '"Permissions":["storage"]') !== FALSE && $complaint === '' && !phpComplained($page), $page);
check('& is sent a policy that keeps its frames on this site, beside the one that keeps it out of another site\'s frame', preg_match('/^Content-Security-Policy: frame-src \'self\'\r?$/mi', $headers) === 1
  && preg_match('/^Content-Security-Policy: frame-ancestors \'self\'\r?$/mi', $headers) === 1, $headers);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'app', 'App' => 'Stranger', 'SignInKey' => keyFor('bob')));
check('an app page naming an app that is not there says so, frames nothing & offers the way back to the App Launcher', $status === 200 && strpos($page, 'That app is not here.') !== FALSE
  && strpos($page, '<iframe') === FALSE && strpos($page, "data-hrc3-go='apps'") !== FALSE && preg_match('/^Content-Security-Policy: frame-src/mi', $headers) !== 1, $page);
$framed = array('HTTP_SEC_FETCH_DEST=iframe', 'HTTP_SEC_FETCH_SITE=same-origin');
list ($status, $headers, $page, $complaint) = webExchange('GET', 'App=Notes&AppFile=notes.html', '', '', $framed, array());
check('Notes\'s page, asked for into a frame of this site by a visitor who is not signed in, is sent whole, in a sandbox that runs its own scripts alone, framed by this site alone', $status === 200
  && $page === (string)file_get_contents($installed.'/Resources/Apps/Notes/notes.html') && preg_match('/^Content-Type: text\/html; charset=utf-8\r?$/mi', $headers) === 1
  && preg_match('/^Content-Security-Policy: sandbox allow-scripts; default-src \'none\'; script-src \'self\';.* connect-src \'none\';.* frame-ancestors \'self\'\r?$/mi', $headers) === 1
  && preg_match('/^Content-Security-Policy: frame-ancestors \'self\'\r?$/mi', $headers) === 1 && preg_match('/^X-Content-Type-Options: nosniff\r?$/mi', $headers) === 1 && $complaint === '', $headers);
check('every page HRCloud3 draws is kept out of every frame, its own too, beside the Engine\'s policy, the App Launcher & the app page alike, & Notes\'s page is not',
  preg_match('/^Content-Security-Policy: frame-ancestors \'none\'\r?$/mi', $launcherHeaders) === 1 && preg_match('/^Content-Security-Policy: frame-ancestors \'self\'\r?$/mi', $launcherHeaders) === 1
  && preg_match('/^Content-Security-Policy: frame-ancestors \'none\'\r?$/mi', $appPageHeaders) === 1 && stripos($headers, 'frame-ancestors \'none\'') === FALSE,
  $launcherHeaders."\n".$appPageHeaders."\n".$headers);
list ($status, $headers, $page, $complaint) = webExchange('GET', 'App=Notes&AppFile=notes.html', '', '', array('HTTP_SEC_FETCH_DEST=document', 'HTTP_SEC_FETCH_SITE=none'), array());
list ($bareStatus, $bareHeaders, $barePage, $bareComplaint) = webExchange('GET', 'App=Notes&AppFile=notes.html', '', '', array(), array());
check('& opened in a tab of its own, or by a browser that says nothing of where it is going, it is refused, 403', $status === 403 && $bareStatus === 403
  && $page === "An app's page opens only inside the page that frames it.\n" && $barePage === $page && $complaint === '' && $bareComplaint === '', $status.' '.$page);
list ($status, $headers, $page, $complaint) = webExchange('GET', 'App=Notes&AppFile=notes.js', '', '', array('HTTP_SEC_FETCH_DEST=script', 'HTTP_SEC_FETCH_SITE=cross-site'), array());
list ($climbStatus, $climbHeaders, $climbPage, $climbComplaint) = webExchange('GET', 'App=Notes&AppFile=..%2Fapp.json', '', '', $framed, array());
check('its script is sent as a script, in a sandbox that runs nothing on its own, & a path that climbs is 404', $status === 200 && preg_match('/^Content-Type: text\/javascript; charset=utf-8\r?$/mi', $headers) === 1
  && preg_match('/^Content-Security-Policy: sandbox; default-src \'none\'; frame-ancestors \'none\'\r?$/mi', $headers) === 1 && $page === (string)file_get_contents($installed.'/Resources/Apps/Notes/notes.js')
  && $climbStatus === 404 && $climbPage === "That is not one of this server's apps.\n" && $complaint === '' && $climbComplaint === '', $headers);
foreach (array('Apps' => '', 'Notes' => 'Apps') as $folderName => $parentFolder) list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array('StorageAction' => 'folder', 'StorageLibrary' => 'Drive',
  'StorageFolder' => $parentFolder, 'StorageNewName' => $folderName));
$noteFolder = array('StorageLibrary' => 'Drive', 'StorageFolder' => 'Apps/Notes');
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => 'Shopping.txt', 'StorageWriteMode' => 'new')),
  array(array('upload', 'eggs')));
list ($listStatus, $listHeaders, $listPage, $listComplaint, $listed) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'list')));
list ($readStatus, $readHeaders, $readPage) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'download', 'StorageName' => 'Shopping.txt')));
check('write keeps a new file under the name the page gives, & never the one the browser sent it with', field($reply, 'Outcome') === 'written' && entryNames($listed) === array('Shopping.txt')
  && $readStatus === 200 && $readPage === 'eggs', $page.$listPage);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => 'Shopping.txt', 'StorageWriteMode' => 'new')),
  array(array('upload', 'twice')));
check('a new file where something has the name is refused, exists', field($reply, 'Outcome') === 'exists', $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => 'Shopping.txt', 'StorageWriteMode' => 'over')),
  array(array('upload', 'eggs & milk')));
list ($listStatus, $listHeaders, $listPage, $listComplaint, $listed) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'list')));
list ($readStatus, $readHeaders, $readPage) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'download', 'StorageName' => 'Shopping.txt')));
check('over writes over the file that has the name, whole, & leaves one file by that name', field($reply, 'Outcome') === 'written' && entryNames($listed) === array('Shopping.txt')
  && $readPage === 'eggs & milk' && field(field($listed, 'Entries')[0] ?? array(), 'Size') === 11, $page.$listPage);
$refusals = array();
foreach (array('missing' => array(array_merge($noteFolder, array('StorageName' => 'Nothing.txt', 'StorageWriteMode' => 'over')), array(array('upload', 'x'))),
  'a folder' => array(array('StorageLibrary' => 'Drive', 'StorageFolder' => '', 'StorageName' => 'Apps', 'StorageWriteMode' => 'over'), array(array('upload', 'x'))),
  'no mode' => array(array_merge($noteFolder, array('StorageName' => 'Shopping.txt')), array(array('upload', 'x'))),
  'another mode' => array(array_merge($noteFolder, array('StorageName' => 'Shopping.txt', 'StorageWriteMode' => 'append')), array(array('upload', 'x'))),
  'two files' => array(array_merge($noteFolder, array('StorageName' => 'Two.txt', 'StorageWriteMode' => 'new')), array(array('upload', 'x'), array('upload', 'y'))),
  'no file' => array(array_merge($noteFolder, array('StorageName' => 'None.txt', 'StorageWriteMode' => 'new')), array()),
  'a name that climbs' => array(array_merge($noteFolder, array('StorageName' => '../Shopping.txt', 'StorageWriteMode' => 'over')), array(array('upload', 'x'))),
  'a shared library' => array(array('StorageLibrary' => 'Shared', 'StorageFolder' => '', 'StorageName' => 'Shopping.txt', 'StorageWriteMode' => 'new'), array(array('upload', 'x')))) as $refusalName => $refusalAsk) {
  list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge(array('StorageAction' => 'write'), $refusalAsk[0]), $refusalAsk[1]);
  $refusals[$refusalName] = field($reply, 'Outcome'); }
list ($readStatus, $readHeaders, $readPage) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'download', 'StorageName' => 'Shopping.txt')));
check('write refuses a file that is not there, a folder, a mode that is neither, any but one file, a name that climbs & a shared library, & changes nothing',
  $refusals === array('missing' => 'missing', 'a folder' => 'action-invalid', 'no mode' => 'action-invalid', 'another mode' => 'action-invalid', 'two files' => 'upload-failed',
  'no file' => 'upload-failed', 'a name that climbs' => 'name-invalid', 'a shared library' => 'action-invalid') && $readPage === 'eggs & milk', json_encode($refusals));
// From v1.1.5 a write over is shown to be held to the quota by how much more it takes than the file it replaces, & to be held to it at all.
// --User Storage Quota-- is set to leave bob more than 1 MB & at most 2 MB, as HRAI measures what he keeps, which is as the quota measures
// it, & each file is sent with PHP's own limits on an upload raised past it. Drive compresses nothing, so each file keeps its size.
if (substr_count($packedConfig, "\n\$UserStorageQuota = 1024;\n") !== 1) testStop('The config.php Part 14 wrote does not keep the quota HRCloud3 ships.');
$roomyUploads = array('upload_max_filesize=16M', 'post_max_size=32M');
$bigNote = str_repeat('a', 2200000);
$grownNote = str_repeat('b', 2204096);
$bigPath = $bobSpace.'/Files/Apps/Notes/Big.txt';
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => 'Big.txt', 'StorageWriteMode' => 'new')),
  array(array('upload', $bigNote)), array(), $roomyUploads);
list ($spaceStatus, $spaceHeaders, $spacePage, $spaceComplaint, $spaceReply) = assistantAsk('bob', 'How much space am I using?');
$usedBytes = (int)field($spaceReply, 'Used');
check('a note of 2.2 MB is written new, & HRAI counts it among what bob keeps', field($reply, 'Outcome') === 'written' && (string)@file_get_contents($bigPath) === $bigNote
  && field($spaceReply, 'Outcome') === 'space' && $usedBytes > 2200000, $page.$spacePage);
rewriteInstalled($configPath, str_replace("\n\$UserStorageQuota = 1024;\n", "\n\$UserStorageQuota = ".(intdiv($usedBytes, 1048576) + 2).";\n", $packedConfig));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => 'Big.txt', 'StorageWriteMode' => 'over')),
  array(array('upload', $grownNote)), array(), $roomyUploads);
check('with at most 2 MB of his quota left, a write over it that takes 4 kB more goes ahead, because the quota is held to how much more it takes, & not to its size',
  field($reply, 'Outcome') === 'written' && (string)@file_get_contents($bigPath) === $grownNote, $page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => 'Big.txt', 'StorageWriteMode' => 'over')),
  array(array('upload', $grownNote.$bigNote)), array(), $roomyUploads);
check('& one that takes 2.2 MB more is refused, quota, & changes nothing', field($reply, 'Outcome') === 'quota' && (string)@file_get_contents($bigPath) === $grownNote
  && namesIn($bobSpace.'/Incoming') === array(), $page);
rewriteInstalled($configPath, $packedConfig);
// From v1.1.6 a file read or written, new or over another, is answered with its version, as Storage-Version, & a write over may name the
// version it means to replace, as StorageWriteExpect, & is refused, changed, where the file is another version now.
$versionOf = function ($headers) { return (preg_match('/^Storage-Version: ([a-f0-9]{32})\r?$/mi', (string)$headers, $versionMatch) === 1) ? $versionMatch[1] : ''; };
$shoppingRead = array_merge($noteFolder, array('StorageAction' => 'download', 'StorageName' => 'Shopping.txt'));
list ($readStatus, $readHeaders, $readPage) = storageAsk('bob', $shoppingRead);
list ($againStatus, $againHeaders, $againPage) = storageAsk('bob', $shoppingRead);
$firstVersion = $versionOf($readHeaders);
check('a file read is answered with its version, which is the same however often it is read', $readStatus === 200 && $readPage === 'eggs & milk' && $firstVersion !== '' && $versionOf($againHeaders) === $firstVersion,
  $readHeaders);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => 'Shopping.txt', 'StorageWriteMode' => 'over',
  'StorageWriteExpect' => $firstVersion)), array(array('upload', 'eggs, milk & bread')));
$secondVersion = $versionOf($headers);
list ($readStatus, $readHeaders, $readPage) = storageAsk('bob', $shoppingRead);
check('a write over that names the version it read is written, & answered with the version it wrote, which a read then answers', field($reply, 'Outcome') === 'written' && $secondVersion !== ''
  && $secondVersion !== $firstVersion && $readPage === 'eggs, milk & bread' && $versionOf($readHeaders) === $secondVersion, $headers.$page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => 'Shopping.txt', 'StorageWriteMode' => 'over',
  'StorageWriteExpect' => $firstVersion)), array(array('upload', 'only eggs')));
list ($readStatus, $readHeaders, $readPage) = storageAsk('bob', $shoppingRead);
check('one that names a version written over since is refused, changed, with no version, & what was written since is kept', field($reply, 'Outcome') === 'changed' && $versionOf($headers) === ''
  && $readPage === 'eggs, milk & bread' && $versionOf($readHeaders) === $secondVersion && namesIn($bobSpace.'/Incoming') === array(), $page);
$expectRefusals = array();
foreach (array('not hexadecimal' => array('over', str_repeat('g', 32)), 'upper case' => array('over', strtoupper($secondVersion)), 'too short' => array('over', substr($secondVersion, 0, 31)),
  'empty' => array('over', ''), 'for a new file' => array('new', $secondVersion)) as $expectName => $expectAsk) {
  list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => ($expectAsk[0] === 'new' ? 'Fresh.txt' : 'Shopping.txt'),
    'StorageWriteMode' => $expectAsk[0], 'StorageWriteExpect' => $expectAsk[1])), array(array('upload', 'nothing')));
  $expectRefusals[$expectName] = field($reply, 'Outcome'); }
list ($readStatus, $readHeaders, $readPage) = storageAsk('bob', $shoppingRead);
list ($listStatus, $listHeaders, $listPage, $listComplaint, $listed) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'list')));
check('a version that cannot be one, or one named for a new file, is refused, action-invalid, & is never written as if none were named', $expectRefusals === array('not hexadecimal' => 'action-invalid',
  'upper case' => 'action-invalid', 'too short' => 'action-invalid', 'empty' => 'action-invalid', 'for a new file' => 'action-invalid') && $readPage === 'eggs, milk & bread'
  && !in_array('Fresh.txt', entryNames($listed), TRUE), json_encode($expectRefusals));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => 'Shopping.txt', 'StorageWriteMode' => 'over')),
  array(array('upload', 'eggs, milk & bread')));
$thirdVersion = $versionOf($headers);
check('a write over that names no version is written as before, & a file written again with what it held keeps its version, because nothing in it is another', field($reply, 'Outcome') === 'written'
  && $thirdVersion !== '' && $thirdVersion === $secondVersion, $headers.$page);
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'rename', 'StorageName' => 'Shopping.txt', 'StorageNewName' => 'List.txt')));
list ($readStatus, $readHeaders, $readPage) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'download', 'StorageName' => 'List.txt')));
list ($backStatus, $backHeaders, $backPage, $backComplaint, $backReply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'rename', 'StorageName' => 'List.txt', 'StorageNewName' => 'Shopping.txt')));
check('a file renamed keeps its version, so a note renamed while it is open is still written over', field($reply, 'Outcome') === 'renamed' && $versionOf($readHeaders) === $thirdVersion
  && field($backReply, 'Outcome') === 'renamed', $page.$readHeaders);
// / A file is made with a version, as a note is before anything is typed in it, so the first write over it can name what it replaces.
$madeNote = array_merge($noteFolder, array('StorageName' => 'Made.txt'));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($madeNote, array('StorageAction' => 'write', 'StorageWriteMode' => 'new')), array(array('upload', '')));
$madeVersion = $versionOf($headers);
$madeOutcomes = array(field($reply, 'Outcome'));
list ($readStatus, $readHeaders, $readPage) = storageAsk('bob', array_merge($madeNote, array('StorageAction' => 'download')));
$madeReads = $versionOf($readHeaders);
foreach (array('written by another page' => array('StorageWriteMode' => 'over'), 'written by the page that made it' => array('StorageWriteMode' => 'over', 'StorageWriteExpect' => $madeVersion),
  'made again' => array('StorageWriteMode' => 'new')) as $madeText => $madeFields) {
  list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($madeNote, array('StorageAction' => 'write'), $madeFields), array(array('upload', $madeText)));
  $madeOutcomes[] = field($reply, 'Outcome').($versionOf($headers) !== '' ? ', with a version' : ''); }
list ($againStatus, $againHeaders, $againPage) = storageAsk('bob', array_merge($madeNote, array('StorageAction' => 'download')));
check('a file made new is answered with the version it is, which a read then answers, so a write over it that names that version is refused, changed, once another page wrote it, & a name taken answers none',
  $madeVersion !== '' && $madeReads === $madeVersion && $readPage === '' && $madeOutcomes === array('written', 'written, with a version', 'changed', 'exists') && $againPage === 'written by another page',
  $madeVersion.' '.$madeReads.' '.json_encode($madeOutcomes).' '.$againPage);
// / Every write over takes a lock while it is put in place, on a file of its own in Libraries, named for the path of the file it replaces,
// / & holds nothing open on that file. The suite takes that lock here, as another write would, on a lock file it gives the web server
// / account as a write would, so each write over, naming a version or not, waits for it about two seconds, & is answered busy.
$shoppingLock = $librariesFolder.'/'.hash('sha256', $bobSpace.'/Files/Apps/Notes/Shopping.txt').'.lock';
$heldShopping = @fopen($shoppingLock, 'c');
$shoppingIsHeld = (is_resource($heldShopping) && chown($shoppingLock, 'www-data') && chmod($shoppingLock, 0600) && flock($heldShopping, LOCK_EX));
$heldOutcomes = $heldSeconds = array();
foreach (array('naming its version' => array('StorageWriteExpect' => $thirdVersion), 'naming none' => array()) as $heldName => $heldExpect) {
  $heldStarted = microtime(TRUE);
  list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => 'Shopping.txt', 'StorageWriteMode' => 'over'), $heldExpect),
    array(array('upload', 'held')));
  $heldSeconds[$heldName] = round(microtime(TRUE) - $heldStarted, 2);
  $heldOutcomes[$heldName] = field($reply, 'Outcome'); }
if (is_resource($heldShopping)) { flock($heldShopping, LOCK_UN); fclose($heldShopping); }
list ($readStatus, $readHeaders, $readPage) = storageAsk('bob', $shoppingRead);
check('a write over a file another write holds waits for it about two seconds, & is answered busy, whether it names a version or not, & changes nothing', $shoppingIsHeld
  && $heldOutcomes === array('naming its version' => 'busy', 'naming none' => 'busy') && min($heldSeconds) >= 1.8 && $readPage === 'eggs, milk & bread' && $versionOf($readHeaders) === $thirdVersion
  && namesIn($bobSpace.'/Incoming') === array(), json_encode($heldOutcomes).' '.json_encode($heldSeconds));
list ($status, $headers, $page, $complaint, $reply) = storageAsk('bob', array_merge($noteFolder, array('StorageAction' => 'write', 'StorageName' => 'Shopping.txt', 'StorageWriteMode' => 'over',
  'StorageWriteExpect' => $thirdVersion)), array(array('upload', 'eggs, milk & bread')));
$thirdVersion = $versionOf($headers);
check('& once it is let go, the next is written, & takes the lock file away as it lets go, so Libraries keeps none', field($reply, 'Outcome') === 'written' && $thirdVersion !== ''
  && preg_grep('/^[a-f0-9]{64}\.lock$/D', namesIn($librariesFolder)) === array(), implode(' ', namesIn($librariesFolder)));
// From v1.1.6 Images & Music open a file the Files page names. The Files page is told of each, & the app page is handed the file, from a form.
list ($status, $said) = hrcloud3($installed, array('-v'));
check('-v names Images & Music, & what each opens', $status === 0 && strpos($said, "  Images                      OK, 1.0.0, Images, opens png, jpg, jpeg, gif, webp, avif, bmp, svg, ico\n") !== FALSE
  && strpos($said, "  Music                       OK, 1.0.0, Music, opens mp3, m4a, aac, ogg, oga, opus, wav, flac, weba\n") !== FALSE, $said);
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array('page' => 'files', 'SignInKey' => keyFor('bob')));
check('the Files page is told of each app that opens files, by its name, its title & the kinds it opens, & of nothing else of it', $status === 200
  && strpos($page, '"openers":[{"Name":"Images","Title":"Images","Opens":["png","jpg","jpeg","gif","webp","avif","bmp","svg","ico"]},{"Name":"Music","Title":"Music","Opens":["mp3","m4a","aac","ogg","oga","opus","wav","flac","weba"]}]') !== FALSE
  && $complaint === '' && !phpComplained($page), $page);
$openPhoto = array('page' => 'app', 'App' => 'Images', 'AppOpenLibrary' => 'Drive', 'AppOpenFolder' => 'Apps/Notes', 'AppOpenName' => 'Day <1> & "night".png');
list ($status, $headers, $page, $complaint) = webRequest('POST', '', array_merge($openPhoto, array('SignInKey' => keyFor('bob'))));
check('the app page frames Images below a bar that names the file it was opened with, as text, & goes back to its folder in the Files page', $status === 200
  && strpos($page, "<iframe class='hrc3-app-frame' id='hrc3AppFrame' title='Images' src='cloudCore.php?App=Images&amp;AppFile=images.html'") !== FALSE
  && strpos($page, "data-hrc3-go='files' data-hrc3-fragment='Drive/Apps/Notes'") !== FALSE && strpos($page, 'Day &lt;1&gt; &amp; &quot;night&quot;.png</p>') !== FALSE
  && strpos($page, 'Day <1>') === FALSE && $complaint === '' && !phpComplained($page), $page);
check('& hands its script the file, by its library, its folder, its name & its kind, & the page draws itself again with it, in a form', strpos($page, '"opened":{"Library":"Drive","Folder":"Apps\/Notes",'
  .'"Name":"Day \u003C1\u003E \u0026 \u0022night\u0022.png","Kind":"png"}') !== FALSE && strpos($page, '["AppOpenName","Day \u003C1\u003E \u0026 \u0022night\u0022.png"]') !== FALSE, $page);
check('& never names it in the window\'s title', strpos($page, '<title>Images - HRCloud3</title>') !== FALSE, $page);
list ($status, $headers, $page, $complaint) = webRequest('POST', 'AppOpenLibrary=Drive&AppOpenFolder=Apps%2FNotes&AppOpenName=photo.png', array('page' => 'app', 'App' => 'Images', 'SignInKey' => keyFor('bob')));
list ($notesStatus, $notesHeaders, $notesPage) = webRequest('POST', '', array('page' => 'app', 'App' => 'Notes', 'AppOpenLibrary' => 'Drive', 'AppOpenFolder' => '', 'AppOpenName' => 'photo.png', 'SignInKey' => keyFor('bob')));
check('a file named in the address, or for an app that opens nothing, is not opened, & no bar is drawn', $status === 200 && strpos($page, '"opened":null') !== FALSE && strpos($page, 'hrc3-app-bar') === FALSE
  && strpos($notesPage, '"opened":null') !== FALSE && strpos($notesPage, 'hrc3-app-bar') === FALSE && strpos($notesPage, 'AppOpenName') === FALSE, $page.$notesPage);
check('no request made PHP complain while apps were used', $storageComplaints === array(), implode("\n", $storageComplaints));


// Part 17. The accounts are removed, with the folder signing in made for each, the space each kept in every personal library, Vault & Mine
// among them, & the record of each one's keys.
list ($status, $said) = hrcloud3($installed, array('--account', '--remove', 'bob', '-y'));
check('--account --remove takes bob\'s space in Drive with his account, without following the link in it, & leaves alice\'s', $status === 0
  && !file_exists($bobSpace) && !is_link($bobSpace) && count(preg_grep('/^[a-f0-9]{18}$/D', namesIn($librariesFolder.'/Drive'))) === 1 && is_dir('/etc') && is_file('/etc/passwd')
  && !phpComplained($said), $said);
check('& his space in Vault, & leaves the record of the keys Vault needs, which is the library\'s', !file_exists($bobVault) && namesIn($vaultFolder) === array('.hrcloud3')
  && (string)@file_get_contents($vaultFolder.'/.hrcloud3/Encryption') === 'KeyId '.$dataKeyId."\n", implode(' ', namesIn($vaultFolder)));
check('& his spaces in Packed & Choice, with what he chose for Choice, & leaves each one\'s own record of the data key', !file_exists($bobPacked) && !file_exists($bobChoice)
  && namesIn($packedFolder) === array('.hrcloud3') && namesIn($choiceFolder) === array('.hrcloud3') && (string)@file_get_contents($packedFolder.'/.hrcloud3/Encryption') === 'KeyId '.$dataKeyId."\n",
  implode(' ', namesIn($packedFolder)).' '.implode(' ', namesIn($choiceFolder)));
check('& his space in Mine, & the record of his keys, & leaves Mine\'s own record of the data key, & alice\'s keys', !file_exists($bobMine) && namesIn($mineFolder) === array('.hrcloud3')
  && !file_exists($bobKeysPath) && namesIn($keysFolder) === array(basename($aliceKeysPath)) && (string)@file_get_contents($mineFolder.'/.hrcloud3/Encryption') === 'KeyId '.$dataKeyId."\n",
  implode(' ', namesIn($mineFolder)).' '.implode(' ', namesIn($keysFolder)));
list ($status, $said) = hrcloud3($installed, array('--account', '--remove', 'alice', '-y'));
list ($listStatus, $listSaid) = hrcloud3($installed, array('--account', '--list'));
check('--account --remove -y removes alice, & Users & Drive are left empty but for Drive\'s record of the data key bob\'s space needed, & Shared keeps what she wrote there, because a shared library is nobody\'s', $status === 0
  && strpos($listSaid, 'alice') === FALSE && namesIn('/DATA/HRCloud3/Users') === array() && namesIn($librariesFolder.'/Drive') === array('.hrcloud3') && namesIn($keysFolder) === array()
  && (string)@file_get_contents($librariesFolder.'/Drive/.hrcloud3/Encryption') === 'KeyId '.$dataKeyId."\n" && is_dir($librariesFolder.'/Shared/Team')
  && !phpComplained($said), $said.$listSaid);
rewriteInstalled($configPath, $shippedConfig);


// Part 18. Strict contract mode. HRCloud3's contract turns it on while HRCloud3 is in development, & sets every value it requires, so the
// Engine starts. With one value commented out & one indented it does not start, & ERROR 31027 in root's log names both. The contract is put back.
$contractPath = mustBeInstallFolder($installed.'/Resources/Contract/app-engine-config.php');
$shippedContract = (string)file_get_contents($contractPath);
if (substr_count($shippedContract, "\n\$EngineEntryPoint = 'cloudCore.php';\n") !== 1 or substr_count($shippedContract, "\n\$EngineApplicationLayout = array(") !== 1
  or preg_match('/^\$EngineStrictContract = TRUE;$/m', $shippedContract) !== 1) testStop('The installed contract is not HRCloud3\'s as it ships.');
list ($status, $said) = hrcloud3($installed, array('-v'));
check('HRCloud3 ships in strict contract mode, sets every value it requires, & the Engine starts', $status === 0
  && strpos($said, $engineRow."\n") !== FALSE && strpos($said, 'did not start') === FALSE && !phpComplained($said), $said);
check('& nothing in root\'s log says 31027', !engineLogSays(array('HRCloud3-31027, ')), implode(' ', namesIn('/DATA/HRCloud3/Engine')));
$incompleteContract = str_replace(array("\n\$EngineEntryPoint = 'cloudCore.php';\n", "\n\$EngineApplicationLayout = array("),
  array("\n// \$EngineEntryPoint = 'cloudCore.php';\n", "\n  \$EngineApplicationLayout = array("), $shippedContract);
rewriteInstalled($contractPath, $incompleteContract);
list ($status, $said) = hrcloud3($installed, array('-v'));
check('with $EngineEntryPoint commented out & $EngineApplicationLayout indented the Engine does not start, & -v says so & counts it as failed', $status === 0
  && strpos($said, $engineRow.", & did not start\n") !== FALSE && strpos($said, '1 check(s) failed.') !== FALSE && !phpComplained($said), $said);
check('& root\'s log names both, with ERROR 31027', engineLogSays(array('HRCloud3-31027, ', 'does not set $EngineEntryPoint, $EngineApplicationLayout.')),
  implode(' ', namesIn('/DATA/HRCloud3/Engine')));
rewriteInstalled($contractPath, $shippedContract);
list ($status, $said) = hrcloud3($installed, array('-v'));
check('with its contract as it shipped, the installed copy starts the Engine', $status === 0 && strpos($said, $engineRow."\n") !== FALSE
  && strpos($said, 'did not start') === FALSE && (string)file_get_contents($contractPath) === $shippedContract, $said);

finish('test_hrcloud3');
