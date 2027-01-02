{{--
  Cottage: one place to stay. Three photos across the top; on the left the name, what it is, the words, facilities in
  groups with icons, house rules, what's nearby and a two-month calendar; on the right, staying in view, the guest's
  reservation (arrival from the calendar, then how long), extras to tick, the price as it adds up and Book now, with the
  seasonal prices and the things worth knowing underneath. Book now opens the site's own booking step with all of it.
--}}
@php
  $cvT = $rvType;
  $cvPics = array_values($rvPics);
  $cvMoney = fn ($p) => preg_replace('/\.00$/', '', \App\Models\Booking::money((int) $p));
  $cvFac = collect(\App\Models\StayType::FACILITY_GROUPS)->map(fn ($list) => array_intersect_key($list, array_flip((array) $cvT->amenities)))->filter();
  $cvExtras = $r->stayExtras()->where('active', true)->orderBy('id')->take(12)->get()->filter(fn ($x) => $x->fits($cvT))->values();
  $cvRevs = $cvT->reviews()->limit(40)->get();
  $cvAvg = $cvRevs->count() ? round($cvRevs->avg('rating'), 1) : null;
  $cvDemo = ! empty($demo) || \App\Support\DemoReset::has($r);
  $cvRates = $cvT->rates()->where('date_to', '>=', $r->wallNow()->toDateString())->take(6)->get();
  $cvRules = trim((string) $cvT->house_rules);
  $cvNear = array_values(array_filter((array) $cvT->nearby));
  $cvKind = ['room' => 'Room', 'apartment' => 'Apartment', 'cottage' => 'Cottage', 'house' => 'House', 'lodge' => 'Lodge', 'caravan' => 'Caravan', 'pod' => 'Pod or cabin', 'tent' => 'Glamping tent', 'pitch' => 'Pitch', 'dorm' => 'Bunkhouse'][$cvT->kind] ?? ucfirst((string) $cvT->kind);
