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
<div class="gprofile">
  <aside class="card gcard">
    <div class="gavatar">{{ strtoupper(mb_substr($g->name, 0, 1)) }}{{ strtoupper(mb_substr(trim(strstr($g->name, ' ') ?: ''), 0, 1)) }}</div>
    <h2>{{ $g->name }}</h2>
    <p class="muted" style="margin:0;font-size:12.5px">Guest #{{ $g->id }}{{ $g->town ? ' · ' . $g->town : '' }}</p>
    <div class="staytags" style="justify-content:center;margin:8px 0">@if ($ins['total'] >= 100000 || $ins['visits'] + $ins['stays'] >= 5)<span class="vip">Premier guest</span>@endif @foreach ((array) $g->tags as $t)<span>{{ $t }}</span>@endforeach</div>
    <div class="gbox"><div><b>{{ $m($ins['total']) }}</b><small>Total spent</small></div><div><b>{{ $ins['visits'] }}</b><small>Visits</small></div><div><b>{{ $ins['nights'] }}</b><small>Nights</small></div></div>
    <div class="gcontact">@if ($g->email)<a href="mailto:{{ $g->email }}">{{ $g->email }}</a>@endif @if ($g->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $g->phone) }}">{{ $g->phone }}</a>@endif</div>
    @if ($g->allergies)<p class="gallergy">{{ $g->allergies }}</p>@endif
    @if ($g->notes)<p class="gnote">{{ \Illuminate\Support\Str::limit($g->notes, 160) }}</p>@endif
    <p class="muted" style="font-size:12.5px;margin:6px 0 0">{{ $g->marketing_opt_in ? 'Happy to hear news and offers' : 'Not signed up to news' }}@if ($g->birthday) · Birthday {{ $g->birthday->format(\App\Support\Region::fmt('j M')) }}@endif</p>
  </aside>
  <div>
    <nav class="tabs gtabs" data-gtabs>
      @foreach (['insights' => 'Insights', 'details' => 'Details', 'tables' => 'Tables (' . $ins['bookings']->count() . ')', 'stays' => 'Stays (' . $ins['stayList']->count() . ')', 'spend' => 'Spending', 'linked' => 'Linked profiles' . ($dupes->count() + $elsewhere->count() ? ' (' . ($dupes->count() + $elsewhere->count()) . ')' : '')] as $k => $l)
        @if ($k !== 'stays' || $r->allows('stays') || $ins['stayList']->count())<a href="#{{ $k }}" data-tab="{{ $k }}">{{ $l }}</a>@endif
      @endforeach
    </nav>
    <section data-pane="insights">
      <div class="stats">
        <div class="stat stat-1"><b>{{ $m($ins['total']) }}</b><span>Total spent</span></div>
        <div class="stat stat-2"><b>{{ $ins['visits'] }}</b><span>Visits · {{ $ins['covers'] }} covers</span></div>
        <div class="stat stat-3"><b>{{ $ins['stays'] }}</b><span>Stays · {{ $ins['nights'] }} nights</span></div>
        <div class="stat stat-4"><b>{{ $ins['last'] ? \Carbon\Carbon::parse($ins['last'])->format(\App\Support\Region::fmt('j M Y')) : '—' }}</b><span>Last here{{ $ins['upcoming'] ? ' · ' . $ins['upcoming'] . ' coming up' : '' }}</span></div>
      </div>
      <div class="grid-2" style="gap:14px;align-items:start">
        <div class="card"><h3 style="margin-top:0">Where the money goes</h3>
          <table class="dtable" style="width:100%"><tr><td>Restaurant and bar (paid bills)</td><td align="right">{{ $m($ins['dining']) }}</td></tr>@if ($ins['rooms'] || $r->allows('stays'))<tr><td>Rooms</td><td align="right">{{ $m($ins['rooms']) }}</td></tr>@endif<tr><td>Online orders</td><td align="right">{{ $m($ins['orders']) }}</td></tr><tr><td>Average bill</td><td align="right">{{ $m($ins['avg_bill']) }}</td></tr><tr><td>No-shows</td><td align="right">{{ $ins['no_shows'] }}</td></tr></table></div>
        <div class="card"><h3 style="margin-top:0">How they book</h3>
          @forelse ($ins['sources'] as $src => $n)<div class="row" style="justify-content:space-between;padding:5px 0;border-bottom:1px solid var(--line)"><span>{{ $src }}</span><b>{{ $n }}</b></div>@empty<p class="muted">No bookings yet.</p>@endforelse</div>
      </div>
    </section>
    <section data-pane="details" hidden><div class="card">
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
    </div></section>
    <section data-pane="tables" hidden><div class="card"><table class="dtable" style="width:100%">
      @forelse ($ins['bookings'] as $b)<tr><td><a href="{{ route('app.bookings.show', [$r, $b]) }}">{{ $b->starts_at->format(\App\Support\Region::fmt('D j M Y, H:i')) }}</a></td><td>{{ $b->who() }}</td><td>{{ \App\Models\Booking::SOURCES[$b->source] ?? $b->source }}</td><td><span class="badge badge-{{ $b->status }}">{{ $b->statusLabel() }}</span></td></tr>
      @empty<tr><td class="muted">No table bookings yet.</td></tr>@endforelse
    </table></div></section>
    <section data-pane="stays" hidden><div class="card"><table class="dtable" style="width:100%">
      @forelse ($ins['stayList'] as $s)<tr><td>@if ($r->allows('stays'))<a href="{{ route('app.stays.show', [$r, $s]) }}">{{ $s->dates() }}</a>@else{{ $s->dates() }}@endif</td><td>{{ $s->unit?->name ?? $s->type?->name }}</td><td>{{ $m($s->total_pence) }}</td><td><span class="badge">{{ \App\Models\Stay::STATUSES[$s->status] ?? $s->status }}</span></td></tr>
      @empty<tr><td class="muted">No stays yet.</td></tr>@endforelse
    </table></div></section>
    <section data-pane="spend" hidden><div class="card">
      <h3 style="margin-top:0">Bills</h3>
      <table class="dtable" style="width:100%">@forelse ($ins['bills'] as $c)<tr><td>{{ $c->closed_at?->timezone($r->timezone)->format(\App\Support\Region::fmt('D j M Y')) }}</td><td>Bill #{{ $c->number }} · {{ $c->items->where('status', '!=', 'void')->sum('qty') }} items</td><td align="right">{{ $m($c->total()) }}</td></tr>@empty<tr><td class="muted">No bills linked to their bookings yet. Bills are linked when the till opens them from the booking.</td></tr>@endforelse</table>
      @if ($ins['orderList']->count())<h3>Online orders</h3><table class="dtable" style="width:100%">@foreach ($ins['orderList'] as $o)<tr><td>{{ $o->placed_at?->timezone($r->timezone)->format(\App\Support\Region::fmt('D j M Y')) }}</td><td>{{ $o->label() }}</td><td align="right">{{ $o->total() }}</td></tr>@endforeach</table>@endif
    </div></section>
    <section data-pane="linked" hidden><div class="card">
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
  </div>
