@php
  // A spa / golf / court booking made online: the guest's confirmation, or the venue's notice.
  $S = \App\Support\MailStyle::for($r);
  $f = fn ($d, $x) => $d->format(\App\Support\Region::fmt($x));
  $money = fn ($p) => \App\Models\Booking::money((int) $p, $r);
  $area = \App\Support\Leisure::AREAS[$a->area][0] ?? __('Spa');
  $rows = array_filter([
      'What' => $a->service->name . ($a->people > 1 ? __(' for ') . $a->people : ''),
      'When' => $f($a->starts_at, 'l j F Y') . ', ' . $a->starts_at->format('H:i') . '–' . $a->ends_at->format('H:i'),
      'With' => $a->staff?->name,
      'Where' => $a->room ? ($a->room->site ? $a->room->site . ': ' : '') . $a->room->name : null,
      'Price' => $a->price_pence ? $money($a->price_pence) . __(', pay when you arrive') : __('Included'),
      'Reference' => $a->ref,
  ]);
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $kind === 'guest' ? $area : 'New online booking', 'title' => $kind === 'guest' ? 'You’re booked in' : 'New booking: ' . $a->service->name, 'preheader' => $a->service->name . ', ' . $f($a->starts_at, 'D j M') . ' at ' . $a->starts_at->format('H:i')])
@section('body')
  <tr><td style="padding:34px 40px 10px">
    <h1 style="{{ $S['h1'] }}">{{ $kind === 'guest' ? __('You’re booked in') : __('New booking from your website') }}</h1>
    @if ($kind === 'guest')
      <p style="{{ $S['p'] }}">{{ __('Dear :v1,', ['v1' => (\App\Support\Wording::greetName($a->name))]) }}</p>
      <p style="{{ $S['p'] }}">{{ __('Thank you for booking with us. Here are your details. If you need to change or cancel, please get in touch:v1.', ['v1' => ($r->phone ? ' on ' . $r->phone : '')]) }}</p>
    @else
      <p style="{{ $S['p'] }}">{{ $a->name }} · {{ $a->email }} · {{ $a->phone }}</p>
    @endif
  </td></tr>
  <tr><td style="padding:6px 40px 24px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid {{ $S['line'] }};border-radius:10px">
      @foreach ($rows as $k => $v)<tr><td style="padding:12px 16px;border-top:{{ $loop->first ? '0' : '1px solid ' . $S['line'] }};{{ $S['lbl'] }};width:120px">{{ $k }}</td><td style="padding:12px 16px;border-top:{{ $loop->first ? '0' : '1px solid ' . $S['line'] }};font-size:15px;color:{{ $S['ink'] }}">{{ $v }}</td></tr>@endforeach
    </table>
    @if ($a->medical)<p style="{{ $S['p'] }};color:#b3141f;font-weight:700;margin-top:16px">{{ __('Health notes: :v1', ['v1' => ($a->medical)]) }}</p>@endif
    @if ($a->notes)<p style="{{ $S['p'] }};margin-top:8px">{{ __('Notes: :v1', ['v1' => ($a->notes)]) }}</p>@endif
  </td></tr>
@endsection
