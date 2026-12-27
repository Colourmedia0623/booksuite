@extends('layouts.app')
@section('title', $A['name'] . ' calendar')
@section('heading', $A['name'] . ' calendar')
@php
  $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p);
  $D = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $day, 'UTC');
  $toMin = fn ($hm) => (int) substr($hm, 0, 2) * 60 + (int) substr($hm, 3, 2);
  $o = $toMin($open); $c = $toMin($close);
  // Taller for short bookings (10-minute tee times), so each has room to show.
  $shortest = max(5, (int) ($services->min('duration_min') ?: 30)); $snapMin = max(5, min(15, (int) ($services->min('interval_min') ?: 15)));
  $ppm = $shortest < 30 ? round(30 / $shortest, 2) : 1.2; $H = ($c - $o) * $ppm;
  $q = fn ($x = []) => route('app.spa', array_merge([$r, 'day' => $day, 'view' => $view, 'cat' => $cat ?: null, 'area' => $A['key'], 'site' => $site], $x));
  $colKey = $view === 'staff' ? 'staff_id' : 'room_id';
@endphp
@section('actions')
  <a class="btn btn-ghost"  href="{{ route('app.spa.print', [$restaurant, 'day' => $day, 'area' => $A['key']]) }}" target="_blank">{{ __('Print the day') }}</a>
  <button type="button" class="btn btn-primary" data-newbooking>@include('partials.icon', ['name' => 'plus']) {{ __('New booking') }}</button>
@endsection
@section('content')
@include('partials.leisure-tabs', ['route' => 'app.spa'])
<h2 class="spa-day">{{ $D->format('l jS M y') }} <small class="muted">{{ __(':v1 booked · :v2', ['v1' => ($counts['booked']), 'v2' => ($m($counts['revenue']))]) }}</small></h2>
<div class="spa-bar">
  <div class="spa-nav">
    <a class="spa-navbtn" href="{{ $q(['day' => $D->subDay()->format('Y-m-d')]) }}" aria-label="{{ __('Day before') }}">‹</a>
    <form method="get" class="spa-date"><input type="hidden" name="view" value="{{ $view }}"><input type="hidden" name="cat" value="{{ $cat }}"><input type="hidden" name="area" value="{{ $A['key'] }}"><input type="hidden" name="site" value="{{ $site }}"><input type="date" name="day" value="{{ $day }}" aria-label="{{ __('Day') }}" onchange="this.form.submit()"></form>
    @if ($day !== $today)<a class="spa-navbtn" href="{{ $q(['day' => $today]) }}">{{ __('Today') }}</a>@endif
    <a class="spa-navbtn" href="{{ $q(['day' => $D->addDay()->format('Y-m-d')]) }}" aria-label="{{ __('Day after') }}">›</a>
  </div>
  @php $segs = array_intersect_key(['staff' => $A['staff'], 'room' => $A['rooms'], 'facility' => $A['facilities']], array_flip($views)); @endphp
  @if (count($segs) > 1)<div class="spa-seg">@foreach ($segs as $k => $l)<a class="{{ $view === $k ? 'on' : '' }}" href="{{ $q(['view' => $k]) }}">{{ $l }}</a>@endforeach</div>@endif
  <form method="get" class="spa-filter"><input type="hidden" name="day" value="{{ $day }}"><input type="hidden" name="view" value="{{ $view }}"><input type="hidden" name="area" value="{{ $A['key'] }}"><input type="hidden" name="site" value="{{ $site }}">
    <select name="cat" onchange="this.form.submit()" aria-label="{{ __('Filter by type') }}"><option value="">{{ __('Filter: all :v1', ['v1' => ($A['many'])]) }}</option>@foreach ($categories as $k)<option @selected($cat === $k)>{{ $k }}</option>@endforeach</select>
    @if ($cat)<a href="{{ $q(['cat' => null]) }}">{{ __('Reset') }}</a>@endif
  </form>
  @if ($sites->count() > 1)<div class="spa-seg">@foreach ($sites->prepend(null) as $sx)<a class="{{ $site === $sx ? 'on' : '' }}" href="{{ $q(['site' => $sx]) }}">{{ $sx ?? 'All ' . strtolower($A['sites']) }}</a>@endforeach</div>@endif
