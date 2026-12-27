@extends('layouts.site')
@section('title', __('Growth: reports, reviews, vouchers and your brand · BookSuite'))
@section('description', 'See covers, no-shows and where bookings come from, ask happy guests for reviews, sell gift vouchers and put your brand on every email, card and poster.')
@section('content')
@include('public.site.pillar', ['P' => [
  'page' => 'growth', 'num' => '03', 'name' => 'Growth', 'hero' => 'growth-hero', 'heroMock' => 'report',
  'title' => 'Bring guests back. See what’s working.',
  'lead' => 'Turn a good night into a review, a quiet Tuesday into an event, and a one-off visit into a regular.',
  'rows' => [
    ['Reports', 'Covers, bookings, no-shows and where bookings come from, compared with the month before. Spot your busy times and your quiet ones.', ['Online, phone, walk-in, Google and widget sources', 'No-show rate and cancellations', 'Stock usage reports'], 'report'],
    ['Reviews and return visits', 'The day after a visit, guests get a thank-you email with your review link and a button to book again. Guests who opted in can hear about your news and offers.', ['Your review link, from Google or anywhere', 'Marketing consent recorded properly', 'One-click unsubscribe in every email'], 'sms'],
    ['Gift vouchers and events', 'Sell vouchers for any amount on your own page, printed or emailed on the day the buyer chooses. Run tasting nights and set-menu events that guests book like a table.', ['Vouchers redeemed at the till, over more than one visit', 'Group enquiries with set menus and pre-orders', 'Event pages with their own booking'], 'voucher', 'growth-events'],
  ],
  'more' => [
    ['palette', 'Design studio', 'Emails, vouchers, booking page'],
    ['star', 'Posters', 'Book now, vouchers, order to collect'],
    ['image', 'Brand kit', 'Logo, photo, colours, fonts'],
    ['globe', 'Green Dining Guide', 'Get listed and booked'],
    ['chart', 'Busy times', 'Plan staff and stock'],
    ['gift', 'Voucher sales', 'Money in before the meal'],
  ],
]])
@endsection
