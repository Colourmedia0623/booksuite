@extends('layouts.bare')
@section('title', $t->name . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@if ($t->lat && $t->lng)<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" integrity="sha384-c6Rcwz4e4CITMbu/NBmnNS8yN2sC3cUElMEMfP3vqqKFp7GOYaaBBCqmaWBjmkjb" crossorigin="anonymous" referrerpolicy="no-referrer">@endif @endpush
@section('content')
@php
  $m = fn ($p) => \App\Models\Booking::money((int) $p);
  $url = fn ($p) => \Illuminate\Support\Facades\Storage::disk('public')->url($p);
  $keep = ['adults' => $adults, 'children' => $children] + ($code ? ['code' => $code] : []) + ($embed ? ['embed' => 1] : []);
  $details = collect(['Sleeps ' . $t->sleeps, $t->bedrooms ? $t->bedrooms . ' bedroom' . ($t->bedrooms === 1 ? '' : 's') : null, $t->bathrooms ? $t->bathrooms . ' bathroom' . ($t->bathrooms === 1 ? '' : 's') : null, $t->beds ?: null, $t->breakfast === 'included' ? 'Breakfast included' : ($t->breakfast === 'extra' ? 'Breakfast available' : null), $t->dogsSomewhere() ? 'Dogs welcome' : null])->filter()->implode(' · ');
  $detailed = $units->filter(fn ($u) => $u->description || $u->features);
  $holiday = ! in_array($t->kind, ['room', 'dorm'], true);
  $calOnly = $embed && request()->boolean('calendar');
  $backUrl = $holiday && $types->count() > 1 && $r->allows('lets') ? route('public.properties', [$r] + ($embed ? ['embed' => 1] : [])) : route('public.stay.search', [$r] + ($embed ? ['embed' => 1] : []));
  $fac = collect(\App\Models\StayType::FACILITY_GROUPS)->map(fn ($list) => array_intersect_key($list, array_flip((array) $t->amenities)))->filter();
@endphp
@unless ($embed)@include('public.partials.venue-head')@endunless
<div class="bm bm-full{{ $embed ? ' embed' : '' }}{{ $calOnly ? ' rm-only' : '' }}">
  @if ($r->setting('stays_notice'))<div class="rp-notice">{{ $r->setting('stays_notice') }}</div>@endif
  <form method="get" action="{{ route('public.stay.show', [$r, $t]) }}" class="bm-split" id="sbar" data-page="1" data-cal="{{ route('public.stay.calendar', $r) }}" data-options="{{ route('public.stay.options', $r) }}" data-weekstart="{{ \App\Support\Region::weekStart($r) }}" data-today="{{ $r->wallNow()->format('Y-m-d') }}" data-last="{{ $r->wallNow()->addDays($ahead)->format('Y-m-d') }}">
    @if ($embed)<input type="hidden" name="embed" value="1">@endif
    <input type="hidden" name="type" value="{{ $t->id }}"><input type="hidden" name="arrival" value=""><input type="hidden" name="nights" value="2">
    <input type="hidden" name="adults" value="{{ $adults }}"><input type="hidden" name="children" value="{{ $children }}"><input type="hidden" name="code" value="{{ $code }}">

    @unless ($calOnly)
    <div class="sh-hero bm-hero rm-gallery" data-gallery>
      @forelse ($gallery as $i => $p)<img src="{{ $url($p) }}" alt="{{ $t->name }}" @if ($i) loading="lazy" hidden @endif>@empty<span class="shc-noimg"></span>@endforelse
      @if (count($gallery) > 1)
        <button type="button" class="rm-nav rm-prev" data-gal="-1" aria-label="Previous photo">‹</button>
        <button type="button" class="rm-nav rm-next" data-gal="1" aria-label="Next photo">›</button>
        <span class="rm-count"><b data-galn>1</b> / {{ count($gallery) }}</span>
      @endif
    </div>
    @endunless

    <div class="bm-side">
      <div class="bm-progress" aria-hidden="true"><i class="on"></i><i></i></div>
      <h1 class="bm-big">{{ $t->name }}. <span>Choose your dates and who’s coming.</span></h1>
      @if ($types->count() > 1 && $types->count() <= 8)
        <nav class="lz-areas">@foreach ($types as $o)<a class="{{ $o->id === $t->id ? 'on' : '' }}" href="{{ route('public.stay.room', [$r, $o] + $keep) }}">{{ $o->name }}</a>@endforeach</nav>
      @endif

      @unless ($calOnly)
      <section class="bm-card">
        <p class="bm-q"><b>The {{ mb_strtolower($t->noun()) }}.</b> <span>{{ $details }}</span></p>
        @if ($t->placeText())<p class="rm-place">{{ $t->placeText() }}</p>@endif
        @if ($t->summary)<p class="rm-desc"><b>{{ $t->summary }}</b></p>@endif
        @if ($t->description)<p class="rm-desc">{!! nl2br(e($t->description)) !!}</p>@endif
        @if ($t->highlights)<ul class="rm-hl">@foreach ($t->highlights as $h)<li>{{ $h }}</li>@endforeach</ul>@endif
        @if ($detailed->count())<details class="rm-units"><summary>See the {{ mb_strtolower($t->noun()) }}s ({{ $detailed->count() }})</summary>@endif
        @foreach ($detailed as $u)
          <div class="shq-unit"><b>{{ $u->name }}</b> <small class="muted">Sleeps {{ $u->sleepsUpTo() }}{{ $u->bedsText() ? ' · ' . $u->bedsText() : '' }}</small>@if ($u->description)<p>{{ $u->description }}</p>@endif @if ($u->features)<ul class="roomfeat">@foreach ($u->features as $f)<li>{{ $f }}</li>@endforeach</ul>@endif</div>
        @endforeach
        @if ($detailed->count())</details>@endif
        <p class="rm-from">From <b>{{ $m($from) }}</b> a night</p>
      </section>

      @endunless
      <section class="bm-card">
        <p class="bm-q"><b>Your stay.</b> <span>Who’s coming, then your dates.</span></p>
        @foreach (['adults' => ['Adults', 1, 12], 'children' => ['Children', 0, 8]] as $k => [$label, $min, $max])
          <div class="bm-row"><span>{{ $label }}</span>
            <span class="bm-step"><button type="button" data-rg="{{ $k }}" data-d="-1" data-min="{{ $min }}" data-max="{{ $max }}" aria-label="Fewer {{ strtolower($label) }}">−</button><b data-rgv="{{ $k }}">{{ $k === 'adults' ? $adults : $children }}</b><button type="button" data-rg="{{ $k }}" data-d="1" data-min="{{ $min }}" data-max="{{ $max }}" aria-label="More {{ strtolower($label) }}">+</button></span>
          </div>
        @endforeach
        @if ($t->sleeps)<p class="muted bm-note" data-toomany hidden>This {{ mb_strtolower($t->noun()) }} sleeps up to {{ $t->sleeps }}.</p>@endif
        <div class="sdates-cal rm-cal" data-pagecal></div>
      </section>

      @unless ($calOnly)
      @if ($t->breaks || $t->arrival_days || $t->min_nights > 1)
        <section class="bm-card">
          <p class="bm-q"><b>Stays.</b> <span>How long and when.</span></p>
          <ul class="rm-list">
            @if ($t->breaks)<li>Short breaks: {{ $t->breaksText() }}{{ $t->breaks_only ? '' : ', or other lengths' }}</li>@endif
            @if ($t->arrival_days)<li>Arrive on a {{ collect($t->arrival_days)->map(fn ($d) => \App\Models\StayType::DAYS[(int) $d])->implode(' or ') }}</li>@endif
            @if ($t->min_nights > 1)<li>{{ $t->min_nights }} nights or more{{ $t->gap_fill ? ', or shorter to fill a gap between bookings' : '' }}</li>@endif
            <li>Some seasons have their own rules: the calendar shows what you can book.</li>
          </ul>
        </section>
      @endif

      @foreach ((array) $t->sections as $sec)
        <section class="bm-card">
          @if ($sec['heading'] ?? '')<p class="bm-q"><b>{{ $sec['heading'] }}.</b></p>@endif
          <p class="rm-desc">{!! nl2br(e($sec['body'] ?? '')) !!}</p>
        </section>
      @endforeach

      @if ($fac->count())
        <section class="bm-card">
          <p class="bm-q"><b>Facilities.</b></p>
          <div class="rm-fac">@foreach ($fac as $g => $list)<div><p class="rm-facg">{{ $g }}</p><ul class="rm-list">@foreach ($list as $v)<li>{{ $v }}</li>@endforeach</ul></div>@endforeach</div>
        </section>
      @elseif ($t->amenities)
        <section class="bm-card"><p class="amen rm-amen">@foreach ($t->amenities as $a)<span>{{ \App\Models\StayType::AMENITIES[$a] ?? $a }}</span>@endforeach</p></section>
      @endif

      @if ($holiday || $t->check_in || $t->house_rules)
        <section class="bm-card">
          <p class="bm-q"><b>Good to know.</b></p>
          <ul class="rm-list">
            @if ($t->check_in)<li>Check-in: {{ $t->check_in }}</li>@endif
            @if ($t->check_out)<li>Check-out: {{ $t->check_out }}</li>@endif
            <li>{{ $t->dogsSomewhere() ? 'Dogs welcome' . ($t->max_dogs ? ' (up to ' . $t->max_dogs . ')' : '') . ($t->dog_notes ? ': ' . $t->dog_notes : '') : 'Sorry, no dogs' }}</li>
            <li>{{ $t->smoking ? 'Smoking allowed' : 'No smoking' }}</li>
          </ul>
          @if ($t->house_rules)<p class="rm-facg" style="margin-top:14px">House rules</p><p class="rm-desc">{!! nl2br(e($t->house_rules)) !!}</p>@endif
        </section>
      @endif

      @if ($t->nearby || ($t->lat && $t->lng))
        <section class="bm-card">
          <p class="bm-q"><b>Where it is.</b> @if ($t->placeText())<span>{{ $t->placeText() }}</span>@endif</p>
          @if ($t->lat && $t->lng)<div class="rm-map" id="rm-map" data-lat="{{ $t->lat }}" data-lng="{{ $t->lng }}"></div>@endif
          @if ($t->nearby)<ul class="rm-near">@foreach ($t->nearby as $n)<li><span>{{ $n['name'] }}</span><b>{{ $n['distance'] ?? '' }}</b></li>@endforeach</ul>@endif
        </section>
      @endif

      <p class="rm-back"><a href="{{ $backUrl }}">‹ All places to stay</a></p>
      @endunless
    </div>

    <div class="spop scal" id="pop-cal" hidden role="dialog" aria-label="Choose your dates">
      <div class="scal-head"><button type="button" class="scal-nav" data-step="-1" aria-label="Earlier months">‹</button><p class="scal-hint">Choose your arrival date</p><button type="button" class="scal-nav" data-step="1" aria-label="Later months">›</button></div>
      <div class="scal-months"></div>
      <p class="scal-foot"><span><i class="k-na"></i> Not available</span><span data-pricefor>Prices are a night for {{ $adults + $children }} guest{{ $adults + $children === 1 ? '' : 's' }}</span></p>
    </div>
    <div class="spop" id="pop-guests" hidden></div>
    <div class="spop" id="pop-code" hidden></div>

    <div class="bm-bar"><span data-barlabel>From {{ $m($from) }} a night</span><button type="button" class="rp-reserve" data-next disabled>See prices</button></div>
  </form>
</div>
@endsection
@push('scripts')
@if ($t->lat && $t->lng)<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" integrity="sha384-NElt3Op+9NBMCYaef5HxeJmU4Xeard/Lku8ek6hoPTvYkQPh3zLIrJP7KiRocsxO" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>(function () { var el = document.getElementById('rm-map'); if (!el || !window.L) { return; } var p = [+el.dataset.lat, +el.dataset.lng]; var m = L.map(el, { scrollWheelZoom: false }).setView(p, 12); L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap contributors' }).addTo(m); L.marker(p).addTo(m); })();</script>@endif
<script src="{{ asset('assets/staycal.js') }}?v={{ @filemtime(public_path('assets/staycal.js')) }}"></script>
@if ($embed)<script>(function () { function h() { if (window.parent !== window) { window.parent.postMessage({ booksuite: 'height', h: document.documentElement.scrollHeight }, '*'); } } addEventListener('load', h); new ResizeObserver(h).observe(document.body); })();</script>@endif
<script>
(function () {
  var f = document.getElementById('sbar'); if (!f) { return; }
  var val = function (n) { return f.querySelector('[name="' + n + '"]').value; };
  // Photos: step through them with the arrows.
  var g = f.querySelector('[data-gallery]'), pics = g ? g.querySelectorAll('img') : [], at = 0;
  f.querySelectorAll('[data-gal]').forEach(function (b) {
    b.addEventListener('click', function () {
      pics[at].hidden = true; at = (at + +b.dataset.gal + pics.length) % pics.length; pics[at].hidden = false;
      var n = f.querySelector('[data-galn]'); if (n) { n.textContent = at + 1; }
    });
  });
  // Guests: change the numbers, then the calendar's prices follow.
  var sleeps = {{ (int) $t->sleeps }};
  f.querySelectorAll('[data-rg]').forEach(function (b) {
    b.addEventListener('click', function () {
      var k = b.dataset.rg, inp = f.querySelector('[name="' + k + '"]');
      var v = Math.max(+b.dataset.min, Math.min(+b.dataset.max, +inp.value + +b.dataset.d));
      inp.value = v; f.querySelector('[data-rgv="' + k + '"]').textContent = v;
      var n = +val('adults') + +val('children');
      var tm = f.querySelector('[data-toomany]'); if (tm) { tm.hidden = !sleeps || n <= sleeps; }
      var pf = f.querySelector('[data-pricefor]'); if (pf) { pf.textContent = 'Prices are a night for ' + n + ' guest' + (n === 1 ? '' : 's'); }
      if (window.bsCal) { bsCal.reload(); }
    });
  });
  // The bar at the bottom: the dates once they're chosen.
  var M = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var label = f.querySelector('[data-barlabel]'), from = label.textContent;
  function show() {
    var a = val('arrival'), n = +val('nights');
    if (!a) { label.textContent = from; return; }
    var d = new Date(a + 'T00:00:00Z'), e = new Date(d.getTime() + n * 864e5);
    label.textContent = d.getUTCDate() + ' ' + M[d.getUTCMonth()] + ' – ' + e.getUTCDate() + ' ' + M[e.getUTCMonth()] + ' · ' + n + ' night' + (n === 1 ? '' : 's');
  }
  f.addEventListener('click', function (e) { if (e.composedPath().some(function (n) { return n.classList && n.classList.contains('scal-months'); })) { setTimeout(show, 0); } });
})();
</script>
@endpush
