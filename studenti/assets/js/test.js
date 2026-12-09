/* Cvičný test: vyhodnocení na serveru, okamžitá zpětná vazba. */
(function () {
  'use strict';
  var f = document.querySelector('[data-quiz]');
  if (!f) return;
  var tid = f.dataset.quiz;

  // ── třídicí otázky: přetažení i ťuknutí (mobil)
  f.querySelectorAll('[data-sortq]').forEach(function (sq) {
    var picked = null;
    function place(item, zone) {
      var box = zone.dataset.zone === '-1' ? zone : zone.querySelector('.sz-items');
      box.appendChild(item); item.classList.remove('picked'); picked = null; sq.classList.remove('picking');
      var pool = sq.querySelector('.sort-pool'); pool.classList.toggle('is-empty', !pool.querySelector('.sort-item'));
    }
    sq.addEventListener('click', function (e) {
      if (sq.classList.contains('done')) return;
      var it = e.target.closest('.sort-item');
      if (it) {
        e.preventDefault();
        if (picked === it) { it.classList.remove('picked'); picked = null; sq.classList.remove('picking'); return; }
        if (picked) picked.classList.remove('picked');
        picked = it; it.classList.add('picked'); sq.classList.add('picking'); return;
      }
      var z = e.target.closest('[data-zone]');
      if (z && picked) place(picked, z);
    });
    sq.addEventListener('dragstart', function (e) { var it = e.target.closest('.sort-item'); if (!it || sq.classList.contains('done')) return; picked = it; e.dataTransfer.setData('text/plain', it.dataset.a); e.dataTransfer.effectAllowed = 'move'; it.classList.add('dragging'); });
    sq.addEventListener('dragend', function (e) { var it = e.target.closest('.sort-item'); if (it) it.classList.remove('dragging'); sq.querySelectorAll('.over').forEach(function (x) { x.classList.remove('over'); }); });
    sq.querySelectorAll('[data-zone]').forEach(function (z) {
      z.addEventListener('dragover', function (e) { e.preventDefault(); z.classList.add('over'); });
      z.addEventListener('dragleave', function () { z.classList.remove('over'); });
      z.addEventListener('drop', function (e) { e.preventDefault(); z.classList.remove('over'); var it = sq.querySelector('.sort-item[data-a="' + e.dataTransfer.getData('text/plain') + '"]') || picked; if (it) place(it, z); });
    });
  });
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    var answers = {}, asked = [], missing = 0;
    f.querySelectorAll('[data-q]').forEach(function (q) {
      var id = q.dataset.q; asked.push(+id);
      if (q.dataset.type === 'sort') {
        var m = {}; q.querySelectorAll('.sort-zone .sort-item').forEach(function (it) { m[it.dataset.a] = +it.closest('.sort-zone').dataset.zone; });
        if (Object.keys(m).length) answers[id] = m;
        if (q.querySelector('.sort-pool .sort-item')) missing++;
      } else if (q.dataset.type === 'text' || q.dataset.type === 'ai') { var v = q.querySelector('input, textarea').value.trim(); if (v) answers[id] = v; else missing++; }
      else { var ch = Array.prototype.map.call(q.querySelectorAll('input:checked'), function (i) { return +i.value; }); if (ch.length) answers[id] = ch; else missing++; }
    });
    if (missing && !confirm('Nezodpověděli jste ' + missing + ' otázek. Vyhodnotit i tak?')) return;
    var btn = f.querySelector('[type=submit]'); btn.disabled = true;
    if (f.querySelector('[data-type=ai]')) { btn.dataset.t = btn.textContent; btn.textContent = 'Vyhodnocuji… (AI čte vaše odpovědi)'; }
    pstApi('api/test/' + tid, { answers: answers, asked: asked }).then(function (j) {
      if (btn.dataset.t) btn.textContent = btn.dataset.t;
      if (j.error) { btn.disabled = false; toast(j.error, true); return; }
      f.querySelectorAll('[data-q]').forEach(function (q) {
        var r = j.results[q.dataset.q]; if (!r) return;
        q.querySelectorAll('input, textarea').forEach(function (i) { i.disabled = true; });
        if (Array.isArray(r.correct)) q.querySelectorAll('label[data-a]').forEach(function (l) {
          var good = r.correct.indexOf(+l.dataset.a) >= 0, picked = l.querySelector('input').checked;
          if (good) l.classList.add('ok'); else if (picked) l.classList.add('bad');
        });
        if (q.dataset.type === 'text' || q.dataset.type === 'ai') q.querySelector('input, textarea').classList.add(r.ok ? 'ok' : 'bad');
        if (q.dataset.type === 'sort') {
          var sq = q.querySelector('[data-sortq]'); sq.classList.add('done');
          sq.querySelectorAll('.sort-item').forEach(function (it) {
            var want = r.correct[it.dataset.a], z = it.closest('.sort-zone'), have = z ? +z.dataset.zone : -1;
            it.setAttribute('draggable', 'false');
            it.classList.add(have === want ? 'ok' : 'bad');
            if (have !== want) { var hint = document.createElement('small'); var zn = sq.querySelector('.sort-zone[data-zone="' + want + '"] b'); hint.textContent = '→ patří do: ' + (zn ? zn.textContent : '?'); it.appendChild(hint); }
          });
        }
        var ex = document.createElement('div'); ex.className = 'expl';
        var head = document.createElement('b'); head.textContent = r.ok ? '✓ Správně. ' : '✗ Špatně. '; ex.appendChild(head);
        if (r.text && !r.ok) { ex.appendChild(document.createTextNode('Správná odpověď: ')); var ans = document.createElement('b'); ans.textContent = r.text; ex.appendChild(ans); ex.appendChild(document.createTextNode('. ')); }
        if (r.feedback) { var fb = document.createElement('span'); fb.className = 'ai-fb'; fb.textContent = (r.aiScore != null || q.dataset.type === 'ai' ? '✨ ' : '') + r.feedback + ' '; ex.appendChild(fb); }
        if (r.model) { var md = document.createElement('div'); md.className = 'ai-model'; var mb = document.createElement('b'); mb.textContent = 'Vzorová odpověď: '; md.appendChild(mb); md.appendChild(document.createTextNode(r.model)); ex.appendChild(md); }
        if (r.explanation) ex.appendChild(document.createTextNode(r.explanation));
        if (r.slide && f.dataset.pres) { var a = document.createElement('a'); a.href = PST.base + '/p/' + f.dataset.slug + '/prezentace/' + f.dataset.pres + '#' + r.slide; a.textContent = ' Zopakovat na slajdu ' + r.slide + ' ›'; a.style.fontWeight = '700'; ex.appendChild(a); }
        q.appendChild(ex);
      });
      var pct = j.total ? Math.round(j.score / j.total * 100) : 0;
      var res = f.querySelector('[data-result]');
      res.innerHTML = '<div class="score"><b>' + pct + ' %</b>' + j.score + ' z ' + j.total + ' správně · ' + (pct >= 90 ? 'Výborně! 🎉' : pct >= 70 ? 'Dobrá práce.' : pct >= 50 ? 'Ještě to chce zopakovat.' : 'Projděte si prezentaci a zkuste to znovu.') + '</div>';
      res.scrollIntoView({ behavior: 'smooth', block: 'center' });
      btn.hidden = true; f.querySelector('[data-again]').hidden = false;
      try { var k = 'pst-test-' + tid, best = JSON.parse(localStorage.getItem(k) || 'null'); if (!best || pct > best.pct) localStorage.setItem(k, JSON.stringify({ pct: pct, at: Date.now() })); } catch (er) {}
    });
  });
})();
