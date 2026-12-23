// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / Music, Copyright on 12/21/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / FILE INFORMATION ...
// / v1.0.0.
// / Music, an app of HRCloud3's, from HRCloud3 v1.1.6. It plays the one song or sound its user opened it with from the Files page. It
// / runs in a sandboxed frame as a page of no site, & asks the page around it for the file, by the messages Documentation/ABOUT_APPS.txt
// / describes, so it never holds a key, never names a file & never reaches the server itself. It reads the file & changes nothing.
// / The file is handed over whole, as its bytes, & played from a copy in the frame's own memory, which is let go when the frame is left.
// / It starts playing once it can, where the browser lets a page start sound by itself, & waits for Play where it does not. It can be
// / played & paused, moved to any point, turned up, down or off & played again & again, with the buttons or the keys: Space or K plays &
// / pauses, the arrows go back & forward five seconds & turn it up & down, M mutes & L repeats.
// / The page hands it the colors it is drawn in, the language & which way it reads, & it is drawn to match. Its words are English.
// / Opened without a file, as from the App Launcher, it says how to open one. Where a file cannot be played it says why. Every name is put
// / on the page as text & never as markup.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

var Music = {
  bridge: { next: 1, waiting: {} },
  elements: {},
  address: '',
  name: '',
  kind: '',
  bytes: 0,
  seeking: false,
  language: 'en',
  types: { mp3: 'audio/mpeg', m4a: 'audio/mp4', aac: 'audio/aac', ogg: 'audio/ogg', oga: 'audio/ogg', opus: 'audio/ogg', wav: 'audio/wav', flac: 'audio/flac', weba: 'audio/webm' },
  words: {
    noAnswer: 'The page around Music did not answer. Reload it to try again.',
    nothingOpen: 'Music plays the songs and sounds you keep.',
    nothingOpenNote: 'Open Files, then choose a song, and it plays here.',
    cannotPlay: 'This browser cannot play this file.',
    cannotPlayNote: 'It may be damaged, or of a kind this browser does not play. You can still download it from Files.',
    mayNotPlay: 'This browser may not play {kind} files. Music will try.',
    opening: 'Opening\u2026',
    pressPlay: 'Press Play to listen.',
    playing: 'Playing.',
    paused: 'Paused.',
    ended: 'Finished.',
    play: 'Play',
    pause: 'Pause',
    sizeUnits: ['B', 'KB', 'MB', 'GB'],
    outcomes: {
      'not-permitted': 'Music was not given a file to play.',
      'nothing-open': 'Music was not given a file to play.',
      'signed-out': 'You have been signed out. Sign in, then open the file again from Files.',
      'too-large': 'This file is too large to open here. You can still download it from Files.',
      'missing': 'This file is not there any more. It may have been moved, renamed or deleted.',
      'locked': 'This file is locked, because your password was reset. Enter your recovery key in Settings to unlock it.',
      'sign-in-again': 'Sign out and sign in again to open this file.',
      'busy': 'Too much is being opened at once. Reload the page to try again.',
      'no-answer': 'The server did not answer. Reload the page to try again.',
      'unavailable': 'This file could not be opened right now.'
    }
  },

  // / Ask the page around the app for something, & hand back its answer. One the page never gives is answered no-answer after the time
  // / given, or two minutes.
  ask: function (message, waitFor) {
    var self = this;
    return new Promise(function (resolve) {
      var identifier = self.bridge.next++;
      var timer = setTimeout(function () {
        if (!self.bridge.waiting[identifier]) return;
        delete self.bridge.waiting[identifier];
        resolve({ Outcome: 'no-answer' });
      }, waitFor || 130000);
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

  // / Draw the app in the colors, the language & the direction the page around it is drawn in.
  dress: function (hello) {
    var root = document.documentElement;
    var names = { Accent: '--music-accent', AccentText: '--music-accent-text', AccentSoft: '--music-accent-soft', Card: '--music-surface', CardRaised: '--music-raised',
      Text: '--music-text', Muted: '--music-muted', Line: '--music-line', Field: '--music-field', FieldLine: '--music-field-line' };
    var palette = (hello.Palette && typeof hello.Palette === 'object') ? hello.Palette : {};
    Object.keys(names).forEach(function (name) {
      if (typeof palette[name] === 'string' && (/^#[0-9a-fA-F]{3,8}$/.test(palette[name]) || /^rgba?\([0-9., %]+\)$/.test(palette[name]))) root.style.setProperty(names[name], palette[name]);
    });
    root.style.colorScheme = (hello.Scheme === 'dark') ? 'dark' : 'light';
    root.dir = (hello.Direction === 'rtl') ? 'rtl' : 'ltr';
    if (typeof hello.Language === 'string' && /^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$/.test(hello.Language)) this.language = hello.Language;
  },

  // / Show that there is nothing to play, & why.
  block: function (text, note) {
    this.elements.music.hidden = true;
    this.elements.blocked.hidden = false;
    this.elements.blockedText.textContent = text;
    this.elements.blockedNote.textContent = note || '';
    this.elements.blockedNote.hidden = !note;
  },

  // / Say something in the status line, which a screen reader reads.
  say: function (text) {
    this.elements.status.textContent = text || '';
  },

  // / A number as the page's language writes it.
  number: function (value, digits) {
    try { return Number(value).toLocaleString(this.language, { maximumFractionDigits: digits || 0 }); }
    catch (thrown) { return String(Math.round(value)); }
  },

  // / A number of bytes as a person reads them.
  size: function (bytes) {
    var value = Number(bytes) || 0;
    var unit = 0;
    while (value >= 1024 && unit < this.words.sizeUnits.length - 1) { value = value / 1024; unit++; }
    return this.number(value, unit === 0 ? 0 : 1) + ' ' + this.words.sizeUnits[unit];
  },

  // / A length of time, in seconds, as minutes & seconds, & hours where it runs that long.
  clock: function (seconds) {
    var whole = Math.max(0, Math.floor(Number(seconds) || 0));
    var hours = Math.floor(whole / 3600);
    var minutes = Math.floor((whole % 3600) / 60);
    var left = ('0' + (whole % 60)).slice(-2);
    return (hours > 0) ? hours + ':' + ('0' + minutes).slice(-2) + ':' + left : minutes + ':' + left;
  },

  // / Whether the file says how long it is, which a stream may not.
  timed: function () {
    var length = this.elements.audio.duration;
    return typeof length === 'number' && isFinite(length) && length > 0;
  },

  // / Say what the file is: what kind, how large & how long.
  describe: function () {
    var facts = [this.kind.toUpperCase(), this.size(this.bytes)];
    if (this.timed()) facts.push(this.clock(this.elements.audio.duration));
    this.elements.facts.textContent = facts.join(' \u00b7 ');
  },

  // / Show where it is playing, & how much is left, unless the user is moving it.
  drawTime: function () {
    var audio = this.elements.audio;
    if (this.seeking) return;
    this.elements.elapsed.textContent = this.clock(audio.currentTime);
    if (this.timed()) {
      this.elements.seek.value = String(audio.currentTime);
      this.elements.left.textContent = '\u2212' + this.clock(audio.duration - audio.currentTime);
      this.elements.seek.setAttribute('aria-valuetext', this.clock(audio.currentTime) + ' / ' + this.clock(audio.duration));
    }
  },

  // / Set the play button to what pressing it does now.
  drawPlaying: function () {
    var playing = !this.elements.audio.paused && !this.elements.audio.ended;
    this.elements.card.classList.toggle('music-playing', playing);
    this.elements.play.setAttribute('aria-label', playing ? this.words.pause : this.words.play);
    this.elements.play.title = (playing ? this.words.pause : this.words.play) + ' (Space)';
  },

  // / Set the volume tools to what the player has.
  drawVolume: function () {
    var audio = this.elements.audio;
    this.elements.mute.setAttribute('aria-pressed', audio.muted ? 'true' : 'false');
    this.elements.volume.value = String(audio.muted ? 0 : audio.volume);
    this.elements.loop.setAttribute('aria-pressed', audio.loop ? 'true' : 'false');
  },

  // / Play, & say Press Play where the browser does not let a page start sound by itself.
  play: function () {
    var self = this;
    var started = this.elements.audio.play();
    if (started && typeof started.catch === 'function') started.catch(function () { self.drawPlaying(); self.say(self.words.pressPlay); });
  },

  // / Play where it is paused, & pause where it plays.
  toggle: function () {
    if (this.elements.play.disabled) return;
    if (this.elements.audio.paused || this.elements.audio.ended) this.play();
    else this.elements.audio.pause();
  },

  // / Move to a point, by seconds from where it is, within the file.
  skip: function (seconds) {
    var audio = this.elements.audio;
    if (!this.timed()) return;
    audio.currentTime = Math.min(audio.duration, Math.max(0, audio.currentTime + seconds));
    this.drawTime();
  },

  // / Turn it up or down, & unmute it where it is turned up.
  turn: function (by) {
    var audio = this.elements.audio;
    audio.volume = Math.min(1, Math.max(0, Math.round((audio.volume + by) * 100) / 100));
    if (by > 0) audio.muted = false;
    this.drawVolume();
  },

  // / Do what a key asks, unless a key that changes it was held with it, or the control that has the keyboard uses it itself.
  key: function (event) {
    var target = event.target;
    var onButton = !!(target && target.tagName === 'BUTTON');
    var onRange = !!(target && target.tagName === 'INPUT');
    if (event.ctrlKey || event.metaKey || event.altKey || this.elements.play.disabled) return;
    if ((event.key === ' ' && !onButton && !onRange) || event.key === 'k' || event.key === 'K') this.toggle();
    else if (event.key === 'ArrowLeft' && !onRange) this.skip(-5);
    else if (event.key === 'ArrowRight' && !onRange) this.skip(5);
    else if (event.key === 'ArrowUp' && !onRange) this.turn(0.05);
    else if (event.key === 'ArrowDown' && !onRange) this.turn(-0.05);
    else if (event.key === 'm' || event.key === 'M') { this.elements.audio.muted = !this.elements.audio.muted; this.drawVolume(); }
    else if (event.key === 'l' || event.key === 'L') { this.elements.audio.loop = !this.elements.audio.loop; this.drawVolume(); }
    else return;
    event.preventDefault();
  },

  // / Bind the player's own events to the page.
  bindAudio: function () {
    var self = this;
    var audio = this.elements.audio;
    audio.addEventListener('loadedmetadata', function () {
      var timed = self.timed();
      self.elements.seek.max = timed ? String(audio.duration) : '0';
      self.elements.seek.disabled = !timed;
      self.elements.back.disabled = !timed;
      self.elements.forward.disabled = !timed;
      self.elements.play.disabled = false;
      self.describe();
      self.drawTime();
      self.say('');
      self.play();
    });
    audio.addEventListener('timeupdate', function () { self.drawTime(); });
    audio.addEventListener('durationchange', function () { if (self.timed()) { self.elements.seek.max = String(audio.duration); self.elements.seek.disabled = false; self.describe(); } });
    audio.addEventListener('play', function () { self.drawPlaying(); self.say(self.words.playing); });
    audio.addEventListener('pause', function () { self.drawPlaying(); if (!audio.ended) self.say(self.words.paused); });
    audio.addEventListener('ended', function () { self.drawPlaying(); self.drawTime(); self.say(self.words.ended); });
    audio.addEventListener('volumechange', function () { self.drawVolume(); });
    audio.addEventListener('error', function () { self.block(self.words.cannotPlay, self.words.cannotPlayNote); });
  },

  // / Bind the buttons, the sliders & the keys.
  bindTools: function () {
    var self = this;
    var seek = this.elements.seek;
    this.elements.play.addEventListener('click', function () { self.toggle(); });
    this.elements.back.addEventListener('click', function () { self.skip(-10); });
    this.elements.forward.addEventListener('click', function () { self.skip(10); });
    this.elements.mute.addEventListener('click', function () { self.elements.audio.muted = !self.elements.audio.muted; self.drawVolume(); });
    this.elements.loop.addEventListener('click', function () { self.elements.audio.loop = !self.elements.audio.loop; self.drawVolume(); });
    this.elements.volume.addEventListener('input', function () {
      self.elements.audio.volume = Number(self.elements.volume.value);
      self.elements.audio.muted = (Number(self.elements.volume.value) === 0);
    });
    // / Moving the slider shows where it would play from, & it plays from there once it is let go.
    seek.addEventListener('input', function () {
      self.seeking = true;
      self.elements.elapsed.textContent = self.clock(Number(seek.value));
    });
    seek.addEventListener('change', function () {
      self.seeking = false;
      if (self.timed()) self.elements.audio.currentTime = Number(seek.value);
      self.drawTime();
    });
    document.addEventListener('keydown', function (event) { self.key(event); });
  },

  // / Ask for the file the app was opened with, & play it, or say why it cannot be.
  open: function () {
    var self = this;
    var type = this.types[this.kind] || '';
    if (type !== '' && this.elements.audio.canPlayType(type) === '') this.say(this.words.mayNotPlay.replace('{kind}', this.kind.toUpperCase()));
    return this.ask({ Op: 'open' }, 660000).then(function (reply) {
      var blob;
      if (reply.Outcome !== 'opened' || !(reply.Bytes instanceof ArrayBuffer)) { self.block(self.words.outcomes[reply.Outcome] || self.words.outcomes.unavailable); return; }
      self.bytes = Number(reply.Size) || reply.Bytes.byteLength;
      self.describe();
      blob = new Blob([reply.Bytes], { type: type });
      reply.Bytes = null;
      self.address = URL.createObjectURL(blob);
      self.elements.audio.src = self.address;
    });
  },

  // / Begin: listen to the page around the app, bind what the user does, & ask the page who this app is & which file it was opened with.
  start: function () {
    var self = this;
    ['music', 'musicCard', 'musicTitle', 'musicFacts', 'musicElapsed', 'musicSeek', 'musicLeft', 'musicBack', 'musicPlay', 'musicForward', 'musicMute', 'musicVolume', 'musicLoop',
      'musicStatus', 'musicAudio', 'musicBlocked', 'musicBlockedText', 'musicBlockedNote'].forEach(function (identifier) {
      var name = (identifier === 'music') ? 'music' : identifier.charAt(5).toLowerCase() + identifier.slice(6);
      self.elements[name] = document.getElementById(identifier);
    });
    window.addEventListener('message', function (event) { self.receive(event); });
    window.addEventListener('pagehide', function () { if (self.address) URL.revokeObjectURL(self.address); });
    this.bindAudio();
    this.bindTools();
    this.ask({ Op: 'hello' }).then(function (hello) {
      var dot;
      if (hello.Outcome !== 'hello') { self.block(self.words.noAnswer); return; }
      self.dress(hello);
      if (!hello.Opened || typeof hello.Opened.Name !== 'string' || typeof hello.Opened.Kind !== 'string') { self.block(self.words.nothingOpen, self.words.nothingOpenNote); return; }
      self.name = hello.Opened.Name;
      self.kind = hello.Opened.Kind;
      dot = self.name.lastIndexOf('.');
      self.elements.title.textContent = (dot > 0) ? self.name.slice(0, dot) : self.name;
      self.elements.title.title = self.name;
      self.elements.music.hidden = false;
      self.say(self.words.opening);
      self.open();
    });
  }
};

Music.start();
// / <3 Open-Source
// / -----------------------------------------------------------------------------------
