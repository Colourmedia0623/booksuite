@extends('layouts.app')
@section('title', ['products' => 'Products', 'collections' => 'Collections', 'shops' => 'Shops', 'discounts' => 'Discount codes', 'reviews' => 'Reviews'][$tab] ?? 'Products')
@section('heading', ['products' => 'Products', 'collections' => 'Collections', 'shops' => 'Shops', 'discounts' => 'Discount codes', 'reviews' => 'Reviews'][$tab] ?? 'Products')
@php
  $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager');
  $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
@endphp
@section('actions')
  @if ($total && $shops->isEmpty())<a class="btn btn-ghost" href="{{ route('public.shop', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('View your shop') }}</a>@endif
  @if ($mgr)
    <a class="btn btn-ghost" href="{{ route('app.products.create', [$r, 'kind' => 'hamper']) }}">@include('partials.icon', ['name' => 'gift']) {{ __('Add a make-your-own base') }}</a>
    <a class="btn btn-primary" href="{{ route('app.products.create', $r) }}">@include('partials.icon', ['name' => 'plus']) {{ __('Add product') }}</a>
  @endif
<script>document.querySelectorAll('[data-dkind]').forEach(function (k) { k.addEventListener('change', function () { var f = k.closest('form'), v = f.querySelector('[data-dvalue]'), amt = k.value === 'amount'; v.hidden = k.value === 'free_post'; v.querySelector('span').textContent = amt ? 'Amount off (£)' : 'Percent off'; v.querySelector('input').step = amt ? '0.01' : '1'; }); });
document.querySelectorAll('[data-post-toggle]').forEach(function (c) { c.addEventListener('change', function () { var o = c.closest('form').querySelector('[data-post-opts]'); if (o) { o.hidden = !c.checked; } }); });</script>
@endsection
@section('content')
@php
  // A shop needs a way for customers to get their order (collection, delivery, or post on one of its shops), otherwise it has no basket.
  $pcOpen = $r->ordersOpen('collection') || $r->ordersOpen('delivery') || $shops->where('visible', true)->contains('post_on', true);
@endphp
@if (! $pcOpen && $total > 0)
  <div class="notice notice-warn" style="display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap">
    <span>{{ __('Customers can see your products but can’t buy them yet: there’s no basket until collection, delivery or post is switched on.') }}</span>
    @if ($r->allows('ordering') && in_array(auth()->user()?->roleAt($r), ['manager', 'owner'], true))
      <form method="post" action="{{ route('app.products.open-collection', $r) }}" style="margin:0">@csrf<button class="btn btn-sm">{{ __('Switch on collection') }}</button></form>
    @endif
  </div>
@endif
<p class="muted" style="margin-top:-6px;max-width:820px">{{ __('Your shop, apart from the menus: everything you sell as it is, grouped into collections. Each product keeps its own stock, or draws from something in Stock. Products show in your online shop, on the till (scan the barcode) and in hampers.') }}</p>

<div class="row" style="justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px">
  <nav class="tabs">
    <a href="{{ route('app.products', $r) }}" class="{{ $tab === 'products' ? 'on' : '' }}">{{ __('Products (:v1)', ['v1' => ($total)]) }}</a>
    <a href="{{ route('app.products', [$r, 'tab' => 'collections']) }}" class="{{ $tab === 'collections' ? 'on' : '' }}">{{ __('Collections (:v1)', ['v1' => ($collections->count())]) }}</a>
    <a href="{{ route('app.products', [$r, 'tab' => 'shops']) }}" class="{{ $tab === 'shops' ? 'on' : '' }}">{{ __('Shops (:v1)', ['v1' => ($shops->count())]) }}</a>
    <a href="{{ route('app.products', [$r, 'tab' => 'discounts']) }}" class="{{ $tab === 'discounts' ? 'on' : '' }}">{{ __('Discount codes (:v1)', ['v1' => ($codes->where('active', true)->count())]) }}</a>
    <a href="{{ route('app.products', [$r, 'tab' => 'reviews']) }}" class="{{ $tab === 'reviews' ? 'on' : '' }}">{{ __('Reviews') }} @if ($n = $reviews->where('status', 'pending')->count())<span class="navcount">{{ $n }}</span>@endif</a>
  </nav>
  @if ($tab === 'products' && $total)
    <form method="get" class="row prod-search" style="gap:8px;flex-wrap:wrap;align-items:center">
      <input class="input" type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search name, SKU or barcode') }}" style="min-width:220px">
      <select class="input" name="collection" onchange="this.form.submit()"><option value="">{{ __('All collections') }}</option>@foreach ($collections as $c)<option value="{{ $c->id }}" @selected($in === $c->id)>{{ $c->name }}</option>@endforeach</select>
      <select class="input" name="show" onchange="this.form.submit()"><option value="">{{ __('Everything') }}</option><option value="low" @selected(request('show') === 'low')>{{ __('Low on stock') }}</option><option value="hampers" @selected(request('show') === 'hampers')>{{ __('Hampers') }}</option></select>
      <button class="btn btn-ghost btn-sm">{{ __('Search') }}</button>
    </form>
  @endif
