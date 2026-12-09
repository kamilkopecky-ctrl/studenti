<div class="adm-head">
  <div><p class="hint"><a href="<?= url('admin/mapy') ?>">Pojmové mapy</a> › <?php if ($s['id']): ?><a href="<?= url('admin/predmet/' . $s['id'] . '/obsah?tab=maps') ?>"><?= e($s['name']) ?></a><?php else: ?>📚 Databanka<?php endif; ?></p>
  <input class="pe-title" value="<?= e($m['title']) ?>" data-map-title aria-label="Název mapy" style="font-size:24px"></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <span class="hint" data-saved style="align-self:center">Uloženo</span>
    <button class="btn btn-soft btn-sm" type="button" data-ai-map <?= Ai::openaiKey() ? '' : 'disabled title="Chybí klíč OpenAI"' ?>><?= icon('sparkle', 16) ?>Návrh mapy AI</button>
    <?php if ($s['id']): ?><button class="btn btn-soft btn-sm" type="button" data-assets><?= icon('download', 16) ?>Převzít obsah do předmětu</button><?php endif; ?>
    <button class="btn btn-soft btn-sm" type="button" data-map-share><?= icon('share', 16) ?>Sdílet veřejně<?= $share && (int) $share['active'] ? ' <span class="pill pill-mint" data-share-pill>zapnuto</span>' : ' <span class="pill" data-share-pill hidden>zapnuto</span>' ?></button>
    <a class="btn btn-ghost btn-sm" href="<?= url('admin/api/map/' . $m['id'] . '/export') ?>"><?= icon('download', 16) ?>Export (JSON Canvas)</a>
    <a class="btn btn-sm" href="<?= $s['slug'] ? url('p/' . $s['slug'] . '/mapa/' . $m['id']) : url('admin/mapa/' . $m['id'] . '/nahled') ?>" target="_blank"><?= icon('eye', 16) ?>Náhled</a>
  </div>
