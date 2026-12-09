<?php $t = teacher(); ?>
<header class="vy-bar">
  <span class="vy-bar-t"><img src="<?= e(media_url($t['avatar'])) ?>" alt=""><b><?= e($lesson['title'] ?? 'Výuka') ?></b></span>
  <span class="vy-bar-r"><button class="vy-nick-btn" type="button" data-vy-nick hidden title="Změnit přezdívku"></button><button class="vy-theme theme-toggle" type="button" data-theme-toggle aria-label="Přepnout světlý a tmavý režim" title="Světlý / tmavý režim"><span class="ic-moon"><?= icon('moon', 18) ?></span><span class="ic-sun"><?= icon('sun', 18) ?></span></button></span>
</header>
<div class="vy-fabs"><button class="vy-pres-fab" type="button" data-vy-pres hidden aria-label="Otevřít prezentaci k hodině"><span aria-hidden="true">📑</span> Prezentace</button><button class="vy-pres-fab vy-res-fab" type="button" data-vy-res hidden aria-label="Materiály k hodině"><span aria-hidden="true">📚</span> Materiály</button></div>
<div class="vy-rs" data-vy-rs hidden role="dialog" aria-modal="true" aria-label="Materiály k hodině">
  <div class="vy-rs-box">
    <div class="vy-pv-head"><b>📚 Materiály k hodině</b><button class="vy-x" type="button" data-vy-rs-close aria-label="Zavřít materiály">✕</button></div>
    <ul class="vy-rs-list" data-vy-rs-list></ul>
    <p class="hint vy-pv-hint">Materiály jsou k dispozici po dobu hodiny. Hodina mezitím běží dál.</p>
  </div>
</div>
<div class="vy-pv" data-vy-pv hidden role="dialog" aria-modal="true" aria-label="Prezentace k hodině">
  <div class="vy-pv-head"><select data-vy-pv-sel aria-label="Vybrat prezentaci" hidden></select><b data-vy-pv-title></b><button class="vy-x" type="button" data-vy-pv-close aria-label="Zavřít prezentaci">✕</button></div>
  <div class="vy-pv-stage" data-vy-pv-stage><div class="vy-slide" data-vy-pv-slide></div></div>
  <div class="vy-pv-nav"><button class="btn btn-ghost vy-sb-btn" type="button" data-vy-pv-prev aria-label="Předchozí slajd">‹</button><span class="vy-sb-cnt" data-vy-pv-cnt></span><button class="btn btn-ghost vy-sb-btn" type="button" data-vy-pv-next aria-label="Další slajd">›</button></div>
  <p class="hint vy-pv-hint">Listujte šipkami nebo potažením prstem. Hodina mezitím běží dál – po zavření uvidíte, co je na plátně.</p>
</div>
<button class="vy-ask-fab" type="button" data-vy-ask hidden aria-label="Položit otázku vyučujícímu"><span aria-hidden="true">💬</span> Zeptat se<b data-vy-ask-n hidden></b></button>
<div class="vy-sheet" data-vy-sheet hidden role="dialog" aria-modal="true" aria-labelledby="vy-sheet-h">
  <div class="vy-sheet-box">
    <div class="vy-sheet-head"><h2 id="vy-sheet-h">Otázky k hodině</h2><button class="vy-x" type="button" data-vy-sheet-close aria-label="Zavřít">✕</button></div>
    <form class="vy-ask-form" data-vy-ask-form>
      <label class="sr-only" for="vy-ask-t">Vaše otázka</label>
      <textarea class="input" id="vy-ask-t" rows="3" maxlength="500" placeholder="Na co se chcete zeptat? Otázku uvidí vyučující i spolužáci." required></textarea>
      <div class="vy-ask-row"><label class="vy-chk"><input type="checkbox" data-vy-ask-named> podepsat přezdívkou</label><button class="btn btn-sun" type="submit">Odeslat otázku</button></div>
    </form>
    <p class="hint">Otázky spolužáků můžete podpořit 👍 – vyučující uvidí, co zajímá nejvíc lidí.</p>
    <div class="vy-qlist" data-vy-qlist></div>
  </div>
</div>
<main class="vy-stu" id="obsah" data-vy-student data-code="<?= e($code) ?>" aria-live="polite">
  <div class="vy-wait"><div class="vy-spin" aria-hidden="true"></div><p>Připojuji se…</p></div>
</main>
<script src="<?= asset('js/slide-render.js') ?>" defer></script>
<script src="<?= asset('js/collab.js') ?>" defer></script>
<script src="<?= asset('js/vyuka-viz.js') ?>" defer></script>
<script src="<?= asset('js/vyuka-student.js') ?>" defer></script>
