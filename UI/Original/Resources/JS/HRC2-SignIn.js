// / -----------------------------------------------------------------------------------
// / COPYRIGHT INFORMATION ...
// / HRConvert2, Copyright on 11/13/2026 by Justin Grimes, www.github.com/zelon88
// /
// / LICENSE INFORMATION ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / FILE INFORMATION ...
// / v4.4.6.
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
  leavingUntil: 0,
  tokens: { Token1: '', Token2: '' },
  messages: {},
  onOutcome: null,

  // / Read the key a page before this one left in the tab, or an empty string. A revival marker rides beside it.
  // / A page inside a page of another site reads none, because that site named the frame & may have named it with a key of its own.
  stored: function () {
    var held = String(window.name || '');
    if (this.framedByAnotherSite()) return '';
    var found = held.indexOf(this.prefix) === 0 ? held.substring(this.prefix.length) : '';
    return /^[a-f0-9]{96}(:R)?$/.test(found) ? found : '';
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
  keep: function (key, reviving) {
    if (key && this.framedByAnotherSite()) key = '';
    this.key = key || '';
    try { window.name = this.key ? this.prefix + this.key + (reviving ? ':R' : '') : ''; }
    catch (thrown) { /* A tab that refuses window.name loses its key on a reload, & nothing else. */ }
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

  // / Trade the key for a new one. Every caller waiting on a trade already under way is answered by that one.
  // / From v4.4.4 no trade is begun while a form is taking the page away, because its answer would be lost with the page, & the next page
  // / would trade the key this one spent, which ends the sign in. The page that comes next trades the key it was sent with.
  exchange: function (onDone) {
    var self = this;
    if (this.waiting) { if (onDone) this.waiting.push(onDone); return; }
    if (!this.key || Date.now() < this.leavingUntil) { if (onDone) onDone(false); return; }
    this.waiting = onDone ? [onDone] : [];
    this.ask([['SignInAction', 'exchange'], ['SignInKey', this.presentable()]], function (reply) {
      var waiters = self.waiting || [];
      var traded = !!(reply && reply.Outcome === 'exchanged' && /^[a-f0-9]{96}$/.test(String(reply.Key || '')));
      self.waiting = null;
      // / No answer at all is a network that failed for a moment, & the key is kept for the next tick while it lives.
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
  // / as every button that goes to another page does, & once a form that takes the page away is sent, no trade is begun for ten seconds.
  // / A form sent out of this page & its frames, into a new tab or a window of its own, carries no key & waits for nothing, because
  // / the page it opens never holds one. From v4.4.6 that is any target but this page or a frame of it, as a browser reads it.
  hook: function () {
    var self = this;
    var opener = XMLHttpRequest.prototype.open;
    var sender = XMLHttpRequest.prototype.send;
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
      if (leaves(target)) self.leavingUntil = Date.now() + 10000;
      submitter.call(form);
    };
    if (this.hooked) return;
    this.hooked = true;
    XMLHttpRequest.prototype.open = function (method, address) { this.hrc2Address = address; return opener.apply(this, arguments); };
    XMLHttpRequest.prototype.send = function (body) {
      var key = self.presentable();
      if (!this.hrc2Internal && key && self.ownsAddress(this.hrc2Address)) {
        if (typeof FormData !== 'undefined' && body instanceof FormData) { if (!body.has || !body.has('SignInKey')) body.append('SignInKey', key); }
        else if (typeof body === 'string') body = body + (body === '' ? '' : '&') + 'SignInKey=' + encodeURIComponent(key);
      }
      return sender.call(this, body);
    };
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
      if (leaves(target)) self.leavingUntil = Date.now() + 10000;
    }, true);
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
  saveLifetime: function (messages) {
    var self = this;
    var choice = document.getElementById('hrc2FileLifetime');
    var button = document.getElementById('hrc2FileLifetimeSave');
    var status = document.getElementById('hrc2FileLifetimeStatus');
    var say = function (text) { if (status) status.textContent = text || ''; };
    if (!choice || !this.key) return;
    if (button) button.disabled = true;
    say('');
    this.ask([['SignInAction', 'lifetime'], ['SignInKey', this.presentable()], ['SignInFileLifetime', String(choice.value)]], function (reply) {
      var outcome = reply ? String(reply.Outcome || '') : 'no-answer';
      if (button) button.disabled = false;
      if (outcome === 'lifetime-saved') say(messages.saved);
      else if (outcome === 'signed-out') self.end('signed-out');
      else say(messages[outcome === 'no-answer' ? 'no-answer' : 'failed']);
    });
  },

  // / Sign out, & go home without a key.
  signOut: function (home) {
    var self = this;
    this.ask([['SignInAction', 'signout'], ['SignInKey', this.presentable()]], function () { self.end('signed-out-quietly'); self.go(home, []); });
  },

  // / Begin, once the page has said whether it is signed in. options carries signedIn, life, interval, tokens, workerPath, home, notices & lifetime.
  // / lifetime holds what the account panel says once a file lifetime is saved, could not be saved or met no answer, from v4.2.3.
  // / The bar's buttons are bound here, & a sign in that ends says why in the bar & goes home, where the server decides what is shown.
  // / A page that is not signed in with a key in its tab trades it once & loads again, & gives up if it comes back unsigned a second time.
  start: function (options) {
    var trusted = !this.framedByAnotherSite() && this.tabIsTrusted();
    var stored = trusted ? this.stored() : '';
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
    this.key = stored;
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
