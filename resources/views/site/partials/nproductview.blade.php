{{--
  A product's own page on the website (Shop module): its photos (the main one large, the others to click through), the
  collection it's in, name, price and description, quantity and "Add to basket" (the site's basket, as on the shop page),
  how it's sent or collected, and more from the same collection. Opened from the shop page as ?item=<id>.
--}}
@php
  $pvShop = $r->allows('shop') ? $r->shops()->where('visible', true)->orderBy('id')->first() : null;
  $pvSecs = $pvShop ? app(\App\Services\Orders::class)->shop($r, $pvShop)->flatMap(fn ($m) => $m->sections) : collect();
  $pvId = (int) request('item');
  $pvItem = $pvSecs->flatMap(fn ($sec) => $sec->items)->first(fn ($i) => (int) $i->id === $pvId);
  $pvIn = $pvItem ? $pvSecs->filter(fn ($sec) => $sec->items->contains(fn ($i) => (int) $i->id === $pvId))->values() : collect();
  $pvShopUrl = $bookingUrl('shop') ?? ($pvShop ? $bsUrl(route('public.shop', [$r, $pvShop->slug])) : '#');
  $pvLink = fn ($i) => $bookingUrl('shop') ? $bookingUrl('shop') . '?item=' . $i->id : $bsUrl(route('public.shop.product', [$r, $pvShop->slug, $i->id]));
  $pvMoney = fn ($p) => preg_replace('/\.00$/', '', \App\Models\Booking::money((int) $p));
  $pvSym = preg_replace('/[0-9.,\s]/u', '', \App\Models\Booking::money(100)) ?: '£';
  $pvGo = $bookingUrl('order') ? $bookingUrl('order') . '?checkout=1' : null;
  $pvPics = $pvItem ? $pvItem->gallery() : [];
  $pvOpts = $pvItem && ! empty((array) $pvItem->options);
  // More from the same collection, then from the rest of the shop.
  $pvMore = $pvItem ? $pvIn->flatMap(fn ($sec) => $sec->items)->merge($pvSecs->flatMap(fn ($sec) => $sec->items))
      ->filter(fn ($i) => (int) $i->id !== $pvId && $i->available)->unique('id')->sortByDesc(fn ($i) => (bool) $i->photo)->take(4)->values() : collect();
@endphp
@if (! $pvItem)
  <section class="sec"><div class="wrap"><p class="lead">{{ __('This product isn’t in the shop any more.') }}</p><p><a class="btn" href="{{ $pvShopUrl }}">{{ __('Back to the shop') }}</a></p></div></section>
