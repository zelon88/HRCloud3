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
// / The page's half of signing in. The server's half is the Engine's Authentication Core.
// / It was taken from HRConvert2 v4.3.4's HRC2-SignIn.js, with its names changed & its endpoint & window.name prefix handed in by the
// / page rather than written here. Saving how long files are kept moved to HRC3-Functions.js, with the rest of the settings page.
// / See ENGINE_RECONCILIATION_HRCLOUD3.txt, which proposes this half becomes the Engine's.
// / A signed in page holds a key in its memory & in window.name, & nowhere a browser keeps for a site, so no cookie is ever set.
// / window.name belongs to the tab. It is never sent to a server, it survives a reload & a link followed in the same tab, & it goes
// / when the tab closes. A browser clears it when the tab goes to another site or comes from one, because every page asks for a browsing
// / context of its own with Cross-Origin-Opener-Policy, which a browser enforces over HTTPS & on localhost. Where it is not enforced, a
// / page of another site could name the tab before sending it here, so a key the tab kept is taken up only as tabIsTrusted() says.
// / The key rides on every request the page sends to its own endpoint, & is traded for a new one on a timer, which spends it.
// / The timer runs in a worker where the browser has them, because a browser slows a hidden tab's own timers to once a minute.
// / A page that loads without being signed in, with a key in window.name, trades it & loads again signed in. That is a reload.
// / Every string the user reads is handed in by the page, because this file is static & cannot read a language pack.
// / From v1.1.0 a form whose account must agree to this server's terms of service & privacy policy shows what engineGui.php drew for
// / it, with the hash the Engine answered, & keeps the password typed into it, so ticking the box & sending it again is all that is left.
// / A box that is not ticked is never sent.
// / From v1.1.3 a page it goes to carries the interface, the language & the color in use, as HRC3-Functions.js carries them, where it
// / is not told which, because a visitor's settings page keeps them in the tab without drawing a page again.
// / From v1.1.4 signing out waits for a trade of the key under way, & begins none once it is sent, so the sign in it ends is the one the
// / tab holds. So does an account action the settings page sends, until it is answered, as changeKeys() says.
// / From v1.1.5 a trade is sent with a number of its own, & a trade that met no answer is asked again with the same key & the same number,
// / which the Engine's Authentication Core answers with the key it answered the first with, as HRConvert2 v4.4.7's HRC2-SignIn.js does.
// / A trade whose answer was lost, to the network or to a page left during it, ended the sign in with the warning that somebody else
// / may have held a copy of the key.
// / From v1.1.5 an upload is sent with a pass the Engine gives for it, which signs it in however long it takes, & which keeps the keys the
// / sign in keeps, so it can be sealed at the user level. A long upload was judged by a key traded & spent while it was sent, & refused.
// / From v1.1.6 a page being left begins no trade, however it is left, as leave() says. A page goes on running after a reload or an
// / address begins, until the next one arrives, & a browser hands the next one what the tab held as the first was left. So a trade begun
// / between the two spent the key the next page found, & ended the sign in as a copied key does.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

