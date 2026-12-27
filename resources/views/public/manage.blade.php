@extends('layouts.bare')
@section('title', 'Your booking at ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php $future = $b->starts_at->gt($r->wallNow()); @endphp
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ __('Your booking') }}</p></div>
    <div class="bookcard-body">
      @include('partials.flash')
      @if (request('paid') && $b->paid === 'paid')<div class="notice notice-ok">{{ __('Deposit paid, thank you. We’ve emailed your confirmation.') }}</div>@endif
      @if (request('unpaid') && $b->paid !== 'paid')<div class="notice notice-warn">{{ __('The deposit wasn’t paid, so your booking isn’t confirmed yet.') }}</div>@endif
      <p style="font-size:22px;font-weight:800;margin-bottom:4px">{{ $b->when() }}</p>
      <p style="font-size:16px">{{ __(':who · in the name of :name', ['who' => $b->who(), 'name' => $b->name]) }}</p>
      <p><span class="badge badge-{{ $b->status }}">{{ $b->status === 'pending' ? __('Waiting for the restaurant to confirm') : __($b->statusLabel()) }}</span></p>
      @if ($b->notes)<p class="muted">{{ __('Your notes: :notes', ['notes' => $b->notes]) }}</p>@endif
      @if ($b->deposit_pence)
        <p>{{ __('Deposit:') }} <b>{{ \App\Models\Booking::money($b->deposit_pence) }}</b>, {{ ['paid' => __('paid'), 'refunded' => __('refunded'), 'kept' => __('not refundable'), 'refund_failed' => __('refund being arranged')][$b->paid] ?? __('not paid yet') }}.
        @if ($b->paid === 'paid') {{ __('Cancel at least :refund_hours hours before for a full refund.', ['refund_hours' => $s['refund_hours']]) }}@endif</p>
      @endif
      @if ($s['policy'])<p class="muted" style="font-size:13px">{{ $s['policy'] }}</p>@endif
      <p class="muted">{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone) · <a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>@endif</p>
      @if ($b->menu_id && $b->menu)<div class="notice notice-info">{{ __(':name: :count of :party have chosen.', ['name' => $b->menu->name, 'count' => $b->preorders()->count(), 'party' => $b->party]) }} <a href="{{ $b->preorderUrl() }}">{{ $b->preorderOpen() ? __('Choose the food') : __('See the choices') }}</a></div>@endif
      @if ($future && $b->status === 'confirmed' && $b->guest_confirmed_at)<div class="notice notice-ok">{{ __('You’ve confirmed you’re coming. Thank you.') }}</div>@endif
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
        @if ($future && $b->status === 'confirmed' && ! $b->guest_confirmed_at)
          <form method="post">@csrf<input type="hidden" name="do" value="confirm"><button class="btn btn-primary btn-lg">{{ __('Yes, I’m coming') }}</button></form>
        @endif
        @if ($future && in_array($b->status, ['awaiting_payment', 'expired']) && $b->paid !== 'paid' && $b->deposit_pence)
          <form method="post">@csrf<input type="hidden" name="do" value="pay"><button class="btn btn-primary btn-lg">{{ __('Pay :amount deposit', ['amount' => \App\Models\Booking::money($b->deposit_pence)]) }}</button></form>
        @endif
        @if ($future && in_array($b->status, ['pending', 'confirmed', 'awaiting_payment']))
          @php $late = $b->paid === 'paid' && $r->wallNow()->diffInMinutes($b->starts_at, false) < $s['refund_hours'] * 60; @endphp
          <form method="post" data-confirm="{{ __('Cancel this booking?') }}{{ $late ? ' ' . __('It’s less than :hours hours away, so the deposit won’t be refunded.', ['hours' => $s['refund_hours']]) : '' }}">@csrf<input type="hidden" name="do" value="cancel"><button class="btn btn-ghost btn-lg">{{ __('Cancel booking') }}</button></form>
        @endif
        <a class="btn btn-ghost btn-lg" href="{{ $r->publicUrl() }}">{{ __('Make another booking') }}</a>
      </div>
      @if ($future && $r->phone)<p class="muted" style="margin-top:14px">{{ __('To change the time or number of people, please call :phone.', ['phone' => $r->phone]) }}</p>@endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
@endsection
