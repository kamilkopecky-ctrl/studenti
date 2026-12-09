<?php /* stav běžící hodiny v seznamu lekcí (obnovuje se i živě skriptem) */ ?>
<span class="vy-live-row">
  <b><?= $ls['paused'] ? '⏸ Pozastaveno' : '▶ Krok ' . (int) $ls['pos'] . ' z ' . (int) $ls['total'] ?></b>
  <span data-l="what"><?= e($ls['what']) ?></span>
</span>
<span class="vy-live-row vy-live-meta">
  <?php if ($ls['phase'] !== ''): ?><span class="pill"><?= e($ls['phase']) ?></span><?php endif; ?>
  <span class="pill">📱 <?= (int) $ls['online'] ?> připojeno</span>
  <?php if ($ls['qopen']): ?><span class="pill pill-sun">💬 <?= (int) $ls['qopen'] ?> <?= cz_plural((int) $ls['qopen'], 'nezodpovězená otázka', 'nezodpovězené otázky', 'nezodpovězených otázek') ?></span><?php endif; ?>
  <?php if ($ls['shown']): ?><span class="pill">📺 otázka na plátně</span><?php endif; ?>
  <span class="pill">kód <?= e(substr($ls['code'], 0, 3) . ' ' . substr($ls['code'], 3)) ?> · <?= (int) $ls['mins'] ?> min</span>
</span>
