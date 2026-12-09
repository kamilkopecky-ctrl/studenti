<div class="adm-head">
  <div><a class="back" href="<?= url('admin/vyuka') ?>"><?= icon('chev-left', 16) ?> Výuka v učebně</a><h1><?= e($l['title']) ?></h1></div>
</div>
<?php partial('admin/_vy_tabs', ['l' => $l, 'vt' => 'res']); ?>
<?php if (!$runs): ?>
  <div class="empty">Lekce se zatím nepromítala. Výsledky se tu objeví po první hodině.</div>
<?php else: ?>
  <div class="vy-runs">
    <?php foreach ($runs as $r): ?>
      <a class="vy-run<?= (int) $r['id'] === $rid ? ' cur' : '' ?>" href="?beh=<?= (int) $r['id'] ?>">
        <b><?= e(date('j. n. Y H:i', strtotime($r['started_at']))) ?></b>
        <small><?= (int) $r['people'] ?> <?= cz_plural((int) $r['people'], 'student', 'studenti', 'studentů') ?> · <?= (int) $r['answers'] ?> odpovědí<?= $r['ended_at'] ? '' : ' · běží' ?></small>
      </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$items): ?><div class="empty">Lekce nemá žádné aktivity (hlasování, kvízy…).</div><?php endif; ?>
  <div class="vy-res-list">
    <?php foreach ($items as $i => $it): $s = $it['step']; ?>
      <section class="vy-res">
        <header><span class="pill"><?= e(Vyuka::TYPES[$s['type']] ?? '') ?></span> <b><?= e($s['title'] ?: $s['q']) ?></b> <small><?= (int) $it['results']['n'] ?> odpovědí</small></header>
        <?php if ($s['title'] && $s['q']): ?><p class="vy-res-q"><?= e($s['q']) ?></p><?php endif; ?>
        <?php if (in_array($s['type'], ['poll', 'quiz'], true)): ?><div class="vy-res-charts seg" role="group" aria-label="Druh grafu" data-chart-sw="<?= $i ?>"><button type="button" data-c="bars">▤ Pruhy</button><button type="button" data-c="columns">▥ Sloupce</button><button type="button" data-c="histogram">▇ Histogram</button><button type="button" data-c="donut">◎ Prstenec</button><button type="button" data-c="pie">● Koláč</button></div><?php endif; ?>
        <div class="vy-res-viz" data-res="<?= $i ?>"></div>
        <?php if ($it['nicks']): ?><p class="hint">Odpovídali: <?= e(implode(', ', array_unique($it['nicks']))) ?></p><?php endif; ?>
        <?php if ($it['total']): ?><div><button class="btn btn-ghost btn-sm" type="button" data-api="vy/<?= (int) $l['id'] ?>/clearstep" data-body='{"step":<?= (int) $s['id'] ?>}' data-confirm="Smazat všechna data sebraná u této aktivity (<?= (int) $it['total'] ?> odpovědí ze všech hodin)? Nejde to vrátit." data-reload><?= icon('trash', 16) ?>Smazat data této aktivity</button></div><?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>
  <?php if ($qs): ?><p class="hint" style="margin-top:12px">💬 Otázky studentů z této hodiny (<?= count($qs) ?>) najdete na záložce <a href="<?= url('admin/vyuka/' . $l['id'] . '/otazky?beh=' . $rid) ?>">Otázky a odpovědi</a>.</p><?php endif; ?>
  <?php foreach ($boards ?? [] as $bd): $bt = (string) ((json_decode((string) $bd['data'], true) ?: [])['title'] ?? ''); ?>
    <section class="panel" style="margin-top:18px">
      <h3 style="margin-top:0"><?= $bd['kind'] === 'wall' ? '🗒️ Nástěnka postřehů' : '🖍️ Sdílená tabule' ?><?= $bt !== '' ? ': ' . e($bt) : '' ?></h3>
      <div data-collab="<?= e($bd['kind']) ?>" data-board="<?= (int) $bd['id'] ?>" data-title="<?= e($bt ?: ($bd['kind'] === 'wall' ? 'Nástěnka' : 'Tabule')) ?>" data-notitle="1"></div>
    </section>
  <?php endforeach; ?>
  <?php if (!empty($boards)): ?><script src="<?= asset('js/collab.js') ?>" defer></script><?php endif; ?>
  <p class="vy-res-del"><button class="btn btn-ghost btn-sm" type="button" data-api="vy/<?= (int) $l['id'] ?>/delrun" data-body='{"run":<?= (int) $rid ?>}' data-confirm="Smazat tuto hodinu i se všemi odpověďmi?" data-reload><?= icon('trash', 16) ?>Smazat výsledky této hodiny</button>
  <button class="btn btn-ghost btn-sm" type="button" data-api="vy/<?= (int) $l['id'] ?>/clearall" data-confirm="Smazat všechna data sebraná v této lekci (všechny odpovědi ze všech hodin)? Nejde to vrátit." data-reload style="color:var(--danger)"><?= icon('trash', 16) ?>Smazat všechna data lekce</button></p>
  <script>window.VYRES = <?= json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
  <script src="<?= asset('js/vyuka-viz.js') ?>"></script>
  <script>
  (function () {
    var key = function (it) { return 'vy-res-chart-' + it.step.id; };
    var draw = function (it, i) {
      var b = document.querySelector('[data-res="' + i + '"]'); if (!b) return;
      var st = JSON.parse(JSON.stringify(it.step)), d = st.data || st, c = null;
      try { c = localStorage.getItem(key(it)); } catch (e) {}
      if (c) d.chart = c;
      var cur = d.chart || (d.layout === 'row' ? 'columns' : 'bars');
      b.dataset.chart = cur;
      VyViz.render(b, st, it.results, { revealed: true, showResults: true, texts: true });
      var sw = document.querySelector('[data-chart-sw="' + i + '"]');
      if (sw) sw.querySelectorAll('[data-c]').forEach(function (x) { x.setAttribute('aria-pressed', x.dataset.c === cur ? 'true' : 'false'); });
    };
    (window.VYRES || []).forEach(function (it, i) {
      draw(it, i);
      var sw = document.querySelector('[data-chart-sw="' + i + '"]');
      if (sw) sw.addEventListener('click', function (e) { var x = e.target.closest('[data-c]'); if (!x) return; try { localStorage.setItem(key(it), x.dataset.c); } catch (er) {} draw(it, i); });
    });
  })();
  </script>
<?php endif; ?>
