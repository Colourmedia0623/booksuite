@extends('layouts.app')
@section('title', 'Loyalty scheme')
@section('heading', 'Loyalty scheme')
@php $r = $restaurant; $cur = \App\Support\Region::of($r)['symbol'] ?? '£'; $o = fn ($k, $v) => old($k, $v); $picked = array_map('intval', (array) old('loyalty_stamp_items', $x['stamp_items'])); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.loyalty', $r) }}">@include('partials.icon', ['name' => 'left']) Loyalty</a>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('app.loyalty.settings.save', $r) }}" class="ly-form" data-lyform>@csrf
  <div class="card">
    <h2>Your scheme</h2>
    <div class="grid-2">
      <label class="field"><span>Name guests see</span><input name="loyalty_name" maxlength="40" value="{{ $o('loyalty_name', $r->setting('loyalty_name')) }}" placeholder="e.g. Coffee Club, Regulars’ Card"></label>
      <label class="field"><span>Type</span>
        <select name="loyalty_mode" data-lymode>
          @foreach (\App\Services\Loyalty::MODES as $k => $l)<option value="{{ $k }}" @selected($o('loyalty_mode', $x['mode']) === $k)>{{ $l }}</option>@endforeach
        </select></label>
    </div>
  </div>

  <div class="card" data-ly="stamps">
    <h2>Stamps</h2>
    <div class="seg" style="margin-bottom:14px">
      <label><input type="radio" name="loyalty_stamp_on" value="items" data-lyon @checked($o('loyalty_stamp_on', $x['stamp_on']) === 'items')> A stamp for each item bought</label>
      <label><input type="radio" name="loyalty_stamp_on" value="visit" data-lyon @checked($o('loyalty_stamp_on', $x['stamp_on']) === 'visit')> One stamp a visit</label>
    </div>
    <div data-lyitems>
      <p class="muted" style="margin-top:0">Tick what earns a stamp, e.g. every coffee.</p>
      <div class="ly-items">
        @forelse ($menus as $m)
          @foreach ($m->sections as $s)
            @if ($s->items->isNotEmpty())
              <fieldset><legend>{{ $m->name }} · {{ $s->name }} <button type="button" class="linkbtn" data-lyall>Tick all</button></legend>
                @foreach ($s->items as $i)<label><input type="checkbox" name="loyalty_stamp_items[]" value="{{ $i->id }}" @checked(in_array($i->id, $picked, true))> {{ $i->name }}</label>@endforeach
              </fieldset>
            @endif
          @endforeach
        @empty
          <p class="muted">Add your menu first, then come back to choose what earns a stamp.</p>
        @endforelse
      </div>
    </div>
    <label class="field" data-lyvisit style="max-width:260px"><span>Smallest spend for a stamp ({{ $cur }})</span><input type="number" name="loyalty_stamp_min" min="0" step="0.01" value="{{ $o('loyalty_stamp_min', number_format($x['stamp_min'] / 100, 2, '.', '')) }}"></label>
    <div class="grid-2">
      <label class="field"><span>Stamps to collect</span><input type="number" name="loyalty_stamps_needed" min="2" max="50" value="{{ $o('loyalty_stamps_needed', $x['stamps_needed']) }}" required></label>
      <label class="field"><span>Then the reward is</span>
        <select name="loyalty_stamp_reward" data-lyreward>
          <option value="item" @selected($o('loyalty_stamp_reward', $x['stamp_reward']) === 'item')>One of the stamped items, free</option>
          <option value="amount" @selected($o('loyalty_stamp_reward', $x['stamp_reward']) === 'amount')>An amount off the bill</option>
        </select></label>
      <label class="field" data-lyrtext><span>Reward wording</span><input name="loyalty_stamp_reward_text" maxlength="60" value="{{ $o('loyalty_stamp_reward_text', $r->setting('loyalty_stamp_reward_text')) }}" placeholder="e.g. Your 10th coffee free"></label>
      <label class="field" data-lyramount><span>Amount off ({{ $cur }})</span><input type="number" name="loyalty_stamp_reward_pence" min="0" step="0.01" value="{{ $o('loyalty_stamp_reward_pence', number_format($x['stamp_reward_pence'] / 100, 2, '.', '')) }}"></label>
    </div>
    <p class="muted" style="margin:0;font-size:13px">With “one of the stamped items, free”, the till takes off the price of the dearest stamped item on the bill, and that item doesn’t earn a stamp itself.</p>
  </div>

  <div class="card" data-ly="points">
    <h2>Points</h2>
    <div class="grid-2">
      <label class="field"><span>Points for every {{ $cur }}1 spent</span><input type="number" name="loyalty_points_per" min="1" max="100" value="{{ $o('loyalty_points_per', $x['points_per']) }}" required></label>
      <span></span>
      <label class="field"><span>Points needed for a reward</span><input type="number" name="loyalty_points_needed" min="1" value="{{ $o('loyalty_points_needed', $x['points_needed']) }}" required></label>
      <label class="field"><span>Worth ({{ $cur }} off the bill)</span><input type="number" name="loyalty_points_value" min="0.01" step="0.01" value="{{ $o('loyalty_points_value', number_format($x['points_value'] / 100, 2, '.', '')) }}" required></label>
    </div>
    <p class="muted" style="margin:0;font-size:13px">Points are worked out on what the guest pays for food and drink, after any discount. Service charge and tips don’t count.</p>
  </div>

  <div class="card" id="where">
    <h2>Where it’s earned</h2>
    <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="loyalty_earn_till" value="1" @checked($o('loyalty_earn_till', $x['earn_till']))> Bills paid at the till</label>
    @if ($r->allows('ordering'))<label class="switch" style="margin-bottom:10px"><input type="checkbox" name="loyalty_earn_orders" value="1" @checked($o('loyalty_earn_orders', $x['earn_orders']))> Online orders (matched to the guest by their email or phone)</label>@endif
    @if ($r->allows('stays'))<label class="switch" style="margin-bottom:10px"><input type="checkbox" name="loyalty_earn_stays" value="1" @checked($o('loyalty_earn_stays', $x['earn_stays']))> Stays, at check-out (the room and extras)</label>@endif
    <p class="muted" style="margin:6px 0 0;font-size:13px">Rewards are used at the till, and online: customers add their card number at checkout and can spend their points there.</p>
  </div>

  <div class="card">
    <h2>Member discount <small class="muted">(optional)</small></h2>
    <label class="field" style="max-width:260px"><span>Card holders get this much off online orders (%)</span><input type="number" name="loyalty_member_pct" min="0" max="50" value="{{ $o('loyalty_member_pct', (int) $r->setting('loyalty_member_pct')) }}" placeholder="0"></label>
    <p class="muted" style="margin:0;font-size:13px">Turns the card into a discount card in your shops and takeaway: they add the card number at checkout. 0 for none.</p>
  </div>
  <button class="btn btn-primary">Save scheme</button>
