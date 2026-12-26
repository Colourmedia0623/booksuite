@extends('layouts.app')
@section('title', 'Plan & billing')
@section('heading', 'Plan & billing')
@section('content')
@php $r = $restaurant; @endphp
@if (request('done'))<div class="notice notice-ok">Thank you! Your plan is active.</div>@endif
<div class="card">
  @if ($r->comped)
    <h2>Free access</h2><p>{{ $r->source === 'gdg' ? 'BookSuite is included with your Green Dining Guide Premium plan.' : 'Your account has free access.' }}</p>
  @elseif ($sub && $sub->valid())
    <div class="card-head"><h2>Your plan</h2><span class="badge badge-confirmed">{{ $sub->onTrial() ? 'Trial' : ($sub->onGracePeriod() ? 'Cancelled, ends ' . $sub->ends_at->format(\App\Support\Region::fmt('j M')) : 'Active') }}</span></div>
    @php $cur = $r->subscribedPlan(); $nv = \App\Support\Addons::extraVenues($r); @endphp
    <p>You’re on <b>{{ config('booksuite.plans.' . $cur . '.name') }}</b>.@if ($nv) It also covers <b>{{ $nv }} other {{ $nv === 1 ? 'venue' : 'venues' }}</b> in your group, at £{{ config('booksuite.extra_venue.month') }} a month each (£{{ \App\Support\Addons::venueCost($nv) }} a month).@endif Update your card, download invoices or cancel in the billing portal.</p>
    <form method="post" action="{{ route('app.billing.portal', $r) }}">@csrf<button class="btn btn-primary">Manage billing</button></form>
    <h3 style="margin:20px 0 8px">Change plan</h3>
    <div class="row" style="gap:8px;flex-wrap:wrap">
      @foreach ($plans as $pk => $pp)
        @continue($pk === $cur)
        <form method="post" action="{{ route('app.billing.plan', $r) }}" onsubmit="return confirm('Switch to {{ $pp['name'] }}? Your next bill changes to match, part-month included.')">@csrf<input type="hidden" name="plan" value="{{ $pk }}">
          <button class="btn btn-ghost">Switch to {{ $pp['name'] }} (£{{ $pp['month'] }} a month{{ \App\Support\Addons::coversAll($pk) ? ', every module included' : '' }})</button></form>
      @endforeach
    </div>
  @else
    <h2>{{ $r->trial_ends_at?->isFuture() ? 'You’re on a free trial until ' . $r->trial_ends_at->format(\App\Support\Region::fmt('j F')) : 'Your free trial has ended' }}</h2>
    <p class="muted">Choose a plan to keep taking bookings. No commission per booking, ever. Cancel any time.</p>
  @endif
</div>
@unless ($r->comped)
  <div class="card" style="margin-top:16px">
    <h2 style="margin-top:0">Add-on modules</h2>
    @php $nAdd = count($addons); $allIn = \App\Support\Addons::coversAll($r->subscribedPlan()); @endphp
    @if ($allIn)
    <p style="margin:0">Your Pro plan includes every module, at no extra cost. <a href="{{ route('app.settings.modules', $r) }}">Switch modules on or off →</a></p>
    @else
    <p style="margin:0">@if ($nAdd){{ collect($addons)->map(fn ($k) => \App\Support\Modules::name($k))->join(', ', ' and ') }}: <b>£{{ \App\Support\Addons::cost($nAdd) }} a month</b>{{ \App\Support\Addons::allPrice($nAdd) ? ' (all modules price)' : '' }} on Starter or Growth. <b>Pro includes them all.</b>@else None yet. Tables and Fulfilment come with every plan.@endif
      Other modules are £{{ config('booksuite.addons.month') }} a month each on Starter and Growth, and all included with Pro. <a href="{{ route('app.settings.modules', $r) }}">Add or remove modules →</a></p>
    @include('partials.pro-cheaper')
    @endif
  </div>
@endunless
@unless ($r->comped || ($sub && $sub->valid()))
  @if (! $stripeOn)<div class="notice notice-info" style="margin-top:16px">Payments are being set up. You can keep using your trial meanwhile.</div>@endif
  <div class="card" style="margin-top:16px">
    <h2 style="margin-top:0">Getting set up</h2>
    <div class="setup-pick">
      @foreach ($setup as $sk => $so)
        @continue($sk === 'pro' && ! $setupOn)
        <label class="setup-opt"><input type="radio" name="setup_pick" value="{{ $sk }}" @checked($sk === 'self') data-setup-pick><span><b>{{ $so['name'] }}</b> <span class="setup-price">{{ $so['price'] ? '£' . $so['price'] . ' one-off' : 'Free' }}</span><small>{{ $so['blurb'] }}</small></span></label>
      @endforeach
    </div>
    @if ($setupOn)<p class="muted" style="font-size:13px;margin:8px 0 0">Pro setup is paid with your first payment; your plan’s free trial still runs as normal.</p>@endif
  </div>
  <div class="plans" style="margin-top:22px">
    @foreach ($plans as $key => $p)
      <div class="plan {{ ! empty($p['popular']) ? 'pop' : '' }}">
        <h3>{{ $p['name'] }}</h3>
        <div class="price">£{{ $p['month'] }}<small>/month</small></div>
        <p class="muted">{{ $p['blurb'] }}</p>
        <ul>@foreach ($p['features'] as $f)<li>{{ $f }}</li>@endforeach</ul>
        @include('partials.plan-modules', ['key' => $key])
        @if ($nvP = \App\Support\Addons::extraVenues($r, $key))<p class="muted" style="font-size:13.5px;margin:-10px 0 14px">Plus {{ $nvP }} other {{ $nvP === 1 ? 'venue' : 'venues' }} in your group at £{{ config('booksuite.extra_venue.month') }} a month each: £{{ $p['month'] + \App\Support\Addons::venueCost($nvP) }} a month in all.</p>@endif
        <form method="post" action="{{ route('app.billing.checkout', $r) }}" style="display:flex;gap:8px;flex-wrap:wrap">@csrf
          <input type="hidden" name="plan" value="{{ $key }}"><input type="hidden" name="setup" value="self" data-setup>
          <button class="btn {{ ! empty($p['popular']) ? 'btn-grad' : 'btn-primary' }}" name="interval" value="month" @disabled(! $stripeOn)>Monthly</button>
          <button class="btn btn-ghost" name="interval" value="year" @disabled(! $stripeOn)>Yearly £{{ $p['year'] }} (2 months free)</button>
        </form>
      </div>
    @endforeach
  </div>
@endunless
<style>
.setup-pick { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; }
.setup-opt { display: flex; gap: 10px; align-items: flex-start; border: 1.5px solid var(--line, #e2ddd3); border-radius: 12px; padding: 14px; cursor: pointer; }
.setup-opt:has(input:checked) { border-color: var(--brand, #4f5b37); background: color-mix(in srgb, var(--brand, #4f5b37) 6%, transparent); }
.setup-opt small { display: block; color: var(--ink-3, #6b6b6b); margin-top: 4px; }
.setup-price { font-weight: 600; color: var(--brand, #4f5b37); margin-left: 4px; }
</style>
<script>
document.querySelectorAll('[data-setup-pick]').forEach(function (r) { r.addEventListener('change', function () { document.querySelectorAll('[data-setup]').forEach(function (h) { h.value = r.value; }); }); });
</script>
@endsection