</div>

@if ($tab === 'shops')
  <p class="muted" style="max-width:820px;margin-top:0">{{ __('Run separate online shops, apart from your takeaway: say a deli shop and a hamper shop. Each has its own page, basket and checkout, and shows the collections you tick. Without any shops, one shop shows every collection.') }}</p>
  @foreach ($shops as $sh)
    <form method="post" action="{{ route('app.products.shops.update', [$r, $sh]) }}" class="card">@csrf
      <div class="row" style="justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center">
        <h2 style="margin:0">{{ $sh->name }} @unless ($sh->visible)<span class="badge">{{ __('Hidden') }}</span>@endunless</h2>
        <a class="btn btn-ghost btn-sm" href="{{ $sh->url() }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('View this shop') }}</a>
      </div>
      <div class="grid-2" style="margin-top:10px">
        <label class="field"><span>{{ __('Name') }}</span><input name="name" value="{{ $sh->name }}" required maxlength="80"></label>
        <label class="field"><span>{{ __('Line under the name') }}</span><input name="intro" value="{{ $sh->intro }}" maxlength="300" placeholder="{{ __('e.g. Hampers made up to order, ready to collect') }}"></label>
      </div>
      <div class="field"><span>{{ __('Collections in this shop') }}</span>
        <div class="chips">@foreach ($collections as $c)<label class="chip"><input type="checkbox" name="collections[]" value="{{ $c->id }}" @checked(in_array($c->id, $sh->collectionIds(), true))> {{ $c->name }}</label>@endforeach</div>
      </div>
      <div class="field"><span>{{ __('How customers get their order') }}</span>
        @php $rc = $r->ordersOpen('collection'); $rd = $r->ordersOpen('delivery'); @endphp
        <label class="check"><input type="checkbox" name="collect_on" value="1" @checked($sh->collect_on)> {{ __('Collection: customers collect from us') }} @unless ($rc)<small class="muted">{{ __('(collection is switched off for the whole business in') }} <a href="{{ route('app.settings.takeaway', $r) }}">{{ __('Takeaway settings') }}</a>)</small>@endunless</label>
        <label class="check"><input type="checkbox" name="delivery_on" value="1" @checked($sh->delivery_on)> {{ __('Delivery: we deliver locally') }} @unless ($rd)<small class="muted">{{ __('(delivery is switched off for the whole business in') }} <a href="{{ route('app.settings.takeaway', $r) }}">{{ __('Takeaway settings') }}</a>)</small>@endunless</label>
        <label class="check"><input type="checkbox" name="post_on" value="1" @checked($sh->post_on) data-post-toggle> {{ __('By post: we send it anywhere in the UK') }}</label>
      </div>
      <div class="grid-2">
        <label class="field"><span>{{ __('Dispatch cut-off, by post') }} <small>{{ __('(e.g. 14:00: ordered before it goes out today, after it the next working day. Blank: next working day)') }}</small></span><input type="time" name="dispatch_cutoff" value="{{ old('dispatch_cutoff', $sh->dispatch_cutoff) }}" style="max-width:160px"></label>
        <label class="field"><span>{{ __('Working days’ notice before dispatch') }} <small>{{ __('(0: the next dispatch day. 2: two sending days later, to allow time to make up)') }}</small></span><input type="number" name="dispatch_notice" min="0" max="60" value="{{ old('dispatch_notice', $sh->dispatch_notice ?? 0) }}" style="max-width:120px"></label>
        <div class="field"><span>{{ __('No dispatch on') }} <small>{{ __('(single days or ranges: a bank holiday, a busy week, time off. Your closed dates for orders also count)') }}</small></span>
          @php $blk = collect(old('dispatch_blocks', (array) $sh->dispatch_blocks))->values(); $blk = $blk->concat(array_fill(0, max(2, 6 - $blk->count()) > 0 ? 2 : 0, ['from' => '', 'to' => '', 'note' => ''])); @endphp
          <div class="blk-list">
            @foreach ($blk as $bi => $b)
              <div class="blk-row">
                <label><small>{{ __('From') }}</small><input type="date" name="dispatch_blocks[{{ $bi }}][from]" value="{{ $b['from'] ?? '' }}"></label>
                <label><small>{{ __('To') }} <span class="muted">{{ __('(blank: one day)') }}</span></small><input type="date" name="dispatch_blocks[{{ $bi }}][to]" value="{{ ($b['to'] ?? '') !== ($b['from'] ?? '') ? ($b['to'] ?? '') : '' }}"></label>
                <label style="flex:1"><small>{{ __('Note') }} <span class="muted">{{ __('(just for you)') }}</span></small><input name="dispatch_blocks[{{ $bi }}][note]" maxlength="120" value="{{ $b['note'] ?? '' }}" placeholder="{{ __('e.g. Christmas break') }}"></label>
              </div>
            @endforeach
          </div>
          <small class="muted">{{ __('Clear the dates to remove one. Save to get two more empty rows.') }}</small>
        </div>
        <label class="field"><span>{{ __('Notice needed for collection') }} <small>{{ __('(hours, blank: same as your takeaway)') }}</small></span><input type="number" name="notice_hours" min="0" max="720" value="{{ $sh->notice_hours }}" placeholder="{{ __('e.g. 24 for hampers') }}"></label>
        <label class="field"><span>{{ __('Customers can order up to') }} <small>{{ __('(days ahead, blank: same as your takeaway)') }}</small></span><input type="number" name="days_ahead" min="0" max="90" value="{{ $sh->days_ahead }}" placeholder="{{ __('e.g. 30') }}"></label>
      </div>
      <p class="muted" style="font-size:13px;margin:0 0 12px">{{ __('Make your own (baskets and trays, step by step, the words customers see):') }} <a href="{{ route('app.myo', $r) }}">{{ __('Make your own') }}</a>.</p>
      <fieldset class="field" style="border:0;padding:0;margin:0 0 12px"><span>{{ __('Product pictures, when a product is opened') }} <small>{{ __('(a collection or product can have its own)') }}</small></span>
        @foreach (['main' => 'One large picture, with small ones underneath to switch between', 'grid' => 'A grid of all the pictures on the left (two side by side, then one large), details on the right'] as $v => $l)
          <label class="check"><input type="radio" name="photo_layout" value="{{ $v }}" @checked(($sh->photo_layout ?: 'main') === $v)> {{ $l }}</label>
        @endforeach
      </fieldset>
      <div class="grid-3" data-post-opts @unless ($sh->post_on) hidden @endunless>
        <label class="field"><span>{{ __('Delivery charge (') }}@cur)</span><input type="number" name="post_price" min="0" max="500" step="0.01" value="{{ number_format($sh->post_pence / 100, 2, '.', '') }}"></label>
        <label class="field"><span>{{ __('Free delivery over (') }}@cur) <small>{{ __('(0: never)') }}</small></span><input type="number" name="post_free_over" min="0" max="10000" step="0.01" value="{{ number_format($sh->post_free_over_pence / 100, 2, '.', '') }}"></label>
        <label class="field"><span>{{ __('Note for customers') }}</span><input name="post_note" maxlength="160" value="{{ $sh->post_note }}" placeholder="{{ __('e.g. Sent in 1–2 working days by Royal Mail') }}"></label>
      </div>
      <label class="switch" style="margin:0 0 12px"><input type="checkbox" name="visible" value="1" @checked($sh->visible)> {{ __('Open to customers') }}</label>
      <button class="btn btn-primary btn-sm">{{ __('Save') }}</button>
      <p class="muted" style="font-size:12.5px;margin:10px 0 0">{{ __('Address:') }} <code>{{ $sh->url() }}</code></p>
    </form>
    <form method="post" action="{{ route('app.products.shops.destroy', [$r, $sh]) }}" data-confirm="Delete the {{ $sh->name }} shop? Its products and collections stay." style="margin:-8px 0 18px">@csrf<button class="btn btn-ghost btn-sm">{{ __('Delete the :v1 shop', ['v1' => ($sh->name)]) }}</button></form>
  @endforeach
  @if ($mgr)
    <form method="post" action="{{ route('app.products.shops.store', $r) }}" class="card">@csrf
      <h2 style="margin-top:0">{{ __('New shop') }}</h2>
      <div class="grid-2">
        <label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="80" placeholder="{{ __('e.g. Deli shop, Hampers, Wine') }}"></label>
        <label class="field"><span>{{ __('Line under the name') }}</span><input name="intro" maxlength="300"></label>
      </div>
      <div class="field"><span>{{ __('Collections in this shop') }}</span>
        <div class="chips">@foreach ($collections as $c)<label class="chip"><input type="checkbox" name="collections[]" value="{{ $c->id }}"> {{ $c->name }}</label>@endforeach</div>
      </div>
      <input type="hidden" name="visible" value="1">
      <button class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) {{ __('Add shop') }}</button>
    </form>
  @endif
