<?php
// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRCloud3, Copyright on 12/06/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / APPLICATION INFORMATION ...
// / HRCloud3 is a home-hosted cloud storage platform built on the HRProprietary Engine.
// /
// / FILE INFORMATION ...
// / v1.1.2.
// / The Admin page, from v1.1.2, which cloudCore.php offers to a signed in administrator alone: what this server runs & how its accounts
// / are kept, every account, every library, the newest warnings & errors in its log, & the commands that change what this page does not.
// / Everything it shows is in $PageData['Admin'], which cloudCore.php gathers, & $EnginePageState. Where Admin is missing, because it could
// / not be gathered, the page says so & shows nothing else, & the log says why.
// / Each account a page may change offers only the changes its state allows, as a button naming the change in data-hrc3-change, &
// / HRC3-Admin.js asks for the administrator's password in a dialog & sends the Engine's account action with it, then shows the account
// / as the Engine answers it is. An administrator's own account & every other administrator's offers none, because those are changed at
// / the command line. A form in the dialog carries the administrator's name in a field drawn hidden, which has no name, so nothing sends it,
// / for a browser & a password manager to know whose password it is, as the settings page does. The dialog's form is never sent.
// / A size & a moment are written in plain figures, & HRC3-Admin.js writes them again as the page's language writes them.
// / Every username, address, library name & line of the log is written as text & never as markup.
// / It reads $PageData, $EnginePageState, $InterfaceAssets & the language pack, & no request.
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
$adminState = (isset($EnginePageState) && is_array($EnginePageState)) ? $EnginePageState : array();
$adminData = (isset($PageData['Admin']) && is_array($PageData['Admin'])) ? $PageData['Admin'] : array();
$adminFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
$adminVersions = (array)($adminData['Versions'] ?? array());
$adminStorage = (array)($adminData['Storage'] ?? array());
$adminAccounts = (array)($adminData['Accounts'] ?? array());
$adminWarnings = (array)($adminData['Warnings'] ?? array());
$adminAgreement = (array)($adminState['Agreement'] ?? array());
$adminPolicy = in_array((string)($adminState['RecoveryKeys'] ?? ''), array('offered', 'required', 'forbidden'), TRUE) ? (string)$adminState['RecoveryKeys'] : 'offered';
$adminEntry = $adminLibrary = array();
$adminName = $adminLabel = $adminChange = $adminRowState = $adminRefused = '';
$adminIndex = 0;
// / Which changes each state of an account offers. HRC3-Admin.js is handed the same, so an account it changes offers what a page drawn again would.
$adminChangesFor = array('active' => array('disable', 'signout'), 'unconfirmed' => array('confirm', 'disable'), 'disabled' => array('enable'));
// / What --account does that this page does not, each as it is typed after the entry point.
$adminCommands = array('list' => '--account --list', 'add' => '--account --add NAME EMAIL', 'admin' => '--account --admin NAME', 'user' => '--account --user NAME',
  'password' => '--account --password NAME', 'remove' => '--account --remove NAME');
// / The words HRC3-Admin.js asks & answers in.
$adminText = array('changes' => $TextAdminChanges, 'ask' => $TextAdminAsk, 'notes' => $TextAdminAskNotes, 'states' => $TextAdminStates, 'passwordWrong' => $TextAdminPasswordWrong,
  'sizeUnits' => $TextSizeUnits, 'changesFor' => $adminChangesFor);
