<?php $t = teacher(); ?>
<div class="top">
  <?php if ($hero): ?><img class="hero-img" src="<?= e(media_url($hero)) ?>" alt=""><?php endif; ?>
  <?php partial('_topbar', ['online' => $onlineTotal, 'onlineLabel' => cz_plural($onlineTotal, 'student online', 'studenti online', 'studentů online')]); ?>
  <section class="wrap hero">
    <h1><?= setting('hero_title_html') ?: 'Učte se chytře, <mark>kdykoli a odkudkoli</mark>' ?></h1>
    <p class="lead"><?= e(setting('hero_lead', 'Prezentace s namluveným výkladem, materiály, videa, pojmové mapy a cvičné testy pro budoucí i současné učitele.')) ?></p>
    <form class="search" role="search" action="<?= url('hledat') ?>" method="get" onsubmit="return !window.homeFilterActive">
      <label for="hledat" class="sr-only">Hledat předmět</label>
      <?= icon('search') ?>
      <input id="hledat" name="q" type="search" autocomplete="off" placeholder="Název předmětu, kód nebo starší název…" data-home-search>
    </form>
    <div class="tags"><span class="lbl">Často hledané:</span>
      <?php foreach (array_slice(array_values(array_filter($subjects, fn($r) => (int) ($r['enabled'] ?? 1))), 0, 4) as $s): $x = $extras[$s['id']]; $label = $x['codes'][0]['code'] ?? $s['name']; ?>
        <button class="tag" type="button" data-quick="<?= e($label) ?>"><?= e($label) ?></button>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<main id="obsah" class="wrap">
  <div data-resume hidden></div>
  <div class="sec-head">
    <div><h2>Předměty</h2><p class="hint" data-count><?= count($subjects) ?> <?= cz_plural(count($subjects), 'předmět', 'předměty', 'předmětů') ?></p></div>
    <div class="seg" role="group" aria-label="Filtr přístupu">
      <button type="button" aria-pressed="true" data-filter="all">Vše</button>
      <button type="button" aria-pressed="false" data-filter="public">Volně přístupné</button>
      <button type="button" aria-pressed="false" data-filter="locked">S kódem</button>
    </div>
  </div>
  <div class="grid-cards" data-subjects>
    <?php foreach ($subjects as $i => $s): $x = $extras[$s['id']]; $off = !(int) ($s['enabled'] ?? 1); $locked = !$off && Access::isLocked($s); $on = $off ? 0 : ($online[$s['id']] ?? 0);
      $hay = mb_strtolower($s['name'] . ' ' . implode(' ', $x['aliases']) . ' ' . implode(' ', array_column($x['codes'], 'code')) . ' ' . $s['description']); ?>
      <<?= $off ? 'div class="card card-off" aria-disabled="true" title="Předmět je teď vypnutý"' : 'a class="card" href="' . url('p/' . $s['slug']) . '"' ?> data-hay="<?= e($hay) ?>" data-locked="<?= $locked ? '1' : '0' ?>">
        <div class="card-cover tint-<?= e($s['color']) ?>">
          <?php if ($s['image']): ?><img src="<?= e(media_url($s['image'])) ?>" alt="" loading="lazy"><?php else: ?><?= constellation((int) $s['id'] * 7 + 3) ?><?php endif; ?>
          <div class="card-badges">
            <?php if ($on > 0): ?><span class="pill"><span class="dot" style="width:7px;height:7px;box-shadow:none"></span><?= $on ?> online</span><?php endif; ?>
            <?php if ($locked): ?><span class="pill"><?= icon('lock', 13) ?>Kód</span><?php endif; ?>
            <?php if ($off): ?><span class="pill"><?= icon('power', 13) ?>Vypnuto</span><?php endif; ?>
          </div>
        </div>
        <div class="card-body">
          <div>
            <h3><?= e($s['name']) ?></h3>
            <?php if ($x['aliases']): ?><p class="card-alias">také: <?= e(implode(', ', $x['aliases'])) ?></p><?php endif; ?>
          </div>
          <?php if ($s['description']): ?><p class="card-desc"><?= e(mb_strimwidth($s['description'], 0, 140, '…')) ?></p><?php endif; ?>
          <?php if ($x['codes']): ?><div class="codes">
            <?php foreach (array_slice($x['codes'], 0, 3) as $c): ?><span class="code"><?= e($c['code']) ?></span><?php endforeach; ?>
            <?php if (count($x['codes']) > 3): ?><span class="code" style="background:var(--line2);border-color:transparent" title="<?= e(implode(', ', array_column(array_slice($x['codes'], 3), 'code'))) ?>">+<?= count($x['codes']) - 3 ?> <?= cz_plural(count($x['codes']) - 3, 'kód', 'kódy', 'kódů') ?></span><?php endif; ?>
          </div><?php endif; ?>
          <div class="card-foot">
            <?php $ln = (int) $x['learners']; ?><span class="meta meta-learn" title="Kolik různých studentů předmět na tomto webu studovalo"><?= icon('users', 15) ?><span><?= $ln ? cz_plural($ln, 'Studoval', 'Studovali', 'Studovalo') . ' <b>' . $ln . '</b> ' . cz_plural($ln, 'student', 'studenti', 'studentů') : 'Zatím bez studentů' ?></span></span>
            <?php if ($off): ?><span class="meta">Momentálně vypnuto</span><?php else: ?><span class="go"><?= icon('arrow-right', 18) ?></span><?php endif; ?>
          </div>
        </div>
      </<?= $off ? 'div' : 'a' ?>>
    <?php endforeach; ?>
  </div>
  <div class="empty" data-empty <?= $subjects ? 'hidden' : '' ?>><?= $subjects ? 'Nic jsme nenašli. Zkuste kód předmětu nebo jiný název – nebo <a href="#" data-fulltext>hledat v textu prezentací</a>.' : 'Zatím tu nejsou žádné předměty.' ?></div>
  <div style="height:72px"></div>
</main>
