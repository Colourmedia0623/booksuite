/* Event floor planner: tables and fixtures placed to scale in a room (metres). Drag to move, pick to edit.
   <div data-fplan data-floor='{...}' data-types='{...}' data-fill='{"tableKey": n}' data-mode="edit|view" data-save="url"> */
(function () {
  var NS = 'http://www.w3.org/2000/svg';
  function el(n, a) { var e = document.createElementNS(NS, n); for (var k in a) e.setAttribute(k, a[k]); return e; }
  function r1(n) { return Math.round(n * 10) / 10; }

  function Planner(box) {
    var types = JSON.parse(box.dataset.types || '{}');
    var floor = JSON.parse(box.dataset.floor || '{}');
    var fill = JSON.parse(box.dataset.fill || '{}');
    var edit = box.dataset.mode === 'edit';
    floor.w = floor.w || 20; floor.l = floor.l || 15; floor.items = floor.items || [];
    var svg = box.querySelector('svg'), sel = null, dirty = false, panel = box.querySelector('[data-fp-panel]');
    var status = box.querySelector('[data-fp-status]');
    var S = 100; // svg units per metre

    function seated(t) { return (types[t.type] || [])[3] !== undefined && +t.seats > 0; }
    function nextName(type) {
      if (type === 'top') return 'Top table';
      var n = floor.items.filter(function (t) { return seated(t) && t.type !== 'top'; }).length + 1;
      return 'Table ' + n;
    }
    function key() { return 't' + Math.random().toString(36).slice(2, 8); }

    function seatsFor(t) {
      var out = [], n = +t.seats || 0, w = t.w * S, h = t.h * S, gap = 32;
      if (!n) return out;
      if ((types[t.type] || [])[4]) { // round
        var rr = w / 2 + gap;
        for (var i = 0; i < n; i++) { var a = -Math.PI / 2 + i * 2 * Math.PI / n; out.push([Math.cos(a) * rr, Math.sin(a) * rr]); }
      } else if (t.type === 'top') {
        for (var j = 0; j < n; j++) out.push([-w / 2 + (j + .5) * w / n, -h / 2 - gap]);
      } else {
        var top = Math.ceil(n / 2), bot = n - top;
        for (var k = 0; k < top; k++) out.push([-w / 2 + (k + .5) * w / top, -h / 2 - gap]);
        for (var m = 0; m < bot; m++) out.push([-w / 2 + (m + .5) * w / bot, h / 2 + gap]);
      }
      return out;
    }

    function draw() {
      svg.setAttribute('viewBox', [-60, -60, floor.w * S + 120, floor.l * S + 120].join(' '));
      svg.innerHTML = '';
      svg.appendChild(el('rect', { x: 0, y: 0, width: floor.w * S, height: floor.l * S, class: 'fp-room' }));
      for (var gx = 1; gx < floor.w; gx++) svg.appendChild(el('line', { x1: gx * S, y1: 0, x2: gx * S, y2: floor.l * S, class: 'fp-grid' }));
      for (var gy = 1; gy < floor.l; gy++) svg.appendChild(el('line', { x1: 0, y1: gy * S, x2: floor.w * S, y2: gy * S, class: 'fp-grid' }));
      var lab = el('text', { x: floor.w * S / 2, y: floor.l * S + 44, class: 'fp-dim' }); lab.textContent = floor.w + ' m × ' + floor.l + ' m'; svg.appendChild(lab);
      floor.items.forEach(function (t) {
        var g = el('g', { class: 'fp-item fp-' + t.type + (sel === t ? ' on' : '') + (seated(t) ? ' fp-seated' : ''), transform: 'translate(' + t.x * S + ',' + t.y * S + ') rotate(' + (t.rot || 0) + ')' });
        g.dataset.k = t.k;
        seatsFor(t).forEach(function (p, i) { g.appendChild(el('circle', { cx: p[0], cy: p[1], r: 17, class: 'fp-chair' + (fill[t.k] > i ? ' full' : '') })); });
        var round = (types[t.type] || [])[4];
        g.appendChild(round ? el('ellipse', { cx: 0, cy: 0, rx: t.w * S / 2, ry: t.h * S / 2, class: 'fp-top' }) : el('rect', { x: -t.w * S / 2, y: -t.h * S / 2, width: t.w * S, height: t.h * S, rx: 6, class: 'fp-top' }));
        var tx = el('text', { x: 0, y: seated(t) ? -4 : 6, class: 'fp-name', transform: 'rotate(' + -(t.rot || 0) + ')' }); tx.textContent = t.name; g.appendChild(tx);
        if (seated(t)) { var c = el('text', { x: 0, y: 26, class: 'fp-count', transform: 'rotate(' + -(t.rot || 0) + ')' }); c.textContent = (fill[t.k] !== undefined ? fill[t.k] + ' / ' : '') + t.seats; g.appendChild(c); }
        svg.appendChild(g);
      });
      if (edit) side();
      var tot = floor.items.reduce(function (a, t) { return a + (seated(t) ? +t.seats : 0); }, 0), nt = floor.items.filter(seated).length;
      box.querySelectorAll('[data-fp-total]').forEach(function (e) { e.textContent = nt + ' table' + (nt === 1 ? '' : 's') + ', ' + tot + ' seats'; });
    }

    function side() {
      if (!panel) return;
      panel.hidden = !sel;
      if (!sel) return;
      panel.querySelectorAll('[data-f]').forEach(function (i) { i.value = sel[i.dataset.f]; });
      panel.querySelector('[data-f="seats"]').closest('label').hidden = (types[sel.type] || [])[3] === 0 && !+sel.seats;
    }
    function changed() { dirty = true; if (status) status.textContent = 'Not saved yet'; draw(); }

    if (edit) {
      box.querySelectorAll('[data-fp-add]').forEach(function (b) {
        b.addEventListener('click', function () {
          var ty = b.dataset.fpAdd, d = types[ty];
          var t = { k: key(), type: ty, name: d[3] ? nextName(ty) : d[0], seats: d[3], w: d[1], h: d[2], rot: 0, x: r1(floor.w / 2), y: r1(floor.l / 2) };
          floor.items.push(t); sel = t; changed();
        });
      });
      if (panel) {
        panel.querySelectorAll('[data-f]').forEach(function (i) {
          i.addEventListener('input', function () {
            if (!sel) return;
            var f = i.dataset.f, v = i.value;
            sel[f] = f === 'name' ? v.slice(0, 40) : Math.max(0, parseFloat(v) || 0);
            if (f === 'rot') sel.rot = ((parseInt(v, 10) || 0) % 360 + 360) % 360;
            changed();
          });
        });
        panel.querySelector('[data-fp-del]').addEventListener('click', function () { floor.items = floor.items.filter(function (t) { return t !== sel; }); sel = null; changed(); });
        panel.querySelector('[data-fp-dup]').addEventListener('click', function () { var c = JSON.parse(JSON.stringify(sel)); c.k = key(); c.x = r1(Math.min(floor.w, c.x + 0.5 + c.w)); if (seated(c)) c.name = nextName(c.type); floor.items.push(c); sel = c; changed(); });
        panel.querySelector('[data-fp-turn]').addEventListener('click', function () { sel.rot = ((sel.rot || 0) + 45) % 360; changed(); });
      }
      box.querySelectorAll('[data-room]').forEach(function (i) {
        i.value = floor[i.dataset.room];
        i.addEventListener('change', function () { floor[i.dataset.room] = Math.max(2, Math.min(200, r1(parseFloat(i.value) || 10))); changed(); });
      });
      var drag = null;
      function pt(e) { var p = svg.createSVGPoint(); p.x = e.clientX; p.y = e.clientY; return p.matrixTransform(svg.getScreenCTM().inverse()); }
      svg.addEventListener('pointerdown', function (e) {
        var g = e.target.closest('.fp-item');
        sel = g ? floor.items.find(function (t) { return t.k === g.dataset.k; }) : null;
        if (sel) { var p = pt(e); drag = { dx: p.x / S - sel.x, dy: p.y / S - sel.y }; svg.setPointerCapture(e.pointerId); e.preventDefault(); }
        draw();
      });
      svg.addEventListener('pointermove', function (e) {
        if (!drag || !sel) return;
        var p = pt(e);
        sel.x = Math.max(0, Math.min(floor.w, r1(p.x / S - drag.dx)));
        sel.y = Math.max(0, Math.min(floor.l, r1(p.y / S - drag.dy)));
        dirty = true; if (status) status.textContent = 'Not saved yet';
        var g = svg.querySelector('[data-k="' + sel.k + '"]'); if (g) g.setAttribute('transform', 'translate(' + sel.x * S + ',' + sel.y * S + ') rotate(' + (sel.rot || 0) + ')');
      });
      svg.addEventListener('pointerup', function () { if (drag) { drag = null; draw(); } });
      document.addEventListener('keydown', function (e) {
        if (!sel || /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) return;
        var st = e.shiftKey ? 1 : 0.1, m = { ArrowLeft: [-st, 0], ArrowRight: [st, 0], ArrowUp: [0, -st], ArrowDown: [0, st] }[e.key];
        if (m) { sel.x = r1(Math.max(0, Math.min(floor.w, sel.x + m[0]))); sel.y = r1(Math.max(0, Math.min(floor.l, sel.y + m[1]))); changed(); e.preventDefault(); }
        if (e.key === 'Delete' || e.key === 'Backspace') { floor.items = floor.items.filter(function (t) { return t !== sel; }); sel = null; changed(); e.preventDefault(); }
      });
      box.querySelectorAll('form[data-fp-form]').forEach(function (f) {
        f.addEventListener('submit', function () { f.querySelector('[name=floor]').value = JSON.stringify(floor); dirty = false; });
      });
      window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    }
    draw();
  }
  document.querySelectorAll('[data-fplan]').forEach(Planner);
})();
