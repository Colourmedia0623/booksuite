@extends('layouts.bare')
@section('title', 'Your booking at ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php $future = $b->starts_at->gt($r->wallNow()); @endphp
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>Your booking</p></div>
    <div class="bookcard-body">
      @include('partials.flash')
      @if (request('paid') && $b->paid === 'paid')<div class="notice notice-ok">Deposit paid, thank you. We’ve emailed your confirmation.</div>@endif
      @if (request('unpaid') && $b->paid !== 'paid')<div class="notice notice-warn">The deposit wasn’t paid, so your booking isn’t confirmed yet.</div>@endif
      <p style="font-size:22px;font-weight:800;margin-bottom:4px">{{ $b->when() }}</p>
      <p style="font-size:16px">{{ $b->who() }} · in the name of {{ $b->name }}</p>
      <p><span class="badge badge-{{ $b->status }}">{{ $b->status === 'pending' ? 'Waiting for the restaurant to confirm' : $b->statusLabel() }}</span></p>
      @if ($b->notes)<p class="muted">Your notes: {{ $b->notes }}</p>@endif
      @if ($b->deposit_pence)
        <p>Deposit: <b>{{ \App\Models\Booking::money($b->deposit_pence) }}</b>, {{ ['paid' => 'paid', 'refunded' => 'refunded', 'kept' => 'not refundable', 'refund_failed' => 'refund being arranged'][$b->paid] ?? 'not paid yet' }}.
        @if ($b->paid === 'paid') Cancel at least {{ $s['refund_hours'] }} hours before for a full refund.@endif</p>
      @endif
      @if ($s['policy'])<p class="muted" style="font-size:13px">{{ $s['policy'] }}</p>@endif
      <p class="muted">{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone) · <a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>@endif</p>
      @if ($b->menu_id && $b->menu)<div class="notice notice-info">{{ $b->menu->name }}: {{ $b->preorders()->count() }} of {{ $b->party }} have chosen. <a href="{{ $b->preorderUrl() }}">{{ $b->preorderOpen() ? 'Choose the food' : 'See the choices' }}</a></div>@endif
      @if ($future && $b->status === 'confirmed' && $b->guest_confirmed_at)<div class="notice notice-ok">You’ve confirmed you’re coming. Thank you.</div>@endif
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
        @if ($future && $b->status === 'confirmed' && ! $b->guest_confirmed_at)
          <form method="post">@csrf<input type="hidden" name="do" value="confirm"><button class="btn btn-primary btn-lg">Yes, I’m coming</button></form>
        @endif
        @if ($future && in_array($b->status, ['awaiting_payment', 'expired']) && $b->paid !== 'paid' && $b->deposit_pence)
          <form method="post">@csrf<input type="hidden" name="do" value="pay"><button class="btn btn-primary btn-lg">Pay {{ \App\Models\Booking::money($b->deposit_pence) }} deposit</button></form>
        @endif
        @if ($future && in_array($b->status, ['pending', 'confirmed', 'awaiting_payment']))
          @php $late = $b->paid === 'paid' && $r->wallNow()->diffInMinutes($b->starts_at, false) < $s['refund_hours'] * 60; @endphp
          <form method="post" data-confirm="Cancel this booking?{{ $late ? ' It’s less than ' . $s['refund_hours'] . ' hours away, so the deposit won’t be refunded.' : '' }}">@csrf<input type="hidden" name="do" value="cancel"><button class="btn btn-ghost btn-lg">Cancel booking</button></form>
        @endif
        <a class="btn btn-ghost btn-lg" href="{{ $r->publicUrl() }}">Make another booking</a>
      </div>
      @if ($future && $r->phone)<p class="muted" style="margin-top:14px">To change the time or number of people, please call {{ $r->phone }}.</p>@endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Bookings by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
@endsection
