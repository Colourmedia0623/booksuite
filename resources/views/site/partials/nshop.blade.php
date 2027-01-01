{{--
  The shop on the website's own page (Shop module): products five to a row, with filters (collection, price, search),
  sorting and pages of 15. "Add to basket" puts a product in the site's basket; checkout is the site's own order
  checkout. A product's photo and name open its own page (?item=).
--}}
@php
  $shShop = $r->allows('shop') ? $r->shops()->where('visible', true)->orderBy('id')->first() : null;
  $shSecs = $shShop ? app(\App\Services\Orders::class)->shop($r, $shShop)->flatMap(fn ($m) => $m->sections) : collect();
  // Every product once, with the collections it's in.
  $shAll = collect();
  foreach ($shSecs as $sec) {
      foreach ($sec->items as $i) {
          if (! $shAll->has($i->id)) { $i->setAttribute('cols', []); $shAll->put($i->id, $i); }
          $shAll[$i->id]->setAttribute('cols', array_merge($shAll[$i->id]->cols, [(int) $sec->id]));
      }
  }
  $shCols = $shSecs->map(fn ($sec) => ['id' => (int) $sec->id, 'name' => $sec->name, 'n' => $sec->items->count()])->values();
  $shPrices = ['' => __('Any price'), 'u15' => __('Under £15'), '15-25' => __('£15 to £25'), '25-50' => __('£25 to £50'), 'o50' => __('Over £50')];
  $shSorts = ['' => __('Featured'), 'low' => __('Price: low to high'), 'high' => __('Price: high to low'), 'az' => __('Name: A to Z')];
  $fC = (int) request('c'); $fP = array_key_exists((string) request('price'), $shPrices) ? (string) request('price') : ''; $fS = array_key_exists((string) request('sort'), $shSorts) ? (string) request('sort') : '';
  $fQ = mb_substr(trim((string) request('q')), 0, 60);
  $list = $shAll->values()
      ->when($fC, fn ($c) => $c->filter(fn ($i) => in_array($fC, $i->cols, true)))
      ->when($fQ !== '', fn ($c) => $c->filter(fn ($i) => str_contains(mb_strtolower($i->name . ' ' . $i->description), mb_strtolower($fQ))))
      ->when($fP !== '', fn ($c) => $c->filter(function ($i) use ($fP) { $p = (int) $i->price_pence; return match ($fP) { 'u15' => $p < 1500, '15-25' => $p >= 1500 && $p <= 2500, '25-50' => $p > 2500 && $p <= 5000, 'o50' => $p > 5000, default => true }; }));
  $list = (match ($fS) { 'low' => $list->sortBy('price_pence'), 'high' => $list->sortByDesc('price_pence'), 'az' => $list->sortBy(fn ($i) => mb_strtolower($i->name)), default => $list })->values();
  // Favourites (?fav=1): every product on one page; the browser shows only the visitor's favourites.
  $fFav = (bool) request('fav');
  $per = $fFav ? 1000 : 15; $pages = max(1, (int) ceil($list->count() / $per)); $pg = max(1, min($pages, (int) request('page', 1)));
  $shown = $list->slice(($pg - 1) * $per, $per)->values();
  $here = $bookingUrl('shop') ?? '#';
  $qs = fn (array $over) => $here . '?' . http_build_query(array_filter(array_merge(['c' => $fC ?: null, 'price' => $fP ?: null, 'sort' => $fS ?: null, 'q' => $fQ !== '' ? $fQ : null], $over), fn ($v) => $v !== null && $v !== ''));
  $shGo = $bookingUrl('order') ? $bookingUrl('order') . '?checkout=1' : null;
  // Each product's own page: the site's shop page with ?item=, or the BookSuite shop page.
  $shLink = fn ($i) => $bookingUrl('shop') ? $bookingUrl('shop') . '?item=' . $i->id : $bsUrl(route('public.shop.product', [$r, $shShop->slug, $i->id]));
  $money = fn ($p) => preg_replace('/\.00$/', '', \App\Models\Booking::money((int) $p));
  $shSym = preg_replace('/[0-9.,\s]/u', '', \App\Models\Booking::money(100)) ?: '£';
@endphp
@if ($shAll->isEmpty())
  <p class="muted">{{ __('The shop opens soon.') }}</p>
