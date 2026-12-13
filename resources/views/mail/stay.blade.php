@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@php $btn = $r->emailButton(); $m = fn ($p) => \App\Models\Booking::money((int) $p); $s->loadMissing('type', 'unit', 'charges', 'tableBookings'); $tables = $s->tableBookings->whereNotIn('status', ['cancelled', 'no_show']); $notes = collect((array) $s->extras)->filter(fn ($x) => ! empty($x['note'])); @endphp
@if ($kind === 'venue' || $kind === 'venue_table')
  <p style="font-size:18px;font-weight:700">{{ $kind === 'venue_table' ? 'A room guest booked a table' : 'New stay booked online' }}</p>
  <p><b>{{ $s->name }}</b> · {{ $s->type->name }}{{ $s->unit ? ' (' . $s->unit->name . ')' : '' }}<br>{{ $s->dates() }} · {{ $s->adults }} adult{{ $s->adults === 1 ? '' : 's' }}{{ $s->children ? ', ' . $s->children . ' child' . ($s->children === 1 ? '' : 'ren') : '' }}<br>{{ $m($s->total_pence) }} · {{ \App\Models\Stay::PAY[$s->pay_mode] ?? '' }}</p>
  @if ($s->requests)<p>“{{ $s->requests }}”</p>@endif
  @if ($s->pets)<p style="margin:2px 0">Bringing {{ $s->pets === 1 ? 'a dog' : $s->pets . ' dogs' }}{{ $s->pet_names ? ' (' . $s->pet_names . ')' : '' }}</p>@endif
  @if ($s->special)<p style="margin:2px 0">Requests: {{ implode(', ', (array) $s->special) }}</p>@endif
  @if ($s->dietary)<p style="margin:2px 0">Dietary needs: {{ $s->dietary }}</p>@endif
  @foreach ((array) $s->extras as $x)@if (is_int($x['id'] ?? null))<p style="margin:2px 0">+ {{ $x['name'] }}{{ ($x['qty'] ?? 1) > 1 ? ' × ' . $x['qty'] : '' }}@if (! empty($x['note'])): “{{ $x['note'] }}”@endif</p>@endif @endforeach
  @foreach ($tables as $b)<p style="margin:2px 0">Table in the restaurant: {{ $b->starts_at->format(\App\Support\Region::fmt('D j M, H:i')) }} for {{ $b->party }}</p>@endforeach
  <p><a href="{{ route('app.stays.show', [$r, $s]) }}" style="{{ $btn }}">Open in BookSuite</a></p>
@else
  <p>Hi {{ $s->name }},</p>
  <p style="font-size:18px;font-weight:700">{{ ['confirmed' => 'Your stay is booked.', 'reminder' => 'Not long now!', 'cancelled' => 'Your stay has been cancelled.', 'cancelled_by_you' => 'You’ve cancelled your stay.'][$kind] ?? '' }}</p>
  <p><b>{{ $s->type->name }}</b><br>{{ $s->dates() }}<br>{{ $s->adults }} adult{{ $s->adults === 1 ? '' : 's' }}{{ $s->children ? ', ' . $s->children . ' child' . ($s->children === 1 ? '' : 'ren') : '' }} · Booking reference {{ $s->ref }}</p>
  @if (in_array($kind, ['confirmed', 'reminder']))
    <p>Check-in from {{ $r->setting('stays_checkin') }}, check-out by {{ $r->setting('stays_checkout') }}.</p>
    <p>Total {{ $m($s->totalDue()) }}@if ($s->paid() > 0) · paid {{ $m($s->paid()) }}@endif @if ($s->balance() > 0) · {{ $m($s->balance()) }} to pay {{ $s->pay_mode === 'guarantee' || $s->pay_mode === 'arrival' ? 'when you arrive' : 'before you arrive' }}@endif</p>
    @if ($s->pay_mode === 'guarantee')<p style="opacity:.8">Your card is saved to guarantee the stay. It isn’t charged unless you don’t arrive or cancel late.</p>@endif
    @if ($until = $s->freeCancelUntil())<p style="opacity:.8">Free cancellation until {{ $until->format(\App\Support\Region::fmt('D j M Y')) }}.</p>@endif
    @if ($r->setting('stays_rules') && $kind === 'reminder')<p style="opacity:.8;font-size:13px">{{ $r->setting('stays_rules') }}</p>@endif
    <p style="opacity:.75">{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone)<br>{{ $r->phone }}@endif</p>
    @foreach ($tables as $b)<p><b>Your table in the restaurant:</b> {{ $b->starts_at->format(\App\Support\Region::fmt('l j F')) }} at {{ $b->starts_at->format('H:i') }} for {{ $b->party }}.</p>@endforeach
    @if ($notes->count())@foreach ($notes as $x)<p style="opacity:.8">{{ $x['name'] }}: “{{ $x['note'] }}”</p>@endforeach @endif
    @if (! $tables->count() && $r->online_enabled)<p>Eating with us? You can book a table from your booking page.</p>@endif
    <p><a href="{{ $s->manageUrl() }}" style="{{ $btn }}">View your booking</a></p>
  @elseif ($kind === 'cancelled_by_you' || $kind === 'cancelled')
    @php $refunded = (int) $s->charges->where('kind', 'refund')->sum('amount_pence'); @endphp
    @if ($refunded)<p>We’ve refunded {{ $m($refunded) }}. It can take 5–10 days to reach your account.</p>@endif
    <p><a href="{{ route('public.stay.search', $r) }}">Book another stay</a></p>
  @endif
@endif
@endsection
