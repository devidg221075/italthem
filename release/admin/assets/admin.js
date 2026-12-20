/* Back office helpers: tabs, generic tree editor (JSON <-> form), specs grid, image list, media picker. Vanilla JS, no dependencies. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var el = function (t, a, kids) { var e = document.createElement(t); for (var k in (a || {})) { if (k === 'text') e.textContent = a[k]; else if (k === 'on') { for (var ev in a.on) e.addEventListener(ev, a.on[ev]); } else e.setAttribute(k, a[k]); } (kids || []).forEach(function (c) { e.appendChild(c); }); return e; };
  var dirty = false;
  function mark() { dirty = true; }
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  document.addEventListener('submit', function () { dirty = false; });

  /* ---- tabs */
  $$('.tabs').forEach(function (bar) {
    var btns = $$('button', bar);
    function show(id) { btns.forEach(function (b) { b.classList.toggle('on', b.dataset.t === id); }); $$('.pane').forEach(function (p) { if (p.dataset.group === bar.dataset.group) p.classList.toggle('on', p.id === id); }); try { sessionStorage.setItem('tab:' + location.search, id); } catch (e) {} }
    btns.forEach(function (b) { b.addEventListener('click', function (ev) { ev.preventDefault(); show(b.dataset.t); }); });
    var saved; try { saved = sessionStorage.getItem('tab:' + location.search); } catch (e) {}
    show(btns.some(function (b) { return b.dataset.t === saved; }) ? saved : btns[0].dataset.t);
  });
  document.addEventListener('input', function (e) { if (e.target.closest('form[data-guard]')) mark(); });

  /* ---- tree editor: <div class="tree-ed" data-input="#id" data-schema='{...}'> edits the JSON held in a hidden input */
  var LABELS = { title: 'Titolo', lead: 'Sottotitolo', intro: 'Introduzione', heading: 'Titolo sezione', kicker: 'Etichetta', text: 'Testo', type: 'Tipo', items: 'Voci', level: 'Livello', blocks: 'Blocchi', sections: 'Sezioni', p: 'Paragrafi', h: 'Titolo', file: 'File immagine (percorso, es. assets/img/…)', alt: 'Testo alternativo', caption: 'Didascalia', columns: 'Colonne (intestazioni)', rows: 'Righe (celle)', label: 'Testo del pulsante', url: 'Indirizzo (/percorso o https://…)', cite: 'Fonte', menu_label: 'Voce di menu', ul: 'Elenco puntato', after: 'Testo dopo l’elenco' };
  function label(k) { return LABELS[k] || String(k).replace(/_/g, ' '); }
  function isObj(v) { return v && typeof v === 'object' && !Array.isArray(v); }
  function blank(like) { if (Array.isArray(like)) return []; if (isObj(like)) { var o = {}; for (var k in like) o[k] = blank(like[k]); return o; } return typeof like === 'number' ? 0 : ''; }
  function longText(v, k) { return typeof v === 'string' && (v.length > 70 || v.indexOf('\n') >= 0 || /^(text|body|short|lead|intro|p|description|meta)/.test(String(k))); }
  var BLOCK_TYPES = [['p', 'Paragrafo'], ['h', 'Titoletto'], ['list', 'Elenco puntato'], ['image', 'Immagine'], ['table', 'Tabella'], ['cta', 'Pulsante (CTA)'], ['quote', 'Citazione']];
  var BLOCK_TPL = { p: { type: 'p', text: '' }, h: { type: 'h', text: '' }, list: { type: 'list', items: [''] }, image: { type: 'image', file: '', alt: '', caption: '' }, table: { type: 'table', caption: '', columns: ['', ''], rows: [['', '']] }, cta: { type: 'cta', text: '', label: '', url: '' }, quote: { type: 'quote', text: '', cite: '' } };

  function build(node, ctx) {
    var box = el('div', { 'class': 'tree' });
    function leaf(parent, key, val, set) {
      var wrap = el('div');
      if (key !== null && typeof key === 'string') wrap.appendChild(el('div', { 'class': 'k', text: label(key) }));
      var inp;
      if (typeof val === 'boolean') { inp = el('input', { type: 'checkbox' }); inp.checked = val; inp.addEventListener('change', function () { set(inp.checked); mark(); sync(); }); }
      else if (typeof val === 'number') { inp = el('input', { type: 'number' }); inp.value = val; inp.addEventListener('input', function () { set(Number(inp.value)); mark(); sync(); }); }
      else if (key === 'type' || key === 'level') { var opts = key === 'type' ? BLOCK_TYPES : [['2', 'H2'], ['3', 'H3'], ['4', 'H4'], ['5', 'H5']]; inp = el('select'); opts.forEach(function (o) { var op = el('option', { value: o[0], text: o[1] }); if (String(val) === o[0]) op.selected = true; inp.appendChild(op); }); if (!opts.some(function (o) { return String(val) === o[0]; })) { var ex = el('option', { value: String(val), text: String(val) }); ex.selected = true; inp.appendChild(ex); } inp.addEventListener('change', function () { set(key === 'level' ? Number(inp.value) : inp.value); mark(); sync(); }); }
      else if (longText(val, key)) { inp = el('textarea'); inp.value = val; inp.addEventListener('input', function () { set(inp.value); mark(); sync(); }); }
      else { inp = el('input', { type: 'text' }); inp.value = val == null ? '' : val; inp.addEventListener('input', function () { set(inp.value); mark(); sync(); }); }
      wrap.appendChild(inp); parent.appendChild(wrap);
    }
    function render(parent, val, set, key, depth) {
      if (Array.isArray(val)) {
        var holder = el('div');
        if (typeof key === 'string') holder.appendChild(el('div', { 'class': 'k', text: label(key) }));
        var list = el('div');
        function redraw() {
          list.innerHTML = '';
          val.forEach(function (item, i) {
            var row = el('div', { 'class': 'it' });
            var ctl = el('div', { 'class': 'ctl' }, [
              el('button', { type: 'button', title: 'Su', text: '↑', on: { click: function () { if (i > 0) { val.splice(i - 1, 0, val.splice(i, 1)[0]); mark(); sync(); redraw(); } } } }),
              el('button', { type: 'button', title: 'Giù', text: '↓', on: { click: function () { if (i < val.length - 1) { val.splice(i + 1, 0, val.splice(i, 1)[0]); mark(); sync(); redraw(); } } } }),
              el('button', { type: 'button', title: 'Elimina', text: '✕', on: { click: function () { if (confirm('Eliminare questa voce?')) { val.splice(i, 1); mark(); sync(); redraw(); } } } })
            ]);
            row.appendChild(ctl);
            render(row, item, function (v) { val[i] = v; }, i, depth + 1);
            list.appendChild(row);
          });
        }
        redraw(); holder.appendChild(list);
        var tpl = ctx.schema && ctx.schema[key] ? ctx.schema[key] : (val.length ? blank(val[val.length - 1]) : '');
        holder.appendChild(el('button', { type: 'button', 'class': 'btn s', text: '+ Aggiungi', on: { click: function () { val.push(JSON.parse(JSON.stringify(tpl))); mark(); sync(); redraw(); } } }));
        parent.appendChild(holder);
      } else if (isObj(val)) {
        var o = el('div', { 'class': depth > 0 ? '' : '' });
        if (typeof key === 'string') o.appendChild(el('div', { 'class': 'k', text: label(key) }));
        var inner = depth > 0 ? el('div', { 'class': 'tree' }) : o;
        var isBlock = typeof val.type === 'string' && BLOCK_TPL[val.type] !== undefined;
        function drawObj() {
          inner.innerHTML = '';
          Object.keys(val).forEach(function (k) {
            render(inner, val[k], function (v) {
              if (k === 'type' && isBlock && BLOCK_TPL[v]) {
                var keep = val.text, tpl = JSON.parse(JSON.stringify(BLOCK_TPL[v]));
                if (typeof keep === 'string' && typeof tpl.text === 'string') tpl.text = keep;
                Object.keys(val).forEach(function (x) { delete val[x]; });
                Object.keys(tpl).forEach(function (x) { val[x] = tpl[x]; });
                drawObj();
              } else { val[k] = v; }
            }, k, depth + 1);
          });
        }
        drawObj();
        if (inner !== o) o.appendChild(inner);
        parent.appendChild(o);
      } else { leaf(parent, key, val, set); }
    }
    render(box, node, function () {}, ctx.root || null, 0);
    return box;
  }
  var ROOTS = [];
  function sync() { ROOTS.forEach(function (r) { r.input.value = JSON.stringify(r.data); }); }
  $$('.tree-ed').forEach(function (host) {
    var input = $(host.dataset.input); var data; try { data = JSON.parse(input.value); } catch (e) { data = {}; }
    var schema = host.dataset.schema ? JSON.parse(host.dataset.schema) : {};
    var root = { input: input, data: data }; ROOTS.push(root);
    host.appendChild(build(data, { schema: schema, root: host.dataset.root || null }));
  });
  $$('form').forEach(function (f) { f.addEventListener('submit', sync); });

  /* ---- specs grid: <div class="specs-ed" data-input="#id"> value {columns:[], rows:[{label, values:[]}]} */
  $$('.specs-ed').forEach(function (host) {
    var input = $(host.dataset.input); var d; try { d = JSON.parse(input.value); } catch (e) { d = { columns: [], rows: [] }; }
    d.columns = d.columns || []; d.rows = d.rows || [];
    var wrap = el('div', { 'class': 'spec' });
    function ta(v, fn, ph) { var t = el('textarea', { rows: 1, placeholder: ph || '' }); t.value = v; t.addEventListener('input', function () { fn(t.value); mark(); save(); }); return t; }
    function save() { input.value = JSON.stringify(d); }
    function draw() {
      wrap.innerHTML = '';
      var tb = el('table'); var hr = el('tr'); hr.appendChild(el('th', {}, [el('textarea', { rows: 1, disabled: 'disabled', text: 'Caratteristica / Feature' })]));
      d.columns.forEach(function (c, i) {
        var th = el('th'); th.appendChild(ta(c, function (v) { d.columns[i] = v; }, 'Modello'));
        th.appendChild(el('button', { type: 'button', 'class': 'btn s', text: '✕ colonna', on: { click: function () { if (confirm('Eliminare la colonna ' + (c || '') + '?')) { d.columns.splice(i, 1); d.rows.forEach(function (r) { r.values.splice(i, 1); }); mark(); save(); draw(); } } } }));
        hr.appendChild(th);
      });
      hr.appendChild(el('th', { 'class': 'x' })); tb.appendChild(hr);
      d.rows.forEach(function (r, ri) {
        var tr = el('tr'); var th = el('th'); th.appendChild(ta(r.label, function (v) { r.label = v; }, 'Voce')); tr.appendChild(th);
        d.columns.forEach(function (c, ci) { var td = el('td'); td.appendChild(ta(r.values[ci] == null ? '' : r.values[ci], function (v) { r.values[ci] = v; })); tr.appendChild(td); });
        var x = el('td', { 'class': 'x' }); x.appendChild(el('button', { type: 'button', title: 'Su', text: '↑', 'class': 'btn s', on: { click: function () { if (ri > 0) { d.rows.splice(ri - 1, 0, d.rows.splice(ri, 1)[0]); mark(); save(); draw(); } } } }));
        x.appendChild(el('button', { type: 'button', title: 'Elimina riga', text: '✕', 'class': 'btn s d', on: { click: function () { if (confirm('Eliminare la riga?')) { d.rows.splice(ri, 1); mark(); save(); draw(); } } } }));
        tr.appendChild(x); tb.appendChild(tr);
      });
      wrap.appendChild(tb);
    }
    draw(); host.appendChild(wrap);
    host.appendChild(el('div', { 'class': 'row', style: 'margin-top:10px' }, [
      el('button', { type: 'button', 'class': 'btn s', text: '+ Riga', on: { click: function () { d.rows.push({ label: '', values: d.columns.map(function () { return ''; }) }); mark(); save(); draw(); } } }),
      el('button', { type: 'button', 'class': 'btn s', text: '+ Colonna (modello)', on: { click: function () { d.columns.push(''); d.rows.forEach(function (r) { r.values.push(''); }); mark(); save(); draw(); } } })
    ]));
    save();
  });

  /* ---- image list for products + media picker */
  var picker = $('#picker');
  $$('.imgs-ed').forEach(function (host) {
    var input = $(host.dataset.input); var list; try { list = JSON.parse(input.value); } catch (e) { list = []; }
    var thumbs = JSON.parse(host.dataset.thumbs || '{}');
    var grid = el('div', { 'class': 'imgs' }); host.appendChild(grid);
    function name(u) { try { return decodeURIComponent(String(u).split(/[?#]/)[0].split('/').pop()); } catch (e) { return u; } }
    function save() { input.value = JSON.stringify(list); }
    function draw() {
      grid.innerHTML = '';
      list.forEach(function (u, i) {
        var n = name(u); var t = thumbs[n];
        var c = el('div', { 'class': 'im' }, [t ? el('img', { src: t, alt: '', loading: 'lazy' }) : el('img', { alt: '', src: 'data:image/gif;base64,R0lGODlhAQABAAAAACw=' }), el('div', { text: (i + 1) + '. ' + n + (t ? '' : ' (non ottimizzata)') })]);
        c.appendChild(el('div', { 'class': 'ctl' }, [
          el('button', { type: 'button', 'class': 'btn s', text: '←', title: 'Sposta prima', on: { click: function () { if (i > 0) { list.splice(i - 1, 0, list.splice(i, 1)[0]); mark(); save(); draw(); } } } }),
          el('button', { type: 'button', 'class': 'btn s', text: '→', title: 'Sposta dopo', on: { click: function () { if (i < list.length - 1) { list.splice(i + 1, 0, list.splice(i, 1)[0]); mark(); save(); draw(); } } } }),
          el('button', { type: 'button', 'class': 'btn s d', text: '✕', title: 'Rimuovi dalla scheda', on: { click: function () { list.splice(i, 1); mark(); save(); draw(); } } })
        ]));
        grid.appendChild(c);
      });
    }
    draw(); save();
    var add = el('button', { type: 'button', 'class': 'btn', text: '+ Aggiungi foto dalla libreria', style: 'margin-top:12px', on: { click: function () {
      var g = $('#picker .imgs'); g.innerHTML = '';
      JSON.parse($('#picker').dataset.all).forEach(function (m) {
        var c = el('div', { 'class': 'im pick' }, [el('img', { src: m.thumb, alt: '', loading: 'lazy' }), el('div', { text: m.file })]);
        c.addEventListener('click', function () { list.push(m.file); thumbs[m.file] = m.thumb; mark(); save(); draw(); picker.close(); });
        g.appendChild(c);
      });
      picker.showModal();
    } } });
    host.appendChild(add);
  });
  var pc = $('#picker .close'); if (pc) pc.addEventListener('click', function () { picker.close(); });

  /* ---- confirm links/buttons */
  document.addEventListener('click', function (e) { var c = e.target.closest('[data-confirm]'); if (c && !confirm(c.dataset.confirm)) e.preventDefault(); });
  /* ---- publish flash */
  $$('[data-copy]').forEach(function (b) { b.addEventListener('click', function () { navigator.clipboard && navigator.clipboard.writeText(b.dataset.copy); b.textContent = 'Copiato'; }); });
})();
