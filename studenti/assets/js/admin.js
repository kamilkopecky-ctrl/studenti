/* Administrace: obecné akce (data-api, formuláře, řazení, úpravy na místě), nahrávání PPTX, ořez obrázku. */
(function () {
  'use strict';
  var P = window.PST;
  function api(path, body) { return pstApi(path, body); }

  // zapnutí / vypnutí předmětu v seznamu
  document.addEventListener('change', function (e) {
    var t = e.target.closest('[data-subject-toggle]');
    if (!t) return;
    var on = t.checked, row = t.closest('.li'), lbl = t.parentNode.querySelector('.switch-lbl');
    t.disabled = true;
    api('admin/api/subject/' + t.dataset.subjectToggle + '/toggle', { enabled: on }).then(function (j) {
      t.disabled = false;
      if (j.error) { t.checked = !on; return toast(j.error, true); }
      if (row) row.classList.toggle('li-off', !on);
      if (lbl) lbl.textContent = on ? 'zapnuto' : 'vypnuto';
      toast(on ? 'Předmět je zapnutý.' : 'Předmět je vypnutý – studenti ho vidí šedě.');
    });
  });

  // mobilní menu administrace
  var burger = document.querySelector('[data-adm-menu]');
  if (burger) burger.addEventListener('click', function () {
    var side = burger.closest('.adm-side'), open = !side.classList.contains('menu-open');
    side.classList.toggle('menu-open', open); burger.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  document.addEventListener('click', function (e) {
    // potvrzení u odesílacích tlačítek
    var c = e.target.closest('button[type=submit][data-confirm]');
    if (c && !confirm(c.dataset.confirm)) { e.preventDefault(); return; }
    var b = e.target.closest('[data-api],[data-url]');
    if (!b || b.tagName === 'FORM') return;
    e.preventDefault();
    if (b.dataset.confirm && !confirm(b.dataset.confirm)) return;
    var body = {}; try { body = JSON.parse(b.dataset.body || '{}'); } catch (er) {}
    b.disabled = true;
    var path = b.dataset.url || ('admin/api/' + b.dataset.api);
    api(path, body).then(function (j) {
      if (j.error) { b.disabled = false; return toast(j.error, true); }
      var then = b.dataset.then ? api(b.dataset.then, {}) : Promise.resolve();
      then.then(function () {
        if (b.hasAttribute('data-reload')) location.reload();
        else { b.disabled = false; toast('Hotovo.'); }
      });
    });
  });

  // formuláře přes API
  document.querySelectorAll('form[data-form]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = f.querySelector('[type=submit]'); if (btn) btn.disabled = true;
      var body;
      if (f.hasAttribute('data-json')) { body = {}; new FormData(f).forEach(function (v, k) { body[k] = v; }); }
      else body = new FormData(f);
      api('admin/api/' + f.dataset.form, body).then(function (j) {
        if (btn) btn.disabled = false;
        if (j.error) return toast(j.error, true);
        if (f.dataset.goTo && j.id) { location.href = P.base + '/' + f.dataset.goTo + j.id + (j.assets ? '?prevzit=1' : ''); return; }
        if (j.count != null) toast('Přidáno: ' + j.count);
        if (j.moved === 'material') { // odkaz na soubor skončil v Materiálech
          try { sessionStorage.setItem('pst-flash', j.external ? 'Soubor se nepodařilo stáhnout – uložil jsem ho do Materiálů jako odkaz.' : 'Šlo o soubor ke stažení – stáhl jsem ho a uložil do Materiálů.'); } catch (er) {}
          location.href = location.pathname + '?tab=files'; return;
        }
        if (f.hasAttribute('data-reload')) location.reload();
      });
    });
  });

  // řazení přetažením i šipkami (šipky fungují i na mobilu a tabletu)
  function saveOrder(list) {
    var type = list.dataset.sortable;
    var ids = Array.prototype.map.call(list.querySelectorAll('.li[data-id]'), function (x) { return +x.dataset.id; });
    var path = type === 'subject' ? 'admin/api/subject/sort' : type === 'pres' ? 'admin/api/pres/sort' : 'admin/api/' + type + '/0/sort';
    return api(path, { ids: ids, subject_id: list.dataset.subject }).then(function (j) { if (j.error) toast(j.error, true); else toast('Pořadí uloženo.'); });
  }
  function ordState(list) {
    var lis = list.querySelectorAll('.li[data-id]');
    lis.forEach(function (li, k) { var u = li.querySelector('[data-ord="up"]'), d = li.querySelector('[data-ord="down"]'); if (u) u.disabled = k === 0; if (d) d.disabled = k === lis.length - 1; });
  }
  document.querySelectorAll('[data-sortable]').forEach(function (list) {
    list.querySelectorAll('.li[data-id]').forEach(function (li) {
      if (li.querySelector('.ord')) return;
      var o = document.createElement('span'); o.className = 'ord';
      o.innerHTML = '<button type="button" class="btn btn-ghost btn-sm btn-icon" data-ord="up" aria-label="Posunout nahoru" title="Nahoru">▲</button><button type="button" class="btn btn-ghost btn-sm btn-icon" data-ord="down" aria-label="Posunout dolů" title="Dolů">▼</button>';
      var h = li.querySelector('.handle'); if (h) h.after(o); else li.insertBefore(o, li.firstChild);
    });
    ordState(list);
    list.addEventListener('click', function (e) {
      var b = e.target.closest('[data-ord]'); if (!b) return;
      e.preventDefault(); e.stopPropagation();
      var li = b.closest('.li'), sib;
      if (b.dataset.ord === 'up') { sib = li.previousElementSibling; while (sib && !sib.matches('.li[data-id]')) sib = sib.previousElementSibling; if (sib) list.insertBefore(li, sib); }
      else { sib = li.nextElementSibling; while (sib && !sib.matches('.li[data-id]')) sib = sib.nextElementSibling; if (sib) list.insertBefore(sib, li); }
      if (!sib) return;
      li.classList.add('moved'); setTimeout(function () { li.classList.remove('moved'); }, 600);
      ordState(list); b.focus(); saveOrder(list);
    });
  });
  // druh videa
  document.querySelectorAll('[data-video-cat],[data-link-cat]').forEach(function (s) {
    s.addEventListener('change', function () {
      api('admin/api/' + (s.dataset.videoCat ? 'video/' + s.dataset.videoCat : 'link/' + s.dataset.linkCat) + '/save', { category: s.value }).then(function (j) { if (j.error) return toast(j.error, true); location.reload(); });
    });
  });
  document.querySelectorAll('[data-sortable]').forEach(function (list) {
    var type = list.dataset.sortable, dragEl = null;
    list.querySelectorAll('.li').forEach(function (li) {
      var h = li.querySelector('.handle'); if (!h) return;
      h.addEventListener('mousedown', function () { li.draggable = true; });
      h.addEventListener('touchstart', function () { li.draggable = true; }, { passive: true });
      li.addEventListener('dragstart', function (e) { dragEl = li; li.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; });
      li.addEventListener('dragend', function () {
        li.classList.remove('drag'); li.draggable = false; dragEl = null;
        ordState(list); saveOrder(list);
      });
      li.addEventListener('dragover', function (e) {
        if (!dragEl || dragEl === li) return; e.preventDefault();
        var r = li.getBoundingClientRect();
        list.insertBefore(dragEl, e.clientY < r.top + r.height / 2 ? li : li.nextSibling);
      });
    });
  });

  // pořadí sekcí předmětu
  var secs = document.querySelector('[data-sections]');
  if (secs) {
    var dragS = null, out = document.querySelector('[data-sections-order]');
    secs.querySelectorAll('.li').forEach(function (li) {
      li.draggable = true;
      li.addEventListener('dragstart', function () { dragS = li; });
      li.addEventListener('dragover', function (e) { if (!dragS || dragS === li) return; e.preventDefault(); var r = li.getBoundingClientRect(); secs.insertBefore(dragS, e.clientY < r.top + r.height / 2 ? li : li.nextSibling); });
      li.addEventListener('dragend', function () { out.value = Array.prototype.map.call(secs.querySelectorAll('.li'), function (x) { return x.dataset.key; }).join(','); });
    });
  }

  // úpravy na místě (klik na název)
  document.querySelectorAll('[data-inline]').forEach(function (el) {
    el.title = 'Klikněte pro úpravu';
    el.classList.add('inline-edit');
    el.addEventListener('click', function () {
      if (el.querySelector('input')) return;
      var old = /klikněte a doplňte$/.test(el.textContent.trim()) ? '' : el.textContent.trim();
      var inp = document.createElement('input'); inp.className = 'input'; inp.value = old;
      el.textContent = ''; el.appendChild(inp); inp.focus(); inp.select();
      function done(save) {
        var v = inp.value.trim();
        if (!save || v === old) { el.textContent = old; return; }
        var body = {}; try { body = JSON.parse(el.dataset.extra || '{}'); } catch (e) {}
        body[el.dataset.field] = v;
        if (el.dataset.inline.indexOf('material/') === 0 || el.dataset.inline.indexOf('video/') === 0) { var fd = new FormData(); Object.keys(body).forEach(function (k) { if (body[k] != null) fd.append(k, body[k]); }); body = fd; }
        api('admin/api/' + el.dataset.inline, body).then(function (j) { if (j.error) { toast(j.error, true); el.textContent = old; } else { el.textContent = v; toast('Uloženo.'); } });
      }
      inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); done(true); } if (e.key === 'Escape') done(false); });
      inp.addEventListener('blur', function () { done(true); });
    });
  });

  // více řádků (alternativní názvy, kódy)
  document.addEventListener('click', function (e) {
    var add = e.target.closest('[data-add]');
    if (add && document.querySelector('[data-multi="' + add.dataset.add + '"]')) {
      var box = document.querySelector('[data-multi="' + add.dataset.add + '"]');
      var row = box.querySelector('.multi-row').cloneNode(true);
      row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
      box.appendChild(row); row.querySelector('input').focus();
    }
    var rm = e.target.closest('.multi [data-remove]');
    if (rm) { var r = rm.closest('.multi-row'); if (r.parentNode.querySelectorAll('.multi-row').length > 1) r.remove(); else r.querySelectorAll('input').forEach(function (i) { i.value = ''; }); }
    var gen = e.target.closest('[data-gen-code]');
    if (gen) api('admin/api/subject/0/code', {}).then(function (j) { if (j.code) gen.parentNode.querySelector('[data-code-input]').value = j.code; });
  });

  // přístup: zobrazit pole pro vlastní kód
  document.querySelectorAll('input[name=access]').forEach(function (r) { r.addEventListener('change', function () { var oc = document.querySelector('[data-own-code]'); if (oc) oc.hidden = document.querySelector('input[name=access]:checked').value !== 'own'; }); });

  // ořez náhledového obrázku na 16:9 v prohlížeči
  var pick = document.querySelector('[data-image-pick]');
  if (pick) {
    var fileIn = pick.querySelector('[data-file]'), prev = pick.querySelector('[data-prev]');
    fileIn.addEventListener('change', function () {
      var f = fileIn.files[0]; if (!f) return;
      var url = URL.createObjectURL(f), img = new Image();
      img.onload = function () {
        var ar = 16 / 9, iw = img.naturalWidth, ih = img.naturalHeight;
        var cw = Math.min(iw, ih * ar), ch = cw / ar, cx = (iw - cw) / 2, cy = (ih - ch) / 2;
        prev.innerHTML = ''; prev.style.cursor = 'grab'; prev.style.position = 'relative';
        var cv = document.createElement('canvas'); cv.width = 1600; cv.height = 900; cv.style.width = '100%'; cv.style.display = 'block'; cv.style.borderRadius = '12px';
        prev.appendChild(cv);
        var hint = document.createElement('p'); hint.className = 'hint'; hint.textContent = 'Výřez posunete tažením myší.'; prev.appendChild(hint);
        var ctx = cv.getContext('2d');
        function draw() { ctx.drawImage(img, cx, cy, cw, ch, 0, 0, 1600, 900); }
        draw();
        var d = null;
        cv.addEventListener('pointerdown', function (e) { d = { x: e.clientX, y: e.clientY, cx: cx, cy: cy }; cv.setPointerCapture(e.pointerId); });
        cv.addEventListener('pointermove', function (e) {
          if (!d) return; var k = cw / cv.clientWidth;
          cx = Math.max(0, Math.min(iw - cw, d.cx - (e.clientX - d.x) * k)); cy = Math.max(0, Math.min(ih - ch, d.cy - (e.clientY - d.y) * k)); draw();
        });
        cv.addEventListener('pointerup', function () { d = null; });
        pick.closest('form').addEventListener('submit', function (ev) {
          if (fileIn.dataset.cropped) return;
          ev.preventDefault();
          cv.toBlob(function (blob) {
            var dt = new DataTransfer(); dt.items.add(new File([blob], 'obrazek.webp', { type: 'image/webp' }));
            fileIn.files = dt.files; fileIn.dataset.cropped = '1'; ev.target.submit();
          }, 'image/webp', 0.88);
        });
      };
      img.src = url;
    });
  }

  // nahrání PPTX s průběhem
  var up = document.querySelector('[data-pptx-upload]');
  if (up) {
    var inp = up.querySelector('[data-file]'), box = up.querySelector('[data-progress]'), bar = box.querySelector('.progress span'), st = box.querySelector('[data-status]');
    function send(f, ftpName) {
      var nm = ftpName || f.name;
      if (!/\.pptx$/i.test(nm)) { toast(/\.ppt$/i.test(nm) ? 'Starý formát .ppt neumíme – uložte prezentaci v PowerPointu jako .pptx.' : 'Vyberte soubor .pptx.', true); return; }
      box.hidden = false; bar.style.width = '0%';
      var fd = new FormData(); if (ftpName) fd.append('file__ftp', ftpName); else fd.append('file', f); fd.append('subject_id', up.dataset.subject);
      st.textContent = ftpName ? 'Převádím ' + ftpName + '…' : 'Nahrávám ' + f.name + '…';
      window.pstStage(fd, function (p, msg) { bar.style.width = Math.round(p * 60) + '%'; st.textContent = msg; }).then(function (fd2) { sendXhr(fd2, nm, ftpName || (fd2 !== null && fd2.has('file__staged'))); }, function (e) { st.textContent = 'Nahrání se nepovedlo: ' + e.message; bar.style.width = '0%'; });
    }
    up.sendFtp = function (name) { send(null, name); };
    function sendXhr(fd, nm, already) {
      var f = { name: nm };
      var xhr = new XMLHttpRequest();
      xhr.open('POST', P.base + '/admin/api/pres/upload');
      xhr.setRequestHeader('X-CSRF', P.csrf); xhr.setRequestHeader('Accept', 'application/json');
      xhr.upload.onprogress = function (e) { if (!already && e.lengthComputable) { bar.style.width = Math.round(e.loaded / e.total * 60) + '%'; st.textContent = 'Nahrávám ' + f.name + '… ' + Math.round(e.loaded / e.total * 100) + ' %'; } };
      var fake = null;
      xhr.upload.onload = function () { var p = 60; st.textContent = 'Převádím slajdy (text, obrázky, poznámky)… u velkých prezentací to trvá i minutu.'; fake = setInterval(function () { p = Math.min(97, p + 1); bar.style.width = p + '%'; }, 600); };
      xhr.onload = function () {
        clearInterval(fake);
        var j = {}; try { j = JSON.parse(xhr.responseText); } catch (e) { j = { error: xhr.status === 413 ? 'Soubor je pro server příliš velký (upload_max_filesize).' : 'Server vrátil chybu ' + xhr.status + '.' }; }
        if (j.error) { st.textContent = j.error; bar.style.width = '0%'; return; }
        bar.style.width = '100%';
        st.innerHTML = '';
        var msg = document.createElement('span'); msg.textContent = 'Hotovo: ' + j.slides + ' slajdů. ';
        st.appendChild(msg);
        if (j.warnings && j.warnings.length) { var w = document.createElement('div'); w.className = 'alert alert-warn'; w.textContent = j.warnings.join(' '); st.appendChild(w); }
        var a = document.createElement('a'); a.className = 'btn btn-sun btn-sm'; a.href = P.base + '/admin/prezentace/' + j.id; a.textContent = 'Otevřít v editoru'; st.appendChild(a);
        setTimeout(function () { if (!(j.warnings && j.warnings.length)) location.href = a.href; }, 1200);
      };
      xhr.onerror = function () { clearInterval(fake); st.textContent = 'Nahrání selhalo – zkontrolujte připojení.'; };
      xhr.send(fd);
    }
    inp.addEventListener('change', function () { if (inp.files[0]) send(inp.files[0]); inp.value = ''; });
    up.addEventListener('dragover', function (e) { e.preventDefault(); up.classList.add('over'); });
    up.addEventListener('dragleave', function () { up.classList.remove('over'); });
    up.addEventListener('drop', function (e) { e.preventDefault(); up.classList.remove('over'); if (e.dataTransfer.files[0]) send(e.dataTransfer.files[0]); });
  }

  var att = document.querySelector('[data-attach]');
  if (att) att.addEventListener('submit', function (e) {
    e.preventDefault();
    api('admin/api/pres/' + att.pres.value + '/attach', { subject_id: document.querySelector('[data-pptx-upload]').dataset.subject }).then(function (j) { if (j.error) toast(j.error, true); else location.reload(); });
  });

  // AI návrh klíčových slov
  var aik = document.querySelector('[data-ai-keywords]');
  if (aik) aik.querySelector('[data-go]').addEventListener('click', function () {
    var b = this, out = aik.querySelector('[data-out]'); b.disabled = true; b.textContent = 'AI čte prezentace…';
    api('admin/api/keyword/0/ai', { subject_id: aik.dataset.subject }).then(function (j) {
      b.disabled = false; b.textContent = 'Navrhnout 15 pojmů';
      if (j.error) return toast(j.error, true);
      out.innerHTML = '';
      j.keywords.forEach(function (k) {
        var l = document.createElement('label'); l.className = 'check'; l.style.alignItems = 'flex-start';
        l.innerHTML = '<input type="checkbox" checked><span><b></b><br><small class="hint"></small></span>';
        l.querySelector('b').textContent = k.term; l.querySelector('small').textContent = k.definition || '';
        l._k = k; out.appendChild(l);
      });
      var add = document.createElement('button'); add.type = 'button'; add.className = 'btn btn-sun btn-sm'; add.textContent = 'Přidat vybrané';
      add.addEventListener('click', function () {
        var sel = Array.prototype.filter.call(out.querySelectorAll('label'), function (l) { return l.querySelector('input').checked; });
        var text = sel.map(function (l) { return l._k.term + ' – ' + (l._k.definition || ''); }).join('\n');
        api('admin/api/keyword/0/bulk', { subject_id: aik.dataset.subject, text: text }).then(function () { location.reload(); });
      });
      out.appendChild(add);
    });
  });

  // ── výběr hlasu ElevenLabs (Nastavení i editor prezentace)
  var voiceCache = null;
  function loadVoices(fresh) {
    if (voiceCache && !fresh) return voiceCache;
    voiceCache = api('admin/api/voices' + (fresh ? '?fresh=1' : ''));
    return voiceCache;
  }
  window.PST_voice = { current: '' };
  var player = null;
  function play(src, btn) {
    if (player) { player.pause(); if (player._btn) player._btn.classList.remove('is-playing'); if (player._btn === btn) { player = null; return; } }
    player = new Audio(src); player._btn = btn; btn.classList.add('is-playing');
    player.addEventListener('ended', function () { btn.classList.remove('is-playing'); player = null; });
    player.play().catch(function () { btn.classList.remove('is-playing'); toast('Ukázku se nepodařilo přehrát.', true); });
  }
  function initVoicePicker(box) {
    var sel = box.querySelector('[data-voice-select]'), info = box.querySelector('[data-voice-info]');
    var pv = box.querySelector('[data-voice-preview]'), tr = box.querySelector('[data-voice-try]');
    var list = [];
    function byId(id) { for (var i = 0; i < list.length; i++) if (list[i].id === id) return list[i]; return null; }
    function upd() {
      var v = byId(sel.value);
      pv.disabled = !(v && v.preview); tr.disabled = !sel.value;
      info.textContent = v ? (v.group + (v.info ? ' · ' + v.info : '')) : (sel.value ? 'Hlas podle ID (není v seznamu účtu)' : 'Zatím není vybrán žádný hlas.');
      window.PST_voice.current = sel.value;
    }
    function fill(j) {
      if (j.error) { sel.innerHTML = ''; var o = document.createElement('option'); o.value = sel.dataset.cur || ''; o.textContent = sel.dataset.cur ? 'Hlas ' + sel.dataset.cur + ' (seznam se nenačetl)' : 'Seznam se nenačetl'; sel.appendChild(o); addManual(); sel.value = sel.dataset.cur || ''; upd(); info.textContent = j.error; return; }
      list = j.voices || []; var cur = j.current || '';
      sel.innerHTML = '';
      var o0 = document.createElement('option'); o0.value = ''; o0.textContent = '— vyberte hlas —'; sel.appendChild(o0);
      var groups = {};
      list.forEach(function (v) {
        if (!groups[v.group]) { groups[v.group] = document.createElement('optgroup'); groups[v.group].label = v.group.charAt(0).toUpperCase() + v.group.slice(1) + ' hlasy'; sel.appendChild(groups[v.group]); }
        var o = document.createElement('option'); o.value = v.id; o.textContent = v.name + (v.info ? ' – ' + v.info : ''); groups[v.group].appendChild(o);
      });
      if (cur && !byId(cur)) { var oc = document.createElement('option'); oc.value = cur; oc.textContent = 'Vlastní ID: ' + cur; sel.appendChild(oc); }
      addManual();
      sel.value = cur;
      if (!list.length) info.textContent = 'Účet zatím nemá žádné hlasy.';
      upd();
    }
    function addManual() { var o = document.createElement('option'); o.value = '__manual'; o.textContent = '✎ Zadat ID hlasu ručně…'; sel.appendChild(o); }
    sel.dataset.cur = sel.value;
    loadVoices(false).then(fill);
    sel.addEventListener('change', function () {
      if (sel.value === '__manual') {
        var id = (prompt('ID hlasu z ElevenLabs (najdete ho u hlasu v sekci Voices):', sel.dataset.cur || '') || '').trim();
        if (!id) { sel.value = sel.dataset.cur || ''; return upd(); }
        var o = sel.querySelector('option[value="' + id.replace(/"/g, '') + '"]');
        if (!o) { o = document.createElement('option'); o.value = id; o.textContent = 'Vlastní ID: ' + id; sel.insertBefore(o, sel.querySelector('option[value="__manual"]')); }
        sel.value = id;
      }
      sel.dataset.cur = sel.value;
      upd();
      api('admin/api/voices/select', { voice_id: sel.value }).then(function (j) {
        if (j.error) return toast(j.error, true);
        document.querySelectorAll('[data-voice-picker] [data-voice-select]').forEach(function (o) { if (o !== sel) { o.value = sel.value; o.dispatchEvent(new Event('pst-sync')); } });
        voiceCache = null;
        toast(sel.value ? 'Hlas uložen: ' + (j.name || sel.value) : 'Hlas zrušen.');
      });
    });
    sel.addEventListener('pst-sync', upd);
    box.querySelector('[data-voice-refresh]').addEventListener('click', function () { sel.innerHTML = '<option>Načítám hlasy…</option>'; loadVoices(true).then(fill); });
    pv.addEventListener('click', function () { var v = byId(sel.value); if (v && v.preview) play(v.preview, pv); });
    tr.addEventListener('click', function () {
      if (!sel.value) return;
      var old = tr.innerHTML; tr.disabled = true; tr.textContent = 'Generuji ukázku…';
      api('admin/api/voices/try', { voice_id: sel.value, opts: window.PST_elevenOpts ? window.PST_elevenOpts() : null }).then(function (j) {
        tr.disabled = false; tr.innerHTML = old;
        if (j.error) return toast(j.error, true);
        play(j.audio, tr);
      });
    });
  }
  document.querySelectorAll('[data-voice-picker]').forEach(initVoicePicker);

  // ── model a nastavení hlasu ElevenLabs (Nastavení)
  var modelSel = document.querySelector('[data-eleven-model]');
  if (modelSel) {
    var desc = document.querySelector('[data-eleven-model-desc]');
    var showDesc = function () { var o = modelSel.selectedOptions[0]; desc.textContent = o ? (o.dataset.desc || '') : ''; };
    showDesc(); modelSel.addEventListener('change', showDesc);
    api('admin/api/voices/models').then(function (j) {
      if (j.error || !j.models || !j.models.length) return;
      var cur = modelSel.value; modelSel.innerHTML = '';
      j.models.forEach(function (m) {
        var o = document.createElement('option'); o.value = m.id; o.textContent = m.name + (m.cs ? '' : ' (bez češtiny)'); o.dataset.desc = m.desc + ' · ID: ' + m.id; modelSel.appendChild(o);
      });
      if (!modelSel.querySelector('option[value="' + cur + '"]')) { var o = document.createElement('option'); o.value = cur; o.textContent = cur; modelSel.appendChild(o); }
      modelSel.value = cur; showDesc();
    });
    var box = document.querySelector('[data-eleven-settings]');
    var fmt = function (r) { var out = box.querySelector('[data-out-for="' + r.id + '"]'); if (out) out.textContent = parseFloat(r.value).toFixed(2).replace('.', ','); };
    box.querySelectorAll('input[type=range]').forEach(function (r) { r.addEventListener('input', function () { fmt(r); }); });
    box.querySelector('[data-eleven-reset]').addEventListener('click', function () {
      var d = { 'el-stability': 0.5, 'el-similarity': 0.75, 'el-style': 0, 'el-speed': 1 };
      Object.keys(d).forEach(function (k) { var r = document.getElementById(k); r.value = d[k]; fmt(r); });
      box.querySelector('[name=eleven_boost]').checked = true;
    });
  }
  window.PST_elevenOpts = function () {
    if (!modelSel) return null;
    var g = function (n) { var el = document.querySelector('[name="eleven_' + n + '"]'); return el ? el.value : ''; };
    return { model: modelSel.value, stability: g('stability'), similarity: g('similarity'), style: g('style'), speed: g('speed'), boost: document.querySelector('[name=eleven_boost]').checked ? 1 : 0 };
  };

  // ── sylabus: průběžný náhled a uložení
  var syl = document.querySelector('[data-syllabus]');
  if (syl) {
    var prev = document.querySelector('[data-syllabus-preview]'), st = document.querySelector('[data-syllabus-state]'), pt = null, dirtyS = false;
    syl.addEventListener('input', function () {
      dirtyS = true; st.textContent = 'Neuloženo';
      clearTimeout(pt); pt = setTimeout(function () { api('admin/api/subject/' + syl.dataset.syllabus + '/md-preview', { text: syl.value }).then(function (j) { if (j.html !== undefined) prev.innerHTML = j.html || '<p class="hint">Zatím prázdné.</p>'; }); }, 400);
    });
    document.querySelector('[data-syllabus-save]').addEventListener('click', function () {
      st.textContent = 'Ukládám…';
      api('admin/api/subject/' + syl.dataset.syllabus + '/syllabus', { syllabus: syl.value }).then(function (j) {
        if (j.error) { st.textContent = ''; return toast(j.error, true); }
        dirtyS = false; st.textContent = 'Uloženo'; toast('Sylabus uložen.');
      });
    });
    window.addEventListener('beforeunload', function (e) { if (dirtyS) { e.preventDefault(); e.returnValue = ''; } });
    var sai = document.querySelector('[data-syllabus-ai]');
    if (sai) sai.addEventListener('click', function () {
      if (syl.value.trim() && !confirm('Nahradit současný text sylabu návrhem AI? (Před uložením ho můžete upravit; neuložený návrh zmizí po obnovení stránky.)')) return;
      var old = sai.innerHTML; sai.disabled = true; sai.textContent = 'AI čte prezentace a píše sylabus…';
      var ins = document.querySelector('[data-syllabus-instr]');
      pstApi('admin/api/subject/' + syl.dataset.syllabus + '/ai-syllabus', { instructions: ins ? ins.value : '' }).then(function (j) {
        sai.disabled = false; sai.innerHTML = old;
        if (j.error) return toast(j.error, true);
        syl.value = j.syllabus; syl.dispatchEvent(new Event('input'));
        toast('Návrh sylabu je hotový – zkontrolujte ho a uložte.');
      });
    });
  }
  // ── veřejné sdílení prezentace (seznam v předmětu)
  document.querySelectorAll('[data-pres-share]').forEach(function (cb) {
    cb.addEventListener('change', function () {
      var on = cb.checked, lbl = cb.parentNode.querySelector('.switch-lbl');
      api('admin/api/share/0/pres-toggle', { pres_id: +cb.dataset.presShare, active: on ? 1 : 0 }).then(function (j) {
        if (j.error) { cb.checked = !on; return toast(j.error, true); }
        lbl.textContent = on ? '🌐 sdíleno veřejně' : 'nesdíleno mimo kurz';
        if (on && j.url) { (navigator.clipboard ? navigator.clipboard.writeText(j.url) : Promise.reject()).then(function () { toast('Sdílení zapnuto – odkaz je zkopírovaný: ' + j.url); }, function () { toast('Sdílení zapnuto: ' + j.url); }); }
        else toast('Veřejné sdílení vypnuto – odkazy teď nefungují (zapnout jde kdykoli).');
      });
    });
  });

  // ── Microsoft Teams
  var tf = document.querySelector('[data-teams-form]');
  if (tf) {
    var tst = document.querySelector('[data-teams-state]');
    var ta = document.querySelector('[data-teams-auto]');
    if (ta) ta.addEventListener('change', function () { document.querySelector('[data-teams-ev]').hidden = !ta.checked; });
    var tval = function () { return { webhook: tf.webhook.value.trim(), auto: ta && ta.checked ? 1 : 0, events: Array.prototype.map.call(tf.querySelectorAll('[name=events]:checked'), function (x) { return x.value; }) }; };
    tf.addEventListener('submit', function (e) {
      e.preventDefault(); tst.textContent = 'Ukládám…';
      api('admin/api/subject/' + tf.dataset.teamsForm + '/teams', tval()).then(function (j) { if (j.error) { tst.textContent = ''; return toast(j.error, true); } toast(tval().webhook ? 'Uloženo – nové věci se budou oznamovat do Teams.' : 'Upozornění do Teams vypnuta.'); setTimeout(function () { location.reload(); }, 700); });
    });
    document.querySelector('[data-teams-test]').addEventListener('click', function () {
      var b = this; b.disabled = true; tst.textContent = 'Posílám…';
      api('admin/api/subject/' + tf.dataset.teamsForm + '/teams-test', tval()).then(function (j) { b.disabled = false; tst.textContent = ''; if (j.error) return toast(j.error, true); toast('Zkušební zpráva: ' + (j.msg || 'odesláno') + ' Podívejte se do Teams.'); });
    });
    var toff = document.querySelector('[data-teams-off]');
    if (toff) toff.addEventListener('click', function () { if (!confirm('Vypnout upozornění do Teams pro tento předmět?')) return; tf.webhook.value = ''; tf.dispatchEvent(new Event('submit', { cancelable: true })); });
  }
  // ── vlastní zpráva studentům (Teams + oznámení na stránce předmětu)
  var tm = document.querySelector('[data-tmsg]');
  if (tm) {
    var d = new Date(), dn = ['ne', 'po', 'út', 'st', 'čt', 'pá', 'so'][d.getDay()] + ' ' + d.getDate() + '. ' + (d.getMonth() + 1) + '.';
    var PRE = {
      cancel: ['Dnešní výuka se ruší', 'Dnešní výuka (' + dn + ') se ruší. Náhradní termín a další postup upřesním.', true],
      online: ['Dnešní výuka bude online', 'Dnešní výuka (' + dn + ') proběhne online v Teams. Odkaz na schůzku najdete v kalendáři týmu.', true],
      room: ['Změna místnosti', 'Dnešní výuka (' + dn + ') proběhne v učebně … ', true],
      remind: ['Připomínka', '', false]
    };
    tm.querySelectorAll('[data-preset]').forEach(function (b) {
      b.addEventListener('click', function () {
        var p = PRE[b.dataset.preset];
        tm.querySelector('[data-tm-title]').value = p[0]; tm.querySelector('[data-tm-text]').value = p[1]; tm.querySelector('[data-tm-urgent]').checked = p[2];
        var t = tm.querySelector('[data-tm-text]'); t.focus(); t.setSelectionRange(t.value.length, t.value.length);
      });
    });
    tm.querySelector('[data-tm-send]').addEventListener('click', function () {
      var btn = this, q = function (s) { return tm.querySelector(s); };
      var body = { title: q('[data-tm-title]').value, text: q('[data-tm-text]').value, urgent: q('[data-tm-urgent]').checked,
        teams: !!(q('[data-tm-teams]') && q('[data-tm-teams]').checked), notice: q('[data-tm-notice]').value,
        hooks: q('[data-tm-hooks]') ? [].filter.call(q('[data-tm-hooks]').querySelectorAll('input'), function (x) { return x.checked; }).map(function (x) { return +x.value; }) : [],
        also: q('[data-tm-also]') ? [].filter.call(q('[data-tm-also]').querySelectorAll('input'), function (x) { return x.checked; }).map(function (x) { return +x.value; }) : [] };
      if (!body.title.trim() && !body.text.trim()) return toast('Napište text zprávy.', true);
      if (!body.teams && !body.notice) return toast('Zvolte, kam zprávu poslat – do Teams nebo na stránku předmětu.', true);
      if (q('[data-tm-hooks]') && body.teams && !body.hooks.length) return toast('Vyberte aspoň jeden kanál.', true);
      if (!confirm('Odeslat zprávu studentům' + (body.also.length ? ' (i do dalších ' + body.also.length + ' předmětů)' : '') + '?')) return;
      btn.disabled = true; btn.textContent = 'Odesílám…';
      api('admin/api/subject/' + tm.dataset.tmsg + '/teams-message', body).then(function (j) {
        btn.disabled = false; btn.textContent = 'Odeslat zprávu';
        if (j.error) return toast(j.error, true);
        toast(j.msg || 'Odesláno.'); setTimeout(function () { location.reload(); }, 2200);
      });
    });
  }

  var tsb = document.querySelector('[data-teams-send]');
  if (tsb) {
    var titems = function () { return Array.prototype.map.call(document.querySelectorAll('[data-teams-item]:checked'), function (x) { return x.value; }); };
    tsb.addEventListener('click', function () {
      var msg = document.querySelector('[data-teams-msg]').value, it = titems();
      if (!it.length && !msg.trim()) return toast('Zaškrtněte novinky nebo napište vzkaz.', true);
      tsb.disabled = true; tsb.textContent = 'Odesílám…';
      api('admin/api/subject/' + tsb.dataset.sid + '/teams-send', { items: it, message: msg }).then(function (j) {
        tsb.disabled = false; tsb.textContent = 'Odeslat do Teams';
        if (j.error) return toast(j.error, true);
        toast(j.msg || 'Odesláno do Teams.'); setTimeout(function () { location.reload(); }, 1400);
      });
    });
    var tsk = document.querySelector('[data-teams-skip]');
    if (tsk) tsk.addEventListener('click', function () {
      var it = titems(); if (!it.length) return toast('Nic není zaškrtnuté.', true);
      api('admin/api/subject/' + tsb.dataset.sid + '/teams-skip', { items: it }).then(function (j) { if (j.error) return toast(j.error, true); location.reload(); });
    });
  }
  var cl = document.querySelector('[data-copy-link]');
  if (cl) cl.addEventListener('click', function () {
    var i = document.querySelector('[data-teams-link]'); i.select();
    (navigator.clipboard ? navigator.clipboard.writeText(i.value) : Promise.reject()).then(function () { toast('Odkaz zkopírován.'); }, function () { document.execCommand('copy'); toast('Odkaz zkopírován.'); });
  });

  // ── úvodní slovo k předmětu
  var sw = document.querySelector('[data-subject-welcome]');
  if (sw) {
    var swSt = document.querySelector('[data-sw-state]'), swPrev = document.querySelector('[data-sw-preview]'), swT = null, swDirty = false;
    var swUpd = function () { clearTimeout(swT); swT = setTimeout(function () { api('admin/api/subject/0/md-preview', { text: sw.value }).then(function (j) { if (j.html !== undefined) swPrev.innerHTML = j.html || '<p class="hint">Zatím prázdné – na webu se nezobrazí.</p>'; }); }, 400); };
    sw.addEventListener('input', function () { swDirty = true; swSt.textContent = 'Neuloženo'; swUpd(); });
    document.querySelector('[data-sw-save]').addEventListener('click', function () {
      swSt.textContent = 'Ukládám…';
      api('admin/api/subject/' + sw.dataset.subjectWelcome + '/welcome', { welcome: sw.value }).then(function (j) { if (j.error) { swSt.textContent = ''; return toast(j.error, true); } swDirty = false; swSt.textContent = 'Uloženo'; toast('Úvodní slovo uloženo.'); });
    });
    var swAi = document.querySelector('[data-sw-ai]');
    swAi.addEventListener('click', function () {
      if (sw.value.trim() && !confirm('Nahradit současné úvodní slovo návrhem AI?')) return;
      var old = swAi.innerHTML; swAi.disabled = true; swAi.textContent = 'Píšu…';
      var ins = document.querySelector('[data-sw-instr]');
      pstApi('admin/api/subject/' + sw.dataset.subjectWelcome + '/ai-welcome', { instructions: ins ? ins.value : '' }).then(function (j) {
        swAi.disabled = false; swAi.innerHTML = old;
        if (j.error) return toast(j.error, true);
        sw.value = j.welcome; swDirty = true; swSt.textContent = 'Neuloženo – zkontrolujte a uložte'; swUpd();
      });
    });
    window.addEventListener('beforeunload', function (e) { if (swDirty) { e.preventDefault(); e.returnValue = ''; } });
  }

  // ── dovednosti: odkaz „kde to najde“
  var ocl = document.querySelector('[data-oc-link]');
  if (ocl) ocl.addEventListener('change', function () { document.querySelector('[data-oc-slide]').hidden = ocl.value.indexOf('/prezentace/') < 0; });
  document.querySelectorAll('[data-oc-row]').forEach(function (s) {
    s.addEventListener('change', function () {
      api('admin/api/outcome/' + s.dataset.ocRow + '/save', { link: s.value }).then(function (j) { if (j.error) toast(j.error, true); else toast('Odkaz uložen.'); });
    });
  });

  // ── soubory nahrané přes FTP do storage/ftp/ – výběr v nabídce
  function fmtSize(b) { return b > 1073741824 ? (b / 1073741824).toFixed(1) + ' GB' : b > 1048576 ? Math.round(b / 1048576) + ' MB' : Math.round(b / 1024) + ' kB'; }
  document.querySelectorAll('[data-ftp-pick]').forEach(function (box) {
    var sel = box.querySelector('select'), form = box.closest('form'), field = box.dataset.ftpPick;
    var load = function () {
      api('admin/api/upload/ftp?ext=' + encodeURIComponent(box.dataset.ext || '')).then(function (j) {
        var cur = sel.value; sel.innerHTML = '<option value="">— nebo soubor nahraný přes FTP —</option>';
        (j.files || []).forEach(function (f) { var o = document.createElement('option'); o.value = f.name; o.textContent = f.name + ' (' + fmtSize(f.size) + ')'; sel.appendChild(o); });
        if (!(j.files || []).length) { var o = document.createElement('option'); o.disabled = true; o.textContent = 'Složka storage/ftp/ je zatím prázdná'; sel.appendChild(o); }
        sel.value = cur;
      });
    };
    load();
    var rb = box.querySelector('[data-ftp-reload]'); if (rb) rb.addEventListener('click', load);
    sel.addEventListener('change', function () {
      if (form) { var fi = form.querySelector('input[type=file][name="' + field + '"]'); if (fi) { fi.required = !sel.value && fi.dataset.wasRequired === '1'; if (sel.value) fi.value = ''; } }
      var go = box.querySelector('[data-ftp-go]'); if (go) go.disabled = !sel.value;
    });
    if (form) { var fi0 = form.querySelector('input[type=file][name="' + field + '"]'); if (fi0 && fi0.required) fi0.dataset.wasRequired = '1'; }
    var go = box.querySelector('[data-ftp-go]');
    if (go) go.addEventListener('click', function () { var up2 = box.closest('[data-pptx-upload]'); if (up2 && up2.sendFtp && sel.value) up2.sendFtp(sel.value); });
  });

  // ── záloha: velký ZIP pošleme po kouscích
  var bform = document.querySelector('form[action$="admin/zaloha/import"]');
  if (bform) bform.addEventListener('submit', function (e) {
    var fi = bform.querySelector('input[type=file][name=file]');
    if (bform.dataset.staged || !fi || !fi.files[0] || !P.chunk || fi.files[0].size < (P.directMax || 0) * 0.95) return;
    e.preventDefault();
    var fd = new FormData(); fd.append('file', fi.files[0]);
    var note = document.createElement('p'); note.className = 'hint'; bform.appendChild(note);
    window.pstStage(fd, function (p, msg) { note.textContent = msg; }).then(function (fd2) {
      var h = document.createElement('input'); h.type = 'hidden'; h.name = 'file__staged'; h.value = fd2.get('file__staged'); bform.appendChild(h);
      fi.value = ''; bform.dataset.staged = '1'; note.textContent = 'Nahráno, importuji…'; bform.submit();
    }, function (er) { note.textContent = 'Nahrání se nepovedlo: ' + er.message; });
  });

  // ── zpráva přenesená přes přesměrování
  try { var fl = sessionStorage.getItem('pst-flash'); if (fl) { sessionStorage.removeItem('pst-flash'); setTimeout(function () { toast(fl); }, 300); } } catch (er) {}

  // ── druh materiálu
  document.querySelectorAll('[data-mat-cat]').forEach(function (d) {
    d.querySelector('[data-mat-cat-save]').addEventListener('click', function () {
      var v = Array.prototype.map.call(d.querySelectorAll('input:checked'), function (i) { return i.value; });
      if (!v.length) return toast('Zaškrtněte aspoň jeden druh.', true);
      var fd = new FormData(); fd.append('category', v.join(','));
      api('admin/api/material/' + d.dataset.matCat + '/save', fd).then(function (j) { if (j.error) return toast(j.error, true); location.reload(); });
    });
  });

  // ── odkazy na soubory → Materiály
  var lm = document.querySelector('[data-links-move]');
  if (lm) lm.addEventListener('click', function () {
    lm.disabled = true; lm.textContent = 'Stahuji soubory…';
    api('admin/api/link/0/to-materials', { subject_id: lm.dataset.linksMove }).then(function (j) {
      if (j.error) { lm.disabled = false; lm.textContent = 'Přesunout do Materiálů'; return toast(j.error, true); }
      try { sessionStorage.setItem('pst-flash', 'Přesunuto ' + j.moved + ' do Materiálů' + (j.external ? ' (' + j.external + ' se nepodařilo stáhnout, zůstaly jako odkaz)' : '') + '.'); } catch (er) {}
      location.href = location.pathname + '?tab=files';
    });
  });

  // ── náhledy titulních stran PDF: vykreslí je prohlížeč (pdf.js) a uloží na server
  var pdfRows = document.querySelectorAll('[data-pdf-thumb]');
  if (pdfRows.length && window.Promise) {
    import(P.base + '/assets/vendor/pdfjs/pdf.min.js').then(function (pdfjs) {
      pdfjs.GlobalWorkerOptions.workerSrc = P.base + '/assets/vendor/pdfjs/pdf.worker.min.js';
      var chain = Promise.resolve();
      pdfRows.forEach(function (row) {
        chain = chain.then(function () {
          return pdfjs.getDocument({ url: row.dataset.pdfThumb, disableAutoFetch: true, disableStream: false }).promise.then(function (doc) { return doc.getPage(1); }).then(function (page) {
            var vp1 = page.getViewport({ scale: 1 }), scale = 600 / vp1.width, vp = page.getViewport({ scale: scale });
            var c = document.createElement('canvas'); c.width = Math.round(vp.width); c.height = Math.round(vp.height);
            var ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
            return page.render({ canvasContext: ctx, viewport: vp }).promise.then(function () {
              return new Promise(function (res) { c.toBlob(res, 'image/webp', 0.85); });
            });
          }).then(function (blob) {
            if (!blob) return;
            var fd = new FormData(); fd.append('file', blob, 'nahled.webp');
            return api('admin/api/material/' + row.dataset.id + '/thumb', fd).then(function (j) {
              if (j.thumb) { var t = row.querySelector('.mat-thumb-s'); if (t) t.innerHTML = '<img src="' + j.thumb + '" alt="">'; row.removeAttribute('data-pdf-thumb'); }
            });
          }).catch(function () {});
        });
      });
    }).catch(function () {});
  }

  // ── zobrazení prezentací a videí studentům (zapnout/vypnout, naplánovat)
  document.querySelectorAll('[data-vis]').forEach(function (v) {
    var on = v.querySelector('[data-vis-on]'), lbl = v.querySelector('.switch-lbl'), from = v.querySelector('[data-vis-from]'), when = v.querySelector('[data-vis-when]');
    var send = function (body) {
      if (v.dataset.vis === 'pres') return api('admin/api/pres/' + v.dataset.id + '/visibility', Object.assign({ subject_id: v.dataset.subject }, body));
      var fd = new FormData(); Object.keys(body).forEach(function (k) { fd.append(k, body[k]); });
      return api('admin/api/video/' + v.dataset.id + '/save', fd);
    };
    var row = v.closest('.li');
    var paint = function () { lbl.textContent = on.checked ? 'zobrazeno' : 'skryto'; if (row) row.classList.toggle('li-off', !on.checked); };
    paint();
    on.addEventListener('change', function () {
      send({ hidden: on.checked ? 0 : 1 }).then(function (j) {
        if (j.error) { on.checked = !on.checked; return toast(j.error, true); }
        paint(); toast(on.checked ? 'Studenti to teď vidí.' : 'Skryto – studenti to zatím nevidí.');
      });
    });
    v.querySelector('[data-vis-save]').addEventListener('click', function () {
      send({ visible_from: from.value }).then(function (j) {
        if (j.error) return toast(j.error, true);
        var d = from.value ? new Date(from.value) : null;
        when.textContent = d && d > new Date() ? d.getDate() + '. ' + (d.getMonth() + 1) + '. ' + ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2) : '';
        v.querySelector('details').open = false;
        toast(d && d > new Date() ? 'Studentům se zobrazí ' + d.toLocaleString('cs-CZ', { dateStyle: 'medium', timeStyle: 'short' }) + '.' : 'Zveřejnění bez data – platí přepínač.');
      });
    });
  });

  // ── úprava položky přímo v seznamu (materiály, videa, odkazy)
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-edit-toggle]'); if (!b) return;
    var row = b.closest('.li'), f = row && row.querySelector('.li-edit'); if (!f) return;
    f.hidden = !f.hidden; row.classList.toggle('editing', !f.hidden);
    if (!f.hidden) { var i = f.querySelector('input[name=title]'); if (i) i.focus(); }
  });

  // ── převzetí materiálů z jiných předmětů
  var mt = document.querySelector('[data-mat-take]');
  if (mt) {
    var q = mt.querySelector('[data-mat-take-q]');
    q.addEventListener('input', function () {
      var nz = function (x) { return String(x).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
      var v = nz(q.value.trim());
      mt.querySelectorAll('label[data-hay]').forEach(function (l) { l.hidden = v && nz(l.dataset.hay).indexOf(v) < 0; });
    });
    mt.querySelector('[data-mat-take-go]').addEventListener('click', function () {
      var ids = Array.prototype.map.call(mt.querySelectorAll('input[type=checkbox]:checked'), function (c) { return +c.value; });
      if (!ids.length) return toast('Zaškrtněte materiály, které chcete převzít.', true);
      api('admin/api/material/0/attach', { subject_id: mt.dataset.matTake, ids: ids }).then(function (j) {
        if (j.error) return toast(j.error, true);
        try { sessionStorage.setItem('pst-flash', 'Převzato ' + j.count + ' materiálů.'); } catch (er) {}
        location.reload();
      });
    });
  }
})();

