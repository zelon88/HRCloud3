// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / Notes, Copyright on 12/11/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / FILE INFORMATION ...
// / v1.0.0.
// / Notes, HRCloud3's first app, from HRCloud3 v1.1.4. It runs in a sandboxed frame as a page of no site, & asks the page around it for
// / everything it keeps, by the messages Documentation/ABOUT_APPS.txt describes, so it never holds a key & never reaches the server itself.
// / Each note is a text file, named for its title with .txt after it, in the folder the page gives it, which is Apps/Notes in the user's
// / own library, & Notes says which library. A file there that is not text, or not named so, is not listed.
// / A note is kept as it is written, a little after the user stops typing, & at least every five seconds while they type, & before another
// / note is opened, made or deleted, & at once with Control or Command & S. One note is written at a time, & what was typed while it was
// / written is written once it is done, so a server that is slow to answer is never sent the same note over & over. One that could not be
// / kept because the server was busy or did not answer is tried again a few seconds later, & then less often, up to once a minute, & one
// / that could not be kept is never left for another, so nothing typed is dropped. One deleted somewhere else while it was open is kept
// / again, as a new file, & one deleted before it was opened leaves the list.
// / While anything typed is not kept, Notes tells the page, which asks the user before it is left. Changing a title renames its file, &
// / deleting a note moves it to the trash, once the user says so. Every request goes one after another, so a note is never written under a
// / name a rename has just changed, & what a note holds is kept before it is deleted.
// / The page hands it the colors it is drawn in, the language & which way it reads, & it is drawn to match. Its words are English.
// / Where it has no storage it says why, as the page says. Every name is put on the page as text & never as markup.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

