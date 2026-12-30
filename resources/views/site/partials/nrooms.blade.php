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
      'dogs' => (bool) request('dogs'), 'bed' => max(0, min(12, (int) request('bed'))), 'bath' => max(0, min(12, (int) request('bath'))),
      'area' => mb_substr(trim((string) request('area')), 0, 80), 'town' => mb_substr(trim((string) request('town')), 0, 80)];
  $rmFn = count($rmF['f']) + count($rmF['k']) + ($rmF['dogs'] ? 1 : 0) + ($rmF['bed'] ? 1 : 0) + ($rmF['bath'] ? 1 : 0) + ($rmF['area'] !== '' ? 1 : 0) + ($rmF['town'] !== '' ? 1 : 0);
  $rmAll = $rmTypes;
  if (! $rmLimit && $rmFn) {
      $rmTypes = $rmTypes->filter(fn ($t) => (! $rmF['k'] || in_array($t->kind, $rmF['k'], true)) && (! $rmF['dogs'] || $t->pets)
          && (! $rmF['bed'] || (int) $t->bedrooms >= $rmF['bed']) && (! $rmF['bath'] || (int) $t->bathrooms >= $rmF['bath'])
          && ! array_diff($rmF['f'], (array) $t->amenities)
          && ($rmF['area'] === '' || mb_strtolower(trim((string) $t->area)) === mb_strtolower($rmF['area'])) && ($rmF['town'] === '' || mb_strtolower(trim((string) $t->town)) === mb_strtolower($rmF['town'])))->values();
  }
  // With dates chosen, the places free for them come first.
  if ($rmArr && ! $rmLimit) {
      $rmTypes = $rmTypes->sortBy(fn ($t) => ($h = $rmFound->get($t->id)) && empty($h['quote']['problem']) ? 0 : 1)->values();
  }
  $rmCards = $rmLimit ? $rmTypes->take($rmLimit) : $rmTypes;
  $rmKeep = fn () => collect($rmF['f'])->map(fn ($v) => '<input type="hidden" name="f[]" value="' . e($v) . '">')->merge(collect($rmF['k'])->map(fn ($v) => '<input type="hidden" name="k[]" value="' . e($v) . '">'))
      ->merge(array_filter([$rmF['area'] !== '' ? '<input type="hidden" name="area" value="' . e($rmF['area']) . '">' : null, $rmF['town'] !== '' ? '<input type="hidden" name="town" value="' . e($rmF['town']) . '">' : null, $rmF['dogs'] ? '<input type="hidden" name="dogs" value="1">' : null, $rmF['bed'] ? '<input type="hidden" name="bed" value="' . $rmF['bed'] . '">' : null, $rmF['bath'] ? '<input type="hidden" name="bath" value="' . $rmF['bath'] . '">' : null]))->implode('');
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
  @php $fxBase = array_filter(['arrival' => $rmArr?->format('Y-m-d'), 'nights' => $rmArr ? $rmNights : null, 'adults' => $rmArr ? $rmAdults : null, 'children' => $rmArr ? $rmKids : null, 'package' => $rmPkg?->id]); @endphp
  <div class="nr-filterbar">
    <button type="button" class="nr-fbtn" data-fx-open>{{ __('Filters') }}@if ($rmFn) <b>{{ $rmFn }}</b>@endif</button>
    @if ($rmTypes->contains(fn ($t) => $t->lat && $t->lng))<span class="nr-views" role="group" aria-label="{{ __('Show as') }}"><button type="button" class="on" data-nrshow="list" aria-pressed="true">{!! \App\Support\SiteBuilder::icon('list', 16) !!} {{ __('List') }}</button><button type="button" data-nrshow="map" aria-pressed="false">{!! \App\Support\SiteBuilder::icon('pin', 16) !!} {{ __('Map') }}</button></span>@endif
    <span class="nr-fcount">@if ($rmF['town'] !== '' || $rmF['area'] !== '')<b>{{ $rmF['town'] !== '' ? $rmF['town'] : $rmF['area'] }}</b> · @endif{{ trans_choice(':n place|:n places', $rmTypes->count(), ['n' => $rmTypes->count()]) }}@if ($rmFn) · <a href="{{ $rmPage }}{{ $fxBase ? '?' . http_build_query($fxBase) : '' }}">{{ __('Clear filters') }}</a>@endif</span>
  </div>
  @include('site.partials.nfilters', ['fxAll' => $rmAll, 'fxF' => $rmF, 'fxBase' => $fxBase, 'fxAction' => $rmPage])
