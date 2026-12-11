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
// / v1.1.3.
// / The settings page: the signed in user's account, & the interface, language & color they see.
// / The Engine's file lifetime is not offered, because HRCloud3 keeps a user's files until the user deletes them.
// / Each account form names the Engine's action in data-hrc3-action, & HRC3-Functions.js sends it with the page's key & says what the
// / Engine answered in the form's status. Until v1.1.3 the appearance form was an ordinary form, which posted back to this page.
// / A form an administrator turned off is not drawn, & neither is one this server cannot carry out, as changing an address without email.
// / A user's own encryption key has a card of its own, from v1.0.3, drawn where they have a key or a library here is at the user level.
// / It makes a recovery key, which the Engine hands back once & HRC3-Functions.js shows in the box below the form, & unlocks the keys a
// / password reset locked, where any are.
// / From v1.0.4 the card says what the administrator's --Recovery Keys-- means for the user. Where it is required & they have none, it
// / says so above the form, & where it is forbidden, it draws neither form & says what a reset loses. A card of its own, drawn hidden,
// / lets the user choose how each library that offers a choice keeps their files. HRC3-Functions.js asks the libraries, & draws a
// / choice for each that offers more than one level, in the words this page hands it, & shows the card only where there is one.
// / From v1.0.5 each form that asks for a password carries the account's name in a field drawn hidden, which has no name, so nothing
// / sends it. A browser & a password manager read it to know whose password it is.
// / From v1.1.0, where this server keeps libraries, a card of its own lists the user's rules for organizing files, with a form that adds
// / one & a switch that has each upload put away as it arrives. HRC3-Functions.js asks the Storage Core for the rules & the libraries,
// / & draws each rule in the words this page hands it. Its form is never sent, & names about:blank as where it would go.
// / From v1.1.1 the card that lets the user choose how each library keeps their files draws a switch, too, for each library that offers
// / to compress what they add, in the words this page hands it, & says what choosing a level does only where a library offers one.
// / From v1.1.3 every setting that asks for no password & builds nothing is kept as it is changed, & says so in a status of its own, as
// / HRC3-Functions.js keeps it. The appearance card's choices are kept in a signed in user's account, & in the tab otherwise, & its
// / form is never sent. A library's level is changed with a button of its own, once the user confirms the change in the dialog drawn
// / below the card, which says what the change does to the files the library holds.
// / It reads $PageData, $PageChoices, $InterfaceToUse, $LanguageToUse, $ColorToUse, $EnginePageState & the language pack, & no request.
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
$settingsState = (isset($EnginePageState) && is_array($EnginePageState)) ? $EnginePageState : array();
$settingsSignedIn = !empty($settingsState['SignedIn']);
$settingsMinimum = (int)($settingsState['MinimumPasswordLength'] ?? 12);
$settingsChoice = $settingsName = '';
$settingsHasChoices = (count((array)($PageChoices['Interfaces'] ?? array())) > 1 or count((array)($PageChoices['Languages'] ?? array())) > 1 or count((array)($PageChoices['Colors'] ?? array())) > 1);
$settingsKeys = !empty($settingsState['UserKeys']);
$settingsRecovery = !empty($settingsState['HasRecoveryKey']);
$settingsLocked = ((int)($settingsState['LockedKeys'] ?? 0) > 0);
$settingsPolicy = in_array((string)($settingsState['RecoveryKeys'] ?? ''), array('offered', 'required', 'forbidden'), TRUE) ? (string)$settingsState['RecoveryKeys'] : 'offered';
$settingsLevel = '';
$settingsNameField = "<input type='text' autocomplete='username' value='".htmlspecialchars((string)($settingsState['Username'] ?? ''), ENT_QUOTES, 'UTF-8')."' hidden>";
// / Whether the user keeps files here, so has rules to keep, & the words HRC3-Functions.js draws them in, from v1.1.0.
$settingsOrganize = ($settingsSignedIn && in_array('files', (array)($PageData['Pages'] ?? array()), TRUE));
$settingsKind = '';
$settingsOrganizeText = array('kinds' => $TextRuleKinds, 'extensionsWhat' => $TextRuleExtensionsWhat, 'sentence' => $TextRuleSentence, 'top' => $TextRuleTop,
  'unusable' => $TextRuleUnusable, 'remove' => $TextRemoveRule, 'outcomes' => $TextFileOutcomes);
