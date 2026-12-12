@extends('layouts.site')
@section('title', 'Help and FAQs · BookSuite')
@section('description', 'Answers to common questions about BookSuite: setting up, booking widget, deposits, reminders, billing and data.')
@php $app = config('booksuite.app_url'); @endphp
@section('content')
<div class="page-head x-banner" style="{{ \App\Support\SiteImages::banner('banner-help', 'operations-till') }}">
  <p class="eyebrow">Help</p>
  <h1>Help and FAQs</h1>
  <p class="sub">Getting started, the questions we hear most, and how to reach us.</p>
</div>
<section class="section" style="padding-top:20px">
  <h2 class="h-sec" style="font-size:28px">Getting started</h2>
  <div class="steps" style="grid-template-columns:repeat(4,1fr)">
    <div class="step"><h3>Tables and rooms</h3><p class="muted" style="margin:0">Drag your tables into place, name them and set seats. Add joined tables for big groups.</p></div>
    <div class="step"><h3>Hours and closures</h3><p class="muted" style="margin:0">Add each service’s first and last booking times, and any days you’re closed.</p></div>
    <div class="step"><h3>Booking rules</h3><p class="muted" style="margin:0">Choose how long tables are kept, notice needed, reminders and your booking policy.</p></div>
    <div class="step"><h3>Go live</h3><p class="muted" style="margin:0">Switch on online booking in Settings, then add the widget to your website.</p></div>
  </div>
</section>
<section class="band"><div class="section">
  <h2 class="h-sec center" style="font-size:28px">Frequently asked questions</h2>
  @include('public.partials.faq', ['faqs' => \App\Http\Controllers\Public\SiteController::FAQS])
</div></section>
<section class="section center">
  <h2 class="h-sec" style="font-size:28px">Still stuck?</h2>
  <p class="sub">Email <a href="mailto:{{ config('booksuite.company.email') }}">{{ config('booksuite.company.email') }}</a> or use the <a href="{{ config('booksuite.site_url') }}/contact">contact form</a>. We reply within one working day.</p>
</section>
@endsection
