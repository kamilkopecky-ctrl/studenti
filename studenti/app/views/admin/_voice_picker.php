<?php
/** Výběr hlasu ElevenLabs – použito v Nastavení i v editoru prezentace. $full = větší varianta s formulářovým polem. */
$full = !empty($full); $cur = (string) setting('eleven_voice_id', '');
?>
<?php if (!Ai::elevenKey()): ?>
  <p class="alert alert-err">V konfiguračním souboru chybí klíč ElevenLabs (<code>elevenlabs_key</code>), hlasy proto nejde načíst.</p>
<?php else: ?>
<div class="voice-picker<?= $full ? ' voice-picker-full' : '' ?>" data-voice-picker>
  <div class="vp-row">
    <select <?= $full ? 'name="eleven_voice_id"' : '' ?> data-voice-select aria-label="Hlas ElevenLabs">
      <?php if ($cur): ?><option value="<?= e($cur) ?>" selected>Načítám hlasy…</option><?php else: ?><option value="">Načítám hlasy…</option><?php endif; ?>
    </select>
    <button class="btn btn-ghost btn-sm btn-icon" type="button" data-voice-preview title="Ukázka hlasu od ElevenLabs" aria-label="Přehrát ukázku hlasu" disabled><?= icon('play', 14) ?></button>
    <button class="btn btn-ghost btn-sm btn-icon" type="button" data-voice-refresh title="Znovu načíst seznam" aria-label="Znovu načíst seznam hlasů"><?= icon('refresh', 16) ?></button>
  </div>
  <div class="vp-row vp-sub">
    <span class="hint" data-voice-info></span>
    <button class="btn btn-soft btn-sm" type="button" data-voice-try disabled><?= icon('headphones', 14) ?>Vyzkoušet česky</button>
  </div>
  <?php if (!$full): $mo = Ai::ttsOptions(); $mn = $mo['model']; foreach (Ai::MODELS as $md) if ($md['id'] === $mn) $mn = $md['name']; ?>
    <p class="hint" style="margin:0">Model <b><?= e($mn) ?></b> · rychlost <?= e(number_format($mo['speed'], 2, ',', '')) ?> · <a href="<?= url('admin/nastaveni#hlas') ?>" target="_blank">změnit model a nastavení hlasu</a></p>
  <?php endif; ?>
</div>
<?php endif; ?>
