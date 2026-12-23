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
// / The English language pack of the Default interface. Every string a page shows, & nothing else.
// / The Page Core requires it from inside the function that builds a page, so every string is local to that call & nothing
// / outside it can read one. English is the last rung of the language ladder, so this pack must define every string a page reads.
// / Another pack defines only what it translates, & the Page Core loads this one under it.
// / UTF-8, with no byte order mark.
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

// / -----------------------------------------------------------------------------------
// / The version of this pack, which the Page Core compares with $RequiredLanguageVersion, & the way it reads.
$LanguageVersion = 'v1.1.6';
$LanguageDirection = 'ltr';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / What each page is called, in the title of the window.
$TextPageTitles = array('engine' => 'Sign in', 'home' => 'Home', 'apps' => 'Apps', 'files' => 'Files', 'settings' => 'Settings', 'admin' => 'Admin', 'app' => 'App');
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The bar at the top of every page a signed in user sees.
$TextMainNavigation = 'Main';
$TextHome = 'Home';
$TextApps = 'Apps';
$TextFiles = 'Files';
$TextSettings = 'Settings';
$TextAdmin = 'Admin';
$TextSignIn = 'Sign in';
$TextSignOut = 'Sign out';
$TextSignedInAs = 'Signed in as';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The Apps page, which is the App Launcher, from v1.1.0. It was the home page until then.
// / From v1.1.4 each app is a tile, & the page says so where no app can be opened, which its administrator's log says why.
$TextLauncherHeading = 'Apps';
$TextNoApps = 'No app can be opened right now.';
$TextAppsNote = 'This server\'s administrator can see why in its log.';
$TextAppsLabel = 'Your apps';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The page that frames one app, from v1.1.4. The app draws everything inside its frame itself.
$TextAppMissing = 'That app is not here.';
$TextAppMissingNote = 'It may have been removed, or this server may not offer it.';
$TextAppNotFramed = 'This app could not be opened safely, so it was not opened.';
$TextBackToApps = 'Back to Apps';
// / An app opened with a file from the Files page, from v1.1.6, is framed below a bar that names the file & goes back to its folder.
$TextBackToFiles = 'Back to Files';
$TextOpenedFile = 'File opened:';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The home page, from v1.1.0, which welcomes a user & holds HRAI, the assistant, which answers what a user asks it in English.
// / {page}, {library}, {query}, {count}, {used}, {quota}, {folder} & {name} are replaced by the page.
$TextWelcome = 'Welcome,';
$TextHomeHeading = 'Home';
$TextAssistantHeading = 'HRAI';
$TextAssistantIntro = 'Ask HRAI to open a page or a library, find a file by its name, make a folder, or say how much space you use.';
$TextAssistantLabel = 'Ask HRAI';
$TextAssistantPlaceholder = 'Find my tax return';
$TextAssistantAsk = 'Ask';
$TextAssistantConversation = 'Your conversation with HRAI';
$TextAssistantYou = 'You';
$TextAssistantName = 'HRAI';
$TextAssistantSuggestionsLabel = 'Try asking';
// / Each suggestion is sent as it is written when it is pressed, so none changes anything.
$TextAssistantSuggestions = array('What can you do?', 'How much space am I using?', 'Find report', 'Open Files');
$TextAssistantAbilities = array('Open a page: open Files, or open Settings.', 'Open a library: open Drive.', 'Find files by their names: find report.',
  'Make a folder: make a folder called Projects in Drive.', 'Say how much space you use: how much space am I using?');
