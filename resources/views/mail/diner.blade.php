@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@php $btn = 'display:inline-block;background:' . $r->brand_colour . ';color:' . $r->brandInk() . ';text-decoration:none;font-weight:700;padding:12px 22px;border-radius:12px'; @endphp
<p>Hi {{ $b->name }},</p>
@switch($kind)
  @case('confirmed')<p style="font-size:18px;font-weight:700">You’re booked! {{ $b->who() }}, {{ $b->when() }}.</p>@break
  @case('requested')<p>We’ve sent your request for <b>{{ $b->who() }}, {{ $b->when() }}</b> to {{ $r->name }}. They’ll confirm by email: until then it isn’t final.</p>@break
  @case('reminder')<p style="font-size:18px;font-weight:700">See you soon: {{ $b->who() }}, {{ $b->when() }}.</p><p>If your plans have changed, please cancel so someone else can have the table.</p>@break
  @case('cancelled_by_you')<p>Your booking for {{ $b->when() }} is cancelled.</p>@break
  @case('cancelled_by_venue')<p>Sorry, {{ $r->name }} has had to cancel your booking for {{ $b->when() }}. Please get in touch if you’d like to rebook.</p>@break
@endswitch
@if ($b->paid === 'refunded')<p>Your deposit of {{ \App\Models\Booking::money($b->deposit_pence) }} has been refunded. It can take 5–10 days to reach your account.</p>
@elseif ($b->paid === 'kept' && $kind === 'cancelled_by_you')<p>As this was less than {{ $r->setting('refund_hours') }} hours before the booking, the deposit of {{ \App\Models\Booking::money($b->deposit_pence) }} isn’t refundable.</p>
@elseif ($b->paid === 'paid' && in_array($kind, ['confirmed', 'requested', 'reminder']))<p>Deposit paid: {{ \App\Models\Booking::money($b->deposit_pence) }}. Cancel at least {{ $r->setting('refund_hours') }} hours before for a full refund.</p>@endif
@if (in_array($kind, ['confirmed', 'requested', 'reminder']))
  <p style="color:#575d50">{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone)<br>{{ $r->phone }}@endif</p>
  @if ($r->setting('policy') && $kind !== 'reminder')<p style="color:#575d50;font-size:13px">{{ $r->setting('policy') }}</p>@endif
  <p><a href="{{ $b->manageUrl() }}" style="{{ $btn }}">View or cancel your booking</a></p>
@endif
@endsection
