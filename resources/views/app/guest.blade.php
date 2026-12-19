@extends('layouts.app')
@section('title', $g->name)
@section('heading', $g->name)
@section('actions')<a class="btn btn-ghost" href="{{ route('app.guests', $restaurant) }}">← All guests</a>@endsection
@section('content')
@if ($blocked ?? null)
  <div class="notice notice-warn">
    @if ($blocked->reason === 'complaint')
      {{ $g->email }} marked one of our emails as spam on {{ $blocked->created_at->format(\App\Support\Region::fmt('j M Y')) }}, so BookSuite no longer emails this address.
    @else
      Emails to {{ $g->email }} bounced on {{ $blocked->created_at->format(\App\Support\Region::fmt('j M Y')) }} (the address doesn’t exist or won’t accept mail), so BookSuite no longer emails it. If the guest gives you a new address, update it below.
    @endif
  </div>
@endif
@php $m = fn ($p) => \App\Models\Booking::money((int) $p); $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); @endphp
@php
  $mo = $m; $fd = fn ($d, $x) => $d ? \Carbon\Carbon::parse($d)->format(\App\Support\Region::fmt($x)) : null;
  $since = collect([$g->created_at, $memberships->min('starts_on'), $ins['bookings']->min('starts_at'), $ins['stayList']->min('arrival'), $leisure->min('starts_at')])->filter()->map(fn ($d) => \Carbon\Carbon::parse($d))->min();
  $current = $memberships->first(fn ($x) => in_array($x->status, ['active', 'past_due', 'pending'], true));
  $premier = $ins['total'] >= 100000 || $ins['visits'] + $ins['stays'] >= 5;
  $tabs = ['insights' => 'Overview', 'details' => 'Details'];
  if ($r->allows('members')) { $tabs['membership'] = 'Membership'; }
  $tabs['tables'] = 'Tables (' . $ins['bookings']->count() . ')';
  if ($r->allows('stays') || $ins['stayList']->count()) { $tabs['stays'] = 'Stays (' . $ins['stayList']->count() . ')'; }
  if ($leisure->count() || $r->allows('leisure')) { $tabs['leisure'] = 'Spa & leisure (' . $leisure->count() . ')'; }
  if ($functions->count() || $r->allows('occasions')) { $tabs['events'] = 'Events (' . $functions->count() . ')'; }
  $tabs['spend'] = 'Payments';
  $tabs['linked'] = 'Linked' . ($dupes->count() + $elsewhere->count() ? ' (' . ($dupes->count() + $elsewhere->count()) . ')' : '');
@endphp
<div class="mp-meta">
  <span><small>Guest since</small> {{ $fd($since, 'j M Y') }}</span>
  <span><small>Last here</small> {{ $ins['last'] ? $fd($ins['last'], 'j M Y') : 'Not yet' }}</span>
  <span><small>Total spent</small> {{ $mo($ins['total']) }}</span>
  @if ($current)<span><small>Membership {{ $current->auto_renew ? 'renews' : 'ends' }}</small> {{ $fd($current->renews_on, 'j M Y') ?? 'Not paid yet' }}</span><span class="mem-st st-{{ $current->status }}">{{ $current->status === 'active' ? 'Member' : \App\Models\Membership::STATUSES[$current->status] }}</span>@endif
  @if ($premier)<span class="mem-st st-premier">Premier guest</span>@endif
  @foreach ((array) $g->tags as $t)<span class="mem-st">{{ $t }}</span>@endforeach
</div>
@if ($g->allergies)<p class="gallergy" style="margin:-6px 0 14px">{{ $g->allergies }}</p>@endif
<nav class="mp-tabs" data-gtabs role="tablist">@foreach ($tabs as $k => $l)<button type="button" role="tab" data-tab="{{ $k }}">{{ $l }}</button>@endforeach</nav>

