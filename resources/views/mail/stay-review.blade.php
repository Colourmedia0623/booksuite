@php
  // After a stay: a thank-you, and a link to review the place.
  $D = $r->emailDesign(); $st = $D['style']; $accent = $st['accent']; $accentInk = $st['accentInk'];
  $font = "-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
  $first = \App\Support\Wording::greetName((string) $s->name);
  $photo = ($s->type?->photos[0] ?? null) ? \Illuminate\Support\Facades\Storage::disk('public')->url($s->type->photos[0]) : $D['photo'];
  $url = route('public.stay.review', $s->token);
@endphp
<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#f3f1ec;font-family:{{ $font }};color:#1f2420">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f1ec"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff">
  @if ($photo)<tr><td><img src="{{ $photo }}" alt="" width="600" style="display:block;width:100%;height:auto;max-height:280px;object-fit:cover"></td></tr>@endif
  <tr><td style="padding:30px 34px">
    <p style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#6b7068;margin:0 0 6px">{{ $r->name }}</p>
    <h1 style="font-size:24px;margin:0 0 14px">{{ __('How was your stay?') }}</h1>
    <p style="font-size:15px;line-height:1.6;margin:0 0 12px">{{ __('Hello :v1,', ['v1' => $first]) }}</p>
    <p style="font-size:15px;line-height:1.6;margin:0 0 22px">{{ __('Thank you for staying at :v1. We hope you had a lovely time. Would you tell other guests about it? It takes a minute and helps us a lot.', ['v1' => $s->type?->name ?? $r->name]) }}</p>
    <p style="margin:0 0 8px"><a href="{{ $url }}" style="display:inline-block;background:{{ $accent }};color:{{ $accentInk }};text-decoration:none;font-weight:700;font-size:15px;padding:14px 28px;border-radius:8px">{{ __('Leave a review') }}</a></p>
    <p style="font-size:13px;color:#6b7068;margin:18px 0 0">{{ __('Thank you — :v1', ['v1' => $r->name]) }}</p>
  </td></tr>
</table></td></tr></table>
</body></html>
