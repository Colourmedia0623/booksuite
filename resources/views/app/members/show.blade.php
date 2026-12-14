@extends('layouts.app')
@section('title', $g->name)
@section('heading', $g->name)
@php
  $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $f = fn ($d, $x) => $d ? \Carbon\Carbon::parse($d)->format(\App\Support\Region::fmt($x)) : null;
  $payShort = ['card' => 'Card, taken automatically', 'link' => 'Pays online by link', 'staff' => 'Pays at reception'];
  $length = fn ($x) => $x->plan?->period === 'year' ? '12 months' : 'Monthly, rolling';
  $live = in_array($m->status, ['active', 'past_due', 'pending'], true);
  $tabs = ['overview' => 'Overview', 'membership' => 'Membership', 'bookings' => 'Bookings', 'payments' => 'Payments', 'notes' => 'Notes'];
  $tab = array_key_exists(request('tab'), $tabs) ? request('tab') : 'membership';
@endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.members', $r) }}">← Members</a>@if (Route::has('app.guests.show'))<a class="btn btn-ghost" href="{{ route('app.guests.show', [$r, $g]) }}">Guest profile</a>@endif @endsection
@section('content')
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
<div class="mp-meta">
  @if ($since)<span><small>Guest since</small> {{ $f($since, 'j M Y') }}</span>@endif
  <span><small>Membership {{ $m->auto_renew ? 'renews' : 'ends' }}</small> {{ $f($m->renews_on, 'j M Y') ?? 'Not paid yet' }}</span>
  <span><small>No.</small> {{ $m->number }}</span>
  <span class="mem-st st-{{ $m->status }}">{{ $m->status === 'active' ? 'Member' : \App\Models\Membership::STATUSES[$m->status] }}</span>
</div>
<nav class="mp-tabs" role="tablist">@foreach ($tabs as $k => $l)<button type="button" role="tab" class="{{ $tab === $k ? 'on' : '' }}" data-mptab="{{ $k }}">{{ $l }}</button>@endforeach</nav>

