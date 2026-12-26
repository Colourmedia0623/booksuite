@extends('layouts.bare')
@section('title', 'Waitlist · ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php
  // The same look as booking and group enquiries: the venue's photo filling the left, the form on the right.
  $photo = \App\Support\DesignKit::photoUrl($r) ?: $r->diningPhotoUrl();
  $startParty = max(1, min(99, (int) old('party', $party)));
@endphp
@include('public.partials.venue-head')
<div class="bm bm-full">
  @if (! empty($done))
    <div class="bm-split">
      <div class="sh-hero bm-hero">@if ($photo)<img src="{{ $photo }}" alt="{{ $r->name }}">@else<span class="shc-noimg"></span>@endif</div>
      <div class="bm-side gq-done">
        <div class="tick">@include('partials.icon', ['name' => 'check', 'class' => 'big'])</div>
        <h1 class="bm-big">You’re on the list. <span>We’ll {{ $done->phone ? 'text' : 'email' }} you if a table for {{ $done->party }} comes up on {{ $done->date->format(\App\Support\Region::fmt('l j F')) }}.</span></h1>
        <p class="muted" style="text-align:center">Tables go to whoever books first, so be quick when we get in touch.</p>
        <p style="text-align:center"><a class="rp-reserve" style="display:inline-block;width:auto;padding:14px 30px;text-decoration:none" href="{{ $r->publicUrl() }}">Back to booking</a></p>
      </div>
    </div>
  @else
  <form method="post" action="{{ route('public.waitlist.store', $r) }}" class="bm-split" data-wl>@csrf
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <div class="sh-hero bm-hero">@if ($photo)<img src="{{ $photo }}" alt="{{ $r->name }}">@else<span class="shc-noimg"></span>@endif</div>
    <div class="bm-side">
      <div class="bm-progress" aria-hidden="true"><i class="on"></i><i></i></div>
      <h1 class="bm-big">Join the waitlist. <span>That time is fully booked, but tables do come free.</span></h1>
      @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif

      <section class="bm-card">
        <p class="bm-q"><b>When and how many.</b> <span>We’ll let you know straight away if a table comes up.</span></p>
        <div class="bm-row"><span>Guests</span>
          <span class="bm-step"><button type="button" data-pp="-1" aria-label="One fewer">−</button><input class="gq-num" type="number" name="party" min="1" max="99" value="{{ $startParty }}" required aria-label="Guests" data-party><button type="button" data-pp="1" aria-label="One more">+</button></span>
        </div>
        <label class="field" style="margin-top:14px"><span>Date</span><input type="date" name="date" min="{{ $today }}" value="{{ old('date', $date) }}" required></label>
        <div class="grid-2">
          <label class="field"><span>Earliest time <small>(optional)</small></span><input type="time" step="900" name="from_time" value="{{ old('from_time') }}"></label>
          <label class="field"><span>Latest time <small>(optional)</small></span><input type="time" step="900" name="until_time" value="{{ old('until_time') }}"></label>
        </div>
      </section>

      <section class="bm-card">
        <p class="bm-q"><b>Your details.</b> <span>A mobile or an email, so we can reach you quickly.</span></p>
        <label class="field"><span>Your name</span><input name="name" value="{{ old('name') }}" required autocomplete="name" maxlength="120"></label>
        <div class="grid-2">
          <label class="field"><span>Mobile</span><input name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="40"></label>
          <label class="field"><span>Email</span><input name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="190"></label>
        </div>
        <p class="muted" style="font-size:13px;margin:4px 0 0">We only use your details to tell you about a table. <a href="{{ config('booksuite.site_url') }}/privacy">Privacy</a></p>
      </section>
      <p style="margin:0 0 12px"><a href="{{ $r->publicUrl() }}">← Back to booking</a></p>
      <div class="bm-bar"><span data-wlsum>{{ $r->name }}</span><button class="rp-reserve">Join the waitlist</button></div>
    </div>
  </form>
  @endif
  @include('public.partials.legal-links')
  <p class="powered">Bookings by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
<script>
(function () {
  var f = document.querySelector('[data-wl]'); if (!f) { return; }
  var party = f.querySelector('[data-party]'), sum = f.querySelector('[data-wlsum]'), date = f.querySelector('[name=date]');
  function show() {
    var d = date.value ? new Date(date.value + 'T12:00:00') : null;
    sum.textContent = (+party.value || 1) + ((+party.value || 1) === 1 ? ' guest' : ' guests') + (d ? ' · ' + d.toLocaleDateString(document.documentElement.lang || 'en-GB', { weekday: 'short', day: 'numeric', month: 'short' }) : '');
  }
  f.querySelectorAll('[data-pp]').forEach(function (b) { b.addEventListener('click', function () { party.value = Math.max(1, Math.min(99, (+party.value || 1) + +b.dataset.pp)); show(); }); });
  party.addEventListener('input', show); date.addEventListener('input', show);
  show();
})();
</script>
@endsection