</div>
<div class="me-grid">
  <div class="map-wrap" data-map data-editor tabindex="0" style="height:calc(100vh - 190px)">
    <div class="map-tools">
      <button class="btn btn-sun btn-sm" type="button" data-add-node title="Nový pojem (nebo dvojklik do prázdna)"><?= icon('plus', 16) ?>Pojem</button>
      <button class="btn btn-ghost btn-sm" type="button" data-add-kind="note" title="Lísteček na poznámku">🗒️ Lísteček</button>
      <button class="btn btn-ghost btn-sm" type="button" data-add-kind="icon" title="Samostatný piktogram">✨ Piktogram</button>
      <button class="btn btn-ghost btn-sm" type="button" data-connect title="Vyberte pojem, klikněte sem a pak na cílový pojem. Nebo táhněte za žlutý bod na okraji pojmu.">Propojit</button>
      <button class="btn btn-ghost btn-sm btn-icon" type="button" data-undo title="Zpět (Ctrl+Z)" aria-label="Zpět" disabled>↶</button>
      <button class="btn btn-ghost btn-sm btn-icon" type="button" data-redo title="Znovu (Ctrl+Y)" aria-label="Znovu" disabled>↷</button>
      <button class="btn btn-ghost btn-sm btn-icon" type="button" data-zoom="1.25" aria-label="Přiblížit"><?= icon('zoom-in', 18) ?></button>
      <button class="btn btn-ghost btn-sm btn-icon" type="button" data-zoom="0.8" aria-label="Oddálit"><?= icon('zoom-out', 18) ?></button>
      <button class="btn btn-ghost btn-sm" type="button" data-fit>Celá mapa</button>
      <button class="btn btn-ghost btn-sm" type="button" data-autosize title="Přizpůsobit velikost všech buněk textu (zruší i ruční velikosti)">Velikost podle textu</button>
    </div>
    <div class="map-canvas" data-canvas></div>
  </div>
  <aside class="panel me-side" data-side>
    <div data-none>
      <p class="hint">Vyberte pojem nebo vazbu v mapě. Tažením pojmy přesouváte, kolečkem myši přibližujete.</p>
      <p class="mp-help"><b>Rychlé ovládání</b><br>
        <kbd>dvojklik</kbd> do prázdna = nový pojem<br>
        táhnutí za <span style="color:#E0A800">●</span> na okraji pojmu = propojit, do prázdna = nový navazující pojem<br>
        <kbd>Tab</kbd> = podřízený pojem · <kbd>Enter</kbd> = sourozenec<br>
        <kbd>F2</kbd> nebo dvojklik na pojem = přejmenovat<br>
        <kbd>Ctrl+D</kbd> = duplikovat · <kbd>Ctrl+Z</kbd> / <kbd>Ctrl+Y</kbd> = zpět / znovu<br>
        klik na čáru = upravit vazbu (popisek, styl, šipky)</p>
    </div>
    <div data-edge-form hidden>
      <h3>Vazba</h3>
      <p class="hint" data-e-ends style="margin-top:-4px"></p>
      <div class="field"><label>Popisek vazby</label><input data-e-label placeholder="např. „způsobuje“, „patří do“"></div>
      <div class="field"><span class="label">Tvar čáry</span><div class="mp-seg" data-e-shape>
        <button type="button" data-v="">〰 oblouk</button><button type="button" data-v="straight">╱ rovná</button><button type="button" data-v="elbow">┐ lomená</button></div></div>
      <div class="field"><span class="label">Styl</span><div class="mp-seg" data-e-dash>
        <button type="button" data-v="">━ plná</button><button type="button" data-v="dash">╍ čárkovaná</button><button type="button" data-v="dot">┈ tečkovaná</button></div></div>
      <div class="field"><span class="label">Tloušťka</span><div class="mp-seg" data-e-width>
        <button type="button" data-v="1">tenká</button><button type="button" data-v="">střední</button><button type="button" data-v="3">silná</button></div></div>
      <div class="field"><span class="label">Šipky</span><div class="mp-seg" data-e-arrows>
        <button type="button" data-v="to">→</button><button type="button" data-v="both">↔</button><button type="button" data-v="none">— bez šipky</button></div></div>
      <div class="field"><span class="label">Barva</span><div class="mp-colors" data-e-colors></div></div>
      <div class="btnrow" style="gap:6px;flex-wrap:wrap">
        <button class="btn btn-ghost btn-sm" type="button" data-e-rev>⇄ Obrátit směr</button>
        <button class="btn btn-ghost btn-sm" type="button" data-e-del style="color:var(--danger)"><?= icon('trash', 16) ?>Smazat vazbu</button>
      </div>
    </div>
    <div data-node-form hidden>
      <h3>Pojem</h3>
      <div class="field"><label>Název</label><input data-n-title></div>
      <div class="field"><label>Vysvětlení (zobrazí se po kliknutí)</label><textarea rows="4" data-n-note></textarea></div>
      <div class="field"><label>Obrázek <span class="hint">(adresa nebo nahrát)</span></label>
        <div class="multi-row"><input data-n-image placeholder="https://… nebo nahrajte soubor"><label class="btn btn-ghost btn-sm" style="cursor:pointer"><?= icon('upload', 16) ?>Nahrát<input type="file" accept="image/*" data-n-image-file hidden></label></div>
        <div data-n-image-prev class="me-prev"></div></div>
      <div class="field"><label>Video <span class="hint">(YouTube, Vimeo nebo odkaz na MP4)</span></label><input data-n-video placeholder="https://www.youtube.com/watch?v=…"></div>
      <div class="field"><span class="label">Piktogram</span>
        <div class="mp-ic-cur"><span class="mp-ic-box" data-n-ic-box></span><button class="btn btn-ghost btn-sm" type="button" data-n-ic-pick>Vybrat…</button><button class="btn btn-ghost btn-sm" type="button" data-n-ic-del>Odebrat</button>
          <select data-n-ic-pos aria-label="Umístění piktogramu" style="width:auto"><option value="">vedle názvu</option><option value="top">nad názvem</option></select></div></div>
      <div class="field"><span class="label">Tvar</span><div class="mp-seg" data-n-shape>
        <button type="button" data-v="">▭ obdélník</button><button type="button" data-v="pill">⬭ ovál</button><button type="button" data-v="circle">◯ kruh</button><button type="button" data-v="note">🗒️ lísteček</button><button type="button" data-v="plain">T jen text</button><button type="button" data-v="icon">✨ piktogram</button></div></div>
      <div class="field"><span class="label">Barva</span><div class="mp-colors" data-n-colors></div>
        <label class="check" style="margin-top:6px"><input type="checkbox" data-n-solid> plná výplň</label></div>
      <p class="hint" style="margin:0">Velikost buňky změníte i tažením za pravý dolní roh. Ručně nastavenou velikost automatika nemění.</p>
      <div class="multi-row"><label class="field" style="flex:1"><span class="label">Šířka</span><input type="number" min="80" max="900" step="10" data-n-w></label><label class="field" style="flex:1"><span class="label">Výška</span><input type="number" min="40" max="700" step="10" data-n-h></label></div>
      <?php if ($keywords): ?><div class="field"><label>Převzít ze slovníčku předmětu</label><select data-n-kw><option value="">— vyberte pojem —</option><?php foreach ($keywords as $k): ?><option value="<?= e($k['term']) ?>" data-def="<?= e((string) $k['definition']) ?>"><?= e($k['term']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
      <h3 style="margin-top:14px">Vazby</h3>
      <div data-n-edges></div>
      <button class="btn btn-ghost btn-sm" type="button" data-del-node style="color:var(--danger);margin-top:10px"><?= icon('trash', 16) ?>Smazat pojem</button>
    </div>
  </aside>
</div>
<dialog class="pst-dlg mp-sharedlg" data-share-dlg>
  <form method="dialog" class="pst-dlg-in">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><h3 style="margin:0">Sdílet mapu veřejně</h3><button class="btn btn-ghost btn-sm btn-icon" value="x" aria-label="Zavřít">×</button></div>
    <p class="hint">Kdo má odkaz nebo naskenuje QR kód, mapu si prohlédne <b>bez přihlášení a bez kódu předmětu</b>, i mimo tento web. Upravovat ji nemůže. Sdílení můžete kdykoli vypnout – odkaz pak přestane fungovat.</p>
    <label class="switch" style="margin:6px 0 12px"><input type="checkbox" data-share-on <?= $share && (int) $share['active'] ? 'checked' : '' ?>><span class="switch-ui" aria-hidden="true"></span><span class="switch-lbl">Veřejný odkaz zapnutý</span></label>
    <div data-share-body hidden>
      <div class="mp-share-grid">
        <div class="mp-qr" data-share-qr aria-label="QR kód odkazu"></div>
        <div style="display:flex;flex-direction:column;gap:10px;min-width:0">
          <div class="field"><label>Odkaz</label><div class="multi-row"><input readonly data-share-url><button class="btn btn-sun btn-sm" type="button" data-copy="url">Kopírovat</button></div></div>
          <div class="btnrow" style="gap:6px;flex-wrap:wrap">
            <a class="btn btn-ghost btn-sm" data-share-open target="_blank" rel="noopener"><?= icon('eye', 16) ?>Otevřít</a>
            <button class="btn btn-ghost btn-sm" type="button" data-qr-png><?= icon('download', 16) ?>QR jako PNG</button>
            <button class="btn btn-ghost btn-sm" type="button" data-qr-svg><?= icon('download', 16) ?>QR jako SVG</button>
            <button class="btn btn-ghost btn-sm" type="button" data-qr-big>Promítnout QR</button>
          </div>
          <div class="field"><label>Vložení na jiný web (iframe)</label><div class="multi-row"><input readonly data-share-embed><button class="btn btn-ghost btn-sm" type="button" data-copy="embed">Kopírovat</button></div></div>
        </div>
      </div>
    </div>
  </form>
</dialog>
<div class="mp-qr-full" data-qr-full hidden><div class="mp-qr-full-in"><div data-qr-full-code></div><p data-qr-full-url></p><p class="hint">Kliknutím nebo klávesou Esc zavřete.</p></div></div>
<dialog class="pst-dlg mp-icdlg" data-icon-dlg>
  <form method="dialog" class="pst-dlg-in">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><h3 style="margin:0">Vyberte piktogram</h3><button class="btn btn-ghost btn-sm btn-icon" value="x" aria-label="Zavřít">×</button></div>
    <input type="search" data-ic-q placeholder="Hledat česky – např. škola, bezpečnost, nápad, mobil…" style="width:100%;margin-top:10px">
    <div class="mp-ic-tabs mp-seg"><button type="button" class="on" data-ic-tab="l">Ikony</button><button type="button" data-ic-tab="e">Emoji</button></div>
    <div class="mp-icgrid" data-ic-grid></div>
    <p class="hint" style="margin:10px 0 0;font-size:12px">Ikony: Lucide (lucide.dev), licence ISC. Ikona přebírá barvu pojmu.</p>
  </form>
</dialog>
<dialog class="pst-dlg" data-assets-dlg>
  <form method="dialog" class="pst-dlg-in">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><h3 style="margin:0">Převzít obsah z mapy do předmětu</h3><button class="btn btn-ghost btn-sm btn-icon" value="x" aria-label="Zavřít">×</button></div>
    <p class="hint">Vyberte, co se má z buněk mapy přidat do sekcí předmětu <b><?= e($s['name']) ?></b>. Videa půjdou do Videí, PDF a dokumenty do Materiálů (soubory se stáhnou na server), ostatní adresy do Odkazů. Mapa samotná zůstane beze změny.</p>
    <div data-assets-list class="assets-list"><p class="hint">Hledám v mapě…</p></div>
    <div class="btnrow" style="justify-content:space-between;margin-top:14px">
      <label class="check"><input type="checkbox" data-assets-all checked> vybrat vše</label>
      <span style="display:flex;gap:8px"><button class="btn btn-ghost" value="x">Zrušit</button><button class="btn btn-sun" type="button" data-assets-go disabled>Importovat vybrané</button></span>
    </div>
  </form>
</dialog>
<script>window.MAPED = { share: <?= json_encode($share && (int) $share['active'] ? ['url' => abs_url('s/' . $share['token']), 'embed' => abs_url('embed/' . $share['token'])] : null, JSON_UNESCAPED_SLASHES) ?>, id: <?= (int) $m['id'] ?>, data: <?= json_encode(json_decode($m['data'], true) ?: ['nodes' => [], 'edges' => []], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>, media: <?= json_encode(media_url('')) ?>, subject: <?= (int) $s['id'] ?>, openAssets: <?= isset($_GET['prevzit']) ? 'true' : 'false' ?> };</script>
<script src="<?= asset('vendor/qrcode/qrcode.min.js') ?>" defer></script>
<script src="<?= asset('js/map-icons.js') ?>" defer></script>
<script src="<?= asset('js/map.js') ?>" defer></script>
<script src="<?= asset('js/map-editor.js') ?>" defer></script>
