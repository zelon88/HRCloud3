<?php
// HRProprietary Engine v5.0.0ur. The unit suite of the Storage Core, held to every rule ABOUT_STORAGE.txt says it has, & from HRCloud3 v1.0.2
// to every rule ABOUT_ENCRYPTION.txt says a library at the install level has.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_storage-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// It lifts every function of the tree's own Resources/Engine/Cores/storageCore.php but printStorageReply() & answerStorageRequest(), which
// answer a web request, & the functions they call out of the tree's kernel, Engine, Environment Core & Authentication Manager. Nothing of
// any is copied into this file. Those that remove or rename are lifted
// with unlink, rmdir & rename named as calls this suite expects, & every path they are handed is beneath the scratch folder.
// It makes a data location, libraries, spaces, links that lead out of them & a trash, in the scratch folder, & asks the core of each.
// An upload & a download need a web request, so an application's own suite asks those of its loader, as HRCloud3's does, & this suite asks
// everything else.
// From HRCloud3 v1.0.2 it lifts the Encryption Core too, & the kernel's functions that read a file without following anything, & makes a
// data key in a Secrets of its own. It keeps libraries at the install level, & has --storage --encrypt encrypt what they hold. It lifts
// the functions that encrypt a file in place into namespaces, where a stand-in for one call makes a page change, take, swap or delete
// what is being encrypted at exactly the moment that matters, & then lets the call go ahead.
// It removes nothing itself. What the Storage Core removes is what it made, beneath the scratch folder.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();
$storageCoreFile = $tree.'/Resources/Engine/Cores/storageCore.php';
if (!is_file($storageCoreFile)) testStop($tree.' has no Storage Core. This suite tests Resources/Engine/Cores/storageCore.php, from v5.0.0.');

// What the kernel, the Engine & the application would have set before the Storage Core was loaded.
$EnableMemoryProtection = TRUE;
$Verbose = TRUE;
$LogFile = '';
$CoreLoaded = TRUE;
$EngineApplicationName = 'TestApp';
$ApacheUser = 'www-data';
$RunningAsRoot = TRUE;
$CurrentUser = 'root';
$Lol = PHP_EOL;
$base = makeFolder(scratchPath('storage'), 0700);
$DataRootLoc = makeFolder($base.'/data', 0755);
$InstLoc = makeFolder($base.'/install', 0755);
$HostedLoc = makeFolder($base.'/hosted', 0755);
$documentRoot = makeFolder($base.'/www', 0755);
$LibraryLoc = makeFolder($DataRootLoc.'/Libraries', 0700);
$UserLoc = makeFolder($DataRootLoc.'/Users', 0700);
// Secrets is made in Part 13, where a library is first kept at the install level.
$SecretLoc = $DataRootLoc.'/Secrets';
$EngineSettingNames = array('LibraryLocation' => 'LibraryLoc', 'UserLocation' => 'UserLoc', 'StorageLibraries' => 'TestLibraries', 'TrashLifetime' => 'TestTrashLifetime',
  'UserStorageQuota' => 'TestQuota', 'StorageReserveMegabytes' => 'TestReserve', 'DocumentRoot' => 'TestDocumentRoot');
$TestDocumentRoot = $documentRoot;

liftFunctions($tree.'/Resources/Kernel/kernel.php', array('getChildFunction', 'purgeSensitiveMemory', 'printableText', 'applicationSetting', 'sanitizeString', 'sanitize', 'sanitizePath', 'redeclare',
  'findAccountDatabaseEntry', 'identifyRunningAccount', 'pathIsTrustedByRoot', 'folderIsHeldForRoot', 'readFileWithoutFollowing', 'webServerAccountNumbers'), array());
liftFunctions($tree.'/Resources/Engine/engine.php', array('pathIsSafeToModifyRecursively'), array());
liftFunctions($tree.'/Resources/Engine/Cores/environmentCore.php', array('pathTextIsBelow', 'pathForms', 'pathHoldsPath', 'engineApplicationName', 'engineApplicationSlug'), array());
liftFunctions($tree.'/Resources/Engine/Managers/authenticationManager.php', array('measureFolderBytes'), array());
liftFunctions($storageCoreFile, array('storageNameIsUsable', 'libraryNameIsUsable', 'storagePathNames', 'libraryLocationProblem', 'readLibrarySettings', 'storageSettings',
  'makeStorageFolder', 'libraryIsWritableBy', 'libraryIsPurgeableBy', 'storageKeptName', 'storageSpace', 'storageNameIsKept', 'resolveStorageFolder', 'storageItemKind', 'listStorageFolder',
  'compareStorageEntries', 'freeStorageName', 'storageEntryName', 'incomingStoragePath', 'accountStorageBytes', 'storageWriteAllows', 'makeStorageSubfolder', 'storageRange', 'storageDisposition',
  'findStorageItem', 'copyStorageFile', 'copyStorageTree', 'storageItemBytes', 'copyStorageItem', 'trashIdIsUsable', 'readTrashRecord', 'listStorageTrash', 'sweepStorage',
  'sweepStorageIfDue', 'storageInput', 'storageUploads', 'storageIniBytes', 'storageUploadLimit', 'librariesForAccount', 'storageReportSections', 'releaseStorageOutput', 'sendStorageFile',
  'storeUploadedFiles', 'storageTreeEntry', 'storageTreeEntries', 'recordStorageAuthors', 'readStorageAuthor', 'takeAwayStorageTree', 'trashRecordIsPurgeable',
  'storageKeyRecordPath', 'readStorageKeyIds', 'storageEncryptionIsLoaded', 'storageDataKey', 'storedFileLength', 'storageWriteEncryption', 'prepareStoredFileRead', 'storageCopyBytes',
  'storageCopyEncryption', 'copyStorageFileAt', 'copyStorageTreeAt', 'encryptStorageFolder', 'storageLibrarySpaces', 'encryptStorageSpace', 'encryptStorageLibraries',
  'printStorageKeyRecords', 'describeStorageLibrary', 'storageEntryIsEncrypting', 'encryptingNameIsWhole', 'readEncryptingRecord', 'recoverEncryptingFolders', 'sweptStorageSpaces',
  'recoverSweptStorage'), array());
liftFunctions($storageCoreFile, array('placeStorageItem', 'renameStorageItem', 'moveStorageItem', 'removeStorageTree', 'trashStorageItem', 'restoreStorageItem', 'purgeStorageTrash',
  'sweepStorageFolders', 'removeAccountStorage', 'answerStorageAction', 'storeUploadedFile', 'writeStorageAuthors', 'forgetStorageAuthors', 'recordStorageKeyId', 'encryptStorageUpload',
  'storeUploadedFileAt', 'returnStoredFile', 'placeEncryptedStoredFile', 'encryptStoredFile', 'recordEncryptingOrigin', 'recoverEncryptingFolder'), array('unlink', 'rmdir', 'rename'));
// The Encryption Core, from HRCloud3 v1.0.2, but for the three functions that make a data key as root, which test_encryption-cli.php tests.
$encryptionCoreFile = $tree.'/Resources/Engine/Cores/encryptionCore.php';
if (!is_file($encryptionCoreFile)) testStop($tree.' has no Encryption Core, which the Storage Core uses from HRCloud3 v1.0.2.');
liftFunctions($encryptionCoreFile, array('encryptionFormat', 'encryptionIsAvailable', 'encryptionLevelIsUsable', 'shredEncryptionBytes', 'encryptionCountBytes', 'encryptionBytesCount',
  'encryptedFileBytes', 'readEncryptionBytes', 'dataKeyId', 'describeEncryptionHeader', 'makeEncryptionHeader', 'readEncryptionHeader', 'classifyEncryptedFile', 'openFileKey', 'cryptEncryptionChunk',
  'encryptFileStream', 'decryptFileRange', 'encryptedChunkOpens', 'dataKeyPath', 'readDataKey', 'describeDataKey'), array());
// The web server account's numbers are kept for the life of the process the first time they are asked for, so they are asked for once
// here, as the web server account's, before Part 12 names root as that account for the folders this suite owns.
if (webServerAccountNumbers()[1] < 0) testStop('This host has no www-data group, which a data key is given here as -fp gives it to the web server account.');

// Sets the administrator's settings for the checks that follow. Anything not named takes the value HRCloud3 ships with, as an application
// that offers libraries would.
function testSettings($settings) {
  $GLOBALS['TestLibraries'] = array('Drive' => array('Kind' => 'personal', 'Location' => ''), 'Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'admins'));
  $GLOBALS['TestTrashLifetime'] = 30;
  $GLOBALS['TestQuota'] = 1024;
  $GLOBALS['TestReserve'] = 0;
  foreach ($settings as $settingName => $settingValue) $GLOBALS[$settingName] = $settingValue;
  $GLOBALS['TestLog'] = array();
  list ($storageSettings, $settingsAreWhole) = storageSettings(TRUE);
  return $storageSettings; }

// Says whether the log holds a line that holds the text named.
function logHolds($expectedText) {
  foreach ((array)$GLOBALS['TestLog'] as $logLine) if (strpos($logLine, $expectedText) !== FALSE) return TRUE;
  return FALSE; }

// Writes a file beneath the scratch folder, making the folders it is in.
function storageFile($filePath, $fileText) {
  makeFolder(dirname($filePath), 0700);
  return writeScratchFile($filePath, $fileText, 0600); }

// Makes a link beneath the scratch folder, pointing wherever it is told to.
function storageLink($linkPath, $target) {
  mustBeScratch($linkPath);
  if (!symlink($target, $linkPath)) testStop($linkPath.' could not be made.');
  clearstatcache();
  return $linkPath; }

// Sets the fields of a request, as a page posts them, for storageInput() & answerStorageAction().
function testRequest($fields) {
  $_POST = $fields;
  $_FILES = array();
  $_SERVER['HTTP_RANGE'] = '';
  return TRUE; }

// Lists the names in a folder, in order, without following a link to it.
function namesIn($folderPath) {
  $folderNames = (is_dir($folderPath) && !is_link($folderPath)) ? @scandir($folderPath) : FALSE;
  if (!is_array($folderNames)) return array('<not a folder>');
  $folderNames = array_values(array_diff($folderNames, array('.', '..')));
  sort($folderNames);
  return $folderNames; }

// Names the entries a listing gives, in its order.
function namesOf($entries) {
  $names = array();
  foreach ((array)$entries as $entry) $names[] = (string)field($entry, 'Name');
  return $names; }

$alice = array('Name' => 'alice-record', 'Username' => 'alice', 'Role' => 'admin', 'Folder' => 'aaaaaaaaaaaaaaaaaa');
$bob = array('Name' => 'bob-record', 'Username' => 'bob', 'Role' => 'user', 'Folder' => 'bbbbbbbbbbbbbbbbbb');


// Part 1. Names. A name is kept exactly as its user wrote it, so it is accepted whole or refused whole.
$acceptedNames = array('report.pdf', 'a b', '.hidden', 'Ünïcödé 10.txt', '<i>bold', 'a&b;c$d`e', 'tab-less', str_repeat('n', 255), 'x:y', '-starts-with-a-dash');
$refusedNames = array('', '.', '..', 'a/b', ' lead', 'trail ', "line\nbreak", "nul\0byte", "\x01control", str_repeat('n', 256), "\xff\xfe", 'data:x', "\xC2\x85next-line", 'ab://x');
$wrongNames = array();
foreach ($acceptedNames as $name) if (storageNameIsUsable($name) !== TRUE) $wrongNames[] = 'refused '.json_encode($name);
foreach ($refusedNames as $name) if (storageNameIsUsable($name) !== FALSE) $wrongNames[] = 'accepted '.json_encode($name, JSON_INVALID_UTF8_SUBSTITUTE);
check('a name is any UTF-8 of 1 to 255 bytes with no slash or control character, that is not a dot or two, begins & ends with no space, & PHP would not open as a stream',
  $wrongNames === array(), implode(', ', $wrongNames));
check('a name that is not a string is refused', storageNameIsUsable(array('a')) === FALSE && storageNameIsUsable(5) === FALSE && storageNameIsUsable(NULL) === FALSE);
$wrongNames = array();
foreach (array('Drive', 'my-lib_2', 'A', str_repeat('L', 32)) as $name) if (libraryNameIsUsable($name) !== TRUE) $wrongNames[] = 'refused '.$name;
foreach (array('', '-Drive', '_Drive', 'My Drive', str_repeat('L', 33), "Drive\n", 'Dr.ve', 'Dr/ve', 'Ünï') as $name) if (libraryNameIsUsable($name) !== FALSE) $wrongNames[] = 'accepted '.json_encode($name);
check('a library is named with 1 to 32 letters, digits, dashes & underscores, beginning with a letter or a digit, & a line break after one is refused', $wrongNames === array(), implode(', ', $wrongNames));
list ($topIsUsable, $topNames) = storagePathNames('');
list ($pathIsUsable, $pathNames) = storagePathNames('/Photos/2026/');
list ($doubleIsUsable, $doubleNames) = storagePathNames('Photos//2026');
list ($climbIsUsable, $climbNames) = storagePathNames('Photos/../../Accounts');
list ($deepIsUsable, $deepNames) = storagePathNames(implode('/', array_fill(0, 33, 'd')));
list ($longIsUsable, $longNames) = storagePathNames(str_repeat('l/', 2049));
check('a folder is its names joined by slashes, nothing is the top, & an empty name, a climb, more than 32 names or 4096 bytes is refused', $topIsUsable === TRUE && $topNames === array()
  && $pathIsUsable === TRUE && $pathNames === array('Photos', '2026') && $doubleIsUsable === FALSE && $climbIsUsable === FALSE && $deepIsUsable === FALSE && $longIsUsable === FALSE
  && $climbNames === array());
$entryNames = array();
for ($nameNumber = 0; $nameNumber < 200; $nameNumber++) $entryNames[] = storageEntryName();
$sortedNames = $entryNames;
sort($sortedNames);
check('a name made for an entry is usable as a trash entry\'s, is never made twice, & sorts in the order the names were made', count(array_filter($entryNames, 'trashIdIsUsable')) === 200
  && count(array_unique($entryNames)) === 200 && $sortedNames === $entryNames, implode(' ', array_slice($entryNames, 0, 5)));
check('a trash entry is named for when it was deleted & sixteen hexadecimal digits', trashIdIsUsable('20261127061500-1a2b3c4d5e6f7a8b') === TRUE
  && trashIdIsUsable('20261127061500-1a2b3c4d') === FALSE && trashIdIsUsable("20261127061500-1a2b3c4d5e6f7a8b\n") === FALSE && trashIdIsUsable('../20261127061500-1a2b3c4d5e6f7a8b') === FALSE);


// Part 2. Ranges & names in a download's headers.
$rangeCases = array(array('', 10, 'whole', 0, 9), array('bytes=0-4', 10, 'part', 0, 4), array('bytes=5-', 10, 'part', 5, 9), array('bytes=-3', 10, 'part', 7, 9),
  array('bytes=-30', 10, 'part', 0, 9), array('bytes=0-100', 10, 'part', 0, 9), array('bytes=-0', 10, 'unsatisfiable', 0, 9), array('bytes=10-', 10, 'unsatisfiable', 0, 9),
  array('bytes=4-2', 10, 'whole', 0, 9), array('bytes=0-1,4-5', 10, 'whole', 0, 9), array('bytes=-', 10, 'whole', 0, 9), array('items=0-4', 10, 'whole', 0, 9),
  array('bytes=0-', 0, 'unsatisfiable', 0, 0), array('', 0, 'whole', 0, 0), array('bytes=-5', 0, 'unsatisfiable', 0, 0));
$wrongRanges = array();
foreach ($rangeCases as $rangeCase) {
  list ($rangeKind, $firstByte, $lastByte) = storageRange($rangeCase[0], $rangeCase[1]);
  if (array($rangeKind, $firstByte, $lastByte) !== array($rangeCase[2], $rangeCase[3], $rangeCase[4])) $wrongRanges[] = $rangeCase[0].' of '.$rangeCase[1].' was '.$rangeKind.' '.$firstByte.'-'.$lastByte; }
check('one range of bytes is honoured & held to the file, several or a malformed one sends the whole file, & one past the end cannot be satisfied', $wrongRanges === array(), implode(', ', $wrongRanges));
check('a name is carried in UTF-8 in filename*, & as plain text without quotes or backslashes in filename', storageDisposition('Ünï "q" \\b.txt') === "attachment; filename=\"_n_ _q_ _b.txt\"; filename*=UTF-8''%C3%9Cn%C3%AF%20%22q%22%20%5Cb.txt",
  storageDisposition('Ünï "q" \\b.txt'));


// Part 3. What an administrator lists, & what is refused.
$storageSettings = testSettings(array());
check('as HRCloud3 ships, Drive is personal & Shared is shared & written by admins, both in Libraries, & the trash keeps what it holds 30 days', array_keys($storageSettings['Libraries']) === array('Drive', 'Shared')
  && $storageSettings['Libraries']['Drive']['Root'] === $LibraryLoc.'/Drive' && $storageSettings['Libraries']['Drive']['Placed'] === TRUE && $storageSettings['Libraries']['Drive']['Writers'] === 'owner'
  && $storageSettings['Libraries']['Shared']['Writers'] === 'admins' && $storageSettings['TrashDays'] === 30 && $storageSettings['QuotaBytes'] === 1024 * 1048576
  && $storageSettings['Refused'] === array() && $GLOBALS['TestLog'] === array(), json_encode($storageSettings));
$elsewhere = makeFolder($base.'/elsewhere', 0700);
$linkedLibrary = storageLink($base.'/linked', $elsewhere);
$storageSettings = testSettings(array('TestLibraries' => array('Drive' => array('Kind' => 'personal', 'Location' => ''), 'Mine' => array('Kind' => 'shared', 'Location' => $elsewhere, 'Writers' => 'everyone'),
  'Overlap' => array('Kind' => 'shared', 'Location' => $elsewhere), 'InData' => array('Kind' => 'shared', 'Location' => $DataRootLoc.'/Elsewhere'), 'HoldsData' => array('Kind' => 'shared', 'Location' => $base),
  'Linked' => array('Kind' => 'shared', 'Location' => $linkedLibrary), 'Missing' => array('Kind' => 'shared', 'Location' => $base.'/nothing'), 'System' => array('Kind' => 'shared', 'Location' => '/etc/testapp'),
  'Temporary' => array('Kind' => 'shared', 'Location' => '/tmp/testapp'), 'Boot' => array('Kind' => 'shared', 'Location' => '/boot'), 'Var' => array('Kind' => 'shared', 'Location' => '/var'), 'Served' => array('Kind' => 'shared', 'Location' => $documentRoot.'/files'), 'Relative' => array('Kind' => 'shared', 'Location' => 'files/here'),
  'Climbs' => array('Kind' => 'shared', 'Location' => $elsewhere.'/../elsewhere'), 'Kindless' => array('Kind' => 'public', 'Location' => ''), 'Writable' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'all'),
  'Bad Name' => array('Kind' => 'personal', 'Location' => ''), 'Plain' => 'personal', 'Installed' => array('Kind' => 'shared', 'Location' => $InstLoc), 'Hosted' => array('Kind' => 'shared', 'Location' => $HostedLoc))));
