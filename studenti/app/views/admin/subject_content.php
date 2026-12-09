<?php $sid = (int) $s['id']; $tabs = admin_subject_tabs_for($s); ?>
<div class="adm-head">
  <div><p class="hint"><a href="<?= url('admin/predmety') ?>">Předměty</a> ›</p><h1><?= e($s['name']) ?></h1></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn btn-ghost" href="<?= url('admin/predmet/' . $sid) ?>"><?= icon('edit', 16) ?>Údaje předmětu</a><a class="btn btn-ghost" href="<?= url("admin/predmet/$sid/obsah?tab=teams") ?>" title="Upozornění do Teams a záložka v týmu"><?= icon('chat', 16) ?>Teams<?php $tp = Teams::enabled($s) ? count(Teams::pending($s)) : 0; if ($tp): ?> <span class="pill pill-sun"><?= $tp ?></span><?php endif; ?></a><?php $vn = 0; try { $vn = (int) Db::val('SELECT COUNT(*) FROM vy_lessons WHERE subject_id = ? AND quick = 0', [$sid]); } catch (Throwable $e) {} ?><a class="btn btn-ghost" href="<?= e(Vyuka::adminUrl() . '?predmet=' . $sid . ($vn ? '' : '&nova=1')) ?>" title="Lekce prezenční výuky (/vyuka) k tomuto předmětu">🎓 Výuka v učebně<?php if ($vn): ?> <span class="pill pill-sun"><?= $vn ?></span><?php endif; ?></a><a class="btn btn-ghost" href="<?= url('p/' . $s['slug']) ?>" target="_blank"><?= icon('eye', 16) ?>Na webu</a></div>
</div>
<nav class="tabs adm-tabs" aria-label="Obsah předmětu">
  <?php foreach ($tabs as $k => $l): ?><a href="<?= url("admin/predmet/$sid/obsah?tab=$k") ?>" <?= $tab === $k ? 'aria-current="page"' : '' ?>><?= e($l) ?><?php if ($k === 'qa'): ?><span class="n<?= $data['qa'] ? ' hot' : '' ?>" title="Nezodpovězené otázky"><?= count($data['qa']) ?></span><?php else: ?><span class="n"><?= in_array($k, ['welcome', 'teams'], true) ? ($data[$k] ? '✓' : '–') : count($data[$k]) ?></span><?php endif; ?></a><?php endforeach; ?>
</nav>
<?php $secOn = array_values(array_filter(explode(',', (string) $s['sections']), fn($k) => isset(SECTIONS[$k]))); $secAll = array_values(array_unique(array_merge($secOn, array_keys(SECTIONS)))); ?>
<details class="menu-order" data-menu-order="<?= $sid ?>">
  <summary>↕ Pořadí menu pro studenty</summary>
  <p class="hint">Přetáhněte záložky (nebo použijte šipky) do pořadí, v jakém je studenti uvidí u předmětu. Zaškrtnutím záložku zapnete či vypnete. Prázdné záložky se studentům neukazují.</p>
  <ol class="mo-list" data-mo-list>
    <?php foreach ($secAll as $k): ?><li class="mo-item" draggable="true" data-key="<?= e($k) ?>"><span class="handle" aria-hidden="true"><?= icon('drag', 16) ?></span><label class="check"><input type="checkbox" <?= in_array($k, $secOn, true) ? 'checked' : '' ?>> <?= e(SECTIONS[$k]) ?></label><span class="mo-ord"><button type="button" class="btn btn-ghost btn-sm btn-icon" data-mo="up" aria-label="Nahoru">▲</button><button type="button" class="btn btn-ghost btn-sm btn-icon" data-mo="down" aria-label="Dolů">▼</button></span></li><?php endforeach; ?>
  </ol>
  <div class="btnrow"><button type="button" class="btn btn-sun btn-sm" data-mo-save>Uložit pořadí menu</button><span class="hint" data-mo-state></span></div>
</details>
<div style="height:20px"></div>

<?php if ($tab === 'lessons'): ?>
  <form class="panel form-inline" data-form="lesson/create" data-json data-go-to="admin/lekce/">
    <input type="hidden" name="subject_id" value="<?= $sid ?>">
    <div class="field" style="flex:2"><label>Název nové lekce</label><input name="title" required placeholder="např. Lekce 3 – Pravda a lež v online světě"></div>
    <button class="btn btn-sun" type="submit"><?= icon('plus', 16) ?>Vytvořit lekci</button>
  </form>
  <p class="hint" style="margin-top:12px">Lekce skládá dohromady průvodce studiem a vybraný obsah předmětu (prezentace, materiály, videa, odkazy, mapy, testy) v pořadí, v jakém ho má student projít. Pořadí lekcí měníte šipkami ▲▼.</p>
  <div class="list" data-sortable="lesson" style="margin-top:10px">
    <?php if (!$data['lessons']): ?><p class="hint vid-empty">Zatím žádná lekce.</p><?php endif; ?>
    <?php foreach ($data['lessons'] as $i => $ls): ?>
      <div class="li" data-id="<?= (int) $ls['id'] ?>"><span class="handle"><?= icon('drag', 18) ?></span>
        <span class="lesson-num"><?= $i + 1 ?></span>
        <span class="li-main"><b><?= e($ls['title']) ?></b><small><?= (int) $ls['ni'] ?> <?= cz_plural((int) $ls['ni'], 'položka', 'položky', 'položek') ?><?= $ls['intro'] ? ' · s průvodcem studiem' : '' ?></small></span>
        <span class="pills"><?= $ls['published'] ? '<span class="pill pill-mint">zveřejněno</span>' : '<span class="pill">koncept</span>' ?></span>
        <span class="li-act"><a class="btn btn-sm" href="<?= url('admin/lekce/' . $ls['id']) ?>"><?= icon('edit', 16) ?>Upravit</a><a class="btn btn-ghost btn-sm btn-icon" href="<?= url('p/' . $s['slug'] . '/lekce/' . $ls['id']) ?>" target="_blank" aria-label="Zobrazit na webu"><?= icon('eye', 16) ?></a><button class="btn btn-ghost btn-sm btn-icon" data-api="lesson/<?= (int) $ls['id'] ?>/duplicate" data-reload aria-label="Duplikovat" title="Duplikovat"><?= icon('copy', 16) ?></button><button class="btn btn-ghost btn-sm btn-icon" data-api="lesson/<?= (int) $ls['id'] ?>/delete" data-confirm="Smazat lekci? Obsah předmětu (prezentace, materiály…) zůstane." data-reload aria-label="Smazat" style="color:var(--danger)"><?= icon('trash', 16) ?></button></span></div>
    <?php endforeach; ?>
  </div>

