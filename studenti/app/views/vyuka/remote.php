<header class="vy-bar"><span class="vy-bar-t"><b>🎛️ <?= e($l['title']) ?></b></span><span class="vy-bar-r"><a class="vy-nick-btn" href="<?= url('admin/vyuka/' . $l['id']) ?>">Editor</a><button class="vy-theme theme-toggle" type="button" data-theme-toggle aria-label="Přepnout světlý a tmavý režim" title="Světlý / tmavý režim"><span class="ic-moon"><?= icon('moon', 18) ?></span><span class="ic-sun"><?= icon('sun', 18) ?></span></button></span></header>
<main class="vr" id="obsah" data-vr>
  <?php if (!$run): ?>
    <div class="vy-wait"><div class="vy-big">📽️</div><h2>Hodina neběží</h2><p>Hodinu můžete spustit tady – na počítači u projektoru pak otevřete <b>Promítat</b>.</p><button class="btn btn-sun" type="button" onclick="this.disabled=true;pstApi('admin/api/vy/<?= (int) $l['id'] ?>/start',{}).then(function(j){if(j.error){toast(j.error,true);}location.reload();})">▶ Spustit hodinu</button></div>
  <?php else: ?>
    <div class="vr-now" data-vr-now></div>
    <div class="vr-ctl" data-vr-ctl hidden>
      <button class="btn btn-ghost" type="button" data-vr-close>🔒 Uzavřít</button>
      <button class="btn btn-ghost" type="button" data-vr-results>📊 Výsledky na plátně</button>
      <button class="btn btn-ghost" type="button" data-vr-reveal>✓ Vyhodnotit</button>
      <button class="btn btn-ghost" type="button" data-vr-clear>↺ Smazat odpovědi</button>
    </div>
    <div class="vr-viz" data-vr-viz></div>
    <button class="btn btn-ghost vr-pause" type="button" data-vr-pause>⏸ Pozastavit hodinu</button>
    <div class="vr-nav">
      <button class="btn btn-ghost vr-big" type="button" data-vr-prev>‹ Zpět</button>
      <button class="btn btn-sun vr-big" type="button" data-vr-next>Další ›</button>
    </div>
    <details class="vr-list vr-qa" data-vr-qa <?= (int) ($l['qa'] ?? 1) ? '' : 'hidden' ?>><summary>💬 Otázky studentů <b data-vr-qn></b></summary><div data-vr-qitems></div></details>
    <details class="vr-list"><summary>Všechny kroky lekce</summary><div data-vr-list></div></details>
    <p class="hint vr-code">Kód hodiny: <b><?= e($run['code']) ?></b></p>
  <?php endif; ?>
</main>
<script>window.VR = <?= json_encode(['id' => (int) $l['id'], 'frames' => $frames, 'steps' => $steps], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= asset('js/vyuka-viz.js') ?>" defer></script>
<script src="<?= asset('js/vyuka-remote.js') ?>" defer></script>
