<!doctype html>
<html lang="{{ \App\Support\Langs::ALL[app()->getLocale()][2] ?? 'en-GB' }}">
<head>
@include('layouts.head')
<title>@yield('title') {{ __('· BookSuite') }}</title>
@stack('head')
</head>
<body class="@yield('bodyclass')">
@yield('content')
@if (app()->getLocale() !== 'en')<script>window.BS_T = {!! json_encode(collect(\App\Support\Langs::JS)->mapWithKeys(fn ($p) => [$p => __($p)]), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!};</script>@endif
@include('partials.lang-pick')
<script src="{{ asset('assets/app.js') }}?v={{ @filemtime(public_path('assets/app.js')) }}"></script>
{{-- Every date box opens BookSuite's own calendar, the same on every page (add data-native to keep the browser's). --}}
<script src="{{ asset('assets/bsdate.js') }}?v={{ @filemtime(public_path('assets/bsdate.js')) }}" defer></script>
@stack('scripts')
@if (isset($r) && $r instanceof \App\Models\Restaurant && ! ($embed ?? false) && ! request()->routeIs('app.*', 'admin.*') && preg_match('/^G-[A-Z0-9]{4,14}$/', (string) $r->setting('ga4_id')))
@include('partials.analytics', ['gaId' => $r->setting('ga4_id'), 'gaWho' => $r->name, 'gaPill' => true, 'gaPolicy' => rtrim(config('booksuite.site_url', 'https://booksuite.co.uk'), '/') . '/cookies'])
@endif
@if (isset($r) && $r instanceof \App\Models\Restaurant && ! ($embed ?? false) && ! request()->routeIs('app.*', 'public.wedsite*') && $r->allows('assistant') && $r->setting('chat_on'))
<script src="{{ asset('assets/chat.js') }}?v={{ @filemtime(public_path('assets/chat.js')) }}" data-chat="{{ $r->slug }}" data-base="{{ rtrim(config('booksuite.app_url'), '/') }}" data-name="{{ $r->setting('assistant_name') ?: 'Ask us' }}" data-colour="{{ $r->brand_colour }}" async></script>
@endif
</body>
</html>