$refusals = $storageSettings['Refused'];
check('a library with a location of its own is used where it is a real folder outside everything the Engine keeps, & named as it is written', array_keys($storageSettings['Libraries']) === array('Drive', 'Mine')
  && $storageSettings['Libraries']['Mine']['Root'] === $elsewhere && $storageSettings['Libraries']['Mine']['Placed'] === FALSE && $storageSettings['Libraries']['Mine']['Writers'] === 'everyone',
  json_encode($storageSettings['Libraries']));
$expectedRefusals = array('Overlap' => 'its location overlaps the library Mine', 'InData' => 'is inside the data location or holds it', 'HoldsData' => 'is inside the data location or holds it',
  'Linked' => 'leads to '.$elsewhere.', & a link is never followed', 'Missing' => 'is not a folder', 'System' => 'is in /etc, where the operating system keeps its own files',
  'Temporary' => 'is in /tmp, where the operating system keeps its own files', 'Boot' => 'is in /boot, where the operating system keeps its own files',
  'Var' => 'is a folder the operating system needs', 'Served' => 'is inside the document root or holds it', 'Relative' => 'is not an absolute path', 'Climbs' => 'is not an absolute path',
  'Kindless' => 'its Kind is neither personal nor shared', 'Writable' => 'its Writers is not admins, everyone or none', 'Bad Name' => 'its name is not 1 to 32 letters',
  'Plain' => 'it is not a list of settings', 'Installed' => 'is inside the installation or holds it', 'Hosted' => 'is inside the hosted location or holds it');
$wrongRefusals = array();
foreach ($expectedRefusals as $libraryName => $expectedReason) if (!isset($refusals[$libraryName]) or strpos($refusals[$libraryName], $expectedReason) === FALSE) $wrongRefusals[] = $libraryName.': '.field($refusals, $libraryName);
check('each library that cannot be used is left out with the reason it cannot, & the others are kept', $wrongRefusals === array() && count($refusals) === count($expectedRefusals),
  implode(' | ', $wrongRefusals).' '.json_encode(array_keys($refusals)));
check('& each is a warning', count(preg_grep('/^WARNING!!! The library .* could not be used, because /', $GLOBALS['TestLog'])) === count($expectedRefusals), implode("\n", $GLOBALS['TestLog']));
$GLOBALS['TestLog'] = array();
list ($quietSettings, $quietAreWhole) = storageSettings(FALSE);
check('read for -v, the same settings warn about nothing', $GLOBALS['TestLog'] === array() && count($quietSettings['Refused']) === count($expectedRefusals) && $quietAreWhole === TRUE);
$storageSettings = testSettings(array('TestLibraries' => array('System' => array('Kind' => 'shared', 'Location' => '/etc/x')), 'TestTrashLifetime' => 'forever'));
check('where no library can be used, Drive is, which configuration cannot overwrite, & a trash lifetime that is not a whole number of days is 30', array_keys($storageSettings['Libraries']) === array('Drive')
  && $storageSettings['Libraries']['Drive']['Kind'] === 'personal' && $storageSettings['TrashDays'] === 30 && logHolds('No library listed could be used')
  && logHolds('The trash lifetime is not a whole number of days from 0 to 3650'), implode("\n", $GLOBALS['TestLog']));
$storageSettings = testSettings(array('TestLibraries' => 'Drive', 'TestTrashLifetime' => '7'));
check('a list of libraries that is not a list is the fallback, & a lifetime written as digits is read', array_keys($storageSettings['Libraries']) === array('Drive') && $storageSettings['TrashDays'] === 7
  && logHolds('No library is listed, so the library'));


// Part 4. Spaces. A personal space is made the first time it is needed, & a shared library's own folder only where its user may write it.
$storageSettings = testSettings(array());
list ($spaceIsReady, $bobDrive, $spaceFinding) = storageSpace($storageSettings, 'Drive', $bob);
check('bob\'s space in Drive is made, named for his account\'s folder, with its tree, its trash & its upload folder, each private, & no record of who added what', $spaceIsReady === TRUE && $spaceFinding === ''
  && $bobDrive['Tree'] === $LibraryLoc.'/Drive/bbbbbbbbbbbbbbbbbb/Files' && $bobDrive['MayWrite'] === TRUE && $bobDrive['MayPurge'] === TRUE && $bobDrive['Authors'] === ''
  && $bobDrive['Account'] === 'bbbbbbbbbbbbbbbbbb' && namesIn($LibraryLoc.'/Drive/bbbbbbbbbbbbbbbbbb') === array('Files', 'Incoming', 'Trash')
  && (fileperms($LibraryLoc.'/Drive/bbbbbbbbbbbbbbbbbb/Trash') & 0777) === 0700 && (fileperms($LibraryLoc.'/Drive') & 0777) === 0700, json_encode($bobDrive));
list ($spaceIsReady, $bobShared, $spaceFinding) = storageSpace($storageSettings, 'Shared', $bob);
check('bob only reads Shared, so nothing is made in it for him', $spaceIsReady === TRUE && $bobShared['MayWrite'] === FALSE && $bobShared['Trash'] === '' && $bobShared['Authors'] === ''
  && namesIn($LibraryLoc.'/Shared') === array(),
  json_encode($bobShared));
list ($spaceIsReady, $aliceShared, $spaceFinding) = storageSpace($storageSettings, 'Shared', $alice);
check('alice, an administrator, writes Shared & empties its trash, which are kept with who added what in .testapp, named for the application, at its top',
  $spaceIsReady === TRUE && $aliceShared['MayWrite'] === TRUE && $aliceShared['MayPurge'] === TRUE && $aliceShared['Trash'] === $LibraryLoc.'/Shared/.testapp/Trash'
  && $aliceShared['Authors'] === $LibraryLoc.'/Shared/.testapp/Authors' && $aliceShared['Account'] === 'aaaaaaaaaaaaaaaaaa'
  && namesIn($LibraryLoc.'/Shared/.testapp') === array('Authors', 'Incoming', 'Trash'), json_encode($aliceShared));
list ($spaceIsReady, $unknownSpace, $spaceFinding) = storageSpace($storageSettings, 'Elsewhere', $bob);
list ($signedOutReady, $signedOutSpace, $signedOutFinding) = storageSpace($storageSettings, 'Drive', array('Folder' => '../../etc'));
check('a library that is not listed is unknown, & an account whose folder is not eighteen hexadecimal digits is signed out', $spaceFinding === 'library-unknown' && $signedOutFinding === 'signed-out'
  && namesIn($LibraryLoc.'/Drive') === array('bbbbbbbbbbbbbbbbbb'));