<?php elseif ($tab === 'pres'): ?>
  <section class="panel dropzone" data-pptx-upload data-subject="<?= $sid ?>">
    <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
      <span class="row-ic pill-sun" style="width:52px;height:52px"><?= icon('upload', 24) ?></span>
      <div style="flex:1;min-width:240px"><b style="font-size:17px">Nahrát prezentaci PowerPoint (.pptx)</b><p class="hint">Přetáhněte sem soubor nebo ho vyberte. Text zůstane textem, obrázky se převezmou, poznámky přednášejícího se nabídnou jako komentáře.</p></div>
      <label class="btn btn-sun"><input type="file" accept=".pptx" hidden data-file>Vybrat soubor</label>
    </div>
    <div class="ftp-pick" data-ftp-pick="file" data-ext="pptx"><select class="input" aria-label="Prezentace nahraná přes FTP"><option value="">— nebo soubor nahraný přes FTP —</option></select><button class="btn btn-ghost btn-sm" type="button" data-ftp-go disabled>Převést</button><button class="btn btn-ghost btn-sm btn-icon" type="button" data-ftp-reload aria-label="Obnovit seznam" title="Obnovit seznam"><?= icon('refresh', 16) ?></button></div>
    <p class="hint" style="margin:6px 0 0">Velké soubory se nahrávají po částech, takže limit hostingu (<?= e((string) ini_get('upload_max_filesize')) ?>) nevadí. Případně je nahrajte přes FTP do složky <code>storage/ftp/</code> a vyberte v nabídce.</p>
    <div class="progress-box" data-progress hidden><div class="progress"><span style="width:0%"></span></div><p class="hint" data-status></p></div>
  </section>
  <?php if ($otherPres): ?>
    <form class="panel" data-attach style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:12px"><span class="hint">Nebo přidat existující prezentaci z jiného předmětu:</span><select class="input" style="max-width:360px" name="pres"><?php foreach ($otherPres as $op): ?><option value="<?= (int) $op['id'] ?>"><?= e($op['title']) ?></option><?php endforeach; ?></select><button class="btn btn-ghost btn-sm" type="submit">Přidat</button></form>
  <?php endif; ?>
  <div class="list" data-sortable="pres" data-subject="<?= $sid ?>" style="margin-top:16px">
    <?php foreach ($data['pres'] as $p): ?>
      <div class="li" data-id="<?= (int) $p['id'] ?>">
        <span class="handle"><?= icon('drag', 18) ?></span>
        <?php $th = $thumbs[$p['id']] ?? null; ?>
        <a class="pres-thumb" href="<?= url('admin/prezentace/' . $p['id']) ?>" aria-label="Upravit <?= e($p['title']) ?>"><div class="sr-slide" data-thumb='<?= e($th ? $th['data'] : '{}') ?>' data-w="<?= (int) $p['slide_w'] ?>" data-h="<?= (int) $p['slide_h'] ?>" data-media="<?= e(media_url('pres/' . $p['id'] . '/')) ?>" <?= $th && $th['use_fallback'] && $th['image_fallback'] ? 'data-fallback="' . e(media_url($th['image_fallback'])) . '"' : '' ?>></div></a>
        <span class="li-main"><b><?= e($p['title']) ?></b><small><?= (int) $p['n'] ?> slajdů · <?= (int) $p['na'] ?> s namluveným výkladem</small><?php $psh = $shares[$p['id']] ?? []; $pon = (bool) array_filter($psh, fn($x) => (int) ($x['active'] ?? 1) && (!$x['expires_at'] || strtotime($x['expires_at']) > time())); ?>
          <label class="switch share-sw" title="Veřejné sdílení odkazem mimo kurz"><input type="checkbox" data-pres-share="<?= (int) $p['id'] ?>" <?= $pon ? 'checked' : '' ?>><span class="switch-ui" aria-hidden="true"></span><span class="switch-lbl"><?= $pon ? '🌐 sdíleno veřejně' : 'nesdíleno mimo kurz' ?></span></label></span>
        <span class="li-act"><?php partial('admin/_vis', ['kind' => 'pres', 'item' => $p, 'sid' => $sid]); ?>
          <a class="btn btn-ghost btn-sm btn-present" href="<?= url('p/' . $s['slug'] . '/prezentace/' . $p['id'] . '?prezentovat=1') ?>" target="_blank" title="Promítnout prezentaci na celou obrazovku">▶ Prezentovat</a>
          <a class="btn btn-sm btn-live" href="<?= url('admin/prezentace/' . $p['id'] . '/zive?predmet=' . $sid) ?>" target="_blank" title="Spustí hodinu ve Výuce v učebně: studenti se připojí QR kódem z 1. slajdu a sledují prezentaci živě na mobilu"><span class="live-dot" aria-hidden="true"></span>Prezentovat živě</a>
          <a class="btn btn-sm" href="<?= url('admin/prezentace/' . $p['id']) ?>"><?= icon('edit', 16) ?>Upravit</a>
          <a class="btn btn-ghost btn-sm btn-icon" href="<?= url('p/' . $s['slug'] . '/prezentace/' . $p['id']) ?>" target="_blank" aria-label="Zobrazit"><?= icon('eye', 16) ?></a>
          <button class="btn btn-ghost btn-sm btn-icon" type="button" data-api="pres/<?= (int) $p['id'] ?>/detach" data-body='{"subject_id":<?= $sid ?>}' data-confirm="Odebrat prezentaci z tohoto předmětu? (V ostatních předmětech zůstane.)" data-reload aria-label="Odebrat z předmětu"><?= icon('x', 16) ?></button>
          <button class="btn btn-ghost btn-sm btn-icon" type="button" data-api="pres/<?= (int) $p['id'] ?>/delete" data-confirm="Přesunout prezentaci do koše?" data-reload aria-label="Smazat" style="color:var(--danger)"><?= icon('trash', 16) ?></button>
        </span>
      </div>
    <?php endforeach; ?>
  </div>

