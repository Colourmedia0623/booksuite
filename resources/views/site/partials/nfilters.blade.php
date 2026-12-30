{{--
  The filters panel for places to stay, sliding in from the right: bedrooms and bathrooms, the type of place, dogs,
  and the facility groups, each with how many places have it. Used on the places page and from the booking bar on the
  home page ($fxFrom: a bar whose dates go along with the search).
--}}
@php
  $fxCount = fn (callable $test) => $fxAll->filter($test)->count();
  $fxKinds = $fxAll->groupBy('kind')->map->count();
  $fxGroups = collect(\App\Models\StayType::FACILITY_GROUPS)->map(fn ($list) => collect($list)->map(fn ($label, $k) => [$label, $fxCount(fn ($t) => in_array($k, (array) $t->amenities, true))])->filter(fn ($x) => $x[1] > 0))->filter(fn ($l) => $l->isNotEmpty());
  $fxDogs = $fxCount(fn ($t) => $t->pets);
  $fxBedMax = (int) $fxAll->max('bedrooms'); $fxBathMax = (int) $fxAll->max('bathrooms');
@endphp
  <div class="nr-fx" id="nr-fx" hidden @if (! empty($fxFrom)) data-from="{{ $fxFrom }}" @endif>
    <div class="nr-fx-shade" data-fx-close></div>
    <form class="nr-fx-box" method="get" action="{{ $fxAction }}" role="dialog" aria-modal="true" aria-labelledby="nr-fx-h" @if ($preview) onsubmit="return false" @endif>
      @foreach ($fxBase as $fk => $fv)<input type="hidden" name="{{ $fk }}" value="{{ $fv }}">@endforeach
      @foreach (['area', 'town'] as $fk)@if (($fxF[$fk] ?? '') !== '')<input type="hidden" name="{{ $fk }}" value="{{ $fxF[$fk] }}">@endif @endforeach
      <div class="nr-fx-top"><h3 id="nr-fx-h">{{ __('Filters') }}</h3><button type="button" class="nr-fx-x" data-fx-close aria-label="{{ __('Close') }}">×</button></div>
      <div class="nr-fx-body">
        @if ($fxBedMax || $fxBathMax)
          <section><h4>{{ __('The property') }}</h4>
            @foreach (array_filter(['bed' => $fxBedMax ? __('Bedrooms') : null, 'bath' => $fxBathMax ? __('Bathrooms') : null]) as $sk => $sl)
              <div class="nr-step" data-step data-max="{{ $sk === 'bed' ? $fxBedMax : $fxBathMax }}"><span>{{ $sl }}</span><button type="button" data-d="-1" aria-label="{{ __('Fewer') }}">−</button><output>{{ $fxF[$sk] ? $fxF[$sk] . '+' : __('Any') }}</output><button type="button" data-d="1" aria-label="{{ __('More') }}">+</button><input type="hidden" name="{{ $sk }}" value="{{ $fxF[$sk] ?: '' }}"></div>
            @endforeach
          </section>
        @endif
        @if ($fxKinds->count() > 1 || $fxDogs)
          <section><h4>{{ __('Type of place') }}</h4><div class="nr-fx-cols">
            @foreach ($fxKinds as $k => $n)<label><input type="checkbox" name="k[]" value="{{ $k }}" @checked(in_array($k, $fxF['k'], true))><span>{{ __(\App\Models\StayType::GROUPS[$k] ?? $k) }} <i>({{ $n }})</i></span></label>@endforeach
            @if ($fxDogs)<label><input type="checkbox" name="dogs" value="1" @checked($fxF['dogs'])><span>{{ __('Dogs welcome') }} <i>({{ $fxDogs }})</i></span></label>@endif
          </div></section>
        @endif
        @foreach ($fxGroups as $g => $list)
          <section><h4>{{ __($g) }}</h4><div class="nr-fx-cols">
            @foreach ($list as $k => [$label, $n])<label><input type="checkbox" name="f[]" value="{{ $k }}" @checked(in_array($k, $fxF['f'], true))><span>{{ __($label) }} <i>({{ $n }})</i></span></label>@endforeach
          </div></section>
        @endforeach
      </div>
      <div class="nr-fx-foot"><a href="{{ $fxAction }}{{ $fxBase ? '?' . http_build_query($fxBase) : '' }}" class="nr-fx-clear">{{ __('Clear all') }}</a><button class="btn" type="submit">{{ __('Apply and search') }}</button></div>
    </form>
  </div>
  @once
  <style>
