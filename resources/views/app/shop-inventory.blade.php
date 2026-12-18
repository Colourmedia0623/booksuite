@extends('layouts.app')
@section('title', 'Shop inventory')
@section('heading', 'Inventory')
@php $r = $restaurant; $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'); @endphp
@section('actions')
  <a class="btn {{ request('show') === 'low' ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('app.shop.inventory', [$r, 'show' => request('show') === 'low' ? null : 'low']) }}">{{ request('show') === 'low' ? 'Show everything' : 'Only what’s low' }}</a>
  @if ($r->allows('stock'))<a class="btn btn-ghost" href="{{ route('app.stock.moves', $r) }}">Stock history</a>@endif
@endsection
@section('content')
<p class="muted" style="margin-top:-6px;max-width:820px">Everything in your shop and how many you have. Count what’s on the shelf, add a delivery, or write off breakages. Sales in the shop, on the till and in hampers come off automatically. Stock you hold at retail value: <b>{{ \App\Models\Booking::money($value) }}</b>.</p>
<div class="card" style="padding:0">
  <table class="dtable">
    <thead><tr><th>Product</th><th>Size</th><th>In stock</th><th>Warn at</th><th style="min-width:330px">Update</th></tr></thead>
    @forelse ($rows as $x)
      @php $it = $x['item']; $low = $it && $it->track !== false && (float) $it->on_hand <= (float) $it->par; @endphp
      <tr>
        <td><a href="{{ route('app.products.edit', [$r, $x['p']]) }}"><b>{{ $x['p']->name }}</b></a><br><small class="muted">{{ $x['p']->collections->pluck('name')->implode(', ') }}</small></td>
        <td>{{ $x['size'] ?? '—' }}</td>
        <td>
          @if (! $it)<small class="muted">Not counted</small>
          @elseif ($it->track === false)<small class="muted">Unlimited</small>
          @else<b class="{{ $low ? 'neg' : '' }}">{{ $qty($it->on_hand) }}</b> <small class="muted">{{ $x['mode'] === 'link' ? \App\Models\StockItem::UNITS[$it->unit] . ' of ' . $it->name . ' (' . $qty($x['per']) . ' a sale)' : '' }}</small>@endif
        </td>
        <td>{{ $it && $it->track !== false ? $qty($it->par) : '' }}</td>
        <td>
          @if ($it && $it->track !== false)
            <form method="post" action="{{ route('app.shop.inventory.adjust', [$r, $it]) }}" class="row" style="gap:6px;flex-wrap:nowrap">@csrf
              <select class="input" name="how" style="width:auto"><option value="count">Counted</option><option value="delivery">Delivery in</option><option value="waste">Write off</option></select>
              <input class="input" type="number" name="qty" min="0" step="any" required style="width:90px" placeholder="{{ $qty($it->on_hand) }}">
              <button class="btn btn-ghost btn-sm">Save</button>
            </form>
          @else
            <a class="btn btn-ghost btn-sm" href="{{ route('app.products.edit', [$r, $x['p']]) }}">Start counting</a>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">{{ request('show') === 'low' ? 'Nothing is running low.' : 'No products yet.' }}</td></tr>
    @endforelse
  </table>
</div>
@endsection
