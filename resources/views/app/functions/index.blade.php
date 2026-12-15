@extends('layouts.app')
@section('title', $scope === 'wedding' ? 'Weddings' : 'Conferencing')
@section('heading', $scope === 'wedding' ? 'Weddings' : ($restaurant->allows('weddings') ? 'Conferencing & functions' : 'Conferencing, weddings & functions'))
@php $r = $restaurant; $home = $scope === 'wedding' ? 'app.weddings' : 'app.functions'; $wdOnly = $scope === 'wedding';
  $pre = fn ($e) => ['id' => $e->id, 'type' => in_array($e->kind, ['conference', 'wedding', 'party'], true) ? $e->kind : 'party', 'client_name' => $e->name, 'email' => $e->email, 'phone' => $e->phone,
    'date' => $e->date?->format('Y-m-d'), 'starts' => $e->time ? substr($e->time, 0, 5) : '', 'guests' => $e->party,
    'client_notes' => trim(($e->wants ? 'Asked for: ' . implode(', ', (array) $e->wants) . '. ' : '') . ($e->budget ? 'Budget: ' . $e->budget . '. ' : '') . ($e->message ?? ''))]; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x)); $mgr = auth()->user()->can_($r, 'manager'); @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route($wdOnly ? 'app.weddings.calendar' : 'app.functions.calendar', $r) }}">@include('partials.icon', ['name' => 'calendar']) Calendar</a>
  @if ($mgr)<a class="btn btn-ghost" href="{{ route('app.functions.setup', $r) }}">Rooms, menus &amp; equipment</a>@endif
  <button type="button" class="btn btn-primary" onclick="document.getElementById('new-fn').showModal()">@include('partials.icon', ['name' => 'plus']) {{ $wdOnly ? 'New wedding' : 'New booking' }}</button>
@endsection
@section('content')
<div class="{{ $wdOnly ? 'wd-scope' : '' }}">
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
@if ($spaces->isEmpty() && $mgr)<p class="notice">Start by adding your function rooms, meals and equipment in <a href="{{ route('app.functions.setup', $r) }}">Rooms, menus &amp; equipment</a>.</p>@endif
<div class="stats">
  <div class="stat stat-1"><b>{{ $stats['coming'] }}</b><span>Coming up</span></div>
  <div class="stat stat-2"><b>{{ $stats['month'] }}</b><span>In the next 30 days</span></div>
  <div class="stat stat-3"><b>{{ $mo($stats['value']) }}</b><span>Confirmed, still to come</span></div>
  <div class="stat stat-4"><b>{{ $mo($stats['owing']) }}</b><span>Payments overdue</span></div>
</div>

@if ($enquiries->count())
<div class="card fn-enq">
  <h2>New enquiries to quote for</h2>
  @foreach ($enquiries as $e)
    <div class="fn-enq-row">
      <div><b>{{ $e->name }}</b> · {{ ['conference' => 'Conference or meeting', 'wedding' => 'Wedding', 'party' => 'Party'][$e->kind] ?? 'Event' }} · {{ $fd($e->date, 'D j M Y') }} · {{ $e->party }} people
        @if ($e->wants)<div class="muted" style="font-size:12.5px">Asked for: {{ implode(', ', (array) $e->wants) }}</div>@endif
        @if ($e->message)<div class="muted" style="font-size:12.5px">“{{ \Illuminate\Support\Str::limit($e->message, 140) }}”</div>@endif</div>
      <div class="row" style="gap:6px"><a class="btn btn-ghost btn-sm" href="{{ route('app.groups.show', [$r, $e]) }}">Open</a>
        <button type="button" class="btn btn-primary btn-sm" onclick='fnFrom(@json($pre($e)))'>Make a proposal</button></div>
    </div>
  @endforeach
</div>
@endif

<nav class="tabs desk-tabs" style="margin:14px 0">@foreach (\App\Http\Controllers\App\FunctionsController::TABS as $k => $l)<a class="{{ $tab === $k ? 'on' : '' }}" href="{{ route($home, [$r, 'tab' => $k]) }}">{{ $l }} <span class="tabcount">{{ $counts[$k] }}</span></a>@endforeach</nav>
<form class="row" style="gap:8px;margin-bottom:12px" method="get"><input type="hidden" name="tab" value="{{ $tab }}">
  <input name="q" value="{{ request('q') }}" placeholder="Search name, company or reference" style="flex:1;max-width:360px">
  <select name="type" onchange="this.form.submit()" @if ($wdOnly) hidden @endif><option value="">All kinds</option>@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
  <button class="btn btn-ghost">Search</button>
