@extends('layouts.app')
@section('title', __('Calendar'))
@section('heading', __('Calendar'))
@section('actions')
  <button class="btn btn-ghost" type="button" data-open="add" data-source="walkin">@include('partials.icon', ['name' => 'walk']) {{ __('Walk-in') }}</button>
  <button class="btn btn-grad" type="button" data-open="add" data-source="phone">@include('partials.icon', ['name' => 'plus']) {{ __('New booking') }}</button>
@endsection
@section('content')
@php $presetParty = (int) old('party', max(1, min(99, (int) request('party', 2)))); @endphp
@php
  $r = $restaurant;
  $isToday = $day->equalTo($today);
  // Timeline range: service times for the day, widened to fit any booking.
  $startMin = 24 * 60; $endMin = 0;
  foreach ($periods as $p) {
      $startMin = min($startMin, (int) substr($p->first_booking, 0, 2) * 60 + (int) substr($p->first_booking, 3, 2));
      $endMin = max($endMin, (int) substr($p->last_booking, 0, 2) * 60 + (int) substr($p->last_booking, 3, 2) + 120);
  }
  foreach ($bookings as $b) {
      $startMin = min($startMin, $b->starts_at->hour * 60 + $b->starts_at->minute);
      $endMin = max($endMin, $b->ends_at->isSameDay($day) ? $b->ends_at->hour * 60 + $b->ends_at->minute : 24 * 60);
  }
  if ($endMin <= $startMin) { $startMin = 11 * 60; $endMin = 23 * 60; }
  $startMin = intdiv($startMin, 60) * 60; $endMin = min(24 * 60, (int) ceil($endMin / 60) * 60);
  $span = max(60, $endMin - $startMin);
  $pct = fn ($m) => round(($m - $startMin) / $span * 100, 3);
  $mins = fn ($t) => $t->hour * 60 + $t->minute;
  $timeline = $bookings->whereNotIn('status', ['cancelled', 'no_show', 'expired']);
  // A booking on joined tables shows on each of its tables.
  $byTable = collect();
  foreach ($timeline as $tb) {
      foreach ($tb->tableIds() ?: [''] as $tid) {
          $byTable->put($tid, $byTable->get($tid, collect())->push($tb));
      }
  }
  $maxWeek = max(1, $week->max('covers'));
@endphp

<div class="offnewlist" data-offline-new hidden><b>{{ __('Added while offline') }}</b></div>
<div class="daybar">
  <a class="btn btn-ghost btn-sm" href="{{ route('app.diary', [$r, 'day' => $day->subDay()->format('Y-m-d'), 'view' => $view]) }}" aria-label="{{ __('Previous day') }}">@include('partials.icon', ['name' => 'left'])</a>
  <a class="btn btn-ghost btn-sm" href="{{ route('app.diary', [$r, 'day' => $day->addDay()->format('Y-m-d'), 'view' => $view]) }}" aria-label="{{ __('Next day') }}">@include('partials.icon', ['name' => 'right'])</a>
  @unless ($isToday)<a class="btn btn-soft btn-sm" href="{{ route('app.diary', [$r, 'view' => $view]) }}">{{ __('Today') }}</a>@endunless
  <span class="title">{{ $isToday ? __('Today, ') : '' }}{{ $day->format(\App\Support\Region::fmt('l j F')) }}</span>
  <input type="date" class="input" style="width:auto;height:36px" value="{{ $day->format('Y-m-d') }}" data-jump aria-label="{{ __('Go to a date') }}">
  <span style="flex:1"></span>
  @if ($view === 'timeline')<button type="button" class="btn btn-ghost btn-sm" data-fs title="{{ __('Fill the screen with the timeline (press Esc to leave)') }}">@include('partials.icon', ['name' => 'grid']) <span data-fs-label>{{ __('Full screen') }}</span></button>@endif
  @if ($view === 'timeline')<button type="button" class="btn btn-ghost btn-sm" data-rows aria-pressed="false" title="{{ __('Make the table rows half the height, to fit more tables on screen') }}"><span data-rows-label>{{ __('Half-height rows') }}</span></button>@endif
  <a class="btn btn-ghost btn-sm" href="{{ route('app.diary.print', [$r, 'day' => $day->format('Y-m-d')]) }}" target="_blank">{{ __('Print day sheet') }}</a>
  @if ($bookings->whereNotNull('menu_id')->isNotEmpty())<a class="btn btn-ghost btn-sm" href="{{ route('app.kitchen', [$r, 'day' => $day->format('Y-m-d')]) }}" target="_blank">{{ __('Kitchen sheet') }}</a>@endif
  <nav class="tabs" aria-label="{{ __('View') }}">
    <a class="{{ $view === 'timeline' ? 'on' : '' }}" href="{{ route('app.diary', [$r, 'day' => $day->format('Y-m-d'), 'view' => 'timeline']) }}">{{ __('Timeline') }}</a>
    <a class="{{ $view === 'list' ? 'on' : '' }}" href="{{ route('app.diary', [$r, 'day' => $day->format('Y-m-d'), 'view' => 'list']) }}">{{ __('List') }}</a>
  </nav>
