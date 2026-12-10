<!doctype html>
<html lang="en-GB">
<head>
@include('layouts.head')
<title>@yield('title', 'BookSuite: restaurant booking system for independents')</title>
<meta name="description" content="@yield('description', 'Online table bookings, a live floor plan, guest profiles, deposits and reminders. Built for independent restaurants. No booking fees.')">
</head>
<body style="background:#fff">
<header class="site-nav">
  <a class="brand" href="{{ config('booksuite.site_url') }}" style="padding:0">@include('partials.logo') BookSuite</a>
  <span class="sp"></span>
  <a class="lnk" href="{{ config('booksuite.site_url') }}/#features">Features</a>
  <a class="lnk" href="{{ route('pricing') }}">Pricing</a>
  <a class="lnk" href="{{ config('booksuite.app_url') }}/login">Log in</a>
  <a class="btn btn-grad" href="{{ config('booksuite.app_url') }}/signup">Start free trial</a>
</header>
@yield('content')
<footer class="footer">
  <p>© {{ date('Y') }} BookSuite · <a href="{{ route('pricing') }}">Pricing</a> · <a href="{{ route('privacy') }}">Privacy</a> · <a href="{{ route('terms') }}">Terms</a></p>
</footer>
</body>
</html>