</form>
<script>
(function () {
  var f = document.querySelector('[data-lyform]'); if (!f) { return; }
  function paint() {
    var mode = f.querySelector('[data-lymode]').value, on = (f.querySelector('[data-lyon]:checked') || {}).value, rw = f.querySelector('[data-lyreward]').value;
    f.querySelector('[data-ly=stamps]').hidden = mode === 'points';
    f.querySelector('[data-ly=points]').hidden = mode === 'stamps';
    f.querySelector('[data-lyitems]').hidden = on !== 'items';
    f.querySelector('[data-lyvisit]').hidden = on !== 'visit';
    f.querySelector('[data-lyramount]').hidden = rw !== 'amount';
    var item = f.querySelector('[data-lyreward] option[value=item]'); item.disabled = on === 'visit';
    if (on === 'visit' && rw === 'item') { f.querySelector('[data-lyreward]').value = 'amount'; paint(); }
  }
  f.addEventListener('change', paint);
  f.querySelectorAll('[data-lyall]').forEach(function (b) { b.addEventListener('click', function () { var boxes = b.closest('fieldset').querySelectorAll('input[type=checkbox]'), all = Array.prototype.every.call(boxes, function (x) { return x.checked; }); boxes.forEach(function (x) { x.checked = !all; }); }); });
  paint();
})();
</script>
@endsection
