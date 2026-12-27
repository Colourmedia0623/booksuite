@extends('layouts.app')
@section('title', __('Stays reports'))
@section('heading', __('Rooms & stays reports'))
@php $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
@section('content')
@include('app.stays.nav')
<form method="get" class="row" style="gap:8px;align-items:flex-end;flex-wrap:wrap;margin-bottom:14px">
  <label class="field" style="margin:0"><span>{{ __('From') }}</span><input type="date" name="from" value="{{ $from->format('Y-m-d') }}"></label>
  <label class="field" style="margin:0"><span>{{ __('To') }}</span><input type="date" name="to" value="{{ $to->format('Y-m-d') }}"></label>
  <button class="btn btn-ghost">{{ __('Show') }}</button>
</form>
<div class="stats">
  <div class="stat stat-1"><b>{{ $st['occupancy'] }}%</b><span>{{ __('Occupancy · :v1 of :v2 nights', ['v1' => ($st['sold']), 'v2' => ($st['available'])]) }}</span></div>
  <div class="stat stat-2"><b>{{ $m($st['revenue']) }}</b><span>{{ __('Room income') }}</span></div>
  <div class="stat stat-3"><b>{{ $m($st['adr']) }}</b><span>{{ __('Average price a night') }}</span></div>
  <div class="stat stat-4"><b>{{ $m($st['revpar']) }}</b><span>{{ __('Income per room per night') }}</span></div>
</div>
<div class="grid-2" style="gap:16px;align-items:start">
  <div class="card"><h2>{{ __('By room type') }}</h2>
    <table class="dtable" style="width:100%"><tr><th align="left">{{ __('Type') }}</th><th align="right">{{ __('Nights') }}</th><th align="right">{{ __('Income') }}</th></tr>
    @forelse ($st['byType'] as $name => $x)<tr><td>{{ $name }}</td><td align="right">{{ $x['nights'] }}</td><td align="right">{{ $m($x['revenue']) }}</td></tr>@empty<tr><td colspan="3" class="muted">{{ __('No nights sold in these dates.') }}</td></tr>@endforelse</table>
  </div>
  <div class="card"><h2>{{ __('Where bookings came from') }}</h2><p class="muted" style="font-size:13px;margin-top:-6px">{{ __('Stays booked in these dates.') }}</p>
    <table class="dtable" style="width:100%"><tr><th align="left">{{ __('Source') }}</th><th align="right">{{ __('Stays') }}</th><th align="right">{{ __('Value') }}</th></tr>
    @forelse ($sources as $x)<tr><td>{{ ['online' => 'Your website', 'phone' => 'Phone', 'walkin' => 'Walk-in', 'email' => 'Email', 'other' => 'Other'][$x->source] ?? ucfirst($x->source) }}</td><td align="right">{{ $x->n }}</td><td align="right">{{ $m($x->total) }}</td></tr>@empty<tr><td colspan="3" class="muted">{{ __('None yet.') }}</td></tr>@endforelse</table>
  </div>
</div>
<p class="muted" style="font-size:13px">{{ __('Stays booked on Airbnb, Booking.com or Vrbo show on your calendar through calendar sync, but their prices stay with those sites, so they aren’t counted here.') }}</p>
@endsection
