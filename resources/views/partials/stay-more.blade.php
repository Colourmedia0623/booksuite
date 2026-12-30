{{--
  "Add to your stay" at a room checkout: the venue's extras (dinner, flowers, a late check-out…) as tiles. Choosing one
  adds it to a room in the booking and comes back to the checkout with the prices worked out again.
  Two parts, so the tiles can sit inside the checkout form: part 'tiles' (inside), part 'forms' (outside it).
  Needs: $r, $items (the booking's rooms), $moreAction (where to send it), $moreHidden (extra hidden field name, or null).
--}}
@php
  // Not the extras every room's package already includes.
  $mrInPkg = collect($items)->map(fn ($it) => array_keys((array) (($it['package'] ?? null)?->includes ?? [])))->reduce(fn ($c, $k) => $c === null ? $k : array_intersect($c, $k));
  $mrExtras = $r->stayExtras()->where('active', true)->where('price_pence', '>', 0)->whereNotIn('id', array_map('intval', $mrInPkg ?? []))->orderBy('sort')->orderBy('id')->get()
      // Dog extras only when a place in the booking takes dogs.
      ->filter(fn ($x) => ! $x->pets_only || collect($items)->contains(fn ($it) => ($it['type'] ?? null)?->pets))->values();
  $mrMoney = fn ($p) => preg_replace('/\.00$/', '', \App\Models\Booking::money((int) $p));
@endphp
@if ($mrExtras->isNotEmpty() && count($items))
  @if (($part ?? 'tiles') === 'tiles')
    <section class="mr" id="rc-more">
      <h3 class="mr-h">{{ __('Add to your stay') }}</h3>
      <p class="mr-sub">{{ __('Something extra to make it special. It’s added to your room and the total.') }}</p>
      @if (session('ok'))<p class="mr-ok" role="status">✓ {{ session('ok') }}</p>@endif
      <div class="mr-grid">
        @foreach ($mrExtras as $x)
          @php
            $in = collect($items)->map(fn ($it, $i) => ['i' => $i, 'q' => (int) ($it['d']['extras'][$x->id]['qty'] ?? 0)])->filter(fn ($v) => $v['q'] > 0)->values();
            $max = in_array($x->per, ['stay', 'night'], true) ? 5 : 1;
          @endphp
          <div class="mr-tile">
            @if ($x->photo)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($x->photo) }}" alt="" loading="lazy">@else<span class="mr-noimg"></span>@endif
            <div class="mr-in">
              <b>{{ $x->name }}</b>
              <span class="mr-price">{{ $mrMoney((int) $x->price_pence) }} {{ __(\App\Models\StayExtra::PER[$x->per] ?? '') }}</span>
              @if ($x->description)<span class="mr-desc">{{ $x->description }}</span>@endif
              @foreach ($in as $v)<span class="mr-in-room">✓ {{ count($items) > 1 ? __('Room :v1', ['v1' => $v['i'] + 1]) . ' · ' : '' }}{{ $v['q'] > 1 ? $v['q'] . ' × ' : '' }}{{ __('added') }}</span>@endforeach
              <div class="mr-ctl">
                @if (count($items) > 1)<select name="room" form="mr-f-{{ $x->id }}" aria-label="{{ __('Room') }}">@foreach ($items as $i => $it)<option value="{{ $i }}">{{ __('Room :v1', ['v1' => $i + 1]) }}</option>@endforeach</select>@endif
                @if ($max > 1)<select name="qty" form="mr-f-{{ $x->id }}" aria-label="{{ __('How many') }}">@for ($n = 0; $n <= $max; $n++)<option value="{{ $n }}" @selected($n === max(1, (int) ($in->first()['q'] ?? 1)))>{{ $n === 0 ? __('None') : $n }}</option>@endfor</select>@endif
                @if ($in->isNotEmpty() && count($items) === 1 && $max === 1)
                  <button type="submit" class="mr-btn mr-off" form="mr-f-{{ $x->id }}" name="qty" value="0">{{ __('Remove') }}</button>
                @else
                  <button type="submit" class="mr-btn" form="mr-f-{{ $x->id }}" @if ($max === 1) name="qty" value="1" @endif>{{ $in->isNotEmpty() ? __('Update') : __('Add') }}</button>
                @endif
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </section>
  @else
    @foreach ($mrExtras as $x)
      <form id="mr-f-{{ $x->id }}" method="post" action="{{ $moreAction }}" hidden>@csrf<input type="hidden" name="extra" value="{{ $x->id }}">@if (count($items) === 1)<input type="hidden" name="room" value="0">@endif @if ($moreHidden)<input type="hidden" name="{{ $moreHidden }}" value="1">@endif</form>
    @endforeach
    <style>
    .mr { display: grid; gap: 8px; margin: 18px 0 6px; }
    .mr-ok { margin: 0; padding: 8px 12px; border-radius: 10px; background: #e3efe6; color: #24533a; font-size: 14px; }
    .mr-h { margin: 0; font-size: 22px; font-weight: 500; } .mr-sub { margin: 0 0 6px; opacity: .75; font-size: 14.5px; }
    .mr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px; }
    .mr-tile { display: flex; flex-direction: column; border: 1px solid var(--line, #e6e1d9); border-radius: 12px; overflow: hidden; background: var(--surface, #fff); }
    .mr-tile img, .mr-noimg { width: 100%; height: 120px; object-fit: cover; display: block; background: #eeece8; }
    .mr-in { display: flex; flex-direction: column; gap: 4px; padding: 12px; flex: 1; }
    .mr-in b { font-size: 15.5px; } .mr-price { font-size: 13.5px; } .mr-desc { font-size: 13px; opacity: .75; }
    .mr-in-room { font-size: 13px; font-weight: 600; color: var(--accent, var(--brand, #1f5f5b)); }
    .mr-ctl { margin-top: auto; padding-top: 8px; display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
    .mr-ctl select { padding: 7px 8px; border: 1px solid var(--line, #e6e1d9); border-radius: 8px; font: inherit; font-size: 14px; background: #fff; width: auto; }
    .mr-btn { border: 0; background: var(--accent, var(--brand, #1f5f5b)); color: var(--on-accent, var(--brand-ink, #fff)); padding: 8px 14px; border-radius: var(--btn-r, 999px); font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; }
    .mr-off { background: none; color: inherit; border: 1px solid var(--line, #e6e1d9); }
    </style>
    <script>
    // What the guest has typed survives adding an extra (the page reloads with the new prices).
    (function () {
      var f = document.getElementById(@json($formId)); if (!f) return;
      var key = 'bs-checkout-' + @json($r->id), saved = {};
      try { saved = JSON.parse(sessionStorage.getItem(key) || '{}'); } catch (e) {}
      Array.prototype.forEach.call(f.elements, function (el) {
        if (!el.name || el.type === 'hidden' || el.type === 'password' || el.name === '_token' || !(el.name in saved)) return;
        if (el.type === 'radio' || el.type === 'checkbox') { el.checked = saved[el.name].indexOf(el.value) !== -1; } else if (!el.value) { el.value = saved[el.name][0] || ''; }
      });
      function save() {
        var o = {};
        Array.prototype.forEach.call(f.elements, function (el) {
          if (!el.name || el.type === 'hidden' || el.type === 'password' || el.name === '_token' || el.type === 'submit') return;
          o[el.name] = o[el.name] || [];
          if ((el.type === 'radio' || el.type === 'checkbox')) { if (el.checked) o[el.name].push(el.value); } else { o[el.name].push(el.value); }
        });
        try { sessionStorage.setItem(key, JSON.stringify(o)); } catch (e) {}
      }
      f.addEventListener('input', save); f.addEventListener('change', save);
      f.addEventListener('submit', function () { try { sessionStorage.removeItem(key); } catch (e) {} });
    })();
    </script>
  @endif
@endif
