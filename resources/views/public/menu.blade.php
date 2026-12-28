@extends('layouts.bare')
@section('title', 'Menu · ' . $r->name)
@push('head')<meta name="description" content="Menu at {{ $r->name }}{{ $r->town ? ', ' . $r->town : '' }}, with vegan, vegetarian and gluten-free dishes marked and allergen information."><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@if (! empty($preview))
  <div style="background:#fff4dc;color:#5c4100;padding:14px 18px;font-size:14px;line-height:1.5">
    <div style="max-width:760px;margin:0 auto"><b>{{ __('This menu is hidden. Guests can’t see it yet.') }}</b> {{ __('You’re seeing it because you’re signed in to this business.') }}
      {{ __('To show it: go to Menu, open the menu, check the dishes and prices, then switch on Show to guests and save.') }}
      <a href="{{ route('app.menu', $r) }}" style="color:inherit;font-weight:700;white-space:nowrap">{{ __('Go to Menu') }} →</a></div>
  </div>
@endif
@php
  use App\Models\MenuItem;
  $usedDiet = $menus->flatMap(fn ($m) => $m->sections->flatMap(fn ($s) => $s->items->flatMap(fn ($i) => $i->dietary ?? [])))->unique()->values();
  // The shop's look by default: the venue's photo filling the left, the menu on the right. A venue can pick the plain card instead.
  // Across the page (the default): three columns of dishes. Or the photo beside the menu, or the plain card.
  $wide = ! in_array($r->setting('menu_layout'), ['modern', 'classic'], true);
  $modern = $r->setting('menu_layout') === 'modern';
  if ($modern || $wide) {
    $D = \App\Support\DesignKit::resolve($r, 'booking'); $ds = $D['style'];
    $vars = '--bp-bg:' . $ds['bg'] . ';--bp-panel:' . $ds['panel'] . ';--bp-radius:' . $ds['radius'] . 'px;--bp-head:' . $ds['headFont'] . ';--bp-body:' . $ds['bodyFont'] . ';--brand:' . $ds['accent'] . ';--brand-soft:' . $ds['accent'] . '1f;--brand-ink:' . $ds['accentInk'] . ';--w-text:' . $ds['ink'] . ';';
  }