@elseif ($tab === 'reviews')
  <p class="muted" style="max-width:820px;margin-top:0">{{ __('Customers can rate what they bought from their order page. New reviews wait here until you show them in your shop.') }}</p>
  @forelse ($reviews as $rv)
    <div class="card row" style="justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
      <div style="flex:1;min-width:260px">
        <b style="color:#c08a1e;letter-spacing:1px">{{ str_repeat('★', $rv->rating) }}{{ str_repeat('☆', 5 - $rv->rating) }}</b> · <b>{{ $rv->product?->name }}</b>
        @if ($rv->text)<p style="margin:6px 0">“{{ $rv->text }}”</p>@endif
        <small class="muted">{{ $rv->name }} · {{ $rv->created_at->format('j M Y') }}</small>
      </div>
      <div class="row" style="gap:6px;align-items:center">
        {!! ['pending' => '<span class="badge badge-pending">Waiting</span>', 'shown' => '<span class="badge badge-confirmed">Shown</span>', 'hidden' => '<span class="badge">Hidden</span>'][$rv->status] ?? '' !!}
        @if ($rv->status !== 'shown')<form method="post" action="{{ route('app.products.reviews.update', [$r, $rv]) }}">@csrf<input type="hidden" name="status" value="shown"><button class="btn btn-primary btn-sm">{{ __('Show it') }}</button></form>@endif
        @if ($rv->status !== 'hidden')<form method="post" action="{{ route('app.products.reviews.update', [$r, $rv]) }}">@csrf<input type="hidden" name="status" value="hidden"><button class="btn btn-ghost btn-sm">{{ __('Hide') }}</button></form>@endif
      </div>
    </div>
  @empty
    <div class="card" style="text-align:center;padding:30px"><p class="muted" style="margin:0">{{ __('No reviews yet.') }}</p></div>
  @endforelse
