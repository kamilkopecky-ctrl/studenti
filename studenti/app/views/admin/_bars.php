<?php $max = max(1, ...array_map(fn($r) => (int) $r['n'], $rows ?: [['n' => 1]])); ?>
<?php if (!$rows): ?><p class="hint">Zatím žádná data – návštěvnost se začne zobrazovat, jakmile stránky někdo otevře.</p><?php else: ?>
<div class="bars" role="img" aria-label="Graf návštěvnosti po dnech">
  <?php foreach ($rows as $r): ?><div class="bar" title="<?= e(date('j. n.', strtotime($r['d']))) ?>: <?= (int) $r['n'] ?> zobrazení, <?= (int) $r['u'] ?> návštěvníků"><span style="height:<?= round($r['n'] / $max * 100) ?>%"></span><i style="height:<?= round($r['u'] / $max * 100) ?>%"></i></div><?php endforeach; ?>
</div>
<div class="bars-legend"><span><i class="lg1"></i>zobrazení</span><span><i class="lg2"></i>unikátní návštěvníci</span><span><?= e(date('j. n.', strtotime($rows[0]['d']))) ?> – <?= e(date('j. n.', strtotime(end($rows)['d']))) ?></span></div>
<?php endif; ?>
