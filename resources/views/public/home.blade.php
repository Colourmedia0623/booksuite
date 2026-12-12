@extends('layouts.site')
@section('title', 'BookSuite: table booking system for independent restaurants')
@section('description', 'Online bookings, a live floor plan, reminders, deposits, a till, ordering and gift vouchers in one place. Built for independent restaurants, cafés and pubs. No fee per booking.')
@php $app = config('booksuite.app_url'); $site = config('booksuite.site_url'); $trial = config('booksuite.trial_days'); @endphp
@section('content')

<section class="x-hero">
  <div class="x-wrap x-hero-grid">
    <div>
      <p class="x-eyebrow">Table booking system for restaurants</p>
      <h1>Every booking, table and order. <em>One calm screen.</em></h1>
      <p class="x-lead">BookSuite takes bookings day and night, seats every party at the right table, cuts no-shows and runs the till, all from a browser. Made in the UK for independent restaurants, cafés and pubs.</p>
      <div class="x-ctas">
        <a class="btn btn-grad btn-lg" href="{{ $app }}/signup">Start {{ $trial }}-day free trial</a>
        <a class="btn btn-ghost btn-lg" href="{{ $site }}/guests">Explore the product</a>
      </div>
      <p class="x-small">No card needed · No fee per booking or cover · Cancel any time</p>
    </div>
    <div class="x-hero-art">
      @include('public.partials.ph', ['key' => 'home-hero', 'ratio' => '16 / 11', 'eager' => true, 'alt' => 'A restaurant using BookSuite'])
      <div class="x-float x-float-a">@include('public.site.mock.booking')</div>
    </div>
  </div>
</section>

<section class="x-strip">
  <div class="x-wrap x-stats">
    <div><b>0p</b><span>per booking or cover</span></div>
    <div><b>{{ $trial }} days</b><span>free, every feature on</span></div>
    <div><b>20+</b><span>tools in one subscription</span></div>
    <div><b>An afternoon</b><span>to set up, no hardware</span></div>
  </div>
</section>

<section class="x-sec">
  <div class="x-wrap x-split">
    <div class="x-collage">
      @include('public.partials.ph', ['key' => 'home-collage-1', 'ratio' => '5 / 6', 'class' => 'x-c1'])
      @include('public.partials.ph', ['key' => 'home-collage-2', 'ratio' => '1 / 1', 'class' => 'x-c2'])
    </div>
    <div>
      <p class="x-eyebrow">One place for the whole service</p>
      <h2>From the first booking to the last bill</h2>
      <p class="x-sub">Most restaurants juggle a booking app, a paper diary, a separate till and a spreadsheet for stock. BookSuite puts them on one screen that every member of staff can use on a phone, tablet or laptop.</p>
      <ul class="x-ticks">
        <li>Bookings from your website, Google, Instagram and the phone, in one diary</li>
        <li>A live floor plan that shows who’s free, booked, seated or due next</li>
        <li>A till, table ordering, gift vouchers and stock that talk to each other</li>
      </ul>
    </div>
  </div>
</section>

<section class="x-sec x-tint">
  <div class="x-wrap">
    <p class="x-eyebrow center">Sound familiar?</p>
    <h2 class="center">Six moments BookSuite was built for</h2>
    <ol class="x-moments">
      @foreach ([
        ['The phone rings in the middle of service', 'Guests book themselves online at any hour, and you get a tidy diary instead of scribbled notes.', 'guests', 'Online bookings'],
        ['A table of six doesn’t turn up', 'Reminders by email and text, a one-tap confirm, and deposits for bigger groups, so empty tables become rare.', 'guests', 'Reminders and deposits'],
        ['Saturday is full by Tuesday', 'A waitlist that offers freed-up tables to the next person automatically, the moment someone cancels.', 'guests', 'Waitlist'],
        ['Walk-ins and bookings collide', 'A floor plan and timeline that show the next free table at a glance, with tables you can block for walk-ins.', 'operations', 'Floor plan and diary'],
        ['The kitchen gets everything at once', 'Limit how many people arrive at the same time, and take food choices for groups before they come.', 'operations', 'Pacing and pre-orders'],
        ['Regulars feel like strangers', 'Visit counts, allergies and notes on every booking, so the team can greet people properly.', 'guests', 'Guest profiles'],
      ] as $i => [$title, $text, $page, $link])
        <li><span class="x-num">{{ sprintf('%02d', $i + 1) }}</span><div><h3>{{ $title }}</h3><p>{{ $text }}</p><a href="{{ $site }}/{{ $page }}">{{ $link }} →</a></div></li>
      @endforeach
    </ol>
  </div>
</section>

