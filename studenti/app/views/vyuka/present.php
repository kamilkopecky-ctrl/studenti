<div class="vp" data-vp>
  <div class="vp-stage" data-vp-stage></div>
  <button class="vp-side vp-side-l" type="button" data-vp-prev2 aria-label="Zpět na předchozí krok" title="Zpět (←)">‹</button>
  <button class="vp-side vp-side-r" type="button" data-vp-next2 aria-label="Další krok" title="Další (→)">›</button>
  <aside class="vp-qr" data-vp-qr hidden>
    <p class="vp-qr-n" data-vp-qrn hidden></p>
    <div class="vp-qr-box" data-vp-qrcode aria-hidden="true"></div>
    <div class="vp-qr-info">
    <p class="vp-qr-url"><?= e(preg_replace('~^https?://~', '', $joinBase)) ?></p>
    <p class="vp-qr-code">kód <b><?= e(substr($run['code'], 0, 3) . ' ' . substr($run['code'], 3)) ?></b></p>
    </div>
  </aside>
  <div class="vp-bar" data-vp-bar>
    <button class="vp-b" type="button" data-vp-prev title="Předchozí krok (←)">‹ Zpět</button>
    <span class="vp-pos" data-vp-pos></span>
    <button class="vp-b" type="button" data-vp-next title="Další krok (→, mezerník)">Další ›</button>
    <span class="vp-sep"></span>
    <span class="vp-n" data-vp-n title="Počet odpovědí"></span>
    <button class="vp-b vp-t" type="button" data-vp-close hidden>🔒 Uzavřít odpovídání</button>
    <button class="vp-b vp-t" type="button" data-vp-results hidden>📊 Výsledky</button>
    <button class="vp-b vp-t" type="button" data-vp-reveal hidden>✓ Vyhodnotit</button>
    <button class="vp-b vp-t" type="button" data-vp-clear hidden title="Smazat odpovědi na tento krok a začít znovu">↺</button>
    <span class="vp-sep"></span>
    <button class="vp-b vp-lpbtn" type="button" data-vp-lp title="Živá prezentace – studenti sledují slajdy na mobilu s vámi (L)">🔴 Živá prezentace</button>
    <button class="vp-b" type="button" data-vp-qrbtn title="QR kód (Q)">▦ QR</button>
    <button class="vp-b vp-qbtn" type="button" data-vp-qa title="Otázky studentů (O)" <?= (int) ($l['qa'] ?? 1) ? '' : 'hidden' ?>>💬 Otázky<b data-vp-qn hidden></b></button>
    <button class="vp-b" type="button" data-vp-remote title="Ovládat hodinu z mobilu">🎛️</button>
    <button class="vp-b" type="button" data-vp-list title="Přehled kroků">☰</button>
    <button class="vp-b" type="button" data-vp-full title="Celá obrazovka (F)">⛶</button>
    <button class="vp-b theme-toggle" type="button" data-theme-toggle title="Světlý / tmavý režim plátna"><span class="ic-moon">🌙</span><span class="ic-sun">☀️</span></button>
    <button class="vp-b vp-pause" type="button" data-vp-pause title="Pozastavit hodinu (studenti uvidí „pozastaveno“, kód zůstane platný)">⏸ Pozastavit</button>
    <button class="vp-b vp-end" type="button" data-vp-stop title="Ukončit hodinu – studenti se odpojí">⏹ Ukončit hodinu</button>
  </div>
  <div class="vp-list" data-vp-menu hidden></div>
  <div class="vp-lp" data-vp-lpv hidden>
    <div class="vp-lp-badge"><span class="vp-lp-dot">ŽIVĚ</span><b data-vp-lp-title></b><span data-vp-lp-cnt></span></div>
    <div class="vp-lp-stage" data-vp-lp-stage><div class="vp-slide vp-lp-slide" data-vp-lp-slide></div></div>
    <aside class="vp-lp-qr" data-vp-lp-qr hidden><div class="vp-lp-qrcode" data-vp-lp-qrcode></div><div><b>Sledujte prezentaci na mobilu</b><span>Naskenujte QR kód, nebo jděte na</span><span class="vp-lp-url" data-vp-lp-url></span><span>a zadejte kód</span><strong data-vp-lp-code></strong></div></aside>
  </div>
  <div class="vp-lpick" data-vp-lpick hidden role="dialog" aria-modal="true" aria-label="Vybrat prezentaci pro živé promítání">
    <div class="vp-lpick-box">
      <div class="vp-lpick-h"><b>🔴 Živá prezentace</b><button class="vp-b" type="button" data-vp-lpick-x aria-label="Zavřít">✕</button></div>
      <p class="vp-lpick-p">Vyberte prezentaci. Promítnete ji celou a studenti v hodině ji uvidí na mobilu přesně tak, jak ji právě ukazujete – slajd po slajdu, včetně prvků „po kliknutí“. Ukončením se hodina vrátí tam, kde byla.</p>
      <input type="search" class="vp-lpick-q" data-vp-lpick-q placeholder="Hledat prezentaci…">
      <div class="vp-lpick-list" data-vp-lpick-list></div>
    </div>
  </div>
  <aside class="vp-qpanel" data-vp-qpanel hidden aria-label="Otázky studentů">
    <div class="vp-qpanel-h"><b>💬 Otázky studentů</b><span class="hint" data-vp-qcount></span><button class="vp-b" type="button" data-vp-qclose aria-label="Zavřít">✕</button></div>
    <div class="vp-qitems" data-vp-qitems></div>
  </aside>
  <div class="vp-qshow" data-vp-qshow hidden></div>
  <div class="vp-paused" data-vp-paused hidden><div><span>⏸</span><b>Hodina je pozastavená</b><button class="btn btn-sun" type="button" data-vp-resume>▶ Pokračovat</button></div></div>
</div>
<script>window.VP = <?= json_encode(['quick' => (int) ($l['quick'] ?? 0), 'livePres' => $livePres ?? [], 'livep' => Vyuka::livePres($run), 'id' => (int) $l['id'], 'title' => $l['title'], 'code' => $run['code'], 'join' => $joinUrl, 'frames' => $frames, 'steps' => $steps, 'run' => ['step' => (int) $run['step_id'], 'sub' => (int) $run['sub']], 'admin' => url('admin/vyuka/' . $l['id']), 'lessonUrl' => $lessonUrl, 'base' => preg_replace('~^https?://~', '', $joinBase), 'remote' => abs_url('admin/vyuka/' . $l['id'] . '/ovladac')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= asset('vendor/qrcode/qrcode.min.js') ?>" defer></script>
<script src="<?= asset('js/slide-render.js') ?>" defer></script>
<script src="<?= asset('js/collab.js') ?>" defer></script>
<script src="<?= asset('js/vyuka-viz.js') ?>" defer></script>
<script src="<?= asset('js/vyuka-present.js') ?>" defer></script>
