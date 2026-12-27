@extends('layouts.bare')
@section('title', ($title ?? 'Your account') . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
@php
  // The same look as booking: the venue's photo filling the left, the account on the right.
  $accPhoto = \App\Support\DesignKit::photoUrl($r) ?: $r->diningPhotoUrl();
@endphp
<div class="bm bm-full acc acc-split">
 <div class="bm-split">
  <div class="sh-hero bm-hero">@if ($accPhoto)<img src="{{ $accPhoto }}" alt="{{ $r->name }}">@else<span class="shc-noimg"></span>@endif</div>
  <div class="bm-side acc-side">
  <header class="acc-top">
    <a class="acc-name" href="{{ route('public.book', $r) }}">{{ $r->name }}</a>
    @isset($g)
      <nav class="acc-nav">
        <a class="{{ ($tab ?? '') === 'home' ? 'on' : '' }}" href="{{ route('public.account', $r) }}">{{ __('My bookings') }}</a>
        @if ($r->allows('leisure'))<a class="{{ ($tab ?? '') === 'book' ? 'on' : '' }}" href="{{ route('public.account.book', $r) }}">{{ __('Book') }}</a>@endif
        @if ($r->allows('ordering'))<a class="{{ ($tab ?? '') === 'orders' ? 'on' : '' }}" href="{{ route('public.account.orders', $r) }}">{{ __('My orders') }}</a>@endif
        @if ($r->allows('loyalty'))<a class="{{ ($tab ?? '') === 'loyalty' ? 'on' : '' }}" href="{{ route('public.account.loyalty', $r) }}">{{ app(\App\Services\Loyalty::class)->scheme($r)['name'] }}</a>@endif
        @if ($r->allows('members'))<a class="{{ ($tab ?? '') === 'membership' ? 'on' : '' }}" href="{{ route('public.account.membership', $r) }}">{{ __('Membership') }}</a>@endif
        @if ($r->allows('ordering') || $r->allows('shop'))<a class="{{ ($tab ?? '') === 'addresses' ? 'on' : '' }}" href="{{ route('public.account.addresses', $r) }}">{{ __('Addresses') }}</a>@endif
        <a class="{{ ($tab ?? '') === 'details' ? 'on' : '' }}" href="{{ route('public.account.details', $r) }}">{{ __('My details') }}</a>
        <form method="post" action="{{ route('public.account.logout', $r) }}">@csrf<button>{{ __('Sign out') }}</button></form>
      </nav>
    @endisset
  </header>
  <main class="acc-main">
    @if (session('ok'))<p class="acc-ok">{{ session('ok') }}</p>@endif
    @if ($errors->any())<p class="acc-err">{{ $errors->first() }}</p>@endif
    @yield('acc')
  </main>
  </div>
 </div>
</div>
@endsection
