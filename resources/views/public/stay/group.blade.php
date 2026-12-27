@extends('layouts.bare')
@section('title', 'Stay with ' . $group->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php $money = fn ($p, $rest) => \App\Support\Region::money((int) $p, $rest); @endphp
<div class="bookpage">
  <div class="bookcard stays-card groupstay">
    <div class="bookcard-head"><h1>{{ $group->name }}</h1><p>{{ __('Find a room at any of our :v1 places to stay', ['v1' => ($props->count())]) }}</p></div>
    <div class="bookcard-body">
      <form method="get" class="staysearch">@if ($embed)<input type="hidden" name="embed" value="1">@endif
        <label class="field"><span>{{ __('Arriving') }}</span><input type="date" name="arrival" required min="{{ $today->format('Y-m-d') }}" value="{{ $arrival?->format('Y-m-d') }}"></label>
        <label class="field"><span>{{ __('Nights') }}</span><select name="nights">@for ($n = 1; $n <= 28; $n++)<option @selected($nights === $n)>{{ $n }}</option>@endfor</select></label>
        <label class="field"><span>{{ __('Adults') }}</span><select name="adults">@for ($n = 1; $n <= 12; $n++)<option @selected($adults === $n)>{{ $n }}</option>@endfor</select></label>
        <label class="field"><span>{{ __('Children') }}</span><select name="children">@for ($n = 0; $n <= 8; $n++)<option @selected($children === $n)>{{ $n }}</option>@endfor</select></label>
        <button class="btn btn-primary">{{ __('Search') }}</button>
        <div class="gfilters">
          @if ($towns->count() > 1)<label>{{ __('Where') }} <select name="town"><option value="">{{ __('Anywhere') }}</option>@foreach ($towns as $t)<option @selected($town === $t)>{{ $t }}</option>@endforeach</select></label>@endif
          <label>{{ __('Sort by') }} <select name="sort"><option value="price" @selected($sort === 'price')>{{ __('Lowest price') }}</option><option value="name" @selected($sort === 'name')>{{ __('Name') }}</option></select></label>
          <label>{{ __('Promo code') }} <input name="code" maxlength="30" value="{{ $code }}" style="text-transform:uppercase;width:120px"></label>
        </div>
      </form>

      @if ($results === null)
        <div class="gprops">@foreach ($props as $p)@php $ph = optional($p->stayTypes()->where('active', true)->get()->first(fn ($t) => $t->photos))->photos[0] ?? null; @endphp
          <div class="gprop">@if ($ph)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ph) }}" alt="">@endif<div><b>{{ $p->name }}</b><small class="muted">{{ $p->town }}</small><small>{{ __('From :v1 a night', ['v1' => ($money($p->stayTypes()->where('active', true)->min('price_pence'), $p))]) }}</small></div></div>
        @endforeach</div>
      @else
        <h2 class="stays-h">{{ __(':v1 to :v2 · :v3 :v4', ['v1' => ($arrival->format(\App\Support\Region::fmt('D j M'))), 'v2' => ($arrival->addDays($nights)->format(\App\Support\Region::fmt('D j M Y'))), 'v3' => ($adults + $children), 'v4' => ($adults + $children === 1 ? 'guest' : 'guests')]) }}</h2>
        @forelse ($results as $x)
          @php $p = $x['r']; @endphp
          <div class="gresult{{ $x['rooms']->isEmpty() ? ' full' : '' }}">
            <div class="gresult-head"><div><b>{{ $p->name }}</b><small class="muted">{{ collect([$p->town, $p->postcode])->filter()->implode(' · ') }}</small></div>
              @if ($x['rooms']->isEmpty())<span class="muted">{{ __('No rooms free for these dates') }}</span>@else<span>{{ __('From') }} <b>{{ $money($x['from'], $p) }}</b> {{ __('for :v1 :v2', ['v1' => ($nights), 'v2' => ($nights === 1 ? 'night' : 'nights')]) }}</span>@endif</div>
            @foreach ($x['rooms'] as $room)
              @php $t = $room['type']; $q = $room['quote']; $ph = ($t->photos ?? [])[0] ?? null; @endphp
              <a class="groom" href="{{ route('public.stay.show', [$p, $t, 'arrival' => $arrival->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children] + ($code ? ['code' => $code] : []) + ($embed ? ['embed' => 1] : [])) }}">
                @if ($ph)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ph) }}" alt="">@endif
                <span class="groom-in"><b>{{ $t->name }}</b><small>{{ __('Sleeps :v1:v2:v3:v4', ['v1' => ($t->sleeps), 'v2' => ($t->breakfast === 'included' ? ' · Breakfast included' : ''), 'v3' => ($t->pets ? ' · Dogs welcome' : ''), 'v4' => ($room['free'] <= 2 ? ' · only ' . $room['free'] . ' left' : '')]) }}</small></span>
                <span class="pkgprice">@if ($room['before'] > $q['total'])<s class="muted" style="font-weight:400">{{ $money($room['before'], $p) }}</s>@endif{{ $money($q['total'], $p) }}<small>{{ __('Choose →') }}</small></span>
              </a>
            @endforeach
          </div>
        @empty
          <p>{{ __('No properties match. Try “Anywhere”.') }}</p>
        @endforelse
      @endif
    </div>
  </div>
  <p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
@if ($embed)
<style>body { background: transparent !important; } .bookpage { padding-top: 0; }</style>
<script>(function () { function h() { if (window.parent !== window) { window.parent.postMessage({ booksuite: 'height', h: document.documentElement.scrollHeight }, '*'); } } window.addEventListener('load', h); new ResizeObserver(h).observe(document.body); })();</script>
@endif
@endsection