$TextAssistantShowInFiles = 'Show in Files';
$TextAssistantReplies = array(
  'greeting' => 'Hello! What can I do for you?',
  'help' => 'Here is what I can do:',
  'unknown' => 'I do not know how to do that yet. Here is what I can do:',
  'go' => 'Opening {page}.',
  'library' => 'Opening the library {library}.',
  'library-unknown' => 'You have no library called {library}.',
  'found' => array('one' => 'I found {count} match for {query}:', 'other' => 'I found {count} matches for {query}:'),
  'found-cut' => 'There may be more. Ask with more of the name to find fewer.',
  'found-none' => 'I found nothing named like {query}.',
  'space' => 'You are using {used} of the {quota} you may keep.',
  'space-unlimited' => 'You are using {used}. This server sets no limit.',
  'space-unknown' => 'I could not measure your files right now.',
  'folder-made' => 'I made the folder {folder} in {library}.',
  'folder-named' => 'What should the folder be called? Say, for example, make a folder called Projects in Drive.',
  'folder-failed' => 'I could not make the folder {folder} in {library}.',
  'signout' => 'Signing you out.',
  'signed-out' => 'Sign in so I can reach your files.',
  'no-storage' => 'This server keeps no files, so I cannot do that here.',
  'query-invalid' => 'I cannot search for that. Leave out slashes, and keep it shorter.',
  'request-invalid' => 'I could not read that. Ask in a sentence of up to 256 characters.',
  'unavailable' => 'That could not be done right now. Please try again later.',
  'no-answer' => 'The server did not answer. Please try again.');
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The Files page, where a signed in user keeps files in the libraries an administrator names, from v1.0.0.
// / A library's own name is the administrator's, & is shown as it is written.
// / {name}, {count}, {days} & {percent} are replaced by the page. A sentence about a number is given for each plural category the
// / language has, as Intl.PluralRules names them, & English has one & other.
$TextFilesHeading = 'Files';
$TextLibrary = 'Library';
$TextLibraryPersonal = 'Only you can see this library.';
$TextLibraryShared = 'Everybody who signs in can see this library.';
$TextLibrarySharedReadOnly = 'Everybody who signs in can see this library. You can only read it.';
// / What a library's level of encryption means to its user, from v1.0.3, said after who can see it.
$TextLibraryLevelInstall = 'Its files are kept encrypted on the server.';
$TextLibraryLevelUser = 'Its files are encrypted with your own key, which only your password or your recovery key opens.';
$TextFolderTrail = 'Folder';
$TextUpload = 'Upload files';
$TextNewFolder = 'New folder';
$TextShowTrash = 'Trash';
$TextShowFiles = 'Back to files';
$TextEmptyTrash = 'Empty the trash';
$TextFilesCaption = 'What this folder holds';
$TextTrashCaption = 'What was deleted from this library';
$TextColumnName = 'Name';
$TextColumnSize = 'Size';
$TextColumnChanged = 'Changed';
$TextColumnFrom = 'Deleted from';
$TextColumnDeleted = 'Deleted';
$TextColumnActions = 'Actions';
$TextDownload = 'Download';
$TextRename = 'Rename';
$TextMove = 'Move';
$TextCopy = 'Copy';
$TextDelete = 'Delete';
$TextRestore = 'Put back';
$TextDeleteForever = 'Delete forever';
$TextOpenFolder = 'Open the folder {name}';
// / A file of a kind an app opens is opened with it, from v1.1.6. {app} is the app's title, which is its own & is shown as it is written.
$TextOpenWith = 'Open with {app}';
$TextOpenFileWith = 'Open {name} with {app}';
$TextTopOfLibrary = 'the top of the library';
$TextFolderEmpty = 'This folder is empty. Upload files or drop them here.';
$TextTrashEmpty = 'The trash is empty.';
$TextLoading = 'Loading';
$TextNoLibraries = 'No library is available. Contact the administrator.';
$TextFilesNotSignedIn = 'Sign in to see your files.';
$TextNameLabel = 'Name';
$TextIntoLibrary = 'Into the library';
$TextIntoFolder = 'Into the folder';
$TextIntoFolderNote = 'Separate the names of folders with /. Leave it empty for the top of the library.';
$TextCancel = 'Cancel';
$TextConfirmDelete = 'Move {name} to the trash?';
$TextConfirmPurge = 'Delete {name} forever? It cannot be put back.';
$TextConfirmEmpty = 'Empty the trash? Nothing in it can be put back.';
$TextUploading = 'Uploading {name}, {percent}%';
$TextUploadedSome = array('one' => '{count} file was uploaded. {name}: ', 'other' => '{count} files were uploaded. {name}: ');
$TextUploadedAll = array('one' => '{count} file was uploaded.', 'other' => '{count} files were uploaded.');
$TextTrashKeeps = array('one' => 'What is deleted is kept here for {days} day, then deleted forever.', 'other' => 'What is deleted is kept here for {days} days, then deleted forever.');
$TextTrashKeepsForever = 'What is deleted is kept here until the trash is emptied.';
$TextFolderCut = array('one' => 'This folder holds more than {count} item, so only the first is shown.', 'other' => 'This folder holds more than {count} items, so only the first {count} are shown.');
$TextSizeUnits = array('B', 'KB', 'MB', 'GB', 'TB');
// / Choosing several entries at once, & what each choice does to them, from v1.1.0.
$TextSelectAll = 'Choose everything in this folder';
$TextSelectEntry = 'Choose {name}';
$TextSelectedCount = array('one' => '{count} chosen', 'other' => '{count} chosen');
$TextOrganize = 'Organize';
$TextClearSelection = 'Clear';
$TextConfirmDeleteSelected = array('one' => 'Move {count} item to the trash?', 'other' => 'Move {count} items to the trash?');
$TextMoveSelected = array('one' => 'Move {count} item', 'other' => 'Move {count} items');
$TextMovedCount = array('one' => '{count} item was moved.', 'other' => '{count} items were moved.');
$TextTrashedCount = array('one' => '{count} item was moved to the trash.', 'other' => '{count} items were moved to the trash.');
$TextOrganizedCount = array('one' => '{count} item was put away.', 'other' => '{count} items were put away.');
$TextPlacedCount = array('one' => '{count} was already where its rule says.', 'other' => '{count} were already where their rules say.');
$TextNoRuleCount = array('one' => 'No rule matches {count}.', 'other' => 'No rule matches {count}.');
$TextNotDoneCount = array('one' => '{count} could not be. {reason}', 'other' => '{count} could not be. {reason}');
$TextNoRules = 'You have no rules yet. Add them in Settings, under Organize your files.';
$TextWorking = array('one' => 'Working on {count} item.', 'other' => 'Working on {count} items.');
// / A name sealed with a key of the user's that is locked, which is shown as it is on the disk, from v1.1.0.
$TextSealedName = 'Hidden name';
$TextSealedNote = 'This name is sealed with a key of yours that is locked, because your password was reset. Enter your recovery key in Settings to read it.';
// / A file sealed with a key of the user's they cannot open, & the files a library at the user level seals with their key, from v1.0.3.
$TextLocked = 'Locked';
$TextLockedNote = 'This file is locked, because your password was reset. Enter your recovery key in Settings to unlock it.';
$TextConverting = array('one' => 'Encrypting your older files with your key. {count} file is done so far.', 'other' => 'Encrypting your older files with your key. {count} files are done so far.');
$TextConverted = array('one' => '{count} older file was encrypted with your key.', 'other' => '{count} older files were encrypted with your key.');
// / What a library raised to the install level says as it encrypts what it held, from v1.0.4.
$TextConvertingInstall = array('one' => 'Encrypting your older files. {count} file is done so far.', 'other' => 'Encrypting your older files. {count} files are done so far.');
$TextConvertedInstall = array('one' => '{count} older file was encrypted.', 'other' => '{count} older files were encrypted.');
// / What the Files page says when a library answers, by the outcome the Engine's Storage Core names.
$TextFileOutcomes = array(
  'made' => 'The folder was made.',
  'uploaded' => 'Uploaded.',
  'renamed' => 'Renamed.',
  'moved' => 'Moved.',
  'copied' => 'Copied.',
  'trashed' => 'Moved to the trash.',
  'restored' => 'Put back.',
  'purged' => 'Deleted forever.',
  'emptied' => 'The trash was emptied.',
  'exists' => 'Something with that name is already there.',
  'name-invalid' => 'That name cannot be used. A name holds no slash, does not begin or end with a space, and is not . or ..',
  'missing' => 'That is not there any more.',
  'into-itself' => 'A folder cannot go inside itself.',
  'read-only' => 'You can only read this library.',
  'not-allowed' => 'Only an administrator, or whoever added it, can delete that forever.',
  'quota' => 'That would take you past the space you may use.',
  'disk-full' => 'The server does not have room for that.',
  'too-large' => 'That is larger than this server accepts.',
  'upload-failed' => 'That upload did not finish. Please try again.',
  'library-unknown' => 'That library is not available.',
  'folder-invalid' => 'That folder cannot be used.',
  'action-invalid' => 'That could not be done.',
  'unavailable' => 'That could not be done right now. Please try again later.',
  'signed-out' => 'You have been signed out.',
  'locked' => 'That file is locked, because your password was reset. Enter your recovery key in Settings to unlock it.',
  'sign-in-again' => 'Sign out and sign in again to use the files your key encrypts.',
  'recovery-needed' => 'Make a recovery key in Settings first. This library encrypts your files with your own key, and this server keeps nothing encrypted with it until you have a recovery key.',
  'name-long' => 'That name is too long for this library. A name here may be at most 127 bytes.',
  'query-invalid' => 'That cannot be searched for. Leave out slashes, and keep it shorter.',
  'found' => 'Found.',
  'no-rule' => 'No rule matches that.',
  'rule-missing' => 'The folder its rule names is not there any more. Fix the rule in Settings.',
  'organized' => 'Put away.',
  'placed' => 'That is already where its rule says.',
  'rules-full' => 'You have as many rules as you may keep. Remove one first.',
  'rule-invalid' => 'That rule cannot be used. Choose which files, a library and a folder.',
  'rule-added' => 'The rule was added.',
  'rule-removed' => 'The rule was removed.',
  'smart-upload-set' => 'Saved.',
  'written' => 'Saved.',
  'changed' => 'That file was changed somewhere else since it was opened, so it was not written over.',
  'busy' => 'That is busy right now. Please try again in a moment.',
  'no-rules' => 'You have no rules yet. Add them in Settings, under Organize your files.',
  'no-answer' => 'The server did not answer. Please try again.');
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The page the Engine names, which signs a visitor in, makes an account, confirms an address & recovers an account.
// / Where HRConvert2's English pack already says a thing, it is said here in the same words.
$TextSignInHeading = 'Sign in';
$TextRegisterHeading = 'Create an account';
$TextConfirmHeading = 'Confirm your account';
$TextRecoverHeading = 'Recover your account';
$TextResetHeading = 'Choose a new password';
$TextUsername = 'Username';
$TextPassword = 'Password';
$TextEmail = 'Email address';
$TextCode = 'Code';
$TextNewPassword = 'New password';
$TextCurrentPassword = 'Current password';
$TextConfirmButton = 'Confirm';
$TextSendAgain = 'Send the code again';
$TextSendCode = 'Send a code';
$TextSavePassword = 'Change password';
$TextForgotPassword = 'Forgot your password?';
$TextHaveCode = 'Have a code?';
$TextBackToSignIn = 'Back to sign in';
$TextContinueWithout = 'Continue without signing in';
$TextSigningInUnavailable = 'Signing in is unavailable on this server right now.';
$TextNoEmail = 'This server cannot send email, so this cannot be done here. Contact the administrator.';
// / This server's terms of service & privacy policy, & agreeing to them, from v1.1.0. The documents are the administrator's, & are
// / shown as they are written.
$TextTermsOfService = 'Terms of Service';
$TextPrivacyPolicy = 'Privacy Policy';
$TextDocumentsNavigation = 'About this server';
$TextOpensNewTab = '(opens in a new tab)';
$TextAgreementRegister = 'To create an account, read and agree to:';
$TextAgreementSignIn = 'Before you sign in, read and agree to:';
$TextAgreementCheck = 'I have read and agree to them.';
$TextDocumentNone = 'This server does not offer this document.';
$TextReturnTo = 'Return to {application}';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The settings page.
$TextAccountHeading = 'Your account';
$TextAddressLabel = 'Email address';
$TextChangePasswordHeading = 'Change your password';
$TextChangePasswordNote = 'Changing your password signs you out everywhere, including here. Then you sign in with the new password.';
$TextChangePasswordButton = 'Change password';
$TextChangeAddressHeading = 'Change your email address';
$TextChangeAddressNote = 'We email a code to the new address. Your account keeps its current address until you enter that code.';
$TextNewAddress = 'New email address';
$TextSendAddressCode = 'Send a code';
$TextConfirmAddressButton = 'Confirm';
$TextAppearanceHeading = 'Appearance';
// / From v1.1.3 each choice is kept as it is made, in a signed in user's account & in a visitor's tab, & the button draws the page
// / again with what was chosen, which is otherwise shown on the next page.
$TextAppearanceKept = 'Your choices are saved to your account as you make them, and follow you to every page you sign in to.';
$TextAppearanceTab = 'Your choices apply to this tab only.';
$TextAppearanceSignIn = 'Sign in to keep them in your account.';
$TextShowNow = 'Show it now';
$TextInterface = 'Interface';
$TextLanguage = 'Language';
$TextColor = 'Color';
$TextColorNames = array('blue' => 'Blue', 'green' => 'Green', 'red' => 'Red', 'grey' => 'Gray', 'orange' => 'Orange', 'purple' => 'Purple', 'dark' => 'Dark');
$TextNotSignedIn = 'Sign in to change your account.';
// / A user's own encryption key & their recovery key, from v1.0.3.
$TextKeysHeading = 'Your encryption key';
$TextKeysNote = 'Files you keep in a library encrypted with your own key open only with your password. If you forget your password and reset it, they stay locked unless you have a recovery key.';
$TextRecoveryHeld = 'You have a recovery key. Making a new one replaces it.';
$TextRecoveryNone = 'You have no recovery key.';
$TextMakeRecoveryButton = 'Make a recovery key';
$TextMakeNewRecoveryButton = 'Make a new recovery key';
$TextRecoveryKeyLabel = 'Recovery key';
$TextRecoveryKeyShown = 'Write this recovery key down, or keep it somewhere safe that is not this server. It is shown only this once. Keep it as safe as your password, because with a copy of this server\'s files it opens yours.';
$TextLockedKeys = 'Some of your files are locked, because your password was reset. Enter your recovery key to unlock them.';
$TextUnlockButton = 'Unlock';
// / What an administrator's choice of recovery keys means to a user, from v1.0.4.
$TextRecoveryRequired = 'This server keeps nothing encrypted with your own key until you have a recovery key. Make one below.';
$TextRecoveryForbidden = 'This server makes no recovery keys. If you forget your password and reset it, the files your own key encrypts are lost.';
$TextLockedForGood = 'Some of your files are locked for good, because your password was reset and this server makes no recovery keys. They can only be deleted.';
// / How each library a user may choose for keeps the files in their own space, from v1.0.4.
// / From v1.1.1 the note is in two parts, & the second, about levels, is shown only where a library offers a level.
$TextLevelsHeading = 'How your files are kept';
$TextLevelsNote = 'Choose how each library keeps the files in your own space.';
$TextLevelsMore = 'Choosing a higher level encrypts what the library already holds the next time you open it. Choosing a lower one changes only what you add after.';
$TextLevelNames = array('none' => 'Not encrypted', 'install' => 'Encrypted with the server\'s key', 'user' => 'Encrypted with your own key');
// / From v1.1.3 a level is chosen, & then changed with a button, once the user confirms what the change does to the files there.
// / {library} & {level} are replaced by the page, & {level} is one of the names above.
$TextLevelChange = 'Change level';
$TextLevelAsk = 'Change how {library} keeps your files to “{level}”?';
$TextLevelRaise = 'What {library} holds of yours is encrypted this way the next time you open it in Files.';
$TextLevelLower = 'Only what you add to {library} from now on is kept this way. What is encrypted now stays encrypted.';
// / Compressing what a user adds to a library that offers it, from v1.1.1. {library} is replaced by the page.
$TextCompress = 'Compress what I add to {library}';
$TextCompressNote = 'Your files take less room, and less of your storage, while the library keeps them encrypted. What you add is compressed from then on, and what is there already stays as it is. The server can tell how far each part of a file shrank, though never what it holds.';
// / A user's rules for organizing files, & organizing what they upload, from v1.1.0.
// / {what}, {where}, {extensions} & {library} are replaced by the page.
$TextOrganizeHeading = 'Organize your files';
$TextOrganizeNote = 'Rules put files away for you. The first rule that matches a file decides where it goes. In Files, choose some files and press Organize, or have each file put away as you upload it.';
$TextRulesCaption = 'Your rules, in the order they are tried';
$TextRulesEmpty = 'You have no rules yet.';
$TextRuleKindLabel = 'Which files';
$TextRuleKinds = array('images' => 'Images', 'documents' => 'Documents', 'audio' => 'Audio', 'video' => 'Video', 'archives' => 'Archives', 'extensions' => 'Files with these extensions');
$TextRuleExtensionsLabel = 'Extensions';
$TextRuleExtensionsNote = 'Separate them with commas, as in pdf, epub.';
$TextRuleExtensionsWhat = 'Files ending in {extensions}';
$TextRuleSentence = '{what} go to {where}';
$TextRuleTop = 'the top of {library}';
$TextRuleUnusable = 'Its folder is not there any more, so it is skipped.';
$TextAddRule = 'Add the rule';
$TextRemoveRule = 'Remove';
$TextSmartUpload = 'Organize as I upload';
$TextSmartUploadNote = 'Each file you upload goes where the first rule that matches it says. A file no rule matches stays where you upload it.';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The Admin page, which only an administrator sees, from v1.1.2. What this server runs, its libraries, its accounts & what it warned about.
// / {name}, {level}, {shown} & {count} are replaced by the page. A username, a library's name & a line of the log are shown as written.
$TextAdminHeading = 'Administration';
$TextAdminIntro = 'What this server runs, who has an account on it, and what it has warned about lately.';
$TextAdminUnavailable = 'What this page shows could not be gathered. The log says why.';
$TextAdminServerHeading = 'This server';
$TextAdminVersionNames = array('HRCloud3' => 'HRCloud3', 'Engine' => 'HRProprietary Engine', 'Kernel' => 'Kernel', 'PHP' => 'PHP', 'System' => 'System');
$TextAdminRegistration = 'New accounts';
$TextAdminRegistrationOpen = 'Anybody can make one';
$TextAdminRegistrationClosed = 'Only made at the command line';
$TextAdminVisitors = 'Visitors';
$TextAdminVisitorsSignIn = 'Must sign in';
$TextAdminVisitorsAnonymous = 'Can look around without signing in';
$TextAdminConfirmation = 'Email confirmation';
$TextAdminEmail = 'Email';
$TextAdminEmailOn = 'This server can send email';
$TextAdminEmailOff = 'This server cannot send email';
$TextAdminRecoveryKeys = 'Recovery keys';
$TextAdminRecoveryPolicies = array('offered' => 'Each user may make one', 'required' => 'Each user must make one', 'forbidden' => 'None are made');
$TextAdminAgreement = 'Agreeing to the documents';
$TextAdminOffered = 'Offered';
$TextAdminNotOffered = 'Not offered';
$TextAdminRequired = 'Required';
$TextAdminNotRequired = 'Not required';
$TextAdminAccountsHeading = 'Accounts';
$TextAdminAccountsNote = 'Each change asks for your password again. Your own account, and every administrator\'s, is changed at the command line.';
$TextAdminAccountsCaption = 'Every account on this server';
$TextAdminAccountsShown = 'The first {shown} accounts are shown, of {count}. --account --list lists every one.';
$TextAdminAccountsUnread = 'Some accounts could not be read, so they are not shown. The log says which.';
$TextAdminNoAccounts = 'There are no accounts yet.';
$TextAdminColumnAccount = 'Account';
$TextAdminColumnAddress = 'Email address';
$TextAdminColumnState = 'State';
$TextAdminColumnLastSignIn = 'Last signed in';
$TextAdminColumnKeys = 'Encryption keys';
$TextAdminStates = array('active' => 'Active', 'unconfirmed' => 'Not confirmed', 'disabled' => 'Disabled');
$TextAdminYou = '(you)';
$TextAdminRoleAdmin = 'Administrator';
$TextAdminNever = 'Never';
$TextAdminKeysNone = 'None';
$TextAdminKeysLocked = '{count} locked';
$TextAdminKeysRecovery = 'Recovery key';
$TextAdminKeysUnread = 'Cannot be read';
$TextAdminAtCommandLine = 'At the command line';
$TextAdminChanges = array('confirm' => 'Confirm', 'disable' => 'Disable', 'enable' => 'Enable', 'signout' => 'Sign out everywhere');
$TextAdminAsk = array('confirm' => 'Confirm the address of {name}?', 'disable' => 'Disable {name}?', 'enable' => 'Enable {name}?', 'signout' => 'Sign {name} out everywhere?');
$TextAdminAskNotes = array('confirm' => '{name} can sign in once their address is confirmed. Confirm it only if you know the address is theirs.',
  'disable' => '{name} is signed out everywhere at once, and cannot sign in until the account is enabled again. Their files are kept.',
  'enable' => '{name} can sign in again with their password. Nothing they were signed in to before comes back.',
  'signout' => 'Every sign in {name} has ends, on every device. They can sign in again with their password.');
