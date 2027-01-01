@extends('layouts.site')
@section('title', __('Website integrations · BookSuite'))
@section('description', 'Add BookSuite booking to your WordPress, Wix, Squarespace, GoDaddy or Shopify website: a WordPress plugin and step-by-step guides.')
@php $app = config('booksuite.app_url'); @endphp
@section('content')
<div class="page-head x-banner center" style="{{ \App\Support\SiteImages::banner('banner-help', 'operations-till') }}">
  <p class="eyebrow">{{ __('Integrations') }}</p>
  <h1>{{ __('Bookings on the website you already have') }}</h1>
  <p class="sub">{{ __('Add your BookSuite booking form, a “Book a table” button, takeaway ordering or rooms to WordPress, Wix, Squarespace, GoDaddy or Shopify in a few minutes.') }}</p>
</div>
<section class="section" style="padding-top:20px">
  <div class="int-grid">
    <div class="int-card"><span class="bg-ic" style="background:#21759b">W</span><h3>WordPress</h3><p>{{ __('Our plugin adds a BookSuite booking block and a [booksuite] shortcode. Works with any theme and page builder.') }}</p><a class="btn btn-grad" href="{{ config('booksuite.site_url') }}/downloads/booksuite-wordpress.zip" download>{{ __('Download the plugin') }}</a></div>
    <div class="int-card"><span class="bg-ic" style="background:#0c6efc">Wix</span><h3>Wix</h3><p>{{ __('Paste your booking code into an Embed HTML element, or link a Wix button to your booking page.') }}</p><a class="btn btn-ghost" href="#guides">{{ __('See the steps') }}</a></div>
    <div class="int-card"><span class="bg-ic" style="background:#111">S</span><h3>Squarespace</h3><p>{{ __('Add a Code block with your booking code, or a Button block that opens your booking page.') }}</p><a class="btn btn-ghost" href="#guides">{{ __('See the steps') }}</a></div>
    <div class="int-card"><span class="bg-ic" style="background:#1bdbdb;color:#111">G</span><h3>GoDaddy</h3><p>{{ __('Use an HTML section in Website Builder, or the WordPress plugin on GoDaddy Managed WordPress.') }}</p><a class="btn btn-ghost" href="#guides">{{ __('See the steps') }}</a></div>
    <div class="int-card"><span class="bg-ic" style="background:#5e8e3e">Sh</span><h3>Shopify</h3><p>{{ __('Paste your booking code into a Custom Liquid section in the theme editor, or link a button to your booking page.') }}</p><a class="btn btn-ghost" href="#guides">{{ __('See the steps') }}</a></div>
  </div>
</section>
<section class="section" style="padding-top:0" id="guides">
  <h2 class="h-sec center" style="font-size:28px">{{ __('How to set it up') }}</h2>
  <p class="center muted" style="max-width:640px;margin:0 auto 22px">{{ __('Replace your-venue with your own venue code. Once you’ve signed up, you’ll find it, and code ready to copy, in BookSuite under Settings › Website widget.') }}</p>
  <div style="max-width:820px;margin:0 auto">@include('partials.builder-guides', ['slug' => null])</div>
</section>
<section class="section center" style="padding-top:0">
  <p class="muted">{{ __('Using another website builder? The same code works on most of them.') }} <a href="{{ config('booksuite.site_url') }}/contact">{{ __('Ask us') }}</a> {{ __('if you get stuck.') }}</p>
  <a class="btn btn-grad" href="{{ $app }}/signup">{{ __('Start free trial') }}</a>
</section>
<style>
.int-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; max-width: 1140px; margin: 0 auto; }
.int-card { background: #fff; border: 1px solid #ece6dd; border-radius: 18px; padding: 22px; display: flex; flex-direction: column; align-items: flex-start; gap: 6px; }
.int-card h3 { margin: 8px 0 0; }
.int-card p { margin: 0 0 12px; color: #575d50; flex: 1; }
.int-card .bg-ic { width: 44px; height: 44px; border-radius: 12px; color: #fff; font-weight: 800; display: grid; place-items: center; }
</style>
@endsection
