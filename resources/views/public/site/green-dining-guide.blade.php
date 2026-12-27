@extends('layouts.site')
@section('title', __('BookSuite and the Green Dining Guide · BookSuite'))
@section('description', 'Restaurants on the Green Dining Guide can take bookings from their listing straight into BookSuite.')
@php $app = config('booksuite.app_url'); @endphp
@section('content')
<div class="page-head x-banner" style="{{ \App\Support\SiteImages::banner('banner-gdg', 'growth-hero') }}">
  <p class="eyebrow">{{ __('Partner') }}</p>
  <h1>{{ __('Bookings from the Green Dining Guide') }}</h1>
  <p class="sub">{{ __('The') }} <a href="https://www.greendiningguide.co.uk" target="_blank" rel="noopener">{{ __('Green Dining Guide') }}</a> {{ __('helps people find great vegan, vegetarian and plant-friendly places to eat. If your restaurant is listed and uses BookSuite, guide readers can book a table without leaving your listing.') }}</p>
</div>
<section class="section">
  <div class="steps">
    <div class="step"><h3>{{ __('Set up BookSuite') }}</h3><p class="muted" style="margin:0">{{ __('Add your tables and opening hours, and switch on online booking.') }}</p></div>
    <div class="step"><h3>{{ __('Link your listing') }}</h3><p class="muted" style="margin:0">{{ __('Put your BookSuite booking page address in your listing’s booking settings on the guide.') }}</p></div>
    <div class="step"><h3>{{ __('Take bookings') }}</h3><p class="muted" style="margin:0">{{ __('Your listing shows the BookSuite booking form. Bookings land in your diary marked “Green Dining Guide”.') }}</p></div>
  </div>
  <p class="muted center" style="margin-top:26px">{{ __('BookSuite access can be included with the guide’s Premium listing. Ask the guide team for details, or') }} <a href="{{ config('booksuite.site_url') }}/contact">{{ __('contact us') }}</a>.</p>
</section>
<section class="section"><div class="cta-band"><h2>{{ __('Already listed?') }}</h2><p>{{ __('Start your free trial and link your listing today.') }}</p><a class="btn btn-lg btn-white" href="{{ $app }}/signup">{{ __('Start your free trial') }}</a></div></section>
@endsection