$TextAdminPassword = 'Your password';
$TextAdminPasswordWrong = 'That password is not right.';
$TextAdminLibrariesHeading = 'Libraries';
$TextAdminNoLibraries = 'This server keeps no libraries.';
$TextAdminLibrariesUnusable = 'No library can be used, so Files cannot open any. The log says why.';
$TextAdminLibrariesCaption = 'Every library on this server';
$TextAdminColumnLibrary = 'Library';
$TextAdminColumnKind = 'Who sees it';
$TextAdminColumnWriters = 'Who adds to it';
$TextAdminColumnLevel = 'Encryption';
$TextAdminColumnCompression = 'Compression';
$TextAdminColumnPlace = 'Kept in';
$TextAdminKinds = array('personal' => 'Each user sees their own', 'shared' => 'Everybody');
$TextAdminWriters = array('owner' => 'Its owner', 'admins' => 'Administrators', 'everyone' => 'Everybody', 'none' => 'Nobody');
$TextAdminLevelNames = array('none' => 'Not encrypted', 'install' => 'The server\'s key', 'user' => 'Each user\'s own key');
$TextAdminUpTo = 'Users may raise it to: {level}';
$TextAdminCompressions = array('off' => 'Off', 'on' => 'On', 'offered' => 'Each user chooses');
$TextAdminPlaces = array('placed' => 'The data location', 'own' => 'A folder of its own');
$TextAdminLibraryProblem = 'A setting of this library cannot be used. The log says why.';
$TextAdminRefused = 'These libraries could not be used. The log says why:';
$TextAdminTrashDays = 'Days the trash keeps what is deleted';
$TextAdminTrashForever = 'Until it is emptied';
$TextAdminQuota = 'Each user may keep';
$TextAdminNoLimit = 'No limit';
$TextAdminDiskFree = 'Free on the data location\'s disk';
$TextAdminDiskTotal = 'Size of the data location\'s disk';
$TextAdminUnknown = 'Unknown';
$TextAdminWarningsHeading = 'Recent warnings';
$TextAdminWarningsNote = 'The newest warnings and errors this server logged today and yesterday, newest first, each at the time on the server\'s own clock. Documentation/ERROR_DESCRIPTIONS.txt says what each means and what to do.';
$TextAdminNoWarnings = 'Nothing was logged as a warning or an error today or yesterday.';
$TextAdminWarningsUnread = 'Some logfiles could not be read, so what they hold is not shown.';
$TextAdminTiers = array('warning' => 'Warning', 'error' => 'Error');
$TextAdminCommandsHeading = 'At the command line';
$TextAdminCommandsNote = 'Adding or removing an account, making one an administrator\'s or an ordinary user\'s, and giving one a new password are done as root, in the folder HRCloud3 is installed in.';
$TextAdminCommands = array('add' => 'Add a confirmed account, and show its password once.', 'admin' => 'Make an account an administrator\'s.', 'user' => 'Make an account an ordinary user\'s.',
  'password' => 'Show a new password once, and end every sign in the account has.', 'remove' => 'Remove an account and every file its user keeps. It asks first.', 'list' => 'List every account.');
