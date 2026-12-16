@extends('layouts.app')
@section('title', $item->exists ? $item->name : 'New dish')
@section('heading', $item->exists ? $item->name : 'New dish')
@php $r = $restaurant; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.menu', [$r, 'menu' => $section->menu_id]) }}#section-{{ $section->id }}">← Back to {{ $section->menu->name }}</a>@endsection
@section('content')
<form method="post" enctype="multipart/form-data" action="{{ $item->exists ? route('app.menu.items.update', [$r, $item]) : route('app.menu.items.store', $r) }}" class="grid-2" style="gap:18px;align-items:start">@csrf
  <div class="card">
    @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
    <label class="field"><span>Dish name</span><input name="name" value="{{ old('name', $item->name) }}" required maxlength="120" autofocus placeholder="e.g. Wild mushroom risotto"></label>
    <label class="field"><span>Description</span><textarea name="description" rows="3" maxlength="1000" placeholder="What’s in it, how it’s cooked">{{ old('description', $item->description) }}</textarea></label>
    <div class="grid-3">
      <label class="field"><span>Price (@cur, including {{ \App\Support\Region::of($restaurant)['tax'] }})</span><input type="number" name="price" min="0" max="10000" step="0.01" value="{{ old('price', $item->price_pence !== null ? number_format($item->price_pence / 100, 2, '.', '') : '') }}" placeholder="12.50"></label>
      <label class="field"><span>Section</span><select name="menu_section_id">@foreach ($sections as $s)<option value="{{ $s->id }}" @selected(old('menu_section_id', $item->menu_section_id) == $s->id)>{{ $s->menu->name }}: {{ $s->name }}</option>@endforeach</select></label>
      @php $tx = \App\Support\Region::of($restaurant); @endphp<label class="field"><span>{{ $tx['tax'] }}</span><select name="vat_rate">@foreach ($tx['rates'] as $v => $l)<option value="{{ $v }}" @selected(\App\Support\Region::rateKey((float) old('vat_rate', $item->vat_rate ?? $tx['rate'])) === (string) $v)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>Course on the till</span><select name="course">@foreach ([0 => 'From the section', 1 => 'Starter', 2 => 'Main', 3 => 'Dessert', 9 => 'Drink (goes to the bar)'] as $v => $l)<option value="{{ $v }}" @selected((int) old('course', $item->course ?? 0) === $v)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>Calories <small>(optional)</small></span><input type="number" name="kcal" min="0" max="9999" value="{{ old('kcal', $item->kcal) }}"></label>
    </div>
    <div class="field"><span>Labels</span>
      <div class="chips">@foreach (array_diff_key(\App\Models\MenuItem::DIETARY, \App\Models\MenuItem::HEAT) as $k => [$short, $long])<label class="chip"><input type="checkbox" name="dietary[]" value="{{ $k }}" @checked(in_array($k, old('dietary', $item->dietary ?? [])))> {{ $long }}</label>@endforeach</div>
    </div>
    @php $heatNow = collect(old('dietary', $item->dietary ?? []))->first(fn ($k) => isset(\App\Models\MenuItem::HEAT[$k])); $heatNow = old('heat', $heatNow); @endphp
    <div class="field"><span>Heat</span>
      <div class="chips"><label class="chip"><input type="radio" name="heat" value="" @checked(! $heatNow)> Not spicy</label>@foreach (\App\Models\MenuItem::HEAT as $k => $n)<label class="chip chip-heat" title="{{ \App\Models\MenuItem::DIETARY[$k][1] }}"><input type="radio" name="heat" value="{{ $k }}" @checked($heatNow === $k)> <span aria-hidden="true">{{ str_repeat('🌶', $n) }}</span> {{ $n }}</label>@endforeach</div>
    </div>
    <div class="field"><span>Contains these allergens <small>(the 14 you must declare in the UK)</small></span>
      <div class="chips">@foreach (\App\Models\MenuItem::ALLERGENS as $k => $label)<label class="chip chip-allergen"><input type="checkbox" name="allergens[]" value="{{ $k }}" @checked(in_array($k, old('allergens', $item->allergens ?? [])))> {{ $label }}</label>@endforeach</div>
    </div>
    <label class="field"><span>Options and extras <small>(one group per line)</small></span>
      <textarea name="options" rows="3" maxlength="3000" placeholder="Size (choose 1): Small, Large +2.00&#10;Extras (up to 3): Halloumi +2.50, Avocado +1.50, Chilli">{{ old('options', $item->optionsText()) }}</textarea>
      <small class="hint">“choose 1” means they must pick one; “up to 3” means optional. Add a price after a + sign.</small></label>
    <label class="switch" style="margin:6px 0 10px"><input type="checkbox" name="available" value="1" @checked(old('available', $item->available))> Available (untick when sold out)</label>
    <p class="lbl" style="margin:4px 0 6px">Where it shows</p>
    <label class="switch" style="margin:0 0 8px"><input type="checkbox" name="on_menu_page" value="1" @checked(old('on_menu_page', $item->on_menu_page ?? true))> On your menu page (your website)</label>
    @if ($r->allows('ordering'))<label class="switch" style="margin:0 0 16px"><input type="checkbox" name="takeaway" value="1" @checked(old('takeaway', $item->takeaway ?? true))> Available for takeaway (collection and delivery)</label>@else<input type="hidden" name="takeaway" value="{{ ($item->takeaway ?? true) ? 1 : 0 }}">@endif
    <p class="muted" style="font-size:12.5px;margin:-8px 0 16px">Table ordering, the kiosk and the till always have the full menu.</p>
    <div class="row">
      <button class="btn btn-primary">Save dish</button>
      @unless ($item->exists)<button class="btn btn-ghost" name="next" value="another">Save and add another</button>@endunless
    </div>
  </div>
  <div>
    <div class="card">
      <h2>Photo <small class="muted">(optional)</small></h2>
      @if ($item->photoUrl())
        <img src="{{ $item->photoUrl() }}" alt="" style="width:100%;border-radius:12px;margin-bottom:10px">
        <label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove this photo</label>
      @endif
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
      <p class="muted" style="font-size:13px;margin-top:8px">Use your own photos. JPEG, PNG or WebP up to 8 MB; we resize them for phones.</p>
    </div>
  </div>