@else
<section class="sec pv-sec" id="{{ $s['id'] }}"><div class="wrap">
  <nav class="pv-crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ $btnHref('/') }}">{{ __('Home') }}</a><span>/</span><a href="{{ $pvShopUrl }}">{{ __('Shop') }}</a>@if ($pvIn->isNotEmpty())<span>/</span><a href="{{ $pvShopUrl }}?c={{ $pvIn[0]->id }}">{{ $pvIn[0]->name }}</a>@endif<span>/</span><b>{{ $pvItem->name }}</b></nav>
  <div class="pv" data-pv data-key="bs-site-cart-{{ $r->id }}" data-sym="{{ $pvSym }}" data-item="{{ json_encode(['id' => $pvItem->id, 'name' => $pvItem->name, 'price' => (int) $pvItem->price_pence]) }}">
    <div class="pv-gal">
      <div class="pv-main">@if ($pvPics)<img src="{{ $pvPics[0] }}" alt="{{ $pvItem->name }}" data-pvmain fetchpriority="high">@else<span class="pv-noimg"></span>@endif @unless ($pvItem->available)<em>{{ __('Sold out') }}</em>@endunless</div>
      @if (count($pvPics) > 1)<div class="pv-thumbs">@foreach ($pvPics as $pi => $pu)<button type="button" data-pvthumb="{{ $pu }}" @class(['on' => ! $pi]) aria-label="{{ __('Photo :v1', ['v1' => $pi + 1]) }}"><img src="{{ $pu }}" alt="" loading="lazy"></button>@endforeach</div>@endif
    </div>
    <div class="pv-info">
      @if ($pvIn->isNotEmpty())<a class="pv-cat" href="{{ $pvShopUrl }}?c={{ $pvIn[0]->id }}">{{ $pvIn[0]->name }}</a>@endif
      <h1>{{ $pvItem->name }}</h1>
      <p class="pv-price">{{ $pvMoney($pvItem->price_pence) }}</p>
      @if ($pvItem->description)<div class="pv-desc">{!! nl2br(e($pvItem->description)) !!}</div>@endif
      @if (! $pvItem->available)
        <p class="pv-out">{{ __('Sold out for now.') }}</p>
      @elseif ($pvOpts)
        <p><a class="btn" href="{{ $bsUrl(route('public.shop.product', [$r, $pvShop->slug, $pvItem->id])) }}">{{ __('Choose options') }}</a></p>
      @else
        <div class="pv-buy">
          <span class="pv-qty"><button type="button" data-pvq="-1" aria-label="{{ __('One fewer') }}">−</button><input type="number" min="1" max="50" value="1" data-pvqty aria-label="{{ __('Quantity') }}"><button type="button" data-pvq="1" aria-label="{{ __('One more') }}">+</button></span>
          <button type="button" class="btn" data-pvadd>{{ __('Add to basket') }}</button>
        </div>
        @if ($pvGo)<p class="pv-go" data-pvgo hidden><span data-pvn></span> · <a href="{{ $pvGo }}">{{ __('Go to checkout') }} →</a></p>@endif
      @endif
      <ul class="pv-facts">
        @if ($pvShop->post_on)<li><b>{{ __('Delivery') }}</b><span>{{ $pvShop->post_note ?: __('Sent by post') }}. {{ __(':v1 to anywhere in the UK', ['v1' => $pvMoney($pvShop->post_pence)]) }}@if ($pvShop->post_free_over_pence), {{ __('free on orders over :v1', ['v1' => $pvMoney($pvShop->post_free_over_pence)]) }}@endif.</span></li>@endif
        @if ($pvShop->collect_on)<li><b>{{ __('Collection') }}</b><span>{{ __('Free to collect from us') }}@if ($r->town) {{ __('in :v1', ['v1' => $r->town]) }}@endif.</span></li>@endif
        @if ($r->allows('vouchers'))<li><b>{{ __('Gift vouchers') }}</b><span>{{ __('Use a gift voucher at checkout.') }}</span></li>@endif
      </ul>
    </div>
  </div>
  @if ($pvMore->isNotEmpty())
  <div class="pv-more">
    <h2>{{ __('You may also like') }}</h2>
    <div class="pr-grid">@foreach ($pvMore as $i)
      <a class="pr-card" href="{{ $pvLink($i) }}">@if ($i->photo)<img src="{{ $i->photoUrl() }}" alt="" loading="lazy">@else<span class="pr-noimg"></span>@endif<b>{{ $i->name }}</b><span>{{ $pvMoney($i->price_pence) }}</span></a>
    @endforeach</div>
  </div>
  @endif
