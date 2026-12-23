<?php
// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRCloud3, Copyright on 11/26/2026 by Justin Grimes, www.github.com/zelon88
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
// / The end of every page. It starts the script library, & the sign in library where accounts are on, & closes what header.php opened.
// / From v1.1.0 it draws a button for each of this server's terms of service & privacy policy the Engine offers, below every page. Each
// / sends a form of its own, which opens the document in a new tab, & which a button on the sign in page sends as well, by its id.
// / The footer is the one component every page shares, & each library must be running before the page sends anything.
// / The page tells the sign in library only whether it is signed in, how often to trade its key & where to send it. The key is in the tab,
// / & never in a page.
// / From v1.1.4 a page whose request named an app draws itself again with that app, so a page that loads again, & a sign in on its way to
// / the app page, still lead to the app.
// / From v1.1.6 it draws itself again with the file the app was opened with as well, in the form it posts & never in the address, so a
// / page that loads again, & a key traded on the way to it, still open that file.
// / It reads $PageName, $InterfaceAssets, $InterfaceToUse, $LanguageToUse, $ColorToUse, $PageData, $EnginePageState & the language pack, & no request.
// / See Documentation/CREATING_INTERFACES.txt.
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
$footerState = (isset($EnginePageState) && is_array($EnginePageState)) ? $EnginePageState : array();
$footerChoices = array('interface' => (string)$InterfaceToUse, 'language' => (string)$LanguageToUse, 'color' => (string)$ColorToUse);
$footerHome = 'cloudCore.php?interface='.rawurlencode((string)$InterfaceToUse).'&language='.rawurlencode((string)$LanguageToUse).'&color='.rawurlencode((string)$ColorToUse);
// / The fields that draw this page again. A sign in page draws the page its request asked for, which is where signing in leads.
$footerHere = array(array('page', ($PageName === 'engine' ? (string)($PageData['Resume'] ?? 'home') : (string)$PageName)), array('interface', (string)$InterfaceToUse), array('language', (string)$LanguageToUse), array('color', (string)$ColorToUse));
if (isset($PageData['App']['Name']) && is_string($PageData['App']['Name'])) $footerHere[] = array('App', $PageData['App']['Name']);
if (isset($PageData['App']['Open']) && is_array($PageData['App']['Open'])) array_push($footerHere, array('AppOpenLibrary', (string)($PageData['App']['Open']['Library'] ?? '')),
  array('AppOpenFolder', (string)($PageData['App']['Open']['Folder'] ?? '')), array('AppOpenName', (string)($PageData['App']['Open']['Name'] ?? '')));
$footerMessages = $TextOutcomes;
$footerMessages['password-short'] = $TextOutcomes['password-short'].' '.(int)($footerState['MinimumPasswordLength'] ?? 12).'.';
$footerFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
// / The documents the Engine offers, from v1.1.0, each by the id of its form, the page that shows it & its name.
$footerAgreement = (isset($footerState['Agreement']) && is_array($footerState['Agreement'])) ? $footerState['Agreement'] : array();
$footerDocuments = array();
if (!empty($footerAgreement['Terms'])) $footerDocuments['hrc3DocumentTerms'] = array('terms', $TextTermsOfService);
if (!empty($footerAgreement['Privacy'])) $footerDocuments['hrc3DocumentPrivacy'] = array('privacy', $TextPrivacyPolicy);
$footerFormId = '';
$footerDocument = array();
// / -----------------------------------------------------------------------------------
?>
    <?php if (count($footerDocuments) > 0) { ?>
    <footer class='hrc3-footer'>
      <nav class='hrc3-footer-nav' aria-label='<?php echo htmlspecialchars($TextDocumentsNavigation, ENT_QUOTES, 'UTF-8'); ?>'>
        <?php foreach ($footerDocuments as $footerFormId => $footerDocument) { ?>
        <form id='<?php echo $footerFormId; ?>' class='hrc3-footer-form' action='<?php echo htmlspecialchars($footerHome, ENT_QUOTES, 'UTF-8'); ?>' method='post' target='_blank'>
          <input type='hidden' name='Token1' value='<?php echo htmlspecialchars((string)($PageData['Tokens']['Token1'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>'>
          <input type='hidden' name='Token2' value='<?php echo htmlspecialchars((string)($PageData['Tokens']['Token2'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>'>
          <input type='hidden' name='SignInAction' value='page'>
          <input type='hidden' name='SignInPage' value='<?php echo $footerDocument[0]; ?>'>
          <button type='submit' class='hrc3-link-button'><?php echo htmlspecialchars((string)$footerDocument[1], ENT_QUOTES, 'UTF-8'); ?><span class='hrc3-hidden-text'> <?php echo htmlspecialchars($TextOpensNewTab, ENT_QUOTES, 'UTF-8'); ?></span></button>
        </form>
        <?php } ?>
      </nav>
    </footer>
    <?php } ?>
    <script>
      // / The page supplies values, & HRC3-Functions.js & HRC3-SignIn.js supply behavior.
      if (typeof HRC3 !== 'undefined' && typeof HRC3.start === 'function') {
        HRC3.start(<?php echo json_encode(array('endpoint' => (string)($PageData['EntryPoint'] ?? 'cloudCore.php'), 'tokens' => (array)($PageData['Tokens'] ?? array()), 'choices' => $footerChoices, 'messages' => $footerMessages), $footerFlags); ?>);
      }
      <?php if (!empty($footerState['Enabled'])) { ?>
      if (typeof HRC3SignIn !== 'undefined' && typeof HRC3SignIn.start === 'function') {
        HRC3SignIn.start(<?php echo json_encode(array('endpoint' => (string)($PageData['EntryPoint'] ?? 'cloudCore.php'), 'prefix' => 'HRC3-SIGNIN:', 'signedIn' => !empty($footerState['SignedIn']),
          'life' => (int)($footerState['KeyLifetime'] ?? 30), 'interval' => (int)($footerState['ExchangeInterval'] ?? 6), 'tokens' => (array)($PageData['Tokens'] ?? array()),
          'workerPath' => (string)$InterfaceAssets['SignInTimer'], 'home' => $footerHome, 'here' => $footerHere,
          'notices' => array('signed-out' => $TextOutcomes['signed-out'], 'ended' => $TextOutcomes['ended'], 'password-changed' => $TextOutcomes['password-changed'])), $footerFlags); ?>);
      }
      <?php } ?>
    </script>
  </body>
</html>
<?php
// / Manually clean up sensitive memory. Helps to keep track of variable assignments.
// / A component is not a function, so its temporary variables are nulled & unset.
$footerState = $footerChoices = $footerHome = $footerHere = $footerMessages = $footerFlags = $footerAgreement = $footerDocuments = $footerFormId = $footerDocument = NULL;
unset($footerState, $footerChoices, $footerHome, $footerHere, $footerMessages, $footerFlags, $footerAgreement, $footerDocuments, $footerFormId, $footerDocument);
?>
