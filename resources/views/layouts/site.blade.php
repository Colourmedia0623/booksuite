@php
  $site = config('booksuite.site_url');
  $app = config('booksuite.app_url');
  $co = config('booksuite.company');
  $nav = [['guests', 'Guests'], ['operations', 'Operations'], ['growth', 'Growth'], ['features', 'Features'], ['pricing', 'Pricing'], ['help', 'Help']];
  $here = request()->path();
@endphp
<!doctype html>
<html lang="en-GB">
<head>
@include('layouts.head')
<title>@yield('title', 'BookSuite: table booking system for independent restaurants')</title>
<meta name="description" content="@yield('description', 'Online table bookings, a live floor plan, guest profiles, deposits, reminders and a waitlist. Built for independent restaurants, cafés and pubs. No booking fees.')">
<link rel="canonical" href="{{ $site }}/{{ $here === '/' ? '' : $here }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="BookSuite">
<meta property="og:title" content="@yield('title', 'BookSuite: table booking system for independent restaurants')">
<meta property="og:description" content="@yield('description', 'Online table bookings for independent restaurants. No booking fees.')">
<meta property="og:url" content="{{ $site }}/{{ $here === '/' ? '' : $here }}">
@stack('head')
</head>
<body class="site">
<a class="skip" href="#main">Skip to content</a>
<header class="site-head">
  <div class="site-nav">
    <a class="brand" href="{{ $site }}/" style="padding:0">@include('partials.logo') BookSuite</a>
    <nav class="site-links" aria-label="Main">
      @foreach ($nav as [$path, $label])<a class="lnk {{ $here === $path || ($path === 'features' && str_starts_with($here, 'features/')) ? 'on' : '' }}" href="{{ $site }}/{{ $path }}">{{ $label }}</a>@endforeach
    </nav>
    <span class="sp"></span>
    <a class="lnk hide-sm" href="{{ $site }}/contact">Book a demo</a>
    <a class="lnk hide-sm" href="{{ $app }}/login">Log in</a>
    <a class="btn btn-grad hide-sm" href="{{ $app }}/signup">Start free trial</a>
    <details class="site-menu">
      <summary aria-label="Menu"><span></span><span></span><span></span></summary>
      <div class="site-menu-panel">
        @foreach ($nav as [$path, $label])<a href="{{ $site }}/{{ $path }}">{{ $label }}</a>@endforeach
        <a href="{{ $site }}/who-its-for">Who it’s for</a>
        <a href="{{ $site }}/contact">Contact</a>
        <a href="{{ $app }}/login">Log in</a>
        <a class="btn btn-grad btn-block" href="{{ $app }}/signup">Start free trial</a>
      </div>
    </details>
  </div>
</header>
<main id="main">
@yield('content')
</main>
<footer class="site-foot">
  <div class="site-foot-grid">
    <div>
      <a class="brand" href="{{ $site }}/" style="padding:0">@include('partials.logo') BookSuite</a>
      <p class="muted" style="max-width:300px">Table bookings for independent restaurants, cafés and pubs. No booking fees, ever.</p>
      <p><a href="mailto:{{ $co['email'] }}">{{ $co['email'] }}</a></p>
    </div>
    <div><h4>Product</h4><a href="{{ $site }}/guests">Guests</a><a href="{{ $site }}/operations">Operations</a><a href="{{ $site }}/growth">Growth</a><a href="{{ $site }}/features">All features</a><a href="{{ $site }}/pricing">Pricing</a><a href="{{ $site }}/who-its-for">Who it’s for</a><a href="{{ $site }}/green-dining-guide">Green Dining Guide</a><a href="{{ $app }}/signup">Start free trial</a></div>
    <div><h4>Company</h4><a href="{{ $site }}/about">About</a><a href="{{ $site }}/help">Help and FAQs</a><a href="{{ $site }}/contact">Contact</a><a href="{{ $app }}/login">Log in</a></div>
    <div><h4>Legal</h4><a href="{{ $site }}/privacy">Privacy policy</a><a href="{{ $site }}/terms">Terms of service</a><a href="{{ $site }}/dpa">Data processing agreement</a><a href="{{ $site }}/cookies">Cookies</a></div>
  </div>
  <p class="site-foot-legal">© {{ date('Y') }} {{ $co['legal'] ?: $co['trading'] }}@if ($co['legal'] && $co['trading'] !== $co['legal']), trading as {{ $co['trading'] }}@endif.@if ($co['number']) Registered in England and Wales, company number {{ $co['number'] }}.@endif @if ($co['address']) Registered office: {{ $co['address'] }}.@endif @if ($co['vat']) VAT number {{ $co['vat'] }}.@endif</p>
</footer>
</body>
</html>
