{{-- Collection and delivery times: same as table bookings, or the venue's own per day. Used in Ordering settings and Takeaway settings. Needs $s (allSettings). --}}
      @php $oh = old('order_hours', $s['order_hours'] ?? []); $ownTimes = old('order_times', $s['order_times'] ?? 'booking') === 'own'; @endphp
      <h3 style="margin:14px 0 4px">Collection and delivery times</h3>
      <div class="seg" style="margin-bottom:10px">
        <label><input type="radio" name="order_times" value="booking" @checked(! $ownTimes) data-times-mode> Same as table bookings</label>
        <label><input type="radio" name="order_times" value="own" @checked($ownTimes) data-times-mode> Set our own times</label>
      </div>
      <p class="muted" style="font-size:13px;margin:0 0 8px" data-times-booking @if ($ownTimes) hidden @endif>Guests can choose a time from your first table booking until an hour after your last, each day you take bookings.</p>
      <div data-times-own @unless ($ownTimes) hidden @endunless>
        <p class="muted" style="font-size:13px;margin:0 0 6px">The first and last time guests can collect (or have it delivered) each day. Leave a day empty if you don’t do collection that day. The notice above still applies.</p>
        @error('order_hours')<p class="err">{{ $message }}</p>@enderror
        @foreach (\App\Models\ServicePeriod::DAYS as $day => $label)
          <div class="hours-day" data-day="{{ $day }}">
            <div class="hours-label"><b>{{ $label }}</b>@if (! $loop->last)<button type="button" class="hours-copy" data-copy-down>Copy to the days below</button>@endif</div>
            <div>
              @for ($i = 0; $i < 2; $i++)
                <div class="period"><input type="time" step="300" name="order_hours[{{ $day }}][{{ $i }}][from]" value="{{ $oh[$day][$i]['from'] ?? '' }}" aria-label="{{ $label }} from"> to <input type="time" step="300" name="order_hours[{{ $day }}][{{ $i }}][until]" value="{{ $oh[$day][$i]['until'] ?? '' }}" aria-label="{{ $label }} until"></div>
              @endfor
            </div>
          </div>
        @endforeach
        <label class="field" style="max-width:240px;margin-top:10px"><span>Times every</span><select name="order_interval">@foreach ([5, 10, 15, 20, 30] as $m)<option value="{{ $m }}" @selected((int) old('order_interval', $s['order_interval'] ?? 15) === $m)>{{ $m }} minutes</option>@endforeach</select></label>
      </div>
      @include('partials.hours-copy')
      <script>
      document.addEventListener('change', function (e) {
        if (!e.target.matches('[data-times-mode]')) { return; }
        var own = e.target.value === 'own';
        document.querySelector('[data-times-own]').hidden = !own;
        document.querySelector('[data-times-booking]').hidden = own;
      });
      </script>