<?php elseif ($tab === 'files'): ?>
  <form class="panel form-inline" data-form="material/save" data-reload enctype="multipart/form-data">
    <input type="hidden" name="subject_id" value="<?= $sid ?>">
    <div class="field"><label>Soubor (PDF, Word, PowerPoint, Excel, obrázek, ZIP)</label><input type="file" name="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.odt,.odp,.ods,.zip,.png,.jpg,.jpeg,.webp,.gif">
      <div class="ftp-pick" data-ftp-pick="file" data-ext="pdf,doc,docx,ppt,pptx,xls,xlsx,odt,odp,ods,zip,png,jpg,jpeg,webp,gif"><select class="input" name="file__ftp" aria-label="Soubor nahraný přes FTP"><option value="">— nebo soubor nahraný přes FTP —</option></select><button class="btn btn-ghost btn-sm btn-icon" type="button" data-ftp-reload aria-label="Obnovit seznam" title="Obnovit seznam"><?= icon('refresh', 16) ?></button></div></div>
    <div class="field"><label>nebo adresa ke stažení <span class="hint">(soubor si stáhnu a uložím)</span></label><input name="url" type="url" placeholder="https://…/prirucka.pdf"></div>
    <div class="field"><label>Název</label><input name="title" placeholder="vezme se z názvu souboru"></div>
    <div class="field"><label>Popis</label><input name="description"></div>
    <div class="field mat-cats-field"><label>Druh <span class="hint">(můžete zaškrtnout víc)</span></label><div class="mat-cats"><?php foreach (MATERIAL_CATS as $ck => $cl): ?><label class="check"><input type="checkbox" name="category[]" value="<?= $ck ?>" <?= $ck === 'other' ? 'checked' : '' ?>> <?= e($cl) ?></label><?php endforeach; ?></div></div>
    <button class="btn btn-sun" type="submit"><?= icon('upload', 16) ?>Přidat</button>
  </form>
  <?php if ($otherMats): $og = []; foreach ($otherMats as $om) $og[$om['sname']][] = $om; ?>
    <details class="panel mat-take" style="margin-top:12px"><summary><b><?= icon('copy', 16) ?> Převzít materiál z jiného předmětu</b> <span class="hint">– stejný soubor bude v obou předmětech, úpravy se projeví všude</span></summary>
      <div class="mat-take-list" data-mat-take="<?= $sid ?>">
        <input class="input" type="search" placeholder="Hledat materiál…" data-mat-take-q>
        <?php foreach ($og as $sn => $ms): ?><fieldset><legend><?= e($sn) ?></legend><?php foreach ($ms as $om): ?><label class="check" data-hay="<?= e(mb_strtolower($om['title'] . ' ' . $sn)) ?>"><input type="checkbox" value="<?= (int) $om['id'] ?>"> <?= e($om['title']) ?> <span class="hint"><?= e(strtoupper(pathinfo($om['file'] ?: (string) $om['url'], PATHINFO_EXTENSION))) ?></span></label><?php endforeach; ?></fieldset><?php endforeach; ?>
        <button class="btn btn-sun btn-sm" type="button" data-mat-take-go>Převzít vybrané</button>
      </div>
    </details>
  <?php endif; ?>
  <p class="hint" style="margin-top:14px">Pořadí měníte šipkami ▲▼. Druh přepnete výběrem v řádku. U PDF a obrázků se náhled titulní strany vytvoří sám.</p>
  <?php foreach (MATERIAL_CATS as $ck => $cl): $fs = array_values(array_filter($data['files'], fn($f) => in_array($ck, mat_cats($f), true))); if (!$fs && $ck !== 'other' && count($data['files']) > 0) continue; ?>
    <h3 class="vid-group-h"><?= e($cl) ?> <span class="pill"><?= count($fs) ?></span></h3>
    <div class="list" data-sortable="material" data-subject="<?= $sid ?>">
      <?php if (!$fs): ?><p class="hint vid-empty">Zatím žádný materiál.</p><?php endif; ?>
      <?php foreach ($fs as $f): $ext = strtoupper(pathinfo($f['file'] ?: (string) $f['url'], PATHINFO_EXTENSION)) ?: 'URL'; $href = $f['file'] ? media_url($f['file']) : (string) $f['url']; ?>
        <div class="li" data-id="<?= (int) $f['id'] ?>" <?= !$f['thumb'] && $f['file'] && $ext === 'PDF' ? 'data-pdf-thumb="' . e(media_url($f['file'])) . '"' : '' ?>><span class="handle"><?= icon('drag', 18) ?></span>
          <span class="mat-thumb-s"><?php if ($f['thumb']): ?><img src="<?= e(media_url($f['thumb'])) ?>" alt=""><?php else: ?><span><?= e($ext) ?></span><?php endif; ?></span>
          <span class="li-main"><b data-inline="material/<?= (int) $f['id'] ?>/save" data-field="title"><?= e($f['title']) ?></b><?php if ($f['shared']): ?><span class="pill pill-blue mat-shared" title="Úpravy se projeví ve všech předmětech">převzato z: <?= e((string) $f['home_name']) ?></span><?php elseif ($f['linked']): ?><span class="pill pill-blue mat-shared" title="Úpravy se projeví ve všech předmětech">sdíleno s dalšími předměty (<?= (int) $f['linked'] ?>)</span><?php endif; ?><small><?= $f['file'] ? e((string) $f['orig_name']) . ' · ' . format_bytes((int) $f['size']) : 'jen odkaz – soubor se nepodařilo stáhnout: ' . e(mb_strimwidth((string) $f['url'], 0, 70, '…')) ?></small></span>
          <span class="li-act">
            <details class="mat-cat-pick" data-mat-cat="<?= (int) $f['id'] ?>"><?php $fcn = array_map(fn($c) => MATERIAL_CATS[$c], mat_cats($f)); ?><summary class="cat-sel" title="<?= e(implode(', ', $fcn)) ?>"><?= e($fcn[0]) ?><?= count($fcn) > 1 ? ' +' . (count($fcn) - 1) : '' ?></summary><div class="vis-pop"><?php foreach (MATERIAL_CATS as $ck2 => $cl2): ?><label class="check"><input type="checkbox" value="<?= $ck2 ?>" <?= in_array($ck2, mat_cats($f), true) ? 'checked' : '' ?>> <?= e($cl2) ?></label><?php endforeach; ?><button type="button" class="btn btn-sun btn-sm" data-mat-cat-save>Uložit</button></div></details>
            <a class="btn btn-ghost btn-sm" href="<?= e($href) ?>" target="_blank" rel="noopener">Otevřít</a><button class="btn btn-ghost btn-sm" type="button" data-edit-toggle><?= icon('edit', 16) ?>Upravit</button><?php if ($f['shared']): ?><button class="btn btn-ghost btn-sm btn-icon" data-api="material/<?= (int) $f['id'] ?>/detach" data-body='<?= json_encode(['subject_id' => $sid]) ?>' data-confirm="Odebrat materiál z tohoto předmětu? (V předmětu „<?= e((string) $f['home_name']) ?>“ zůstane.)" data-reload aria-label="Odebrat z předmětu" title="Odebrat z tohoto předmětu" style="color:var(--danger)"><?= icon('x', 16) ?></button><?php else: ?><button class="btn btn-ghost btn-sm btn-icon" data-api="material/<?= (int) $f['id'] ?>/delete" data-confirm="<?= $f['linked'] ? 'Materiál je převzatý i v dalších předmětech – smaže se ze všech. Opravdu smazat?' : 'Smazat materiál?' ?>" data-reload aria-label="Smazat" style="color:var(--danger)"><?= icon('trash', 16) ?></button><?php endif; ?></span>
          <form class="li-edit" data-form="material/<?= (int) $f['id'] ?>/save" data-reload enctype="multipart/form-data" hidden>
            <input type="hidden" name="subject_id" value="<?= $sid ?>">
            <div class="field"><label>Název</label><input name="title" value="<?= e($f['title']) ?>" required></div>
            <div class="field"><label>Popis</label><textarea name="description" rows="2" class="input"><?= e((string) $f['description']) ?></textarea></div>
            <div class="field mat-cats-field"><label>Druh <span class="hint">(můžete zaškrtnout víc)</span></label><input type="hidden" name="category" value=""><div class="mat-cats"><?php $fc = mat_cats($f); foreach (MATERIAL_CATS as $ck => $cl): ?><label class="check"><input type="checkbox" name="category[]" value="<?= $ck ?>" <?= in_array($ck, $fc, true) ? 'checked' : '' ?>> <?= e($cl) ?></label><?php endforeach; ?></div></div>
            <div class="multi-row">
              <div class="field" style="flex:1"><label>Vyměnit soubor <span class="hint">(nepovinné)</span></label><input type="file" name="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.odt,.odp,.ods,.zip,.png,.jpg,.jpeg,.webp,.gif"></div>
              <div class="field" style="flex:1"><label>nebo stáhnout z adresy</label><input name="url" type="url" placeholder="https://…" value="<?= $f['file'] ? '' : e((string) $f['url']) ?>"></div>
            </div>
            <?php if (!$f['file'] && $f['url']): ?><p class="hint" style="margin:0">Soubor se zatím nepodařilo stáhnout – uložením se zkusí znovu, nebo ho nahrajte ručně.</p><?php endif; ?>
            <div class="btnrow"><button class="btn btn-sun btn-sm" type="submit">Uložit změny</button><button class="btn btn-ghost btn-sm" type="button" data-edit-toggle>Zrušit</button></div>
          </form></div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>

