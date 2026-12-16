@extends('layouts.site')
@section('title', 'Contact · BookSuite')
@section('description', 'Get in touch with BookSuite for a demo, sales questions or support.')
@section('content')
<div class="page-head x-banner" style="{{ \App\Support\SiteImages::banner('banner-contact', 'home-collage-1') }}">
  <p class="eyebrow">Contact</p>
  <h1>Talk to us</h1>
  <p class="sub">Want a walk-through, have a question about pricing, or need a hand? Send a message and we’ll reply within one working day.</p>
</div>
<section class="section" style="padding-top:20px">
  <div class="grid-2" style="gap:30px;align-items:start">
    <form class="card" method="post" action="{{ config('booksuite.site_url') }}/contact">@csrf
      @if (session('ok'))<div class="notice notice-ok">{{ session('ok') }}</div>@endif
      @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
      <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
      <div class="grid-2">
        <label class="field"><span>Your name</span><input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"></label>
        <label class="field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email"></label>
        <label class="field"><span>Restaurant <small>(optional)</small></span><input name="restaurant" value="{{ old('restaurant') }}" maxlength="160"></label>
        <label class="field"><span>Phone <small>(optional)</small></span><input name="phone" type="tel" value="{{ old('phone') }}" maxlength="40" autocomplete="tel"></label>
      </div>
      <label class="field"><span>What’s it about?</span><select name="topic">
        @foreach (['demo' => 'I’d like a demo', 'sales' => 'Pricing or plans', 'support' => 'Help with my account', 'partnership' => 'Partnerships', 'other' => 'Something else'] as $k => $v)<option value="{{ $k }}" @selected(old('topic') === $k)>{{ $v }}</option>@endforeach
      </select></label>
      <label class="field"><span>Message</span><textarea name="message" rows="6" required maxlength="4000">{{ old('message') }}</textarea></label>
      <button class="btn btn-grad btn-lg">Send message</button>
      <p class="muted" style="font-size:13px;margin-top:12px">We use your details only to reply. See our <a href="{{ config('booksuite.site_url') }}/privacy">privacy policy</a>.</p>
    </form>
    <div>
      @if (! empty($co['phone']))<div class="card"><h2>Phone</h2><p style="font-size:20px;font-weight:700;margin:0 0 6px"><a href="tel:+44{{ ltrim(preg_replace('/\D/', '', $co['phone']), '0') }}">{{ $co['phone'] }}</a></p><p class="muted" style="margin:0">{{ \App\Support\SupportArticles::HOURS['standard'] }}.</p></div>@endif
      <div class="card"><h2>Email</h2><p><a href="mailto:{{ $co['email'] }}">{{ $co['email'] }}</a></p><p class="muted">For help with an account, email from the address you log in with.</p></div>
      <div class="card"><h2>Already a customer?</h2><p class="muted">Log in to check your settings, or browse <a href="{{ config('booksuite.site_url') }}/help">Help and FAQs</a>.</p><a class="btn btn-ghost" href="{{ config('booksuite.app_url') }}/login">Log in</a></div>
      <div class="card"><h2>Booked a table?</h2><p class="muted" style="margin:0">To change or cancel a booking, use the link in your confirmation email, or contact the restaurant directly. BookSuite can’t change bookings on a restaurant’s behalf.</p></div>
    </div>
  </div>
</section>
@endsection
