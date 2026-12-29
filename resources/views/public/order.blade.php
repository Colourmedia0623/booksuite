@extends('layouts.bare')
@php $shop = $shop ?? false; $shopModel = $shopModel ?? null; @endphp
@php $modesLabel = $shop ? ($shopModel?->name ?: __('Our shop')) : ($type === 'table' ? __('Order') : (($modes ?? []) === ['delivery'] ? __('Order for delivery') : (count($modes ?? []) > 1 ? __('Order for collection or delivery') : __('Order for collection')))); @endphp
@section('title', isset($productMeta) ? $productMeta['title'] : ($modesLabel . ' · ' . $r->name))
@push('head')@isset($productMeta)<meta name="description" content="{{ $productMeta['description'] }}"><meta property="og:title" content="{{ $productMeta['title'] }}">@if ($productMeta['image'])<meta property="og:image" content="{{ $productMeta['image'] }}">@endif @endisset<meta name="csrf-token" content="{{ csrf_token() }}"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php
  use App\Models\MenuItem;
  // Shop pages: stars and the latest approved reviews for each product.
  $stars = ($shop ?? false) ? \App\Services\ShopMarketing::stars($r) : [];
  $reviews = ($shop ?? false) ? \App\Models\ProductReview::where('restaurant_id', $r->id)->where('status', 'shown')->latest()->get()->groupBy('menu_item_id')->map(fn ($g) => $g->take(3)->map(fn ($x) => ['n' => $x->name, 'r' => $x->rating, 't' => $x->text])->values()) : collect();
  // Modern: the booking page's look, with the photo filling the left. Collection and delivery only.
  $embed = $embed ?? false;
  $cDays = $cDays ?? []; $dDays = $dDays ?? [];
  $todayStr = $r->wallNow()->format('Y-m-d');
  $dayLabel = function ($dt) use ($r, $todayStr) {
      $d = \Carbon\CarbonImmutable::parse($dt);
      return $dt === $todayStr ? __('Today') : ($dt === \Carbon\CarbonImmutable::parse($todayStr)->addDay()->format('Y-m-d') ? __('Tomorrow') : $d->format('D j M'));
  };
  // From the venue's website (?site=1), or when the venue chose it: across the page like the menu, three columns of dishes. Shops keep their own look.
  $fromSite = request()->boolean('site');
  $wide = $type === 'collection' && ! $shop && ! isset($collectionPage) && ($fromSite || ($r->setting('order_layout') === 'wide' && ! $embed));
  $modern = ! $wide && $type === 'collection' && ! $embed && ($r->orderModern() || isset($collectionPage));
  if ($modern || $wide) {
    $D = \App\Support\DesignKit::resolve($r, 'booking'); $ds = $D['style'];
    $vars = '--bp-bg:' . $ds['bg'] . ';--bp-panel:' . $ds['panel'] . ';--bp-radius:' . $ds['radius'] . 'px;--bp-head:' . $ds['headFont'] . ';--bp-body:' . $ds['bodyFont'] . ';--brand:' . $ds['accent'] . ';--brand-soft:' . $ds['accent'] . '1f;--brand-ink:' . $ds['accentInk'] . ';--w-text:' . $ds['ink'] . ';';
  }
@endphp
@if ($wide)
@include('public.partials.omw-css')
<div class="omw {{ $embed ? 'embed' : '' }}" style="{{ $vars }}">
  @if ($embed)
  <style>.omw.embed { background: transparent; min-height: 0; } .omw.embed .omw-wrap { width: calc(100% - 12px); padding: 6px 0 90px; } .omw.embed .basket-bar { position: sticky; bottom: 10px; }</style>
  <div class="omw-wrap">
  @else
  <header class="omw-top"><a href="{{ ($fromSite ? \App\Support\SiteBuilder::address($r) : null) ?: ($r->mainPublicUrl() ?: $r->publicUrl()) }}" style="text-decoration:none;color:inherit">@if ($D['logo'])<img src="{{ $D['logo'] }}" alt="{{ $r->name }}">@else<span class="sh-name">{{ $r->name }}</span>@endif</a><a class="btn btn-ghost" href="{{ route('public.menu', $r) }}">{{ __('Full menu') }}</a></header>
  <div class="omw-wrap">
    <p class="omw-kick">{{ $r->name }}</p>
    <h1>{{ $modesLabel }}</h1>
    <p class="omw-lead">{{ __('Choose your food, we’ll have it ready.') }}</p>
  @endif
