<?php $sl = $s['slug']; ?>
<div class="top">
  <?php if ($s['image']): ?><img class="hero-img" src="<?= e(media_url($s['image'])) ?>" alt=""><?php endif; ?>
  <?php partial('_topbar', ['online' => $online, 'onlineLabel' => 'připojeno', 'subjectId' => $s['id']]); ?>
  <section class="wrap hero subj-hero">
    <nav class="crumbs" aria-label="Drobečková navigace"><a href="<?= url('') ?>">Předměty</a> › <?= e($s['name']) ?></nav>
    <h1><?= e($s['name']) ?></h1>
    <?php if ($x['aliases']): ?><p class="alias">také: <?= e(implode(' · ', $x['aliases'])) ?></p><?php endif; ?>
    <?php if ($s['description']): ?><p class="lead"><?= e($s['description']) ?></p><?php endif; ?>
    <?php if ($x['codes']): ?><div class="subj-codes" aria-label="Kódy předmětu"><?php foreach ($x['codes'] as $c): ?><span title="<?= e((string) $c['note']) ?>"><?= e($c['code']) ?></span><?php endforeach; ?></div><?php endif; ?>
  </section>
</div>

<main id="obsah" class="wrap" data-subject-page="<?= (int) $s['id'] ?>">
  <?php partial('_notice', ['s' => $s]); ?>
  <?php if (trim((string) ($s['welcome'] ?? '')) !== ''): $tch = teacher(); $wOpen = empty($_GET['tab']); ?>
    <details class="panel lesson-welcome subj-welcome" <?= $wOpen ? 'open' : '' ?> data-subj-welcome="<?= (int) $s['id'] ?>">
      <summary><img class="lw-photo" src="<?= e(media_url($tch['avatar'])) ?>" alt="<?= e($tch['name']) ?>"><span class="sw-sum"><b>Úvodní slovo</b><small><?= e($tch['title']) ?></small></span><span class="sw-tog" aria-hidden="true"></span></summary>
      <div class="lw-body"><div class="prose"><?= simple_md((string) $s['welcome']) ?></div></div>
    </details>
  <?php endif; ?>
  <nav class="tabs" aria-label="Sekce předmětu">
    <?php foreach ($tabs as $k): ?>
      <a href="<?= url("p/$sl?tab=$k") ?>" <?= $k === $tab ? 'aria-current="page"' : '' ?>><?= e(SECTIONS[$k]) ?>
        <?php if ($k === 'chat'): ?><span class="n hot" data-chat-unread hidden></span><?php elseif (in_array($k, ['syllabus', 'rating', 'wall', 'draw'], true)): ?><?php else: ?><span class="n"><?= (int) $counts[$k] ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>

  <div class="tab-body">
  <?php if ($tab === 'lessons'): ?>
    <div class="lesson-list">
      <?php foreach ($data['lessons'] as $i => $ls): $plain = trim(preg_replace('~[#*_`>\[\]]|\(https?://[^)]*\)~', '', (string) $ls['intro'])); ?>
        <a class="lesson-card" href="<?= url("p/$sl/lekce/{$ls['id']}") ?>" data-lesson="<?= (int) $ls['id'] ?>">
          <span class="lesson-n"><small>Lekce</small><?= $i + 1 ?></span>
          <span class="lesson-main">
            <b><?= e($ls['title']) ?></b>
            <?php if ($plain !== ''): ?><small><?= e(mb_strimwidth(preg_replace('~\s+~u', ' ', $plain), 0, 170, '…')) ?></small><?php endif; ?>
            <span class="lesson-meta"><?= (int) $ls['ni'] ?> <?= cz_plural((int) $ls['ni'], 'část', 'části', 'částí') ?><span class="lesson-done" data-lesson-done hidden>✓ prostudováno</span></span>
          </span>
          <span class="go"><?= icon('arrow-right', 18) ?></span>
        </a>
      <?php endforeach; ?>
    </div>

  <?php elseif ($tab === 'pres'): ?>
    <div class="grid-2">
      <?php foreach ($data['pres'] as $i => $p): $th = $thumbs[$p['id']] ?? null; $tint = ['blue', 'sun', 'mint', 'coral'][$i % 4]; ?>
        <a class="card pres-card" href="<?= url("p/$sl/prezentace/{$p['id']}") ?>" data-pres-id="<?= (int) $p['id'] ?>">
          <div class="thumb tint-<?= $tint ?>">
            <div class="sr-slide" data-thumb='<?= e($th ? $th['data'] : '{}') ?>' data-w="<?= (int) $p['slide_w'] ?>" data-h="<?= (int) $p['slide_h'] ?>" data-media="<?= e(media_url('pres/' . $p['id'] . '/')) ?>" <?= $th && $th['use_fallback'] && $th['image_fallback'] ? 'data-fallback="' . e(media_url($th['image_fallback'])) . '"' : '' ?>></div>
          </div>
          <div class="card-body">
            <h3><?= e($p['title']) ?></h3>
            <?php if ($p['description']): ?><p class="card-desc"><?= e($p['description']) ?></p><?php endif; ?>
            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:4px">
              <span class="pill"><?= (int) $p['n'] ?> <?= cz_plural((int) $p['n'], 'slajd', 'slajdy', 'slajdů') ?></span>
              <?php if ($p['na'] > 0): ?><span class="pill pill-blue"><?= icon('headphones', 14) ?>s výkladem</span><?php endif; ?>
              <span class="pill pill-sun" data-progress-for="<?= (int) $p['id'] ?>" hidden></span>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>

  <?php elseif ($tab === 'files'):
    $mgroups = [];
    foreach ($data['files'] as $f) foreach (mat_cats($f) as $mc) $mgroups[$mc][] = $f; // materiál může být ve více skupinách
    $mgroups = array_filter(array_replace(array_fill_keys(array_keys(MATERIAL_CATS), []), $mgroups)); ?>
    <?php if (count($mgroups) > 1): ?><nav class="vid-jump" aria-label="Druhy materiálů"><?php foreach ($mgroups as $ck => $fs): ?><a href="#m-<?= $ck ?>"><?= e(MATERIAL_CATS[$ck]) ?> <span><?= count($fs) ?></span></a><?php endforeach; ?></nav><?php endif; ?>
    <?php foreach ($mgroups as $ck => $fs): ?>
      <?php if (count($mgroups) > 1): ?><h2 class="vid-h" id="m-<?= $ck ?>"><span><?= e(MATERIAL_CATS[$ck]) ?></span><span class="vid-h-n"><?= count($fs) ?></span></h2><?php endif; ?>
      <div class="mat-grid">
        <?php foreach ($fs as $f): $ext = strtoupper(pathinfo($f['file'] ?: (string) $f['url'], PATHINFO_EXTENSION)) ?: 'WEB'; $u = $f['file'] ? media_url($f['file']) : (string) $f['url']; $local = (bool) $f['file']; ?>
          <article class="mat-card" <?= empty($seenMat[$f['id']]) ? 'id="file-' . (int) $f['id'] . '"' : '' ?>><?php $seenMat[$f['id']] = 1; ?>
            <a class="mat-cover" href="<?= e($u) ?>" target="_blank" rel="noopener" aria-label="Zobrazit <?= e($f['title']) ?>">
              <?php if ($f['thumb']): ?><img src="<?= e(media_url($f['thumb'])) ?>" alt="" loading="lazy"><?php else: ?><span class="mat-ext"><?= e($ext) ?></span><?php endif; ?>
              <span class="mat-badge"><?= e($ext) ?></span>
            </a>
            <div class="mat-body">
              <b><?= e($f['title']) ?></b>
              <?php if ($f['description']): ?><small><?= e($f['description']) ?></small><?php endif; ?>
              <?php $fc = mat_cats($f); if (count($fc) > 1): ?><small class="mat-also">také: <?= e(implode(', ', array_map(fn($c) => mb_strtolower(MATERIAL_CATS[$c]), array_diff($fc, [$ck])))) ?></small><?php endif; ?>
              <small class="mat-meta"><?= $local ? format_bytes((int) $f['size']) : 'odkaz na web zdroje' ?></small>
              <div class="mat-act"><a class="btn btn-ghost btn-sm" href="<?= e($u) ?>" target="_blank" rel="noopener"><?= $local ? 'Zobrazit' : 'Otevřít ↗' ?></a><?php if ($local): ?><a class="btn btn-sm" href="<?= e($u) ?>?dl=1"><?= icon('download', 16) ?>Stáhnout</a><?php endif; ?></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

  <?php elseif ($tab === 'videos'):
    $vgroups = [];
    foreach ($data['videos'] as $v) $vgroups[isset(VIDEO_CATS[$v['category'] ?? '']) ? $v['category'] : 'other'][] = $v;
    $vgroups = array_filter(array_replace(array_fill_keys(array_keys(VIDEO_CATS), []), $vgroups)); ?>
    <?php if (count($vgroups) > 1): ?><nav class="vid-jump" aria-label="Druhy videí"><?php foreach ($vgroups as $ck => $vs): ?><a href="#v-<?= $ck ?>"><?= e(VIDEO_CATS[$ck]) ?> <span><?= count($vs) ?></span></a><?php endforeach; ?></nav><?php endif; ?>
    <?php foreach ($vgroups as $ck => $vs): ?>
    <?php if (count($vgroups) > 1): ?><h2 class="vid-h" id="v-<?= $ck ?>"><span><?= e(VIDEO_CATS[$ck]) ?></span><span class="vid-h-n"><?= count($vs) ?> <?= cz_plural(count($vs), 'video', 'videa', 'videí') ?></span></h2><?php endif; ?>
    <div class="grid-2">
      <?php foreach ($vs as $v): ?>
        <div class="card" id="video-<?= (int) $v['id'] ?>">
          <?php $pl = video_player($v['provider'], $v['ref']); ?>
          <?php if ($pl['type'] === 'iframe'): ?>
            <div class="video" data-video-src="<?= e($pl['src']) ?>" data-video-id="<?= (int) $v['id'] ?>" role="button" tabindex="0" aria-label="Přehrát video <?= e($v['title']) ?>"><?php if ($pl['thumb']): ?><img src="<?= e($pl['thumb']) ?>" alt="" loading="lazy" onerror="this.remove()"><?php endif; ?><span class="play" aria-hidden="true"><?= icon('play', 24) ?></span></div>
          <?php elseif ($pl['type'] === 'file'): ?>
            <div class="video"><video controls preload="metadata" playsinline src="<?= e($pl['src']) ?>" data-video-id="<?= (int) $v['id'] ?>"></video></div>
          <?php else: ?>
            <a class="video video-ext" href="<?= e($pl['src']) ?>" target="_blank" rel="noopener" data-video-id="<?= (int) $v['id'] ?>"><span class="play"><?= icon('play', 24) ?></span><span class="video-ext-lbl">Přehrát na webu <?= e(preg_replace('~^www\.~', '', (string) parse_url($pl['src'], PHP_URL_HOST))) ?> ↗</span></a>
          <?php endif; ?>
          <div class="card-body"><h3 style="font-size:17px"><?= e($v['title']) ?></h3><?php if ($v['description']): ?><p class="card-desc"><?= e($v['description']) ?></p><?php endif; ?>
            <?php if ($pl['type'] === 'iframe'): ?><a class="video-out hint" href="<?= e($pl['watch']) ?>" target="_blank" rel="noopener">Nejde přehrát? Otevřít na <?= str_contains($pl['watch'], 'vimeo') ? 'Vimeu' : (str_contains($pl['watch'], 'youtube') ? 'YouTube' : 'webu zdroje') ?> ↗</a><?php endif; ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

  <?php elseif ($tab === 'links'):
    $lgroups = [];
    foreach ($data['links'] as $l) $lgroups['web'][] = $l;
    $lgroups = array_filter(array_replace(array_fill_keys(array_keys(LINK_CATS), []), $lgroups)); ?>
    <?php foreach ($lgroups as $ck => $ls): ?>
    <?php if (count($lgroups) > 1): ?><h2 class="vid-h"><?= e(LINK_CATS[$ck]) ?></h2><?php endif; ?>
    <div class="grid-2">
      <?php foreach ($ls as $l): $dl = $ck === 'download'; $host = preg_replace('~^www\.~', '', (string) parse_url($l['url'], PHP_URL_HOST)); ?>
        <a class="row" href="<?= e($l['url']) ?>" target="_blank" rel="noopener" data-link-id="<?= (int) $l['id'] ?>" style="text-decoration:none;color:var(--text);margin:0">
          <span class="row-ic <?= $dl ? 'pill-mint' : 'pill-blue' ?>"><?= icon($dl ? 'download' : 'link', 18) ?></span>
          <span class="row-main"><b><?= e($l['title']) ?></b><?php if ($l['description']): ?><small><?= e($l['description']) ?></small><?php endif; ?><small style="color:var(--link);font-weight:600"><?= e($host) ?><?php if ($dl && preg_match('~\.([a-z0-9]{2,4})([?#].*)?$~i', (string) parse_url($l['url'], PHP_URL_PATH), $em)): ?> · <?= e(strtoupper($em[1])) ?><?php endif; ?></small></span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

  <?php elseif ($tab === 'syllabus'): ?>
    <article class="panel prose syllabus"><?= simple_md((string) $s['syllabus']) ?></article>

  <?php elseif ($tab === 'outcomes'): $og = []; foreach ($data['outcomes'] as $o) $og[(string) $o['topic']][] = $o; ?>
    <section class="outcomes" data-outcomes="<?= (int) $s['id'] ?>">
      <div class="oc-progress panel">
        <div><b>Co už umím</b><p class="hint">Odškrtněte si, co zvládáte. Vidíte to jen vy (uloží se v tomto prohlížeči).</p></div>
        <div class="oc-meter"><div class="oc-bar"><span data-oc-bar style="width:0"></span></div><span class="oc-num" data-oc-num>0 z <?= count($data['outcomes']) ?></span></div>
      </div>
      <?php foreach ($og as $tp => $os): ?>
        <?php if ($tp !== '' || count($og) > 1): ?><h2 class="vid-h"><?= $tp !== '' ? e($tp) : 'Další' ?></h2><?php endif; ?>
        <div class="oc-list">
          <?php foreach ($os as $o): $href = outcome_href($o['link']); ?>
            <label class="oc-item" data-oc="<?= (int) $o['id'] ?>">
              <input type="checkbox" data-oc-check="<?= (int) $o['id'] ?>">
              <span class="oc-box" aria-hidden="true"><?= icon('check', 16) ?></span>
              <span class="oc-text"><?= e($o['text']) ?></span>
              <?php if ($href): ?><a class="oc-where" href="<?= e($href) ?>" <?= str_starts_with($href, 'http') ? 'target="_blank" rel="noopener"' : '' ?>>Kde to najdu ›</a><?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </section>

  <?php elseif ($tab === 'keys'): ?>
    <div class="search" style="margin-bottom:20px;max-width:420px"><label class="sr-only" for="kwq">Hledat pojem</label><?= icon('search') ?><input id="kwq" type="search" placeholder="Hledat pojem…" data-kw-search style="height:50px;box-shadow:none;border:1px solid var(--line);background:var(--surface);color:var(--text)"></div>
    <div class="kw-grid" data-kw-list>
      <?php $kwIcons = ['tag', 'book', 'star', 'search']; foreach ($data['keys'] as $i => $k): ?>
        <article class="kw kw-c<?= $i % 4 ?>" data-hay="<?= e(mb_strtolower($k['term'] . ' ' . $k['definition'])) ?>">
          <span class="kw-ic" aria-hidden="true"><?= icon($kwIcons[$i % 4], 22) ?></span>
          <div class="kw-tx"><h3><?= e($k['term']) ?></h3><?php if ($k['definition']): ?><p><?= e($k['definition']) ?></p><?php endif; ?></div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if (!$data['keys']): ?><p class="hint">Zatím tu nejsou žádné pojmy.</p><?php endif; ?>

  <?php elseif ($tab === 'maps'): ?>
    <div class="grid-2">
      <?php foreach ($data['maps'] as $m): $md = json_decode($m['data'], true) ?: []; $n = count(array_filter($md['nodes'] ?? [], fn($x) => ($x['type'] ?? 'text') !== 'group')); ?>
        <a class="card" href="<?= url("p/$sl/mapa/{$m['id']}") ?>">
          <div style="height:190px;background:var(--navy);display:flex;align-items:center;justify-content:center">
            <svg aria-hidden="true" width="300" height="160" viewBox="0 0 300 160" fill="none"><path d="M150 80 60 30M150 80 60 130M150 80 245 30M150 80 245 130" stroke="#5B9BFF" stroke-opacity=".6" stroke-width="1.5"/><rect x="105" y="62" width="90" height="36" rx="12" fill="#FFC940"/><g fill="rgba(255,255,255,.1)" stroke="rgba(255,255,255,.3)"><rect x="20" y="16" width="80" height="28" rx="10"/><rect x="20" y="116" width="80" height="28" rx="10"/><rect x="205" y="16" width="80" height="28" rx="10"/><rect x="205" y="116" width="80" height="28" rx="10"/></g></svg>
          </div>
          <div class="card-body"><h3 style="font-size:18px"><?= e($m['title']) ?></h3><p class="hint"><?= $n ?> <?= cz_plural($n, 'pojem', 'pojmy', 'pojmů') ?><?= $m['source'] === 'orgpad' ? ' · importováno z OrgPadu' : '' ?></p></div>
        </a>
      <?php endforeach; ?>
    </div>

  <?php elseif ($tab === 'tests'): ?>
    <?php foreach ($data['tests'] as $t): ?>
      <div class="row">
        <span class="row-ic pill-mint"><?= icon('check', 20) ?></span>
        <div class="row-main"><b><?= e($t['title']) ?></b><small><?php $nq = $t['pick_count'] > 0 ? min((int) $t['pick_count'], (int) $t['nq']) : (int) $t['nq']; ?><?= $nq ?> <?= cz_plural($nq, 'otázka', 'otázky', 'otázek') ?> · asi <?= max(2, (int) ceil($nq * 0.7)) ?> minut<?= $t['description'] ? ' · ' . e($t['description']) : '' ?></small><small data-best-for="<?= (int) $t['id'] ?>"></small></div>
        <a class="btn btn-sun" href="<?= url("p/$sl/test/{$t['id']}") ?>">Spustit test</a>
      </div>
    <?php endforeach; ?>

  <?php elseif ($tab === 'qa'): ?>
    <div class="cqa" data-cqa="<?= (int) $s['id'] ?>">
      <form class="cqa-ask panel" data-ask>
        <label for="cqa-text"><b>Zeptejte se vyučujícího</b></label>
        <textarea id="cqa-text" name="text" rows="3" maxlength="1000" placeholder="Co vám v kurzu není jasné? Než se zeptáte, podívejte se níž – možná už stejná otázka existuje a stačí jí dát 👍." required></textarea>
        <div class="cqa-ask-row">
          <label class="chk"><input type="checkbox" name="anon"> Zeptat se anonymně</label>
          <span class="hint" data-as></span>
          <button class="btn btn-sun" type="submit">Odeslat otázku</button>
        </div>
      </form>
      <div class="cqa-tools" data-tools hidden><input type="search" placeholder="Hledat v otázkách…" data-search aria-label="Hledat v otázkách"></div>
      <div data-list><p class="hint">Načítám otázky…</p></div>
    </div>
  <?php elseif ($tab === 'board'): ?>
    <?php partial('_board', ['notes' => $data['board']]); ?>
  <?php elseif ($tab === 'wall' || $tab === 'draw'): ?>
    <p class="hint" style="margin:0 0 12px"><?= $tab === 'wall' ? 'Sdílená nástěnka pro celý předmět – napište postřeh, nápad nebo otázku. Ostatní ho uvidí hned a můžou ho označit ❤️.' : 'Společná tabule pro celý předmět – kreslete, pište a vysvětlujte. Co nakreslíte, uvidí ostatní během chvilky.' ?></p>
    <div data-collab="<?= e($tab) ?>" data-board="<?= (int) $collab['id'] ?>" data-nick="<?= e($collab['nick']) ?>" data-title="<?= e(SECTIONS[$tab] . ' – ' . $s['name']) ?>" data-notitle="1"></div>
  <?php elseif ($tab === 'rating'): ?>
    <form class="crt panel" data-crt="<?= (int) $s['id'] ?>">
      <h2 class="crt-h">Jak hodnotíte předmět <?= e($s['name']) ?>?</h2>
      <p class="hint">Hodnocení je <b>anonymní</b> – vyučující nevidí, kdo ho napsal. Pomůže mu předmět zlepšit. Své hodnocení můžete později změnit.</p>
      <fieldset class="crt-stars" data-stars>
        <legend>Počet hvězdiček (1 = nejhorší, 10 = nejlepší)</legend>
        <div class="crt-row">
          <?php for ($i = 1; $i <= 10; $i++): ?><label class="crt-star" title="<?= $i ?> z 10"><input type="radio" name="stars" value="<?= $i ?>" required><span aria-hidden="true">★</span><span class="sr-only"><?= $i ?> z 10</span></label><?php endfor; ?>
          <output class="crt-val" data-val>–</output>
        </div>
      </fieldset>
      <label class="crt-f"><b>Co se vám na předmětu líbilo?</b> <span class="hint">(nepovinné)</span><textarea name="good" rows="3" maxlength="3000"></textarea></label>
      <label class="crt-f"><b>Co by šlo zlepšit?</b> <span class="hint">(nepovinné)</span><textarea name="improve" rows="3" maxlength="3000"></textarea></label>
      <div class="crt-foot"><span class="hint" data-state></span><button class="btn btn-sun" type="submit" data-send>Odeslat hodnocení</button></div>
    </form>
  <?php elseif ($tab === 'chat'): ?>
    <?php partial('_chat', ['s' => $s]); ?>
  <?php endif; ?>

  <?php if (!$tabs): ?><div class="empty">K tomuto předmětu zatím nejsou žádné materiály.</div><?php endif; ?>
  </div>
</main>
<?php if ($tab !== 'chat' && in_array('chat', $tabs, true)): ?>
  <a class="chat-fab" href="<?= url("p/$sl?tab=chat") ?>" aria-label="Chat k předmětu"><span class="b"><?= icon('chat', 20) ?></span>Chat<span class="n" data-chat-unread hidden></span></a>
<?php endif; ?>
<script src="<?= asset('js/slide-render.js') ?>" defer></script>
<script src="<?= asset('js/avatars.js') ?>" defer></script>
<?php if ($tab === 'chat'): ?><script src="<?= asset('js/chat.js') ?>" defer></script><?php endif; ?>
<?php if ($tab === 'qa'): ?><script src="<?= asset('js/subject-qa.js') ?>" defer></script><?php endif; ?>
<?php if ($tab === 'rating'): ?><script src="<?= asset('js/subject-rating.js') ?>" defer></script><?php endif; ?>
<?php if ($tab === 'wall' || $tab === 'draw'): ?><script src="<?= asset('js/collab.js') ?>" defer></script><?php endif; ?>
