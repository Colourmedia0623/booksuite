/* BookSuite: the room search bar. A two-month date picker with each night's lowest price, guests and rate code pop-ups, and quick views. */
(function () {
  var form = document.getElementById('sbar');
  document.addEventListener('click', function (e) {
    var q = e.target.closest('[data-quick]');
    if (q) { e.preventDefault(); var d = document.getElementById(q.getAttribute('data-quick')); if (d && d.showModal) { d.showModal(); } }
  });
  document.querySelectorAll('dialog.shq, dialog.rp-modal').forEach(function (d) {
    d.addEventListener('click', function (e) { if (e.target === d) { d.close(); } });
  });
  if (!form) { return; }
  // The full-page "When are you visiting?" step: the calendar sits on the page, not in a pop-up.
  var page = form.dataset.page === '1';

  var $ = function (n) { return form.querySelector('[name="' + n + '"]'); };
  var today = form.dataset.today, last = form.dataset.last, weekStart = +form.dataset.weekstart || 0;
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  var DAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var iso = function (d) { return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate()); };
  var parse = function (s) { var p = s.split('-'); return new Date(Date.UTC(+p[0], +p[1] - 1, +p[2])); };
  var addDays = function (s, n) { var d = parse(s); d.setUTCDate(d.getUTCDate() + n); return iso(d); };

  var arr = $('arrival').value || null;
  var dep = arr ? addDays(arr, +$('nights').value || 1) : null;
  var picking = false, hover = null;
  var first = parse((arr || today).slice(0, 7) + '-01');
  var data = {}, loaded = {}, arrive = {};
  // Cottages: after choosing the arrival, the stays that can start then (each departure with its nights and price).
  var opts = null, optNote = '';
  var pops = { cal: document.getElementById('pop-cal'), guests: document.getElementById('pop-guests'), code: document.getElementById('pop-code') };
  var months = pops.cal.querySelector('.scal-months'), hint = pops.cal.querySelector('.scal-hint');

  function shown() { return page ? 3 : (window.matchMedia('(max-width: 760px)').matches ? 1 : 2); }
  function monthKey(d) { return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1); }
  function addMonths(d, n) { return new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + n, 1)); }

  function load(d) {
    var key = monthKey(d);
    if (loaded[key]) { return loaded[key]; }
    var u = new URL(form.dataset.cal, location.href);
    u.searchParams.set('month', key); u.searchParams.set('months', 1);
    u.searchParams.set('adults', $('adults').value); u.searchParams.set('children', $('children').value);
    var t = $('type'); if (t && t.value) { u.searchParams.set('type', t.value); }
    var k = $('kind'); if (k && k.value) { u.searchParams.set('kind', k.value); }
    loaded[key] = fetch(u, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); })
      .then(function (j) { Object.assign(data, j.days || {}); Object.assign(arrive, j.arrive || {}); }).catch(function () { delete loaded[key]; });
    return loaded[key];
  }

  /** Can a stay run from arr to d? Every night in between must be free. */
  function reachable(d) {
    if (!arr || d <= arr) { return false; }
    if (opts) { return opts !== 'loading' && !!opts[d]; }
    for (var x = arr; x < d; x = addDays(x, 1)) { if (!data[x]) { return false; } }
    return true;
  }

  function render() {
    var n = shown(), html = '';
    for (var i = 0; i < n; i++) {
      var m = addMonths(first, i), y = m.getUTCFullYear(), mo = m.getUTCMonth();
      html += '<div class="scal-m"><p class="scal-title">' + MONTHS[mo] + ' ' + y + '</p><div class="scal-grid">';
      for (var w = 0; w < 7; w++) { html += '<span class="scal-wd">' + DAYS[(weekStart + w) % 7] + '</span>'; }
      var lead = (m.getUTCDay() - weekStart + 7) % 7;
      for (var b = 0; b < lead; b++) { html += '<span></span>'; }
      var dim = new Date(Date.UTC(y, mo + 1, 0)).getUTCDate();
      for (var day = 1; day <= dim; day++) {
        var d = y + '-' + pad(mo + 1) + '-' + pad(day), p = data[d], known = d in data;
        var past = d < today || d > last;
        var cls = ['scal-d'], can;
        if (picking && arr) {
          can = reachable(d);
          if (d === arr) { cls.push('start'); }
          var end = hover && reachable(hover) ? hover : null;
          if (end && d > arr && d < end) { cls.push('mid'); }
          if (end && d === end) { cls.push('end'); }
        } else {
          can = !past && !!p && arrive[d] !== false;
          if (p && !past && arrive[d] === false) { cls.push('noarr'); }
          if (arr && dep) { if (d === arr) { cls.push('start'); } else if (d === dep) { cls.push('end'); } else if (d > arr && d < dep) { cls.push('mid'); } }
        }
        if (past) { cls.push('past'); } else if (known && !p && !(picking && can)) { cls.push('na'); }
        var o = picking && opts && opts !== 'loading' ? opts[d] : null;
        if (o) { cls.push('opt'); }
        html += '<button type="button" class="' + cls.join(' ') + '" data-d="' + d + '"' + (can ? '' : ' disabled') + (o && o.break ? ' title="' + o.break + '"' : '') + '><b>' + day + '</b><small>' + (o ? o.nights + 'n · ' + o.total : (p && !past ? p : (known || past ? '' : '…'))) + '</small></button>';
      }
      html += '</div></div>';
    }
    months.innerHTML = html;
    hint.textContent = picking && arr ? (opts === 'loading' ? 'Finding the stays that start then…' : (opts && !Object.keys(opts).length ? optNote : 'Now choose your departure date')) : 'Choose your arrival date';
    pops.cal.querySelector('[data-step="-1"]').disabled = monthKey(first) <= today.slice(0, 7);
    // On the page: three months at a time, with buttons for the earlier and the next three.
    var pg = pops.cal.querySelector('.scal-paging');
    if (pg) {
      pg.querySelector('[data-page-step="-1"]').disabled = monthKey(first) <= today.slice(0, 7);
      pg.querySelector('[data-page-step="1"]').disabled = !!last && monthKey(addMonths(first, shown())) > last.slice(0, 7);
      var lab = pg.querySelector('[data-page-step="1"]');
      var nf = addMonths(first, shown()), nl = addMonths(first, shown() * 2 - 1);
      lab.textContent = 'Next: ' + MONTHS[nf.getUTCMonth()] + (nf.getUTCMonth() !== nl.getUTCMonth() ? ' – ' + MONTHS[nl.getUTCMonth()] : '') + ' ›';
    }
  }

  function refresh() {
    var n = shown(), jobs = [];
    for (var i = 0; i < n; i++) { jobs.push(load(addMonths(first, i))); }
    render();
    Promise.all(jobs).then(render);
  }

  months.addEventListener('click', function (e) {
    var b = e.target.closest('.scal-d'); if (!b || b.disabled) { return; }
    var d = b.dataset.d;
    if (picking && arr && reachable(d)) {
      dep = d; picking = false;
      $('arrival').value = arr; $('nights').value = Math.round((parse(dep) - parse(arr)) / 864e5);
      render();
      if (page) { var nx = document.querySelector('[data-next]'); if (nx) { nx.disabled = false; } var cb = form.querySelector('[data-open="cal"]'); if (cb) { cb.textContent = fmt(arr) + ' – ' + fmt(dep); } return; }
      form.submit(); return;
    }
    arr = d; dep = null; picking = true; hover = null;
    var ty = $('type');
    if (form.dataset.options && ty && ty.value) {
      opts = 'loading'; optNote = '';
      var u = new URL(form.dataset.options, location.href), want = d;
      u.searchParams.set('type', ty.value); u.searchParams.set('arrival', d);
      u.searchParams.set('adults', $('adults').value); u.searchParams.set('children', $('children').value);
      var c = $('code'); if (c && c.value) { u.searchParams.set('code', c.value); }
      fetch(u, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) {
        if (arr !== want) { return; }
        opts = j.options || {}; optNote = j.note || ''; render();
      }).catch(function () { opts = null; render(); });
    } else { opts = null; }
    render();
  });
  months.addEventListener('mouseover', function (e) {
    var b = e.target.closest('.scal-d'); if (!picking || !b) { return; }
    if (hover !== b.dataset.d) { hover = b.dataset.d; render(); }
  });
  pops.cal.querySelectorAll('.scal-nav').forEach(function (b) {
    b.addEventListener('click', function () { first = addMonths(first, +b.dataset.step); refresh(); });
  });

  function fmt(s) { var d = parse(s); return d.getUTCDate() + ' ' + MONTHS[d.getUTCMonth()].slice(0, 3); }
  function close() { Object.keys(pops).forEach(function (k) { if (!(page && k === 'cal')) { pops[k].hidden = true; } }); }
  function open(which) {
    close(); pops[which].hidden = false;
    if (which === 'cal') { picking = false; refresh(); }
    if (page) { return; }
    var r = form.getBoundingClientRect(); if (r.top < 0 || r.top > innerHeight * 0.4) { form.scrollIntoView({ block: 'start', behavior: 'smooth' }); }
  }
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open]');
    if (o) {
      e.preventDefault();
      if (o.dataset.type && $('type')) { $('type').value = o.dataset.type; data = {}; loaded = {}; }
      open(o.dataset.open); return;
    }
    // The click's path, not e.target: redrawing the calendar detaches the day that was clicked.
    var inside = e.composedPath().some(function (n) { return n.classList && (n.classList.contains('spop') || n.classList.contains('sbar-btn')); });
    if (!inside) { close(); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });

  pops.guests.addEventListener('click', function (e) {
    var b = e.target.closest('[data-g]');
    if (b) {
      var k = b.dataset.g, inp = $(k), v = Math.max(+(b.dataset.min || 0), Math.min(k === 'adults' ? 12 : 8, +inp.value + +b.dataset.d));
      inp.value = v; pops.guests.querySelector('[data-gv="' + k + '"]').textContent = v; return;
    }
    if (e.target.closest('[data-apply]')) { data = {}; loaded = {}; if ($('arrival').value) { form.submit(); } else { open('cal'); } }
  });
  pops.code.addEventListener('click', function (e) {
    if (e.target.closest('[data-apply]')) { $('code').value = pops.code.querySelector('[data-code]').value.trim().toUpperCase(); if ($('arrival').value) { form.submit(); } else { open('cal'); } }
  });

  if (page) {
    // Move the calendar onto the page, open, and send the search with Next.
    var spot = document.querySelector('[data-pagecal]');
    if (spot) { spot.appendChild(pops.cal); }
    pops.cal.classList.add('scal-page');
    var pg = document.createElement('div');
    pg.className = 'scal-paging';
    pg.innerHTML = '<button type="button" class="scal-pgbtn" data-page-step="-1">‹ Earlier months</button><button type="button" class="scal-pgbtn" data-page-step="1">Next 3 months ›</button>';
    pops.cal.appendChild(pg);
    pg.addEventListener('click', function (e) {
      var b = e.target.closest('[data-page-step]'); if (!b || b.disabled) { return; }
      first = addMonths(first, +b.dataset.pageStep * shown()); refresh();
      var top = pops.cal.getBoundingClientRect().top + window.scrollY - 90;
      if (top < window.scrollY) { window.scrollTo({ top: top, behavior: 'smooth' }); }
    });
    var nx = document.querySelector('[data-next]');
    if (nx) { nx.addEventListener('click', function () { if ($('arrival').value) { form.submit(); } }); }
    open('cal');
  }
  window.bsCal = { reload: function () { data = {}; loaded = {}; arrive = {}; opts = null; picking = false; if (!pops.cal.hidden) { refresh(); } } };
  window.addEventListener('resize', function () { if (!pops.cal.hidden) { render(); } });
})();