// / -----------------------------------------------------------------------------------
?>
    <main class='hrc3-main' id='hrc3Main'>
      <h1 class='hrc3-page-heading'><?php echo htmlspecialchars($TextSettings, ENT_QUOTES, 'UTF-8'); ?></h1>
      <?php if (!empty($settingsState['Enabled']) && !$settingsSignedIn) { ?>
      <section class='hrc3-card'>
        <p><?php echo htmlspecialchars($TextNotSignedIn, ENT_QUOTES, 'UTF-8'); ?></p>
      </section>
      <?php } ?>
      <?php if ($settingsSignedIn) { ?>
      <section class='hrc3-card' aria-labelledby='hrc3AccountHeading'>
        <h2 id='hrc3AccountHeading'><?php echo htmlspecialchars($TextAccountHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <dl class='hrc3-facts'>
          <dt><?php echo htmlspecialchars($TextUsername, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php echo htmlspecialchars((string)$settingsState['Username'], ENT_QUOTES, 'UTF-8'); ?></dd>
          <dt><?php echo htmlspecialchars($TextAddressLabel, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd id='hrc3CurrentAddress' dir='ltr'><?php echo htmlspecialchars((string)($settingsState['Address'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></dd>
        </dl>
      </section>
      <section class='hrc3-card' aria-labelledby='hrc3PasswordHeading'>
        <h2 id='hrc3PasswordHeading'><?php echo htmlspecialchars($TextChangePasswordHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class='hrc3-note'><?php echo htmlspecialchars($TextChangePasswordNote, ENT_QUOTES, 'UTF-8'); ?></p>
        <form class='hrc3-form' data-hrc3-action='password' action='cloudCore.php' method='post'>
          <?php echo $settingsNameField; ?>
          <label><?php echo htmlspecialchars($TextCurrentPassword, ENT_QUOTES, 'UTF-8'); ?><input type='password' name='SignInPassword' autocomplete='current-password' maxlength='1024' required></label>
          <label><?php echo htmlspecialchars($TextNewPassword, ENT_QUOTES, 'UTF-8'); ?><input type='password' name='SignInNewPassword' autocomplete='new-password' minlength='<?php echo $settingsMinimum; ?>' maxlength='1024' required></label>
          <button type='submit' class='hrc3-button'><?php echo htmlspecialchars($TextChangePasswordButton, ENT_QUOTES, 'UTF-8'); ?></button>
          <p class='hrc3-status' role='status' aria-live='polite' data-hrc3-status hidden></p>
        </form>
      </section>
      <section class='hrc3-card' aria-labelledby='hrc3AddressHeading'>
        <h2 id='hrc3AddressHeading'><?php echo htmlspecialchars($TextChangeAddressHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <?php if (!empty($settingsState['EmailAvailable'])) { ?>
        <p class='hrc3-note'><?php echo htmlspecialchars($TextChangeAddressNote, ENT_QUOTES, 'UTF-8'); ?></p>
        <form class='hrc3-form' data-hrc3-action='address' action='cloudCore.php' method='post'>
          <?php echo $settingsNameField; ?>
          <label><?php echo htmlspecialchars($TextCurrentPassword, ENT_QUOTES, 'UTF-8'); ?><input type='password' name='SignInPassword' autocomplete='current-password' maxlength='1024' required></label>
          <label><?php echo htmlspecialchars($TextNewAddress, ENT_QUOTES, 'UTF-8'); ?><input type='email' name='SignInEmail' autocomplete='email' maxlength='254' required dir='ltr'></label>
          <button type='submit' class='hrc3-button'><?php echo htmlspecialchars($TextSendAddressCode, ENT_QUOTES, 'UTF-8'); ?></button>
          <p class='hrc3-status' role='status' aria-live='polite' data-hrc3-status hidden></p>
        </form>
        <form class='hrc3-form' data-hrc3-action='address-confirm' action='cloudCore.php' method='post' id='hrc3AddressConfirm' hidden>
          <label><?php echo htmlspecialchars($TextCode, ENT_QUOTES, 'UTF-8'); ?><input type='text' name='SignInCode' autocomplete='one-time-code' maxlength='10' required dir='ltr' class='hrc3-code'></label>
          <button type='submit' class='hrc3-button'><?php echo htmlspecialchars($TextConfirmAddressButton, ENT_QUOTES, 'UTF-8'); ?></button>
          <p class='hrc3-status' role='status' aria-live='polite' data-hrc3-status hidden></p>
        </form>
        <?php } else { ?>
        <p class='hrc3-note'><?php echo htmlspecialchars($TextNoEmail, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } ?>
      </section>
      <section class='hrc3-card' id='hrc3LevelsCard' aria-labelledby='hrc3LevelsHeading' data-hrc3-needs-recovery='<?php echo ($settingsPolicy === 'required' && !$settingsRecovery) ? '1' : '0'; ?>'<?php foreach ((array)$TextLevelNames as $settingsLevel => $settingsName) { ?> data-hrc3-level-<?php echo htmlspecialchars((string)$settingsLevel, ENT_QUOTES, 'UTF-8'); ?>='<?php echo htmlspecialchars((string)$settingsName, ENT_QUOTES, 'UTF-8'); ?>'<?php } ?> data-hrc3-compress='<?php echo htmlspecialchars($TextCompress, ENT_QUOTES, 'UTF-8'); ?>' data-hrc3-compress-note='<?php echo htmlspecialchars($TextCompressNote, ENT_QUOTES, 'UTF-8'); ?>'
          data-hrc3-change='<?php echo htmlspecialchars($TextLevelChange, ENT_QUOTES, 'UTF-8'); ?>' data-hrc3-change-ask='<?php echo htmlspecialchars($TextLevelAsk, ENT_QUOTES, 'UTF-8'); ?>'
          data-hrc3-change-raise='<?php echo htmlspecialchars($TextLevelRaise, ENT_QUOTES, 'UTF-8'); ?>' data-hrc3-change-lower='<?php echo htmlspecialchars($TextLevelLower, ENT_QUOTES, 'UTF-8'); ?>' hidden>
        <h2 id='hrc3LevelsHeading'><?php echo htmlspecialchars($TextLevelsHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class='hrc3-note'><?php echo htmlspecialchars($TextLevelsNote, ENT_QUOTES, 'UTF-8'); ?></p>
        <p class='hrc3-note' id='hrc3LevelsMore' hidden><?php echo htmlspecialchars($TextLevelsMore, ENT_QUOTES, 'UTF-8'); ?></p>
        <div id='hrc3Levels'></div>
      </section>
      <dialog class='hrc3-dialog' id='hrc3LevelDialog' aria-labelledby='hrc3LevelDialogMessage' aria-describedby='hrc3LevelDialogNote'>
        <form class='hrc3-form' id='hrc3LevelDialogForm' action='about:blank'>
          <p id='hrc3LevelDialogMessage'></p>
          <p class='hrc3-note' id='hrc3LevelDialogNote'></p>
          <div class='hrc3-dialog-buttons'>
            <button type='submit' class='hrc3-button' value='confirm'><?php echo htmlspecialchars($TextLevelChange, ENT_QUOTES, 'UTF-8'); ?></button>
            <button type='submit' class='hrc3-button hrc3-button-quiet' value='cancel' formnovalidate><?php echo htmlspecialchars($TextCancel, ENT_QUOTES, 'UTF-8'); ?></button>
          </div>
        </form>
      </dialog>
      <?php if ($settingsOrganize) { ?>
      <section class='hrc3-card' id='hrc3OrganizeCard' aria-labelledby='hrc3OrganizeHeading'>
        <h2 id='hrc3OrganizeHeading'><?php echo htmlspecialchars($TextOrganizeHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class='hrc3-note'><?php echo htmlspecialchars($TextOrganizeNote, ENT_QUOTES, 'UTF-8'); ?></p>
        <p class='hrc3-hidden-text' id='hrc3RulesCaption'><?php echo htmlspecialchars($TextRulesCaption, ENT_QUOTES, 'UTF-8'); ?></p>
        <ol class='hrc3-rules' id='hrc3Rules' aria-labelledby='hrc3RulesCaption' hidden></ol>
        <p class='hrc3-empty' id='hrc3RulesEmpty'><?php echo htmlspecialchars($TextRulesEmpty, ENT_QUOTES, 'UTF-8'); ?></p>
        <form class='hrc3-form hrc3-form-row hrc3-rule-form' id='hrc3RuleForm' action='about:blank'>
          <label><?php echo htmlspecialchars($TextRuleKindLabel, ENT_QUOTES, 'UTF-8'); ?>
            <select id='hrc3RuleKind'>
              <?php foreach ((array)$TextRuleKinds as $settingsKind => $settingsName) { ?>
              <option value='<?php echo htmlspecialchars((string)$settingsKind, ENT_QUOTES, 'UTF-8'); ?>'><?php echo htmlspecialchars((string)$settingsName, ENT_QUOTES, 'UTF-8'); ?></option>
              <?php } ?>
            </select>
          </label>
          <label id='hrc3RuleExtensionsLabel' hidden><?php echo htmlspecialchars($TextRuleExtensionsLabel, ENT_QUOTES, 'UTF-8'); ?><input type='text' id='hrc3RuleExtensions' maxlength='300' autocomplete='off' spellcheck='false' dir='ltr' aria-describedby='hrc3RuleExtensionsNote'><span class='hrc3-note' id='hrc3RuleExtensionsNote'><?php echo htmlspecialchars($TextRuleExtensionsNote, ENT_QUOTES, 'UTF-8'); ?></span></label>
          <label><?php echo htmlspecialchars($TextIntoLibrary, ENT_QUOTES, 'UTF-8'); ?><select id='hrc3RuleLibrary'></select></label>
          <label><?php echo htmlspecialchars($TextIntoFolder, ENT_QUOTES, 'UTF-8'); ?><input type='text' id='hrc3RuleFolder' maxlength='4096' autocomplete='off' spellcheck='false' aria-describedby='hrc3RuleFolderNote'><span class='hrc3-note' id='hrc3RuleFolderNote'><?php echo htmlspecialchars($TextIntoFolderNote, ENT_QUOTES, 'UTF-8'); ?></span></label>
          <button type='submit' class='hrc3-button'><?php echo htmlspecialchars($TextAddRule, ENT_QUOTES, 'UTF-8'); ?></button>
        </form>
        <div class='hrc3-switch-row'>
          <label class='hrc3-switch'><input type='checkbox' id='hrc3SmartUpload' aria-describedby='hrc3SmartUploadNote' disabled><span><?php echo htmlspecialchars($TextSmartUpload, ENT_QUOTES, 'UTF-8'); ?></span></label>
          <p class='hrc3-note' id='hrc3SmartUploadNote'><?php echo htmlspecialchars($TextSmartUploadNote, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <p class='hrc3-status' id='hrc3OrganizeStatus' role='status' aria-live='polite' hidden></p>
        <script>
          // / The page supplies the words, & HRC3-Functions.js draws the rules in them once it has begun.
          if (typeof HRC3 !== 'undefined') HRC3.organizeText = <?php echo json_encode($settingsOrganizeText, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>;
        </script>
      </section>
      <?php } ?>
      <?php if ($settingsKeys) { ?>
      <section class='hrc3-card' aria-labelledby='hrc3KeysHeading'>
        <h2 id='hrc3KeysHeading'><?php echo htmlspecialchars($TextKeysHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class='hrc3-note'><?php echo htmlspecialchars($TextKeysNote, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php if ($settingsPolicy === 'forbidden') { ?>
        <p class='hrc3-warning' id='hrc3RecoveryForbidden'><?php echo htmlspecialchars($TextRecoveryForbidden, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php if ($settingsLocked) { ?>
        <p class='hrc3-warning' id='hrc3LockedKeys'><?php echo htmlspecialchars($TextLockedForGood, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } ?>
        <?php } else { ?>
        <?php if ($settingsLocked) { ?>
        <p class='hrc3-warning' id='hrc3LockedKeys'><?php echo htmlspecialchars($TextLockedKeys, ENT_QUOTES, 'UTF-8'); ?></p>
        <form class='hrc3-form' data-hrc3-action='recovery-unlock' action='cloudCore.php' method='post' id='hrc3UnlockForm'>
          <?php echo $settingsNameField; ?>
          <label><?php echo htmlspecialchars($TextRecoveryKeyLabel, ENT_QUOTES, 'UTF-8'); ?><input type='text' name='SignInRecoveryKey' autocomplete='off' spellcheck='false' minlength='55' maxlength='128' required dir='ltr' class='hrc3-code'></label>
          <label><?php echo htmlspecialchars($TextCurrentPassword, ENT_QUOTES, 'UTF-8'); ?><input type='password' name='SignInPassword' autocomplete='current-password' maxlength='1024' required></label>
          <button type='submit' class='hrc3-button'><?php echo htmlspecialchars($TextUnlockButton, ENT_QUOTES, 'UTF-8'); ?></button>
          <p class='hrc3-status' role='status' aria-live='polite' data-hrc3-status hidden></p>
        </form>
        <?php } ?>
        <p id='hrc3RecoveryState'><?php echo htmlspecialchars(($settingsRecovery ? $TextRecoveryHeld : $TextRecoveryNone), ENT_QUOTES, 'UTF-8'); ?></p>
        <?php if ($settingsPolicy === 'required' && !$settingsRecovery) { ?>
        <p class='hrc3-warning' id='hrc3RecoveryRequired'><?php echo htmlspecialchars($TextRecoveryRequired, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } ?>
        <form class='hrc3-form' data-hrc3-action='recovery-make' action='cloudCore.php' method='post'>
          <?php echo $settingsNameField; ?>
          <label><?php echo htmlspecialchars($TextCurrentPassword, ENT_QUOTES, 'UTF-8'); ?><input type='password' name='SignInPassword' autocomplete='current-password' maxlength='1024' required></label>
          <button type='submit' class='hrc3-button' data-hrc3-again='<?php echo htmlspecialchars($TextMakeNewRecoveryButton, ENT_QUOTES, 'UTF-8'); ?>'><?php echo htmlspecialchars(($settingsRecovery ? $TextMakeNewRecoveryButton : $TextMakeRecoveryButton), ENT_QUOTES, 'UTF-8'); ?></button>
          <p class='hrc3-status' role='status' aria-live='polite' data-hrc3-status hidden></p>
        </form>
        <div class='hrc3-recovery' id='hrc3RecoveryBox' data-hrc3-held='<?php echo htmlspecialchars($TextRecoveryHeld, ENT_QUOTES, 'UTF-8'); ?>' hidden>
          <p class='hrc3-recovery-key' id='hrc3RecoveryKey' dir='ltr' translate='no'></p>
          <p class='hrc3-note'><?php echo htmlspecialchars($TextRecoveryKeyShown, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <?php } ?>
      </section>
      <?php } ?>
      <?php } ?>
      <?php if ($settingsHasChoices) { ?>
      <section class='hrc3-card' id='hrc3AppearanceCard' aria-labelledby='hrc3AppearanceHeading' data-hrc3-keeps='<?php echo $settingsSignedIn ? 'account' : 'tab'; ?>'>
        <h2 id='hrc3AppearanceHeading'><?php echo htmlspecialchars($TextAppearanceHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class='hrc3-note'><?php echo htmlspecialchars(($settingsSignedIn ? $TextAppearanceKept : $TextAppearanceTab.(!empty($settingsState['Enabled']) ? ' '.$TextAppearanceSignIn : '')), ENT_QUOTES, 'UTF-8'); ?></p>
        <form class='hrc3-form' id='hrc3AppearanceForm' action='about:blank'>
          <?php if (count((array)($PageChoices['Interfaces'] ?? array())) > 1) { ?>
          <div class='hrc3-choice-row'>
            <label><?php echo htmlspecialchars($TextInterface, ENT_QUOTES, 'UTF-8'); ?>
              <select data-hrc3-choice='interface'>
                <?php foreach ((array)$PageChoices['Interfaces'] as $settingsChoice) { ?>
                <option value='<?php echo htmlspecialchars((string)$settingsChoice, ENT_QUOTES, 'UTF-8'); ?>'<?php echo ($settingsChoice === $InterfaceToUse) ? ' selected' : ''; ?>><?php echo htmlspecialchars((string)$settingsChoice, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php } ?>
              </select>
            </label>
            <p class='hrc3-status' role='status' aria-live='polite' data-hrc3-status hidden></p>
          </div>
          <?php } ?>
          <?php if (count((array)($PageChoices['Languages'] ?? array())) > 1) { ?>
          <div class='hrc3-choice-row'>
            <label><?php echo htmlspecialchars($TextLanguage, ENT_QUOTES, 'UTF-8'); ?>
              <select data-hrc3-choice='language'>
                <?php foreach ((array)$PageChoices['Languages'] as $settingsChoice => $settingsName) { ?>
                <option value='<?php echo htmlspecialchars((string)$settingsChoice, ENT_QUOTES, 'UTF-8'); ?>' lang='<?php echo htmlspecialchars((string)$settingsChoice, ENT_QUOTES, 'UTF-8'); ?>'<?php echo ($settingsChoice === $LanguageToUse) ? ' selected' : ''; ?>><?php echo htmlspecialchars((string)$settingsName, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php } ?>
              </select>
            </label>
            <p class='hrc3-status' role='status' aria-live='polite' data-hrc3-status hidden></p>
          </div>
          <?php } ?>
          <?php if (count((array)($PageChoices['Colors'] ?? array())) > 1) { ?>
          <div class='hrc3-choice-row'>
            <label><?php echo htmlspecialchars($TextColor, ENT_QUOTES, 'UTF-8'); ?>
              <select data-hrc3-choice='color'>
                <?php foreach ((array)$PageChoices['Colors'] as $settingsChoice) { ?>
                <option value='<?php echo htmlspecialchars((string)$settingsChoice, ENT_QUOTES, 'UTF-8'); ?>'<?php echo ($settingsChoice === $ColorToUse) ? ' selected' : ''; ?>><?php echo htmlspecialchars((string)($TextColorNames[$settingsChoice] ?? $settingsChoice), ENT_QUOTES, 'UTF-8'); ?></option>
                <?php } ?>
              </select>
            </label>
            <p class='hrc3-status' role='status' aria-live='polite' data-hrc3-status hidden></p>
          </div>
          <?php } ?>
        </form>
        <button type='button' class='hrc3-button hrc3-button-quiet hrc3-appearance-show' id='hrc3AppearanceShow' hidden><?php echo htmlspecialchars($TextShowNow, ENT_QUOTES, 'UTF-8'); ?></button>
      </section>
      <?php } ?>
    </main>
<?php
// / Manually clean up sensitive memory. Helps to keep track of variable assignments.
// / A component is not a function, so its temporary variables are nulled & unset.
$settingsState = $settingsSignedIn = $settingsMinimum = $settingsChoice = $settingsName = $settingsHasChoices = $settingsKeys = $settingsRecovery = $settingsLocked = $settingsPolicy = $settingsLevel = $settingsNameField = NULL;
$settingsOrganize = $settingsKind = $settingsOrganizeText = NULL;
unset($settingsState, $settingsSignedIn, $settingsMinimum, $settingsChoice, $settingsName, $settingsHasChoices, $settingsKeys, $settingsRecovery, $settingsLocked, $settingsPolicy, $settingsLevel, $settingsNameField);
unset($settingsOrganize, $settingsKind, $settingsOrganizeText);
?>
