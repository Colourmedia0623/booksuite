{{-- Checkout: who's booking, express pay, gift voucher, and what happens next. Shared by a room's page and the basket. Needs $r, $express, $payMode, $nonref. --}}
@if ($express)
  <div class="rp-express" data-express hidden>
    <p class="rp-exphead">Express checkout</p>
    <div id="bs-express"></div>
    <p class="rp-or"><span>or</span></p>
  </div>
@endif
<h2 class="rp-num"><i>1.</i> Personal details</h2>
<label class="field"><span>Email</span><input name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></label>
<label class="switch rp-news"><input type="checkbox" name="news" value="1" @checked(old('news'))> Send me offers and news from {{ $r->name }} by email</label>
<div class="grid-2">
  <label class="field"><span>First name</span><input name="first_name" required maxlength="60" autocomplete="given-name" value="{{ old('first_name') }}"></label>
  <label class="field"><span>Last name</span><input name="last_name" maxlength="60" autocomplete="family-name" value="{{ old('last_name') }}"></label>
</div>
<label class="field"><span>Phone</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
<label class="field"><span>Country or region</span><select name="country" autocomplete="country">@foreach (\App\Support\Region::COUNTRIES as $cc => $cd)<option value="{{ $cc }}" @selected(old('country', $r->setting('country') ?: 'GB') === $cc)>{{ $cd['name'] }}</option>@endforeach<option value="ZZ" @selected(old('country') === 'ZZ')>Another country</option></select></label>
<label class="field"><span>Address <small>(optional)</small></span><input name="address" maxlength="300" autocomplete="street-address" value="{{ old('address') }}"></label>
