<?php
$payload = ['id' => (int) $p['id'], 'title' => (string) $p['title'], 'cover' => (int) ($p['cover_slide_id'] ?? 0), 'w' => (int) $p['slide_w'], 'h' => (int) $p['slide_h'], 'media' => media_url('pres/' . $p['id'] . '/'),
    'slides' => array_map(fn($r) => slide_row((int) $r['id']), $slides), 'subjectSlug' => $subj['slug'] ?? null,
    'shares' => array_map(fn($sh) => ['id' => (int) $sh['id'], 'url' => abs_url('s/' . $sh['token']), 'embed' => abs_url('embed/' . $sh['token']), 'audio' => (bool) $sh['allow_audio'], 'domains' => $sh['allowed_domains'], 'expires' => $sh['expires_at'], 'active' => (bool) ($sh['active'] ?? 1)], $shares),
    'ai' => (bool) Ai::openaiKey(), 'tts' => (bool) Ai::elevenKey(), 'voice' => (string) setting('eleven_voice_id', '')];
?>
<div class="pe" data-pe>
  <header class="pe-top">
    <div style="display:flex;align-items:center;gap:10px;min-width:0;flex:1">
      <a class="btn btn-ghost btn-sm btn-icon" href="<?= Vyuka::standalone() || !$subj && ($vyl = Db::val('SELECT id FROM vy_lessons WHERE own_pres_id = ? LIMIT 1', [$p['id']])) ? url('admin/vyuka' . (!empty($vyl) ? '/' . $vyl : '')) : ($subj ? url('admin/predmet/' . $subj['id'] . '/obsah') : url('admin/predmety')) ?>" aria-label="Zpět"><?= icon('arrow-left', 18) ?></a>
      <label class="sr-only" for="pe-title">Název prezentace</label>
      <input id="pe-title" class="pe-title" value="<?= e($p['title']) ?>" data-title>
      <span class="hint" data-saved>Uloženo</span>
    </div>
    <label class="pe-trans" title="Animace při přechodu na další slajd (pro studenty, sdílení i Výuku v učebně)"><span>Přechod</span>
      <select data-trans aria-label="Přechod mezi slajdy">
        <?php foreach (['' => 'žádný', 'fade' => 'prolnutí', 'slide' => 'posun', 'cover' => 'překrytí', 'wipe' => 'stírání', 'zoom' => 'přiblížení', 'flip' => 'otočení', 'auto' => 'podle PowerPointu'] as $tv => $tl): ?><option value="<?= $tv ?>" <?= (string) ($p['transition'] ?? '') === $tv ? 'selected' : '' ?>><?= $tl ?></option><?php endforeach; ?>
      </select>
    </label>
    <div class="pe-tools">
      <button class="btn btn-ghost btn-sm" type="button" data-open="import"><?= icon('upload', 16) ?>Vložit slajdy z PPTX</button>
      <button class="btn btn-ghost btn-sm" type="button" data-open="look" title="Doplní efekty, které Canva při exportu do PPTX vynechá (pozadí textu), podle obrázků stránek"><?= icon('image', 16) ?>Doladit podle Canvy</button>
      <a class="btn btn-sm btn-live" href="<?= url('admin/prezentace/' . $p['id'] . '/zive' . ($subj ? '?predmet=' . (int) $subj['id'] : '')) ?>" target="_blank" title="Jedním klikem: studenti se připojí QR kódem z 1. slajdu a sledují prezentaci živě na mobilu"><span class="live-dot" aria-hidden="true"></span>Prezentovat živě</a>
      <?php $shOn = (bool) array_filter($shares, fn($x) => (int) ($x['active'] ?? 1) && (!$x['expires_at'] || strtotime($x['expires_at']) > time())); ?><button class="btn btn-ghost btn-sm<?= $shOn ? ' is-shared' : '' ?>" type="button" data-open="share" data-share-btn title="<?= $shOn ? 'Prezentace je veřejně sdílená odkazem' : 'Sdílet prezentaci odkazem i mimo kurz' ?>"><?= icon('share', 16) ?><span><?= $shOn ? 'Sdíleno veřejně' : 'Sdílet' ?></span></button>
      <?php if (!empty($p['source_file'])): ?><button class="btn btn-ghost btn-sm" type="button" title="Z původního PPTX doplní, co se při převodu ztratilo: čáry a šipky, animované GIFy, průhlednost obrázků. Vaše úpravy zůstanou." data-relines>↻ Opravit z PPTX</button><?php endif; ?>
      <button class="btn btn-ghost btn-sm" type="button" data-bulk-tts><?= icon('mic', 16) ?>Namluvit vše</button>
      <?php if ($subj && !Vyuka::standalone()): ?><a class="btn btn-sm" href="<?= url('p/' . $subj['slug'] . '/prezentace/' . $p['id']) ?>" target="_blank"><?= icon('eye', 16) ?>Náhled</a><?php endif; ?>
    </div>
  </header>

  <div class="pe-body">
    <nav class="pe-list" data-list aria-label="Slajdy"></nav>

    <section class="pe-stage-col">
      <div class="pe-toolbar" data-toolbar>
        <div class="tb-group">
          <button type="button" class="tb" data-undo title="Zpět (Ctrl+Z)" disabled><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg><span>Zpět</span></button>
          <button type="button" class="tb" data-redo title="Znovu (Ctrl+Y)" disabled><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 14 5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H13"/></svg></button>
          <span class="tb-sep" aria-hidden="true"></span>
          <button type="button" class="tb" data-add="text" title="Přidat textové pole"><?= icon('text', 18) ?><span>Text</span></button>
          <label class="tb" title="Přidat obrázek"><?= icon('image', 18) ?><span>Obrázek</span><input type="file" accept="image/*" hidden data-add-image></label>
          <span class="tb-dd"><button type="button" class="tb" data-shape-menu title="Přidat tvar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="6" width="16" height="12" rx="2"/></svg><span>Tvar ▾</span></button>
            <span class="pe-ins-menu tb-menu" data-shape-list hidden>
              <button type="button" data-add="shape">▬ Obdélník s výplní</button>
              <button type="button" data-add="rect-outline">▭ Obdélník – jen obrys</button>
              <button type="button" data-add="ellipse">● Elipsa s výplní</button>
              <button type="button" data-add="ellipse-outline">○ Elipsa – jen obrys</button>
            </span></span>
 <button type="button" class="tb" data-add-video title="Vložit video (YouTube, Vimeo nebo MP4)"><?= icon('video', 18) ?><span>Video</span></button><input type="file" accept="video/mp4,video/webm" hidden data-add-video-file>
          <label class="tb" title="Vložit zvuk (MP3, WAV, M4A) – na slajdu bude ikona, kliknutím se přehraje"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H2v6h4l5 4z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/></svg><span>Zvuk</span><input type="file" accept="audio/*,.mp3,.wav,.m4a" hidden data-add-sound></label>
          <label class="tb" title="Vložit 3D model (GLB) – studenti s ním v prezentaci otáčí a přibližují"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M12 2 3 7v10l9 5 9-5V7z"/><path d="M3 7l9 5 9-5"/><path d="M12 12v10"/></svg><span>3D</span><input type="file" accept=".glb,model/gltf-binary" hidden data-add-model></label>
          <button type="button" class="tb" data-add="line" title="Přidat čáru"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 20 20 4"/></svg><span>Čára</span></button>
          <button type="button" class="tb" data-add="arrow" title="Přidat šipku"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20 19 5"/><path d="M10 5h9v9"/></svg><span>Šipka</span></button>
          <button type="button" class="tb" data-add="reveal" title="Interaktivní: odpověď se odkryje po kliknutí"><?= icon('eye-off', 18) ?><span>Odkrýt</span></button>
        </div>
        <div class="tb-group pe-multi" data-multi hidden role="toolbar" aria-label="Úpravy více prvků">
          <b data-multi-n class="pe-multi-n"></b>
          <span class="pe-multi-g">
            <button type="button" class="tb" data-align="l" title="Zarovnat vlevo">⇤</button><button type="button" class="tb" data-align="c" title="Zarovnat na střed vodorovně">⇹</button><button type="button" class="tb" data-align="r" title="Zarovnat vpravo">⇥</button>
            <button type="button" class="tb" data-align="t" title="Zarovnat nahoru">⤒</button><button type="button" class="tb" data-align="m" title="Zarovnat na střed svisle">⇕</button><button type="button" class="tb" data-align="b" title="Zarovnat dolů">⤓</button>
          </span>
          <span class="pe-multi-g"><button type="button" class="tb" data-dist="h" title="Rozmístit rovnoměrně vodorovně (aspoň 3 prvky)">↔ rozmístit</button><button type="button" class="tb" data-dist="v" title="Rozmístit rovnoměrně svisle (aspoň 3 prvky)">↕ rozmístit</button></span>
          <span class="pe-multi-g"><button type="button" class="tb" data-morder="front" title="Do popředí">⬆ popředí</button><button type="button" class="tb" data-morder="back" title="Do pozadí">⬇ pozadí</button></span>
          <span class="pe-multi-g"><button type="button" class="tb tb-merge" data-merge="p" title="Spojit vybraná textová pole do jednoho odstavce (řádky rozbité při převodu z PowerPointu)">⊞ sloučit do odstavce</button><button type="button" class="tb tb-merge" data-merge="pp" title="Spojit vybraná textová pole do jednoho pole – každé zůstane samostatným odstavcem">⊞ sloučit jako odstavce</button></span>
          <span class="pe-multi-g"><button type="button" class="tb" data-mdup title="Duplikovat (Ctrl+D)">⧉ duplikovat</button><button type="button" class="tb" data-mdel title="Smazat (Delete)" style="color:var(--danger)">🗑 smazat</button><button type="button" class="tb" data-mnone title="Zrušit výběr (Esc)">✕</button></span>
        </div>
        <div class="tb-group" data-el-tools hidden>
          <select class="tb tb-font tb-txt" data-fmt-font title="Písmo – převzít z prezentace" aria-label="Písmo"></select>
          <select class="tb tb-txt tb-weight" data-fmt-weight title="Tloušťka (řez) písma" aria-label="Tloušťka písma">
            <option value="100">Thin 100</option><option value="200">ExtraLight 200</option><option value="300">Light 300</option><option value="400">Regular 400</option><option value="500">Medium 500</option><option value="600">SemiBold 600</option><option value="700">Bold 700</option><option value="800">ExtraBold 800</option><option value="900">Black 900</option>
          </select>
          <button type="button" class="tb tb-txt" data-fmt="b" title="Tučně"><b>B</b></button>
          <button type="button" class="tb tb-txt" data-fmt="i" title="Kurzíva"><i>I</i></button>
          <button type="button" class="tb tb-txt" data-fmt="u" title="Podtržení"><u>U</u></button>
          <label class="tb tb-txt" title="Barva textu"><span class="sw" data-color-sw></span><input type="color" data-fmt-color hidden></label>
          <label class="tb tb-txt" title="Výplň"><span class="sw sw-fill" data-fill-sw></span><input type="color" data-fmt-fill hidden></label>
          <button type="button" class="tb tb-txt" data-fill-none title="Bez výplně (průhledné)">⊘</button>
          <label class="tb tb-txt tb-tbg" title="Pozadí textu po řádcích (zaoblený pruh jako v Canvě)"><span class="tbg-a" data-tbg-sw>A</span><input type="color" data-tbg-color hidden></label>
          <button type="button" class="tb tb-txt" data-tbg-none title="Zrušit pozadí textu" hidden>⊘<small>pozadí</small></button>
          <span class="tb-glow-wrap">
            <button type="button" class="tb tb-txt tb-glow" data-glow-btn title="Záře a stín kolem písmen" aria-expanded="false"><span class="glow-a" data-glow-sw>A</span><small>záře</small></button>
            <div class="glow-pop" data-glow-pop hidden role="dialog" aria-label="Záře kolem písmen">
              <div class="glow-pop-h"><b>Záře kolem písmen</b><button type="button" class="tb" data-glow-close aria-label="Zavřít">✕</button></div>
              <div class="glow-presets" data-glow-presets>
                <button type="button" data-p='{"c":"#FFE066","s":4,"d":2,"o":100,"x":0,"y":0}'>✨ Jemná</button>
                <button type="button" data-p='{"c":"#FF3CAC","s":6,"d":4,"o":100,"x":0,"y":0}'>💡 Neon</button>
                <button type="button" data-p='{"c":"#FFFFFF","s":3,"d":5,"o":100,"x":0,"y":0}'>⬜ Obrys</button>
                <button type="button" data-p='{"c":"#000000","s":2,"d":1,"o":55,"x":3,"y":4}'>🌑 Stín</button>
              </div>
              <label class="glow-row"><span>Barva</span><input type="color" data-glow-color value="#FFE066"></label>
              <label class="glow-row"><span>Velikost <output data-glow-out="s"></output></span><input type="range" min="1" max="10" step="1" data-glow-k="s"></label>
              <label class="glow-row"><span>Hustota <output data-glow-out="d"></output></span><input type="range" min="1" max="5" step="1" data-glow-k="d"></label>
              <label class="glow-row"><span>Krytí <output data-glow-out="o"></output></span><input type="range" min="10" max="100" step="5" data-glow-k="o"></label>
              <label class="glow-row"><span>Posun ↔ <output data-glow-out="x"></output></span><input type="range" min="-10" max="10" step="1" data-glow-k="x"></label>
              <label class="glow-row"><span>Posun ↕ <output data-glow-out="y"></output></span><input type="range" min="-10" max="10" step="1" data-glow-k="y"></label>
              <button type="button" class="btn btn-ghost btn-sm" data-glow-none>⊘ Bez záře</button>
            </div>
          </span>
          <label class="tb tb-txt" title="Barva obrysu"><span class="sw sw-oline" data-oline-sw></span><input type="color" data-oline-color hidden></label>
          <select class="tb tb-txt tb-oline" data-oline-w title="Obrys" aria-label="Tloušťka obrysu"><option value="0">bez obrysu</option><option value="0.75">obrys 0,75 pt</option><option value="1.5">obrys 1,5 pt</option><option value="3">obrys 3 pt</option><option value="4.5">obrys 4,5 pt</option><option value="6">obrys 6 pt</option></select>
          <button type="button" class="tb tb-txt" data-fmt="smaller" title="Menší písmo">A−</button>
          <span class="tb-size tb-txt" title="Přesná velikost písma v bodech (pt) – napište číslo a stiskněte Enter, nebo vyberte ze seznamu"><input type="number" min="4" max="400" step="0.5" inputmode="decimal" data-fmt-size list="pe-font-sizes" aria-label="Velikost písma v bodech"><span>pt</span></span>
          <datalist id="pe-font-sizes"><option value="8"><option value="10"><option value="11"><option value="12"><option value="14"><option value="16"><option value="18"><option value="20"><option value="24"><option value="28"><option value="32"><option value="36"><option value="40"><option value="44"><option value="48"><option value="54"><option value="60"><option value="72"><option value="88"><option value="96"><option value="120"></datalist>
          <button type="button" class="tb tb-txt" data-fmt="bigger" title="Větší písmo">A+</button>
          <button type="button" class="tb tb-txt" data-fmt="left" title="Zarovnat vlevo">⟸</button>
          <button type="button" class="tb tb-txt" data-fmt="center" title="Na střed">≡</button>
          <button type="button" class="tb tb-txt" data-fmt="bullet" title="Odrážky">•</button>
          <button type="button" class="tb tb-ratio" data-ratio>🔗 poměr zamčen</button>
          <button type="button" class="tb tb-model" data-model-setup title="Popisky na modelu a animace">📍 Popisky a animace…</button>
          <button type="button" class="tb tb-model" data-model-rotate title="Model se sám pomalu otáčí">↻ samo se otáčí</button>
          <label class="tb tb-model" title="Barva pozadí za modelem"><span class="sw" data-model-bg-sw></span><input type="color" data-model-bg hidden></label>
          <button type="button" class="tb tb-model" data-model-bg-none title="Průhledné pozadí">⊘</button>
          <button type="button" class="tb tb-audio" data-audio-auto title="Přehrát zvuk automaticky po otevření slajdu">▶ automaticky</button>
          <button type="button" class="tb tb-audio" data-audio-hide title="Skrýt ikonu zvuku (jen u automatického přehrání)">👁 ikona</button>
          <span class="tb-line" data-line-tools>
            <label class="tb" title="Barva čáry"><span class="sw" data-line-sw></span><input type="color" data-line-color hidden></label>
            <select class="tb" data-line-w title="Tloušťka čáry" aria-label="Tloušťka čáry"><option value="0.75">0,75 pt</option><option value="1.5">1,5 pt</option><option value="2.25">2,25 pt</option><option value="3">3 pt</option><option value="4.5">4,5 pt</option><option value="6">6 pt</option><option value="9">9 pt</option><option value="12">12 pt</option></select>
            <select class="tb" data-line-dash title="Styl čáry" aria-label="Styl čáry"><option value="">━ plná</option><option value="dash">╍ čárkovaná</option><option value="dot">┈ tečkovaná</option></select>
            <button type="button" class="tb" data-line-arrow="start" title="Šipka na začátku">◀</button>
            <button type="button" class="tb" data-line-arrow="end" title="Šipka na konci">▶</button>
            <select class="tb" data-line-size title="Velikost hrotu šipky" aria-label="Velikost hrotu"><option value="sm">hrot malý</option><option value="">hrot střední</option><option value="lg">hrot velký</option></select>
            <button type="button" class="tb" data-line-flip title="Prohodit směr (začátek ↔ konec)">⇄</button>
          </span>
          <button type="button" class="tb tb-step" data-step>👆 hned</button>
          <select class="tb tb-step-n" data-step-n title="Po kolikátém kliknutí se prvek objeví" aria-label="Pořadí kliknutí" hidden></select>
          <button type="button" class="tb" data-fmt-link title="Odkaz – při psaní na označený text, jinak na celý prvek"><?= icon('link', 16) ?></button>
          <button type="button" class="tb" data-fmt="front" title="Do popředí">⇡</button>
          <button type="button" class="tb" data-fmt="back" title="Do pozadí">⇣</button>
          <button type="button" class="tb danger" data-fmt="delete" title="Smazat prvek"><?= icon('trash', 16) ?></button>
        </div>
      </div>
      <div class="pe-stage-wrap"><div class="pe-stage" data-stage></div></div>
      <div class="pe-under"><button type="button" class="btn btn-sm" data-slide-preview title="Náhled slajdu tak, jak ho uvidí studenti – videa jdou přehrát (klávesa P)"><?= icon('eye', 16) ?>Náhled slajdu</button></div>
      <p class="hint" style="text-align:center">Klik = vybrat · tažení = posun · roh = velikost · dvojklik do textu = psaní · Delete = smazat prvek · šipky ←/→ = jiný slajd</p>
    </section>

    <aside class="pe-side">
      <section class="panel pe-layers-panel">
        <h3 style="display:flex;align-items:center;gap:8px"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/></svg>Vrstvy <span class="hint" data-layers-n style="margin-left:auto"></span></h3>
        <ol class="pe-layers" data-layers aria-label="Vrstvy slajdu – nahoře je prvek v popředí"></ol>
        <p class="hint" style="margin:6px 0 0">Nahoře je prvek v popředí. Přetažením změníte pořadí. 🔒 zamčený prvek nejde na slajdu chytit (kliky propadnou na prvek pod ním), 👁 ho jen v editoru schová. 👆 číslo = prvek se při promítání objeví až po kolikátém kliknutí. Tip: <b>Alt + klik</b> vybere prvek pod tím, na který klikáte. <b>Více prvků</b>: táhněte myší po prázdném místě slajdu (obdélník výběru), nebo <b>Shift/Ctrl + klik</b> – i tady ve Vrstvách; <b>Ctrl+A</b> vybere vše.</p>
      </section>
      <section class="panel">
        <h3><?= icon('chat', 18) ?>Komentář ke slajdu</h3>
        <textarea class="input" rows="7" data-comment placeholder="Textový komentář, který studenti uvidí vedle slajdu. Z něj se dá vytvořit i namluvený výklad."></textarea>
        <div class="ai-fix-box" data-fix-box hidden>
          <p class="hint" data-fix-msg></p>
          <div class="ai-diff" data-fix-diff></div>
          <div class="btnrow"><button class="btn btn-sun btn-sm" type="button" data-fix-ok>Použít opravy</button><button class="btn btn-ghost btn-sm" type="button" data-fix-no>Zahodit</button></div>
        </div>
        <details class="ai-instr" data-ai-instr-box>
          <summary><?= icon('sparkle', 14) ?>Zadání pro AI <span class="hint" data-ai-instr-state></span></summary>
          <textarea class="input" rows="3" data-ai-instr placeholder="Např. Piš kratší výklad (max. 60 slov), tykej studentům, přidej příklad ze školní praxe, zmiň výzkum EU Kids Online…"></textarea>
          <div class="ai-chips"><?php foreach (['kratší (do 60 slov)', 'delší a podrobnější', 'tykat studentům', 'přidat příklad z praxe', 'odbornější jazyk', 'jednodušší jazyk', 'zakončit otázkou k zamyšlení'] as $ch): ?><button type="button" class="chip" data-ai-chip><?= e($ch) ?></button><?php endforeach; ?></div>
          <p class="hint">Zadání si pamatuji pro tuto prezentaci. Platí pro tlačítko „Navrhnout AI“.</p>
        </details>
        <div class="btnrow">
          <button class="btn btn-soft btn-sm" type="button" data-ai-comment <?= $payload['ai'] ? '' : 'disabled title="Chybí klíč OpenAI v konfiguraci"' ?>><?= icon('sparkle', 16) ?>Navrhnout AI</button>
          <button class="btn btn-ghost btn-sm" type="button" data-ai-fix <?= $payload['ai'] ? '' : 'disabled title="Chybí klíč OpenAI v konfiguraci"' ?>><?= icon('check', 16) ?>Opravit pravopis</button>
          <button class="btn btn-sun btn-sm" type="button" data-tts <?= $payload['tts'] ? '' : 'disabled title="V konfiguraci chybí klíč ElevenLabs"' ?>><?= icon('mic', 16) ?>Namluvit</button>
        </div>
        <?php if ($payload['tts']): ?><div class="pe-voice"><label class="hint">Hlas výkladu</label><?php partial('admin/_voice_picker'); ?></div><?php endif; ?>
      </section>
      <section class="panel">
        <h3><?= icon('headphones', 18) ?>Namluvený výklad</h3>
        <div data-audio-box><p class="hint">Bez zvuku.</p></div>
        <div class="btnrow">
          <label class="btn btn-ghost btn-sm"><?= icon('upload', 16) ?>Nahrát MP3<input type="file" accept="audio/*" hidden data-audio-file></label>
          <button class="btn btn-ghost btn-sm" type="button" data-record><?= icon('mic', 16) ?><span>Nahrát mikrofonem</span></button>
        </div>
      </section>
      <section class="panel">
        <h3><?= icon('settings', 18) ?>Slajd</h3>
        <label class="check"><input type="checkbox" data-hidden> Skrýt slajd před studenty</label>
        <button class="btn btn-ghost btn-sm" type="button" data-cover style="align-self:flex-start;margin:4px 0"><?= icon('star', 16) ?><span>Použít jako náhled prezentace</span></button>
        <label class="check" style="align-items:flex-start"><input type="checkbox" data-use-fallback> <span>Zobrazit jako obrázek<br><span class="hint">pro složité slajdy; text zůstane pro vyhledávání</span></span></label>
        <label class="btn btn-ghost btn-sm" style="margin-top:6px"><?= icon('image', 16) ?>Nahrát obrázek slajdu<input type="file" accept="image/*" hidden data-fallback-file></label>
        <details style="margin-top:10px"><summary class="hint">Text slajdu pro vyhledávání</summary><pre class="plain" data-plain></pre></details>
      </section>
    </aside>
  </div>
