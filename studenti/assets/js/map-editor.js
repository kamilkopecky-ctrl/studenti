/* Editor pojmové mapy (JSON Canvas) – tvary, piktogramy, styly vazeb, rychlé ovládání jako v Miru. */
(function () {
  'use strict';
  var M = window.MAPED, wrap = document.querySelector('[data-map]');
  if (!M || !wrap || !window.MapView) return;
  var PAL = [['', 'bez barvy'], ['1', 'červená'], ['2', 'oranžová'], ['3', 'žlutá'], ['4', 'zelená'], ['5', 'tyrkysová'], ['6', 'fialová'], ['#2A5BA8', 'modrá'], ['#E86FA8', 'růžová'], ['#8A6A4F', 'hnědá'], ['#5B6576', 'šedá']];
  var HEX = { '1': '#E5484D', '2': '#F28C28', '3': '#E0B000', '4': '#2E9E5B', '5': '#18A0C8', '6': '#7B4CC2' };
  var saved = document.querySelector('[data-saved]'), timer = null, connectFrom = null, sel = null, selE = null;
  var mv;
  function $(q, r) { return (r || document).querySelector(q); }
  function $$(q, r) { return Array.prototype.slice.call((r || document).querySelectorAll(q)); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  /* ── ukládání + historie (Ctrl+Z / Ctrl+Y); dávka změn během 0,7 s = jeden krok */
  var undo = [], redo = [], last = JSON.stringify(M.data);
  function commit() { var cur = JSON.stringify(mv.data); if (cur !== last) { undo.push(last); if (undo.length > 80) undo.shift(); redo = []; last = cur; } histUi(); }
  function histUi() { $('[data-undo]').disabled = !undo.length; $('[data-redo]').disabled = !redo.length; }
  function save() {
    saved.textContent = 'Neuloženo…'; clearTimeout(timer);
    timer = setTimeout(flush, 700);
  }
  function flush() {
    clearTimeout(timer); timer = null; commit();
    saved.textContent = 'Ukládám…';
    return pstApi('admin/api/map/' + M.id + '/save', { data: mv.data }).then(function (j) { saved.textContent = j.error ? 'Chyba ukládání' : 'Uloženo'; if (j.error) toast(j.error, true); });
  }
  function travel(from, to) {
    if (timer) { clearTimeout(timer); timer = null; commit(); }
    if (!from.length) return;
    to.push(last); last = from.pop();
    mv.data = JSON.parse(last); mv.sel = null; mv.selEdge = null; rerender(); fill(null); fillEdge(null);
    histUi(); saved.textContent = 'Ukládám…';
    pstApi('admin/api/map/' + M.id + '/save', { data: mv.data }).then(function (j) { saved.textContent = j.error ? 'Chyba ukládání' : 'Uloženo'; });
  }
  $('[data-undo]').addEventListener('click', function () { travel(undo, redo); });
  $('[data-redo]').addEventListener('click', function () { travel(redo, undo); });

  function uid(p) { return p + Math.random().toString(36).slice(2, 9); }
  var form = $('[data-node-form]'), none = $('[data-none]'), eform = $('[data-edge-form]');

  function colorsHtml(cur) {
    var h = PAL.map(function (c) { var bg = c[0] ? (HEX[c[0]] || c[0]) : ''; return '<button type="button" class="' + (c[0] ? '' : 'none') + ((cur || '') === c[0] ? ' on' : '') + '" data-c="' + c[0] + '" title="' + c[1] + '"' + (bg ? ' style="background:' + bg + '"' : '') + '></button>'; }).join('');
    var custom = cur && !HEX[cur] && !PAL.some(function (c) { return c[0] === cur; }) ? cur : '';
    return h + '<input type="color" data-c-custom value="' + (custom || '#2A5BA8') + '" title="Vlastní barva">';
  }
  function segSet(box, v) { $$('button', box).forEach(function (b) { b.classList.toggle('on', b.dataset.v === (v == null ? '' : String(v))); }); }
  function icBox(ic) { var b = $('[data-n-ic-box]'); b.innerHTML = ic ? window.mapIconHtml(ic, 'mp-ic-in') : '<span class="hint" style="font-size:12px">—</span>'; }

  function fill(n) {
    sel = n;
    form.hidden = !n; none.hidden = !!n || !!selE;
    if (!n) return;
    fillEdge(null, true);
    var me0 = n.type === 'text' && !n.video ? window.mapNodeMedia(n, M.media) : null;
    var p = me0 && me0.video ? mapSplitText({ text: window.mapTextNoVideo(n.text, me0.video) }) : mapSplitText(n);
    $('[data-n-title]', form).value = n.type === 'group' ? (n.label || '') : p[0];
    $('[data-n-note]', form).value = p[1];
    var isG = n.type === 'group';
    $('[data-n-image]', form).closest('.field').hidden = isG;
    $('[data-n-video]', form).closest('.field').hidden = isG;
    $('[data-n-shape]', form).closest('.field').hidden = isG;
    $('[data-n-ic-box]', form).closest('.field').hidden = isG;
    var me = window.mapNodeMedia(n, M.media);
    $('[data-n-image]', form).value = n.image || (n.type === 'file' && me.image ? n.file : '') || '';
    $('[data-n-video]', form).value = n.video || me.video || '';
    imgPrev(me.image);
    $('[data-n-w]', form).value = n.width; $('[data-n-h]', form).value = n.height;
    $('[data-n-colors]', form).innerHTML = colorsHtml(n.color);
    $('[data-n-solid]', form).checked = n.fill === 'solid';
    $('[data-n-solid]', form).closest('label').hidden = !n.color || n.shape === 'note' || n.shape === 'icon' || n.shape === 'plain';
    segSet($('[data-n-shape]', form), n.shape || '');
    icBox(n.icon); $('[data-n-ic-del]', form).hidden = !n.icon; $('[data-n-ic-pos]', form).hidden = !n.icon || n.shape === 'icon';
    $('[data-n-ic-pos]', form).value = n.iconPos || '';
    var ed = $('[data-n-edges]', form);
    var es = mv.data.edges.filter(function (e) { return e.fromNode === n.id || e.toNode === n.id; });
    ed.innerHTML = es.length ? '' : '<p class="hint">Žádné vazby. Táhněte za žlutý bod na okraji pojmu, nebo použijte „Propojit“.</p>';
    es.forEach(function (e) {
      var o = mv.byId(e.fromNode === n.id ? e.toNode : e.fromNode);
      var row = document.createElement('div'); row.className = 'multi-row';
      row.innerHTML = '<span class="hint" style="min-width:110px;cursor:pointer" title="Upravit vazbu">' + (e.fromNode === n.id ? '→ ' : '← ') + '</span><input placeholder="popisek vazby" value="">' + '<button type="button" class="btn btn-ghost btn-sm btn-icon" aria-label="Smazat vazbu">✕</button>';
      row.querySelector('span').textContent += (mapSplitText(o)[0] || o.label || '…').slice(0, 30);
      row.querySelector('span').addEventListener('click', function () { mv.selectEdge(e.id); });
      var inp = row.querySelector('input'); inp.value = e.label || '';
      inp.addEventListener('input', function () { e.label = inp.value; mv.drawEdges(); save(); });
      row.querySelector('button').addEventListener('click', function () { mv.data.edges = mv.data.edges.filter(function (x) { return x !== e; }); mv.drawEdges(); fill(n); save(); });
      ed.appendChild(row);
    });
  }
  function nodeName(id) { var o = mv.byId(id); return o ? (mapSplitText(o)[0] || o.label || '…').slice(0, 40) : '…'; }
  function fillEdge(e, quiet) {
    selE = e;
    eform.hidden = !e;
    if (!e) { if (!quiet) none.hidden = !!sel; return; }
    form.hidden = true; none.hidden = true; sel = null;
    $('[data-e-ends]').textContent = nodeName(e.fromNode) + '  →  ' + nodeName(e.toNode);
    $('[data-e-label]').value = e.label || '';
    segSet($('[data-e-shape]'), e.shape || ''); segSet($('[data-e-dash]'), e.dash || ''); segSet($('[data-e-width]'), e.width || '');
    segSet($('[data-e-arrows]'), e.toEnd === 'none' && e.fromEnd !== 'arrow' ? 'none' : e.fromEnd === 'arrow' ? 'both' : 'to');
    $('[data-e-colors]').innerHTML = colorsHtml(e.color);
  }
  function edgeChanged() { mv.drawEdges(); save(); }
  $('[data-e-label]').addEventListener('input', function () { if (!selE) return; selE.label = this.value; edgeChanged(); });
  [['[data-e-shape]', 'shape'], ['[data-e-dash]', 'dash'], ['[data-e-width]', 'width']].forEach(function (d) {
    $(d[0]).addEventListener('click', function (ev) { var b = ev.target.closest('button'); if (!b || !selE) return; if (b.dataset.v) selE[d[1]] = d[1] === 'width' ? +b.dataset.v : b.dataset.v; else delete selE[d[1]]; segSet(this, b.dataset.v); edgeChanged(); });
  });
  $('[data-e-arrows]').addEventListener('click', function (ev) {
    var b = ev.target.closest('button'); if (!b || !selE) return;
    var v = b.dataset.v; delete selE.fromEnd; selE.toEnd = 'arrow';
    if (v === 'both') selE.fromEnd = 'arrow'; if (v === 'none') selE.toEnd = 'none';
    segSet(this, v); edgeChanged();
  });
  function colorPick(box, apply) {
    box.addEventListener('click', function (ev) { var b = ev.target.closest('button[data-c]'); if (!b) return; apply(b.dataset.c); });
    box.addEventListener('input', function (ev) { if (ev.target.matches('[data-c-custom]')) apply(ev.target.value); });
  }
  colorPick($('[data-e-colors]'), function (c) { if (!selE) return; if (c) selE.color = c; else delete selE.color; $('[data-e-colors]').innerHTML = colorsHtml(selE.color); edgeChanged(); });
  $('[data-e-rev]').addEventListener('click', function () { if (!selE) return; var f = selE.fromNode; selE.fromNode = selE.toNode; selE.toNode = f; var fs = selE.fromSide; selE.fromSide = selE.toSide; selE.toSide = fs; if (!selE.fromSide) delete selE.fromSide; if (!selE.toSide) delete selE.toSide; fillEdge(selE); edgeChanged(); });
  $('[data-e-del]').addEventListener('click', function () { if (!selE) return; var id = selE.id; mv.data.edges = mv.data.edges.filter(function (x) { return x.id !== id; }); mv.selEdge = null; fillEdge(null); mv.drawEdges(); save(); });

  function imgPrev(src) { var b = $('[data-n-image-prev]', form); b.innerHTML = src ? '<img src="' + src.replace(/"/g, '&quot;') + '" alt=""><button type="button" class="btn btn-ghost btn-sm" data-n-image-del>Odebrat obrázek</button>' : ''; }
  function rerender() { mv.fitCells(sel && sel.id); var s = mv.sel; var tx = mv.tx, ty = mv.ty, sc = mv.scale, ox = mv.ox, oy = mv.oy; mv.render(); mv.tx = tx + (ox - mv.ox) * sc; mv.ty = ty + (oy - mv.oy) * sc; mv.apply(); if (s && mv.byId(s)) mv.select(s); }
  function link(a, b) {
    if (a === b || mv.data.edges.some(function (e) { return (e.fromNode === a && e.toNode === b) || (e.fromNode === b && e.toNode === a); })) return null;
    var e = { id: uid('e'), fromNode: a, toNode: b, toEnd: 'arrow' }; mv.data.edges.push(e); return e;
  }
  /* nový pojem; kind: '' | 'note' | 'icon'; přebírá barvu a tvar od vzoru */
  function newNode(x, y, kind, like) {
    var n = { id: uid('n'), type: 'text', x: Math.round(x / 10) * 10, y: Math.round(y / 10) * 10, width: 220, height: 70, text: kind === 'icon' ? '' : kind === 'note' ? 'Poznámka' : 'Nový pojem' };
    if (kind === 'note') { n.shape = 'note'; n.width = 200; n.height = 140; n.color = '3'; n.fixed = 1; }
    if (kind === 'icon') { n.shape = 'icon'; n.width = 110; n.height = 110; n.icon = 'l:lightbulb'; }
    if (like && !kind) { if (like.color) n.color = like.color; if (like.shape && like.shape !== 'icon' && like.shape !== 'note') n.shape = like.shape; if (like.fill) n.fill = like.fill; }
    mv.data.nodes.push(n); return n;
  }
  function focusTitle() { setTimeout(function () { var i = $('[data-n-title]', form); if (!i || form.hidden) return; i.focus(); i.select(); }, 40); }
  function overlaps(x, y, w, h, skip) { return mv.data.nodes.some(function (o) { return o !== skip && o.type !== 'group' && x < o.x + o.width + 20 && x + w + 20 > o.x && y < o.y + o.height + 16 && y + h + 16 > o.y; }); }
  function freeY(x, y, w, h) { var t = 0; while (overlaps(x, y, w, h) && t++ < 40) y += 40; return y; }

  mv = new MapView(wrap, M.data, { editable: true, media: M.media,
    onChange: function () { save(); if (sel) { $('[data-n-w]', form).value = sel.width; $('[data-n-h]', form).value = sel.height; } },
    onSelect: function (n) {
      if (connectFrom && n && n.id !== connectFrom) {
        link(connectFrom, n.id);
        connectFrom = null; wrap.classList.remove('connecting'); mv.drawEdges(); save();
        toast('Propojeno – vazbu upravíte kliknutím na čáru.');
      }
      fill(n);
    },
    onEdge: function (e) { fillEdge(e); },
    onLink: function (a, b) { var e = link(a, b); if (!e) return toast('Tyto pojmy už propojené jsou.'); mv.drawEdges(); save(); mv.selectEdge(e.id); toast('Propojeno. Popisek a styl vazby nastavíte vpravo.'); },
    onLinkNew: function (from, side, x, y) {
      var a = mv.byId(from), n = newNode(0, 0, '', a);
      var w = n.width, h = n.height;
      n.x = Math.round((side === 'left' ? x - w : side === 'right' ? x : x - w / 2) / 10) * 10;
      n.y = Math.round((side === 'top' ? y - h : side === 'bottom' ? y : y - h / 2) / 10) * 10;
      link(from, n.id); rerender(); mv.select(n.id); save(); focusTitle();
    },
    onNodeDbl: function (id) { mv.select(id); focusTitle(); },
    onCanvasDbl: function (x, y) { var n = newNode(x - 110, y - 35, ''); rerender(); mv.select(n.id); save(); focusTitle(); }
  });

  function upd() {
    if (!sel) return;
    var t = $('[data-n-title]', form).value, note = $('[data-n-note]', form).value.trim();
    if (sel.type === 'group') sel.label = t; else sel.text = t + (note ? '\n' + note : '');
    if (sel.type !== 'group') {
      var im = $('[data-n-image]', form).value.trim(), vi = $('[data-n-video]', form).value.trim();
      if (sel.type === 'file' && sel.file && im !== sel.file) { sel.type = 'text'; delete sel.file; }
      if (sel.type === 'link' && sel.url && (window.mapIsVideo(sel.url) && vi !== sel.url)) { sel.type = 'text'; delete sel.url; }
      if (im && !(sel.type === 'file' && sel.file === im)) sel.image = im; else delete sel.image;
      if (vi && !(sel.type === 'link' && sel.url === vi)) { if (/^https?:\/\//i.test(vi)) sel.video = vi; } else delete sel.video;
      imgPrev(window.mapNodeMedia(sel, M.media).image);
    }
    var nw = Math.max(60, parseInt($('[data-n-w]', form).value, 10) || sel.width), nh = Math.max(40, parseInt($('[data-n-h]', form).value, 10) || sel.height);
    if (nw !== sel.width || nh !== sel.height) sel.fixed = 1; // ruční velikost – automatika ji nemění
    sel.width = nw; sel.height = nh;
    rerender(); save();
  }
  function restyle() { rerender(); fill(sel); save(); }
  var updT = null;
  form.addEventListener('input', function (e) {
    if (e.target.matches('[data-n-image],[data-n-video]')) { clearTimeout(updT); updT = setTimeout(upd, 500); return; }
    if (e.target.matches('[data-n-title],[data-n-note],[data-n-w],[data-n-h]')) upd();
  });
  form.addEventListener('click', function (e) {
    if (!e.target.closest('[data-n-image-del]')) return;
    $('[data-n-image]', form).value = ''; upd();
  });
  colorPick($('[data-n-colors]', form), function (c) { if (!sel) return; if (c) sel.color = c; else { delete sel.color; delete sel.fill; } restyle(); });
  $('[data-n-solid]', form).addEventListener('change', function () { if (!sel) return; if (this.checked) sel.fill = 'solid'; else delete sel.fill; restyle(); });
  $('[data-n-shape]', form).addEventListener('click', function (ev) {
    var b = ev.target.closest('button'); if (!b || !sel) return;
    var v = b.dataset.v, was = sel.shape;
    if (v) sel.shape = v; else delete sel.shape;
    if (v === 'icon') { if (!sel.icon) sel.icon = 'l:lightbulb'; sel.width = 120; sel.height = Math.max(110, 90 + (mapSplitText(sel)[0] ? 30 : 0)); sel.fixed = 1; delete sel.fill; }
    else if (was === 'icon') { sel.width = 220; sel.height = 70; delete sel.fixed; }
    if (v === 'note') { if (!sel.color) sel.color = '3'; sel.width = Math.max(sel.width, 200); sel.height = Math.max(sel.height, 130); delete sel.fill; }
    if (v === 'circle') delete sel.fixed;
    restyle();
  });
  // ── výběr piktogramu
  var dlg = $('[data-icon-dlg]'), grid = $('[data-ic-grid]'), qIn = $('[data-ic-q]'), tab = 'l', pickCb = null;
  function norm(t) { return String(t).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function drawIcons() {
    var q = norm(qIn.value.trim()), I = window.MAP_ICONS, h = '';
    if (!I) { grid.innerHTML = '<p class="hint">Piktogramy se nenačetly.</p>'; return; }
    if (tab === 'l') {
      I.cats.forEach(function (c) {
        var its = c[1].filter(function (i) { return !q || norm(i[1] + ' ' + i[0]).indexOf(q) >= 0; }); if (!its.length) return;
        h += '<h4>' + esc(c[0]) + '</h4><div class="g">' + its.map(function (i) { return '<button type="button" data-ic="l:' + i[0] + '" title="' + esc(i[1]) + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + i[2] + '</svg></button>'; }).join('') + '</div>';
      });
    } else {
      var em = I.emoji.filter(function (i) { return !q || norm(i[1]).indexOf(q) >= 0; });
      if (em.length) h = '<div class="g">' + em.map(function (i) { return '<button type="button" data-ic="' + esc(i[0]) + '" title="' + esc(i[1]) + '">' + i[0] + '</button>'; }).join('') + '</div>';
    }
    grid.innerHTML = h || '<p class="hint">Nic jsem nenašel. Zkuste jiné slovo' + (tab === 'l' ? ' nebo záložku Emoji' : '') + '.</p>';
  }
  function openIcons(cb) { pickCb = cb; qIn.value = ''; drawIcons(); if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', ''); setTimeout(function () { qIn.focus(); }, 30); }
  qIn.addEventListener('input', drawIcons);
  $$('[data-ic-tab]', dlg).forEach(function (b) { b.addEventListener('click', function () { tab = b.dataset.icTab; $$('[data-ic-tab]', dlg).forEach(function (x) { x.classList.toggle('on', x === b); }); drawIcons(); }); });
  grid.addEventListener('click', function (ev) { var b = ev.target.closest('[data-ic]'); if (!b) return; dlg.close(); if (pickCb) pickCb(b.dataset.ic); });
  $('[data-n-ic-pick]', form).addEventListener('click', function () { var n = sel; openIcons(function (ic) { if (!n) return; n.icon = ic; mv.select(n.id); restyle(); }); });
  $('[data-n-ic-del]', form).addEventListener('click', function () { if (!sel) return; delete sel.icon; delete sel.iconPos; if (sel.shape === 'icon') { delete sel.shape; sel.width = 220; sel.height = 70; delete sel.fixed; } restyle(); });
  $('[data-n-ic-pos]', form).addEventListener('change', function () { if (!sel) return; if (this.value) sel.iconPos = this.value; else delete sel.iconPos; restyle(); });

  form.querySelector('[data-n-image-file]').addEventListener('change', function () {
    var f = this.files[0]; if (!f || !sel) return;
    var fd = new FormData(); fd.append('file', f); this.value = '';
    toast('Nahrávám obrázek…');
    pstApi('admin/api/map/' + M.id + '/image', fd).then(function (j) {
      if (j.error) return toast(j.error, true);
      $('[data-n-image]', form).value = j.path;
      if (sel.width < 260) sel.width = 280;
      if (sel.height < 200) sel.height = Math.max(sel.height + 170, 220);
      $('[data-n-w]', form).value = sel.width; $('[data-n-h]', form).value = sel.height;
      upd(); toast('Obrázek vložen do buňky.');
    });
  });
  var kw = form.querySelector('[data-n-kw]');
  if (kw) kw.addEventListener('change', function () { if (!kw.value) return; $('[data-n-title]', form).value = kw.value; $('[data-n-note]', form).value = kw.selectedOptions[0].dataset.def || ''; kw.value = ''; upd(); });

  function center() { return [(wrap.clientWidth / 2 - mv.tx) / mv.scale - mv.ox, (wrap.clientHeight / 2 - mv.ty) / mv.scale - mv.oy]; }
  function addKind(kind) {
    var c = center(), s0 = sel && sel.type !== 'group' ? sel : null;
    var n = newNode(c[0] - 110, c[1] - 35, kind, s0);
    if (s0) { n.x = s0.x + s0.width + 120; n.y = freeY(n.x, s0.y, n.width, n.height); if (kind !== 'note') link(s0.id, n.id); }
    rerender(); mv.select(n.id); save();
    if (kind === 'icon') openIcons(function (ic) { n.icon = ic; mv.select(n.id); restyle(); }); else focusTitle();
  }
  $('[data-add-node]').addEventListener('click', function () { addKind(''); });
  $$('[data-add-kind]').forEach(function (b) { b.addEventListener('click', function () { addKind(b.dataset.addKind); }); });
  /* Tab = podřízený pojem (vpravo), Enter = sourozenec (pod) */
  function addChild() {
    if (!sel || sel.type === 'group') return;
    var p = sel, kids = mv.data.edges.filter(function (e) { return e.fromNode === p.id; }).map(function (e) { return mv.byId(e.toNode); }).filter(function (k) { return k && k.x > p.x; });
    var n = newNode(0, 0, '', p);
    n.x = p.x + p.width + 110;
    n.y = kids.length ? Math.max.apply(null, kids.map(function (k) { return k.y + k.height; })) + 30 : p.y + (p.height - n.height) / 2;
    n.y = freeY(n.x, Math.round(n.y / 10) * 10, n.width, n.height);
    link(p.id, n.id); rerender(); mv.select(n.id); save(); focusTitle();
  }
  function addSibling() {
    if (!sel || sel.type === 'group') return;
    var s0 = sel, pe = mv.data.edges.filter(function (e) { return e.toNode === s0.id; })[0];
    var n = newNode(s0.x, 0, '', s0);
    n.y = freeY(n.x, s0.y + s0.height + 30, n.width, n.height);
    if (pe) link(pe.fromNode, n.id);
    rerender(); mv.select(n.id); save(); focusTitle();
  }
  function duplicate() {
    if (!sel || sel.type === 'group') return;
    var c = JSON.parse(JSON.stringify(sel)); c.id = uid('n'); c.x += 40; c.y += 40;
    mv.data.nodes.push(c); rerender(); mv.select(c.id); save();
  }
  document.querySelector('[data-autosize]').addEventListener('click', function () {
    mv.fitCells('*'); var s = mv.sel; mv.render(); if (s) mv.select(s); if (sel) fill(sel); save();
    toast('Velikost všech buněk jsem přizpůsobil textu.');
  });
  document.querySelector('[data-connect]').addEventListener('click', function () {
    if (!sel) return toast('Nejdřív vyberte výchozí pojem.', true);
    connectFrom = sel.id; wrap.classList.add('connecting'); toast('Teď klikněte na cílový pojem.');
  });
  document.querySelector('[data-del-node]').addEventListener('click', function () {
    if (!sel) return;
    var id = sel.id;
    mv.data.nodes = mv.data.nodes.filter(function (n) { return n.id !== id; });
    mv.data.edges = mv.data.edges.filter(function (e) { return e.fromNode !== id && e.toNode !== id; });
    mv.sel = null; rerender(); fill(null); save();
    toast('Pojem smazán. Vrátíte ho tlačítkem ↶ (Ctrl+Z).');
  });
  wrap.querySelectorAll('[data-zoom]').forEach(function (b) { b.addEventListener('click', function () { mv.zoomAt(parseFloat(b.dataset.zoom), wrap.clientWidth / 2, wrap.clientHeight / 2); }); });
  wrap.querySelector('[data-fit]').addEventListener('click', function () { mv.fit(); });
  var tt = document.querySelector('[data-map-title]'), tto = null;
  tt.addEventListener('input', function () { clearTimeout(tto); tto = setTimeout(function () { pstApi('admin/api/map/' + M.id + '/save', { title: tt.value }); }, 600); });
  document.querySelector('[data-ai-map]').addEventListener('click', function () {
    if (mv.data.nodes.length > 1 && !confirm('Návrh AI nahradí současnou mapu. Pokračovat?')) return;
    var b = this; b.disabled = true; b.textContent = 'AI navrhuje mapu…';
    pstApi('admin/api/map/' + M.id + '/ai', {}).then(function (j) {
      b.disabled = false; b.textContent = 'Návrh mapy AI';
      if (j.error) return toast(j.error, true);
      mv.data = j.data; mv.sel = null; mv.render(); mv.fit(); fill(null); save();
    });
  });
  // ── převzetí obsahu mapy (videa, dokumenty, odkazy) do předmětu
  var adlg = document.querySelector('[data-assets-dlg]');
  function escH(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var KIND = { video: '🎬 Videa → sekce Videa', material: '📄 Dokumenty → sekce Materiály (soubor se stáhne)', link: '🔗 Odkazy → sekce Odkazy' };
  function openAssets() {
    if (!adlg) return;
    var list = adlg.querySelector('[data-assets-list]'), go = adlg.querySelector('[data-assets-go]'), all = adlg.querySelector('[data-assets-all]');
    list.innerHTML = '<p class="hint">Hledám v mapě…</p>'; go.disabled = true;
    if (adlg.showModal) adlg.showModal(); else adlg.setAttribute('open', '');
    var flushP = timer ? pstApi('admin/api/map/' + M.id + '/save', { data: mv.data }) : Promise.resolve();
    clearTimeout(timer);
    flushP.then(function () { return pstApi('admin/api/map/' + M.id + '/assets'); }).then(function (j) {
      if (j.error) { list.innerHTML = '<p class="alert alert-err">' + escH(j.error) + '</p>'; return; }
      if (!j.items.length) { list.innerHTML = '<p class="hint">V buňkách mapy jsem nenašel žádná videa, dokumenty ani odkazy.</p>'; return; }
      var h = '';
      ['video', 'material', 'link'].forEach(function (k) {
        var its = j.items.filter(function (i) { return i.kind === k; }); if (!its.length) return;
        h += '<fieldset class="assets-g"><legend>' + KIND[k] + ' <span class="hint">(' + its.length + ')</span></legend>';
        its.forEach(function (i) {
          h += '<label class="asset-row' + (i.exists ? ' is-dup' : '') + '"><input type="checkbox" value="' + escH(i.key) + '"' + (i.exists ? '' : ' checked') + '>' +
            '<span class="asset-main"><input class="asset-title" value="' + escH(i.title) + '" data-title-for="' + escH(i.key) + '" aria-label="Název"><small>' + escH(i.url) + (i.exists ? ' · <b>už v předmětu je</b>' : '') + (i.node ? ' · z buňky „' + escH(i.node) + '“' : '') + '</small></span></label>';
        });
        h += '</fieldset>';
      });
      list.innerHTML = h;
      var sync = function () { var c = list.querySelectorAll('input[type=checkbox]:checked').length; go.disabled = !c; go.textContent = c ? 'Importovat vybrané (' + c + ')' : 'Importovat vybrané'; };
      list.onchange = sync; sync();
      all.checked = true; all.onchange = function () { list.querySelectorAll('input[type=checkbox]').forEach(function (c) { c.checked = all.checked; }); sync(); };
      go.onclick = function () {
        var keys = [], titles = {};
        list.querySelectorAll('input[type=checkbox]:checked').forEach(function (c) { keys.push(c.value); });
        list.querySelectorAll('[data-title-for]').forEach(function (t) { titles[t.dataset.titleFor] = t.value; });
        go.disabled = true; go.textContent = 'Importuji ' + keys.length + '…';
        pstApi('admin/api/map/' + M.id + '/assets-import', { keys: keys, titles: titles }).then(function (r) {
          go.disabled = false; go.textContent = 'Importovat vybrané';
          if (r.error) return toast(r.error, true);
          adlg.close();
          var msg = 'Přidáno: ' + r.added.video + ' videí, ' + r.added.material + ' dokumentů, ' + r.added.link + ' odkazů.';
          if (r.fallback) msg += ' ' + r.fallback + ' dokumentů se nepodařilo stáhnout – přidal jsem je jako odkazy.';
          toast(msg, !!r.fallback && !r.added.material);
        });
      };
    });
  }
  var ab = document.querySelector('[data-assets]'); if (ab) ab.addEventListener('click', openAssets);
  if (M.openAssets) setTimeout(openAssets, 400);

  // ── veřejné sdílení mapy + QR kód
  (function () {
    var sd = $('[data-share-dlg]'); if (!sd) return;
    var on = $('[data-share-on]', sd), body = $('[data-share-body]', sd), cur = M.share, qrSvg = '';
    function qr(text, cell) { try { var q = qrcode(0, 'M'); q.addData(text); q.make(); return q.createSvgTag({ cellSize: cell || 8, margin: 2, scalable: true }); } catch (e) { return ''; } }
    function draw() {
      body.hidden = !cur; var pill = $('[data-share-pill]'); if (pill) pill.hidden = !cur;
      if (!cur) return;
      $('[data-share-url]', sd).value = cur.url;
      $('[data-share-open]', sd).href = cur.url;
      $('[data-share-embed]', sd).value = '<iframe src="' + cur.embed + '" width="100%" height="600" style="border:0;border-radius:12px" allowfullscreen title="' + esc($('[data-map-title]').value) + '"></iframe>';
      qrSvg = qr(cur.url); $('[data-share-qr]', sd).innerHTML = qrSvg;
    }
    $('[data-map-share]').addEventListener('click', function () { draw(); if (sd.showModal) sd.showModal(); else sd.setAttribute('open', ''); });
    on.addEventListener('change', function () {
      on.disabled = true;
      pstApi('admin/api/share/0/map-toggle', { map_id: M.id, active: on.checked ? 1 : 0 }).then(function (j) {
        on.disabled = false;
        if (j.error) { on.checked = !on.checked; return toast(j.error, true); }
        cur = j.active ? { url: j.url, embed: j.embed } : null; draw();
        toast(cur ? 'Mapa je veřejně dostupná přes odkaz a QR kód.' : 'Veřejné sdílení je vypnuté – odkaz už nefunguje.');
      });
    });
    sd.addEventListener('click', function (e) {
      var c = e.target.closest('[data-copy]'); if (!c) return;
      var inp = $(c.dataset.copy === 'url' ? '[data-share-url]' : '[data-share-embed]', sd);
      (navigator.clipboard ? navigator.clipboard.writeText(inp.value) : Promise.reject()).then(function () { toast('Zkopírováno.'); }, function () { inp.select(); document.execCommand('copy'); toast('Zkopírováno.'); });
    });
    function fname(ext) { return 'qr-' + ($('[data-map-title]').value || 'mapa').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.' + ext; }
    function dl(href, name) { var a = document.createElement('a'); a.href = href; a.download = name; document.body.appendChild(a); a.click(); a.remove(); }
    $('[data-qr-svg]', sd).addEventListener('click', function () { var svg = qr(cur.url).replace('<svg ', '<svg xmlns="http://www.w3.org/2000/svg" '); dl(URL.createObjectURL(new Blob([svg], { type: 'image/svg+xml' })), fname('svg')); });
    $('[data-qr-png]', sd).addEventListener('click', function () {
      var svg = qr(cur.url).replace('<svg ', '<svg xmlns="http://www.w3.org/2000/svg" width="1024" height="1024" ');
      var img = new Image(); img.onload = function () { var c = document.createElement('canvas'); c.width = c.height = 1024; var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, 1024, 1024); x.drawImage(img, 0, 0, 1024, 1024); dl(c.toDataURL('image/png'), fname('png')); };
      img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
    });
    var full = $('[data-qr-full]');
    $('[data-qr-big]', sd).addEventListener('click', function () { $('[data-qr-full-code]').innerHTML = qr(cur.url, 12); $('[data-qr-full-url]').textContent = cur.url.replace(/^https?:\/\//, ''); sd.close(); full.hidden = false; });
    full.addEventListener('click', function () { full.hidden = true; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !full.hidden) full.hidden = true; });
  })();

  if (mv.adjusted) { save(); toast('Pojmy jsem zvětšil podle textu a mapu rozložil, aby byla čitelná. Uloženo.'); }
  document.addEventListener('keydown', function (e) {
    if (dlg.open) return;
    var mod = e.ctrlKey || e.metaKey;
    if (mod && !e.altKey && (e.key === 'z' || e.key === 'Z') && !/INPUT|TEXTAREA/.test(e.target.tagName)) { e.preventDefault(); if (e.shiftKey) travel(redo, undo); else travel(undo, redo); return; }
    if (mod && (e.key === 'y' || e.key === 'Y') && !/INPUT|TEXTAREA/.test(e.target.tagName)) { e.preventDefault(); travel(redo, undo); return; }
    if (/INPUT|TEXTAREA|SELECT/.test(e.target.tagName)) {
      // Enter v názvu pojmu = hotovo, zpět na mapu (Tab/Enter pak přidávají další pojmy)
      if (e.key === 'Enter' && e.target.matches('[data-n-title]')) { e.preventDefault(); e.target.blur(); wrap.focus({ preventScroll: true }); }
      if (e.key === 'Escape' && e.target.matches('[data-n-title],[data-e-label]')) { e.target.blur(); wrap.focus({ preventScroll: true }); }
      return;
    }
    if ((e.key === 'Delete' || e.key === 'Backspace') && sel) { e.preventDefault(); document.querySelector('[data-del-node]').click(); }
    else if ((e.key === 'Delete' || e.key === 'Backspace') && selE) { e.preventDefault(); $('[data-e-del]').click(); }
    else if (e.key === 'Tab' && sel) { e.preventDefault(); addChild(); }
    else if (e.key === 'Enter' && sel) { e.preventDefault(); addSibling(); }
    else if (e.key === 'F2' && sel) { e.preventDefault(); focusTitle(); }
    else if (mod && (e.key === 'd' || e.key === 'D') && sel) { e.preventDefault(); duplicate(); }
    if (e.key === 'Escape') { connectFrom = null; wrap.classList.remove('connecting'); if (sel || selE) mv.select(null); }
  });
  window.addEventListener('beforeunload', function () { if (timer) flush(); });
  histUi();
})();
