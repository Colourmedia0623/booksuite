@extends('layouts.app')
@php $r = $restaurant; $order = $c->exists ? $c->products()->get() : collect(); @endphp
@section('title', $c->exists ? $c->name : 'New collection')
@section('heading', $c->exists ? $c->name : 'New collection')
@section('actions')@if ($c->exists && $c->visible && $r->allows('shop') && ($u = $c->shopUrl()))<a class="btn btn-ghost" href="{{ $u }}" target="_blank" rel="noopener">{{ __('View in your shop ↗') }}</a>@endif <a class="btn btn-ghost" href="{{ route('app.products', [$r, 'tab' => 'collections']) }}">{{ __('← All collections') }}</a>@endsection
@section('content')
<form method="post" enctype="multipart/form-data" action="{{ $c->exists ? route('app.products.collections.update', [$r, $c]) : route('app.products.collections.store', $r) }}" class="grid-2" style="gap:18px;align-items:start">@csrf
  <input type="hidden" name="items_sent" value="1">
  <div>
    <div class="card">
      @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
      <label class="field"><span>{{ __('Collection name') }}</span><input name="name" value="{{ old('name', $c->name) }}" required maxlength="80" autofocus placeholder="{{ __('e.g. Cheese, Christmas gifts, Under £20') }}"></label>
      <label class="field"><span>{{ __('Description') }} <small>{{ __('(shown at the top of its tab)') }}</small></span><textarea name="description" rows="2" maxlength="300">{{ old('description', $c->description) }}</textarea></label>
      <label class="switch" style="margin:0"><input type="checkbox" name="visible" value="1" @checked(old('visible', $c->visible))> {{ __('Show it in the online shop') }}</label>
      <label class="field" style="max-width:420px;margin-top:12px"><span>{{ __('Product pictures in this collection') }}</span><select name="photo_layout">
        @foreach (['' => 'As the shop is set', 'main' => 'One large picture, with small ones to switch between', 'grid' => 'A grid of all the pictures, details beside them'] as $v => $l)<option value="{{ $v }}" @selected((string) old('photo_layout', $c->photo_layout) === $v)>{{ $l }}</option>@endforeach
      </select><small class="muted">{{ __('A product can have its own setting too.') }}</small></label>
    </div>
    <div class="card">
      <div class="row" style="justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
        <h2 style="margin:0">{{ __('Products in it') }}</h2>
        <input class="input" type="search" placeholder="{{ __('Find a product') }}" data-find style="max-width:220px">
      </div>
      @if ($products->isEmpty())
        <p class="muted">{{ __('No products yet.') }} <a href="{{ route('app.products.create', $r) }}">{{ __('Add one') }}</a>.</p>
      @else
        <div class="coll-pick">
          @foreach ($products as $p)
            <label class="check" data-name="{{ mb_strtolower($p->name) }}"><input type="checkbox" name="items[]" value="{{ $p->id }}" @checked(in_array($p->id, old('items', $in)))>
              @if ($p->photoUrl())<img src="{{ $p->photoUrl() }}" alt="" class="prod-thumb sm" loading="lazy">@else<span class="prod-thumb prod-nopic sm">{{ mb_substr($p->name, 0, 1) }}</span>@endif
              <span class="cp-name">{{ $p->name }} <small class="muted">{{ $p->price() }}</small></span>
              <a class="cp-open" href="{{ route('app.products.edit', [$r, $p]) }}" target="_blank" rel="noopener" title="Open {{ $p->name }} in a new tab" aria-label="Open {{ $p->name }} in a new tab">{{ __('Open ↗') }}</a></label>
          @endforeach
        </div>
      @endif
    </div>
  </div>
  <div>
    <div class="card">
      <h2>{{ __('Photos') }} <small class="muted">{{ __('(optional)') }}</small></h2>
      <p class="muted" style="font-size:13px;margin-top:0">{{ __('Shown on the left of the collection’s own shop page (several play as a slideshow), and the main one as a banner above it in the shop. Tall or square photos work best.') }}</p>
      @include('app.partials.photo-set', ['main' => $c->photoUrl(), 'extras' => collect((array) $c->photos)->values()->map(fn ($p, $k) => [$k, \Illuminate\Support\Facades\Storage::disk('public')->url($p)])->all()])
    </div>
    <button class="btn btn-primary">{{ __('Save collection') }}</button>
  </div>
</form>
@if ($c->exists && $order->count() > 1)
  <div class="card" style="margin-top:18px">
    <h2>{{ __('Order in the shop') }}</h2>
    @foreach ($order as $p)
      <div class="row" style="justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid var(--line)">
        <span>{{ $p->name }}</span>
        <form method="post" action="{{ route('app.products.move', $r) }}">@csrf<input type="hidden" name="collection" value="{{ $c->id }}"><input type="hidden" name="item" value="{{ $p->id }}"><button class="btn btn-ghost btn-sm" name="dir" value="up" aria-label="Move {{ $p->name }} up" @disabled($loop->first)>↑</button><button class="btn btn-ghost btn-sm" name="dir" value="down" aria-label="Move {{ $p->name }} down" @disabled($loop->last)>↓</button></form>
      </div>
    @endforeach
  </div>
@endif
@if ($c->exists)
  <form method="post" action="{{ route('app.products.collections.destroy', [$r, $c]) }}" data-confirm="Delete the {{ $c->name }} collection? Its products stay in your product list." style="margin-top:14px">@csrf<button class="btn btn-danger btn-sm">{{ __('Delete collection') }}</button></form>
@endif
<script>
(function () { var f = document.querySelector('[data-find]'); if (!f) { return; } f.addEventListener('input', function () { var q = f.value.trim().toLowerCase(); document.querySelectorAll('.coll-pick [data-name]').forEach(function (l) { l.hidden = q && l.getAttribute('data-name').indexOf(q) < 0; }); }); })();
</script>
@endsection
