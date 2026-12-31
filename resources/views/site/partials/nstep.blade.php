{{-- Looks and script shared by the next-step pages (a table's details, the order checkout). --}}
@once
<style>
.nstep { max-width: 1060px; }
.nstep-sum { display: flex; align-items: center; justify-content: space-between; gap: 18px; flex-wrap: wrap; padding: 20px 22px; border: 1px solid var(--line); border-radius: min(var(--r), 14px); background: var(--surface); margin-bottom: 26px; }
.nstep-sum b { font-size: 18px; font-weight: 500; }
.nstep-small { font-size: 13.5px; color: var(--muted); margin: 0; line-height: 1.55; }
.nstep-done { padding: 30px; border: 1px solid var(--line); border-radius: min(var(--r), 14px); background: var(--surface); max-width: 640px; }
.nstep-done h3 { font-size: 26px; margin: 0 0 8px; font-weight: 500; }
.mform-check { display: flex !important; gap: 10px; align-items: flex-start; font-size: 14.5px !important; color: var(--ink) !important; }
.mform-check input { width: auto !important; margin-top: 3px; }
.co-grid { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(260px, 1fr); gap: 44px; align-items: start; }
.co-basket { position: sticky; top: 90px; border: 1px solid var(--line); border-radius: min(var(--r), 14px); padding: 22px; background: var(--surface); display: grid; gap: 12px; }
.co-line { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 6px 12px; padding-bottom: 12px; border-bottom: 1px solid var(--line); }
.co-line small { grid-column: 1 / -1; color: var(--muted); font-size: 13px; }
.co-qty { display: inline-flex; align-items: center; gap: 8px; }
.co-qty button { width: 28px; height: 28px; border-radius: 50%; border: 1px solid var(--line); background: var(--bg); color: var(--ink); cursor: pointer; font-size: 16px; line-height: 1; }
.co-total { display: flex; justify-content: space-between; font-size: 18px; }
.co-seg { display: inline-flex; border: 1px solid var(--line); border-radius: 999px; padding: 4px; gap: 4px; }
.mform .co-seg { justify-self: start; }
.nstep-sum .nb-lbl { margin-bottom: 4px; }
.co-seg label { display: block !important; cursor: pointer; }
.co-seg input { position: absolute; opacity: 0; width: 1px !important; }
.co-seg span { display: block; padding: 9px 18px; border-radius: 999px; font-size: 14.5px; color: var(--ink); }
.co-seg input:checked + span { background: var(--accent); color: var(--on-accent); }
.nstep .nb-lbl { display: block; font-size: 12.5px; text-transform: uppercase; letter-spacing: .1em; color: var(--muted); margin-bottom: 10px; }
.co-times { display: grid; grid-template-columns: repeat(auto-fill, minmax(92px, 1fr)); gap: 10px; }
.co-times button { display: block; width: 100%; text-align: center; padding: 11px 6px; border: 1px solid var(--line); border-radius: min(var(--r), 8px); font: inherit; font-weight: 600; font-size: 14.5px; color: var(--ink); background: var(--bg); cursor: pointer; }
.co-times button.on, .co-times button:hover { border-color: var(--accent); background: var(--accent); color: var(--on-accent); }
.co-empty { padding: 30px 0; }
@media (max-width: 860px) { .co-grid { grid-template-columns: 1fr; } .co-basket { position: static; order: -1; } }
</style>
<script>
(function () {
  var LANG = document.documentElement.lang || 'en-GB';
  function token() { var m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; }
  function nice(hm) { var h = +hm.slice(0, 2), m = hm.slice(3, 5); if (LANG.slice(0, 2) !== 'en') { return hm.slice(0, 5); } return ((h % 12) || 12) + (m === '00' ? '' : ':' + m) + (h < 12 ? 'am' : 'pm'); }
  function send(url, data, back) {
    var h = { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token(), 'X-Requested-With': 'XMLHttpRequest' };
    if (back) { h['X-BS-Back'] = back; }
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: h, body: JSON.stringify(data) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j }; }); });
  }
  function errText(j) { return j.error || (j.errors ? Object.values(j.errors)[0][0] : '') || j.message || 'Something went wrong. Please try again.'; }
  function formData(f) { var d = {}; new FormData(f).forEach(function (v, k) { d[k] = v; }); return d; }

  document.addEventListener('DOMContentLoaded', function () {
    // A table: the guest's details, then BookSuite makes the booking (or opens the deposit payment).
    document.querySelectorAll('[data-nbookdetails]').forEach(function (box) {
      var f = box.querySelector('[data-bdform]'), err = box.querySelector('[data-err]'), btn = box.querySelector('[data-go]');
      f.addEventListener('submit', function (e) {
        e.preventDefault(); err.hidden = true;
        if (box.dataset.fake === '1') { box.querySelector('[data-demo]').hidden = false; return; }
        var d = formData(f); d.src = 'online'; d.marketing = !!d.marketing; d.agree = !!d.agree; btn.disabled = true;
        send(box.dataset.post, d).then(function (res) {
          if (res.j.redirect) { (window.__bsTop || window).location.href = res.j.redirect; return; }
          if (res.ok && res.j.ok) {
            f.hidden = true; box.querySelector('.nstep-sum').hidden = true;
            var dn = box.querySelector('[data-done]'); dn.hidden = false;
            dn.querySelector('[data-dtitle]').textContent = res.j.title || ''; dn.querySelector('[data-dmsg]').textContent = res.j.message || '';
            var mg = dn.querySelector('[data-dmanage]'); if (res.j.manage) { mg.href = res.j.manage; } else { mg.hidden = true; }
            dn.scrollIntoView({ block: 'center' }); return;
          }
          err.textContent = errText(res.j); err.hidden = false; btn.disabled = false;
        }).catch(function () { err.textContent = 'No connection. Please try again.'; err.hidden = false; btn.disabled = false; });
      });
    });

    // The order checkout: the basket kept by the order section, how and when, details, then BookSuite takes the order.
    document.querySelectorAll('[data-ncheckout]').forEach(function (box) {
      var key = box.dataset.key, sym = box.dataset.sym || '£', days = JSON.parse(box.dataset.days || '{}'), lines = [];
      try { lines = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) { lines = []; }
      if (!Array.isArray(lines)) { lines = []; }
      var f = box.querySelector('[data-coform]'), err = box.querySelector('[data-err]'), btn = box.querySelector('[data-go]');
      var daySel = box.querySelector('[data-day]'), times = box.querySelector('[data-times]'), timeIn = f.querySelector('input[name=time]');
      function money(p) { return sym + (p % 100 ? (p / 100).toFixed(2) : String(p / 100)); }
      function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
      function save() { try { localStorage.setItem(key, JSON.stringify(lines)); } catch (e) {} try { window.dispatchEvent(new Event('bs-cart')); } catch (e) {} }
      function mode() { var r = f.querySelector('input[name=type]:checked') || f.querySelector('input[name=type]'); return r ? r.value : 'collection'; }
      function drawLines() {
        box.querySelector('[data-empty]').hidden = lines.length > 0; box.querySelector('[data-full]').hidden = lines.length === 0;
        var total = 0;
        box.querySelector('[data-lines]').innerHTML = lines.map(function (l, i) {
          total += l.unit * l.qty;
          return '<div class="co-line"><b>' + esc(l.name) + '</b><span>' + money(l.unit * l.qty) + '</span>' + (l.labels && l.labels.length ? '<small>' + esc(l.labels.join(', ')) + '</small>' : '') + '<span class="co-qty"><button type="button" data-q="' + i + ':-1" aria-label="One fewer">−</button>' + l.qty + '<button type="button" data-q="' + i + ':1" aria-label="One more">+</button></span></div>';
        }).join('');
        box.querySelector('[data-total]').textContent = money(total);
      }
      function drawDays() {
        var d = days[mode()] || {}, keys = Object.keys(d), today = new Date(), tm = new Date(Date.now() + 864e5);
        var ymd = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
        daySel.innerHTML = keys.map(function (k) { var label = k === ymd(today) ? 'Today' : (k === ymd(tm) ? 'Tomorrow' : new Date(k + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'long', day: 'numeric', month: 'long' })); return '<option value="' + k + '">' + label + '</option>'; }).join('');
        addrUI();
        box.querySelector('[data-daylbl]').textContent = mode() === 'delivery' ? 'Delivery day' : 'Collection day';
        box.querySelector('[data-timelbl]').textContent = mode() === 'delivery' ? 'Deliver at' : 'Collect at';
        drawTimes();
      }
      // The address shows (and must be filled in) for delivery, and whenever paying now.
      function addrUI() {
        var p = (f.querySelector('input[name=pay]:checked') || f.querySelector('input[name=pay]') || {}).value || 'later';
        var need = mode() === 'delivery' || p !== 'later', a = box.querySelector('[data-addr]');
        a.hidden = !need; a.querySelectorAll('input').forEach(function (i) { i.required = need; });
      }
      function drawTimes() {
        var list = (days[mode()] || {})[daySel.value] || []; timeIn.value = '';
        times.innerHTML = list.map(function (t) { return '<button type="button" data-t="' + t + '">' + nice(t) + '</button>'; }).join('') || '<p class="nstep-small">No times left that day.</p>';
      }
      box.addEventListener('click', function (e) {
        var q = e.target.closest('[data-q]');
        if (q) { var p = q.dataset.q.split(':'), l = lines[+p[0]]; if (l) { l.qty += +p[1]; if (l.qty <= 0) { lines.splice(+p[0], 1); } save(); drawLines(); } return; }
        var t = e.target.closest('[data-t]');
        if (t) { timeIn.value = t.dataset.t; times.querySelectorAll('button').forEach(function (b) { b.classList.toggle('on', b === t); }); }
      });
      f.addEventListener('change', function (e) { if (e.target.name === 'type') { drawDays(); } if (e.target === daySel) { drawTimes(); } });
      f.addEventListener('submit', function (e) {
        e.preventDefault(); err.hidden = true;
        if (!timeIn.value) { err.textContent = 'Please choose a time.'; err.hidden = false; return; }
        if (box.dataset.fake === '1') { box.querySelector('[data-demo]').hidden = false; return; }
        var d = formData(f);
        d.cart = lines.map(function (l) { return { id: l.id, qty: l.qty, opts: l.opts || [], notes: '' }; });
        btn.disabled = true;
        send(box.dataset.post, d, location.origin + location.pathname + '?checkout=1').then(function (res) {
          if (res.ok && res.j.redirect) {
            if (d.pay !== 'later') { (window.__bsTop || window).location.href = res.j.redirect; return; }
            lines = []; save();
            box.querySelector('[data-full]').hidden = true;
            var dn = box.querySelector('[data-done]'); dn.hidden = false; dn.querySelector('[data-dmanage]').href = res.j.redirect; dn.scrollIntoView({ block: 'center' }); return;
          }
          err.textContent = errText(res.j); err.hidden = false; btn.disabled = false;
        }).catch(function () { err.textContent = 'No connection. Please try again.'; err.hidden = false; btn.disabled = false; });
      });
      // Back from paying: the order is in, so the basket starts again.
      if (box.querySelector('[data-done]').dataset.paid === '1') { lines = []; save(); box.querySelector('[data-empty]').hidden = true; box.querySelector('[data-full]').hidden = true; box.querySelector('[data-dmanage]').hidden = true; return; }
      // The button says what happens next: send, pay by card, or go to PayPal.
      function label() { var p = (f.querySelector('input[name=pay]:checked') || f.querySelector('input[name=pay]') || {}).value || 'later'; btn.textContent = btn.getAttribute('data-l-' + p) || btn.textContent; }
      f.addEventListener('change', function (e) { if (e.target.name === 'pay') { label(); addrUI(); } });
      label();
      drawLines(); drawDays();
    });
  });
})();
</script>
@endonce
