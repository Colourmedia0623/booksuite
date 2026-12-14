@php
  $site = config('booksuite.site_url');
  $app = config('booksuite.app_url');
  $co = config('booksuite.company');
  $here = request()->path();
@endphp
<!doctype html>
<html lang="en-GB">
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
<a class="skip" href="#main">Skip to content</a>
@php $mods = \App\Support\SiteModules::MODULES; $secs = \App\Support\SiteModules::SECTORS; @endphp
<header class="s2-head" data-s2head>
  <div class="s2-nav">
    <a class="s2-brand" href="{{ $site }}/">@include('partials.logo') BookSuite</a>
    <nav class="s2-links" aria-label="Main">
      <div class="s2-drop"><button type="button" aria-expanded="false" data-s2drop>Modules</button>
        <div class="s2-mega s2-mega-mods">
          @foreach ($mods as $k => $m)<a href="{{ $site }}/modules/{{ $k }}"><i style="background:{{ $m['colour'] }}"></i><span><b>{{ $m['name'] }}</b><small>{{ $m['kicker'] }}</small></span></a>@endforeach
        </div>
      </div>
      <div class="s2-drop"><button type="button" aria-expanded="false" data-s2drop>Who it’s for</button>
        <div class="s2-mega">
          @foreach ($secs as $k => $x)<a href="{{ $site }}/for/{{ $k }}"><i style="background:{{ $x['colour'] }}"></i><span><b>{{ $x['name'] }}</b><small>{{ $x['title'] }}</small></span></a>@endforeach
        </div>
      </div>
      <a href="{{ $site }}/marketing" class="{{ $here === 'marketing' ? 'on' : '' }}">Guest marketing</a>
      <a href="{{ $site }}/pricing" class="{{ $here === 'pricing' ? 'on' : '' }}">Pricing</a>
      <a href="{{ $site }}/help" class="{{ $here === 'help' ? 'on' : '' }}">Help</a>
    </nav>
    <span class="sp"></span>
    <a class="s2-login hide-sm" href="{{ $app }}/login">Log in</a>
    <a class="s2-pill s2-pill-light hide-sm" href="{{ $site }}/contact">Book a demo</a>
    <button type="button" class="s2-burger" aria-label="Menu" aria-expanded="false" data-s2menu><span></span><span></span></button>
  </div>
  <div class="s2-panel" data-s2panel hidden>
    <div class="s2-panel-in">
      <p class="s2-panel-h">Modules</p>
      <div class="s2-panel-grid">@foreach ($mods as $k => $m)<a href="{{ $site }}/modules/{{ $k }}">{{ $m['name'] }}</a>@endforeach</div>
      <p class="s2-panel-h">Who it’s for</p>
      <div class="s2-panel-grid">@foreach ($secs as $k => $x)<a href="{{ $site }}/for/{{ $k }}">{{ $x['short'] }}</a>@endforeach</div>
      <div class="s2-panel-grid s2-panel-more"><a href="{{ $site }}/marketing">Guest marketing</a><a href="{{ $site }}/pricing">Pricing</a><a href="{{ $site }}/help">Help</a><a href="{{ $site }}/about">About</a><a href="{{ $app }}/login">Log in</a></div>
      <a class="s2-pill s2-pill-light" href="{{ $site }}/contact">Book a demo</a>
    </div>
  </div>
</header>
<main id="main">
@yield('content')
</main>
<footer class="s2-foot">
  <div class="s2-foot-cta">
    <h2 class="s2-display">Run the whole place<br>on <em>one suite</em>.</h2>
    <div class="s2-foot-btns"><a class="s2-pill s2-pill-light" href="{{ $site }}/contact">Book a demo</a><a class="s2-pill s2-pill-line" href="{{ $app }}/signup">Start a free trial</a></div>
  </div>
  <div class="s2-foot-grid">
    <div>
      <a class="s2-brand" href="{{ $site }}/">@include('partials.logo') BookSuite</a>
      <p>Bookings, rooms, spa, golf, events and members for independent hospitality. No booking fees.</p>
      <p><a href="mailto:{{ $co['email'] }}">{{ $co['email'] }}</a></p>
    </div>
    <div><h4>Modules</h4>@foreach ($mods as $k => $m)<a href="{{ $site }}/modules/{{ $k }}">{{ $m['name'] }}</a>@endforeach</div>
    <div><h4>Who it’s for</h4>@foreach ($secs as $k => $x)<a href="{{ $site }}/for/{{ $k }}">{{ $x['short'] }}</a>@endforeach<a href="{{ $site }}/marketing">Guest marketing</a><a href="{{ $site }}/green-dining-guide">Green Dining Guide</a></div>
    <div><h4>Company</h4><a href="{{ $site }}/about">About</a><a href="{{ $site }}/pricing">Pricing</a><a href="{{ $site }}/features">All features</a><a href="{{ $site }}/help">Help and FAQs</a><a href="{{ $site }}/contact">Contact</a><a href="{{ $app }}/login">Log in</a></div>
    <div><h4>Legal</h4><a href="{{ $site }}/privacy">Privacy policy</a><a href="{{ $site }}/terms">Terms of service</a><a href="{{ $site }}/dpa">Data processing agreement</a><a href="{{ $site }}/cookies">Cookies</a></div>
  </div>
  <p class="s2-legal">© {{ date('Y') }} {{ $co['legal'] ?: $co['trading'] }}@if ($co['legal'] && $co['trading'] !== $co['legal']), trading as {{ $co['trading'] }}@endif.@if ($co['number']) Registered in England and Wales, company number {{ $co['number'] }}.@endif @if ($co['address']) Registered office: {{ $co['address'] }}.@endif @if ($co['vat']) VAT number {{ $co['vat'] }}.@endif</p>
</footer>
<script src="{{ asset('assets/site.js') }}?v={{ @filemtime(public_path('assets/site.js')) }}" defer></script>
</body>
</html>
