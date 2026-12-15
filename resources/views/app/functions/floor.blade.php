@extends('layouts.app')
@section('title', 'Floor plan · ' . $f->title)
@section('heading', $f->title)
@php
  $r = $restaurant;
  $floor = $f->floor ?: ['w' => $f->space?->width_m ?: 20, 'l' => $f->space?->length_m ?: 15, 'items' => []];
  $fill = $f->guestList->where('rsvp', 'yes')->whereNotNull('table_key')->countBy('table_key')->all();
  $saved = collect((array) $f->space?->floors);
@endphp
@push('scripts')<script src="{{ asset('assets/fplan.js') }}?v={{ filemtime(public_path('assets/fplan.js')) }}" defer></script>@endpush
@section('content')
<div class="{{ $f->isWedding() ? 'wd-scope' : '' }}">
@include('app.functions.tabs')
<div class="fp" data-fplan data-mode="edit" data-floor='@json($floor)' data-types='@json(\App\Support\FloorPlan::TYPES)' data-fill='@json($fill)'>
  <aside class="fp-side card">
    <h2>Add to the room</h2>
    <div class="fp-palette">
      @foreach (\App\Support\FloorPlan::TYPES as $k => [$label, $w, $h, $seats])
        <button type="button" class="fp-add" data-fp-add="{{ $k }}"><span class="fp-ico fp-ico-{{ $k }}"></span>{{ $label }}@if ($seats)<small>{{ $seats }} seats</small>@endif</button>
      @endforeach
    </div>
    <h2 style="margin-top:16px">The room</h2>
    <div class="grid-2">
      <label class="field"><span>Width, m</span><input type="number" step="0.5" min="2" max="200" data-room="w"></label>
      <label class="field"><span>Length, m</span><input type="number" step="0.5" min="2" max="200" data-room="l"></label>
    </div>
    <p class="muted" style="font-size:13px;margin:0"><b data-fp-total></b> for {{ $f->guests }} {{ $f->type === 'conference' ? 'delegates' : 'guests' }}.</p>
    @if ($f->space && $saved->count())
      <form method="post" action="{{ route('app.functions.floor.save', [$r, $f]) }}" class="row" style="gap:6px;margin-top:12px" onsubmit="return confirm('Replace this plan with the saved one?')">@csrf<input type="hidden" name="do" value="load">
        <select name="name" style="flex:1">@foreach ($saved as $s)<option>{{ $s['name'] }}</option>@endforeach</select><button class="btn btn-ghost btn-sm">Load</button>
      </form>
      <small class="muted">Layouts saved for {{ $f->space->name }}.</small>
    @endif
  </aside>
  <div class="fp-main card">
    <div class="fp-bar">
      <small class="muted">Drag to move. Arrow keys nudge it 10 cm, with Shift 1 m. Each square is 1 m.</small>
      <span class="muted" data-fp-status style="font-size:13px"></span>
    </div>
    <svg class="fp-svg" role="img" aria-label="Floor plan"></svg>
    <div class="fp-panel" data-fp-panel hidden>
      <label class="field"><span>Name</span><input data-f="name" maxlength="40"></label>
      <label class="field"><span>Seats</span><input data-f="seats" type="number" min="0" max="40"></label>
      <label class="field"><span>Width, m</span><input data-f="w" type="number" step="0.1" min="0.3" max="30"></label>
      <label class="field"><span>Depth, m</span><input data-f="h" type="number" step="0.1" min="0.3" max="30"></label>
      <label class="field"><span>Turn, °</span><input data-f="rot" type="number" step="15" min="0" max="359"></label>
      <div class="row" style="gap:6px;align-self:flex-end"><button type="button" class="btn btn-ghost btn-sm" data-fp-turn>Turn 45°</button><button type="button" class="btn btn-ghost btn-sm" data-fp-dup>Copy</button><button type="button" class="btn btn-ghost btn-sm danger" data-fp-del>Remove</button></div>
    </div>
    <div class="row" style="gap:8px;flex-wrap:wrap;margin-top:12px">
      <form method="post" action="{{ route('app.functions.floor.save', [$r, $f]) }}" data-fp-form>@csrf<input type="hidden" name="floor"><input type="hidden" name="do" value="save"><button class="btn btn-primary">Save floor plan</button></form>
      @if ($f->space)
      <form method="post" action="{{ route('app.functions.floor.save', [$r, $f]) }}" data-fp-form class="row" style="gap:6px">@csrf<input type="hidden" name="floor"><input type="hidden" name="do" value="save_room">
        <input name="name" placeholder="e.g. Wedding, 12 rounds" maxlength="60" required style="width:200px"><button class="btn btn-ghost">Save and keep for {{ $f->space->name }}</button></form>
      @endif
      <a class="btn btn-ghost" href="{{ route('app.functions.guests', [$r, $f]) }}">Seat the guests →</a>
    </div>
  </div>
</div>
</div>
@endsection
