{{-- Checkout: who's booking, express pay, gift voucher, and what happens next. Shared by a room's page and the basket. Needs $r, $express, $payMode, $nonref. --}}
@if ($express)
  <div class="rp-express" data-express hidden>
    <p class="rp-exphead">{{ __('Express checkout') }}</p>
    <div id="bs-express"></div>
    <p class="rp-or"><span>{{ __('or') }}</span></p>
  </div>
@endif
@php [$pfSpa, $pfSpaDue] = app(\App\Http\Controllers\Public\LeisureController::class)->basketPayNow($r); @endphp
@if ($pfSpa)
  <div class="notice notice-info">
    <b>{{ __('Also booked with your stay') }}</b>
    @foreach ($pfSpa as $it)<br>{{ $it['service']->name }} · {{ $it['at']->translatedFormat('D j M') }} {{ $it['at']->format('H:i') }} · {{ \App\Models\Booking::money((int) $it['price']) }}@endforeach
    @if ($pfSpaDue)<br><small>{{ __(':v1 for treatments is included in your payment.', ['v1' => \App\Models\Booking::money($pfSpaDue)]) }}</small>@endif
  </div>
@endif
<h2 class="rp-num"><i>1.</i> {{ __('Personal details') }}</h2>
<label class="field"><span>{{ __('Email') }}</span><input name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></label>
<label class="switch rp-news"><input type="checkbox" name="news" value="1" @checked(old('news'))> {{ __('Send me offers and news from :v1 by email', ['v1' => ($r->name)]) }}</label>
<div class="grid-2">
  <label class="field"><span>{{ __('First name') }}</span><input name="first_name" required maxlength="60" autocomplete="given-name" value="{{ old('first_name') }}"></label>
  <label class="field"><span>{{ __('Last name') }}</span><input name="last_name" maxlength="60" autocomplete="family-name" value="{{ old('last_name') }}"></label>
</div>
<label class="field"><span>{{ __('Phone') }}</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
<label class="field"><span>{{ __('Country or region') }}</span><select name="country" autocomplete="country">@foreach (\App\Support\Region::COUNTRIES as $cc => $cd)<option value="{{ $cc }}" @selected(old('country', $r->setting('country') ?: 'GB') === $cc)>{{ $cd['name'] }}</option>@endforeach<option value="ZZ" @selected(old('country') === 'ZZ')>{{ __('Another country') }}</option></select></label>
@include('site.partials.naddress', ['baStyle' => 'public'])
