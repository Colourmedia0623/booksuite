@extends('layouts.app')
@section('title', 'Money')
@section('heading', 'Reports')
@php
  $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r);
  $fmt = \App\Support\Region::fmt('j M Y');
  $maxDept = max(1, max($m['dept'] ?: [0]));
  $maxPay = max(1, max($m['byMethod'] ?: [0]));
@endphp
@section('actions')<a class="btn btn-ghost" href="{{ request()->fullUrlWithQuery(['csv' => 1]) }}">Download CSV</a> <button class="btn btn-ghost" type="button" onclick="window.print()">Print</button>@endsection
@section('content')
@include('partials.reports-nav')
<div class="card row money-range" style="gap:10px;align-items:flex-end;flex-wrap:wrap">
  <nav class="tabs" style="margin:0">@foreach (\App\Http\Controllers\App\ReportsController::PERIODS as $k => $l)<a class="{{ $range === $k ? 'on' : '' }}" href="{{ route('app.reports.money', [$r, 'range' => $k]) }}">{{ $l }}</a>@endforeach</nav>
  <form class="row" style="gap:8px;align-items:flex-end" method="get">
    <label class="field" style="margin:0"><span>From</span><input type="date" name="from" value="{{ $from->format('Y-m-d') }}"></label>
    <label class="field" style="margin:0"><span>To</span><input type="date" name="to" value="{{ $to->format('Y-m-d') }}"></label>
    <button class="btn btn-ghost">Show</button>
  </form>
</div>
<h2 style="margin:16px 0 8px">{{ $from->format($fmt) }}{{ $from->ne($to) ? ' – ' . $to->format($fmt) : '' }}</h2>
<div class="stats">
  <div class="stat stat-1"><b>{{ $mo($m['sales']) }}</b><span>Sales (incl. VAT)</span></div>
  <div class="stat stat-2"><b>{{ $mo($m['moneyIn']) }}</b><span>Money taken</span></div>
  <div class="stat stat-3"><b>{{ $mo($m['tips']) }}</b><span>Tips (kept separate)</span></div>
  <div class="stat stat-4"><b>{{ $mo(array_sum($m['owed'])) }}</b><span>Still owed to you</span></div>
</div>
<div class="grid-2" style="gap:18px;align-items:start">
  <div class="card">
    <h2>Sales by department</h2>
    @forelse ($m['dept'] as $d => $p)
      <div class="rbar wide"><span>{{ $d }}</span><i style="width: {{ round($p / $maxDept * 100) }}%"></i><b>{{ $mo($p) }}</b></div>
    @empty<p class="muted">No sales in this period.</p>@endforelse
    @if ($m['dept'])<div class="kv" style="margin-top:10px;border-top:1px solid var(--line);padding-top:8px"><b>Total sales</b><b>{{ $mo($m['sales']) }}</b></div>@endif
    <p class="muted" style="font-size:12.5px;margin-top:10px">Till sales are counted when the bill is paid, rooms by the nights stayed in the period, and spa by the treatments done. Discounts are already taken off.</p>
  </div>
  <div class="card">
    <h2>Money taken, by how it was paid</h2>
    @forelse ($m['byMethod'] as $k => $p)
      <div class="rbar wide"><span>{{ $k }}</span><i style="width: {{ round(max(0, $p) / $maxPay * 100) }}%"></i><b>{{ $mo($p) }}</b></div>
    @empty<p class="muted">Nothing taken in this period.</p>@endforelse
    @if ($m['redeemed'])<p class="muted" style="font-size:12.5px">Gift vouchers redeemed aren’t new money: they were paid for when the voucher was bought.</p>@endif
    @foreach ($m['takings'] as $src => $rows)
      <details style="margin-top:8px"><summary><b>{{ $src }}</b> <span class="muted">{{ $mo(array_sum($rows)) }}</span></summary>
        @foreach ($rows as $k => $p)<div class="kv"><span>{{ $k }}</span><span>{{ $mo($p) }}</span></div>@endforeach
      </details>
    @endforeach
    @if ($m['toRooms'])<p class="muted" style="font-size:12.5px;margin-top:10px">{{ $mo($m['toRooms']) }} of till bills went onto room bills, to be paid at check-out.</p>@endif
  </div>
  <div class="card">
    <h2>{{ \App\Support\Region::of($r)['tax'] }} on till sales</h2>
    @if ($m['vat'])
      <table class="dtable"><thead><tr><th>Rate</th><th>Sales incl. {{ \App\Support\Region::of($r)['tax'] }}</th><th>{{ \App\Support\Region::of($r)['tax'] }}</th><th>Net</th></tr></thead>
        @foreach ($m['vat'] as $rate => $v)<tr><td>{{ $rate }}%</td><td>{{ $mo($v['gross']) }}</td><td>{{ $mo($v['vat']) }}</td><td>{{ $mo($v['gross'] - $v['vat']) }}</td></tr>@endforeach
        <tr><td><b>Total</b></td><td><b>{{ $mo(collect($m['vat'])->sum('gross')) }}</b></td><td><b>{{ $mo(collect($m['vat'])->sum('vat')) }}</b></td><td><b>{{ $mo(collect($m['vat'])->sum('gross') - collect($m['vat'])->sum('vat')) }}</b></td></tr>
      </table>
    @else<p class="muted">No till sales in this period.</p>@endif
    <p class="muted" style="font-size:12.5px;margin-top:10px">A guide for your bookkeeping. Check your return with your accountant.</p>
  </div>
  <div class="card">
    <h2>At a glance</h2>
    <div class="kv"><span>Till bills paid</span><b>{{ $m['bills'] }}</b></div>
    @if ($m['bills'])<div class="kv"><span>Average bill</span><b>{{ $mo(collect($m['dept'])->except(['Rooms', 'Room extras', 'Online orders'])->sum() / max(1, $m['bills'])) }}</b></div>@endif
    <div class="kv"><span>Discounts given</span><b>{{ $mo($m['discounts']) }}</b></div>
    <div class="kv"><span>Items voided</span><b>{{ $mo($m['voids']) }}</b></div>
    @if ($r->allows('stays'))
      <div class="kv"><span>Room nights sold</span><b>{{ $m['nightsSold'] }}</b></div>
      @if ($m['nightsSold'])<div class="kv"><span>Average room rate</span><b>{{ $mo($m['roomNights'] / $m['nightsSold']) }}</b></div>@endif
    @endif
    @if ($r->allows('leisure'))
      <div class="kv"><span>Spa treatments done</span><b>{{ $m['spaDone'] }}</b></div>
      @if ($m['spaCost'])<div class="kv"><span>Spa product cost</span><b>{{ $mo($m['spaCost']) }}</b></div>@endif
    @endif
    @if ($m['owed'])
      <h3 style="margin:14px 0 6px">Still owed to you</h3>
      @foreach ($m['owed'] as $k => $p)<div class="kv"><span>{{ $k }}</span><b>{{ $mo($p) }}</b></div>@endforeach
    @endif
  </div>
</div>
@endsection