</div>

@if (! $r->dpa_accepted_at && auth()->user()->can_($r, 'owner'))
  <div class="notice notice-info" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
    <span>{{ __('BookSuite looks after your guests’ details for you. Please accept our') }} <a href="{{ route('dpa') }}" target="_blank" rel="noopener">{{ __('data processing agreement') }}</a> {{ __('(UK GDPR requires one between you and us).') }}</span>
    <form method="post" action="{{ route('app.settings.dpa', $r) }}">@csrf<button class="btn btn-primary btn-sm">{{ __('I accept') }}</button></form>
  </div>
@endif
@php $steps = empty(($r->settings ?? [])['setup_hidden']) ? $r->setupSteps() : []; $doneSteps = collect($steps)->where('done', true)->count(); @endphp
@if ($steps && $doneSteps < count($steps) && auth()->user()->can_($r, 'manager'))
  <div class="card setup">
    <div class="setup-head">
      <div><h2 style="margin:0">{{ __('Get set up in 10 minutes') }}</h2><span class="muted">{{ __(':v1 of :v2 done', ['v1' => ($doneSteps), 'v2' => (count($steps))]) }}</span></div>
      <form method="post" action="{{ route('app.setup.hide', $r) }}">@csrf<button class="btn btn-ghost btn-sm">{{ __('Hide') }}</button></form>
    </div>
    <div class="setup-bar"><i style="width: {{ round($doneSteps / count($steps) * 100) }}%"></i></div>
    <ol class="setup-steps">
      @foreach ($steps as $st)
        <li class="{{ $st['done'] ? 'done' : '' }}"><span class="tick">{{ $st['done'] ? '✓' : $loop->iteration }}</span>
          <a href="{{ $st['url'] ?? route($st['route'], $r) }}" @isset($st['url']) target="_blank" rel="noopener" @endisset><b>{{ $st['title'] }}</b><small>{{ $st['why'] }}</small></a></li>
      @endforeach
    </ol>
  </div>
@endif
@if (! $r->online_enabled)
  <div class="notice notice-info">@include('partials.icon', ['name' => 'globe']) <span>{{ __('Online booking is off. When your tables and hours are ready, switch it on in') }} <a href="{{ route('app.settings', $r) }}">{{ __('Settings') }}</a>{{ __('. You can take phone bookings and walk-ins here meanwhile.') }}</span></div>
@endif
@php $waiting = $r->allows('waitlist') ? $r->waitlist()->whereDate('date', $day->format('Y-m-d'))->where('status', 'waiting')->count() : 0; @endphp
@if ($waiting)
  <div class="notice notice-info"><span><b>{{ __(':v1 :v2 on the waitlist for this day.', ['v1' => ($waiting), 'v2' => ($waiting === 1 ? 'party is' : 'parties are')]) }}</b> <a href="{{ route('app.waitlist', $r) }}">{{ __('See the waitlist') }}</a></span></div>
@endif
@if ($pending)
  <div class="notice notice-warn"><span><b>{{ __(':v1 booking :v2 confirming.', ['v1' => ($pending), 'v2' => ($pending === 1 ? 'request needs' : 'requests need')]) }}</b> {{ __('They’re shown in amber on their day.') }}</span></div>
@endif

