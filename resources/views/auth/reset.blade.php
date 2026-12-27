@extends('auth.layout')
@section('title', __('Choose a password'))
@section('form')
<h1>{{ __('Choose a password') }}</h1>
@include('partials.flash')
<form method="post" action="{{ route('password.update') }}">@csrf
  <input type="hidden" name="token" value="{{ $token }}">
  <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" value="{{ old('email', $email) }}" required></label>
  <label class="field"><span>{{ __('New password') }}</span><input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
  <label class="field"><span>{{ __('Type it again') }}</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
  <button class="btn btn-primary btn-lg btn-block">{{ __('Save password') }}</button>
</form>
@endsection
