{{--
  The second step of booking a table, on the website's own page: who's coming, then confirm (or pay the deposit).
  The booking is made by BookSuite, through this page's address, exactly as on the booking page.
--}}
@php
  $bdParty = max(1, (int) request('party'));
  $bdDate = (string) request('date');
  $bdTime = (string) request('time');
  $bdWhen = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d H:i', $bdDate . ' ' . $bdTime);
  $bdDeposit = (new \App\Services\Availability($r))->depositFor($bdParty);
  $bdPolicy = trim((string) $r->setting('policy'));
  $bdAgree = $bdPolicy !== '' && $r->setting('policy_agree') !== 'never' && ($r->setting('policy_agree') !== 'deposit' || $bdDeposit);
  $bdBack = ($bookingUrl('book') ?? '#') . '?party=' . $bdParty . '&date=' . $bdDate;
@endphp
<div class="nstep" data-nbookdetails data-fake="{{ ($demo || $preview) ? 1 : 0 }}" data-post="{{ $demo || $preview ? '' : \App\Support\SiteBuilder::pageUrl($r, $page['slug'], $onHost) }}">
  <div class="nstep-sum">
    <div><span class="nb-lbl">{{ __('Your table') }}</span>
      <b>{{ $bdParty === 1 ? __('1 person') : __(':v1 people', ['v1' => $bdParty]) }} · {{ $bdWhen?->translatedFormat('l j F') }} · {{ $bdWhen?->format(app()->getLocale() === 'en' ? 'g:ia' : 'H:i') }}</b></div>
    <a class="btn line" href="{{ $bdBack }}">{{ __('Change') }}</a>
  </div>
  <form class="mform" data-bdform>
    <input type="hidden" name="party" value="{{ $bdParty }}"><input type="hidden" name="date" value="{{ $bdDate }}"><input type="hidden" name="time" value="{{ $bdTime }}">
    <div class="mform-row">
      <label><span>{{ __('Your name') }}</span><input name="name" required maxlength="120" autocomplete="name"></label>
      <label><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel"></label>
    </div>
    <label><span>{{ __('Email') }}</span><input name="email" type="email" required maxlength="190" autocomplete="email"></label>
    <label><span>{{ __('Anything we should know? (allergies, dietary needs, occasion, high chair)') }}</span><textarea name="notes" rows="3" maxlength="1000"></textarea></label>
    @if ($r->setting('ask_marketing'))<label class="mform-check"><input type="checkbox" name="marketing" value="1"> <span>{{ $r->marketingWording() }}</span></label>@endif
    @if ($bdDeposit && $r->takesOrderPayments())@include('site.partials.naddress', ['baStyle' => 'site'])@endif
    @if ($bdDeposit)<p class="mform-ok">{{ __('A deposit of :v1 secures this table. You’ll pay securely on the next page.', ['v1' => \App\Models\Booking::money($bdDeposit)]) }}</p>@endif
    @if ($bdPolicy !== '')<p class="nstep-small">{{ $bdPolicy }}@if ($r->termsUrl()) <a href="{{ $r->termsUrl() }}" target="_blank" rel="noopener">{{ __('Full booking terms') }}</a>@endif</p>@endif
    @if ($bdAgree)<label class="mform-check"><input type="checkbox" name="agree" value="1" required> <span>{{ __('I agree to the booking policy above') }}</span></label>@endif
    <label class="hp" aria-hidden="true">{{ __('Website') }}<input name="website" tabindex="-1" autocomplete="off"></label>
    <p class="mform-err" data-err role="alert" hidden></p>
    <button class="btn" type="submit" data-go>{{ $bdDeposit ? __('Continue to deposit') : __('Confirm booking') }}</button>
    @if ($demo || $preview)<p class="mform-demo" data-demo hidden>{{ __('This is a demo, so no booking was made.') }}</p>@endif
  </form>
  <div class="nstep-done" data-done hidden><h3 data-dtitle></h3><p data-dmsg></p><a class="btn line" data-dmanage href="#">{{ __('See or change your booking') }}</a></div>
</div>
@include('site.partials.nstep')
