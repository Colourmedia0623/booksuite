@extends('layouts.app')
@section('title', __('Floor plan'))
@section('heading', __('Floor plan'))
@section('actions')
  @if (auth()->user()->can_($restaurant, 'manager'))<a class="btn btn-ghost" href="{{ route('app.floor.edit', $restaurant) }}">{{ __('Edit layout') }}</a>@endif
  <a class="btn btn-grad" href="{{ route('app.diary', $restaurant) }}?add=1">@include('partials.icon', ['name' => 'plus']) {{ __('New booking') }}</a>
@endsection
@section('content')
<div class="floor-wrap">
  <div>
    <div class="floor-sum" data-floor-sum></div>
    <p class="muted" style="margin:-6px 0 10px;font-size:13px">{{ __('Click a table to book it, seat a walk-in or open its booking.') }}</p>
    @foreach ($areas as $a)
      <h3 style="margin:4px 0 10px">{{ $a->name }}</h3>
      <div class="room live" style="margin-bottom:18px">
        <div class="room-canvas" data-w="{{ $a->width }}" style="width: {{ $a->width }}px; height: {{ $a->height }}px">
          @foreach ($a->tables as $t)
            <div class="tbl {{ in_array($t->shape, ['round', 'oval'], true) ? 'round' : '' }} {{ $t->shape === 'booth' ? 'booth' : '' }} {{ $t->online ? '' : 'offline' }}" data-table="{{ $t->id }}" data-min="{{ $t->min_covers }}" data-max="{{ $t->max_covers }}" data-shape="{{ $t->shape }}" data-w="{{ $t->w }}" data-h="{{ $t->h }}" style="left: {{ $t->x }}px; top: {{ $t->y }}px; width: {{ $t->w }}px; height: {{ $t->h }}px; {{ $t->rotation ? 'transform: rotate(' . $t->rotation . 'deg);' : '' }} cursor:pointer">
              <span class="tn">{{ $t->name }}</span><small>{{ $t->min_covers }}–{{ $t->max_covers }}</small><span class="tstate"></span><span class="tdetail"></span>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
    <div class="legend floor-legend"><span><i class="lg-free"></i>{{ __('Free') }}</span><span><i class="lg-later"></i>{{ __('Booked later today') }}</span><span><i class="lg-due"></i>{{ __('Booked now / due') }}</span><span><i class="lg-arrived"></i>{{ __('Arrived') }}</span><span><i class="lg-seated"></i>{{ __('Occupied (with time seated)') }}</span><span><i class="lg-over"></i>{{ __('Over their time') }}</span><span>{{ __('⚠ Allergies') }}</span></div>
  </div>
  <div class="card">
    <div class="card-head"><h2>{{ __('Coming up') }}</h2><span class="muted" style="font-size:13px">{{ __('Updates every 20s') }}</span></div>
    <div class="blist" data-upcoming><p class="muted">{{ __('Loading…') }}</p></div>
  </div>
</div>
@endsection
@push('scripts')
@php
  $floorOpts = [
    'feedUrl' => route('app.diary.feed', [$restaurant, 'day' => $day]),
    'diaryUrl' => route('app.diary', [$restaurant, 'view' => 'list', 'day' => $day]),
    'addUrl' => route('app.diary', [$restaurant, 'day' => $day, 'add' => 1]),
  ];
@endphp
<script>BookSuite.floorLive({!! json_encode($floorOpts, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) !!});</script>
@endpush
