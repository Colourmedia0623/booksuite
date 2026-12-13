@extends('group.layout')
@section('group')
<form class="card row greport" method="get" style="gap:12px;align-items:flex-end;flex-wrap:wrap">
  <label class="field" style="margin:0"><span>From</span><input type="date" name="from" value="{{ $from->format('Y-m-d') }}"></label>
  <label class="field" style="margin:0"><span>To</span><input type="date" name="to" value="{{ $to->format('Y-m-d') }}"></label>
  <button class="btn btn-primary">Show</button>
  <button class="btn btn-ghost" name="csv" value="1">Download CSV</button>
  <span class="muted" style="font-size:13px">Quick:
    <a href="{{ route('group.reports', [$group, 'from' => now('Europe/London')->subDays(6)->format('Y-m-d'), 'to' => now('Europe/London')->format('Y-m-d')]) }}">last 7 days</a> ·
    <a href="{{ route('group.reports', [$group, 'from' => now('Europe/London')->startOfMonth()->format('Y-m-d'), 'to' => now('Europe/London')->format('Y-m-d')]) }}">this month</a> ·
    <a href="{{ route('group.reports', [$group, 'from' => now('Europe/London')->subMonthNoOverflow()->startOfMonth()->format('Y-m-d'), 'to' => now('Europe/London')->subMonthNoOverflow()->endOfMonth()->format('Y-m-d')]) }}">last month</a>
  </span>
</form>
<h2 style="margin:18px 0 10px">{{ $from->format(\App\Support\Region::fmt('j M Y')) }} to {{ $to->format(\App\Support\Region::fmt('j M Y')) }}</h2>
@include('group.table', ['today' => false])
@php $best = $rows->sortByDesc('total')->first(); @endphp
@if ($best && $best['total'] > 0)<p class="muted" style="font-size:13.5px">Highest takings: <b>{{ $best['r']->name }}</b>. For a site’s full detail (VAT, best sellers, cash-ups), open its Reports and Tills pages.</p>@endif
@endsection
