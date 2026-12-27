@extends('layouts.site')
@section('title', __('Features · BookSuite'))
@section('description', 'Everything BookSuite does: online bookings, diary, live floor plan, reminders, deposits, waitlist, self-serve ordering, till, stock, menus, vouchers, events and reports.')
@php $site = config('booksuite.site_url'); $app = config('booksuite.app_url'); @endphp
@section('content')
<div class="page-head x-banner" style="{{ \App\Support\SiteImages::banner('banner-features', 'home-growth') }}">
  <p class="eyebrow">{{ __('Features') }}</p>
  <h1>{{ __('Everything you need to run your restaurant') }}</h1>
  <p class="sub">{{ __('From the first click on your website to the thank-you email the morning after. Every feature is included in the free trial.') }}</p>
</div>
@foreach (\App\Support\Features::PILLARS as $pk => [$num, $pname, $pline])
  <section class="x-sec {{ $loop->odd ? '' : 'x-tint' }}" style="padding-top:{{ $loop->first ? '30px' : '' }}">
    <div class="x-wrap">
      <p class="x-eyebrow"><span class="x-tag">{{ $num }}</span> {{ $pname }}</p>
      <h2>{{ $pline }}</h2>
      <div class="x-fcards">
        @foreach (\App\Support\Features::forPillar($pk) as $slug => $f)
          <a class="x-fcard" href="{{ $site }}/features/{{ $slug }}">@include('partials.icon', ['name' => $f['icon']])<b>{{ $f['name'] }}</b><span>{{ $f['card'] }}</span><em>{{ __('Learn more →') }}</em></a>
        @endforeach
      </div>
    </div>
  </section>
@endforeach
@include('public.site.cta')
@endsection
