<?php
$subjOpts = function (string $first) use ($subjects): string {
    $h = '<option value="">' . e($first) . '</option><option value="0">📚 Databanka (bez předmětu)</option>';
    foreach ($subjects as $sj) $h .= '<option value="' . (int) $sj['id'] . '">' . e($sj['name']) . '</option>';
    return $h;
};
$tname = '';
foreach ($subjects as $sj) if ((int) $sj['id'] === $target) $tname = $sj['name'];
?>
<div class="adm-head"><div><h1>Pojmové mapy</h1><p class="hint" style="margin:4px 0 0">Databanka všech map – z předmětů i samostatných. Mapy tu můžete zakládat, duplikovat, kopírovat do předmětů a sdílet.</p></div></div>
<?php if ($target && $tname): ?><div class="alert" style="margin-bottom:14px">Vybíráte mapu pro předmět <b><?= e($tname) ?></b> – u mapy klikněte na <b>„Vložit do předmětu“</b> (vytvoří se kopie).</div><?php endif; ?>
<div class="adm-grid">
  <form class="panel" data-form="map/create" data-json data-go-to="admin/mapa/">
    <h3>Nová pojmová mapa</h3>
    <div class="field"><label>Název</label><input name="title" required></div>
    <div class="field"><label>Kam uložit</label><select name="subject_id"><option value="0">📚 Databanka (bez předmětu)</option><?php foreach ($subjects as $sj): ?><option value="<?= (int) $sj['id'] ?>" <?= (int) $sj['id'] === $target ? 'selected' : '' ?>><?= e($sj['name']) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-sun" type="submit">Vytvořit a otevřít editor</button>
  </form>
  <form class="panel" data-form="map/import" data-go-to="admin/mapa/" enctype="multipart/form-data">
    <h3>Import (JSON Canvas / OrgPad)</h3>
    <div class="field"><label>Soubor .canvas / .json</label><input type="file" name="file" accept=".canvas,.json,application/json" required></div>
    <div class="multi-row"><div class="field" style="flex:1"><label>Název (nepovinné)</label><input name="title"></div>
      <div class="field" style="flex:1"><label>Kam uložit</label><select name="subject_id"><option value="0">📚 Databanka</option><?php foreach ($subjects as $sj): ?><option value="<?= (int) $sj['id'] ?>" <?= (int) $sj['id'] === $target ? 'selected' : '' ?>><?= e($sj['name']) ?></option><?php endforeach; ?></select></div></div>
    <button class="btn btn-ghost" type="submit"><?= icon('upload', 16) ?>Importovat</button>
  </form>
</div>
<div class="mt-filter">
  <div class="search"><?= icon('search') ?><input type="search" placeholder="Hledat mapu podle názvu nebo pojmu…" data-mt-q aria-label="Hledat mapu"></div>
  <select data-mt-subj aria-label="Filtr podle předmětu"><option value="">Všechny mapy (<?= count($maps) ?>)</option><option value="0">📚 Jen databanka</option><?php foreach ($subjects as $sj): ?><option value="<?= (int) $sj['id'] ?>"><?= e($sj['name']) ?></option><?php endforeach; ?></select>
