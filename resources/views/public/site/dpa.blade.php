@extends('layouts.site')
@section('title', 'Data processing agreement · BookSuite')
@section('description', 'How BookSuite processes guest data on behalf of restaurants under UK GDPR Article 28.')
@php $site = config('booksuite.site_url'); @endphp
@section('content')
<div class="page-head x-banner x-banner-plain"><p class="eyebrow">Legal</p><h1>Data processing agreement</h1><p class="meta muted">Last updated 10 December 2026</p></div>
<article class="legal">
  <p>This agreement forms part of our <a href="{{ $site }}/terms">terms of service</a>. It applies whenever BookSuite processes personal data on behalf of a business that uses BookSuite (“you”, the <b>controller</b>). BookSuite (“we”, the <b>processor</b>) is identified below. It is designed to meet Article 28 of the UK GDPR. Words such as “personal data”, “processing” and “personal data breach” have the meanings given in the UK GDPR.</p>
  @include('public.site.partials-who')

  <h2>1. What we process and why</h2>
  <table>
    <tr><th>Subject matter</th><td>Providing BookSuite: taking, managing and reminding guests about bookings, waitlists and events, and keeping guest records.</td></tr>
    <tr><th>Duration</th><td>While you have a BookSuite account, plus the deletion periods in section 8.</td></tr>
    <tr><th>Nature and purpose</th><td>Storing, organising, displaying, sending messages and processing payments on your instructions, through the service.</td></tr>
    <tr><th>People</th><td>Your guests and people who join your waitlist or book your events; your staff who use BookSuite.</td></tr>
    <tr><th>Types of data</th><td>Names, email addresses, phone numbers, booking details, visit history, notes and tags, marketing consent, payment status. Notes may include dietary needs and allergies, which can be health data (special category data).</td></tr>
  </table>

  <h2>2. Your instructions</h2>
  <p>We process personal data only on your documented instructions. These terms, your settings in BookSuite and your use of its features are your instructions. If we’re required by law to process data otherwise, we’ll tell you first unless the law forbids it. We’ll tell you if we think an instruction breaks data protection law.</p>

  <h2>3. Your responsibilities</h2>
  <p>You are responsible for having a lawful basis for the data you collect through BookSuite, for giving guests the privacy information they need, and for only marketing to guests who have agreed.</p>

  <h2>4. Confidentiality and security</h2>
  <p>Everyone at BookSuite who can access personal data is bound by confidentiality. We keep appropriate technical and organisational measures in place, including:</p>
  <ul>
    <li>encryption of all connections (HTTPS) and of backups;</li>
    <li>hosting in a secure UK data centre (Amazon Web Services, London);</li>
    <li>access limited to people who need it, with separate accounts and least-privilege server permissions;</li>
    <li>passwords stored only as one-way hashes; payment card data handled by Stripe, never by us;</li>
    <li>nightly backups kept in a separate private store the application cannot delete from;</li>
    <li>security updates applied promptly and monitoring for errors and failed backups.</li>
  </ul>

  <h2>5. Sub-processors</h2>
  <p>You authorise us to use the sub-processors below. We have a written contract with each that protects personal data to the standard of this agreement, and we remain responsible for them. We’ll give you at least 30 days’ notice by email before adding or replacing one, and you may object on reasonable data protection grounds; if we can’t resolve it, you may cancel and receive a refund of any prepaid fees for the period after the change.</p>
  <table>
    <tr><th>Sub-processor</th><th>Purpose</th><th>Location</th></tr>
    <tr><td>Amazon Web Services</td><td>Hosting, database, backups, email delivery (SES), text messages (SNS)</td><td>London, UK</td></tr>
    <tr><td>Stripe</td><td>Deposit and ticket payments (through your own Stripe account), subscription billing</td><td>EU and USA</td></tr>
    <tr><td>Microsoft</td><td>Support email inbox (when you or a guest emails us)</td><td>UK and EU</td></tr>
  </table>

  <h2>6. International transfers</h2>
  <p>Your data is stored in the UK. We transfer personal data outside the UK only with appropriate safeguards: UK adequacy regulations, the UK International Data Transfer Agreement, or the UK Addendum to the EU Standard Contractual Clauses.</p>

  <h2>7. Helping you</h2>
  <ul>
    <li><b>Guests’ rights:</b> BookSuite lets you view, correct, export and delete guest data. If a guest contacts us directly, we’ll pass the request to you without delay and help you answer it.</li>
    <li><b>Breaches:</b> we’ll tell you without undue delay, and in any case within 48 hours, after becoming aware of a personal data breach affecting your data, with the information you need to meet your own obligations.</li>
    <li><b>Assessments:</b> we’ll give reasonable help with data protection impact assessments and consultations with the Information Commissioner’s Office.</li>
  </ul>

  <h2>8. Deleting or returning data</h2>
  <p>When your account ends you can ask for a copy of your data within 90 days. We then delete it, except where the law requires us to keep it. Data in backups is deleted automatically within 35 days after that.</p>

  <h2>9. Audits</h2>
  <p>We’ll make available the information you reasonably need to show that this agreement is being met, and answer reasonable written questions. Where that isn’t enough, you or an independent auditor bound by confidentiality may carry out an audit no more than once a year, with at least 30 days’ notice, during working hours and at your cost.</p>

  <h2>10. General</h2>
  <p>The limits of liability in our terms of service apply to this agreement. If this agreement conflicts with the terms of service on data protection, this agreement wins. It is governed by the law of England and Wales.</p>
</article>
@endsection
