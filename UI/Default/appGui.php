<?php
// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRCloud3, Copyright on 12/11/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / APPLICATION INFORMATION ...
// / HRCloud3 is a home-hosted cloud storage platform built on the HRProprietary Engine.
// /
// / FILE INFORMATION ...
// / v1.1.6.
// / The app page, from v1.1.4, which frames the one app a tile of the App Launcher opened, & gives it all of the page below the taskbar.
// / The frame is sandboxed to run the app's scripts & nothing else, so the app is a page of no site, & cannot reach this page, its key or
// / the server. The Engine's App Core sends the app's page with a policy of its own to the same end, & sent this page one that keeps its
// / frames on this site, which is what Framed says. Where it could not, or the request names no app that may be opened, the page says so,
// / & offers the way back to the App Launcher.
// / HRC3-Apps.js answers what the app asks, as Documentation/ABOUT_APPS.txt says, & is handed here the app, as the App Core described it,
// / whether the page is signed in, & the interface, language & color in use, because the script is static.
// / The app's title & every value are written as text & never as markup.
// / From v1.1.6 an app opened with a file from the Files page is framed below a bar that names the file & goes back to its folder, & the
// / script is handed the file, which it reads for the app. The file's name is never written into the page's title or address.
// / It reads $PageData, $EnginePageState, $InterfaceAssets, $InterfaceToUse, $LanguageToUse, $ColorToUse, $LanguageDirection & the language
// / pack, & no request.
// / See Documentation/CREATING_INTERFACES.txt & Documentation/ABOUT_APPS.txt.
// /
// / HARDWARE REQUIREMENTS ...
// / This application requires at least a Raspberry Pi Model B+ or greater.
// / This application will run on just about any x86 or x64 computer.
// /
// / DEPENDENCY REQUIREMENTS ...
// / The authoritative list of dependencies is Resources/Engine/depends.php & Resources/Contract/depends.php, the Engine's half & the application's, & nothing else.
// / Run  php cloudCore.php -v  to see what this installation has.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Refuse direct execution. This file is a component & has no standalone context.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRCloud3-2: This file cannot process your request! Please submit your request to cloudCore.php instead!'.PHP_EOL);
// / Assign temporary variables.
$appRecord = (isset($PageData['App']) && is_array($PageData['App'])) ? $PageData['App'] : array();
$appIsNamed = (count($appRecord) > 0);
$appIsFramed = ($appIsNamed && isset($appRecord['Framed']) && $appRecord['Framed'] === TRUE);
$appState = (isset($EnginePageState) && is_array($EnginePageState)) ? $EnginePageState : array();
$appFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
$appSettings = $appOpened = array();
$appFolderAddress = '';
// / The file the app was opened with, & the library & folder it is in, which the bar's button opens in the Files page, as #library/folder.
if ($appIsFramed && isset($appRecord['Open']) && is_array($appRecord['Open'])) $appOpened = array('Library' => (string)($appRecord['Open']['Library'] ?? ''), 'Folder' => (string)($appRecord['Open']['Folder'] ?? ''),
  'Name' => (string)($appRecord['Open']['Name'] ?? ''), 'Kind' => (string)($appRecord['Open']['Kind'] ?? ''));
if (count($appOpened) > 0) $appFolderAddress = implode('/', array_map('rawurlencode', array_merge(array($appOpened['Library']), ($appOpened['Folder'] === '') ? array() : explode('/', $appOpened['Folder']))));
if ($appIsFramed) $appSettings = array('endpoint' => (string)($PageData['EntryPoint'] ?? 'cloudCore.php'), 'tokens' => (array)($PageData['Tokens'] ?? array()),
  'app' => array('Name' => (string)$appRecord['Name'], 'Version' => (string)$appRecord['Version'], 'Title' => (string)$appRecord['Title'], 'Permissions' => array_values((array)$appRecord['Permissions'])),
  'signedIn' => (!empty($appState['Enabled']) && !empty($appState['SignedIn'])), 'choices' => array('interface' => (string)$InterfaceToUse, 'language' => (string)$LanguageToUse, 'color' => (string)$ColorToUse),
  'direction' => ((isset($LanguageDirection) && $LanguageDirection === 'rtl') ? 'rtl' : 'ltr'), 'opened' => (count($appOpened) > 0) ? $appOpened : NULL);
