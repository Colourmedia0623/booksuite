@extends('layouts.app')
@section('title', 'Stock reports')
@section('heading', 'Stock reports')
@php use App\Models\StockItem; $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
@section('content')
@include('app.stock.tabs')
<div class="row" style="gap:6px;margin-bottom:12px">@foreach ([7, 30, 90] as $d)<a class="btn btn-sm {{ $days === $d ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('app.stock.report', [$r, 'days' => $d]) }}">Last {{ $d }} days</a>@endforeach</div>
<div class="stats">
  <div class="stat stat-1"><b>{{ $m($value) }}</b><span>Stock value now</span></div>
  <div class="stat stat-3"><b>{{ $m($bought) }}</b><span>Bought in</span></div>
  <div class="stat stat-4"><b>{{ $m($used) }}</b><span>Used in sales (cost)</span></div>
  <div class="stat stat-2"><b>{{ $m($waste) }}</b><span>Waste</span></div>
</div>
<div class="grid-2" style="gap:18px;align-items:start;margin-top:18px">
  <div class="card">
    <h2>Gross profit by dish and drink</h2>
    <p class="muted" style="font-size:13px;margin-top:0">Price without VAT, less what the recipe costs. Lowest first. Only items with a recipe show here.</p>
    @forelse ($dishes as $d)
      <div class="kv"><span>{{ $d['name'] }}<br><small class="muted">{{ $d['menu'] }} · sells {{ $m($d['price']) }}, costs {{ $m($d['cost']) }}</small></span><b class="{{ ($d['gp'] ?? 0) < 60 ? 'neg' : 'pos' }}">{{ $d['gp'] !== null ? $d['gp'] . '%' : '—' }}</b></div>
    @empty<p class="muted" style="margin:0">Add recipes to dishes and drinks in Menu (open a dish, then “Stock used”).</p>@endforelse
  </div>
  <div>
    <div class="card">
      <h2>Stock value by kind</h2>
      @foreach ($byCat as $k => $v)<div class="kv"><span>{{ StockItem::CATEGORIES[$k] ?? $k }}</span><b>{{ $m($v) }}</b></div>@endforeach
      <div class="kv"><span>Stock count differences</span><b class="{{ $countDiff < 0 ? 'neg' : 'pos' }}">{{ $countDiff < 0 ? '−' : '+' }}{{ $m(abs($countDiff)) }}</b></div>
    </div>
    <div class="card">
      <h2>Most wasted</h2>
      @forelse ($wasteTop as $w)<div class="kv"><span>{{ $w['name'] }}</span><b>{{ $m($w['value']) }}</b></div>@empty<p class="muted" style="margin:0">No waste recorded.</p>@endforelse
    </div>
    <div class="card">
      <h2>Running low</h2>
      @forelse ($low as $s)<div class="kv"><a href="{{ route('app.stock.item', [$r, $s]) }}">{{ $s->name }}</a><span>{{ $s->show($s->on_hand) }} left</span></div>@empty<p class="muted" style="margin:0">Nothing below its alert level.</p>@endforelse
    </div>
  </div>
</div>
@endsection
