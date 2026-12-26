@extends('layouts.site')
@section('title', 'Privacy policy · BookSuite')
@section('description', 'How BookSuite collects, uses and protects personal data for restaurants, diners and website visitors.')
@section('content')
<div class="page-head x-banner x-banner-plain"><p class="eyebrow">Legal</p><h1>Privacy policy</h1><p class="meta muted">Last updated 26 December 2026</p></div>
<article class="legal">
  <p>This policy explains what personal data BookSuite handles, why, and your rights. It covers three groups of people: <b>restaurants</b> and their staff who use BookSuite, <b>diners</b> who book a table through BookSuite, and <b>visitors</b> to our websites.</p>
  <nav class="toc" aria-label="Contents">
    <a href="#who">1. Who we are</a><a href="#diners">2. If you booked a table</a><a href="#customers">3. If you use BookSuite for your business</a><a href="#visitors">4. Website visitors and enquiries</a><a href="#sharing">5. Who we share data with</a><a href="#transfers">6. Data outside the UK</a><a href="#keep">7. How long we keep data</a><a href="#security">8. Security</a><a href="#rights">9. Your rights</a><a href="#changes">10. Changes and contact</a>
  </nav>

  <h2 id="who">1. Who we are</h2>
  @include('public.site.partials-who')

  <h2 id="diners">2. If you booked a table</h2>
  <p>When you book at a restaurant that uses BookSuite, <b>the restaurant decides how your details are used</b>. In data protection law the restaurant is the <i>controller</i> and BookSuite is its <i>processor</i>: we store and use your details only to run the restaurant’s bookings, under a written agreement with them.</p>
  <h3>What is collected</h3>
  <ul>
    <li>Your name, email address and mobile number.</li>
    <li>Your booking: date, time, number of people, the table, and its status (for example confirmed, arrived or cancelled).</li>
    <li>Anything you tell the restaurant, such as dietary needs, allergies or an occasion. Allergy information can be health information; it is shared only with the restaurant so they can look after you.</li>
    <li>Notes and tags the restaurant adds, and your history with that restaurant (visits, cancellations, no-shows).</li>
    <li>If you pay a deposit or buy a ticket: the payment is handled by Stripe. We receive the amount and status, not your full card number.</li>
    <li>Whether you agreed to hear from the restaurant about news and offers.</li>
  </ul>
  <h3>How it is used</h3>
  <ul>
    <li>To make, manage and remind you about your booking, by email and, where the restaurant uses it, by text message.</li>
    <li>To let the restaurant prepare for your visit and recognise you next time.</li>
    <li>If you joined a waitlist, to tell you when a table comes up.</li>
    <li>If the restaurant has switched it on, to send one thank-you email after your visit.</li>
    <li>For marketing from the restaurant only if you ticked the box to agree. BookSuite itself never markets to diners.</li>
  </ul>
  <p>The restaurant’s lawful basis is usually that it needs your details to take and honour the booking you asked for (contract), plus its legitimate interest in running its business; marketing relies on your consent, which you can withdraw at any time.</p>
  <h3>What BookSuite does for itself</h3>
  <p>We act as a controller for a few limited purposes: keeping the service secure and preventing abuse; keeping a list of email addresses that bounced or marked our emails as spam, so we never email them again; and producing anonymous statistics. Our lawful basis is our legitimate interest in running a reliable, secure service. We never sell diners’ data or use it to advertise to you.</p>
  <h3>Questions about a booking</h3>
  <p>Please contact the restaurant first: they control your data and can change, cancel or delete it. If you can’t reach them, email us and we’ll pass your request on and help them respond.</p>

  <h2 id="customers">3. If you use BookSuite for your business</h2>
  <p>For restaurants, their owners and staff, BookSuite is the controller of account data.</p>
  <table>
    <tr><th>What</th><th>Why</th><th>Lawful basis</th></tr>
    <tr><td>Name, email, password (stored only as a secure hash), role and the venues you can access</td><td>To provide your account and let your team log in</td><td>Contract</td></tr>
    <tr><td>Restaurant details: name, address, phone, website, settings</td><td>To run your booking pages and send emails on your behalf</td><td>Contract</td></tr>
    <tr><td>Billing details: plan, invoices and payment status (card details are held by Stripe)</td><td>To charge for your subscription and keep accounting records</td><td>Contract; legal obligation</td></tr>
    <tr><td>Support messages and emails</td><td>To help you and improve the service</td><td>Legitimate interests</td></tr>
    <tr><td>Log-in records, IP addresses and actions in the app</td><td>Security, preventing fraud and fixing faults</td><td>Legitimate interests</td></tr>
    <tr><td>Service emails about your account, changes to terms and new features</td><td>Keeping you informed about a service you use</td><td>Legitimate interests (you can opt out of non-essential updates)</td></tr>
  </table>

  <h2 id="visitors">4. Website visitors and enquiries</h2>
  <p>Our websites use only the cookies needed for them to work (see our <a href="{{ config('booksuite.site_url') }}/cookies">cookie policy</a>). We don’t use advertising cookies. We use Google Analytics only if you agree when asked, and you can change your mind at any time. Our web server keeps short-lived logs, including IP addresses, for security. If you send us a message, we use your details only to reply, on the basis of our legitimate interest in answering enquiries.</p>
  <p>Our pages load fonts from Google Fonts, which means your browser connects to Google and shares your IP address with it. Google’s use of that data is covered by Google’s own privacy policy.</p>

  <h2 id="sharing">5. Who we share data with</h2>
  <p>We use a small number of trusted suppliers (sub-processors) to run BookSuite. Each is bound by a contract that protects your data.</p>
  <table>
    <tr><th>Supplier</th><th>What for</th><th>Where</th></tr>
    <tr><td>Amazon Web Services</td><td>Hosting, database, backups, sending email (Amazon SES) and text messages (Amazon SNS)</td><td>London, UK</td></tr>
    <tr><td>Stripe</td><td>Subscription billing, deposits and ticket payments</td><td>EU and USA</td></tr>
    <tr><td>Microsoft</td><td>Our email inbox for support and enquiries (Microsoft 365)</td><td>UK and EU</td></tr>
    <tr><td>Google</td><td>Web fonts</td><td>USA</td></tr>
  </table>
  <p>Text messages are delivered through mobile networks, which see the number and message. We may also share data if the law requires it, to protect our rights or users’ safety, or with a buyer if our business is sold (under the same protections).</p>

  <h2 id="transfers">6. Data outside the UK</h2>
  <p>BookSuite’s data is stored in London. Where a supplier processes data outside the UK (for example Stripe in the USA), the transfer is protected by UK adequacy regulations, the UK International Data Transfer Agreement or the UK Addendum to the EU Standard Contractual Clauses.</p>

  <h2 id="keep">7. How long we keep data</h2>
  <ul>
    <li><b>Booking and guest data</b> is kept for as long as the restaurant keeps its BookSuite account, unless the restaurant deletes it sooner. When an account closes, we keep its data for up to 90 days so it can be exported or restored, then delete it.</li>
    <li><b>Backups</b> are kept for 35 days and then deleted automatically.</li>
    <li><b>Account and billing records</b> are kept for as long as you have an account, and invoices for six years to meet tax law.</li>
    <li><b>Enquiries</b> are kept for up to 24 months.</li>
    <li><b>Bounce and complaint records</b> are kept for as long as we send email, so that we never email those addresses again.</li>
    <li><b>Server logs</b> are kept for up to 30 days.</li>
  </ul>

  <h2 id="security">8. Security</h2>
  <p>All connections use HTTPS. Passwords are stored as one-way hashes. Payment details are handled by Stripe and never stored by us. Backups are encrypted and kept in a separate, private store that our servers can add to but not delete from. Staff access is limited to what each person needs.</p>

  <h2 id="rights">9. Your rights</h2>
  <p>Under UK data protection law you can ask for a copy of your data, ask us to correct or delete it, object to or restrict how it’s used, ask for it in a portable format, and withdraw consent at any time. Diners should usually ask the restaurant, which controls their booking data; we will help. To ask us, email <a href="mailto:{{ $co['privacy_email'] }}">{{ $co['privacy_email'] }}</a>. We reply within one month.</p>
  <p>If you’re unhappy with how your data has been handled, you can complain to the Information Commissioner’s Office at <a href="https://ico.org.uk" target="_blank" rel="noopener">ico.org.uk</a> or on 0303 123 1113. We’d appreciate the chance to put things right first.</p>
  <p>BookSuite is not meant for children. Restaurants should not take bookings from under-16s without a parent or guardian.</p>

  <h2 id="changes">10. Changes and contact</h2>
  <p>We’ll update this policy when our services or the law change, and show the date at the top. If a change matters to you, we’ll tell you by email or in the app. Questions: <a href="mailto:{{ $co['privacy_email'] }}">{{ $co['privacy_email'] }}</a>.</p>
</article>
@endsection