{{-- Membership --}}
<section class="mp-panel" data-mppanel="membership" @if ($tab !== 'membership') hidden @endif>
  <div class="mp-headrow"><h2>{{ $live ? 'Current membership' : 'Membership' }}</h2>
    <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('mp-new').showModal()">New membership</button></div>
  <div class="mp-card">
    <div class="mp-card-top"><b>@include('partials.icon', ['name' => 'card']) {{ $m->plan->name }}</b>
      <span class="row" style="gap:8px"><span class="mem-st st-{{ $m->status }}">{{ \App\Models\Membership::STATUSES[$m->status] }}</span><button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('mp-edit').showModal()">Change</button></span></div>
    <div class="mp-grid">
      <div><small>Membership type</small><span>{{ $m->plan->name }}</span></div>
      <div><small>Contract length</small><span>{{ $length($m) }}</span></div>
      <div><small>Start date</small><span>{{ $f($m->starts_on, 'd/m/Y') ?? '–' }}</span></div>
      <div><small>{{ $m->auto_renew ? 'Paid up until' : 'Expiry date' }}</small><span>{{ $f($m->renews_on, 'd/m/Y') ?? '–' }}</span></div>
      <div><small>Auto-renewal</small><span class="mp-dot {{ $m->auto_renew && $live ? 'on' : '' }}">{{ $m->auto_renew && $live ? 'On' : 'Off' }}</span></div>
      <div><small>Next payment date</small><span>{{ $m->auto_renew && $live ? ($f($m->status === 'pending' ? now() : $m->renews_on, 'd/m/Y')) : 'None' }}</span></div>
      <div><small>Payment method</small><span>{{ $payShort[$m->pay_method] ?? $m->pay_method }}</span></div>
      <div><small>Next payment value</small><span>{{ $m->auto_renew && $live ? $mo($m->price_pence + ($m->status === 'pending' ? $m->plan->joining_pence : 0)) : '–' }}</span></div>
    </div>
    <div class="mp-actions">
      @if ($online && $m->pay_method !== 'staff' && $live)<form method="post" action="{{ route('app.members.update', [$r, $m]) }}">@csrf<input type="hidden" name="do" value="link"><button class="btn btn-ghost btn-sm">Email a link to pay</button></form>@endif
      @if ($m->auto_renew && $live)
        <form method="post" action="{{ route('app.members.update', [$r, $m]) }}" onsubmit="return confirm('Stop this membership renewing? They keep their benefits until it ends.')">@csrf<input type="hidden" name="do" value="cancel"><button class="btn btn-ghost btn-sm">Stop it renewing</button></form>
        <form method="post" action="{{ route('app.members.update', [$r, $m]) }}" onsubmit="return confirm('End this membership today?')">@csrf<input type="hidden" name="do" value="cancel"><input type="hidden" name="now" value="1"><button class="btn btn-ghost btn-sm danger">End it now</button></form>
      @else
        <form method="post" action="{{ route('app.members.update', [$r, $m]) }}">@csrf<input type="hidden" name="do" value="restart"><button class="btn btn-ghost btn-sm">Renew again</button></form>
      @endif
    </div>
  </div>
  @if ($m->plan->benefits())
    <div class="card"><h2>What they get</h2><ul style="margin:0;padding-left:18px;line-height:1.8">@foreach ($m->plan->benefits() as $b)<li>{{ $b }}</li>@endforeach</ul></div>
  @endif
  @if ($history->count())
    <h2 class="mp-h2">Previous memberships</h2>
    @foreach ($history as $h)
      @php $last = $h->payments->first(); @endphp
      <div class="mp-card mp-old">
        <div class="mp-card-top"><b>@include('partials.icon', ['name' => 'card']) <a href="{{ route('app.members.show', [$r, $h]) }}">{{ $h->plan->name }}</a></b><span class="mem-st st-{{ $h->status }}">{{ \App\Models\Membership::STATUSES[$h->status] }}</span></div>
        <div class="mp-grid">
          <div><small>Membership type</small><span>{{ $h->plan->name }}</span></div>
          <div><small>Contract length</small><span>{{ $length($h) }}</span></div>
          <div><small>Start date</small><span>{{ $f($h->starts_on, 'd/m/Y') ?? '–' }}</span></div>
          <div><small>Expiry date</small><span>{{ $f($h->renews_on, 'd/m/Y') ?? '–' }}</span></div>
          <div><small>Final payment</small><span>{{ $last ? $f($last->created_at, 'd/m/Y') : 'None' }}</span></div>
          <div><small>Payment method</small><span>{{ $last ? (\App\Models\Membership::METHODS[$last->method] ?? $last->method) : ($payShort[$h->pay_method] ?? '–') }}</span></div>
          <div><small>Final payment value</small><span>{{ $mo($last?->amount_pence ?? 0) }}</span></div>
          <div><small>Ended</small><span>{{ $f($h->cancelled_at ?? ($h->status === 'lapsed' ? $h->renews_on : null), 'd/m/Y') ?? '–' }}</span></div>
        </div>
      </div>
    @endforeach
  @endif
</section>

{{-- Overview --}}
<section class="mp-panel" data-mppanel="overview" @if ($tab !== 'overview') hidden @endif>
  <div class="grid-2" style="gap:18px;align-items:start">
    <div class="card">
      <h2>Contact and account</h2>
      <div class="kv"><span>Email</span><b>{{ $g->email }}</b></div>
      <div class="kv"><span>Mobile</span><b>{{ $g->phone ?: '–' }}</b></div>
      <div class="kv"><span>Address</span><b>{{ trim(($g->address ? $g->address . ', ' : '') . ($g->town ? $g->town . ' ' : '') . $g->postcode) ?: '–' }}</b></div>
      <div class="kv"><span>Online account</span><b>{{ $g->hasAccount() ? 'Yes' . ($g->last_login_at ? ', last in ' . $f($g->last_login_at, 'j M') : '') : 'Not set up yet' }}</b></div>
      @if ($g->allergies)<div class="kv"><span>Health and allergies</span><b class="spa-med">{{ $g->allergies }}</b></div>@endif
    </div>
    <div class="card">
      <h2>At a glance</h2>
      <div class="kv"><span>Plan</span><b>{{ $m->plan->name }}, {{ $mo($m->price_pence) }} {{ $m->plan->period === 'year' ? 'a year' : 'a month' }}</b></div>
      <div class="kv"><span>Paid in all</span><b>{{ $mo($allPayments->sum('amount_pence')) }}</b></div>
      <div class="kv"><span>Visits booked</span><b>{{ $visits->count() }}</b></div>
      @if ($tables->count())<div class="kv"><span>Table bookings</span><b>{{ $tables->count() }}</b></div>@endif
      @if ($stays->count())<div class="kv"><span>Stays</span><b>{{ $stays->count() }}</b></div>@endif
    </div>
  </div>
