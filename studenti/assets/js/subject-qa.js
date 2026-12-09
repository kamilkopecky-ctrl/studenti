/* Otázky a odpovědi v kurzu: studenti se ptají a dávají 👍, vyučující odpovídá a rozhoduje, co zůstane v kurzu trvale. */
(function () {
  'use strict';
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function linkify(s) {
    return esc(s).replace(/(^|[\s(])((?:https?:\/\/|www\.)[^\s<]+[^\s<.,;:!?)\]'"])/gi, function (m, pre, u) {
      return pre + '<a href="' + (u.indexOf('www.') === 0 ? 'https://' + u : u) + '" target="_blank" rel="nofollow ugc noopener">' + u + '</a>';
    });
  }
  function when(iso) {
    if (!iso) return '';
    var d = new Date(String(iso).replace(' ', 'T'));
    if (isNaN(d)) return '';
    var now = new Date(), hm = d.getHours() + ':' + ('0' + d.getMinutes()).slice(-2);
    if (d.toDateString() === now.toDateString()) return 'dnes ' + hm;
    return d.getDate() + '. ' + (d.getMonth() + 1) + '.' + (d.getFullYear() !== now.getFullYear() ? ' ' + d.getFullYear() : '') + ' ' + hm;
  }
  function plural(n, a, b, c) { return n === 1 ? a : (n >= 2 && n <= 4 ? b : c); }

  /* ---------------- student ---------------- */
  var box = document.querySelector('[data-cqa]');
  if (box) {
    var sid = box.dataset.cqa, list = box.querySelector('[data-list]'), form = box.querySelector('[data-ask]');
    var tools = box.querySelector('[data-tools]'), search = box.querySelector('[data-search]'), asEl = box.querySelector('[data-as]');
    var qs = [], nick = null, busy = false, typing = false;

    var showAs = function () {
      var anon = form.anon.checked;
      asEl.textContent = anon ? 'Otázka se zobrazí bez jména.' : (nick ? 'Zobrazí se jako ' + nick + '.' : 'Zobrazí se pod vaší přezdívkou z chatu.');
    };
    var item = function (q, voteable) {
      var tag = '';
      if (q.status === 'answered' && q.pinned) tag = '<span class="cqa-tag ok">Trvale v kurzu</span>';
      else if (q.status === 'answered') tag = '<span class="cqa-tag warn">Odpověď vidíte jen vy</span>';
      else if (q.status === 'hidden') tag = '<span class="cqa-tag no">Vyučující otázku nezařadil</span>';
      else tag = '<span class="cqa-tag">Čeká na odpověď</span>';
      var vote = '<button type="button" class="cqa-vote" data-vote="' + q.id + '" aria-pressed="' + (q.voted ? 'true' : 'false') + '"' +
        (q.own || !voteable ? ' disabled title="' + (q.own ? 'Pro vlastní otázku hlasovat nejde' : '') + '"' : ' title="' + (q.voted ? 'Zrušit hlas' : 'Tohle mě taky zajímá') + '"') +
        ' aria-label="' + q.votes + ' ' + plural(q.votes, 'hlas', 'hlasy', 'hlasů') + (q.own ? '' : (q.voted ? ', zrušit hlas' : ', přidat hlas')) + '"><span class="e">👍</span>' + q.votes + '</button>';
      return '<article class="cqa-item' + (q.pinned ? ' pinned' : '') + (q.status === 'hidden' ? ' hiddenq' : '') + '">' + vote +
        '<div><div class="cqa-q">' + linkify(q.text) + '</div>' +
        '<div class="cqa-meta">' + tag + '<span>' + (q.own ? 'Vaše otázka' : esc(q.nick || 'Anonym')) + ' · ' + when(q.created) + '</span></div>' +
        (q.answer ? '<div class="cqa-a"><b>Odpověď vyučujícího' + (q.answered ? ' · ' + when(q.answered) : '') + '</b>' + linkify(q.answer) + '</div>' : '') +
        '</div></article>';
    };
    var section = function (title, arr, voteable, empty) {
      if (!arr.length && !empty) return '';
      return '<section><h2 class="cqa-h">' + title + ' <span class="n">' + arr.length + '</span></h2>' +
        (arr.length ? '<div class="cqa-list">' + arr.map(function (q) { return item(q, voteable); }).join('') + '</div>' : '<div class="cqa-empty">' + empty + '</div>') + '</section>';
    };
    var render = function () {
      var f = (search && search.value || '').trim().toLowerCase();
      var arr = qs.filter(function (q) { return !f || (q.text + ' ' + (q.answer || '')).toLowerCase().indexOf(f) >= 0; });
      tools.hidden = qs.length < 6;
      var open = arr.filter(function (q) { return q.status === 'new'; });
      var pinned = arr.filter(function (q) { return q.status === 'answered' && q.pinned; });
      var mine = arr.filter(function (q) { return q.own && !(q.status === 'answered' && q.pinned) && q.status !== 'new'; });
      list.innerHTML = section('Čekají na odpověď', open, true, f ? 'Nic nenalezeno.' : 'Zatím tu nejsou žádné nezodpovězené otázky.') +
        section('Zodpovězené otázky', pinned, true, f ? '' : '') +
        section('Moje další otázky', mine, false, '');
    };
    var load = function () {
      if (busy || typing) return;
      pstApi('api/otazky/' + sid).then(function (r) {
        if (r.error) { list.innerHTML = '<div class="cqa-empty">' + esc(r.error) + '</div>'; return; }
        qs = r.questions || []; nick = r.nick; showAs(); render();
      });
    };
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var t = form.text.value.trim();
      if (t.length < 5) { toast('Napište prosím celou otázku.', true); return; }
      var btn = form.querySelector('button[type=submit]'); btn.disabled = true; busy = true;
      pstApi('api/otazky/' + sid, { text: t, anon: form.anon.checked }).then(function (r) {
        btn.disabled = false; busy = false;
        if (r.error) { toast(r.error, true); return; }
        form.text.value = ''; qs = r.questions || []; render();
        toast('Otázka odeslána. Odpověď najdete tady.');
      });
    });
    form.anon.addEventListener('change', showAs);
    form.text.addEventListener('focus', function () { typing = false; });
    if (search) search.addEventListener('input', render);
    list.addEventListener('click', function (e) {
      var b = e.target.closest('[data-vote]');
      if (!b || b.disabled) return;
      b.disabled = true;
      pstApi('api/otazky/' + sid + '/' + b.dataset.vote + '/hlas', {}).then(function (r) {
        if (r.error) { b.disabled = false; toast(r.error, true); return; }
        qs = r.questions || []; render();
      });
    });
    load();
    setInterval(function () { if (!document.hidden) load(); }, 30000);
  }

  /* ---------------- vyučující ---------------- */
  var adm = document.querySelector('[data-cqa-admin]');
  if (adm) {
    var asid = adm.dataset.cqaAdmin, alist = adm.querySelector('[data-list]'), stats = adm.querySelector('[data-stats]');
    var aq = [], filt = 'new', dirty = {};
    try { filt = sessionStorage.getItem('cqa-f') || 'new'; } catch (e) {}

    var renderStats = function (s) {
      s = s || {};
      var c = [['Celkem', s.total], ['Čeká na odpověď', s.open], ['Zodpovězeno', s.answered], ['Trvale v kurzu', s.pinned], ['Zamítnuto', s.hidden]];
      stats.innerHTML = c.map(function (x) { return '<div><b>' + (x[1] || 0) + '</b><span>' + x[0] + '</span></div>'; }).join('');
    };
    var aItem = function (q) {
      var tag = q.status === 'new' ? '<span class="cqa-tag warn">Čeká na odpověď</span>' : q.status === 'hidden' ? '<span class="cqa-tag no">Zamítnuto</span>' : (q.pinned ? '<span class="cqa-tag ok">Trvale v kurzu</span>' : '<span class="cqa-tag">Zodpovězeno · vidí jen autor</span>');
      var draft = dirty[q.id] != null ? dirty[q.id].answer : (q.answer || '');
      var pin = dirty[q.id] != null ? dirty[q.id].pinned : (q.answer ? q.pinned : true);
      return '<article class="cqa-item' + (q.pinned ? ' pinned' : '') + (q.status === 'hidden' ? ' hiddenq' : '') + '" data-id="' + q.id + '">' +
        '<div class="cqa-vote" aria-label="' + q.votes + ' ' + plural(q.votes, 'hlas', 'hlasy', 'hlasů') + '"><span class="e">👍</span>' + q.votes + '</div>' +
        '<div><div class="cqa-q">' + linkify(q.text) + '</div>' +
        '<div class="cqa-meta">' + tag + '<span>' + esc(q.nick || 'Anonym') + ' · ' + when(q.created) + '</span></div>' +
        (q.status === 'hidden' ? '' :
        '<div class="cqa-reply"><textarea rows="3" maxlength="5000" placeholder="Napište odpověď…" data-ans aria-label="Odpověď na otázku">' + esc(draft) + '</textarea>' +
        '<div class="cqa-reply-row"><label class="chk"><input type="checkbox" data-pin' + (pin ? ' checked' : '') + '> Trvale ponechat v kurzu</label>' +
        '<button type="button" class="btn btn-sun btn-sm" data-act="reply">' + (q.answer ? 'Uložit odpověď' : 'Odpovědět') + '</button></div></div>') +
        '<div class="cqa-reply-row" style="margin-top:6px">' +
        (q.status === 'hidden' ? '<button type="button" class="btn btn-ghost btn-sm" data-act="status" data-st="' + (q.answer ? 'answered' : 'new') + '">Vrátit mezi otázky</button>'
          : '<button type="button" class="btn btn-ghost btn-sm" data-act="status" data-st="hidden" title="Otázka zmizí ostatním studentům; autor uvidí, že nebyla zařazena">Zamítnout</button>') +
        '<button type="button" class="btn btn-ghost btn-sm" data-act="delete" style="color:var(--danger)">Smazat</button></div>' +
        '</div></article>';
    };
    var aRender = function () {
      adm.querySelectorAll('[data-f]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.f === filt ? 'true' : 'false'); });
      var arr = aq.filter(function (q) {
        if (filt === 'all') return true;
        if (filt === 'pinned') return q.status === 'answered' && q.pinned;
        return q.status === filt;
      });
      alist.innerHTML = arr.length ? '<div class="cqa-list">' + arr.map(aItem).join('') + '</div>' : '<div class="cqa-empty">' + (filt === 'new' ? 'Žádné otázky nečekají na odpověď. 🎉' : 'Tady zatím nic není.') + '</div>';
    };
    var apply = function (r) {
      if (r.error) { toast(r.error, true); return false; }
      aq = r.questions || []; renderStats(r.stats); aRender(); return true;
    };
    var aLoad = function () {
      if (Object.keys(dirty).length) return; // nepřepisovat rozepsané odpovědi
      pstApi('admin/api/qa/' + asid + '/list').then(apply);
    };
    adm.querySelector('[data-filter]').addEventListener('click', function (e) {
      var b = e.target.closest('[data-f]'); if (!b) return;
      filt = b.dataset.f; try { sessionStorage.setItem('cqa-f', filt); } catch (er) {}
      aRender();
    });
    alist.addEventListener('input', function (e) {
      var it = e.target.closest('[data-id]'); if (!it) return;
      dirty[it.dataset.id] = { answer: it.querySelector('[data-ans]').value, pinned: it.querySelector('[data-pin]').checked };
    });
    alist.addEventListener('change', function (e) {
      var it = e.target.closest('[data-id]'); if (!it || !e.target.matches('[data-pin]')) return;
      var q = aq.filter(function (x) { return String(x.id) === it.dataset.id; })[0];
      var ans = it.querySelector('[data-ans]').value;
      // u už zodpovězené otázky se přepínač uloží hned
      if (q && q.status === 'answered' && ans.trim() === (q.answer || '').trim()) {
        delete dirty[q.id];
        pstApi('admin/api/qa/' + asid + '/pin', { id: q.id, pinned: e.target.checked }).then(function (r) { if (apply(r)) toast(e.target.checked ? 'Otázka zůstane trvale v kurzu.' : 'Odpověď teď uvidí jen autor otázky.'); });
      } else dirty[it.dataset.id] = { answer: ans, pinned: e.target.checked };
    });
    alist.addEventListener('click', function (e) {
      var b = e.target.closest('[data-act]'); if (!b) return;
      var it = b.closest('[data-id]'), id = +it.dataset.id, act = b.dataset.act, data = { id: id };
      if (act === 'reply') {
        data.answer = it.querySelector('[data-ans]').value; data.pinned = it.querySelector('[data-pin]').checked;
        if (!data.answer.trim()) { toast('Napište odpověď.', true); return; }
      } else if (act === 'status') data.status = b.dataset.st;
      else if (act === 'delete' && !confirm('Otázku trvale smazat?')) return;
      b.disabled = true;
      pstApi('admin/api/qa/' + asid + '/' + act, data).then(function (r) {
        b.disabled = false;
        delete dirty[id];
        if (apply(r)) toast(act === 'reply' ? (data.pinned ? 'Odpověď uložena – otázka zůstane trvale v kurzu.' : 'Odpověď uložena – uvidí ji autor otázky.') : act === 'delete' ? 'Smazáno.' : 'Uloženo.');
      });
    });
    renderStats(); aLoad();
    setInterval(function () { if (!document.hidden) aLoad(); }, 30000);
  }
})();