@elseif ($modern)
<div class="bm bm-full om" style="{{ $vars }}">
  <div class="bm-split">
    <div class="sh-hero bm-hero">@include('public.partials.hero-media', ['fallback' => $D['photo'], 'only' => isset($collectionPage) ? ($collectionPage->gallery() ?: null) : null])</div>
    <div class="bm-side">
      <div class="om-brand">@if ($D['logo'])<img src="{{ $D['logo'] }}" alt="{{ $r->name }}" class="bm-logo">@else<span class="sh-name">{{ $r->name }}</span>@endif</div>
      @if ($shop && ($accounts ?? false))
        {{-- Customers' own account: their address book, past orders and details. --}}
        @php $acct = $me ?? app(\App\Http\Controllers\Public\AccountController::class)->current(request(), $r); @endphp
        <nav class="om-acct" aria-label="{{ __('Your account') }}">
          @if ($acct)
            <span>{{ __('Hello:v1', ['v1' => ($acct->name ? ', ' . \Illuminate\Support\Str::before(trim($acct->name), ' ') : '')]) }}</span>
            <a href="{{ route('public.account.addresses', $r) }}">{{ __('Addresses') }}</a>
            <a href="{{ route('public.account.orders', $r) }}">{{ __('Orders') }}</a>
            <a href="{{ route('public.account', $r) }}">{{ __('Your account') }}</a>
          @else
            <a href="{{ route('public.account.login', $r) }}">{{ __('Sign in') }}</a>
            <span class="muted">{{ __('for your addresses and past orders') }}</span>
          @endif
        </nav>
      @endif
      <div class="bm-progress" aria-hidden="true"><i class="on"></i><i></i><i></i></div>
      @php
        // Make your own on its own page: the front page is the shop (its ready-made range), and the page with the
        // baskets carries the shop's hamper heading and steps.
        $myoPageMode = $shopModel && $shopModel->basket_first && $shopModel->myo()['where'] === 'page';
        $isMyoPage = $myoPageMode && isset($collectionPage) && $menus->flatMap->sections->flatMap->items->where('kind', 'hamper')->isNotEmpty();
      @endphp
      <h1 class="bm-big">@if ($isMyoPage){{ $shopModel->name }}. <span data-gs-lead>{{ $shopModel->intro ?: 'Choose a ' . $shopModel->myo()['bases'] . ', then fill it with your favourites.' }}</span>@elseif (isset($collectionPage)){{ $collectionPage->name }}. <span data-gs-lead>{{ $collectionPage->description ?: ($shopModel?->name ?: __('Our shop')) . '.' }}</span>@elseif ($myoPageMode){{ __('Our shop.') }} <span data-gs-lead>{{ __('Ready-made :v1 and gifts, or make your own.', ['v1' => (\Illuminate\Support\Str::plural($shopModel->myo()['base']))]) }}</span>@elseif ($shop){{ $shopModel?->name ?: __('Our shop') }}. <span data-gs-lead>{{ $shopModel?->intro ?: 'From our counter and shelves, ready to collect' . (in_array('delivery', $modes ?? [], true) ? __(' or delivered') : '') . '.' }}</span>@else{{ $modesLabel }}. <span>{{ __('Choose your food, we’ll have it ready.') }}</span>@endif</h1>
      @isset($collectionPage)@if ($shopModel)<p style="margin:-6px 0 14px"><a href="{{ $shopModel->url() }}">{{ __('← See everything in :v1', ['v1' => ($shopModel->name)]) }}</a></p>@endif @endisset
@else
<div class="bookpage">
@endif
  <div class="bookcard menucard ordercard {{ $modern ? 'om-card' : '' }}" data-order @if (! empty($shipDays)) data-ship-days="{{ json_encode(array_map(fn ($d) => [$d, \Carbon\Carbon::parse($d)->format('D j M')], $shipDays)) }}" @if ($shopModel?->dispatch_cutoff) data-ship-cutoff="{{ \Carbon\Carbon::createFromFormat('H:i', $shopModel->dispatch_cutoff)->format('g:ia') }}" @endif @endif @if (($me ?? null) && ($bk = $me->addresses()->get())->count()) data-book="{{ json_encode($bk->map->forCheckout()->values()) }}" @endif data-type="{{ $type }}" data-table="{{ $type === 'room' ? $stay->token : $table?->order_code }}" data-post="{{ route('public.order.place', $r) }}" @php
    // Step by step hamper shop: step 2 shows the things to fill it with in their own collections (Wines & spirits, Cheese…).
    $fillGroups = false; $fillCols = collect(); $myoLink = null;
    // Make your own only runs where there are baskets or trays to choose: a page of ready-made ones is an ordinary page.
    $bf = (int) ($shopModel?->basket_first);
    $bases = $menus->flatMap->sections->flatMap->items->where('kind', 'hamper');
    if ($bf && $shopModel && $shopModel->myo()['where'] === 'page' && ! isset($collectionPage) && $bases->isNotEmpty()) {
        // The front page shows the range; the baskets wait on their own page, behind a button.
        $mostBases = $menus->flatMap->sections->sortByDesc(fn ($s) => $s->items->where('kind', 'hamper')->count())->first();
        $myoLink = route('public.shop.collection', [$r, $shopModel->slug, $mostBases->id]);
        // Not the baskets, nor what goes in them: those are for the make-your-own page.
        $fillIds = \App\Models\Collection::whereIn('id', $bases->flatMap(fn ($h) => (array) $h->hamper_fill)->map(fn ($x) => (int) $x)->unique()->values())->with('products')->get()->flatMap->products->pluck('id')->unique()->all();
        foreach ($menus as $mm) { $mm->setRelation('sections', $mm->sections->each(fn ($s) => $s->setRelation('items', $s->items->where('kind', '!=', 'hamper')->reject(fn ($i) => in_array($i->id, $fillIds, true))->values()))->filter(fn ($s) => $s->items->isNotEmpty() && $s->id !== $mostBases->id)->values()); }
        $bf = 0;
    }
    if ($bases->isEmpty()) { $bf = 0; }
    if ($bf === \App\Models\Shop::BASKET_STEPS) {
        $colIds = $menus->flatMap->sections->flatMap->items->where('kind', 'hamper')->flatMap(fn ($h) => (array) $h->hamper_fill)->map(fn ($x) => (int) $x)->unique()->values();
        $fillCols = \App\Models\Collection::whereIn('id', $colIds)->with(['products' => fn ($q) => $q->with('photos')])->get()->sortBy(fn ($c) => $colIds->search($c->id))->values();
        $fillGroups = $fillCols->isNotEmpty();
    }
  @endphp @if ($fillGroups) data-fill-groups="1" @endif @if ($shopModel) data-myo="{{ json_encode($shopModel->myo()) }}" @endif @if ($shopModel?->step_texts) data-step-texts="{{ json_encode($shopModel->step_texts) }}" @endif @if ($bf) data-basket-first="{{ [\App\Models\Shop::BASKET_HIDE => 'hide', \App\Models\Shop::BASKET_STEPS => 'steps'][$bf] ?? 'grey' }}" @endif data-shop="{{ $shopModel?->id }}" data-alert-url="{{ route('public.shop.alert', $r) }}" data-related="{{ $r->setting('shop_related') === false ? 0 : 1 }}" data-quote="{{ route('public.order.quote', $r) }}" data-key="bs-cart-{{ $r->id }}-{{ $shop ? 'shop' . ($shopModel ? '-' . $shopModel->id : '') : $type }}" data-zones="{{ json_encode($zones ?? []) }}">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ $type === 'table' ? 'Order to ' . $table->name : ($type === 'room' ? 'Room service · ' . ($stay->unit?->name ?? __('your room')) : $modesLabel) }}</p></div>
    <div class="bookcard-body">
      @if (! $open)
        <p style="font-size:16px">{{ $type === 'table' ? __('Ordering from the table isn’t available right now. Please ask a member of staff.') : __('We’re not taking orders for collection or delivery right now.') }}@if ($r->phone) {{ __('You can call us on') }} <a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>.@endif</p>
      @else
        @if ($r->setting('order_note'))<div class="notice notice-info">{{ $r->setting('order_note') }}</div>@endif
        @if ($myoLink)<a class="myo-cta" href="{{ $myoLink }}"><span><b>{{ __('Make your own :v1', ['v1' => ($shopModel->myo()['base'])]) }}</b><small>{{ __('Choose a :v1, then fill it with your favourites', ['v1' => ($shopModel->myo()['bases'])]) }}</small></span><span aria-hidden="true">→</span></a>@endif
        @if ($menus->count() > 1)<div class="pm-tabs">@foreach ($menus as $m)<button type="button" data-tab="{{ $m->id }}" class="{{ $loop->first ? 'on' : '' }}"><!--keep-->{{ $m->name }}<!--/keep--></button>@endforeach</div>@endif
        @foreach ($menus as $m)
          <div class="pm-menu" data-menu-id="{{ $m->id }}" @unless ($loop->first) hidden @endunless>
            @foreach ($m->sections as $sec)
              @continue($sec->items->isEmpty())
              <section class="pm-sec">@if ($sec->photoUrl() && ! isset($collectionPage))<img class="pm-secpic" src="{{ $sec->photoUrl() }}" alt="{{ $sec->name }}" loading="lazy">@endif<h2><!--keep-->{{ $sec->name }}<!--/keep--></h2>
                @foreach ($sec->items as $it)
                  @include('public.partials.pm-item')
                @endforeach
              </section>
            @endforeach
          </div>
        @endforeach
        @if (! empty($fillCols) && $fillCols->isNotEmpty())
          {{-- Step 2 of a step-by-step hamper shop: everything it can be filled with, under its own collections. --}}
          <div class="gs-fill" data-gs-fill>
            @php $seenFill = []; @endphp
            @foreach ($fillCols as $fc)
              @php $fItems = $fc->products->filter(fn ($p) => $p->price_pence !== null && ! isset($seenFill[$p->id])); foreach ($fItems as $p) { $seenFill[$p->id] = 1; } @endphp
              @continue($fItems->isEmpty())
              <section class="pm-sec"><h2>{{ $fc->name }}</h2>
                @foreach ($fItems as $it)
                  @php $sec = $fc; $noId = true; @endphp
                  @include('public.partials.pm-item')
                @endforeach
              </section>
            @endforeach
          </div>
          @php $noId = false; @endphp
        @endif
        @if ($shop && ($r->setting('shop_terms') || $r->setting('shop_returns')))
          <div class="shop-terms">
            @if ($r->setting('shop_terms'))<details><summary>{{ __('Delivery') }}</summary><p>{!! nl2br(e($r->setting('shop_terms'))) !!}</p></details>@endif
            @if ($r->setting('shop_returns'))<details><summary>{{ __('Returns and refunds') }}</summary><p>{!! nl2br(e($r->setting('shop_returns'))) !!}</p></details>@endif
          </div>
        @endif
        <p class="muted" style="font-size:13px;margin-top:16px"><b>{{ __('Allergies:') }}</b> {{ __('please tell us before you order. Our kitchen handles all 14 major allergens.') }}</p>

        <div class="basket-bar" data-bar hidden><button type="button" class="btn btn-primary btn-lg" data-open-basket><span data-count></span> {{ __('· View order ·') }} <span data-sum></span></button></div>

        @if ($shop)
        <dialog class="sheet psheet" data-product-dialog aria-labelledby="psheet-name">
          <form method="dialog">
            <div class="psheet-gallery"><img data-p-main alt=""><div class="psheet-thumbs" data-p-thumbs></div><div class="psheet-tiles" data-p-tiles></div></div>
            <div class="psheet-info">
            <h2 id="psheet-name" data-p-name></h2>
            <p class="psheet-price" data-p-price></p>
            <div class="psheet-desc" data-p-desc></div>
            <div class="psheet-inside" data-p-inside></div>
            <p class="muted" style="font-size:13px" data-p-allergens></p>
            <div class="psheet-reviews" data-p-reviews></div>
            <div class="psheet-related" data-p-related></div>
            <div class="row" style="gap:8px;margin-top:12px"><button class="btn btn-ghost" value="cancel">{{ __('Back to the shop') }}</button><button type="button" class="btn btn-primary" style="flex:1" data-p-add>{{ __('Add to basket') }}</button></div>
            </div>
          </form>
        </dialog>
        <dialog class="sheet" data-alert-dialog>
          <form data-alert-form>
            <h2 style="margin-top:0">{{ __('Email me when it’s back') }}</h2>
            <p class="muted" data-alert-name></p>
            <label class="field"><span>{{ __('Your email') }}</span><input type="email" name="email" required maxlength="190" autocomplete="email" value="{{ ($me ?? null)?->email }}"></label>
            <p class="err" data-alert-msg hidden></p>
            <div class="row" style="gap:8px"><button type="button" class="btn btn-ghost" data-alert-close>{{ __('Cancel') }}</button><button class="btn btn-primary" style="flex:1">{{ __('Tell me') }}</button></div>
          </form>
        </dialog>
        @endif
        <dialog class="sheet" data-opt-dialog>
          <form method="dialog" data-opt-form>
            <h2 data-opt-title></h2>
            <div data-opt-groups></div>
            <label class="field"><span>{{ $shop ? __('Notes') : __('Notes for the kitchen') }} <small>{{ __('(optional)') }}</small></span><input name="notes" maxlength="200" placeholder="{{ __('e.g. no onions') }}"></label>
            <p class="err" data-opt-err hidden></p>
            <div class="row" style="gap:8px"><button class="btn btn-ghost" value="cancel" formnovalidate>{{ __('Cancel') }}</button><button class="btn btn-primary" value="ok" data-opt-ok>{{ __('Add to order') }}</button></div>
          </form>
        </dialog>

        <dialog class="sheet {{ $modern ? 'om-sheet' : '' }}" data-basket>
          <form data-checkout>
            @php $twoStep = ! in_array($type, ['table', 'room'], true); @endphp
            <div data-step1>
            @if ($modern)<div class="bm-progress" aria-hidden="true"><i class="on"></i><i class="on"></i><i></i></div><p class="bm-big om-step" data-bk-head>{{ __('Nearly there.') }} <span>{{ __('Check your order and tell us when.') }}</span></p>@endif
            <h2>{{ __('Your order:v1', ['v1' => ($type === 'table' ? ' · ' . $table->name : ($type === 'room' ? ' · ' . ($stay->unit?->name ?? 'your room') : ''))]) }}</h2>
            <div data-lines></div>
            @if ($type === 'room')
              <div class="basket-total"><span>{{ __('Total') }}</span><b data-sum></b></div>
              <p class="muted" style="font-size:14px;margin:4px 0 10px">{{ __('We’ll bring it to :v1, and it goes on your room bill to pay when you leave.', ['v1' => ($stay->unit?->name ?? 'your room')]) }}</p>
            @elseif ($type !== 'table')
              @if (count($modes) > 1)
                <p class="notice notice-warn" data-ways-note hidden style="margin:10px 0 0"></p>
                <div class="seg" style="margin:10px 0 12px">@foreach ($modes as $mi => $md)<label><input type="radio" name="type" value="{{ $md }}" data-mode @checked($mi === 0)> {{ ['collection' => 'Collection', 'delivery' => 'Delivery', 'post' => 'By post'][$md] }}</label>@endforeach</div>
              @else
                <input type="hidden" name="type" value="{{ $modes[0] }}" data-mode-fixed>
              @endif
              <div data-delivery-fields @if ($modes[0] !== 'delivery' || count($modes) > 1) hidden @endif>
                @if (count($dDays) > 1)<label class="field"><span>{{ __('Delivery day') }}</span><select name="ddate" data-ddate data-days="{{ json_encode($dDays) }}">@foreach ($dDays as $dt => $x)<option value="{{ $dt }}">{{ $dayLabel($dt) }}</option>@endforeach</select></label>@else<input type="hidden" name="ddate" value="{{ array_key_first($dDays) }}">@endif
                <div class="grid-2">
                  <label class="field"><span>{{ __('Postcode') }}</span><input name="postcode" maxlength="12" autocomplete="postal-code" data-postcode placeholder="{{ __('e.g. CA1 2AB') }}" style="text-transform:uppercase"></label>
                  <label class="field"><span>{{ __('Deliver at') }}</span><select name="dtime" data-dtime><option value="">{{ __('Choose a time…') }}</option>@foreach (reset($dDays) ?: [] as $s)<option>{{ $s }}</option>@endforeach</select></label>
                </div>
                <p class="muted" data-zone-msg style="margin:-4px 0 10px;font-size:13.5px"></p>
                <label class="field" data-book-pick="delivery" hidden><span>{{ __('Your addresses') }}</span><select><option value="">{{ __('Choose a saved address…') }}</option></select></label>
                <label class="field"><span>{{ __('Address') }}</span><input name="address" maxlength="200" autocomplete="street-address" placeholder="{{ __('House number, street, town') }}"></label>
              </div>
              <div data-collect-fields @if ($modes[0] !== 'collection') hidden @endif>
                @if (count($cDays) > 1)<label class="field"><span>{{ __('Collection day') }}</span><select name="cdate" data-cdate data-days="{{ json_encode($cDays) }}">@foreach ($cDays as $dt => $x)<option value="{{ $dt }}">{{ $dayLabel($dt) }}</option>@endforeach</select></label>@else<input type="hidden" name="cdate" value="{{ array_key_first($cDays) }}">@endif
                <label class="field"><span>{{ __('Collect at') }}</span><select name="ctime" data-ctime><option value="">{{ __('Choose a time…') }}</option>@foreach (reset($cDays) ?: [] as $s)<option>{{ $s }}</option>@endforeach</select></label>
                @if (count($cDays) === 1 && array_key_first($cDays) !== $r->wallNow()->format('Y-m-d'))<p class="muted" style="margin:-4px 0 10px;font-size:13.5px">{{ __('For :v1.', ['v1' => ($dayLabel(array_key_first($cDays)))]) }}</p>@endif
              </div>
              <div data-post-fields @if ($modes[0] !== 'post') hidden @endif>
                @if ($shopModel?->post_note)<p class="muted" style="margin:-2px 0 10px;font-size:13.5px">{{ $shopModel->post_note }}</p>@endif
                <div class="chips multi-pick" data-multi-wrap hidden role="radiogroup" aria-label="{{ __('Where it goes') }}">
                  <label class="chip"><input type="radio" name="multi_pick" value="0" checked data-multi> {{ __('Send everything to one address') }}</label>
                  <label class="chip"><input type="radio" name="multi_pick" value="1" data-multi> {{ __('Send to different addresses') }}</label>
                </div>
                <div data-drops hidden></div>
                <div data-single-addr>
                <label class="field" data-book-pick="post" hidden><span>{{ __('Your addresses') }}</span><select><option value="">{{ __('Choose a saved address…') }}</option></select></label>
                @php
                  // Filled in for a signed-in customer: their usual address, or what's on their account.
                  $pf = ($me ?? null) ? (($ua = $me->addresses()->first()) ? $ua->forCheckout() : null) : null;
                  if (! $pf && ($me ?? null)) { $pf = (new \App\Models\GuestAddress(['name' => $me->name, 'address' => (string) $me->address, 'town' => (string) $me->town, 'postcode' => (string) $me->postcode]))->forCheckout(); }
                @endphp
                <div class="grid-2">
                  <label class="field"><span>{{ __('First name') }}</span><input name="post_first" maxlength="60" autocomplete="given-name" value="{{ $pf['first'] ?? '' }}"></label>
                  <label class="field"><span>{{ __('Surname') }}</span><input name="post_last" maxlength="60" autocomplete="family-name" value="{{ $pf['last'] ?? '' }}"></label>
                </div>
                <label class="field"><span>{{ __('House number or name') }}</span><input name="post_line1" maxlength="100" autocomplete="address-line1" placeholder="{{ __('e.g. 22 or Rose Cottage') }}" value="{{ $pf['line1'] ?? '' }}"></label>
                <label class="field"><span>{{ __('Street') }}</span><input name="post_line2" maxlength="100" autocomplete="address-line2" placeholder="{{ __('e.g. Mill Lane') }}" value="{{ $pf['line2'] ?? '' }}"></label>
                <div class="grid-2">
                  <label class="field"><span>{{ __('Town or city') }}</span><input name="post_town" maxlength="80" autocomplete="address-level2" value="{{ $pf['town'] ?? '' }}"></label>
                  <label class="field"><span>{{ __('County') }} <small>{{ __('(optional)') }}</small></span><input name="post_county" maxlength="60" autocomplete="address-level1" value="{{ $pf['county'] ?? '' }}"></label>
                </div>
                <div class="grid-2">
                  <label class="field"><span>{{ __('Postcode') }}</span><input name="post_postcode" maxlength="12" autocomplete="postal-code" style="text-transform:uppercase" data-post-pc value="{{ $pf['postcode'] ?? '' }}"></label><span></span>
                </div>
                <div data-ship-single></div>
                </div>
              </div>
              @if ($me ?? null)<label class="check" data-book-save hidden style="margin:-4px 0 12px;font-size:14px"><input type="checkbox" name="save_addresses" value="1" checked> {{ __('Save new addresses to my address book') }}</label>@endif
              <div class="basket-total" data-fee-row hidden><span>{{ __('Delivery') }}</span><b data-fee></b></div>
              <div class="codes" data-codes>
                <div class="codes-row"><input data-code-in maxlength="40" placeholder="{{ __('Gift voucher or discount code') }}" aria-label="{{ __('Gift voucher or discount code') }}" autocomplete="off" spellcheck="false"><button type="button" class="btn btn-ghost btn-sm" data-code-apply>{{ __('Apply') }}</button></div>
                @if ($r->allows('loyalty'))<div class="codes-row"><input data-card-in maxlength="40" placeholder="{{ app(\App\Services\Loyalty::class)->scheme($r)['name'] }} number (optional)" aria-label="{{ __('Loyalty card number') }}" autocomplete="off" spellcheck="false"><button type="button" class="btn btn-ghost btn-sm" data-card-apply>{{ __('Add') }}</button></div>@endif
                <p class="err" data-code-err hidden></p>
                <div class="codes-tags" data-code-tags></div>
                <label class="check" data-points hidden><input type="checkbox" data-use-points> <span data-points-label></span></label>
              </div>
              <div data-adjust></div>
              <div class="basket-total"><span>{{ __('Total:v1', ['v1' => ($r->vatRegistered() && in_array($r->setting('tax_display'), ['ex', 'both'], true) ? ' (including ' . \App\Support\Region::of($r)['tax'] . ')' : '')]) }}</span><b data-grand></b></div>
              <p class="err" data-step1-err hidden></p>
              <div class="row" style="gap:8px"><button type="button" class="btn btn-ghost" data-close>{{ __('Keep browsing') }}</button><button type="button" class="btn btn-primary btn-lg" style="flex:1" data-step-next>{{ __('Continue') }}</button></div>
            </div>
            <div data-step2 hidden>
              @if ($modern)<div class="bm-progress" aria-hidden="true"><i class="on"></i><i class="on"></i><i class="on"></i></div><p class="bm-big om-step">{{ __('Your details.') }} <span>{{ __('Who’s ordering, and the billing address.') }}</span></p>@endif
              <h2>{{ __('Your details') }}</h2>
              <div class="grid-2">
                <label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="120" autocomplete="name" value="{{ ($me ?? null)?->name }}"></label>
                <label class="field"><span>{{ __('Mobile') }}</span><input name="phone" type="tel" maxlength="40" autocomplete="tel" value="{{ ($me ?? null)?->phone }}"></label>
              </div>
              <label class="field"><span>{{ __('Email') }} <small>{{ __('(for your receipt)') }}</small></span><input name="email" type="email" maxlength="190" autocomplete="email" value="{{ ($me ?? null)?->email }}"></label>
              @if (($accounts ?? false) && ! ($me ?? null))<p class="muted" style="font-size:13px;margin:-6px 0 10px"><a href="{{ route('public.account.login', $r) }}">{{ __('Sign in') }}</a> {{ __('to fill this in for you, see your orders and order again.') }}</p>@endif
              @if (($accounts ?? false) && ! ($me ?? null))
                <div class="acct-box">
                  <label class="check"><input type="checkbox" name="create_account" value="1" data-make-account> {{ __('Create an account: save your addresses, see your orders and check out faster next time') }}</label>
                  <div data-account-fields hidden>
                    <label class="field" style="margin:8px 0 4px"><span>{{ __('Choose a password') }}</span><input type="password" name="account_password" autocomplete="new-password" minlength="8" maxlength="200"></label>
                    <small class="muted">{{ __('At least 8 characters, with letters and numbers. We’ll email you a link to confirm your email and open your account.') }}</small>
                    <label class="check" style="margin-top:8px"><input type="checkbox" name="marketing" value="1"> {{ __('Send me news and offers') }}</label>
                  </div>
                </div>
              @endif
              <div data-billing hidden>
                <h3 style="margin:14px 0 6px;font-size:16px">{{ __('Billing address') }}</h3>
                <label class="check" data-bill-same-wrap><input type="checkbox" name="bill_same" value="1" checked data-bill-same> {{ __('Same as the delivery address') }}</label>
                <div data-bill-fields hidden>
                  <div class="grid-2">
                    <label class="field"><span>{{ __('First name') }}</span><input name="bill_first" maxlength="60" autocomplete="billing given-name"></label>
                    <label class="field"><span>{{ __('Surname') }}</span><input name="bill_last" maxlength="60" autocomplete="billing family-name"></label>
                  </div>
                  <label class="field"><span>{{ __('House number or name') }}</span><input name="bill_line1" maxlength="100" autocomplete="billing address-line1" placeholder="{{ __('e.g. 22 or Rose Cottage') }}"></label>
                  <label class="field"><span>{{ __('Street') }}</span><input name="bill_line2" maxlength="100" autocomplete="billing address-line2" placeholder="{{ __('e.g. Mill Lane') }}"></label>
                  <div class="grid-2">
                    <label class="field"><span>{{ __('Town or city') }}</span><input name="bill_town" maxlength="80" autocomplete="billing address-level2"></label>
                    <label class="field"><span>{{ __('County') }} <small>{{ __('(optional)') }}</small></span><input name="bill_county" maxlength="60" autocomplete="billing address-level1"></label>
                  </div>
                  <div class="grid-2"><label class="field"><span>{{ __('Postcode') }}</span><input name="bill_postcode" maxlength="12" autocomplete="billing postal-code" style="text-transform:uppercase"></label><span></span></div>
                </div>
              </div>
            @else
              <div class="basket-total"><span>{{ __('Total') }}</span><b data-sum></b></div>
              <label class="field"><span>{{ __('Your name') }} <small>{{ __('(optional)') }}</small></span><input name="name" maxlength="120" autocomplete="given-name"></label>
            @endif
            <label class="field"><span>{{ __('Anything else?') }} <small>{{ __('(optional)') }}</small></span><input name="notes" maxlength="500"></label>
            @if ($pay !== 'later' && $r->takesTips())
              <div data-tipbox>
                <p class="lbl" style="margin-top:6px">{{ __('Add a tip for the team?') }} <small class="muted">{{ __('(card payments only)') }}</small></p>
                <div class="tipgrid"><label class="tipopt"><input type="radio" name="tip_pick" value="0" checked><span>{{ __('No tip') }}</span></label>@foreach ($r->tipList('tips_presets') ?: [10, 12.5, 15] as $pc)<label class="tipopt"><input type="radio" name="tip_pick" value="{{ $pc }}"><span>{{ rtrim(rtrim(number_format($pc, 2), '0'), '.') }}%<small data-tipamt="{{ $pc }}"></small></span></label>@endforeach</div>
              </div>
            @endif
            @php $cardOk = $r->takesOrderPayments() && $type !== 'room'; @endphp
            <div class="pay-box" data-pay-box data-card-ok="{{ $cardOk ? 1 : 0 }}" data-pay-mode="{{ $pay }}">
              @if ($twoStep)<p class="lbl" style="margin:8px 0 6px">{{ __('Payment') }}</p>@endif
              @if ($pay === 'either' || ($cardOk && in_array('post', $modes ?? [], true)))
                <div class="seg" style="margin-bottom:8px"><label data-pay-online><input type="radio" name="pay" value="online" @checked($pay !== 'later')> {{ __('Pay now by card') }}</label><label data-pay-later><input type="radio" name="pay" value="later" @checked($pay === 'later')> {{ __('Pay :v1', ['v1' => ($type === 'table' ? 'at the end' : 'when you collect')]) }}</label></div>
              @else
                <input type="hidden" name="pay" value="{{ $pay === 'online' ? 'online' : 'later' }}">
              @endif
              <p class="muted" data-pay-note style="font-size:13.5px;margin:0 0 12px"></p>
            </div>
            <p class="err" data-err hidden></p>
            <div class="row" style="gap:8px">@if ($twoStep)<button type="button" class="btn btn-ghost" data-step-back>{{ __('← Back') }}</button>@else<button type="button" class="btn btn-ghost" data-close>{{ __('Keep browsing') }}</button>@endif<button class="btn btn-primary btn-lg" style="flex:1" data-submit>{{ $type === 'room' ? __('Order to my room') : ($pay === 'later' ? __('Send order') : __('Pay and send order')) }}</button></div>
            </div>
          </form>
        </dialog>
      @endif
      @if ($type !== 'table' && $type !== 'room' && $r->showsVouchers())
        <a class="order-voucher" href="{{ route('public.vouchers', $r) }}" @if ($embed) target="_blank" rel="noopener" @endif>@include('partials.icon', ['name' => 'gift']) <span><b>{{ __('Buy a gift voucher') }}</b><small>{{ __('Send one by email, or straight to you to give.') }}</small></span><i aria-hidden="true">→</i></a>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Ordering by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
