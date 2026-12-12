@extends('layouts.site')
@section('title', 'About · BookSuite')
@section('description', 'BookSuite is booking software for independent restaurants, made in the UK, with no booking fees.')
@php $app = config('booksuite.app_url'); @endphp
@section('content')
<div class="page-head x-banner" style="{{ \App\Support\SiteImages::banner('about') }}">
  <p class="eyebrow">About</p>
  <h1>Bookings software that stays out of the way</h1>
</div>
<section class="legal" style="padding-top:0">
  <p>BookSuite started with a simple idea: independent restaurants should be able to take bookings online without paying a fee for every guest, handing their customer list to a marketplace or learning a complicated system.</p>
  <p>So we built something small, fast and fair. One monthly price. Your own booking form, in your own colours, on your own website. Guest details that belong to you. And the tools that actually help on a busy night: a clear diary, a live floor plan, reminders that cut no-shows and deposits for the big tables.</p>
  <h2>What we believe</h2>
  <ul class="ticks" style="list-style:none;padding:0">
    <li style="position:relative;padding-left:28px;margin:8px 0">No per-cover fees. Your success shouldn’t cost you more.</li>
    <li style="position:relative;padding-left:28px;margin:8px 0">Your guests are your guests. We never sell or share their details.</li>
    <li style="position:relative;padding-left:28px;margin:8px 0">Simple beats clever. If it needs a manual, we haven’t finished it.</li>
    <li style="position:relative;padding-left:28px;margin:8px 0">Real help from real people when you need it.</li>
  </ul>
  <h2>Where we are</h2>
  <p>BookSuite is a UK business. Your data is stored in London and backed up every night. We also run the <a href="https://www.greendiningguide.co.uk" target="_blank" rel="noopener">Green Dining Guide</a>, which helps diners find plant-friendly places to eat.</p>
  <p><a class="btn btn-grad" href="{{ $app }}/signup">Start your free trial</a> <a class="btn btn-ghost" href="{{ config('booksuite.site_url') }}/contact">Get in touch</a></p>
</section>
@endsection
