/* Prohlížeč prezentace: listování, výklad, komentáře, celá obrazovka, pokračování. */
(function () {
  'use strict';
  var V = window.VIEWER;
  var root = document.querySelector('[data-viewer]');
  if (!V || !root || !window.SlideRender) return;
  var slides = V.slides || [];
  var stage = root.querySelector('[data-stage]');
  var audio = root.querySelector('[data-audio]') || document.querySelector('[data-audio]');
  var isEmbed = root.hasAttribute('data-embed');
  var idx = 0, autoplay = false, shownAt = Date.now();
  var storeKey = 'pst-pres-' + V.presId;
  var $ = function (s) { return root.querySelector(s) || document.querySelector(s); };
  var $$ = function (s) { return Array.prototype.slice.call(document.querySelectorAll(s)); };

  function fmt(t) { t = Math.max(0, Math.floor(t || 0)); return Math.floor(t / 60) + ':' + ('0' + (t % 60)).slice(-2); }

  function track(type, sub, value) {
    if (!window.pstEvent || V.mode === 'admin') return;
    window.pstEvent(type, 'presentation', V.presId, sub, value, V.mode);
  }

  function keywordize(container) {
    if (!V.keywords || !V.keywords.length) return;
    var terms = V.keywords.filter(function (k) { return k[0] && k[0].length > 2 && k[1]; });
    if (!terms.length) return;
    container.querySelectorAll('.sr-text span').forEach(function (sp) {
      if (sp.children.length) return;
      var txt = sp.textContent, low = txt.toLowerCase();
      for (var i = 0; i < terms.length; i++) {
        var t = terms[i][0], at = low.indexOf(t.toLowerCase());
        if (at < 0) continue;
        var before = at === 0 ? ' ' : low.charAt(at - 1), after = low.charAt(at + t.length) || ' ';
        if (/[\p{L}\p{N}]/u.test(before) || /[\p{L}\p{N}]/u.test(after)) continue;
        sp.textContent = '';
        sp.appendChild(document.createTextNode(txt.slice(0, at)));
        var ab = document.createElement('abbr');
        ab.textContent = txt.slice(at, at + t.length);
        ab.title = terms[i][1];
        ab.tabIndex = 0;
        ab.style.textDecoration = 'underline dotted';
        ab.style.cursor = 'help';
        sp.appendChild(ab);
        sp.appendChild(document.createTextNode(txt.slice(at + t.length)));
        break;
      }
    });
  }

  function renderInto(node, s, opts) {
    SlideRender.render(node, s.data, { w: V.w, h: V.h, media: V.media, fallback: s.fallback, lazy: opts && opts.lazy, onLink: onLink, steps: !(opts && opts.lazy), revealAll: !!(opts && opts.all) });
  }
  // vpřed/vzad: nejdřív prvky „po kliknutí“ na aktuálním slajdu, pak teprve další slajd
  function next() { if (SlideRender.stepNext && SlideRender.stepNext(stage)) { if (typeof peekUi === 'function') peekUi(); return; } go(idx + 1); }
  function prev() { if (SlideRender.stepPrev && SlideRender.stepPrev(stage)) return; if (idx > 0) go(idx - 1, false, true); }

  function onLink(l) {
    if (l === '#next') next(); else if (l === '#prev') prev(); else if (l === '#first') go(0);
    else if (l.indexOf('#slide:') === 0) go(parseInt(l.slice(7), 10) - 1);
  }

  function preload(i) {
    var s = slides[i];
    if (!s || s._pre) return;
    s._pre = true;
    (s.data && s.data.elements || []).forEach(function (e) { if (e.type === 'image') { var im = new Image(); im.src = V.media + e.src; } });
  }

  function leaveStat() {
    var s = slides[idx];
    if (!s) return;
    var secs = Math.round((Date.now() - shownAt) / 1000);
    if (secs >= 2) track('slide', s.id, Math.min(secs, 3600));
  }

  function go(i, fromHash, all) {
    if (!slides.length) { stage.innerHTML = '<p style="padding:40px;text-align:center">Prezentace zatím nemá žádné slajdy.</p>'; return; }
    i = Math.max(0, Math.min(slides.length - 1, i));
    if (i !== idx) leaveStat();
    var prev = idx, first = !stage.firstChild;
    idx = i; shownAt = Date.now();
    var s = slides[i];
    // přechod mezi slajdy (nastavení prezentace; „auto“ = podle PowerPointu)
    var kind = V.trans === 'auto' ? (s.data && s.data.trans) || null : (V.trans || null);
    var wrap = stage.parentNode, old = null;
    wrap.querySelectorAll('.tr-old').forEach(function (o) { o.remove(); });
    stage.className = stage.className.replace(/\btr-\S+/g, '').trim();
    if (kind && !first && prev !== i && !fromHash && !(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) {
      old = stage.cloneNode(true);
      old.removeAttribute('data-stage'); old.removeAttribute('aria-live'); old.setAttribute('aria-hidden', 'true');
      old.querySelectorAll('video, audio, model-viewer, iframe').forEach(function (m) { m.remove(); });
      old.classList.add('tr-old');
      wrap.insertBefore(old, stage);
    }
    renderInto(stage, s, { all: all });
    if (old) {
      var cls = ['tr-' + kind, i > prev ? 'tr-fw' : 'tr-bw'];
      wrap.classList.add('tr-run');
      stage.classList.add('tr-new'); cls.forEach(function (c) { stage.classList.add(c); old.classList.add(c); });
      clearTimeout(wrap._trT);
      wrap._trT = setTimeout(function () { old.remove(); wrap.classList.remove('tr-run'); stage.classList.remove('tr-new'); cls.forEach(function (c) { stage.classList.remove(c); }); }, 620);
    }
    // klíčová slova se do slajdů nevyznačují (přání autora)
    preload(i + 1); preload(i - 1);
    var c = root.querySelector('[data-count]'); if (c) c.textContent = (i + 1) + ' / ' + slides.length;
    var pr = $('[data-progress]'); if (pr) pr.style.width = ((i + 1) / slides.length * 100) + '%';
    $$('[data-thumbs] button').forEach(function (b, bi) { b.setAttribute('aria-current', bi === i ? 'true' : 'false'); if (bi === i) showThumb(b); });
    // komentář
    var cp = $('[data-comment-panel]'), ap = $('[data-audio-panel]'), np = $('[data-nocomment]');
    if (cp) { cp.hidden = !s.comment; buildComment(s); }
    if (ap) ap.hidden = !s.audio;
    if (np) np.hidden = !!(s.comment || s.audio);
    var ask = $('[data-ask]'); if (ask && V.chatUrl) ask.href = V.chatUrl + '&slide=' + s.id + '&pres=' + V.presId + '&n=' + (i + 1);
    // audio
    if (audio) {
      audio.pause();
      if (s.audio) { audio.src = s.audio; if (autoplay) { audio.play().catch(function () {}); } } else { audio.removeAttribute('src'); if (autoplay && !s.audio) scheduleNext(); }
      updatePlay();
    }
    if (!isEmbed) { try { history.replaceState(null, '', '#' + (i + 1)); } catch (e) {} }
    if (typeof peekUi === 'function') peekUi();
    saveResume();
  }

  var autoTimer = null;
  function scheduleNext() {
    clearTimeout(autoTimer);
    autoTimer = setTimeout(function () { if (autoplay && SlideRender.stepNext && SlideRender.stepNext(stage)) scheduleNext(); else if (autoplay && idx < slides.length - 1) go(idx + 1); else setAuto(false); }, 6000);
  }

  function saveResume() {
    if (V.mode !== 'web' || !V.subject) return;
    try {
      var data = { pres: V.presId, title: V.title, subject: V.subject.name, slug: V.subject.slug, slide: idx + 1, total: slides.length, at: Date.now(), url: location.pathname + '#' + (idx + 1) };
      localStorage.setItem(storeKey, JSON.stringify(data));
      localStorage.setItem('pst-last', JSON.stringify(data));
    } catch (e) {}
  }

  function updatePlay() {
    var b = $('[data-play]');
    if (!b || !audio) return;
    var playing = !audio.paused && !audio.ended;
    b.innerHTML = playing ? '<svg class="ic" width="18" height="18" viewBox="0 0 24 24"><path d="M7 4h4v16H7zM14 4h4v16h-4z" fill="currentColor"/></svg>' : '<svg class="ic" width="18" height="18" viewBox="0 0 24 24"><path d="M7 4v16l13-8z" fill="currentColor"/></svg>';
    b.setAttribute('aria-label', playing ? 'Pozastavit výklad' : 'Přehrát výklad');
  }

  function setAuto(on) {
    autoplay = on;
    clearTimeout(autoTimer);
    var b = $('[data-autoplay]');
    if (b) { b.classList.toggle('btn-sun', !on); b.classList.toggle('btn-ghost', on); var sp = b.querySelector('span'); if (sp) sp.textContent = on ? 'Zastavit výklad' : 'Přehrát s výkladem'; }
    if (on) { track('autoplay'); if (slides[idx].audio) audio.play().catch(function () {}); else scheduleNext(); }
    else if (audio) audio.pause();
  }

  // náhledy – vlevo, pod slajdem, nebo skryté (volba se pamatuje)
  function showThumb(b) {
    var t = b.parentNode; if (!t || !t.offsetParent) return;
    if (root.classList.contains('th-bottom')) { var l = b.offsetLeft - t.offsetLeft, r = l + b.offsetWidth; if (l < t.scrollLeft) t.scrollLeft = l - 12; else if (r > t.scrollLeft + t.clientWidth) t.scrollLeft = r - t.clientWidth + 12; }
    else { var tp = b.offsetTop - t.offsetTop, bt = tp + b.offsetHeight; if (tp < t.scrollTop) t.scrollTop = tp - 8; else if (bt > t.scrollTop + t.clientHeight) t.scrollTop = bt - t.clientHeight + 8; }
  }
  var thumbs = $('[data-thumbs]');
  var tpBtn = $('[data-thumbpos]');
  if (thumbs && tpBtn && !isEmbed) {
    var homeNext = thumbs.nextSibling, bar = root.querySelector('.v-bar');
    var narrow = function () { return window.matchMedia && matchMedia('(max-width: 1180px)').matches; };
    var setPos = function (m, save) {
      if (m === 'left' && narrow()) m = 'bottom';
      root.classList.toggle('th-bottom', m === 'bottom'); root.classList.toggle('th-off', m === 'off');
      if (m === 'bottom') bar.parentNode.insertBefore(thumbs, bar.nextSibling); else root.insertBefore(thumbs, homeNext);
      thumbs.setAttribute('aria-orientation', m === 'bottom' ? 'horizontal' : 'vertical');
      tpBtn.dataset.mode = m;
      var lbl = tpBtn.querySelector('[data-thumbpos-l]');
      lbl.textContent = m === 'bottom' ? 'Náhledy dole' : m === 'off' ? 'Náhledy skryté' : 'Náhledy vlevo';
      tpBtn.title = 'Náhledy slajdů: ' + lbl.textContent.toLowerCase().replace('náhledy ', '') + ' – kliknutím přepnete';
      if (save) try { localStorage.setItem('pst-thumbpos', m); } catch (e) {}
      var cur = thumbs.querySelector('[aria-current="true"]'); if (cur) setTimeout(function () { showThumb(cur); }, 30);
    };
    var saved = null; try { saved = localStorage.getItem('pst-thumbpos'); } catch (e) {}
    setPos(saved || (narrow() ? 'off' : 'left'));
    tpBtn.addEventListener('click', function () {
      var m = tpBtn.dataset.mode, order = narrow() ? ['bottom', 'off'] : ['left', 'bottom', 'off'];
      setPos(order[(order.indexOf(m) + 1) % order.length], true);
    });
  } else if (tpBtn) tpBtn.hidden = true;
  if (thumbs) {
    slides.forEach(function (s, i) {
      var b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-label', 'Slajd ' + (i + 1));
      b.innerHTML = '<span class="num">' + (i + 1) + '</span>' + (s.audio ? '<span class="has-audio" aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 14v-2a9 9 0 0 1 18 0v2"/><rect x="3" y="14" width="4" height="7" rx="1.5"/><rect x="17" y="14" width="4" height="7" rx="1.5"/></svg></span>' : '');
      var d = document.createElement('div');
      b.appendChild(d);
      b.addEventListener('click', function () { go(i); });
      thumbs.appendChild(b);
    });
    // náhledy kreslíme líně, až když jsou vidět
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (ents) {
      ents.forEach(function (en) { if (en.isIntersecting) { var bi = Array.prototype.indexOf.call(thumbs.children, en.target); renderInto(en.target.querySelector('div'), slides[bi], { lazy: true }); io.unobserve(en.target); } });
    }, { root: thumbs, rootMargin: '200px' }) : null;
    Array.prototype.forEach.call(thumbs.children, function (b, bi) { if (io) io.observe(b); else renderInto(b.querySelector('div'), slides[bi], { lazy: true }); });
  }

  // zóny listování po stranách slajdu nesmí „spolknout" klik na zvuk, video nebo odkaz pod nimi
  function underZone(b, ev) {
    if (!b.classList.contains('nav-zone') || ev.clientX == null || (!ev.clientX && !ev.clientY)) return null;
    b.style.pointerEvents = 'none';
    var t = document.elementFromPoint(ev.clientX, ev.clientY);
    b.style.pointerEvents = '';
    return t && t.closest ? t.closest('.sr-audio-btn, .sr-video, a.sr-link') : null;
  }
  $$('[data-prev]').forEach(function (b) { b.addEventListener('click', function (ev) { var t = underZone(b, ev); if (t) { (t.querySelector('.sr-video-play') || t).click(); return; } prev(); }); });
  $$('[data-next]').forEach(function (b) { b.addEventListener('click', function (ev) { var t = underZone(b, ev); if (t) { (t.querySelector('.sr-video-play') || t).click(); return; } next(); }); });

  document.addEventListener('keydown', function (e) {
    if (/INPUT|TEXTAREA|SELECT|VIDEO/.test((e.target || {}).tagName || '') || e.ctrlKey || e.metaKey || e.altKey) return;
    if (e.key === ' ' && /BUTTON|A/.test((e.target || {}).tagName || '')) return;
    if (e.key === 'ArrowRight' || e.key === 'PageDown' || e.key === ' ') { e.preventDefault(); next(); }
    else if (e.key === 'ArrowLeft' || e.key === 'PageUp') { e.preventDefault(); prev(); }
    else if (e.key === 'Home') go(0); else if (e.key === 'End') go(slides.length - 1);
    else if (e.key === 'f' || e.key === 'F') toggleFull();
    else if (e.key === 'Escape' && document.body.classList.contains('v-full')) toggleFull(false);
  });

  // swipe
  var sx = null, sy = null;
  stage.parentNode.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; sy = e.touches[0].clientY; }, { passive: true });
  stage.parentNode.addEventListener('touchend', function (e) {
    if (sx === null) return;
    var dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy;
    if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) { if (dx < 0) next(); else prev(); }
    sx = null;
  });

  function toggleFull(force) {
    var on = force === undefined ? !document.body.classList.contains('v-full') : force;
    document.body.classList.toggle('v-full', on);
    if (on) peekUi(); else document.body.classList.remove('v-ui');
    var el = isEmbed ? root : document.documentElement;
    try {
      if (on && !document.fullscreenElement && el.requestFullscreen) el.requestFullscreen().catch(function () {});
      if (!on && document.fullscreenElement) document.exitFullscreen();
    } catch (e) {}
  }
  // na celé obrazovce se ovládání schová; ukáže se při pohybu myši, dotyku nebo přechodu na jiný slajd
  var uiT = null, overUi = false;
  function peekUi() {
    if (!document.body.classList.contains('v-full')) return;
    document.body.classList.add('v-ui');
    clearTimeout(uiT);
    uiT = setTimeout(function () { if (!overUi) document.body.classList.remove('v-ui'); }, 1400);
  }
  ['mousemove', 'touchstart', 'keydown'].forEach(function (t) { document.addEventListener(t, peekUi, { passive: true }); });
  root.querySelectorAll('.v-bar, .v-head').forEach(function (b) {
    b.addEventListener('mouseenter', function () { overUi = true; clearTimeout(uiT); document.body.classList.add('v-ui'); });
    b.addEventListener('mouseleave', function () { overUi = false; peekUi(); });
  });
  document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement) document.body.classList.remove('v-full'); });
  $$('[data-fullscreen]').forEach(function (b) { b.addEventListener('click', function () { toggleFull(); }); });
  // „Živě“ (jen správce): přepnout do živé prezentace od aktuálního slajdu
  $$('[data-golive]').forEach(function (a) { a.addEventListener('click', function () { a.href = a.href.replace(/([?&])od=\d+/, '').replace(/\?$/, '') + (a.href.indexOf('?') >= 0 ? '&' : '?') + 'od=' + idx; if (document.fullscreenElement) document.exitFullscreen(); }); });
  // ?prezentovat=1 (z administrace): jedním klikem na celou obrazovku od 1. slajdu
  if (/[?&]prezentovat=1/.test(location.search)) {
    var ov = document.createElement('div'); ov.className = 'v-present-go';
    ov.innerHTML = '<button type="button"><span>▶</span>Spustit prezentaci na celou obrazovku</button><small>Ovládání: šipky, mezerník, klik · Esc = konec</small>';
    document.body.appendChild(ov);
    var startP = function () { ov.remove(); if (idx !== 0) go(0); toggleFull(true); };
    ov.querySelector('button').addEventListener('click', startP);
    ov.addEventListener('click', function (e) { if (e.target === ov) ov.remove(); });
    setTimeout(function () { var b = ov.querySelector('button'); if (b) b.focus(); }, 50);
  }

  // ── zvýrazňování čteného textu (karaoke)
  var cmEl = $('[data-comment]'), hlBox = $('[data-hl]'), hlWrap = $('[data-hl-wrap]'), cw = null, rafId = 0, lastW = -1;
  var hlOn = true; try { hlOn = localStorage.getItem('pst-hl') !== '0'; } catch (e) {}
  if (hlBox) { hlBox.checked = hlOn; hlBox.addEventListener('change', function () { hlOn = hlBox.checked; try { localStorage.setItem('pst-hl', hlOn ? '1' : '0'); } catch (e) {} if (!hlOn) clearHl(); else hl(); }); }
  function buildComment(s) {
    cw = null; lastW = -1;
    if (!cmEl) return;
    var txt = s.comment || '';
    if (hlWrap) hlWrap.hidden = !(s.audio && txt.trim());
    if (!s.audio || !txt.trim()) { cmEl.textContent = txt; return; }
    cmEl.innerHTML = '';
    var words = [], sent = 0;
    txt.split(/(\s+)/).forEach(function (part) {
      if (!part) return;
      if (/^\s+$/.test(part)) { cmEl.appendChild(document.createTextNode(part)); return; }
      var sp = document.createElement('span'); sp.className = 'cw'; sp.textContent = part; sp.dataset.w = words.length;
      cmEl.appendChild(sp); words.push({ el: sp, len: part.length, sent: sent, end: /[.!?…:]["“”»)]*$/.test(part) });
      if (/[.!?…]["“”»)]*$/.test(part)) sent++;
    });
    cw = { words: words, timing: s.timing && s.timing.length === words.length ? s.timing : null, est: null, slide: s.id };
  }
  function times() {
    if (!cw) return null;
    if (cw.timing) return cw.timing;
    if (cw.est || !audio || !audio.duration || !isFinite(audio.duration)) return cw.est;
    // odhad podle délky slov a pauz za interpunkcí
    var lead = Math.min(0.35, audio.duration * 0.03), tail = Math.min(0.6, audio.duration * 0.05), wts = [], tot = 0;
    cw.words.forEach(function (w) { var x = w.len + 1.5 + (w.end ? 6 : /[,;–-]$/.test(w.el.textContent) ? 3 : 0); wts.push(x); tot += x; });
    var span = Math.max(0.1, audio.duration - lead - tail), t = lead, out = [];
    wts.forEach(function (x) { out.push(t); t += x / tot * span; });
    return (cw.est = out);
  }
  function clearHl() {
    if (!cmEl) return;
    cmEl.classList.remove('reading');
    Array.prototype.forEach.call(cmEl.querySelectorAll('.cw.now, .cw.sent, .cw.past'), function (e) { e.classList.remove('now', 'sent', 'past'); });
    lastW = -1;
  }
  function hl() {
    if (!cw || !hlOn || !audio || slides[idx].id !== cw.slide) return;
    var ts = times(); if (!ts) return;
    var ct = audio.currentTime;
    if (ct <= 0.01 && audio.paused) { clearHl(); return; }
    var lo = 0, hi = ts.length - 1, w = -1;
    while (lo <= hi) { var mid = (lo + hi) >> 1; if (ts[mid] <= ct + 0.05) { w = mid; lo = mid + 1; } else hi = mid - 1; }
    if (audio.ended) w = ts.length;
    if (w === lastW) return;
    lastW = w; cmEl.classList.add('reading');
    var cur = cw.words[w], sent = cur ? cur.sent : -1;
    cw.words.forEach(function (x, i) {
      x.el.classList.toggle('past', i < w);
      x.el.classList.toggle('now', i === w);
      x.el.classList.toggle('sent', x.sent === sent && i !== w);
    });
    if (cur && cmEl.scrollHeight > cmEl.clientHeight + 4) {
      var top = cur.el.offsetTop - cmEl.offsetTop;
      if (top < cmEl.scrollTop || top > cmEl.scrollTop + cmEl.clientHeight - 30) cmEl.scrollTop = Math.max(0, top - cmEl.clientHeight / 3);
    }
  }
  function loop() { hl(); if (audio && !audio.paused) rafId = requestAnimationFrame(loop); }
  if (cmEl) cmEl.addEventListener('click', function (e) {
    var sp = e.target.closest('.cw'); if (!sp || !cw || !audio || !slides[idx].audio) return;
    var ts = times(); if (!ts) return;
    audio.currentTime = Math.max(0, ts[+sp.dataset.w] - 0.05);
    if (audio.paused) audio.play().catch(function () {});
    lastW = -2; hl();
  });

  // audio
  if (audio) {
    audio.addEventListener('play', function () { cancelAnimationFrame(rafId); rafId = requestAnimationFrame(loop); });
    audio.addEventListener('seeked', function () { lastW = -2; hl(); });
    audio.addEventListener('loadedmetadata', function () { if (cw) cw.est = null; });
    audio.addEventListener('ended', function () { hl(); });
    var seek = $('[data-seek]'), time = $('[data-time]'), speed = $('[data-speed]');
    var play = $('[data-play]');
    if (play) play.addEventListener('click', function () { if (audio.paused) audio.play().catch(function () {}); else audio.pause(); });
    audio.addEventListener('play', function () { updatePlay(); track('audio', slides[idx].id); });
    audio.addEventListener('pause', updatePlay);
    audio.addEventListener('timeupdate', function () {
      if (seek && audio.duration) seek.value = Math.round(audio.currentTime / audio.duration * 1000);
      if (time) time.textContent = fmt(audio.currentTime) + ' / ' + fmt(audio.duration);
      // při namluveném výkladu se prvky „po kliknutí“ objevují postupně během přehrávání
      if (audio.duration && !audio.paused && SlideRender.stepInfo) { var si = SlideRender.stepInfo(stage), want = Math.min(si.n, Math.floor(audio.currentTime / audio.duration * (si.n + 1))); for (var k = si.cur; k < want; k++) SlideRender.stepNext(stage); }
    });
    audio.addEventListener('loadedmetadata', function () { if (time) time.textContent = '0:00 / ' + fmt(audio.duration); if (speed) audio.playbackRate = parseFloat(speed.value); });
    audio.addEventListener('ended', function () { updatePlay(); if (SlideRender.stepAll) SlideRender.stepAll(stage); if (autoplay) { if (idx < slides.length - 1) setTimeout(function () { go(idx + 1); }, 700); else setAuto(false); } });
    if (seek) seek.addEventListener('input', function () { if (audio.duration) audio.currentTime = seek.value / 1000 * audio.duration; });
    if (speed) speed.addEventListener('change', function () { audio.playbackRate = parseFloat(speed.value); try { localStorage.setItem('pst-speed', speed.value); } catch (e) {} });
    try { var sp = localStorage.getItem('pst-speed'); if (sp && speed) speed.value = sp; } catch (e) {}
  }
  var hasAudio = slides.some(function (s) { return s.audio; });
  var ab = $('[data-autoplay]');
  if (ab && hasAudio) { ab.hidden = false; ab.addEventListener('click', function () { setAuto(!autoplay); }); }

  window.addEventListener('pagehide', leaveStat);

  // start: #číslo, nebo pokračování
  var start = 0;
  var h = parseInt((location.hash || '').slice(1), 10);
  if (h > 0) start = h - 1;
  else if (!isEmbed) { try { var r = JSON.parse(localStorage.getItem(storeKey) || 'null'); if (r && r.slide > 1 && r.slide <= slides.length) start = r.slide - 1; } catch (e) {} }
  var qs = new URLSearchParams(location.search).get('slide'); if (qs) start = parseInt(qs, 10) - 1 || 0;
  idx = -1;
  go(start, true);
  window.addEventListener('hashchange', function () { var n = parseInt(location.hash.slice(1), 10); if (n > 0 && n - 1 !== idx) go(n - 1, true); });
})();
