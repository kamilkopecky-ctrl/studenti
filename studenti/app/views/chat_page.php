<div class="top">
  <?php partial('_topbar', ['online' => $online, 'onlineLabel' => 'připojeno', 'subjectId' => $s['id']]); ?>
  <section class="wrap hero subj-hero" style="padding-bottom:70px">
    <nav class="crumbs"><a href="<?= url('') ?>">Předměty</a> › <a href="<?= url('p/' . $s['slug']) ?>"><?= e($s['name']) ?></a> › Chat</nav>
  </section>
</div>
<main id="obsah" class="wrap" style="margin-top:-50px;position:relative;z-index:3;padding-bottom:60px"><?php partial('_chat', ['s' => $s]); ?></main>
<script src="<?= asset('js/avatars.js') ?>" defer></script>
<script src="<?= asset('js/chat.js') ?>" defer></script>
