@extends('layouts.bare')
@section('title', $e->title . ' at ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $e->title }}</h1><p>{{ $r->name }} · {{ $e->starts_at->format(\App\Support\Region::fmt('l j F, g:ia')) }}–{{ $e->ends_at->format('g:ia') }}</p></div>
    <div class="bookcard-body">
      @if ($e->description)<div style="white-space:pre-line;margin-bottom:16px">{{ $e->description }}</div>@endif
      <p><b>{{ $e->price() }}</b> · {{ $left ? $left . ' ' . ($left === 1 ? 'place' : 'places') . ' left' : 'Fully booked' }}</p>
      @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
      @if ($left)
        <form method="post" action="{{ route('public.event.book', [$r, $e]) }}">
          <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
          <label class="field"><span>How many people?</span><select name="party">@for ($i = 1; $i <= min($e->max_per_booking, $left); $i++)<option @selected(old('party', 2) == $i)>{{ $i }}</option>@endfor</select></label>
          <div class="grid-2">
            <label class="field"><span>Name</span><input name="name" value="{{ old('name') }}" required autocomplete="name" maxlength="120"></label>
            <label class="field"><span>Mobile</span><input name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="40"></label>
          </div>
          <label class="field"><span>Email</span><input name="email" type="email" value="{{ old('email') }}" required autocomplete="email" maxlength="190"></label>
          <label class="field"><span>Anything we should know? <small>(allergies, dietary needs)</small></span><textarea name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea></label>
          <button class="btn btn-primary btn-lg btn-block">{{ $e->price_pence ? 'Continue to payment' : 'Book my places' }}</button>
          @if ($e->price_pence)<p class="muted" style="margin-top:10px">Cancel at least {{ $r->setting('refund_hours') }} hours before for a full refund.</p>@endif
        </form>
      @endif
      <p class="muted" style="margin-top:14px"><a href="{{ route('public.events', $r) }}">All events</a> · <a href="{{ $r->publicUrl() }}">Book a table</a></p>
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Bookings by BookSuite</p>
</div>
@endsection
