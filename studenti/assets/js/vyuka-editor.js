/* Výuka v učebně – administrace: seznam lekcí (nová, viditelnost, adresa) a editor kroků lekce. */
(function () {
  'use strict';
  var P = window.PST;
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }

  // ── seznam lekcí
  var nb = document.querySelector('[data-vy-new]');
  if (nb) nb.addEventListener('click', function () {
    var t = prompt('Název nové lekce:', ''); if (t === null) return;
    pstApi('admin/api/vy/new', { title: t, subject_id: +(nb.dataset.subject || 0) }).then(function (j) { if (j.error) return toast(j.error, true); location.href = j.url; });
  });
  // z přehledu předmětů (/studenti) „Výuka +“ → rovnou založit lekci pro předmět
  if (nb && /[?&]nova=1/.test(location.search)) setTimeout(function () { history.replaceState(null, '', location.pathname + location.search.replace(/[?&]nova=1/, '').replace(/^&/, '?')); nb.click(); }, 300);
  document.addEventListener('change', function (e) {
    var t = e.target.closest('[data-vy-toggle]'); if (!t) return;
    var on = t.checked, row = t.closest('.li'), lbl = t.parentNode.querySelector('.switch-lbl');
    pstApi('admin/api/vy/' + t.dataset.vyToggle + '/toggle', { visible: on }).then(function (j) {
      if (j.error) { t.checked = !on; return toast(j.error, true); }
      if (row) row.classList.toggle('li-off', !on);
      if (lbl) lbl.textContent = on ? 'viditelná' : 'skrytá';
      toast(on ? 'Lekce je vidět na úvodní stránce výuky.' : 'Lekce je skrytá (promítat ji můžete dál).');
    });
  });
  document.addEventListener('change', function (e) {
    var t = e.target.closest('[data-vy-qa]'); if (!t) return;
    pstApi('admin/api/vy/' + t.dataset.vyQa + '/qa', { on: t.checked }).then(function (j) { if (j.error) { t.checked = !t.checked; return toast(j.error, true); } toast(t.checked ? 'Studenti mohou během hodiny posílat otázky.' : 'Dotazy studentů jsou vypnuté.'); });
  });
  var sf = document.querySelector('[data-vy-settings]');
  if (sf) sf.addEventListener('submit', function (e) {
    e.preventDefault();
    pstApi('admin/api/vy/settings', { vyuka_url: sf.vyuka_url.value.trim() }).then(function (j) { if (j.error) return toast(j.error, true); sf.querySelector('[data-vy-join]').textContent = j.join; toast('Uloženo.'); });
  });

  // ── vlastní kód lekce
  var cf = document.querySelector('[data-vy-code]');
  if (cf) cf.addEventListener('submit', function (e) {
    e.preventDefault();
    var v = cf.code.value.replace(/\D/g, '');
    if (v.length !== 6) return toast('Kód musí mít přesně 6 číslic.', true);
    pstApi('admin/api/vy/' + cf.dataset.vyCode + '/code', { code: v }).then(function (j) {
      if (j.error) return toast(j.error, true);
      cf.code.value = j.code.slice(0, 3) + ' ' + j.code.slice(3);
      toast('Kód lekce je ' + cf.code.value + '. Platí i pro běžící hodinu.');
    });
  });

  // ── duplikování celé lekce (s volbou názvu)
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-vy-dup]'); if (!b) return;
    var go = function () {
      var t = prompt('Název kopie lekce:', b.dataset.title + ' (kopie)'); if (t === null) return;
      b.disabled = true;
      pstApi('admin/api/vy/' + b.dataset.vyDup + '/duplicate', { title: t }).then(function (j) {
        b.disabled = false;
        if (j.error) return toast(j.error, true);
        toast('Kopie vytvořena – je zatím skrytá, zapnete ji přepínačem „viditelná“.');
        setTimeout(function () { location.href = j.url; }, 900);
      });
    };
    var sv = document.querySelector('[data-saved]');
    if (window.VYED && sv && sv.textContent !== 'Uloženo' && typeof window._vySave === 'function') window._vySave().then(go); else go();
  });

  // ── záložka Otázky a odpovědi
  var qa = document.querySelector('[data-vy-qapage]');
  if (qa && window.VYQA) {
    var Q = window.VYQA.qs, shown = window.VYQA.shown, flt = 'new', live = qa.dataset.live === '1', qkey = '', pauseQ = false;
    var esc2 = function (t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; };
    var drawQA = function () {
      var c = { new: 0, answered: 0, hidden: 0 }; Q.forEach(function (q) { c[q.status] = (c[q.status] || 0) + 1; });
      var tot = Q.length, done = c.answered + c.hidden;
      qa.querySelector('[data-qa-stats]').innerHTML =
        '<div class="vy-qs"><b>' + tot + '</b><span>otázek celkem</span></div>' +
        '<div class="vy-qs ok"><b>' + c.answered + '</b><span>✓ zodpovězeno</span></div>' +
        '<div class="vy-qs wait"><b>' + c.new + '</b><span>⏳ zbývá</span></div>' +
        '<div class="vy-qs no"><b>' + c.hidden + '</b><span>✗ zamítnuto</span></div>' +
        '<div class="vy-qs-bar" title="Vyřízeno ' + done + ' z ' + tot + '"><i style="width:' + (tot ? c.answered / tot * 100 : 0) + '%" class="ok"></i><i style="width:' + (tot ? c.hidden / tot * 100 : 0) + '%" class="no"></i></div>';
      qa.querySelectorAll('[data-f]').forEach(function (b) { var n = b.dataset.f === 'all' ? tot : (c[b.dataset.f] || 0); b.setAttribute('aria-pressed', b.dataset.f === flt ? 'true' : 'false'); b.dataset.n = n; });
      var list = qa.querySelector('[data-qa-list]'); list.innerHTML = '';
      var show = Q.filter(function (q) { return flt === 'all' || q.status === flt; });
      if (!show.length) list.appendChild(el('div', 'empty', flt === 'new' ? (tot ? '🎉 Všechny otázky jsou vyřízené.' : 'Zatím žádné otázky.') : 'Nic tu není.'));
      show.forEach(function (q) {
        var it = el('div', 'vy-qa-i is-' + q.status + (q.id === shown ? ' shown' : ''));
        it.innerHTML = '<span class="vy-qa-v">👍 ' + q.votes + '</span><div class="vy-qa-t"><p>' + esc2(q.text) + '</p><small>' + esc2(q.nick || 'anonymně') + ' · ' + q.time + (q.status === 'answered' ? ' · ✓ zodpovězeno' : q.status === 'hidden' ? ' · ✗ zamítnuto' : '') + (q.id === shown ? ' · 📺 na plátně' : '') + '</small></div>';
        if (q.answer) { var an = el('div', 'vy-qa-ans'); an.appendChild(el('span', '', '✍️ Vaše odpověď')); an.appendChild(el('p', '', q.answer)); it.querySelector('.vy-qa-t').appendChild(an); }
        var a = el('div', 'vy-qa-a');
        var btn = function (txt, act, cls) { var b = el('button', 'btn btn-sm ' + (cls || 'btn-ghost'), txt); b.type = 'button'; b.addEventListener('click', function () { qset(q.id, act); }); a.appendChild(b); };
        var rb = el('button', 'btn btn-sm btn-ghost', q.answer ? '✍️ Upravit odpověď' : '✍️ Odpovědět textem'); rb.type = 'button';
        rb.addEventListener('click', function () {
          if (it.querySelector('.vy-qa-form')) return;
          var f = el('form', 'vy-qa-form'), ta = el('textarea', 'input'); ta.rows = 3; ta.maxLength = 3000; ta.value = q.answer || ''; ta.placeholder = 'Napište odpověď – uvidí ji všichni studenti u otázky.';
          var row = el('div', 'vy-row'), ok = el('button', 'btn btn-sun btn-sm', 'Odeslat odpověď'), no = el('button', 'btn btn-ghost btn-sm', 'Zrušit'); ok.type = 'submit'; no.type = 'button';
          no.addEventListener('click', function () { f.remove(); pauseQ = false; });
          row.appendChild(ok); row.appendChild(no); f.appendChild(ta); f.appendChild(row);
          f.addEventListener('submit', function (ev) { ev.preventDefault(); ok.disabled = true; pstApi('admin/api/vy/' + qa.dataset.vyQapage + '/qset', { q: q.id, action: 'reply', text: ta.value }).then(function (j) { ok.disabled = false; if (j.error) return toast(j.error, true); pauseQ = false; toast('Odpověď odeslána studentům.'); Q = j.questions; qkey = ''; drawQA(); }); });
          it.querySelector('.vy-qa-t').appendChild(f); pauseQ = true; ta.focus();
        });
        a.appendChild(rb);
        if (live && q.status !== 'hidden') { if (q.id === shown) btn('Skrýt z plátna', 'unshow'); else btn('📺 Na plátno', 'show'); }
        if (q.status === 'new') { btn('✓ Zodpovězeno', 'answered', 'btn-sun'); btn('✗ Zamítnout', 'hidden'); }
        else btn('↺ Vrátit mezi nezodpovězené', 'new');
        it.appendChild(a); list.appendChild(it);
      });
    };
    var qset = function (id, action) { pstApi('admin/api/vy/' + qa.dataset.vyQapage + '/qset', { q: id, action: action }).then(function (j) { if (j.error) return toast(j.error, true); reloadQ(); }); };
    var reloadQ = function () { pstApi('admin/api/vy/' + qa.dataset.vyQapage + '/qlist?beh=' + qa.dataset.run + '&t=' + Date.now()).then(function (j) { if (j.error) return; var k = JSON.stringify(j); if (k !== qkey && !pauseQ) { qkey = k; Q = j.questions; shown = j.shown; drawQA(); } }); };
    qa.querySelectorAll('[data-f]').forEach(function (b) { b.addEventListener('click', function () { flt = b.dataset.f; drawQA(); }); });
    drawQA();
    if (live) setInterval(function () { if (!document.hidden) reloadQ(); }, 3000);
  }

  // ── krok dopředu / dozadu přímo ze seznamu lekcí
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-vy-nav]'); if (!b) return;
    b.disabled = true;
    pstApi('admin/api/vy/' + b.dataset.id + '/nav', { dir: +b.dataset.vyNav }).then(function (j) {
      b.disabled = false;
      if (j.error) return toast(j.error, true);
      var box = document.querySelector('[data-vy-live="' + b.dataset.id + '"]'); if (box && window._vyLiveDraw) window._vyLiveDraw(box, j);
    });
  });
  // ── QR kód pro připojení (lightbox)
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-vy-qr]'); if (!b || !window.qrcode) return;
    var d = el('div', 'vy-lb'), box = el('div', 'vy-lb-box');
    box.appendChild(el('p', 'vy-kicker', '📲 Připojte se k hodině'));
    box.appendChild(el('h2', '', b.dataset.title));
    var q = qrcode(0, 'M'); q.addData(b.dataset.vyQr); q.make();
    var qr = el('div', 'vy-lb-qr'); qr.innerHTML = q.createSvgTag({ cellSize: 8, margin: 2, scalable: true }); box.appendChild(qr);
    box.appendChild(el('p', 'vy-lb-url', b.dataset.vyQr.replace(/^https?:\/\//, '')));
    if (b.dataset.code) { var c = el('p', 'vy-lb-code'); c.innerHTML = 'kód <b></b>'; c.querySelector('b').textContent = b.dataset.code.slice(0, 3) + ' ' + b.dataset.code.slice(3); box.appendChild(c); }

    var row = el('div', 'vy-row');
    var cp = el('button', 'btn btn-ghost btn-sm', 'Kopírovat odkaz'); cp.type = 'button'; cp.addEventListener('click', function () { navigator.clipboard.writeText(b.dataset.vyQr).then(function () { toast('Odkaz zkopírován.'); }); });
    var fs = el('button', 'btn btn-ghost btn-sm', '⛶ Celá obrazovka'); fs.type = 'button'; fs.addEventListener('click', function () { (d.requestFullscreen ? d.requestFullscreen() : Promise.resolve()).catch(function () {}); });
    var x = el('button', 'btn btn-sun btn-sm', 'Zavřít'); x.type = 'button'; x.addEventListener('click', close);
    row.appendChild(cp); row.appendChild(fs); row.appendChild(x); box.appendChild(row);
    d.appendChild(box); document.body.appendChild(d);
    function close() { if (document.fullscreenElement) document.exitFullscreen().catch(function () {}); d.remove(); document.removeEventListener('keydown', esc); }
    function esc(ev) { if (ev.key === 'Escape') close(); }
    d.addEventListener('click', function (ev) { if (ev.target === d) close(); });
    document.addEventListener('keydown', esc);
    x.focus();
  });

  // ── živý stav běžících hodin v seznamu lekcí
  var lives = document.querySelectorAll('[data-vy-live]');
  if (lives.length) {
    var esc = function (t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; };
    var tick = function () {
      lives.forEach(function (box) {
        pstApi('admin/api/vy/' + box.dataset.vyLive + '/status?t=' + Date.now()).then(function (j) { if (!j.error) draw(box, j); });
      });
      setTimeout(tick, document.hidden ? 15000 : 4000);
    };
    var draw = window._vyLiveDraw = function (box, j) {
          if (!j.live) { box.innerHTML = '<span class="vy-live-row"><b>Hodina skončila</b></span>'; return; }
          var pill = function (t, c) { return '<span class="pill' + (c ? ' ' + c : '') + '">' + esc(t) + '</span>'; };
          box.innerHTML = '<span class="vy-live-row"><b>' + (j.paused ? '⏸ Pozastaveno' : '▶ Krok ' + j.pos + ' z ' + j.total) + '</b> <span>' + esc(j.what) + '</span></span>' +
            '<span class="vy-live-row vy-live-meta">' + (j.phase ? pill(j.phase) : '') + pill('📱 ' + j.online + ' připojeno') + (j.qopen ? pill('💬 ' + j.qopen + (j.qopen === 1 ? ' nezodpovězená otázka' : j.qopen < 5 ? ' nezodpovězené otázky' : ' nezodpovězených otázek'), 'pill-sun') : '') + (j.shown ? pill('📺 otázka na plátně') : '') + pill('kód ' + j.code.slice(0, 3) + ' ' + j.code.slice(3) + ' · ' + j.mins + ' min') + '</span>';
    };
    setTimeout(tick, 4000);
  }

  // ── editor lekce
  var E = window.VYED, box = document.querySelector('[data-vy-steps]');
  if (!E || !box) return;
  var steps = E.steps, saved = document.querySelector('[data-saved]'), timer = null, saving = null;
  var LBL = { join: '📲 Úvodní QR', slides: '🖼️ Slajdy', text: '📝 Text', poll: '📊 Hlasování', cards: '🃏 Výběr z karet', quiz: '❓ Kvíz', sort: '🗂️ Třídění', words: '☁️ Slovní mrak', reading: '📖 Otázky k textu', rate: '⭐ Hodnocení hodiny', wall: '🗒️ Nástěnka postřehů', draw: '🖍️ Sdílená tabule' };
  var ADD = [['slides', '🖼️ Slajdy z prezentace'], ['own', '✏️ Vlastní slajd'], ['text', '📝 Text'], ['poll', '📊 Hlasování'], ['cards', '🃏 Výběr z karet'], ['quiz', '❓ Kvíz'], ['sort', '🗂️ Třídění'], ['words', '☁️ Slovní mrak'], ['reading', '📖 Otázky k textu'], ['rate', '⭐ Hodnocení hodiny'], ['wall', '🗒️ Nástěnka postřehů'], ['draw', '🖍️ Sdílená tabule'], ['join', '📲 Úvodní slajd s QR']];
  // prezentace, které mají studenti po celou hodinu k dispozici
  (function () {
    var list = document.querySelector('[data-lpres-list]'), add = document.querySelector('[data-lpres-add]');
    if (!list || !add) return;
    E.presIds = E.presIds || [];
    var byId = {}; E.pres.forEach(function (p) { byId[p.id] = p; });
    var draw = function () {
      list.innerHTML = '';
      E.presIds.forEach(function (id, k) {
        var p = byId[id]; if (!p) return;
        var c = el('div', 'vy-lpres-chip'); c.appendChild(el('span', 'vy-chip-ic', '📑'));
        var tx = el('span', 'vy-chip-tx'); tx.appendChild(el('b', '', p.title)); tx.appendChild(el('small', '', p.n + ' ' + (p.n === 1 ? 'slajd' : p.n >= 2 && p.n <= 4 ? 'slajdy' : 'slajdů') + (p.subjects ? ' · ' + p.subjects : ''))); c.appendChild(tx);
        var x = el('button', 'vy-chip-x', '✕'); x.type = 'button'; x.title = 'Odebrat'; x.setAttribute('aria-label', 'Odebrat ' + p.title);
        x.addEventListener('click', function () { E.presIds.splice(k, 1); draw(); mark(); });
        c.appendChild(x); list.appendChild(c);
      });
      if (!E.presIds.length) list.appendChild(el('p', 'vy-chip-empty', 'Zatím žádná prezentace.'));
      var pn = document.querySelector('[data-lpres-n]'); if (pn) pn.textContent = E.presIds.length || '';
      add.innerHTML = '<option value="">+ Přidat prezentaci…</option>';
      E.pres.forEach(function (p) { if (E.presIds.indexOf(p.id) >= 0) return; var o = el('option', '', (p.mine ? '★ ' : '') + p.title + (p.subjects ? ' · ' + p.subjects : '') + ' (' + p.n + ')'); o.value = p.id; add.appendChild(o); });
    };
    add.addEventListener('change', function () { var v = +add.value; if (v && E.presIds.indexOf(v) < 0) { E.presIds.push(v); draw(); mark(); } add.value = ''; });
    draw();
  })();

  // materiály, videa a odkazy pro studenty po celou hodinu
  (function () {
    var list = document.querySelector('[data-lres-list]'), add = document.querySelector('[data-lres-add]');
    if (!list || !add) return;
    E.resIds = E.resIds || []; E.res = E.res || [];
    var IC = { m: '📄', v: '🎬', l: '🔗' }, KN = { m: 'Materiály', v: 'Videa', l: 'Odkazy' };
    var byT = {}; E.res.forEach(function (r) { byT[r.t] = r; });
    var draw = function () {
      list.innerHTML = '';
      E.resIds.forEach(function (t, k) {
        var r = byT[t]; if (!r) return;
        var c = el('div', 'vy-lpres-chip vy-chip-' + r.k); c.appendChild(el('span', 'vy-chip-ic', IC[r.k]));
        var tx = el('span', 'vy-chip-tx'); tx.appendChild(el('b', '', r.title)); tx.appendChild(el('small', '', (r.k === 'm' ? 'materiál' + (r.ext ? ' · ' + r.ext : '') : r.k === 'v' ? 'video' : 'odkaz') + (r.sub ? ' · ' + r.sub : ''))); c.appendChild(tx);
        var x = el('button', 'vy-chip-x', '✕'); x.type = 'button'; x.title = 'Odebrat'; x.setAttribute('aria-label', 'Odebrat ' + r.title);
        x.addEventListener('click', function () { E.resIds.splice(k, 1); draw(); mark(); });
        c.appendChild(x); list.appendChild(c);
      });
      if (!E.resIds.length) list.appendChild(el('p', 'vy-chip-empty', 'Zatím nic nevybráno.'));
      var rn = document.querySelector('[data-lres-n]'); if (rn) rn.textContent = E.resIds.length || '';
      add.innerHTML = '<option value="">+ Přidat materiál, video nebo odkaz…</option>';
      // skupiny: nejdřív předmět lekce (★), pak ostatní předměty
      var groups = {}, order = [];
      E.res.forEach(function (r) {
        if (E.resIds.indexOf(r.t) >= 0) return;
        var g = (r.mine ? '★ ' : '') + (r.sub || 'Bez předmětu') + ' – ' + KN[r.k];
        if (!groups[g]) { groups[g] = []; order.push({ g: g, mine: r.mine }); }
        groups[g].push(r);
      });
      order.sort(function (a, b) { return (b.mine ? 1 : 0) - (a.mine ? 1 : 0); });
      order.forEach(function (o) {
        var og = document.createElement('optgroup'); og.label = o.g;
        groups[o.g].forEach(function (r) { var op = el('option', '', IC[r.k] + ' ' + r.title + (r.ext ? ' (' + r.ext + ')' : '')); op.value = r.t; og.appendChild(op); });
        add.appendChild(og);
      });
      if (!E.res.length) add.appendChild(el('option', '', '(v předmětech zatím nejsou žádné materiály, videa ani odkazy)')).disabled = true;
    };
    add.addEventListener('change', function () { var v = add.value; if (v && E.resIds.indexOf(v) < 0) { E.resIds.push(v); draw(); mark(); } add.value = ''; });
    draw();
  })();

  function partStep(t) { return { id: 0, type: 'part', data: { title: t || '' } }; }
  // lekce je rozdělená na části; starší lekce (bez částí) = každý krok je samostatná část
  (function () {
    var has = steps.some(function (x) { return x.type === 'part'; });
    if (!has) { var ns = []; steps.forEach(function (x) { ns.push(partStep()); ns.push(x); }); steps.length = 0; Array.prototype.push.apply(steps, ns); }
    if (!steps.length || steps[0].type !== 'part') steps.unshift(partStep());
    steps.forEach(function (x) { if (x.type === 'slides' && !x.data.blocks) { x.data.blocks = x.data.pres ? [{ pres: x.data.pres, slides: x.data.slides || [] }] : []; delete x.data.pres; delete x.data.slides; } });
  })();
  function partEnd(i) { var j = i + 1; while (j < steps.length && steps[j].type !== 'part') j++; return j; }
  function insertInPart(pi, st) { var at = partEnd(pi); steps.splice(at, 0, st); return at; }
  var presById = {}; E.pres.forEach(function (p) { presById[p.id] = p; });
  var thumbs = {}; // pres id → {w,h,slides}

  function mark() { saved.textContent = 'Neuloženo…'; clearTimeout(timer); timer = setTimeout(save, 900); }
  function save() {
    clearTimeout(timer);
    // ukládání po sobě (souběžná uložení by nové kroky založila dvakrát)
    if (saving) return saving.then(function () { return save(); });
    var sjEl = document.querySelector('[data-vy-subject]');
    var body = { title: document.querySelector('[data-vy-title]').value, note: document.querySelector('[data-vy-note]').value, subject_id: sjEl ? +sjEl.value : undefined, pres_ids: E.presIds || [], res_ids: E.resIds || [], steps: steps.map(function (s) { return { id: s.id || 0, type: s.type, data: s.data }; }) };
    saved.textContent = 'Ukládám…';
    saving = pstApi('admin/api/vy/' + E.id + '/save', body).then(function (j) {
      saving = null;
      if (j.error) { saved.textContent = 'Neuloženo'; return toast(j.error, true); }
      j.ids.forEach(function (id, i) { if (steps[i]) steps[i].id = id; });
      saved.textContent = 'Uloženo';
    });
    return saving;
  }
  window._vySave = save;
  window.addEventListener('beforeunload', function (e) { if (saved.textContent !== 'Uloženo') { e.preventDefault(); e.returnValue = ''; } });
  document.querySelector('[data-vy-title]').addEventListener('input', function () { document.querySelector('[data-vy-h]').textContent = this.value; mark(); });
  document.querySelector('[data-vy-note]').addEventListener('input', mark);
  var pres = document.querySelector('[data-vy-present]');
  if (pres) pres.addEventListener('click', function (e) { if (saved.textContent !== 'Uloženo') { e.preventDefault(); var u = pres.href; save().then(function () { window.open(u, '_blank'); }); } });

  function blank(type) {
    if (type === 'join') return { title: '', text: '' };
    if (type === 'wall') return { title: 'Co vás dnes nejvíc zaujalo?' };
    if (type === 'draw') return { title: 'Nakreslete…' };
    if (type === 'slides') return { blocks: [{ pres: 0, slides: [] }] };
    if (type === 'text') return { title: '', text: '', size: 'l' };
    if (type === 'poll') return { q: '', options: [{ text: '' }, { text: '' }, { text: '' }], multi: false };
    if (type === 'cards') return { q: 'Vyberte, co podle vás…', options: [{ text: '', image: '' }, { text: '', image: '' }, { text: '', image: '' }, { text: '', image: '' }], multi: false };
    if (type === 'quiz') return { q: '', options: [{ text: '', correct: true }, { text: '' }, { text: '' }, { text: '' }], explanation: '' };
    if (type === 'sort') return { q: 'Roztřiďte položky do skupin', groups: ['Fakta', 'Názory'], items: [{ text: '', group: 0 }, { text: '', group: 1 }, { text: '', group: 0 }, { text: '', group: 1 }] };
    if (type === 'words') return { q: '', max: 1 };
    if (type === 'rate') return { q: 'Jak hodnotíte dnešní hodinu?', comment: 'opt', cq: 'Co se vám líbilo a co by šlo zlepšit?', results: 'manual' };
    if (type === 'reading') return { text: '', q: 'Přečtěte si text a odpovězte na otázky', questions: [{ q: '', options: [{ text: '', correct: true }, { text: '' }, { text: '' }] }] };
    return {};
  }

  function addElement(pi, t) {
    if (t === 'own') return ownSlide(null, pi);
    var st = { id: 0, type: t, data: blank(t), _open: true };
    insertInPart(pi, st);
    render(); mark();
    var c = null; box.querySelectorAll('.vy-step').forEach(function (x) { if (x._st === st) c = x; });
    if (c) c.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  document.querySelector('[data-vy-add]').addEventListener('click', function (e) {
    var b = e.target.closest('[data-add]'); if (!b) return;
    var t = b.dataset.add;
    // nová část (s prvním prvkem)
    var ps = partStep(); ps._open = true; steps.push(ps);
    var pi = steps.length - 1;
    if (t === 'part') { render(); mark(); box.lastElementChild.scrollIntoView({ behavior: 'smooth', block: 'center' }); var ti = box.lastElementChild.querySelector('.vy-part-title'); if (ti) ti.focus(); return; }
    addElement(pi, t);
  });

  // vlastní slajd: do existujícího kroku se slajdy (stepIdx), nebo jako nový prvek do části (partIdx)
  function ownSlide(stepIdx, partIdx) {
    var w = window.open('about:blank', '_blank');
    pstApi('admin/api/vy/' + E.id + '/ownslide', { layout: 'title' }).then(function (j) {
      if (j.error) { if (w) w.close(); return toast(j.error, true); }
      E.own = j.pres; delete thumbs[j.pres];
      var st = stepIdx != null ? steps[stepIdx] : null;
      if (st) {
        var bl = st.data.blocks.filter(function (x) { return x.pres === j.pres; })[0];
        if (bl) bl.slides.push(j.slide); else st.data.blocks.push({ pres: j.pres, slides: [j.slide] });
        st._open = true;
      } else {
        if (partIdx == null) { steps.push(partStep()); partIdx = steps.length - 1; }
        insertInPart(partIdx, { id: 0, type: 'slides', data: { blocks: [{ pres: j.pres, slides: [j.slide] }], title: '' }, _open: true });
      }
      if (!presById[j.pres]) { presById[j.pres] = { id: j.pres, title: '[Výuka] vlastní slajdy', subjects: '', n: 1 }; E.pres.unshift(presById[j.pres]); }
      render(); save();
      if (w) w.location.href = j.edit; else window.open(j.edit, '_blank');
      toast('Slajd se otevřel v editoru na nové kartě. Po úpravě se sem vraťte – náhled se obnoví.');
    });
  }
  // po návratu z editoru slajdů obnovit náhledy
  window.addEventListener('focus', function () { var had = Object.keys(thumbs).length; thumbs = {}; if (had) box.querySelectorAll('[data-thumbs]').forEach(function (t) { loadThumbs(t); }); });

  // ── obrázky
  function upload(file) {
    var fd = new FormData(); fd.append('file', file);
    toast('Nahrávám obrázek…');
    return pstApi('admin/api/vy/' + E.id + '/image', fd).then(function (j) { if (j.error) { toast(j.error, true); return null; } return j.path; });
  }
  function imgSlot(obj) {
    var w = el('span', 'img-slot');
    function draw() {
      w.innerHTML = '';
      w.classList.toggle('has', !!obj.image);
      if (obj.image) {
        var im = el('img'); im.src = P.media + obj.image; im.alt = ''; w.appendChild(im);
        var x = el('button', 'img-x', '✕'); x.type = 'button'; x.title = 'Odebrat obrázek'; x.setAttribute('aria-label', 'Odebrat obrázek');
        x.addEventListener('click', function () { obj.image = ''; draw(); mark(); }); w.appendChild(x);
      } else {
        var l = el('label', 'btn btn-ghost btn-sm img-add'); l.innerHTML = '🖼️'; l.title = 'Přidat obrázek';
        var inp = el('input'); inp.type = 'file'; inp.accept = 'image/*'; inp.hidden = true; l.appendChild(inp);
        inp.addEventListener('change', function () { if (inp.files[0]) upload(inp.files[0]).then(function (p) { if (p) { obj.image = p; draw(); mark(); } }); });
        w.appendChild(l);
      }
    }
    draw();
    return w;
  }
  function input(obj, key, ph, cls, max) {
    var i = el('input', 'input ' + (cls || '')); i.value = obj[key] || ''; i.placeholder = ph || ''; if (max) i.maxLength = max;
    i.addEventListener('input', function () { obj[key] = i.value; mark(); refreshSummary(); });
    return i;
  }
  function area(obj, key, ph, rows) {
    var i = el('textarea', 'input'); i.value = obj[key] || ''; i.placeholder = ph || ''; i.rows = rows || 2;
    i.addEventListener('input', function () { obj[key] = i.value; mark(); refreshSummary(); });
    return i;
  }
  function field(label, node) { var f = el('div', 'field'); f.appendChild(el('label', '', label)); f.appendChild(node); return f; }
  function smallBtn(txt, title, fn, cls) { var b = el('button', 'btn btn-ghost btn-sm ' + (cls || ''), txt); b.type = 'button'; if (title) { b.title = title; b.setAttribute('aria-label', title); } b.addEventListener('click', fn); return b; }

  function summary(s) {
    var d = s.data;
    if (s.type === 'slides') {
      var bl = (d.blocks || []).filter(function (x) { return presById[x.pres]; });
      if (!bl.length) return 'Vyberte prezentaci';
      var n = 0; bl.forEach(function (x) { n += x.slides.length || presById[x.pres].n; });
      return n + ' ' + (n === 1 ? 'slajd' : n < 5 ? 'slajdy' : 'slajdů') + ' · ' + bl.map(function (x) { return presById[x.pres].title; }).join(' + ');
    }
    if (s.type === 'text') return (d.text || '(prázdný text)').replace(/\s+/g, ' ').slice(0, 80);
    if (s.type === 'join') return 'velký QR kód a kód hodiny – studenti se připojí';
    if (s.type === 'wall') return (d.title || 'Nástěnka') + ' – studenti píšou lístečky';
    if (s.type === 'draw') return (d.title || 'Tabule') + ' – všichni kreslí na jednu tabuli';
    if (s.type === 'reading') return (d.questions || []).length + ' otázek · ' + (d.text || '').slice(0, 60);
    return d.q || '(bez zadání)';
  }
  function refreshSummary() { box.querySelectorAll('.vy-step').forEach(function (c) { var t = c.querySelector('.vy-step-sum'), st = c._st; if (t && st) t.textContent = (st.data.title ? st.data.title + ' – ' : '') + summary(st); }); }

  function moveEl(i, dir) {
    var j = i + dir;
    if (j < 1 || j >= steps.length) return; // nad první část nejde
    steps.splice(j, 0, steps.splice(i, 1)[0]); render(); mark();
  }
  function movePart(i, dir) {
    var end = partEnd(i), chunk = steps.slice(i, end);
    if (dir < 0) { if (i === 0) return; var p = i - 1; while (p > 0 && steps[p].type !== 'part') p--; steps.splice(i, chunk.length); Array.prototype.splice.apply(steps, [p, 0].concat(chunk)); }
    else { if (end >= steps.length) return; var ne = partEnd(end); steps.splice(i, chunk.length); Array.prototype.splice.apply(steps, [ne - chunk.length, 0].concat(chunk)); }
    render(); mark();
  }
  function stepCard(s, i, num) {
    var c = el('div', 'vy-step' + (s._open ? ' is-open' : '') + ' vy-t-' + s.type); c._st = s;
    var h = el('div', 'vy-step-h');
    h.appendChild(el('span', 'vy-step-n', num));
    h.appendChild(el('span', 'vy-step-type', LBL[s.type] || s.type));
    var sum = el('button', 'vy-step-sum linkish'); sum.type = 'button'; sum.textContent = (s.data.title ? s.data.title + ' – ' : '') + summary(s);
    sum.setAttribute('aria-expanded', s._open ? 'true' : 'false');
    sum.addEventListener('click', function () { s._open = !s._open; render(); });
    h.appendChild(sum);
    var act = el('span', 'vy-step-act');
    act.appendChild(smallBtn('↑', 'Posunout nahoru (případně do předchozí části)', function () { moveEl(i, -1); }, 'btn-icon'));
    act.appendChild(smallBtn('↓', 'Posunout dolů (případně do další části)', function () { moveEl(i, 1); }, 'btn-icon'));
    act.appendChild(smallBtn('⧉', 'Duplikovat', function () { steps.splice(i + 1, 0, { id: 0, type: s.type, data: JSON.parse(JSON.stringify(s.data)) }); render(); mark(); }, 'btn-icon'));
    act.appendChild(smallBtn('✕', 'Smazat', function () { if (!confirm('Smazat ' + num + ' (' + (LBL[s.type] || s.type) + ')?')) return; steps.splice(i, 1); render(); mark(); }, 'btn-icon'));
    h.appendChild(act);
    c.appendChild(h);
    if (s._open) { var b = el('div', 'vy-step-b'); body(b, s, i); c.appendChild(b); }
    return c;
  }
  function partCard(s, i, pn) {
    var end = partEnd(i), n = end - i - 1;
    var c = el('section', 'vy-part'); c._st = s;
    var h = el('div', 'vy-part-h');
    h.appendChild(el('span', 'vy-part-n', 'Část ' + pn));
    var ti = el('input', 'input vy-part-title'); ti.value = s.data.title || ''; ti.placeholder = 'Název části (nepovinný) – např. Úvod, Diskuse…'; ti.maxLength = 200;
    ti.setAttribute('aria-label', 'Název části ' + pn);
    ti.addEventListener('input', function () { s.data.title = ti.value; mark(); });
    h.appendChild(ti);
    h.appendChild(el('span', 'vy-part-cnt', n + ' ' + (n === 1 ? 'prvek' : n >= 2 && n <= 4 ? 'prvky' : 'prvků')));
    var act = el('span', 'vy-step-act');
    act.appendChild(smallBtn('↑', 'Posunout celou část nahoru', function () { movePart(i, -1); }, 'btn-icon'));
    act.appendChild(smallBtn('↓', 'Posunout celou část dolů', function () { movePart(i, 1); }, 'btn-icon'));
    act.appendChild(smallBtn('⧉', 'Duplikovat celou část', function () { var cp = steps.slice(i, end).map(function (x) { return { id: 0, type: x.type, data: JSON.parse(JSON.stringify(x.data)) }; }); Array.prototype.splice.apply(steps, [end, 0].concat(cp)); render(); mark(); }, 'btn-icon'));
    act.appendChild(smallBtn('✕', 'Smazat celou část', function () {
      if (n && !confirm('Smazat část ' + pn + ' včetně ' + n + ' ' + (n === 1 ? 'prvku' : 'prvků') + '?')) return;
      steps.splice(i, end - i); if (!steps.length) steps.push(partStep()); else if (steps[0].type !== 'part') steps.unshift(partStep());
      render(); mark();
    }, 'btn-icon'));
    h.appendChild(act);
    c.appendChild(h);
    var list = el('div', 'vy-part-items'); c.appendChild(list);
    if (!n) list.appendChild(el('p', 'hint vy-part-empty', 'Část je prázdná – přidejte do ní prvky. Při promítání jdou prvky části za sebou.'));
    var add = el('div', 'vy-part-add');
    var sel = el('select', 'input'); sel.setAttribute('aria-label', 'Přidat prvek do části ' + pn);
    sel.appendChild(el('option', '', '+ Přidat do části ' + pn + '…')).value = '';
    ADD.forEach(function (x) { var o = el('option', '', x[1]); o.value = x[0]; sel.appendChild(o); });
    sel.addEventListener('change', function () { var t = sel.value; sel.value = ''; if (t) addElement(i, t); });
    add.appendChild(sel);
    c.appendChild(add);
    return { el: c, list: list };
  }

  function render() {
    box.innerHTML = '';
    var pn = 0, ei = 0, cur = null;
    steps.forEach(function (s, i) {
      if (s.type === 'part') { pn++; ei = 0; cur = partCard(s, i, pn); box.appendChild(cur.el); return; }
      ei++;
      var pe = cur.list.querySelector('.vy-part-empty'); if (pe) pe.remove();
      cur.list.appendChild(stepCard(s, i, pn + '.' + ei));
    });
    if (steps.length === 1 && !box.querySelector('.vy-step')) box.insertBefore(el('div', 'empty', 'Lekce je zatím prázdná. Přidejte do části první prvek – třeba slajdy z prezentace a k nim hlasování.'), box.firstChild);
  }

  function body(b, s, idx) {
    var d = s.data;
    b.appendChild(field('Nadpis kroku (nepovinný, pro vaši orientaci)', input(d, 'title', 'např. Úvodní hlasování', '', 200)));
    if (s.type === 'join') {
      b.appendChild(field('Podnadpis / pokyn (nepovinné)', area(d, 'text', 'např. Připravte si mobil, budeme hlasovat.', 2)));
      b.appendChild(el('p', 'hint', 'Na plátně se ukáže název lekce (nebo nadpis kroku), velký QR kód, adresa a kód hodiny. Vhodné jako první krok.'));
      return;
    }
    if (s.type === 'slides') return bodySlides(b, s, idx);
    if (s.type === 'wall' || s.type === 'draw') {
      b.firstChild.querySelector('label').textContent = s.type === 'wall' ? 'Výzva pro studenty (nadpis nástěnky)' : 'Zadání (nadpis tabule)';
      b.appendChild(el('p', 'hint', s.type === 'wall' ? 'Studenti na mobilu píšou krátké postřehy na barevné lístečky, na plátně je uvidíte živě. Ostatní je můžou označit ❤️. Na plátně můžete nástěnku zamknout nebo vyčistit a jednotlivé lístečky mazat.' : 'Všichni kreslí na jednu společnou tabuli – pero, zvýrazňovač, tvary, šipky, text. Vy můžete kreslit i na plátně, tabuli zamknout, vyčistit a stáhnout jako obrázek. Studenti mažou jen své tahy.'));
      return;
    }
    if (s.type === 'text') {
      b.firstChild.querySelector('label').textContent = 'Nadpis (zobrazí se nad textem)';
      b.appendChild(field('Text (odstavce oddělte prázdným řádkem; řádek začínající „- “ je odrážka; **tučně**)', area(d, 'text', 'Napište text, který uvidí studenti na plátně i na mobilu…', 8)));
      var sz = el('select', 'input');
      [['m', 'střední'], ['l', 'velké'], ['xl', 'obří (krátký text, citát)']].forEach(function (x) { var o = el('option', '', x[1]); o.value = x[0]; sz.appendChild(o); });
      sz.value = d.size || 'l'; sz.addEventListener('change', function () { d.size = sz.value; mark(); });
      b.appendChild(field('Velikost písma na plátně', sz));
      return;
    }
    if (s.type === 'reading') {
      b.appendChild(field('Text ke čtení (studenti ho uvidí na mobilu i na plátně; odstavce oddělte prázdným řádkem)', area(d, 'text', 'Vložte text…', 8)));
    }
    var qrow = el('div', 'vy-qrow');
    qrow.appendChild(field(s.type === 'reading' ? 'Pokyn' : 'Otázka / zadání', area(d, 'q', s.type === 'words' ? 'např. Jedním slovem: co vás napadne pod pojmem „dezinformace“?' : 'Napište otázku…', 2)));
    qrow.appendChild(imgSlot(d));
    b.appendChild(qrow);
    var rs = el('select', 'input');
    [['live', 'hned po odeslání odpovědi'], ['manual', 'až na můj pokyn (tlačítko 📊 Výsledky / ✓ Vyhodnotit)']].forEach(function (x) { var o = el('option', '', x[1]); o.value = x[0]; rs.appendChild(o); });
    rs.value = d.results || (s.type === 'poll' || s.type === 'words' || s.type === 'cards' ? 'live' : 'manual');
    rs.addEventListener('change', function () { d.results = rs.value; mark(); });
    var rf = field('Výsledky uvidí studenti na mobilu i na plátně', rs); rf.classList.add('vy-res-set');
    if (s.type === 'poll' || s.type === 'quiz' || s.type === 'cards') bodyOptions(b, s);
    if (s.type === 'sort') bodySort(b, s);
    if (s.type === 'words') {
      var sel = el('select', 'input'); [1, 2, 3].forEach(function (n) { var o = el('option', '', n === 1 ? 'jedna odpověď' : n + ' odpovědi'); o.value = n; o.selected = (d.max || 1) === n; sel.appendChild(o); });
      sel.addEventListener('change', function () { d.max = +sel.value; mark(); });
      b.appendChild(field('Kolik slov/odpovědí může student poslat', sel));
    }
    if (s.type === 'reading') bodyReading(b, s);
    if (s.type === 'rate') {
      var cs = el('select', 'input');
      [['opt', 'komentář nepovinný'], ['req', 'komentář povinný'], ['off', 'bez komentáře – jen hvězdičky']].forEach(function (x) { var o = el('option', '', x[1]); o.value = x[0]; o.selected = (d.comment || 'opt') === x[0]; cs.appendChild(o); });
      cs.addEventListener('change', function () { d.comment = cs.value; mark(); });
      b.appendChild(field('Studenti dají 1–10 hvězdiček a k tomu', cs));
      var cq = el('input', 'input'); cq.maxLength = 200; cq.value = d.cq || ''; cq.placeholder = 'Co se vám líbilo a co by šlo zlepšit?';
      cq.addEventListener('input', function () { d.cq = cq.value; mark(); });
      b.appendChild(field('Výzva ke komentáři', cq));
      b.appendChild(el('p', 'hint', 'Hodnocení je anonymní. Komentáře uvidíte jen vy ve „Výsledcích aktivit“ – na plátně a mobilech se ukazuje jen průměr a rozložení hvězdiček.'));
    }
    b.appendChild(rf);
  }

  function bodyOptions(b, s) {
    var d = s.data, list = el('div', 'vy-opts-ed');
    function draw() {
      list.innerHTML = '';
      d.options.forEach(function (o, i) {
        var r = el('div', 'vy-opt-ed');
        r.appendChild(el('b', 'vy-letter', String.fromCharCode(65 + i)));
        if (s.type === 'quiz') {
          var cb = el('input'); cb.type = 'checkbox'; cb.checked = !!o.correct; cb.title = 'Správná odpověď'; cb.setAttribute('aria-label', 'Správná odpověď ' + String.fromCharCode(65 + i));
          cb.addEventListener('change', function () { o.correct = cb.checked; r.classList.toggle('ok', cb.checked); mark(); });
          var lab = el('label', 'vy-ok-lbl'); lab.appendChild(cb); lab.appendChild(document.createTextNode('správně'));
          r.appendChild(lab); r.classList.toggle('ok', !!o.correct);
        }
        r.appendChild(input(o, 'text', 'Odpověď ' + String.fromCharCode(65 + i), 'vy-grow', 200));
        r.appendChild(imgSlot(o));
        r.appendChild(smallBtn('✕', 'Odebrat možnost', function () { d.options.splice(i, 1); draw(); mark(); }, 'btn-icon'));
        list.appendChild(r);
      });
    }
    draw();
    b.appendChild(list);
    var row = el('div', 'vy-row');
    row.appendChild(smallBtn('+ Možnost', '', function () { if (d.options.length >= (s.type === 'cards' ? 12 : 10)) return; d.options.push({ text: '' }); draw(); mark(); }));
    if (s.type === 'cards') b.appendChild(el('p', 'hint', 'Karty mohou být obrázky, text nebo obojí (u každé možnosti tlačítko 🖼️). Na plátně se karty seřadí podle počtu výběrů.'));
    if (s.type === 'poll' || s.type === 'cards') { var l = el('label', 'vy-chk'), cb = el('input'); cb.type = 'checkbox'; cb.checked = !!d.multi; cb.addEventListener('change', function () { d.multi = cb.checked; mark(); }); l.appendChild(cb); l.appendChild(document.createTextNode(' Lze vybrat více možností')); row.appendChild(l); }
    b.appendChild(row);
    var ls = el('select', 'input');
    [['list', '☰ pod sebou'], ['cols', '▦ ve dvou sloupcích'], ['row', '⫼ vedle sebe v jedné řadě']].forEach(function (x) { var o = el('option', '', x[1]); o.value = x[0]; ls.appendChild(o); });
    ls.value = d.layout || (s.type === 'cards' ? 'cols' : 'list');
    ls.addEventListener('change', function () { d.layout = ls.value; mark(); });
    var lf = field('Rozložení odpovědí (na mobilu i na plátně)', ls); lf.classList.add('vy-res-set'); b.appendChild(lf);
    if (s.type !== 'cards') {
      var cs = el('select', 'input');
      [['bars', '▤ pruhový (vodorovně)'], ['columns', '▥ sloupcový'], ['histogram', '▇ histogram (sloupce těsně vedle sebe)'], ['donut', '◯ kruhový (prstenec)'], ['pie', '◔ koláčový']].forEach(function (x) { var o = el('option', '', x[1]); o.value = x[0]; cs.appendChild(o); });
      cs.value = d.chart || (d.layout === 'row' ? 'columns' : 'bars');
      cs.addEventListener('change', function () { d.chart = cs.value; mark(); });
      var cf = field('Graf výsledků', cs); cf.classList.add('vy-res-set'); b.appendChild(cf);
    }
    if (s.type === 'quiz') { b.appendChild(el('p', 'hint', 'Zaškrtněte správnou odpověď (může jich být víc). Kvíz je bez soutěže: po odhalení studenti uvidí, co bylo správně, a rozložení odpovědí.')); b.appendChild(field('Vysvětlení (ukáže se po odhalení)', area(d, 'explanation', 'Proč je správně právě tato odpověď…', 2))); }
  }

  function bodySort(b, s) {
    var d = s.data, gw = el('div', 'vy-groups-ed'), list = el('div', 'vy-opts-ed');
    function drawG() {
      gw.innerHTML = '';
      gw.appendChild(el('span', 'label', 'Skupiny:'));
      d.groups.forEach(function (g, gi) {
        var i = el('input', 'input vy-g' + gi); i.value = g; i.maxLength = 80; i.setAttribute('aria-label', 'Skupina ' + (gi + 1));
        i.addEventListener('input', function () { d.groups[gi] = i.value; mark(); drawI(); });
        gw.appendChild(i);
        if (d.groups.length > 2) gw.appendChild(smallBtn('✕', 'Odebrat skupinu', function () { d.groups.splice(gi, 1); d.items.forEach(function (it) { if (it.group >= gi) it.group = Math.max(0, it.group - 1); }); drawG(); drawI(); mark(); }, 'btn-icon'));
      });
      if (d.groups.length < 4) gw.appendChild(smallBtn('+ Skupina', '', function () { d.groups.push('Skupina ' + (d.groups.length + 1)); drawG(); drawI(); mark(); }));
    }
    function drawI() {
      list.innerHTML = '';
      d.items.forEach(function (it, i) {
        var r = el('div', 'vy-opt-ed');
        r.appendChild(input(it, 'text', 'Položka ' + (i + 1), 'vy-grow', 200));
        r.appendChild(imgSlot(it));
        var sel = el('select', 'input vy-gsel'); sel.setAttribute('aria-label', 'Patří do skupiny');
        d.groups.forEach(function (g, gi) { var o = el('option', '', '→ ' + (g || 'Skupina ' + (gi + 1))); o.value = gi; o.selected = it.group === gi; sel.appendChild(o); });
        sel.addEventListener('change', function () { it.group = +sel.value; mark(); });
        r.appendChild(sel);
        r.appendChild(smallBtn('✕', 'Odebrat položku', function () { d.items.splice(i, 1); drawI(); mark(); }, 'btn-icon'));
        list.appendChild(r);
      });
    }
    drawG(); drawI();
    b.appendChild(gw); b.appendChild(list);
    b.appendChild(smallBtn('+ Položka', '', function () { if (d.items.length >= 30) return; d.items.push({ text: '', group: 0 }); drawI(); mark(); }));
  }

  function bodyReading(b, s) {
    var d = s.data, list = el('div', 'vy-rq-ed');
    function draw() {
      list.innerHTML = '';
      d.questions.forEach(function (q, qi) {
        var c = el('div', 'vy-rq-q');
        var top = el('div', 'vy-opt-ed');
        top.appendChild(el('b', 'vy-letter', String(qi + 1)));
        top.appendChild(input(q, 'q', 'Otázka ' + (qi + 1), 'vy-grow', 400));
        top.appendChild(smallBtn('✕', 'Odebrat otázku', function () { d.questions.splice(qi, 1); draw(); mark(); }, 'btn-icon'));
        c.appendChild(top);
        q.options = q.options || [];
        q.options.forEach(function (o, oi) {
          var r = el('div', 'vy-opt-ed vy-sub');
          var cb = el('input'); cb.type = 'checkbox'; cb.checked = !!o.correct; cb.title = 'Správná odpověď';
          cb.addEventListener('change', function () { o.correct = cb.checked; r.classList.toggle('ok', cb.checked); mark(); });
          var lab = el('label', 'vy-ok-lbl'); lab.appendChild(cb); lab.appendChild(document.createTextNode('správně')); r.appendChild(lab); r.classList.toggle('ok', !!o.correct);
          r.appendChild(input(o, 'text', 'Možnost ' + String.fromCharCode(97 + oi), 'vy-grow', 200));
          r.appendChild(smallBtn('✕', 'Odebrat možnost', function () { q.options.splice(oi, 1); draw(); mark(); }, 'btn-icon'));
          c.appendChild(r);
        });
        var row = el('div', 'vy-row vy-sub');
        row.appendChild(smallBtn('+ Možnost', '', function () { q.options.push({ text: '' }); draw(); mark(); }));
        row.appendChild(el('span', 'hint', q.options.length ? 'Výběr z možností' : 'Otevřená odpověď – student napíše vlastní text'));
        if (q.options.length) row.appendChild(smallBtn('Změnit na otevřenou', '', function () { q.options = []; draw(); mark(); }));
        c.appendChild(row);
        list.appendChild(c);
      });
    }
    draw();
    b.appendChild(list);
    b.appendChild(smallBtn('+ Otázka', '', function () { if (d.questions.length >= 15) return; d.questions.push({ q: '', options: [{ text: '', correct: true }, { text: '' }, { text: '' }] }); draw(); mark(); }));
  }

  function bodySlides(b, s, idx) {
    var d = s.data;
    if (!d.blocks.length) d.blocks.push({ pres: 0, slides: [] });
    b.appendChild(el('p', 'hint', 'Do jednoho prvku můžete dát slajdy z několika prezentací i vlastní slajdy – promítnou se za sebou v tomto pořadí. Klikem na náhled slajd vyberete; číslo v rohu je pořadí. Když z prezentace nevyberete nic, promítne se celá.'));
    d.blocks.forEach(function (bl, bi) {
      var bw = el('div', 'vy-block');
      var head = el('div', 'vy-row vy-block-h');
      var sel = el('select', 'input vy-grow');
      sel.appendChild(el('option', '', '— vyberte prezentaci —')).value = 0;
      var grpMine = null, grpOther = null;
      if (E.pres.some(function (p) { return p.mine; })) { grpMine = el('optgroup'); grpMine.label = 'Prezentace předmětu lekce'; grpOther = el('optgroup'); grpOther.label = 'Ostatní prezentace'; sel.appendChild(grpMine); sel.appendChild(grpOther); }
      E.pres.forEach(function (p) { var o = el('option', '', p.title + (p.subjects ? ' · ' + p.subjects : '') + ' (' + p.n + ')'); o.value = p.id; o.selected = p.id === bl.pres; (grpMine ? (p.mine ? grpMine : grpOther) : sel).appendChild(o); });
      sel.setAttribute('aria-label', 'Prezentace ' + (bi + 1));
      sel.addEventListener('change', function () { bl.pres = +sel.value; bl.slides = []; mark(); refreshSummary(); loadThumbs(tw); });
      if (d.blocks.length > 1) head.appendChild(el('span', 'vy-block-n', String(bi + 1)));
      head.appendChild(sel);
      if (d.blocks.length > 1) {
        head.appendChild(smallBtn('↑', 'Tuto prezentaci dřív', function () { if (bi) { d.blocks.splice(bi - 1, 0, d.blocks.splice(bi, 1)[0]); render(); mark(); } }, 'btn-icon'));
        head.appendChild(smallBtn('↓', 'Tuto prezentaci později', function () { if (bi < d.blocks.length - 1) { d.blocks.splice(bi + 1, 0, d.blocks.splice(bi, 1)[0]); render(); mark(); } }, 'btn-icon'));
        head.appendChild(smallBtn('✕', 'Odebrat tuto prezentaci z prvku', function () { d.blocks.splice(bi, 1); render(); mark(); }, 'btn-icon'));
      }
      bw.appendChild(head);
      var tools = el('div', 'vy-row');
      tools.appendChild(smallBtn('Vybrat vše', '', function () { var t = thumbs[bl.pres]; if (t) { bl.slides = t.slides.map(function (x) { return x.id; }); mark(); loadThumbs(tw); refreshSummary(); } }));
      tools.appendChild(smallBtn('Zrušit výběr', '', function () { bl.slides = []; mark(); loadThumbs(tw); refreshSummary(); }));
      if (bl.pres && bl.pres === E.own) {
        tools.appendChild(smallBtn('+ Další vlastní slajd', '', function () { ownSlide(idx); }));
        tools.appendChild(smallBtn('Upravit slajdy', '', function () { window.open(P.base + '/admin/prezentace/' + bl.pres + (bl.slides[0] ? '?slajd=' + bl.slides[0] : ''), '_blank'); }));
      }
      bw.appendChild(tools);
      var tw = el('div', 'vy-thumbs'); tw._bl = bl;
      tw.dataset.thumbs = '1';
      bw.appendChild(tw);
      b.appendChild(bw);
      loadThumbs(tw);
    });
    var more = el('div', 'vy-row');
    more.appendChild(smallBtn('+ Slajdy z další prezentace', '', function () { d.blocks.push({ pres: 0, slides: [] }); render(); mark(); }));
    more.appendChild(smallBtn('+ Vlastní slajd', '', function () { ownSlide(idx); }));
    b.appendChild(more);
  }

  function loadThumbs(tw) {
    var bl = tw._bl; if (!bl) return;
    tw.innerHTML = '';
    if (!bl.pres) return;
    var draw = function (t) {
      tw.innerHTML = '';
      t.slides.forEach(function (sl, i) {
        var b = el('button', 'vy-thumb'); b.type = 'button';
        var k = bl.slides.indexOf(sl.id);
        b.setAttribute('aria-pressed', k >= 0 ? 'true' : 'false'); b.title = (i + 1) + '. ' + (sl.text || '');
        var sb = el('div'); b.appendChild(sb); b.appendChild(el('span', 'vy-thumb-n', k >= 0 ? '#' + (k + 1) : String(i + 1)));
        tw.appendChild(b);
        try { SlideRender.render(sb, sl.data, { w: t.w, h: t.h, media: P.media + 'pres/' + bl.pres + '/', lazy: true }); } catch (er) {}
        b.addEventListener('click', function () {
          var kk = bl.slides.indexOf(sl.id);
          if (kk >= 0) bl.slides.splice(kk, 1); else bl.slides.push(sl.id);
          mark(); refreshSummary(); draw(t);
        });
      });
      if (!t.slides.length) tw.appendChild(el('p', 'hint', 'Prezentace nemá žádné viditelné slajdy.'));
    };
    if (thumbs[bl.pres]) return draw(thumbs[bl.pres]);
    tw.appendChild(el('p', 'hint', 'Načítám slajdy…'));
    pstApi('admin/api/vy/' + E.id + '/slides?pres=' + bl.pres).then(function (j) { if (j.error) { tw.innerHTML = ''; return toast(j.error, true); } thumbs[bl.pres] = j; draw(j); });
  }

  // ── QR kód lekce pro vlastní prezentaci (PowerPoint): trvalý odkaz, PNG ke stažení
  var qp = document.querySelector('[data-vy-qrpanel]');
  if (qp && window.qrcode) {
    var link = qp.dataset.link, title = document.querySelector('[data-vy-title]');
    var q = qrcode(0, 'M'); q.addData(link); q.make();
    qp.querySelector('[data-qr-prev]').innerHTML = q.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
    var dl = function (canvas, name) { var a = document.createElement('a'); a.href = canvas.toDataURL('image/png'); a.download = name; document.body.appendChild(a); a.click(); a.remove(); };
    var drawQr = function (ctx, x, y, size) {
      var n = q.getModuleCount(), cell = size / (n + 4);
      ctx.fillStyle = '#fff'; ctx.fillRect(x, y, size, size); ctx.fillStyle = '#000';
      for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) if (q.isDark(r, c)) ctx.fillRect(Math.floor(x + (c + 2) * cell), Math.floor(y + (r + 2) * cell), Math.ceil(cell), Math.ceil(cell));
    };
    qp.querySelector('[data-qr-png]').addEventListener('click', function () {
      var cv = document.createElement('canvas'); cv.width = cv.height = 1200; drawQr(cv.getContext('2d'), 0, 0, 1200); dl(cv, 'qr-lekce.png');
    });
    qp.querySelector('[data-qr-slide]').addEventListener('click', function () {
      // celý slajd 16:9 – vložit do PowerPointu jako obrázek přes celý slajd
      var cv = document.createElement('canvas'); cv.width = 1920; cv.height = 1080; var x = cv.getContext('2d');
      x.fillStyle = '#0F2747'; x.fillRect(0, 0, 1920, 1080);
      x.fillStyle = '#FFC940'; x.fillRect(0, 0, 1920, 14);
      x.fillStyle = '#ffffff'; x.textBaseline = 'top';
      x.font = '800 40px "Plus Jakarta Sans", Arial, sans-serif'; x.fillStyle = '#FFC940'; x.fillText('📲 PŘIPOJTE SE K HODINĚ', 120, 170);
      x.fillStyle = '#ffffff'; x.font = '800 88px "Plus Jakarta Sans", Arial, sans-serif';
      var words = (title.value || 'Lekce').split(' '), line = '', yy = 250;
      words.forEach(function (w) { var t = line ? line + ' ' + w : w; if (x.measureText(t).width > 980 && line) { x.fillText(line, 120, yy); yy += 104; line = w; } else line = t; });
      x.fillText(line, 120, yy); yy += 150;
      x.font = '600 40px "Plus Jakarta Sans", Arial, sans-serif'; x.fillStyle = '#C6D3E8';
      x.fillText('Naskenujte QR kód mobilem', 120, yy); yy += 60;
      var base = link.replace(/^https?:\/\//, '').replace(/\/l\/[a-z0-9]+$/, '');
      x.fillText('nebo otevřete ' + base + ' a zadejte kód', 120, yy); yy += 90;
      var cd = (qp.querySelector('.vy-code-in') || {}).value || '';
      if (cd) { x.font = '800 110px "Plus Jakarta Sans", Arial, sans-serif'; var cw = x.measureText(cd).width; x.fillStyle = '#FFC940'; x.beginPath(); if (x.roundRect) x.roundRect(110, yy - 10, cw + 60, 150, 24); else x.rect(110, yy - 10, cw + 60, 150); x.fill(); x.fillStyle = '#0F2747'; x.fillText(cd, 140, yy + 12); }
      x.fillStyle = '#fff'; x.beginPath(); if (x.roundRect) x.roundRect(1180, 160, 620, 620, 36); else x.rect(1180, 160, 620, 620); x.fill();
      drawQr(x, 1200, 180, 580);
      dl(cv, 'slajd-qr-lekce.png');
    });
    qp.querySelector('[data-qr-copy]').addEventListener('click', function () { navigator.clipboard.writeText(link).then(function () { toast('Odkaz zkopírován.'); }); });
  }

  render();
})();
