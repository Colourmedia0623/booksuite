@extends('public.account.layout', ['title' => 'Sign in'])
@section('acc')
@if (\App\Support\DemoReset::has($r) || $r->setting('stripe_test'))
  {{-- A demo business: look round without signing up. --}}
  <div class="acc-card" style="margin-bottom:16px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between">
    <p style="margin:0"><b>This is a demo.</b> <span class="acc-muted">Look round a customer account without signing up.</span></p>
    <a class="acc-btn" style="text-decoration:none" href="{{ route('public.account.demo', [$r, 'to' => request('to')]) }}">Look round as a demo customer</a>
  </div>
@endif
<div class="acc-two">
  <section class="acc-card">
    <h1>Sign in</h1>
    <p class="acc-muted">See your bookings{{ $r->allows('leisure') ? ', book' : '' }}{{ $r->allows('loyalty') ? ', your loyalty card' : '' }}{{ $r->allows('members') ? ' and manage your membership' : '' }}.</p>
    <form method="post" action="{{ route('public.account.login.post', $r) }}">@csrf
      <label class="acc-f"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
      <label class="acc-f"><span>Password</span><input type="password" name="password" required autocomplete="current-password"></label>
      <button class="acc-btn">Sign in</button>
    </form>
    <p><a href="{{ route('public.account.forgot', $r) }}">Forgotten your password?</a></p>
  </section>
  <section class="acc-card">
    <h2>New here?</h2>
    <p class="acc-muted">Create an account with the email you booked with, and your bookings will be waiting.</p>
    <form method="post" action="{{ route('public.account.register', $r) }}">@csrf
      <label class="acc-f"><span>Your name</span><input name="name" value="{{ old('name') }}" required autocomplete="name"></label>
      <label class="acc-f"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
      <label class="acc-f"><span>Mobile <small>(optional)</small></span><input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel"></label>
      <label class="acc-f"><span>Choose a password <small>(8 or more characters, with letters and numbers)</small></span><input type="password" name="password" required autocomplete="new-password"></label>
      <label class="acc-f"><span>Type it again</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
      <label class="acc-check"><input type="checkbox" name="marketing" value="1"> Send me news and offers from {{ $r->name }}</label>
      <button class="acc-btn">Create my account</button>
    </form>
    <p class="acc-muted" style="font-size:13px">We’ll email you a link to confirm it’s you before the account opens.</p>
  </section>
</div>
@endsection
