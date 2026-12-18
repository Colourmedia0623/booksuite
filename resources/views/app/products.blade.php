@extends('layouts.app')
@section('title', 'Products')
@section('heading', 'Products')
@php
  $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager');
  $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
@endphp
@section('actions')
  @if ($total && $shops->isEmpty())<a class="btn btn-ghost" href="{{ route('public.shop', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) View your shop</a>@endif
  @if ($mgr)
    <a class="btn btn-ghost" href="{{ route('app.products.create', [$r, 'kind' => 'hamper']) }}">@include('partials.icon', ['name' => 'gift']) Add hamper</a>
    <a class="btn btn-primary" href="{{ route('app.products.create', $r) }}">@include('partials.icon', ['name' => 'plus']) Add product</a>
  @endif
@endsection
@section('content')
<p class="muted" style="margin-top:-6px;max-width:820px">Your shop, apart from the menus: everything you sell as it is, grouped into collections. Each product keeps its own stock, or draws from something in Stock. Products show in your online shop, on the till (scan the barcode) and in hampers.</p>

<div class="row" style="justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px">
  <nav class="tabs">
    <a href="{{ route('app.products', $r) }}" class="{{ $tab === 'products' ? 'on' : '' }}">Products ({{ $total }})</a>
    <a href="{{ route('app.products', [$r, 'tab' => 'collections']) }}" class="{{ $tab === 'collections' ? 'on' : '' }}">Collections ({{ $collections->count() }})</a>
    <a href="{{ route('app.products', [$r, 'tab' => 'shops']) }}" class="{{ $tab === 'shops' ? 'on' : '' }}">Shops ({{ $shops->count() }})</a>
  </nav>
  @if ($tab === 'products' && $total)
    <form method="get" class="row prod-search" style="gap:8px;flex-wrap:wrap;align-items:center">
      <input class="input" type="search" name="q" value="{{ $q }}" placeholder="Search name, SKU or barcode" style="min-width:220px">
      <select class="input" name="collection" onchange="this.form.submit()"><option value="">All collections</option>@foreach ($collections as $c)<option value="{{ $c->id }}" @selected($in === $c->id)>{{ $c->name }}</option>@endforeach</select>
      <select class="input" name="show" onchange="this.form.submit()"><option value="">Everything</option><option value="low" @selected(request('show') === 'low')>Low on stock</option><option value="hampers" @selected(request('show') === 'hampers')>Hampers</option></select>
      <button class="btn btn-ghost btn-sm">Search</button>
    </form>
  @endif
</div>

@if ($tab === 'shops')
  <p class="muted" style="max-width:820px;margin-top:0">Run separate online shops, apart from your takeaway: say a deli shop and a hamper shop. Each has its own page, basket and checkout, and shows the collections you tick. Without any shops, one shop shows every collection.</p>
  @foreach ($shops as $sh)
    <form method="post" action="{{ route('app.products.shops.update', [$r, $sh]) }}" class="card">@csrf
      <div class="row" style="justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center">
        <h2 style="margin:0">{{ $sh->name }} @unless ($sh->visible)<span class="badge">Hidden</span>@endunless</h2>
        <a class="btn btn-ghost btn-sm" href="{{ $sh->url() }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) View this shop</a>
      </div>
      <div class="grid-2" style="margin-top:10px">
        <label class="field"><span>Name</span><input name="name" value="{{ $sh->name }}" required maxlength="80"></label>
        <label class="field"><span>Line under the name</span><input name="intro" value="{{ $sh->intro }}" maxlength="300" placeholder="e.g. Hampers made up to order, ready to collect"></label>
      </div>
      <div class="field"><span>Collections in this shop</span>
        <div class="chips">@foreach ($collections as $c)<label class="chip"><input type="checkbox" name="collections[]" value="{{ $c->id }}" @checked(in_array($c->id, $sh->collectionIds(), true))> {{ $c->name }}</label>@endforeach</div>
      </div>
      <label class="switch" style="margin:0 0 12px"><input type="checkbox" name="visible" value="1" @checked($sh->visible)> Open to customers</label>
      <button class="btn btn-primary btn-sm">Save</button>
      <p class="muted" style="font-size:12.5px;margin:10px 0 0">Address: <code>{{ $sh->url() }}</code></p>
    </form>
    <form method="post" action="{{ route('app.products.shops.destroy', [$r, $sh]) }}" data-confirm="Delete the {{ $sh->name }} shop? Its products and collections stay." style="margin:-8px 0 18px">@csrf<button class="btn btn-ghost btn-sm">Delete the {{ $sh->name }} shop</button></form>
  @endforeach
  @if ($mgr)
    <form method="post" action="{{ route('app.products.shops.store', $r) }}" class="card">@csrf
      <h2 style="margin-top:0">New shop</h2>
      <div class="grid-2">
        <label class="field"><span>Name</span><input name="name" required maxlength="80" placeholder="e.g. Deli shop, Hampers, Wine"></label>
        <label class="field"><span>Line under the name</span><input name="intro" maxlength="300"></label>
      </div>
      <div class="field"><span>Collections in this shop</span>
        <div class="chips">@foreach ($collections as $c)<label class="chip"><input type="checkbox" name="collections[]" value="{{ $c->id }}"> {{ $c->name }}</label>@endforeach</div>
      </div>
      <input type="hidden" name="visible" value="1">
      <button class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) Add shop</button>
    </form>
  @endif
