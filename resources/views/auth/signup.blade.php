@extends('auth.layout')
@section('title', 'Start your free trial')
@section('art', 'Start taking bookings today.')
@section('form')
<h1>Start your free {{ config('booksuite.trial_days') }}-day trial</h1>
<p class="muted">No card needed. Cancel any time.</p>
@include('partials.flash')
<form method="post">@csrf
  @if (($prefill['src'] ?? '') === 'gdg')<input type="hidden" name="src" value="gdg"><div class="notice notice-info">Welcome from the Green Dining Guide. BookSuite is included with your listing.</div>@endif
  <div class="hp"><label>Leave empty <input name="website_url" tabindex="-1" autocomplete="off"></label></div>
  @include('partials.business-type', ['type' => $prefill['type'] ?? ''])
  <div class="grid-2">
    <label class="field"><span>Business name</span><input name="restaurant" value="{{ old('restaurant', $prefill['restaurant'] ?? '') }}" required autofocus></label>
    <label class="field"><span>Town</span><input name="town" value="{{ old('town') }}"></label>
  </div>
  <label class="field"><span>Your name</span><input name="name" value="{{ old('name') }}" required autocomplete="name"></label>
  <div class="grid-2">
    <label class="field"><span>Email</span><input type="email" name="email" value="{{ old('email', $prefill['email'] ?? '') }}" required autocomplete="email"></label>
    <label class="field"><span>Phone</span><input name="phone" value="{{ old('phone') }}" autocomplete="tel"></label>
  </div>
  <label class="field"><span>Password</span><input type="password" name="password" required minlength="10" autocomplete="new-password"><small class="hint">At least 10 characters.</small></label>
  <label class="check"><input type="checkbox" name="terms" value="1" required> <span>I agree to the <a href="{{ route('terms') }}" target="_blank">terms</a> and <a href="{{ route('privacy') }}" target="_blank">privacy policy</a>, including the <a href="{{ route('dpa') }}" target="_blank">data processing agreement</a>.</span></label>
  <button class="btn btn-grad btn-lg btn-block">Create my account</button>
</form>
<p style="margin-top:18px">Already using BookSuite? <a href="{{ route('login') }}">Log in</a></p>
@endsection