</div>
<script>
(function () {
  var nav = document.querySelector('[data-gtabs]'); if (!nav) { return; }
  function show(k) {
    document.querySelectorAll('[data-pane]').forEach(function (p) { p.hidden = p.dataset.pane !== k; });
    nav.querySelectorAll('[data-tab]').forEach(function (a) { a.classList.toggle('on', a.dataset.tab === k); });
  }
  nav.addEventListener('click', function (e) { var a = e.target.closest('[data-tab]'); if (!a) { return; } e.preventDefault(); show(a.dataset.tab); history.replaceState(null, '', '#' + a.dataset.tab); });
  show((location.hash || '#insights').slice(1));
})();
</script>
@if (auth()->user()->can_($restaurant, 'manager'))
<div class="card" style="margin-top:18px">
  <h2>Their data</h2>
  <p class="muted" style="margin-top:0">If this guest asks what you hold about them, or asks you to delete it, you have one month to reply.</p>
  <div class="row" style="gap:8px;flex-wrap:wrap">
    <a class="btn btn-ghost" href="{{ route('app.guests.data', [$restaurant, $g]) }}">Download everything we hold</a>
    <form method="post" action="{{ route('app.guests.forget', [$restaurant, $g]) }}" onsubmit="return confirm('Remove this guest’s name, email, phone, notes and allergies from everything? This can’t be undone.')">@csrf<button class="btn btn-danger">Delete their personal details</button></form>
  </div>
</div>
@endif
@endsection
