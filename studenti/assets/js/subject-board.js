/* Nástěnka předmětu – správa lístečků v administraci */
(function () {
  'use strict';
  var sid = window.BOARD_SID, f = document.querySelector('[data-note-form]');
  if (!f || !sid) return;
  var api = function (act, data) { return pstApi('admin/api/subject/' + sid + '/' + act, data); };
  var reset = function () {
    f.reset(); f.id.value = ''; f.querySelector('[data-form-h]').textContent = 'Nový lísteček';
    f.querySelector('[data-submit]').textContent = 'Přidat na nástěnku'; f.querySelector('[data-cancel]').hidden = true;
    paint();
  };
  var paint = function () { var c = (f.querySelector('[name=color]:checked') || {}).value || 'yellow'; f.className = 'note-form note note-' + c; };
  f.addEventListener('change', function (e) { if (e.target.name === 'color') paint(); });
  f.querySelector('[data-cancel]').addEventListener('click', reset);
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    var b = f.querySelector('[data-submit]'); b.disabled = true;
    api('note-save', { id: +f.id.value || 0, title: f.title.value, body: f.body.value, url: f.url.value, color: (f.querySelector('[name=color]:checked') || {}).value, pinned: f.pinned.checked }).then(function (j) {
      b.disabled = false;
      if (j.error) return toast(j.error, true);
      location.reload();
    });
  });
  var board = document.querySelector('[data-board]');
  if (!board) return;
  var save = function () {
    var ids = Array.prototype.map.call(board.querySelectorAll('.note[data-id]'), function (x) { return +x.dataset.id; });
    api('note-sort', { ids: ids }).then(function (j) { if (j.error) toast(j.error, true); else toast('Pořadí lístečků uloženo.'); });
  };
  board.addEventListener('click', function (e) {
    var n = e.target.closest('.note'); if (!n) return;
    if (e.target.closest('[data-del]')) {
      if (!confirm('Smazat lísteček z nástěnky?')) return;
      api('note-delete', { id: +n.dataset.id }).then(function (j) { if (j.error) return toast(j.error, true); n.remove(); toast('Smazáno.'); });
    } else if (e.target.closest('[data-edit]')) {
      var d = JSON.parse(n.dataset.note);
      f.id.value = d.id; f.title.value = d.title; f.body.value = d.body; f.url.value = d.url; f.pinned.checked = d.pinned;
      var r = f.querySelector('[name=color][value="' + d.color + '"]'); if (r) r.checked = true;
      f.querySelector('[data-form-h]').textContent = 'Úprava lístečku'; f.querySelector('[data-submit]').textContent = 'Uložit změny'; f.querySelector('[data-cancel]').hidden = false;
      paint(); f.scrollIntoView({ behavior: 'smooth', block: 'center' }); f.title.focus();
    } else if (e.target.closest('[data-ord]')) {
      var up = e.target.closest('[data-ord]').dataset.ord === 'up';
      var sib = up ? n.previousElementSibling : n.nextElementSibling; if (!sib) return;
      if (up) board.insertBefore(n, sib); else board.insertBefore(sib, n);
      save();
    }
  });
  // přetahování lístečků
  var drag = null;
  board.querySelectorAll('.note').forEach(function (n) {
    n.draggable = true;
    n.addEventListener('dragstart', function (e) { drag = n; n.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; });
    n.addEventListener('dragend', function () { n.classList.remove('drag'); drag = null; save(); });
    n.addEventListener('dragover', function (e) {
      if (!drag || drag === n) return; e.preventDefault();
      var r = n.getBoundingClientRect();
      board.insertBefore(drag, e.clientX < r.left + r.width / 2 ? n : n.nextSibling);
    });
  });
})();
