@extends('layouts.app')
@section('title', __('Shop orders'))
@section('heading', __('Shop orders'))
@php $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); $money = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.shop-orders.pick', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'print']) {{ __('Picking list') }}</a>
@endsection
@section('content')
@if (isset($single))
  <p style="margin:0 0 12px"><a href="{{ route('app.shop-orders', $r) }}">{{ __('← All shop orders') }}</a></p>
@else
<div class="row" style="justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px">
  <nav class="tabs">
    @foreach (\App\Http\Controllers\App\ShopOrdersController::TABS as $k => $label)
      <a href="{{ route('app.shop-orders.board', [$r, 'tab' => $k, 'shop' => request('shop')]) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $label }}@if (isset($counts[$k]) && $counts[$k]) ({{ $counts[$k] }})@endif</a>
    @endforeach
  </nav>
  @if ($shops->count() > 1)
    <form method="get" class="row prod-search"><input type="hidden" name="tab" value="{{ $tab }}"><select class="input" name="shop" onchange="this.form.submit()"><option value="">{{ __('Every shop') }}</option>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected((int) request('shop') === $s->id)>{{ $s->name }}</option>@endforeach</select></form>
  @endif
</div>
@endif
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif

@if ($tab === 'pack' && $orders->count() && ! isset($single))
  <form method="get" action="{{ route('app.shop-orders.pick', $r) }}" target="_blank" class="row" style="gap:8px;align-items:center;margin-bottom:10px" data-pickform>
    <span class="muted" style="font-size:13.5px">{{ __('Tick orders for a picking list of just those, or print the list for everything to pack.') }}</span>
    <button class="btn btn-ghost btn-sm">@include('partials.icon', ['name' => 'print']) {{ __('Picking list for ticked') }}</button>
  </form>
@endif