$storageSettings = testSettings(array('TestLibraries' => array('Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone'))));
list ($spaceIsReady, $bobEveryone, $spaceFinding) = storageSpace($storageSettings, 'Shared', $bob);
check('where everyone writes a shared library, bob writes it & does not empty its trash', $bobEveryone['MayWrite'] === TRUE && $bobEveryone['MayPurge'] === FALSE, json_encode($bobEveryone));
$storageSettings = testSettings(array('TestLibraries' => array('Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'none'))));
list ($spaceIsReady, $aliceNone, $spaceFinding) = storageSpace($storageSettings, 'Shared', $alice);
check('where nobody writes it, not even an administrator does', $aliceNone['MayWrite'] === FALSE && $aliceNone['MayPurge'] === FALSE, json_encode($aliceNone));
$storageSettings = testSettings(array());
$storageSettings['LibraryLoc'] = $DataRootLoc.'/NoLibraries';
list ($spaceIsReady, $noSpace, $spaceFinding) = storageSpace($storageSettings, 'Drive', $alice);
check('where Libraries is missing, no library kept in the data location is used, & that is error 52000, which says to run -fp', $spaceIsReady === FALSE && $spaceFinding === 'unavailable'
  && logHolds('52000') && logHolds('Run -fp as root!') && !file_exists($DataRootLoc.'/NoLibraries'), implode("\n", $GLOBALS['TestLog']));
$storageSettings = testSettings(array());
list ($spaceIsReady, $aliceDrive, $spaceFinding) = storageSpace($storageSettings, 'Drive', $alice);


// Part 5. Folders are walked a name at a time, & a link is never followed, listed or acted on.
$bobTree = $bobDrive['Tree'];
makeFolder($bobTree.'/Photos/2026', 0700);
storageFile($bobTree.'/Photos/2026/beach.jpg', 'sand');
storageFile($bobTree.'/notes.txt', 'notes');
storageFile($base.'/outside/secret.txt', 'secret');
storageLink($bobTree.'/escape', $base.'/outside');
storageLink($bobTree.'/secret.txt', $base.'/outside/secret.txt');
storageLink($bobTree.'/Photos/up', '..');
list ($found, $path, $finding) = resolveStorageFolder($bobDrive, array('Photos', '2026'));
list ($linkFound, $linkPath, $linkFinding) = resolveStorageFolder($bobDrive, array('escape'));
list ($upFound, $upPath, $upFinding) = resolveStorageFolder($bobDrive, array('Photos', 'up', 'Photos'));
list ($fileFound, $filePath, $fileFinding) = resolveStorageFolder($bobDrive, array('notes.txt'));
list ($missingFound, $missingPath, $missingFinding) = resolveStorageFolder($bobDrive, array('Nothing'));
check('a folder is found by its names, & a link, a file or nothing in the way is said to be so, & no path is handed back', $found === TRUE && $path === $bobTree.'/Photos/2026'
  && $linkFound === FALSE && $linkFinding === 'link' && $linkPath === '' && $upFinding === 'link' && $fileFinding === 'not-folder' && $missingFinding === 'missing');
list ($keptFound, $keptPath, $keptFinding) = resolveStorageFolder($aliceShared, array('.testapp', 'Trash'));
list ($deeperFound, $deeperPath, $deeperFinding) = resolveStorageFolder($aliceShared, array());
check('the top of a shared library is found, & its own folder never is', $keptFound === FALSE && $keptFinding === 'missing' && $deeperFound === TRUE);
for ($fileNumber = 1; $fileNumber <= 12; $fileNumber++) storageFile($bobTree.'/Photos/IMG '.$fileNumber.'.jpg', (string)$fileNumber);
makeFolder($bobTree.'/Photos/b-folder', 0700);
makeFolder($bobTree.'/Photos/A-folder', 0700);
list ($folderWasListed, $folderEntries, $entriesWereCut, $listFinding) = listStorageFolder($bobDrive, array('Photos'));
check('a listing gives folders first, then files, each in the order a person reads them, & leaves out a link', $folderWasListed === TRUE && $entriesWereCut === FALSE
  && namesOf($folderEntries) === array('2026', 'A-folder', 'b-folder', 'IMG 1.jpg', 'IMG 2.jpg', 'IMG 3.jpg', 'IMG 4.jpg', 'IMG 5.jpg', 'IMG 6.jpg', 'IMG 7.jpg', 'IMG 8.jpg', 'IMG 9.jpg',
  'IMG 10.jpg', 'IMG 11.jpg', 'IMG 12.jpg') && field($folderEntries[3], 'Size') === 1 && field($folderEntries[0], 'Size') === 0, implode(', ', namesOf($folderEntries)));
list ($topWasListed, $topEntries, $topWasCut, $topFinding) = listStorageFolder($bobDrive, array());
list ($escapeWasListed, $escapeEntries, $escapeWasCut, $escapeFinding) = listStorageFolder($bobDrive, array('escape'));
check('neither link at the top is listed, & a link is never entered', namesOf($topEntries) === array('Photos', 'notes.txt') && $escapeWasListed === FALSE && $escapeFinding === 'missing', implode(', ', namesOf($topEntries)));
makeFolder($LibraryLoc.'/Shared/Team', 0700);
list ($sharedWasListed, $sharedEntries, $sharedWasCut, $sharedFinding) = listStorageFolder($aliceShared, array());
check('a shared library\'s own folder is never listed', namesOf($sharedEntries) === array('Team'), implode(', ', namesOf($sharedEntries)));
$manyFolder = makeFolder($bobTree.'/Many', 0700);
for ($fileNumber = 0; $fileNumber <= 10000; $fileNumber++) touch($manyFolder.'/'.sprintf('%05d', $fileNumber));
list ($manyWasListed, $manyEntries, $manyWasCut, $manyFinding) = listStorageFolder($bobDrive, array('Many'));
check('a folder of more than 10,000 names lists 10,000, & says it was cut', $manyWasListed === TRUE && count($manyEntries) === 10000 && $manyWasCut === TRUE);


// Part 6. Nothing is ever replaced.
check('a free name is the one wanted, & otherwise is numbered before its extension', freeStorageName($bobTree, 'free.txt') === 'free.txt' && freeStorageName($bobTree, 'notes.txt') === 'notes (2).txt'
  && freeStorageName($bobTree, 'Photos') === 'Photos (2)' && freeStorageName($bobTree, 'secret.txt') === 'secret (2).txt');
storageFile($bobTree.'/notes (2).txt', 'second');
check('& counts past what is taken', freeStorageName($bobTree, 'notes.txt') === 'notes (3).txt');
$readyFile = storageFile($bobDrive['Incoming'].'/ready', 'ready');
$placedOver = placeStorageItem($readyFile, $bobTree, 'notes.txt');
check('a file is never put in place over one that is there, & what was ready is left as it was', $placedOver === FALSE && file_get_contents($bobTree.'/notes.txt') === 'notes' && file_get_contents($readyFile) === 'ready');
$placedOverLink = placeStorageItem($readyFile, $bobTree, 'secret.txt');
check('nor over a link, which is left leading where it led', $placedOverLink === FALSE && is_link($bobTree.'/secret.txt') && file_get_contents($base.'/outside/secret.txt') === 'secret');
check('& one with a free name is put in place, & is gone from where it was ready', placeStorageItem($readyFile, $bobTree, 'ready.txt') === TRUE && file_get_contents($bobTree.'/ready.txt') === 'ready'
  && !file_exists($readyFile));
check('a folder is made where its name is free', makeStorageSubfolder($bobDrive, array(), 'New') === 'made' && makeStorageSubfolder($bobDrive, array(), 'New') === 'exists'
  && makeStorageSubfolder($bobDrive, array(), 'escape') === 'exists' && makeStorageSubfolder($bobDrive, array('Nothing'), 'New') === 'missing'
  && makeStorageSubfolder($bobShared, array(), 'Mine') === 'read-only' && makeStorageSubfolder($aliceShared, array(), '.testapp') === 'name-invalid');
check('a rename never replaces, & a rename to another case of the same name is one', renameStorageItem($bobDrive, array(), 'notes.txt', 'ready.txt') === 'exists'
  && renameStorageItem($bobDrive, array(), 'notes.txt', 'Notes.txt') === 'renamed' && file_get_contents($bobTree.'/Notes.txt') === 'notes'
  && renameStorageItem($bobDrive, array(), 'secret.txt', 'mine.txt') === 'missing' && is_link($bobTree.'/secret.txt') && renameStorageItem($bobDrive, array(), 'Notes.txt', 'a/b') === 'name-invalid');
check('a folder is never moved into itself or a folder inside it, & is moved into one that only begins with its name', moveStorageItem($bobDrive, array(), 'Photos', array('Photos', '2026')) === 'into-itself'
  && moveStorageItem($bobDrive, array(), 'Photos', array('Photos')) === 'into-itself' && makeStorageSubfolder($bobDrive, array(), 'Photos2') === 'made'
  && moveStorageItem($bobDrive, array(), 'New', array('Photos2')) === 'moved' && is_dir($bobTree.'/Photos2/New'));
check('a move to where a name is taken never replaces it, & one to a link never follows it', moveStorageItem($bobDrive, array(), 'ready.txt', array('Photos2')) === 'moved'
  && storageFile($bobTree.'/ready.txt', 'again') !== '' && moveStorageItem($bobDrive, array(), 'ready.txt', array('Photos2')) === 'exists'
  && moveStorageItem($bobDrive, array(), 'ready.txt', array('escape')) === 'missing' && !file_exists($base.'/outside/ready.txt'));


// Part 7. Copies. A copy is whole before it is seen, is measured first, & never carries a link.
storageLink($bobTree.'/Photos/2026/link-out', $base.'/outside');
list ($copyOutcome, $copiedName, $copyIsJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'Photos', $bobDrive, array(), 'keep');
check('a folder is copied beside itself, numbered, with every file in it & no link', $copyOutcome === 'copied' && $copiedName === 'Photos (2)' && $copyIsJudged === TRUE
  && file_get_contents($bobTree.'/Photos (2)/2026/beach.jpg') === 'sand' && !file_exists($bobTree.'/Photos (2)/2026/link-out') && !is_link($bobTree.'/Photos (2)/2026/link-out')
  && !is_link($bobTree.'/Photos (2)/up') && namesIn($bobDrive['Incoming']) === array() && logHolds('link(s) were left out of a copy'), $copyOutcome.' '.$copiedName);
list ($intoOutcome, $intoName, $intoJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'Photos', $bobDrive, array('Photos', '2026'), 'keep');
list ($refuseOutcome, $refuseName, $refuseJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'Notes.txt', $bobDrive, array(), 'refuse');
list ($sharedOutcome, $sharedName, $sharedJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'Notes.txt', $bobShared, array(), 'keep');
list ($aliceOutcome, $aliceName, $aliceJudged) = copyStorageItem($storageSettings, $alice, $bobShared, array('Team'), 'Missing.txt', $aliceDrive, array(), 'keep');
check('a folder is never copied into itself, a taken name is refused where it is told to be, a library its user only reads takes nothing, & nothing missing is copied',
  $intoOutcome === 'into-itself' && $refuseOutcome === 'exists' && $sharedOutcome === 'read-only' && $aliceOutcome === 'missing' && namesIn($bobDrive['Incoming']) === array());
storageFile($LibraryLoc.'/Shared/Team/plan.txt', 'the plan');
list ($teamOutcome, $teamName, $teamJudged) = copyStorageItem($storageSettings, $bob, $bobShared, array('Team'), 'plan.txt', $bobDrive, array(), 'keep');
check('a reader copies out of a shared library into his own', $teamOutcome === 'copied' && file_get_contents($bobTree.'/plan.txt') === 'the plan');
$storageSettings = testSettings(array('TestQuota' => 1));
storageFile($bobTree.'/big.bin', str_repeat('b', 700000));
list ($quotaOutcome, $quotaName, $quotaJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'big.bin', $bobDrive, array(), 'keep');
list ($writeAllowed, $writeFinding) = storageWriteAllows($storageSettings, $bobDrive, $bob, 100);
list ($sharedAllowed, $sharedFinding) = storageWriteAllows($storageSettings, $aliceShared, $bob, 700000);
check('with a quota of 1 MB, a copy that would pass it is refused, a small write is not, & a shared library is counted against nobody', $quotaOutcome === 'quota'
  && !file_exists($bobTree.'/big (2).bin') && $writeAllowed === TRUE && $sharedAllowed === TRUE);
$userFolder = makeFolder($UserLoc.'/bbbbbbbbbbbbbbbbbb', 0700);
storageFile($userFolder.'/kept.bin', str_repeat('u', 400000));
list ($bytesWereMeasured, $storedBytes) = accountStorageBytes($storageSettings, $bob);
list ($smallAllowed, $smallFinding) = storageWriteAllows($storageSettings, $bobDrive, $bob, 100);
check('a user\'s folder in Users counts against the quota with every personal space of theirs, their trash included', $bytesWereMeasured === TRUE && $storedBytes > 1100000
  && $smallAllowed === FALSE && $smallFinding === 'quota', (string)$storedBytes);
$storageSettings = testSettings(array('TestReserve' => 1000000000));
list ($reserveAllowed, $reserveFinding) = storageWriteAllows($storageSettings, $aliceShared, $alice, 1);
check('a write that would take a disk within --Storage Reserve-- is refused, in any library', $reserveAllowed === FALSE && $reserveFinding === 'disk-full');
$storageSettings = testSettings(array());


// Part 8. The trash. What is deleted is kept whole, beside where it was, until its lifetime is over, & is put back without replacing anything.
list ($trashOutcome, $trashIsJudged) = trashStorageItem($bobDrive, array('Photos'), '2026');
list ($trashWasListed, $trashEntries) = listStorageTrash($bobDrive);
$trashEntry = isset($trashEntries[0]) ? $trashEntries[0] : array();
check('a folder goes to the trash whole, with a record of where it was', $trashOutcome === 'trashed' && $trashIsJudged === TRUE && !file_exists($bobTree.'/Photos/2026') && count($trashEntries) === 1
  && field($trashEntry, 'Name') === '2026' && field($trashEntry, 'Folder') === 'Photos' && field($trashEntry, 'Kind') === 'folder'
  && is_file($bobDrive['Trash'].'/'.field($trashEntry, 'Id').'/Item/beach.jpg') && is_link($bobDrive['Trash'].'/'.field($trashEntry, 'Id').'/Item/link-out'), json_encode($trashEntries));
list ($linkTrashOutcome, $linkTrashJudged) = trashStorageItem($bobDrive, array(), 'escape');
check('a link is never deleted, so what it leads to is never reached', $linkTrashOutcome === 'missing' && is_link($bobTree.'/escape') && file_get_contents($base.'/outside/secret.txt') === 'secret');
setAside($bobTree.'/Photos');
list ($restoreOutcome, $restoredName, $restoredFolder, $restoreIsJudged) = restoreStorageItem($bobDrive, field($trashEntry, 'Id'));
check('put back where its folder is gone, it goes to the top of the space', $restoreOutcome === 'restored' && $restoredName === '2026' && $restoredFolder === '' && is_file($bobTree.'/2026/beach.jpg')
  && listStorageTrash($bobDrive)[1] === array());
trashStorageItem($bobDrive, array(), '2026');
makeFolder($bobTree.'/2026', 0700);
list ($trashWasListed, $trashEntries) = listStorageTrash($bobDrive);
list ($restoreOutcome, $restoredName, $restoredFolder, $restoreIsJudged) = restoreStorageItem($bobDrive, field($trashEntries[0], 'Id'));
check('& beside what took its name since, replacing nothing', $restoreOutcome === 'restored' && $restoredName === '2026 (2)' && is_file($bobTree.'/2026 (2)/beach.jpg') && is_dir($bobTree.'/2026'));
check('an entry that is not there, or not named as one is, is missing', restoreStorageItem($bobDrive, '20000101000000-0000000000000000')[0] === 'missing'
  && restoreStorageItem($bobDrive, '../../Files')[0] === 'missing' && restoreStorageItem($bobShared, '20000101000000-0000000000000000')[0] === 'read-only');
trashStorageItem($bobDrive, array(), 'Notes.txt');
list ($trashWasListed, $trashEntries) = listStorageTrash($bobDrive);
$tamperedRecord = $bobDrive['Trash'].'/'.field($trashEntries[0], 'Id').'/Record.json';
$keptRecord = (string)file_get_contents($tamperedRecord);
$tamperedReads = array();
foreach (array('{"Name":"Notes.txt","Folder":[".."],"Kind":"file","Deleted":1}', '{"Name":"../Notes.txt","Folder":[],"Kind":"file","Deleted":1}', '{"Name":"Notes.txt","Folder":[],"Kind":"link","Deleted":1}',
  '{"Name":"Notes.txt","Folder":"Photos","Kind":"file","Deleted":1}', '{"Name":"Notes.txt","Folder":[],"Kind":"file","Deleted":"1"}', 'not json') as $tamperedText) {
  writeScratchFile($tamperedRecord, $tamperedText, 0600);
  list ($tamperedWasListed, $tamperedEntries) = listStorageTrash($bobDrive);
  if ($tamperedEntries !== array() or restoreStorageItem($bobDrive, field($trashEntries[0], 'Id'))[0] !== 'missing') $tamperedReads[] = $tamperedText; }
check('a trash record that names what no request could is never read, & never leads a restore', $tamperedReads === array()
  && is_file($bobDrive['Trash'].'/'.field($trashEntries[0], 'Id').'/Item'), implode(' | ', $tamperedReads));
writeScratchFile($tamperedRecord, $keptRecord, 0600);
check('only an account that may takes something out of the trash for good', purgeStorageTrash($bobEveryone, '')[0] === 'not-allowed' && purgeStorageTrash($bobShared, '')[0] === 'read-only'
  && purgeStorageTrash($bobDrive, 'not-an-id')[0] === 'missing' && purgeStorageTrash($bobDrive, '20000101000000-0000000000000000')[0] === 'missing');
list ($purgeOutcome, $entriesPurged) = purgeStorageTrash($bobDrive, field($trashEntries[0], 'Id'));
check('& what it takes is gone, & nothing else', $purgeOutcome === 'purged' && $entriesPurged === 1 && listStorageTrash($bobDrive)[1] === array() && is_file($bobTree.'/2026/beach.jpg') === FALSE && is_dir($bobTree.'/2026'));
trashStorageItem($bobDrive, array(), '2026 (2)');
trashStorageItem($bobDrive, array(), 'plan.txt');
list ($emptyOutcome, $entriesEmptied) = purgeStorageTrash($bobDrive, '');
check('emptying takes every entry, & a link inside one is taken away as a link, never followed', $emptyOutcome === 'emptied' && $entriesEmptied === 2 && namesIn($bobDrive['Trash']) === array()
  && file_get_contents($base.'/outside/secret.txt') === 'secret');


// Part 9. Who added what to a shared library. An administrator, or whoever alone added something, deletes it forever, & nobody else.
$sharedRoot = $LibraryLoc.'/Shared';
$authorsFolder = $sharedRoot.'/.testapp/Authors';
$foldedNames = (storageNameIsKept($bobEveryone, array(), '.TestApp') === TRUE && storageNameIsKept($bobEveryone, array(), '.testapp') === TRUE
  && storageNameIsKept($bobEveryone, array('Team'), '.testapp') === FALSE && storageNameIsKept($bobDrive, array(), '.testapp') === FALSE);
$teamKeptOutcome = makeStorageSubfolder($bobEveryone, array('Team'), '.testapp');
check('the folder a shared library keeps is named for the application, no spelling of it may be used at the top, & it is an ordinary name anywhere else',
  storageKeptName() === '.testapp' && $foldedNames && makeStorageSubfolder($bobEveryone, array(), '.TESTAPP') === 'name-invalid' && $teamKeptOutcome === 'made');
storageFile($bobTree.'/bobs.txt', 'by bob');
storageFile($bobTree.'/bobs-too.txt', 'also by bob');
storageFile($aliceDrive['Tree'].'/alices.txt', 'by alice');
// Reads the record of who added something to Shared, by what it is.
$recordOf = function ($itemPath) use ($authorsFolder) {
  $itemStatus = lstat($itemPath);
  return json_decode((string)@file_get_contents($authorsFolder.'/'.$itemStatus['ino']), TRUE); };
// Says, for each entry of a trash listing, whether it may be deleted forever.
$purgeableIn = function ($entries) {
  $purgeable = array();
  foreach ((array)$entries as $entry) $purgeable[(string)field($entry, 'Name')] = field($entry, 'Purgeable');
  ksort($purgeable);
  return $purgeable; };
// Finds the Id of a trash entry by the name of what was deleted.
$entryIdIn = function ($entries, $entryName) {
  foreach ((array)$entries as $entry) if (field($entry, 'Name') === $entryName) return (string)field($entry, 'Id');
  return ''; };
list ($bobCopy, $bobCopyName, $bobCopyJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'bobs.txt', $bobEveryone, array(), 'keep');
$madeOutcome = makeStorageSubfolder($bobEveryone, array(), 'Bobs Folder');
list ($innerCopy, $innerName, $innerJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'bobs-too.txt', $bobEveryone, array('Bobs Folder'), 'keep');
check('what bob copies into it & the folder he makes are recorded as his, by what each is, & his own library records nothing', $bobCopy === 'copied' && $madeOutcome === 'made' && $innerCopy === 'copied'
  && field($recordOf($sharedRoot.'/bobs.txt'), 'Author') === 'bbbbbbbbbbbbbbbbbb' && field($recordOf($sharedRoot.'/bobs.txt'), 'Size') === 6
  && field($recordOf($sharedRoot.'/Bobs Folder'), 'Author') === 'bbbbbbbbbbbbbbbbbb' && field($recordOf($sharedRoot.'/Bobs Folder'), 'Kind') === 'folder'
  && field($recordOf($sharedRoot.'/Bobs Folder/bobs-too.txt'), 'Author') === 'bbbbbbbbbbbbbbbbbb' && namesIn($sharedRoot.'/.testapp/Incoming') === array()
  && !file_exists($LibraryLoc.'/Drive/bbbbbbbbbbbbbbbbbb/Authors'), json_encode($recordOf($sharedRoot.'/bobs.txt')));
list ($aliceCopy, $aliceCopyName, $aliceCopyJudged) = copyStorageItem($storageSettings, $alice, $aliceDrive, array(), 'alices.txt', $aliceShared, array(), 'keep');
list ($aliceInner, $aliceInnerName, $aliceInnerJudged) = copyStorageItem($storageSettings, $alice, $aliceDrive, array(), 'alices.txt', $aliceShared, array('Bobs Folder'), 'keep');
setAside($aliceDrive['Tree'].'/alices.txt');
storageFile($sharedRoot.'/by-another-program.txt', 'nobody recorded this');
$deletedOutcomes = array();
foreach (array('bobs.txt', 'Bobs Folder', 'alices.txt', 'by-another-program.txt') as $deletedName) $deletedOutcomes[] = trashStorageItem($bobEveryone, array(), $deletedName)[0];
list ($bobTrashListed, $bobTrashEntries) = listStorageTrash($bobEveryone);
list ($aliceTrashListed, $aliceTrashEntries) = listStorageTrash($aliceShared);
check('bob deletes all four, & the trash says he may delete forever only what he alone added, while alice may delete anything forever', $aliceCopy === 'copied' && $aliceInner === 'copied'
  && $deletedOutcomes === array('trashed', 'trashed', 'trashed', 'trashed')
  && $purgeableIn($bobTrashEntries) === array('Bobs Folder' => FALSE, 'alices.txt' => FALSE, 'bobs.txt' => TRUE, 'by-another-program.txt' => FALSE)
  && $purgeableIn($aliceTrashEntries) === array('Bobs Folder' => TRUE, 'alices.txt' => TRUE, 'bobs.txt' => TRUE, 'by-another-program.txt' => TRUE), json_encode($bobTrashEntries));
$bobsEntry = $entryIdIn($bobTrashEntries, 'bobs.txt');
$bobsStatus = lstat($bobEveryone['Trash'].'/'.$bobsEntry.'/Item');
$bobsRecordWasThere = is_file($authorsFolder.'/'.$bobsStatus['ino']);
list ($ownPurge, $ownPurged) = purgeStorageTrash($bobEveryone, $bobsEntry);
list ($mixedPurge, $mixedPurged) = purgeStorageTrash($bobEveryone, $entryIdIn($bobTrashEntries, 'Bobs Folder'));
list ($othersPurge, $othersPurged) = purgeStorageTrash($bobEveryone, $entryIdIn($bobTrashEntries, 'alices.txt'));
list ($unknownPurge, $unknownPurged) = purgeStorageTrash($bobEveryone, $entryIdIn($bobTrashEntries, 'by-another-program.txt'));
list ($bobEmpty, $bobEmptied) = purgeStorageTrash($bobEveryone, '');
check('bob deletes forever what he alone added, with its record, & neither alice\'s, nor a folder he shares with her, nor what no account added, & does not empty the trash',
  $ownPurge === 'purged' && $bobsRecordWasThere && !file_exists($authorsFolder.'/'.$bobsStatus['ino']) && $mixedPurge === 'not-allowed' && $othersPurge === 'not-allowed'
  && $unknownPurge === 'not-allowed' && $bobEmpty === 'not-allowed' && count(namesIn($bobEveryone['Trash'])) === 3, $ownPurge.' '.$mixedPurge.' '.$othersPurge.' '.$unknownPurge.' '.$bobEmpty);
list ($againCopy, $againName, $againJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'bobs.txt', $bobEveryone, array(), 'keep');
$renameOutcome = renameStorageItem($bobEveryone, array(), 'bobs.txt', 'renamed.txt');
$moveOutcome = moveStorageItem($bobEveryone, array(), 'renamed.txt', array('Team'));
trashStorageItem($bobEveryone, array('Team'), 'renamed.txt');
list ($renamedListed, $renamedEntries) = listStorageTrash($bobEveryone);
list ($restoreOutcome, $restoredName, $restoredFolder, $restoreIsJudged) = restoreStorageItem($bobEveryone, $entryIdIn($renamedEntries, 'renamed.txt'));
trashStorageItem($bobEveryone, array('Team'), 'renamed.txt');
list ($renamedListed, $renamedEntries) = listStorageTrash($bobEveryone);
check('what bob added stays his through a rename, a move, the trash & a restore', $againCopy === 'copied' && $renameOutcome === 'renamed' && $moveOutcome === 'moved'
  && $restoreOutcome === 'restored' && $restoredFolder === 'Team' && field($purgeableIn($renamedEntries), 'renamed.txt') === TRUE, json_encode($renamedEntries));
list ($changedCopy, $changedName, $changedJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'bobs-too.txt', $bobEveryone, array(), 'keep');
writeScratchFile($sharedRoot.'/bobs-too.txt', 'changed by another program', 0600);
trashStorageItem($bobEveryone, array(), 'bobs-too.txt');
list ($changedListed, $changedEntries) = listStorageTrash($bobEveryone);
check('a file another program changed is no longer taken for what was recorded, so only an administrator deletes it forever', $changedCopy === 'copied'
  && field($purgeableIn($changedEntries), 'bobs-too.txt') === FALSE, json_encode($changedEntries));
list ($aliceEmpty, $aliceEmptied) = purgeStorageTrash($aliceShared, '');
check('alice empties the trash, & every record of what it held goes with it, leaving only the records of what is still there', $aliceEmpty === 'emptied' && $aliceEmptied === 5
  && namesIn($aliceShared['Trash']) === array() && namesIn($authorsFolder) === array((string)(is_dir($sharedRoot.'/Team/.testapp') ? lstat($sharedRoot.'/Team/.testapp')['ino'] : -1)),
  implode(' ', namesIn($authorsFolder)));
list ($oldCopy, $oldName, $oldJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'bobs.txt', $bobEveryone, array(), 'keep');
trashStorageItem($bobEveryone, array(), 'bobs.txt');
list ($oldListed, $oldEntries) = listStorageTrash($bobEveryone);
$oldSharedEntry = $bobEveryone['Trash'].'/'.$entryIdIn($oldEntries, 'bobs.txt');
$oldSharedStatus = lstat($oldSharedEntry.'/Item');
$oldSharedRecord = $oldSharedEntry.'/Record.json';
writeScratchFile($oldSharedRecord, preg_replace('/"Deleted":[0-9]+/', '"Deleted":'.(time() - 40 * 86400), (string)file_get_contents($oldSharedRecord)), 0600);
$recordBeforeSweep = is_file($authorsFolder.'/'.$oldSharedStatus['ino']);
list ($sharedSweepCompleted, $sharedSwept) = sweepStorageFolders($bobEveryone['Trash'], $bobEveryone['Incoming'], 30);
check('a sweep of a shared library\'s trash takes the record of who added what it takes', $oldCopy === 'copied' && $recordBeforeSweep && $sharedSweepCompleted === TRUE && $sharedSwept === 1
  && !file_exists($oldSharedEntry) && !file_exists($authorsFolder.'/'.$oldSharedStatus['ino']), implode(' ', namesIn($authorsFolder)));


// Part 10. Sweeps & removal. Only what is due is taken, a link is taken as a link, & something mounted inside is never crossed.
trashStorageItem($bobDrive, array(), 'Photos2');
trashStorageItem($bobDrive, array(), 'big.bin');
list ($trashWasListed, $trashEntries) = listStorageTrash($bobDrive);
$oldEntry = $bobDrive['Trash'].'/'.field($trashEntries[0], 'Id');
$youngEntry = $bobDrive['Trash'].'/'.field($trashEntries[1], 'Id');
$oldRecord = $oldEntry.'/Record.json';
writeScratchFile($oldRecord, preg_replace('/"Deleted":[0-9]+/', '"Deleted":'.(time() - 8 * 86400), (string)file_get_contents($oldRecord)), 0600);
$unfinished = storageFile($bobDrive['Incoming'].'/20000101000000-0000000000000000', 'unfinished');
touch($unfinished, time() - 90000);
$young = storageFile($bobDrive['Incoming'].'/20990101000000-0000000000000000', 'young');
list ($sweepCompleted, $entriesSwept) = sweepStorageFolders($bobDrive['Trash'], $bobDrive['Incoming'], 7);
check('a sweep takes a trash entry deleted longer ago than the days it keeps them, & an upload that never finished, & nothing younger', $sweepCompleted === TRUE && $entriesSwept === 2
  && !file_exists($oldEntry) && is_dir($youngEntry) && !file_exists($unfinished) && file_exists($young), implode(' ', namesIn($bobDrive['Trash'])));
list ($foreverCompleted, $foreverSwept) = sweepStorageFolders($bobDrive['Trash'], $bobDrive['Incoming'], 0);
check('a trash kept for ever is never swept, & its upload folder still is', $foreverCompleted === TRUE && $foreverSwept === 0 && count(namesIn($bobDrive['Trash'])) === 1);
$GLOBALS['TestLog'] = array();
list ($sweepRan, $entriesRemoved) = sweepStorageIfDue(600);
list ($sweepRanAgain, $entriesRemovedAgain) = sweepStorageIfDue(600);
list ($sweepRanNow, $entriesRemovedNow) = sweepStorageIfDue(0);
check('a sweep is due once its interval has passed since the last, which a file in Libraries keeps', $sweepRan === TRUE && $sweepRanAgain === FALSE && $sweepRanNow === TRUE && is_file($LibraryLoc.'/swept'));
$outsideTree = makeFolder($base.'/outside-tree', 0700);
storageFile($outsideTree.'/keep.txt', 'keep');
$doomed = makeFolder($bobTree.'/Doomed/deeper/deepest', 0700);
storageFile($doomed.'/file.txt', 'file');
storageLink($bobTree.'/Doomed/out', $outsideTree);
storageLink($bobTree.'/Doomed/deeper/dangling', $base.'/nowhere');
list ($treeWasRemoved, $namesRemoved, $removalIsJudged) = removeStorageTree($bobTree.'/Doomed');
check('a tree is removed whole, its links as links, & nothing a link led to', $treeWasRemoved === TRUE && $removalIsJudged === TRUE && $namesRemoved === 6 && !file_exists($bobTree.'/Doomed')
  && file_get_contents($outsideTree.'/keep.txt') === 'keep', (string)$namesRemoved);
$linkAtTop = storageLink($bobTree.'/TopLink', $outsideTree);
list ($linkWasRemoved, $linkNamesRemoved, $linkIsJudged) = removeStorageTree($linkAtTop);
check('& a link handed to it is removed as a link', $linkWasRemoved === TRUE && $linkNamesRemoved === 1 && !is_link($linkAtTop) && is_file($outsideTree.'/keep.txt'));
list ($goneWasRemoved, $goneNamesRemoved, $goneIsJudged) = removeStorageTree($bobTree.'/NeverThere');
check('& something already gone counts as removed', $goneWasRemoved === TRUE && $goneNamesRemoved === 0 && $goneIsJudged === TRUE);
list ($aliceSpaceReady, $aliceDriveAgain, $aliceFinding) = storageSpace($storageSettings, 'Drive', $alice);
check('removing an account takes its space in every personal library, & no other account\'s', removeAccountStorage('bbbbbbbbbbbbbbbbbb') === TRUE && !file_exists($LibraryLoc.'/Drive/bbbbbbbbbbbbbbbbbb')
  && is_dir($LibraryLoc.'/Drive/aaaaaaaaaaaaaaaaaa') && is_dir($LibraryLoc.'/Shared/Team') && file_get_contents($base.'/outside/secret.txt') === 'secret' && removeAccountStorage('../..') === FALSE);


// Part 11. A request, as answerStorageAction() reads one. Every field is checked before anything is tried.
testRequest(array('StorageAction' => 'list', 'StorageLibrary' => 'Drive', 'StorageFolder' => ''));
list ($storageReply, $fileWasSent, $replyIsJudged) = answerStorageAction($storageSettings, 'list', $alice);
check('a list is answered with its entries & what the user may do', field($storageReply, 'Outcome') === 'listed' && field($storageReply, 'Entries') === array() && field($storageReply, 'Writable') === TRUE
  && field($storageReply, 'Purgeable') === TRUE && $fileWasSent === FALSE && $replyIsJudged === TRUE, json_encode($storageReply));
$fieldCases = array(array(array('StorageLibrary' => 'Dr:ive'), 'list', 'library-unknown'), array(array('StorageLibrary' => 'Elsewhere'), 'list', 'library-unknown'),
  array(array('StorageLibrary' => 'Drive', 'StorageFolder' => '../x'), 'list', 'folder-invalid'), array(array('StorageLibrary' => 'Drive', 'StorageFolder' => array('x')), 'list', 'folder-invalid'),
  array(array('StorageLibrary' => 'Drive', 'StorageNewName' => 'a/b'), 'folder', 'name-invalid'), array(array('StorageLibrary' => 'Drive', 'StorageNewName' => 'a&b;$c.txt'), 'folder', 'made'),
  array(array('StorageLibrary' => 'Drive', 'StorageName' => 'a&b;$c.txt', 'StorageNewName' => 'Ok'), 'rename', 'renamed'),
  array(array('StorageLibrary' => 'Drive', 'StorageName' => 'Ok', 'StorageDestinationFolder' => '../..'), 'move', 'folder-invalid'),
  array(array('StorageLibrary' => 'Drive', 'StorageName' => 'Ok'), 'copy', 'exists'), array(array('StorageLibrary' => 'Drive', 'StorageName' => 'Ok', 'StorageWhenTaken' => 'keep'), 'copy', 'copied'), array(array('StorageLibrary' => 'Drive', 'StorageName' => 'Ok', 'StorageDestinationLibrary' => 'Nowhere'), 'copy', 'library-unknown'),
  array(array('StorageLibrary' => 'Drive', 'StorageName' => 'Ok'), 'delete', 'trashed'), array(array('StorageLibrary' => 'Drive', 'StorageTrashId' => 'x'), 'restore', 'missing'),
  array(array('StorageLibrary' => 'Drive'), 'trash', 'trash-listed'), array(array('StorageLibrary' => 'Drive'), 'empty', 'emptied'),
  array(array('StorageLibrary' => 'Drive', 'StorageName' => 'none.txt'), 'download', 'missing'), array(array('StorageLibrary' => 'Drive'), 'upload', 'upload-failed'));
$wrongAnswers = array();
foreach ($fieldCases as $fieldCase) {
  testRequest($fieldCase[0]);
  list ($storageReply, $fileWasSent, $replyIsJudged) = answerStorageAction($storageSettings, $fieldCase[1], $alice);
  if (field($storageReply, 'Outcome') !== $fieldCase[2] or $replyIsJudged !== TRUE) $wrongAnswers[] = $fieldCase[1].' '.json_encode($fieldCase[0]).' was '.json_encode($storageReply); }
check('each action answers what its fields allow, & a name is used exactly as it was written', $wrongAnswers === array() && is_dir($LibraryLoc.'/Drive/aaaaaaaaaaaaaaaaaa/Files/Ok (2)'), implode("\n", $wrongAnswers));
testRequest(array());
list ($storageReply, $fileWasSent, $replyIsJudged) = answerStorageAction($storageSettings, 'libraries', $bob);
check('the libraries are listed with what each user may do, & how long the trash keeps what it holds', field($storageReply, 'Outcome') === 'libraries' && field($storageReply, 'TrashDays') === 30
  && json_encode(field($storageReply, 'Libraries')) === '[{"Name":"Drive","Kind":"personal","Writable":true,"Purgeable":true},{"Name":"Shared","Kind":"shared","Writable":false,"Purgeable":false}]',
  json_encode($storageReply));
testRequest(array('StorageAction' => 'list', 'StorageName' => "name\0", 'StorageTrashId' => '20261127061500-1a2b3c4d5e6f7a8b', 'StorageWhenTaken' => 'keep '));
check('a field is read only where it is exactly what it must be', storageInput('StorageAction', 'action') === array('list', TRUE) && storageInput('StorageName', 'name') === array('', FALSE)
  && storageInput('StorageTrashId', 'trash-id') === array('20261127061500-1a2b3c4d5e6f7a8b', TRUE) && storageInput('StorageWhenTaken', 'when-taken') === array('', FALSE)
  && storageInput('StorageMissing', 'library') === array('', FALSE) && storageInput('StorageFolder', 'folder') === array(array(), TRUE));


// Part 12. What -v says of each library. Nothing is made, changed or logged.
$storageSettings = testSettings(array('TestLibraries' => array('Drive' => array('Kind' => 'personal', 'Location' => ''), 'Fresh' => array('Kind' => 'personal', 'Location' => ''),
  'Mine' => array('Kind' => 'shared', 'Location' => $elsewhere, 'Writers' => 'none'), 'System' => array('Kind' => 'shared', 'Location' => '/etc/x')), 'TestTrashLifetime' => 0));
$GLOBALS['TestLog'] = array();
$ApacheUser = 'root';
$reportSections = storageReportSections();
$reportRows = array();
foreach ($reportSections['Libraries'] as $reportRow) $reportRows[] = $reportRow['Label'].': '.$reportRow['Text'].($reportRow['Failed'] ? ' (failed)' : '');
check('-v names a library in use, one made on first use, one of its own location, one refused & the trash, & logs & makes nothing', $reportRows === array(
  'Drive: OK, personal, '.$LibraryLoc.'/Drive', 'Fresh: OK, personal, made on first use at '.$LibraryLoc.'/Fresh', 'Mine: OK, shared, nobody writes, '.$elsewhere,
  'System: FAILED, its location /etc/x is in /etc, where the operating system keeps its own files (failed)', 'Data key: NOT PRESENT, -fp makes it', 'Trash: Kept until it is emptied')
  && $GLOBALS['TestLog'] === array()
  && !file_exists($LibraryLoc.'/Fresh'), implode("\n", $reportRows));


// Part 13. Libraries at the install level, from HRCloud3 v1.0.2. Each records which data keys its files need, what is written to one is
// encrypted with the data key, what is read from one is decrypted, a copy encrypts or decrypts as it goes, & --storage --encrypt encrypts
// what one already holds, without a lock, whatever a page does to a file while it is encrypted.

// Writes the text a data key's file holds, as -fp writes it, for the key given.
function keyFileText($dataKey) {
  return '<?php die(); ?>'."\n".'HRProprietary data key 1'."\n".'KeyId '.dataKeyId($dataKey)."\n".'Key '.bin2hex($dataKey)."\n"; }

// Encrypts the text given into a new file beneath the scratch folder with the key named, as an upload is encrypted, & hands back its path.
function storeEncrypted($filePath, $plainText, $dataKey) {
  mustBeScratch($filePath);
  makeFolder(dirname($filePath), 0700);
  $source = fopen('php://memory', 'w+b');
  fwrite($source, $plainText);
  rewind($source);
  $target = fopen($filePath, 'xb');
  if (!is_resource($target)) testStop($filePath.' could not be made.');
  list ($wasEncrypted, $bytesWritten, $isJudged) = encryptFileStream($source, strlen($plainText), $target, $dataKey, dataKeyId($dataKey));
  fclose($source);
  fclose($target);
  if ($wasEncrypted !== TRUE or $isJudged !== TRUE or !chmod($filePath, 0600)) testStop($filePath.' could not be encrypted.');
  clearstatcache();
  return $filePath; }

// Reads what a file the data key encrypted holds, as a download decrypts it, or hands back NULL where it is not a whole file the key encrypted.
function openStored($filePath) {
  global $testDataKey, $testKeyId;
  clearstatcache();
  if (!is_file($filePath) or is_link($filePath)) return NULL;
  $handle = fopen($filePath, 'rb');
  list ($fileState, $header) = classifyEncryptedFile($handle, filesize($filePath), array($testKeyId));
  list ($keyWasOpened, $fileKey) = openFileKey($header, $testDataKey, $testKeyId);
  $target = fopen('php://memory', 'w+b');
  list ($wasDecrypted, $bytesWritten, $isJudged) = ($fileState === 'encrypted' && $keyWasOpened) ? decryptFileRange($handle, $header, $fileKey, 0, max(0, $header['Length'] - 1), $target, FALSE)
    : array(FALSE, 0, FALSE);
  rewind($target);
  $plainText = (string)stream_get_contents($target);
  fclose($handle);
  fclose($target);
  return ($wasDecrypted === TRUE && $isJudged === TRUE) ? $plainText : NULL; }

// Asks how a file would be read, as a download asks before it sends anything. Hands back what prepareStoredFileRead() hands back.
function readAs($storageSpace, $filePath, $preparer = 'prepareStoredFileRead') {
  $handle = fopen($filePath, 'rb');
  $prepared = $preparer($storageSpace, $handle, filesize($filePath), $filePath);
  fclose($handle);
  return $prepared; }

// Runs --storage --encrypt as the web server account would, & hands back its exit status & what it printed, in that order.
function encryptLibraries($libraryName) {
  ob_start();
  $commandStatus = encryptStorageLibraries($libraryName);
  return array($commandStatus, (string)ob_get_clean()); }

// Says what lstat says of a name that a check compares before & after: its inode, its size & when it was last changed.
function sameFile($filePath) {
  clearstatcache();
  $status = @lstat($filePath);
  return is_array($status) ? array($status['ino'], $status['size'], $status['mtime'], $status['nlink']) : array('missing'); }

// Leaves a file as a run of --storage --encrypt that stopped the moment it set the file aside leaves it: encrypted into a folder made for it,
// where it is recorded beside its copy, & renamed into that folder. Hands back the folder.
function setAsideAsRunWould($storageSpace, $folderPath, $itemName, $heldFromTrash) {
  global $testDataKey;
  $workFolder = makeFolder(incomingStoragePath($storageSpace['Incoming']).'.encrypting', 0700);
  storeEncrypted($workFolder.'/Copy', (string)file_get_contents($folderPath.'/'.$itemName), $testDataKey);
  if (recordEncryptingOrigin($storageSpace, $workFolder, $folderPath, $itemName, $heldFromTrash) !== TRUE) testStop('Where '.$itemName.' is could not be recorded in '.$workFolder.'.');
  if (!rename($folderPath.'/'.$itemName, $workFolder.'/Held')) testStop($folderPath.'/'.$itemName.' could not be set aside.');
  clearstatcache();
  return $workFolder; }

// Leaves a file set aside with a record written as given, as a record damaged on the disk would be. Hands back the folder.
function setAsideWithRecord($storageSpace, $plainText, $recordText) {
  $workFolder = makeFolder(incomingStoragePath($storageSpace['Incoming']).'.encrypting', 0700);
  writeScratchFile($workFolder.'/Held', $plainText, 0600);
  writeScratchFile($workFolder.'/Record.json', $recordText, 0600);
  return $workFolder; }

// Runs what the code under test is given to run in a process of its own, & hands back how that process ended. A hook kills the process
// at the moment a check needs, as a power cut or kill -9 would end a run there, so nothing after that moment in it ever runs.
function runUntilKilled($toRun) {
  if (!function_exists('pcntl_fork') or !function_exists('posix_kill')) testStop('A run cannot be killed at a moment here, because PHP has no pcntl & posix, which --storage takes too.');
  $childId = pcntl_fork();
  if ($childId === -1) testStop('A process could not be started to be killed.');
  // / A run its hook never killed is ended another way, so it is never taken for one that was killed where the check meant.
  if ($childId === 0) {
    $toRun();
    posix_kill(posix_getpid(), SIGTERM); }
  $childStatus = 0;
  pcntl_waitpid($childId, $childStatus);
  clearstatcache();
  return (pcntl_wifsignaled($childStatus) && pcntl_wtermsig($childStatus) === SIGKILL) ? 'killed' : 'ended'; }

// Kills the process it is called in, as a hook does at the moment a check names.
function killThisRun() {
  posix_kill(posix_getpid(), SIGKILL); }

$ApacheUser = 'www-data';
makeFolder($SecretLoc, 0750);
if (!chgrp($SecretLoc, 'www-data')) testStop($SecretLoc.' could not be given its role.');
$testDataKey = random_bytes(32);
$testKeyId = dataKeyId($testDataKey);
$otherKey = random_bytes(32);
$otherId = dataKeyId($otherKey);
$keyFile = writeScratchFile($SecretLoc.'/testapp-data-key.php', keyFileText($testDataKey), 0640);
if (!chgrp($keyFile, 'www-data')) testStop($keyFile.' could not be given its group.');
clearstatcache();
$encryptedLibraries = array('Drive' => array('Kind' => 'personal', 'Location' => ''), 'Vault' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install'),
  'Locked' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone', 'Encryption' => 'install'), 'Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'admins', 'Encryption' => 'none'));
$storageSettings = testSettings(array('TestLibraries' => array_merge($encryptedLibraries, array('Jammed' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install'),
  'Odd' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'user'), 'Cased' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'Install'),
  'Flagged' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => TRUE)))));
