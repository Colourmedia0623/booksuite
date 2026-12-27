@extends('layouts.site')
@section('title', __('Guests: online bookings, reminders, deposits and waitlist · BookSuite'))
@section('description', 'Take bookings on your website, Google and Instagram, cut no-shows with reminders and deposits, and fill cancellations from a waitlist. No fee per booking.')
@section('content')
@include('public.site.pillar', ['P' => [
  'page' => 'guests', 'num' => '01', 'name' => 'Guests', 'hero' => 'guests-hero', 'heroMock' => 'booking',
  'title' => 'More bookings. Fewer empty tables.',
  'lead' => 'Let guests book themselves at any hour, remind them so they turn up, and know who they are when they walk in.',
  'rows' => [
    ['Online bookings', 'A booking page with your name on it, a widget for your own website, and a link for your Google Business Profile and Instagram. Guests pick a time that’s really free, and the booking lands straight in your diary.', ['Shows only times you can seat, based on your tables and hours', 'One line to add the widget to WordPress, Squarespace or Wix', 'Your colours, logo, photo and fonts from the Design studio', 'Optional approval, so you confirm each booking yourself'], 'booking'],
    ['Reminders that get replies', 'A confirmation straight away and a reminder before the visit, by email and text. Guests tap to confirm or cancel, or simply reply Y or C to the text, and your diary updates itself.', ['Two-way text: replies change the booking for you', 'Change the words of every email and text', 'Unsubscribe and consent records built in'], 'sms'],
    ['Deposits for bigger groups', 'Ask for a deposit per person from the party size you choose. The money goes to your own Stripe account, comes off the bill, and is refunded automatically if guests cancel in time.', ['You set the amount, the group size and the refund window', 'Guests tick to agree to your booking policy', 'Paid deposits shown on the booking'], 'booking'],
    ['Waitlist and guest profiles', 'When you’re full, guests join a waitlist for the time they want. If a table frees up, the next person is offered it straight away. Every guest has a profile with visits, allergies and notes.', ['Waitlist offers by email and text', 'Allergies saved for next time', 'Download or delete a guest’s data on request'], 'floor'],
  ],
  'more' => [
    ['gift', 'Gift vouchers', 'Sold online, printed or emailed'],
    ['cake', 'Events and groups', 'Enquiries, set menus, pre-orders'],
    ['utensils', 'Digital menu', 'Allergens and dietary filters'],
    ['globe', 'Google and Instagram', 'Your booking link everywhere'],
    ['users', 'Visit history', 'Regulars spotted at a glance'],
    ['type', 'Your own words', 'Edit every email and text'],
  ],
]])
@endsection
