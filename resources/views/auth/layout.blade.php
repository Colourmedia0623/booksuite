@extends('layouts.bare')
@section('content')
<div class="auth">
  <div class="auth-art">
    <a class="brand" href="{{ config('booksuite.site_url') }}" style="color:#fff">@include('partials.logo') BookSuite</a>
    <div>
      <h2>@yield('art', 'Every booking, order and guest, in one place.')</h2>
      <p style="font-size:17px;opacity:.9;max-width:440px">Tables, rooms, takeaway, shop, spa, golf, events and memberships, in one simple system built for independent hospitality.</p>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:10px 26px;font-weight:700;position:relative;z-index:1"><span>✓ No booking fees</span><span>✓ Set up in minutes</span><span>✓ Works on any tablet, Mac or PC</span><span>✓ UK support</span></div>
  </div>
  <div class="auth-form"><div class="box">@yield('form')</div></div>
</div>
@endsection
