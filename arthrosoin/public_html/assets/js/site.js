(function () {
  'use strict';
  var A = window.ARTHRO || {}, T = window.ArthroTrack, CFG = (A.track || {});
  var loadedAt = Date.now();
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---------- content protection (deterrent: a browser cannot fully stop screenshots) ---------- */
  var isField = function (el) { return el && el.closest && el.closest('input, textarea, select'); };
  ['contextmenu', 'dragstart', 'selectstart'].forEach(function (ev) {
    document.addEventListener(ev, function (e) { if (!isField(e.target)) e.preventDefault(); });
  });
  ['copy', 'cut'].forEach(function (ev) {
    document.addEventListener(ev, function (e) { e.preventDefault(); });
  });
  document.addEventListener('keydown', function (e) {
    var k = (e.key || '').toLowerCase();
    if ((e.ctrlKey || e.metaKey) && ['c', 'x', 's', 'u', 'p', 'a'].indexOf(k) !== -1 && !(k === 'a' && isField(e.target))) e.preventDefault();
    if (k === 'f12' || ((e.ctrlKey || e.metaKey) && e.shiftKey && ['i', 'j', 'c'].indexOf(k) !== -1)) e.preventDefault();
  });
  document.addEventListener('keyup', function (e) {
    if (e.key === 'PrintScreen' && navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText('').catch(function () {});
  });

  /* ---------- tracking: ViewContent ---------- */
  if (T) {
    var vc = { content_ids: [CFG.contentId], content_type: 'product', content_name: CFG.contentName, currency: CFG.currency };
    if (CFG.value != null) vc.value = CFG.value;
    T.event('ViewContent', {
      meta: vc,
      tiktok: { contents: [{ content_id: CFG.contentId, content_type: 'product', content_name: CFG.contentName }], currency: CFG.currency, value: CFG.value != null ? CFG.value : undefined }
    });
  }

  /* ---------- order buttons + sticky CTA ---------- */
  var order = $('#order');
  $$('.js-order').forEach(function (a) {
    a.addEventListener('click', function (e) {
      if (!order) return;
      e.preventDefault();
      order.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
      // if lazy images above changed the layout during the scroll, land exactly on the form
      setTimeout(function () { if (Math.abs(order.getBoundingClientRect().top) > 4) order.scrollIntoView({ block: 'start' }); }, 1100);
      history.replaceState(null, '', '#order');
    });
  });

  var sticky = $('#sticky'), heroCta = $('.hero');
  if (sticky && 'IntersectionObserver' in window && heroCta && order) {
    sticky.hidden = false;
    var heroVisible = true, orderVisible = false;
    var upd = function () { sticky.classList.toggle('is-on', !heroVisible && !orderVisible); };
    new IntersectionObserver(function (en) { heroVisible = en[0].isIntersecting; upd(); }).observe(heroCta);
    new IntersectionObserver(function (en) { orderVisible = en[0].isIntersecting; upd(); }, { rootMargin: '0px 0px -10% 0px' }).observe(order);
  }

  /* ---------- checkout ---------- */
  var form = $('#orderForm');
  if (!form) return;
  var btn = $('#submitBtn'), btnText = btn.textContent;
  var cur = A.cur || 'درهم';
  var fmt = function (n) { return (Math.round(n * 100) / 100).toLocaleString('fr-MA').replace(/ | /g, ' ') + ' ' + cur; };

  function selectedOffer() { return form.querySelector('input[name=offer]:checked') || form.querySelector('input[name=offer]'); }
  function updateTotals() {
    var o = selectedOffer(); if (!o) return;
    var price = o.dataset.price === '' ? null : parseFloat(o.dataset.price);
    var label = o.closest('.offer').querySelector('.offer__label').textContent.trim();
    $('#tOffer').textContent = label;
    $('#tPrice').textContent = price == null ? 'يُؤكَّد هاتفياً' : fmt(price);
    $('#tTotal').textContent = price == null ? 'يُؤكَّد هاتفياً' : fmt(price + (A.fee || 0));
  }
  $$('input[name=offer]', form).forEach(function (r) { r.addEventListener('change', updateTotals); });

  function toLatinDigits(s) {
    return String(s).replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 0x0660; })
                    .replace(/[۰-۹]/g, function (d) { return d.charCodeAt(0) - 0x06F0; });
  }
  function normPhone(raw) {
    var d = toLatinDigits(raw).replace(/[^\d+]/g, '');
    if (d.indexOf('+212') === 0) d = '0' + d.slice(4);
    else if (d.indexOf('00212') === 0) d = '0' + d.slice(5);
    else if (d.indexOf('212') === 0 && d.length === 12) d = '0' + d.slice(3);
    if (!/^0[5-7]\d{8}$/.test(d) || /^0[5-7](\d)\1{7}$/.test(d)) return null;
    return d;
  }
  var rules = {
    name: function (v) { v = v.trim(); return v.length >= 3 && /\p{L}/u.test(v) ? '' : 'المرجو كتابة الاسم الكامل.'; },
    phone: function (v) { return normPhone(v) ? '' : 'رقم الهاتف غير صحيح. مثال: 0612345678'; },
    city: function (v) { v = v.trim(); return v.length >= 2 && /\p{L}/u.test(v) ? '' : 'المرجو كتابة المدينة.'; },
    address: function (v) { return v.trim().length >= 6 ? '' : 'المرجو كتابة العنوان الكامل (الحي، الشارع، رقم المنزل).'; }
  };
  function setErr(name, msg) {
    var el = $('#e-' + name), f = form.elements[name];
    if (el) el.textContent = msg || '';
    if (f && f.closest('.field')) {
      f.closest('.field').classList.toggle('is-invalid', !!msg);
      f.setAttribute('aria-invalid', msg ? 'true' : 'false');
      if (el) f.setAttribute('aria-describedby', 'e-' + name);
    }
  }
  /* checkout: information must be typed, not pasted (same rule as the other shops) */
  Object.keys(rules).forEach(function (n) {
    var f = form.elements[n];
    ['paste', 'drop'].forEach(function (ev) {
      f.addEventListener(ev, function (e) {
        e.preventDefault();
        var el = $('#e-' + n); if (el) { el.textContent = 'المرجو كتابة المعلومات يدوياً (اللصق غير مسموح).'; el.classList.add('paste-hint'); }
      });
    });
  });
  Object.keys(rules).forEach(function (n) {
    var f = form.elements[n];
    f.addEventListener('blur', function () { if (f.value) setErr(n, rules[n](f.value)); });
    f.addEventListener('input', function () { if (f.closest('.field').classList.contains('is-invalid')) setErr(n, rules[n](f.value)); });
  });

  var started = false;
  form.addEventListener('focusin', function () {
    if (started || !T) return; started = true;
    var o = selectedOffer(), price = o && o.dataset.price !== '' ? parseFloat(o.dataset.price) : undefined;
    T.event('InitiateCheckout', {
      meta: { content_ids: [CFG.contentId], content_type: 'product', currency: CFG.currency, value: price, num_items: 1 },
      tiktok: { contents: [{ content_id: CFG.contentId, content_type: 'product' }], currency: CFG.currency, value: price }
    });
  });

  /* one key per checkout attempt: a retry after a network error re-uses it, so the server never stores the order twice */
  function idemKey() {
    var k = null;
    try { k = sessionStorage.getItem('arthro_idem'); } catch (e) {}
    if (!k) {
      k = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : (Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2));
      try { sessionStorage.setItem('arthro_idem', k); } catch (e) {}
    }
    return k;
  }

  var busy = false;
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (busy) return;
    $('#e-form').textContent = '';
    var first = null;
    Object.keys(rules).forEach(function (n) {
      var msg = rules[n](form.elements[n].value); setErr(n, msg);
      if (msg && !first) first = form.elements[n];
    });
    if (first) { first.focus(); return; }

    busy = true; btn.disabled = true; btn.textContent = 'جاري تأكيد الطلب…';
    var payload = {
      name: form.elements.name.value, phone: toLatinDigits(form.elements.phone.value), city: form.elements.city.value,
      address: form.elements.address.value, offer: (selectedOffer() || {}).value, website: form.elements.website.value,
      csrf: form.elements.csrf.value, ft: form.elements.ft.value, idem: idemKey(), att: T ? T.attribution() : {}
    };
    var wait = Math.max(0, 3200 - (Date.now() - loadedAt));
    setTimeout(function () {
      fetch('/api/order.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(payload) })
        .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'server' }; }).then(function (j) { j._status = r.status; return j; }); })
        .then(function (j) {
          if (j.ok) {
            try { sessionStorage.removeItem('arthro_idem'); } catch (er) {}
            btn.textContent = 'تم تسجيل الطلب ✓';
            location.replace(j.redirect || '/thankyou');
            return;
          }
          if (j.fields) Object.keys(j.fields).forEach(function (n) { if (rules[n]) setErr(n, j.fields[n]); else $('#e-form').textContent = j.fields[n]; });
          else $('#e-form').textContent = j.message || 'تعذر تسجيل الطلب. المرجو إعادة المحاولة.';
          if (j._status === 419) setTimeout(function () { location.reload(); }, 1800);
          unlock();
        })
        .catch(function () {
          $('#e-form').textContent = 'تعذر الاتصال. تحقق من الإنترنت ثم اضغط مرة أخرى (لن يتم تسجيل الطلب مرتين).';
          unlock();
        });
    }, wait);
  });
  function unlock() { busy = false; btn.disabled = false; btn.textContent = btnText; }
})();