check('a library is at the install level where its Encryption says install, at none where it says none or nothing, & is refused where it says anything else',
  field($storageSettings['Libraries']['Vault'], 'Level') === 'install' && field($storageSettings['Libraries']['Locked'], 'Level') === 'install'
  && field($storageSettings['Libraries']['Drive'], 'Level') === 'none' && field($storageSettings['Libraries']['Shared'], 'Level') === 'none'
  && strpos((string)field($storageSettings['Refused'], 'Odd'), 'its Encryption is neither none nor install') !== FALSE
  && strpos((string)field($storageSettings['Refused'], 'Cased'), 'its Encryption is neither none nor install') !== FALSE
  && strpos((string)field($storageSettings['Refused'], 'Flagged'), 'its Encryption is neither none nor install') !== FALSE && count($storageSettings['Refused']) === 3, json_encode($storageSettings));
list ($vaultReady, $bobVault) = storageSpace($storageSettings, 'Vault', $bob);
list ($driveReady, $bobDrive) = storageSpace($storageSettings, 'Drive', $bob);
list ($lockedReady, $bobLocked) = storageSpace($storageSettings, 'Locked', $bob);
check('every space carries its library\'s level & the record of the keys its files need, in .testapp at the top of its library, personal or shared', $vaultReady === TRUE
  && $bobVault['Level'] === 'install' && $bobVault['KeyRecord'] === $LibraryLoc.'/Vault/.testapp/Encryption' && $driveReady === TRUE && $bobDrive['Level'] === 'none'
  && $bobDrive['KeyRecord'] === $LibraryLoc.'/Drive/.testapp/Encryption' && $lockedReady === TRUE && $bobLocked['Level'] === 'install'
  && $bobLocked['KeyRecord'] === $LibraryLoc.'/Locked/.testapp/Encryption' && !file_exists($LibraryLoc.'/Vault/.testapp'), json_encode($bobVault));
$vaultTree = $bobVault['Tree'];
$driveTree = $bobDrive['Tree'];

$vaultRecord = $bobVault['KeyRecord'];
check('a library that never had a file encrypted keeps no record, which is read as naming no key', readStorageKeyIds($vaultRecord) === array(TRUE, array()));
check('a key is recorded in .testapp, which is made at the top of a personal library the first time, & both are private', recordStorageKeyId($vaultRecord, $testKeyId) === TRUE
  && (string)file_get_contents($vaultRecord) === 'KeyId '.$testKeyId."\n" && (fileperms($vaultRecord) & 0777) === 0600 && (fileperms(dirname($vaultRecord)) & 0777) === 0700
  && namesIn(dirname($vaultRecord)) === array('Encryption'));
