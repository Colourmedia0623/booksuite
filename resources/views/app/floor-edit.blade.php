@extends('layouts.app')
@section('title', __('Tables & dining areas'))
@section('heading', __('Tables & dining areas'))
@section('actions')
  <button class="btn btn-primary" type="button" data-save>{{ __('Save floor plan') }}</button>
@endsection
@section('content')
@if ($restaurant->allows('stays'))<div class="notice" style="margin-bottom:12px">{{ __('These are the tables in your restaurant and bar. Bedrooms, cottages and pods are set up in') }} <a href="{{ route('app.stays.setup', $restaurant) }}">{{ __('Rooms & stays → Rooms & prices') }}</a>.</div>@endif
@php
  $state = ['areas' => [], 'tables' => []];
  foreach ($areas as $a) {
      $state['areas'][] = ['id' => $a->id, 'key' => 'a' . $a->id, 'name' => $a->name, 'width' => $a->width, 'height' => $a->height];
      foreach ($a->tables as $t) {
          $state['tables'][] = ['id' => $t->id, 'area' => 'a' . $a->id, 'name' => $t->name, 'min' => $t->min_covers, 'max' => $t->max_covers, 'online' => $t->online, 'shape' => $t->shape, 'x' => $t->x, 'y' => $t->y, 'w' => $t->w, 'h' => $t->h, 'rotation' => $t->rotation];
      }
  }
  $state['presets'] = array_values((array) ($restaurant->settings['table_types'] ?? []));
  if (! $state['areas']) { $state['areas'][] = ['id' => null, 'key' => 'new', 'name' => __('Restaurant'), 'width' => 1000, 'height' => 640]; }
@endphp
<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:14px">
  <nav class="tabs" data-area-tabs></nav>
  <button class="btn btn-ghost btn-sm" type="button" data-add-area>@include('partials.icon', ['name' => 'plus']) {{ __('Dining area') }}</button>
  <button class="btn btn-ghost btn-sm" type="button" data-rename-area>{{ __('Rename area') }}</button>
  <button class="btn btn-ghost btn-sm" type="button" data-del-area>{{ __('Remove area') }}</button>
  <span style="flex:1"></span>
  <button class="btn btn-ghost btn-sm" type="button" data-grow>{{ __('Taller area') }}</button>
</div>
<div class="floor-wrap fl-edit">
  <div class="card fl-side"><h3>{{ __('Add to the room') }}</h3><div data-palette></div></div>
  <div class="room edit" data-room><div class="room-canvas" data-canvas></div></div>
  <div class="card" data-panel></div>
</div>

<div class="card" style="margin-top:18px">
  <h2>{{ __('Joined tables') }}</h2>
  <p>{{ __('Tables you can push together for bigger groups. When no single table fits a party, BookSuite uses the smallest free set here. Save the floor plan first if you’ve just added tables.') }}</p>
  @if ($combos->isNotEmpty())
    <div class="blist" style="margin-bottom:18px">
      @foreach ($combos as $c)
        <div class="brow" style="grid-template-columns: 1fr auto; cursor:default">
          <div><b>{{ $c->names($allTables) }}</b><br><small class="muted">{{ __(':v1–:v2 people:v3', ['v1' => ($c->min_covers), 'v2' => ($c->max_covers), 'v3' => ($c->online ? ' · bookable online' : ' · staff only')]) }}</small></div>
          <form method="post" action="{{ route('app.floor.combos.delete', [$restaurant, $c]) }}">@csrf<button class="btn btn-danger btn-sm">{{ __('Remove') }}</button></form>
        </div>
      @endforeach
    </div>
  @endif
  @if ($allTables->count() >= 2)
    <form method="post" action="{{ route('app.floor.combos', $restaurant) }}">@csrf
      <div class="field"><span>{{ __('Tables to join') }}</span>
        <div style="display:flex;flex-wrap:wrap;gap:8px">
          @foreach ($allTables as $t)
            <label class="check" style="margin:0"><input type="checkbox" name="tables[]" value="{{ $t->id }}" @checked(in_array($t->id, old('tables', [])))> {{ $t->name }} <small class="muted">({{ $t->max_covers }})</small></label>
          @endforeach
        </div>
      </div>
      <div class="grid-3">
        <label class="field"><span>{{ __('Fewest people') }}</span><input type="number" name="min" min="1" max="99" value="{{ old('min', 5) }}" required></label>
        <label class="field"><span>{{ __('Most people') }}</span><input type="number" name="max" min="1" max="200" value="{{ old('max', 8) }}" required></label>
        <label class="check" style="align-self:end;margin-bottom:14px"><input type="checkbox" name="online" value="1" checked> {{ __('Bookable online') }}</label>
      </div>
      <button class="btn btn-primary">{{ __('Add joined tables') }}</button>
    </form>
  @else
    <p class="muted">{{ __('Add at least two tables to your floor plan first.') }}</p>
  @endif
</div>
@endsection
@push('scripts')
<script>BookSuite.floorEditor({ state: @json($state), saveUrl: @json(route('app.floor.save', $restaurant)) });</script>
@endpush
