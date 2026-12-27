@extends('layouts.app')
@section('title', 'Order #' . (($part ?? null) ? $part->number() : $o->number))
@section('heading', __('Shop orders'))
@php
  $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); $money = fn ($p) => \App\Models\Booking::money((int) $p);
  $tz = $r->timezone ?: config('app.timezone');
  $when = fn ($t) => $t ? \Carbon\Carbon::parse($t)->timezone($tz)->format('j F Y \a\t H:i') : '';
  $part = $part ?? null;
  $parcels = $part ? $o->parcels->where('id', $part->id)->values() : $o->parcels;
  $state = $o->status === 'cancelled' ? [__('Cancelled'), 'badge-cancelled'] : ($o->dispatched_at || $o->status === 'done' ? [$o->type === 'post' ? __('Sent') : ($o->type === 'delivery' ? __('Delivered') : __('Collected')), 'badge-confirmed']
    : ($parcels->whereNotNull('dispatched_at')->count() ? [__('Partly sent'), 'badge-pending'] : ($o->packed_at ? [__('Packed'), ''] : ['To pack', 'badge-pending'])));
  $pay = $o->paid === 'paid' ? ($o->refunded_pence ? [__('Part refunded'), 'badge-pending'] : [__('Paid'), 'badge-confirmed']) : ($o->paid === 'refunded' ? [__('Refunded'), 'badge-cancelled'] : [__('To pay'), 'badge-pending']);
  $photos = \App\Models\MenuItem::whereIn('id', $o->items->pluck('menu_item_id')->filter())->get()->keyBy('id');
  $vl = $o->vatLines(); $tax = \App\Support\Region::of($r)['tax'];
  $cust = $o->email ? \App\Models\Guest::where('restaurant_id', $r->id)->whereRaw('LOWER(email) = ?', [strtolower($o->email)])->first() : null;
  $custOrders = $o->email ? \App\Models\Order::where('restaurant_id', $r->id)->whereRaw('LOWER(email) = ?', [strtolower($o->email)])->where('status', '!=', 'pending_payment')->count() : 1;
  // What goes in each box: the sub-orders, or the whole order as one.
  $boxes = $parcels->count() ? $parcels->map(fn ($p) => ['p' => $p, 'items' => $p->items(), 'title' => __('Sub-order #') . $p->number(), 'service' => $p->service, 'to' => $p->addressLine(), 'msg' => $p->message,
      'sent' => $p->dispatched_at, 'packed' => $p->packed_at, 'carrier' => $p->carrier, 'tracking' => $p->tracking, 'on' => $p->dispatch_on])
    : collect([['p' => null, 'items' => $o->items, 'title' => null, 'service' => $o->shipping[0]['name'] ?? null, 'to' => null, 'msg' => null, 'sent' => $o->dispatched_at, 'packed' => $o->packed_at, 'carrier' => $o->carrier, 'tracking' => $o->tracking, 'on' => $o->dispatch_on]]);
  $events = collect([[$o->created_at, __('Order placed') . ($o->shop ? __(' in ') . $o->shop->name : '')]]);
  if ($o->paid === 'paid') { $events->push([$o->placed_at ?? $o->created_at, __('Paid ') . $money($o->dueOnline()) . ($o->stripe_pi ? __(' by card') : '')]); }
  foreach ($parcels as $p) { if ($p->packed_at) { $events->push([$p->packed_at, 'Sub-order ' . $p->number() . ' packed']); } if ($p->dispatched_at) { $events->push([$p->dispatched_at, __('Sub-order ') . $p->number() . __(' sent') . ($p->carrier ? __(' with ') . $p->carrier : '') . ($p->tracking ? ' (' . $p->tracking . ')' : '')]); } }
  if (! $parcels->count() && $o->packed_at) { $events->push([$o->packed_at, 'Packed']); }
  if (! $parcels->count() && $o->dispatched_at) { $events->push([$o->dispatched_at, __('Sent') . ($o->carrier ? __(' with ') . $o->carrier : '') . ($o->tracking ? ' (' . $o->tracking . ')' : '')]); }
  if ($o->refunded_pence) { $events->push([$o->updated_at, 'Refunded ' . $money($o->refunded_pence) . ($o->refund_note ? ': ' . $o->refund_note : '')]); }
  if ($o->status === 'cancelled') { $events->push([$o->updated_at, __('Cancelled')]); }
  $events = $events->sortByDesc(fn ($e) => \Carbon\Carbon::parse($e[0])->timestamp)->values();
@endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ ($part ? route('app.shop-orders.pick', [$r, 'p' => [$part->id]]) : route('app.shop-orders.pick', [$r, 'o' => [$o->id]])) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'print']) {{ __('Packing slip') }}</a>
@endsection
@section('content')
<p style="margin:0 0 12px"><a href="{{ route('app.shop-orders', $r) }}">{{ __('← Shop orders') }}</a></p>
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<div class="od">
  <div class="od-main">
    <div class="od-head">
      <h1>#{{ $part ? $part->number() : $o->number }}</h1>
      <span class="badge {{ $pay[1] }}">{{ $pay[0] }}</span> <span class="badge {{ $state[1] }}">{{ $state[0] }}</span>
      @if ($part)<p class="od-partof">{{ __('Part :v1 of :v2 of order #:v3 ·', ['v1' => ($part->seq), 'v2' => ($o->parcels->count()), 'v3' => ($o->number)]) }} <a href="{{ route('app.shop-orders.show', [$r, $o]) }}">{{ __('See the whole order') }}</a>@foreach ($o->parcels->where('id', '!=', $part->id) as $op) · <a href="{{ route('app.shop-orders.show', [$r, $o, 'part' => $op->seq]) }}">#{{ $op->number() }}</a>@endforeach</p>@endif
      <p class="muted">{{ $when($o->created_at) }}{{ $o->shop ? ' from ' . $o->shop->name : '' }} · {{ ['post' => 'By post', 'collection' => 'Collection', 'delivery' => 'Local delivery'][$o->type] ?? ucfirst($o->type) }}@if ($o->collect_at && $o->type !== 'post') · {{ $o->type === 'delivery' ? 'deliver' : 'collect' }} {{ $o->collect_at->format('D j M, g:ia') }}@endif</p>
    </div>

    @foreach ($boxes as $b)
      <section class="od-block" @if ($b['p']) id="sub-{{ $b['p']->seq }}" @endif>
        <div class="od-block-head">
          <b>@if ($b['sent'])✓ {{ $o->type === 'post' ? __('Sent') : __('Done') }}@elseif ($b['packed']) {{ __('Packed') }} @else {{ __('To pack') }} @endif @if ($b['title'])· {{ $b['title'] }}@endif</b>
          <div class="row" style="gap:6px;flex-wrap:wrap">
            @if (! $b['sent'] && $o->status !== 'cancelled')
              @if ($b['p'])
                @unless ($b['packed'])<form method="post" action="{{ route('app.shop-orders.parcel.packed', [$r, $o, $b['p']->id]) }}">@csrf<button class="btn btn-ghost btn-sm">{{ __('Mark as packed') }}</button></form>@endunless
              @elseif (in_array($o->status, ['new', 'preparing'], true) && ! $o->packed_at)
                <form method="post" action="{{ route('app.shop-orders.packed', [$r, $o]) }}">@csrf<button class="btn btn-ghost btn-sm">{{ $o->type === 'post' ? __('Mark as packed') : __('Packed: tell them it’s ready') }}</button></form>
              @endif
              @if ($o->status === 'ready' && $o->type !== 'post' && ! $b['p'])
                <form method="post" action="{{ route('app.shop-orders.done', [$r, $o]) }}">@csrf<button class="btn btn-primary btn-sm">{{ $o->type === 'delivery' ? __('Delivered') : __('Collected') }}{{ $o->paid !== 'paid' ? __(' and paid') : '' }}</button></form>
              @endif
            @endif
          </div>
        </div>
        <div class="od-card">
          @if ($b['service'] || $b['to'])<p class="od-ship">🚚 {{ $b['service'] ?: __('By post') }}@if ($b['to']) · {{ $b['to'] }}@endif</p>@endif
          @if ($o->type === 'post' && ! $b['sent'])<p class="od-msg">{{ __('📅 Dispatch :v1', ['v1' => ($b['on'] ? 'on ' . $b['on']->format('l j F') : 'as soon as possible')]) }}</p>@endif
          @if ($b['msg'])<p class="od-msg">{{ __('Gift message: “:v1”', ['v1' => ($b['msg'])]) }}</p>@endif
          @foreach ($b['items'] as $i)
            @php $mi = $photos[$i->menu_item_id] ?? null; $ph = $mi?->photoUrl(); @endphp
            <div class="od-item">
              <span class="od-thumb">@if ($ph)<img src="{{ $ph }}" alt="">@endif</span>
              <div class="od-item-main"><b>{{ $i->name }}</b>@if ($mi?->sku)<small class="muted">{{ __('SKU :v1', ['v1' => ($mi->sku)]) }}</small>@endif
                @if ($i->options)<small>{{ implode(', ', $i->options) }}</small>@endif
                @if ($i->notes && ! $b['msg'])<small>“{{ $i->notes }}”</small>@endif</div>
              <span class="od-qty">{{ $money($i->unit_pence) }} × {{ $i->qty }}</span>
              <b class="od-line">{{ $money($i->lineTotal()) }}</b>
            </div>
          @endforeach
          @if ($b['sent'])
            <p class="muted od-foot">{{ __('Sent :v1:v2:v3', ['v1' => ($when($b['sent'])), 'v2' => ($b['carrier'] ? ' with ' . $b['carrier'] : ''), 'v3' => ($b['tracking'] ? ' · tracking ' . $b['tracking'] : '')]) }}</p>
          @elseif ($o->type === 'post' && $o->status !== 'cancelled')
            <form method="post" action="{{ $b['p'] ? route('app.shop-orders.parcel.sent', [$r, $o, $b['p']->id]) : route('app.shop-orders.sent', [$r, $o]) }}" class="od-send">@csrf
              <label class="field" style="margin:0"><span>{{ __('Courier') }}</span><input class="input" name="carrier" maxlength="40" list="carriers" placeholder="{{ $b['service'] ?: 'Royal Mail' }}"></label>
              <label class="field" style="margin:0"><span>{{ __('Tracking number') }}</span><input class="input" name="tracking" maxlength="80"></label>
              <button class="btn btn-primary btn-sm">{{ __('Mark as sent: email the tracking') }}</button>
            </form>
          @endif
        </div>
      </section>
    @endforeach

    @if ($part)
      @php $pv = $part->items()->sum(fn ($i) => $i->lineTotal()); $pShip = collect((array) $o->shipping)->firstWhere('name', $part->service); @endphp
      <section class="od-block">
        <div class="od-block-head"><b>{{ $pay[0] }}</b></div>
        <div class="od-card od-sums">
          <div><span>{{ __('This part') }}</span><span>{{ (int) $part->items()->sum('qty') }} {{ (int) $part->items()->sum('qty') === 1 ? 'item' : 'items' }}</span><b>{{ $money($pv) }}</b></div>
          @if ($pShip)<div><span>{{ __('Shipping') }}</span><span>{{ $pShip['name'] }}</span><b>{{ $money($pShip['price']) }}</b></div>@endif
          <div class="od-paid"><span>{{ __('Order #:v1', ['v1' => ($o->number)]) }}</span><span>{{ __(':v1 for the whole order', ['v1' => ($o->paid === 'paid' ? 'Paid' : 'To pay')]) }}</span><b>{{ $money($o->total_pence) }}</b></div>
        </div>
      </section>
    @else
    <section class="od-block">
      <div class="od-block-head"><b>{{ $pay[0] }}</b>
        @if ($mgr && $o->status !== 'cancelled')
          <details class="mini"><summary class="btn btn-ghost btn-sm">{{ __('Refund…') }}</summary>
            <div class="mini-pop" style="min-width:280px;right:0;left:auto">
              <form method="post" action="{{ route('app.shop-orders.refund', [$r, $o]) }}">@csrf
                @php $card = $o->stripe_pi && $o->paid === 'paid' ? max(0, $o->dueOnline() - (int) $o->refunded_pence) : 0; @endphp
                <p style="margin:0 0 8px;font-size:13.5px">{{ $card ? 'Paid by card: ' . $money($card) . ' can be refunded.' : __('Nothing was paid by card.') }}@if ($o->voucher_pence) {{ __(':v1 went on a gift voucher: it goes back on the voucher.', ['v1' => ($money($o->voucher_pence))]) }}@endif</p>
                @if ($card)<label class="field"><span>{{ __('Part refund (£)') }}</span><input type="number" name="amount" min="0.01" max="{{ $card / 100 }}" step="0.01"></label>@endif
                <label class="field"><span>{{ __('Reason') }} <small>{{ __('(for your records)') }}</small></span><input name="note" maxlength="200"></label>
                @if ($card)<button class="btn btn-ghost btn-sm">{{ __('Refund this amount') }}</button>@endif
                <hr style="border:0;border-top:1px solid var(--line);margin:10px 0">
                <label class="check"><input type="checkbox" name="restock" value="1" checked> {{ __('Put the stock back') }}</label>
                <button class="btn btn-danger btn-sm" name="full" value="1" style="margin-top:6px">{{ __('Cancel and refund everything') }}</button>
              </form>
            </div>
          </details>
        @endif
      </div>
      <div class="od-card od-sums">
        <div><span>{{ __('Subtotal') }}</span><span>{{ (int) $o->items->sum('qty') }} {{ (int) $o->items->sum('qty') === 1 ? 'item' : 'items' }}</span><b>{{ $money($o->itemsTotal()) }}</b></div>
        @foreach ($o->adjustments() as [$al, $ap])<div><span>{{ $al }}</span><span></span><b>{{ $ap < 0 ? '−' . $money(-$ap) : $money($ap) }}</b></div>@endforeach
        @if ($o->delivery_fee_pence)<div><span>{{ __('Delivery') }}</span><span></span><b>{{ $money($o->delivery_fee_pence) }}</b></div>@endif
        @foreach ($vl as $rt => [$vg, $vv])<div><span>{{ $tax }}</span><span>{{ __(':v1% on :v2', ['v1' => ($rt), 'v2' => ($money($vg))]) }}</span><b class="muted">{{ __(':v1 included', ['v1' => ($money($vv))]) }}</b></div>@endforeach
        <div class="od-total"><span>{{ __('Total') }}</span><span></span><b>{{ $money($o->total_pence) }}</b></div>
        <div class="od-paid"><span>{{ $o->paid === 'paid' ? __('Paid') : __('To pay') }}</span><span>{{ $o->stripe_pi ? __('Card') : ($o->voucher_pence ? __('Gift voucher') : '') }}</span><b>{{ $money($o->paid === 'paid' ? $o->dueOnline() : $o->total_pence) }}</b></div>
        @if ($o->refunded_pence)<div class="neg"><span>{{ __('Refunded') }}</span><span>{{ $o->refund_note }}</span><b>−{{ $money($o->refunded_pence) }}</b></div>@endif
      </div>
    </section>

    @endif
    <section class="od-block">
      <div class="od-block-head"><b>{{ __('Timeline') }}</b></div>
      <ol class="od-timeline">@foreach ($events as [$t, $what])<li><span>{{ $what }}</span><small class="muted">{{ $when($t) }}</small></li>@endforeach</ol>
    </section>
  </div>

  <aside class="od-side">
    <div class="od-side-card">
      <h2>@if ($cust)<a href="{{ route('app.guests.show', [$r, $cust]) }}">{{ $o->name }}</a>@else{{ $o->name }}@endif</h2>
      <p>🛒 {{ $custOrders }} {{ $custOrders === 1 ? 'order' : 'orders' }}@if ($cust && $cust->password) · {{ $cust->email_verified_at ? __('has an account') : __('account not confirmed yet') }}@endif</p>
      @if ($o->email)<p>✉ <a href="mailto:{{ $o->email }}">{{ $o->email }}</a></p>@endif
      @if ($o->phone)<p>☎ <a href="tel:{{ $o->phone }}">{{ $o->phone }}</a></p>@endif
    </div>
    <div class="od-side-card"><h3>{{ __('Notes') }}</h3><p class="{{ $o->notes ? '' : 'muted' }}">{{ $o->notes ?: __('No notes from the customer.') }}</p></div>
    @if (in_array($o->type, ['post', 'delivery'], true))
      <div class="od-side-card"><h3>{{ $parcels->count() > 1 ? __('Shipping addresses') : __('Shipping address') }}</h3>@if ($part && $part->message)<p class="muted" style="font-size:13px">{{ __('Gift message: “:v1”', ['v1' => ($part->message)]) }}</p>@endif
        @if ($parcels->count())
          @foreach ($parcels->unique(fn ($p) => $p->addressLine()) as $p)<p class="od-addr">{!! nl2br(e(implode("\n", array_filter([$p->ship_to['name'] ?? '', $p->ship_to['address'] ?? '', $p->ship_to['town'] ?? '', $p->ship_to['county'] ?? '', $p->ship_to['postcode'] ?? '', 'United Kingdom'])))) !!}</p>@endforeach
        @else
          @php $st = (array) ($o->items->first()?->ship_to ?? []); @endphp
          <p class="od-addr">{!! nl2br(e(implode("\n", array_filter([$st['name'] ?? $o->name, $o->address, $o->town, $st['county'] ?? '', $o->postcode, 'United Kingdom'])))) !!}</p>
        @endif
      </div>
    @endif
    @if ($o->billing)
      <div class="od-side-card"><h3>{{ __('Billing address') }}</h3><p class="od-addr">{!! nl2br(e(implode("\n", array_filter([$o->billing['name'] ?? '', $o->billing['address'] ?? '', $o->billing['town'] ?? '', $o->billing['county'] ?? '', $o->billing['postcode'] ?? '', 'United Kingdom'])))) !!}</p></div>
    @endif
    @if ($o->discount_code_id || $o->voucher_id || $o->loyalty_card_id)
      <div class="od-side-card"><h3>{{ __('Money off') }}</h3>@foreach ($o->adjustments() as [$al, $ap])@if ($ap < 0)<p>{{ $al }}: −{{ $money(-$ap) }}</p>@endif @endforeach</div>
    @endif
  </aside>
</div>
<datalist id="carriers"><option>{{ __('Royal Mail') }}</option><option>{{ __('DPD') }}</option><option>{{ __('Evri') }}</option><option>{{ __('Parcelforce') }}</option><option>{{ __('DHL') }}</option><option>{{ __('UPS') }}</option><option>{{ __('Yodel') }}</option><option>{{ __('APC') }}</option></datalist>
@endsection
