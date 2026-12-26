@extends('layouts.app')
@section('title', 'Plan & billing')
@section('heading', 'Plan & billing')
@section('content')
<div class="card">
  <h2 style="margin-top:0">Included in {{ $payer->name }}’s Pro plan</h2>
  <p>{{ $restaurant->name }} is one of the venues in your group, so it’s billed on {{ $payer->name }}’s Pro plan as an extra venue: <b>£{{ config('booksuite.extra_venue.month') }} a month</b> (excluding VAT). It has every module and Pro feature.</p>
  @if (auth()->user()->is_admin || auth()->user()->can_($payer, 'owner'))<a class="btn btn-primary" href="{{ route('app.billing', $payer) }}">Go to {{ $payer->name }}’s billing</a>@endif
</div>
@endsection
