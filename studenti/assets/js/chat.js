/* Chat k předmětu: anonymní přezdívky, odpovědi, reakce, odkazy, emoji, moderace. */
(function () {
  'use strict';
  var box = document.querySelector('[data-chat]');
  if (!box) return;
  var sid = parseInt(box.dataset.chat, 10);
  var msgsEl = box.querySelector('[data-msgs]');
  var form = box.querySelector('[data-send]');
  var ta = form.querySelector('textarea');
  var lastId = 0, since = '', me = null, isTeacher = false, replyTo = null, slideRef = null, timer = null, loadingMore = false, firstId = 0;
  var byId = {};
  var EMOJI = ['👍', '❤️', '😂', '🤔', '✅', '🙌', '😮', '👏'];
  var PICK = ['😀', '😄', '😂', '🙂', '😉', '😍', '🤔', '😮', '😴', '😅', '🙌', '👍', '👏', '❤️', '🔥', '✅', '❓', '💡', '📚', '🎓', '☕', '🎉', '👀', '🙏'];
  var SHORT = { ':)': '🙂', ':-)': '🙂', ':D': '😄', ':-D': '😄', ';)': '😉', ':(': '🙁', ':P': '😛', '<3': '❤️', ':o': '😮', ':O': '😮' };
  var P = window.PST;

  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function linkify(s) {
    var h = esc(s);
    h = h.replace(/(^|[\s(])((?:https?:\/\/|www\.)[^\s<]+[^\s<.,;:!?)\]'"])/gi, function (m, pre, u) {
      var href = u.indexOf('www.') === 0 ? 'https://' + u : u;
      return pre + '<a href="' + href + '" target="_blank" rel="nofollow ugc noopener">' + u + '</a>';
    });
    h = h.replace(/\*\*([^*\n]+)\*\*/g, '<b>$1</b>').replace(/(^|\s)_([^_\n]+)_(?=\s|$)/g, '$1<i>$2</i>').replace(/`([^`\n]+)`/g, '<code>$1</code>');
    return h;
  }
  function shortcuts(s) { return s.replace(/(^|\s)(:-?\)|:-?D|;\)|:\(|:P|<3|:o|:O)(?=\s|$)/g, function (m, pre, k) { return pre + (SHORT[k] || k); }); }
  function time(iso) {
    var d = new Date(iso), now = new Date();
    var hm = d.getHours() + ':' + ('0' + d.getMinutes()).slice(-2);
    return d.toDateString() === now.toDateString() ? hm : d.getDate() + '. ' + (d.getMonth() + 1) + '. ' + hm;
  }

  function msgNode(m) {
    var el = document.createElement('div');
    el.className = 'msg' + (m.mine ? ' mine' : '') + (m.teacher ? ' teacher' : '') + (m.pinned ? ' pinned' : '');
    el.dataset.id = m.id;
    var av = m.mine ? '' : avatarHtml(m.avatar, m.photo);
    var meta = '<div class="msg-meta">' + (m.mine ? '' : esc(m.name)) + (m.teacher ? ' <span class="badge-t">Učitel</span>' : '') + ' <time datetime="' + m.at + '">' + time(m.at) + (m.edited ? ' · upraveno' : '') + '</time>' + tools(m) + '</div>';
    var inner = '';
    if (m.reply) inner += '<div class="quote"><b>' + esc(m.reply.name) + ':</b> ' + esc(m.reply.body) + '</div>';
    if (m.slide) inner += '<a class="slide-ref" href="' + P.base + '/p/' + (window.CHAT_SLUG || '') + '/prezentace/' + m.slide.pres + '#' + m.slide.n + '"><b>Slajd ' + m.slide.n + '</b>&nbsp;· ' + esc(m.slide.title) + '</a>';
    inner += m.deleted ? '<i style="opacity:.7">Zpráva byla smazána</i>' : linkify(m.body);
    var reacts = '<div class="reacts">' + (m.reactions || []).map(function (r) { return '<button type="button" data-react="' + r.e + '" class="' + (r.mine ? 'on' : '') + '" aria-label="Reakce ' + r.e + ', ' + r.n + '">' + r.e + ' ' + r.n + '</button>'; }).join('') + '</div>';
    el.innerHTML = av + '<div class="msg-body">' + meta + '<div class="bubble">' + inner + '</div>' + (m.deleted ? '' : reacts) + '</div>';
    return el;
  }

  function tools(m) {
    if (m.deleted) return '';
    var t = '<span class="msg-tools">';
    t += '<button type="button" data-act="reply" title="Odpovědět" aria-label="Odpovědět">↩</button>';
    t += '<button type="button" data-act="react" title="Reagovat" aria-label="Reagovat">☺</button>';
    if (m.mine && (isTeacher || Date.now() - new Date(m.at).getTime() < 300000)) t += '<button type="button" data-act="edit" title="Upravit" aria-label="Upravit">✎</button>';
    if (m.mine || isTeacher) t += '<button type="button" data-act="delete" title="Smazat" aria-label="Smazat">🗑</button>';
    if (isTeacher) { t += '<button type="button" data-act="pin" title="' + (m.pinned ? 'Odepnout' : 'Připnout') + '" aria-label="Připnout">📌</button>'; if (m.uid) t += '<button type="button" data-act="mute" title="Ztlumit autora" aria-label="Ztlumit autora">🔇</button>'; }
    if (!m.mine && !isTeacher) t += '<button type="button" data-act="report" title="Nahlásit" aria-label="Nahlásit">⚑</button>';
    return t + '</span>';
  }

  function nearBottom() { return msgsEl.scrollHeight - msgsEl.scrollTop - msgsEl.clientHeight < 120; }

  function upsert(list, initial) {
    var stick = initial || nearBottom();
    if (initial) msgsEl.innerHTML = '';
    list.forEach(function (m) {
      byId[m.id] = m;
      var old = msgsEl.querySelector('.msg[data-id="' + m.id + '"]');
      var n = msgNode(m);
      if (old) old.replaceWith(n); else msgsEl.appendChild(n);
      if (m.id > lastId) lastId = m.id;
      if (!firstId || m.id < firstId) firstId = m.id;
    });
    if (initial && !list.length) msgsEl.innerHTML = '<p class="hint" style="text-align:center" data-nomsg>Zatím tu nikdo nic nenapsal. Buďte první!</p>';
    else { var nm = msgsEl.querySelector('[data-nomsg]'); if (nm && list.length) nm.remove(); }
    if (stick) msgsEl.scrollTop = msgsEl.scrollHeight;
    try { localStorage.setItem('pst-chat-seen-' + sid, String(lastId)); } catch (e) {}
  }

  function load(initial) {
    var q = initial ? '' : '?after=' + lastId + '&since=' + encodeURIComponent(since);
    return pstApi('api/chat/' + sid + q).then(function (j) {
      if (j.error) { if (initial) msgsEl.innerHTML = '<p class="alert alert-err">' + esc(j.error) + '</p>'; return; }
      since = j.now; isTeacher = j.teacher;
      me = j.me;
      renderMe();
      upsert(j.messages, initial);
      var pin = box.querySelector('[data-pinned]');
      pin.hidden = !j.pinned;
      if (j.pinned) pin.querySelector('span').innerHTML = '<b>Připnuto učitelem:</b> ' + linkify(j.pinned.body);
      var on = box.querySelector('[data-chat-online]'); if (on) on.textContent = j.online.length;
      var ol = box.querySelector('[data-online-list]');
      ol.innerHTML = j.online.map(function (u) { return '<span>' + avatarHtml(u.avatar) + esc(u.nickname) + '</span>'; }).join('') || '<span>Nikdo není připojen</span>';
      var note = box.querySelector('[data-chat-note]');
      ta.disabled = (j.locked && !isTeacher) || (me.muted && !isTeacher);
      if (j.locked && !isTeacher) { ta.placeholder = 'Chat je uzamčený – jde jen číst.'; }
      if (me.muted && !isTeacher) { ta.placeholder = 'Psaní máte dočasně pozastavené.'; }
      if (initial && j.more) addMore();
    });
  }

  function addMore() {
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'btn btn-soft btn-sm'; b.style.alignSelf = 'center'; b.textContent = 'Načíst starší zprávy';
    b.addEventListener('click', function () {
      if (loadingMore) return; loadingMore = true;
      pstApi('api/chat/' + sid + '?before=' + firstId).then(function (j) {
        loadingMore = false;
        var h = msgsEl.scrollHeight;
        b.remove();
        (j.messages || []).slice().reverse().forEach(function (m) { byId[m.id] = m; msgsEl.insertBefore(msgNode(m), msgsEl.firstChild); if (m.id < firstId) firstId = m.id; });
        msgsEl.scrollTop = msgsEl.scrollHeight - h;
        if ((j.messages || []).length >= 40) { msgsEl.insertBefore(b, msgsEl.firstChild); }
      });
    });
    msgsEl.insertBefore(b, msgsEl.firstChild);
  }

  function renderMe() {
    if (!me) return;
    var chip = box.querySelector('[data-me]');
    if (isTeacher) { chip.querySelector('span:last-child').innerHTML = 'Píšete jako <strong>učitel</strong>'; chip.querySelector('.av').innerHTML = '<svg viewBox="0 0 48 48"><rect width="48" height="48" fill="#0F2747"/><text x="24" y="30" text-anchor="middle" font-size="15" font-weight="800" fill="#FFC940" font-family="sans-serif">KK</text></svg>'; return; }
    box.querySelector('[data-me-name]').textContent = me.nick;
    chip.querySelector('.av').innerHTML = window.AVATARS[me.avatar] || '';
  }

  function schedule() {
    clearTimeout(timer);
    timer = setTimeout(function () { load(false).then(schedule); }, document.hidden ? 30000 : 3000);
  }

  // odeslání
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var body = shortcuts(ta.value.trim());
    if (!body) return;
    var btn = form.querySelector('[type=submit]'); btn.disabled = true;
    pstApi('api/chat/' + sid, { body: body, reply_to: replyTo, slide_id: slideRef ? slideRef.id : null }).then(function (j) {
      btn.disabled = false;
      if (j.error) { toast(j.error, true); return; }
      ta.value = ''; autosize(); setReply(null); slideRef = null; renderSlideRef();
      box.querySelector('[data-emoji]').hidden = true;
      load(false).then(function () { msgsEl.scrollTop = msgsEl.scrollHeight; });
      if (window.pstPresencePing) window.pstPresencePing();
    });
  });
  ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); form.requestSubmit(); } });
  function autosize() { ta.style.height = 'auto'; ta.style.height = Math.min(140, ta.scrollHeight + 2) + 'px'; }
  ta.addEventListener('input', autosize);

  // emoji
  var pop = box.querySelector('[data-emoji]');
  pop.innerHTML = PICK.map(function (e) { return '<button type="button" aria-label="Vložit ' + e + '">' + e + '</button>'; }).join('');
  pop.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var pos = ta.selectionStart || ta.value.length;
    ta.value = ta.value.slice(0, pos) + b.textContent + ta.value.slice(pos); ta.focus(); ta.selectionStart = ta.selectionEnd = pos + b.textContent.length;
  });
  box.querySelector('[data-emoji-toggle]').addEventListener('click', function () { pop.hidden = !pop.hidden; });

  // odpověď
  var replyBox = box.querySelector('[data-replying]');
  function setReply(m) {
    replyTo = m ? m.id : null;
    replyBox.hidden = !m;
    if (m) { replyBox.querySelector('span').innerHTML = '<b>Odpověď pro ' + esc(m.name) + ':</b> ' + esc((m.body || '').slice(0, 80)); ta.focus(); }
  }
  box.querySelector('[data-cancel-reply]').addEventListener('click', function () { setReply(null); });

  // odkaz na slajd z prohlížeče (?slide=…)
  var qp = new URLSearchParams(location.search);
  if (qp.get('slide')) slideRef = { id: parseInt(qp.get('slide'), 10), n: qp.get('n') };
  function renderSlideRef() {
    var ex = box.querySelector('[data-slide-ref]');
    if (ex) ex.remove();
    if (!slideRef) return;
    var d = document.createElement('div');
    d.className = 'quote'; d.dataset.slideRef = '1';
    d.style.display = 'flex'; d.style.justifyContent = 'space-between'; d.style.gap = '8px';
    d.innerHTML = '<span>Ptáte se k <b>slajdu ' + esc(slideRef.n || '') + '</b> – odkaz se přiloží ke zprávě.</span><button type="button" class="btn btn-soft btn-sm">Zrušit</button>';
    d.querySelector('button').addEventListener('click', function () { slideRef = null; renderSlideRef(); });
    form.parentNode.insertBefore(d, form);
    ta.focus();
  }
  renderSlideRef();

  // akce u zpráv
  msgsEl.addEventListener('click', function (e) {
    var el = e.target.closest('.msg'); if (!el) return;
    var m = byId[el.dataset.id]; if (!m) return;
    var rb = e.target.closest('[data-react]');
    if (rb) { react(m, rb.dataset.react); return; }
    var a = e.target.closest('[data-act]'); if (!a) return;
    var act = a.dataset.act;
    if (act === 'reply') setReply(m);
    else if (act === 'react') {
      var ex = el.querySelector('.react-pick');
      if (ex) { ex.remove(); return; }
      var p = document.createElement('div'); p.className = 'reacts react-pick';
      p.innerHTML = EMOJI.map(function (x) { return '<button type="button" data-react="' + x + '">' + x + '</button>'; }).join('');
      el.querySelector('.msg-body').appendChild(p);
    } else if (act === 'delete') { if (confirm('Smazat zprávu?')) pstApi('api/chat/zprava/' + m.id + '/smazat', {}).then(done); }
    else if (act === 'report') { pstApi('api/chat/zprava/' + m.id + '/nahlasit', {}).then(function (j) { toast(j.error || 'Děkujeme, učitel se na zprávu podívá.', !!j.error); }); }
    else if (act === 'edit') {
      var nb = prompt('Upravit zprávu:', m.body);
      if (nb && nb.trim() && nb !== m.body) pstApi('api/chat/zprava/' + m.id + '/upravit', { body: nb.trim() }).then(done);
    } else if (act === 'pin') pstApi('admin/api/chat/pin/' + m.id, {}).then(done);
    else if (act === 'mute') {
      var h = prompt('Ztlumit autora na kolik hodin? (0 = zrušit ztlumení)', '24');
      if (h !== null) pstApi('admin/api/chat/mute/' + m.uid, { hours: parseInt(h, 10) || 0 }).then(function (j) { toast(j.error || 'Hotovo.', !!j.error); });
    }
  });
  function react(m, emoji) { pstApi('api/chat/zprava/' + m.id + '/reakce', { emoji: emoji }).then(done); }
  function done(j) { if (j && j.error) toast(j.error, true); load(false); }

  box.querySelector('[data-online-toggle]').addEventListener('click', function () { var l = box.querySelector('[data-online-list]'); l.hidden = !l.hidden; });

  // přezdívka – okno spravuje nick.js (sdílené se záhlavím)
  box.querySelector('[data-me]').addEventListener('click', function () { if (!isTeacher && window.PST_nick) window.PST_nick.open(); });
  window.addEventListener('pst-me', function (e) {
    if (!me || isTeacher) return;
    if (me.nick === e.detail.nick && me.avatar === e.detail.avatar) return;
    me.nick = e.detail.nick; me.avatar = e.detail.avatar; renderMe(); load(false);
  });

  document.addEventListener('visibilitychange', function () { if (!document.hidden) { load(false); schedule(); } });
  load(true).then(schedule);
})();
