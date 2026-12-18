@extends('layouts.app')
@section('title', 'Products')
@section('heading', 'Products')
@php $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); $cats = $menu->sections; @endphp
@section('actions')
  @if ($cats->flatMap->items->isNotEmpty())<a class="btn btn-ghost" href="{{ route('public.order', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) View the shop</a>@endif
@endsection
@section('content')
<p class="muted" style="margin-top:-6px;max-width:820px">Things you sell as they are: cheese, wine, oils, bread, gifts and hampers. They’re apart from the dishes on your menus, and show in your online shop, on the till (scan the barcode) and on your menu page as “{{ $menu->name }}”. Hampers fill from the categories you choose, so new products appear in them by themselves.</p>

@if ($mgr)
  <details class="card menu-settings">
    <summary><b>Shop settings</b></summary>
    <form method="post" action="{{ route('app.menu.update', [$r, $menu]) }}" class="row" style="gap:10px;flex-wrap:wrap;align-items:end;margin-top:10px">@csrf<input type="hidden" name="visible" value="1">
      <label class="field" style="margin:0;flex:1;min-width:220px"><span>Name guests see</span><input name="name" value="{{ $menu->name }}" required maxlength="80"></label>
      <label class="field" style="margin:0;flex:2;min-width:260px"><span>Note</span><input name="note" value="{{ $menu->note }}" maxlength="200" placeholder="e.g. Collect from the shop or we’ll deliver locally"></label>
      <button class="btn btn-primary btn-sm">Save</button>
    </form>
  </details>
@endif

