<?php /* veřejně sdílená pojmová mapa (odkaz /s/… nebo vložení /embed/…) – bez přihlášení a bez kódu */ ?>
<?php if (empty($embed)): ?>
<div class="top">
  <section class="wrap hero subj-hero" style="padding-bottom:70px;padding-top:34px">
    <p class="crumbs" style="margin:0"><?= e(teacher()['name']) ?> › Pojmová mapa</p>
    <h1 style="font-size:clamp(28px,4vw,44px)"><?= e($m['title']) ?></h1>
  </section>
</div>
<?php endif; ?>
<main id="obsah" class="<?= empty($embed) ? 'wrap' : 'map-embed' ?>" style="<?= empty($embed) ? 'margin-top:-46px;position:relative;z-index:3;padding-bottom:50px' : '' ?>">
  <div class="map-wrap" data-map tabindex="0" aria-label="Pojmová mapa – posun tažením, přiblížení kolečkem nebo gestem">
    <div class="map-tools">
      <label class="sr-only" for="mapq">Hledat v mapě</label>
      <input id="mapq" class="input" style="min-height:40px;width:180px" placeholder="Hledat pojem…" data-map-search>
      <button class="btn btn-ghost btn-sm btn-icon" type="button" data-zoom="1.25" aria-label="Přiblížit"><?= icon('zoom-in', 18) ?></button>
      <button class="btn btn-ghost btn-sm btn-icon" type="button" data-zoom="0.8" aria-label="Oddálit"><?= icon('zoom-out', 18) ?></button>
      <button class="btn btn-ghost btn-sm" type="button" data-fit>Celá mapa</button>
      <button class="btn btn-sun btn-sm" type="button" data-walk>Projít krok za krokem</button>
      <?php if (!empty($embed)): ?><a class="btn btn-ghost btn-sm" href="<?= url('s/' . $token) ?>" target="_blank" rel="noopener" title="Otevřít v novém okně">↗</a><?php endif; ?>
    </div>
    <div class="map-canvas" data-canvas></div>
    <div class="map-info panel" data-info hidden></div>
  </div>
  <?php if (empty($embed)): ?><p class="hint" style="margin-top:10px">Tip: klikněte na pojem – zvýrazní se jeho souvislosti. Mapu posouvejte tažením, přibližujte kolečkem myši nebo prsty.</p><?php endif; ?>
</main>
<script>window.MAP = <?= json_encode(json_decode($m['data'] ?: '{}', true) ?: ['nodes' => [], 'edges' => []], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>; window.MAP_MEDIA = <?= json_encode(media_url('')) ?>;
(function(){var q=new URLSearchParams(location.search).get('theme');if(q==='dark'||q==='light')document.documentElement.dataset.theme=q;})();</script>
<script src="<?= asset('js/map-icons.js') ?>" defer></script>
<script src="<?= asset('js/map.js') ?>" defer></script>
