@extends('layouts.app')
@section('title', __('Shop inventory'))
@section('heading', __('Inventory'))
@php $r = $restaurant; $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'); @endphp
@section('actions')
  <a class="btn {{ request('show') === 'low' ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('app.shop.inventory', [$r, 'show' => request('show') === 'low' ? null : 'low']) }}">{{ request('show') === 'low' ? __('Show everything') : __('Only what’s low') }}</a>
  @if ($r->allows('stock'))<a class="btn btn-ghost" href="{{ route('app.stock.moves', $r) }}">{{ __('Stock history') }}</a>@endif
@endsection
@section('content')
<p class="muted" style="margin-top:-6px;max-width:820px">{{ __('Everything in your shop and how many you have. Count what’s on the shelf, add a delivery, or write off breakages. Sales in the shop, on the till and in hampers come off automatically. Stock you hold at retail value:') }} <b>{{ \App\Models\Booking::money($value) }}</b>.</p>
<div class="card" style="padding:0">
  <table class="dtable">
    <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Size') }}</th><th>{{ __('In stock') }}</th><th>{{ __('Warn at') }}</th><th style="min-width:330px">{{ __('Update') }}</th></tr></thead>
    @forelse ($rows as $x)
      @php $it = $x['item']; $low = $it && $it->track !== false && (float) $it->on_hand <= (float) $it->par; @endphp
      <tr>
        <td><a href="{{ route('app.products.edit', [$r, $x['p']]) }}"><b>{{ $x['p']->name }}</b></a><br><small class="muted">{{ $x['p']->collections->pluck('name')->implode(', ') }}</small></td>
        <td>{{ $x['size'] ?? '—' }}</td>
        <td>
          @if (! $it)<small class="muted">{{ __('Not counted') }}</small>
          @elseif ($it->track === false)<small class="muted">{{ __('Unlimited') }}</small>
          @else<b class="{{ $low ? 'neg' : '' }}">{{ $qty($it->on_hand) }}</b> <small class="muted">{{ $x['mode'] === 'link' ? \App\Models\StockItem::UNITS[$it->unit] . ' of ' . $it->name . ' (' . $qty($x['per']) . ' a sale)' : '' }}</small>@endif
        </td>
        <td>{{ $it && $it->track !== false ? $qty($it->par) : '' }}</td>
        <td>
          @if ($it && $it->track !== false)
            <form method="post" action="{{ route('app.shop.inventory.adjust', [$r, $it]) }}" class="row" style="gap:6px;flex-wrap:nowrap">@csrf
              <select class="input" name="how" style="width:auto"><option value="count">{{ __('Counted') }}</option><option value="delivery">{{ __('Delivery in') }}</option><option value="waste">{{ __('Write off') }}</option></select>
              <input class="input" type="number" name="qty" min="0" step="any" required style="width:90px" placeholder="{{ $qty($it->on_hand) }}">
              <button class="btn btn-ghost btn-sm">{{ __('Save') }}</button>
            </form>
          @else
            <a class="btn btn-ghost btn-sm" href="{{ route('app.products.edit', [$r, $x['p']]) }}">{{ __('Start counting') }}</a>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">{{ request('show') === 'low' ? __('Nothing is running low.') : __('No products yet.') }}</td></tr>
    @endforelse
  </table>
</div>
@endsection
