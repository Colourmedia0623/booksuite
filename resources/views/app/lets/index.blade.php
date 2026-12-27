@extends('layouts.app')
@section('title', __('Holiday lets'))
@section('heading', __('Holiday lets'))
@php
  $r = $restaurant;
  $m = fn ($p) => preg_replace('/\.00$/', '', \App\Support\Region::money((int) $p, $r));
  $url = fn ($p) => \Illuminate\Support\Facades\Storage::disk('public')->url($p);
@endphp
@section('content')
@include('app.lets.nav')
<div class="lt-stats">
  <div class="card"><span>{{ __('Arriving in the next 7 days') }}</span><b>{{ $stats['arriving'] }}</b></div>
  <div class="card"><span>{{ __('Bookings ahead') }}</span><b>{{ $stats['ahead'] }}</b></div>
  <div class="card"><span>{{ __('Lettings ending in :v1', ['v1' => ($today->format('F'))]) }}</span><b>{{ $m($stats['month']) }}</b></div>
  <div class="card"><span>{{ __('Commission in :v1', ['v1' => ($today->format('F'))]) }}</span><b>{{ $m($stats['commission']) }}</b></div>
</div>

<div class="row" style="justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin:18px 0 10px">
  <h2 style="margin:0">{{ __('Properties') }} <small class="muted" style="font-weight:400">{{ $props->count() }}</small></h2>
  <div class="row" style="gap:8px">
    <a class="btn btn-ghost btn-sm" href="{{ route('public.properties', $r) }}" target="_blank" rel="noopener">{{ __('Property search page') }}</a>
    <a class="btn btn-primary btn-sm" href="{{ route('app.stays.type.new', [$r, 'kind' => 'cottage']) }}">{{ __('Add a property') }}</a>
  </div>
</div>
@if ($props->isEmpty())
  <div class="card"><p class="muted" style="margin:0">{{ __('No properties yet. Add your first: its photos, rooms, facilities, short breaks and prices.') }}</p></div>
@endif
<div class="lt-grid">
  @foreach ($props as $t)
    @php $n = $next->get($t->id); @endphp
    <article class="card lt-card">
      <a class="lt-img" href="{{ route('app.stays.type.edit', [$r, $t]) }}">@if ($t->photos)<img src="{{ $url($t->photos[0]) }}" alt="" loading="lazy">@endif
        @if (in_array($t->id, $now, true))<span class="lt-tag on">{{ __('Guests in') }}</span>@elseif (! $t->active)<span class="lt-tag">{{ __('Hidden') }}</span>@endif</a>
      <div class="lt-body">
        <h3><a href="{{ route('app.stays.type.edit', [$r, $t]) }}">{{ $t->name }}</a></h3>
        <p class="muted">{{ collect([$t->placeText(), 'sleeps ' . $t->sleeps, $t->bedrooms ? $t->bedrooms . ' bed' : null, $t->dogsSomewhere() ? 'dogs' : null])->filter()->implode(' · ') }}</p>
        <p class="lt-line">{{ $t->owner ? $t->owner->name . ' · ' . rtrim(rtrim(number_format($t->commission(), 2), '0'), '.') . '%' : __('Your own') }}</p>
        <p class="lt-line">{{ __('From :v1 a night:v2', ['v1' => ($m(min($t->price_pence, $t->weekend_pence ?: $t->price_pence))), 'v2' => ($t->breaks ? ' · ' . collect($t->breaks)->pluck('name')->filter()->implode(', ') : '')]) }}</p>
        <p class="lt-line">{{ $n ? 'Next: ' . $n->arrival->format('D j M') . ' · ' . (int) $n->arrival->diffInDays($n->departure) . ' nights' : __('No bookings ahead') }}</p>
        <div class="row lt-acts">
          <a class="btn btn-ghost btn-sm" href="{{ route('app.stays.type.edit', [$r, $t]) }}">{{ __('Settings') }}</a>
          <a class="btn btn-ghost btn-sm" href="{{ route('app.lets.ratecal', [$r, $t]) }}">{{ __('Rates calendar') }}</a>
          <a class="btn btn-ghost btn-sm" href="{{ route('public.stay.room', [$r, $t]) }}" target="_blank" rel="noopener">{{ __('Page') }}</a>
        </div>
      </div>
    </article>
  @endforeach
</div>
@endsection
