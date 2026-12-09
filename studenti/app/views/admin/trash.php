<div class="adm-head"><h1>Koš</h1></div>
<p class="hint" style="margin-bottom:14px">Smazané položky se po 30 dnech odstraní natrvalo.</p>
<section class="panel"><h3>Předměty</h3>
  <?php foreach ($subjects as $s): ?><div class="li"><span class="li-main"><b><?= e($s['name']) ?></b><small>smazáno <?= e(date('j. n. Y', strtotime($s['deleted_at']))) ?></small></span><button class="btn btn-ghost btn-sm" data-api="subject/<?= (int) $s['id'] ?>/restore" data-reload>Obnovit</button></div><?php endforeach; ?>
  <?php if (!$subjects): ?><p class="hint">Prázdné.</p><?php endif; ?>
</section>
<section class="panel" style="margin-top:14px"><h3>Prezentace</h3>
  <?php foreach ($pres as $p): ?><div class="li"><span class="li-main"><b><?= e($p['title']) ?></b><small>smazáno <?= e(date('j. n. Y', strtotime($p['deleted_at']))) ?></small></span><button class="btn btn-ghost btn-sm" data-api="pres/<?= (int) $p['id'] ?>/restore" data-reload>Obnovit</button></div><?php endforeach; ?>
  <?php if (!$pres): ?><p class="hint">Prázdné.</p><?php endif; ?>
</section>
