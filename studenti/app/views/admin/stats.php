<?php $src = array_column($bySource, 'n', 'source'); $dev = array_column($byDevice, 'n', 'device'); ?>
<?php $nf = fn($x) => number_format((int) $x, 0, ',', ' '); $q = fn(array $o) => '?' . http_build_query(array_filter(array_merge(['dni' => $all ? 'vse' : $days, 'predmet' => $fsid ?: null], $o), fn($v) => $v !== null && $v !== '')); ?>
<div class="adm-head"><h1>Návštěvnost</h1>
  <div class="btnrow">
    <?php foreach ([7, 30, 90, 365] as $d): ?><a class="btn btn-sm <?= !$all && $days === $d ? '' : 'btn-ghost' ?>" href="<?= e($q(['dni' => $d])) ?>"><?= $d === 365 ? 'rok' : $d . ' dní' ?></a><?php endforeach; ?>
    <a class="btn btn-sm <?= $all ? '' : 'btn-ghost' ?>" href="<?= e($q(['dni' => 'vse'])) ?>">vše</a>
    <form method="get" style="display:inline"><input type="hidden" name="dni" value="<?= $all ? 'vse' : $days ?>"><select class="input st-subj" name="predmet" onchange="this.form.submit()"><option value="">všechny předměty</option><?php foreach ($subjAll as $so): ?><option value="<?= (int) $so['id'] ?>" <?= $fsid === (int) $so['id'] ? 'selected' : '' ?>><?= e($so['name']) ?></option><?php endforeach; ?></select></form>
    <a class="btn btn-ghost btn-sm" href="<?= e($q(['export' => 'csv'])) ?>"><?= icon('download', 16) ?>CSV</a></div></div>
<p class="hint" style="margin-bottom:14px">Měříme anonymně, bez cookies a bez ukládání IP adres. <b>Návštěva</b> = jeden člověk za den (kdo přijde zítra znovu, počítá se znovu), <b>zobrazení</b> = každé otevření stránky, prezentace, lekce…</p>
<div class="kpis st-kpis">
  <div class="kpi kpi-hi"><span>Dnes</span><b><?= $nf($kToday['u']) ?></b><small><?= $nf($kToday['n']) ?> zobrazení</small></div>
  <div class="kpi"><span>Včera</span><b><?= $nf($kYday['u']) ?></b><small><?= $nf($kYday['n']) ?> zobrazení</small></div>
  <div class="kpi"><span><?= $all ? 'Za celou dobu' : 'Za ' . ($days === 365 ? 'rok' : $days . ' dní') ?></span><b><?= $nf($kPeriod['u']) ?></b><small><?= $nf($kPeriod['n']) ?> zobrazení</small></div>
  <div class="kpi"><span>Celkem<?= $first ? ' od ' . e(date('j. n. Y', strtotime((string) $first))) : '' ?></span><b><?= $nf($kAll['u']) ?></b><small><?= $nf($kAll['n']) ?> zobrazení</small></div>
</div>
<section class="panel" style="margin:16px 0">
  <div class="st-head"><h3 style="margin:0">Návštěvnost v čase <span class="hint">· <?= ['day' => 'po dnech', 'week' => 'po týdnech', 'month' => 'po měsících'][$gran] ?></span></h3>
    <div class="bars-legend" style="margin:0"><span><i class="lg-v"></i>návštěvy</span><span><i class="lg-z"></i>zobrazení</span></div></div>
  <div class="st-chart" data-series='<?= e(json_encode($series)) ?>' data-gran="<?= $gran ?>"></div>
</section>
<div class="kpis kpis-small">
  <div class="kpi"><span>Web / sdílené / embed</span><b><?= (int) ($src['web'] ?? 0) ?> / <?= (int) ($src['share'] ?? 0) ?> / <?= (int) ($src['embed'] ?? 0) ?></b></div>
  <div class="kpi"><span>Mobil / tablet / počítač</span><b><?= (int) ($dev['mobile'] ?? 0) ?> / <?= (int) ($dev['tablet'] ?? 0) ?> / <?= (int) ($dev['desktop'] ?? 0) ?></b></div>
  <div class="kpi"><span>Špička (návštěvníků za hodinu)</span><b><?= (int) $peak ?></b></div>