@else
<div class="shp" @if ($fFav) data-shopfavonly @endif data-shop data-key="bs-site-cart-{{ $r->id }}" data-sym="{{ $shSym }}" data-open="{{ (int) request('p') }}">
  <form class="shp-bar" method="get" action="{{ $here }}">
    <div class="shp-cols">
      <a href="{{ $qs(['c' => null, 'page' => null]) }}" @class(['on' => ! $fC && ! $fFav])>{{ __('All') }} <small>{{ $shAll->count() }}</small></a>
      @foreach ($shCols as $c)<a href="{{ $qs(['c' => $c['id'], 'page' => null]) }}" @class(['on' => $fC === $c['id']])>{{ $c['name'] }} <small>{{ $c['n'] }}</small></a>@endforeach
      <a href="{{ $here }}?fav=1" @class(['on' => $fFav, 'shp-favchip' => true])>♥ {{ __('Favourites') }}</a>
    </div>
    <div class="shp-tools">
      @if ($fC)<input type="hidden" name="c" value="{{ $fC }}">@endif
      <input type="search" name="q" value="{{ $fQ }}" placeholder="{{ __('Search products') }}" aria-label="{{ __('Search products') }}">
      <select name="price" aria-label="{{ __('Price') }}" onchange="this.form.submit()">@foreach ($shPrices as $k => $l)<option value="{{ $k }}" @selected($fP === $k)>{{ $l }}</option>@endforeach</select>
      <select name="sort" aria-label="{{ __('Sort') }}" onchange="this.form.submit()">@foreach ($shSorts as $k => $l)<option value="{{ $k }}" @selected($fS === $k)>{{ $l }}</option>@endforeach</select>
    </div>
  </form>
  <p class="shp-count">{{ $list->count() === 1 ? __('1 product') : __(':v1 products', ['v1' => $list->count()]) }}@if ($fQ !== '' || $fP !== '' || $fC) · <a href="{{ $here }}">{{ __('Clear filters') }}</a>@endif</p>

  @if ($fFav)<p class="fav-empty" data-shopfavnone hidden>{{ __('No favourites yet. Tap the heart on anything you like and it’ll be kept here.') }}</p>@endif
  @if ($shown->isEmpty())
    <p class="muted">{{ __('Nothing matches. Try another search or filter.') }}</p>
  @else
    <div class="shp-grid">
      @foreach ($shown as $i)
        @php $opts = ! empty((array) $i->options); @endphp
        <article class="shp-card" data-item="{{ json_encode(['id' => $i->id, 'name' => $i->name, 'price' => (int) $i->price_pence, 'desc' => (string) $i->description, 'photo' => $i->photo ? $i->photoUrl() : null, 'ok' => (bool) $i->available && ! $opts]) }}">
          <button type="button" class="fav-btn" data-shopfav="{{ $i->id }}" aria-pressed="false" aria-label="{{ __('Add to favourites') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2z"/></svg></button>
          <a class="shp-pic" href="{{ $shLink($i) }}" aria-label="{{ $i->name }}">@if ($i->photo)<img src="{{ $i->photoUrl() }}" alt="" loading="lazy">@else<span class="shp-noimg"></span>@endif @unless ($i->available)<em>{{ __('Sold out') }}</em>@endunless</a>
          <a class="shp-name" href="{{ $shLink($i) }}"><b>{{ $i->name }}</b></a>
          <span class="shp-price">{{ $money($i->price_pence) }}</span>
          @if (! $i->available)<span class="shp-out">{{ __('Sold out') }}</span>
          @elseif ($opts)<a class="shp-add" href="{{ $bsUrl(route('public.shop.product', [$r, $shShop->slug, $i->id])) }}">{{ __('Choose options') }}</a>
          @else<button type="button" class="shp-add" data-add>{{ __('Add to basket') }}</button>@endif
        </article>
      @endforeach
    </div>
  @endif

  @if ($pages > 1)
    <nav class="shp-pages" aria-label="{{ __('Pages') }}">
      @if ($pg > 1)<a href="{{ $qs(['page' => $pg - 1]) }}" aria-label="{{ __('Previous page') }}">‹</a>@endif
      @for ($n = 1; $n <= $pages; $n++)<a href="{{ $qs(['page' => $n > 1 ? $n : null]) }}" @class(['on' => $n === $pg]) @if ($n === $pg) aria-current="page" @endif>{{ $n }}</a>@endfor
      @if ($pg < $pages)<a href="{{ $qs(['page' => $pg + 1]) }}" aria-label="{{ __('Next page') }}">›</a>@endif
    </nav>
  @endif

  <dialog class="shp-look" data-lookbox>
    <button type="button" class="shp-x" data-lookclose aria-label="{{ __('Close') }}">✕</button>
    <div class="shp-lookin"><div data-lookpic></div><div><h3 data-lookname></h3><p class="shp-price" data-lookprice></p><p data-lookdesc></p><div class="shp-buy" data-lookbuy><span class="shp-qty"><button type="button" data-lq="-1" aria-label="{{ __('One fewer') }}">−</button><input type="number" min="1" max="50" value="1" data-lookqty aria-label="{{ __('Quantity') }}"><button type="button" data-lq="1" aria-label="{{ __('One more') }}">+</button></span><button type="button" class="shp-add" data-lookadd>{{ __('Add to basket') }}</button></div></div></div>
  </dialog>
  @if ($shGo)
    <a class="shp-float" href="{{ $shGo }}" data-shopbar hidden><span><b data-n>0</b> <span data-word>{{ __('items') }}</span> · <span data-sum></span></span><strong>{{ __('Checkout') }} →</strong></a>
  @endif
