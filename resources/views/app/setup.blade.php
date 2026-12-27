@extends('layouts.app')
@section('title', __('Set-up guide'))
@section('heading', __('Set-up guide'))
@php $r = $restaurant; @endphp
@section('content')
<div class="notice" style="margin-bottom:14px">{{ __('Moving from another system?') }} <a href="{{ route('app.settings.migrate', $r) }}">{{ __('Bring your guests, bookings, stays, vouchers and menus across') }}</a> {{ __('from a CSV export.') }}</div>
@if (! $guides)
  <div class="card"><p>{{ __('Nothing to set up.') }}</p></div>
@else
<div class="sg">
  <nav class="sg-mods" aria-label="{{ __('Modules') }}">
    @foreach ($guides as $k => $g)
      <a class="{{ $k === $open ? 'on' : '' }}" href="{{ route('app.setup', [$r, 'm' => $k]) }}">
        @include('partials.icon', ['name' => $g['icon']])<span>{{ $g['name'] }}</span>
        <em class="{{ $g['done'] === $g['total'] ? 'all' : '' }}">{{ $g['done'] === $g['total'] ? '✓' : $g['done'] . '/' . $g['total'] }}</em>
      </a>
    @endforeach
  </nav>
  @php $g = $guides[$open]; $next = null; foreach ($g['steps'] as $i => $st) { if (! $st[2]) { $next = $i; break; } } @endphp
  <div class="card sg-main">
    <div class="sg-head">
      <div><h2 style="margin:0">{{ __('Set up :v1', ['v1' => ($g['name'])]) }}</h2><p class="muted" style="margin:2px 0 0">{{ $g['done'] === $g['total'] ? __('All done. Nicely set up.') : $g['done'] . ' of ' . $g['total'] . ' steps done. Work down the list: each step ticks itself off when it’s done.' }}</p></div>
      <form method="post" action="{{ route('app.setup.hide', $r) }}">@csrf<input type="hidden" name="m" value="{{ $open }}"><input type="hidden" name="on" value="{{ $g['hidden'] ? 0 : 1 }}"><button class="btn btn-ghost btn-sm">{{ $g['hidden'] ? __('Show on the Booking hub') : __('Hide from the Booking hub') }}</button></form>
    </div>
    <div class="sg-bar"><i style="width:{{ round($g['done'] / max(1, $g['total']) * 100) }}%"></i></div>
    <ol class="sg-steps">
      @foreach ($g['steps'] as $i => [$title, $why, $done, $link])
        <li class="{{ $done ? 'done' : '' }} {{ $i === $next ? 'next' : '' }}">
          <span class="sg-n">{{ $done ? '✓' : $i + 1 }}</span>
          <div class="sg-t"><b>{{ $title }}</b><span>{{ $why }}</span></div>
          <div class="sg-act">
            @unless ($done)<a class="btn {{ $i === $next ? 'btn-primary' : 'btn-ghost' }} btn-sm" href="{{ $link }}" @if (! str_starts_with($link, url('/app'))) target="_blank" rel="noopener" @endif>{{ $i === $next ? __('Start') : __('Go') }}</a>@endunless
            <form method="post" action="{{ route('app.setup.tick', $r) }}">@csrf<input type="hidden" name="m" value="{{ $open }}"><input type="hidden" name="i" value="{{ $i }}"><input type="hidden" name="on" value="{{ $done ? 0 : 1 }}"><button class="sg-skip" title="{{ $done ? 'Mark as not done' : 'Already done, or not needed' }}">{{ $done ? __('Undo') : __('Skip') }}</button></form>
          </div>
        </li>
      @endforeach
    </ol>
  </div>
</div>
@endif
@endsection