.nr-fx { position: fixed; inset: 0; z-index: 95; display: flex; justify-content: flex-end; }
.nr-fx[hidden] { display: none; }
.nr-fx-shade { position: absolute; inset: 0; background: rgba(0,0,0,.45); opacity: 0; transition: opacity .25s; }
.nr-fx-box { position: relative; width: min(600px, 100%); height: 100%; background: var(--bg); color: var(--ink); display: flex; flex-direction: column; transform: translateX(100%); transition: transform .3s ease; }
.nr-fx.on .nr-fx-shade { opacity: 1; }
.nr-fx.on .nr-fx-box { transform: none; }
.nr-fx-top { display: flex; align-items: center; justify-content: space-between; padding: 18px 26px; border-bottom: 1px solid var(--line); }
.nr-fx-top h3 { margin: 0; font-size: 24px; }
.nr-fx-x { background: none; border: 1px solid var(--line); border-radius: 99px; width: 38px; height: 38px; font-size: 20px; color: inherit; cursor: pointer; }
.nr-fx-body { flex: 1; overflow-y: auto; padding: 4px 26px 20px; }
.nr-fx-body section { padding: 20px 0; border-bottom: 1px solid var(--ink); }
.nr-fx-body section:last-child { border-bottom: 0; }
.nr-fx-body h4 { font-family: var(--head); font-size: 20px; font-weight: 500; margin: 0 0 14px; color: var(--accent); }
.nr-fx-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 24px; }
.nr-fx-cols label { display: flex; align-items: flex-start; gap: 10px; font-size: 15px; cursor: pointer; }
.nr-fx-cols input { width: 20px; height: 20px; margin: 1px 0 0; accent-color: var(--accent); flex: none; }
.nr-fx-cols i { font-style: normal; color: var(--muted); font-size: 13.5px; }
.nr-step { display: grid; grid-template-columns: 1fr 34px 64px 34px; align-items: center; gap: 8px; max-width: 330px; margin-bottom: 10px; font-size: 15px; }
.nr-step button { width: 34px; height: 34px; border-radius: 50%; border: 0; background: var(--accent); color: var(--on-accent); font-size: 20px; line-height: 1; cursor: pointer; }
.nr-step output { text-align: center; font-weight: 600; color: var(--accent); }
.nr-fx-foot { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 26px; border-top: 1px solid var(--line); }
.nr-fx-clear { font-weight: 600; text-transform: uppercase; letter-spacing: .06em; font-size: 14px; color: var(--ink); }
@media (max-width: 560px) { .nr-fx-cols { grid-template-columns: 1fr; } }
.nr-fbar { display: inline-flex; align-items: center; justify-content: center; gap: 8px; align-self: end; height: 48px; padding: 0 16px; border: 1px solid var(--line); background: transparent; color: inherit; font: inherit; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; cursor: pointer; white-space: nowrap; }
.nr-fbar:hover { border-color: var(--ink); }
  </style>
  <script>
  (function () {
    var fx = document.getElementById('nr-fx'); if (!fx) return;
    // From a booking bar: its dates and guests go with the search.
    fx.querySelector('form').addEventListener('submit', function () {
      var bar = document.querySelector(fx.dataset.from || '#nothing'); if (!bar) return;
      ['arrival', 'nights', 'adults', 'children'].forEach(function (n) { var src = bar.querySelector('[name=' + n + ']'); if (!src) return; var h = this.querySelector('input[type=hidden][name=' + n + ']'); if (!h) { h = document.createElement('input'); h.type = 'hidden'; h.name = n; this.appendChild(h); } h.value = src.value; }, this);
    });
    function open() { fx.hidden = false; document.body.style.overflow = 'hidden'; requestAnimationFrame(function () { fx.classList.add('on'); }); }
    function close() { fx.classList.remove('on'); document.body.style.overflow = ''; setTimeout(function () { fx.hidden = true; }, 250); }
    document.querySelectorAll('[data-fx-open]').forEach(function (b) { b.addEventListener('click', open); });
    fx.addEventListener('click', function (e) { if (e.target.closest('[data-fx-close]')) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !fx.hidden) close(); });
    fx.querySelectorAll('[data-step]').forEach(function (st) {
      var inp = st.querySelector('input'), out = st.querySelector('output'), max = +st.dataset.max;
      st.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-d]'); if (!b) return;
        var v = Math.max(0, Math.min(max, (+inp.value || 0) + (+b.dataset.d)));
        inp.value = v || ''; out.textContent = v ? v + '+' : @json(__('Any'));
      });
    });
  })();
  </script>
  @endonce
