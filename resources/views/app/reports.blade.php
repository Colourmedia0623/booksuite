@extends('layouts.app')
@section('title', __('Reports'))
@section('heading', __('Reports'))
@section('content')
@include('partials.reports-nav')
@php
  $bar = function ($rows, $key) {
      $max = max(1, collect($rows)->max($key));
      return fn ($v) => round($v / $max * 100);
  };
  $change = $stats['prevCovers'] ? round(($stats['covers'] - $stats['prevCovers']) / $stats['prevCovers'] * 100) : null;
@endphp
<div class="daybar">
  <span class="title">{{ $from->format(\App\Support\Region::fmt('j M')) }} – {{ $to->format(\App\Support\Region::fmt('j M Y')) }}</span>
  <span style="flex:1"></span>
  <nav class="tabs" aria-label="{{ __('Period') }}">
    @foreach ($ranges as $d => $label)<a class="{{ $days === $d ? 'on' : '' }}" href="{{ route('app.reports', [$restaurant, 'days' => $d]) }}">{{ $label }}</a>@endforeach
  </nav>
</div>
<div class="stats">
  <div class="stat stat-1"><b>{{ $stats['covers'] }}</b><span>{{ __('Covers') }} @if ($change !== null){{ __('(:v1:v2% on the period before)', ['v1' => ($change >= 0 ? '+' : ''), 'v2' => ($change)]) }}@endif</span></div>
  <div class="stat stat-2"><b>{{ $stats['bookings'] }}</b><span>{{ __('Bookings · :v1 online', ['v1' => ($stats['online'])]) }}</span></div>
  <div class="stat stat-3"><b>{{ $stats['noShowRate'] }}%</b><span>{{ __('No-shows (:v1) · :v2 cancelled', ['v1' => ($stats['noShows']), 'v2' => ($stats['cancelled'])]) }}</span></div>
  <div class="stat stat-4"><b>{{ $stats['avgParty'] }}</b><span>{{ __('Average party size') }}</span></div>
</div>
<div class="grid-2" style="gap:18px;align-items:start">
  <div class="card">
    <h2>{{ __('Busiest days') }}</h2>
    @php $w = $bar($weekdays, 'covers'); @endphp
    @foreach ($weekdays as $d)
      <div class="rbar"><span>{{ $d['label'] }}</span><i style="width: {{ $w($d['covers']) }}%"></i><b>{{ $d['covers'] }}</b></div>
    @endforeach
  </div>
  <div class="card">
    <h2>{{ __('Busiest times') }}</h2>
    @if (! $hours)<p class="muted">{{ __('No bookings in this period.') }}</p>@endif
    @php $hb = $bar($hours, 'covers'); @endphp
    @foreach ($hours as $h)
      <div class="rbar"><span>{{ $h['label'] }}</span><i style="width: {{ $hb($h['covers']) }}%"></i><b>{{ $h['covers'] }}</b></div>
    @endforeach
  </div>
  <div class="card">
    <h2>{{ __('Where bookings come from') }}</h2>
    @if (! $sources)<p class="muted">{{ __('No bookings in this period.') }}</p>@endif
    @php $sb = $bar($sources, 'n'); @endphp
    @foreach ($sources as $s)
      <div class="rbar"><span>{{ $s['label'] }}</span><i style="width: {{ $sb($s['n']) }}%"></i><b>{{ $s['n'] }}</b></div>
    @endforeach
  </div>
  <div class="card">
    <h2>{{ __('Party sizes') }}</h2>
    @php $pmax = max(1, $parties->max() ?? 1); @endphp
    @foreach ($parties as $size => $n)
      <div class="rbar"><span>{{ $size }} {{ $size == 1 ? 'person' : 'people' }}</span><i style="width: {{ round($n / $pmax * 100) }}%"></i><b>{{ $n }}</b></div>
    @endforeach
    @if ($stats['deposits'])<p style="margin-top:14px">{{ __('Deposits taken:') }} <b>{{ \App\Models\Booking::money($stats['deposits']) }}</b></p>@endif
  </div>
</div>
@endsection
