<?php
// / -----------------------------------------------------------------------------------
// / This is HRCloud3's half of the configuration template, & everything below the marker is a
// / real config.php at default values. Not a description of one.
// / It holds the header & the guard a config.php opens with, $ConfigVersion & every setting only
// / HRCloud3 reads. Every setting the kernel or the Engine reads is the Engine's, in its half,
// / Resources/Engine/config-template.php, & config.php is written from both halves.
// / The kernel reads the names in both to know which settings config.php must hold & which become
// / globals, so no list of them is kept anywhere else. See configurationTemplatePaths() in
// / Resources/Kernel/kernel.php.
// / A missing config.php is written from them, with the Engine's settings first in each section the
// / two share. A repair adds whatever either holds that a live configuration lacks.
// / An operator's value is never replaced by a default here.
// / Adding a setting to this application means adding it here & to applicationConfigModel() in
// / cloudCore.php, & raising $ConfigVersion below & $RequiredConfigVersion in cloudCore.php.
// / Resources/config.php is what --config --repair writes from both halves.
// / Everything below the marker is copied verbatim, including the header & the guard, because a
// / generated configuration needs both. This note is not copied, because a generated
// / configuration is not a template & should not claim to be.
// / -----------------------------------------------------------------------------------

// / Copy from here down.
// / This file is generated from Resources/Contract/config-template.php & Resources/Engine/config-template.php. Edit the values below, never the structure.
// / A repair adds whatever either template holds & keeps every value set here. A structural edit is lost when the file is generated again.
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRCloud3, Copyright on 11/26/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application Information ...
// / HRCloud3 is a home-hosted cloud storage platform built on the HRProprietary Engine.
// /
// / File Information ...
// / v1.1.1.
// / This file contains the configuration information for HRCloud3.
// / Fill out this file completely & accurately before running the application.
// / Serious filesystem damage could occur from incorrect directory settings.
// / Be careful to preserve all syntax & formatting.
// /
// / Hardware Requirements ...
// / This application requires at least a Raspberry Pi Model B+ or greater.
// / This application will run on just about any x86 or x64 computer.
// /
// / Dependency Requirements ...
// / The authoritative list of dependencies is Resources/Engine/depends.php & Resources/Contract/depends.php, the Engine's half & the application's, & nothing else.
// / Run  php cloudCore.php -v  to see what this installation has.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Refuse direct execution. This file is a component & has no standalone context.
// / This halt cannot use quickDie. Reaching this line means cloudCore.php was never
// / loaded, so quickDie is not defined & calling it would replace a clear refusal with an
// / undefined function error.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRCloud3-2: This file cannot process your request! Please submit your request to cloudCore.php instead!'.PHP_EOL);
// / -----------------------------------------------------------------------------------

// / ------------------------------
// /  --Config Version--
// /   The version of HRCloud3 in which this config file last gained or lost a setting.
// /   The core refuses to run against a config file that is missing settings it requires.
// /   Do not change this value by hand. An update & --config --repair keep it current.
$ConfigVersion = 'v1.1.1';
// / ------------------------------

