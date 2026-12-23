// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRCloud3, Copyright on 11/26/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / FILE INFORMATION ...
// / v1.1.6.
// / The Default interface's script library. footer.php starts it on every page, with the values the page supplies.
// / A button naming a page in data-hrc3-go posts to it, carrying the session, the interface, the language & the color in use, so a
// / user's choices follow them from page to page. Where accounts are on, HRC3-SignIn.js adds the key to every post.
// / A form naming one of the Engine's account actions in data-hrc3-action is sent with the page's key, & says in its status what the
// / Engine answered, in the language the page handed in. A password change & a key that signs nobody in end the sign in.
// / A recovery key the Engine hands back is shown once, in the box the settings page drew for it, from v1.0.3, & is never kept anywhere
// / else. Unlocking keys with one takes away the form & the notice that asked for it.
// / From v1.0.4, where the settings page drew a card for how each library keeps a user's files, the libraries are asked once the page
// / has begun, & each that offers more than one level is drawn as a choice, in the words the card carries. Choosing sends the Storage
// / Core's level action, & says what it answered. A choice that was not saved goes back to the level the library is at. Making a
// / recovery key takes away the notice that asked for one.
// / From v1.1.0 it fills a sentence's places, chooses a sentence for a number & writes a number of bytes for every page's script, & goes to
// / a page with a fragment after #, which the Files page reads as the library & the folder to open. Where the settings page drew a card
// / for organizing files, the account's rules are asked for once the page has begun, & drawn, each with a button that removes it, with a
// / form that adds one & a switch that organizes what the user uploads.
// / From v1.1.1 the card for how each library keeps a user's files draws a switch for each library that offers to compress what they add,
// / which sends the Storage Core's compress action, & says what it answered. A choice that was not saved goes back to what it was. What
// / choosing a level does is said only where a library offers one.
// / From v1.1.3 every setting that asks for no password & builds nothing out of several fields is kept as it changes, as keepOnChange()
// / says, & says so in its own status: the interface, the language & the color, each switch for compressing, & the switch that organizes
// / uploads. A signed in user's interface, language & color are kept in their account, & a visitor's in the tab. A color is shown at
// / once, & an interface or a language on the next page, with a button that draws it now, because a page that changed under a choice
// / would take the keyboard's place away. A library's level is chosen, & then changed with its button, once the user confirms what the
// / change does, because what it does to the files there lasts. Where the browser does not say which button closed the dialog, it was
// / cancelled.
// / From v1.1.4 a button that names an app in data-hrc3-app as well carries it as App, so a tile of the App Launcher opens the app page
// / with its app, & an account action a form names is sent as HRC3-SignIn.js's changeKeys() sends one, once a trade of the key under way
// / is done, so unlocking with a recovery key unlocks what the page shows.
// / From v1.1.6 a button that names a fragment in data-hrc3-fragment goes to its page with it after #, so the app page's bar opens the
// / Files page at the folder the app's file is in.
// / Every string the user reads is handed in by the page, because this file is static & cannot read a language pack.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

