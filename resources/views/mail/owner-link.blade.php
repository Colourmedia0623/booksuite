@php $S = \App\Support\MailStyle::for($r); @endphp
@extends('mail.pro', ['r' => $r, 'kicker' => 'Owner pages', 'title' => 'Your owner pages', 'preheader' => 'Your private link to your bookings and statements'])
@section('body')
  <tr><td style="padding:34px 40px 8px">
    <h1 style="{{ $S['h1'] }}">{{ __('Hello :v1', ['v1' => \Illuminate\Support\Str::before(trim((string) $o->name) . ' ', ' ')]) }}</h1>
    <p style="{{ $S['p'] }}">{{ __('Here’s your private link to your owner pages at :v1: your bookings, the year ahead, statements and payouts, and blocking dates for your own stays.', ['v1' => $r->name]) }}</p>
    <p style="margin:24px 0 8px"><a href="{{ $o->portalUrl() }}" style="{{ $S['btn'] }}">{{ __('Open my owner pages') }}</a></p>
    <p style="{{ $S['p'] }};font-size:13px;color:#6b7068">{{ __('Keep this email: the link works whenever you need it. Please don’t forward it.') }}</p>
  </td></tr>
@endsection
