@php
  // Membership emails: welcome, renewal coming up, payment failed.
  $S = \App\Support\MailStyle::for($r);
  $f = fn ($d, $x) => $d->format(\App\Support\Region::fmt($x));
  $money = fn ($p) => \App\Models\Booking::money((int) $p, $r);
  $acct = route('public.account.membership', $r);
  if ($kind === 'welcome') {
      [$kicker, $heading, $text] = [__('Welcome'), __('Welcome to ') . $m->plan->name, __('Thank you for joining. Your membership number is ') . $m->number . __(' and it runs until ') . $f($m->renews_on, 'j F Y') . ($m->pay_method === 'card' ? __(', then renews automatically.') : '.')];
  } elseif ($kind === 'renew') {
      [$kicker, $heading, $text] = [__('Membership'), __('Your membership renews soon'), __('Your ') . $m->plan->name . __(' membership renews on ') . $f($m->renews_on, 'l j F') . ' (' . $money($m->price_pence) . __(' for the next ') . ($m->plan->period === 'year' ? 'year' : 'month') . '). ' . ($m->pay_method === 'link' ? __('You can pay in your account now.') : __('Please pay at reception on your next visit.'))];
  } else {
      [$kicker, $heading, $text] = [__('Membership'), __('Your payment didn’t go through'), __('We couldn’t take the payment for your ') . $m->plan->name . __(' membership. We’ll try again over the next few days. To avoid losing your membership, please check or change your card in your account.')];
  }
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $kicker, 'title' => $heading, 'preheader' => $heading])
@section('body')
  <tr><td style="padding:34px 40px 30px">
    <h1 style="{{ $S['h1'] }}">{{ $heading }}</h1>
    <p style="{{ $S['p'] }}">{{ __('Dear :v1,', ['v1' => (\App\Support\Wording::greetName((string) $m->guest->name))]) }}</p>
    <p style="{{ $S['p'] }}">{{ $text }}</p>
    @if ($kind === 'welcome' && $m->plan->benefits())
      <p style="{{ $S['p'] }};font-weight:700;margin-bottom:4px">{{ __('What you get') }}</p>
      <ul style="{{ $S['p'] }};margin-top:0">@foreach ($m->plan->benefits() as $b)<li>{{ $b }}</li>@endforeach</ul>
    @endif
    <p style="margin:24px 0 8px"><a href="{{ $acct }}" style="{{ $S['btn'] }}">{{ $kind === 'renew' && $m->pay_method === 'link' ? __('Pay in my account') : __('Open my account') }}</a></p>
    @if ($kind === 'welcome' && ! $m->guest->hasAccount())<p style="{{ $S['p'] }};font-size:13px;color:{{ $S['muted'] }}">{{ __('New to your account? Use “New here?” with this email address to set your password.') }}</p>@endif
  </td></tr>
@endsection
