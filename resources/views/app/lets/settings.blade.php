@extends('layouts.app')
@section('title', __('Holiday lets settings'))
@section('heading', __('Holiday lets'))
@php $r = $restaurant; @endphp
@section('content')
@include('app.lets.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('app.lets.settings.save', $r) }}" class="card tf" style="max-width:760px">@csrf
  <h2>{{ __('Settings') }}</h2>
  <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="stays_on" value="1" @checked($r->setting('stays_on'))> {{ __('Guests can book online') }}</label>
  <div class="grid-2">
    <label class="field"><span>{{ __('Standard commission') }} <small class="muted">{{ __('(% of the accommodation price)') }}</small></span><input type="number" step="0.01" min="0" max="100" name="owners_commission" value="{{ $r->setting('owners_commission') ?? 20 }}" required></label>
    <label class="field"><span>{{ __('Guests can book up to') }} <small class="muted">{{ __('(days ahead)') }}</small></span><input type="number" min="30" max="1100" name="stays_ahead_days" value="{{ $r->setting('stays_ahead_days') ?? 365 }}" required></label>
  </div>
  <h3 class="tf-h" style="margin-top:6px">{{ __('Guest payments') }}</h3>
  <div class="grid-2">
    <label class="field"><span>{{ __('Balance due') }} <small class="muted">{{ __('(days before arrival; 0: on arrival)') }}</small></span><input type="number" min="0" max="180" name="lets_balance_days" value="{{ $r->setting('lets_balance_days') ?? 42 }}" required></label>
    <label class="field"><span>{{ __('Remind guests') }} <small class="muted">{{ __('(days before it’s due)') }}</small></span><input type="number" min="0" max="60" name="lets_reminder_days" value="{{ $r->setting('lets_reminder_days') ?? 7 }}" required></label>
    <label class="field"><span>{{ __('Show arrival details') }} <small class="muted">{{ __('(days before arrival, in the guest’s account)') }}</small></span><input type="number" min="0" max="60" name="stays_arrival_days" value="{{ $r->setting('stays_arrival_days') ?? 7 }}"></label>
    <label class="switch"><input type="checkbox" name="stays_review_ask" value="1" @checked($r->setting('stays_review_ask') !== false)> {{ __('Ask guests for a review the day after they leave') }}</label>
    <h3 style="grid-column:1/-1;margin:18px 0 0">{{ __('Pricing') }}</h3>
    <label class="field"><span>{{ __('Busy dates: add') }} <small class="muted">{{ __('(% to the price of a night)') }}</small></span><input type="number" min="0" max="100" name="lets_busy_pct" value="{{ $r->setting('lets_busy_pct') ?? 0 }}"></label>
    <label class="field"><span>{{ __('…when this full') }} <small class="muted">{{ __('(% of your places booked that night)') }}</small></span><input type="number" min="30" max="100" name="lets_busy_at" value="{{ $r->setting('lets_busy_at') ?? 80 }}"></label>
    <label class="field"><span>{{ __('Gap nights: take off') }} <small class="muted">{{ __('(% for a stay that exactly fills a gap, on places with gap filling on)') }}</small></span><input type="number" min="0" max="80" name="lets_gap_pct" value="{{ $r->setting('lets_gap_pct') ?? 0 }}"></label>
    <h3 style="grid-column:1/-1;margin:18px 0 0">{{ __('Visitor levy (tourist tax)') }}</h3>
    <label class="field"><span>{{ __('Per adult per night') }} <small class="muted">{{ __('(£, 0 for none)') }}</small></span><input type="number" min="0" max="50" step="0.01" name="lets_levy" value="{{ number_format(((int) $r->setting('lets_levy_pence')) / 100, 2, '.', '') }}"></label>
    <label class="field"><span>{{ __('Name on the bill') }}</span><input name="lets_levy_name" maxlength="40" value="{{ $r->setting('lets_levy_name') }}" placeholder="{{ __('Visitor levy') }}"></label>
    <label class="field"><span>{{ __('Up to how many nights') }} <small class="muted">{{ __('(optional)') }}</small></span><input type="number" min="1" max="60" name="lets_levy_max_nights" value="{{ $r->setting('lets_levy_max_nights') }}"></label>
    <label class="switch"><input type="checkbox" name="lets_levy_children" value="1" @checked($r->setting('lets_levy_children'))> {{ __('Children pay it too') }}</label>
    <h3 style="grid-column:1/-1;margin:18px 0 0">{{ __('Cleaners and guests') }}</h3>
    <label class="field" style="grid-column:1/-1"><span>{{ __('Cleaners’ email') }} <small class="muted">{{ __('(each morning: today’s and tomorrow’s changeovers; separate several with commas)') }}</small></span><input name="lets_cleaner_email" maxlength="400" value="{{ old('lets_cleaner_email', $r->setting('lets_cleaner_email')) }}"></label>
    <label class="field" style="grid-column:1/-1"><span>{{ __('Rental agreement') }} <small class="muted">{{ __('(guests read and agree to it in their account before they arrive; leave empty for none)') }}</small></span><textarea name="lets_agreement" rows="6" maxlength="8000">{{ old('lets_agreement', $r->setting('lets_agreement')) }}</textarea></label>
  </div>
  <p class="muted" style="font-size:13px;margin-top:0">{{ __('At booking guests pay the deposit set under') }} <a href="{{ route('app.stays.setup', $r) }}#settings">{{ __('payments and policies') }}</a>{{ __('; the balance (and any damage deposit) is due before arrival, and they can pay it online. Booked later than that, they pay in full. A damage deposit is set on each property.') }}</p>
  <label class="field"><span>{{ __('“Stay” in your booking pages’ menu opens') }}</span><select name="stays_index"><option value="properties" @selected($r->setting('stays_index') === 'properties')>{{ __('The property search (cottages, agencies)') }}</option><option value="rooms" @selected($r->setting('stays_index') !== 'properties')>{{ __('The rooms list (hotels, B&Bs)') }}</option></select></label>
  <p class="muted" style="font-size:13px">{{ __('An owner or a property can have its own commission. Each booking keeps the commission it was made with.') }}</p>
  <button class="btn btn-primary">{{ __('Save') }}</button>
</form>
<div class="card" style="max-width:760px">
  <h2>{{ __('Payments and policies') }}</h2>
  <p class="muted" style="margin-top:0">{{ __('Deposits, when the balance is due, cancellation, check-in times, the dog fee, and the policies guests agree to are shared with rooms.') }}</p>
  <a class="btn btn-ghost" href="{{ route('app.stays.setup', $r) }}#settings">{{ __('Payments, deposits and policies') }}</a>
</div>
@endsection
