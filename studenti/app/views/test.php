<div class="top">
  <?php partial('_topbar', ['online' => Stats::onlineCount((int) $s['id']), 'onlineLabel' => 'připojeno', 'subjectId' => $s['id']]); ?>
  <section class="wrap hero subj-hero" style="padding-bottom:80px">
    <nav class="crumbs"><a href="<?= url('') ?>">Předměty</a> › <a href="<?= url('p/' . $s['slug'] . '?tab=tests') ?>"><?= e($s['name']) ?></a> › Cvičný test</nav>
    <h1 style="font-size:clamp(28px,4vw,46px)"><?= e($t['title']) ?></h1>
    <p class="lead"><?= count($qs) ?> <?= cz_plural(count($qs), 'otázka', 'otázky', 'otázek') ?> · výsledek vidíte jen vy</p>
  </section>
</div>
<main id="obsah" class="wrap" style="padding:0 24px 80px;margin-top:-50px;position:relative;z-index:3">
  <form class="quiz" data-quiz="<?= (int) $t['id'] ?>" data-slug="<?= e($s['slug']) ?>" data-pres="<?= (int) Db::val('SELECT presentation_id FROM subject_presentation WHERE subject_id = ? ORDER BY sort LIMIT 1', [$s['id']]) ?>">
    <?php foreach ($qs as $i => $q): ?>
      <fieldset class="q" data-q="<?= (int) $q['id'] ?>" data-type="<?= e($q['type']) ?>" style="border:1px solid var(--line);margin:0">
        <legend class="sr-only">Otázka <?= $i + 1 ?></legend>
        <span class="eyebrow">Otázka <?= $i + 1 ?> z <?= count($qs) ?><?= $q['type'] === 'multi' ? ' · více správných odpovědí' : '' ?></span>
        <?php if (trim((string) $q['text']) !== ''): ?><h3 style="margin-top:6px"><?= nl2br(e($q['text'])) ?></h3><?php endif; ?>
        <?php if (!empty($q['image'])): ?><a class="q-img" href="<?= e(media_url($q['image'])) ?>" target="_blank" rel="noopener" title="Otevřít obrázek ve větší velikosti"><img src="<?= e(media_url($q['image'])) ?>" alt="Obrázek k otázce <?= $i + 1 ?>" loading="lazy"></a><?php endif; ?>
        <?php if ($q['type'] === 'sort'): $cats = json_decode((string) ($q['cats'] ?? ''), true) ?: ['A', 'B']; ?>
          <div class="sortq" data-sortq>
            <p class="hint sort-help">Přetáhněte každou položku do správné skupiny – nebo ji ťukněte a pak ťukněte na skupinu.</p>
            <div class="sort-pool" data-zone="-1" aria-label="Nezařazené položky">
              <?php foreach ($q['answers'] as $a): ?><button type="button" class="sort-item" data-a="<?= (int) $a['id'] ?>" draggable="true"><?php if (!empty($a['image'])): ?><img src="<?= e(media_url($a['image'])) ?>" alt="" loading="lazy"><?php endif; ?><span><?= e($a['text']) ?></span></button><?php endforeach; ?>
            </div>
            <div class="sort-zones" style="--n:<?= count($cats) ?>">
              <?php foreach ($cats as $ci => $cn): ?><div class="sort-zone sort-c<?= $ci ?>" data-zone="<?= $ci ?>" role="group" aria-label="<?= e($cn) ?>"><b><?= e($cn) ?></b><div class="sz-items"></div></div><?php endforeach; ?>
            </div>
          </div>
        <?php elseif ($q['type'] === 'ai'): ?>
          <div class="field"><label class="sr-only" for="qa<?= (int) $q['id'] ?>">Odpověď</label><textarea class="input" id="qa<?= (int) $q['id'] ?>" name="q<?= (int) $q['id'] ?>" rows="4" maxlength="3000" placeholder="Napište odpověď vlastními slovy…"></textarea><p class="hint" style="margin-top:6px">✨ Odpověď posoudí umělá inteligence podle vzorové odpovědi – hodnotí obsah, ne pravopis.</p></div>
        <?php elseif ($q['type'] === 'text'): ?>
          <div class="field"><label class="sr-only" for="qa<?= (int) $q['id'] ?>">Odpověď</label><input id="qa<?= (int) $q['id'] ?>" name="q<?= (int) $q['id'] ?>" autocomplete="off" placeholder="Napište odpověď"></div>
        <?php else: ?>
          <?php $hasImg = (bool) array_filter($q['answers'], fn($a) => !empty($a['image'])); ?>
          <div class="opts<?= $hasImg ? ' opts-img' : '' ?>">
            <?php foreach ($q['answers'] as $k => $a): ?>
              <label class="opt" data-a="<?= (int) $a['id'] ?>"><input type="<?= $q['type'] === 'multi' ? 'checkbox' : 'radio' ?>" name="q<?= (int) $q['id'] ?>" value="<?= (int) $a['id'] ?>"><?php if (!empty($a['image'])): ?><img class="opt-img" src="<?= e(media_url($a['image'])) ?>" alt="<?= e($a['text'] !== '' ? $a['text'] : 'Možnost ' . chr(65 + $k)) ?>" loading="lazy"><?php endif; ?><?php if ($a['text'] !== ''): ?><span><?= e($a['text']) ?></span><?php elseif ($hasImg): ?><span class="opt-letter"><?= chr(65 + $k) ?></span><?php endif; ?></label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </fieldset>
    <?php endforeach; ?>
    <div data-result></div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center"><button class="btn btn-sun" type="submit" style="min-width:220px">Vyhodnotit test</button><a class="btn btn-ghost" href="<?= url('p/' . $s['slug'] . '/test/' . $t['id']) ?>" data-again hidden>Zkusit znovu</a></div>
  </form>
</main>
<script src="<?= asset('js/test.js') ?>" defer></script>
