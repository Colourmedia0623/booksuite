@extends('layouts.app')
@section('title', $scope === 'wedding' ? 'Wedding calendar' : 'Conferencing calendar')
@section('heading', $scope === 'wedding' ? 'Wedding calendar' : 'Conferencing calendar')
@php $r = $restaurant; @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.functions.diary', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'print']) {{ __('Print list') }}</a>
  <a class="btn btn-primary" href="{{ route($scope === 'wedding' ? 'app.weddings' : 'app.functions', [$r, 'new' => 1]) }}">@include('partials.icon', ['name' => 'plus']) {{ __('New booking') }}</a>
@endsection
@section('content')
<div class="fcal-bar">
  <a class="btn btn-ghost btn-sm" href="{{ route($scope === 'wedding' ? 'app.weddings.calendar' : 'app.functions.calendar', [$r, 'month' => $month->subMonth()->format('Y-m')]) }}" aria-label="{{ __('Previous month') }}">‹</a>
  <h2>{{ $month->format('F Y') }}</h2>
  <a class="btn btn-ghost btn-sm" href="{{ route($scope === 'wedding' ? 'app.weddings.calendar' : 'app.functions.calendar', [$r, 'month' => $month->addMonth()->format('Y-m')]) }}" aria-label="{{ __('Next month') }}">›</a>
  @if ($month->format('Y-m') !== \Carbon\CarbonImmutable::parse($today)->format('Y-m'))<a class="btn btn-ghost btn-sm" href="{{ route($scope === 'wedding' ? 'app.weddings.calendar' : 'app.functions.calendar', $r) }}">{{ __('This month') }}</a>@endif
  <span class="fcal-key"><i class="st-enquiry"></i>{{ __('Enquiry') }} <i class="st-provisional"></i>{{ __('Provisional') }} <i class="st-confirmed"></i>{{ __('Confirmed') }} <i class="st-completed"></i>{{ __('Completed') }}</span>
</div>
<div class="fcal">
  @for ($i = 0; $i < 7; $i++)<div class="fcal-h">{{ $start->addDays($i)->format('D') }}</div>@endfor
  @for ($i = 0; $i < 42; $i++)
    @php $d = $start->addDays($i); $k = $d->format('Y-m-d'); $items = $byDay->get($k, collect()); @endphp
    <div class="fcal-d {{ $d->month !== $month->month ? 'out' : '' }} {{ $k === $today ? 'today' : '' }}">
      <b>{{ $d->day }}</b>
      @foreach ($items->take(4) as $f)
        <a class="fcal-f st-{{ $f->status }}" href="{{ route('app.functions.show', [$r, $f]) }}" title="{{ $f->title }} · {{ $f->statusLabel() }}{{ $f->space ? ' · ' . $f->space->name : '' }}{{ $f->guests ? ' · ' . $f->guests . ' guests' : '' }}">
          @if ($f->starts)<small>{{ $f->starts }}</small>@endif {{ $f->title }}@if ($f->space)<em>{{ $f->space->name }}</em>@endif
        </a>
      @endforeach
      @if ($items->count() > 4)<a class="fcal-more" href="{{ route('app.functions.diary', [$r, 'from' => $k, 'days' => 1]) }}" target="_blank" rel="noopener">{{ __('+:v1 more', ['v1' => ($items->count() - 4)]) }}</a>@endif
    </div>
  @endfor
</div>
@if ($spaces->isEmpty())<p class="muted" style="margin-top:14px">{{ __('No rooms set up yet. Add your rooms in') }} <a href="{{ route('app.functions.setup', $r) }}">{{ __('Rooms & equipment') }}</a>.</p>@endif
@endsection
