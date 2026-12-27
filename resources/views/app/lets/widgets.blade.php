@extends('layouts.app')
@section('title', __('Website & widgets'))
@section('heading', __('Website & widgets'))
@php
  $r = $restaurant;
  $js = route('widget.js');
  $snip = fn ($html) => $html . "\n" . '<script src="' . $js . '" async></script>';
@endphp
@section('content')
@include('app.lets.nav')
<div class="card">
  <h2>{{ __('Your booking pages') }}</h2>
  <p class="muted" style="margin-top:0">{{ __('Hosted by us, with your name, logo and colours. Link to them from your website, emails and social media.') }}</p>
  @foreach ([['Places to stay, with search and filters', route('public.properties', $r)], ['Rooms list', route('public.stay.search', $r)]] as [$l, $u])
    <p class="wg-lab">{{ $l }}</p>
    <div class="copyline"><input readonly value="{{ $u }}" onclick="this.select()" aria-label="{{ $l }}"><button type="button" class="btn btn-ghost btn-sm" onclick="var i=this.previousElementSibling;i.select();navigator.clipboard&&navigator.clipboard.writeText(i.value);this.textContent='Copied'">{{ __('Copy') }}</button><a class="btn btn-ghost btn-sm" href="{{ $u }}" target="_blank" rel="noopener">{{ __('Open') }}</a></div>
  @endforeach
  <details style="margin-top:10px"><summary class="muted" style="cursor:pointer">{{ __('Each property’s own page (:v1)', ['v1' => ($types->count())]) }}</summary>
    @foreach ($types as $t)
      <p class="wg-lab">{{ $t->name }} <small class="muted">{{ __('· number :v1', ['v1' => ($t->id)]) }}</small></p>
      <div class="copyline"><input readonly value="{{ route('public.stay.room', [$r, $t]) }}" onclick="this.select()" aria-label="{{ $t->name }} page"><button type="button" class="btn btn-ghost btn-sm" onclick="var i=this.previousElementSibling;i.select();navigator.clipboard&&navigator.clipboard.writeText(i.value);this.textContent='Copied'">{{ __('Copy') }}</button></div>
    @endforeach
  </details>
</div>

<div class="card">
  <h2>{{ __('Widgets for your website') }}</h2>
  <p class="muted" style="margin-top:0">{{ __('Paste one of these where you want it on your page. They fit their space and work on phones. The script line is only needed once a page.') }}</p>

  <h3 class="wg-h">{{ __('Search box') }}</h3>
  <p class="muted wg-p">{{ __('Dates, nights, guests and dogs. Search opens the results on your booking page, or on a page of your own site that has the property list widget (put its address in') }} <code>data-target</code>).</p>
  <textarea class="wg-code" readonly rows="3" onclick="this.select()">{{ $snip('<div data-booksuite-search="' . $r->slug . '" data-colour="' . ($r->brand_colour ?: '#2f5d50') . '"></div>') }}</textarea>
  <textarea class="wg-code" readonly rows="3" onclick="this.select()">{{ $snip('<div data-booksuite-search="' . $r->slug . '" data-target="https://your-site.co.uk/cottages"></div>') }}</textarea>

  <h3 class="wg-h">{{ __('Property list') }}</h3>
  <p class="muted wg-p">{{ __('Every property with search, filters, prices and a map, inside your page. It picks up a search from your page’s address (from the search box). Show only some with') }} <code>data-filters</code>{{ __(', for example an area or dogs.') }}</p>
  <textarea class="wg-code" readonly rows="3" onclick="this.select()">{{ $snip('<div data-booksuite-properties="' . $r->slug . '"></div>') }}</textarea>
  @if ($areas->count())<textarea class="wg-code" readonly rows="3" onclick="this.select()">{{ $snip('<div data-booksuite-properties="' . $r->slug . '" data-filters="area=' . rawurlencode($areas->first()) . '&dogs=1"></div>') }}</textarea>@endif

  <h3 class="wg-h">{{ __('One property’s calendar') }}</h3>
  <p class="muted wg-p">{{ __('For a property’s page on your own site: the prices calendar, guests and a Book button. Change the number for each property.') }}</p>
  @php $first = $types->first(); @endphp
  <textarea class="wg-code" readonly rows="3" onclick="this.select()">{{ $snip('<div data-booksuite-calendar="' . $r->slug . '" data-property="' . ($first?->id ?? 'NUMBER') . '"></div>') }}</textarea>
  @if ($types->count() > 1)<p class="muted" style="font-size:12.5px">{{ __('Numbers:') }} @foreach ($types as $t){{ $t->name }} {{ $t->id }}@if (! $loop->last) · @endif @endforeach</p>@endif

  <h3 class="wg-h">{{ __('Book button') }}</h3>
  <p class="muted wg-p">{{ __('A button that opens the rooms booking in a pop-up.') }}</p>
  <textarea class="wg-code" readonly rows="3" onclick="this.select()">{{ $snip('<a href="' . route('public.stay.search', $r) . '" data-booksuite-stay-button="' . $r->slug . '">Book your stay</a>') }}</textarea>
</div>
@endsection
