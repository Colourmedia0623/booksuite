@extends('layouts.app')
@section('title', 'Upgrade')
@section('heading', $feature)
@section('content')
<div class="card" style="max-width:620px">
  @if ($switchedOff ?? false)
    <h2>{{ $feature }} is switched off for {{ $restaurant->name }}</h2>
    <p>To use it, please contact us at <a href="mailto:{{ config('booksuite.company.email') }}">{{ config('booksuite.company.email') }}</a>.</p>
  @elseif ($bolton ?? false)
    <h2>{{ $feature }} is an add-on</h2>
    <p>{{ $feature === 'The AI assistant' ? 'It answers guests in your website chat (and by text, if you like) using your own menus, hours, rooms and policies, checks real table times and rooms, and hands anything tricky to your team in the inbox.' : 'It adds room, cottage, glamping and campsite bookings to BookSuite: online booking with deposits, a room calendar, housekeeping, charging the bar and restaurant to a room, and calendar sync with Airbnb, Booking.com and Vrbo.' }}</p>
    <p>To add it to {{ $restaurant->name }}, contact us at <a href="mailto:{{ config('booksuite.company.email') }}">{{ config('booksuite.company.email') }}</a>.</p>
  @else
  <h2>{{ $feature }} is part of the {{ $plan }} plan</h2>
  <p>{{ $restaurant->name }} is on the {{ config('booksuite.plans.' . $restaurant->plan() . '.name') }} plan. Move up to {{ $plan }} to use this.</p>
  @if ($role === 'owner')<a class="btn btn-primary" href="{{ route('app.billing', $restaurant) }}">See plans</a>@else<p class="muted">Ask the restaurant’s owner to change the plan.</p>@endif
  @endif
</div>
@endsection
