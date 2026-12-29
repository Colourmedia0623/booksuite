{{--
  Choosing dates for a package (Packages module): nights and guests, a calendar of the days it can start with the
  price a person, then the rooms free from the day chosen, each with "Book". On the package's page and in the
  "Choose dates & book" panel on the package cards ($lazy: starts when the panel opens).
  Needs: $pk, $calUrl, $roomsUrl, $addUrl (where "Book now" sends the rooms chosen: rooms[type] = how many).
--}}
    <div class="pd-book" data-pdbook @if ($lazy ?? false) data-lazy @endif data-cal="{{ $calUrl }}" data-rooms="{{ $roomsUrl }}" data-add="{{ $addUrl }}">
      <h3>{{ __('Choose your dates') }}</h3>
      @php $pdFrom = $pk->fromPence(); $pdMin = max(1, (int) $pk->min_nights); @endphp
      @if ($pdFrom)<p class="pd-from">{{ __('From') }} <b>{{ preg_replace('/\.00$/', '', \App\Models\Booking::money((int) $pdFrom)) }}</b> {{ __('a person, sharing') }}</p>@endif
      <div class="pd-opts">
        <label>{{ __('Nights') }}<select data-n>@for ($n = $pdMin; $n <= $pdMin + 6; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></label>
        <label>{{ __('Adults a room') }}<select data-ad>@for ($n = 1; $n <= 6; $n++)<option value="{{ $n }}" @selected($n === 2)>{{ $n }}</option>@endfor</select></label>
        <label>{{ __('Children a room') }}<select data-ch>@for ($n = 0; $n <= 4; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></label>
      </div>
      <div class="pd-cal" data-calbox>
        <header><button type="button" data-m="-1" aria-label="{{ __('Previous month') }}">‹</button><b data-month></b><button type="button" data-m="1" aria-label="{{ __('Next month') }}">›</button></header>
        <div class="pd-wk">@foreach ([__('Mo'), __('Tu'), __('We'), __('Th'), __('Fr'), __('Sa'), __('Su')] as $w)<span>{{ $w }}</span>@endforeach</div>
        <div class="pd-days" data-days></div>
        <p class="pd-note" data-note>{{ __('Days you can start show the price a person.') }}</p>
      </div>
      <form class="pd-form" method="post" action="{{ $addUrl }}" data-form hidden>
        @csrf
        <input type="hidden" name="pkg_add" value="{{ $pk->id }}"><input type="hidden" name="arrival"><input type="hidden" name="nights"><input type="hidden" name="adults"><input type="hidden" name="children">
        <div class="pd-rooms" data-roomsbox></div>
        <div class="pd-sum"><div><b data-sumh>{{ __('Choose a room') }}</b><small data-sums></small></div><button type="submit" class="pd-go" data-go disabled>{{ __('Book now') }}</button></div>
      </form>

@once
<style>
.pd-book { --pk-accent: var(--accent, var(--brand, #1f5f5b)); --pk-on: var(--on-accent, var(--brand-ink, #fff)); --pk-ink: var(--ink, var(--w-text, #2b2f27)); --pk-muted: var(--muted, var(--w-muted, #6f7468)); --pk-line: var(--line, #e6e1d9); color: var(--pk-ink); }
.pd-book { position: sticky; top: 90px; display: grid; gap: 12px; padding: 22px; border: 1px solid var(--pk-line); border-radius: min(var(--r, 14px), 16px); background: #fff; }
.pd-book h3 { margin: 0; font-size: 22px; font-weight: 500; }
.pd-from { margin: 0; color: var(--pk-muted); } .pd-from b { color: var(--pk-ink); font-size: 20px; }
.pd-opts { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
.pd-opts label { display: grid; gap: 4px; font-size: 13px; color: var(--pk-muted); }
.pd-opts select { padding: 9px 10px; border: 1px solid var(--pk-line); border-radius: 10px; background: #fff; font: inherit; color: var(--pk-ink); }
.pd-cal header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
.pd-cal header button { background: none; border: 0; font-size: 22px; cursor: pointer; padding: 2px 10px; color: inherit; } .pd-cal header button:disabled { opacity: .25; cursor: default; }
.pd-wk, .pd-days { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; text-align: center; }
.pd-wk span { font-size: 11.5px; color: var(--pk-muted); text-transform: uppercase; padding: 4px 0; }
.pd-days button, .pd-days span { display: grid; gap: 1px; justify-items: center; align-content: center; min-height: 48px; border-radius: 8px; font: inherit; font-size: 15px; }
.pd-days span { color: var(--pk-muted); opacity: .45; }
.pd-days button { border: 1px solid var(--pk-line); background: #fff; cursor: pointer; color: var(--pk-ink); }
.pd-days button small { font-size: 10.5px; color: var(--pk-muted); }
.pd-days button:hover { border-color: var(--pk-accent); }
.pd-days button.on { background: var(--pk-accent); border-color: var(--pk-accent); color: var(--pk-on); } .pd-days button.on small { color: inherit; }
.pd-note { margin: 8px 0 0; font-size: 13px; color: var(--pk-muted); }
.pd-form { display: grid; gap: 12px; }
.pd-rcard { border: 1px solid var(--pk-line); border-radius: 12px; overflow: hidden; background: #fff; }
.pd-rcard img { width: 100%; height: 150px; object-fit: cover; display: block; }
.pd-rin { padding: 12px 14px; display: grid; gap: 6px; }
.pd-rin b { font-size: 17px; } .pd-rin small { color: var(--pk-muted); }
.pd-rrow { display: flex; justify-content: space-between; align-items: center; gap: 10px; border-top: 1px solid var(--pk-line); padding-top: 10px; margin-top: 4px; }
.pd-rrow strong { font-size: 19px; } .pd-rrow span { display: block; font-size: 12.5px; color: var(--pk-muted); }
.pd-step { display: inline-flex; align-items: center; gap: 10px; border: 1px solid var(--pk-line); border-radius: 999px; padding: 3px; }
.pd-step button { width: 32px; height: 32px; border-radius: 50%; border: 0; background: var(--pk-ink); color: #fff; font-size: 18px; cursor: pointer; line-height: 1; }
.pd-step button:disabled { background: #b9bcb5; cursor: default; }
.pd-step output { min-width: 16px; text-align: center; }
.pd-sum { position: sticky; bottom: 0; display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 12px 0 2px; background: inherit; border-top: 1px solid var(--pk-line); }
.pd-sum b { display: block; font-size: 18px; } .pd-sum small { color: var(--pk-muted); font-size: 13px; }
.pd-go { background: var(--pk-accent); color: var(--pk-on); border: 0; padding: 11px 22px; border-radius: var(--btn-r, 999px); font: inherit; font-weight: 600; cursor: pointer; }
.pd-go:disabled { opacity: .45; cursor: default; }
.pd-rooms { display: grid; gap: 10px; border-top: 1px solid var(--pk-line); padding-top: 14px; }
.pd-rooms h4 { margin: 0; font-size: 16px; }
.pd-room { display: grid; grid-template-columns: 72px 1fr auto; gap: 12px; align-items: center; }
.pd-room img { width: 72px; height: 54px; object-fit: cover; border-radius: 8px; } .pd-room .noimg { width: 72px; height: 54px; border-radius: 8px; background: #eeece8; }
.pd-room b { display: block; } .pd-room small { color: var(--pk-muted); }
.pd-room a { background: var(--pk-accent); color: var(--pk-on); padding: 9px 16px; border-radius: var(--btn-r, 999px); text-decoration: none; font-weight: 600; font-size: 14px; white-space: nowrap; }
@media (max-width: 860px) { .pd-book { position: static; } }
.pk-drawer .pd-book { position: static; border: 0; padding: 0; background: none; }
</style>
<script>
(function () {
  if (window.__pdBooker) return; window.__pdBooker = true;
  function init(el) {
  if (el.__pd) return; el.__pd = true;
  var $ = function (s) { return el.querySelector(s); };
  var LANG = document.documentElement.lang || 'en-GB';
  var today = new Date(); var view = new Date(today.getFullYear(), today.getMonth(), 1);
  var min = null, max = null, sel = null, seq = 0;
  function ym(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'); }
  function q() { return 'nights=' + $('[data-n]').value + '&adults=' + $('[data-ad]').value + '&children=' + $('[data-ch]').value; }
  function draw() {
    var n = ++seq; var days = $('[data-days]'); days.innerHTML = '';
    $('[data-month]').textContent = view.toLocaleDateString(LANG, { month: 'long', year: 'numeric' });
    var note = $('[data-note]'); note.textContent = @json(__('Finding the days…'));
    fetch(el.dataset.cal + '?month=' + ym(view) + '&' + q(), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (n !== seq) return;
      min = d.min; max = d.max;
      $('[data-m="-1"]').disabled = ym(view) <= min; $('[data-m="1"]').disabled = ym(view) >= max;
      var lead = (new Date(view.getFullYear(), view.getMonth(), 1).getDay() + 6) % 7, any = false;
      for (var i = 0; i < lead; i++) days.appendChild(document.createElement('i'));
      Object.keys(d.days).forEach(function (k) {
        var p = d.days[k], dd = +k.slice(8), c;
        if (p) { any = true; c = document.createElement('button'); c.type = 'button'; c.dataset.d = k; c.innerHTML = dd + '<small>' + p + '</small>'; if (k === sel) c.className = 'on'; }
        else { c = document.createElement('span'); c.textContent = dd; }
        days.appendChild(c);
      });
      note.textContent = any ? @json(__('Days you can start show the price a person. Choose one to see the rooms.')) : @json(__('No free days this month. Try the next month.'));
    }).catch(function () { if (n === seq) note.textContent = @json(__('Couldn’t load the days. Please try again.')); });
  }
  function money(p) { return p; }
  function sum() {
    var n = 0, tot = 0, cur = '';
    el.querySelectorAll('[data-qty]').forEach(function (o) { var q = +o.value; n += q; tot += q * +o.dataset.pence; cur = o.dataset.cur; });
    $('[data-go]').disabled = n === 0;
    $('[data-sumh]').textContent = n ? (n === 1 ? @json(__('1 room')) : n + ' ' + @json(__('rooms'))) : @json(__('Choose a room'));
    $('[data-sums]').textContent = n ? cur + (tot / 100).toFixed(2).replace(/\.00$/, '') + ' ' + @json(__('in all')) : '';
  }
  function rooms() {
    var form = $('[data-form]'), box = $('[data-roomsbox]'); form.hidden = false; box.innerHTML = '<p class="pd-note">' + @json(__('Finding rooms…')) + '</p>';
    form.arrival.value = sel; form.nights.value = $('[data-n]').value; form.adults.value = $('[data-ad]').value; form.children.value = $('[data-ch]').value;
    fetch(el.dataset.rooms + '?arrival=' + sel + '&' + q(), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      var when = new Date(sel + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'short', day: 'numeric', month: 'short' });
      var h = '<h4>' + @json(__('Choose your rooms')) + '</h4><p class="pd-note" style="margin:0">' + when + ' – ' + d.until + ' · ' + d.nights + ' ' + (d.nights === 1 ? @json(__('night')) : @json(__('nights'))) + ' · ' + @json(__('prices are a room')) + '</p>';
      if (!d.rooms.length) h += '<p class="pd-note">' + @json(__('Nothing free from this day now. Please choose another.')) + '</p>';
      d.rooms.forEach(function (rm) {
        var nm = rm.name.replace(/</g, '&lt;');
        h += '<div class="pd-rcard">' + (rm.photo ? '<img src="' + rm.photo + '" alt="">' : '') + '<div class="pd-rin"><b>' + nm + '</b><small>' + @json(__('Sleeps')) + ' ' + rm.sleeps + ' · ' + (rm.free === 1 ? @json(__('1 room left')) : rm.free + ' ' + @json(__('rooms left'))) + '</small>'
          + '<div class="pd-rrow"><div><strong>' + rm.total + '</strong><span>' + rm.each + ' ' + @json(__('a person')) + '</span></div>'
          + '<div class="pd-step"><button type="button" data-st="-1" disabled aria-label="' + @json(__('Fewer')) + '">−</button><output>0</output><button type="button" data-st="1" aria-label="' + @json(__('More')) + '">+</button>'
          + '<input type="hidden" name="rooms[' + rm.id + ']" value="0" data-qty data-max="' + rm.free + '" data-pence="' + rm.pence + '" data-cur="' + rm.cur + '"></div></div></div></div>';
      });
      box.innerHTML = h; sum();
    }).catch(function () { box.innerHTML = '<p class="pd-note">' + @json(__('Couldn’t load the rooms. Please try again.')) + '</p>'; });
  }
  el.addEventListener('click', function (e) {
    var st = e.target.closest('[data-st]'); if (!st) return;
    var w = st.closest('.pd-step'), inp = w.querySelector('[data-qty]'), v = Math.max(0, Math.min(+inp.dataset.max, +inp.value + +st.dataset.st));
    inp.value = v; w.querySelector('output').textContent = v; w.querySelector('[data-st="-1"]').disabled = v === 0; w.querySelector('[data-st="1"]').disabled = v >= +inp.dataset.max; sum();
  });
  el.addEventListener('click', function (e) {
    var m = e.target.closest('[data-m]'); if (m && !m.disabled) { view.setMonth(view.getMonth() + +m.dataset.m); draw(); return; }
    var d = e.target.closest('[data-d]'); if (d) { sel = d.dataset.d; el.querySelectorAll('[data-d]').forEach(function (b) { b.classList.toggle('on', b === d); }); rooms(); }
  });
  el.querySelectorAll('select').forEach(function (s) { s.addEventListener('change', function () { sel = null; $('[data-form]').hidden = true; draw(); }); });
  draw();
  }
  window.pdBookerInit = init;
  document.querySelectorAll('[data-pdbook]:not([data-lazy])').forEach(init);
})();
</script>
@endonce
