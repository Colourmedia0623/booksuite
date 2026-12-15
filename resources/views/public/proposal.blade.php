@extends('layouts.bare')
@section('title', $f->title . ' · ' . $r->name)
@push('head')<style>:root { {!! $f->isWedding() ? $r->weddingVars() : $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('bodyclass', $f->isWedding() ? 'wd-page' : '')
@section('content')
@if ($f->accepted_at && $f->status !== 'cancelled')
  @include('public.portal')
@else
@php
  $photo = ($f->space?->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($f->space->photo) : null) ?: \App\Support\DesignKit::photoUrl($r) ?: $r->diningPhotoUrl();
  $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $kinds = ['room' => 'Room hire', 'package' => 'Package'] + \App\Models\FunctionExtra::KINDS;
  $units = ['person' => 'per person', 'item' => 'each', 'day' => 'per day', 'hour' => 'per hour'];
  $q = fn ($i) => rtrim(rtrim(number_format($i->qty, 2, '.', ''), '0'), '.');
  $word = $f->type === 'conference' ? 'delegates' : 'guests';
  $today = $r->wallNow()->startOfDay();
  $next = $f->payments->whereNull('paid_at')->first();
  $closed = in_array($f->status, ['cancelled', 'completed'], true);
@endphp
<div class="bm bm-full">
  <div class="bm-split">
    <div class="sh-hero bm-hero">@if ($photo)<img src="{{ $photo }}" alt="{{ $r->name }}">@else<span class="shc-noimg"></span>@endif</div>
    <div class="bm-side pp">
      <p class="pp-kicker">{{ $r->name }} · {{ $f->typeLabel() }} · Ref {{ $f->ref }}</p>
      <h1 class="bm-big">{{ $f->title }}. <span>{{ $f->accepted_at ? 'Booked. Thank you.' : 'Your proposal, for ' . $f->client_name . '.' }}</span></h1>
      @if (session('ok'))<p class="notice notice-ok">{{ session('ok') }}</p>@endif
      @if (request('paid'))<p class="notice notice-ok">Thank you, your payment has gone through.</p>@endif
      @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif
      @if ($f->status === 'cancelled')<p class="notice notice-warn">This event has been cancelled.</p>@endif

      <section class="bm-card pp-when">
        <div><small>Date</small><b>{{ $fd($f->date, 'D j M Y') }}</b></div>
        <div><small>Times</small><b>{{ $f->starts ? $f->starts . ($f->ends ? '–' . $f->ends : '') : 'To agree' }}</b></div>
        <div><small>{{ ucfirst($word) }}</small><b>{{ $f->guests }}</b></div>
        <div><small>Room</small><b>{{ $f->space?->name ?? 'To agree' }}</b>@if ($f->layout)<em>{{ \App\Models\FunctionSpace::LAYOUTS[$f->layout] ?? '' }}</em>@endif</div>
      </section>
      @if ($f->space?->description)<p class="pp-room">{{ $f->space->description }}</p>@endif

      <section class="bm-card">
        <p class="bm-q"><b>What’s included.</b> <span>Prices include VAT.</span></p>
        @foreach ($f->items->groupBy('kind')->sortBy(fn ($g, $k) => array_search($k, array_keys($kinds))) as $k => $rows)
          <p class="pp-kind">{{ $kinds[$k] ?? ucfirst($k) }}</p>
          @foreach ($rows->sortBy('time') as $i)
            <div class="pp-line">
              <span><b>{{ $i->time ? $i->time . ' · ' : '' }}{{ $i->name }}</b>@if ($i->notes)<small>{{ $i->notes }}</small>@endif<small>{{ $q($i) }} × {{ $mo($i->unit_pence) }} {{ $units[$i->unit] ?? '' }}</small></span>
              <b>{{ $mo($i->line()) }}</b>
            </div>
          @endforeach
        @endforeach
        @if ($f->shortfall())<div class="pp-line"><span><b>Minimum spend top-up</b><small>The minimum spend is {{ $mo($f->min_spend_pence) }}</small></span><b>{{ $mo($f->shortfall()) }}</b></div>@endif
        @if ($f->min_guests)<p class="muted" style="font-size:13px;margin:6px 0 0">Minimum numbers: per-person items are charged for at least {{ $f->min_guests }}.</p>@endif
        <div class="pp-total"><span>Total</span><b>{{ $mo($f->total()) }}</b></div>
        <div class="pp-sub"><span>Includes VAT of</span><span>{{ $mo($f->vat()) }}</span></div>
        <div class="pp-sub"><span>Per {{ rtrim($word, 's') }}</span><span>{{ $mo(intdiv($f->total(), max(1, $f->guests))) }}</span></div>
      </section>

      @if ($f->payments->count())
      <section class="bm-card">
        <p class="bm-q"><b>Payments.</b> <span>{{ $f->due() ? $mo($f->due()) . ' still to pay.' : 'Paid in full. Thank you.' }}</span></p>
        @foreach ($f->payments as $p)
          <div class="pp-line {{ $p->paid_at ? 'paid' : (! $p->paid_at && $p->due_on && $p->due_on->lt($today) ? 'late' : '') }}">
            <span><b>{{ $p->label }}</b><small>{{ $p->paid_at ? 'Paid ' . $fd($p->paid_at, 'j M Y') : ($p->due_on && $p->due_on->lte($today) ? 'Due now' : 'Due by ' . $fd($p->due_on, 'j M Y')) }}</small></span>
            <span class="pp-pay"><b>{{ $mo($p->amount_pence) }}</b>
              @if (! $p->paid_at && $f->accepted_at && $online && ! $closed)
                <form method="post" action="{{ route('public.proposal.pay', [$r, $f->token, $p->id]) }}">@csrf<button class="btn btn-sm pp-btn">Pay by card</button></form>
              @endif
            </span>
          </div>
        @endforeach
        @if (! $online && $f->due())<p class="muted" style="font-size:13px;margin:8px 0 0">{{ $r->name }} will tell you how to pay.</p>@endif
      </section>
      @endif

      @if ($f->client_notes)
      <section class="bm-card">
        <p class="bm-q"><b>Your requests.</b> <span>Dietary needs and anything else you’ve asked for.</span></p>
        <p style="white-space:pre-line;margin:0">{{ $f->client_notes }}</p>
      </section>
      @endif

      @php $terms = ($f->isWedding() ? $r->setting('wedding_terms') : null) ?: $r->setting('functions_terms'); @endphp
      @if ($terms)
      <section class="bm-card">
        <p class="bm-q"><b>Terms.</b></p>
        <div class="pp-terms">{{ $terms }}</div>
      </section>
      @endif

      @if ($f->accepted_at)
        <section class="bm-card pp-accepted">@include('partials.icon', ['name' => 'check']) Accepted by {{ $f->accepted_name }} on {{ $fd($f->accepted_at, 'j F Y') }}.</section>
        @if ($next && $online && ! $closed)
          <div class="bm-bar"><span>{{ $next->label }}: {{ $mo($next->amount_pence) }}</span><form method="post" action="{{ route('public.proposal.pay', [$r, $f->token, $next->id]) }}">@csrf<button class="rp-reserve">Pay {{ $mo($next->amount_pence) }}</button></form></div>
        @endif
      @elseif (! $closed)
        <form method="post" action="{{ route('public.proposal.accept', [$r, $f->token]) }}" id="pp-accept">@csrf
          <section class="bm-card">
            <p class="bm-q"><b>Happy with it?</b> <span>Accept to confirm your booking.{{ $f->payments->count() && $online ? ' You can then pay the ' . strtolower($f->payments->first()->label) . ' by card.' : '' }}</span></p>
            <label class="field"><span>Your full name</span><input name="name" required maxlength="120" value="{{ old('name', $f->client_name) }}" autocomplete="name"></label>
            <label class="check"><input type="checkbox" name="agree" value="1" required> I accept this proposal{{ $terms ? ' and the terms above' : '' }}.</label>
            <p class="muted" style="font-size:13px;margin:8px 0 0">Want to change something? Reply to the email we sent, or call {{ $r->phone ?: 'us' }}.</p>
          </section>
          <div class="bm-bar"><span>{{ $f->title }} · {{ $mo($f->total()) }}</span><button class="rp-reserve">Accept the proposal</button></div>
        </form>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Bookings by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
@endif
@endsection
