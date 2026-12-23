<?php
// / -----------------------------------------------------------------------------------
// / Copyright information ...
// / HRCloud3, Copyright on 11/26/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application information ...
// / HRCloud3 is a home-hosted cloud storage platform built on the HRProprietary Engine.
// / It answers the Engine's commands, & draws its pages from the components of an interface through the Engine's Page Core.
// /
// / File information ...
// / v1.1.6.
// / HRCloud3's entry point, begun from the HRProprietary Engine's Starter.
// / It boots through the kernel as every application on the Engine does, & supplies only what the
// / contract asks of an application: its pins, its name before config.php is read, its half of
// / config.php & its contract. Everything else is the kernel's & the Engine's.
// / From v1.1.0 it holds HRAI, the assistant on the home page, which reads what a user asks by rules, on this server alone, & does it
// / through the Engine's Storage Core, as the Files page would.
// / From v1.1.2 it offers an administrator the Admin page, which shows what this server runs, its libraries, its accounts & what it
// / warned about recently, & lets the administrator confirm, disable or enable an account, or end its sign ins, through the Engine's
// / Authentication Core, each with their password again.
// / From v1.1.4 it offers apps, through the Engine's App Core, each in a sandboxed frame of a page of its own, & Notes is the first. Its
// / own pages are drawn in no frame, its own included.
// / From v1.1.6 a file of a kind an app opens is opened with it from the Files page, which hands the app that one file to read, & Images
// / & Music are the first apps that do.
// / Documentation/Build/Tests/test_hrcloud3-cli.php installs & runs it.
// /
// / Hardware requirements ...
// / This application requires at least a Raspberry Pi Model B+ or greater.
// / This application will run on just about any x86 or x64 computer.
// /
// / Dependency requirements ...
// / The authoritative list of dependencies is Resources/Engine/depends.php & Resources/Contract/depends.php, the Engine's half & the application's, & nothing else.
// / Run  php cloudCore.php -v  to see what this installation has.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to verify that this installation is complete, current & usable.
// / Accepts nothing. Returns a verification boolean, the path of the config file, the version
// / versionInfo.php reports & the core loaded flag, in that order.
// / The pins below are this application's, & they are all it supplies. Each Engine component is
// / pinned exactly, at the version it declares, & config.php at the oldest one this file accepts.
// / Everything else is the kernel's verifyInstallationState(), which every application on the
// / Engine boots through. It finds who runs this process, reads versionInfo.php & config.php, checks
// / both against these pins, derives every location & reads the install secret. Every failure other
// / than the secret halts there, because nothing downstream can run without a config file or against
// / a mismatched component.
// / An application that serves pages also pins the Page Core, its interfaces & its language packs, as $RequiredPageCoreVersion,
// / $RequiredInterfaceVersion & $RequiredLanguageVersion. An interface is an exact match, & a language pack is compared & warned about,
// / because the Page Core loads it over a baseline pack string by string.
// / An application that keeps its users' files in libraries pins the Storage Core, as $RequiredStorageCoreVersion, from v1.0.0.
// / One that keeps a library's files encrypted pins the Encryption Core too, as $RequiredEncryptionCoreVersion, from v1.0.2, & from v1.0.3
// / the Authentication Core it pins keeps each user's own key, for a library at the user level. From v1.0.4 a user may raise their own
// / space in a library as far as its EncryptionUpTo lets them, & --Recovery Keys-- says whether they may make a recovery key. From
// / v1.0.5 a listing that finds a plain file in a space recorded as converted has its user's page convert the space again. From v1.1.0
// / a library above none seals each name in it, & the Authentication Core it pins may ask a user to agree to this server's terms of
// / service & privacy policy. From v1.1.1 the Engine it pins is canon v5.1.0's, which carries every change HRCloud3 made to it until
// / then, & the Storage & Encryption Cores it pins compress what a library whose Compression is on, or offered & chosen, keeps encrypted.
// / From v1.1.2 the Authentication Core it pins lets an administrator's page see & change accounts, & the Engine reads the log for it.
// / A pin ending ur names an Engine component HRCloud3 changed, which Documentation/ENGINE_RECONCILIATION_HRCLOUD3.txt says how.
function verifyInstallation() {
  // / Set variables.
  global $HRCloud3Version, $EngineApplicationVersion, $RequiredConfigVersion, $RequiredSetupCoreVersion, $RequiredDependencyCoreVersion, $RequiredDependsVersion, $RequiredPipelineCoreVersion, $RequiredWorkflowCoreVersion, $RequiredAuthenticationCoreVersion, $RequiredEmailCoreVersion, $RequiredEventCoreVersion, $RequiredEngineVersion, $RequiredConfigScript, $RequiredSecretVersion, $RequiredPageCoreVersion, $RequiredStorageCoreVersion, $RequiredEncryptionCoreVersion, $RequiredAppCoreVersion, $RequiredInterfaceVersion, $RequiredLanguageVersion, $CoreLoaded, $Version, $EnableMemoryProtection;
  $InstallationIsVerified = FALSE;
  $ConfigFile = '';
  // / Every file of this application's own refuses to run unless this is set, so it is set before the kernel reads one.
  $CoreLoaded = TRUE;
  // / This application's own version, which Resources/versionInfo.php must report as well.
  // / It is handed to the Engine here, where it is defined, so there is only ever one copy.
  $HRCloud3Version = 'v1.1.6';
  $HRCloud3Version = ltrim($HRCloud3Version, 'vV');
  $EngineApplicationVersion = $HRCloud3Version;
  // / The oldest config.php this file accepts, which -v reports beside the version config.php carries. A newer one is fine.
  // / It is advisory. The kernel requires every setting either half of the template names, by its name, & halts with 28000 & names each
  // / one a config.php lacks, whatever its version, until --config --repair adds it & stamps config.php with this. So it moves only with
  // / this application's half, with $ConfigVersion there, as that half's own note says, & a setting the Engine's half adds does not move
  // / it, as v1.1.5's --Sign In Upload Pass Window-- did not.
  $RequiredConfigVersion = 'v1.1.1';
  $RequiredConfigVersion = ltrim($RequiredConfigVersion, 'vV');
  // / Each Engine core, & this application's half of the dependency manifest, is an exact match.
  // / A component built for another release may not be called safely, so it is judged before it is loaded.
  // / php cloudCore.php --build --pins --write writes each of these from the file it names, so none is moved by hand.
  $RequiredSetupCoreVersion = 'v5.1.2';
  $RequiredSetupCoreVersion = ltrim($RequiredSetupCoreVersion, 'vV');
  $RequiredDependencyCoreVersion = 'v5.1.0';
  $RequiredDependencyCoreVersion = ltrim($RequiredDependencyCoreVersion, 'vV');
  $RequiredDependsVersion = 'v0.9.8';
  $RequiredDependsVersion = ltrim($RequiredDependsVersion, 'vV');
  $RequiredPipelineCoreVersion = 'v5.1.0';
  $RequiredPipelineCoreVersion = ltrim($RequiredPipelineCoreVersion, 'vV');
  $RequiredWorkflowCoreVersion = 'v4.3.1';
  $RequiredWorkflowCoreVersion = ltrim($RequiredWorkflowCoreVersion, 'vV');
  $RequiredAuthenticationCoreVersion = 'v5.1.5ur';
  $RequiredAuthenticationCoreVersion = ltrim($RequiredAuthenticationCoreVersion, 'vV');
  $RequiredEmailCoreVersion = 'v5.0.0';
  $RequiredEmailCoreVersion = ltrim($RequiredEmailCoreVersion, 'vV');
  $RequiredEventCoreVersion = 'v4.3.1';
  $RequiredEventCoreVersion = ltrim($RequiredEventCoreVersion, 'vV');
  $RequiredPageCoreVersion = 'v5.1.0ur';
  $RequiredPageCoreVersion = ltrim($RequiredPageCoreVersion, 'vV');
  $RequiredStorageCoreVersion = 'v5.1.0ur';
  $RequiredStorageCoreVersion = ltrim($RequiredStorageCoreVersion, 'vV');
  $RequiredEncryptionCoreVersion = 'v5.1.0ur';
  $RequiredEncryptionCoreVersion = ltrim($RequiredEncryptionCoreVersion, 'vV');
  $RequiredAppCoreVersion = 'v5.1.4ur';
  $RequiredAppCoreVersion = ltrim($RequiredAppCoreVersion, 'vV');
  // / Every interface, & every language pack, this release ships.
  $RequiredInterfaceVersion = 'v1.1.6';
  $RequiredInterfaceVersion = ltrim($RequiredInterfaceVersion, 'vV');
  $RequiredLanguageVersion = 'v1.1.6';
  $RequiredLanguageVersion = ltrim($RequiredLanguageVersion, 'vV');
  // / The Engine is an exact match as well. It is bundled with this application rather than installed
  // / beside it, so the pin & the file it points at are replaced together. The build runs inside the
  // / Engine & cannot write this pin, so it is moved by hand, with the version engine.php declares.
  $RequiredEngineVersion = 'v5.1.5ur';
  $RequiredEngineVersion = ltrim($RequiredEngineVersion, 'vV');
  // / The bootstrap script & the install secret, each an exact match. The secret's is the format
  // / of a file the kernel writes, so no shipped file declares it & it is moved by hand.
  $RequiredConfigScript = 'v4.0.1';
  $RequiredConfigScript = ltrim($RequiredConfigScript, 'vV');
  $RequiredSecretVersion = 'v3.7.7';
  $RequiredSecretVersion = ltrim($RequiredSecretVersion, 'vV');
  // / The kernel verifies the installation against the pins above.
  list ($InstallationIsVerified, $ConfigFile) = verifyInstallationState(__FILE__, $HRCloud3Version, $RequiredConfigVersion);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $InstallationIsVerified, $ConfigFile & $CoreLoaded are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection);
  return array($InstallationIsVerified, $ConfigFile, $Version, $CoreLoaded); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to verify that every input a request carries is properly sanitized.