@elseif ($tab === 'discounts')
  <p class="muted" style="max-width:820px;margin-top:0">{{ __('Codes customers type at checkout, in your shops and on your takeaway. Gift vouchers work in the same box: no set-up needed.') }}</p>
  @foreach ($codes as $dc)
    <details class="card" @if ($errors->any() && old('code') === $dc->code) open @endif>
      <summary class="row" style="justify-content:space-between;gap:10px;align-items:center;cursor:pointer">
        <span><b style="font-family:monospace;font-size:16px">{{ $dc->code }}</b> · {{ $dc->label() }}@if ($dc->min_spend_pence) {{ __('on :v1 or more', ['v1' => (\App\Models\Booking::money($dc->min_spend_pence))]) }} @endif</span>
        <span class="row" style="gap:6px">
          <span class="badge">{{ __(':v1 used:v2', ['v1' => ($dc->uses), 'v2' => ($dc->max_uses ? ' of ' . $dc->max_uses : '')]) }}</span>
          {!! $dc->active ? '<span class="badge badge-confirmed">On</span>' : '<span class="badge">Off</span>' !!}
          @if ($dc->ends_on)<span class="badge">{{ __('Ends :v1', ['v1' => ($dc->ends_on->format('j M'))]) }}</span>@endif
        </span>
      </summary>
      @include('app.partials.discount-form', ['dc' => $dc])
      <form method="post" action="{{ route('app.products.discounts.destroy', [$r, $dc]) }}" data-confirm="Delete code {{ $dc->code }}?" style="margin-top:8px">@csrf<button class="btn btn-ghost btn-sm">{{ __('Delete this code') }}</button></form>
    </details>
  @endforeach
  @if ($mgr)
    <div class="card"><h2 style="margin-top:0">{{ __('New discount code') }}</h2>@include('app.partials.discount-form', ['dc' => new \App\Models\DiscountCode(['kind' => 'percent', 'applies' => 'all', 'active' => true])])</div>
  @endif
