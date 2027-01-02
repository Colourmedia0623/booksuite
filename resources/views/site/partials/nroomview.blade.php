{{--
  One room, cottage or lodge on the website's own page: photos, the full description and facilities, then the
  availability calendar (the days a stay can start, with the price). Picking a day shows the stays that start then;
  picking one opens the site's booking step for it.
--}}
@php
  $rvType = ! empty($rvForce) ? $rvForce : \App\Support\SiteBuilder::stayTypes($r)->find((int) request('view'));
  $rvBack = $bookingUrl('stay') ?? '#';
  $rvAdults = max(1, min(10, (int) request('adults', 2)));
  $rvKids = max(0, min(8, (int) request('children', 0)));
  $rvPics = $rvType ? array_values(array_unique(array_merge((array) $rvType->photos, $rvType->units()->where('active', true)->get()->flatMap(fn ($u) => (array) $u->photos)->all()))) : [];
  $rvFrom = $rvType ? min((int) $rvType->price_pence, (int) ($rvType->weekend_pence ?: $rvType->price_pence)) : 0;
  $rvToday = $r->wallNow()->format('Y-m');
@endphp
{{-- Every template uses the full place page: photos side by side, the reservation box at the right, facilities with icons,
     rules, the calendar, seasonal prices, the map and reviews. (It was the Cottage and Holiday home only.) --}}
@if ($rvType)
  @include('site.partials.nroomview_cottage')
@elseif (! $rvType)
  <p class="mform-ok">{{ __('This one isn’t available to book online.') }} <a href="{{ $rvBack }}">{{ __('See them all') }}</a></p>
@else
<div class="rv">
  <a class="rv-back" href="{{ $rvBack }}">‹ {{ __('All places to stay') }}</a>
  @if ($rvPics)
    <div class="rv-gallery" data-rvgal>
      <img class="rv-main" src="{{ \App\Support\SiteBuilder::photoUrl($rvPics[0]) }}" alt="{{ $rvType->name }}" data-rvmain>
      @if (count($rvPics) > 1)<div class="rv-thumbs">@foreach (array_slice($rvPics, 0, 12) as $i => $p)<button type="button" data-rvpic="{{ \App\Support\SiteBuilder::photoUrl($p) }}" @class(['on' => ! $i]) aria-label="{{ __('Photo :v1', ['v1' => $i + 1]) }}"><img src="{{ \App\Support\SiteBuilder::photoUrl($p) }}" alt="" loading="lazy"></button>@endforeach</div>@endif
    </div>
  @endif
  <div class="rv-cols">
    <div class="rv-info">
      <h2>{{ $rvType->name }}</h2>
      <p class="nr-meta">{{ __('Sleeps :v1', ['v1' => $rvType->sleeps]) }}@if ($rvType->size_m2) · {{ $rvType->size_m2 }} m² @endif @if ($rvType->bedrooms) · {{ $rvType->bedrooms }} {{ (int) $rvType->bedrooms === 1 ? __('bedroom') : __('bedrooms') }}@endif @if ($rvType->bathrooms) · {{ $rvType->bathrooms }} {{ (int) $rvType->bathrooms === 1 ? __('bathroom') : __('bathrooms') }}@endif @if ($rvType->dogsSomewhere()) · {{ __('Dogs welcome') }}@endif</p>
      <p class="rv-from">{{ __('From') }} <b>{{ \App\Models\Booking::money($rvFrom) }}</b> {{ __('a night') }}</p>
      @if ($rvType->description){!! collect(preg_split("/\n\s*\n/", trim((string) $rvType->description)))->filter()->map(fn ($x) => '<p>' . nl2br(e(trim($x))) . '</p>')->implode('') !!}@endif
      @if ($rvType->highlights)<ul class="rv-hl">@foreach ((array) $rvType->highlights as $h)<li>{{ $h }}</li>@endforeach</ul>@endif
      @foreach ((array) $rvType->sections as $sec)
        @if (($sec['heading'] ?? '') !== '' || ($sec['body'] ?? '') !== '')<h3>{{ $sec['heading'] ?? '' }}</h3><p>{!! nl2br(e($sec['body'] ?? '')) !!}</p>@endif
      @endforeach
      @if ($rvType->amenities)
        <h3>{{ __('Facilities') }}</h3>
        <ul class="rv-fac">@foreach ((array) $rvType->amenities as $am)<li>{{ __(\App\Models\StayType::AMENITIES[$am] ?? $am) }}</li>@endforeach</ul>
      @endif
    </div>
    <aside class="rv-book mform" id="dates" data-rvbook data-cal="{{ $bsUrl(route('public.stay.calendar', $r)) }}" data-opts="{{ $bsUrl(route('public.stay.options', $r)) }}" data-type="{{ $rvType->id }}" data-month="{{ $rvToday }}" data-go="{{ $rvBack }}">
      <h3>{{ __('Check availability') }}</h3>
      <div class="mform-row">
        <label><span>{{ __('Adults') }}</span><select data-adults>@for ($n = 1; $n <= max(1, min(10, $rvType->sleeps)); $n++)<option value="{{ $n }}" @selected($n === min($rvAdults, $rvType->sleeps))>{{ $n }}</option>@endfor</select></label>
        <label><span>{{ __('Children') }}</span><select data-kids>@for ($n = 0; $n <= max(0, min(8, $rvType->sleeps - 1)); $n++)<option value="{{ $n }}" @selected($n === $rvKids)>{{ $n }}</option>@endfor</select></label>
      </div>
      <div class="rv-cal" data-calbox><p class="nstep-small">{{ __('Loading the calendar…') }}</p></div>
      <p class="nstep-small">{{ __('Pick the day you arrive. Days you can arrive on show the price a night.') }}</p>
      <div class="rv-opts" data-optbox hidden></div>
    </aside>
  </div>
