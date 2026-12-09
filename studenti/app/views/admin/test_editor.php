<div class="adm-head">
  <div><p class="hint"><a href="<?= url('admin/predmet/' . $s['id'] . '/obsah?tab=tests') ?>"><?= e($s['name']) ?></a> › Cvičný test</p><h1><?= e($t['title']) ?></h1></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap"><span class="hint" data-saved style="align-self:center"></span><a class="btn btn-ghost btn-sm" href="<?= url('p/' . $s['slug'] . '/test/' . $t['id']) ?>" target="_blank"><?= icon('eye', 16) ?>Vyzkoušet</a><button class="btn btn-sun" type="button" data-save>Uložit test</button></div>
</div>
<div class="adm-grid te-grid">
  <div>
    <section class="panel" style="margin-bottom:14px">
      <div class="multi-row"><label class="field" style="flex:2"><span class="label">Název</span><input data-t-title value="<?= e($t['title']) ?>"></label><label class="field" style="flex:1"><span class="label">Počet otázek pro studenta (0 = všechny)</span><input type="number" min="0" data-t-pick value="<?= (int) $t['pick_count'] ?>"></label></div>
      <div class="field"><label>Popis</label><input data-t-desc value="<?= e((string) $t['description']) ?>"></div>
      <label class="check"><input type="checkbox" data-t-shuffle <?= $t['shuffle'] ? 'checked' : '' ?>> Náhodné pořadí otázek <span class="hint">(možnosti odpovědí se studentům míchají vždy)</span></label>
    </section>
    <section class="panel q-new" data-newq>
      <h3><?= icon('plus', 18) ?>Přidat otázku</h3>
      <div class="q-types" role="radiogroup" aria-label="Typ otázky">
        <label><input type="radio" name="nq-type" value="single" checked><span>Jedna správná</span></label>
        <label><input type="radio" name="nq-type" value="multi"><span>Více správných</span></label>
        <label><input type="radio" name="nq-type" value="truefalse"><span>Ano / ne</span></label>
        <label><input type="radio" name="nq-type" value="text"><span>Krátká odpověď</span></label>
        <label title="Student napíše vlastní odpověď, posoudí ji umělá inteligence podle vzorové odpovědi"><input type="radio" name="nq-type" value="ai"><span>✨ Otevřená – hodnotí AI</span></label>
        <label title="Student roztřídí položky do skupin, např. fakta vs. názory"><input type="radio" name="nq-type" value="sort"><span>⇄ Třídění do skupin</span></label>
      </div>
      <div data-newq-form></div>
      <div class="btnrow"><button class="btn btn-sun" type="button" data-newq-add><?= icon('plus', 16) ?>Přidat otázku do testu</button><button class="btn btn-ghost btn-sm" type="button" data-newq-clear>Vyčistit formulář</button></div>
    </section>

    <details class="panel quick-q" data-quick>
      <summary><h3 style="display:inline-flex;margin:0"><?= icon('text', 18) ?>Hromadné vložení otázek z textu</h3></summary>
      <p class="hint">Napište nebo vložte otázky – každou oddělte prázdným řádkem. Správnou odpověď označte hvězdičkou <code>*</code>, ostatní pomlčkou <code>-</code>. Obrázky pak doplníte u jednotlivých otázek.</p>
      <textarea rows="7" data-quick-text placeholder="Kdo provozuje Českou televizi?&#10;* veřejnoprávní instituce&#10;- soukromá firma&#10;- ministerstvo kultury&#10;- Evropská unie&#10;&#10;Co je dezinformace?&#10;- nepřesná zpráva vzniklá omylem&#10;* záměrně šířená nepravdivá informace&#10;- satira"></textarea>
      <div class="btnrow"><button class="btn btn-sun" type="button" data-quick-go>Přidat otázky do testu</button><span class="hint" data-quick-info></span></div>
    </details>

    <h3 class="vid-group-h" style="margin-top:22px">Otázky v testu <span class="pill" data-qcount><?= count($qs) ?></span></h3>
    <div data-questions></div>
  </div>
  <aside class="te-side">
    <section class="panel">
      <h3><?= icon('sparkle', 18) ?>Návrh otázek AI</h3>
      <div class="field"><label>Z prezentace</label><select data-ai-pres><option value="">všechny prezentace předmětu</option><?php foreach ($presList as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['title']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Počet otázek</label><input type="number" min="3" max="30" value="10" data-ai-count></div>
      <button class="btn btn-soft" type="button" data-ai-go <?= Ai::openaiKey() ? '' : 'disabled title="Chybí klíč OpenAI"' ?>>Navrhnout otázky</button>
      <p class="hint">Návrhy se přidají na konec – zkontrolujte je a uložte.</p>
    </section>
    <section class="panel">
      <h3><?= icon('sparkle', 18) ?>Kontrola testu AI</h3>
      <p class="hint">AI projde všechny otázky a upozorní na špatně označené odpovědi, nejasná zadání, nápovědy ve znění, překlepy i nesoulad s prezentacemi.</p>
      <div class="field"><label>Přísnost</label><select data-ai-level><option value="mild">mírná – jen skutečné chyby</option><option value="normal" selected>běžná</option><option value="strict">důkladná – i drobnosti a tipy</option></select></div>
      <button class="btn btn-soft" type="button" data-ai-review <?= Ai::openaiKey() ? '' : 'disabled title="Chybí klíč OpenAI"' ?>>Zkontrolovat celý test</button>
      <div class="ai-review" data-ai-review-out></div>
      <div class="ai-chat" data-ai-chat hidden>
        <h4>Diskuse s AI o kontrole</h4>
        <p class="hint">Nesouhlasíte s výtkou? Napište proč – AI ji může stáhnout, vysvětlit, nebo navrhnout lepší znění.</p>
        <div class="ai-chat-log" data-ai-chat-log></div>
        <form class="ai-chat-form" data-ai-chat-form><textarea class="input" rows="2" placeholder="Např. U otázky 3 je to záměr – chci, aby studenti rozlišili…"></textarea><button class="btn btn-sun btn-sm" type="submit">Odeslat</button></form>
      </div>
    </section>
    <section class="panel">
      <h3><?= icon('chart', 18) ?>Výsledky studentů</h3>
      <p><?= (int) $attempts['n'] ?> pokusů<?= $attempts['n'] ? ', průměrně ' . round($attempts['avg'] * 100) . ' %' : '' ?></p>
      <p class="hint">U každé otázky vidíte úspěšnost – nejtěžší otázky ukazují látku, kterou je dobré zopakovat.</p>
    </section>
  </aside>
</div>
<script>window.TESTED = { id: <?= (int) $t['id'] ?>, ai: <?= Ai::openaiKey() ? 'true' : 'false' ?>, media: <?= json_encode(media_url('x')) ?>.slice(0, -1), questions: <?= json_encode(array_map(fn($q) => ['id' => (int) $q['id'], 'type' => $q['type'], 'text' => $q['text'], 'explanation' => (string) $q['explanation'], 'answer_text' => (string) $q['answer_text'], 'rubric' => (string) ($q['rubric'] ?? ''), 'image' => (string) ($q['image'] ?? ''), 'answers' => array_map(fn($a) => ['text' => $a['text'], 'image' => (string) ($a['image'] ?? ''), 'correct' => (bool) $a['correct'], 'group' => (int) $a['correct']], $q['answers']), 'cats' => json_decode((string) ($q['cats'] ?? ''), true) ?: [], 'stat' => isset($stats[$q['id']]) ? round($stats[$q['id']]['ok'] / $stats[$q['id']]['n'] * 100) . ' % správně (' . $stats[$q['id']]['n'] . '×)' : ''], $qs), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?> };</script>
<script src="<?= asset('js/test-editor.js') ?>" defer></script>
