{{--
  The website's one checkout: everything in the basket (rooms, treatments, gift vouchers, a table, and the shop or
  takeaway order kept in this browser), each with its own options, then the guest's details once and one payment.
  BookSuite books each part through its own module, exactly as on its own checkout.
--}}
@php
  $bkCo = app(\App\Http\Controllers\Public\CheckoutController::class);
  $bkFake = $demo || $preview;
  if (request('paid') && request('session_id') && ! $bkFake) { $bkCo->returned(request(), $r); }
  $bkDone = request('paid') || request('done');
  $bkDoneList = $bkDone ? (array) session($bkCo->doneKey($r), []) : [];
  $bkRooms = \App\Support\SiteBuilder::has($r, 'stays') ? app(\App\Http\Controllers\Public\StayController::class)->siteBasket($r) : [];
  [$bkSpa, $bkSpaDue] = app(\App\Http\Controllers\Public\LeisureController::class)->basketPayNow($r);
  $bkVouchers = $bkCo->vouchers($r);
  $bkTable = $bkCo->table($r);
  $bkMoney = fn (int $p) => preg_replace('/\.00$/', '', \App\Models\Booking::money($p));
  $bkOnline = $r->takesOrderPayments();
  // Paid now besides any order: rooms, treatments paid online, vouchers, a table deposit.
  $bkPays = $bkRooms || ($bkOnline && ($bkSpaDue > 0 || $bkVouchers || ($bkTable && $bkTable['deposit'] > 0)));
  $bkServer = (int) array_sum(array_map(fn ($it) => (int) $it['quote']['total'], $bkRooms)) + (int) array_sum(array_column($bkSpa, 'price'))
      + (int) array_sum(array_column($bkVouchers, 'pence')) + ($bkTable ? (int) $bkTable['deposit'] : 0);
  $bkAny = $bkRooms || $bkSpa || $bkVouchers || $bkTable;
  // The shop and takeaway order: collection or delivery, a day and a time, and how to pay.
  $bkOrders = \App\Support\SiteBuilder::has($r, 'ordering') || \App\Support\SiteBuilder::has($r, 'shop');
  $coModes = [];
  if ($bkOrders && $r->ordersOpen('collection') && ($cd = $r->orderDays('collection'))) { $coModes['collection'] = $cd; }
  if ($bkOrders && $r->ordersOpen('delivery') && ($dd = $r->orderDays('delivery'))) { $coModes['delivery'] = $dd; }
  $coPay = $bkOnline ? $r->setting('order_pay') : 'later';
  $coWays = [];
  if ($coPay !== 'later' && $bkOnline) { $coWays['online'] = __('Pay now by card'); }
  if ($coPay !== 'online' || ! $coWays) { $coWays['later'] = __('Pay when you collect'); }
  $coSym = preg_replace('/[0-9.,\s]/u', '', \App\Models\Booking::money(100)) ?: '£';
  $bkPost = $bkFake ? '' : \App\Support\SiteBuilder::pageUrl($r, 'checkout', $onHost);
  $bkRm = $demo ? route('site.template.post', [$demo, 'checkout']) : ($bkPost ?: '#');
  $bkStayUrl = $bookingUrl('stay'); $bkSpaUrl = $bookingUrl('spa'); $bkBookUrl = $bookingUrl('book'); $bkVUrl = $bookingUrl('vouchers');
  $bkShopUrl = $bookingUrl('shop') ?? $bookingUrl('order');
  $bkRoomRm = $bkStayUrl ? ($demo ? route('site.template', [$demo, \App\Support\SiteBuilder::bookingSlug('stay')]) : \App\Support\SiteBuilder::pageUrl($r, \App\Support\SiteBuilder::bookingSlug('stay'), $onHost)) : null;
  $bkSpaRm = $bkSpaUrl ? ($demo ? route('site.template', [$demo, \App\Support\SiteBuilder::bookingSlug('spa')]) : \App\Support\SiteBuilder::pageUrl($r, \App\Support\SiteBuilder::bookingSlug('spa'), $onHost)) : null;
  $bkPolicy = trim((string) $r->setting('policy'));
  $bkAgree = $bkTable && $bkPolicy !== '' && $r->setting('policy_agree') !== 'never' && ($r->setting('policy_agree') !== 'deposit' || $bkTable['deposit']);
  $bkOne = fn ($it) => \App\Support\SiteBuilder::kindWord($it['type']->kind ?? 'room');
