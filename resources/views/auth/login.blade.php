@extends('auth.layout')
@section('title', __('Log in'))
@section('form')
<h1>{{ __('Welcome back') }}</h1>
<p class="muted">{{ __('Log in to your BookSuite account.') }}</p>
@include('partials.flash')
<form method="post">@csrf
  <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
  <label class="field"><span>{{ __('Password') }}</span><input type="password" name="password" required autocomplete="current-password"></label>
  <label class="check"><input type="checkbox" name="remember" value="1" checked> {{ __('Keep me logged in on this device') }}</label>
  <button class="btn btn-primary btn-lg btn-block">{{ __('Log in') }}</button>
</form>
<p style="margin-top:18px;display:flex;justify-content:space-between"><a href="{{ route('password.request') }}">{{ __('Forgotten your password?') }}</a><a href="{{ route('signup') }}">{{ __('Start a free trial') }}</a></p>
@endsection
