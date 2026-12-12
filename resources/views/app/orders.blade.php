@extends('layouts.app')
@section('title', 'Orders')
@section('heading', 'Orders')
@php $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.orders.history', $r) }}">All orders</a>
  <button class="btn btn-ghost" type="button" data-fullscreen>Full screen</button>
@endsection
@section('content')
@if (! $s['ordering_on'] && ! $s['collection_on'])
  <div class="notice notice-info">Ordering is switched off. Turn on ordering at the table or collection in the settings below.</div>
@endif
<div class="oboard" data-oboard data-feed="{{ route('app.orders.feed', $r) }}" data-status="{{ route('app.orders.status', [$r, '__ID__']) }}">
  <div class="ocol" data-col="new"><h2>New <span data-n="new"></span></h2><div data-list="new"></div></div>
  <div class="ocol" data-col="preparing"><h2>Preparing <span data-n="preparing"></span></h2><div data-list="preparing"></div></div>
  <div class="ocol" data-col="ready"><h2>Ready <span data-n="ready"></span></h2><div data-list="ready"></div></div>
</div>
<p class="muted" style="font-size:13px" data-ostate>Loading…</p>

<div class="grid-2" style="gap:18px;align-items:start;margin-top:18px">
  <div class="card">
    <h2>Get orders in</h2>
    <p><b>At the table:</b> print a QR code for each table. Guests scan it, order and (if you choose) pay on their phone.</p>
    <a class="btn btn-ghost btn-sm" href="{{ route('app.orders.qr', $r) }}" target="_blank" rel="noopener">Print table QR codes</a>
    <p style="margin-top:14px"><b>Collection:</b> share this link on your website and social media.</p>
    <div class="row"><input class="input" readonly value="{{ route('public.order', $r) }}" onclick="this.select()" aria-label="Collection ordering link"><button class="btn btn-ghost btn-sm" type="button" data-copy="{{ route('public.order', $r) }}">Copy</button></div>
  </div>
  @if ($mgr)
    <form class="card" method="post" action="{{ route('app.orders.settings', $r) }}">@csrf
      <h2>Ordering settings</h2>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="ordering_on" value="1" @checked($s['ordering_on'])> Take orders at the table (QR codes)</label>
      <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="collection_on" value="1" @checked($s['collection_on'])> Take orders for collection (today, during opening hours)</label>
      <div class="grid-2">
        <label class="field"><span>Payment</span><select name="order_pay">
          <option value="online" @selected($s['order_pay'] === 'online')>Pay by card when ordering</option>
          <option value="later" @selected($s['order_pay'] === 'later')>Pay at the end / on collection</option>
          <option value="either" @selected($s['order_pay'] === 'either')>Guest chooses</option></select></label>
        <label class="field"><span>Collection: minutes’ notice</span><input type="number" name="collection_lead" min="5" max="240" value="{{ $s['collection_lead'] }}"></label>
      </div>
      @unless ($stripeReady)<p class="muted" style="font-size:13px">Card payments need Stripe connected (Settings → Deposits). Until then, orders are paid at the end.</p>@endunless
      <label class="field"><span>Note at the top of the order page <small>(optional)</small></span><input name="order_note" value="{{ $s['order_note'] }}" maxlength="300" placeholder="e.g. Food is served from 12 till 9"></label>
      <p class="muted" style="font-size:13px">Guests order from your visible menus (not set menus), using the prices on each dish. Mark dishes sold out in Menu.</p>
      <button class="btn btn-primary">Save</button>
    </form>
  @endif
</div>
@endsection
@push('scripts')
<script src="{{ asset('assets/orders-board.js') }}?v={{ @filemtime(public_path('assets/orders-board.js')) }}"></script>
@endpush
