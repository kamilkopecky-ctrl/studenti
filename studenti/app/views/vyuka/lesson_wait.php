<?php $t = teacher(); ?>
<div class="vy-home-top"><button class="vy-theme theme-toggle" type="button" data-theme-toggle aria-label="Přepnout světlý a tmavý režim" title="Světlý / tmavý režim"><span class="ic-moon"><?= icon('moon', 18) ?></span><span class="ic-sun"><?= icon('sun', 18) ?></span></button></div>
<main class="vy-home" id="obsah">
  <div class="vy-home-card" data-vy-lwait="<?= e($token) ?>">
    <img class="vy-home-av" src="<?= e(media_url($t['avatar'])) ?>" alt="">
    <p class="vy-kicker"><?= e($t['name']) ?> · výuka</p>
    <h1><?= e($l['title']) ?></h1>
    <div class="vy-spin" aria-hidden="true"></div>
    <p class="vy-sub" role="status">Hodina ještě nezačala. Nechte stránku otevřenou – jakmile vyučující začne promítat, připojíte se automaticky.</p>
  </div>
</main>
<script>
(function () {
  var t = document.querySelector('[data-vy-lwait]').dataset.vyLwait;
  function check() { pstApi('api/l/' + t + '?t=' + Date.now()).then(function (j) { if (j.live && j.url) location.href = j.url; else setTimeout(check, 4000); }); }
  setTimeout(check, 3000);
})();
</script>