<section data-pane="insights" class="mp-panel">
  <div class="grid-2" style="gap:18px;align-items:start;margin-bottom:16px">
    <div class="card">
      <h2>Contact</h2>
      <div class="kv"><span>Email</span>@if ($g->email)<a href="mailto:{{ $g->email }}">{{ $g->email }}</a>@else<b>–</b>@endif</div>
      <div class="kv"><span>Phone</span>@if ($g->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $g->phone) }}">{{ $g->phone }}</a>@else<b>–</b>@endif</div>
      <div class="kv"><span>Address</span><b>{{ trim(($g->address ? $g->address . ', ' : '') . ($g->town ? $g->town . ' ' : '') . $g->postcode) ?: '–' }}</b></div>
      <div class="kv"><span>Online account</span><b>{{ $g->hasAccount() ? 'Yes' . ($g->last_login_at ? ', last in ' . $fd($g->last_login_at, 'j M') : '') : 'Not set up' }}</b></div>
      <div class="kv"><span>News and offers</span><b>{{ $g->marketing_opt_in ? 'Signed up' : 'Not signed up' }}</b></div>
      @if ($g->birthday)<div class="kv"><span>Birthday</span><b>{{ $g->birthday->format(\App\Support\Region::fmt('j M')) }}</b></div>@endif
      @if ($g->notes)<p class="gnote" style="margin-top:10px">{{ \Illuminate\Support\Str::limit($g->notes, 240) }}</p>@endif
    </div>
    <div class="card">
      <h2>At a glance</h2>
      <div class="kv"><span>Visits</span><b>{{ $ins['visits'] }} · {{ $ins['covers'] }} covers</b></div>
      <div class="kv"><span>Stays</span><b>{{ $ins['stays'] }} · {{ $ins['nights'] }} nights</b></div>
      @if ($leisure->count())<div class="kv"><span>Spa and leisure</span><b>{{ $leisure->count() }}</b></div>@endif
      @if ($functions->count())<div class="kv"><span>Events</span><b>{{ $functions->count() }}</b></div>@endif
      <div class="kv"><span>Coming up</span><b>{{ $ins['upcoming'] ?: 'Nothing booked' }}</b></div>
      <div class="kv"><span>No-shows</span><b>{{ $ins['no_shows'] }}</b></div>
      @if ($current)<div class="kv"><span>Membership</span><b>{{ $current->plan->name }}</b></div>@endif
    </div>
  </div>
  <div class="grid-2" style="gap:18px;align-items:start">
    @php
      $book = $g->addresses()->get();
      $shopOrders = $g->email ? \App\Models\Order::where('restaurant_id', $g->restaurant_id)->whereRaw('LOWER(email) = ?', [strtolower($g->email)])->where(fn ($q) => $q->whereNotNull('shop_id')->orWhere('type', 'post'))->where('status', '!=', 'pending_payment')->withCount('parcels')->latest('id')->limit(10)->get() : collect();
    @endphp
    @if ($g->password || $book->count() || $shopOrders->count())
    <div class="card"><h2>Online account and addresses</h2>
      <div class="kv"><span>Account</span><b>{{ $g->password ? ($g->email_verified_at ? 'Open, email confirmed' : 'Made at checkout, waiting for them to confirm their email') : 'Not set up' }}</b></div>
      @if ($book->count())
        <p class="lbl" style="margin:10px 0 4px">Address book ({{ $book->count() }})</p>
        <ul style="margin:0 0 6px 18px;padding:0;font-size:14px">@foreach ($book as $a)<li>{{ $a->label ? $a->label . ': ' : '' }}{{ implode(', ', array_filter([$a->name, $a->address, $a->town, $a->county, $a->postcode])) }}@if ($a->is_default) <span class="badge">Usual</span>@endif</li>@endforeach</ul>
      @endif
      @if ($shopOrders->count())
        <p class="lbl" style="margin:10px 0 4px">Shop orders</p>
        <ul style="margin:0 0 0 18px;padding:0;font-size:14px">@foreach ($shopOrders as $so)<li><a href="{{ route('app.shop-orders', [$restaurant, 'tab' => $so->status === 'cancelled' ? 'cancelled' : ($so->dispatched_at || $so->status === 'done' ? 'sent' : ($so->packed_at ? 'packed' : 'pack'))]) }}#order-{{ $so->id }}">Order #{{ $so->number }}</a> · {{ $so->created_at->format('j M Y') }} · {{ \App\Models\Booking::money($so->total_pence) }}@if ($so->parcels_count) · {{ $so->parcels_count }} sub-orders @endif</li>@endforeach</ul>
      @endif
    </div>
    @endif
    <div class="card"><h2>Where the money goes</h2>
      <table class="dtable" style="width:100%"><tr><td>Restaurant and bar (paid bills)</td><td align="right">{{ $mo($ins['dining']) }}</td></tr>@if ($ins['rooms'] || $r->allows('stays'))<tr><td>Rooms</td><td align="right">{{ $mo($ins['rooms']) }}</td></tr>@endif<tr><td>Online orders</td><td align="right">{{ $mo($ins['orders']) }}</td></tr><tr><td>Average bill</td><td align="right">{{ $mo($ins['avg_bill']) }}</td></tr></table></div>
    <div class="card"><h2>How they book</h2>
      @forelse ($ins['sources'] as $src => $n)<div class="kv"><span>{{ $src }}</span><b>{{ $n }}</b></div>@empty<p class="muted">No bookings yet.</p>@endforelse</div>
  </div>
