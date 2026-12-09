<div class="adm-head">
  <div><a class="back" href="<?= url('admin/vyuka') ?>"><?= icon('chev-left', 16) ?> Výuka v učebně</a><h1><?= e($l['title']) ?></h1></div>
  <div class="vy-ed-act"><label class="switch" title="Studenti mohou během celé hodiny posílat otázky"><input type="checkbox" data-vy-qa="<?= (int) $l['id'] ?>" <?= (int) ($l['qa'] ?? 1) ? 'checked' : '' ?>><span class="switch-ui" aria-hidden="true"></span><span class="switch-lbl">💬 dotazy studentů povoleny</span></label></div>
</div>
<?php partial('admin/_vy_tabs', ['l' => $l, 'vt' => 'qa']); ?>
<?php if (!$runs): ?>
  <div class="empty">Lekce se zatím nepromítala. Otázky studentů se tu objeví během hodiny – posílají je z mobilu tlačítkem „💬 Zeptat se“.</div>
<?php else: ?>
  <div class="vy-runs">
    <?php foreach ($runs as $r): ?>
      <a class="vy-run<?= (int) $r['id'] === $rid ? ' cur' : '' ?>" href="?beh=<?= (int) $r['id'] ?>"><b><?= e(date('j. n. Y H:i', strtotime($r['started_at']))) ?><?= $r['ended_at'] ? '' : ' · ● běží' ?></b><small><?= (int) $r['n'] ?> <?= cz_plural((int) $r['n'], 'otázka', 'otázky', 'otázek') ?></small></a>
    <?php endforeach; ?>
  </div>
  <section class="vy-qa" data-vy-qapage="<?= (int) $l['id'] ?>" data-run="<?= $rid ?>" data-live="<?= $live ? 1 : 0 ?>">
    <div class="vy-qa-stats" data-qa-stats></div>
    <div class="vy-qa-filter" role="tablist">
      <button class="btn btn-ghost btn-sm" type="button" data-f="new" aria-pressed="true">⏳ Nezodpovězené</button>
      <button class="btn btn-ghost btn-sm" type="button" data-f="answered" aria-pressed="false">✓ Zodpovězené</button>
      <button class="btn btn-ghost btn-sm" type="button" data-f="hidden" aria-pressed="false">✗ Zamítnuté</button>
      <button class="btn btn-ghost btn-sm" type="button" data-f="all" aria-pressed="false">Všechny</button>
      <?php if ($live): ?><span class="hint">● živě – obnovuje se samo</span><?php endif; ?>
    </div>
    <div class="vy-qa-list" data-qa-list></div>
  </section>
  <script>window.VYQA = <?= json_encode(['qs' => $qs, 'shown' => $shown], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<?php endif; ?>
<script src="<?= asset('js/vyuka-editor.js') ?>" defer></script>