<div class="stats">
  <div class="stat stat-1"><b>{{ $count }}</b><span>{{ __('Bookings') }}</span></div>
  <div class="stat stat-2"><b>{{ $covers }}</b><span>{{ __('Covers') }}</span></div>
  <div class="stat stat-3"><b>{{ $bookings->where('status', 'seated')->sum('party') }}</b><span>{{ __('Seated now') }}</span></div>
  <div class="stat stat-4"><b>{{ $bookings->whereIn('source', \App\Models\Booking::ONLINE)->whereNotIn('status', ['cancelled', 'expired'])->count() }}</b><span>{{ __('Booked online') }}</span></div>
</div>

<div class="week">
  @foreach ($week as $w)
    <a href="{{ route('app.diary', [$r, 'day' => $w['day']->format('Y-m-d'), 'view' => $view]) }}" class="{{ $w['day']->equalTo($day) ? 'on' : '' }}">
      <small>{{ $w['day']->format('D') }}</small><b>{{ $w['day']->format('j') }}</b><small>{{ __(':v1 covers', ['v1' => ($w['covers'])]) }}</small>
      <div class="bar"><i style="width: {{ round($w['covers'] / $maxWeek * 100) }}%"></i></div>
    </a>
  @endforeach
</div>

@if ($blocks->isNotEmpty())
  <div class="card blocks-card">
    <b>{{ __('Blocked tables') }}</b>
    @foreach ($blocks->groupBy(fn ($b) => $b->label() . '|' . $b->note . '|' . $b->series) as $grp)
      @php $first = $grp->first(); @endphp
      <span class="block-chip">{{ $grp->map(fn ($b) => $b->table?->name)->filter()->implode(', ') }} · {{ $first->label() }}{{ $first->note ? ' · ' . $first->note : '' }}
        @foreach ($grp as $bl)<form method="post" action="{{ route('app.blocks.destroy', [$r, $bl]) }}" style="display:inline">@csrf<button class="linkish" title="Unblock {{ $bl->table?->name }}">{{ __('Unblock :v1', ['v1' => ($grp->count() > 1 ? $bl->table?->name : '')]) }}</button></form>@endforeach
        @if ($first->series)<form method="post" action="{{ route('app.blocks.destroy', [$r, $first]) }}" style="display:inline" data-confirm="Remove this block and all its repeats from here on?">@csrf<input type="hidden" name="series" value="1"><button class="linkish">{{ __('Remove repeats') }}</button></form>@endif
      </span>
    @endforeach
  </div>
