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
<div class="fp" data-fplan data-mode="edit" data-guests="{{ (int) $f->guests }}" data-floor='@json($floor)' data-types='@json(\App\Support\FloorPlan::TYPES)' data-fill='@json($fill)'>
  <aside class="fp-side card">
    @php $isConf = $f->type === 'conference'; $kinds = \App\Support\FloorPlan::typesFor((string) $f->type); $want = $isConf ? 'c' : ($f->isWedding() ? 'w' : null); @endphp
    @if ($isConf || ! $f->isWedding())
      <h2>{{ __('Quick layouts') }}</h2>
      <p class="muted" style="font-size:12.5px;margin:-4px 0 8px">{{ __('Sets out the room for :v1 :v2, with the front at the top. Then move anything you like.', ['v1' => ($f->guests), 'v2' => ($isConf ? 'delegates' : 'guests')]) }}</p>
      <div class="fp-layouts">
        @foreach (['theatre' => 'Theatre', 'classroom' => 'Classroom', 'boardroom' => 'Boardroom', 'ushape' => 'U-shape', 'cabaret' => 'Cabaret', 'banquet' => 'Banquet'] as $lk => $ll)
          <button type="button" class="fp-lay" data-fp-layout="{{ $lk }}"><span class="fp-lay-ico fp-lay-{{ $lk }}"></span>{{ $ll }}</button>
        @endforeach
      </div>
      <h2 style="margin-top:16px">{{ __('Add to the room') }}</h2>
    @else
      <h2>{{ __('Add to the room') }}</h2>
    @endif
    <div class="fp-palette">
      @php $shownMore = false; @endphp
      @foreach ($kinds as $k => [$label, $w, $h, $seats, $round, $for])
        @if ($want && ! $shownMore && $for !== $want && $for !== 'a')
          @php $shownMore = true; @endphp
          <p class="fp-more muted">{{ $isConf ? __('For weddings and parties') : __('For conferences') }}</p>
        @endif
        <button type="button" class="fp-add" data-fp-add="{{ $k }}"><span class="fp-ico fp-ico-{{ $k }}"></span>{{ $label }}@if ($seats)<small>{{ __(':v1 seats', ['v1' => ($seats)]) }}</small>@endif</button>
      @endforeach
    </div>
    <h2 style="margin-top:16px">{{ __('The room') }}</h2>
    <div class="grid-2">
      <label class="field"><span>{{ __('Width, m') }}</span><input type="number" step="0.5" min="2" max="200" data-room="w"></label>
      <label class="field"><span>{{ __('Length, m') }}</span><input type="number" step="0.5" min="2" max="200" data-room="l"></label>
    </div>
    <p class="muted" style="font-size:13px;margin:0"><b data-fp-total></b> {{ __('for :v1 :v2.', ['v1' => ($f->guests), 'v2' => ($f->type === 'conference' ? 'delegates' : 'guests')]) }}</p>
    @if ($f->space && $saved->count())
      <form method="post" action="{{ route('app.functions.floor.save', [$r, $f]) }}" class="row" style="gap:6px;margin-top:12px" onsubmit="return confirm('Replace this plan with the saved one?')">@csrf<input type="hidden" name="do" value="load">
        <select name="name" style="flex:1">@foreach ($saved as $s)<option>{{ $s['name'] }}</option>@endforeach</select><button class="btn btn-ghost btn-sm">{{ __('Load') }}</button>
      </form>
      <small class="muted">{{ __('Layouts saved for :v1.', ['v1' => ($f->space->name)]) }}</small>
    @endif
  </aside>
  <div class="fp-main card">
    <div class="fp-bar">
      <small class="muted">{{ __('Drag to move. Arrow keys nudge it 10 cm, with Shift 1 m. Each square is 1 m.') }}</small>
      <span class="muted" data-fp-status style="font-size:13px"></span>
    </div>
    <svg class="fp-svg" role="img" aria-label="Floor plan"></svg>
    <div class="fp-panel" data-fp-panel hidden>
      <label class="field"><span>{{ __('Name') }}</span><input data-f="name" maxlength="40"></label>
      <label class="field"><span>{{ __('Seats') }}</span><input data-f="seats" type="number" min="0" max="40"></label>
      <label class="field"><span>{{ __('Width, m') }}</span><input data-f="w" type="number" step="0.1" min="0.3" max="30"></label>
      <label class="field"><span>{{ __('Depth, m') }}</span><input data-f="h" type="number" step="0.1" min="0.3" max="30"></label>
      <label class="field"><span>{{ __('Turn, °') }}</span><input data-f="rot" type="number" step="15" min="0" max="359"></label>
      <div class="row" style="gap:6px;align-self:flex-end"><button type="button" class="btn btn-ghost btn-sm" data-fp-turn>{{ __('Turn 45°') }}</button><button type="button" class="btn btn-ghost btn-sm" data-fp-dup>{{ __('Copy') }}</button><button type="button" class="btn btn-ghost btn-sm danger" data-fp-del>{{ __('Remove') }}</button></div>
    </div>
    <div class="row" style="gap:8px;flex-wrap:wrap;margin-top:12px">
      <form method="post" action="{{ route('app.functions.floor.save', [$r, $f]) }}" data-fp-form>@csrf<input type="hidden" name="floor"><input type="hidden" name="do" value="save"><button class="btn btn-primary">{{ __('Save floor plan') }}</button></form>
      @if ($f->space)
      <form method="post" action="{{ route('app.functions.floor.save', [$r, $f]) }}" data-fp-form class="row" style="gap:6px">@csrf<input type="hidden" name="floor"><input type="hidden" name="do" value="save_room">
        <input name="name" placeholder="{{ __('e.g. Wedding, 12 rounds') }}" maxlength="60" required style="width:200px"><button class="btn btn-ghost">{{ __('Save and keep for :v1', ['v1' => ($f->space->name)]) }}</button></form>
      @endif
      <a class="btn btn-ghost" href="{{ route('app.functions.guests', [$r, $f]) }}">{{ __('Seat the guests →') }}</a>
    </div>
  </div>
</div>
</div>
@endsection