</section>

{{-- Bookings --}}
<section class="mp-panel" data-mppanel="bookings" @if ($tab !== 'bookings') hidden @endif>
  <div class="card">
    <h2>Spa, golf and leisure</h2>
    @forelse ($visits as $a)<div class="kv"><span>{{ $f($a->starts_at, 'D j M Y, H:i') }} · {{ $a->service?->name }} <small class="muted">{{ \App\Models\SpaAppointment::STATUSES[$a->status] ?? '' }}</small></span><b>{{ $a->price_pence ? $mo($a->price_pence) : 'Included' }}</b></div>@empty<p class="muted">None yet.</p>@endforelse
  </div>
  @if ($tables->count())
  <div class="card">
    <h2>Tables</h2>
    @foreach ($tables as $b)<div class="kv"><span>{{ $f($b->starts_at, 'D j M Y, H:i') }} · {{ $b->party }} {{ $b->party === 1 ? 'person' : 'people' }}</span><a href="{{ route('app.diary', [$r, 'day' => $b->starts_at->format('Y-m-d'), 'open' => $b->id]) }}">Open</a></div>@endforeach
  </div>
  @endif
  @if ($stays->count())
  <div class="card">
    <h2>Stays</h2>
    @foreach ($stays as $s)<div class="kv"><span>{{ $f($s->arrival, 'D j M Y') }} · {{ $s->unit?->name }}</span><b>{{ ucfirst(str_replace('_', ' ', $s->status)) }}</b></div>@endforeach
  </div>
  @endif
</section>

{{-- Payments --}}
<section class="mp-panel" data-mppanel="payments" @if ($tab !== 'payments') hidden @endif>
  <div class="card">
    <h2>Payments</h2>
    <table class="dtable">
      <thead><tr><th>Date</th><th>Membership</th><th>Covers</th><th>Paid by</th><th class="num">Amount</th></tr></thead>
      @forelse ($allPayments as $p)
        <tr><td>{{ $f($p->created_at, 'd/m/Y') }}</td><td>{{ $p->membership?->plan?->name }}{{ $p->note ? ' · ' . $p->note : '' }}</td><td>{{ $p->covers_from ? $f($p->covers_from, 'j M') . ' – ' . $f($p->covers_to, 'j M Y') : '–' }}</td><td>{{ \App\Models\Membership::METHODS[$p->method] ?? $p->method }}</td><td class="num">{{ $mo($p->amount_pence) }}</td></tr>
      @empty
        <tr><td colspan="5" class="muted">No payments yet.</td></tr>
      @endforelse
    </table>
    <form method="post" action="{{ route('app.members.update', [$r, $m]) }}" class="row" style="gap:8px;align-items:flex-end;flex-wrap:wrap;margin-top:12px;border-top:1px solid var(--line);padding-top:12px">@csrf<input type="hidden" name="do" value="payment">
      <label class="field" style="margin:0"><span>Take a payment</span><input name="amount" inputmode="decimal" value="{{ number_format(($m->price_pence + ($m->status === 'pending' ? $m->plan->joining_pence : 0)) / 100, 2, '.', '') }}" style="width:110px"></label>
      <label class="field" style="margin:0"><span>Paid by</span><select name="method"><option value="card">Card</option><option value="cash">Cash</option><option value="bank">Bank transfer</option><option value="other">Other</option></select></label>
      <input name="note" placeholder="Note (optional)" maxlength="200">
      <button class="btn btn-primary btn-sm">Record payment</button>
    </form>
    <p class="muted" style="font-size:12.5px">Each payment adds one {{ $m->plan->period }} from when it was due.</p>
  </div>
</section>

{{-- Notes --}}
<section class="mp-panel" data-mppanel="notes" @if ($tab !== 'notes') hidden @endif>
  <form class="card" method="post" action="{{ route('app.members.update', [$r, $m]) }}">@csrf
    <input type="hidden" name="plan_id" value="{{ $m->membership_plan_id }}"><input type="hidden" name="pay_method" value="{{ $m->pay_method }}"><input type="hidden" name="price" value="{{ number_format($m->price_pence / 100, 2, '.', '') }}">
    <h2>Notes</h2>
    <label class="field"><span>Staff only</span><textarea name="notes" rows="6">{{ $m->notes }}</textarea></label>
    <button class="btn btn-primary">Save</button>
  </form>
