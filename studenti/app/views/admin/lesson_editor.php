<?php
$ico = ['text' => 'text', 'pres' => 'slides', 'material' => 'download', 'video' => 'video', 'link' => 'link', 'map' => 'map', 'test' => 'check'];
$refTitle = function (array $it) { return $it['ref'] === null ? null : ($it['type'] === 'text' ? ($it['title'] ?: 'Text') : ($it['ref']['title'] ?? '')); };
?>
<div class="adm-head">
  <div style="flex:1;min-width:260px"><p class="hint"><a href="<?= url('admin/predmet/' . $s['id'] . '/obsah?tab=lessons') ?>"><?= e($s['name']) ?></a> › Lekce <?= (int) $num ?></p>
    <input class="pe-title" value="<?= e($l['title']) ?>" data-lesson-title aria-label="Název lekce" style="font-size:24px;width:100%"></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <span class="hint" data-saved></span>
    <label class="switch" title="Zveřejnit lekci studentům"><input type="checkbox" data-lesson-pub <?= $l['published'] ? 'checked' : '' ?>><span class="switch-ui" aria-hidden="true"></span><span class="switch-lbl"><?= $l['published'] ? 'zveřejněno' : 'koncept' ?></span></label>
    <a class="btn btn-sm" href="<?= url('p/' . $s['slug'] . '/lekce/' . $l['id']) ?>" target="_blank"><?= icon('eye', 16) ?>Náhled</a>
  </div>
</div>