var HRC3 = {
  endpoint: 'cloudCore.php',
  tokens: { Token1: '', Token2: '' },
  choices: { interface: '', language: '', color: '' },
  messages: {},
  pendingAddress: '',
  levelsAsked: false,
  levelAsked: null,
  organizeText: null,
  librariesReply: null,
  librariesWaiting: null,

  // / Fill a sentence's places, each written {place}, with the values given.
  fill: function (sentence, values) {
    return String(sentence || '').replace(/\{([a-z]+)\}/g, function (whole, place) {
      return Object.prototype.hasOwnProperty.call(values || {}, place) ? String(values[place]) : whole;
    });
  },

  // / Choose the sentence a number needs, from those a language pack gives for each plural category, in the page's language, & fill it.
  plural: function (sentences, count, values) {
    var category = 'other';
    try { category = new Intl.PluralRules(document.documentElement.getAttribute('lang') || undefined).select(count); } catch (thrown) { category = (count === 1) ? 'one' : 'other'; }
    if (typeof sentences === 'string') return this.fill(sentences, values);
    return this.fill((sentences && (sentences[category] || sentences.other)) || '', values);
  },

  // / Write a number of bytes as a person reads them, in the units the language pack names.
  size: function (bytes, units) {
    var names = (Array.isArray(units) && units.length) ? units : ['B', 'KB', 'MB', 'GB', 'TB'];
    var value = Number(bytes) || 0;
    var unit = 0;
    var language = document.documentElement.getAttribute('lang') || undefined;
    while (value >= 1024 && unit < names.length - 1) { value = value / 1024; unit++; }
    try { return value.toLocaleString(language, { maximumFractionDigits: unit === 0 ? 0 : 1 }) + ' ' + names[unit]; }
    catch (thrown) { return (unit === 0 ? String(value) : value.toFixed(1)) + ' ' + names[unit]; }
  },

  // / Post to a page, carrying the session & the choices in use, & any fields given. A fragment is written after # in the address the
  // / page is drawn at, which the Files page reads as the library & the folder to open.
  go: function (page, fields, fragment) {
    var form = document.createElement('form');
    var all = [['Token1', this.tokens.Token1 || ''], ['Token2', this.tokens.Token2 || ''], ['page', page],
      ['interface', this.choices.interface || ''], ['language', this.choices.language || ''], ['color', this.choices.color || '']].concat(fields || []);
    form.method = 'post';
    form.action = this.endpoint + (fragment ? '#' + fragment : '');
    form.style.display = 'none';
    all.forEach(function (field) {
      var input = document.createElement('input');
      input.type = 'hidden';
      input.name = field[0];
      input.value = field[1];
      form.appendChild(input);
    });
    document.body.appendChild(form);
    form.submit();
  },

  // / Say in a form's status what the Engine answered. An answer the page names no words for says the server did not answer.
  say: function (form, outcome) {
    var status = form.querySelector('[data-hrc3-status]');
    if (!status) return;
    status.textContent = (outcome === '') ? '' : (this.messages[outcome] || this.messages['no-answer'] || '');
    status.hidden = (status.textContent === '');
  },

  // / Keep a control's value as it changes, from v1.1.3. One save is in flight for a control at a time, & the latest value wins: a value
  // / chosen while one is in flight is sent once that one is answered, unless the server keeps it already. A value the server did not keep
  // / puts the control back to the last value it did keep, & says why. The control is never disabled while it saves, because a control
  // / that is disabled loses the keyboard's focus, & the user may go on choosing.
  // / options.read() reads the value & options.write(value) sets it. options.send(value, onReply) sends a value & hands onReply the
  // / outcome & the value the server kept, or nothing where it kept the value sent. options.kept names the outcomes that mean it was kept,
  // / & options.say(outcome) says one, or nothing for ''. options.onChange(value) runs as the user chooses, options.onKept(value) once the
  // / latest value is kept, & options.onLost(value) once the control is put back to one. Each is optional but read, write, send & say.
  // / What it knows is kept on the control as hrc3Keeping, so what draws the control again can tell whether a save is in flight.
  keepOnChange: function (control, options) {
    var state = { kept: options.read(), wanted: options.read(), sending: false };
    var send, settle;
    control.hrc3Keeping = state;
    send = function (value) {
      state.sending = true;
      options.say('');
      options.send(value, function (outcome, keptValue) { settle(value, outcome, keptValue); });
    };
    settle = function (sentValue, outcome, keptValue) {
      var wasKept = (options.kept.indexOf(outcome) >= 0);
      state.sending = false;
      if (outcome === 'signed-out' && typeof HRC3SignIn !== 'undefined') { HRC3SignIn.end('signed-out'); return; }
      if (wasKept) state.kept = (typeof keptValue === 'undefined') ? sentValue : keptValue;
      // / The user chose again while this value was in flight. The latest is sent, unless it is what the server keeps now.
      if (state.wanted !== sentValue) {
        if (state.wanted !== state.kept) send(state.wanted);
        return;
      }
      if (state.kept !== state.wanted) {
        options.write(state.kept);
        state.wanted = state.kept;
        if (options.onLost) options.onLost(state.kept);
      }
      if (wasKept && options.onKept) options.onKept(state.kept);
      options.say(outcome);
    };
    control.addEventListener('change', function () {
      state.wanted = options.read();
      if (options.onChange) options.onChange(state.wanted);
      if (!state.sending) send(state.wanted);
    });
  },

  // / Send one of the Engine's account actions with the page's key, & act on what it answers.
  act: function (form) {
    var self = this;
    var action = form.getAttribute('data-hrc3-action');
    var button = form.querySelector('button[type="submit"]');
    var fields, key, typedAddress;
    key = (typeof HRC3SignIn !== 'undefined' && typeof HRC3SignIn.presentable === 'function') ? HRC3SignIn.presentable() : '';
    if (!key) { this.say(form, 'signed-out'); return; }
    fields = [['SignInAction', action], ['SignInKey', key]];
    form.querySelectorAll('input[name^="SignIn"], select[name^="SignIn"]').forEach(function (input) { fields.push([input.name, input.value]); });
    typedAddress = form.querySelector('input[name="SignInEmail"]');
    if (typedAddress) this.pendingAddress = typedAddress.value;
    if (button) button.disabled = true;
    this.say(form, '');
    // / From v1.1.4 it is sent once a trade of the key under way is done, & no trade is begun until it is answered, as changeKeys() says.
    HRC3SignIn.changeKeys(fields, function (reply) {
      var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
      var confirmForm = document.getElementById('hrc3AddressConfirm');
      var addressForm = document.querySelector("form[data-hrc3-action='address']");
      var shownAddress = document.getElementById('hrc3CurrentAddress');
      var recoveryBox = document.getElementById('hrc3RecoveryBox');
      var recoveryKey = document.getElementById('hrc3RecoveryKey');
      var recoveryState = document.getElementById('hrc3RecoveryState');
      var unlockForm = document.getElementById('hrc3UnlockForm');
      var lockedNotice = document.getElementById('hrc3LockedKeys');
      if (button) button.disabled = false;
      form.querySelectorAll('input[type="password"], input[name="SignInRecoveryKey"]').forEach(function (input) { input.value = ''; });
      if (outcome === 'signed-out') { HRC3SignIn.end('signed-out'); return; }
      self.say(form, outcome);
      if (outcome === 'password-changed') HRC3SignIn.end('password-changed');
      else if (outcome === 'address-code-sent' && confirmForm) confirmForm.hidden = false;
      else if (outcome === 'recovery-made' && recoveryBox && recoveryKey) {
        // / The key is written as text, & shown this once. The page that leaves takes it with it.
        recoveryKey.textContent = String(reply.RecoveryKey || '');
        recoveryBox.hidden = (recoveryKey.textContent === '');
        // / A recovery key the server required is held now, so nothing says it is wanted any more.
        if (document.getElementById('hrc3RecoveryRequired')) document.getElementById('hrc3RecoveryRequired').hidden = true;
        if (document.getElementById('hrc3LevelsCard')) document.getElementById('hrc3LevelsCard').setAttribute('data-hrc3-needs-recovery', '0');
        if (recoveryState) recoveryState.textContent = recoveryBox.getAttribute('data-hrc3-held') || recoveryState.textContent;
        // / The button says what pressing it again does, as the page says once it is drawn again.
        if (button && button.getAttribute('data-hrc3-again')) button.textContent = button.getAttribute('data-hrc3-again');
      }
      else if (outcome === 'recovery-unlocked') {
        if (lockedNotice) lockedNotice.hidden = true;
        if (unlockForm && unlockForm !== form) unlockForm.hidden = true;
        if (unlockForm === form) { form.querySelectorAll('label, button').forEach(function (part) { part.hidden = true; }); }
      }
      else if (outcome === 'address-changed') {
        // / The change is done, so the code form goes away & the address form is emptied, & says so in its own status.
        if (shownAddress && self.pendingAddress) shownAddress.textContent = self.pendingAddress;
        form.reset();
        self.say(form, '');
        if (confirmForm) confirmForm.hidden = true;
        if (addressForm && addressForm !== form) { addressForm.reset(); self.say(addressForm, outcome); }
      }
    });
  },

  // / Send one of the Storage Core's actions, & hand what it answered under Storage to onReply, or null where it answered nothing.
  // / HRC3-SignIn.js adds the page's key, because the request goes to the page's own endpoint.
  storage: function (fields, onReply) {
    var request = new XMLHttpRequest();
    var form = new FormData();
    var answered = false;
    var answer = function (reply) { if (!answered) { answered = true; onReply(reply); } };
    form.append('Token1', this.tokens.Token1 || '');
    form.append('Token2', this.tokens.Token2 || '');
    fields.forEach(function (field) { form.append(field[0], field[1]); });
    request.open('POST', this.endpoint, true);
    request.timeout = 60000;
    request.onload = function () {
      var lines = String(request.status === 200 ? request.responseText : '').split(/\r?\n/);
      var index, parsed;
      for (index = lines.length - 1; index >= 0; index--) {
        try { parsed = JSON.parse(lines[index].trim()); }
        catch (thrown) { parsed = null; }
        if (parsed && typeof parsed === 'object' && parsed.Storage && typeof parsed.Storage === 'object') { answer(parsed.Storage); return; }
      }
      answer(null);
    };
    request.onerror = function () { answer(null); };
    request.ontimeout = function () { answer(null); };
    request.onabort = function () { answer(null); };
    request.send(form);
  },

  // / Ask the Storage Core which libraries this user may open, once for the page, & hand every caller what it answered, or null.
  libraries: function (onReply) {
    var self = this;
    if (this.librariesReply) { onReply(this.librariesReply); return; }
    if (this.librariesWaiting) { this.librariesWaiting.push(onReply); return; }
    this.librariesWaiting = [onReply];
    this.storage([['StorageAction', 'libraries']], function (reply) {
      var waiting = self.librariesWaiting || [];
      self.librariesWaiting = null;
      if (reply && reply.Outcome === 'libraries' && Array.isArray(reply.Libraries)) self.librariesReply = reply;
      waiting.forEach(function (waiter) { waiter(reply); });
    });
  },

  // / Draw a choice for each library that offers its user more than one level, & from v1.1.1 a switch for each that offers to compress
  // / what they add, in the card the settings page drew. The card is shown only where there is one, so a server that offers none shows
  // / nothing, & what choosing a level does is said only where a level is offered.
  drawLevels: function () {
    var self = this;
    var card = document.getElementById('hrc3LevelsCard');
    var holder = document.getElementById('hrc3Levels');
    var more = document.getElementById('hrc3LevelsMore');
    if (!card || !holder || this.levelsAsked) return;
    this.levelsAsked = true;
    this.libraries(function (reply) {
      var offered = 0;
      var levelsOffered = 0;
      if (!reply || reply.Outcome !== 'libraries' || !Array.isArray(reply.Libraries)) return;
      reply.Libraries.forEach(function (library, number) {
        if (!library) return;
        if (Array.isArray(library.Levels) && library.Levels.length >= 2) {
          holder.appendChild(self.drawLevel(card, library, number));
          levelsOffered++;
        }
        if (String(library.Compression || '') === 'offered') {
          holder.appendChild(self.drawCompression(card, library, number));
          offered++;
        }
      });
      if (more) more.hidden = (levelsOffered === 0);
      card.hidden = (offered + levelsOffered === 0);
    });
  },

  // / Make a status that says what a setting's save answered, which a screen reader reads out as it changes.
  makeStatus: function () {
    var status = document.createElement('p');
    status.className = 'hrc3-status';
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');
    status.setAttribute('data-hrc3-status', '');
    status.hidden = true;
    return status;
  },

  // / Draw one library's switch for compressing what its user adds, from v1.1.1, with the note that says what it does & a status that
  // / says what choosing answered. It is on where the user chose it. From v1.1.3 it is kept as it changes, as keepOnChange() says, &
  // / the Storage Core's compress action says which it keeps.
  drawCompression: function (card, library, number) {
    var self = this;
    var row = document.createElement('div');
    var label = document.createElement('label');
    var input = document.createElement('input');
    var words = document.createElement('span');
    var note = document.createElement('p');
    var libraryName = String(library.Name || '');
    row.className = 'hrc3-switch-row hrc3-compress-row';
    label.className = 'hrc3-switch';
    input.type = 'checkbox';
    input.id = 'hrc3Compress' + number;
    input.checked = (library.CompressChosen === true);
    input.setAttribute('aria-describedby', 'hrc3CompressNote' + number);
    words.textContent = this.fill(card.getAttribute('data-hrc3-compress') || '', { library: libraryName });
    label.appendChild(input);
    label.appendChild(words);
    note.className = 'hrc3-note';
    note.id = 'hrc3CompressNote' + number;
    note.textContent = card.getAttribute('data-hrc3-compress-note') || '';
    row.appendChild(label);
    row.appendChild(note);
    row.appendChild(this.makeStatus());
    this.keepOnChange(input, {
      read: function () { return input.checked; },
      write: function (value) { input.checked = (value === true); },
      send: function (value, onReply) {
        self.storage([['StorageAction', 'compress'], ['StorageLibrary', libraryName], ['StorageCompress', value ? 'on' : 'off']], function (reply) {
          var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
          if (outcome === 'compression-set') onReply(outcome, String(reply.Chosen || '') === 'on');
          else onReply(outcome);
        });
      },
      kept: ['compression-set'],
      say: function (outcome) { self.say(row, outcome); }
    });
    return row;
  },

  // / Draw one library's choice, as a group of radio buttons named for the library, a button that changes its level & a status that says
  // / what changing answered. From v1.1.3 choosing a level only chooses it, & the button changes the library's level once the user has
  // / confirmed what the change does, as askLevel() asks, because what it does to the files there lasts. The button is named for the
  // / library, & pressing it does nothing until another level is chosen, as markLevelButton() says.
  drawLevel: function (card, library, number) {
    var self = this;
    var choice = document.createElement('div');
    var group = document.createElement('fieldset');
    var legend = document.createElement('legend');
    var button = document.createElement('button');
    var libraryName = String(library.Name || '');
    choice.className = 'hrc3-form';
    group.className = 'hrc3-levels';
    legend.id = 'hrc3LevelName' + number;
    legend.textContent = libraryName;
    group.appendChild(legend);
    choice.setAttribute('data-hrc3-level', String(library.Level || ''));
    library.Levels.forEach(function (level) {
      var label = document.createElement('label');
      var input = document.createElement('input');
      input.type = 'radio';
      input.name = 'hrc3Level' + number;
      input.value = String(level);
      input.checked = (String(level) === String(library.Level));
      input.addEventListener('change', function () { self.say(choice, ''); self.markLevelButton(choice); });
      label.appendChild(input);
      label.appendChild(document.createTextNode(' ' + (card.getAttribute('data-hrc3-level-' + level) || level)));
      group.appendChild(label);
    });
    button.type = 'button';
    button.className = 'hrc3-button';
    button.textContent = card.getAttribute('data-hrc3-change') || '';
    button.setAttribute('aria-describedby', legend.id);
    button.addEventListener('click', function () {
      var chosen = choice.querySelector('input[type="radio"]:checked');
      if (button.getAttribute('aria-disabled') === 'true' || !chosen) return;
      self.askLevel(card, choice, libraryName, String(chosen.value));
    });
    choice.appendChild(group);
    choice.appendChild(button);
    choice.appendChild(this.makeStatus());
    this.markLevelButton(choice);
    return choice;
  },

  // / Say whether a library's button would change its level, which it would where a level other than the library's is chosen & no change
  // / is in flight. One that would not is marked aria-disabled, & is not disabled, so the keyboard's focus stays on it once a change it
  // / sent is answered.
  markLevelButton: function (choice) {
    var button = choice.querySelector('button');
    var chosen = choice.querySelector('input[type="radio"]:checked');
    var ready = (!!chosen && chosen.value !== choice.getAttribute('data-hrc3-level') && choice.getAttribute('data-hrc3-sending') !== '1');
    if (button) button.setAttribute('aria-disabled', ready ? 'false' : 'true');
  },

  // / Ask the user to confirm a change of a library's level, in the settings page's dialog, saying what the change does: a higher level
  // / encrypts what the library holds of theirs the next time they open it in Files, & a lower one keeps only what they add from then on
  // / at the lower level. What is said is the card's, & the levels are ranked none, install, user.
  askLevel: function (card, choice, library, level) {
    var dialog = document.getElementById('hrc3LevelDialog');
    var ranks = ['none', 'install', 'user'];
    var raising = (ranks.indexOf(level) > ranks.indexOf(String(choice.getAttribute('data-hrc3-level') || '')));
    var values = { library: library, level: card.getAttribute('data-hrc3-level-' + level) || level };
    if (!dialog) return;
    document.getElementById('hrc3LevelDialogMessage').textContent = this.fill(card.getAttribute('data-hrc3-change-ask') || '', values);
    document.getElementById('hrc3LevelDialogNote').textContent = this.fill(card.getAttribute(raising ? 'data-hrc3-change-raise' : 'data-hrc3-change-lower') || '', values);
    this.levelAsked = { choice: choice, library: library, level: level };
    dialog.returnValue = '';
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', '');
  },

  // / The level dialog closed. A change the user confirmed is sent, & anything else leaves the level chosen as they left it.
  answerLevel: function () {
    var dialog = document.getElementById('hrc3LevelDialog');
    var asked = this.levelAsked;
    this.levelAsked = null;
    if (!dialog || !asked || dialog.returnValue !== 'confirm') return;
    this.chooseLevel(asked.choice, asked.library, asked.level);
  },

  // / Send the level chosen for a library, & say what was answered. One that was not saved puts the choice back as the library is.
  // / Its levels cannot be chosen while it is in flight, & its button does nothing.
  chooseLevel: function (choice, library, level) {
    var self = this;
    var card = document.getElementById('hrc3LevelsCard');
    var inputs = choice.querySelectorAll('input[type="radio"]');
    inputs.forEach(function (input) { input.disabled = true; });
    choice.setAttribute('data-hrc3-sending', '1');
    this.markLevelButton(choice);
    this.say(choice, '');
    this.storage([['StorageAction', 'level'], ['StorageLibrary', library], ['StorageLevel', level]], function (reply) {
      var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
      var now = (outcome === 'level-set') ? String(reply.Level || level) : String(choice.getAttribute('data-hrc3-level') || '');
      inputs.forEach(function (input) { input.disabled = false; input.checked = (input.value === now); });
      choice.setAttribute('data-hrc3-level', now);
      choice.removeAttribute('data-hrc3-sending');
      self.markLevelButton(choice);
      if (outcome === 'signed-out' && typeof HRC3SignIn !== 'undefined') { HRC3SignIn.end('signed-out'); return; }
      if (outcome === 'level-set' && now === 'user' && card && card.getAttribute('data-hrc3-needs-recovery') === '1') outcome = 'level-set-recovery';
      self.say(choice, outcome);
    });
  },

  // / Say something in the Organize card's status, in the words of the Storage Core's outcome, or nothing.
  sayOrganize: function (outcome) {
    var status = document.getElementById('hrc3OrganizeStatus');
    var words = (this.organizeText && this.organizeText.outcomes) ? this.organizeText.outcomes : {};
    if (!status) return;
    status.textContent = (outcome === '') ? '' : (words[outcome] || words['no-answer'] || '');
    status.hidden = (status.textContent === '');
  },

  // / Write a rule as a sentence, which says which files it matches & where it puts them.
  ruleSentence: function (rule) {
    var text = this.organizeText || {};
    var what = (rule.Kind === 'extensions') ? this.fill(text.extensionsWhat, { extensions: (rule.Extensions || []).map(function (extension) { return '.' + extension; }).join(', ') })
      : String((text.kinds || {})[rule.Kind] || rule.Kind);
    var where = (String(rule.Folder || '') === '') ? this.fill(text.top, { library: String(rule.Library || '') })
      : [String(rule.Library || '')].concat(String(rule.Folder).split('/')).join(' / ');
    return this.fill(text.sentence, { what: what, where: where });
  },

  // / Draw the rules an answer carries, in the order they are tried, each with a button that removes it, & the switch as it is set.
  drawRules: function (reply) {
    var self = this;
    var list = document.getElementById('hrc3Rules');
    var empty = document.getElementById('hrc3RulesEmpty');
    var smart = document.getElementById('hrc3SmartUpload');
    var rules = (reply && Array.isArray(reply.Rules)) ? reply.Rules : null;
    if (!list || !rules) return;
    list.textContent = '';
    rules.forEach(function (rule, index) {
      var item = document.createElement('li');
      var sentence = document.createElement('span');
      var remove = document.createElement('button');
      sentence.className = 'hrc3-rule-text';
      sentence.textContent = self.ruleSentence(rule);
      item.appendChild(sentence);
      if (rule.Usable !== true) {
        item.className = 'hrc3-rule-unusable';
        sentence.appendChild(document.createElement('br'));
        sentence.appendChild(document.createTextNode((self.organizeText || {}).unusable || ''));
      }
      remove.type = 'button';
      remove.className = 'hrc3-button hrc3-button-quiet hrc3-button-small';
      remove.textContent = (self.organizeText || {}).remove || '';
      remove.addEventListener('click', function () { self.changeRules([['StorageAction', 'rule-remove'], ['StorageRuleIndex', String(index)]]); });
      item.appendChild(remove);
      list.appendChild(item);
    });
    list.hidden = (rules.length === 0);
    if (empty) empty.hidden = (rules.length > 0);
    // / The switch shows what the server keeps, unless the user changed it & it is being kept, as keepOnChange() keeps it.
    if (smart) {
      smart.disabled = false;
      if (!smart.hrc3Keeping) smart.checked = (reply.SmartUpload === true);
      else if (!smart.hrc3Keeping.sending && smart.hrc3Keeping.wanted === smart.hrc3Keeping.kept) {
        smart.checked = (reply.SmartUpload === true);
        smart.hrc3Keeping.kept = smart.hrc3Keeping.wanted = smart.checked;
      }
    }
  },

  // / Send a change to the rules, say what it answered, & draw them as the answer says they are now.
  changeRules: function (fields, onDone) {
    var self = this;
    this.sayOrganize('');
    this.storage(fields, function (reply) {
      var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
      if (outcome === 'signed-out' && typeof HRC3SignIn !== 'undefined') { HRC3SignIn.end('signed-out'); return; }
      self.sayOrganize(outcome);
      self.drawRules(reply);
      if (onDone) onDone(outcome);
    });
  },

  // / Ask for the account's rules & the libraries it may write, & bind the card's form & switch. Extensions are read as the words typed
  // / between commas, spaces & dots, in lowest case, & sent joined by dashes.
  drawOrganize: function () {
    var self = this;
    var form = document.getElementById('hrc3RuleForm');
    var kind = document.getElementById('hrc3RuleKind');
    var extensionsLabel = document.getElementById('hrc3RuleExtensionsLabel');
    var extensions = document.getElementById('hrc3RuleExtensions');
    var library = document.getElementById('hrc3RuleLibrary');
    var folder = document.getElementById('hrc3RuleFolder');
    var smart = document.getElementById('hrc3SmartUpload');
    if (!form || !kind || !library || !smart) return;
    kind.addEventListener('change', function () { extensionsLabel.hidden = (kind.value !== 'extensions'); extensions.required = (kind.value === 'extensions'); });
    form.addEventListener('submit', function (event) {
      var typed = [];
      event.preventDefault();
      String(extensions.value || '').toLowerCase().split(/[\s,;.]+/).forEach(function (word) { if (/^[a-z0-9]{1,16}$/.test(word) && typed.indexOf(word) < 0 && typed.length < 16) typed.push(word); });
      self.changeRules([['StorageAction', 'rule-add'], ['StorageRuleKind', kind.value], ['StorageRuleExtensions', typed.join('-')], ['StorageDestinationLibrary', library.value],
        ['StorageDestinationFolder', String(folder.value || '').split('/').map(function (name) { return name.trim(); }).filter(function (name) { return name !== ''; }).join('/')]], function (outcome) {
        if (outcome === 'rule-added') { folder.value = ''; extensions.value = ''; }
      });
    });
    // / From v1.1.3 the switch is kept as it changes, as keepOnChange() says, & the Storage Core's answer says which it keeps.
    this.keepOnChange(smart, {
      read: function () { return smart.checked; },
      write: function (value) { smart.checked = (value === true); },
      send: function (value, onReply) {
        self.storage([['StorageAction', 'smart-upload'], ['StorageSmartUpload', value ? 'on' : 'off']], function (reply) {
          var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
          if (outcome === 'smart-upload-set' && typeof reply.SmartUpload === 'boolean') onReply(outcome, reply.SmartUpload);
          else onReply(outcome);
        });
      },
      kept: ['smart-upload-set'],
      say: function (outcome) { self.sayOrganize(outcome); }
    });
    this.libraries(function (reply) {
      if (!reply || !Array.isArray(reply.Libraries)) return;
      reply.Libraries.forEach(function (offered) {
        var option;
        if (!offered || !offered.Writable) return;
        option = document.createElement('option');
        option.value = String(offered.Name || '');
        option.textContent = String(offered.Name || '');
        library.appendChild(option);
      });
    });
    this.storage([['StorageAction', 'rules']], function (reply) {
      if (reply && reply.Outcome === 'signed-out' && typeof HRC3SignIn !== 'undefined') { HRC3SignIn.end('signed-out'); return; }
      if (!reply || reply.Outcome !== 'rules') { self.sayOrganize(reply ? String(reply.Outcome || '') : 'no-answer'); return; }
      self.drawRules(reply);
    });
  },

  // / Keep each of the interface, the language & the color the settings page offers as it is chosen, from v1.1.3, as keepOnChange() says.
  // / Where the page is signed in each is kept in the account, with the Engine's appearance action, & otherwise in this tab alone, which
  // / every page it goes to carries. A color is shown as it is chosen, & put back with the choice where it was not kept. An interface &
  // / a language are shown on the next page, & the card's button draws this page again now. Nothing draws the page again by itself.
  drawAppearance: function () {
    var self = this;
    var card = document.getElementById('hrc3AppearanceCard');
    var form = document.getElementById('hrc3AppearanceForm');
    var show = document.getElementById('hrc3AppearanceShow');
    var fields = { interface: 'SignInInterface', language: 'SignInLanguage', color: 'SignInColor' };
    var inAccount;
    if (!card || !form) return;
    inAccount = (card.getAttribute('data-hrc3-keeps') === 'account');
    form.addEventListener('submit', function (event) { event.preventDefault(); });
    form.querySelectorAll('select[data-hrc3-choice]').forEach(function (select) {
      var choice = select.getAttribute('data-hrc3-choice');
      var row = select.closest('.hrc3-choice-row') || form;
      if (!Object.prototype.hasOwnProperty.call(fields, choice)) return;
      self.keepOnChange(select, {
        read: function () { return select.value; },
        write: function (value) { select.value = value; },
        send: function (value, onReply) {
          var key = (typeof HRC3SignIn !== 'undefined' && typeof HRC3SignIn.presentable === 'function') ? HRC3SignIn.presentable() : '';
          if (!inAccount) { onReply('appearance-tab'); return; }
          if (!key) { onReply('signed-out'); return; }
          HRC3SignIn.ask([['SignInAction', 'appearance'], ['SignInKey', key], [fields[choice], value]], function (reply) { onReply(reply ? String(reply.Outcome || '') : 'no-answer'); });
        },
        kept: ['appearance-saved', 'appearance-tab'],
        // / An interface & a language say they show on the next page, & a color says only that it was kept, because it shows already.
        say: function (outcome) { self.say(row, (choice !== 'color' && (outcome === 'appearance-saved' || outcome === 'appearance-tab')) ? outcome + '-next' : outcome); },
        onChange: function (value) { if (choice === 'color') document.documentElement.setAttribute('data-color', value); },
        onKept: function (value) {
          self.choices[choice] = value;
          if (choice !== 'color' && show) show.hidden = false;
        },
        onLost: function (value) { if (choice === 'color') document.documentElement.setAttribute('data-color', value); }
      });
    });
    if (show) show.addEventListener('click', function () { self.go('settings', []); });
  },

  // / Begin. options carries endpoint, tokens, choices & messages. Every button & form the page drew is bound here.
  // / An account form is caught on the document as it is submitted, before anything else hears of it, so it is only ever sent by
  // / act() & never posted as a page. footer.php starts this library before the sign in library, whose own listener comes after.
  start: function (options) {
    var self = this;
    var levelDialog = document.getElementById('hrc3LevelDialog');
    var levelForm = document.getElementById('hrc3LevelDialogForm');
    this.endpoint = options.endpoint || this.endpoint;
    this.tokens = options.tokens || this.tokens;
    this.choices = options.choices || this.choices;
    this.messages = options.messages || {};
    document.querySelectorAll('[data-hrc3-go]').forEach(function (button) {
      button.addEventListener('click', function () {
        self.go(button.getAttribute('data-hrc3-go'), button.hasAttribute('data-hrc3-app') ? [['App', button.getAttribute('data-hrc3-app')]] : [], button.getAttribute('data-hrc3-fragment') || '');
      });
    });
    document.addEventListener('submit', function (event) {
      var form = event.target;
      if (!form || typeof form.getAttribute !== 'function' || !form.getAttribute('data-hrc3-action')) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      self.act(form);
    }, true);
    // / The level dialog's form is checked by the browser & never sent, from v1.1.3. The button that sent it decides how it closes.
    // / Where the browser does not say which button sent it, the dialog closes as cancel, so only Confirm ever changes a level.
    if (levelDialog && levelForm) {
      levelForm.addEventListener('submit', function (event) {
        event.preventDefault();
        levelDialog.close((event.submitter && event.submitter.value) ? event.submitter.value : 'cancel');
      });
      levelDialog.addEventListener('close', function () { self.answerLevel(); });
    }
    this.drawAppearance();
    // / The libraries are asked once the sign in library has begun, because the request carries the page's key.
    if (document.getElementById('hrc3LevelsCard')) setTimeout(function () { self.drawLevels(); }, 0);
    if (document.getElementById('hrc3OrganizeCard')) setTimeout(function () { self.drawOrganize(); }, 0);
  }
};
