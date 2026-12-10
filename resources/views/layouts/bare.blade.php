<!doctype html>
<html lang="en-GB">
<head>
@include('layouts.head')
<title>@yield('title') · BookSuite</title>
@stack('head')
</head>
<body class="@yield('bodyclass')">
@yield('content')
<script src="{{ asset('assets/app.js') }}?v={{ @filemtime(public_path('assets/app.js')) }}"></script>
@stack('scripts')
</body>
</html>
