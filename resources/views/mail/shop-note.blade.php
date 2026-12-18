@php $S = \App\Support\MailStyle::for($r); $m = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $kind === 'back' ? 'Back in stock' : 'Your basket', 'title' => $heading, 'preheader' => $heading])
@section('body')
  <tr><td style="padding:34px 40px 8px">
    <h1 style="{{ $S['h1'] }}">{{ $heading }}</h1>
    <p style="{{ $S['p'] }}">{{ $text }}</p>
    @if (! empty($photo))<p style="margin:16px 0"><img src="{{ $photo }}" alt="" width="260" style="max-width:100%;border-radius:10px;display:block"></p>@endif
    @if ($o)
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:12px 0;border-top:1px solid {{ $S['line'] }}">
        @foreach ($o->items as $i)<tr><td style="padding:8px 0;border-bottom:1px solid {{ $S['line'] }}">{{ $i->qty }} × {{ $i->name }}@if ($i->options)<br><span style="color:#777;font-size:13px">{{ implode(', ', $i->options) }}</span>@endif</td><td align="right" style="padding:8px 0;border-bottom:1px solid {{ $S['line'] }}">{{ $m($i->unit_pence * $i->qty) }}</td></tr>@endforeach
      </table>
    @endif
    <p style="margin:24px 0 8px"><a href="{{ $button[1] }}" style="{{ $S['btn'] }}">{{ $button[0] }}</a></p>
  </td></tr>
@endsection
