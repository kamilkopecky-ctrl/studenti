/* Vykreslení slajdu z JSON formátu (převod z PPTX). Sdílí prohlížeč, editor i embed. */
(function (global) {
  'use strict';

  var EMU_PER_PT = 12700;
  var WEIGHTS = { thin: 100, hairline: 100, extralight: 200, ultralight: 200, light: 300, regular: 400, normal: 400, book: 400, medium: 500, semibold: 600, demibold: 600, bold: 700, extrabold: 800, ultrabold: 800, black: 900, heavy: 900 };
  var STRETCH = { ultracondensed: '62.5%', extracondensed: '75%', condensed: '75%', semicondensed: '87.5%', semiexpanded: '112.5%', expanded: '125%', extraexpanded: '150%' };
  var ALIAS = { 'calibri': 'Carlito', 'calibri light': 'Carlito', 'cambria': 'Caladea', 'arial': 'Arimo', 'helvetica': 'Arimo', 'times new roman': 'Tinos', 'courier new': 'Cousine', 'segoe ui': 'Open Sans', 'aptos': 'Open Sans', 'aptos display': 'Open Sans', 'century gothic': 'Questrial', 'verdana': 'DejaVu Sans', 'tahoma': 'PT Sans', 'trebuchet ms': 'Fira Sans', 'georgia': 'Gelasio', 'franklin gothic': 'Libre Franklin', 'gill sans': 'Lato' };
  var VARIABLE = { 'Encode Sans': 'wdth,wght@75..125,100..900', 'Open Sans': 'ital,wdth,wght@0,75..100,300..800;1,75..100,300..800', 'Roboto': 'ital,wght@0,100..900;1,100..900', 'Montserrat': 'ital,wght@0,100..900;1,100..900', 'Inter': 'ital,wght@0,100..900;1,100..900', 'Raleway': 'ital,wght@0,100..900;1,100..900', 'Libre Franklin': 'ital,wght@0,100..900;1,100..900', 'Fira Sans': 'ital,wght@0,400;0,700;1,400;1,700', 'Lato': 'ital,wght@0,100;0,300;0,400;0,700;0,900;1,400;1,700', 'Plus Jakarta Sans': 'ital,wght@0,200..800;1,200..800', 'Source Sans 3': 'ital,wght@0,200..900;1,200..900', 'Oswald': 'wght@200..700', 'Playfair Display': 'ital,wght@0,400..900;1,400..900', 'Merriweather': 'ital,opsz,wght@0,18..144,300..900;1,18..144,300..900', 'Work Sans': 'ital,wght@0,100..900;1,100..900', 'Nunito': 'ital,wght@0,200..1000;1,200..1000', 'Poppins': 'ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,700' };
  var loaded = {};

  /** „Encode Sans SemiExpanded Black“ → {family:'Encode Sans', weight:900, stretch:'112.5%'} */
  function parseFont(name) {
    if (!name) return null;
    var words = name.replace(/([a-z])([A-Z])/g, '$1 $2').split(/\s+/);
    var weight = null, stretch = null, italic = false, fam = [];
    for (var i = 0; i < words.length; i++) {
      var w = words[i].toLowerCase();
      var two = i + 1 < words.length ? (w + words[i + 1].toLowerCase()) : '';
      if (i > 0 && STRETCH[two]) { stretch = STRETCH[two]; i++; continue; }
      if (i > 0 && WEIGHTS[two]) { weight = WEIGHTS[two]; i++; continue; }
      if (i > 0 && STRETCH[w]) { stretch = STRETCH[w]; continue; }
      if (i > 0 && WEIGHTS[w] && !(w === 'book' && fam.length === 0)) { weight = WEIGHTS[w]; continue; }
      if (i > 0 && (w === 'italic' || w === 'oblique')) { italic = true; continue; }
      fam.push(words[i]);
    }
    var family = fam.join(' ');
    var alias = ALIAS[family.toLowerCase()] || ALIAS[name.toLowerCase()];
    if (alias) { family = alias; }
    return { family: family, weight: weight, stretch: stretch, italic: italic };
  }

  function loadFont(family) {
    if (!family || loaded[family] || !global.SlideRender.googleFonts) return;
    loaded[family] = true;
    var spec = VARIABLE[family] || 'ital,wght@0,400;0,700;1,400;1,700';
    var link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(family).replace(/%20/g, '+') + ':' + spec + '&display=swap';
    link.onerror = function () { link.remove(); };
    document.head.appendChild(link);
  }

  function el(tag, cls, style) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (style) e.setAttribute('style', style);
    return e;
  }

  function cssColor(c) {
    if (!c) return '';
    if (c.length === 9) { // #RRGGBBAA
      var a = parseInt(c.slice(7, 9), 16) / 255;
      return 'rgba(' + parseInt(c.slice(1, 3), 16) + ',' + parseInt(c.slice(3, 5), 16) + ',' + parseInt(c.slice(5, 7), 16) + ',' + a.toFixed(3) + ')';
    }
    return c;
  }

  var CLIP = {
    triangle: 'polygon(50% 0,100% 100%,0 100%)', rtTriangle: 'polygon(0 0,100% 100%,0 100%)', diamond: 'polygon(50% 0,100% 50%,50% 100%,0 50%)',
    parallelogram: 'polygon(25% 0,100% 0,75% 100%,0 100%)', trapezoid: 'polygon(25% 0,75% 0,100% 100%,0 100%)',
    homePlate: 'polygon(0 0,82% 0,100% 50%,82% 100%,0 100%)', pentagon: 'polygon(0 0,82% 0,100% 50%,82% 100%,0 100%)',
    chevron: 'polygon(0 0,82% 0,100% 50%,82% 100%,0 100%,18% 50%)', hexagon: 'polygon(25% 0,75% 0,100% 50%,75% 100%,25% 100%,0 50%)',
    octagon: 'polygon(29% 0,71% 0,100% 29%,100% 71%,71% 100%,29% 100%,0 71%,0 29%)',
    rightArrow: 'polygon(0 25%,62% 25%,62% 0,100% 50%,62% 100%,62% 75%,0 75%)', leftArrow: 'polygon(100% 25%,38% 25%,38% 0,0 50%,38% 100%,38% 75%,100% 75%)',
    upArrow: 'polygon(25% 100%,25% 38%,0 38%,50% 0,100% 38%,75% 38%,75% 100%)', downArrow: 'polygon(25% 0,75% 0,75% 62%,100% 62%,50% 100%,0 62%,25% 62%)',
    bentUpArrow: 'polygon(0 75%,62% 75%,62% 25%,50% 25%,75% 0,100% 25%,87% 25%,87% 100%,0 100%)',
    star5: 'polygon(50% 0,61% 35%,98% 35%,68% 57%,79% 91%,50% 70%,21% 91%,32% 57%,2% 35%,39% 35%)',
    plus: 'polygon(35% 0,65% 0,65% 35%,100% 35%,100% 65%,65% 65%,65% 100%,35% 100%,35% 65%,0 65%,0 35%,35% 35%)',
    flowChartTerminator: 'inset(0 round 50%)', snip1Rect: 'polygon(0 0,84% 0,100% 16%,100% 100%,0 100%)'
  };
  var LINE_GEOMS = { line: 1, straightConnector1: 1, bentConnector2: 1, bentConnector3: 1, bentConnector4: 1, bentConnector5: 1, curvedConnector2: 1, curvedConnector3: 1, curvedConnector4: 1, curvedConnector5: 1 };

  function placeBox(node, e) {
    var s = 'left:' + e.x + '%;top:' + e.y + '%;width:' + e.w + '%;height:' + e.h + '%;';
    var tr = [];
    if (e.rot) tr.push('rotate(' + e.rot + 'deg)');
    if (e.flipH && e.type !== 'line') tr.push('scaleX(-1)');
    if (e.flipV && e.type !== 'line') tr.push('scaleY(-1)');
    if (tr.length) s += 'transform:' + tr.join(' ') + ';';
    node.style.cssText += s;
  }

  /** odkaz: webová adresa do nové karty, #… = skok v prezentaci */
  function linkHref(l) { l = String(l || '').trim(); if (/^www\./i.test(l)) l = 'https://' + l; return l; }
  function wireLink(a, l, ctx) {
    l = linkHref(l);
    if (l.charAt(0) === '#') {
      a.href = '#';
      a.addEventListener('click', function (ev) { ev.preventDefault(); ev.stopPropagation(); if (ctx.onLink) ctx.onLink(l); });
    } else if (/^(https?:|mailto:)/i.test(l)) { a.href = l; a.target = '_blank'; a.rel = 'noopener'; a.addEventListener('click', function (ev) { ev.stopPropagation(); }); }
  }
  function runNode(r, ctx) {
    var hasLink = !!r.link;
    var n = el(hasLink ? 'a' : 'span');
    if (hasLink) n.className = 'sr-link';
    var st = '';
    var size = r.size || ctx.defaultSize;
    st += 'font-size:' + (size / ctx.hPt * 100).toFixed(3) + 'cqh;';
    var f = parseFont(r.font);
    if (f) {
      loadFont(f.family);
      st += "font-family:'" + f.family.replace(/'/g, '') + "',Carlito,Arimo,system-ui,sans-serif;";
      if (f.stretch) st += 'font-stretch:' + f.stretch + ';';
      var w = +r.w || f.weight || 400; // r.w = tloušťka zvolená v editoru (100–900) má přednost před názvem písma
      if (r.b) w = Math.max(w, 700);
      st += 'font-weight:' + w + ';';
      if (f.italic) st += 'font-style:italic;';
    } else if (+r.w) st += 'font-weight:' + Math.max(+r.w, r.b ? 700 : 0) + ';';
    else if (r.b) st += 'font-weight:700;';
    if (r.i) st += 'font-style:italic;';
    var dec = [];
    if (r.u) dec.push('underline');
    if (r.s) dec.push('line-through');
    if (dec.length) st += 'text-decoration:' + dec.join(' ') + ';';
    if (r.color) st += 'color:' + cssColor(r.color) + ';';
    if (r.hl) st += 'background:' + cssColor(r.hl) + ';';
    if (r.spc) st += 'letter-spacing:' + (r.spc / ctx.hPt * 100).toFixed(4) + 'cqh;';
    if (r.baseline) st += 'vertical-align:' + (r.baseline > 0 ? 'super' : 'sub') + ';font-size:' + (size * 0.65 / ctx.hPt * 100).toFixed(3) + 'cqh;';
    n.setAttribute('style', st);
    n.textContent = r.t;
    if (hasLink) {
      if (ctx.editable) { n.setAttribute('href', r.link); n.title = r.link; } // v editoru jen značka (klik nic neotevře)
      else wireLink(n, r.link, ctx);
    }
    return n;
  }

  function paragraphs(container, paras, ctx, tbg) {
    (paras || []).forEach(function (p, pi) {
      var pn = el('p', 'sr-p');
      if (ctx.editable) pn.dataset.pi = pi;
      var st = 'margin:0;';
      if (p.align) st += 'text-align:' + p.align + ';';
      if (p.linePt) st += 'line-height:' + (p.linePt / ctx.hPt * 100).toFixed(3) + 'cqh;';
      else st += 'line-height:' + (p.lineH ? (1.2 * p.lineH).toFixed(2) : '1.2') + ';';
      if (p.spAfter && pi < paras.length - 1) st += 'margin-bottom:' + (p.spAfter / ctx.hPt * 100).toFixed(3) + 'cqh;';
      if (p.spBefore && pi > 0) st += 'margin-top:' + (p.spBefore / ctx.hPt * 100).toFixed(3) + 'cqh;';
      var marL = p.marL != null ? p.marL : (p.bullet ? 2 + (p.lvl || 0) * 3 : (p.lvl || 0) * 3);
      if (marL) st += 'padding-left:' + marL + 'cqw;';
      if (p.bullet) st += 'text-indent:' + (p.indent != null ? p.indent : -2) + 'cqw;';
      else if (p.indent) st += 'text-indent:' + p.indent + 'cqw;';
      if (p.empty) st += 'font-size:' + (p.empty / ctx.hPt * 100).toFixed(3) + 'cqh;min-height:1.2em;';
      pn.setAttribute('style', st);
      if (p.bullet && p.runs && p.runs.length) {
        var first = p.runs[0];
        var b = el('span', 'sr-bullet');
        b.textContent = p.bullet + ' ';
        var bs = 'display:inline-block;min-width:' + Math.abs(p.indent != null ? p.indent : -2) + 'cqw;text-indent:0;';
        bs += 'font-size:' + ((first.size || ctx.defaultSize) / ctx.hPt * 100).toFixed(3) + 'cqh;';
        if (p.buColor || first.color) bs += 'color:' + cssColor(p.buColor || first.color) + ';';
        b.setAttribute('style', bs);
        pn.appendChild(b);
      }
      var strut = null;
      (p.runs || []).forEach(function (r, ri) {
        if (r.t === '\n') { pn.appendChild(document.createElement('br')); return; }
        var rn = runNode(r, ctx);
        if (ctx.editable) rn.dataset.ri = ri;
        if (!strut && r.t && r.t.trim()) strut = rn;
        pn.appendChild(rn);
      });
      // „podpěra“ řádku má stejné písmo jako text – jinak se řádky s jiným písmem (např. Montserrat) roztahují
      if (strut && !p.empty) { if (strut.style.fontSize) pn.style.fontSize = strut.style.fontSize; if (strut.style.fontFamily) pn.style.fontFamily = strut.style.fontFamily; }
      if (!p.runs || !p.runs.length) pn.appendChild(document.createElement('br'));
      // pozadí textu po řádcích (efekt z Canvy): obsah odstavce zabalíme do zaobleného pruhu
      if (tbg && p.runs && p.runs.some(function (r) { return r.t && r.t.trim(); })) {
        var wrap = el('span', 'sr-tbg', 'background:' + cssColor(tbg.c) + ';padding:' + (tbg.y != null ? tbg.y : 0.1) + 'em ' + (tbg.x != null ? tbg.x : 0.3) + 'em;border-radius:' + (tbg.r != null ? tbg.r : 0.3) + 'em;-webkit-box-decoration-break:clone;box-decoration-break:clone;');
        while (pn.firstChild) wrap.appendChild(pn.firstChild);
        pn.appendChild(wrap);
        // vodorovné odsazení pruhu nesmí posunout písmo ani zkrátit řádky
        var mx = (tbg.x != null ? tbg.x : 0.3) + 'em';
        pn.style.marginLeft = '-' + mx; pn.style.marginRight = '-' + mx;
      }
      container.appendChild(pn);
    });
  }

  function shapeBg(node, e, ctx) {
    var st = '';
    if (e.gradient) st += 'background:' + e.gradient + ';';
    else if (e.fill) st += 'background:' + cssColor(e.fill) + ';';
    if (e.fillImage) st += 'background:url("' + ctx.media + e.fillImage + '") center/cover no-repeat;';
    if (e.line && !CLIP[e.geom]) st += 'border:' + Math.max(0.5, e.line.w) / ctx.hPt * 100 + 'cqh ' + (e.line.dash ? 'dashed ' : 'solid ') + cssColor(e.line.color) + ';';
    if (e.geom === 'ellipse') st += 'border-radius:50%;';
    else if (e.radius) st += 'border-radius:' + e.radius + 'cqh;';
    else if (e.geom === 'flowChartTerminator') st += 'border-radius:999px;';
    if (CLIP[e.geom] && e.geom !== 'flowChartTerminator') st += 'clip-path:' + CLIP[e.geom] + ';';
    node.style.cssText += st;
  }

  /** body čáry v procentech slajdu: [x1, y1, x2, y2] (začátek → konec) */
  function linePts(e) {
    return [e.flipH ? e.x + e.w : e.x, e.flipV ? e.y + e.h : e.y, e.flipH ? e.x : e.x + e.w, e.flipV ? e.y : e.y + e.h];
  }
  /** cesta čáry v souřadnicích SVG (sx, sy = šířka a výška slajdu v jednotkách SVG) */
  function lineD(e, sx, sy) {
    var p = linePts(e), x1 = p[0] * sx / 100, y1 = p[1] * sy / 100, x2 = p[2] * sx / 100, y2 = p[3] * sy / 100, mx = (x1 + x2) / 2;
    if (e.geom === 'bentConnector3') return 'M' + x1 + ' ' + y1 + ' H' + mx + ' V' + y2 + ' H' + x2;
    if (e.geom === 'bentConnector2') return 'M' + x1 + ' ' + y1 + ' H' + x2 + ' V' + y2;
    if (e.geom === 'curvedConnector3') return 'M' + x1 + ' ' + y1 + ' C' + mx + ' ' + y1 + ' ' + mx + ' ' + y2 + ' ' + x2 + ' ' + y2;
    return 'M' + x1 + ' ' + y1 + ' L' + x2 + ' ' + y2;
  }
  var ARROW = { sm: 2.6, med: 3.6, lg: 5 };
  function lineNode(e, ctx) {
    // čára se kreslí do SVG přes celý slajd ve skutečném poměru stran, takže tloušťka i šipky sedí
    var n = el('div', 'sr-el sr-line', 'left:0;top:0;width:100%;height:100%;pointer-events:none;');
    var SW = BASE, SH = ctx.Hpx, ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 ' + SW + ' ' + SH);
    svg.setAttribute('style', 'position:absolute;inset:0;width:100%;height:100%;overflow:visible;pointer-events:none');
    var L = e.line || {}, c = cssColor(L.color || '#000000');
    var wpx = Math.max(0.75, (L.w || 1) / ctx.hPt * SH);
    var d = lineD(e, SW, SH);
    var path = document.createElementNS(ns, 'path');
    path.setAttribute('d', d); path.setAttribute('class', 'sr-line-path');
    if (e.rot) path.setAttribute('transform', 'rotate(' + e.rot + ' ' + ((e.x + e.w / 2) * SW / 100) + ' ' + ((e.y + e.h / 2) * SH / 100) + ')');
    path.setAttribute('stroke', c); path.setAttribute('fill', 'none');
    path.setAttribute('stroke-width', wpx.toFixed(2));
    path.setAttribute('stroke-linecap', L.dash === 'dot' ? 'round' : 'butt');
    if (L.dash) path.setAttribute('stroke-dasharray', L.dash === 'dot' ? '0 ' + (wpx * 2.2).toFixed(2) : (wpx * 4).toFixed(2) + ' ' + (wpx * 3).toFixed(2));
    if (L.arrowEnd || L.arrowStart) {
      var id = 'ah' + Math.random().toString(36).slice(2, 8), sz = ARROW[L.arrowSize] || ARROW.med;
      var defs = document.createElementNS(ns, 'defs');
      defs.innerHTML = '<marker id="' + id + '" viewBox="0 0 10 10" refX="7" refY="5" markerUnits="strokeWidth" markerWidth="' + sz + '" markerHeight="' + sz + '" orient="auto-start-reverse"><path d="M0 0L10 5L0 10z" fill="' + c + '"/></marker>';
      svg.appendChild(defs);
      if (L.arrowEnd) path.setAttribute('marker-end', 'url(#' + id + ')');
      if (L.arrowStart) path.setAttribute('marker-start', 'url(#' + id + ')');
    }
    svg.appendChild(path);
    if (ctx.editable) { // široká neviditelná stopa, aby šlo čáru chytit myší
      var hit = document.createElementNS(ns, 'path');
      hit.setAttribute('d', d); hit.setAttribute('class', 'sr-line-hit');
      hit.setAttribute('stroke', 'transparent'); hit.setAttribute('fill', 'none'); hit.setAttribute('stroke-width', Math.max(14, wpx + 10));
      hit.setAttribute('style', 'pointer-events:stroke;cursor:move');
      if (e.rot) hit.setAttribute('transform', path.getAttribute('transform'));
      svg.appendChild(hit);
    }
    n.appendChild(svg);
    return n;
  }

  /** Zvuk na slajdu: ikona (obrázek z PowerPointu nebo reproduktor), klik = přehrát / zastavit. */
  function audioNode(e, ctx) {
    var n = el('div', 'sr-el sr-audio');
    placeBox(n, e);
    var url = /^https?:/i.test(e.src || '') ? e.src : ctx.media + (e.src || '');
    var b = el('button', 'sr-audio-btn', 'position:absolute;inset:0;width:100%;height:100%;border:0;padding:0;background:transparent;cursor:pointer;display:flex;align-items:center;justify-content:center');
    b.type = 'button'; b.setAttribute('aria-label', 'Přehrát zvuk');
    if (e.poster) { var im = el('img', '', 'width:100%;height:100%;object-fit:contain;pointer-events:none'); im.src = ctx.media + e.poster; im.alt = ''; b.appendChild(im); }
    else b.innerHTML = '<svg viewBox="0 0 24 24" style="width:70%;height:70%;max-width:64px;max-height:64px" fill="none" stroke="#0F2747" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H2v6h4l5 4z" fill="#FFC940"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/></svg>';
    n.appendChild(b);
    if (ctx.editable) { var lb = el('span', 'sr-video-lbl'); lb.textContent = '🔊 Zvuk' + (e.autoplay ? ' · automaticky' : ''); n.appendChild(lb); if (e.hideIcon) n.style.outline = '2px dashed #9AA7BD'; return n; }
    if (ctx.lazy) { if (e.hideIcon) n.style.visibility = 'hidden'; return n; }
    var a = el('audio'); a.preload = 'auto'; a.src = url; if (e.loop) a.loop = true; n.appendChild(a);
    if (e.hideIcon) { n.style.opacity = '0'; n.style.pointerEvents = 'none'; }
    var sync = function () { n.classList.toggle('playing', !a.paused); b.setAttribute('aria-label', a.paused ? 'Přehrát zvuk' : 'Zastavit zvuk'); };
    a.addEventListener('play', sync); a.addEventListener('pause', sync); a.addEventListener('ended', sync);
    b.addEventListener('click', function (ev) { ev.preventDefault(); ev.stopPropagation(); if (a.paused) { a.currentTime = a.ended ? 0 : a.currentTime; a.play().catch(function () {}); } else a.pause(); });
    if (e.autoplay) { n.dataset.auto = '1'; } if (e.autoplay) setTimeout(function () { if (n.isConnected && n.style.visibility !== 'hidden') a.play().catch(function () { if (e.hideIcon) { n.style.opacity = ''; n.style.pointerEvents = ''; } }); }, 350);
    return n;
  }

  function imageNode(e, ctx) {
    var n = el('div', 'sr-el sr-img');
    placeBox(n, e);
    n.style.overflow = 'hidden';
    if (e.geom === 'ellipse') n.style.borderRadius = '50%';
    else if (e.radius) n.style.borderRadius = e.radius + 'cqh';
    if (e.opacity != null) n.style.opacity = e.opacity;
    if (e.blend) n.style.mixBlendMode = e.blend;
    var img = el('img');
    img.src = ctx.media + e.src;
    img.alt = e.alt || '';
    img.loading = ctx.lazy ? 'lazy' : 'eager';
    img.decoding = 'async';
    img.draggable = false;
    var c = e.crop || [0, 0, 0, 0];
    var cw = 1 - c[0] - c[2], ch = 1 - c[1] - c[3];
    img.setAttribute('style', 'position:absolute;max-width:none;width:' + (100 / cw).toFixed(3) + '%;height:' + (100 / ch).toFixed(3) + '%;left:' + (-c[0] / cw * 100).toFixed(3) + '%;top:' + (-c[1] / ch * 100).toFixed(3) + '%;');
    n.appendChild(img);
    if (e.line) n.style.boxShadow = 'inset 0 0 0 ' + (e.line.w / ctx.hPt * 100).toFixed(3) + 'cqh ' + cssColor(e.line.color);
    return n;
  }

  // video na slajdu: YouTube / Vimeo / MP4 (odkaz nebo nahraný soubor); přehraje se až po kliknutí
  function ytId(u) { var m = /(?:youtu\.be\/|[?&]v=|\/embed\/|\/shorts\/|\/live\/)([A-Za-z0-9_-]{11})/.exec(u || ''); return m ? m[1] : null; }
  function vimeoId(u) { var m = /vimeo\.com\/(?:video\/)?(\d+)/.exec(u || ''); return m ? m[1] : null; }
  // 3D model (GLB) – interaktivní prohlížeč <model-viewer> (Google, Apache 2.0) se načte, až je potřeba
  var mvLoading = null;
  function loadModelViewer() {
    if (global.customElements && customElements.get('model-viewer')) return;
    if (mvLoading) return;
    var base = (global.PST && global.PST.base) || '';
    mvLoading = document.createElement('script');
    mvLoading.src = (global.SlideRender.modelViewerUrl || (base + '/assets/vendor/model-viewer/model-viewer.min.js'));
    document.head.appendChild(mvLoading);
  }
  function modelNode(e, ctx) {
    var n = el('div', 'sr-el sr-model');
    placeBox(n, e);
    n.style.overflow = 'hidden';
    if (e.radius) n.style.borderRadius = e.radius + 'cqh';
    if (e.bg) n.style.background = cssColor(e.bg);
    var poster = e.poster ? ctx.media + e.poster : '';
    if (ctx.lazy) { // miniatury: jen náhled
      n.style.background = (e.bg ? cssColor(e.bg) : '#eef2f8') + (poster ? ' url("' + poster + '") center/contain no-repeat' : '');
      if (!poster) { var ic = el('span', 'sr-model-ic'); ic.textContent = '3D'; n.appendChild(ic); }
      return n;
    }
    loadModelViewer();
    var mv = document.createElement('model-viewer');
    mv.setAttribute('src', ctx.media + e.src);
    if (poster) mv.setAttribute('poster', poster);
    mv.setAttribute('alt', e.alt || '3D model');
    mv.setAttribute('shadow-intensity', '1');
    mv.setAttribute('exposure', String(e.exposure || 1));
    mv.setAttribute('loading', 'eager');
    if (e.rotate) mv.setAttribute('auto-rotate', '');
    mv.setAttribute('style', 'width:100%;height:100%;display:block;background:transparent;--poster-color:transparent;');
    // animace uložená v modelu (např. bijící srdce)
    if (e.anim) { mv.setAttribute('autoplay', ''); if (e.animName) mv.setAttribute('animation-name', e.animName); }
    // popisky na modelu – drží na svém místě i při otáčení
    (e.hotspots || []).forEach(function (h, i) {
      var b = el('button', 'sr-hs');
      b.type = 'button';
      b.setAttribute('slot', 'hotspot-' + (i + 1));
      b.setAttribute('data-position', h.pos);
      if (h.normal) b.setAttribute('data-normal', h.normal);
      b.setAttribute('data-visibility-attribute', 'visible');
      var dot = el('span', 'sr-hs-dot'); dot.textContent = String(i + 1); b.appendChild(dot);
      if (h.t) { var lb = el('span', 'sr-hs-lbl'); lb.textContent = h.t; b.appendChild(lb); }
      if (h.d) {
        var tip = el('span', 'sr-hs-tip'); tip.textContent = h.d; b.appendChild(tip);
        b.setAttribute('aria-expanded', 'false');
        if (!ctx.editable) b.addEventListener('click', function (ev) { ev.stopPropagation(); var o = b.getAttribute('aria-expanded') !== 'true'; mv.querySelectorAll('.sr-hs').forEach(function (x) { x.setAttribute('aria-expanded', 'false'); }); b.setAttribute('aria-expanded', o ? 'true' : 'false'); });
      }
      b.title = (h.t || '') + (h.d ? ' – ' + h.d : '');
      mv.appendChild(b);
    });
    if (ctx.editable) {
      mv.style.pointerEvents = 'none'; // v editoru jde prvek posouvat; otáčí se v náhledu a v prezentaci
      var lb = el('span', 'sr-video-lbl'); lb.textContent = '🧊 3D model' + (e.hotspots && e.hotspots.length ? ' · ' + e.hotspots.length + ' popisků' : '') + (e.anim ? ' · animace' : ''); n.appendChild(mv); n.appendChild(lb); return n;
    }
    mv.setAttribute('camera-controls', '');
    mv.setAttribute('touch-action', 'none');
    mv.setAttribute('interaction-prompt', 'auto');
    mv.setAttribute('ar', ''); mv.setAttribute('ar-modes', 'webxr scene-viewer quick-look');
    n.appendChild(mv);
    if (e.anim) {
      // zastavení / spuštění animace
      var pb = el('button', 'sr-model-play'); pb.type = 'button'; pb.textContent = '⏸'; pb.setAttribute('aria-label', 'Zastavit animaci');
      pb.addEventListener('click', function (ev) {
        ev.stopPropagation();
        if (mv.paused) { mv.play(); pb.textContent = '⏸'; pb.setAttribute('aria-label', 'Zastavit animaci'); }
        else { mv.pause(); pb.textContent = '▶'; pb.setAttribute('aria-label', 'Spustit animaci'); }
      });
      n.appendChild(pb);
    }
    var hint = el('span', 'sr-model-hint'); hint.textContent = '↻ táhněte · zoom kolečkem / prsty' + (e.hotspots && e.hotspots.some(function (h) { return h.d; }) ? ' · klikněte na čísla' : ''); n.appendChild(hint);
    // ovládání modelu nesmí listovat slajdy
    ['pointerdown', 'touchstart', 'touchend', 'click', 'wheel'].forEach(function (t) { n.addEventListener(t, function (ev) { ev.stopPropagation(); }, { passive: true }); });
    mv.addEventListener('click', function () { mv.querySelectorAll('.sr-hs[aria-expanded="true"]').forEach(function (x) { x.setAttribute('aria-expanded', 'false'); }); });
    return n;
  }

  function videoNode(e, ctx) {
    var n = el('div', 'sr-el sr-video');
    placeBox(n, e);
    var src = e.src || '', y = ytId(src), v = vimeoId(src), file = !y && !v;
    var url = file && !/^https?:/i.test(src) ? ctx.media + src : src;
    var thumb = e.poster ? ctx.media + e.poster : (y ? 'https://i.ytimg.com/vi/' + y + '/hqdefault.jpg' : (v ? 'https://vumbnail.com/' + v + '.jpg' : ''));
    n.setAttribute('style', n.getAttribute('style') + 'overflow:hidden;background:#0b1424 center/cover no-repeat;border-radius:' + (e.radius || 1) + 'cqh;' + (thumb ? 'background-image:url(' + thumb + ');' : ''));
    var play = el('button', 'sr-video-play'); play.type = 'button'; play.setAttribute('aria-label', 'Přehrát video');
    play.innerHTML = '<span></span>';
    if (file && !thumb && !ctx.lazy) { // MP4: první snímek jako náhled (i v editoru)
      var pv = el('video', '', 'position:absolute;inset:0;width:100%;height:100%;object-fit:cover;pointer-events:none'); pv.src = url + '#t=0.5'; pv.preload = 'metadata'; pv.muted = true; n.appendChild(pv);
    }
    n.appendChild(play);
    if (ctx.editable) { var lb = el('span', 'sr-video-lbl'); lb.textContent = '▶ Video' + (y ? ' (YouTube)' : v ? ' (Vimeo)' : ''); n.appendChild(lb); return n; }
    if (ctx.lazy) return n;
    var start = function (ev) {
      if (ev) { ev.preventDefault(); ev.stopPropagation(); }
      n.innerHTML = '';
      var p;
      if (y || v) {
        p = el('iframe', '', 'position:absolute;inset:0;width:100%;height:100%;border:0');
        p.src = y ? 'https://www.youtube-nocookie.com/embed/' + y + '?autoplay=1&rel=0&playsinline=1' : 'https://player.vimeo.com/video/' + v + '?autoplay=1&dnt=1';
        p.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture'; p.allowFullscreen = true; p.referrerPolicy = 'strict-origin-when-cross-origin'; p.title = 'Video';
      } else {
        p = el('video', '', 'position:absolute;inset:0;width:100%;height:100%;background:#000');
        p.src = url; p.controls = true; p.autoplay = true; p.playsInline = true; if (e.loop) p.loop = true;
      }
      n.appendChild(p);
    };
    play.addEventListener('click', start);
    n.addEventListener('click', function (ev) { if (!n.querySelector('iframe,video[controls]')) start(ev); else ev.stopPropagation(); });
    return n;
  }

  function tableNode(e, ctx) {
    var n = el('div', 'sr-el sr-table');
    placeBox(n, e);
    var t = el('table', '', 'width:100%;height:100%;border-collapse:collapse;table-layout:fixed;');
    var cg = el('colgroup');
    (e.cols || []).forEach(function (w) { var c = el('col'); c.style.width = w + '%'; cg.appendChild(c); });
    t.appendChild(cg);
    (e.rows || []).forEach(function (row, ri) {
      var tr = el('tr');
      if (e.rowH) tr.style.height = e.rowH[ri] + '%';
      row.forEach(function (cell) {
        if (cell.skip) return;
        var td = el('td');
        if (cell.span) td.colSpan = cell.span;
        if (cell.rspan) td.rowSpan = cell.rspan;
        var bg = cell.fill ? cssColor(cell.fill) : (e.headRow && ri === 0 ? '#4472C4' : (e.banded && ri % 2 ? '#E9EBF5' : '#CFD5EA'));
        td.setAttribute('style', 'border:1px solid #fff;padding:0.6cqh 0.8cqw;vertical-align:middle;background:' + bg + ';' + (e.headRow && ri === 0 && !cell.fill ? 'color:#fff;font-weight:700;' : ''));
        paragraphs(td, cell.paras, ctx);
        tr.appendChild(td);
      });
      t.appendChild(tr);
    });
    n.appendChild(t);
    return n;
  }

  // vlastní tvar z PowerPointu (custGeom) – SVG cesta roztažená na rozměr tvaru
  function custShape(n, e, ctx) {
    var ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 ' + e.path.w + ' ' + e.path.h);
    svg.setAttribute('preserveAspectRatio', 'none');
    svg.setAttribute('style', 'position:absolute;inset:0;width:100%;height:100%;overflow:visible;pointer-events:none');
    var path = document.createElementNS(ns, 'path');
    path.setAttribute('d', e.path.d);
    var fill = (!e.path.noFill && (e.fill || e.gradient)) ? cssColor(e.fill || '#000') : 'none';
    path.setAttribute('fill', fill);
    if (e.opacity != null) path.setAttribute('fill-opacity', e.opacity);
    if (e.line) {
      path.setAttribute('stroke', cssColor(e.line.color));
      path.setAttribute('stroke-width', Math.max(0.5, e.line.w) / ctx.hPt * ctx.Hpx);
      path.setAttribute('vector-effect', 'non-scaling-stroke');
      if (e.line.dash) path.setAttribute('stroke-dasharray', '6 4');
    }
    svg.appendChild(path);
    n.appendChild(svg);
  }

  /** záře kolem písmen (ne kolem rámečku): několik rozmazaných stínů textu ve stejné barvě; s = 1–10 */
  // s = velikost 1–10, d = hustota 1–5 (kolik vrstev je přímo u písmen), o = krytí 10–100 %, x/y = posun −10…10 (stín)
  function glowShadow(g) {
    var s = Math.max(1, Math.min(10, +g.s || 4)), b = s * 0.22, d = Math.max(1, Math.min(5, +g.d || 2));
    var o = g.o == null ? 100 : Math.max(10, Math.min(100, +g.o)), c = cssColor(g.c);
    if (o < 100) { var h = String(g.c).replace('#', '').slice(0, 6); if (h.length === 6) c = 'rgba(' + parseInt(h.slice(0, 2), 16) + ',' + parseInt(h.slice(2, 4), 16) + ',' + parseInt(h.slice(4, 6), 16) + ',' + (o / 100).toFixed(2) + ')'; }
    var x = ((+g.x || 0) * 0.12).toFixed(2) + 'cqh', y = ((+g.y || 0) * 0.12).toFixed(2) + 'cqh', L = [];
    for (var k = 0; k < d; k++) L.push(x + ' ' + y + ' ' + (b * (0.25 + k * 0.2)).toFixed(2) + 'cqh ' + c);
    L.push(x + ' ' + y + ' ' + b.toFixed(2) + 'cqh ' + c, x + ' ' + y + ' ' + (b * 2).toFixed(2) + 'cqh ' + c, x + ' ' + y + ' ' + (b * 3.4).toFixed(2) + 'cqh ' + c);
    return L.join(', ');
  }

  function textOrShape(e, ctx) {
    if (LINE_GEOMS[e.geom] || (e.type === 'shape' && (e.h === 0 || e.w === 0))) return lineNode(e, ctx);
    var n = el('div', 'sr-el ' + (e.type === 'text' ? 'sr-text' : 'sr-shape'));
    placeBox(n, e);
    if (e.path && e.path.d && !e.fillImage) custShape(n, e, ctx); else shapeBg(n, e, ctx);
    if (e.type === 'text') {
      var inner = el('div', 'sr-tb');
      var pad = e.pad || [0.75, 0.67, 0.75, 0.67];
      var jc = e.anchor === 'ctr' ? 'center' : (e.anchor === 'b' ? 'flex-end' : 'flex-start');
      inner.setAttribute('style', 'position:absolute;inset:0;display:flex;flex-direction:column;justify-content:' + jc + ';padding:' + pad[1] + 'cqh ' + pad[2] + 'cqw ' + pad[3] + 'cqh ' + pad[0] + 'cqw;box-sizing:border-box;overflow-wrap:break-word;' + (e.nowrap ? 'white-space:nowrap;' : '') + (e.flipH ? 'transform:scaleX(-1);' : '') + (e.flipV ? 'transform:scaleY(-1);' : '') + (e.vert ? 'writing-mode:vertical-rl;' : ''));
      if (e.tbg && e.tbg.c) {
        // pozadí textu kreslíme ve spodní kopii (s průhledným písmem), ať pruh dalšího řádku nepřekryje písmena předchozího
        var under = inner.cloneNode(false);
        under.className = 'sr-tb-bg'; under.setAttribute('aria-hidden', 'true');
        under.style.pointerEvents = 'none';
        paragraphs(under, e.paras, ctx, e.tbg);
        n.appendChild(under);
        inner.style.zIndex = '1';
      }
      paragraphs(inner, e.paras, ctx, e.tbg && e.tbg.c ? { c: 'transparent', x: e.tbg.x, y: e.tbg.y, r: e.tbg.r } : null);
      if (e.glow && e.glow.c) inner.style.textShadow = glowShadow(e.glow);
      if (ctx.editable) { inner.contentEditable = 'false'; inner.dataset.editable = '1'; }
      n.appendChild(inner);
    }
    return n;
  }

  /*
   * Slajd se vždy vykreslí v pevné velikosti (BASE px na šířku) a celý se zmenší transformací.
   * Prohlížeč tak nikdy nezvětší drobné písmo nad poměr (minimální velikost písma)
   * a náhled je přesnou zmenšeninou velkého slajdu – na mobilu i v miniaturách.
   */
  var BASE = 1280;
  var ro = 'ResizeObserver' in global ? new ResizeObserver(function (ents) { ents.forEach(function (en) { fitInner(en.target); }); }) : null;
  function fitInner(outer) {
    var inner = outer.firstElementChild;
    if (!inner || !inner.classList.contains('sr-inner')) return;
    var w = outer.clientWidth;
    if (w) inner.style.transform = 'scale(' + (w / BASE) + ')';
  }

  function render(container, data, opts) {
    opts = opts || {};
    var W = opts.w || 12192000, H = opts.h || 6858000;
    var ctx = { hPt: H / EMU_PER_PT, Hpx: BASE * H / W, media: opts.media || '', editable: !!opts.editable, onLink: opts.onLink, lazy: !!opts.lazy, defaultSize: 18 };
    var useSteps = !!opts.steps && !ctx.editable && !ctx.lazy && !opts.fallback;
    container._st = null;
    container.querySelectorAll('audio, video').forEach(function (m) { try { m.pause(); m.removeAttribute('src'); m.load(); } catch (er) {} }); // předchozí slajd ztichne
    container.innerHTML = '';
    container.classList.add('sr-slide');
    container.style.aspectRatio = W + ' / ' + H;
    var stage = el('div', 'sr-inner');
    var bg = (data && data.bg) || null;
    var bgs = 'background:#fff;';
    if (bg && bg.gradient) bgs = 'background:' + bg.gradient + ';';
    else if (bg && bg.color) bgs = 'background:' + bg.color + ';';
    if (bg && bg.image) bgs = 'background:#fff url("' + ctx.media + bg.image + '") center/cover no-repeat;';
    stage.setAttribute('style', 'position:absolute;left:0;top:0;width:' + BASE + 'px;height:' + (BASE * H / W).toFixed(3) + 'px;transform-origin:0 0;container-type:size;overflow:hidden;' + bgs);
    container.appendChild(stage);
    fitInner(container);
    if (ro) ro.observe(container);
    if (opts.fallback) {
      var im = el('img', 'sr-fallback', 'position:absolute;inset:0;width:100%;height:100%;object-fit:contain');
      im.src = opts.fallback; im.alt = opts.fallbackAlt || '';
      stage.appendChild(im);
      // přes obrázek slajdu (např. věrný export z Canvy) zůstávají funkční videa a zvuky
      if (!ctx.editable) ((data && data.elements) || []).forEach(function (e, i) {
        if (e.type !== 'video' && e.type !== 'audio' && e.type !== 'model') return;
        var mn = e.type === 'video' ? videoNode(e, ctx) : e.type === 'model' ? modelNode(e, ctx) : audioNode(e, ctx);
        mn.dataset.idx = i; stage.appendChild(mn);
      });
      return container;
    }
    var els = (data && data.elements) || [];
    els.forEach(function (e, i) {
      var n;
      if (e.type === 'image') n = imageNode(e, ctx);
      else if (e.type === 'video') n = videoNode(e, ctx);
      else if (e.type === 'audio') n = audioNode(e, ctx);
      else if (e.type === 'model') n = modelNode(e, ctx);
      else if (e.type === 'table') n = tableNode(e, ctx);
      else if (e.type === 'missing') {
        n = el('div', 'sr-el sr-missing');
        placeBox(n, e);
        if (ctx.editable) { n.textContent = (e.label || 'Obrázek') + ' – nahraďte'; }
      } else n = textOrShape(e, ctx);
      n.dataset.idx = i;
      if (e.layer) n.dataset.layer = e.layer;
      // odkaz na celém prvku (obrázek, tvar, rámeček)
      if (e.link) {
        if (ctx.editable) n.dataset.link = e.link;
        else if (!ctx.lazy) {
          var hit = el('a', 'sr-hit', 'position:absolute;inset:0;z-index:3;cursor:pointer;');
          hit.setAttribute('aria-label', 'Odkaz: ' + e.link); hit.title = linkHref(e.link);
          wireLink(hit, e.link, ctx);
          if (getComputedStyle(n).position === 'static') n.style.position = 'absolute';
          n.appendChild(hit);
        }
      }
      if (e.reveal) {
        n.dataset.reveal = '1';
        if (ctx.lazy && !ctx.editable) { n.style.visibility = 'hidden'; stage.appendChild(n); return; }
        if (!ctx.editable) {
          n.style.visibility = 'hidden';
          var rb = el('button', 'sr-reveal-btn');
          rb.type = 'button';
          rb.textContent = e.revealLabel || 'Zobrazit odpověď';
          rb.setAttribute('style', 'position:absolute;left:' + e.x + '%;top:' + e.y + '%;width:' + e.w + '%;height:' + e.h + '%;z-index:7;border:2px dashed #0F2747;border-radius:1.5cqh;background:rgba(255,201,64,.92);color:#0F2747;font:800 2.6cqh "Plus Jakarta Sans",sans-serif;cursor:pointer;');
          rb.addEventListener('click', function (ev) { ev.stopPropagation(); n.style.visibility = 'visible'; rb.remove(); });
          stage.appendChild(n);
          stage.appendChild(rb);
          return;
        }
        n.style.outline = '2px dashed #E0B000';
      }
      // prvek „po kliknutí“ – objeví se dalším krokem vpřed (jako animace v PowerPointu)
      if (useSteps && e.step > 0) { n.dataset.step = e.step; n.style.visibility = 'hidden'; n.classList.add('sr-step'); }
      stage.appendChild(n);
    });
    if (useSteps) {
      var list = [];
      els.forEach(function (e) { var k = +e.step || 0; if (k > 0 && !e.reveal && list.indexOf(k) < 0) list.push(k); });
      list.sort(function (a, b) { return a - b; });
      container._st = { list: list, cur: 0 };
      if (opts.revealAll) stepAll(container);
    }
    return container;
  }

  /* ── kroky „po kliknutí“: stepNext/stepPrev vrací true, když se na slajdu něco změnilo (jinak se má jít na další/předchozí slajd) */
  function stepNodes(c, k) { return c.querySelectorAll('.sr-step[data-step="' + k + '"]'); }
  function stepShow(n, anim) {
    if (n.style.visibility !== 'hidden') return;
    n.style.visibility = '';
    var au = n.dataset.auto && n.querySelector('audio'); if (au) au.play().catch(function () {});
    if (anim && n.animate && !(global.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) {
      var o = getComputedStyle(n).opacity;
      try { n.animate([{ opacity: 0 }, { opacity: o }], { duration: 450, easing: 'ease-out' }); } catch (er) {}
    }
  }
  function stepNext(c) {
    var st = c && c._st; if (!st || st.cur >= st.list.length) return false;
    stepNodes(c, st.list[st.cur]).forEach(function (n) { stepShow(n, true); });
    st.cur++; return true;
  }
  function stepPrev(c) {
    var st = c && c._st; if (!st || st.cur <= 0) return false;
    st.cur--;
    stepNodes(c, st.list[st.cur]).forEach(function (n) { n.style.visibility = 'hidden'; n.querySelectorAll('audio,video').forEach(function (m) { try { m.pause(); } catch (er) {} }); });
    return true;
  }
  function stepAll(c) { var st = c && c._st; if (!st) return; while (st.cur < st.list.length) { stepNodes(c, st.list[st.cur]).forEach(function (n) { stepShow(n, false); }); st.cur++; } }
  function stepInfo(c) { var st = c && c._st; return st ? { n: st.list.length, cur: st.cur } : { n: 0, cur: 0 }; }

  global.SlideRender = { render: render, parseFont: parseFont, stepNext: stepNext, stepPrev: stepPrev, stepAll: stepAll, stepInfo: stepInfo, parseFont: parseFont, googleFonts: true, linePts: linePts, lineD: lineD, isLine: function (e) { return !!(LINE_GEOMS[e.geom] || (e.type === 'shape' && (e.h === 0 || e.w === 0))); }, BASE: BASE };
})(window);