</div>

<div class="modal" data-modal="import" hidden><div class="modal-box">
  <div class="modal-head"><h2>Vložit slajdy z PowerPointu</h2><button class="btn btn-soft btn-sm btn-icon" data-close aria-label="Zavřít"><?= icon('x', 18) ?></button></div>
  <p class="hint">Slajdy z vybraného souboru se vloží <b>za aktuální slajd</b> (<span data-after-label></span>). Hodí se pro aktualizované části přednášky.</p>
  <input type="file" accept=".pptx" data-import-file class="input">
  <div class="progress-box" data-import-progress hidden><div class="progress"><span style="width:0%"></span></div><p class="hint" data-import-status></p></div>
</div></div>

<div class="modal" data-modal="look" hidden><div class="modal-box">
  <div class="modal-head"><h2>Doladit podle originálu (Canva apod.)</h2><button class="btn btn-soft btn-sm btn-icon" data-close aria-label="Zavřít"><?= icon('x', 18) ?></button></div>
  <p class="hint">Canva při stažení do PPTX vynechá některé efekty – hlavně <b>pozadí textu</b> (zaoblené barevné pruhy za řádky). Nahrajte obrázky stránek stejné prezentace a systém je podle nich doplní.</p>
  <ol class="hint" style="margin:0 0 10px 18px;line-height:1.6">
    <li>V Canvě: <b>Sdílet → Stáhnout → Typ souboru PNG</b> (nebo JPG), všechny stránky → stáhne se <b>ZIP</b>.</li>
    <li>ZIP nahrajte sem (nerozbalujte ho). Jde nahrát i několik obrázků najednou – přiřadí se podle názvu souboru.</li>
  </ol>
  <fieldset class="look-mode">
    <label class="check"><input type="radio" name="look-mode" value="fx" checked> <span><b>Doplnit chybějící efekty</b> – slajdy zůstanou upravitelné (doporučeno)<br><span class="hint">Pozadí textu jde pak u každého textu změnit nebo zrušit tlačítkem <b>A</b> v liště.</span></span></label>
    <label class="check"><input type="radio" name="look-mode" value="image"> <span><b>Celé slajdy jako obrázek</b> – přesný vzhled, videa a zvuky hrají dál, texty ale nejdou upravovat</span></label>
  </fieldset>
  <label class="check" style="margin:10px 0"><input type="checkbox" data-look-from-cur> Začít až od aktuálního slajdu (<span data-look-cur></span>)</label>
  <input type="file" accept=".zip,image/jpeg,image/png,image/webp" multiple data-look-file class="input">
  <div class="progress-box" data-look-progress hidden><div class="progress"><span style="width:0%"></span></div><p class="hint" data-look-status></p></div>
  <p class="hint" style="margin-top:10px">Obrázek stránky se uloží ke každému slajdu – u jednotlivého složitého slajdu ho pak zapnete v pravém panelu („Zobrazit jako obrázek“).</p>
  <div class="btnrow" style="margin-top:8px">
    <button class="btn btn-ghost btn-sm" type="button" data-look-all="0">Všechny slajdy zobrazit z PPTX</button>
    <button class="btn btn-ghost btn-sm" type="button" data-look-all="1">Všechny slajdy jako obrázek</button>
  </div>
