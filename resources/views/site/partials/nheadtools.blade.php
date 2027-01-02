{{--
  The header's right-hand side: the basket (how many things and what they come to, across the shop, appointments,
  rooms, gift vouchers and a table, all paid together on the one checkout) and the customer's account (sign in, their orders and saved addresses).
--}}
@php
  $hbSym = preg_replace('/[\d.,\s\-]/u', '', \App\Models\Booking::money(0)) ?: '£';
  $hbMoney = fn (int $p) => \App\Models\Booking::money($p);
  $hbParts = [];
  if ($r->allows('leisure') && ($hbU = $bookingUrl('spa'))) {
      try {
          $hbX = app(\App\Http\Controllers\Public\LeisureController::class)->basket($r);
          if ($hbX) { $hbParts[] = ['n' => count($hbX), 'sum' => (int) array_sum(array_column($hbX, 'price')), 'label' => count($hbX) === 1 ? __('appointment') : __('appointments'), 'url' => $hbU . '?checkout=1']; }
      } catch (\Throwable $e) {}
  }
  if (\App\Support\SiteBuilder::has($r, 'stays') && ($hbU = $bookingUrl('stay'))) {
      try {
          $hbX = app(\App\Http\Controllers\Public\StayController::class)->siteBasket($r);
          if ($hbX) { $hbParts[] = ['n' => count($hbX), 'sum' => (int) array_sum(array_map(fn ($it) => (int) $it['quote']['total'], $hbX)), 'label' => count($hbX) === 1 ? __('room') : __('rooms'), 'url' => $hbU . '?basket=1', 'key' => 'stay']; }
      } catch (\Throwable $e) {}
  }
  // The one checkout: gift vouchers and a table wait in the basket too, and every row checks out there.
  $hbCo = $bookingUrl('checkout');
  $hbCoX = app(\App\Http\Controllers\Public\CheckoutController::class);
  if ($hbCo) {
      try {
          $hbV = $hbCoX->vouchers($r);
          if ($hbV) { $hbParts[] = ['n' => count($hbV), 'sum' => (int) array_sum(array_column($hbV, 'pence')), 'label' => count($hbV) === 1 ? __('gift voucher') : __('gift vouchers'), 'url' => $hbCo]; }
          $hbT = $hbCoX->table($r);
          if ($hbT) { $hbParts[] = ['n' => 1, 'sum' => (int) $hbT['deposit'], 'label' => __('table'), 'url' => $hbCo]; }
      } catch (\Throwable $e) {}
      foreach ($hbParts as $k => $hp) { $hbParts[$k]['url'] = $hbCo; }
  }
  $hbOrder = $bookingUrl('order');
  $hbSpa = $r->allows('leisure') ? $bookingUrl('spa') : null;
  $hbShopUrl = $bookingUrl('shop') ?? $hbOrder ?? $hbSpa;
  // The basket only where there's something to buy: takeaway, a shop, or appointments picked on the treatments page.
  $hbShow = ((bool) $hbOrder && (\App\Support\SiteBuilder::has($r, 'ordering') || \App\Support\SiteBuilder::has($r, 'shop'))) || (bool) $hbSpa || ($hbCo && ($hbParts || \App\Support\SiteBuilder::has($r, 'stays') || $r->sellsVouchers()));
  $hbN = array_sum(array_column($hbParts, 'n'));
  $hbSum = array_sum(array_column($hbParts, 'sum'));
  // The account: the website's own account page (sign in, bookings, orders, addresses, details).
  $hbAccPage = $bookingUrl('account');
  // No account menu when the header's own button already goes there ("Your bookings" on the Cottage template).
  $hbAcc = (bool) $hbAccPage && (($cta[0] ?? null) !== 'account');
  $hbMe = $hbAcc ? app(\App\Http\Controllers\Public\AccountController::class)->current(request(), $r) : null;
  $hbAccUrl = fn (?string $to = null) => $hbAccPage . ($to ? '?tab=' . $to : '');
  $hbAccPost = $demo ? route('site.template.post', [$demo, 'account']) : $hbAccPage;
