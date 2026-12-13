@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@php $btn = $r->emailButton(); $m = fn ($p) => \App\Models\Booking::money((int) $p); $s->loadMissing('type', 'unit', 'charges'); @endphp
@if ($kind === 'venue')
  <p style="font-size:18px;font-weight:700">New stay booked online</p>
  <p><b>{{ $s->name }}</b> · {{ $s->type->name }}{{ $s->unit ? ' (' . $s->unit->name . ')' : '' }}<br>{{ $s->dates() }} · {{ $s->adults }} adult{{ $s->adults === 1 ? '' : 's' }}{{ $s->children ? ', ' . $s->children . ' child' . ($s->children === 1 ? '' : 'ren') : '' }}<br>{{ $m($s->total_pence) }} · {{ \App\Models\Stay::PAY[$s->pay_mode] ?? '' }}</p>
  @if ($s->requests)<p>“{{ $s->requests }}”</p>@endif
  <p><a href="{{ route('app.stays.show', [$r, $s]) }}" style="{{ $btn }}">Open in BookSuite</a></p>
@else
  <p>Hi {{ $s->name }},</p>
  <p style="font-size:18px;font-weight:700">{{ ['confirmed' => 'Your stay is booked.', 'reminder' => 'Not long now!', 'cancelled' => 'Your stay has been cancelled.', 'cancelled_by_you' => 'You’ve cancelled your stay.'][$kind] ?? '' }}</p>
  <p><b>{{ $s->type->name }}</b><br>{{ $s->dates() }}<br>{{ $s->adults }} adult{{ $s->adults === 1 ? '' : 's' }}{{ $s->children ? ', ' . $s->children . ' child' . ($s->children === 1 ? '' : 'ren') : '' }} · Booking reference {{ $s->ref }}</p>
  @if (in_array($kind, ['confirmed', 'reminder']))
    <p>Check-in from {{ $r->setting('stays_checkin') }}, check-out by {{ $r->setting('stays_checkout') }}.</p>
    <p>Total {{ $m($s->totalDue()) }}@if ($s->paid() > 0) · paid {{ $m($s->paid()) }}@endif @if ($s->balance() > 0) · {{ $m($s->balance()) }} to pay {{ $s->pay_mode === 'guarantee' || $s->pay_mode === 'arrival' ? 'when you arrive' : 'before you arrive' }}@endif</p>
    @if ($s->pay_mode === 'guarantee')<p style="opacity:.8">Your card is saved to guarantee the stay. It isn’t charged unless you don’t arrive or cancel late.</p>@endif
    @if ($until = $s->freeCancelUntil())<p style="opacity:.8">Free cancellation until {{ $until->format('D j M Y') }}.</p>@endif
    @if ($r->setting('stays_rules') && $kind === 'reminder')<p style="opacity:.8;font-size:13px">{{ $r->setting('stays_rules') }}</p>@endif
    <p style="opacity:.75">{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone)<br>{{ $r->phone }}@endif</p>
    @if ($r->online_enabled)<p>Eating with us? <a href="{{ $r->publicUrl() }}">Book a table for dinner</a>.</p>@endif
    <p><a href="{{ $s->manageUrl() }}" style="{{ $btn }}">View your booking</a></p>
  @elseif ($kind === 'cancelled_by_you' || $kind === 'cancelled')
    @php $refunded = (int) $s->charges->where('kind', 'refund')->sum('amount_pence'); @endphp
    @if ($refunded)<p>We’ve refunded {{ $m($refunded) }}. It can take 5–10 days to reach your account.</p>@endif
    <p><a href="{{ route('public.stay.search', $r) }}">Book another stay</a></p>
  @endif
@endif
@endsection