@endphp
<div class="nstep bk" data-nbasket data-key="bs-site-cart-{{ $r->id }}" data-sym="{{ $coSym }}" data-fake="{{ $bkFake ? 1 : 0 }}" data-post="{{ $bkPost }}"
  data-days="{{ json_encode($coModes) }}" data-server="{{ $bkAny ? 1 : 0 }}" data-stotal="{{ $bkServer }}" data-pays="{{ $bkPays ? 1 : 0 }}" data-orders="{{ $bkOrders ? 1 : 0 }}" data-done="{{ $bkDone ? 1 : 0 }}">

  @if ($bkDone)
    <div class="nstep-done">
      <h3>{{ __('Thank you, you’re all booked') }}</h3>
      <p>{{ __('We’ve emailed your confirmations.') }}</p>
      @foreach ($bkDoneList as [$lbl, $url])<p><a class="btn line" href="{{ $url }}">{{ $lbl }}</a></p>@endforeach
    </div>
  @else
  @if (request('cancelled'))<p class="mform-err" role="alert">{{ __('The payment wasn’t finished, so nothing has been confirmed yet.') }}</p>@endif
  @if (session('basket_gone'))<p class="mform-err" role="alert">{{ session('basket_gone') }}</p>@endif
  <div class="co-empty" data-empty hidden>
    <p>{{ __('Your basket is empty.') }}</p>
    <p class="bk-links">
      @if ($bkStayUrl)<a class="btn line" href="{{ $bkStayUrl }}">{{ \App\Support\SiteBuilder::label($r, 'stay') }}</a>@endif
      @if ($bkBookUrl)<a class="btn line" href="{{ $bkBookUrl }}">{{ __('Book a table') }}</a>@endif
      @if ($bkSpaUrl)<a class="btn line" href="{{ $bkSpaUrl }}">{{ \App\Support\SiteBuilder::label($r, 'spa') }}</a>@endif
      @if ($bkShopUrl)<a class="btn line" href="{{ $bkShopUrl }}">{{ $bookingUrl('shop') ? __('Visit the shop') : __('Order online') }}</a>@endif
      @if ($bkVUrl)<a class="btn line" href="{{ $bkVUrl }}">{{ __('Gift vouchers') }}</a>@endif
    </p>
  </div>
  <div class="co-grid" data-full hidden>
    <form class="mform bk-form" id="bk-form" data-bkform>
      @if ($bkRooms)
        <h3 class="rc-h">{{ count($bkRooms) === 1 ? __('Your :v1', ['v1' => $bkOne($bkRooms[0])]) : __('Your :v1 :v2', ['v1' => count($bkRooms), 'v2' => \App\Support\SiteBuilder::unitWord($r, true)]) }}</h3>
        @foreach ($bkRooms as $i => $it)
          @php $g = (int) $it['d']['adults'] + (int) ($it['d']['children'] ?? 0); $rcPk = $it['package'] ?? null; $rcCh = $rcPk && $rcPk->treatments_each > 0 ? $rcPk->treatmentChoices() : collect(); @endphp
          <div class="bk-item">
            <div class="bk-in">
              <b>{{ $rcPk?->name ?? $it['type']->name }}</b>
              <span class="nstep-small">{{ $it['type']->name }} · {{ $it['arrival']->translatedFormat('D j M') }} – {{ $it['departure']->translatedFormat('D j M Y') }} · {{ (int) $it['d']['nights'] === 1 ? __('1 night') : __(':v1 nights', ['v1' => (int) $it['d']['nights']]) }} · {{ $g }} {{ $g === 1 ? __('person') : __('people') }}</span>
              <label class="rc-name"><span>{{ $rcCh->isNotEmpty() ? __('Main guest') : __('Name of the guest staying (optional)') }}</span><input name="room_names[{{ $i }}]" maxlength="120" value="{{ $it['d']['staying_name'] ?? '' }}" placeholder="{{ __('e.g. you, or the lead guest') }}"></label>
              @include('partials.stay-guests', ['i' => $i, 'rcPk' => $rcPk, 'rcCh' => $rcCh, 'g' => $g])
            </div>
            <div class="bk-side"><b>{{ $bkMoney((int) $it['quote']['total']) }}</b>@if ($bkRoomRm)<button class="rc-remove" type="submit" form="bk-rm-r{{ $i }}">{{ __('Remove') }}</button>@endif</div>
          </div>
        @endforeach
      @endif

      @if ($bkRooms)@include('partials.stay-more', ['part' => 'tiles', 'items' => $bkRooms])@endif

      @if ($bkSpa)
        <h3 class="rc-h">{{ count($bkSpa) === 1 ? __('Your treatment') : __('Your :v1 treatments', ['v1' => count($bkSpa)]) }}</h3>
        @foreach ($bkSpa as $sp)
          <div class="bk-item">
            <div class="bk-in"><b>{{ $sp['service']->name }}@if ($sp['people'] > 1) {{ __('for :v1', ['v1' => $sp['people']]) }}@endif</b>
              <span class="nstep-small">{{ $sp['at']->translatedFormat('l j F') }} · {{ $sp['at']->format('H:i') }}@if ($sp['staff']) · {{ __('with :v1', ['v1' => $sp['staff']]) }}@endif</span></div>
            <div class="bk-side"><b>{{ $bkMoney((int) $sp['price']) }}</b>@if ($bkSpaRm)<button class="rc-remove" type="submit" form="bk-rm-s{{ $sp['i'] }}">{{ __('Remove') }}</button>@endif</div>
          </div>
        @endforeach
        @if ($r->allows('leisure') && collect($bkSpa)->contains(fn ($it) => $it['service']->area === 'spa'))
          <label><span>{{ __('Health notes for your therapist (optional)') }}</span><textarea name="medical" rows="2" maxlength="500"></textarea></label>
        @endif
      @endif

      @if ($bkTable)
        <h3 class="rc-h">{{ __('Your table') }}</h3>
        <div class="bk-item">
          <div class="bk-in"><b>{{ (int) $bkTable['party'] === 1 ? __('1 person') : __(':v1 people', ['v1' => (int) $bkTable['party']]) }}</b>
            <span class="nstep-small">{{ $bkTable['when']->translatedFormat('l j F') }} · {{ $bkTable['when']->format(app()->getLocale() === 'en' ? 'g:ia' : 'H:i') }}</span></div>
          <div class="bk-side">@if ($bkTable['deposit'])<b>{{ $bkMoney((int) $bkTable['deposit']) }}</b><small>{{ __('deposit') }}</small>@endif<button class="rc-remove" type="submit" form="bk-rm-t">{{ __('Remove') }}</button></div>
        </div>
        <label><span>{{ __('Anything we should know? (allergies, dietary needs, occasion, high chair)') }}</span><textarea name="table_notes" rows="2" maxlength="1000"></textarea></label>
        @if ($bkPolicy !== '')<p class="nstep-small">{{ $bkPolicy }}@if ($r->termsUrl()) <a href="{{ $r->termsUrl() }}" target="_blank" rel="noopener">{{ __('Full booking terms') }}</a>@endif</p>@endif
        @if ($bkAgree)<label class="mform-check"><input type="checkbox" name="agree" value="1" required> <span>{{ __('I agree to the booking policy above') }}</span></label>@endif
      @endif

      @if ($bkVouchers)
        <h3 class="rc-h">{{ count($bkVouchers) === 1 ? __('Your gift voucher') : __('Your :v1 gift vouchers', ['v1' => count($bkVouchers)]) }}</h3>
        @foreach ($bkVouchers as $v)
          <div class="bk-item">
            <div class="bk-in"><b>{{ $v['title'] ?: __(':v1 gift voucher', ['v1' => $bkMoney($v['pence'])]) }}</b>
              <span class="nstep-small">{{ $v['for'] === 'them' ? __('For :v1, sent to :v2', ['v1' => $v['recipient_name'], 'v2' => $v['recipient_email']]) : __('For you') }}@if (! empty($v['send_on'])) · {{ __('on :v1', ['v1' => \Carbon\Carbon::parse($v['send_on'])->translatedFormat('j F')]) }}@endif</span></div>
            <div class="bk-side"><b>{{ $bkMoney($v['pence']) }}</b><button class="rc-remove" type="submit" form="bk-rm-v{{ $v['i'] }}">{{ __('Remove') }}</button></div>
          </div>
        @endforeach
      @endif

      @if ($bkOrders)
        <div data-order hidden>
          <h3 class="rc-h">{{ __('Your order') }}</h3>
          <div data-lines></div>
          @if (! $coModes)<p class="mform-err">{{ __('Online ordering is closed just now.') }}</p>@endif
          @if (count($coModes) > 1)
            <div class="co-seg" role="radiogroup">@foreach ($coModes as $mk => $_)<label><input type="radio" name="order_type" value="{{ $mk }}" @checked($loop->first)> <span>{{ $mk === 'delivery' ? __('Delivery') : __('Collection') }}</span></label>@endforeach</div>
          @else<input type="hidden" name="order_type" value="{{ array_key_first($coModes) ?: 'collection' }}">@endif
          <label><span data-daylbl>{{ __('Collection day') }}</span><select name="order_date" data-day></select></label>
          <div><span class="nb-lbl" data-timelbl>{{ __('Collect at') }}</span><div class="nb-times co-times" data-times></div><input type="hidden" name="order_time"></div>
          <label><span>{{ __('Notes for the kitchen (optional)') }}</span><textarea name="order_notes" rows="2" maxlength="500"></textarea></label>
          @if ($bkShopUrl)<a class="bk-more" href="{{ $bkShopUrl }}">{{ __('Add more') }}</a>@endif
        </div>
      @endif

      <h3 class="rc-h">{{ __('Your details') }}</h3>
      <div class="mform-row">
        <label><span>{{ __('First name') }}</span><input name="first_name" required maxlength="60" autocomplete="given-name"></label>
        <label><span>{{ __('Last name') }}</span><input name="last_name" required maxlength="60" autocomplete="family-name"></label>
      </div>
      <div class="mform-row">
        <label><span>{{ __('Email') }}</span><input name="email" type="email" required maxlength="190" autocomplete="email"></label>
        <label><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel"></label>
      </div>
      <div data-addr>@include('site.partials.naddress', ['baStyle' => 'site', 'baReq' => $bkPays])</div>
      @if (count($coWays) > 1)
        <div data-payway hidden><span class="nb-lbl">{{ __('How would you like to pay for your order?') }}</span><div class="co-seg co-pay">@foreach ($coWays as $wk => $wl)<label><input type="radio" name="pay" value="{{ $wk }}" @checked($loop->first)> <span>{{ $wl }}</span></label>@endforeach</div></div>
      @else<input type="hidden" name="pay" value="{{ array_key_first($coWays) }}">@endif
      @if ($r->setting('ask_marketing') || $bkRooms)<label class="mform-check"><input type="checkbox" name="marketing" value="1"> <span>{{ $r->marketingWording() }}</span></label>@endif
      <label class="mform-check"><input type="checkbox" name="terms" value="1" required> <span>{{ __('I agree to the') }} <a href="{{ $r->termsUrl() }}" target="_blank" rel="noopener">{{ __('terms and conditions') }}</a>.</span></label>
      <label class="hp" aria-hidden="true">{{ __('Website') }}<input name="website" tabindex="-1" autocomplete="off"></label>
      <p class="nstep-small" data-paynote>{{ __('If there’s anything to pay now, you’ll pay for everything in one go on the secure payment page.') }}</p>
      <p class="mform-err" data-err role="alert" hidden></p>
      <button class="btn" type="submit" data-go data-l-pay="{{ __('Continue to payment') }}" data-l-free="{{ __('Confirm') }}">{{ __('Continue to payment') }}</button>
      @if ($bkFake)<p class="mform-demo" data-demo hidden>{{ __('This is a demo, so nothing was booked.') }}</p>@endif
    </form>
    <aside class="co-basket">
      <span class="nb-lbl">{{ __('Summary') }}</span>
      @foreach ($bkRooms as $it)<div class="rc-line"><span>{{ ($it['package'] ?? null)?->name ?? $it['type']->name }}<small>{{ $it['arrival']->translatedFormat('D j M') }} · {{ (int) $it['d']['nights'] === 1 ? __('1 night') : __(':v1 nights', ['v1' => (int) $it['d']['nights']]) }}</small></span><b>{{ $bkMoney((int) $it['quote']['total']) }}</b></div>@endforeach
      @foreach ($bkSpa as $sp)<div class="rc-line"><span>{{ $sp['service']->name }}<small>{{ $sp['at']->translatedFormat('D j M') }} · {{ $sp['at']->format('H:i') }}</small></span><b>{{ $bkMoney((int) $sp['price']) }}</b></div>@endforeach
      @if ($bkTable)<div class="rc-line"><span>{{ __('Table for :v1', ['v1' => (int) $bkTable['party']]) }}<small>{{ $bkTable['when']->translatedFormat('D j M') }} · {{ $bkTable['when']->format('H:i') }}</small></span><b>{{ $bkTable['deposit'] ? $bkMoney((int) $bkTable['deposit']) : __('Free') }}</b></div>@endif
      @foreach ($bkVouchers as $v)<div class="rc-line"><span>{{ $v['title'] ?: __('Gift voucher') }}</span><b>{{ $bkMoney($v['pence']) }}</b></div>@endforeach
      <div data-olines></div>
      <div class="co-total"><span>{{ __('Total') }}</span><b data-total>{{ $bkMoney($bkServer) }}</b></div>
      @if ($bkRooms)<p class="nstep-small">{{ __('For rooms, the payment page shows what’s due now (a deposit or the full amount).') }}</p>@endif
      <p class="nstep-small" data-ofees hidden>{{ __('Any delivery charge is added at payment.') }}</p>
    </aside>
  </div>
  @if ($bkRooms && $bkRoomRm)@include('partials.stay-more', ['part' => 'forms', 'items' => $bkRooms, 'moreAction' => $bkRoomRm, 'moreHidden' => 'basket_extra', 'formId' => 'bk-form'])@endif
  @foreach ($bkRooms as $i => $it)
    <form id="bk-rm-r{{ $i }}" method="post" action="{{ $bkRoomRm }}" hidden>@csrf<input type="hidden" name="basket_remove" value="{{ $i }}"><input type="hidden" name="then" value="basket"></form>
  @endforeach
  @foreach ($bkSpa as $sp)
    <form id="bk-rm-s{{ $sp['i'] }}" method="post" action="{{ $bkSpaRm }}" hidden>@csrf<input type="hidden" name="spa_remove" value="{{ $sp['i'] }}"></form>
  @endforeach
  @if ($bkTable)<form id="bk-rm-t" method="post" action="{{ $bkRm }}" hidden>@csrf<input type="hidden" name="remove" value="table"></form>@endif
  @foreach ($bkVouchers as $v)
    <form id="bk-rm-v{{ $v['i'] }}" method="post" action="{{ $bkRm }}" hidden>@csrf<input type="hidden" name="remove" value="v{{ $v['i'] }}"></form>
  @endforeach
  @endif
