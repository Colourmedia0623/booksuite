@extends('layouts.app')
@section('title', 'Orders')
@section('heading', 'Orders')
@php $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.orders.history', $r) }}">All orders</a>
  <button class="btn btn-ghost" type="button" data-fullscreen>Full screen</button>
@endsection
@section('content')
@if (! $s['ordering_on'] && ! $s['collection_on'] && ! $s['delivery_on'] && ! $s['kiosk_on'])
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
    <p style="margin-top:14px"><b>Collection and delivery:</b> share this link on your website and social media.</p>
    <div class="row"><input class="input" readonly value="{{ route('public.order', $r) }}" onclick="this.select()" aria-label="Collection ordering link"><button class="btn btn-ghost btn-sm" type="button" data-copy="{{ route('public.order', $r) }}">Copy</button></div>
    @if ($r->allows('kiosk'))
    <p style="margin-top:14px"><b>Kiosk:</b> a self-serve ordering screen for a tablet or touch screen in your restaurant.</p>
    @if ($s['kiosk_on'] && $r->kioskUrl())
      <p class="muted" style="font-size:13px;margin:-4px 0 8px">Open the kiosk link on the tablet and tap “Tap to order” to go full screen. Staff can leave full screen by tapping the top-right corner five times. Keep these links private: anyone with them can place orders.</p>
      <div class="row" style="flex-wrap:wrap;gap:8px"><a class="btn btn-primary btn-sm" href="{{ $r->kioskUrl() }}" target="_blank" rel="noopener">Open kiosk</a><a class="btn btn-ghost btn-sm" href="{{ route('public.kiosk.screen', $s['kiosk_token']) }}" target="_blank" rel="noopener">Order-number screen (for a TV)</a><button class="btn btn-ghost btn-sm" type="button" data-copy="{{ $r->kioskUrl() }}">Copy kiosk link</button></div>
    @else
      <p class="muted" style="font-size:13px;margin:-4px 0 0">Switch on the kiosk in the settings to get its link.</p>
    @endif
    @endif
  </div>
  @if ($mgr)
    <form class="card" method="post" action="{{ route('app.orders.settings', $r) }}">@csrf
      <h2>Ordering settings</h2>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="ordering_on" value="1" @checked($s['ordering_on'])> Take orders at the table (QR codes)</label>
      <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="collection_on" value="1" @checked($s['collection_on'])> Take orders for collection (today, during opening hours)</label>
      @if ($r->allows('delivery'))<label class="switch" style="margin-bottom:12px"><input type="checkbox" name="delivery_on" value="1" @checked($s['delivery_on']) data-delivery-on> Deliver orders (today, during opening hours)</label>@else<input type="hidden" name="delivery_on" value="{{ $s['delivery_on'] ? 1 : 0 }}">@endif
      <div class="grid-2">
        <label class="field"><span>Payment</span><select name="order_pay">
          <option value="online" @selected($s['order_pay'] === 'online')>Pay by card when ordering</option>
          <option value="later" @selected($s['order_pay'] === 'later')>Pay at the end / on collection</option>
          <option value="either" @selected($s['order_pay'] === 'either')>Guest chooses</option></select></label>
        <label class="field"><span>Collection: minutes’ notice</span><input type="number" name="collection_lead" min="5" max="240" value="{{ $s['collection_lead'] }}"></label>
      </div>
      @php $oh = old('order_hours', $s['order_hours'] ?? []); $ownTimes = old('order_times', $s['order_times'] ?? 'booking') === 'own'; @endphp
      <h3 style="margin:14px 0 4px">Collection and delivery times</h3>
      <div class="seg" style="margin-bottom:10px">
        <label><input type="radio" name="order_times" value="booking" @checked(! $ownTimes) data-times-mode> Same as table bookings</label>
        <label><input type="radio" name="order_times" value="own" @checked($ownTimes) data-times-mode> Set our own times</label>
      </div>
      <p class="muted" style="font-size:13px;margin:0 0 8px" data-times-booking @if ($ownTimes) hidden @endif>Guests can choose a time from your first table booking until an hour after your last, each day you take bookings.</p>
      <div data-times-own @unless ($ownTimes) hidden @endunless>
        <p class="muted" style="font-size:13px;margin:0 0 6px">The first and last time guests can collect (or have it delivered) each day. Leave a day empty if you don’t do collection that day. The notice above still applies.</p>
        @error('order_hours')<p class="err">{{ $message }}</p>@enderror
        @foreach (\App\Models\ServicePeriod::DAYS as $day => $label)
          <div class="hours-day" data-day="{{ $day }}">
            <div class="hours-label"><b>{{ $label }}</b>@if (! $loop->last)<button type="button" class="hours-copy" data-copy-down>Copy to the days below</button>@endif</div>
            <div>
              @for ($i = 0; $i < 2; $i++)
                <div class="period"><input type="time" step="300" name="order_hours[{{ $day }}][{{ $i }}][from]" value="{{ $oh[$day][$i]['from'] ?? '' }}" aria-label="{{ $label }} from"> to <input type="time" step="300" name="order_hours[{{ $day }}][{{ $i }}][until]" value="{{ $oh[$day][$i]['until'] ?? '' }}" aria-label="{{ $label }} until"></div>
              @endfor
            </div>
          </div>
        @endforeach
        <label class="field" style="max-width:240px;margin-top:10px"><span>Times every</span><select name="order_interval">@foreach ([5, 10, 15, 20, 30] as $m)<option value="{{ $m }}" @selected((int) old('order_interval', $s['order_interval'] ?? 15) === $m)>{{ $m }} minutes</option>@endforeach</select></label>
      </div>
      @include('partials.hours-copy')
      <script>
      document.addEventListener('change', function (e) {
        if (!e.target.matches('[data-times-mode]')) { return; }
        var own = e.target.value === 'own';
        document.querySelector('[data-times-own]').hidden = !own;
        document.querySelector('[data-times-booking]').hidden = own;
      });
      </script>
      <div data-delivery-box @unless ($s['delivery_on']) hidden @endunless>
        <h3 style="margin:14px 0 4px">Delivery</h3>
        <label class="field" style="max-width:240px"><span>Delivery: minutes’ notice</span><input type="number" name="delivery_lead" min="10" max="300" value="{{ $s['delivery_lead'] }}"></label>
        <p class="muted" style="font-size:13px;margin:0 0 8px">Add the areas you deliver to. Use postcode areas (CA), districts (CA1) or sectors (CA1 2), separated by commas. Each zone can have its own fee, minimum order and free-delivery amount.</p>
        <div class="zones" data-zones>
          @php $zs = $s['delivery_zones'] ?: [['name' => 'Local', 'areas' => '', 'fee' => 250, 'min' => 1500, 'free' => 0]]; @endphp
          @foreach ($zs as $i => $z)
            <div class="zone-row" data-zone>
              <input name="zones[{{ $i }}][name]" value="{{ $z['name'] }}" maxlength="60" placeholder="Zone name" aria-label="Zone name">
              <input name="zones[{{ $i }}][areas]" value="{{ $z['areas'] }}" maxlength="600" placeholder="e.g. CA1, CA2, CA3 9" aria-label="Postcodes">
              <label>@cur<input type="number" step="0.10" min="0" name="zones[{{ $i }}][fee]" value="{{ number_format($z['fee'] / 100, 2, '.', '') }}" aria-label="Delivery fee"><small>fee</small></label>
              <label>@cur<input type="number" step="1" min="0" name="zones[{{ $i }}][min]" value="{{ $z['min'] ? number_format($z['min'] / 100, 2, '.', '') : '' }}" aria-label="Minimum order"><small>minimum</small></label>
              <label>@cur<input type="number" step="1" min="0" name="zones[{{ $i }}][free]" value="{{ $z['free'] ? number_format($z['free'] / 100, 2, '.', '') : '' }}" aria-label="Free delivery over"><small>free over</small></label>
              <button type="button" class="btn btn-ghost btn-sm" data-zone-rm aria-label="Remove zone">✕</button>
            </div>
          @endforeach
        </div>
        <button type="button" class="btn btn-ghost btn-sm" data-zone-add style="margin:8px 0 14px">+ Add a zone</button>
      </div>
      @if ($r->allows('kiosk'))
      <h3 style="margin:16px 0 6px">Kiosk</h3>
      <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="kiosk_on" value="1" @checked($s['kiosk_on'])> Self-serve kiosk (a tablet or touch screen in the restaurant)</label>
      <div class="grid-2">
        <label class="field"><span>Kiosk payment</span><select name="kiosk_pay">
          <option value="counter" @selected($s['kiosk_pay'] === 'counter')>Pay at the counter</option>
          <option value="card" @selected($s['kiosk_pay'] === 'card') @disabled(! $stripeReady)>Pay by card on the screen</option>
          <option value="either" @selected($s['kiosk_pay'] === 'either') @disabled(! $stripeReady)>Guest chooses</option></select></label>
        <label class="field"><span>Eat in or take away</span><select name="kiosk_dine">
          <option value="ask" @selected($s['kiosk_dine'] === 'ask')>Ask each guest</option>
          <option value="takeaway" @selected($s['kiosk_dine'] === 'takeaway')>Take away only</option>
          <option value="eatin" @selected($s['kiosk_dine'] === 'eatin')>Eat in only</option></select></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>Start again after (seconds with no taps)</span><input type="number" name="kiosk_idle" min="30" max="600" value="{{ $s['kiosk_idle'] }}"></label>
        @if ($s['kiosk_token'])<label class="switch" style="align-self:end;margin-bottom:14px"><input type="checkbox" name="kiosk_reset" value="1"> Make a new kiosk link (the old one stops working)</label>@endif
      </div>
      @endif
      @unless ($stripeReady)<p class="muted" style="font-size:13px">Card payments need Stripe connected (Settings → Deposits). Until then, orders are paid at the end.</p>@endunless
      <label class="field"><span>Order page layout</span><select name="order_layout">
        <option value="standard" @selected(($s['order_layout'] ?? 'standard') === 'standard')>Standard: your menu in a card</option>
        <option value="modern" @selected(($s['order_layout'] ?? 'standard') === 'modern')>Modern: big photo beside, like your booking page</option>
      </select><small class="muted">Modern uses the photo, colours and fonts of your booking page design. It applies to the collection and delivery page, not table or room ordering.</small></label>
      <label class="field"><span>Note at the top of the order page <small>(optional)</small></span><input name="order_note" value="{{ $s['order_note'] }}" maxlength="300" placeholder="e.g. Food is served from 12 till 9"></label>
      <p class="muted" style="font-size:13px">Guests order from your visible menus (not set menus), using the prices on each dish. Mark dishes sold out in Menu.</p>
      <button class="btn btn-primary">Save</button>
    </form>
  @endif
