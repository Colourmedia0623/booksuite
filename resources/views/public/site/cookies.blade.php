@extends('layouts.site')
@section('title', 'Cookies · BookSuite')
@section('description', 'The cookies BookSuite uses. Only essential cookies, no advertising or tracking.')
@section('content')
<div class="page-head x-banner x-banner-plain"><p class="eyebrow">Legal</p><h1>Cookies</h1><p class="meta muted">Last updated 10 December 2026</p></div>
<article class="legal">
  <p>BookSuite uses only the cookies needed for our websites and app to work. We don’t use advertising cookies, tracking pixels or analytics cookies, so you won’t see a cookie banner. Because these cookies are strictly necessary, the law doesn’t require your consent for them.</p>
  <table>
    <tr><th>Cookie</th><th>What it does</th><th>How long</th></tr>
    <tr><td><code>booksuite-session</code></td><td>Keeps you logged in and remembers what you’re doing between pages, such as a booking form you’re filling in</td><td>2 hours after your last visit</td></tr>
    <tr><td><code>XSRF-TOKEN</code></td><td>Protects forms from being submitted by other websites (security)</td><td>Same as the session</td></tr>
    <tr><td><code>remember_web_…</code></td><td>If “Keep me logged in on this device” is ticked when you log in, keeps you logged in there</td><td>Up to 5 years, or until you log out</td></tr>
  </table>
  <h2>Booking forms on restaurant websites</h2>
  <p>When a restaurant puts the BookSuite booking form on its own website, the form runs from booksuite.net and may set the same essential cookies. The restaurant’s own website may use other cookies; check its cookie policy.</p>
  <h2>Payments</h2>
  <p>If you pay a deposit or buy a ticket, you’re taken to Stripe’s secure payment page, which uses its own cookies for fraud prevention. See <a href="https://stripe.com/gb/legal/cookies-policy" target="_blank" rel="noopener">Stripe’s cookie policy</a>.</p>
  <h2>Fonts</h2>
  <p>Our pages load fonts from Google Fonts. This doesn’t set cookies, but your browser does share your IP address with Google to fetch them.</p>
  <h2>Controlling cookies</h2>
  <p>You can block or delete cookies in your browser settings. If you block the essential cookies, logging in and booking won’t work.</p>
  <p>Questions: <a href="mailto:{{ $co['privacy_email'] }}">{{ $co['privacy_email'] }}</a>. See also our <a href="{{ config('booksuite.site_url') }}/privacy">privacy policy</a>.</p>
</article>
@endsection
