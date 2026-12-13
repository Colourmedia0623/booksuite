{{-- Professional email frame for guests: header in the venue's colours (logo or name), optional photo, then @section('body'). Needs $r, $kicker, $title; optional $hero (photo URL), $preheader, $unsubscribe. --}}
@php
  $D = $r->emailDesign(); $st = $D['style'];
  $accent = $st['accent']; $accentInk = $st['accentInk'];
  $font = "-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
  $line = '#e7e3dc';
@endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><title>{{ $title }}</title></head>
<body style="margin:0;padding:0;background:#f1efea;font-family:{{ $font }};color:#1f2420;-webkit-font-smoothing:antialiased">
@if (! empty($preheader))<div style="display:none;max-height:0;overflow:hidden;opacity:0">{{ $preheader }}</div>@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1efea"><tr><td align="center" style="padding:32px 12px">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid {{ $line }}">
  <tr><td align="center" style="background:{{ $accent }};padding:26px 32px">
    @if ($D['logo'])<img src="{{ $D['logo'] }}" alt="{{ $r->name }}" style="max-height:56px;max-width:220px;display:block;margin:0 auto">
    @else<div style="font-size:20px;letter-spacing:.22em;text-transform:uppercase;color:{{ $accentInk }};font-weight:600">{{ $r->name }}</div>@endif
    @if ($kicker)<div style="font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:{{ $accentInk }};opacity:.8;margin-top:8px">{{ $kicker }}</div>@endif
  </td></tr>
  @if (! empty($hero))<tr><td style="padding:0;line-height:0"><img src="{{ $hero }}" alt="" width="600" style="width:100%;max-width:600px;height:auto;display:block"></td></tr>@endif
  @yield('body')
</table>
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px"><tr><td align="center" style="padding:18px 12px 0;font-size:12px;line-height:1.6;color:#8a8f86">
  {{ $r->legalLine() }}@if ($r->privacyUrl()) · <a href="{{ $r->privacyUrl() }}" style="color:#8a8f86">Privacy notice</a>@endif @if (! empty($unsubscribe)) · <a href="{{ $unsubscribe }}" style="color:#8a8f86">Unsubscribe from news and offers</a>@endif<br>
  Sent by BookSuite on behalf of {{ $r->name }}.
</td></tr></table>
</td></tr></table>
</body></html>
