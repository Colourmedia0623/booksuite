@extends('layouts.app')
@section('title', 'Website widget')
@section('heading', 'Website widget')
@section('content')
@php $r = $restaurant; @endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    @unless ($r->isLive())<div class="notice notice-warn">Online booking is off, so the widget will say bookings aren’t available. Switch it on in <a href="{{ route('app.settings', $r) }}">Settings</a>.</div>@endunless
    <div class="card">
      <h2>Your booking page</h2>
      <p>Share this link anywhere: Instagram bio, Google Business Profile, emails.</p>
      <div class="row"><input class="input" readonly value="{{ $r->publicUrl() }}" onclick="this.select()"><a class="btn btn-ghost" href="{{ $r->publicUrl() }}" target="_blank" rel="noopener">Open</a></div>
    </div>
    <div class="card">
      <h2>Booking form on your website</h2>
      <p>Paste this where you want the booking form to appear. It works with WordPress, Squarespace, Wix and most website builders.</p>
      <div class="code">&lt;div data-booksuite="{{ $r->slug }}"&gt;&lt;/div&gt;
&lt;script src="{{ route('widget.js') }}" async&gt;&lt;/script&gt;</div>
      <h3 style="margin-top:20px">Or a “Book a table” button</h3>
      <p>Opens the booking form in a pop-up over your page.</p>
      <div class="code">&lt;a href="{{ $r->publicUrl() }}" data-booksuite-button="{{ $r->slug }}"&gt;Book a table&lt;/a&gt;
&lt;script src="{{ route('widget.js') }}" async&gt;&lt;/script&gt;</div>
    </div>
    <div class="card">
      <h2>Preview</h2>
      <iframe src="{{ route('public.embed', $r) }}" style="width:100%;height:640px;border:0;border-radius:16px" title="Booking widget preview"></iframe>
    </div>
  </div>
</div>
@endsection
