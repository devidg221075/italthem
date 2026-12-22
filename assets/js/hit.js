/* ITALTHERM visit statistics, first party. Loaded only when they are switched on in the back office.
   Anonymous totals for everybody (no identifier); the path of the single visit only after "Accept" (cookie it_stats=yes). Plain JS, no globals. */
(function () {
  'use strict';
  var p = location.pathname;
  if (!/^\/(en|it)\//.test(p) || !navigator.sendBeacon) return;
  var send = function (d) { try { navigator.sendBeacon('/hit.php?p=' + encodeURIComponent(p), new URLSearchParams(d)); } catch (e) { /* never disturb the page */ } };
  var choice = function () { var m = /(?:^|; )it_stats=(yes|no)/.exec(document.cookie); return m ? m[1] : ''; };
  var q = new URLSearchParams(location.search), ref = null, zone = '';
  try { ref = document.referrer ? new URL(document.referrer) : null; } catch (e) { /* no referrer */ }
  try { zone = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) { /* no time zone */ }
  var inside = !!ref && ref.host === location.host;
  var nav = window.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
  var again = !!nav && (nav.type === 'reload' || nav.type === 'back_forward');
  var W = window.innerWidth;
  var from = { r: ref && !inside ? ref.hostname : '', us: q.get('utm_source') || '', um: q.get('utm_medium') || '', uc: q.get('utm_campaign') || '', z: zone };
  var more = function (a, b) { var o = {}, k; for (k in a) o[k] = a[k]; for (k in b) o[k] = b[k]; return o; };

  /* anonymous totals */
  send(more(from, { t: 'a', f: inside && !again ? ref.pathname : '', e: !inside && !again ? '1' : '', w: W < 480 ? 'xs' : W < 768 ? 's' : W < 1024 ? 'm' : W < 1440 ? 'l' : W < 1920 ? 'xl' : 'xxl' }));

  /* single visit, only with consent */
  var KEY = 'it_visit', cur = null, secs = 0, since = 0;
  var load = function () { try { return JSON.parse(sessionStorage.getItem(KEY)); } catch (e) { return null; } };
  var save = function (v) { try { sessionStorage.setItem(KEY, JSON.stringify(v)); return true; } catch (e) { return false; } };
  var start = function () {
    if (cur || choice() !== 'yes' || !window.crypto || !crypto.getRandomValues) return;
    var v = load(), now = Date.now();
    if (!v || !v.id || now - v.at > 1800000) v = { id: Array.prototype.map.call(crypto.getRandomValues(new Uint8Array(16)), function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''), n: 0 };
    var before = v.s || 0; // time on the previous page: a message sent while leaving can get lost
    v.n += 1; v.at = now; v.s = 0;
    if (!save(v)) return;
    cur = v; secs = 0; since = document.visibilityState === 'hidden' ? 0 : now;
    send(more(from, { t: 'v', v: v.id, n: String(v.n), ps: String(before), w: screen.width + 'x' + screen.height, vp: W + 'x' + window.innerHeight }));
  };
  var stop = function () {
    if (!cur) return;
    if (since) { secs += (Date.now() - since) / 1000; since = 0; }
    cur.s = Math.round(secs); save(cur);
    send({ t: 'd', v: cur.id, n: String(cur.n), s: String(cur.s) });
  };
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') stop(); else if (cur) since = Date.now(); });
  window.addEventListener('pagehide', function () { if (since) stop(); });

  /* useful actions, anonymous */
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[href]') : null, h = a ? a.getAttribute('href') : '';
    var k = /^tel:/.test(h) ? 'tel' : /^mailto:/.test(h) ? 'mail' : /\/\/(wa\.me|api\.whatsapp\.com)\//.test(h) ? 'wa' : /\.pdf($|\?)/i.test(h) ? 'pdf' : '';
    if (k) send({ t: 'e', k: k });
  }, true);

  /* notice with Reject / Accept, and "Cookie preferences" in the footer */
  function init() {
    var bar = document.querySelector('.nb[data-consent]');
    if (!bar) return;
    bar.hidden = !!choice();
    var pref = document.querySelector('.cpref');
    Array.prototype.forEach.call(bar.querySelectorAll('button[data-c]'), function (b) {
      b.addEventListener('click', function () {
        var c = b.getAttribute('data-c'), old = load();
        document.cookie = 'it_stats=' + c + '; Max-Age=15552000; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        document.cookie = 'it_notice=; Max-Age=0; Path=/';
        if (c === 'yes') start();
        else {
          if (old && old.id) send({ t: 'x', v: old.id });
          cur = null; since = 0;
          try { sessionStorage.removeItem(KEY); } catch (e) { /* nothing stored */ }
        }
        bar.hidden = true;
        if (pref && bar.getAttribute('data-open')) { bar.removeAttribute('data-open'); pref.focus(); }
      });
    });
    if (pref) pref.addEventListener('click', function () { bar.hidden = false; bar.setAttribute('data-open', '1'); bar.querySelector('button').focus(); });
  }
  start();
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
