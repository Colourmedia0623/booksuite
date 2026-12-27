<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex">
<meta name="bs-money" content="{{ json_encode(\App\Support\Region::js()) }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="theme-color" content="#2b2f27">
<link rel="manifest" href="{{ route('offline.manifest', [$restaurant->slug, 'start' => 'till']) }}">
<link rel="apple-touch-icon" href="{{ asset('icons/app-192.png') }}">
<title>{{ __('Till · :v1', ['v1' => ($restaurant->name)]) }}</title>
<link rel="stylesheet" href="{{ asset('assets/till.css') }}?v={{ @filemtime(public_path('assets/till.css')) }}">
</head>
<body>
<div id="till" data-base="{{ url('/app/' . $restaurant->slug . '/till') }}" data-app="{{ route('app.diary', $restaurant) }}" data-staff-url="{{ route('app.till.staff', $restaurant) }}" data-name="{{ $restaurant->name }}">
  <header class="tbar">
    <b class="tname">{{ $restaurant->name }}</b>
    <nav><button type="button" data-go="quick">{{ __('New sale') }}</button><button type="button" data-go="tables" class="on">{{ __('Tables') }}</button><button type="button" data-go="tabs">{{ __('Tabs') }} <span data-tabn></span></button></nav>
    <button type="button" class="ttill" data-tillname hidden title="{{ __('Change which till this is') }}"></button>
    <span class="tstaff" data-staffname></span>
    <button type="button" class="tlock" data-nosale hidden>{{ __('No sale') }}</button>
    <button type="button" class="tlock" data-lock>{{ __('Lock') }}</button>
    @if ($demo ?? false)
      <span class="tdemo" title="{{ __('Bills you ring up here are cleared after a few hours. Card payments are test-only.') }}">{{ __('Demo till') }}</span>
      <a class="texit" href="{{ rtrim(config('booksuite.site_url', 'https://booksuite.co.uk'), '/') }}/demos">{{ __('Exit demo') }}</a>
    @else
      <a class="texit" href="{{ route('app.diary', $restaurant) }}">{{ __('BookSuite') }}</a>
    @endif
  </header>
  <div class="toff" data-off hidden role="status"></div>

  <section class="tview" data-view="lock">
    <div class="pinbox">
      <h1>{{ $restaurant->name }}</h1>
      <p data-pinmsg>{{ __('Enter your PIN') }}</p>
      <div class="pindots" data-dots><i></i><i></i><i></i><i></i></div>
      <div class="pinpad">@foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $n)<button type="button" data-pin="{{ $n }}">{{ $n }}</button>@endforeach<button type="button" data-pin="clear">{{ __('Clear') }}</button><button type="button" data-pin="0">0</button><button type="button" data-pin="ok">{{ __('OK') }}</button></div>
      @if ($demo ?? false)<p class="pinhelp pindemo">{{ __('This is a demo till. Unlock it with the PIN') }} <b>{{ \App\Support\TillDemo::PIN }}</b>{{ __(', then try a sale: tap New sale or a table, add items, and take payment. Card payments are test-only, and what you ring up is cleared after a few hours.') }}</p>@endif
      @unless ($hasStaff)<p class="pinhelp">{{ __('No staff PINs yet.') }} <a href="{{ route('app.till.staff', $restaurant) }}">{{ __('Set up staff PINs') }}</a> {{ __('first.') }}</p>@endunless
    </div>
  </section>

  <section class="tview" data-view="tables" hidden>
    <div class="tgrid" data-tables></div>
  </section>

  <section class="tview" data-view="tabs" hidden>
    <div class="tgrid" data-tabs></div>
  </section>

  <section class="tview tbill" data-view="bill" hidden>
    <div class="bpane">
      <div class="bhead">
        <button type="button" class="tbtn ghost" data-back>{{ __('← Tables') }}</button>
        <div><b data-blabel></b> <small data-bmeta></small></div>
        <button type="button" class="tbtn ghost" data-act="details">{{ __('Covers / name') }}</button>
      </div>
      <div class="ballergy" data-ballergy hidden></div>
      <div class="bitems" data-bitems></div>
      <div class="btotals" data-btotals></div>
      <div class="bacts">
        <button type="button" class="tbtn send" data-act="send">{{ __('Send') }} <span data-heldn></span></button>
        <button type="button" class="tbtn" data-act="sendcourse">{{ __('Send a course') }}</button>
        <button type="button" class="tbtn" data-act="discount">{{ __('Discount') }}</button>
        <button type="button" class="tbtn ly" data-act="loyalty" hidden>{{ __('Loyalty') }}</button>
        <button type="button" class="tbtn" data-act="service">{{ __('Service') }}</button>
        <button type="button" class="tbtn" data-act="move">{{ __('Move') }}</button>
        <button type="button" class="tbtn" data-act="custom">{{ __('Other item') }}</button>
        <button type="button" class="tbtn" data-act="printbill">{{ __('Print bill') }}</button>
        <button type="button" class="tbtn danger" data-act="voidcheck">{{ __('Cancel bill') }}</button>
        <button type="button" class="tbtn alloc" data-act="totable">{{ __('To a table') }}</button>
        <button type="button" class="tbtn alloc tab" data-act="totab">{{ __('Add to tab') }}</button>
        <button type="button" class="tbtn alloc room" data-act="toroom" hidden>{{ __('To a room') }}</button>
        <button type="button" class="tbtn done" data-act="park">{{ __('Done (keep it open)') }}</button>
        <button type="button" class="tbtn pay" data-act="pay">{{ __('Pay') }}</button>
      </div>
    </div>
    <div class="mpane">
      <div class="mtop">
        <div class="mtabs" data-mtabs></div>
        <input class="tsearch" type="search" data-tsearch placeholder="{{ __('Search or scan a barcode') }}" aria-label="{{ __('Search the menu and products, or scan a barcode') }}" autocomplete="off">
        <button type="button" class="tcam" data-camscan title="{{ __('Scan a barcode with the camera') }}" aria-label="{{ __('Scan a barcode with the camera') }}"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7V5a1 1 0 0 1 1-1h2M17 4h2a1 1 0 0 1 1 1v2M20 17v2a1 1 0 0 1-1 1h-2M7 20H5a1 1 0 0 1-1-1v-2"/><path d="M8 8v8M11 8v8M14 8v8M17 8v8"/></svg></button>
        <label>{{ __('Course') }} <select data-course><option value="">{{ __('Auto') }}</option><option value="1">{{ __('Starters') }}</option><option value="2">{{ __('Mains') }}</option><option value="3">{{ __('Desserts') }}</option><option value="9">{{ __('Drinks') }}</option></select></label>
        <label>{{ __('Seat') }} <select data-seat><option value="">–</option>@for ($i = 1; $i <= 20; $i++)<option>{{ $i }}</option>@endfor</select></label>
      </div>
      <div class="msecs" data-msecs></div>
      <div class="mitems" data-mitems></div>
    </div>
  </section>

  <dialog class="tdlg" data-dlg><form method="dialog" data-dlgform></form></dialog>
  <div class="ttoast" data-toast hidden></div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" integrity="sha384-mZT2gIty7ZDdOGkxfP6joZcYdMW1Jvj9dRlfpTmaJAKKXTqzygtB22k7FLe+KZC1" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="{{ asset('assets/scan.js') }}?v={{ @filemtime(public_path('assets/scan.js')) }}"></script>
<script src="{{ asset('assets/devices.js') }}?v={{ @filemtime(public_path('assets/devices.js')) }}"></script>
<script src="{{ asset('assets/till.js') }}?v={{ @filemtime(public_path('assets/till.js')) }}"></script>
</body>
</html>
