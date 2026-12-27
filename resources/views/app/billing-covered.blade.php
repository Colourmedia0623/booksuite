@extends('layouts.app')
@section('title', __('Plan & billing'))
@section('heading', __('Plan & billing'))
@section('content')
<div class="card">
  <h2 style="margin-top:0">{{ __('Included in :v1’s Pro plan', ['v1' => ($payer->name)]) }}</h2>
  <p>{{ __(':v1 is one of the venues in your group, so it’s billed on :v2’s Pro plan as an extra venue:', ['v1' => ($restaurant->name), 'v2' => ($payer->name)]) }} <b>{{ __('£:v1 a month', ['v1' => (config('booksuite.extra_venue.month'))]) }}</b> {{ __('(excluding VAT). It has every module and Pro feature.') }}</p>
  @if (auth()->user()->is_admin || auth()->user()->can_($payer, 'owner'))<a class="btn btn-primary" href="{{ route('app.billing', $payer) }}">{{ __('Go to :v1’s billing', ['v1' => ($payer->name)]) }}</a>@endif
</div>
@endsection
