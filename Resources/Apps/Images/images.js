// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / Images, Copyright on 12/21/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / FILE INFORMATION ...
// / v1.0.0.
// / Images, an app of HRCloud3's, from HRCloud3 v1.1.6. It shows the one picture its user opened it with from the Files page. It runs in a
// / sandboxed frame as a page of no site, & asks the page around it for the picture, by the messages Documentation/ABOUT_APPS.txt
// / describes, so it never holds a key, never names a file & never reaches the server itself. It reads the picture & changes nothing.
// / The picture is handed over whole, as its bytes, & shown from a copy in the frame's own memory, which is let go when the frame is left.
// / It opens fitted to the window, or at its own size where that is smaller, & may be zoomed with the buttons, the keys, the wheel or a
// / double click, moved by dragging or with the arrow keys once it is larger than the window, & turned a quarter at a time. Turning it
// / changes how it is shown & never the file.
// / The page hands it the colors it is drawn in, the language & which way it reads, & it is drawn to match. Its words are English.
// / Opened without a picture, as from the App Launcher, it says how to open one. Where a picture cannot be shown it says why. Every name
// / is put on the page as text & never as markup.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

var Images = {
  bridge: { next: 1, waiting: {} },
  elements: {},
  address: '',
  name: '',
  kind: '',
  bytes: 0,
  natural: { width: 0, height: 0 },
  scale: 1,
  fitting: true,
  turn: 0,
  pan: { x: 0, y: 0 },
  drag: null,
  language: 'en',
  leastScale: 0.02,
  mostScale: 32,
  types: { png: 'image/png', jpg: 'image/jpeg', jpeg: 'image/jpeg', gif: 'image/gif', webp: 'image/webp', avif: 'image/avif', bmp: 'image/bmp', svg: 'image/svg+xml', ico: 'image/x-icon' },
  words: {
    noAnswer: 'The page around Images did not answer. Reload it to try again.',
    nothingOpen: 'Images shows a picture you keep.',
    nothingOpenNote: 'Open Files, then choose a picture, and it opens here.',
    cannotShow: 'This browser cannot show this picture.',
    cannotShowNote: 'It may be damaged, or of a kind this browser does not show. You can still download it from Files.',
    zoomed: '{percent}%',
    sizeUnits: ['B', 'KB', 'MB', 'GB'],
    outcomes: {
      'not-permitted': 'Images was not given a picture to open.',
      'nothing-open': 'Images was not given a picture to open.',
      'signed-out': 'You have been signed out. Sign in, then open the picture again from Files.',
      'too-large': 'This picture is too large to open here. You can still download it from Files.',
      'missing': 'This picture is not there any more. It may have been moved, renamed or deleted.',
      'locked': 'This picture is locked, because your password was reset. Enter your recovery key in Settings to unlock it.',
      'sign-in-again': 'Sign out and sign in again to open this picture.',
      'busy': 'Too much is being opened at once. Reload the page to try again.',
      'no-answer': 'The server did not answer. Reload the page to try again.',
      'unavailable': 'This picture could not be opened right now.'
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
    var names = { Accent: '--images-accent', AccentText: '--images-accent-text', AccentSoft: '--images-accent-soft', Card: '--images-surface', CardRaised: '--images-raised',
      Text: '--images-text', Muted: '--images-muted', Line: '--images-line', Field: '--images-field', FieldLine: '--images-field-line' };
    var palette = (hello.Palette && typeof hello.Palette === 'object') ? hello.Palette : {};
    Object.keys(names).forEach(function (name) {
      if (typeof palette[name] === 'string' && (/^#[0-9a-fA-F]{3,8}$/.test(palette[name]) || /^rgba?\([0-9., %]+\)$/.test(palette[name]))) root.style.setProperty(names[name], palette[name]);
    });
    root.style.colorScheme = (hello.Scheme === 'dark') ? 'dark' : 'light';
    root.classList.toggle('images-dark', hello.Scheme === 'dark');
    root.dir = (hello.Direction === 'rtl') ? 'rtl' : 'ltr';
    if (typeof hello.Language === 'string' && /^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$/.test(hello.Language)) this.language = hello.Language;
  },

  // / Show that there is no picture to show, & why.
  block: function (text, note) {
    this.elements.images.hidden = true;
    this.elements.blocked.hidden = false;
    this.elements.blockedText.textContent = text;
    this.elements.blockedNote.textContent = note || '';
    this.elements.blockedNote.hidden = !note;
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

  // / Say what the picture is: how wide & how tall, how large, & what kind of file.
  describe: function () {
    var facts = [];
    if (this.natural.width > 0 && this.natural.height > 0) facts.push(this.number(this.natural.width) + ' \u00d7 ' + this.number(this.natural.height));
    facts.push(this.size(this.bytes));
    facts.push(this.kind.toUpperCase());
    this.elements.facts.textContent = facts.join(' \u00b7 ');
  },

  // / The size of the window the picture is shown in.
  stage: function () {
    var box = this.elements.stage.getBoundingClientRect();
    return { width: Math.max(1, box.width), height: Math.max(1, box.height) };
  },

  // / The size the picture is shown at before it is zoomed, as it is turned.
  shown: function () {
    var turned = (this.turn % 2 === 1);
    return { width: turned ? this.natural.height : this.natural.width, height: turned ? this.natural.width : this.natural.height };
  },

  // / The zoom that fits the whole picture in the window, with a little room around it, & never more than its own size.
  fitScale: function () {
    var stage = this.stage();
    var shown = this.shown();
    var room = Math.min(24, stage.width / 10, stage.height / 10);
    var scale = Math.min(1, (stage.width - room) / Math.max(1, shown.width), (stage.height - room) / Math.max(1, shown.height));
    return Math.max(this.leastScale, scale);
  },

  // / Keep the picture from being moved further than its edges reach the window's.
  clampPan: function () {
    var stage = this.stage();
    var shown = this.shown();
    var reachX = Math.max(0, (shown.width * this.scale - stage.width) / 2);
    var reachY = Math.max(0, (shown.height * this.scale - stage.height) / 2);
    this.pan.x = Math.min(reachX, Math.max(-reachX, this.pan.x));
    this.pan.y = Math.min(reachY, Math.max(-reachY, this.pan.y));
    return reachX > 0 || reachY > 0;
  },

  // / Show the picture as it is zoomed, moved & turned now, & set the tools to match.
  draw: function (easing) {
    var picture = this.elements.picture;
    var canMove = this.clampPan();
    picture.classList.toggle('images-easing', !!easing);
    picture.classList.toggle('images-sharp', this.scale >= 3);
    picture.style.width = this.natural.width + 'px';
    picture.style.height = this.natural.height + 'px';
    picture.style.transform = 'translate(-50%, -50%) translate(' + this.pan.x + 'px, ' + this.pan.y + 'px) rotate(' + (this.turn * 90) + 'deg) scale(' + this.scale + ')';
    this.elements.stage.classList.toggle('images-can-move', canMove);
    this.elements.zoom.textContent = this.words.zoomed.replace('{percent}', this.number(this.scale * 100));
    this.elements.zoomIn.disabled = (this.scale >= this.mostScale);
    this.elements.zoomOut.disabled = (this.scale <= this.leastScale);
    this.elements.fit.setAttribute('aria-pressed', this.fitting ? 'true' : 'false');
  },

  // / Fit the picture to the window, in the middle of it.
  fit: function (easing) {
    this.fitting = true;
    this.scale = this.fitScale();
    this.pan = { x: 0, y: 0 };
    this.draw(easing);
  },

  // / Zoom to a scale, keeping the point given where it is in the window, or the middle where none is given.
  zoomTo: function (scale, focus, easing) {
    var next = Math.min(this.mostScale, Math.max(this.leastScale, scale));
    var ratio = next / this.scale;
    var point = focus || { x: 0, y: 0 };
    this.pan.x = point.x - (point.x - this.pan.x) * ratio;
    this.pan.y = point.y - (point.y - this.pan.y) * ratio;
    this.scale = next;
    this.fitting = false;
    this.draw(easing);
  },

  // / Where an event happened, from the middle of the window.
  pointFrom: function (event) {
    var box = this.elements.stage.getBoundingClientRect();
    return { x: event.clientX - box.left - box.width / 2, y: event.clientY - box.top - box.height / 2 };
  },

  // / Turn the picture a quarter to the right, as it is shown.
  rotate: function () {
    this.turn = (this.turn + 1) % 4;
    if (this.fitting) this.fit(true);
    else this.draw(true);
  },

  // / Move the picture, as the arrow keys & dragging do.
  move: function (byX, byY) {
    this.pan.x += byX;
    this.pan.y += byY;
    this.draw(false);
  },

  // / Do what a key asks, unless a key that changes it was held with it, or a button has the keyboard & the key is one it uses.
  key: function (event) {
    var step = event.shiftKey ? 160 : 40;
    if (event.ctrlKey || event.metaKey || event.altKey || this.natural.width === 0) return;
    if (event.key === '+' || event.key === '=') this.zoomTo(this.scale * 1.25, null, true);
    else if (event.key === '-' || event.key === '_') this.zoomTo(this.scale / 1.25, null, true);
    else if (event.key === '0') this.fit(true);
    else if (event.key === '1') this.zoomTo(1, null, true);
    else if (event.key === 'r' || event.key === 'R') this.rotate();
    else if (event.key === 'ArrowLeft') this.move(step, 0);
    else if (event.key === 'ArrowRight') this.move(-step, 0);
    else if (event.key === 'ArrowUp') this.move(0, step);
    else if (event.key === 'ArrowDown') this.move(0, -step);
    else return;
    event.preventDefault();
  },

  // / Bind dragging, the wheel & a double click to the window the picture is shown in.
  bindStage: function () {
    var self = this;
    var stage = this.elements.stage;
    stage.addEventListener('wheel', function (event) {
      if (self.natural.width === 0) return;
      event.preventDefault();
      self.zoomTo(self.scale * Math.exp(-Math.max(-300, Math.min(300, event.deltaY)) * 0.0015), self.pointFrom(event), false);
    }, { passive: false });
    stage.addEventListener('dblclick', function (event) {
      if (self.natural.width === 0) return;
      if (self.fitting && self.fitScale() < 1) self.zoomTo(1, self.pointFrom(event), true);
      else self.fit(true);
    });
    stage.addEventListener('pointerdown', function (event) {
      if (event.button !== 0 || !stage.classList.contains('images-can-move')) return;
      self.drag = { id: event.pointerId, x: event.clientX, y: event.clientY };
      stage.setPointerCapture(event.pointerId);
      stage.classList.add('images-moving');
    });
    stage.addEventListener('pointermove', function (event) {
      if (!self.drag || self.drag.id !== event.pointerId) return;
      self.move(event.clientX - self.drag.x, event.clientY - self.drag.y);
      self.drag.x = event.clientX;
      self.drag.y = event.clientY;
    });
    ['pointerup', 'pointercancel'].forEach(function (name) {
      stage.addEventListener(name, function (event) {
        if (!self.drag || self.drag.id !== event.pointerId) return;
        self.drag = null;
        stage.classList.remove('images-moving');
      });
    });
  },

  // / Show the picture once the browser has read it, fitted to the window, or say it cannot be shown.
  show: function (blob) {
    var self = this;
    var picture = this.elements.picture;
    this.address = URL.createObjectURL(blob);
    picture.addEventListener('load', function () {
      self.natural = { width: picture.naturalWidth || 512, height: picture.naturalHeight || 512 };
      picture.alt = self.name;
      picture.hidden = false;
      self.elements.loading.hidden = true;
      self.describe();
      self.fit(false);
      self.elements.stage.focus();
    }, { once: true });
    picture.addEventListener('error', function () { self.block(self.words.cannotShow, self.words.cannotShowNote); }, { once: true });
    picture.src = this.address;
  },

  // / Ask for the picture the app was opened with, & show it, or say why it cannot be.
  open: function () {
    var self = this;
    return this.ask({ Op: 'open' }, 660000).then(function (reply) {
      var blob;
      if (reply.Outcome !== 'opened' || !(reply.Bytes instanceof ArrayBuffer)) { self.block(self.words.outcomes[reply.Outcome] || self.words.outcomes.unavailable); return; }
      self.bytes = Number(reply.Size) || reply.Bytes.byteLength;
      self.describe();
      blob = new Blob([reply.Bytes], { type: self.types[self.kind] || '' });
      reply.Bytes = null;
      self.show(blob);
    });
  },

  // / Begin: listen to the page around the app, bind what the user does, & ask the page who this app is & which picture it was opened with.
  start: function () {
    var self = this;
    ['images', 'imagesName', 'imagesFacts', 'imagesZoomOut', 'imagesZoom', 'imagesZoomIn', 'imagesFit', 'imagesActual', 'imagesRotate', 'imagesStage', 'imagesLoading',
      'imagesBlocked', 'imagesBlockedText', 'imagesBlockedNote'].forEach(function (identifier) {
      var name = (identifier === 'images') ? 'images' : identifier.charAt(6).toLowerCase() + identifier.slice(7);
      self.elements[name] = document.getElementById(identifier);
    });
    // / The picture is made here, & given its address once it is read, because a picture with no address is not one a page may hold.
    this.elements.picture = document.createElement('img');
    this.elements.picture.className = 'images-picture';
    this.elements.picture.id = 'imagesPicture';
    this.elements.picture.alt = '';
    this.elements.picture.draggable = false;
    this.elements.picture.hidden = true;
    this.elements.stage.insertBefore(this.elements.picture, this.elements.loading);
    window.addEventListener('message', function (event) { self.receive(event); });
    this.elements.zoomIn.addEventListener('click', function () { self.zoomTo(self.scale * 1.25, null, true); });
    this.elements.zoomOut.addEventListener('click', function () { self.zoomTo(self.scale / 1.25, null, true); });
    this.elements.fit.addEventListener('click', function () { self.fit(true); });
    this.elements.actual.addEventListener('click', function () { self.zoomTo(1, null, true); });
    this.elements.rotate.addEventListener('click', function () { self.rotate(); });
    document.addEventListener('keydown', function (event) { self.key(event); });
    window.addEventListener('resize', function () { if (self.natural.width === 0) return; if (self.fitting) self.fit(false); else self.draw(false); });
    window.addEventListener('pagehide', function () { if (self.address) URL.revokeObjectURL(self.address); });
    this.bindStage();
    this.ask({ Op: 'hello' }).then(function (hello) {
      if (hello.Outcome !== 'hello') { self.block(self.words.noAnswer); return; }
      self.dress(hello);
      if (!hello.Opened || typeof hello.Opened.Name !== 'string' || typeof hello.Opened.Kind !== 'string') { self.block(self.words.nothingOpen, self.words.nothingOpenNote); return; }
      self.name = hello.Opened.Name;
      self.kind = hello.Opened.Kind;
      self.elements.name.textContent = self.name;
      self.elements.name.title = self.name;
      self.elements.images.hidden = false;
      self.open();
    });
  }
};

Images.start();
// / <3 Open-Source
// / -----------------------------------------------------------------------------------
