<?php $t = teacher(); $today = date('Y-m-d'); ?>
<div class="adm-head"><h1>Nastavení</h1></div>
<form method="post" enctype="multipart/form-data" class="form-grid" action="<?= url('admin/nastaveni') ?>">
  <?= csrf_field() ?>

  <section class="panel" id="kody">
    <h3><?= icon('lock', 18) ?>Vstupní kódy (univerzální)</h3>
    <p class="hint">Kód platí vždy na jeden akademický rok, od 1. září do 1. září. Hodí se pro předměty s volbou „Univerzální vstupní kód“. Studenti ho zadají jednou a do konce roku už znovu nemusí.</p>
    <table class="tbl" style="margin:10px 0">
      <thead><tr><th>Akademický rok</th><th>Kód</th><th>Platnost</th><th>Stav</th></tr></thead>
      <tbody>
        <?php foreach ($codes as $c): $active = $c['valid_from'] <= $today && $c['valid_to'] > $today; ?>
          <tr><td><b><?= e(Access::academicYear($c['valid_from'])['label']) ?></b></td>
            <td><input class="input kod" name="codes[<?= (int) $c['id'] ?>]" value="<?= e($c['code']) ?>" style="max-width:200px" aria-label="Kód"></td>
            <td><?= e(date('j. n. Y', strtotime($c['valid_from']))) ?> – <?= e(date('j. n. Y', strtotime($c['valid_to'] . ' -1 day'))) ?></td>
            <td><?= $active ? '<span class="pill pill-mint">platí</span>' : ($c['valid_to'] <= $today ? '<span class="pill">vypršel</span>' : '<span class="pill pill-blue">připraven</span>') ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$codes): ?><tr><td colspan="4" class="hint">Zatím žádný kód. Bez kódu se chráněné předměty nedají otevřít.</td></tr><?php endif; ?>
      </tbody>
    </table>
    <p class="hint">Kód smažete vymazáním pole a uložením.</p>
    <div class="multi-row" style="margin-top:8px">
      <select name="new_code_year" style="max-width:180px"><?php foreach ($years as $y): ?><option value="<?= e($y['from']) ?>">rok <?= e($y['label']) ?></option><?php endforeach; ?></select>
      <input name="new_code" placeholder="Nový kód" maxlength="60" data-code-input>
      <button type="button" class="btn btn-soft btn-sm" data-gen-code>Vymyslet</button>
    </div>
    <?php if ($ownCodes): ?>
      <h4 style="margin:16px 0 6px">Vlastní kódy předmětů</h4>
      <table class="tbl"><thead><tr><th>Předmět</th><th>Rok</th><th>Kód</th><th>Stav</th></tr></thead><tbody>
        <?php foreach ($ownCodes as $c): $active = $c['valid_from'] <= $today && $c['valid_to'] > $today; ?><tr><td><?= e($c['sname']) ?></td><td><?= e(Access::academicYear($c['valid_from'])['label']) ?></td><td><code class="kod"><?= e($c['code']) ?></code></td><td><?= $active ? '<span class="pill pill-mint">platí</span>' : '<span class="pill">' . ($c['valid_to'] <= $today ? 'vypršel' : 'připraven') . '</span>' ?></td></tr><?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
  </section>

  <section class="panel">
    <h3>Vzhled a autor</h3>
    <div class="field"><label>Jméno v záhlaví</label><input name="teacher_name" value="<?= e($t['name']) ?>"></div>
    <div class="field"><label>Celé jméno s tituly (patička)</label><input name="teacher_title" value="<?= e($t['title']) ?>"></div>
    <div class="field"><label>Text pod nadpisem na úvodní stránce</label><textarea name="hero_lead" rows="2"><?= e(setting('hero_lead', 'Prezentace s namluveným výkladem, materiály, videa, pojmové mapy a cvičné testy pro budoucí i současné učitele.')) ?></textarea></div>
    <div class="multi-row" style="align-items:flex-start">
      <div class="field" style="flex:1"><label>Portrét (kulatý obrázek v záhlaví)</label><img src="<?= e(media_url($t['avatar'])) ?>" alt="" style="width:64px;height:64px;border-radius:50%;object-fit:cover"><input type="file" name="teacher_avatar" accept="image/*"></div>
      <div class="field" style="flex:2"><label>Úvodní ilustrace</label><img src="<?= e(media_url(setting('hero_image', 'site/hero.webp'))) ?>" alt="" style="width:100%;max-width:280px;border-radius:10px"><input type="file" name="hero_image" accept="image/*"><?php if (($hb = setting('hero_image_backup')) && is_file(STORAGE . '/' . $hb)): ?><label class="check" style="margin-top:8px"><input type="checkbox" name="hero_restore" value="1"> Vrátit původní ilustraci (záloha: <a href="<?= e(media_url($hb)) ?>" target="_blank">zobrazit</a>)</label><?php endif; ?></div>
    </div>
  </section>

  <section class="panel">
    <h3><?= icon('sparkle', 18) ?>Umělá inteligence</h3>
    <p class="hint">Klíče OpenAI a ElevenLabs jsou v konfiguračním souboru na serveru (nejsou vidět v prohlížeči).
      OpenAI: <?= Ai::openaiKey() ? '<b style="color:var(--ok)">nastaven</b>' : '<b style="color:var(--danger)">chybí</b>' ?> ·
      ElevenLabs: <?= Ai::elevenKey() ? '<b style="color:var(--ok)">nastaven</b>' : '<b style="color:var(--danger)">chybí</b>' ?></p>
    <div class="field"><label>Model OpenAI</label><input name="openai_model" value="<?= e(setting('openai_model', 'gpt-5.4-mini')) ?>"><span class="hint">Levný a rychlý model stačí. Až vyjde novější, stačí přepsat název.</span></div>
    <div class="field" id="hlas"><label>Hlas pro namlouvání komentářů</label>
      <?php partial('admin/_voice_picker', ['full' => true]); ?>
      <span class="hint">Seznam se načítá z vašeho účtu ElevenLabs (klíč z konfigurace). Vlastní naklonovaný hlas je nahoře – výklad pak zní jako na přednášce. Volba se uloží hned.</span></div>
    <?php $o = Ai::ttsOptions(); $known = array_column(Ai::MODELS, 'id'); ?>
    <div class="field"><label for="el-model">Model ElevenLabs</label>
      <select id="el-model" name="eleven_model" data-eleven-model>
        <?php foreach (Ai::MODELS as $md): ?><option value="<?= e($md['id']) ?>" data-desc="<?= e($md['desc']) ?>" <?= $o['model'] === $md['id'] ? 'selected' : '' ?>><?= e($md['name']) ?></option><?php endforeach; ?>
        <?php if (!in_array($o['model'], $known, true)): ?><option value="<?= e($o['model']) ?>" selected><?= e($o['model']) ?></option><?php endif; ?>
      </select>
      <span class="hint" data-eleven-model-desc></span></div>
    <div class="el-sliders" data-eleven-settings>
      <?php foreach ([
        ['stability', 'Stabilita', 0, 1, 0.05, 'Nižší = živější a emotivnější přednes, vyšší = vyrovnanější a předvídatelnější. U modelů v3/v4 se zaokrouhlí na kreativní / přirozený / stabilní.'],
        ['similarity', 'Podobnost hlasu', 0, 1, 0.05, 'Jak věrně se má držet původního (naklonovaného) hlasu.'],
        ['style', 'Výraznost stylu', 0, 1, 0.05, 'Zesílí osobitý projev hlasu. Vyšší hodnoty můžou znít přehnaně a namlouvání trvá déle.'],
        ['speed', 'Rychlost řeči', 0.7, 1.2, 0.05, '1 = běžné tempo. Pro výklad bývá příjemné 0,95–1,05.'],
      ] as [$k, $lab, $min, $max, $step, $hint]): ?>
        <div class="field el-slider"><label for="el-<?= $k ?>"><?= $lab ?> <output data-out-for="el-<?= $k ?>"><?= e(number_format($o[$k], 2, ',', '')) ?></output></label>
          <input type="range" id="el-<?= $k ?>" name="eleven_<?= $k ?>" min="<?= $min ?>" max="<?= $max ?>" step="<?= $step ?>" value="<?= e((string) $o[$k]) ?>">
          <span class="hint"><?= $hint ?></span></div>
      <?php endforeach; ?>
      <label class="check"><input type="checkbox" name="eleven_boost" value="1" <?= $o['boost'] ? 'checked' : '' ?>> Zesílení podobnosti hlasu (speaker boost)</label>
      <div class="btnrow"><button type="button" class="btn btn-ghost btn-sm" data-eleven-reset>Výchozí hodnoty</button><span class="hint">Tlačítko „Vyzkoušet česky“ u hlasu použije model a nastavení, které tu právě máte (i neuložené).</span></div>
      <p class="hint">Tip: modely v3 a v4 rozumí tagům v hranatých závorkách přímo v komentáři, např. <code>[laughs]</code>, <code>[whispers]</code>, <code>[excited]</code>. Změna nastavení se projeví u nově namluvených slajdů – v editoru prezentace můžete dát „Namluvit vše“ a nechat přenamluvit i hotové.</p>
    </div>
    <div class="field"><label>Slovník výslovnosti <span class="hint">(jeden na řádek: <code>B2B = bí tu bí</code>)</span></label><textarea name="pronunciation" rows="4"><?= e((string) setting('pronunciation', "AI = ej aj\nPEGI = pegi\nUPOL = upol")) ?></textarea></div>
  </section>

  <section class="panel">
    <h3><?= icon('chat', 18) ?>Chat a přítomnost</h3>
    <div class="field"><label>Za odpojeného se student považuje po (minutách nečinnosti)</label><input type="number" min="1" max="120" name="presence_minutes" value="<?= e((string) setting('presence_minutes', '15')) ?>"></div>
    <div class="field"><label>Pomalý režim chatu (minimální odstup zpráv v sekundách)</label><input type="number" min="3" max="600" name="chat_slowmode" value="<?= e((string) setting('chat_slowmode', '3')) ?>"></div>
    <div class="field"><label>Přídavná jména pro přezdívky <span class="hint">(mužský tvar, ženský se odvodí: Unavený → Unavená Veverka)</span></label><textarea name="nick_adjectives" rows="3"><?= e((string) setting('nick_adjectives', implode(', ', Nick::ADJECTIVES))) ?></textarea></div>
    <div class="field"><label>Další zakázaná slova v chatu (oddělte čárkou)</label><textarea name="chat_badwords" rows="2"><?= e((string) setting('chat_badwords', '')) ?></textarea></div>
  </section>

  <section class="panel">
    <h3><?= icon('users', 18) ?>Správci</h3>
    <ul><?php foreach ($admins as $a): ?><li><?= e($a['name']) ?> – <?= e($a['email']) ?></li><?php endforeach; ?></ul>
    <div class="field"><label>Nové heslo pro mě (min. 10 znaků)</label><input type="password" name="new_password" autocomplete="new-password"></div>
    <details><summary class="hint">Přidat dalšího správce (např. kolegu)</summary>
      <div class="field"><label>Jméno</label><input name="add_admin_name"></div>
      <div class="field"><label>E-mail</label><input type="email" name="add_admin_email"></div>
      <div class="field"><label>Heslo</label><input type="password" name="add_admin_password" autocomplete="new-password"></div>
    </details>
  </section>

  <div class="form-actions"><button class="btn btn-sun" type="submit">Uložit nastavení</button></div>
</form>
