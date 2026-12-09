<?php /* Přezdívka a obrázek studenta – okno pro změnu (sdílené pro všechny stránky předmětu). */ ?>
<div class="modal" data-nick-modal hidden>
  <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="nick-h">
    <div class="modal-head"><h2 id="nick-h">Vaše přezdívka</h2><button type="button" class="btn btn-soft btn-icon btn-sm" data-close aria-label="Zavřít"><?= icon('x', 18) ?></button></div>
    <div style="display:flex;align-items:center;gap:14px"><span class="av" data-nick-av style="width:64px;height:64px"></span><div><b data-nick-cur style="font-size:20px"></b><p class="hint">Ostatní vás uvidí jen pod přezdívkou.</p></div></div>
    <div class="field"><label for="nick-in">Vlastní přezdívka</label><input id="nick-in" maxlength="24" data-nick-input></div>
    <span class="label">Zvířátko</span>
    <div class="av-grid" data-av-grid></div>
    <div class="alert alert-err" data-nick-err hidden></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="btn btn-ghost" data-reroll>Vylosovat jinou</button><button type="button" class="btn btn-sun" data-nick-save>Uložit</button></div>
  </div>
</div>
<script src="<?= asset('js/avatars.js') ?>" defer></script>
<script src="<?= asset('js/nick.js') ?>" defer></script>
