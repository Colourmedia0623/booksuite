@extends('layouts.bare')
@section('title', __('Menu') . ' · ' . $r->name)
@section('content')
<div style="max-width:520px;margin:12vh auto;padding:0 20px">
  <div class="card" style="text-align:center;padding:32px 28px">
    <h1 style="font-size:24px;margin:0 0 8px">{{ $r->name }}</h1>
    @if ($staff)
      <p class="muted" style="margin:0 0 20px">{{ __('There’s no menu with dishes on it yet. Add one, or import your menu from a PDF or photo, under Menu.') }}</p>
      <a class="btn btn-primary" href="{{ route('app.menu', $r) }}">{{ __('Go to Menu') }}</a>
    @else
      <p class="muted" style="margin:0 0 20px">{{ __('Our menu isn’t online just yet. Please check back soon.') }}</p>
      <a class="btn btn-primary" href="{{ $r->homeUrl() }}">{{ __('Back to :name', ['name' => $r->name]) }}</a>
    @endif
  </div>
</div>
@endsection
