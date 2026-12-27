@extends('layouts.app')
@section('title', __('Booking rules'))
@section('heading', __('Booking rules'))
@section('content')
@php $r = $restaurant; @endphp
<div class="settings">
  @include('app.settings.nav')
  <form method="post" action="{{ route('app.settings.rules', $r) }}">@csrf
    <div class="card">
      <h2>{{ __('Times and table length') }}</h2>
      @php $iv = (int) $s['interval']; $ivPresets = [5, 10, 15, 20, 30, 45, 60]; $bands = $restaurant->durationBands(); @endphp
      <div class="grid-4">
        <label class="field"><span>{{ __('Times every') }}</span>
          <select data-interval-pick>@foreach ($ivPresets as $m)<option value="{{ $m }}" @selected($iv === $m)>{{ $m < 60 ? $m . ' min' : __('1 hour') }}</option>@endforeach<option value="custom" @selected(! in_array($iv, $ivPresets, true))>{{ __('Custom…') }}</option></select>
          <input type="number" name="interval" min="5" max="120" step="5" value="{{ $iv }}" data-interval @if (in_array($iv, $ivPresets, true)) hidden @endif style="margin-top:6px"><small class="hint">{{ __('How often guests can pick a time (5 to 120 minutes, in 5s).') }}</small></label>
      </div>
      <h3 style="margin:6px 0 4px">{{ __('Table length') }}</h3>
      <p class="muted" style="margin:0 0 10px;font-size:13.5px">{{ __('How long a table is held for each group size. Add as many rows as you need.') }}</p>
      <div class="bands" data-bands>
        @foreach ($bands as $i => $b)
          <div class="band-row" data-band>
            <span data-from></span>
            @if ($b['upto'] === null)
              <input type="hidden" name="bands[{{ $i }}][upto]" value="">
              <b class="band-more">{{ __('or more') }}</b>
            @else
              <label><span class="sr-only">{{ __('Up to') }}</span>{{ __('to') }} <input type="number" name="bands[{{ $i }}][upto]" min="1" max="200" value="{{ $b['upto'] }}" data-upto style="width:76px"></label>
            @endif
            <span>{{ __('people:') }}</span>
            <input type="number" name="bands[{{ $i }}][minutes]" min="15" max="720" step="5" value="{{ $b['minutes'] }}" style="width:90px" aria-label="{{ __('Minutes') }}" data-mins>
            <span class="muted" data-hm></span>
            @if ($b['upto'] !== null)<button type="button" class="btn btn-ghost btn-sm" data-band-rm aria-label="{{ __('Remove row') }}">✕</button>@endif
          </div>
        @endforeach
      </div>
      <p style="margin:8px 0 16px"><button type="button" class="btn btn-ghost btn-sm" data-band-add>{{ __('+ Add a group size') }}</button>
        <span class="muted" style="font-size:13px">{{ __('Quick set:') }}</span>
        @foreach (['Same for everyone (2 hours)' => [[null, 120]], 'Quick (cafe)' => [[2, 45], [4, 60], [null, 75]], 'Standard' => [[2, 90], [4, 105], [null, 120]], 'Relaxed' => [[2, 120], [4, 135], [8, 150], [null, 180]], 'Fine dining' => [[2, 150], [4, 165], [8, 180], [null, 210]]] as $label => $preset)
          <button type="button" class="btn btn-ghost btn-sm" data-band-preset="{{ json_encode($preset) }}">{{ $label }}</button>
        @endforeach
      </p>
      <p class="muted" style="font-size:13px;margin-top:-6px">{{ __('Staff can still make any single booking longer or shorter in the calendar.') }}</p>
      <div class="grid-4">
        <label class="field"><span>{{ __('Largest group online') }}</span><input type="number" name="max_party" min="1" max="50" value="{{ $s['max_party'] }}"></label>
        <label class="field"><span>{{ __('Notice needed') }}</span><input type="number" name="lead" min="0" max="10080" step="15" value="{{ $s['lead'] }}"><small class="hint">{{ __('minutes') }}</small></label>
        <label class="field"><span>{{ __('Book up to') }}</span><input type="number" name="days_ahead" min="1" max="365" value="{{ $s['days_ahead'] }}"><small class="hint">{{ __('days ahead') }}</small></label>
        <label class="field"><span>{{ __('Max arriving at once') }}</span><input type="number" name="pacing" min="0" max="999" value="{{ $s['pacing'] }}"><small class="hint">{{ __('people per time slot, 0 = no limit') }}</small></label>
      </div>
      <label class="switch" style="margin-bottom:6px"><input type="checkbox" name="auto_confirm" value="1" @checked($s['auto_confirm'])> {{ __('Confirm online bookings automatically') }}</label>
      <p class="muted" style="font-size:13px">{{ __('Turn off to approve each booking yourself; guests are told it’s a request until you confirm.') }}</p>
    </div>
    <div class="card">
      <h2>{{ __('Messages to guests') }}</h2>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="email_reminders" value="1" @checked($s['email_reminders'])> {{ __('Email reminders') }}</label><br>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="sms_reminders" value="1" @checked($s['sms_reminders'])> {{ __('Text message confirmations and reminders') }}</label>
      <div class="grid-2">
        <label class="field"><span>{{ __('Send reminders') }}</span><select name="reminder_hours"><option value="0" @selected((int) $s['reminder_hours'] === 0)>{{ __('The day before, from 10am') }}</option>@foreach ([3, 6, 12, 24, 48] as $h)<option value="{{ $h }}" @selected($s['reminder_hours'] == $h)>{{ __(':v1 hours before', ['v1' => ($h)]) }}</option>@endforeach</select><small class="muted">{{ __('Reminders ask guests to confirm or cancel. Confirmed bookings show a ✓ in the calendar.') }}</small></label>
        <label class="field"><span>{{ __('New bookings emailed to') }}</span><input type="email" name="notify_email" value="{{ $s['notify_email'] }}" placeholder="{{ $r->email ?: 'you@restaurant.co.uk' }}"></label>
      </div>
      <label class="field"><span>{{ __('Booking policy') }} <small>{{ __('(shown when booking and in confirmations)') }}</small></span><textarea name="policy" rows="3" maxlength="600" placeholder="{{ __('e.g. We hold tables for 15 minutes. Please tell us about allergies when you book.') }}" data-policy>{{ $s['policy'] }}</textarea></label>
      <p style="margin:-6px 0 14px"><button type="button" class="btn btn-ghost btn-sm" data-sample-policy="{{ $restaurant->samplePolicy() }}">{{ __('Use our sample policy') }}</button> <small class="muted">{{ __('Built from your deposit and cancellation settings. Edit it to suit. Save to update it after changing those settings.') }}</small></p>
      <script>document.querySelector('[data-sample-policy]').addEventListener('click', function () { var box = document.querySelector('[data-policy]'); if (box.value.trim() && !confirm('Replace your current policy with the sample?')) { return; } box.value = this.getAttribute('data-sample-policy'); box.focus(); });</script>
      <label class="check"><input type="checkbox" name="ask_marketing" value="1" @checked($s['ask_marketing'])> {{ __('Ask guests if they’d like news and offers') }}</label>
      <label class="switch" style="margin:10px 0"><input type="checkbox" name="after_visit" value="1" @checked($s['after_visit'])> {{ __('Email guests a thank-you the morning after their visit') }}</label>
      <label class="field"><span>{{ __('Review link') }} <small>{{ __('(optional: added to the thank-you email, e.g. your Google review link)') }}</small></span><input type="url" name="review_url" value="{{ $s['review_url'] }}" placeholder="{{ __('https://g.page/r/…/review') }}"></label>
    </div>
    <input type="hidden" name="deposit_pp" value="{{ $s['deposit_pp'] / 100 }}"><input type="hidden" name="deposit_from" value="{{ $s['deposit_from'] }}"><input type="hidden" name="refund_hours" value="{{ $s['refund_hours'] }}">
    @if ($s['deposit_on'])<input type="hidden" name="deposit_on" value="1">@endif
    <button class="btn btn-primary btn-lg" style="margin-top:16px">{{ __('Save booking rules') }}</button>
  </form>
