/* Výuka v učebně – vizualizace výsledků aktivit (promítání i přehled výsledků v administraci). */
(function (global) {
  'use strict';
  var COLORS = ['#2F6FDE', '#E8743B', '#19A979', '#9B59D0', '#E04F5F', '#13A4B4', '#C9A100', '#6A7B95', '#D95FA6', '#4C8C2B'];
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function pct(n, t) { return t ? Math.round(n / t * 100) : 0; }
  function media() { return (global.PST && global.PST.media) || ''; }

  /**
   * s = krok (type, q, image, options/items/groups/questions … včetně správných odpovědí v s.data)
   * r = výsledky z API, opt.revealed = ukázat správné odpovědi, opt.showResults = ukázat rozložení
   */
  function render(box, s, r, opt) {
    opt = opt || {}; r = r || { n: 0 };
    box.innerHTML = '';
    var d = s.data || s, show = opt.showResults !== false, rev = !!opt.revealed;
    var mine = opt.mine || null;
    if (s.type === 'cards') cards(box, d, r, show, mine);
    else if (s.type === 'poll' || s.type === 'quiz') bars(box, d, r, show, rev && s.type === 'quiz', mine);
    else if (s.type === 'sort') sorts(box, d, r, show, rev);
    else if (s.type === 'words') cloud(box, r, show, mine);
    else if (s.type === 'reading') reading(box, d, r, show, rev);
    else if (s.type === 'rate') rate(box, r, show, mine, !!opt.texts);
  }

  // hodnocení hodiny: průměr, hvězdičky, rozložení 1–10, komentáře (komentáře jen ve výsledcích pro vyučujícího)
  function rate(box, r, show, mine, texts) {
    var w = el('div', 'vz-rate');
    if (!show) { w.appendChild(el('p', 'vz-empty', 'Výsledky hodnocení jsou skryté.')); box.appendChild(w); return; }
    var h = r.hist || [0, 0, 0, 0, 0, 0, 0, 0, 0, 0], n = h.reduce(function (a, b) { return a + b; }, 0);
    if (!n) { w.appendChild(el('p', 'vz-empty', 'Čekáme na první hodnocení…')); box.appendChild(w); return; }
    var top = el('div', 'vz-rate-top');
    var big = el('div', 'vz-rate-avg'); big.appendChild(el('b', '', String(r.avg).replace('.', ','))); big.appendChild(el('span', '', '/ 10'));
    var bar = el('div', 'vz-rate-stars'); var fill = el('i'); fill.style.width = (r.avg * 10) + '%'; bar.appendChild(fill); big.appendChild(bar);
    big.appendChild(el('small', '', n + ' ' + (n === 1 ? 'hodnocení' : 'hodnocení')));
    top.appendChild(big);
    var mx = Math.max.apply(null, h.concat([1])), hist = el('div', 'vz-rate-hist');
    h.forEach(function (c, i) {
      var col = el('div', 'vz-rate-col' + (mine && mine.s === i + 1 ? ' is-mine' : ''));
      col.appendChild(el('span', 'c', c ? String(c) : ''));
      var b = el('i'); b.style.height = (c / mx * 100) + '%'; col.appendChild(b);
      col.appendChild(el('span', 'l', String(i + 1)));
      hist.appendChild(col);
    });
    top.appendChild(hist);
    w.appendChild(top);
    if (texts && r.texts && r.texts.length) {
      var ul = el('div', 'vz-rate-texts');
      r.texts.forEach(function (t) { var it = el('div', 'vz-rate-t'); it.appendChild(el('b', '', '★ ' + t.s)); it.appendChild(el('span', '', t.t)); ul.appendChild(it); });
      w.appendChild(ul);
    }
    box.appendChild(w);
  }

  function bars(box, d, r, show, rev, mine) {
    var chart = d.chart || (d.layout === 'row' ? 'columns' : 'bars');
    if (chart === 'donut' || chart === 'pie') return round(box, d, r, show, rev, mine, chart);
    var tot = Math.max(1, r.n), max = Math.max.apply(null, (r.counts || [0]).concat([1]));
    var lay = chart === 'columns' || chart === 'histogram' ? 'row' : 'list';
    var w = el('div', 'vz-bars lay-' + lay + (chart === 'histogram' ? ' vz-hist' : '') + (d.options.some(function (o) { return o.image; }) ? ' has-img' : ''));
    if (lay === 'row') w.style.setProperty('--n', d.options.length);
    d.options.forEach(function (o, i) {
      var c = (r.counts || [])[i] || 0, row = el('div', 'vz-bar');
      if (rev) row.classList.add(o.correct ? 'ok' : 'dim');
      var isMine = mine && mine.map(Number).indexOf(i) >= 0;
      if (isMine) row.classList.add('mine');
      var lab = el('div', 'vz-lab');
      lab.appendChild(el('b', 'vz-letter', String.fromCharCode(65 + i)));
      if (o.image) { var im = el('img'); im.src = media() + o.image; im.alt = ''; lab.appendChild(im); }
      lab.appendChild(el('span', '', o.text || ''));
      if (rev && o.correct) lab.appendChild(el('span', 'vz-check', '✓'));
      if (isMine) lab.appendChild(el('span', 'vz-mine', 'vaše volba'));
      row.appendChild(lab);
      var tr = el('div', 'vz-track'), fill = el('div', 'vz-fill');
      fill.style.width = show ? (c / max * 100) + '%' : '0%';
      fill.style.setProperty('--h', show ? Math.max(1, c / max * 100) + '%' : '1%');
      fill.style.background = rev ? (o.correct ? '#19A979' : '#B7C2D3') : COLORS[i % COLORS.length];
      tr.appendChild(fill); row.appendChild(tr);
      row.appendChild(el('span', 'vz-num', show ? c + ' · ' + pct(c, tot) + ' %' : ''));
      w.appendChild(row);
    });
    box.appendChild(w);
    if (rev && r.n) box.appendChild(el('p', 'vz-sum', 'Správně odpovědělo ' + (r.ok || 0) + ' z ' + r.n + ' (' + pct(r.ok || 0, r.n) + ' %)'));
  }

  // kruhový (prstenec) a koláčový graf + legenda
  function round(box, d, r, show, rev, mine, kind) {
    var counts = r.counts || [], tot = counts.reduce(function (a, b) { return a + b; }, 0);
    var w = el('div', 'vz-round vz-' + kind), ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg'); svg.setAttribute('viewBox', '-1.1 -1.1 2.2 2.2'); svg.setAttribute('class', 'vz-round-svg'); svg.setAttribute('role', 'img');
    var inner = kind === 'donut' ? 0.58 : 0, a0 = -Math.PI / 2;
    var color = function (o, i) { return rev ? (o.correct ? '#19A979' : '#B7C2D3') : COLORS[i % COLORS.length]; };
    if (!show || !tot) {
      var c0 = document.createElementNS(ns, 'circle'); c0.setAttribute('r', kind === 'donut' ? 0.79 : 1); c0.setAttribute('fill', kind === 'donut' ? 'none' : 'rgba(15,39,71,.08)');
      if (kind === 'donut') { c0.setAttribute('stroke', 'rgba(15,39,71,.08)'); c0.setAttribute('stroke-width', 0.42); }
      svg.appendChild(c0);
    } else d.options.forEach(function (o, i) {
      var c = counts[i] || 0; if (!c) return;
      var a1 = a0 + c / tot * Math.PI * 2, p = document.createElementNS(ns, 'path'), big = a1 - a0 > Math.PI ? 1 : 0;
      var P = function (rr, a) { return (rr * Math.cos(a)).toFixed(4) + ' ' + (rr * Math.sin(a)).toFixed(4); };
      var dd;
      if (c === tot) dd = 'M' + P(1, -Math.PI / 2) + ' A1 1 0 1 1 ' + P(1, Math.PI * 1.5 - 0.0001) + (inner ? ' L' + P(inner, Math.PI * 1.5 - 0.0001) + ' A' + inner + ' ' + inner + ' 0 1 0 ' + P(inner, -Math.PI / 2) + ' Z' : ' L0 0 Z');
      else dd = 'M' + P(1, a0) + ' A1 1 0 ' + big + ' 1 ' + P(1, a1) + (inner ? ' L' + P(inner, a1) + ' A' + inner + ' ' + inner + ' 0 ' + big + ' 0 ' + P(inner, a0) + ' Z' : ' L0 0 Z');
      p.setAttribute('d', dd); p.setAttribute('fill', color(o, i)); p.setAttribute('stroke', '#fff'); p.setAttribute('stroke-width', '0.02');
      var t = document.createElementNS(ns, 'title'); t.textContent = String.fromCharCode(65 + i) + ': ' + c + ' (' + pct(c, tot) + ' %)'; p.appendChild(t);
      if (mine && mine.map(Number).indexOf(i) >= 0) p.setAttribute('class', 'vz-slice-mine');
      svg.appendChild(p);
      var am = (a0 + a1) / 2, rl = inner ? (1 + inner) / 2 : 0.62;
      if (c / tot >= 0.07) { var tx = document.createElementNS(ns, 'text'); tx.setAttribute('x', (rl * Math.cos(am)).toFixed(3)); tx.setAttribute('y', (rl * Math.sin(am)).toFixed(3)); tx.setAttribute('class', 'vz-slice-t'); tx.textContent = pct(c, tot) + '%'; svg.appendChild(tx); }
      a0 = a1;
    });
    if (kind === 'donut') { var ct = document.createElementNS(ns, 'text'); ct.setAttribute('x', 0); ct.setAttribute('y', 0); ct.setAttribute('class', 'vz-donut-n'); ct.textContent = r.n || 0; svg.appendChild(ct); }
    w.appendChild(svg);
    var leg = el('div', 'vz-round-leg');
    d.options.forEach(function (o, i) {
      var c = counts[i] || 0, row = el('div', 'vz-leg-i');
      if (rev) row.classList.add(o.correct ? 'ok' : 'dim');
      var sw = el('i'); sw.style.background = color(o, i); row.appendChild(sw);
      row.appendChild(el('b', 'vz-letter', String.fromCharCode(65 + i)));
      if (o.image) { var im = el('img'); im.src = media() + o.image; im.alt = ''; row.appendChild(im); }
      row.appendChild(el('span', 'vz-leg-t', o.text || ''));
      if (rev && o.correct) row.appendChild(el('span', 'vz-check', '✓'));
      if (mine && mine.map(Number).indexOf(i) >= 0) row.appendChild(el('span', 'vz-mine', 'vaše volba'));
      row.appendChild(el('span', 'vz-num', show ? c + ' · ' + pct(c, Math.max(1, tot)) + ' %' : ''));
      leg.appendChild(row);
    });
    w.appendChild(leg);
    box.appendChild(w);
    if (rev && r.n) box.appendChild(el('p', 'vz-sum', 'Správně odpovědělo ' + (r.ok || 0) + ' z ' + r.n + ' (' + pct(r.ok || 0, r.n) + ' %)'));
  }

  // výběr z karet: karty seřazené podle počtu výběrů, u každé počet a proužek
  function cards(box, d, r, show, mine) {
    var tot = Math.max(1, r.n), counts = r.counts || [], max = Math.max.apply(null, counts.concat([1]));
    var order = d.options.map(function (o, i) { return i; });
    if (show) order.sort(function (a, b) { return (counts[b] || 0) - (counts[a] || 0) || a - b; });
    var g = el('div', 'vz-cards');
    order.forEach(function (i, rank) {
      var o = d.options[i], c = counts[i] || 0, card = el('div', 'vz-card');
      if (show && c === max && c > 0) card.classList.add('is-top');
      if (show && !c) card.classList.add('zero');
      if (mine && mine.map(Number).indexOf(i) >= 0) { card.classList.add('mine'); card.appendChild(el('span', 'vz-mine', 'vaše volba')); }
      if (o.image) { var im = el('img'); im.src = media() + o.image; im.alt = ''; card.appendChild(im); }
      if (o.text) card.appendChild(el('div', 'vz-card-t', o.text));
      if (show) {
        var meta = el('div', 'vz-card-m');
        meta.appendChild(el('b', '', String(c)));
        meta.appendChild(el('span', '', pct(c, tot) + ' %'));
        card.appendChild(meta);
        var tr = el('div', 'vz-card-bar'), f = el('i'); f.style.width = (c / max * 100) + '%'; f.style.background = COLORS[i % COLORS.length]; tr.appendChild(f); card.appendChild(tr);
      }
      g.appendChild(card);
    });
    box.appendChild(g);
  }

  function sorts(box, d, r, show, rev) {
    var leg = el('div', 'vz-legend');
    d.groups.forEach(function (g, gi) { var x = el('span', ''); var sw = el('i'); sw.style.background = COLORS[gi]; x.appendChild(sw); x.appendChild(document.createTextNode(g)); leg.appendChild(x); });
    box.appendChild(leg);
    var w = el('div', 'vz-sort');
    d.items.forEach(function (it, i) {
      var per = (r.items || [])[i] || [], tot = per.reduce(function (a, b) { return a + b; }, 0);
      var row = el('div', 'vz-srow'), lab = el('div', 'vz-lab');
      if (it.image) { var im = el('img'); im.src = media() + it.image; im.alt = ''; lab.appendChild(im); }
      lab.appendChild(el('span', '', it.text || ''));
      if (rev) { var tag = el('span', 'vz-tag', '→ ' + d.groups[it.group]); tag.style.background = COLORS[it.group]; lab.appendChild(tag); }
      row.appendChild(lab);
      var tr = el('div', 'vz-stack');
      if (show && tot) d.groups.forEach(function (g, gi) {
        var n = per[gi] || 0; if (!n) return;
        var seg = el('div', 'vz-seg', pct(n, tot) + ' %'); seg.style.width = pct(n, tot) + '%'; seg.style.background = COLORS[gi];
        if (rev && gi !== it.group) seg.classList.add('dim');
        seg.title = g + ': ' + n; tr.appendChild(seg);
      });
      row.appendChild(tr);
      row.appendChild(el('span', 'vz-num', rev && tot ? pct(per[it.group] || 0, tot) + ' % správně' : (show ? tot + '×' : '')));
      w.appendChild(row);
    });
    box.appendChild(w);
    if (rev && r.n) box.appendChild(el('p', 'vz-sum', 'Vše správně zařadilo ' + (r.ok || 0) + ' z ' + r.n + ' studentů'));
  }

  function cloud(box, r, show, mine) {
    var mw = (mine || []).map(function (x) { return String(x).toLowerCase().trim(); });
    var c = el('div', 'vz-cloud');
    var words = (show && r.words) || [];
    if (!words.length) c.appendChild(el('p', 'vz-empty', show ? 'Čekáme na první odpovědi…' : 'Odpovědi jsou skryté.'));
    var mx = Math.max.apply(null, words.map(function (w) { return w.n; }).concat([1]));
    words.forEach(function (w, i) {
      var x = el('span', 'vz-word', w.t);
      x.style.fontSize = (1 + 2.6 * Math.sqrt(w.n / mx)).toFixed(2) + 'em';
      x.style.color = COLORS[i % COLORS.length];
      if (w.n > 1) x.title = w.n + '×';
      if (mw.indexOf(String(w.t).toLowerCase().trim()) >= 0) x.classList.add('mine');
      c.appendChild(x);
    });
    box.appendChild(c);
  }

  function reading(box, d, r, show, rev) {
    var qs = (r.questions || []);
    (d.questions || []).forEach(function (q, qi) {
      var b = el('div', 'vz-rq'), qr = qs[qi] || {};
      b.appendChild(el('h3', '', (qi + 1) + '. ' + q.q));
      if (q.options && q.options.length) bars(b, { options: q.options }, { n: r.n, counts: qr.counts || [], ok: qr.ok }, show, rev);
      else {
        var t = el('div', 'vz-texts');
        if (show) (qr.texts || []).forEach(function (x) { t.appendChild(el('div', 'vz-text', x)); });
        if (!show || !(qr.texts || []).length) t.appendChild(el('p', 'vz-empty', show ? 'Zatím bez odpovědí.' : 'Odpovědi jsou skryté.'));
        b.appendChild(t);
      }
      box.appendChild(b);
    });
  }

  global.VyViz = { render: render, COLORS: COLORS };
})(window);
