@extends('layouts.site')
@section('title', 'Who BookSuite is for · BookSuite')
@section('description', 'BookSuite suits independent restaurants, cafés, pubs, bars and small groups that want online bookings without per-cover fees.')
@php $app = config('booksuite.app_url'); @endphp
@section('content')
<div class="page-head">
  <p class="eyebrow">Who it’s for</p>
  <h1>Built for places with a personality</h1>
  <p class="sub">BookSuite is made for independent hospitality: owner-run restaurants, neighbourhood cafés, country pubs and small groups that want their own bookings, on their own terms.</p>
</div>
<div class="x-wrap" style="margin:6px auto 10px">@include('public.partials.ph', ['key' => 'who-its-for', 'ratio' => '21 / 9', 'eager' => true, 'alt' => 'A busy café counter'])</div>
<section class="section">
  @foreach ([
    ['Restaurants', 'Two sittings, a terrace, a birthday table for twelve. BookSuite fits each party to the right table, joins tables when it needs to, and holds big groups with a deposit so the night isn’t ruined by a no-show.', ['Timed sittings and table turn lengths by party size', 'Deposits for larger groups', 'Allergies and occasions on every booking']],
    ['Cafés and brunch spots', 'Weekends fill up fast and weekdays are walk-ins. Take bookings only for the services you choose, keep tables back for people off the street, and limit how many arrive at once so the kitchen keeps up.', ['Bookable and walk-in-only tables', 'Arrival limits per time slot', 'Quick walk-in button for the door']],
    ['Pubs and bars', 'Sunday lunch, the back room for a party, quiz night tickets. Run bookings and events from one place, with the floor plan showing the bar, the dining room and the garden.', ['Separate rooms and areas', 'Ticketed events with a guest list', 'Text reminders for Sunday lunch']],
    ['Small groups', 'Each venue gets its own diary, floor plan, team and booking page, and you see all of them from one login.', ['Several venues under one login (Pro)', 'Reports per venue', 'Staff access per venue']],
    ['Plant-based and independent favourites', 'If you’re listed on the Green Dining Guide, guide readers can book straight into your BookSuite diary from your listing.', ['Bookings marked as coming from the guide', 'Free BookSuite access with some guide plans', 'One diary for every source']],
  ] as $i => [$title, $text, $points])
    <div class="spot {{ $i % 2 ? 'flip' : '' }}">
      <div><h3>{{ $title }}</h3><p class="muted">{{ $text }}</p><ul>@foreach ($points as $p)<li>{{ $p }}</li>@endforeach</ul></div>
      <div class="spot-art" aria-hidden="true"><div class="mock" style="text-align:center;padding:34px 18px"><div style="font-size:44px;font-weight:800;background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent">{{ ['Restaurants' => '48', 'Cafés and brunch spots' => '9–3', 'Pubs and bars' => 'Sun', 'Small groups' => '3', 'Plant-based and independent favourites' => 'GDG'][$title] }}</div><p class="muted" style="margin:6px 0 0">{{ ['Restaurants' => 'covers on a Friday, no paper book', 'Cafés and brunch spots' => 'weekend brunch, booked online', 'Pubs and bars' => 'lunch, booked and reminded', 'Small groups' => 'venues, one login', 'Plant-based and independent favourites' => 'bookings from the Green Dining Guide'][$title] }}</p></div></div>
    </div>
  @endforeach
</section>
<section class="section"><div class="cta-band"><h2>Sound like you?</h2><p>Try BookSuite free for {{ config('booksuite.trial_days') }} days.</p><a class="btn btn-lg btn-white" href="{{ $app }}/signup">Start your free trial</a></div></section>
@endsection
