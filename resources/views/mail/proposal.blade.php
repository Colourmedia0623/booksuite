@php
  // The client's proposal for a wedding, conference or function.
  $S = \App\Support\MailStyle::for($r);
  $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $money = fn ($p) => \App\Models\Booking::money((int) $p, $r);
  $heading = __('Your proposal for ') . $f->title;
  $first = $f->payments->whereNull('paid_at')->first();
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $f->typeLabel(), 'title' => $heading, 'preheader' => $fd($f->date, 'l j F Y') . ' · ' . $f->guests . ' guests · ' . $money($f->total())])
@section('body')
  <tr><td style="padding:34px 40px 30px">
    <h1 style="{{ $S['h1'] }}">{{ $heading }}</h1>
    <p style="{{ $S['p'] }}">{{ __('Dear :v1,', ['v1' => (\App\Support\Wording::greetName((string) $f->client_name))]) }}</p>
    @if ($note)<p style="{{ $S['p'] }};white-space:pre-line">{{ $note }}</p>@else<p style="{{ $S['p'] }}">{{ __('Thank you for thinking of :v1. Here is our proposal. Everything is in the link below, where you can accept it online.', ['v1' => ($r->name)]) }}</p>@endif
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0;border-top:1px solid {{ $S['line'] }}">
      @foreach ([['Date', $fd($f->date, 'l j F Y')], ['Times', $f->starts ? $f->starts . ($f->ends ? '–' . $f->ends : '') : 'To agree'], ['Guests', $f->guests], ['Room', $f->space?->name ?? 'To agree'], ['Total', $money($f->total()) . ' including VAT']] + ($first ? [5 => [$first->label, $money($first->amount_pence) . ($first->due_on ? ', due ' . $fd($first->due_on, 'j M Y') : '')]] : []) as [$l, $v])
        <tr><td style="{{ $S['lbl'] }};padding:9px 0;border-bottom:1px solid {{ $S['line'] }}">{{ $l }}</td><td style="{{ $S['val'] }};padding:9px 0;border-bottom:1px solid {{ $S['line'] }};text-align:right">{{ $v }}</td></tr>
      @endforeach
    </table>
    <p style="margin:24px 0 8px"><a href="{{ $f->proposalUrl() }}" style="{{ $S['btn'] }}">{{ __('See and accept the proposal') }}</a></p>
    <p style="{{ $S['p'] }};font-size:13px;color:{{ $S['muted'] }}">{{ __('Want to change anything? Just reply to this email.') }}</p>
  </td></tr>
@endsection