@endif
@if ($view === 'timeline')
  <div class="tl" data-timeline>
    <div class="tl-inner">
      <div class="tl-head">
        <div class="tl-label"><small>{{ __('Table') }}</small></div>
        <div class="tl-hours">
          @for ($m = $startMin; $m < $endMin; $m += 60)<span style="left: {{ $pct($m) }}%">{{ sprintf('%02d:00', intdiv($m, 60) % 24) }}</span>@endfor
        </div>
      </div>
      @php $grouped = $tables->groupBy(fn ($t) => $t->area?->name ?? __('Tables')); @endphp
      @foreach ($grouped as $areaName => $list)
        @if ($grouped->count() > 1)<div class="tl-area">{{ $areaName }}</div>@endif
        @foreach ($list as $t)
          <div class="tl-row">
            <div class="tl-label"><b>{{ $t->name }}</b><small>{{ __(':v1–:v2 seats:v3', ['v1' => ($t->min_covers), 'v2' => ($t->max_covers), 'v3' => ($t->online ? '' : ' · walk-in')]) }}</small></div>
            <div class="tl-lane" data-lane="{{ $t->id }}" data-from="{{ $startMin }}" data-to="{{ $endMin }}" data-min="{{ $t->min_covers }}" data-max="{{ $t->max_covers }}" title="Click a free space to book {{ $t->name }}">
              @for ($m = $startMin + 60; $m < $endMin; $m += 60)<i class="tl-grid" style="left: {{ $pct($m) }}%"></i>@endfor
              @foreach ($blocks->where('table_id', $t->id) as $bl)
                @php $a = $bl->starts_at->lt($day) ? 0 : $mins($bl->starts_at); $z = $bl->ends_at->isSameDay($day) ? $mins($bl->ends_at) : 24 * 60; $a = max($a, $startMin); $z = min($z, $endMin); @endphp
                @if ($z > $a)<div class="tl-block" style="left: {{ $pct($a) }}%; width: calc({{ max(1, $pct($z) - $pct($a)) }}% - 4px)" title="Blocked {{ $bl->label() }}{{ $bl->note ? ': ' . $bl->note : '' }}"><span>{{ __('Blocked:v1', ['v1' => ($bl->note ? ' · ' . $bl->note : '')]) }}</span>
                  <form method="post" action="{{ route('app.blocks.destroy', [$r, $bl]) }}">@csrf<button class="tl-block-x" aria-label="{{ __('Remove this block') }}">×</button></form></div>@endif
              @endforeach
              @foreach ($byTable->get($t->id, collect()) as $b)
                @php $a = $mins($b->starts_at); $z = $b->ends_at->isSameDay($day) ? $mins($b->ends_at) : 24 * 60; @endphp
                @php $over = $b->overMinutes($r->wallNow()); $vis = $b->visitLabel(); @endphp
                <button type="button" class="bk bk-{{ $b->status }} {{ $over ? 'bk-over' : '' }}" style="left: {{ $pct($a) }}%; width: calc({{ max(1, $pct($z) - $pct($a)) }}% - 4px)" data-booking="{{ $b->id }}" data-start="{{ $a }}" data-day="{{ $b->starts_at->format('Y-m-d') }}" @if (in_array($b->status, \App\Models\Booking::HOLDING, true) && $b->tableIds() && count($b->tableIds()) === 1) data-drag @endif @if ($b->status === 'seated') data-seated="{{ $b->seated_at?->format('Y-m-d H:i:s') ?? $b->starts_at->format('Y-m-d H:i:s') }}" data-ends="{{ $b->ends_at->format('Y-m-d H:i:s') }}" @endif title="{{ $b->starts_at->format('H:i') }} {{ $b->name }}, {{ $b->party }}@if ($vis) · {{ $vis }}@endif @if ($b->guest?->allergies) · Allergies: {{ $b->guest->allergies }}@endif">
                  <b>{{ $b->party }} · {{ $b->name }}@if ($b->guest?->allergies) <span class="bk-allergy" aria-label="{{ __('Allergies') }}">⚠</span>@endif</b>{{ $b->starts_at->format('H:i') }}@if (count($b->tableIds()) > 1) · {{ $b->seatName($tables) }}@endif @if ($b->status === 'seated') · <span class="bk-timer" data-timer></span>@endif @if ($b->guest_confirmed_at) · ✓@endif @if ($vis) · {{ $vis }}@endif @if ($b->guest && in_array('VIP', $b->guest->tags ?? [])) ★@endif @if ($b->notes) ✎@endif
                </button>
              @endforeach
            </div>
          </div>
        @endforeach
      @endforeach
      @if ($byTable->has(''))
        <div class="tl-row tl-unassigned">
          <div class="tl-label"><b>{{ __('No table') }}</b><small>{{ __('Needs a table') }}</small></div>
          <div class="tl-lane">
            @foreach ($byTable->get('') as $b)
              @php $a = $mins($b->starts_at); $z = $b->ends_at->isSameDay($day) ? $mins($b->ends_at) : 24 * 60; @endphp
              <button type="button" class="bk bk-{{ $b->status }}" style="left: {{ $pct($a) }}%; width: calc({{ max(1, $pct($z) - $pct($a)) }}% - 4px)" data-booking="{{ $b->id }}"><b>{{ $b->party }} · {{ $b->name }}</b>{{ $b->starts_at->format('H:i') }}@if ($b->event_id) · {{ $b->event?->title }}@endif</button>
            @endforeach
          </div>
        </div>
      @endif
      @if ($isToday)
        @php $nowM = $mins($r->wallNow()); @endphp
        @if ($nowM >= $startMin && $nowM <= $endMin)
          <div class="tl-now" style="left: calc(140px + (100% - 140px) * {{ ($nowM - $startMin) / $span }})" aria-hidden="true"></div>
        @endif
      @endif
    </div>
  </div>
  <div class="legend">
    <span><i style="background:var(--violet)"></i>{{ __('Confirmed') }}</span><span><i style="background:var(--amber)"></i>{{ __('To confirm / deposit due') }}</span>
    <span><i style="background:var(--sky)"></i>{{ __('Arrived') }}</span><span><i style="background:var(--teal)"></i>{{ __('Seated') }}</span><span><i style="background:#cfc6be"></i>{{ __('Finished') }}</span>
  </div>
@endif

