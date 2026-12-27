@extends('public.account.layout', ['title' => 'Reset your password'])
@section('acc')
<section class="acc-card acc-narrow">
  <h1>{{ __('Reset your password') }}</h1>
  <p class="acc-muted">{{ __('Enter your email and we’ll send you a link to choose a new one.') }}</p>
  <form method="post">@csrf
    <label class="acc-f"><span>{{ __('Email') }}</span><input type="email" name="email" required autocomplete="email"></label>
    <button class="acc-btn">{{ __('Send the link') }}</button>
  </form>
  <p><a href="{{ route('public.account.login', $r) }}">{{ __('Back to sign in') }}</a></p>
</section>
@endsection
