@extends('layouts.app')
@section('title', __('Stock count'))
@section('heading', 'Stock count · ' . $c->created_at->format(\App\Support\Region::fmt('D j M')))
@php use App\Models\StockItem; $r = $restaurant; @endphp
@section('content')
@include('app.stock.tabs')
@if ($c->status === 'done')
  @php $rows = collect($c->result ?? []); @endphp
  <div class="card">
    <h2>{{ __('Finished :v1', ['v1' => ($c->finished_at?->format(\App\Support\Region::fmt('D j M, H:i')))]) }}</h2>
    <p>{{ __('Overall difference:') }} <b class="{{ $rows->sum('value') < 0 ? 'neg' : 'pos' }}">{{ $rows->sum('value') < 0 ? '−' : '+' }}{{ \App\Models\Booking::money(abs($rows->sum('value'))) }}</b> {{ __('at cost. Minus means less on the shelf than BookSuite expected (waste not recorded, free pours, mistakes or theft).') }}</p>
    <table class="dtable"><thead><tr><th>{{ __('Item') }}</th><th>{{ __('Expected') }}</th><th>{{ __('Counted') }}</th><th>{{ __('Difference') }}</th><th>{{ __('Value') }}</th></tr></thead>
      @foreach ($rows->sortBy('value') as $row)
        @php $it = $items->firstWhere('id', $row['id']); @endphp
        <tr><td>{{ $row['name'] }}</td><td>{{ $it ? $it->show($row['expected']) : $row['expected'] }}</td><td>{{ $it ? $it->show($row['counted']) : $row['counted'] }}</td><td class="{{ $row['diff'] < 0 ? 'neg' : 'pos' }}">{{ $row['diff'] > 0 ? '+' : '' }}{{ $it ? $it->show($row['diff']) : $row['diff'] }}</td><td class="{{ $row['value'] < 0 ? 'neg' : 'pos' }}">{{ \App\Models\Booking::money(abs($row['value'])) }}</td></tr>
      @endforeach
    </table>
  </div>
@else
  <form class="card" method="post" action="{{ route('app.stock.count.save', [$r, $c]) }}">@csrf
    <p class="muted" style="margin-top:0">{{ __('Enter what you can see. Leave a line empty to skip it. Save as you go; press Finish when done.') }}</p>
    <table class="dtable">
      <thead><tr><th>{{ __('Item') }}</th><th>{{ __('Whole') }}</th><th>{{ __('Plus loose') }}</th><th>{{ __('BookSuite thinks') }}</th></tr></thead>
      @php $last = null; @endphp
      @foreach ($items as $it)
        @if ($it->category !== $last)@php $last = $it->category; @endphp<tr><th colspan="4" style="background:var(--bg)">{{ StockItem::CATEGORIES[$it->category] }}</th></tr>@endif
        @php $v = $c->lines[$it->id] ?? null; $whole = $v !== null && $it->pack_size > 1 ? floor($v / $it->pack_size) : ($v !== null && $it->pack_size <= 1 ? $v : ''); $loose = $v !== null && $it->pack_size > 1 ? round($v - $whole * $it->pack_size, 3) : ''; @endphp
        <tr><td><a href="{{ route('app.stock.item', [$restaurant, $it]) }}" data-panel title="See {{ $it->name }} (your counts here stay put)">{{ $it->name }}</a></td>
          <td><input class="input" type="number" step="0.01" min="0" name="c[{{ $it->id }}][packs]" value="{{ $whole }}" style="max-width:90px" aria-label="Whole {{ $it->pack_name }}s"> <small class="muted">{{ $it->pack_name }}s</small></td>
          <td>@if ($it->pack_size > 1)<input class="input" type="number" step="0.1" min="0" name="c[{{ $it->id }}][units]" value="{{ $loose ?: '' }}" style="max-width:90px" aria-label="Loose {{ $it->unit }}"> <small class="muted">{{ StockItem::UNITS[$it->unit] }}</small>@endif</td>
          <td class="muted">{{ $it->show($it->on_hand) }}</td></tr>
      @endforeach
    </table>
    <div class="row" style="gap:8px;margin-top:12px"><button class="btn btn-ghost">{{ __('Save') }}</button><button class="btn btn-primary" name="finish" value="1" onclick="return confirm('Finish the count and set stock to these figures?')">{{ __('Finish count') }}</button></div>
  </form>
@endif
@endsection
