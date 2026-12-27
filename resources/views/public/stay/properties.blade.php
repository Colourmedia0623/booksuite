@extends('layouts.bare')
@section('title', 'Find a place to stay · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>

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
    <label class="px-f"><span>{{ __('Arriving') }}</span><input type="date" name="arrival" value="{{ $arrival?->format('Y-m-d') }}" min="{{ $today }}" max="{{ $last }}"></label>
    <label class="px-f"><span>{{ __('For') }}</span><select name="nights">@foreach ([2, 3, 4, 5, 7, 10, 14] as $n)<option value="{{ $n }}" @selected($nights === $n)>{{ __(':v1 nights', ['v1' => ($n)]) }}</option>@endforeach</select></label>
    <label class="px-f"><span>{{ __('Dates') }}</span><select name="flex"><option value="0" @selected(! $flex)>{{ __('Exact') }}</option>@foreach ([1, 2, 3] as $n)<option value="{{ $n }}" @selected($flex === $n)>± {{ $n }} {{ $n > 1 ? 'days' : 'day' }}</option>@endforeach</select></label>
    <label class="px-f"><span>{{ __('Adults') }}</span><select name="adults">@for ($i = 1; $i <= 16; $i++)<option @selected($adults === $i)>{{ $i }}</option>@endfor</select></label>
    <label class="px-f"><span>{{ __('Children') }}</span><select name="children">@for ($i = 0; $i <= 10; $i++)<option @selected($children === $i)>{{ $i }}</option>@endfor</select></label>
    <label class="px-f"><span>{{ __('Dogs') }}</span><select name="dogs">@for ($i = 0; $i <= 3; $i++)<option value="{{ $i }}" @selected($f['dogs'] === $i)>{{ $i ?: __('None') }}</option>@endfor</select></label>
    <button class="rp-reserve px-go">{{ __('Search') }}</button>

    <details class="px-more" @if ($f['bedrooms'] || $f['area'] !== '' || $f['features'] || $f['kind'] !== '') open @endif>
      <summary>{{ __('More filters:v1', ['v1' => (($n = count($f['features']) + ($f['bedrooms'] ? 1 : 0) + ($f['area'] !== '' ? 1 : 0) + ($f['kind'] !== '' ? 1 : 0)) ? ' (' . $n . ')' : '')]) }}</summary>
      <div class="px-morein">
        <label class="px-f"><span>{{ __('Bedrooms') }}</span><select name="bedrooms"><option value="0">{{ __('Any') }}</option>@for ($i = 1; $i <= 6; $i++)<option value="{{ $i }}" @selected($f['bedrooms'] === $i)>{{ $i }}+</option>@endfor</select></label>
        @if ($areas->count() > 1)<label class="px-f"><span>{{ __('Area') }}</span><select name="area"><option value="">{{ __('Anywhere') }}</option>@foreach ($areas as $a)<option @selected($f['area'] === $a)>{{ $a }}</option>@endforeach</select></label>@endif
        @if ($kinds->count() > 1)<label class="px-f"><span>{{ __('Type') }}</span><select name="kind"><option value="">{{ __('Any') }}</option>@foreach ($kinds as $k)<option value="{{ $k }}" @selected($f['kind'] === $k)>{{ \App\Models\StayType::GROUPS[$k] ?? $k }}</option>@endforeach</select></label>@endif
        <label class="px-f"><span>{{ __('Sort') }}</span><select name="sort">@foreach (['recommended' => 'Recommended', 'price' => 'Price', 'sleeps' => 'Most guests', 'name' => 'Name'] as $k => $v)<option value="{{ $k }}" @selected($f['sort'] === $k)>{{ $v }}</option>@endforeach</select></label>
        <div class="px-feats">
          @foreach (\App\Models\StayType::FACILITY_GROUPS as $g => $list)
            @foreach ($list as $k => $v)@if ($used->contains($k))<label class="px-chip"><input type="checkbox" name="features[]" value="{{ $k }}" @checked(in_array($k, $f['features'], true))><span>{{ $v }}</span></label>@endif @endforeach
          @endforeach
        </div>
      </div>
    </details>
  </form>

  <div class="px-head">
    <h1>{{ __(':v1 :v2 to stay:v3', ['v1' => ($cards->count()), 'v2' => ($cards->count() === 1 ? 'place' : 'places'), 'v3' => ($arrival ? ' · ' . $arrival->format('D j M') . ($flex ? ' ± ' . $flex : '') . ', ' . $nights . ' nights' : '')]) }}</h1>
    <nav class="px-views"><a class="{{ $view === 'list' ? 'on' : '' }}" href="{{ $with(['view' => null]) }}">{{ __('List') }}</a><a class="{{ $view === 'map' ? 'on' : '' }}" href="{{ $with(['view' => 'map']) }}">{{ __('Map') }}</a></nav>
  </div>

  @if (! $open)
    <p class="px-empty">{{ __('Booking online isn’t available just now.') }}@if ($r->phone) {{ __('Please call :v1.', ['v1' => ($r->phone)]) }}@endif</p>
  @elseif ($cards->isEmpty())
    <p class="px-empty">{{ __('Nothing matches.') }}@if ($arrival) {{ __('Try other dates, flexible dates or a different length of stay.') }}@else {{ __('Try fewer filters.') }}@endif</p>
  @endif

  @if ($view === 'map')
    @php $pins = $cards->filter(fn ($c) => $c['type']->lat && $c['type']->lng)->map(fn ($c) => ['lat' => $c['type']->lat, 'lng' => $c['type']->lng, 'name' => $c['type']->name, 'url' => $c['hit'] ? $book($c['type'], $c['hit']) : $page($c['type']),
      'price' => $c['hit'] ? $m($c['hit']['total']) : __('From ') . $m($c['from']) . __(' a night'), 'pic' => ($c['type']->photos[0] ?? null) ? $url($c['type']->photos[0]) : null])->values(); @endphp
    <div class="px-map" id="px-map" data-pins='@json($pins)'></div>
    @if ($pins->count() < $cards->count())<p class="muted" style="text-align:center;font-size:13px">{{ __(':v1 :v2 not on the map yet.', ['v1' => ($cards->count() - $pins->count()), 'v2' => ($cards->count() - $pins->count() === 1 ? 'place' : 'places')]) }}</p>@endif
  @endif

  <div class="px-grid">
    @foreach ($cards as $c)
      @php $t = $c['type']; $facts = collect([__('Sleeps ') . $t->sleeps, $t->bedrooms ? $t->bedrooms . __(' bedroom') . ($t->bedrooms === 1 ? '' : 's') : null, $t->bathrooms ? $t->bathrooms . __(' bathroom') . ($t->bathrooms === 1 ? '' : 's') : null, $t->dogsSomewhere() ? __('Dogs welcome') : null])->filter()->implode(' · '); @endphp
      <article class="px-card">
        <a class="px-img" href="{{ $page($t) }}">@if ($t->photos)<img src="{{ $url($t->photos[0]) }}" alt="{{ $t->name }}" loading="lazy">@else<span class="shc-noimg"></span>@endif
          @if ($t->placeText())<span class="px-place">{{ $t->placeText() }}</span>@endif</a>
        <div class="px-body">
          <h2><a href="{{ $page($t) }}">{{ $t->name }}</a></h2>
          <p class="px-facts">{{ $facts }}</p>
          @if ($t->summary)<p class="px-sum">{{ $t->summary }}</p>@endif
          @if ($c['hit'])
            <div class="px-price"><span><b>{{ $m($c['hit']['total']) }}</b> · {{ $c['hit']['arrival']->format('D j M') }} – {{ $c['hit']['departure']->format('D j M') }}{{ $c['hit']['break'] ? ' · ' . $c['hit']['break'] : '' }}</span><a class="rp-reserve" href="{{ $book($t, $c['hit']) }}">{{ __('Book') }}</a></div>
          @elseif (! $arrival)
            @if ($t->breaks)<p class="px-breaks">{{ __('Short breaks: :v1', ['v1' => (collect($t->breaks)->map(fn ($b) => ($b['name'] ?? '') !== '' ? $b['name'] : $b['nights'] . ' nights')->implode(' · '))]) }}</p>@elseif ($t->min_nights > 1)<p class="px-breaks">{{ __(':v1 nights or more', ['v1' => ($t->min_nights)]) }}</p>@endif
            <div class="px-price"><span>{{ __('From') }} <b>{{ $m($c['from']) }}</b> {{ __('a night') }}</span><a class="px-link" href="{{ $page($t) }}">{{ __('Dates & prices') }}</a></div>
          @endif
          @if ($c['alts'])
            <p class="px-altlab">{{ $c['hit'] ? __('Or nearby dates') : __('Not on those dates, but free') }}</p>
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
<script src="{{ asset('assets/bsmap.js') }}?v={{ @filemtime(public_path('assets/bsmap.js')) }}"></script>
<script>(function () { var el = document.getElementById('px-map'); if (el && window.BSMap) { BSMap(el, JSON.parse(el.dataset.pins || '[]')); } })();</script>
@endif
@endpush