</div>
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
<p class="notice notice-info" data-pastebar hidden>{{ __('Click a time in the calendar to paste the booking.') }} <button type="button" class="btn btn-ghost btn-sm" data-pastecancel>{{ __('Cancel') }}</button></p>

@if ($cols->isEmpty())
  <div class="card"><p>{{ __('No :v1 set up yet for :v2.', ['v1' => (strtolower(['staff' => $A['staff'], 'room' => $A['rooms'], 'facility' => $A['facilities']][$view])), 'v2' => (strtolower($A['name'] ?? 'this area'))]) }} @if (auth()->user()->can_($r, 'manager'))<a href="{{ route('app.spa.setup', [$r, 'area' => $A['key']]) }}">{{ __('Add them in set-up') }}</a>.@endif</p></div>
@else
<div class="spa-cal" data-spacal data-day="{{ $day }}" data-open="{{ $o }}" data-ppm="{{ $ppm }}" data-snap="{{ $snapMin }}" data-view="{{ $view }}" data-move="{{ route('app.spa.move', [$r, '__ID__']) }}" data-token="{{ csrf_token() }}">
  <div class="spa-head" style="grid-template-columns: 64px repeat({{ $cols->count() }}, minmax(170px, 1fr))">
    <span></span>
    @foreach ($cols as $col)<div class="spa-colhead">@if ($col->site && $sites->count() > 1 && ! $site)<em class="spa-site">{{ $col->site }}</em>@endif<b>{{ $col->name }}</b><small>{{ $col->subtitle ?: ($col->kind === 'facility' ? 'Up to ' . $col->capacity . ' at once' : '') }}</small></div>@endforeach
  </div>
  <div class="spa-body" style="grid-template-columns: 64px repeat({{ $cols->count() }}, minmax(170px, 1fr)); height: {{ $H }}px">
    <div class="spa-times">@for ($t = $o; $t < $c; $t += 60)<span style="top: {{ ($t - $o) * $ppm }}px">{{ sprintf('%02d:%02d', intdiv($t, 60), $t % 60) }}</span>@endfor</div>
    @foreach ($cols as $col)
      <div class="spa-col" data-col="{{ $col->id }}" data-colname="{{ $col->name }}">
        @for ($t = $o; $t < $c; $t += 30)<i class="spa-line{{ $t % 60 ? ' half' : '' }}" style="top: {{ ($t - $o) * $ppm }}px"></i>@endfor
        @foreach ($appts->where($colKey, $col->id) as $a)
          @php
            $top = ($toMin($a->starts_at->format('H:i')) - $o) * $ppm; $h = max(24, $a->service->duration_min * $ppm);
            $other = $view === 'staff' ? $a->room?->name : $a->staff?->name;
          @endphp
          <div class="spa-appt st-{{ $a->status }}{{ $a->medical ? ' has-med' : '' }}{{ $h < 62 ? ' short' : '' }}{{ $h < 34 ? ' tiny' : '' }}" style="top: {{ $top }}px; height: {{ $h }}px; --c: {{ $a->service->colourOrDefault() }}" data-appt="{{ $a->id }}" data-start="{{ $a->starts_at->format('H:i') }}" data-order="{{ $a->order_ref }}" title="{{ $a->name }} · {{ $a->service->name }} · {{ $a->starts_at->format('H:i') }}–{{ $a->ends_at->format('H:i') }}{{ $a->medical ? ' · HEALTH: ' . $a->medical : '' }}">
            <div class="spa-appt-top">
              <span class="spa-tags">@if ($a->medical)<em class="med">{{ __('! Health') }}</em>@endif @if ($a->paid)<em>{{ __('Paid') }}</em>@endif @if ($a->stay)<em>{{ $a->stay->unit?->name ?? __('Staying') }}</em>@endif @if ($a->status !== 'booked')<em>{{ \App\Models\SpaAppointment::STATUSES[$a->status] }}</em>@endif</span>
              <button type="button" class="spa-more" data-menu="{{ $a->id }}" aria-label="Options for {{ $a->name }}">⋯</button>
            </div>
            <b>{{ $a->name }}{{ $a->people > 1 ? ' · ' . $a->people . ' people' : '' }}</b>
            <small class="spa-svc">{{ $a->starts_at->format('H:i') }}–{{ $a->ends_at->format('H:i') }} · {{ $a->service->name }}{{ $other ? ', ' . $other : '' }}</small>
            @if ($a->medical)<span class="spa-med">! {{ $a->medical }}</span>@endif
          </div>
        @endforeach
      </div>
    @endforeach
  </div>