<?php elseif ($tab === 'videos'): ?>
  <form class="panel form-inline" data-form="video/save" data-reload enctype="multipart/form-data">
    <input type="hidden" name="subject_id" value="<?= $sid ?>">
    <div class="field"><label>Odkaz na YouTube / Vimeo</label><input name="url" placeholder="https://www.youtube.com/watch?v=…"></div>
    <div class="field"><label>nebo nahrát MP4</label><input type="file" name="file" accept="video/mp4,video/webm">
      <div class="ftp-pick" data-ftp-pick="file" data-ext="mp4,webm"><select class="input" name="file__ftp" aria-label="Video nahrané přes FTP"><option value="">— nebo video nahrané přes FTP —</option></select><button class="btn btn-ghost btn-sm btn-icon" type="button" data-ftp-reload aria-label="Obnovit seznam" title="Obnovit seznam"><?= icon('refresh', 16) ?></button></div></div>
    <div class="field"><label>Název</label><input name="title" required></div>
    <div class="field"><label>Popis</label><input name="description"></div>
    <div class="field"><label>Druh</label><select name="category"><?php foreach (VIDEO_CATS as $ck => $cl): ?><option value="<?= $ck ?>"><?= e($cl) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-sun" type="submit"><?= icon('plus', 16) ?>Přidat video</button>
  </form>
  <p class="hint" style="margin-top:14px">Pořadí měníte šipkami ▲▼ (nebo přetažením za úchyt). Druh videa přepnete výběrem v řádku – video se přesune do jiné skupiny.</p>
  <?php foreach (VIDEO_CATS as $ck => $cl): $vs = array_values(array_filter($data['videos'], fn($v) => ($v['category'] ?? 'other') === $ck || ($ck === 'other' && !isset(VIDEO_CATS[$v['category'] ?? '']))));  ?>
    <h3 class="vid-group-h"><?= e($cl) ?> <span class="pill"><?= count($vs) ?></span></h3>
    <div class="list" data-sortable="video">
      <?php foreach ($vs as $v): $pl = video_player($v['provider'], $v['ref']); ?>
        <div class="li" data-id="<?= (int) $v['id'] ?>"><span class="handle"><?= icon('drag', 18) ?></span>
          <span class="thumb-s"><?php if ($pl['thumb']): ?><img src="<?= e($pl['thumb']) ?>" alt="" onerror="this.remove()"><?php else: ?><?= icon('video', 22) ?><?php endif; ?></span>
          <span class="li-main"><b data-inline="video/<?= (int) $v['id'] ?>/save" data-field="title"><?= e($v['title']) ?></b><small><?= e($v['provider']) ?> · <?= e(mb_strimwidth($v['ref'], 0, 60, '…')) ?></small></span>
          <span class="li-act"><?php partial('admin/_vis', ['kind' => 'video', 'item' => $v, 'sid' => $sid]); ?>
            <select class="cat-sel" data-video-cat="<?= (int) $v['id'] ?>" aria-label="Druh videa"><?php foreach (VIDEO_CATS as $ck2 => $cl2): ?><option value="<?= $ck2 ?>" <?= $ck2 === $ck ? 'selected' : '' ?>><?= e($cl2) ?></option><?php endforeach; ?></select>
            <button class="btn btn-ghost btn-sm" type="button" data-edit-toggle><?= icon('edit', 16) ?>Upravit</button><button class="btn btn-ghost btn-sm btn-icon" data-api="video/<?= (int) $v['id'] ?>/delete" data-confirm="Smazat video?" data-reload aria-label="Smazat" style="color:var(--danger)"><?= icon('trash', 16) ?></button></span>
          <form class="li-edit" data-form="video/<?= (int) $v['id'] ?>/save" data-reload enctype="multipart/form-data" hidden>
            <input type="hidden" name="subject_id" value="<?= $sid ?>">
            <div class="field"><label>Název</label><input name="title" value="<?= e($v['title']) ?>" required></div>
            <div class="field"><label>Popis</label><textarea name="description" rows="2" class="input"><?= e((string) $v['description']) ?></textarea></div>
            <div class="multi-row">
              <div class="field" style="flex:1"><label>Odkaz na video</label><input name="url" type="url" value="<?= $v['provider'] !== 'file' ? e($v['ref']) : '' ?>" placeholder="https://www.youtube.com/watch?v=…"></div>
              <div class="field" style="flex:1"><label>nebo nahrát nový soubor MP4</label><input type="file" name="file" accept="video/mp4,video/webm"></div>
            </div>
            <div class="btnrow"><button class="btn btn-sun btn-sm" type="submit">Uložit změny</button><button class="btn btn-ghost btn-sm" type="button" data-edit-toggle>Zrušit</button></div>
          </form></div>
      <?php endforeach; ?>
      <?php if (!$vs): ?><p class="hint vid-empty">Zatím žádné video.</p><?php endif; ?>
    </div>
  <?php endforeach; ?>

<?php elseif ($tab === 'links'): $dlLinks = array_filter($data['links'], fn($l) => link_is_download($l['url'])); ?>
  <form class="panel form-inline" data-form="link/save" data-json data-reload>
    <input type="hidden" name="subject_id" value="<?= $sid ?>">
    <div class="field"><label>Adresa webové stránky</label><input name="url" type="url" required placeholder="https://"></div>
    <div class="field"><label>Název</label><input name="title"></div>
    <div class="field"><label>Popis</label><input name="description"></div>
    <button class="btn btn-sun" type="submit"><?= icon('plus', 16) ?>Přidat odkaz</button>
  </form>
  <p class="hint" style="margin-top:10px">Odkazy jsou jen na webové stránky. Když vložíte adresu souboru (PDF, Word…), soubor se stáhne a uloží do <a href="<?= url("admin/predmet/$sid/obsah?tab=files") ?>">Materiálů</a>.</p>
  <?php if ($dlLinks): ?><div class="alert alert-warn" style="margin-top:12px;display:flex;gap:12px;align-items:center;flex-wrap:wrap"><span><?= count($dlLinks) ?> <?= cz_plural(count($dlLinks), 'odkaz vede', 'odkazy vedou', 'odkazů vede') ?> na soubor ke stažení – patří spíš do Materiálů.</span><button class="btn btn-sun btn-sm" type="button" data-links-move="<?= $sid ?>">Přesunout do Materiálů (soubory stáhnu)</button></div><?php endif; ?>
  <div class="list" data-sortable="link" style="margin-top:16px">
    <?php if (!$data['links']): ?><p class="hint vid-empty">Zatím žádný odkaz.</p><?php endif; ?>
    <?php foreach ($data['links'] as $l): ?>
      <div class="li" data-id="<?= (int) $l['id'] ?>"><span class="handle"><?= icon('drag', 18) ?></span><span class="row-ic pill-blue" style="width:40px;height:40px"><?= icon('link', 18) ?></span>
        <span class="li-main"><b data-inline="link/<?= (int) $l['id'] ?>/save" data-field="title"><?= e($l['title']) ?></b><small><a href="<?= e($l['url']) ?>" target="_blank" rel="noopener"><?= e($l['url']) ?></a><?= $l['description'] ? ' · ' . e($l['description']) : '' ?></small></span>
        <span class="li-act"><button class="btn btn-ghost btn-sm" type="button" data-edit-toggle><?= icon('edit', 16) ?>Upravit</button><button class="btn btn-ghost btn-sm btn-icon" data-api="link/<?= (int) $l['id'] ?>/delete" data-confirm="Smazat odkaz?" data-reload aria-label="Smazat" style="color:var(--danger)"><?= icon('trash', 16) ?></button></span>
        <form class="li-edit" data-form="link/<?= (int) $l['id'] ?>/save" data-json data-reload hidden>
          <input type="hidden" name="subject_id" value="<?= $sid ?>">
          <div class="field"><label>Adresa</label><input name="url" type="url" value="<?= e($l['url']) ?>" required></div>
          <div class="field"><label>Název</label><input name="title" value="<?= e($l['title']) ?>"></div>
          <div class="field"><label>Popis</label><textarea name="description" rows="2" class="input"><?= e((string) $l['description']) ?></textarea></div>
          <div class="btnrow"><button class="btn btn-sun btn-sm" type="submit">Uložit změny</button><button class="btn btn-ghost btn-sm" type="button" data-edit-toggle>Zrušit</button></div>
        </form></div>
    <?php endforeach; ?>
  </div>

<?php elseif ($tab === 'keys'): ?>
  <div class="adm-grid">
    <form class="panel" data-form="keyword/save" data-json data-reload>
      <h3>Nový pojem</h3><input type="hidden" name="subject_id" value="<?= $sid ?>">
      <div class="field"><label>Pojem</label><input name="term" required></div>
      <div class="field"><label>Vysvětlení</label><textarea name="definition" rows="3"></textarea></div>
      <button class="btn btn-sun" type="submit">Přidat</button>
    </form>
    <form class="panel" data-form="keyword/bulk" data-json data-reload>
      <h3>Hromadné vložení</h3><input type="hidden" name="subject_id" value="<?= $sid ?>">
      <p class="hint">Jeden pojem na řádek: <code>pojem – vysvětlení</code> (nebo zkopírujte dva sloupce z Excelu).</p>
      <textarea name="text" rows="5" class="input"></textarea>
      <button class="btn btn-ghost" type="submit">Vložit</button>
    </form>
    <section class="panel" data-ai-keywords data-subject="<?= $sid ?>">
      <h3><?= icon('sparkle', 18) ?>Návrh pomocí AI</h3>
      <p class="hint">AI projde text všech prezentací předmětu a navrhne pojmy s vysvětlením. Vyberete, které chcete přidat.</p>
      <button class="btn btn-soft" type="button" data-go>Navrhnout 15 pojmů</button>
      <div data-out></div>
    </section>
  </div>
  <div class="list" style="margin-top:16px">
    <?php foreach ($data['keys'] as $k): ?>
      <div class="li"><span class="li-main"><b data-inline="keyword/<?= (int) $k['id'] ?>/save" data-field="term" data-extra='<?= e(json_encode(['definition' => $k['definition']])) ?>'><?= e($k['term']) ?></b><small data-inline="keyword/<?= (int) $k['id'] ?>/save" data-field="definition" data-extra='<?= e(json_encode(['term' => $k['term']])) ?>'><?= e((string) $k['definition']) ?: '<i>bez vysvětlení – klikněte a doplňte</i>' ?></small></span>
        <span class="li-act"><button class="btn btn-ghost btn-sm" type="button" data-edit-toggle><?= icon('edit', 16) ?>Upravit</button><button class="btn btn-ghost btn-sm btn-icon" data-api="keyword/<?= (int) $k['id'] ?>/delete" data-confirm="Smazat pojem?" data-reload aria-label="Smazat" style="color:var(--danger)"><?= icon('trash', 16) ?></button></span>
        <form class="li-edit" data-form="keyword/<?= (int) $k['id'] ?>/save" data-json data-reload hidden>
          <div class="field"><label>Pojem</label><input name="term" value="<?= e($k['term']) ?>" required></div>
          <div class="field"><label>Vysvětlení</label><textarea name="definition" rows="3" class="input"><?= e((string) $k['definition']) ?></textarea></div>
          <div class="btnrow"><button class="btn btn-sun btn-sm" type="submit">Uložit změny</button><button class="btn btn-ghost btn-sm" type="button" data-edit-toggle>Zrušit</button></div>
        </form></div>
    <?php endforeach; ?>
  </div>

