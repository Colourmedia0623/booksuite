@extends('layouts.app')
@section('title', __('Settings'))
@section('heading', __('Settings'))
@section('content')
@php $r = $restaurant; @endphp
<div class="settings">
  @include('app.settings.nav')
  <form method="post" action="{{ route('app.settings', $r) }}">@csrf
    <div class="card" style="background:{{ $r->online_enabled ? 'var(--teal-soft)' : '#fff' }}">
      <label class="switch"><input type="hidden" name="online_enabled" value="0"><input type="checkbox" name="online_enabled" value="1" @checked($r->online_enabled)> {{ __('Take bookings online') }}</label>
      <p class="muted" style="margin:8px 0 0">{{ __('Your booking page:') }} <a href="{{ $r->publicUrl() }}" target="_blank" rel="noopener">{{ $r->publicUrl() }}</a></p>
    </div>
    <div class="card">
      <h2>{{ __('Your restaurant') }}</h2>
      <label class="field"><span>{{ __('Name') }}</span><input name="name" value="{{ old('name', $r->name) }}" required></label>
      <div class="grid-2">
        <label class="field"><span>{{ __('Email for bookings') }}</span><input type="email" name="email" value="{{ old('email', $r->email) }}"><small class="hint">{{ __('Guests’ replies go here.') }}</small></label>
        <label class="field"><span>{{ __('Phone') }}</span><input name="phone" value="{{ old('phone', $r->phone) }}"></label>
      </div>
      <label class="field"><span>{{ __('Address') }}</span><input name="address" value="{{ old('address', $r->address) }}"></label>
      <div class="grid-3">
        <label class="field"><span>{{ __('Town') }}</span><input name="town" value="{{ old('town', $r->town) }}"></label>
        <label class="field"><span>{{ \App\Support\Region::of($r)['postcode'] }}</span><input name="postcode" value="{{ old('postcode', $r->postcode) }}"></label>
        <label class="field"><span>{{ __('Website') }}</span><input type="url" name="website" value="{{ old('website', $r->website) }}" placeholder="{{ __('https://') }}"></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>{{ __('Brand colour') }}</span><span class="row"><input type="color" name="brand_colour" value="{{ $r->brand_colour }}" style="width:56px;height:44px;border:0;background:none;padding:0"> <small class="muted">{{ __('Used on your booking page and widget') }}</small></span></label>
        <label class="field"><span>{{ __('Time zone') }}</span><select name="timezone" data-tz>@foreach (collect(\App\Support\Region::COUNTRIES)->pluck('tz')->merge(['Europe/Berlin', 'Europe/Vienna', 'Europe/Zurich', 'Europe/Copenhagen', 'Europe/Stockholm', 'Europe/Oslo', 'Europe/Warsaw', 'Europe/Athens', 'America/Chicago', 'America/Denver', 'America/Los_Angeles', 'America/Vancouver', 'Australia/Melbourne', 'Australia/Brisbane', 'Australia/Perth', 'Atlantic/Canary'])->push($r->timezone)->unique()->sort()->values() as $tz)<option @selected($r->timezone === $tz)>{{ $tz }}</option>@endforeach</select></label>
      </div>
      @php $g = \App\Support\Region::of($r); $set = (array) ($r->settings ?? []); @endphp
      <h3 style="font-size:15px;margin:18px 0 4px">{{ __('Country & region') }}</h3>
      <p class="muted" style="font-size:13px;margin:0 0 10px">{{ __('Each of your restaurants has its own. It sets the currency you take payments in, how prices and dates are written, phone numbers and tax rates.') }}</p>
      <div class="grid-2">
        <label class="field"><span>{{ __('Country') }}</span><select name="country" data-country>@foreach (\App\Support\Region::COUNTRIES as $code => $c)<option value="{{ $code }}" data-cur="{{ $c['currency'] }}" data-tz="{{ $c['tz'] }}" data-dates="{{ $c['dates'] }}" data-clock="{{ $c['clock'] }}" data-week="{{ $c['week'] }}" @selected($g['code'] === $code)>{{ $c['name'] }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Currency') }}</span><select name="currency" data-currency>@foreach (\App\Support\Region::CURRENCIES as $code => $c)<option value="{{ $code }}" @selected($g['currency'] === $code)>{{ $c[1] }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Dates') }}</span><select name="date_order" data-dates><option value="dmy" @selected($g['dates'] === 'dmy')>{{ __('Day first: Sat 13 Dec') }}</option><option value="mdy" @selected($g['dates'] === 'mdy')>{{ __('Month first: Sat Dec 13') }}</option></select></label>
        <label class="field"><span>{{ __('Times') }}</span><select name="clock" data-clock><option value="24" @selected($g['clock'] === 24)>{{ __('24-hour: 19:30') }}</option><option value="12" @selected($g['clock'] === 12)>{{ __('12-hour: 7:30pm') }}</option></select></label>
        <label class="field"><span>{{ __('Week starts on') }}</span><select name="week_start" data-week><option value="1" @selected($g['week'] === 1)>{{ __('Monday') }}</option><option value="7" @selected($g['week'] === 7)>{{ __('Sunday') }}</option><option value="6" @selected($g['week'] === 6)>{{ __('Saturday') }}</option></select></label>
        <div class="field"><span>{{ __('Tax') }}</span><p class="muted" style="margin:6px 0 0">{{ $g['tax'] }} {{ implode('%, ', array_keys($g['rates'])) }}% · <a href="{{ route('app.settings.tax', $r) }}">{{ __('Tax & VAT settings') }}</a></p></div>
      </div>
      <p class="muted" style="font-size:13px;margin:-4px 0 14px">{{ __('Prices: :v1 · phone numbers starting 0 get +:v2 · :v3 rates :v4%.', ['v1' => (\App\Support\Region::money(125000, $r)), 'v2' => ($g['dial']), 'v3' => ($g['tax']), 'v4' => (implode('%, ', array_keys($g['rates'])))]) }}@if ($r->connect_id) {{ __('Card payments already set up with Stripe stay in the country they were set up for; changing currency changes what guests are charged in.') }}@endif</p>
      <script>
      (function () {
        var c = document.querySelector('[data-country]'); if (!c) { return; }
        c.addEventListener('change', function () {
          var o = c.selectedOptions[0];
          document.querySelector('[data-currency]').value = o.dataset.cur;
          document.querySelector('[data-dates]').value = o.dataset.dates;
          document.querySelector('[data-clock]').value = o.dataset.clock;
          document.querySelector('[data-week]').value = o.dataset.week;
          var tz = document.querySelector('[data-tz]'); if ([...tz.options].some(function (x) { return x.value === o.dataset.tz; })) { tz.value = o.dataset.tz; }
        });
      })();
      </script>
      <button class="btn btn-primary">{{ __('Save') }}</button>
    </div>
  </form>
</div>
@endsection
