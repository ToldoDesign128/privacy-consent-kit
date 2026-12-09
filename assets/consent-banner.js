/*! consent-banner.js v1.0 — banner cookie conforme Linee guida Garante 10/06/2021 + Google Consent Mode v2 */
(function (w, d) {
  'use strict';
  var C = w.PC_CONFIG || {};
  var COOKIE = C.cookieName || 'pc_consent';
  var DAYS = C.expiryDays || 182; // 6 mesi: la scelta non va richiesta prima
  var VERSION = String(C.policyVersion || '1');
  var CATS = C.categories || [];
  var T = Object.assign({
    title: 'Questo sito usa i cookie',
    text: 'Usiamo cookie tecnici necessari al funzionamento del sito e, solo con il tuo consenso, cookie di altre categorie. Chiudendo il banner con la X continui senza accettare.',
    accept: 'Accetta tutti', reject: 'Rifiuta', customize: 'Personalizza',
    save: 'Salva preferenze', close: 'Chiudi senza accettare',
    policy: 'Cookie policy', privacy: 'Privacy policy',
    prefsTitle: 'Preferenze cookie', always: 'Sempre attivi', reopen: 'Preferenze cookie',
    blocked: 'Contenuto bloccato: richiede il consenso ai cookie "%s".', enable: 'Abilita'
  }, C.texts || {});

  // ---- Google Consent Mode v2: default negato, prima di qualsiasi tag Google
  w.dataLayer = w.dataLayer || [];
  function gtag() { w.dataLayer.push(arguments); }
  if (C.consentMode !== false) {
    gtag('consent', 'default', {
      ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
      analytics_storage: 'denied', functionality_storage: 'denied',
      personalization_storage: 'denied', security_storage: 'granted', wait_for_update: 500
    });
    gtag('set', 'ads_data_redaction', true);
  }

  // ---- storage
  function read() {
    var m = d.cookie.match(new RegExp('(?:^|; )' + COOKIE + '=([^;]*)'));
    if (!m) return null;
    try { var v = JSON.parse(decodeURIComponent(m[1])); return v.v === VERSION ? v : null; } catch (e) { return null; }
  }
  function write(state) {
    var exp = new Date(Date.now() + DAYS * 864e5).toUTCString();
    d.cookie = COOKIE + '=' + encodeURIComponent(JSON.stringify(state)) + '; expires=' + exp +
      '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
  }
  function uid() { return 'c' + Date.now().toString(36) + Math.random().toString(36).slice(2, 8); }

  // ---- rimozione cookie di terze parti alla revoca
  function purge(cat) {
    (cat.cookies || []).forEach(function (pattern) {
      var re = new RegExp('^' + pattern.replace(/[.+^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '.*') + '$');
      d.cookie.split('; ').forEach(function (c) {
        var name = c.split('=')[0];
        if (!re.test(name)) return;
        var host = location.hostname.split('.');
        for (var i = 0; i < host.length - 1; i++) {
          var dom = host.slice(i).join('.');
          d.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/; domain=.' + dom;
        }
        d.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
      });
    });
  }

  // ---- sblocco di script e iframe marcati data-category
  function activate(granted) {
    d.querySelectorAll('script[type="text/plain"][data-category]').forEach(function (s) {
      if (!granted[s.getAttribute('data-category')] || s.dataset.pcDone) return;
      var n = d.createElement('script');
      for (var i = 0; i < s.attributes.length; i++) {
        var a = s.attributes[i];
        if (a.name !== 'type' && a.name !== 'data-category') n.setAttribute(a.name, a.value);
      }
      if (!s.src) n.text = s.text;
      s.dataset.pcDone = '1';
      s.parentNode.insertBefore(n, s.nextSibling);
    });
    d.querySelectorAll('iframe[data-src][data-category]').forEach(function (f) {
      if (!granted[f.getAttribute('data-category')]) return;
      f.src = f.getAttribute('data-src'); f.removeAttribute('data-src');
      var ph = f.previousElementSibling;
      if (ph && ph.classList.contains('pc-ph')) ph.remove();
      f.style.display = '';
    });
  }
  function placeholders(granted) {
    d.querySelectorAll('iframe[data-src][data-category]').forEach(function (f) {
      var cat = f.getAttribute('data-category');
      if (granted[cat] || (f.previousElementSibling && f.previousElementSibling.classList.contains('pc-ph'))) return;
      var ph = d.createElement('div');
      ph.className = 'pc-ph';
      ph.innerHTML = '<p>' + T.blocked.replace('%s', function () { return label(cat); }) + '</p><button type="button">' + T.enable + '</button>';
      ph.querySelector('button').onclick = function () { var g = current(); g[cat] = true; save(g, 'placeholder'); };
      f.style.display = 'none';
      f.parentNode.insertBefore(ph, f);
    });
  }
  function label(id) { for (var i = 0; i < CATS.length; i++) if (CATS[i].id === id) return CATS[i].label; return id; }

  function consentMode(g) {
    if (C.consentMode === false) return;
    var a = g.analytics ? 'granted' : 'denied', m = g.marketing ? 'granted' : 'denied',
        f = g.functional ? 'granted' : 'denied';
    gtag('consent', 'update', {
      analytics_storage: a, ad_storage: m, ad_user_data: m, ad_personalization: m,
      functionality_storage: f, personalization_storage: f
    });
  }

  var state = read();
  function current() {
    var g = {};
    CATS.forEach(function (c) { g[c.id] = c.required ? true : !!(state && state.c[c.id]); });
    return g;
  }

  function save(granted, method) {
    var prev = current();
    state = { v: VERSION, id: (state && state.id) || uid(), t: new Date().toISOString(), c: granted, m: method };
    write(state);
    consentMode(granted);
    var revoked = false;
    CATS.forEach(function (c) { if (prev[c.id] && !granted[c.id]) { revoked = true; purge(c); } });
    if (C.logEndpoint) {
      try { (navigator.sendBeacon ? navigator.sendBeacon(C.logEndpoint, JSON.stringify(state)) : 0); } catch (e) {}
    }
    hide();
    w.dispatchEvent(new CustomEvent('pc:consent', { detail: state }));
    if (revoked) { location.reload(); return; }
    activate(granted);
  }

  // ---- UI
  var root;
  function css() {
    var col = C.color || '#1a1a1a';
    var s = d.createElement('style');
    s.textContent =
      '#pc-root{position:fixed;inset:auto 0 0 0;z-index:2147483000;font:15px/1.5 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#1a1a1a}' +
      '#pc-root *{box-sizing:border-box}' +
      '.pc-box{position:relative;max-width:960px;margin:0 auto 16px;background:#fff;border-radius:12px;box-shadow:0 8px 40px rgba(0,0,0,.2);padding:24px 48px 20px 24px}' +
      '#pc-root .pc-box h2{margin:0 0 8px;font-size:18px;color:#1a1a1a!important;text-transform:none;letter-spacing:normal}.pc-box p{margin:0 0 16px}.pc-box a{color:inherit;text-decoration:underline}' +
      '.pc-x{position:absolute;top:10px;right:10px;width:36px;height:36px;border:0;background:none;font-size:24px;line-height:1;cursor:pointer;color:#555}' +
      '.pc-btns{display:flex;flex-wrap:wrap;gap:8px}.pc-btns button{flex:1 1 160px;padding:11px 16px;border-radius:8px;font:600 15px/1.2 inherit;cursor:pointer;border:2px solid ' + col + ';background:' + col + ';color:#fff}' +
      '.pc-btns .pc-sec{background:#fff;color:' + col + '}' +
      '.pc-cat{border-top:1px solid #e5e5e5;padding:12px 0}.pc-cat label{display:flex;justify-content:space-between;align-items:center;gap:12px;font-weight:600}' +
      '.pc-cat small{display:block;color:#555;font-weight:400;margin-top:4px}.pc-cat input{width:20px;height:20px;accent-color:' + col + '}' +
      '.pc-list{max-height:50vh;overflow:auto;margin-bottom:16px}' +
      '#pc-reopen{position:fixed;left:16px;bottom:16px;z-index:2147482999;padding:8px 12px;border-radius:20px;border:1px solid #ccc;background:#fff;font:13px system-ui,sans-serif;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.15)}' +
      '.pc-ph{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;min-height:200px;padding:16px;background:#f2f2f2;border:1px dashed #bbb;text-align:center;font:14px system-ui,sans-serif}' +
      '.pc-ph button{padding:8px 14px;border-radius:6px;border:0;background:' + col + ';color:#fff;cursor:pointer}' +
      '@media(max-width:600px){.pc-box{margin:0;border-radius:12px 12px 0 0}}';
    d.head.appendChild(s);
  }
  function links() {
    var l = [];
    if (C.cookiePolicyUrl) l.push('<a href="' + C.cookiePolicyUrl + '">' + T.policy + '</a>');
    if (C.privacyPolicyUrl) l.push('<a href="' + C.privacyPolicyUrl + '">' + T.privacy + '</a>');
    return l.length ? ' ' + l.join(' · ') : '';
  }
  function allOn(v) { var g = {}; CATS.forEach(function (c) { g[c.id] = c.required ? true : v; }); return g; }

  function banner() {
    root.innerHTML =
      '<div class="pc-box" role="dialog" aria-modal="false" aria-labelledby="pc-t">' +
      '<button class="pc-x" type="button" aria-label="' + T.close + '" title="' + T.close + '">&times;</button>' +
      '<h2 id="pc-t">' + T.title + '</h2><p>' + T.text + links() + '</p>' +
      '<div class="pc-btns"><button type="button" class="pc-sec" data-a="reject">' + T.reject + '</button>' +
      '<button type="button" class="pc-sec" data-a="custom">' + T.customize + '</button>' +
      '<button type="button" data-a="accept">' + T.accept + '</button></div></div>';
    bind();
  }
  function prefs() {
    var g = current();
    var rows = CATS.map(function (c) {
      return '<div class="pc-cat"><label><span>' + c.label + '<small>' + (c.description || '') + '</small></span>' +
        (c.required ? '<em style="font-weight:400;white-space:nowrap">' + T.always + '</em>'
          : '<input type="checkbox" data-c="' + c.id + '"' + (g[c.id] ? ' checked' : '') + '>') + '</label></div>';
    }).join('');
    root.innerHTML =
      '<div class="pc-box" role="dialog" aria-modal="true" aria-labelledby="pc-t">' +
      '<button class="pc-x" type="button" aria-label="' + T.close + '" title="' + T.close + '">&times;</button>' +
      '<h2 id="pc-t">' + T.prefsTitle + '</h2><p>' + links().trim() + '</p><div class="pc-list">' + rows + '</div>' +
      '<div class="pc-btns"><button type="button" class="pc-sec" data-a="reject">' + T.reject + '</button>' +
      '<button type="button" class="pc-sec" data-a="save">' + T.save + '</button>' +
      '<button type="button" data-a="accept">' + T.accept + '</button></div></div>';
    bind();
  }
  function bind() {
    root.style.display = '';
    root.querySelector('.pc-x').onclick = function () { save(state ? current() : allOn(false), state ? 'close' : 'x'); };
    root.querySelectorAll('[data-a]').forEach(function (b) {
      b.onclick = function () {
        var a = b.getAttribute('data-a');
        if (a === 'accept') save(allOn(true), 'accept');
        else if (a === 'reject') save(allOn(false), 'reject');
        else if (a === 'custom') prefs();
        else if (a === 'save') {
          var g = allOn(false);
          root.querySelectorAll('input[data-c]').forEach(function (i) { g[i.getAttribute('data-c')] = i.checked; });
          save(g, 'custom');
        }
      };
    });
    var first = root.querySelector('[data-a="accept"]'); if (first) first.focus({ preventScroll: true });
  }
  function hide() { if (root) { root.style.display = 'none'; root.innerHTML = ''; } reopenBtn(); }
  function reopenBtn() {
    if (C.reopenButton === false || d.getElementById('pc-reopen')) return;
    var b = d.createElement('button'); b.id = 'pc-reopen'; b.type = 'button'; b.textContent = T.reopen;
    b.onclick = open; d.body.appendChild(b);
  }
  function open() { ensureRoot(); prefs(); }
  function ensureRoot() { if (!root) { root = d.createElement('div'); root.id = 'pc-root'; d.body.appendChild(root); } }

  w.PrivacyConsent = {
    open: open,
    get: function () { return state; },
    has: function (cat) { return !!current()[cat]; },
    reset: function () { d.cookie = COOKIE + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/'; location.reload(); }
  };

  if (state) consentMode(current());

  function init() {
    css();
    d.addEventListener('click', function (e) {
      var t = e.target.closest && e.target.closest('[data-pc-open], a[href="#preferenze-cookie"]');
      if (t) { e.preventDefault(); open(); }
    });
    var g = current();
    placeholders(g);
    if (state) { activate(g); reopenBtn(); }
    else { ensureRoot(); banner(); }
  }
  if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', init); else init();
})(window, document);
