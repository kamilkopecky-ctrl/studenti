<div class="adm-head"><h1>Záloha a přenos</h1><span class="pill">verze systému <?= e(APP_VERSION) ?></span></div>
<p class="hint" style="margin-bottom:16px;max-width:760px">Export stáhne jeden ZIP s celou databází a všemi nahranými soubory (prezentace, obrázky, PDF, zvuky). Na jiném hostingu ho pak importujete a web bude vypadat stejně. Hodí se i jako pravidelná záloha. ZIP neobsahuje hesla k databázi ani API klíče.</p>
<div class="adm-grid">
  <form class="panel" method="post" action="<?= url('admin/zaloha/export') ?>" style="display:flex;flex-direction:column;gap:12px">
    <?= csrf_field() ?>
    <h3><?= icon('download', 18) ?>Exportovat vše</h3>
    <p>Nahrané soubory: <b><?= number_format($st['files'], 0, ',', ' ') ?></b> (<?= format_bytes($st['bytes']) ?>)</p>
    <label class="check"><input type="checkbox" name="chat" value="1" checked> Včetně chatu (<?= $st['chat'] ?> zpráv a přezdívky studentů)</label>
    <label class="check"><input type="checkbox" name="stats" value="1" checked> Včetně statistik návštěvnosti a výsledků testů (<?= number_format($st['events'], 0, ',', ' ') ?> záznamů)</label>
    <button class="btn btn-sun" type="submit" data-busy="Připravuji ZIP… u velkého obsahu to trvá i několik minut"><?= icon('download', 18) ?>Stáhnout zálohu (ZIP)</button>
    <p class="hint">Stahování začne, až bude ZIP připravený. Stránku mezitím nezavírejte.</p>
  </form>

  <form class="panel" method="post" enctype="multipart/form-data" action="<?= url('admin/zaloha/import') ?>" style="display:flex;flex-direction:column;gap:12px">
    <?= csrf_field() ?>
    <h3><?= icon('upload', 18) ?>Importovat</h3>
    <div class="alert alert-warn">Import <b>nahradí veškerý obsah tohoto webu</b> obsahem zálohy (předměty, prezentace, testy, mapy, nastavení, kódy). Před importem si stáhněte zálohu současného stavu.</div>
    <div class="field"><label>A) Nahrát ZIP z počítače <span class="hint">(velké soubory se pošlou po částech, limit hostingu nevadí)</span></label><input type="file" name="file" accept=".zip"></div>
    <div class="field"><label>B) ZIP nahraný přes FTP do složky <code><?= e($importDir) ?></code> <span class="hint">(pro velké zálohy)</span></label>
      <?php if ($pending): ?>
        <?php foreach ($pending as $i => $p): ?><label class="check"><input type="radio" name="pending" value="<?= e($p['name']) ?>" <?= $i === 0 ? '' : '' ?>> <?= e($p['name']) ?> <span class="hint">(<?= format_bytes((int) $p['size']) ?>, <?= date('j. n. Y H:i', $p['time']) ?>)</span></label><?php endforeach; ?>
        <label class="check"><input type="checkbox" name="delete_after" value="1" checked> Po úspěšném importu soubor ze serveru smazat</label>
      <?php else: ?><p class="hint">Zatím tam žádný ZIP není. Složka se vytvoří sama; nahrajte do ní soubor přes FTP a obnovte tuto stránku.</p><?php endif; ?>
    </div>
    <div class="field"><label for="cf">Pro potvrzení napište <b>NAHRADIT</b></label><input id="cf" name="confirm" autocomplete="off" required pattern="NAHRADIT"></div>
    <button class="btn btn-danger" type="submit" data-busy="Importuji… nezavírejte stránku"><?= icon('upload', 18) ?>Importovat a nahradit obsah</button>
    <p class="hint">Po importu zůstanete přihlášeni. Studenti budou muset zadat vstupní kód znovu.</p>
  </form>
</div>
<section class="panel" style="margin-top:16px">
  <h3>Přestěhování na jiný hosting – postup</h3>
  <ol style="margin:0;padding-left:20px;line-height:1.8">
    <li>Na starém webu: <b>Stáhnout zálohu (ZIP)</b>.</li>
    <li>Na novém hostingu nahrajte soubory systému a projděte instalaci (<code>/install/</code>) – výchozí předměty nezakládejte.</li>
    <li>Na novém webu se přihlaste a tady zálohu <b>importujte</b>. Velký ZIP nahrajte přes FTP do <code>storage/import/</code>.</li>
    <li>Hotovo – adresy se přizpůsobí nové doméně samy.</li>
  </ol>
</section>
<script>document.querySelectorAll('[data-busy]').forEach(function (b) { b.form.addEventListener('submit', function () { setTimeout(function () { b.disabled = true; b.textContent = b.dataset.busy; }, 10); if (b.form.action.indexOf('export') > 0) setTimeout(function () { b.disabled = false; b.textContent = 'Stáhnout zálohu (ZIP)'; }, 15000); }); });</script>