<?php elseif ($tab === 'maps'): ?>
  <div class="adm-grid">
    <form class="panel" data-form="map/create" data-json data-go-to="admin/mapa/">
      <h3>Nová pojmová mapa</h3><input type="hidden" name="subject_id" value="<?= $sid ?>">
      <div class="field"><label>Název</label><input name="title" required></div>
      <button class="btn btn-sun" type="submit">Vytvořit a otevřít editor</button>
    </form>
    <form class="panel" data-form="map/import" data-go-to="admin/mapa/" enctype="multipart/form-data">
      <h3>Import z OrgPadu</h3><input type="hidden" name="subject_id" value="<?= $sid ?>">
      <p class="hint">V OrgPadu otevřete OrgStránku a zvolte <b>Export › JSON Canvas</b>. Stažený soubor nahrajte sem – vznikne z něj vlastní interaktivní mapa. Když mapa obsahuje videa, PDF nebo odkazy, hned nabídnu jejich převzetí do předmětu.</p>
      <div class="field"><label>Soubor .canvas / .json</label><input type="file" name="file" accept=".canvas,.json,application/json" required></div>
      <div class="field"><label>Název (nepovinné)</label><input name="title"></div>
      <button class="btn btn-ghost" type="submit"><?= icon('upload', 16) ?>Importovat</button>
    </form>
  </div>
  <p style="margin:14px 0 0"><a class="btn btn-ghost btn-sm" href="<?= url('admin/mapy?do=' . $sid) ?>">📚 Vložit mapu z databanky…</a> <span class="hint">Všechny mapy na jednom místě, s duplikováním a kopírováním mezi předměty: <a href="<?= url('admin/mapy') ?>">Pojmové mapy</a>.</span></p>
  <div class="list" style="margin-top:16px">
    <?php foreach ($data['maps'] as $m): ?>
      <div class="li"><span class="row-ic pill-blue" style="width:40px;height:40px"><?= icon('map', 18) ?></span><span class="li-main"><b><?= e($m['title']) ?></b><small><?= $m['source'] === 'orgpad' ? 'importováno z OrgPadu' : 'vlastní mapa' ?></small></span>
        <span class="li-act"><a class="btn btn-sm" href="<?= url('admin/mapa/' . $m['id']) ?>"><?= icon('edit', 16) ?>Upravit</a><a class="btn btn-ghost btn-sm btn-icon" href="<?= url('p/' . $s['slug'] . '/mapa/' . $m['id']) ?>" target="_blank" aria-label="Zobrazit"><?= icon('eye', 16) ?></a><button class="btn btn-ghost btn-sm btn-icon" data-api="map/<?= (int) $m['id'] ?>/delete" data-confirm="Smazat mapu?" data-reload aria-label="Smazat" style="color:var(--danger)"><?= icon('trash', 16) ?></button></span></div>
    <?php endforeach; ?>
  </div>

<?php elseif ($tab === 'tests'): ?>
  <form class="panel form-inline" data-form="test/create" data-json data-go-to="admin/test/">
    <input type="hidden" name="subject_id" value="<?= $sid ?>">
    <div class="field"><label>Název testu</label><input name="title" required placeholder="např. Test 1: Základní pojmy"></div>
    <button class="btn btn-sun" type="submit"><?= icon('plus', 16) ?>Vytvořit test</button>
  </form>
  <div class="list" style="margin-top:16px">
    <?php foreach ($data['tests'] as $t): ?>
      <div class="li"><span class="row-ic pill-mint" style="width:40px;height:40px"><?= icon('check', 18) ?></span><span class="li-main"><b><?= e($t['title']) ?></b><small><?= (int) $t['nq'] ?> otázek</small></span>
        <span class="li-act"><a class="btn btn-sm" href="<?= url('admin/test/' . $t['id']) ?>"><?= icon('edit', 16) ?>Upravit</a><button class="btn btn-ghost btn-sm btn-icon" data-api="test/<?= (int) $t['id'] ?>/delete" data-confirm="Smazat test?" data-reload aria-label="Smazat" style="color:var(--danger)"><?= icon('trash', 16) ?></button></span></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($tab === 'board'): ?>
  <?php if (!in_array('board', explode(',', (string) $s['sections']), true)): ?><div class="alert alert-warn" style="margin-bottom:14px">Záložka <b>Nástěnka</b> je u předmětu vypnutá – studenti ji nevidí. Zapnete ji tlačítkem „↕ Pořadí menu“ výše.</div><?php endif; ?>
  <form class="note-form note note-yellow" data-note-form>
    <h3 class="note-form-h" data-form-h>Nový lísteček</h3>
    <input type="hidden" name="id" value="">
    <input class="input" name="title" maxlength="200" placeholder="Nadpis – např. Doporučuji přečíst">
    <textarea class="input" name="body" rows="4" maxlength="4000" placeholder="Text lístečku (odrážky „- “, **tučně**, odkazy fungují)"></textarea>
    <input class="input" name="url" maxlength="1000" placeholder="Odkaz na článek, video… (nepovinné)">
    <div class="note-colors" role="radiogroup" aria-label="Barva lístečku">
      <?php foreach (['yellow' => 'žlutá', 'pink' => 'růžová', 'blue' => 'modrá', 'green' => 'zelená', 'purple' => 'fialová', 'orange' => 'oranžová'] as $c => $cl): ?><label class="note-sw note-<?= $c ?>" title="<?= $cl ?>"><input type="radio" name="color" value="<?= $c ?>" <?= $c === 'yellow' ? 'checked' : '' ?>><span class="sr-only"><?= $cl ?></span></label><?php endforeach; ?>
      <label class="check" style="margin-left:auto"><input type="checkbox" name="pinned"> 📌 Připnout nahoru</label>
    </div>
    <div class="note-form-foot"><button type="button" class="btn btn-ghost btn-sm" data-cancel hidden>Zrušit úpravy</button><button class="btn btn-sun" type="submit" data-submit>Přidat na nástěnku</button></div>
  </form>
  <?php if ($data['board']): ?><?php partial('_board', ['notes' => $data['board'], 'admin' => true]); ?><?php else: ?><p class="hint" style="margin-top:14px">Nástěnka je zatím prázdná. Studenti ji uvidí, jakmile přidáte první lísteček.</p><?php endif; ?>
  <script>window.BOARD_SID = <?= $sid ?>;</script>
  <script src="<?= asset('js/subject-board.js') ?>" defer></script>
<?php endif; ?>

