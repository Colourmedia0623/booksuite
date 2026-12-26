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
@php $siteUrl = config('booksuite.site_url'); $inc = \App\Support\Addons::included(); @endphp
<section class="section" style="padding-top:0" id="modules">
  <h2 class="h-sec center" style="font-size:28px">Add the modules you need</h2>
  <p class="center muted" style="max-width:640px;margin:0 auto 22px">Tables and Fulfilment come with every plan. Add any other module for <b>£{{ config('booksuite.addons.month') }} a month</b>, or every one of them for <b>£{{ config('booksuite.addons.all_month') }} a month</b>. Add or remove them whenever you like; your bill changes to match.</p>
  <div class="ad-grid">
    @foreach (\App\Support\SiteModules::MODULES as $slug => $mm)
      @php $key = $slug === 'tables' ? 'catering' : $slug; $isInc = in_array($key, $inc, true); @endphp
      <a class="ad-mod" href="{{ $siteUrl }}/modules/{{ $slug }}" style="--c:{{ $mm['colour'] }}"><span class="ad-dot"></span><span><b>{{ $mm['name'] }}</b><small>{{ $mm['kicker'] }}</small></span><em>{{ $isInc ? 'Included' : '£' . config('booksuite.addons.month') . '/mo' }}</em></a>
    @endforeach
    <div class="ad-mod ad-all"><span class="ad-dot"></span><span><b>All modules</b><small>Every add-on, one price</small></span><em>£{{ config('booksuite.addons.all_month') }}/mo</em></div>
  </div>
</section>
<style>
.ad-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr)); gap: 12px; max-width: 980px; margin: 0 auto; }
.ad-mod { display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid #ece6dd; border-radius: 14px; padding: 14px 16px; color: inherit; text-decoration: none; }
.ad-mod:hover { border-color: var(--c, #4f5b37); }
.ad-dot { width: 12px; height: 12px; border-radius: 50%; background: var(--c, #4f5b37); flex-shrink: 0; }
.ad-mod > span:nth-child(2) { flex: 1; min-width: 0; }
.ad-mod b, .ad-mod small { display: block; }
.ad-mod small { color: #6b6f62; font-size: 13px; }
.ad-mod em { font-style: normal; font-weight: 700; white-space: nowrap; }
.ad-all { background: #2b2f27; color: #fff; border-color: #2b2f27; --c: #c49a55; }
.ad-all small { color: #d6d3c8; }
</style>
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
    ['How do add-on modules work?', 'Every plan includes Tables and Fulfilment. Each other module, such as Shop, Rooms, Weddings or Spa, is £' . config('booksuite.addons.month') . ' a month, and all of them together are capped at £' . config('booksuite.addons.all_month') . ' a month. Add or remove a module from your settings at any time; your next bill changes to match.'],
    ['How do I pay?', 'By card, through Stripe. You’ll get an invoice by email each time you’re charged.'],
    ['Are deposits charged a fee by BookSuite?', 'No. Deposits go straight to your own Stripe account. Stripe charges its standard card fees; we take nothing.'],
  ]])
</div></section>
@endsection
