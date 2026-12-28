@extends('layouts.bare')
@section('title', __('Menu') . ' · ' . $r->name)
@section('content')
<div style="max-width:560px;margin:12vh auto;padding:0 20px">
  <div class="card" style="padding:32px 28px">
    <h1 style="font-size:24px;margin:0 0 8px;text-align:center">{{ $r->name }}</h1>
    @if ($hidden)
      <p style="text-align:center;margin:0 0 18px"><b>{{ __('This menu is hidden, so guests can’t see it yet.') }}</b></p>
    @else
      <p style="text-align:center;margin:0 0 18px"><b>{{ __('Our menu isn’t online just yet. Please check back soon.') }}</b></p>
    @endif
    <div style="background:#f7f4ef;border-radius:12px;padding:16px 18px;font-size:14px;line-height:1.55">
      <b>{{ __('Run this business? To show your menu:') }}</b>
      <ol style="margin:8px 0 0;padding-left:20px">
        @unless ($staff)<li>{{ __('Sign in to BookSuite.') }}</li>@endunless
        <li>{{ __('Go to Menu.') }}</li>
        @if ($hidden)
          <li>{{ __('Open the menu and check the dishes and prices.') }}</li>
        @else
          <li>{{ __('Add your dishes, or import your menu from a PDF or photo.') }}</li>
        @endif
        <li>{{ __('Switch on Show to guests and save.') }}</li>
      </ol>
      <div style="margin-top:12px">
        @if ($staff)
          <a class="btn btn-primary btn-sm" href="{{ route('app.menu', $r) }}">{{ __('Go to Menu') }}</a>
        @else
          <a class="btn btn-primary btn-sm" href="{{ route('login') }}">{{ __('Sign in') }}</a>
        @endif
      </div>
    </div>
    @unless ($staff)<p style="text-align:center;margin:18px 0 0"><a href="{{ $r->homeUrl() }}">{{ __('Back to :name', ['name' => $r->name]) }}</a></p>@endunless
  </div>
</div>
@endsection