check('a key is recorded once, another is added after it, & what is not an identifier never is', recordStorageKeyId($vaultRecord, $testKeyId) === TRUE
  && recordStorageKeyId($vaultRecord, '0123456789abcdef') === TRUE && recordStorageKeyId($vaultRecord, 'ABCDEF0123456789') === FALSE && recordStorageKeyId($vaultRecord, '') === FALSE
  && recordStorageKeyId($vaultRecord, $testKeyId."\n") === FALSE && readStorageKeyIds($vaultRecord) === array(TRUE, array($testKeyId, '0123456789abcdef'))
  && namesIn(dirname($vaultRecord)) === array('Encryption'), (string)file_get_contents($vaultRecord));
$manyIds = '';
for ($idNumber = 0; $idNumber < 257; $idNumber++) $manyIds .= 'KeyId '.sprintf('%016x', $idNumber)."\n";
$recordCases = array('naming no key' => "KeyId zz\n", 'without its line end' => 'KeyId '.$testKeyId, 'empty' => '', 'with a blank line' => 'KeyId '.$testKeyId."\n\n",
  'in capitals' => 'KEYID '.$testKeyId."\n", 'naming 257 keys' => $manyIds, 'with a key in capitals' => 'KeyId '.strtoupper(sprintf('%016x', 3054198966))."\n");
$wronglyRead = array();
foreach ($recordCases as $caseName => $recordText) {
  $casePath = writeScratchFile(makeFolder($base.'/records/'.preg_replace('/[^a-z0-9]+/', '-', $caseName), 0700).'/Encryption', $recordText, 0600);
  if (readStorageKeyIds($casePath) !== array(FALSE, array()) or recordStorageKeyId($casePath, $testKeyId) !== FALSE or (string)file_get_contents($casePath) !== $recordText) $wronglyRead[] = $caseName; }
$fullRecord = writeScratchFile(makeFolder($base.'/records/full', 0700).'/Encryption', substr($manyIds, 0, 256 * 23), 0600);
$linkedRecord = storageLink(makeFolder($base.'/records/linked', 0700).'/Encryption', $fullRecord);
$firstName = writeScratchFile(makeFolder($base.'/records/first-name', 0700).'/Encryption', 'KeyId '.$testKeyId."\n", 0600);
$secondRecord = makeFolder($base.'/records/second-name', 0700).'/Encryption';
if (!link($firstName, $secondRecord)) testStop('A second name for a record could not be made.');
check('a record that names anything but one key to a line, or more than 256, is never read & never written, so nothing it named is lost', $wronglyRead === array(),
  implode(', ', $wronglyRead));
check('a record of 256 keys is read whole, & is full', count(readStorageKeyIds($fullRecord)[1]) === 256 && recordStorageKeyId($fullRecord, $testKeyId) === FALSE
  && strlen((string)file_get_contents($fullRecord)) === 256 * 23);
liftFunctionsInto('closed', $storageCoreFile, array('readStorageKeyIds'), array());
standInFor('closed', array('is_executable'));
setHooks(array('is_executable' => function ($arguments) { return array('answer', FALSE); }));
$closedRead = closed\readStorageKeyIds($base.'/records/closed/Encryption');
$closedMissing = closed\readStorageKeyIds(makeFolder($base.'/records/closed', 0700).'/Encryption');
setHooks(array());
check('a record missing from a folder that is not there is none, & one missing from a folder that cannot be entered, or that is a file, is never read', $closedRead === array(TRUE, array())
  && $closedMissing === array(FALSE, array()) && readStorageKeyIds(writeScratchFile($base.'/records/a-file', 'a file', 0600).'/Encryption') === array(FALSE, array()));
check('a link at a record, or a record with a second name, is never read & never written through', readStorageKeyIds($linkedRecord) === array(FALSE, array())
  && recordStorageKeyId($linkedRecord, $testKeyId) === FALSE && is_link($linkedRecord) && readStorageKeyIds($secondRecord) === array(FALSE, array())
  && readStorageKeyIds($firstName) === array(FALSE, array()) && recordStorageKeyId($secondRecord, $otherId) === FALSE
  && (string)file_get_contents($firstName) === 'KeyId '.$testKeyId."\n");

liftFunctionsInto('unjudged', $storageCoreFile, array('storageDataKey'), array());
standInFor('unjudged', array('readDataKey'));
setHooks(array('readDataKey' => function ($arguments) use ($testDataKey, $testKeyId) { return array('answer', array(TRUE, $testDataKey, $testKeyId, '', FALSE)); }));
$GLOBALS['TestLog'] = array();
$unjudgedKey = unjudged\storageDataKey();
setHooks(array());
check('a data key whose reading fails its own sanity check is never used, & that is error 53001', $unjudgedKey === array(FALSE, '', '')
  && logHolds('ERROR!!! 53001, The data key is unusable, so no encrypted file can be written or read.'), implode("\n", $GLOBALS['TestLog']));
list ($driveMayWrite, $driveEncryption) = storageWriteEncryption($bobDrive);
list ($vaultMayWrite, $vaultEncryption) = storageWriteEncryption($bobVault);
check('a write to a library at none needs no key, & one at the install level reads the data key', $driveMayWrite === TRUE
  && $driveEncryption === array('Level' => 'none', 'DataKey' => '', 'KeyId' => '', 'Known' => array()) && $vaultMayWrite === TRUE && field($vaultEncryption, 'Level') === 'install'
  && field($vaultEncryption, 'DataKey') === $testDataKey && field($vaultEncryption, 'KeyId') === $testKeyId);
makeFolder($LibraryLoc.'/Jammed', 0700);
writeScratchFile($LibraryLoc.'/Jammed/.testapp', 'a file where the folder goes', 0600);
list ($jammedReady, $bobJammed) = storageSpace($storageSettings, 'Jammed', $bob);
$GLOBALS['TestLog'] = array();
list ($jammedMayWrite, $jammedEncryption) = storageWriteEncryption($bobJammed);
check('a library at the install level whose record cannot be written is never written, which is error 53005', $jammedReady === TRUE && $jammedMayWrite === FALSE
  && field($jammedEncryption, 'DataKey') === '' && logHolds('ERROR!!! 53005, The library Jammed could not record that its files need the data key '.$testKeyId.', so nothing was written to it.'),
  implode("\n", $GLOBALS['TestLog']));
$keyAside = setAside($keyFile);
$GLOBALS['TestLog'] = array();
list ($keylessMayWrite, $keylessEncryption) = storageWriteEncryption($bobVault);
check('& nor is one whose data key cannot be read, which is error 53001', $keylessMayWrite === FALSE && field($keylessEncryption, 'DataKey') === ''
  && logHolds('ERROR!!! 53001, The data key is missing, so no encrypted file can be written or read. Run -fp as root, which makes it or says what is wrong with it.'), implode("\n", $GLOBALS['TestLog']));
if (!rename($keyAside, $keyFile)) testStop('The data key could not be put back.');

$uploadText = random_bytes(150000);
$upload = writeScratchFile($base.'/php-upload', $uploadText, 0600);
$incomingCopy = $bobVault['Incoming'].'/20990101000000-aaaaaaaaaaaaaaaa';
check('an upload is encrypted straight from where PHP kept it, which is taken away at once, into the incoming folder, & is private there',
  encryptStorageUpload($upload, $incomingCopy, $vaultEncryption) === TRUE && !file_exists($upload) && openStored($incomingCopy) === $uploadText && (fileperms($incomingCopy) & 0777) === 0600
  && filesize($incomingCopy) === encryptedFileBytes(150000) && strpos((string)file_get_contents($incomingCopy), substr($uploadText, 1000, 64)) === FALSE);
$secondUpload = writeScratchFile($base.'/php-upload-2', 'second', 0600);
check('one that cannot be encrypted where it is to wait is taken away all the same, & leaves nothing behind', encryptStorageUpload($secondUpload, $bobVault['Incoming'].'/Nothing/here', $vaultEncryption) === FALSE
  && !file_exists($secondUpload) && !file_exists($bobVault['Incoming'].'/Nothing'));
liftFunctionsInto('halfupload', $storageCoreFile, array('encryptStorageUpload'), array('unlink'));
standInFor('halfupload', array('encryptFileStream'));
setHooks(array('encryptFileStream' => function ($arguments) { return array('answer', array(FALSE, 0, TRUE)); }));
$halfUpload = writeScratchFile($base.'/php-upload-3', 'third', 0600);
$halfIncoming = $bobVault['Incoming'].'/20990101000000-bbbbbbbbbbbbbbbb';
$halfWasEncrypted = halfupload\encryptStorageUpload($halfUpload, $halfIncoming, $vaultEncryption);
setHooks(array());
check('an upload that could not be encrypted whole leaves nothing half encrypted behind, & where PHP kept it is taken away', $halfWasEncrypted === FALSE
  && !file_exists($halfIncoming) && !file_exists($halfUpload));
check('& one that was encrypted is put in place as any upload is', placeStorageItem($incomingCopy, $vaultTree, 'uploaded.bin') === TRUE && openStored($vaultTree.'/uploaded.bin') === $uploadText
  && namesIn($bobVault['Incoming']) === array());

storeEncrypted($vaultTree.'/secret.txt', str_repeat('s', 1000), $testDataKey);
$plainText = 'stored before the library was encrypted';
storageFile($vaultTree.'/plain.txt', $plainText);
storeEncrypted($vaultTree.'/lookalike.bin', 'another installation encrypted this', $otherKey);
$lookalikeBytes = (string)file_get_contents($vaultTree.'/lookalike.bin');
storeEncrypted($vaultTree.'/damaged.bin', random_bytes(70000), $testDataKey);
writeScratchFile($vaultTree.'/damaged.bin', substr((string)file_get_contents($vaultTree.'/damaged.bin'), 0, -1), 0600);
list ($vaultListed, $vaultEntries) = listStorageFolder($bobVault, array());
$listedSizes = array();
foreach ($vaultEntries as $vaultEntry) $listedSizes[(string)$vaultEntry['Name']] = $vaultEntry['Size'];
check('a listing gives an encrypted file the size its user stored, & any other file its size on the disk', $listedSizes === array('damaged.bin' => encryptedFileBytes(70000) - 1,
  'lookalike.bin' => encryptedFileBytes(35), 'plain.txt' => strlen($plainText), 'secret.txt' => 1000, 'uploaded.bin' => 150000), json_encode($listedSizes));
$GLOBALS['TestLog'] = array();
list ($secretState, $secretHeader, $secretKey, $secretLength) = readAs($bobVault, $vaultTree.'/secret.txt');
list ($plainState, $plainHeader, $plainKey, $plainLength) = readAs($bobVault, $vaultTree.'/plain.txt');
list ($lookalikeState, $lookalikeHeader, $lookalikeKey, $lookalikeLength) = readAs($bobVault, $vaultTree.'/lookalike.bin');
check('a file the data key encrypted is read as encrypted, with its own key & the length that was stored, & any other as it is, & nothing is a warning', $secretState === 'encrypted'
  && field($secretHeader, 'Length') === 1000 && strlen($secretKey) === 32 && $secretLength === 1000 && $plainState === 'plain' && $plainHeader === array() && $plainKey === ''
  && $plainLength === strlen($plainText) && $lookalikeState === 'plain' && $lookalikeLength === encryptedFileBytes(35) && $GLOBALS['TestLog'] === array(), implode("\n", $GLOBALS['TestLog']));
list ($damagedState, $damagedHeader, $damagedKey) = readAs($bobVault, $vaultTree.'/damaged.bin');
check('a file it encrypted that is not whole is unavailable, & a warning names it', $damagedState === 'unavailable' && $damagedHeader === array() && $damagedKey === ''
  && logHolds('WARNING!!! The file '.$vaultTree.'/damaged.bin is damaged, so it could not be read.'), implode("\n", $GLOBALS['TestLog']));
$otherSpace = array('Library' => 'Other', 'KeyRecord' => writeScratchFile(makeFolder($base.'/records/other', 0700).'/Encryption', 'KeyId '.$testKeyId."\nKeyId ".$otherId."\n", 0600));
list ($otherState) = readAs($otherSpace, $vaultTree.'/lookalike.bin');
check('one that names another data key its library records is unavailable, & a warning names the key', $otherState === 'unavailable'
  && logHolds('WARNING!!! The file '.$vaultTree.'/lookalike.bin needs the data key '.$otherId.', which is not the one in Secrets, so it could not be read.'), implode("\n", $GLOBALS['TestLog']));
$unreadableSpace = array('Library' => 'Unreadable', 'KeyRecord' => $base.'/records/naming-no-key/Encryption');
list ($unreadablePlainState) = readAs($unreadableSpace, $vaultTree.'/plain.txt');
check('where its library\'s record cannot be read, even a plain file is unavailable, because nothing can say it is plain, & that is a warning', $unreadablePlainState === 'unavailable'
  && logHolds('WARNING!!! The record of the data keys the files of the library Unreadable need, at '.$base.'/records/naming-no-key/Encryption, cannot be read, so none of its files was read.'));
liftFunctionsInto('nocore', $storageCoreFile, array('prepareStoredFileRead'), array());
standInFor('nocore', array('storageEncryptionIsLoaded'));
setHooks(array('storageEncryptionIsLoaded' => function ($arguments) { return array('answer', FALSE); }));
$GLOBALS['TestLog'] = array();
list ($nocoreState, $nocoreHeader, $nocoreKey, $nocoreLength) = readAs($bobVault, $vaultTree.'/secret.txt', 'nocore\prepareStoredFileRead');
list ($nocoreDriveState) = readAs($bobDrive, writeScratchFile($driveTree.'/drive.txt', 'in Drive', 0600), 'nocore\prepareStoredFileRead');
setHooks(array());
check('where the Encryption Core cannot be loaded, a library that records a key sends nothing, which is error 53000, & one that records none is read as it always was',
  $nocoreState === 'unavailable' && $nocoreKey === '' && logHolds('ERROR!!! 53000, A library needs the Encryption Core') && $nocoreDriveState === 'plain', implode("\n", $GLOBALS['TestLog']));

storageFile($driveTree.'/report.txt', 'a plain report');
touch($driveTree.'/report.txt', 1500000000);
list ($inOutcome, $inName, $inJudged) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'report.txt', $bobVault, array(), 'keep');
check('a copy into a library at the install level is encrypted on the way, keeps when it was last changed, & leaves nothing waiting', $inOutcome === 'copied' && $inName === 'report.txt'
  && $inJudged === TRUE && openStored($vaultTree.'/report.txt') === 'a plain report' && strpos((string)file_get_contents($vaultTree.'/report.txt'), 'plain report') === FALSE
  && filemtime($vaultTree.'/report.txt') === 1500000000 && namesIn($bobVault['Incoming']) === array(), $inOutcome);
list ($outOutcome, $outName) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'secret.txt', $bobDrive, array(), 'keep');
check('a copy out of one, into a library at none, is decrypted on the way', $outOutcome === 'copied' && (string)file_get_contents($driveTree.'/secret.txt') === str_repeat('s', 1000)
  && namesIn($bobDrive['Incoming']) === array(), $outOutcome);
$secretBytes = (string)file_get_contents($vaultTree.'/secret.txt');
list ($withinOutcome, $withinName) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'secret.txt', $bobVault, array(), 'keep');
check('a copy within a library at the install level copies what the data key encrypted exactly as it is', $withinOutcome === 'copied' && $withinName === 'secret (2).txt'
  && (string)file_get_contents($vaultTree.'/secret (2).txt') === $secretBytes, $withinOutcome);
storeEncrypted($vaultTree.'/Mixed/Inner/deep.txt', 'deep', $testDataKey);
storageFile($vaultTree.'/Mixed/flat.txt', 'flat');
list ($mixedOutOutcome) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'Mixed', $bobDrive, array(), 'keep');
list ($mixedInOutcome, $mixedInName) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'Mixed', $bobVault, array(), 'keep');
check('a folder copied out is decrypted file by file, a plain file in it is copied as it is, & copied back in, every file in it is encrypted', $mixedOutOutcome === 'copied'
  && (string)file_get_contents($driveTree.'/Mixed/Inner/deep.txt') === 'deep' && (string)file_get_contents($driveTree.'/Mixed/flat.txt') === 'flat' && $mixedInOutcome === 'copied'
  && $mixedInName === 'Mixed (2)' && openStored($vaultTree.'/Mixed (2)/flat.txt') === 'flat' && openStored($vaultTree.'/Mixed (2)/Inner/deep.txt') === 'deep', $mixedOutOutcome.' '.$mixedInOutcome);
list ($installMeasured, $installBytes) = storageCopyBytes($driveTree.'/Mixed', 'install');
list ($noneMeasured, $noneBytes) = storageCopyBytes($driveTree.'/Mixed', 'none');
check('a copy into a library at the install level is measured as though every file in it were encrypted, & any other as it always was', $installMeasured === TRUE
  && $installBytes === 2 * encryptedFileBytes(4) && $noneMeasured === TRUE && $noneBytes === storageItemBytes($driveTree.'/Mixed')[1], $installBytes.' '.$noneBytes);
$GLOBALS['TestLog'] = array();
list ($damagedOutcome) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'damaged.bin', $bobDrive, array(), 'keep');
storageFile($vaultTree.'/Broken/fine.txt', 'fine');
writeScratchFile($vaultTree.'/Broken/damaged.bin', (string)file_get_contents($vaultTree.'/damaged.bin'), 0600);
list ($brokenOutcome) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'Broken', $bobDrive, array(), 'keep');
check('a damaged file is never copied, nor a folder that holds one, & a warning names it', $damagedOutcome === 'unavailable' && !file_exists($driveTree.'/damaged.bin')
  && $brokenOutcome === 'unavailable' && !file_exists($driveTree.'/Broken') && namesIn($bobDrive['Incoming']) === array()
  && logHolds('WARNING!!! The file '.$vaultTree.'/damaged.bin is damaged, so it was not copied.'), $damagedOutcome.' '.$brokenOutcome.' '.implode("\n", $GLOBALS['TestLog']));
$GLOBALS['TestLog'] = array();
list ($otherCopied, $otherFinding, $otherJudged) = copyStorageFileAt($vaultTree.'/lookalike.bin', $bobVault['Incoming'].'/other-copy',
  array('Level' => 'install', 'DataKey' => $testDataKey, 'KeyId' => $testKeyId, 'Known' => array($testKeyId, $otherId)));
