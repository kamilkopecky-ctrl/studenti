<?php /* záložky lekce prezenční výuky */ $vt = $vt ?? ''; $lid = (int) $l['id']; ?>
<nav class="vy-tabs" aria-label="Části lekce">
  <a href="<?= url('admin/vyuka/' . $lid) ?>" <?= $vt === 'edit' ? 'aria-current="page"' : '' ?>><?= icon('edit', 16) ?>Úpravy lekce</a>
  <a href="<?= url('admin/vyuka/' . $lid . '/vysledky') ?>" <?= $vt === 'res' ? 'aria-current="page"' : '' ?>><?= icon('chart', 16) ?>Výsledky aktivit</a>
  <a href="<?= url('admin/vyuka/' . $lid . '/otazky') ?>" <?= $vt === 'qa' ? 'aria-current="page"' : '' ?>>💬 Otázky a odpovědi</a>
</nav>