</div></section>
<style>
.pv-crumbs { display: flex; flex-wrap: wrap; gap: 8px; font-size: 14px; color: var(--muted); margin-bottom: 22px; }
.pv-crumbs a { color: inherit; text-decoration: none; } .pv-crumbs a:hover { color: var(--ink); } .pv-crumbs b { color: var(--ink); font-weight: 500; }
.pv { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); gap: clamp(28px, 5vw, 64px); align-items: start; }
.pv-main { position: relative; background: var(--surface); aspect-ratio: 1; overflow: hidden; }
.pv-main img, .pv-noimg { width: 100%; height: 100%; object-fit: cover; display: block; }
.pv-main em { position: absolute; top: 12px; left: 12px; background: var(--ink); color: var(--bg); font-style: normal; font-size: 12px; padding: 4px 8px; }
.pv-thumbs { display: flex; gap: 10px; margin-top: 10px; flex-wrap: wrap; }
.pv-thumbs button { width: 78px; height: 78px; padding: 0; border: 2px solid transparent; background: var(--surface); cursor: pointer; }
.pv-thumbs button.on { border-color: var(--accent); } .pv-thumbs img { width: 100%; height: 100%; object-fit: cover; display: block; }
.pv-cat { color: var(--muted); font-size: 14px; text-decoration: none; text-transform: uppercase; letter-spacing: .1em; }
.pv-info h1 { font-size: clamp(30px, 3.6vw, 46px); margin: 6px 0 10px; color: var(--ink); }
.pv-price { font-size: 24px; color: var(--accent); font-weight: 600; margin: 0 0 18px; }
.pv-desc { color: var(--muted); line-height: 1.75; margin-bottom: 24px; }
.pv-buy { display: flex; gap: 12px; flex-wrap: wrap; align-items: stretch; }
.pv-qty { display: inline-flex; border: 1px solid var(--line); }
.pv-qty button { width: 42px; border: 0; background: none; font-size: 18px; cursor: pointer; color: var(--ink); }
.pv-qty input { width: 48px; border: 0; text-align: center; font: inherit; background: none; color: var(--ink); -moz-appearance: textfield; }
.pv-qty input::-webkit-inner-spin-button { -webkit-appearance: none; }
.pv-buy .btn { flex: 1; min-width: 180px; text-align: center; }
.pv-go { margin: 12px 0 0; font-size: 15px; } .pv-go a { font-weight: 600; color: var(--accent); }
.pv-out { color: var(--muted); }
.pv-facts { list-style: none; margin: 28px 0 0; padding: 0; border-top: 1px solid var(--line); }
.pv-facts li { display: grid; grid-template-columns: 130px 1fr; gap: 12px; padding: 14px 0; border-bottom: 1px solid var(--line); font-size: 15px; }
.pv-facts b { font-weight: 600; } .pv-facts span { color: var(--muted); }
.pv-more { margin-top: clamp(50px, 7vw, 90px); } .pv-more h2 { margin: 0 0 22px; }
.pv-more .pr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 22px; }
.pv-more .pr-card { display: grid; gap: 6px; text-decoration: none; color: var(--ink); }
.pv-more .pr-card img, .pv-more .pr-noimg { width: 100%; aspect-ratio: 1; object-fit: cover; background: var(--surface); display: block; }
.pv-more .pr-card b { font-weight: 500; margin-top: 6px; }
.pv-more .pr-card span { color: var(--muted); }
@media (max-width: 800px) { .pv { grid-template-columns: 1fr; } .pv-facts li { grid-template-columns: 1fr; gap: 2px; } }
</style>
<script>
/* The product page: photos to click through, quantity, and "Add to basket" into the site's basket (as on the shop page). */
(function () {
  var box = document.querySelector('[data-pv]'); if (!box) return;
  var key = box.dataset.key, sym = box.dataset.sym, it = JSON.parse(box.dataset.item), lines = [];
  try { lines = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) {} if (!Array.isArray(lines)) lines = [];
  var qty = box.querySelector('[data-pvqty]'), go = box.querySelector('[data-pvgo]');
  function note() {
    if (!go) return; var n = 0, sum = 0; lines.forEach(function (l) { n += l.qty; sum += l.qty * l.unit; });
    go.hidden = n === 0; go.querySelector('[data-pvn]').textContent = (n === 1 ? @json(__('1 item in your basket')) : @json(__(':v1 items in your basket')).replace(':v1', n)) + ', ' + sym + (sum / 100).toFixed(2).replace(/\.00$/, '');
  }
  box.addEventListener('click', function (e) {
    var t = e.target.closest('[data-pvthumb]');
    if (t) { box.querySelector('[data-pvmain]').src = t.dataset.pvthumb; box.querySelectorAll('[data-pvthumb]').forEach(function (b) { b.classList.toggle('on', b === t); }); return; }
    var q = e.target.closest('[data-pvq]');
    if (q && qty) { qty.value = Math.max(1, Math.min(50, (+qty.value || 1) + +q.dataset.pvq)); return; }
    var add = e.target.closest('[data-pvadd]');
    if (add) {
      var n = Math.max(1, Math.min(50, +(qty && qty.value) || 1));
      var same = lines.find(function (l) { return l.id === it.id && (!l.opts || !l.opts.length); });
      if (same) { same.qty = Math.min(50, same.qty + n); } else { lines.push({ id: it.id, name: it.name, unit: it.price, qty: n, opts: [], labels: [] }); }
      try { localStorage.setItem(key, JSON.stringify(lines)); } catch (err) {} try { window.dispatchEvent(new Event('bs-cart')); } catch (err) {}
      var was = add.textContent; add.textContent = @json(__('Added ✓')); setTimeout(function () { add.textContent = was; }, 1400);
      note();
    }
  });
  note();
})();
</script>
@endif