@endphp
<div class="cv">
  @if ($cvPics)
    <div class="cv-gal" data-cvgal>
      @if ($cvBanner = $cvT->bannerText($r->wallNow()))<p class="cv-flag">{{ $cvBanner }}</p>@endif
      <div class="cv-pics cv-n{{ min(count($cvPics), 4) }}" data-cvstrip>@foreach ($cvPics as $i => $p)<button type="button" class="cv-pic" data-cvopen="{{ $i }}" aria-label="{{ __('Photo :v1 of :v2', ['v1' => $i + 1, 'v2' => count($cvPics)]) }}"><img src="{{ \App\Support\SiteBuilder::photoUrl($p) }}" alt="{{ $i ? '' : $cvT->name }}" @if ($i > 2) loading="lazy" @endif></button>@endforeach</div>
      @if (count($cvPics) > 3)
        <button type="button" class="cv-arr cv-prev" data-cvstep="-1" aria-label="{{ __('Previous photos') }}">‹</button>
        <button type="button" class="cv-arr cv-next" data-cvstep="1" aria-label="{{ __('More photos') }}">›</button>
      @endif
      @if (count($cvPics) > 1)<button type="button" class="cv-all" data-cvopen="0">{{ __('Show all :v1 photos', ['v1' => count($cvPics)]) }}</button>@endif
    </div>
    <div class="cv-lb" data-cvlb hidden role="dialog" aria-modal="true" aria-label="{{ __('Photos of :v1', ['v1' => $cvT->name]) }}">
      <button type="button" class="cv-lb-x" data-cvlbx aria-label="{{ __('Close') }}">×</button>
      <button type="button" class="cv-lb-arr cv-lb-prev" data-cvlbstep="-1" aria-label="{{ __('Previous photo') }}">‹</button>
      <img data-cvlbimg alt="">
      <button type="button" class="cv-lb-arr cv-lb-next" data-cvlbstep="1" aria-label="{{ __('Next photo') }}">›</button>
      <p class="cv-lb-n" data-cvlbn></p>
      <script type="application/json" data-cvlbsrc>{!! json_encode(array_map(fn ($p) => \App\Support\SiteBuilder::photoUrl($p), $cvPics)) !!}</script>
    </div>
  @endif
  <div class="wrap cv-cols">
    <div class="cv-main">
      @if (empty($singleT))<a class="rv-back" href="{{ $rvBack }}">‹ {{ __('All places to stay') }}</a>@endif
      <div class="cv-titlerow"><h1>{{ $cvT->name }}</h1><button type="button" class="nr-fav cv-fav" data-fav="{{ $cvT->id }}" aria-pressed="false" aria-label="{{ __('Save :v1 to your shortlist', ['v1' => $cvT->name]) }}"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2z"/></svg></button></div>
      <span hidden data-seenme="{{ json_encode(['id' => $cvT->id, 'name' => $cvT->name, 'url' => url()->current() . '?view=' . $cvT->id, 'pic' => ($cvPics[0] ?? null) ? \App\Support\SiteBuilder::photoUrl($cvPics[0]) : '', 'where' => $cvT->placeText()]) }}"></span>
      @if ($cvAvg)<a class="nr-rev cv-rev" href="#reviews">{!! \App\Models\StayReview::stars($cvAvg, 16) !!} <b>{{ $cvAvg }}</b> <span>{{ trans_choice('(:n review)|(:n reviews)', $cvRevs->count(), ['n' => $cvRevs->count()]) }}</span></a>@endif
      <p class="cv-meta">{{ __($cvKind) }} <i>|</i> {{ __('1–:v1 guests', ['v1' => $cvT->sleeps]) }} @if ($cvT->size_m2)<i>|</i> {{ $cvT->size_m2 }} m² @endif @if ($cvT->bedrooms) <i>|</i> {{ $cvT->bedrooms }} {{ (int) $cvT->bedrooms === 1 ? __('bedroom') : __('bedrooms') }}@endif @if ($cvT->bathrooms)<i>|</i> {{ $cvT->bathrooms }} {{ (int) $cvT->bathrooms === 1 ? __('bathroom') : __('bathrooms') }}@endif @if ($cvT->pets)<i>|</i> {{ __('Dogs welcome') }}@endif</p>
      @if ($cvT->description)<div class="cv-text">{!! collect(preg_split("/\n\s*\n/", trim((string) $cvT->description)))->filter()->map(fn ($x) => '<p>' . nl2br(e(trim($x))) . '</p>')->implode('') !!}</div>@endif
      @if ($cvT->highlights)<ul class="rv-hl">@foreach ((array) $cvT->highlights as $h)<li>{{ $h }}</li>@endforeach</ul>@endif

      @if ($cvFac->isNotEmpty())
        <h2>{{ __('Facilities') }}</h2>
        <div class="cv-fac">
          @foreach ($cvFac as $g => $list)
            <div><h4>{{ __($g) }}</h4><ul>@foreach ($list as $k => $label)<li>{!! \App\Support\SiteBuilder::icon(\App\Support\SiteBuilder::AMENITY_ICONS[$k] ?? 'star', 20) !!}{{ __($label) }}</li>@endforeach @if ($g === 'Inside' && $cvT->beds)<li>{!! \App\Support\SiteBuilder::icon('bed', 20) !!}{{ $cvT->beds }}</li>@endif</ul></div>
          @endforeach
        </div>
      @endif

      @foreach ((array) $cvT->sections as $sec)
        @if (($sec['heading'] ?? '') !== '' || ($sec['body'] ?? '') !== '')<h2>{{ $sec['heading'] ?? '' }}</h2><div class="cv-text"><p>{!! nl2br(e($sec['body'] ?? '')) !!}</p></div>@endif
      @endforeach

      @if ($cvRules !== '')
        <h2>{{ __('House rules') }}</h2>
        <ol class="cv-rules">@foreach (array_filter(array_map('trim', preg_split('/\R/', $cvRules))) as $line)<li>{{ $line }}</li>@endforeach</ol>
      @endif
      @if ($cvNear)
        <h2>{{ __('Nearby') }}</h2>
        <ul class="cv-near">@foreach ($cvNear as $n)<li>{{ is_array($n) ? trim(($n['name'] ?? '') . (! empty($n['distance']) ? ' · ' . $n['distance'] : '')) : $n }}</li>@endforeach</ul>
      @endif

      <h2 id="dates">{{ __('Availability') }}</h2>
      <p class="cv-small">{{ __('Days you can arrive on show the price a night. Pick one to choose how long to stay.') }}</p>
      <div class="cv-cal" data-cvcal><p class="cv-small">{{ __('Loading the calendar…') }}</p></div>
      <div class="cv-pick" data-cvpick hidden><span data-cvpicktext></span><a class="btn" data-cvpickgo href="#">{{ __('Book now') }}</a></div>
      @if ($cvT->lat && $cvT->lng)
        <h2 id="where">{{ __('Where it is') }}</h2>
        @if ($cvT->placeText() !== '')<p class="cv-small">{{ $cvT->placeText() }} · <a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($cvT->lat . ',' . $cvT->lng) }}" target="_blank" rel="noopener">{{ __('Open in Google Maps') }}</a></p>@endif
        <div class="cv-map" data-cvmap data-lat="{{ $cvT->lat }}" data-lng="{{ $cvT->lng }}" style="--brand: var(--accent)" role="img" aria-label="{{ __('Map showing where :v1 is', ['v1' => $cvT->name]) }}"></div>
        <p class="cv-small">{{ __('The exact address is in your booking confirmation.') }}</p>
        <script src="{{ asset('assets/bsmap.js') }}?v={{ @filemtime(public_path('assets/bsmap.js')) }}" defer></script>
        <script>addEventListener('load', function () { var el = document.querySelector('[data-cvmap]'); if (el && window.BSMap) { BSMap(el, [{ lat: +el.dataset.lat, lng: +el.dataset.lng }], { zoom: 12 }); } });</script>
      @endif
      @if ($cvRevs->isNotEmpty())
        <h2 id="reviews">{{ __('Guest reviews') }}</h2>
        <div class="cv-revhead"><b>{{ $cvAvg }}</b>{!! \App\Models\StayReview::stars($cvAvg, 20) !!}<span>{{ trans_choice(':n review|:n reviews', $cvRevs->count(), ['n' => $cvRevs->count()]) }}</span></div>
        @if ($cvDemo)<p class="cv-small">{{ __('Example reviews for this demo. On a real site, guests are asked by email after their stay and their reviews show here.') }}</p>@endif
        <div class="cv-revs">
          @foreach ($cvRevs as $rv)
            @if ($loop->index === 4)</div><details class="cv-more"><summary>{{ __('Show all :v1 reviews', ['v1' => $cvRevs->count()]) }}</summary><div class="cv-revs">@endif
            <article class="cv-revi">
              <div class="cv-revtop">{!! \App\Models\StayReview::stars($rv->rating, 14) !!}<span>{{ $rv->stayed_on ? __('Stayed :v1', ['v1' => $rv->stayed_on->translatedFormat('F Y')]) : '' }}</span></div>
              @if ($rv->title)<h4>{{ $rv->title }}</h4>@endif
              <p>{{ $rv->body }}</p>
              <p class="cv-who">{{ $rv->name }}@if ($rv->town), {{ $rv->town }}@endif</p>
              @if ($rv->reply)<div class="cv-reply"><b>{{ __('Reply from :v1', ['v1' => $r->name]) }}</b><p>{{ $rv->reply }}</p></div>@endif
            </article>
          @endforeach
        </div>@if ($cvRevs->count() > 4)</details>@endif
      @endif
      <section class="nr-seen" data-seen hidden><h3>{{ __('Recently viewed') }}</h3><div class="nr-seen-row" data-seenrow></div></section>
    </div>

    <aside class="cv-side" data-cvbook data-arrival="{{ preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request('arrival')) ? request('arrival') : '' }}" data-nights="{{ (int) request('nights') }}" data-cal="{{ $bsUrl(route('public.stay.calendar', $r)) }}" data-opts="{{ $bsUrl(route('public.stay.options', $r)) }}" data-type="{{ $cvT->id }}" data-month="{{ $rvToday }}" data-go="{{ $rvBack }}">
      <div class="cv-box">
        <h3>{{ __('Your reservation') }}</h3>
        <div class="cv-f"><span>{!! \App\Support\SiteBuilder::icon('key', 14) !!} {{ __('Check-in') }}</span><b data-cvin>{{ __('Choose on the calendar') }}</b></div>
        <label class="cv-f"><span>{!! \App\Support\SiteBuilder::icon('key', 14) !!} {{ __('Check-out') }}</span><select data-cvout disabled><option value="">{{ __('Choose your arrival first') }}</option></select></label>
        <div class="cv-guests">
          <label class="cv-f"><span>{{ __('Adults') }}</span><select data-cvad>@for ($n = 1; $n <= max(1, min(10, $cvT->sleeps)); $n++)<option value="{{ $n }}" @selected($n === min($rvAdults, $cvT->sleeps))>{{ $n }}</option>@endfor</select></label>
          <label class="cv-f"><span>{{ __('Children') }}</span><select data-cvkd>@for ($n = 0; $n <= max(0, min(8, $cvT->sleeps - 1)); $n++)<option value="{{ $n }}" @selected($n === $rvKids)>{{ $n }}</option>@endfor</select></label>
        </div>
        @if ($cvExtras->isNotEmpty())
          <h3 class="cv-h3">{{ __('Extras') }}</h3>
          <div class="cv-extras">
            @foreach ($cvExtras as $x)
              <label><input type="checkbox" value="{{ $x->id }}" data-per="{{ $x->per }}" data-price="{{ (int) $x->price_pence }}"><span>{{ $x->name }}</span><i></i><em>{{ $x->price_pence ? $cvMoney($x->price_pence) : __('free') }}</em></label>
            @endforeach
          </div>
        @endif
        <div class="cv-price"><span>{{ __('Your price') }}</span><b data-cvprice>{{ $cvT->priceText(true) }}</b></div>
        <a class="btn cv-book" data-cvgo href="#dates">{{ __('Choose your dates') }}</a>
      </div>
      @if ($cvRates->isNotEmpty() || $cvT->price_pence)
        <div class="cv-box">
          <h3>{{ __('Seasonal prices') }}</h3>
          @foreach ($cvRates as $rt)
            <div class="cv-rate"><span>{{ \Carbon\Carbon::parse($rt->date_from)->translatedFormat('D j M Y') }} – {{ \Carbon\Carbon::parse($rt->date_to)->translatedFormat('D j M Y') }}@if ($rt->name) · {{ $rt->name }}@endif</span><b>{{ __(':v1 a night', ['v1' => $cvMoney($rt->price_pence)]) }}@if ($rt->week_pence) · {{ __(':v1 a week', ['v1' => $cvMoney($rt->week_pence)]) }}@endif</b></div>
          @endforeach
          <div class="cv-rate"><span>{{ $cvRates->isNotEmpty() ? __('Other dates') : __('Through the year') }}</span><b>{{ __(':v1 a night', ['v1' => $cvMoney($cvT->price_pence)]) }}@if ($cvT->weekend_pence && $cvT->weekend_pence != $cvT->price_pence) · {{ __('Fri and Sat :v1', ['v1' => $cvMoney($cvT->weekend_pence)]) }}@endif</b></div>
        </div>
      @endif
      <div class="cv-box">
        <h3>{{ __('Good to know') }}</h3>
        <ul class="cv-know">
          @if ($cvT->check_in || $r->setting('stay_check_in'))<li>{{ __('Check-in from :v1', ['v1' => $cvT->check_in ?: $r->setting('stay_check_in')]) }}</li>@endif
          @if ($cvT->check_out || $r->setting('stay_check_out'))<li>{{ __('Check-out by :v1', ['v1' => $cvT->check_out ?: $r->setting('stay_check_out')]) }}</li>@endif
          @if ($cvT->min_nights > 1)<li>{{ __('Stays of :v1 nights or more', ['v1' => $cvT->min_nights]) }}</li>@endif
          <li>{{ $cvT->pets ? __('Dogs welcome') : __('Sorry, no dogs') }}</li>
          @if ($cvT->damage_pence)<li>{{ __('Refundable damage deposit :v1', ['v1' => $cvMoney($cvT->damage_pence)]) }}</li>@endif
          @if ($cvT->beds)<li>{{ __('Beds: :v1', ['v1' => $cvT->beds]) }}</li>@endif
        </ul>
      </div>
    </aside>
  </div>
