@php
  $site = config('booksuite.site_url');
  $app = config('booksuite.app_url');
  $co = config('booksuite.company');
  $here = request()->path();
@endphp
<!doctype html>
<html lang="{{ \App\Support\Langs::ALL[app()->getLocale()][2] ?? 'en-GB' }}">
<head>
@include('layouts.head')
<title>@yield('title', 'BookSuite: one suite for hotels, restaurants, spas and golf clubs')</title>
<meta name="description" content="@yield('description', 'Tables, rooms, spa, golf, conferences, memberships and guest marketing in one suite for independent hospitality. No booking fees.')">
<link rel="canonical" href="{{ $site }}/{{ $here === '/' ? '' : $here }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="BookSuite">
<meta property="og:title" content="@yield('title', 'BookSuite: one suite for hotels, restaurants, spas and golf clubs')">
<meta property="og:description" content="@yield('description', 'One suite for independent hospitality: tables, rooms, spa, golf, events and members. No booking fees.')">
<meta property="og:url" content="{{ $site }}/{{ $here === '/' ? '' : $here }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/site.css') }}?v={{ @filemtime(public_path('assets/site.css')) }}">
@stack('head')
</head>
<body class="site s2 @yield('bodyclass')">
<a class="skip" href="#main">{{ __('Skip to content') }}</a>
@php $mods = \App\Support\SiteModules::modules(); $secs = \App\Support\SiteModules::sectors(); @endphp
<header class="s2-head" data-s2head>
  <div class="s2-nav">
    <button type="button" class="s2-menu-btn" aria-expanded="false" data-s2menu>{{ __('Menu') }}</button>
    <a class="s2-brand s2-brand-top" href="{{ $site }}/"><img class="s2-wordmark" src="{{ asset('assets/booksuite-wordmark.png') }}?v={{ @filemtime(public_path('assets/booksuite-wordmark.png')) }}" alt="{{ __('BookSuite') }}" width="138" height="22"></a>
    <span class="s2-right"><a class="s2-login hide-sm" href="{{ $app }}/login">{{ __('Log in') }}</a>
    <a class="s2-pill s2-pill-light hide-sm" href="{{ $site }}/contact">{{ __('Book a demo') }}</a></span>
  </div>
