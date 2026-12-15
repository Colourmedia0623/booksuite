@extends('layouts.bare')
@section('title', 'Find a place to stay · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>
@if ($view === 'map')<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" integrity="sha384-c6Rcwz4e4CITMbu/NBmnNS8yN2sC3cUElMEMfP3vqqKFp7GOYaaBBCqmaWBjmkjb" crossorigin="anonymous" referrerpolicy="no-referrer">@endif
@endpush
@section('content')
@php
  $m = fn ($p) => preg_replace('/\.00$/', '', \App\Support\Region::money((int) $p, $r));
  $url = fn ($p) => \Illuminate\Support\Facades\Storage::disk('public')->url($p);
  $base = ['adults' => $adults, 'children' => $children] + ($code ? ['code' => $code] : []) + ($embed ? ['embed' => 1] : []);
  $q = request()->query();
  $with = fn (array $x) => route('public.properties', [$r] + array_merge($q, $x));
  $book = fn ($t, $a) => route('public.stay.show', [$r, $t, 'arrival' => $a['arrival']->format('Y-m-d'), 'nights' => (int) $a['arrival']->diffInDays($a['departure'])] + $base + ($f['dogs'] ? ['pets' => $f['dogs']] : []));
  $page = fn ($t) => route('public.stay.room', [$r, $t] + $base);
  $used = collect($all)->flatMap(fn ($t) => (array) $t->amenities)->unique();
@endphp
@unless ($embed)@include('public.partials.venue-head')@endunless
<div class="px{{ $embed ? ' embed' : '' }}">
  <form method="get" action="{{ route('public.properties', $r) }}" class="px-search" data-pxform>
    @if ($embed)<input type="hidden" name="embed" value="1">@endif
    @if ($view === 'map')<input type="hidden" name="view" value="map">@endif
    <label class="px-f"><span>Arriving</span><input type="date" name="arrival" value="{{ $arrival?->format('Y-m-d') }}" min="{{ $today }}" max="{{ $last }}"></label>
    <label class="px-f"><span>For</span><select name="nights">@foreach ([2, 3, 4, 5, 7, 10, 14] as $n)<option value="{{ $n }}" @selected($nights === $n)>{{ $n }} nights</option>@endforeach</select></label>
    <label class="px-f"><span>Dates</span><select name="flex"><option value="0" @selected(! $flex)>Exact</option>@foreach ([1, 2, 3] as $n)<option value="{{ $n }}" @selected($flex === $n)>± {{ $n }} day{{ $n > 1 ? 's' : '' }}</option>@endforeach</select></label>
    <label class="px-f"><span>Adults</span><select name="adults">@for ($i = 1; $i <= 16; $i++)<option @selected($adults === $i)>{{ $i }}</option>@endfor</select></label>
    <label class="px-f"><span>Children</span><select name="children">@for ($i = 0; $i <= 10; $i++)<option @selected($children === $i)>{{ $i }}</option>@endfor</select></label>
    <label class="px-f"><span>Dogs</span><select name="dogs">@for ($i = 0; $i <= 3; $i++)<option value="{{ $i }}" @selected($f['dogs'] === $i)>{{ $i ?: 'None' }}</option>@endfor</select></label>
    <button class="rp-reserve px-go">Search</button>

    <details class="px-more" @if ($f['bedrooms'] || $f['area'] !== '' || $f['features'] || $f['kind'] !== '') open @endif>
      <summary>More filters{{ ($n = count($f['features']) + ($f['bedrooms'] ? 1 : 0) + ($f['area'] !== '' ? 1 : 0) + ($f['kind'] !== '' ? 1 : 0)) ? ' (' . $n . ')' : '' }}</summary>
      <div class="px-morein">
        <label class="px-f"><span>Bedrooms</span><select name="bedrooms"><option value="0">Any</option>@for ($i = 1; $i <= 6; $i++)<option value="{{ $i }}" @selected($f['bedrooms'] === $i)>{{ $i }}+</option>@endfor</select></label>
        @if ($areas->count() > 1)<label class="px-f"><span>Area</span><select name="area"><option value="">Anywhere</option>@foreach ($areas as $a)<option @selected($f['area'] === $a)>{{ $a }}</option>@endforeach</select></label>@endif
        @if ($kinds->count() > 1)<label class="px-f"><span>Type</span><select name="kind"><option value="">Any</option>@foreach ($kinds as $k)<option value="{{ $k }}" @selected($f['kind'] === $k)>{{ \App\Models\StayType::GROUPS[$k] ?? $k }}</option>@endforeach</select></label>@endif
        <label class="px-f"><span>Sort</span><select name="sort">@foreach (['recommended' => 'Recommended', 'price' => 'Price', 'sleeps' => 'Most guests', 'name' => 'Name'] as $k => $v)<option value="{{ $k }}" @selected($f['sort'] === $k)>{{ $v }}</option>@endforeach</select></label>
        <div class="px-feats">
          @foreach (\App\Models\StayType::FACILITY_GROUPS as $g => $list)
            @foreach ($list as $k => $v)@if ($used->contains($k))<label class="px-chip"><input type="checkbox" name="features[]" value="{{ $k }}" @checked(in_array($k, $f['features'], true))><span>{{ $v }}</span></label>@endif @endforeach
          @endforeach
        </div>
      </div>
    </details>
  </form>

  <div class="px-head">
    <h1>{{ $cards->count() }} place{{ $cards->count() === 1 ? '' : 's' }} to stay{{ $arrival ? ' · ' . $arrival->format('D j M') . ($flex ? ' ± ' . $flex : '') . ', ' . $nights . ' nights' : '' }}</h1>
    <nav class="px-views"><a class="{{ $view === 'list' ? 'on' : '' }}" href="{{ $with(['view' => null]) }}">List</a><a class="{{ $view === 'map' ? 'on' : '' }}" href="{{ $with(['view' => 'map']) }}">Map</a></nav>
  </div>

  @if (! $open)
    <p class="px-empty">Booking online isn’t available just now.@if ($r->phone) Please call {{ $r->phone }}.@endif</p>
  @elseif ($cards->isEmpty())
    <p class="px-empty">Nothing matches.@if ($arrival) Try other dates, flexible dates or a different length of stay.@else Try fewer filters.@endif</p>
  @endif

  @if ($view === 'map')
    @php $pins = $cards->filter(fn ($c) => $c['type']->lat && $c['type']->lng)->map(fn ($c) => ['lat' => $c['type']->lat, 'lng' => $c['type']->lng, 'name' => $c['type']->name, 'url' => $c['hit'] ? $book($c['type'], $c['hit']) : $page($c['type']),
      'price' => $c['hit'] ? $m($c['hit']['total']) : 'From ' . $m($c['from']) . ' a night', 'pic' => ($c['type']->photos[0] ?? null) ? $url($c['type']->photos[0]) : null])->values(); @endphp
    <div class="px-map" id="px-map" data-pins='@json($pins)'></div>
    @if ($pins->count() < $cards->count())<p class="muted" style="text-align:center;font-size:13px">{{ $cards->count() - $pins->count() }} place{{ $cards->count() - $pins->count() === 1 ? '' : 's' }} not on the map yet.</p>@endif
  @endif

  <div class="px-grid">
    @foreach ($cards as $c)
      @php $t = $c['type']; $facts = collect(['Sleeps ' . $t->sleeps, $t->bedrooms ? $t->bedrooms . ' bedroom' . ($t->bedrooms === 1 ? '' : 's') : null, $t->bathrooms ? $t->bathrooms . ' bathroom' . ($t->bathrooms === 1 ? '' : 's') : null, $t->dogsSomewhere() ? 'Dogs welcome' : null])->filter()->implode(' · '); @endphp
      <article class="px-card">
        <a class="px-img" href="{{ $page($t) }}">@if ($t->photos)<img src="{{ $url($t->photos[0]) }}" alt="{{ $t->name }}" loading="lazy">@else<span class="shc-noimg"></span>@endif
          @if ($t->placeText())<span class="px-place">{{ $t->placeText() }}</span>@endif</a>
        <div class="px-body">
          <h2><a href="{{ $page($t) }}">{{ $t->name }}</a></h2>
          <p class="px-facts">{{ $facts }}</p>
          @if ($t->summary)<p class="px-sum">{{ $t->summary }}</p>@endif
          @if ($c['hit'])
            <div class="px-price"><span><b>{{ $m($c['hit']['total']) }}</b> · {{ $c['hit']['arrival']->format('D j M') }} – {{ $c['hit']['departure']->format('D j M') }}{{ $c['hit']['break'] ? ' · ' . $c['hit']['break'] : '' }}</span><a class="rp-reserve" href="{{ $book($t, $c['hit']) }}">Book</a></div>
          @elseif (! $arrival)
            @if ($t->breaks)<p class="px-breaks">Short breaks: {{ collect($t->breaks)->map(fn ($b) => ($b['name'] ?? '') !== '' ? $b['name'] : $b['nights'] . ' nights')->implode(' · ') }}</p>@elseif ($t->min_nights > 1)<p class="px-breaks">{{ $t->min_nights }} nights or more</p>@endif
            <div class="px-price"><span>From <b>{{ $m($c['from']) }}</b> a night</span><a class="px-link" href="{{ $page($t) }}">Dates &amp; prices</a></div>
          @endif
          @if ($c['alts'])
            <p class="px-altlab">{{ $c['hit'] ? 'Or nearby dates' : 'Not on those dates, but free' }}</p>
            <div class="px-alts">@foreach (collect($c['alts'])->sortBy(fn ($a) => $a['arrival']->format('Y-m-d'))->take(4) as $a)<a href="{{ $book($t, $a) }}">{{ $a['arrival']->format('D j M') }}<b>{{ $m($a['total']) }}</b></a>@endforeach</div>
          @endif
        </div>
      </article>
    @endforeach
  </div>
</div>
@endsection
@push('scripts')
@if ($embed)<script>(function () { function h() { if (window.parent !== window) { window.parent.postMessage({ booksuite: 'height', h: document.documentElement.scrollHeight }, '*'); } } addEventListener('load', h); new ResizeObserver(h).observe(document.body); })();</script>@endif
@if ($view === 'map')
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" integrity="sha384-NElt3Op+9NBMCYaef5HxeJmU4Xeard/Lku8ek6hoPTvYkQPh3zLIrJP7KiRocsxO" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
(function () {
  var el = document.getElementById('px-map'); if (!el || !window.L) { return; }
  var pins = JSON.parse(el.dataset.pins || '[]');
  var map = L.map(el, { scrollWheelZoom: false });
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
  var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var b = [];
  pins.forEach(function (p) {
    var mk = L.marker([p.lat, p.lng]).addTo(map);
    mk.bindPopup('<a class="px-pop" href="' + esc(p.url) + '">' + (p.pic ? '<img src="' + esc(p.pic) + '" alt="">' : '') + '<b>' + esc(p.name) + '</b><span>' + esc(p.price) + '</span></a>');
    b.push([p.lat, p.lng]);
  });
  if (b.length) { map.fitBounds(b, { padding: [40, 40], maxZoom: 13 }); } else { map.setView([54.5, -3], 6); }
})();
</script>
@endif
@endpush
