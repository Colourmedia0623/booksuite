@php
  // A table has come up for someone on the waiting list.
  $S = \App\Support\MailStyle::for($r);
  $words ??= \App\Support\Wording::email($r, 'waitlist', ['name' => $w->name, 'restaurant' => $r->name, 'party' => $w->party, 'when' => $when]);
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => 'A table is free', 'title' => $words['heading'], 'preheader' => $words['heading']])
@section('body')
  <tr><td style="padding:34px 40px 8px">
    <h1 style="{{ $S['h1'] }}">{{ $words['heading'] }}</h1>
    <p style="{{ $S['p'] }}">{{ __('Dear :v1,', ['v1' => (\App\Support\Wording::greetName((string) $w->name))]) }}</p>
    @if ($words['text'])<p style="{{ $S['p'] }};white-space:pre-line">{{ $words['text'] }}</p>@endif
  </td></tr>
  <tr><td style="padding:18px 40px 6px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid {{ $S['line'] }};border-radius:10px"><tr>
      <td width="50%" valign="top" style="padding:18px 20px;border-right:1px solid {{ $S['line'] }}"><div style="{{ $S['lbl'] }}">{{ __('When') }}</div><div style="{{ $S['val'] }}">{{ $when }}</div></td>
      <td width="50%" valign="top" style="padding:18px 20px"><div style="{{ $S['lbl'] }}">{{ __('Guests') }}</div><div style="{{ $S['val'] }}">{{ $w->party }} {{ $w->party === 1 ? 'person' : 'people' }}</div></td>
    </tr></table>
  </td></tr>
  <tr><td align="center" style="padding:28px 40px 8px">
    <a href="{{ $url }}" style="{{ $S['btn'] }}">{{ __('Book this table') }}</a>
    <div style="font-size:13px;color:{{ $S['muted'] }};margin-top:12px">{{ __('Tables go fast, so book soon. No longer need it? Just ignore this email.') }}</div>
  </td></tr>
  @include('mail.pro-contact', ['S' => $S, 'directions' => true])
@endsection