@endif
@if ($rmPkg)<p class="nr-for"><b>{{ __('Package: :v1', ['v1' => $rmPkg->name]) }}</b> · {{ $rmArr ? __('Choose a :v1 to book it with the package.', ['v1' => \App\Support\SiteBuilder::unitWord($r)]) : __('Choose your dates to see the price.') }}@if ($rmPkg->min_nights > 1) {{ __('Stays of :v1 nights or more.', ['v1' => $rmPkg->min_nights]) }}@endif · <a href="{{ $rmPage }}">{{ __('Rooms without the package') }}</a></p>@endif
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
    @if (request('added'))<p class="nstep-small">{{ __('Added. Choose another :v1 below, or check out.', ['v1' => \App\Support\SiteBuilder::unitWord($r)]) }}</p>@endif
    @foreach ($rmBasket as $b)
      <form method="post" action="{{ $demo ? route('site.template', [$demo, \App\Support\SiteBuilder::bookingSlug('stay')]) : $rmPage }}" class="nr-bline">@csrf<input type="hidden" name="basket_remove" value="{{ $b['i'] }}"><span><b>{{ $b['name'] }}</b> · {{ $b['when'] }}</span><button class="btn line" type="submit">{{ __('Remove') }}</button></form>
    @endforeach
    <a class="btn" href="{{ $rmPage }}?basket=1">{{ __('Check out with :v1', ['v1' => $rmBasket->count() . ' ' . \App\Support\SiteBuilder::unitWord($r, $rmBasket->count() !== 1)]) }}</a>
  </div>
