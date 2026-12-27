@extends('layouts.app')
@section('title', __('Booking sites'))
@section('heading', __('Rooms & prices'))
@php $r = $restaurant; @endphp
@section('content')
@include('app.stays.nav')
@if ($on)
  <div class="card">
    <div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:8px">
      <div><h2 style="margin:0">{{ __('Booking sites') }}</h2>
      <p class="muted" style="margin:4px 0 0">{{ __('Connect Booking.com, Airbnb, Expedia and others. BookSuite keeps their availability, prices and minimum stays up to date, and their bookings arrive in your Stays calendar. Rooms where breakfast is an extra also get a Bed and breakfast rate, priced at the room price plus breakfast.') }} @if ($synced){{ __('Last full update :v1.', ['v1' => (\Carbon\Carbon::parse($synced)->diffForHumans())]) }}@endif</p></div>
    </div>
    @if ($problem)<div class="notice notice-warn" style="margin-top:12px">{{ $problem }}</div>@endif
    @if ($frame)<iframe src="{{ $frame }}" title="{{ __('Connect booking sites') }}" style="width:100%;height:78vh;min-height:640px;border:1px solid var(--line,#e4e0d6);border-radius:12px;margin-top:14px;background:#fff" allow="clipboard-write"></iframe>@endif
    @if ($calendars)
      <div class="notice" style="margin-top:12px">{{ __(':v1 of your rooms or cottages also sync calendar links. Once a site is connected here, remove its calendar link (in Rooms & prices, and on the site itself) so bookings aren’t counted twice.', ['v1' => ($calendars)]) }}</div>
    @endif
  </div>
  @if ($log->count())
    <div class="card"><h2 style="margin-top:0">{{ __('Recent bookings from these sites') }}</h2>
      <table class="table"><tbody>@foreach ($log as $l)<tr><td class="muted" style="white-space:nowrap">{{ \Carbon\Carbon::parse($l->created_at)->format('j M H:i') }}</td><td>{{ $l->message }}</td></tr>@endforeach</tbody></table>
    </div>
  @endif
  @if ($updates->count())
    <div class="card"><h2 style="margin-top:0">{{ __('Updates sent to the booking sites') }}</h2>
      <p class="muted" style="margin-top:0">{{ __('Changes go within about a minute; several changes made together go as one update. The reference is Channex’s, for checking an update with them.') }}</p>
      <table class="table"><tbody>@foreach ($updates as $l)<tr><td class="muted" style="white-space:nowrap">{{ \Carbon\Carbon::parse($l->created_at)->format('j M H:i:s') }}</td><td>{{ $l->message }}</td><td class="muted" style="font-size:12px;word-break:break-all">{{ $l->task_id }}</td></tr>@endforeach</tbody></table>
    </div>
  @endif
@else
  <div class="card" style="max-width:760px">
    <h2 style="margin-top:0">{{ __('Sell your rooms on Booking.com, Airbnb and Expedia') }}</h2>
    <p>{{ __('With a direct connection, the booking sites always show your real availability and prices, and their bookings drop straight into your Stays calendar. No double bookings, no copying bookings in by hand.') }}</p>
    <ul>
      <li>{{ __('Availability updated within a minute of any booking, block or price change') }}</li>
      <li>{{ __('Prices, minimum stays, arrival days and closed dates sent for the next :v1 days', ['v1' => (\App\Services\ChannexSync::DAYS)]) }}</li>
      <li>{{ __('New, changed and cancelled bookings come in by themselves, with an alert on your phone') }}</li>
    </ul>
    <p>{{ __('Ask us to switch it on for :v1:', ['v1' => ($r->name)]) }} <a href="{{ rtrim(config('booksuite.site_url', 'https://booksuite.co.uk'), '/') }}/contact?topic=setup">{{ __('get in touch') }}</a>.</p>
    <p class="muted">{{ __('Holiday lets can also link each cottage to Airbnb, Vrbo and Booking.com with calendar links, free, under') }} <a href="{{ route('app.stays.setup', $r) }}">{{ __('Rooms & prices') }}</a>.</p>
  </div>
@endif
@endsection