</div>
<div class="mt-grid" data-mt-grid>
  <?php foreach ($maps as $m):
    $d = json_decode((string) $m['data'], true) ?: [];
    $nn = count(array_filter((array) ($d['nodes'] ?? []), fn($n) => ($n['type'] ?? '') !== 'group'));
    $words = mb_strtolower(implode(' ', array_map(fn($n) => (string) ($n['text'] ?? $n['label'] ?? ''), (array) ($d['nodes'] ?? []))));
  ?>
    <article class="mt-card" data-mt data-subj="<?= (int) $m['subject_id'] ?>" data-q="<?= e(mb_strtolower($m['title']) . ' ' . mb_substr($words, 0, 3000)) ?>">
      <a class="mt-thumb" href="<?= url('admin/mapa/' . $m['id']) ?>" aria-label="Upravit mapu <?= e($m['title']) ?>"><?= map_thumb_svg((string) $m['data']) ?></a>
      <div class="mt-body">
        <h3><a href="<?= url('admin/mapa/' . $m['id']) ?>"><?= e($m['title']) ?></a></h3>
        <p class="mt-meta">
          <?= $m['subject'] ? '<span class="pill pill-blue">' . e($m['subject']) . '</span>' : '<span class="pill pill-sun">📚 databanka</span>' ?>
          <?= (int) $m['shared'] ? '<span class="pill pill-mint">🌐 sdíleno veřejně</span>' : '' ?>
          <span class="hint"><?= $nn ?> <?= cz_plural($nn, 'pojem', 'pojmy', 'pojmů') ?><?= $m['updated_at'] ? ' · upraveno ' . e(date('j. n. Y', strtotime((string) $m['updated_at']))) : '' ?></span>
        </p>
        <div class="mt-act">
          <?php if ($target && $tname): ?><button class="btn btn-sun btn-sm" type="button" data-mt-dup="<?= (int) $m['id'] ?>" data-to="<?= $target ?>">Vložit do předmětu</button><?php endif; ?>
          <a class="btn btn-sm" href="<?= url('admin/mapa/' . $m['id']) ?>"><?= icon('edit', 16) ?>Upravit</a>
          <a class="btn btn-ghost btn-sm btn-icon" href="<?= url('admin/mapa/' . $m['id'] . '/nahled') ?>" target="_blank" aria-label="Náhled" title="Náhled"><?= icon('eye', 16) ?></a>
          <button class="btn btn-ghost btn-sm btn-icon" type="button" data-mt-dup="<?= (int) $m['id'] ?>" aria-label="Duplikovat" title="Duplikovat (kopie vedle originálu)"><?= icon('copy', 16) ?></button>
          <button class="btn btn-ghost btn-sm btn-icon" type="button" data-api="map/<?= (int) $m['id'] ?>/delete" data-confirm="Smazat mapu „<?= e($m['title']) ?>“? Zmizí i z předmětu a přestane fungovat její veřejný odkaz." data-reload aria-label="Smazat" style="color:var(--danger)"><?= icon('trash', 16) ?></button>
        </div>
        <div class="mt-sels">
          <select class="mt-sel" data-mt-copy="<?= (int) $m['id'] ?>" aria-label="Kopírovat do…" title="Vytvořit kopii jinde"><?= $subjOpts('Kopírovat do…') ?></select>
          <select class="mt-sel" data-mt-move="<?= (int) $m['id'] ?>" aria-label="Přesunout do…" title="Přesunout mapu jinam"><?= $subjOpts('Přesunout do…') ?></select>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<p class="empty" data-mt-empty <?= $maps ? 'hidden' : '' ?>>Žádná mapa tu není. Založte první formulářem nahoře.</p>
<script>
(function () {
  var q = document.querySelector('[data-mt-q]'), sj = document.querySelector('[data-mt-subj]'), cards = [].slice.call(document.querySelectorAll('[data-mt]')), empty = document.querySelector('[data-mt-empty]');
  function norm(t) { return String(t).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  cards.forEach(function (c) { c._q = norm(c.dataset.q); });
  function filter() { var t = norm(q.value.trim()), s = sj.value, n = 0; cards.forEach(function (c) { var ok = (!t || c._q.indexOf(t) >= 0) && (s === '' || c.dataset.subj === s); c.hidden = !ok; if (ok) n++; }); empty.hidden = n > 0; }
  q.addEventListener('input', filter); sj.addEventListener('change', filter);
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-mt-dup]'); if (!b) return;
    b.disabled = true;
    pstApi('admin/api/map/' + b.dataset.mtDup + '/duplicate', b.dataset.to ? { subject_id: +b.dataset.to } : {}).then(function (j) {
      b.disabled = false; if (j.error) return toast(j.error, true);
      if (b.dataset.to) { toast('Mapa vložena do předmětu jako kopie.'); setTimeout(function () { location.href = j.url; }, 600); } else location.reload();
    });
  });
  document.addEventListener('change', function (e) {
    var s = e.target.closest('[data-mt-copy],[data-mt-move]'); if (!s || s.value === '') return;
    var copy = s.hasAttribute('data-mt-copy'), id = s.dataset.mtCopy || s.dataset.mtMove, to = +s.value, name = s.selectedOptions[0].textContent;
    s.value = '';
    pstApi('admin/api/map/' + id + '/' + (copy ? 'duplicate' : 'move'), { subject_id: to }).then(function (j) {
      if (j.error) return toast(j.error, true);
      toast(copy ? 'Kopie vytvořena: ' + name : 'Mapa přesunuta: ' + name); setTimeout(function () { location.reload(); }, 700);
    });
  });
})();
</script>
