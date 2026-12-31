@extends('layouts.site')
@section('title', __('Pricing · BookSuite'))
@section('description', 'Simple monthly pricing for BookSuite. No booking fees, no contracts, a free trial with every feature.')
@section('content')
<div class="page-head x-banner center" style="{{ \App\Support\SiteImages::banner('banner-pricing', 'home-cta') }}">
  <p class="eyebrow">{{ __('Pricing') }}</p>
  <h1>{{ __('One flat price. No booking fees.') }}</h1>
  <p class="sub">{{ __('Every plan starts with a :v1-day free trial with all features. No card needed, no contract, cancel any time.', ['v1' => (config('booksuite.trial_days'))]) }}</p>
</div>
<section class="section" style="padding-top:20px">
  <p class="pr-cur" role="group" aria-label="{{ __('Currency') }}">{{ __('Prices in') }}
    @foreach (['GBP' => __('Pounds'), 'EUR' => __('Euros'), 'USD' => __('US dollars')] as $c => $label)<a href="?cur={{ $c }}" class="{{ ($siteCur ?? 'GBP') === $c ? 'on' : '' }}" rel="nofollow">{{ $label }}</a>@endforeach
  </p>
  @include('public.plans')
  <p class="pr-promise"><span>{{ __('No fee per diner') }}</span><span>{{ __('No annual contract on monthly plans') }}</span><span>{{ __('Cancel any time') }}</span><span>{{ __('Prices on the page') }}</span></p>
</section>
<section class="section" style="padding-top:0" id="modules">
  <h2 class="h-sec center" style="font-size:28px">{{ __('Add the modules you need') }}</h2>
  <p class="center muted" style="max-width:640px;margin:0 auto 22px">{{ __('Tables and the Fulfilment and takeaway module come with every plan. On Starter and Growth, add any other module for') }} <b>{{ __('£:v1 a month', ['v1' => (config('booksuite.addons.month'))]) }}</b> {{ __('(your own website £:v1 a month).', ['v1' => \App\Support\Addons::each('website')]) }} <b>{{ __('Pro includes every module') }}</b> {{ __('at £:v1 a month. Add or remove them whenever you like.', ['v1' => (config('booksuite.plans.pro.month'))]) }}</p>
  <p class="ad-for" id="mods-for" aria-live="polite">@foreach ($plans as $pk => $pp)<span data-for="{{ $pk }}" hidden>{{ \App\Support\Addons::coversAll($pk) ? __('Showing :v1: every module is included.', ['v1' => $pp['name']]) : __('Showing :v1: Tables and Fulfilment are included; add any other module for £:v2 a month.', ['v1' => $pp['name'], 'v2' => config('booksuite.addons.month')]) }}</span>@endforeach</p>
  @php $siteUrl = config('booksuite.site_url'); $inc = \App\Support\Addons::included(); @endphp
  <div class="ad-grid">
    @foreach (\App\Support\SiteModules::modules() as $slug => $mm)
      @php $key = $slug === 'tables' ? 'catering' : $slug; $isInc = in_array($key, $inc, true); @endphp
      <a class="ad-mod{{ $isInc ? ' on' : '' }}" data-inc="{{ $isInc ? 1 : 0 }}" href="{{ $siteUrl }}/modules/{{ $slug }}" style="--c:{{ $mm['colour'] }}"><span class="ad-dot"></span><span><b>{{ $mm['name'] }}</b><small>{{ $mm['kicker'] }}</small></span><em><i class="y">{{ __('Included') }}</i><i class="n">£{{ \App\Support\Addons::each($key) }}/mo</i></em></a>
    @endforeach
    <div class="ad-mod ad-all" data-inc="0"><span class="ad-dot"></span><span><b>{{ __('All modules') }}</b><small>{{ __('Included with the Pro plan') }}</small></span><em>{{ __('Pro') }}</em></div>
  </div>
