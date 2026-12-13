@extends('layouts.app')
@section('title', 'Events')
@section('heading', 'Events')
@section('actions')<a class="btn btn-primary" href="{{ route('app.events.create', $restaurant) }}">@include('partials.icon', ['name' => 'plus']) New event</a>@endsection
@section('content')
<p class="muted" style="margin-top:0">Supper clubs, tasting menus, quiz nights. Guests book places (and pay, if you set a price) from your events page: <a href="{{ route('public.events', $restaurant) }}" target="_blank">{{ route('public.events', $restaurant) }}</a></p>
<div class="blist">
  @forelse ($upcoming as $e)
    <a class="brow" style="grid-template-columns: 110px 1fr auto; text-decoration:none; color:inherit" href="{{ route('app.events.edit', [$restaurant, $e]) }}">
      <div><b>{{ $e->starts_at->format(\App\Support\Region::fmt('D j M')) }}</b><br><small class="muted">{{ $e->starts_at->format('g:ia') }}</small></div>
      <div><b>{{ $e->title }}</b>@unless ($e->published) <span class="badge badge-cancelled">Hidden</span>@endunless<br><small class="muted">{{ $e->price() }}</small></div>
      <div style="text-align:right"><b>{{ (int) $e->booked }} / {{ $e->capacity }}</b><br><small class="muted">booked</small></div>
    </a>
  @empty
    <div class="card"><p class="muted" style="margin:0">No upcoming events. Create one to start taking bookings.</p></div>
  @endforelse
</div>
@if ($past->isNotEmpty())
  <h2 style="margin-top:28px">Past events</h2>
  <div class="blist">
    @foreach ($past as $e)
      <a class="brow" style="grid-template-columns: 110px 1fr auto; text-decoration:none; color:inherit; opacity:.8" href="{{ route('app.events.edit', [$restaurant, $e]) }}">
        <div>{{ $e->starts_at->format(\App\Support\Region::fmt('j M Y')) }}</div><div>{{ $e->title }}</div><div>{{ (int) $e->booked }} came</div>
      </a>
    @endforeach
  </div>
@endif
@endsection
