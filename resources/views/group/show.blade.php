@extends('group.layout')
@section('group')
@php $m = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
<form class="row gday" method="get">
  <a class="btn btn-ghost btn-sm" href="{{ route('group.show', [$group, 'day' => $day->subDay()->format('Y-m-d')]) }}" aria-label="Previous day">‹</a>
  <h2 style="margin:0">{{ $day->format('l j F') }}</h2>
  <a class="btn btn-ghost btn-sm" href="{{ route('group.show', [$group, 'day' => $day->addDay()->format('Y-m-d')]) }}" aria-label="Next day">›</a>
  <input type="date" name="day" value="{{ $day->format('Y-m-d') }}" onchange="this.form.submit()">
</form>
<div class="stats">
  <div class="stat stat-1"><b>{{ $rows->count() }}</b><span>Restaurants</span></div>
  <div class="stat stat-2"><b>{{ $totals['covers'] }}</b><span>Covers booked</span></div>
  <div class="stat stat-3"><b>{{ $m($totals['total']) }}</b><span>Takings (till and orders)</span></div>
  <div class="stat stat-4"><b>{{ $totals['bookings'] }}</b><span>Bookings</span></div>
</div>
@include('group.table', ['today' => $day->format('Y-m-d') === now('Europe/London')->format('Y-m-d')])
<p class="muted" style="font-size:13px">Click a restaurant to open it. Takings are payments on its tills plus online and kiosk orders that day.</p>
@endsection