@if ($view === 'list' || $bookings->isEmpty())
  @if ($bookings->isEmpty())
    <div class="card" style="text-align:center;padding:40px">
      <h2>{{ __('No bookings :v1 yet', ['v1' => ($isToday ? 'today' : 'on this day')]) }}</h2>
      <p class="muted">{{ __('Add a phone booking, seat a walk-in, or share your booking page to start filling the calendar.') }}</p>
      <button class="btn btn-primary" data-open="add" data-source="phone">@include('partials.icon', ['name' => 'plus']) {{ __('Add a booking') }}</button>
    </div>
  @else
    <div class="blist">
      @foreach ($bookings as $b)
        <div class="brow brow-{{ $b->status }}" data-booking="{{ $b->id }}">
          <div class="t">{{ $b->starts_at->format('H:i') }}<small class="muted">{{ $b->table?->name ?? __('No table') }}</small></div>
          <div class="who">
            <b>{{ $b->name }}</b> <span class="muted">· {{ $b->who() }}</span>
            <div class="meta">
              <span class="badge badge-{{ $b->status }}">{{ $b->statusLabel() }}</span>
              @foreach ($b->guest?->tags ?? [] as $tg)<span class="tag tag-{{ $tg }}">{{ $tg }}</span>@endforeach
              @if ($b->visitLabel())<span class="visit">{{ $b->visitLabel() }}</span>@endif
              @if ($b->guest_confirmed_at)<span class="badge badge-confirmed">{{ __('Guest confirmed ✓') }}</span>@endif
              @if ($b->status === 'seated')<span class="bk-timer-line {{ $b->overMinutes($r->wallNow()) ? 'over' : '' }}" data-seated="{{ $b->seated_at?->format('Y-m-d H:i:s') ?? $b->starts_at->format('Y-m-d H:i:s') }}" data-ends="{{ $b->ends_at->format('Y-m-d H:i:s') }}"><span data-timer></span></span>@endif
              @if ($b->source !== 'online')<span>{{ \App\Models\Booking::SOURCES[$b->source] ?? $b->source }}</span>@endif
              @if ($b->deposit_pence)<span>{{ __('Deposit :v1 :v2', ['v1' => (\App\Models\Booking::money($b->deposit_pence)), 'v2' => ($b->paid ?: 'unpaid')]) }}</span>@endif
            </div>
            @if ($b->guest?->allergies)<div class="allergy-line">{{ __('⚠ Allergies: :v1', ['v1' => ($b->guest->allergies)]) }}</div>@endif
            @if ($b->notes)<div class="note-line">✎ {{ $b->notes }}</div>@endif
            @if ($b->guest?->notes)<div class="note-line muted">{{ __('Guest notes: :v1', ['v1' => ($b->guest->notes)]) }}</div>@endif
          </div>
          <div class="acts" data-stop>
            @foreach ([
              'pending' => ['confirmed' => 'Confirm', 'cancelled' => 'Decline'],
              'confirmed' => ['arrived' => 'Arrived', 'seated' => 'Seat', 'no_show' => 'No-show'],
              'arrived' => ['seated' => 'Seat'],
              'seated' => ['completed' => 'Finished'],
            ][$b->status] ?? [] as $to => $label)
              <form method="post" action="{{ route('app.bookings.status', [$r, $b]) }}" data-offline="status" data-offline-label="{{ $b->name }}: {{ $label }}" data-offline-done="{{ $label }}" @if (in_array($to, ['cancelled', 'no_show'])) data-confirm="{{ $to === 'cancelled' ? 'Decline this booking? We’ll email the guest.' : 'Mark as a no-show?' }}" @endif>@csrf
                <input type="hidden" name="status" value="{{ $to }}">
                <button class="btn btn-sm {{ in_array($to, ['confirmed', 'seated']) ? 'btn-primary' : 'btn-ghost' }}">{{ $label }}</button>
              </form>
            @endforeach
          </div>
        </div>
      @endforeach
    </div>
  @endif
@endif

