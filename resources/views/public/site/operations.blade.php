@extends('layouts.site')
@section('title', __('Operations: diary, floor plan, till and ordering · BookSuite'))
@section('description', 'A live diary and floor plan, a till with staff PINs, table QR ordering, collection orders and stock, all sharing the same picture of the room.')
@section('content')
@include('public.site.pillar', ['P' => [
  'page' => 'operations', 'num' => '02', 'name' => 'Operations', 'hero' => 'operations-hero', 'heroMock' => 'floor',
  'title' => 'A calmer service, front and back.',
  'lead' => 'The diary, floor plan, till and kitchen work from the same live picture, so everyone knows what’s happening without shouting across the room.',
  'rows' => [
    ['The diary', 'Every table across the whole service on one timeline. Drag a booking to move it, see allergies and occasions at a glance, and go full screen on the host stand tablet.', ['Phone bookings and walk-ins in a couple of taps', 'Block tables for private parties or walk-ins', 'Set how long tables are held for each group size'], 'diary'],
    ['The floor plan', 'Draw your rooms once, then watch tables turn from free to booked to seated as the night goes on. Tap a free table to book it.', ['Round, square, long, banquet, booth and custom sizes', 'Tables that join for bigger groups', 'Turn timers show who’s been sat the longest'], 'floor'],
    ['The till', 'Open a bill for a table, add dishes by course and send them to the kitchen when you’re ready. Staff log in with their own PIN, and every void and discount is recorded. Take card, cash or pay-by-phone with tips, and sell deli and retail goods from the same screen.', ['Courses sent to the kitchen one at a time', 'Voids and discounts need a manager', 'Move a bill to another table in a tap'], 'till', 'operations-till'],
    ['Ordering and stock', 'Guests scan a QR code on the table to order and pay, or order ahead to collect. As dishes sell, the stock they use counts down, so you know what to order.', ['Live orders board for the kitchen and bar', 'Low-stock warnings and suggested orders', 'Recipes for each dish and drink size'], 'till'],
  ],
  'more' => [
    ['print', 'Day and kitchen sheets', 'Print the night ahead'],
    ['utensils', 'Printable menus', '12 templates, fit to one page'],
    ['qr', 'Table QR cards', 'Print one per table'],
    ['team', 'Staff logins', 'Staff and manager roles'],
    ['clock', 'Pacing', 'Limit arrivals at once'],
    ['grid', 'Full screen', 'For the host stand'],
  ],
]])
@endsection