@forelse ($cats as $sec)
  <div class="card menu-section" id="cat-{{ $sec->id }}">
    <div class="row" style="justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap">
      <div><h2 style="margin:0">{{ $sec->name }}</h2>@if ($sec->note)<p class="muted" style="margin:2px 0 0;font-size:13.5px">{{ $sec->note }}</p>@endif</div>
      @if ($mgr)
        <div class="row" style="gap:6px;flex-wrap:wrap">
          <a class="btn btn-primary btn-sm" href="{{ route('app.menu.items.create', [$r, 'section' => $sec->id]) }}">@include('partials.icon', ['name' => 'plus']) Add product</a>
          <a class="btn btn-ghost btn-sm" href="{{ route('app.menu.items.create', [$r, 'section' => $sec->id, 'kind' => 'hamper']) }}">@include('partials.icon', ['name' => 'gift']) Add hamper</a>
          <form method="post" action="{{ route('app.menu.move', $r) }}">@csrf<input type="hidden" name="type" value="section"><input type="hidden" name="id" value="{{ $sec->id }}"><button class="btn btn-ghost btn-sm" name="dir" value="up" aria-label="Move up">↑</button><button class="btn btn-ghost btn-sm" name="dir" value="down" aria-label="Move down">↓</button></form>
          <details class="mini"><summary class="btn btn-ghost btn-sm">Edit</summary>
            <div class="mini-pop">
              <form method="post" action="{{ route('app.menu.sections.update', [$r, $sec]) }}" enctype="multipart/form-data">@csrf
                <label class="field"><span>Category name</span><input name="name" value="{{ $sec->name }}" required maxlength="80"></label>
                <label class="field"><span>Note</span><input name="note" value="{{ $sec->note }}" maxlength="200"></label>
                <button class="btn btn-primary btn-sm">Save</button>
              </form>
              <form method="post" action="{{ route('app.menu.sections.destroy', [$r, $sec]) }}" data-confirm="Delete {{ $sec->name }} and its {{ $sec->items->count() }} products?" style="margin-top:8px">@csrf<button class="btn btn-danger btn-sm">Delete category</button></form>
            </div>
          </details>
        </div>
      @endif
    </div>
    @forelse ($sec->items as $it)
      @php $st = ($stock[$it->id] ?? collect())->first(); @endphp
      <div class="dish {{ $it->available ? '' : 'soldout' }}">
        @if ($it->photoUrl())<img src="{{ $it->photoUrl() }}" alt="" class="dish-img" loading="lazy">@endif
        <div class="dish-main">
          <div class="dish-top"><b>{{ $it->name }}</b>
            @if ($it->kind === 'hamper')<span class="badge">Hamper · {{ $it->hamper_size }} things</span>@endif
            @unless ($it->available)<span class="badge badge-cancelled">Sold out</span>@endunless
            @if ($it->takeaway === false)<span class="badge">Not in the online shop</span>@endif
          </div>
          <div class="dish-meta">
            @if ($it->kind === 'hamper')
              <span>Fills from: {{ $cats->whereIn('id', (array) $it->hamper_fill)->pluck('name')->implode(', ') ?: 'every category' }}</span>
            @else
              @if ($it->barcode)<span>Barcode {{ $it->barcode }}</span>@endif
              @if ($st && $st->stockItem)<span>· Stock: {{ rtrim(rtrim(number_format((float) $st->stockItem->on_hand, 2), '0'), '.') }} {{ $st->stockItem->unit }}{{ $st->stockItem->on_hand < $st->stockItem->par ? ' (low)' : '' }}</span>@else<span class="muted">· No stock linked</span>@endif
            @endif
          </div>
        </div>
        <div class="dish-price">{{ $it->price() }}</div>
        <div class="dish-acts">
          <form method="post" action="{{ route('app.menu.items.toggle', [$r, $it]) }}">@csrf<button class="btn btn-sm {{ $it->available ? 'btn-ghost' : 'btn-primary' }}">{{ $it->available ? 'Sold out' : 'Back on' }}</button></form>
          @if ($mgr)
            <a class="btn btn-ghost btn-sm" href="{{ route('app.menu.items.edit', [$r, $it]) }}">Edit</a>
            <details class="mini"><summary class="btn btn-ghost btn-sm">Copy to…</summary>
              <div class="mini-pop">
                <form method="post" action="{{ route('app.menu.items.copy', $r) }}">@csrf<input type="hidden" name="items[]" value="{{ $it->id }}">
                  <label class="field"><span>Also put {{ $it->name }} on</span><select name="section_id">@foreach ($allSections as $sx)@if ($sx->id !== $it->menu_section_id)<option value="{{ $sx->id }}">{{ $sx->menu->kind === 'products' ? 'Products' : $sx->menu->name }} › {{ $sx->name }}</option>@endif @endforeach</select></label>
                  <button class="btn btn-primary btn-sm">Copy</button>
                </form>
              </div>
            </details>
            <form method="post" action="{{ route('app.menu.items.destroy', [$r, $it]) }}" data-confirm="Delete {{ $it->name }}? This can’t be undone.">@csrf<button class="btn btn-ghost btn-sm dish-del" aria-label="Delete {{ $it->name }}" title="Delete">@include('partials.icon', ['name' => 'trash'])</button></form>
            <form method="post" action="{{ route('app.menu.move', $r) }}">@csrf<input type="hidden" name="type" value="item"><input type="hidden" name="id" value="{{ $it->id }}"><button class="btn btn-ghost btn-sm" name="dir" value="up" aria-label="Move up">↑</button><button class="btn btn-ghost btn-sm" name="dir" value="down" aria-label="Move down">↓</button></form>
          @endif
        </div>
      </div>
    @empty
      <p class="muted" style="margin:10px 0 0">No products in this category yet.</p>
    @endforelse
  </div>
@empty
  <div class="card" style="text-align:center;padding:36px">
    <h2>Start selling products</h2>
    <p class="muted" style="max-width:560px;margin:0 auto 16px">Make a category, like Cheese, Wine or Gifts, then add what you sell.</p>
  </div>
@endforelse

@if ($mgr)
  <form method="post" action="{{ route('app.menu.sections.store', [$r, $menu]) }}" class="card row" style="gap:10px;flex-wrap:wrap;align-items:end">@csrf
    <label class="field" style="margin:0;flex:1;min-width:240px"><span>New category</span><input name="name" required maxlength="80" placeholder="e.g. Cheese, Wine, Gifts, Hampers"></label>
    <button class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) Add category</button>
  </form>
@endif
@endsection
