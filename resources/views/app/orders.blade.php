@extends('layouts.app')
@section('title', __('Orders'))
@section('heading', __('Orders'))
@php $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.orders.history', $r) }}">{{ __('All orders') }}</a>
  <button class="btn btn-ghost" type="button" data-fullscreen>{{ __('Full screen') }}</button>
@endsection
@section('content')
@if (! $s['ordering_on'] && ! $s['collection_on'] && ! $s['delivery_on'] && ! $s['kiosk_on'])
  <div class="notice notice-info">{{ __('Ordering is switched off. Turn on ordering at the table or collection in the settings below.') }}</div>
@endif
<div class="oboard" data-oboard data-feed="{{ route('app.orders.feed', $r) }}" data-status="{{ route('app.orders.status', [$r, '__ID__']) }}">
  <div class="ocol" data-col="new"><h2>{{ __('New') }} <span data-n="new"></span></h2><div data-list="new"></div></div>
  <div class="ocol" data-col="preparing"><h2>{{ __('Preparing') }} <span data-n="preparing"></span></h2><div data-list="preparing"></div></div>
  <div class="ocol" data-col="ready"><h2>{{ __('Ready') }} <span data-n="ready"></span></h2><div data-list="ready"></div></div>
</div>
<p class="muted" style="font-size:13px" data-ostate>{{ __('Loading…') }}</p>

