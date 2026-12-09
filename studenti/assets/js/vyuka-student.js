/* Výuka v učebně – mobil studenta: sleduje aktuální krok hodiny a posílá odpovědi (hlasování, kvíz, třídění, slovní mrak, otázky k textu). */
(function () {
  'use strict';
  var root = document.querySelector('[data-vy-student]');
  if (!root) return;
  var P = window.PST, code = root.dataset.code;
  var NICK = 'vy-nick', nickBtn = document.querySelector('[data-vy-nick]');
  var st = null, key = '', draft = {}, sending = false, timer = null, failures = 0;

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function img(path, cls) { var i = el('img', cls); i.src = P.media + path; i.alt = ''; i.loading = 'lazy'; return i; }
  function nick() { try { return localStorage.getItem(NICK) || ''; } catch (e) { return ''; } }
  function setNick(n) { try { localStorage.setItem(NICK, n); } catch (e) {} showNick(); }
  function showNick() { var n = nick(); if (nickBtn) { nickBtn.hidden = !n; nickBtn.textContent = '👤 ' + n; } }
  function askNick(then) {
    var d = el('div', 'vy-modal'), box = el('form', 'vy-modal-box');
    box.innerHTML = '<h2>Vaše přezdívka</h2><p>Zobrazí se jen vyučujícímu u kvízu. Nemusí to být skutečné jméno.</p>';
    var inp = el('input', 'input'); inp.maxLength = 30; inp.value = nick(); inp.placeholder = 'např. Rychlá veverka'; inp.required = true; inp.setAttribute('aria-label', 'Přezdívka');
    var b = el('button', 'btn btn-sun', 'Pokračovat'); b.type = 'submit';
    box.appendChild(inp); box.appendChild(b); d.appendChild(box); document.body.appendChild(d);
    setTimeout(function () { inp.focus(); }, 50);
    box.addEventListener('submit', function (e) { e.preventDefault(); var v = inp.value.trim(); if (!v) return; setNick(v); d.remove(); if (then) then(); });
  }
  if (nickBtn) nickBtn.addEventListener('click', function () { askNick(); });
  showNick();

  function poll() {
    clearTimeout(timer);
    pstApi('api/v/' + code + '?t=' + Date.now()).then(function (j) {
      if (j.error) { failures++; if (failures > 3) msg('Spojení se serverem kolísá…', true); }
      else { failures = 0; apply(j); }
      if (!j.ended) timer = setTimeout(poll, document.hidden ? 6000 : 2000);
    });
  }
  document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });

  function msg(t, warn) { var m = root.querySelector('.vy-net'); if (!m) { m = el('div', 'vy-net'); root.prepend(m); } m.textContent = t; m.hidden = !t; m.classList.toggle('warn', !!warn); }

  function apply(j) {
    if (j.ended) { root.innerHTML = '<div class="vy-wait vy-end"><div class="vy-big">👋</div><h2>Hodina skončila</h2><p>Děkujeme za spolupráci.</p></div>'; return; }
    var f = j.frame || { type: 'wait' };
    if (f.type === 'livep' && LP && LP.pres === f.pres && root.contains(LP.box)) { st = j; LP.update(f); return; }
    var k = f.type + ':' + (f.step ? f.step.id : '') + ':' + (f.slide ? f.slide.id : '') + ':' + j.phase + ':' + (j.revealed ? 1 : 0) + ':' + JSON.stringify(j.mine || null);
    var resKey = JSON.stringify(j.results || null);
    st = j;
    if (k === key) { if (resKey !== root.dataset.res) { root.dataset.res = resKey; updResults(); } return; }
    var stepChanged = !st._step || !f.step || st._step !== f.step.id;
    key = k; root.dataset.res = resKey;
    if (f.step && draftStep !== f.step.id) { draft = {}; draftStep = f.step.id; }
    render(f);
  }
  var draftStep = null;

  /* ---- listování slajdy aktuální části ---- */
  var partCache = { key: '', data: null };
  function drawSlide(box, sl) {
    box.innerHTML = '';
    if (window.SlideRender) SlideRender.render(box, sl.data, { w: sl.w, h: sl.h, media: P.media + 'pres/' + sl.pres + '/', fallback: sl.fallback || null });
    else if (sl.fallback) { var im = el('img'); im.src = sl.fallback; im.alt = ''; im.style.width = '100%'; box.appendChild(im); }
  }
  function partSlides(cb) {
    var k = code + ':' + st.part + ':' + st.pslides;
    if (partCache.key === k && partCache.data) return cb(partCache.data);
    pstApi('api/v/' + code + '/slajdy?t=' + Date.now()).then(function (j) { if (j.error || !j.slides) return; partCache = { key: k, data: j }; cb(j); });
  }
  // into = kontejner; live = aktuální slajd hodiny (nebo null, když je na plátně jiný prvek)
  function slideBrowser(into, live) {
    var wrap = el('div', 'vy-sb'), w = el('div', 'vy-slide-wrap'), box = el('div', 'vy-slide');
    w.appendChild(box); wrap.appendChild(w);
    var nav = el('div', 'vy-sb-nav');
    var prev = el('button', 'btn btn-ghost vy-sb-btn', '‹'), next = el('button', 'btn btn-ghost vy-sb-btn', '›'), cnt = el('span', 'vy-sb-cnt', '');
    prev.type = next.type = 'button'; prev.setAttribute('aria-label', 'Předchozí slajd'); next.setAttribute('aria-label', 'Další slajd');
    nav.appendChild(prev); nav.appendChild(cnt); nav.appendChild(next); wrap.appendChild(nav);
    var back = el('button', 'btn btn-sun btn-sm vy-sb-live', '↩ Zpět na slajd z plátna'); back.type = 'button'; back.hidden = true;
    wrap.appendChild(back);
    into.appendChild(wrap);
    if (live) drawSlide(box, live);
    var hint = el('p', 'vy-hint', 'Slajdy této části si můžete listovat šipkami nebo potažením prstem.');
    into.appendChild(hint);
    var list = [], i = 0, liveIdx = null;
    var show = function () {
      if (!list.length) return;
      drawSlide(box, list[i]);
      cnt.textContent = 'Slajd ' + (i + 1) + ' / ' + list.length;
      prev.disabled = i === 0; next.disabled = i === list.length - 1;
      back.hidden = liveIdx == null || i === liveIdx;
      w.classList.toggle('is-off', liveIdx != null && i !== liveIdx);
    };
    var go = function (d) { var n = Math.max(0, Math.min(list.length - 1, i + d)); if (n !== i) { i = n; show(); } };
    prev.addEventListener('click', function () { go(-1); });
    next.addEventListener('click', function () { go(1); });
    back.addEventListener('click', function () { if (liveIdx != null) { i = liveIdx; show(); } });
    var sx = null, sy = null;
    w.addEventListener('touchstart', function (e) { var t = e.touches[0]; sx = t.clientX; sy = t.clientY; }, { passive: true });
    w.addEventListener('touchend', function (e) {
      if (sx == null) return; var t = e.changedTouches[0], dx = t.clientX - sx, dy = t.clientY - sy; sx = null;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.3) go(dx < 0 ? 1 : -1);
    });
    partSlides(function (j) {
      list = j.slides || [];
      liveIdx = live ? (j.current != null ? j.current : null) : null;
      i = liveIdx != null ? liveIdx : 0;
      show();
    });
  }
  function partSlidesButton() {
    if (!st || !(st.pslides > 0)) return;
    var b = el('button', 'btn btn-ghost vy-sb-open', '🖼️ Slajdy této části (' + st.pslides + ')'); b.type = 'button';
    b.addEventListener('click', function () {
      var d = el('div', 'vy-modal vy-sb-modal'), bx = el('div', 'vy-modal-box');
      var x = el('button', 'btn btn-ghost btn-sm vy-sb-close', '✕ Zavřít'); x.type = 'button';
      bx.appendChild(x); slideBrowser(bx, null); d.appendChild(bx); document.body.appendChild(d);
      var close = function () { d.remove(); };
      x.addEventListener('click', close); d.addEventListener('click', function (e) { if (e.target === d) close(); });
    });
    root.appendChild(b);
  }

  function stepInfo() {
    if (!st || !st.total) return;
    var where = st.parts > 1 ? 'část ' + st.part + ' z ' + st.parts + (st.ptitle ? ' – ' + st.ptitle : '') + (st.pn > 1 ? ' · ' + st.pi + '/' + st.pn : '') : (st.pos ? 'krok ' + st.pos + ' z ' + st.total : '');
    var p = el('p', 'vy-stepinfo', (st.lesson ? st.lesson + ' · ' : '') + where);
    root.appendChild(p);
  }
  function md(t) {
    var esc = function (x) { return String(x).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    return String(t || '').split(/\n{2,}/).map(function (blk) {
      var lines = blk.split('\n'), fmt = function (x) { return esc(x).replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>'); };
      if (lines.every(function (l) { return /^\s*[-•*] /.test(l); })) return '<ul>' + lines.map(function (l) { return '<li>' + fmt(l.replace(/^\s*[-•*] /, '')) + '</li>'; }).join('') + '</ul>';
      return '<p>' + lines.map(fmt).join('<br>') + '</p>';
    }).join('');
  }
  /* ── živá prezentace: student sleduje slajd i kroky „po kliknutí“ přesně jako na plátně; může listovat zpět */
  var LP = null, lpCache = {};
  function renderLive(f) {
    var wrap = el('section', 'vy-lp'), head = el('div', 'vy-lp-head');
    head.appendChild(el('span', 'vy-lp-dot', 'ŽIVĚ'));
    var tt = el('b', 'vy-lp-t', f.title || 'Prezentace'); head.appendChild(tt);
    var cnt = el('span', 'vy-lp-cnt', ''); head.appendChild(cnt);
    var fs = el('button', 'vy-lp-fs', '⛶'); fs.type = 'button'; fs.title = 'Na celou obrazovku'; fs.setAttribute('aria-label', 'Slajd na celou obrazovku'); head.appendChild(fs);
    wrap.appendChild(head);
    var w = el('div', 'vy-slide-wrap'), box = el('div', 'vy-slide'); w.appendChild(box); wrap.appendChild(w);
    var nav = el('div', 'vy-sb-nav');
    var prev = el('button', 'btn btn-ghost vy-sb-btn', '‹'), next = el('button', 'btn btn-ghost vy-sb-btn', '›'), mid = el('span', 'vy-sb-cnt', '');
    prev.type = next.type = 'button'; prev.setAttribute('aria-label', 'Předchozí slajd'); next.setAttribute('aria-label', 'Další slajd');
    nav.appendChild(prev); nav.appendChild(mid); nav.appendChild(next); wrap.appendChild(nav);
    var back = el('button', 'btn btn-sun vy-sb-live', '🔴 Zpět na živý výklad'); back.type = 'button'; back.hidden = true; wrap.appendChild(back);
    wrap.appendChild(el('p', 'vy-hint', 'Slajdy se mění samy s výkladem. Šipkami nebo potažením se můžete vrátit k předchozím slajdům.'));
    root.appendChild(wrap);
    var me = LP = { pres: f.pres, box: wrap, f: f, slides: null, view: f.i, follow: true, drawn: null };
    function draw(i, steps) {
      var sl = me.slides && me.slides[i]; if (!sl) return;
      box.innerHTML = '';
      SlideRender.render(box, sl.data, { w: sl.w, h: sl.h, media: P.media + 'pres/' + sl.pres + '/', fallback: sl.fallback || null, steps: true, revealAll: steps == null });
      if (steps != null) for (var k = 0; k < steps; k++) if (!SlideRender.stepNext(box)) break;
      // bez animace u prvního vykreslení
      box.querySelectorAll('.sr-step').forEach(function (n) { if (n.getAnimations) n.getAnimations().forEach(function (a) { a.finish(); }); });
      me.drawn = { i: i, st: steps };
    }
    function ui() {
      var lf = me.f, n = (me.slides && me.slides.length) || lf.n || 0;
      cnt.textContent = (lf.i + 1) + ' / ' + n;
      mid.textContent = me.follow ? 'Sledujete živě' : 'Slajd ' + (me.view + 1) + ' / ' + n;
      prev.disabled = me.view <= 0; next.disabled = me.follow || me.view >= lf.i;
      back.hidden = me.follow; w.classList.toggle('is-off', !me.follow);
    }
    me.update = function (nf) {
      me.f = nf;
      if (!me.slides) { ui(); return; }
      if (me.follow) {
        var d = me.drawn;
        if (d && d.i === nf.i && d.st != null) {
          // stejný slajd: jen odkrýt/schovat kroky (s animací)
          while (d.st < nf.st && SlideRender.stepNext(box)) d.st++;
          while (d.st > nf.st && SlideRender.stepPrev(box)) d.st--;
        } else { me.view = nf.i; draw(nf.i, nf.st); }
        me.view = nf.i;
      }
      ui();
    };
    function go(dlt) { var t = Math.max(0, Math.min(me.f.i, me.view + dlt)); if (t === me.view && !me.follow) return; if (t === me.f.i && dlt > 0) return toLive(); me.follow = false; me.view = t; draw(t, null); ui(); }
    function toLive() { me.follow = true; me.view = me.f.i; draw(me.f.i, me.f.st); ui(); }
    prev.addEventListener('click', function () { go(-1); });
    next.addEventListener('click', function () { go(1); });
    back.addEventListener('click', toLive);
    fs.addEventListener('click', function () {
      if (document.fullscreenElement) { document.exitFullscreen(); return; }
      if (w.requestFullscreen) w.requestFullscreen().then(function () { try { screen.orientation.lock('landscape').catch(function () {}); } catch (e) {} }).catch(function () { w.classList.toggle('vy-lp-big'); });
      else w.classList.toggle('vy-lp-big');
    });
    var sx = null;
    w.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    w.addEventListener('touchend', function (e) { if (sx == null) return; var dx = e.changedTouches[0].clientX - sx; sx = null; if (Math.abs(dx) > 45) go(dx < 0 ? 1 : -1); });
    ui();
    var load = function (j) { if (LP !== me) return; me.slides = j.slides || []; draw(me.f.i, me.f.st); me.view = me.f.i; ui(); };
    if (lpCache[f.pres]) load(lpCache[f.pres]);
    else pstApi('api/v/' + code + '/prezentace/' + f.pres + '?t=' + Date.now()).then(function (j) { if (j.error) { box.innerHTML = '<p class="vy-hint" style="padding:20px">' + j.error + '</p>'; return; } lpCache[f.pres] = j; load(j); });
  }
  function render(f) {
    root.innerHTML = '';
    if (f.type !== 'livep') LP = null;
    if (f.type === 'livep') { renderLive(f); return; }
    if (f.type === 'paused') { root.innerHTML = '<div class="vy-wait"><div class="vy-big">⏸</div><h2>Hodina je pozastavená</h2><p>Za chvíli pokračujeme – stránku nechte otevřenou.</p></div>'; return; }
    if (f.type === 'join') { root.innerHTML = ''; var jw = el('div', 'vy-wait'); jw.appendChild(el('div', 'vy-big', '✅')); jw.appendChild(el('h2', '', 'Jste připojeni')); jw.appendChild(el('p', 'vy-join-l', f.title || '')); if (f.text) jw.appendChild(el('p', '', f.text)); jw.appendChild(el('p', '', 'Hodina právě začíná. Jakmile vyučující přejde dál, uvidíte tady slajdy a otázky.')); root.appendChild(jw); stepInfo(); return; }
    if (f.type === 'wait') { root.innerHTML = '<div class="vy-wait"><div class="vy-big">👀</div><h2>Jste připojeni</h2><p>Sledujte plátno. Až vyučující přejde k otázce, objeví se tady sama – stránku nechte otevřenou.</p></div>'; stepInfo(); return; }
    if (f.type === 'wall' || f.type === 'draw') {
      var cw = el('section', 'vy-q vy-collab');
      var cbox = el('div'); cw.appendChild(cbox); root.appendChild(cw);
      if (window.Collab) Collab.mount(cbox, { kind: f.type, src: 'api/collab/v/' + code + '/' + f.step.id, title: f.title || (f.type === 'wall' ? 'Napište svůj postřeh' : 'Společná tabule'), nick: (function () { try { return localStorage.getItem('vy-nick') || ''; } catch (e) { return ''; } })() });
      stepInfo(); return;
    }
    if (f.type === 'text') {
      var tc = el('section', 'vy-q vy-textel');
      if (f.title) tc.appendChild(el('h2', '', f.title));
      var tb = el('div', 'tx'); tb.innerHTML = md(f.text); tc.appendChild(tb);
      root.appendChild(tc); partSlidesButton(); stepInfo(); return;
    }
    if (f.type === 'slide') {
      if (st.pslides > 1) { slideBrowser(root, f.slide); stepInfo(); return; }
      var w = el('div', 'vy-slide-wrap'), box = el('div', 'vy-slide');
      w.appendChild(box); root.appendChild(w);
      drawSlide(box, f.slide);
      root.appendChild(el('p', 'vy-hint', 'Sledujte plátno – slajd vidíte i tady.'));
      stepInfo();
      return;
    }
    var s = f.step, card = el('section', 'vy-q vy-q-' + s.type);
    if (s.title) card.appendChild(el('p', 'vy-q-kicker', s.title));
    if (s.type === 'reading') {
      if (s.text) { var tx = el('div', 'vy-read'); String(s.text).split(/\n{2,}/).forEach(function (p) { var pp = el('p'); pp.textContent = p; tx.appendChild(pp); }); card.appendChild(tx); }
    }
    if (s.q) card.appendChild(el('h2', 'vy-q-t', s.q));
    if (s.image) card.appendChild(img(s.image, 'vy-q-img'));
    var open = st.phase === 'open' && !st.revealed && st.mine == null; // po odeslání už nejde měnit
    if (s.type === 'poll' || s.type === 'quiz' || s.type === 'cards') renderChoice(card, s, open);
    else if (s.type === 'sort') renderSort(card, s, open);
    else if (s.type === 'words') renderWords(card, s, open);
    else if (s.type === 'reading') renderReading(card, s, open);
    else if (s.type === 'rate') renderRate(card, s, open);
    root.appendChild(card);
    var foot = el('div', 'vy-foot');
    if (st.revealed) foot.textContent = s.type === 'quiz' || s.type === 'sort' || s.type === 'reading' ? 'Vyhodnoceno – správné odpovědi jsou označené.' : 'Výsledky jsou zveřejněné.';
    else if (st.phase !== 'open') foot.textContent = 'Odpovídání je uzavřené.';
    else if (st.mine != null) foot.textContent = '✓ Odpověď odeslána.' + (st.live ? '' : ' Výsledky ukáže vyučující.');
    else foot.textContent = '';
    foot.hidden = !foot.textContent;
    root.appendChild(foot);
    partSlidesButton(); stepInfo();
    updResults();
  }

  function send(answer) {
    if (sending) return;
    var s = st.frame.step;
    var go = function () {
      sending = true;
      pstApi('api/v/' + code, { step: s.id, answer: answer, nick: s.type === 'quiz' ? nick() : '' }).then(function (j) {
        sending = false;
        if (j.error) { toast(j.error, true); key = ''; return poll(); }
        st.mine = j.mine; key = ''; apply(st);
        if (navigator.vibrate) try { navigator.vibrate(30); } catch (e) {}
      });
    };
    if (s.type === 'quiz' && !nick()) askNick(go); else go();
  }

  // ── volba z možností (hlasování, kvíz)
  // po odeslání: místo tlačítek celkové výsledky s vyznačenou vlastní volbou (dokud výsledky nejsou, jen „vaše odpověď“)
  function mineBox(card, s) {
    var w = el('div', 'vy-mine-res'); w.dataset.mineRes = '1';
    card.appendChild(w); drawMine(w, s);
  }
  function drawMine(w, s) {
    var r = st.results; w.innerHTML = '';
    if (r && window.VyViz) {
      var h = el('h3', 'vy-mine-h', 'Celkové výsledky'); h.appendChild(el('span', '', (r.n || 0) + ' ' + (r.n === 1 ? 'odpověď' : r.n >= 2 && r.n <= 4 ? 'odpovědi' : 'odpovědí'))); w.appendChild(h);
      var inner = el('div', 'vy-res-viz'); w.appendChild(inner);
      VyViz.render(inner, s, r, { revealed: !!st.revealed, showResults: true, mine: st.mine });
      return;
    }
    if (s.type === 'rate') { var mr = el('div', 'vy-mine'); mr.appendChild(el('span', '', 'Vaše hodnocení')); mr.appendChild(el('b', '', '★ ' + ((st.mine && st.mine.s) || '?') + ' / 10' + (st.mine && st.mine.t ? ' – „' + st.mine.t + '“' : ''))); w.appendChild(mr); return; }
    var txt = s.type === 'words' ? (st.mine || []).join(', ') : (st.mine || []).map(function (i) { var o = s.options[i] || {}; return String.fromCharCode(65 + i) + (o.text ? ' – ' + o.text : ''); }).join(', ');
    var m = el('div', 'vy-mine'); m.appendChild(el('span', '', s.type === 'words' ? 'Vaše odpověď' : 'Vaše volba')); m.appendChild(el('b', '', txt)); w.appendChild(m);
  }
  function renderChoice(card, s, open) {
    if (st.mine != null) {
      mineBox(card, s);
      if (st.revealed && s.type === 'quiz') {
        var ok = JSON.stringify(st.mine.slice().sort()) === JSON.stringify(s.options.map(function (o, i) { return o.correct ? i : -1; }).filter(function (x) { return x >= 0; }));
        card.appendChild(el('div', 'vy-verdict ' + (ok ? 'ok' : 'bad'), ok ? '🎉 Správně!' : 'Tentokrát ne – správná odpověď je označená zeleně.'));
        if (s.explanation) card.appendChild(el('p', 'vy-expl', s.explanation));
      }
      return;
    }
    var mine = st.mine || [], sel = draft.sel || mine.slice();
    var lay = s.layout || (s.type === 'cards' ? 'cols' : 'list');
    var list = el('div', 'vy-opts lay-' + lay + (s.type === 'cards' ? ' vy-cards' : '') + (s.options.some(function (o) { return o.image; }) ? ' has-img' : ''));
    if (lay === 'row') list.style.setProperty('--n', Math.min(s.options.length, 4));
    s.options.forEach(function (o, i) {
      var b = el('button', 'vy-opt'); b.type = 'button'; b.dataset.i = i;
      b.setAttribute('aria-pressed', sel.indexOf(i) >= 0 ? 'true' : 'false');
      if (o.image) b.appendChild(img(o.image, 'vy-opt-img'));
      var t = el('span', 'vy-opt-t'); t.appendChild(el('b', 'vy-letter', String.fromCharCode(65 + i))); t.appendChild(document.createTextNode(o.text || '')); b.appendChild(t);
      if (st.revealed && o.correct != null) b.classList.add(o.correct ? 'ok' : 'bad');
      b.disabled = !open;
      b.addEventListener('click', function () {
        var k = sel.indexOf(i);
        if (s.multi) { if (k >= 0) sel.splice(k, 1); else sel.push(i); }
        else sel = k >= 0 ? [] : [i];
        draft.sel = sel;
        list.querySelectorAll('.vy-opt').forEach(function (x, xi) { x.setAttribute('aria-pressed', sel.indexOf(xi) >= 0 ? 'true' : 'false'); });
        sb.disabled = !sel.length;
      });
      list.appendChild(b);
    });
    card.appendChild(list);
    if (s.multi && open) card.appendChild(el('p', 'vy-hint', 'Můžete vybrat více odpovědí.'));
    var sb = el('button', 'btn btn-sun vy-send', 'Odeslat odpověď'); sb.type = 'button'; sb.disabled = !sel.length;
    sb.addEventListener('click', function () { send(sel.slice().sort(function (a, c) { return a - c; })); });
    if (open) card.appendChild(sb);
    if (st.revealed && s.type === 'quiz') {
      var right = JSON.stringify((st.mine || []).slice().sort()) === JSON.stringify(s.options.map(function (o, i) { return o.correct ? i : -1; }).filter(function (x) { return x >= 0; }));
      if (st.mine) card.appendChild(el('div', 'vy-verdict ' + (right ? 'ok' : 'bad'), right ? '🎉 Správně!' : 'Tentokrát ne – správná odpověď je označená zeleně.'));
      if (s.explanation) card.appendChild(el('p', 'vy-expl', s.explanation));
    }
  }

  // ── třídění do skupin: u každé položky tlačítka skupin
  function renderSort(card, s, open) {
    var mine = st.mine || {}, a = draft.a || Object.assign({}, mine);
    var list = el('div', 'vy-sort');
    s.items.forEach(function (it, i) {
      var row = el('div', 'vy-sort-it');
      var lab = el('div', 'vy-sort-l'); if (it.image) lab.appendChild(img(it.image, 'vy-sort-img')); if (it.text) lab.appendChild(el('span', '', it.text));
      row.appendChild(lab);
      var gs = el('div', 'vy-sort-g');
      s.groups.forEach(function (g, gi) {
        var b = el('button', 'vy-chip vy-g' + gi, g); b.type = 'button';
        b.setAttribute('aria-pressed', String(a[i]) === String(gi) ? 'true' : 'false');
        b.disabled = !open;
        if (st.revealed && it.group != null && gi === it.group) b.classList.add('ok');
        b.addEventListener('click', function () { a[i] = gi; draft.a = a; gs.querySelectorAll('button').forEach(function (x, xi) { x.setAttribute('aria-pressed', xi === gi ? 'true' : 'false'); }); upd(); });
        gs.appendChild(b);
      });
      if (st.revealed && it.group != null && mine[i] != null) row.classList.add(Number(mine[i]) === it.group ? 'is-ok' : 'is-bad');
      row.appendChild(gs);
      list.appendChild(row);
    });
    card.appendChild(list);
    var sb = el('button', 'btn btn-sun vy-send'); sb.type = 'button';
    function upd() { var n = Object.keys(a).length; sb.disabled = !open || n < s.items.length; sb.textContent = n < s.items.length ? 'Zařazeno ' + n + ' z ' + s.items.length : 'Odeslat odpověď'; }
    upd();
    sb.addEventListener('click', function () { send(a); });
    if (open) card.appendChild(sb);
    if (st.revealed && st.mine) {
      var ok = s.items.filter(function (it, i) { return Number(st.mine[i]) === it.group; }).length;
      card.appendChild(el('div', 'vy-verdict ' + (ok === s.items.length ? 'ok' : 'bad'), 'Správně zařazeno ' + ok + ' z ' + s.items.length + '.'));
    }
  }

  // ── hodnocení hodiny: 10 hvězdiček + komentář
  function renderRate(card, s, open) {
    if (st.mine != null) { mineBox(card, s); card.appendChild(el('p', 'vy-expl', 'Děkujeme za hodnocení! 🙏')); return; }
    var f = el('form', 'vy-rate'), cur = (draft.rate && draft.rate.s) || 0;
    var row = el('div', 'vy-rate-stars'); row.setAttribute('role', 'radiogroup'); row.setAttribute('aria-label', 'Počet hvězdiček 1 až 10');
    var val = el('output', 'vy-rate-val', cur ? cur + ' / 10' : 'Klepněte na hvězdičku');
    var paint = function (n) { row.querySelectorAll('button').forEach(function (b, i) { b.classList.toggle('on', i < n); b.setAttribute('aria-checked', i + 1 === cur ? 'true' : 'false'); }); val.textContent = n ? n + ' / 10' : 'Klepněte na hvězdičku'; };
    for (var i = 1; i <= 10; i++) (function (i) {
      var b = el('button', '', '★'); b.type = 'button'; b.setAttribute('role', 'radio'); b.setAttribute('aria-label', i + ' z 10'); b.disabled = !open;
      b.addEventListener('click', function () { cur = i; draft.rate = draft.rate || {}; draft.rate.s = i; paint(i); });
      row.appendChild(b);
    })(i);
    f.appendChild(row); f.appendChild(val);
    var ta = null;
    if (s.comment !== 'off') {
      ta = el('textarea', 'input'); ta.rows = 3; ta.maxLength = 1000; ta.disabled = !open;
      ta.placeholder = (s.cq || 'Co se vám líbilo a co by šlo zlepšit?') + (s.comment === 'req' ? '' : ' (nepovinné)');
      ta.value = (draft.rate && draft.rate.t) || '';
      ta.setAttribute('aria-label', s.cq || 'Komentář k hodině');
      ta.addEventListener('input', function () { draft.rate = draft.rate || {}; draft.rate.t = ta.value; });
      f.appendChild(ta);
    }
    var b = el('button', 'btn btn-sun vy-send', 'Odeslat hodnocení'); b.type = 'submit'; b.disabled = !open;
    if (open) f.appendChild(b);
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!cur) return toast('Vyberte počet hvězdiček.', true);
      if (s.comment === 'req' && ta && !ta.value.trim()) return toast('Napište prosím i krátký komentář.', true);
      send({ s: cur, t: ta ? ta.value.trim() : '' });
    });
    paint(cur);
    card.appendChild(f);
  }

  // ── slovní mrak
  function renderWords(card, s, open) {
    if (st.mine != null) { mineBox(card, s); return; }
    var f = el('form', 'vy-words');
    var vals = draft.w || (st.mine || []).slice();
    for (var i = 0; i < s.max; i++) {
      var inp = el('input', 'input'); inp.maxLength = 40; inp.value = vals[i] || ''; inp.placeholder = s.max > 1 ? (i + 1) + '. slovo' : 'Vaše odpověď'; inp.disabled = !open; inp.setAttribute('aria-label', 'Odpověď ' + (i + 1));
      inp.addEventListener('input', function () { draft.w = [].map.call(f.querySelectorAll('input'), function (x) { return x.value; }); });
      f.appendChild(inp);
    }
    var b = el('button', 'btn btn-sun vy-send', 'Odeslat'); b.type = 'submit'; b.disabled = !open;
    if (open) f.appendChild(b);
    f.addEventListener('submit', function (e) { e.preventDefault(); var w = [].map.call(f.querySelectorAll('input'), function (x) { return x.value.trim(); }).filter(Boolean); if (!w.length) return toast('Napište odpověď.', true); send(w); });
    card.appendChild(f);
  }

  // ── otázky k textu
  function renderReading(card, s, open) {
    var mine = st.mine || {}, a = draft.r || JSON.parse(JSON.stringify(mine));
    var f = el('form', 'vy-rq');
    s.questions.forEach(function (q, qi) {
      var box = el('fieldset', 'vy-rq-q');
      box.appendChild(el('legend', '', (qi + 1) + '. ' + q.q));
      if (q.options.length) {
        var cur = a[qi] || [];
        q.options.forEach(function (o, oi) {
          var lab = el('label', 'vy-rq-o'), inp = el('input'); inp.type = q.multi ? 'checkbox' : 'radio'; inp.name = 'q' + qi; inp.value = oi; inp.disabled = !open;
          inp.checked = cur.map(Number).indexOf(oi) >= 0;
          inp.addEventListener('change', function () { a[qi] = [].filter.call(box.querySelectorAll('input'), function (x) { return x.checked; }).map(function (x) { return Number(x.value); }); draft.r = a; });
          lab.appendChild(inp); lab.appendChild(el('span', '', o.text));
          if (st.revealed && o.correct != null && (o.correct || inp.checked)) lab.classList.add(o.correct ? 'ok' : 'bad');
          box.appendChild(lab);
        });
      } else {
        var ta = el('textarea', 'input'); ta.rows = 3; ta.maxLength = 500; ta.value = a[qi] || ''; ta.disabled = !open; ta.setAttribute('aria-label', 'Odpověď na otázku ' + (qi + 1));
        ta.addEventListener('input', function () { a[qi] = ta.value; draft.r = a; });
        box.appendChild(ta);
      }
      f.appendChild(box);
    });
    var b = el('button', 'btn btn-sun vy-send', 'Odeslat odpovědi'); b.type = 'submit'; b.disabled = !open;
    if (open) f.appendChild(b);
    f.addEventListener('submit', function (e) { e.preventDefault(); send(a); });
    card.appendChild(f);
  }

  // ── výsledky (po zveřejnění)
  // výsledky vždy zvlášť pod hlasováním v rámečku „Celkové výsledky“ (nemíchají se s tlačítky odpovědí)
  function updResults() {
    var r = st && st.results, f = st && st.frame;
    if (!r || !f || !f.step) return;
    var s = f.step, q = root.querySelector('.vy-q'); if (!q) return;
    var mw = q.querySelector('[data-mine-res]');
    if (mw) { drawMine(mw, s); return; } // odpověděl/a – výsledky přímo v kartě s vyznačenou vlastní volbou
    var box = root.querySelector('.vy-res-box');
    if (!box) { box = el('section', 'vy-res-box'); q.parentNode.insertBefore(box, q.nextSibling); }
    box.innerHTML = '';
    var h = el('h3', '', 'Celkové výsledky'); h.appendChild(el('span', '', (r.n || 0) + ' ' + (r.n === 1 ? 'odpověď' : r.n >= 2 && r.n <= 4 ? 'odpovědi' : 'odpovědí'))); box.appendChild(h);
    var inner = el('div', 'vy-res-viz'); box.appendChild(inner);
    if (window.VyViz) VyViz.render(inner, s, r, { revealed: !!st.revealed, showResults: true });
  }


  // ── dotazy studentů: plovoucí tlačítko po celou hodinu
  var fab = document.querySelector('[data-vy-ask]'), sheet = document.querySelector('[data-vy-sheet]'), qtimer = null, seenQ = 0;
  function qRender(list) {
    var box = sheet.querySelector('[data-vy-qlist]'); box.innerHTML = '';
    if (!list.length) box.appendChild(el('p', 'hint', 'Zatím žádné otázky. Buďte první!'));
    list.forEach(function (q) {
      var it = el('div', 'vy-qi' + (q.status !== 'new' ? ' answered' : '') + (q.mine ? ' mine' : ''));
      var t = el('div', 'vy-qi-t'); t.appendChild(el('p', '', q.text));
      t.appendChild(el('small', '', (q.nick || 'anonymně') + ' · ' + q.time + (q.status === 'answered' ? ' · ✓ zodpovězeno' : q.status === 'hidden' ? ' · vyučující otázku zamítl' : '') + (q.mine ? ' · vaše otázka' : '')));
      if (q.answer) { var an = el('div', 'vy-qi-ans'); an.appendChild(el('span', '', '✍️ Odpověď vyučujícího')); an.appendChild(el('p', '', q.answer)); t.appendChild(an); }
      it.appendChild(t);
      var v = el('button', 'vy-qv', '👍 ' + q.votes); v.type = 'button'; v.setAttribute('aria-pressed', q.voted ? 'true' : 'false'); v.disabled = q.mine; v.title = q.mine ? 'Vlastní otázka' : 'Podpořit otázku';
      v.addEventListener('click', function () { pstApi('api/v/' + code + '/otazky/' + q.id + '/hlas', {}).then(function (j) { if (j.error) return toast(j.error, true); qRender(j.questions); }); });
      it.appendChild(v);
      box.appendChild(it);
    });
  }
  function qLoad() {
    clearTimeout(qtimer);
    pstApi('api/v/' + code + '/otazky?t=' + Date.now()).then(function (j) { if (!j.error) qRender(j.questions); if (!sheet.hidden) qtimer = setTimeout(qLoad, 4000); });
  }
  if (fab) {
    fab.addEventListener('click', function () { sheet.hidden = false; seenQ = (st && st.qn) || 0; badge(); qLoad(); setTimeout(function () { sheet.querySelector('textarea').focus(); }, 60); });
    sheet.querySelector('[data-vy-sheet-close]').addEventListener('click', function () { sheet.hidden = true; clearTimeout(qtimer); });
    sheet.addEventListener('click', function (e) { if (e.target === sheet) { sheet.hidden = true; clearTimeout(qtimer); } });
    sheet.querySelector('[data-vy-ask-form]').addEventListener('submit', function (e) {
      e.preventDefault();
      var ta = sheet.querySelector('textarea'), named = sheet.querySelector('[data-vy-ask-named]').checked, b = this.querySelector('button');
      var go = function () {
        b.disabled = true;
        pstApi('api/v/' + code + '/otazky', { text: ta.value, nick: named ? nick() : '' }).then(function (j) {
          b.disabled = false;
          if (j.error) return toast(j.error, true);
          ta.value = ''; toast('Otázka odeslána.'); qRender(j.questions); seenQ += 1;
        });
      };
      if (named && !nick()) askNick(go); else go();
    });
  }
  function badge() {
    if (!fab || !st) return;
    fab.hidden = !st.qa || !!st.ended;
    var n = fab.querySelector('[data-vy-ask-n]'), nw = Math.max(0, (st.qn || 0) - seenQ);
    n.hidden = !nw || !sheet.hidden; n.textContent = nw;
  }
  var _apply = apply;
  apply = function (j) { _apply(j); if (j.ended) { if (fab) fab.hidden = true; if (sheet) sheet.hidden = true; presUi(null); resUi(null); return; } badge(); presUi(j.pres || null); resUi(j.res || null); };

  /* ---- prezentace k hodině: vždy po ruce, nezávisle na fázi hodiny ---- */
  var pfab = document.querySelector('[data-vy-pres]'), pv = document.querySelector('[data-vy-pv]'), pList = [], pCache = {}, pCur = null, pIdx = {};
  // ── materiály, videa a odkazy k hodině
  var rfab = document.querySelector('[data-vy-res]'), rs = document.querySelector('[data-vy-rs]'), rList = [], rSig = '';
  function resUi(list) {
    rList = list || [];
    if (!rfab) return;
    rfab.hidden = !rList.length;
    rfab.innerHTML = '<span aria-hidden="true">📚</span> ' + (rList.length > 1 ? 'Materiály (' + rList.length + ')' : 'Materiál');
    var sig = JSON.stringify(rList);
    if (sig !== rSig) { rSig = sig; drawRes(); }
    if (!rList.length && rs) rs.hidden = true;
  }
  function fmtSize(b) { if (!b) return ''; if (b < 1048576) return Math.max(1, Math.round(b / 1024)) + ' kB'; return (b / 1048576).toFixed(b < 10485760 ? 1 : 0).replace('.', ',') + ' MB'; }
  function drawRes() {
    if (!rs) return;
    var ul = rs.querySelector('[data-vy-rs-list]'); ul.innerHTML = '';
    rList.forEach(function (r) {
      var li = el('li', 'vy-rs-it vy-rs-' + r.k);
      var a = el('a', 'vy-rs-a'); a.href = r.url; a.target = '_blank'; a.rel = 'noopener';
      var ic = el('span', 'vy-rs-ic'); ic.setAttribute('aria-hidden', 'true');
      if (r.thumb) { var im = el('img'); im.src = r.thumb; im.alt = ''; im.loading = 'lazy'; im.onerror = function () { ic.textContent = r.k === 'v' ? '🎬' : '📄'; }; ic.appendChild(im); } else ic.textContent = r.k === 'v' ? '🎬' : r.k === 'l' ? '🔗' : '📄';
      var tx = el('span', 'vy-rs-tx'); tx.appendChild(el('b', '', r.title));
      var meta = r.k === 'm' ? [r.ext_link ? 'odkaz' : (r.ext || 'soubor'), fmtSize(r.size)].filter(Boolean).join(' · ') : r.k === 'v' ? 'video' : (r.host || 'odkaz');
      tx.appendChild(el('small', '', meta));
      if (r.desc) tx.appendChild(el('span', 'vy-rs-d', r.desc));
      var act = el('span', 'vy-rs-act', r.k === 'm' && !r.ext_link ? 'Otevřít' : r.k === 'v' ? 'Přehrát' : 'Otevřít ↗');
      a.appendChild(ic); a.appendChild(tx); a.appendChild(act); li.appendChild(a);
      if (r.k === 'm' && !r.ext_link) { var dl = el('a', 'vy-rs-dl', '⤓'); dl.href = r.url + (r.url.indexOf('?') >= 0 ? '&' : '?') + 'dl=1'; dl.setAttribute('download', ''); dl.title = 'Stáhnout'; dl.setAttribute('aria-label', 'Stáhnout ' + r.title); li.appendChild(dl); }
      ul.appendChild(li);
    });
  }
  if (rfab && rs) {
    rfab.addEventListener('click', function () { rs.hidden = false; document.body.classList.add('vy-pv-open'); });
    var rclose = function () { rs.hidden = true; document.body.classList.remove('vy-pv-open'); };
    rs.querySelector('[data-vy-rs-close]').addEventListener('click', rclose);
    rs.addEventListener('click', function (e) { if (e.target === rs) rclose(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !rs.hidden) rclose(); });
  }
  function presUi(list) {
    pList = list || [];
    if (!pfab) return;
    pfab.hidden = !pList.length;
    pfab.innerHTML = '<span aria-hidden="true">📑</span> ' + (pList.length > 1 ? 'Prezentace (' + pList.length + ')' : 'Prezentace');
    if (!pList.length && pv) pv.hidden = true;
  }
  if (pfab && pv) {
    var sel = pv.querySelector('[data-vy-pv-sel]'), box = pv.querySelector('[data-vy-pv-slide]'), cnt = pv.querySelector('[data-vy-pv-cnt]'), ttl = pv.querySelector('[data-vy-pv-title]');
    var prevB = pv.querySelector('[data-vy-pv-prev]'), nextB = pv.querySelector('[data-vy-pv-next]');
    var show = function () {
      var d = pCache[pCur]; if (!d) return;
      var i = pIdx[pCur] || 0, sl = d.slides[i];
      ttl.textContent = d.title;
      if (!sl) { box.innerHTML = '<p class="hint" style="padding:20px">Prezentace je prázdná.</p>'; cnt.textContent = ''; return; }
      drawSlide(box, sl);
      cnt.textContent = 'Slajd ' + (i + 1) + ' / ' + d.slides.length;
      prevB.disabled = i === 0; nextB.disabled = i === d.slides.length - 1;
    };
    var open = function (id) {
      pCur = id;
      sel.hidden = pList.length < 2;
      sel.innerHTML = pList.map(function (p) { return '<option value="' + p.id + '">' + p.title.replace(/</g, '&lt;') + '</option>'; }).join('');
      sel.value = String(id);
      if (pCache[id]) return show();
      box.innerHTML = '<p class="hint" style="padding:20px">Načítám prezentaci…</p>'; cnt.textContent = '';
      pstApi('api/v/' + code + '/prezentace/' + id).then(function (j) { if (j.error) { box.innerHTML = '<p class="hint" style="padding:20px">' + j.error + '</p>'; return; } pCache[id] = j; if (pCur === id) show(); });
    };
    var go = function (d) { var dd = pCache[pCur]; if (!dd) return; var n = Math.max(0, Math.min(dd.slides.length - 1, (pIdx[pCur] || 0) + d)); if (n !== (pIdx[pCur] || 0)) { pIdx[pCur] = n; show(); } };
    pfab.addEventListener('click', function () { if (!pList.length) return; pv.hidden = false; document.body.classList.add('vy-pv-open'); open(pCur && pList.some(function (p) { return p.id === pCur; }) ? pCur : pList[0].id); });
    pv.querySelector('[data-vy-pv-close]').addEventListener('click', function () { pv.hidden = true; document.body.classList.remove('vy-pv-open'); });
    sel.addEventListener('change', function () { open(+sel.value); });
    prevB.addEventListener('click', function () { go(-1); });
    nextB.addEventListener('click', function () { go(1); });
    document.addEventListener('keydown', function (e) { if (pv.hidden) return; if (e.key === 'ArrowRight') go(1); else if (e.key === 'ArrowLeft') go(-1); else if (e.key === 'Escape') { pv.hidden = true; document.body.classList.remove('vy-pv-open'); } });
    var stg = pv.querySelector('[data-vy-pv-stage]'), sx = null, sy = null;
    stg.addEventListener('touchstart', function (e) { var t = e.touches[0]; sx = t.clientX; sy = t.clientY; }, { passive: true });
    stg.addEventListener('touchend', function (e) { if (sx == null) return; var t = e.changedTouches[0], dx = t.clientX - sx, dy = t.clientY - sy; sx = null; if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.3) go(dx < 0 ? 1 : -1); });
  }

  poll();
})();
