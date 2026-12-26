@extends('layouts.site')
@section('title', 'Pricing · BookSuite')
@section('description', 'Simple monthly pricing for BookSuite. No booking fees, no contracts, a free trial with every feature.')
@section('content')
<div class="page-head x-banner center" style="{{ \App\Support\SiteImages::banner('banner-pricing', 'home-cta') }}">
  <p class="eyebrow">Pricing</p>
  <h1>One flat price. No booking fees.</h1>
  <p class="sub">Every plan starts with a {{ config('booksuite.trial_days') }}-day free trial with all features. No card needed, no contract, cancel any time.</p>
</div>
<section class="section" style="padding-top:20px">@include('public.plans')</section>
<section class="section" style="padding-top:0">
  <h2 class="h-sec center" style="font-size:28px">Getting set up</h2>
  <div class="setup-cards">
    @foreach (config('booksuite.setup') as $so)
      <div class="setup-card"><h3>{{ $so['name'] }}</h3><p class="setup-amt">{{ $so['price'] ? '£' . $so['price'] . ' one-off' : 'Free' }}</p><p>{{ $so['blurb'] }}</p></div>
    @endforeach
  </div>
</section>
<style>
.setup-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px; max-width: 820px; margin: 0 auto; }
.setup-card { border: 1px solid var(--line, #e2ddd3); border-radius: 16px; padding: 22px; background: #fff; }
.setup-card h3 { margin: 0 0 4px; }
.setup-amt { font-size: 22px; font-weight: 600; margin: 0 0 8px; }
.setup-card p:last-child { margin: 0; color: var(--ink-2, #555); }
</style>
<section class="band"><div class="section">
  <h2 class="h-sec center" style="font-size:28px">Billing questions</h2>
  @include('public.partials.faq', ['faqs' => [
    ['Is there really no fee per booking?', 'Really. Whether you take ten bookings a month or a thousand, the price is the same.'],
    ['What happens when the trial ends?', 'Choose a plan to carry on. If you don’t, your account pauses and your data is kept, so you can pick up where you left off.'],
    ['Can I change plan later?', 'Yes, move up or down at any time from Plan & billing. Changes are prorated automatically.'],
    ['Do yearly plans cost less?', 'Yes, paying yearly costs the same as ten months: two months free.'],
    ['What does Pro setup include?', 'We set BookSuite up for you: your menus or products, tables or rooms, photos, payments and the links for your website. It’s a one-off £' . config('booksuite.setup.pro.price') . ' plus VAT if applicable, paid with your first payment. Or set it up yourself for free with our guides.'],
    ['How do I pay?', 'By card, through Stripe. You’ll get an invoice by email each time you’re charged.'],
    ['Are deposits charged a fee by BookSuite?', 'No. Deposits go straight to your own Stripe account. Stripe charges its standard card fees; we take nothing.'],
  ]])
</div></section>
@endsection
