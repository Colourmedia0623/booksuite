{{--
  The basket for ordering on the website: the floating "View order" bar, the pop-up for a dish's choices and the
  script. Any element with data-oadd adds to it (the order list, dish cards on other pages); the first [data-norder]
  element on the page says where the basket is kept and where checkout is.
--}}
@once
<div class="no-bar" data-obar hidden><a class="btn" data-ogo href="#"><span data-ocount></span> · {{ __('View order') }} · <span data-osum></span></a></div>
<dialog class="no-dlg" data-odlg><form method="dialog" data-oform><h3 data-otitle></h3><div data-ogroups></div><p class="mform-err" data-oerr hidden></p><div class="no-dlg-btns"><button type="button" class="btn line" data-ocancel>{{ __('Cancel') }}</button><button type="submit" class="btn" data-ook>{{ __('Add to order') }}</button></div></form></dialog>
<style>
/* The Add buttons line up along each row: the dish's words take the space, the button sits at the bottom. */
.no-item { align-items: stretch; }
.no-item > div:first-child { display: flex; flex-direction: column; }
.no-item > img, .no-item > :not(:first-child) { align-self: start; }
.no-add { display: flex; align-items: center; gap: 10px; margin-top: auto; padding-top: 12px; }
.no-add .btn { padding: 8px 18px; font-size: 14px; cursor: pointer; }
.no-q { font-size: 13.5px; color: var(--muted); }
.no-bar { position: fixed; left: 0; right: 0; bottom: 14px; z-index: 60; display: flex; justify-content: center; padding: 0 12px; pointer-events: none; }
.no-bar[hidden] { display: none; }
.no-bar .btn { pointer-events: auto; width: min(700px, 100%); padding: 17px 22px; font-size: 17px; box-shadow: 0 10px 30px rgba(0, 0, 0, .22); }
.no-dlg { border: 0; border-radius: min(var(--r), 16px); padding: 0; width: min(520px, calc(100% - 24px)); background: var(--bg); color: var(--ink); }
.no-dlg::backdrop { background: rgba(0, 0, 0, .45); }
.no-dlg form { padding: 26px; display: grid; gap: 16px; max-height: 85vh; overflow: auto; }
.no-dlg h3 { margin: 0; font-size: 22px; font-weight: 500; }
.no-dlg fieldset { border: 0; padding: 0; margin: 0; display: grid; gap: 8px; }
.no-dlg legend { font-weight: 600; margin-bottom: 6px; }
.no-dlg legend small { font-weight: 400; color: var(--muted); }
.no-dlg label { display: flex; gap: 10px; align-items: center; padding: 10px 12px; border: 1px solid var(--line); border-radius: min(var(--r), 10px); cursor: pointer; }
.no-dlg label small { margin-left: auto; color: var(--muted); }
.no-dlg-btns { display: flex; gap: 10px; justify-content: flex-end; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var box = document.querySelector('[data-norder]'), bar = document.querySelector('[data-obar]'), dlg = document.querySelector('[data-odlg]');
  if (!box || !bar) { return; }
  var key = box.dataset.key, go = box.dataset.go, sym = box.dataset.sym || '£', lines = [], cur = null;
  try { lines = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) { lines = []; }
  if (!Array.isArray(lines)) { lines = []; }
  function save() { try { localStorage.setItem(key, JSON.stringify(lines)); } catch (e) {} try { window.dispatchEvent(new Event('bs-cart')); } catch (e) {} }
  function money(p) { return sym + (p % 100 ? (p / 100).toFixed(2) : String(p / 100)); }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function add(it, opts, labels, extra) {
    var same = lines.find(function (l) { return l.id === it.id && JSON.stringify(l.opts) === JSON.stringify(opts); });
    if (same) { same.qty = Math.min(50, same.qty + 1); } else { lines.push({ id: it.id, name: it.name, unit: it.price + extra, qty: 1, opts: opts, labels: labels }); }
    save(); draw();
  }
  function draw() {
    var n = 0, sum = 0, per = {};
    lines.forEach(function (l) { n += l.qty; sum += l.qty * l.unit; per[l.id] = (per[l.id] || 0) + l.qty; });
    document.querySelectorAll('[data-q]').forEach(function (q) { var c = per[q.dataset.q]; q.hidden = !c; q.textContent = c ? c + ' in your basket' : ''; });
    bar.hidden = n === 0;
    bar.querySelector('[data-ocount]').textContent = n + (n === 1 ? ' item' : ' items');
    bar.querySelector('[data-osum]').textContent = money(sum);
    bar.querySelector('[data-ogo]').href = go;
  }
  // Choices for a dish (sizes, sides, extras): one pop-up, the same rules as the order page (choose one, or up to a number).
  function choose(it) {
    cur = it;
    dlg.querySelector('[data-otitle]').textContent = it.name;
    dlg.querySelector('[data-oerr]').hidden = true;
    dlg.querySelector('[data-ogroups]').innerHTML = it.options.map(function (g, gi) {
      var one = +g.max === 1;
      return '<fieldset><legend>' + esc(g.name) + ' <small>' + (one ? (+g.min ? 'choose one' : 'optional') : (+g.max ? 'up to ' + g.max : 'optional')) + '</small></legend>'
        + (g.choices || []).map(function (c, ci) { return '<label><input type="' + (one ? 'radio' : 'checkbox') + '" name="g' + gi + '" value="' + ci + '"' + (c.out ? ' disabled' : '') + '> <span>' + esc(c.name) + '</span>' + (c.price_pence ? '<small>' + (g.variants ? money(it.price + c.price_pence) : '+' + money(c.price_pence)) + '</small>' : '') + '</label>'; }).join('') + '</fieldset>';
    }).join('');
    dlg.showModal();
  }
  dlg.querySelector('[data-ocancel]').addEventListener('click', function () { dlg.close(); });
  dlg.querySelector('[data-oform]').addEventListener('submit', function (e) {
    e.preventDefault();
    var opts = [], labels = [], extra = 0, bad = '';
    cur.options.forEach(function (g, gi) {
      var on = Array.prototype.slice.call(dlg.querySelectorAll('input[name="g' + gi + '"]:checked'));
      if (on.length < (+g.min || 0) || (+g.max && on.length > +g.max)) { bad = bad || 'Please choose ' + String(g.name).toLowerCase() + '.'; }
      on.forEach(function (x) { var c = g.choices[+x.value]; opts.push([gi, +x.value]); labels.push(c.name); extra += +c.price_pence || 0; });
    });
    if (bad) { var er = dlg.querySelector('[data-oerr]'); er.textContent = bad; er.hidden = false; return; }
    add(cur, opts, labels, extra); dlg.close();
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-oadd]'); if (!b) { return; }
    e.preventDefault();
    var it = JSON.parse(b.getAttribute('data-oadd'));
    if ((it.options || []).length) { choose(it); } else { add(it, [], [], 0); }
  });
  draw();
});
</script>
@endonce
