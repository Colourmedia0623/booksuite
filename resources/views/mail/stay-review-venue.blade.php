@php $S = \App\Support\MailStyle::for($r); @endphp
@extends('mail.pro', ['r' => $r, 'kicker' => 'New review', 'title' => $rv->rating . ' out of 5 for ' . ($rv->type?->name ?? 'a stay'), 'preheader' => $rv->title ?: mb_substr($rv->body, 0, 80)])
@section('body')
  <tr><td style="padding:34px 40px 8px">
    <h1 style="{{ $S['h1'] }}">{{ str_repeat('★', $rv->rating) }}{{ str_repeat('☆', 5 - $rv->rating) }} · {{ $rv->type?->name }}</h1>
    @if ($rv->title)<p style="{{ $S['p'] }}"><b>{{ $rv->title }}</b></p>@endif
    <p style="{{ $S['p'] }}">{!! nl2br(e($rv->body)) !!}</p>
    <p style="{{ $S['p'] }};color:#6b7068">{{ $rv->name }}@if ($rv->town), {{ $rv->town }}@endif</p>
    <p style="{{ $S['p'] }}">It’s on your website now. To hide it or reply, go to Rooms and stays › Reviews in BookSuite.</p>
  </td></tr>
@endsection
