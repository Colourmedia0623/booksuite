{{-- Checking out several rooms at once on the website's own page: the rooms in the booking, then the guest's details. --}}
@php
  $rcBasket = collect((array) session('stay_basket.' . $r->id, []))->map(function ($b) use ($r) {
      $t = $r->stayTypes()->find((int) ($b['type_id'] ?? 0));
      try { $a = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', (string) ($b['arrival'] ?? '')); } catch (\Throwable) { $a = null; }
      return $t && $a ? $t->name . ' · ' . $a->translatedFormat('D j M') . ' · ' . ((int) $b['nights'] === 1 ? __('1 night') : __(':v1 nights', ['v1' => (int) $b['nights']])) : null;
  })->filter()->values();
  $rcBack = $bookingUrl('stay') ?? '#';
  $rcFake = $demo || $preview;
@endphp
@if ($rcBasket->isEmpty())
  <p class="mform-ok">{{ __('Nothing in your booking yet.') }} <a href="{{ $rcBack }}">{{ __('Choose a room') }}</a></p>
@else
<div class="nstep">
  <div class="nstep-sum"><div><span class="nb-lbl">{{ __('Your rooms') }}</span>@foreach ($rcBasket as $line)<p style="margin:2px 0"><b>{{ $line }}</b></p>@endforeach</div><a class="btn line" href="{{ $rcBack }}">{{ __('Add or change') }}</a></div>
  <form class="mform" method="post" action="{{ $rcFake ? '#' : \App\Support\SiteBuilder::pageUrl($r, $page['slug'], $onHost) }}" @if ($rcFake) onsubmit="event.preventDefault();this.querySelector('.mform-demo').hidden=false" @endif>
    @unless ($rcFake)@csrf @endunless
    <input type="hidden" name="checkout_basket" value="1">
    @if ($errors->any())<p class="mform-err" role="alert">{{ $errors->first() }}</p>@endif
    <div class="mform-row">
      <label><span>{{ __('First name') }}</span><input name="first_name" required maxlength="60" autocomplete="given-name" value="{{ old('first_name') }}"></label>
      <label><span>{{ __('Last name') }}</span><input name="last_name" required maxlength="60" autocomplete="family-name" value="{{ old('last_name') }}"></label>
    </div>
    <div class="mform-row">
      <label><span>{{ __('Email') }}</span><input name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></label>
      <label><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
    </div>
    <label class="mform-check"><input type="checkbox" name="news" value="1" @checked(old('news'))> <span>{{ __('Send me news and offers by email. I can unsubscribe at any time.') }}</span></label>
    <label class="mform-check"><input type="checkbox" name="terms" value="1" required> <span>{{ __('I agree to the booking terms.') }}@if ($r->termsUrl()) <a href="{{ $r->termsUrl() }}" target="_blank" rel="noopener">{{ __('Read them') }}</a>@endif</span></label>
    <p class="nstep-small">{{ __('If there’s anything to pay now, you’ll pay securely on the next page.') }}</p>
    <button class="btn" type="submit">{{ __('Book these rooms') }}</button>
    @if ($rcFake)<p class="mform-demo" hidden>{{ __('This is a demo, so nothing was booked.') }}</p>@endif
  </form>
</div>
@endif
@include('site.partials.nstep')
