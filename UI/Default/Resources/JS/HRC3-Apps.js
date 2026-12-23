// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRCloud3, Copyright on 12/11/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / FILE INFORMATION ...
// / v1.1.6.
// / The app page's half of the Engine's apps, from v1.1.4. appGui.php frames one app, & this answers what it asks.
// / The server's half is Resources/Engine/Cores/appCore.php, which serves the app, & storageCore.php, which keeps what it keeps.
// / An app runs in a sandboxed frame as a page of no site, so it holds no key & can send the server nothing. It asks this page by a message,
// / & this page asks the Engine's Storage Core for it, as a script of the page, which HRC3-SignIn.js stamps with the page's key, so this file
// / never holds a key either.
// / A message is read only where it came from the app's own frame, as event.source says, & from a page of no site, as event.origin says,
// / & every answer is sent to that frame & nothing else. A message that is not one of these is not answered, & one this cannot read is
// / answered invalid.
// / An app is held to what its manifest asks for, as the Engine described it to the page. One that asks for storage is given a folder of
// / the user's own, Apps & then its name, in the first personal library they may write, which this page makes the first time it is
// / asked, & every name the app sends is checked as the Storage Core checks one before it is sent, & again by the Storage Core. An app
// / never names a library, & never a folder outside its own. Where the page is not signed in, or the user has no library they may write,
// / it is told it has no storage, & is given everything else.
// / A file it writes is kept under the name it gives, new or over one that is there, & never where the user's rules say, through the
// / Storage Core's write action. A file it deletes goes to the trash, as one the Files page deletes does.
// / An app tells the page whether it has work it has not kept, & a page left while it has asks the user first, in the browser's words.
// / An app with no storage is told why, & one the server did not answer is given its storage the next time it asks, if it can be.
// / An answer that says the page is signed out ends its sign in, which says so & goes home, as the Files page's does, once. After it, every
// / storage action is answered signed-out & the server is asked nothing more, so a user who stays, to keep what an app has not kept, can.
// / From v1.1.6 an app that may open files is told which file its user opened it with, by its name & its kind, & may ask for it, which
// / this page reads, as a download, from the library & folder the page was handed, & hands over whole, up to 64 MiB. The app never names
// / the file itself, so it can read that file & nothing else of the user's. A file read is answered with its version, & a write may name
// / the version it means to replace, which the Storage Core answers changed where the file is another version now, so an app that keeps
// / what a user types never writes over what was written somewhere else since it read it.
// / Documentation/ABOUT_APPS.txt says what an app may ask & how it is answered.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

