@php
  // To the venue: something the client did in their portal (an add-on, monthly payments).
  $S = \App\Support\MailStyle::for($r);
  $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $money = fn ($x) => \App\Models\Booking::money((int) $x, $r);
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $f->typeLabel(), 'title' => $f->title, 'preheader' => $line])
@section('body')
  <tr><td style="padding:34px 40px 30px">
    <h1 style="{{ $S['h1'] }}">{{ $f->title }}</h1>
    <p style="{{ $S['p'] }}">{{ $line }}</p>
    <p style="{{ $S['p'] }}">{{ $fd($f->date, 'l j F Y') }}. Total now {{ $money($f->fresh(['items', 'payments'])->total()) }}, paid so far {{ $money($f->paid()) }}.</p>
    <p style="margin:24px 0 8px"><a href="{{ route('app.functions.show', [$r, $f]) }}" style="{{ $S['btn'] }}">Open in BookSuite</a></p>
  </td></tr>
@endsection