</section>
@php $siteUrl = config('booksuite.site_url'); $inc = \App\Support\Addons::included(); @endphp
<section class="section" style="padding-top:0" id="compare">
  <h2 class="h-sec center" style="font-size:28px">{{ __('BookSuite or a booking network?') }}</h2>
  <p class="center muted" style="max-width:640px;margin:0 auto 22px">{{ __('Booking networks list you in their app, then charge for every diner they send, usually on a year’s contract. BookSuite is your own system: guests book on your website and your Google listing, and the price doesn’t change with how busy you are.') }}</p>
  <div class="pr-cmp-wrap">
    <table class="pr-cmp">
      <thead><tr><th></th><th>{{ __('BookSuite') }}</th><th>{{ __('A typical booking network') }}</th></tr></thead>
      <tbody>
        <tr><td>{{ __('Price') }}</td><td><b>{{ __('On the page:') }}</b> {{ __('from £:v1 a month', ['v1' => (config('booksuite.plans.starter.month'))]) }}</td><td>{{ __('Usually a quote, often from about £150 a month') }}</td></tr>
        <tr><td>{{ __('Fee for each diner') }}</td><td><b>{{ __('None, ever') }}</b></td><td>{{ __('Often £1 to £2 for each diner from their app or site') }}</td></tr>
        <tr><td>{{ __('Contract') }}</td><td><b>{{ __('Monthly, cancel any time') }}</b></td><td>{{ __('Often 12 months, renewing automatically') }}</td></tr>
        <tr><td>{{ __('Text reminders') }}</td><td><b>{{ __('Included from Growth') }}</b></td><td>{{ __('Often an extra monthly charge') }}</td></tr>
        <tr><td>{{ __('Rooms, shop, spa, weddings') }}</td><td><b>{{ __('One system') }}</b>{{ __(', £:v1 a month per module, or all included with Pro', ['v1' => (config('booksuite.addons.month'))]) }}</td><td>{{ __('Tables only') }}</td></tr>
        <tr><td>{{ __('Your guests') }}</td><td><b>{{ __('Yours') }}</b>{{ __(': their details and marketing stay with you') }}</td><td>{{ __('Diners who book through the app are the network’s customers too') }}</td></tr>
      </tbody>
    </table>
  </div>
  <p class="center muted" style="font-size:13.5px;margin-top:12px">{{ __('A restaurant seating 400 diners a month through a network at £2 each pays £800 in cover fees on top of its plan. On BookSuite Growth it pays £:v1.', ['v1' => (config('booksuite.plans.growth.month'))]) }}</p>
