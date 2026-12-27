@php
  // Guest emails about a stay: confirmed, reminder, cancelled. Its own layout, in the venue's colours and logo.
  $D = $r->emailDesign(); $st = $D['style'];
  $accent = $st['accent']; $accentInk = $st['accentInk'];
  $ink = '#1f2420'; $muted = '#6b7068'; $line = '#e7e3dc'; $soft = '#f6f4ef';
  $font = "-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
  $m = fn ($p) => \App\Models\Booking::money((int) $p);
  $s->loadMissing('type', 'unit', 'charges', 'tableBookings', 'package');
  $tables = $s->tableBookings->whereNotIn('status', ['cancelled', 'no_show']);
  $fmt = fn ($d, $f) => $d->format(\App\Support\Region::fmt($f));
  $photo = ($s->type?->photos[0] ?? null) ? \Illuminate\Support\Facades\Storage::disk('public')->url($s->type->photos[0]) : $D['photo'];
  $guests = $s->adults . __(' adult') . ($s->adults === 1 ? '' : 's') . ($s->children ? ', ' . $s->children . __(' child') . ($s->children === 1 ? '' : 'ren') : '') . ($s->pets ? ', ' . ($s->pets === 1 ? '1 dog' : $s->pets . __(' dogs')) : '');
  $nights = $s->nightCount();
  $addr = collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ');
  $map = $addr ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($r->name . ', ' . $addr) : null;
  $first = \App\Support\Wording::greetName((string) $s->name);
  $live = in_array($kind, ['confirmed', 'reminder', 'balance', 'deposit_returned'], true);
  $title = ['balance' => __('Your balance is due'), 'deposit_returned' => __('Your deposit is on its way back'), 'confirmed' => __('Your stay is confirmed'), 'reminder' => __('We’ll see you soon'), 'cancelled' => __('Your stay has been cancelled'), 'cancelled_by_you' => __('Your stay has been cancelled')][$kind] ?? __('Your stay');
  $kicker = ['balance' => __('Payment reminder'), 'deposit_returned' => __('Damage deposit'), 'confirmed' => __('Booking confirmation'), 'reminder' => __('Your stay is coming up'), 'cancelled' => __('Cancellation'), 'cancelled_by_you' => __('Cancellation')][$kind] ?? '';
  $intro = [
    'balance' => __('The balance for your stay at ') . $r->name . ', ' . $m(max(0, $s->balance()) + ($s->damage_status === 'due' ? (int) $s->damage_pence : 0)) . ($s->damage_status === 'due' && $s->damage_pence ? __(' including the refundable damage deposit') : '') . ', is due by ' . ($s->balance_due_on ? $s->balance_due_on->format(\App\Support\Region::fmt('l j F')) : __('your arrival')) . __('. You can pay it securely online with the button below.'),
    'deposit_returned' => __('Thank you for staying with us. We’ve returned ') . $m(max(0, $s->damage_held_pence - $s->damage_kept_pence)) . __(' of your damage deposit to your card') . ($s->damage_kept_pence ? __(' and kept ') . $m($s->damage_kept_pence) . ($s->damage_note ? ': ' . $s->damage_note : '') : '') . '. It can take a few days to show.',
    'confirmed' => __('Thank you for booking with ') . $r->name . __('. Your room is reserved and we look forward to welcoming you.'),
    'reminder' => __('Your stay with us is almost here. Everything you need for your arrival is below.'),
    'cancelled' => __('Your stay with ') . $r->name . __(' has been cancelled. If you weren’t expecting this, please get in touch with us.'),
    'cancelled_by_you' => __('As you asked, we’ve cancelled your stay with ') . $r->name . __('. We hope to welcome you another time.'),
  ][$kind] ?? '';
  $btn = 'display:inline-block;background:' . $accent . ';color:' . $accentInk . ';text-decoration:none;font-weight:700;font-size:15px;padding:14px 28px;border-radius:8px;font-family:' . $font;
  $btn2 = 'display:inline-block;background:#ffffff;color:' . $ink . ';text-decoration:none;font-weight:600;font-size:14px;padding:12px 22px;border-radius:8px;border:1px solid ' . $line . ';font-family:' . $font;
  $lbl = 'font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:' . $muted . ';padding-bottom:4px';
  $val = 'font-size:15px;color:' . $ink . ';font-weight:600;line-height:1.4';
  $refunded = (int) $s->charges->where('kind', 'refund')->sum('amount_pence');
@endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><title>{{ $title }}</title></head>
<body style="margin:0;padding:0;background:#f1efea;font-family:{{ $font }};color:{{ $ink }};-webkit-font-smoothing:antialiased">
<div style="display:none;max-height:0;overflow:hidden;opacity:0">{{ __(':v1: :v2, :v3 to :v4. Reference :v5.', ['v1' => ($title), 'v2' => ($s->type?->name), 'v3' => ($fmt($s->arrival, 'D j M')), 'v4' => ($fmt($s->departure, 'D j M Y')), 'v5' => ($s->ref)]) }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1efea"><tr><td align="center" style="padding:32px 12px">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid {{ $line }}">

  {{-- Header --}}
  <tr><td align="center" style="background:{{ $accent }};padding:26px 32px">
    @if ($D['logo'])<img src="{{ $D['logo'] }}" alt="{{ $r->name }}" style="max-height:56px;max-width:220px;display:block;margin:0 auto">
    @else<div style="font-size:20px;letter-spacing:.22em;text-transform:uppercase;color:{{ $accentInk }};font-weight:600">{{ $r->name }}</div>@endif
    <div style="font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:{{ $accentInk }};opacity:.8;margin-top:8px">{{ $kicker }}</div>
  </td></tr>

  {{-- Room photo --}}
  @if ($photo && $live)<tr><td style="padding:0;line-height:0"><img src="{{ $photo }}" alt="{{ $s->type?->name }}" width="600" style="width:100%;max-width:600px;height:auto;display:block"></td></tr>@endif

  {{-- Greeting --}}
  <tr><td style="padding:34px 40px 8px">
    <h1 style="margin:0 0 14px;font-size:26px;line-height:1.25;font-weight:700;color:{{ $ink }}">{{ $title }}</h1>
    <p style="margin:0 0 6px;font-size:15px;line-height:1.6;color:{{ $ink }}">{{ __('Dear :v1,', ['v1' => ($first)]) }}</p>
    <p style="margin:0;font-size:15px;line-height:1.6;color:{{ $ink }}">{{ $intro }}</p>
  </td></tr>

  {{-- Reference --}}
  <tr><td style="padding:20px 40px 4px">
    <table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="background:{{ $soft }};border-radius:8px;padding:10px 16px;font-size:13px;color:{{ $muted }}">{{ __('Booking reference') }} <b style="font-size:16px;letter-spacing:.12em;color:{{ $ink }}">{{ $s->ref }}</b></td></tr></table>
  </td></tr>

  {{-- Stay details --}}
  <tr><td style="padding:18px 40px 6px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid {{ $line }};border-radius:10px">
      <tr>
        <td width="50%" valign="top" style="padding:18px 20px;border-bottom:1px solid {{ $line }};border-right:1px solid {{ $line }}"><div style="{{ $lbl }}">{{ __('Check-in') }}</div><div style="{{ $val }}">{{ $fmt($s->arrival, 'D j M Y') }}</div><div style="font-size:13px;color:{{ $muted }}">{{ __('From :v1', ['v1' => ($r->setting('stays_checkin'))]) }}</div></td>
        <td width="50%" valign="top" style="padding:18px 20px;border-bottom:1px solid {{ $line }}"><div style="{{ $lbl }}">{{ __('Check-out') }}</div><div style="{{ $val }}">{{ $fmt($s->departure, 'D j M Y') }}</div><div style="font-size:13px;color:{{ $muted }}">{{ __('By :v1', ['v1' => ($r->setting('stays_checkout'))]) }}</div></td>
      </tr>
      <tr>
        <td valign="top" style="padding:18px 20px;border-right:1px solid {{ $line }}"><div style="{{ $lbl }}">{{ __('Room') }}</div><div style="{{ $val }}">{{ $s->type?->name }}</div>@if ($s->unit)<div style="font-size:13px;color:{{ $muted }}">{{ $s->unit->name }}</div>@endif @if ($s->package)<div style="font-size:13px;color:{{ $muted }}">{{ $s->package->name }}</div>@endif</td>
        <td valign="top" style="padding:18px 20px"><div style="{{ $lbl }}">{{ __('Guests') }}</div><div style="{{ $val }}">{{ $guests }}</div><div style="font-size:13px;color:{{ $muted }}">{{ $nights }} {{ $nights === 1 ? 'night' : 'nights' }}</div></td>
      </tr>
      @if ($s->staying_name)<tr><td colspan="2" style="padding:14px 20px;border-top:1px solid {{ $line }};font-size:14px;color:{{ $ink }}">{{ __('Staying:') }} <b>{{ $s->staying_name }}</b></td></tr>@endif
    </table>
  </td></tr>

  @if ($live)
  {{-- Price --}}
  <tr><td style="padding:22px 40px 4px">
    <div style="font-size:16px;font-weight:700;margin-bottom:10px;color:{{ $ink }}">{{ __('Your booking') }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;color:{{ $ink }}">
      <tr><td style="padding:7px 0;border-bottom:1px solid {{ $line }}">{{ $s->type?->name }}, {{ $nights }} {{ $nights === 1 ? 'night' : 'nights' }}</td><td align="right" style="padding:7px 0;border-bottom:1px solid {{ $line }}">{{ $m($s->room_pence) }}</td></tr>
      @foreach ((array) $s->extras as $x)
        <tr><td style="padding:7px 0;border-bottom:1px solid {{ $line }};{{ ($x['pence'] ?? 0) < 0 ? 'color:#2e7d4f' : '' }}">{{ $x['name'] }}{{ ($x['qty'] ?? 1) > 1 ? ' × ' . $x['qty'] : '' }}@if (! empty($x['note']))<br><span style="font-size:12.5px;color:{{ $muted }}">“{{ $x['note'] }}”</span>@endif</td><td align="right" style="padding:7px 0;border-bottom:1px solid {{ $line }};{{ ($x['pence'] ?? 0) < 0 ? 'color:#2e7d4f' : '' }}">{{ $m($x['pence'] ?? 0) }}</td></tr>
      @endforeach
      @foreach ($s->charges->where('kind', 'charge') as $c)
        <tr><td style="padding:7px 0;border-bottom:1px solid {{ $line }}">{{ $c->description }}</td><td align="right" style="padding:7px 0;border-bottom:1px solid {{ $line }}">{{ $m($c->amount_pence) }}</td></tr>
      @endforeach
      <tr><td style="padding:12px 0 4px;font-size:16px;font-weight:700">{{ __('Total') }}</td><td align="right" style="padding:12px 0 4px;font-size:16px;font-weight:700">{{ $m($s->totalDue()) }}</td></tr>
      @if ($s->paid() > 0)<tr><td style="padding:3px 0;color:{{ $muted }}">{{ __('Paid') }}</td><td align="right" style="padding:3px 0;color:{{ $muted }}">{{ $m($s->paid()) }}</td></tr>@endif
      @if ($s->balance() > 0)<tr><td style="padding:3px 0;color:{{ $muted }}">{{ __('To pay :v1', ['v1' => (in_array($s->pay_mode, ['guarantee', 'arrival'], true) ? 'when you arrive' : 'before you arrive')]) }}</td><td align="right" style="padding:3px 0;color:{{ $muted }}">{{ $m($s->balance()) }}</td></tr>@endif
    </table>
  </td></tr>

  {{-- Good to know --}}
  @php
    $notes = [];
    if ($s->package?->nonrefundable) { $notes[] = __('This rate is non-refundable.'); }
    elseif ($until = $s->freeCancelUntil()) { $notes[] = __('Free cancellation until ') . $fmt($until, 'l j F Y') . '.'; }
    if ($s->pay_mode === 'guarantee') { $notes[] = __('Your card is held to guarantee your stay. It’s only charged if you don’t arrive or cancel late.'); }
    foreach ($tables as $b) { $notes[] = __('Your table in our restaurant: ') . $fmt($b->starts_at, 'l j F') . __(' at ') . $b->starts_at->format('H:i') . __(' for ') . $b->party . '.'; }
    if ($s->special) { $notes[] = 'Your requests: ' . implode(', ', (array) $s->special) . '. We’ll do our best.'; }
    if ($kind === 'reminder' && $r->setting('stays_rules')) { $notes[] = $r->setting('stays_rules'); }
  @endphp
  @if ($notes)
  <tr><td style="padding:20px 40px 4px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $soft }};border-radius:10px"><tr><td style="padding:16px 20px;font-size:14px;line-height:1.6;color:{{ $ink }}">
      <div style="font-weight:700;margin-bottom:6px">{{ __('Good to know') }}</div>
      @foreach ($notes as $n)<div style="margin:3px 0">• {{ $n }}</div>@endforeach
    </td></tr></table>
  </td></tr>
  @endif

  {{-- Buttons --}}
  <tr><td align="center" style="padding:28px 40px 8px">
    <a href="{{ $s->manageUrl() }}" style="{{ $btn }}">{{ $kind === 'balance' ? __('Pay the balance') : __('Manage your booking') }}</a>
    @if (! $tables->count() && $r->online_enabled)<div style="height:10px;line-height:10px">{{ __('') }}</div><a href="{{ $s->manageUrl() }}" style="{{ $btn2 }}">{{ __('Book a table for dinner') }}</a>@endif
    <div style="font-size:12.5px;color:{{ $muted }};margin-top:12px">{{ __('Change your details, add extras or cancel from your booking page.') }}</div>
  </td></tr>
  @else
  <tr><td style="padding:22px 40px 6px;font-size:15px;line-height:1.6;color:{{ $ink }}">
    @if ($refunded)<p style="margin:0 0 10px">{{ __('We’ve refunded') }} <b>{{ $m($refunded) }}</b> {{ __('to your card. It can take 5–10 working days to appear.') }}</p>@endif
    <p style="margin:0">{{ __('We’d love to see you another time.') }}</p>
  </td></tr>
  <tr><td align="center" style="padding:20px 40px 8px"><a href="{{ route('public.stay.search', $r) }}" style="{{ $btn }}">{{ __('Book another stay') }}</a></td></tr>
  @endif

  {{-- Getting here --}}
  <tr><td style="padding:26px 40px 30px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid {{ $line }}"><tr><td style="padding-top:20px;font-size:14px;line-height:1.6;color:{{ $ink }}">
      <div style="font-weight:700;margin-bottom:4px">{{ $r->name }}</div>
      @if ($addr)<div style="color:{{ $muted }}">{{ $addr }}</div>@endif
      @if ($r->phone)<div style="color:{{ $muted }}"><a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}" style="color:{{ $muted }};text-decoration:none">{{ $r->phone }}</a>@if ($r->email) · <a href="mailto:{{ $r->email }}" style="color:{{ $muted }};text-decoration:none">{{ $r->email }}</a>@endif</div>@endif
      @if ($map)<div style="margin-top:8px"><a href="{{ $map }}" style="color:{{ $accent }};font-weight:600;text-decoration:none">{{ __('Get directions →') }}</a></div>@endif
    </td></tr></table>
  </td></tr>
</table>

<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px"><tr><td align="center" style="padding:18px 12px 0;font-size:12px;line-height:1.6;color:#8a8f86">
  {{ $r->legalLine() }}@if ($r->privacyUrl()) · <a href="{{ $r->privacyUrl() }}" style="color:#8a8f86">{{ __('Privacy notice') }}</a>@endif<br>
  {{ __('You’re receiving this because you booked a stay with :v1. Sent by BookSuite on their behalf.', ['v1' => ($r->name)]) }}
</td></tr></table>
</td></tr></table>
</body></html>
