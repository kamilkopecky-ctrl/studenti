/* Společné chování: režim, přítomnost, filtry, statistiky. */
(function () {
  'use strict';
  var P = window.PST || { base: '' };
  var url = function (p) { return P.base + '/' + p.replace(/^\//, ''); };

  /**
   * Velké soubory v FormData pošle předem po kouscích (obejde limit hostingu pro jeden požadavek)
   * a nahradí je polem „<pole>__staged“. onProgress(0–1, popis) je nepovinné.
   */
  window.pstStage = function (fd, onProgress) {
    if (!(fd instanceof FormData) || !P.chunk) return Promise.resolve(fd);
    var big = [];
    fd.forEach(function (v, k) { if (v instanceof Blob && v.size > Math.max(P.directMax || 0, 1048576) * 0.95) big.push([k, v]); });
    if (!big.length) return Promise.resolve(fd);
    var all = big.reduce(function (s, b) { return s + b[1].size; }, 0), sent = 0;
    var tokenOf = function () { var a = new Uint8Array(16); (window.crypto || window.msCrypto).getRandomValues(a); return Array.prototype.map.call(a, function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''); };
    var sendChunk = function (file, token, i, total, tries) {
      var start = i * P.chunk, part = file.slice(start, Math.min(file.size, start + P.chunk));
      var c = new FormData();
      c.append('token', token); c.append('index', i); c.append('total', total); c.append('offset', start); c.append('size', file.size); c.append('name', file.name || 'soubor');
      c.append('chunk', part, 'chunk');
      return fetch(url('admin/api/upload/chunk'), { method: 'POST', body: c, credentials: 'same-origin', headers: { 'X-CSRF': P.csrf, 'Accept': 'application/json' } })
        .then(function (r) { return r.json().catch(function () { return { error: 'Server vrátil chybu ' + r.status + '.' }; }); })
        .catch(function () { return { error: 'Spojení se přerušilo.', retry: true }; })
        .then(function (j) {
          if (j.error) { if (tries < 3) return new Promise(function (res) { setTimeout(res, 1500 * (tries + 1)); }).then(function () { return sendChunk(file, token, i, total, tries + 1); }); throw new Error(j.error); }
          sent += part.size; if (onProgress) onProgress(sent / all, 'Nahrávám ' + (file.name || 'soubor') + '… ' + Math.round(sent / all * 100) + ' %');
          return j;
        });
    };
    var chain = Promise.resolve();
    big.forEach(function (b) {
      chain = chain.then(function () {
        var file = b[1], token = tokenOf(), total = Math.max(1, Math.ceil(file.size / P.chunk)), i = 0;
        var next = function () { return sendChunk(file, token, i, total, 0).then(function () { i++; if (i < total) return next(); }); };
        return next().then(function () { fd.delete(b[0]); fd.append(b[0] + '__staged', token); });
      });
    });
    return chain.then(function () { return fd; });
  };

  window.pstApi = function (path, data, method) {
    if (data instanceof FormData && P.chunk) {
      var needs = false; data.forEach(function (v) { if (v instanceof Blob && v.size > Math.max(P.directMax || 0, 1048576) * 0.95) needs = true; });
      if (needs) return window.pstStage(data, function (p, msg) { if (window.toast && !window._pstStageToast) { window._pstStageToast = 1; toast('Velký soubor nahrávám po částech…'); } }).then(function (fd) { window._pstStageToast = 0; return window.pstApi(path, fd, method); }, function (e) { window._pstStageToast = 0; return { error: e.message }; });
    }
    var opt = { method: method || (data ? 'POST' : 'GET'), headers: { 'Accept': 'application/json', 'X-CSRF': P.csrf }, credentials: 'same-origin' };
    if (data instanceof FormData) opt.body = data;
    else if (data) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(data); }
    return fetch(url(path), opt).then(function (r) {
      return r.json().catch(function () { return { error: 'Server vrátil neočekávanou odpověď (' + r.status + ').' }; }).then(function (j) { if (!r.ok && !j.error) j.error = 'Chyba ' + r.status; return j; });
    }).catch(function () { return { error: 'Nepodařilo se spojit se serverem.' }; });
  };

  window.toast = function (msg, err) {
    var t = document.createElement('div');
    t.className = 'toast' + (err ? ' err' : '');
    t.setAttribute('role', err ? 'alert' : 'status');
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, err ? 5000 : 2600);
  };

  window.pstEvent = function (type, objType, objId, sub, value, source) {
    var body = JSON.stringify({ type: type, object_type: objType, object_id: objId, sub: sub || null, value: value == null ? null : value, source: source || 'web' });
    try {
      if (navigator.sendBeacon) { navigator.sendBeacon(url('api/event'), new Blob([body], { type: 'application/json' })); return; }
    } catch (e) {}
    fetch(url('api/event'), { method: 'POST', body: body, headers: { 'Content-Type': 'application/json' }, keepalive: true, credentials: 'same-origin' });
  };

  // ── světlý / tmavý režim
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-theme-toggle]');
    if (!b) return;
    var dark = document.documentElement.dataset.theme !== 'dark';
    document.documentElement.dataset.theme = dark ? 'dark' : 'light';
    try { localStorage.setItem('pst-theme', dark ? 'dark' : 'light'); } catch (er) {}
  });

  document.addEventListener('DOMContentLoaded', function () {
    // ── přítomnost v předmětu
    var subjectId = null;
    var pt = document.querySelector('[data-presence-toggle]');
    if (pt) subjectId = parseInt(pt.dataset.subject, 10);
    if (subjectId) presence(subjectId, pt);

    // ── záložky na mobilu: aktivní záložka vidět (posun lišty, ne stránky)
    document.querySelectorAll('.tabs').forEach(function (t) {
      var a = t.querySelector('[aria-current]'); if (!a || t.scrollWidth <= t.clientWidth) return;
      var ra = a.getBoundingClientRect(), rt = t.getBoundingClientRect(); t.scrollLeft += (ra.left - rt.left) - (rt.width - ra.width) / 2;
    });

    // ── domovská stránka: filtrování
    var list = document.querySelector('[data-subjects]');
    if (list) homeFilter(list);
    var resume = document.querySelector('[data-resume]');
    if (resume) showResume(resume);

    // ── náhledy prezentací
    if (window.SlideRender) renderThumbs(); else window.addEventListener('load', renderThumbs);

    // ── videa až po kliknutí (ochrana soukromí)
    function playVideo(v) {
      if (v.querySelector('iframe')) return;
      var f = document.createElement('iframe');
      f.src = v.dataset.videoSrc;
      f.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture; web-share';
      f.allowFullscreen = true; f.title = 'Video';
      f.referrerPolicy = 'strict-origin-when-cross-origin'; // YouTube bez refereru přehrávání odmítne (chyba 153)
      v.innerHTML = ''; v.appendChild(f); v.classList.add('playing');
      pstEvent('play', 'video', parseInt(v.dataset.videoId, 10));
    }
    document.addEventListener('click', function (e) { var v = e.target.closest('[data-video-src]'); if (v) { e.preventDefault(); playVideo(v); } });
    document.addEventListener('keydown', function (e) { var v = e.target.closest && e.target.closest('[data-video-src]'); if (v && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); playVideo(v); } });
    document.querySelectorAll('a.video-ext[data-video-id]').forEach(function (a) { a.addEventListener('click', function () { pstEvent('play', 'video', parseInt(a.dataset.videoId, 10)); }); });
    document.querySelectorAll('video[data-video-id]').forEach(function (v) { v.addEventListener('play', function () { pstEvent('play', 'video', parseInt(v.dataset.videoId, 10)); }, { once: true }); });
    document.querySelectorAll('[data-link-id]').forEach(function (a) { a.addEventListener('click', function () { pstEvent('click', 'link', parseInt(a.dataset.linkId, 10)); }); });

    // ── lekce: „prostudováno“ (jen v prohlížeči)
    var lessonsDone = {}; try { lessonsDone = JSON.parse(localStorage.getItem('pst-lekce') || '{}') || {}; } catch (e) {}
    document.querySelectorAll('[data-lesson]').forEach(function (c) { if (lessonsDone[c.dataset.lesson]) { c.classList.add('is-done'); var d = c.querySelector('[data-lesson-done]'); if (d) d.hidden = false; } });
    var lc = document.querySelector('[data-lesson-check]');
    if (lc) {
      lc.checked = !!lessonsDone[lc.dataset.lessonCheck]; lc.closest('.oc-item').classList.toggle('is-done', lc.checked);
      lc.addEventListener('change', function () {
        if (lc.checked) lessonsDone[lc.dataset.lessonCheck] = 1; else delete lessonsDone[lc.dataset.lessonCheck];
        try { localStorage.setItem('pst-lekce', JSON.stringify(lessonsDone)); } catch (e) {}
        lc.closest('.oc-item').classList.toggle('is-done', lc.checked);
        if (lc.checked && window.toast) toast('Výborně, lekce je hotová. 🎉');
      });
    }

    // ── co bych měl/a umět: odškrtávání (jen v prohlížeči)
    var ocs = document.querySelector('[data-outcomes]');
    if (ocs) {
      var ok = 'pst-umim-' + ocs.dataset.outcomes, done = {};
      try { done = JSON.parse(localStorage.getItem(ok) || '{}') || {}; } catch (e) {}
      var boxes = ocs.querySelectorAll('[data-oc-check]');
      var upd = function () {
        var n = 0; boxes.forEach(function (b) { if (b.checked) n++; b.closest('.oc-item').classList.toggle('is-done', b.checked); });
        ocs.querySelector('[data-oc-num]').textContent = n + ' z ' + boxes.length + (n && n === boxes.length ? ' 🎉' : '');
        ocs.querySelector('[data-oc-bar]').style.width = (boxes.length ? n / boxes.length * 100 : 0) + '%';
      };
      boxes.forEach(function (b) {
        b.checked = !!done[b.dataset.ocCheck];
        b.addEventListener('change', function () { if (b.checked) done[b.dataset.ocCheck] = 1; else delete done[b.dataset.ocCheck]; try { localStorage.setItem(ok, JSON.stringify(done)); } catch (e) {} upd(); });
      });
      ocs.addEventListener('click', function (e) { if (e.target.closest('.oc-where')) e.stopPropagation(); });
      upd();
    }

    // ── hledání v klíčových slovech
    var kq = document.querySelector('[data-kw-search]');
    if (kq) kq.addEventListener('input', function () {
      var q = kq.value.trim().toLowerCase();
      document.querySelectorAll('[data-kw-list] .kw').forEach(function (k) { k.hidden = q && k.dataset.hay.indexOf(q) < 0; });
    });

    // ── průběh u karet prezentací a nejlepší výsledky testů
    document.querySelectorAll('[data-progress-for]').forEach(function (el) {
      try { var r = JSON.parse(localStorage.getItem('pst-pres-' + el.dataset.progressFor) || 'null'); if (r && r.slide > 1) { el.hidden = false; el.textContent = r.slide >= r.total ? 'Dokončeno' : 'Pokračovat od slajdu ' + r.slide; if (r.slide >= r.total) el.className = 'pill pill-mint'; } } catch (e) {}
    });
    document.querySelectorAll('[data-best-for]').forEach(function (el) {
      try { var b = JSON.parse(localStorage.getItem('pst-test-' + el.dataset.bestFor) || 'null'); if (b) { el.textContent = 'Váš nejlepší výsledek: ' + b.pct + ' %'; el.style.color = 'var(--ok)'; el.style.fontWeight = '700'; } } catch (e) {}
    });
  });

  function renderThumbs() {
    if (!window.SlideRender) return;
    document.querySelectorAll('[data-thumb]').forEach(function (el) {
      if (el.dataset.done) return;
      el.dataset.done = '1';
      var d = {};
      try { d = JSON.parse(el.dataset.thumb || '{}'); } catch (e) {}
      SlideRender.render(el, d, { w: +el.dataset.w, h: +el.dataset.h, media: el.dataset.media, fallback: el.dataset.fallback || null, lazy: true });
    });
  }
  window.renderThumbs = renderThumbs;

  function homeFilter(list) {
    var input = document.querySelector('[data-home-search]');
    var cards = Array.prototype.slice.call(list.querySelectorAll('[data-hay]'));
    var filter = 'all';
    var empty = document.querySelector('[data-empty]');
    var count = document.querySelector('[data-count]');
    function norm(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
    cards.forEach(function (c) { c._hay = norm(c.dataset.hay); });
    function apply() {
      var q = norm(input ? input.value.trim() : '');
      var n = 0;
      cards.forEach(function (c) {
        var ok = (!q || c._hay.indexOf(q) >= 0) && (filter === 'all' || (filter === 'locked') === (c.dataset.locked === '1'));
        c.hidden = !ok; if (ok) n++;
      });
      window.homeFilterActive = n > 0;
      if (empty) empty.hidden = n > 0 || !cards.length;
      if (count) count.textContent = n === cards.length ? cards.length + ' ' + (cards.length === 1 ? 'předmět' : cards.length < 5 ? 'předměty' : 'předmětů') : 'Nalezeno ' + n + ' z ' + cards.length;
    }
    if (input) input.addEventListener('input', apply);
    document.querySelectorAll('[data-filter]').forEach(function (b) {
      b.addEventListener('click', function () {
        filter = b.dataset.filter;
        document.querySelectorAll('[data-filter]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        apply();
      });
    });
    document.querySelectorAll('[data-quick]').forEach(function (b) { b.addEventListener('click', function () { input.value = b.dataset.quick; apply(); list.scrollIntoView({ behavior: 'smooth', block: 'start' }); }); });
    var ft = document.querySelector('[data-fulltext]');
    if (ft) ft.addEventListener('click', function (e) { e.preventDefault(); location.href = url('hledat?q=' + encodeURIComponent(input.value)); });
    window.homeFilterActive = true;
  }

  function showResume(box) {
    var r = null;
    try { r = JSON.parse(localStorage.getItem('pst-last') || 'null'); } catch (e) {}
    if (!r || !r.url || r.slide >= r.total || Date.now() - r.at > 120 * 86400000) return;
    var pct = Math.round(r.slide / r.total * 100);
    var a = document.createElement('a');
    a.className = 'resume'; a.href = r.url;
    a.innerHTML = '<span class="resume-ic"><svg width="22" height="22" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" fill="currentColor"/></svg></span><span class="resume-body"><span class="eyebrow">Pokračujte, kde jste skončili</span><b style="font-size:18px"></b><span class="progress"><span style="width:' + pct + '%"></span></span></span><span class="btn btn-sun">Pokračovat</span>';
    a.querySelector('b').textContent = r.subject + ' · ' + r.title + ' — slajd ' + r.slide + ' z ' + r.total;
    box.replaceWith(a);
  }

  function presence(sid, btn) {
    var key = 'pst-off-' + sid;
    var off = false;
    try { off = sessionStorage.getItem(key) === '1'; } catch (e) {}
    var lastAct = Date.now(), lastPing = 0;
    var label = btn.querySelector('span');
    function setBtn() { if (label) label.textContent = off ? 'Připojit se znovu' : 'Odpojit se'; btn.classList.toggle('btn-sun', off); }
    function ping(action) {
      lastPing = Date.now();
      var seen = 0; try { seen = parseInt(localStorage.getItem('pst-chat-seen-' + sid) || '0', 10); } catch (e) {}
      pstApi('api/presence', { subject: sid, action: action || 'ping', seen: seen }).then(function (j) {
        if (j && j.online != null) document.querySelectorAll('[data-online-count]').forEach(function (el) { el.textContent = j.online; });
        if (j && j.unread != null && !document.querySelector('[data-chat]')) document.querySelectorAll('[data-chat-unread]').forEach(function (el) { el.hidden = !j.unread; el.textContent = j.unread; });
        if (j && j.last && !seen) { try { localStorage.setItem('pst-chat-seen-' + sid, String(j.last)); } catch (e) {} }
      });
    }
    ['mousemove', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (ev) { window.addEventListener(ev, function () { lastAct = Date.now(); }, { passive: true }); });
    setInterval(function () {
      if (off || document.hidden) return;
      // ping jen při činnosti za poslední minutu (nečinnost = po 15 min odpojen)
      if (lastAct > lastPing - 1000 && Date.now() - lastPing > 55000) ping();
    }, 10000);
    btn.addEventListener('click', function () {
      off = !off;
      try { off ? sessionStorage.setItem(key, '1') : sessionStorage.removeItem(key); } catch (e) {}
      setBtn();
      ping(off ? 'leave' : 'ping');
      toast(off ? 'Jste odpojeni. Ostatní vás už nevidí mezi připojenými.' : 'Jste znovu připojeni.');
    });
    setBtn();
    if (!off) ping(); else ping('status');
    window.pstPresencePing = function () { if (!off) ping(); };
  }
})();
