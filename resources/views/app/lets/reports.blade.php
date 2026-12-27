@extends('layouts.app')
@section('title', __('Holiday lets reports'))
@section('heading', __('Holiday lets'))
@php
  $r = $restaurant; $m = fn ($p) => \App\Support\Region::money((int) $p, $r);
  $q = ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
  $presets = ['This month' => [$today->startOfMonth(), $today->endOfMonth()], 'Last month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
    'This year' => [$today->startOfYear(), $today->endOfYear()], 'Next 3 months' => [$today, $today->addMonths(3)], 'Last 12 months' => [$today->subYear(), $today]];
  $tot = ['nights' => $rows->sum('nights'), 'revenue' => $rows->sum('revenue'), 'commission' => $rows->sum('commission'), 'owner' => $rows->sum('owner'), 'units' => max(1, $rows->sum(fn ($x) => max(1, $x['t']->units->where('active', true)->count())))];
@endphp
@section('content')
@include('app.lets.nav')
<form method="get" class="row" style="gap:8px;align-items:end;flex-wrap:wrap;margin-bottom:10px">
  <label class="field" style="margin:0"><span>{{ __('From') }}</span><input type="date" name="from" value="{{ $q['from'] }}"></label>
  <label class="field" style="margin:0"><span>{{ __('To') }}</span><input type="date" name="to" value="{{ $q['to'] }}"></label>
  <button class="btn btn-ghost">{{ __('Show') }}</button>
  <a class="btn btn-ghost" href="{{ route('app.lets.reports', [$r] + $q + ['csv' => 1]) }}">{{ __('Download CSV') }}</a>
</form>
<nav class="pills" style="margin-bottom:14px">@foreach ($presets as $l => [$a, $b])<a class="{{ $a->format('Y-m-d') === $q['from'] && $b->format('Y-m-d') === $q['to'] ? 'on' : '' }}" href="{{ route('app.lets.reports', [$r, 'from' => $a->format('Y-m-d'), 'to' => $b->format('Y-m-d')]) }}">{{ $l }}</a>@endforeach</nav>
<div class="lt-stats">
  <div class="card"><span>{{ __('Nights let') }}</span><b>{{ number_format($tot['nights']) }}</b></div>
  <div class="card"><span>{{ __('Occupancy') }}</span><b>{{ round($tot['nights'] / ($days * $tot['units']) * 100) }}%</b></div>
  <div class="card"><span>{{ __('Accommodation') }}</span><b>{{ $m($tot['revenue']) }}</b></div>
  <div class="card"><span>{{ __('Commission') }}</span><b>{{ $m($tot['commission']) }}</b></div>
  <div class="card"><span>{{ __('Owners’ share') }}</span><b>{{ $m($tot['owner']) }}</b></div>
</div>
<div class="card" style="padding:0;overflow:auto;margin-top:14px">
  <table class="table pm-table">
    <thead><tr><th>{{ __('Property') }}</th><th>{{ __('Owner') }}</th><th class="num">{{ __('Bookings') }}</th><th class="num">{{ __('Nights') }}</th><th>{{ __('Occupancy') }}</th><th class="num">{{ __('Accommodation') }}</th><th class="num">{{ __('A night') }}</th><th class="num">{{ __('Commission') }}</th><th class="num">{{ __('Owner share') }}</th><th class="num">{{ __('Balances to pay') }}</th><th class="num">{{ __('Deposits held') }}</th></tr></thead>
    <tbody>
      @foreach ($rows as $x)
        <tr><td><a href="{{ route('app.lets.year', [$r, 'property' => $x['t']->id, 'year' => $from->year]) }}">{{ $x['t']->name }}</a></td><td class="muted">{{ $x['t']->owner?->name ?? __('Yours') }}</td>
          <td class="num">{{ $x['bookings'] }}</td><td class="num">{{ $x['nights'] }}</td>
          <td><span class="lt-bar"><i style="width:{{ min(100, $x['occupancy']) }}%"></i></span> {{ $x['occupancy'] }}%</td>
          <td class="num">{{ $m($x['revenue']) }}</td><td class="num">{{ $x['adr'] ? $m($x['adr']) : '–' }}</td><td class="num">{{ $m($x['commission']) }}</td><td class="num">{{ $m($x['owner']) }}</td>
          <td class="num">{{ $x['balance'] ? $m($x['balance']) : '–' }}</td><td class="num">{{ $x['held'] ? $m($x['held']) : '–' }}</td></tr>
      @endforeach
    </tbody>
  </table>
</div>
<div class="card" style="padding:0;overflow:auto">
  <h2 style="padding:14px 16px 0;margin:0">{{ __('By owner') }}</h2>
  <table class="table pm-table">
    <thead><tr><th>{{ __('Owner') }}</th><th class="num">{{ __('Properties') }}</th><th class="num">{{ __('Nights') }}</th><th class="num">{{ __('Accommodation') }}</th><th class="num">{{ __('Commission') }}</th><th class="num">{{ __('Owner share') }}</th></tr></thead>
    <tbody>@foreach ($byOwner as $name => $x)<tr><td>{{ $name }}</td><td class="num">{{ $x['properties'] }}</td><td class="num">{{ $x['nights'] }}</td><td class="num">{{ $m($x['revenue']) }}</td><td class="num">{{ $m($x['commission']) }}</td><td class="num">{{ $m($x['owner']) }}</td></tr>@endforeach</tbody>
  </table>
</div>
<p class="muted" style="font-size:12.5px">{{ __('Counts the nights inside these dates, from confirmed and finished stays, with each stay’s price shared across its nights.') }}</p>
@endsection
