<?php $t = teacher(); ?><!doctype html>
<html lang="cs" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="strict-origin-when-cross-origin">
<title><?= e(($title ?? '') && ($title ?? '') !== 'Výuka' ? $title . ' · ' : '') ?><?= ($site ?? '') === 'vyuka' ? 'Výuka' : 'Pro studenty' ?> · <?= e($t['name']) ?></title>
<meta name="description" content="<?= e($metaDesc ?? 'Studijní materiály k předmětům Kamila Kopeckého: prezentace s výkladem, materiály, videa, pojmové mapy a cvičné testy.') ?>">
<meta name="theme-color" content="#0F2747">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<meta property="og:title" content="<?= e($title ?? 'Pro studenty') ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex"><?php endif; ?>
<link rel="icon" href="<?= e(media_url($t['avatar'])) ?>">
<script>(function(){try{var t=localStorage.getItem('pst-theme');if(t==='dark'||(t!=='light'&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.dataset.theme='dark';}catch(e){}})();</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<?php if (($site ?? '') === 'vyuka'): ?><link rel="stylesheet" href="<?= asset('css/vyuka.css') ?>"><?php endif; ?>
<?php if (!empty($adminCss)): ?><link rel="stylesheet" href="<?= asset('css/admin.css') ?>"><?php endif; ?>
<script>window.PST = <?= json_encode(['base' => base_path(), 'csrf' => csrf_token(), 'media' => url('media/'), 'presenceMin' => Stats::onlineMinutes()] + (is_admin() ? ['chunk' => Staging::chunkSize(), 'directMax' => min(Staging::requestLimit() - 1048576, 2000 * 1048576)] : []), JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= asset('js/app.js') ?>" defer></script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip" href="#obsah">Přeskočit na obsah</a>
<?= $content ?>
<?php if (empty($noFooter)): ?>
<footer class="foot">
  <div class="wrap">
    <span style="display:flex;align-items:center;gap:12px">
      <img src="<?= e(media_url($t['avatar'])) ?>" alt="">
      <span><b><?= e($t['title']) ?></b>Pro studenty · <?= e(parse_url(abs_url(), PHP_URL_HOST) . base_path()) ?></span>
    </span>
    <span>Bez sledovacích cookies · anonymní statistiky<?php if (is_admin()): ?> · <a href="<?= url('admin') ?>">Administrace</a><?php endif; ?></span>
  </div>
</footer>
<?php endif; ?>
<?php if (!empty($bmc) && empty($adminCss)): ?>
<script data-name="BMC-Widget" data-cfasync="false" src="https://cdnjs.buymeacoffee.com/1.0.0/widget.prod.min.js" data-id="kopeckyk" data-description="Support me on Buy me a coffee!" data-color="#FF813F" data-position="Right" data-x_margin="18" data-y_margin="18"></script>
<?php endif; ?>
</body>
</html>
