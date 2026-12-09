<div class="adm-head"><h1>Chaty předmětů</h1></div>
<?php if ($reports): ?>
<section class="panel" style="margin-bottom:16px;border-color:var(--sun)">
  <h3><?= icon('flag', 18) ?>Nahlášené zprávy (<?= count($reports) ?>)</h3>
  <?php foreach ($reports as $r): ?>
    <div class="li"><span class="li-main"><b><?= e((string) $r['nickname']) ?> · <?= e($r['sname']) ?></b><small><?= e(mb_strimwidth($r['body'], 0, 200, '…')) ?></small></span>
      <span class="li-act"><button class="btn btn-ghost btn-sm" data-url="api/chat/zprava/<?= (int) $r['mid'] ?>/smazat" data-then="admin/api/chat/resolve/<?= (int) $r['id'] ?>" data-reload style="color:var(--danger)">Smazat zprávu</button><button class="btn btn-ghost btn-sm" data-api="chat/resolve/<?= (int) $r['id'] ?>" data-reload>Ponechat</button></span></div>
  <?php endforeach; ?>
</section>
<?php endif; ?>
<div class="chat-adm">
  <nav class="list compact">
    <?php foreach ($subjects as $x): ?><a class="li <?= $cur && (int) $cur['id'] === (int) $x['id'] ? 'on' : '' ?>" href="<?= url('admin/chat?s=' . $x['id']) ?>"><span class="li-main"><b><?= e($x['name']) ?></b><small><?= (int) $x['n'] ?> zpráv<?= !$x['chat_enabled'] ? ' · vypnutý' : '' ?><?= $x['chat_locked'] ? ' · uzamčený' : '' ?></small></span><span class="pill" data-unread-admin="<?= (int) $x['id'] ?>" data-last="<?= (int) $x['last'] ?>" hidden></span></a><?php endforeach; ?>
  </nav>
  <div>
    <?php if ($cur): ?>
      <div class="btnrow" style="margin-bottom:10px">
        <button class="btn btn-ghost btn-sm" data-api="chat/lock/<?= (int) $cur['id'] ?>" data-body='{"locked":<?= $cur['chat_locked'] ? 0 : 1 ?>}' data-reload><?= $cur['chat_locked'] ? 'Odemknout chat' : 'Uzamknout (jen čtení)' ?></button>
        <button class="btn btn-ghost btn-sm" data-api="chat/clear/<?= (int) $cur['id'] ?>" data-confirm="Smazat všechny zprávy v tomto chatu? (např. na konci semestru)" data-reload style="color:var(--danger)">Vyčistit chat</button>
      </div>
      <?php partial('_chat', ['s' => $cur]); ?>
    <?php else: ?><div class="empty">Zatím žádné předměty.</div><?php endif; ?>
  </div>
</div>
<script src="<?= asset('js/avatars.js') ?>" defer></script>
<script src="<?= asset('js/chat.js') ?>" defer></script>