</div>
<div class="cv-mbar"><span><b>{{ $cvT->priceText() }}</b>@if ($cvAvg) · ★ {{ $cvAvg }}@endif</span><a class="btn" href="#dates">{{ __('Check dates') }}</a></div>
<style>
.cv-titlerow { display: flex; align-items: center; gap: 14px; } .cv-titlerow h1 { margin-right: auto; }
.cv-fav { position: static; flex: none; border: 1px solid var(--line, #ddd); box-shadow: none; }
.cv-rev { margin: 0 0 12px; }
.cv-revhead { display: flex; align-items: center; gap: 12px; margin: 6px 0 12px; } .cv-revhead > b { font-size: 34px; font-weight: 500; } .cv-revhead span { color: var(--muted); }
.cv-revs { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; max-width: 760px; }
.cv-revi { background: var(--surface); padding: 18px 20px; }
.cv-revtop { display: flex; justify-content: space-between; align-items: center; font-size: 12.5px; color: var(--muted); }
.cv-revi h4 { margin: 8px 0 4px; font-size: 16px; } .cv-revi p { margin: 0 0 8px; line-height: 1.65; font-size: 14.5px; }
.cv-who { color: var(--muted); font-size: 13px !important; margin: 0 !important; }
.cv-reply { border-left: 3px solid var(--accent); padding: 4px 0 2px 12px; margin-top: 10px; font-size: 13.5px; } .cv-reply p { margin: 2px 0 0 !important; }
.cv-more { margin-top: 14px; max-width: 760px; } .cv-more summary { cursor: pointer; color: var(--accent); margin-bottom: 14px; }
.cv-mbar { display: none; }
@media (max-width: 960px) { .cv-mbar { display: flex; position: fixed; left: 0; right: 0; bottom: 0; z-index: 50; background: var(--bg, #fff); box-shadow: 0 -6px 20px rgba(0,0,0,.12); padding: 10px 16px; justify-content: space-between; align-items: center; gap: 12px; font-size: 14px; } .cv-mbar b { font-size: 17px; } .cv { padding-bottom: 70px; } .cv-revs { grid-template-columns: 1fr; } }
.t-cottage main > section:has(.cv) { padding-top: 0; }
.t-cottage main > section:has(.cv) > .wrap { width: 100%; max-width: none; }
.cv-gal { position: relative; }
.cv-flag { position: absolute; left: 50%; bottom: 18px; transform: translateX(-50%); z-index: 3; margin: 0; width: min(92%, 760px); background: #c8102e; color: #fff; font-size: 14px; font-weight: 600; line-height: 1.35; text-transform: uppercase; letter-spacing: .02em; text-align: center; padding: 10px 16px; border-radius: 6px; pointer-events: none; }
.cv-pics { display: flex; gap: 4px; height: min(56vh, 520px); overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; scroll-behavior: smooth; }
.cv-pics::-webkit-scrollbar { display: none; }
.cv-pic { flex: 0 0 auto; height: 100%; padding: 0; border: 0; background: #ddd; cursor: zoom-in; scroll-snap-align: start; }
.cv-pic:nth-child(3n+1) { width: 40.5%; } .cv-pic:nth-child(3n+2) { width: 22.5%; } .cv-pic:nth-child(3n) { width: 36.4%; }
.cv-pics.cv-n1 .cv-pic { width: 100%; } .cv-pics.cv-n2 .cv-pic:nth-child(1) { width: 58%; } .cv-pics.cv-n2 .cv-pic:nth-child(2) { width: calc(42% - 4px); }
.cv-pic img { width: 100%; height: 100%; object-fit: cover; display: block; transition: opacity .2s; }
.cv-pic:hover img { opacity: .92; }
.cv-arr { position: absolute; top: 50%; transform: translateY(-50%); width: 46px; height: 46px; border-radius: 50%; border: 0; background: #fff; color: #222; font-size: 26px; line-height: 1; cursor: pointer; box-shadow: 0 2px 10px rgba(0,0,0,.18); }
.cv-prev { left: 18px; } .cv-next { right: 18px; }
.cv-arr[disabled] { opacity: 0; pointer-events: none; }
.cv-all { position: absolute; left: 18px; bottom: 18px; background: #fff; color: #222; border: 0; padding: 10px 16px; font: inherit; font-size: 13px; letter-spacing: .04em; cursor: pointer; box-shadow: 0 2px 10px rgba(0,0,0,.18); }
.cv-lb { position: fixed; inset: 0; z-index: 9999; background: rgba(10,12,10,.94); display: flex; align-items: center; justify-content: center; }
.cv-lb[hidden] { display: none; }
.cv-lb img { max-width: calc(100vw - 160px); max-height: calc(100vh - 110px); object-fit: contain; display: block; }
.cv-lb-x { position: absolute; top: 14px; right: 18px; background: none; border: 0; color: #fff; font-size: 40px; line-height: 1; cursor: pointer; }
.cv-lb-arr { position: absolute; top: 50%; transform: translateY(-50%); background: rgba(255,255,255,.12); border: 0; color: #fff; width: 54px; height: 54px; border-radius: 50%; font-size: 32px; cursor: pointer; }
.cv-lb-arr:hover { background: rgba(255,255,255,.24); }
.cv-lb-prev { left: 22px; } .cv-lb-next { right: 22px; }
.cv-lb-n { position: absolute; bottom: 14px; left: 0; right: 0; text-align: center; color: #fff; font-size: 14px; margin: 0; opacity: .8; }
@media (max-width: 700px) { .cv-lb img { max-width: 100vw; } .cv-lb-arr { width: 42px; height: 42px; font-size: 26px; } .cv-lb-prev { left: 6px; } .cv-lb-next { right: 6px; } }
.cv-cols { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 60px; align-items: start; }
.cv-main { padding-top: 40px; }
.cv-main h1 { font-size: clamp(32px, 3.6vw, 46px); margin: 10px 0 8px; }
.cv-meta { font-size: 14.5px; color: var(--ink); margin: 0 0 22px; }
.cv-meta i { font-style: normal; margin: 0 8px; opacity: .5; }
.cv-text p { color: var(--muted); line-height: 1.75; }
.cv-main h2 { font-size: 26px; margin: 46px 0 18px; }
.cv-fac { display: grid; grid-template-columns: 1fr 1fr; gap: 26px 40px; }
.cv-fac h4 { margin: 0 0 12px; font-size: 13px; text-transform: uppercase; letter-spacing: .08em; font-weight: 600; }
.cv-fac ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 9px; }
.cv-fac li { display: flex; align-items: center; gap: 12px; font-size: 14.5px; color: var(--muted); }
.cv-fac .ico { color: var(--ink); flex: none; stroke-width: 1.3; }
.cv-rules, .cv-near { color: var(--muted); line-height: 1.9; font-size: 14.5px; padding-left: 20px; }
.cv-small { color: var(--muted); font-size: 14px; }
.cv-map { height: 340px; max-width: 640px; background: var(--surface); margin-top: 6px; }
#where { margin-top: 44px; }
.cv-cal { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; padding: 24px; background: var(--surface); max-width: 640px; }
.cv-cal header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; font-size: 13px; text-transform: uppercase; letter-spacing: .08em; font-weight: 600; }
.cv-cal header button { border: 0; background: none; font-size: 22px; cursor: pointer; color: var(--ink); padding: 0 8px; }
.cv-cal header button:disabled, .cv-cal header button[hidden] { visibility: hidden; }
.cv-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; text-align: center; }
.cv-grid span { font-size: 11px; color: var(--muted); padding-bottom: 6px; }
.cv-grid button { border: 0; background: none; padding: 5px 0 4px; cursor: pointer; font: inherit; color: var(--ink); display: grid; line-height: 1.15; }
.cv-grid button b { font-size: 13.5px; font-weight: 500; }
.cv-grid button small { font-size: 9.5px; color: var(--muted); min-height: 11px; }
.cv-grid button { position: relative; }
.cv-grid button.no { cursor: default; }
.cv-grid button.no b { opacity: .28; }
.cv-grid button:not(.no):hover { background: var(--bg); }
.cv-grid button[data-tip]:hover::after { content: attr(data-tip); position: absolute; bottom: calc(100% + 4px); left: 50%; transform: translateX(-50%); background: var(--ink); color: #fff; font-size: 11.5px; font-weight: 500; line-height: 1.3; white-space: nowrap; padding: 6px 9px; border-radius: 4px; z-index: 20; pointer-events: none; box-shadow: 0 4px 14px rgba(0,0,0,.18); }
.cv-grid button[data-tl]:hover::after { left: 0; transform: none; }
.cv-grid button[data-tr]:hover::after { left: auto; right: 0; transform: none; }
.cv-grid button.on { background: var(--accent); color: var(--on-accent); }
.cv-grid button.on small { color: var(--on-accent); }
.cv-grid button.stay { background: rgba(52, 94, 65, .14); }
.cv-side { position: sticky; top: 90px; display: grid; gap: 16px; margin-top: -60px; z-index: 2; }
.cv-box { background: var(--surface); padding: 26px; }
.cv-box h3 { margin: 0 0 18px; font-size: 20px; }
.cv-h3 { margin-top: 26px !important; }
.cv-f { display: grid; gap: 4px; margin-bottom: 14px; }
.cv-f > span { display: flex; align-items: center; gap: 6px; font-size: 11.5px; text-transform: uppercase; letter-spacing: .08em; color: var(--muted); }
.cv-f b, .cv-f select { font: inherit; font-size: 15px; font-weight: 400; color: var(--ink); border: 0; border-bottom: 1px solid var(--ink); background: transparent; padding: 6px 0; }
.cv-guests { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.cv-extras { display: grid; gap: 9px; }
.cv-extras label { display: grid; grid-template-columns: 18px auto 1fr auto; align-items: center; gap: 8px; font-size: 14px; cursor: pointer; }
.cv-extras input { accent-color: var(--accent); width: 16px; height: 16px; margin: 0; }
.cv-extras i { border-bottom: 1px dotted var(--line); height: 1px; align-self: center; margin-top: 6px; }
.cv-extras em { font-style: normal; font-size: 13.5px; }
.cv-price { display: flex; justify-content: space-between; align-items: baseline; margin: 26px 0 16px; }
.cv-price span { font-weight: 500; font-size: 17px; }
.cv-price b { font-size: 22px; font-weight: 500; }
.cv-book { display: flex; width: 100%; justify-content: center; background: transparent; color: var(--ink); border: 1px solid var(--ink); }
.cv-book.ready { background: var(--accent); color: #fff; border-color: var(--accent); }
.cv-rate { display: grid; gap: 2px; padding: 10px 0; border-bottom: 1px solid var(--line); font-size: 14px; }
.cv-rate:last-child { border-bottom: 0; }
.cv-rate span { color: var(--muted); }
.cv-pick { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; max-width: 640px; margin-top: 14px; padding: 16px 20px; border: 1px solid var(--accent); }
.cv-pick[hidden] { display: none; }
.cv-pick span { font-size: 15px; }
.cv-pick .btn { background: var(--accent); color: #fff; border-color: var(--accent); }
.cv-know { margin: 0; padding-left: 18px; line-height: 1.9; font-size: 14.5px; color: var(--muted); }
@media (max-width: 960px) { .cv-cols { grid-template-columns: 1fr; gap: 30px; } .cv-side { position: static; margin-top: 0; } .cv-pics { height: 300px; } .cv-pic:nth-child(n) { width: 86%; } .cv-pics.cv-n1 .cv-pic { width: 100%; } .cv-arr { display: none; } .cv-pics img { aspect-ratio: 4 / 3; } .cv-pics img:first-child { grid-column: 1 / -1; } .cv-fac, .cv-cal { grid-template-columns: 1fr; } }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var gal = document.querySelector('[data-cvgal]'), lb = document.querySelector('[data-cvlb]'); if (!gal || !lb) { return; }
  var strip = gal.querySelector('[data-cvstrip]'), srcs = JSON.parse(lb.querySelector('[data-cvlbsrc]').textContent || '[]');
  var img = lb.querySelector('[data-cvlbimg]'), num = lb.querySelector('[data-cvlbn]'), at = 0, tx = null, back = null;
  var arrows = function () {
    var p = gal.querySelector('.cv-prev'), n = gal.querySelector('.cv-next'); if (!p) { return; }
    p.disabled = strip.scrollLeft < 8; n.disabled = strip.scrollLeft + strip.clientWidth > strip.scrollWidth - 8;
  };
  strip.addEventListener('scroll', arrows, { passive: true }); arrows();
  gal.querySelectorAll('[data-cvstep]').forEach(function (b) { b.addEventListener('click', function () { strip.scrollBy({ left: +b.dataset.cvstep * strip.clientWidth * 0.62 }); }); });
  var show = function (i) {
    at = (i + srcs.length) % srcs.length; img.src = srcs[at]; num.textContent = (at + 1) + ' / ' + srcs.length;
    [at + 1, at - 1].forEach(function (k) { var pre = new Image(); pre.src = srcs[(k + srcs.length) % srcs.length]; });
  };
  var open = function (i) { back = document.activeElement; show(i); lb.hidden = false; document.documentElement.style.overflow = 'hidden'; lb.querySelector('[data-cvlbx]').focus(); };
  var close = function () { lb.hidden = true; document.documentElement.style.overflow = ''; if (back) { back.focus(); } };
  gal.querySelectorAll('[data-cvopen]').forEach(function (b) { b.addEventListener('click', function () { open(+b.dataset.cvopen); }); });
  lb.querySelectorAll('[data-cvlbstep]').forEach(function (b) { b.addEventListener('click', function (e) { e.stopPropagation(); show(at + +b.dataset.cvlbstep); }); });
  lb.querySelector('[data-cvlbx]').addEventListener('click', close);
  lb.addEventListener('click', function (e) { if (e.target === lb) { close(); } });
  document.addEventListener('keydown', function (e) {
    if (lb.hidden) { return; }
    if (e.key === 'Escape') { close(); } else if (e.key === 'ArrowRight') { show(at + 1); } else if (e.key === 'ArrowLeft') { show(at - 1); }
  });
  lb.addEventListener('touchstart', function (e) { tx = e.touches[0].clientX; }, { passive: true });
  lb.addEventListener('touchend', function (e) { if (tx === null) { return; } var d = e.changedTouches[0].clientX - tx; tx = null; if (Math.abs(d) > 40) { show(at + (d < 0 ? 1 : -1)); } });
});
document.addEventListener('DOMContentLoaded', function () {
  var box = document.querySelector('[data-cvbook]'); if (!box) { return; }
  var LANG = document.documentElement.lang || 'en-GB', month = box.dataset.month, first = month, picked = null, opts = {}, seq = 0, skips = 0;
  var cal = document.querySelector('[data-cvcal]'), inEl = box.querySelector('[data-cvin]'), out = box.querySelector('[data-cvout]'), ad = box.querySelector('[data-cvad]'), kd = box.querySelector('[data-cvkd]');
  var priceEl = box.querySelector('[data-cvprice]'), go = box.querySelector('[data-cvgo]'), fromText = priceEl.textContent;
  var pick = document.querySelector('[data-cvpick]'), pickText = document.querySelector('[data-cvpicktext]'), pickGo = document.querySelector('[data-cvpickgo]'), wantNights = +box.dataset.nights || 0;
  if (box.dataset.arrival && box.dataset.arrival.slice(0, 7) >= month) { month = box.dataset.arrival.slice(0, 7); }
  var sym = (priceEl.textContent.match(/[^\d\s.,a-z–-]+/i) || ['£'])[0];
  function money(p) { return sym + (p / 100).toFixed(2).replace(/\.00$/, ''); }
  function addMonth(m, n) { var y = +m.slice(0, 4), mo = +m.slice(5, 7) - 1 + n; var d = new Date(Date.UTC(y, mo, 1)); return d.getUTCFullYear() + '-' + String(d.getUTCMonth() + 1).padStart(2, '0'); }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  var today = (function () { var t = new Date(); return t.getFullYear() + '-' + String(t.getMonth() + 1).padStart(2, '0') + '-' + String(t.getDate()).padStart(2, '0'); })();
  function monthHtml(m, d, nav) {
    var y = +m.slice(0, 4), mo = +m.slice(5, 7) - 1, firstDow = (new Date(y, mo, 1).getDay() + 6) % 7, len = new Date(y, mo + 1, 0).getDate();
    var h = '<div><header>' + (nav === 'prev' ? '<button type="button" data-m="-1"' + (month <= first ? ' disabled' : '') + ' aria-label="Earlier">‹</button>' : '<button type="button" hidden></button>') + '<span>' + new Date(y, mo, 1).toLocaleDateString(LANG, { month: 'long', year: 'numeric' }) + '</span>' + (nav === 'next' ? '<button type="button" data-m="1" aria-label="Later">›</button>' : '<button type="button" hidden></button>') + '</header><div class="cv-grid">';
    for (var w = 0; w < 7; w++) { h += '<span>' + new Date(2024, 0, 1 + w).toLocaleDateString(LANG, { weekday: 'short' }).slice(0, 2) + '</span>'; }
    for (var i = 0; i < firstDow; i++) { h += '<i></i>'; }
    for (var dd = 1; dd <= len; dd++) {
      var ds = m + '-' + String(dd).padStart(2, '0'), price = (d.days || {})[ds], can = price != null && !(d.arrive && d.arrive[ds] === false);
      var col = (firstDow + dd - 1) % 7, dl = new Date(ds + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'short', day: 'numeric', month: 'short' });
      var tip = can ? dl + ' · ' + 'arrive from ' + price + ' a night' : (ds < today ? dl + ' · in the past' : price != null ? dl + ' · no arrivals this day' : dl + ' · not available');
      h += '<button type="button" data-d="' + ds + '"' + (can ? '' : ' aria-disabled="true" class="no"') + ' data-tip="' + esc(tip) + '" aria-label="' + esc(tip) + '"' + (col === 0 ? ' data-tl' : col === 6 ? ' data-tr' : '') + '><b>' + dd + '</b><small>' + (can ? esc(price) : '') + '</small></button>';
    }
    return h + '</div></div>';
  }
  function mark() {
    var dep = out.value, n = dep && opts[dep] ? opts[dep].nights : 0;
    cal.querySelectorAll('[data-d]').forEach(function (b) {
      var ds = b.dataset.d; b.classList.toggle('on', ds === picked);
      b.classList.toggle('stay', !!(picked && n && ds > picked && ds < dep));
    });
  }
  function load() {
    var n = ++seq; cal.innerHTML = '<p class="cv-small">Loading the calendar…</p>';
    fetch(box.dataset.cal + '?type=' + box.dataset.type + '&month=' + month + '&months=2&adults=' + ad.value + '&children=' + kd.value, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (n !== seq) { return; }
      cal.innerHTML = monthHtml(month, d, 'prev') + monthHtml(addMonth(month, 1), d, 'next');
      if (!cal.querySelector('[data-d]:not(.no)') && skips < 4) { skips++; month = addMonth(month, 2); load(); return; }
      mark();
    }).catch(function () { if (n === seq) { cal.innerHTML = '<p class="cv-small">Couldn’t load the calendar. Please try again.</p>'; } });
  }
  function extrasTotal(nights) {
    var guests = (+ad.value) + (+kd.value), t = 0;
    box.querySelectorAll('.cv-extras input:checked').forEach(function (c) { var p = +c.dataset.price, per = c.dataset.per; t += p * (per === 'night' ? nights : per === 'guest' ? guests : per === 'guest_night' ? guests * nights : 1); });
    return t;
  }
  function price() {
    var dep = out.value, o = dep ? opts[dep] : null;
    if (!o) { pick.hidden = true; priceEl.textContent = fromText; go.textContent = @json(__('Choose your dates')); go.href = '#dates'; go.classList.remove('ready'); mark(); return; }
    priceEl.textContent = money(o.pence + extrasTotal(o.nights));
    var q = 'type=' + box.dataset.type + '&arrival=' + picked + '&nights=' + o.nights + '&adults=' + ad.value + '&children=' + kd.value;
    box.querySelectorAll('.cv-extras input:checked').forEach(function (c) { q += '&x%5B' + c.value + '%5D=1'; });
    go.href = box.dataset.go + '?' + q; go.textContent = @json(__('Book now')); go.classList.add('ready'); mark();
    pick.hidden = false; pickGo.href = go.href;
    pickText.textContent = new Date(picked + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'short', day: 'numeric', month: 'short' }) + ' – ' + new Date(dep + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'short', day: 'numeric', month: 'short' }) + ' · ' + (o.nights === 1 ? '1 night' : o.nights + ' nights') + ' · ' + priceEl.textContent;
  }
  function options(ds) {
    picked = ds; inEl.textContent = new Date(ds + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
    out.disabled = true; out.innerHTML = '<option value="">Finding stays…</option>'; mark();
    fetch(box.dataset.opts + '?type=' + box.dataset.type + '&arrival=' + ds + '&adults=' + ad.value + '&children=' + kd.value, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      opts = d.options || {}; var keys = Object.keys(opts);
      if (!keys.length) { out.innerHTML = '<option value="">' + esc(d.note || 'No stays start on this day') + '</option>'; price(); return; }
      out.innerHTML = keys.map(function (dep) { var x = opts[dep]; return '<option value="' + dep + '">' + new Date(dep + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'short', day: 'numeric', month: 'short' }) + ' · ' + esc(x.break || (x.nights + (x.nights === 1 ? ' night' : ' nights'))) + ' · ' + esc(x.total) + '</option>'; }).join('');
      var want = keys.filter(function (k) { return opts[k].nights === wantNights; })[0]; if (want) { out.value = want; } wantNights = 0;
      out.disabled = false; price();
      if (window.innerWidth < 960) { box.scrollIntoView({ behavior: 'smooth' }); }
    }).catch(function () { out.innerHTML = '<option value="">Couldn’t load the stays</option>'; });
  }
  cal.addEventListener('click', function (e) {
    var m = e.target.closest('[data-m]'); if (m && !m.disabled) { month = addMonth(month, +m.dataset.m); skips = 4; load(); return; }
    var b = e.target.closest('[data-d]'); if (b && !b.classList.contains('no')) { options(b.dataset.d); }
  });
  out.addEventListener('change', price);
  box.querySelectorAll('.cv-extras input').forEach(function (c) { c.addEventListener('change', price); });
  [ad, kd].forEach(function (s) { s.addEventListener('change', function () { load(); if (picked) { options(picked); } }); });
  load();
  if (box.dataset.arrival) { options(box.dataset.arrival); }
});
</script>
