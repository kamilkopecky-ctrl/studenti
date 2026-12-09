/* Přezdívka a obrázek studenta: odznak v záhlaví a okno pro změnu (sdílí ho i chat). */
(function () {
  'use strict';
  var chipTop = document.querySelector('[data-me-top]');
  var modal = document.querySelector('[data-nick-modal]');
  if (!modal) return;
  var me = null, draft = null, teacher = null;
  function av(k) { return (window.AVATARS && window.AVATARS[k]) || ''; }
  function teacherAv() { return teacher && teacher.photo ? '<img src="' + teacher.photo + '" alt="">' : ''; }
  function renderTop() {
    if (!chipTop || !me) return;
    chipTop.hidden = false;
    if (teacher) {
      chipTop.querySelector('[data-me-top-av]').innerHTML = teacherAv();
      chipTop.querySelector('[data-me-top-name]').textContent = (teacher.name || 'Učitel') + ' · učitel';
      chipTop.title = 'Jste přihlášen jako učitel';
      return;
    }
    chipTop.querySelector('[data-me-top-av]').innerHTML = av(me.avatar);
    chipTop.querySelector('[data-me-top-name]').textContent = me.nick;
    chipTop.setAttribute('aria-label', 'Vaše přezdívka: ' + me.nick + ' – změnit');
  }
  function render() {
    modal.querySelector('[data-nick-av]').innerHTML = av(draft.avatar);
    modal.querySelector('[data-nick-cur]').textContent = draft.nick;
    modal.querySelector('[data-nick-input]').value = draft.nick;
    var g = modal.querySelector('[data-av-grid]');
    g.innerHTML = Object.keys(window.AVATARS || {}).map(function (k) { return '<button type="button" data-av="' + k + '" aria-pressed="' + (k === draft.avatar) + '" aria-label="' + k + '"><span class="av" style="width:100%;height:100%">' + av(k) + '</span></button>'; }).join('');
    modal.querySelector('[data-nick-err]').hidden = true;
  }
  function open() {
    if (!me || teacher) return;
    draft = { nick: me.nick, avatar: me.avatar };
    render(); modal.hidden = false;
    modal.querySelector('[data-nick-input]').focus();
  }
  function set(j) {
    me = { nick: j.nick, avatar: j.avatar }; renderTop();
    window.dispatchEvent(new CustomEvent('pst-me', { detail: me }));
  }
  window.PST_nick = { open: open, get: function () { return me; }, isTeacher: function () { return !!teacher; } };
  if (chipTop) chipTop.addEventListener('click', open);
  modal.addEventListener('click', function (e) {
    if (e.target === modal || e.target.closest('[data-close]')) { modal.hidden = true; return; }
    var b = e.target.closest('[data-av]');
    if (b) { draft.avatar = b.dataset.av; draft.nick = modal.querySelector('[data-nick-input]').value; render(); }
  });
  modal.querySelector('[data-nick-input]').addEventListener('input', function (e) { draft.nick = e.target.value; modal.querySelector('[data-nick-cur]').textContent = draft.nick; });
  modal.querySelector('[data-nick-input]').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); modal.querySelector('[data-nick-save]').click(); } });
  modal.querySelector('[data-reroll]').addEventListener('click', function () {
    pstApi('api/me/prezdivka', { random: 1 }).then(function (j) { if (j.nick) { draft = { nick: j.nick, avatar: j.avatar }; render(); } });
  });
  modal.querySelector('[data-nick-save]').addEventListener('click', function () {
    pstApi('api/me/prezdivka', { nick: modal.querySelector('[data-nick-input]').value, avatar: draft.avatar }).then(function (j) {
      if (j.error) { var er = modal.querySelector('[data-nick-err]'); er.hidden = false; er.textContent = j.error; return; }
      set(j); modal.hidden = true; toast('Přezdívka uložena.');
    });
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) modal.hidden = true; });
  pstApi('api/me').then(function (j) {
    if (!j || !j.nick) return;
    teacher = j.teacher || null;
    me = { nick: j.nick, avatar: j.avatar }; renderTop();
    window.dispatchEvent(new CustomEvent('pst-me', { detail: me, bubbles: false }));
  });
})();
