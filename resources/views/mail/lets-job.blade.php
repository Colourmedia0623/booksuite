@php $S = \App\Support\MailStyle::for($r); @endphp
@extends('mail.pro', ['r' => $r, 'kicker' => 'Job reported', 'title' => $j->title, 'preheader' => ($j->type?->name ?? '') . ': ' . $j->title])
@section('body')
  <tr><td style="padding:34px 40px 8px">
    <h1 style="{{ $S['h1'] }}">{{ $j->title }}</h1>
    <p style="{{ $S['p'] }}"><b>{{ $j->type?->name }}</b> · {{ \App\Models\StayJob::URGENCY[$j->urgency] ?? '' }} · reported by {{ $j->owner?->name ?? 'staff' }}</p>
    @if ($j->body)<p style="{{ $S['p'] }}">{!! nl2br(e($j->body)) !!}</p>@endif
    <p style="{{ $S['p'] }}">Track it in BookSuite under Holiday lets › Jobs. Your note there shows on the owner’s pages.</p>
  </td></tr>
@endsection
