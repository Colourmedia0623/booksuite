@extends('layouts.site')
@section('title', 'Cookies · BookSuite')
@section('description', 'The cookies BookSuite uses. Essential cookies, and analytics only if you say yes. No advertising cookies.')
@section('content')
<div class="page-head x-banner x-banner-plain"><p class="eyebrow">Legal</p><h1>Cookies</h1><p class="meta muted">Last updated 26 December 2026</p></div>
<article class="legal">
  <p>BookSuite uses the cookies needed for our websites and app to work. Because these cookies are strictly necessary, the law doesn’t require your consent for them. We don’t use advertising cookies or tracking pixels. Analytics cookies are only set if you say yes (see below).</p>
  <table>
    <tr><th>Cookie</th><th>What it does</th><th>How long</th></tr>
    <tr><td><code>booksuite-session</code></td><td>Keeps you logged in and remembers what you’re doing between pages, such as a booking form you’re filling in</td><td>2 hours after your last visit</td></tr>
    <tr><td><code>XSRF-TOKEN</code></td><td>Protects forms from being submitted by other websites (security)</td><td>Same as the session</td></tr>
    <tr><td><code>remember_web_…</code></td><td>If “Keep me logged in on this device” is ticked when you log in, keeps you logged in there</td><td>Up to 5 years, or until you log out</td></tr>
  </table>
  <h2>Analytics, only if you agree</h2>
  <p>BookSuite, and businesses on their own booking, ordering and shop pages, can choose to use Google Analytics to see how people use the pages. Where it’s used, you’re asked first, and Analytics only runs if you choose “Yes, that’s fine”. If you say no, nothing is set.</p>
  <table>
    <tr><th>Cookie</th><th>What it does</th><th>How long</th></tr>
    <tr><td><code>bs_ga_…</code></td><td>Remembers your answer to the analytics question, so we don’t ask again on every page</td><td>6 months</td></tr>
    <tr><td><code>_ga</code>, <code>_ga_…</code></td><td>Google Analytics: tells visits apart and counts pages viewed (only if you said yes)</td><td>Up to 2 years</td></tr>
  </table>
  <p>You can change your mind at any time: use <b>Cookie settings</b> at the bottom of our website, or the small <b>Cookies</b> button on a business’s pages. Saying no removes the Analytics cookies. A business that turns on Analytics for its pages decides how it uses that information; see its privacy policy. See <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">how Google uses information from sites that use its services</a>.</p>
  <h2>Booking forms on other websites</h2>
  <p>When a business puts a BookSuite booking form on its own website, the form runs from booksuite.net and may set the same essential cookies. It doesn’t run Analytics. The business’s own website may use other cookies; check its cookie policy.</p>
  <h2>Payments</h2>
  <p>When you pay online, the payment form is provided by Stripe, which uses its own cookies for fraud prevention. See <a href="https://stripe.com/gb/legal/cookies-policy" target="_blank" rel="noopener">Stripe’s cookie policy</a>.</p>
  <h2>Fonts</h2>
  <p>Our pages load fonts from Google Fonts. This doesn’t set cookies, but your browser does share your IP address with Google to fetch them.</p>
  <h2>Controlling cookies</h2>
  <p>You can block or delete cookies in your browser settings. If you block the essential cookies, logging in and booking won’t work.</p>
  <p>Questions: <a href="mailto:{{ $co['privacy_email'] }}">{{ $co['privacy_email'] }}</a>. See also our <a href="{{ config('booksuite.site_url') }}/privacy">privacy policy</a>.</p>
</article>
@endsection
