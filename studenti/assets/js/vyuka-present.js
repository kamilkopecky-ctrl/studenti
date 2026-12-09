/* Výuka v učebně – promítání na plátno: slajdy, aktivity s QR kódem a živé výsledky. Ovládání klávesnicí i tlačítky. */
(function () {
  'use strict';
  var V = window.VP, P = window.PST;
  if (!V) return;
  var $ = function (s) { return document.querySelector(s); };
  var stage = $('[data-vp-stage]'), qr = $('[data-vp-qr]'), bar = $('[data-vp-bar]');
  var F = V.frames, STEPS = {}, idx = 0, live = { phase: 'open', revealed: false, show_results: false, results: null }, qrMode = null, timer = null, busy = false;
  V.steps.forEach(function (s) { STEPS[s.id] = s; });
  F.forEach(function (f, i) { if (f.step === V.run.step && f.sub === V.run.sub) idx = i; });
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function api(act, body) { return pstApi('admin/api/vy/' + V.id + '/' + act, body); }
  function cur() { return F[idx]; }
  function interactive(f) { return f && f.type !== 'slide' && f.type !== 'join' && f.type !== 'text' && f.type !== 'wall' && f.type !== 'draw'; }
  function md(t) {
    var esc = function (x) { return String(x).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    return String(t || '').split(/\n{2,}/).map(function (blk) {
      var lines = blk.split('\n'), fmt = function (x) { return esc(x).replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>'); };
      if (lines.every(function (l) { return /^\s*[-•*] /.test(l); })) return '<ul>' + lines.map(function (l) { return '<li>' + fmt(l.replace(/^\s*[-•*] /, '')) + '</li>'; }).join('') + '</ul>';
      return '<p>' + lines.map(fmt).join('<br>') + '</p>';
    }).join('');
  }


  // QR kód
  (function () {
    var box = $('[data-vp-qrcode]');
    try { var q = qrcode(0, 'M'); q.addData(V.join); q.make(); box.innerHTML = q.createSvgTag({ cellSize: 8, margin: 2, scalable: true }); }
    catch (e) { box.textContent = V.join; }
    box.addEventListener('click', function () { qr.classList.toggle('big'); });
  })();
  function showQr() {
    var f = cur(), on = qrMode != null ? qrMode : (!F.length || (interactive(f) && live.phase === 'open' && !live.revealed));
    qr.hidden = !on; document.body.classList.toggle('vp-has-qr', on);
  }

  function render() {
    var f = cur();
    stage.innerHTML = '';
    stage.className = 'vp-stage';
    var pf = F[idx];
    $('[data-vp-pos]').textContent = !pf ? '0 / 0' : (pf.parts > 1 ? 'Část ' + pf.part + '/' + pf.parts + (pf.pn > 1 ? ' · ' + pf.pi + '/' + pf.pn : '') : (idx + 1) + ' / ' + F.length);
    $('[data-vp-pos]').title = pf ? 'Snímek ' + (idx + 1) + ' z ' + F.length + (pf.ptitle ? ' · ' + pf.ptitle : '') : '';
    $('[data-vp-prev]').disabled = $('[data-vp-prev2]').disabled = idx <= 0; $('[data-vp-next]').disabled = $('[data-vp-next2]').disabled = idx >= F.length - 1;
    if (!f) { stage.appendChild(el('div', 'vp-empty', 'Lekce zatím nemá žádné kroky. Přidejte je v editoru lekce.')); qrMode = true; showQr(); tools(); return; }
    if (f.type === 'slide') {
      stage.classList.add('is-slide');
      var sb = el('div', 'vp-slide'); stage.appendChild(sb);
      if (f.slide.fallback && !window.SlideRender) { var im = el('img'); im.src = f.slide.fallback; im.alt = ''; im.style.width = '100%'; sb.appendChild(im); }
      else SlideRender.render(sb, f.slide.data, { w: f.slide.w, h: f.slide.h, media: P.media + 'pres/' + f.slide.pres + '/', fallback: f.slide.fallback || null, steps: true, revealAll: backAll });
      backAll = false;
      if (SlideRender.stepInfo && SlideRender.stepInfo(sb).n) $('[data-vp-next]').disabled = $('[data-vp-next2]').disabled = false;
      fit(sb, f.slide.w / f.slide.h);
    } else if (f.type === 'wall' || f.type === 'draw') {
      // sdílená nástěnka / tabule: na plátně živě, vyučující může psát i kreslit, zamknout a vyčistit
      var cs = STEPS[f.step] || { data: {} };
      stage.classList.add('is-act', 'is-collab');
      var cbx = el('div', 'vp-collab'); stage.appendChild(cbx);
      if (window.Collab) Collab.mount(cbx, { kind: f.type, src: 'api/collab/v/' + V.code + '/' + f.step, title: (cs.data && cs.data.title) || (f.type === 'wall' ? '🗒️ Nástěnka postřehů' : '🖍️ Společná tabule'), present: f.type === 'wall' });
    } else if (f.type === 'text') {
      var ts = STEPS[f.step] || { data: {} }, td = ts.data || {};
      stage.classList.add('is-act', 'is-text');
      var tw = el('div', 'vp-textel sz-' + (td.size || 'l'));
      if (td.title) tw.appendChild(el('h1', '', td.title));
      var tb = el('div', 'tx'); tb.innerHTML = md(td.text); tw.appendChild(tb);
      stage.appendChild(tw);
    } else if (f.type === 'join') {
      // úvodní slajd: velký QR kód lekce + adresa a kód hodiny
      var js = STEPS[f.step] || { data: {} };
      stage.classList.add('is-join');
      var w = el('div', 'vp-join');
      var left = el('div', 'vp-join-l');
      left.appendChild(el('span', 'vp-kind', '📲 Připojte se k hodině'));
      left.appendChild(el('h1', 'vp-join-t', (js.data && js.data.title) || V.title));
      if (js.data && js.data.text) left.appendChild(el('p', 'vp-join-p', js.data.text));
      var how = el('ol', 'vp-join-how');
      how.innerHTML = '<li>Naskenujte QR kód fotoaparátem mobilu</li><li>nebo otevřete <b></b> a zadejte kód</li>';
      how.querySelector('b').textContent = V.base;
      left.appendChild(how);
      var code = el('div', 'vp-join-code'); code.textContent = V.code.slice(0, 3) + ' ' + V.code.slice(3); left.appendChild(code);
      w.appendChild(left);
      var qb = el('div', 'vp-join-qr'); try { var q = qrcode(0, 'M'); q.addData(V.join); q.make(); qb.innerHTML = q.createSvgTag({ cellSize: 8, margin: 2, scalable: true }); } catch (e) {}
      w.appendChild(qb);
      stage.appendChild(w);
      qrMode = false;
    } else {
      var s = STEPS[f.step]; if (!s) return;
      stage.classList.add('is-act', 'vp-t-' + s.type);
      var head = el('div', 'vp-head');
      head.appendChild(el('span', 'vp-kind', { poll: '📊 Hlasování', cards: '🃏 Výběr z karet', quiz: '❓ Kvíz', sort: '🗂️ Třídění', words: '☁️ Slovní mrak', reading: '📖 Otázky k textu', rate: '⭐ Hodnocení hodiny' }[s.type] || ''));
      if (s.q) head.appendChild(el('h1', 'vp-q', s.q));
      stage.appendChild(head);
      var body = el('div', 'vp-body');
      if (s.type === 'reading' && s.text) { var tx = el('div', 'vp-text'); String(s.text).split(/\n{2,}/).forEach(function (p) { tx.appendChild(el('p', '', p)); }); body.appendChild(tx); }
      if (s.image) { var qi = el('img', 'vp-qimg'); qi.src = P.media + s.image; qi.alt = ''; body.appendChild(qi); }
      var viz = el('div', 'vp-viz'); viz.dataset.viz = '1'; body.appendChild(viz);
      stage.appendChild(body);
      drawViz();
    }
    showQr(); tools();
  }
  function fit(sb, ratio) {
    var go = function () { var W = stage.clientWidth, H = stage.clientHeight; sb.style.width = Math.min(W, H * ratio) + 'px'; };
    go(); window.addEventListener('resize', go);
  }
  function drawViz() {
    var f = cur(), v = stage.querySelector('[data-viz]'); if (!v || !interactive(f)) return;
    VyViz.render(v, STEPS[f.step], live.results, { revealed: live.revealed, showResults: live.show_results || live.revealed });
    if (!(live.show_results || live.revealed) && STEPS[f.step].type !== 'words') {
      var hint = el('p', 'vp-hidden', live.results && live.results.n ? 'Výsledky jsou skryté – zobrazíte je tlačítkem 📊 Výsledky.' : 'Naskenujte QR kód a odpovídejte na mobilu.');
      v.appendChild(hint);
    }
  }
  function tools() {
    var f = cur(), act = interactive(f), s = act ? STEPS[f.step] : null;
    var n = live.results ? live.results.n : 0;
    $('[data-vp-n]').textContent = act ? '👥 ' + n + ' ' + (n === 1 ? 'odpověď' : n >= 2 && n <= 4 ? 'odpovědi' : 'odpovědí') : '';
    var qn = $('[data-vp-qrn]'); qn.hidden = !act; qn.innerHTML = '<b></b><span>' + (n === 1 ? 'odpověď' : n >= 2 && n <= 4 ? 'odpovědi' : 'odpovědí') + '</span>'; qn.querySelector('b').textContent = n;
    var cl = $('[data-vp-close]'), rs = $('[data-vp-results]'), rv = $('[data-vp-reveal]'), cr = $('[data-vp-clear]');
    cl.hidden = rs.hidden = cr.hidden = !act;
    rv.hidden = !act || !s || ['quiz', 'sort', 'reading'].indexOf(s.type) < 0;
    cl.textContent = live.phase === 'open' ? '🔒 Uzavřít odpovídání' : '🔓 Otevřít odpovídání';
    rs.setAttribute('aria-pressed', live.show_results ? 'true' : 'false');
    rv.setAttribute('aria-pressed', live.revealed ? 'true' : 'false');
    rv.textContent = live.revealed ? '✓ Vyhodnoceno' : '✓ Vyhodnotit';
    $('[data-vp-qrbtn]').setAttribute('aria-pressed', qr.hidden ? 'false' : 'true');
  }

  // vpřed nejdřív odkrývá prvky slajdu „po kliknutí“, vzad je zase schovává
  var backAll = false;
  /* ── živá prezentace: celá prezentace na plátně, studenti ji sledují na mobilu krok za krokem */
  var LPV = { on: false, pres: 0, i: 0, st: 0, slides: null, title: '', lastLocal: 0 }, lpCache = {};
  var lpv = $('[data-vp-lpv]'), lpBox = $('[data-vp-lp-slide]'), lpBtn = $('[data-vp-lp]'), lpick = $('[data-vp-lpick]');
  function lpFit() { var stg = $('[data-vp-lp-stage]'), sl = LPV.slides && LPV.slides[0], r = sl ? sl.w / sl.h : 16 / 9; lpBox.style.width = Math.min(stg.clientWidth, stg.clientHeight * r) + 'px'; }
  window.addEventListener('resize', function () { if (LPV.on) lpFit(); });
  function lpDraw(revealAll) {
    var sl = LPV.slides[LPV.i]; if (!sl) return;
    lpBox.innerHTML = '';
    SlideRender.render(lpBox, sl.data, { w: sl.w, h: sl.h, media: P.media + 'pres/' + sl.pres + '/', fallback: sl.fallback || null, steps: true, revealAll: !!revealAll });
    if (!revealAll) for (var k = 0; k < LPV.st; k++) if (!SlideRender.stepNext(lpBox)) break;
    if (revealAll) LPV.st = SlideRender.stepInfo(lpBox).cur;
    lpFit(); lpUi(); lpQr();
  }
  function lpQr() { // na 1. slajdu živé prezentace QR kód pro připojení
    var box = $('[data-vp-lp-qr]'); if (!box) return;
    box.hidden = !(LPV.on && LPV.i === 0);
    if (box.hidden || box.dataset.done) return;
    try { var q = qrcode(0, 'M'); q.addData(V.join); q.make(); $('[data-vp-lp-qrcode]').innerHTML = q.createSvgTag({ cellSize: 8, margin: 2, scalable: true }); } catch (e) {}
    $('[data-vp-lp-url]').textContent = String(V.joinBase || V.join).replace(/^https?:\/\//, '').replace(/\/v\/\d+$/, '');
    $('[data-vp-lp-code]').textContent = String(V.code).replace(/(\d{3})(\d{3})/, '$1 $2');
    box.dataset.done = '1';
  }
  function lpUi() {
    $('[data-vp-lp-title]').textContent = LPV.title;
    $('[data-vp-lp-cnt]').textContent = (LPV.i + 1) + ' / ' + (LPV.slides ? LPV.slides.length : '…');
    ['[data-vp-prev]', '[data-vp-prev2]', '[data-vp-next]', '[data-vp-next2]'].forEach(function (q) { var b = $(q); if (b) b.disabled = false; });
    $('[data-vp-pos]').textContent = '🔴 Živá prezentace · slajd ' + (LPV.i + 1) + ' / ' + (LPV.slides ? LPV.slides.length : '…');
  }
  function lpSend() { LPV.lastLocal = Date.now(); pstApi('admin/api/vy/' + V.id + '/livep', { pres: LPV.pres, i: LPV.i, st: LPV.st }).then(function (j) { if (j && j.error) toast(j.error, true); }); }
  function lpLoad(pid, cb) {
    if (lpCache[pid]) return cb(lpCache[pid]);
    pstApi('api/v/' + V.code + '/prezentace/' + pid + '?t=' + Date.now()).then(function (j) { if (j.error) return toast(j.error, true); lpCache[pid] = j; cb(j); });
  }
  function lpEnter(pid, i, stp, send) {
    // nejdřív uložit na server (aby endpoint se slajdy prezentaci povolil), pak načíst a promítnout
    var start = function () {
      lpLoad(pid, function (j) {
        LPV.on = true; LPV.pres = pid; LPV.slides = j.slides; LPV.title = j.title; LPV.i = Math.min(i, j.slides.length - 1); LPV.st = stp;
        lpv.hidden = false; document.body.classList.add('vp-lp-on'); lpBtn.textContent = V.quick ? '⏹ Ukončit prezentaci' : '⏹ Ukončit živou prezentaci'; lpBtn.classList.add('on');
        lpDraw(false);
      });
    };
    if (send) { LPV.lastLocal = Date.now(); pstApi('admin/api/vy/' + V.id + '/livep', { pres: pid, i: i, st: stp }).then(function (j) { if (j.error) return toast(j.error, true); start(); }); }
    else start();
  }
  function lpExit(send) {
    LPV.on = false; lpv.hidden = true; lpQr(); document.body.classList.remove('vp-lp-on'); lpBtn.textContent = '🔴 Živá prezentace'; lpBtn.classList.remove('on');
    if (send) { LPV.lastLocal = Date.now(); pstApi('admin/api/vy/' + V.id + '/livep', { off: 1 }); }
    render();
  }
  function lpStep(dir) {
    if (!LPV.slides) return;
    if (dir > 0) {
      if (SlideRender.stepNext(lpBox)) LPV.st++;
      else if (LPV.i < LPV.slides.length - 1) { LPV.i++; LPV.st = 0; lpDraw(false); }
      else return;
    } else {
      if (SlideRender.stepPrev(lpBox)) LPV.st--;
      else if (LPV.i > 0) { LPV.i--; lpDraw(true); }
      else return;
    }
    lpUi(); lpSend();
  }
  // výběr prezentace
  function lpPick() {
    var list = $('[data-vp-lpick-list]'), q = $('[data-vp-lpick-q]'), G = ['Prezentace k této lekci', 'Z předmětu lekce', 'Ostatní prezentace'];
    var draw = function () {
      var t = q.value.trim().toLowerCase(), h = '', last = -1;
      (V.livePres || []).forEach(function (p) {
        if (t && p.title.toLowerCase().indexOf(t) < 0) return;
        if (p.g !== last) { h += '<h4>' + G[p.g] + '</h4>'; last = p.g; }
        h += '<button type="button" data-pid="' + p.id + '"><b></b><span>' + p.n + ' slajdů</span></button>';
      });
      list.innerHTML = h || '<p>Žádná prezentace neodpovídá hledání.</p>';
      var k = 0, items = (V.livePres || []).filter(function (p) { return !t || p.title.toLowerCase().indexOf(t) >= 0; });
      list.querySelectorAll('button b').forEach(function (b) { b.textContent = items[k++].title; });
    };
    q.value = ''; draw(); q.oninput = draw;
    lpick.hidden = false; setTimeout(function () { q.focus(); }, 30);
  }
  $('[data-vp-lpick-list]').addEventListener('click', function (e) { var b = e.target.closest('[data-pid]'); if (!b) return; lpick.hidden = true; lpEnter(+b.dataset.pid, 0, 0, true); });
  $('[data-vp-lpick-x]').addEventListener('click', function () { lpick.hidden = true; });
  lpick.addEventListener('click', function (e) { if (e.target === lpick) lpick.hidden = true; });
  lpBtn.addEventListener('click', function () {
    if (!LPV.on) return lpPick();
    // rychlá živá prezentace (z tlačítka u prezentace): ukončení = konec celé hodiny
    if (V.quick) { if (confirm('Ukončit živou prezentaci? Studenti se odpojí.')) api('stop', {}).then(function () { poll(); }); return; }
    lpExit(true);
  });
  lpv.addEventListener('click', function (e) { if (e.target.closest('a,button,video,audio,iframe,model-viewer,.sr-hit')) return; lpStep(1); });
  function lpSync(j) { // změna z ovladače nebo z jiného okna
    if (Date.now() - LPV.lastLocal < 2500) return;
    var r = j.livep;
    if (!r) { if (LPV.on) lpExit(false); return; }
    if (!LPV.on || r.pres !== LPV.pres) { lpEnter(r.pres, r.i, r.st, false); return; }
    if (r.i !== LPV.i) { LPV.i = r.i; LPV.st = r.st; lpDraw(false); return; }
    while (LPV.st < r.st && SlideRender.stepNext(lpBox)) LPV.st++;
    lpQr();
    while (LPV.st > r.st && SlideRender.stepPrev(lpBox)) LPV.st--;
    lpUi();
  }

  function fwd() { if (LPV.on) return lpStep(1); var sb = stage.querySelector('.vp-slide'); if (sb && SlideRender.stepNext && SlideRender.stepNext(sb)) return; go(idx + 1); }
  function bwd() { if (LPV.on) return lpStep(-1); var sb = stage.querySelector('.vp-slide'); if (sb && SlideRender.stepPrev && SlideRender.stepPrev(sb)) return; if (idx > 0 && !busy) { backAll = true; go(idx - 1); } }
  function go(i) {
    if (i < 0 || i >= F.length || busy) return;
    var f = F[i], same = cur() && cur().step === f.step;
    idx = i; if (!same) { live = { phase: 'open', revealed: false, show_results: interactive(f) && (STEPS[f.step].data.results || (['poll', 'words', 'cards'].indexOf(f.type) >= 0 ? 'live' : 'manual')) === 'live', results: null }; qrMode = null; }
    render();
    busy = true;
    api('go', { step: f.step, sub: f.sub }).then(function (j) { busy = false; if (j.error) toast(j.error, true); poll(); });
  }
  function set(body) { api('go', body).then(function (j) { if (j.error) return toast(j.error, true); poll(); }); }

  function poll() {
    clearTimeout(timer);
    pstApi('admin/api/vy/' + V.id + '/live?t=' + Date.now()).then(function (j) {
      if (j.ended && LPV.on) { LPV.on = false; lpv.hidden = true; document.body.classList.remove('vp-lp-on'); }
      if (j.ended) { stage.innerHTML = '<div class="vp-empty">⏹ Hodina je ukončená.<div class="vp-empty-act"><a class="btn btn-sun" href="' + location.pathname + '">▶ Spustit hodinu znovu</a><a class="btn btn-ghost" href="' + V.admin + '">Zpět do administrace</a></div><small>Nová hodina dostane nový kód, výsledky té předchozí zůstanou uložené.</small></div>'; qr.hidden = true; bar.hidden = true; ['[data-vp-paused]', '[data-vp-qshow]', '[data-vp-qpanel]'].forEach(function (x) { var n = $(x); if (n) n.hidden = true; }); return; }
      if (!j.error) {
        // krok změněný z ovladače (mobil/tablet vyučujícího) → plátno ho následuje
        if (!busy && j.step && (!cur() || j.step !== cur().step || j.sub !== cur().sub)) {
          for (var k = 0; k < F.length; k++) if (F[k].step === j.step && F[k].sub === j.sub) {
            var same = cur() && cur().step === j.step; idx = k;
            if (!same) { live = { phase: j.phase, revealed: j.revealed, show_results: j.show_results, results: null }; qrMode = null; }
            render(); break;
          }
        }
        var f = cur(), chg = live.phase !== j.phase || live.revealed !== j.revealed || live.show_results !== j.show_results;
        if (f && j.step === f.step) {
          live.phase = j.phase; live.revealed = j.revealed; live.show_results = j.show_results;
          var rk = JSON.stringify(j.results || null);
          if (rk !== live._rk || chg) { live._rk = rk; live.results = j.results || null; drawViz(); }
          if (chg) showQr();
          tools();
        }
      }
      if (!j.error && j.code && j.code !== V.code) { location.reload(); return; } // kód lekce změněn v editoru
      if (!j.error) { qa(j); paused(!!j.paused); lpSync(j); }
      timer = setTimeout(poll, document.hidden ? 5000 : 1500);
    });
  }

  // ── dotazy studentů: panel pro vyučujícího + zobrazení vybrané otázky na plátně
  var qp = $('[data-vp-qpanel]'), qshow = $('[data-vp-qshow]'), qKey = '', lastQ = [], seen = {};
  function qa(j) {
    lastQ = j.questions || [];
    var fresh = lastQ.filter(function (q) { return q.status === 'new' && !seen[q.id]; }).length;
    var nb = $('[data-vp-qn]'); if (nb) { nb.hidden = !fresh || !qp.hidden; nb.textContent = fresh; }
    var k = JSON.stringify([lastQ, j.q_shown]);
    if (k === qKey) return; qKey = k;
    if (!qp.hidden) drawQ();
    var sh = lastQ.filter(function (q) { return q.id === j.q_shown; })[0];
    qshow.hidden = !sh; qshow.innerHTML = '';
    if (sh) {
      var c = el('div', 'vp-qshow-card');
      c.appendChild(el('span', 'vp-kind', '💬 Otázka ze třídy'));
      c.appendChild(el('p', 'vp-qshow-t', sh.text));
      c.appendChild(el('small', '', (sh.nick || 'anonymně') + (sh.votes ? ' · 👍 ' + sh.votes : '')));
      if (sh.answer) { var an = el('div', 'vp-qshow-a'); an.appendChild(el('span', '', '✍️ Odpověď')); an.appendChild(el('p', '', sh.answer)); c.appendChild(an); }
      var x = el('button', 'vp-b', 'Skrýt z plátna'); x.type = 'button'; x.addEventListener('click', function () { qset(sh.id, 'unshow'); });
      c.appendChild(x); qshow.appendChild(c);
    }
  }
  function qset(id, action) { api('qset', { q: id, action: action }).then(function (j) { if (j.error) return toast(j.error, true); qKey = ''; poll(); }); }
  function drawQ() {
    var box = $('[data-vp-qitems]'); box.innerHTML = '';
    lastQ.forEach(function (q) { seen[q.id] = 1; });
    var open = lastQ.filter(function (q) { return q.status === 'new'; }).length;
    var ans = lastQ.filter(function (q) { return q.status === 'answered'; }).length, rej = lastQ.filter(function (q) { return q.status === 'hidden'; }).length;
    $('[data-vp-qcount]').textContent = lastQ.length ? '✓ zodpovězeno ' + ans + ' · ⏳ zbývá ' + open + (rej ? ' · ✗ zamítnuto ' + rej : '') : '';
    if (!lastQ.length) box.appendChild(el('p', 'vp-qempty', 'Zatím žádné otázky. Studenti je posílají tlačítkem „💬 Zeptat se“ na mobilu.'));
    lastQ.forEach(function (q) {
      var it = el('div', 'vp-qi is-' + q.status);
      it.appendChild(el('span', 'vp-qv', '👍 ' + q.votes));
      var t = el('div', 'vp-qi-t'); t.appendChild(el('p', '', q.text)); if (q.answer) t.appendChild(el('p', 'vp-qi-ans', '✍️ ' + q.answer)); t.appendChild(el('small', '', (q.nick || 'anonymně') + ' · ' + q.time + (q.status === 'answered' ? ' · ✓ zodpovězeno' : q.status === 'hidden' ? ' · ✗ zamítnuto' : '')));
      it.appendChild(t);
      var a = el('div', 'vp-qi-a');
      var btn = function (txt, act, title) { var b = el('button', 'vp-b', txt); b.type = 'button'; b.title = title; b.addEventListener('click', function () { qset(q.id, act); }); a.appendChild(b); };
      if (q.status !== 'hidden') btn('📺', 'show', 'Zobrazit na plátně');
      if (q.status === 'new') btn('✓', 'answered', 'Označit jako zodpovězené');
      if (q.status !== 'new') btn('↺', 'new', 'Vrátit mezi nezodpovězené');
      if (q.status !== 'hidden') btn('✗', 'hidden', 'Zamítnout (spolužáci ji neuvidí)');
      it.appendChild(a); box.appendChild(it);
    });
  }
  var isPaused = false;
  function paused(on) {
    isPaused = on; $('[data-vp-paused]').hidden = !on;
    var b = $('[data-vp-pause]'); b.textContent = on ? '▶ Pokračovat' : '⏸ Pozastavit'; b.setAttribute('aria-pressed', on ? 'true' : 'false');
  }
  function togglePause() { api('pause', { on: !isPaused }).then(function (j) { if (j.error) return toast(j.error, true); paused(!isPaused); poll(); }); }
  $('[data-vp-pause]').addEventListener('click', togglePause);
  $('[data-vp-resume]').addEventListener('click', togglePause);
  var qb = $('[data-vp-qa]');
  function toggleQ() { qp.hidden = !qp.hidden; if (!qp.hidden) drawQ(); qKey = ''; poll(); }
  if (qb) qb.addEventListener('click', toggleQ);
  $('[data-vp-qclose]').addEventListener('click', toggleQ);

  $('[data-vp-prev]').addEventListener('click', bwd);
  $('[data-vp-prev2]').addEventListener('click', bwd);
  $('[data-vp-next2]').addEventListener('click', fwd);
  $('[data-vp-next]').addEventListener('click', fwd);
  $('[data-vp-close]').addEventListener('click', function () { set({ phase: live.phase === 'open' ? 'closed' : 'open' }); });
  $('[data-vp-results]').addEventListener('click', function () { set({ show_results: !live.show_results }); });
  $('[data-vp-reveal]').addEventListener('click', function () { set({ revealed: !live.revealed }); });
  $('[data-vp-clear]').addEventListener('click', function () { if (confirm('Smazat všechny odpovědi na tento krok a otevřít ho znovu?')) api('clear', {}).then(function () { poll(); }); });
  $('[data-vp-qrbtn]').addEventListener('click', function () { qrMode = qr.hidden; showQr(); tools(); });
  $('[data-vp-full]').addEventListener('click', full);
  // QR kód s ovladačem pro mobil vyučujícího (studentům neukazovat – vyžaduje přihlášení do administrace)
  $('[data-vp-remote]').addEventListener('click', function () {
    var d = el('div', 'vp-remote-pop'), b = el('div', 'vp-remote-box');
    b.appendChild(el('h2', '', '🎛️ Ovladač na mobil'));
    b.appendChild(el('p', '', 'Naskenujte svým telefonem. Je potřeba být přihlášený do administrace. Studentům tento kód neukazujte.'));
    var q = el('div', 'vp-remote-qr'); try { var qq = qrcode(0, 'M'); qq.addData(V.remote); qq.make(); q.innerHTML = qq.createSvgTag({ cellSize: 6, margin: 2, scalable: true }); } catch (e) {}
    b.appendChild(q); b.appendChild(el('p', 'vp-remote-url', V.remote));
    var x = el('button', 'btn btn-sun', 'Zavřít'); x.type = 'button'; x.addEventListener('click', function () { d.remove(); }); b.appendChild(x);
    d.appendChild(b); d.addEventListener('click', function (e) { if (e.target === d) d.remove(); }); document.body.appendChild(d);
  });
  $('[data-vp-stop]').addEventListener('click', function () { if (confirm('Ukončit hodinu? Studenti se odpojí, výsledky zůstanou uložené v administraci.')) api('stop', {}).then(function () { poll(); }); });
  function full() { if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen().catch(function () {}); }

  // přehled kroků
  var menu = $('[data-vp-menu]');
  $('[data-vp-list]').addEventListener('click', function () {
    if (!menu.hidden) { menu.hidden = true; return; }
    menu.innerHTML = '';
    var lastPart = null;
    F.forEach(function (f, i) {
      var s = STEPS[f.step];
      if (f.parts > 1 && f.part !== lastPart) { var ph = el('button', 'vp-li vp-li-part', 'Část ' + f.part + (f.ptitle ? ' – ' + f.ptitle : '')); ph.type = 'button'; ph.addEventListener('click', function () { menu.hidden = true; go(i); }); menu.appendChild(ph); }
      lastPart = f.part;
      var b = el('button', 'vp-li' + (i === idx ? ' cur' : '') + (f.parts > 1 ? ' in-part' : ''));
      b.type = 'button';
      b.textContent = (f.parts > 1 ? f.part + '.' + f.pi : i + 1) + '. ' + (f.type === 'slide' ? '🖼️ Slajd' : ({ join: '📲 ', text: '📝 ', poll: '📊 ', cards: '🃏 ', quiz: '❓ ', sort: '🗂️ ', words: '☁️ ', reading: '📖 ', rate: '⭐ ' }[f.type] || '') + ((s && (s.title || s.q || (s.data && s.data.title) || (s.data && s.data.text && s.data.text.slice(0, 50)))) || ''));
      b.addEventListener('click', function () { menu.hidden = true; go(i); });
      menu.appendChild(b);
    });
    menu.hidden = false;
    var c = menu.querySelector('.cur'); if (c) c.scrollIntoView({ block: 'center' });
  });

  document.addEventListener('keydown', function (e) {
    if (e.target.closest('input,textarea,select')) return;
    var k = e.key;
    if (k === 'ArrowRight' || k === 'PageDown' || k === ' ') { e.preventDefault(); fwd(); }
    else if (k === 'ArrowLeft' || k === 'PageUp') { e.preventDefault(); bwd(); }
    else if (k === 'q' || k === 'Q') { qrMode = qr.hidden; showQr(); tools(); }
    else if (k === 'f' || k === 'F') full();
    else if ((k === 'o' || k === 'O') && qb && !qb.hidden) toggleQ();
    else if (k === 'r' || k === 'R') { if (!$('[data-vp-reveal]').hidden) set({ revealed: !live.revealed }); }
    else if (k === 'l' || k === 'L') lpBtn.click();
    else if (k === 'Escape') { menu.hidden = true; lpick.hidden = true; }
  });
  // lišta se při promítání schová, když se myš nehýbe
  var idle;
  document.addEventListener('mousemove', function () { document.body.classList.remove('vp-idle'); clearTimeout(idle); idle = setTimeout(function () { if (document.fullscreenElement) document.body.classList.add('vp-idle'); }, 3500); });

  render();
  if (V.livep) lpEnter(V.livep.pres, V.livep.i, V.livep.st, false); // promítání otevřené znovu během živé prezentace
  // plátno a mobily studentů musí ukazovat totéž – při otevření promítání pošleme aktuální krok na server
  if (F[idx] && (F[idx].step !== V.run.step || F[idx].sub !== V.run.sub)) go(idx); else poll();
})();
