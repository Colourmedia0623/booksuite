@php
  // Emails to diners about a table booking. The wording (heading, text) comes from the venue's Emails & texts settings.
  $w ??= \App\Support\Wording::email($r, $kind, \App\Support\Wording::bookingVars($b));
  $D = $r->emailDesign(); $accent = $D['style']['accent']; $accentInk = $D['style']['accentInk'];
  $ink = '#1f2420'; $muted = '#6b7068'; $line = '#e7e3dc'; $soft = '#f6f4ef';
  $font = "-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
  $money = fn ($p) => \App\Models\Booking::money((int) $p);
  $fmt = fn ($d, $f) => $d->format(\App\Support\Region::fmt($f));
  $live = in_array($kind, ['confirmed', 'requested', 'reminder', 'preorder'], true);
  $kicker = ['confirmed' => __('Booking confirmation'), 'requested' => __('Booking request'), 'reminder' => __('Booking reminder'), 'preorder' => __('Your set menu'),
    'cancelled_by_you' => __('Cancellation'), 'cancelled_by_venue' => __('Cancellation'), 'thanks' => __('Thank you')][$kind] ?? '';
  $addr = collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ');
  $map = $addr ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($r->name . ', ' . $addr) : null;
  $first = \App\Support\Wording::greetName((string) $b->name);
  $btn = 'display:inline-block;background:' . $accent . ';color:' . $accentInk . ';text-decoration:none;font-weight:700;font-size:15px;padding:14px 28px;border-radius:8px;font-family:' . $font;
  $btn2 = 'display:inline-block;background:#ffffff;color:' . $ink . ';text-decoration:none;font-weight:600;font-size:14px;padding:12px 22px;border-radius:8px;border:1px solid ' . $line . ';font-family:' . $font;
  $lbl = 'font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:' . $muted . ';padding-bottom:4px';
  $val = 'font-size:15px;color:' . $ink . ';font-weight:600;line-height:1.4';
  if ($kind === 'thanks' && $b->guest?->marketing_opt_in) { $unsubscribe = $b->guest->unsubscribeUrl(); }
  $b->loadMissing('event', 'menu', 'table.area');
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $kicker, 'title' => $w['heading'], 'hero' => $live ? $D['photo'] : null, 'unsubscribe' => $unsubscribe ?? null,
  'preheader' => $w['heading'] . ': ' . $fmt($b->starts_at, 'D j M') . ' at ' . $b->starts_at->format('H:i') . ', ' . $b->party . ' ' . ($b->party === 1 ? 'person' : 'people') . '.'])
