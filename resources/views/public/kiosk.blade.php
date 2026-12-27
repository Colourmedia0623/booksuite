<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<meta name="robots" content="noindex">
<meta name="bs-money" content="{{ json_encode(\App\Support\Region::js()) }}">
<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="manifest" href="{{ route('public.kiosk.manifest', $token) }}">
<link rel="apple-touch-icon" href="{{ asset('icons/app-192.png') }}">
<link rel="stylesheet" href="{{ asset('assets/kiosk.css') }}?v={{ @filemtime(public_path('assets/kiosk.css')) }}">
<title>{{ __('Order here · :v1', ['v1' => ($r->name)]) }}</title>
<style>:root { {!! $r->widgetVars() !!} }</style>
</head>
<body>
<div class="k" data-kiosk data-post="{{ route('public.kiosk.place', $token) }}" data-sync="{{ route('public.kiosk.sync', $token) }}" data-pay="{{ $pay }}" data-dine="{{ $dine }}" data-idle="{{ $idle }}">
  <div class="k-offline" data-koff hidden>{{ __('The internet is down just now. You can still order here and pay at the counter.') }}</div>
  {{-- Welcome --}}
  <section class="k-screen k-attract on" data-screen="attract" @if ($photo) style="background-image:url('{{ $photo }}')" @endif>
    <div class="k-attract-in">
      @if ($logo)<img class="k-logo-big" src="{{ $logo }}" alt="">@endif
      <h1>{{ $r->name }}</h1>
      @if ($open)
        <button type="button" class="k-btn k-btn-xl" data-start>{{ __('Tap to order') }}</button>
        <p class="k-hint">{{ __('Order and pay here, then collect from the counter') }}</p>
      @else
        <p class="k-closed">{{ __('Ordering here is closed just now. Please order at the counter.') }}</p>
      @endif
    </div>
  </section>

  @if ($open)
  {{-- Eat in or take away --}}
  <section class="k-screen k-dine" data-screen="dine">
    <h2>{{ __('Where will you be eating?') }}</h2>
    <div class="k-dine-pick">
      <button type="button" data-dine-pick="eatin"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 3v8a2 2 0 0 0 2 2h0a2 2 0 0 0 2-2V3M6 3v18M18 3c-2 0-3 2-3 6s1 5 3 5v7"/></svg><b>{{ __('Eat in') }}</b></button>
      <button type="button" data-dine-pick="takeaway"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8h14l-1.2 12.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8zM9 8V6a3 3 0 0 1 6 0v2"/></svg><b>{{ __('Take away') }}</b></button>
    </div>
    <button type="button" class="k-link" data-reset>{{ __('Start again') }}</button>
  </section>

  {{-- Menu --}}
  <section class="k-screen k-menu" data-screen="menu">
    <header class="k-top">
      <div class="k-brand">@if ($logo)<img src="{{ $logo }}" alt="">@endif<b>{{ $r->name }}</b></div>
      <span class="k-dine-tag" data-dine-tag></span>
      <button type="button" class="k-btn k-btn-ghost" data-reset>{{ __('Start again') }}</button>
    </header>
    <nav class="k-rail" data-rail></nav>
    <main class="k-items" data-items></main>
    <aside class="k-basket">
      <h2>{{ __('Your order') }}</h2>
      <div class="k-lines" data-lines></div>
      <div class="k-total"><span>{{ __('Total') }}</span><b data-total>{{ \App\Support\Region::money(0) }}</b></div>
      <button type="button" class="k-btn k-btn-lg k-block" data-checkout disabled>{{ __('Checkout') }}</button>
    </aside>
    <button type="button" class="k-mbar" data-mbar hidden><span data-mcount></span><b>{{ __('View order ·') }} <span data-mtotal></span></b></button>
  </section>

  {{-- Finished --}}
  <section class="k-screen k-done" data-screen="done">
    <div class="k-done-in">
      <p class="k-done-k">{{ __('Thank you') }}<span data-done-name></span></p>
      <p class="k-done-l">{{ __('Your order number') }}</p>
      <div class="k-num" data-done-num></div>
      <p class="k-done-msg" data-done-msg></p>
      <div class="k-done-items" data-done-items hidden></div>
      <button type="button" class="k-btn k-btn-lg" data-reset>{{ __('Done') }}</button>
      <p class="k-hint" data-done-count></p>
    </div>
  </section>

  {{-- Dish --}}
  <div class="k-sheet" data-dish hidden>
    <div class="k-sheet-in">
      <button type="button" class="k-x" data-dish-close aria-label="{{ __('Close') }}">×</button>
      <div class="k-dish-img" data-dish-img></div>
      <div class="k-dish-body">
        <h2 data-dish-name></h2>
        <div class="k-tags" data-dish-diet></div>
        <p data-dish-desc></p>
        <p class="k-allergens" data-dish-all></p>
        <div data-dish-opts></div>
        <p class="k-err" data-dish-err hidden></p>
      </div>
      <div class="k-dish-foot">
        <div class="k-qty"><button type="button" data-q="-1" aria-label="{{ __('One fewer') }}">−</button><span data-dish-qty>1</span><button type="button" data-q="1" aria-label="{{ __('One more') }}">+</button></div>
        <button type="button" class="k-btn k-btn-lg" data-dish-add></button>
      </div>
    </div>
  </div>

  {{-- Checkout --}}
  <div class="k-sheet" data-check hidden>
    <form class="k-sheet-in k-check" data-check-form autocomplete="off">
      <button type="button" class="k-x" data-check-close aria-label="{{ __('Close') }}">×</button>
      <h2>{{ __('Nearly there') }}</h2>
      <div class="k-check-sum"><span data-check-count></span><b data-check-total></b></div>
      <label class="k-field"><span>{{ __('Your first name') }} <small>{{ __('We’ll call it when your order’s ready') }}</small></span><input name="name" maxlength="60" required autocapitalize="words" spellcheck="false"></label>
      <label class="k-field"><span>{{ __('Mobile') }} <small>{{ __('Optional: we’ll text you when it’s ready') }}</small></span><input name="phone" type="tel" inputmode="tel" maxlength="40"></label>
      <label class="k-field"><span>{{ __('Anything we should know?') }} <small>{{ __('Optional, e.g. allergies') }}</small></span><input name="notes" maxlength="300"></label>
      <p class="k-err" data-check-err hidden></p>
      <div class="k-pay">
        @if ($pay !== 'counter')<button type="submit" class="k-btn k-btn-lg" data-pay-btn="card">{{ __('Pay by card here') }}</button>@endif
        @if ($pay !== 'card')<button type="submit" class="k-btn k-btn-lg {{ $pay === 'either' ? 'k-btn-ghost' : '' }}" data-pay-btn="counter">{{ $pay === 'either' ? __('Pay at the counter') : __('Send order, pay at the counter') }}</button>@endif
      </div>
    </form>
  </div>

  {{-- Still there? --}}
  {{-- Staff: five taps in the top corner --}}
  <div class="k-sheet" data-staff-box hidden>
    <div class="k-sheet-in k-staff">
      <h2>{{ __('Staff') }}</h2>
      <p data-staff-sum></p>
      <div data-staff-list></div>
      <div class="k-staff-acts"><button type="button" class="k-btn" data-staff-fs>{{ __('Full screen on or off') }}</button> <button type="button" class="k-btn k-btn-ghost" data-staff-close>{{ __('Close') }}</button></div>
    </div>
  </div>
  <div class="k-sheet" data-idle-box hidden>
    <div class="k-sheet-in k-idle">
      <h2>{{ __('Are you still there?') }}</h2>
      <p>{{ __('We’ll start again in') }} <b data-idle-n>15</b> {{ __('seconds.') }}</p>
      <button type="button" class="k-btn k-btn-lg" data-idle-stay>{{ __('I’m still here') }}</button>
    </div>
  </div>
  @endif
  <button type="button" class="k-corner" data-fs aria-label="{{ __('Full screen') }}"></button>
</div>
<script type="application/json" id="k-menus">@php echo json_encode($menus, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); @endphp</script>
<script src="{{ asset('assets/kiosk.js') }}?v={{ @filemtime(public_path('assets/kiosk.js')) }}"></script>
</body>
</html>
