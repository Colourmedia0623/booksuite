@extends('layouts.app')
@section('title', $g->name)
@section('heading', $g->name)
@php $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $f = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x)); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.members', $r) }}">← Members</a>@endsection
@section('content')
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
<div class="mem-card">
  <div><small>{{ $m->plan->name }}</small><b>{{ $g->name }}</b><span>No. {{ $m->number }}{{ $m->starts_on ? ' · member since ' . $f($m->starts_on, 'j M Y') : '' }}</span></div>
  <div style="text-align:right"><span class="mem-st st-{{ $m->status }}">{{ \App\Models\Membership::STATUSES[$m->status] }}</span><small>{{ $m->renews_on ? ($m->auto_renew ? 'Renews ' : 'Ends ') . $f($m->renews_on, 'j M Y') : 'Not paid yet' }}</small></div>
</div>
<div class="grid-2" style="gap:18px;align-items:start">
  <div>
    <div class="card">
      <h2>Contact and account</h2>
      <div class="kv"><span>Email</span><b>{{ $g->email }}</b></div>
      <div class="kv"><span>Mobile</span><b>{{ $g->phone ?: '–' }}</b></div>
      <div class="kv"><span>Address</span><b>{{ trim(($g->address ? $g->address . ', ' : '') . ($g->town ? $g->town . ' ' : '') . $g->postcode) ?: '–' }}</b></div>
      <div class="kv"><span>Online account</span><b>{{ $g->hasAccount() ? 'Yes' . ($g->last_login_at ? ', last in ' . $f($g->last_login_at, 'j M') : '') : 'Not set up yet' }}</b></div>
      @if ($g->allergies)<div class="kv"><span>Health and allergies</span><b class="spa-med">{{ $g->allergies }}</b></div>@endif
      @if (Route::has('app.guests.show'))<p style="margin:10px 0 0"><a href="{{ route('app.guests.show', [$r, $g]) }}">Guest profile and visits</a></p>@endif
    </div>
    <div class="card">
      <h2>Payments</h2>
      @forelse ($m->payments as $p)<div class="kv"><span>{{ $f($p->created_at, 'j M Y') }} · {{ \App\Models\Membership::METHODS[$p->method] ?? $p->method }}{{ $p->note ? ' · ' . $p->note : '' }}<br><small class="muted">{{ $p->covers_from ? $f($p->covers_from, 'j M') . ' – ' . $f($p->covers_to, 'j M Y') : '' }}</small></span><b>{{ $mo($p->amount_pence) }}</b></div>@empty<p class="muted">No payments yet.</p>@endforelse
      <form method="post" action="{{ route('app.members.update', [$r, $m]) }}" class="row" style="gap:8px;align-items:flex-end;flex-wrap:wrap;margin-top:12px;border-top:1px solid var(--line);padding-top:12px">@csrf<input type="hidden" name="do" value="payment">
        <label class="field" style="margin:0"><span>Take a payment</span><input name="amount" inputmode="decimal" value="{{ number_format(($m->price_pence + ($m->status === 'pending' ? $m->plan->joining_pence : 0)) / 100, 2, '.', '') }}" style="width:110px"></label>
        <label class="field" style="margin:0"><span>Paid by</span><select name="method"><option value="card">Card</option><option value="cash">Cash</option><option value="bank">Bank transfer</option><option value="other">Other</option></select></label>
        <input name="note" placeholder="Note (optional)" maxlength="200">
        <button class="btn btn-primary btn-sm">Record payment</button>
      </form>
      <p class="muted" style="font-size:12.5px">Each payment adds one {{ $m->plan->period }} from when it was due.</p>
      <div class="row" style="gap:8px;flex-wrap:wrap">
        @if ($online && $m->pay_method !== 'staff')<form method="post" action="{{ route('app.members.update', [$r, $m]) }}">@csrf<input type="hidden" name="do" value="link"><button class="btn btn-ghost btn-sm">Email them a link to pay</button></form>@endif
        @if ($m->auto_renew && in_array($m->status, ['active', 'past_due', 'pending'], true))
          <form method="post" action="{{ route('app.members.update', [$r, $m]) }}" onsubmit="return confirm('Stop this membership renewing? They keep their benefits until it ends.')">@csrf<input type="hidden" name="do" value="cancel"><button class="btn btn-ghost btn-sm">Stop it renewing</button></form>
          <form method="post" action="{{ route('app.members.update', [$r, $m]) }}" onsubmit="return confirm('End this membership today?')">@csrf<input type="hidden" name="do" value="cancel"><input type="hidden" name="now" value="1"><button class="btn btn-ghost btn-sm danger">End it now</button></form>
        @else
          <form method="post" action="{{ route('app.members.update', [$r, $m]) }}">@csrf<input type="hidden" name="do" value="restart"><button class="btn btn-ghost btn-sm">Renew again</button></form>
        @endif
      </div>
    </div>
  </div>
  <div>
    <form class="card" method="post" action="{{ route('app.members.update', [$r, $m]) }}">@csrf
      <h2>Membership</h2>
      <div class="grid-2">
        <label class="field"><span>Plan</span><select name="plan_id">@foreach ($plans->push($m->plan)->unique('id') as $p)<option value="{{ $p->id }}" @selected($p->id === $m->membership_plan_id)>{{ $p->name }}</option>@endforeach</select></label>
        <label class="field"><span>Price per {{ $m->plan->period }}</span><input name="price" inputmode="decimal" value="{{ number_format($m->price_pence / 100, 2, '.', '') }}"></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>Pays</span><select name="pay_method">@foreach (\App\Models\Membership::PAY as $k => $l)<option value="{{ $k }}" @selected($m->pay_method === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>Paid up until</span><input type="date" name="renews_on" value="{{ $m->renews_on?->format('Y-m-d') }}"></label>
      </div>
      <label class="field"><span>Notes <small>(staff only)</small></span><textarea name="notes" rows="2">{{ $m->notes }}</textarea></label>
      @if ($m->stripe_subscription)<p class="muted" style="font-size:12.5px">Paid by card automatically through Stripe. A new price only applies to card payments once they’ve rejoined.</p>@endif
      <button class="btn btn-primary">Save</button>
    </form>
    <div class="card">
      <h2>What they get</h2>
      <ul style="margin:0;padding-left:18px;line-height:1.8">@foreach ($m->plan->benefits() as $b)<li>{{ $b }}</li>@endforeach</ul>
    </div>
    <div class="card">
      <h2>Recent bookings</h2>
      @forelse ($visits as $a)<div class="kv"><span>{{ $f($a->starts_at, 'D j M, H:i') }} · {{ $a->service?->name }}</span><b>{{ $a->price_pence ? $mo($a->price_pence) : 'Included' }}</b></div>@empty<p class="muted">None yet.</p>@endforelse
    </div>
  </div>
</div>
@endsection
