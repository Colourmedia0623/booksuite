@extends('layouts.app')
@section('title', $scope === 'wedding' ? 'Weddings' : 'Conferencing')
@section('heading', $scope === 'wedding' ? 'Weddings' : ($restaurant->allows('weddings') ? 'Conferencing & functions' : 'Conferencing, weddings & functions'))
@php $r = $restaurant; $home = $scope === 'wedding' ? 'app.weddings' : 'app.functions'; $wdOnly = $scope === 'wedding';
  $pre = fn ($e) => ['id' => $e->id, 'type' => in_array($e->kind, ['conference', 'wedding', 'party'], true) ? $e->kind : 'party', 'client_name' => $e->name, 'email' => $e->email, 'phone' => $e->phone,
    'date' => $e->date?->format('Y-m-d'), 'starts' => $e->time ? substr($e->time, 0, 5) : '', 'guests' => $e->party,
    'client_notes' => trim(($e->wants ? __('Asked for: ') . implode(', ', (array) $e->wants) . '. ' : '') . ($e->budget ? 'Budget: ' . $e->budget . '. ' : '') . ($e->message ?? ''))]; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x)); $mgr = auth()->user()->can_($r, 'manager'); @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route($wdOnly ? 'app.weddings.calendar' : 'app.functions.calendar', $r) }}">@include('partials.icon', ['name' => 'calendar']) {{ __('Calendar') }}</a>
  @if ($mgr)<a class="btn btn-ghost" href="{{ route('app.functions.setup', $r) }}">{{ __('Rooms, menus & equipment') }}</a>@endif
  <button type="button" class="btn btn-primary" onclick="document.getElementById('new-fn').showModal()">@include('partials.icon', ['name' => 'plus']) {{ $wdOnly ? __('New wedding') : __('New booking') }}</button>
@endsection
@section('content')
<div class="{{ $wdOnly ? 'wd-scope' : '' }}">
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
@if ($spaces->isEmpty() && $mgr)<p class="notice">{{ __('Start by adding your function rooms, meals and equipment in') }} <a href="{{ route('app.functions.setup', $r) }}">{{ __('Rooms, menus & equipment') }}</a>.</p>@endif
<div class="stats">
  <div class="stat stat-1"><b>{{ $stats['coming'] }}</b><span>{{ __('Coming up') }}</span></div>
  <div class="stat stat-2"><b>{{ $stats['month'] }}</b><span>{{ __('In the next 30 days') }}</span></div>
  <div class="stat stat-3"><b>{{ $mo($stats['value']) }}</b><span>{{ __('Confirmed, still to come') }}</span></div>
  <div class="stat stat-4"><b>{{ $mo($stats['owing']) }}</b><span>{{ __('Payments overdue') }}</span></div>
</div>

@if ($enquiries->count())
<div class="card fn-enq">
  <h2>{{ __('New enquiries to quote for') }}</h2>
  @foreach ($enquiries as $e)
    <div class="fn-enq-row">
      <div><b>{{ $e->name }}</b> {{ __('· :v1 · :v2 · :v3 people', ['v1' => (['conference' => 'Conference or meeting', 'wedding' => 'Wedding', 'party' => 'Party'][$e->kind] ?? 'Event'), 'v2' => ($fd($e->date, 'D j M Y')), 'v3' => ($e->party)]) }}
        @if ($e->wants)<div class="muted" style="font-size:12.5px">{{ __('Asked for: :v1', ['v1' => (implode(', ', (array) $e->wants))]) }}</div>@endif
        @if ($e->message)<div class="muted" style="font-size:12.5px">“{{ \Illuminate\Support\Str::limit($e->message, 140) }}”</div>@endif</div>
      <div class="row" style="gap:6px"><a class="btn btn-ghost btn-sm" href="{{ route('app.groups.show', [$r, $e]) }}">{{ __('Open') }}</a>
        <button type="button" class="btn btn-primary btn-sm" onclick='fnFrom(@json($pre($e)))'>{{ __('Make a proposal') }}</button></div>
    </div>
  @endforeach
</div>
@endif

<nav class="tabs desk-tabs" style="margin:14px 0">@foreach (\App\Http\Controllers\App\FunctionsController::TABS as $k => $l)<a class="{{ $tab === $k ? 'on' : '' }}" href="{{ route($home, [$r, 'tab' => $k]) }}">{{ $l }} <span class="tabcount">{{ $counts[$k] }}</span></a>@endforeach</nav>
<form class="row" style="gap:8px;margin-bottom:12px" method="get"><input type="hidden" name="tab" value="{{ $tab }}">
  <input name="q" value="{{ request('q') }}" placeholder="{{ __('Search name, company or reference') }}" style="flex:1;max-width:360px">
  <select name="type" onchange="this.form.submit()" @if ($wdOnly) hidden @endif><option value="">{{ __('All kinds') }}</option>@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
  <button class="btn btn-ghost">{{ __('Search') }}</button>
