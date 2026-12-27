@extends('auth.layout')
@section('title', __('Start your free trial'))
@section('art', 'Start taking bookings today.')
@section('form')
<h1>{{ __('Start your free :v1-day trial', ['v1' => (config('booksuite.trial_days'))]) }}</h1>
<p class="muted">{{ __('No card needed. Cancel any time.') }}</p>
@include('partials.flash')
<form method="post">@csrf
  @if (($prefill['src'] ?? '') === 'gdg')<input type="hidden" name="src" value="gdg"><div class="notice notice-info">{{ __('Welcome from the Green Dining Guide. BookSuite is included with your listing.') }}</div>@endif
  <div class="hp"><label>{{ __('Leave empty') }} <input name="website_url" tabindex="-1" autocomplete="off"></label></div>
  @include('partials.business-type', ['type' => $prefill['type'] ?? ''])
  <div class="grid-2">
    <label class="field"><span>{{ __('Business name') }}</span><input name="restaurant" value="{{ old('restaurant', $prefill['restaurant'] ?? '') }}" required autofocus></label>
    <label class="field"><span>{{ __('Town') }}</span><input name="town" value="{{ old('town') }}"></label>
  </div>
  <label class="field"><span>{{ __('Your name') }}</span><input name="name" value="{{ old('name') }}" required autocomplete="name"></label>
  <div class="grid-2">
    <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" value="{{ old('email', $prefill['email'] ?? '') }}" required autocomplete="email"></label>
    <label class="field"><span>{{ __('Phone') }}</span><input name="phone" value="{{ old('phone') }}" autocomplete="tel"></label>
  </div>
  <label class="field"><span>{{ __('Password') }}</span><input type="password" name="password" required minlength="10" autocomplete="new-password"><small class="hint">{{ __('At least 10 characters.') }}</small></label>
  <label class="check"><input type="checkbox" name="terms" value="1" required> <span>{{ __('I agree to the') }} <a href="{{ route('terms') }}" target="_blank">{{ __('terms') }}</a> {{ __('and') }} <a href="{{ route('privacy') }}" target="_blank">{{ __('privacy policy') }}</a>{{ __(', including the') }} <a href="{{ route('dpa') }}" target="_blank">{{ __('data processing agreement') }}</a>.</span></label>
  <button class="btn btn-grad btn-lg btn-block">{{ __('Create my account') }}</button>
</form>
<p style="margin-top:18px">{{ __('Already using BookSuite?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
@endsection