</form>
<div class="card" style="padding:8px">
  <table class="dtable">
    <thead><tr><th>Date</th><th>Function</th><th>Room</th><th>Guests</th><th>Status</th><th class="num">Total</th><th class="num">Paid</th></tr></thead>
    @forelse ($list as $x)
      <tr>
        <td style="white-space:nowrap"><b>{{ $fd($x->date, 'D j M Y') }}</b><div class="muted" style="font-size:12.5px">{{ $x->starts ? $x->starts . ($x->ends ? '–' . $x->ends : '') : '' }}</div></td>
        <td><a href="{{ route('app.functions.show', [$r, $x]) }}"><b>{{ $x->title }}</b></a><div class="muted" style="font-size:12.5px"><span class="fn-type t-{{ $x->type }}">{{ $x->typeLabel() }}</span> {{ $x->client_name }}{{ $x->company ? ', ' . $x->company : '' }} · {{ $x->ref }}</div></td>
        <td>{{ $x->space?->name ?? '–' }}@if ($x->layout)<div class="muted" style="font-size:12.5px">{{ \App\Models\FunctionSpace::LAYOUTS[$x->layout] ?? '' }}</div>@endif</td>
        <td>{{ $x->guests }}</td>
        <td><span class="fn-st st-{{ $x->status }}">{{ $x->statusLabel() }}</span>@if ($x->status === 'provisional' && $x->hold_until)<div class="muted" style="font-size:12px">Held to {{ $fd($x->hold_until, 'j M') }}</div>@endif</td>
        <td class="num">{{ $mo($x->total()) }}</td>
        <td class="num">{{ $mo($x->paid()) }}@php $late = $x->payments->whereNull('paid_at')->filter(fn ($p) => $p->due_on && $p->due_on->lt($r->wallNow()->startOfDay()))->sum('amount_pence'); @endphp @if ($late)<div class="fn-late">{{ $mo($late) }} overdue</div>@endif</td>
      </tr>
    @empty
      <tr><td colspan="7" class="muted">Nothing here yet.</td></tr>
    @endforelse
  </table>
  {{ $list->links() }}
</div>

@if (request()->boolean('new'))<script>addEventListener('DOMContentLoaded', function () { var d = document.getElementById('new-fn'); if (d && d.showModal) { d.showModal(); } });</script>@endif
<dialog class="spa-dlg" id="new-fn">
  <form method="post" action="{{ route('app.functions.store', $r) }}">@csrf<input type="hidden" name="enquiry_id" value="">
    <h2>New function</h2>
    <div class="grid-2">
      <label class="field"><span>Kind</span><select name="type">@foreach ($types as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>Name it <small>(optional)</small></span><input name="title" maxlength="150" placeholder="e.g. Sales kick-off"></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>Client name</span><input name="client_name" required maxlength="120"></label>
      <label class="field"><span>Company <small>(optional)</small></span><input name="company" maxlength="120"></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>Email</span><input type="email" name="email" required maxlength="190"></label>
      <label class="field"><span>Phone</span><input name="phone" maxlength="40"></label>
    </div>
    <div class="grid-3">
      <label class="field"><span>Date</span><input type="date" name="date" required></label>
      <label class="field"><span>From</span><input type="time" name="starts" value="09:00"></label>
      <label class="field"><span>Until</span><input type="time" name="ends" value="17:00"></label>
    </div>
    <div class="grid-3">
      <label class="field"><span>Guests or delegates</span><input type="number" name="guests" min="1" max="5000" required value="20"></label>
      <label class="field"><span>Room</span><select name="space_id"><option value="">Decide later</option>@foreach ($spaces as $s)<option value="{{ $s->id }}">{{ $s->name }}{{ $s->holds(null) ? ' (up to ' . $s->holds(null) . ')' : '' }}</option>@endforeach</select></label>
      <label class="field"><span>Layout</span><select name="layout"><option value="">–</option>@foreach (\App\Models\FunctionSpace::LAYOUTS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>Room hire</span><select name="hire"><option value="day">Full day</option><option value="half">Half day</option><option value="evening">Evening</option><option value="">None (in the package)</option></select></label>
      <label class="field"><span>Start from a package</span><select name="package_id"><option value="">None</option>@foreach ($packages as $p)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->per_person_pence ? ', ' . $mo($p->per_person_pence) . ' a head' : '' }}</option>@endforeach</select></label>
    </div>
    <label class="field"><span>What they’ve asked for <small>(dietary needs, timings…)</small></span><textarea name="client_notes" rows="2" maxlength="3000"></textarea></label>
    <div class="row" style="gap:8px;justify-content:flex-end"><button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">Cancel</button><button class="btn btn-primary">Create</button></div>
  </form>
</dialog>
<script>
function fnFrom(e) {
  var d = document.getElementById('new-fn'), f = d.querySelector('form');
  Object.keys(e).forEach(function (k) { var el = f.elements[k === 'id' ? 'enquiry_id' : k]; if (el && e[k] != null) el.value = e[k]; });
  d.showModal();
}
@if ($from) fnFrom(@json($pre($from))); @endif
</script>
</div>
@endsection
