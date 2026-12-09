<div class="top">
  <?php partial('_topbar'); ?>
  <section class="wrap hero" style="padding-bottom:90px">
    <nav class="crumbs"><a href="<?= url('') ?>">Předměty</a> › Hledání</nav>
    <h1>Hledání v prezentacích</h1>
    <form class="search" action="<?= url('hledat') ?>" method="get" role="search"><label class="sr-only" for="q">Hledaný výraz</label><?= icon('search') ?><input id="q" name="q" value="<?= e($q) ?>" placeholder="Pojem, který hledáte…" autofocus></form>
  </section>
</div>
<main id="obsah" class="wrap" style="padding:36px 24px 80px">
  <?php if ($q !== '' && !$results): ?><div class="empty">Pro „<?= e($q) ?>“ jsme v prezentacích nic nenašli.</div><?php endif; ?>
  <?php foreach ($results as $r): $snip = e($r['snip']); $snip = preg_replace('~(' . preg_quote(e($q), '~') . ')~iu', '<mark>$1</mark>', $snip); ?>
    <a class="row result" href="<?= url('p/' . $r['slug'] . '/prezentace/' . $r['pid'] . '#' . $r['num']) ?>">
      <span class="row-ic pill-blue"><?= $r['locked'] ? icon('lock', 18) : icon('slides', 18) ?></span>
      <span class="row-main"><b><?= e($r['title']) ?> · slajd <?= (int) $r['num'] ?></b><small><?= e($r['sname']) ?></small><small>…<?= $snip ?>…</small></span>
    </a>
  <?php endforeach; ?>
</main>