</section>
<section data-pane="details" class="mp-panel" hidden><div class="card">
  <form method="post" action="{{ route('app.guests.update', [$restaurant, $g]) }}">@csrf
    <label class="field"><span>Name</span><input name="name" value="{{ $g->name }}" required></label>
    <div class="grid-2">
      <label class="field"><span>Email</span><input type="email" name="email" value="{{ $g->email }}"></label>
      <label class="field"><span>Phone</span><input name="phone" value="{{ $g->phone }}"></label>
    </div>
    <div class="field"><span>Tags</span>
      <div style="display:flex;flex-wrap:wrap;gap:8px">
        @foreach (array_unique(array_merge(\App\Models\Guest::TAGS, $g->tags ?? [])) as $t)
          <label class="check" style="margin:0"><input type="checkbox" name="tags[]" value="{{ $t }}" @checked(in_array($t, $g->tags ?? []))> <span class="tag tag-{{ $t }}">{{ $t }}</span></label>
        @endforeach
      </div>
      <input class="input" name="new_tag" placeholder="Add your own tag" maxlength="30" style="margin-top:8px">
    </div>
    <label class="field"><span>Allergies and dietary needs <small>(shown in red on every booking)</small></span><input name="allergies" value="{{ $g->allergies }}" maxlength="500" placeholder="e.g. Nut allergy (severe), coeliac"></label>
    <label class="field"><span>Notes <small>(staff only: preferences, favourite table)</small></span><textarea name="notes" rows="4">{{ $g->notes }}</textarea></label>
    <div class="grid-3">
      <label class="field"><span>Birthday</span><input type="date" name="birthday" value="{{ $g->birthday?->format('Y-m-d') }}"></label>
      <label class="field"><span>Anniversary</span><input type="date" name="anniversary" value="{{ $g->anniversary?->format('Y-m-d') }}"></label>
      <label class="field"><span>Town</span><input name="town" maxlength="80" value="{{ $g->town }}"></label>
    </div>
    <label class="check"><input type="checkbox" name="marketing_opt_in" value="1" @checked($g->marketing_opt_in)> Happy to receive news and offers</label>
    <button class="btn btn-primary">Save guest</button>
  </form>
    </div>@if (auth()->user()->can_($restaurant, 'manager'))
<div class="card" style="margin-top:18px">
  <h2>Their data</h2>
  <p class="muted" style="margin-top:0">If this guest asks what you hold about them, or asks you to delete it, you have one month to reply.</p>
  <div class="row" style="gap:8px;flex-wrap:wrap">
    <a class="btn btn-ghost" href="{{ route('app.guests.data', [$restaurant, $g]) }}">Download everything we hold</a>
    <form method="post" action="{{ route('app.guests.forget', [$restaurant, $g]) }}" onsubmit="return confirm('Remove this guest’s name, email, phone, notes and allergies from everything? This can’t be undone.')">@csrf<button class="btn btn-danger">Delete their personal details</button></form>
  </div>
