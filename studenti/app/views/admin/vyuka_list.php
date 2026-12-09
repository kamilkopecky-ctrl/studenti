<?php $fSubj = ctype_digit((string) $filter) ? (int) $filter : 0; $fName = ''; foreach ($subjects as $sj) if ((int) $sj['id'] === $fSubj) $fName = $sj['name']; ?>
<div class="adm-head"><h1>Výuka v učebně<?= $fName !== '' ? '<small class="vy-h-subj">' . e($fName) . '</small>' : '' ?></h1><button class="btn btn-sun" type="button" data-vy-new data-subject="<?= $fSubj ?>"><?= icon('plus', 18) ?>Nová lekce<?= $fName !== '' ? ' pro tento předmět' : '' ?></button></div>
<?php if ($subjects): ?>
<nav class="vy-subj-filter" aria-label="Filtrovat lekce podle předmětu">
  <a href="<?= url('admin/vyuka') ?>" <?= $filter === '' ? 'aria-current="page"' : '' ?>>Všechny <span class="n"><?= (int) $allN ?></span></a>
  <?php foreach ($subjects as $sj): ?><a href="<?= url('admin/vyuka?predmet=' . (int) $sj['id']) ?>" <?= $fSubj === (int) $sj['id'] ? 'aria-current="page"' : '' ?>><?= e($sj['name']) ?> <span class="n"><?= (int) $sj['n'] ?></span></a><?php endforeach; ?>
  <?php if (!empty($quickN)): ?><a href="<?= url('admin/vyuka?predmet=zive') ?>" <?= $filter === 'zive' ? 'aria-current="page"' : '' ?> title="Hodiny spuštěné tlačítkem „Prezentovat živě“ přímo z prezentace">🔴 Živé prezentace <span class="n"><?= (int) $quickN ?></span></a><?php endif; ?>
  <?php if ($noSubj): ?><a href="<?= url('admin/vyuka?predmet=bez') ?>" <?= $filter === 'bez' ? 'aria-current="page"' : '' ?>>Bez předmětu <span class="n"><?= (int) $noSubj ?></span></a><?php endif; ?>
</nav>
<?php endif; ?>
<p class="hint" style="margin-bottom:14px">Lekce pro prezenční výuku. Každá lekce má své kroky: slajdy (z prezentací předmětů i vlastní), hlasování, kvízy, třídění, slovní mrak a otázky k textu. Při promítání se studenti připojí přes QR kód. Nahoře je vždy naposledy promítaná (nebo nově založená) lekce.</p>
<details class="vy-howto" <?= $lessons ? '' : 'open' ?>>
  <summary>Jak probíhá hodina?</summary>
  <ol>
    <li><b>Připravte lekci:</b> Nová lekce → přidejte kroky (slajdy, hlasování, kvíz…) v pořadí, v jakém je chcete ve třídě použít.</li>
    <li><b>Na počítači u projektoru</b> klikněte na <b>Promítat</b> – otevře se celá obrazovka s lekcí. Tím hodina začíná.</li>
    <li><b>Studenti</b> naskenují QR kód (je vidět vpravo u každé otázky; kdykoli ho ukážete tlačítkem ▦ QR nebo klávesou Q) nebo zadají šestimístný kód.</li>
    <li><b>Lekcí procházíte</b> šipkou → (nebo tlačítky dole). Mobily studentů ukazují vždy to, co je právě na plátně: u slajdu jen „sledujte plátno“, u otázky rovnou otázku.</li>
    <li>U otázky sledujete, kolik lidí odpovědělo; tlačítky <b>Uzavřít</b>, <b>📊 Výsledky</b> a <b>✓ Vyhodnotit</b> řídíte, kdy se odpovídání uzavře a kdy uvidí výsledky a správné odpovědi.</li>
    <li>Na konci dejte <b>Ukončit</b>. Výsledky zůstanou uložené u lekce (Výsledky).</li>
  </ol>
  <p class="hint">Tip: tlačítkem 🎛️ (Ovladač) můžete hodinu řídit z mobilu a chodit po třídě.</p>
