<div class="adm-head vy-ed-head">
  <div><a class="back" href="<?= url('admin/vyuka') ?>"><?= icon('chev-left', 16) ?> Výuka v učebně</a><h1 data-vy-h><?= e($l['title']) ?></h1></div>
  <div class="vy-ed-act">
    <span class="hint" data-saved>Uloženo</span>
    <label class="switch" title="Studenti mohou během celé hodiny posílat otázky (tlačítko 💬 Zeptat se na mobilu)"><input type="checkbox" data-vy-qa="<?= (int) $l['id'] ?>" <?= (int) ($l['qa'] ?? 1) ? 'checked' : '' ?>><span class="switch-ui" aria-hidden="true"></span><span class="switch-lbl">💬 dotazy studentů</span></label>
    <label class="switch" title="Zobrazit lekci na úvodní stránce výuky"><input type="checkbox" data-vy-toggle="<?= (int) $l['id'] ?>" <?= (int) $l['hidden'] ? '' : 'checked' ?>><span class="switch-ui" aria-hidden="true"></span><span class="switch-lbl"><?= (int) $l['hidden'] ? 'skrytá' : 'viditelná' ?></span></label>
    <button class="btn btn-ghost" type="button" data-vy-dup="<?= (int) $l['id'] ?>" data-title="<?= e($l['title']) ?>" title="Vytvořit kopii celé lekce"><?= icon('copy', 18) ?>Duplikovat</button>
    <a class="btn btn-ghost" href="<?= url('admin/vyuka/' . $l['id'] . '/ovladac') ?>" target="_blank" title="Ovládání hodiny z mobilu nebo tabletu – plátno se řídí podle něj">🎛️ Ovladač</a>
    <a class="btn btn-sun" href="<?= url('admin/vyuka/' . $l['id'] . '/promitat') ?>" target="_blank" data-vy-present><?= icon('play', 18) ?><?= $run ? 'Pokračovat v promítání' : 'Promítat' ?></a>
  </div>
