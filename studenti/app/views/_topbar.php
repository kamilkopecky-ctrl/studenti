<?php $t = teacher(); ?>
<div class="wrap top-bar">
  <a class="brand" href="<?= url('') ?>">
    <img src="<?= e(media_url($t['avatar'])) ?>" alt="">
    <span class="brand-name"><b><?= e($t['name']) ?></b><span>Pro studenty</span></span>
  </a>
  <div class="top-actions">
    <?php if (isset($online)): ?>
      <span class="glass" data-online-label><span class="dot"></span><span data-online-count><?= (int) $online ?></span>&nbsp;<?= e($onlineLabel ?? 'online') ?></span>
    <?php endif; ?>
    <?php if (!empty($subjectId)): ?>
      <button class="glass-btn me-top" type="button" data-me-top hidden title="Vaše přezdívka – klikněte pro změnu"><span class="av" data-me-top-av></span><span class="me-top-name" data-me-top-name>…</span></button>
      <button class="glass-btn wide" type="button" data-presence-toggle data-subject="<?= (int) $subjectId ?>"><?= icon('logout', 18) ?><span>Odpojit se</span></button>
    <?php endif; ?>
    <button class="glass-btn theme-toggle" type="button" data-theme-toggle aria-label="Přepnout světlý a tmavý režim">
      <span class="ic-moon"><?= icon('moon') ?></span><span class="ic-sun"><?= icon('sun') ?></span>
    </button>
  </div>
</div>
<?php if (!empty($subjectId)) partial('_nick'); ?>