</form>
@if ($item->exists && $r->allows('stock'))
  @php
    $stock = $r->stockItems()->where('active', true)->orderBy('category')->orderBy('name')->get();
    $lines = $item->recipe()->with('stockItem')->get();
    $choices = collect($item->options ?? [])->flatMap(fn ($g) => collect($g['choices'])->pluck('name'))->unique()->values();
    $net = $item->price_pence ? $item->price_pence / (1 + ((float) ($item->vat_rate ?? \App\Support\Region::of($restaurant)['rate'])) / 100) : 0;
    $cost = $lines->whereNull('option')->sum(fn ($l) => $l->qty * ($l->stockItem?->unitCost() ?? 0));
  @endphp
  <form class="card" method="post" action="{{ route('app.stock.recipe', [$r, $item]) }}" style="margin-top:18px">@csrf
    <h2>Stock used <small class="muted">(taken off stock each time one is sold)</small></h2>
    @if ($stock->isEmpty())
      <p class="muted" style="margin:0">Add stock items first under <a href="{{ route('app.stock', $r) }}">Stock</a>.</p>
    @else
      <p class="muted" style="font-size:13px;margin-top:0">e.g. a pint of lager: 568 ml of the keg. A gin and tonic: 25 ml gin and 1 tonic. If a choice changes what’s used (Half or Pint, Single or Double), put the amount on that choice instead.</p>
      <table class="dtable">
        <thead><tr><th>Stock item</th><th>Amount</th><th>Only when</th></tr></thead>
        @for ($i = 0; $i < max(4, $lines->count() + 2); $i++)
          @php $l = $lines[$i] ?? null; @endphp
          <tr>
            <td><select class="input" name="r[{{ $i }}][stock]" data-rstock><option value="">—</option>@foreach ($stock as $st)<option value="{{ $st->id }}" data-unit="{{ \App\Models\StockItem::UNITS[$st->unit] }}" @selected($l && $l->stock_item_id === $st->id)>{{ $st->name }}</option>@endforeach</select></td>
            <td><input class="input" type="number" step="0.001" min="0" name="r[{{ $i }}][qty]" value="{{ $l ? $l->qty + 0 : '' }}" style="max-width:100px" list="measures"> <small class="muted" data-runit>{{ $l ? \App\Models\StockItem::UNITS[$l->stockItem?->unit ?? 'each'] : '' }}</small></td>
            <td><select class="input" name="r[{{ $i }}][option]"><option value="">Always</option>@foreach ($choices as $ch)<option value="{{ $ch }}" @selected($l && $l->option === $ch)>{{ $ch }} is chosen</option>@endforeach</select></td>
          </tr>
        @endfor
      </table>
      <datalist id="measures">@foreach (\App\Models\StockItem::MEASURES as $lab => $n)<option value="{{ $n }}">{{ $lab }}</option>@endforeach</datalist>
      <div class="row" style="gap:12px;align-items:center;margin-top:10px">
        <button class="btn btn-primary">Save stock used</button>
        @if ($lines->isNotEmpty() && $net > 0)<span>Costs <b>{{ \App\Models\Booking::money((int) round($cost)) }}</b> · gross profit <b class="{{ ($net - $cost) / $net < .6 ? 'neg' : 'pos' }}">{{ round(($net - $cost) / $net * 100) }}%</b> <small class="muted">(price without VAT{{ $choices->isNotEmpty() ? ', before choices' : '' }})</small></span>@endif
      </div>
    @endif
  </form>
  <script>document.querySelectorAll('[data-rstock]').forEach(function (s) { s.addEventListener('change', function () { var o = s.selectedOptions[0]; s.closest('tr').querySelector('[data-runit]').textContent = o ? (o.getAttribute('data-unit') || '') : ''; }); });</script>
@endif
@if ($item->exists)
  @if ($item->exists && $sections->count() > 1)
    <form method="post" action="{{ route('app.menu.items.copy', $r) }}" class="row" style="gap:8px;margin-top:14px;align-items:end;flex-wrap:wrap">@csrf
      <input type="hidden" name="items[]" value="{{ $item->id }}">
      <label class="field" style="margin:0"><span>Also put this dish on</span><select name="section_id">@foreach ($sections as $sx)@if ($sx->id !== $item->menu_section_id)<option value="{{ $sx->id }}">{{ $sx->menu->name }} › {{ $sx->name }}</option>@endif @endforeach</select></label>
      <button class="btn btn-ghost btn-sm">Copy to that menu</button>
    </form>
  @endif
  <form method="post" action="{{ route('app.menu.items.destroy', [$r, $item]) }}" data-confirm="Delete {{ $item->name }}?" style="margin-top:12px">@csrf<button class="btn btn-danger btn-sm">Delete dish</button></form>
@endif
@endsection
