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
  // A shortlist (favourites, shared by link): only those places.
  $rmIds = collect(explode(',', (string) request('ids')))->map(fn ($x) => (int) $x)->filter()->unique()->take(40)->values();
  if (! $rmLimit && $rmIds->isNotEmpty()) {
      $rmTypes = $rmTypes->filter(fn ($t) => $rmIds->contains($t->id))->sortBy(fn ($t) => $rmIds->search($t->id))->values();
  }
  // Ways to find dates: flexible (±3 days round the chosen day), a month ("4 nights in March"), and late deals (the next 6 weeks).
  $rmEng = app(\App\Services\StayEngine::class);
  $rmFlex = ! $rmLimit && $rmArr && request('flex');
  $rmMonth = null;
  try { $rmMonth = ! $rmLimit && request('find') && preg_match('/^\d{4}-\d{2}$/', (string) request('month')) ? \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', request('month') . '-01', 'UTC') : null; } catch (\Throwable) { $rmMonth = null; }
  $rmDeals = ! $rmLimit && ! $rmArr && ! $rmMonth && request('deals');
  $rmStarts = [];
  $rmDealOf = [];
  if ($rmFlex || $rmMonth || $rmDeals) {
      $rmT0 = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $rmToday->format('Y-m-d'), 'UTC');
      [$rmA, $rmB] = $rmFlex ? [max($rmArr->subDays(3), $rmT0->addDay()), $rmArr->addDays(4)] : ($rmMonth ? [max($rmMonth, $rmT0->addDay()), $rmMonth->addMonth()] : [$rmT0->addDay(), $rmT0->addDays(43)]);
      foreach ($rmTypes as $t) {
          if ($rmFlex && ($h = $rmFound->get($t->id)) && empty($h['quote']['problem'])) { continue; }
          $n = $rmDeals ? max((int) $t->min_nights, (int) request('nights', 3)) : $rmNights;
          $st = $rmEng->freeStarts($t->setRelation('restaurant', $r), $rmA, $rmB, $n, $rmAdults, $rmKids);
          if ($rmFlex) { unset($st[$rmArr->format('Y-m-d')]); uksort($st, fn ($x, $y) => abs(strtotime($x) - $rmArr->timestamp) <=> abs(strtotime($y) - $rmArr->timestamp)); }
          if ($st) {
              $rmStarts[$t->id] = ['n' => $n, 'days' => array_slice($st, 0, $rmFlex ? 3 : 8, true)];
              if ($rmDeals || $rmMonth || $rmFlex) {
                  $first = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', array_key_first($st), 'UTC');
                  if ($deal = $rmEng->lateDeal($t, $first, $n)) { $rmDealOf[$t->id] = $deal; }
              }
          }
      }
      if ($rmDeals) { $rmWith = $rmTypes->filter(fn ($t) => isset($rmDealOf[$t->id]))->values(); $rmTypes = $rmWith->isNotEmpty() ? $rmWith : $rmTypes->filter(fn ($t) => isset($rmStarts[$t->id]))->values(); }
      if ($rmMonth || $rmDeals) { $rmTypes = $rmTypes->sortBy(fn ($t) => isset($rmStarts[$t->id]) ? array_key_first($rmStarts[$t->id]['days']) : '9999')->values(); }
      if ($rmFlex) { $rmTypes = $rmTypes->sortBy(fn ($t) => ($h = $rmFound->get($t->id)) && empty($h['quote']['problem']) ? 0 : (isset($rmStarts[$t->id]) ? 1 : 2))->values(); }
  }
  $rmRev = \App\Models\StayReview::summaries($r);
  $rmDestText = '';
  if (! $rmLimit && ($rmF['area'] !== '' || $rmF['town'] !== '')) {
      $rmArea = $rmF['area'] !== '' ? $rmF['area'] : (string) ($rmAll->first(fn ($t) => mb_strtolower((string) $t->town) === mb_strtolower($rmF['town']))?->area ?? '');
      $rmDestText = (string) (collect(\App\Support\SiteBuilder::destinations($r, $site ?? []))->first(fn ($d) => mb_strtolower($d['area']) === mb_strtolower($rmArea))['text'] ?? '');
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
  @if ($rmIds->isNotEmpty())<input type="hidden" name="ids" value="{{ $rmIds->implode(',') }}">@endif
  <label class="nr-flex"><input type="checkbox" name="flex" value="1" @checked(request('flex'))> {{ __('My dates are flexible (±3 days)') }}</label>
  <button class="btn">{{ __('Check availability') }}</button>
</form>
@php
  $rmIntro = null;
  if ($rmIds->isNotEmpty()) { $rmIntro = ['kicker' => __('Your shortlist'), 'h' => trans_choice(':n place saved|:n places saved', $rmTypes->count(), ['n' => $rmTypes->count()]), 'p' => __('Send this list to whoever you’re going with: the link opens the same places.'), 'share' => true]; }
  elseif ($rmDeals) { $rmIntro = ['kicker' => __('Late deals'), 'h' => __('Breaks in the next six weeks'), 'p' => __('Places with free dates soon, with any late-deal discount taken off when you book.'), 'share' => false]; }
  elseif ($rmMonth) { $rmIntro = ['kicker' => __('Find dates'), 'h' => __(':v1 nights in :v2', ['v1' => $rmNights, 'v2' => $rmMonth->translatedFormat('F Y')]), 'p' => __('Every place and the days you could arrive. Pick a day to book it.'), 'share' => false]; }
  elseif ($rmF['town'] !== '' || $rmF['area'] !== '') { $rmIntro = ['kicker' => $rmF['town'] !== '' && $rmF['area'] !== '' ? $rmF['area'] : __('Holiday cottages'), 'h' => __(':v1 in :v2', ['v1' => ucfirst(\App\Support\SiteBuilder::unitWord($r, true)), 'v2' => $rmF['town'] !== '' ? $rmF['town'] : $rmF['area']]), 'p' => $rmDestText, 'share' => false]; }
@endphp
@if ($rmIntro)
  <div class="nr-intro">
    <span class="nr-kick">{{ $rmIntro['kicker'] }}</span>
    <h2>{{ $rmIntro['h'] }}</h2>
    @if ($rmIntro['p'] !== '')<p>{{ $rmIntro['p'] }}</p>@endif
    @if ($rmIntro['share'])<button type="button" class="btn line nr-share" data-share>{{ __('Copy the link to share') }}</button>@endif
  </div>
@endif
@if ($rmAll->count() > 3)
  @php $fxBase = array_filter(['arrival' => $rmArr?->format('Y-m-d'), 'nights' => $rmArr ? $rmNights : null, 'adults' => $rmArr ? $rmAdults : null, 'children' => $rmArr ? $rmKids : null, 'package' => $rmPkg?->id]); @endphp
  <div class="nr-filterbar">
    <button type="button" class="nr-fbtn" data-fx-open>{{ __('Filters') }}@if ($rmFn) <b>{{ $rmFn }}</b>@endif</button>
    @if ($rmTypes->contains(fn ($t) => $t->lat && $t->lng))<span class="nr-views" role="group" aria-label="{{ __('Show as') }}"><button type="button" class="on" data-nrshow="list" aria-pressed="true">{!! \App\Support\SiteBuilder::icon('list', 16) !!} {{ __('List') }}</button><button type="button" data-nrshow="map" aria-pressed="false">{!! \App\Support\SiteBuilder::icon('pin', 16) !!} {{ __('Map') }}</button></span>@endif
    <details class="nr-find" @if ($rmMonth) open @endif><summary>{{ __('Find dates') }}</summary>
      <form method="get" action="{{ $rmPage }}">
        <input type="hidden" name="find" value="1">{!! $rmKeep() !!}
        <label>{{ __('Month') }}<select name="month">@for ($i = 0; $i < 12; $i++)@php $mm = $rmToday->startOfMonth()->addMonths($i); @endphp<option value="{{ $mm->format('Y-m') }}" @selected($rmMonth && $rmMonth->format('Y-m') === $mm->format('Y-m'))>{{ $mm->translatedFormat('F Y') }}</option>@endfor</select></label>
        <label>{{ __('Nights') }}<select name="nights">@for ($n = 2; $n <= 14; $n++)<option value="{{ $n }}" @selected($n === $rmNights)>{{ $n }}</option>@endfor</select></label>
        <label>{{ __('Guests') }}<select name="adults">@for ($n = 1; $n <= 10; $n++)<option value="{{ $n }}" @selected($n === $rmAdults)>{{ $n }}</option>@endfor</select></label>
        <button class="btn">{{ __('Show dates') }}</button>
      </form>
    </details>
    <a class="nr-dealslink" href="{{ $rmPage }}?deals=1">{{ __('Late deals') }}</a>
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
@php
  // Every template lists its places the same way: the photo, the name with guests and price at the right, the words,
  // then a line with the amenity icons and "Check availability". (It was the Cottage and Holiday home only.)
  $rmCottage = true;
@endphp
<div class="nr-map" data-nrmap hidden><div class="nr-mapbox" data-nrmapbox style="--brand: var(--accent)" role="img" aria-label="{{ __('Map of the places to stay') }}"></div><p class="nr-mapnote" data-nrmapnote hidden></p></div>
<div @class(['nr-grid', 'nr-grid-cot' => $rmCottage]) @if (($rmMonth || $rmDeals) && ! $rmStarts) data-empty @endif>
  @foreach ($rmCards as $t)
    @php
      $hit = $rmFound->get($t->id);
      $pic = collect((array) $t->photos)->first();
      $from = min((int) $t->price_pence, (int) ($t->weekend_pence ?: $t->price_pence));
      $q = ['type' => $t->id, 'arrival' => $rmArr?->format('Y-m-d'), 'nights' => $rmNights, 'adults' => $rmAdults, 'children' => $rmKids] + ($rmPkg ? ['package' => $rmPkg->id] : []);
      $view = $rmPage . '?' . http_build_query(array_filter(['view' => $t->id, 'adults' => $rmAdults, 'children' => $rmKids, 'arrival' => $rmArr?->format('Y-m-d'), 'nights' => $rmArr ? $rmNights : null], fn ($v) => $v !== null));
    @endphp
    <article class="nr-card {{ $rmArr && ! $hit ? 'nr-off' : '' }}" @if ($t->lat && $t->lng) data-geo="{{ json_encode(['lat' => (float) $t->lat, 'lng' => (float) $t->lng, 'name' => $t->name, 'href' => $view, 'pic' => $pic ? \App\Support\SiteBuilder::photoUrl($pic) : '', 'where' => $t->placeText(), 'sleeps' => (int) $t->sleeps, 'price' => $rmArr && $hit && empty($hit['quote']['problem']) ? \App\Models\Booking::money((int) $hit['quote']['total']) : $t->priceText(true), 'off' => (bool) ($rmArr && ! $hit)]) }}" @endif>
      <button type="button" class="nr-fav" data-fav="{{ $t->id }}" aria-pressed="false" aria-label="{{ __('Save :v1 to your shortlist', ['v1' => $t->name]) }}"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2z"/></svg></button>
      @if (isset($rmDealOf[$t->id]))<span class="nr-badge">{{ __('Late deal · :v1', ['v1' => $rmDealOf[$t->id]->summary()]) }}</span>@endif
      <a href="{{ $view }}" class="nr-pic">@if ($bn = $t->bannerText($r->wallNow()))<span class="nr-flag">{{ $bn }}</span> @endif @if ($pic)<img src="{{ \App\Support\SiteBuilder::photoUrl($pic) }}" alt="{{ $t->name }}" loading="lazy">@elseif ($fallbackPhoto)<img src="{{ $fallbackPhoto }}" alt="{{ $t->name }}" loading="lazy">@endif</a>
      @if ($rmCottage)
      @php
        // Cottage: name and who it sleeps side by side, a few words, then facility icons and a link along a line.
        $ok = $rmArr && $hit && empty($hit['quote']['problem']);
        $ics = collect((array) $t->amenities)->map(fn ($am) => [\App\Support\SiteBuilder::AMENITY_ICONS[$am] ?? null, \App\Models\StayType::AMENITIES[$am] ?? $am])->filter(fn ($x) => $x[0])->unique(0)->values();
        if ($t->pets) { $ics->prepend(['dog', __('Dogs welcome')]); }
      @endphp
      <div class="nr-body nr-cot">
        @php $rmPrice = $ok ? \App\Models\Booking::money((int) $hit['quote']['total']) . ' ' . ($rmNights === 1 ? __('for 1 night') : __('for :v1 nights', ['v1' => $rmNights])) : $t->priceText(true); @endphp
        {{-- Guests and size beside the name (the price goes under it when there's a size); guests and price when there isn't. --}}
        <div class="nr-titlerow"><h3><a href="{{ $view }}">{{ $t->name }}</a></h3><span class="nr-cap">{{ __('1–:v1 guests', ['v1' => $t->sleeps]) }} <i>|</i> {{ $t->size_m2 ? $t->size_m2 . ' m²' : $rmPrice }}</span></div>
        @if ($t->size_m2)<p class="nr-from">{{ $rmPrice }}</p>@endif
        @if (isset($rmRev[$t->id]))<a class="nr-rev" href="{{ $view }}#reviews">{!! \App\Models\StayReview::stars($rmRev[$t->id]['avg'], 14) !!} <b>{{ $rmRev[$t->id]['avg'] }}</b> <span>({{ $rmRev[$t->id]['n'] }})</span></a>@endif
        @if ($t->description)<p>{{ \Illuminate\Support\Str::limit(strip_tags((string) $t->description), 150) }}</p>@endif
        @if (isset($rmStarts[$t->id]))
          @php $stN = $rmStarts[$t->id]['n']; $deal = $rmDealOf[$t->id] ?? null; @endphp
          <div class="nr-starts"><span class="nr-note">{{ $rmFlex ? __('Free nearby, :v1 nights:', ['v1' => $stN]) : __('Arrive on (:v1 nights):', ['v1' => $stN]) }}</span>
            @foreach ($rmStarts[$t->id]['days'] as $sd => $sp)
              @php $sdt = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $sd, 'UTC'); $sp2 = $deal && $deal->kind === 'percent' && $rmEng->lateDeal($t, $sdt, $stN) ? (int) round($sp * (1 - $deal->value / 100)) : $sp; @endphp
              <a class="nr-chip" href="{{ $rmPage }}?{{ http_build_query(['type' => $t->id, 'arrival' => $sd, 'nights' => $stN, 'adults' => $rmAdults, 'children' => $rmKids]) }}">{{ $sdt->translatedFormat('D j M') }} <b>@if ($sp2 < $sp)<s>{{ preg_replace('/\.00$/', '', \App\Models\Booking::money($sp)) }}</s> @endif{{ preg_replace('/\.00$/', '', \App\Models\Booking::money($sp2)) }}</b></a>
            @endforeach
          </div>
        @elseif (($rmMonth || $rmDeals) && ! isset($rmStarts[$t->id]))
          <p class="nr-note">{{ __('No free dates for this.') }}</p>
        @endif
        @if ($rmArr && ! $ok && ! isset($rmStarts[$t->id]))
          @php $alts = $t->sleeps >= $rmAdults + $rmKids ? array_slice(app(\App\Services\StayEngine::class)->options($t, $rmArr, $rmAdults, $rmKids)['options'] ?? [], 0, 3, true) : []; @endphp
          @if ($alts)
            <div class="nr-alts"><span class="nr-note">{{ __('From :v1 you can book:', ['v1' => $rmArr->translatedFormat('D j M')]) }}</span>
              @foreach ($alts as $o)<a class="btn line" href="{{ $rmPage }}?{{ http_build_query(array_merge($q, ['nights' => $o['nights']])) }}">{{ $o['break'] ?: ($o['nights'] === 1 ? __('1 night') : __(':v1 nights', ['v1' => $o['nights']])) }} · {{ preg_replace('/\.00$/', '', \App\Models\Booking::money((int) $o['total'])) }}</a>@endforeach
            </div>
          @else
            <p class="nr-note">{{ $hit && ! empty($hit['quote']['problem']) ? $hit['quote']['problem'] : ($t->sleeps < $rmAdults + $rmKids ? __('Sleeps up to :v1', ['v1' => $t->sleeps]) : __('Not free for these nights.')) }}</p>
          @endif
        @endif
        @if ($ics->isNotEmpty())<span class="nr-ics nr-icrow">@foreach ($ics->take(5) as [$ik, $il])<span title="{{ __($il) }}" aria-label="{{ __($il) }}">{!! \App\Support\SiteBuilder::icon($ik, 26) !!}</span>@endforeach</span>@endif
        <div class="nr-line">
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
            <span class="nr-price"><b>{{ $t->priceText() }}</b></span>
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
.nr-pic { display: block; overflow: hidden; position: relative; }
.nr-flag { position: absolute; left: 12px; right: 12px; bottom: 12px; z-index: 2; background: #c8102e; color: #fff; font-size: 12.5px; font-weight: 600; line-height: 1.3; text-transform: uppercase; letter-spacing: .02em; text-align: center; padding: 8px 12px; border-radius: 6px; }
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

.nr-grid-cot { gap: 44px 22px; grid-template-columns: repeat(3, minmax(0, 1fr)); }
/* Three across: guests and size go under the name, and three facility icons leave room for Check availability. */
.nr-grid-cot .nr-titlerow { display: block; }
.nr-grid-cot .nr-titlerow h3 { font-size: 22px; }
.nr-grid-cot .nr-cap { display: block; margin-top: 4px; }
@media (max-width: 980px) { .nr-grid-cot { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 620px) { .nr-grid-cot { grid-template-columns: 1fr; } }
.nr-grid-cot .nr-card { background: #fff; border-radius: 0; }
.nr-grid-cot .nr-card img { aspect-ratio: 3 / 2; }
.nr-cot { padding: 22px 20px 20px; gap: 12px; }
.nr-titlerow { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.nr-titlerow h3 { font-size: 25px; }
.nr-cap { font-size: 14px; color: var(--ink); white-space: nowrap; }
.nr-cap i { font-style: normal; margin: 0 5px; opacity: .6; }
.nr-cot > p { font-size: 15.5px; }
.nr-icrow { margin-top: auto; padding-top: 6px; flex-wrap: wrap; overflow: visible; }
.nr-icrow + .nr-line { margin-top: 14px; }
.nr-line { margin-top: auto; padding-top: 16px; border-top: 1px solid var(--line); display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.nr-from { margin: -2px 0 6px; font-size: 14px; font-weight: 600; color: var(--accent); }
.nr-ics { display: flex; gap: 12px; color: var(--ink); min-width: 0; overflow: hidden; }
.nr-ics .ico { stroke-width: 1.25; display: block; width: 26px; height: 26px; }
.nr-go { flex: none; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; text-decoration: none; white-space: nowrap; display: inline-flex; align-items: center; }
.nr-go span { font-size: 16px; margin-left: 5px; transition: transform .2s; }
.nr-go:hover span { transform: translateX(3px); }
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

@unless ($rmLimit)
<section class="nr-seen" data-seen hidden><h3>{{ __('Recently viewed') }}</h3><div class="nr-seen-row" data-seenrow></div></section>
@endunless
@once
<style>
.nr-card { position: relative; }
.nr-fav { position: absolute; top: 12px; right: 12px; z-index: 2; width: 40px; height: 40px; border-radius: 50%; border: 0; background: rgba(255,255,255,.92); display: grid; place-items: center; cursor: pointer; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
.nr-fav svg { fill: none; stroke: #222; stroke-width: 1.8; transition: transform .15s; }
.nr-fav[aria-pressed="true"] svg { fill: #c8402e; stroke: #c8402e; }
.nr-fav:active svg { transform: scale(.85); }
.nr-badge { position: absolute; top: 14px; left: 14px; z-index: 2; background: var(--accent); color: #fff; font-size: 12px; font-weight: 600; padding: 5px 10px; }
.nr-rev { display: inline-flex; align-items: center; gap: 5px; color: #c48a12; text-decoration: none; font-size: 13.5px; margin: 2px 0 6px; }
.nr-rev b { color: var(--ink); font-weight: 600; } .nr-rev span { color: var(--muted); }
.stars { display: inline-flex; gap: 1px; color: #e0a526; vertical-align: -2px; }
.bookbar label.nr-flex { order: 2; grid-column: 1 / -1; flex-direction: row; align-items: center; gap: 10px; margin-top: -6px; font-size: 14px; text-transform: none; letter-spacing: 0; color: var(--ink); cursor: pointer; width: max-content; }
.bookbar .nr-flex input { appearance: none; -webkit-appearance: none; width: 18px; height: 18px; margin: 0; padding: 0; border: 1px solid var(--ink); border-radius: 3px; background: var(--bg, #fff); display: grid; place-items: center; cursor: pointer; flex: none; }
.bookbar .nr-flex input:checked { background: var(--accent); border-color: var(--accent); }
.bookbar .nr-flex input:checked::after { content: ""; width: 5px; height: 9px; border: solid #fff; border-width: 0 2px 2px 0; transform: translateY(-1px) rotate(45deg); }
.bookbar .nr-flex input:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.nr-find { position: relative; margin-left: 10px; }
.nr-find summary { list-style: none; cursor: pointer; border: 1px solid var(--line, #ddd); border-radius: 999px; padding: 8px 16px; font-size: 13.5px; }
.nr-find summary::-webkit-details-marker { display: none; }
.nr-find[open] summary { background: var(--accent); color: #fff; border-color: var(--accent); }
.nr-find form { position: absolute; z-index: 20; top: calc(100% + 10px); left: 0; background: var(--bg, #fff); box-shadow: 0 18px 44px rgba(0,0,0,.14); border-top: 3px solid var(--accent); padding: 22px 24px 24px; display: grid; grid-template-columns: 1.5fr 1fr 1fr auto; gap: 22px; align-items: end; width: 620px; }
.nr-find label { display: flex; flex-direction: column; gap: 2px; font-size: 11.5px; color: var(--muted); text-transform: uppercase; letter-spacing: .08em; }
.nr-find select { border: 0; border-bottom: 1px solid var(--ink); border-radius: 0; background: transparent; font: inherit; font-size: 15px; letter-spacing: 0; text-transform: none; color: var(--ink); padding: 8px 0; width: 100%; cursor: pointer; }
.nr-find select:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.nr-find .btn { padding: 13px 22px; white-space: nowrap; }
.nr-dealslink { margin-left: 10px; font-size: 13.5px; color: var(--accent); }
.nr-intro { margin: 6px 0 22px; }
.nr-kick { font-size: 12px; letter-spacing: .14em; text-transform: uppercase; color: var(--accent); font-weight: 600; }
.nr-intro h2 { margin: 4px 0 6px; font-size: clamp(26px, 3vw, 36px); }
.nr-intro p { color: var(--muted); max-width: 720px; line-height: 1.7; margin: 0 0 10px; }
.nr-starts { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin: 6px 0 12px; }
.nr-starts .nr-note { flex-basis: 100%; margin: 0; }
.nr-chip { display: inline-flex; gap: 6px; align-items: baseline; border: 1px solid var(--line, #ddd); padding: 6px 10px; font-size: 13px; text-decoration: none; color: var(--ink); background: var(--bg, #fff); }
.nr-chip b { color: var(--accent); font-weight: 600; } .nr-chip s { color: var(--muted); font-weight: 400; }
.nr-chip:hover { border-color: var(--accent); }
.nr-seen { margin: 40px 0 10px; } .nr-seen h3 { font-size: 20px; margin: 0 0 14px; }
.nr-seen-row { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 14px; }
.nr-seen-row a { text-decoration: none; color: var(--ink); font-size: 14px; } .nr-seen-row img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block; margin-bottom: 6px; background: var(--surface); }
@media (max-width: 700px) { .nr-find form { width: calc(100vw - 40px); grid-template-columns: 1fr 1fr; } .nr-find .btn { grid-column: 1 / -1; } .bookbar label.nr-flex { width: auto; } }
.nr-views { display: inline-flex; border: 1px solid var(--line, #ddd); border-radius: 999px; overflow: hidden; margin-left: 10px; vertical-align: middle; }
.nr-views button { display: inline-flex; align-items: center; gap: 6px; border: 0; background: transparent; color: var(--ink); font: inherit; font-size: 13.5px; padding: 8px 16px; cursor: pointer; }
.nr-views button + button { border-left: 1px solid var(--line, #ddd); }
.nr-views button.on { background: var(--accent); color: #fff; }
.nr-views svg { width: 16px; height: 16px; }
.nr-map { margin: 0 0 30px; }
.nr-mapbox { height: min(72vh, 680px); border-radius: min(var(--r, 0px), 14px); overflow: hidden; background: #e8ebe6; z-index: 0; }
.nr-mapnote { font-size: 13.5px; color: var(--muted); margin: 10px 0 0; }
.nr-map .px-pop { display: block; width: 210px; color: #222; text-decoration: none; font-family: inherit; }
.nr-map .px-pop img { width: 100%; height: 120px; object-fit: cover; border-radius: 8px; display: block; margin-bottom: 6px; }
.nr-map .px-pop b { display: block; font-size: 14.5px; } .nr-map .px-pop span { font-size: 12.5px; color: #666; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var btns = document.querySelectorAll('[data-nrshow]'), wrap = document.querySelector('[data-nrmap]'); if (!btns.length || !wrap) { return; }
  var grid = wrap.nextElementSibling, map = null, loading = false;
  var load = function (cb) {
    if (window.BSMap) { return cb(); } if (loading) { return; } loading = true;
    var js = document.createElement('script'); js.src = @json(asset('assets/bsmap.js') . '?v=' . @filemtime(public_path('assets/bsmap.js'))); js.onload = cb; document.head.appendChild(js);
  };
  var draw = function () {
    if (map) { return; } map = true;
    var cards = [].slice.call(grid.querySelectorAll('[data-geo]'));
    var pins = cards.map(function (c) { var g = JSON.parse(c.dataset.geo); return { lat: g.lat, lng: g.lng, name: g.name, url: g.href, pic: g.pic, price: (g.where ? g.where + ' · ' : '') + g.price + (g.off ? ' · ' + @json(__('not free on your dates')) : '') }; });
    BSMap(wrap.querySelector('[data-nrmapbox]'), pins, { zoom: 12 });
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
