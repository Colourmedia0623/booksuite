@extends('layouts.app')
@section('title', __('Stock reports'))
@section('heading', __('Stock reports'))
@php use App\Models\StockItem; $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
@section('content')
@include('app.stock.tabs')
<div class="row" style="gap:6px;margin-bottom:12px">@foreach ([7, 30, 90] as $d)<a class="btn btn-sm {{ $days === $d ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('app.stock.report', [$r, 'days' => $d]) }}">{{ __('Last :v1 days', ['v1' => ($d)]) }}</a>@endforeach</div>
<div class="stats">
  <div class="stat stat-1"><b>{{ $m($value) }}</b><span>{{ __('Stock value now') }}</span></div>
  <div class="stat stat-3"><b>{{ $m($bought) }}</b><span>{{ __('Bought in') }}</span></div>
  <div class="stat stat-4"><b>{{ $m($used) }}</b><span>{{ __('Used in sales (cost)') }}</span></div>
  <div class="stat stat-2"><b>{{ $m($waste) }}</b><span>{{ __('Waste') }}</span></div>
</div>
<div class="grid-2" style="gap:18px;align-items:start;margin-top:18px">
  <div class="card">
    <h2>{{ __('Gross profit by dish and drink') }}</h2>
    <p class="muted" style="font-size:13px;margin-top:0">{{ __('Price without VAT, less what the recipe costs. Lowest first. Only items with a recipe show here.') }}</p>
    @forelse ($dishes as $d)
      <div class="kv"><span>{{ $d['name'] }}<br><small class="muted">{{ __(':v1 · sells :v2, costs :v3', ['v1' => ($d['menu']), 'v2' => ($m($d['price'])), 'v3' => ($m($d['cost']))]) }}</small></span><b class="{{ ($d['gp'] ?? 0) < 60 ? 'neg' : 'pos' }}">{{ $d['gp'] !== null ? $d['gp'] . '%' : '—' }}</b></div>
    @empty<p class="muted" style="margin:0">{{ __('Add recipes to dishes and drinks in Menu (open a dish, then “Stock used”).') }}</p>@endforelse
  </div>
  <div>
    <div class="card">
      <h2>{{ __('Stock value by kind') }}</h2>
      @foreach ($byCat as $k => $v)<div class="kv"><span>{{ StockItem::CATEGORIES[$k] ?? $k }}</span><b>{{ $m($v) }}</b></div>@endforeach
      <div class="kv"><span>{{ __('Stock count differences') }}</span><b class="{{ $countDiff < 0 ? 'neg' : 'pos' }}">{{ $countDiff < 0 ? '−' : '+' }}{{ $m(abs($countDiff)) }}</b></div>
    </div>
    <div class="card">
      <h2>{{ __('Most wasted') }}</h2>
      @forelse ($wasteTop as $w)<div class="kv"><span>{{ $w['name'] }}</span><b>{{ $m($w['value']) }}</b></div>@empty<p class="muted" style="margin:0">{{ __('No waste recorded.') }}</p>@endforelse
    </div>
    <div class="card">
      <h2>{{ __('Running low') }}</h2>
      @forelse ($low as $s)<div class="kv"><a href="{{ route('app.stock.item', [$r, $s]) }}">{{ $s->name }}</a><span>{{ __(':v1 left', ['v1' => ($s->show($s->on_hand))]) }}</span></div>@empty<p class="muted" style="margin:0">{{ __('Nothing below its alert level.') }}</p>@endforelse
    </div>
  </div>
</div>
@endsection
