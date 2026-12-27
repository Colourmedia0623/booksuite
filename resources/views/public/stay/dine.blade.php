@extends('layouts.bare')
@section('title', 'Reserve a table · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
@php $pic = \App\Support\DesignKit::photoUrl($r) ?: $outlets->map(fn ($o) => $o->diningPhotoUrl())->filter()->first(); @endphp
@unless ($embed ?? false)@include('public.partials.venue-head')@endunless
<div class="sh sh-full{{ $embed ? ' embed' : '' }}">
  @if ($r->setting('stays_notice'))<div class="rp-notice">{{ $r->setting('stays_notice') }}</div>@endif
  <div class="sdates">
    <div class="sdates-pic">@if ($pic)<img src="{{ $pic }}" alt="" data-dinepic>@else<span class="shc-noimg"></span>@endif</div>
    <div class="sdates-r">
      <a class="sdates-back" href="{{ route('public.stay.search', [$r] + ($embed ? ['embed' => 1] : [])) }}" aria-label="{{ __('Back') }}">‹</a>
      <h1 class="sdates-h dine-h">{{ __('Reserve a table.') }} <span>{{ __('Pick a time, we’ll save you a seat.') }}</span></h1>
      <div class="dine-box">
        <p class="dine-q"><b>{{ __('Restaurant.') }}</b> <span>{{ __('Where would you like to eat?') }}</span></p>
        @foreach ($outlets as $o)
          <a class="dine-pick" href="{{ route('public.book', [$o] + ($embed ? ['embed' => 1] : [])) }}" data-pic="{{ $o->diningPhotoUrl() }}"><span><b>{{ $o->name }}</b>@if ($o->cuisine ?? null)<small>{{ $o->cuisine }}</small>@endif</span>@if ($o->diningPhotoUrl())<img src="{{ $o->diningPhotoUrl() }}" alt="">@endif</a>
        @endforeach
      </div>
    </div>
  </div>
</div>
<script>(function () { var big = document.querySelector('[data-dinepic]'); document.querySelectorAll('.dine-pick').forEach(function (a) { a.addEventListener('mouseenter', function () { if (big && a.dataset.pic) { big.src = a.dataset.pic; } }); }); })();</script>
@endsection
