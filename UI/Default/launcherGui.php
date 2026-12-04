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
// / v1.1.0.
// / The Apps page, which is the App Launcher. Each app a user may open will be a tile here.
// / No app is installed in this release, so the page says so. It was the home page until v1.1.0, when HRAI took the home page.
// / It reads the language pack, & no request.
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
// / -----------------------------------------------------------------------------------
?>
    <main class='hrc3-main' id='hrc3Main'>
      <h1 class='hrc3-page-heading' id='hrc3LauncherHeading'><?php echo htmlspecialchars($TextLauncherHeading, ENT_QUOTES, 'UTF-8'); ?></h1>
      <section class='hrc3-card' aria-labelledby='hrc3LauncherHeading'>
        <div class='hrc3-launcher' id='hrc3Launcher'>
          <div class='hrc3-empty-state'>
            <svg class='hrc3-empty-art' viewBox='0 0 48 48' width='48' height='48' aria-hidden='true' focusable='false'><rect x='6' y='6' width='15' height='15' rx='4'/><rect x='27' y='6' width='15' height='15' rx='4'/><rect x='6' y='27' width='15' height='15' rx='4'/><rect x='27' y='27' width='15' height='15' rx='4' class='hrc3-empty-art-open'/></svg>
            <p class='hrc3-empty'><?php echo htmlspecialchars($TextNoApps, ENT_QUOTES, 'UTF-8'); ?></p>
            <p class='hrc3-note'><?php echo htmlspecialchars($TextAppsNote, ENT_QUOTES, 'UTF-8'); ?></p>
          </div>
        </div>
      </section>
    </main>
