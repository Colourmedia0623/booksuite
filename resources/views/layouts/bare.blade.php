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
@if (isset($r) && $r instanceof \App\Models\Restaurant && ! ($embed ?? false) && ! request()->routeIs('app.*', 'public.wedsite*') && $r->allows('assistant') && $r->setting('chat_on'))
<script src="{{ asset('assets/chat.js') }}?v={{ @filemtime(public_path('assets/chat.js')) }}" data-chat="{{ $r->slug }}" data-base="{{ rtrim(config('booksuite.app_url'), '/') }}" data-name="{{ $r->setting('assistant_name') ?: 'Ask us' }}" data-colour="{{ $r->brand_colour }}" async></script>
@endif
</body>
</html>
