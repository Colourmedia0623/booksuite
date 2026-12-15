<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="bs-money" content="{{ json_encode(\App\Support\Region::js()) }}">
<script>window.bsMoney = (function (C) { return function (p, keep2) { var neg = p < 0; p = Math.round(Math.abs(p || 0)); var w = Math.floor(p / 100), c = p % 100; var n = String(w).replace(/\B(?=(\d{3})+(?!\d))/g, C.t) + (keep2 || c ? C.d + (c < 10 ? '0' : '') + c : ''); return (neg ? '−' : '') + (C.b ? C.s + (C.sp || /^[A-Za-z]{2,}$/.test(C.s) ? ' ' : '') + n : n + ' ' + C.s); }; })({!! json_encode(\App\Support\Region::js()) !!});</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/booksuite.css') }}?v={{ @filemtime(public_path('assets/booksuite.css')) }}">
@if (request()->getHost() === parse_url(config('booksuite.site_url'), PHP_URL_HOST))
{{-- booksuite.co.uk: the B from the wordmark --}}
<link rel="icon" href="{{ asset('assets/favicon/favicon.ico') }}" sizes="48x48">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/favicon/favicon-32.png') }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/favicon/favicon-16.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/favicon/icon-192.png') }}">
<link rel="apple-touch-icon" href="{{ asset('assets/favicon/apple-touch-icon.png') }}">
<meta name="theme-color" content="#111111">
@else
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0' stop-color='%235f6d52'/%3E%3Cstop offset='1' stop-color='%23d4848a'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='32' height='32' rx='9' fill='url(%23g)'/%3E%3Cpath d='M10 8h7a5 5 0 0 1 0 10h-7zM10 18h8a5 5 0 0 1 0 10h-8z' fill='none' stroke='white' stroke-width='3'/%3E%3C/svg%3E">
@endif
