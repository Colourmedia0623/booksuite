@extends('layouts.bare')
@section('title', 'Booking ' . $s->ref . ' · ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php
  $m = fn ($p) => \App\Support\Region::money((int) $p, $r);
  $logo = \App\Support\DesignKit::logoUrl($r);
  $mine = $s->source === 'owner';
  $name = $mine ? $s->name : \App\Http\Controllers\Public\OwnerPortalController::who((string) $s->name);
  $status = ['confirmed' => 'Confirmed', 'checked_in' => 'Staying now', 'checked_out' => 'Stayed', 'cancelled' => 'Cancelled', 'awaiting_payment' => 'Waiting for payment', 'no_show' => 'Didn’t arrive'][$s->status] ?? ucfirst($s->status);
  $from = ['online' => 'Booked online', 'owner' => 'Added by you', 'channel' => 'Booked through ' . ($s->ota_name ?: 'a booking site'), 'phone' => 'Booked by phone', 'email' => 'Booked by email', 'walkin' => 'Booked in person'][$s->source] ?? 'Booked';
  $paid = min((int) $s->paid_pence, (int) $s->total_pence);
  $pic = ($s->type?->photos[0] ?? null) ? \Illuminate\Support\Facades\Storage::disk('public')->url($s->type->photos[0]) : null;
@endphp
<header class="vhead"><a class="vhead-brand" href="{{ route('owner.home', $o->token) }}">@if ($logo)<img src="{{ $logo }}" alt="{{ $r->name }}">@else<span>{{ $r->name }}</span>@endif</a><span class="vhead-tel">{{ $o->name }}</span></header>
<div class="op">
  <p class="op-back"><a href="{{ route('owner.place', [$o->token, $s->stay_type_id]) }}">‹ {{ $s->type?->name }}</a></p>
  @if (session('ok'))<p class="notice notice-info">{{ session('ok') }}</p>@endif

  <section class="op-card op-bk">
    @if ($pic)<img class="op-bkpic" src="{{ $pic }}" alt="">@endif
    <div>
      <span class="op-pill {{ $s->status === 'cancelled' ? 'off' : '' }}">{{ $status }}</span>
      <h1>{{ $name }}</h1>
      <p class="muted" style="margin:0 0 14px">{{ $s->type?->name }} · Ref {{ $s->ref }} · {{ $from }}@if ($s->created_at), {{ $s->created_at->format('j M Y') }}@endif</p>
      <div class="op-stats op-stats3">
        <div><small>Arriving</small><b>{{ $s->arrival->format('D j M Y') }}</b></div>
        <div><small>Leaving</small><b>{{ $s->departure->format('D j M Y') }}</b></div>
        <div><small>Stay</small><b>{{ $s->nightCount() }} {{ $s->nightCount() === 1 ? 'night' : 'nights' }} · {{ $s->guests() }} {{ $s->guests() === 1 ? 'guest' : 'guests' }}</b></div>
      </div>
      <ul class="op-facts">
        <li>{{ $s->adults }} {{ $s->adults === 1 ? 'adult' : 'adults' }}@if ($s->children), {{ $s->children }} {{ $s->children === 1 ? 'child' : 'children' }}@endif @if ($s->pets) · {{ $s->pets }} {{ $s->pets === 1 ? 'dog' : 'dogs' }}@endif</li>
        @if ($s->eta)<li>Arriving around {{ $s->eta }}</li>@endif
        @if ($s->arrival->gt($today))<li>Starts in {{ (int) $today->diffInDays($s->arrival) }} {{ (int) $today->diffInDays($s->arrival) === 1 ? 'day' : 'days' }}</li>@endif
        @if ($mine && $s->requests)<li>Notes: {{ $s->requests }}</li>@endif
      </ul>
    </div>
  </section>

  <section class="op-card">
    <h2>The money</h2>
    <div class="op-row"><span>Accommodation</span><b>{{ $m($room) }}</b></div>
    <div class="op-row"><span>{{ $r->name }}’s commission ({{ rtrim(rtrim(number_format($pct, 2), '0'), '.') }}%)</span><b>− {{ $m($comm) }}</b></div>
    <div class="op-row op-total"><span>Yours</span><b>{{ $m(max(0, $room - $comm)) }}</b></div>
    <p class="muted" style="margin:12px 0 0;font-size:14px">
      @if ((int) $s->total_pence === 0) No charge for this stay.
      @elseif ($paid >= (int) $s->total_pence) The guest has paid in full.
      @else The guest has paid {{ $m($paid) }} of {{ $m($s->total_pence) }}@if ($s->balance_due_on), with the rest due by {{ $s->balance_due_on->format('j M Y') }}@endif.
      @endif
      It’s paid to you with your statement for {{ $s->departure->format('F Y') }}, after the stay.
    </p>
  </section>

  @if ($mine && $s->holds() && $s->arrival->gt($today) && (int) $s->paid_pence === 0)
  <section class="op-card">
    <h2>Cancel this booking</h2>
    <p class="muted" style="margin-top:0">You added this booking, so you can cancel it. The dates become free to book again.</p>
    <form method="post" action="{{ route('owner.cancel', [$o->token, $s->id]) }}" onsubmit="return confirm('Cancel this booking? The dates will be free to book again.')">@csrf<button class="btn">Cancel the booking</button></form>
  </section>
  @elseif ($s->holds())
  <p class="muted" style="margin-top:18px">{{ 'To change this booking, please contact ' . $r->name . ($r->phone ? ' on ' . $r->phone : '') . ($r->email ? ($r->phone ? ' or ' : ' at ') . $r->email : '') . '.' }}</p>
  @endif
</div>
@endsection
