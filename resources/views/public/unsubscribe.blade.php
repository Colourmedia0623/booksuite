@extends('layouts.bare')
@section('title', 'Email preferences · ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ __('Email preferences') }}</p></div>
    <div class="bookcard-body">
      @if ($done)
        <p style="font-size:17px">{{ __('You won’t get news and offers from :v1 any more.', ['v1' => ($r->name)]) }}</p>
        <p class="muted">{{ __('You’ll still get emails about bookings you make, such as confirmations and reminders.') }}</p>
      @else
        <p style="font-size:17px">{{ __('Stop news and offers from :v1?', ['v1' => ($r->name)]) }}</p>
        <form method="post">@csrf<button class="btn btn-primary btn-lg">{{ __('Unsubscribe') }}</button></form>
      @endif
    </div>
  </div>
</div>
@endsection