@elseif ($tab === 'collections')
  @if ($collections->isEmpty())
    <div class="card" style="text-align:center;padding:36px">
      <h2>Group your products into collections</h2>
      <p class="muted" style="max-width:560px;margin:0 auto 16px">Collections are the tabs in your online shop, like Cheese, Wine, Christmas gifts or Under £20. A product can be in as many as you like.</p>
      @if ($mgr)<a class="btn btn-primary" href="{{ route('app.products.collections.create', $r) }}">@include('partials.icon', ['name' => 'plus']) New collection</a>@endif
    </div>
  @else
    <div class="card" style="padding:0">
      <table class="dtable">
        <thead><tr><th style="width:64px"></th><th>Collection</th><th>Products</th><th>In the shop</th><th></th></tr></thead>
        @foreach ($collections as $c)
          <tr>
            <td>@if ($c->photoUrl())<img src="{{ $c->photoUrl() }}" alt="" class="prod-thumb">@else<span class="prod-thumb prod-nopic">{{ mb_substr($c->name, 0, 1) }}</span>@endif</td>
            <td><b>{{ $c->name }}</b>@if ($c->description)<br><small class="muted">{{ \Illuminate\Support\Str::limit($c->description, 90) }}</small>@endif</td>
            <td><a href="{{ route('app.products', [$r, 'collection' => $c->id]) }}">{{ $c->products_count }}</a></td>
            <td>{!! $c->visible ? '<span class="badge badge-confirmed">Shown</span>' : '<span class="badge">Hidden</span>' !!}</td>
            <td><div class="row" style="gap:6px;justify-content:flex-end">
              @if ($mgr)
                <form method="post" action="{{ route('app.products.move', $r) }}">@csrf<input type="hidden" name="collection" value="{{ $c->id }}"><button class="btn btn-ghost btn-sm" name="dir" value="up" aria-label="Move {{ $c->name }} up" @disabled($loop->first)>↑</button><button class="btn btn-ghost btn-sm" name="dir" value="down" aria-label="Move {{ $c->name }} down" @disabled($loop->last)>↓</button></form>
                <a class="btn btn-ghost btn-sm" href="{{ route('app.products.collections.edit', [$r, $c]) }}">Edit</a>
              @endif
            </div></td>
          </tr>
        @endforeach
      </table>
    </div>
    @if ($mgr)<p style="margin-top:12px"><a class="btn btn-primary" href="{{ route('app.products.collections.create', $r) }}">@include('partials.icon', ['name' => 'plus']) New collection</a></p>@endif
    <p class="muted" style="font-size:13px">The order here is the order of the tabs in your shop.</p>
  @endif
