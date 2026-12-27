@php
  // To the venue: a proposal accepted, or a payment made.
  $S = \App\Support\MailStyle::for($r);
  $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $money = fn ($x) => \App\Models\Booking::money((int) $x, $r);
  $heading = $kind === 'paid' ? $f->client_name . __(' paid ') . $money($p->amount_pence) : $f->client_name . __(' accepted the proposal');
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $f->typeLabel(), 'title' => $heading, 'preheader' => $f->title])
@section('body')
  <tr><td style="padding:34px 40px 30px">
    <h1 style="{{ $S['h1'] }}">{{ $heading }}</h1>
    <p style="{{ $S['p'] }}"><b>{{ $f->title }}</b>, {{ $fd($f->date, 'l j F Y') }}, {{ $f->guests }} guests{{ $f->space ? ' in ' . $f->space->name : '' }}.</p>
    <p style="{{ $S['p'] }}">{{ $kind === 'paid' ? $p->label . ' paid online.' : 'It’s now confirmed.' }} Total {{ $money($f->total()) }}, paid so far {{ $money($f->paid()) }}.</p>
    <p style="margin:24px 0 8px"><a href="{{ route('app.functions.show', [$r, $f]) }}" style="{{ $S['btn'] }}">Open in BookSuite</a></p>
  </td></tr>
@endsection