</div>
@endif
</section>
@if ($r->allows('members'))
<section data-pane="membership" class="mp-panel" hidden>
  <div class="mp-headrow"><h2>{{ $current ? 'Current membership' : 'Membership' }}</h2>
    @if ($plans->count() && $g->email)<button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('mp-new').showModal()">New membership</button>@endif</div>
  @if ($current)
    @include('partials.member-card', ['m' => $current, 'manage' => false, 'r' => $r])
  @else
    <div class="card"><p class="muted" style="margin:0">{{ $g->name }} isn’t a member.{{ $g->email ? '' : ' Add an email address in Details to make them one.' }}</p></div>
  @endif
  @php $prev = $memberships->reject(fn ($x) => $current && $x->id === $current->id); @endphp
  @if ($prev->count())
    <h2 class="mp-h2">Previous memberships</h2>
    @foreach ($prev as $h)@include('partials.member-card', ['m' => $h, 'manage' => false, 'r' => $r])@endforeach
  @endif
</section>
@endif
<section data-pane="tables" class="mp-panel" hidden><div class="card"><table class="dtable" style="width:100%">
      @forelse ($ins['bookings'] as $b)<tr><td><a href="{{ route('app.bookings.show', [$r, $b]) }}">{{ $b->starts_at->format(\App\Support\Region::fmt('D j M Y, H:i')) }}</a></td><td>{{ $b->who() }}</td><td>{{ \App\Models\Booking::SOURCES[$b->source] ?? $b->source }}</td><td><span class="badge badge-{{ $b->status }}">{{ $b->statusLabel() }}</span></td></tr>
      @empty<tr><td class="muted">No table bookings yet.</td></tr>@endforelse
    </table></div></section>
<section data-pane="stays" class="mp-panel" hidden><div class="card"><table class="dtable" style="width:100%">
      @forelse ($ins['stayList'] as $s)<tr><td>@if ($r->allows('stays'))<a href="{{ route('app.stays.show', [$r, $s]) }}">{{ $s->dates() }}</a>@else{{ $s->dates() }}@endif</td><td>{{ $s->unit?->name ?? $s->type?->name }}</td><td>{{ $m($s->total_pence) }}</td><td><span class="badge">{{ \App\Models\Stay::STATUSES[$s->status] ?? $s->status }}</span></td></tr>
      @empty<tr><td class="muted">No stays yet.</td></tr>@endforelse
    </table></div></section>
<section data-pane="leisure" class="mp-panel" hidden><div class="card"><table class="dtable" style="width:100%">
  @forelse ($leisure as $a)<tr><td><a href="{{ route('app.spa', [$r, 'day' => $a->starts_at->format('Y-m-d'), 'area' => $a->area]) }}">{{ $a->starts_at->format(\App\Support\Region::fmt('D j M Y, H:i')) }}</a></td><td>{{ $a->service?->name }}{{ $a->people > 1 ? ' · ' . $a->people . ' people' : '' }}</td><td>{{ \App\Support\Leisure::AREAS[$a->area][0] ?? '' }}</td><td><span class="badge">{{ \App\Models\SpaAppointment::STATUSES[$a->status] ?? $a->status }}</span></td><td align="right">{{ $a->price_pence ? $mo($a->price_pence) : '' }}</td></tr>
  @empty<tr><td class="muted">No spa, golf or leisure bookings yet.</td></tr>@endforelse
</table></div></section>
<section data-pane="events" class="mp-panel" hidden><div class="card"><table class="dtable" style="width:100%">
  @forelse ($functions as $fx)<tr><td>@if ($r->allows('occasions'))<a href="{{ route('app.functions.show', [$r, $fx]) }}">{{ $fd($fx->date, 'D j M Y') }}</a>@else{{ $fd($fx->date, 'D j M Y') }}@endif</td><td>{{ $fx->title }}</td><td>{{ $fx->guests }} guests</td><td><span class="fn-st st-{{ $fx->status }}">{{ $fx->statusLabel() }}</span></td><td align="right">{{ $mo($fx->total()) }}</td></tr>
  @empty<tr><td class="muted">No weddings, conferences or functions yet.</td></tr>@endforelse