check('a file another data key encrypted, where its library records that key, is never copied into a library at the install level either, & a warning names the key',
  $otherCopied === FALSE && $otherFinding === 'unavailable' && $otherJudged === TRUE && !file_exists($bobVault['Incoming'].'/other-copy')
  && logHolds('WARNING!!! The file '.$vaultTree.'/lookalike.bin needs the data key '.$otherId.', which is not the one in Secrets, so it was not copied.'), implode("\n", $GLOBALS['TestLog']));
liftFunctionsInto('nocopycore', $storageCoreFile, array('copyStorageFileAt'), array());
standInFor('nocopycore', array('storageEncryptionIsLoaded'));
setHooks(array('storageEncryptionIsLoaded' => function ($arguments) { return array('answer', FALSE); }));
list ($nocoreCopied, $nocoreFinding) = nocopycore\copyStorageFileAt($vaultTree.'/secret.txt', $bobDrive['Incoming'].'/nocore-copy', array('Level' => 'none', 'DataKey' => '', 'KeyId' => '',
  'Known' => array($testKeyId)));
list ($nocorePlainCopied) = nocopycore\copyStorageFileAt($driveTree.'/drive.txt', $bobDrive['Incoming'].'/nocore-plain', array('Level' => 'none', 'DataKey' => '', 'KeyId' => '', 'Known' => array()));
setHooks(array());
check('where the Encryption Core cannot be loaded, nothing a library that records a key holds is copied, & a library that records none copies as it always did',
  $nocoreCopied === FALSE && $nocoreFinding === 'unavailable' && !file_exists($bobDrive['Incoming'].'/nocore-copy') && $nocorePlainCopied === TRUE
  && (string)file_get_contents($bobDrive['Incoming'].'/nocore-plain') === 'in Drive');
setAside($bobDrive['Incoming'].'/nocore-plain');
$keyAside = setAside($keyFile);
$GLOBALS['TestLog'] = array();
list ($keylessOutcome) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'secret.txt', $bobDrive, array(), 'keep');
list ($keylessPlainOutcome, $keylessPlainName) = copyStorageItem($storageSettings, $bob, $bobVault, array(), 'plain.txt', $bobDrive, array(), 'keep');
list ($keylessInOutcome) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'report.txt', $bobVault, array(), 'keep');
if (!rename($keyAside, $keyFile)) testStop('The data key could not be put back.');
check('where the data key cannot be read, a file it encrypted is not copied out, a plain one is, nothing is copied in, & only error 53001 says why', $keylessOutcome === 'unavailable'
  && $keylessPlainOutcome === 'copied' && (string)file_get_contents($driveTree.'/'.$keylessPlainName) === $plainText && $keylessInOutcome === 'unavailable' && logHolds('ERROR!!! 53001, ')
  && !logHolds('so it was not copied'), implode("\n", $GLOBALS['TestLog']));

// --storage --encrypt, on everything above, & on a library a page has been writing to while it was at none.
$storageSettings = testSettings(array('TestLibraries' => array_merge($encryptedLibraries, array('Locked' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'everyone', 'Encryption' => 'none')))));
list ($lockedReady, $bobLockedNone) = storageSpace($storageSettings, 'Locked', $bob);
list ($teamOutcome) = copyStorageItem($storageSettings, $bob, $bobDrive, array(), 'report.txt', $bobLockedNone, array(), 'keep');
$teamBefore = sameFile($LibraryLoc.'/Locked/report.txt');
$authorsBefore = namesIn($LibraryLoc.'/Locked/.testapp/Authors');
$storageSettings = testSettings(array('TestLibraries' => $encryptedLibraries));
list ($lockedReady, $bobLocked) = storageSpace($storageSettings, 'Locked', $bob);
storageFile($vaultTree.'/old.txt', 'kept since 2020');
touch($vaultTree.'/old.txt', 1600000000);
storageFile($vaultTree.'/empty.txt', '');
storageFile($vaultTree.'/linked.txt', 'one file, two names');
if (!link($vaultTree.'/linked.txt', $vaultTree.'/linked-too.txt')) testStop('A second name could not be made.');
storageLink($vaultTree.'/outlink', $base.'/outside/secret.txt');
storageFile($vaultTree.'/trashed.txt', 'deleted, & still a user\'s');
storageFile($vaultTree.'/Trashed Folder/inside.txt', 'deleted with its folder');
trashStorageItem($bobVault, array(), 'trashed.txt');
trashStorageItem($bobVault, array(), 'Trashed Folder');
$keptBefore = array('uploaded.bin' => sameFile($vaultTree.'/uploaded.bin'), 'secret.txt' => sameFile($vaultTree.'/secret.txt'), 'damaged.bin' => sameFile($vaultTree.'/damaged.bin'),
  'linked.txt' => sameFile($vaultTree.'/linked.txt'), 'drive.txt' => sameFile($driveTree.'/drive.txt'));
$GLOBALS['TestLog'] = array();
list ($firstStatus, $firstSaid) = encryptLibraries('');
list ($trashListed, $trashEntries) = listStorageTrash($bobVault);
$trashSizes = array();
foreach ($trashEntries as $trashEntry) $trashSizes[(string)$trashEntry['Name']] = $trashEntry['Size'];
check('--storage --encrypt names the data key, & encrypts every plain file in every library at the install level, keeping when each was last changed',
  strpos($firstSaid, PHP_EOL.'Encrypting with the data key '.$testKeyId.PHP_EOL) === 0 && openStored($vaultTree.'/plain.txt') === $plainText && openStored($vaultTree.'/old.txt') === 'kept since 2020'
  && filemtime($vaultTree.'/old.txt') === 1600000000 && openStored($vaultTree.'/empty.txt') === '' && filesize($vaultTree.'/empty.txt') === 144
  && openStored($vaultTree.'/Mixed/flat.txt') === 'flat' && openStored($vaultTree.'/Broken/fine.txt') === 'fine' && (fileperms($vaultTree.'/plain.txt') & 0777) === 0600, $firstSaid);
check('a file another installation encrypted is encrypted as any other, & read back exactly as it was stored', openStored($vaultTree.'/lookalike.bin') === $lookalikeBytes
  && strlen($lookalikeBytes) === encryptedFileBytes(35));
check('what the trash holds is encrypted, & listed with the size that was stored', $trashSizes === array('Trashed Folder' => 0, 'trashed.txt' => strlen('deleted, & still a user\'s'))
  && count(namesIn($bobVault['Trash'])) === 2, json_encode($trashEntries));
check('a file already encrypted, a damaged one, one with a second name, a link & a library at none are left exactly as they were',
  sameFile($vaultTree.'/uploaded.bin') === $keptBefore['uploaded.bin'] && sameFile($vaultTree.'/secret.txt') === $keptBefore['secret.txt']
  && sameFile($vaultTree.'/damaged.bin') === $keptBefore['damaged.bin'] && sameFile($vaultTree.'/linked.txt') === $keptBefore['linked.txt'] && is_link($vaultTree.'/outlink')
  && (string)file_get_contents($base.'/outside/secret.txt') === 'secret' && sameFile($driveTree.'/drive.txt') === $keptBefore['drive.txt']);
check('& each it passed over is named with why, & the run ends 1', $firstStatus === 1
  && strpos($firstSaid, '  PASSED OVER '.$vaultTree.'/linked.txt, because it has a second name, & encrypting one would leave the other as it was'.PHP_EOL) !== FALSE
  && strpos($firstSaid, '  PASSED OVER '.$vaultTree.'/linked-too.txt, because it has a second name') !== FALSE
  && strpos($firstSaid, '  PASSED OVER '.$vaultTree.'/Broken/damaged.bin, because it is a file the data key encrypted, & it is not whole'.PHP_EOL) !== FALSE
  && strpos($firstSaid, '  PASSED OVER '.$vaultTree.'/damaged.bin, because it is a file the data key encrypted, & it is not whole'.PHP_EOL) !== FALSE
  && preg_match('/^  Vault {23}[0-9]+ file\(s\) encrypted, [0-9]+ already were, 0 failed$/m', $firstSaid) === 1
  && preg_match('/^  Locked {22}1 file\(s\) encrypted, 0 already were, 0 failed$/m', $firstSaid) === 1 && strpos($firstSaid, 'Drive') === FALSE && strpos($firstSaid, 'Shared') === FALSE
  && logHolds('WARNING!!! --storage --encrypt left something in the libraries as it was.'), $firstSaid);
check('in a shared library, who added a file is recorded again for the file that takes its place, & the record of the file it replaced goes', $teamOutcome === 'copied'
  && openStored($LibraryLoc.'/Locked/report.txt') === 'a plain report' && sameFile($LibraryLoc.'/Locked/report.txt')[0] !== $teamBefore[0]
  && readStorageAuthor($bobLocked, $LibraryLoc.'/Locked/report.txt') === array('bbbbbbbbbbbbbbbbbb', TRUE) && count(namesIn($LibraryLoc.'/Locked/.testapp/Authors')) === count($authorsBefore)
  && !in_array((string)$teamBefore[0], namesIn($LibraryLoc.'/Locked/.testapp/Authors'), TRUE), json_encode(readStorageAuthor($bobLocked, $LibraryLoc.'/Locked/report.txt')));
check('both libraries record the key, nothing is left waiting in an incoming folder, & the lock is kept in Libraries, where no library can be named for it',
  readStorageKeyIds($vaultRecord)[1] === array($testKeyId, '0123456789abcdef') && readStorageKeyIds($bobLocked['KeyRecord']) === array(TRUE, array($testKeyId))
  && namesIn($bobVault['Incoming']) === array() && namesIn($bobLocked['Incoming']) === array() && is_file($LibraryLoc.'/encrypting.lock'));
list ($restoreOutcome, $restoredName) = restoreStorageItem($bobVault, $trashEntries[1]['Name'] === 'trashed.txt' ? $trashEntries[1]['Id'] : $trashEntries[0]['Id']);
check('what is put back from the trash stays encrypted, & is read as it was stored', $restoreOutcome === 'restored' && openStored($vaultTree.'/'.$restoredName) === 'deleted, & still a user\'s', $restoreOutcome);
// A name set aside is still a name of the file, so both are set aside, as an administrator would take the file out of the library.
setAside($vaultTree.'/linked.txt');
setAside($vaultTree.'/linked-too.txt');
setAside($vaultTree.'/damaged.bin');
setAside($vaultTree.'/Broken/damaged.bin');
storageFile($vaultTree.'/late.txt', 'added after the first run');
list ($secondStatus, $secondSaid) = encryptLibraries('');
list ($thirdStatus, $thirdSaid) = encryptLibraries('');
check('with the file with two names & the damaged files taken away, a second run encrypts the one file added since & ends 0, & a third finds nothing to do', $secondStatus === 0
  && preg_match('/^  Vault {23}1 file\(s\) encrypted, [1-9][0-9]* already were, 0 failed$/m', $secondSaid) === 1 && openStored($vaultTree.'/late.txt') === 'added after the first run'
  && $thirdStatus === 0 && preg_match('/^  Vault {23}0 file\(s\) encrypted, [1-9][0-9]* already were, 0 failed$/m', $thirdSaid) === 1
  && preg_match('/^  Locked {22}0 file\(s\) encrypted, 1 already were, 0 failed$/m', $thirdSaid) === 1, $secondSaid.$thirdSaid);
list ($driveStatus, $driveSaid) = encryptLibraries('Drive');
list ($nowhereStatus, $nowhereSaid) = encryptLibraries('Nowhere');
list ($vaultStatus, $vaultSaid) = encryptLibraries('Vault');
check('one library is named to encrypt it alone, & one not at the install level, or not there, is refused', $driveStatus === 1
  && trim($driveSaid) === 'The library Drive is not at the install level, so nothing in it is encrypted. Set its Encryption to install first.' && $nowhereStatus === 1
  && trim($nowhereSaid) === 'There is no library named Nowhere that can be used. Run -v to see each library.' && $vaultStatus === 0 && strpos($vaultSaid, '  Vault') !== FALSE
  && strpos($vaultSaid, 'Locked') === FALSE, $driveSaid.$nowhereSaid.$vaultSaid);
$heldLock = fopen($LibraryLoc.'/encrypting.lock', 'c');
flock($heldLock, LOCK_EX);
list ($lockedOutStatus, $lockedOutSaid) = encryptLibraries('');
flock($heldLock, LOCK_UN);
fclose($heldLock);
check('one runs at a time', $lockedOutStatus === 1 && trim($lockedOutSaid) === 'The libraries are being encrypted already. Wait for that to finish.', $lockedOutSaid);
storageFile($vaultTree.'/more.txt', 'more');
$storageSettings = testSettings(array('TestLibraries' => $encryptedLibraries, 'TestReserve' => 1000000000));
list ($fullStatus, $fullSaid) = encryptLibraries('');
check('a run that would leave the disk less than --Storage Reserve-- stops there, says so, & changes nothing', $fullStatus === 1
  && preg_match('/^  Vault {23}0 file\(s\) encrypted, [0-9]+ already were, 0 failed\. STOPPED, the disk would keep less than --Storage Reserve--$/m', $fullSaid) === 1
  && (string)file_get_contents($vaultTree.'/more.txt') === 'more', $fullSaid);
