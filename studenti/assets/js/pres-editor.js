/* Editor prezentace: slajdy (pořadí, vložení mezi, duplikace, skrytí), úpravy prvků, komentáře, výklad, sdílení. */
(function () {
  'use strict';
  var PE = window.PE;
  var root = document.querySelector('[data-pe]');
  if (!PE || !root) return;
  var slides = PE.slides;
  var cur = 0, selIdx = null, editing = null, dirty = false, saveTimer = null;
  var msel = []; // hromadný výběr (objekty prvků); ≥ 2 = režim více prvků
  // ?slajd=ID – otevřít rovnou konkrétní slajd (např. z editoru výuky)
  (function () { var m = /[?&]slajd=(\d+)/.exec(location.search); if (m) slides.forEach(function (s, i) { if (String(s.id) === m[1]) cur = i; }); })();
  var $ = function (s) { return root.querySelector(s) || document.querySelector(s); };
  var stage = $('[data-stage]'), list = $('[data-list]');
  var savedEl = $('[data-saved]');

  function clone(o) { return JSON.parse(JSON.stringify(o)); }
  function S() { return slides[cur]; }
  function els() { return S().data.elements || (S().data.elements = []); }
  function status(t) { savedEl.textContent = t; }

  // ───────── seznam slajdů ─────────
  function renderList() {
    list.innerHTML = '';
    list.appendChild(clipBar());
    list.appendChild(insertBtn(-1));
    slides.forEach(function (s, i) {
      var item = document.createElement('div');
      item.className = 'pe-item' + (i === cur ? ' on' : '') + (s.hidden ? ' is-hidden' : '');
      item.draggable = true;
      item.dataset.i = i;
      item.innerHTML = '<span class="pe-num">' + (i + 1) + '</span><button type="button" class="pe-thumb" aria-label="Slajd ' + (i + 1) + '"><div></div></button>' +
 '<span class="pe-badges">' + (s.id === PE.cover ? '<span title="Náhled prezentace">⭐</span>' : '') + (s.audio ? '<span title="Má namluvený výklad">🎧</span>' : '') + (s.comment ? '<span title="Má komentář">💬</span>' : '') + (s.hidden ? '<span title="Skrytý">🙈</span>' : '') + '</span>' +
        '<span class="pe-item-act"><button type="button" data-copy title="Kopírovat do schránky (Shift = přidat k už zkopírovaným) · Ctrl+C">📋</button><button type="button" data-dup title="Duplikovat">⧉</button><button type="button" data-del title="Smazat">✕</button></span>';
      var th = item.querySelector('.pe-thumb div');
      SlideRender.render(th, s.data, { w: PE.w, h: PE.h, media: PE.media, fallback: s.useFallback ? s.fallback : null, lazy: true });
      item.querySelector('.pe-thumb').addEventListener('click', function () { go(i); });
      item.querySelector('[data-copy]').addEventListener('click', function (ev) { flush().then(function () { copySlides([s], ev.shiftKey || ev.ctrlKey || ev.metaKey); }); });
      if (inClip(s.id)) item.classList.add('in-clip');
      item.querySelector('[data-dup]').addEventListener('click', function () { flush().then(function () { return pstApi('admin/api/slide/' + s.id + '/duplicate', {}); }).then(function (j) { if (j.error) return toast(j.error, true); slides.splice(i + 1, 0, j.slide); go(i + 1); }); });
      item.querySelector('[data-del]').addEventListener('click', function () {
        if (!confirm('Smazat slajd ' + (i + 1) + '?')) return;
        pstApi('admin/api/slide/' + s.id + '/delete', {}).then(function (j) { if (j.error) return toast(j.error, true); slides.splice(i, 1); go(Math.min(i, slides.length - 1)); });
      });
      // přetažení
      item.addEventListener('dragstart', function (e) { e.dataTransfer.setData('text/plain', String(i)); item.classList.add('drag'); });
      item.addEventListener('dragend', function () { item.classList.remove('drag'); });
      item.addEventListener('dragover', function (e) { e.preventDefault(); item.classList.add('over'); });
      item.addEventListener('dragleave', function () { item.classList.remove('over'); });
      item.addEventListener('drop', function (e) {
        e.preventDefault(); item.classList.remove('over');
        var from = parseInt(e.dataTransfer.getData('text/plain'), 10); if (isNaN(from) || from === i) return;
        var mv = slides.splice(from, 1)[0]; slides.splice(i, 0, mv);
        var curId = S().id;
        pstApi('admin/api/pres/' + PE.id + '/order', { ids: slides.map(function (x) { return x.id; }) });
        cur = slides.findIndex(function (x) { return x.id === curId; });
        renderList();
      });
      list.appendChild(item);
      list.appendChild(insertBtn(i));
    });
    var on = list.querySelector('.pe-item.on'); if (on) on.scrollIntoView({ block: 'nearest' });
  }

  /** tlačítko „+“ mezi slajdy: vloží nový slajd přesně na toto místo */
  function insertBtn(afterIdx) {
    var w = document.createElement('div');
    w.className = 'pe-ins';
    w.innerHTML = '<button type="button" title="Vložit slajd sem">+ vložit slajd</button><div class="pe-ins-menu" hidden><button data-l="title">Nadpis + body</button><button data-l="section">Oddělovač části</button><button data-l="question">Otázka s odpovědí</button><button data-l="blank">Prázdný</button></div>';
    var menu = w.querySelector('.pe-ins-menu');
    var c = getClip();
    if (c) { var pb = document.createElement('button'); pb.type = 'button'; pb.className = 'pe-ins-paste'; pb.textContent = '📋 Vložit ze schránky (' + c.ids.length + ')'; pb.addEventListener('click', function () { menu.hidden = true; pasteAt(afterIdx); }); menu.insertBefore(pb, menu.firstChild); }
    w.querySelector('button').addEventListener('click', function () { document.querySelectorAll('.pe-ins-menu').forEach(function (m) { if (m !== menu) m.hidden = true; }); menu.hidden = !menu.hidden; });
    menu.addEventListener('click', function (e) {
      var b = e.target.closest('[data-l]'); if (!b) return;
      menu.hidden = true;
      var afterSort = afterIdx < 0 ? -1 : slides[afterIdx].sort;
      flush().then(function () { return pstApi('admin/api/pres/' + PE.id + '/insert', { after_sort: afterSort, layout: b.dataset.l }); }).then(function (j) {
        if (j.error) return toast(j.error, true);
        slides.splice(afterIdx + 1, 0, j.slide);
        slides.forEach(function (s, k) { s.sort = k; });
        go(afterIdx + 1);
        toast('Slajd vložen na pozici ' + (afterIdx + 2) + '.');
      });
    });
    return w;
  }

  // ───────── schránka slajdů (sdílená mezi prezentacemi v tomto prohlížeči) ─────────
  var CLIP = 'pst-slide-clip';
  function getClip() { try { var c = JSON.parse(localStorage.getItem(CLIP) || 'null'); return c && c.ids && c.ids.length ? c : null; } catch (e) { return null; } }
  function inClip(id) { var c = getClip(); return !!(c && c.ids.indexOf(id) >= 0); }
  function copySlides(arr, add) {
    var c = add ? getClip() : null;
    if (!c || c.pres !== PE.id) c = { ids: [], nums: [], pres: PE.id, title: PE.title || document.title.split(' · ')[0], at: Date.now() };
    arr.forEach(function (s) { if (c.ids.indexOf(s.id) < 0) { c.ids.push(s.id); c.nums.push(slides.indexOf(s) + 1); } });
    try { localStorage.setItem(CLIP, JSON.stringify(c)); } catch (e) { return toast('Schránku nejde uložit (prohlížeč blokuje úložiště).', true); }
    toast(c.ids.length === 1 ? 'Slajd zkopírován. Vložte ho tlačítkem „Vložit“ nebo Ctrl+V – i v jiné prezentaci.' : 'Ve schránce je ' + c.ids.length + ' slajdů.');
    renderList();
  }
  function pasteAt(afterIdx) {
    var c = getClip(); if (!c) return toast('Schránka je prázdná – nejdřív zkopírujte slajd (📋).', true);
    var afterSort = afterIdx < 0 ? -1 : slides[afterIdx].sort;
    flush().then(function () { return pstApi('admin/api/pres/' + PE.id + '/paste', { ids: c.ids, after_sort: afterSort }); }).then(function (j) {
      if (j.error) return toast(j.error, true);
      Array.prototype.splice.apply(slides, [afterIdx + 1, 0].concat(j.slides));
      slides.forEach(function (s, k) { s.sort = k; });
      go(afterIdx + 1);
      toast('Vloženo ' + j.slides.length + ' ' + (j.slides.length === 1 ? 'slajd' : j.slides.length < 5 ? 'slajdy' : 'slajdů') + ' na pozici ' + (afterIdx + 2) + '.');
    });
  }
  function clipBar() {
    var c = getClip(), w = document.createElement('div'); w.className = 'pe-clip';
    if (!c) { w.hidden = true; return w; }
    var from = c.pres === PE.id ? 'z této prezentace' : 'z „' + c.title + '“';
    w.innerHTML = '<div class="pe-clip-t">📋 Ve schránce: <b>' + c.ids.length + ' ' + (c.ids.length === 1 ? 'slajd' : c.ids.length < 5 ? 'slajdy' : 'slajdů') + '</b> <span></span></div><div class="pe-clip-b"><button type="button" class="btn btn-sun btn-sm" data-clip-paste title="Vložit za slajd ' + (cur + 1) + ' (Ctrl+V)">Vložit za č. ' + (cur + 1) + '</button><button type="button" class="btn btn-ghost btn-sm" data-clip-clear title="Vyprázdnit schránku">✕</button></div>';
    w.querySelector('span').textContent = from + (c.nums && c.nums.length <= 6 ? ' (č. ' + c.nums.join(', ') + ')' : '');
    w.querySelector('[data-clip-paste]').addEventListener('click', function () { pasteAt(cur); });
    w.querySelector('[data-clip-clear]').addEventListener('click', function () { try { localStorage.removeItem(CLIP); } catch (e) {} renderList(); });
    return w;
  }
  window.addEventListener('storage', function (e) { if (e.key === CLIP) renderList(); });

  // ───────── plátno ─────────
  // slajd se musí vejít na výšku obrazovky (jinak na širokých monitorech přeteče dolů)
  function fitStage() {
    var wrap = stage.parentNode, r = wrap.getBoundingClientRect(), top = r.top + window.scrollY;
    var cs = getComputedStyle(wrap), padX = parseFloat(cs.paddingLeft) + parseFloat(cs.paddingRight), padY = parseFloat(cs.paddingTop) + parseFloat(cs.paddingBottom);
    var hint = wrap.nextElementSibling ? wrap.nextElementSibling.offsetHeight + 12 : 0;
    var availH = Math.max(300, window.innerHeight - top - padY - hint - 16);
    var w = Math.min(wrap.clientWidth - padX, availH * PE.w / PE.h);
    stage.style.width = Math.max(280, Math.floor(w)) + 'px';
  }
  window.addEventListener('resize', function () { clearTimeout(fitStage.t); fitStage.t = setTimeout(fitStage, 80); });
  if (window.ResizeObserver) new ResizeObserver(function () { fitStage(); }).observe(stage.parentNode);
  function renderStage() {
    fitStage();
    var s = S();
    SlideRender.render(stage, s.data, { w: PE.w, h: PE.h, media: PE.media, editable: true, fallback: s.useFallback ? s.fallback : null });
    stage.querySelectorAll('.sr-el').forEach(function (n) {
      var i = +n.dataset.idx, e = els()[i];
      if (!e) return;
      if (e.layer) { n.classList.add('pe-locked'); n.title = 'Prvek z předlohy (nejde upravit)'; return; }
      n.classList.add('pe-el');
      if (edHidden.has(e)) n.classList.add('pe-edhid');
      if (e.locked) { n.classList.add('pe-elock'); if (i === selIdx) n.classList.add('pe-sel-locked'); return; }
      if (SlideRender.isLine(e)) { n.classList.add('pe-line'); if (i === selIdx) { n.classList.add('pe-sel'); addLineHandles(n, e); } return; }
      if (i === selIdx) { n.classList.add('pe-sel'); addHandles(n); }
      if (msel.indexOf(e) >= 0) n.classList.add('pe-msel');
    });
    // rámeček kolem hromadného výběru
    var inn0 = stage.querySelector('.sr-inner');
    if (inn0 && msel.length > 1) {
      var bb = mbox(), mb = document.createElement('div'); mb.className = 'pe-mbox';
      mb.style.left = bb.x + '%'; mb.style.top = bb.y + '%'; mb.style.width = bb.w + '%'; mb.style.height = bb.h + '%';
      mb.innerHTML = '<span>' + msel.length + ' prvky</span>'.replace('prvky', msel.length >= 5 ? 'prvků' : 'prvky');
      inn0.appendChild(mb);
    }
    multiState();
    // odznáčky prvků, které se objeví až po kliknutí
    var inner = stage.querySelector('.sr-inner');
    if (inner) els().forEach(function (e, i) {
      if (!(e.step > 0) || e.layer || e.reveal || edHidden.has(e)) return;
      var b = document.createElement('span'); b.className = 'pe-step-badge' + (i === selIdx ? ' on' : '') + (e.x < 7 ? ' in' : '');
      b.textContent = '👆' + e.step; b.title = 'Objeví se po ' + e.step + '. kliknutí';
      b.style.left = e.x + '%'; b.style.top = e.y + '%';
      inner.appendChild(b);
    });
    toolbarState();
    renderLayers();
  }

  // ── vrstvy: výběr, pořadí, zamčení, skrytí v editoru
  var edHidden = new WeakSet();
  function layerLabel(e) {
    var t = (e.paras || []).map(function (p) { return (p.runs || []).map(function (r) { return r.t || ''; }).join(''); }).join(' ').replace(/\s+/g, ' ').trim();
    if (SlideRender.isLine(e)) return ['╱', (e.line && (e.line.arrowEnd || e.line.arrowStart)) ? 'Šipka' : 'Čára'];
    var M = { image: ['🖼', 'Obrázek'], video: ['🎬', 'Video'], audio: ['🔊', 'Zvuk'], model: ['🧊', '3D model'], table: ['▦', 'Tabulka'], chart: ['📊', 'Graf'] };
    if (M[e.type]) return [M[e.type][0], M[e.type][1] + (e.alt ? ': ' + e.alt : '')];
    if (t) return [e.type === 'shape' ? '◼' : 'T', t.slice(0, 48)];
    return [e.type === 'shape' ? '◼' : 'T', e.type === 'shape' ? 'Tvar' + (e.geom && e.geom !== 'rect' ? ' (' + e.geom + ')' : '') : 'Prázdný text'];
  }
  function renderLayers() {
    var ul = $('[data-layers]'); if (!ul) return;
    var list = els(), rows = [];
    for (var i = list.length - 1; i >= 0; i--) if (!list[i].layer) rows.push(i);
    $('[data-layers-n]').textContent = rows.length ? rows.length + ' prvků' : '';
    ul.innerHTML = rows.length ? '' : '<li class="hint" style="padding:6px">Slajd nemá žádné prvky.</li>';
    rows.forEach(function (i) {
      var e = list[i], lb = layerLabel(e), li = document.createElement('li');
      li.className = 'pe-layer' + (i === selIdx || msel.indexOf(e) >= 0 ? ' on' : '') + (e.locked ? ' is-locked' : '') + (edHidden.has(e) ? ' is-hid' : '');
      li.dataset.idx = i; li.draggable = true;
      li.innerHTML = '<span class="pl-ic" aria-hidden="true"></span><button type="button" class="pl-name"></button>' +
        '<button type="button" class="pl-btn" data-l="hide" title="' + (edHidden.has(e) ? 'Zobrazit v editoru' : 'Schovat jen v editoru (studenti ho uvidí)') + '" aria-pressed="' + edHidden.has(e) + '">' + (edHidden.has(e) ? '🙈' : '👁') + '</button>' +
        '<button type="button" class="pl-btn" data-l="lock" title="' + (e.locked ? 'Odemknout' : 'Zamknout – nepůjde na slajdu chytit ani posunout') + '" aria-pressed="' + !!e.locked + '">' + (e.locked ? '🔒' : '🔓') + '</button>';
      li.querySelector('.pl-ic').textContent = lb[0];
      li.querySelector('.pl-name').textContent = lb[1];
      if (e.step > 0 && !e.reveal) { var sb = document.createElement('span'); sb.className = 'pl-step'; sb.textContent = '👆' + e.step; sb.title = 'Objeví se po ' + e.step + '. kliknutí'; li.insertBefore(sb, li.querySelector('.pl-btn')); }
      li.querySelector('.pl-name').title = lb[1];
      ul.appendChild(li);
    });
  }
  (function () {
    var ul = $('[data-layers]'); if (!ul) return;
    ul.addEventListener('click', function (ev) {
      var li = ev.target.closest('.pe-layer'); if (!li) return;
      var i = +li.dataset.idx, e = els()[i], b = ev.target.closest('[data-l]');
      if (b && b.dataset.l === 'lock') { if (e.locked) delete e.locked; else e.locked = true; changed(); renderStage(); return; }
      if (b && b.dataset.l === 'hide') { if (edHidden.has(e)) edHidden.delete(e); else { edHidden.add(e); if (selIdx === i) selIdx = null; msel = msel.filter(function (x) { return x !== e; }); } renderStage(); return; }
      if (ev.shiftKey || ev.ctrlKey || ev.metaKey) { toggleSel(e); return; }
      select(i);
    });
    var dragI = null;
    ul.addEventListener('dragstart', function (ev) { var li = ev.target.closest('.pe-layer'); if (!li) return; dragI = +li.dataset.idx; li.classList.add('drag'); ev.dataTransfer.effectAllowed = 'move'; });
    ul.addEventListener('dragend', function () { dragI = null; ul.querySelectorAll('.drag,.over-a,.over-b').forEach(function (x) { x.classList.remove('drag', 'over-a', 'over-b'); }); });
    ul.addEventListener('dragover', function (ev) {
      var li = ev.target.closest('.pe-layer'); if (dragI === null || !li) return; ev.preventDefault();
      ul.querySelectorAll('.over-a,.over-b').forEach(function (x) { x.classList.remove('over-a', 'over-b'); });
      var r = li.getBoundingClientRect(); li.classList.add(ev.clientY < r.top + r.height / 2 ? 'over-a' : 'over-b');
    });
    ul.addEventListener('drop', function (ev) {
      var li = ev.target.closest('.pe-layer'); if (dragI === null || !li) return; ev.preventDefault();
      var list = els(), target = +li.dataset.idx, r = li.getBoundingClientRect(), above = ev.clientY < r.top + r.height / 2;
      var selEl = selIdx !== null ? list[selIdx] : null, moved = list[dragI], targetEl = list[target];
      if (moved === targetEl) return;
      list.splice(dragI, 1);
      // v seznamu je pořadí obrácené: „nad“ řádkem = výš v pořadí vykreslení (víc v popředí)
      var nt = list.indexOf(targetEl), at = above ? nt + 1 : nt;
      list.splice(at, 0, moved);
      selIdx = selEl ? list.indexOf(selEl) : null;
      changed(); renderStage();
    });
  })();

  function addHandles(n) {
    ['nw', 'ne', 'sw', 'se'].forEach(function (c) { var h = document.createElement('span'); h.className = 'pe-h pe-h-' + c; h.dataset.h = c; n.appendChild(h); });
  }

  // ── čáry a šipky: konce jdou chytit a táhnout
  var LHPX = function () { return SlideRender.BASE * PE.h / PE.w; };
  function addLineHandles(n, e) {
    var p = SlideRender.linePts(e), k = SlideRender.BASE / Math.max(200, stage.clientWidth); // plátno je zmenšené – úchyty držíme v čitelné velikosti
    [['p1', p[0], p[1]], ['p2', p[2], p[3]]].forEach(function (h) {
      var sp = document.createElement('span'); sp.className = 'pe-h pe-hp'; sp.dataset.h = h[0];
      sp.style.left = h[1] + '%'; sp.style.top = h[2] + '%'; sp.style.width = sp.style.height = (16 * k).toFixed(1) + 'px'; sp.style.borderWidth = (2.5 * k).toFixed(1) + 'px'; sp.title = h[0] === 'p1' ? 'Začátek čáry – táhněte (Shift = po 15°)' : 'Konec čáry – táhněte (Shift = po 15°)';
      n.appendChild(sp);
    });
  }
  function setLinePts(e, x1, y1, x2, y2) {
    e.x = Math.min(x1, x2); e.w = Math.abs(x2 - x1); e.flipH = x1 > x2;
    e.y = Math.min(y1, y2); e.h = Math.abs(y2 - y1); e.flipV = y1 > y2;
    if (!e.flipH) delete e.flipH; if (!e.flipV) delete e.flipV;
  }
  function updateLineNode(i) {
    var e = els()[i], n = stage.querySelector('.sr-el[data-idx="' + i + '"]'); if (!n || !e) return;
    var d = SlideRender.lineD(e, SlideRender.BASE, LHPX());
    n.querySelectorAll('path.sr-line-path, path.sr-line-hit').forEach(function (pp) { pp.setAttribute('d', d); });
    var p = SlideRender.linePts(e);
    n.querySelectorAll('.pe-hp').forEach(function (h) { var a = h.dataset.h === 'p1'; h.style.left = (a ? p[0] : p[2]) + '%'; h.style.top = (a ? p[1] : p[3]) + '%'; });
  }

  function select(i) {
    if (editing !== null) endEdit();
    selIdx = i; msel = [];
    renderStage();
  }
  /* ── hromadný výběr */
  function selectable(e) { return e && !e.layer && !e.locked && !edHidden.has(e); }
  function curSel() { if (msel.length > 1) return msel.slice(); var e = selIdx !== null ? els()[selIdx] : null; return e ? [e] : []; }
  function setSel(list) {
    if (editing !== null) endEdit();
    list = list.filter(function (e, k) { return selectable(e) && list.indexOf(e) === k; });
    if (list.length > 1) { msel = list; selIdx = null; }
    else { msel = []; selIdx = list.length ? els().indexOf(list[0]) : null; }
    renderStage();
  }
  function toggleSel(e) {
    if (!selectable(e)) return;
    var c = curSel(), k = c.indexOf(e);
    if (k >= 0) c.splice(k, 1); else c.push(e);
    setSel(c);
  }
  function mbox() {
    var x1 = 1e9, y1 = 1e9, x2 = -1e9, y2 = -1e9;
    msel.forEach(function (e) { x1 = Math.min(x1, e.x); y1 = Math.min(y1, e.y); x2 = Math.max(x2, e.x + (e.w || 0)); y2 = Math.max(y2, e.y + (e.h || 0)); });
    return { x: x1, y: y1, w: x2 - x1, h: y2 - y1 };
  }
  function multiState() {
    var mb = $('[data-multi]'); if (!mb) return;
    mb.hidden = msel.length < 2;
    if (msel.length < 2) return;
    $('[data-multi-n]').textContent = 'Vybráno: ' + msel.length;
    mb.querySelectorAll('[data-dist]').forEach(function (b) { b.disabled = msel.length < 3; });
    var allText = msel.every(function (e) { return e.type === 'text' && e.paras; });
    mb.querySelectorAll('[data-merge]').forEach(function (b) { b.hidden = !allText; });
  }
  function nodeOf(e) { return stage.querySelector('.sr-el[data-idx="' + els().indexOf(e) + '"]'); }
  function placeNode(e) {
    var i = els().indexOf(e), n = nodeOf(e); if (!n) return;
    if (SlideRender.isLine(e)) { updateLineNode(i); return; }
    n.style.left = e.x + '%'; n.style.top = e.y + '%';
  }
  // zarovnání a rozmístění (vůči rámečku výběru)
  function alignSel(how) {
    var b = mbox();
    msel.forEach(function (e) {
      var w = e.w || 0, h = e.h || 0;
      if (how === 'l') e.x = b.x; if (how === 'c') e.x = b.x + (b.w - w) / 2; if (how === 'r') e.x = b.x + b.w - w;
      if (how === 't') e.y = b.y; if (how === 'm') e.y = b.y + (b.h - h) / 2; if (how === 'b') e.y = b.y + b.h - h;
      e.x = Math.round(e.x * 100) / 100; e.y = Math.round(e.y * 100) / 100;
    });
    changed(); renderStage();
  }
  function distSel(axis) {
    if (msel.length < 3) return;
    var P = axis === 'h' ? 'x' : 'y', D = axis === 'h' ? 'w' : 'h';
    var arr = msel.slice().sort(function (a, b) { return a[P] - b[P]; });
    var first = arr[0], last = arr[arr.length - 1], span = last[P] + (last[D] || 0) - first[P];
    var sum = arr.reduce(function (s, e) { return s + (e[D] || 0); }, 0), gap = (span - sum) / (arr.length - 1), pos = first[P];
    arr.forEach(function (e) { e[P] = Math.round(pos * 100) / 100; pos += (e[D] || 0) + gap; });
    changed(); renderStage();
  }
  /* ── sloučení textových polí (PPTX import často rozbije odstavec na víc polí po řádcích)
     mode 'p' = vše do jednoho odstavce (řádky se spojí mezerou), 'pp' = každé pole jako samostatný odstavec */
  function mergeText(mode) {
    var c = msel.filter(function (e) { return e.type === 'text' && e.paras; });
    if (c.length < 2) return;
    // pořadí čtení: shora dolů, na stejném řádku zleva doprava
    c.sort(function (a, b) { return Math.abs(a.y - b.y) > Math.min(a.h || 0, b.h || 0) * 0.5 ? a.y - b.y : a.x - b.x; });
    var list = els(), base = c[0], out = clone(base);
    var paras = [];
    function lastText(rs) { for (var i = rs.length - 1; i >= 0; i--) if (rs[i].t && rs[i].t !== '\n') return rs[i]; return null; }
    function firstText(rs) { for (var i = 0; i < rs.length; i++) if (rs[i].t && rs[i].t !== '\n') return rs[i]; return null; }
    function joinRuns(acc, add) {
      // spojení dvou kusů textu: mezera, nebo rozdělené slovo „infor-“ + „mace“
      var L = lastText(acc), F = firstText(add);
      if (L && F) {
        var lt = L.t, ft = F.t;
        if (/[\u00AD]$/.test(lt)) L.t = lt.replace(/\u00AD$/, '');
        else if (/\S-$/.test(lt) && /^[a-záčďéěíňóřšťúůýž]/.test(ft)) L.t = lt.slice(0, -1);
        else if (!/\s$/.test(lt) && !/^\s/.test(ft)) L.t = lt + ' ';
      }
      return acc.concat(add);
    }
    c.forEach(function (e) {
      (e.paras || []).forEach(function (p) {
        var runs = (p.runs || []).map(function (r) { return r.t === '\n' ? Object.assign({}, r, { t: ' ' }) : Object.assign({}, r); }).filter(function (r) { return r.t; });
        if (mode === 'p') {
          if (!runs.length) return;
          if (!paras.length) { paras.push(Object.assign({}, p, { runs: runs })); delete paras[0].empty; }
          else paras[0].runs = joinRuns(paras[0].runs, runs);
        } else paras.push(Object.assign({}, p, { runs: runs.length ? runs : p.runs || [] }));
      });
    });
    if (!paras.length) return;
    // sousední běhy se stejným stylem sloučit do jednoho (čistší data, snazší úpravy)
    paras.forEach(function (p) {
      var rs = [];
      p.runs.forEach(function (r) {
        var prev = rs[rs.length - 1];
        if (prev && JSON.stringify(Object.assign({}, prev, { t: '' })) === JSON.stringify(Object.assign({}, r, { t: '' }))) prev.t += r.t; else rs.push(r);
      });
      p.runs = rs;
    });
    out.paras = paras;
    var x1 = Math.min.apply(null, c.map(function (e) { return e.x; })), y1 = Math.min.apply(null, c.map(function (e) { return e.y; }));
    var x2 = Math.max.apply(null, c.map(function (e) { return e.x + (e.w || 0); })), y2 = Math.max.apply(null, c.map(function (e) { return e.y + (e.h || 0); }));
    out.x = Math.round(x1 * 100) / 100; out.y = Math.round(y1 * 100) / 100; out.w = Math.round((x2 - x1) * 100) / 100; out.h = Math.round((y2 - y1) * 100) / 100;
    delete out.nowrap; // jinak by se sloučený odstavec nezalomil
    var at = Math.min.apply(null, c.map(function (e) { return list.indexOf(e); }));
    c.forEach(function (e) { var k = list.indexOf(e); if (k >= 0) list.splice(k, 1); });
    list.splice(Math.min(at, list.length), 0, out);
    msel = []; selIdx = list.indexOf(out);
    changed(); renderStage();
    toast('Sloučeno ' + c.length + ' textových polí' + (mode === 'p' ? ' do jednoho odstavce.' : ' – každé jako samostatný odstavec.') + ' Vrátit jde přes Ctrl+Z.');
  }
  function delSel() {
    var c = curSel(); if (!c.length) return;
    var list = els();
    c.forEach(function (e) { if (e.locked) return; var k = list.indexOf(e); if (k >= 0) list.splice(k, 1); });
    selIdx = null; msel = []; changed(); renderStage();
  }
  function dupSel() {
    var c = curSel(); if (!c.length) return;
    var copies = c.map(function (e) { var k = clone(e); k.x += 2; k.y += 2; delete k.locked; els().push(k); return k; });
    changed(); setSel(copies);
  }
  function orderSel(front) {
    var list = els(), c = curSel(); if (!c.length) return;
    var keep = list.filter(function (e) { return c.indexOf(e) < 0; }), sel = list.filter(function (e) { return c.indexOf(e) >= 0; });
    var firstOwn = keep.findIndex(function (x) { return !x.layer; }); if (firstOwn < 0) firstOwn = keep.length;
    var out = front ? keep.concat(sel) : keep.slice(0, firstOwn).concat(sel, keep.slice(firstOwn));
    list.length = 0; Array.prototype.push.apply(list, out);
    changed(); setSel(c);
  }
  (function () {
    var mb = $('[data-multi]'); if (!mb) return;
    mb.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.dataset.align) alignSel(b.dataset.align);
      else if (b.dataset.dist) distSel(b.dataset.dist);
      else if (b.dataset.merge) mergeText(b.dataset.merge);
      else if (b.hasAttribute('data-mdup')) dupSel();
      else if (b.hasAttribute('data-mdel')) delSel();
      else if (b.dataset.morder) orderSel(b.dataset.morder === 'front');
      else if (b.hasAttribute('data-mnone')) select(null);
    });
  })();

  // písma použitá v prezentaci (pro převzetí na jiný slajd)
  var EXTRA_FONTS = ['Plus Jakarta Sans', 'Encode Sans', 'Encode Sans Black', 'Encode Sans Condensed Black', 'Encode Sans Expanded Black', 'Montserrat', 'Open Sans', 'Roboto', 'Lato', 'Source Sans 3', 'Merriweather', 'Playfair Display', 'Bebas Neue', 'Oswald'];
  function fontsInPres() {
    var cnt = {};
    slides.forEach(function (s) { ((s.data && s.data.elements) || []).forEach(function (e) { (e.paras || []).forEach(function (p) { (p.runs || []).forEach(function (r) { if (r.font) cnt[r.font] = (cnt[r.font] || 0) + (r.t || '').length; }); }); }); });
    return Object.keys(cnt).sort(function (a, b) { return cnt[b] - cnt[a]; });
  }
  function fillFonts(cur) {
    var fs = $('[data-fmt-font]'); if (!fs) return;
    var used = fontsInPres(), esc2 = function (x) { return String(x).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;'); };
    var h = '<option value="">Písmo…</option>';
    if (used.length) h += '<optgroup label="Z této prezentace">' + used.map(function (f) { return '<option value="' + esc2(f) + '">' + esc2(f) + '</option>'; }).join('') + '</optgroup>';
    h += '<optgroup label="Další písma">' + EXTRA_FONTS.filter(function (f) { return used.indexOf(f) < 0; }).map(function (f) { return '<option value="' + esc2(f) + '">' + esc2(f) + '</option>'; }).join('') + '</optgroup>';
    h += '<option value="__default">výchozí písmo</option>';
    fs.innerHTML = h; fs.value = cur || '';
    if (cur && fs.value !== cur) { var o = document.createElement('option'); o.value = cur; o.textContent = cur; fs.insertBefore(o, fs.children[1]); fs.value = cur; }
  }
  // ── „po kliknutí“: prvek se při promítání objeví až dalším krokem vpřed (šipka, mezerník, klik)
  function maxStep(skip) { var m = 0; els().forEach(function (x) { if (x !== skip && !x.reveal && x.step > m) m = x.step; }); return m; }
  function stepState(e) {
    var b = $('[data-step]'), sel = $('[data-step-n]'); if (!b) return;
    b.hidden = !!e.reveal;
    var on = e.step > 0 && !e.reveal;
    b.classList.toggle('on', on);
    b.textContent = on ? '👆 po kliknutí' : '👆 hned';
    b.title = on ? 'Prvek se při promítání objeví až po kliknutí (šipka →, mezerník). Kliknutím zrušíte.' : 'Prvek je vidět hned. Kliknutím nastavíte, aby se objevil až po kliknutí – před přechodem na další slajd.';
    sel.hidden = !on;
    if (on) {
      var n = Math.max(maxStep(e) + 1, e.step), h = '';
      for (var k = 1; k <= n; k++) h += '<option value="' + k + '">' + k + '. klik' + (els().some(function (x) { return x !== e && !x.reveal && x.step === k; }) ? ' (spolu s dalšími)' : '') + '</option>';
      sel.innerHTML = h; sel.value = String(e.step);
    }
  }
  $('[data-step]').addEventListener('click', function () {
    var e = els()[selIdx]; if (!e || e.reveal) return;
    if (e.step > 0) delete e.step; else { e.step = maxStep(e) + 1; toast('Prvek se při promítání objeví po ' + e.step + '. kliknutí. Pořadí změníte vedle tlačítka, náhled vyzkoušíte klávesou P.'); }
    changed(); renderStage();
  });
  $('[data-step-n]').addEventListener('change', function () { var e = els()[selIdx]; if (!e) return; e.step = +this.value; changed(); renderStage(); });
  function toolbarState() {
    var t = $('[data-el-tools]');
    var e = selIdx !== null ? els()[selIdx] : null;
    t.hidden = !e;
    if (!e) return;
    stepState(e);
    var isL = SlideRender.isLine(e);
    t.classList.toggle('is-line', isL);
    t.classList.toggle('is-audio', e.type === 'audio');
    t.classList.toggle('is-model', e.type === 'model');
    var isMedia = /^(image|video|model)$/.test(e.type);
    t.classList.toggle('is-media', isMedia);
    var rb = $('[data-ratio]');
    if (rb && isMedia) { rb.classList.toggle('on', !e.ratioFree); rb.textContent = e.ratioFree ? '⛓️‍💥 poměr volný' : '🔗 poměr zamčen'; rb.title = e.ratioFree ? 'Poměr stran se při změně velikosti nedrží – kliknutím zamknete' : 'Poměr stran se drží (obrázek se nedeformuje). Kliknutím odemknete; dočasně stačí držet Shift.'; }
    if (e.type === 'model') { $('[data-model-rotate]').classList.toggle('on', !!e.rotate); $('[data-model-bg-sw]').style.background = e.bg || 'transparent'; return; }
    if (e.type === 'audio') { $('[data-audio-auto]').classList.toggle('on', !!e.autoplay); $('[data-audio-hide]').classList.toggle('on', !!e.hideIcon); $('[data-audio-hide]').textContent = e.hideIcon ? '🙈 ikona skrytá' : '👁 ikona vidět'; return; }
    if (isL) {
      var L = e.line || {};
      $('[data-line-sw]').style.background = L.color || '#000';
      var ws = $('[data-line-w]'), wv = String(L.w || 1);
      if (!ws.querySelector('option[value="' + wv + '"]')) { var o = document.createElement('option'); o.value = wv; o.textContent = String(wv).replace('.', ',') + ' pt'; ws.appendChild(o); }
      ws.value = wv;
      $('[data-line-dash]').value = L.dash === true ? 'dash' : (L.dash || '');
      $('[data-line-size]').value = L.arrowSize || '';
      $('[data-line-arrow="start"]').classList.toggle('on', !!L.arrowStart);
      $('[data-line-arrow="end"]').classList.toggle('on', !!L.arrowEnd);
      return;
    }
    var r = firstRun(e);
    fillFonts(r && r.font);
    syncWeight(e); syncSize(e);
    $('[data-color-sw]').style.background = (r && r.color) || '#000';
    $('[data-fill-sw]').style.background = e.fill || 'transparent';
    $('[data-fill-sw]').classList.toggle('sw-none', !e.fill && !e.gradient);
    syncTbg(e);
    $('[data-oline-sw]').style.background = (e.line && e.line.color) || 'transparent';
    var ow = $('[data-oline-w]'), owv = e.line ? String(e.line.w || 0.75) : '0';
    if (!ow.querySelector('option[value="' + owv + '"]')) { var oo = document.createElement('option'); oo.value = owv; oo.textContent = 'obrys ' + owv.replace('.', ',') + ' pt'; ow.appendChild(oo); }
    ow.value = owv;
  }

  function keepsRatio(e) { return /^(image|video|model)$/.test(e.type) && !e.ratioFree; }
  function firstRun(e) { return e.paras && e.paras[0] && e.paras[0].runs && e.paras[0].runs[0]; }

  // tažení / změna velikosti
  var drag = null;
  stage.addEventListener('pointerdown', function (ev) {
    if (editing !== null && ev.target.closest('[contenteditable=true]')) return;
    var n = ev.target.closest('.pe-el');
    if (n && ev.altKey && document.elementsFromPoint) {
      // Alt + klik: další prvek pod kurzorem (cyklicky)
      var stack = [];
      document.elementsFromPoint(ev.clientX, ev.clientY).forEach(function (x) { var q = x.closest && x.closest('.pe-el'); if (q && stack.indexOf(q) < 0 && !q.classList.contains('pe-elock') && !q.classList.contains('pe-edhid')) stack.push(q); });
      var curN = stack.filter(function (q) { return +q.dataset.idx === selIdx; })[0];
      if (stack.length > 1 && curN) n = stack[(stack.indexOf(curN) + 1) % stack.length];
    }
    var r0 = stage.getBoundingClientRect();
    if (!n) {
      // tažení po prázdném místě = výběrový obdélník (Shift/Ctrl přidává k výběru)
      if (ev.button > 0) return;
      if (editing !== null) endEdit();
      var add = ev.shiftKey || ev.ctrlKey || ev.metaKey;
      drag = { marquee: true, x: ev.clientX, y: ev.clientY, W: r0.width, H: r0.height, L: r0.left, T: r0.top, base: add ? curSel() : [], moved: false };
      stage.setPointerCapture(ev.pointerId); ev.preventDefault();
      return;
    }
    var i = +n.dataset.idx, e0 = els()[i];
    if ((ev.shiftKey || ev.ctrlKey || ev.metaKey) && !(ev.target.dataset && ev.target.dataset.h)) { toggleSel(e0); ev.preventDefault(); return; }
    if (msel.length > 1 && msel.indexOf(e0) >= 0) {
      // posun celé skupiny
      drag = { group: true, x: ev.clientX, y: ev.clientY, W: r0.width, H: r0.height, o: msel.map(function (q) { return { e: q, x: q.x, y: q.y }; }), moved: false };
      stage.setPointerCapture(ev.pointerId); ev.preventDefault();
      return;
    }
    if (i !== selIdx || msel.length) select(i);
    var e = els()[i], r = stage.getBoundingClientRect();
    drag = { i: i, h: (ev.target.dataset && ev.target.dataset.h) || null, x: ev.clientX, y: ev.clientY, W: r.width, H: r.height, o: { x: e.x, y: e.y, w: e.w, h: e.h }, moved: false, line: SlideRender.isLine(e) ? SlideRender.linePts(e) : null };
    stage.setPointerCapture(ev.pointerId);
    ev.preventDefault();
  });
  stage.addEventListener('pointermove', function (ev) {
    if (!drag) return;
    var dx = (ev.clientX - drag.x) / drag.W * 100, dy = (ev.clientY - drag.y) / drag.H * 100;
    if (Math.abs(dx) + Math.abs(dy) > 0.3) drag.moved = true;
    if (!drag.moved) return;
    if (drag.marquee) {
      var inn = stage.querySelector('.sr-inner'), mq = stage.querySelector('.pe-marquee');
      if (!mq && inn) { mq = document.createElement('div'); mq.className = 'pe-marquee'; inn.appendChild(mq); }
      var ax = (drag.x - drag.L) / drag.W * 100, ay = (drag.y - drag.T) / drag.H * 100, bx = ax + dx, by = ay + dy;
      drag.rect = { x: Math.min(ax, bx), y: Math.min(ay, by), w: Math.abs(dx), h: Math.abs(dy) };
      if (mq) { mq.style.left = drag.rect.x + '%'; mq.style.top = drag.rect.y + '%'; mq.style.width = drag.rect.w + '%'; mq.style.height = drag.rect.h + '%'; }
      var R = drag.rect;
      stage.querySelectorAll('.pe-el').forEach(function (nn) {
        var q = els()[+nn.dataset.idx];
        nn.classList.toggle('pe-mhot', !!q && selectable(q) && q.x < R.x + R.w && q.x + (q.w || 0) > R.x && q.y < R.y + R.h && q.y + (q.h || 0) > R.y);
      });
      return;
    }
    if (drag.group) {
      var sn = function (v) { return Math.round(v * 4) / 4; };
      drag.o.forEach(function (o) { o.e.x = sn(o.x + dx); o.e.y = sn(o.y + dy); placeNode(o.e); });
      var mbx = stage.querySelector('.pe-mbox'); if (mbx) { var bb = mbox(); mbx.style.left = bb.x + '%'; mbx.style.top = bb.y + '%'; }
      return;
    }
    var e = els()[drag.i], o = drag.o;
    var snap = function (v) { return Math.round(v * 4) / 4; };
    if (drag.line) {
      var q = drag.line.slice(), ar = drag.W / drag.H;
      if (!drag.h) { q[0] += dx; q[2] += dx; q[1] += dy; q[3] += dy; q = q.map(snap); }
      else {
        var a = drag.h === 'p1' ? 0 : 2, b = a ? 0 : 2;
        q[a] = snap(q[a] + dx); q[a + 1] = snap(q[a + 1] + dy);
        if (ev.shiftKey) { // úhel po 15° (ve skutečném poměru stran)
          var vx = (q[a] - q[b]) * ar, vy = q[a + 1] - q[b + 1], len = Math.sqrt(vx * vx + vy * vy), ang = Math.round(Math.atan2(vy, vx) / (Math.PI / 12)) * (Math.PI / 12);
          q[a] = q[b] + Math.cos(ang) * len / ar; q[a + 1] = q[b + 1] + Math.sin(ang) * len;
        }
      }
      setLinePts(e, q[0], q[1], q[2], q[3]); updateLineNode(drag.i); return;
    }
    if (!drag.h) { e.x = snap(o.x + dx); e.y = snap(o.y + dy); }
    else {
      if (drag.h.indexOf('e') >= 0) e.w = Math.max(2, snap(o.w + dx));
      if (drag.h.indexOf('s') >= 0) e.h = Math.max(2, snap(o.h + dy));
      if (drag.h.indexOf('w') >= 0) { e.x = snap(o.x + dx); e.w = Math.max(2, snap(o.w - dx)); }
      if (drag.h.indexOf('n') >= 0) { e.y = snap(o.y + dy); e.h = Math.max(2, snap(o.h - dy)); }
      // obrázky (a videa, 3D) drží poměr stran; odemknout jde tlačítkem 🔗 v liště, dočasně Shiftem
      if (keepsRatio(e) !== ev.shiftKey && o.w > 0 && o.h > 0) {
        var s1 = e.w / o.w, s2 = e.h / o.h, k = Math.abs(s1 - 1) >= Math.abs(s2 - 1) ? s1 : s2;
        k = Math.max(k, 2 / Math.min(o.w, o.h));
        e.w = o.w * k; e.h = o.h * k;
        e.x = drag.h.indexOf('w') >= 0 ? o.x + o.w - e.w : o.x;
        e.y = drag.h.indexOf('n') >= 0 ? o.y + o.h - e.h : o.y;
      }
    }
    var n = stage.querySelector('.sr-el[data-idx="' + drag.i + '"]');
    if (n) { n.style.left = e.x + '%'; n.style.top = e.y + '%'; n.style.width = e.w + '%'; n.style.height = e.h + '%'; }
  });
  stage.addEventListener('pointerup', function (ev) {
    try { stage.releasePointerCapture(ev.pointerId); } catch (e) {}
    var d = drag; drag = null;
    if (d && d.marquee) {
      if (!d.moved || !d.rect) { if (!d.base.length) select(null); return; }
      var R = d.rect, hit = els().filter(function (q) { return selectable(q) && q.x < R.x + R.w && q.x + (q.w || 0) > R.x && q.y < R.y + R.h && q.y + (q.h || 0) > R.y; });
      setSel(d.base.concat(hit));
      if (hit.length > 1 && !localStorage.getItem('pe-mhint')) { try { localStorage.setItem('pe-mhint', '1'); } catch (er) {} toast('Vybráno víc prvků – táhněte je naráz, posouvejte šipkami, zarovnejte v liště nahoře. Shift + klik přidá nebo odebere prvek.'); }
      return;
    }
    if (d && d.moved) { changed(); if (d.group) renderStage(); }
  });

  // úpravy textu
  stage.addEventListener('dblclick', function (ev) {
    // zachycení ukazatele přesměruje cíl události na plátno – prvek najdeme podle souřadnic
    var hit = document.elementFromPoint(ev.clientX, ev.clientY);
    var n = (hit && hit.closest('.pe-el')) || ev.target.closest('.pe-el'); if (!n) return;
    var e = els()[+n.dataset.idx];
    if (!e || !e.paras) return;
    var tb = n.querySelector('.sr-tb'); if (!tb) return;
    editing = +n.dataset.idx;
    tb.contentEditable = 'true';
    tb.focus();
    n.classList.add('pe-editing');
    tb.addEventListener('blur', endEdit, { once: true });
  });

  function endEdit() {
    if (editing === null) return;
    var i = editing; editing = null;
    var n = stage.querySelector('.sr-el[data-idx="' + i + '"]');
    var e = els()[i];
    if (!n || !e) return;
    var tb = n.querySelector('.sr-tb');
    var paras = [], old = e.paras || [];
    var lastProps = clone(firstRun(e) || { size: 24 }); delete lastProps.t;
    tb.querySelectorAll('p.sr-p').forEach(function (p) {
      var opi = p.dataset.pi !== undefined ? +p.dataset.pi : null;
      var op = opi !== null && old[opi] ? clone(old[opi]) : { runs: [] };
      var runs = [];
      // projdeme obsah odstavce; vlastnosti běhu bereme z nejbližšího [data-ri], odkaz z nadřazeného <a>
      var push = function (t, props, link) {
        if (!t) return;
        var r = clone(props); delete r.t; delete r.link;
        if (link) r.link = link;
        var last = runs[runs.length - 1];
        if (last) { var a = clone(last); delete a.t; if (JSON.stringify(a) === JSON.stringify(r)) { last.t += t; return; } }
        r.t = t; runs.push(r);
      };
      (function walk(node, props, link) {
        node.childNodes.forEach(function (c) {
          if (c.nodeType === 3) { push(c.textContent, props, link); return; }
          if (c.nodeType !== 1 || c.tagName === 'BR' || (c.classList && c.classList.contains('sr-bullet'))) return;
          var pr = props, lk = link;
          var ri = c.dataset && c.dataset.ri !== undefined ? +c.dataset.ri : null;
          if (ri !== null && op.runs[ri]) { pr = clone(op.runs[ri]); lastProps = clone(pr); delete lastProps.t; delete lastProps.link; }
          if (c.tagName === 'A') lk = c.getAttribute('href') || null;
          if (c.tagName === 'B' || c.tagName === 'STRONG') { pr = clone(pr); pr.b = true; }
          if (c.tagName === 'I' || c.tagName === 'EM') { pr = clone(pr); pr.i = true; }
          walk(c, pr, lk);
        });
      })(p, lastProps, null);
      delete op.empty;
      op.runs = runs;
      if (!runs.length) op.empty = (lastProps.size || 18);
      paras.push(op);
    });
    // text napsaný mimo odstavce (nový řádek v prohlížeči)
    if (!paras.length) paras.push({ runs: [Object.assign(clone(lastProps), { t: tb.textContent })] });
    e.paras = paras;
    changed();
    renderStage();
  }

  // přidání prvků
  root.querySelectorAll('[data-add]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = b.dataset.add, e;
      if (t === 'text') e = { type: 'text', x: 20, y: 40, w: 60, h: 14, anchor: 't', pad: [0.75, 0.67, 0.75, 0.67], paras: [{ runs: [{ t: 'Nový text', size: 28, color: '#0F2747' }] }] };
      if (t === 'shape') e = { type: 'shape', geom: 'roundRect', radius: 2, x: 30, y: 30, w: 40, h: 30, fill: '#E4ECF8' };
      if (t === 'rect-outline') e = { type: 'shape', geom: 'rect', x: 30, y: 30, w: 40, h: 30, line: { color: '#0F2747', w: 3 } };
      if (t === 'ellipse') e = { type: 'shape', geom: 'ellipse', x: 35, y: 28, w: 30, h: 44, fill: '#E4ECF8' };
      if (t === 'ellipse-outline') e = { type: 'shape', geom: 'ellipse', x: 35, y: 28, w: 30, h: 44, line: { color: '#0F2747', w: 3 } };
      var sl = $('[data-shape-list]'); if (sl) sl.hidden = true;
      if (t === 'line' || t === 'arrow') e = { type: 'shape', geom: t === 'arrow' ? 'straightConnector1' : 'line', x: 30, y: 50, w: 40, h: 0, line: { color: '#0F2747', w: 3, arrowEnd: t === 'arrow' || undefined } };
      if (t === 'reveal') e = { type: 'text', reveal: true, x: 20, y: 66, w: 60, h: 18, anchor: 'ctr', fill: '#FFF1CC', radius: 2, pad: [1, 1, 1, 1], paras: [{ align: 'center', runs: [{ t: 'Odpověď, která se ukáže po kliknutí', size: 24, b: true, color: '#0F2747' }] }] };
      els().push(e); selIdx = els().length - 1; changed(); renderStage();
    });
  });
  $('[data-add-image]').addEventListener('change', function () {
    var f = this.files[0]; if (!f) return;
    var fd = new FormData(); fd.append('file', f);
    status('Nahrávám obrázek…');
    pstApi('admin/api/slide/' + S().id + '/image', fd).then(function (j) {
      if (j.error) { toast(j.error, true); status(''); return; }
      var img = new Image();
      img.onload = function () {
        var ar = img.naturalWidth / img.naturalHeight, sr = PE.w / PE.h;
        var w = 40, h = w * sr / ar; if (h > 70) { h = 70; w = h * ar / sr; }
        els().push({ type: 'image', src: j.src, x: (100 - w) / 2, y: (100 - h) / 2, w: w, h: h });
        selIdx = els().length - 1; changed(); renderStage();
      };
      img.src = PE.media + j.src;
    });
    this.value = '';
  });

  // formátování vybraného prvku
  function eachRun(e, fn) { (e.paras || []).forEach(function (p) { (p.runs || []).forEach(fn); }); }
  root.querySelectorAll('[data-fmt]').forEach(function (b) {
    b.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
    b.addEventListener('click', function () {
      if (editing !== null) endEdit();
      var e = els()[selIdx]; if (!e) return;
      var f = b.dataset.fmt, r0 = firstRun(e);
      if (f === 'delete') { els().splice(selIdx, 1); selIdx = null; }
      else if (f === 'front') { els().push(els().splice(selIdx, 1)[0]); selIdx = els().length - 1; }
      else if (f === 'back') { var firstOwn = els().findIndex(function (x) { return !x.layer; }); els().splice(Math.max(0, firstOwn), 0, els().splice(selIdx, 1)[0]); selIdx = Math.max(0, firstOwn); }
      else if (['b', 'i', 'u'].indexOf(f) >= 0) { var v = !(r0 && (r0[f] || (f === 'b' && +r0.w >= 600))); eachRun(e, function (r) { r[f] = v; if (f === 'b' && !v && +r.w >= 600) delete r.w; }); }
      else if (f === 'bigger' || f === 'smaller') eachRun(e, function (r) { r.size = Math.max(6, Math.round((r.size || 18) * (f === 'bigger' ? 1.12 : 0.89))); });
      else if (f === 'left' || f === 'center') (e.paras || []).forEach(function (p) { if (f === 'left') delete p.align; else p.align = 'center'; });
      else if (f === 'bullet') { var has = e.paras && e.paras[0] && e.paras[0].bullet; (e.paras || []).forEach(function (p) { if (has) delete p.bullet; else p.bullet = '•'; }); }
      changed(); renderStage();
    });
  });
  var rl = $('[data-relines]');
  if (rl) rl.addEventListener('click', function () {
    if (!confirm('Opravit slajdy podle původního PPTX?\n\n• doplní čáry a šipky, které chybí\n• animované GIFy znovu rozpohybuje\n• obnoví průhlednost obrázků (průhledná barva, průhlednost obrázku)\n• převede zvuky a videa vložené do slajdů\n• opraví řádkování textu, proložení písma (Canva) a vlastní tvary (např. barevné proužky u rámečků)\n\nVaše úpravy, komentáře i výklad zůstanou.')) return;
    rl.disabled = true; var old = rl.textContent; rl.textContent = 'Procházím PPTX…';
    flush().then(function () { return pstApi('admin/api/pres/' + PE.id + '/repair', {}); }).then(function (j) {
      rl.disabled = false; rl.textContent = old;
      if (j.error) return toast(j.error, true);
      if (!j.added) return toast('Nic nechybělo – slajdy odpovídají původnímu PPTX.');
      toast('Opraveno ' + j.added + ' prvků na ' + j.slides + ' slajdech' + (j.gifs ? ' (animované GIFy: ' + j.gifs + ')' : '') + '. Načítám…');
      setTimeout(function () { location.reload(); }, 1200);
    });
  });

  // ── náhled slajdu (jak ho uvidí studenti: videa, odkazy, odkrývání, výklad)
  function slidePreview(start) {
    flush();
    var i = start, d = document.createElement('dialog'); d.className = 'pst-dlg sp-dlg';
    d.innerHTML = '<div class="sp-in"><div class="sp-head"><b data-sp-n></b><span class="hint">náhled pro studenty · ←/→ další slajd · Esc zavřít</span><button type="button" class="btn btn-ghost btn-sm btn-icon" data-sp-x aria-label="Zavřít">✕</button></div>' +
      '<div class="sp-stage" data-sp-stage></div>' +
      '<div class="sp-foot"><button type="button" class="btn btn-ghost btn-sm" data-sp-prev>← Předchozí</button><div class="sp-extra" data-sp-extra></div><button type="button" class="btn btn-ghost btn-sm" data-sp-next>Další →</button></div></div>';
    document.body.appendChild(d);
    var st = d.querySelector('[data-sp-stage]'), ex = d.querySelector('[data-sp-extra]');
    function draw(all) {
      var s = slides[i];
      d.querySelector('[data-sp-n]').textContent = 'Slajd ' + (i + 1) + ' / ' + slides.length + (s.hidden ? ' · skrytý' : '');
      var avail = Math.min(window.innerWidth - 80, (window.innerHeight - 220) * PE.w / PE.h);
      st.style.width = Math.max(320, avail) + 'px';
      SlideRender.render(st, s.data, { w: PE.w, h: PE.h, media: PE.media, fallback: s.useFallback ? s.fallback : null, onLink: function (u) { var m = /^#(\d+)/.exec(u); if (m) { i = Math.max(0, Math.min(slides.length - 1, +m[1] - 1)); draw(); } }, steps: true, revealAll: !!all });
      ex.innerHTML = '';
      if (s.audio) { var a = document.createElement('audio'); a.controls = true; a.src = s.audio; a.preload = 'none'; ex.appendChild(a); }
      if (s.comment) { var c = document.createElement('p'); c.className = 'sp-comment'; c.textContent = s.comment; ex.appendChild(c); }
      nav();
    }
    function close() { st.innerHTML = ''; d.close(); d.remove(); if (i !== cur) go(i); }
    d.querySelector('[data-sp-x]').addEventListener('click', close);
    d.addEventListener('cancel', function (ev) { ev.preventDefault(); close(); });
    d.addEventListener('click', function (ev) { if (ev.target === d) close(); });
    // vpřed nejdřív odkrývá prvky „po kliknutí“, teprve pak další slajd
    function nav() { var k = SlideRender.stepInfo(st); d.querySelector('[data-sp-prev]').disabled = i === 0 && !k.cur; d.querySelector('[data-sp-next]').disabled = i >= slides.length - 1 && k.cur >= k.n; }
    function fw() { if (SlideRender.stepNext(st)) return nav(); if (i < slides.length - 1) { i++; draw(); } }
    function bw() { if (SlideRender.stepPrev(st)) return nav(); if (i > 0) { i--; draw(true); } }
    d.querySelector('[data-sp-prev]').addEventListener('click', bw);
    d.querySelector('[data-sp-next]').addEventListener('click', fw);
    st.addEventListener('click', function (ev) { if (!ev.target.closest('a,button,video,audio,iframe,model-viewer,.sr-hit')) fw(); });
    var kh = function (ev) {
      if (/INPUT|TEXTAREA|SELECT/.test(ev.target.tagName)) return;
      if (ev.key === 'ArrowRight' || ev.key === ' ' || ev.key === 'PageDown') { fw(); ev.preventDefault(); ev.stopPropagation(); }
      if (ev.key === 'ArrowLeft' || ev.key === 'PageUp') { bw(); ev.preventDefault(); ev.stopPropagation(); }
    };
    document.addEventListener('keydown', kh, true);
    d.addEventListener('close', function () { document.removeEventListener('keydown', kh, true); });
    d.showModal(); draw();
  }
  $('[data-undo]').addEventListener('click', function () { undo(false); });
  $('[data-redo]').addEventListener('click', function () { undo(true); });
  $('[data-slide-preview]').addEventListener('click', function () { slidePreview(cur); });
  document.addEventListener('keydown', function (ev) {
    if ((ev.key === 'p' || ev.key === 'P') && !ev.ctrlKey && !ev.metaKey && !ev.altKey && editing === null && !/INPUT|TEXTAREA|SELECT/.test(ev.target.tagName) && !ev.target.isContentEditable && !document.querySelector('dialog[open]')) { ev.preventDefault(); slidePreview(cur); }
  });

  // ── tvary: menu, bez výplně, obrys
  var smb = $('[data-shape-menu]'), sml = $('[data-shape-list]');
  smb.addEventListener('click', function (ev) { ev.stopPropagation(); sml.hidden = !sml.hidden; });
  document.addEventListener('click', function (ev) { if (!ev.target.closest('.tb-dd')) sml.hidden = true; });
  $('[data-fill-none]').addEventListener('click', function () { var e = els()[selIdx]; if (!e) return; delete e.fill; delete e.gradient; delete e.fillImage; if (e.type === 'shape' && !e.line) e.line = { color: '#0F2747', w: 1.5 }; changed(); renderStage(); });
  $('[data-oline-color]').addEventListener('input', function () { var e = els()[selIdx]; if (!e) return; e.line = e.line || { w: 1.5 }; e.line.color = this.value.toUpperCase(); changed(); renderStage(); });
  $('[data-oline-w]').addEventListener('change', function () { var e = els()[selIdx]; if (!e) return; var w = parseFloat(this.value); if (!w) delete e.line; else { e.line = e.line || { color: '#0F2747' }; e.line.w = w; } changed(); renderStage(); });

  // ── zvuk: automatické přehrání, skrytí ikony
  $('[data-audio-auto]').addEventListener('click', function () { var e = els()[selIdx]; if (!e || e.type !== 'audio') return; if (e.autoplay) { delete e.autoplay; delete e.hideIcon; } else e.autoplay = true; changed(); renderStage(); toast(e.autoplay ? 'Zvuk se přehraje sám po otevření slajdu (některé prohlížeče to blokují – pak stačí kliknout).' : 'Zvuk se přehraje až po kliknutí.'); });
  $('[data-audio-hide]').addEventListener('click', function () { var e = els()[selIdx]; if (!e || e.type !== 'audio') return; if (!e.autoplay) return toast('Ikonu jde skrýt jen u zvuku, který hraje automaticky.', true); if (e.hideIcon) delete e.hideIcon; else e.hideIcon = true; changed(); renderStage(); });

  // ── nástroje čáry
  function lineEl() { var e = els()[selIdx]; if (!e || !SlideRender.isLine(e)) return null; e.line = e.line || { color: '#000000', w: 1 }; return e; }
  function lineChanged(e) { Object.keys(e.line).forEach(function (k) { if (e.line[k] === false || e.line[k] === '' || e.line[k] == null) delete e.line[k]; }); changed(); renderStage(); }
  $('[data-line-color]').addEventListener('input', function () { var e = lineEl(); if (!e) return; e.line.color = this.value.toUpperCase(); lineChanged(e); });
  $('[data-line-w]').addEventListener('change', function () { var e = lineEl(); if (!e) return; e.line.w = parseFloat(this.value); lineChanged(e); });
  $('[data-line-dash]').addEventListener('change', function () { var e = lineEl(); if (!e) return; e.line.dash = this.value; lineChanged(e); });
  $('[data-line-size]').addEventListener('change', function () { var e = lineEl(); if (!e) return; e.line.arrowSize = this.value; lineChanged(e); });
  root.querySelectorAll('[data-line-arrow]').forEach(function (b) {
    b.addEventListener('click', function () { var e = lineEl(); if (!e) return; var k = b.dataset.lineArrow === 'start' ? 'arrowStart' : 'arrowEnd'; e.line[k] = !e.line[k]; lineChanged(e); });
  });
  $('[data-line-flip]').addEventListener('click', function () { var e = lineEl(); if (!e) return; var p = SlideRender.linePts(e); setLinePts(e, p[2], p[3], p[0], p[1]); lineChanged(e); });

  // ── odkazy: na označený text (při psaní) nebo na celý prvek
  var linkBtn = $('[data-fmt-link]');
  linkBtn.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
  linkBtn.addEventListener('click', function () {
    var e = els()[selIdx]; if (!e) return;
    var range = null, tb = null, curA = null;
    if (editing !== null) {
      tb = stage.querySelector('.sr-el[data-idx="' + editing + '"] .sr-tb');
      var sel = window.getSelection();
      if (tb && sel.rangeCount && tb.contains(sel.anchorNode)) {
        range = sel.getRangeAt(0).cloneRange();
        var an = sel.anchorNode.nodeType === 3 ? sel.anchorNode.parentNode : sel.anchorNode;
        curA = an.closest && an.closest('a');
        if (range.collapsed && curA) { range = document.createRange(); range.selectNodeContents(curA); }
        if (range.collapsed) { toast('Označte text, ze kterého má být odkaz (nebo ukončete psaní a odkaz dejte na celý prvek).', true); return; }
        tb.removeEventListener('blur', endEdit); // výběr adresy nesmí ukončit psaní
      } else range = null;
    }
    var current = range ? (curA ? curA.getAttribute('href') : '') : (e.link || '');
    linkPopover(linkBtn, current, range ? 'text' : 'el', function (url) {
      if (range) {
        tb.focus();
        var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(range);
        if (url) document.execCommand('createLink', false, url); else document.execCommand('unlink');
        if (curA && !url) curA.replaceWith.apply(curA, Array.prototype.slice.call(curA.childNodes));
        tb.addEventListener('blur', endEdit, { once: true });
        endEdit();
      } else {
        if (url) e.link = url; else delete e.link;
        changed(); renderStage();
      }
      toast(url ? 'Odkaz vložen – ve výkladu pro studenty bude klikací.' : 'Odkaz odebrán.');
    }, function () { if (range && tb) { tb.focus(); tb.addEventListener('blur', endEdit, { once: true }); } });
  });
  function linkPopover(anchor, current, mode, done, cancel) {
    var old = document.querySelector('.link-pop'); if (old) old.remove();
    var pop = document.createElement('div'); pop.className = 'link-pop';
    var opts = '<option value="">— nebo skok v prezentaci —</option><option value="#next">další slajd</option><option value="#prev">předchozí slajd</option><option value="#first">první slajd</option>';
    slides.forEach(function (s, k) { opts += '<option value="#slide:' + (k + 1) + '">slajd ' + (k + 1) + (s.text ? ' – ' + String(s.text).split('\n')[0].slice(0, 40).replace(/</g, '&lt;') : '') + '</option>'; });
    pop.innerHTML = '<b>' + (mode === 'text' ? 'Odkaz z označeného textu' : 'Odkaz na celý prvek') + '</b>' +
      '<input class="input" type="url" placeholder="https://… nebo mailto:…" data-lp-url>' +
      '<select class="input" data-lp-slide>' + opts + '</select>' +
      '<div class="lp-row"><button type="button" class="btn btn-sun btn-sm" data-lp-ok>Vložit</button>' + (current ? '<button type="button" class="btn btn-ghost btn-sm" data-lp-del>Odebrat odkaz</button>' : '') + '<button type="button" class="btn btn-ghost btn-sm" data-lp-x>Zrušit</button></div>' +
      '<span class="hint">Webové odkazy se studentům otevřou v nové kartě.</span>';
    document.body.appendChild(pop);
    var r = anchor.getBoundingClientRect();
    pop.style.left = Math.max(8, Math.min(window.innerWidth - 350, r.left - 140)) + 'px'; pop.style.top = (r.bottom + 8) + 'px';
    var u = pop.querySelector('[data-lp-url]'), sl = pop.querySelector('[data-lp-slide]');
    if (current.charAt(0) === '#') sl.value = current; else u.value = current;
    sl.addEventListener('change', function () { if (sl.value) u.value = ''; });
    u.addEventListener('input', function () { if (u.value) sl.value = ''; });
    var close = function () { pop.remove(); document.removeEventListener('pointerdown', outside, true); };
    var outside = function (ev) { if (!pop.contains(ev.target)) { close(); cancel(); } };
    setTimeout(function () { document.addEventListener('pointerdown', outside, true); }, 0);
    var ok = function () {
      var v = sl.value || u.value.trim();
      if (v && !sl.value) {
        if (/^www\./i.test(v)) v = 'https://' + v;
        if (!/^(https?:\/\/|mailto:)/i.test(v)) { if (/^[\w-]+(\.[\w-]+)+/.test(v)) v = 'https://' + v; else return toast('Zadejte celou adresu, např. https://www.e-bezpeci.cz', true); }
      }
      close(); if (v) done(v); else cancel();
    };
    pop.querySelector('[data-lp-ok]').addEventListener('click', ok);
    u.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); ok(); } if (ev.key === 'Escape') { close(); cancel(); } });
    var del = pop.querySelector('[data-lp-del]'); if (del) del.addEventListener('click', function () { close(); done(''); });
    pop.querySelector('[data-lp-x]').addEventListener('click', function () { close(); cancel(); });
    u.focus();
  }
  // v editoru se odkazy neotevírají
  stage.addEventListener('click', function (ev) { if (ev.target.closest('a')) ev.preventDefault(); });

  // tloušťka (řez) písma 100–900 – u textu v úpravě jen pro označenou část, jinak pro celé pole
  $('[data-fmt-weight]').addEventListener('change', function () {
    var e = els()[selIdx]; if (!e) return;
    var w = +this.value;
    if (editing !== null) endEdit();
    eachRun(e, function (r) { r.w = w; delete r.b; }); // tloušťka nahrazuje „tučné“
    changed(); renderStage();
  });
  // přesná velikost písma v pt (celé pole; při různých velikostech v poli se pole ukáže prázdné)
  var sizeIn = $('[data-fmt-size]');
  function applySize() {
    var e = els()[selIdx]; if (!e || !e.paras) return;
    var v = parseFloat(String(sizeIn.value).replace(',', '.'));
    if (!(v >= 4 && v <= 400)) { syncSize(e); return; }
    v = Math.round(v * 2) / 2;
    if (editing !== null) endEdit();
    eachRun(e, function (r) { r.size = v; });
    (e.paras || []).forEach(function (p) { if (p.empty) p.empty = v; });
    changed(); renderStage();
  }
  sizeIn.addEventListener('change', applySize);
  sizeIn.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); applySize(); sizeIn.blur(); } if (ev.key === 'Escape') { syncSize(els()[selIdx]); sizeIn.blur(); } });
  function syncSize(e) {
    if (!sizeIn || document.activeElement === sizeIn) return;
    var sizes = {};
    (e && e.paras || []).forEach(function (p) { (p.runs || []).forEach(function (r) { if (r.t && r.t !== '\n') sizes[r.size || 18] = 1; }); });
    var k = Object.keys(sizes);
    sizeIn.value = k.length === 1 ? String(+k[0]).replace(/\.0+$/, '') : '';
    sizeIn.placeholder = k.length > 1 ? 'různé' : '';
  }
  function syncWeight(e) {
    var s = $('[data-fmt-weight]'); if (!s) return;
    var r = firstRun(e), pf = r && r.font && SlideRender.parseFont ? SlideRender.parseFont(r.font) : null;
    var w = r ? (+r.w || (pf && pf.weight) || (r.b ? 700 : 400)) : 400;
    s.value = String(Math.round(w / 100) * 100);
  }
  $('[data-fmt-font]').addEventListener('change', function () {
    var e = els()[selIdx]; if (!e || !this.value) return;
    if (editing !== null) endEdit();
    var v = this.value; eachRun(e, function (r) { if (v === '__default') delete r.font; else r.font = v; });
    changed(); renderStage(); toast(v === '__default' ? 'Písmo vráceno na výchozí.' : 'Písmo: ' + v);
  });
  // video na slajdu
  $('[data-add-sound]').addEventListener('change', function () {
    var f = this.files[0]; if (!f) return; this.value = '';
    var fd = new FormData(); fd.append('file', f); status('Nahrávám zvuk…');
    pstApi('admin/api/slide/' + S().id + '/sound', fd).then(function (j) {
      if (j.error) { status(''); return toast(j.error, true); }
      var h = 12, w = h * PE.h / PE.w;
      els().push({ type: 'audio', src: j.src, x: 100 - w - 4, y: 100 - h - 6, w: w, h: h });
      selIdx = els().length - 1; changed(); renderStage(); status('Zvuk vložen');
      toast('Zvuk vložen – studenti ho přehrají kliknutím na ikonu. Automatické přehrání zapnete v liště.');
    });
  });
  $('[data-add-model]').addEventListener('change', function () {
    var f = this.files[0]; if (!f) return; this.value = '';
    if (!/\.glb$/i.test(f.name)) return toast('Nahrajte 3D model ve formátu GLB. Jiné formáty (OBJ, FBX, STL…) převeďte např. v Blenderu (Export → glTF 2.0, formát .glb).', true);
    var fd = new FormData(); fd.append('file', f); status('Nahrávám 3D model…');
    pstApi('admin/api/slide/' + S().id + '/model', fd).then(function (j) {
      if (j.error) { status(''); return toast(j.error, true); }
      var w = 44, h = w * PE.w / PE.h * 0.75; if (h > 80) { h = 80; w = h * PE.h / PE.w / 0.75; }
      els().push({ type: 'model', src: j.src, x: (100 - w) / 2, y: (100 - h) / 2, w: w, h: h, rotate: true, alt: f.name.replace(/\.glb$/i, '') });
      selIdx = els().length - 1; changed(); renderStage(); status('3D model vložen');
      toast('3D model vložen – v prezentaci s ním studenti otáčí myší nebo prsty. Vyzkoušejte v náhledu.');
    });
  });
  // nastavení 3D modelu: popisky (klik na model) a animace
  $('[data-model-setup]').addEventListener('click', function () {
    var e = els()[selIdx]; if (!e || e.type !== 'model') return;
    var hs = JSON.parse(JSON.stringify(e.hotspots || [])), anim = !!e.anim, animName = e.animName || '';
    var d = document.createElement('dialog'); d.className = 'pst-dlg m3-dlg';
    d.innerHTML = '<div class="m3-in"><div class="m3-head"><h3>3D model – popisky a animace</h3><button type="button" class="btn btn-ghost btn-sm btn-icon" data-x aria-label="Zavřít">✕</button></div>' +
      '<div class="m3-body"><div class="m3-stage"><model-viewer camera-controls touch-action="none" shadow-intensity="1" style="width:100%;height:100%"></model-viewer>' +
      '<p class="m3-tip">Model otáčejte tažením. <b>Kliknutím na místo na modelu přidáte popisek.</b></p></div>' +
      '<div class="m3-side"><div class="m3-sec"><b>Animace</b><div data-anim-box class="hint">Načítám model…</div></div>' +
      '<div class="m3-sec"><b>Popisky</b><p class="hint" style="margin:2px 0 8px">Krátký název se ukáže u čísla; delší vysvětlení si studenti otevřou kliknutím.</p><div data-hs-list></div></div></div></div>' +
      '<div class="m3-foot"><button type="button" class="btn btn-ghost" data-x>Zrušit</button><button type="button" class="btn btn-sun" data-ok>Uložit</button></div></div>';
    document.body.appendChild(d);
    if (window.SlideRender && !customElements.get('model-viewer')) { var sc = document.createElement('script'); sc.src = PST.base + '/assets/vendor/model-viewer/model-viewer.min.js'; document.head.appendChild(sc); }
    var mv = d.querySelector('model-viewer'), list = d.querySelector('[data-hs-list]'), abox = d.querySelector('[data-anim-box]');
    mv.setAttribute('src', PE.media + e.src);
    if (e.bg) d.querySelector('.m3-stage').style.background = e.bg;
    var drawHs = function () {
      mv.querySelectorAll('.sr-hs').forEach(function (x) { x.remove(); });
      hs.forEach(function (h, i) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'sr-hs'; b.setAttribute('slot', 'hotspot-' + (i + 1));
        b.setAttribute('data-position', h.pos); if (h.normal) b.setAttribute('data-normal', h.normal); b.setAttribute('data-visibility-attribute', 'visible');
        b.innerHTML = '<span class="sr-hs-dot">' + (i + 1) + '</span>' + (h.t ? '<span class="sr-hs-lbl"></span>' : '');
        if (h.t) b.querySelector('.sr-hs-lbl').textContent = h.t;
        mv.appendChild(b);
      });
      list.innerHTML = hs.length ? '' : '<p class="hint">Zatím žádné popisky – klikněte na model.</p>';
      hs.forEach(function (h, i) {
        var r = document.createElement('div'); r.className = 'm3-hs';
        r.innerHTML = '<span class="sr-hs-dot">' + (i + 1) + '</span><div class="m3-hs-f"><input class="input" maxlength="60" placeholder="Název (např. levá komora)"><textarea class="input" rows="2" maxlength="600" placeholder="Vysvětlení po kliknutí (nepovinné)"></textarea></div><button type="button" class="btn btn-ghost btn-sm btn-icon" aria-label="Smazat popisek" style="color:var(--danger)">✕</button>';
        var inp = r.querySelector('input'), ta = r.querySelector('textarea');
        inp.value = h.t || ''; ta.value = h.d || '';
        inp.addEventListener('input', function () { h.t = inp.value; var l = mv.querySelector('[slot="hotspot-' + (i + 1) + '"] .sr-hs-lbl'); if (l) l.textContent = h.t; else if (h.t) drawHsOnly(); });
        ta.addEventListener('input', function () { h.d = ta.value; });
        r.querySelector('button').addEventListener('click', function () { hs.splice(i, 1); drawHs(); });
        list.appendChild(r);
      });
    };
    var drawHsOnly = function () { var f = document.activeElement; drawHs(); };
    drawHs();
    // klik (ne tažení) na model = nový popisek
    var down = null;
    mv.addEventListener('pointerdown', function (ev) { down = [ev.clientX, ev.clientY]; });
    mv.addEventListener('pointerup', function (ev) {
      if (!down || Math.abs(ev.clientX - down[0]) + Math.abs(ev.clientY - down[1]) > 6 || ev.target.closest('.sr-hs')) { down = null; return; }
      down = null;
      var hit = mv.positionAndNormalFromPoint ? mv.positionAndNormalFromPoint(ev.clientX, ev.clientY) : null;
      if (!hit) return toast('Klikněte přímo na model.', true);
      hs.push({ pos: hit.position.toString(), normal: hit.normal.toString(), t: '', d: '' });
      drawHs();
      var ins = list.querySelectorAll('input'); if (ins.length) ins[ins.length - 1].focus();
    });
    mv.addEventListener('load', function () {
      var an = mv.availableAnimations || [];
      if (!an.length) { abox.innerHTML = '<span class="hint">Tento model nemá žádnou animaci.</span>'; anim = false; return; }
      abox.innerHTML = '<label class="check"><input type="checkbox" data-anim-on> Přehrávat animaci (studenti ji mohou zastavit)</label>' +
        (an.length > 1 ? '<select class="input" data-anim-sel style="margin-top:6px"></select>' : '');
      var cb = abox.querySelector('[data-anim-on]'), sel = abox.querySelector('[data-anim-sel]');
      cb.checked = anim;
      if (sel) { an.forEach(function (a) { var o = document.createElement('option'); o.value = a; o.textContent = a; sel.appendChild(o); }); sel.value = an.indexOf(animName) >= 0 ? animName : an[0]; sel.addEventListener('change', function () { animName = sel.value; mv.animationName = animName; if (anim) mv.play(); }); }
      var apply = function () { if (anim) { if (sel) mv.animationName = sel.value; mv.play(); } else mv.pause(); };
      cb.addEventListener('change', function () { anim = cb.checked; animName = sel ? sel.value : ''; apply(); });
      apply();
    });
    var close = function () { d.close(); d.remove(); };
    d.querySelectorAll('[data-x]').forEach(function (b) { b.addEventListener('click', close); });
    d.addEventListener('cancel', function () { d.remove(); });
    d.querySelector('[data-ok]').addEventListener('click', function () {
      var clean = hs.map(function (h) { var o = { pos: h.pos, normal: h.normal, t: (h.t || '').trim() }; if ((h.d || '').trim()) o.d = h.d.trim(); return o; });
      if (clean.length) e.hotspots = clean; else delete e.hotspots;
      if (anim) { e.anim = true; if (animName) e.animName = animName; else delete e.animName; } else { delete e.anim; delete e.animName; }
      changed(); renderStage(); close();
      toast('Uloženo' + (clean.length ? ' – ' + clean.length + ' popisků' : '') + (anim ? ', animace se přehrává' : '') + '. Vyzkoušejte v náhledu.');
    });
    d.showModal();
  });
  $('[data-ratio]').addEventListener('click', function () {
    var e = els()[selIdx]; if (!e) return;
    if (e.ratioFree) delete e.ratioFree; else e.ratioFree = true;
    changed(); toolbarState();
    toast(e.ratioFree ? 'Poměr stran odemčen – obrázek jde roztáhnout libovolně.' : 'Poměr stran zamčen.');
  });
  $('[data-model-rotate]').addEventListener('click', function () { var e = els()[selIdx]; if (!e || e.type !== 'model') return; e.rotate = !e.rotate; changed(); renderStage(); });
  $('[data-model-bg]').addEventListener('input', function () { var e = els()[selIdx]; if (!e || e.type !== 'model') return; e.bg = this.value.toUpperCase(); changed(); renderStage(); });
  $('[data-model-bg-none]').addEventListener('click', function () { var e = els()[selIdx]; if (!e || e.type !== 'model') return; delete e.bg; changed(); renderStage(); });
  function addVideo(src) {
    var w = 56, h = w * 9 / 16 * PE.w / PE.h; // poměr 16:9 v procentech slajdu if (h > 80) { h = 80; w = h * 16 / 9 * PE.h / PE.w; }
    els().push({ type: 'video', src: src, x: (100 - w) / 2, y: (100 - h) / 2, w: w, h: h });
    selIdx = els().length - 1; changed(); renderStage();
    toast('Video vloženo – studenti ho přehrají kliknutím.');
  }
  $('[data-add-video]').addEventListener('click', function () {
    var d = document.createElement('dialog'); d.className = 'pst-dlg vid-dlg';
    d.innerHTML = '<div class="pst-dlg-in"><h3 style="margin:0">Vložit video na slajd</h3>' +
      '<button type="button" class="vid-opt" data-v-file><span class="vid-opt-ic">⬆</span><span><b>Nahrát video z počítače</b><small>soubor MP4 nebo WebM – velká videa se nahrají po částech</small></span></button>' +
      '<div class="vid-or">nebo</div>' +
      '<label class="vid-opt vid-opt-url"><span class="vid-opt-ic">🔗</span><span style="flex:1"><b>Vložit odkaz</b><small>YouTube, Vimeo nebo přímý odkaz na MP4</small><input type="url" placeholder="https://www.youtube.com/watch?v=…" data-v-url></span></label>' +
      '<div class="btnrow" style="justify-content:flex-end"><button type="button" class="btn btn-ghost btn-sm" data-v-cancel>Zrušit</button><button type="button" class="btn btn-sun btn-sm" data-v-ok>Vložit odkaz</button></div></div>';
    document.body.appendChild(d);
    var close = function () { d.close(); d.remove(); };
    d.addEventListener('cancel', function () { d.remove(); });
    d.querySelector('[data-v-cancel]').addEventListener('click', close);
    d.querySelector('[data-v-file]').addEventListener('click', function () { close(); $('[data-add-video-file]').click(); });
    var inp = d.querySelector('[data-v-url]');
    var ok = function () {
      var u = inp.value.trim();
      if (!u) { inp.focus(); return toast('Vložte odkaz na video, nebo zvolte „Nahrát video z počítače“.', true); }
      if (!/^https?:\/\//i.test(u)) return toast('Zadejte celou adresu videa (https://…).', true);
      close(); addVideo(u);
    };
    d.querySelector('[data-v-ok]').addEventListener('click', ok);
    inp.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); ok(); } });
    d.showModal(); inp.focus();
  });
  $('[data-add-video-file]').addEventListener('change', function () {
    var f = this.files[0]; if (!f) return; this.value = '';
    var fd = new FormData(); fd.append('file', f);
    status('Nahrávám video…'); toast('Nahrávám video „' + f.name + '“ (' + Math.round(f.size / 1048576) + ' MB)… nezavírejte stránku.');
    pstApi('admin/api/slide/' + S().id + '/video', fd).then(function (j) {
      if (j.error) { toast(j.error, true); status(''); return; }
      status('Video nahráno'); addVideo(j.src);
    });
  });

  $('[data-fmt-color]').addEventListener('input', function () { var e = els()[selIdx]; if (!e) return; var c = this.value.toUpperCase(); eachRun(e, function (r) { r.color = c; }); changed(); renderStage(); });
  $('[data-tbg-color]').addEventListener('input', function () { var e = els()[selIdx]; if (!e || e.type !== 'text') return; e.tbg = Object.assign({ x: 0.3, y: 0.1, r: 0.3 }, e.tbg || {}, { c: this.value.toUpperCase() }); changed(); renderStage(); syncTbg(e); });
  $('[data-tbg-none]').addEventListener('click', function () { var e = els()[selIdx]; if (!e) return; delete e.tbg; changed(); renderStage(); syncTbg(e); });
  // záře kolem písmen (panel: barva, velikost, hustota, krytí, posun, předvolby)
  var GLOW_DEF = { c: '#FFE066', s: 4, d: 2, o: 100, x: 0, y: 0 }, gpop = $('[data-glow-pop]'), gbtn = $('[data-glow-btn]');
  function glowSet(patch) { var e = els()[selIdx]; if (!e || e.type !== 'text') return; e.glow = Object.assign({}, GLOW_DEF, e.glow || {}, patch); changed(); renderStage(); }
  gbtn.addEventListener('click', function () {
    var e = els()[selIdx]; if (!e || e.type !== 'text') return;
    var open = gpop.hidden; gpop.hidden = !open; gbtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open && !(e.glow && e.glow.c)) glowSet({});
    syncGlow(els()[selIdx]);
  });
  $('[data-glow-close]').addEventListener('click', function () { gpop.hidden = true; gbtn.setAttribute('aria-expanded', 'false'); });
  document.addEventListener('pointerdown', function (ev) { if (!gpop.hidden && !ev.target.closest('.tb-glow-wrap')) { gpop.hidden = true; gbtn.setAttribute('aria-expanded', 'false'); } });
  $('[data-glow-color]').addEventListener('input', function () { glowSet({ c: this.value.toUpperCase() }); });
  gpop.querySelectorAll('[data-glow-k]').forEach(function (r) { r.addEventListener('input', function () { var p = {}; p[r.dataset.glowK] = +r.value; glowSet(p); }); });
  $('[data-glow-presets]').addEventListener('click', function (ev) { var b = ev.target.closest('[data-p]'); if (b) glowSet(JSON.parse(b.dataset.p)); });
  $('[data-glow-none]').addEventListener('click', function () { var e = els()[selIdx]; if (!e) return; delete e.glow; changed(); renderStage(); gpop.hidden = true; });
  function syncGlow(e) {
    var on = !!(e && e.glow && e.glow.c), sw = $('[data-glow-sw]'), g = Object.assign({}, GLOW_DEF, on ? e.glow : {});
    sw.classList.toggle('on', on);
    sw.style.textShadow = on ? (g.x || g.y ? (g.x / 3) + 'px ' + (g.y / 3) + 'px 3px ' + g.c : '0 0 3px ' + g.c + ', 0 0 6px ' + g.c + ', 0 0 10px ' + g.c) : '';
    if (!e || e.type !== 'text') gpop.hidden = true;
    $('[data-glow-color]').value = String(g.c).slice(0, 7);
    gpop.querySelectorAll('[data-glow-k]').forEach(function (r) { r.value = g[r.dataset.glowK]; });
    gpop.querySelectorAll('[data-glow-out]').forEach(function (o) { var k = o.dataset.glowOut; o.textContent = k === 'o' ? g.o + ' %' : String(g[k]); });
    $('[data-glow-none]').hidden = !on;
  }
  function syncTbg(e) {
    syncGlow(e);
    var on = !!(e && e.tbg && e.tbg.c);
    $('[data-tbg-sw]').style.background = on ? e.tbg.c : 'transparent';
    $('[data-tbg-sw]').classList.toggle('on', on);
    $('[data-tbg-none]').hidden = !on;
    if (on) $('[data-tbg-color]').value = e.tbg.c.slice(0, 7);
  }
  $('[data-fmt-fill]').addEventListener('input', function () { var e = els()[selIdx]; if (!e) return; e.fill = this.value.toUpperCase(); delete e.gradient; changed(); renderStage(); });

  // klávesnice
  document.addEventListener('keydown', function (ev) {
    if (editing !== null || /INPUT|TEXTAREA|SELECT/.test(ev.target.tagName) || ev.target.isContentEditable) return;
    if (msel.length > 1) {
      if (ev.key === 'Delete' || ev.key === 'Backspace') { ev.preventDefault(); delSel(); return; }
      if (/^Arrow/.test(ev.key)) {
        var stp = ev.shiftKey ? 2 : 0.5;
        msel.forEach(function (q) { if (ev.key === 'ArrowLeft') q.x -= stp; if (ev.key === 'ArrowRight') q.x += stp; if (ev.key === 'ArrowUp') q.y -= stp; if (ev.key === 'ArrowDown') q.y += stp; });
        ev.preventDefault(); nudging = true; changed(); nudging = false; renderStage(); return;
      }
      if ((ev.ctrlKey || ev.metaKey) && (ev.key === 'd' || ev.key === 'D')) { ev.preventDefault(); dupSel(); return; }
      if (ev.key === 'Escape') { select(null); return; }
    }
    if ((ev.ctrlKey || ev.metaKey) && (ev.key === 'a' || ev.key === 'A')) { ev.preventDefault(); setSel(els().filter(selectable)); return; }
    if ((ev.key === 'Delete' || ev.key === 'Backspace') && selIdx !== null) { ev.preventDefault(); if (els()[selIdx] && els()[selIdx].locked) { toast('Prvek je zamčený – nejdřív ho odemkněte v panelu Vrstvy.', true); return; } els().splice(selIdx, 1); selIdx = null; changed(); renderStage(); }
    else if (ev.key === 'ArrowRight' && selIdx === null) go(cur + 1);
    else if (ev.key === 'ArrowLeft' && selIdx === null) go(cur - 1);
    else if (selIdx !== null && /^Arrow/.test(ev.key)) {
      var e = els()[selIdx], st = ev.shiftKey ? 2 : 0.5;
      if (e.locked) return;
      if (ev.key === 'ArrowLeft') e.x -= st; if (ev.key === 'ArrowRight') e.x += st; if (ev.key === 'ArrowUp') e.y -= st; if (ev.key === 'ArrowDown') e.y += st;
      ev.preventDefault(); nudging = true; changed(); nudging = false; renderStage();
    } else if (ev.key === 'Escape') select(null);
    else if ((ev.ctrlKey || ev.metaKey) && !ev.altKey && (ev.key === 'z' || ev.key === 'Z')) { ev.preventDefault(); undo(ev.shiftKey); }
    else if ((ev.ctrlKey || ev.metaKey) && (ev.key === 'y' || ev.key === 'Y')) { ev.preventDefault(); undo(true); }
    else if ((ev.ctrlKey || ev.metaKey) && (ev.key === 'c' || ev.key === 'C') && selIdx === null && msel.length < 2 && !String(window.getSelection())) { ev.preventDefault(); flush().then(function () { copySlides([S()], ev.shiftKey); }); }
    else if ((ev.ctrlKey || ev.metaKey) && (ev.key === 'v' || ev.key === 'V') && selIdx === null && msel.length < 2 && getClip()) { ev.preventDefault(); pasteAt(cur); }
    else if ((ev.ctrlKey || ev.metaKey) && ev.key === 'd' && selIdx !== null) { ev.preventDefault(); var c = clone(els()[selIdx]); c.x += 2; c.y += 2; els().push(c); selIdx = els().length - 1; changed(); renderStage(); }
  });

  // ───────── ukládání ─────────
  // ── historie úprav (Zpět / Znovu) – pro každý slajd zvlášť
  var HIST = {}, nudging = false;
  function hist() { var s = S(); if (!s) return null; var h = HIST[s.id]; if (!h) h = HIST[s.id] = { u: [], r: [], last: JSON.stringify(s.data), t: 0 }; return h; }
  function record() {
    var h = hist(); if (!h) return;
    var now = JSON.stringify(S().data);
    if (now === h.last) return;
    var t = Date.now();
    var ae = document.activeElement, series = (ae && ae.type === 'color') || nudging; // tažení barvy nebo posun šipkami = jeden krok
    if (!series || t - h.t > 800 || !h.u.length) { h.u.push(h.last); if (h.u.length > 100) h.u.shift(); }
    h.t = t; h.last = now; h.r = [];
    undoState();
  }
  function undoState() {
    var h = hist(), u = $('[data-undo]'), r = $('[data-redo]');
    if (u) u.disabled = !h || !h.u.length;
    if (r) r.disabled = !h || !h.r.length;
  }
  function undo(redo) {
    if (editing !== null) endEdit();
    var h = hist(); if (!h) return;
    var from = redo ? h.r : h.u, to = redo ? h.u : h.r;
    if (!from.length) return toast(redo ? 'Není co opakovat.' : 'Není co vrátit.');
    to.push(JSON.stringify(S().data));
    var prev = from.pop();
    S().data = JSON.parse(prev); h.last = prev; h.t = 0;
    selIdx = null; msel = []; dirty = true; status('Neuloženo…'); clearTimeout(saveTimer); saveTimer = setTimeout(flush, 900);
    renderStage(); undoState();
  }

  function changed() { record(); dirty = true; status('Neuloženo…'); clearTimeout(saveTimer); saveTimer = setTimeout(flush, 900); }
  function flush() {
    clearTimeout(saveTimer);
    if (!dirty) return Promise.resolve();
    dirty = false;
    var s = S();
    status('Ukládám…');
    return pstApi('admin/api/slide/' + s.id + '/save', { data: s.data, comment: s.comment, hidden: s.hidden, useFallback: s.useFallback }).then(function (j) {
      if (j.error) { status('Chyba ukládání'); toast(j.error, true); dirty = true; return; }
      var i = slides.indexOf(s); if (i >= 0) { s.text = j.slide.text; s.audioStale = j.slide.audioStale; }
      status('Uloženo');
      renderListThumb(i);
    });
  }
  function renderListThumb(i) {
    var item = list.querySelector('.pe-item[data-i="' + i + '"] .pe-thumb div');
    if (item) SlideRender.render(item, slides[i].data, { w: PE.w, h: PE.h, media: PE.media, fallback: slides[i].useFallback ? slides[i].fallback : null, lazy: true });
  }
  window.addEventListener('beforeunload', function (e) { if (dirty) { flush(); e.preventDefault(); e.returnValue = ''; } });

  // ───────── boční panel ─────────
  var cm = $('[data-comment]');
  cm.addEventListener('input', function () { S().comment = cm.value; changed(); });
  $('[data-hidden]').addEventListener('change', function () { S().hidden = this.checked; changed(); renderList(); });
  $('[data-cover]').addEventListener('click', function () {
    var id = S().id === PE.cover ? 0 : S().id;
    pstApi('admin/api/pres/' + PE.id + '/cover', { slide_id: id }).then(function (j) {
      if (j.error) return toast(j.error, true);
      PE.cover = id; renderList(); side();
      toast(id ? 'Tento slajd je teď náhledem prezentace (v seznamu prezentací a v lekcích).' : 'Náhledem je zase první slajd.');
    });
  });
  $('[data-use-fallback]').addEventListener('change', function () {
    if (this.checked && !S().fallback) { toast('Nejdřív nahrajte obrázek slajdu.', true); this.checked = false; return; }
    S().useFallback = this.checked; changed(); renderStage();
  });
  $('[data-fallback-file]').addEventListener('change', function () {
    var f = this.files[0]; if (!f) return; var fd = new FormData(); fd.append('file', f);
    pstApi('admin/api/slide/' + S().id + '/fallback', fd).then(function (j) { if (j.error) return toast(j.error, true); Object.assign(S(), j.slide); side(); renderStage(); renderListThumb(cur); });
    this.value = '';
  });

  function side() {
    var fb = document.querySelector('[data-fix-box]'); if (fb) fb.hidden = true;
    var s = S();
    cm.value = s.comment || '';
    $('[data-hidden]').checked = !!s.hidden;
    var cb = $('[data-cover]'); cb.classList.toggle('btn-sun', s.id === PE.cover); cb.classList.toggle('btn-ghost', s.id !== PE.cover);
    cb.querySelector('span').textContent = s.id === PE.cover ? 'Náhled prezentace (zrušit)' : 'Použít jako náhled prezentace';
    $('[data-use-fallback]').checked = !!s.useFallback;
    $('[data-plain]').textContent = s.text || '(bez textu)';
    var ab = $('[data-audio-box]');
    if (s.audio) {
      ab.innerHTML = '<audio controls preload="none" style="width:100%" src="' + s.audio + '?v=' + Date.now() + '"></audio>' + (s.audioStale ? '<p class="alert alert-warn" style="margin-top:6px">Komentář se od namluvení změnil – zvažte nové namluvení.</p>' : '') + '<button type="button" class="btn btn-ghost btn-sm" data-audio-del style="margin-top:6px;color:var(--danger)">Smazat zvuk</button>';
      ab.querySelector('[data-audio-del]').addEventListener('click', function () { if (confirm('Smazat namluvený výklad?')) pstApi('admin/api/slide/' + s.id + '/audio-delete', {}).then(function (j) { Object.assign(s, j.slide); side(); renderList(); }); });
    } else ab.innerHTML = '<p class="hint">Bez zvuku. Napište komentář a klikněte na Namluvit, nebo nahrajte vlastní nahrávku.</p>';
  }

  // zadání pro AI – pamatuje se pro prezentaci
  var instr = $('[data-ai-instr]'), instrKey = 'pst-ai-instr-' + location.pathname;
  function instrState() { var st = $('[data-ai-instr-state]'); if (st) st.textContent = instr.value.trim() ? '· nastaveno' : '· nepovinné'; }
  try { instr.value = localStorage.getItem(instrKey) || ''; } catch (e) {}
  if (instr.value.trim()) $('[data-ai-instr-box]').open = true;
  instrState();
  instr.addEventListener('input', function () { try { localStorage.setItem(instrKey, instr.value); } catch (e) {} instrState(); });
  document.querySelectorAll('[data-ai-chip]').forEach(function (c) {
    c.addEventListener('click', function () {
      var t = c.textContent.trim(), v = instr.value.trim();
      if (v.toLowerCase().indexOf(t.toLowerCase()) < 0) instr.value = v ? v.replace(/[.,;\s]*$/, '') + ', ' + t : t.charAt(0).toUpperCase() + t.slice(1);
      instr.dispatchEvent(new Event('input')); instr.focus();
    });
  });

  // oprava pravopisu s náhledem změn
  function esc(s) { return s.replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function wordDiff(a, b) {
    var A = a.split(/(\s+)/), B = b.split(/(\s+)/), n = A.length, m = B.length;
    if (n * m > 4e6) return '<ins>' + esc(b) + '</ins>';
    var L = []; for (var i = 0; i <= n; i++) { L.push(new Uint16Array(m + 1)); }
    for (i = n - 1; i >= 0; i--) for (var k = m - 1; k >= 0; k--) L[i][k] = A[i] === B[k] ? L[i + 1][k + 1] + 1 : Math.max(L[i + 1][k], L[i][k + 1]);
    var out = '', x = 0, y = 0;
    while (x < n && y < m) {
      if (A[x] === B[y]) { out += esc(A[x]); x++; y++; }
      else if (L[x + 1][y] >= L[x][y + 1]) { out += /^\s+$/.test(A[x]) ? '' : '<del>' + esc(A[x]) + '</del>'; x++; }
      else { out += /^\s+$/.test(B[y]) ? esc(B[y]) : '<ins>' + esc(B[y]) + '</ins>'; y++; }
    }
    for (; x < n; x++) if (!/^\s+$/.test(A[x])) out += '<del>' + esc(A[x]) + '</del>';
    for (; y < m; y++) out += /^\s+$/.test(B[y]) ? esc(B[y]) : '<ins>' + esc(B[y]) + '</ins>';
    return out;
  }
  var fixBox = $('[data-fix-box]'), fixed = null, fixFor = null;
  function fixClose() { fixBox.hidden = true; fixed = null; }
  $('[data-ai-fix]').addEventListener('click', function () {
    var b = this, src = cm.value;
    if (!src.trim()) return toast('Komentář je prázdný – není co opravovat.', true);
    b.disabled = true; var old = b.innerHTML; b.textContent = 'Kontroluji…';
    pstApi('admin/api/slide/' + S().id + '/ai-fix', { text: src }).then(function (j) {
      b.disabled = false; b.innerHTML = old;
      if (j.error) return toast(j.error, true);
      if (cm.value !== src) return toast('Komentář se mezitím změnil – zkuste to znovu.', true);
      if (j.text.trim() === src.trim()) { fixClose(); return toast('Žádné chyby jsem nenašel.'); }
      fixed = j.text; fixFor = S().id;
      $('[data-fix-msg]').textContent = 'Návrh oprav – škrtnuté se odstraní, zvýrazněné doplní:';
      $('[data-fix-diff]').innerHTML = wordDiff(src, j.text);
      fixBox.hidden = false;
    });
  });
  $('[data-fix-ok]').addEventListener('click', function () {
    if (fixed !== null && fixFor === S().id) { S().comment = fixed; cm.value = fixed; changed(); toast('Opraveno.'); }
    fixClose();
  });
  $('[data-fix-no]').addEventListener('click', fixClose);

  $('[data-ai-comment]').addEventListener('click', function () {
    var b = this; b.disabled = true; var old = b.innerHTML; b.textContent = 'Přemýšlím…';
    flush().then(function () { return pstApi('admin/api/slide/' + S().id + '/ai-comment', { notes: S().comment || '', instructions: instr.value }); }).then(function (j) {
      b.disabled = false; b.innerHTML = old;
      if (j.error) return toast(j.error, true);
      if (S().comment && !confirm('Nahradit současný komentář návrhem AI?\n\n' + j.comment)) return;
      S().comment = j.comment; cm.value = j.comment; changed();
    });
  });

  function needVoice() {
    var sel = document.querySelector('.pe-voice [data-voice-select]');
    if (sel && !sel.value) { toast('Nejdřív vyberte hlas pod tlačítkem Namluvit.', true); sel.focus(); return false; }
    return true;
  }
  function tts(s, skipFresh) {
    return pstApi('admin/api/slide/' + s.id + '/tts', { comment: s.comment, skipFresh: !!skipFresh }).then(function (j) { if (!j.error) Object.assign(s, j.slide); return j; });
  }
  $('[data-tts]').addEventListener('click', function () {
    var b = this; if (!S().comment) return toast('Nejdřív napište komentář.', true);
    if (!needVoice()) return;
    b.disabled = true; var old = b.innerHTML; b.textContent = 'Namlouvám…';
    flush().then(function () { return tts(S()); }).then(function (j) { b.disabled = false; b.innerHTML = old; if (j.error) return toast(j.error, true); side(); renderList(); toast('Výklad namluven.'); });
  });
  $('[data-bulk-tts]').addEventListener('click', function () {
    if (!needVoice()) return;
    var todo = slides.filter(function (s) { return s.comment && (!s.audio || s.audioStale); }), force = false;
    if (!todo.length) {
      todo = slides.filter(function (s) { return s.comment; });
      if (!todo.length) return toast('Žádný slajd zatím nemá komentář.', true);
      if (!confirm('Všechny slajdy s komentářem už výklad mají. Přenamluvit všech ' + todo.length + ' aktuálním hlasem a nastavením?')) return;
      force = true;
    } else if (!confirm('Namluvit ' + todo.length + ' slajdů pomocí ElevenLabs? Může to chvíli trvat.')) return;
    var b = this, n = 0; b.disabled = true;
    flush().then(function next() {
      if (n >= todo.length) { b.disabled = false; b.textContent = 'Namluvit vše'; toast('Hotovo – namluveno ' + n + ' slajdů.'); renderList(); side(); return; }
      b.textContent = 'Namlouvám ' + (n + 1) + '/' + todo.length + '…';
      return tts(todo[n++], !force).then(function (j) { if (j.error) { toast(j.error, true); b.disabled = false; b.textContent = 'Namluvit vše'; return; } return next(); });
    });
  });
  $('[data-audio-file]').addEventListener('change', function () {
    var f = this.files[0]; if (!f) return; var fd = new FormData(); fd.append('file', f);
    status('Nahrávám zvuk…');
    pstApi('admin/api/slide/' + S().id + '/audio', fd).then(function (j) { status('Uloženo'); if (j.error) return toast(j.error, true); Object.assign(S(), j.slide); side(); renderList(); });
    this.value = '';
  });
  // nahrávání mikrofonem
  var rec = null, chunks = [];
  $('[data-record]').addEventListener('click', function () {
    var b = this, lbl = b.querySelector('span');
    if (rec && rec.state === 'recording') { rec.stop(); return; }
    if (!navigator.mediaDevices || !window.MediaRecorder) return toast('Prohlížeč nahrávání nepodporuje.', true);
    navigator.mediaDevices.getUserMedia({ audio: true }).then(function (stream) {
      chunks = []; rec = new MediaRecorder(stream);
      rec.ondataavailable = function (e) { chunks.push(e.data); };
      rec.onstop = function () {
        stream.getTracks().forEach(function (t) { t.stop(); });
        lbl.textContent = 'Nahrát mikrofonem'; b.classList.remove('btn-danger');
        var blob = new Blob(chunks, { type: rec.mimeType || 'audio/webm' });
        var fd = new FormData(); fd.append('file', blob, 'nahravka.webm');
        pstApi('admin/api/slide/' + S().id + '/audio', fd).then(function (j) { if (j.error) return toast(j.error, true); Object.assign(S(), j.slide); side(); renderList(); toast('Nahrávka uložena.'); });
      };
      rec.start(); lbl.textContent = '■ Zastavit nahrávání'; b.classList.add('btn-danger');
    }).catch(function () { toast('Přístup k mikrofonu nebyl povolen.', true); });
  });

  // název
  var tIn = $('[data-title]'), tT = null;
  tIn.addEventListener('input', function () { clearTimeout(tT); tT = setTimeout(function () { pstApi('admin/api/pres/' + PE.id + '/meta', { title: tIn.value }).then(function () { status('Uloženo'); }); }, 700); });

  // přechod mezi slajdy
  var trSel = $('[data-trans]');
  if (trSel) trSel.addEventListener('change', function () {
    pstApi('admin/api/pres/' + PE.id + '/meta', { title: tIn.value, transition: trSel.value }).then(function (j) {
      if (j.error) return toast(j.error, true);
      status('Uloženo');
      toast(trSel.value ? 'Přechod nastaven – vyzkoušejte ho v náhledu (👁).' : 'Přechody vypnuty.');
    });
  });

  // modály
  function modal(name, show) { var m = document.querySelector('[data-modal="' + name + '"]'); m.hidden = !show; return m; }
  document.querySelectorAll('[data-open]').forEach(function (b) { b.addEventListener('click', function () { var m = modal(b.dataset.open, true); if (b.dataset.open === 'share') shareList(); if (b.dataset.open === 'import') m.querySelector('[data-after-label]').textContent = 'za slajd ' + (cur + 1); if (b.dataset.open === 'look') m.querySelector('[data-look-cur]').textContent = 'slajd ' + (cur + 1); }); });
  document.querySelectorAll('.modal').forEach(function (m) { m.addEventListener('click', function (e) { if (e.target === m || e.target.closest('[data-close]')) m.hidden = true; }); });

  // vložení slajdů z dalšího PPTX za aktuální slajd
  $('[data-import-file]').addEventListener('change', function () {
    var f = this.files[0]; if (!f) return;
    var box = $('[data-import-progress]'), st = $('[data-import-status]'), bar = box.querySelector('.progress span');
    box.hidden = false;
    var fd0 = new FormData(); fd0.append('file', f); fd0.append('after_sort', S().sort); fd0.append('_csrf', PST.csrf);
    this.value = '';
    window.pstStage(fd0, function (p, msg) { bar.style.width = Math.round(p * 70) + '%'; st.textContent = msg; }).then(function (fd) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', PST.base + '/admin/api/pres/' + PE.id + '/import');
    xhr.setRequestHeader('X-CSRF', PST.csrf); xhr.setRequestHeader('Accept', 'application/json');
    xhr.upload.onprogress = function (e) { if (e.lengthComputable) { bar.style.width = Math.round(e.loaded / e.total * 70) + '%'; st.textContent = 'Nahrávám… ' + Math.round(e.loaded / e.total * 100) + ' %'; } };
    xhr.upload.onload = function () { bar.style.width = '80%'; st.textContent = 'Převádím slajdy…'; };
    xhr.onload = function () {
      var j = {}; try { j = JSON.parse(xhr.responseText); } catch (e) { j = { error: 'Server vrátil chybu.' }; }
      if (j.error) { st.textContent = j.error; return; }
      bar.style.width = '100%'; st.textContent = 'Vloženo ' + j.slides + ' slajdů.' + (j.warnings && j.warnings.length ? ' Upozornění: ' + j.warnings.join(' ') : '');
      pstApi('admin/api/pres/' + PE.id + '/slides').then(function (r) { slides = r.slides; go(cur + 1); });
    };
    xhr.send(fd);
    }, function (e) { st.textContent = 'Nahrání se nepovedlo: ' + e.message; });
  });

  // věrný vzhled: obrázky stránek (Canva → JPG/PNG ZIP) se přiřadí slajdům, videa z PPTX hrají přes ně
  $('[data-look-file]').addEventListener('change', function () {
    var files = Array.prototype.slice.call(this.files); this.value = '';
    if (!files.length) return;
    var box = $('[data-look-progress]'), st = $('[data-look-status]'), bar = box.querySelector('.progress span');
    box.hidden = false; bar.style.width = '0%';
    var start = $('[data-look-from-cur]').checked ? cur : 0;
    var zip = files.filter(function (f) { return /\.zip$/i.test(f.name); })[0];
    var coll = new Intl.Collator('cs', { numeric: true });
    var list = zip ? [zip] : files.sort(function (a, b) { return coll.compare(a.name, b.name); });
    var done = 0, warns = [], i = 0, fx = 0, fxs = 0;
    var mode = (document.querySelector('[name="look-mode"]:checked') || {}).value || 'fx';
    var finish = function () {
      bar.style.width = '100%';
      st.textContent = (mode === 'fx' ? 'Hotovo – zkontrolováno ' + done + ' slajdů, pozadí textu doplněno u ' + fx + ' textů na ' + fxs + ' slajdech.' : 'Hotovo – obrázek dostalo ' + done + ' slajdů.') + (warns.length ? ' ' + warns.join(' ') : '');
      pstApi('admin/api/pres/' + PE.id + '/slides').then(function (r) { slides = r.slides; renderList(); go(cur); });
    };
    var next = function () {
      if (i >= list.length) return finish();
      var f = list[i], fd = new FormData();
      fd.append('file', f); fd.append('start', start + (zip ? 0 : i)); fd.append('mode', mode); fd.append('_csrf', PST.csrf);
      st.textContent = zip ? 'Nahrávám ZIP…' : 'Nahrávám obrázek ' + (i + 1) + ' z ' + list.length + '…';
      pstApi('admin/api/pres/' + PE.id + '/fallbacks', fd).then(function (j) {
        if (j.error) { st.textContent = 'Chyba: ' + j.error; return; }
        done += j.done; fx += j.fx || 0; fxs += j.fxSlides || 0; if (j.warnings) warns = warns.concat(j.warnings);
        i++; bar.style.width = Math.round(i / list.length * 100) + '%';
        if (zip || !j.done) return finish();
        next();
      });
    };
    if (zip) st.textContent = 'Nahrávám ZIP… (zpracování může chvíli trvat)';
    next();
  });
  document.querySelectorAll('[data-look-all]').forEach(function (b) {
    b.addEventListener('click', function () {
      var on = b.dataset.lookAll === '1';
      pstApi('admin/api/pres/' + PE.id + '/fallback-all', { on: on ? 1 : 0 }).then(function (j) {
        if (j.error) return toast(j.error, true);
        toast(on ? 'Slajdy s nahraným obrázkem se zobrazí jako obrázek.' : 'Slajdy se zobrazí z převodu PPTX (obrázky zůstaly uložené).');
        pstApi('admin/api/pres/' + PE.id + '/slides').then(function (r) { slides = r.slides; renderList(); go(cur); });
      });
    });
  });

  // sdílení
  // QR kód sdíleného odkazu (knihovna qrcode-generator)
  function qrSvg(text, cell) { try { var q = qrcode(0, 'M'); q.addData(text); q.make(); return q.createSvgTag({ cellSize: cell || 6, margin: 2, scalable: true }); } catch (e) { return ''; } }
  function qrName(ext) { return 'qr-' + String(PE.title || 'prezentace').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.' + ext; }
  function dlHref(href, name) { var a = document.createElement('a'); a.href = href; a.download = name; document.body.appendChild(a); a.click(); a.remove(); }
  function qrBind(d, url) {
    if (!window.qrcode) { var qb = d.querySelector('.pe-share-qr'); if (qb) qb.hidden = true; return; }
    d.querySelector('[data-qr]').innerHTML = qrSvg(url);
    d.querySelector('[data-qr-svg]').addEventListener('click', function () { dlHref(URL.createObjectURL(new Blob([qrSvg(url).replace('<svg ', '<svg xmlns="http://www.w3.org/2000/svg" ')], { type: 'image/svg+xml' })), qrName('svg')); });
    d.querySelector('[data-qr-png]').addEventListener('click', function () {
      var img = new Image(); img.onload = function () { var c = document.createElement('canvas'); c.width = c.height = 1024; var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, 1024, 1024); x.drawImage(img, 0, 0, 1024, 1024); dlHref(c.toDataURL('image/png'), qrName('png')); };
      img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(qrSvg(url).replace('<svg ', '<svg xmlns="http://www.w3.org/2000/svg" width="1024" height="1024" '));
    });
    d.querySelector('[data-qr-big]').addEventListener('click', function () {
      var f = document.createElement('div'); f.className = 'mp-qr-full';
      f.innerHTML = '<div class="mp-qr-full-in">' + qrSvg(url, 12) + '<p></p><p class="hint">Kliknutím nebo klávesou Esc zavřete.</p></div>';
      f.querySelector('p').textContent = url.replace(/^https?:\/\//, '');
      var close = function () { f.remove(); document.removeEventListener('keydown', esc, true); };
      var esc = function (e) { if (e.key === 'Escape') { e.stopPropagation(); close(); } };
      f.addEventListener('click', close); document.addEventListener('keydown', esc, true); document.body.appendChild(f);
    });
  }
  function shareList() {
    var box = $('[data-share-list]');
    if (!PE.shares.length) { box.innerHTML = '<p class="hint">Zatím žádný sdílený odkaz.</p>'; return; }
    box.innerHTML = '';
    PE.shares.forEach(function (sh) {
      var d = document.createElement('div'); d.className = 'panel'; d.style.marginBottom = '10px';
      var code = '<iframe src="' + sh.embed + '?theme=auto" style="width:100%;aspect-ratio:16/9;border:0;border-radius:12px" allowfullscreen loading="lazy"></iframe>';
      d.innerHTML = '<div class="field"><label>Odkaz</label><div class="multi-row"><input readonly class="input" value="' + sh.url + '"><button class="btn btn-soft btn-sm" data-copy>Kopírovat</button></div></div>' +
        '<div class="field"><label>Kód pro vložení (embed)</label><div class="multi-row"><input readonly class="input" value=\'' + code.replace(/'/g, '&#39;') + '\'><button class="btn btn-soft btn-sm" data-copy>Kopírovat</button></div></div>' +
        '<div class="pe-share-qr"><div class="mp-qr" data-qr></div><div class="btnrow" style="gap:6px;flex-wrap:wrap"><a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="' + sh.url + '">Otevřít</a><button class="btn btn-ghost btn-sm" type="button" data-qr-png>QR jako PNG</button><button class="btn btn-ghost btn-sm" type="button" data-qr-svg>QR jako SVG</button><button class="btn btn-ghost btn-sm" type="button" data-qr-big>Promítnout QR</button></div></div>' +
        '<p class="hint">' + (sh.audio ? 'Včetně výkladu' : 'Bez výkladu') + (sh.expires ? ' · platí do ' + sh.expires.slice(0, 10) : ' · bez omezení platnosti') + (sh.domains ? ' · embed jen na: ' + sh.domains : '') + '</p>' +
        '<div class="btnrow" style="align-items:center"><label class="switch"><input type="checkbox" data-act ' + (sh.active !== false ? 'checked' : '') + '><span class="switch-ui" aria-hidden="true"></span><span class="switch-lbl">' + (sh.active !== false ? 'sdílení zapnuto' : 'sdílení vypnuto') + '</span></label><button class="btn btn-ghost btn-sm" data-del style="color:var(--danger)">Zrušit odkaz natrvalo</button></div>';
      if (sh.active === false) d.classList.add('share-off');
      d.querySelector('[data-act]').addEventListener('change', function () {
        var on = this.checked, cb = this;
        pstApi('admin/api/share/' + sh.id + '/toggle', { active: on ? 1 : 0 }).then(function (j) {
          if (j.error) { cb.checked = !on; return toast(j.error, true); }
          sh.active = on; shareList(); shareBtn();
          toast(on ? 'Sdílení zapnuto – odkaz zase funguje.' : 'Sdílení vypnuto – odkaz teď nefunguje (zapnout jde kdykoli).');
        });
      });
      qrBind(d, sh.url);
      d.querySelectorAll('[data-copy]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); var i = b.previousElementSibling; i.select(); navigator.clipboard.writeText(i.value).then(function () { toast('Zkopírováno.'); }); }); });
      d.querySelector('[data-del]').addEventListener('click', function () { if (!confirm('Zrušit odkaz? Kdo ho má, už prezentaci neotevře.')) return; pstApi('admin/api/share/' + sh.id + '/delete', {}).then(function () { PE.shares = PE.shares.filter(function (x) { return x !== sh; }); shareList(); }); });
      box.appendChild(d);
    });
  }
  function shareBtn() {
    var b = $('[data-share-btn]'); if (!b) return;
    var on = PE.shares.some(function (x) { return x.active !== false && (!x.expires || new Date(x.expires.replace(' ', 'T')) > new Date()); });
    b.classList.toggle('is-shared', on); b.querySelector('span').textContent = on ? 'Sdíleno veřejně' : 'Sdílet';
  }
  $('[data-share-form]').addEventListener('submit', function (e) {
    e.preventDefault(); var f = this;
    pstApi('admin/api/share/create', { pres_id: PE.id, audio: f.audio.checked, expires: f.expires.value, domains: f.domains.value }).then(function (j) {
      if (j.error) return toast(j.error, true);
      PE.shares.push({ id: j.id, url: j.url, embed: j.embed, audio: f.audio.checked, expires: f.expires.value || null, domains: f.domains.value, active: true });
      shareList(); shareBtn(); toast('Odkaz vytvořen.');
    });
  });

  document.addEventListener('click', function (e) { if (!e.target.closest('.pe-ins')) document.querySelectorAll('.pe-ins-menu').forEach(function (m) { m.hidden = true; }); });

  function go(i) {
    if (!slides.length) { stage.innerHTML = '<p style="padding:30px">Prezentace nemá žádné slajdy. Vložte první tlačítkem „+ vložit slajd“.</p>'; renderList(); return; }
    flush();
    cur = Math.max(0, Math.min(slides.length - 1, i));
    selIdx = null; msel = []; editing = null;
    renderList(); renderStage(); side(); undoState();
  }
  go(cur || Math.max(0, parseInt((location.hash || '').slice(1), 10) - 1 || 0));
})();
