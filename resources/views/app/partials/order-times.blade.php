{{-- Collection and delivery times: same as table bookings, or the venue's own per day. Used in Ordering settings and Takeaway settings. Needs $s (allSettings). --}}
      @php $oh = old('order_hours', $s['order_hours'] ?? []); $ownTimes = old('order_times', $s['order_times'] ?? 'booking') === 'own'; @endphp
      <h3 style="margin:14px 0 4px">{{ __('Collection and delivery times') }}</h3>
      <div class="seg" style="margin-bottom:10px">
        <label><input type="radio" name="order_times" value="booking" @checked(! $ownTimes) data-times-mode> {{ __('Same as table bookings') }}</label>
        <label><input type="radio" name="order_times" value="own" @checked($ownTimes) data-times-mode> {{ __('Set our own times') }}</label>
      </div>
      <p class="muted" style="font-size:13px;margin:0 0 8px" data-times-booking @if ($ownTimes) hidden @endif>{{ __('Guests can choose a time from your first table booking until an hour after your last, each day you take bookings.') }}</p>
      <div data-times-own @unless ($ownTimes) hidden @endunless>
        @php $iv = (int) old('order_interval', $s['order_interval'] ?? 15); @endphp
        <div class="ot-every">
          <label class="field" style="margin:0"><span>{{ __('Order times every') }}</span><select name="order_interval" data-ot-every>@foreach ([5, 10, 15, 20, 30] as $m)<option value="{{ $m }}" @selected($iv === $m)>{{ __(':v1 minutes', ['v1' => ($m)]) }}</option>@endforeach</select></label>
          <p class="ot-eg" data-ot-eg></p>
        </div>
        <p class="muted" style="font-size:13px;margin:12px 0 6px">{{ __('For each day, the') }} <b>{{ __('start') }}</b> {{ __('(the first time guests can choose) and the') }} <b>{{ __('last order') }}</b> {{ __('time. Add a second row for a break, e.g. lunch and evening. Leave a day empty if you don’t do takeaway that day. The notice still applies.') }}</p>
        @error('order_hours')<p class="err">{{ $message }}</p>@enderror
        @foreach (\App\Models\ServicePeriod::DAYS as $day => $label)
          <div class="hours-day" data-day="{{ $day }}">
            <div class="hours-label"><b>{{ $label }}</b>@if (! $loop->last)<button type="button" class="hours-copy" data-copy-down>{{ __('Copy to the days below') }}</button>@endif</div>
            <div>
              @for ($i = 0; $i < 2; $i++)
                <div class="period ot-row">
                  <label class="ot-t">@if ($i === 0)<small>{{ __('Start') }}</small>@endif<input type="time" step="300" name="order_hours[{{ $day }}][{{ $i }}][from]" value="{{ $oh[$day][$i]['from'] ?? '' }}" aria-label="{{ $label }} start"></label>
                  <span class="ot-to">{{ __('to') }}</span>
                  <label class="ot-t">@if ($i === 0)<small>{{ __('Last order') }}</small>@endif<input type="time" step="300" name="order_hours[{{ $day }}][{{ $i }}][until]" value="{{ $oh[$day][$i]['until'] ?? '' }}" aria-label="{{ $label }} last order"></label>
                </div>
              @endfor
            </div>
          </div>
        @endforeach
      </div>
      @php $closed = old('order_closed', $s['order_closed_dates'] ?? []); $todayD = now(optional($restaurant ?? null)->timezone ?? config('app.timezone'))->format('Y-m-d'); $closed = array_values(array_filter($closed, fn ($c) => ($c['until'] ?? $c['from'] ?? '') >= $todayD)); @endphp
      <h3 style="margin:18px 0 4px">{{ __('Ordering ahead') }}</h3>
      <div class="grid-2">
        <label class="field"><span>{{ __('Guests can order up to') }}</span><select name="order_days_ahead">@foreach ([0 => 'Today only', 1 => 'Tomorrow', 2 => '2 days ahead', 3 => '3 days ahead', 7 => 'A week ahead', 14 => '2 weeks ahead', 21 => '3 weeks ahead', 30 => '30 days ahead', 60 => '60 days ahead', 90 => '90 days ahead'] as $v => $l)<option value="{{ $v }}" @selected((int) old('order_days_ahead', $s['order_days_ahead'] ?? 0) === $v)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Same-day orders close at') }} <small>{{ __('(optional)') }}</small></span><input type="time" step="300" name="order_cutoff" value="{{ old('order_cutoff', $s['order_cutoff'] ?? '') }}"></label>
      </div>
      <p class="muted" style="font-size:13px;margin:-4px 0 8px">{{ __('Guests pick a day, then a time. After the same-day cut-off, the earliest day is tomorrow. Each shop can ask for more notice or allow ordering further ahead (Shop › Shops).') }}</p>
      <h3 style="margin:14px 0 4px">{{ __('Dates closed for orders') }}</h3>
      <p class="muted" style="font-size:13px;margin:0 0 8px">{{ __('Guests can’t choose these days, e.g. Christmas Day or a holiday. Leave “until” empty for a single day. Days you close the restaurant in Hours & closures are closed for orders too.') }}</p>
      <div data-closed-list>
        @foreach (array_merge($closed, [[], []]) as $i => $c)
          <div class="grid-3" style="align-items:end;margin-bottom:6px">
            <label class="field" style="margin:0"><span>@if ($i === 0){{ __('From') }} @endif</span><input type="date" name="order_closed[{{ $i }}][from]" value="{{ $c['from'] ?? '' }}" min="{{ $todayD }}" aria-label="{{ __('Closed from') }}"></label>
            <label class="field" style="margin:0"><span>@if ($i === 0){{ __('Until') }} <small>{{ __('(optional)') }}</small>@endif</span><input type="date" name="order_closed[{{ $i }}][until]" value="{{ ($c['until'] ?? '') !== ($c['from'] ?? '') ? ($c['until'] ?? '') : '' }}" min="{{ $todayD }}" aria-label="{{ __('Closed until') }}"></label>
            <label class="field" style="margin:0"><span>@if ($i === 0){{ __('Note for guests') }} @endif</span><input name="order_closed[{{ $i }}][note]" maxlength="80" value="{{ $c['note'] ?? '' }}" placeholder="{{ __('e.g. Christmas') }}" aria-label="{{ __('Note') }}"></label>
          </div>
        @endforeach
      </div>
      <button type="button" class="btn btn-ghost btn-sm" data-closed-add>{{ __('+ Another date') }}</button>
      <script>
      document.querySelector('[data-closed-add]')?.addEventListener('click', function () {
        var list = document.querySelector('[data-closed-list]'), rows = list.children, last = rows[rows.length - 1], n = rows.length, row = last.cloneNode(true);
        row.querySelectorAll('input').forEach(function (i) { i.value = ''; i.name = i.name.replace(/\[\d+\]/, '[' + n + ']'); });
        row.querySelectorAll('span').forEach(function (sp) { sp.textContent = ''; });
        list.appendChild(row);
      });
      </script>
      @include('partials.hours-copy')
      <script>
      (function () {
        /* The example under "Order times every": what guests will see from the first start time filled in. */
        var sel = document.querySelector('[data-ot-every]'), eg = document.querySelector('[data-ot-eg]');
        function show() {
          if (!sel || !eg) { return; }
          var start = '', last = '';
          document.querySelectorAll('.ot-row').forEach(function (row) { var i = row.querySelectorAll('input'); if (!start && i[0].value && i[1].value) { start = i[0].value; last = i[1].value; } });
          var m = +sel.value, p = (start || '17:00').split(':'), t = +p[0] * 60 + +p[1], end = last ? (+last.split(':')[0] * 60 + +last.split(':')[1]) : t + 9 * m, out = [];
          for (var k = 0; k < 4 && t <= end; k++, t += m) { out.push(('0' + Math.floor(t / 60)).slice(-2) + ':' + ('0' + t % 60).slice(-2)); }
          eg.textContent = 'Guests choose from ' + out.join(', ') + (out.length === 4 ? ' and so on' : '') + (last ? ', up to ' + last + '.' : '.');
        }
        document.addEventListener('input', function (e) { if (e.target.closest('[data-times-own]')) { show(); } });
        document.addEventListener('change', function (e) { if (e.target.closest('[data-times-own]')) { show(); } });
        document.addEventListener('click', function (e) { if (e.target.closest('[data-copy-down]')) { setTimeout(show, 0); } });
        show();
      })();
      document.addEventListener('change', function (e) {
        if (!e.target.matches('[data-times-mode]')) { return; }
        var own = e.target.value === 'own';
        document.querySelector('[data-times-own]').hidden = !own;
        document.querySelector('[data-times-booking]').hidden = own;
      });
      </script>
