@extends('layouts.app')
@section('title', 'Hours & closures')
@section('heading', 'Hours & closures')
@section('content')
@php $r = $restaurant; @endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    <form class="card" method="post" action="{{ route('app.settings.hours', $r) }}">@csrf
      <div class="card-head"><h2>When guests can book</h2></div>
      <p class="muted">The first and last time a table can be booked in each service. Leave a day empty if you don’t take bookings.</p>
      @foreach (\App\Models\ServicePeriod::DAYS as $d => $label)
        @php $list = $periods->get($d, collect())->values(); @endphp
        <div class="hours-day" data-day="{{ $d }}">
          <div class="hours-label"><b>{{ $label }}</b>@if (! $loop->last)<button type="button" class="hours-copy" data-copy-down title="Copy {{ $label }}’s services and times to every day below it">Copy to the days below</button>@endif</div>
          <div>
            @for ($i = 0; $i < max(3, $list->count()); $i++)
              @php $p = $list[$i] ?? null; @endphp
              <div class="period">
                <input type="text" name="periods[{{ $d }}][{{ $i }}][name]" value="{{ $p?->name }}" placeholder="{{ $i === 0 ? 'Lunch' : ($i === 1 ? 'Dinner' : 'Service') }}" aria-label="Service name">
                <input type="time" step="900" name="periods[{{ $d }}][{{ $i }}][first]" value="{{ $p ? substr($p->first_booking, 0, 5) : '' }}" aria-label="First booking"> to
                <input type="time" step="900" name="periods[{{ $d }}][{{ $i }}][last]" value="{{ $p ? substr($p->last_booking, 0, 5) : '' }}" aria-label="Last booking">
              </div>
            @endfor
          </div>
        </div>
      @endforeach
      <button class="btn btn-primary" style="margin-top:14px">Save hours</button>
    </form>
    <script>
    /* Copy one day's services and times to every day below it, so a week can be set up from one day. Nothing is saved until Save hours. */
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-copy-down]');
      if (!b) { return; }
      var day = b.closest('.hours-day'), days = Array.prototype.slice.call(document.querySelectorAll('.hours-day'));
      var src = Array.prototype.map.call(day.querySelectorAll('.period'), function (row) { return Array.prototype.map.call(row.querySelectorAll('input'), function (i) { return i.value; }); });
      var n = 0;
      days.slice(days.indexOf(day) + 1).forEach(function (d) {
        d.querySelectorAll('.period').forEach(function (row, i) {
          var v = src[i] || ['', '', ''];
          row.querySelectorAll('input').forEach(function (inp, k) { inp.value = v[k] || ''; });
        });
        d.classList.remove('hours-copied'); void d.offsetWidth; d.classList.add('hours-copied');
        n++;
      });
      b.textContent = 'Copied to ' + n + (n === 1 ? ' day' : ' days') + '. Save hours to keep it';
      setTimeout(function () { b.textContent = 'Copy to the days below'; }, 4000);
    });
    </script>

    <div class="card" id="closures">
      <h2>Closed dates</h2>
      <p class="muted">Holidays, private events or nights you’re full. Leave the times empty to close all day.</p>
      @if ($closures->isNotEmpty())
        <table class="dtable" style="margin-bottom:16px">
          @foreach ($closures as $c)
            <tr><td><b>{{ $c->date->format(\App\Support\Region::fmt('D j M Y')) }}</b></td><td>{{ $c->from_time || $c->until_time ? substr($c->from_time ?? '00:00', 0, 5) . '–' . substr($c->until_time ?? '24:00', 0, 5) : 'All day' }}</td><td>{{ $c->note }}</td>
              <td style="text-align:right"><form method="post" action="{{ route('app.settings.closures.delete', [$r, $c]) }}">@csrf<button class="btn btn-ghost btn-sm">Remove</button></form></td></tr>
          @endforeach
        </table>
      @endif
      <form method="post" action="{{ route('app.settings.closures', $r) }}">@csrf
        <div class="grid-4">
          <label class="field"><span>From date</span><input type="date" name="date" required min="{{ $r->wallNow()->format('Y-m-d') }}"></label>
          <label class="field"><span>To date</span><input type="date" name="to_date"><small class="hint">optional</small></label>
          <label class="field"><span>From time</span><input type="time" name="from_time" step="900"></label>
          <label class="field"><span>Until</span><input type="time" name="until_time" step="900"></label>
        </div>
        <label class="field"><span>Note <small>(guests see this)</small></span><input name="note" maxlength="120" placeholder="e.g. Private event"></label>
        <button class="btn btn-soft">Add closure</button>
      </form>
    </div>
  </div>
</div>
@endsection
