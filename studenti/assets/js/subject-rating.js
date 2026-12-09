/* Anonymní hodnocení předmětu: studenti dávají 1–10 hvězdiček a komentář, vyučující vidí souhrn. */
(function () {
  'use strict';
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function when(iso) { var d = new Date(String(iso || '').replace(' ', 'T')); return isNaN(d) ? '' : d.getDate() + '. ' + (d.getMonth() + 1) + '. ' + d.getFullYear(); }
  function num(x, dec) { return x.toFixed(dec).replace('.', ','); }

  /* ---------------- student ---------------- */
  var f = document.querySelector('[data-crt]');
  if (f) {
    var sid = f.dataset.crt, val = f.querySelector('[data-val]'), state = f.querySelector('[data-state]'), btn = f.querySelector('[data-send]');
    var paint = function (n, hover) {
      f.querySelectorAll('.crt-star').forEach(function (l, i) { l.classList.toggle('on', i < n); l.classList.toggle('hov', !!hover && i < n); });
      val.textContent = n ? n + ' / 10' : '–';
    };
    var cur = function () { var c = f.querySelector('[name=stars]:checked'); return c ? +c.value : 0; };
    f.querySelectorAll('.crt-star').forEach(function (l, i) {
      l.addEventListener('mouseenter', function () { paint(i + 1, true); });
      l.addEventListener('mouseleave', function () { paint(cur()); });
    });
    f.addEventListener('change', function (e) { if (e.target.name === 'stars') paint(cur()); });
    pstApi('api/hodnoceni/' + sid).then(function (j) {
      if (!j || !j.mine) return;
      var r = f.querySelector('[name=stars][value="' + j.mine.stars + '"]'); if (r) r.checked = true;
      f.good.value = j.mine.good || ''; f.improve.value = j.mine.improve || '';
      paint(j.mine.stars);
      state.textContent = 'Své hodnocení jste odeslali ' + when(j.mine.at) + '. Můžete ho upravit.';
      btn.textContent = 'Uložit změny';
    });
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!cur()) { toast('Vyberte počet hvězdiček.', true); return; }
      btn.disabled = true;
      pstApi('api/hodnoceni/' + sid, { stars: cur(), good: f.good.value, improve: f.improve.value }).then(function (j) {
        btn.disabled = false;
        if (j.error) { toast(j.error, true); return; }
        toast('Děkujeme za hodnocení!');
        state.textContent = 'Hodnocení uloženo. Můžete ho kdykoli upravit.';
        btn.textContent = 'Uložit změny';
      });
    });
  }

  /* ---------------- vyučující ---------------- */
  var a = document.querySelector('[data-crt-admin]');
  if (a) {
    var asid = a.dataset.crtAdmin, list = a.querySelector('[data-list]'), sum = a.querySelector('[data-sum]');
    var all = [], filt = 'all';
    var render = function () {
      var vis = all.filter(function (r) { return !r.hidden; });
      var n = vis.length, h = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
      vis.forEach(function (r) { h[r.stars]++; });
      var avg = n ? vis.reduce(function (s, r) { return s + r.stars; }, 0) / n : 0;
      var sorted = vis.map(function (r) { return r.stars; }).sort(function (x, y) { return x - y; });
      var med = n ? (n % 2 ? sorted[(n - 1) / 2] : (sorted[n / 2 - 1] + sorted[n / 2]) / 2) : 0;
      var mx = Math.max.apply(null, h.slice(1)) || 1;
      sum.innerHTML = n ? '<div class="crt-big"><b>' + num(avg, 1) + '</b><span>/ 10</span><div class="crt-bstars" aria-hidden="true"><i style="width:' + (avg * 10) + '%"></i></div><small>průměr z ' + n + ' ' + (n === 1 ? 'hodnocení' : 'hodnocení') + ' · medián ' + num(med, med % 1 ? 1 : 0) + '</small></div>' +
        '<div class="crt-hist" role="img" aria-label="Rozložení hodnocení">' + h.slice(1).map(function (c, i) { return '<div class="crt-col" title="' + (i + 1) + ' ★: ' + c + '×"><span class="crt-cnt">' + (c || '') + '</span><i style="height:' + (c / mx * 100) + '%"></i><span class="crt-lbl">' + (i + 1) + '</span></div>'; }).join('') + '</div>'
        : '<div class="cqa-empty">Zatím nikdo předmět nehodnotil.</div>';
      var arr = all.filter(function (r) { return filt === 'all' ? true : filt === 'hidden' ? r.hidden : (r.good || r.improve); });
      list.innerHTML = arr.length ? arr.map(function (r) {
        return '<article class="crt-item' + (r.hidden ? ' is-hidden' : '') + '" data-id="' + r.id + '"><div class="crt-item-h"><span class="crt-s">' + r.stars + ' / 10 <span aria-hidden="true">' + '★'.repeat(r.stars) + '<em>' + '★'.repeat(10 - r.stars) + '</em></span></span><span class="hint">' + when(r.at) + (r.hidden ? ' · skryto' : '') + '</span>' +
          '<span class="crt-act"><button type="button" class="btn btn-ghost btn-sm" data-hide>' + (r.hidden ? 'Zobrazit' : 'Skrýt') + '</button><button type="button" class="btn btn-ghost btn-sm" data-del style="color:var(--danger)">Smazat</button></span></div>' +
          (r.good ? '<p class="crt-t"><b>👍 Líbilo se:</b> ' + esc(r.good) + '</p>' : '') + (r.improve ? '<p class="crt-t"><b>🔧 Zlepšit:</b> ' + esc(r.improve) + '</p>' : '') + '</article>';
      }).join('') : (all.length ? '<div class="cqa-empty">Nic tu není.</div>' : '');
      a.querySelectorAll('[data-f]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.f === filt ? 'true' : 'false'); });
    };
    var call = function (act, data) { return pstApi('admin/api/rating/' + asid + '/' + act, data).then(function (j) { if (j.error) { toast(j.error, true); return; } all = j.ratings || []; render(); }); };
    a.querySelector('[data-filter]').addEventListener('click', function (e) { var b = e.target.closest('[data-f]'); if (b) { filt = b.dataset.f; render(); } });
    list.addEventListener('click', function (e) {
      var it = e.target.closest('[data-id]'); if (!it) return;
      var id = +it.dataset.id, r = all.filter(function (x) { return x.id === id; })[0];
      if (e.target.closest('[data-hide]')) call('hide', { id: id, hidden: !r.hidden });
      if (e.target.closest('[data-del]') && confirm('Hodnocení trvale smazat?')) call('delete', { id: id });
    });
    a.querySelector('[data-clear]').addEventListener('click', function () {
      if (!all.length) return toast('Žádná hodnocení tu nejsou.');
      if (confirm('Smazat všechna hodnocení předmětu (' + all.length + ')? Doporučujeme je nejdřív exportovat do CSV.')) call('clear', {});
    });
    a.querySelector('[data-csv]').addEventListener('click', function () {
      var q = function (t) { return '"' + String(t == null ? '' : t).replace(/"/g, '""') + '"'; };
      var csv = '﻿' + ['Datum;Hvězdičky;Líbilo se;Zlepšit;Skryto'].concat(all.map(function (r) { return [q(r.at), r.stars, q(r.good), q(r.improve), r.hidden ? 'ano' : ''].join(';'); })).join('\r\n');
      var link = document.createElement('a');
      link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
      link.download = 'hodnoceni-' + (a.dataset.name || 'predmet').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-') + '.csv';
      document.body.appendChild(link); link.click(); link.remove();
    });
    call('list', null);
  }
})();
