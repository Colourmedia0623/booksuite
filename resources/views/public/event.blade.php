@extends('layouts.bare')
@section('title', $e->title . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php
  // The same look as booking and group enquiries: the venue's photo filling the left, the event and booking on the right.
  $photo = $e->photoUrl() ?: (\App\Support\DesignKit::photoUrl($r) ?: $r->diningPhotoUrl());
  $most = max(1, min((int) $e->max_per_booking, $left));
  $startParty = max(1, min($most, (int) old('party', 2)));
@endphp
@include('public.partials.venue-head')
<div class="bm bm-full">
  <form method="post" action="{{ route('public.event.book', [$r, $e]) }}" class="bm-split" data-ev data-price="{{ (int) $e->price_pence }}">@csrf
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <div class="sh-hero bm-hero">@if ($photo)<img src="{{ $photo }}" alt="{{ $r->name }}">@else<span class="shc-noimg"></span>@endif</div>
    <div class="bm-side">
      <h1 class="bm-big">{{ $e->title }}{{ preg_match('/[.!?]$/u', $e->title) ? '' : '.' }} <span>{{ __(':v1, :v2 to :v3.', ['v1' => ($e->starts_at->format(\App\Support\Region::fmt('l j F'))), 'v2' => ($e->starts_at->format('g:ia')), 'v3' => ($e->ends_at->format('g:ia'))]) }}</span></h1>
      @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif

      <section class="bm-card">
        <p class="bm-q"><b>{{ $e->price() }}.</b> <span>{{ $left ? $left . ' ' . ($left === 1 ? 'place' : 'places') . ' left' : __('Fully booked') }}</span></p>
        @if ($e->description)<div style="white-space:pre-line">{{ $e->description }}</div>@endif
      </section>

      @if ($left)
        <section class="bm-card">
          <p class="bm-q"><b>{{ __('How many of you?') }}</b> <span>{{ __('Up to :v1 on one booking.', ['v1' => ($most)]) }}</span></p>
          <div class="bm-row"><span>{{ __('Guests') }}</span>
            <span class="bm-step"><button type="button" data-pp="-1" aria-label="{{ __('One fewer') }}">−</button><input class="gq-num" type="number" name="party" min="1" max="{{ $most }}" value="{{ $startParty }}" required aria-label="{{ __('Guests') }}" data-party><button type="button" data-pp="1" aria-label="{{ __('One more') }}">+</button></span>
          </div>
        </section>

        <section class="bm-card">
          <p class="bm-q"><b>{{ __('Your details.') }}</b> <span>{{ __('For your confirmation:v1.', ['v1' => ($e->price_pence ? ' and receipt' : '')]) }}</span></p>
          <div class="grid-2">
            <label class="field"><span>{{ __('Your name') }}</span><input name="name" value="{{ old('name') }}" required autocomplete="name" maxlength="120"></label>
            <label class="field"><span>{{ __('Mobile') }}@unless ($e->price_pence > 0) <small>{{ __('(optional)') }}</small>@endunless</span><input name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="40" @if ($e->price_pence > 0) required @endif></label>
          </div>
          <label class="field"><span>{{ __('Email') }}</span><input name="email" type="email" value="{{ old('email') }}" required autocomplete="email" maxlength="190"></label>
          @if ($e->price_pence > 0)@include('site.partials.naddress', ['baStyle' => 'public'])@endif
          <label class="field"><span>{{ __('Anything we should know?') }} <small>{{ __('(allergies, dietary needs)') }}</small></span><textarea name="notes" rows="3" maxlength="1000">{{ old('notes') }}</textarea></label>
          @if ($e->price_pence)<p class="muted" style="font-size:13px;margin:4px 0 0">{{ __('Cancel at least :v1 hours before for a full refund.', ['v1' => ($r->setting('refund_hours'))]) }}</p>@endif
        </section>
      @endif
      <p style="margin:0 0 12px"><a href="{{ route('public.events', $r) }}">{{ __('← All events') }}</a> · <a href="{{ $r->publicUrl() }}">{{ __('Book a table') }}</a></p>
      @if ($left)
        <div class="bm-bar"><span data-evsum>{{ $e->title }}</span><button class="rp-reserve">{{ $e->price_pence ? __('Continue to payment') : __('Book my places') }}</button></div>
      @endif
    </div>
  </form>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
<script>
(function () {
  var f = document.querySelector('[data-ev]'), party = f && f.querySelector('[data-party]'); if (!party) { return; }
  var sum = f.querySelector('[data-evsum]'), price = +f.dataset.price, most = +party.max;
  var money = function (p) { return '{{ \App\Support\Region::money(0) }}'.replace(/[\d.,]+/, (p / 100).toFixed(p % 100 ? 2 : 0)); };
  function show() { var n = Math.max(1, Math.min(most, +party.value || 1)); sum.textContent = n + (n === 1 ? ' place' : ' places') + (price ? ' · ' + money(price * n) : ''); }
  f.querySelectorAll('[data-pp]').forEach(function (b) { b.addEventListener('click', function () { party.value = Math.max(1, Math.min(most, (+party.value || 1) + +b.dataset.pp)); show(); }); });
  party.addEventListener('input', show);
  show();
})();
</script>
@endsection