@endphp
@if ($hbShow || $hbAcc)
<div class="hb">
  @if (! $preview && \App\Support\SiteBuilder::has($r, 'shop') && $bookingUrl('shop'))@include('site.partials.nsearch')@endif
  @if (\App\Support\SiteBuilder::has($r, 'shop') && $bookingUrl('shop') && ! $preview)<a class="hb-fav" href="{{ $bookingUrl('shop') }}?fav=1" aria-label="{{ __('Your favourites') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2z"/></svg><b class="hb-n" data-shopfavn hidden>0</b></a>@endif
  @if ($hbShow)
  <details class="hb-drop hb-cart" data-hbcart data-key="bs-site-cart-{{ $r->id }}" data-sym="{{ $hbSym }}" data-n="{{ $hbN }}" data-sum="{{ $hbSum }}">
    <summary aria-label="{{ __('Basket') }}">
      <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8h14l-1.2 11.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg>
      <b class="hb-n" data-hbn @if (! $hbN) hidden @endif>{{ $hbN }}</b>
      <span class="hb-sum" data-hbsum>{{ $hbMoney($hbSum) }}</span>
    </summary>
    <div class="hb-pop">
      <p class="hb-h">{{ __('Your basket') }}</p>
      @if ($hbOrder)
        <a class="hb-row" href="{{ $hbCo ?: $hbOrder . '?checkout=1' }}" data-hbshop hidden><span><b data-hbshopn>0</b> <span data-hbshopw>{{ __('items') }}</span></span><span data-hbshopsum></span></a>
      @endif
      @foreach ($hbParts as $p)
        <a class="hb-row" href="{{ $p['url'] }}"><span><b>{{ $p['n'] }}</b> {{ $p['label'] }}</span><span>{{ $hbMoney($p['sum']) }}</span></a>
      @endforeach
      <p class="hb-empty" data-hbempty @if ($hbN) hidden @endif>{{ __('Your basket is empty.') }}@if ($hbShopUrl) <a href="{{ $hbShopUrl }}">{{ $bookingUrl('shop') ? __('Visit the shop') : ($hbOrder ? __('Order online') : __('Book an appointment')) }}</a>@endif</p>
      <a class="btn hb-go" data-hbgo href="{{ $hbCo ?: ((collect($hbParts)->firstWhere('key', 'stay') ?? $hbParts[0] ?? null)['url'] ?? ($hbOrder ? $hbOrder . '?checkout=1' : '#')) }}" @if (! $hbN) hidden @endif>{{ __('Check out') }}</a>
    </div>
  </details>
  @endif
  @if ($hbAcc)
  <details class="hb-drop hb-acc">
    <summary aria-label="{{ __('Your account') }}">
      <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8.5" r="3.8"/><path d="M4.5 20c1.2-3.6 4-5.4 7.5-5.4s6.3 1.8 7.5 5.4"/></svg>
      <span class="hb-who">{{ $hbMe ? \Illuminate\Support\Str::before((string) $hbMe->name, ' ') : __('Account') }}</span>
    </summary>
    <div class="hb-pop">
      @if ($hbMe)
        <p class="hb-h">{{ __('Hello, :v1', ['v1' => \Illuminate\Support\Str::before((string) $hbMe->name, ' ')]) }}</p>
        <a class="hb-link" href="{{ $hbAccUrl() }}">{{ __('Bookings') }}</a>
        <a class="hb-link" href="{{ $hbAccUrl('orders') }}">{{ __('Orders') }}</a>
        <a class="hb-link" href="{{ $hbAccUrl('addresses') }}">{{ __('Addresses') }}</a>
        <a class="hb-link" href="{{ $hbAccUrl('details') }}">{{ __('Your details') }}</a>
        <form method="post" action="{{ $hbAccPost }}">@csrf<input type="hidden" name="acc" value="logout"><button class="hb-link hb-out" type="submit">{{ __('Sign out') }}</button></form>
      @else
        <p class="hb-h">{{ __('Your account') }}</p>
        <p class="hb-note">{{ __('See your orders and bookings, keep your addresses and check out faster.') }}</p>
        <a class="btn hb-go" href="{{ $hbAccUrl() }}">{{ __('Sign in') }}</a>
        <a class="hb-link" href="{{ $hbAccUrl() }}#join">{{ __('Create an account') }}</a>
      @endif
    </div>
  </details>
  @endif
