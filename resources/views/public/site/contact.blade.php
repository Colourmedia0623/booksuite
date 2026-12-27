@extends('layouts.site')
@section('title', __('Contact · BookSuite'))
@section('description', 'Get in touch with BookSuite for a demo, sales questions or support.')
@section('content')
<div class="page-head x-banner" style="{{ \App\Support\SiteImages::banner('banner-contact', 'home-collage-1') }}">
  <p class="eyebrow">{{ __('Contact') }}</p>
  <h1>{{ __('Talk to us') }}</h1>
  <p class="sub">{{ __('Run a restaurant, café, pub, shop, hotel, holiday let, spa, golf club or venue? Want a walk-through, have a question about pricing, or need a hand? Send a message and we’ll reply within one working day.') }}</p>
</div>
<section class="section" style="padding-top:20px">
  <div class="grid-2" style="gap:30px;align-items:start">
    <form class="card" method="post" action="{{ config('booksuite.site_url') }}/contact">@csrf
      @if (session('ok'))<div class="notice notice-ok">{{ session('ok') }}</div>@endif
      @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
      <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
      <div class="grid-2">
        <label class="field"><span>{{ __('Your name') }}</span><input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"></label>
        <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email"></label>
        <label class="field"><span>{{ __('Your business') }} <small>{{ __('(optional)') }}</small></span><input name="restaurant" value="{{ old('restaurant') }}" maxlength="160" placeholder="{{ __('e.g. a café, hotel, deli or venue') }}"></label>
        <label class="field"><span>{{ __('Phone') }} <small>{{ __('(optional)') }}</small></span><input name="phone" type="tel" value="{{ old('phone') }}" maxlength="40" autocomplete="tel"></label>
      </div>
      <label class="field"><span>{{ __('What’s it about?') }}</span><select name="topic">
        @foreach (['demo' => 'I’d like a demo', 'sales' => 'Pricing or plans', 'setup' => 'Pro setup: setting it up for me', 'switching' => 'Moving from another system', 'support' => 'Help with my account', 'partnership' => 'Partnerships', 'other' => 'Something else'] as $k => $v)<option value="{{ $k }}" @selected(old('topic') === $k)>{{ $v }}</option>@endforeach
      </select></label>
      <label class="field"><span>{{ __('Message') }}</span><textarea name="message" rows="6" required maxlength="4000">{{ old('message') }}</textarea></label>
      <button class="btn btn-grad btn-lg">{{ __('Send message') }}</button>
      <p class="muted" style="font-size:13px;margin-top:12px">{{ __('We use your details only to reply. See our') }} <a href="{{ config('booksuite.site_url') }}/privacy">{{ __('privacy policy') }}</a>.</p>
    </form>
    <div>
      @if (! empty($co['phone']))<div class="card"><h2>{{ __('Phone') }}</h2><p style="font-size:20px;font-weight:700;margin:0 0 6px"><a href="tel:+44{{ ltrim(preg_replace('/\D/', '', $co['phone']), '0') }}">{{ $co['phone'] }}</a></p><p class="muted" style="margin:0">{{ \App\Support\SupportArticles::HOURS['standard'] }}.</p></div>@endif
      <div class="card"><h2>{{ __('Email') }}</h2><p><a href="mailto:{{ $co['email'] }}">{{ $co['email'] }}</a></p><p class="muted">{{ __('For help with an account, email from the address you log in with.') }}</p></div>
      <div class="card"><h2>{{ __('Already a customer?') }}</h2><p class="muted">{{ __('Log in to check your settings, or browse') }} <a href="{{ config('booksuite.site_url') }}/help">{{ __('Help and FAQs') }}</a>.</p><a class="btn btn-ghost" href="{{ config('booksuite.app_url') }}/login">{{ __('Log in') }}</a></div>
      <div class="card"><h2>{{ __('Booked or ordered with a business?') }}</h2><p class="muted" style="margin:0">{{ __('To change or cancel a table, room, treatment, tee time, event ticket or order, use the link in your confirmation email, or contact the business directly. BookSuite runs their booking system but can’t change bookings or orders on their behalf.') }}</p></div>
    </div>
  </div>
</section>
@endsection