{{-- Add booking drawer --}}
<div class="drawer-bg" data-drawer-bg></div>
<aside class="drawer" id="drawer-add" aria-label="{{ __('Add a booking') }}" data-drawer>
  <button class="btn btn-ghost btn-sm drawer-x" type="button" data-close aria-label="{{ __('Close') }}">@include('partials.icon', ['name' => 'x'])</button>
  <h2>{{ __('New booking') }}</h2>
  @if (session('from_enquiry') && ! $errors->any())<div class="notice">{{ __('Booking the group enquiry from :v1. Pick a time and tables, then save: the enquiry is marked as booked.', ['v1' => (session('from_enquiry'))]) }}</div>@endif
  @if (session('from_waitlist') && ! $errors->any())<div class="notice">{{ __('Booking :v1 from the waitlist. Pick a time and table, then save: they come off the waitlist.', ['v1' => (session('from_waitlist'))]) }}</div>@endif
  @if ($errors->has('booking') || session('open_add'))<div class="notice notice-err">{{ $errors->first('booking') ?: $errors->first() }}</div>@endif
  <form method="post" action="{{ route('app.blocks.store', $r) }}" data-block-form hidden>
    @csrf
    <div class="seg"><label><input type="radio" data-back-booking> {{ __('Booking') }}</label><label><input type="radio" data-back-walkin> {{ __('Walk-in now') }}</label><label><input type="radio" checked> {{ __('Block table') }}</label></div>
    <p class="muted" style="margin-top:0">{{ __('Take tables out of use for a time, e.g. a private party, repairs or tables kept for walk-ins. Nobody can book them then, online or here.') }}</p>
    @php $blockErr = collect(['block', 'tables', 'from', 'until', 'date', 'times'])->first(fn ($k) => $errors->has($k)); @endphp
    @if ($blockErr)<div class="notice notice-err" data-block-open>{{ $errors->first($blockErr) }}</div>@endif
    <div class="field"><span>{{ __('Tables') }} <button type="button" class="linkish" data-block-all>{{ __('All') }}</button> · <button type="button" class="linkish" data-block-none>{{ __('None') }}</button></span>
      <div class="chips">@foreach ($tables as $t)<label class="chip"><input type="checkbox" name="tables[]" value="{{ $t->id }}" data-block-table> {{ $t->name }}</label>@endforeach</div></div>
    <div class="grid-2">
      <label class="field"><span>{{ __('Date') }}</span><input type="date" name="date" value="{{ $day->format('Y-m-d') }}" required data-block-date></label>
      <label class="check" style="align-self:end;margin-bottom:18px"><input type="checkbox" name="all_day" value="1" data-block-allday> {{ __('All day') }}</label>
    </div>
    <div class="grid-2" data-block-times>
      <label class="field"><span>{{ __('From') }}</span><input type="time" name="from" step="300" data-block-from></label>
      <label class="field"><span>{{ __('Until') }}</span><input type="time" name="until" step="300" data-block-until></label>
    </div>
    <label class="field"><span>{{ __('Reason') }} <small>{{ __('(optional, staff only)') }}</small></span><input name="note" maxlength="120" placeholder="{{ __('e.g. Private party, broken chair') }}"></label>
    <div class="grid-2">
      <label class="field"><span>{{ __('Repeat') }}</span><select name="repeat" data-block-repeat><option value="none">{{ __('Just this once') }}</option><option value="daily">{{ __('Every day') }}</option><option value="weekly">{{ __('Every week') }}</option></select></label>
      <label class="field" data-block-times-n hidden><span>{{ __('How many times') }}</span><input type="number" name="times" min="1" max="52" value="4"></label>
    </div>
    <button class="btn btn-primary">{{ __('Block tables') }}</button>
  </form>
  <form method="post" action="{{ route('app.bookings.store', $r) }}" data-offline="booking" data-offline-label="New booking" data-add-form data-avail="{{ route('app.availability', $r) }}">
    @csrf
    @if (old('waitlist_entry'))<input type="hidden" name="waitlist_entry" value="{{ old('waitlist_entry') }}">@endif
    @if (old('enquiry'))<input type="hidden" name="enquiry" value="{{ old('enquiry') }}">@endif
    <div class="seg">
      <label><input type="radio" name="source" value="phone" {{ old('source', request('source') === 'walkin' ? 'walkin' : 'phone') === 'phone' ? 'checked' : '' }}> {{ __('Booking') }}</label>
      <label><input type="radio" name="source" value="walkin" {{ old('source', request('source')) === 'walkin' ? 'checked' : '' }}> {{ __('Walk-in now') }}</label>
      <label><input type="radio" name="source" value="block" data-block-tab> {{ __('Block table') }}</label>
    </div>
    <div class="field"><span>{{ __('People') }}</span>
      <div class="party" data-party>
        @for ($i = 1; $i <= 10; $i++)<button type="button" data-n="{{ $i }}" class="{{ $presetParty === $i ? 'on' : '' }}">{{ $i }}</button>@endfor
        <input type="number" name="party" min="1" max="99" value="{{ $presetParty }}" class="input" style="width:80px;height:46px" aria-label="{{ __('People') }}">
      </div>
    </div>
    <div data-when @if (old('source', request('source')) === 'walkin') hidden @endif>
      <div class="grid-2">
        <label class="field"><span>{{ __('Date') }}</span><input type="date" name="date" value="{{ old('date', $day->format('Y-m-d')) }}" required></label>
        <label class="field"><span>{{ __('Time') }}</span><input type="time" name="time" step="900" value="{{ old('time', preg_match('/^\d{2}:\d{2}$/', (string) request('time')) ? request('time') : '') }}"></label>
      </div>
      <div class="field"><span>{{ __('Free times') }} <small>{{ __('(tap one, or type any time above)') }}</small></span><div class="slots" data-slots></div></div>
    </div>
    <div class="grid-2">
      <label class="field"><span>{{ __('Name') }}</span><input name="name" value="{{ old('name') }}" autocomplete="off"></label>
      <label class="field"><span>{{ __('Phone') }}</span><input name="phone" type="tel" value="{{ old('phone') }}" autocomplete="off"></label>
    </div>
    <label class="field"><span>{{ __('Email') }}</span><input name="email" type="email" value="{{ old('email') }}" autocomplete="off"></label>
    <div class="grid-2">
      <label class="field"><span>{{ __('Table') }}</span>
        <select name="table_id"><option value="">{{ __('Best free table') }}</option>
          @foreach ($tables as $t)<option value="{{ $t->id }}" @selected(old('table_id', request('table')) == $t->id)>{{ $t->label() }}</option>@endforeach
          @if (($combos ?? collect())->isNotEmpty())<optgroup label="Joined tables">@foreach ($combos as $c)<option value="c{{ $c->id }}" @selected(old('table_id') === 'c' . $c->id)>{{ $c->label($tables) }}</option>@endforeach</optgroup>@endif
        </select></label>
      <label class="field"><span>{{ __('Length (minutes)') }}</span><input type="number" name="minutes" min="15" max="600" step="15" value="{{ old('minutes') }}" placeholder="{{ __('Automatic') }}"></label>
    </div>
    <label class="field"><span>{{ __('Allergies') }} <small>{{ __('(saved on the guest for next time)') }}</small></span><input name="allergies" value="{{ old('allergies') }}" maxlength="500" placeholder="{{ __('e.g. Nut allergy') }}"></label>
    <label class="field"><span>{{ __('Notes') }}</span><textarea name="notes" rows="2" placeholder="{{ __('Occasion, high chair, seating…') }}">{{ old('notes') }}</textarea></label>
    <label class="check"><input type="checkbox" name="send_email" value="1" @checked(old('send_email'))> {{ __('Email the guest a confirmation') }}</label>
    <label class="check"><input type="checkbox" name="force" value="1"> {{ __('Double-book the chosen table if it’s taken') }}</label>
    <button class="btn btn-grad btn-lg btn-block">{{ __('Add booking') }}</button>
  </form>
</aside>

<aside class="drawer" id="drawer-booking" aria-label="{{ __('Booking details') }}" data-drawer>
  <button class="btn btn-ghost btn-sm drawer-x" type="button" data-close aria-label="{{ __('Close') }}">@include('partials.icon', ['name' => 'x'])</button>
  <div data-booking-body><p class="muted">{{ __('Loading…') }}</p></div>
</aside>
@endsection

@push('scripts')
<script>
  BookSuite.diary({
    showUrl: @json(route('app.bookings.show', [$r, '__ID__'])),
    feedUrl: @json(route('app.diary.feed', [$r, 'day' => $day->format('Y-m-d')])),
    openAdd: @json((bool) ($errors->any() || session('open_add') || session('from_waitlist') || session('from_enquiry') || request('add'))),
    openId: @json((int) request('open')),
    moveUrl: @json(route('app.bookings.move', [$r, '__ID__'])),
    now: @json($r->wallNow()->format('Y-m-d H:i:s')),
  });
</script>
@endpush
