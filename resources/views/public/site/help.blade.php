@extends('layouts.site')
@section('title', __('Help and FAQs · BookSuite'))
@section('description', 'Answers to common questions about BookSuite: setting up, booking widget, deposits, reminders, billing and data.')
@php $app = config('booksuite.app_url'); @endphp
@section('content')
<div class="page-head x-banner" style="{{ \App\Support\SiteImages::banner('banner-help', 'operations-till') }}">
  <p class="eyebrow">{{ __('Help') }}</p>
  <h1>{{ __('Help and FAQs') }}</h1>
  <p class="sub">{{ __('Getting started, the questions we hear most, and how to reach us.') }}</p>
</div>
<section class="section" style="padding-top:20px">
  <h2 class="h-sec" style="font-size:28px">{{ __('Getting started') }}</h2>
  <div class="steps" style="grid-template-columns:repeat(4,1fr)">
    <div class="step"><h3>{{ __('Tables and rooms') }}</h3><p class="muted" style="margin:0">{{ __('Drag your tables into place, name them and set seats. Add joined tables for big groups.') }}</p></div>
    <div class="step"><h3>{{ __('Hours and closures') }}</h3><p class="muted" style="margin:0">{{ __('Add each service’s first and last booking times, and any days you’re closed.') }}</p></div>
    <div class="step"><h3>{{ __('Booking rules') }}</h3><p class="muted" style="margin:0">{{ __('Choose how long tables are kept, notice needed, reminders and your booking policy.') }}</p></div>
    <div class="step"><h3>{{ __('Go live') }}</h3><p class="muted" style="margin:0">{{ __('Switch on online booking in Settings, then add the widget to your website.') }}</p></div>
  </div>
</section>
<section class="band"><div class="section">
  <h2 class="h-sec center" style="font-size:28px">{{ __('Frequently asked questions') }}</h2>
  @include('public.partials.faq', ['faqs' => \App\Http\Controllers\Public\SiteController::FAQS])
</div></section>
<section class="section center">
  <h2 class="h-sec" style="font-size:28px">{{ __('Still stuck?') }}</h2>
  <p class="sub">{{ __('Email') }} <a href="mailto:{{ config('booksuite.company.email') }}">{{ config('booksuite.company.email') }}</a> {{ __('or use the') }} <a href="{{ config('booksuite.site_url') }}/contact">{{ __('contact form') }}</a>{{ __('. We reply within one working day.') }}</p>
</section>
@endsection
