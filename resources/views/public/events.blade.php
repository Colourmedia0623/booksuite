@extends('layouts.bare')
@section('title', 'Events · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php
  // The same look as booking and group enquiries: the venue's photo filling the left, the events on the right.
  $photo = \App\Support\DesignKit::photoUrl($r) ?: $r->diningPhotoUrl();
@endphp
@include('public.partials.venue-head')
<div class="bm bm-full">
  <div class="bm-split">
    @php $first = $events->first(fn ($x) => $x->photoUrl())?->photoUrl(); @endphp
    <div class="sh-hero bm-hero">@if ($photo || $first)<img src="{{ $first ?: $photo }}" alt="{{ $r->name }}" data-evhero>@else<span class="shc-noimg"></span>@endif</div>
    <div class="bm-side">
      <h1 class="bm-big">{{ __('What’s on.') }} <span>{{ __('Supper clubs, tastings and evenings worth booking ahead.') }}</span></h1>
      @if ($events->isNotEmpty())
        @foreach ($events->groupBy(fn ($e) => $e->starts_at->format('Y-m')) as $month => $list)
          <section class="bm-card">
            <p class="bm-q"><b>{{ \Carbon\Carbon::parse($month . '-01')->format('F Y') }}</b></p>
            @foreach ($list as $e)
              @php $left = $e->left(); @endphp
              <a class="dine-pick ev-pick{{ $left ? '' : ' ev-full' }}" href="{{ route('public.event', [$r, $e]) }}" data-pic="{{ $e->photoUrl() ?: $photo }}">
                <span class="ev-date"><b>{{ $e->starts_at->format('j') }}</b><small>{{ $e->starts_at->format('D') }}</small></span>
                <span><b>{{ $e->title }}</b><small>{{ $e->starts_at->format('g:ia') }} · {{ $e->price() }}{{ $left && $left <= 10 ? ' · ' . $left . ($left === 1 ? ' place' : ' places') . ' left' : '' }}</small></span>
                <span class="lz-price">{{ $left ? __('Book') : __('Full') }}</span>
              </a>
            @endforeach
          </section>
        @endforeach
      @else
        <section class="bm-card">
          <p class="bm-q"><b>{{ __('Nothing coming up just now.') }}</b> <span>{{ __('New events are added through the year.') }}</span></p>
          <p style="margin:0"><a class="rp-reserve" style="display:inline-block;width:auto;padding:12px 26px;text-decoration:none" href="{{ $r->publicUrl() }}">{{ __('Book a table') }}</a></p>
        </section>
      @endif
      <p style="margin:0 0 12px"><a href="{{ $r->publicUrl() }}">{{ __('← Book a table') }}</a></p>
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
<style>
.ev-pick { align-items: center; gap: 14px; }
.ev-pick > span:nth-child(2) { flex: 1; min-width: 0; }
.ev-date { display: flex; flex-direction: column; align-items: center; justify-content: center; width: 52px; min-width: 52px; height: 52px; border-radius: 12px; background: var(--brand-soft, #eef0e8); line-height: 1.1; }
.ev-date b { font-size: 20px; }
.ev-date small { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
.ev-full { opacity: .6; }
[data-evhero] { transition: opacity .25s; }
.ev-pick.on { border-color: var(--brand); }
</style>
<script>
(function () {
  // Each event shows its own picture on the left as you point at it (or tab to it).
  var hero = document.querySelector('[data-evhero]'); if (!hero) { return; }
  var cache = {};
  function show(a) {
    var src = a.getAttribute('data-pic'); if (!src || hero.getAttribute('src') === src) { return; }
    document.querySelectorAll('.ev-pick').forEach(function (x) { x.classList.toggle('on', x === a); });
    if (!cache[src]) { cache[src] = new Image(); cache[src].src = src; }
    hero.style.opacity = 0;
    setTimeout(function () { hero.src = src; hero.onload = function () { hero.style.opacity = 1; }; if (hero.complete) { hero.style.opacity = 1; } }, 150);
  }
  document.querySelectorAll('.ev-pick').forEach(function (a) {
    a.addEventListener('mouseenter', function () { show(a); });
    a.addEventListener('focus', function () { show(a); });
    var p = a.getAttribute('data-pic'); if (p && !cache[p]) { cache[p] = new Image(); cache[p].src = p; }
  });
})();
</script>
@endsection
