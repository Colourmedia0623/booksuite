@php
  // To the client: an instalment is coming up, due today, or overdue. Sent automatically.
  $S = \App\Support\MailStyle::for($r);
  $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $money = fn ($x) => \App\Models\Booking::money((int) $x, $r);
  $title = ['before' => __('Your next payment is coming up'), 'due' => __('A payment is due today'), 'late' => __('A payment is overdue')][$stage];
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $f->typeLabel(), 'title' => $title, 'preheader' => $p->label . ': ' . $money($p->amount_pence)])
@section('body')
  <tr><td style="padding:34px 40px 30px">
    <h1 style="{{ $S['h1'] }}">{{ $title }}</h1>
    <p style="{{ $S['p'] }}">Hi {{ \Illuminate\Support\Str::before($f->client_name, ' ') }}, this is a reminder about <b>{{ $f->title }}</b> on {{ $fd($f->date, 'l j F Y') }}.</p>
    <p style="{{ $S['p'] }}"><b>{{ $p->label }}: {{ $money($p->amount_pence) }}</b>, {{ $stage === 'before' ? 'due by ' . $fd($p->due_on, 'j F Y') : ($stage === 'due' ? 'due today' : 'which was due on ' . $fd($p->due_on, 'j F Y')) }}.</p>
    <p style="{{ $S['p'] }}">{{ $online ? 'You can pay it by card, or pay any other amount towards your balance, from your planning page.' : 'Your planning page shows everything paid and still to pay.' }}</p>
    <p style="margin:24px 0 8px"><a href="{{ route('public.proposal', [$r, $f->token, 'tab' => 'pay']) }}" style="{{ $S['btn'] }}">{{ $online ? 'Pay now' : 'See your payments' }}</a></p>
    <p style="{{ $S['p'] }};font-size:13px;color:#777">Already paid? Thank you. It may take a day to show.</p>
  </td></tr>
@endsection
