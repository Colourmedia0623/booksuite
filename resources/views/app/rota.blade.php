@extends('layouts.app')
@section('title', __('Rota'))
@section('heading', __('Rota'))
@php use App\Models\Booking; $r = $restaurant; $wk = $mon->format('Y-m-d'); $today = $r->wallNow()->format('Y-m-d'); $dayHours = []; $dayCost = []; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.staff', $r) }}">{{ __('Staff') }}</a> <a class="btn btn-ghost" href="{{ route('app.rota', [$r, 'week' => $wk, 'print' => 1]) }}" target="_blank" rel="noopener">{{ __('Print') }}</a>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px">
  <div class="row" style="gap:6px"><a class="btn btn-ghost btn-sm" href="{{ route('app.rota', [$r, 'week' => $mon->subWeek()->format('Y-m-d')]) }}" aria-label="{{ __('Previous week') }}">←</a><b style="font-size:18px;padding:0 6px">{{ __('Week of :v1', ['v1' => ($mon->format(\App\Support\Region::fmt('j F Y')))]) }}</b><a class="btn btn-ghost btn-sm" href="{{ route('app.rota', [$r, 'week' => $mon->addWeek()->format('Y-m-d')]) }}" aria-label="{{ __('Next week') }}">→</a> <a class="btn btn-ghost btn-sm" href="{{ route('app.rota', $r) }}">{{ __('This week') }}</a></div>
  <form method="post" action="{{ route('app.rota.copy', $r) }}">@csrf<input type="hidden" name="week" value="{{ $wk }}"><button class="btn btn-ghost btn-sm">{{ __('Copy last week’s shifts') }}</button></form>
</div>
@if ($staff->isEmpty())
  <div class="card"><p>{{ __('Add your team first, in') }} <a href="{{ route('app.staff', $r) }}">{{ __('Staff') }}</a>.</p></div>
@else
<div class="card rota-wrap" style="padding:0">
  <table class="rota" data-rota data-save="{{ route('app.rota.save', $r) }}" data-del="{{ route('app.rota.delete', $r) }}">
    <thead><tr><th>{{ __('Team') }}</th>@foreach ($days as $day)<th class="{{ $day->format('Y-m-d') === $today ? 'today' : '' }}">{{ $day->format('D') }}<small>{{ $day->format(\App\Support\Region::fmt('j M')) }}</small></th>@endforeach<th>{{ __('Hours') }}</th></tr></thead>
    <tbody>
      @foreach ($staff as $p)
        @php $hrs = 0; @endphp
        <tr>
          <th><a href="{{ route('app.staff.show', [$r, $p]) }}">{{ $p->name }}</a><small>{{ $p->job ?: ($p->role === 'manager' ? __('Manager') : '') }}{{ $p->in_tips ? '' : __(' · not in tips') }}</small></th>
          @foreach ($days as $day)
            @php $key = $p->id . '|' . $day->format('Y-m-d'); $off = $off[$key] ?? null; $av = $p->availableOn($day->dayOfWeekIso); $list = $shifts[$key] ?? collect(); @endphp
            <td class="{{ $off ? 'is-off' : ($av === 'off' ? 'is-unav' : '') }}" data-cell data-staff="{{ $p->id }}" data-name="{{ $p->name }}" data-date="{{ $day->format('Y-m-d') }}" data-day="{{ $day->format(\App\Support\Region::fmt('D j M')) }}"
              data-warn="{{ $off ? $p->name . ' is off: ' . $off->label() . ($off->note ? ' (' . $off->note . ')' : '') : ($av === 'off' ? $p->name . ' isn’t usually available on ' . $day->format('l') . 's.' : ($av ? $p->name . ' is usually available ' . $av . ' on ' . $day->format('l') . 's.' : '')) }}">
              @if ($off)<span class="rota-off">{{ $off->label() }}</span>@elseif ($av && $av !== 'off' && $list->isEmpty())<span class="rota-av">{{ $av }}</span>@endif
              @foreach ($list as $sh)
                @php $hrs += $sh->hours(); $dayHours[$day->format('Y-m-d')] = ($dayHours[$day->format('Y-m-d')] ?? 0) + $sh->hours(); if ($p->hourly_pence) { $dayCost[$day->format('Y-m-d')] = ($dayCost[$day->format('Y-m-d')] ?? 0) + $sh->hours() * $p->hourly_pence; } @endphp
                <button type="button" class="rota-shift" data-shift="{{ json_encode(['id' => $sh->id, 'starts' => substr($sh->starts, 0, 5), 'ends' => substr($sh->ends, 0, 5), 'break' => $sh->break_minutes, 'note' => $sh->note]) }}">{{ $sh->label() }}@if ($sh->note)<small>{{ $sh->note }}</small>@endif</button>
              @endforeach
              <button type="button" class="rota-add" aria-label="Add a shift for {{ $p->name }} on {{ $day->format('l') }}">+</button>
            </td>
          @endforeach
          <td class="rota-tot">{{ rtrim(rtrim(number_format($hrs, 2), '0'), '.') ?: '–' }}</td>
        </tr>
      @endforeach
    </tbody>
    <tfoot><tr><th>{{ __('Hours:v1', ['v1' => (array_sum($dayCost) ? ' · labour' : '')]) }}</th>@foreach ($days as $day)@php $k = $day->format('Y-m-d'); @endphp<td>{{ isset($dayHours[$k]) ? rtrim(rtrim(number_format($dayHours[$k], 2), '0'), '.') : '–' }}@if (! empty($dayCost[$k]))<small>{{ Booking::money((int) round($dayCost[$k])) }}</small>@endif</td>@endforeach<td><b>{{ rtrim(rtrim(number_format(array_sum($dayHours), 2), '0'), '.') ?: '–' }}</b>@if (array_sum($dayCost))<small>{{ Booking::money((int) round(array_sum($dayCost))) }}</small>@endif</td></tr></tfoot>
  </table>
