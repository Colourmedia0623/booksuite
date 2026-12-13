@extends('layouts.bare')
@section('title', 'Waitlist: ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>Join the waitlist</p></div>
    <div class="bookcard-body">
      @if (! empty($done))
        <div class="done-big"><div class="tick">✓</div>
          <h2>You’re on the list</h2>
          <p>We’ll {{ $done->phone ? 'text' : 'email' }} you if a table for {{ $done->party }} comes up on {{ $done->date->format(\App\Support\Region::fmt('l j F')) }}. Tables go to whoever books first.</p>
        </div>
      @else
        @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
        <p>That time is fully booked. Leave your details and we’ll let you know straight away if a table comes up.</p>
        <form method="post" action="{{ route('public.waitlist.store', $r) }}">
          <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
          <div class="grid-2">
            <label class="field"><span>Date</span><input type="date" name="date" min="{{ $today }}" value="{{ old('date', $date) }}" required></label>
            <label class="field"><span>People</span><input type="number" name="party" min="1" max="99" value="{{ old('party', $party) }}" required></label>
            <label class="field"><span>Earliest time</span><input type="time" name="from_time" value="{{ old('from_time') }}"></label>
            <label class="field"><span>Latest time</span><input type="time" name="until_time" value="{{ old('until_time') }}"></label>
          </div>
          <label class="field"><span>Name</span><input name="name" value="{{ old('name') }}" required autocomplete="name" maxlength="120"></label>
          <div class="grid-2">
            <label class="field"><span>Mobile</span><input name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="40"></label>
            <label class="field"><span>Email</span><input name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="190"></label>
          </div>
          <button class="btn btn-primary btn-lg btn-block">Join the waitlist</button>
          <p class="muted" style="margin-top:10px"><a href="{{ $r->publicUrl() }}">Back to booking</a></p>
        </form>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Bookings by BookSuite</p>
</div>
@endsection