</table></div></section>
<section data-pane="spend" class="mp-panel" hidden><div class="card">
      <h3 style="margin-top:0">Bills</h3>
      <table class="dtable" style="width:100%">@forelse ($ins['bills'] as $c)<tr><td>{{ $c->closed_at?->timezone($r->timezone)->format(\App\Support\Region::fmt('D j M Y')) }}</td><td>Bill #{{ $c->number }} · {{ $c->items->where('status', '!=', 'void')->sum('qty') }} items</td><td align="right">{{ $m($c->total()) }}</td></tr>@empty<tr><td class="muted">No bills linked to their bookings yet. Bills are linked when the till opens them from the booking.</td></tr>@endforelse</table>
      @if ($ins['orderList']->count())<h3>Online orders</h3><table class="dtable" style="width:100%">@foreach ($ins['orderList'] as $o)<tr><td>{{ $o->placed_at?->timezone($r->timezone)->format(\App\Support\Region::fmt('D j M Y')) }}</td><td>{{ $o->label() }}</td><td align="right">{{ $o->total() }}</td></tr>@endforeach</table>@endif
    </div></section>
<section data-pane="linked" class="mp-panel" hidden><div class="card">
      <h3 style="margin-top:0">Possible duplicates here</h3>
      @forelse ($dupes as $d)
        <div class="row stayrow"><span><a href="{{ route('app.guests.show', [$r, $d]) }}"><b>{{ $d->name }}</b></a><br><small class="muted">{{ collect([$d->email, $d->phone])->filter()->implode(' · ') }} · {{ $d->why }} · {{ $d->visits }} visit{{ $d->visits === 1 ? '' : 's' }}</small></span>
          @if ($mgr)<form method="post" action="{{ route('app.guests.merge', [$r, $g, $d]) }}" onsubmit="return confirm('Merge {{ addslashes($d->name) }} into this profile? Their bookings and stays move here and the other profile is removed.')">@csrf<button class="btn btn-ghost btn-sm">Merge into this profile</button></form>@endif</div>
      @empty<p class="muted">None found.</p>@endforelse
      @if ($r->group_id)
        <h3>At your other sites</h3>
        @forelse ($elsewhere as $e)<div class="row stayrow"><span><b>{{ $e->restaurant->name }}</b><br><small class="muted">{{ $e->name }} · {{ $e->visits }} visit{{ $e->visits === 1 ? '' : 's' }}{{ $e->last_visit_at ? ' · last ' . $e->last_visit_at->format(\App\Support\Region::fmt('j M Y')) : '' }}</small></span>@if (auth()->user()->can_($e->restaurant, 'staff'))<a class="btn btn-ghost btn-sm" href="{{ route('app.guests.show', [$e->restaurant, $e]) }}">Open</a>@endif</div>@empty<p class="muted">Not found at the group’s other sites.</p>@endforelse
      @endif
    </div></section>
@if ($r->allows('members') && $plans->count() && $g->email)
<dialog class="spa-dlg" id="mp-new">
  <form method="post" action="{{ route('app.members.store', $r) }}">@csrf
    <input type="hidden" name="name" value="{{ $g->name }}"><input type="hidden" name="email" value="{{ $g->email }}"><input type="hidden" name="phone" value="{{ $g->phone }}">
    <div class="row" style="justify-content:space-between"><h2 style="margin:0">New membership for {{ $g->name }}</h2><button type="button" class="btn btn-ghost btn-sm" onclick="this.closest('dialog').close()" aria-label="Close">×</button></div>
    @if ($current)<p class="muted" style="font-size:13px">They already have a membership. Stop it renewing first if this one replaces it.</p>@endif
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
@endif
<script>
(function () {
  var nav = document.querySelector('[data-gtabs]'); if (!nav) { return; }
  function show(k) {
    document.querySelectorAll('[data-pane]').forEach(function (p) { p.hidden = p.dataset.pane !== k; });
    nav.querySelectorAll('[data-tab]').forEach(function (a) { a.classList.toggle('on', a.dataset.tab === k); });
  }
  nav.addEventListener('click', function (e) { var a = e.target.closest('[data-tab]'); if (!a) { return; } e.preventDefault(); show(a.dataset.tab); history.replaceState(null, '', '#' + a.dataset.tab); });
  var want = (location.hash || '#insights').slice(1);
  show(nav.querySelector('[data-tab="' + want + '"]') ? want : 'insights');
})();
</script>

@endsection
