<?php /* oznámení vyučujícího (např. zrušená výuka) – na stránce předmětu i před zadáním kódu */ ?>
<?php if (!empty($s['notice_until']) && strtotime($s['notice_until']) > time() && ($nt = json_decode((string) $s['notice'], true))): ?>
  <div class="subj-notice<?= !empty($nt['urgent']) ? ' urgent' : '' ?>" role="status">
    <span class="subj-notice-ic" aria-hidden="true"><?= !empty($nt['urgent']) ? '⚠️' : '📣' ?></span>
    <div><?php if ($nt['title'] !== ''): ?><b><?= e($nt['title']) ?></b><?php endif; ?><?php if ($nt['text'] !== ''): ?><p><?= nl2br(e($nt['text'])) ?></p><?php endif; ?></div>
  </div>
<?php endif; ?>
