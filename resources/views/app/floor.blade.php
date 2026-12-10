@extends('layouts.app')
@section('title', 'Floor plan')
@section('heading', 'Floor plan')
@section('actions')
  @if (auth()->user()->can_($restaurant, 'manager'))<a class="btn btn-ghost" href="{{ route('app.floor.edit', $restaurant) }}">Edit layout</a>@endif
  <a class="btn btn-grad" href="{{ route('app.diary', $restaurant) }}?add=1">@include('partials.icon', ['name' => 'plus']) New booking</a>
@endsection
@section('content')
<div class="floor-wrap">
  <div>
    @foreach ($areas as $a)
      <h3 style="margin:4px 0 10px">{{ $a->name }}</h3>
      <div class="room" style="margin-bottom:18px">
        <div class="room-canvas" style="width: {{ $a->width }}px; height: {{ $a->height }}px">
          @foreach ($a->tables as $t)
            <div class="tbl {{ $t->shape === 'round' ? 'round' : '' }} {{ $t->online ? '' : 'offline' }}" data-table="{{ $t->id }}" style="left: {{ $t->x }}px; top: {{ $t->y }}px; width: {{ $t->w }}px; height: {{ $t->h }}px; {{ $t->rotation ? 'transform: rotate(' . $t->rotation . 'deg);' : '' }} cursor:pointer">
              <span>{{ $t->name }}</span><small>{{ $t->min_covers }}–{{ $t->max_covers }}</small><span class="who"></span>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
    <div class="legend"><span><i style="background:#eef1e9;border:2px solid #c9d2bd"></i>Free</span><span><i style="background:#e2e8da;border:2px solid var(--violet)"></i>Booked now</span><span><i style="background:var(--sky-soft);border:2px solid var(--sky)"></i>Arrived</span><span><i style="background:var(--teal)"></i>Seated</span></div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Coming up</h2><span class="muted" style="font-size:13px">Updates every 20s</span></div>
    <div class="blist" data-upcoming><p class="muted">Loading…</p></div>
  </div>
</div>
@endsection
@push('scripts')
<script>BookSuite.floorLive({ feedUrl: @json(route('app.diary.feed', [$restaurant, 'day' => $day])), diaryUrl: @json(route('app.diary', [$restaurant, 'view' => 'list'])) });</script>
@endpush
