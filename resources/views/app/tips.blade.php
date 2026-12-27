@extends('layouts.app')
@section('title', __('Tips & service'))
@section('heading', __('Tips & service charge'))
@php use App\Models\{Booking, Tip}; $r = $restaurant; $m = fn ($p) => Booking::money((int) $p); $t = $week['totals']; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.rota', $r) }}">{{ __('Rota') }}</a> <a class="btn btn-ghost" href="{{ route('app.staff', $r) }}">{{ __('Staff') }}</a>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<div class="stats">
  <div class="stat stat-1"><b>{{ $m($t['tips']) }}</b><span>{{ __('Tips this week (card, till and orders)') }}</span></div>
  <div class="stat stat-2"><b>{{ $m($t['service']) }}</b><span>{{ __('Service charge this week') }}</span></div>
  <div class="stat stat-3"><b>{{ $m($t['named']) }}</b><span>{{ __('Tips to named staff this week') }}</span></div>
  <div class="stat stat-4"><b>{{ $m($t['all']) }}</b><span>{{ __('All for the team') }}</span></div>
</div>
@if ($week['missing'])<div class="notice notice-warn">{{ __('Nobody is on the rota for :v1, but tips came in. Add the shifts on the', ['v1' => (collect($week['missing'])->map(fn ($d) => \Carbon\Carbon::parse($d)->format(\App\Support\Region::fmt('D j M')))->implode(', '))]) }} <a href="{{ route('app.rota', $r) }}">{{ __('rota') }}</a> {{ __('so they can be shared out.') }}</div>@endif

<div class="grid-2" style="gap:18px;align-items:start">
  <div>
    <form class="card" method="get" action="{{ route('app.tips.preview', $r) }}">
      <h2>{{ __('Share out tips') }}</h2>
      <p class="muted" style="font-size:13.5px;margin-top:-4px">{{ __('Each day’s tips and service charge are shared between the people on the rota that day. Tips a guest gave to a named person go to them in full.') }}</p>
      <div class="grid-2">
        <label class="field"><span>{{ __('From') }}</span><input type="date" name="from" value="{{ $defaultFrom }}" required></label>
        <label class="field"><span>{{ __('To') }}</span><input type="date" name="to" value="{{ $defaultTo }}" required></label>
      </div>
      <div class="seg"><label><input type="radio" name="method" value="hours" checked> {{ __('By hours worked') }}</label><label><input type="radio" name="method" value="equal"> {{ __('Equal shares per day') }}</label></div>
      <button class="btn btn-primary">{{ __('Work it out') }}</button>
    </form>
    <div class="card" style="margin-top:18px">
      <h2>{{ __('Share-outs') }}</h2>
      @forelse ($shares as $sh)
        <div class="row" style="justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line)"><a href="{{ route('app.tips.share', [$r, $sh]) }}"><b>{{ $sh->date_from->format(\App\Support\Region::fmt('j M')) }} – {{ $sh->date_to->format(\App\Support\Region::fmt('j M Y')) }}</b></a><span>{{ __(':v1 · :v2 people', ['v1' => ($m($sh->total())), 'v2' => (count($sh->lines))]) }}</span></div>
      @empty
        <p class="muted">{{ __('None yet. Saved share-outs are kept here as your record.') }}</p>
      @endforelse
    </div>
    <div class="card" style="margin-top:18px">
      <h2>{{ __('Recent tips by card') }}</h2>
      @forelse ($tips as $tp)
        <div class="row" style="justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--line);gap:10px"><span>{{ $tp->paid_at->timezone($r->timezone)->format(\App\Support\Region::fmt('D j M, H:i')) }} · {{ $tp->forWho() }}@if ($tp->message)<br><small class="muted">“{{ $tp->message }}”{{ $tp->name ? ' – ' . $tp->name : '' }}</small>@endif</span><b>{{ $tp->amount() }}</b></div>
      @empty
        <p class="muted">{{ __('No tips by card yet. Tips taken on the till and with online orders count too, in the totals above.') }}</p>
      @endforelse
    </div>
  </div>

  <form class="card" method="post" action="{{ route('app.tips.settings', $r) }}">@csrf
    <h2>{{ __('Service charge') }}</h2>
    <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="service_on" value="1" @checked($s['service_on'])> {{ __('Add a service charge to till bills') }}</label>
    <div class="grid-2">
      <label class="field"><span>{{ __('Service charge (%)') }}</span><input type="number" name="service_percent" step="0.5" min="0" max="25" value="{{ $s['service_percent'] }}"></label>
      <label class="field"><span>{{ __('For tables of') }} <small>{{ __('(0 = every table)') }}</small></span><input type="number" name="service_min_party" min="0" max="50" value="{{ $s['service_min_party'] }}"></label>
    </div>
    <label class="switch" style="margin-bottom:6px"><input type="checkbox" name="service_optional" value="1" @checked($s['service_optional'])> {{ __('It’s discretionary (guests can ask for it to be removed)') }}</label>
    <p class="muted" style="font-size:12.5px;margin:0 0 12px">{{ __('A discretionary service charge is outside the scope of VAT; a compulsory one is standard-rated, and BookSuite’s VAT figures follow this. Staff can still change it on any bill.') }}</p>

    <h2 style="margin-top:18px">{{ __('Tips by card') }}</h2>
    <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="tips_on" value="1" @checked($s['tips_on'])> {{ __('Guests can tip by card') }}</label>
    @unless ($stripeReady)<div class="notice notice-info" style="font-size:13.5px">{{ __('Card tips need Stripe connected, in Settings → Deposits. Tips taken on your card machine can be recorded on the till today.') }}</div>@endunless
    <div class="grid-2">
      <label class="field"><span>{{ __('Tip choices on a bill (%)') }}</span><input name="tips_presets" maxlength="40" value="{{ $s['tips_presets'] }}" placeholder="10, 12.5, 15"></label>
      <label class="field"><span>{{ __('Tip choices on the tip page (') }}@cur)</span><input name="tips_amounts" maxlength="40" value="{{ $s['tips_amounts'] }}" placeholder="2, 5, 10"></label>
    </div>
    <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="tips_staff" value="1" @checked($s['tips_staff'])> {{ __('Guests can choose who to tip (first names of staff who share in tips)') }}</label>
    <label class="field"><span>{{ __('Thank-you message after a tip') }} <small>{{ __('(optional)') }}</small></span><input name="tips_thanks" maxlength="200" value="{{ $s['tips_thanks'] }}" placeholder="{{ __('Thank you! Every penny goes to the team.') }}"></label>

    <h2 style="margin-top:18px">{{ __('Your tipping policy') }}</h2>
    <p class="muted" style="font-size:13px;margin-top:-4px">{{ __('If you take tips or service charge more than occasionally, the law (the Employment (Allocation of Tips) Act 2023) says you must pass all of it to staff without deductions, share it fairly, have a written policy your staff can see, and keep records for three years. This isn’t legal advice; check with ACAS or your accountant.') }}</p>
    <label class="field"><textarea name="tips_policy" rows="8" data-policy>{{ $s['tips_policy'] }}</textarea></label>
    <div class="row" style="gap:8px;margin-bottom:14px"><button type="button" class="btn btn-ghost btn-sm" data-policy-template>{{ __('Start from our template') }}</button></div>
    <button class="btn btn-primary">{{ __('Save') }}</button>
  </form>
