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
      <label class="field"><span>Name</span><input name="name" value="{{ old('name', $s->name) }}" required maxlength="120" placeholder="e.g. Gordon’s gin 70cl"></label>
      <label class="field"><span>Kind</span><select name="category" data-cat data-retail="{{ implode(',', StockItem::RETAIL) }}">@foreach (StockItem::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category', $s->category) === $k)>{{ $l }}</option>@endforeach</select></label>
    </div>
    <div class="field"><span>Quick sizes <small>(fills in the pack below)</small></span>
      <div class="chips">@foreach (StockItem::PACKS as $label => [$u, $n])<button type="button" class="chip" data-pack="{{ $label }}" data-unit="{{ $u }}" data-size="{{ $n }}">{{ $label }}</button>@endforeach</div></div>
    <div class="grid-3">
      <label class="field"><span>Bought as</span><input name="pack_name" value="{{ old('pack_name', $s->pack_name) }}" required maxlength="30" placeholder="bottle, keg, bag, case"></label>
      <label class="field"><span>Measured in</span><select name="unit">@foreach (StockItem::UNITS as $k => $l)<option value="{{ $k }}" @selected(old('unit', $s->unit) === $k)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>Amount in one</span><input type="number" step="0.001" min="0.001" name="pack_size" value="{{ old('pack_size', $s->pack_size + 0) }}" required></label>
    </div>
    <div class="grid-3">
      <label class="field"><span>Cost of one (@cur, ex VAT)</span><input type="number" step="0.01" min="0" name="pack_cost" value="{{ old('pack_cost', $s->pack_cost_pence ? number_format($s->pack_cost_pence / 100, 2, '.', '') : '') }}"></label>
      <label class="field"><span>Supplier</span><select name="supplier_id"><option value="">—</option>@foreach ($suppliers as $sp)<option value="{{ $sp->id }}" @selected(old('supplier_id', $s->supplier_id) == $sp->id)>{{ $sp->name }}</option>@endforeach</select></label>
      <label class="field"><span>Barcode or code <small>(scan it here; the till’s search box finds it by scan too)</small></span><span class="row" style="gap:6px"><input name="code" id="stock-code" value="{{ old('code', $s->code) }}" maxlength="60" style="flex:1"><button type="button" class="btn btn-ghost btn-sm" data-scan-for="#stock-code" title="Scan with the camera">Scan</button></span></label>
    </div>
    <div class="grid-3">
      <label class="field"><span>Warn me below (how many)</span><input type="number" step="0.01" min="0" name="par_packs" value="{{ old('par_packs', $s->par !== null && $s->pack_size ? round($s->par / $s->pack_size, 2) : '') }}"></label>
      <label class="field"><span>Usually order (how many)</span><input type="number" step="0.01" min="0" name="reorder_packs" value="{{ old('reorder_packs', $s->reorder_packs) }}"></label>
      @unless ($s->exists)<label class="field"><span>How many you have now</span><input type="number" step="0.01" min="0" name="opening_packs" value="{{ old('opening_packs') }}"></label>@endunless
    </div>
    <h3>Sell it on the till as it is</h3>
    <label class="check"><input type="checkbox" name="sell_on_till" value="1" data-sell @checked(old('sell_on_till', $s->sell_on_till))> Sell it on the till as it is (e.g. a bottle of wine to take home, a jar of chutney, a branded mug or tote bag)</label>
    <div class="grid-3">
      <label class="field"><span>Price (@cur, inc VAT)</span><input type="number" step="0.01" min="0" name="sell_price" value="{{ old('sell_price', $s->sell_price_pence !== null ? number_format($s->sell_price_pence / 100, 2, '.', '') : '') }}"></label>
      @php $tx = \App\Support\Region::of($restaurant); @endphp<label class="field"><span>{{ $tx['tax'] }}</span><select name="sell_vat">@foreach ($tx['rates'] as $v => $l)<option value="{{ $v }}" @selected(\App\Support\Region::rateKey((float) old('sell_vat', $s->sell_vat ?? $tx['rate'])) === (string) $v)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>Each sale uses <small>(blank = one whole)</small></span><input type="number" step="0.001" min="0" name="sell_qty" value="{{ old('sell_qty', $s->sell_qty) }}"></label>
    </div>
    <label class="check"><input type="checkbox" name="track" value="1" @checked(old('track', $s->exists ? $s->track : true))> Track how many we have <small class="muted">(untick for unlimited: always available on the till, never counted, warned about or reordered)</small></label>
    @if ($s->exists)<label class="check"><input type="checkbox" name="active" value="1" @checked($s->active)> In use (untick to hide it)</label>@endif
    <button class="btn btn-primary">Save</button>
  </form>
  <div>
    @if ($s->exists && ! $s->track)
      <div class="card"><h2 style="margin-bottom:4px">Not tracked</h2><p class="muted" style="margin:0">Unlimited: always available on the till, and left out of stock counts, low-stock warnings and orders. Tick “Track how many we have” to count it again.</p></div>
    @endif
    @if ($s->exists && $s->track)
      <div class="card">
        <h2 style="margin-bottom:4px">{{ $s->show($s->on_hand) }} in stock</h2>
        <p class="muted" style="margin:0 0 12px">Worth {{ \App\Models\Booking::money($s->value()) }} at cost{{ $s->low() ? '. Below your alert level.' : '.' }}</p>
        <form method="post" action="{{ route('app.stock.adjust', [$r, $s]) }}" class="grid-2" style="align-items:end">@csrf @if (request('panel')) <input type="hidden" name="panel" value="1"> @endif
          <label class="field"><span>Record</span><select name="kind"><option value="waste">Waste, spillage or breakage</option><option value="adjust_out">Take off (staff drink, transfer out)</option><option value="adjust_in">Add (found, transfer in)</option></select></label>
          <div class="row" style="gap:6px"><input class="input" type="number" step="0.001" min="0.001" name="qty" placeholder="How much" required style="max-width:110px"><select class="input" name="in" style="max-width:130px"><option value="units">{{ StockItem::UNITS[$s->unit] }}</option><option value="packs">{{ $s->pack_name }}s</option></select></div>
          <label class="field" style="grid-column:1/-1"><span>Note</span><input name="note" maxlength="200" placeholder="e.g. Line cleaning, dropped bottle"></label>
          <button class="btn btn-ghost">Record</button>
        </form>
      </div>
    @endif
    @if ($s->exists)
      <div class="card">
        <h2>Used in</h2>
        @forelse ($usedIn as $u)<div class="kv"><a href="{{ route('app.menu.items.edit', [$r, $u->menu_item_id]) }}">{{ $u->menuItem?->name }}{{ $u->option ? ' (' . $u->option . ')' : '' }}</a><span>{{ StockItem::amount($u->qty, $s->unit) }}</span></div>@empty @if (($spaUse ?? collect())->isEmpty())<p class="muted" style="margin:0">Not in any recipe yet. Open a dish or drink in Menu to add it.</p>@endif @endforelse
        @foreach ($spaUse ?? [] as $u)<div class="kv"><a href="{{ route('app.spa.setup', $r) }}">{{ $u->service?->name }} <small class="muted">(spa treatment{{ $u->charge ? ', charged to guest' : '' }})</small></a><span>{{ StockItem::amount($u->qty, $s->unit) }}</span></div>@endforeach
      </div>
      <div class="card">
        <h2>Recent changes</h2>
        @forelse ($moves as $m)<div class="kv"><span>{{ $m->created_at->format(\App\Support\Region::fmt('D j M, H:i')) }} · {{ StockMove::REASONS[$m->reason] ?? $m->reason }}@if ($m->ref) · {{ $m->ref }}@endif @if ($m->note)<br><small class="muted">{{ $m->note }}</small>@endif</span><b class="{{ $m->change < 0 ? 'neg' : 'pos' }}">{{ $m->change > 0 ? '+' : '' }}{{ $s->show($m->change) }}</b></div>@empty<p class="muted" style="margin:0">No changes yet.</p>@endforelse
      </div>
    @else
      <div class="card"><h2>Tips</h2><p class="muted">Drinks: a 70cl bottle is “bottle”, measured in ml, amount 700. A 50 litre keg is “keg”, ml, 50000. Then in Menu, a pint of that beer uses 568 ml.</p><p class="muted">Food: buy rice as a “bag”, measured in grams, amount 5000, and a portion uses 90 g.</p></div>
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
