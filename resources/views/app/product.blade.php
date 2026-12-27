@extends('layouts.app')
@php
  $r = $restaurant; $hamper = $item->kind === 'hamper'; $noun = $hamper ? 'hamper' : 'product';
  $inv = $item->exists ? $item->inventory() : ['mode' => 'new', 'line' => null, 'item' => null];
  $mode = old('inventory', $hamper ? 'none' : ($item->exists ? $inv['mode'] : 'own'));
  $inIds = collect(old('collections', $item->collections->pluck('id')->all()))->map(fn ($v) => (int) $v)->all();
  $tx = \App\Support\Region::of($r);
  // Businesses that type prices without VAT see them that way; we store them with VAT.
  $exEntry = $r->vatRegistered() && $r->setting('tax_entry') === 'ex';
  $rateNow = (float) ($item->vat_rate ?? 0);
  $typed = fn ($p) => $p === null ? '' : number_format(($exEntry ? $p / (1 + $rateNow / 100) : $p) / 100, 2, '.', '');
  $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.');
@endphp
@section('title', $item->exists ? $item->name : 'New ' . $noun)
@section('heading', $item->exists ? $item->name : 'New ' . $noun)
@section('actions')<a class="btn btn-ghost" href="{{ route('app.products', $r) }}">{{ __('← All products') }}</a>@endsection
@section('content')
<form method="post" enctype="multipart/form-data" action="{{ $item->exists ? route('app.products.update', [$r, $item]) : route('app.products.store', $r) }}" class="grid-2" style="gap:18px;align-items:start">@csrf
  <input type="hidden" name="kind" value="{{ $item->kind }}">
  <div>
    <div class="card">
      @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
      <label class="field"><span>{{ __(':v1 name', ['v1' => (ucfirst($noun))]) }}</span><input name="name" value="{{ old('name', $item->name) }}" required maxlength="120" autofocus placeholder="{{ $hamper ? 'e.g. Medium hamper' : 'e.g. Vintage cheddar, 200g' }}"></label>
      <label class="field"><span>{{ __('Description') }}</span><textarea name="description" rows="4" maxlength="1000" placeholder="{{ $hamper ? 'The basket, and what makes it a good present' : 'What it is, where it’s from, how to enjoy it' }}">{{ old('description', $item->description) }}</textarea></label>
      <div class="grid-3">
        <label class="field"><span>{{ __('Price (') }}@cur{{ $exEntry ? ', without ' . $tx['tax'] : '' }}){{ $hamper ? __(' for the basket') : '' }}@unless ($hamper) <small>{{ __('(or set sizes below)') }}</small>@endunless</span><input type="number" name="price" min="0" max="10000" step="0.01" value="{{ old('price', $typed($item->price_pence)) }}"></label>
        <label class="field"><span>{{ $tx['tax'] }}</span><select name="vat_rate">@foreach ($tx['rates'] as $v => $l)<option value="{{ $v }}" @selected(\App\Support\Region::rateKey((float) old('vat_rate', $item->vat_rate ?? 0)) === (string) $v)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('SKU') }} <small>{{ __('(optional)') }}</small></span><input name="sku" value="{{ old('sku', $item->sku) }}" maxlength="40" placeholder="{{ __('e.g. CHE-CHED-200') }}"></label>
        <label class="field"><span>{{ __('Weight for shipping') }} <small>{{ __('(grams, packed)') }}</small></span><input type="number" name="weight_grams" min="0" max="100000" step="1" value="{{ old('weight_grams', $item->weight_grams) }}" placeholder="{{ __('e.g. 250') }}"></label>
      </div>
      @php $giftNow = old('sell_as', $item->sell_as) ?: ($item->exists && $item->isFillHamper() ? 'gift' : 'shop'); @endphp
      <fieldset class="field" style="border:0;padding:0;margin:4px 0 12px"><span>{{ __('How it’s sold online') }}</span>
        <label class="check"><input type="radio" name="sell_as" value="shop" @checked($giftNow === 'shop')> <span><b>{{ __('Shop item') }}</b>{{ __(': added to the basket like anything else, and sent with the rest of the order') }}</span></label>
        <label class="check"><input type="radio" name="sell_as" value="gift" @checked($giftNow === 'gift')> <span><b>{{ __('Gift') }}</b>{{ __(': each one can have its own gift message, go to its own address with its own delivery option, and have a dispatch date') }}</span></label>
      </fieldset>
      @php $waysNow = $item->ways === null ? array_keys(\App\Models\MenuItem::WAYS) : (array) $item->ways; @endphp
      <fieldset class="field" style="border:0;padding:0;margin:0 0 12px"><span>{{ __('How it can reach the customer online') }} <small>{{ __('(untick what it can’t do: e.g. chilled food not by post)') }}</small></span>
        <input type="hidden" name="ways_sent" value="1">
        <div class="row" style="gap:16px;flex-wrap:wrap">@foreach (\App\Models\MenuItem::WAYS as $v => $l)<label class="check"><input type="checkbox" name="ways[]" value="{{ $v }}" @checked(in_array($v, old('ways', $waysNow), true))> {{ $l }}</label>@endforeach</div>
        <small class="muted">{{ __('Only the ways its shop offers are shown at checkout. If nothing is ticked it can only be bought on the till.') }}</small>
      </fieldset>
      {{-- A kit or bundle: its own product and SKU, made up of other products (each with its own stock). --}}
      @php
        $kitPick = \App\Models\MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->with('recipe.stockItem')->when($item->exists, fn ($q) => $q->where('id', '!=', $item->id))->orderBy('name')->get()
          ->map(function ($p) { $inv = $p->inventory(); return ['id' => $p->id, 'n' => $p->name, 's' => $p->sku, 'p' => $p->price(), 'i' => $p->photoUrl(), 'on' => (bool) $p->available,
            'st' => $inv['item'] && $inv['item']->track !== false ? (float) $inv['item']->on_hand : null, 'per' => (float) ($inv['line']->qty ?? 1)]; })->values();
        $kitNow = collect(old('kit') ? json_decode(old('kit'), true) : ((array) $item->kit ?: collect($item->exists ? preg_split('/\R/', (string) $item->contents) : [])->map(fn ($n) => trim($n))->filter()->map(fn ($n) => ($m = $kitPick->firstWhere('n', $n)) ? ['id' => $m['id'], 'qty' => 1] : null)->filter()->values()->all()))->values();
      @endphp
      <div class="field inside-ed" data-kit-ed>
        <span>{{ __('Kit or bundle: made up of') }} <small>{{ __('(products you sell, each with its own stock. Selling one takes stock off each; if one runs out, this can’t be sold until you swap it)') }}</small></span>
        <input type="hidden" name="kit" data-kit-val value="{{ json_encode($kitNow) }}">
        <p class="kit-warn" data-kit-warn hidden></p>
        <ul class="inside-list" data-kit-list></ul>
        <div class="inside-add">
          <input type="search" data-kit-q placeholder="{{ __('Add a product: search by name or SKU') }}" autocomplete="off" aria-label="{{ __('Add a product to the kit') }}">
          <ul class="inside-sug" data-kit-sug hidden></ul>
        </div>
      </div>
      <script>
      (function () {
        var box = document.querySelector('[data-kit-ed]'), val = box.querySelector('[data-kit-val]'), list = box.querySelector('[data-kit-list]'), q = box.querySelector('[data-kit-q]'), sug = box.querySelector('[data-kit-sug]'), warn = box.querySelector('[data-kit-warn]');
        var all = @json($kitPick), rows = []; try { rows = JSON.parse(val.value) || []; } catch (e) { rows = []; }
        var pick = -1, found = [];
        function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; }
        function prod(id) { return all.filter(function (p) { return p.id === +id; })[0]; }
        function short(r) { var p = prod(r.id); return !p || !p.on || (p.st !== null && p.st < p.per * r.qty); }
        function draw() {
          rows = rows.filter(function (r) { return prod(r.id); });
          val.value = JSON.stringify(rows.map(function (r) { return { id: r.id, qty: r.qty }; }));
          var bad = rows.filter(short).map(function (r) { return prod(r.id).n; });
          warn.hidden = !bad.length; warn.innerHTML = bad.length ? '<b>Can’t be sold right now:</b> ' + esc(bad.join(', ')) + (bad.length === 1 ? ' is' : ' are') + ' out of stock or switched off. Swap ' + (bad.length === 1 ? 'it' : 'them') + ' for something else, or restock.' : '';
          list.innerHTML = rows.length ? rows.map(function (r, k) {
            var p = prod(r.id), out = short(r);
            return '<li class="' + (out ? 'kit-out' : '') + '">' + (p.i ? '<img src="' + esc(p.i) + '" alt="">' : '<span class="inside-dot"></span>')
              + '<span class="inside-n">' + esc(p.n) + (p.s ? ' <small>' + esc(p.s) + '</small>' : '') + '<small class="kit-st">' + (!p.on ? 'Switched off' : (p.st === null ? 'Stock not counted' : (p.st <= 0 ? 'Out of stock' : (+p.st.toFixed(2)) + ' in stock'))) + '</small></span>'
              + '<label class="kit-q"><span class="sr-only">How many</span><input type="number" min="1" max="99" value="' + r.qty + '" data-qty="' + k + '"></label>'
              + '<small class="muted">' + esc(p.p || '') + '</small>'
              + '<span class="inside-mv"><button type="button" data-up="' + k + '" aria-label="Move up" ' + (k ? '' : 'disabled') + '>↑</button><button type="button" data-dn="' + k + '" aria-label="Move down" ' + (k < rows.length - 1 ? '' : 'disabled') + '>↓</button></span>'
              + '<button type="button" class="inside-x" data-x="' + k + '" aria-label="Remove ' + esc(p.n) + '" title="Remove">×</button></li>';
          }).join('') : '<li class="muted inside-none">Not a kit. Search below to add the products it’s made up of.</li>';
        }
        function add(p) { var have = rows.filter(function (r) { return r.id === p.id; })[0]; if (have) { have.qty++; } else { rows.push({ id: p.id, qty: 1 }); } q.value = ''; sug.hidden = true; draw(); q.focus(); }
        function suggest() {
          var t = q.value.trim().toLowerCase(); pick = -1;
          if (!t) { sug.hidden = true; return; }
          found = all.filter(function (p) { return p.n.toLowerCase().indexOf(t) >= 0 || (p.s || '').toLowerCase().indexOf(t) >= 0; }).slice(0, 8);
          sug.innerHTML = found.length ? found.map(function (p, k) { return '<li data-k="' + k + '">' + (p.i ? '<img src="' + esc(p.i) + '" alt="">' : '') + '<span>' + esc(p.n) + (p.s ? ' <small>' + esc(p.s) + '</small>' : '') + '</span><small class="muted">' + (p.st === null ? '' : (p.st <= 0 ? 'Out of stock · ' : (+p.st.toFixed(2)) + ' in stock · ')) + esc(p.p || '') + '</small></li>'; }).join('')
            : '<li class="inside-free">No product matches “' + esc(q.value.trim()) + '”. Add it in Products first.</li>';
          sug.hidden = false;
        }
        q.addEventListener('input', suggest);
        q.addEventListener('keydown', function (e) {
          var items = sug.querySelectorAll('li[data-k]');
          if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); pick = Math.max(0, Math.min(items.length - 1, pick + (e.key === 'ArrowDown' ? 1 : -1))); items.forEach(function (li, k) { li.classList.toggle('on', k === pick); }); }
          if (e.key === 'Enter') { e.preventDefault(); if (pick >= 0 && found[pick]) { add(found[pick]); } else if (found.length === 1) { add(found[0]); } }
          if (e.key === 'Escape') { sug.hidden = true; }
        });
        sug.addEventListener('mousedown', function (e) { var li = e.target.closest('li[data-k]'); if (!li) { return; } e.preventDefault(); add(found[+li.getAttribute('data-k')]); });
        q.addEventListener('blur', function () { setTimeout(function () { sug.hidden = true; }, 150); });
        list.addEventListener('input', function (e) { if (e.target.matches('[data-qty]')) { rows[+e.target.getAttribute('data-qty')].qty = Math.max(1, Math.min(99, parseInt(e.target.value, 10) || 1)); val.value = JSON.stringify(rows); var b = rows.filter(short); warn.hidden = !b.length; } });
        list.addEventListener('change', function (e) { if (e.target.matches('[data-qty]')) { draw(); } });
        list.addEventListener('click', function (e) {
          var b = e.target.closest('button'); if (!b) { return; }
          if (b.hasAttribute('data-x')) { rows.splice(+b.getAttribute('data-x'), 1); }
          if (b.hasAttribute('data-up')) { var k = +b.getAttribute('data-up'); rows.splice(k - 1, 0, rows.splice(k, 1)[0]); }
          if (b.hasAttribute('data-dn')) { var j = +b.getAttribute('data-dn'); rows.splice(j + 1, 0, rows.splice(j, 1)[0]); }
          draw();
        });
        draw();
      })();
      </script>
      <label class="field" style="max-width:420px"><span>{{ __('Pictures, when the product is opened') }}</span><select name="photo_layout">
        @foreach (['' => 'As its collection or shop is set', 'main' => 'One large picture, with small ones to switch between', 'grid' => 'A grid of all the pictures, details beside them'] as $v => $l)<option value="{{ $v }}" @selected((string) old('photo_layout', $item->photo_layout) === $v)>{{ $l }}</option>@endforeach
      </select></label>
      <label class="field" style="max-width:320px"><span>{{ __('Barcode') }} <small>{{ __('(optional: scan it on the till)') }}</small></span><input name="barcode" value="{{ old('barcode', $item->barcode) }}" maxlength="40" inputmode="numeric" placeholder="{{ __('e.g. 5012345678900') }}"></label>
    </div>

    @if ($hamper)
      <div class="card">
        <h2>{{ __('Make your own: filling it') }}</h2>
        <p class="muted" style="font-size:13.5px;margin-top:0">{{ __('Customers choose this base, then fill it from your products. The price above is for the base itself; each product adds its own price, and its stock comes off.') }}</p>
        <label class="field" style="max-width:220px"><span>{{ __('How many things fit') }}</span><input type="number" name="hamper_size" min="1" max="40" required value="{{ old('hamper_size', $item->hamper_size ?? 5) }}"></label>
        @php $fillNow = collect(old('hamper_fill', $item->hamper_fill ?? []))->map(fn ($v) => (int) $v)->all(); @endphp
        <div class="field"><span>{{ __('Fill from these collections') }} <small>{{ __('(none ticked: every product)') }}</small></span>
          @php $limNow = (array) old('hamper_limits', $item->hamper_limits ?? []); @endphp
          <div class="chips">@forelse ($collections as $c)<label class="chip"><input type="checkbox" name="hamper_fill[]" value="{{ $c->id }}" @checked(in_array($c->id, $fillNow, true))> {{ $c->name }}</label>@empty<span class="muted">{{ __('Make some collections first, or leave it to fill from every product.') }}</span>@endforelse</div>
        </div>
        @if ($collections->isNotEmpty())
        <div class="field" data-limits><span>{{ __('The most it takes from each') }} <small>{{ __('(e.g. 2 from White wine: bottles take room. Blank: no limit beyond the size)') }}</small></span>
          <div class="lim-grid">
            @foreach ($collections as $c)
              <label class="lim-row" data-lim-for="{{ $c->id }}" @unless (in_array($c->id, $fillNow, true)) hidden @endunless><span>{{ $c->name }}</span><input type="number" name="hamper_limits[{{ $c->id }}]" min="0" max="99" inputmode="numeric" value="{{ $limNow[$c->id] ?? ($limNow[(string) $c->id] ?? '') }}" placeholder="{{ __('No limit') }}" aria-label="Most from {{ $c->name }}"></label>
            @endforeach
          </div>
          <p class="muted" data-lim-none style="font-size:12.5px;margin:4px 0 0" @if ($fillNow) hidden @endif>{{ __('Tick the collections it fills from above to set a limit for any of them.') }}</p>
        </div>
        <script>
        document.addEventListener('change', function (e) {
          if (!e.target.matches('input[name="hamper_fill[]"]')) { return; }
          var on = Array.prototype.map.call(document.querySelectorAll('input[name="hamper_fill[]"]:checked'), function (x) { return x.value; });
          document.querySelectorAll('[data-lim-for]').forEach(function (r) { r.hidden = on.indexOf(r.getAttribute('data-lim-for')) < 0; });
          document.querySelector('[data-lim-none]').hidden = on.length > 0;
        });
        </script>
        @endif
        <label class="field"><span>{{ __('Finishing touches') }} <small>{{ __('(optional, one group per line)') }}</small></span>
          <textarea name="options" rows="2" maxlength="3000" placeholder="{{ __('Finishing touches (any): Ribbon & wrap +2.50, Cheese knife +6.00, Gift card') }}">{{ old('options', $item->optionsText()) }}</textarea></label>
      </div>
    @else
      @php
        $vs = collect(old('variants', collect($item->variants ?? [])->map(fn ($v) => ['name' => $v['name'], 'price' => $typed($v['price_pence']), 'sku' => $v['sku'] ?? '', 'barcode' => $v['barcode'] ?? '',
          'on_hand' => ($si = \App\Models\StockItem::where('menu_item_id', $item->id)->where('variant', $v['name'])->first()) ? rtrim(rtrim(number_format((float) $si->on_hand, 3, '.', ''), '0'), '.') : ''])->all()));
      @endphp
      <details class="card" @if ($vs->isNotEmpty()) open @endif>
        <summary><h2 style="display:inline">{{ __('Sizes or weights') }}</h2> <small class="muted">{{ __('(optional: 200g and 500g, small and large…)') }}</small></summary>
        <p class="muted" style="font-size:13.5px">{{ __('Each has its own price, codes and stock. Customers pick one; the price above becomes “from” the lowest.') }}</p>
        <label class="field" style="max-width:240px"><span>{{ __('Customers choose a') }}</span><input name="variant_label" maxlength="30" value="{{ old('variant_label', $item->variant_label) }}" placeholder="{{ __('Size, Weight, Bottle…') }}"></label>
        @if ($errors->has('variants'))<div class="notice notice-warn">{{ $errors->first('variants') }}</div>@endif
        <table class="dtable">
          <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Price (') }}@cur{{ $exEntry ? ' ex ' . $tx['tax'] : '' }})</th><th>{{ __('SKU') }}</th><th>{{ __('Barcode') }}</th><th>{{ __('In stock') }} <small>{{ __('(when counted here)') }}</small></th></tr></thead>
          @for ($i = 0; $i < max(3, $vs->count() + 1); $i++)
            @php $v = $vs[$i] ?? []; @endphp
            <tr>
              <td><input class="input" name="variants[{{ $i }}][name]" value="{{ $v['name'] ?? '' }}" maxlength="60" placeholder="{{ ['200g', '500g', '1kg'][$i] ?? '' }}"></td>
              <td><input class="input" type="number" step="0.01" min="0" name="variants[{{ $i }}][price]" value="{{ $v['price'] ?? '' }}" style="max-width:110px"></td>
              <td><input class="input" name="variants[{{ $i }}][sku]" value="{{ $v['sku'] ?? '' }}" maxlength="40" style="max-width:140px"></td>
              <td><input class="input" name="variants[{{ $i }}][barcode]" value="{{ $v['barcode'] ?? '' }}" maxlength="40" inputmode="numeric" style="max-width:160px"></td>
              <td><input class="input" type="number" step="1" min="0" name="variants[{{ $i }}][on_hand]" value="{{ $v['on_hand'] ?? '' }}" style="max-width:100px"></td>
            </tr>
          @endfor
        </table>
        <p class="muted" style="font-size:12.5px;margin:8px 0 0">{{ __('Leave a row blank to skip it. Save to get another empty row.') }}</p>
      </details>
      <div class="card">
        <h2>{{ __('Inventory') }}</h2>
        <div class="seg" style="grid-auto-columns:1fr">
          <label><input type="radio" name="inventory" value="own" @checked($mode === 'own')> {{ __('Count it here') }}</label>
          <label><input type="radio" name="inventory" value="link" @checked($mode === 'link')> {{ __('Use a stock item') }}</label>
          <label><input type="radio" name="inventory" value="none" @checked($mode === 'none')> {{ __('Don’t track') }}</label>
        </div>
        <div data-inv="own">
          <p class="muted" style="font-size:13.5px;margin-top:0">{{ __('The product keeps its own count. Each sale (shop, till or hamper) takes one off, and it shows as sold out when there are none.') }}</p>
          <div class="grid-2">
            <label class="field"><span>{{ __('In stock now') }}</span><input type="number" name="on_hand" min="0" step="1" value="{{ old('on_hand', $inv['mode'] === 'own' ? $qty($inv['item']->on_hand) : '') }}" placeholder="{{ __('e.g. 24') }}"></label>
            <label class="field"><span>{{ __('Warn me when down to') }}</span><input type="number" name="low_at" min="0" step="1" value="{{ old('low_at', $inv['mode'] === 'own' ? $qty($inv['item']->par) : 3) }}"></label>
          </div>
          @if ($inv['mode'] === 'own' && $inv['item']?->exists && $r->allows('stock'))<p style="font-size:13px;margin:0"><a href="{{ route('app.stock.item', [$r, $inv['item']]) }}">{{ __('See its history in Stock') }}</a></p>@endif
        </div>
        <div data-inv="link">
          <p class="muted" style="font-size:13.5px;margin-top:0">{{ __('For things cut or poured from something bigger: a wedge from a cheese truckle, a glass from a bottle. Each sale takes this much off the stock item.') }}</p>
          <div class="grid-2">
            <label class="field"><span>{{ __('Stock item') }}</span><select name="stock_item_id"><option value="">{{ __('Choose…') }}</option>@foreach ($stock->whereNull('menu_item_id') as $s)<option value="{{ $s->id }}" data-unit="{{ \App\Models\StockItem::UNITS[$s->unit] ?? '' }}" @selected((int) old('stock_item_id', $inv['mode'] === 'link' ? $inv['item']->id : 0) === $s->id)>{{ $s->name }} ({{ $qty($s->on_hand) }} {{ \App\Models\StockItem::UNITS[$s->unit] ?? '' }})</option>@endforeach</select></label>
            <label class="field"><span>{{ __('Taken off per sale') }} <small data-unit-label></small></span><input type="number" name="per_sale" min="0.001" step="0.001" value="{{ old('per_sale', $inv['mode'] === 'link' ? $qty($inv['line']->qty) : 1) }}"></label>
          </div>
          @if ($stock->whereNull('menu_item_id')->isEmpty())<p class="muted" style="font-size:13px;margin:0">{{ __('Nothing in Stock yet.') }} @if ($r->allows('stock'))<a href="{{ route('app.stock', $r) }}">{{ __('Add stock items') }}</a>@endif</p>@endif
        </div>
        <div data-inv="none"><p class="muted" style="font-size:13.5px;margin:0">{{ __('Always available until you mark it sold out.') }}</p></div>
      </div>
      <div class="card">
        <h2>{{ __('Options') }} <small class="muted">{{ __('(optional)') }}</small></h2>
        <label class="field" style="margin:0"><span>{{ __('One group per line') }}</span>
          <textarea name="options" rows="2" maxlength="3000" placeholder="{{ __('Size (choose 1): 200g, 500g +6.00
Gift wrap (any): Wrapped +2.50') }}">{{ old('options', $item->optionsText()) }}</textarea>
          <small class="hint">{{ __('“choose 1” means they must pick one; “any” means optional. Add a price after a + sign.') }}</small></label>
      </div>
    @endif

    <div class="card">
      <h2>{{ __('Labels and allergens') }}</h2>
      <div class="field"><span>{{ __('Labels') }}</span>
        <div class="chips">@foreach (array_diff_key(\App\Models\MenuItem::DIETARY, \App\Models\MenuItem::HEAT) as $k => [$short, $long])<label class="chip"><input type="checkbox" name="dietary[]" value="{{ $k }}" @checked(in_array($k, old('dietary', $item->dietary ?? [])))> {{ $long }}</label>@endforeach</div>
      </div>
      @php $heatNow = old('heat', collect($item->dietary ?? [])->first(fn ($k) => isset(\App\Models\MenuItem::HEAT[$k]))); @endphp
      <div class="field"><span>{{ __('Heat') }}</span>
        <div class="chips"><label class="chip"><input type="radio" name="heat" value="" @checked(! $heatNow)> {{ __('Not spicy') }}</label>@foreach (\App\Models\MenuItem::HEAT as $k => $n)<label class="chip chip-heat"><input type="radio" name="heat" value="{{ $k }}" @checked($heatNow === $k)> {{ str_repeat('🌶', $n) }}</label>@endforeach</div>
      </div>
      <div class="field" style="margin:0"><span>{{ __('Contains these allergens') }}</span>
        <div class="chips">@foreach (\App\Models\MenuItem::ALLERGENS as $k => $label)<label class="chip chip-allergen"><input type="checkbox" name="allergens[]" value="{{ $k }}" @checked(in_array($k, old('allergens', $item->allergens ?? [])))> {{ $label }}</label>@endforeach</div>
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <h2>{{ __('Status') }}</h2>
      <label class="switch" style="margin:0 0 8px"><input type="checkbox" name="available" value="1" @checked(old('available', $item->available))> {{ __('Available (untick when sold out)') }}</label>
      <label class="switch" style="margin:0 0 8px"><input type="checkbox" name="takeaway" value="1" @checked(old('takeaway', $item->takeaway ?? true))> {{ __('In the online shop') }}</label>
      <input type="hidden" name="on_menu_page" value="1">
      <p class="muted" style="font-size:12.5px;margin:0">{{ __('The till always has every product.') }}</p>
    </div>
    <div class="card">
      <h2>{{ __('Collections') }}</h2>
      @if ($collections->isEmpty())
        <p class="muted" style="margin:0">{{ __('No collections yet.') }} <a href="{{ route('app.products.collections.create', $r) }}">{{ __('Make one') }}</a>{{ __(', like Cheese or Christmas gifts.') }}</p>
      @else
        <div class="chips">@foreach ($collections as $c)<label class="chip"><input type="checkbox" name="collections[]" value="{{ $c->id }}" @checked(in_array($c->id, $inIds, true))> {{ $c->name }}</label>@endforeach</div>
        <p class="muted" style="font-size:12.5px;margin:8px 0 0">{{ __('Tick as many as fit. Each one is a tab in your shop.') }}</p>
      @endif
    </div>
    <div class="card">
      <h2>{{ __('Photos') }}</h2>
      <p class="muted" style="font-size:13px;margin-top:0">{{ __('Use your own photos. The main one shows in the shop and on the till; all of them show on the product’s page.') }}</p>
      @include('app.partials.photo-set', ['main' => $item->photoUrl(), 'extras' => $item->exists ? $item->photos->map(fn ($ph) => [$ph->id, $ph->url()])->all() : []])
    </div>
    <div class="row" style="gap:8px;flex-wrap:wrap">
      <button class="btn btn-primary">{{ __('Save :v1', ['v1' => ($noun)]) }}</button>
      @unless ($item->exists)<button class="btn btn-ghost" name="next" value="another">{{ __('Save and add another') }}</button>@endunless
    </div>
  </div>
</form>
@if ($item->exists)
  <div class="row" style="gap:8px;margin-top:16px">
    <form method="post" action="{{ route('app.products.copy', [$r, $item]) }}">@csrf<button class="btn btn-ghost btn-sm">@include('partials.icon', ['name' => 'copy']) {{ __('Duplicate') }}</button></form>
    <form method="post" action="{{ route('app.products.destroy', [$r, $item]) }}" data-confirm="Delete {{ $item->name }}? This can’t be undone.">@csrf<button class="btn btn-danger btn-sm">{{ __('Delete :v1', ['v1' => ($noun)]) }}</button></form>
  </div>
@endif
<script>
(function () {
  var radios = document.querySelectorAll('input[name=inventory]');
  function show() { var v = (document.querySelector('input[name=inventory]:checked') || {}).value || 'none'; document.querySelectorAll('[data-inv]').forEach(function (b) { b.hidden = b.getAttribute('data-inv') !== v; }); }
  radios.forEach(function (r) { r.addEventListener('change', show); }); show();
  var sel = document.querySelector('select[name=stock_item_id]'), u = document.querySelector("[data-unit-label]");
  function unit() { if (sel && u) { var o = sel.selectedOptions[0]; u.textContent = o && o.getAttribute('data-unit') ? '(' + o.getAttribute('data-unit') + ')' : ''; } }
  if (sel) { sel.addEventListener('change', unit); unit(); }
})();
</script>
@endsection
