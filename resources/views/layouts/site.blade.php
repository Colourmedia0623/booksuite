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
      <a href="{{ $site }}/support" class="{{ str_starts_with($here, 'support') ? 'on' : '' }}">Support</a>
    </nav>
    <span class="sp"></span>
    <a class="s2-login hide-sm" href="{{ $app }}/login">Log in</a>
    <a class="s2-pill s2-pill-light hide-sm" href="{{ $site }}/contact">Book a demo</a>
    <button type="button" class="s2-menu-btn" aria-expanded="false" data-s2menu>Menu</button>
  </div>
</header>
<div class="s2-drawer" data-s2panel hidden>
  <div class="s2-drawer-shade" data-s2close></div>
  <nav class="s2-drawer-box" aria-label="Menu">
    <div class="s2-drawer-top"><button type="button" class="s2-close" data-s2close>Close</button></div>
    <div class="s2-drawer-track" data-s2track>
      <div class="s2-drawer-pane">
        <a href="{{ $site }}/"><span class="s2-dot" style="background:#5f6d52"></span>Home<small>BookSuite for hospitality</small></a>
        <button type="button" data-s2sub="mods"><span class="s2-dot" style="background:#c9727a"></span>Modules<small>Nine, from tables to tee times</small><i></i></button>
        <button type="button" data-s2sub="secs"><span class="s2-dot" style="background:#5e85a0"></span>Who it’s for<small>From cafés to resorts</small><i></i></button>
        <a href="{{ $site }}/marketing"><span class="s2-dot" style="background:#d4848a"></span>Guest marketing<small>Campaigns and automatic emails</small></a>
        <a href="{{ $site }}/pricing"><span class="s2-dot" style="background:#c49a55"></span>Pricing<small>Plans and modules</small></a>
        <a href="{{ $site }}/support"><span class="s2-dot" style="background:#4f7a5a"></span>Support<small>Help articles and requests</small></a>
        <button type="button" data-s2sub="co"><span class="s2-dot" style="background:#b98580"></span>About us<small>Our story and more</small><i></i></button>
        <a href="{{ $site }}/contact"><span class="s2-dot" style="background:#6f93ab"></span>Contact<small>Book a demo or say hello</small></a>
        <a href="{{ $app }}/login"><span class="s2-dot" style="background:#2b2f27"></span>Log in<small>To BookSuite</small></a>
        <div class="s2-drawer-cta"><a class="s2-pill s2-pill-light" href="{{ $site }}/contact">Book a demo</a></div>
      </div>
      <div class="s2-drawer-pane" data-s2pane="mods" hidden>
        <button type="button" class="s2-back" data-s2back>Back</button>
        <p class="s2-drawer-h">Modules</p>
        @foreach ($mods as $k => $m)<a href="{{ $site }}/modules/{{ $k }}"><span class="s2-dot" style="background:{{ $m['colour'] }}"></span>{{ $m['name'] }}<small>{{ $m['kicker'] }}</small></a>@endforeach
      </div>
      <div class="s2-drawer-pane" data-s2pane="secs" hidden>
        <button type="button" class="s2-back" data-s2back>Back</button>
        <p class="s2-drawer-h">Who it’s for</p>
        @foreach ($secs as $k => $x)<a href="{{ $site }}/for/{{ $k }}"><span class="s2-dot" style="background:{{ $x['colour'] }}"></span>{{ $x['name'] }}<small>{{ $x['title'] }}</small></a>@endforeach
      </div>
      <div class="s2-drawer-pane" data-s2pane="co" hidden>
        <button type="button" class="s2-back" data-s2back>Back</button>
        <p class="s2-drawer-h">About us</p>
        <a href="{{ $site }}/about"><span class="s2-dot" style="background:#5f6d52"></span>Our story</a><a href="{{ $site }}/features"><span class="s2-dot" style="background:#c9727a"></span>All features</a><a href="{{ $site }}/help"><span class="s2-dot" style="background:#5e85a0"></span>Help and FAQs</a><a href="{{ $site }}/green-dining-guide"><span class="s2-dot" style="background:#4f7a5a"></span>Green Dining Guide</a>
      </div>
    </div>
  </nav>
</div>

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
    <div><h4>Company</h4><a href="{{ $site }}/about">About</a><a href="{{ $site }}/pricing">Pricing</a><a href="{{ $site }}/features">All features</a><a href="{{ $site }}/support">Support centre</a><a href="{{ $site }}/help">Help and FAQs</a><a href="{{ $site }}/contact">Contact</a><a href="{{ $app }}/login">Log in</a></div>
    <div><h4>Legal</h4><a href="{{ $site }}/privacy">Privacy policy</a><a href="{{ $site }}/terms">Terms of service</a><a href="{{ $site }}/dpa">Data processing agreement</a><a href="{{ $site }}/cookies">Cookies</a></div>
  </div>
  <p class="s2-legal">© {{ date('Y') }} {{ $co['legal'] ?: $co['trading'] }}@if ($co['legal'] && $co['trading'] !== $co['legal']), trading as {{ $co['trading'] }}@endif.@if ($co['number']) Registered in England and Wales, company number {{ $co['number'] }}.@endif @if ($co['address']) Registered office: {{ $co['address'] }}.@endif @if ($co['vat']) VAT number {{ $co['vat'] }}.@endif</p>
</footer>
<script src="{{ asset('assets/site.js') }}?v={{ @filemtime(public_path('assets/site.js')) }}" defer></script>
</body>
</html>
