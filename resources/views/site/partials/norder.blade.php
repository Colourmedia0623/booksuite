{{--
  Ordering drawn in the website template itself (no frame): the order menu in columns with Add buttons, and a basket
  floating at the bottom of the screen. "View order" opens BookSuite's order page with the basket, for times,
  details and payment. Dishes with choices (sizes, sides) are chosen on that page.
--}}
@php
  $noMenus = app(\App\Services\Orders::class)->menus($r, true);
  $noSym = preg_replace('/[0-9.,\s]/u', '', \App\Models\Booking::money(100)) ?: '£';
@endphp
<div data-fm data-norder data-key="bs-site-cart-{{ $r->id }}" data-go="{{ $bsUrl(route('public.order', $r)) }}" data-sym="{{ $noSym }}" @if ($preview) data-preview @endif>
  @if ($noMenus->count() > 1)<div class="fm-tabs" role="tablist">@foreach ($noMenus as $mi => $m)<button type="button" role="tab" @class(['on' => ! $mi]) aria-selected="{{ $mi ? 'false' : 'true' }}">{{ $m->name }}</button>@endforeach</div>@endif
  @forelse ($noMenus as $mi => $m)
    <div class="fm-menu" @if ($mi) hidden @endif>
      @foreach ($m->sections as $sx)
        @continue($sx->items->isEmpty())
        <div class="fm-sec">
          <h3>{{ $sx->name }}</h3>
          @if ($sx->note)<p class="fm-note">{{ $sx->note }}</p>@endif
          <div class="fm-grid">
            @foreach ($sx->items as $it)
              <article @class(['fm-item', 'no-item', 'soldout' => ! $it->available])>
                <div>
                  <div class="fm-top"><b>{{ $it->name }}</b><em>{{ $it->hasVariants() ? __('from') . ' ' : '' }}{{ $it->shownPrice($r) }}</em></div>
                  @if ($it->dietary)<div class="fm-tags">@foreach ($it->dietary as $dk)<span title="{{ \App\Models\MenuItem::DIETARY[$dk][1] ?? $dk }}">{{ \App\Models\MenuItem::DIETARY[$dk][0] ?? $dk }}</span>@endforeach</div>@endif
                  @if ($it->description)<p>{{ $it->description }}</p>@endif
                  <details class="fm-all"><summary>{{ __('Allergens') }}</summary><span>{{ $it->allergens ? __('Contains') . ' ' . collect($it->allergens)->map(fn ($a) => strtolower(\App\Models\MenuItem::ALLERGENS[$a] ?? $a))->implode(', ') . '.' : __('None of the 14 major allergens listed.') }}</span></details>
                  <div class="no-add">
                    @if ($it->available)
                      @php $hasOpts = ! empty($it->options) || $it->hasVariants(); @endphp
                      <button type="button" class="btn" data-oadd data-id="{{ $it->id }}" data-name="{{ $it->name }}" data-price="{{ (int) $it->price_pence }}" data-opt="{{ $hasOpts ? 1 : 0 }}">{{ $hasOpts ? __('Choose') : __('Add') }}</button><span class="no-q" data-q="{{ $it->id }}" hidden></span>
                    @else<small class="fm-out">{{ __('Sold out today') }}</small>@endif
                  </div>
                </div>
                @if ($it->photoUrl())<img src="{{ $it->photoUrl() }}" alt="" loading="lazy">@endif
              </article>
            @endforeach
          </div>
        </div>
      @endforeach
    </div>
  @empty
    <p class="lead">{{ __('Online ordering is closed just now.') }}</p>
  @endforelse
</div>
@once
<div class="no-bar" data-obar hidden><a class="btn" data-ogo href="#"><span data-ocount></span> · {{ __('View order') }} · <span data-osum></span></a></div>
<style>
.no-add { display: flex; align-items: center; gap: 10px; margin-top: 12px; }
.no-add .btn { padding: 8px 18px; font-size: 14px; cursor: pointer; }
.no-q { font-size: 13.5px; color: var(--muted); }
.no-bar { position: fixed; left: 0; right: 0; bottom: 14px; z-index: 60; display: flex; justify-content: center; padding: 0 12px; pointer-events: none; }
.no-bar[hidden] { display: none; }
.no-bar .btn { pointer-events: auto; width: min(700px, 100%); padding: 17px 22px; font-size: 17px; box-shadow: 0 10px 30px rgba(0, 0, 0, .22); }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var box = document.querySelector('[data-norder]'), bar = document.querySelector('[data-obar]');
  if (!box || !bar) { return; }
  var key = box.dataset.key, go = box.dataset.go, sym = box.dataset.sym || '£', cart = {};
  try { cart = JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (e) { cart = {}; }
  function save() { try { localStorage.setItem(key, JSON.stringify(cart)); } catch (e) {} }
  function money(p) { return sym + (p % 100 ? (p / 100).toFixed(2) : String(p / 100)); }
  function link(extra) {
    var list = Object.keys(cart).map(function (k) { return [+k, cart[k].q]; });
    var b = btoa(JSON.stringify(list)).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    return go + (go.indexOf('?') < 0 ? '?' : '&') + (list.length ? 'cart=' + b + '&' : '') + extra;
  }
  function draw() {
    var n = 0, sum = 0;
    Object.keys(cart).forEach(function (k) { n += cart[k].q; sum += cart[k].q * cart[k].p; });
    box.querySelectorAll('[data-q]').forEach(function (q) { var c = cart[q.dataset.q]; q.hidden = !c; q.textContent = c ? c.q + ' in your basket' : ''; });
    bar.hidden = n === 0;
    bar.querySelector('[data-ocount]').textContent = n + (n === 1 ? ' item' : ' items');
    bar.querySelector('[data-osum]').textContent = money(sum);
  }
  // Handing over to the order page: the basket goes with it, and starts again here.
  function leave(extra) { if (box.hasAttribute('data-preview')) { return; } var u = link(extra); cart = {}; save(); location.href = u; }
  bar.querySelector('[data-ogo]').addEventListener('click', function (e) { e.preventDefault(); leave('basket=1'); });
  box.addEventListener('click', function (e) {
    var b = e.target.closest('[data-oadd]'); if (!b) { return; }
    if (b.dataset.opt === '1') { leave('pick=' + b.dataset.id); return; }
    var c = cart[b.dataset.id] || { q: 0, p: +b.dataset.price };
    c.q = Math.min(50, c.q + 1); cart[b.dataset.id] = c; save(); draw();
  });
  draw();
});
</script>
@endonce