@if ($s['collection_on'] || $s['delivery_on'])
  @php $today = $r->orderTimesToday(); $blocked = $r->blockedOrderTimes(); @endphp
  <div class="card ob-times" data-block-times data-url="{{ route('app.orders.block', $r) }}">
    <div class="ob-head">
      <div><h2 style="margin:0">{{ __('Collection times today') }}</h2><p class="muted" style="margin:2px 0 0;font-size:13.5px">{{ __('Too busy? Tap a time to stop guests choosing it. Tap again to open it. Everything opens again tomorrow.') }}</p></div>
      @if ($today)<div class="row" style="gap:8px;flex-wrap:wrap"><button type="button" class="btn btn-ghost btn-sm" data-block-next="30">{{ __('Block next 30 min') }}</button><button type="button" class="btn btn-ghost btn-sm" data-block-next="60">{{ __('Block next hour') }}</button><button type="button" class="btn btn-ghost btn-sm" data-block-all>{{ __('Block all') }}</button><button type="button" class="btn btn-ghost btn-sm" data-unblock-all>{{ __('Open all') }}</button></div>@endif
    </div>
    @if ($today)
      <div class="ob-slots">@foreach ($today as $t)<button type="button" class="ob-slot {{ in_array($t, $blocked, true) ? 'off' : '' }}" data-t="{{ $t }}" aria-pressed="{{ in_array($t, $blocked, true) ? 'true' : 'false' }}">{{ ltrim(\Carbon\Carbon::createFromFormat('H:i', $t)->format('g:ia'), '0') }}<small>{{ in_array($t, $blocked, true) ? __('Blocked') : __('Open') }}</small></button>@endforeach</div>
      <p class="muted" style="font-size:13px;margin:10px 0 0" data-block-msg></p>
    @else
      <p class="muted" style="margin:10px 0 0">{{ __('No collection times left today.') }}</p>
    @endif
  </div>
  <script>
  (function () {
    var box = document.querySelector('[data-block-times]'); if (!box) { return; }
    var csrf = (document.querySelector('meta[name=csrf-token]') || {}).content, msg = box.querySelector('[data-block-msg]');
    function slots() { return Array.prototype.slice.call(box.querySelectorAll('.ob-slot')); }
    function set(b, off) { b.classList.toggle('off', off); b.setAttribute('aria-pressed', off ? 'true' : 'false'); b.querySelector('small').textContent = off ? 'Blocked' : 'Open'; }
    function save() {
      var times = slots().filter(function (b) { return b.classList.contains('off'); }).map(function (b) { return b.getAttribute('data-t'); });
      var body = new FormData(); times.forEach(function (t) { body.append('times[]', t); });
      if (msg) { msg.textContent = 'Saving…'; }
      fetch(box.getAttribute('data-url'), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' }, body: body })
        .then(function (r) { if (!r.ok) { throw 0; } return r.json(); })
        .then(function (j) { if (msg) { msg.textContent = (j.blocked.length ? j.blocked.length + ' blocked, ' : 'None blocked, ') + j.open + ' open to guests. Saved ' + new Date().toTimeString().slice(0, 5) + '.'; } })
        .catch(function () { if (msg) { msg.textContent = 'Couldn’t save. Check the connection and try again.'; } });
    }
    box.addEventListener('click', function (e) {
      var b = e.target.closest('.ob-slot');
      if (b) { set(b, !b.classList.contains('off')); save(); return; }
      var n = e.target.closest('[data-block-next]');
      if (n) {
        var mins = +n.getAttribute('data-block-next'), now = new Date(), lim = now.getHours() * 60 + now.getMinutes() + mins;
        slots().forEach(function (s) { var p = s.getAttribute('data-t').split(':'); if (+p[0] * 60 + +p[1] <= lim) { set(s, true); } });
        save(); return;
      }
      if (e.target.closest('[data-block-all]')) { slots().forEach(function (s) { set(s, true); }); save(); return; }
      if (e.target.closest('[data-unblock-all]')) { slots().forEach(function (s) { set(s, false); }); save(); }
    });
  })();
  </script>
@endif

<div class="grid-2" style="gap:18px;align-items:start;margin-top:18px">
  <div class="card">
    <h2>{{ __('Get orders in') }}</h2>
    <p><b>{{ __('At the table:') }}</b> {{ __('print a QR code for each table. Guests scan it, order and (if you choose) pay on their phone.') }}</p>
    <a class="btn btn-ghost btn-sm" href="{{ route('app.orders.qr', $r) }}" target="_blank" rel="noopener">{{ __('Print table QR codes') }}</a>
    <p style="margin-top:14px"><b>{{ __('Collection and delivery:') }}</b> {{ __('share this link on your website and social media.') }}</p>
    <div class="row"><input class="input" readonly value="{{ route('public.order', $r) }}" onclick="this.select()" aria-label="{{ __('Collection ordering link') }}"><button class="btn btn-ghost btn-sm" type="button" data-copy="{{ route('public.order', $r) }}">{{ __('Copy') }}</button></div>
    @if ($r->allows('kiosk'))
    <p style="margin-top:14px"><b>{{ __('Kiosk:') }}</b> {{ __('a self-serve ordering screen for a tablet or touch screen in your restaurant.') }}</p>
    @if ($s['kiosk_on'] && $r->kioskUrl())
      <p class="muted" style="font-size:13px;margin:-4px 0 8px">{{ __('Open the kiosk link on the tablet and tap “Tap to order” to go full screen. Staff can leave full screen by tapping the top-right corner five times. Keep these links private: anyone with them can place orders.') }}</p>
      <div class="row" style="flex-wrap:wrap;gap:8px"><a class="btn btn-primary btn-sm" href="{{ $r->kioskUrl() }}" target="_blank" rel="noopener">{{ __('Open kiosk') }}</a><a class="btn btn-ghost btn-sm" href="{{ route('public.kiosk.screen', $s['kiosk_token']) }}" target="_blank" rel="noopener">{{ __('Order-number screen (for a TV)') }}</a><button class="btn btn-ghost btn-sm" type="button" data-copy="{{ $r->kioskUrl() }}">{{ __('Copy kiosk link') }}</button></div>
    @else
      <p class="muted" style="font-size:13px;margin:-4px 0 0">{{ __('Switch on the kiosk in the settings to get its link.') }}</p>
    @endif
    @endif
  </div>
  @if ($mgr)
    <form class="card" method="post" action="{{ route('app.orders.settings', $r) }}">@csrf
      <h2>{{ __('Ordering settings') }}</h2>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="ordering_on" value="1" @checked($s['ordering_on'])> {{ __('Take orders at the table (QR codes)') }}</label>
      <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="collection_on" value="1" @checked($s['collection_on'])> {{ __('Take orders for collection (today, during opening hours)') }}</label>
      @if ($r->allows('delivery'))<label class="switch" style="margin-bottom:12px"><input type="checkbox" name="delivery_on" value="1" @checked($s['delivery_on']) data-delivery-on> {{ __('Deliver orders (today, during opening hours)') }}</label>@else<input type="hidden" name="delivery_on" value="{{ $s['delivery_on'] ? 1 : 0 }}">@endif
      <div class="grid-2">
        <label class="field"><span>{{ __('Payment') }}</span><select name="order_pay">
          <option value="online" @selected($s['order_pay'] === 'online')>{{ __('Pay by card when ordering') }}</option>
          <option value="later" @selected($s['order_pay'] === 'later')>{{ __('Pay at the end / on collection') }}</option>
          <option value="either" @selected($s['order_pay'] === 'either')>{{ __('Guest chooses') }}</option></select></label>
        <label class="field"><span>{{ __('Collection: minutes’ notice') }}</span><input type="number" name="collection_lead" min="5" max="240" value="{{ $s['collection_lead'] }}"></label>
      </div>
      @include('app.partials.order-times')
      <div data-delivery-box @unless ($s['delivery_on']) hidden @endunless>
        <h3 style="margin:14px 0 4px">{{ __('Delivery') }}</h3>
        <label class="field" style="max-width:240px"><span>{{ __('Delivery: minutes’ notice') }}</span><input type="number" name="delivery_lead" min="10" max="300" value="{{ $s['delivery_lead'] }}"></label>
        <p class="muted" style="font-size:13px;margin:0 0 8px">{{ __('Add the areas you deliver to. Use postcode areas (CA), districts (CA1) or sectors (CA1 2), separated by commas. Each zone can have its own fee, minimum order and free-delivery amount.') }}</p>
        <div class="zones" data-zones>
          @php $zs = $s['delivery_zones'] ?: [['name' => __('Local'), 'areas' => '', 'fee' => 250, 'min' => 1500, 'free' => 0]]; @endphp
          @foreach ($zs as $i => $z)
            <div class="zone-row" data-zone>
              <input name="zones[{{ $i }}][name]" value="{{ $z['name'] }}" maxlength="60" placeholder="{{ __('Zone name') }}" aria-label="{{ __('Zone name') }}">
              <input name="zones[{{ $i }}][areas]" value="{{ $z['areas'] }}" maxlength="600" placeholder="{{ __('e.g. CA1, CA2, CA3 9') }}" aria-label="{{ __('Postcodes') }}">
              <label>@cur<input type="number" step="0.10" min="0" name="zones[{{ $i }}][fee]" value="{{ number_format($z['fee'] / 100, 2, '.', '') }}" aria-label="{{ __('Delivery fee') }}"><small>{{ __('fee') }}</small></label>
              <label>@cur<input type="number" step="1" min="0" name="zones[{{ $i }}][min]" value="{{ $z['min'] ? number_format($z['min'] / 100, 2, '.', '') : '' }}" aria-label="{{ __('Minimum order') }}"><small>{{ __('minimum') }}</small></label>
              <label>@cur<input type="number" step="1" min="0" name="zones[{{ $i }}][free]" value="{{ $z['free'] ? number_format($z['free'] / 100, 2, '.', '') : '' }}" aria-label="{{ __('Free delivery over') }}"><small>{{ __('free over') }}</small></label>
              <button type="button" class="btn btn-ghost btn-sm" data-zone-rm aria-label="{{ __('Remove zone') }}">✕</button>
            </div>
          @endforeach
        </div>
        <button type="button" class="btn btn-ghost btn-sm" data-zone-add style="margin:8px 0 14px">{{ __('+ Add a zone') }}</button>
      </div>
      @if ($r->allows('kiosk'))
      <h3 style="margin:16px 0 6px">{{ __('Kiosk') }}</h3>
      <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="kiosk_on" value="1" @checked($s['kiosk_on'])> {{ __('Self-serve kiosk (a tablet or touch screen in the restaurant)') }}</label>
      <div class="grid-2">
        <label class="field"><span>{{ __('Kiosk payment') }}</span><select name="kiosk_pay">
          <option value="counter" @selected($s['kiosk_pay'] === 'counter')>{{ __('Pay at the counter') }}</option>
          <option value="card" @selected($s['kiosk_pay'] === 'card') @disabled(! $stripeReady)>{{ __('Pay by card on the screen') }}</option>
          <option value="either" @selected($s['kiosk_pay'] === 'either') @disabled(! $stripeReady)>{{ __('Guest chooses') }}</option></select></label>
        <label class="field"><span>{{ __('Eat in or take away') }}</span><select name="kiosk_dine">
          <option value="ask" @selected($s['kiosk_dine'] === 'ask')>{{ __('Ask each guest') }}</option>
          <option value="takeaway" @selected($s['kiosk_dine'] === 'takeaway')>{{ __('Take away only') }}</option>
          <option value="eatin" @selected($s['kiosk_dine'] === 'eatin')>{{ __('Eat in only') }}</option></select></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>{{ __('Start again after (seconds with no taps)') }}</span><input type="number" name="kiosk_idle" min="30" max="600" value="{{ $s['kiosk_idle'] }}"></label>
        @if ($s['kiosk_token'])<label class="switch" style="align-self:end;margin-bottom:14px"><input type="checkbox" name="kiosk_reset" value="1"> {{ __('Make a new kiosk link (the old one stops working)') }}</label>@endif
      </div>
      @endif
      @unless ($stripeReady)<p class="muted" style="font-size:13px">{{ __('Card payments need Stripe connected (Settings → Deposits). Until then, orders are paid at the end.') }}</p>@endunless
      <label class="field"><span>{{ __('Order page layout') }}</span><select name="order_layout">
        <option value="auto" @selected(($s['order_layout'] ?? 'auto') === 'auto')>{{ __('Match my booking page (recommended)') }}</option>
        <option value="standard" @selected(($s['order_layout'] ?? 'auto') === 'standard')>{{ __('Standard: your menu in a card') }}</option>
        <option value="wide" @selected(($s['order_layout'] ?? 'auto') === 'wide')>{{ __('Across the page, like your menu: three columns of dishes') }}</option>
        <option value="modern" @selected(($s['order_layout'] ?? 'auto') === 'modern')>{{ __('Modern: big photo beside, like your booking page') }}</option>
      </select><small class="muted">{{ __('Modern uses the photo, colours and fonts of your booking page design. It applies to the collection and delivery page, not table or room ordering.') }}</small></label>
      <label class="field"><span>{{ __('Note at the top of the order page') }} <small>{{ __('(optional)') }}</small></span><input name="order_note" value="{{ $s['order_note'] }}" maxlength="300" placeholder="{{ __('e.g. Food is served from 12 till 9') }}"></label>
      <p class="muted" style="font-size:13px">{{ __('Guests order from your visible menus (not set menus), using the prices on each dish. Mark dishes sold out in Menu.') }}</p>
      <button class="btn btn-primary">{{ __('Save') }}</button>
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
