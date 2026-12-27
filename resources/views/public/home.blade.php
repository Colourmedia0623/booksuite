@extends('layouts.site')
@section('title', __('BookSuite: one suite for hotels, restaurants, spas and golf clubs'))

@php
  $site = config('booksuite.site_url'); $app = config('booksuite.app_url'); $liveDemos = \App\Support\PublicPages::siteDemos();
  $mods = \App\Support\SiteModules::modules(); $secs = \App\Support\SiteModules::sectors();
  $statement = __('Hotels, restaurants, spas and golf clubs shouldn’t need six systems to look after one guest. BookSuite brings tables, rooms, treatments, tee times, events and members together, so every booking adds to one guest, one bill and one set of reports.');
@endphp
@section('bodyclass', 's2-darkhero')
@section('content')
<div class="s2-dark" data-darktop>
<section class="s2-hero">
  <p class="s2-kicker" data-rv>{{ __('For hospitality, leisure and activities') }}</p>
  <h1 class="s2-display s2-hero-h" data-rv>{{ __('Every booking.') }}<br><em>{{ __('One suite.') }}</em></h1>
  <p class="s2-hero-p" data-rv>{{ __('From a small café to a large resort. Tables, takeaways, rooms and holiday lets, weddings, conferences, spa, golf, activities and members, with guest marketing built in. Works on any tablet, Mac or PC. No booking fees.') }}</p>
  <div class="s2-hero-btns" data-rv><a class="s2-pill s2-pill-light" href="{{ $site }}/contact">{{ __('Book a demo') }}</a><a class="s2-pill s2-pill-line" href="#modules">{{ __('See the modules') }}</a><a class="s2-pill s2-pill-line" href="{{ $site }}/demos">{{ __('Live demos') }}</a></div>
</section>

<section class="s2-strip" aria-label="{{ __('The modules') }}">
  <div class="s2-strip-track" data-marquee>
    @php
      $stripPics = collect([['strip-1', __('Hotels'), 'hotels'], ['strip-2', __('Restaurants'), 'restaurants'], ['strip-3', __('Spas'), 'leisure'], ['strip-4', __('Golf clubs'), 'leisure'], ['strip-5', __('Weddings & events'), 'wedding-venues'], ['strip-6', __('B&Bs & cottages'), 'accommodation']])
        ->map(fn ($p) => [\App\Support\SiteImages::url($p[0]), $p[1], $p[2]])->filter(fn ($p) => $p[0])->values();
      $tiles = []; $i = 0;
      foreach ($mods as $k => $m) { $tiles[] = ['mod', $k, $m]; if ($i < $stripPics->count()) { $tiles[] = ['pic', $stripPics[$i]]; } $i++; }
    @endphp
    @foreach ([0, 1] as $copy)
      @foreach ($tiles as $t)
        @if ($t[0] === 'mod')
          <a class="s2-tile" href="{{ $site }}/modules/{{ $t[1] }}" style="--c:{{ $t[2]['colour'] }}" @if ($copy) aria-hidden="true" tabindex="-1" @endif>
            <div class="s2-tile-ui">@include('public.site.ui.' . $t[2]['mock'])</div>
            <span class="s2-tag">{{ $t[2]['name'] }}</span>
          </a>
        @else
          <a class="s2-tile s2-tile-photo" href="{{ $t[1][2] ? $site . '/for/' . $t[1][2] : $site . '/modules/conferencing' }}" @if ($copy) aria-hidden="true" tabindex="-1" @endif>
            <img src="{{ $t[1][0] }}" alt="{{ $copy ? '' : $t[1][1] }}" loading="lazy">
            <span class="s2-tag">{{ $t[1][1] }}</span>
          </a>
        @endif
      @endforeach
    @endforeach
  </div>
</section>
</div>

<section class="s2-statement">
  <div class="s2-wrap s2-statement-in">
    <span class="s2-label">{{ __('Why BookSuite') }}</span>
    <div>
      <p class="s2-words" data-words>{{ $statement }}</p>
      <a class="s2-pill s2-pill-line" href="{{ $site }}/about" data-rv>{{ __('About us') }}</a>
    </div>
  </div>
</section>

@php
  $scale = [
    [__('A café or deli'), __('Quick service, a few tables, click and collect and a stamp card.'), ['tables', 'fulfilment', 'loyalty']],
    [__('A restaurant or pub'), __('Bookings, the floor, the till, ordering and loyalty.'), ['tables', 'fulfilment', 'loyalty']],
    [__('A B&B or holiday lets'), __('Rooms or cottages sold direct, with things to do.'), ['accommodation', 'activities', 'tables']],
    [__('A country hotel'), __('Rooms, restaurants, weddings and a spa.'), ['accommodation', 'tables', 'weddings', 'conferencing', 'spa', 'fulfilment']],
    [__('A spa, golf or leisure club'), __('Treatments, tee times, courts and members.'), ['spa', 'golf', 'facilities', 'memberships', 'tables']],
    [__('A large resort'), __('All of it, on one guest list and one bill.'), array_keys($mods)],
  ];