// / -----------------------------------------------------------------------------------
?>
    <main class='hrc3-main<?php echo $appIsFramed ? ' hrc3-app-main' : ''; ?>' id='hrc3Main'>
      <?php if ($appIsFramed) { ?>
      <h1 class='hrc3-hidden-text' id='hrc3AppHeading'><?php echo htmlspecialchars((string)$appRecord['Title'], ENT_QUOTES, 'UTF-8'); ?></h1>
      <?php if (count($appOpened) > 0) { ?>
      <div class='hrc3-app-bar'>
        <button type='button' class='hrc3-button hrc3-button-quiet hrc3-button-small' data-hrc3-go='files' data-hrc3-fragment='<?php echo htmlspecialchars($appFolderAddress, ENT_QUOTES, 'UTF-8'); ?>'><?php echo htmlspecialchars($TextBackToFiles, ENT_QUOTES, 'UTF-8'); ?></button>
        <p class='hrc3-app-file' id='hrc3AppFile'><span class='hrc3-hidden-text'><?php echo htmlspecialchars($TextOpenedFile, ENT_QUOTES, 'UTF-8'); ?> </span><?php echo htmlspecialchars($appOpened['Name'], ENT_QUOTES, 'UTF-8'); ?></p>
      </div>
      <?php } ?>
      <iframe class='hrc3-app-frame' id='hrc3AppFrame' title='<?php echo htmlspecialchars((string)$appRecord['Title'], ENT_QUOTES, 'UTF-8'); ?>' src='<?php echo htmlspecialchars((string)$appRecord['Page'], ENT_QUOTES, 'UTF-8'); ?>' sandbox='allow-scripts' referrerpolicy='no-referrer'></iframe>
      <script src='<?php echo htmlspecialchars((string)$InterfaceAssets['Apps'], ENT_QUOTES, 'UTF-8'); ?>'></script>
      <script>
        // / The page supplies values, & HRC3-Apps.js supplies behavior. It begins once the sign in library has, because every request it sends carries the key.
        if (typeof HRC3Apps !== 'undefined' && typeof HRC3Apps.configure === 'function') {
          HRC3Apps.configure(<?php echo json_encode($appSettings, $appFlags); ?>);
        }
      </script>
      <?php } else { ?>
      <h1 class='hrc3-page-heading' id='hrc3AppHeading'><?php echo htmlspecialchars($appIsNamed ? (string)$appRecord['Title'] : $TextLauncherHeading, ENT_QUOTES, 'UTF-8'); ?></h1>
      <section class='hrc3-card' aria-labelledby='hrc3AppHeading'>
        <div class='hrc3-empty-state'>
          <p class='hrc3-empty'><?php echo htmlspecialchars($appIsNamed ? $TextAppNotFramed : $TextAppMissing, ENT_QUOTES, 'UTF-8'); ?></p>
          <p class='hrc3-note'><?php echo htmlspecialchars($appIsNamed ? $TextAppsNote : $TextAppMissingNote, ENT_QUOTES, 'UTF-8'); ?></p>
          <p><button type='button' class='hrc3-button' data-hrc3-go='apps'><?php echo htmlspecialchars($TextBackToApps, ENT_QUOTES, 'UTF-8'); ?></button></p>
        </div>
      </section>
      <?php } ?>
    </main>
<?php
// / Manually clean up sensitive memory. Helps to keep track of variable assignments.
// / A component is not a function, so its temporary variables are nulled & unset.
$appRecord = $appIsNamed = $appIsFramed = $appState = $appFlags = $appSettings = $appOpened = $appFolderAddress = NULL;
unset($appRecord, $appIsNamed, $appIsFramed, $appState, $appFlags, $appSettings, $appOpened, $appFolderAddress);
?>