</div>
<style>
.shp-bar { display: flex; justify-content: space-between; gap: 14px; flex-wrap: wrap; align-items: center; margin-bottom: 10px; }
.shp-cols { display: flex; gap: 8px; flex-wrap: wrap; }
.shp-cols a { padding: 9px 16px; border: 1px solid var(--line); border-radius: 999px; text-decoration: none; color: var(--ink); font-size: 14.5px; }
.shp-cols a small { color: var(--muted); margin-left: 3px; } .shp-cols a.on { background: var(--accent); border-color: var(--accent); color: var(--on-accent); } .shp-cols a.on small { color: inherit; opacity: .8; }
.shp-tools { display: flex; gap: 8px; flex-wrap: wrap; }
.shp-tools input, .shp-tools select { padding: 10px 12px; border: 1px solid var(--line); background: var(--surface); color: var(--ink); font: inherit; font-size: 14.5px; border-radius: min(var(--r), 10px); }
.shp-tools input { min-width: 200px; }
.shp-count { color: var(--muted); font-size: 14px; margin: 6px 0 18px; } .shp-count a { color: inherit; }
.shp-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 28px 22px; }
@media (max-width: 1100px) { .shp-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
@media (max-width: 880px) { .shp-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 720px) { .shp-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px 12px; } .shp-tools input { min-width: 0; flex: 1; } }
.shp-card { position: relative; display: flex; flex-direction: column; gap: 6px; text-align: center; }
.shp-pic { position: relative; padding: 0; border: 0; background: var(--surface); cursor: pointer; display: block; width: 100%; aspect-ratio: 1; overflow: hidden; }
.shp-pic img, .shp-noimg { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .3s; }
.shp-card:hover .shp-pic img { transform: scale(1.04); }
.shp-pic em { position: absolute; top: 10px; left: 10px; background: var(--ink); color: var(--bg); font-style: normal; font-size: 12px; padding: 4px 8px; }
.shp-name { color: inherit; text-decoration: none; display: contents; }
.shp-card b { font-family: var(--head); font-weight: 500; font-size: 19px; margin-top: 10px; line-height: 1.3; }
.shp-price { color: var(--muted); margin: 0 0 8px; }
.shp-add { align-self: center; margin-top: auto; border: 1px solid var(--accent); background: transparent; color: var(--accent); padding: 10px 18px; font: inherit; font-size: 12.5px; text-transform: uppercase; letter-spacing: .12em; cursor: pointer; text-decoration: none; border-radius: var(--btn-r, 0); }
.shp-add:hover, .shp-add.done { background: var(--accent); color: var(--on-accent); }
.shp-out { color: var(--muted); font-size: 14px; margin-top: 8px; }
.shp-pages { display: flex; justify-content: center; gap: 6px; margin-top: 34px; }
.shp-pages a { min-width: 40px; height: 40px; display: grid; place-items: center; border: 1px solid var(--line); text-decoration: none; color: var(--ink); border-radius: min(var(--r), 10px); }
.shp-pages a.on { background: var(--accent); color: var(--on-accent); border-color: var(--accent); }
.shp-look { border: 0; padding: 0; width: min(820px, 94vw); background: var(--bg); color: var(--ink); } .shp-look::backdrop { background: rgba(20,20,20,.5); }
.shp-x { position: absolute; top: 10px; right: 12px; background: none; border: 0; font-size: 20px; cursor: pointer; color: inherit; z-index: 1; }
.shp-lookin { display: grid; grid-template-columns: 1fr 1fr; gap: 26px; padding: 26px; align-items: center; }
.shp-lookin img { width: 100%; aspect-ratio: 1; object-fit: cover; display: block; }
.shp-lookin h3 { margin: 0 0 6px; font-size: 28px; font-weight: 400; }
@media (max-width: 640px) { .shp-lookin { grid-template-columns: 1fr; } }
.shp-float { position: fixed; left: 50%; transform: translateX(-50%); bottom: 18px; z-index: 50; display: flex; gap: 22px; align-items: center; padding: 13px 22px; border-radius: 999px; background: var(--accent); color: var(--on-accent); text-decoration: none; box-shadow: 0 8px 24px rgba(0,0,0,.18); }
.shp-float[hidden] { display: none; }