</div>
<style>
.rv-back { display: inline-block; margin-bottom: 18px; color: var(--muted); text-decoration: none; }
.rv-gallery { display: grid; gap: 10px; margin-bottom: 30px; }
.rv-main { width: 100%; max-height: 560px; object-fit: cover; border-radius: min(var(--r), 16px); }
.rv-thumbs { display: flex; gap: 8px; overflow-x: auto; }
.rv-thumbs button { border: 2px solid transparent; padding: 0; border-radius: min(var(--r), 8px); overflow: hidden; cursor: pointer; flex: 0 0 auto; background: none; }
.rv-thumbs button.on { border-color: var(--accent); }
.rv-thumbs img { width: 96px; height: 68px; object-fit: cover; display: block; }
.rv-cols { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(320px, 1fr); gap: 46px; align-items: start; }
.rv-info h2 { margin: 0 0 6px; }
.rv-info h3 { margin: 26px 0 8px; font-size: 21px; font-weight: 500; }
.rv-info p { line-height: 1.65; }
.rv-from b { font-size: 22px; }
.rv-hl, .rv-fac { columns: 2; padding-left: 18px; line-height: 1.8; }
.rv-book { max-width: none; position: sticky; top: 90px; padding: 22px; border: 1px solid var(--line); border-radius: min(var(--r), 16px); background: var(--surface); display: grid; gap: 14px; }
.rv-book h3 { margin: 0; font-size: 22px; font-weight: 500; }
.rv-cal header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.rv-cal header button { border: 0; background: transparent; font-size: 22px; cursor: pointer; color: var(--ink); padding: 2px 10px; }
.rv-cal header button:disabled { opacity: .25; cursor: default; }
.rv-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 3px; text-align: center; }
.rv-grid span { font-size: 11px; text-transform: uppercase; color: var(--muted); padding-bottom: 4px; }
.rv-grid button { border: 0; background: var(--bg); border-radius: min(var(--r), 8px); padding: 6px 0 5px; cursor: pointer; font: inherit; color: var(--ink); display: grid; line-height: 1.15; }
.rv-grid button b { font-size: 14px; font-weight: 500; }
.rv-grid button small { font-size: 10px; color: var(--muted); min-height: 12px; }
.rv-grid button:disabled { opacity: .3; cursor: default; background: transparent; }
.rv-grid button.on { background: var(--accent); color: var(--on-accent); }
.rv-grid button.on small { color: var(--on-accent); }
.rv-opts { display: grid; gap: 8px; }
.rv-opts a { display: flex; justify-content: space-between; gap: 10px; padding: 12px 14px; border: 1px solid var(--line); border-radius: min(var(--r), 10px); background: var(--bg); color: var(--ink); text-decoration: none; }
.rv-opts a:hover { border-color: var(--accent); }
@media (max-width: 900px) { .rv-cols { grid-template-columns: 1fr; } .rv-book { position: static; } .rv-hl, .rv-fac { columns: 1; } }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-rvpic]').forEach(function (b) { b.addEventListener('click', function () { document.querySelector('[data-rvmain]').src = b.dataset.rvpic; document.querySelectorAll('[data-rvpic]').forEach(function (x) { x.classList.toggle('on', x === b); }); }); });
  var box = document.querySelector('[data-rvbook]'); if (!box) { return; }
  var LANG = document.documentElement.lang || 'en-GB', month = box.dataset.month, first = month, picked = null, seq = 0, skips = 0;
  var cal = box.querySelector('[data-calbox]'), opt = box.querySelector('[data-optbox]'), ad = box.querySelector('[data-adults]'), kd = box.querySelector('[data-kids]');
  function addMonth(m, n) { var y = +m.slice(0, 4), mo = +m.slice(5, 7) - 1 + n; var d = new Date(Date.UTC(y, mo, 1)); return d.getUTCFullYear() + '-' + String(d.getUTCMonth() + 1).padStart(2, '0'); }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function load() {
    var n = ++seq; cal.innerHTML = '<p class="nstep-small">Loading the calendar…</p>';
    fetch(box.dataset.cal + '?type=' + box.dataset.type + '&month=' + month + '&months=1&adults=' + ad.value + '&children=' + kd.value, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (n !== seq) { return; }
      var y = +month.slice(0, 4), mo = +month.slice(5, 7) - 1, firstDow = (new Date(y, mo, 1).getDay() + 6) % 7, len = new Date(y, mo + 1, 0).getDate();
      var h = '<header><button type="button" data-m="-1"' + (month <= first ? ' disabled' : '') + '>‹</button><b>' + new Date(y, mo, 1).toLocaleDateString(LANG, { month: 'long', year: 'numeric' }) + '</b><button type="button" data-m="1">›</button></header><div class="rv-grid">';
      for (var w = 0; w < 7; w++) { h += '<span>' + new Date(2024, 0, 1 + w).toLocaleDateString(LANG, { weekday: 'short' }).slice(0, 2) + '</span>'; }
      for (var i = 0; i < firstDow; i++) { h += '<i></i>'; }
      for (var dd = 1; dd <= len; dd++) {
        var ds = month + '-' + String(dd).padStart(2, '0'), price = (d.days || {})[ds], can = price != null && !(d.arrive && d.arrive[ds] === false);
        h += '<button type="button" data-d="' + ds + '"' + (can ? '' : ' disabled') + (ds === picked ? ' class="on"' : '') + '><b>' + dd + '</b><small>' + (can ? esc(price) : '') + '</small></button>';
      }
      cal.innerHTML = h + '</div>';
      // Nothing to arrive on this month (late in the month, or a cottage's change-over days): open the next one, up to a few months ahead.
      if (!cal.querySelector('[data-d]:not([disabled])') && skips < 4) { skips++; month = addMonth(month, 1); load(); }
    }).catch(function () { if (n === seq) { cal.innerHTML = '<p class="nstep-small">Couldn’t load the calendar. Please try again.</p>'; } });
  }
  function options(ds) {
    picked = ds; opt.hidden = false; opt.innerHTML = '<p class="nstep-small">Finding stays…</p>';
    cal.querySelectorAll('[data-d]').forEach(function (b) { b.classList.toggle('on', b.dataset.d === ds); });
    fetch(box.dataset.opts + '?type=' + box.dataset.type + '&arrival=' + ds + '&adults=' + ad.value + '&children=' + kd.value, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      var o = d.options || {}, keys = Object.keys(o);
      if (!keys.length) { opt.innerHTML = '<p class="nstep-small">' + esc(d.note || 'No stays start on this day. Try another.') + '</p>'; return; }
      opt.innerHTML = '<span class="nb-lbl">' + new Date(ds + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'long', day: 'numeric', month: 'long' }) + '</span>' + keys.map(function (dep) {
        var x = o[dep], q = 'type=' + box.dataset.type + '&arrival=' + ds + '&nights=' + x.nights + '&adults=' + ad.value + '&children=' + kd.value;
        return '<a href="' + box.dataset.go + '?' + q + '"><span>' + esc(x.break || (x.nights + (x.nights === 1 ? ' night' : ' nights'))) + ' · until ' + new Date(dep + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'short', day: 'numeric', month: 'short' }) + '</span><b>' + esc(x.total) + '</b></a>';
      }).join('');
    }).catch(function () { opt.innerHTML = '<p class="nstep-small">Couldn’t load the stays. Please try again.</p>'; });
  }
  cal.addEventListener('click', function (e) {
    var m = e.target.closest('[data-m]'); if (m && !m.disabled) { month = addMonth(month, +m.dataset.m); load(); return; }
    var b = e.target.closest('[data-d]'); if (b && !b.disabled) { options(b.dataset.d); }
  });
  ad.addEventListener('change', function () { load(); if (picked) { options(picked); } });
  kd.addEventListener('change', function () { load(); if (picked) { options(picked); } });
  load();
});
</script>
@endif
@include('site.partials.nstep')
