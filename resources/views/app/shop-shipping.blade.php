@extends('layouts.app')
@section('title', __('Shipping'))
@section('heading', __('Shipping'))
@php
  $r = $restaurant; $m = $edit;
  $rate = old('rate', $m?->rate ?? 'flat');
  $bands = old('bands', collect((array) ($m?->bands ?? []))->map(fn ($b) => ['upto' => $rate === 'weight' ? $b[0] / 1000 : $b[0] / 100, 'price' => number_format($b[1] / 100, 2, '.', '')])->all());
  $bands = array_pad(array_values($bands), max(4, count($bands) + 2), ['upto' => '', 'price' => '']);
@endphp
@section('content')
<div style="max-width:980px">
  <p class="muted" style="margin-top:0">{{ __('The ways you send orders by post or courier. At checkout, customers see the options that go to their postcode, with the price for their parcel, and choose one for each address. A shop with no shipping options here uses its single postage price (Shop › Shops).') }}</p>
  @if ($noWeight && $list->contains(fn ($x) => $x->rate === 'weight'))
    <p class="notice notice-warn">{{ __(':v1 :v2 no weight yet, so :v3 as 0g for weight-based shipping. Add weights on each product (Shop › Products).', ['v1' => ($noWeight), 'v2' => ($noWeight === 1 ? 'product has' : 'products have'), 'v3' => ($noWeight === 1 ? 'it counts' : 'they count')]) }}</p>
  @endif

  <div class="card">
    <div class="row" style="justify-content:space-between;align-items:center;gap:12px"><h2 style="margin:0 0 10px">{{ __('Shipping options') }}</h2><a class="btn btn-sm" href="{{ route('app.shop.shipping', $r) }}#ship-form">{{ __('+ Add a shipping option') }}</a></div>
    @forelse ($list as $x)
      <div class="row" style="justify-content:space-between;gap:12px;padding:10px 0;border-top:1px solid var(--line);flex-wrap:wrap">
        <div style="flex:1;min-width:240px">
          <b>{{ $x->name }}</b>@if ($x->eta) <span class="muted">· {{ $x->eta }}</span>@endif @unless ($x->active)<span class="badge">{{ __('Off') }}</span>@endunless
          <div class="muted" style="font-size:13.5px">{{ \App\Models\ShippingMethod::RATES[$x->rate] }}: {{ $x->summary() }}</div>
          <div class="muted" style="font-size:13px">{{ __('To: :v1', ['v1' => (collect((array) $x->zones)->map(fn ($z) => ['mainland' => 'UK mainland', 'highlands' => 'Highlands', 'ni' => 'Northern Ireland', 'islands' => 'Islands'][$z] ?? $z)->implode(', ') ?: 'anywhere')]) }}@if ($x->areas) {{ __('· postcodes :v1', ['v1' => (implode(', ', $x->areas))]) }}@endif @if ($x->counties) · {{ implode(', ', $x->counties) }}@endif
            · {{ $x->shops ? $shops->whereIn('id', $x->shops)->pluck('name')->implode(', ') : __('All shops') }}@if ($x->max_grams) {{ __('· up to :v1kg', ['v1' => (rtrim(rtrim(number_format($x->max_grams / 1000, 2), '0'), '.'))]) }} @endif</div>
        </div>
        <div class="row" style="gap:6px">
          <a class="btn btn-ghost btn-sm" href="{{ route('app.shop.shipping', [$r, 'edit' => $x->id]) }}">{{ __('Edit') }}</a>
          <button type="button" class="btn btn-ghost btn-sm" data-rm-ask aria-label="Remove {{ $x->name }}">{{ __('Remove') }}</button>
          <form method="post" action="{{ route('app.shop.shipping.delete', [$r, $x->id]) }}" class="rm-confirm" data-rm-box hidden>@csrf
            <span>{{ __('Remove “:v1”? Customers won’t see it at checkout.', ['v1' => ($x->name)]) }}</span>
            <button class="btn btn-sm btn-danger">{{ __('Yes, remove') }}</button><button type="button" class="btn btn-ghost btn-sm" data-rm-keep>{{ __('Keep it') }}</button>
          </form>
        </div>
      </div>
    @empty
      <p class="muted">{{ __('None yet. Add your first one below, for example “Royal Mail Tracked 48”, flat £4.95, UK mainland.') }}</p>
    @endforelse
  </div>

  <form class="card" method="post" action="{{ $m ? route('app.shop.shipping.update', [$r, $m->id]) : route('app.shop.shipping.save', $r) }}" data-shipform>@csrf
    <h2 id="ship-form">{{ $m ? 'Edit ' . $m->name : __('Add a shipping option') }}</h2>
    @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif
    <div class="grid-2">
      <label class="field"><span>{{ __('Name customers see') }}</span><input name="name" required maxlength="80" value="{{ old('name', $m?->name) }}" placeholder="{{ __('e.g. Royal Mail Tracked 48') }}"></label>
      <label class="field"><span>{{ __('Delivery time') }} <small>{{ __('(optional)') }}</small></span><input name="eta" maxlength="80" value="{{ old('eta', $m?->eta) }}" placeholder="{{ __('e.g. 2–3 working days') }}"></label>
    </div>
    <fieldset class="field" style="border:0;padding:0;margin:0 0 12px"><span>{{ __('Where it goes') }}</span>
      @foreach (\App\Models\ShippingMethod::ZONES as $z => $zl)
        <label class="check"><input type="checkbox" name="zones[]" value="{{ $z }}" @checked(in_array($z, old('zones', $m ? (array) $m->zones : ['mainland']), true))> {{ $zl }}</label>
      @endforeach
      <small class="muted">{{ __('Worked out from the postcode. Charge more for the Highlands and islands by adding a separate option for them.') }}</small>
    </fieldset>
    <div class="grid-2">
      <label class="field"><span>{{ __('Only these postcode areas') }} <small>{{ __('(optional)') }}</small></span><input name="areas" maxlength="500" value="{{ old('areas', implode(', ', (array) ($m?->areas ?? []))) }}" placeholder="{{ __('e.g. LA, CA, DG or LA9, LA23') }}"><small class="muted">{{ __('An area (LA) covers all its districts; a district (LA9) just that one.') }}</small></label>
      <label class="field"><span>{{ __('Only these counties') }} <small>{{ __('(optional)') }}</small></span><input name="counties" maxlength="500" value="{{ old('counties', implode(', ', (array) ($m?->counties ?? []))) }}" placeholder="{{ __('e.g. Cumbria, Lancashire') }}"><small class="muted">{{ __('Matched with the county customers type, so postcode areas are more reliable.') }}</small></label>
    </div>
    @if ($shops->count() > 1)
      <fieldset class="field" style="border:0;padding:0;margin:0 0 12px"><span>{{ __('Shops') }} <small>{{ __('(none ticked: every shop)') }}</small></span>
        <div class="chips">@foreach ($shops as $sh)<label class="chip"><input type="checkbox" name="shops[]" value="{{ $sh->id }}" @checked(in_array($sh->id, old('shops', $m?->shops ?? []), true))> {{ $sh->name }}</label>@endforeach</div>
      </fieldset>
    @endif
    <div class="grid-2">
      <label class="field"><span>{{ __('How it’s priced') }}</span><select name="rate" data-rate>@foreach (\App\Models\ShippingMethod::RATES as $k => $l)<option value="{{ $k }}" @selected($rate === $k)>{{ $l }}</option>@endforeach</select></label>
      <label class="field" data-rate-show="flat item"><span data-price-label>{{ $rate === 'item' ? __('Price per item (£)') : __('Price (£)') }}</span><input type="number" name="price" min="0" max="1000" step="0.01" value="{{ old('price', $m ? number_format($m->price_pence / 100, 2, '.', '') : '') }}" placeholder="{{ __('e.g. 4.95') }}"></label>
    </div>
    <div data-rate-show="weight value">
      <p class="lbl" style="margin:4px 0 6px" data-bands-label>{{ $rate === 'value' ? __('Price by order value: for orders up to (£), charge (£)') : __('Price by weight: parcels up to (kg), charge (£)') }}</p>
      @foreach ($bands as $i => $b)
        <div class="grid-2" style="margin-bottom:6px">
          <label class="field" style="margin:0"><span class="sr-only">{{ __('Up to') }}</span><input type="number" name="bands[{{ $i }}][upto]" min="0" step="0.01" value="{{ $b['upto'] }}" placeholder="{{ $rate === 'value' ? 'e.g. 50' : 'e.g. 2' }}" aria-label="{{ __('Up to') }}"></label>
          <label class="field" style="margin:0"><span class="sr-only">{{ __('Price') }}</span><input type="number" name="bands[{{ $i }}][price]" min="0" step="0.01" value="{{ $b['price'] }}" placeholder="{{ __('e.g. 4.95') }}" aria-label="{{ __('Price (£)') }}"></label>
        </div>
      @endforeach
      <p class="muted" style="font-size:13px;margin:4px 0 10px">{{ __('A parcel over the last band can’t go by this option. Leave rows empty if you don’t need them.') }}</p>
    </div>
    <div class="grid-2">
      <label class="field"><span>{{ __('Free over (£)') }} <small>{{ __('(optional)') }}</small></span><input type="number" name="free_over" min="0" step="0.01" value="{{ old('free_over', $m && $m->free_over_pence !== null ? number_format($m->free_over_pence / 100, 2, '.', '') : '') }}" placeholder="{{ __('e.g. 75') }}"></label>
      <label class="field"><span>{{ __('Heaviest parcel (kg)') }} <small>{{ __('(optional)') }}</small></span><input type="number" name="max_kg" min="0" step="0.1" value="{{ old('max_kg', $m && $m->max_grams ? $m->max_grams / 1000 : '') }}" placeholder="{{ __('e.g. 20') }}"></label>
    </div>
    <label class="switch" style="margin:4px 0 14px"><input type="checkbox" name="active" value="1" @checked(old('active', $m?->active ?? true))> {{ __('Offer this at checkout') }}</label>
    <div class="row" style="gap:8px"><button class="btn">{{ $m ? __('Save changes') : __('Add shipping option') }}</button><a class="btn btn-ghost" href="{{ route('app.shop.shipping', $r) }}">{{ __('Cancel') }}</a></div>
  </form>
</div>
<script>
// Remove asks first, on the line itself.
document.addEventListener('click', function (e) {
  var ask = e.target.closest('[data-rm-ask]'), keep = e.target.closest('[data-rm-keep]');
  if (ask) { var box = ask.parentNode.querySelector('[data-rm-box]'); ask.hidden = true; box.hidden = false; }
  if (keep) { var b = keep.closest('[data-rm-box]'); b.hidden = true; b.parentNode.querySelector('[data-rm-ask]').hidden = false; }
});
(function () {
  var f = document.querySelector('[data-shipform]'), sel = f.querySelector('[data-rate]');
  function show() {
    var v = sel.value;
    f.querySelectorAll('[data-rate-show]').forEach(function (el) { el.hidden = el.getAttribute('data-rate-show').split(' ').indexOf(v) < 0; });
    f.querySelector('[data-price-label]').textContent = v === 'item' ? 'Price per item (£)' : 'Price (£)';
    f.querySelector('[data-bands-label]').textContent = v === 'value' ? 'Price by order value: for orders up to (£), charge (£)' : 'Price by weight: parcels up to (kg), charge (£)';
  }
  sel.addEventListener('change', show); show();
})();
</script>
@endsection
