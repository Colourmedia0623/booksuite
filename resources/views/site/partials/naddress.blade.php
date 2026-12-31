{{--
  The payer's full address: street, town and postcode, all required when there's something to pay.
  $baStyle: 'site' (website forms, .mform-row) or 'public' (booking pages, label.field). $baPre: values to start with (a signed-in guest's).
--}}
@php
  $baPre = $baPre ?? [];
  // A signed-in guest's own address, to save typing it again.
  if (! $baPre) {
      try { $baG = app(\App\Http\Controllers\Public\AccountController::class)->current(request(), $r); } catch (\Throwable $e) { $baG = null; }
      if ($baG) { $baPre = ['address' => $baG->address, 'town' => $baG->town, 'postcode' => $baG->postcode]; }
  }
  $baReq = $baReq ?? true;
  $baPc = \App\Support\Region::of($r)['postcode'];
  $baV = fn ($k) => old($k, $baPre[$k] ?? '');
@endphp
@if (($baStyle ?? 'site') === 'public')
  <label class="field"><span>{{ __('Address') }}</span><input name="address" maxlength="200" autocomplete="street-address" placeholder="{{ __('House number or name, and street') }}" value="{{ $baV('address') }}" @if ($baReq) required @endif></label>
  <div class="grid-2">
    <label class="field"><span>{{ __('Town or city') }}</span><input name="town" maxlength="80" autocomplete="address-level2" value="{{ $baV('town') }}" @if ($baReq) required @endif></label>
    <label class="field"><span>{{ __($baPc) }}</span><input name="postcode" maxlength="12" autocomplete="postal-code" value="{{ $baV('postcode') }}" @if ($baReq) required @endif></label>
  </div>
@else
  <label><span>{{ __('Address') }}</span><input name="address" maxlength="200" autocomplete="street-address" placeholder="{{ __('House number or name, and street') }}" value="{{ $baV('address') }}" @if ($baReq) required @endif></label>
  <div class="mform-row">
    <label><span>{{ __('Town or city') }}</span><input name="town" maxlength="80" autocomplete="address-level2" value="{{ $baV('town') }}" @if ($baReq) required @endif></label>
    <label><span>{{ __($baPc) }}</span><input name="postcode" maxlength="12" autocomplete="postal-code" value="{{ $baV('postcode') }}" @if ($baReq) required @endif></label>
  </div>
@endif
