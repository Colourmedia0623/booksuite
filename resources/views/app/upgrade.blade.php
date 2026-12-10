@extends('layouts.app')
@section('title', 'Upgrade')
@section('heading', $feature)
@section('content')
<div class="card" style="max-width:620px">
  <h2>{{ $feature }} is part of the {{ $plan }} plan</h2>
  <p>{{ $restaurant->name }} is on the {{ config('booksuite.plans.' . $restaurant->plan() . '.name') }} plan. Move up to {{ $plan }} to use this.</p>
  @if ($role === 'owner')<a class="btn btn-primary" href="{{ route('app.billing', $restaurant) }}">See plans</a>@else<p class="muted">Ask the restaurant’s owner to change the plan.</p>@endif
</div>
@endsection
