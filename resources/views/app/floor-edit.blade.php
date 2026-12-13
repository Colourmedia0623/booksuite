@extends('layouts.app')
@section('title', 'Tables & dining areas')
@section('heading', 'Tables & dining areas')
@section('actions')
  <button class="btn btn-primary" type="button" data-save>Save floor plan</button>
@endsection
@section('content')
@if ($restaurant->allows('stays'))<div class="notice" style="margin-bottom:12px">These are the tables in your restaurant and bar. Bedrooms, cottages and pods are set up in <a href="{{ route('app.stays.setup', $restaurant) }}">Rooms &amp; stays → Rooms &amp; prices</a>.</div>@endif
@php
  $state = ['areas' => [], 'tables' => []];
  foreach ($areas as $a) {
      $state['areas'][] = ['id' => $a->id, 'key' => 'a' . $a->id, 'name' => $a->name, 'width' => $a->width, 'height' => $a->height];
      foreach ($a->tables as $t) {
          $state['tables'][] = ['id' => $t->id, 'area' => 'a' . $a->id, 'name' => $t->name, 'min' => $t->min_covers, 'max' => $t->max_covers, 'online' => $t->online, 'shape' => $t->shape, 'x' => $t->x, 'y' => $t->y, 'w' => $t->w, 'h' => $t->h, 'rotation' => $t->rotation];
      }
  }
  $state['presets'] = array_values((array) ($restaurant->settings['table_types'] ?? []));
  if (! $state['areas']) { $state['areas'][] = ['id' => null, 'key' => 'new', 'name' => 'Restaurant', 'width' => 1000, 'height' => 640]; }
@endphp
<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:14px">
  <nav class="tabs" data-area-tabs></nav>
  <button class="btn btn-ghost btn-sm" type="button" data-add-area>@include('partials.icon', ['name' => 'plus']) Dining area</button>
  <button class="btn btn-ghost btn-sm" type="button" data-rename-area>Rename area</button>
  <button class="btn btn-ghost btn-sm" type="button" data-del-area>Remove area</button>
  <span style="flex:1"></span>
  <select class="input" style="width:auto;height:36px;font-weight:700" data-add-preset aria-label="Add a table"><option value="">+ Add table…</option></select>
  <button class="btn btn-ghost btn-sm" type="button" data-grow>Taller area</button>
</div>
<div class="floor-wrap">
  <div class="room edit" data-room><div class="room-canvas" data-canvas></div></div>
  <div class="card" data-panel></div>
</div>

<div class="card" style="margin-top:18px">
  <h2>Joined tables</h2>
  <p>Tables you can push together for bigger groups. When no single table fits a party, BookSuite uses the smallest free set here. Save the floor plan first if you’ve just added tables.</p>
  @if ($combos->isNotEmpty())
    <div class="blist" style="margin-bottom:18px">
      @foreach ($combos as $c)
        <div class="brow" style="grid-template-columns: 1fr auto; cursor:default">
          <div><b>{{ $c->names($allTables) }}</b><br><small class="muted">{{ $c->min_covers }}–{{ $c->max_covers }} people{{ $c->online ? ' · bookable online' : ' · staff only' }}</small></div>
          <form method="post" action="{{ route('app.floor.combos.delete', [$restaurant, $c]) }}">@csrf<button class="btn btn-danger btn-sm">Remove</button></form>
        </div>
      @endforeach
    </div>
  @endif
  @if ($allTables->count() >= 2)
    <form method="post" action="{{ route('app.floor.combos', $restaurant) }}">@csrf
      <div class="field"><span>Tables to join</span>
        <div style="display:flex;flex-wrap:wrap;gap:8px">
          @foreach ($allTables as $t)
            <label class="check" style="margin:0"><input type="checkbox" name="tables[]" value="{{ $t->id }}" @checked(in_array($t->id, old('tables', [])))> {{ $t->name }} <small class="muted">({{ $t->max_covers }})</small></label>
          @endforeach
        </div>
      </div>
      <div class="grid-3">
        <label class="field"><span>Fewest people</span><input type="number" name="min" min="1" max="99" value="{{ old('min', 5) }}" required></label>
        <label class="field"><span>Most people</span><input type="number" name="max" min="1" max="200" value="{{ old('max', 8) }}" required></label>
        <label class="check" style="align-self:end;margin-bottom:14px"><input type="checkbox" name="online" value="1" checked> Bookable online</label>
      </div>
      <button class="btn btn-primary">Add joined tables</button>
    </form>
  @else
    <p class="muted">Add at least two tables to your floor plan first.</p>
  @endif
</div>
@endsection
@push('scripts')
<script>BookSuite.floorEditor({ state: @json($state), saveUrl: @json(route('app.floor.save', $restaurant)) });</script>
@endpush