var HRC3SignIn = {
  endpoint: 'cloudCore.php',
  prefix: 'HRC3-SIGNIN:',
  key: '',
  life: 30,
  interval: 6,
  signedIn: false,
  waiting: null,
  leaving: false,
  staying: null,
  made: 0,
  changing: 0,
  pending: '',
  ticker: null,
  worker: null,
  hooked: false,
  tokens: { Token1: '', Token2: '' },
  onOutcome: null,

  // / Read the key a page before this one left in the tab, or an empty string. A revival marker rides beside it, & from v1.1.5 the
  // / number of a trade that was under way when the page was left.
  stored: function () {
    var held = String(window.name || '');
    var found = held.indexOf(this.prefix) === 0 ? held.substring(this.prefix.length) : '';
    return /^[a-f0-9]{96}(:R)?(:T[a-f0-9]{32})?$/.test(found) ? found : '';
  },

  // / Say whether a key the tab kept may be taken up. On a secure page a browser enforcing Cross-Origin-Opener-Policy has cleared any name
  // / a page of another site gave the tab, so it may. Over plain HTTP it is taken up only on a reload, on back or forward, or on a page
  // / reached from one of this site's own pages, & never in a tab that came from a page of another site or that such a page still holds.
  tabIsTrusted: function () {
    var kind = '';
    var entries = null;
    var cameFrom = document.createElement('a');
    var held = true;
    if (window.isSecureContext) return true;
    try { held = !!window.opener; } catch (thrown) { held = true; }
    try { entries = (window.performance && typeof window.performance.getEntriesByType === 'function') ? window.performance.getEntriesByType('navigation') : null; } catch (thrown) { entries = null; }
    if (entries && entries.length) kind = String(entries[0].type || '');
    else if (window.performance && window.performance.navigation) kind = (window.performance.navigation.type === 1) ? 'reload' : ((window.performance.navigation.type === 2) ? 'back_forward' : 'navigate');
    if (document.referrer) {
      cameFrom.href = document.referrer;
      return cameFrom.host === window.location.host;
    }
    return !held && (kind === 'reload' || kind === 'back_forward');
  },

  // / Keep the key in memory & in the tab, or forget it in both.
  // / From v1.1.5 the number of a trade under way rides beside the key in the tab until the trade is answered, so a page left during it
  // / asks again with the same number. A number belongs to the key it was made for, & goes with it.
  // / From v1.1.6 when the key came is kept as well, & a page being left when a new one comes is held to the new key's life.
  keep: function (key, reviving) {
    var isNew = ((key || '') !== this.key);
    if (isNew) { this.pending = ''; this.made = Date.now(); }
    this.key = key || '';
    try { window.name = this.key ? this.prefix + this.key + (reviving ? ':R' : '') + (this.pending ? ':T' + this.pending : '') : ''; }
    catch (thrown) { /* A tab that refuses window.name loses its key on a reload, & nothing else. */ }
    if (isNew && this.leaving) this.leave();
  },

  // / Begin no trade while this page is being left, from v1.1.6. The page that comes next finds the key this tab held as this one was left,
  // / & trades it, so this one must not have spent it meanwhile. A browser says a page is being left & never that it was not, because the
  // / user may stay, or what was asked for may be a download. So the hold lasts until the key has one interval left to live, & the page
  // / trades then where it is still here, & goes on as before. A trade under way as the page is left is asked again by the next page.
  leave: function () {
    var self = this;
    if (this.staying) clearTimeout(this.staying);
    this.staying = null;
    this.leaving = (this.key !== '');
    if (this.leaving) this.staying = setTimeout(function () { self.exchange(null); }, Math.max(0, this.heldUntil() - Date.now()) + 100);
  },

  // / When a page being left trades its key after all, from v1.1.6, which is one interval before the key's life is over.
  heldUntil: function () {
    return this.made + (this.life - this.interval) * 1000;
  },

  // / Make the number a trade is sent with, from v1.1.5: 32 hexadecimal digits from the browser's own source of randomness, or an empty
  // / string where it has none, & the trade is sent without one, as it was before.
  nonce: function () {
    var bytes = null;
    var made = '';
    var index = 0;
    try { bytes = window.crypto.getRandomValues(new Uint8Array(16)); } catch (thrown) { bytes = null; }
    if (!bytes) return '';
    for (index = 0; index < bytes.length; index++) made += ('0' + bytes[index].toString(16)).slice(-2);
    return made;
  },

  // / Say whether a request goes to this page's own endpoint, which is the only place the key is ever sent.
  ownsAddress: function (address) {
    var resolver = document.createElement('a');
    var name = '/' + String(this.endpoint).split('?')[0].split('/').pop();
    resolver.href = String(address || '');
    return resolver.host === window.location.host && resolver.pathname.slice(-name.length) === name;
  },

  // / Find the line of JSON an answer carries under SignIn.
  readReply: function (replyText) {
    var lines = String(replyText || '').split(/\r?\n/);
    var index, parsed;
    for (index = lines.length - 1; index >= 0; index--) {
      try { parsed = JSON.parse(lines[index].trim()); }
      catch (thrown) { parsed = null; }
      if (parsed && typeof parsed === 'object' && parsed.SignIn && typeof parsed.SignIn === 'object') return parsed.SignIn;
    }
    return null;
  },

  // / Send one of the Engine's sign in actions & hand its answer back, or null when there is no answer this can read.
  // / It never carries the key the hook below would add, because an action names the key it means itself.
  ask: function (fields, onReply) {
    var request = new XMLHttpRequest();
    var body = 'Token1=' + encodeURIComponent(this.tokens.Token1 || '') + '&Token2=' + encodeURIComponent(this.tokens.Token2 || '');
    var self = this;
    var answered = false;
    var answer = function (reply) { if (!answered) { answered = true; onReply(reply); } };
    fields.forEach(function (field) { body += '&' + encodeURIComponent(field[0]) + '=' + encodeURIComponent(field[1]); });
    request.hrc3Internal = true;
    request.open('POST', this.endpoint, true);
    request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    request.timeout = 30000;
    request.onload = function () { answer(request.status === 200 ? self.readReply(request.responseText) : null); };
    request.onerror = function () { answer(null); };
    request.ontimeout = function () { answer(null); };
    request.send(body);
  },

  // / Send an account action, from v1.1.4, once a trade of the key under way is done, with the key it answers with in place of the one the
  // / fields name, & begin no trade until it is answered. Unlocking with a recovery key changes the keys the sign in keeps for the key it
  // / presents, & a key traded beside it would go on without them, so the page's files would stay locked until its user signed in again.
  changeKeys: function (fields, onReply) {
    var self = this;
    if (this.waiting) { this.waiting.push(function () { self.changeKeys(fields, onReply); }); return; }
    this.changing++;
    this.ask(fields.map(function (field) { return (field[0] === 'SignInKey') ? ['SignInKey', self.presentable()] : field; }), function (reply) {
      self.changing--;
      onReply(reply);
    });
  },

  // / The key this page may present now, without the revival marker, or an empty string.
  presentable: function () {
    return String(this.key || '').replace(/:R$/, '');
  },

  // / Trade the key for a new one. Every caller waiting on a trade already under way is answered by that one.
  // / From v1.1.0 no trade is begun while a form is taking the page away, because its answer would be lost with the page, & the next page
  // / would trade the key this one spent, which ends the sign in. The page that comes next trades the key it was sent with. From v1.1.6
  // / none is begun however the page is being left, as leave() says.
  // / From v1.1.4 no trade is begun while an account action is answered either, as changeKeys() says, & from v1.1.5 while a pass is.
  // / From v1.1.5 a trade is sent with a number of its own, kept beside the key until any answer comes, & a trade that met no answer is
  // / asked again with the same key & the same number. Its answer may have been lost after the Engine traded the key, & the Engine answers
  // / the trade asked again with the key it answered the first with. Until v1.1.5 the next trade presented the key that trade spent,
  // / which ended the sign in with the warning that somebody else may have held a copy.
  exchange: function (onDone) {
    var self = this;
    var fields = null;
    if (this.waiting) { if (onDone) this.waiting.push(onDone); return; }
    if (this.leaving && Date.now() >= this.heldUntil()) this.leaving = false;
    if (!this.key || this.leaving || this.changing > 0) { if (onDone) onDone(false); return; }
    this.waiting = onDone ? [onDone] : [];
    if (!this.pending) {
      this.pending = this.nonce();
      this.keep(this.presentable(), false);
    }
    fields = [['SignInAction', 'exchange'], ['SignInKey', this.presentable()]];
    if (this.pending) fields.push(['SignInNonce', this.pending]);
    this.ask(fields, function (reply) {
      var waiters = self.waiting || [];
      var traded = !!(reply && reply.Outcome === 'exchanged' && /^[a-f0-9]{96}$/.test(String(reply.Key || '')));
      self.waiting = null;
      // / No answer at all is a network that failed for a moment, or an answer lost once the key was traded, & the key & the number are
      // / kept for the next tick while the key lives. Any answer forgets the number.
      if (reply) self.pending = '';
      if (traded) self.keep(reply.Key, false);
      else if (reply) self.end(reply.Outcome);
      waiters.forEach(function (waiter) { waiter(traded); });
    });
  },

  // / The sign in is over. The key is forgotten, the timer stops & the page is told why.
  end: function (outcome) {
    this.keep('', false);
    this.signedIn = false;
    if (this.ticker) { clearInterval(this.ticker); this.ticker = null; }
    if (this.worker) { this.worker.postMessage(0); }
    if (this.onOutcome) this.onOutcome(outcome || 'signed-out');
  },

  // / Start the timer, in a worker where there is one. A tab coming back into view trades at once.
  // / A worker that cannot start, because its script could not be fetched or was refused, is replaced by the page's own timer, which a
  // / hidden tab slows & never stops, so a page whose worker failed is still signed in while it is looked at.
  tick: function (workerPath) {
    var self = this;
    var trade = function () { self.exchange(null); };
    var fallBack = function () {
      if (self.worker) { self.worker.terminate(); self.worker = null; }
      if (!self.ticker && self.signedIn) self.ticker = setInterval(trade, self.interval * 1000);
    };
    try {
      if (workerPath && typeof Worker !== 'undefined') {
        this.worker = new Worker(workerPath);
        this.worker.onmessage = trade;
        this.worker.onerror = fallBack;
        this.worker.postMessage(this.interval);
      }
    }
    catch (thrown) { this.worker = null; }
    if (!this.worker) fallBack();
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible' && self.key) trade(); });
  },

  // / Add the key to every request this page sends its endpoint, a form posted, a request a script sends & an upload alike.
  // / A form waits for a trade already under way, so a page that is left carries the newest key. From v1.1.0 so does a form a script sends,
  // / as every button that goes to another page does, & once a form that takes the page away is sent, no trade is begun, as leave() says.
  // / From v1.1.6 a page the browser says is being left, by a reload, an address, a link or anything else, begins none either.
  // / A form that opens a new tab, as the terms of service & the privacy policy do from v1.1.0, carries no key & waits for nothing,
  // / because the tab it opens never holds one, & a browser opens a tab only for what the user just pressed.
  hook: function () {
    var self = this;
    var opener = XMLHttpRequest.prototype.open;
    var sender = XMLHttpRequest.prototype.send;
    var aborter = XMLHttpRequest.prototype.abort;
    var submitter = HTMLFormElement.prototype.submit;
    var stamp = function (form) {
      var field = form.querySelector('input[name="SignInKey"]');
      if (!self.key) { if (field) field.parentNode.removeChild(field); return; }
      if (!field) { field = document.createElement('input'); field.type = 'hidden'; field.name = 'SignInKey'; form.appendChild(field); }
      field.value = self.presentable();
    };
    // / Says whether a form takes this page away once it is sent, as every form does but one sent into a frame.
    var leaves = function (form) { var target = String(form.target || ''); return (target === '' || target === '_self' || target === '_top' || target === '_parent'); };
    // / Sends a form with the newest key, & begins no trade while it takes the page away.
    var send = function (form) {
      stamp(form);
      if (leaves(form)) self.leave();
      submitter.call(form);
    };
    if (this.hooked) return;
    this.hooked = true;
    XMLHttpRequest.prototype.open = function (method, address) { this.hrc3Address = address; return opener.apply(this, arguments); };
    XMLHttpRequest.prototype.send = function (body) {
      var key = self.presentable();
      if (!this.hrc3Internal && key && self.ownsAddress(this.hrc3Address)) {
        if (self.carriesFile(body)) return self.uploadWithPass(this, body, sender);
        if (typeof FormData !== 'undefined' && body instanceof FormData) { if (!body.has || !body.has('SignInKey')) body.append('SignInKey', key); }
        else if (typeof body === 'string') body = body + (body === '' ? '' : '&') + 'SignInKey=' + encodeURIComponent(key);
      }
      return sender.call(this, body);
    };
    XMLHttpRequest.prototype.abort = function () { this.hrc3Cancelled = true; return aborter.apply(this, arguments); };
    HTMLFormElement.prototype.submit = function () {
      var form = this;
      if (!self.ownsAddress(form.action) || form.target === '_blank') return submitter.call(form);
      if (self.waiting) self.waiting.push(function () { send(form); });
      else send(form);
    };
    document.addEventListener('submit', function (event) {
      var form = event.target;
      if (!form || !self.key || !self.ownsAddress(form.action) || form.target === '_blank') return;
      if (self.waiting) {
        event.preventDefault();
        self.waiting.push(function () { send(form); });
        return;
      }
      stamp(form);
      if (leaves(form)) self.leave();
    }, true);
    window.addEventListener('beforeunload', function () { self.leave(); });
  },

  // / Say whether a request a script sends carries a file, from v1.1.5, which is an upload, as the Files page & an app's write send one.
  carriesFile: function (body) {
    var entries = null;
    var entry = null;
    if (typeof FormData === 'undefined' || typeof Blob === 'undefined' || !(body instanceof FormData) || typeof body.entries !== 'function') return false;
    entries = body.entries();
    for (entry = entries.next(); !entry.done; entry = entries.next()) if (entry.value[1] instanceof Blob) return true;
    return false;
  },

  // / Send an upload with a pass the Engine gave for it, from v1.1.5, & with the key this page holds once the pass comes.
  // / The pass is asked for as changeKeys() sends an account action, once a trade under way is done & with no trade begun until it is
  // / answered, & signs the upload in however long it takes, because the upload begins at once. It keeps the keys the sign in keeps, so a
  // / long upload is sealed at the user level too. An upload met by no pass is sent with the key alone, as it was before, & a pass
  // / answered with signed-out ends the sign in, as a failed trade does. One the page's script cancelled while it waited is not sent.
  uploadWithPass: function (request, body, sender) {
    var self = this;
    this.changeKeys([['SignInAction', 'pass'], ['SignInKey', '']], function (reply) {
      var pass = (reply && reply.Outcome === 'pass' && /^[a-f0-9]{96}$/.test(String(reply.Pass || ''))) ? String(reply.Pass) : '';
      var key = '';
      if (reply && reply.Outcome === 'signed-out') self.end('signed-out');
      if (request.hrc3Cancelled) return;
      key = self.presentable();
      if (pass && !body.has('SignInPass')) body.append('SignInPass', pass);
      if (key && !body.has('SignInKey')) body.append('SignInKey', key);
      sender.call(request, body);
    });
  },

  // / Go to a page by posting to it, carrying the session, the key & any fields given. From v1.1.3 it carries the interface, the language &
  // / the color HRC3-Functions.js has in use as well, each the fields given do not name, so a choice made in this tab follows it. What is
  // / posted is read before what an address names.
  go: function (address, fields) {
    var form = document.createElement('form');
    var all = [['Token1', this.tokens.Token1 || ''], ['Token2', this.tokens.Token2 || '']].concat(fields || []);
    var named = all.map(function (field) { return field[0]; });
    if (typeof HRC3 !== 'undefined' && HRC3.choices) ['interface', 'language', 'color'].forEach(function (name) { if (named.indexOf(name) < 0 && HRC3.choices[name]) all.push([name, String(HRC3.choices[name])]); });
    form.method = 'post';
    form.action = address || this.endpoint;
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

  // / Sign out, & go home without a key.
  signOut: function (home) {
    var self = this;
    var key = '';
    // / From HRCloud3 v1.1.4 a sign out waits for a trade of the key under way, as every button that leaves the page does, & signs out the
    // / key it was traded for, because only a key that signs a request in ends a sign in, & a trade answered after the sign out would keep
    // / the new key in the tab. No trade is begun once it is sent, until it is answered & the key is forgotten.
    if (this.waiting) { this.waiting.push(function () { self.signOut(home); }); return; }
    key = this.presentable();
    this.changing++;
    this.ask([['SignInAction', 'signout'], ['SignInKey', key]], function () { self.changing--; self.end('signed-out-quietly'); self.go(home, []); });
  },

  // / Begin, once the page has said whether it is signed in. options carries endpoint, prefix, signedIn, life, interval, tokens, workerPath,
  // / home, here & notices. The bar's buttons are bound here, & a sign in that ends says why in the bar & goes home, where the server decides
  // / what is shown. A page that is not signed in with a key in its tab trades it once & loads again, & gives up if it comes back unsigned.
  // / here is the fields that draw this page again, so a page that loads again is the page the user was on.
  start: function (options) {
    var self = this;
    var trusted, stored, home, notices, signOutButton, signInButton, trade;
    this.endpoint = options.endpoint || this.endpoint;
    this.prefix = options.prefix || this.prefix;
    trusted = this.tabIsTrusted();
    stored = trusted ? this.stored() : '';
    trade = /:T([a-f0-9]{32})$/.exec(stored);
    home = options.home || this.endpoint;
    notices = options.notices || {};
    signOutButton = document.getElementById('hrc3SignOut');
    signInButton = document.getElementById('hrc3SignInLink');
    if (signOutButton) signOutButton.addEventListener('click', function () { self.signOut(home); });
    if (signInButton) signInButton.addEventListener('click', function () { self.go(home, [['SignInAction', 'page'], ['SignInPage', 'signin']]); });
    if (!options.onOutcome) options.onOutcome = function (outcome) {
      var bar = document.getElementById('hrc3SignInBar') || document.getElementById('hrc3SignInMessage');
      if (outcome === 'signed-out-quietly') return;
      if (bar) { bar.textContent = notices[outcome] || notices['signed-out'] || ''; bar.hidden = false; }
      setTimeout(function () { self.go(home, []); }, 2500);
    };
    // / A key in a tab that may not be trusted is forgotten, so it can neither be taken up now nor found by a page loaded later.
    if (!trusted && String(window.name || '').indexOf(this.prefix) === 0) this.keep('', false);
    this.signedIn = !!options.signedIn;
    this.life = Number(options.life) || 30;
    this.interval = Number(options.interval) || 6;
    this.tokens = options.tokens || this.tokens;
    this.onOutcome = options.onOutcome || null;
    // / A trade that was under way when the page before this one was left is asked again with its number, from v1.1.5.
    if (trade) stored = stored.substring(0, stored.length - trade[0].length);
    this.key = stored.replace(/:R$/, '');
    this.made = Date.now();
    this.pending = trade ? trade[1] : '';
    this.hook();
    if (this.signedIn && stored) {
      this.keep(stored.replace(/:R$/, ''), false);
      this.tick(options.workerPath);
      this.exchange(null);
    }
    else if (!this.signedIn && stored && !/:R$/.test(stored)) {
      this.keep(stored, false);
      this.exchange(function (traded) {
        if (!traded) return;
        self.keep(self.key, true);
        self.go(window.location.href, options.here || []);
      });
    }
    else if (!this.signedIn && stored) this.keep('', false);
  }
};

// / The sign in page's behavior. engineGui.php supplies the values, & this supplies what the forms do.
// / Every form is sent by a script, so a key comes back to the page that asked for it & never travels in a page.
var HRC3SignInPage = {
  messages: {},
  home: 'cloudCore.php',

  // / Show one of the sections, & carry the username already typed into it.
  show: function (page) {
    var typed = '';
    document.querySelectorAll('input[name="SignInUsername"]').forEach(function (field) { if (field.value) typed = field.value; });
    document.querySelectorAll('[data-hrc3-page]').forEach(function (section) { section.hidden = (section.getAttribute('data-hrc3-page') !== page); });
    document.querySelectorAll('[data-hrc3-page="' + page + '"] input[name="SignInUsername"]').forEach(function (field) { if (!field.value) field.value = typed; });
  },

  // / Say what happened, in the page's own language. An answer this cannot read says the server did not answer.
  say: function (outcome) {
    var box = document.getElementById('hrc3SignInMessage');
    if (!box) return;
    box.textContent = (outcome === '') ? '' : (this.messages[outcome] || this.messages['no-answer'] || '');
    box.hidden = (box.textContent === '');
  },

  // / Act on what the Engine answered. A key goes into the tab & the page goes home with it.
  answer: function (reply, form) {
    var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
    if (outcome === 'signed-in' && reply && /^[a-f0-9]{96}$/.test(String(reply.Key || ''))) {
      HRC3SignIn.keep(reply.Key, false);
      HRC3SignIn.go(this.home, []);
      return;
    }
    this.say(outcome);
    if (outcome === 'agreement-needed' || outcome === 'agreement-changed') this.askAgreement(form, reply, outcome);
    else if (outcome === 'registered-confirm') this.show('confirm');
    else if (outcome === 'recovery-sent') this.show('reset');
    else if (outcome === 'confirmed' || outcome === 'registered-ready' || outcome === 'reset-done') this.show('signin');
  },

  // / Show a form's agreement, with the hash of what the documents say now, & ask for it. A document that changed unticks the box, because
  // / what was agreed to is not what they say now.
  askAgreement: function (form, reply, outcome) {
    var block = form ? form.querySelector('[data-hrc3-agreement]') : null;
    var box = block ? block.querySelector('input[name="SignInAgreement"]') : null;
    if (!block || !box) return;
    if (reply && /^[a-f0-9]{64}$/.test(String(reply.Agreement || ''))) box.value = String(reply.Agreement);
    if (outcome === 'agreement-changed') box.checked = false;
    box.required = true;
    block.hidden = false;
    box.focus();
  },

  // / options carries page, home, tokens & messages.
  configure: function (options) {
    var self = this;
    this.messages = options.messages || {};
    this.home = options.home || this.home;
    HRC3SignIn.tokens = options.tokens || HRC3SignIn.tokens;
    document.querySelectorAll('form[data-hrc3-signin]').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        var fields = [['SignInAction', form.getAttribute('data-hrc3-signin')]];
        var button = form.querySelector('button[type="submit"]');
        var typed = form.parentNode.querySelector('input[type="text"][name="SignInUsername"]');
        event.preventDefault();
        event.stopPropagation();
        // / A form that only sends again carries the username typed into the form beside it.
        form.querySelectorAll('input[type="hidden"][name="SignInUsername"]').forEach(function (input) { if (typed) input.value = typed.value; });
        form.querySelectorAll('input[name^="SignIn"]').forEach(function (input) { if (input.type !== 'checkbox' || input.checked) fields.push([input.name, input.value]); });
        if (button) button.disabled = true;
        HRC3SignIn.ask(fields, function (reply) {
          var outcome = reply ? String(reply.Outcome || '') : '';
          if (button) button.disabled = false;
          // / A password is kept only where the account must agree first, so it is sent again with the agreement.
          if (outcome !== 'agreement-needed' && outcome !== 'agreement-changed') form.querySelectorAll('input[type="password"]').forEach(function (input) { input.value = ''; });
          self.answer(reply, form);
        });
      });
    });
    document.querySelectorAll('[data-hrc3-show]').forEach(function (link) {
      link.addEventListener('click', function (event) { event.preventDefault(); self.say(''); self.show(link.getAttribute('data-hrc3-show')); });
    });
    document.querySelectorAll('[data-hrc3-home]').forEach(function (link) {
      link.addEventListener('click', function (event) { event.preventDefault(); HRC3SignIn.go(self.home, []); });
    });
    this.show(options.page || 'signin');
    if (options.notice) this.say(options.notice);
  }
};