<?php if ($tab === 'rating'): $rtOn = in_array('rating', explode(',', (string) $s['sections']), true); ?>
  <?php if (!$rtOn): ?><div class="alert alert-warn" style="margin-bottom:14px">Sekce <b>Hodnocení předmětu</b> je u předmětu vypnutá – studenti ji nevidí. Zapnete ji v <a href="<?= url('admin/predmet/' . $sid) ?>">údajích předmětu</a> (Sekce).</div><?php endif; ?>
  <div class="crt-admin" data-crt-admin="<?= $sid ?>" data-name="<?= e($s['name']) ?>">
    <div class="crt-sum" data-sum><p class="hint">Načítám…</p></div>
    <div class="crt-tools">
      <div class="seg" data-filter><button type="button" data-f="all" aria-pressed="true">Všechna</button><button type="button" data-f="text">S komentářem</button><button type="button" data-f="hidden">Skrytá</button></div>
      <button class="btn btn-ghost btn-sm" type="button" data-csv>⬇ Export CSV</button>
      <button class="btn btn-ghost btn-sm" type="button" data-clear style="color:var(--danger)">Smazat všechna hodnocení</button>
    </div>
    <div data-list></div>
    <p class="hint" style="margin-top:14px">Studenti hodnotí anonymně v záložce <b>Hodnocení předmětu</b> (1–10 hvězdiček, co se líbilo, co zlepšit). Každý student má jedno hodnocení, které může později změnit. Skryté hodnocení se nezapočítává do průměru. Před novým během předmětu můžete stará hodnocení exportovat a smazat.</p>
  </div>
  <script src="<?= asset('js/subject-rating.js') ?>" defer></script>
<?php endif; ?>

<?php if ($tab === 'qa'): $qaOn = in_array('qa', explode(',', (string) $s['sections']), true); ?>
  <?php if (!$qaOn): ?><div class="alert alert-warn" style="margin-bottom:14px">Sekce <b>Otázky a odpovědi</b> je u předmětu vypnutá – studenti ji nevidí. Zapnete ji v <a href="<?= url('admin/predmet/' . $sid) ?>">údajích předmětu</a> (Sekce).</div><?php endif; ?>
  <div class="cqa-admin" data-cqa-admin="<?= $sid ?>">
    <div class="cqa-stats" data-stats></div>
    <div class="cqa-filter seg" role="tablist" data-filter>
      <button type="button" data-f="new" aria-pressed="true">Čekají na odpověď</button>
      <button type="button" data-f="answered">Zodpovězené</button>
      <button type="button" data-f="pinned">Trvale v kurzu</button>
      <button type="button" data-f="hidden">Zamítnuté</button>
      <button type="button" data-f="all">Vše</button>
    </div>
    <div data-list><p class="hint">Načítám…</p></div>
    <p class="hint" style="margin-top:16px">Studenti se ptají v záložce <b>Otázky a odpovědi</b> u předmětu a otázky podporují 👍. Otázku zodpovíte textem; zaškrtnutím <b>Trvale ponechat v kurzu</b> ji uvidí všichni studenti i v dalších letech. Zodpovězenou otázku bez zaškrtnutí uvidí jen její autor.</p>
  </div>
  <script src="<?= asset('js/subject-qa.js') ?>" defer></script>
<?php endif; ?>

