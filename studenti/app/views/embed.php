<?php $payload = ['slides' => $slides, 'w' => (int) $p['slide_w'], 'h' => (int) $p['slide_h'], 'media' => media_url('pres/' . $p['id'] . '/'), 'presId' => (int) $p['id'], 'trans' => (string) ($p['transition'] ?? ''), 'title' => $p['title'], 'mode' => 'embed', 'keywords' => []]; ?>
<div class="embed" data-viewer data-embed>
  <div class="stage"><div class="sr-slide" data-stage></div></div>
  <div class="bar">
    <button type="button" data-prev aria-label="Předchozí slajd"><?= icon('chev-left', 18) ?></button>
    <span data-count>1 / <?= count($slides) ?></span>
    <button type="button" data-next aria-label="Další slajd"><?= icon('chev-right', 18) ?></button>
    <button type="button" data-autoplay hidden aria-label="Přehrát s výkladem"><?= icon('headphones', 16) ?></button>
    <button type="button" data-fullscreen aria-label="Celá obrazovka"><?= icon('expand', 16) ?></button>
    <a href="<?= url('s/' . $token) ?>" target="_blank" rel="noopener"><?= e(mb_strimwidth($p['title'], 0, 40, '…')) ?> ↗</a>
  </div>
  <audio data-audio preload="none"></audio>
</div>
<script>window.VIEWER = <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
(function(){var q=new URLSearchParams(location.search).get('theme');if(q==='dark'||q==='light')document.documentElement.dataset.theme=q;})();</script>
<script src="<?= asset('js/slide-render.js') ?>" defer></script>
<script src="<?= asset('js/viewer.js') ?>" defer></script>
