<section class="chat" data-chat="<?= (int) $s['id'] ?>" data-locked="<?= (int) $s['chat_locked'] ?>" aria-label="Chat k předmětu">
  <header class="chat-head">
    <span class="row-ic pill-blue" style="width:40px;height:40px"><?= icon('chat', 20) ?></span>
    <div class="grow"><b style="display:block">Chat · <?= e($s['name']) ?></b><button type="button" class="hint" data-online-toggle style="border:0;background:none;padding:0;cursor:pointer"><span class="dot" style="width:7px;height:7px;box-shadow:none"></span> <span data-chat-online>0</span> připojeno – zobrazit</button></div>
  </header>
  <div class="online-list" data-online-list hidden></div>
  <div class="chat-pinned" data-pinned hidden><?= icon('pin', 16) ?><span></span></div>
  <div class="chat-msgs" data-msgs aria-live="polite"><p class="hint" style="text-align:center">Načítám zprávy…</p></div>
  <div class="chat-compose">
    <div class="emoji-pop" data-emoji hidden></div>
    <div data-replying hidden class="quote" style="display:flex;justify-content:space-between;gap:8px"><span></span><button type="button" class="btn btn-soft btn-sm" data-cancel-reply>Zrušit</button></div>
    <button type="button" class="me-chip" data-me><span class="av"></span><span>Píšete jako <strong data-me-name>…</strong> · <span style="color:var(--link);font-weight:700">změnit</span></span></button>
    <form class="row2" data-send>
      <button type="button" class="btn btn-ghost btn-icon" data-emoji-toggle aria-label="Vložit emoji"><?= icon('smile', 21) ?></button>
      <label class="sr-only" for="zprava-<?= (int) $s['id'] ?>">Zpráva</label>
      <textarea id="zprava-<?= (int) $s['id'] ?>" rows="1" maxlength="1000" placeholder="Napište zprávu nebo vložte odkaz…" required></textarea>
      <button class="btn btn-sun btn-icon" type="submit" aria-label="Odeslat"><?= icon('send', 20) ?></button>
    </form>
    <p class="hint" data-chat-note style="font-size:12px">Buďte k sobě slušní a nepište sem osobní údaje. Učitel chat moderuje.</p>
  </div>
</section>
<script>window.CHAT_SLUG = <?= json_encode($s['slug']) ?>;</script>
