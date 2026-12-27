@php
  // Group enquiries: the acknowledgement, and the venue's reply.
  $S = \App\Support\MailStyle::for($r);
  $fmt = fn ($d, $f) => $d->format(\App\Support\Region::fmt($f));
  if ($kind === 'ack') {
      $w ??= \App\Support\Wording::email($r, 'enquiry_ack', ['name' => $e->name, 'party' => $e->party, 'date' => $fmt($e->date, 'l j F'), 'restaurant' => $r->name]);
      $heading = $w['heading']; $kicker = __('Group enquiry');
  } else {
      $heading = __('About your group booking'); $kicker = __('Group booking');
  }
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $kicker, 'title' => $heading, 'preheader' => $heading . ': ' . $e->party . ' people, ' . $fmt($e->date, 'D j M')])
@section('body')
  <tr><td style="padding:34px 40px 8px">
    <h1 style="{{ $S['h1'] }}">{{ $heading }}</h1>
    <p style="{{ $S['p'] }}">{{ __('Dear :v1,', ['v1' => (\App\Support\Wording::greetName((string) $e->name))]) }}</p>
    @if ($kind === 'ack')@if ($w['text'])<p style="{{ $S['p'] }};white-space:pre-line">{{ $w['text'] }}</p>@endif
    @else<div style="{{ $S['p'] }};white-space:pre-line">{{ $text }}</div>@endif
  </td></tr>
  <tr><td style="padding:18px 40px 6px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid {{ $S['line'] }};border-radius:10px">
      <tr>
        <td width="50%" valign="top" style="padding:18px 20px;border-right:1px solid {{ $S['line'] }}"><div style="{{ $S['lbl'] }}">{{ __('Date') }}</div><div style="{{ $S['val'] }}">{{ $fmt($e->date, 'l j F Y') }}</div>@if ($e->time)<div style="font-size:13px;color:{{ $S['muted'] }}">{{ __('Around :v1', ['v1' => ($e->time)]) }}</div>@endif</td>
        <td width="50%" valign="top" style="padding:18px 20px"><div style="{{ $S['lbl'] }}">{{ __('Group') }}</div><div style="{{ $S['val'] }}">{{ __(':v1 people', ['v1' => ($e->party)]) }}</div>@if ($e->occasion)<div style="font-size:13px;color:{{ $S['muted'] }}">{{ $e->occasion }}</div>@endif</td>
      </tr>
    </table>
  </td></tr>
  <tr><td align="center" style="padding:28px 40px 8px">
    @if (! empty($menu))<a href="{{ $r->menuUrl() }}#menu-{{ $menu->id }}" style="{{ $S['btn'] }}">{{ __('See the :v1', ['v1' => ($menu->name)]) }}</a><div style="height:10px;line-height:10px">{{ __('') }}</div>@endif
    <div style="font-size:13px;color:{{ $S['muted'] }}">{{ __(':v1Reply to this email to talk to us.', ['v1' => ($kind === 'ack' ? 'We’ll be in touch soon. ' : '')]) }}</div>
  </td></tr>
  @include('mail.pro-contact', ['S' => $S])
@endsection
