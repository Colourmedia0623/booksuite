@extends('layouts.bare')
@section('content')
<div class="auth">
  <div class="auth-art">
    <a class="brand" href="{{ config('booksuite.site_url') }}" style="color:#fff">@include('partials.logo') BookSuite</a>
    <div>
      <h2>@yield('art', 'Fill every table, without the faff.')</h2>
      <p style="font-size:17px;opacity:.9;max-width:440px">Online bookings, a live floor plan and happy regulars, in one simple app built for independent restaurants.</p>
    </div>
    <div style="display:flex;gap:26px;font-weight:700;position:relative;z-index:1"><span>✓ No booking fees</span><span>✓ Set up in minutes</span><span>✓ UK support</span></div>
  </div>
  <div class="auth-form"><div class="box">@yield('form')</div></div>
</div>
@endsection
