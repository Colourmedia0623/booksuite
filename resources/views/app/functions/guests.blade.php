@extends('layouts.app')
@section('title', 'Guests & seating · ' . $f->title)
@section('heading', $f->title)
@php $r = $restaurant; $post = route('app.functions.guests.save', [$r, $f]); @endphp
@push('scripts')<script src="{{ asset('assets/seat.js') }}?v={{ filemtime(public_path('assets/seat.js')) }}" defer></script>@endpush
@section('content')
<div class="{{ $f->isWedding() ? 'wd-scope' : '' }}">
@include('app.functions.tabs')
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
<p class="muted" style="margin-top:0">{{ $f->portal_guests ? 'The client can add guests, replies, menu choices and seating in their portal until ' . $f->date->subDays((int) ($r->setting('functions_lock_days') ?? 7))->format(\App\Support\Region::fmt('j M')) . '. You can change it any time.' : __('Only your team keeps this list: the client’s portal doesn’t show it.') }}</p>
<div class="fn-grid">
  <div class="card">
    <h2>{{ __('Guest list') }}</h2>
    @include('partials.event-guests', ['post' => $post, 'locked' => false, 'staff' => true, 'download' => route('app.functions.guests.csv', [$r, $f])])
  </div>
  <div>
    <div class="card">
      <h2>{{ __('Seating plan') }}</h2>
      @include('partials.event-seating', ['save' => $post, 'locked' => false, 'staff' => true])
      <p style="margin:10px 0 0"><a href="{{ route('app.functions.floor', [$r, $f]) }}">{{ __('Change the tables on the floor plan →') }}</a></p>
    </div>
    @php $courses = \App\Support\WeddingPlan::courses($f); $pm = \App\Support\WeddingPlan::planner($f)['menu'] ?? []; $venueMenus = $r->menus()->orderBy('sort')->get(); @endphp
    <div class="card" id="menu">
      <h2>{{ __('Wedding menu') }}</h2>
      <p class="muted" style="font-size:13px;margin-top:-4px">{{ __('The dishes guests choose from, course by course. The couple picks for each guest in their planning page, guests can choose when they reply on the couple’s website, and the kitchen gets the counts on the event order.') }}</p>
      @if ($courses)
        <div class="wm-courses">@foreach ($courses as $c)<div><b>{{ $c['name'] }}</b>@foreach ($c['options'] as $o)<span>{{ $o['name'] }}@foreach ($o['tags'] as $tg) <em>{{ $tg }}</em>@endforeach</span>@endforeach</div>@endforeach</div>
      @endif
      @if ($venueMenus->count())
      <form method="post" action="{{ $post }}" class="row" style="gap:6px;margin:10px 0">@csrf<input type="hidden" name="do" value="menu">
        <select name="menu_id" required style="flex:1"><option value="">{{ __('Use one of your menus…') }}</option>@foreach ($venueMenus as $vm)<option value="{{ $vm->id }}" @selected(($pm['menu_id'] ?? null) == $vm->id)>{{ $vm->name }}</option>@endforeach</select>
        <button class="btn btn-ghost btn-sm">{{ __('Use this menu') }}</button>
      </form>
      @endif
      <details @if (! $courses) open @endif><summary class="muted" style="font-size:13px;cursor:pointer">{{ $courses ? __('Change the dishes by hand') : __('Or type the menu') }}</summary>
        <form method="post" action="{{ $post }}" style="margin-top:8px">@csrf<input type="hidden" name="do" value="menu">
          <textarea name="menu_text" rows="10" maxlength="6000" placeholder="{{ __('Starter
- Ham hock terrine | piccalilli, toasted sourdough
- Roast beetroot salad (V) | whipped goat’s cheese

Main course
- Cumbrian beef | dauphinoise, red wine jus
- Wild mushroom risotto (V)

Dessert
- Sticky toffee pudding') }}">{{ \App\Support\WeddingPlan::menuText($courses) }}</textarea>
          <p class="muted" style="font-size:12.5px;margin:4px 0">{{ __('A line for each course, then a line starting with “-” for each dish. Add “| …” for a description, and (V), (VG) or (GF) for dietary labels.') }}</p>
          <button class="btn btn-ghost btn-sm">{{ __('Save the menu') }}</button>
        </form>
      </details>
    </div>
  </div>
</div>
</div>
@endsection