// / -----------------------------------------------------------------------------------
?>
    <main class='hrc3-main hrc3-admin' id='hrc3Main'>
      <h1 class='hrc3-page-heading'><?php echo htmlspecialchars($TextAdminHeading, ENT_QUOTES, 'UTF-8'); ?></h1>
      <div class='hrc3-admin-intro'>
        <p class='hrc3-welcome'><?php echo htmlspecialchars($TextAdminIntro, ENT_QUOTES, 'UTF-8'); ?></p>
        <button type='button' class='hrc3-button hrc3-button-quiet' data-hrc3-go='admin'><?php echo htmlspecialchars($TextAdminRefresh, ENT_QUOTES, 'UTF-8'); ?></button>
      </div>
      <?php if (count($adminData) === 0) { ?>
      <section class='hrc3-card'>
        <p class='hrc3-status'><?php echo htmlspecialchars($TextAdminUnavailable, ENT_QUOTES, 'UTF-8'); ?></p>
      </section>
      <?php } else { ?>
      <section class='hrc3-card' aria-labelledby='hrc3AdminServerHeading'>
        <h2 id='hrc3AdminServerHeading'><?php echo htmlspecialchars($TextAdminServerHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <dl class='hrc3-facts'>
          <?php foreach ((array)$TextAdminVersionNames as $adminName => $adminLabel) if (isset($adminVersions[$adminName]) && (string)$adminVersions[$adminName] !== '') { ?>
          <dt><?php echo htmlspecialchars((string)$adminLabel, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd dir='ltr'><?php echo htmlspecialchars((string)$adminVersions[$adminName], ENT_QUOTES, 'UTF-8'); ?></dd>
          <?php } ?>
          <dt><?php echo htmlspecialchars($TextAdminRegistration, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php echo htmlspecialchars((!empty($adminState['AllowRegistration']) ? $TextAdminRegistrationOpen : $TextAdminRegistrationClosed), ENT_QUOTES, 'UTF-8'); ?></dd>
          <dt><?php echo htmlspecialchars($TextAdminVisitors, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php echo htmlspecialchars((!empty($adminState['AllowAnonymous']) ? $TextAdminVisitorsAnonymous : $TextAdminVisitorsSignIn), ENT_QUOTES, 'UTF-8'); ?></dd>
          <dt><?php echo htmlspecialchars($TextAdminConfirmation, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php echo htmlspecialchars((!empty($adminState['RequireConfirmation']) ? $TextAdminRequired : $TextAdminNotRequired), ENT_QUOTES, 'UTF-8'); ?></dd>
          <dt><?php echo htmlspecialchars($TextAdminEmail, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php echo htmlspecialchars((!empty($adminState['EmailAvailable']) ? $TextAdminEmailOn : $TextAdminEmailOff), ENT_QUOTES, 'UTF-8'); ?></dd>
          <dt><?php echo htmlspecialchars($TextAdminRecoveryKeys, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php echo htmlspecialchars((string)($TextAdminRecoveryPolicies[$adminPolicy] ?? ''), ENT_QUOTES, 'UTF-8'); ?></dd>
          <dt><?php echo htmlspecialchars($TextTermsOfService, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php echo htmlspecialchars((!empty($adminAgreement['Terms']) ? $TextAdminOffered : $TextAdminNotOffered), ENT_QUOTES, 'UTF-8'); ?></dd>
          <dt><?php echo htmlspecialchars($TextPrivacyPolicy, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php echo htmlspecialchars((!empty($adminAgreement['Privacy']) ? $TextAdminOffered : $TextAdminNotOffered), ENT_QUOTES, 'UTF-8'); ?></dd>
          <?php if (!empty($adminAgreement['Terms']) or !empty($adminAgreement['Privacy'])) { ?>
          <dt><?php echo htmlspecialchars($TextAdminAgreement, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php echo htmlspecialchars((!empty($adminAgreement['Required']) ? $TextAdminRequired : $TextAdminNotRequired), ENT_QUOTES, 'UTF-8'); ?></dd>
          <?php } ?>
        </dl>
      </section>
      <section class='hrc3-card' id='hrc3AdminAccounts' aria-labelledby='hrc3AdminAccountsHeading'>
        <h2 id='hrc3AdminAccountsHeading'><?php echo htmlspecialchars($TextAdminAccountsHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class='hrc3-note'><?php echo htmlspecialchars($TextAdminAccountsNote, ENT_QUOTES, 'UTF-8'); ?></p>
        <p class='hrc3-status' id='hrc3AdminStatus' role='status' aria-live='polite' hidden></p>
        <?php if (empty($adminAccounts['Read'])) { ?>
        <p class='hrc3-status'><?php echo htmlspecialchars($TextAdminAccountsUnread, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } ?>
        <?php if (count((array)($adminAccounts['Entries'] ?? array())) === 0) { ?>
        <p class='hrc3-empty'><?php echo htmlspecialchars($TextAdminNoAccounts, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } else { ?>
        <div class='hrc3-admin-scroll' tabindex='0' role='region' aria-labelledby='hrc3AdminAccountsCaption'>
          <table class='hrc3-admin-table' id='hrc3AdminAccountsTable'>
            <caption id='hrc3AdminAccountsCaption'><?php echo htmlspecialchars($TextAdminAccountsCaption, ENT_QUOTES, 'UTF-8'); ?></caption>
            <thead>
              <tr>
                <th scope='col'><?php echo htmlspecialchars($TextAdminColumnAccount, ENT_QUOTES, 'UTF-8'); ?></th>
                <th scope='col'><?php echo htmlspecialchars($TextAdminColumnAddress, ENT_QUOTES, 'UTF-8'); ?></th>
                <th scope='col'><?php echo htmlspecialchars($TextAdminColumnState, ENT_QUOTES, 'UTF-8'); ?></th>
                <th scope='col'><?php echo htmlspecialchars($TextAdminColumnLastSignIn, ENT_QUOTES, 'UTF-8'); ?></th>
                <th scope='col'><?php echo htmlspecialchars($TextAdminColumnKeys, ENT_QUOTES, 'UTF-8'); ?></th>
                <th scope='col'><?php echo htmlspecialchars($TextColumnActions, ENT_QUOTES, 'UTF-8'); ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ((array)$adminAccounts['Entries'] as $adminEntry) { $adminIndex++; $adminRowState = isset($adminChangesFor[(string)($adminEntry['State'] ?? '')]) ? (string)$adminEntry['State'] : 'disabled'; ?>
              <tr data-hrc3-account='<?php echo htmlspecialchars((string)($adminEntry['Username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>' data-hrc3-state='<?php echo $adminRowState; ?>'>
                <th scope='row'><span id='hrc3AdminAccount<?php echo $adminIndex; ?>' class='hrc3-admin-name'><?php echo htmlspecialchars((string)($adminEntry['Username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span><?php if (!empty($adminEntry['You'])) { ?> <span class='hrc3-note'><?php echo htmlspecialchars($TextAdminYou, ENT_QUOTES, 'UTF-8'); ?></span><?php } ?><?php if ((string)($adminEntry['Role'] ?? '') === 'admin') { ?> <span class='hrc3-badge'><?php echo htmlspecialchars($TextAdminRoleAdmin, ENT_QUOTES, 'UTF-8'); ?></span><?php } ?></th>
                <td dir='ltr'><?php echo htmlspecialchars((string)($adminEntry['Address'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                <td data-hrc3-state-words><?php echo htmlspecialchars((string)($TextAdminStates[$adminRowState] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php if ((int)($adminEntry['LastSignIn'] ?? 0) > 0) { ?><time datetime='<?php echo gmdate('Y-m-d\TH:i:s\Z', (int)$adminEntry['LastSignIn']); ?>' data-hrc3-moment='<?php echo (int)$adminEntry['LastSignIn']; ?>'><?php echo gmdate('Y-m-d H:i', (int)$adminEntry['LastSignIn']); ?> UTC</time><?php } else { echo htmlspecialchars($TextAdminNever, ENT_QUOTES, 'UTF-8'); } ?></td>
                <td><?php if (empty($adminEntry['KeysRead'])) { echo htmlspecialchars($TextAdminKeysUnread, ENT_QUOTES, 'UTF-8'); } else if ((int)($adminEntry['Keys'] ?? 0) === 0) { echo htmlspecialchars($TextAdminKeysNone, ENT_QUOTES, 'UTF-8'); } else { ?><span class='hrc3-number'><?php echo (int)$adminEntry['Keys']; ?></span><?php if ((int)($adminEntry['Locked'] ?? 0) > 0) { ?> <span class='hrc3-locked'><?php echo htmlspecialchars(str_replace('{count}', (string)(int)$adminEntry['Locked'], $TextAdminKeysLocked), ENT_QUOTES, 'UTF-8'); ?></span><?php } ?><?php if (!empty($adminEntry['Recovery'])) { ?> <span class='hrc3-badge'><?php echo htmlspecialchars($TextAdminKeysRecovery, ENT_QUOTES, 'UTF-8'); ?></span><?php } ?><?php } ?></td>
                <td>
                  <div class='hrc3-row-actions'>
                    <?php if (!empty($adminEntry['You']) or (string)($adminEntry['Role'] ?? '') === 'admin') { ?>
                    <span class='hrc3-note'><?php echo htmlspecialchars($TextAdminAtCommandLine, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php } else foreach (array('confirm', 'disable', 'enable', 'signout') as $adminChange) { ?>
                    <button type='button' class='hrc3-button hrc3-button-small hrc3-button-quiet' data-hrc3-change='<?php echo $adminChange; ?>' aria-describedby='hrc3AdminAccount<?php echo $adminIndex; ?>'<?php echo in_array($adminChange, $adminChangesFor[$adminRowState], TRUE) ? '' : ' hidden'; ?>><?php echo htmlspecialchars((string)($TextAdminChanges[$adminChange] ?? ''), ENT_QUOTES, 'UTF-8'); ?></button>
                    <?php } ?>
                  </div>
                </td>
              </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
        <?php if ((int)($adminAccounts['Counted'] ?? 0) > count((array)$adminAccounts['Entries'])) { ?>
        <p class='hrc3-note'><?php echo htmlspecialchars(str_replace(array('{shown}', '{count}'), array((string)count((array)$adminAccounts['Entries']), (string)(int)$adminAccounts['Counted']), $TextAdminAccountsShown), ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } ?>
        <?php } ?>
      </section>
      <section class='hrc3-card' aria-labelledby='hrc3AdminLibrariesHeading'>
        <h2 id='hrc3AdminLibrariesHeading'><?php echo htmlspecialchars($TextAdminLibrariesHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <?php if (empty($adminStorage['On'])) { ?>
        <p class='hrc3-empty'><?php echo htmlspecialchars($TextAdminNoLibraries, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } else { ?>
        <?php if (empty($adminStorage['Usable'])) { ?>
        <p class='hrc3-status'><?php echo htmlspecialchars($TextAdminLibrariesUnusable, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } ?>
        <dl class='hrc3-facts'>
          <dt><?php echo htmlspecialchars($TextAdminTrashDays, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php echo ((int)($adminStorage['TrashDays'] ?? 0) > 0) ? (int)$adminStorage['TrashDays'] : htmlspecialchars($TextAdminTrashForever, ENT_QUOTES, 'UTF-8'); ?></dd>
          <dt><?php echo htmlspecialchars($TextAdminQuota, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php if ((int)($adminStorage['QuotaBytes'] ?? 0) > 0) { ?><span data-hrc3-bytes='<?php echo (int)$adminStorage['QuotaBytes']; ?>'><?php echo (int)$adminStorage['QuotaBytes']; ?> B</span><?php } else { echo htmlspecialchars($TextAdminNoLimit, ENT_QUOTES, 'UTF-8'); } ?></dd>
          <dt><?php echo htmlspecialchars($TextAdminDiskFree, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php if ((int)($adminStorage['FreeBytes'] ?? -1) >= 0) { ?><span data-hrc3-bytes='<?php echo (int)$adminStorage['FreeBytes']; ?>'><?php echo (int)$adminStorage['FreeBytes']; ?> B</span><?php } else { echo htmlspecialchars($TextAdminUnknown, ENT_QUOTES, 'UTF-8'); } ?></dd>
          <dt><?php echo htmlspecialchars($TextAdminDiskTotal, ENT_QUOTES, 'UTF-8'); ?></dt>
          <dd><?php if ((int)($adminStorage['TotalBytes'] ?? -1) >= 0) { ?><span data-hrc3-bytes='<?php echo (int)$adminStorage['TotalBytes']; ?>'><?php echo (int)$adminStorage['TotalBytes']; ?> B</span><?php } else { echo htmlspecialchars($TextAdminUnknown, ENT_QUOTES, 'UTF-8'); } ?></dd>
        </dl>
        <?php if (count((array)($adminStorage['Libraries'] ?? array())) > 0) { ?>
        <div class='hrc3-admin-scroll hrc3-admin-gap' tabindex='0' role='region' aria-labelledby='hrc3AdminLibrariesCaption'>
          <table class='hrc3-admin-table'>
            <caption id='hrc3AdminLibrariesCaption'><?php echo htmlspecialchars($TextAdminLibrariesCaption, ENT_QUOTES, 'UTF-8'); ?></caption>
            <thead>
              <tr>
                <th scope='col'><?php echo htmlspecialchars($TextAdminColumnLibrary, ENT_QUOTES, 'UTF-8'); ?></th>
                <th scope='col'><?php echo htmlspecialchars($TextAdminColumnKind, ENT_QUOTES, 'UTF-8'); ?></th>
                <th scope='col'><?php echo htmlspecialchars($TextAdminColumnWriters, ENT_QUOTES, 'UTF-8'); ?></th>
                <th scope='col'><?php echo htmlspecialchars($TextAdminColumnLevel, ENT_QUOTES, 'UTF-8'); ?></th>
                <th scope='col'><?php echo htmlspecialchars($TextAdminColumnCompression, ENT_QUOTES, 'UTF-8'); ?></th>
                <th scope='col'><?php echo htmlspecialchars($TextAdminColumnPlace, ENT_QUOTES, 'UTF-8'); ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ((array)$adminStorage['Libraries'] as $adminLibrary) { ?>
              <tr>
                <th scope='row'><?php echo htmlspecialchars((string)($adminLibrary['Name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($adminLibrary['Problem'])) { ?><span class='hrc3-note hrc3-admin-line'><?php echo htmlspecialchars($TextAdminLibraryProblem, ENT_QUOTES, 'UTF-8'); ?></span><?php } ?></th>
                <td><?php echo htmlspecialchars((string)($TextAdminKinds[(string)($adminLibrary['Kind'] ?? '')] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars((string)($TextAdminWriters[(string)($adminLibrary['Writers'] ?? '')] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars((string)($TextAdminLevelNames[(string)($adminLibrary['Level'] ?? '')] ?? ''), ENT_QUOTES, 'UTF-8'); ?><?php if ((string)($adminLibrary['UpTo'] ?? '') !== (string)($adminLibrary['Level'] ?? '') && isset($TextAdminLevelNames[(string)($adminLibrary['UpTo'] ?? '')])) { ?><span class='hrc3-note hrc3-admin-line'><?php echo htmlspecialchars(str_replace('{level}', (string)$TextAdminLevelNames[(string)$adminLibrary['UpTo']], $TextAdminUpTo), ENT_QUOTES, 'UTF-8'); ?></span><?php } ?></td>
                <td><?php echo htmlspecialchars((string)($TextAdminCompressions[(string)($adminLibrary['Compression'] ?? '')] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars((string)$TextAdminPlaces[!empty($adminLibrary['Placed']) ? 'placed' : 'own'], ENT_QUOTES, 'UTF-8'); ?></td>
              </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
        <?php } ?>
        <?php if (count((array)($adminStorage['Refused'] ?? array())) > 0) { ?>
        <div class='hrc3-status hrc3-admin-gap'>
          <p class='hrc3-admin-line'><?php echo htmlspecialchars($TextAdminRefused, ENT_QUOTES, 'UTF-8'); ?></p>
          <ul class='hrc3-admin-refused'>
            <?php foreach ((array)$adminStorage['Refused'] as $adminRefused) { ?>
            <li><?php echo htmlspecialchars((string)$adminRefused, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php } ?>
          </ul>
        </div>
        <?php } ?>
        <?php } ?>
      </section>
      <section class='hrc3-card' aria-labelledby='hrc3AdminWarningsHeading'>
        <h2 id='hrc3AdminWarningsHeading'><?php echo htmlspecialchars($TextAdminWarningsHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class='hrc3-note'><?php echo htmlspecialchars($TextAdminWarningsNote, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php if (empty($adminWarnings['Read'])) { ?>
        <p class='hrc3-status'><?php echo htmlspecialchars($TextAdminWarningsUnread, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } ?>
        <?php if (count((array)($adminWarnings['Entries'] ?? array())) === 0) { ?>
        <p class='hrc3-empty'><?php echo htmlspecialchars($TextAdminNoWarnings, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } else { ?>
        <ol class='hrc3-admin-log'>
          <?php foreach ((array)$adminWarnings['Entries'] as $adminEntry) { ?>
          <li class='hrc3-admin-log-<?php echo ((string)($adminEntry['Tier'] ?? '') === 'error') ? 'error' : 'warning'; ?>'>
            <span class='hrc3-admin-tier'><?php echo htmlspecialchars((string)($TextAdminTiers[((string)($adminEntry['Tier'] ?? '') === 'error') ? 'error' : 'warning'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class='hrc3-admin-time' dir='ltr'><?php echo htmlspecialchars((string)($adminEntry['Time'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class='hrc3-admin-text' dir='ltr'><?php echo htmlspecialchars((string)($adminEntry['Text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
          </li>
          <?php } ?>
        </ol>
        <?php } ?>
      </section>
      <section class='hrc3-card' aria-labelledby='hrc3AdminCommandsHeading'>
        <h2 id='hrc3AdminCommandsHeading'><?php echo htmlspecialchars($TextAdminCommandsHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class='hrc3-note'><?php echo htmlspecialchars($TextAdminCommandsNote, ENT_QUOTES, 'UTF-8'); ?></p>
        <dl class='hrc3-admin-commands'>
          <?php foreach ($adminCommands as $adminName => $adminLabel) { ?>
          <dt><code dir='ltr'>sudo php <?php echo htmlspecialchars((string)($PageData['EntryPoint'] ?? 'cloudCore.php'), ENT_QUOTES, 'UTF-8'); ?> <?php echo htmlspecialchars($adminLabel, ENT_QUOTES, 'UTF-8'); ?></code></dt>
          <dd><?php echo htmlspecialchars((string)($TextAdminCommands[$adminName] ?? ''), ENT_QUOTES, 'UTF-8'); ?></dd>
          <?php } ?>
        </dl>
      </section>
      <dialog class='hrc3-dialog' id='hrc3AdminDialog' aria-labelledby='hrc3AdminDialogMessage' aria-describedby='hrc3AdminDialogNote'>
        <form class='hrc3-form' id='hrc3AdminDialogForm' action='about:blank'>
          <p id='hrc3AdminDialogMessage'></p>
          <p class='hrc3-note' id='hrc3AdminDialogNote'></p>
          <input type='text' autocomplete='username' value='<?php echo htmlspecialchars((string)($adminState['Username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>' hidden>
          <label><?php echo htmlspecialchars($TextAdminPassword, ENT_QUOTES, 'UTF-8'); ?><input type='password' id='hrc3AdminPassword' autocomplete='current-password' maxlength='1024' required></label>
          <p class='hrc3-status' id='hrc3AdminDialogStatus' role='alert' hidden></p>
          <div class='hrc3-dialog-buttons'>
            <button type='submit' class='hrc3-button' id='hrc3AdminDialogConfirm' value='confirm'></button>
            <button type='submit' class='hrc3-button hrc3-button-quiet' value='cancel' formnovalidate><?php echo htmlspecialchars($TextCancel, ENT_QUOTES, 'UTF-8'); ?></button>
          </div>
        </form>
      </dialog>
      <script src='<?php echo htmlspecialchars((string)$InterfaceAssets['Admin'], ENT_QUOTES, 'UTF-8'); ?>'></script>
      <script>
        // / The page supplies values, & HRC3-Admin.js supplies behavior. It sends nothing until a change is asked for, & then with the page's key.
        if (typeof HRC3Admin !== 'undefined' && typeof HRC3Admin.configure === 'function') {
          HRC3Admin.configure(<?php echo json_encode(array('text' => $adminText), $adminFlags); ?>);
        }
      </script>
      <?php } ?>
    </main>
<?php
// / Manually clean up sensitive memory. Helps to keep track of variable assignments.
// / A component is not a function, so its temporary variables are nulled & unset.
$adminState = $adminData = $adminFlags = $adminVersions = $adminStorage = $adminAccounts = $adminWarnings = $adminAgreement = $adminPolicy = $adminEntry = $adminLibrary = NULL;
$adminName = $adminLabel = $adminChange = $adminRowState = $adminRefused = $adminIndex = $adminChangesFor = $adminCommands = $adminText = NULL;
unset($adminState, $adminData, $adminFlags, $adminVersions, $adminStorage, $adminAccounts, $adminWarnings, $adminAgreement, $adminPolicy, $adminEntry, $adminLibrary);
unset($adminName, $adminLabel, $adminChange, $adminRowState, $adminRefused, $adminIndex, $adminChangesFor, $adminCommands, $adminText);
?>