// / Accepts nothing. Returns a validity boolean, the two session tokens, & the page, interface, language & color asked for, in that order.
// / A session's tokens are read from a form, & the kernel derives a session's identity from them. A command line carries no token,
// / so both are empty there & the kernel makes a pair.
// / The page, interface, language & color may ride in a form or in the address, so an address can be shared that opens in a
// / language. Each is a name the Page Core holds to what is offered, so one that names nothing offered is simply not used.
// / The account fields are the Authentication Core's own, which reads & checks each itself, so none is read here.
// / An application reads each input it accepts here, through sanitize(), & nowhere else.
function verifyInputs() {
  // / Set variables.
  global $EnableMemoryProtection;
  $InputsAreVerified = TRUE;
  $Token1 = $Token2 = $PageRequested = $InterfaceRequested = $LanguageRequested = $ColorRequested = '';
  $variableIsSanitized = array();
  $sanitizedCheck = FALSE;
  $checkIndex = 0;
  if (isset($_POST['Token1'])) list ($Token1, $variableIsSanitized[$checkIndex++]) = sanitize($_POST['Token1'], TRUE);
  if (isset($_POST['Token2'])) list ($Token2, $variableIsSanitized[$checkIndex++]) = sanitize($_POST['Token2'], TRUE);
  if (isset($_POST['page']) && is_string($_POST['page'])) list ($PageRequested, $variableIsSanitized[$checkIndex++]) = sanitize($_POST['page'], TRUE);
  else if (isset($_GET['page']) && is_string($_GET['page'])) list ($PageRequested, $variableIsSanitized[$checkIndex++]) = sanitize($_GET['page'], TRUE);
  if (isset($_POST['interface']) && is_string($_POST['interface'])) list ($InterfaceRequested, $variableIsSanitized[$checkIndex++]) = sanitize($_POST['interface'], TRUE);
  else if (isset($_GET['interface']) && is_string($_GET['interface'])) list ($InterfaceRequested, $variableIsSanitized[$checkIndex++]) = sanitize($_GET['interface'], TRUE);
  if (isset($_POST['language']) && is_string($_POST['language'])) list ($LanguageRequested, $variableIsSanitized[$checkIndex++]) = sanitize($_POST['language'], TRUE);
  else if (isset($_GET['language']) && is_string($_GET['language'])) list ($LanguageRequested, $variableIsSanitized[$checkIndex++]) = sanitize($_GET['language'], TRUE);
  if (isset($_POST['color']) && is_string($_POST['color'])) list ($ColorRequested, $variableIsSanitized[$checkIndex++]) = sanitize($_POST['color'], TRUE);
  else if (isset($_GET['color']) && is_string($_GET['color'])) list ($ColorRequested, $variableIsSanitized[$checkIndex++]) = sanitize($_GET['color'], TRUE);
  // / Check the list of error check results & see if any errors occurred.
  foreach ($variableIsSanitized as $sanitizedCheck) if (!$sanitizedCheck) $InputsAreVerified = FALSE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $InputsAreVerified, the tokens & the four names are not purged, because they are return values.
  purgeSensitiveMemory($EnableMemoryProtection, $variableIsSanitized, $sanitizedCheck, $checkIndex);
  return array($InputsAreVerified, $Token1, $Token2, $PageRequested, $InterfaceRequested, $LanguageRequested, $ColorRequested); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to set this application's own global variables for the session.
// / Accepts nothing. Returns a validity boolean, which is TRUE once every one has been set.
// / The Engine's are set before this runs, by the Engine's startEngine(), & the data locations by the kernel.
// / HRCloud3 keeps none of its own yet, so this is where it sets the first of them.
function verifyGlobals() {
  // / Set variables.
  global $EnableMemoryProtection;
  $GlobalsAreVerified = TRUE;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $GlobalsAreVerified is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return array($GlobalsAreVerified); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to describe this application's own half of config.php to the configuration utility.
// / Accepts nothing. Returns the model, keyed by section, which the contract names in $EngineConfigModelProvider.
// / The Engine models its own half in engineConfigModel(), & --config reads the two as one.
// / This array changes when this application's half of the template, Resources/Contract/config-template.php, changes.
// / A section the Engine's half shares is one section, & its name must match config.php exactly.
// / Each variable carries its Type, the variable it Depends on, & the Description config.php gives it.
// / HRCloud3's own settings say which interfaces, languages & colors are offered, which the Page Core reads through the contract's map,
// / & which libraries users keep files in, which the Storage Core reads through it, from v1.0.0, & which documents a user may be asked
// / to agree to, which the Authentication Core reads through it, from v1.1.0.
function applicationConfigModel() {
  // / Set variables.
  global $EnableMemoryProtection;
  $ConfigModel = array();
  $ConfigModel = array(
    // / $ConfigVersion is declared above the first section header, so it belongs to no section.
    // / It is modelled here as read only, so no reset & no edit touches it.
    'Unsectioned' => array('Writable' => FALSE, 'Variables' => array(
      'ConfigVersion' => array('Type' => 'version', 'Depends' => '', 'Description' => 'Config Version. Read only. Raised by an update & by a repair.'))),
    'Interface Information' => array('Writable' => TRUE, 'Variables' => array(
      'SupportedInterfaces' => array('Type' => 'array', 'Default' => "array('Default')", 'Depends' => '', 'Description' => 'Supported Interfaces'),
      'DefaultInterface' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Default Interface'),
      'AllowUserSelectableInterface' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Allow User Selectable Interface'),
      'SupportedLanguages' => array('Type' => 'array', 'Default' => "array('en' => 'English')", 'Depends' => '', 'Description' => 'Supported Languages'),
      'DefaultLanguage' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Default Language'),
      'AllowUserSelectableLanguage' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Allow User Selectable Language'),
      'SupportedColors' => array('Type' => 'array', 'Default' => 'array()', 'Depends' => '', 'Description' => 'Supported Colors'),
      'DefaultColor' => array('Type' => 'string', 'Depends' => '', 'Description' => 'Default Color'),
      'AllowUserSelectableColor' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Allow User Selectable Color'),
      'MarkPageComponents' => array('Type' => 'bool', 'Depends' => '', 'Description' => 'Mark Page Components'))),
    // / The libraries & how long a trash keeps what is deleted, which the Engine's Storage Core reads through the contract's map, from v1.0.0.
    'Storage Information' => array('Writable' => TRUE, 'Variables' => array(
      'Libraries' => array('Type' => 'array', 'Depends' => 'EnableAuthentication', 'Description' => 'Libraries'),
      'TrashLifetime' => array('Type' => 'int', 'Depends' => 'EnableAuthentication', 'Description' => 'Trash Lifetime'))),
    // / The terms of service & the privacy policy a user may be asked to agree to, which the Engine's Authentication Core reads through the
    // / contract's map, from v1.1.0.
    'Agreement Information' => array('Writable' => TRUE, 'Variables' => array(
      'TermsOfServiceFile' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'Description' => 'Terms Of Service File'),
      'PrivacyPolicyFile' => array('Type' => 'string', 'Depends' => 'EnableAuthentication', 'Description' => 'Privacy Policy File'),
      'RequireAgreement' => array('Type' => 'bool', 'Depends' => 'EnableAuthentication', 'Description' => 'Require Agreement'),
      'RequireAgreementAgain' => array('Type' => 'bool', 'Depends' => 'RequireAgreement', 'Description' => 'Require Agreement Again'))));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ConfigModel is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection);
  return $ConfigModel; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the help -h prints what only this application knows.
// / Accepts nothing. Returns the description, the arguments, the sections & the address the Engine's showHelpInfo() prints, keyed by those names.
// / The help is the Engine's, so it lists the Engine's commands itself. HRCloud3 has no command of its own yet.
function applicationHelpInfo() {
  // / Set variables.
  $HelpInfo = array(
    'Description' => 'A home-hosted cloud storage platform built on the HRProprietary Engine.',
    'Arguments' => array(),
    'Sections' => array(
      'Documentation' => array(
        '  README.md                                   What HRCloud3 is, & where its rebuild stands.',
        '  Documentation/CHANGELOG.txt                 Every change made to HRCloud3, newest first.',
        '  Documentation/ABOUT_AUTHENTICATION.txt      Accounts, & the  --account  commands that manage them.',
        '  Documentation/ABOUT_PAGES.txt               How a page is built from an interface, & what -v says of each.',
        '  Documentation/ABOUT_STORAGE.txt             Libraries, the Files page, the trash & what each keeps.',
        '  Documentation/ABOUT_ENCRYPTION.txt          Encrypted libraries, the data key & what they protect.',
        '  Documentation/CREATING_INTERFACES.txt       What an interface of HRCloud3\'s is, & how to make one.',
        '  Documentation/ERROR_DESCRIPTIONS.txt        Every warning & numbered error, its cause & its fix.')),
    'Address' => 'https://github.com/zelon88/HRCloud3');
  return $HelpInfo; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give the report -v prints what only this application knows, which the contract names in $EngineReportProvider, from v1.1.0.
// / Accepts nothing. Returns the report's sections, keyed by where each goes, as the Engine's showVersionReport() reads them.
// / Where accounts are on, a section of its own says which of the terms of service & the privacy policy are offered & whether a user
// / must agree to them, as the Engine's Authentication Core describes them, & fails where one is named & cannot be read.
// / Nothing is made, changed or logged, because -v changes nothing.
function applicationReportSections() {
  // / Set variables.
  global $EnableMemoryProtection;
  $ReportSections = array();
  $rowText = '';
  $rowFailed = FALSE;
  if (function_exists('authenticationIsOn') && authenticationIsOn() && function_exists('describeAgreement')) {
    list ($rowText, $rowFailed) = describeAgreement();
    $ReportSections = array('SectionsAfterSwitchedOff' => array('Agreement' => array(array('Label' => 'Documents', 'Text' => $rowText, 'Failed' => $rowFailed)))); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $ReportSections is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $rowText, $rowFailed);
  return $ReportSections; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the pages a user may go to, from v1.0.0.
// / Accepts nothing. Returns their names, in the order the taskbar shows them.
// / The Files page is offered only where this installation keeps libraries, which is the Engine's storageIsOn() to say, so a user is
// / never sent to a page that can do nothing. The Apps page, the App Launcher, is offered from v1.1.0, when it stopped being the home
// / page, which is where HRAI is now.
// / The Admin page is offered from v1.1.2, last, & only to a signed in administrator, as the Engine read their role from their account for
// / this request, so nobody else is drawn it, shown it in the taskbar or sent to it by HRAI.
// / The app page, which frames one app, is offered from v1.1.4, where HRCloud3 offers apps, as the Engine's appsAreOffered() says. The
// / taskbar draws no button for it & HRAI names no word for it, because the App Launcher is where an app is opened.
function applicationPages() {
  // / Set variables.
  global $SignedInAccount;
  $PagesOffered = array('home', 'apps', 'settings');
  if (function_exists('storageIsOn') && storageIsOn()) $PagesOffered = array('home', 'apps', 'files', 'settings');
  if (function_exists('appsAreOffered') && appsAreOffered()) $PagesOffered[] = 'app';
  if (is_array($SignedInAccount) && (string)($SignedInAccount['Role'] ?? '') === 'admin') $PagesOffered[] = 'admin';
  return $PagesOffered; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read what a user asked HRAI, the assistant on the home page, from v1.1.0.
// / Accepts nothing. Returns the request & whether it may be used, in that order.
// / A request is sent as AssistantRequest, & is 1 to 256 characters of UTF-8 text, in at most 1024 bytes, with no control character.
// / Each run of spaces in it is one space, & none is at either end.
// / It is checked whole rather than sanitized, as the Storage Core checks a name, because sanitize() takes away the spaces, quotes &
// / stops a sentence is made of, & HRAI would then answer what its user never asked. A name HRAI finds in it is checked again by the
// / Storage Core, as any name a page sends is, before anything is done with it.
function assistantInput() {
  // / Set variables.
  global $EnableMemoryProtection;
  $RequestText = '';
  $RequestIsUsable = FALSE;
  $rawValue = $trimmedValue = '';
  if (isset($_POST['AssistantRequest']) && is_string($_POST['AssistantRequest']) && strlen($_POST['AssistantRequest']) <= 1024) $rawValue = (string)$_POST['AssistantRequest'];
  if ($rawValue !== '' && mb_check_encoding($rawValue, 'UTF-8') && preg_match('/[\x00-\x1F\x7F]/', $rawValue) !== 1) $trimmedValue = trim((string)preg_replace('/ +/', ' ', $rawValue));
  if ($trimmedValue !== '' && mb_strlen($trimmedValue, 'UTF-8') <= 256) list ($RequestText, $RequestIsUsable) = array($trimmedValue, TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $RequestText & $RequestIsUsable are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $rawValue, $trimmedValue);
  return array($RequestText, $RequestIsUsable); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the words HRAI reads as a page a user may go to, from v1.1.0.
// / Accepts nothing. Returns each word, in lowest case, with the page it names. A page applicationPages() does not offer is never named.
function assistantPageWords() {
  // / Set variables.
  global $EnableMemoryProtection;
  $PageWords = array();
  $everyWord = $pagesOffered = array();
  $pageWord = $pageName = '';
  $everyWord = array('home' => 'home', 'home page' => 'home', 'start' => 'home', 'apps' => 'apps', 'app launcher' => 'apps', 'launcher' => 'apps', 'applications' => 'apps',
    'files' => 'files', 'file manager' => 'files', 'storage' => 'files', 'libraries' => 'files', 'settings' => 'settings', 'preferences' => 'settings', 'options' => 'settings',
    'account' => 'settings', 'profile' => 'settings', 'admin' => 'admin', 'admin page' => 'admin', 'administration' => 'admin');
  $pagesOffered = applicationPages();
  foreach ($everyWord as $pageWord => $pageName) if (in_array($pageName, $pagesOffered, TRUE)) $PageWords[$pageWord] = $pageName;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $PageWords is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $everyWord, $pagesOffered, $pageWord, $pageName);
  return $PageWords; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find the library a user named, from v1.1.0.
// / Accepts what they named & the names of the libraries they may open. Returns the library's name as an administrator wrote it, or an
// / empty string where none is named so, whatever the case it was asked in.
function assistantLibraryNamed($namedText, $libraryNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LibraryName = '';
  $libraryCandidate = '';
  foreach ((array)$libraryNames as $libraryCandidate) if ($LibraryName === '' && mb_strtolower((string)$libraryCandidate, 'UTF-8') === mb_strtolower(trim((string)$namedText), 'UTF-8')) $LibraryName = (string)$libraryCandidate;
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LibraryName is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $libraryCandidate, $namedText, $libraryNames);
  return $LibraryName; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to read the place a user named for something HRAI makes or finds, from v1.1.0.
// / Accepts what they named & the names of the libraries they may open. Returns the library, which is empty where they named none, & the
// / names of the folders in it, in that order.
// / A place is a library, as in Drive, a library & its folders, as in Drive/Photos/2026, or folders of the library a user's own things go
// / to, as in Photos/2026. The word library or folder after it is not part of it.
function assistantPlaceNamed($placeText, $libraryNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LibraryName = '';
  $FolderNames = array();
  $cleanPlace = $placePart = '';
  $placeParts = array();
  $cleanPlace = trim((string)preg_replace('/ (?:library|folder)$/iu', '', trim((string)$placeText)));
  $LibraryName = assistantLibraryNamed($cleanPlace, $libraryNames);
  if ($LibraryName === '' && $cleanPlace !== '') {
    foreach (explode('/', $cleanPlace) as $placePart) if (trim($placePart) !== '') $placeParts[] = trim($placePart);
    if (count($placeParts) > 0) $LibraryName = assistantLibraryNamed($placeParts[0], $libraryNames);
    $FolderNames = ($LibraryName !== '') ? array_slice($placeParts, 1) : $placeParts; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LibraryName & $FolderNames are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $cleanPlace, $placePart, $placeParts, $placeText, $libraryNames);
  return array($LibraryName, $FolderNames); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to work out what a user asked HRAI to do, from v1.1.0.
// / Accepts the request, as assistantInput() read it, & the names of the libraries the user may open. Returns what was asked & a sanity
// / check, in that order.
// / What was asked is its Intent, & the Page, Library, Query, Folder & Name it named, where it named them. An Intent is greeting, help,
// / signout, folder, space, go, library, find or unknown.
// / HRAI reads English. It reads a request by rules, & sends nothing anywhere to be read, so a request never leaves this server. Words a
// / user says to be polite, or to call HRAI by its name, are not part of what they asked. A name may be put in quotes, so a name with
// / the word in in it can be made, & a library is found whatever the case it is named in.
// / A request to make a folder names it after called or named, & the place it goes after the last in, which assistantPlaceNamed() reads,
// / so a name with in in it is read whole where it is put in quotes or a place follows it. One that names none is a folder with no Name,
// / which HRAI asks for. A request to open something opens the library it names, then the page.
// / One to find something names what its names hold, & may end with in & a library, which is the only library searched.
// / Returns a sanity check, because it is longer than 35 lines. An Intent is always one of those named.
function readAssistantRequest($requestText, $libraryNames) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AssistantIntent = array('Intent' => 'unknown', 'Page' => '', 'Library' => '', 'Query' => '', 'Folder' => array(), 'Name' => '');
  $IntentIsJudged = FALSE;
  $plainText = $coreText = $previousText = $targetText = $lowerTarget = $queryText = $placeLibrary = '';
  $requestMatches = $pageWords = $placeMatches = array();
  $pageWords = assistantPageWords();
  $plainText = trim((string)preg_replace('/[\s?!.]+$/u', '', trim((string)$requestText)));
  // / A greeting is answered as one, & everything else is read once what was said only to be polite is taken away from either end.
  if (preg_match('/^(?:hi|hello|hey|hiya|howdy|greetings|good (?:morning|afternoon|evening|day))(?: there)?(?:,? hrai)?$/iu', $plainText) === 1) $AssistantIntent['Intent'] = 'greeting';
  else {
    $coreText = $plainText;
    do {
      $previousText = $coreText;
      $coreText = (string)preg_replace('/^(?:(?:hey|hi|hello|ok|okay|so),? |hrai[,:]? |please |kindly |(?:can|could|would|will) you |i (?:want|need|would like) to |i\'d like to |help me |let\'s |lets |go ahead and )/iu', '', $coreText);
      $coreText = (string)preg_replace('/(?:,? please|,? thanks|,? thank you|,? for me|,? hrai)$/iu', '', $coreText);
      $coreText = rtrim(trim($coreText), ' ?!.,'); }
    while ($coreText !== $previousText && $coreText !== '');
    $lowerTarget = mb_strtolower($coreText, 'UTF-8');
    if ($coreText === '' or preg_match('/^(?:help(?: me(?: out)?)?|commands|menu|what can (?:you|i) do|what do you do|what can i (?:ask|say)|how do (?:you|i) use (?:you|this|hrai)|who are you|what are you)$/iu', $coreText) === 1) $AssistantIntent['Intent'] = 'help';
    else if (preg_match('/^(?:sign|log) ?(?:me )?out$/iu', $coreText) === 1) $AssistantIntent['Intent'] = 'signout';
    // / A folder to make, with its name in quotes or not, & the place it goes to, or none.
    else if (preg_match('/^(?:make|create|add|start)(?: me)?(?: (?:a|an|the|one))?(?: new)? (?:folder|directory)(?: (?:called|named|titled))? ["\'\x{201C}\x{2018}](.+)["\'\x{201D}\x{2019}](?: (?:in|inside|under|within|into) (?:the |my )?(.+))?$/iu', $coreText, $requestMatches) === 1
      or preg_match('/^(?:make|create|add|start|new)(?: me)?(?: (?:a|an|the|one))?(?: new)? (?:folder|directory)(?:(?: (?:called|named|titled))? (.+))?$/iu', $coreText, $requestMatches) === 1) {
      $AssistantIntent['Intent'] = 'folder';
      // / A name that is not in quotes ends where the last in begins, & the place it goes to is what follows it.
      if (!isset($requestMatches[2]) && preg_match('/^(.+) (?:in|inside|under|within|into) (?:the |my )?(.+)$/iu', (string)($requestMatches[1] ?? ''), $placeMatches) === 1) $requestMatches = array('', $placeMatches[1], $placeMatches[2]);
      $AssistantIntent['Name'] = trim((string)($requestMatches[1] ?? ''));
      list ($AssistantIntent['Library'], $AssistantIntent['Folder']) = assistantPlaceNamed((string)($requestMatches[2] ?? ''), $libraryNames); }
    // / How much space the user keeps, which takes a word for space & a word for how much of it, & is not something to find.
    else if (((preg_match('/\b(?:space|storage|room|quota|disk)\b/iu', $coreText) === 1 && preg_match('/\b(?:how (?:much|full)|used|using|use|left|free|remaining|available|quota|limit|usage)\b/iu', $coreText) === 1)
      or preg_match('/^(?:my )?(?:space|quota|usage|disk usage|storage usage)$/iu', $coreText) === 1) && preg_match('/^(?:find|search|look|locate|where|do i have)\b/iu', $coreText) !== 1) $AssistantIntent['Intent'] = 'space';
    // / A library or a page to open. A library is named before a page, because an administrator may name a library as a page is named.
    else if (preg_match('/^(open|go to|goto|go|take me to|bring me to|view|browse|switch to|bring up|launch|visit|show)(?: (?:me|up))?(?: (?:my|the|our))? (.+?)(?: (?:page|library|tab|section|screen))?$/iu', $coreText, $requestMatches) === 1
      && (assistantLibraryNamed($requestMatches[2], $libraryNames) !== '' or isset($pageWords[mb_strtolower($requestMatches[2], 'UTF-8')]) or mb_strtolower($requestMatches[1], 'UTF-8') !== 'show')) {
      $targetText = trim((string)$requestMatches[2]);
      $AssistantIntent['Library'] = assistantLibraryNamed($targetText, $libraryNames);
      if ($AssistantIntent['Library'] !== '') $AssistantIntent['Intent'] = 'library';
      else if (isset($pageWords[mb_strtolower($targetText, 'UTF-8')])) list ($AssistantIntent['Intent'], $AssistantIntent['Page']) = array('go', $pageWords[mb_strtolower($targetText, 'UTF-8')]);
      else list ($AssistantIntent['Intent'], $AssistantIntent['Library']) = array('library', $targetText); }
    // / Something to find, by what its name holds, in every library or in the one named last.
    else if (preg_match('/^(?:find|search(?: for)?|look(?: for| up)?|locate|where(?: is|\'s| are)|show(?: me)?|get(?: me)?|do i have)(?: (?:my|the|a|an|all|any|some))?(?: (?:files?|folders?|documents?|items?))?(?: (?:called|named|titled|matching|like|containing|with the name))? (.+)$/iu', $coreText, $requestMatches) === 1) {
      $queryText = trim((string)$requestMatches[1]);
      if (preg_match('/^(.+) in (?:the |my )?(.+?)(?: library)?$/iu', $queryText, $requestMatches) === 1 && assistantLibraryNamed($requestMatches[2], $libraryNames) !== '') list ($queryText, $placeLibrary) = array(trim($requestMatches[1]), assistantLibraryNamed($requestMatches[2], $libraryNames));
      if (preg_match('/^(.+) (?:files?|folders?|documents?)$/iu', $queryText, $requestMatches) === 1) $queryText = trim($requestMatches[1]);
      // / Quotation marks, straight or curly, are taken from both ends of what is to be found, as whole characters, from v1.1.6. Until then
      // / trim() was handed \x{201C} in a double quoted string, which PHP does not read as a character, & took 0, 1, 2, 8, 9, C, D, x,
      // / braces & backslashes from the ends of what was asked. NCR-0039.
      $queryText = (string)preg_replace('/^[\s"\'\x{201C}\x{201D}\x{2018}\x{2019}]+|[\s"\'\x{201C}\x{201D}\x{2018}\x{2019}]+$/u', '', $queryText);
      list ($AssistantIntent['Intent'], $AssistantIntent['Query'], $AssistantIntent['Library']) = array('find', $queryText, $placeLibrary); }
    // / A page or a library named alone.
    else if (assistantLibraryNamed($coreText, $libraryNames) !== '') list ($AssistantIntent['Intent'], $AssistantIntent['Library']) = array('library', assistantLibraryNamed($coreText, $libraryNames));
    else if (isset($pageWords[$lowerTarget])) list ($AssistantIntent['Intent'], $AssistantIntent['Page']) = array('go', $pageWords[$lowerTarget]); }
  $IntentIsJudged = in_array($AssistantIntent['Intent'], array('greeting', 'help', 'signout', 'folder', 'space', 'go', 'library', 'find', 'unknown'), TRUE);
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AssistantIntent & $IntentIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $plainText, $coreText, $previousText, $targetText, $lowerTarget, $queryText, $placeLibrary, $requestMatches, $pageWords, $placeMatches, $requestText, $libraryNames);
  return array($AssistantIntent, $IntentIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to find what a signed in user's libraries hold by name, for HRAI, from v1.1.0.
// / Accepts the settings, the account, the names of the libraries to search & what the names hold. Returns whether any library was searched,
// / what was found & whether there may be more, in that order.
// / Each library is searched as the Storage Core's searchStorageSpace() searches a space, in the order given, & each found is that with
// / the Library it is in. At most 25 are handed back, & no library is begun once four seconds have passed, so HRAI answers at once.
// / Each space's keys are shredded once it is searched.
function searchAssistantLibraries($storageSettings, $storageAccount, $libraryNames, $searchText) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LibrariesWereSearched = $MoreMayBeFound = FALSE;
  $FoundEntries = array();
  $librarySpace = $spaceEntries = $spaceEntry = array();
  $libraryName = $spaceFinding = '';
  $spaceIsReady = $spaceWasSearched = $spaceHasMore = $searchIsJudged = FALSE;
  $stopTime = 0.0;
  $stopTime = microtime(TRUE) + 4.0;
  foreach ((array)$libraryNames as $libraryName) {
    if (microtime(TRUE) > $stopTime or count($FoundEntries) >= 25) $MoreMayBeFound = TRUE;
    else {
      list ($spaceIsReady, $librarySpace, $spaceFinding) = storageSpace($storageSettings, (string)$libraryName, $storageAccount);
      if ($spaceIsReady) list ($spaceWasSearched, $spaceEntries, $spaceHasMore, $searchIsJudged) = searchStorageSpace($librarySpace, $searchText);
      shredStorageNames($librarySpace);
      if ($spaceIsReady && $spaceWasSearched) {
        $LibrariesWereSearched = TRUE;
        if ($spaceHasMore) $MoreMayBeFound = TRUE;
        foreach ((array)$spaceEntries as $spaceEntry) {
          if (count($FoundEntries) < 25) $FoundEntries[] = array('Library' => (string)$libraryName, 'Folder' => (string)($spaceEntry['Folder'] ?? ''), 'Name' => (string)($spaceEntry['Name'] ?? ''),
            'Kind' => (((string)($spaceEntry['Kind'] ?? '') === 'folder') ? 'folder' : 'file'));
          else $MoreMayBeFound = TRUE; } } } }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LibrariesWereSearched, $FoundEntries & $MoreMayBeFound are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $librarySpace, $spaceEntries, $spaceEntry, $libraryName, $spaceFinding, $spaceIsReady, $spaceWasSearched, $spaceHasMore, $searchIsJudged, $stopTime, $storageSettings, $storageAccount, $libraryNames, $searchText);
  return array($LibrariesWereSearched, $FoundEntries, $MoreMayBeFound); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to do what a user asked HRAI to do, from v1.1.0.
// / Accepts what they asked, as readAssistantRequest() worked it out, & the account, which is empty for a visitor who is not signed in.
// / Returns the reply, which names its Outcome & what the page shows with it, & a sanity check, in that order.
// / A page is gone to only where it is offered, & a library only where the account may open it. Everything that reaches a user's files
// / is done by the Engine's Storage Core, as the Files page does it, so HRAI may do nothing there the account may not. A visitor who is not
// / signed in is answered signed-out for that, & an installation that keeps no files is answered no-storage.
// / A folder is made in the place named, or in the first personal library the account may write, or else the first it may write. Space is
// / what the account keeps, as the quota counts it, & the quota, which is 0 for none.
// / Returns a sanity check, because it is longer than 35 lines. A reply always names an Outcome.
function actOnAssistantIntent($assistantIntent, $storageAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $AssistantReply = array('Outcome' => 'unavailable');
  $ReplyIsJudged = FALSE;
  $storageSettings = $accountLibraries = $libraryRecord = $libraryNames = $folderSpace = $foundEntries = array();
  $intentName = $libraryName = $spaceFinding = $folderOutcome = $searchText = '';
  $settingsAreWhole = $storageIsLoaded = $mayReachFiles = $spaceIsReady = $bytesWereMeasured = $librariesWereSearched = $moreMayBeFound = FALSE;
  $storedBytes = 0;
  $intentName = (string)($assistantIntent['Intent'] ?? 'unknown');
  if (in_array($intentName, array('greeting', 'help', 'signout', 'unknown'), TRUE)) $AssistantReply = array('Outcome' => $intentName);
  else if ($intentName === 'go') $AssistantReply = in_array((string)$assistantIntent['Page'], applicationPages(), TRUE) ? array('Outcome' => 'go', 'Page' => (string)$assistantIntent['Page']) : array('Outcome' => 'unknown');
  else if (!function_exists('storageIsOn') or !storageIsOn()) $AssistantReply = array('Outcome' => 'no-storage');
  else if (!is_array($storageAccount) or (string)($storageAccount['Folder'] ?? '') === '') $AssistantReply = array('Outcome' => 'signed-out');
  else {
    list ($storageIsLoaded) = loadStorageCore(FALSE);
    if ($storageIsLoaded) list ($storageSettings, $settingsAreWhole) = storageSettings(TRUE);
    $mayReachFiles = ($storageIsLoaded && $settingsAreWhole);
    if ($mayReachFiles) $accountLibraries = librariesForAccount($storageSettings, $storageAccount);
    foreach ($accountLibraries as $libraryRecord) $libraryNames[] = (string)$libraryRecord['Name'];
    if (!$mayReachFiles) $AssistantReply = array('Outcome' => 'unavailable');
    else if ($intentName === 'library') {
      $libraryName = assistantLibraryNamed((string)$assistantIntent['Library'], $libraryNames);
      $AssistantReply = ($libraryName !== '') ? array('Outcome' => 'library', 'Library' => $libraryName) : array('Outcome' => 'library-unknown', 'Library' => (string)$assistantIntent['Library']); }
    else if ($intentName === 'space') {
      list ($bytesWereMeasured, $storedBytes) = accountStorageBytes($storageSettings, $storageAccount);
      $AssistantReply = $bytesWereMeasured ? array('Outcome' => 'space', 'Used' => (int)$storedBytes, 'Quota' => (int)$storageSettings['QuotaBytes']) : array('Outcome' => 'space-unknown'); }
    else if ($intentName === 'find') {
      $searchText = (string)$assistantIntent['Query'];
      if (strlen($searchText) > 128 or !storageNameIsUsable($searchText)) $AssistantReply = array('Outcome' => 'query-invalid');
      else {
        list ($librariesWereSearched, $foundEntries, $moreMayBeFound) = searchAssistantLibraries($storageSettings, $storageAccount, ((string)$assistantIntent['Library'] !== '' ? array((string)$assistantIntent['Library']) : $libraryNames), $searchText);
        if (!$librariesWereSearched) $AssistantReply = array('Outcome' => 'unavailable');
        else $AssistantReply = (count($foundEntries) > 0) ? array('Outcome' => 'found', 'Query' => $searchText, 'Entries' => $foundEntries, 'More' => $moreMayBeFound) : array('Outcome' => 'found-none', 'Query' => $searchText); } }
    else if ($intentName === 'folder' && (string)$assistantIntent['Name'] === '') $AssistantReply = array('Outcome' => 'folder-named');
    else if ($intentName === 'folder') {
      $libraryName = (string)$assistantIntent['Library'];
      foreach ($accountLibraries as $libraryRecord) if ($libraryName === '' && !empty($libraryRecord['Writable']) && (string)$libraryRecord['Kind'] === 'personal') $libraryName = (string)$libraryRecord['Name'];
      foreach ($accountLibraries as $libraryRecord) if ($libraryName === '' && !empty($libraryRecord['Writable'])) $libraryName = (string)$libraryRecord['Name'];
      if ($libraryName !== '') list ($spaceIsReady, $folderSpace, $spaceFinding) = storageSpace($storageSettings, $libraryName, $storageAccount);
      if ($spaceIsReady) $folderOutcome = makeStorageSubfolder($folderSpace, (array)$assistantIntent['Folder'], (string)$assistantIntent['Name']);
      shredStorageNames($folderSpace);
      $AssistantReply = array('Outcome' => (($folderOutcome === 'made') ? 'folder-made' : 'folder-failed'), 'Library' => $libraryName,
        'Folder' => implode('/', array_merge((array)$assistantIntent['Folder'], array((string)$assistantIntent['Name']))), 'Reason' => ($libraryName === '' ? 'read-only' : ($spaceIsReady ? $folderOutcome : $spaceFinding))); }
    else $AssistantReply = array('Outcome' => 'unknown'); }
  $ReplyIsJudged = (isset($AssistantReply['Outcome']) && is_string($AssistantReply['Outcome']) && $AssistantReply['Outcome'] !== '');
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AssistantReply & $ReplyIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSettings, $accountLibraries, $libraryRecord, $libraryNames, $folderSpace, $foundEntries, $intentName, $libraryName, $spaceFinding, $folderOutcome, $searchText, $settingsAreWhole, $storageIsLoaded, $mayReachFiles, $spaceIsReady, $bytesWereMeasured, $librariesWereSearched, $moreMayBeFound, $storedBytes, $assistantIntent, $storageAccount);
  return array($AssistantReply, $ReplyIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to answer a request that asks HRAI something, from v1.1.0.
// / Accepts nothing. Returns answered where it was answered, & an empty string where the request asked HRAI nothing.
// / A request asks by sending AssistantRequest, & is answered with one line of JSON under Assistant, as the Storage Core answers under
// / Storage, & nothing drawn, so the script that asked can always read what happened. A visitor who must sign in first is answered
// / signed-out, whatever they asked, as a library answers them. What a request asks is never logged, because it may name a user's files.
// / A sanity check a function hands back is consumed here. One that fails is answered unavailable, & is a warning.
function answerAssistantRequest() {
  // / Set variables.
  global $EngineAnswer, $SignedInAccount, $RunningFromCLI, $CurrentUser, $ApacheUser, $EnableMemoryProtection;
  $AssistantAnswer = '';
  $assistantReply = $assistantIntent = $accountLibraryNames = array();
  $requestText = $encodedReply = '';
  $requestIsUsable = $intentIsJudged = $replyIsJudged = FALSE;
  if (isset($_POST['AssistantRequest']) && $RunningFromCLI !== TRUE && (string)$CurrentUser === (string)$ApacheUser) {
    list ($requestText, $requestIsUsable) = assistantInput();
    if (isset($EngineAnswer) && $EngineAnswer === 'page') $assistantReply = array('Outcome' => 'signed-out');
    else if (!$requestIsUsable) $assistantReply = array('Outcome' => 'request-invalid');
    else {
      $accountLibraryNames = assistantLibraryNames($SignedInAccount);
      list ($assistantIntent, $intentIsJudged) = readAssistantRequest($requestText, $accountLibraryNames);
      if ($intentIsJudged) list ($assistantReply, $replyIsJudged) = actOnAssistantIntent($assistantIntent, $SignedInAccount);
      if (!$intentIsJudged or !$replyIsJudged) {
        $assistantReply = array('Outcome' => 'unavailable');
        warningEntry('HRAI could not work out an answer a page can read, so it was answered unavailable.'); } }
    $encodedReply = (string)json_encode(array('Assistant' => $assistantReply), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    if (!headers_sent()) {
      header('Cache-Control: no-store');
      header('Content-Type: application/json; charset=utf-8'); }
    print($encodedReply.PHP_EOL);
    $AssistantAnswer = 'answered'; }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AssistantAnswer is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $assistantReply, $assistantIntent, $accountLibraryNames, $requestText, $encodedReply, $requestIsUsable, $intentIsJudged, $replyIsJudged);
  return $AssistantAnswer; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to name the libraries a signed in user may open, for HRAI to read their names in a request, from v1.1.0.
// / Accepts the account, which is empty for a visitor who is not signed in. Returns the names, or none where nothing may be opened.
// / The Storage Core is loaded only where libraries are on & a user is signed in, as answering a library loads it.
function assistantLibraryNames($storageAccount) {
  // / Set variables.
  global $EnableMemoryProtection;
  $LibraryNames = array();
  $storageSettings = $libraryRecord = array();
  $storageIsLoaded = $settingsAreWhole = FALSE;
  if (function_exists('storageIsOn') && storageIsOn() && is_array($storageAccount) && (string)($storageAccount['Folder'] ?? '') !== '') list ($storageIsLoaded) = loadStorageCore(FALSE);
  if ($storageIsLoaded) list ($storageSettings, $settingsAreWhole) = storageSettings(TRUE);
  if ($settingsAreWhole) foreach (librariesForAccount($storageSettings, $storageAccount) as $libraryRecord) $LibraryNames[] = (string)$libraryRecord['Name'];
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $LibraryNames is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSettings, $libraryRecord, $storageIsLoaded, $settingsAreWhole, $storageAccount);
  return $LibraryNames; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to gather what the Admin page shows the signed in administrator, from v1.1.2.
// / Accepts nothing. Returns it, keyed by name, & a sanity check, in that order.
// / Versions names HRCloud3's, the Engine's, the kernel's & PHP's, & the system this server runs on. Storage says whether libraries
// / are on & whether any can be used, with each library as the Storage Core keeps it, the name of each it refused, how many days the
// / trash keeps what is deleted, each user's quota & how much the data location's disk holds & has free, -1 where that cannot be read.
// / A library's location is a path on this server, so it is never handed to a page, & only whether it is in the data location is.
// / Accounts is every account, as the Engine's describeAccountsForAdministrator() says, with how many there are & whether every one was
// / read. Warnings is the newest 50 warnings & errors in the logfiles this server writes as the web server account, today & yesterday, as
// / the Engine's recentLogWarnings() says, with whether every logfile was read.
// / Only a signed in administrator is answered. Any other request is handed nothing, & is a warning, because applicationPages() offers the
// / Admin page to an administrator alone, so only a fault in HRCloud3 could ask.
// / Each sanity check a function hands back is consumed here. One that fails leaves out what it described, & is a warning.
// / Returns a sanity check, because it is longer than 35 lines. Nothing is handed back to a request that is not an administrator's.
function administrationData() {
  // / Set variables.
  global $SignedInAccount, $HRCloud3Version, $EngineVersion, $KernelVersion, $HostArchitecture, $DataRootLoc, $EnableMemoryProtection;
  $AdministrationData = array();
  $DataIsJudged = FALSE;
  $storageSettings = $libraryRecord = $accountEntries = $logEntries = array();
  $isAdministrator = $storageIsLoaded = $settingsAreWhole = $accountsWereRead = $listIsJudged = $logsWereRead = $entriesAreJudged = FALSE;
  $accountsCounted = 0;
  $refusedName = $refusedReason = '';
  $diskFree = $diskTotal = FALSE;
  $isAdministrator = (is_array($SignedInAccount) && (string)($SignedInAccount['Role'] ?? '') === 'admin');
  if (!$isAdministrator) warningEntry('What the Admin page shows was asked for by a request that is not an administrator\'s, so it was handed nothing.');
  else {
    $AdministrationData = array('Versions' => array('HRCloud3' => 'v'.ltrim((string)$HRCloud3Version, 'vV'), 'Engine' => (string)$EngineVersion, 'Kernel' => (string)$KernelVersion,
      'PHP' => PHP_VERSION, 'System' => trim(PHP_OS_FAMILY.' '.(is_string($HostArchitecture) ? $HostArchitecture : ''))),
      'Storage' => array('On' => FALSE, 'Usable' => FALSE, 'Libraries' => array(), 'Refused' => array(), 'TrashDays' => 0, 'QuotaBytes' => 0, 'FreeBytes' => -1, 'TotalBytes' => -1),
      'Accounts' => array('Read' => FALSE, 'Counted' => 0, 'Entries' => array()), 'Warnings' => array('Read' => FALSE, 'Entries' => array()));
    // / The libraries, as the Storage Core keeps them, which has said in the log why any it refused could not be used.
    if (function_exists('storageIsOn') && storageIsOn()) list ($storageIsLoaded) = loadStorageCore(FALSE);
    if ($storageIsLoaded) {
      list ($storageSettings, $settingsAreWhole) = storageSettings(TRUE);
      list ($AdministrationData['Storage']['On'], $AdministrationData['Storage']['Usable']) = array(TRUE, $settingsAreWhole);
      foreach ((array)($storageSettings['Libraries'] ?? array()) as $libraryRecord) $AdministrationData['Storage']['Libraries'][] = array('Name' => (string)$libraryRecord['Name'],
        'Kind' => (string)$libraryRecord['Kind'], 'Writers' => (string)$libraryRecord['Writers'], 'Level' => (string)$libraryRecord['Level'], 'UpTo' => (string)$libraryRecord['UpTo'],
        'Compression' => (string)$libraryRecord['Compression'], 'Placed' => !empty($libraryRecord['Placed']),
        'Problem' => ((string)$libraryRecord['UpToProblem'] !== '' or (string)$libraryRecord['CompressionProblem'] !== ''));
      foreach ((array)($storageSettings['Refused'] ?? array()) as $refusedName => $refusedReason) $AdministrationData['Storage']['Refused'][] = (string)$refusedName;
      list ($AdministrationData['Storage']['TrashDays'], $AdministrationData['Storage']['QuotaBytes']) = array((int)($storageSettings['TrashDays'] ?? 0), (int)($storageSettings['QuotaBytes'] ?? 0)); }
    if (is_string($DataRootLoc) && $DataRootLoc !== '' && is_dir($DataRootLoc)) list ($diskFree, $diskTotal) = array(@disk_free_space($DataRootLoc), @disk_total_space($DataRootLoc));
    if (is_numeric($diskFree) && is_numeric($diskTotal)) list ($AdministrationData['Storage']['FreeBytes'], $AdministrationData['Storage']['TotalBytes']) = array((int)$diskFree, (int)$diskTotal);
    // / Every account, as the Engine describes them for an administrator.
    if (function_exists('describeAccountsForAdministrator')) list ($accountsWereRead, $accountEntries, $accountsCounted, $listIsJudged) = describeAccountsForAdministrator();
    if ($listIsJudged) $AdministrationData['Accounts'] = array('Read' => $accountsWereRead, 'Counted' => (int)$accountsCounted, 'Entries' => $accountEntries);
    else warningEntry('The Engine described the accounts for the Admin page in a way no page can show, so none were shown.');
    // / The newest warnings & errors, as the Engine reads them.
    if (function_exists('recentLogWarnings')) list ($logsWereRead, $logEntries, $entriesAreJudged) = recentLogWarnings(50);
    if ($entriesAreJudged) $AdministrationData['Warnings'] = array('Read' => $logsWereRead, 'Entries' => $logEntries);
    else warningEntry('The Engine read the log for the Admin page in a way no page can show, so no warning was shown.'); }
  $DataIsJudged = ($isAdministrator === (count($AdministrationData) > 0));
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $AdministrationData & $DataIsJudged are not purged, because they are the return values.
  purgeSensitiveMemory($EnableMemoryProtection, $storageSettings, $libraryRecord, $accountEntries, $logEntries, $isAdministrator, $storageIsLoaded, $settingsAreWhole, $accountsWereRead, $listIsJudged, $logsWereRead, $entriesAreJudged, $accountsCounted, $refusedName, $refusedReason, $diskFree, $diskTotal);
  return array($AdministrationData, $DataIsJudged); }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to give a page HRCloud3's own data, which the contract names in $EnginePageDataProvider.
// / Accepts the page being drawn. Returns the values a page may show, keyed by name.
// / A page reads these & $EnginePageState, & no other global, so what a page can show is decided here & by the Engine.
// / The tokens carry the session from one page to the next, & the entry point is where every form posts.
// / The pages a user may go to are named, so the taskbar draws no button for a page an administrator could not open.
// / Resume is the page the request asked for, where HRCloud3 offers it, & home where it does not. A sign in page sends a visitor there
// / once they are signed in, so an address naming the settings page still lands there after signing in.
// / The Admin page is handed Admin as well, from v1.1.2, which is what administrationData() gathers, & only where HRCloud3 offers that page,
// / which it does to an administrator alone. Its sanity check is consumed here, & one that fails hands the page nothing.
// / From v1.1.4 the App Launcher is handed Apps, each app a user may open, as the Engine's App Core describes it, & every page is handed
// / App, the app the request names, so a sign in on its way to one still leads there. The app page is handed whether App may be Framed,
// / which it may only where the Engine sent the policy that keeps the page's frames on this site, as sendAppFramePolicy() says.
// / From v1.1.6 the Files page is handed Openers, each app that opens files of some kind, & App carries Open, the one file of a kind it
// / opens that the request names, where it names one, as the Engine's requestedAppOpen() reads it, so a page that loads again still
// / opens it.
function applicationPageData($pageName) {
  // / Set variables.
  global $ApplicationName, $ApplicationTitle, $HRCloud3Version, $Token1, $Token2, $PageRequested, $EnableMemoryProtection;
  $PageData = $pagesOffered = $administrationData = $appDescription = $openedFile = array();
  $dataIsJudged = $appCoreIsLoaded = $appIsNamed = $fileIsOpened = FALSE;
  $pagesOffered = applicationPages();
  $PageData = array('Application' => (string)$ApplicationName, 'Title' => (string)$ApplicationTitle, 'Version' => (string)$HRCloud3Version,
    'EntryPoint' => 'cloudCore.php', 'Tokens' => array('Token1' => (string)$Token1, 'Token2' => (string)$Token2), 'Pages' => $pagesOffered,
    'Resume' => (in_array($PageRequested, $pagesOffered, TRUE) ? (string)$PageRequested : 'home'));
  if ($pageName === 'admin' && in_array('admin', $pagesOffered, TRUE)) {
    list ($administrationData, $dataIsJudged) = administrationData();
    if ($dataIsJudged) $PageData['Admin'] = $administrationData;
    else warningEntry('What the Admin page shows could not be gathered in a way it can show, so it shows nothing. The warnings before this one say why.'); }
  if (in_array('app', $pagesOffered, TRUE)) list ($appCoreIsLoaded) = loadAppCore();
  if ($appCoreIsLoaded && $pageName === 'apps') $PageData['Apps'] = usableApps();
  if ($appCoreIsLoaded && $pageName === 'files') $PageData['Openers'] = openingApps();
  if ($appCoreIsLoaded) list ($appIsNamed, $appDescription) = requestedApp();
  if ($appIsNamed) list ($fileIsOpened, $openedFile) = requestedAppOpen($appDescription);
  if ($appIsNamed) $PageData['App'] = $appDescription;
  if ($fileIsOpened) $PageData['App']['Open'] = $openedFile;
  if ($appIsNamed && $pageName === 'app') $PageData['App']['Framed'] = sendAppFramePolicy();
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  // / $PageData is not purged, because it is the return value.
  purgeSensitiveMemory($EnableMemoryProtection, $pagesOffered, $administrationData, $dataIsJudged, $appDescription, $openedFile, $appCoreIsLoaded, $appIsNamed, $fileIsOpened, $pageName);
  return $PageData; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / A function to decide which page a web request is drawn, & draw it.
// / Accepts the page, interface, language & color the request asked for. Returns whether a page was drawn.
// / The page the Engine names, such as signing in, wins over every other. Otherwise the page asked for is drawn where HRCloud3 offers
// / it, & home where it does not, so an address naming a page that does not exist still lands somewhere useful.
// / A page that cannot be drawn, because the Page Core, every interface or every language pack is unavailable, is answered in one
// / sentence of plain text with status 503, because a visitor who is shown a blank page cannot say what went wrong. The log says why.
// / From v1.1.4 every page is sent a policy that keeps it out of every frame, this site's own too, beside the Engine's, which keeps it out
// / of a frame of another site, because nothing of HRCloud3's frames a page of its own, & an app's frame may load any address of this site.
// / A page something was written before goes without it, as it goes without the Engine's, whose warning says so.
function servePage($pageRequested, $interfaceRequested, $languageRequested, $colorRequested) {
  // / Set variables.
  global $EngineAnswer, $EnableMemoryProtection;
  $PageWasDrawn = FALSE;
  $pageCoreIsLoaded = $pagesAreReady = $pageIsJudged = FALSE;
  $pageToDraw = $interfaceToUse = $languageToUse = $colorToUse = '';
  list ($pageCoreIsLoaded) = loadPageCore();
  if ($pageCoreIsLoaded) list ($pagesAreReady, $interfaceToUse, $languageToUse, $colorToUse) = preparePages($interfaceRequested, $languageRequested, $colorRequested);
  if ($pagesAreReady && !headers_sent()) header('Content-Security-Policy: frame-ancestors \'none\'', FALSE);
  if ($pagesAreReady) {
    $pageToDraw = (isset($EngineAnswer) && $EngineAnswer === 'page') ? 'engine' : (in_array($pageRequested, applicationPages(), TRUE) ? (string)$pageRequested : 'home');
    list ($PageWasDrawn, $pageIsJudged) = buildEnginePage($pageToDraw); }
  if (!$PageWasDrawn) {
    warningEntry('A page could not be drawn, so the visitor was told so in plain text. The warnings & errors before this one say why.');
    if (!headers_sent()) {
      http_response_code(503);
      header('Content-Type: text/plain; charset=utf-8'); }
    print('HRCloud3 could not draw this page. Its administrator\'s log says why.'.PHP_EOL); }
  // / Manually clean up sensitive memory. Helps to keep track of variable assignments.
  purgeSensitiveMemory($EnableMemoryProtection, $pageCoreIsLoaded, $pagesAreReady, $pageIsJudged, $pageToDraw, $interfaceToUse, $languageToUse, $colorToUse, $pageRequested, $interfaceRequested, $languageRequested, $colorRequested);
  return $PageWasDrawn; }
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The main logic of the program that makes use of the functions above.

// / The kernel is checked, then loaded, before anything else runs.
// / Everything below calls into it, quickDie included, so this is the one place in the
// / application allowed to halt without quickDie, because a missing kernel takes quickDie with
// / it. Each halt prints its message & exits with status one.
// / It is found beside this file rather than through $InstLoc, which comes from a
// / configuration that has not been read yet & may name a different installation entirely.
// / The version is read with the same pattern readComponentVersion uses, because that
// / function lives in the kernel & so cannot be asked before it is loaded. A mismatched
// / kernel is never executed, the same guarantee a mismatched Engine gets.
// / The build cannot write this pin or the Engine's, because it runs inside both. Move them
// / by hand, with the version each file declares.
// / The name this application goes by until config.php names it. The kernel labels whatever it reports with it before config.php is read.
$DefaultApplicationName = 'HRCloud3';
$RequiredKernelVersion = 'v5.1.0';
$KernelFile = dirname(__FILE__).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'Kernel'.DIRECTORY_SEPARATOR.'kernel.php';
$KernelVersionMatch = array();
if (!is_readable($KernelFile)) {
  print('ERROR!!! '.$DefaultApplicationName.'-28006, The kernel is missing or unreadable at '.$KernelFile.'! Nothing can be loaded or logged without it.'.PHP_EOL);
  exit(1); }
if (!preg_match('/\$KernelVersion\s*=\s*\'([^\']+)\'/', (string)@file_get_contents($KernelFile), $KernelVersionMatch) or ltrim($KernelVersionMatch[1], 'vV') !== ltrim($RequiredKernelVersion, 'vV')) {
  print('ERROR!!! '.$DefaultApplicationName.'-28007, The kernel at '.$KernelFile.' reports '.(isset($KernelVersionMatch[1]) ? $KernelVersionMatch[1] : 'no version').' & this application requires '.$RequiredKernelVersion.'!'.PHP_EOL);
  exit(1); }
$KernelVersionMatch = array();
require_once ($KernelFile);

// / Root runs nothing an account other than root could have changed. The tree this file is in
// / is read as soon as the kernel that reads it is loaded, & before anything else in it runs.
// / The check is consumed & not acted on further here. verifyCodeIsTrustedByRoot halts every
// / command but a repair itself, says so, & a repair reads the tree again as it finishes, so
// / FALSE reaching this line means a repair that has already been warned about is running.
// / This file names itself, so a refusal names the command that gives the tree back to root.
$CodeIsTrusted = verifyCodeIsTrustedByRoot(dirname(__FILE__), basename(__FILE__));

// / The following code resets PHP's time limit for execution.
$TimeReset = setTimeLimit();
if (!$TimeReset) quickDie('Could not set the execution timer!', 3);

// / The following code sets date & time related variables.
list ($TimeIsSet, $Date, $Time, $EpochTime) = verifyTime();
if (!$TimeIsSet or !$Date or !$Time) quickDie('Could not verify timezone!', 4);

// / The following code verifies that the installation is valid.
list ($InstallationIsVerified, $ConfigFile, $Version, $CoreLoaded) = verifyInstallation();
if (!$InstallationIsVerified) quickDie('Could not verify installation!', 5);

// / The following code verifies that string inputs to the core are properly sanitized.
list ($InputsAreVerified, $Token1, $Token2, $PageRequested, $InterfaceRequested, $LanguageRequested, $ColorRequested) = verifyInputs();
if (!$InputsAreVerified) quickDie('Could not verify inputs!', 6);

// / The following code verifies enough user information to generate a unique session identifier.
list ($SessionIsVerified, $IP, $HashedUserAgent) = verifySession();
if (!$SessionIsVerified) quickDie('Could not verify session!', 7);

// / The following code verifies the tokens supplied by the user, if any.
// / If no tokens were supplied by the user, generate new ones.
list ($TokensAreValid, $Token1, $Token2) = verifyTokens($Token1, $Token2);

// / The following code generates a series of unique session identifiers.
list ($SesHashIsVerified, $SesHash, $SesHash2, $SesHash3, $SesHash4) = verifySesHash($Token1);
if (!$SesHashIsVerified) quickDie('Could not verify unique session identifier!', 8);

// / The following code reads the Engine configuration, which is data rather than code.
// / It is read here, before the logging environment, & the Engine itself is verified &
// / loaded later. verifyLogs() decides the name of the logfile & some of that decision belongs to
// / the Engine, so the settings have to exist before it runs.
// / An absent configuration is not an error. Every setting it carries has a local fallback
// / & the Engine reports its own absence when it is verified.
$EngineConfigPath = $InstLoc.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'Engine'.DIRECTORY_SEPARATOR.'engineConfig.php';
if (file_exists($EngineConfigPath)) require_once ($EngineConfigPath);

// / The following code verifies the logging environment.
list ($LogFileExists, $LogFile) = verifyLogs();
if (!$LogFileExists) quickDie('Could not verify logging environment!', 9);
if ($Verbose) logEntry('Verified logging environment.');

// / The following code verifies & loads the Engine, which provides the environment this application runs in rather than anything it does.
// / The kernel's loadEngine() verifies it, loads it & has it start, & the Engine's startEngine() builds everything a request hangs off it.
// / It is loaded before this application's own globals, & that position is not negotiable, because the session's folders are the Engine's.
// / An Engine that is missing or mismatched is a warning, & what is lost is named while everything that does not depend on it carries on.
list ($EngineActive, $EngineVersion) = loadEngine();

// / The following code sets this application's own global variables for the session.
list ($GlobalsAreVerified) = verifyGlobals();
if (!$GlobalsAreVerified) errorEntry('Could not verify globals!', 11, TRUE);
else if ($Verbose) logEntry('Verified globals.');

// / The following code decides if the security context being attempted matches a valid CLI or web request.
// / The kernel's runCommandLine() reads the command line, answers -v & -h, hands an argument beginning --app to this application's
// / handler & every other command to the Engine. It names this file in what it prints.
list ($CommandLineHandled, $UserType, $CommandLineStatus) = runCommandLine(basename(__FILE__));

// / A web request is admitted by the kernel, which refuses root & every account but the web server's, & has the Engine prepare it.
// / The Engine has answered it already where it was one of the Authentication Core's actions, & HRCloud3 draws nothing for one.
// / Every other is drawn a page, & the Engine's finishWebRequest() ends it, after which nothing may be written.
// / A request that asks HRAI something is answered by HRAI, from v1.1.0, & draws nothing either, unless the Engine answered it first.
if (!$CommandLineHandled && $UserType === 'web' && admitWebRequest(basename(__FILE__))) {
  $AssistantAnswer = ($EngineAnswer !== 'answered') ? answerAssistantRequest() : '';
  if ($EngineAnswer !== 'answered' && $AssistantAnswer !== 'answered') {
    $PageWasDrawn = servePage($PageRequested, $InterfaceRequested, $LanguageRequested, $ColorRequested);
    if ($PageWasDrawn && $Verbose) logEntry('Drew a page.'); }
  $WebRequestIsFinished = finishWebRequest(); }

// / Stop execution of the application, with the status a command line earned.
// / A web request never sees a status, so it exits 0.
// / A handled command line exits with the status its command set.
exit($CommandLineHandled ? (int)$CommandLineStatus : 0);
// / -----------------------------------------------------------------------------------
