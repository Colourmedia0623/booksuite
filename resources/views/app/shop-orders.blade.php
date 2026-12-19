@extends('layouts.app')
@section('title', 'Shop orders')
@section('heading', 'Shop orders')
@php $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); $money = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.shop-orders.pick', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'print']) Picking list</a>
@endsection
@section('content')
@if (isset($single))
  <p style="margin:0 0 12px"><a href="{{ route('app.shop-orders', $r) }}">← All shop orders</a></p>
@else
<div class="row" style="justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px">
  <nav class="tabs">
    @foreach (\App\Http\Controllers\App\ShopOrdersController::TABS as $k => $label)
      <a href="{{ route('app.shop-orders.board', [$r, 'tab' => $k, 'shop' => request('shop')]) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $label }}@if (isset($counts[$k]) && $counts[$k]) ({{ $counts[$k] }})@endif</a>
    @endforeach
  </nav>
  @if ($shops->count() > 1)
    <form method="get" class="row prod-search"><input type="hidden" name="tab" value="{{ $tab }}"><select class="input" name="shop" onchange="this.form.submit()"><option value="">Every shop</option>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected((int) request('shop') === $s->id)>{{ $s->name }}</option>@endforeach</select></form>
  @endif
</div>
@endif
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif

@if ($tab === 'pack' && $orders->count() && ! isset($single))
  <form method="get" action="{{ route('app.shop-orders.pick', $r) }}" target="_blank" class="row" style="gap:8px;align-items:center;margin-bottom:10px" data-pickform>
    <span class="muted" style="font-size:13.5px">Tick orders for a picking list of just those, or print the list for everything to pack.</span>
    <button class="btn btn-ghost btn-sm">@include('partials.icon', ['name' => 'print']) Picking list for ticked</button>
  </form>
@endif

