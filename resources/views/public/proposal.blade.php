@extends('layouts.bare')
@section('title', $f->title . ' · ' . $r->name)
@push('head')<style>:root { {!! $f->isWedding() ? $r->weddingVars() : $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('bodyclass', $f->isWedding() ? 'wd-page' : '')
@section('content')
@if ($f->accepted_at && $f->status !== 'cancelled')
  @if ($f->status === 'demo')<div style="background:#1f2420;color:#fff;text-align:center;padding:9px 16px;font-size:14px">{{ __('A demo of a couple’s wedding account, just for you: add guests, seat them, tick things off and look round. Nothing is paid or sent.') }} <a href="{{ config('booksuite.site_url') }}/modules/weddings" style="color:#fff">{{ __('Back to Weddings') }}</a></div>@endif
  @include('public.portal')
@else
@php
  $photo = ($f->space?->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($f->space->photo) : null) ?: \App\Support\DesignKit::photoUrl($r) ?: $r->diningPhotoUrl();
  $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $kinds = ['room' => __('Room hire'), 'package' => __('Package')] + \App\Models\FunctionExtra::KINDS;
  $units = ['person' => __('per person'), 'item' => 'each', 'day' => __('per day'), 'hour' => __('per hour')];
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
      <p class="pp-kicker">{{ __(':v1 · :v2 · Ref :v3', ['v1' => ($r->name), 'v2' => ($f->typeLabel()), 'v3' => ($f->ref)]) }}</p>
      <h1 class="bm-big">{{ $f->title }}. <span>{{ $f->accepted_at ? __('Booked. Thank you.') : 'Your proposal, for ' . $f->client_name . '.' }}</span></h1>
      @if (session('ok'))<p class="notice notice-ok">{{ session('ok') }}</p>@endif
      @if (request('paid'))<p class="notice notice-ok">{{ __('Thank you, your payment has gone through.') }}</p>@endif
      @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif
      @if ($f->status === 'cancelled')<p class="notice notice-warn">{{ __('This event has been cancelled.') }}</p>@endif

      <section class="bm-card pp-when">
        <div><small>{{ __('Date') }}</small><b>{{ $fd($f->date, 'D j M Y') }}</b></div>
        <div><small>{{ __('Times') }}</small><b>{{ $f->starts ? $f->starts . ($f->ends ? '–' . $f->ends : '') : __('To agree') }}</b></div>
        <div><small>{{ ucfirst($word) }}</small><b>{{ $f->guests }}</b></div>
        <div><small>{{ __('Room') }}</small><b>{{ $f->space?->name ?? __('To agree') }}</b>@if ($f->layout)<em>{{ \App\Models\FunctionSpace::LAYOUTS[$f->layout] ?? '' }}</em>@endif</div>
      </section>
      @if ($f->space?->description)<p class="pp-room">{{ $f->space->description }}</p>@endif

      <section class="bm-card">
        <p class="bm-q"><b>{{ __('What’s included.') }}</b> <span>{{ __('Prices include VAT.') }}</span></p>
        @foreach ($f->items->groupBy('kind')->sortBy(fn ($g, $k) => array_search($k, array_keys($kinds))) as $k => $rows)
          <p class="pp-kind">{{ $kinds[$k] ?? ucfirst($k) }}</p>
          @foreach ($rows->sortBy('time') as $i)
            <div class="pp-line">
              <span><b>{{ $i->time ? $i->time . ' · ' : '' }}{{ $i->name }}</b>@if ($i->notes)<small>{{ $i->notes }}</small>@endif<small>{{ $q($i) }} × {{ $mo($i->unit_pence) }} {{ $units[$i->unit] ?? '' }}</small></span>
              <b>{{ $mo($i->line()) }}</b>
            </div>
          @endforeach
        @endforeach
        @if ($f->shortfall())<div class="pp-line"><span><b>{{ __('Minimum spend top-up') }}</b><small>{{ __('The minimum spend is :v1', ['v1' => ($mo($f->min_spend_pence))]) }}</small></span><b>{{ $mo($f->shortfall()) }}</b></div>@endif
        @if ($f->min_guests)<p class="muted" style="font-size:13px;margin:6px 0 0">{{ __('Minimum numbers: per-person items are charged for at least :v1.', ['v1' => ($f->min_guests)]) }}</p>@endif
        <div class="pp-total"><span>{{ __('Total') }}</span><b>{{ $mo($f->total()) }}</b></div>
        <div class="pp-sub"><span>{{ __('Includes VAT of') }}</span><span>{{ $mo($f->vat()) }}</span></div>
        <div class="pp-sub"><span>{{ __('Per :v1', ['v1' => (rtrim($word, 's'))]) }}</span><span>{{ $mo(intdiv($f->total(), max(1, $f->guests))) }}</span></div>
      </section>

      @if ($f->payments->count())
      <section class="bm-card">
        <p class="bm-q"><b>{{ __('Payments.') }}</b> <span>{{ $f->due() ? $mo($f->due()) . ' still to pay.' : __('Paid in full. Thank you.') }}</span></p>
        @foreach ($f->payments as $p)
          <div class="pp-line {{ $p->paid_at ? 'paid' : (! $p->paid_at && $p->due_on && $p->due_on->lt($today) ? 'late' : '') }}">
            <span><b>{{ $p->label }}</b><small>{{ $p->paid_at ? 'Paid ' . $fd($p->paid_at, 'j M Y') : ($p->due_on && $p->due_on->lte($today) ? __('Due now') : 'Due by ' . $fd($p->due_on, 'j M Y')) }}</small></span>
            <span class="pp-pay"><b>{{ $mo($p->amount_pence) }}</b>
              @if (! $p->paid_at && $f->accepted_at && $online && ! $closed)
                <form method="post" action="{{ route('public.proposal.pay', [$r, $f->token, $p->id]) }}">@csrf<button class="btn btn-sm pp-btn">{{ __('Pay by card') }}</button></form>
              @endif
            </span>
          </div>
        @endforeach
        @if (! $online && $f->due())<p class="muted" style="font-size:13px;margin:8px 0 0">{{ __(':v1 will tell you how to pay.', ['v1' => ($r->name)]) }}</p>@endif
      </section>
      @endif

      @if ($f->client_notes)
      <section class="bm-card">
        <p class="bm-q"><b>{{ __('Your requests.') }}</b> <span>{{ __('Dietary needs and anything else you’ve asked for.') }}</span></p>
        <p style="white-space:pre-line;margin:0">{{ $f->client_notes }}</p>
      </section>
      @endif

      @php $terms = ($f->isWedding() ? $r->setting('wedding_terms') : null) ?: $r->setting('functions_terms'); @endphp
      @if ($terms)
      <section class="bm-card">
        <p class="bm-q"><b>{{ __('Terms.') }}</b></p>
        <div class="pp-terms">{{ $terms }}</div>
      </section>
      @endif

      @if ($f->accepted_at)
        <section class="bm-card pp-accepted">@include('partials.icon', ['name' => 'check']) {{ __('Accepted by :v1 on :v2.', ['v1' => ($f->accepted_name), 'v2' => ($fd($f->accepted_at, 'j F Y'))]) }}</section>
        @if ($next && $online && ! $closed)
          <div class="bm-bar"><span>{{ $next->label }}: {{ $mo($next->amount_pence) }}</span><form method="post" action="{{ route('public.proposal.pay', [$r, $f->token, $next->id]) }}">@csrf<button class="rp-reserve">{{ __('Pay :v1', ['v1' => ($mo($next->amount_pence))]) }}</button></form></div>
        @endif
      @elseif (! $closed)
        <form method="post" action="{{ route('public.proposal.accept', [$r, $f->token]) }}" id="pp-accept">@csrf
          <section class="bm-card">
            <p class="bm-q"><b>{{ __('Happy with it?') }}</b> <span>{{ __('Accept to confirm your booking.:v1', ['v1' => ($f->payments->count() && $online ? ' You can then pay the ' . strtolower($f->payments->first()->label) . ' by card.' : '')]) }}</span></p>
            <label class="field"><span>{{ __('Your full name') }}</span><input name="name" required maxlength="120" value="{{ old('name', $f->client_name) }}" autocomplete="name"></label>
            <label class="check"><input type="checkbox" name="agree" value="1" required> {{ __('I accept this proposal:v1.', ['v1' => ($terms ? ' and the terms above' : '')]) }}</label>
            <p class="muted" style="font-size:13px;margin:8px 0 0">{{ __('Want to change something? Reply to the email we sent, or call :v1.', ['v1' => ($r->phone ?: 'us')]) }}</p>
          </section>
          <div class="bm-bar"><span>{{ $f->title }} · {{ $mo($f->total()) }}</span><button class="rp-reserve">{{ __('Accept the proposal') }}</button></div>
        </form>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
@endif
@endsection
