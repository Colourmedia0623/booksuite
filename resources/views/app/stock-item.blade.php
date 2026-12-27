@extends(request('panel') ? 'layouts.panel' : 'layouts.app')
@section('title', $s->exists ? $s->name : 'New stock item')
@section('heading', $s->exists ? $s->name : 'New stock item')
@php use App\Models\StockItem; use App\Models\StockMove; $r = $restaurant; @endphp
@section('content')
@unless (request('panel')) @include('app.stock.tabs') @endunless
<div class="grid-2" style="gap:18px;align-items:start">
  <form class="card" method="post" action="{{ $s->exists ? route('app.stock.update', [$r, $s]) : route('app.stock.store', $r) }}" data-stockform>@csrf @if (request('panel')) <input type="hidden" name="panel" value="1"> @endif
    @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
    <div class="grid-2">
      <label class="field"><span>{{ __('Name') }}</span><input name="name" value="{{ old('name', $s->name) }}" required maxlength="120" placeholder="{{ __('e.g. Gordon’s gin 70cl') }}"></label>
      <label class="field"><span>{{ __('Kind') }}</span><select name="category" data-cat data-retail="{{ implode(',', StockItem::RETAIL) }}">@foreach (StockItem::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category', $s->category) === $k)>{{ $l }}</option>@endforeach</select></label>
    </div>
    <div class="field"><span>{{ __('Quick sizes') }} <small>{{ __('(fills in the pack below)') }}</small></span>
      <div class="chips">@foreach (StockItem::PACKS as $label => [$u, $n])<button type="button" class="chip" data-pack="{{ $label }}" data-unit="{{ $u }}" data-size="{{ $n }}">{{ $label }}</button>@endforeach</div></div>
    <div class="grid-3">
      <label class="field"><span>{{ __('Bought as') }}</span><input name="pack_name" value="{{ old('pack_name', $s->pack_name) }}" required maxlength="30" placeholder="{{ __('bottle, keg, bag, case') }}"></label>
      <label class="field"><span>{{ __('Measured in') }}</span><select name="unit">@foreach (StockItem::UNITS as $k => $l)<option value="{{ $k }}" @selected(old('unit', $s->unit) === $k)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Amount in one') }}</span><input type="number" step="0.001" min="0.001" name="pack_size" value="{{ old('pack_size', $s->pack_size + 0) }}" required></label>
    </div>
    <div class="grid-3">
      <label class="field"><span>{{ __('Cost of one (') }}@cur{{ __(', ex VAT)') }}</span><input type="number" step="0.01" min="0" name="pack_cost" value="{{ old('pack_cost', $s->pack_cost_pence ? number_format($s->pack_cost_pence / 100, 2, '.', '') : '') }}"></label>
      <label class="field"><span>{{ __('Supplier') }}</span><select name="supplier_id"><option value="">—</option>@foreach ($suppliers as $sp)<option value="{{ $sp->id }}" @selected(old('supplier_id', $s->supplier_id) == $sp->id)>{{ $sp->name }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Barcode or code') }} <small>{{ __('(scan it here; the till’s search box finds it by scan too)') }}</small></span><span class="row" style="gap:6px"><input name="code" id="stock-code" value="{{ old('code', $s->code) }}" maxlength="60" style="flex:1"><button type="button" class="btn btn-ghost btn-sm" data-scan-for="#stock-code" title="{{ __('Scan with the camera') }}">{{ __('Scan') }}</button></span></label>
    </div>
    <div class="grid-3">
      <label class="field"><span>{{ __('Warn me below (how many)') }}</span><input type="number" step="0.01" min="0" name="par_packs" value="{{ old('par_packs', $s->par !== null && $s->pack_size ? round($s->par / $s->pack_size, 2) : '') }}"></label>
      <label class="field"><span>{{ __('Usually order (how many)') }}</span><input type="number" step="0.01" min="0" name="reorder_packs" value="{{ old('reorder_packs', $s->reorder_packs) }}"></label>
      @unless ($s->exists)<label class="field"><span>{{ __('How many you have now') }}</span><input type="number" step="0.01" min="0" name="opening_packs" value="{{ old('opening_packs') }}"></label>@endunless
    </div>
    <h3>{{ __('Sell it on the till as it is') }}</h3>
    <label class="check"><input type="checkbox" name="sell_on_till" value="1" data-sell @checked(old('sell_on_till', $s->sell_on_till))> {{ __('Sell it on the till as it is (e.g. a bottle of wine to take home, a jar of chutney, a branded mug or tote bag)') }}</label>
    <div class="grid-3">
      <label class="field"><span>{{ __('Price (') }}@cur{{ __(', inc VAT)') }}</span><input type="number" step="0.01" min="0" name="sell_price" value="{{ old('sell_price', $s->sell_price_pence !== null ? number_format($s->sell_price_pence / 100, 2, '.', '') : '') }}"></label>
      @php $tx = \App\Support\Region::of($restaurant); @endphp<label class="field"><span>{{ $tx['tax'] }}</span><select name="sell_vat">@foreach ($tx['rates'] as $v => $l)<option value="{{ $v }}" @selected(\App\Support\Region::rateKey((float) old('sell_vat', $s->sell_vat ?? $tx['rate'])) === (string) $v)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Each sale uses') }} <small>{{ __('(blank = one whole)') }}</small></span><input type="number" step="0.001" min="0" name="sell_qty" value="{{ old('sell_qty', $s->sell_qty) }}"></label>
    </div>
    <label class="check"><input type="checkbox" name="track" value="1" @checked(old('track', $s->exists ? $s->track : true))> {{ __('Track how many we have') }} <small class="muted">{{ __('(untick for unlimited: always available on the till, never counted, warned about or reordered)') }}</small></label>
    @if ($s->exists)<label class="check"><input type="checkbox" name="active" value="1" @checked($s->active)> {{ __('In use (untick to hide it)') }}</label>@endif
    <button class="btn btn-primary">{{ __('Save') }}</button>
  </form>
  <div>
    @if ($s->exists && ! $s->track)
      <div class="card"><h2 style="margin-bottom:4px">{{ __('Not tracked') }}</h2><p class="muted" style="margin:0">{{ __('Unlimited: always available on the till, and left out of stock counts, low-stock warnings and orders. Tick “Track how many we have” to count it again.') }}</p></div>
    @endif
    @if ($s->exists && $s->track)
      <div class="card">
        <h2 style="margin-bottom:4px">{{ __(':v1 in stock', ['v1' => ($s->show($s->on_hand))]) }}</h2>
        <p class="muted" style="margin:0 0 12px">{{ __('Worth :v1 at cost:v2', ['v1' => (\App\Models\Booking::money($s->value())), 'v2' => ($s->low() ? '. Below your alert level.' : '.')]) }}</p>
        <form method="post" action="{{ route('app.stock.adjust', [$r, $s]) }}" class="grid-2" style="align-items:end">@csrf @if (request('panel')) <input type="hidden" name="panel" value="1"> @endif
          <label class="field"><span>{{ __('Record') }}</span><select name="kind"><option value="waste">{{ __('Waste, spillage or breakage') }}</option><option value="adjust_out">{{ __('Take off (staff drink, transfer out)') }}</option><option value="adjust_in">{{ __('Add (found, transfer in)') }}</option></select></label>
          <div class="row" style="gap:6px"><input class="input" type="number" step="0.001" min="0.001" name="qty" placeholder="{{ __('How much') }}" required style="max-width:110px"><select class="input" name="in" style="max-width:130px"><option value="units">{{ StockItem::UNITS[$s->unit] }}</option><option value="packs">{{ $s->pack_name }}s</option></select></div>
          <label class="field" style="grid-column:1/-1"><span>{{ __('Note') }}</span><input name="note" maxlength="200" placeholder="{{ __('e.g. Line cleaning, dropped bottle') }}"></label>
          <button class="btn btn-ghost">{{ __('Record') }}</button>
        </form>
      </div>
    @endif
    @if ($s->exists)
      <div class="card">
        <h2>{{ __('Used in') }}</h2>
        @forelse ($usedIn as $u)<div class="kv"><a href="{{ route('app.menu.items.edit', [$r, $u->menu_item_id]) }}">{{ $u->menuItem?->name }}{{ $u->option ? ' (' . $u->option . ')' : '' }}</a><span>{{ StockItem::amount($u->qty, $s->unit) }}</span></div>@empty @if (($spaUse ?? collect())->isEmpty())<p class="muted" style="margin:0">{{ __('Not in any recipe yet. Open a dish or drink in Menu to add it.') }}</p>@endif @endforelse
        @foreach ($spaUse ?? [] as $u)<div class="kv"><a href="{{ route('app.spa.setup', $r) }}">{{ $u->service?->name }} <small class="muted">{{ __('(spa treatment:v1)', ['v1' => ($u->charge ? ', charged to guest' : '')]) }}</small></a><span>{{ StockItem::amount($u->qty, $s->unit) }}</span></div>@endforeach
      </div>
      <div class="card">
        <h2>{{ __('Recent changes') }}</h2>
        @forelse ($moves as $m)<div class="kv"><span>{{ $m->created_at->format(\App\Support\Region::fmt('D j M, H:i')) }} · {{ StockMove::REASONS[$m->reason] ?? $m->reason }}@if ($m->ref) · {{ $m->ref }}@endif @if ($m->note)<br><small class="muted">{{ $m->note }}</small>@endif</span><b class="{{ $m->change < 0 ? 'neg' : 'pos' }}">{{ $m->change > 0 ? '+' : '' }}{{ $s->show($m->change) }}</b></div>@empty<p class="muted" style="margin:0">{{ __('No changes yet.') }}</p>@endforelse
      </div>
    @else
      <div class="card"><h2>{{ __('Tips') }}</h2><p class="muted">{{ __('Drinks: a 70cl bottle is “bottle”, measured in ml, amount 700. A 50 litre keg is “keg”, ml, 50000. Then in Menu, a pint of that beer uses 568 ml.') }}</p><p class="muted">{{ __('Food: buy rice as a “bag”, measured in grams, amount 5000, and a portion uses 90 g.') }}</p></div>
    @endif
  </div>
</div>
<script>
document.querySelectorAll('[data-pack]').forEach(function (b) { b.addEventListener('click', function () {
  var f = document.querySelector('[data-stockform]'), name = b.getAttribute('data-pack').split(' ')[0].toLowerCase();
  f.elements.pack_name.value = name === 'each' ? 'each' : name; f.elements.unit.value = b.getAttribute('data-unit'); f.elements.pack_size.value = b.getAttribute('data-size');
}); });
</script>
@endsection
@push('scripts')
<script>
(function () {
  var c = document.querySelector('[data-cat]'), t = document.querySelector('[data-sell]'); if (!c || !t) { return; }
  var retail = c.getAttribute('data-retail').split(','), touched = t.checked;
  t.addEventListener('change', function () { touched = true; });
  c.addEventListener('change', function () { if (!touched) { t.checked = retail.indexOf(c.value) > -1; t.dispatchEvent(new Event('change')); touched = false; } });
})();
</script>
@endpush