@section('body')
  <tr><td style="padding:34px 40px 8px">
    <h1 style="margin:0 0 14px;font-size:26px;line-height:1.25;font-weight:700;color:{{ $ink }}">{{ $w['heading'] }}</h1>
    <p style="margin:0 0 6px;font-size:15px;line-height:1.6">{{ __('Dear :v1,', ['v1' => ($first)]) }}</p>
    @if ($w['text'])<p style="margin:0;font-size:15px;line-height:1.6;white-space:pre-line">{{ $w['text'] }}</p>@endif
  </td></tr>

  @if ($kind !== 'thanks')
  <tr><td style="padding:20px 40px 6px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid {{ $line }};border-radius:10px">
      @if ($b->event)<tr><td colspan="2" style="padding:16px 20px;border-bottom:1px solid {{ $line }}"><div style="{{ $lbl }}">{{ __('Event') }}</div><div style="{{ $val }}">{{ $b->event->title }}</div></td></tr>@endif
      <tr>
        <td width="50%" valign="top" style="padding:18px 20px;border-right:1px solid {{ $line }}"><div style="{{ $lbl }}">{{ __('Date') }}</div><div style="{{ $val }}">{{ $fmt($b->starts_at, 'l j F Y') }}</div></td>
        <td width="50%" valign="top" style="padding:18px 20px"><div style="{{ $lbl }}">{{ __('Time') }}</div><div style="{{ $val }}">{{ $b->starts_at->format('H:i') }}</div>@if ($b->ends_at && ! $b->event)<div style="font-size:13px;color:{{ $muted }}">{{ __('Table until :v1', ['v1' => ($b->ends_at->format('H:i'))]) }}</div>@endif</td>
      </tr>
      <tr>
        <td valign="top" style="padding:18px 20px;border-top:1px solid {{ $line }};border-right:1px solid {{ $line }}"><div style="{{ $lbl }}">{{ __('Guests') }}</div><div style="{{ $val }}">{{ $b->party }} {{ $b->party === 1 ? 'person' : 'people' }}</div></td>
        <td valign="top" style="padding:18px 20px;border-top:1px solid {{ $line }}"><div style="{{ $lbl }}">{{ $b->menu_id && $b->menu ? __('Menu') : __('Booking for') }}</div><div style="{{ $val }}">{{ $b->menu_id && $b->menu ? $b->menu->label() : $b->name }}</div>@if ($b->table?->area && $kind !== 'requested')<div style="font-size:13px;color:{{ $muted }}">{{ $b->table->area->name }}</div>@endif</td>
      </tr>
    </table>
  </td></tr>
  @endif

  @php
    $notes = [];
    if ($kind === 'requested') { $notes[] = __('This is a request: we’ll email you as soon as it’s confirmed.'); }
    if ($b->paid === 'refunded') { $notes[] = __('Your deposit of ') . $money($b->deposit_pence) . __(' has been refunded. It can take 5–10 working days to reach your account.'); }
    elseif ($b->paid === 'kept' && $kind === 'cancelled_by_you') { $notes[] = __('As this was less than ') . $r->setting('refund_hours') . __(' hours before the booking, the deposit of ') . $money($b->deposit_pence) . __(' isn’t refundable.'); }
    elseif ($b->paid === 'paid' && $live) { $notes[] = ($b->event ? __('Tickets paid: ') : __('Deposit paid: ')) . $money($b->deposit_pence) . '.' . ($b->event ? '' : ' Cancel at least ' . $r->setting('refund_hours') . __(' hours before for a full refund.')); }
    if ($kind === 'confirmed' && $b->menu_id && $b->menu) { $notes[] = __('We’re serving our ') . $b->menu->label() . __('. Please choose everyone’s food before you come.'); }
    if ($b->notes && $live && in_array($b->source, \App\Models\Booking::ONLINE, true)) { $notes[] = __('Your notes: “') . \Illuminate\Support\Str::limit($b->notes, 200) . '”'; }
    if ($r->setting('policy') && in_array($kind, ['confirmed', 'requested'], true)) { $notes[] = $r->setting('policy'); }
  @endphp
  @if ($notes)
  <tr><td style="padding:20px 40px 4px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $soft }};border-radius:10px"><tr><td style="padding:16px 20px;font-size:14px;line-height:1.6;color:{{ $ink }}">
      <div style="font-weight:700;margin-bottom:6px">{{ __('Good to know') }}</div>
      @foreach ($notes as $n)<div style="margin:3px 0">• {{ $n }}</div>@endforeach
    </td></tr></table>
  </td></tr>
  @endif

  <tr><td align="center" style="padding:28px 40px 8px">
    @switch($kind)
      @case('reminder')
        <a href="{{ $b->manageUrl() }}?confirm=1" style="{{ $btn }}">{{ __('Yes, I’m coming') }}</a>
        <div style="height:10px;line-height:10px">{{ __('') }}</div><a href="{{ $b->manageUrl() }}" style="{{ $btn2 }}">{{ __('Change or cancel') }}</a>
        @break
      @case('preorder')
        <a href="{{ $b->preorderUrl() }}" style="{{ $btn }}">{{ __('Choose the food') }}</a>
        @break
      @case('confirmed')
      @case('requested')
        <a href="{{ $b->manageUrl() }}" style="{{ $btn }}">{{ __('Manage your booking') }}</a>
        @if ($kind === 'confirmed' && $b->menu_id && $b->menu)<div style="height:10px;line-height:10px">{{ __('') }}</div><a href="{{ $b->preorderUrl() }}" style="{{ $btn2 }}">{{ __('Choose the food') }}</a>@endif
        <div style="font-size:12.5px;color:{{ $muted }};margin-top:12px">{{ __('Change the time or number of people, or cancel, from your booking page.') }}</div>
        @break
      @case('thanks')
        @if ($r->setting('review_url'))<p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:{{ $ink }}">{{ __('If you have a minute, a quick review helps a small business more than you’d think.') }}</p><a href="{{ $r->setting('review_url') }}" style="{{ $btn }}">{{ __('Leave a review') }}</a><div style="height:10px;line-height:10px">{{ __('') }}</div>@endif
        <a href="{{ $r->publicUrl() }}" style="{{ $r->setting('review_url') ? $btn2 : $btn }}">{{ __('Book your next visit') }}</a>
        @if ($r->takesTips())<div style="font-size:13px;color:{{ $muted }};margin-top:14px">{{ __('Want to thank the team?') }} <a href="{{ route('public.tip', [$r, 'src' => 'email', 'b' => $b->token]) }}" style="color:{{ $accent }}">{{ __('Leave a tip') }}</a></div>@endif
        @break
      @default
        <a href="{{ $r->publicUrl() }}" style="{{ $btn }}">{{ __('Book another time') }}</a>
    @endswitch
  </td></tr>

  <tr><td style="padding:26px 40px 30px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid {{ $line }}"><tr><td style="padding-top:20px;font-size:14px;line-height:1.6;color:{{ $ink }}">
      <div style="font-weight:700;margin-bottom:4px">{{ $r->name }}</div>
      @if ($addr)<div style="color:{{ $muted }}">{{ $addr }}</div>@endif
      @if ($r->phone)<div style="color:{{ $muted }}"><a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}" style="color:{{ $muted }};text-decoration:none">{{ $r->phone }}</a>@if ($r->email) · <a href="mailto:{{ $r->email }}" style="color:{{ $muted }};text-decoration:none">{{ $r->email }}</a>@endif</div>@endif
      @if ($map && $live)<div style="margin-top:8px"><a href="{{ $map }}" style="color:{{ $accent }};font-weight:600;text-decoration:none">{{ __('Get directions →') }}</a></div>@endif
    </td></tr></table>
  </td></tr>
@endsection