<div class="adm-grid le-grid">
  <div>
    <?php $tch = teacher(); ?>
    <section class="panel le-welcome">
      <h3><?= icon('chat', 18) ?>Úvodní slovo</h3>
      <p class="hint">První část lekce – studenti ji uvidí s vaší fotkou. Krátce je přivítejte a řekněte, proč je téma důležité.</p>
      <div class="lw-row"><img class="lw-photo" src="<?= e(media_url($tch['avatar'])) ?>" alt=""><textarea class="input" rows="6" data-lesson-welcome placeholder="Vítejte u lekce … V ní se podíváme na … Těším se na vaše otázky v chatu."><?= e((string) ($l['welcome'] ?? '')) ?></textarea></div>
      <div class="btnrow"><button class="btn btn-sun btn-sm" type="button" data-lesson-welcome-save>Uložit úvodní slovo</button><button class="btn btn-soft btn-sm" type="button" data-lesson-welcome-ai <?= Ai::openaiKey() ? '' : 'disabled title="Chybí klíč OpenAI v konfiguraci"' ?>><?= icon('sparkle', 16) ?>Navrhnout AI</button><span class="hint" data-welcome-state></span></div>
      <details class="ai-instr"><summary><?= icon('sparkle', 14) ?>Zadání pro AI <span class="hint">· nepovinné</span></summary><textarea class="input" rows="2" data-welcome-instr placeholder="Např. zmiň aktuální kauzu, buď stručnější, přidej pozvánku na konzultace"></textarea><p class="hint">AI vychází z obsahu lekce (prezentace, materiály, průvodce studiem).</p></details>
    </section>

    <section class="panel">
      <h3><?= icon('book', 18) ?>Průvodce studiem</h3>
      <p class="hint">Řekněte studentovi, o čem lekce je, co se naučí a jak má postupovat. Formátování: <code># Nadpis</code>, <code>- odrážka</code>, <code>**tučně**</code>, <code>[odkaz](https://…)</code>.</p>
      <textarea class="input syl-text" rows="9" data-lesson-intro placeholder="V této lekci se seznámíte s …&#10;&#10;# Co se naučíte&#10;- rozlišit dezinformaci a misinformaci&#10;- ověřit zdroj zprávy&#10;&#10;# Jak postupovat&#10;1. Projděte si prezentaci&#10;2. Přečtěte si příručku&#10;3. Vyzkoušejte si test"><?= e((string) $l['intro']) ?></textarea>
      <div class="btnrow"><button class="btn btn-sun btn-sm" type="button" data-lesson-intro-save>Uložit průvodce</button><span class="hint" data-intro-state></span></div>
      <details class="le-preview"><summary class="hint">Náhled pro studenty</summary><div class="prose" data-intro-preview><?= simple_md((string) $l['intro']) ?></div></details>
    </section>

    <h3 class="vid-group-h">Obsah lekce <span class="pill"><?= count($items) ?></span></h3>
    <?php if ($items): ?><p class="hint" style="margin:-4px 0 12px">Hvězdičkou <span class="le-star-inline"><?= icon('star', 14) ?></span> označte základní literaturu – studenti ji uvidí zvýrazněnou a souhrnně na začátku lekce.</p><?php endif; ?>
    <div class="list" data-sortable="lessonitem">
      <?php if (!$items): ?><p class="hint vid-empty">Lekce je zatím prázdná. Obsah přidáte vpravo.</p><?php endif; ?>
      <?php foreach ($items as $it): $t = $refTitle($it); ?>
        <div class="li le-item<?= !empty($it['featured']) ? ' le-featured' : '' ?>" data-id="<?= (int) $it['id'] ?>"><span class="handle"><?= icon('drag', 18) ?></span>
          <span class="row-ic pill-blue" style="width:40px;height:40px"><?= icon($ico[$it['type']] ?? 'link', 18) ?></span>
          <span class="li-main">
            <small class="le-type"><?= e(LESSON_TYPES[$it['type']] ?? $it['type']) ?></small>
            <?php if ($it['ref'] === null): ?><b style="color:var(--danger)">Obsah byl smazán – položku odeberte</b>
            <?php elseif ($it['type'] === 'text'): ?><b data-inline="lessonitem/<?= (int) $it['id'] ?>/save" data-field="title"><?= e($it['title'] ?: 'bez nadpisu – klikněte a doplňte') ?></b>
            <?php else: ?><b><?= e($t) ?></b><?php endif; ?>
            <details class="le-note" <?= $it['type'] === 'text' ? 'open' : '' ?>><summary><?= $it['type'] === 'text' ? 'Text' : ($it['body'] ? 'Pokyn pro studenty' : 'Přidat pokyn pro studenty (např. „projděte slajdy 1–20“)') ?></summary>
              <form data-form="lessonitem/<?= (int) $it['id'] ?>/save" data-json data-reload class="le-note-form"><textarea name="body" rows="<?= $it['type'] === 'text' ? 5 : 2 ?>" class="input"><?= e((string) $it['body']) ?></textarea><button class="btn btn-ghost btn-sm" type="submit">Uložit</button></form>
            </details>
          </span>
          <span class="li-act"><?php if ($it['type'] !== 'text'): $fe = !empty($it['featured']); ?><button class="btn btn-ghost btn-sm le-star<?= $fe ? ' on' : '' ?>" data-api="lessonitem/<?= (int) $it['id'] ?>/save" data-body='<?= json_encode(['featured' => $fe ? 0 : 1]) ?>' data-reload aria-pressed="<?= $fe ? 'true' : 'false' ?>" title="<?= $fe ? 'Zrušit označení základní literatury' : 'Označit jako základní literaturu lekce' ?>"><?= icon('star', 16) ?><?= $fe ? 'Základní' : 'Označit' ?></button><?php endif; ?><button class="btn btn-ghost btn-sm btn-icon" data-api="lessonitem/<?= (int) $it['id'] ?>/delete" data-confirm="Odebrat z lekce? (Obsah předmětu zůstane.)" data-reload aria-label="Odebrat" style="color:var(--danger)"><?= icon('trash', 16) ?></button></span></div>
      <?php endforeach; ?>
    </div>
  </div>

  <aside class="te-side">
    <form class="panel" data-form="lesson/<?= (int) $l['id'] ?>/add" data-json data-reload data-lesson-add>
      <h3><?= icon('plus', 18) ?>Přidat do lekce</h3>
      <div class="field"><label>Co přidat</label><select name="type" data-add-type><?php foreach (LESSON_TYPES as $k => $lab): ?><option value="<?= $k ?>" <?= $k === 'pres' ? 'selected' : '' ?>><?= e($lab) ?><?= $k !== 'text' ? ' (' . count($sources[$k]) . ')' : '' ?></option><?php endforeach; ?></select></div>
      <?php foreach ($sources as $k => $opts): ?>
        <div class="field" data-src="<?= $k ?>" <?= $k === 'pres' ? '' : 'hidden' ?>><label>Vyberte</label>
          <?php if ($opts): ?><select name="ref_<?= $k ?>"><?php foreach ($opts as $oid => $ot): ?><option value="<?= (int) $oid ?>"><?= e($ot) ?></option><?php endforeach; ?></select>
          <?php else: ?><p class="hint">V předmětu zatím nic takového není. <a href="<?= url('admin/predmet/' . $s['id'] . '/obsah?tab=' . ['pres' => 'pres', 'material' => 'files', 'video' => 'videos', 'link' => 'links', 'map' => 'maps', 'test' => 'tests'][$k]) ?>">Přidat do předmětu ›</a></p><?php endif; ?></div>
      <?php endforeach; ?>
      <div class="field" data-src="text" hidden><label>Nadpis</label><input name="title" placeholder="např. Úkol k zamyšlení"></div>
      <div class="field" data-src-note><label data-note-label>Pokyn pro studenty <span class="hint">(nepovinné)</span></label><textarea name="body" rows="3" class="input" placeholder="např. Projděte si slajdy 1–20 a poslechněte si výklad."></textarea></div>
      <button class="btn btn-sun" type="submit"><?= icon('plus', 16) ?>Přidat</button>
    </form>
  </aside>
</div>
<script>window.LESSON = { id: <?= (int) $l['id'] ?> };</script>
<script src="<?= asset('js/lesson-editor.js') ?>" defer></script>