</header>
<div class="s2-drawer" data-s2panel hidden>
  <div class="s2-drawer-shade" data-s2close></div>
  <nav class="s2-drawer-box" aria-label="{{ __('Menu') }}">
    <div class="s2-drawer-top"><button type="button" class="s2-close" data-s2close>{{ __('Close') }}</button></div>
    <div class="s2-drawer-track" data-s2track>
      <div class="s2-drawer-pane">
        <a href="{{ $site }}/"><span class="s2-dot" style="background:#5f6d52"></span>{{ __('Home') }}<small>{{ __('BookSuite for hospitality') }}</small></a>
        <button type="button" data-s2sub="mods"><span class="s2-dot" style="background:#c9727a"></span>{{ __('Modules') }}<small>{{ __(':v1, from tables to tee times', ['v1' => (ucfirst(\App\Support\SiteModules::countWord()))]) }}</small><i></i></button>
        <button type="button" data-s2sub="secs"><span class="s2-dot" style="background:#5e85a0"></span>{{ __('Who it’s for') }}<small>{{ __('From cafés to resorts') }}</small><i></i></button>
        <a href="{{ $site }}/marketing"><span class="s2-dot" style="background:#d4848a"></span>{{ __('Guest marketing') }}<small>{{ __('Campaigns and automatic emails') }}</small></a>
        <a href="{{ $site }}/demos"><span class="s2-dot" style="background:#a3794c"></span>{{ __('Live demos') }}<small>{{ __('Try every module as a customer would') }}</small></a>
        <a href="{{ $site }}/pricing"><span class="s2-dot" style="background:#c49a55"></span>{{ __('Pricing') }}<small>{{ __('Plans and modules') }}</small></a>
        <a href="{{ $site }}/support"><span class="s2-dot" style="background:#4f7a5a"></span>{{ __('Support') }}<small>{{ __('Help articles and requests') }}</small></a>
        <button type="button" data-s2sub="co"><span class="s2-dot" style="background:#b98580"></span>{{ __('About us') }}<small>{{ __('Our story and more') }}</small><i></i></button>
        <a href="{{ $site }}/contact"><span class="s2-dot" style="background:#6f93ab"></span>{{ __('Contact') }}<small>{{ __('Book a demo or say hello') }}</small></a>
        <a href="{{ $app }}/login"><span class="s2-dot" style="background:#2b2f27"></span>{{ __('Log in') }}<small>{{ __('To BookSuite') }}</small></a>
        <div class="s2-drawer-cta"><a class="s2-pill s2-pill-light" href="{{ $site }}/contact">{{ __('Book a demo') }}</a></div>
      </div>
      <div class="s2-drawer-pane" data-s2pane="mods" hidden>
        <button type="button" class="s2-back" data-s2back>{{ __('Back') }}</button>
        <p class="s2-drawer-h">{{ __('Modules') }}</p>
        @foreach ($mods as $k => $m)<a href="{{ $site }}/modules/{{ $k }}"><span class="s2-dot" style="background:{{ $m['colour'] }}"></span>{{ $m['name'] }}<small>{{ $m['kicker'] }}</small></a>@endforeach
      </div>
      <div class="s2-drawer-pane" data-s2pane="secs" hidden>
        <button type="button" class="s2-back" data-s2back>{{ __('Back') }}</button>
        <p class="s2-drawer-h">{{ __('Who it’s for') }}</p>
        @foreach ($secs as $k => $x)<a href="{{ $site }}/for/{{ $k }}"><span class="s2-dot" style="background:{{ $x['colour'] }}"></span>{{ $x['name'] }}<small>{{ $x['title'] }}</small></a>@endforeach
      </div>
      <div class="s2-drawer-pane" data-s2pane="co" hidden>
        <button type="button" class="s2-back" data-s2back>{{ __('Back') }}</button>
        <p class="s2-drawer-h">{{ __('About us') }}</p>
        <a href="{{ $site }}/about"><span class="s2-dot" style="background:#5f6d52"></span>{{ __('Our story') }}</a><a href="{{ $site }}/features"><span class="s2-dot" style="background:#c9727a"></span>{{ __('All features') }}</a><a href="{{ $site }}/help"><span class="s2-dot" style="background:#5e85a0"></span>{{ __('Help and FAQs') }}</a><a href="{{ $site }}/green-dining-guide"><span class="s2-dot" style="background:#4f7a5a"></span>{{ __('Green Dining Guide') }}</a>
      </div>
    </div>
  </nav>
</div>