$TextAdminRefresh = 'Draw this page again';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / What a page says when the server answers, by the outcome the Engine names.
// / password-short is followed by the fewest characters a password may have, which the page adds.
$TextOutcomes = array(
  'credentials-wrong' => 'The username or password is incorrect.',
  'too-many' => 'Too many attempts. Please wait a few minutes and try again.',
  'unconfirmed' => 'Confirm your account with the code we emailed you first.',
  'disabled' => 'This account cannot sign in. Contact the administrator.',
  'unavailable' => 'That could not be done right now. Please try again later.',
  'registration-closed' => 'New accounts cannot be created here. Contact the administrator.',
  'username-invalid' => 'A username is 3 to 64 letters, digits, dots, dashes or underscores, and starts with a letter or a digit.',
  'username-taken' => 'That username is taken. Choose another.',
  'email-invalid' => 'That email address cannot be used.',
  'password-short' => 'Passwords must have at least this many characters:',
  'registered-confirm' => 'Your account was created. We emailed you a code to confirm it.',
  'registered-unsent' => 'Your account was created, but this server could not email your code. Contact the administrator.',
  'registered-ready' => 'Your account was created. You can sign in now.',
  'code-wrong' => 'That code is not right.',
  'code-expired' => 'That code can no longer be used. Ask for a new one.',
  'confirmed' => 'Your account is confirmed. You can sign in now.',
  'resent' => 'If that account is waiting to be confirmed, a new code is on its way.',
  'recovery-sent' => 'If that account exists, a code is on its way to its email address.',
  'reset-done' => 'Your password was changed. You can sign in now.',
  'signed-out' => 'You have been signed out.',
  'ended' => 'You were signed out, because your sign in was used somewhere else.',
  'no-answer' => 'The server did not answer. Please try again.',
  'password-changed' => 'Your password was changed, and you were signed out everywhere. Sign in with the new password.',
  'address-code-sent' => 'We emailed a code to the new address. Enter it below.',
  'address-unsent' => 'This server could not email a code to that address.',
  'address-changed' => 'Your email address was changed. We let the old address know.',
  'recovery-made' => 'Your recovery key is below.',
  'recovery-unlocked' => 'Your files were unlocked.',
  'recovery-wrong' => 'That recovery key does not unlock any of your files. Check it and try again.',
  'recovery-forbidden' => 'This server makes no recovery keys.',
  'level-set' => 'Saved.',
  'level-set-recovery' => 'Saved. Make a recovery key below before you add files to it, because this server requires one.',
  'level-refused' => 'That level cannot be chosen for this library.',
  'compression-set' => 'Saved.',
  'compression-refused' => 'This library does not offer that.',
  'appearance-saved' => 'Saved.',
  'appearance-saved-next' => 'Saved. You will see it on the next page you open.',
  'appearance-tab' => 'Changed for this tab.',
  'appearance-tab-next' => 'This tab shows it on the next page you open.',
  'appearance-invalid' => 'That cannot be chosen here.',
  'agreement-needed' => 'Read the documents below, and tick that you agree to them, to go on.',
  'agreement-changed' => 'A document changed while you were reading it. Read it again, and tick that you agree to go on.',
  'admin-only' => 'Only an administrator can do that.',
  'account-confirmed' => 'The account is confirmed. It can sign in now.',
  'account-disabled' => 'The account is disabled, and was signed out everywhere.',
  'account-enabled' => 'The account is enabled. It can sign in again.',
  'account-signed-out' => 'The account was signed out everywhere.',
  'account-unchanged' => 'The account was already like that, so nothing changed.',
  'account-unknown' => 'There is no such account any more. Draw this page again to see the accounts as they are now.',
  'account-self' => 'Your own account is changed on the Settings page, or at the command line.',
  'account-admin' => 'An administrator\'s account is changed only at the command line.');
// / -----------------------------------------------------------------------------------
