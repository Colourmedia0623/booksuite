<!doctype html>
<html lang="en-GB">
<head>
@include('layouts.head')
<title>@yield('title', 'BookSuite')</title>
</head>
<body class="inpanel">
<div class="panelpage">
  <h1 class="panelh">@yield('heading')</h1>
  @include('partials.flash')
  @yield('content')
</div>
<script src="{{ asset('assets/scan.js') }}?v={{ @filemtime(public_path('assets/scan.js')) }}" defer></script>
<script src="{{ asset('assets/app.js') }}?v={{ @filemtime(public_path('assets/app.js')) }}"></script>
@stack('scripts')
</body>
</html>