</div>
<p class="muted" style="font-size:13px">{{ __('Tap a shift to change it, or + to add one. Grey days are when someone is off or not usually available. Each day’s tips are shared between the people on the rota that day.') }}</p>
@endif

<dialog class="sheet" data-shift-dlg>
  <form method="dialog" data-shift-form>
    <h2 data-shift-title>{{ __('Shift') }}</h2>
    <p class="notice notice-warn" data-shift-warn hidden></p>
    <input type="hidden" name="id"><input type="hidden" name="staff_id"><input type="hidden" name="date">
    <div class="row" style="gap:6px;flex-wrap:wrap;margin-bottom:10px">
      @foreach ([['Lunch', '11:00', '15:00'], ['Dinner', '17:00', '23:00'], ['All day', '10:00', '22:00'], ['Close', '18:00', '00:30']] as [$n, $a, $b])<button type="button" class="btn btn-ghost btn-sm" data-preset="{{ $a }}|{{ $b }}">{{ $n }} {{ $a }}–{{ $b }}</button>@endforeach
    </div>
    <div class="grid-2">
      <label class="field"><span>{{ __('Starts') }}</span><input type="time" name="starts" required></label>
      <label class="field"><span>{{ __('Ends') }} <small>{{ __('(after midnight is fine)') }}</small></span><input type="time" name="ends" required></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>{{ __('Unpaid break (minutes)') }}</span><input type="number" name="break_minutes" min="0" max="240" value="0"></label>
      <label class="field"><span>{{ __('Note') }} <small>{{ __('(e.g. Bar, Opening)') }}</small></span><input name="note" maxlength="80"></label>
    </div>
    <p class="err" data-shift-err hidden></p>
    <div class="row" style="gap:8px"><button class="btn btn-ghost" value="cancel" formnovalidate>{{ __('Cancel') }}</button><button type="button" class="btn btn-ghost" data-shift-del hidden>{{ __('Remove shift') }}</button><button type="button" class="btn btn-primary" data-shift-save>{{ __('Save') }}</button></div>
  </form>
</dialog>
@endsection
@push('scripts')
<script>
(function () {
  var t = document.querySelector('[data-rota]'); if (!t) { return; }
  var dlg = document.querySelector('[data-shift-dlg]'), f = document.querySelector('[data-shift-form]'), token = document.querySelector('meta[name=csrf-token]').content;
  function open(cell, shift) {
    f.reset();
    f.id.value = shift ? shift.id : ''; f.staff_id.value = cell.dataset.staff; f.date.value = cell.dataset.date;
    f.starts.value = shift ? shift.starts : '17:00'; f.ends.value = shift ? shift.ends : '23:00'; f.break_minutes.value = shift ? shift.break : 0; f.note.value = shift && shift.note ? shift.note : '';
    document.querySelector('[data-shift-title]').textContent = cell.dataset.name + ' · ' + cell.dataset.day;
    var w = document.querySelector('[data-shift-warn]'); w.textContent = cell.dataset.warn; w.hidden = !cell.dataset.warn;
    document.querySelector('[data-shift-del]').hidden = !shift; document.querySelector('[data-shift-err]').hidden = true;
    dlg.showModal();
  }
  t.addEventListener('click', function (e) {
    var cell = e.target.closest('[data-cell]'); if (!cell) { return; }
    var s = e.target.closest('[data-shift]');
    open(cell, s ? JSON.parse(s.getAttribute('data-shift')) : null);
  });
  document.querySelectorAll('[data-preset]').forEach(function (b) { b.addEventListener('click', function () { var p = b.getAttribute('data-preset').split('|'); f.starts.value = p[0]; f.ends.value = p[1]; }); });
  function send(url, data) {
    return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(data) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) { throw new Error(j.errors ? Object.values(j.errors)[0][0] : (j.message || 'Couldn’t save.')); } return j; }); });
  }
  function fail(e) { var el = document.querySelector('[data-shift-err]'); el.textContent = e.message; el.hidden = false; }
  document.querySelector('[data-shift-save]').addEventListener('click', function () {
    var d = {}; new FormData(f).forEach(function (v, k) { d[k] = v; });
    send(t.dataset.save, d).then(function () { location.reload(); }).catch(fail);
  });
  document.querySelector('[data-shift-del]').addEventListener('click', function () { send(t.dataset.del, { id: f.id.value }).then(function () { location.reload(); }).catch(fail); });
})();
</script>
@endpush
