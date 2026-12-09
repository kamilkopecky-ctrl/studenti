<?php $t = teacher(); $a = admin(); $vy = Vyuka::standalone(); $navs = ['dash' => ['admin', 'Přehled', 'chart'], 'subjects' => ['admin/predmety', 'Předměty', 'book'], 'maps' => ['admin/mapy', 'Pojmové mapy', 'map'], 'chat' => ['admin/chat', 'Chaty', 'chat'], 'stats' => ['admin/statistiky', 'Návštěvnost', 'users'], 'settings' => ['admin/nastaveni', 'Nastavení', 'settings'], 'backup' => ['admin/zaloha', 'Záloha a přenos', 'download'], 'trash' => ['admin/kos', 'Koš', 'trash']]; if ($vy) $navs = ['vyuka' => ['admin/vyuka', 'Lekce', 'play']]; ?>
<div class="adm <?= !empty($wide) ? 'adm-wide' : '' ?>">
  <aside class="adm-side">
    <div class="adm-top">
      <a class="brand" href="<?= url('admin') ?>"><img src="<?= e(media_url($t['avatar'])) ?>" alt=""><span class="brand-name"><b><?= e($t['name']) ?></b><span><?= $vy ? 'Výuka · administrace' : 'Administrace' ?></span></span></a>
      <button class="adm-burger" type="button" data-adm-menu aria-expanded="false" aria-controls="adm-menu"><span class="bars" aria-hidden="true"></span><span><?= e($navs[$nav ?? '']['1'] ?? 'Menu') ?></span></button>
    </div>
    <div class="adm-menu" id="adm-menu">
    <nav class="adm-nav" aria-label="Administrace">
      <?php
      // aktuální předmět se rozbalí pod „Předměty“
      $ns = (isset($s) && is_array($s) && !empty($s['id']) && isset($s['slug'])) ? $s : ((isset($subj) && is_array($subj) && !empty($subj['id'])) ? $subj : null);
      $nsTab = $tab ?? (isset($l) && is_array($l) && array_key_exists('published', $l) ? 'lessons' : (isset($m) && is_array($m) && isset($m['data']) ? 'maps' : (isset($qs) ? 'tests' : (isset($slides) ? 'pres' : (($nav ?? '') === 'subjects' && $ns ? 'edit' : '')))));
      foreach ($navs as $k => [$u, $l2, $i]): ?><a href="<?= url($u) ?>" <?= ($nav ?? '') === $k && !($k === 'subjects' && $ns) ? 'aria-current="page"' : '' ?><?= $k === 'subjects' && $ns ? ' class="adm-nav-parent"' : '' ?>><?= icon($i, 18) ?><?= e($l2) ?></a>
        <?php if ($k === 'subjects' && $ns): ?>
          <div class="adm-sub">
            <a class="adm-sub-title" href="<?= url('admin/predmet/' . $ns['id'] . '/obsah') ?>" title="<?= e($ns['name']) ?>"><?= e($ns['name']) ?></a>
            <a href="<?= url('admin/predmet/' . $ns['id']) ?>" <?= $nsTab === 'edit' ? 'aria-current="page"' : '' ?>>Údaje předmětu</a>
            <?php foreach (admin_subject_tabs_for($ns) as $tk => $tl): ?><a href="<?= url('admin/predmet/' . $ns['id'] . '/obsah?tab=' . $tk) ?>" <?= $nsTab === $tk ? 'aria-current="page"' : '' ?>><?= e($tl) ?></a><?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="adm-foot">
      <a href="<?= url('') ?>" target="_blank"><?= icon('eye', 16) ?> <?= $vy ? 'Stránka pro studenty' : 'Zobrazit web' ?></a>
      <?php if (!$vy): ?><a href="<?= e(Vyuka::adminUrl()) ?>" target="_blank"><?= icon('play', 16) ?> Výuka v učebně ↗</a><?php endif; ?>
      <button class="theme-toggle linkish" type="button" data-theme-toggle><span class="ic-moon"><?= icon('moon', 16) ?></span><span class="ic-sun"><?= icon('sun', 16) ?></span> Režim</button>
      <span class="adm-ver" title="Verze systému">Verze <?= e(APP_VERSION) ?></span>
      <form method="post" action="<?= url('admin/logout') ?>"><?= csrf_field() ?><button class="linkish" type="submit"><?= icon('logout', 16) ?> Odhlásit (<?= e($a['name'] ?? '') ?>)</button></form>
    </div>
    </div>
  </aside>
  <main class="adm-main" id="obsah">
    <?php foreach (flash() as [$type, $msg]): ?><div class="alert alert-<?= $type === 'err' ? 'err' : ($type === 'warn' ? 'warn' : 'ok') ?>" role="status" style="margin-bottom:14px"><?= e($msg) ?></div><?php endforeach; ?>
    <?= $inner ?>
  </main>
</div>
<script src="<?= asset('js/admin.js') ?>" defer></script>
