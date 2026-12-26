@extends('layouts.app')
@section('title', 'Google')
@section('heading', 'Google')
@section('content')
@php $r = $restaurant; $gUrl = $r->publicUrl() . '?' . http_build_query(['src' => 'google']); @endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    <div class="card">
      <h2>Take bookings from Google</h2>
      <p>Most people find a restaurant on Google Search or Google Maps. Add your BookSuite link to your Google Business Profile and a <b>Reserve a table</b> link shows on your listing. It’s free and takes two minutes.</p>
      <div class="row"><input class="input" readonly value="{{ $gUrl }}" onclick="this.select()" aria-label="Your Google booking link"><button class="btn btn-ghost" type="button" data-copy="{{ $gUrl }}">Copy</button></div>
      <p class="muted" style="font-size:13px;margin-top:8px">This link is tagged, so bookings from Google show as “Google” in your reports.</p>
    </div>
    <div class="card">
      <h2>How to add it</h2>
      <ol class="steps-list">
        <li>Sign in to Google with the account that manages your restaurant, and search for your restaurant’s name. Your Business Profile controls appear at the top.</li>
        <li>Choose <b>Edit profile</b>, then the <b>Bookings</b> or <b>Reservations</b> section (Google moves it around; you can also search the controls for “booking link”).</li>
        <li>Paste your link above as the booking or reservations link and save.</li>
        <li>Google checks changes, which can take a few days. After that, “Reserve a table” appears on Search and Maps.</li>
      </ol>
      <p class="muted" style="font-size:13px">Your booking page also tells Google, in the background, that you take reservations online, which helps it show the link.</p>
    </div>
    <div class="card">
      <h2>Booking inside Google</h2>
      <p class="muted" style="margin:0">Google also lets approved booking partners take the booking without leaving Google Maps. BookSuite is applying to join that programme. When it’s approved, you’ll be able to switch it on here and the link above will keep working either way.</p>
    </div>
    <div class="card" id="analytics">
      <h2>Google Analytics</h2>
      <p>See how many people visit your booking, ordering and shop pages, where they come from and what they do. Paste the <b>Measurement ID</b> from your Google Analytics property: in Analytics, go to <b>Admin</b>, then <b>Data streams</b>, choose your web stream and copy the ID that starts with <b>G-</b>.</p>
      <form method="post" action="{{ route('app.settings.analytics', $r) }}" class="row" style="gap:10px;flex-wrap:wrap">@csrf
        <input class="input" name="ga4_id" value="{{ old('ga4_id', $r->setting('ga4_id')) }}" placeholder="G-XXXXXXXXXX" maxlength="20" style="max-width:240px" aria-label="Measurement ID" autocomplete="off" spellcheck="false">
        <button class="btn btn-primary">Save</button>
      </form>
      @error('ga4_id')<p class="err">{{ $message }}</p>@enderror
      <p class="muted" style="margin-top:12px">Visitors are asked first, and Analytics only runs for those who say yes, as UK law requires. It doesn’t run inside the booking form on your own website: add Analytics to your website itself for that. Leave the box empty to turn it off.</p>
    </div>
  </div>
</div>
@endsection