</section>

<dialog class="spa-dlg" id="mp-edit">
  <form method="post" action="{{ route('app.members.update', [$r, $m]) }}">@csrf
    <div class="row" style="justify-content:space-between"><h2 style="margin:0">Change the membership</h2><button type="button" class="btn btn-ghost btn-sm" onclick="this.closest('dialog').close()" aria-label="Close">×</button></div>
    <div class="grid-2">
      <label class="field"><span>Plan</span><select name="plan_id">@foreach ($plans->concat([$m->plan])->unique('id') as $p)<option value="{{ $p->id }}" @selected($p->id === $m->membership_plan_id)>{{ $p->name }}</option>@endforeach</select></label>
      <label class="field"><span>Price per {{ $m->plan->period }}</span><input name="price" inputmode="decimal" value="{{ number_format($m->price_pence / 100, 2, '.', '') }}"></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>Pays</span><select name="pay_method">@foreach (\App\Models\Membership::PAY as $k => $l)<option value="{{ $k }}" @selected($m->pay_method === $k)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>Paid up until</span><input type="date" name="renews_on" value="{{ $m->renews_on?->format('Y-m-d') }}"></label>
    </div>
    <input type="hidden" name="notes" value="{{ $m->notes }}">
    @if ($m->stripe_subscription)<p class="muted" style="font-size:12.5px">Paid by card automatically through Stripe. A new price only applies to card payments once they’ve rejoined.</p>@endif
    <div class="row" style="justify-content:flex-end"><button class="btn btn-primary">Save</button></div>
  </form>
</dialog>

<dialog class="spa-dlg" id="mp-new">
  <form method="post" action="{{ route('app.members.store', $r) }}">@csrf
    <input type="hidden" name="name" value="{{ $g->name }}"><input type="hidden" name="email" value="{{ $g->email }}"><input type="hidden" name="phone" value="{{ $g->phone }}">
    <div class="row" style="justify-content:space-between"><h2 style="margin:0">New membership for {{ $g->name }}</h2><button type="button" class="btn btn-ghost btn-sm" onclick="this.closest('dialog').close()" aria-label="Close">×</button></div>
    @if ($live)<p class="muted" style="font-size:13px">They already have a {{ strtolower(\App\Models\Membership::STATUSES[$m->status]) }} membership. Stop it renewing first if this one replaces it.</p>@endif
    <div class="grid-2">
      <label class="field"><span>Plan</span><select name="plan_id">@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}, {{ $mo($p->price_pence) }} {{ $p->period === 'year' ? 'a year' : 'a month' }}</option>@endforeach</select></label>
      <label class="field"><span>Pays</span><select name="pay">@foreach (\App\Models\Membership::PAY as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
    </div>
    <label class="check"><input type="checkbox" name="paid_now" value="1"> They’ve paid now</label>
    <div class="grid-2"><label class="field"><span>Amount</span><input name="amount" inputmode="decimal" placeholder="Plan price"></label><label class="field"><span>Paid by</span><select name="method"><option value="card">Card</option><option value="cash">Cash</option><option value="bank">Bank transfer</option><option value="other">Other</option></select></label></div>
    @if ($online)<label class="check"><input type="checkbox" name="send_link" value="1" checked> Otherwise, email them a link to pay</label>@endif
    <div class="row" style="justify-content:flex-end;margin-top:10px"><button class="btn btn-primary">Add membership</button></div>
  </form>
</dialog>
<script>
document.querySelectorAll('[data-mptab]').forEach(function (b) {
  b.addEventListener('click', function () {
    var k = b.dataset.mptab;
    document.querySelectorAll('[data-mptab]').forEach(function (x) { x.classList.toggle('on', x === b); });
    document.querySelectorAll('[data-mppanel]').forEach(function (p) { p.hidden = p.dataset.mppanel !== k; });
    var u = new URL(location.href); u.searchParams.set('tab', k); history.replaceState(null, '', u);
  });
});
</script>
@endsection
