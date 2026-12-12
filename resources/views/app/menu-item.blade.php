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
      <label class="field"><span>Price (£, including VAT)</span><input type="number" name="price" min="0" max="10000" step="0.01" value="{{ old('price', $item->price_pence !== null ? number_format($item->price_pence / 100, 2, '.', '') : '') }}" placeholder="12.50"></label>
      <label class="field"><span>Section</span><select name="menu_section_id">@foreach ($sections as $s)<option value="{{ $s->id }}" @selected(old('menu_section_id', $item->menu_section_id) == $s->id)>{{ $s->menu->name }}: {{ $s->name }}</option>@endforeach</select></label>
      <label class="field"><span>VAT</span><select name="vat_rate">@foreach ([20 => '20% standard', 5 => '5% reduced', 0 => '0% zero rated (e.g. cold takeaway food)'] as $v => $l)<option value="{{ $v }}" @selected((int) old('vat_rate', $item->vat_rate ?? 20) === $v)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>Course on the till</span><select name="course">@foreach ([0 => 'From the section', 1 => 'Starter', 2 => 'Main', 3 => 'Dessert', 9 => 'Drink (goes to the bar)'] as $v => $l)<option value="{{ $v }}" @selected((int) old('course', $item->course ?? 0) === $v)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>Calories <small>(optional)</small></span><input type="number" name="kcal" min="0" max="9999" value="{{ old('kcal', $item->kcal) }}"></label>
    </div>
    <div class="field"><span>Labels</span>
      <div class="chips">@foreach (\App\Models\MenuItem::DIETARY as $k => [$short, $long])<label class="chip"><input type="checkbox" name="dietary[]" value="{{ $k }}" @checked(in_array($k, old('dietary', $item->dietary ?? [])))> {{ $long }}</label>@endforeach</div>
    </div>
    <div class="field"><span>Contains these allergens <small>(the 14 you must declare in the UK)</small></span>
      <div class="chips">@foreach (\App\Models\MenuItem::ALLERGENS as $k => $label)<label class="chip chip-allergen"><input type="checkbox" name="allergens[]" value="{{ $k }}" @checked(in_array($k, old('allergens', $item->allergens ?? [])))> {{ $label }}</label>@endforeach</div>
    </div>
    <label class="field"><span>Options and extras <small>(one group per line)</small></span>
      <textarea name="options" rows="3" maxlength="3000" placeholder="Size (choose 1): Small, Large +2.00&#10;Extras (up to 3): Halloumi +2.50, Avocado +1.50, Chilli">{{ old('options', $item->optionsText()) }}</textarea>
      <small class="hint">“choose 1” means they must pick one; “up to 3” means optional. Add a price after a + sign.</small></label>
    <label class="switch" style="margin:6px 0 16px"><input type="checkbox" name="available" value="1" @checked(old('available', $item->available))> Available (untick when sold out)</label>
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
@if ($item->exists)
  <form method="post" action="{{ route('app.menu.items.destroy', [$r, $item]) }}" data-confirm="Delete {{ $item->name }}?" style="margin-top:12px">@csrf<button class="btn btn-danger btn-sm">Delete dish</button></form>
@endif
@endsection
