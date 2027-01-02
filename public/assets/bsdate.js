/* BookSuite staff pages: every date box opens the same two-month calendar as the guest booking pages.
   The real <input type="date"> stays in the form (so forms, scripts and onchange keep working); a button shows the date. */
(function () {
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  var DAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
  var ws = +(document.documentElement.dataset.weekstart || 1);
  var mdy = document.documentElement.dataset.dates === 'mdy';
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var today = (function () { var d = new Date(); return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); })();
  var pop = null, cur = null, first = null;

  function nice(v) {
    if (!v) { return 'Choose a date'; }
    var d = new Date(v + 'T12:00:00');
    return d.toLocaleDateString(mdy ? 'en-US' : 'en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
  }
  function monthOf(v) { return v.slice(0, 7); }
  function addMonth(m, n) { var y = +m.slice(0, 4), mo = +m.slice(5, 7) - 1 + n; var d = new Date(Date.UTC(y, mo, 1)); return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1); }

  function build() {
    pop = document.createElement('div');
    pop.className = 'spop scal bsdate-pop'; pop.hidden = true; pop.setAttribute('role', 'dialog'); pop.setAttribute('aria-label', 'Choose a date');
    pop.innerHTML = '<div class="scal-head"><button type="button" class="scal-nav" data-step="-1" aria-label="Earlier months">‹</button><p class="scal-hint"></p><button type="button" class="scal-nav" data-step="1" aria-label="Later months">›</button></div><div class="scal-months"></div><p class="bsdate-foot"><button type="button" data-today>Today</button><button type="button" data-clear>Clear</button></p>';
    document.body.appendChild(pop);
    pop.addEventListener('click', function (e) {
      var s = e.target.closest('[data-step]');
      if (s) { first = addMonth(first, +s.dataset.step); draw(); return; }
      if (e.target.closest('[data-today]')) { set(today); return; }
      if (e.target.closest('[data-clear]')) { if (!cur.input.required) { set(''); } return; }
      var b = e.target.closest('.scal-d');
      if (b && !b.disabled) { set(b.dataset.d); }
    });
  }
  function set(v) {
    var i = cur.input;
    i.value = v; cur.btn.textContent = nice(v); close();
    i.dispatchEvent(new Event('input', { bubbles: true }));
    i.dispatchEvent(new Event('change', { bubbles: true }));
  }
  function draw() {
    var two = window.innerWidth > 720, html = '', i = cur.input, min = i.min || '', max = i.max || '';
    for (var k = 0; k < (two ? 2 : 1); k++) {
      var m = addMonth(first, k), y = +m.slice(0, 4), mo = +m.slice(5, 7) - 1, start = new Date(Date.UTC(y, mo, 1));
      html += '<div class="scal-m"><p class="scal-title">' + MONTHS[mo] + ' ' + y + '</p><div class="scal-grid">';
      for (var w = 0; w < 7; w++) { html += '<span class="scal-wd">' + DAYS[(ws + w) % 7] + '</span>'; }
      for (var b = 0; b < (start.getUTCDay() - ws + 7) % 7; b++) { html += '<span></span>'; }
      var dim = new Date(Date.UTC(y, mo + 1, 0)).getUTCDate();
      for (var d = 1; d <= dim; d++) {
        var s = m + '-' + pad(d), taken = (',' + (i.dataset.taken || '') + ',').indexOf(',' + s + ',') !== -1, off = (min && s < min) || (max && s > max) || taken;
        html += '<button type="button" class="scal-d' + (off ? ' past' : '') + (taken ? ' taken' : '') + (s === i.value ? ' start' : '') + (s === today ? ' today' : '') + '" data-d="' + s + '"' + (off ? ' disabled' : '') + '><b>' + d + '</b></button>';
      }
      html += '</div></div>';
    }
    pop.querySelector('.scal-months').innerHTML = html;
    pop.querySelector('.scal-months').style.gridTemplateColumns = two ? '1fr 1fr' : '1fr';
    pop.querySelector('.scal-hint').textContent = i.getAttribute('aria-label') || (i.labels && i.labels[0] ? i.labels[0].innerText.split('\n')[0] : '');
    pop.querySelector('[data-clear]').hidden = i.required;
  }
  function open(x) {
    if (!pop) { build(); }
    cur = x; first = monthOf(x.input.value || (x.input.min && x.input.min > today ? x.input.min : today));
    pop.hidden = false; draw();
    if (window.innerWidth <= 760) { pop.style.left = ''; pop.style.top = ''; return; }
    var r = x.btn.getBoundingClientRect(), wdt = Math.min(pop.offsetWidth || 700, window.innerWidth - 16);
    var left = Math.max(8, Math.min(window.scrollX + r.left, window.scrollX + window.innerWidth - wdt - 8));
    pop.style.left = left + 'px'; pop.style.top = (window.scrollY + r.bottom + 8) + 'px';
  }
  function close() { if (pop) { pop.hidden = true; } }
  document.addEventListener('click', function (e) {
    if (!pop || pop.hidden) { return; }
    var inside = e.composedPath().some(function (n) { return n === pop || (n.classList && n.classList.contains('bsdate-btn')); });
    if (!inside) { close(); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });

  function upgrade(i) {
    if (i.dataset.bsdate || i.dataset.native !== undefined || i.closest('[data-native-dates]')) { return; }
    i.dataset.bsdate = '1';
    var btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'bsdate-btn' + (i.className ? ' ' + i.className : ''); btn.textContent = nice(i.value);
    if (i.style.maxWidth) { btn.style.maxWidth = i.style.maxWidth; }
    if (i.disabled) { btn.disabled = true; }
    i.classList.add('bsdate-input'); i.tabIndex = -1;
    i.insertAdjacentElement('afterend', btn);
    var x = { input: i, btn: btn };
    btn.addEventListener('click', function () { open(x); });
    // Something else changed the value (a script, a reset): keep the button in step.
    i.addEventListener('change', function () { btn.textContent = nice(i.value); });
    if (i.form) { i.form.addEventListener('reset', function () { setTimeout(function () { btn.textContent = nice(i.value); }, 0); }); }
  }
  function scan(root) { (root || document).querySelectorAll('input[type="date"]').forEach(upgrade); }
  scan();
  // Date boxes added later (pop-ups, rows added by scripts).
  if (window.MutationObserver) {
    new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) { if (n.matches && n.matches('input[type="date"]')) { upgrade(n); } else { scan(n); } } }); }); })
      .observe(document.body, { childList: true, subtree: true });
  }
})();
