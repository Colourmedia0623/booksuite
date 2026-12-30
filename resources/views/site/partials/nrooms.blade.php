{{--
  Rooms on the website itself: every room type as a card. With dates chosen (the bar above the cards), each card
  shows the price for the stay and "Book", which opens the site's own next page for the guest's details.
--}}
@php
  // A package chosen on the packages page: only the rooms it's for, priced with the package.
  $rmPkg = $r->allows('packages') && ctype_digit((string) request('package')) ? $r->stayPackages()->where('active', true)->find((int) request('package')) : null;
  $rmTypes = \App\Support\SiteBuilder::stayTypes($r)->when($rmPkg && $rmPkg->type_ids, fn ($q) => $q->whereIn('id', (array) $rmPkg->type_ids))->get();
  $rmToday = $r->wallNow()->startOfDay();
  $rmArr = null;
  try { $rmArr = request('arrival') ? \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', (string) request('arrival'), 'UTC') : null; } catch (\Throwable) { $rmArr = null; }
  if ($rmArr && $rmArr->lt($rmToday)) { $rmArr = null; }
  $rmNights = max(1, min(30, (int) request('nights', $rmPkg ? max(1, (int) $rmPkg->min_nights) : 2)));
  $rmAdults = max(1, min(10, (int) request('adults', 2)));
  $rmKids = max(0, min(8, (int) request('children', 0)));
  $rmFound = $rmArr && ! ($full ?? false) ? app(\App\Services\StayEngine::class)->search($r, $rmArr, $rmArr->addDays($rmNights), $rmAdults, $rmKids)->keyBy(fn ($x) => $x['type']->id) : collect();
  $rmPage = $bookingUrl('stay') ?? '#';
  if ($rmPkg && $rmArr) {
      $rmEngine = app(\App\Services\StayEngine::class);
      $rmFound = $rmFound->map(function ($x) use ($rmPkg, $rmEngine, $rmArr, $rmNights, $rmAdults, $rmKids) {
          $q = $rmEngine->packageFits($rmPkg, $x['type'], $rmArr, $rmNights) ? $rmEngine->quote($x['type'], $rmArr, $rmArr->addDays($rmNights), $rmAdults, $rmKids, [], false, 0, ['package' => $rmPkg]) : null;
          return $q && empty($q['offer']['error']) ? ['quote' => $q] + $x : null;
      })->filter();
  }
  $rmLimit = $limit ?? null;
  // Filters (the places page): bedrooms and bathrooms at least, kinds of place (any of), dogs, and facilities (all of).
  $rmF = ['f' => array_values(array_intersect(array_keys(\App\Models\StayType::AMENITIES), (array) request('f'))), 'k' => array_values(array_intersect(array_keys(\App\Models\StayType::GROUPS), (array) request('k'))),
      'dogs' => (bool) request('dogs'), 'bed' => max(0, min(12, (int) request('bed'))), 'bath' => max(0, min(12, (int) request('bath')))];
  $rmFn = count($rmF['f']) + count($rmF['k']) + ($rmF['dogs'] ? 1 : 0) + ($rmF['bed'] ? 1 : 0) + ($rmF['bath'] ? 1 : 0);
  $rmAll = $rmTypes;
  if (! $rmLimit && $rmFn) {
      $rmTypes = $rmTypes->filter(fn ($t) => (! $rmF['k'] || in_array($t->kind, $rmF['k'], true)) && (! $rmF['dogs'] || $t->pets)
          && (! $rmF['bed'] || (int) $t->bedrooms >= $rmF['bed']) && (! $rmF['bath'] || (int) $t->bathrooms >= $rmF['bath'])
          && ! array_diff($rmF['f'], (array) $t->amenities))->values();
  }
  $rmCards = $rmLimit ? $rmTypes->take($rmLimit) : $rmTypes;
  $rmKeep = fn () => collect($rmF['f'])->map(fn ($v) => '<input type="hidden" name="f[]" value="' . e($v) . '">')->merge(collect($rmF['k'])->map(fn ($v) => '<input type="hidden" name="k[]" value="' . e($v) . '">'))
      ->merge(array_filter([$rmF['dogs'] ? '<input type="hidden" name="dogs" value="1">' : null, $rmF['bed'] ? '<input type="hidden" name="bed" value="' . $rmF['bed'] . '">' : null, $rmF['bath'] ? '<input type="hidden" name="bath" value="' . $rmF['bath'] . '">' : null]))->implode('');
@endphp
@unless ($rmLimit)
<form class="bookbar staybar nr-bar" id="dates" method="get" action="{{ $rmPage }}" @if ($preview) onsubmit="return false" @endif>
  <label>{{ __('Arriving') }}<input type="date" name="arrival" value="{{ ($rmArr ?? $rmToday)->format('Y-m-d') }}" min="{{ $rmToday->format('Y-m-d') }}" max="{{ $rmToday->addDays(max(30, (int) $r->setting('stays_ahead_days') ?: 365))->format('Y-m-d') }}"></label>
  <label>{{ __('Nights') }}<select name="nights">@for ($n = 1; $n <= 14; $n++)<option value="{{ $n }}" @selected($n === $rmNights)>{{ $n }} {{ $n === 1 ? __('night') : __('nights') }}</option>@endfor</select></label>
  <label>{{ __('Adults') }}<select name="adults">@for ($n = 1; $n <= 10; $n++)<option value="{{ $n }}" @selected($n === $rmAdults)>{{ $n }}</option>@endfor</select></label>
  <label>{{ __('Children') }}<select name="children">@for ($n = 0; $n <= 8; $n++)<option value="{{ $n }}" @selected($n === $rmKids)>{{ $n }}</option>@endfor</select></label>
  @if ($rmPkg)<input type="hidden" name="package" value="{{ $rmPkg->id }}">@endif
  {!! $rmKeep() !!}
  <button class="btn">{{ __('Check availability') }}</button>
</form>
@if ($rmAll->count() > 3)
  @php
    $fxCount = fn (callable $test) => $rmAll->filter($test)->count();
    $fxKinds = $rmAll->groupBy('kind')->map->count();
    $fxGroups = collect(\App\Models\StayType::FACILITY_GROUPS)->map(fn ($list) => collect($list)->map(fn ($label, $k) => [$label, $fxCount(fn ($t) => in_array($k, (array) $t->amenities, true))])->filter(fn ($x) => $x[1] > 0))->filter(fn ($l) => $l->isNotEmpty());
    $fxDogs = $fxCount(fn ($t) => $t->pets);
    $fxBedMax = (int) $rmAll->max('bedrooms'); $fxBathMax = (int) $rmAll->max('bathrooms');
    $fxBase = array_filter(['arrival' => $rmArr?->format('Y-m-d'), 'nights' => $rmArr ? $rmNights : null, 'adults' => $rmArr ? $rmAdults : null, 'children' => $rmArr ? $rmKids : null, 'package' => $rmPkg?->id]);
  @endphp
  <div class="nr-filterbar">
    <button type="button" class="nr-fbtn" data-fx-open>{{ __('Filters') }}@if ($rmFn) <b>{{ $rmFn }}</b>@endif</button>
    <span class="nr-fcount">{{ trans_choice(':n place|:n places', $rmTypes->count(), ['n' => $rmTypes->count()]) }}@if ($rmFn) · <a href="{{ $rmPage }}{{ $fxBase ? '?' . http_build_query($fxBase) : '' }}">{{ __('Clear filters') }}</a>@endif</span>
  </div>
  <div class="nr-fx" id="nr-fx" hidden>
    <div class="nr-fx-shade" data-fx-close></div>
    <form class="nr-fx-box" method="get" action="{{ $rmPage }}" role="dialog" aria-modal="true" aria-labelledby="nr-fx-h" @if ($preview) onsubmit="return false" @endif>
      @foreach ($fxBase as $fk => $fv)<input type="hidden" name="{{ $fk }}" value="{{ $fv }}">@endforeach
      <div class="nr-fx-top"><h3 id="nr-fx-h">{{ __('Filters') }}</h3><button type="button" class="nr-fx-x" data-fx-close aria-label="{{ __('Close') }}">×</button></div>
      <div class="nr-fx-body">
        @if ($fxBedMax || $fxBathMax)
          <section><h4>{{ __('The property') }}</h4>
            @foreach (array_filter(['bed' => $fxBedMax ? __('Bedrooms') : null, 'bath' => $fxBathMax ? __('Bathrooms') : null]) as $sk => $sl)
              <div class="nr-step" data-step data-max="{{ $sk === 'bed' ? $fxBedMax : $fxBathMax }}"><span>{{ $sl }}</span><button type="button" data-d="-1" aria-label="{{ __('Fewer') }}">−</button><output>{{ $rmF[$sk] ? $rmF[$sk] . '+' : __('Any') }}</output><button type="button" data-d="1" aria-label="{{ __('More') }}">+</button><input type="hidden" name="{{ $sk }}" value="{{ $rmF[$sk] ?: '' }}"></div>
            @endforeach
          </section>
        @endif
        @if ($fxKinds->count() > 1 || $fxDogs)
          <section><h4>{{ __('Type of place') }}</h4><div class="nr-fx-cols">
            @foreach ($fxKinds as $k => $n)<label><input type="checkbox" name="k[]" value="{{ $k }}" @checked(in_array($k, $rmF['k'], true))><span>{{ __(\App\Models\StayType::GROUPS[$k] ?? $k) }} <i>({{ $n }})</i></span></label>@endforeach
            @if ($fxDogs)<label><input type="checkbox" name="dogs" value="1" @checked($rmF['dogs'])><span>{{ __('Dogs welcome') }} <i>({{ $fxDogs }})</i></span></label>@endif
          </div></section>
        @endif
        @foreach ($fxGroups as $g => $list)
          <section><h4>{{ __($g) }}</h4><div class="nr-fx-cols">
            @foreach ($list as $k => [$label, $n])<label><input type="checkbox" name="f[]" value="{{ $k }}" @checked(in_array($k, $rmF['f'], true))><span>{{ __($label) }} <i>({{ $n }})</i></span></label>@endforeach
          </div></section>
        @endforeach
      </div>
      <div class="nr-fx-foot"><a href="{{ $rmPage }}{{ $fxBase ? '?' . http_build_query($fxBase) : '' }}" class="nr-fx-clear">{{ __('Clear all') }}</a><button class="btn" type="submit">{{ __('Apply and search') }}</button></div>
    </form>
  </div>
  <script>
  (function () {
    var fx = document.getElementById('nr-fx'); if (!fx) return;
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
@endif
@if ($rmPkg)<p class="nr-for"><b>{{ __('Package: :v1', ['v1' => $rmPkg->name]) }}</b> · {{ $rmArr ? __('Choose a room to book it with the package.') : __('Choose your dates to see the price.') }}@if ($rmPkg->min_nights > 1) {{ __('Stays of :v1 nights or more.', ['v1' => $rmPkg->min_nights]) }}@endif · <a href="{{ $rmPage }}">{{ __('Rooms without the package') }}</a></p>@endif
@php
  // Rooms already chosen for this booking (BookSuite's basket, up to six rooms), shown above the cards.
  $rmBasket = collect((array) session('stay_basket.' . $r->id, []))->map(function ($b, $i) use ($r) {
      $t = $r->stayTypes()->find((int) ($b['type_id'] ?? 0));
      try { $a = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', (string) ($b['arrival'] ?? '')); } catch (\Throwable) { $a = null; }
      return $t && $a ? ['i' => $i, 'name' => $t->name, 'when' => $a->translatedFormat('D j M') . ' · ' . ((int) $b['nights'] === 1 ? __('1 night') : __(':v1 nights', ['v1' => (int) $b['nights']])) . ' · ' . ((int) $b['adults'] + (int) ($b['children'] ?? 0)) . ' ' . __('guests')] : null;
  })->filter()->values();
@endphp
@if ($rmBasket->isNotEmpty() && ! $preview)
  <div class="nr-basket">
    <span class="nb-lbl">{{ __('Your booking so far') }}</span>
    @if (request('added'))<p class="nstep-small">{{ __('Added. Choose another room below, or check out.') }}</p>@endif
    @foreach ($rmBasket as $b)
      <form method="post" action="{{ $demo ? route('site.template', [$demo, \App\Support\SiteBuilder::bookingSlug('stay')]) : $rmPage }}" class="nr-bline">@csrf<input type="hidden" name="basket_remove" value="{{ $b['i'] }}"><span><b>{{ $b['name'] }}</b> · {{ $b['when'] }}</span><button class="btn line" type="submit">{{ __('Remove') }}</button></form>
    @endforeach
    <a class="btn" href="{{ $rmPage }}?basket=1">{{ __('Check out with :v1', ['v1' => $rmBasket->count() === 1 ? __('1 room') : __(':v1 rooms', ['v1' => $rmBasket->count()])]) }}</a>
  </div>
@endif
@if ($rmArr)<p class="nr-for">{{ __(':v1 to :v2 · :v3', ['v1' => $rmArr->translatedFormat('D j M'), 'v2' => $rmArr->addDays($rmNights)->translatedFormat('D j M Y'), 'v3' => ($rmAdults + $rmKids) . ' ' . (($rmAdults + $rmKids) === 1 ? __('guest') : __('guests'))]) }}</p>@endif
@endunless
@php $rmCottage = ($site['template'] ?? '') === 'cottage'; @endphp
<div @class(['nr-grid', 'nr-grid-cot' => $rmCottage])>
  @foreach ($rmCards as $t)
    @php
      $hit = $rmFound->get($t->id);
      $pic = collect((array) $t->photos)->first();
      $from = min((int) $t->price_pence, (int) ($t->weekend_pence ?: $t->price_pence));
      $q = ['type' => $t->id, 'arrival' => $rmArr?->format('Y-m-d'), 'nights' => $rmNights, 'adults' => $rmAdults, 'children' => $rmKids] + ($rmPkg ? ['package' => $rmPkg->id] : []);
      $view = $rmPage . '?' . http_build_query(['view' => $t->id, 'adults' => $rmAdults, 'children' => $rmKids]);
    @endphp
    <article class="nr-card {{ $rmArr && ! $hit ? 'nr-off' : '' }}">
      <a href="{{ $view }}" class="nr-pic">@if ($pic)<img src="{{ \App\Support\SiteBuilder::photoUrl($pic) }}" alt="{{ $t->name }}" loading="lazy">@elseif ($fallbackPhoto)<img src="{{ $fallbackPhoto }}" alt="{{ $t->name }}" loading="lazy">@endif</a>
      @if ($rmCottage)
      @php
        // Cottage: name and who it sleeps side by side, a few words, then facility icons and a link along a line.
        $ok = $rmArr && $hit && empty($hit['quote']['problem']);
        $ics = collect((array) $t->amenities)->map(fn ($am) => [\App\Support\SiteBuilder::AMENITY_ICONS[$am] ?? null, \App\Models\StayType::AMENITIES[$am] ?? $am])->filter(fn ($x) => $x[0])->unique(0)->values();
        if ($t->pets) { $ics->prepend(['dog', __('Dogs welcome')]); }
      @endphp
      <div class="nr-body nr-cot">
        <div class="nr-titlerow"><h3><a href="{{ $view }}">{{ $t->name }}</a></h3><span class="nr-cap">{{ __('1–:v1 guests', ['v1' => $t->sleeps]) }} <i>|</i> {{ $ok ? \App\Models\Booking::money((int) $hit['quote']['total']) . ' ' . ($rmNights === 1 ? __('for 1 night') : __('for :v1 nights', ['v1' => $rmNights])) : __('from :v1', ['v1' => preg_replace('/\.00$/', '', \App\Models\Booking::money($from))]) }}</span></div>
        @if ($t->description)<p>{{ \Illuminate\Support\Str::limit(strip_tags((string) $t->description), 150) }}</p>@endif
        @if ($rmArr && ! $ok)<p class="nr-note">{{ $hit && ! empty($hit['quote']['problem']) ? $hit['quote']['problem'] : ($t->sleeps < $rmAdults + $rmKids ? __('Sleeps up to :v1', ['v1' => $t->sleeps]) : __('Not free for these nights.')) }}</p>@endif
        <div class="nr-line">
          <span class="nr-ics">@foreach ($ics->take(4) as [$ik, $il])<span title="{{ __($il) }}" aria-label="{{ __($il) }}">{!! \App\Support\SiteBuilder::icon($ik, 26) !!}</span>@endforeach</span>
          <a class="nr-go" href="{{ $ok ? $rmPage . '?' . http_build_query($q) : $view . '#dates' }}">{{ $ok ? __('Book now') : ($rmArr ? __('See free dates') : __('Check availability')) }} <span aria-hidden="true">→</span></a>
        </div>
      </div>
      @else
      <div class="nr-body">
        <h3><a href="{{ $view }}">{{ $t->name }}</a></h3>
        <p class="nr-meta">{{ __('Sleeps :v1', ['v1' => $t->sleeps]) }}@foreach (array_slice((array) $t->amenities, 0, 4) as $am) · {{ __(\App\Models\StayType::AMENITIES[$am] ?? $am) }}@endforeach</p>
        @if ($t->description)<p>{{ \Illuminate\Support\Str::limit(strip_tags((string) $t->description), 170) }}</p>@endif
        <div class="nr-foot">
          @if ($rmArr && $hit && empty($hit['quote']['problem']))
            <span class="nr-price"><b>{{ \App\Models\Booking::money((int) $hit['quote']['total']) }}</b> {{ $rmNights === 1 ? __('for 1 night') : __('for :v1 nights', ['v1' => $rmNights]) }}</span>
            <a class="btn" href="{{ $rmPage }}?{{ http_build_query($q) }}">{{ __('Book') }}</a>
          @elseif ($rmArr)
            @php
              // Not for exactly these nights (a weekend-only cottage, a minimum stay…): the stays that do work from this day.
              $alts = $t->sleeps >= $rmAdults + $rmKids ? array_slice(app(\App\Services\StayEngine::class)->options($t, $rmArr, $rmAdults, $rmKids)['options'] ?? [], 0, 3, true) : [];
            @endphp
            @if ($alts)
              <div class="nr-alts"><span class="nr-note">{{ __('From :v1 you can stay:', ['v1' => $rmArr->translatedFormat('D j M')]) }}</span>
                @foreach ($alts as $o)<a class="btn line" href="{{ $rmPage }}?{{ http_build_query(array_merge($q, ['nights' => $o['nights']])) }}">{{ $o['break'] ?: ($o['nights'] === 1 ? __('1 night') : __(':v1 nights', ['v1' => $o['nights']])) }} · {{ preg_replace('/\.00$/', '', \App\Models\Booking::money((int) $o['total'])) }}</a>@endforeach
              </div>
            @else
              <span class="nr-price nr-note">{{ $hit && ! empty($hit['quote']['problem']) ? $hit['quote']['problem'] : ($t->sleeps < $rmAdults + $rmKids ? __('Sleeps up to :v1', ['v1' => $t->sleeps]) : __('Not available from this day.')) }}</span>
              @if ($t->sleeps >= $rmAdults + $rmKids)<a class="btn line" href="{{ $view }}#dates">{{ __('See available dates') }}</a>@endif
            @endif
          @else
            <span class="nr-price">{{ __('From') }} <b>{{ \App\Models\Booking::money($from) }}</b> {{ __('a night') }}</span>
            <a class="btn line" href="{{ $view }}#dates">{{ __('See dates and prices') }}</a>
          @endif
        </div>
      </div>
      @endif
    </article>
  @endforeach
</div>
@once
<style>
.nr-bar { grid-template-columns: repeat(4, 1fr) auto; margin-bottom: 18px; }
.nr-for { color: var(--muted); margin: 0 0 22px; }
.nr-basket { display: grid; gap: 10px; padding: 18px 20px; border: 1px solid var(--line); border-radius: min(var(--r), 14px); background: var(--surface); margin-bottom: 22px; justify-items: start; }
.nr-bline { display: flex; gap: 14px; align-items: center; justify-content: space-between; width: 100%; }
.nr-bline .btn { padding: 7px 14px; font-size: 13.5px; }
.nr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 26px; }
.nr-card { background: var(--surface); border-radius: min(var(--r), 16px); overflow: hidden; display: flex; flex-direction: column; }
.nr-card img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block; transition: transform .3s; }
.nr-pic { display: block; overflow: hidden; }
.nr-pic:hover img { transform: scale(1.03); }
.nr-body h3 a { color: inherit; text-decoration: none; }
.nr-body h3 a:hover { text-decoration: underline; }
.nr-body { padding: 20px 22px 22px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
.nr-body h3 { margin: 0; font-size: 24px; font-weight: 500; }
.nr-body p { margin: 0; color: var(--muted); line-height: 1.55; font-size: 15px; }
.nr-meta { font-size: 13.5px !important; text-transform: uppercase; letter-spacing: .06em; }
.nr-foot { margin-top: auto; padding-top: 14px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.nr-price b { font-size: 20px; }
.nr-note { color: var(--muted); font-size: 14px; }
.nr-off { opacity: .6; }
.nr-filterbar { display: flex; align-items: center; gap: 16px; margin: -4px 0 22px; flex-wrap: wrap; }
.nr-fbtn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border: 1px solid var(--ink); background: transparent; color: var(--ink); font: inherit; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; border-radius: var(--btn-r, 0); cursor: pointer; }
.nr-fbtn b { background: var(--accent); color: var(--on-accent); border-radius: 99px; min-width: 22px; height: 22px; line-height: 22px; text-align: center; font-size: 12px; padding: 0 6px; }
.nr-fcount { color: var(--muted); font-size: 14.5px; }
.nr-fcount a { color: var(--accent); }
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
.nr-grid-cot { gap: 44px 22px; }
.nr-grid-cot .nr-card { background: transparent; border-radius: 0; }
.nr-grid-cot .nr-card img { aspect-ratio: 3 / 2; }
.nr-cot { padding: 26px 0 0; gap: 12px; }
.nr-titlerow { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.nr-titlerow h3 { font-size: 25px; }
.nr-cap { font-size: 14px; color: var(--ink); white-space: nowrap; }
.nr-cap i { font-style: normal; margin: 0 5px; opacity: .6; }
.nr-cot > p { font-size: 15.5px; }
.nr-line { margin-top: auto; padding-top: 16px; border-top: 1px solid var(--line); display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.nr-ics { display: flex; gap: 14px; color: var(--muted); }
.nr-ics .ico { stroke-width: 1.2; display: block; }
.nr-go { font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; text-decoration: none; white-space: nowrap; }
.nr-go span { font-size: 18px; margin-left: 6px; transition: margin .2s; }
.nr-go:hover span { margin-left: 10px; }
.nr-off:has(.nr-alts) { opacity: 1; }
.nr-alts { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; width: 100%; }
.nr-alts .nr-note { width: 100%; }
.nr-alts .btn { padding: 9px 14px; font-size: 14px; }
@media (max-width: 860px) { .nr-bar { grid-template-columns: 1fr 1fr; } }
</style>
<script>
// "Check dates": straight to the dates, with the calendar open.
document.addEventListener('DOMContentLoaded', function () {
  function openCal() { var bar = document.getElementById('dates'); if (!bar) { return false; } bar.scrollIntoView({ block: 'center' }); setTimeout(function () { var b = bar.querySelector('.bsdate-btn'); if (b) { b.click(); } else { var i = bar.querySelector('input[type=date]'); if (i) { i.focus(); } } }, 350); return true; }
  document.querySelectorAll('[data-pick-dates]').forEach(function (a) { a.addEventListener('click', function (e) { if (document.getElementById('dates')) { e.preventDefault(); openCal(); } }); });
  if (location.hash === '#dates') { setTimeout(openCal, 300); }
});
</script>
@endonce
