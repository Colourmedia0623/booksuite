@extends('layouts.app')
@section('title', __('Bulk rates'))
@section('heading', ($p ?? 'app.lets.') === 'app.stays.' ? 'Rooms & prices' : 'Holiday lets')
@php
  $r = $restaurant;
  $m = fn ($p) => $p === null ? '–' : preg_replace('/\.00$/', '', \App\Support\Region::money((int) $p, $r));
  $v = fn ($k, $def = null) => old($k, $in[$k] ?? $def);
  $picked = array_map('intval', (array) $v('types', []));
  $mode = $v('mode', 'nights');
  $days = array_map('intval', (array) $v('days', [1, 2, 3, 4, 5, 6, 7]));
@endphp
@section('content')
@include(($p ?? 'app.lets.') === 'app.stays.' ? 'app.stays.nav' : 'app.lets.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="max-width:820px;margin-top:0">{{ __('Change prices and rules for many properties and dates at once. You’ll see what will change first; nothing is saved until you press Apply.') }}</p>

<form method="post" action="{{ route(($p ?? 'app.lets.') . 'bulk.run', $r) }}" class="bk-wrap" data-bulk>@csrf
  <div class="card bk-props">
    <h2>{{ __('Properties') }}</h2>
    <div class="row bk-quick" style="gap:6px;flex-wrap:wrap;margin-bottom:10px">
      <button type="button" class="btn btn-ghost btn-sm" data-pick="all">{{ __('All') }}</button>
      <button type="button" class="btn btn-ghost btn-sm" data-pick="none">{{ __('None') }}</button>
      @foreach ($owners as $o)<button type="button" class="btn btn-ghost btn-sm" data-pick="owner-{{ $o->id }}">{{ $o->name }}’s</button>@endforeach
      @foreach ($props->pluck('area')->filter()->unique() as $a)<button type="button" class="btn btn-ghost btn-sm" data-pick="area-{{ \Illuminate\Support\Str::slug($a) }}">{{ $a }}</button>@endforeach
    </div>
    @foreach ($props as $t)
      <label class="bk-prop"><input type="checkbox" name="types[]" value="{{ $t->id }}" data-owner="owner-{{ $t->stay_owner_id }}" data-area="area-{{ \Illuminate\Support\Str::slug((string) $t->area) }}" @checked(in_array($t->id, $picked, true))>
        <span><b>{{ $t->name }}</b> <small class="muted">{{ collect([$t->placeText(), $t->owner?->name, 'from ' . $m(min($t->price_pence, $t->weekend_pence ?: $t->price_pence))])->filter()->implode(' · ') }}</small></span></label>
    @endforeach
  </div>

  <div class="card bk-form">
    <div class="bk-modes">
      <label><input type="radio" name="mode" value="nights" @checked($mode === 'nights')><span>{{ __('Nightly prices & rules') }}</span></label>
      <label><input type="radio" name="mode" value="season" @checked($mode === 'season')><span>{{ __('Add a season') }}</span></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>{{ __('From') }}</span><input type="date" name="from" value="{{ $v('from') }}" required></label>
      <label class="field"><span>{{ __('To (the last night)') }}</span><input type="date" name="to" value="{{ $v('to') }}" required></label>
    </div>

    <div data-for="nights">
      <p class="rc-lab">{{ __('On these nights') }}</p>
      <div class="row" style="gap:10px;flex-wrap:wrap;margin-bottom:6px">@foreach (\App\Models\StayType::DAYS as $n => $dn)<label><input type="checkbox" name="days[]" value="{{ $n }}" @checked(in_array($n, $days, true))> {{ mb_substr($dn, 0, 3) }}</label>@endforeach</div>
      <div class="row" style="gap:6px;margin-bottom:12px"><button type="button" class="linkish" data-days="1,2,3,4,5,6,7">{{ __('Every night') }}</button> · <button type="button" class="linkish" data-days="5,6">{{ __('Fri & Sat') }}</button> · <button type="button" class="linkish" data-days="1,2,3,4,7">{{ __('Sun–Thu') }}</button></div>
      <div class="grid-2">
        <label class="field"><span>{{ __('Price') }}</span><select name="price_how" data-pricehow>
          @foreach (['keep' => 'Leave as it is', 'set' => 'Set to', 'up_pct' => 'Raise by %', 'down_pct' => 'Lower by %', 'up_amt' => 'Raise by an amount', 'down_amt' => 'Lower by an amount', 'clear' => 'Back to season prices (clear everything)'] as $k => $l)<option value="{{ $k }}" @selected($v('price_how', 'keep') === $k)>{{ $l }}</option>@endforeach
        </select></label>
        <label class="field" data-pricebox><span data-pricelab>{{ __('Amount') }}</span><input type="number" step="0.01" min="0" name="price" value="{{ $v('price') }}"></label>
        <label class="field"><span>{{ __('Round to') }}</span><select name="round">@foreach (['none' => 'The penny', 'pound' => 'The nearest £1', 'five' => 'The nearest £5'] as $k => $l)<option value="{{ $k }}" @selected($v('round', 'pound') === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Shortest stay starting then') }}</span><input type="number" min="1" max="60" name="min_nights" value="{{ $v('min_nights') }}" placeholder="{{ __('Leave as it is') }}"></label>
        <label class="field"><span>{{ __('Longest stay starting then') }}</span><input type="number" min="1" max="365" name="max_nights" value="{{ $v('max_nights') }}" placeholder="{{ __('Leave as it is') }}"></label>
        <label class="field"><span>{{ __('Arrivals') }}</span><select name="arrival">@foreach (['keep' => 'Leave as they are', 'yes' => 'Allowed', 'no' => 'No arrivals'] as $k => $l)<option value="{{ $k }}" @selected($v('arrival', 'keep') === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Departures') }}</span><select name="departure">@foreach (['keep' => 'Leave as they are', 'yes' => 'Allowed', 'no' => 'No departures'] as $k => $l)<option value="{{ $k }}" @selected($v('departure', 'keep') === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Open or closed') }}</span><select name="open">@foreach (['keep' => 'Leave as it is', 'open' => 'Open', 'closed' => 'Closed (not bookable)'] as $k => $l)<option value="{{ $k }}" @selected($v('open', 'keep') === $k)>{{ $l }}</option>@endforeach</select></label>
      </div>
      <p class="muted" style="font-size:12.5px;margin:0">{{ __('Raising or lowering starts from each night’s price now, with its season and weekend price.') }}</p>
    </div>

    <div data-for="season">
      <div class="grid-2">
        <label class="field"><span>{{ __('Season name') }}</span><input name="season_name" maxlength="60" value="{{ $v('season_name') }}" placeholder="{{ __('e.g. Easter holidays') }}"></label>
        <label class="field"><span>{{ __('Price a night') }}</span><select name="season_how">@foreach (['set' => 'The same price for all', 'pct' => '% on each property’s usual price'] as $k => $l)<option value="{{ $k }}" @selected($v('season_how', 'set') === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Price or %') }} <small class="muted">{{ __('(e.g. 150, or 20 for +20%)') }}</small></span><input type="number" step="0.01" name="season_price" value="{{ $v('season_price') }}"></label>
        <label class="field"><span>{{ __('Fri & Sat price') }} <small class="muted">{{ __('(optional)') }}</small></span><input type="number" step="0.01" min="0" name="season_weekend" value="{{ $v('season_weekend') }}"></label>
        <label class="field"><span>{{ __('Price for 7 nights') }} <small class="muted">{{ __('(optional)') }}</small></span><input type="number" step="0.01" min="0" name="season_week" value="{{ $v('season_week') }}"></label>
        <label class="field"><span>{{ __('Shortest stay') }}</span><input type="number" min="1" max="60" name="season_min" value="{{ $v('season_min') }}"></label>
        <label class="field"><span>{{ __('Stays') }}</span><select name="season_breaks"><option value="">{{ __('As each property is set') }}</option><option value="1" @selected($v('season_breaks') === '1')>{{ __('Only the set breaks (or whole weeks)') }}</option><option value="0" @selected($v('season_breaks') === '0')>{{ __('Any length') }}</option></select></label>
      </div>
      <p class="rc-lab">{{ __('Arrival days') }} <span class="muted" style="font-weight:400">{{ __('(none ticked: as each property is set)') }}</span></p>
      <div class="row" style="gap:10px;flex-wrap:wrap;margin-bottom:6px">@foreach (\App\Models\StayType::DAYS as $n => $dn)<label><input type="checkbox" name="season_arrive[]" value="{{ $n }}" @checked(in_array($n, array_map('intval', (array) $v('season_arrive', [])), true))> {{ mb_substr($dn, 0, 3) }}</label>@endforeach</div>
    </div>

    <div class="row" style="gap:8px;margin-top:14px;flex-wrap:wrap">
      <button class="btn btn-ghost" name="go" value="preview">{{ __('Preview') }}</button>
      @if ($preview)<button class="btn btn-primary" name="go" value="apply" onclick="return confirm('Apply these changes?')">{{ __('Apply') }}</button>@endif
    </div>
  </div>
</form>

@if ($preview)
  <div class="card">
    <h2>{{ __('What will change') }}</h2>
    <table class="table"><thead><tr><th>{{ __('Property') }}</th><th class="num">{{ ($in['mode'] ?? '') === 'season' ? __('Nights in the season') : __('Nights') }}</th><th class="num">{{ ($in['mode'] ?? '') === 'season' ? __('Usual price') : __('Average now') }}</th><th class="num">{{ ($in['mode'] ?? '') === 'season' ? __('Season price') : __('Average after') }}</th><th></th></tr></thead><tbody>
      @foreach ($preview as $x)<tr><td>{{ $x['type']->name }}</td><td class="num">{{ $x['nights'] }}</td><td class="num">{{ $m($x['before']) }}</td><td class="num"><b>{{ $m($x['after']) }}</b></td><td class="muted">{{ $x['note'] }}</td></tr>@endforeach
    </tbody></table>
    <p class="muted" style="font-size:13px;margin:10px 0 0">{{ __('Nothing has changed yet. Press') }} <b>{{ __('Apply') }}</b> {{ __('above to save, or change the form and preview again.') }}</p>
  </div>
@endif
@endsection
@push('scripts')
<script>
(function () {
  var f = document.querySelector('[data-bulk]'); if (!f) { return; }
  var boxes = f.querySelectorAll('input[name="types[]"]');
  f.querySelectorAll('[data-pick]').forEach(function (b) {
    b.addEventListener('click', function () {
      var k = b.dataset.pick;
      boxes.forEach(function (c) { c.checked = k === 'all' ? true : k === 'none' ? false : (c.dataset.owner === k || c.dataset.area === k) ? true : c.checked; });
    });
  });
  f.querySelectorAll('[data-days]').forEach(function (b) {
    b.addEventListener('click', function () { var on = b.dataset.days.split(','); f.querySelectorAll('input[name="days[]"]').forEach(function (c) { c.checked = on.indexOf(c.value) > -1; }); });
  });
  function mode() {
    var m = (f.querySelector('input[name=mode]:checked') || {}).value;
    f.querySelectorAll('[data-for]').forEach(function (s) { s.hidden = s.dataset.for !== m; });
  }
  f.querySelectorAll('input[name=mode]').forEach(function (i) { i.addEventListener('change', mode); }); mode();
  var how = f.querySelector('[data-pricehow]'), box = f.querySelector('[data-pricebox]'), lab = f.querySelector('[data-pricelab]');
  function priceLabel() {
    var v = how.value; box.hidden = v === 'keep' || v === 'clear';
    lab.textContent = v === 'set' ? 'Price a night' : (v === 'up_pct' || v === 'down_pct') ? 'Percentage' : 'Amount';
  }
  how.addEventListener('change', priceLabel); priceLabel();
})();
</script>
@endpush