.shp-buy { display: flex; flex-wrap: wrap; align-items: stretch; gap: 10px; }
.shp-buy[hidden] { display: none; }
.shp-qty { display: inline-flex; align-items: center; border: 1px solid var(--line); }
.shp-qty button { width: 38px; height: 100%; min-height: 40px; border: 0; background: none; color: var(--ink); font-size: 18px; cursor: pointer; }
.shp-qty input { width: 44px; border: 0; background: none; text-align: center; font: inherit; color: var(--ink); -moz-appearance: textfield; }
.shp-qty input::-webkit-inner-spin-button, .shp-qty input::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
</style>
<script>
(function () {
  var box = document.querySelector('[data-shop]'); if (!box) return;
  var key = box.dataset.key, sym = box.dataset.sym, lines = [];
  try { lines = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) {} if (!Array.isArray(lines)) lines = [];
  function save() { try { localStorage.setItem(key, JSON.stringify(lines)); } catch (e) {} try { window.dispatchEvent(new Event('bs-cart')); } catch (e) {} }
  function bar() {
    var b = box.querySelector('[data-shopbar]'); if (!b) return;
    var n = 0, sum = 0; lines.forEach(function (l) { n += l.qty; sum += l.qty * l.unit; });
    b.hidden = n === 0; b.querySelector('[data-n]').textContent = n; b.querySelector('[data-word]').textContent = n === 1 ? @json(__('item')) : @json(__('items'));
    b.querySelector('[data-sum]').textContent = sym + (sum / 100).toFixed(2).replace(/\.00$/, '');
  }
  function add(it, btn, n) {
    n = Math.max(1, Math.min(50, n || 1));
    var same = lines.find(function (l) { return l.id === it.id && (!l.opts || !l.opts.length); });
    if (same) { same.qty = Math.min(50, same.qty + n); } else { lines.push({ id: it.id, name: it.name, unit: it.price, qty: n, opts: [], labels: [] }); }
    save(); bar();
    if (btn) { var t = btn.textContent; btn.textContent = @json(__('Added ✓')); btn.classList.add('done'); setTimeout(function () { btn.textContent = t; btn.classList.remove('done'); }, 1400); }
  }
  var dl = box.querySelector('[data-lookbox]'), cur = null;
  function look(it) {
    cur = it; dl.querySelector('[data-lookname]').textContent = it.name; dl.querySelector('[data-lookprice]').textContent = sym + (it.price / 100).toFixed(2).replace(/\.00$/, '');
    dl.querySelector('[data-lookdesc]').textContent = it.desc || ''; dl.querySelector('[data-lookpic]').innerHTML = it.photo ? '<img src="' + it.photo + '" alt="">' : '';
    dl.querySelector('[data-lookbuy]').hidden = !it.ok; dl.querySelector('[data-lookqty]').value = 1; if (dl.showModal) dl.showModal();
  }
  box.addEventListener('click', function (e) {
    var card = e.target.closest('[data-item]');
    if (e.target.closest('[data-add]') && card) { add(JSON.parse(card.dataset.item), e.target.closest('[data-add]')); return; }
    if (e.target.closest('[data-look]') && card) { look(JSON.parse(card.dataset.item)); return; }
    var lq = e.target.closest('[data-lq]');
    if (lq) { var qi = dl.querySelector('[data-lookqty]'); qi.value = Math.max(1, Math.min(50, (+qi.value || 1) + +lq.dataset.lq)); return; }
    if (e.target.closest('[data-lookadd]') && cur) { add(cur, e.target.closest('[data-lookadd]'), +dl.querySelector('[data-lookqty]').value || 1); return; }
    if (e.target.closest('[data-lookclose]') || e.target === dl) { dl.close(); }
  });
  var open = +box.dataset.open; if (open) { var c = box.querySelector('[data-item*=\'"id":' + open + ',\']'); if (c) look(JSON.parse(c.dataset.item)); }
  bar();
})();
</script>
@endif
