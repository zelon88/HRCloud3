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
// / v1.1.4.
// / The Apps page, which is the App Launcher. It was the home page until v1.1.0, when HRAI took the home page.
// / From v1.1.4 each app a user may open is a tile, in the order the contract accepts them, with its icon, its title & what it is, as the
// / Engine's App Core describes it. A tile names the app page in data-hrc3-go & its app in data-hrc3-app, & HRC3-Functions.js posts to
// / it. Where no app can be opened, the page says so, & the log says why.
// / An app's title, description & icon are its manifest's, which the App Core checked, & each is written as text & never as markup.
// / It reads $PageData, the language pack, & no request.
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
$launcherApps = (isset($PageData['Apps']) && is_array($PageData['Apps'])) ? $PageData['Apps'] : array();
$launcherApp = array();
$launcherIndex = 0;
// / -----------------------------------------------------------------------------------
?>
    <main class='hrc3-main' id='hrc3Main'>
      <h1 class='hrc3-page-heading' id='hrc3LauncherHeading'><?php echo htmlspecialchars($TextLauncherHeading, ENT_QUOTES, 'UTF-8'); ?></h1>
      <section class='hrc3-card' aria-labelledby='hrc3LauncherHeading'>
        <?php if (count($launcherApps) > 0) { ?>
        <ul class='hrc3-launcher hrc3-launcher-apps' id='hrc3Launcher' aria-label='<?php echo htmlspecialchars($TextAppsLabel, ENT_QUOTES, 'UTF-8'); ?>'>
          <?php foreach ($launcherApps as $launcherIndex => $launcherApp) { ?>
          <li class='hrc3-launcher-item'>
            <button type='button' class='hrc3-app-tile' data-hrc3-go='app' data-hrc3-app='<?php echo htmlspecialchars((string)$launcherApp['Name'], ENT_QUOTES, 'UTF-8'); ?>' aria-labelledby='hrc3AppTitle<?php echo (int)$launcherIndex; ?>' aria-describedby='hrc3AppDescription<?php echo (int)$launcherIndex; ?>'>
              <img class='hrc3-app-icon' src='<?php echo htmlspecialchars((string)$launcherApp['Icon'], ENT_QUOTES, 'UTF-8'); ?>' alt='' width='48' height='48'>
              <span class='hrc3-app-title' id='hrc3AppTitle<?php echo (int)$launcherIndex; ?>'><?php echo htmlspecialchars((string)$launcherApp['Title'], ENT_QUOTES, 'UTF-8'); ?></span>
              <span class='hrc3-app-description' id='hrc3AppDescription<?php echo (int)$launcherIndex; ?>'><?php echo htmlspecialchars((string)$launcherApp['Description'], ENT_QUOTES, 'UTF-8'); ?></span>
            </button>
          </li>
          <?php } ?>
        </ul>
        <?php } else { ?>
        <div class='hrc3-launcher' id='hrc3Launcher'>
          <div class='hrc3-empty-state'>
            <svg class='hrc3-empty-art' viewBox='0 0 48 48' width='48' height='48' aria-hidden='true' focusable='false'><rect x='6' y='6' width='15' height='15' rx='4'/><rect x='27' y='6' width='15' height='15' rx='4'/><rect x='6' y='27' width='15' height='15' rx='4'/><rect x='27' y='27' width='15' height='15' rx='4' class='hrc3-empty-art-open'/></svg>
            <p class='hrc3-empty'><?php echo htmlspecialchars($TextNoApps, ENT_QUOTES, 'UTF-8'); ?></p>
            <p class='hrc3-note'><?php echo htmlspecialchars($TextAppsNote, ENT_QUOTES, 'UTF-8'); ?></p>
          </div>
        </div>
        <?php } ?>
      </section>
    </main>
<?php
// / Manually clean up sensitive memory. Helps to keep track of variable assignments.
// / A component is not a function, so its temporary variables are nulled & unset.
$launcherApps = $launcherApp = $launcherIndex = NULL;
unset($launcherApps, $launcherApp, $launcherIndex);
?>