@endphp
<section class="s2-scale" data-scale>
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('Every size, every kind') }}</span>
    <h2 class="s2-display" data-rv>{{ __('From a small café') }}<br><em>{{ __('to a large resort.') }}</em></h2>
    <p class="s2-scale-p" data-rv>{{ __('Whatever you run in hospitality, leisure or activities, BookSuite fits. Start with the modules you need and add the rest as you grow.') }}</p>
    <div class="s2-scale-box" data-rv>
      <div class="s2-scale-txt">
        @foreach ($scale as $i => [$who, $what, $on])<div data-stop="{{ $i }}" @if ($i) hidden @endif><b class="s2-display">{{ $who }}</b><span>{{ $what }}</span><small>{{ count($on) }} {{ count($on) === 1 ? 'module' : 'modules' }}</small></div>@endforeach
      </div>
      <div class="s2-scale-mods">
        @foreach ($mods as $k => $m)<a href="{{ $site }}/modules/{{ $k }}" data-mod="{{ $k }}" style="--c:{{ $m['colour'] }}" class="{{ in_array($k, $scale[0][2], true) ? 'on' : '' }}"><i></i>{{ $m['name'] }}</a>@endforeach
      </div>
    </div>
    <div class="s2-scale-range">
      <input type="range" min="0" max="{{ count($scale) - 1 }}" value="0" step="1" aria-label="{{ __('Kind of place') }}" data-scaler>
      <div class="s2-scale-ticks">@foreach ($scale as $i => [$who])<button type="button" data-tick="{{ $i }}" class="{{ $i ? '' : 'on' }}">{{ ucfirst(preg_replace('/^An? /', '', $who)) }}</button>@endforeach</div>
    </div>
    <script type="application/json" data-scaledata>@json(array_map(fn ($x) => $x[2], $scale))</script>
  </div>
</section>

<section class="s2-mods" id="modules" data-hscroll>
  <div class="s2-mods-pin">
    <div class="s2-mods-intro">
      <span class="s2-label">{{ __('Modules') }}</span>
      <h2 class="s2-display">{{ __(':v1 modules.', ['v1' => (ucfirst(\App\Support\SiteModules::countWord()))]) }}<br><em>{{ __('Switch on what you need.') }}</em></h2>
      <p>{{ __('Start with tables or rooms and add weddings, the spa, golf, conferencing or memberships when you’re ready. They share one guest list, one till and one set of staff.') }}</p>
      <div class="s2-progress"><i data-hprogress></i></div>
    </div>
    <div class="s2-mods-view">
      <div class="s2-mods-track" data-htrack>
        @foreach ($mods as $k => $m)
          <article class="s2-card">
            <a class="s2-card-pic" href="{{ $site }}/modules/{{ $k }}" style="--c:{{ $m['colour'] }}" tabindex="-1" aria-hidden="true">@include('public.site.ui.' . $m['mock'])</a>
            <span class="s2-num">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
            <h3>{{ $m['name'] }}</h3>
            <p>{{ $m['lead'] }}</p>
            <a class="s2-pill s2-pill-line s2-pill-sm" href="{{ $site }}/modules/{{ $k }}">{{ __('Find out more') }}</a>@if (! empty($liveDemos[$k]['pages']))<a class="s2-pill s2-pill-line s2-pill-sm" href="{{ $site }}/demos#{{ $k }}">{{ __('See it live') }}</a>@endif
          </article>
        @endforeach
      </div>
    </div>
  </div>
</section>

<section class="s2-sectors s2-light">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('Who it’s for') }}</span>
    <div class="s2-sec" data-tabs>
      <div class="s2-sec-list" role="tablist">
        @foreach ($secs as $k => $x)
          <button type="button" role="tab" class="{{ $loop->first ? 'on' : '' }}" data-tab="{{ $k }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"><span class="s2-display">{{ $x['short'] }}</span><i></i></button>
        @endforeach
      </div>
      <div class="s2-sec-panes">
        @foreach ($secs as $k => $x)
          <div class="s2-sec-pane" data-pane="{{ $k }}" @unless ($loop->first) hidden @endunless>
            @include('public.site.pic', ['class' => 's2-sec-pic', 'colour' => $x['colour'], 'mock' => $x['mock'], 'photo' => 'sector-' . $k, 'alt' => $x['name']])
            <div class="s2-sec-txt">
              <h3>{{ $x['title'] }}</h3>
              <p>{{ $x['lead'] }}</p>
              <ul>@foreach ($x['benefits'] as [$b, $t])<li><b>{{ $b }}</b><span>{{ $t }}</span></li>@endforeach</ul>
              <div class="s2-chips">@foreach ($x['modules'] as $mk)<a href="{{ $site }}/modules/{{ $mk }}" style="--c:{{ $mods[$mk]['colour'] }}">{{ $mods[$mk]['name'] }}</a>@endforeach</div>
              <a class="s2-pill s2-pill-dark" href="{{ $site }}/for/{{ $k }}">{{ __('BookSuite for :v1', ['v1' => (strtolower($x['short']))]) }}</a>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>
