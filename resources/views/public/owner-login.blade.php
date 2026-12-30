@extends('layouts.bare')
@section('title', __('Owner login') . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard stays-card">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ __('Owner login') }}</p></div>
    <div class="bookcard-body">
      @include('partials.flash')
      @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
      <p>{{ __('Your owner pages show your bookings, the year ahead, your statements and payouts, and let you block dates for your own stays.') }}</p>
      <form method="post" action="{{ route('owner.login.send', $r) }}" class="form">@csrf
        <label class="field"><span>{{ __('Your email') }}</span><input type="email" name="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></label>
        <button class="btn" type="submit">{{ __('Email me my link') }}</button>
        <p class="muted" style="font-size:13px">{{ __('We send a private link to the email we have for you: no password to remember. Keep the email, and use the link whenever you like.') }}</p>
      </form>
      @if ($demo)
        <hr style="margin:22px 0;border:0;border-top:1px solid #e7e3dc">
        <p><b>{{ __('This is a demo.') }}</b> {{ __('Look round the owner pages of a made-up owner.') }}</p>
        <form method="post" action="{{ route('owner.login.send', $r) }}">@csrf<input type="hidden" name="go" value="demo"><button class="btn btn-ghost" type="submit">{{ __('Look round the owner pages') }}</button></form>
      @endif
    </div>
  </div>
</div>
@endsection
