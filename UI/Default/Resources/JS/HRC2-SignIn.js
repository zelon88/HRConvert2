// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRConvert2, Copyright on 11/13/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / FILE INFORMATION ...
// / v4.4.7.
// / The page's half of signing in. The server's half is the Engine's Authentication Core.
// / A signed in page holds a key in its memory & in window.name, & nowhere a browser keeps for a site, so no cookie is ever set.
// / window.name belongs to the tab. It is never sent to a server, it survives a reload & a link followed in the same tab, & it goes
// / when the tab closes. A browser clears it when the tab goes to another site or comes from one, because every page asks for a browsing
// / context of its own with Cross-Origin-Opener-Policy, which a browser enforces over HTTPS & on localhost. Where it is not enforced, a
// / page of another site could name the tab before sending it here, so a key the tab kept is taken up only as tabIsTrusted() says.
// / This file clears it when the user signs out.
// / The key rides on every request the page sends to the core, & is traded for a new one on a timer, which spends it.
// / The timer runs in a worker where the browser has them, because a browser slows a hidden tab's own timers to once a minute,
// / & a key that outlives no exchange would end the sign in of anybody who looked away.
// / A page that loads without being signed in, with a key in window.name, trades it & loads again signed in. That is a reload.
// / A signed in user chooses how long their files are kept in the account panel, from v4.2.3, & this file saves the choice with the page's key.
// / Every string the user reads is handed in by the page, because this file is static & cannot read a language pack.
// / From v4.4.4 no trade is begun while a form is taking the page away, & a worker that cannot start is replaced by the page's own
// / timer, as HRCloud3 v1.1.0 found & fixed in the copy it took of this file. A page left just as its key was traded ended the sign in.
// / From v4.4.4 a page shown inside a page of another site neither takes up a key nor keeps one, whatever the server's headers did.
// / From v4.4.6 a form sent out of the page & its frames carries no key, whatever the case of its target or the window it names.
// / From v4.4.7 a sign out, & a save of how long files are kept, each wait for a trade of the key under way & present the key it was
// / traded for, & no trade is begun until each is answered, as HRCloud3 v1.1.4 found & fixed in the copy it took of this file. A trade
// / answered after a sign out kept its new key in the tab for the next page to take up, & a save that crossed a trade could be answered
// / signed-out, which signed the page out while its sign in went on.
// / From v4.4.7 a trade is sent with a number of its own, & a trade that met no answer is asked again with the same key & the same
// / number, which the Engine's Authentication Core answers with the key it answered the first with. A trade whose answer was lost, to
// / the network or to a page left during it, ended the sign in with the warning that somebody else may have held a copy of the key.
// / From v4.4.7 an upload is sent with a pass the core gives for it, which signs it in however long it takes. A long upload was judged
// / by a key traded & spent while it was sent, & was kept as a visitor's or refused.
// / From v4.5.0 a page being left begins no trade, however it is left, as leave() says, as HRCloud3 v1.1.6 found & fixed in the copy it took
// / of this file. A page goes on running after a reload or an address begins, until the next one arrives, & a browser hands the next one
// / what the tab held as the first was left. So a trade begun between the two spent the key the next page found, & ended the sign in with
// / the warning that somebody else may have held a copy of it.
// / From v4.5.0 a page reloaded again before it is back stays signed in too, as start() says. Until then it was signed out, & nothing said why.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

