<?php $t = teacher(); ?>
<div class="vy-home-top"><button class="vy-theme theme-toggle" type="button" data-theme-toggle aria-label="Přepnout světlý a tmavý režim" title="Světlý / tmavý režim"><span class="ic-moon"><?= icon('moon', 18) ?></span><span class="ic-sun"><?= icon('sun', 18) ?></span></button></div>
<main class="vy-home" id="obsah">
  <div class="vy-home-card">
    <img class="vy-home-av" src="<?= e(media_url($t['avatar'])) ?>" alt="">
    <p class="vy-kicker"><?= e($t['name']) ?> · výuka</p>
    <h1>Připojte se k hodině</h1>
    <p class="vy-sub">Naskenujte QR kód z plátna, nebo zadejte šestimístný kód.</p>
    <?php if (!empty($err)): ?><div class="alert alert-err" role="alert">Hodina s tímto kódem neběží. Zkontrolujte kód na plátně.</div><?php endif; ?>
    <form class="vy-code-form" method="get" action="<?= url(Vyuka::standalone() ? '' : 'vyuka') ?>">
      <label class="sr-only" for="vy-k">Kód hodiny</label>
      <input id="vy-k" name="k" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="off" placeholder="123 456" required autofocus>
      <button class="btn btn-sun" type="submit">Připojit <?= icon('arrow-right', 18) ?></button>
    </form>
  </div>
  <?php if (!empty($lessons)): ?>
  <section class="vy-lessons" aria-label="Lekce">
    <h2>Lekce</h2>
    <?php foreach ($lessons as $l): ?>
      <div class="vy-lesson<?= $l['live'] ? ' is-live' : '' ?>">
        <div><b><?= e($l['title']) ?></b><?php if (trim((string) $l['note']) !== ''): ?><p><?= nl2br(e(mb_strimwidth((string) $l['note'], 0, 300, '…'))) ?></p><?php endif; ?></div>
        <?php if ($l['live']): ?><a class="btn btn-sun btn-sm" href="<?= url('v/' . $l['live']) ?>"><span class="vy-dot" aria-hidden="true"></span>Právě probíhá – připojit</a><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>
</main>
