@php
  // To the client: the venue replied to their message in the portal.
  $S = \App\Support\MailStyle::for($r);
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $f->typeLabel(), 'title' => 'A reply from ' . $r->name, 'preheader' => \Illuminate\Support\Str::limit($m->body, 90)])
@section('body')
  <tr><td style="padding:34px 40px 30px">
    <h1 style="{{ $S['h1'] }}">A reply about {{ $f->title }}</h1>
    <p style="{{ $S['p'] }};white-space:pre-line">{{ $m->body }}</p>
    <p style="margin:24px 0 8px"><a href="{{ route('public.proposal', [$r, $f->token, 'tab' => 'messages']) }}" style="{{ $S['btn'] }}">Reply in your planning page</a></p>
  </td></tr>
@endsection
