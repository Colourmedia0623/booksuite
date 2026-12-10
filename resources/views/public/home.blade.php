@extends('layouts.site')
@section('title', 'BookSuite: table booking system for independent restaurants')
@php $app = config('booksuite.app_url'); $site = config('booksuite.site_url'); @endphp
@section('content')
<section class="hero">
  <div>
    <span class="pill">@include('partials.icon', ['name' => 'sparkle']) Built for independent restaurants</span>
    <h1>Fill every table. <em>Without the faff.</em></h1>
    <p class="lead">BookSuite takes bookings from your website round the clock, fits each party to the right table, reminds guests so they turn up, and gives you a live view of the room.</p>
    <div class="row" style="margin:24px 0 12px;gap:12px;flex-wrap:wrap">
      <a class="btn btn-grad btn-lg" href="{{ $app }}/signup">Start your free trial</a>
      <a class="btn btn-ghost btn-lg" href="{{ $site }}/features">See how it works</a>
    </div>
    <p class="muted">{{ config('booksuite.trial_days') }} days free · No card needed · No fee per booking</p>
  </div>
  <div class="hero-card" aria-hidden="true">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px"><b>Friday 12 December</b><span class="badge badge-confirmed">48 covers</span></div>
    @foreach ([['19:00', 'Freya S.', 2, 'seated', 'Seated'], ['19:15', 'Tom & Alex', 2, 'confirmed', 'Confirmed'], ['19:30', 'Maria R.', 6, 'pending', 'Needs confirming'], ['19:45', 'Joe B.', 3, 'arrived', 'Arrived'], ['20:00', 'The Hendersons', 8, 'confirmed', 'T6 + T7']] as [$t, $n, $p, $s, $l])
      <div class="brow brow-{{ $s }}" style="margin-bottom:8px;cursor:default;grid-template-columns:60px 1fr auto">
        <div class="t" style="font-size:16px">{{ $t }}</div><div class="who"><b>{{ $n }}</b> <span class="muted">· {{ $p }} people</span></div><span class="badge badge-{{ $s }}">{{ $l }}</span>
      </div>
    @endforeach
  </div>
</section>

<section class="band"><div class="section center">
  <p class="eyebrow">Up and running in an afternoon</p>
  <h2 class="h-sec">Three steps to online bookings</h2>
  <p class="sub">No installer, no hardware, no contract. If you can use a web browser, you can set up BookSuite.</p>
  <div class="steps" style="text-align:left">
    <div class="step"><h3>Draw your room</h3><p class="muted" style="margin:0">Drag tables onto a floor plan, set how many each seats, and mark which ones can be pushed together for bigger groups.</p></div>
    <div class="step"><h3>Set your hours</h3><p class="muted" style="margin:0">Add your lunch and dinner services, how long tables are kept, and any days you’re closed. BookSuite works out what’s free.</p></div>
    <div class="step"><h3>Add the booking button</h3><p class="muted" style="margin:0">Paste one line into your website, or share your booking link on Instagram, Google and email. Bookings start arriving.</p></div>
  </div>
</div></section>

