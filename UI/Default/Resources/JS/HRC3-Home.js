// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRCloud3, Copyright on 12/4/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / FILE INFORMATION ...
// / v1.1.0.
// / The home page's behavior, which is HRAI's half in the page. homeGui.php draws the conversation & the box a user asks in, & hands this
// / the words it answers in. HRAI's half on the server is answerAssistantRequest() in cloudCore.php, which works out what was asked & does
// / it through the Engine's Storage Core.
// / Each request is a form posted by a script to the page's own endpoint, which HRC3-SignIn.js stamps with the page's key, so this file
// / never holds a key. Every answer is one line of JSON under Assistant, & a request that cannot be read is said to have had none.
// / Everything a user asked & everything HRAI answers is put on the page as text & never as markup, so a file named like a tag is shown
// / as its name. Only one request is sent at a time.
// / An answer that opens a page or a library goes there as HRC3-Functions.js goes to a page, with the library & the folder after #, which
// / the Files page reads, as it reads its own address. An answer that signs the user out presses the taskbar's Sign out.
// / Every string the user reads is handed in by the page, because this file is static & cannot read a language pack.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

var HRC3Home = {
  endpoint: 'cloudCore.php',
  tokens: { Token1: '', Token2: '' },
  text: {},
  replies: {},
  outcomes: {},
  asking: false,

  // / Find an element of the page by its id.
  element: function (id) {
    return document.getElementById(id);
  },

  // / Find the line of JSON an answer carries under Assistant, or null.
  readReply: function (replyText) {
    var lines = String(replyText || '').split(/\r?\n/);
    var index, parsed;
    for (index = lines.length - 1; index >= 0; index--) {
      try { parsed = JSON.parse(lines[index].trim()); }
      catch (thrown) { parsed = null; }
      if (parsed && typeof parsed === 'object' && parsed.Assistant && typeof parsed.Assistant === 'object') return parsed.Assistant;
    }
    return null;
  },

  // / Send a request to HRAI, & hand back what it answered, or null where it answered nothing. A request is given a minute.
  send: function (requestText, onReply) {
    var request = new XMLHttpRequest();
    var form = new FormData();
    var self = this;
    var answered = false;
    var answer = function (reply) { if (!answered) { answered = true; onReply(reply); } };
    form.append('Token1', this.tokens.Token1 || '');
    form.append('Token2', this.tokens.Token2 || '');
    form.append('AssistantRequest', requestText);
    request.open('POST', this.endpoint, true);
    request.timeout = 60000;
    request.onload = function () { answer(request.status === 200 ? self.readReply(request.responseText) : null); };
    request.onerror = function () { answer(null); };
    request.ontimeout = function () { answer(null); };
    request.onabort = function () { answer(null); };
    request.send(form);
  },

  // / The words of one reply, with its places filled. A reply named for each plural category is chosen by the count.
  words: function (outcome, values, count) {
    var sentence = this.replies[outcome];
    if (typeof HRC3 !== 'undefined' && typeof HRC3.plural === 'function') return HRC3.plural(sentence, Number(count) || 0, values || {});
    return String(typeof sentence === 'string' ? sentence : '');
  },

  // / Add a message to the conversation, said by the user or by HRAI, & keep the newest in view. parts is what it holds, each a string,
  // / which is put on the page as text, or an element.
  add: function (speaker, parts) {
    var log = this.element('hrc3AssistantLog');
    var thread = this.element('hrc3AssistantThread');
    var item = document.createElement('li');
    var label = document.createElement('span');
    if (!log || !thread) return null;
    item.className = 'hrc3-message ' + (speaker === 'you' ? 'hrc3-message-you' : 'hrc3-message-hrai');
    label.className = 'hrc3-hidden-text';
    label.textContent = (speaker === 'you' ? this.text.you : this.text.name) + ': ';
    item.appendChild(label);
    (parts || []).forEach(function (part) {
      if (typeof part === 'string') { if (part !== '') item.appendChild(document.createTextNode(part)); }
      else if (part) item.appendChild(part);
    });
    thread.appendChild(item);
    log.scrollTop = log.scrollHeight;
    return item;
  },

  // / Make a button in an answer, which does what it says when pressed.
  button: function (label, onPress) {
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'hrc3-button hrc3-button-quiet hrc3-button-small';
    button.textContent = label;
    button.addEventListener('click', onPress);
    return button;
  },

  // / Make a list of lines for an answer, each a string, or an element, or a pair of them.
  list: function (lines) {
    var list = document.createElement('ul');
    list.className = 'hrc3-message-list';
    lines.forEach(function (line) {
      var item = document.createElement('li');
      (Array.isArray(line) ? line : [line]).forEach(function (part) {
        if (typeof part === 'string') item.appendChild(document.createTextNode(part));
        else if (part) item.appendChild(part);
      });
      list.appendChild(item);
    });
    return list;
  },

  // / The library & the folder an answer names, as the Files page reads them after #.
  fragment: function (library, folder) {
    var parts = [String(library || '')].concat(String(folder || '').split('/').filter(function (name) { return name !== ''; }));
    return parts.map(function (name) { return encodeURIComponent(name); }).join('/');
  },

  // / Go to a page, & to a library & a folder of it on the Files page, a moment after HRAI says so, so its words are read first.
  goTo: function (page, fragment) {
    setTimeout(function () { if (typeof HRC3 !== 'undefined' && typeof HRC3.go === 'function') HRC3.go(page, [], fragment || ''); }, 600);
  },

  // / Put what HRAI answered in the conversation, & do what it says to. An answer this cannot read says the server did not answer.
  answer: function (reply) {
    var self = this;
    var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
    var entries, meter, size;
    size = function (bytes) { return (typeof HRC3 !== 'undefined' && typeof HRC3.size === 'function') ? HRC3.size(bytes, self.text.sizeUnits) : String(bytes); };
    if (outcome === 'go' && this.text.pages[reply.Page]) {
      this.add('hrai', [this.words('go', { page: this.text.pages[reply.Page] })]);
      this.goTo(String(reply.Page), '');
    }
    else if (outcome === 'library') {
      this.add('hrai', [this.words('library', { library: String(reply.Library || '') })]);
      this.goTo('files', this.fragment(reply.Library, ''));
    }
    else if (outcome === 'library-unknown' || outcome === 'found-none' || outcome === 'folder-named') {
      this.add('hrai', [this.words(outcome, { library: String(reply.Library || ''), query: String(reply.Query || '') })]);
    }
    else if (outcome === 'found' && Array.isArray(reply.Entries)) {
      entries = reply.Entries.map(function (entry) {
        var place = String(entry.Library || '') + (entry.Folder ? ' / ' + String(entry.Folder).split('/').join(' / ') : '');
        var opens = (entry.Kind === 'folder') ? (entry.Folder ? entry.Folder + '/' : '') + String(entry.Name || '') : String(entry.Folder || '');
        var name = document.createElement('strong');
        name.textContent = String(entry.Name || '');
        name.className = 'hrc3-entry-' + (entry.Kind === 'folder' ? 'folder' : 'file');
        return [name, ' — ' + place + ' ', self.button(self.text.showInFiles, function () { HRC3.go('files', [], self.fragment(entry.Library, opens)); })];
      });
      this.add('hrai', [this.words('found', { count: reply.Entries.length, query: String(reply.Query || '') }, reply.Entries.length), this.list(entries),
        reply.More === true ? this.words('found-cut', {}) : '']);
    }
    else if (outcome === 'space') {
      if (Number(reply.Quota) > 0) {
        meter = document.createElement('meter');
        meter.className = 'hrc3-meter';
        meter.min = 0;
        meter.max = Number(reply.Quota);
        meter.value = Math.min(Number(reply.Used) || 0, Number(reply.Quota));
        meter.optimum = 0;
        meter.high = Number(reply.Quota) * 0.9;
        meter.textContent = size(reply.Used) + ' / ' + size(reply.Quota);
        this.add('hrai', [this.words('space', { used: size(reply.Used), quota: size(reply.Quota) }), meter]);
      }
      else this.add('hrai', [this.words('space-unlimited', { used: size(reply.Used) })]);
    }
    else if (outcome === 'folder-made') {
      this.add('hrai', [this.words('folder-made', { folder: String(reply.Folder || ''), library: String(reply.Library || '') }), ' ',
        this.button(this.text.showInFiles, function () { HRC3.go('files', [], self.fragment(reply.Library, reply.Folder)); })]);
    }
    else if (outcome === 'folder-failed') {
      this.add('hrai', [this.words('folder-failed', { folder: String(reply.Folder || ''), library: String(reply.Library || '') }) + ' ' + (this.outcomes[reply.Reason] || '')]);
    }
    else if (outcome === 'help' || outcome === 'unknown') {
      this.add('hrai', [this.words(outcome, {}), this.list((this.text.abilities || []).slice(0))]);
    }
    else if (outcome === 'signout') {
      this.add('hrai', [this.words('signout', {})]);
      setTimeout(function () { var signOut = document.getElementById('hrc3SignOut'); if (signOut) signOut.click(); }, 600);
    }
    else if (outcome === 'signed-out' && typeof HRC3SignIn !== 'undefined' && HRC3SignIn.signedIn) HRC3SignIn.end('signed-out');
    else this.add('hrai', [this.words(this.replies[outcome] !== undefined ? outcome : 'no-answer', {})]);
  },

  // / Ask HRAI something, unless it is still answering what was asked before. What was asked is put in the conversation first.
  ask: function (requestText) {
    var self = this;
    var text = String(requestText || '').replace(/\s+/g, ' ').trim();
    var input = this.element('hrc3AssistantInput');
    var button = this.element('hrc3AssistantAsk');
    if (text === '' || this.asking) return;
    this.asking = true;
    this.add('you', [text]);
    if (input) input.value = '';
    if (button) button.disabled = true;
    this.send(text, function (reply) {
      self.asking = false;
      if (button) button.disabled = false;
      self.answer(reply);
      if (input) input.focus();
    });
  },

  // / Bind the box a user asks in & each suggestion. The sign in library has begun by now, so the first request carries the key.
  begin: function () {
    var self = this;
    var form = this.element('hrc3AssistantForm');
    if (!form) return;
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      self.ask(self.element('hrc3AssistantInput').value);
    });
    document.querySelectorAll('[data-hrc3-ask]').forEach(function (button) {
      button.addEventListener('click', function () { self.ask(button.getAttribute('data-hrc3-ask')); });
    });
  },

  // / options carries endpoint, tokens, text, replies & outcomes. It begins once the page has loaded, which is after footer.php has
  // / started the sign in library.
  configure: function (options) {
    var self = this;
    this.endpoint = options.endpoint || this.endpoint;
    this.tokens = options.tokens || this.tokens;
    this.text = options.text || {};
    this.text.pages = this.text.pages || {};
    this.replies = options.replies || {};
    this.outcomes = options.outcomes || {};
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { self.begin(); });
    else setTimeout(function () { self.begin(); }, 0);
  }
};
// / <3 Open-Source
// / -----------------------------------------------------------------------------------