// / ------------------------------
// / ---Interface Information---
// /
// /  --Supported Interfaces--
// /   The interfaces this server offers, each a folder of the same name in UI.
// /   Default is always offered, because every other inherits from it & falls back to it.
// /   An interface listed here that is missing, or that reports a version this release does not require, is not used, & the log says why.
// /   Default is 'Default'.
$SupportedInterfaces = array('Default');
// /  --Default Interface--
// /   The interface a page is drawn with where a user has not chosen one.
// /   Valid options are the names in --Supported Interfaces--.
// /   Default is 'Default'.
$DefaultInterface = 'Default';
// /  --Allow User Selectable Interface--
// /   Whether a user may choose another interface from --Supported Interfaces--, in their settings or with ?interface= in an address.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowUserSelectableInterface = TRUE;
// /  --Supported Languages--
// /   The languages this server offers. The key is the language's code, which names its folder in an interface's Languages,
// /   & the value is its endonym, its name in its own language, so a user who landed on a language they cannot read still finds theirs.
// /   A language an interface does not carry falls back to --Default Language--, then to English.
// /   Default is 'en' => 'English'.
$SupportedLanguages = array('en' => 'English');
// /  --Default Language--
// /   The language a page is drawn in where a user has not chosen one.
// /   Valid options are the codes in --Supported Languages--.
// /   Default is 'en'.
$DefaultLanguage = 'en';
// /  --Allow User Selectable Language--
// /   Whether a user may choose another language from --Supported Languages--, in their settings or with ?language= in an address.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowUserSelectableLanguage = TRUE;
// /  --Supported Colors--
// /   The colors this server offers, from those an interface offers in its styleCore.php.
// /   An empty list offers every color the interface offers.
// /   Default is array(), which offers every one.
$SupportedColors = array();
// /  --Default Color--
// /   The color a page is drawn in where a user has not chosen one.
// /   A color the interface does not offer is a warning, & the first it offers is used.
// /   Default is 'blue'.
$DefaultColor = 'blue';
// /  --Allow User Selectable Color--
// /   Whether a user may choose another color, in their settings or with ?color= in an address.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$AllowUserSelectableColor = TRUE;
// /  --Mark Page Components--
// /   Whether every page marks where each of its components begins & ends, with a comment a browser's page source shows.
// /   Each mark names the component, the interface it came from, its stamp & its fingerprint, so an error a browser reports
// /   in a page can be traced to one file. It shows anybody who reads the page source how the interface is put together,
// /   so leave it off on a server others use. --Enhanced Logging Verbosity-- logs the same for every page, without showing it.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$MarkPageComponents = FALSE;
// / ------------------------------

// / ------------------------------
// / ---Storage Information---
// /
// /  --Libraries--
// /   The folders signed in users keep files in, each by its name, which a page shows as it is written.
// /   A name is 1 to 32 letters, digits, dashes & underscores, & begins with a letter or a digit.
// /   Kind is personal, where each user has a space of their own that no other user reaches, or shared,
// /   which every signed in user reads.
// /   Writers says who may write a shared library, & is admins, everyone or none. Default is admins.
// /   Only an admin takes something out of a shared library's trash for good, so what a user deletes
// /   there can still be put back.
// /   Location is empty, which keeps the library in Libraries in the data location, made the first time
// /   it is used, or the absolute path of a folder that is there already. A folder of your own must be
// /   the web server account's to be written. It is never in the data location, the installation, the
// /   document root or a folder the operating system keeps its own files in, & never holds one of them.
// /   A library taken off this list or renamed keeps its files where they are, & nobody reaches them.
// /   Encryption is none, which keeps each file as it was uploaded, or install, which keeps each file
// /   encrypted with the data key -fp makes in Secrets, & decrypts it as it is downloaded. A library
// /   put at install keeps what it already holds as it is until  sudo php cloudCore.php --storage --encrypt
// /   encrypts it. Back the data key up with the libraries, because nothing it encrypts can be read
// /   without it. Or user, for a personal library alone, which keeps each file encrypted with its user's
// /   own key, which only their password or the recovery key they chose to make opens. Each user's page
// /   seals what the library already holds with their key while they have it open. Back Accounts up
// /   with the libraries, because each user's key is kept there, wrapped. A user who forgets their
// /   password & has no recovery key loses what their key sealed.
// /   From v1.1.0 the name of each file & folder is sealed as well, at install & at user, & each folder
// /   keeps the IV its names are sealed under in a file no user can name. A page shows every name as
// /   its user gave it, & the disk shows none, though it still shows a name's length to 16 bytes, how
// /   many names a folder holds & how big each file is. A new name may be at most 127 bytes there, & a
// /   longer name a library already holds is kept as it is. A library's size & its folders' shape are
// /   never hidden.
// /   Default is none.
// /   EncryptionUpTo, for a personal library alone, lets each user raise the encryption of their own
// /   space in Settings, from its Encryption, the lowest they may choose, up to the level it names.
// /   Each user's page encrypts what their space already holds once they raise it, & a file is never
// /   kept less encrypted than it was, so a level lowered later changes only what is added after.
// /   Default is the library's Encryption, which lets its users choose nothing.
// /   From v1.1.1 Compression is off, on, or offered, for a personal library alone. on compresses each
// /   file written to the library as it is encrypted, so it does something only at install or user, or
// /   where users may raise their space to either. offered lets each user turn it on for their own
// /   space in Settings. What a library holds already is kept as it is, & a file whose name says it is
// /   compressed already, as a photo, a film, a song or an archive, is never tried. Compressing costs
// /   time as each file is written, a great deal on a small computer, & reading a file back costs
// /   little. The disk shows how far each part of a file shrank, though never what it holds, so a user
// /   who would rather it did not can leave offered off. A library at none is best compressed by its
// /   disk, as btrfs & ZFS can, which HRCloud3 never sees.
// /   Default is off.
// /   A library that cannot be used is left out & the log says why. Where none can be, a personal
// /   library named Drive is used.
// /   Run  php cloudCore.php -v  to see each library & whether it can be used.
// /   Requires --Enable Authentication--.
// /   Default is a personal library named Drive & a shared library named Shared that admins write, &
// /   neither is encrypted.
$Libraries = array(
  'Drive' => array('Kind' => 'personal', 'Location' => '', 'Encryption' => 'none'),
  'Shared' => array('Kind' => 'shared', 'Location' => '', 'Writers' => 'admins', 'Encryption' => 'none'));