@elseif ($tab === 'collections')
  @if ($collections->isEmpty())
    <div class="card" style="text-align:center;padding:36px">
      <h2>{{ __('Group your products into collections') }}</h2>
      <p class="muted" style="max-width:560px;margin:0 auto 16px">{{ __('Collections are the tabs in your online shop, like Cheese, Wine, Christmas gifts or Under £20. A product can be in as many as you like.') }}</p>
      @if ($mgr)<a class="btn btn-primary" href="{{ route('app.products.collections.create', $r) }}">@include('partials.icon', ['name' => 'plus']) {{ __('New collection') }}</a>@endif
    </div>
  @else
    <div class="card" style="padding:0">
      <table class="dtable">
        <thead><tr><th style="width:64px"></th><th>{{ __('Collection') }}</th><th>{{ __('Products') }}</th><th>{{ __('In the shop') }}</th><th></th></tr></thead>
        @foreach ($collections as $c)
          <tr>
            <td>@if ($c->photoUrl())<img src="{{ $c->photoUrl() }}" alt="" class="prod-thumb">@else<span class="prod-thumb prod-nopic">{{ mb_substr($c->name, 0, 1) }}</span>@endif</td>
            <td><b>{{ $c->name }}</b>@if ($c->description)<br><small class="muted">{{ \Illuminate\Support\Str::limit($c->description, 90) }}</small>@endif</td>
            <td><a href="{{ route('app.products', [$r, 'collection' => $c->id]) }}">{{ $c->products_count }}</a></td>
            <td>{!! $c->visible ? '<span class="badge badge-confirmed">Shown</span>' : '<span class="badge">Hidden</span>' !!}</td>
            <td><div class="row" style="gap:6px;justify-content:flex-end">
              @if ($mgr)
                <form method="post" action="{{ route('app.products.move', $r) }}">@csrf<input type="hidden" name="collection" value="{{ $c->id }}"><button class="btn btn-ghost btn-sm" name="dir" value="up" aria-label="Move {{ $c->name }} up" @disabled($loop->first)>↑</button><button class="btn btn-ghost btn-sm" name="dir" value="down" aria-label="Move {{ $c->name }} down" @disabled($loop->last)>↓</button></form>
                <a class="btn btn-ghost btn-sm" href="{{ route('app.products.collections.edit', [$r, $c]) }}">{{ __('Edit') }}</a>
                @if ($c->visible && $r->allows('shop') && ($u = $c->shopUrl()))<a class="btn btn-ghost btn-sm" href="{{ $u }}" target="_blank" rel="noopener" aria-label="View {{ $c->name }} in your shop">{{ __('View ↗') }}</a>@endif
              @endif
            </div></td>
          </tr>
        @endforeach
      </table>
    </div>
    @if ($mgr)<p style="margin-top:12px"><a class="btn btn-primary" href="{{ route('app.products.collections.create', $r) }}">@include('partials.icon', ['name' => 'plus']) {{ __('New collection') }}</a></p>@endif
    <p class="muted" style="font-size:13px">{{ __('The order here is the order of the tabs in your shop.') }}</p>
  @endif
