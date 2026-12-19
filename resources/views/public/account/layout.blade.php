@extends('layouts.bare')
@section('title', ($title ?? 'Your account') . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
<div class="acc">
  <header class="acc-top">
    <a class="acc-name" href="{{ route('public.book', $r) }}">{{ $r->name }}</a>
    @isset($g)
      <nav class="acc-nav">
        <a class="{{ ($tab ?? '') === 'home' ? 'on' : '' }}" href="{{ route('public.account', $r) }}">My bookings</a>
        @if ($r->allows('leisure'))<a class="{{ ($tab ?? '') === 'book' ? 'on' : '' }}" href="{{ route('public.account.book', $r) }}">Book</a>@endif
        @if ($r->allows('ordering'))<a class="{{ ($tab ?? '') === 'orders' ? 'on' : '' }}" href="{{ route('public.account.orders', $r) }}">My orders</a>@endif
        @if ($r->allows('loyalty'))<a class="{{ ($tab ?? '') === 'loyalty' ? 'on' : '' }}" href="{{ route('public.account.loyalty', $r) }}">{{ app(\App\Services\Loyalty::class)->scheme($r)['name'] }}</a>@endif
        @if ($r->allows('members'))<a class="{{ ($tab ?? '') === 'membership' ? 'on' : '' }}" href="{{ route('public.account.membership', $r) }}">Membership</a>@endif
        @if ($r->allows('ordering') || $r->allows('shop'))<a class="{{ ($tab ?? '') === 'addresses' ? 'on' : '' }}" href="{{ route('public.account.addresses', $r) }}">Addresses</a>@endif
        <a class="{{ ($tab ?? '') === 'details' ? 'on' : '' }}" href="{{ route('public.account.details', $r) }}">My details</a>
        <form method="post" action="{{ route('public.account.logout', $r) }}">@csrf<button>Sign out</button></form>
      </nav>
    @endisset
  </header>
  <main class="acc-main">
    @if (session('ok'))<p class="acc-ok">{{ session('ok') }}</p>@endif
    @if ($errors->any())<p class="acc-err">{{ $errors->first() }}</p>@endif
    @yield('acc')
  </main>
</div>
@endsection
