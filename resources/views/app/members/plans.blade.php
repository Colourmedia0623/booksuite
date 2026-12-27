@extends('layouts.app')
@section('title', __('Membership plans'))
@section('heading', __('Membership plans'))
@php $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.members', $r) }}">{{ __('← Members') }}</a>@endsection
@section('content')
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
<p class="muted" style="max-width:780px">{{ __('Plans members can join: what they cost, how often, and what members get. Members join in their online account, or you add them in Members.') }}</p>
@foreach ($plans->concat([new \App\Models\MembershipPlan(['period' => 'month', 'active' => true, 'public' => true, 'areas' => $areas])]) as $p)
  <details class="card spa-svc" @if (! $p->exists && $plans->isEmpty()) open @endif>
    <summary>@if ($p->exists)<b>{{ $p->name }}</b> <span class="muted">{{ $p->priceText() }} · {{ $p->live }} {{ $p->live === 1 ? 'member' : 'members' }}{{ $p->active ? '' : __(' · not in use') }}{{ $p->public ? '' : __(' · not joinable online') }}</span>@else<b>{{ __('+ Add a plan') }}</b>@endif</summary>
    <form method="post" action="{{ $p->exists ? route('app.members.plans.save', [$r, $p]) : route('app.members.plans.save', $r) }}" style="margin-top:12px">@csrf
      <div class="grid-2"><label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="100" value="{{ $p->name }}" placeholder="{{ __('e.g. Spa & Gym, Full golf, Tennis family') }}"></label>
        <label class="field"><span>{{ __('Payments') }}</span><select name="period">@foreach (\App\Models\MembershipPlan::PERIODS as $k => $l)<option value="{{ $k }}" @selected($p->period === $k)>{{ $l }}</option>@endforeach</select></label></div>
      <div class="grid-2"><label class="field"><span>{{ __('Price each time') }}</span><input name="price" inputmode="decimal" required value="{{ $p->exists ? number_format($p->price_pence / 100, 2, '.', '') : '' }}"></label>
        <label class="field"><span>{{ __('Joining fee') }} <small>{{ __('(optional)') }}</small></span><input name="joining" inputmode="decimal" value="{{ $p->joining_pence ? number_format($p->joining_pence / 100, 2, '.', '') : '' }}"></label></div>
      <label class="field"><span>{{ __('Description') }} <small>{{ __('(shown to people joining)') }}</small></span><textarea name="description" rows="2" maxlength="2000">{{ $p->description }}</textarea></label>
      @if ($areas)
        <p style="margin:6px 0;font-weight:700;font-size:13.5px">{{ __('Covers') }}</p>
        <div class="spa-picks">@foreach ($areas as $k)<label class="switch"><input type="checkbox" name="areas[]" value="{{ $k }}" @checked(in_array($k, (array) $p->areas, true))> {{ \App\Support\Leisure::AREAS[$k][0] }}</label>@endforeach</div>
        <p style="margin:12px 0 6px;font-weight:700;font-size:13.5px">{{ __('Included free') }}</p>
        <div class="spa-picks">@foreach ($services as $s)<label class="switch"><input type="checkbox" name="free[]" value="{{ $s->id }}" @checked(in_array($s->id, (array) $p->free_services, true))> {{ $s->name }} <small class="muted">{{ \App\Support\Leisure::AREAS[$s->area][0] ?? '' }}</small></label>@endforeach</div>
      @endif
      <div class="grid-2" style="margin-top:10px">
        <label class="field"><span>{{ __('Discount on everything else it covers (%)') }}</span><input type="number" name="discount_percent" min="0" max="100" value="{{ $p->discount_percent ?: '' }}"></label>
        <label class="field"><span>{{ __('Discount on food and drink (%)') }} <small>{{ __('(staff give it on the till)') }}</small></span><input type="number" name="dining_discount" min="0" max="100" value="{{ $p->dining_discount ?: '' }}"></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>{{ __('Members can book this many days ahead') }}</span><input type="number" name="book_ahead_days" min="1" max="365" value="{{ $p->book_ahead_days }}" placeholder="{{ __('Same as everyone') }}"></label>
        <label class="field"><span>{{ __('Most members') }} <small>{{ __('(optional)') }}</small></span><input type="number" name="max_members" min="1" value="{{ $p->max_members }}" placeholder="{{ __('No limit') }}"></label>
      </div>
      <div class="row" style="gap:12px;align-items:center;flex-wrap:wrap">
        <label class="switch"><input type="checkbox" name="public" value="1" @checked($p->public)> {{ __('Can be joined online') }}</label>
        <label class="switch"><input type="checkbox" name="active" value="1" @checked($p->active)> {{ __('In use') }}</label>
        <input type="number" name="sort" min="0" max="999" value="{{ $p->sort }}" title="{{ __('Order') }}" style="width:70px">
        <button class="btn btn-primary">{{ $p->exists ? __('Save') : __('Add plan') }}</button>
      </div>
    </form>
  </details>
@endforeach
<p class="muted" style="font-size:13px">{{ __('Members-only sessions: tick “Members only” on a :v1 in its set-up. Members paying by card are charged automatically each :v2 through your Stripe account.', ['v1' => ($areas ? 'treatment, tee time or session' : 'service'), 'v2' => ('month or year')]) }}</p>
@endsection
