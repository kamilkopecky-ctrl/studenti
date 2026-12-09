/* Editor lekce: název, zveřejnění, průvodce studiem, přidávání obsahu. */
(function () {
  'use strict';
  var L = window.LESSON; if (!L) return;
  var api = function (a, b) { return pstApi('admin/api/lesson/' + L.id + '/' + a, b); };
  var saved = document.querySelector('[data-saved]');
  var tt = document.querySelector('[data-lesson-title]'), t0 = null;
  tt.addEventListener('input', function () { clearTimeout(t0); saved.textContent = 'Neuloženo'; t0 = setTimeout(function () { api('save', { title: tt.value }).then(function (j) { saved.textContent = j.error ? 'Chyba' : 'Uloženo'; }); }, 600); });
  var pub = document.querySelector('[data-lesson-pub]');
  pub.addEventListener('change', function () {
    api('save', { published: pub.checked ? 1 : 0 }).then(function (j) {
      if (j.error) return toast(j.error, true);
      pub.parentNode.querySelector('.switch-lbl').textContent = pub.checked ? 'zveřejněno' : 'koncept';
      toast(pub.checked ? 'Lekce je zveřejněná.' : 'Lekce je skrytá (koncept).');
    });
  });
  var intro = document.querySelector('[data-lesson-intro]'), st = document.querySelector('[data-intro-state]'), prev = document.querySelector('[data-intro-preview]'), dirty = false, pt = null;
  intro.addEventListener('input', function () {
    dirty = true; st.textContent = 'Neuloženo';
    clearTimeout(pt); pt = setTimeout(function () { pstApi('admin/api/subject/0/md-preview', { text: intro.value }).then(function (j) { if (j.html !== undefined) prev.innerHTML = j.html; }); }, 400);
  });
  document.querySelector('[data-lesson-intro-save]').addEventListener('click', function () {
    st.textContent = 'Ukládám…';
    api('save', { intro: intro.value }).then(function (j) { if (j.error) { st.textContent = ''; return toast(j.error, true); } dirty = false; st.textContent = 'Uloženo'; toast('Průvodce studiem uložen.'); });
  });
  // úvodní slovo
  var wl = document.querySelector('[data-lesson-welcome]'), ws = document.querySelector('[data-welcome-state]'), wdirty = false;
  wl.addEventListener('input', function () { wdirty = true; ws.textContent = 'Neuloženo'; });
  document.querySelector('[data-lesson-welcome-save]').addEventListener('click', function () {
    ws.textContent = 'Ukládám…';
    api('save', { welcome: wl.value }).then(function (j) { if (j.error) { ws.textContent = ''; return toast(j.error, true); } wdirty = false; ws.textContent = 'Uloženo'; toast('Úvodní slovo uloženo.'); });
  });
  var wai = document.querySelector('[data-lesson-welcome-ai]');
  wai.addEventListener('click', function () {
    if (wl.value.trim() && !confirm('Nahradit současné úvodní slovo návrhem AI?')) return;
    var old = wai.innerHTML; wai.disabled = true; wai.textContent = 'Píšu…';
    var ins = document.querySelector('[data-welcome-instr]');
    api('ai-welcome', { instructions: ins ? ins.value : '' }).then(function (j) {
      wai.disabled = false; wai.innerHTML = old;
      if (j.error) return toast(j.error, true);
      wl.value = j.welcome; wdirty = true; ws.textContent = 'Neuloženo – zkontrolujte a uložte';
    });
  });
  window.addEventListener('beforeunload', function (e) { if (dirty || wdirty) { e.preventDefault(); e.returnValue = ''; } });

  // přidání položky: zobrazit správný výběr
  var form = document.querySelector('[data-lesson-add]'), ty = form.querySelector('[data-add-type]');
  function sync() {
    form.querySelectorAll('[data-src]').forEach(function (d) { d.hidden = d.dataset.src !== ty.value; });
    form.querySelector('[data-note-label]').innerHTML = ty.value === 'text' ? 'Text' : 'Pokyn pro studenty <span class="hint">(nepovinné)</span>';
  }
  ty.addEventListener('change', sync); sync();
  // před odesláním: ref_id podle zvoleného druhu (data-form posílá všechna pole formuláře)
  form.addEventListener('submit', function () {
    var sel = form.querySelector('[name="ref_' + ty.value + '"]'), h = form.querySelector('[name=ref_id]');
    if (!h) { h = document.createElement('input'); h.type = 'hidden'; h.name = 'ref_id'; form.appendChild(h); }
    h.value = sel ? sel.value : '';
  }, true);
})();