</div>

<div class="card" style="margin-top:18px">
  <h2>{{ __('Tip the team: link and QR code') }}</h2>
  <p class="muted" style="margin-top:-4px">{{ __('Print it for tables, the counter or the bottom of bills. It’s also added to your thank-you emails and order pages while card tips are on.') }}</p>
  <div class="row" style="gap:18px;align-items:center;flex-wrap:wrap">
    <div data-qr="{{ route('public.tip', $r) }}" style="width:150px"></div>
    <div><input class="input" readonly value="{{ route('public.tip', $r) }}" onclick="this.select()" style="min-width:320px"> <button class="btn btn-ghost btn-sm" type="button" data-copy="{{ route('public.tip', $r) }}">{{ __('Copy') }}</button> <a class="btn btn-ghost btn-sm" href="{{ route('public.tip', $r) }}" target="_blank" rel="noopener">{{ __('Open') }}</a></div>
  </div>
</div>
@endsection
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" integrity="sha384-mZT2gIty7ZDdOGkxfP6joZcYdMW1Jvj9dRlfpTmaJAKKXTqzygtB22k7FLe+KZC1" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
document.querySelectorAll('[data-qr]').forEach(function (b) { if (!window.qrcode) { return; } var q = qrcode(0, 'M'); q.addData(b.getAttribute('data-qr')); q.make(); b.innerHTML = q.createSvgTag({ cellSize: 5, margin: 1, scalable: true }); });
(function () {
  var b = document.querySelector('[data-policy-template]'), t = document.querySelector('[data-policy]');
  if (b) { b.addEventListener('click', function () { if (!t.value.trim() || confirm('Replace what’s there with our template?')) { t.value = @json($policyTemplate); } }); }
})();
</script>
@endpush
