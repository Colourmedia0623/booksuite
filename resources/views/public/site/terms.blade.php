@extends('layouts.site')
@section('title', 'Terms of service · BookSuite')
@section('description', 'The terms that apply when a business uses BookSuite.')
@php $site = config('booksuite.site_url'); @endphp
@section('content')
<div class="page-head x-banner x-banner-plain"><p class="eyebrow">Legal</p><h1>Terms of service</h1><p class="meta muted">Last updated 26 December 2026</p></div>
<article class="legal">
  <p>These terms are an agreement between us and the business that signs up for BookSuite (“you”). BookSuite is for businesses, not consumers. By creating an account or using BookSuite, you agree to these terms on behalf of your business, and you confirm you have authority to do so.</p>
  <nav class="toc" aria-label="Contents">
    <a href="#t1">1. Who we are</a><a href="#t2">2. The service</a><a href="#t3">3. Your account</a><a href="#t4">4. Free trial</a><a href="#t5">5. Plans and payment</a><a href="#t6">6. Cancelling</a><a href="#t7">7. Taking payments</a><a href="#t8">8. Your responsibilities</a><a href="#t9">9. Acceptable use</a><a href="#t10">10. Your data</a><a href="#t11">11. Our software</a><a href="#t12">12. Availability and support</a><a href="#t13">13. Suspension and ending</a><a href="#t14">14. Liability</a><a href="#t15">15. Changes to these terms</a><a href="#t16">16. General</a>
  </nav>

  <h2 id="t1">1. Who we are</h2>
  @include('public.site.partials-who')

  <h2 id="t2">2. The service</h2>
  <p>BookSuite is online software for hospitality businesses to take and manage bookings, orders and payments: tables, rooms and holiday lets, takeaway, collection and delivery orders, an online shop, spa, golf, courts and other leisure bookings, events and tickets, conferences and weddings, gift vouchers, memberships and loyalty, a till, stock, staff rotas and tips, guest records, marketing, reports and related tools, with booking pages for your guests (the “service”). The service is split into modules. The features and modules you can use depend on your plan and the add-ons you choose, as described on our <a href="{{ $site }}/pricing">pricing page</a>.</p>
  <p>BookSuite works in an up-to-date web browser on any tablet, Mac or PC, so you don’t need special hardware or software to install. You need a working internet connection, and you’re responsible for your own devices and connection.</p>

  <h2 id="t3">3. Your account</h2>
  <ul>
    <li>You must give accurate details and keep them up to date.</li>
    <li>You’re responsible for everyone you give a login to and for keeping passwords safe. Tell us straight away if you think an account has been misused.</li>
    <li>Each person should have their own login. Owners and managers decide what their staff can do.</li>
  </ul>

  <h2 id="t4">4. Free trial</h2>
  <p>New venues get a free trial of {{ config('booksuite.trial_days') }} days with all features. No payment details are needed. When the trial ends, your account is paused until you choose a plan; your data is kept so you can carry on where you left off.</p>

  <h2 id="t5">5. Plans and payment</h2>
  <ul>
    <li>Plans are paid monthly or yearly in advance, by card, through our payment provider Stripe. Prices are shown on our pricing page and exclude VAT, which is added where it applies.</li>
    <li>Your plan renews automatically at the end of each period until you cancel.</li>
    <li>Some modules are add-ons charged on top of your plan, monthly or yearly with your plan; the Pro plan includes every module. On Pro, each extra venue in your group is charged per venue. Adding or removing a module or venue changes your next bill, with any part-period charged or credited by our payment provider.</li>
    <li>If you choose our Pro setup, the one-off setup fee is charged with your first payment and isn’t refundable once the setup work has started.</li>
    <li>There are no fees per booking, order or guest.</li>
    <li>If a payment fails, we’ll let you know and try again. If it still can’t be taken, we may pause your account until it’s paid.</li>
    <li>We may change our prices. We’ll give you at least 30 days’ notice by email, and the new price applies from your next renewal after that notice.</li>
    <li>Free access given as part of another product (for example a Green Dining Guide listing) lasts while that arrangement continues, on the plan stated at the time.</li>
  </ul>

  <h2 id="t6">6. Cancelling</h2>
  <p>You can cancel at any time from Plan &amp; billing. Your plan stays active until the end of the period you’ve paid for, then stops renewing. We don’t refund part-periods, except where the law requires it or we have broken these terms.</p>

  <h2 id="t7">7. Taking payments</h2>
  <ul>
    <li>To take payments from your customers (for example deposits, tickets, orders, shop sales, room and holiday let payments, treatments and tee times, gift vouchers, memberships, event and function payments, and card payments on the till), you connect your own Stripe account. Payments go from your customer to you through Stripe. You agree to Stripe’s terms, including the <a href="https://stripe.com/gb/legal/connect-account" target="_blank" rel="noopener">Stripe Connected Account Agreement</a>.</li>
    <li>You are the seller. You set your prices, deposits and cancellation and refund policies, and you are responsible for them, for VAT, for delivering what you sell, and for any disputes with your customers. Where you choose automatic refunds, BookSuite makes them according to your settings.</li>
    <li>We don’t hold your money and we take no commission on your customers’ payments. Stripe charges its own fees.</li>
  </ul>

  <h2 id="t8">8. Your responsibilities</h2>
  <ul>
    <li>Show customers your terms, including any deposit, cancellation, refund and delivery policy, and honour the bookings and orders you accept.</li>
    <li>Make sure what you sell and how you describe it (prices, photos, ingredients, allergens, room and facility details) is accurate and lawful, including any rules on selling alcohol or other age-restricted products, and on delivering and posting goods.</li>
    <li>Use guest data lawfully. You are the controller of your guests’ personal data, and our <a href="{{ $site }}/dpa">data processing agreement</a> forms part of these terms.</li>
    <li>Only send marketing to guests who have agreed to receive it.</li>
    <li>Keep information about allergies, dietary and medical needs accurate and act on it responsibly. BookSuite records what customers tell you; it doesn’t give food safety, health or medical advice.</li>
    <li>If you switch on the chat assistant, it answers your customers from the details you give BookSuite. Keep those details up to date, and check the conversations it passes to you.</li>
    <li>Handle tips and service charge fairly and lawfully. BookSuite helps you record and share them; you decide how they’re shared and you pay them to your team.</li>
  </ul>

  <h2 id="t9">9. Acceptable use</h2>
  <p>You must not: use BookSuite for anything unlawful or misleading; send spam or messages guests didn’t ask for; try to break, overload or get round the security of the service; access other customers’ data; copy, resell or build a competing product from the service; or upload anything harmful or that you don’t have the right to use. Text messages are for messages about bookings and orders only.</p>

  <h2 id="t10">10. Your data</h2>
  <p>Your data stays yours. You give us permission to store and use it only to provide and improve the service, as set out in our <a href="{{ $site }}/privacy">privacy policy</a> and <a href="{{ $site }}/dpa">data processing agreement</a>. You can export your guest list on plans that include export, and ask us for a copy of your data at any time. We may use anonymous, aggregated statistics that don’t identify you or your guests.</p>

  <h2 id="t11">11. Our software</h2>
  <p>We own BookSuite and everything in it, apart from your data. While you have an account, we give you a non-exclusive right to use the service for your own business. Ideas and feedback you send us may be used freely to improve BookSuite.</p>

  <h2 id="t12">12. Availability and support</h2>
  <p>We work hard to keep BookSuite running and secure, and to fix problems quickly, but we can’t promise it will always be available or free of errors. We may need to take it offline for maintenance, ideally at quiet times and with notice. We back up data every night. Support is by email on working days. We may improve, change or remove features; if we remove something important to your plan, we’ll tell you first.</p>

  <h2 id="t13">13. Suspension and ending</h2>
  <ul>
    <li>We may suspend or close an account that seriously or repeatedly breaks these terms, puts the service or others at risk, or isn’t paid. Where we reasonably can, we’ll warn you first and give you a chance to fix it.</li>
    <li>When your account ends, you can ask for a copy of your data within 90 days. After that we delete it, apart from records we must keep by law. Backups expire within a further 35 days.</li>
  </ul>

  <h2 id="t14">14. Liability</h2>
  <ul>
    <li>Nothing in these terms limits liability for death or personal injury caused by negligence, for fraud, or for anything else that can’t legally be limited.</li>
    <li>We are not liable for loss of profits, revenue, business, goodwill or data, or for any indirect or consequential loss.</li>
    <li>Our total liability to you in any 12-month period is limited to the fees you paid us in that period.</li>
    <li>We are not responsible for guests who don’t turn up, for disputes between you and your guests, or for services run by others (such as Stripe, mobile networks or email providers).</li>
    <li>You are responsible for claims that arise from your unlawful use of BookSuite or of guest data.</li>
  </ul>

  <h2 id="t15">15. Changes to these terms</h2>
  <p>We may update these terms. We’ll give you at least 30 days’ notice by email of any change that matters, unless it’s needed sooner for legal or security reasons. If you don’t agree, you can cancel before the change takes effect.</p>

  <h2 id="t16">16. General</h2>
  <p>These terms, with the documents they refer to, are the whole agreement between us about BookSuite. We may send notices by email to your account’s address; you can email us at <a href="mailto:{{ $co['email'] }}">{{ $co['email'] }}</a>. You may not transfer your account without our agreement; we may transfer ours to a business that takes over BookSuite. If part of these terms can’t be enforced, the rest still applies. Not enforcing a right straight away doesn’t mean we give it up. These terms are governed by the law of England and Wales, and the courts of England and Wales have exclusive jurisdiction.</p>
</article>
@endsection
