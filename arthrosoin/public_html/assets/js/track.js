/* ArthroSoin – attribution + Meta / TikTok pixels with consent. No personal data leaves the page before the visitor accepts. */
(function () {
  'use strict';
  var CFG = (window.ARTHRO && window.ARTHRO.track) || {};
  var KEY_ATT = 'arthro_att', KEY_CONSENT = 'arthro_consent';
  var PARAMS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'utm_id', 'fbclid', 'ttclid', 'gclid'];
  var store = {
    get: function (k) { try { return JSON.parse(localStorage.getItem(k)); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };

  /* ---------- attribution: keep the last ad click for 30 days ---------- */
  function captureAttribution() {
    var q = new URLSearchParams(location.search), found = {}, any = false;
    PARAMS.forEach(function (p) { var v = q.get(p); if (v) { found[p] = v.slice(0, 300); any = true; } });
    var prev = store.get(KEY_ATT);
    var fresh = prev && prev.ts && (Date.now() - prev.ts) < 30 * 864e5;
    if (any) {
      found.ts = Date.now();
      found.landing_url = location.href.slice(0, 1000);
      found.referrer = (document.referrer || '').slice(0, 1000);
      if (found.fbclid) found.fbc = 'fb.1.' + Date.now() + '.' + found.fbclid;
      store.set(KEY_ATT, found);
    } else if (!fresh) {
      store.set(KEY_ATT, { ts: Date.now(), landing_url: location.href.slice(0, 1000), referrer: (document.referrer || '').slice(0, 1000) });
    }
  }
  function cookie(name) {
    var m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
    return m ? decodeURIComponent(m[1]) : '';
  }
  function attribution() {
    var a = store.get(KEY_ATT) || {}, out = {};
    PARAMS.concat(['landing_url', 'referrer', 'fbc']).forEach(function (k) { if (a[k]) out[k] = a[k]; });
    if (cookie('_fbc')) out.fbc = cookie('_fbc');
    if (cookie('_fbp')) out.fbp = cookie('_fbp');
    if (cookie('_ttp')) out.ttp = cookie('_ttp');
    return out;
  }
  captureAttribution();

  /* ---------- consent ---------- */
  var consent = CFG.consent ? store.get(KEY_CONSENT) : 'yes'; // 'yes' | 'no' | null
  var loaded = false, queue = [];

  function loadPixels() {
    if (loaded) return; loaded = true;
    if (CFG.meta) {
      /* Meta Pixel base code */
      !function (f, b, e, v, n, t, s) { if (f.fbq) return; n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
        if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = []; t = b.createElement(e); t.async = !0;
        t.src = v; s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s); }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
      var am = (window.ARTHRO_ORDER && window.ARTHRO_ORDER.ph_meta) ? { ph: window.ARTHRO_ORDER.ph_meta } : {};
      window.fbq('init', CFG.meta, am);
      window.fbq('track', 'PageView');
    }
    if (CFG.tiktok) {
      /* TikTok Pixel base code */
      !function (w, d, t) { w.TiktokAnalyticsObject = t; var ttq = w[t] = w[t] || []; ttq.methods = ['page', 'track', 'identify', 'instances', 'debug', 'on', 'off', 'once', 'ready', 'alias', 'group', 'enableCookie', 'disableCookie', 'holdConsent', 'revokeConsent', 'grantConsent'];
        ttq.setAndDefer = function (t, e) { t[e] = function () { t.push([e].concat(Array.prototype.slice.call(arguments, 0))); }; };
        for (var i = 0; i < ttq.methods.length; i++) ttq.setAndDefer(ttq, ttq.methods[i]);
        ttq.instance = function (t) { for (var e = ttq._i[t] || [], n = 0; n < ttq.methods.length; n++) ttq.setAndDefer(e, ttq.methods[n]); return e; };
        ttq.load = function (e, n) { var r = 'https://analytics.tiktok.com/i18n/pixel/events.js'; ttq._i = ttq._i || {}; ttq._i[e] = []; ttq._i[e]._u = r; ttq._t = ttq._t || {}; ttq._t[e] = +new Date(); ttq._o = ttq._o || {}; ttq._o[e] = n || {};
          var o = d.createElement('script'); o.type = 'text/javascript'; o.async = !0; o.src = r + '?sdkid=' + e + '&lib=' + t; var a = d.getElementsByTagName('script')[0]; a.parentNode.insertBefore(o, a); };
        ttq.load(CFG.tiktok); ttq.page(); }(window, document, 'ttq');
      if (window.ARTHRO_ORDER && window.ARTHRO_ORDER.ph_tt) window.ttq.identify({ phone_number: window.ARTHRO_ORDER.ph_tt });
    }
    var q = queue; queue = [];
    q.forEach(function (ev) { send(ev[0], ev[1], ev[2]); });
  }

  function send(name, p, opt) {
    opt = opt || {};
    if (CFG.meta && window.fbq && opt.meta !== false) {
      window.fbq('track', opt.metaName || name, p.meta || {}, opt.eventID ? { eventID: opt.eventID } : undefined);
    }
    if (CFG.tiktok && window.ttq && opt.tiktok !== false) {
      var tp = p.tiktok || {};
      if (opt.eventID) window.ttq.track(opt.tiktokName || name, tp, { event_id: opt.eventID });
      else window.ttq.track(opt.tiktokName || name, tp);
    }
  }

  /** Public API: ArthroTrack.event(name, {meta:{}, tiktok:{}}, {eventID, metaName, tiktokName, once}) */
  var fired = {};
  function event(name, p, opt) {
    opt = opt || {};
    if (!CFG.meta && !CFG.tiktok) return;
    var onceKey = opt.once ? 'arthro_ev_' + opt.once : null;
    if (onceKey) {
      if (fired[onceKey]) return;
      try { if (localStorage.getItem(onceKey)) return; localStorage.setItem(onceKey, '1'); } catch (e) {}
      fired[onceKey] = 1;
    }
    if (consent === 'no') return;
    if (!loaded) { queue.push([name, p || {}, opt]); return; }
    send(name, p || {}, opt);
  }

  function setConsent(v) {
    consent = v; store.set(KEY_CONSENT, v);
    var box = document.getElementById('consent'); if (box) box.hidden = true;
    document.body.classList.remove('has-consent');
    if (v === 'yes') loadPixels(); else queue = [];
  }

  function init() {
    var box = document.getElementById('consent');
    if (!CFG.meta && !CFG.tiktok) return; // nothing to measure: no banner needed
    if (consent === 'yes') loadPixels();
    else if (consent === null && box) { box.hidden = false; document.body.classList.add('has-consent'); }
    document.querySelectorAll('.js-consent').forEach(function (b) {
      b.addEventListener('click', function () { setConsent(b.getAttribute('data-v')); });
    });
  }
  document.addEventListener('click', function (e) {
    var t = e.target.closest && e.target.closest('.js-consent-reset');
    if (!t) return;
    try { localStorage.removeItem(KEY_CONSENT); } catch (er) {}
    var box = document.getElementById('consent'); if (box) box.hidden = false;
    consent = null;
  });

  window.ArthroTrack = { event: event, attribution: attribution, init: init, cfg: CFG };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