</div>
@endif

<div class="spa-menu" data-menupop hidden>
  <button type="button" data-act="open">{{ __('Open booking') }}</button>
  <button type="button" data-act="arrived">{{ __('Mark arrived') }}</button>
  <button type="button" data-act="completed">{{ __('Mark completed') }}</button>
  <button type="button" data-act="copy">{{ __('Copy booking') }}</button>
  <button type="button" data-act="copyall">{{ __('Copy all bookings for this order') }}</button>
  <button type="button" data-act="cancelled" class="danger">{{ __('Cancel booking') }}</button>
</div>

{{-- One pop-up per booking: details, notes and actions. --}}
@foreach ($appts as $a)
  <dialog class="spa-dlg" id="appt-{{ $a->id }}">
    <form method="post" action="{{ route('app.spa.update', [$r, $a]) }}">@csrf
      <div class="row" style="justify-content:space-between;align-items:flex-start;gap:10px">
        <div><h2 style="margin:0">{{ $a->name }}</h2><p class="muted" style="margin:2px 0 0">{{ $a->service->name }} · {{ $a->starts_at->format('D j M, H:i') }}–{{ $a->ends_at->format('H:i') }} · {{ $m($a->price_pence) }}{{ $a->paid ? __(' · paid') : '' }}</p>
          <p class="muted" style="margin:2px 0 0">{{ __(':v1:v2 · ref :v3', ['v1' => (collect([$a->staff?->name, $a->room?->name])->filter()->implode(' · ')), 'v2' => ($a->stay ? ' · staying in ' . ($a->stay->unit?->name ?? 'a room') . ($a->to_room ? ', charged to the room' : '') : ''), 'v3' => ($a->ref)]) }}</p></div>
        <button type="button" class="btn btn-ghost btn-sm" onclick="this.closest('dialog').close()" aria-label="{{ __('Close') }}">×</button>
      </div>
      <div class="grid-2" style="margin-top:12px">
        <label class="field"><span>{{ __('Name') }}</span><input name="name" maxlength="120" value="{{ $a->name }}"></label>
        <label class="field"><span>{{ __('Phone') }}</span><input name="phone" maxlength="40" value="{{ $a->phone }}"></label>
      </div>
      <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" maxlength="190" value="{{ $a->email }}"></label>
      @if ($a->medical)<div class="spa-med-box"><b>{{ __('! Health alert') }}</b> {{ $a->medical }}</div>@endif
      <label class="field med-field"><span>{{ __('Health notes') }} <small>{{ __('(allergies, pregnancy, injuries: shown to the :v1)', ['v1' => ($A['staff1'])]) }}</small></span><input name="medical" maxlength="500" value="{{ $a->medical }}"></label>
      <label class="field"><span>{{ __('Notes') }}</span><textarea name="notes" rows="2" maxlength="1000">{{ $a->notes }}</textarea></label>
      <div class="row" style="gap:6px;flex-wrap:wrap">
        <button class="btn btn-primary" name="do" value="save">{{ __('Save') }}</button>
        @foreach (['arrived' => 'Arrived', 'completed' => 'Completed', 'no_show' => 'No-show'] as $k => $l)@if ($a->status !== $k)<button class="btn btn-ghost" name="do" value="{{ $k }}">{{ $l }}</button>@endif @endforeach
        <button class="btn btn-ghost" name="do" value="{{ $a->paid ? 'unpaid' : 'paid' }}">{{ $a->paid ? __('Mark unpaid') : __('Mark paid') }}</button>
        <button class="btn btn-ghost danger" name="do" value="cancelled" onclick="return confirm('Cancel this booking?')">{{ __('Cancel booking') }}</button>
      </div>
    </form>
  </dialog>
