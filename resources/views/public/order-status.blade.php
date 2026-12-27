@extends('layouts.bare')
@section('title', 'Order #' . $o->number . ' · ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php $steps = ['new' => __('Received'), 'preparing' => $o->shop_id ? __('Being packed') : __('Being prepared'), 'ready' => in_array($o->type, ['collection', 'kiosk'], true) ? __('Ready to collect') : ($o->type === 'post' ? __('Sent') : __('On its way')), 'done' => ['collection' => __('Collected'), 'kiosk' => __('Collected'), 'delivery' => __('Delivered')][$o->type] ?? __('Served')]; $keys = array_keys($steps); $at = array_search($o->status, $keys, true); @endphp
@php
  // Same Modern look as the order page, for collection and delivery orders.
  $modern = in_array($o->type, ['collection', 'delivery', 'post'], true) && $r->orderModern();
  if ($modern) {
    $D = \App\Support\DesignKit::resolve($r, 'booking'); $ds = $D['style'];
    $vars = '--bp-bg:' . $ds['bg'] . ';--bp-panel:' . $ds['panel'] . ';--bp-radius:' . $ds['radius'] . 'px;--bp-head:' . $ds['headFont'] . ';--bp-body:' . $ds['bodyFont'] . ';--brand:' . $ds['accent'] . ';--brand-soft:' . $ds['accent'] . '1f;--brand-ink:' . $ds['accentInk'] . ';--w-text:' . $ds['ink'] . ';';
  }
@endphp
@if ($modern)
<div class="bm bm-full om" style="{{ $vars }}">
  <div class="bm-split">
    <div class="sh-hero bm-hero">@include('public.partials.hero-media', ['fallback' => $D['photo']])</div>
    <div class="bm-side">
      <div class="om-brand">@if ($D['logo'])<img src="{{ $D['logo'] }}" alt="{{ $r->name }}" class="bm-logo">@else<span class="sh-name">{{ $r->name }}</span>@endif</div>
      <div class="bm-progress" aria-hidden="true"><i class="on"></i><i class="on"></i><i class="on"></i></div>
      <h1 class="bm-big">@if (in_array($o->status, ['pending_payment', 'cancelled'], true)){{ __('Order #:v1.', ['v1' => ($o->number)]) }}@else {{ __('Thank you.') }} <span>{{ __('Order #:v1 :v2', ['v1' => ($o->number), 'v2' => ($o->shop_id ? ($o->type === 'post' ? 'is being packed for the post.' : 'is being got ready.') : 'is with the kitchen.')]) }}</span>@endif</h1>
      @if ($o->type === 'post' && ! in_array($o->status, ['pending_payment', 'cancelled'], true))<p class="om-when">{{ $o->dispatched_at ? 'Sent by post' . ($o->carrier ? ' with ' . $o->carrier : '') . ' on ' . $o->dispatched_at->format('j M') : __('We’ll post it to') }} <b>{{ $o->address }}, {{ $o->town }} {{ $o->postcode }}</b>@if ($o->tracking)<br>{{ __('Tracking:') }} <b>{{ $o->tracking }}</b>@endif</p>@endif
      @if ($o->collect_at && ! in_array($o->status, ['pending_payment', 'cancelled'], true))<p class="om-when">{{ $o->type === 'delivery' ? __('Delivery at about') : __('Collect at') }} <b>{{ $o->whenLabel() }}</b></p>@endif
@else
<div class="bookpage">
@endif
  <div class="bookcard {{ $modern ? 'om-card' : '' }}">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ __('Order #:v1:v2:v3', ['v1' => ($o->number), 'v2' => ($o->type === 'post' ? ' · by post' : ''), 'v3' => ($o->type === 'post' ? '' : ($o->type === 'table' ? ' · ' . ($o->table?->name ?? '') : ($o->type === 'delivery' ? ' · delivery at about ' . $o->whenLabel() : ' · collect at ' . $o->whenLabel())))]) }}</p></div>
    <div class="bookcard-body" data-status-url="{{ $o->url() }}" data-status="{{ $o->status }}">
      @if ($o->status === 'pending_payment')
        <div class="notice notice-warn">{{ request('cancelled') ? __('Payment cancelled, so the order hasn’t been sent.') : __('Waiting for your payment. If you’ve just paid, this page will update in a moment.') }}</div>
        @if (request('cancelled'))<p><a class="btn btn-primary" href="{{ $o->type === 'table' && $o->table ? $o->table->orderUrl() : route('public.order', $r) }}">{{ __('Back to the menu') }}</a></p>@endif
      @elseif ($o->status === 'cancelled')
        @php $startUrl = $o->shop_id ? ($o->shop?->url() ?? route('public.shop', $r)) : ($o->type === 'table' && $o->table ? $o->table->orderUrl() : route('public.order', $r)); @endphp
        @if ($o->shop_id && $o->paid !== 'paid')
          <div class="notice notice-warn">{{ __('This order was changed or cancelled before it was paid for, so nothing has been taken.') }}</div>
        @else
          <div class="notice notice-warn">{{ __('This order was cancelled. Please speak to a member of staff.') }}</div>
        @endif
        <p><a class="btn btn-primary" href="{{ $startUrl }}">{{ $o->shop_id ? __('Back to the start') : __('Back to the menu') }}</a>@if ($o->shop_id && $o->paid !== 'paid') <a class="btn btn-ghost" href="{{ $startUrl }}?basket=1">{{ __('Open my basket') }}</a>@endif</p>
      @else
        <div class="ostep-big">{{ $steps[$o->status] ?? $o->statusLabel() }}</div>
        @if (! $modern && $o->type === 'post')<p style="margin:0 0 10px">{{ $o->dispatched_at ? 'Sent by post' . ($o->carrier ? ' with ' . $o->carrier : '') : __('We’ll post it to') }} <b>{{ $o->address }}, {{ $o->town }} {{ $o->postcode }}</b>@if ($o->tracking) {{ __('· tracking') }} <b>{{ $o->tracking }}</b>@endif</p>@endif
        <ol class="osteps">@foreach ($steps as $k => $label)<li class="{{ $at !== false && array_search($k, $keys, true) <= $at ? 'on' : '' }}">{{ $label }}</li>@endforeach</ol>
      @endif
      @php
        // Staff signed in to this business: straight to the order in the admin.
        $staff = auth()->user() && auth()->user()->roleAt($r);
        $adminTab = $o->status === 'cancelled' ? 'cancelled' : ($o->dispatched_at || $o->status === 'done' ? 'sent' : ($o->packed_at ? 'packed' : 'pack'));
      @endphp
      @if ($staff)<p class="staff-link"><a href="{{ ($o->shop_id || $o->type === 'post') ? route('app.shop-orders.show', [$r, $o->id]) : route('app.orders', $r) }}">{{ __('Staff: open this order in the admin →') }}</a></p>@endif
      <div class="order-no"><span>{{ __('Order number') }}</span><b>{{ $o->number }}</b><small>{{ __('Placed :v1. Quote this if you need to get in touch.', ['v1' => ($o->created_at?->timezone($r->timezone)->format('j M Y, g:ia'))]) }}</small></div>
      <div class="olist">
        @foreach ($o->shownLines() as [$i, $qty, $pence])<div class="bline"><div><b>{{ $qty }} × {{ $i->name }}</b>@if ($i->options)<br><small>{{ implode(', ', $i->options) }}</small>@endif @foreach ($i->details($o) as [$dl, $dv])<br><small><b>{{ $dl }}:</b> {{ $dv }}</small>@endforeach</div><div></div><div class="bprice">{{ \App\Models\Booking::money($pence) }}</div></div>@endforeach
        @if ($o->tip_pence)<div class="bline"><div>{{ __('Tip for the team') }}</div><div></div><div class="bprice">{{ \App\Models\Booking::money($o->tip_pence) }}</div></div>@endif
        @foreach ($o->adjustments() as [$al, $ap])<div class="bline"><div>{{ $al }}</div><div></div><div class="bprice">{{ $ap < 0 ? '−' . \App\Models\Booking::money(-$ap) : \App\Models\Booking::money($ap) }}</div></div>@endforeach
        @if ($o->delivery_fee_pence)<div class="bline"><div>{{ __('Delivery') }}</div><div></div><div class="bprice">{{ \App\Models\Booking::money($o->delivery_fee_pence) }}</div></div>@endif
        <div class="basket-total"><span>{{ __('Total :v1', ['v1' => ($o->paid === 'paid' ? '(paid)' : ($o->status === 'pending_payment' ? '' : '(to pay ' . (['table' => 'at the end', 'delivery' => 'on delivery', 'post' => 'before we send it'][$o->type] ?? 'when you collect') . ')'))]) }}</span><b>{{ $o->total() }}</b></div>
      </div>
      @if ($o->shop_id && $o->paid === 'paid' && $o->status !== 'cancelled' && $r->setting('shop_reviews') !== false)
        @php $done = \App\Models\ProductReview::where('order_id', $o->id)->pluck('menu_item_id')->all(); $toRate = $o->items->filter(fn ($i) => $i->menu_item_id && ! in_array($i->menu_item_id, $done))->unique('menu_item_id'); @endphp
        @if (session('ok'))<div class="notice notice-ok" style="margin-top:12px">{{ session('ok') }}</div>@endif
        @if ($toRate->isNotEmpty())
          <details class="rate" style="margin-top:14px"><summary><b>{{ __('Rate what you bought') }}</b> <small class="muted">{{ __('· helps other customers') }}</small></summary>
            @foreach ($toRate as $i)
              <form method="post" action="{{ route('public.order.review', $o->token) }}" class="rate-one">@csrf<input type="hidden" name="product" value="{{ $i->menu_item_id }}">
                <p style="margin:10px 0 4px"><b>{{ $i->name }}</b></p>
                <div class="rate-stars">@for ($s = 5; $s >= 1; $s--)<input type="radio" name="rating" value="{{ $s }}" id="r{{ $i->id }}-{{ $s }}" required><label for="r{{ $i->id }}-{{ $s }}" title="{{ $s }} out of 5">★</label>@endfor</div>
                <textarea name="text" rows="2" maxlength="1000" placeholder="{{ __('What did you think? (optional)') }}" style="width:100%;margin:6px 0"></textarea>
                <button class="btn btn-ghost btn-sm">{{ __('Send review') }}</button>
              </form>
            @endforeach
          </details>
        @endif
      @endif
      @if ($o->type === 'table' && $o->table && in_array($o->status, ['new', 'preparing', 'ready', 'done']))<p style="text-align:center"><a href="{{ $o->table->orderUrl() }}">{{ __('Order something else') }}</a></p>@endif
      @if ($o->restaurant->takesTips() && ! $o->tip_pence && $o->status !== 'pending_payment')<p style="text-align:center"><a href="{{ route('public.tip', [$o->restaurant, 'src' => 'order', 'o' => $o->token]) }}">{{ __('Leave a tip for the team') }}</a></p>@endif
    </div>
  </div>
@if ($modern)
      @include('public.partials.legal-links')
    </div>
  </div>
</div>
@else
</div>
@endif
<script>
(function () {
  var box = document.querySelector('[data-status-url]'), st = box.getAttribute('data-status');
  if (['done', 'cancelled'].indexOf(st) > -1) { return; }
  setInterval(function () {
    fetch(box.getAttribute('data-status-url'), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) { if (j.status !== st) { location.reload(); } }).catch(function () {});
  }, 12000);
})();
</script>
@unless ($modern)@include('public.partials.legal-links')@endunless
@endsection