</details>
<div class="list vy-cards-list">
  <?php foreach ($lessons as $l): $lid = (int) $l['id']; $live = (int) $l['live'] ? Vyuka::activeRun($lid) : null; ?>
    <div class="li vy-lcard<?= (int) $l['hidden'] ? ' li-off' : '' ?><?= $live ? ' is-live' : '' ?>" data-id="<?= $lid ?>">
      <div class="vy-lc-head">
        <div class="vy-lc-title">
          <a href="<?= url('admin/vyuka/' . $lid) ?>"><b><?= e($l['title']) ?></b></a>
          <small><?php if (!empty($l['subject_name']) && !$fSubj): ?><span class="vy-subj-tag"><?= e($l['subject_name']) ?></span> · <?php endif; ?>kód <b><?= e(substr($l['lcode'], 0, 3) . ' ' . substr($l['lcode'], 3)) ?></b> · <?= (int) $l['steps'] ?> <?= cz_plural((int) $l['steps'], 'krok', 'kroky', 'kroků') ?><?= $l['last_run'] ? ' · naposledy promítáno ' . e(date('j. n. Y', strtotime($l['last_run']))) : ' · zatím nepromítáno' ?></small>
        </div>
        <?php if ($live): ?><?= (int) $l['paused'] ? '<span class="pill pill-sun">⏸ pozastavená</span>' : '<span class="pill pill-coral">● právě běží</span>' ?><?php endif; ?>
        <label class="switch" title="Zobrazit lekci na úvodní stránce výuky"><input type="checkbox" data-vy-toggle="<?= $lid ?>" <?= (int) $l['hidden'] ? '' : 'checked' ?>><span class="switch-ui" aria-hidden="true"></span><span class="switch-lbl"><?= (int) $l['hidden'] ? 'skrytá' : 'viditelná' ?></span></label>
      </div>
      <?php if ($live): $ls = Vyuka::liveSummary($live); ?>
        <div class="vy-lc-live">
          <div class="vy-live" data-vy-live="<?= $lid ?>"><?php partial('admin/_vy_live', ['ls' => $ls]); ?></div>
          <div class="vy-lc-ctl" role="group" aria-label="Řízení hodiny">
            <button class="btn btn-ghost btn-sm" type="button" data-vy-nav="-1" data-id="<?= $lid ?>" title="Předchozí krok">‹ Zpět</button>
            <button class="btn btn-sun btn-sm" type="button" data-vy-nav="1" data-id="<?= $lid ?>" title="Další krok">Další ›</button>
            <button class="btn btn-ghost btn-sm" type="button" data-api="vy/<?= $lid ?>/pause" data-body='{"on":<?= (int) $l['paused'] ? 'false' : 'true' ?>}' data-reload><?= (int) $l['paused'] ? '▶ Pokračovat' : '⏸ Pozastavit' ?></button>
            <button class="btn btn-ghost btn-sm vy-stop" type="button" data-api="vy/<?= $lid ?>/stop" data-confirm="Ukončit hodinu? Studenti se odpojí, výsledky zůstanou uložené." data-reload>⏹ Ukončit</button>
          </div>
        </div>
      <?php endif; ?>
      <div class="vy-lc-act">
        <?php if (!$live): ?><button class="btn btn-sun btn-sm" type="button" data-api="vy/<?= $lid ?>/start" data-reload title="Spustí hodinu (studenti se mohou připojit) – promítání otevřete kdykoli tlačítkem vedle"><?= icon('play', 16) ?>Spustit hodinu</button><?php endif; ?>
        <a class="btn <?= $live ? 'btn-sun' : 'btn-ghost' ?> btn-sm" href="<?= url('admin/vyuka/' . $lid . '/promitat') ?>" target="_blank" title="<?= $live ? 'Otevřít plátno běžící hodiny' : 'Spustí hodinu a otevře promítání' ?>">📽️ <?= $live ? 'Otevřít promítání' : 'Spustit a promítat' ?></a>
        <a class="btn btn-sm" href="<?= url('admin/vyuka/' . $lid) ?>"><?= icon('edit', 16) ?>Upravit</a>
        <a class="btn btn-ghost btn-sm" href="<?= url('admin/vyuka/' . $lid . '/vysledky') ?>"><?= icon('chart', 16) ?>Výsledky</a>
        <a class="btn btn-ghost btn-sm" href="<?= url('admin/vyuka/' . $lid . '/otazky') ?>">💬 Otázky<?php if ($live && ($qn = (int) Db::val("SELECT COUNT(*) FROM vy_questions WHERE run_id = ? AND status = 'new'", [$live['id']]))): ?> <span class="vy-badge"><?= $qn ?></span><?php endif; ?></a>
        <button class="btn btn-ghost btn-sm" type="button" data-vy-qr="<?= e($l['link']) ?>" data-code="<?= e((string) ($l['run_code'] ?: $l['lcode'])) ?>" data-title="<?= e($l['title']) ?>" title="QR kód pro připojení studentů">▦ QR</button>
        <a class="btn btn-ghost btn-sm" href="<?= url('admin/vyuka/' . $lid . '/ovladac') ?>" target="_blank" title="Ovladač hodiny pro mobil nebo tablet">🎛️ Ovladač</a>
        <span class="vy-lc-sp"></span>
        <button class="btn btn-ghost btn-sm" type="button" data-vy-dup="<?= $lid ?>" data-title="<?= e($l['title']) ?>" title="Zduplikovat celou lekci (kroky, obrázky i vlastní slajdy) – výsledky se nekopírují"><?= icon('copy', 16) ?>Duplikovat</button>
        <button class="btn btn-ghost btn-sm btn-icon" type="button" data-api="vy/<?= $lid ?>/delete" data-confirm="Smazat lekci „<?= e($l['title']) ?>“ i s odpověďmi studentů?" data-reload aria-label="Smazat lekci" title="Smazat"><?= icon('trash', 16) ?></button>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$lessons): ?><div class="empty">Zatím žádné lekce. Začněte tlačítkem Nová lekce.</div><?php endif; ?>
</div>

<form class="card-ish vy-set" data-vy-settings>
  <h2>Adresa pro studenty</h2>
  <p class="hint">Kam vede QR kód. Nechte prázdné, pokud promítáte z adresy, kterou mají otevírat i studenti. Pro samostatnou část webu zadejte např. <code>https://www.kopeckykamil.cz/vyuka</code>.</p>
  <div class="vy-set-row"><input class="input" name="vyuka_url" type="url" placeholder="https://www.kopeckykamil.cz/vyuka" value="<?= e((string) setting('vyuka_url', '')) ?>"><button class="btn" type="submit">Uložit</button></div>
  <p class="hint">Studenti se připojují na <b data-vy-join><?= e($joinBase) ?></b></p>
</form>
<script src="<?= asset('vendor/qrcode/qrcode.min.js') ?>" defer></script>
<script src="<?= asset('js/vyuka-editor.js') ?>" defer></script>