@forelse ($orders as $o)
  <div class="card shoporder" id="order-{{ $o->id }}">
    <div class="row" style="justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:flex-start">
      <div>
        @if ($tab === 'pack')<input type="checkbox" form="" data-pick value="{{ $o->id }}" aria-label="Tick order {{ $o->number }}" style="margin-right:6px">@endif
        <b style="font-size:17px">Order #{{ $o->number }}</b>
        <span class="badge">{{ $o->shop?->name ?? 'Shop' }}</span>
        <span class="badge {{ $o->type === 'post' ? 'badge-pending' : '' }}">{{ ['post' => 'By post', 'collection' => 'Collect', 'delivery' => 'Local delivery'][$o->type] ?? ucfirst($o->type) }}</span>
        @if ($o->paid === 'paid')<span class="badge badge-confirmed">Paid</span>@elseif ($o->paid === 'refunded')<span class="badge badge-cancelled">Refunded</span>@else<span class="badge badge-pending">To pay {{ $o->type === 'post' ? '' : 'on collection' }}</span>@endif
        @php $cust = $o->email ? \App\Models\Guest::where('restaurant_id', $o->restaurant_id)->whereRaw('LOWER(email) = ?', [strtolower($o->email)])->first() : null; @endphp
        <div class="muted" style="font-size:13.5px;margin-top:4px">@if ($cust)<a href="{{ route('app.guests.show', [$r, $cust]) }}">{{ $o->name }}</a>@if ($cust->hasAccount()) <span class="badge">Account</span>@endif @else{{ $o->name }}@endif · {{ $o->email }}{{ $o->phone ? ' · ' . $o->phone : '' }} · placed {{ ($o->placed_at ?? $o->created_at)->timezone(config('app.timezone'))->format('j M, H:i') }}</div>
        @if ($o->type === 'post')<div style="font-size:14px;margin-top:4px">📦 {{ $o->address }}, {{ $o->town }} {{ $o->postcode }}</div>
        @elseif ($o->collect_at)<div style="font-size:14px;margin-top:4px">{{ $o->type === 'delivery' ? 'Deliver' : 'Collect' }} {{ $o->collect_at->format('D j M, g:ia') }}{{ $o->type === 'delivery' ? ' · ' . $o->address . ', ' . $o->postcode : '' }}</div>@endif
      </div>
      <div style="text-align:right"><b style="font-size:17px">{{ $money($o->total_pence) }}</b>@if ($o->refunded_pence)<div class="neg" style="font-size:13px">{{ $money($o->refunded_pence) }} refunded</div>@endif</div>
    </div>
    <table class="dtable" style="margin:10px 0">
      @foreach ($o->parcels->count() ? [] : $o->items as $i)<tr><td style="width:60px"><b>{{ $i->qty }} ×</b></td><td>{{ $i->name }}@if ($i->options)<br><small class="muted">{{ implode(', ', $i->options) }}</small>@endif @if ($i->notes)<br><small>“{{ $i->notes }}”</small>@endif @if ($i->shipLine())<br><small><b>Send to:</b> {{ $i->shipLine() }}</small>@endif</td><td style="text-align:right">{{ $money($i->unit_pence * $i->qty) }}</td></tr>@endforeach
      @foreach ($o->adjustments() as [$al, $ap])<tr><td></td><td class="muted">{{ $al }}</td><td style="text-align:right" class="muted">{{ $ap < 0 ? '−' . $money(-$ap) : $money($ap) }}</td></tr>@endforeach
    </table>
    @if ($o->notes)<p style="margin:0 0 10px"><b>Note:</b> {{ $o->notes }}</p>@endif
    @if (count((array) ($o->shipping ?? [])) === 1)<p style="margin:0 0 10px;font-size:14px"><b>Shipping:</b> {{ $o->shipping[0]['name'] }}</p>@endif
    @if ($o->billingLine())<p style="margin:0 0 10px;font-size:14px"><b>Billing address:</b> {{ $o->billingLine() }}</p>@endif
    @if ($o->parcels->count())
      <p style="margin:0 0 6px;font-size:14px"><b>Split into {{ $o->parcels->count() }} sub-orders</b> · {{ $o->parcels->whereNotNull('dispatched_at')->count() }} sent</p>
      @foreach ($o->parcels as $p)
        <div class="subord {{ $p->dispatched_at ? 'is-sent' : '' }}">
          <div class="row" style="justify-content:space-between;gap:8px;flex-wrap:wrap">
            <b>Sub-order #{{ $p->number() }}</b>
            <span>@if ($p->dispatched_at)<span class="badge badge-confirmed">Sent {{ $p->dispatched_at->format('j M') }}</span>@elseif ($p->packed_at)<span class="badge">Packed</span>@else<span class="badge badge-pending">To pack</span>@endif</span>
          </div>
          <div style="font-size:14px;margin:4px 0">📦 {{ $p->addressLine() }}@if ($p->service) · <b>{{ $p->service }}</b>@endif</div>
          @if ($p->message)<div style="font-size:14px;margin:0 0 4px">Gift message: “{{ $p->message }}”</div>@endif
          <ul style="margin:4px 0 8px 18px;padding:0;font-size:14px">@foreach ($p->items() as $i)<li>{{ $i->qty }} × {{ $i->name }}@if ($i->options) <small class="muted">({{ implode(', ', $i->options) }})</small>@endif</li>@endforeach</ul>
          @if ($p->dispatched_at)<p class="muted" style="margin:0;font-size:13px">{{ $p->carrier ? 'With ' . $p->carrier : 'Sent' }}{{ $p->tracking ? ' · tracking ' . $p->tracking : '' }}</p>
          @elseif ($o->status !== 'cancelled' && $o->paid !== 'refunded')
            <div class="row" style="gap:8px;flex-wrap:wrap;align-items:flex-end">
              @unless ($p->packed_at)<form method="post" action="{{ route('app.shop-orders.parcel.packed', [$r, $o, $p->id]) }}">@csrf<button class="btn btn-ghost btn-sm">Packed</button></form>@endunless
              <form method="post" action="{{ route('app.shop-orders.parcel.sent', [$r, $o, $p->id]) }}" class="row" style="gap:6px;align-items:flex-end">@csrf
                <label class="field" style="margin:0"><span>Courier</span><input class="input" name="carrier" maxlength="40" list="carriers" placeholder="{{ $p->service ?: 'Royal Mail' }}" style="width:140px"></label>
                <label class="field" style="margin:0"><span>Tracking number</span><input class="input" name="tracking" maxlength="80" style="width:170px"></label>
                <button class="btn {{ $p->packed_at ? 'btn-primary' : 'btn-ghost' }} btn-sm">Sent: email the tracking</button>
              </form>
            </div>
          @endif
        </div>
      @endforeach
    @endif
    @if ($o->dispatched_at)<p class="muted" style="margin:0 0 10px">Sent {{ $o->dispatched_at->format('j M, H:i') }}{{ $o->carrier ? ' with ' . $o->carrier : '' }}{{ $o->tracking ? ' · tracking ' . $o->tracking : '' }}</p>@endif
    <div class="row" style="gap:8px;flex-wrap:wrap;align-items:flex-end">
      @if (in_array($o->status, ['new', 'preparing'], true) && ! $o->packed_at && ! $o->parcels->count())
        <form method="post" action="{{ route('app.shop-orders.packed', [$r, $o]) }}">@csrf<button class="btn btn-primary btn-sm">{{ $o->type === 'post' ? 'Packed' : 'Packed: tell them it’s ready' }}</button></form>
      @endif
      @if ($o->type === 'post' && ! $o->dispatched_at && $o->status !== 'cancelled' && ! $o->parcels->count())
        <form method="post" action="{{ route('app.shop-orders.sent', [$r, $o]) }}" class="row" style="gap:6px;align-items:flex-end">@csrf
          <label class="field" style="margin:0"><span>Courier</span><input class="input" name="carrier" maxlength="40" list="carriers" placeholder="Royal Mail" style="width:140px"></label>
          <label class="field" style="margin:0"><span>Tracking number</span><input class="input" name="tracking" maxlength="80" style="width:180px"></label>
          <button class="btn {{ $o->packed_at ? 'btn-primary' : 'btn-ghost' }} btn-sm">Sent: email the tracking</button>
        </form>
      @endif
      @if ($o->status === 'ready' && $o->type !== 'post')
        <form method="post" action="{{ route('app.shop-orders.done', [$r, $o]) }}">@csrf<button class="btn btn-primary btn-sm">{{ $o->type === 'delivery' ? 'Delivered' : 'Collected' }}{{ $o->paid !== 'paid' ? ' and paid' : '' }}</button></form>
      @endif
      @if ($mgr && $o->status !== 'cancelled')
        <details class="mini"><summary class="btn btn-ghost btn-sm">Refund…</summary>
          <div class="mini-pop" style="min-width:280px">
            <form method="post" action="{{ route('app.shop-orders.refund', [$r, $o]) }}">@csrf
              @php $card = $o->stripe_pi && $o->paid === 'paid' ? max(0, $o->dueOnline() - (int) $o->refunded_pence) : 0; @endphp
              <p style="margin:0 0 8px;font-size:13.5px">{{ $card ? 'Paid by card: ' . $money($card) . ' can be refunded.' : 'Nothing was paid by card.' }}@if ($o->voucher_pence) {{ $money($o->voucher_pence) }} went on a gift voucher: it goes back on the voucher with a full refund.@endif</p>
              @if ($card)<label class="field"><span>Part refund (£)</span><input type="number" name="amount" min="0.01" max="{{ $card / 100 }}" step="0.01"></label>@endif
              <label class="field"><span>Reason <small>(for your records)</small></span><input name="note" maxlength="200"></label>
              @if ($card)<button class="btn btn-ghost btn-sm">Refund this amount</button>@endif
              <hr style="border:0;border-top:1px solid var(--line);margin:10px 0">
              <label class="check"><input type="checkbox" name="restock" value="1" checked> Put the stock back</label>
              <button class="btn btn-danger btn-sm" name="full" value="1" style="margin-top:6px">Cancel and refund everything</button>
            </form>
          </div>
        </details>
      @endif
      <a class="btn btn-ghost btn-sm" href="{{ route('app.shop-orders.pick', [$r, 'o' => [$o->id]]) }}" target="_blank" rel="noopener">Packing slip</a>
    </div>
  </div>
@empty
  <div class="card" style="text-align:center;padding:30px"><p class="muted" style="margin:0">{{ $tab === 'pack' ? 'Nothing to pack. New shop orders arrive here.' : 'Nothing here yet.' }}</p></div>
@endforelse
{{ $orders->links('partials.pager') }}
<datalist id="carriers"><option>Royal Mail</option><option>DPD</option><option>Evri</option><option>Parcelforce</option><option>DHL</option><option>UPS</option><option>Yodel</option><option>APC</option></datalist>
<script>
(function () { var f = document.querySelector('[data-pickform]'); if (!f) { return; } f.addEventListener('submit', function () { f.querySelectorAll('input[name="o[]"]').forEach(function (x) { x.remove(); }); document.querySelectorAll('[data-pick]:checked').forEach(function (c) { var i = document.createElement('input'); i.type = 'hidden'; i.name = 'o[]'; i.value = c.value; f.appendChild(i); }); }); })();
</script>
@endsection
