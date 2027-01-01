{{--
  Products from the venue's shop on its website (Shop module): a grid of products with a photo, name and price.
  Each opens the product on the site's own shop page. Products with a photo come first.
--}}
@php
  $prShop = $r->allows('shop') ? $r->shops()->where('visible', true)->orderBy('id')->first() : null;
  $prItems = $prShop ? app(\App\Services\Orders::class)->shop($r, $prShop)->flatMap(fn ($m) => $m->sections)->flatMap(fn ($sec) => $sec->items)->filter(fn ($i) => $i->available)->unique('id')->sortByDesc(fn ($i) => (bool) $i->photo)->take((int) ($limit ?? 8))->values() : collect();
  $prAll = $bookingUrl('shop') ?? ($prShop ? $bsUrl(route('public.shop', [$r, $prShop->slug])) : null);
@endphp
@if ($prItems->isEmpty())
  <p class="muted">{{ __('Products coming soon.') }}</p>
@else
  <div class="pr-grid">
    @foreach ($prItems as $i)
      <div class="pr-item">@if (! $preview)<button type="button" class="fav-btn" data-shopfav="{{ $i->id }}" aria-pressed="false" aria-label="{{ __('Add to favourites') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2z"/></svg></button>@endif
      <a class="pr-card" href="{{ $bookingUrl('shop') ? $bookingUrl('shop') . '?item=' . $i->id : $bsUrl(route('public.shop.product', [$r, $prShop->slug, $i->id])) }}">
        @if ($i->photo)<img src="{{ $i->photoUrl() }}" alt="" loading="lazy">@else<span class="pr-noimg"></span>@endif
        <b>{{ $i->name }}</b>
        <span>{{ \App\Models\Booking::money((int) $i->price_pence) }}</span>
      </a></div>
    @endforeach
  </div>
  <p class="pr-all"><a class="btn" href="{{ $prAll }}">{{ __('Shop all products') }}</a></p>
@endif
@once
<style>
.pr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 22px; }
.pr-item { position: relative; display: grid; }
.pr-card { display: grid; gap: 6px; text-decoration: none; color: var(--ink); text-align: center; }
.pr-card img, .pr-noimg { width: 100%; aspect-ratio: 1; object-fit: cover; background: var(--surface); display: block; transition: transform .2s; }
.pr-card:hover img { transform: translateY(-3px); }
.pr-card b { font-family: var(--head); font-weight: 500; font-size: 19px; margin-top: 6px; }
.pr-card span { color: var(--muted); }
.pr-all { text-align: center; margin-top: 28px; }
</style>
@endonce
