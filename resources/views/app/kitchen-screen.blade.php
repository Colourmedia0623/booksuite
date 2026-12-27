@extends('layouts.app')
@section('title', __('Kitchen screen'))
@section('heading', __('Kitchen screen'))
@php $r = $restaurant; @endphp
@section('actions')
  <nav class="tabs" aria-label="{{ __('Station') }}">
    @foreach ($stations as $k => $label)<a class="{{ $station === $k ? 'on' : '' }}" href="{{ route('app.kds', [$r, 'station' => $k]) }}">{{ $label }}</a>@endforeach
  </nav>
  <button class="btn btn-ghost" type="button" data-kds-fs>@include('partials.icon', ['name' => 'grid']) {{ __('Full screen') }}</button>
@endsection
@section('content')
<div class="kds" data-kds data-feed="{{ route('app.kds.feed', [$r, 'station' => $station]) }}" data-done-url="{{ route('app.kds.done', [$r, '__ID__']) }}" data-undo-url="{{ route('app.kds.undo', [$r, '__ID__']) }}">
  <div class="kds-totals" data-kds-totals hidden></div>
  <div class="kds-grid" data-kds-open></div>
  <div class="kds-empty" data-kds-empty hidden>
    <b>{{ __('No tickets waiting') }}</b>
    <span>{{ __('When staff press Send on the till, the :v1 appears here straight away.', ['v1' => ($station === 'bar' ? 'drinks' : 'food')]) }}</span>
  </div>
  <div class="kds-recall" data-kds-recall hidden><span class="muted">{{ __('Just done, tap to bring back:') }}</span> <span data-kds-done></span></div>
  <p class="kds-state muted" data-kds-state>{{ __('Loading…') }}</p>
</div>
<p class="muted kds-help">{{ __('Tap a dish to tick it off. Tap') }} <b>{{ __('Done') }}</b> {{ __('when the whole ticket has gone. Tickets turn amber after 10 minutes and red after 20. Open this page on a screen or tablet in the kitchen and press Full screen. It beeps for new tickets once you\'ve tapped the screen.') }}</p>
@endsection
@push('scripts')
<script src="{{ asset('assets/kds.js') }}?v={{ @filemtime(public_path('assets/kds.js')) }}"></script>
@endpush