<section class="section">
  <div class="spot">
    <div>
      <p class="eyebrow">The diary</p>
      <h3>Every booking, every table, one screen</h3>
      <p class="muted">A timeline of the whole service shows who’s coming, where they’re sitting and what they need, so nobody has to squint at a paper book on a busy Saturday.</p>
      <ul><li>Phone bookings and walk-ins in a couple of taps</li><li>Allergies, occasions and VIP regulars flagged on the booking</li><li>Print a day sheet for the kitchen</li></ul>
    </div>
    <div class="spot-art" aria-hidden="true"><div class="mock">
      @foreach ([['T1', [[8, 30, 'Ali · 2', '#5f6d52'], [52, 34, 'Sam · 2', '#d4848a']]], ['T4', [[18, 36, 'Kerr · 4', '#4f7a5a'], [62, 28, 'Lee · 3', '#5f6d52']]], ['T6', [[4, 40, 'Party of 6', '#c49a55'], [58, 30, 'Rae · 5', '#6f93ab']]]] as [$tn, $bks])
        <div style="display:grid;grid-template-columns:34px 1fr;gap:8px;align-items:center"><b>{{ $tn }}</b><div class="lane">@foreach ($bks as [$l, $w, $txt, $c])<i style="left:{{ $l }}%;width:{{ $w }}%;background:{{ $c }}">{{ $txt }}</i>@endforeach</div></div>
      @endforeach
    </div></div>
  </div>
  <div class="spot flip">
    <div>
      <p class="eyebrow">The floor plan</p>
      <h3>Watch the room fill up in real time</h3>
      <p class="muted">Your floor plan shows which tables are free, booked, seated or due next. Staff on any device see the same picture, and it updates on its own.</p>
      <ul><li>Drag-and-drop editor for every room and terrace</li><li>Join tables for big groups automatically</li><li>Works on a tablet at the host stand</li></ul>
    </div>
    <div class="spot-art" aria-hidden="true"><div class="mock"><div class="tbls">
      <span class="bk2">T1</span><span class="r">T2</span><span class="bk1 r">T3</span><span>T4</span><span class="bk3">T5</span><span class="bk2 r">T6</span><span>T7</span><span class="bk1">T8</span>
    </div></div></div>
  </div>
  <div class="spot">
    <div>
      <p class="eyebrow">Online bookings</p>
      <h3>A booking form that looks like your restaurant</h3>
      <p class="muted">Guests pick a party size, a day and a time, and they’re booked. The form uses your colours, sits on your own website, and only ever offers tables you actually have.</p>
      <ul><li>Your own booking page to share anywhere</li><li>A waitlist when the time they want is full</li><li>Ticketed events: supper clubs, tasting menus, quiz nights</li></ul>
    </div>
    <div class="spot-art" aria-hidden="true"><div class="mock">
      <b style="font-size:15px">Book a table</b>
      <div class="row" style="gap:6px;margin:10px 0">@foreach ([1, 2, 3, 4, 5, 6] as $n)<span class="slot" style="width:34px;height:34px;display:grid;place-items:center;{{ $n === 2 ? 'background:var(--violet);color:#fff;border-color:var(--violet)' : '' }}">{{ $n }}</span>@endforeach</div>
      <div class="row" style="gap:6px;flex-wrap:wrap">@foreach (['6:30pm', '6:45pm', '7:00pm', '7:15pm', '7:30pm', '8:00pm'] as $i => $t)<span class="slot" style="padding:0 10px;height:32px;display:grid;place-items:center;{{ $i === 2 ? 'background:var(--violet);color:#fff;border-color:var(--violet)' : '' }}{{ $i === 3 ? 'opacity:.35' : '' }}">{{ $t }}</span>@endforeach</div>
    </div></div>
  </div>
  <div class="spot flip">
    <div>
      <p class="eyebrow">Fewer no-shows</p>
      <h3>Reminders, deposits and a one-tap cancel link</h3>
      <p class="muted">Guests get an email and text reminder before they come, with a link to cancel if plans change, so the table goes back on sale instead of sitting empty.</p>
      <ul><li>Card deposits for larger groups, paid straight to you</li><li>Automatic refunds inside your cancellation window</li><li>Cancelled tables offered to your waitlist</li></ul>
    </div>
    <div class="spot-art" aria-hidden="true"><div class="mock">
      <p style="margin:0 0 6px"><b>Reminder: The Olive Tree</b></p>
      <p class="muted" style="margin:0 0 10px">Your table for 4 is tomorrow at 7:30pm. Need to cancel? Tap here.</p>
      <div class="mrow"><b>£10</b> deposit per person, refunded up to 48 hours before</div>
    </div></div>
  </div>
</section>