<?php if ($tab === 'teams'): $tev = Teams::events($s); $tlink = abs_url('p/' . $s['slug']) . (($tk = Access::linkKey($s)) ? '?k=' . $tk : ''); $tsent = (int) Db::val('SELECT COUNT(*) FROM teams_sent WHERE subject_id = ?', [$sid]); ?>
  <div class="teams-grid">
    <?php $tHooks = Teams::hooks($s); $otherT = array_values(array_filter(Db::all('SELECT id, name, teams_webhook FROM subjects WHERE id <> ? ORDER BY sort, name', [$sid]), fn($x) => Teams::enabled($x))); $notice = ($s['notice_until'] ?? null) && strtotime($s['notice_until']) > time() ? json_decode((string) $s['notice'], true) : null; ?>
    <section class="panel teams-msg" data-tmsg="<?= $sid ?>">
      <h3>✉️ Zpráva studentům</h3>
      <p class="hint">Například zrušená výuka nebo změna místnosti. Odejde hned do Teams a může se zobrazit i nahoře na stránce předmětu.</p>
      <div class="tmsg-presets">
        <button class="btn btn-ghost btn-sm" type="button" data-preset="cancel">❌ Dnešní výuka se ruší</button>
        <button class="btn btn-ghost btn-sm" type="button" data-preset="online">💻 Výuka bude online</button>
        <button class="btn btn-ghost btn-sm" type="button" data-preset="room">🚪 Změna místnosti</button>
        <button class="btn btn-ghost btn-sm" type="button" data-preset="remind">⏰ Připomínka</button>
      </div>
      <div class="field"><label for="tm-title">Nadpis</label><input class="input" id="tm-title" data-tm-title maxlength="200" placeholder="Dnešní výuka se ruší"></div>
      <div class="field"><label for="tm-text">Text</label><textarea class="input" id="tm-text" rows="3" data-tm-text maxlength="3000" placeholder="Dnešní seminář (út 3. 11.) se ze zdravotních důvodů ruší. Náhradní termín upřesním."></textarea></div>
      <label class="check"><input type="checkbox" data-tm-urgent> <span><b>Důležité</b> <span class="hint">– v Teams výrazně červeně</span></span></label>
      <div class="tmsg-where">
        <?php if ($tHooks): ?>
          <label class="check"><input type="checkbox" data-tm-teams checked> <span><b>Poslat do Teams</b></span></label>
          <?php if (count($tHooks) > 1): ?><div class="tmsg-hooks" data-tm-hooks><?php foreach ($tHooks as $hi => $h): ?><label class="check"><input type="checkbox" value="<?= $hi ?>" checked> <?= e($h['name']) ?></label><?php endforeach; ?></div><?php endif; ?>
        <?php else: ?>
          <p class="hint">Teams zatím není nastavený (níže) – zprávu můžete zveřejnit aspoň na stránce předmětu.</p>
        <?php endif; ?>
        <div class="field tmsg-notice"><label for="tm-notice">Oznámení na stránce předmětu</label>
          <select class="input" id="tm-notice" data-tm-notice><option value="">nezobrazovat</option><option value="today" selected>do konce dneška</option><option value="tomorrow">do konce zítřka</option><option value="week">týden</option></select></div>
        <?php if ($otherT): ?>
          <details class="tmsg-also"><summary>Poslat i do dalších předmětů (<?= count($otherT) ?>)</summary><div data-tm-also><?php foreach ($otherT as $o): ?><label class="check"><input type="checkbox" value="<?= (int) $o['id'] ?>"> <?= e($o['name']) ?></label><?php endforeach; ?></div></details>
        <?php endif; ?>
      </div>
      <div class="btnrow"><button class="btn btn-sun" type="button" data-tm-send>Odeslat zprávu</button>
        <?php if ($notice): ?><span class="hint">Na stránce předmětu teď visí: <b><?= e($notice['title'] ?: mb_strimwidth((string) $notice['text'], 0, 60, '…')) ?></b> (do <?= e(date('j. n. H:i', strtotime($s['notice_until']))) ?>)</span> <button class="btn btn-ghost btn-sm" type="button" data-api="subject/<?= $sid ?>/notice-off" data-reload>Stáhnout oznámení</button><?php endif; ?>
      </div>
    </section>
    <?php if (Teams::enabled($s)): $pend = Teams::pending($s); ?>
    <section class="panel teams-manual">
      <h3>📣 Oznámit v Teams <?= $pend ? '<span class="pill pill-sun">' . count($pend) . ' ' . cz_plural(count($pend), 'novinka', 'novinky', 'novinek') . '</span>' : '' ?></h3>
      <p class="hint">Novinky, které studenti vidí a ještě nebyly oznámeny. Zaškrtněte, co poslat – odejde jedna zpráva se seznamem a odkazy.</p>
      <?php if ($pend): ?>
        <div class="teams-pend"><?php foreach ($pend as [$pk, $pid, $pt]): ?><label class="check"><input type="checkbox" value="<?= $pk . ':' . $pid ?>" data-teams-item checked> <span class="pill"><?= e(Teams::KIND_LBL[$pk]) ?></span> <?= e($pt) ?></label><?php endforeach; ?></div>
      <?php else: ?><p class="hint" style="color:var(--ok)">✓ Všechno, co studenti vidí, už bylo oznámeno.</p><?php endif; ?>
      <div class="field"><label>Vzkaz studentům <span class="hint">(nepovinné)</span></label><textarea class="input" rows="3" data-teams-msg placeholder="Např. Přidal jsem prezentaci k příští přednášce – projděte si ji prosím do čtvrtka."></textarea></div>
      <div class="btnrow"><button class="btn btn-sun" type="button" data-teams-send data-sid="<?= $sid ?>">Odeslat do Teams</button><?php if ($pend): ?><button class="btn btn-ghost btn-sm" type="button" data-teams-skip title="Vybrané už neukazovat jako novinky – nic se neodešle">Neoznamovat vybrané</button><?php endif; ?></div>
    </section>
    <?php endif; ?>
    <section class="panel">
      <h3><?= icon('chat', 18) ?>Upozornění do kanálu týmu <?= Teams::enabled($s) ? '<span class="pill pill-mint">zapnuto</span>' : '<span class="pill">vypnuto</span>' ?></h3>
      <p class="hint">Novinky (lekce, prezentace, videa, materiály) oznámíte ručně, až budete mít hotovo – nebo zapněte automatické oznamování. Co studenti vidí už při zapnutí, se jako novinka nepočítá.</p>
      <ol class="teams-steps">
        <li>V Teams vlevo na liště klikněte na <b>⋯</b> a otevřete aplikaci <b>Pracovní postupy</b> (Workflows).</li>
        <li>Záložka <b>Šablony</b> → vyhledejte <b>webhook</b> → šablona <b>„Send webhook alerts to a channel“</b>.</li>
        <li>Vyberte tým a kanál a dejte <b>Přidat pracovní postup</b>.</li>
        <li>Zkopírujte adresu, kterou Teams nabídne, a vložte ji sem. Pro další kanál nebo tým postup zopakujte a adresu dejte na nový řádek.</li>
      </ol>
      <form data-teams-form="<?= $sid ?>">
        <div class="field"><label>Adresy webhooků <span class="hint">– jeden kanál na řádek, volitelně s názvem: <code>Název | https://…</code></span></label><textarea class="input teams-hooks" name="webhook" rows="<?= max(2, count(Teams::hooks($s)) + 1) ?>" placeholder="Obecné – KMK1@ | https://….powerplatform.com/…&#10;Obecné – MK1@ | https://….powerplatform.com/…" spellcheck="false"><?= e((string) ($s['teams_webhook'] ?? '')) ?></textarea>
          <?php if (count(Teams::hooks($s)) > 1): ?><p class="hint">Zprávy chodí do <?= count(Teams::hooks($s)) ?> kanálů: <?= e(implode(', ', array_column(Teams::hooks($s), 'name'))) ?>.</p><?php endif; ?></div>
        <label class="check" style="margin:4px 0 10px"><input type="checkbox" name="auto" <?= Teams::auto($s) ? 'checked' : '' ?> data-teams-auto> <span><b>Oznamovat automaticky</b> <span class="hint">– jinak jen ručně v části „Oznámit v Teams“, až budete mít hotovo</span></span></label>
        <div class="field" data-teams-ev <?= Teams::auto($s) ? '' : 'hidden' ?>><label>Co oznamovat automaticky</label><div class="mat-cats"><?php foreach (Teams::EVENTS as $ek => $el): ?><label class="check"><input type="checkbox" name="events" value="<?= $ek ?>" <?= in_array($ek, $tev, true) ? 'checked' : '' ?>> <?= e($el) ?><?= $ek === 'chat' ? ' <span class="hint">(text otázky se zobrazí v Teams)</span>' : '' ?></label><?php endforeach; ?></div></div>
        <div class="btnrow"><button class="btn btn-sun" type="submit">Uložit</button><button class="btn btn-soft" type="button" data-teams-test>Poslat zkušební zprávu</button><?php if (Teams::enabled($s)): ?><button class="btn btn-ghost" type="button" data-teams-off style="color:var(--danger)">Vypnout</button><?php endif; ?><span class="hint" data-teams-state><?= $tsent ? 'Oznámeno nebo přeskočeno: ' . $tsent . ' položek.' : '' ?></span></div>
      </form>
    </section>
    <section class="panel">
      <h3><?= icon('link', 18) ?>Předmět jako záložka v týmu</h3>
      <p class="hint">Studenti uvidí prezentace, materiály a videa přímo v Teams.</p>
      <div class="field"><label>Adresa pro záložku</label><div class="copy-row"><input readonly value="<?= e($tlink) ?>" data-teams-link><button class="btn btn-sun btn-sm" type="button" data-copy-link>Kopírovat</button></div>
        <?php if (Access::isLocked($s)): ?><p class="hint"><?= $tk ? 'Odkaz obsahuje klíč, takže studenti nemusí v Teams zadávat kód. Platí jako aktuální kód předmětu – když kód změníte (nový akademický rok), vložte do záložky nový odkaz.' : '<b style="color:var(--danger)">Předmět je chráněný kódem, ale žádný kód teď neplatí.</b> Nejdřív ho nastavte v Údajích předmětu.' ?></p><?php endif; ?></div>
      <ol class="teams-steps">
        <li>V kanálu týmu klikněte nahoře na <b>+</b> (Přidat kartu).</li>
        <li>Vyberte <b>Web</b> (Website).</li>
        <li>Název třeba „<?= e($s['name']) ?>“, adresu vložte z pole výše a uložte.</li>
      </ol>
      <p class="hint">Funguje v aplikaci Teams i v prohlížeči. Studenti zůstávají anonymní – přezdívky v chatu fungují jako na webu.</p>
    </section>
  </div>