var Notes = {
  bridge: { next: 1, waiting: {} },
  notes: [],
  open: null,
  loaded: false,
  dirty: false,
  dirtySince: 0,
  writing: 0,
  waiting: false,
  reported: false,
  saveTimer: null,
  retryTimer: null,
  retryWait: 3000,
  queue: Promise.resolve(),
  confirming: null,
  language: 'en',
  elements: {},
  words: {
    untitled: 'Untitled',
    saving: 'Saving…',
    saved: 'Saved.',
    trashed: 'Moved to the trash.',
    locked: 'Locked',
    kept: 'Kept in %1, in %2.',
    noNotes: 'No notes yet. Make one with New note.',
    noMatch: 'No note matches that.',
    noAnswer: 'The page around Notes did not answer. Reload it to try again.',
    titleInvalid: 'That title cannot be used. A title holds no slash, does not begin or end with a space, and is at most 100 characters.',
    titleTaken: 'A note with that title is already here.',
    notText: 'This note is not text, so Notes cannot open it.',
    notLeft: 'This note is not saved yet, so it is still open.',
    problems: {
      'not-signed-in': 'Sign in to keep notes. Notes keeps them in a library of your own.',
      'no-library': 'Notes keeps your notes in a library of your own, and this server gives you none you may write. Ask its administrator for one.',
      'folder-unusable': 'Notes could not make its folder, Apps/Notes, in your library. Something there may already have one of those names.',
      'no-answer': 'The server did not answer. Reload the page to try again.',
      'not-permitted': 'Notes was not given a library to keep notes in.'
    },
    outcomes: {
      'locked': 'This note is locked, because your password was reset. Enter your recovery key in Settings to unlock it.',
      'sign-in-again': 'Sign out and sign in again to use this note.',
      'recovery-needed': 'Make a recovery key in Settings first. Your library keeps your notes encrypted with your own key.',
      'quota': 'That would take you past the space you may use.',
      'disk-full': 'The server does not have room for that.',
      'too-large': 'That note is too large to keep here.',
      'missing': 'That note is not there any more.',
      'name-long': 'That title is too long for your library.',
      'read-only': 'You can only read this library.',
      'signed-out': 'You have been signed out.',
      'busy': 'Notes has too much waiting to be done.',
      'no-answer': 'The server did not answer.',
      'upload-failed': 'That did not finish.',
      'unavailable': 'That could not be done right now.'
    },
    retrying: 'Notes will try again in a moment.'
  },

  // / Ask the page around the app for something, & hand back its answer. One the page never gives is answered no-answer after two minutes.
  ask: function (message) {
    var self = this;
    return new Promise(function (resolve) {
      var identifier = self.bridge.next++;
      var timer = setTimeout(function () {
        if (!self.bridge.waiting[identifier]) return;
        delete self.bridge.waiting[identifier];
        resolve({ Outcome: 'no-answer' });
      }, 130000);
      self.bridge.waiting[identifier] = function (reply) { clearTimeout(timer); resolve(reply); };
      message.HRC3App = 1;
      message.Id = identifier;
      window.parent.postMessage(message, '*');
    });
  },

  // / Take an answer from the page around the app, & nothing from anywhere else.
  receive: function (event) {
    var reply = event.data;
    var answer;
    if (event.source !== window.parent || !reply || typeof reply !== 'object' || reply.HRC3App !== 1 || !Number.isInteger(reply.Id)) return;
    answer = this.bridge.waiting[reply.Id];
    if (!answer) return;
    delete this.bridge.waiting[reply.Id];
    answer(reply);
  },

  // / Run one piece of work once everything asked before it has finished, whether that worked or not.
  then: function (work) {
    this.queue = this.queue.then(work, work);
    return this.queue;
  },

  // / Tell the page whether anything typed is not kept, each time that changes, so it asks the user before it is left while it is.
  report: function () {
    var unsaved = (this.dirty || this.writing > 0);
    if (unsaved === this.reported) return;
    this.reported = unsaved;
    this.ask({ Op: 'unsaved', Unsaved: unsaved });
  },

  // / Say something in the status line, which a screen reader reads.
  say: function (text) {
    this.elements.status.textContent = text || '';
  },

  // / The words for what the page answered, or the words for something that could not be done, & that it will be tried again, where it will.
  sayOutcome: function (outcome, retrying) {
    var text;
    if (outcome === 'exists') text = this.words.titleTaken;
    else if (outcome === 'name-invalid') text = this.words.titleInvalid;
    else if (outcome === 'not-text') text = this.words.notText;
    else text = this.words.outcomes[outcome] || this.words.outcomes.unavailable;
    this.say(retrying ? text + ' ' + this.words.retrying : text);
  },

  // / Say whether what could not be done may be tried again in a moment, because the server was busy or did not answer.
  passes: function (outcome) {
    return ['busy', 'no-answer', 'upload-failed', 'unavailable'].indexOf(outcome) >= 0;
  },

  // / Say whether a title may name a note: up to 100 characters with no slash & no control character, not beginning or ending with a
  // / space, & short enough that its file's name fits any library, which keeps a name of at most 127 bytes where it seals names.
  titleIsUsable: function (title) {
    if (typeof title !== 'string' || title === '' || title.length > 100 || title !== title.trim()) return false;
    if (title.indexOf('/') >= 0 || /[\u0000-\u001F\u007F-\u009F]/.test(title) || title === '.' || title === '..') return false;
    return new TextEncoder().encode(title + '.txt').length <= 127;
  },

  // / When a note was last changed, as the page's language writes a date & a time.
  when: function (seconds) {
    try { return new Date(seconds * 1000).toLocaleString(this.language, { dateStyle: 'medium', timeStyle: 'short' }); }
    catch (thrown) { return new Date(seconds * 1000).toLocaleString(); }
  },

  // / Draw the list of notes, the newest first, with only the ones whose title holds what is searched for.
  draw: function () {
    var self = this;
    var wanted = this.elements.search.value.trim().toLocaleLowerCase();
    var newest = function (first, second) { return (second.modified - first.modified) || first.title.localeCompare(second.title); };
    var shown = this.notes.filter(function (note) { return wanted === '' || note.title.toLocaleLowerCase().indexOf(wanted) >= 0; });
    var list = this.elements.list;
    this.notes.sort(newest);
    shown.sort(newest);
    while (list.firstChild) list.removeChild(list.firstChild);
    shown.forEach(function (note) {
      var item = document.createElement('li');
      var button = document.createElement('button');
      var title = document.createElement('span');
      var changed = document.createElement('span');
      button.type = 'button';
      button.className = 'notes-item';
      if (self.open === note) button.setAttribute('aria-current', 'true');
      title.className = 'notes-item-title';
      title.textContent = note.title;
      changed.className = 'notes-item-when';
      changed.textContent = (note.locked ? self.words.locked + ' · ' : '') + self.when(note.modified);
      button.appendChild(title);
      button.appendChild(changed);
      button.addEventListener('click', function () { self.select(note); });
      item.appendChild(button);
      list.appendChild(item);
    });
    this.elements.empty.textContent = (this.notes.length === 0) ? this.words.noNotes : this.words.noMatch;
    this.elements.empty.hidden = (shown.length > 0);
  },

  // / Show the note open, or ask the user to choose one where none is.
  showSheet: function () {
    this.elements.sheet.hidden = !this.open;
    this.elements.pick.hidden = !!this.open;
    this.elements.confirm.hidden = true;
    this.elements.body.disabled = !this.loaded;
  },

  // / Keep what the note open holds now, if it changed since it was last kept. Returns the work still to finish.
  flush: function () {
    if (this.saveTimer) clearTimeout(this.saveTimer);
    this.saveTimer = null;
    if (this.dirty) this.save();
    return this.queue;
  },

  // / Keep what the note open holds, over its file, after everything asked before it. What it holds is read when the work runs, & a note
  // / renamed meanwhile is kept under its new name, because the work reads its name then too. So a save that is waiting already keeps what
  // / is typed meanwhile, & no second one waits beside it. A note deleted somewhere else while it was open is kept again, as a new file, so
  // / what was typed is not lost. One that could not be kept is kept again the next time, & where the server was busy or did not answer, a
  // / few seconds later, & then less often, up to once a minute.
  save: function () {
    var self = this;
    var note = this.open;
    if (!note || !this.loaded) return this.queue;
    if (this.waiting) return this.queue;
    this.waiting = true;
    this.writing++;
    return this.then(function () {
      var text;
      self.waiting = false;
      if (self.open !== note || !self.loaded) { self.writing--; self.report(); return; }
      text = self.elements.body.value;
      self.dirty = false;
      self.say(self.words.saving);
      return self.ask({ Op: 'write', Name: note.name, Text: text }).then(function (reply) {
        return (reply.Outcome === 'missing') ? self.ask({ Op: 'create', Name: note.name, Text: text }) : reply;
      }).then(function (reply) {
        var retrying = false;
        self.writing--;
        if (reply.Outcome === 'written') {
          self.retryWait = 3000;
          note.modified = Date.now() / 1000;
          if (self.open === note && !self.dirty) self.say(self.words.saved);
          self.draw(); }
        else {
          if (self.open === note && !self.dirty) self.dirtySince = Date.now();
          if (self.open === note) self.dirty = true;
          retrying = (self.open === note && self.passes(reply.Outcome));
          self.sayOutcome(reply.Outcome, retrying);
          if (retrying && !self.retryTimer) {
            self.retryTimer = setTimeout(function () { self.retryTimer = null; if (self.dirty) self.save(); }, self.retryWait);
            self.retryWait = Math.min(self.retryWait * 2, 60000); } }
        self.report();
      });
    });
  },

  // / Take what the user typed: keep it a little after they stop typing, & at least every five seconds while they type on.
  typed: function () {
    var self = this;
    if (!this.dirty) this.dirtySince = Date.now();
    this.dirty = true;
    this.report();
    if (this.saveTimer) clearTimeout(this.saveTimer);
    this.saveTimer = null;
    if (Date.now() - this.dirtySince >= 5000) this.save();
    else this.saveTimer = setTimeout(function () { self.saveTimer = null; self.save(); }, 800);
  },

  // / Open a note, once what the one open holds is kept, & read what it holds. A note whose words could not be kept stays open, & says so.
  // / One that is not there any more, because it was deleted somewhere else, leaves the list, & Notes says so.
  select: function (note) {
    var self = this;
    if (this.open === note) return this.queue;
    this.flush();
    return this.then(function () {
      if (self.dirty) { self.say(self.words.notLeft); return; }
      self.open = note;
      self.loaded = false;
      self.elements.title.value = note.title;
      self.elements.body.value = '';
      self.showSheet();
      self.draw();
      self.say('');
      return self.ask({ Op: 'read', Name: note.name }).then(function (reply) {
        if (self.open !== note) return;
        if (reply.Outcome === 'missing') {
          self.notes = self.notes.filter(function (kept) { return kept !== note; });
          self.open = null;
          self.showSheet();
          self.draw(); }
        if (reply.Outcome !== 'read') { self.sayOutcome(reply.Outcome); return; }
        self.elements.body.value = reply.Text;
        self.loaded = true;
        self.showSheet();
      });
    });
  },

  // / Make a new note, named Untitled, or Untitled & the first number no note has, & open it with its title chosen, so typing renames it.
  // / A note whose words could not be kept stays open, & no new one is made.
  create: function () {
    var self = this;
    this.flush();
    return this.then(function () {
      var number = 1;
      var titleFor = function () { return (number === 1) ? self.words.untitled : self.words.untitled + ' ' + number; };
      var taken = function (title) { return self.notes.some(function (note) { return note.title.toLocaleLowerCase() === title.toLocaleLowerCase(); }); };
      var attempt = function () {
        var title;
        while (taken(titleFor()) && number < 1000) number++;
        title = titleFor();
        return self.ask({ Op: 'create', Name: title + '.txt', Text: '' }).then(function (reply) {
          var note;
          if (reply.Outcome === 'exists' && number < 1000) { number++; return attempt(); }
          if (reply.Outcome !== 'written') { self.sayOutcome(reply.Outcome); return; }
          note = { title: title, name: title + '.txt', modified: Date.now() / 1000, locked: false };
          self.notes.push(note);
          self.open = note;
          self.loaded = true;
          self.elements.search.value = '';
          self.elements.title.value = title;
          self.elements.body.value = '';
          self.showSheet();
          self.draw();
          self.say('');
          self.elements.title.focus();
          self.elements.title.select();
        });
      };
      if (self.dirty) { self.say(self.words.notLeft); return; }
      return attempt();
    });
  },

  // / Rename the note open to the title the user wrote, once what it holds is kept. A title that cannot be used, or that another note
  // / has, puts the title back & says why.
  rename: function () {
    var self = this;
    var note = this.open;
    var title = this.elements.title.value.trim();
    if (!note) return this.queue;
    if (title === note.title) { this.elements.title.value = note.title; return this.queue; }
    if (!this.titleIsUsable(title)) { this.say(this.words.titleInvalid); this.elements.title.value = note.title; return this.queue; }
    this.flush();
    return this.then(function () {
      return self.ask({ Op: 'rename', Name: note.name, NewName: title + '.txt' }).then(function (reply) {
        if (reply.Outcome === 'renamed') {
          note.title = title;
          note.name = title + '.txt';
          self.draw();
          self.say(''); }
        else {
          self.sayOutcome(reply.Outcome);
          if (self.open === note) self.elements.title.value = note.title; }
      });
    });
  },

  // / Ask the user whether to move the note open to the trash, in the page itself, & do what they choose.
  confirmDelete: function () {
    if (!this.open) return;
    this.confirming = this.open;
    this.elements.confirm.hidden = false;
    this.elements.confirmNo.focus();
  },

  // / Put away the question about moving a note to the trash, & give the keyboard back to Delete.
  keep: function () {
    this.confirming = null;
    this.elements.confirm.hidden = true;
    this.elements.remove.focus();
  },

  // / Move the note the user chose to the trash, once what it holds is kept, so the trash holds all of it. What it held that could not be
  // / kept goes with it, because the user chose to delete it.
  remove: function () {
    var self = this;
    var note = this.confirming;
    this.confirming = null;
    this.elements.confirm.hidden = true;
    if (!note) return this.queue;
    this.flush();
    return this.then(function () {
      return self.ask({ Op: 'delete', Name: note.name }).then(function (reply) {
        if (reply.Outcome !== 'trashed') { self.sayOutcome(reply.Outcome); return; }
        self.notes = self.notes.filter(function (kept) { return kept !== note; });
        if (self.open === note) {
          self.open = null;
          self.loaded = false;
          self.dirty = false; }
        self.showSheet();
        self.draw();
        self.report();
        self.say(self.words.trashed);
        self.elements.newNote.focus();
      });
    });
  },

  // / Draw the app in the colors, the language & the direction the page around it is drawn in.
  dress: function (hello) {
    var root = document.documentElement;
    var names = { Accent: '--notes-accent', AccentText: '--notes-accent-text', AccentSoft: '--notes-accent-soft', Card: '--notes-surface', CardRaised: '--notes-raised',
      Text: '--notes-text', Muted: '--notes-muted', Line: '--notes-line', Field: '--notes-field', FieldLine: '--notes-field-line' };
    var palette = (hello.Palette && typeof hello.Palette === 'object') ? hello.Palette : {};
    Object.keys(names).forEach(function (name) {
      if (typeof palette[name] === 'string' && (/^#[0-9a-fA-F]{3,8}$/.test(palette[name]) || /^rgba?\([0-9., %]+\)$/.test(palette[name]))) root.style.setProperty(names[name], palette[name]);
    });
    root.style.colorScheme = (hello.Scheme === 'dark') ? 'dark' : 'light';
    root.dir = (hello.Direction === 'rtl') ? 'rtl' : 'ltr';
    if (typeof hello.Language === 'string' && /^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$/.test(hello.Language)) this.language = hello.Language;
  },

  // / Show that Notes has nowhere to keep notes, & why.
  block: function (text) {
    this.elements.notes.hidden = true;
    this.elements.blocked.hidden = false;
    this.elements.blockedText.textContent = text;
  },

  // / List the notes the folder holds, & open the newest.
  load: function () {
    var self = this;
    return this.ask({ Op: 'list' }).then(function (reply) {
      if (reply.Outcome === 'no-storage') { self.block(self.words.problems[reply.StorageProblem] || self.words.problems['no-answer']); return; }
      if (reply.Outcome !== 'listed' || !Array.isArray(reply.Entries)) { self.block(self.words.problems[reply.Outcome] || self.words.outcomes[reply.Outcome] || self.words.outcomes.unavailable); return; }
      self.notes = reply.Entries.filter(function (entry) { return entry.Kind === 'file' && /\.txt$/i.test(entry.Name) && entry.Name.length > 4; })
        .map(function (entry) { return { title: entry.Name.slice(0, -4), name: entry.Name, modified: Number(entry.Modified) || 0, locked: !!entry.Locked }; });
      self.elements.notes.hidden = false;
      self.showSheet();
      self.draw();
      if (self.notes.length > 0) self.select(self.notes[0]);
    });
  },

  // / Begin: listen to the page around the app, bind what the user does, & ask the page who this app is & whether it has storage.
  start: function () {
    var self = this;
    ['notes', 'notesNew', 'notesSearch', 'notesList', 'notesEmpty', 'notesWhere', 'notesPick', 'notesSheet', 'notesTitle', 'notesDelete', 'notesConfirm', 'notesConfirmYes',
      'notesConfirmNo', 'notesBody', 'notesStatus', 'notesBlocked', 'notesBlockedText'].forEach(function (identifier) {
      var name = (identifier === 'notes') ? 'notes' : identifier.charAt(5).toLowerCase() + identifier.slice(6);
      self.elements[name] = document.getElementById(identifier);
    });
    this.elements.newNote = this.elements['new'];
    this.elements.remove = this.elements['delete'];
    window.addEventListener('message', function (event) { self.receive(event); });
    this.elements.newNote.addEventListener('click', function () { self.create(); });
    this.elements.search.addEventListener('input', function () { self.draw(); });
    this.elements.title.addEventListener('change', function () { self.rename(); });
    this.elements.title.addEventListener('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); self.elements.body.focus(); } });
    this.elements.remove.addEventListener('click', function () { self.confirmDelete(); });
    this.elements.confirmYes.addEventListener('click', function () { self.remove(); });
    this.elements.confirmNo.addEventListener('click', function () { self.keep(); });
    this.elements.body.addEventListener('input', function () { self.typed(); });
    document.addEventListener('keydown', function (event) {
      if ((event.ctrlKey || event.metaKey) && (event.key === 's' || event.key === 'S')) { event.preventDefault(); self.flush(); }
      if (event.key === 'Escape' && !self.elements.confirm.hidden) self.keep();
    });
    window.addEventListener('pagehide', function () { self.flush(); });
    this.ask({ Op: 'hello' }).then(function (hello) {
      if (hello.Outcome !== 'hello') { self.block(self.words.noAnswer); return; }
      self.dress(hello);
      if (!hello.Storage) { self.block(self.words.problems[hello.StorageProblem] || self.words.problems['no-answer']); return; }
      if (typeof hello.Library === 'string' && typeof hello.Folder === 'string' && hello.Library !== '') {
        self.elements.where.textContent = self.words.kept.replace('%1', hello.Library).replace('%2', hello.Folder);
        self.elements.where.hidden = false; }
      self.load();
    });
  }
};

Notes.start();
// / <3 Open-Source
// / -----------------------------------------------------------------------------------