@if ($wide)
  </div>
</div>
@elseif ($modern)
    </div>
  </div>
</div>
@else
</div>
@endif
@if ($embed)<style>body { background: transparent; } .bookpage { padding-top: 0; min-height: 0; }
/* Inside a website that floats the basket at the bottom of the screen: no bar here, and pop-ups open where the guest is looking. */
html.bs-float .basket-bar { display: none !important; }
@if ($fromSite)/* Inside a BookSuite website template: the site's own footer has the address and links. */
.legal-links, .powered, .lang-pick, [data-lang-pick] { display: none !important; }@endif
html.bs-float dialog[open] { position: fixed; top: calc(var(--bs-vt, 0px) + 12px) !important; bottom: auto !important; margin: 0 auto !important; max-height: calc(var(--bs-vh, 100vh) - 24px) !important; overflow: auto; }
</style>
<script>(function () {
  if (window.parent === window) { return; }
  var last = 0, root = document.documentElement;
  function post(m) { window.parent.postMessage(m, '*'); }
  // The height of the page itself (not the window, which is as tall as the frame), so the frame fits it without growing.
  function h() { var w = document.querySelector('.omw, .bookpage'); var n = w ? Math.ceil(w.getBoundingClientRect().bottom + window.scrollY) : document.body.offsetHeight; if (Math.abs(n - last) > 2) { last = n; post({ booksuite: 'height', h: n }); } }
  addEventListener('load', h); new ResizeObserver(h).observe(document.querySelector('.omw, .bookpage') || document.body);
  // The basket: tell the website what's in it, so it can show it floating at the bottom of the screen.
  function basket() {
    var bar = document.querySelector('[data-bar]'), btn = bar && bar.querySelector('button');
    if (!bar) { return; }
    var cs = btn ? getComputedStyle(btn) : null;
    post({ booksuite: 'basket', show: !bar.hidden, text: btn ? btn.textContent.replace(/\s+/g, ' ').trim() : '', bg: cs ? cs.backgroundColor : '', color: cs ? cs.color : '', radius: cs ? cs.borderRadius : '', font: cs ? cs.fontFamily : '' });
  }
  addEventListener('message', function (e) {
    if (e.source !== window.parent || !e.data) { return; }
    if (e.data.booksuite === 'float') { root.classList.add('bs-float'); basket(); h(); }
    if (e.data.booksuite === 'view') { root.style.setProperty('--bs-vt', Math.max(0, e.data.top) + 'px'); root.style.setProperty('--bs-vh', e.data.h + 'px'); }
    if (e.data.booksuite === 'openBasket') { var b = document.querySelector('[data-open-basket]'); if (b) { b.click(); } }
  });
  var bar = document.querySelector('[data-bar]');
  if (bar) { new MutationObserver(basket).observe(bar, { attributes: true, childList: true, subtree: true, characterData: true }); }
  post({ booksuite: 'ready' });
})();</script>@endif
@if ($open)<script src="{{ asset('assets/category-tabs.js') }}?v={{ @filemtime(public_path('assets/category-tabs.js')) }}"></script><script src="{{ asset('assets/order.js') }}?v={{ @filemtime(public_path('assets/order.js')) }}"></script>@endif
@endsection
