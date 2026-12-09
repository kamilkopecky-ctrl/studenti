<div class="top"><?php partial('_topbar'); ?>
  <div class="wrap hero" style="padding-bottom:110px"><h1><?= e($title) ?></h1><p class="lead"><?= e($message ?? '') ?></p></div>
</div>
<main id="obsah" class="wrap"><div class="gate"><a class="btn btn-sun" href="<?= url('') ?>"><?= icon('arrow-left', 18) ?> Na seznam předmětů</a></div></main>