@endforeach

{{-- New booking. --}}
<dialog class="spa-dlg" id="spa-new">
  <form method="post" action="{{ route('app.spa.store', $r) }}">@csrf
    <input type="hidden" name="view" value="{{ $view }}">
    <div class="row" style="justify-content:space-between"><h2 style="margin:0">{{ __('New booking') }}</h2><button type="button" class="btn btn-ghost btn-sm" onclick="this.closest('dialog').close()" aria-label="{{ __('Close') }}">×</button></div>
    @if ($services->isEmpty())<p>{{ __('Set up your :v1 first, in', ['v1' => ($A['many'])]) }} <a href="{{ route('app.spa.setup', [$r, 'area' => $A['key']]) }}">{{ __(':v1 set-up', ['v1' => ($A['name'])]) }}</a>.</p>@else
    <label class="field"><span>{{ $A['One'] }}</span><select name="spa_service_id" required data-svc>
      @foreach ($services->groupBy(fn ($s) => $s->category ?: $A['Many']) as $g => $list)<optgroup label="{{ $g }}">@foreach ($list as $s)<option value="{{ $s->id }}" data-needs="{{ $s->needs }}" data-res="{{ $s->resources->pluck('id')->implode(',') }}" data-max="{{ max(1, $s->max_people) }}">{{ $s->name }} · {{ $s->length() }} · {{ $m($s->price_pence) }}{{ $s->per_person ? ' each' : '' }}</option>@endforeach</optgroup>@endforeach
    </select></label>
    <label class="field" data-peoplebox><span>{{ __('People') }}</span><input type="number" name="people" min="1" max="50" value="1" data-npeople></label>
    <div class="grid-2">
      <label class="field"><span>{{ __('Day') }}</span><input type="date" name="day" value="{{ $day }}" data-nday></label>
      <label class="field"><span>{{ __('Time') }}</span><select data-ntime>@for ($t = $o; $t < $c; $t += max(5, min($services->min('interval_min') ?: 15, 15)))<option>{{ sprintf('%02d:%02d', intdiv($t, 60), $t % 60) }}</option>@endfor</select></label>
    </div>
    <input type="hidden" name="start" data-nstart>
    <div class="grid-2">
      <label class="field" data-staffbox><span>{{ ucfirst($A['staff1']) }}</span><select name="staff_id" data-nstaff>@foreach ($r->spaResources()->where('area', $A['key'])->where('kind', 'staff')->where('active', true)->orderBy('sort')->get() as $x)<option value="{{ $x->id }}">{{ $x->name }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Room or facility') }}</span><select name="room_id" data-nroom><option value="">{{ __('First free') }}</option>@foreach ($r->spaResources()->where('area', $A['key'])->whereIn('kind', ['room', 'facility'])->where('active', true)->orderBy('site')->orderBy('sort')->get() as $x)<option value="{{ $x->id }}">{{ $x->site ? $x->site . ': ' : '' }}{{ $x->name }}</option>@endforeach</select></label>
    </div>
    @if ($inHouse->count())
      <label class="field"><span>{{ __('Staying with us?') }} <small>{{ __('(links the booking to their room)') }}</small></span><select name="stay_id" data-nstay><option value="">{{ __('Not staying / walk-in') }}</option>@foreach ($inHouse as $st)<option value="{{ $st->id }}">{{ $st->name }} · {{ $st->unit?->name ?? $st->type?->name }}</option>@endforeach</select></label>
      <label class="switch" data-toroom hidden><input type="checkbox" name="to_room" value="1" checked> {{ __('Charge to their room bill when it’s done') }}</label>
    @endif
    <div data-guestbox>
      <label class="field"><span>{{ __('Guest name') }}</span><input name="name" maxlength="120"></label>
      <div class="grid-2"><label class="field"><span>{{ __('Phone') }}</span><input name="phone" maxlength="40"></label><label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" maxlength="190"></label></div>
    </div>
    <label class="field"><span>{{ __('Health notes') }} <small>{{ __('(optional)') }}</small></span><input name="medical" maxlength="500"></label>
    <div class="grid-2"><label class="field"><span>{{ __('Price') }} <small>{{ __('(leave for the usual price)') }}</small></span><input name="price" inputmode="decimal" placeholder="{{ __('Usual price') }}"></label><label class="switch" style="align-self:end;margin-bottom:12px"><input type="checkbox" name="paid" value="1"> {{ __('Paid already') }}</label></div>
    <label class="field"><span>{{ __('Notes') }}</span><textarea name="notes" rows="2" maxlength="1000"></textarea></label>
    <button class="btn btn-primary">{{ __('Book') }}</button>
    @endif
  </form>
</dialog>

<script>
(function () {
  // How many people: only for things more than one can do at once (a four-ball, a court, a class).
  var sv = document.querySelector('[data-svc]'), pb = document.querySelector('[data-peoplebox]'), pn = document.querySelector('[data-npeople]');
  function fit() { if (!sv || !pb) { return; } var o = sv.options[sv.selectedIndex], mx = o ? +(o.getAttribute('data-max') || 1) : 1; pb.hidden = mx < 2; pn.max = mx; if (+pn.value > mx) { pn.value = mx; } }
  if (sv) { sv.addEventListener('change', fit); fit(); }
})();
</script>
<script>
(function () {
  var cal = document.querySelector('[data-spacal]');
  var dlgNew = document.getElementById('spa-new');
  // New booking: from the button or by clicking an empty time.
  var svc = dlgNew.querySelector('[data-svc]'), staff = dlgNew.querySelector('[data-nstaff]'), room = dlgNew.querySelector('[data-nroom]'), tm = dlgNew.querySelector('[data-ntime]'), dy = dlgNew.querySelector('[data-nday]'), st = dlgNew.querySelector('[data-nstart]');
  function fitChoices() {
    if (!svc) { return; }
    var o = svc.selectedOptions[0], ok = (o.dataset.res || '').split(','), needs = o.dataset.needs;
    dlgNew.querySelector('[data-staffbox]').hidden = needs === 'facility';
    [].forEach.call(staff.options, function (x) { x.hidden = ok.indexOf(x.value) < 0; });
    if (staff.selectedOptions[0] && staff.selectedOptions[0].hidden) { var f = [].find.call(staff.options, function (x) { return !x.hidden; }); if (f) { staff.value = f.value; } }
    [].forEach.call(room.options, function (x) { x.hidden = x.value !== '' && ok.indexOf(x.value) < 0; });
  }
  function syncStart() { if (st) { st.value = dy.value + ' ' + tm.value; } }
  if (svc) { svc.addEventListener('change', fitChoices); tm.addEventListener('change', syncStart); dy.addEventListener('change', syncStart); fitChoices(); syncStart(); }
  var stay = dlgNew.querySelector('[data-nstay]');
  if (stay) { stay.addEventListener('change', function () { dlgNew.querySelector('[data-toroom]').hidden = !stay.value; dlgNew.querySelector('[data-guestbox]').hidden = !!stay.value; }); }
  function openNew(time, col) {
    if (time && tm) { tm.value = time; }
    if (col && cal) { var sel = cal.dataset.view === 'staff' ? staff : room; if (sel && [].some.call(sel.options, function (x) { return x.value === col; })) { sel.value = col; } }
    if (svc && col && cal && cal.dataset.view === 'staff') { var pick = [].find.call(svc.options, function (x) { return (x.dataset.res || '').split(',').indexOf(col) >= 0; }); if (pick) { svc.value = pick.value; } }
    fitChoices(); if (col && cal && cal.dataset.view === 'staff' && staff) { staff.value = col; }
    syncStart(); dlgNew.showModal();
  }
  document.querySelector('[data-newbooking]').addEventListener('click', function () { openNew(); });
  if (!cal) { return; }

  var open = +cal.dataset.open, ppm = +cal.dataset.ppm, day = cal.dataset.day, view = cal.dataset.view;
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var hm = function (min) { return pad(Math.floor(min / 60)) + ':' + pad(min % 60); };
  var step = +(cal.dataset.snap || 15), snap = function (y) { return open + Math.max(0, Math.round(y / ppm / step) * step); };
  var pasting = null;
  function post(id, data) {
    var body = new FormData(); body.append('_token', cal.dataset.token); Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
    return fetch(cal.dataset.move.replace('__ID__', id), { method: 'POST', body: body, headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); });
  }
  function done(j) { if (j.ok) { location.reload(); } else { alert(j.message || 'That time isn’t free.'); location.reload(); } }

  // Click an empty slot: new booking there, or paste a copied one.
  cal.addEventListener('click', function (e) {
    if (e.target.closest('.spa-appt')) { return; }
    var col = e.target.closest('.spa-col'); if (!col) { return; }
    var y = e.clientY - col.getBoundingClientRect().top, t = hm(snap(y));
    if (pasting) { post(pasting.id, { start: day + ' ' + t, column: col.dataset.col, view: view, copy: 1, all: pasting.all ? 1 : 0 }).then(done); return; }
    openNew(t, col.dataset.col);
  });

  // The ⋯ menu.
  var menu = document.querySelector('[data-menupop]'), current = null;
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-menu]');
    if (b) {
      e.stopPropagation(); current = b.closest('.spa-appt');
      menu.querySelector('[data-act="copyall"]').hidden = !current.dataset.order;
      var r = b.getBoundingClientRect(); menu.style.top = (window.scrollY + r.bottom + 4) + 'px'; menu.style.left = (window.scrollX + Math.min(r.left, innerWidth - 260)) + 'px'; menu.hidden = false; return;
    }
    if (!e.target.closest('[data-menupop]')) { menu.hidden = true; }
  });
  menu.addEventListener('click', function (e) {
    var a = e.target.closest('[data-act]'); if (!a || !current) { return; }
    menu.hidden = true; var id = current.dataset.appt, act = a.dataset.act;
    if (act === 'open') { document.getElementById('appt-' + id).showModal(); return; }
    if (act === 'copy' || act === 'copyall') { pasting = { id: id, all: act === 'copyall' }; document.querySelector('[data-pastebar]').hidden = false; cal.classList.add('pasting'); return; }
    if (act === 'cancelled' && !confirm('Cancel this booking?')) { return; }
    var f = document.querySelector('#appt-' + id + ' form'), btn = document.createElement('input'); btn.type = 'hidden'; btn.name = 'do'; btn.value = act; f.appendChild(btn); f.submit();
  });
  document.querySelector('[data-pastecancel]').addEventListener('click', function () { pasting = null; document.querySelector('[data-pastebar]').hidden = true; cal.classList.remove('pasting'); });
  cal.addEventListener('dblclick', function (e) { var a = e.target.closest('.spa-appt'); if (a) { document.getElementById('appt-' + a.dataset.appt).showModal(); } });

  // Drag a booking to another time or column.
  var drag = null;
  cal.addEventListener('pointerdown', function (e) {
    var a = e.target.closest('.spa-appt'); if (!a || e.target.closest('button') || e.button !== 0) { return; }
    var r = a.getBoundingClientRect();
    drag = { el: a, dy: e.clientY - r.top, x0: e.clientX, y0: e.clientY, moved: false, col: a.parentElement };
  });
  document.addEventListener('pointermove', function (e) {
    if (!drag) { return; }
    if (!drag.moved && Math.abs(e.clientX - drag.x0) + Math.abs(e.clientY - drag.y0) < 6) { return; }
    drag.moved = true; drag.el.classList.add('dragging');
    var over = document.elementsFromPoint(e.clientX, e.clientY).find(function (n) { return n.classList && n.classList.contains('spa-col'); });
    if (over && over !== drag.el.parentElement) { over.appendChild(drag.el); }
    var col = drag.el.parentElement, y = e.clientY - col.getBoundingClientRect().top - drag.dy;
    drag.el.style.top = ((snap(y) - open) * ppm) + 'px';
  });
  document.addEventListener('pointerup', function () {
    if (!drag) { return; }
    var d = drag; drag = null;
    if (!d.moved) { return; }
    d.el.classList.remove('dragging');
    var min = open + Math.round(parseFloat(d.el.style.top) / ppm);
    post(d.el.dataset.appt, { start: day + ' ' + hm(min), column: d.el.parentElement.dataset.col, view: view }).then(done);
  });
})();
</script>
@endsection
