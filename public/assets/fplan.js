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
      if (type === 'chairs') { return 'Row ' + (floor.items.filter(function (t) { return t.type === 'chairs'; }).length + 1); }
      var n = floor.items.filter(function (t) { return seated(t) && t.type !== 'top' && t.type !== 'chairs'; }).length + 1;
      return 'Table ' + n;
    }
    function key() { return 't' + Math.random().toString(36).slice(2, 8); }

    function seatsFor(t) {
      var out = [], n = +t.seats || 0, w = t.w * S, h = t.h * S, gap = 32;
      if (!n) return out;
      if ((types[t.type] || [])[4]) { // round
        var rr = w / 2 + gap;
        for (var i = 0; i < n; i++) { var a = -Math.PI / 2 + i * 2 * Math.PI / n; out.push([Math.cos(a) * rr, Math.sin(a) * rr]); }
      } else if (t.type === 'chairs') { // a row: the chairs are the item
        for (var c = 0; c < n; c++) out.push([-w / 2 + (c + .5) * w / n, 0]);
      } else if (t.type === 'classroom') { // facing the front: chairs behind the table only
        for (var q = 0; q < n; q++) out.push([-w / 2 + (q + .5) * w / n, h / 2 + gap]);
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
        var round = (types[t.type] || [])[4], isRow = t.type === 'chairs';
        if (isRow) { g.appendChild(el('rect', { x: -t.w * S / 2 - 6, y: -t.h * S / 2, width: t.w * S + 12, height: t.h * S, rx: 8, class: 'fp-top' })); }
        seatsFor(t).forEach(function (p, i) { g.appendChild(el('circle', { cx: p[0], cy: p[1], r: 17, class: 'fp-chair' + (fill[t.k] > i ? ' full' : '') })); });
        if (!isRow) { g.appendChild(round ? el('ellipse', { cx: 0, cy: 0, rx: t.w * S / 2, ry: t.h * S / 2, class: 'fp-top' }) : el('rect', { x: -t.w * S / 2, y: -t.h * S / 2, width: t.w * S, height: t.h * S, rx: 6, class: 'fp-top' })); }
        var tx = isRow ? el('text', { x: -t.w * S / 2 - 22, y: 7, class: 'fp-name fp-rowname' }) : el('text', { x: 0, y: seated(t) ? -4 : 6, class: 'fp-name', transform: 'rotate(' + -(t.rot || 0) + ')' });
        tx.textContent = t.name; g.appendChild(tx);
        if (seated(t) && !isRow) { var c = el('text', { x: 0, y: 26, class: 'fp-count', transform: 'rotate(' + -(t.rot || 0) + ')' }); c.textContent = (fill[t.k] !== undefined ? fill[t.k] + ' / ' : '') + t.seats; g.appendChild(c); }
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
      // Quick layouts: the room set out for the number of guests, the front (screen) at the top.
      function layout(kind) {
        var n = Math.max(1, +box.dataset.guests || 20), W = floor.w, L = floor.l, items = [], seats = 0;
        function add(type, x, y, o) {
          o = o || {}; var d = types[type];
          var t = { k: key(), type: type, name: o.name || d[0], seats: o.seats !== undefined ? o.seats : d[3], w: r1(o.w || d[1]), h: r1(o.h || d[2]), rot: o.rot || 0, x: r1(Math.max(0, Math.min(W, x))), y: r1(Math.max(0, Math.min(L, y))) };
          items.push(t); seats += +t.seats || 0; return t;
        }
        var front = kind !== 'banquet' && kind !== 'boardroom';
        if (front) { add('screen', W / 2, 0.5); add('lectern', Math.min(W - 0.6, W / 2 + 2.4), 1.1); }
        if (kind === 'boardroom') { add('screen', W / 2, 0.5); }
        var aisle = 1.2, side = 0.8, top = front ? 2.8 : 1.6, left = n, row = 1, blockW = (W - 2 * side - aisle) / 2;
        if (kind === 'theatre') {
          // Blocks either side of a centre aisle, at most 10 seats each, the rows evened out.
          var per = Math.max(1, Math.min(10, Math.floor(blockW / 0.5)));
          per = Math.max(1, Math.ceil(n / (2 * Math.ceil(n / (2 * per)))));
          for (var y = top; left > 0 && y <= L - 0.6 && items.length < 190; y += 1.0, row++) {
            for (var b = 0; b < 2 && left > 0; b++) {
              var k = Math.min(per, left, 40), w = k * 0.5;
              add('chairs', b === 0 ? W / 2 - aisle / 2 - w / 2 : W / 2 + aisle / 2 + w / 2, y, { name: 'Row ' + row + (b ? 'B' : 'A'), seats: k, w: w, h: 0.5 });
              left -= k;
            }
          }
        } else if (kind === 'classroom') {
          var cols = Math.max(1, Math.min(3, Math.floor((blockW + 0.2) / 2.0)));
          for (var cy = top; left > 0 && cy <= L - 1.2 && items.length < 190; cy += 1.6) {
            for (var sd = 0; sd < 2 && left > 0; sd++) {
              for (var c = 0; c < cols && left > 0; c++) {
                var s3 = Math.min(3, left), off = aisle / 2 + 0.9 + c * 2.0;
                add('classroom', sd === 0 ? W / 2 - off : W / 2 + off, cy, { name: 'Table ' + (row++), seats: s3 });
                left -= s3;
              }
            }
          }
        } else if (kind === 'boardroom') {
          var m = Math.min(n, 40), len = Math.max(2.4, Math.ceil(m / 2) * 0.75), across = len <= W - 2;
          if (!across && len > L - 2) { len = Math.max(W, L) - 2; across = W >= L; }
          add('board', W / 2, Math.max(L / 2, 2.5), { name: 'Boardroom table', seats: m, w: len, h: 1.5, rot: across ? 0 : 90 });
        } else if (kind === 'ushape') {
          var base = Math.max(2, Math.round(n * 0.3)), legs = Math.ceil((n - base) / 2);
          var bl = Math.max(1.8, Math.min(W - 3, base * 0.7)), ll = Math.max(1.8, Math.min(L - top - 2, legs * 0.7));
          add('classroom', W / 2 - bl / 2 - 0.3, top + ll / 2, { name: 'U: left', seats: legs, w: ll, h: 0.6, rot: 90 });
          add('classroom', W / 2 + bl / 2 + 0.3, top + ll / 2, { name: 'U: right', seats: n - base - legs, w: ll, h: 0.6, rot: 270 });
          add('classroom', W / 2, top + ll + 0.3, { name: 'U: base', seats: base, w: bl + 1.2, h: 0.6 });
        } else { // cabaret (rounds open to the front) or banquet (full rounds)
          var per2 = kind === 'cabaret' ? 7 : 10, gc = Math.max(1, Math.floor((W - 0.6) / 3.0)), gx = (W - (gc - 1) * 3.0) / 2;
          for (var t = 0; left > 0 && items.length < 190; t++) {
            var ry = top + 1.0 + Math.floor(t / gc) * 3.0; if (ry > L - 1) break;
            var s = Math.min(per2, left);
            add('round', gx + (t % gc) * 3.0, ry, { name: 'Table ' + (t + 1), seats: s });
            left -= s;
          }
        }
        // Keep what isn't furniture for sitting at (bar, doors, stands…) when the guest count and room allow.
        var keep = floor.items.filter(function (t) { return ['door', 'bar', 'reg', 'coffee', 'standx', 'flip'].indexOf(t.type) >= 0; });
        floor.items = keep.concat(items); sel = null; changed();
        if (status) status.textContent = seats < n ? 'Only ' + seats + ' of ' + n + ' seats fit this room: make it bigger, or try another layout.' : seats + ' seats set out. Not saved yet';
      }
      box.querySelectorAll('[data-fp-layout]').forEach(function (b) {
        b.addEventListener('click', function () {
          if (floor.items.some(function (t) { return seated(t); }) && !confirm('Set out the room as ' + b.textContent.trim() + '? This replaces the tables and chairs on the plan.')) return;
          layout(b.dataset.fpLayout);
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