</div>
@endsection
@push('scripts')
<script>
(function () {
  var on = document.querySelector('[data-delivery-on]'), box = document.querySelector('[data-delivery-box]'), list = document.querySelector('[data-zones]');
  if (!on || !list) { return; }
  on.addEventListener('change', function () { box.hidden = !on.checked; });
  function renumber() { list.querySelectorAll('[data-zone]').forEach(function (row, i) { row.querySelectorAll('input').forEach(function (inp) { inp.name = inp.name.replace(/zones\[\d+\]/, 'zones[' + i + ']'); }); }); }
  document.querySelector('[data-zone-add]').addEventListener('click', function () {
    var rows = list.querySelectorAll('[data-zone]'); if (rows.length >= 20) { return; }
    var c = rows[rows.length - 1].cloneNode(true); c.querySelectorAll('input').forEach(function (i) { i.value = ''; }); list.appendChild(c); renumber(); c.querySelector('input').focus();
  });
  list.addEventListener('click', function (e) {
    var b = e.target.closest('[data-zone-rm]'); if (!b) { return; }
    var rows = list.querySelectorAll('[data-zone]');
    if (rows.length > 1) { b.closest('[data-zone]').remove(); } else { b.closest('[data-zone]').querySelectorAll('input').forEach(function (i) { i.value = ''; }); }
    renumber();
  });
})();
</script>
<script src="{{ asset('assets/orders-board.js') }}?v={{ @filemtime(public_path('assets/orders-board.js')) }}"></script>
@endpush
