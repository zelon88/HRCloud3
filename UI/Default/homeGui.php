<?php
// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRCloud3, Copyright on 12/4/2026 by Justin Grimes, www.github.com/zelon88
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
// / The home page, from v1.1.0: a welcome, & HRAI, the assistant, which answers what a user asks it.
// / From v1.1.2 HRAI may name the Admin page, which it opens for an administrator alone.
// / HRAI's half on the server is in cloudCore.php, & this draws only where its conversation goes & the box a user asks in.
// / HRC3-Home.js sends each request, & puts each answer in the conversation as text & never as markup, in the words this page hands it.
// / The conversation is a region with role log, which holds its messages as an ordered list, because a list itself may not be a log.
// / The form is never sent. It names about:blank as where it would go, as the Files page's dialog does, so HRC3-SignIn.js never takes
// / it for one of the page's own posts.
// / Each suggestion is a button that asks HRAI what it says, & changes nothing.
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
$homeUsername = (isset($EnginePageState) && is_array($EnginePageState) && !empty($EnginePageState['SignedIn'])) ? (string)$EnginePageState['Username'] : '';
$homeFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
$homeSuggestion = '';
// / The words HRC3-Home.js puts each answer in, & the name each page goes by in the taskbar.
$homeText = array('you' => $TextAssistantYou, 'name' => $TextAssistantName, 'showInFiles' => $TextAssistantShowInFiles, 'abilities' => $TextAssistantAbilities,
  'pages' => array('home' => $TextHome, 'apps' => $TextApps, 'files' => $TextFiles, 'settings' => $TextSettings, 'admin' => $TextAdmin), 'top' => $TextTopOfLibrary, 'sizeUnits' => $TextSizeUnits);
// / -----------------------------------------------------------------------------------
?>
    <main class='hrc3-main hrc3-home' id='hrc3Main'>
      <h1 class='hrc3-page-heading'><?php echo htmlspecialchars(($homeUsername !== '' ? $TextWelcome.' '.$homeUsername : $TextHomeHeading), ENT_QUOTES, 'UTF-8'); ?></h1>
      <section class='hrc3-card hrc3-assistant' id='hrc3Assistant' aria-labelledby='hrc3AssistantHeading'>
        <div class='hrc3-assistant-head'>
          <svg class='hrc3-assistant-mark' viewBox='0 0 32 32' width='40' height='40' aria-hidden='true' focusable='false'><path d='M16 3l3.2 8.8L28 15l-8.8 3.2L16 27l-3.2-8.8L4 15l8.8-3.2z'/><circle cx='26' cy='6' r='2.2'/><circle cx='6.5' cy='26' r='1.6'/></svg>
          <div>
            <h2 id='hrc3AssistantHeading'><?php echo htmlspecialchars($TextAssistantHeading, ENT_QUOTES, 'UTF-8'); ?></h2>
            <p class='hrc3-note'><?php echo htmlspecialchars($TextAssistantIntro, ENT_QUOTES, 'UTF-8'); ?></p>
          </div>
        </div>
        <div class='hrc3-assistant-log' id='hrc3AssistantLog' role='log' aria-live='polite' aria-label='<?php echo htmlspecialchars($TextAssistantConversation, ENT_QUOTES, 'UTF-8'); ?>'>
          <ol class='hrc3-assistant-thread' id='hrc3AssistantThread'>
            <li class='hrc3-message hrc3-message-hrai'><span class='hrc3-hidden-text'><?php echo htmlspecialchars($TextAssistantName, ENT_QUOTES, 'UTF-8'); ?>: </span><?php echo htmlspecialchars($TextAssistantReplies['greeting'], ENT_QUOTES, 'UTF-8'); ?></li>
          </ol>
        </div>
        <form class='hrc3-assistant-form' id='hrc3AssistantForm' action='about:blank'>
          <label class='hrc3-hidden-text' for='hrc3AssistantInput'><?php echo htmlspecialchars($TextAssistantLabel, ENT_QUOTES, 'UTF-8'); ?></label>
          <input type='text' id='hrc3AssistantInput' maxlength='256' autocomplete='off' spellcheck='false' required placeholder='<?php echo htmlspecialchars($TextAssistantPlaceholder, ENT_QUOTES, 'UTF-8'); ?>'>
          <button type='submit' class='hrc3-button' id='hrc3AssistantAsk'><?php echo htmlspecialchars($TextAssistantAsk, ENT_QUOTES, 'UTF-8'); ?></button>
        </form>
        <div class='hrc3-suggestions' role='group' aria-label='<?php echo htmlspecialchars($TextAssistantSuggestionsLabel, ENT_QUOTES, 'UTF-8'); ?>'>
          <?php foreach ((array)$TextAssistantSuggestions as $homeSuggestion) { ?>
          <button type='button' class='hrc3-chip' data-hrc3-ask='<?php echo htmlspecialchars((string)$homeSuggestion, ENT_QUOTES, 'UTF-8'); ?>'><?php echo htmlspecialchars((string)$homeSuggestion, ENT_QUOTES, 'UTF-8'); ?></button>
          <?php } ?>
        </div>
      </section>
      <script src='<?php echo htmlspecialchars((string)$InterfaceAssets['Home'], ENT_QUOTES, 'UTF-8'); ?>'></script>
      <script>
        // / The page supplies values, & HRC3-Home.js supplies behavior.
        if (typeof HRC3Home !== 'undefined' && typeof HRC3Home.configure === 'function') {
          HRC3Home.configure(<?php echo json_encode(array('endpoint' => (string)($PageData['EntryPoint'] ?? 'cloudCore.php'), 'tokens' => (array)($PageData['Tokens'] ?? array()), 'text' => $homeText, 'replies' => $TextAssistantReplies, 'outcomes' => $TextFileOutcomes), $homeFlags); ?>);
        }
      </script>
    </main>
<?php
// / Manually clean up sensitive memory. Helps to keep track of variable assignments.
// / A component is not a function, so its temporary variables are nulled & unset.
$homeUsername = $homeFlags = $homeSuggestion = $homeText = NULL;
unset($homeUsername, $homeFlags, $homeSuggestion, $homeText);
?>