</div></div>

<div class="modal" data-modal="share" hidden><div class="modal-box wide">
  <div class="modal-head"><h2>Sdílení prezentace</h2><button class="btn btn-soft btn-sm btn-icon" data-close aria-label="Zavřít"><?= icon('x', 18) ?></button></div>
  <p class="hint">Veřejný odkaz otevře prezentaci komukoli, kdo ho má – i mimo kurz a bez kódu předmětu (např. pro kolegy, na web nebo do Moodle). Sdílení jde kdykoli <b>vypnout</b> a zase <b>zapnout</b> – odkaz zůstane stejný. „Zrušit“ ho smaže natrvalo.</p>
  <div data-share-list></div>
  <form class="panel" data-share-form style="display:grid;gap:10px">
    <b>Nový odkaz</b>
    <label class="check"><input type="checkbox" name="audio" checked> Včetně namluveného výkladu</label>
    <div class="field"><label>Platnost do (nepovinné)</label><input type="date" name="expires"></div>
    <div class="field"><label>Povolit vložení (embed) jen na těchto doménách <span class="hint">(oddělte čárkou, prázdné = kdekoli)</span></label><input name="domains" placeholder="moodle.upol.cz, e-bezpeci.cz"></div>
    <button class="btn btn-sun" type="submit"><?= icon('share', 16) ?>Vytvořit odkaz</button>
  </form>
</div></div>

<script>window.PE = <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= asset('js/slide-render.js') ?>" defer></script>
<script src="<?= asset('vendor/qrcode/qrcode.min.js') ?>" defer></script>
<script src="<?= asset('js/pres-editor.js') ?>" defer></script>
