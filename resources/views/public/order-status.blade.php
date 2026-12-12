@extends('layouts.bare')
@section('title', 'Order #' . $o->number . ' · ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php $steps = ['new' => 'Received', 'preparing' => 'Being prepared', 'ready' => in_array($o->type, ['collection', 'kiosk'], true) ? 'Ready to collect' : 'On its way', 'done' => ['collection' => 'Collected', 'kiosk' => 'Collected', 'delivery' => 'Delivered'][$o->type] ?? 'Served']; $keys = array_keys($steps); $at = array_search($o->status, $keys, true); @endphp
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>Order #{{ $o->number }}{{ $o->type === 'table' ? ' · ' . ($o->table?->name ?? '') : ($o->type === 'delivery' ? ' · delivery at about ' . $o->collect_at?->format('g:ia') : ' · collect at ' . $o->collect_at?->format('g:ia')) }}</p></div>
    <div class="bookcard-body" data-status-url="{{ $o->url() }}" data-status="{{ $o->status }}">
      @if ($o->status === 'pending_payment')
        <div class="notice notice-warn">{{ request('cancelled') ? 'Payment cancelled, so the order hasn’t been sent.' : 'Waiting for your payment. If you’ve just paid, this page will update in a moment.' }}</div>
        @if (request('cancelled'))<p><a class="btn btn-primary" href="{{ $o->type === 'table' && $o->table ? $o->table->orderUrl() : route('public.order', $r) }}">Back to the menu</a></p>@endif
      @elseif ($o->status === 'cancelled')
        <div class="notice notice-warn">This order was cancelled. Please speak to a member of staff.</div>
      @else
        <div class="ostep-big">{{ $steps[$o->status] ?? $o->statusLabel() }}</div>
        <ol class="osteps">@foreach ($steps as $k => $label)<li class="{{ $at !== false && array_search($k, $keys, true) <= $at ? 'on' : '' }}">{{ $label }}</li>@endforeach</ol>
      @endif
      <div class="olist">
        @foreach ($o->items as $i)<div class="bline"><div><b>{{ $i->qty }} × {{ $i->name }}</b>@if ($i->options)<br><small>{{ implode(', ', $i->options) }}</small>@endif @if ($i->notes)<br><small>“{{ $i->notes }}”</small>@endif</div><div></div><div class="bprice">{{ \App\Models\Booking::money($i->lineTotal()) }}</div></div>@endforeach
        @if ($o->tip_pence)<div class="bline"><div>Tip for the team</div><div></div><div class="bprice">{{ \App\Models\Booking::money($o->tip_pence) }}</div></div>@endif
        @if ($o->delivery_fee_pence)<div class="bline"><div>Delivery</div><div></div><div class="bprice">{{ \App\Models\Booking::money($o->delivery_fee_pence) }}</div></div>@endif
        <div class="basket-total"><span>Total {{ $o->paid === 'paid' ? '(paid)' : ($o->status === 'pending_payment' ? '' : '(to pay ' . (['table' => 'at the end', 'delivery' => 'on delivery'][$o->type] ?? 'when you collect') . ')') }}</span><b>{{ $o->total() }}</b></div>
      </div>
      @if ($o->type === 'table' && $o->table && in_array($o->status, ['new', 'preparing', 'ready', 'done']))<p style="text-align:center"><a href="{{ $o->table->orderUrl() }}">Order something else</a></p>@endif
      @if ($o->restaurant->takesTips() && ! $o->tip_pence && $o->status !== 'pending_payment')<p style="text-align:center"><a href="{{ route('public.tip', [$o->restaurant, 'src' => 'order', 'o' => $o->token]) }}">Leave a tip for the team</a></p>@endif
    </div>
  </div>
</div>
<script>
(function () {
  var box = document.querySelector('[data-status-url]'), st = box.getAttribute('data-status');
  if (['done', 'cancelled'].indexOf(st) > -1) { return; }
  setInterval(function () {
    fetch(box.getAttribute('data-status-url'), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) { if (j.status !== st) { location.reload(); } }).catch(function () {});
  }, 12000);
})();
</script>
@include('public.partials.legal-links')
@endsection
