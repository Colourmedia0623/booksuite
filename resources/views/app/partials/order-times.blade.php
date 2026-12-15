{{-- Collection and delivery times: same as table bookings, or the venue's own per day. Used in Ordering settings and Takeaway settings. Needs $s (allSettings). --}}
      @php $oh = old('order_hours', $s['order_hours'] ?? []); $ownTimes = old('order_times', $s['order_times'] ?? 'booking') === 'own'; @endphp
      <h3 style="margin:14px 0 4px">Collection and delivery times</h3>
      <div class="seg" style="margin-bottom:10px">
        <label><input type="radio" name="order_times" value="booking" @checked(! $ownTimes) data-times-mode> Same as table bookings</label>
        <label><input type="radio" name="order_times" value="own" @checked($ownTimes) data-times-mode> Set our own times</label>
      </div>
      <p class="muted" style="font-size:13px;margin:0 0 8px" data-times-booking @if ($ownTimes) hidden @endif>Guests can choose a time from your first table booking until an hour after your last, each day you take bookings.</p>
      <div data-times-own @unless ($ownTimes) hidden @endunless>
        @php $iv = (int) old('order_interval', $s['order_interval'] ?? 15); @endphp
        <div class="ot-every">
          <label class="field" style="margin:0"><span>Order times every</span><select name="order_interval" data-ot-every>@foreach ([5, 10, 15, 20, 30] as $m)<option value="{{ $m }}" @selected($iv === $m)>{{ $m }} minutes</option>@endforeach</select></label>
          <p class="ot-eg" data-ot-eg></p>
        </div>
        <p class="muted" style="font-size:13px;margin:12px 0 6px">For each day, the <b>start</b> (the first time guests can choose) and the <b>last order</b> time. Add a second row for a break, e.g. lunch and evening. Leave a day empty if you don’t do takeaway that day. The notice still applies.</p>
        @error('order_hours')<p class="err">{{ $message }}</p>@enderror
        @foreach (\App\Models\ServicePeriod::DAYS as $day => $label)
          <div class="hours-day" data-day="{{ $day }}">
            <div class="hours-label"><b>{{ $label }}</b>@if (! $loop->last)<button type="button" class="hours-copy" data-copy-down>Copy to the days below</button>@endif</div>
            <div>
              @for ($i = 0; $i < 2; $i++)
                <div class="period ot-row">
                  <label class="ot-t">@if ($i === 0)<small>Start</small>@endif<input type="time" step="300" name="order_hours[{{ $day }}][{{ $i }}][from]" value="{{ $oh[$day][$i]['from'] ?? '' }}" aria-label="{{ $label }} start"></label>
                  <span class="ot-to">to</span>
                  <label class="ot-t">@if ($i === 0)<small>Last order</small>@endif<input type="time" step="300" name="order_hours[{{ $day }}][{{ $i }}][until]" value="{{ $oh[$day][$i]['until'] ?? '' }}" aria-label="{{ $label }} last order"></label>
                </div>
              @endfor
            </div>
          </div>
        @endforeach
      </div>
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