@endif
@if ($rmArr)<p class="nr-for">{{ __(':v1 to :v2 · :v3', ['v1' => $rmArr->translatedFormat('D j M'), 'v2' => $rmArr->addDays($rmNights)->translatedFormat('D j M Y'), 'v3' => ($rmAdults + $rmKids) . ' ' . (($rmAdults + $rmKids) === 1 ? __('guest') : __('guests'))]) }}</p>@endif
@endunless
@php $rmCottage = ($site['template'] ?? '') === 'cottage'; @endphp
<div class="nr-map" data-nrmap hidden><div class="nr-mapbox" data-nrmapbox></div><p class="nr-mapnote" data-nrmapnote hidden></p></div>
<div @class(['nr-grid', 'nr-grid-cot' => $rmCottage])>
  @foreach ($rmCards as $t)
    @php
      $hit = $rmFound->get($t->id);
      $pic = collect((array) $t->photos)->first();
      $from = min((int) $t->price_pence, (int) ($t->weekend_pence ?: $t->price_pence));
      $q = ['type' => $t->id, 'arrival' => $rmArr?->format('Y-m-d'), 'nights' => $rmNights, 'adults' => $rmAdults, 'children' => $rmKids] + ($rmPkg ? ['package' => $rmPkg->id] : []);
      $view = $rmPage . '?' . http_build_query(array_filter(['view' => $t->id, 'adults' => $rmAdults, 'children' => $rmKids, 'arrival' => $rmArr?->format('Y-m-d'), 'nights' => $rmArr ? $rmNights : null], fn ($v) => $v !== null));
    @endphp
    <article class="nr-card {{ $rmArr && ! $hit ? 'nr-off' : '' }}" @if ($t->lat && $t->lng) data-geo="{{ json_encode(['lat' => (float) $t->lat, 'lng' => (float) $t->lng, 'name' => $t->name, 'href' => $view, 'pic' => $pic ? \App\Support\SiteBuilder::photoUrl($pic) : '', 'where' => $t->placeText(), 'sleeps' => (int) $t->sleeps, 'price' => $rmArr && $hit && empty($hit['quote']['problem']) ? \App\Models\Booking::money((int) $hit['quote']['total']) : __('from :v1', ['v1' => preg_replace('/\.00$/', '', \App\Models\Booking::money($from))]), 'off' => (bool) ($rmArr && ! $hit)]) }}" @endif>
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
        @if ($rmArr && ! $ok)
          @php $alts = $t->sleeps >= $rmAdults + $rmKids ? array_slice(app(\App\Services\StayEngine::class)->options($t, $rmArr, $rmAdults, $rmKids)['options'] ?? [], 0, 3, true) : []; @endphp
          @if ($alts)
            <div class="nr-alts"><span class="nr-note">{{ __('From :v1 you can book:', ['v1' => $rmArr->translatedFormat('D j M')]) }}</span>
              @foreach ($alts as $o)<a class="btn line" href="{{ $rmPage }}?{{ http_build_query(array_merge($q, ['nights' => $o['nights']])) }}">{{ $o['break'] ?: ($o['nights'] === 1 ? __('1 night') : __(':v1 nights', ['v1' => $o['nights']])) }} · {{ preg_replace('/\.00$/', '', \App\Models\Booking::money((int) $o['total'])) }}</a>@endforeach
            </div>
          @else
            <p class="nr-note">{{ $hit && ! empty($hit['quote']['problem']) ? $hit['quote']['problem'] : ($t->sleeps < $rmAdults + $rmKids ? __('Sleeps up to :v1', ['v1' => $t->sleeps]) : __('Not free for these nights.')) }}</p>
          @endif
        @endif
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
.nr-cot .nr-alts { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.nr-cot .nr-alts .btn { padding: 8px 12px; font-size: 12px; }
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

@once
<style>
.nr-views { display: inline-flex; border: 1px solid var(--line, #ddd); border-radius: 999px; overflow: hidden; margin-left: 10px; vertical-align: middle; }
.nr-views button { display: inline-flex; align-items: center; gap: 6px; border: 0; background: transparent; color: var(--ink); font: inherit; font-size: 13.5px; padding: 8px 16px; cursor: pointer; }
.nr-views button + button { border-left: 1px solid var(--line, #ddd); }
.nr-views button.on { background: var(--accent); color: #fff; }
.nr-views svg { width: 16px; height: 16px; }
.nr-map { margin: 0 0 30px; }
.nr-mapbox { height: min(72vh, 680px); border-radius: min(var(--r, 0px), 14px); overflow: hidden; background: #e8ebe6; z-index: 0; }
.nr-mapnote { font-size: 13.5px; color: var(--muted); margin: 10px 0 0; }
.nr-pin { background: #fff; color: #111; border-radius: 999px; padding: 5px 10px; font-size: 12.5px; font-weight: 600; white-space: nowrap; box-shadow: 0 2px 8px rgba(0,0,0,.25); border: 1px solid rgba(0,0,0,.08); transform: translate(-50%, -50%); display: inline-block; cursor: pointer; }
.nr-pin.off { color: #888; font-weight: 500; }
.nr-pin.hot, .nr-pin:hover { background: var(--accent); color: #fff; z-index: 1000; }
.leaflet-div-icon.nr-pinwrap { background: none; border: 0; }
.nr-pop { width: 240px; font-family: inherit; }
.nr-pop img { width: 100%; height: 140px; object-fit: cover; display: block; border-radius: 6px 6px 0 0; }
.nr-pop div { padding: 10px 12px 12px; }
.nr-pop b { display: block; font-size: 15px; margin-bottom: 2px; }
.nr-pop small { display: block; color: #666; font-size: 12.5px; margin-bottom: 6px; }
.nr-pop a { color: var(--accent) !important; font-weight: 600; text-decoration: none; font-size: 13.5px; }
.nr-map .leaflet-popup-content { margin: 0; } .nr-map .leaflet-popup-content-wrapper { padding: 0; border-radius: 8px; overflow: hidden; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var btns = document.querySelectorAll('[data-nrshow]'), wrap = document.querySelector('[data-nrmap]'); if (!btns.length || !wrap) { return; }
  var grid = wrap.nextElementSibling, map = null, loading = false;
  var load = function (cb) {
    if (window.L) { return cb(); } if (loading) { return; } loading = true;
    var css = document.createElement('link'); css.rel = 'stylesheet'; css.href = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css'; document.head.appendChild(css);
    var js = document.createElement('script'); js.src = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js'; js.onload = cb; document.head.appendChild(js);
  };
  var esc = function (t) { var d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; };
  var draw = function () {
    if (map) { map.invalidateSize(); return; }
    var cards = [].slice.call(grid.querySelectorAll('[data-geo]')), pts = [];
    map = L.map(wrap.querySelector('[data-nrmapbox]'), { scrollWheelZoom: false });
    L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', { maxZoom: 18, subdomains: 'abcd', attribution: '&copy; OpenStreetMap contributors &copy; CARTO' }).addTo(map);
    cards.forEach(function (c) {
      var g = JSON.parse(c.dataset.geo), ll = [g.lat, g.lng]; pts.push(ll);
      var icon = L.divIcon({ className: 'nr-pinwrap', html: '<span class="nr-pin' + (g.off ? ' off' : '') + '">' + esc(g.price) + '</span>', iconSize: null });
      L.marker(ll, { icon: icon, title: g.name, zIndexOffset: g.off ? 0 : 500 }).addTo(map).bindPopup('<div class="nr-pop">' + (g.pic ? '<img src="' + esc(g.pic) + '" alt="">' : '') + '<div><b>' + esc(g.name) + '</b><small>' + esc(g.where) + (g.where ? ' · ' : '') + esc(g.sleeps ? ('Sleeps ' + g.sleeps) : '') + '</small><a href="' + esc(g.href) + '">' + esc(g.price) + ' · ' + esc(document.documentElement.lang && document.documentElement.lang.indexOf('en') !== 0 ? '→' : 'View →') + '</a></div></div>', { maxWidth: 260, minWidth: 240 });
    });
    if (pts.length === 1) { map.setView(pts[0], 12); } else if (pts.length) { map.fitBounds(pts, { padding: [40, 40], maxZoom: 13 }); }
    var missing = grid.querySelectorAll('.nr-card:not([data-geo])').length, note = wrap.querySelector('[data-nrmapnote]');
    if (missing) { note.hidden = false; note.textContent = missing + (missing === 1 ? ' place has' : ' places have') + ' no map position yet and only show in the list.'; }
  };
  var show = function (mode, push) {
    btns.forEach(function (b) { var on = b.dataset.nrshow === mode; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
    wrap.hidden = mode !== 'map'; grid.hidden = mode === 'map';
    var more = grid.nextElementSibling; if (more && more.classList.contains('btns')) { more.hidden = mode === 'map'; }
    if (mode === 'map') { load(draw); }
    if (push) { try { var u = new URL(location.href); if (mode === 'map') { u.searchParams.set('show', 'map'); } else { u.searchParams.delete('show'); } history.replaceState(null, '', u); } catch (e) {} }
  };
  btns.forEach(function (b) { b.addEventListener('click', function () { show(b.dataset.nrshow, true); }); });
  document.querySelectorAll('form[method="get"], form:not([method])').forEach(function (f) { f.addEventListener('submit', function () {
    var on = !wrap.hidden, h = f.querySelector('input[name="show"]');
    if (on && !h) { h = document.createElement('input'); h.type = 'hidden'; h.name = 'show'; h.value = 'map'; f.appendChild(h); } else if (!on && h) { h.remove(); }
  }); });
  if (new URLSearchParams(location.search).get('show') === 'map') { show('map', false); }
});
</script>
@endonce
