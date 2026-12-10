@extends('layouts.site')
@section('content')
<section class="hero">
  <div>
    <span class="pill">@include('partials.icon', ['name' => 'sparkle']) Built for independent restaurants</span>
    <h1>Fill every table. <em>Without the faff.</em></h1>
    <p class="lead">BookSuite takes bookings from your website round the clock, fits each one to the right table, reminds guests so they turn up, and gives you a live view of your room.</p>
    <p style="display:flex;gap:12px;flex-wrap:wrap;margin-top:26px">
      <a class="btn btn-grad btn-lg" href="{{ config('booksuite.app_url') }}/signup">Start your free trial</a>
      <a class="btn btn-ghost btn-lg" href="{{ route('pricing') }}">See pricing</a>
    </p>
    <p class="muted">{{ config('booksuite.trial_days') }} days free · No card needed · No fee per booking</p>
  </div>
  <div class="hero-card" aria-hidden="true">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px"><b>Friday 12 December</b><span class="badge badge-confirmed">48 covers</span></div>
    @foreach ([['19:00', 'Priya S.', 4, 'seated', 'Seated'], ['19:15', 'Tom & Alex', 2, 'confirmed', 'Confirmed'], ['19:30', 'Maria R.', 6, 'pending', 'Needs confirming'], ['19:45', 'Joe B.', 2, 'arrived', 'Arrived'], ['20:00', 'The Hendersons', 5, 'confirmed', 'Confirmed']] as [$t, $n, $p, $s, $l])
      <div class="brow brow-{{ $s }}" style="margin-bottom:8px;cursor:default;grid-template-columns:60px 1fr auto">
        <div class="t" style="font-size:16px">{{ $t }}</div><div class="who"><b>{{ $n }}</b> <span class="muted">· {{ $p }} people</span></div><span class="badge badge-{{ $s }}">{{ $l }}</span>
      </div>
    @endforeach
  </div>
</section>

<section class="section" id="features" style="background:var(--bg);max-width:none">
  <div style="max-width:1180px;margin:0 auto">
    <h2 style="font-size:34px;text-align:center;margin-bottom:8px">Everything front of house needs</h2>
    <p class="muted" style="text-align:center;font-size:17px;margin-bottom:36px">Simple enough for a Friday-night rush, powerful enough to run the room.</p>
    <div class="feat-grid">
      @foreach ([
        ['globe', 'linear-gradient(135deg,#5f6d52,#8c9a7d)', 'Bookings from your website', 'A beautiful booking form on your own site, Instagram and Google. Guests book in seconds, day or night.'],
        ['calendar', 'linear-gradient(135deg,#d4848a,#f3ab95)', 'Diary and timeline', 'See the whole service at a glance: who’s coming, which table, and what they need.'],
        ['floor', 'linear-gradient(135deg,#4f7a5a,#8fae94)', 'Drag-and-drop floor plan', 'Draw your room in minutes. Watch tables fill live during service.'],
        ['sparkle', 'linear-gradient(135deg,#c49a55,#dcbb7f)', 'Smart table fitting', 'Every booking lands on the best table for the party, so you seat more covers.'],
        ['msg', 'linear-gradient(135deg,#6f93ab,#9db8ca)', 'Reminders that cut no-shows', 'Automatic email and text reminders, with a one-tap cancel link for guests.'],
        ['shield', 'linear-gradient(135deg,#7a886c,#de9c9e)', 'Deposits for big groups', 'Take card deposits straight into your own account. Refunds happen automatically.'],
        ['users', 'linear-gradient(135deg,#5d8667,#6f93ab)', 'Guest profiles', 'Remember regulars, allergies and birthdays. Tag VIPs and see every past visit.'],
        ['team', 'linear-gradient(135deg,#d4848a,#5f6d52)', 'Your whole team', 'Logins for staff and managers, each with the right access.'],
        ['bolt', 'linear-gradient(135deg,#e3a58a,#c49a55)', 'No booking fees', 'One simple monthly price. Your guests and their data stay yours.'],
      ] as [$ic, $bg, $title, $text])
        <div class="feat"><div class="ic" style="background: {{ $bg }}">@include('partials.icon', ['name' => $ic])</div><h3>{{ $title }}</h3><p class="muted" style="margin:0">{{ $text }}</p></div>
      @endforeach
    </div>
  </div>
</section>

<section class="section">
  <h2 style="font-size:34px;text-align:center;margin-bottom:30px">Simple pricing, no commission</h2>
  @include('public.plans')
</section>

<section class="section" style="text-align:center">
  <div class="card" style="background:var(--grad);color:#fff;padding:48px">
    <h2 style="font-size:32px">Ready for a fuller diary?</h2>
    <p style="font-size:17px;opacity:.92">Set up in under ten minutes. Your first {{ config('booksuite.trial_days') }} days are on us.</p>
    <a class="btn btn-lg" style="background:#fff;color:var(--violet)" href="{{ config('booksuite.app_url') }}/signup">Start your free trial</a>
  </div>
</section>
@endsection