@endphp
@if ($wide)
<style>
.omw { --ink: #1f2420; background: var(--bp-bg, #f7f4f0); color: var(--ink); min-height: 100vh; font-family: var(--bp-body); }
.omw-top { display: flex; align-items: center; justify-content: space-between; gap: 16px; width: min(1180px, 100% - 40px); margin: 0 auto; padding: 22px 0; }
.omw-top img { max-height: 52px; width: auto; }
.omw-top .sh-name { font-family: var(--bp-head); font-size: 22px; font-weight: 700; }
.omw-wrap { width: min(1180px, 100% - 40px); margin: 0 auto; padding: 30px 0 60px; }
.omw-kick { text-transform: uppercase; letter-spacing: .16em; font-size: 13px; font-weight: 600; color: #6a6d66; margin: 0 0 10px; }
.omw h1 { font-family: var(--bp-head); font-weight: 400; font-size: clamp(34px, 4.6vw, 52px); margin: 0 0 6px; letter-spacing: -.01em; }
.omw-lead { color: #6a6d66; margin: 0 0 26px; }
.omw .menucard { background: transparent; box-shadow: none; border: 0; max-width: none; padding: 0; margin: 0; }
.omw .menucard > .bookcard-head { display: none; }
.omw .bookcard-body { padding: 0; }
.omw .pm-sec { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); column-gap: 44px; margin-top: 40px; }
.omw .pm-sec > :not(.pm-item) { grid-column: 1 / -1; }
.omw .pm-sec > h2 { font-family: var(--bp-head); font-weight: 400; font-size: 30px; margin: 0 0 6px; }
.omw .pm-item { padding: 20px 0 18px; border-bottom: 1px solid rgba(0, 0, 0, .1); flex-direction: row-reverse; align-items: flex-start; background: transparent; }
.omw .pm-item img { width: 72px; height: 72px; border-radius: 6px; }
.omw .pm-top h3 { font-family: var(--bp-head); font-weight: 500; font-size: 19px; }
.omw .pm-price { font-weight: 700; white-space: nowrap; }
.omw .pm-body p { color: #5d6159; font-size: 15px; line-height: 1.55; }
.omw .pm-tabs { justify-content: flex-start; }
.omw .pm-legal { margin-top: 40px; }
.omw .row:has(.pm-book) { justify-content: flex-start !important; }
</style>
<div class="omw" style="{{ $vars }}">
  <header class="omw-top"><a href="{{ $r->mainPublicUrl() ?: $r->publicUrl() }}" style="text-decoration:none;color:inherit">@if ($D['logo'])<img src="{{ $D['logo'] }}" alt="{{ $r->name }}">@else<span class="sh-name">{{ $r->name }}</span>@endif</a>@if ($r->takesTables())<a class="btn btn-primary" href="{{ $r->publicUrl() }}">{{ __('Book a table') }}</a>@endif</header>
  <div class="omw-wrap">
    <p class="omw-kick">{{ $r->name }}</p>
    <h1>{{ __('Our menu') }}</h1>
    <p class="omw-lead">{{ __('Vegan, vegetarian and gluten-free marked, with every allergen.') }}</p>
@elseif ($modern)
<div class="bm bm-full om" style="{{ $vars }}">
  <div class="bm-split">
    <div class="sh-hero bm-hero">@include('public.partials.hero-media', ['fallback' => $D['photo'], 'prefix' => 'menu_'])</div>
    <div class="bm-side">
      <div class="om-brand">@if ($D['logo'])<img src="{{ $D['logo'] }}" alt="{{ $r->name }}" class="bm-logo">@else<span class="sh-name">{{ $r->name }}</span>@endif</div>
      <h1 class="bm-big">{{ __('Our menu.') }} <span>{{ __('Vegan, vegetarian and gluten-free marked, with every allergen.') }}</span></h1>
@else
<div class="bookpage">
@endif
  <div class="bookcard menucard {{ $modern ? 'om-card' : '' }}" data-menu>
    <div class="bookcard-head">
      <h1>{{ $r->name }}</h1>
      <p>{{ __('Menu') }}</p>
    </div>
    <div class="bookcard-body">
      @if ($menus->count() > 1)
        <div class="pm-tabs" role="tablist">@foreach ($menus as $m)<button type="button" role="tab" data-tab="{{ $m->id }}" class="{{ $loop->first ? 'on' : '' }}"><!--keep-->{{ $m->name }}<!--/keep--></button>@endforeach</div>
      @endif
      <div class="pm-filters">
        @foreach ($usedDiet->intersect(['vegan', 'vegetarian', 'gluten_free', 'dairy_free']) as $dk)
          <label class="pm-chip"><input type="checkbox" data-diet="{{ $dk }}"> {{ __(':v1 only', ['v1' => (MenuItem::DIETARY[$dk][1])]) }}</label>
        @endforeach
        <label class="pm-chip pm-select"><span>{{ __('Avoid') }}</span>
          <select data-avoid aria-label="{{ __('Hide dishes containing an allergen') }}"><option value="">{{ __('an allergen…') }}</option>@foreach (MenuItem::ALLERGENS as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></label>
      </div>
      @foreach ($menus as $m)
        <div class="pm-menu" id="menu-{{ $m->id }}" data-menu-id="{{ $m->id }}" @unless ($loop->first) hidden @endunless>
          @if ($m->is_set)<p class="pm-set"><b>{{ $m->setPrice() ? $m->setPrice() : __('Set menu') }}</b> {{ __('· choose one dish from each course') }}</p>@endif
          @if ($m->note)<p class="muted"><!--keep-->{{ $m->note }}<!--/keep--></p>@endif
          @foreach ($m->sections as $sec)
            @continue($sec->items->isEmpty())
            <section class="pm-sec">
              @if ($sec->photoUrl())<img class="pm-secpic" src="{{ $sec->photoUrl() }}" alt="{{ $sec->name }}" loading="lazy">@endif
              <h2><!--keep-->{{ $sec->name }}<!--/keep--></h2>
              @if ($sec->note)<p class="muted pm-note"><!--keep-->{{ $sec->note }}<!--/keep--></p>@endif
              @foreach ($sec->items as $it)
                <article class="pm-item {{ $it->available ? '' : 'soldout' }}" data-dietary="{{ implode(' ', $it->dietary ?? []) }}" data-allergens="{{ implode(' ', $it->allergens ?? []) }}">
                  @if ($it->photoUrl())<img src="{{ $it->photoUrl() }}" alt="{{ $it->name }}" loading="lazy">@endif
                  <div class="pm-body">
                    <div class="pm-top"><h3><!--keep-->{{ $it->name }}<!--/keep--></h3><span class="pm-price">{{ $m->is_set ? ($it->price_pence ? '+' . $it->price() : '') : $it->shownPrice($r) }}</span></div>
                    <div class="pm-tags">
                      @foreach ($it->dietary ?? [] as $dk)<span class="diet" title="{{ __(MenuItem::DIETARY[$dk][1] ?? $dk) }}">{{ MenuItem::DIETARY[$dk][0] ?? $dk }}</span>@endforeach
                      @unless ($it->available)<span class="pm-out">{{ __('Sold out today') }}</span>@endunless
                    </div>
                    @if ($it->description)<p><!--keep-->{{ $it->description }}<!--/keep--></p>@endif
                    @if ($it->options)
                      @foreach ($it->options as $g)
                        @php $optText = collect($g['choices'])->map(fn ($c) => $c['name'] . ($c['price_pence'] ? ' (+' . \App\Models\Booking::money($c['price_pence']) . ')' : ''))->implode(', '); @endphp
                        {{-- A long list (filling a hamper) folds away; a short one reads inline. --}}
                        @if (count($g['choices']) > 6)
                          <details class="pm-opts pm-optlist"><summary><!--keep-->{{ $g['name'] }}<!--/keep-->@if ($g['max']) {{ __(': choose up to :v1', ['v1' => ($g['max'])]) }}@endif <small>{{ __('(:v1 to choose from)', ['v1' => (count($g['choices']))]) }}</small></summary><ul>@foreach ($g['choices'] as $c)<li><span><!--keep-->{{ $c['name'] }}<!--/keep--></span>@if ($c['price_pence'])<span>+{{ \App\Models\Booking::money($c['price_pence']) }}</span>@endif</li>@endforeach</ul></details>
                        @else
                          <p class="pm-opts"><!--keep-->{{ $g['name'] }}<!--/keep-->: <!--keep-->{{ $optText }}<!--/keep--></p>
                        @endif
                      @endforeach
                    @endif
                    <details class="pm-allergens"><summary>{{ __('Allergens:v1', ['v1' => ($it->kcal ? ' · ' . $it->kcal . ' kcal' : '')]) }}</summary>
                      <p>{{ $it->allergens ? __('Contains :v1.', ['v1' => collect($it->allergens)->map(fn ($a) => mb_strtolower(__(MenuItem::ALLERGENS[$a] ?? $a)))->implode(', ')]) : __('None of the 14 main allergens are listed for this dish.') }}</p></details>
                  </div>
                </article>
              @endforeach
            </section>
          @endforeach
        </div>
      @endforeach
      <p class="pm-empty muted" hidden>{{ __('No dishes match. Clear the filters to see everything.') }}</p>
      <div class="pm-legal">
        <p><b>{{ __('Allergies:') }}</b> {{ $r->setting('allergy_statement') ?: __('please tell us about any allergies or intolerances before you order. Our dishes are made in a kitchen that handles all 14 major allergens, and recipes can change, so we can’t promise any dish is completely free of them.') }}</p>
        @if ($r->accessList() || $r->setting('access_notes'))<p><b>{{ __('Access:') }}</b> {{ implode(', ', $r->accessList()) }}{{ $r->accessList() && $r->setting('access_notes') ? '. ' : '' }}{{ $r->setting('access_notes') }}</p>@endif
        <p class="pm-key">@foreach ($usedDiet as $dk)<span><span class="diet">{{ MenuItem::DIETARY[$dk][0] }}</span> {{ __(MenuItem::DIETARY[$dk][1]) }}</span>@endforeach</p>
      </div>
      <div class="row" style="justify-content:center;gap:10px;flex-wrap:wrap;margin-top:10px">
        @if ($r->takesTables())<a class="btn btn-primary btn-lg pm-book" href="{{ $r->publicUrl() }}">{{ __('Book a table') }}</a>@elseif ($r->mainPublicUrl())<a class="btn btn-primary btn-lg pm-book" href="{{ $r->mainPublicUrl() }}">{{ $r->allows('ordering') ? __('Order online') : __('Book now') }}</a>@endif
        @if ($r->ordersOpen('collection'))<a class="btn btn-ghost btn-lg" href="{{ route('public.order', $r) }}">{{ __('Order for collection') }}</a>@endif
        @foreach ($shops ?? [] as $label => $url)<a class="btn btn-ghost btn-lg" href="{{ $url }}">{{ $label }}</a>@endforeach
        @if ($r->showsVouchers())<a class="btn btn-ghost btn-lg" href="{{ route('public.vouchers', $r) }}">{{ __('Gift vouchers') }}</a>@endif
        @if ($r->phone)<a class="btn btn-ghost btn-lg" href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ __('Call :v1', ['v1' => ($r->phone)]) }}</a>@endif
      </div>
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Menu by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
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
<script src="{{ asset('assets/category-tabs.js') }}?v={{ @filemtime(public_path('assets/category-tabs.js')) }}"></script>
<script>
(function () {
  var root = document.querySelector('[data-menu]');
  var tabs = root.querySelectorAll('[data-tab]'), menus = root.querySelectorAll('[data-menu-id]');
  tabs.forEach(function (t) { t.addEventListener('click', function () {
    tabs.forEach(function (x) { x.classList.toggle('on', x === t); });
    menus.forEach(function (m) { m.hidden = m.getAttribute('data-menu-id') !== t.getAttribute('data-tab'); });
    if (window.BSCats) { BSCats.reset(); }
    filter();
  }); });
  var diets = root.querySelectorAll('[data-diet]'), avoid = root.querySelector('[data-avoid]');
  function filter() {
    var need = Array.prototype.filter.call(diets, function (d) { return d.checked; }).map(function (d) { return d.getAttribute('data-diet'); });
    var bad = avoid.value, shown = 0;
    root.querySelectorAll('.pm-menu:not([hidden]) .pm-sec').forEach(function (sec) {
      var any = 0;
      sec.querySelectorAll('.pm-item').forEach(function (it) {
        var d = (it.getAttribute('data-dietary') || '').split(' '), a = (it.getAttribute('data-allergens') || '').split(' ');
        var ok = need.every(function (n) { return d.indexOf(n) > -1 || (n === 'vegetarian' && d.indexOf('vegan') > -1); }) && (!bad || a.indexOf(bad) === -1);
        it.hidden = !ok; if (ok) { any++; }
      });
      sec.hidden = !any || sec.hasAttribute('data-cat-off'); if (!sec.hidden) { shown += any; }
    });
    root.querySelector('.pm-empty').hidden = shown > 0;
  }
  var want = (location.hash.match(/^#menu-(\d+)$/) || [])[1];
  if (want) { var tb = root.querySelector('[data-tab="' + want + '"]'); if (tb) { tb.click(); } }
  diets.forEach(function (d) { d.addEventListener('change', filter); });
  avoid.addEventListener('change', filter);
})();
</script>
@endsection
