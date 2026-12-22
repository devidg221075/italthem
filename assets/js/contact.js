/* ITALTHERM request form: submission by fetch, ?product / ?service prefill, ?sent / ?error messages. Loaded by the contact page and by the product pages (deferred).
   Without JS the form posts to /contact.php and comes back with ?sent=1 or ?error=1 (same page). Plain JS, no globals. */
(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  function init() {
    /* contact form: fetch enhancement, ?product / ?service prefill, ?sent / ?error messages */
    var form = $('form.fl[action="/contact.php"]');
    if (form) {
      var box = $('.fmsg', form), btn = $('button[type=submit]', form), q = new URLSearchParams(location.search);
      var say = function (ok, text) {
        box.className = 'fmsg ' + (ok ? 'ok' : 'bad');
        box.textContent = text;
      };
      /* contact page only: the product (select) and the service (hidden field) the visitor comes from; the line "Request about" follows them */
      var prod = form.elements.product, serv = form.elements.service, ab = $('.about', form);
      var readMap = function (name) { try { return JSON.parse(form.getAttribute(name) || '{}'); } catch (e) { return {}; } };
      var has = function (o, k) { return !!k && Object.prototype.hasOwnProperty.call(o, k); };
      var about = function () {};
      if (serv && prod && ab) {
        var codes = readMap('data-products'), names = readMap('data-services');
        about = function () {
          var x = [];
          if (has(names, serv.value)) x.push(names[serv.value]);
          if (has(codes, prod.value)) x.push(codes[prod.value]);
          ab.textContent = x.length ? form.getAttribute('data-about') + ' ' + x.join(' · ') : '';
          ab.hidden = !x.length;
        };
        if (has(codes, q.get('product'))) prod.value = q.get('product');
        if (has(names, q.get('service'))) serv.value = q.get('service');
        prod.addEventListener('change', about);
        about();
      }
      if (q.get('sent') === '1') say(true, form.getAttribute('data-ok'));
      else if (q.get('error') === '1') say(false, form.getAttribute('data-err'));
      if (window.fetch && window.FormData) {
        form.addEventListener('submit', function (e) {
          if (!form.checkValidity()) return;
          e.preventDefault();
          var txt = btn.firstChild, label = txt.nodeValue; /* text node: the arrow icon stays */
          btn.disabled = true; txt.nodeValue = form.getAttribute('data-sending');
          var done = function (ok, text, field) {
            btn.disabled = false; txt.nodeValue = label;
            say(ok, text);
            if (ok) { form.reset(); if (serv) serv.value = ''; about(); }
            else if (field && form.elements[field] && form.elements[field].focus) form.elements[field].focus();
          };
          fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json', 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().catch(function () { return {}; }); })
            .then(function (d) { d.ok ? done(true, form.getAttribute('data-ok')) : done(false, d.error || form.getAttribute('data-err'), d.field); })
            .catch(function () { done(false, form.getAttribute('data-err')); });
        });
      }
    }

    /* map: nothing is requested from Google until the visitor presses the button; without JS only the plain link is shown */
    var map = $('.map');
    var load = map && $('.mlb', map);
    if (map && load) {
      load.hidden = false;
      load.addEventListener('click', function () {
        var frame = document.createElement('iframe');
        frame.src = map.getAttribute('data-embed');
        frame.title = map.getAttribute('data-title') || '';
        frame.loading = 'lazy';
        frame.referrerPolicy = 'no-referrer';
        frame.setAttribute('allowfullscreen', '');
        var holder = $('.mp', map);
        map.classList.add('on');
        map.appendChild(frame);
        if (holder) holder.hidden = true;
        frame.addEventListener('load', function () { frame.focus(); });
      });
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