var HRC2SignIn = {
  endpoint: 'convertCore.php',
  prefix: 'HRC2-SIGNIN:',
  key: '',
  life: 30,
  interval: 6,
  signedIn: false,
  waiting: null,
  ticker: null,
  worker: null,
  hooked: false,
  leaving: false,
  staying: null,
  made: 0,
  presenting: 0,
  signingOut: false,
  pending: '',
  tokens: { Token1: '', Token2: '' },
  messages: {},
  onOutcome: null,

  // / Read the key a page before this one left in the tab, or an empty string. A revival marker rides beside it, & from v4.4.7 the
  // / number of a trade that was under way when that page was left.
  // / A page inside a page of another site reads none, because that site named the frame & may have named it with a key of its own.
  stored: function () {
    var held = String(window.name || '');
    if (this.framedByAnotherSite()) return '';
    var found = held.indexOf(this.prefix) === 0 ? held.substring(this.prefix.length) : '';
    return /^[a-f0-9]{96}(:R)?(:T[a-f0-9]{32})?$/.test(found) ? found : '';
  },

  // / Say whether a key the tab kept may be taken up. On a secure page a browser enforcing Cross-Origin-Opener-Policy has cleared any name
  // / a page of another site gave the tab, so it may. Over plain HTTP it is taken up only on a reload, on back or forward, or on a page
  // / reached from one of this site's own pages, & never in a tab that came from a page of another site or that such a page still holds.
  tabIsTrusted: function () {
    var cameFrom = document.createElement('a');
    var held = true;
    if (window.isSecureContext) return true;
    try { held = !!window.opener; } catch (thrown) { held = true; }
    if (document.referrer) {
      cameFrom.href = document.referrer;
      return cameFrom.host === window.location.host;
    }
    return !held && this.wasAskedForAgain();
  },

  // / Say whether the user asked for this page again, by a reload or by back or forward, rather than being sent to it by a link, an address
  // / or a form. A browser that does not say is answered no.
  wasAskedForAgain: function () {
    var kind = '';
    var entries = null;
    try { entries = (window.performance && typeof window.performance.getEntriesByType === 'function') ? window.performance.getEntriesByType('navigation') : null; } catch (thrown) { entries = null; }
    if (entries && entries.length) kind = String(entries[0].type || '');
    else if (window.performance && window.performance.navigation) kind = (window.performance.navigation.type === 1) ? 'reload' : ((window.performance.navigation.type === 2) ? 'back_forward' : 'navigate');
    return kind === 'reload' || kind === 'back_forward';
  },

  // / Say whether this page is shown inside a page of another site, from v4.4.4. Every page asks a browser to refuse that with its
  // / headers, & this is what is left where a browser does not, or where the headers could not be sent. A frame keeps its name when the
  // / site around it sends it elsewhere, so a key kept in a frame's name could be read by that site. A frame of this site's own is not
  // / refused, because the server's own policy allows one. An ancestor that cannot be read is another site's.
  framedByAnotherSite: function () {
    var ancestors = null;
    var index = 0;
    var frame = window;
    try { if (window.top === window.self) return false; } catch (thrown) { return true; }
    try { ancestors = window.location.ancestorOrigins || null; } catch (thrown) { ancestors = null; }
    if (ancestors && typeof ancestors.length === 'number') {
      for (index = 0; index < ancestors.length; index++) if (String(ancestors[index]) !== String(window.location.origin)) return true;
    }
    try {
      while (frame !== window.top) {
        frame = frame.parent;
        if (String(frame.location.origin) !== String(window.location.origin)) return true;
      }
    }
    catch (thrown) { return true; }
    return false;
  },

  // / Keep the key in memory & in the tab, or forget it in both. A page inside a page of another site forgets it, from v4.4.4.
  // / From v4.4.7 the number of a trade under way rides beside the key in the tab until the trade is answered, so a page left during it
  // / asks again with the same number. A number belongs to the key it was made for, & goes with it.
  // / From v4.5.0 when the key came is kept as well, & a page being left when a new one comes is held to the new key's life.
  keep: function (key, reviving) {
    var isNew = false;
    if (key && this.framedByAnotherSite()) key = '';
    isNew = ((key || '') !== this.key);
    if (isNew) { this.pending = ''; this.made = Date.now(); }
    this.key = key || '';
    try { window.name = this.key ? this.prefix + this.key + (reviving ? ':R' : '') + (this.pending ? ':T' + this.pending : '') : ''; }
    catch (thrown) { /* A tab that refuses window.name loses its key on a reload, & nothing else. */ }
    if (isNew && this.leaving) this.leave();
  },

  // / Begin no trade while this page is being left, from v4.5.0. The page that comes next finds the key this tab held as this one was left,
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

  // / When a page being left trades its key after all, from v4.5.0, which is one interval before the key's life is over.
  heldUntil: function () {
    return this.made + (this.life - this.interval) * 1000;
  },

  // / Make the number a trade is sent with, from v4.4.7: 32 hexadecimal digits from the browser's own source of randomness, or an empty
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

  // / Say whether a request goes to this page's own core, which is the only place the key is ever sent.
  ownsAddress: function (address) {
    var resolver = document.createElement('a');
    resolver.href = String(address || '');
    return resolver.host === window.location.host && /convertCore\.php$/.test(resolver.pathname);
  },

  // / Find the line of JSON an answer carries under SignIn, as the Workflows library finds its own.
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

  // / Send one of the core's sign in actions & hand its answer back, or null when there is no answer this can read.
  // / It never carries the key the hook below would add, because an action names the key it means itself.
  ask: function (fields, onReply) {
    var request = new XMLHttpRequest();
    var body = 'Token1=' + encodeURIComponent(this.tokens.Token1 || '') + '&Token2=' + encodeURIComponent(this.tokens.Token2 || '');
    var self = this;
    var answered = false;
    var answer = function (reply) { if (!answered) { answered = true; onReply(reply); } };
    fields.forEach(function (field) { body += '&' + encodeURIComponent(field[0]) + '=' + encodeURIComponent(field[1]); });
    request.hrc2Internal = true;
    request.open('POST', this.endpoint, true);
    request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    request.timeout = 30000;
    request.onload = function () { answer(request.status === 200 ? self.readReply(request.responseText) : null); };
    request.onerror = function () { answer(null); };
    request.ontimeout = function () { answer(null); };
    request.send(body);
  },

  // / The key this page may present now, without the revival marker, or an empty string.
  presentable: function () {
    return String(this.key || '').replace(/:R$/, '');
  },

  // / Send one of the core's sign in actions with the key this page holds, from v4.4.7, once a trade of the key under way is done, & begin
  // / no trade until it is answered. fields begins with the action, & the key is sent after it. A key traded while an action was on its
  // / way is judged spent once its grace has passed, so the action would be answered as though the sign in had ended.
  askWithKey: function (fields, onReply) {
    var self = this;
    if (this.waiting) { this.waiting.push(function () { self.askWithKey(fields, onReply); }); return; }
    this.presenting++;
    this.ask([fields[0], ['SignInKey', this.presentable()]].concat(fields.slice(1)), function (reply) {
      self.presenting--;
      onReply(reply);
    });
  },

  // / Trade the key for a new one. Every caller waiting on a trade already under way is answered by that one.
  // / From v4.4.4 no trade is begun while a form is taking the page away, because its answer would be lost with the page, & the next page
  // / would trade the key this one spent, which ends the sign in. The page that comes next trades the key it was sent with. From v4.5.0
  // / none is begun however the page is being left, as leave() says.
  // / From v4.4.7 no trade is begun while an action askWithKey() sent is answered.
  // / From v4.4.7 a trade is sent with a number of its own, kept beside the key until any answer comes, & a trade that met no answer is
  // / asked again with the same key & the same number. Its answer may have been lost after the core traded the key, & the core answers
  // / the trade asked again with the key it answered the first with. Until v4.4.7 the next trade presented the key that trade spent,
  // / which ended the sign in with the warning that somebody else may have held a copy.
  exchange: function (onDone) {
    var self = this;
    var fields = null;
    if (this.waiting) { if (onDone) this.waiting.push(onDone); return; }
    if (this.leaving && Date.now() >= this.heldUntil()) this.leaving = false;
    if (!this.key || this.leaving || this.presenting > 0) { if (onDone) onDone(false); return; }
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
  // / From v4.4.4 a worker that cannot start, because its script could not be fetched or was refused, is replaced by the page's own
  // / timer, which a hidden tab slows & never stops, so a page whose worker failed is still signed in while it is looked at.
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

  // / Add the key to every request this page sends its core, a form posted, a request a script sends & an upload alike.
  // / A form waits for a trade already under way, so a page that is left carries the newest key. From v4.4.4 so does a form a script sends,
  // / as every button that goes to another page does, & once a form that takes the page away is sent, no trade is begun, as leave() says.
  // / From v4.5.0 a page the browser says is being left, by a reload, an address, a link or anything else, begins none either.
  // / A form sent out of this page & its frames, into a new tab or a window of its own, carries no key & waits for nothing, because
  // / the page it opens never holds one. From v4.4.6 that is any target but this page or a frame of it, as a browser reads it.
  // / From v4.4.7 an upload, which is a request a script sends with a form carrying a file, is sent once the core has given a pass for
  // / it, as uploadWithPass() says, & one the page's script cancels while it waits is not sent.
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
    // / Takes out a key an earlier sending left in a form, so a form sent out of the page carries none.
    var unstamp = function (form) { form.querySelectorAll('input[name="SignInKey"]').forEach(function (field) { field.parentNode.removeChild(field); }); };
    // / Gives where a form is sent: the formtarget of the button that sent it, else the form's own target, else the page's base target.
    // / Each is read as an attribute, because a field named target would stand in for the form's own property.
    var targetOf = function (form, button) {
      var base = document.querySelector('base[target]');
      if (button && button.hasAttribute && button.hasAttribute('formtarget')) return String(button.getAttribute('formtarget'));
      if (form.hasAttribute('target')) return String(form.getAttribute('target'));
      return (base ? String(base.getAttribute('target')) : '');
    };
    // / Says whether a form sent to a target takes this page away, as every form does but one sent into a frame or out of the page.
    // / A browser reads a target's keywords in any case, so _SELF is _self.
    var leaves = function (target) { return ['', '_self', '_top', '_parent'].indexOf(target.toLowerCase()) !== -1; };
    // / Says whether a form sent to a target goes out of this page & its frames. _blank does, in any case, & so does any name no
    // / frame of this page carries, because a browser opens a window by that name. Until v4.4.6 only a target written _blank did.
    var elsewhere = function (target) {
      var frames = document.querySelectorAll('iframe[name], frame[name]');
      if (leaves(target)) return false;
      if (target.toLowerCase() === '_blank') return true;
      for (var i = 0; i < frames.length; i++) if (frames[i].getAttribute('name') === target) return false;
      return true;
    };
    // / Sends a form with the newest key, & begins no trade while it takes the page away.
    var send = function (form, target) {
      stamp(form);
      if (leaves(target)) self.leave();
      submitter.call(form);
    };
    if (this.hooked) return;
    this.hooked = true;
    XMLHttpRequest.prototype.open = function (method, address) { this.hrc2Address = address; return opener.apply(this, arguments); };
    XMLHttpRequest.prototype.send = function (body) {
      var key = self.presentable();
      if (!this.hrc2Internal && key && self.ownsAddress(this.hrc2Address)) {
        if (self.carriesFile(body)) return self.uploadWithPass(this, body, sender);
        if (typeof FormData !== 'undefined' && body instanceof FormData) { if (!body.has || !body.has('SignInKey')) body.append('SignInKey', key); }
        else if (typeof body === 'string') body = body + (body === '' ? '' : '&') + 'SignInKey=' + encodeURIComponent(key);
      }
      return sender.call(this, body);
    };
    XMLHttpRequest.prototype.abort = function () { this.hrc2Cancelled = true; return aborter.apply(this, arguments); };
    HTMLFormElement.prototype.submit = function () {
      var form = this;
      var target = targetOf(form, null);
      if (elsewhere(target)) unstamp(form);
      if (!self.ownsAddress(form.action) || elsewhere(target)) return submitter.call(form);
      if (self.waiting) self.waiting.push(function () { send(form, target); });
      else send(form, target);
    };
    document.addEventListener('submit', function (event) {
      var form = event.target;
      var target = (form && form.getAttribute) ? targetOf(form, event.submitter || null) : '';
      if (form && form.getAttribute && elsewhere(target)) unstamp(form);
      if (!form || !self.key || !self.ownsAddress(form.action) || elsewhere(target)) return;
      if (self.waiting) {
        event.preventDefault();
        self.waiting.push(function () { send(form, target); });
        return;
      }
      stamp(form);
      if (leaves(target)) self.leave();
    }, true);
    window.addEventListener('beforeunload', function () { self.leave(); });
  },

  // / Say whether a request's body is a form carrying a file, which is an upload, from v4.4.7. A browser that cannot list a form's
  // / fields is answered no, & its uploads are sent with the key alone, as they were before.
  carriesFile: function (body) {
    var entries = null;
    var entry = null;
    if (typeof FormData === 'undefined' || typeof Blob === 'undefined' || !(body instanceof FormData) || typeof body.entries !== 'function') return false;
    entries = body.entries();
    for (entry = entries.next(); !entry.done; entry = entries.next()) if (entry.value[1] instanceof Blob) return true;
    return false;
  },

  // / Send an upload with a pass the core gave for it, from v4.4.7, & with the key this page holds once the pass comes.
  // / An upload is judged once the whole of it has arrived, & the key it was sent with may have been traded & spent by then, so a long
  // / upload was kept as a visitor's or refused. The pass is asked for as askWithKey() asks, & signs the upload in however long it takes,
  // / because the upload begins at once. An upload met by no pass is sent with the key alone, as it was before, & a pass answered with
  // / signed-out ends the sign in, as a failed trade does. One the page's script cancelled while it waited for its pass is not sent.
  uploadWithPass: function (request, body, sender) {
    var self = this;
    this.askWithKey([['SignInAction', 'pass']], function (reply) {
      var pass = (reply && reply.Outcome === 'pass' && /^[a-f0-9]{96}$/.test(String(reply.Pass || ''))) ? String(reply.Pass) : '';
      var key = '';
      if (reply && reply.Outcome === 'signed-out') self.end('signed-out');
      if (request.hrc2Cancelled) return;
      key = self.presentable();
      if (pass && !body.has('SignInPass')) body.append('SignInPass', pass);
      if (key && !body.has('SignInKey')) body.append('SignInKey', key);
      sender.call(request, body);
    });
  },

  // / Go to a page of the core by posting to it, carrying the session, the key & any fields given.
  go: function (address, fields) {
    var form = document.createElement('form');
    var all = [['Token1', this.tokens.Token1 || ''], ['Token2', this.tokens.Token2 || '']].concat(fields || []);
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

  // / Save how long the account keeps its files, from v4.2.3, & say in the panel whether it was saved.
  // / A key that signs nobody in ends the sign in, as a failed trade does. The choice is sent as the number the page drew it from.
  // / From v4.4.7 it is sent as askWithKey() sends an action, so the key it presents is the page's own until it is answered, & an answer
  // / that the key signs nobody in means the sign in has ended.
  saveLifetime: function (messages) {
    var self = this;
    var choice = document.getElementById('hrc2FileLifetime');
    var button = document.getElementById('hrc2FileLifetimeSave');
    var status = document.getElementById('hrc2FileLifetimeStatus');
    var say = function (text) { if (status) status.textContent = text || ''; };
    if (!choice || !this.key) return;
    if (button) button.disabled = true;
    say('');
    this.askWithKey([['SignInAction', 'lifetime'], ['SignInFileLifetime', String(choice.value)]], function (reply) {
      var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
      if (button) button.disabled = false;
      if (outcome === 'lifetime-saved') say(messages.saved);
      else if (outcome === 'signed-out') self.end('signed-out');
      else say(messages[outcome === 'no-answer' ? 'no-answer' : 'failed']);
    });
  },

  // / Sign out, & go home without a key.
  // / From v4.4.7 it is sent as askWithKey() sends an action, so it signs out the key a trade under way was traded for, because only a key
  // / that signs a request in ends a sign in, & no trade answered after it can keep a new key in the tab for the next page to take up.
  // / A second press sends nothing.
  signOut: function (home) {
    var self = this;
    if (this.signingOut) return;
    this.signingOut = true;
    this.askWithKey([['SignInAction', 'signout']], function () { self.end('signed-out-quietly'); self.go(home, []); });
  },

  // / Begin, once the page has said whether it is signed in. options carries signedIn, life, interval, tokens, workerPath, home, notices & lifetime.
  // / lifetime holds what the account panel says once a file lifetime is saved, could not be saved or met no answer, from v4.2.3.
  // / The bar's buttons are bound here, & a sign in that ends says why in the bar & goes home, where the server decides what is shown.
  // / A page that is not signed in with a key in its tab trades it once & loads again, & gives up if it comes back unsigned a second time.
  // / From v4.5.0 one the user asked for again before it was back is not one that came back, whatever the tab says, so it trades & loads
  // / again too. What this file loads again is sent by a form, which a browser never calls a reload, so a page that keeps coming back
  // / unsigned still gives up by itself.
  // / From v4.4.7 a page whose tab holds the number of a trade under way when the page before it was left sends its first trade with it.
  start: function (options) {
    var trusted = !this.framedByAnotherSite() && this.tabIsTrusted();
    var stored = trusted ? this.stored() : '';
    var trade = /:T([a-f0-9]{32})$/.exec(stored);
    var self = this;
    var home = options.home || this.endpoint;
    var notices = options.notices || {};
    var signOutButton = document.getElementById('hrc2SignOut');
    var signInButton = document.getElementById('hrc2SignInLink');
    var lifetimeButton = document.getElementById('hrc2FileLifetimeSave');
    if (signOutButton) signOutButton.addEventListener('click', function () { self.signOut(home); });
    if (lifetimeButton) lifetimeButton.addEventListener('click', function () { self.saveLifetime(options.lifetime || {}); });
    if (signInButton) signInButton.addEventListener('click', function () { self.go(home, [['SignInAction', 'page'], ['SignInPage', 'signin']]); });
    if (!options.onOutcome) options.onOutcome = function (outcome) {
      var bar = document.getElementById('hrc2SignInBar');
      if (outcome === 'signed-out-quietly') return;
      if (bar) bar.textContent = notices[outcome] || notices['signed-out'] || '';
      setTimeout(function () { self.go(home, []); }, 1500);
    };
    // / A key in a tab that may not be trusted is forgotten, so it can neither be taken up now nor found by a page loaded later.
    if (!trusted && String(window.name || '').indexOf(this.prefix) === 0) this.keep('', false);
    this.signedIn = !!options.signedIn;
    this.life = Number(options.life) || 30;
    this.interval = Number(options.interval) || 6;
    this.tokens = options.tokens || this.tokens;
    this.onOutcome = options.onOutcome || null;
    if (trade) stored = stored.substring(0, stored.length - trade[0].length);
    if (!options.signedIn && /:R$/.test(stored) && this.wasAskedForAgain()) stored = stored.replace(/:R$/, '');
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
        self.go(window.location.href, []);
      });
    }
    else if (!this.signedIn && stored) this.keep('', false);
  }
};

