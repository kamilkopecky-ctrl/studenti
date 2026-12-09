<?php $enabled = array_filter(explode(',', $s['sections'])); $order = array_values(array_unique(array_merge($enabled, array_keys(SECTIONS)))); $ay = Access::academicYear(); $ay2 = Access::academicYear(date('Y-m-d', strtotime($ay['to'] . ' +1 day'))); ?>
<div class="adm-head"><h1><?= $s['id'] ? e($s['name']) : 'Nový předmět' ?></h1>
  <?php if ($s['id']): ?><div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn btn-ghost" href="<?= url('admin/predmet/' . $s['id'] . '/obsah') ?>">Obsah předmětu</a><a class="btn btn-ghost" href="<?= url('p/' . $s['slug']) ?>" target="_blank"><?= icon('eye', 16) ?>Na webu</a></div><?php endif; ?>
</div>
<form method="post" enctype="multipart/form-data" class="form-grid" action="<?= url('admin/predmet/' . ($s['id'] ?: 'new')) ?>">
  <?= csrf_field() ?>
  <section class="panel">
    <h3>Základní údaje</h3>
    <div class="field"><label for="f-name">Název předmětu</label><input id="f-name" name="name" value="<?= e($s['name']) ?>" required maxlength="200"></div>
    <div class="field"><label>Alternativní názvy <span class="hint">(starší název, anglický název, zkratka… – podle nich ho studenti také najdou)</span></label>
      <div class="multi" data-multi="aliases">
        <?php foreach ($aliases ?: [['name' => '']] as $a): ?><div class="multi-row"><input name="aliases[]" value="<?= e($a['name']) ?>" maxlength="200" placeholder="např. Mediální gramotnost"><button type="button" class="btn btn-ghost btn-icon btn-sm" data-remove aria-label="Odebrat"><?= icon('x', 16) ?></button></div><?php endforeach; ?>
      </div>
      <button type="button" class="btn btn-soft btn-sm" data-add="aliases"><?= icon('plus', 16) ?>Přidat název</button>
    </div>
    <div class="field"><label>Kódy předmětu <span class="hint">(libovolný počet, např. KPV/MEV, MEV1K)</span></label>
      <div class="multi" data-multi="codes">
        <?php foreach ($codes ?: [['code' => '', 'note' => '']] as $c): ?><div class="multi-row"><input name="codes[]" value="<?= e($c['code']) ?>" maxlength="60" placeholder="Kód" style="max-width:180px"><input name="code_notes[]" value="<?= e((string) $c['note']) ?>" maxlength="160" placeholder="Poznámka (např. kombinované studium)"><button type="button" class="btn btn-ghost btn-icon btn-sm" data-remove aria-label="Odebrat"><?= icon('x', 16) ?></button></div><?php endforeach; ?>
      </div>
      <button type="button" class="btn btn-soft btn-sm" data-add="codes"><?= icon('plus', 16) ?>Přidat kód</button>
    </div>
    <div class="field"><label for="f-desc">Popis</label><textarea id="f-desc" name="description" rows="3" maxlength="600"><?= e((string) $s['description']) ?></textarea></div>
    <div class="field"><label for="f-slug">Adresa na webu</label><div style="display:flex;align-items:center;gap:6px"><span class="hint"><?= e(url('p/')) ?></span><input id="f-slug" name="slug" value="<?= e($s['slug']) ?>" placeholder="vytvoří se z názvu" pattern="[a-z0-9-]*"></div></div>
  </section>

  <section class="panel">
    <h3>Náhledový obrázek</h3>
    <div class="img-pick" data-image-pick>
      <div class="img-prev tint-<?= e($s['color']) ?>" data-prev><?php if ($s['image']): ?><img src="<?= e(media_url($s['image'])) ?>" alt=""><?php else: ?><span class="hint">Bez obrázku – zobrazí se barevná síť pojmů</span><?php endif; ?></div>
      <input type="file" name="image" accept="image/*" data-file>
      <p class="hint">Obrázek se ořízne na poměr karty 16 : 9 (posuňte výřez tažením). Ideálně 1600 × 900 px.</p>
      <?php if ($s['image']): ?><label class="check"><input type="checkbox" name="remove_image" value="1"> Odstranit obrázek</label><?php endif; ?>
    </div>
    <div class="field"><span class="label">Barva štítku</span>
      <div class="swatches"><?php foreach (['blue' => 'modrá', 'mint' => 'zelená', 'sun' => 'žlutá', 'coral' => 'korálová'] as $c => $l): ?><label class="swatch tint-<?= $c ?>"><input type="radio" name="color" value="<?= $c ?>" <?= $s['color'] === $c ? 'checked' : '' ?>><?= $l ?></label><?php endforeach; ?></div>
    </div>
  </section>

  <section class="panel">
    <h3>Přístup</h3>
    <div class="radios">
      <label class="check"><input type="radio" name="access" value="public" <?= $s['access'] === 'public' ? 'checked' : '' ?>> <b>Veřejný</b> – bez kódu, pro všechny</label>
      <label class="check"><input type="radio" name="access" value="global" <?= $s['access'] === 'global' ? 'checked' : '' ?>> <b>Univerzální vstupní kód</b> – jeden kód pro celý web na akademický rok (Nastavení)</label>
      <label class="check"><input type="radio" name="access" value="own" <?= $s['access'] === 'own' ? 'checked' : '' ?>> <b>Vlastní kód předmětu</b></label>
    </div>
    <div class="own-code" data-own-code <?= $s['access'] === 'own' ? '' : 'hidden' ?>>
      <?php if ($ownCodes): ?><table class="tbl"><thead><tr><th>Akademický rok</th><th>Kód</th><th>Platnost</th></tr></thead><tbody>
        <?php foreach ($ownCodes as $c): $active = $c['valid_from'] <= date('Y-m-d') && $c['valid_to'] > date('Y-m-d'); ?><tr><td><?= e(Access::academicYear($c['valid_from'])['label']) ?></td><td><code class="kod"><?= e($c['code']) ?></code></td><td><?= $active ? '<span class="pill pill-mint">platí</span>' : ($c['valid_to'] <= date('Y-m-d') ? '<span class="pill">vypršel</span>' : '<span class="pill pill-blue">od ' . e(date('j. n. Y', strtotime($c['valid_from']))) . '</span>') ?></td></tr><?php endforeach; ?>
      </tbody></table><?php endif; ?>
      <div class="multi-row" style="margin-top:10px"><select name="own_year" style="max-width:190px"><option value="<?= e($ay['from']) ?>">rok <?= e($ay['label']) ?></option><option value="<?= e($ay2['from']) ?>">rok <?= e($ay2['label']) ?></option></select><input name="own_code" placeholder="Nový kód pro zvolený rok" maxlength="60" data-code-input><button type="button" class="btn btn-soft btn-sm" data-gen-code>Vymyslet</button></div>
      <p class="hint">Kód platí vždy od 1. září do 1. září následujícího roku. Po vypršení musí studenti zadat nový.</p>
    </div>
    <label class="check"><input type="radio" name="status" value="published" <?= $s['status'] === 'published' ? 'checked' : '' ?>> Publikováno</label>
    <label class="check"><input type="radio" name="status" value="draft" <?= $s['status'] === 'draft' ? 'checked' : '' ?>> Koncept (studenti ho nevidí)</label>
    <label class="check" style="margin-top:8px"><input type="checkbox" name="enabled" value="1" <?= (int) ($s['enabled'] ?? 1) ? 'checked' : '' ?>> Zapnuto <span class="hint">– vypnutý předmět studenti vidí v seznamu šedě, ale nedá se otevřít</span></label>
  </section>

  <section class="panel">
    <h3>Sekce předmětu</h3>
    <p class="hint">Zapněte sekce, které chcete zobrazit, a přetažením změňte pořadí záložek. Prázdné sekce se studentům neukazují.</p>
    <div class="list compact" data-sections>
      <?php foreach ($order as $k): ?><label class="li" data-key="<?= $k ?>"><span class="handle"><?= icon('drag', 16) ?></span><input type="checkbox" name="sections[]" value="<?= $k ?>" <?= in_array($k, $enabled, true) ? 'checked' : '' ?>> <?= e(SECTIONS[$k]) ?></label><?php endforeach; ?>
    </div>
    <input type="hidden" name="sections_order" value="<?= e(implode(',', $order)) ?>" data-sections-order>
    <label class="check" style="margin-top:12px"><input type="checkbox" name="chat_enabled" value="1" <?= $s['chat_enabled'] ? 'checked' : '' ?>> Chat k předmětu zapnutý</label>
    <label class="check"><input type="checkbox" name="chat_locked" value="1" <?= $s['chat_locked'] ? 'checked' : '' ?>> Chat jen ke čtení (uzamčený)</label>
  </section>

  <div class="form-actions">
    <button class="btn btn-sun" type="submit">Uložit předmět</button>
    <a class="btn btn-ghost" href="<?= url('admin/predmety') ?>">Zpět</a>
    <?php if ($s['id']): ?><button class="btn btn-ghost" type="submit" form="del-form" style="margin-left:auto;color:var(--danger)" data-confirm="Přesunout předmět do koše?"><?= icon('trash', 16) ?>Do koše</button><?php endif; ?>
  </div>
</form>
<?php if ($s['id']): ?><form id="del-form" method="post" action="<?= url('admin/predmet/' . $s['id'] . '/smazat') ?>"><?= csrf_field() ?></form><?php endif; ?>
