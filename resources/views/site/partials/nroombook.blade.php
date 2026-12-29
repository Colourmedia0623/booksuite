{{--
  Booking a room on the website's own page: the room and dates chosen on the rooms page, then the guest's details.
  BookSuite makes the booking (and takes any payment on the secure payment page), through this page's address.
--}}
@php
  $rbType = $r->stayTypes()->where('active', true)->find((int) request('type'));
  $rbArr = null;
  try { $rbArr = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', (string) request('arrival'), 'UTC'); } catch (\Throwable) { $rbArr = null; }
  $rbNights = max(1, min(30, (int) request('nights', 2)));
  $rbAdults = max(1, min(10, (int) request('adults', 2)));
  $rbKids = max(0, min(8, (int) request('children', 0)));
  $rbQuote = $rbType && $rbArr ? app(\App\Services\StayEngine::class)->quote($rbType, $rbArr, $rbArr->addDays($rbNights), $rbAdults, $rbKids) : null;
  $rbBack = ($bookingUrl('stay') ?? '#') . ($rbArr ? '?' . http_build_query(['arrival' => $rbArr->format('Y-m-d'), 'nights' => $rbNights, 'adults' => $rbAdults, 'children' => $rbKids]) : '');
  $rbFake = $demo || $preview;
  $rbPic = $rbType ? collect((array) $rbType->photos)->first() : null;
@endphp
@if (! $rbType || ! $rbArr)
  <p class="mform-ok">{{ __('Choose your dates and a room first.') }} <a href="{{ $rbBack }}">{{ __('See the rooms') }}</a></p>
@else
<div class="nstep">
  <div class="nstep-sum rb-sum">
    @if ($rbPic)<img src="{{ \App\Support\SiteBuilder::photoUrl($rbPic) }}" alt="">@endif
    <div><span class="nb-lbl">{{ __('Your stay') }}</span>
      <b>{{ $rbType->name }}</b>
      <p class="nstep-small">{{ $rbArr->translatedFormat('D j M') }} – {{ $rbArr->addDays($rbNights)->translatedFormat('D j M Y') }} · {{ $rbNights === 1 ? __('1 night') : __(':v1 nights', ['v1' => $rbNights]) }} · {{ $rbAdults + $rbKids }} {{ ($rbAdults + $rbKids) === 1 ? __('guest') : __('guests') }}@if ($rbQuote && empty($rbQuote['problem'])) · <b>{{ \App\Models\Booking::money((int) $rbQuote['total']) }}</b>@endif</p>
      @if ($rbQuote && ! empty($rbQuote['problem']))<p class="mform-err" style="margin-top:8px">{{ $rbQuote['problem'] }}</p>@endif
    </div>
    <a class="btn line" href="{{ $rbBack }}">{{ __('Change') }}</a>
  </div>
  <form class="mform" method="post" action="{{ $rbFake ? '#' : \App\Support\SiteBuilder::pageUrl($r, $page['slug'], $onHost) }}" @if ($rbFake) onsubmit="event.preventDefault();this.querySelector('.mform-demo').hidden=false" @endif>
    @unless ($rbFake)@csrf @endunless
    <input type="hidden" name="type" value="{{ $rbType->id }}"><input type="hidden" name="arrival" value="{{ $rbArr->format('Y-m-d') }}"><input type="hidden" name="nights" value="{{ $rbNights }}"><input type="hidden" name="adults" value="{{ $rbAdults }}"><input type="hidden" name="children" value="{{ $rbKids }}">
    @if ($errors->any())<p class="mform-err" role="alert">{{ $errors->first() }}</p>@endif
    <div class="mform-row">
      <label><span>{{ __('First name') }}</span><input name="first_name" required maxlength="60" autocomplete="given-name" value="{{ old('first_name') }}"></label>
      <label><span>{{ __('Last name') }}</span><input name="last_name" required maxlength="60" autocomplete="family-name" value="{{ old('last_name') }}"></label>
    </div>
    <div class="mform-row">
      <label><span>{{ __('Email') }}</span><input name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></label>
      <label><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
    </div>
    <label><span>{{ __('Arriving around (optional)') }}</span><input name="eta" maxlength="20" placeholder="{{ __('e.g. 4pm') }}" value="{{ old('eta') }}"></label>
    <label><span>{{ __('Anything we should know? (optional)') }}</span><textarea name="requests" rows="3" maxlength="1000">{{ old('requests') }}</textarea></label>
    <label class="mform-check"><input type="checkbox" name="news" value="1" @checked(old('news'))> <span>{{ __('Send me news and offers by email. I can unsubscribe at any time.') }}</span></label>
    <label class="mform-check"><input type="checkbox" name="terms" value="1" required> <span>{{ __('I agree to the booking terms.') }}@if ($r->termsUrl()) <a href="{{ $r->termsUrl() }}" target="_blank" rel="noopener">{{ __('Read them') }}</a>@endif</span></label>
    <p class="nstep-small">{{ __('If there’s anything to pay now, you’ll pay securely on the next page.') }}</p>
    <button class="btn" type="submit" @disabled($rbQuote && ! empty($rbQuote['problem']))>{{ __('Book this room') }}</button>
    @if ($rbFake)<p class="mform-demo" hidden>{{ __('This is a demo, so no room was booked.') }}</p>@endif
  </form>
</div>
<style>.rb-sum { justify-content: flex-start; } .rb-sum img { width: 120px; height: 90px; object-fit: cover; border-radius: min(var(--r), 10px); } .rb-sum > div { flex: 1; } .rb-sum p { margin: 4px 0 0; }</style>
@endif
@include('site.partials.nstep')
