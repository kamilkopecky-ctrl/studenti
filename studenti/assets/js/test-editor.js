/* Editor cvičného testu: formulář pro novou otázku, úprava otázek, obrázky v zadání i v odpovědích. */
(function () {
  'use strict';
  var T = window.TESTED; if (!T) return;
  var box = document.querySelector('[data-questions]'), saved = document.querySelector('[data-saved]');
  var LBL = { single: 'Jedna správná', multi: 'Více správných', truefalse: 'Ano / ne', text: 'Krátká odpověď', ai: 'Otevřená – hodnotí AI', sort: 'Třídění do skupin' };
  var dirty = false;
  function mark() { dirty = true; saved.textContent = 'Neuloženo'; }
  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
  function blankAnswers(type) {
    if (type === 'truefalse') return [{ text: 'Ano', image: '', correct: true }, { text: 'Ne', image: '', correct: false }];
    if (type === 'text' || type === 'ai') return [];
    if (type === 'sort') return [{ text: '', image: '', group: 0 }, { text: '', image: '', group: 1 }, { text: '', image: '', group: 0 }, { text: '', image: '', group: 1 }];
    return [{ text: '', image: '', correct: true }, { text: '', image: '', correct: false }, { text: '', image: '', correct: false }, { text: '', image: '', correct: false }];
  }
  function blankQ(type) { return { type: type || 'single', text: '', image: '', explanation: '', answer_text: '', rubric: '', cats: type === 'sort' ? ['Fakta', 'Názory'] : [], answers: blankAnswers(type || 'single') }; }
  function setType(q, type) {
    var old = q.type; q.type = type;
    if (type === 'text' || type === 'ai') { q.answers = []; return; }
    if (type === 'sort') { if (!q.cats || q.cats.length < 2) q.cats = ['Fakta', 'Názory']; q.answers = old === 'sort' ? q.answers : blankAnswers('sort'); return; }
    if (old === 'sort') { q.answers = blankAnswers(type); return; }
    if (type === 'truefalse') { q.answers = blankAnswers('truefalse'); return; }
    if (old === 'truefalse' || old === 'text' || !q.answers.length) { q.answers = blankAnswers(type); return; }
    if (type === 'single') { var f = false; q.answers.forEach(function (a) { if (a.correct && !f) f = true; else a.correct = false; }); }
  }

  // ── obrázek: nahrání, náhled, odebrání (i vložením ze schránky)
  function upload(file) {
    var fd = new FormData(); fd.append('file', file);
    toast('Nahrávám obrázek…');
    return pstApi('admin/api/test/' + T.id + '/image', fd).then(function (j) { if (j.error) { toast(j.error, true); return null; } return j.path; });
  }
  function imgSlot(obj, onChange, label) {
    var w = el('span', 'img-slot');
    function draw() {
      w.innerHTML = '';
      if (obj.image) {
        w.classList.add('has');
        var im = el('img'); im.src = T.media + obj.image; im.alt = ''; w.appendChild(im);
        var x = el('button', 'img-x', '✕'); x.type = 'button'; x.title = 'Odebrat obrázek'; x.setAttribute('aria-label', 'Odebrat obrázek');
        x.addEventListener('click', function () { obj.image = ''; draw(); onChange(); }); w.appendChild(x);
      } else {
        w.classList.remove('has');
        var l = el('label', 'btn btn-ghost btn-sm img-add', '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>' + (label || ''));
        l.title = 'Přidat obrázek';
        var inp = el('input'); inp.type = 'file'; inp.accept = 'image/*'; inp.hidden = true; l.appendChild(inp);
        inp.addEventListener('change', function () { if (inp.files[0]) setFile(inp.files[0]); });
        w.appendChild(l);
      }
    }
    function setFile(f) { upload(f).then(function (p) { if (p) { obj.image = p; draw(); onChange(); } }); }
    w.setFile = setFile;
    draw(); return w;
  }
  function pasteImage(target, slot) {
    target.addEventListener('paste', function (e) {
      var it = Array.prototype.find.call((e.clipboardData || {}).items || [], function (i) { return i.type.indexOf('image/') === 0; });
      if (it) { e.preventDefault(); slot.setFile(it.getAsFile()); }
    });
  }

  // ── tělo otázky (zadání, možnosti, vysvětlení) – společné pro formulář i úpravu
  function qBody(q, onChange, idx) {
    var d = el('div', 'q-body');
    var f1 = el('div', 'field', '<label>Zadání otázky</label>');
    var row = el('div', 'q-text-row');
    var ta = el('textarea'); ta.rows = 2; ta.value = q.text || ''; ta.placeholder = 'Např. Která z institucí je veřejnoprávní?';
    ta.addEventListener('input', function () { q.text = ta.value; onChange(); });
    var qs = imgSlot(q, onChange, 'Obrázek'); pasteImage(ta, qs);
    row.appendChild(ta); row.appendChild(qs); f1.appendChild(row);
    f1.appendChild(el('p', 'hint', 'Obrázek k zadání můžete i vložit ze schránky (Ctrl+V do pole zadání).'));
    d.appendChild(f1);

    var ans = el('div', 'q-ans'); d.appendChild(ans);
    function aiBtn(label, fn) {
      var b = el('button', 'btn btn-soft btn-sm ai-btn', '✨ ' + label); b.type = 'button';
      if (!T.ai) { b.disabled = true; b.title = 'Chybí klíč OpenAI v konfiguraci'; }
      b.addEventListener('click', function () {
        if (!(q.text || '').trim()) return toast('Nejdřív napište zadání otázky.', true);
        b.disabled = true; var o = b.innerHTML; b.textContent = 'AI přemýšlí…';
        fn().then(function () { b.disabled = false; b.innerHTML = o; }, function () { b.disabled = false; b.innerHTML = o; });
      });
      return b;
    }
    function drawAns() {
      ans.innerHTML = '';
      if (q.type === 'ai') {
        var fa = el('div', 'field', '<label>Vzorová odpověď / co má odpověď obsahovat <span class="hint">– podle toho AI posoudí odpověď studenta</span></label>');
        var ra = el('textarea'); ra.rows = 4; ra.value = q.rubric || ''; ra.placeholder = 'Např. Veřejnoprávní média jsou financována z koncesionářských poplatků, nezávislá na státu…\n- zmíní ČT, ČRo, ČTK\n- uvede, že je kontroluje rada volená sněmovnou';
        ra.addEventListener('input', function () { q.rubric = ra.value; onChange(); });
        fa.appendChild(ra);
        var row = el('div', 'btnrow');
        row.appendChild(aiBtn('Navrhnout vzorovou odpověď', function () {
          return pstApi('admin/api/test/' + T.id + '/ai-rubric', { text: q.text }).then(function (j) {
            if (j.error) return toast(j.error, true);
            if (ra.value.trim() && !confirm('Nahradit současnou vzorovou odpověď návrhem AI?\n\n' + j.rubric)) return;
            q.rubric = ra.value = j.rubric; onChange();
          });
        }));
        fa.appendChild(row);
        fa.appendChild(el('p', 'hint', 'Student napíše odpověď vlastními slovy. AI ji porovná se vzorovou odpovědí, řekne, zda je správně, a napíše krátkou zpětnou vazbu. Hodnotí obsah, ne pravopis.'));
        ans.appendChild(fa); return;
      }
      if (q.type === 'sort') {
        q.cats = q.cats && q.cats.length >= 2 ? q.cats : ['Fakta', 'Názory'];
        var fg = el('div', 'field', '<label>Skupiny <span class="hint">– 2 až 4, do nich studenti položky přesouvají</span></label>');
        var gr = el('div', 'sort-cats');
        q.cats.forEach(function (c, ci) {
          var w = el('span', 'sort-cat sort-c' + ci); var gi = el('input'); gi.value = c; gi.placeholder = 'Skupina ' + (ci + 1);
          gi.addEventListener('input', function () { q.cats[ci] = gi.value; onChange(); ans.querySelectorAll('select[data-gsel] option[value="' + ci + '"]').forEach(function (o) { o.textContent = gi.value || 'Skupina ' + (ci + 1); }); });
          w.appendChild(gi);
          if (q.cats.length > 2) { var rx = el('button', 'btn btn-ghost btn-sm btn-icon', '✕'); rx.type = 'button'; rx.title = 'Odebrat skupinu'; rx.addEventListener('click', function () { q.cats.splice(ci, 1); q.answers.forEach(function (a) { if (a.group === ci) a.group = 0; else if (a.group > ci) a.group--; }); onChange(); drawAns(); }); w.appendChild(rx); }
          gr.appendChild(w);
        });
        if (q.cats.length < 4) { var ag = el('button', 'btn btn-soft btn-sm', '+ skupina'); ag.type = 'button'; ag.addEventListener('click', function () { q.cats.push(''); onChange(); drawAns(); }); gr.appendChild(ag); }
        fg.appendChild(gr); ans.appendChild(fg);
        ans.appendChild(el('label', 'q-ans-h', 'Položky k roztřídění <span class="hint">– u každé vyberte správnou skupinu; studentům se zamíchají</span>'));
        q.answers.forEach(function (a, k) {
          var r = el('div', 'ans-row sort-row');
          var t = el('input'); t.value = a.text || ''; t.placeholder = 'Např. „Česká televize vysílá od roku 1992.“';
          t.addEventListener('input', function () { a.text = t.value; onChange(); });
          var sel = el('select', 'sort-sel'); sel.dataset.gsel = '1';
          q.cats.forEach(function (c, ci) { var o = el('option', '', c || 'Skupina ' + (ci + 1)); o.value = ci; if ((a.group || 0) === ci) o.selected = true; sel.appendChild(o); });
          sel.addEventListener('change', function () { a.group = +sel.value; r.className = 'ans-row sort-row sort-c' + a.group; onChange(); });
          r.className = 'ans-row sort-row sort-c' + (a.group || 0);
          var sl = imgSlot(a, onChange);
          var x = el('button', 'btn btn-ghost btn-sm btn-icon', '✕'); x.type = 'button'; x.setAttribute('aria-label', 'Odebrat položku');
          x.addEventListener('click', function () { q.answers.splice(k, 1); onChange(); drawAns(); });
          r.appendChild(t); r.appendChild(sel); r.appendChild(sl); r.appendChild(x);
          ans.appendChild(r);
        });
        var tools = el('div', 'btnrow ans-tools');
        if (q.answers.length < 16) { var ad = el('button', 'btn btn-soft btn-sm', '+ položka'); ad.type = 'button'; ad.addEventListener('click', function () { q.answers.push({ text: '', image: '', group: q.answers.length % q.cats.length }); onChange(); drawAns(); }); tools.appendChild(ad); }
        var cnt2 = el('select', 'ai-cnt'); [4, 6, 8, 10].forEach(function (n) { var o = el('option', '', n + ' položek'); o.value = n; if (n === 6) o.selected = true; cnt2.appendChild(o); });
        tools.appendChild(aiBtn('Navrhnout položky AI', function () {
          return pstApi('admin/api/test/' + T.id + '/ai-sort', { text: q.text, cats: q.cats, count: +cnt2.value }).then(function (j) {
            if (j.error) return toast(j.error, true);
            var filled = q.answers.filter(function (a) { return (a.text || '').trim() || a.image; });
            q.answers = filled.concat(j.items.map(function (it) { return { text: it.text, image: '', group: it.group }; }));
            onChange(); drawAns(); toast('Hotovo – zkontrolujte zařazení položek.');
          });
        }));
        tools.appendChild(cnt2);
        ans.appendChild(tools);
        return;
      }
      if (q.type === 'text') {
        var f = el('div', 'field', '<label>Správná odpověď <span class="hint">(více přijatelných variant oddělte znakem |)</span></label>');
        var inp = el('input'); inp.value = q.answer_text || ''; inp.placeholder = 'např. Česká televize|ČT';
        inp.addEventListener('input', function () { q.answer_text = inp.value; onChange(); });
        f.appendChild(inp); ans.appendChild(f); return;
      }
      ans.appendChild(el('label', 'q-ans-h', 'Možnosti <span class="hint">– ' + (q.type === 'multi' ? 'zaškrtněte všechny správné' : 'označte správnou') + '; možnost může být text, obrázek, nebo obojí</span>'));
      q.answers.forEach(function (a, k) {
        var r = el('div', 'ans-row' + (a.correct ? ' is-ok' : ''));
        var c = el('label', 'ans-ok');
        var ci = el('input'); ci.type = q.type === 'multi' ? 'checkbox' : 'radio'; ci.name = 'ok-' + idx; ci.checked = !!a.correct;
        c.appendChild(ci); c.appendChild(el('span', '', 'správně'));
        ci.addEventListener('change', function () { if (q.type !== 'multi') q.answers.forEach(function (x) { x.correct = false; }); a.correct = ci.checked; onChange(); drawAns(); });
        r.appendChild(c);
        var t = el('input'); t.value = a.text || ''; t.placeholder = q.type === 'truefalse' ? '' : 'Možnost ' + String.fromCharCode(65 + k);
        t.readOnly = q.type === 'truefalse';
        t.addEventListener('input', function () { a.text = t.value; onChange(); });
        r.appendChild(t);
        if (q.type !== 'truefalse') {
          var sl = imgSlot(a, onChange); pasteImage(t, sl); r.appendChild(sl);
          var x = el('button', 'btn btn-ghost btn-sm btn-icon', '✕'); x.type = 'button'; x.setAttribute('aria-label', 'Odebrat možnost');
          x.addEventListener('click', function () { q.answers.splice(k, 1); onChange(); drawAns(); });
          r.appendChild(x);
        }
        ans.appendChild(r);
      });
      if (q.type !== 'truefalse') {
        var tools = el('div', 'btnrow ans-tools');
        if (q.answers.length < 10) {
          var add = el('button', 'btn btn-soft btn-sm', '+ další možnost'); add.type = 'button';
          add.addEventListener('click', function () { q.answers.push({ text: '', image: '', correct: false }); onChange(); drawAns(); var ins = ans.querySelectorAll('.ans-row input:not([type])'); if (ins.length) ins[ins.length - 1].focus(); });
          tools.appendChild(add);
        }
        var cnt = el('select', 'ai-cnt'); [3, 4, 5, 6].forEach(function (n) { var o = el('option', '', n + ' možnosti'); o.value = n; if (n === Math.max(3, Math.min(6, q.answers.length || 4))) o.selected = true; cnt.appendChild(o); });
        cnt.title = 'Kolik možností má AI připravit';
        tools.appendChild(aiBtn('Navrhnout odpovědi AI', function () {
          var keep = q.answers.filter(function (a) { return (a.text || '').trim() && !a.image; }).map(function (a) { return a.text.trim(); });
          var imgs = q.answers.filter(function (a) { return a.image; });
          return pstApi('admin/api/test/' + T.id + '/ai-answers', { text: q.text, type: q.type, count: +cnt.value, keep: keep }).then(function (j) {
            if (j.error) return toast(j.error, true);
            q.answers = imgs.concat(j.answers.map(function (a) { return { text: a.text, image: '', correct: !!a.correct }; }));
            if (q.type === 'single') { var f = false; q.answers.forEach(function (a) { if (a.correct && !f) f = true; else a.correct = false; }); }
            if (j.explanation && !(q.explanation || '').trim()) { q.explanation = j.explanation; var exEl = d.querySelector('[data-expl]'); if (exEl) exEl.value = j.explanation; }
            onChange(); drawAns();
            toast('Hotovo – zkontrolujte, která odpověď je označená jako správná.');
          });
        }));
        tools.appendChild(cnt);
        ans.appendChild(tools);
        if (keep0(q)) ans.appendChild(el('p', 'hint', 'Už vyplněné možnosti AI zachová a doplní zbytek.'));
      }
    }
    drawAns();

    var f3 = el('div', 'field', '<label>Vysvětlení správné odpovědi <span class="hint">(nepovinné; číslo slajdu zapište jako [S12] – student dostane odkaz)</span></label>');
    var ex = el('textarea'); ex.rows = 2; ex.value = q.explanation || ''; ex.dataset.expl = '1';
    ex.addEventListener('input', function () { q.explanation = ex.value; onChange(); });
    f3.appendChild(ex);
    var exb = el('button', 'btn btn-soft btn-sm ai-btn', '✨ Navrhnout vysvětlení'); exb.type = 'button';
    if (!T.ai) { exb.disabled = true; exb.title = 'Chybí klíč OpenAI v konfiguraci'; }
    exb.addEventListener('click', function () {
      if (!(q.text || '').trim()) return toast('Nejdřív napište zadání otázky.', true);
      var one = { type: q.type, text: q.text, image: q.image ? 1 : 0, answer_text: q.answer_text, rubric: q.rubric, cats: q.cats, answers: (q.answers || []).map(function (a) { return { text: a.text, image: a.image ? 1 : 0, correct: !!a.correct, group: a.group || 0 }; }) };
      if (q.type !== 'ai' && q.type !== 'text' && q.type !== 'sort' && !one.answers.some(function (a) { return a.correct && (a.text || a.image); })) return toast('Nejdřív označte správnou odpověď.', true);
      exb.disabled = true; var o = exb.innerHTML; exb.textContent = 'AI píše…';
      pstApi('admin/api/test/' + T.id + '/ai-explain', { question: one }).then(function (j) {
        exb.disabled = false; exb.innerHTML = o;
        if (j.error) return toast(j.error, true);
        if (ex.value.trim() && !confirm('Nahradit současné vysvětlení návrhem AI?\n\n' + j.explanation)) return;
        q.explanation = ex.value = j.explanation; onChange();
      });
    });
    var exr = el('div', 'btnrow'); exr.style.marginTop = '6px'; exr.appendChild(exb); f3.appendChild(exr);
    d.appendChild(f3);
    d.redrawAnswers = drawAns;
    return d;
  }

  function keep0(q) { return q.answers.some(function (a) { return (a.text || '').trim(); }) && q.answers.some(function (a) { return !(a.text || '').trim(); }); }
  function problem(q) {
    if (!(q.text || '').trim() && !q.image) return 'Doplňte zadání otázky (text nebo obrázek).';
    if (q.type === 'text') return (q.answer_text || '').trim() ? '' : 'Doplňte správnou odpověď.';
    if (q.type === 'ai') return '';
    if (q.type === 'sort') {
      if ((q.cats || []).filter(function (c) { return (c || '').trim(); }).length < 2) return 'Pojmenujte aspoň dvě skupiny.';
      if (q.answers.filter(function (a) { return (a.text || '').trim() || a.image; }).length < 2) return 'Přidejte aspoň dvě položky k roztřídění.';
      return '';
    }
    var filled = q.answers.filter(function (a) { return (a.text || '').trim() || a.image; });
    if (filled.length < 2) return 'Otázka potřebuje aspoň 2 vyplněné možnosti.';
    if (!filled.some(function (a) { return a.correct; })) return 'Označte správnou odpověď.';
    return '';
  }

  // ── seznam otázek
  function render() {
    box.innerHTML = '';
    var cnt = document.querySelector('[data-qcount]'); if (cnt) cnt.textContent = T.questions.length;
    T.questions.forEach(function (q, i) {
      var d = el('section', 'panel q-ed'); d.id = 'q-' + (i + 1);
      var head = el('div', 'q-ed-head');
      var left = el('span', 'eyebrow', 'Otázka ' + (i + 1) + (q.stat ? ' · <span style="color:var(--ok)">' + q.stat + '</span>' : ''));
      var sel = el('select', 'q-type-sel'); Object.keys(LBL).forEach(function (k) { var o = el('option', '', LBL[k]); o.value = k; if (k === q.type) o.selected = true; sel.appendChild(o); });
      sel.setAttribute('aria-label', 'Typ otázky');
      var act = el('span', 'q-ed-act', '<button type="button" class="btn btn-ghost btn-sm btn-icon" data-up aria-label="Nahoru">↑</button><button type="button" class="btn btn-ghost btn-sm btn-icon" data-down aria-label="Dolů">↓</button><button type="button" class="btn btn-ghost btn-sm btn-icon" data-del aria-label="Smazat otázku" style="color:var(--danger)">✕</button>');
      head.appendChild(left); head.appendChild(sel); head.appendChild(act); d.appendChild(head);
      var body = qBody(q, mark, 'e' + i); d.appendChild(body);
      sel.addEventListener('change', function () { setType(q, sel.value); mark(); render(); });
      act.querySelector('[data-del]').addEventListener('click', function () { if (confirm('Smazat otázku?')) { T.questions.splice(i, 1); mark(); render(); } });
      act.querySelector('[data-up]').addEventListener('click', function () { if (i) { T.questions.splice(i - 1, 0, T.questions.splice(i, 1)[0]); mark(); render(); } });
      act.querySelector('[data-down]').addEventListener('click', function () { if (i < T.questions.length - 1) { T.questions.splice(i + 1, 0, T.questions.splice(i, 1)[0]); mark(); render(); } });
      box.appendChild(d);
    });
    if (!T.questions.length) box.innerHTML = '<div class="empty">Test zatím nemá otázky. Přidejte první formulářem výše, vložte je z textu, nebo je nechte navrhnout AI.</div>';
  }

  // ── formulář nové otázky
  var nq = blankQ('single'), nqHost = document.querySelector('[data-newq-form]');
  function drawNew() { nqHost.innerHTML = ''; nqHost.appendChild(qBody(nq, function () {}, 'new')); }
  document.querySelectorAll('[name=nq-type]').forEach(function (r) {
    r.addEventListener('change', function () { if (r.checked) { setType(nq, r.value); drawNew(); } });
  });
  function resetNew() {
    var t = (document.querySelector('[name=nq-type]:checked') || {}).value || 'single';
    nq = blankQ(t); drawNew();
  }
  document.querySelector('[data-newq-clear]').addEventListener('click', resetNew);
  document.querySelector('[data-newq-add]').addEventListener('click', function () {
    var p = problem(nq); if (p) return toast(p, true);
    nq.answers = nq.answers.filter(function (a) { return (a.text || '').trim() || a.image; });
    T.questions.push(nq); var n = T.questions.length;
    resetNew(); mark(); render(); save(true).then(function (ok) { if (ok) toast('Otázka ' + n + ' přidána a uložena.'); });
    var nt = nqHost.querySelector('textarea'); if (nt) nt.focus();
  });
  drawNew();

  // ── rychlé zadání otázek z textu
  function parseQuick(txt) {
    var out = [], bad = 0;
    txt.replace(/\r/g, '').split(/\n\s*\n+/).forEach(function (block) {
      var lines = block.split('\n').map(function (l) { return l.trim(); }).filter(Boolean);
      if (!lines.length) return;
      var q = [], ans = [];
      lines.forEach(function (l) {
        var m;
        if ((m = /^(\*|\+|✓|✔|\(x\)|\[x\])\s*(.+)$/i.exec(l))) ans.push({ text: m[2].trim(), image: '', correct: true });
        else if ((m = /^(-|–|—|•|\( \)|\[ \])\s*(.+)$/.exec(l))) ans.push({ text: m[2].trim(), image: '', correct: false });
        else if ((m = /^[a-hA-H][).]\s+(.+)$/.exec(l)) && (q.length || ans.length)) { var t = m[1].trim(), c = /\s(\*|\(správně\)|✓)$/i.test(t); ans.push({ text: t.replace(/\s(\*|\(správně\)|✓)$/i, '').trim(), image: '', correct: c }); }
        else if (!ans.length) q.push(l.replace(/^\d+[).]\s*/, ''));
        else ans[ans.length - 1].text += ' ' + l;
      });
      if (!q.length || ans.length < 2) { bad++; return; }
      var nc = ans.filter(function (a) { return a.correct; }).length;
      if (!nc) bad++;
      out.push({ type: nc > 1 ? 'multi' : 'single', text: q.join('\n'), image: '', explanation: '', answer_text: '', answers: ans });
    });
    return { qs: out, bad: bad };
  }
  var qt = document.querySelector('[data-quick-text]'), qi = document.querySelector('[data-quick-info]');
  if (qt) {
    qt.addEventListener('input', function () {
      var p = parseQuick(qt.value);
      qi.textContent = qt.value.trim() ? 'Rozpoznáno ' + p.qs.length + ' ' + (p.qs.length === 1 ? 'otázka' : p.qs.length > 1 && p.qs.length < 5 ? 'otázky' : 'otázek') + (p.bad ? ' · ' + p.bad + ' bez správné odpovědi nebo nekompletní' : '') : '';
    });
    document.querySelector('[data-quick-go]').addEventListener('click', function () {
      var p = parseQuick(qt.value);
      if (!p.qs.length) return toast('Nenašel jsem žádnou otázku. Každá potřebuje zadání a aspoň 2 odpovědi začínající * nebo -.', true);
      Array.prototype.push.apply(T.questions, p.qs);
      qt.value = ''; qi.textContent = ''; mark(); render();
      save(true).then(function (ok) { if (ok) toast('Přidáno a uloženo: ' + p.qs.length + ' otázek.'); });
    });
  }

  // ── uložení (bez přenačtení stránky – nové otázky dostanou id)
  function save(quiet) {
    saved.textContent = 'Ukládám…';
    var payload = T.questions.map(function (q) { return { id: q.id, type: q.type, text: q.text, image: q.image || '', explanation: q.explanation, answer_text: q.answer_text, rubric: q.rubric || '', cats: q.cats || [], answers: q.answers }; });
    return pstApi('admin/api/test/' + T.id + '/save', { title: document.querySelector('[data-t-title]').value, description: document.querySelector('[data-t-desc]').value, pick_count: document.querySelector('[data-t-pick]').value, shuffle: document.querySelector('[data-t-shuffle]').checked, questions: payload }).then(function (j) {
      if (j.error) { saved.textContent = 'Chyba'; toast(j.error, true); return false; }
      if (j.ids) {
        var keep = [];
        T.questions.forEach(function (q, i) { if (j.ids[i]) { q.id = j.ids[i]; keep.push(q); } });
        if (keep.length !== T.questions.length) { T.questions = keep; render(); }
      }
      dirty = false; saved.textContent = 'Uloženo'; if (!quiet) toast('Test uložen.');
      return true;
    });
  }
  document.querySelector('[data-save]').addEventListener('click', function () {
    var bad = T.questions.map(function (q, i) { var p = problem(q); return p ? (i + 1) + ': ' + p : ''; }).filter(Boolean);
    if (bad.length && !confirm('Některé otázky nejsou kompletní:\n\n' + bad.slice(0, 8).join('\n') + (bad.length > 8 ? '\n…' : '') + '\n\nUložit i tak? (Otázky bez zadání se vynechají.)')) return;
    save(false);
  });
  ['[data-t-title]', '[data-t-desc]', '[data-t-pick]', '[data-t-shuffle]'].forEach(function (s) { var e = document.querySelector(s); if (e) e.addEventListener('input', mark); if (e) e.addEventListener('change', mark); });

  document.querySelector('[data-ai-go]').addEventListener('click', function () {
    var b = this; b.disabled = true; b.textContent = 'AI připravuje otázky…';
    pstApi('admin/api/test/' + T.id + '/ai', { pres_id: document.querySelector('[data-ai-pres]').value, count: document.querySelector('[data-ai-count]').value }).then(function (j) {
      b.disabled = false; b.textContent = 'Navrhnout otázky';
      if (j.error) return toast(j.error, true);
      j.questions.forEach(function (q) { q.answer_text = ''; q.image = ''; q.answers.forEach(function (a) { a.image = ''; }); T.questions.push(q); });
      mark(); render(); toast('Přidáno ' + j.questions.length + ' návrhů – zkontrolujte a uložte.');
    });
  });
  // ── kontrola celého testu AI + diskuse
  function dumpQs() { return T.questions.map(function (q) { return { type: q.type, text: q.text, image: q.image ? 1 : 0, explanation: q.explanation, answer_text: q.answer_text, rubric: q.rubric, cats: q.cats, answers: (q.answers || []).map(function (a) { return { text: a.text, image: a.image ? 1 : 0, correct: !!a.correct, group: a.group || 0 }; }) }; }); }
  var REVIEW = null, CHAT = [];
  var chatBox = document.querySelector('[data-ai-chat]'), chatLog = document.querySelector('[data-ai-chat-log]'), chatForm = document.querySelector('[data-ai-chat-form]');
  function chatAdd(role, text) {
    var m = el('div', 'ai-msg ai-msg-' + role); m.textContent = text; chatLog.appendChild(m); chatLog.scrollTop = chatLog.scrollHeight; return m;
  }
  function chatSend(text) {
    text = (text || '').trim(); if (!text || !REVIEW) return;
    CHAT.push({ role: 'user', content: text }); chatAdd('user', text);
    var wait = chatAdd('assistant', 'AI přemýšlí…'); wait.classList.add('wait');
    var ta = chatForm.querySelector('textarea'), btn = chatForm.querySelector('button'); btn.disabled = true;
    pstApi('admin/api/test/' + T.id + '/ai-discuss', { questions: dumpQs(), review: REVIEW, messages: CHAT }).then(function (j) {
      btn.disabled = false; wait.remove();
      if (j.error) { CHAT.pop(); return toast(j.error, true); }
      CHAT.push({ role: 'assistant', content: j.reply }); chatAdd('assistant', j.reply);
    });
  }
  if (chatForm) {
    chatForm.addEventListener('submit', function (e) { e.preventDefault(); var ta = chatForm.querySelector('textarea'); chatSend(ta.value); ta.value = ''; });
    chatForm.querySelector('textarea').addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); chatForm.dispatchEvent(new Event('submit', { cancelable: true })); } });
  }

  var rvb = document.querySelector('[data-ai-review]'), rvo = document.querySelector('[data-ai-review-out]');
  if (rvb) rvb.addEventListener('click', function () {
    if (!T.questions.length) return toast('Test zatím nemá otázky.', true);
    rvb.disabled = true; var o = rvb.textContent; rvb.textContent = 'AI kontroluje ' + T.questions.length + ' otázek…'; rvo.innerHTML = '';
    var qs = dumpQs();
    var lvEl = document.querySelector('[data-ai-level]');
    pstApi('admin/api/test/' + T.id + '/ai-review', { questions: qs, level: lvEl ? lvEl.value : 'normal' }).then(function (j) {
      rvb.disabled = false; rvb.textContent = o;
      if (j.error) return toast(j.error, true);
      REVIEW = { summary: j.summary, issues: j.issues }; CHAT = []; chatLog.innerHTML = ''; chatBox.hidden = false;
      var lv = { chyba: ['❗', 'Chyba'], upozorneni: ['⚠️', 'Upozornění'], tip: ['💡', 'Tip'] };
      var h = (j.summary ? '<p class="ai-rv-sum"></p>' : '') + (j.issues.length ? '' : '<p class="ai-rv-ok">✓ AI nenašla žádné problémy.</p>');
      rvo.innerHTML = h; if (j.summary) rvo.querySelector('.ai-rv-sum').textContent = j.summary;
      j.issues.forEach(function (it) {
        var d = el('div', 'ai-rv ai-rv-' + it.level);
        var hd = el('div', 'ai-rv-h'); hd.textContent = lv[it.level][0] + ' ' + lv[it.level][1] + (it.q ? ' · otázka ' + it.q : '');
        if (it.q && T.questions[it.q - 1]) { var go = el('button', 'linkish', 'přejít ›'); go.type = 'button'; go.addEventListener('click', function () { var t = document.getElementById('q-' + it.q); if (t) { t.scrollIntoView({ behavior: 'smooth', block: 'center' }); t.classList.add('q-flash'); setTimeout(function () { t.classList.remove('q-flash'); }, 1600); } }); hd.appendChild(go); }
        d.appendChild(hd);
        var p1 = el('p'); p1.textContent = it.text; d.appendChild(p1);
        if (it.fix) { var p2 = el('p', 'ai-rv-fix'); p2.textContent = '→ ' + it.fix; d.appendChild(p2); }
        var db = el('button', 'linkish ai-rv-disc', '💬 Nesouhlasím / diskutovat'); db.type = 'button';
        db.addEventListener('click', function () { var ta = chatForm.querySelector('textarea'); ta.value = 'K výtce u otázky ' + (it.q || '?') + ' („' + it.text.slice(0, 80) + (it.text.length > 80 ? '…' : '') + '“): '; chatBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); ta.focus(); ta.setSelectionRange(ta.value.length, ta.value.length); });
        d.appendChild(db);
        rvo.appendChild(d);
      });
    });
  });

  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  render();
})();
