<?php
$back = $s ? url('p/' . $s['slug']) : null;
$payload = ['slides' => $slides, 'w' => (int) $p['slide_w'], 'h' => (int) $p['slide_h'], 'media' => media_url('pres/' . $p['id'] . '/'), 'presId' => (int) $p['id'], 'trans' => (string) ($p['transition'] ?? ''), 'title' => $p['title'],
    'subject' => $s ? ['id' => (int) $s['id'], 'slug' => $s['slug'], 'name' => $s['name']] : null, 'mode' => $mode,
    'keywords' => array_map(fn($k) => [$k['term'], $k['definition']], $keywords ?? []), 'chatUrl' => $s && $s['chat_enabled'] ? url('p/' . $s['slug'] . '?tab=chat') : null];
?>
<div class="top">
  <?php partial('_topbar', $s ? ['online' => $online ?? 0, 'onlineLabel' => 'připojeno', 'subjectId' => $s['id']] : []); ?>
</div>
<main id="obsah" class="viewer" data-viewer>
  <nav class="v-thumbs" aria-label="Slajdy" data-thumbs></nav>
  <section class="v-stage">
    <div class="v-head" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
      <?php if ($back): ?><a class="btn btn-ghost btn-sm" href="<?= e($back) ?>"><?= icon('arrow-left', 16) ?><?= e($s['name']) ?></a><?php endif; ?>
      <h1 style="font-size:20px;font-weight:800;flex:1;min-width:200px"><?= e($p['title']) ?></h1>
    </div>
    <div class="v-slide-wrap">
      <div class="sr-slide" data-stage aria-live="polite"></div>
      <button class="nav-zone prev" type="button" data-prev aria-label="Předchozí slajd"></button>
      <button class="nav-zone next" type="button" data-next aria-label="Další slajd"></button>
    </div>
    <div class="v-progress"><span data-progress></span></div>
    <div class="v-bar">
      <button class="btn btn-ghost btn-icon" type="button" data-prev aria-label="Předchozí slajd"><?= icon('chev-left', 22) ?></button>
      <span class="count" data-count>1 / <?= count($slides) ?></span>
      <button class="btn btn-ghost btn-icon" type="button" data-next aria-label="Další slajd"><?= icon('chev-right', 22) ?></button>
      <span class="grow"></span>
      <button class="btn btn-ghost btn-sm" type="button" data-thumbpos title="Kde zobrazit náhledy slajdů" aria-label="Umístění náhledů slajdů"><svg class="ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="11" rx="2"/><path d="M4 19h4M10 19h4M16 19h4"/></svg><span data-thumbpos-l>Náhledy dole</span></button>
      <button class="btn btn-sun btn-sm" type="button" data-autoplay hidden><?= icon('headphones', 16) ?><span>Přehrát s výkladem</span></button>
      <?php if (is_admin() && !in_array($mode ?? '', ['share', 'embed'], true)): ?><a class="btn btn-sm btn-live v-golive" data-golive href="<?= url('admin/prezentace/' . $p['id'] . '/zive' . ($s ? '?predmet=' . (int) $s['id'] : '')) ?>" target="_blank" title="Přepnout do živé prezentace od tohoto slajdu – studenti ji budou sledovat na mobilu (vidíte jen vy jako správce)"><span class="live-dot" aria-hidden="true"></span>Živě</a><?php endif; ?>
      <button class="btn btn-ghost btn-sm btn-icon" type="button" data-fullscreen aria-label="Celá obrazovka"><?= icon('expand', 18) ?></button>
    </div>
  </section>
  <aside class="v-side">
    <div class="panel" data-audio-panel hidden>
      <h3><?= icon('headphones', 18) ?>Namluvený výklad</h3>
      <div class="audio">
        <button class="btn btn-sun btn-icon btn-sm" type="button" data-play aria-label="Přehrát výklad"><?= icon('play', 18) ?></button>
        <input class="seek" type="range" min="0" max="1000" value="0" data-seek aria-label="Pozice v záznamu">
        <span class="t" data-time>0:00 / 0:00</span>
        <select class="speed" data-speed aria-label="Rychlost přehrávání"><option value="0.75">0,75×</option><option value="1" selected>1×</option><option value="1.25">1,25×</option><option value="1.5">1,5×</option><option value="2">2×</option></select>
      </div>
      <audio data-audio preload="none"></audio>
    </div>
    <div class="panel" data-comment-panel hidden><div class="cm-head"><h3><?= icon('chat', 18) ?>Komentář ke slajdu</h3><label class="hl-toggle" data-hl-wrap hidden title="Při přehrávání výkladu zvýrazňovat právě čtený text"><input type="checkbox" data-hl checked> zvýrazňovat čtený text</label></div><div class="comment-text" data-comment></div></div>
    <div class="panel" data-nocomment hidden><p class="hint">K tomuto slajdu není komentář. Listujte šipkami nebo přejetím prstem.</p></div>
    <?php if ($payload['chatUrl']): ?>
      <a class="panel" href="<?= e($payload['chatUrl']) ?>" data-ask style="text-decoration:none;color:var(--text);display:flex;align-items:center;gap:12px"><span class="row-ic pill-blue" style="width:40px;height:40px"><?= icon('chat', 18) ?></span><span><b style="display:block">Zeptat se k tomuto slajdu</b><span class="hint">Otevře chat předmětu s odkazem na slajd</span></span></a>
    <?php endif; ?>
    <?php if ($mode === 'share'): ?><div class="panel"><p class="hint">Sdílená prezentace · <?= e(teacher()['title']) ?></p></div><?php endif; ?>
  </aside>
</main>
<script>window.VIEWER = <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= asset('js/slide-render.js') ?>" defer></script>
<script src="<?= asset('js/viewer.js') ?>" defer></script>
