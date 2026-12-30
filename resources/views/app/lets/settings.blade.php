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
