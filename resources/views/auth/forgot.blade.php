@extends('auth.layout')
@section('title', 'Reset password')
@section('form')
<h1>Reset your password</h1>
<p class="muted">We’ll email you a link to choose a new one.</p>
@include('partials.flash')
<form method="post">@csrf
  <label class="field"><span>Email</span><input type="email" name="email" required autofocus></label>
  <button class="btn btn-primary btn-lg btn-block">Send reset link</button>
</form>
<p style="margin-top:18px"><a href="{{ route('login') }}">Back to log in</a></p>
@endsection
