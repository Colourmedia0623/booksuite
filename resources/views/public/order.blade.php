@extends('layouts.bare')
@section('title', ($type === 'table' ? 'Order · ' : 'Order for collection · ') . $r->name)
@push('head')<meta name="csrf-token" content="{{ csrf_token() }}"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php use App\Models\MenuItem; @endphp
<div class="bookpage">
  <div class="bookcard menucard ordercard" data-order data-type="{{ $type }}" data-table="{{ $table?->order_code }}" data-post="{{ route('public.order.place', $r) }}" data-key="bs-cart-{{ $r->id }}-{{ $type }}">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ $type === 'table' ? 'Order to ' . $table->name : 'Order for collection' }}</p></div>
    <div class="bookcard-body">
      @if (! $open)
        <p style="font-size:16px">{{ $type === 'table' ? 'Ordering from the table isn’t available right now. Please ask a member of staff.' : 'We’re not taking collection orders right now.' }}@if ($r->phone) You can call us on <a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>.@endif</p>
      @else
        @if ($r->setting('order_note'))<div class="notice notice-info">{{ $r->setting('order_note') }}</div>@endif
        @if ($menus->count() > 1)<div class="pm-tabs">@foreach ($menus as $m)<button type="button" data-tab="{{ $m->id }}" class="{{ $loop->first ? 'on' : '' }}">{{ $m->name }}</button>@endforeach</div>@endif
        @foreach ($menus as $m)
          <div class="pm-menu" data-menu-id="{{ $m->id }}" @unless ($loop->first) hidden @endunless>
            @foreach ($m->sections as $sec)
              @continue($sec->items->isEmpty())
              <section class="pm-sec"><h2>{{ $sec->name }}</h2>
                @foreach ($sec->items as $it)
                  <article class="pm-item {{ $it->available ? '' : 'soldout' }}">
                    @if ($it->photoUrl())<img src="{{ $it->photoUrl() }}" alt="" loading="lazy">@endif
                    <div class="pm-body">
                      <div class="pm-top"><h3>{{ $it->name }}</h3><span class="pm-price">{{ $it->price() }}</span></div>
                      <div class="pm-tags">@foreach ($it->dietary ?? [] as $dk)<span class="diet" title="{{ MenuItem::DIETARY[$dk][1] ?? $dk }}">{{ MenuItem::DIETARY[$dk][0] ?? $dk }}</span>@endforeach</div>
                      @if ($it->description)<p>{{ $it->description }}</p>@endif
                      <details class="pm-allergens"><summary>Allergens</summary><p>{{ $it->allergens ? 'Contains ' . collect($it->allergens)->map(fn ($a) => strtolower(MenuItem::ALLERGENS[$a] ?? $a))->implode(', ') . '.' : 'None of the 14 main allergens listed.' }}</p></details>
                    </div>
                    <div class="pm-add">
                      @if ($it->available)
                        <button type="button" class="btn btn-primary btn-sm" data-add="{{ json_encode(['id' => $it->id, 'name' => $it->name, 'price' => (int) $it->price_pence, 'options' => $it->options ?? []]) }}">Add</button>
                      @else<span class="pm-out">Sold out</span>@endif
                    </div>
                  </article>
                @endforeach
              </section>
            @endforeach
          </div>
        @endforeach
        <p class="muted" style="font-size:13px;margin-top:16px"><b>Allergies:</b> please tell us before you order. Our kitchen handles all 14 major allergens.</p>

        <div class="basket-bar" data-bar hidden><button type="button" class="btn btn-primary btn-lg" data-open-basket><span data-count></span> · View order · <span data-sum></span></button></div>

        <dialog class="sheet" data-opt-dialog>
          <form method="dialog" data-opt-form>
            <h2 data-opt-title></h2>
            <div data-opt-groups></div>
            <label class="field"><span>Notes for the kitchen <small>(optional)</small></span><input name="notes" maxlength="200" placeholder="e.g. no onions"></label>
            <p class="err" data-opt-err hidden></p>
            <div class="row" style="gap:8px"><button class="btn btn-ghost" value="cancel" formnovalidate>Cancel</button><button class="btn btn-primary" value="ok" data-opt-ok>Add to order</button></div>
          </form>
        </dialog>

        <dialog class="sheet" data-basket>
          <form data-checkout>
            <h2>Your order{{ $type === 'table' ? ' · ' . $table->name : '' }}</h2>
            <div data-lines></div>
            <div class="basket-total"><span>Total</span><b data-sum></b></div>
            @if ($type === 'collection')
              <label class="field"><span>Collect at</span><select name="time" required><option value="">Choose a time…</option>@foreach ($slots as $s)<option>{{ $s }}</option>@endforeach</select></label>
              <div class="grid-2">
                <label class="field"><span>Name</span><input name="name" required maxlength="120" autocomplete="name"></label>
                <label class="field"><span>Mobile</span><input name="phone" type="tel" maxlength="40" autocomplete="tel"></label>
              </div>
              <label class="field"><span>Email <small>(for your receipt)</small></span><input name="email" type="email" maxlength="190" autocomplete="email"></label>
            @else
              <label class="field"><span>Your name <small>(optional)</small></span><input name="name" maxlength="120" autocomplete="given-name"></label>
            @endif
            <label class="field"><span>Anything else? <small>(optional)</small></span><input name="notes" maxlength="500"></label>
            @if ($pay === 'either')
              <div class="seg" style="margin-bottom:12px"><label><input type="radio" name="pay" value="online" checked> Pay now by card</label><label><input type="radio" name="pay" value="later"> Pay {{ $type === 'table' ? 'at the end' : 'when I collect' }}</label></div>
            @else
              <input type="hidden" name="pay" value="{{ $pay === 'online' ? 'online' : 'later' }}">
            @endif
            <p class="err" data-err hidden></p>
            <div class="row" style="gap:8px"><button type="button" class="btn btn-ghost" data-close>Keep browsing</button><button class="btn btn-primary btn-lg" style="flex:1" data-submit>{{ $pay === 'later' ? 'Send order' : 'Pay and send order' }}</button></div>
          </form>
        </dialog>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Ordering by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
@if ($open)<script src="{{ asset('assets/order.js') }}?v={{ @filemtime(public_path('assets/order.js')) }}"></script>@endif
@endsection