</div>
<div style="height:16px"></div>
<div class="adm-grid">
  <section class="panel"><h3>Předměty</h3><table class="tbl"><thead><tr><th>Předmět</th><th>Zobrazení</th><th>Návštěvníci</th></tr></thead><tbody><?php foreach ($bySubject as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= $r['n'] ?></td><td><?= $r['u'] ?></td></tr><?php endforeach; ?></tbody></table></section>
  <section class="panel"><h3>Prezentace</h3><table class="tbl"><thead><tr><th>Prezentace</th><th>Zobrazení</th><th>Návštěvníci</th></tr></thead><tbody><?php foreach ($byPres as $r): ?><tr><td><a href="?dni=<?= $days ?>&p=<?= $r['id'] ?>#slajdy"><?= e($r['title']) ?></a></td><td><?= $r['n'] ?></td><td><?= $r['u'] ?></td></tr><?php endforeach; ?></tbody></table></section>
  <section class="panel"><h3>Materiály</h3><table class="tbl"><thead><tr><th>Soubor</th><th>Otevření / stažení</th></tr></thead><tbody><?php foreach ($downloads as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= $r['n'] ?></td></tr><?php endforeach; ?></tbody></table></section>
  <section class="panel"><h3>Cvičné testy</h3><table class="tbl"><thead><tr><th>Test</th><th>Pokusů</th><th>Průměr</th></tr></thead><tbody><?php foreach ($tests as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= $r['n'] ?></td><td><?= (int) $r['pct'] ?> %</td></tr><?php endforeach; ?></tbody></table></section>
</div>
<section class="panel" id="slajdy" style="margin-top:16px">
  <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center"><h3 style="margin:0">Kam studenti v prezentaci došli</h3>
    <form method="get"><input type="hidden" name="dni" value="<?= $days ?>"><select class="input" name="p" onchange="this.form.submit()" style="min-width:260px"><?php foreach ($presAll as $p): ?><option value="<?= $p['id'] ?>" <?= $pid === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['title']) ?></option><?php endforeach; ?></select></form></div>
  <?php if ($slideStats): $mx = max(1, ...array_column($slideStats, 'u')); $mt = max(1, ...array_column($slideStats, 't')); ?>
    <div class="funnel">
      <?php foreach ($slideStats as $r): ?><div class="fcol" title="Slajd <?= $r['n'] ?>: <?= $r['u'] ?> studentů, průměrně <?= $r['t'] ?> s"><span class="fu" style="height:<?= round($r['u'] / $mx * 100) ?>%"></span><span class="ft" style="height:<?= round($r['t'] / $mt * 100) ?>%"></span><i><?= $r['n'] ?></i></div><?php endforeach; ?>
    </div>
    <div class="bars-legend"><span><i class="lg1"></i>počet studentů na slajdu</span><span><i class="lg3"></i>průměrný čas na slajdu</span></div>
  <?php else: ?><p class="hint">Zatím žádná data.</p><?php endif; ?>
</section>

<script>
(function () {
  var box = document.querySelector('.st-chart'); if (!box) return;
  var S = JSON.parse(box.dataset.series || '[]'), gran = box.dataset.gran;
  if (!S.length || !S.some(function (r) { return r.n > 0; })) { box.innerHTML = '<p class="hint">Za toto období zatím žádná data.</p>'; return; }
  var M = ['led', 'úno', 'bře', 'dub', 'kvě', 'čvn', 'čvc', 'srp', 'zář', 'říj', 'lis', 'pro'];
  var lbl = function (d, long) { var t = new Date(d + 'T00:00:00'); if (gran === 'month') return M[t.getMonth()] + ' ' + t.getFullYear(); var s = t.getDate() + '. ' + (t.getMonth() + 1) + '.'; return gran === 'week' ? (long ? 'týden od ' + s + ' ' + t.getFullYear() : s) : (long ? ['ne', 'po', 'út', 'st', 'čt', 'pá', 'so'][t.getDay()] + ' ' + s + ' ' + t.getFullYear() : s); };
  function draw() {
    var W = box.clientWidth || 800, H = 260, L = 44, R = 12, T = 12, B = 30, iw = W - L - R, ih = H - T - B;
    var mx = Math.max(1, Math.max.apply(null, S.map(function (r) { return r.n; })));
    var step = Math.pow(10, Math.floor(Math.log10(mx))); var nice = [1, 2, 2.5, 5, 10].map(function (k) { return k * step; }).find(function (v) { return mx / v <= 5; }) || step * 10; var top = Math.ceil(mx / nice) * nice;
    var n = S.length, x = function (i) { return L + (n === 1 ? iw / 2 : i * iw / (n - 1)); }, y = function (v) { return T + ih - v / top * ih; };
    var path = function (k) { return S.map(function (r, i) { return (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(r[k]).toFixed(1); }).join(' '); };
    var h = '<svg viewBox="0 0 ' + W + ' ' + H + '" width="100%" height="' + H + '" role="img" aria-label="Graf návštěvnosti">';
    for (var g = 0; g <= top; g += nice) h += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + y(g) + '" y2="' + y(g) + '" class="st-grid"/><text x="' + (L - 8) + '" y="' + (y(g) + 4) + '" text-anchor="end" class="st-ax">' + g.toLocaleString('cs-CZ') + '</text>';
    var every = Math.max(1, Math.ceil(n / Math.max(2, Math.floor(iw / 70))));
    S.forEach(function (r, i) { if (i % every === 0 || i === n - 1 && (n - 1) % every > every / 2) h += '<text x="' + x(i) + '" y="' + (H - 8) + '" text-anchor="middle" class="st-ax">' + lbl(r.d) + '</text>'; });
    h += '<path d="' + path('u') + ' L' + x(n - 1) + ' ' + y(0) + ' L' + x(0) + ' ' + y(0) + 'Z" class="st-area"/>';
    h += '<path d="' + path('u') + '" class="st-line-v"/><path d="' + path('n') + '" class="st-line-z"/>';
    h += '<line class="st-guide" y1="' + T + '" y2="' + (T + ih) + '" style="display:none"/><circle class="st-dot-v" r="4" style="display:none"/><circle class="st-dot-z" r="3.5" style="display:none"/>';
    h += '<rect x="' + L + '" y="' + T + '" width="' + iw + '" height="' + ih + '" fill="transparent" class="st-hit"/></svg><div class="st-tip" hidden></div>';
    box.innerHTML = h;
    var svg = box.querySelector('svg'), tip = box.querySelector('.st-tip'), gl = svg.querySelector('.st-guide'), dv = svg.querySelector('.st-dot-v'), dz = svg.querySelector('.st-dot-z');
    function show(ev) {
      var r = svg.getBoundingClientRect(), px = (ev.clientX - r.left) * W / r.width, i = Math.round((px - L) / (n === 1 ? 1 : iw / (n - 1))); i = Math.max(0, Math.min(n - 1, i));
      var d = S[i]; gl.setAttribute('x1', x(i)); gl.setAttribute('x2', x(i)); gl.style.display = dv.style.display = dz.style.display = '';
      dv.setAttribute('cx', x(i)); dv.setAttribute('cy', y(d.u)); dz.setAttribute('cx', x(i)); dz.setAttribute('cy', y(d.n));
      tip.hidden = false; tip.innerHTML = '<b>' + lbl(d.d, true) + '</b><span><i class="lg-v"></i>' + d.u.toLocaleString('cs-CZ') + ' návštěv</span><span><i class="lg-z"></i>' + d.n.toLocaleString('cs-CZ') + ' zobrazení</span>';
      var tx = x(i) / W * r.width; tip.style.left = Math.min(r.width - tip.offsetWidth - 4, Math.max(4, tx + 12 - (tx > r.width * .6 ? tip.offsetWidth + 24 : 0))) + 'px';
    }
    var hit = svg.querySelector('.st-hit');
    hit.addEventListener('pointermove', show); hit.addEventListener('pointerdown', show);
    hit.addEventListener('pointerleave', function () { tip.hidden = true; gl.style.display = dv.style.display = dz.style.display = 'none'; });
  }
  draw(); var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(draw, 120); });
})();
</script>