</section>
<style>
.pr-promise { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px 26px; margin: 18px 0 0; font-weight: 600; }
.pr-promise span::before { content: '✓'; color: #4f7a4a; margin-right: 7px; }
.pr-cmp-wrap { max-width: 880px; margin: 0 auto; overflow-x: auto; }
.pr-cmp { width: 100%; border-collapse: separate; border-spacing: 0; background: #fff; border: 1px solid #ece6dd; border-radius: 16px; overflow: hidden; font-size: 15px; }
.pr-cmp th, .pr-cmp td { padding: 13px 16px; text-align: left; border-bottom: 1px solid #f0ebe5; vertical-align: top; }
.pr-cmp tr:last-child td { border-bottom: 0; }
.pr-cmp thead th { background: #2b2f27; color: #fff; font-size: 14px; }
.pr-cmp td:first-child { font-weight: 600; color: #575d50; width: 26%; }
.pr-cmp td:nth-child(2) { background: #f6f8f1; }
.pr-cmp td:nth-child(3) { color: #6b6f62; }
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
.plans .plan[data-plan] { cursor: pointer; transition: border-color .15s, box-shadow .15s, transform .15s; }
.plans .plan[data-plan]:hover { border-color: #9aa58a; }
.plans .plan[data-plan]:focus-visible { outline: 3px solid #9aa58a; outline-offset: 3px; }
.plans .plan.sel { border-color: #4f5b37; box-shadow: 0 0 0 2px #4f5b37, 0 18px 40px rgba(43,47,39,.12); }
.ad-for { text-align: center; font-weight: 600; margin: -8px auto 18px; min-height: 1.4em; }
.ad-mod em .y, .ad-mod.on em .n { display: none; }
.ad-mod.on em .y { display: inline; color: #4f7a4a; }
.ad-mod.on em .y::before { content: '✓ '; }
.ad-mod { transition: background .15s, border-color .15s, opacity .15s; }
.ad-mod.on:not(.ad-all) { background: #f1f4ec; border-color: #cbd5bd; }
.ad-mod.ad-all em .y, .ad-mod.ad-all em .n { display: none; }
.ad-grid.all .ad-all { box-shadow: 0 0 0 2px #c49a55; }

</style>
<section class="section" style="padding-top:0">
  <h2 class="h-sec center" style="font-size:28px">{{ __('Getting set up') }}</h2>
  <div class="setup-cards">
    @foreach (config('booksuite.setup') as $so)
      <div class="setup-card"><h3>{{ $so['name'] }}</h3><p class="setup-amt">{{ $so['price'] ? '£' . $so['price'] . ' one-off' : __('Free') }}</p><p>{{ $so['blurb'] }}</p></div>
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
  <h2 class="h-sec center" style="font-size:28px">{{ __('Billing questions') }}</h2>
  @include('public.partials.faq', ['faqs' => [
    ['Is there really no fee per booking?', 'Really. Whether you take ten bookings a month or a thousand, the price is the same.'],
    ['What happens when the trial ends?', 'Choose a plan to carry on. If you don’t, your account pauses and your data is kept, so you can pick up where you left off.'],
    ['Can I change plan later?', 'Yes, move up or down at any time from Plan & billing. Changes are prorated automatically.'],
    ['Do yearly plans cost less?', 'Yes, paying yearly costs the same as ten months: two months free.'],
    ['What does Pro setup include?', 'We set BookSuite up for you: your menus or products, tables or rooms, photos, payments and the links for your website. It’s a one-off £' . config('booksuite.setup.pro.price') . ' plus VAT if applicable, paid with your first payment. Or set it up yourself for free with our guides.'],
    ['How do add-on modules work?', 'Every plan includes Tables and the Fulfilment and takeaway module. On Starter and Growth, each other module, such as Shop, Rooms, Weddings or Spa, is £' . config('booksuite.addons.month') . ' a month. Pro includes every module at no extra cost. Add or remove a module from your settings at any time; your next bill changes to match.'],
    ['I run more than one venue. What does that cost?', 'On Pro, all your venues sit under one login with shared reports and guest lists. Your first venue is in the plan; each extra venue is £' . config('booksuite.extra_venue.month') . ' a month, with every module included. On Starter or Growth, each venue has its own plan.'],
    ['How do I pay?', 'By card, through Stripe. You’ll get an invoice by email each time you’re charged.'],
    ['Are deposits charged a fee by BookSuite?', 'No. Deposits go straight to your own Stripe account. Stripe charges its standard card fees; we take nothing.'],
  ]])
</div></section>
<script>
(function () {
  var cards = [].slice.call(document.querySelectorAll('.plans .plan[data-plan]'));
  var grid = document.querySelector('.ad-grid'), note = document.getElementById('mods-for');
  if (!cards.length || !grid) return;
  var mods = [].slice.call(grid.querySelectorAll('.ad-mod[data-inc]'));
  function pick(card) {
    var all = card.getAttribute('data-all') === '1', key = card.getAttribute('data-plan');
    cards.forEach(function (c) { var on = c === card; c.classList.toggle('sel', on); c.setAttribute('aria-pressed', on ? 'true' : 'false'); });
    mods.forEach(function (m) { m.classList.toggle('on', all || m.getAttribute('data-inc') === '1'); });
    grid.classList.toggle('all', all);
    if (note) [].forEach.call(note.querySelectorAll('[data-for]'), function (s) { s.hidden = s.getAttribute('data-for') !== key; });
  }
  cards.forEach(function (c) {
    c.addEventListener('click', function (e) { if (!e.target.closest('a')) pick(c); });
    c.addEventListener('keydown', function (e) {
      if ((e.key === 'Enter' || e.key === ' ') && e.target === c) { e.preventDefault(); pick(c); }
    });
  });
  pick(cards.filter(function (c) { return c.classList.contains('pop'); })[0] || cards[0]);
})();
</script>
@endsection
