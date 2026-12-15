/* Seating planner: drag guests onto tables (or tap a guest, then a table). Saves the whole plan in one go.
   <div data-seating data-save="url"> with [data-seat-zone="tableKey" data-cap="10"] and chips [data-guest="id"]. */
(function () {
  document.querySelectorAll('[data-seating]').forEach(function (box) {
    var picked = null, dirty = false, status = box.querySelector('[data-seat-status]'), locked = box.hasAttribute('data-locked');
    function zones() { return box.querySelectorAll('[data-seat-zone]'); }
    function count() {
      zones().forEach(function (z) {
        var n = z.querySelectorAll('[data-guest]').length, cap = +z.dataset.cap || 0, c = z.querySelector('[data-seat-n]');
        if (c) c.textContent = cap ? n + ' / ' + cap : n;
        z.classList.toggle('full', cap > 0 && n >= cap);
        z.classList.toggle('over', cap > 0 && n > cap);
      });
      var u = box.querySelector('[data-seat-zone=""] [data-seat-n]');
      if (u) u.textContent = box.querySelectorAll('[data-seat-zone=""] [data-guest]').length;
    }
    function moveTo(chip, zone) {
      var cap = +zone.dataset.cap || 0, list = zone.querySelector('[data-seat-list]');
      if (cap && zone.querySelectorAll('[data-guest]').length >= cap && chip.closest('[data-seat-zone]') !== zone) { zone.classList.add('shake'); setTimeout(function () { zone.classList.remove('shake'); }, 400); return; }
      list.appendChild(chip); dirty = true; if (status) status.textContent = 'Not saved yet'; count();
    }
    if (!locked) {
      box.addEventListener('dragstart', function (e) { var c = e.target.closest('[data-guest]'); if (c) { picked = c; e.dataTransfer.setData('text/plain', c.dataset.guest); e.dataTransfer.effectAllowed = 'move'; } });
      zones().forEach(function (z) {
        z.addEventListener('dragover', function (e) { e.preventDefault(); z.classList.add('hover'); });
        z.addEventListener('dragleave', function () { z.classList.remove('hover'); });
        z.addEventListener('drop', function (e) { e.preventDefault(); z.classList.remove('hover'); if (picked) moveTo(picked, z); picked = null; });
        z.addEventListener('click', function (e) {
          var c = e.target.closest('[data-guest]');
          if (c) { box.querySelectorAll('.picked').forEach(function (x) { x.classList.remove('picked'); }); if (picked === c) { picked = null; return; } picked = c; c.classList.add('picked'); e.stopPropagation(); return; }
          if (picked) { picked.classList.remove('picked'); moveTo(picked, z); picked = null; }
        });
      });
      var filter = box.querySelector('[data-seat-filter]');
      if (filter) filter.addEventListener('input', function () { var q = filter.value.toLowerCase(); box.querySelectorAll('[data-seat-zone=""] [data-guest]').forEach(function (c) { c.hidden = q && c.textContent.toLowerCase().indexOf(q) < 0; }); });
      var save = box.querySelector('[data-seat-save]');
      save.addEventListener('click', function () {
        var seats = {};
        zones().forEach(function (z) { z.querySelectorAll('[data-guest]').forEach(function (c) { seats[c.dataset.guest] = z.dataset.seatZone; }); });
        var fd = new FormData(); fd.append('do', 'seat'); fd.append('seats', JSON.stringify(seats));
        fd.append('_token', (document.querySelector('meta[name=csrf-token]') || {}).content || (box.querySelector('[name=_token]') || {}).value || '');
        save.disabled = true; if (status) status.textContent = 'Saving…';
        fetch(box.dataset.save, { method: 'POST', body: fd, headers: { Accept: 'application/json' }, credentials: 'same-origin' })
          .then(function (r) { return r.json().then(function (j) { return [r.ok, j]; }); })
          .then(function (x) { save.disabled = false; if (x[0]) { dirty = false; if (status) status.textContent = 'Saved'; } else if (status) status.textContent = x[1].message || 'Couldn’t save'; })
          .catch(function () { save.disabled = false; if (status) status.textContent = 'Couldn’t save. Check your connection.'; });
      });
      window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    }
    count();
  });
})();