<?php endif; ?>
<?php if ($tab === 'welcome'): $tch = teacher(); ?>
  <div class="adm-grid syl-grid">
    <section class="panel le-welcome">
      <h3><?= icon('chat', 18) ?>Úvodní slovo k předmětu</h3>
      <p class="hint">Studenti ho uvidí nahoře na stránce předmětu s vaší fotkou – i když předmět nemá lekce. Formátování: <code>**tučně**</code>, <code>- odrážka</code>, odkaz <code>[text](https://…)</code>.</p>
      <div class="lw-row"><img class="lw-photo" src="<?= e(media_url($tch['avatar'])) ?>" alt=""><textarea class="input" rows="9" data-subject-welcome="<?= $sid ?>" placeholder="Milé studentky, milí studenti, vítejte v kurzu … Najdete tu prezentace s výkladem, materiály ke stažení a videa. …"><?= e((string) ($s['welcome'] ?? '')) ?></textarea></div>
      <div class="btnrow"><button class="btn btn-sun" type="button" data-sw-save>Uložit úvodní slovo</button><button class="btn btn-soft" type="button" data-sw-ai <?= Ai::openaiKey() ? '' : 'disabled title="Chybí klíč OpenAI v konfiguraci"' ?>><?= icon('sparkle', 16) ?>Navrhnout AI</button><span class="hint" data-sw-state></span></div>
      <details class="ai-instr"><summary><?= icon('sparkle', 14) ?>Zadání pro AI <span class="hint">· nepovinné</span></summary><textarea class="input" rows="2" data-sw-instr placeholder="Např. zmiň, že materiály jsou hlavně pro budoucí učitele; pozvi do chatu"></textarea><p class="hint">AI vychází z obsahu předmětu (prezentace, materiály, videa).</p></details>
    </section>
    <section class="panel">
      <h3>Náhled pro studenty</h3>
      <div class="sw-prev"><img class="lw-photo" src="<?= e(media_url($tch['avatar'])) ?>" alt=""><div><b>Úvodní slovo</b><div class="prose" data-sw-preview><?= simple_md((string) ($s['welcome'] ?? '')) ?: '<p class="hint">Zatím prázdné – na webu se nezobrazí.</p>' ?></div><p class="hint"><?= e($tch['title']) ?></p></div></div>
    </section>
  </div>
<?php endif; ?>
<?php if ($tab === 'pres'): ?><script src="<?= asset('js/slide-render.js') ?>" defer></script><?php elseif ($tab === 'syllabus'): ?>
  <div class="adm-grid syl-grid">
    <section class="panel">
      <h3>Sylabus předmětu</h3>
      <p class="hint">Pište běžný text. Formátování: <code># Nadpis</code>, <code>- odrážka</code>, <code>1. číslovaný bod</code>, <code>**tučně**</code>, odkaz <code>[text](https://…)</code>. Náhled vpravo se mění průběžně.</p>
      <textarea class="input syl-text" rows="18" data-syllabus="<?= $sid ?>" placeholder="# Cíle předmětu&#10;Student se seznámí s …&#10;&#10;# Témata&#10;1. Úvod do mediální výchovy&#10;2. Veřejnoprávní a komerční média&#10;&#10;# Podmínky absolvování&#10;- aktivní účast&#10;- seminární práce&#10;&#10;# Literatura&#10;- Kopecký, K. …"><?= e((string) ($s['syllabus'] ?? '')) ?></textarea>
      <div class="btnrow"><button class="btn btn-sun" type="button" data-syllabus-save>Uložit sylabus</button><button class="btn btn-soft" type="button" data-syllabus-ai <?= Ai::openaiKey() ? '' : 'disabled title="Chybí klíč OpenAI v konfiguraci"' ?>><?= icon('sparkle', 16) ?>Navrhnout sylabus AI</button><span class="hint" data-syllabus-state></span></div>
      <details class="ai-instr"><summary><?= icon('sparkle', 14) ?>Zadání pro AI <span class="hint">· nepovinné</span></summary>
        <textarea class="input" rows="3" data-syllabus-instr placeholder="Např. Témata seskup do 3 bloků. Na konec přidej: zakončení zápočtem."></textarea>
        <p class="hint">AI napíše stručný přehled – krátký úvod a seznam témat podle prezentací. Chcete-li něco navíc (podmínky, literaturu…), napište to sem.</p>
      </details>
    </section>
    <section class="panel">
      <h3>Náhled pro studenty</h3>
      <div class="prose" data-syllabus-preview><?= simple_md((string) ($s['syllabus'] ?? '')) ?: '<p class="hint">Zatím prázdné.</p>' ?></div>
    </section>
  </div>

<?php elseif ($tab === 'outcomes'): $targets = outcome_targets($s); $topics = array_values(array_unique(array_filter(array_column($data['outcomes'], 'topic')))); ?>
  <div class="adm-grid">
    <form class="panel" data-form="outcome/save" data-json data-reload>
      <h3>Nová dovednost</h3><input type="hidden" name="subject_id" value="<?= $sid ?>">
      <div class="field"><label>Co by měl/a student umět</label><input name="text" required placeholder="např. Vyjmenovat veřejnoprávní média v ČR"></div>
      <div class="field"><label>Téma <span class="hint">(spojí dovednosti do skupiny, nepovinné)</span></label><input name="topic" list="oc-topics" placeholder="např. Mediální systém"><datalist id="oc-topics"><?php foreach ($topics as $tp): ?><option value="<?= e($tp) ?>"><?php endforeach; ?></datalist></div>
      <div class="field"><label>Kde to najde <span class="hint">(nepovinné)</span></label>
        <select name="link" data-oc-link><option value="">— bez odkazu —</option><?php foreach ($targets as $g => $opts): ?><optgroup label="<?= e($g) ?>"><?php foreach ($opts as $u => $lbl): ?><option value="<?= e($u) ?>"><?= e($lbl) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></div>
      <div class="field" data-oc-slide hidden><label>Číslo slajdu <span class="hint">(nepovinné)</span></label><input name="slide" type="number" min="1" placeholder="např. 12"></div>
      <button class="btn btn-sun" type="submit"><?= icon('plus', 16) ?>Přidat</button>
    </form>
    <form class="panel" data-form="outcome/bulk" data-json data-reload>
      <h3>Vložit víc najednou</h3><input type="hidden" name="subject_id" value="<?= $sid ?>">
      <p class="hint">Jedna dovednost na řádek. Řádek začínající <code>#</code> je téma, pod které se další řádky zařadí.</p>
      <textarea name="text" rows="8" class="input" placeholder="# Mediální systém&#10;Vyjmenovat veřejnoprávní média v ČR&#10;Vysvětlit rozdíl mezi veřejnoprávními a komerčními médii&#10;&#10;# Dezinformace&#10;Rozpoznat typické znaky dezinformace"></textarea>
      <button class="btn btn-ghost" type="submit">Vložit</button>
    </form>
  </div>
  <p class="hint" style="margin-top:14px">Pořadí měníte šipkami ▲▼. Text a téma upravíte kliknutím. Studenti si u každé dovednosti mohou odškrtnout „Umím“ a vidí, kolik už zvládají.</p>
  <?php $og = []; foreach ($data['outcomes'] as $o) $og[(string) $o['topic']][] = $o; ?>
  <?php foreach ($og as $tp => $os): ?>
    <h3 class="vid-group-h"><?= $tp !== '' ? e($tp) : 'Bez tématu' ?> <span class="pill"><?= count($os) ?></span></h3>
    <div class="list" data-sortable="outcome">
      <?php foreach ($os as $o): ?>
        <div class="li" data-id="<?= (int) $o['id'] ?>"><span class="handle"><?= icon('drag', 18) ?></span><span class="row-ic pill-mint" style="width:40px;height:40px"><?= icon('check', 18) ?></span>
          <span class="li-main"><b data-inline="outcome/<?= (int) $o['id'] ?>/save" data-field="text"><?= e($o['text']) ?></b>
            <small>téma: <span data-inline="outcome/<?= (int) $o['id'] ?>/save" data-field="topic"><?= e((string) ($o['topic'] ?: 'bez tématu – klikněte a doplňte')) ?></span></small></span>
          <span class="li-act">
            <select class="cat-sel oc-link-sel" data-oc-row="<?= (int) $o['id'] ?>" aria-label="Kde to najde"><option value="">bez odkazu</option><?php $found = false; foreach ($targets as $g => $opts): ?><optgroup label="<?= e($g) ?>"><?php foreach ($opts as $u => $lbl): $sel = $o['link'] && (strtok($o['link'], '#') === $u || $o['link'] === $u); $found = $found || $sel; ?><option value="<?= e($u) ?>" <?= $sel ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
              <?php if ($o['link'] && !$found): ?><option value="<?= e($o['link']) ?>" selected><?= e(mb_strimwidth($o['link'], 0, 40, '…')) ?></option><?php endif; ?></select>
            <button class="btn btn-ghost btn-sm" type="button" data-edit-toggle><?= icon('edit', 16) ?>Upravit</button>
            <button class="btn btn-ghost btn-sm btn-icon" data-api="outcome/<?= (int) $o['id'] ?>/delete" data-confirm="Smazat dovednost?" data-reload aria-label="Smazat" style="color:var(--danger)"><?= icon('trash', 16) ?></button></span>
          <form class="li-edit" data-form="outcome/<?= (int) $o['id'] ?>/save" data-json data-reload hidden>
            <div class="field"><label>Co by měl/a student umět</label><input name="text" value="<?= e($o['text']) ?>" required></div>
            <div class="field"><label>Téma</label><input name="topic" value="<?= e((string) $o['topic']) ?>" list="oc-topics"></div>
            <div class="btnrow"><button class="btn btn-sun btn-sm" type="submit">Uložit změny</button><button class="btn btn-ghost btn-sm" type="button" data-edit-toggle>Zrušit</button></div>
          </form></div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$data['outcomes']): ?><div class="empty" style="margin-top:14px">Zatím tu nic není. Přidejte první dovednost, třeba „Vyjmenovat veřejnoprávní média“.</div><?php endif; ?>
<?php endif; ?>
