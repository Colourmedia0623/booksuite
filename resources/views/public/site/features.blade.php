@extends('layouts.site')
@section('title', 'Features · BookSuite')
@section('description', 'Everything BookSuite does: online bookings, diary, live floor plan, joined tables, reminders, deposits, waitlist, events, guest profiles and reports.')
@php $app = config('booksuite.app_url'); @endphp
@section('content')
<div class="page-head x-banner" style="{{ \App\Support\SiteImages::banner('banner-features', 'home-growth') }}">
  <p class="eyebrow">Features</p>
  <h1>Everything you need to run bookings</h1>
  <p class="sub">From the first click on your website to the thank-you email the morning after. Every feature is included in the free trial.</p>
</div>
<section class="section" style="padding-top:20px">
  @foreach ([
    ['Taking bookings', 'Guests book themselves, any time, from wherever they find you.', [
      ['Website widget', 'One line of code adds the booking form to WordPress, Squarespace, Wix or any site. It resizes itself to fit.'],
      ['Your own booking page', 'A link to share on Instagram, Google Business Profile, Facebook and in emails.'],
      ['Real availability only', 'Guests are only offered times you have a table for, using your hours, table sizes and how long each party stays.'],
      ['Your colours', 'Set the form’s colours and text to match your website, with a readability check as you go.'],
      ['Request or instant', 'Confirm every booking yourself, or let them confirm automatically.'],
      ['Booking rules', 'Notice needed, how far ahead people can book, the largest group online and a limit on arrivals per time slot.'],
    ]],
    ['Running service', 'A calm view of a busy night.', [
      ['Diary and timeline', 'Every table across the service, with the time each party arrives and leaves.'],
      ['Live floor plan', 'Tables show as free, booked, arrived or seated, updating on every screen.'],
      ['Phone bookings and walk-ins', 'Add either in seconds; BookSuite finds the best table or lets you choose.'],
      ['Joined tables', 'Set which tables push together and for how many. Big groups get them automatically.'],
      ['Statuses', 'Mark guests as arrived, seated, finished or no-show with one tap.'],
      ['Printable day sheet', 'Times, tables, allergies and notes on one page for the kitchen and front of house.'],
    ]],
    ['Fewer no-shows', 'Keep tables filled with people who turn up.', [
      ['Email confirmations', 'Every guest gets a confirmation with a link to view or cancel.'],
      ['Reminders by email and text', 'Sent a set number of hours before, with a one-tap cancel link.'],
      ['Deposits', 'Card deposits for larger groups, paid into your own Stripe account. Refunds are automatic inside your window.'],
      ['Waitlist', 'When a time is full, guests join the list. Cancellations are offered to them straight away.'],
    ]],
    ['Knowing your guests', 'Remember the people who keep coming back.', [
      ['Guest profiles', 'Every visit, no-show and cancellation in one place, with notes and allergies.'],
      ['Tags', 'Mark VIPs, regulars, birthdays and more; tags show on the booking.'],
      ['Marketing consent', 'Ask guests if they’d like your news, and keep a record of who said yes.'],
      ['Thank-you emails', 'An optional thank-you the morning after a visit, with a link to leave a review.'],
      ['Export', 'Download your guest list whenever you like (Pro).'],
    ]],
    ['Growing the business', 'More than tables.', [
      ['Ticketed events', 'Supper clubs, tasting menus, quiz nights: limited places, optional ticket price, a guest list.'],
      ['Reports', 'Covers, no-show rate, busiest days and times, party sizes, and where bookings come from.'],
      ['Several venues', 'Run more than one restaurant from the same login (Pro).'],
      ['Green Dining Guide', 'Listings on the guide can show your BookSuite booking form, so guide readers book straight into your diary.'],
    ]],
    ['Your team and your data', 'Safe, simple and yours.', [
      ['Staff logins', 'Staff run the diary; managers also change tables, hours and settings.'],
      ['No booking fees', 'One price per month or year, however busy you get.'],
      ['UK hosting', 'Data held in London and backed up every night to encrypted storage.'],
      ['Data processing agreement', 'Clear terms on how we handle guest data for you, under UK GDPR.'],
    ]],
  ] as [$title, $intro, $items])
    <div class="fgroup">
      <div><h2>{{ $title }}</h2><p class="muted">{{ $intro }}</p></div>
      <div class="flist">@foreach ($items as [$b, $t])<div><b>{{ $b }}</b><p>{{ $t }}</p></div>@endforeach</div>
    </div>
  @endforeach
</section>
<section class="section">
  <div class="cta-band"><h2>See it with your own tables</h2><p>Set up your room and take a test booking in under an hour.</p><a class="btn btn-lg btn-white" href="{{ $app }}/signup">Start your free trial</a></div>
</section>
@endsection
