/* Pojmová mapa ve formátu JSON Canvas (kompatibilní s exportem z OrgPadu). Prohlížení i úpravy. */
(function (global) {
  'use strict';
  var COLORS = { '1': '#E5484D', '2': '#F28C28', '3': '#E0B000', '4': '#2E9E5B', '5': '#18A0C8', '6': '#7B4CC2' };

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function shortUrl(u) {
    var s = String(u).replace(/^https?:\/\/(www\.)?/i, '').replace(/&amp;/g, '&');
    var host = s.split('/')[0], rest = s.slice(host.length).replace(/\/$/, '');
    if (!rest) return host;
    var last = rest.split('/').filter(Boolean).pop() || '';
    last = last.replace(/\.(php|html?|aspx?)$/i, '').replace(/[-_]+/g, ' ');
    try { last = decodeURIComponent(last); } catch (e) {}
    if (last.length > 34) last = last.slice(0, 32) + '…';
    return host + (last ? ' › ' + last : '');
  }
  function md(s) {
    var h = esc(s || '');
    h = h.replace(/^#{1,6}\s*(.+)$/gm, '<b>$1</b>').replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>').replace(/(^|\s)\*([^*\n]+)\*/g, '$1<i>$2</i>');
    h = h.replace(/!\[[^\]]*\]\(([^)\s]+)\)/g, function (m, u) { return /^https?:/.test(u) ? '<img src="' + u + '" alt="">' : ''; });
    h = h.replace(/\[([^\]]+)\]\((https?:[^)\s]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
    h = h.replace(/\[\]\((https?:[^)\s]+)\)/g, function (m, u) { return '<a href="' + u + '" target="_blank" rel="noopener" title="' + u + '">' + shortUrl(u) + '</a>'; });
    // holé adresy: klikací a zkrácené, ať nerozbíjejí buňku
    h = h.replace(/(^|[\s(>])(https?:\/\/[^\s<)]+)/g, function (m, pre, u) { return pre + '<a href="' + u + '" target="_blank" rel="noopener" title="' + u + '">' + shortUrl(u) + '</a>'; });
    return h.replace(/\n/g, '<br>');
  }
  // ── média v buňkách: obrázek, video, dokument
  var VID_RE = /https?:\/\/(?:www\.|m\.)?(?:youtube\.com\/(?:watch\?[^\s)]*v=|embed\/|shorts\/)|youtu\.be\/|youtube-nocookie\.com\/embed\/|(?:player\.)?vimeo\.com\/(?:video\/)?\d)[^\s)\]]*/i;
  var IMG_EXT = /\.(png|jpe?g|webp|gif|svg|avif)(\?|#|$)/i, VID_EXT = /\.(mp4|webm|ogv|mov)(\?|#|$)/i, DOC_EXT = /\.(pdf|docx?|pptx?|xlsx?|odt|odp|zip)(\?|#|$)/i;
  function ytId(u) { var m = /(?:youtu\.be\/|[?&]v=|\/embed\/|\/shorts\/|\/live\/)([A-Za-z0-9_-]{11})/.exec(u || ''); return m ? m[1] : null; }
  function watchUrl(u) { var y = ytId(u), v = vimeoId(u); return y ? 'https://www.youtube.com/watch?v=' + y : v ? 'https://vimeo.com/' + v : u; }
  function vimeoId(u) { var m = /vimeo\.com\/(?:video\/)?(\d+)/.exec(u || ''); return m ? m[1] : null; }
  function isVideo(u) { return !!u && (VID_RE.test(u) || VID_EXT.test(u)); }
  function nodeMedia(n, base) {
    var abs = function (u) { return !u ? '' : /^(https?:|data:)/.test(u) ? u : (base || '') + u; };
    var r = { image: '', video: '', doc: '', link: '' };
    if (n.image) r.image = abs(n.image);
    if (n.video) r.video = n.video;
    if (n.type === 'file' && n.file) { var f = n.file; if (IMG_EXT.test(f)) r.image = r.image || abs(f); else if (VID_EXT.test(f)) r.video = r.video || abs(f); else r.doc = abs(f); }
    if (n.type === 'link' && n.url) { if (isVideo(n.url)) r.video = r.video || n.url; else if (IMG_EXT.test(n.url)) r.image = r.image || n.url; else if (DOC_EXT.test(n.url)) r.doc = n.url; else r.link = n.url; }
    if (!r.video && n.text) { var m = VID_RE.exec(n.text); if (m) r.video = m[0]; }
    return r;
  }
  function videoThumb(u) { var y = ytId(u); return y ? 'https://i.ytimg.com/vi/' + y + '/hqdefault.jpg' : ''; }
  function videoEmbed(u) {
    var y = ytId(u), v = vimeoId(u);
    var ifr = function (src) { return '<iframe src="' + src + '" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" title="Video"></iframe>'; };
    if (y) return ifr('https://www.youtube-nocookie.com/embed/' + y + '?autoplay=1&rel=0&playsinline=1');
    if (v) return ifr('https://player.vimeo.com/video/' + v + '?autoplay=1&dnt=1');
    return '<video src="' + esc(u) + '" controls autoplay playsinline></video>';
  }
  function fileName(u) { try { return decodeURIComponent(String(u).split(/[?#]/)[0].split('/').pop()); } catch (e) { return String(u).split('/').pop(); } }
  function hostOf(u) { var m = /^https?:\/\/([^\/?#]+)/.exec(u || ''); return m ? m[1].replace(/^www\./, '') : u; }
  /** text buňky bez holé adresy videa (to se ukáže jako náhled) */
  /** text buňky bez adres videí – video se ukáže jako přehrávač, odkaz na něj tam být nemusí */
  function textNoVideo(t, vid) {
    t = String(t || '');
    var src = VID_RE.source, re = new RegExp('!?\\[([^\\]]*)\\]\\(\\s*<?(' + src + ')>?\\s*\\)', 'gi');
    t = t.replace(re, function (m, label) { return label || ''; });
    t = t.replace(new RegExp('<a[^>]+href=["\']' + src + '["\'][^>]*>([\\s\\S]*?)<\\/a>', 'gi'), '$1');
    t = t.replace(new RegExp('<iframe[^>]*' + src + '[^>]*>(?:<\\/iframe>)?', 'gi'), '');
    t = t.replace(new RegExp(src, 'gi'), '');
    if (vid) t = t.split(vid).join('');
    return t.replace(/\[\]\(\s*\)/g, '').replace(/[ \t]+\n/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
  }

  function color(c) { if (!c) return null; return COLORS[c] || (/^#[0-9a-f]{3,8}$/i.test(c) ? c : null); }
  function splitText(n) {
    var t = (n.text || n.label || '').trim();
    var i = t.indexOf('\n');
    return i < 0 ? [t, ''] : [t.slice(0, i), t.slice(i + 1).trim()];
  }

  function anchor(n, side) {
    var x = n.x, y = n.y, w = n.width, h = n.height;
    if (side === 'top') return [x + w / 2, y];
    if (side === 'bottom') return [x + w / 2, y + h];
    if (side === 'left') return [x, y + h / 2];
    if (side === 'right') return [x + w, y + h / 2];
    return null;
  }
  function autoSides(a, b) {
    var ax = a.x + a.width / 2, ay = a.y + a.height / 2, bx = b.x + b.width / 2, by = b.y + b.height / 2;
    var dx = bx - ax, dy = by - ay;
    if (Math.abs(dx) > Math.abs(dy)) return dx > 0 ? ['right', 'left'] : ['left', 'right'];
    return dy > 0 ? ['bottom', 'top'] : ['top', 'bottom'];
  }

  /*
   * Úprava importovaných map (např. z OrgPadu): pojmy bývají uložené jako drobné buňky.
   * Každý pojem zvětšíme podle délky textu a celou mapu úměrně roztáhneme, aby se pojmy nepřekrývaly.
   */
  var measureCtx = null;
  function textWidth(t, font) {
    if (!measureCtx) measureCtx = document.createElement('canvas').getContext('2d');
    measureCtx.font = font;
    return measureCtx.measureText(t).width;
  }
  function wrapLines(t, font, maxW) {
    var words = String(t).split(/\s+/), lines = 1, cur = 0, sp = textWidth(' ', font);
    words.forEach(function (w) { var ww = textWidth(w, font); if (cur && cur + sp + ww > maxW) { lines++; cur = ww; } else cur += (cur ? sp : 0) + ww; });
    return lines;
  }
  function prepare(data) {
    var nodes = data.nodes, edges = data.edges;
    var deg = {}; edges.forEach(function (e) { deg[e.fromNode] = (deg[e.fromNode] || 0) + 1; deg[e.toNode] = (deg[e.toNode] || 0) + 1; });
    var maxDeg = 0; Object.keys(deg).forEach(function (k) { maxDeg = Math.max(maxDeg, deg[k]); });
    var items = nodes.filter(function (n) { return n.type !== 'group'; });
    var grew = false;
    items.forEach(function (n) {
      Object.defineProperty(n, '_deg', { value: deg[n.id] || 0, writable: true, configurable: true, enumerable: false });
      Object.defineProperty(n, '_hub', { value: n._deg >= 3 && n._deg >= maxDeg * 0.3, writable: true, configurable: true, enumerable: false });
      var me = nodeMedia(n);
      var hasMedia = !!(me.image || me.video);
      if (n.type !== 'text' && n.type !== undefined) {
        if (hasMedia && (n.width < 200 || n.height < 140)) { n.width = Math.max(n.width, 240); n.height = Math.max(n.height, 170); }
        return;
      }
      var p = splitText({ text: textNoVideo(n.text, me.video) }), font = (n._hub ? '800 17px' : '700 15px') + ' "Plus Jakarta Sans", system-ui, sans-serif';
      var plain = p[0].replace(/[#*_`\[\]()]/g, '');
      var tw = textWidth(plain, font), maxW = n._hub ? 300 : 260;
      var w = Math.min(maxW, Math.max(n._hub ? 160 : 110, tw * 1.15 + 40));
      var lines = wrapLines(plain, font, (w - 40) / 1.15);
      var h = lines * (n._hub ? 23 : 20) + 24;
      if (p[1]) { var nl = wrapLines(p[1].replace(/!\[[^\]]*\]\([^)]*\)/g, '').replace(/[#*_`]/g, ''), '500 13px "Plus Jakarta Sans", sans-serif', w - 28); h += Math.min(nl, 6) * 18 + 6; if (nl > 6) w = Math.min(340, w + 60); }
      if (hasMedia) w = Math.max(w, 280); // výšku pak doladí fitCells podle skutečného obsahu
      if (hasMedia || /!\[[^\]]*\]\(https?:/.test(n.text || '')) h = 0;
      if (n.width < w - 1 || n.height < h - 1) { if (n.width < w * 0.6 || n.height < h * 0.6) grew = true; n.width = Math.max(n.width, Math.round(w)); n.height = Math.max(n.height, Math.round(h)); }
    });
    if (!grew || items.length < 2) return;
    // potřebné roztažení: aby se žádná dvojice pojmů nepřekrývala (95. percentil, kvůli náhodou shodným bodům)
    var c = items.map(function (n) { return [n.x + n._w0 / 2, n.y + n._h0 / 2]; });
    // pro každý pojem vezmeme nejbližšího souseda a zjistíme, kolikrát je třeba vzdálenost zvětšit
    var fs = [];
    for (var i = 0; i < items.length; i++) {
      var best = null, bd = Infinity;
      for (var j = 0; j < items.length; j++) {
        if (i === j) continue;
        var d = Math.hypot(items[i]._cx - items[j]._cx, items[i]._cy - items[j]._cy);
        if (d > 0.5 && d < bd) { bd = d; best = items[j]; }
      }
      if (!best) continue;
      var a = items[i], b = best, dx = Math.abs(a._cx - b._cx), dy = Math.abs(a._cy - b._cy);
      var fx = dx > 0.5 ? ((a.width + b.width) / 2 + 30) / dx : Infinity;
      var fy = dy > 0.5 ? ((a.height + b.height) / 2 + 24) / dy : Infinity;
      fs.push(Math.max(1, Math.min(fx, fy)));
    }
    fs.sort(function (x, y) { return x - y; });
    var factor = fs.length ? Math.min(20, fs[Math.floor(fs.length * 0.6)]) : 1;
    var cx = 0, cy = 0; items.forEach(function (n) { cx += n._cx; cy += n._cy; }); cx /= items.length; cy /= items.length;
    items.forEach(function (n) { n._ncx = cx + (n._cx - cx) * factor; n._ncy = cy + (n._cy - cy) * factor; });
    // dočištění zbylých překryvů
    for (var it = 0; it < 120; it++) {
      var moved = false;
      for (i = 0; i < items.length; i++) for (j = i + 1; j < items.length; j++) {
        a = items[i]; b = items[j];
        var ox = (a.width + b.width) / 2 + 24 - Math.abs(a._ncx - b._ncx), oy = (a.height + b.height) / 2 + 18 - Math.abs(a._ncy - b._ncy);
        if (ox <= 0 || oy <= 0) continue;
        moved = true;
        if (ox < oy) { var sx = (a._ncx < b._ncx ? -1 : 1) * ox / 2; a._ncx += sx; b._ncx -= sx; }
        else { var sy = (a._ncy < b._ncy ? -1 : 1) * oy / 2; a._ncy += sy; b._ncy -= sy; }
      }
      if (!moved) break;
    }
    // skupiny: obalíme pojmy, které v nich původně ležely
    nodes.filter(function (g) { return g.type === 'group'; }).forEach(function (g) {
      var inside = items.filter(function (n) { return n._cx >= g.x && n._cx <= g.x + g._w0 && n._cy >= g.y && n._cy <= g.y + g._h0; });
      if (!inside.length) { g.x = cx + (g.x - cx) * factor; g.y = cy + (g.y - cy) * factor; g.width *= factor; g.height *= factor; return; }
      var x1 = Infinity, y1 = Infinity, x2 = -Infinity, y2 = -Infinity;
      inside.forEach(function (n) { x1 = Math.min(x1, n._ncx - n.width / 2); y1 = Math.min(y1, n._ncy - n.height / 2); x2 = Math.max(x2, n._ncx + n.width / 2); y2 = Math.max(y2, n._ncy + n.height / 2); });
      g.x = Math.round(x1 - 40); g.y = Math.round(y1 - 56); g.width = Math.round(x2 - x1 + 80); g.height = Math.round(y2 - y1 + 96);
    });
    items.forEach(function (n) { n.x = Math.round(n._ncx - n.width / 2); n.y = Math.round(n._ncy - n.height / 2); });
  }
  function prepareData(data) {
    data.nodes.forEach(function (n) { n._w0 = n.width; n._h0 = n.height; n._cx = n.x + n.width / 2; n._cy = n.y + n.height / 2; });
    prepare(data);
    data.nodes.forEach(function (n) { delete n._w0; delete n._h0; delete n._cx; delete n._cy; delete n._ncx; delete n._ncy; });
  }

  /* ── piktogramy: „l:jméno“ = ikona Lucide (map-icons.js), jinak emoji */
  var ICON_IX = null;
  function iconSvg(name) {
    if (!ICON_IX) { ICON_IX = {}; var I = global.MAP_ICONS; if (I) I.cats.forEach(function (c) { c[1].forEach(function (i) { ICON_IX[i[0]] = i[2]; }); }); }
    var inner = ICON_IX[name]; if (!inner) return '';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + inner + '</svg>';
  }
  function iconHtml(ic, cls) {
    if (!ic) return '';
    if (ic.indexOf('l:') === 0) { var sv = iconSvg(ic.slice(2)); return sv ? '<span class="' + cls + ' mn-ic-svg">' + sv + '</span>' : ''; }
    return '<span class="' + cls + ' mn-ic-emo">' + esc(ic) + '</span>';
  }
  function textOn(c) { // čitelná barva textu na plné výplni
    var h = String(c).replace('#', ''); if (h.length === 3) h = h.replace(/./g, '$&$&');
    var r = parseInt(h.slice(0, 2), 16), g = parseInt(h.slice(2, 4), 16), b = parseInt(h.slice(4, 6), 16);
    return (r * 299 + g * 587 + b * 114) / 1000 > 165 ? '#0F2747' : '#FFFFFF';
  }

  function MapView(wrap, data, opts) {
    opts = opts || {};
    this.wrap = wrap; this.canvas = wrap.querySelector('[data-canvas]'); this.data = data || { nodes: [], edges: [] };
    this.data.nodes = this.data.nodes || []; this.data.edges = this.data.edges || [];
    this.media = opts.media || ''; this.editable = !!opts.editable; this.onSelect = opts.onSelect || null; this.onChange = opts.onChange || null;
    this.onLink = opts.onLink || null; this.onLinkNew = opts.onLinkNew || null; this.onEdge = opts.onEdge || null; this.onNodeDbl = opts.onNodeDbl || null; this.onCanvasDbl = opts.onCanvasDbl || null; this.selEdge = null;
    this.scale = 1; this.tx = 0; this.ty = 0; this.sel = null;
    var before = JSON.stringify(this.data.nodes.map(function (n) { return [n.x, n.y, n.width, n.height]; }));
    this.fitCells();
    prepareData(this.data);
    this.adjusted = before !== JSON.stringify(this.data.nodes.map(function (n) { return [n.x, n.y, n.width, n.height]; }));
    this.render(); this.bind(); this.start();
    // po načtení písem a obrázků buňky ještě jednou přeměříme
    var self = this, refit = function () { if (self.fitCells()) { self.render(); if (self.sel) self.select(self.sel); if (self.onChange && self.editable) self.onChange(); } };
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(refit);
    setTimeout(refit, 1500);
  }

  /** změří obsah buněk ve skutečném vykreslení a zvětší je, aby se text vešel; vrací true, když se něco změnilo */
  MapView.prototype.fitCells = function (shrinkId) { // shrinkId: id uzlu, nebo '*' = přepočítat všechny (i zmenšit)
    var self = this, box = document.createElement('div'), changed = false;
    box.className = 'map-measure';
    box.setAttribute('style', 'position:absolute;left:-99999px;top:0;visibility:hidden;pointer-events:none;');
    (this.canvas || document.body).appendChild(box);
    var deg = {}; this.data.edges.forEach(function (e) { deg[e.fromNode] = (deg[e.fromNode] || 0) + 1; deg[e.toNode] = (deg[e.toNode] || 0) + 1; });
    var maxDeg = 0; Object.keys(deg).forEach(function (k) { maxDeg = Math.max(maxDeg, deg[k]); });
    this.data.nodes.forEach(function (n) {
      if (n.type === 'group' || n.shape === 'icon' || (n.fixed && shrinkId !== '*')) return; // ručně nastavená velikost se nemění
      if (shrinkId === '*') delete n.fixed;
      var hub = (deg[n.id] || 0) >= 3 && (deg[n.id] || 0) >= maxDeg * 0.3;
      var el = document.createElement('div');
      el.className = 'map-node' + (hub ? ' hub' : '') + (n.shape && n.shape !== 'circle' ? ' shape-' + n.shape : '');
      el.style.cssText = 'position:static;width:' + (n.shape === 'circle' ? Math.round(n.width * 0.72) : n.width) + 'px;height:auto;min-height:0;overflow:visible;';
      el.innerHTML = self.cellHtml(n);
      if (el.querySelector('.mn-media')) el.classList.add('has-media');
      box.appendChild(el);
      if (n.shape === 'circle') { // kruh: obsah se musí vejít do vepsaného čtverce
        var cneed = Math.ceil(el.getBoundingClientRect().height), dia = Math.max(110, Math.ceil(Math.max(cneed, el.scrollWidth > el.clientWidth + 2 ? el.scrollWidth : 0) / 0.72), shrinkId === n.id || shrinkId === '*' ? 0 : n.width);
        dia = Math.ceil(dia / 10) * 10;
        if (dia !== n.width || dia !== n.height) { n.width = n.height = dia; changed = true; }
        return;
      }
      // příliš dlouhá slova → rozšířit (max. 420 px)
      if (el.scrollWidth > el.clientWidth + 2 && n.width < 420) { n.width = Math.min(420, el.scrollWidth + 30); el.style.width = n.width + 'px'; changed = true; }
      var need = Math.ceil(el.getBoundingClientRect().height) + 2;
      // úzká buňka s delším textem by se natáhla do výšky → raději ji rozšíříme (max. 360 px)
      var hasMedia = el.classList.contains('has-media');
      if (!hasMedia && need > Math.max(110, n.width * 1.1) && n.width < 360) {
        var w = n.width;
        while (w < 360 && need > Math.max(110, w * 0.75)) { w = Math.min(360, w + 30); el.style.width = w + 'px'; need = Math.ceil(el.getBoundingClientRect().height) + 2; }
        if (w !== n.width) { n.width = w; changed = true; }
        if (n.height > need + 40) { n.height = need; changed = true; } // původně přehnaná výška
      }
      if (need > n.height) { n.height = need; changed = true; }
      else if ((shrinkId === n.id || shrinkId === '*') && need < n.height - 4) { n.height = Math.max(40, need); changed = true; }
      else if (!hasMedia && n.height > need * 2.2 && n.height - need > 120) { n.height = need; changed = true; } // přehnaně vysoká prázdná buňka
    });
    box.remove();
    return changed;
  };

  /** souřadnice v mapě (bez posunu ox/oy) z bodu na obrazovce */
  MapView.prototype.toMap = function (cx, cy) { var r = this.wrap.getBoundingClientRect(); return [(cx - r.left - this.tx) / this.scale - this.ox, (cy - r.top - this.ty) / this.scale - this.oy]; };
  MapView.prototype.edgeById = function (id) { for (var i = 0; i < this.data.edges.length; i++) if (this.data.edges[i].id === id) return this.data.edges[i]; return null; };
  MapView.prototype.selectEdge = function (id) {
    var self = this;
    if (this.sel) { this.sel = null; Object.keys(this.nodeEls).forEach(function (k) { self.nodeEls[k].classList.remove('sel', 'dim'); }); }
    this.selEdge = id;
    Array.prototype.forEach.call(this.svg.querySelectorAll('g.e'), function (g) { g.classList.toggle('sel', g.dataset.id === id); g.style.opacity = ''; });
    if (this.onEdge) this.onEdge(id ? this.edgeById(id) : null);
  };
  MapView.prototype.byId = function (id) { for (var i = 0; i < this.data.nodes.length; i++) if (this.data.nodes[i].id === id) return this.data.nodes[i]; return null; };

  MapView.prototype.bounds = function () {
    var ns = this.data.nodes;
    if (!ns.length) return { x: 0, y: 0, w: 800, h: 500 };
    var x1 = Infinity, y1 = Infinity, x2 = -Infinity, y2 = -Infinity;
    ns.forEach(function (n) { x1 = Math.min(x1, n.x); y1 = Math.min(y1, n.y); x2 = Math.max(x2, n.x + n.width); y2 = Math.max(y2, n.y + n.height); });
    return { x: x1, y: y1, w: x2 - x1, h: y2 - y1 };
  };

  MapView.prototype.render = function () {
    var self = this, b = this.bounds();
    var pad = 400;
    this.ox = -b.x + pad; this.oy = -b.y + pad;
    this.canvas.innerHTML = '';
    this.canvas.style.width = (b.w + pad * 2) + 'px'; this.canvas.style.height = (b.h + pad * 2) + 'px';
    var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'map-edges'); svg.setAttribute('width', b.w + pad * 2); svg.setAttribute('height', b.h + pad * 2);
    svg.innerHTML = '<defs></defs><path class="e-temp" fill="none" d=""/>';
    this.svg = svg;
    // skupiny pod ostatní uzly
    var nodes = this.data.nodes.slice().sort(function (a, b) { return (a.type === 'group' ? 0 : 1) - (b.type === 'group' ? 0 : 1); });
    this.canvas.appendChild(svg);
    this.nodeEls = {};
    nodes.forEach(function (n) {
      var el = document.createElement('div');
      el.className = 'map-node' + (n.type === 'group' ? ' group' : '') + (n._hub ? ' hub' : '');
      el.dataset.id = n.id;
      el.style.left = (n.x + self.ox) + 'px'; el.style.top = (n.y + self.oy) + 'px';
      el.style.width = n.width + 'px'; el.style.height = n.height + 'px';
      if (n.shape && n.type !== 'group') el.classList.add('shape-' + n.shape);
      if (n.shape === 'circle' && n.type !== 'group') el.style.padding = Math.round(n.width * 0.146) + 'px';
      if (n.icon && n.type !== 'group') el.classList.add('has-ic');
      var c = color(n.color);
      if (n.type !== 'group' && n.shape === 'note') { var nc = c || '#F5C518'; el.style.background = 'color-mix(in srgb, ' + nc + ' 30%, #FFFDF2)'; el.style.color = '#1d2433'; }
      else if (n.type !== 'group' && n.shape === 'icon') { if (c) el.style.color = c; }
      else if (c && n.fill === 'solid' && n.type !== 'group') { el.style.background = c; el.style.borderColor = c; el.style.color = textOn(c); el.classList.add('fill-solid'); }
      else if (c) { el.style.borderColor = c; if (n.type !== 'group' && n.shape !== 'plain') el.style.background = 'color-mix(in srgb, ' + c + ' 14%, var(--surface))'; el.style.setProperty('--ic', c); }
      if (n.type === 'group') el.innerHTML = '<span>' + esc(n.label || '') + '</span>';
      else el.innerHTML = self.cellHtml(n);
      if (n.type !== 'group' && el.querySelector('.mn-media')) el.classList.add('has-media');
      if (self.editable && n.type !== 'group') { el.tabIndex = 0; var rh = document.createElement('span'); rh.className = 'mn-resize'; rh.title = 'Táhnutím změníte velikost buňky'; el.appendChild(rh);
        ['top', 'right', 'bottom', 'left'].forEach(function (sd) { var pt = document.createElement('span'); pt.className = 'mn-port mn-port-' + sd; pt.dataset.side = sd; pt.title = 'Táhněte na jiný pojem (propojí) nebo do prázdna (nový pojem)'; el.appendChild(pt); }); }
      self.canvas.appendChild(el);
      self.nodeEls[n.id] = el;
    });
    this.drawEdges();
    this.apply();
  };

  /** obsah buňky: nadpis, obrázek / náhled videa / dokument, poznámka */
  MapView.prototype.cellHtml = function (n) {
    var me = nodeMedia(n, this.media), h = '';
    var p = splitText({ text: textNoVideo(n.text, me.video) });
    if (!p[0] && n.type === 'file' && n.file && !me.doc) p[0] = fileName(n.file);
    if (!p[0] && n.type === 'link' && n.url && !me.video && !me.image) p[0] = hostOf(n.url);
    if (n.shape === 'icon') return (iconHtml(n.icon, 'mn-ic-big') || '<span class="mn-ic-big mn-ic-emo">❔</span>') + (p[0] ? '<div class="mn-t">' + md(p[0]) + '</div>' : '');
    var ic = iconHtml(n.icon, 'mn-ic');
    if (ic && n.iconPos === 'top') h += '<div class="mn-ic-top">' + ic + '</div>';
    if (p[0] || (ic && n.iconPos !== 'top')) h += '<div class="mn-t' + (ic && n.iconPos !== 'top' ? ' mn-t-ic' : '') + '">' + (n.iconPos !== 'top' ? ic : '') + (p[0] ? '<span>' + md(p[0]) + '</span>' : '') + '</div>';
    if (me.video) {
      var th = videoThumb(me.video);
      h += '<div class="mn-media mn-video" data-video="' + esc(me.video) + '"' + (th ? ' style="background-image:url(' + esc(th) + ')"' : '') + '><span class="mn-play" aria-hidden="true"></span><span class="sr-only">Přehrát video</span></div>';
    } else if (me.image) h += '<div class="mn-media mn-img"><img src="' + esc(me.image) + '" alt="" loading="lazy" draggable="false"></div>';
    if (me.doc) h += '<a class="mn-doc" href="' + esc(me.doc) + '" target="_blank" rel="noopener">📄 ' + esc(fileName(me.doc)) + '</a>';
    if (me.link) h += '<a class="mn-link" href="' + esc(me.link) + '" target="_blank" rel="noopener">↗ ' + esc(hostOf(me.link)) + '</a>';
    if (p[1]) h += '<div class="md">' + md(p[1]) + '</div>';
    return h || '<div class="mn-t">…</div>';
  };

  /* ── vazby: plynulé křivky, rovné nebo lomené čáry; víc vazeb z jedné strany pojmu se rozprostře */
  var SVGNS = 'http://www.w3.org/2000/svg';
  function sideDir(side) { return side === 'left' ? [-1, 0] : side === 'right' ? [1, 0] : side === 'top' ? [0, -1] : [0, 1]; }
  function roundPoly(pts, r) {
    var d = 'M' + pts[0][0] + ' ' + pts[0][1];
    for (var i = 1; i < pts.length - 1; i++) {
      var p0 = pts[i - 1], p1 = pts[i], p2 = pts[i + 1];
      var l1 = Math.hypot(p1[0] - p0[0], p1[1] - p0[1]), l2 = Math.hypot(p2[0] - p1[0], p2[1] - p1[1]);
      var rr = Math.min(r, l1 / 2, l2 / 2);
      if (rr < 1) { d += ' L' + p1[0] + ' ' + p1[1]; continue; }
      var a = [p1[0] + (p0[0] - p1[0]) / l1 * rr, p1[1] + (p0[1] - p1[1]) / l1 * rr], c = [p1[0] + (p2[0] - p1[0]) / l2 * rr, p1[1] + (p2[1] - p1[1]) / l2 * rr];
      d += ' L' + a[0] + ' ' + a[1] + ' Q' + p1[0] + ' ' + p1[1] + ' ' + c[0] + ' ' + c[1];
    }
    var l = pts[pts.length - 1];
    return d + ' L' + l[0] + ' ' + l[1];
  }
  function polyMid(pts) {
    var L = 0, i; for (i = 1; i < pts.length; i++) L += Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]);
    var h = L / 2;
    for (i = 1; i < pts.length; i++) { var s = Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]); if (h <= s && s > 0) return [pts[i - 1][0] + (pts[i][0] - pts[i - 1][0]) * h / s, pts[i - 1][1] + (pts[i][1] - pts[i - 1][1]) * h / s]; h -= s; }
    return pts[0];
  }
  function edgeGeom(x1, y1, s1, x2, y2, s2, shape) {
    var d1 = sideDir(s1), d2 = sideDir(s2);
    if (shape === 'straight') return { d: 'M' + x1 + ' ' + y1 + ' L' + x2 + ' ' + y2, mid: [(x1 + x2) / 2, (y1 + y2) / 2] };
    if (shape === 'elbow') {
      var g = 26, a = [x1 + d1[0] * g, y1 + d1[1] * g], b = [x2 + d2[0] * g, y2 + d2[1] * g], pts = [[x1, y1], a];
      var h1 = d1[0] !== 0, h2 = d2[0] !== 0;
      if (h1 && h2) { var mx = (a[0] + b[0]) / 2; pts.push([mx, a[1]], [mx, b[1]]); }
      else if (!h1 && !h2) { var my = (a[1] + b[1]) / 2; pts.push([a[0], my], [b[0], my]); }
      else if (h1) pts.push([b[0], a[1]]);
      else pts.push([a[0], b[1]]);
      pts.push(b, [x2, y2]);
      pts = pts.filter(function (p, i) { return !i || Math.abs(p[0] - pts[i - 1][0]) + Math.abs(p[1] - pts[i - 1][1]) > 0.5; });
      return { d: roundPoly(pts, 18), mid: polyMid(pts) };
    }
    var dist = Math.hypot(x2 - x1, y2 - y1), k = Math.max(30, Math.min(220, dist * 0.42));
    var c1 = [x1 + d1[0] * k, y1 + d1[1] * k], c2 = [x2 + d2[0] * k, y2 + d2[1] * k];
    // bod v polovině Bézierovy křivky (t = 0,5)
    return { d: 'M' + x1 + ' ' + y1 + ' C' + c1[0] + ' ' + c1[1] + ' ' + c2[0] + ' ' + c2[1] + ' ' + x2 + ' ' + y2, mid: [(x1 + 3 * c1[0] + 3 * c2[0] + x2) / 8, (y1 + 3 * c1[1] + 3 * c2[1] + y2) / 8] };
  }
  MapView.prototype.marker = function (c) {
    var defs = this.svg.querySelector('defs'), id = 'mA' + String(c).replace(/[^a-z0-9]/gi, '');
    if (!this.svg.querySelector('#' + id)) {
      var m = document.createElementNS(SVGNS, 'marker');
      m.setAttribute('id', id); m.setAttribute('viewBox', '0 0 12 12'); m.setAttribute('refX', '10'); m.setAttribute('refY', '6');
      m.setAttribute('markerWidth', '5'); m.setAttribute('markerHeight', '5'); m.setAttribute('orient', 'auto-start-reverse');
      m.innerHTML = '<path d="M1.5 1.5 L10.5 6 L1.5 10.5 Q3.6 6 1.5 1.5z" fill="' + c + '" stroke="' + c + '" stroke-width="1.2" stroke-linejoin="round"/>';
      defs.appendChild(m);
    }
    return 'url(#' + id + ')';
  };
  MapView.prototype.drawEdges = function () {
    var self = this, svg = this.svg;
    Array.prototype.slice.call(svg.querySelectorAll('g.e')).forEach(function (g) { g.remove(); });
    // 1) strany a sdílení stran
    var list = [], slots = {};
    this.data.edges.forEach(function (e) {
      var a = self.byId(e.fromNode), b = self.byId(e.toNode);
      if (!a || !b) return;
      var sides = autoSides(a, b), s1 = e.fromSide || sides[0], s2 = e.toSide || sides[1];
      var it = { e: e, a: a, b: b, s1: s1, s2: s2 };
      list.push(it);
      (slots[a.id + '|' + s1] = slots[a.id + '|' + s1] || []).push({ it: it, end: 1, other: b });
      (slots[b.id + '|' + s2] = slots[b.id + '|' + s2] || []).push({ it: it, end: 2, other: a });
    });
    Object.keys(slots).forEach(function (k) {
      var arr = slots[k], side = k.split('|')[1], n = arr[0].end === 1 ? arr[0].it.a : arr[0].it.b, horiz = side === 'top' || side === 'bottom';
      arr.sort(function (p, q) { return horiz ? (p.other.x + p.other.width / 2) - (q.other.x + q.other.width / 2) : (p.other.y + p.other.height / 2) - (q.other.y + q.other.height / 2); });
      var len = horiz ? n.width : n.height, span = Math.min(len * 0.7, arr.length * 26);
      arr.forEach(function (s, i) {
        var off = arr.length > 1 ? -span / 2 + span * i / (arr.length - 1) : 0, p = anchor(n, side);
        s.it['p' + s.end] = horiz ? [p[0] + off, p[1]] : [p[0], p[1] + off];
      });
    });
    // 2) kreslení
    list.forEach(function (it) {
      var e = it.e, x1 = it.p1[0] + self.ox, y1 = it.p1[1] + self.oy, x2 = it.p2[0] + self.ox, y2 = it.p2[1] + self.oy;
      var gm = edgeGeom(x1, y1, it.s1, x2, y2, it.s2, e.shape);
      var g = document.createElementNS(SVGNS, 'g');
      g.setAttribute('class', 'e' + (self.selEdge === e.id ? ' sel' : '')); g.dataset.from = e.fromNode; g.dataset.to = e.toNode; g.dataset.id = e.id;
      var c = color(e.color) || '#7C8BA1', sw = e.width == 1 ? 1.6 : e.width == 3 ? 4.2 : 2.6;
      if (self.editable) { var hit = document.createElementNS(SVGNS, 'path'); hit.setAttribute('d', gm.d); hit.setAttribute('class', 'e-hit'); g.appendChild(hit); }
      var path = document.createElementNS(SVGNS, 'path');
      path.setAttribute('d', gm.d); path.setAttribute('class', 'e-line');
      path.setAttribute('fill', 'none'); path.setAttribute('stroke', c); path.setAttribute('stroke-width', sw); path.setAttribute('stroke-linecap', 'round'); path.setAttribute('stroke-linejoin', 'round');
      if (e.dash === 'dash') path.setAttribute('stroke-dasharray', (sw * 3.2) + ' ' + (sw * 2.4));
      if (e.dash === 'dot') path.setAttribute('stroke-dasharray', '0.1 ' + (sw * 2.6));
      if (e.toEnd !== 'none') path.setAttribute('marker-end', self.marker(c));
      if (e.fromEnd === 'arrow') path.setAttribute('marker-start', self.marker(c));
      g.appendChild(path);
      if (e.label) {
        var lg = document.createElementNS(SVGNS, 'g'); lg.setAttribute('class', 'e-lbl');
        var rect = document.createElementNS(SVGNS, 'rect'), t = document.createElementNS(SVGNS, 'text');
        t.setAttribute('x', gm.mid[0]); t.setAttribute('y', gm.mid[1]); t.setAttribute('text-anchor', 'middle'); t.setAttribute('dominant-baseline', 'central');
        t.textContent = e.label;
        lg.appendChild(rect); lg.appendChild(t); g.appendChild(lg);
        svg.appendChild(g);
        try { var bb = t.getBBox(); rect.setAttribute('x', bb.x - 9); rect.setAttribute('y', bb.y - 4); rect.setAttribute('width', bb.width + 18); rect.setAttribute('height', bb.height + 8); rect.setAttribute('rx', (bb.height + 8) / 2); rect.setAttribute('stroke', c); } catch (er) {}
      } else svg.appendChild(g);
    });
  };

  /** úvodní pohled: celá mapa, pokud je čitelná; jinak přiblížení na hlavní pojem */
  MapView.prototype.start = function () {
    this.fit();
    if (this.scale >= 0.5) return;
    var hub = null;
    this.data.nodes.forEach(function (n) { if (n.type !== 'group' && (!hub || (n._deg || 0) > (hub._deg || 0))) hub = n; });
    if (!hub) return;
    var W = this.wrap.clientWidth, H = this.wrap.clientHeight;
    this.scale = 0.75;
    this.tx = W / 2 - (hub.x + this.ox + hub.width / 2) * this.scale; this.ty = H / 2 - (hub.y + this.oy + hub.height / 2) * this.scale;
    this.apply();
  };

  MapView.prototype.apply = function () { this.canvas.style.transform = 'translate(' + this.tx + 'px,' + this.ty + 'px) scale(' + this.scale + ')'; };

  MapView.prototype.fit = function () {
    var b = this.bounds(), W = this.wrap.clientWidth, H = this.wrap.clientHeight;
    this.scale = Math.max(0.08, Math.min(1.2, Math.min((W - 60) / (b.w || 1), (H - 120) / (b.h || 1))));
    this.tx = (W - b.w * this.scale) / 2 - (b.x + this.ox) * this.scale;
    this.ty = (H - b.h * this.scale) / 2 - (b.y + this.oy) * this.scale + 20;
    this.apply();
  };

  MapView.prototype.zoomAt = function (f, cx, cy) {
    var ns = Math.max(0.08, Math.min(3, this.scale * f));
    f = ns / this.scale;
    this.tx = cx - (cx - this.tx) * f; this.ty = cy - (cy - this.ty) * f; this.scale = ns; this.apply();
  };

  MapView.prototype.centerOn = function (n) {
    var W = this.wrap.clientWidth, H = this.wrap.clientHeight;
    if (this.scale < 0.7) this.scale = 0.9;
    this.tx = W / 2 - (n.x + this.ox + n.width / 2) * this.scale; this.ty = H / 2 - (n.y + this.oy + n.height / 2) * this.scale - 40;
    this.canvas.style.transition = 'transform .35s ease'; this.apply();
    var c = this.canvas; setTimeout(function () { c.style.transition = ''; }, 380);
  };

  MapView.prototype.select = function (id) {
    var self = this;
    this.sel = id;
    if (this.selEdge) { this.selEdge = null; Array.prototype.forEach.call(this.svg.querySelectorAll('g.e.sel'), function (g) { g.classList.remove('sel'); }); if (this.onEdge) this.onEdge(null); }
    var nb = {}; if (id) { nb[id] = 1; this.data.edges.forEach(function (e) { if (e.fromNode === id) nb[e.toNode] = 1; if (e.toNode === id) nb[e.fromNode] = 1; }); }
    Object.keys(this.nodeEls).forEach(function (k) {
      var el = self.nodeEls[k], n = self.byId(k);
      el.classList.toggle('sel', k === id);
      el.classList.toggle('dim', !!id && !nb[k] && n.type !== 'group');
    });
    Array.prototype.forEach.call(this.svg.querySelectorAll('g.e'), function (g) { g.style.opacity = !id || g.dataset.from === id || g.dataset.to === id ? '1' : '.2'; });
    if (this.onSelect) this.onSelect(id ? this.byId(id) : null);
  };

  MapView.prototype.bind = function () {
    var self = this, wrap = this.wrap, drag = null, pts = {}, pinch = null;
    wrap.addEventListener('wheel', function (e) {
      e.preventDefault();
      var r = wrap.getBoundingClientRect();
      self.zoomAt(e.deltaY < 0 ? 1.12 : 1 / 1.12, e.clientX - r.left, e.clientY - r.top);
    }, { passive: false });
    wrap.addEventListener('pointerdown', function (e) {
      if (e.target.closest('.map-tools, .map-info, a, input, button')) return;
      pts[e.pointerId] = [e.clientX, e.clientY];
      var nodeEl = e.target.closest('.map-node');
      var ids = Object.keys(pts);
      if (ids.length === 2) { var a = pts[ids[0]], b = pts[ids[1]]; pinch = { d: Math.hypot(a[0] - b[0], a[1] - b[1]), s: self.scale }; drag = null; return; }
      if (self.editable) {
        var port = e.target.closest('.mn-port');
        if (port) { drag = { link: true, node: self.byId(port.closest('.map-node').dataset.id), side: port.dataset.side, x: e.clientX, y: e.clientY, moved: false }; wrap.setPointerCapture(e.pointerId); return; }
        var eg = (e.target.classList && e.target.classList.contains('e-hit')) || e.target.closest('.e-lbl') ? e.target.closest('g.e') : null;
        if (eg) { delete pts[e.pointerId]; self.selectEdge(eg.dataset.id); return; }
      }
      if (self.editable && nodeEl && !nodeEl.classList.contains('group') && !e.shiftKey) {
        var n = self.byId(nodeEl.dataset.id);
        drag = { node: n, x: e.clientX, y: e.clientY, nx: n.x, ny: n.y, nw: n.width, nh: n.height, moved: false, resize: !!e.target.closest('.mn-resize') };
      } else drag = { pan: true, x: e.clientX, y: e.clientY, tx: self.tx, ty: self.ty, moved: false, nodeEl: nodeEl };
      wrap.setPointerCapture(e.pointerId);
    });
    wrap.addEventListener('pointermove', function (e) {
      if (pts[e.pointerId]) pts[e.pointerId] = [e.clientX, e.clientY];
      var ids = Object.keys(pts);
      if (pinch && ids.length === 2) {
        var a = pts[ids[0]], b = pts[ids[1]], r = wrap.getBoundingClientRect();
        var f = (pinch.s * Math.hypot(a[0] - b[0], a[1] - b[1]) / pinch.d) / self.scale;
        self.zoomAt(f, (a[0] + b[0]) / 2 - r.left, (a[1] + b[1]) / 2 - r.top);
        return;
      }
      if (!drag) return;
      var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
      if (Math.abs(dx) + Math.abs(dy) > 3) drag.moved = true;
      if (drag.link) {
        var mp = self.toMap(e.clientX, e.clientY), a0 = anchor(drag.node, drag.side), tdx = mp[0] - a0[0], tdy = mp[1] - a0[1];
        var s2 = Math.abs(tdx) > Math.abs(tdy) ? (tdx > 0 ? 'left' : 'right') : (tdy > 0 ? 'top' : 'bottom');
        var tp = self.svg.querySelector('.e-temp');
        tp.setAttribute('d', edgeGeom(a0[0] + self.ox, a0[1] + self.oy, drag.side, mp[0] + self.ox, mp[1] + self.oy, s2).d);
        var hn = document.elementFromPoint(e.clientX, e.clientY); hn = hn && hn.closest ? hn.closest('.map-node:not(.group)') : null;
        Object.keys(self.nodeEls).forEach(function (k) { self.nodeEls[k].classList.toggle('link-target', !!hn && self.nodeEls[k] === hn && k !== drag.node.id); });
        return;
      }
      if (drag.pan) { self.tx = drag.tx + dx; self.ty = drag.ty + dy; self.apply(); }
      else if (drag.node && drag.moved && drag.resize) {
        var nd = drag.node, rel = self.nodeEls[nd.id];
        nd.width = Math.max(80, Math.round((drag.nw + dx / self.scale) / 10) * 10); nd.height = Math.max(40, Math.round((drag.nh + dy / self.scale) / 10) * 10); nd.fixed = 1;
        rel.style.width = nd.width + 'px'; rel.style.height = nd.height + 'px';
        self.drawEdges();
      }
      else if (drag.node && drag.moved) {
        drag.node.x = Math.round((drag.nx + dx / self.scale) / 10) * 10; drag.node.y = Math.round((drag.ny + dy / self.scale) / 10) * 10;
        var el = self.nodeEls[drag.node.id]; el.style.left = (drag.node.x + self.ox) + 'px'; el.style.top = (drag.node.y + self.oy) + 'px';
        self.drawEdges();
      }
    });
    function up(e) {
      delete pts[e.pointerId];
      if (pinch && Object.keys(pts).length < 2) { pinch = null; return; }
      if (!drag) return;
      var d = drag; drag = null;
      if (d.link) {
        self.svg.querySelector('.e-temp').setAttribute('d', '');
        Object.keys(self.nodeEls).forEach(function (k) { self.nodeEls[k].classList.remove('link-target'); });
        var tn = document.elementFromPoint(e.clientX, e.clientY); tn = tn && tn.closest ? tn.closest('.map-node:not(.group)') : null;
        if (tn && tn.dataset.id !== d.node.id) { if (self.onLink) self.onLink(d.node.id, tn.dataset.id); }
        else if (!tn && d.moved && self.onLinkNew) { var mp2 = self.toMap(e.clientX, e.clientY); self.onLinkNew(d.node.id, d.side, mp2[0], mp2[1]); }
        return;
      }
      if (!d.moved) {
        var el = d.node ? self.nodeEls[d.node.id] : d.nodeEl;
        var hit = document.elementFromPoint(e.clientX, e.clientY);
        if (el && !self.editable && hit && hit.closest && hit.closest('.mn-video')) { self.playId = el.dataset.id; self.select(el.dataset.id); }
        else if (el && !el.classList.contains('group')) { if (el.dataset.id !== self.sel) self.playId = null; self.select(el.dataset.id === self.sel && !self.editable ? null : el.dataset.id); }
        else if (!el) self.select(null);
      } else if (d.node && self.onChange) self.onChange();
    }
    wrap.addEventListener('pointerup', up); wrap.addEventListener('pointercancel', up);
    wrap.addEventListener('dblclick', function (e) {
      if (!self.editable || e.target.closest('.map-tools, .map-info, a, input, button, g.e')) return;
      var ne = e.target.closest('.map-node');
      if (ne && !ne.classList.contains('group')) { if (self.onNodeDbl) self.onNodeDbl(ne.dataset.id); return; }
      var mp = self.toMap(e.clientX, e.clientY); if (self.onCanvasDbl) self.onCanvasDbl(mp[0], mp[1]);
    });
    wrap.addEventListener('keydown', function (e) {
      if (/INPUT|TEXTAREA/.test(e.target.tagName)) return;
      if (e.key === '+' || e.key === '=') self.zoomAt(1.2, wrap.clientWidth / 2, wrap.clientHeight / 2);
      if (e.key === '-') self.zoomAt(1 / 1.2, wrap.clientWidth / 2, wrap.clientHeight / 2);
      var step = 60;
      if (e.key === 'ArrowLeft') { self.tx += step; self.apply(); } if (e.key === 'ArrowRight') { self.tx -= step; self.apply(); }
      if (e.key === 'ArrowUp') { self.ty += step; self.apply(); } if (e.key === 'ArrowDown') { self.ty -= step; self.apply(); }
    });
  };

  /** pořadí pro procházení: od nejpropojenějšího uzlu do šířky */
  MapView.prototype.walkOrder = function () {
    var ns = this.data.nodes.filter(function (n) { return n.type !== 'group'; });
    if (!ns.length) return [];
    var deg = {}; this.data.edges.forEach(function (e) { deg[e.fromNode] = (deg[e.fromNode] || 0) + 1; deg[e.toNode] = (deg[e.toNode] || 0) + 1; });
    ns.sort(function (a, b) { return (deg[b.id] || 0) - (deg[a.id] || 0); });
    var seen = {}, order = [], q = [ns[0].id], self = this;
    while (order.length < ns.length) {
      if (!q.length) { var rest = ns.filter(function (n) { return !seen[n.id]; }); if (!rest.length) break; q.push(rest[0].id); }
      var id = q.shift(); if (seen[id]) continue; seen[id] = 1; order.push(id);
      self.data.edges.forEach(function (e) { if (e.fromNode === id && !seen[e.toNode]) q.push(e.toNode); if (e.toNode === id && !seen[e.fromNode]) q.push(e.fromNode); });
    }
    return order;
  };

  global.MapView = MapView;
  global.mapSplitText = splitText;
  global.mapMd = md;
  global.mapNodeMedia = nodeMedia;
  global.mapTextNoVideo = textNoVideo;
  global.mapVideoEmbed = videoEmbed;
  global.mapIsVideo = isVideo;
  global.mapIconHtml = iconHtml;

  // stránka pro studenty
  document.addEventListener('DOMContentLoaded', function () {
    var wrap = document.querySelector('[data-map]');
    if (!wrap || !global.MAP || wrap.hasAttribute('data-editor')) return;
    var info = wrap.querySelector('[data-info]');
    var mv = new MapView(wrap, global.MAP, { media: global.MAP_MEDIA, onSelect: function (n) {
      info.hidden = !n;
      if (!n) return;
      var me = nodeMedia(n, mv.media);
      var p = splitText({ text: textNoVideo(n.text || n.label, me.video) });
      if (!p[0] && n.type === 'file' && n.file) p[0] = fileName(n.file);
      var media = '';
      if (me.video) media = '<div class="mi-video">' + (mv.playId === n.id ? videoEmbed(me.video) : '<button type="button" class="mi-video-btn" data-play' + (videoThumb(me.video) ? ' style="background-image:url(' + esc(videoThumb(me.video)) + ')"' : '') + '><span class="mn-play"></span><span class="sr-only">Přehrát video</span></button>') + '</div>' +
        '<a class="hint" href="' + esc(watchUrl(me.video)) + '" target="_blank" rel="noopener">Nejde přehrát? Otevřít ve zdroji ↗</a>';
      else if (me.image) media = '<a class="mi-img" href="' + esc(me.image) + '" target="_blank" rel="noopener"><img src="' + esc(me.image) + '" alt=""></a>';
      if (me.doc) media += '<a class="btn btn-soft btn-sm" href="' + esc(me.doc) + '" target="_blank" rel="noopener">📄 Otevřít ' + esc(fileName(me.doc)) + '</a>';
      if (me.link) media += '<a class="btn btn-soft btn-sm" href="' + esc(me.link) + '" target="_blank" rel="noopener">↗ ' + esc(hostOf(me.link)) + '</a>';
      var links = mv.data.edges.filter(function (e) { return e.fromNode === n.id || e.toNode === n.id; }).map(function (e) {
        var o = mv.byId(e.fromNode === n.id ? e.toNode : e.fromNode); if (!o) return '';
        return '<li>' + (e.label ? '<i>' + esc(e.label) + '</i> → ' : '') + '<button type="button" class="btn btn-soft btn-sm" data-go="' + esc(o.id) + '">' + esc(splitText(o)[0] || o.label || '…') + '</button></li>';
      }).join('');
      info.innerHTML = '<div style="display:flex;justify-content:space-between;gap:8px"><h3 style="margin:0">' + md(p[0]) + '</h3><button type="button" class="btn btn-soft btn-sm btn-icon" data-x aria-label="Zavřít">×</button></div>' + (media ? '<div class="mi-media">' + media + '</div>' : '') + (p[1] ? '<p style="margin:8px 0 0">' + md(p[1]) + '</p>' : '') + (links ? '<ul style="list-style:none;padding:0;margin:12px 0 0;display:flex;flex-direction:column;gap:6px">' + links + '</ul>' : '');
    } });
    info.addEventListener('click', function (e) {
      var g = e.target.closest('[data-go]'); if (g) { mv.playId = null; mv.select(g.dataset.go); mv.centerOn(mv.byId(g.dataset.go)); }
      if (e.target.closest('[data-play]')) { mv.playId = mv.sel; mv.select(mv.sel); }
      if (e.target.closest('[data-x]')) { mv.playId = null; mv.select(null); }
    });
    wrap.querySelectorAll('[data-zoom]').forEach(function (b) { b.addEventListener('click', function () { mv.zoomAt(parseFloat(b.dataset.zoom), wrap.clientWidth / 2, wrap.clientHeight / 2); }); });
    wrap.querySelector('[data-fit]').addEventListener('click', function () { mv.select(null); mv.fit(); });
    var order = null, step = -1;
    wrap.querySelector('[data-walk]').addEventListener('click', function () {
      if (!order) order = mv.walkOrder();
      step = (step + 1) % order.length;
      var n = mv.byId(order[step]); mv.select(n.id); mv.centerOn(n);
      this.textContent = 'Další pojem (' + (step + 1) + '/' + order.length + ')';
    });
    var s = wrap.querySelector('[data-map-search]');
    s.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      var q = s.value.trim().toLowerCase(); if (!q) return;
      var hit = mv.data.nodes.filter(function (n) { return (n.text || n.label || '').toLowerCase().indexOf(q) >= 0; })[0];
      if (hit) { mv.select(hit.id); mv.centerOn(hit); } else toast('Pojem v mapě nenajdu.', true);
    });
    window.addEventListener('resize', function () { mv.fit(); });
  });
})(window);
