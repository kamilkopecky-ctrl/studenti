<div class="adm-head"><h1>Předměty</h1><a class="btn btn-sun" href="<?= url('admin/predmet/new') ?>"><?= icon('plus', 18) ?>Nový předmět</a></div>
<p class="hint" style="margin-bottom:14px">Pořadí změníte přetažením za úchyt <?= icon('drag', 14) ?>.</p>
<div class="list subj-list" data-sortable="subject">
  <?php foreach ($subjects as $s): $x = $extras[$s['id']]; ?>
    <div class="li<?= (int) $s['enabled'] ? '' : ' li-off' ?>" data-id="<?= (int) $s['id'] ?>">
      <span class="handle" aria-hidden="true"><?= icon('drag', 18) ?></span>
      <span class="thumb-s tint-<?= e($s['color']) ?>"><?php if ($s['image']): ?><img src="<?= e(media_url($s['image'])) ?>" alt=""><?php endif; ?></span>
      <span class="li-main"><b><?= e($s['name']) ?></b>
        <small><?= $x['aliases'] ? 'také: ' . e(implode(', ', $x['aliases'])) . ' · ' : '' ?><?= count($x['codes']) ?> <?= cz_plural(count($x['codes']), 'kód', 'kódy', 'kódů') ?> · <?= $x['pres'] ?> prezentací · <?= $x['files'] ?> materiálů · <?= $x['tests'] ?> testů</small></span>
      <span class="pills">
        <?= $s['status'] === 'draft' ? '<span class="pill">koncept</span>' : '<span class="pill pill-mint">publikováno</span>' ?>
        <?= ['public' => '<span class="pill">veřejný</span>', 'global' => '<span class="pill pill-sun">' . icon('lock', 12) . ' kód</span>', 'own' => '<span class="pill pill-sun">' . icon('lock', 12) . ' vlastní kód</span>'][$s['access']] ?>
        <?php if (!empty($online[$s['id']])): ?><span class="pill pill-blue"><?= $online[$s['id']] ?> online</span><?php endif; ?>
      </span>
      <span class="li-act">
        <label class="switch" title="Zapnout / vypnout předmět"><input type="checkbox" data-subject-toggle="<?= (int) $s['id'] ?>" <?= (int) $s['enabled'] ? 'checked' : '' ?>><span class="switch-ui" aria-hidden="true"></span><span class="switch-lbl"><?= (int) $s['enabled'] ? 'zapnuto' : 'vypnuto' ?></span></label>
        <a class="btn btn-sm" href="<?= url('admin/predmet/' . $s['id'] . '/obsah') ?>">Obsah</a>
        <?php $vn = $vyN[(int) $s['id']] ?? 0; ?><a class="btn btn-ghost btn-sm" href="<?= e(Vyuka::adminUrl() . '?predmet=' . (int) $s['id'] . ($vn ? '' : '&nova=1')) ?>" title="<?= $vn ? 'Lekce prezenční výuky (/vyuka) k tomuto předmětu' : 'Založit lekci prezenční výuky (/vyuka) k tomuto předmětu' ?>">🎓 Výuka<?= $vn ? ' <span class="pill pill-sun">' . $vn . '</span>' : ' +' ?></a>
        <a class="btn btn-ghost btn-sm" href="<?= url('admin/predmet/' . $s['id']) ?>"><?= icon('edit', 16) ?>Upravit</a>
        <a class="btn btn-ghost btn-sm btn-icon" href="<?= url('p/' . $s['slug']) ?>" target="_blank" aria-label="Zobrazit na webu"><?= icon('eye', 16) ?></a>
        <button class="btn btn-ghost btn-sm btn-icon" type="button" data-api="subject/<?= (int) $s['id'] ?>/duplicate" data-reload aria-label="Duplikovat"><?= icon('copy', 16) ?></button>
      </span>
    </div>
  <?php endforeach; ?>
  <?php if (!$subjects): ?><div class="empty">Zatím žádné předměty. Začněte tlačítkem Nový předmět.</div><?php endif; ?>
</div>
