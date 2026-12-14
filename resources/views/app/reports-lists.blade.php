@extends('layouts.app')
@section('title', 'Printable lists')
@section('heading', 'Reports')
@php $r = $restaurant; $d = $day->format('Y-m-d'); @endphp
@section('content')
@include('partials.reports-nav')
<form class="card row" method="get" style="gap:10px;align-items:flex-end">
  <label class="field" style="margin:0"><span>Day</span><input type="date" name="day" value="{{ $d }}"></label>
  <button class="btn btn-ghost">Change day</button>
  <span class="muted" style="margin-left:6px">Each list opens ready to print, for {{ $day->format(\App\Support\Region::fmt('l j F')) }}.</span>
</form>
<div class="list-cards">
  <a class="card" href="{{ route('app.diary.print', [$r, 'day' => $d]) }}" target="_blank"><b>Table bookings</b><span class="muted">Who’s coming, party sizes, tables and notes</span></a>
  @if ($r->allows('stays'))
    <a class="card" href="{{ route('app.stays.print', [$r, 'day' => $d, 'list' => 'arrivals']) }}" target="_blank"><b>Arrivals</b><span class="muted">Guests, rooms, nights, times, what’s owed and requests</span></a>
    <a class="card" href="{{ route('app.stays.print', [$r, 'day' => $d, 'list' => 'departures']) }}" target="_blank"><b>Departures</b><span class="muted">Who’s leaving and their bills</span></a>
    <a class="card" href="{{ route('app.stays.print', [$r, 'day' => $d, 'list' => 'inhouse']) }}" target="_blank"><b>Who’s staying</b><span class="muted">Every room in use tonight, for the night porter or a fire list</span></a>
    <a class="card" href="{{ route('app.stays.print', [$r, 'day' => $d, 'list' => 'housekeeping']) }}" target="_blank"><b>Housekeeping</b><span class="muted">Every room: departure clean, stayover or ready for arrival</span></a>
  @endif
  @if ($r->allows('leisure'))
    @foreach (\App\Support\Leisure::enabled($r) as $k)@php $AA = \App\Support\Leisure::area($r, $k); @endphp
    <a class="card" href="{{ route('app.spa.print', [$r, 'day' => $d, 'area' => $k]) }}" target="_blank"><b>{{ $AA['name'] }} day</b><span class="muted">Who’s coming, {{ $AA['many'] }}, {{ strtolower($AA['staff']) }}, where and health notes</span></a>
    <a class="card" href="{{ route('app.spa.print', [$r, 'day' => $d, 'by' => 'staff', 'area' => $k]) }}" target="_blank"><b>{{ $AA['name'] }}: {{ strtolower($AA['staff']) }}’ sheets</b><span class="muted">A page each with their day</span></a>
    @endforeach
  @endif
</div>
@endsection