@foreach ([
  ['01', 'Guests', 'guests', 'Get more bookings, and make sure they turn up', 'Your booking page and website widget take bookings round the clock. Guests get instant confirmations, reminders they can reply to, and a link to change or cancel, so the table goes back on sale instead of sitting empty.', ['Booking page, website widget and a link for Google and Instagram', 'Confirmations and reminders by email and two-way text', 'Deposits for big groups, refunded automatically', 'Waitlist, guest profiles, allergies and visit history', 'Gift vouchers, events and group enquiries'], 'booking', 'home-guests'],
  ['02', 'Operations', 'operations', 'Run a calmer service', 'The diary, floor plan and till share the same live picture. Drag a booking to another table, seat a walk-in in two taps, run bills by course and let the kitchen see what’s coming.', ['Timeline diary with drag and drop, and a full-screen mode', 'Live floor plan, joined tables and table blocking', 'Till with staff PINs, table QR ordering and collection orders', 'Stock that counts down as you sell', 'Day sheets, kitchen sheets and printable menus'], 'floor', 'home-operations'],
  ['03', 'Growth', 'growth', 'Bring guests back, and see what’s working', 'Thank-you emails ask happy guests for a review. Reports show covers, no-shows and where bookings come from. Your brand runs through every email, voucher, QR card and poster.', ['Reports on covers, sources, no-shows and busy times', 'Thank-you emails with your review link', 'Marketing list with proper consent and unsubscribe', 'Design studio for emails, vouchers, QR cards and posters', 'Listing on the Green Dining Guide'], 'report', 'home-growth'],
] as $k => [$num, $name, $page, $title, $text, $points, $mock, $img])
  <section class="x-sec x-pillar {{ $k % 2 ? 'flip' : '' }}">
    <div class="x-wrap x-pillar-grid">
      <div>
        <p class="x-eyebrow"><span class="x-tag">{{ $num }}</span> {{ $name }}</p>
        <h2>{{ $title }}</h2>
        <p class="x-sub">{{ $text }}</p>
        <ul class="x-ticks">@foreach ($points as $pt)<li>{{ $pt }}</li>@endforeach</ul>
        <a class="btn btn-ghost" href="{{ $site }}/{{ $page }}">Explore {{ $name }} →</a>
      </div>
      <div class="x-pillar-art">
        @include('public.partials.ph', ['key' => $img, 'ratio' => '4 / 3'])
        <div class="x-float x-float-b">@include('public.site.mock.' . $mock)</div>
      </div>
    </div>
  </section>
@endforeach

<section class="x-sec x-tint">
  <div class="x-wrap">
    <p class="x-eyebrow center">Everything included</p>
    <h2 class="center">The tools a restaurant actually uses</h2>
    <div class="x-tools">
      @foreach ([
        ['calendar', 'Online bookings', 'Booking page and website widget'],
        ['clock', 'Diary timeline', 'Drag and drop, full screen'],
        ['floor', 'Live floor plan', 'Free, booked, seated, blocked'],
        ['mail', 'Reminders', 'Email and two-way text'],
        ['pound', 'Deposits', 'Paid to your own Stripe'],
        ['hourglass', 'Waitlist', 'Fills cancellations for you'],
        ['users', 'Guest profiles', 'Allergies, notes, visits'],
        ['cake', 'Events and groups', 'Set menus and pre-orders'],
        ['gift', 'Gift vouchers', 'Sold online, printed or emailed'],
        ['register', 'Till', 'Bills, courses, staff PINs'],
        ['bag', 'Ordering', 'Table QR and collection'],
        ['box', 'Stock', 'Counts down as you sell'],
        ['utensils', 'Digital menu', 'Allergens and dietary filters'],
        ['print', 'Printable menus', '12 templates to start from'],
        ['palette', 'Design studio', 'Your brand everywhere'],
        ['chart', 'Reports', 'Covers, sources, no-shows'],
      ] as [$ic, $t, $d])
        <div class="x-tool">@include('partials.icon', ['name' => $ic])<b>{{ $t }}</b><span>{{ $d }}</span></div>
      @endforeach
    </div>
  </div>
</section>

<section class="x-sec">
  <div class="x-wrap">
    <p class="x-eyebrow center">The BookSuite difference</p>
    <h2 class="center">Fair, simple and yours</h2>
    <div class="x-diff">
      <div><b>No fee per cover</b><p>One price a month. A busy Saturday costs you nothing extra.</p></div>
      <div><b>One system, not five</b><p>Bookings, till, ordering, vouchers and stock share the same guests and tables.</p></div>
      <div><b>Your guests, your data</b><p>You own your guest list and can export it any time. Stored in London.</p></div>
      <div><b>No contract</b><p>Month to month or yearly. Cancel whenever you like.</p></div>
    </div>
  </div>
</section>

<section class="x-sec x-tint">
  <div class="x-wrap">
    <p class="x-eyebrow center">Pricing</p>
    <h2 class="center">Pick a plan when you’re ready</h2>
    <p class="x-sub center">Every plan includes unlimited bookings and covers. Try everything free for {{ $trial }} days first.</p>
    <div style="margin-top:26px">@include('public.plans', ['plans' => $plans])</div>
  </div>
</section>

<section class="x-sec">
  <div class="x-wrap x-narrow">
    <h2 class="center">Questions restaurants ask</h2>
    @include('public.partials.faq', ['faqs' => array_slice(\App\Http\Controllers\Public\SiteController::FAQS, 0, 8)])
    <p class="center"><a href="{{ $site }}/help">More answers in Help →</a></p>
  </div>
</section>

@include('public.site.cta')
@endsection
