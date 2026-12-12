@extends('layouts.site')
@section('title', 'BookSuite and the Green Dining Guide · BookSuite')
@section('description', 'Restaurants on the Green Dining Guide can take bookings from their listing straight into BookSuite.')
@php $app = config('booksuite.app_url'); @endphp
@section('content')
<div class="page-head x-banner" style="{{ \App\Support\SiteImages::banner('banner-gdg', 'growth-hero') }}">
  <p class="eyebrow">Partner</p>
  <h1>Bookings from the Green Dining Guide</h1>
  <p class="sub">The <a href="https://www.greendiningguide.co.uk" target="_blank" rel="noopener">Green Dining Guide</a> helps people find great vegan, vegetarian and plant-friendly places to eat. If your restaurant is listed and uses BookSuite, guide readers can book a table without leaving your listing.</p>
</div>
<section class="section">
  <div class="steps">
    <div class="step"><h3>Set up BookSuite</h3><p class="muted" style="margin:0">Add your tables and opening hours, and switch on online booking.</p></div>
    <div class="step"><h3>Link your listing</h3><p class="muted" style="margin:0">Put your BookSuite booking page address in your listing’s booking settings on the guide.</p></div>
    <div class="step"><h3>Take bookings</h3><p class="muted" style="margin:0">Your listing shows the BookSuite booking form. Bookings land in your diary marked “Green Dining Guide”.</p></div>
  </div>
  <p class="muted center" style="margin-top:26px">BookSuite access can be included with the guide’s Premium listing. Ask the guide team for details, or <a href="{{ config('booksuite.site_url') }}/contact">contact us</a>.</p>
</section>
<section class="section"><div class="cta-band"><h2>Already listed?</h2><p>Start your free trial and link your listing today.</p><a class="btn btn-lg btn-white" href="{{ $app }}/signup">Start your free trial</a></div></section>
@endsection
