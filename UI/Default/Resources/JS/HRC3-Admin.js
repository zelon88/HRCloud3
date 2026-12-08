// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRCloud3, Copyright on 12/06/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / FILE INFORMATION ...
// / v1.1.2.
// / The Admin page's behavior, from v1.1.2. adminGui.php draws everything the page shows, & hands this the words it asks & answers in.
// / A button naming a change in data-hrc3-change asks for the administrator's password in the page's dialog, naming the account & what
// / the change does, & sends the Engine's account action with the page's key, the password & the account's username. The server's half
// / is changeAccountByPage() in Resources/Engine/Cores/authenticationCore.php, which acts only for an administrator whose password it is.
// / A wrong password, or too many, is said in the dialog, which stays open. Anything else closes it & is said in the accounts card, in
// / the words footer.php hands HRC3-Functions.js, & an account the Engine answers with is shown as it is now, with only the changes its
// / state offers. A page whose sign in ended is signed out as every page is.
// / The password is read from its field once, sent, & taken from the field at once, & this file never keeps it or a key.
// / Each size & moment adminGui.php wrote in plain figures is written again as the page's language writes them.
// / Every string the user reads is handed in by the page, because this file is static & cannot read a language pack. A username is
// / put on the page as text & never as markup.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

var HRC3Admin = {
  text: {},
  pending: null,
  sending: false,
  changes: ['confirm', 'disable', 'enable', 'signout'],

  // / Find an element of the page by its id.
  element: function (id) {
    return document.getElementById(id);
  },

  // / Fill each {name} in a sentence with its value, as HRC3-Functions.js does, & by hand where it is not loaded.
  fill: function (sentence, values) {
    if (typeof HRC3 !== 'undefined' && typeof HRC3.fill === 'function') return HRC3.fill(sentence, values);
    return String(sentence || '').replace(/\{([a-z]+)\}/g, function (whole, name) { return Object.prototype.hasOwnProperty.call(values, name) ? String(values[name]) : whole; });
  },

  // / The words the Engine's outcome is said in, as footer.php hands them to HRC3-Functions.js. An outcome the page names no words for
  // / says the server did not answer.
  words: function (outcome) {
    var messages = (typeof HRC3 !== 'undefined' && HRC3.messages) ? HRC3.messages : {};
    return messages[outcome] || messages['no-answer'] || '';
  },

  // / Say something in a status the page drew, or nothing, which hides it.
  sayIn: function (id, words) {
    var status = this.element(id);
    if (!status) return;
    status.textContent = words || '';
    status.hidden = (status.textContent === '');
  },

  // / Show an account's row as it is now: its state in words, & only the changes that state offers, as adminGui.php draws one.
  drawRow: function (row, state) {
    var offered = (this.text.changesFor && Array.isArray(this.text.changesFor[state])) ? this.text.changesFor[state] : [];
    var cell = row.querySelector('[data-hrc3-state-words]');
    row.setAttribute('data-hrc3-state', state);
    if (cell) cell.textContent = (this.text.states && this.text.states[state]) || '';
    row.querySelectorAll('button[data-hrc3-change]').forEach(function (button) { button.hidden = (offered.indexOf(button.getAttribute('data-hrc3-change')) < 0); });
  },

  // / Ask for the administrator's password before a change, in the dialog, naming the account & what the change does.
  ask: function (row, change, opener) {
    var dialog = this.element('hrc3AdminDialog');
    var password = this.element('hrc3AdminPassword');
    var username = row.getAttribute('data-hrc3-account') || '';
    if (!dialog || !password || this.changes.indexOf(change) < 0 || username === '') return;
    this.pending = { row: row, change: change, username: username, opener: opener };
    this.element('hrc3AdminDialogMessage').textContent = this.fill((this.text.ask || {})[change] || '', { name: username });
    this.element('hrc3AdminDialogNote').textContent = this.fill((this.text.notes || {})[change] || '', { name: username });
    this.element('hrc3AdminDialogConfirm').textContent = (this.text.changes || {})[change] || '';
    this.sayIn('hrc3AdminDialogStatus', '');
    password.value = '';
    dialog.returnValue = '';
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', '');
    password.focus();
  },

  // / Close the dialog once a change is answered.
  finish: function () {
    var dialog = this.element('hrc3AdminDialog');
    if (!dialog) return;
    if (typeof dialog.close === 'function' && dialog.open) dialog.close('done');
    else { dialog.removeAttribute('open'); this.forget(); }
  },

  // / The dialog closed, however it was. The password is taken from its field, & what was asked is forgotten. The button that asked
  // / has the focus back, or the first change its account still offers, or the accounts card's status.
  forget: function () {
    var pending = this.pending;
    var password = this.element('hrc3AdminPassword');
    var next = null;
    if (password) password.value = '';
    this.pending = null;
    if (!pending) return;
    if (pending.opener && !pending.opener.hidden) next = pending.opener;
    else next = pending.row.querySelector('button[data-hrc3-change]:not([hidden])');
    if (!next) next = this.element('hrc3AdminStatus');
    if (next) {
      if (next.id === 'hrc3AdminStatus') next.setAttribute('tabindex', '-1');
      next.focus();
    }
  },

  // / Send the change asked for with the page's key, the password typed & the account's username, & show what the Engine answers.
  send: function () {
    var self = this;
    var pending = this.pending;
    var password = this.element('hrc3AdminPassword');
    var confirmButton = this.element('hrc3AdminDialogConfirm');
    var typed = '';
    var key = (typeof HRC3SignIn !== 'undefined' && typeof HRC3SignIn.presentable === 'function') ? HRC3SignIn.presentable() : '';
    if (!pending || this.sending || !password) return;
    if (!key) { this.finish(); this.sayIn('hrc3AdminStatus', this.words('signed-out')); return; }
    typed = password.value;
    password.value = '';
    if (typed === '') { this.sayIn('hrc3AdminDialogStatus', this.text.passwordWrong || ''); password.focus(); return; }
    this.sending = true;
    if (confirmButton) confirmButton.disabled = true;
    this.sayIn('hrc3AdminDialogStatus', '');
    HRC3SignIn.ask([['SignInAction', 'account-' + pending.change], ['SignInKey', key], ['SignInPassword', typed], ['SignInAccount', pending.username]], function (reply) {
      var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
      var account = (reply && reply.Account && typeof reply.Account === 'object') ? reply.Account : null;
      var stillAsking = (self.pending === pending);
      var answer = (outcome === 'credentials-wrong' && self.text.passwordWrong) ? self.text.passwordWrong : self.words(outcome);
      self.sending = false;
      if (confirmButton) confirmButton.disabled = false;
      if (outcome === 'signed-out') { if (stillAsking) self.finish(); HRC3SignIn.end('signed-out'); return; }
      // / A wrong password is said in the dialog, which stays open to be tried again, unless it was closed while the answer was on its way.
      if ((outcome === 'credentials-wrong' || outcome === 'too-many') && stillAsking) { self.sayIn('hrc3AdminDialogStatus', answer); password.focus(); return; }
      // / Anything else is said in the accounts card, & a change is shown even where the dialog was closed while it was being made.
      if (account && String(account.Username || '') === pending.username && self.text.changesFor && Array.isArray(self.text.changesFor[String(account.State || '')])) self.drawRow(pending.row, String(account.State));
      self.sayIn('hrc3AdminStatus', answer);
      if (stillAsking) self.finish();
    });
    typed = '';
  },

  // / Write each size & moment the page wrote in plain figures again, as the page's language writes them.
  localize: function () {
    var self = this;
    var language = document.documentElement.getAttribute('lang') || undefined;
    document.querySelectorAll('[data-hrc3-bytes]').forEach(function (element) {
      if (typeof HRC3 !== 'undefined' && typeof HRC3.size === 'function') element.textContent = HRC3.size(Number(element.getAttribute('data-hrc3-bytes')) || 0, self.text.sizeUnits);
    });
    document.querySelectorAll('time[data-hrc3-moment]').forEach(function (element) {
      var moment = new Date((Number(element.getAttribute('data-hrc3-moment')) || 0) * 1000);
      try { element.textContent = moment.toLocaleString(language, { dateStyle: 'medium', timeStyle: 'short' }); }
      catch (thrown) { try { element.textContent = moment.toLocaleString(); } catch (alsoThrown) { return; } }
    });
  },

  // / Bind each change's button & the dialog. The dialog's form is checked by the browser & never sent. Cancel closes it, & anything
  // / else sends the change, which closes it once it is answered.
  begin: function () {
    var self = this;
    var dialog = this.element('hrc3AdminDialog');
    var form = this.element('hrc3AdminDialogForm');
    this.localize();
    document.querySelectorAll('#hrc3AdminAccountsTable button[data-hrc3-change]').forEach(function (button) {
      button.addEventListener('click', function () {
        var row = button.closest('tr');
        if (row) self.ask(row, button.getAttribute('data-hrc3-change'), button);
      });
    });
    if (!dialog || !form) return;
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      if (event.submitter && event.submitter.value === 'cancel') { dialog.close('cancel'); return; }
      self.send();
    });
    dialog.addEventListener('close', function () { self.forget(); });
  },

  // / options carries text. It begins once the page has loaded, which is after footer.php has started the sign in library, so a change
  // / is sent with the page's key.
  configure: function (options) {
    var self = this;
    this.text = (options && options.text) || {};
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { self.begin(); });
    else setTimeout(function () { self.begin(); }, 0);
  }
};
// / <3 Open-Source
// / -----------------------------------------------------------------------------------
