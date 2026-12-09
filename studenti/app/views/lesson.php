<?php
$sl = $s['slug'];
$typeLbl = ['pres' => 'Prezentace', 'material' => 'Materiál', 'video' => 'Video', 'link' => 'Odkaz', 'map' => 'Pojmová mapa', 'test' => 'Cvičný test', 'text' => ''];
?>
<div class="top">
  <?php if ($s['image']): ?><img class="hero-img" src="<?= e(media_url($s['image'])) ?>" alt=""><?php endif; ?>
  <?php partial('_topbar', ['online' => $online, 'onlineLabel' => 'připojeno', 'subjectId' => $s['id']]); ?>
  <section class="wrap hero subj-hero" style="padding-bottom:80px">
    <nav class="crumbs" aria-label="Drobečková navigace"><a href="<?= url('') ?>">Předměty</a> › <a href="<?= url("p/$sl?tab=lessons") ?>"><?= e($s['name']) ?></a> › Lekce <?= (int) $num ?></nav>
    <p class="alias">Lekce <?= (int) $num ?> z <?= (int) $count ?><?= !$l['published'] ? ' · koncept (studenti ji nevidí)' : '' ?></p>
    <h1 style="font-size:clamp(28px,4.2vw,48px)"><?= e($l['title']) ?></h1>
  </section>
