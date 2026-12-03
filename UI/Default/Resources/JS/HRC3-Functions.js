// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRCloud3, Copyright on 11/26/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / FILE INFORMATION ...
// / v1.0.4.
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

  // / Post to a page, carrying the session & the choices in use, & any fields given.
  go: function (page, fields) {
    var form = document.createElement('form');
    var all = [['Token1', this.tokens.Token1 || ''], ['Token2', this.tokens.Token2 || ''], ['page', page],
      ['interface', this.choices.interface || ''], ['language', this.choices.language || ''], ['color', this.choices.color || '']].concat(fields || []);
    form.method = 'post';
    form.action = this.endpoint;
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
    HRC3SignIn.ask(fields, function (reply) {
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

  // / Draw a choice for each library that offers its user more than one level, in the card the settings page drew. The card is shown
  // / only where there is one, so a server that offers none shows nothing.
  drawLevels: function () {
    var self = this;
    var card = document.getElementById('hrc3LevelsCard');
    var holder = document.getElementById('hrc3Levels');
    if (!card || !holder || this.levelsAsked) return;
    this.levelsAsked = true;
    this.storage([['StorageAction', 'libraries']], function (reply) {
      var offered = 0;
      if (!reply || reply.Outcome !== 'libraries' || !Array.isArray(reply.Libraries)) return;
      reply.Libraries.forEach(function (library, number) {
        if (!library || !Array.isArray(library.Levels) || library.Levels.length < 2) return;
        holder.appendChild(self.drawLevel(card, library, number));
        offered++;
      });
      card.hidden = (offered === 0);
    });
  },

  // / Draw one library's choice, as a group of radio buttons named for the library, & a status that says what choosing answered.
  drawLevel: function (card, library, number) {
    var self = this;
    var choice = document.createElement('div');
    var group = document.createElement('fieldset');
    var legend = document.createElement('legend');
    var status = document.createElement('p');
    choice.className = 'hrc3-form';
    group.className = 'hrc3-levels';
    legend.textContent = String(library.Name || '');
    group.appendChild(legend);
    status.className = 'hrc3-status';
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');
    status.setAttribute('data-hrc3-status', '');
    status.hidden = true;
    choice.setAttribute('data-hrc3-level', String(library.Level || ''));
    library.Levels.forEach(function (level) {
      var label = document.createElement('label');
      var input = document.createElement('input');
      input.type = 'radio';
      input.name = 'hrc3Level' + number;
      input.value = String(level);
      input.checked = (String(level) === String(library.Level));
      input.addEventListener('change', function () { if (input.checked) self.chooseLevel(choice, String(library.Name || ''), input.value); });
      label.appendChild(input);
      label.appendChild(document.createTextNode(' ' + (card.getAttribute('data-hrc3-level-' + level) || level)));
      group.appendChild(label);
    });
    choice.appendChild(group);
    choice.appendChild(status);
    return choice;
  },

  // / Send the level chosen for a library, & say what was answered. One that was not saved puts the choice back as the library is.
  chooseLevel: function (choice, library, level) {
    var self = this;
    var card = document.getElementById('hrc3LevelsCard');
    var inputs = choice.querySelectorAll('input[type="radio"]');
    inputs.forEach(function (input) { input.disabled = true; });
    this.say(choice, '');
    this.storage([['StorageAction', 'level'], ['StorageLibrary', library], ['StorageLevel', level]], function (reply) {
      var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
      var now = (outcome === 'level-set') ? String(reply.Level || level) : String(choice.getAttribute('data-hrc3-level') || '');
      inputs.forEach(function (input) { input.disabled = false; input.checked = (input.value === now); });
      choice.setAttribute('data-hrc3-level', now);
      if (outcome === 'signed-out' && typeof HRC3SignIn !== 'undefined') { HRC3SignIn.end('signed-out'); return; }
      if (outcome === 'level-set' && now === 'user' && card && card.getAttribute('data-hrc3-needs-recovery') === '1') outcome = 'level-set-recovery';
      self.say(choice, outcome);
    });
  },

  // / Begin. options carries endpoint, tokens, choices & messages. Every button & form the page drew is bound here.
  // / An account form is caught on the document as it is submitted, before anything else hears of it, so it is only ever sent by
  // / act() & never posted as a page. footer.php starts this library before the sign in library, whose own listener comes after.
  start: function (options) {
    var self = this;
    this.endpoint = options.endpoint || this.endpoint;
    this.tokens = options.tokens || this.tokens;
    this.choices = options.choices || this.choices;
    this.messages = options.messages || {};
    document.querySelectorAll('[data-hrc3-go]').forEach(function (button) {
      button.addEventListener('click', function () { self.go(button.getAttribute('data-hrc3-go'), []); });
    });
    document.addEventListener('submit', function (event) {
      var form = event.target;
      if (!form || typeof form.getAttribute !== 'function' || !form.getAttribute('data-hrc3-action')) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      self.act(form);
    }, true);
    // / The libraries are asked once the sign in library has begun, because the request carries the page's key.
    if (document.getElementById('hrc3LevelsCard')) setTimeout(function () { self.drawLevels(); }, 0);
  }
};