$storageSettings = testSettings(array('TestLibraries' => $encryptedLibraries));
$keyAside = setAside($keyFile);
list ($keylessStatus, $keylessSaid) = encryptLibraries('');
$moreWithoutKey = (string)file_get_contents($vaultTree.'/more.txt');
if (!rename($keyAside, $keyFile)) testStop('The data key could not be put back.');
$storageSettings = testSettings(array('TestLibraries' => array('Drive' => array('Kind' => 'personal', 'Location' => ''))));
list ($noneStatus, $noneSaid) = encryptLibraries('');
$storageSettings = testSettings(array('TestLibraries' => array_merge($encryptedLibraries, array('Jammed' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install'),
  'Fresh' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install')))));
list ($jammedStatus, $jammedSaid) = encryptLibraries('');
check('nothing is encrypted without the data key, there is nothing to do where no library is at the install level, & a library that cannot record the key is passed over whole',
  $keylessStatus === 1 && trim($keylessSaid) === 'The data key cannot be read, so nothing was encrypted. Run -fp as root, which makes it or says what is wrong with it.'
  && $moreWithoutKey === 'more' && $noneStatus === 1 && strpos($noneSaid, 'No library is at the install level.') !== FALSE && $jammedStatus === 1
  && strpos($jammedSaid, '  '.str_pad('Jammed', 28).'FAILED, the web server account cannot write its own folder in '.$LibraryLoc.'/Jammed, so nothing in it was encrypted'.PHP_EOL) !== FALSE
  && strpos($jammedSaid, '  '.str_pad('Fresh', 28).'NOTHING TO ENCRYPT, it is made on first use'.PHP_EOL) !== FALSE && openStored($vaultTree.'/more.txt') === 'more',
  $keylessSaid.$noneSaid.$jammedSaid);
$storageSettings = testSettings(array('TestLibraries' => $encryptedLibraries));

// The moments that matter, each made to happen by a stand-in for one call, in a namespace that holds its own copy of the functions that make it.
$vaultEncryption = array('Level' => 'install', 'DataKey' => $testDataKey, 'KeyId' => $testKeyId, 'Known' => array($testKeyId, '0123456789abcdef'));
liftFunctionsInto('grown', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile'), array('unlink', 'rmdir', 'rename'));
standInFor('grown', array('fstat', 'rename'));
storageFile($vaultTree.'/growing.txt', 'before');
setHooks(array('fstat' => function ($arguments, $callNumber) use ($vaultTree) { if ($callNumber === 2) file_put_contents($vaultTree.'/growing.txt', ' & after', FILE_APPEND); }));
list ($grownOutcome, $grownJudged) = grown\encryptStoredFile($bobVault, $vaultTree, 'growing.txt', FALSE, $vaultEncryption, 0);
$grownRenames = (int)($TestHookCalls['rename'] ?? 0);
setHooks(array());
check('a file a page changed while it was encrypted is never set aside, is left as the page left it, plain, & is tried again next time', $grownOutcome === 'changed'
  && $grownJudged === TRUE && $grownRenames === 0
  && (string)file_get_contents($vaultTree.'/growing.txt') === 'before & after' && namesIn($bobVault['Incoming']) === array(), $grownOutcome);
liftFunctionsInto('taken', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile'), array('unlink', 'rmdir', 'rename'));
standInFor('taken', array('rename'));
storageFile($vaultTree.'/taken.txt', 'the first file');
setHooks(array('rename' => function ($arguments) use ($vaultTree) { $renamed = rename($arguments[0], $arguments[1]); writeScratchFile($vaultTree.'/taken.txt', 'a page put this here', 0600);
  return array('answer', $renamed); }));
$GLOBALS['TestLog'] = array();
list ($takenOutcome, $takenJudged) = taken\encryptStoredFile($bobVault, $vaultTree, 'taken.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
check('a file whose name a page took while it was encrypted is put beside it, encrypted, & what the page put there is left as it is, & that is a warning', $takenOutcome === 'encrypted'
  && (string)file_get_contents($vaultTree.'/taken.txt') === 'a page put this here' && openStored($vaultTree.'/taken (2).txt') === 'the first file' && namesIn($bobVault['Incoming']) === array()
  && logHolds('WARNING!!! A file was put back beside where it was as '.$vaultTree.'/taken (2).txt, encrypted, because something took its name while it was encrypted.'), $takenOutcome);
liftFunctionsInto('swapped', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile'), array('unlink', 'rmdir', 'rename'));
standInFor('swapped', array('rename'));
storageFile($vaultTree.'/swapped.txt', 'the file that was read');
touch($vaultTree.'/swapped.txt', 1400000000);
$swappedAside = '';
$swappedIn = str_pad('its stand-in', strlen('the file that was read'), '.');
setHooks(array('rename' => function ($arguments, $callNumber) use ($vaultTree, &$swappedAside, $swappedIn) { if ($callNumber === 1) { $swappedAside = setAside($vaultTree.'/swapped.txt');
  writeScratchFile($vaultTree.'/swapped.txt', $swappedIn, 0600); touch($vaultTree.'/swapped.txt', 1400000000); } }));
list ($swappedOutcome, $swappedJudged) = swapped\encryptStoredFile($bobVault, $vaultTree, 'swapped.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
check('a file swapped for another of the same size & time, between the read & the moment it is set aside, is told apart by what it is, & goes back as it was',
  $swappedOutcome === 'changed' && (string)file_get_contents($vaultTree.'/swapped.txt') === $swappedIn && (string)file_get_contents($swappedAside) === 'the file that was read'
  && namesIn($bobVault['Incoming']) === array(), $swappedOutcome);
liftFunctionsInto('heldchange', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile'), array('unlink', 'rmdir', 'rename'));
standInFor('heldchange', array('rename'));
storageFile($vaultTree.'/appended.txt', 'written once');
touch($vaultTree.'/appended.txt', 1300000000);
setHooks(array('rename' => function ($arguments, $callNumber) use ($vaultTree) { if ($callNumber === 1) { file_put_contents($vaultTree.'/appended.txt', ', & added to', FILE_APPEND);
  touch($vaultTree.'/appended.txt', 1300000000); } }));
list ($appendedOutcome) = heldchange\encryptStoredFile($bobVault, $vaultTree, 'appended.txt', FALSE, $vaultEncryption, 0);
storageFile($vaultTree.'/second.txt', 'about to have two names');
setHooks(array('rename' => function ($arguments, $callNumber) use ($vaultTree) { if ($callNumber === 1 && !link($vaultTree.'/second.txt', $vaultTree.'/second-name.txt')) testStop('A second name could not be made.'); }));
list ($secondOutcome) = heldchange\encryptStoredFile($bobVault, $vaultTree, 'second.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
check('a file added to in the moment before it is set aside, its time put back, or given a second name in that moment, goes back as it is, plain, & nothing is lost',
  $appendedOutcome === 'changed' && (string)file_get_contents($vaultTree.'/appended.txt') === 'written once, & added to' && $secondOutcome === 'changed'
  && (string)file_get_contents($vaultTree.'/second.txt') === 'about to have two names' && fileinode($vaultTree.'/second.txt') === fileinode($vaultTree.'/second-name.txt')
  && namesIn($bobVault['Incoming']) === array(), $appendedOutcome.' '.$secondOutcome);
setAside($vaultTree.'/second.txt');
setAside($vaultTree.'/second-name.txt');
liftFunctionsInto('vanished', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile', 'placeStorageItem'), array('unlink', 'rmdir', 'rename'));
standInFor('vanished', array('link'));
storageFile($vaultTree.'/Going/going.txt', 'its folder is going');
touch($vaultTree.'/Going/going.txt', 1550000000);
$goingAside = '';
setHooks(array('link' => function ($arguments, $callNumber) use ($vaultTree, &$goingAside) { if ($callNumber === 1) $goingAside = setAside($vaultTree.'/Going'); }));
list ($vanishedOutcome, $vanishedJudged) = vanished\encryptStoredFile($bobVault, $vaultTree.'/Going', 'going.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
check('a file whose folder a page moved or deleted while it was encrypted is put back at the top of its space, as it was, so nothing is left where a sweep would take it',
  $vanishedOutcome === 'changed' && (string)file_get_contents($vaultTree.'/going.txt') === 'its folder is going' && filemtime($vaultTree.'/going.txt') === 1550000000
  && namesIn($goingAside) === array() && namesIn($bobVault['Incoming']) === array(), $vanishedOutcome.' '.implode(' ', namesIn($bobVault['Incoming'])));
liftFunctionsInto('stuck', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile', 'placeStorageItem'), array('unlink', 'rmdir', 'rename'));
standInFor('stuck', array('link', 'rename'));
storageFile($vaultTree.'/stuck.txt', 'nowhere to go back to');
touch($vaultTree.'/stuck.txt', 1450000000);
setHooks(array('link' => function ($arguments) { return array('answer', FALSE); }, 'rename' => function ($arguments, $callNumber) { if ($callNumber > 1) return array('answer', FALSE); }));
$GLOBALS['TestLog'] = array();
list ($stuckOutcome, $stuckJudged) = stuck\encryptStoredFile($bobVault, $vaultTree, 'stuck.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
$stuckFolders = namesIn($bobVault['Incoming']);
$stuckHeld = $bobVault['Incoming'].'/'.(string)reset($stuckFolders).'/Held';
check('a file that could not be put back is left in the folder it was set aside in, with its own times & the record of where it goes back, the folder is given the time it was found, & that is error 53006, which names it',
  $stuckOutcome === 'failed' && $stuckJudged === TRUE && count($stuckFolders) === 1 && storageEntryIsEncrypting((string)reset($stuckFolders))
  && namesIn(dirname($stuckHeld)) === array('Held', 'Record.json') && (string)file_get_contents($stuckHeld) === 'nowhere to go back to' && filemtime($stuckHeld) === 1450000000
  && filemtime(dirname($stuckHeld)) >= time() - 60 && !file_exists($vaultTree.'/stuck.txt')
  && logHolds('ERROR!!! 53006, A file set aside to be encrypted could not be put back, & is at '.$stuckHeld.'. Move it back by hand. Nothing takes it away, & the next --storage --encrypt or sweep tries again to put it back.'),
  $stuckOutcome.' '.implode("\n", $GLOBALS['TestLog']));
touch(dirname($stuckHeld), time() - 2 * 86400);
list ($stuckSwept, $stuckSweptCount) = sweepStorageFolders($bobVault['Trash'], $bobVault['Incoming'], 30);
check('& the sweep never takes it, two days on as on the first', $stuckSwept === TRUE && $stuckSweptCount === 0 && is_file($stuckHeld) && is_file(dirname($stuckHeld).'/Record.json'));
$GLOBALS['TestLog'] = array();
list ($stuckReturned, $stuckLeft, $stuckSeen, $stuckRecoveryJudged) = recoverEncryptingFolders($bobVault, TRUE);
check('& once it can be, the next run or a sweep puts it back from its record, as it was, says so, & takes the folder away', $stuckReturned === array($vaultTree.'/stuck.txt')
  && $stuckLeft === array() && $stuckSeen === 1 && $stuckRecoveryJudged === TRUE && (string)file_get_contents($vaultTree.'/stuck.txt') === 'nowhere to go back to'
  && filemtime($vaultTree.'/stuck.txt') === 1450000000 && namesIn($bobVault['Incoming']) === array()
  && logHolds('WARNING!!! A file a run of --storage --encrypt left set aside was put back at '.$vaultTree.'/stuck.txt.'), implode("\n", $GLOBALS['TestLog']));
trashStorageItem($bobVault, array(), 'stuck.txt');
list ($trashListed, $trashEntries) = listStorageTrash($bobVault);
$stuckEntry = $bobVault['Trash'].'/'.$trashEntries[0]['Id'];
liftFunctionsInto('purged', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile', 'placeStorageItem'), array('unlink', 'rmdir', 'rename'));
standInFor('purged', array('link'));
$purgedAside = '';
setHooks(array('link' => function ($arguments, $callNumber) use ($stuckEntry, &$purgedAside) { if ($callNumber === 1) $purgedAside = setAside($stuckEntry); }));
$GLOBALS['TestLog'] = array();
list ($purgedOutcome, $purgedJudged) = purged\encryptStoredFile($bobVault, $stuckEntry, 'Item', TRUE, $vaultEncryption, 0);
setHooks(array());
check('what a trash entry held is let go where the entry was deleted forever while it was encrypted, so nothing deleted forever comes back', $purgedOutcome === 'changed'
  && !file_exists($stuckEntry) && namesIn($bobVault['Incoming']) === array() && !in_array(basename($stuckEntry), namesIn($bobVault['Trash']), TRUE)
  && !logHolds('53006') && !file_exists($vaultTree.'/stuck.txt'), $purgedOutcome.' '.implode("\n", $GLOBALS['TestLog']));

// A run that stops at any moment loses nothing, & the next run or a sweep finds what it left. Each moment is left as a run that stopped
// there leaves it, & two are made by killing a run there, in a process of its own, as a power cut or kill -9 would.
storageFile($vaultTree.'/Crash/left.txt', 'set aside when the run stopped');
touch($vaultTree.'/Crash/left.txt', 1500000000);
$leftFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Crash', 'left.txt', FALSE);
$leftRecord = json_decode((string)file_get_contents($leftFolder.'/Record.json'), TRUE);
$leftCopy = lstat($leftFolder.'/Copy');
check('before a file is set aside, where it goes back to & which file its copy is are recorded beside the copy, each name as hexadecimal, & the record is private',
  $leftRecord === array('Place' => 'tree', 'Entry' => '', 'Folder' => array(bin2hex('Crash')), 'Name' => bin2hex('left.txt'), 'Device' => $leftCopy['dev'], 'Copy' => $leftCopy['ino'])
  && (fileperms($leftFolder.'/Record.json') & 0777) === 0600 && storageEntryIsEncrypting(basename($leftFolder)) && !storageEntryIsEncrypting(basename($leftFolder, '.encrypting'))
  && !storageEntryIsEncrypting(basename($leftFolder).'.part'), json_encode($leftRecord));
touch($leftFolder, time() - 3 * 86400);
list ($leftSwept, $leftSweptCount) = sweepStorageFolders($bobVault['Trash'], $bobVault['Incoming'], 30);
check('the sweep never takes a folder a file was set aside in, however long ago it was left', $leftSwept === TRUE && $leftSweptCount === 0 && is_file($leftFolder.'/Held'));
storageFile($vaultTree.'/Crash/fresh.txt', 'set aside a moment ago');
$freshFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Crash', 'fresh.txt', FALSE);
$GLOBALS['TestLog'] = array();
list ($agedReturned, $agedStuck, $agedSeen) = recoverEncryptingFolders($bobVault, FALSE);
$freshWasLeft = is_file($freshFolder.'/Held');
check('where a run may be working, a folder unchanged for a day is seen to, & its file put back where it was, as it was, & one changed since is left to the run',
  $agedReturned === array($vaultTree.'/Crash/left.txt') && $agedStuck === array() && $agedSeen === 1 && $freshWasLeft
  && (string)file_get_contents($vaultTree.'/Crash/left.txt') === 'set aside when the run stopped' && filemtime($vaultTree.'/Crash/left.txt') === 1500000000
  && namesIn($bobVault['Incoming']) === array(basename($freshFolder)) && logHolds('WARNING!!! A file a run of --storage --encrypt left set aside was put back at '.$vaultTree.'/Crash/left.txt.'),
  json_encode($agedReturned).' '.implode("\n", $GLOBALS['TestLog']));
list ($idleReturned, $idleStuck, $idleSeen, $idleJudged) = recoverEncryptingFolders($bobVault, TRUE);
check('& where no run is working, every one is seen to at once', $idleReturned === array($vaultTree.'/Crash/fresh.txt') && $idleStuck === array() && $idleSeen === 1 && $idleJudged === TRUE
  && (string)file_get_contents($vaultTree.'/Crash/fresh.txt') === 'set aside a moment ago' && namesIn($bobVault['Incoming']) === array(), json_encode($idleReturned));
storageFile($vaultTree.'/Crash/placed.txt', 'its copy had its name, & a second in the folder');
$placedFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Crash', 'placed.txt', FALSE);
if (!link($placedFolder.'/Copy', $vaultTree.'/Crash/placed.txt')) testStop('A copy could not be given the name of the file it was made from.');
storageFile($vaultTree.'/Crash/renamed.txt', 'its copy had its name, & no other');
$renamedFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Crash', 'renamed.txt', FALSE);
if (!rename($renamedFolder.'/Copy', $vaultTree.'/Crash/renamed.txt')) testStop('A copy could not be renamed into the place of the file it was made from.');
$GLOBALS['TestLog'] = array();
list ($placedReturned, $placedStuck, $placedSeen) = recoverEncryptingFolders($bobVault, TRUE);
check('where the copy had taken the file\'s name, by its device & inode, the file it took the place of is let go, as the run would have, & nothing is put back',
  $placedReturned === array() && $placedStuck === array() && $placedSeen === 2 && openStored($vaultTree.'/Crash/placed.txt') === 'its copy had its name, & a second in the folder'
  && sameFile($vaultTree.'/Crash/placed.txt')[3] === 1 && openStored($vaultTree.'/Crash/renamed.txt') === 'its copy had its name, & no other' && namesIn($bobVault['Incoming']) === array()
  && logHolds('A run of --storage --encrypt had put the encrypted copy of '.$vaultTree.'/Crash/placed.txt in place, so the file it took the place of was let go.')
  && !logHolds('WARNING!!!'), implode("\n", $GLOBALS['TestLog']));
storageFile($vaultTree.'/Crash/early.txt', 'never set aside');
$earlyBefore = sameFile($vaultTree.'/Crash/early.txt');
$earlyFolder = makeFolder(incomingStoragePath($bobVault['Incoming']).'.encrypting', 0700);
storeEncrypted($earlyFolder.'/Copy', 'never set aside', $testDataKey);
$earlyRecorded = recordEncryptingOrigin($bobVault, $earlyFolder, $vaultTree.'/Crash', 'early.txt', FALSE);
list ($earlyReturned, $earlyStuck, $earlySeen) = recoverEncryptingFolders($bobVault, TRUE);
check('a folder a run that stopped before it set its file aside left holds nothing a file needs, & is taken away, the file left as it was', $earlyRecorded === TRUE
  && $earlyReturned === array() && $earlyStuck === array() && $earlySeen === 1 && namesIn($bobVault['Incoming']) === array() && sameFile($vaultTree.'/Crash/early.txt') === $earlyBefore);
storageFile($vaultTree.'/Crash/taken.txt', 'the file set aside');
$takenFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Crash', 'taken.txt', FALSE);
storageFile($vaultTree.'/Crash/taken.txt', 'a page put this here since');
storageFile($vaultTree.'/Leaving/left-behind.txt', 'its folder went');
$leavingFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Leaving', 'left-behind.txt', FALSE);
$leavingAside = setAside($vaultTree.'/Leaving');
storageFile($vaultTree.'/Pointed/Inner/pointed.txt', 'a folder on its way is a link now');
$pointedFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Pointed/Inner', 'pointed.txt', FALSE);
$pointedAside = setAside($vaultTree.'/Pointed');
makeFolder($base.'/elsewhere/Inner', 0700);
storageLink($vaultTree.'/Pointed', $base.'/elsewhere');
list ($movedReturned, $movedStuck, $movedSeen) = recoverEncryptingFolders($bobVault, TRUE);
sort($movedReturned);
check('a file whose name was taken since goes back beside it, & one whose folder went, or has a link on its way now, which is never followed, goes to the top of its space, & nothing is replaced',
  $movedReturned === array($vaultTree.'/Crash/taken (2).txt', $vaultTree.'/left-behind.txt', $vaultTree.'/pointed.txt') && $movedStuck === array() && $movedSeen === 3
  && (string)file_get_contents($vaultTree.'/Crash/taken.txt') === 'a page put this here since' && (string)file_get_contents($vaultTree.'/Crash/taken (2).txt') === 'the file set aside'
  && (string)file_get_contents($vaultTree.'/left-behind.txt') === 'its folder went' && (string)file_get_contents($vaultTree.'/pointed.txt') === 'a folder on its way is a link now'
  && namesIn($base.'/elsewhere/Inner') === array() && namesIn($leavingAside) === array() && namesIn($bobVault['Incoming']) === array(), json_encode($movedReturned));
list ($aliceVaultReady, $aliceVault) = storageSpace($storageSettings, 'Vault', $alice);
$recordShape = array('Place' => 'tree', 'Entry' => '', 'Folder' => array(), 'Name' => bin2hex('kept.txt'), 'Device' => 1, 'Copy' => 1);
$badRecords = array('that is not JSON' => 'not a record', 'naming a folder of two dots' => json_encode(array_merge($recordShape, array('Folder' => array(bin2hex('..'))))),
  'naming a file with a slash in its name' => json_encode(array_merge($recordShape, array('Name' => bin2hex('a/b')))),
  'naming neither the tree nor the trash' => json_encode(array_merge($recordShape, array('Place' => 'elsewhere'))),
  'naming a trash entry for the tree' => json_encode(array_merge($recordShape, array('Entry' => '20260101000000-0123456789abcdef'))),
  'naming a trash entry that is not one' => json_encode(array_merge($recordShape, array('Place' => 'trash', 'Entry' => '../Files', 'Name' => bin2hex('Item')))),
  'naming a file of a trash entry that is not its Item' => json_encode(array_merge($recordShape, array('Place' => 'trash', 'Entry' => '20260101000000-0123456789abcdef'))),
  'naming its file in capitals' => json_encode(array_merge($recordShape, array('Name' => strtoupper(bin2hex('kept.txt'))))),
  'with a field more' => json_encode(array_merge($recordShape, array('More' => 1))), 'with its device as text' => json_encode(array_merge($recordShape, array('Device' => '1'))),
  'with its fields in another order' => json_encode(array_reverse($recordShape, TRUE)));
$badlyRead = array();
$GLOBALS['TestLog'] = array();
foreach ($badRecords as $caseName => $recordText) {
  $badFolder = setAsideWithRecord($aliceVault, 'kept '.$caseName, $recordText);
  list ($badOutcome, $badPath, $badJudged) = recoverEncryptingFolder($aliceVault, $badFolder);
  if ($badOutcome !== 'stuck' or $badJudged !== TRUE or $badPath !== '' or (string)file_get_contents($badFolder.'/Held') !== 'kept '.$caseName or (string)file_get_contents($badFolder.'/Record.json') !== $recordText
    or !logHolds('ERROR!!! 53006, A file set aside to be encrypted could not be put back, & is at '.$badFolder.'/Held.')) $badlyRead[] = $caseName;
  // An administrator moves it by hand, as error 53006 says, so nothing is left for a later run.
  setAside($badFolder); }
$keptFolder = setAsideWithRecord($bobLocked, 'kept for the library', json_encode(array_merge($recordShape, array('Name' => bin2hex('.testapp')))));
list ($keptOutcome) = recoverEncryptingFolder($bobLocked, $keptFolder);
$keptStill = (string)file_get_contents($keptFolder.'/Held');
setAside($keptFolder);
check('a file whose record is damaged, or names anything but a place in its own space, is never moved or let go, & that is error 53006, which names it',
  $aliceVaultReady === TRUE && $badlyRead === array() && $keptOutcome === 'stuck' && $keptStill === 'kept for the library' && namesIn($aliceVault['Incoming']) === array(), implode(', ', $badlyRead));
storageFile($vaultTree.'/binned.txt', 'in the trash when the run stopped');
storageFile($vaultTree.'/purged-meanwhile.txt', 'deleted forever while it was set aside');
storageFile($vaultTree.'/Album/photo.txt', 'a photo');
storageFile($vaultTree.'/Album/other.txt', 'another photo');
trashStorageItem($bobVault, array(), 'binned.txt');
trashStorageItem($bobVault, array(), 'purged-meanwhile.txt');
trashStorageItem($bobVault, array(), 'Album');
list ($trashListed, $trashNow) = listStorageTrash($bobVault);
$trashIds = array();
foreach ($trashNow as $trashEntry) $trashIds[$trashEntry['Name']] = $trashEntry['Id'];
$binnedEntry = $bobVault['Trash'].'/'.$trashIds['binned.txt'];
$purgedEntry = $bobVault['Trash'].'/'.$trashIds['purged-meanwhile.txt'];
$albumEntry = $bobVault['Trash'].'/'.$trashIds['Album'];
setAsideAsRunWould($bobVault, $binnedEntry, 'Item', TRUE);
setAsideAsRunWould($bobVault, $purgedEntry, 'Item', TRUE);
setAsideAsRunWould($bobVault, $albumEntry.'/Item', 'photo.txt', TRUE);
setAside($purgedEntry);
list ($albumOutcome, $albumName) = restoreStorageItem($bobVault, $trashIds['Album']);
$GLOBALS['TestLog'] = array();
list ($trashReturned, $trashStuck, $trashSeen) = recoverEncryptingFolders($bobVault, TRUE);
list ($trashListed, $trashAfter) = listStorageTrash($bobVault);
$photoId = '';
foreach ($trashAfter as $trashEntry) if ($trashEntry['Name'] === 'photo.txt') $photoId = $trashEntry['Id'];
check('a file the trash held goes back into its entry, one whose entry was deleted forever meanwhile is let go, & one from a folder put back meanwhile goes to the trash as an entry of its own, so it is never lost',
  count($trashReturned) === 2 && in_array($binnedEntry.'/Item', $trashReturned, TRUE) && in_array($bobVault['Trash'], $trashReturned, TRUE) && $trashStuck === array() && $trashSeen === 3
  && (string)file_get_contents($binnedEntry.'/Item') === 'in the trash when the run stopped' && $albumOutcome === 'restored' && namesIn($vaultTree.'/'.$albumName) === array('other.txt')
  && $photoId !== '' && (string)file_get_contents($bobVault['Trash'].'/'.$photoId.'/Item') === 'a photo' && !in_array('purged-meanwhile.txt', namesOf($trashAfter), TRUE)
  && !file_exists($vaultTree.'/photo.txt') && namesIn($bobVault['Incoming']) === array()
  && logHolds('A file a run of --storage --encrypt left set aside was let go, because the trash entry that held it was deleted forever meanwhile.')
  && logHolds('WARNING!!! A file set aside to be encrypted from a folder in the trash of the library Vault was put in that trash as an entry of its own, named photo.txt, because the folder was put back or deleted forever while the file was set aside.'),
  json_encode($trashReturned).' '.implode("\n", $GLOBALS['TestLog']));
storageFile($vaultTree.'/Holiday/beach.txt', 'a beach');
storageFile($vaultTree.'/Holiday/hill.txt', 'a hill');
trashStorageItem($bobVault, array(), 'Holiday');
list ($trashListed, $trashNow) = listStorageTrash($bobVault);
$holidayId = '';
foreach ($trashNow as $trashEntry) if ($trashEntry['Name'] === 'Holiday') $holidayId = $trashEntry['Id'];
liftFunctionsInto('restored', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'returnStoredFile', 'placeStorageItem'), array('unlink', 'rmdir', 'rename'));
standInFor('restored', array('link'));
$holidayOutcome = '';
setHooks(array('link' => function ($arguments, $callNumber) use ($bobVault, $holidayId, &$holidayOutcome) { if ($callNumber === 1) list ($holidayOutcome) = restoreStorageItem($bobVault, $holidayId); }));
$GLOBALS['TestLog'] = array();
list ($restoredOutcome, $restoredJudged) = restored\encryptStoredFile($bobVault, $bobVault['Trash'].'/'.$holidayId.'/Item', 'beach.txt', TRUE, $vaultEncryption, 0);
setHooks(array());
list ($trashListed, $trashAfter) = listStorageTrash($bobVault);
$beachId = '';
foreach ($trashAfter as $trashEntry) if ($trashEntry['Name'] === 'beach.txt') $beachId = $trashEntry['Id'];
check('& a folder the trash held, put back while a file of it was encrypted, comes back without the file, which goes to the trash as an entry of its own, as it was',
  $holidayOutcome === 'restored' && $restoredOutcome === 'changed' && $restoredJudged === TRUE && namesIn($vaultTree.'/Holiday') === array('hill.txt') && $beachId !== ''
  && (string)file_get_contents($bobVault['Trash'].'/'.$beachId.'/Item') === 'a beach' && !file_exists($vaultTree.'/beach.txt') && namesIn($bobVault['Incoming']) === array()
  && logHolds('WARNING!!! A file set aside to be encrypted from a folder in the trash of the library Vault was put in that trash as an entry of its own, named beach.txt'),
  $holidayOutcome.' '.$restoredOutcome.' '.implode("\n", $GLOBALS['TestLog']));
liftFunctionsInto('killed', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile'), array('unlink', 'rmdir', 'rename'));
standInFor('killed', array('rename'));
storageFile($vaultTree.'/Killed/killed.txt', 'the run was killed with this set aside');
touch($vaultTree.'/Killed/killed.txt', 1600000000);
setHooks(array('rename' => function ($arguments) { $renamed = rename($arguments[0], $arguments[1]); killThisRun(); return array('answer', $renamed); }));
$killedRun = runUntilKilled(function () use ($bobVault, $vaultTree, $vaultEncryption) { killed\encryptStoredFile($bobVault, $vaultTree.'/Killed', 'killed.txt', FALSE, $vaultEncryption, 0); });
setHooks(array());
$killedFolders = namesIn($bobVault['Incoming']);
check('a run killed the moment it set a file aside leaves the file, its copy & the record of where it goes back, together, & nothing where the file was',
  $killedRun === 'killed' && count($killedFolders) === 1 && storageEntryIsEncrypting((string)reset($killedFolders))
  && namesIn($bobVault['Incoming'].'/'.(string)reset($killedFolders)) === array('Copy', 'Held', 'Record.json') && !file_exists($vaultTree.'/Killed/killed.txt'), $killedRun.' '.json_encode($killedFolders));
liftFunctionsInto('killedlate', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'placeStorageItem'), array('unlink', 'rmdir', 'rename'));
standInFor('killedlate', array('link'));
storageFile($vaultTree.'/Killed/late.txt', 'killed once its copy had its name');
setHooks(array('link' => function ($arguments) { $linked = link($arguments[0], $arguments[1]); killThisRun(); return array('answer', $linked); }));
$lateRun = runUntilKilled(function () use ($bobVault, $vaultTree, $vaultEncryption) { killedlate\encryptStoredFile($bobVault, $vaultTree.'/Killed', 'late.txt', FALSE, $vaultEncryption, 0); });
setHooks(array());
check('& one killed the moment its copy took the file\'s name leaves the copy under two names & the file set aside', $lateRun === 'killed'
  && openStored($vaultTree.'/Killed/late.txt') === 'killed once its copy had its name' && sameFile($vaultTree.'/Killed/late.txt')[3] === 2 && count(namesIn($bobVault['Incoming'])) === 2, $lateRun);
$GLOBALS['TestLog'] = array();
list ($afterKillStatus, $afterKillSaid) = encryptLibraries('Vault');
check('the next run puts back what a killed run set aside, & says so, sees as done the copy that had the file\'s name, encrypts what it put back, & ends 0',
  $afterKillStatus === 0 && strpos($afterKillSaid, '  PUT BACK '.$vaultTree.'/Killed/killed.txt, which a run had left set aside'.PHP_EOL) !== FALSE && substr_count($afterKillSaid, 'PUT BACK') === 1
  && openStored($vaultTree.'/Killed/killed.txt') === 'the run was killed with this set aside' && filemtime($vaultTree.'/Killed/killed.txt') === 1600000000
  && openStored($vaultTree.'/Killed/late.txt') === 'killed once its copy had its name' && sameFile($vaultTree.'/Killed/late.txt')[3] === 1 && namesIn($bobVault['Incoming']) === array(),
  $afterKillSaid.implode("\n", $GLOBALS['TestLog']));
liftFunctionsInto('synced', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'recordEncryptingOrigin'), array('unlink', 'rmdir', 'rename'));
standInFor('synced', array('fsync', 'rename'));
storageFile($vaultTree.'/synced.txt', 'on the disk before it is set aside');
$syncsBeforeAside = -1;
setHooks(array('rename' => function ($arguments, $callNumber) use (&$syncsBeforeAside) { if ($callNumber === 1) $syncsBeforeAside = (int)($GLOBALS['TestHookCalls']['fsync'] ?? 0); }));
list ($syncedOutcome) = synced\encryptStoredFile($bobVault, $vaultTree, 'synced.txt', FALSE, $vaultEncryption, 0);
// The copy is handed to the disk first & the record second, so a stand-in that refuses one call refuses one of them alone.
setHooks(array('fsync' => function ($arguments, $callNumber) { if ($callNumber === 1) return array('answer', FALSE); }));
storageFile($vaultTree.'/unsynced.txt', 'the disk would not take its copy');
$unsyncedBefore = sameFile($vaultTree.'/unsynced.txt');
list ($unsyncedOutcome) = synced\encryptStoredFile($bobVault, $vaultTree, 'unsynced.txt', FALSE, $vaultEncryption, 0);
$unsyncedRenames = (int)($TestHookCalls['rename'] ?? 0);
setHooks(array('fsync' => function ($arguments, $callNumber) { if ($callNumber === 2) return array('answer', FALSE); }));
storageFile($vaultTree.'/unsynced-record.txt', 'the disk would not take its record');
$unsyncedRecordBefore = sameFile($vaultTree.'/unsynced-record.txt');
$GLOBALS['TestLog'] = array();
list ($unsyncedRecordOutcome) = synced\encryptStoredFile($bobVault, $vaultTree, 'unsynced-record.txt', FALSE, $vaultEncryption, 0);
$unsyncedRecordRenames = (int)($TestHookCalls['rename'] ?? 0);
setHooks(array());
check('the copy & the record of where its file goes back are each on the disk before the file is set aside, & a file whose copy, or record, the disk would not take is never set aside',
  $syncedOutcome === 'encrypted' && $syncsBeforeAside === 2 && openStored($vaultTree.'/synced.txt') === 'on the disk before it is set aside' && $unsyncedOutcome === 'failed'
  && $unsyncedRenames === 0 && sameFile($vaultTree.'/unsynced.txt') === $unsyncedBefore && $unsyncedRecordOutcome === 'failed' && $unsyncedRecordRenames === 0
  && sameFile($vaultTree.'/unsynced-record.txt') === $unsyncedRecordBefore && namesIn($bobVault['Incoming']) === array()
  && logHolds('WARNING!!! The file '.$vaultTree.'/unsynced-record.txt was not encrypted, because where it is could not be recorded in '),
  $syncedOutcome.' '.$syncsBeforeAside.' '.$unsyncedOutcome.' '.$unsyncedRecordOutcome);
liftFunctionsInto('unrecorded', $storageCoreFile, array('recordStorageKeyId'), array('unlink', 'rename'));
standInFor('unrecorded', array('fsync'));
$unrecordedPath = makeFolder($base.'/records/unsynced', 0700).'/Encryption';
setHooks(array('fsync' => function ($arguments) { return array('answer', FALSE); }));
$unrecordedKept = unrecorded\recordStorageKeyId($unrecordedPath, $testKeyId);
setHooks(array());
check('a record of the keys the disk would not take is never put in place, so it never names a key it may not hold', $unrecordedKept === FALSE && !file_exists($unrecordedPath)
  && namesIn(dirname($unrecordedPath)) === array());
storageFile($vaultTree.'/Swept/swept.txt', 'the sweep puts this back');
$sweptFolder = setAsideAsRunWould($bobVault, $vaultTree.'/Swept', 'swept.txt', FALSE);
storageFile($LibraryLoc.'/Locked/notes.txt', 'the sweep puts this back too');
$sharedFolder = setAsideAsRunWould($bobLocked, $LibraryLoc.'/Locked', 'notes.txt', FALSE);
$heldLock = fopen($LibraryLoc.'/encrypting.lock', 'c');
flock($heldLock, LOCK_EX);
list ($busySwept) = sweepStorage($storageSettings);
$busyLeft = (is_file($sweptFolder.'/Held') && is_file($sharedFolder.'/Held'));
flock($heldLock, LOCK_UN);
fclose($heldLock);
$GLOBALS['TestLog'] = array();
list ($idleSwept) = sweepStorage($storageSettings);
check('a sweep leaves what a run may still be using while a run holds the lock, & puts back what runs left, personal & shared, once none does', $busySwept === TRUE && $busyLeft
  && $idleSwept === TRUE && (string)file_get_contents($vaultTree.'/Swept/swept.txt') === 'the sweep puts this back' && (string)file_get_contents($LibraryLoc.'/Locked/notes.txt') === 'the sweep puts this back too'
  && namesIn($bobVault['Incoming']) === array() && namesIn($bobLocked['Incoming']) === array(), implode("\n", $GLOBALS['TestLog']));
storageFile($LibraryLoc.'/Locked/credited.txt', 'bob added this');
list ($creditWasRecorded) = recordStorageAuthors($bobLocked, $LibraryLoc.'/Locked/credited.txt');
$creditedBefore = sameFile($LibraryLoc.'/Locked/credited.txt');
$creditedFolder = setAsideAsRunWould($bobLocked, $LibraryLoc.'/Locked', 'credited.txt', FALSE);
if (!link($creditedFolder.'/Copy', $LibraryLoc.'/Locked/credited.txt')) testStop('A copy could not be given the name of the file it was made from.');
list ($creditedReturned, $creditedStuck, $creditedSeen) = recoverEncryptingFolders($bobLocked, TRUE);
check('in a shared library, where the copy had taken the file\'s name, who added the file is recorded for the copy, as the run would have, & the record of the file it took the place of goes',
  $creditWasRecorded === TRUE && $creditedSeen === 1 && $creditedReturned === array() && openStored($LibraryLoc.'/Locked/credited.txt') === 'bob added this'
  && readStorageAuthor($bobLocked, $LibraryLoc.'/Locked/credited.txt') === array('bbbbbbbbbbbbbbbbbb', TRUE)
  && !in_array((string)$creditedBefore[0], namesIn($LibraryLoc.'/Locked/.testapp/Authors'), TRUE) && namesIn($bobLocked['Incoming']) === array(),
  json_encode(readStorageAuthor($bobLocked, $LibraryLoc.'/Locked/credited.txt')));
liftFunctionsInto('unwritten', $storageCoreFile, array('encryptStoredFile', 'placeEncryptedStoredFile', 'recordEncryptingOrigin'), array('unlink', 'rmdir', 'rename'));
standInFor('unwritten', array('fopen'));
storageFile($vaultTree.'/unrecorded.txt', 'where it is could not be written down');
$unrecordedBefore = sameFile($vaultTree.'/unrecorded.txt');
setHooks(array('fopen' => function ($arguments) { if (substr((string)$arguments[0], -12) === '/Record.json') return array('answer', FALSE); }));
$GLOBALS['TestLog'] = array();
list ($unwrittenOutcome, $unwrittenJudged) = unwritten\encryptStoredFile($bobVault, $vaultTree, 'unrecorded.txt', FALSE, $vaultEncryption, 0);
setHooks(array());
check('a file is never set aside where it cannot be recorded first, & is left as it was, & that is a warning', $unwrittenOutcome === 'failed' && $unwrittenJudged === TRUE
  && sameFile($vaultTree.'/unrecorded.txt') === $unrecordedBefore && (string)file_get_contents($vaultTree.'/unrecorded.txt') === 'where it is could not be written down'
  && namesIn($bobVault['Incoming']) === array() && logHolds('WARNING!!! The file '.$vaultTree.'/unrecorded.txt was not encrypted, because where it is could not be recorded in '),
  $unwrittenOutcome.' '.implode("\n", $GLOBALS['TestLog']));

// What -v says, & what -fp reads, of libraries at the install level.
$secretDevice = lstat($SecretLoc)['dev'];
$storageSettings = testSettings(array('TestLibraries' => array_merge($encryptedLibraries, array('Fresh' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'install')))));
$vaultRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Vault'], 0, $secretDevice, TRUE);
$lockedRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Locked'], 0, $secretDevice, TRUE);
$freshRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Fresh'], 0, $secretDevice, TRUE);
$apartRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Vault'], 0, -5, TRUE);
$driveRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Drive'], 0, $secretDevice, TRUE);
$unloadedRow = describeStorageLibrary($storageSettings, $storageSettings['Libraries']['Vault'], 0, $secretDevice, FALSE);
check('-v says which libraries are encrypted, & which of those are on the disk the data key is on, because a copy of that disk carries both',
  $vaultRow === 'OK, personal, encrypted, '.$LibraryLoc.'/Vault, on the disk its data key is on'
  && $lockedRow === 'OK, shared, encrypted, everyone write, '.$LibraryLoc.'/Locked, on the disk its data key is on'
  && $freshRow === 'OK, personal, encrypted, made on first use at '.$LibraryLoc.'/Fresh, on the disk its data key is on' && $apartRow === 'OK, personal, encrypted, '.$LibraryLoc.'/Vault'
  && $driveRow === 'OK, personal, '.$LibraryLoc.'/Drive', $vaultRow.' | '.$lockedRow.' | '.$freshRow.' | '.$apartRow.' | '.$driveRow);
check('& that one fails where the Encryption Core cannot encrypt', $unloadedRow === 'FAILED, it is at the install level, & the Encryption Core or PHP\'s sodium extension is unavailable, so nothing can be written to it',
  $unloadedRow);
list ($keyRowText, $keyRowFailed) = describeDataKey(TRUE);
check('& says the data key is there, by its identifier', $keyRowText === 'OK, key '.$testKeyId.', root:www-data 0640. Back it up with the libraries' && $keyRowFailed === FALSE, $keyRowText);
list ($keysStatus, $keysSaid) = (function () { ob_start(); $keysStatus = printStorageKeyRecords(); return array($keysStatus, (string)ob_get_clean()); })();
check('--storage --keys prints each key each library records, a line each, & last that every record was read', $keysStatus === 0
  && $keysSaid === 'KeyId '.$testKeyId.' Vault'.PHP_EOL.'KeyId 0123456789abcdef Vault'.PHP_EOL.'KeyId '.$testKeyId.' Locked'.PHP_EOL.'Records read'.PHP_EOL, $keysSaid);
$keptRecord = (string)file_get_contents($vaultRecord);
writeScratchFile($vaultRecord, 'not a record', 0600);
list ($badKeysStatus, $badKeysSaid) = (function () { ob_start(); $keysStatus = printStorageKeyRecords(); return array($keysStatus, (string)ob_get_clean()); })();
list ($badListed, $badEntries, $badCut, $badFinding) = listStorageFolder($bobVault, array());
$GLOBALS['TestLog'] = array();
list ($badReadState) = readAs($bobVault, $vaultTree.'/plain.txt');
writeScratchFile($vaultRecord, $keptRecord, 0600);
check('& where a record cannot be read, says so last & ends 1, so -fp makes no key, while the library still lists & sends nothing', $badKeysStatus === 1
  && $badKeysSaid === 'KeyId '.$testKeyId.' Locked'.PHP_EOL.'Records unreadable'.PHP_EOL && $badListed === TRUE && $badReadState === 'unavailable', $badKeysSaid);

finish('test_storage');