// / The sign in page's behaviour. engineGui.php supplies the values, & this supplies what the forms do.
// / Every form is sent by a script, so a key comes back to the page that asked for it & never travels in a page.
var HRC2SignInPage = {
  messages: {},
  home: 'convertCore.php',

  // / Show one of the forms, & carry the username already typed into it.
  show: function (page) {
    var typed = '';
    document.querySelectorAll('input[name="SignInUsername"]').forEach(function (field) { if (field.value) typed = field.value; });
    document.querySelectorAll('[data-hrc2-page]').forEach(function (section) { section.hidden = (section.getAttribute('data-hrc2-page') !== page); });
    document.querySelectorAll('[data-hrc2-page="' + page + '"] input[name="SignInUsername"]').forEach(function (field) { if (!field.value) field.value = typed; });
  },

  // / Say what happened, in the page's own language. An answer this cannot read says the server did not answer, & nothing clears it.
  say: function (outcome) {
    var box = document.getElementById('signInMessage');
    if (!box) return;
    box.textContent = (outcome === '') ? '' : (this.messages[outcome] || this.messages['no-answer'] || '');
    box.hidden = (box.textContent === '');
  },

  // / Act on what the core answered. A key goes into the tab & the page goes home with it.
  // / A page inside a page of another site keeps no key, from v4.4.4, so it goes home signed out.
  answer: function (reply) {
    var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
    if (outcome === 'signed-in' && reply && /^[a-f0-9]{96}$/.test(String(reply.Key || ''))) {
      HRC2SignIn.keep(reply.Key, false);
      HRC2SignIn.go(this.home, []);
      return;
    }
    this.say(outcome);
    if (outcome === 'registered-confirm') this.show('confirm');
    else if (outcome === 'recovery-sent') this.show('reset');
    else if (outcome === 'confirmed' || outcome === 'registered-ready' || outcome === 'reset-done') this.show('signin');
  },

  // / options carries page, home, tokens & messages.
  configure: function (options) {
    var self = this;
    this.messages = options.messages || {};
    this.home = options.home || this.home;
    HRC2SignIn.tokens = options.tokens || HRC2SignIn.tokens;
    document.querySelectorAll('form[data-hrc2-action]').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        var fields = [['SignInAction', form.getAttribute('data-hrc2-action')]];
        var button = form.querySelector('button[type="submit"]');
        var typed = form.parentNode.querySelector('input[type="text"][name="SignInUsername"]');
        event.preventDefault();
        event.stopPropagation();
        // / A form that only sends again carries the username typed into the form beside it.
        form.querySelectorAll('input[type="hidden"][name="SignInUsername"]').forEach(function (input) { if (typed) input.value = typed.value; });
        form.querySelectorAll('input[name^="SignIn"]').forEach(function (input) { fields.push([input.name, input.value]); });
        if (button) button.disabled = true;
        HRC2SignIn.ask(fields, function (reply) {
          if (button) button.disabled = false;
          form.querySelectorAll('input[type="password"]').forEach(function (input) { input.value = ''; });
          self.answer(reply);
        });
      });
    });
    document.querySelectorAll('[data-hrc2-show]').forEach(function (link) {
      link.addEventListener('click', function (event) { event.preventDefault(); self.say(''); self.show(link.getAttribute('data-hrc2-show')); });
    });
    document.querySelectorAll('[data-hrc2-home]').forEach(function (link) {
      link.addEventListener('click', function (event) { event.preventDefault(); HRC2SignIn.go(self.home, []); });
    });
    this.show(options.page || 'signin');
    if (options.notice) this.say(options.notice);
  }
};
