@extends('layouts.app')
@section('title', __('Stock'))
@section('heading', __('Stock'))
@php use App\Models\StockItem; $r = $restaurant; @endphp
@section('actions')<a class="btn btn-primary" href="{{ route('app.stock.new', $r) }}">@include('partials.icon', ['name' => 'plus']) {{ __('Add stock item') }}</a>@endsection
@section('content')
@include('app.stock.tabs')
<div class="stats">
  <div class="stat stat-1"><b>{{ \App\Models\Booking::money($value) }}</b><span>{{ __('Stock value at cost') }}</span></div>
  <div class="stat stat-3"><b>{{ $count }}</b><span>{{ __('Items') }}</span></div>
  <a class="stat stat-2" href="{{ route('app.stock', [$r, 'low' => 1]) }}" style="text-decoration:none;color:#fff"><b>{{ $lowCount }}</b><span>{{ __('Running low') }}</span></a>
  <a class="stat stat-4" href="{{ route('app.stock.orders', $r) }}" style="text-decoration:none;color:#fff"><b>{{ __('Order') }}</b><span>{{ __('What to buy') }}</span></a>
</div>
<form method="get" class="row" style="gap:8px;flex-wrap:wrap;margin:16px 0">
  <select name="cat" class="input" style="max-width:200px" onchange="this.form.submit()"><option value="">{{ __('All kinds') }}</option>@foreach (StockItem::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected($cat === $k)>{{ $l }}</option>@endforeach</select>
  <input class="input" name="q" value="{{ $q }}" placeholder="{{ __('Search') }}" style="max-width:240px">
  <label class="check" style="margin:0"><input type="checkbox" name="low" value="1" @checked(request('low')) onchange="this.form.submit()"> {{ __('Running low only') }}</label>
  <button class="btn btn-ghost btn-sm">{{ __('Search') }}</button>
</form>
<div class="card" style="padding:8px">
  @if ($items->isEmpty())
    <p class="muted" style="padding:14px;margin:0">{{ $count ? __('Nothing matches.') : __('No stock items yet. Add the things you buy (a keg of lager, a 70cl bottle of gin, a 5kg bag of rice), then link them to dishes and drinks in Menu so stock goes down as you sell.') }}</p>
  @else
    <table class="dtable">
      <thead><tr><th>{{ __('Item') }}</th><th>{{ __('Kind') }}</th><th>{{ __('In stock') }}</th><th>{{ __('Alert below') }}</th><th>{{ __('Cost') }}</th><th>{{ __('Value') }}</th></tr></thead>
      @foreach ($items as $s)
        <tr class="{{ $s->low() ? 'row-low' : '' }}">
          <td><a href="{{ route('app.stock.item', [$r, $s]) }}" data-panel><b>{{ $s->name }}</b></a>@if ($s->sell_on_till)<span class="badge" style="margin-left:6px">{{ __('On till') }}</span>@endif<br><small class="muted">{{ $s->supplier?->name }}{{ $s->code ? ' · ' . $s->code : '' }}</small></td>
          <td>{{ StockItem::CATEGORIES[$s->category] ?? $s->category }}</td>
          <td>@if (! $s->track)<span class="badge">{{ __('Not tracked') }}</span>@else<b>{{ $s->show($s->on_hand) }}</b>@endif @if ($s->low())<br><span class="badge badge-cancelled">{{ __('Low') }}</span>@endif</td>
          <td>{{ $s->par !== null ? $s->show($s->par) : '—' }}</td>
          <td>{{ \App\Models\Booking::money($s->pack_cost_pence) }} / {{ $s->pack_name }}</td>
          <td>{{ \App\Models\Booking::money($s->value()) }}</td>
        </tr>
      @endforeach
    </table>
  @endif
</div>
@if ($inactive)<p class="muted" style="font-size:13px">{{ __(':v1 item(s) switched off are hidden.', ['v1' => ($inactive)]) }}</p>@endif
@endsection