@else
  @if (! $total)
    <div class="card" style="text-align:center;padding:36px">
      <h2>{{ __('Start selling products') }}</h2>
      <p class="muted" style="max-width:560px;margin:0 auto 16px">{{ __('Add what you sell: cheese, wine, oils, bread, gifts. Then group them into collections for your shop, and let guests build hampers from them.') }}</p>
      @if ($mgr)<a class="btn btn-primary" href="{{ route('app.products.create', $r) }}">@include('partials.icon', ['name' => 'plus']) {{ __('Add your first product') }}</a>@endif
    </div>
  @else
    <form method="post" action="{{ route('app.products.bulk', $r) }}" class="card" style="padding:0" data-bulk>@csrf
      @if ($mgr)
        <div class="row prod-bulk" style="gap:8px;flex-wrap:wrap;align-items:center;padding:10px 12px;border-bottom:1px solid var(--line)">
          <span class="muted" data-bulk-count>{{ __('Tick products to change several at once') }}</span>
          <select class="input" name="action" required><option value="add">{{ __('Add to collection') }}</option><option value="remove">{{ __('Take out of collection') }}</option><option value="hide">{{ __('Mark sold out') }}</option><option value="show">{{ __('Mark available') }}</option></select>
          <select class="input" name="collection_id">@foreach ($collections as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
          <button class="btn btn-ghost btn-sm" disabled data-bulk-go>{{ __('Apply') }}</button>
        </div>
      @endif
      <table class="dtable prod-table">
        <thead><tr>@if ($mgr)<th style="width:28px"><input type="checkbox" data-all aria-label="{{ __('Tick all') }}"></th>@endif<th style="width:64px"></th><th>{{ __('Product') }}</th><th>{{ __('Collections') }}</th><th>{{ __('Stock') }}</th><th style="text-align:right">{{ __('Price') }}</th><th></th></tr></thead>
        @forelse ($products as $p)
          @php $inv = $p->inventory(); $low = $inv['item'] && $inv['item']->track !== false && (float) $inv['item']->on_hand <= (float) $inv['item']->par; @endphp
          <tr class="{{ $p->available ? '' : 'soldout' }}">
            @if ($mgr)<td><input type="checkbox" name="items[]" value="{{ $p->id }}" aria-label="Tick {{ $p->name }}"></td>@endif
            <td>@if ($p->photoUrl())<img src="{{ $p->photoUrl() }}" alt="" class="prod-thumb" loading="lazy">@else<span class="prod-thumb prod-nopic">{{ mb_substr($p->name, 0, 1) }}</span>@endif</td>
            <td>
              <a href="{{ $mgr ? route('app.products.edit', [$r, $p]) : '#' }}"><b>{{ $p->name }}</b></a>
              @if ($p->kind === 'hamper')<span class="badge">{{ __('Hamper · :v1 things', ['v1' => ($p->hamper_size)]) }}</span>@endif
              @unless ($p->available)<span class="badge badge-cancelled">{{ __('Sold out') }}</span>@endunless
              @if ($p->takeaway === false)<span class="badge">{{ __('Not online') }}</span>@endif
              <br><small class="muted">{{ collect([$p->sku ? 'SKU ' . $p->sku : null, $p->barcode ? 'Barcode ' . $p->barcode : null])->filter()->implode(' · ') }}</small>
            </td>
            <td><small>{{ $p->collections->pluck('name')->implode(', ') ?: '—' }}</small></td>
            <td>
              @if ($p->kind === 'hamper')<small class="muted">{{ __('From what goes in') }}</small>
              @elseif ($inv['mode'] === 'none')<small class="muted">{{ __('Not tracked') }}</small>
              @elseif ($inv['item']->track === false)<small class="muted">{{ __(':v1 (unlimited)', ['v1' => ($inv['item']->name)]) }}</small>
              @elseif ($inv['mode'] === 'own')<b class="{{ $low ? 'neg' : '' }}">{{ $qty($inv['item']->on_hand) }}</b> <small class="muted">{{ __('in stock:v1', ['v1' => ($low ? ' · low' : '')]) }}</small>
              @else<b class="{{ $low ? 'neg' : '' }}">{{ $qty($inv['item']->on_hand) }} {{ \App\Models\StockItem::UNITS[$inv['item']->unit] ?? '' }}</b> <small class="muted">{{ __('of :v1:v2', ['v1' => ($inv['item']->name), 'v2' => ((float) $inv['line']->qty > 0 ? ' · about ' . floor((float) $inv['item']->on_hand / (float) $inv['line']->qty) . ' to sell' : '')]) }}</small>@endif
            </td>
            <td style="text-align:right;white-space:nowrap">{{ $p->price() }}</td>
            <td style="white-space:nowrap;text-align:right">
              <button class="btn btn-sm {{ $p->available ? 'btn-ghost' : 'btn-primary' }}" formaction="{{ route('app.menu.items.toggle', [$r, $p]) }}" formnovalidate>{{ $p->available ? __('Sold out') : __('Back on') }}</button>
              @if ($mgr)<a class="btn btn-ghost btn-sm" href="{{ route('app.products.edit', [$r, $p]) }}">{{ __('Edit') }}</a>@endif
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">{{ __('No products match.') }} <a href="{{ route('app.products', $r) }}">{{ __('Show everything') }}</a></td></tr>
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
<script>document.querySelectorAll('[data-dkind]').forEach(function (k) { k.addEventListener('change', function () { var f = k.closest('form'), v = f.querySelector('[data-dvalue]'), amt = k.value === 'amount'; v.hidden = k.value === 'free_post'; v.querySelector('span').textContent = amt ? 'Amount off (£)' : 'Percent off'; v.querySelector('input').step = amt ? '0.01' : '1'; }); });
document.querySelectorAll('[data-post-toggle]').forEach(function (c) { c.addEventListener('change', function () { var o = c.closest('form').querySelector('[data-post-opts]'); if (o) { o.hidden = !c.checked; } }); });</script>
@endsection