</div>
<script>
(function () {
  var pick = document.querySelector('[data-interval-pick]'), iv = document.querySelector('[data-interval]');
  pick.addEventListener('change', function () { if (pick.value === 'custom') { iv.hidden = false; iv.focus(); } else { iv.hidden = true; iv.value = pick.value; } });
  var box = document.querySelector('[data-bands]');
  function hm(m) { m = +m || 0; var h = Math.floor(m / 60), r = m % 60; return h ? h + (h === 1 ? ' hour' : ' hours') + (r ? ' ' + r + ' min' : '') : r + ' min'; }
  function renumber() {
    var rows = [].slice.call(box.querySelectorAll('[data-band]')), prev = 0;
    rows.forEach(function (row, i) {
      row.querySelectorAll('input').forEach(function (inp) { inp.name = inp.name.replace(/bands\[\d+\]/, 'bands[' + i + ']'); });
      var up = row.querySelector('[data-upto]');
      row.querySelector('[data-from]').textContent = (prev + 1);
      if (up) { prev = Math.max(prev + 1, +up.value || prev + 1); }
      row.querySelector('[data-hm]').textContent = '(' + hm(row.querySelector('[data-mins]').value) + ')';
    });
  }
  function row(upto, mins) {
    var d = document.createElement('div'); d.className = 'band-row'; d.setAttribute('data-band', '');
    d.innerHTML = upto === null
      ? '<span data-from></span><input type="hidden" name="bands[0][upto]" value=""><b class="band-more">or more</b><span>people:</span><input type="number" name="bands[0][minutes]" min="15" max="720" step="5" style="width:90px" aria-label="Minutes" data-mins><span class="muted" data-hm></span>'
      : '<span data-from></span><label>to <input type="number" name="bands[0][upto]" min="1" max="200" data-upto style="width:76px"></label><span>people:</span><input type="number" name="bands[0][minutes]" min="15" max="720" step="5" style="width:90px" aria-label="Minutes" data-mins><span class="muted" data-hm></span><button type="button" class="btn btn-ghost btn-sm" data-band-rm aria-label="Remove row">✕</button>';
    if (upto !== null) { d.querySelector('[data-upto]').value = upto; }
    d.querySelector('[data-mins]').value = mins;
    return d;
  }
  box.addEventListener('input', renumber);
  box.addEventListener('click', function (e) { var b = e.target.closest('[data-band-rm]'); if (b) { b.closest('[data-band]').remove(); renumber(); } });
  document.querySelector('[data-band-add]').addEventListener('click', function () {
    var rows = box.querySelectorAll('[data-band]'), last = rows[rows.length - 1], ups = box.querySelectorAll('[data-upto]');
    var top = ups.length ? +ups[ups.length - 1].value : 0;
    if (rows.length >= 12) { return; }
    box.insertBefore(row(top + 2, +last.querySelector('[data-mins]').value), last); renumber();
  });
  document.querySelectorAll('[data-band-preset]').forEach(function (b) { b.addEventListener('click', function () {
    box.innerHTML = ''; JSON.parse(b.getAttribute('data-band-preset')).forEach(function (p) { box.appendChild(row(p[0], p[1])); }); renumber();
  }); });
  renumber();
})();
</script>
@endsection
