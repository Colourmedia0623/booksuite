@extends('auth.layout')
@section('title', 'Log in')
@section('form')
<h1>Welcome back</h1>
<p class="muted">Log in to your restaurant’s calendar.</p>
@include('partials.flash')
<form method="post">@csrf
  <label class="field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
  <label class="field"><span>Password</span><input type="password" name="password" required autocomplete="current-password"></label>
  <label class="check"><input type="checkbox" name="remember" value="1" checked> Keep me logged in on this device</label>
  <button class="btn btn-primary btn-lg btn-block">Log in</button>
</form>
<p style="margin-top:18px;display:flex;justify-content:space-between"><a href="{{ route('password.request') }}">Forgotten your password?</a><a href="{{ route('signup') }}">Start a free trial</a></p>
@endsection
