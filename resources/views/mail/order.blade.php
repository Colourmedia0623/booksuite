@php
  // Food orders: placed (receipt) and ready.
  $S = \App\Support\MailStyle::for($r);
  $m = fn ($p) => \App\Models\Booking::money((int) $p);
  if ($kind === 'ready') {
      $w ??= \App\Support\Wording::email($r, 'order_ready', ['number' => $o->number, 'restaurant' => $r->name]);
      $kicker = 'Order ready';
  } elseif ($kind === 'sent') {
      $w ??= \App\Support\Wording::email($r, 'order_sent', ['number' => $o->number, 'restaurant' => $r->name]);
      $kicker = 'On its way';
  } elseif ($kind === 'refunded') {
      $w ??= \App\Support\Wording::email($r, 'order_refunded', ['number' => $o->number, 'restaurant' => $r->name]);
      $kicker = 'Refund';
  } else {
      $w ??= \App\Support\Wording::email($r, 'order_placed', ['name' => $o->name, 'number' => $o->number, 'restaurant' => $r->name]);
      $kicker = 'Order confirmation';
  }
  $how = $o->type === 'kiosk' ? 'We’ll call number ' . $o->number . ' when it’s ready' . ($o->phone ? ', and send you a text.' : '.')
    : ($o->type === 'collection' ? 'Collect it at ' . ($o->whenLabel() ?? 'the time you chose') . '.'
    : (isset($parcel) ? 'Part of your order (' . $parcel->number() . ') has been sent' . ($parcel->carrier ? ' with ' . $parcel->carrier : '') . ' to ' . $parcel->addressLine() . '.' . ($parcel->tracking ? ' Tracking: ' . $parcel->tracking . '.' : '')
    : ($o->type === 'post' ? ($o->dispatched_at ? 'Sent' . ($o->carrier ? ' with ' . $o->carrier : '') . ' to ' : 'We’ll post it to ') . $o->address . ', ' . $o->town . ' ' . $o->postcode . '.' . ($o->tracking ? ' Tracking: ' . $o->tracking . '.' : '')
    : ($o->type === 'delivery' ? 'We’ll deliver it to ' . $o->address . ', ' . $o->postcode . ' at about ' . ($o->whenLabel() ?? 'the time you chose') . '.'
    : 'We’ll bring it to ' . ($o->table?->name ?? 'your table') . '.'))));
  $type = ['collection' => 'Collection', 'delivery' => 'Delivery', 'kiosk' => 'Counter', 'table' => 'At your table', 'post' => 'By post'][$o->type] ?? ucfirst((string) $o->type);
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $kicker, 'title' => $w['heading'], 'preheader' => $w['heading'] . ' · order ' . $o->number])
@section('body')
  <tr><td style="padding:34px 40px 8px">
    <h1 style="{{ $S['h1'] }}">{{ $w['heading'] }}</h1>
    @if ($kind !== 'ready' && $o->name)<p style="{{ $S['p'] }}">Dear {{ \App\Support\Wording::greetName((string) $o->name) }},</p>@endif
    @if ($w['text'])<p style="{{ $S['p'] }};white-space:pre-line">{{ $w['text'] }}</p>@endif
  </td></tr>
  <tr><td style="padding:18px 40px 6px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid {{ $S['line'] }};border-radius:10px"><tr>
      <td width="50%" valign="top" style="padding:18px 20px;border-right:1px solid {{ $S['line'] }}"><div style="{{ $S['lbl'] }}">Order number</div><div style="font-size:22px;font-weight:800;color:{{ $S['ink'] }}">{{ $o->number }}</div></td>
      <td width="50%" valign="top" style="padding:18px 20px"><div style="{{ $S['lbl'] }}">{{ $type }}</div><div style="font-size:14px;line-height:1.5;color:{{ $S['ink'] }}">{{ $kind === 'ready' ? 'Ready now' : $how }}</div></td>
    </tr></table>
  </td></tr>
  @if ($kind !== 'ready')
  <tr><td style="padding:22px 40px 4px">
    <div style="font-size:16px;font-weight:700;margin-bottom:10px;color:{{ $S['ink'] }}">Your order</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;color:{{ $S['ink'] }}">
      @foreach (isset($parcel) ? $parcel->items() : $o->items as $i)
        <tr><td style="padding:8px 0;border-bottom:1px solid {{ $S['line'] }}">{{ $i->qty }} × {{ $i->name }}@if ($i->options)<br><span style="font-size:12.5px;color:{{ $S['muted'] }}">{{ implode(', ', $i->options) }}</span>@endif @if ($i->notes)<br><span style="font-size:12.5px;color:{{ $S['muted'] }}">Gift message: “{{ $i->notes }}”</span>@endif @if ($i->shipLine())<br><span style="font-size:12.5px;color:{{ $S['muted'] }}">Sending to: {{ $i->shipLine() }}</span>@endif @if ($i->dispatch_on)<br><span style="font-size:12.5px;color:{{ $S['muted'] }}">Dispatching on {{ $i->dispatch_on->format('l j F') }}</span>@endif</td><td align="right" valign="top" style="padding:8px 0;border-bottom:1px solid {{ $S['line'] }}">{{ $m($i->lineTotal()) }}</td></tr>
      @endforeach
      @unless (isset($parcel))
      @foreach ($o->adjustments() as [$al, $ap])<tr><td style="padding:8px 0;border-bottom:1px solid {{ $S['line'] }}">{{ $al }}</td><td align="right" style="padding:8px 0;border-bottom:1px solid {{ $S['line'] }}">{{ $ap < 0 ? '−' . \App\Models\Booking::money(-$ap) : \App\Models\Booking::money($ap) }}</td></tr>@endforeach
      @if ($o->delivery_fee_pence)<tr><td style="padding:8px 0;border-bottom:1px solid {{ $S['line'] }}">Delivery</td><td align="right" style="padding:8px 0;border-bottom:1px solid {{ $S['line'] }}">{{ $m($o->delivery_fee_pence) }}</td></tr>@endif
      <tr><td style="padding:12px 0 4px;font-size:16px;font-weight:700">Total</td><td align="right" style="padding:12px 0 4px;font-size:16px;font-weight:700">{{ $o->total() }}</td></tr>
      @php $vl = $o->vatLines(); $tn = \App\Support\Region::of($o->restaurant)['tax']; @endphp
      @foreach ($vl as $rt => [$vg, $vv])<tr><td style="padding:2px 0;font-size:12.5px;color:{{ $S['muted'] }}">{{ $tn }} {{ $rt }}% included on {{ $m($vg) }}</td><td align="right" style="padding:2px 0;font-size:12.5px;color:{{ $S['muted'] }}">{{ $m($vv) }}</td></tr>@endforeach
      @foreach ((array) ($o->shipping ?? []) as $sh)@if (count((array) $o->shipping) === 1)<tr><td colspan="2" style="padding:6px 0 2px;font-size:12.5px;color:{{ $S['muted'] }}">Shipping: {{ $sh['name'] }}@if (! empty($sh['eta'])) ({{ $sh['eta'] }})@endif</td></tr>@endif @endforeach
      @if ($o->billingLine())<tr><td colspan="2" style="padding:8px 0 2px;font-size:12.5px;color:{{ $S['muted'] }}">Billing address: {{ $o->billingLine() }}</td></tr>@endif
      @if ($vl && $o->restaurant->setting('vat_number'))<tr><td colspan="2" style="padding:2px 0;font-size:12.5px;color:{{ $S['muted'] }}">{{ $tn }} no. {{ $o->restaurant->setting('vat_number') }}</td></tr>@endif
      <tr><td colspan="2" style="padding:2px 0;color:{{ $S['muted'] }}">{{ $o->paid === 'paid' ? 'Paid, thank you.' : 'To pay ' . (['collection' => 'when you collect', 'kiosk' => 'at the counter', 'delivery' => 'on delivery'][$o->type] ?? 'at the table') . '.' }}</td></tr>
      @endunless
    </table>
  </td></tr>
  <tr><td align="center" style="padding:28px 40px 8px"><a href="{{ $o->url() }}" style="{{ $S['btn'] }}">Track your order</a></td></tr>
  @endif
  @include('mail.pro-contact', ['S' => $S, 'directions' => in_array($o->type, ['collection', 'kiosk'], true)])
@endsection