// /  --Trash Lifetime--
// /   The days something deleted stays in a library's trash, where it can be put back, before it is
// /   taken away for good. Set it to 0 to keep the trash until it is emptied.
// /   Requires --Enable Authentication--.
// /   Valid options are integers from 0 to 3650.
// /   Default is 30.
$TrashLifetime = 30;
// / ------------------------------

// / ------------------------------
// / ---Agreement Information---
// /
// /  --Terms Of Service File--
// /   The absolute path of a text file holding this server's terms of service. Every page offers to
// /   show it, as plain text, & a user may be asked to agree to it. Leave it empty to offer none.
// /   It must be a regular file of 1 byte to 256 KiB of UTF-8 text the web server account can read.
// /   Keep it outside the document root, beside config.php, so only HRCloud3 shows it. A file that
// /   cannot be read is not offered, & nobody is asked to agree to it until it can be.
// /   Run  php cloudCore.php -v  to see whether it can be read.
// /   Requires --Enable Authentication--.
// /   Default is empty.
$TermsOfServiceFile = '';
// /  --Privacy Policy File--
// /   The absolute path of a text file holding this server's privacy policy, which is offered as
// /   --Terms Of Service File-- is, & read the same way. Leave it empty to offer none.
// /   Requires --Enable Authentication--.
// /   Default is empty.
$PrivacyPolicyFile = '';
// /  --Require Agreement--
// /   Whether a visitor must agree to the terms of service & the privacy policy to register, & a
// /   user who has not agreed to them must agree before they sign in. A user an administrator made
// /   with --account --add agrees as they first sign in. Each account keeps when it agreed & a hash
// /   of what it agreed to, & never the text.
// /   Requires --Terms Of Service File-- or --Privacy Policy File--.
// /   Valid options are TRUE or FALSE.
// /   Default is FALSE.
$RequireAgreement = FALSE;
// /  --Require Agreement Again--
// /   Whether a user agrees again as they next sign in once either document has changed since they
// /   agreed. Set it FALSE to ask a user to agree only to a document they have never agreed to. A
// /   user signed in when a document changes is asked the next time they sign in.
// /   Requires --Require Agreement--.
// /   Valid options are TRUE or FALSE.
// /   Default is TRUE.
$RequireAgreementAgain = TRUE;
// / ------------------------------
