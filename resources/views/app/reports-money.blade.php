@extends('layouts.app')
@section('title', __('Money'))
@section('heading', __('Reports'))
@php
  $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r);
  $fmt = \App\Support\Region::fmt('j M Y');
  $maxDept = max(1, max($m['dept'] ?: [0]));
  $maxPay = max(1, max($m['byMethod'] ?: [0]));
@endphp
@section('actions')<a class="btn btn-ghost" href="{{ request()->fullUrlWithQuery(['csv' => 1]) }}">{{ __('Download CSV') }}</a> <button class="btn btn-ghost" type="button" onclick="window.print()">{{ __('Print') }}</button>@endsection
@section('content')
@include('partials.reports-nav')
<div class="card row money-range" style="gap:10px;align-items:flex-end;flex-wrap:wrap">
  <nav class="tabs" style="margin:0">@foreach (\App\Http\Controllers\App\ReportsController::PERIODS as $k => $l)<a class="{{ $range === $k ? 'on' : '' }}" href="{{ route('app.reports.money', [$r, 'range' => $k]) }}">{{ $l }}</a>@endforeach</nav>
  <form class="row" style="gap:8px;align-items:flex-end" method="get">
    <label class="field" style="margin:0"><span>{{ __('From') }}</span><input type="date" name="from" value="{{ $from->format('Y-m-d') }}"></label>
    <label class="field" style="margin:0"><span>{{ __('To') }}</span><input type="date" name="to" value="{{ $to->format('Y-m-d') }}"></label>
    <button class="btn btn-ghost">{{ __('Show') }}</button>
  </form>
</div>
<h2 style="margin:16px 0 8px">{{ $from->format($fmt) }}{{ $from->ne($to) ? ' – ' . $to->format($fmt) : '' }}</h2>
<div class="stats">
  <div class="stat stat-1"><b>{{ $mo($m['sales']) }}</b><span>{{ __('Sales (incl. VAT)') }}</span></div>
  <div class="stat stat-2"><b>{{ $mo($m['moneyIn']) }}</b><span>{{ __('Money taken') }}</span></div>
  <div class="stat stat-3"><b>{{ $mo($m['tips']) }}</b><span>{{ __('Tips (kept separate)') }}</span></div>
  <div class="stat stat-4"><b>{{ $mo(array_sum($m['owed'])) }}</b><span>{{ __('Still owed to you') }}</span></div>