</form>
<div class="card" style="padding:8px">
  <table class="dtable">
    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Function') }}</th><th>{{ __('Room') }}</th><th>{{ __('Guests') }}</th><th>{{ __('Status') }}</th><th class="num">{{ __('Total') }}</th><th class="num">{{ __('Paid') }}</th></tr></thead>
    @forelse ($list as $x)
      <tr>
        <td style="white-space:nowrap"><b>{{ $fd($x->date, 'D j M Y') }}</b><div class="muted" style="font-size:12.5px">{{ $x->starts ? $x->starts . ($x->ends ? '–' . $x->ends : '') : '' }}</div></td>
        <td><a href="{{ route('app.functions.show', [$r, $x]) }}"><b>{{ $x->title }}</b></a><div class="muted" style="font-size:12.5px"><span class="fn-type t-{{ $x->type }}">{{ $x->typeLabel() }}</span> {{ $x->client_name }}{{ $x->company ? ', ' . $x->company : '' }} · {{ $x->ref }}</div></td>
        <td>{{ $x->space?->name ?? '–' }}@if ($x->layout)<div class="muted" style="font-size:12.5px">{{ \App\Models\FunctionSpace::LAYOUTS[$x->layout] ?? '' }}</div>@endif</td>
        <td>{{ $x->guests }}</td>
        <td><span class="fn-st st-{{ $x->status }}">{{ $x->statusLabel() }}</span>@if ($x->status === 'provisional' && $x->hold_until)<div class="muted" style="font-size:12px">{{ __('Held to :v1', ['v1' => ($fd($x->hold_until, 'j M'))]) }}</div>@endif</td>
        <td class="num">{{ $mo($x->total()) }}</td>
        <td class="num">{{ $mo($x->paid()) }}@php $late = $x->payments->whereNull('paid_at')->filter(fn ($p) => $p->due_on && $p->due_on->lt($r->wallNow()->startOfDay()))->sum('amount_pence'); @endphp @if ($late)<div class="fn-late">{{ __(':v1 overdue', ['v1' => ($mo($late))]) }}</div>@endif</td>
      </tr>
    @empty
      <tr><td colspan="7" class="muted">{{ __('Nothing here yet.') }}</td></tr>
    @endforelse
  </table>
  {{ $list->links() }}
</div>

@if (request()->boolean('new'))<script>addEventListener('DOMContentLoaded', function () { var d = document.getElementById('new-fn'); if (d && d.showModal) { d.showModal(); } });</script>@endif
<dialog class="spa-dlg" id="new-fn">
  <form method="post" action="{{ route('app.functions.store', $r) }}">@csrf<input type="hidden" name="enquiry_id" value="">
    <h2>{{ __('New function') }}</h2>
    <div class="grid-2">
      <label class="field"><span>{{ __('Kind') }}</span><select name="type">@foreach ($types as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Name it') }} <small>{{ __('(optional)') }}</small></span><input name="title" maxlength="150" placeholder="{{ __('e.g. Sales kick-off') }}"></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>{{ __('Client name') }}</span><input name="client_name" required maxlength="120"></label>
      <label class="field"><span>{{ __('Company') }} <small>{{ __('(optional)') }}</small></span><input name="company" maxlength="120"></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" required maxlength="190"></label>
      <label class="field"><span>{{ __('Phone') }}</span><input name="phone" maxlength="40"></label>
    </div>
    <div class="grid-3">
      <label class="field"><span>{{ __('Date') }}</span><input type="date" name="date" required></label>
      <label class="field"><span>{{ __('From') }}</span><input type="time" name="starts" value="09:00"></label>
      <label class="field"><span>{{ __('Until') }}</span><input type="time" name="ends" value="17:00"></label>
    </div>
    <div class="grid-3">
      <label class="field"><span>{{ __('Guests or delegates') }}</span><input type="number" name="guests" min="1" max="5000" required value="20"></label>
      <label class="field"><span>{{ __('Room') }}</span><select name="space_id"><option value="">{{ __('Decide later') }}</option>@foreach ($spaces as $s)<option value="{{ $s->id }}">{{ $s->name }}{{ $s->holds(null) ? ' (up to ' . $s->holds(null) . ')' : '' }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Layout') }}</span><select name="layout"><option value="">–</option>@foreach (\App\Models\FunctionSpace::LAYOUTS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>{{ __('Room hire') }}</span><select name="hire"><option value="day">{{ __('Full day') }}</option><option value="half">{{ __('Half day') }}</option><option value="evening">{{ __('Evening') }}</option><option value="">{{ __('None (in the package)') }}</option></select></label>
      <label class="field"><span>{{ __('Start from a package') }}</span><select name="package_id"><option value="">{{ __('None') }}</option>@foreach ($packages as $p)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->per_person_pence ? ', ' . $mo($p->per_person_pence) . ' a head' : '' }}</option>@endforeach</select></label>
    </div>
    <label class="field"><span>{{ __('What they’ve asked for') }} <small>{{ __('(dietary needs, timings…)') }}</small></span><textarea name="client_notes" rows="2" maxlength="3000"></textarea></label>
    <div class="row" style="gap:8px;justify-content:flex-end"><button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">{{ __('Cancel') }}</button><button class="btn btn-primary">{{ __('Create') }}</button></div>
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
