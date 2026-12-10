@extends('layouts.app')
@section('title', 'Tables & rooms')
@section('heading', 'Tables & rooms')
@section('actions')
  <button class="btn btn-primary" type="button" data-save>Save floor plan</button>
@endsection
@section('content')
@php
  $state = ['areas' => [], 'tables' => []];
  foreach ($areas as $a) {
      $state['areas'][] = ['id' => $a->id, 'key' => 'a' . $a->id, 'name' => $a->name, 'width' => $a->width, 'height' => $a->height];
      foreach ($a->tables as $t) {
          $state['tables'][] = ['id' => $t->id, 'area' => 'a' . $a->id, 'name' => $t->name, 'min' => $t->min_covers, 'max' => $t->max_covers, 'online' => $t->online, 'shape' => $t->shape, 'x' => $t->x, 'y' => $t->y, 'w' => $t->w, 'h' => $t->h, 'rotation' => $t->rotation];
      }
  }
  if (! $state['areas']) { $state['areas'][] = ['id' => null, 'key' => 'new', 'name' => 'Main room', 'width' => 1000, 'height' => 640]; }
@endphp
<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:14px">
  <nav class="tabs" data-area-tabs></nav>
  <button class="btn btn-ghost btn-sm" type="button" data-add-area>@include('partials.icon', ['name' => 'plus']) Room</button>
  <button class="btn btn-ghost btn-sm" type="button" data-rename-area>Rename room</button>
  <button class="btn btn-ghost btn-sm" type="button" data-del-area>Remove room</button>
  <span style="flex:1"></span>
  <button class="btn btn-soft btn-sm" type="button" data-add-table>+ Square table</button>
  <button class="btn btn-soft btn-sm" type="button" data-add-round>+ Round table</button>
  <button class="btn btn-ghost btn-sm" type="button" data-grow>Taller room</button>
</div>
<div class="floor-wrap">
  <div class="room edit" data-room><div class="room-canvas" data-canvas></div></div>
  <div class="card" data-panel></div>
</div>
@endsection
@push('scripts')
<script>BookSuite.floorEditor({ state: @json($state), saveUrl: @json(route('app.floor.save', $restaurant)) });</script>
@endpush
