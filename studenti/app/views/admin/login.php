<?php $t = teacher(); ?>
<div class="top" style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px">
  <form class="gate" method="post" action="<?= url('admin/login') ?>" style="margin:0;color:var(--text)">
    <?= csrf_field() ?>
    <div style="display:flex;align-items:center;gap:12px"><img src="<?= e(media_url($t['avatar'])) ?>" alt="" style="width:52px;height:52px;border-radius:50%;object-fit:cover;border:2px solid var(--sun)"><div><h1 style="font-size:22px"><?= e($t['name']) ?></h1><p class="hint">Administrace · <?= Vyuka::standalone() ? 'Výuka v učebně' : 'Pro studenty' ?></p></div></div>
    <?php foreach (flash() as [$type, $msg]): ?><div class="alert alert-<?= $type === 'err' ? 'err' : 'ok' ?>" role="alert"><?= e($msg) ?></div><?php endforeach; ?>
    <div class="field"><label for="em">E-mail</label><input id="em" name="email" type="email" autocomplete="username" required autofocus></div>
    <div class="field"><label for="pw">Heslo</label><input id="pw" name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn btn-sun" type="submit">Přihlásit se</button>
    <a href="<?= url('') ?>" class="hint" style="text-align:center">← Zpět na web</a>
  </form>
</div>