</div>
<?php partial('admin/_vy_tabs', ['l' => $l, 'vt' => 'edit']); ?>
<div class="vy-ed" data-vy-editor>
  <div class="vy-ed-meta">
    <section class="vy-mcard vy-mcard-basic">
      <h2 class="vy-mcard-h"><span class="vy-mcard-ic" aria-hidden="true">✏️</span>Základní údaje</h2>
      <div class="vy-ed-row">
        <div class="field" style="flex:2;min-width:240px"><label for="vy-title">Název lekce</label><input id="vy-title" data-vy-title maxlength="200" value="<?= e($l['title']) ?>"></div>
        <div class="field" style="flex:1;min-width:200px"><label for="vy-subj">Předmět</label><select id="vy-subj" data-vy-subject><option value="0">— bez předmětu —</option><?php foreach ($subjects as $sj): ?><option value="<?= (int) $sj['id'] ?>" <?= (int) ($l['subject_id'] ?? 0) === (int) $sj['id'] ? 'selected' : '' ?>><?= e($sj['name']) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="field" style="margin-bottom:0"><label for="vy-note">Poznámka pro studenty <span class="hint">– zobrazí se u lekce na úvodní stránce výuky</span></label><textarea id="vy-note" data-vy-note rows="2" maxlength="5000" placeholder="Např. co si mají připravit nebo o čem hodina bude…"><?= e((string) $l['note']) ?></textarea></div>
    </section>
    <section class="vy-mcard vy-mcard-res">
      <h2 class="vy-mcard-h"><span class="vy-mcard-ic" aria-hidden="true">🎒</span>Pro studenty po celou hodinu</h2>
      <p class="hint vy-mcard-sub">Na mobilu to studenti najdou pod tlačítky dole a otevřou kdykoli – nezávisle na tom, co je zrovna na plátně. Materiály jdou otevřít i bez kódu předmětu, ale jen během hodiny.</p>
      <div class="vy-res-cols">
        <div class="vy-res-col vy-res-pres">
          <h3><span class="vy-res-badge" aria-hidden="true">📑</span>Prezentace <span class="vy-res-n" data-lpres-n></span></h3>
          <div class="vy-lpres-list" data-lpres-list></div>
          <select data-lpres-add aria-label="Přidat prezentaci pro studenty"><option value="">+ Přidat prezentaci…</option></select>
        </div>
        <div class="vy-res-col vy-res-mat">
          <h3><span class="vy-res-badge" aria-hidden="true">📚</span>Materiály, videa a odkazy <span class="vy-res-n" data-lres-n></span></h3>
          <div class="vy-lpres-list" data-lres-list></div>
          <select data-lres-add aria-label="Přidat materiál pro studenty"><option value="">+ Přidat materiál, video nebo odkaz…</option></select>
        </div>
      </div>
    </section>
  </div>
  <section class="vy-qrpanel" data-vy-qrpanel data-link="<?= e($l['link']) ?>">
    <div class="vy-qrpanel-qr" data-qr-prev aria-hidden="true"></div>
    <div class="vy-qrpanel-b">
      <h2>📲 QR kód lekce do vaší prezentace</h2>
      <p class="hint">Trvalý odkaz této lekce – platí pořád, i když se kód hodiny pokaždé mění. Studenti, kteří ho otevřou před začátkem, se připojí sami, jakmile začnete promítat.</p>
      <div class="copy-row"><input class="input" readonly value="<?= e($l['link']) ?>" aria-label="Odkaz lekce"><button class="btn btn-sm" type="button" data-qr-copy>Kopírovat</button></div>
      <form class="vy-code-set" data-vy-code="<?= (int) $l['id'] ?>">
        <label for="vy-code-in">Kód lekce <span class="hint">(studenti ho zadávají na www.kopeckykamil.cz/vyuka; je stejný pro všechny hodiny této lekce)</span></label>
        <div class="copy-row"><input class="input vy-code-in" id="vy-code-in" name="code" inputmode="numeric" maxlength="7" pattern="[0-9 ]*" value="<?= e(substr($l['code'], 0, 3) . ' ' . substr($l['code'], 3)) ?>"><button class="btn btn-sm" type="submit">Uložit kód</button></div>
      </form>
      <div class="vy-row"><button class="btn btn-sun btn-sm" type="button" data-qr-slide>⬇ Stáhnout celý slajd (PNG 16:9)</button><button class="btn btn-ghost btn-sm" type="button" data-qr-png>⬇ Jen QR kód (PNG)</button></div>
    </div>
  </section>
  <h2 class="vy-ed-h2">Průběh lekce</h2>
  <p class="hint vy-ed-hint">Lekce se skládá z <b>částí</b>. Každá část může obsahovat víc prvků (např. 3 slajdy + hlasování, nebo text + hlasování) – při promítání jdou za sebou a studenti vidí, ve které části hodina je. Prvek do části přidáte rozbalovacím menu „+ Přidat do části…“.</p>
  <div class="vy-steps" data-vy-steps></div>
  <div class="vy-add" data-vy-add>
    <span class="label">Nová část:</span>
    <button class="btn btn-ghost btn-sm" type="button" data-add="part">➕ Prázdná část</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="slides">🖼️ se slajdy</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="own">✏️ s vlastním slajdem</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="text">📝 s textem</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="poll">📊 s hlasováním</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="cards">🃏 s výběrem z karet</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="quiz">❓ s kvízem</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="sort">🗂️ s tříděním</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="words">☁️ se slovním mrakem</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="reading">📖 s otázkami k textu</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="rate">⭐ s hodnocením hodiny</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="wall">🗒️ s nástěnkou postřehů</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="draw">🖍️ se sdílenou tabulí</button>
    <button class="btn btn-ghost btn-sm" type="button" data-add="join">📲 s úvodním QR</button>
  </div>
</div>
<script>window.VYED = <?= json_encode(['id' => (int) $l['id'], 'steps' => $steps, 'pres' => array_map(fn($p) => ['id' => (int) $p['id'], 'title' => $p['title'], 'subjects' => $p['subjects'], 'n' => (int) $p['n'], 'mine' => !empty($p['mine'])], $pres), 'own' => (int) ($l['own_pres_id'] ?? 0), 'res' => $res, 'resIds' => array_values(array_filter(explode(',', (string) ($l['res_ids'] ?? '')))), 'presIds' => array_values(array_filter(array_map('intval', explode(',', (string) ($l['pres_ids'] ?? '')))))], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= asset('vendor/qrcode/qrcode.min.js') ?>" defer></script>
<script src="<?= asset('js/slide-render.js') ?>" defer></script>
<script src="<?= asset('js/vyuka-editor.js') ?>" defer></script>