<main id="main">
@yield('content')
</main>
<footer class="s2-foot">
  <div class="s2-foot-cta">
    <h2 class="s2-display">{{ __('Run the whole place') }}<br>{{ __('on') }} <em>{{ __('one suite') }}</em>.</h2>
    <div class="s2-foot-btns"><a class="s2-pill s2-pill-light" href="{{ $site }}/contact">{{ __('Book a demo') }}</a><a class="s2-pill s2-pill-line" href="{{ $app }}/signup">{{ __('Start a free trial') }}</a></div>
  </div>
  <div class="s2-foot-grid">
    <div>
      <a class="s2-brand" href="{{ $site }}/"><img class="s2-wordmark" src="{{ asset('assets/booksuite-wordmark.png') }}?v={{ @filemtime(public_path('assets/booksuite-wordmark.png')) }}" alt="{{ __('BookSuite') }}" width="138" height="22"></a>
      <p>{{ __('Bookings, rooms, spa, golf, events and members for independent hospitality. No booking fees.') }}</p>
      <p><a href="mailto:{{ $co['email'] }}">{{ $co['email'] }}</a>@if (! empty($co['phone']))<br><a href="tel:+44{{ ltrim(preg_replace('/\D/', '', $co['phone']), '0') }}">{{ $co['phone'] }}</a>@endif</p>
    </div>
    <div><h4>{{ __('Modules') }}</h4>@foreach ($mods as $k => $m)<a href="{{ $site }}/modules/{{ $k }}">{{ $m['name'] }}</a>@endforeach<a href="{{ $site }}/demos"><b>{{ __('Live demos') }}</b></a></div>
    <div><h4>{{ __('Who it’s for') }}</h4>@foreach ($secs as $k => $x)<a href="{{ $site }}/for/{{ $k }}">{{ $x['short'] }}</a>@endforeach<a href="{{ $site }}/marketing">{{ __('Guest marketing') }}</a><a href="{{ $site }}/green-dining-guide">{{ __('Green Dining Guide') }}</a></div>
    <div><h4>{{ __('Company') }}</h4><a href="{{ $site }}/about">{{ __('About') }}</a><a href="{{ $site }}/pricing">{{ __('Pricing') }}</a><a href="{{ $site }}/features">{{ __('All features') }}</a><a href="{{ $site }}/templates">{{ __('Website templates') }}</a><a href="{{ $site }}/integrations">{{ __('Website integrations') }}</a><a href="{{ $site }}/support">{{ __('Support centre') }}</a><a href="{{ $site }}/help">{{ __('Help and FAQs') }}</a><a href="{{ $site }}/contact">{{ __('Contact') }}</a><a href="{{ $app }}/login">{{ __('Log in') }}</a></div>
    <div><h4>{{ __('Legal') }}</h4><a href="{{ $site }}/privacy">{{ __('Privacy policy') }}</a><a href="{{ $site }}/terms">{{ __('Terms of service') }}</a><a href="{{ $site }}/dpa">{{ __('Data processing agreement') }}</a><a href="{{ $site }}/cookies">{{ __('Cookies') }}</a>@if (! empty($bsGa ?? \App\Support\Platform::get('ga4_id')))<a href="#" onclick="return window.bsCookieSettings ? bsCookieSettings() : false">{{ __('Cookie settings') }}</a>@endif</div>
  </div>
  @php $siteLangs = \App\Http\Middleware\GuestLanguage::allowed(request()); @endphp
  @if (count($siteLangs) > 1)
  <nav class="s2-langs" aria-label="{{ __('Language') }}">@include('partials.icon', ['name' => 'globe'])@foreach ($siteLangs as $c)<a href="{{ request()->fullUrlWithQuery(['lang' => $c]) }}" lang="{{ \App\Support\Langs::ALL[$c][2] }}" class="{{ app()->getLocale() === $c ? 'on' : '' }}">{{ \App\Support\Langs::ALL[$c][1] }}</a>@endforeach</nav>
  @endif
  <p class="s2-legal">© {{ date('Y') }} {{ $co['legal'] ?: $co['trading'] }}@if ($co['legal'] && $co['trading'] !== $co['legal']){{ __(', trading as :v1', ['v1' => ($co['trading'])]) }}@endif.@if ($co['number']) {{ __('Registered in England and Wales, company number :v1.', ['v1' => ($co['number'])]) }}@endif @if ($co['address']) {{ __('Registered office: :v1.', ['v1' => ($co['address'])]) }}@endif @if ($co['vat']) {{ __('VAT number :v1.', ['v1' => ($co['vat'])]) }}@endif</p>
</footer>
<script src="{{ asset('assets/site.js') }}?v={{ @filemtime(public_path('assets/site.js')) }}" defer></script>
@php $siteChat = \App\Support\SiteChat::restaurant(); @endphp
@if ($siteChat && $siteChat->setting('chat_on'))
<script src="{{ rtrim(config('booksuite.app_url'), '/') }}/assets/chat.js?v={{ @filemtime(public_path('assets/chat.js')) }}" data-chat="{{ $siteChat->slug }}" data-base="{{ rtrim(config('booksuite.app_url'), '/') }}" data-name="Ask BookSuite" data-colour="#5f6b50" async></script>
@endif
@php $bsGa = \App\Support\Platform::get('ga4_id'); @endphp
@if ($bsGa && preg_match('/^G-[A-Z0-9]{4,14}$/', $bsGa))
@include('partials.analytics', ['gaId' => $bsGa, 'gaWho' => 'BookSuite', 'gaPolicy' => $site . '/cookies'])
@endif
</body>
</html>