<section class="band"><div class="section">
  <div class="center"><p class="eyebrow">Everything included</p><h2 class="h-sec">All the front-of-house tools in one place</h2></div>
  <div class="feat-grid" style="margin-top:30px">
    @foreach ([
      ['globe', 'linear-gradient(135deg,#5f6d52,#8c9a7d)', 'Website booking widget', 'Add it to WordPress, Squarespace, Wix or any site with one line.'],
      ['calendar', 'linear-gradient(135deg,#d4848a,#f3ab95)', 'Diary and timeline', 'Each service at a glance, with phone bookings and walk-ins.'],
      ['floor', 'linear-gradient(135deg,#4f7a5a,#8fae94)', 'Live floor plan', 'Draw your rooms; watch tables fill during service.'],
      ['sparkle', 'linear-gradient(135deg,#c49a55,#dcbb7f)', 'Smart table fitting', 'Each party lands on the best table, joining tables when needed.'],
      ['msg', 'linear-gradient(135deg,#6f93ab,#9db8ca)', 'Email and text reminders', 'Fewer no-shows, with a cancel link guests actually use.'],
      ['shield', 'linear-gradient(135deg,#7a886c,#de9c9e)', 'Deposits and tickets', 'Card payments through your own Stripe account.'],
      ['users', 'linear-gradient(135deg,#5d8667,#6f93ab)', 'Guest profiles', 'Visits, notes, allergies and tags for every regular.'],
      ['clock', 'linear-gradient(135deg,#d4848a,#5f6d52)', 'Waitlist', 'Full night? Guests join the list and hear when a table frees up.'],
      ['list', 'linear-gradient(135deg,#e3a58a,#c49a55)', 'Reports', 'Covers, no-shows, busiest times and where bookings come from.'],
    ] as [$ic, $bg, $title, $text])
      <div class="feat"><div class="ic" style="background: {{ $bg }}">@include('partials.icon', ['name' => $ic])</div><h3>{{ $title }}</h3><p class="muted" style="margin:0">{{ $text }}</p></div>
    @endforeach
  </div>
  <p class="center" style="margin-top:24px"><a class="btn btn-ghost" href="{{ $site }}/features">See every feature</a></p>
</div></section>

<section class="section">
  <div class="center"><p class="eyebrow">No commission</p><h2 class="h-sec">Your guests. Your data. One flat price.</h2>
  <p class="sub">Booking marketplaces often charge per cover and keep your guests’ details. BookSuite works the other way round.</p></div>
  <table class="cmp">
    <thead><tr><th></th><th>BookSuite</th><th>Typical per-cover marketplace</th></tr></thead>
    <tr><td>Fee for each booking</td><td class="yes">None</td><td class="no">Charged per guest or per booking</td></tr>
    <tr><td>Who owns guest details</td><td class="yes">You do</td><td class="no">Often shared with the platform</td></tr>
    <tr><td>Booking form on your own website</td><td class="yes">Yes, in your colours</td><td>Usually their branding</td></tr>
    <tr><td>Deposits paid to</td><td class="yes">Your own Stripe account</td><td>Varies</td></tr>
    <tr><td>Contract</td><td class="yes">Monthly, cancel any time</td><td>Often 12 months</td></tr>
  </table>
</section>

<section class="band-blush"><div class="section">
  <div class="center"><p class="eyebrow">Who it’s for</p><h2 class="h-sec">Made for independents</h2></div>
  <div class="who-grid">
    <div class="who"><h3>Restaurants</h3><p>Two sittings, a busy terrace, big birthday tables: the diary and floor plan keep it all straight.</p></div>
    <div class="who"><h3>Cafés and brunch spots</h3><p>Take bookings for the weekend rush and leave the rest of the room for walk-ins.</p></div>
    <div class="who"><h3>Pubs and bars</h3><p>Sunday lunch bookings, area hire and quiz-night tickets from the same system.</p></div>
    <div class="who"><h3>Small groups</h3><p>Run several venues from one login, each with its own diary, team and booking page.</p></div>
  </div>
  <p class="center" style="margin-top:22px"><a href="{{ $site }}/who-its-for">More on who BookSuite suits →</a></p>
</div></section>

<section class="section">
  <div class="center"><p class="eyebrow">Pricing</p><h2 class="h-sec">Simple pricing, no booking fees</h2></div>
  <div style="margin-top:30px">@include('public.plans', ['plans' => $plans])</div>
</section>

<section class="band"><div class="section">
  <div class="center"><h2 class="h-sec">Questions restaurants ask</h2></div>
  @include('public.partials.faq', ['faqs' => array_slice(\App\Http\Controllers\Public\SiteController::FAQS, 0, 6)])
  <p class="center" style="margin-top:18px"><a href="{{ $site }}/help">More answers in Help →</a></p>
</div></section>

<section class="section">
  <div class="cta-band">
    <h2>Ready for a fuller diary?</h2>
    <p>Try everything free for {{ config('booksuite.trial_days') }} days. No card, no contract.</p>
    <a class="btn btn-lg btn-white" href="{{ $app }}/signup">Start your free trial</a>
  </div>
</section>
@endsection
