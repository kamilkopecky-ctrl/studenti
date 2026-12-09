<div class="top">
  <?php partial('_topbar'); ?>
  <section class="wrap hero subj-hero">
    <nav class="crumbs" aria-label="Drobečková navigace"><a href="<?= url('') ?>">Předměty</a> › <?= e($s['name']) ?></nav>
    <h1><?= e($s['name']) ?></h1>
  </section>
</div>
<main id="obsah" class="wrap">
  <form class="gate" method="post" action="<?= url('p/' . $s['slug'] . '/vstup') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div style="display:flex;align-items:center;gap:12px"><span class="row-ic pill-sun" style="width:48px;height:48px"><?= icon('lock', 22) ?></span>
      <div><h2 style="font-size:22px">Předmět je chráněný vstupním kódem</h2><p class="hint">Kód dostanete od vyučujícího. Stačí ho zadat jednou – platí do konce akademického roku.</p></div></div>
    <?php foreach (flash() as [$type, $msg]): ?><div class="alert alert-<?= $type === 'err' ? 'err' : 'ok' ?>" role="alert"><?= e($msg) ?></div><?php endforeach; ?>
    <div class="field"><label for="heslo">Vstupní kód</label><input id="heslo" name="heslo" type="password" autocomplete="off" required autofocus></div>
    <button class="btn btn-sun" type="submit">Vstoupit <?= icon('arrow-right', 18) ?></button>
  </form>
  <?php partial('_notice', ['s' => $s]); ?>
</main>
