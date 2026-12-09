<?php
/** Nástěnka předmětu – pastelové lístečky. $notes, $admin (bool) */
$admin = $admin ?? false;
$host = fn($u) => preg_replace('~^www\.~', '', (string) parse_url((string) $u, PHP_URL_HOST));
?>
<div class="board<?= $admin ? ' board-admin' : '' ?>"<?= $admin ? ' data-board' : '' ?>>
  <?php foreach ($notes as $n): ?>
    <article class="note note-<?= e($n['color']) ?><?= (int) $n['pinned'] ? ' is-pinned' : '' ?>" data-id="<?= (int) $n['id'] ?>"<?= $admin ? ' data-note="' . e(json_encode(['id' => (int) $n['id'], 'title' => $n['title'], 'body' => (string) $n['body'], 'url' => (string) $n['url'], 'color' => $n['color'], 'pinned' => (bool) $n['pinned']], JSON_UNESCAPED_UNICODE)) . '"' : '' ?>>
      <span class="note-pin" aria-hidden="true"></span>
      <?php if ((int) $n['pinned']): ?><span class="note-flag">📌 Důležité</span><?php endif; ?>
      <?php if ($n['title'] !== ''): ?><h3 class="note-t"><?= e($n['title']) ?></h3><?php endif; ?>
      <?php if (trim((string) $n['body']) !== ''): ?><div class="note-b"><?= simple_md((string) $n['body']) ?></div><?php endif; ?>
      <?php if ($n['url']): ?><a class="note-link" href="<?= e($n['url']) ?>" target="_blank" rel="noopener">Otevřít <span><?= e($host($n['url'])) ?></span> ↗</a><?php endif; ?>
      <time class="note-d" datetime="<?= e($n['created_at']) ?>"><?= e(date('j. n. Y', strtotime($n['created_at']))) ?></time>
      <?php if ($admin): ?>
        <div class="note-act">
          <button type="button" class="btn btn-ghost btn-sm btn-icon" data-ord="up" title="Posunout dřív" aria-label="Posunout dřív">◀</button>
          <button type="button" class="btn btn-ghost btn-sm btn-icon" data-ord="down" title="Posunout později" aria-label="Posunout později">▶</button>
          <button type="button" class="btn btn-ghost btn-sm" data-edit>Upravit</button>
          <button type="button" class="btn btn-ghost btn-sm btn-icon" data-del title="Smazat" aria-label="Smazat" style="color:var(--danger)">✕</button>
        </div>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
