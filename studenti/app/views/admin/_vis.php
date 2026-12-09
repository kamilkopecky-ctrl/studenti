<?php
/** Zapnutí/vypnutí položky pro studenty + naplánované zveřejnění. $kind = pres|video, $item = řádek, $sid = předmět */
$hid = !empty($item['hidden']); $vf = $item['visible_from'] ?? null; $st = vis_state($item);
?>
<span class="vis" data-vis="<?= e($kind) ?>" data-id="<?= (int) $item['id'] ?>" data-subject="<?= (int) $sid ?>">
  <label class="switch" title="Zobrazit studentům"><input type="checkbox" data-vis-on <?= $hid ? '' : 'checked' ?>><span class="switch-ui" aria-hidden="true"></span><span class="switch-lbl"><?= $hid ? 'skryto' : 'zobrazeno' ?></span></label>
  <details class="vis-plan"><summary title="Naplánovat zveřejnění"><?= icon('calendar', 15) ?><span data-vis-when><?= $vf && strtotime((string) $vf) > time() ? e(date('j. n. H:i', strtotime((string) $vf))) : '' ?></span></summary>
    <div class="vis-pop"><label class="hint">Zobrazit studentům od</label><input type="datetime-local" data-vis-from value="<?= $vf ? e(date('Y-m-d\TH:i', strtotime((string) $vf))) : '' ?>"><span class="hint">Prázdné = hned (když je zapnuto).</span><button type="button" class="btn btn-sun btn-sm" data-vis-save>Uložit</button></div></details>
</span>
