/* Výuka v učebně – ovladač na mobilu/tabletu vyučujícího: přepíná kroky na plátně, otevírá/uzavírá odpovídání, ukazuje výsledky. */
(function () {
  'use strict';
  var V = window.VR, root = document.querySelector('[data-vr]');
  if (!V || !root || !root.querySelector('[data-vr-now]')) return;
  var F = V.frames, STEPS = {}, live = null, timer = null;
  var KIND = { join: '📲 Úvodní QR', text: '📝 Text', slide: '🖼️ Slajd', poll: '📊 Hlasování', cards: '🃏 Výběr z karet', quiz: '❓ Kvíz', sort: '🗂️ Třídění', words: '☁️ Slovní mrak', reading: '📖 Otázky k textu', rate: '⭐ Hodnocení hodiny' };
  V.steps.forEach(function (s) { STEPS[s.id] = s; });
  function $(s) { return root.querySelector(s); }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function api(act, body) { return pstApi('admin/api/vy/' + V.id + '/' + act, body); }
  function idx() { if (!live) return -1; for (var i = 0; i < F.length; i++) if (F[i].step === live.step && F[i].sub === live.sub) return i; return -1; }
  function label(f, i) { var s = STEPS[f.step], t = s ? (s.title || s.q || (s.data && s.data.text ? String(s.data.text).replace(/\s+/g, ' ').slice(0, 50) : '')) : ''; return (i + 1) + '. ' + KIND[f.type] + (t ? ' – ' + t : ''); }
  function go(i) { if (i < 0 || i >= F.length) return; api('go', { step: F[i].step, sub: F[i].sub }).then(function (j) { if (j.error) toast(j.error, true); poll(); }); }
  function set(b) { api('go', b).then(function (j) { if (j.error) toast(j.error, true); poll(); }); }

  function draw() {
    var i = idx(), f = F[i];
    $('[data-vr-now]').innerHTML = '';
    var now = $('[data-vr-now]');
    if (live && live.livep) { // živá prezentace: šipky posouvají její slajdy a kroky
      now.innerHTML = '';
      now.appendChild(el('div', 'vr-pos', '🔴 Živá prezentace'));
      now.appendChild(el('h2', '', 'Slajd ' + (live.livep.i + 1) + (live.livep.st ? ' · krok ' + live.livep.st : '')));
      var off = el('button', 'btn btn-ghost btn-sm', '⏹ Ukončit živou prezentaci'); off.type = 'button';
      off.addEventListener('click', function () { api('livep', { off: 1 }).then(function () { poll(); }); });
      now.appendChild(off);
      $('[data-vr-ctl]').hidden = true; $('[data-vr-prev]').disabled = false; $('[data-vr-next]').disabled = false;
      return;
    }
    now.appendChild(el('div', 'vr-pos', f ? (f.parts > 1 ? 'Část ' + f.part + ' z ' + f.parts + (f.ptitle ? ' – ' + f.ptitle : '') + (f.pn > 1 ? ' · prvek ' + f.pi + '/' + f.pn : '') : 'Krok ' + (i + 1) + ' z ' + F.length) : 'Začátek hodiny'));
    now.appendChild(el('h2', '', f ? label(f, i).replace(/^\d+\. /, '') : '—'));
    if (F[i + 1]) now.appendChild(el('p', 'vr-next', 'Další: ' + label(F[i + 1], i + 1).replace(/^\d+\. /, '')));
    var act = f && f.type !== 'slide' && f.type !== 'join' && f.type !== 'text' && f.type !== 'wall' && f.type !== 'draw', s = act ? STEPS[f.step] : null;
    $('[data-vr-ctl]').hidden = !act;
    if (act) {
      $('[data-vr-close]').textContent = live.phase === 'open' ? '🔒 Uzavřít odpovídání' : '🔓 Znovu otevřít';
      $('[data-vr-results]').setAttribute('aria-pressed', live.show_results ? 'true' : 'false');
      $('[data-vr-reveal]').hidden = ['quiz', 'sort', 'reading'].indexOf(s.type) < 0;
      $('[data-vr-reveal]').setAttribute('aria-pressed', live.revealed ? 'true' : 'false');
      now.appendChild(el('p', 'vr-n', '👥 ' + (live.results ? live.results.n : 0) + ' odpovědí · odpovídání ' + (live.phase === 'open' && !live.revealed ? 'otevřené' : 'uzavřené')));
    }
    var v = $('[data-vr-viz]'); v.innerHTML = '';
    if (act && window.VyViz) VyViz.render(v, s, live.results, { revealed: live.revealed, showResults: true });
    var pb = $('[data-vr-pause]'); pb.textContent = live.paused ? '▶ Pokračovat v hodině' : '⏸ Pozastavit hodinu'; pb.setAttribute('aria-pressed', live.paused ? 'true' : 'false');
    $('[data-vr-prev]').disabled = i <= 0; $('[data-vr-next]').disabled = i >= F.length - 1;
    var list = $('[data-vr-list]'); list.innerHTML = '';
    // slajdy jednoho kroku jako jedna položka (s rozsahem), aktivity zvlášť
    var lastPart = null;
    F.forEach(function (fr, k) {
      if (fr.parts > 1 && fr.part !== lastPart) { lastPart = fr.part; var ph = el('button', 'vr-li vr-li-part', '▸ Část ' + fr.part + (fr.ptitle ? ' – ' + fr.ptitle : '')); ph.type = 'button'; ph.title = 'Přejít na začátek části'; ph.addEventListener('click', function () { go(k); }); list.appendChild(ph); }
      if (fr.type === 'slide' && k > 0 && F[k - 1].step === fr.step) return;
      var n = 0; while (F[k + n] && F[k + n].step === fr.step) n++;
      var cur = i >= k && i < k + n;
      var t = fr.type === 'slide' ? (k + 1) + (n > 1 ? '–' + (k + n) : '') + '. 🖼️ ' + (n > 1 ? n + ' slajdů' : 'Slajd') + (cur && n > 1 ? ' (teď ' + (i - k + 1) + '.)' : '') : label(fr, k);
      var b = el('button', 'vr-li' + (cur ? ' cur' : ''), t); b.type = 'button'; b.addEventListener('click', function () { go(k); }); list.appendChild(b);
    });
  }
  function drawQ(j) {
    var box = $('[data-vr-qitems]'); if (!box) return;
    var qs = j.questions || [], open = qs.filter(function (q) { return q.status === 'new'; }).length;
    var ans = qs.filter(function (q) { return q.status === 'answered'; }).length, rej = qs.filter(function (q) { return q.status === 'hidden'; }).length;
    $('[data-vr-qn]').textContent = qs.length ? '· zbývá ' + open + ' · zodpovězeno ' + ans + (rej ? ' · zamítnuto ' + rej : '') : '';
    box.innerHTML = '';
    if (!qs.length) box.appendChild(el('p', 'hint', 'Zatím žádné otázky.'));
    qs.forEach(function (q) {
      var it = el('div', 'vr-qi is-' + q.status + (q.id === j.q_shown ? ' shown' : ''));
      it.appendChild(el('p', '', '👍 ' + q.votes + ' · ' + q.text));
      if (q.answer) it.appendChild(el('p', 'vr-ans', '✍️ ' + q.answer));
      it.appendChild(el('small', '', (q.nick || 'anonymně') + ' · ' + q.time + (q.status === 'answered' ? ' · ✓ zodpovězeno' : q.status === 'hidden' ? ' · ✗ zamítnuto' : '') + (q.id === j.q_shown ? ' · 📺 na plátně' : '')));
      var a = el('div', 'vr-qa-a');
      var btn = function (txt, act) { var b = el('button', 'btn btn-ghost btn-sm', txt); b.type = 'button'; b.addEventListener('click', function () { api('qset', { q: q.id, action: act }).then(function (r) { if (r.error) toast(r.error, true); poll(); }); }); a.appendChild(b); };
      if (q.id === j.q_shown) btn('Skrýt z plátna', 'unshow'); else if (q.status !== 'hidden') btn('📺 Na plátno', 'show');
      if (q.status === 'new') btn('✓ Zodpovězeno', 'answered'); else btn('↺ Vrátit', 'new');
      if (q.status !== 'hidden') btn('✗ Zamítnout', 'hidden');
      var rb = el('button', 'btn btn-ghost btn-sm', q.answer ? '✍️ Upravit odpověď' : '✍️ Odpovědět'); rb.type = 'button'; rb.addEventListener('click', function () { var t = prompt('Odpověď na otázku:\n' + q.text, q.answer || ''); if (t === null) return; api('qset', { q: q.id, action: 'reply', text: t }).then(function (r) { if (r.error) toast(r.error, true); poll(); }); }); a.appendChild(rb);
      it.appendChild(a); box.appendChild(it);
    });
  }
  var lastKey = '';
  function poll() {
    clearTimeout(timer);
    pstApi('admin/api/vy/' + V.id + '/live?t=' + Date.now()).then(function (j) {
      if (j.ended) { root.innerHTML = '<div class="vy-wait"><div class="vy-big">⏹</div><h2>Hodina skončila</h2><button class="btn btn-sun" type="button" data-vr-start>▶ Spustit hodinu znovu</button></div>'; root.querySelector('[data-vr-start]').addEventListener('click', function () { api('start', {}).then(function () { location.reload(); }); }); return; }
      if (!j.error) { live = j; var k = JSON.stringify(j); if (k !== lastKey) { lastKey = k; draw(); drawQ(j); } }
      timer = setTimeout(poll, document.hidden ? 5000 : 1500);
    });
  }
  $('[data-vr-pause]').addEventListener('click', function () { api('pause', { on: !(live && live.paused) }).then(function (j) { if (j.error) toast(j.error, true); poll(); }); });
  function lpMove(d) { api('livep', { dir: d }).then(function (j) { if (j.error) toast(j.error, true); poll(); }); }
  $('[data-vr-prev]').addEventListener('click', function () { if (live && live.livep) return lpMove(-1); go(idx() - 1); });
  $('[data-vr-next]').addEventListener('click', function () { if (live && live.livep) return lpMove(1); go(idx() + 1); });
  $('[data-vr-close]').addEventListener('click', function () { set({ phase: live.phase === 'open' ? 'closed' : 'open' }); });
  $('[data-vr-results]').addEventListener('click', function () { set({ show_results: !live.show_results }); });
  $('[data-vr-reveal]').addEventListener('click', function () { set({ revealed: !live.revealed }); });
  $('[data-vr-clear]').addEventListener('click', function () { if (confirm('Smazat odpovědi na tento krok?')) api('clear', {}).then(poll); });
  poll();
})();