</div>
<style>
.hb { display: flex; align-items: center; gap: 6px; }
.hb-drop { position: relative; }
.hb-drop > summary { list-style: none; display: flex; align-items: center; gap: 7px; cursor: pointer; padding: 8px 10px; border-radius: 999px; font-size: 14.5px; white-space: nowrap; }
.hb-drop > summary::-webkit-details-marker { display: none; }
.hb-drop > summary:hover, .hb-drop[open] > summary { background: var(--line); }
.hb-cart > summary { position: relative; }
.hb-n { position: absolute; left: 24px; top: 2px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px; background: var(--accent); color: var(--on-accent); font-size: 11px; line-height: 18px; text-align: center; font-weight: 700; }
.hb-n[hidden] { display: none; }
.hb-sum { font-weight: 600; margin-left: 4px; }
.hb-pop { position: absolute; right: 0; top: calc(100% + 8px); width: 280px; background: var(--bg); color: var(--ink); border: 1px solid var(--line); border-radius: var(--r); box-shadow: 0 12px 32px rgba(0,0,0,.12); padding: 16px; z-index: 30; text-align: left; }
.hb-h { font-family: var(--head); font-size: 19px; margin: 0 0 10px; text-transform: none; letter-spacing: 0; }
.hb-row { display: flex; justify-content: space-between; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--line); text-decoration: none; font-size: 15px; }
.hb-row[hidden], .hb-empty[hidden], .hb-go[hidden] { display: none; }
.hb-empty, .hb-note { font-size: 14.5px; color: var(--muted); margin: 0 0 12px; }
.hb-empty a { color: var(--accent); }
.hb .hb-go { display: flex; width: 100%; margin-top: 12px; padding: 11px 16px; font-size: 14.5px; }
.hb-link { display: block; width: 100%; padding: 9px 0; border: 0; border-bottom: 1px solid var(--line); background: none; color: inherit; font: inherit; font-size: 15px; text-align: left; text-decoration: none; cursor: pointer; }
.hb-link:last-child, .hb form:last-child .hb-link { border-bottom: 0; }
.hb-out { color: var(--muted); }
@media (max-width: 760px) { .hb-sum, .hb-who { display: none; } .hb-pop { position: fixed; left: 12px; right: 12px; top: 74px; width: auto; } }
</style>
<script>
(function () {
  // Keep the header on one line: drop the words beside the icons, then fold the menu, only when needed.
  var h = document.querySelector('header.sh'), w = h && h.querySelector('.wrap');
  function fit() {
    if (!w) return;
    h.classList.remove('tight', 'snug', 'wide', 'fold');
    if (h.classList.contains('burger')) { h.classList.add('fold'); return; }
    var over = function () { return w.scrollWidth > w.clientWidth + 1; };
    // In turn: icons only, then closer menu words, then a wider header, and only then the folded menu.
    ['tight', 'snug', 'wide'].forEach(function (c) { if (over()) h.classList.add(c); });
    if (over() && h.querySelector('.sh-menu')) h.classList.add('fold');
  }
  fit(); window.addEventListener('resize', fit); window.addEventListener('load', fit); if (document.fonts) document.fonts.ready.then(fit);
  var c = document.querySelector('[data-hbcart]');
  document.addEventListener('click', function (e) { document.querySelectorAll('.hb-drop[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); }); });
  if (!c) return;
  var sym = c.dataset.sym, baseN = +c.dataset.n, baseSum = +c.dataset.sum;
  function fmt(p) { return sym + (p / 100).toFixed(2).replace(/\.00$/, ''); }
  function draw() {
    var lines = []; try { lines = JSON.parse(localStorage.getItem(c.dataset.key) || '[]'); } catch (e) {} if (!Array.isArray(lines)) lines = [];
    var n = 0, sum = 0; lines.forEach(function (l) { n += +l.qty || 0; sum += (+l.qty || 0) * (+l.unit || 0); });
    var row = c.querySelector('[data-hbshop]');
    if (row) { row.hidden = n === 0; row.querySelector('[data-hbshopn]').textContent = n; row.querySelector('[data-hbshopw]').textContent = n === 1 ? @json(__('item')) : @json(__('items')); row.querySelector('[data-hbshopsum]').textContent = fmt(sum); }
    var all = baseN + (row ? n : 0), tot = baseSum + (row ? sum : 0);
    var b = c.querySelector('[data-hbn]'); b.textContent = all; b.hidden = all === 0;
    c.querySelector('[data-hbsum]').textContent = fmt(tot);
    c.querySelector('[data-hbempty]').hidden = all > 0;
    var go = c.querySelector('[data-hbgo]'); go.hidden = all === 0;
    if (!baseN && row && n) go.href = row.href;
  }
  window.addEventListener('bs-cart', draw); window.addEventListener('storage', draw); window.addEventListener('pageshow', draw);
  draw();
})();
</script>
@endif