</div>
<div class="grid-2" style="gap:18px;align-items:start">
  <div class="card">
    <h2>{{ __('Sales by department') }}</h2>
    @forelse ($m['dept'] as $d => $p)
      <div class="rbar wide"><span>{{ $d }}</span><i style="width: {{ round($p / $maxDept * 100) }}%"></i><b>{{ $mo($p) }}</b></div>
    @empty<p class="muted">{{ __('No sales in this period.') }}</p>@endforelse
    @if ($m['dept'])<div class="kv" style="margin-top:10px;border-top:1px solid var(--line);padding-top:8px"><b>{{ __('Total sales') }}</b><b>{{ $mo($m['sales']) }}</b></div>@endif
    <p class="muted" style="font-size:12.5px;margin-top:10px">{{ __('Till sales are counted when the bill is paid, rooms by the nights stayed in the period, and spa by the treatments done. Discounts are already taken off.') }}</p>
  </div>
  <div class="card">
    <h2>{{ __('Money taken, by how it was paid') }}</h2>
    @forelse ($m['byMethod'] as $k => $p)
      <div class="rbar wide"><span>{{ $k }}</span><i style="width: {{ round(max(0, $p) / $maxPay * 100) }}%"></i><b>{{ $mo($p) }}</b></div>
    @empty<p class="muted">{{ __('Nothing taken in this period.') }}</p>@endforelse
    @if ($m['redeemed'])<p class="muted" style="font-size:12.5px">{{ __('Gift vouchers redeemed aren’t new money: they were paid for when the voucher was bought.') }}</p>@endif
    @foreach ($m['takings'] as $src => $rows)
      <details style="margin-top:8px"><summary><b>{{ $src }}</b> <span class="muted">{{ $mo(array_sum($rows)) }}</span></summary>
        @foreach ($rows as $k => $p)<div class="kv"><span>{{ $k }}</span><span>{{ $mo($p) }}</span></div>@endforeach
      </details>
    @endforeach
    @if ($m['toRooms'])<p class="muted" style="font-size:12.5px;margin-top:10px">{{ __(':v1 of till bills went onto room bills, to be paid at check-out.', ['v1' => ($mo($m['toRooms']))]) }}</p>@endif
  </div>
  <div class="card">
    <h2>{{ __(':v1 on till sales', ['v1' => (\App\Support\Region::of($r)['tax'])]) }}</h2>
    @if ($m['vat'])
      <table class="dtable"><thead><tr><th>{{ __('Rate') }}</th><th>{{ __('Sales incl. :v1', ['v1' => (\App\Support\Region::of($r)['tax'])]) }}</th><th>{{ \App\Support\Region::of($r)['tax'] }}</th><th>{{ __('Net') }}</th></tr></thead>
        @foreach ($m['vat'] as $rate => $v)<tr><td>{{ $rate }}%</td><td>{{ $mo($v['gross']) }}</td><td>{{ $mo($v['vat']) }}</td><td>{{ $mo($v['gross'] - $v['vat']) }}</td></tr>@endforeach
        <tr><td><b>{{ __('Total') }}</b></td><td><b>{{ $mo(collect($m['vat'])->sum('gross')) }}</b></td><td><b>{{ $mo(collect($m['vat'])->sum('vat')) }}</b></td><td><b>{{ $mo(collect($m['vat'])->sum('gross') - collect($m['vat'])->sum('vat')) }}</b></td></tr>
      </table>
    @else<p class="muted">{{ __('No till sales in this period.') }}</p>@endif
    <p class="muted" style="font-size:12.5px;margin-top:10px">{{ __('A guide for your bookkeeping. Check your return with your accountant.') }}</p>
  </div>
  <div class="card">
    <h2>{{ __('At a glance') }}</h2>
    <div class="kv"><span>{{ __('Till bills paid') }}</span><b>{{ $m['bills'] }}</b></div>
    @if ($m['bills'])<div class="kv"><span>{{ __('Average bill') }}</span><b>{{ $mo(collect($m['dept'])->except(['Rooms', 'Room extras', 'Online orders'])->sum() / max(1, $m['bills'])) }}</b></div>@endif
    <div class="kv"><span>{{ __('Discounts given') }}</span><b>{{ $mo($m['discounts']) }}</b></div>
    <div class="kv"><span>{{ __('Items voided') }}</span><b>{{ $mo($m['voids']) }}</b></div>
    @if ($r->allows('stays'))
      <div class="kv"><span>{{ __('Room nights sold') }}</span><b>{{ $m['nightsSold'] }}</b></div>
      @if ($m['nightsSold'])<div class="kv"><span>{{ __('Average room rate') }}</span><b>{{ $mo($m['roomNights'] / $m['nightsSold']) }}</b></div>@endif
    @endif
    @if ($r->allows('leisure'))
      <div class="kv"><span>{{ __('Spa treatments done') }}</span><b>{{ $m['spaDone'] }}</b></div>
      @if ($m['spaCost'])<div class="kv"><span>{{ __('Spa product cost') }}</span><b>{{ $mo($m['spaCost']) }}</b></div>@endif
    @endif
    @if ($m['owed'])
      <h3 style="margin:14px 0 6px">{{ __('Still owed to you') }}</h3>
      @foreach ($m['owed'] as $k => $p)<div class="kv"><span>{{ $k }}</span><b>{{ $mo($p) }}</b></div>@endforeach
    @endif
  </div>
</div>
@endsection
