@php
  // Account emails: confirm your email, reset your password.
  $S = \App\Support\MailStyle::for($r);
  [$kicker, $heading, $text, $button] = $kind === 'verify'
      ? ['Your account', 'Confirm your email', 'Click the button to confirm your email and open your ' . $r->name . ' account, where you can see your bookings' . ($r->allows('leisure') ? ', book' : '') . ' and manage your membership. The link works for 24 hours.', 'Confirm my email']
      : ['Your account', 'Choose a new password', 'Someone (we hope you) asked to reset the password for your ' . $r->name . ' account. Click the button to choose a new one. The link works for an hour. If it wasn’t you, you can ignore this email: your password hasn’t changed.', 'Choose a new password'];
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $kicker, 'title' => $heading, 'preheader' => $heading])
@section('body')
  <tr><td style="padding:34px 40px 30px">
    <h1 style="{{ $S['h1'] }}">{{ $heading }}</h1>
    <p style="{{ $S['p'] }}">{{ __('Dear :v1,', ['v1' => (\App\Support\Wording::greetName((string) $g->name))]) }}</p>
    <p style="{{ $S['p'] }}">{{ $text }}</p>
    <p style="margin:24px 0 8px"><a href="{{ $url }}" style="{{ $S['btn'] }}">{{ $button }}</a></p>
    <p style="{{ $S['p'] }};font-size:13px;color:{{ $S['muted'] }}">{{ __('Or copy this link into your browser: :v1', ['v1' => ($url)]) }}</p>
  </td></tr>
@endsection
