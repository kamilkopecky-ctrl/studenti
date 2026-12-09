<div class="adm-head"><h1>Přehled</h1><a class="btn btn-sun" href="<?= url('admin/predmet/new') ?>"><?= icon('plus', 18) ?>Nový předmět</a></div>
<div class="kpis">
  <div class="kpi"><span>Zobrazení (30 dní)</span><b><?= number_format($stats['visits30'], 0, ',', ' ') ?></b></div>
  <div class="kpi"><span>Návštěvníci (30 dní)</span><b><?= number_format($stats['uniq30'], 0, ',', ' ') ?></b></div>
  <div class="kpi"><span>Právě online</span><b><?= $stats['online'] ?></b></div>
  <div class="kpi"><span>Stažení materiálů</span><b><?= $stats['downloads30'] ?></b></div>
  <div class="kpi"><span>Vyplněné testy</span><b><?= $stats['tests30'] ?></b></div>
  <div class="kpi"><span>Zprávy v chatech</span><b><?= $stats['chat30'] ?></b></div>
</div>
<?php if ($reports): ?><a class="alert alert-warn" href="<?= url('admin/chat') ?>" style="display:block;margin:16px 0;text-decoration:none">V chatech čeká <?= $reports ?> nahlášených zpráv – zkontrolovat ›</a><?php endif; ?>
<div class="adm-grid">
  <section class="panel"><h3>Návštěvnost za 30 dní</h3><?php partial('admin/_bars', ['rows' => $daily]); ?></section>
  <section class="panel"><h3>Nejčtenější prezentace</h3>
    <?php if (!$topPres): ?><p class="hint">Zatím žádná data.</p><?php endif; ?>
    <ol class="toplist"><?php foreach ($topPres as $p): ?><li><a href="<?= url('admin/statistiky?p=' . $p['id']) ?>"><?= e($p['title']) ?></a><b><?= $p['n'] ?></b></li><?php endforeach; ?></ol>
  </section>
  <section class="panel"><h3>Předměty</h3>
    <ul class="toplist"><?php foreach ($subjects as $s): ?><li><a href="<?= url('admin/predmet/' . $s['id'] . '/obsah') ?>"><?= e($s['name']) ?></a><?= $s['status'] === 'draft' ? '<span class="pill">koncept</span>' : '' ?></li><?php endforeach; ?></ul>
  </section>
  <section class="panel"><h3>AI tento měsíc</h3>
    <?php if (!$ai): ?><p class="hint">Zatím bez využití.</p><?php endif; ?>
    <?php foreach ($ai as $r): ?><p><?= $r['service'] === 'openai' ? 'OpenAI' : 'ElevenLabs' ?>: <b><?= number_format((int) $r['u'], 0, ',', ' ') ?></b> <?= $r['service'] === 'openai' ? 'tokenů' : 'znaků' ?> (<?= $r['n'] ?>× volání)</p><?php endforeach; ?>
  </section>
</div>
