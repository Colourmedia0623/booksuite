@extends('layouts.app')
@section('title', 'Guests & seating · ' . $f->title)
@section('heading', $f->title)
@php $r = $restaurant; $post = route('app.functions.guests.save', [$r, $f]); @endphp
@push('scripts')<script src="{{ asset('assets/seat.js') }}?v={{ filemtime(public_path('assets/seat.js')) }}" defer></script>@endpush
@section('content')
<div class="{{ $f->isWedding() ? 'wd-scope' : '' }}">
@include('app.functions.tabs')
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
<p class="muted" style="margin-top:0">{{ $f->portal_guests ? 'The client can add guests, replies, menu choices and seating in their portal until ' . $f->date->subDays((int) ($r->setting('functions_lock_days') ?? 7))->format(\App\Support\Region::fmt('j M')) . '. You can change it any time.' : 'Only your team keeps this list: the client’s portal doesn’t show it.' }}</p>
<div class="fn-grid">
  <div class="card">
    <h2>Guest list</h2>
    @include('partials.event-guests', ['post' => $post, 'locked' => false, 'staff' => true, 'download' => route('app.functions.guests.csv', [$r, $f])])
  </div>
  <div>
    <div class="card">
      <h2>Seating plan</h2>
      @include('partials.event-seating', ['save' => $post, 'locked' => false, 'staff' => true])
      <p style="margin:10px 0 0"><a href="{{ route('app.functions.floor', [$r, $f]) }}">Change the tables on the floor plan →</a></p>
    </div>
    <form class="card" method="post" action="{{ $post }}">@csrf<input type="hidden" name="do" value="meals">
      <h2>Menu choices</h2>
      <p class="muted" style="font-size:13px;margin-top:-4px">One per line. Guests are given these to choose from, and the kitchen gets the counts on the event order.</p>
      <textarea name="meals" rows="4" maxlength="2000" placeholder="Beef&#10;Salmon&#10;Wild mushroom risotto (v)&#10;Children’s menu">{{ implode("\n", (array) (\App\Support\WeddingPlan::planner($f)['meals'] ?? [])) }}</textarea>
      <button class="btn btn-ghost btn-sm" style="margin-top:8px">Save</button>
    </form>
  </div>
</div>
</div>
@endsection