</section>

<section class="s2-journey">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('One guest, one bill') }}</span>
    <h2 class="s2-display" data-rv>{{ __('A weekend away,') }}<br><em>{{ __('booked in one place.') }}</em></h2>
    @if ($wk = \App\Support\SiteImages::url('home-weekend'))<div class="s2-wide" data-rv><img src="{{ $wk }}" alt="{{ __('A weekend away') }}" loading="lazy" data-parallax-img></div>@endif
    <ol class="s2-steps" data-steps>
      @foreach ([['Friday, 15:00', 'Checks in', 'Lakeview room, two nights', 'accommodation'], ['Friday, 19:30', 'Dinner for two', 'The brasserie, window table', 'tables'], ['Saturday, 09:10', 'Round of golf', 'Lakeside course, 18 holes', 'golf'], ['Saturday, 15:00', 'Couples massage', 'Spa, with a health note on file', 'spa'], ['Sunday, 11:00', 'Checks out', 'Everything on one bill', 'memberships']] as [$when, $what, $detail, $mk])
        <li style="--c:{{ $mods[$mk]['colour'] }}"><i></i><small>{{ $when }}</small><b>{{ $what }}</b><span>{{ $detail }}</span></li>
      @endforeach
    </ol>
  </div>
</section>

<section class="s2-direct s2-light">
  <div class="s2-wrap s2-direct-in">
    <div>
      <span class="s2-label" data-rv>{{ __('Your own booking pages') }}</span>
      <h2 class="s2-display" data-rv>{{ __('Book direct,') }}<br><em>{{ __('on any phone.') }}</em></h2>
      <p class="s2-direct-p" data-rv>{{ __('Rooms, tables, treatments and tee times, booked on pages in your own colours, on your own website. Guests see real availability and pay a deposit if you ask for one. When a time is full, they can join the waitlist instead of going elsewhere.') }}</p>
      <ul class="s2-direct-list" data-rv>
        <li>{{ __('Your name, colours and photos') }}</li>
        <li>{{ __('No booking fees, on any booking') }}</li>
        <li>{{ __('Add it to your website with one line of code') }}</li>
        <li>{{ __('Link it from Instagram, Facebook, TikTok and Google') }}</li>
      </ul>
      <a class="s2-pill s2-pill-line" href="{{ $site }}/contact" data-rv>{{ __('Book a demo') }}</a>
    </div>
    <div class="s2-direct-pic" data-rv>@include('public.site.ui.phones')</div>
  </div>
</section>

@include('public.site.socials')

<section class="s2-facts s2-light">
  <div class="s2-wrap s2-facts-in">
    @foreach ([['0', '%', 'booking fees, on any booking'], [(string) count(\App\Support\SiteModules::modules()), '', 'modules, from tables to tee times'], ['1', '', 'guest list across everything'], ['1', '', 'bill per guest, settled at check-out']] as [$n, $u, $t])
      <div data-rv><b class="s2-display"><span data-count="{{ $n }}">{{ $n }}</span>{{ $u }}</b><span>{{ $t }}</span></div>
    @endforeach
  </div>
</section>

<section class="s2-mkt">
  <div class="s2-wrap s2-mkt-in">
    <div class="s2-mkt-pic" data-parallax><div class="s2-mkt-ui" style="--c:#d4848a">@include('public.site.ui.marketing')</div></div>
    <div>
      <span class="s2-label" data-rv>{{ __('Guest marketing') }}</span>
      <h2 class="s2-display" data-rv>{{ __('Bring them back.') }}<br><em>{{ __('Automatically.') }}</em></h2>
      <div class="s2-mkt-list">
        @foreach (array_slice(\App\Support\SiteModules::marketing(), 0, 4) as [$t, $d])<div data-rv><b>{{ $t }}</b><span>{{ $d }}</span></div>@endforeach
      </div>
      <a class="s2-pill s2-pill-line" href="{{ $site }}/marketing" data-rv>{{ __('More on guest marketing') }}</a>
    </div>
  </div>
</section>
@endsection
