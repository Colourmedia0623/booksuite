@extends('auth.layout')
@section('title', __('Reset password'))
@section('form')
<h1>{{ __('Reset your password') }}</h1>
<p class="muted">{{ __('We’ll email you a link to choose a new one.') }}</p>
@include('partials.flash')
<form method="post">@csrf
  <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" required autofocus></label>
  <button class="btn btn-primary btn-lg btn-block">{{ __('Send reset link') }}</button>
</form>
<p style="margin-top:18px"><a href="{{ route('login') }}">{{ __('Back to log in') }}</a></p>
@endsection