/* Pořadí menu předmětu pro studenty (obsah předmětu → ↕ Pořadí menu) */
(function () {
  var box = document.querySelector('[data-menu-order]'); if (!box) return;
  var list = box.querySelector('[data-mo-list]'), st = box.querySelector('[data-mo-state]'), drag = null;
  var dirty = function () { st.textContent = 'Neuloženo – nezapomeňte uložit.'; };
  list.addEventListener('click', function (e) {
    var b = e.target.closest('[data-mo]'); if (!b) return;
    var li = b.closest('.mo-item'), sib = b.dataset.mo === 'up' ? li.previousElementSibling : li.nextElementSibling;
    if (!sib) return;
    if (b.dataset.mo === 'up') list.insertBefore(li, sib); else list.insertBefore(sib, li);
    b.focus(); dirty();
  });
  list.addEventListener('change', dirty);
  list.querySelectorAll('.mo-item').forEach(function (li) {
    li.addEventListener('dragstart', function (e) { drag = li; li.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; });
    li.addEventListener('dragend', function () { li.classList.remove('drag'); drag = null; dirty(); });
    li.addEventListener('dragover', function (e) { if (!drag || drag === li) return; e.preventDefault(); var r = li.getBoundingClientRect(); list.insertBefore(drag, e.clientY < r.top + r.height / 2 ? li : li.nextSibling); });
  });
  box.querySelector('[data-mo-save]').addEventListener('click', function () {
    var order = [], on = [];
    list.querySelectorAll('.mo-item').forEach(function (li) { order.push(li.dataset.key); if (li.querySelector('input').checked) on.push(li.dataset.key); });
    pstApi('admin/api/subject/' + box.dataset.menuOrder + '/sections', { order: order, on: on }).then(function (j) {
      if (j.error) return toast(j.error, true);
      toast('Pořadí menu uloženo – studenti ho uvidí hned.'); st.textContent = '';
      setTimeout(function () { location.reload(); }, 700);
    });
  });
})();
