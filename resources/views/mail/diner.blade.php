@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@php if ($kind === 'thanks' && $b->guest?->marketing_opt_in) { $unsubscribe = $b->guest->unsubscribeUrl(); } @endphp
@section('body')
@php $btn = 'display:inline-block;background:' . $r->brand_colour . ';color:' . $r->brandInk() . ';text-decoration:none;font-weight:700;padding:12px 22px;border-radius:12px'; @endphp
<p>Hi {{ $b->name }},</p>
@if ($b->event)<p style="font-weight:700">{{ $b->event->title }}</p>@endif
@switch($kind)
  @case('confirmed')<p style="font-size:18px;font-weight:700">You’re booked! {{ $b->who() }}, {{ $b->when() }}.</p>@if ($b->menu_id && $b->menu)<p>We’re serving our {{ $b->menu->label() }}. <a href="{{ $b->preorderUrl() }}">Choose everyone’s food</a> before you come.</p>@endif @break
  @case('requested')<p>We’ve sent your request for <b>{{ $b->who() }}, {{ $b->when() }}</b> to {{ $r->name }}. They’ll confirm by email: until then it isn’t final.</p>@break
  @case('preorder')<p style="font-size:18px;font-weight:700">Please choose your food: {{ $b->who() }}, {{ $b->when() }}.</p><p>We’re serving our {{ $b->menu->label() }} for your booking. Choose a dish from each course for everyone in your group, so the kitchen can have it ready. You can change it until 24 hours before.</p><p><a href="{{ $b->preorderUrl() }}" style="{{ $btn }}">Choose the food</a></p>@break
  @case('reminder')<p style="font-size:18px;font-weight:700">See you soon: {{ $b->who() }}, {{ $b->when() }}.</p><p>Please let us know you’re still coming. If your plans have changed, cancel so someone else can have the table.</p>
    <p><a href="{{ $b->manageUrl() }}?confirm=1" style="{{ $btn }}">Yes, I’m coming</a> &nbsp; <a href="{{ $b->manageUrl() }}" style="display:inline-block;color:#575d50;font-weight:700;padding:12px 4px">Cancel booking</a></p>@break
  @case('cancelled_by_you')<p>Your booking for {{ $b->when() }} is cancelled.</p>@break
  @case('thanks')<p style="font-size:18px;font-weight:700">Thank you for coming in{{ $b->starts_at->isYesterday() ? ' yesterday' : '' }}.</p><p>We hope you enjoyed it and we’d love to see you again.</p>
    @if ($r->setting('review_url'))<p>If you have a minute, a quick review helps a small business more than you’d think.</p><p><a href="{{ $r->setting('review_url') }}" style="{{ $btn }}">Leave a review</a></p>@endif
    <p><a href="{{ $r->publicUrl() }}">Book your next visit</a></p>@break
  @case('cancelled_by_venue')<p>Sorry, {{ $r->name }} has had to cancel your booking for {{ $b->when() }}. Please get in touch if you’d like to rebook.</p>@break
@endswitch
@if ($b->paid === 'refunded')<p>Your deposit of {{ \App\Models\Booking::money($b->deposit_pence) }} has been refunded. It can take 5–10 days to reach your account.</p>
@elseif ($b->paid === 'kept' && $kind === 'cancelled_by_you')<p>As this was less than {{ $r->setting('refund_hours') }} hours before the booking, the deposit of {{ \App\Models\Booking::money($b->deposit_pence) }} isn’t refundable.</p>
@elseif ($b->paid === 'paid' && in_array($kind, ['confirmed', 'requested', 'reminder']))<p>Deposit paid: {{ \App\Models\Booking::money($b->deposit_pence) }}. Cancel at least {{ $r->setting('refund_hours') }} hours before for a full refund.</p>@endif
@if (in_array($kind, ['confirmed', 'requested', 'reminder']))
  <p style="color:#575d50">{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone)<br>{{ $r->phone }}@endif</p>
  @if ($r->setting('policy') && $kind !== 'reminder')<p style="color:#575d50;font-size:13px">{{ $r->setting('policy') }}</p>@endif
  @if ($kind !== 'reminder')<p><a href="{{ $b->manageUrl() }}" style="{{ $btn }}">View or cancel your booking</a></p>@endif
@endif
@endsection