var HRC3Apps = {
  endpoint: 'cloudCore.php',
  tokens: { Token1: '', Token2: '' },
  app: { Name: '', Version: '', Title: '', Permissions: [] },
  choices: { interface: '', language: '', color: '' },
  direction: 'ltr',
  signedIn: false,
  frame: null,
  started: false,
  pending: [],
  storage: 'unknown',
  problem: '',
  preparing: [],
  unsaved: false,
  library: '',
  uploadLimit: 0,
  mostBytes: 16777216,
  mostOpenBytes: 67108864,
  inFlight: 0,
  mostInFlight: 8,
  opened: null,

  // / Find the line of JSON an answer carries under Storage, or null.
  readReply: function (replyText) {
    var lines = String(replyText || '').split(/\r?\n/);
    var index, parsed;
    for (index = lines.length - 1; index >= 0; index--) {
      try { parsed = JSON.parse(lines[index].trim()); }
      catch (thrown) { parsed = null; }
      if (parsed && typeof parsed === 'object' && parsed.Storage && typeof parsed.Storage === 'object') return parsed.Storage;
    }
    return null;
  },

  // / An answer that says a page that was signed in is signed out ends its sign in, which says so & goes home, once. Returns true when it
  // / did. A sign in the page has ended already is not ended again, so a page its user stays on, to keep what an app has not kept, is not
  // / sent home again each time the app asks.
  signedOut: function (reply) {
    if (!reply || reply.Outcome !== 'signed-out' || !this.signedIn) return false;
    this.signedIn = false;
    if (typeof HRC3SignIn !== 'undefined' && typeof HRC3SignIn.end === 'function' && HRC3SignIn.signedIn !== false) HRC3SignIn.end('signed-out');
    return true;
  },

  // / Say whether a name may be sent, as the Storage Core's storageNameIsUsable() checks one: up to 255 bytes of text, with no slash, no
  // / control character, & no space or tab at either end, & not . or ..
  nameIsUsable: function (name) {
    if (typeof name !== 'string' || name === '' || name === '.' || name === '..') return false;
    if (name.indexOf('/') >= 0 || name !== name.replace(/^[ \t]+|[ \t]+$/g, '')) return false;
    if (/[\u0000-\u001F\u007F-\u009F]/.test(name)) return false;
    return new TextEncoder().encode(name).length <= 255;
  },

  // / The folder a message names below the app's own, as a list of up to 16 names, or null where it names none that may be used.
  folderOf: function (folder) {
    var index;
    if (folder === undefined || folder === null) return [];
    if (!Array.isArray(folder) || folder.length > 16) return null;
    for (index = 0; index < folder.length; index++) if (!this.nameIsUsable(folder[index])) return null;
    return folder.slice();
  },

  // / Where a folder below the app's own is, as the Storage Core reads StorageFolder.
  place: function (names) {
    return ['Apps', this.app.Name].concat(names || []).join('/');
  },

  // / The version of a file an answer carries, from v1.1.6, which the Storage Core sends as Storage-Version where a file was read or
  // / written, new or over another, or an empty string.
  versionOf: function (request) {
    var version = String(request.getResponseHeader('Storage-Version') || '');
    return /^[a-f0-9]{32}$/.test(version) ? version : '';
  },

  // / Send one of the Storage Core's actions with a file where one is written, & hand back its answer, or null where there is none. A file
  // / that is read comes back as its bytes, with the answer sent. Every request is given two minutes. From v1.1.6 the version of the file
  // / read or written comes back after them, or an empty string.
  send: function (fields, file, readsBytes, onReply) {
    var request = new XMLHttpRequest();
    var form = new FormData();
    var self = this;
    var answered = false;
    var answer = function (reply, bytes) { if (!answered) { answered = true; onReply(reply, bytes || null, (reply && request.readyState === 4) ? self.versionOf(request) : ''); } };
    form.append('Token1', this.tokens.Token1 || '');
    form.append('Token2', this.tokens.Token2 || '');
    fields.forEach(function (field) { form.append(field[0], field[1]); });
    // / The Storage Core keeps what is written under StorageName, & never under the name a browser sends a file with.
    if (file) form.append('StorageUpload[]', file, 'upload');
    request.open('POST', this.endpoint, true);
    request.timeout = 120000;
    if (readsBytes) request.responseType = 'arraybuffer';
    request.onload = function () {
      var kind = String(request.getResponseHeader('Content-Type') || '');
      var text = '';
      if (request.status !== 200) { answer(null, null); return; }
      if (readsBytes && kind.indexOf('application/octet-stream') === 0) { answer({ Outcome: 'sent' }, request.response); return; }
      if (readsBytes) { try { text = new TextDecoder('utf-8').decode(request.response); } catch (thrown) { text = ''; } }
      else text = request.responseText;
      answer(self.readReply(text), null);
    };
    request.onerror = function () { answer(null, null); };
    request.ontimeout = function () { answer(null, null); };
    request.onabort = function () { answer(null, null); };
    request.send(form);
  },

  // / Make one folder, & say whether it is there, as one made or one that was there, & whether the server answered at all.
  makeFolder: function (parentNames, folderName, onDone) {
    this.send([['StorageAction', 'folder'], ['StorageLibrary', this.library], ['StorageFolder', parentNames.join('/')], ['StorageNewName', folderName]], null, false, function (reply) {
      onDone(!!reply && (reply.Outcome === 'made' || reply.Outcome === 'exists'), !!reply);
    });
  },

  // / Settle whether the app has storage, & why not where it has none, & answer everything that waited to know. A server that did not
  // / answer is asked again the next time the app asks for anything, so one that answers later gives the app its storage then.
  settle: function (state, problem) {
    var waiting = this.preparing;
    this.storage = state;
    this.problem = (state === 'ready') ? '' : (problem || 'no-answer');
    this.preparing = [];
    waiting.forEach(function (onReady) { onReady(); });
    if (this.problem === 'no-answer') this.storage = 'unknown';
  },

  // / Find the first personal library the user may write, make the app's folder there, & see that it can be listed, once. Everything that
  // / asks before it is settled waits for it. A page that is not signed in, or an app that did not ask for storage, has none. Why it has
  // / none is not-signed-in, not-permitted, no-library where the user may write no personal library, folder-unusable where the app's
  // / folder could not be made or listed, as where a file has its name, & no-answer where the server did not answer.
  prepare: function (onReady) {
    var self = this;
    if (this.storage !== 'unknown') { onReady(); return; }
    if (this.app.Permissions.indexOf('storage') < 0) { this.storage = 'none'; this.problem = 'not-permitted'; onReady(); return; }
    if (!this.signedIn) { this.storage = 'none'; this.problem = 'not-signed-in'; onReady(); return; }
    this.preparing.push(onReady);
    if (this.preparing.length > 1) return;
    this.send([['StorageAction', 'libraries']], null, false, function (reply) {
      var found = null;
      if (self.signedOut(reply)) { self.settle('none', 'not-signed-in'); return; }
      if (!reply) { self.settle('none', 'no-answer'); return; }
      if (reply.Outcome === 'libraries' && Array.isArray(reply.Libraries)) reply.Libraries.forEach(function (library) {
        if (!found && library && library.Kind === 'personal' && library.Writable === true && typeof library.Name === 'string') found = library;
      });
      if (!found) { self.settle('none', 'no-library'); return; }
      self.library = found.Name;
      self.uploadLimit = Number(reply.UploadLimit) > 0 ? Number(reply.UploadLimit) : 0;
      self.makeFolder([], 'Apps', function (appsAreThere, made) {
        if (!appsAreThere) { self.settle('none', made ? 'folder-unusable' : 'no-answer'); return; }
        self.makeFolder(['Apps'], self.app.Name, function (folderIsThere, madeHere) {
          if (!folderIsThere) { self.settle('none', madeHere ? 'folder-unusable' : 'no-answer'); return; }
          self.send([['StorageAction', 'list'], ['StorageLibrary', self.library], ['StorageFolder', self.place([])]], null, false, function (listed) {
            if (!listed) self.settle('none', 'no-answer');
            else self.settle(listed.Outcome === 'listed' ? 'ready' : 'none', 'folder-unusable');
          });
        });
      });
    });
  },

  // / Read the colors this page is drawn in, so an app can be drawn to match it. Only a color written as # & hex digits, or as rgb() or
  // / rgba(), is handed on.
  palette: function () {
    var style = window.getComputedStyle(document.documentElement);
    var names = { Accent: '--hrc3-accent', AccentText: '--hrc3-accent-text', AccentSoft: '--hrc3-accent-soft', Card: '--hrc3-card', CardRaised: '--hrc3-card-raised',
      Text: '--hrc3-text', Muted: '--hrc3-muted', Line: '--hrc3-line', Field: '--hrc3-field', FieldLine: '--hrc3-field-line' };
    var colors = {};
    Object.keys(names).forEach(function (name) {
      var value = String(style.getPropertyValue(names[name]) || '').trim();
      if (/^#[0-9a-fA-F]{3,8}$/.test(value) || /^rgba?\([0-9., %]+\)$/.test(value)) colors[name] = value;
    });
    return colors;
  },

  // / Answer the app, by the identifier its message carried, & hand it any bytes rather than copy them.
  answer: function (identifier, reply, transfers) {
    reply.HRC3App = 1;
    reply.Id = identifier;
    if (this.frame && this.frame.contentWindow) this.frame.contentWindow.postMessage(reply, '*', transfers || []);
  },

  // / Turn what an app writes into a file, & say whether it may be written: text as UTF-8, or bytes as they are, & no more than this page
  // / hands on, or the server takes.
  body: function (message) {
    var bytes = null;
    // / A text longer than this page hands on is too large before it is encoded, because each of its characters is a byte at least.
    if (typeof message.Text === 'string' && message.Text.length > this.mostBytes) return { outcome: 'too-large', file: null };
    if (typeof message.Text === 'string') bytes = new TextEncoder().encode(message.Text);
    else if (message.Bytes instanceof ArrayBuffer) bytes = new Uint8Array(message.Bytes);
    if (!bytes) return { outcome: 'invalid', file: null };
    if (bytes.length > this.mostBytes || (this.uploadLimit > 0 && bytes.length > this.uploadLimit)) return { outcome: 'too-large', file: null };
    return { outcome: '', file: new Blob([bytes], { type: 'application/octet-stream' }) };
  },

  // / Carry out one storage action an app asked for, once its storage is settled, & answer it.
  act: function (identifier, message) {
    var self = this;
    var folder = this.folderOf(message.Folder);
    var here = [['StorageLibrary', this.library], ['StorageFolder', folder ? this.place(folder) : '']];
    var written = null;
    var done = function (reply, fallback) {
      self.inFlight--;
      if (self.signedOut(reply)) { self.answer(identifier, { Outcome: 'signed-out' }); return; }
      self.answer(identifier, { Outcome: reply && typeof reply.Outcome === 'string' ? reply.Outcome : fallback });
    };
    if (this.storage !== 'ready') { this.answer(identifier, { Outcome: 'no-storage', StorageProblem: this.problem || 'no-answer' }); return; }
    if (!this.signedIn) { this.answer(identifier, { Outcome: 'signed-out' }); return; }
    if (!folder) { this.answer(identifier, { Outcome: 'folder-invalid' }); return; }
    if (message.Op !== 'list' && !this.nameIsUsable(message.Name)) { this.answer(identifier, { Outcome: 'name-invalid' }); return; }
    if (message.Op === 'rename' && !this.nameIsUsable(message.NewName)) { this.answer(identifier, { Outcome: 'name-invalid' }); return; }
    // / A write may name the version it means to replace, from v1.1.6, as a read or a write answered it.
    if (message.Op === 'write' && message.Version !== undefined && (typeof message.Version !== 'string' || !/^[a-f0-9]{32}$/.test(message.Version))) { this.answer(identifier, { Outcome: 'invalid' }); return; }
    if (message.Op === 'create' || message.Op === 'write') {
      written = this.body(message);
      if (written.outcome !== '') { this.answer(identifier, { Outcome: written.outcome }); return; }
    }
    if (this.inFlight >= this.mostInFlight) { this.answer(identifier, { Outcome: 'busy' }); return; }
    this.inFlight++;
    if (message.Op === 'list') this.send([['StorageAction', 'list']].concat(here), null, false, function (reply) {
      var entries = [];
      self.inFlight--;
      if (self.signedOut(reply)) { self.answer(identifier, { Outcome: 'signed-out' }); return; }
      if (!reply || reply.Outcome !== 'listed' || !Array.isArray(reply.Entries)) { self.answer(identifier, { Outcome: reply && typeof reply.Outcome === 'string' ? reply.Outcome : 'no-answer' }); return; }
      reply.Entries.forEach(function (entry) {
        if (entry && typeof entry.Name === 'string' && (entry.Kind === 'file' || entry.Kind === 'folder')) entries.push({ Name: entry.Name, Kind: entry.Kind, Size: Number(entry.Size) || 0, Modified: Number(entry.Modified) || 0, Locked: !!entry.Locked });
      });
      self.answer(identifier, { Outcome: 'listed', Entries: entries, Cut: !!reply.Cut });
    });
    else if (message.Op === 'read') this.send([['StorageAction', 'download']].concat(here, [['StorageName', message.Name]]), null, true, function (reply, bytes, version) {
      var text = '';
      self.inFlight--;
      if (self.signedOut(reply)) { self.answer(identifier, { Outcome: 'signed-out' }); return; }
      if (!reply || reply.Outcome !== 'sent' || !bytes) { self.answer(identifier, { Outcome: reply && typeof reply.Outcome === 'string' ? reply.Outcome : 'no-answer' }); return; }
      if (bytes.byteLength > self.mostBytes) { self.answer(identifier, { Outcome: 'too-large' }); return; }
      if (message.As === 'bytes') { self.answer(identifier, { Outcome: 'read', Bytes: bytes, Version: version }, [bytes]); return; }
      try { text = new TextDecoder('utf-8', { fatal: true }).decode(bytes); }
      catch (thrown) { self.answer(identifier, { Outcome: 'not-text' }); return; }
      self.answer(identifier, { Outcome: 'read', Text: text, Version: version });
    });
    else if (message.Op === 'create' || message.Op === 'write') this.send([['StorageAction', 'write']].concat(here, [['StorageName', message.Name], ['StorageWriteMode', message.Op === 'create' ? 'new' : 'over']],
      (message.Op === 'write' && message.Version !== undefined) ? [['StorageWriteExpect', message.Version]] : []), written.file, false, function (reply, bytes, version) {
      self.inFlight--;
      if (self.signedOut(reply)) { self.answer(identifier, { Outcome: 'signed-out' }); return; }
      self.answer(identifier, { Outcome: reply && typeof reply.Outcome === 'string' ? reply.Outcome : 'no-answer', Version: (reply && reply.Outcome === 'written') ? version : '' });
    });
    else if (message.Op === 'rename') this.send([['StorageAction', 'rename']].concat(here, [['StorageName', message.Name], ['StorageNewName', message.NewName]]), null, false, function (reply) { done(reply, 'no-answer'); });
    else if (message.Op === 'delete') this.send([['StorageAction', 'delete']].concat(here, [['StorageName', message.Name]]), null, false, function (reply) { done(reply, 'no-answer'); });
    else this.send([['StorageAction', 'folder']].concat(here, [['StorageNewName', message.Name]]), null, false, function (reply) { done(reply, 'no-answer'); });
  },

  // / The file the page was handed to open the app with, from v1.1.6, as its Library, Folder, Name & Kind, or null where it was handed
  // / none that may be read. Each part is checked as the Storage Core checks one, & the Storage Core checks each again.
  openedOf: function (opened) {
    var self = this;
    var folder;
    if (!opened || typeof opened !== 'object' || typeof opened.Library !== 'string' || typeof opened.Folder !== 'string' || typeof opened.Name !== 'string' || typeof opened.Kind !== 'string') return null;
    folder = (opened.Folder === '') ? [] : opened.Folder.split('/');
    if (!/^[A-Za-z0-9][A-Za-z0-9_-]{0,31}$/.test(opened.Library) || !/^[a-z0-9]{1,16}$/.test(opened.Kind) || !this.nameIsUsable(opened.Name) || folder.length > 32) return null;
    if (!folder.every(function (name) { return self.nameIsUsable(name); })) return null;
    return { Library: opened.Library, Folder: opened.Folder, Name: opened.Name, Kind: opened.Kind };
  },

  // / What the app is told of the file it was opened with: its name & its kind, where it may open files, the page is signed in & a file
  // / was handed, or null. It is never told the library or the folder, because it never names the file itself.
  openedForApp: function () {
    if (!this.opened || !this.signedIn || this.app.Permissions.indexOf('open') < 0) return null;
    return { Name: this.opened.Name, Kind: this.opened.Kind };
  },

  // / Read the file the app was opened with, from v1.1.6, & hand it to the app whole, as its bytes, its name, its kind & its size. It is
  // / read as the Files page downloads a file, from the library & folder the page was handed, & never from anything the app sends. One that
  // / says it is larger than 64 MiB, or grows past it, is given up on as it arrives, & answered too-large. It is given ten minutes.
  openFile: function (identifier) {
    var self = this;
    var request = new XMLHttpRequest();
    var form = new FormData();
    var answered = false;
    var tooLarge = false;
    var answer = function (reply, transfers) { if (!answered) { answered = true; self.inFlight--; self.answer(identifier, reply, transfers); } };
    if (this.app.Permissions.indexOf('open') < 0) { this.answer(identifier, { Outcome: 'not-permitted' }); return; }
    if (!this.opened) { this.answer(identifier, { Outcome: 'nothing-open' }); return; }
    if (!this.signedIn) { this.answer(identifier, { Outcome: 'signed-out' }); return; }
    if (this.inFlight >= this.mostInFlight) { this.answer(identifier, { Outcome: 'busy' }); return; }
    this.inFlight++;
    [['Token1', this.tokens.Token1 || ''], ['Token2', this.tokens.Token2 || ''], ['StorageAction', 'download'], ['StorageLibrary', this.opened.Library], ['StorageFolder', this.opened.Folder],
      ['StorageName', this.opened.Name]].forEach(function (field) { form.append(field[0], field[1]); });
    request.open('POST', this.endpoint, true);
    request.timeout = 600000;
    request.responseType = 'arraybuffer';
    request.onprogress = function (event) { if ((event.lengthComputable && event.total > self.mostOpenBytes) || event.loaded > self.mostOpenBytes) { tooLarge = true; request.abort(); } };
    request.onload = function () {
      var kind = String(request.getResponseHeader('Content-Type') || '');
      var reply = null;
      var bytes = request.response;
      if (request.status === 200 && kind.indexOf('application/octet-stream') === 0 && bytes instanceof ArrayBuffer) {
        if (bytes.byteLength > self.mostOpenBytes) { answer({ Outcome: 'too-large' }); return; }
        answer({ Outcome: 'opened', Name: self.opened.Name, Kind: self.opened.Kind, Size: bytes.byteLength, Bytes: bytes }, [bytes]);
        return; }
      if (request.status === 200 && bytes instanceof ArrayBuffer) { try { reply = self.readReply(new TextDecoder('utf-8').decode(bytes)); } catch (thrown) { reply = null; } }
      if (self.signedOut(reply)) { answer({ Outcome: 'signed-out' }); return; }
      answer({ Outcome: (reply && typeof reply.Outcome === 'string') ? reply.Outcome : 'no-answer' });
    };
    request.onerror = function () { answer({ Outcome: 'no-answer' }); };
    request.ontimeout = function () { answer({ Outcome: 'no-answer' }); };
    request.onabort = function () { answer({ Outcome: tooLarge ? 'too-large' : 'no-answer' }); };
    request.send(form);
  },

  // / Answer one message from the app's frame. hello says who the app is, how the page is drawn & whether it has storage, with the library
  // / & the folder it keeps what it keeps in where it has, & why not where it has none, & from v1.1.6 the file it was opened with, as
  // / openedForApp() says. unsaved says whether the app has work it has not kept, which the page asks the user about before it is left, as
  // / configure() says. open reads the file the app was opened with, which the app must have asked to open files for in its manifest. Every
  // / other operation is a storage action, which the app must have asked for in its manifest.
  receive: function (message) {
    var self = this;
    var identifier = (message && Number.isInteger(message.Id) && message.Id >= 0 && message.Id <= 2147483647) ? message.Id : null;
    var operations = ['hello', 'unsaved', 'open', 'list', 'read', 'create', 'write', 'rename', 'delete', 'folder'];
    if (!message || typeof message !== 'object' || message.HRC3App !== 1 || identifier === null || operations.indexOf(message.Op) < 0) { this.answer(identifier, { Outcome: 'invalid' }); return; }
    if (message.Op === 'unsaved') {
      this.unsaved = (message.Unsaved === true);
      this.answer(identifier, { Outcome: 'noted', Unsaved: this.unsaved });
      return; }
    if (message.Op === 'open') { this.openFile(identifier); return; }
    if (message.Op !== 'hello' && this.app.Permissions.indexOf('storage') < 0) { this.answer(identifier, { Outcome: 'not-permitted' }); return; }
    this.prepare(function () {
      if (message.Op !== 'hello') { self.act(identifier, message); return; }
      self.answer(identifier, { Outcome: 'hello', App: self.app.Name, Version: self.app.Version, Language: self.choices.language, Direction: self.direction,
        Color: self.choices.color, Scheme: (self.choices.color === 'dark' ? 'dark' : 'light'), Palette: self.palette(), Storage: (self.storage === 'ready'),
        Library: (self.storage === 'ready') ? self.library : '', Folder: (self.storage === 'ready') ? self.place([]) : '', StorageProblem: (self.storage === 'ready') ? '' : self.problem,
        Opened: self.openedForApp() });
    });
  },

  // / Begin answering, once the sign in library has, because every request this sends carries the key. What the app asked first waited.
  begin: function () {
    var self = this;
    var waiting = this.pending;
    this.started = true;
    this.pending = [];
    waiting.forEach(function (message) { self.receive(message); });
  },

  // / Take what the page supplies, & listen to the app's frame at once, because an app may ask before the page has finished.
  configure: function (options) {
    var self = this;
    this.endpoint = options.endpoint || this.endpoint;
    this.tokens = options.tokens || this.tokens;
    this.app = options.app || this.app;
    if (!Array.isArray(this.app.Permissions)) this.app.Permissions = [];
    this.choices = options.choices || this.choices;
    this.direction = (options.direction === 'rtl') ? 'rtl' : 'ltr';
    this.signedIn = !!options.signedIn;
    this.opened = this.openedOf(options.opened);
    this.frame = document.getElementById('hrc3AppFrame');
    window.addEventListener('message', function (event) {
      if (!self.frame || event.source !== self.frame.contentWindow || event.origin !== 'null') return;
      if (self.started) self.receive(event.data);
      else if (self.pending.length < 32) self.pending.push(event.data);
    });
    // / A page left while its app says it has work it has not kept asks the user first, as the browser asks, in the browser's words.
    window.addEventListener('beforeunload', function (event) {
      if (!self.unsaved) return;
      event.preventDefault();
      event.returnValue = '';
    });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { self.begin(); });
    else setTimeout(function () { self.begin(); }, 0);
  }
};
// / <3 Open-Source
// / -----------------------------------------------------------------------------------