</div>
<main id="obsah" class="wrap lesson-page" data-lesson-page="<?= (int) $l['id'] ?>" style="margin-top:-46px;position:relative;z-index:3;padding-bottom:60px">
  <?php if (trim((string) ($l['welcome'] ?? '')) !== ''): $tch = teacher(); ?>
    <section class="panel lesson-welcome">
      <img class="lw-photo" src="<?= e(media_url($tch['avatar'])) ?>" alt="<?= e($tch['name']) ?>">
      <div class="lw-body">
        <h2>Úvodní slovo</h2>
        <div class="prose"><?= simple_md((string) $l['welcome']) ?></div>
        <p class="lw-sign"><b><?= e($tch['title']) ?></b></p>
      </div>
    </section>
  <?php endif; ?>

  <?php if (trim((string) $l['intro']) !== ''): ?>
    <section class="panel lesson-guide">
      <h2><?= icon('book', 20) ?>Průvodce studiem</h2>
      <div class="prose"><?= simple_md((string) $l['intro']) ?></div>
    </section>
  <?php endif; ?>

  <?php $keyItems = array_filter($items, fn($it) => !empty($it['featured']) && $it['type'] !== 'text' && $it['ref']); if ($keyItems): ?>
    <section class="panel lesson-key">
      <h2><span class="lk-ic"><?= icon('star', 20) ?></span>Základní literatura</h2>
      <p class="hint">Tohle je pro lekci nejdůležitější – projděte si to určitě.</p>
      <ul class="lk-list">
        <?php foreach ($keyItems as $k => $it): ?><li><a href="#krok-<?= $k + 1 ?>"><span class="lk-n"><?= $k + 1 ?></span><span><b><?= e($it['ref']['title']) ?></b><small><?= e($typeLbl[$it['type']] ?? '') ?></small></span></a></li><?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <?php if ($items): ?><h2 class="vid-h"><span>Postup lekcí</span><span class="vid-h-n"><?= count($items) ?> <?= cz_plural(count($items), 'krok', 'kroky', 'kroků') ?></span></h2><?php endif; ?>
  <ol class="lesson-steps">
    <?php foreach ($items as $k => $it): $r = $it['ref']; $note = trim((string) $it['body']); ?>
      <li class="lstep lstep-<?= e($it['type']) ?><?= !empty($it['featured']) && $it['type'] !== 'text' ? ' lstep-key' : '' ?>" id="krok-<?= $k + 1 ?>">
        <span class="lstep-n"><?= $k + 1 ?></span>
        <div class="lstep-body panel">
          <?php if ($it['type'] === 'text'): ?>
            <?php if ($it['title']): ?><h3><?= e($it['title']) ?></h3><?php endif; ?>
            <div class="prose"><?= simple_md($note) ?></div>
          <?php else: ?>
            <span class="lstep-type"><?= e($typeLbl[$it['type']] ?? '') ?><?php if (!empty($it['featured'])): ?><span class="lstep-keybadge"><?= icon('star', 13) ?>Základní literatura</span><?php endif; ?></span>
            <?php if ($note !== ''): ?><p class="lstep-note"><?= nl2br(e($note)) ?></p><?php endif; ?>

            <?php if ($it['type'] === 'pres'): $th = $r['thumb']; ?>
              <a class="lstep-pres" href="<?= url("p/$sl/prezentace/{$r['id']}") ?>">
                <span class="lstep-thumb"><span class="sr-slide" data-thumb='<?= e($th ? $th['data'] : '{}') ?>' data-w="<?= (int) $r['slide_w'] ?>" data-h="<?= (int) $r['slide_h'] ?>" data-media="<?= e(media_url('pres/' . $r['id'] . '/')) ?>" <?= $th && $th['use_fallback'] && $th['image_fallback'] ? 'data-fallback="' . e(media_url($th['image_fallback'])) . '"' : '' ?>></span></span>
                <span class="lstep-main"><b><?= e($r['title']) ?></b><small><?= (int) $r['n'] ?> <?= cz_plural((int) $r['n'], 'slajd', 'slajdy', 'slajdů') ?><?= $r['na'] > 0 ? ' · s namluveným výkladem' : '' ?></small><span class="pill pill-sun" data-progress-for="<?= (int) $r['id'] ?>" hidden></span><span class="btn btn-sun btn-sm">Otevřít prezentaci <?= icon('arrow-right', 16) ?></span></span>
              </a>

            <?php elseif ($it['type'] === 'material'): $ext = strtoupper(pathinfo($r['file'] ?: (string) $r['url'], PATHINFO_EXTENSION)) ?: 'WEB'; $u = $r['file'] ? media_url($r['file']) : (string) $r['url']; ?>
              <div class="lstep-mat">
                <a class="lstep-mat-cover" href="<?= e($u) ?>" target="_blank" rel="noopener"><?php if ($r['thumb']): ?><img src="<?= e(media_url($r['thumb'])) ?>" alt="" loading="lazy"><?php else: ?><span><?= e($ext) ?></span><?php endif; ?></a>
                <span class="lstep-main"><b><?= e($r['title']) ?></b><?php if ($r['description']): ?><small><?= e($r['description']) ?></small><?php endif; ?>
                  <span class="mat-act"><a class="btn btn-ghost btn-sm" href="<?= e($u) ?>" target="_blank" rel="noopener"><?= $r['file'] ? 'Zobrazit' : 'Otevřít ↗' ?></a><?php if ($r['file']): ?><a class="btn btn-sm" href="<?= e($u) ?>?dl=1"><?= icon('download', 16) ?>Stáhnout</a><?php endif; ?></span></span>
              </div>

            <?php elseif ($it['type'] === 'video'): $pl = video_player($r['provider'], $r['ref']); ?>
              <h3 class="lstep-title"><?= e($r['title']) ?></h3>
              <?php if ($pl['type'] === 'iframe'): ?>
                <div class="video lstep-video" data-video-src="<?= e($pl['src']) ?>" data-video-id="<?= (int) $r['id'] ?>" role="button" tabindex="0" aria-label="Přehrát video <?= e($r['title']) ?>"><?php if ($pl['thumb']): ?><img src="<?= e($pl['thumb']) ?>" alt="" loading="lazy" onerror="this.remove()"><?php endif; ?><span class="play" aria-hidden="true"><?= icon('play', 24) ?></span></div>
                <a class="video-out hint" href="<?= e($pl['watch']) ?>" target="_blank" rel="noopener">Nejde přehrát? Otevřít ve zdroji ↗</a>
              <?php elseif ($pl['type'] === 'file'): ?>
                <div class="video lstep-video"><video controls preload="metadata" playsinline src="<?= e($pl['src']) ?>" data-video-id="<?= (int) $r['id'] ?>"></video></div>
              <?php else: ?>
                <a class="btn btn-sun btn-sm" href="<?= e($pl['src']) ?>" target="_blank" rel="noopener"><?= icon('play', 16) ?>Přehrát na webu zdroje ↗</a>
              <?php endif; ?>

            <?php elseif ($it['type'] === 'link'): ?>
              <a class="lstep-link" href="<?= e($r['url']) ?>" target="_blank" rel="noopener" data-link-id="<?= (int) $r['id'] ?>"><span class="row-ic pill-blue"><?= icon('link', 18) ?></span><span class="lstep-main"><b><?= e($r['title']) ?></b><small><?= e(preg_replace('~^www\.~', '', (string) parse_url($r['url'], PHP_URL_HOST))) ?><?= $r['description'] ? ' · ' . e($r['description']) : '' ?></small></span><?= icon('arrow-right', 18) ?></a>

            <?php elseif ($it['type'] === 'map'): $md = json_decode((string) $r['data'], true) ?: []; $nn = count(array_filter($md['nodes'] ?? [], fn($x) => ($x['type'] ?? 'text') !== 'group')); ?>
              <a class="lstep-link" href="<?= url("p/$sl/mapa/{$r['id']}") ?>"><span class="row-ic pill-mint"><?= icon('map', 18) ?></span><span class="lstep-main"><b><?= e($r['title']) ?></b><small><?= $nn ?> <?= cz_plural($nn, 'pojem', 'pojmy', 'pojmů') ?></small></span><span class="btn btn-ghost btn-sm">Otevřít mapu</span></a>

            <?php elseif ($it['type'] === 'test'): ?>
              <a class="lstep-link" href="<?= url("p/$sl/test/{$r['id']}") ?>"><span class="row-ic pill-sun"><?= icon('check', 18) ?></span><span class="lstep-main"><b><?= e($r['title']) ?></b><small><?= (int) $r['nq'] ?> <?= cz_plural((int) $r['nq'], 'otázka', 'otázky', 'otázek') ?> · <span data-best-for="<?= (int) $r['id'] ?>">výsledek vidíte jen vy</span></small></span><span class="btn btn-sun btn-sm">Spustit test</span></a>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
  <?php if (!$items && trim((string) $l['intro']) === ''): ?><div class="empty">Lekce se připravuje.</div><?php endif; ?>

  <div class="lesson-finish panel">
    <label class="oc-item lesson-done-toggle"><input type="checkbox" data-lesson-check="<?= (int) $l['id'] ?>"><span class="oc-box" aria-hidden="true"><?= icon('check', 16) ?></span><span class="oc-text">Lekci mám prostudovanou</span></label>
    <nav class="lesson-nav">
      <?php if ($prev): ?><a class="btn btn-ghost" href="<?= url("p/$sl/lekce/{$prev['id']}") ?>"><?= icon('arrow-left', 16) ?>Předchozí lekce</a><?php endif; ?>
      <a class="btn btn-ghost" href="<?= url("p/$sl?tab=lessons") ?>">Všechny lekce</a>
      <?php if ($next): ?><a class="btn btn-sun" href="<?= url("p/$sl/lekce/{$next['id']}") ?>">Další lekce: <?= e(mb_strimwidth($next['title'], 0, 40, '…')) ?> <?= icon('arrow-right', 16) ?></a><?php endif; ?>
    </nav>
  </div>
</main>
<script src="<?= asset('js/slide-render.js') ?>" defer></script>