@else
  @if (! $total)
    <div class="card" style="text-align:center;padding:36px">
      <h2>Start selling products</h2>
      <p class="muted" style="max-width:560px;margin:0 auto 16px">Add what you sell: cheese, wine, oils, bread, gifts. Then group them into collections for your shop, and let guests build hampers from them.</p>
      @if ($mgr)<a class="btn btn-primary" href="{{ route('app.products.create', $r) }}">@include('partials.icon', ['name' => 'plus']) Add your first product</a>@endif
    </div>
  @else
    <form method="post" action="{{ route('app.products.bulk', $r) }}" class="card" style="padding:0" data-bulk>@csrf
      @if ($mgr)
        <div class="row prod-bulk" style="gap:8px;flex-wrap:wrap;align-items:center;padding:10px 12px;border-bottom:1px solid var(--line)">
          <span class="muted" data-bulk-count>Tick products to change several at once</span>
          <select class="input" name="action" required><option value="add">Add to collection</option><option value="remove">Take out of collection</option><option value="hide">Mark sold out</option><option value="show">Mark available</option></select>
          <select class="input" name="collection_id">@foreach ($collections as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
          <button class="btn btn-ghost btn-sm" disabled data-bulk-go>Apply</button>
        </div>
      @endif
      <table class="dtable prod-table">
        <thead><tr>@if ($mgr)<th style="width:28px"><input type="checkbox" data-all aria-label="Tick all"></th>@endif<th style="width:64px"></th><th>Product</th><th>Collections</th><th>Stock</th><th style="text-align:right">Price</th><th></th></tr></thead>
        @forelse ($products as $p)
          @php $inv = $p->inventory(); $low = $inv['item'] && $inv['item']->track !== false && (float) $inv['item']->on_hand <= (float) $inv['item']->par; @endphp
          <tr class="{{ $p->available ? '' : 'soldout' }}">
            @if ($mgr)<td><input type="checkbox" name="items[]" value="{{ $p->id }}" aria-label="Tick {{ $p->name }}"></td>@endif
            <td>@if ($p->photoUrl())<img src="{{ $p->photoUrl() }}" alt="" class="prod-thumb" loading="lazy">@else<span class="prod-thumb prod-nopic">{{ mb_substr($p->name, 0, 1) }}</span>@endif</td>
            <td>
              <a href="{{ $mgr ? route('app.products.edit', [$r, $p]) : '#' }}"><b>{{ $p->name }}</b></a>
              @if ($p->kind === 'hamper')<span class="badge">Hamper · {{ $p->hamper_size }} things</span>@endif
              @unless ($p->available)<span class="badge badge-cancelled">Sold out</span>@endunless
              @if ($p->takeaway === false)<span class="badge">Not online</span>@endif
              <br><small class="muted">{{ collect([$p->sku ? 'SKU ' . $p->sku : null, $p->barcode ? 'Barcode ' . $p->barcode : null])->filter()->implode(' · ') }}</small>
            </td>
            <td><small>{{ $p->collections->pluck('name')->implode(', ') ?: '—' }}</small></td>
            <td>
              @if ($p->kind === 'hamper')<small class="muted">From what goes in</small>
              @elseif ($inv['mode'] === 'none')<small class="muted">Not tracked</small>
              @elseif ($inv['item']->track === false)<small class="muted">{{ $inv['item']->name }} (unlimited)</small>
              @elseif ($inv['mode'] === 'own')<b class="{{ $low ? 'neg' : '' }}">{{ $qty($inv['item']->on_hand) }}</b> <small class="muted">in stock{{ $low ? ' · low' : '' }}</small>
              @else<b class="{{ $low ? 'neg' : '' }}">{{ $qty($inv['item']->on_hand) }} {{ \App\Models\StockItem::UNITS[$inv['item']->unit] ?? '' }}</b> <small class="muted">of {{ $inv['item']->name }}{{ (float) $inv['line']->qty > 0 ? ' · about ' . floor((float) $inv['item']->on_hand / (float) $inv['line']->qty) . ' to sell' : '' }}</small>@endif
            </td>
            <td style="text-align:right;white-space:nowrap">{{ $p->price() }}</td>
            <td style="white-space:nowrap;text-align:right">
              <button class="btn btn-sm {{ $p->available ? 'btn-ghost' : 'btn-primary' }}" formaction="{{ route('app.menu.items.toggle', [$r, $p]) }}" formnovalidate>{{ $p->available ? 'Sold out' : 'Back on' }}</button>
              @if ($mgr)<a class="btn btn-ghost btn-sm" href="{{ route('app.products.edit', [$r, $p]) }}">Edit</a>@endif
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">No products match. <a href="{{ route('app.products', $r) }}">Show everything</a></td></tr>
        @endforelse
      </table>
    </form>
    <script>
    (function () {
      var f = document.querySelector('[data-bulk]'); if (!f) { return; }
      var boxes = f.querySelectorAll('input[name="items[]"]'), all = f.querySelector('[data-all]'), go = f.querySelector('[data-bulk-go]'), count = f.querySelector('[data-bulk-count]');
      var act = f.querySelector('select[name=action]'), col = f.querySelector('select[name=collection_id]');
      function upd() { var n = Array.prototype.filter.call(boxes, function (b) { return b.checked; }).length; if (go) { go.disabled = !n; } if (count) { count.textContent = n ? n + ' ticked' : 'Tick products to change several at once'; } if (col) { col.hidden = act.value === 'hide' || act.value === 'show'; } }
      boxes.forEach(function (b) { b.addEventListener('change', upd); });
      if (all) { all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); upd(); }); }
      if (act) { act.addEventListener('change', upd); }
      upd();
    })();
    </script>
  @endif
@endif
@endsection
