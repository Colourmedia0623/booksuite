@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@php if ($kind === 'thanks' && $b->guest?->marketing_opt_in) { $unsubscribe = $b->guest->unsubscribeUrl(); } @endphp
@section('body')
@php $btn = $r->emailButton(); @endphp
<p>Hi {{ $b->name }},</p>
@if ($b->event)<p style="font-weight:700">{{ $b->event->title }}</p>@endif
@php $w ??= \App\Support\Wording::email($r, $kind, \App\Support\Wording::bookingVars($b)); @endphp
<p style="font-size:18px;font-weight:700">{{ $w['heading'] }}</p>
@if ($w['text'])<p>{{ $w['text'] }}</p>@endif
@switch($kind)
  @case('confirmed')@if ($b->menu_id && $b->menu)<p>We’re serving our {{ $b->menu->label() }}. <a href="{{ $b->preorderUrl() }}">Choose everyone’s food</a> before you come.</p>@endif @break
  @case('preorder')<p>We’re serving our {{ $b->menu->label() }} for your booking.</p><p><a href="{{ $b->preorderUrl() }}" style="{{ $btn }}">Choose the food</a></p>@break
  @case('reminder')<p><a href="{{ $b->manageUrl() }}?confirm=1" style="{{ $btn }}">Yes, I’m coming</a> &nbsp; <a href="{{ $b->manageUrl() }}" style="display:inline-block;color:inherit;opacity:.75;font-weight:700;padding:12px 4px">Cancel booking</a></p>@break
  @case('thanks')@if ($r->setting('review_url'))<p>If you have a minute, a quick review helps a small business more than you’d think.</p><p><a href="{{ $r->setting('review_url') }}" style="{{ $btn }}">Leave a review</a></p>@endif @if ($r->takesTips())<p>Want to thank the team? <a href="{{ route('public.tip', [$r, 'src' => 'email', 'b' => $b->token]) }}">Leave a tip for them</a>.</p>@endif
    <p><a href="{{ $r->publicUrl() }}">Book your next visit</a></p>@break
@endswitch
@if ($b->paid === 'refunded')<p>Your deposit of {{ \App\Models\Booking::money($b->deposit_pence) }} has been refunded. It can take 5–10 days to reach your account.</p>
@elseif ($b->paid === 'kept' && $kind === 'cancelled_by_you')<p>As this was less than {{ $r->setting('refund_hours') }} hours before the booking, the deposit of {{ \App\Models\Booking::money($b->deposit_pence) }} isn’t refundable.</p>
@elseif ($b->paid === 'paid' && in_array($kind, ['confirmed', 'requested', 'reminder']))<p>Deposit paid: {{ \App\Models\Booking::money($b->deposit_pence) }}. Cancel at least {{ $r->setting('refund_hours') }} hours before for a full refund.</p>@endif
@if (in_array($kind, ['confirmed', 'requested', 'reminder']))
  <p style="opacity:.75">{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone)<br>{{ $r->phone }}@endif</p>
  @if ($r->setting('policy') && $kind !== 'reminder')<p style="opacity:.75;font-size:13px">{{ $r->setting('policy') }}</p>@endif
  @if ($kind !== 'reminder')<p><a href="{{ $b->manageUrl() }}" style="{{ $btn }}">View or cancel your booking</a></p>@endif
@endif
@endsection