</div>
<style>
.bk .rc-h { margin: 18px 0 4px; font-size: 22px; font-weight: 500; }
.bk .rc-h:first-child { margin-top: 0; }
.bk-item { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 16px; padding: 16px; border: 1px solid var(--line); border-radius: min(var(--r), 14px); background: var(--surface); align-items: start; }
.bk-in { display: grid; gap: 4px; min-width: 0; }
.bk-side { display: grid; gap: 6px; justify-items: end; text-align: right; }
.bk-side b { font-size: 17px; } .bk-side small { font-size: 12.5px; color: var(--muted); }
.bk .rc-name { display: grid; gap: 4px; margin-top: 8px; }
.bk .rc-remove { background: none; border: 0; padding: 0; color: inherit; opacity: .7; text-decoration: underline; cursor: pointer; font: inherit; font-size: 14px; }
.bk .rc-line { display: flex; justify-content: space-between; gap: 10px; } .bk .rc-line small { display: block; font-size: 13px; color: var(--muted); }
.bk-links { display: flex; flex-wrap: wrap; gap: 10px; }
.bk-more { font-size: 14.5px; color: inherit; }
.bk [data-lines] { display: grid; gap: 10px; margin-bottom: 6px; }
.bk .co-line { position: relative; }
.bk .bk-rm { justify-self: end; grid-column: -2 / -1; }
</style>
@include('site.partials.nstep')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var box = document.querySelector('[data-nbasket]'); if (!box || box.dataset.done === '1') {
    // Paid or confirmed: the order in this browser has gone through, so the basket starts again.
    if (box) { try { localStorage.removeItem(box.dataset.key); window.dispatchEvent(new Event('bs-cart')); } catch (e) {} }
    return;
  }
  var LANG = document.documentElement.lang || 'en-GB';
  var key = box.dataset.key, sym = box.dataset.sym || '£', days = JSON.parse(box.dataset.days || '{}'), lines = [];
  var server = box.dataset.server === '1', serverTotal = +box.dataset.stotal || 0, othersPay = box.dataset.pays === '1';
  if (box.dataset.orders === '1') { try { lines = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) { lines = []; } }
  if (!Array.isArray(lines)) { lines = []; }
  var f = box.querySelector('[data-bkform]'), err = box.querySelector('[data-err]'), btn = box.querySelector('[data-go]');
  var ord = box.querySelector('[data-order]');
  var daySel = ord && ord.querySelector('[data-day]'), times = ord && ord.querySelector('[data-times]'), timeIn = ord && ord.querySelector('input[name=order_time]');
  function money(p) { return sym + (p % 100 ? (p / 100).toFixed(2) : String(p / 100)); }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function nice(hm) { var h = +hm.slice(0, 2), m = hm.slice(3, 5); if (LANG.slice(0, 2) !== 'en') { return hm.slice(0, 5); } return ((h % 12) || 12) + (m === '00' ? '' : ':' + m) + (h < 12 ? 'am' : 'pm'); }
  function save() { try { localStorage.setItem(key, JSON.stringify(lines)); } catch (e) {} try { window.dispatchEvent(new Event('bs-cart')); } catch (e) {} }
  function mode() { var r = f.querySelector('input[name=order_type]:checked') || f.querySelector('input[name=order_type]'); return r ? r.value : 'collection'; }
  function payWay() { var p = f.querySelector('input[name=pay]:checked') || f.querySelector('input[name=pay]'); return othersPay ? 'online' : (p ? p.value : 'online'); }
  function draw() {
    var has = server || lines.length > 0;
    box.querySelector('[data-empty]').hidden = has; box.querySelector('[data-full]').hidden = !has;
    if (ord) { ord.hidden = lines.length === 0; }
    var ot = 0;
    if (ord) {
      ord.querySelector('[data-lines]').innerHTML = lines.map(function (l, i) {
        ot += l.unit * l.qty;
        return '<div class="co-line"><b>' + esc(l.name) + '</b><span>' + money(l.unit * l.qty) + '</span>' + (l.labels && l.labels.length ? '<small>' + esc(l.labels.join(', ')) + '</small>' : '') + '<span class="co-qty"><button type="button" data-q="' + i + ':-1" aria-label="One fewer">−</button>' + l.qty + '<button type="button" data-q="' + i + ':1" aria-label="One more">+</button></span><button type="button" class="rc-remove bk-rm" data-rm="' + i + '">Remove</button></div>';
      }).join('');
      box.querySelector('[data-olines]').innerHTML = lines.map(function (l) { return '<div class="rc-line"><span>' + (l.qty > 1 ? l.qty + ' × ' : '') + esc(l.name) + '</span><b>' + money(l.unit * l.qty) + '</b></div>'; }).join('');
    }
    box.querySelector('[data-total]').textContent = money(serverTotal + ot);
    var pw = box.querySelector('[data-payway]'); if (pw) { pw.hidden = othersPay || lines.length === 0; }
    var of = box.querySelector('[data-ofees]'); if (of) { of.hidden = !(lines.length && mode() === 'delivery'); }
    // The address: whenever something is paid now, and for delivery.
    var need = othersPay || (lines.length > 0 && (payWay() !== 'later' || mode() === 'delivery'));
    var a = box.querySelector('[data-addr]'); a.hidden = !need; a.querySelectorAll('input').forEach(function (i) { i.required = need; });
    var paying = othersPay || (lines.length > 0 && payWay() !== 'later');
    btn.textContent = paying ? btn.dataset.lPay : btn.dataset.lFree;
    box.querySelector('[data-paynote]').hidden = !paying;
  }
  function drawDays() {
    if (!daySel) { return; }
    var d = days[mode()] || {}, keys = Object.keys(d), today = new Date(), tm = new Date(Date.now() + 864e5);
    var ymd = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
    daySel.innerHTML = keys.map(function (k) { var label = k === ymd(today) ? 'Today' : (k === ymd(tm) ? 'Tomorrow' : new Date(k + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'long', day: 'numeric', month: 'long' })); return '<option value="' + k + '">' + label + '</option>'; }).join('');
    ord.querySelector('[data-daylbl]').textContent = mode() === 'delivery' ? 'Delivery day' : 'Collection day';
    ord.querySelector('[data-timelbl]').textContent = mode() === 'delivery' ? 'Deliver at' : 'Collect at';
    drawTimes();
  }
  function drawTimes() {
    var list = (days[mode()] || {})[daySel.value] || []; timeIn.value = '';
    times.innerHTML = list.map(function (t) { return '<button type="button" data-t="' + t + '">' + nice(t) + '</button>'; }).join('') || '<p class="nstep-small">No times left that day.</p>';
  }
  box.addEventListener('click', function (e) {
    var rm = e.target.closest('[data-rm]');
    if (rm) { lines.splice(+rm.dataset.rm, 1); save(); draw(); return; }
    var q = e.target.closest('[data-q]');
    if (q) { var p = q.dataset.q.split(':'), l = lines[+p[0]]; if (l) { l.qty += +p[1]; if (l.qty <= 0) { lines.splice(+p[0], 1); } save(); draw(); } return; }
    var t = e.target.closest('[data-t]');
    if (t && times) { timeIn.value = t.dataset.t; times.querySelectorAll('button').forEach(function (b) { b.classList.toggle('on', b === t); }); }
  });
  f.addEventListener('change', function (e) {
    if (e.target.name === 'order_type') { drawDays(); }
    if (e.target === daySel) { drawTimes(); }
    draw();
  });
  // Field names like room_names[0] or guests[0][1][treat][] become nested values, as a form would send them.
  function put(o, name, v) {
    var parts = name.replace(/\]/g, '').split('['), cur = o;
    for (var i = 0; i < parts.length; i++) {
      var k = parts[i], last = i === parts.length - 1;
      if (k === '') { if (!Array.isArray(cur)) { return; } if (last) { cur.push(v); } return; }
      if (last) { cur[k] = v; return; }
      if (cur[k] == null) { cur[k] = parts[i + 1] === '' ? [] : {}; }
      cur = cur[k];
    }
  }
  f.addEventListener('submit', function (e) {
    e.preventDefault(); err.hidden = true;
    if (lines.length && timeIn && !timeIn.value) { err.textContent = 'Please choose a time for your order.'; err.hidden = false; return; }
    if (box.dataset.fake === '1') { box.querySelector('[data-demo]').hidden = false; return; }
    var d = {}; new FormData(f).forEach(function (v, k) { put(d, k, v); });
    d.marketing = !!d.marketing; d.terms = !!d.terms; d.agree = !!d.agree;
    d.cart = lines.map(function (l) { return { id: l.id, qty: l.qty, opts: l.opts || [], notes: '' }; });
    var m = document.querySelector('meta[name=csrf-token]');
    btn.disabled = true;
    fetch(box.dataset.post, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': m ? m.content : '', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(d) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (res.ok && res.j.redirect) { if (lines.length) { lines = []; save(); } (window.__bsTop || window).location.href = res.j.redirect; return; }
        err.textContent = res.j.error || (res.j.errors ? Object.values(res.j.errors)[0][0] : '') || res.j.message || 'Something went wrong. Please try again.';
        err.hidden = false; btn.disabled = false; err.scrollIntoView({ block: 'center' });
      }).catch(function () { err.textContent = 'No connection. Please try again.'; err.hidden = false; btn.disabled = false; });
  });
  drawDays(); draw();
});
</script>
