/* Sdílená nástěnka postřehů (wall) a sdílená tabule na kreslení (draw).
 * Collab.mount(el, { board: id | src: 'api/collab/v/…', kind: 'wall'|'draw', present: bool, title: '' })
 * Synchronizace pollingem: GET api/collab/{id}?since=seq → změny od posledního dotazu. */
(function (global) {
  'use strict';
  var NOTE = { y: 'žlutá', p: 'růžová', b: 'modrá', g: 'zelená', o: 'oranžová', v: 'fialová' };
  var PEN = ['#0F2747', '#E5484D', '#F28C28', '#E0B000', '#2E9E5B', '#18A0C8', '#2A5BA8', '#7B4CC2', '#E86FA8', '#FFFFFF'];
  var W = 1600, H = 1000;

  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function ago(t) {
    var s = Math.max(0, Math.round(Date.now() / 1000 - t));
    if (s < 60) return 'teď'; if (s < 3600) return 'před ' + Math.round(s / 60) + ' min';
    if (s < 86400) return 'před ' + Math.round(s / 3600) + ' h';
    var d = new Date(t * 1000); return d.getDate() + '. ' + (d.getMonth() + 1) + '.';
  }
  function linkify(t) { return esc(t).replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>').replace(/\n/g, '<br>'); }
  function lsGet(k, d) { try { var v = localStorage.getItem(k); return v == null ? d : v; } catch (e) { return d; } }
  function lsSet(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  function toastMsg(t, err) { if (global.toast) global.toast(t, err); }

  /* ── společné jádro: stav + polling */
  function Board(root, opts) {
    this.root = root; this.opts = opts; this.items = {}; this.order = []; this.seq = 0; this.id = opts.board || null;
    this.locked = false; this.can = true; this.mod = false; this.timer = null; this.alive = true; this.fail = 0;
    this.interval = opts.kind === 'draw' ? 1500 : 3000;
  }
  Board.prototype.api = function (act, body) { return pstApi('api/collab/' + this.id + (act ? '/' + act : ''), body || null); };
  Board.prototype.start = function () {
    var self = this;
    var go = function () { self.poll(); };
    if (this.id) return go();
    pstApi(this.opts.src).then(function (j) { if (j.error) { self.root.innerHTML = '<p class="cb-err">' + esc(j.error) + '</p>'; return; } self.id = j.id; go(); });
  };
  Board.prototype.poll = function () {
    var self = this; clearTimeout(this.timer);
    if (!this.alive) return;
    if (!document.body.contains(this.root)) { this.alive = false; return; }
    if (document.hidden) { this.timer = setTimeout(function () { self.poll(); }, 4000); return; }
    pstApi('api/collab/' + this.id + '?since=' + this.seq + '&t=' + Date.now()).then(function (j) {
      if (j.error) { self.fail++; } else {
        self.fail = 0;
        var flags = self.locked !== j.locked || self.can !== j.can || self.mod !== j.mod;
        self.locked = j.locked; self.can = j.can; self.mod = j.mod;
        var ch = false;
        (j.items || []).forEach(function (it) {
          if (it.del) { if (self.items[it.id]) { delete self.items[it.id]; ch = true; self.removed(it.id); } return; }
          if (!self.items[it.id]) self.order.push(it.id);
          self.items[it.id] = it; ch = true; self.upsert(it);
        });
        if (j.seq < self.seq) { self.seq = 0; self.items = {}; self.order = []; self.reset(); self.timer = setTimeout(function () { self.poll(); }, 50); return; }
        self.seq = j.seq;
        if (flags || !self.ready) { self.ready = true; self.flags(); }
        if (ch) self.changed();
      }
      self.timer = setTimeout(function () { self.poll(); }, self.fail ? Math.min(15000, self.interval * (1 + self.fail)) : self.interval);
    }, function () { self.fail++; self.timer = setTimeout(function () { self.poll(); }, 5000); });
  };
  Board.prototype.now = function () { var self = this; clearTimeout(this.timer); this.timer = setTimeout(function () { self.poll(); }, 120); };
  Board.prototype.reset = function () {}; Board.prototype.upsert = function () {}; Board.prototype.removed = function () {}; Board.prototype.changed = function () {}; Board.prototype.flags = function () {};
  Board.prototype.modBar = function (bar) {
    var self = this;
    var lock = el('button', 'btn btn-ghost btn-sm cb-lock'); lock.type = 'button';
    var clr = el('button', 'btn btn-ghost btn-sm', '🧹 Vyčistit vše'); clr.type = 'button';
    lock.addEventListener('click', function () { self.api('lock', { locked: !self.locked }).then(function (j) { if (j.error) return toastMsg(j.error, true); self.now(); }); });
    clr.addEventListener('click', function () { if (!confirm(self.opts.kind === 'wall' ? 'Smazat všechny postřehy na nástěnce?' : 'Smazat celou tabuli?')) return; self.api('clear', {}).then(function (j) { if (j.error) return toastMsg(j.error, true); self.now(); }); });
    bar.appendChild(lock); bar.appendChild(clr);
    this._lockBtn = lock;
  };
  Board.prototype.modFlags = function () {
    if (this._lockBtn) { this._lockBtn.textContent = this.locked ? '🔒 Zamčeno – odemknout' : '🔓 Zamknout'; this._lockBtn.classList.toggle('on', this.locked); }
  };

  /* ═════════ NÁSTĚNKA POSTŘEHŮ ═════════ */
  function Wall(root, opts) {
    Board.call(this, root, opts);
    var self = this;
    root.classList.add('cb', 'cb-wall'); if (opts.present) root.classList.add('cb-present');
    root.innerHTML = '';
    var head = el('div', 'cb-head');
    if (opts.title && !opts.noTitle) head.appendChild(el('h2', 'cb-title', opts.title));
    var bar = el('div', 'cb-bar');
    this.countEl = el('span', 'cb-count');
    bar.appendChild(this.countEl);
    var sort = el('select', 'cb-sort'); sort.setAttribute('aria-label', 'Řazení');
    sort.innerHTML = '<option value="new">nejnovější</option><option value="top">nejoblíbenější</option><option value="old">nejstarší</option>';
    sort.value = lsGet('cb-sort', 'new'); this.sort = sort.value;
    sort.addEventListener('change', function () { self.sort = sort.value; lsSet('cb-sort', sort.value); self.changed(); });
    bar.appendChild(sort);
    this.modWrap = el('span', 'cb-modbar'); bar.appendChild(this.modWrap);
    head.appendChild(bar); root.appendChild(head);
    // psaní
    var f = el('form', 'cb-compose');
    f.innerHTML = '<textarea maxlength="600" rows="3" placeholder="Napište svůj postřeh, nápad nebo otázku…" aria-label="Váš postřeh"></textarea>' +
      '<div class="cb-compose-row"><span class="cb-colors" role="radiogroup" aria-label="Barva lístečku">' + Object.keys(NOTE).map(function (c) { return '<button type="button" class="cb-n-' + c + '" data-c="' + c + '" title="' + NOTE[c] + '" aria-label="' + NOTE[c] + '"></button>'; }).join('') + '</span>' +
      '<input class="cb-name" maxlength="40" placeholder="Jméno (nepovinné)" aria-label="Jméno, nepovinné"><button class="btn btn-sun btn-sm" type="submit">Přidat na nástěnku</button></div>';
    this.form = f; root.appendChild(f);
    this.lockNote = el('p', 'cb-locked', '🔒 Vyučující nástěnku zamkl – teď do ní nejde psát.'); this.lockNote.hidden = true; root.appendChild(this.lockNote);
    this.grid = el('div', 'cb-grid'); root.appendChild(this.grid);
    this.empty = el('p', 'cb-empty', 'Zatím tu nic není. Buďte první!'); root.appendChild(this.empty);
    var color = lsGet('cb-color', 'y'), ta = f.querySelector('textarea'), nm = f.querySelector('.cb-name');
    nm.value = lsGet('cb-name', opts.nick || '');
    function setC(c) { color = c; f.querySelectorAll('[data-c]').forEach(function (b) { b.classList.toggle('on', b.dataset.c === c); b.setAttribute('aria-checked', b.dataset.c === c ? 'true' : 'false'); }); ta.className = 'cb-n-' + c; }
    setC(color);
    f.querySelector('.cb-colors').addEventListener('click', function (e) { var b = e.target.closest('[data-c]'); if (b) { setC(b.dataset.c); lsSet('cb-color', b.dataset.c); } });
    ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); f.requestSubmit ? f.requestSubmit() : f.dispatchEvent(new Event('submit')); } });
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var t = ta.value.trim(); if (!t) return ta.focus();
      lsSet('cb-name', nm.value.trim());
      var btn = f.querySelector('[type=submit]'); btn.disabled = true;
      self.api('add', { d: { t: t, c: color }, author: nm.value.trim() }).then(function (j) {
        btn.disabled = false;
        if (j.error) return toastMsg(j.error, true);
        ta.value = ''; self.now();
      }, function () { btn.disabled = false; toastMsg('Nepodařilo se odeslat – zkontrolujte připojení.', true); });
    });
    this.grid.addEventListener('click', function (e) {
      var card = e.target.closest('.cb-note'); if (!card) return;
      var id = +card.dataset.id;
      if (e.target.closest('[data-like]')) { var it = self.items[id]; if (!it || !self.can) return; it.liked = !it.liked; it.likes += it.liked ? 1 : -1; self.upsert(it); self.api('like', { id: id }).then(function (j) { if (j.error) toastMsg(j.error, true); self.now(); }); }
      if (e.target.closest('[data-del]')) { if (!confirm('Smazat tento postřeh?')) return; self.api('del', { id: id }).then(function (j) { if (j.error) return toastMsg(j.error, true); self.now(); }); }
    });
    if (opts.present) f.hidden = true;
    this.start();
    var tick = setInterval(function () { if (!document.body.contains(root)) return clearInterval(tick); self.grid.querySelectorAll('[data-t]').forEach(function (s) { s.textContent = ago(+s.dataset.t); }); }, 30000);
  }
  Wall.prototype = Object.create(Board.prototype);
  Wall.prototype.card = function (it) {
    var c = el('article', 'cb-note cb-n-' + ((it.d && it.d.c) || 'y')); c.dataset.id = it.id;
    var del = (it.mine || this.mod) ? '<button type="button" class="cb-x" data-del title="Smazat" aria-label="Smazat">✕</button>' : '';
    c.innerHTML = del + '<div class="cb-text">' + linkify(it.d ? it.d.t : '') + '</div>' +
      '<footer><span class="cb-who">' + esc(it.a || 'Anonym') + (it.mine ? ' <i>(vy)</i>' : '') + ' · <span data-t="' + it.t + '">' + ago(it.t) + '</span></span>' +
      '<button type="button" class="cb-like' + (it.liked ? ' on' : '') + '" data-like aria-pressed="' + (it.liked ? 'true' : 'false') + '" title="Líbí se mi">' + (it.liked ? '❤️' : '🤍') + ' <b>' + (it.likes || '') + '</b></button></footer>';
    return c;
  };
  Wall.prototype.upsert = function (it) { var old = this.grid.querySelector('[data-id="' + it.id + '"]'), n = this.card(it); if (old) old.replaceWith(n); else { n.classList.add('cb-new'); this.grid.appendChild(n); } };
  Wall.prototype.removed = function (id) { var old = this.grid.querySelector('[data-id="' + id + '"]'); if (old) old.remove(); };
  Wall.prototype.reset = function () { this.grid.innerHTML = ''; };
  Wall.prototype.changed = function () {
    var self = this, ids = Object.keys(this.items).map(Number);
    ids.sort(function (a, b) {
      if (self.sort === 'top') return (self.items[b].likes - self.items[a].likes) || b - a;
      return self.sort === 'old' ? a - b : b - a;
    });
    ids.forEach(function (id) { var n = self.grid.querySelector('[data-id="' + id + '"]'); if (n) self.grid.appendChild(n); });
    this.countEl.textContent = ids.length + ' ' + (ids.length === 1 ? 'postřeh' : ids.length >= 2 && ids.length <= 4 ? 'postřehy' : 'postřehů');
    this.empty.hidden = ids.length > 0;
  };
  Wall.prototype.flags = function () {
    if (this.mod && !this.modWrap.childNodes.length) this.modBar(this.modWrap);
    this.modFlags();
    this.form.hidden = !!this.opts.present || !this.can;
    this.lockNote.hidden = this.can || !this.locked;
    var self = this; Object.keys(this.items).forEach(function (k) { self.upsert(self.items[k]); }); this.changed();
  };

  /* ═════════ SDÍLENÁ TABULE ═════════ */
  var NS = 'http://www.w3.org/2000/svg';
  function smooth(p) {
    if (p.length <= 4) return 'M' + p[0] + ' ' + p[1] + ' L' + (p[2] != null ? p[2] : p[0] + 0.1) + ' ' + (p[3] != null ? p[3] : p[1]);
    var d = 'M' + p[0] + ' ' + p[1];
    for (var i = 2; i < p.length - 2; i += 2) { var mx = (p[i] + p[i + 2]) / 2, my = (p[i + 1] + p[i + 3]) / 2; d += ' Q' + p[i] + ' ' + p[i + 1] + ' ' + mx + ' ' + my; }
    return d + ' L' + p[p.length - 2] + ' ' + p[p.length - 1];
  }
  function shapeNode(d) {
    var p = d.p, g, n;
    if (d.tool === 'text') {
      n = document.createElementNS(NS, 'text'); n.setAttribute('x', p[0]); n.setAttribute('y', p[1]); n.setAttribute('fill', d.c);
      n.setAttribute('font-size', Math.max(18, d.w * 6)); n.setAttribute('class', 'cb-svg-text');
      String(d.s || '').split('\n').forEach(function (ln, i) { var ts = document.createElementNS(NS, 'tspan'); ts.setAttribute('x', p[0]); ts.setAttribute('dy', i ? '1.2em' : '0'); ts.textContent = ln; n.appendChild(ts); });
      return n;
    }
    if (d.tool === 'rect' || d.tool === 'ell') {
      var x = Math.min(p[0], p[2]), y = Math.min(p[1], p[3]), w = Math.abs(p[2] - p[0]), h = Math.abs(p[3] - p[1]);
      if (d.tool === 'rect') { n = document.createElementNS(NS, 'rect'); n.setAttribute('x', x); n.setAttribute('y', y); n.setAttribute('width', w); n.setAttribute('height', h); n.setAttribute('rx', Math.min(10, w / 4, h / 4)); }
      else { n = document.createElementNS(NS, 'ellipse'); n.setAttribute('cx', x + w / 2); n.setAttribute('cy', y + h / 2); n.setAttribute('rx', w / 2); n.setAttribute('ry', h / 2); }
      n.setAttribute('stroke', d.c); n.setAttribute('stroke-width', d.w); n.setAttribute('fill', d.f ? d.c : 'none'); if (d.f) n.setAttribute('fill-opacity', '.25');
      return n;
    }
    n = document.createElementNS(NS, 'path');
    n.setAttribute('d', d.tool === 'pen' || d.tool === 'hl' ? smooth(p) : 'M' + p[0] + ' ' + p[1] + ' L' + p[2] + ' ' + p[3]);
    n.setAttribute('stroke', d.c); n.setAttribute('stroke-width', d.tool === 'hl' ? d.w * 3 : d.w); n.setAttribute('fill', 'none');
    n.setAttribute('stroke-linecap', 'round'); n.setAttribute('stroke-linejoin', 'round');
    if (d.tool === 'hl') { n.setAttribute('stroke-opacity', '.35'); n.setAttribute('stroke-linecap', 'square'); }
    if (d.tool === 'arrow') {
      g = document.createElementNS(NS, 'g'); g.appendChild(n);
      var ang = Math.atan2(p[3] - p[1], p[2] - p[0]), L = 10 + d.w * 3, a1 = ang + 2.6, a2 = ang - 2.6;
      var hd = document.createElementNS(NS, 'path');
      hd.setAttribute('d', 'M' + (p[2] + Math.cos(a1) * L) + ' ' + (p[3] + Math.sin(a1) * L) + ' L' + p[2] + ' ' + p[3] + ' L' + (p[2] + Math.cos(a2) * L) + ' ' + (p[3] + Math.sin(a2) * L));
      hd.setAttribute('stroke', d.c); hd.setAttribute('stroke-width', d.w); hd.setAttribute('fill', 'none'); hd.setAttribute('stroke-linecap', 'round'); hd.setAttribute('stroke-linejoin', 'round');
      g.appendChild(hd); return g;
    }
    return n;
  }
  function segDist(px, py, x1, y1, x2, y2) {
    var dx = x2 - x1, dy = y2 - y1, l = dx * dx + dy * dy, t = l ? Math.max(0, Math.min(1, ((px - x1) * dx + (py - y1) * dy) / l)) : 0;
    return Math.hypot(px - (x1 + t * dx), py - (y1 + t * dy));
  }
  /** vzdálenost bodu od prvku (pro gumu a výběr) */
  function hitDist(d, x, y) {
    var p = d.p, i, best = Infinity;
    if (d.tool === 'text') { var lines = String(d.s || '').split('\n'), fs = Math.max(18, d.w * 6), w = Math.max.apply(null, lines.map(function (l) { return l.length; })) * fs * 0.55, h = lines.length * fs * 1.2; return x >= p[0] - 6 && x <= p[0] + w + 6 && y >= p[1] - fs && y <= p[1] - fs + h + 6 ? 0 : Infinity; }
    if (d.tool === 'rect' || d.tool === 'ell') {
      var x1 = Math.min(p[0], p[2]), y1 = Math.min(p[1], p[3]), x2 = Math.max(p[0], p[2]), y2 = Math.max(p[1], p[3]);
      if (d.f && x >= x1 && x <= x2 && y >= y1 && y <= y2) return 0;
      if (d.tool === 'rect') return Math.min(segDist(x, y, x1, y1, x2, y1), segDist(x, y, x2, y1, x2, y2), segDist(x, y, x2, y2, x1, y2), segDist(x, y, x1, y2, x1, y1));
      var cx = (x1 + x2) / 2, cy = (y1 + y2) / 2, rx = (x2 - x1) / 2, ry = (y2 - y1) / 2, prev = null;
      for (i = 0; i <= 36; i++) { var a = i / 36 * Math.PI * 2, q = [cx + Math.cos(a) * rx, cy + Math.sin(a) * ry]; if (prev) best = Math.min(best, segDist(x, y, prev[0], prev[1], q[0], q[1])); prev = q; }
      return best;
    }
    if (p.length === 2) return Math.hypot(x - p[0], y - p[1]);
    for (i = 0; i < p.length - 2; i += 2) best = Math.min(best, segDist(x, y, p[i], p[i + 1], p[i + 2], p[i + 3]));
    return best;
  }

  function Draw(root, opts) {
    Board.call(this, root, opts);
    var self = this;
    root.classList.add('cb', 'cb-draw'); if (opts.present) root.classList.add('cb-present');
    root.innerHTML = '';
    var head = el('div', 'cb-head');
    if (opts.title && !opts.noTitle) head.appendChild(el('h2', 'cb-title', opts.title));
    var bar = el('div', 'cb-bar'); this.modWrap = el('span', 'cb-modbar'); bar.appendChild(this.modWrap); head.appendChild(bar);
    root.appendChild(head);
    this.tool = lsGet('cb-tool', 'pen'); this.color = lsGet('cb-pen', '#0F2747'); this.width = +lsGet('cb-w', '4'); this.fillOn = false;
    if (PEN.indexOf(this.color) < 0) this.color = '#0F2747';
    var tb = el('div', 'cb-tools'); tb.setAttribute('role', 'toolbar'); tb.setAttribute('aria-label', 'Nástroje tabule');
    var T = [['pen', '✏️', 'Pero'], ['hl', '🖍️', 'Zvýrazňovač'], ['line', '╱', 'Čára'], ['arrow', '➜', 'Šipka'], ['rect', '▭', 'Obdélník'], ['ell', '◯', 'Elipsa'], ['text', 'T', 'Text'], ['move', '✋', 'Posunout svůj prvek'], ['erase', '🧽', 'Guma (maže celé tahy)']];
    tb.innerHTML = '<span class="cb-tgroup">' + T.map(function (t) { return '<button type="button" data-tool="' + t[0] + '" title="' + t[2] + '" aria-label="' + t[2] + '">' + t[1] + '</button>'; }).join('') + '</span>' +
      '<span class="cb-tgroup cb-pens">' + PEN.map(function (c) { return '<button type="button" data-pen="' + c + '" style="--pc:' + c + '" title="Barva" aria-label="Barva ' + c + '"></button>'; }).join('') + '</span>' +
      '<span class="cb-tgroup">' + [[2, 'tenká'], [4, 'střední'], [9, 'silná']].map(function (w) { return '<button type="button" data-w="' + w[0] + '" title="' + w[1] + ' čára" aria-label="' + w[1] + ' čára"><i style="height:' + Math.max(2, w[0] / 1.4) + 'px"></i></button>'; }).join('') +
      '<button type="button" data-fill title="Vyplněné tvary" aria-label="Vyplněné tvary">◧</button></span>' +
      '<span class="cb-tgroup"><button type="button" data-undo title="Vrátit můj poslední tah" aria-label="Zpět">↶</button><button type="button" data-png title="Stáhnout jako obrázek" aria-label="Stáhnout PNG">⤓</button><button type="button" data-full title="Na celou obrazovku" aria-label="Na celou obrazovku">⛶</button></span>';
    root.appendChild(tb); this.tb = tb;
    this.lockNote = el('p', 'cb-locked', '🔒 Vyučující tabuli zamkl – teď na ni nejde kreslit.'); this.lockNote.hidden = true; root.appendChild(this.lockNote);
    var wrap = el('div', 'cb-canvas'); root.appendChild(wrap); this.wrap = wrap;
    var svg = document.createElementNS(NS, 'svg'); svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H); svg.setAttribute('class', 'cb-svg');
    svg.innerHTML = '<defs><pattern id="cbdots" width="40" height="40" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.6" fill="#D6DCE6"/></pattern></defs><rect class="cb-bg" width="' + W + '" height="' + H + '" fill="#fff"/><rect width="' + W + '" height="' + H + '" fill="url(#cbdots)"/><g class="cb-layer"></g><g class="cb-live"></g>';
    wrap.appendChild(svg); this.svg = svg; this.layer = svg.querySelector('.cb-layer'); this.liveG = svg.querySelector('.cb-live');
    this.nodes = {}; this.myStack = [];
    this.uiSync();
    tb.addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b) return;
      if (b.dataset.tool) { self.tool = b.dataset.tool; lsSet('cb-tool', self.tool); }
      else if (b.dataset.pen) { self.color = b.dataset.pen; lsSet('cb-pen', self.color); if (self.tool === 'erase' || self.tool === 'move') self.tool = 'pen'; }
      else if (b.dataset.w) { self.width = +b.dataset.w; lsSet('cb-w', self.width); }
      else if (b.hasAttribute('data-fill')) self.fillOn = !self.fillOn;
      else if (b.hasAttribute('data-undo')) self.undo();
      else if (b.hasAttribute('data-png')) self.png();
      else if (b.hasAttribute('data-full')) self.full();
      self.uiSync();
    });
    this.bindDraw();
    this.start();
  }
  Draw.prototype = Object.create(Board.prototype);
  Draw.prototype.uiSync = function () {
    var self = this;
    this.tb.querySelectorAll('[data-tool]').forEach(function (b) { b.classList.toggle('on', b.dataset.tool === self.tool); b.setAttribute('aria-pressed', b.dataset.tool === self.tool ? 'true' : 'false'); });
    this.tb.querySelectorAll('[data-pen]').forEach(function (b) { b.classList.toggle('on', b.dataset.pen === self.color); });
    this.tb.querySelectorAll('[data-w]').forEach(function (b) { b.classList.toggle('on', +b.dataset.w === self.width); });
    var fb = this.tb.querySelector('[data-fill]'); fb.classList.toggle('on', this.fillOn);
    this.wrap.dataset.tool = this.tool;
  };
  Draw.prototype.pt = function (e) {
    var m = this.svg.getScreenCTM(); if (!m) return [0, 0];
    var p = this.svg.createSVGPoint(); p.x = e.clientX; p.y = e.clientY; p = p.matrixTransform(m.inverse());
    return [Math.round(p.x), Math.round(p.y)];
  };
  Draw.prototype.upsert = function (it) {
    var old = this.nodes[it.id]; var n = shapeNode(it.d); n.dataset.id = it.id;
    if (old) old.replaceWith(n); else this.layer.appendChild(n);
    this.nodes[it.id] = n;
    // dočasně nakreslený tah (před potvrzením serverem) zmizí
    if (it.mine && this._pending && this._pending.length) { var pn = this._pending.shift(); if (pn && pn.parentNode) pn.remove(); }
  };
  Draw.prototype.removed = function (id) { if (this.nodes[id]) { this.nodes[id].remove(); delete this.nodes[id]; } };
  Draw.prototype.reset = function () { this.layer.innerHTML = ''; this.nodes = {}; };
  Draw.prototype.flags = function () {
    if (this.mod && !this.modWrap.childNodes.length) this.modBar(this.modWrap);
    this.modFlags();
    this.lockNote.hidden = this.can || !this.locked;
    this.root.classList.toggle('cb-ro', !this.can);
  };
  Draw.prototype.send = function (d, tmp) {
    var self = this;
    (this._pending = this._pending || []).push(tmp);
    this.api('add', { d: d, author: lsGet('cb-name', '') }).then(function (j) {
      if (j.error) { toastMsg(j.error, true); var i = self._pending.indexOf(tmp); if (i >= 0) self._pending.splice(i, 1); if (tmp.parentNode) tmp.remove(); return; }
      self.myStack.push(j.id); self.now();
    }, function () { toastMsg('Tah se nepodařilo uložit – zkontrolujte připojení.', true); if (tmp.parentNode) tmp.remove(); });
  };
  Draw.prototype.undo = function () {
    var self = this, id = null;
    while (this.myStack.length && !id) { var c = this.myStack.pop(); if (this.items[c]) id = c; }
    if (!id) { var mine = this.order.filter(function (k) { return self.items[k] && self.items[k].mine; }); id = mine.pop(); }
    if (!id) return toastMsg('Není co vracet.');
    this.removed(id); delete this.items[id];
    this.api('del', { id: id }).then(function () { self.now(); });
  };
  Draw.prototype.findAt = function (x, y, own) {
    var best = null, bd = Infinity, self = this;
    Object.keys(this.items).forEach(function (k) {
      var it = self.items[k]; if (own && !(it.mine || self.mod)) return;
      var d = hitDist(it.d, x, y), thr = 12 + (it.d.tool === 'hl' ? it.d.w * 1.5 : it.d.w / 2);
      if (d <= thr && d < bd) { bd = d; best = it; }
    });
    return best;
  };
  Draw.prototype.bindDraw = function () {
    var self = this, svg = this.svg, cur = null;
    svg.addEventListener('pointerdown', function (e) {
      if (!self.can || e.button > 0) return;
      e.preventDefault();
      var p = self.pt(e);
      if (self.tool === 'text') { self.textAt(p, e); return; }
      svg.setPointerCapture(e.pointerId);
      if (self.tool === 'erase') { cur = { erase: true, gone: {} }; self.eraseAt(p, cur); return; }
      if (self.tool === 'move') {
        var it = self.findAt(p[0], p[1], true);
        if (!it) { if (self.findAt(p[0], p[1], false)) toastMsg('Posunout můžete jen svůj prvek.'); return; }
        cur = { move: it, x: p[0], y: p[1], node: self.nodes[it.id] }; return;
      }
      cur = { d: { tool: self.tool, c: self.color, w: self.width, p: [p[0], p[1]] } };
      if (self.fillOn && (self.tool === 'rect' || self.tool === 'ell')) cur.d.f = 1;
      if (self.tool !== 'pen' && self.tool !== 'hl') cur.d.p = [p[0], p[1], p[0], p[1]];
      cur.node = shapeNode(cur.d); self.liveG.appendChild(cur.node);
    });
    svg.addEventListener('pointermove', function (e) {
      if (!cur) return;
      var p = self.pt(e);
      if (cur.erase) return self.eraseAt(p, cur);
      if (cur.move) { cur.dx = p[0] - cur.x; cur.dy = p[1] - cur.y; cur.node.setAttribute('transform', 'translate(' + cur.dx + ' ' + cur.dy + ')'); return; }
      var d = cur.d;
      if (d.tool === 'pen' || d.tool === 'hl') {
        var lx = d.p[d.p.length - 2], ly = d.p[d.p.length - 1];
        // sloučené pohyby (pero na tabletu) = plynulejší čára
        var evs = e.getCoalescedEvents ? e.getCoalescedEvents() : [e];
        evs.forEach(function (ce) { var q = self.pt(ce); if (Math.hypot(q[0] - lx, q[1] - ly) >= 2.5) { d.p.push(q[0], q[1]); lx = q[0]; ly = q[1]; } });
      } else { d.p[2] = p[0]; d.p[3] = p[1]; }
      var nn = shapeNode(d); cur.node.replaceWith(nn); cur.node = nn;
    });
    function end() {
      if (!cur) return;
      var c = cur; cur = null;
      if (c.erase) return;
      if (c.move) {
        if (!c.dx && !c.dy) return;
        var it = c.move; it.d.p = it.d.p.map(function (v, i) { return v + (i % 2 ? c.dy : c.dx); });
        self.upsert(it);
        self.api('move', { id: it.id, dx: c.dx, dy: c.dy }).then(function (j) { if (j.error) toastMsg(j.error, true); self.now(); });
        return;
      }
      var d = c.d;
      if (d.tool !== 'pen' && d.tool !== 'hl' && Math.hypot(d.p[2] - d.p[0], d.p[3] - d.p[1]) < 4) { c.node.remove(); return; }
      self.layer.appendChild(c.node);
      self.send(d, c.node);
    }
    svg.addEventListener('pointerup', end); svg.addEventListener('pointercancel', end);
  };
  Draw.prototype.eraseAt = function (p, cur) {
    var it = this.findAt(p[0], p[1], true);
    if (!it || cur.gone[it.id]) return;
    cur.gone[it.id] = 1;
    var self = this, id = it.id;
    this.removed(id); delete this.items[id];
    this.api('del', { id: id }).then(function (j) { if (j.error) toastMsg(j.error, true); self.now(); });
  };
  Draw.prototype.textAt = function (p, e) {
    var self = this, r = this.wrap.getBoundingClientRect();
    var inp = el('textarea', 'cb-textin'); inp.rows = 1; inp.placeholder = 'Napište text… (Enter = hotovo)';
    var fs = Math.max(18, this.width * 6), scale = r.width / W;
    inp.style.left = (e.clientX - r.left) + 'px'; inp.style.top = (e.clientY - r.top - fs * scale) + 'px';
    inp.style.fontSize = Math.max(13, fs * scale) + 'px'; inp.style.color = this.color;
    this.wrap.appendChild(inp); setTimeout(function () { inp.focus(); }, 10);
    var done = false;
    function fin(ok) {
      if (done) return; done = true;
      var s = inp.value.trim(); inp.remove();
      if (!ok || !s) return;
      var d = { tool: 'text', c: self.color, w: self.width, p: [p[0], p[1]], s: s };
      var n = shapeNode(d); self.layer.appendChild(n); self.send(d, n);
    }
    inp.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' && !ev.shiftKey) { ev.preventDefault(); fin(true); } if (ev.key === 'Escape') fin(false); });
    inp.addEventListener('blur', function () { fin(true); });
  };
  Draw.prototype.png = function () {
    var s = new XMLSerializer().serializeToString(this.svg).replace('<svg ', '<svg xmlns="http://www.w3.org/2000/svg" width="' + W + '" height="' + H + '" ');
    var img = new Image(), title = this.opts.title || 'tabule';
    img.onload = function () {
      var c = document.createElement('canvas'); c.width = W; c.height = H; var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, W, H); x.drawImage(img, 0, 0);
      var a = document.createElement('a'); a.href = c.toDataURL('image/png'); a.download = title.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.png'; document.body.appendChild(a); a.click(); a.remove();
    };
    img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(s);
  };
  Draw.prototype.full = function () {
    var r = this.root;
    if (document.fullscreenElement) document.exitFullscreen();
    else if (r.requestFullscreen) r.requestFullscreen().catch(function () { r.classList.toggle('cb-fs'); });
    else r.classList.toggle('cb-fs');
  };

  global.Collab = {
    mount: function (root, opts) {
      if (!root) return null;
      if (root._cb) { root._cb.alive = false; clearTimeout(root._cb.timer); }
      var b = opts.kind === 'draw' ? new Draw(root, opts) : new Wall(root, opts);
      root._cb = b; return b;
    }
  };
  // automatické připojení: <div data-collab="wall|draw" data-board="12" data-title="…">
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-collab][data-board]').forEach(function (n) { global.Collab.mount(n, { kind: n.dataset.collab, board: +n.dataset.board, title: n.dataset.title || '', noTitle: !!n.dataset.notitle, nick: n.dataset.nick || '' }); });
  });
})(window);