@forelse ($orders as $o)
  <div class="card shoporder" id="order-{{ $o->id }}">
    <div class="row" style="justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:flex-start">
      <div>
        @if ($tab === 'pack')<input type="checkbox" form="" data-pick value="{{ $o->id }}" aria-label="Tick order {{ $o->number }}" style="margin-right:6px">@endif
        <b style="font-size:17px">{{ __('Order #:v1', ['v1' => ($o->number)]) }}</b>
        <span class="badge">{{ $o->shop?->name ?? __('Shop') }}</span>
        <span class="badge {{ $o->type === 'post' ? 'badge-pending' : '' }}">{{ ['post' => 'By post', 'collection' => 'Collect', 'delivery' => 'Local delivery'][$o->type] ?? ucfirst($o->type) }}</span>
        @if ($o->paid === 'paid')<span class="badge badge-confirmed">{{ __('Paid') }}</span>@elseif ($o->paid === 'refunded')<span class="badge badge-cancelled">{{ __('Refunded') }}</span>@else<span class="badge badge-pending">{{ __('To pay :v1', ['v1' => ($o->type === 'post' ? '' : 'on collection')]) }}</span>@endif
        @php $cust = $o->email ? \App\Models\Guest::where('restaurant_id', $o->restaurant_id)->whereRaw('LOWER(email) = ?', [strtolower($o->email)])->first() : null; @endphp
        <div class="muted" style="font-size:13.5px;margin-top:4px">@if ($cust)<a href="{{ route('app.guests.show', [$r, $cust]) }}">{{ $o->name }}</a>@if ($cust->hasAccount()) <span class="badge">{{ __('Account') }}</span>@endif @else{{ $o->name }}@endif {{ __('· :v1:v2 · placed :v3', ['v1' => ($o->email), 'v2' => ($o->phone ? ' · ' . $o->phone : ''), 'v3' => (($o->placed_at ?? $o->created_at)->timezone(config('app.timezone'))->format('j M, H:i'))]) }}</div>
        @if ($o->type === 'post')<div style="font-size:14px;margin-top:4px">📦 {{ $o->address }}, {{ $o->town }} {{ $o->postcode }}</div>
        @elseif ($o->collect_at)<div style="font-size:14px;margin-top:4px">{{ $o->type === 'delivery' ? __('Deliver') : __('Collect') }} {{ $o->collect_at->format('D j M, g:ia') }}{{ $o->type === 'delivery' ? ' · ' . $o->address . ', ' . $o->postcode : '' }}</div>@endif
      </div>
      <div style="text-align:right"><b style="font-size:17px">{{ $money($o->total_pence) }}</b>@if ($o->refunded_pence)<div class="neg" style="font-size:13px">{{ __(':v1 refunded', ['v1' => ($money($o->refunded_pence))]) }}</div>@endif</div>
    </div>
    <table class="dtable" style="margin:10px 0">
      @foreach ($o->parcels->count() ? [] : $o->items as $i)<tr><td style="width:60px"><b>{{ $i->qty }} ×</b></td><td>{{ $i->name }}@if ($i->options)<br><small class="muted">{{ implode(', ', $i->options) }}</small>@endif @if ($i->notes)<br><small>“{{ $i->notes }}”</small>@endif @if ($i->shipLine())<br><small><b>{{ __('Send to:') }}</b> {{ $i->shipLine() }}</small>@endif</td><td style="text-align:right">{{ $money($i->unit_pence * $i->qty) }}</td></tr>@endforeach
      @foreach ($o->adjustments() as [$al, $ap])<tr><td></td><td class="muted">{{ $al }}</td><td style="text-align:right" class="muted">{{ $ap < 0 ? '−' . $money(-$ap) : $money($ap) }}</td></tr>@endforeach
    </table>
    @if ($o->notes)<p style="margin:0 0 10px"><b>{{ __('Note:') }}</b> {{ $o->notes }}</p>@endif
    @if (count((array) ($o->shipping ?? [])) === 1)<p style="margin:0 0 10px;font-size:14px"><b>{{ __('Shipping:') }}</b> {{ $o->shipping[0]['name'] }}</p>@endif
    @if ($o->billingLine())<p style="margin:0 0 10px;font-size:14px"><b>{{ __('Billing address:') }}</b> {{ $o->billingLine() }}</p>@endif
    @if ($o->parcels->count())
      <p style="margin:0 0 6px;font-size:14px"><b>{{ __('Split into :v1 sub-orders', ['v1' => ($o->parcels->count())]) }}</b> {{ __('· :v1 sent', ['v1' => ($o->parcels->whereNotNull('dispatched_at')->count())]) }}</p>
      @foreach ($o->parcels as $p)
        <div class="subord {{ $p->dispatched_at ? 'is-sent' : '' }}">
          <div class="row" style="justify-content:space-between;gap:8px;flex-wrap:wrap">
            <b>{{ __('Sub-order #:v1', ['v1' => ($p->number())]) }}</b>
            <span>@if ($p->dispatched_at)<span class="badge badge-confirmed">{{ __('Sent :v1', ['v1' => ($p->dispatched_at->format('j M'))]) }}</span>@elseif ($p->packed_at)<span class="badge">{{ __('Packed') }}</span>@else<span class="badge badge-pending">{{ __('To pack') }}</span>@endif</span>
          </div>
          <div style="font-size:14px;margin:4px 0">📦 {{ $p->addressLine() }}@if ($p->service) · <b>{{ $p->service }}</b>@endif</div>
          @if ($p->message)<div style="font-size:14px;margin:0 0 4px">{{ __('Gift message: “:v1”', ['v1' => ($p->message)]) }}</div>@endif
          <ul style="margin:4px 0 8px 18px;padding:0;font-size:14px">@foreach ($p->items() as $i)<li>{{ $i->qty }} × {{ $i->name }}@if ($i->options) <small class="muted">({{ implode(', ', $i->options) }})</small>@endif</li>@endforeach</ul>
          @if ($p->dispatched_at)<p class="muted" style="margin:0;font-size:13px">{{ $p->carrier ? 'With ' . $p->carrier : __('Sent') }}{{ $p->tracking ? ' · tracking ' . $p->tracking : '' }}</p>
          @elseif ($o->status !== 'cancelled' && $o->paid !== 'refunded')
            <div class="row" style="gap:8px;flex-wrap:wrap;align-items:flex-end">
              @unless ($p->packed_at)<form method="post" action="{{ route('app.shop-orders.parcel.packed', [$r, $o, $p->id]) }}">@csrf<button class="btn btn-ghost btn-sm">{{ __('Packed') }}</button></form>@endunless
              <form method="post" action="{{ route('app.shop-orders.parcel.sent', [$r, $o, $p->id]) }}" class="row" style="gap:6px;align-items:flex-end">@csrf
                <label class="field" style="margin:0"><span>{{ __('Courier') }}</span><input class="input" name="carrier" maxlength="40" list="carriers" placeholder="{{ $p->service ?: 'Royal Mail' }}" style="width:140px"></label>
                <label class="field" style="margin:0"><span>{{ __('Tracking number') }}</span><input class="input" name="tracking" maxlength="80" style="width:170px"></label>
                <button class="btn {{ $p->packed_at ? 'btn-primary' : 'btn-ghost' }} btn-sm">{{ __('Sent: email the tracking') }}</button>
              </form>
            </div>
          @endif
        </div>
      @endforeach
    @endif
    @if ($o->dispatched_at)<p class="muted" style="margin:0 0 10px">{{ __('Sent :v1:v2:v3', ['v1' => ($o->dispatched_at->format('j M, H:i')), 'v2' => ($o->carrier ? ' with ' . $o->carrier : ''), 'v3' => ($o->tracking ? ' · tracking ' . $o->tracking : '')]) }}</p>@endif
    <div class="row" style="gap:8px;flex-wrap:wrap;align-items:flex-end">
      @if (in_array($o->status, ['new', 'preparing'], true) && ! $o->packed_at && ! $o->parcels->count())
        <form method="post" action="{{ route('app.shop-orders.packed', [$r, $o]) }}">@csrf<button class="btn btn-primary btn-sm">{{ $o->type === 'post' ? __('Packed') : __('Packed: tell them it’s ready') }}</button></form>
      @endif
      @if ($o->type === 'post' && ! $o->dispatched_at && $o->status !== 'cancelled' && ! $o->parcels->count())
        <form method="post" action="{{ route('app.shop-orders.sent', [$r, $o]) }}" class="row" style="gap:6px;align-items:flex-end">@csrf
          <label class="field" style="margin:0"><span>{{ __('Courier') }}</span><input class="input" name="carrier" maxlength="40" list="carriers" placeholder="{{ __('Royal Mail') }}" style="width:140px"></label>
          <label class="field" style="margin:0"><span>{{ __('Tracking number') }}</span><input class="input" name="tracking" maxlength="80" style="width:180px"></label>
          <button class="btn {{ $o->packed_at ? 'btn-primary' : 'btn-ghost' }} btn-sm">{{ __('Sent: email the tracking') }}</button>
        </form>
      @endif
      @if ($o->status === 'ready' && $o->type !== 'post')
        <form method="post" action="{{ route('app.shop-orders.done', [$r, $o]) }}">@csrf<button class="btn btn-primary btn-sm">{{ $o->type === 'delivery' ? __('Delivered') : __('Collected') }}{{ $o->paid !== 'paid' ? __(' and paid') : '' }}</button></form>
      @endif
      @if ($mgr && $o->status !== 'cancelled')
        <details class="mini"><summary class="btn btn-ghost btn-sm">{{ __('Refund…') }}</summary>
          <div class="mini-pop" style="min-width:280px">
            <form method="post" action="{{ route('app.shop-orders.refund', [$r, $o]) }}">@csrf
              @php $card = $o->stripe_pi && $o->paid === 'paid' ? max(0, $o->dueOnline() - (int) $o->refunded_pence) : 0; @endphp
              <p style="margin:0 0 8px;font-size:13.5px">{{ $card ? 'Paid by card: ' . $money($card) . ' can be refunded.' : __('Nothing was paid by card.') }}@if ($o->voucher_pence) {{ __(':v1 went on a gift voucher: it goes back on the voucher with a full refund.', ['v1' => ($money($o->voucher_pence))]) }}@endif</p>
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
      <a class="btn btn-ghost btn-sm" href="{{ route('app.shop-orders.pick', [$r, 'o' => [$o->id]]) }}" target="_blank" rel="noopener">{{ __('Packing slip') }}</a>
    </div>
  </div>
@empty
  <div class="card" style="text-align:center;padding:30px"><p class="muted" style="margin:0">{{ $tab === 'pack' ? __('Nothing to pack. New shop orders arrive here.') : __('Nothing here yet.') }}</p></div>
@endforelse
{{ $orders->links('partials.pager') }}
<datalist id="carriers"><option>{{ __('Royal Mail') }}</option><option>{{ __('DPD') }}</option><option>{{ __('Evri') }}</option><option>{{ __('Parcelforce') }}</option><option>{{ __('DHL') }}</option><option>{{ __('UPS') }}</option><option>{{ __('Yodel') }}</option><option>{{ __('APC') }}</option></datalist>
<script>
(function () { var f = document.querySelector('[data-pickform]'); if (!f) { return; } f.addEventListener('submit', function () { f.querySelectorAll('input[name="o[]"]').forEach(function (x) { x.remove(); }); document.querySelectorAll('[data-pick]:checked').forEach(function (c) { var i = document.createElement('input'); i.type = 'hidden'; i.name = 'o[]'; i.value = c.value; f.appendChild(i); }); }); })();
</script>
@endsection
