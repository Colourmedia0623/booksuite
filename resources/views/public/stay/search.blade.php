@extends('layouts.bare')
@section('title', 'Stay with us · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
@php
  $m = fn ($p) => \App\Models\Booking::money((int) $p);
  $url = fn ($p) => \Illuminate\Support\Facades\Storage::disk('public')->url($p);
  $nights = $arrival && $departure ? (int) $arrival->diffInDays($departure) : 0;
  $kindsHere = $types->pluck('kind')->unique()->values();
  $heading = ($kind ?? null) ? \App\Models\StayType::GROUPS[$kind] : ($kindsHere->count() === 1 ? (\App\Models\StayType::GROUPS[$kindsHere[0]] ?? __('Places to stay')) : __('Places to stay'));
  $guestsLabel = ($adults + $children) . __(' guest') . ($adults + $children === 1 ? '' : 's');
@endphp
@unless ($embed ?? false)@include('public.partials.venue-head')@endunless
<div class="sh{{ ($embed ?? false) ? ' embed' : '' }}{{ ($datesStep ?? false) ? ' sh-full' : '' }}">
  @if (! $open)
    <p class="sh-closed">{{ __('Rooms can’t be booked online just now. Please get in touch:v1.', ['v1' => ($r->phone ? ' on ' . $r->phone : '')]) }}</p>
  @else
  @if ($datesStep ?? false)
    @php
      $stepPic = (($kind ?? null) ? $types->where('kind', $kind)->map(fn ($t) => $t->photos[0] ?? null)->filter()->first() : null) ?: $r->setting('stays_hero') ?: ($types->first()?->photos[0] ?? null);
      $skipUrl = route('public.stay.search', [$r, 'skip' => 1] + (($kind ?? null) ? ['kind' => $kind] : ['browse' => 'rooms']) + (($embed ?? false) ? ['embed' => 1] : []));
    @endphp
    <div class="sdates">
      <div class="sdates-pic">@if ($stepPic)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($stepPic) }}" alt="{{ $r->name }}">@else<span class="shc-noimg"></span>@endif</div>
      <div class="sdates-r">
        <a class="sdates-back" href="{{ route('public.stay.search', [$r] + (($embed ?? false) ? ['embed' => 1] : [])) }}" aria-label="{{ __('Back') }}">‹</a>
  @endif
  <form method="get" action="{{ route('public.stay.search', $r) }}" @if ($datesStep ?? false) data-page="1" @endif class="sbar{{ ($datesStep ?? false) ? ' sbar-page' : '' }}" id="sbar" data-cal="{{ route('public.stay.calendar', $r) }}" data-options="{{ route('public.stay.options', $r) }}" data-weekstart="{{ \App\Support\Region::weekStart($r) }}" data-today="{{ $r->wallNow()->format('Y-m-d') }}" data-last="{{ $r->wallNow()->addDays($ahead)->format('Y-m-d') }}">
    @if ($embed ?? false)<input type="hidden" name="embed" value="1">@endif
    <input type="hidden" name="arrival" value="{{ $arrival?->format('Y-m-d') }}"><input type="hidden" name="nights" value="{{ $nights ?: 2 }}">
    <input type="hidden" name="adults" value="{{ $adults }}"><input type="hidden" name="children" value="{{ $children }}"><input type="hidden" name="code" value="{{ $code }}">@if (ctype_digit((string) request('package')))<input type="hidden" name="package" value="{{ (int) request('package') }}">@endif @if ($kind ?? null)<input type="hidden" name="kind" value="{{ $kind }}">@endif
    @if ($types->count() > 1)
      <label class="sbar-type"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M3 20v-8l9-6 9 6v8M9 20v-5h6v5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
        <select name="type" aria-label="{{ __('Room type') }}" onchange="if (this.form.arrival.value) { this.form.submit(); } else if (window.bsCal) { bsCal.reload(); }"><option value="">{{ $heading }}</option>@foreach ($types->filter(fn ($t) => ! ($kind ?? null) || $t->kind === $kind) as $t)<option value="{{ $t->id }}" @selected($only?->id === $t->id)>{{ $t->name }}</option>@endforeach</select></label>
      <span class="sbar-dot" aria-hidden="true"></span>
    @endif
    <button type="button" class="sbar-btn" data-open="cal" aria-haspopup="dialog">{{ $arrival ? $arrival->format('j M') . ' – ' . $departure->format('j M') : __('Choose dates') }}</button>
    <span class="sbar-dot" aria-hidden="true"></span>
    <button type="button" class="sbar-btn" data-open="guests" aria-haspopup="dialog">{{ $guestsLabel }}</button>
    <span class="sbar-dot" aria-hidden="true"></span>
    <button type="button" class="sbar-btn" data-open="code">{{ $code ? 'Code: ' . $code : __('Rate code') }}</button>

    <div class="spop scal" id="pop-cal" hidden role="dialog" aria-label="{{ __('Choose your dates') }}">
      <div class="scal-head"><button type="button" class="scal-nav" data-step="-1" aria-label="{{ __('Earlier months') }}">‹</button><p class="scal-hint">{{ __('Choose your arrival date') }}</p><button type="button" class="scal-nav" data-step="1" aria-label="{{ __('Later months') }}">›</button></div>
      <div class="scal-months"></div>
      <p class="scal-foot"><span><i class="k-na"></i> {{ __('Not available') }}</span><span>{{ __('Prices are the lowest a night for :v1', ['v1' => ($guestsLabel)]) }}</span></p>
    </div>
    <div class="spop sguests" id="pop-guests" hidden role="dialog" aria-label="{{ __('Guests') }}">
      @foreach (['adults' => ['Adults', 1], 'children' => ['Children', 0]] as $k => [$label, $min])
        <div class="sg-row"><span>{{ $label }}</span><span class="sg-step"><button type="button" data-g="{{ $k }}" data-d="-1" data-min="{{ $min }}" aria-label="Fewer {{ strtolower($label) }}">−</button><b data-gv="{{ $k }}">{{ $k === 'adults' ? $adults : $children }}</b><button type="button" data-g="{{ $k }}" data-d="1" aria-label="More {{ strtolower($label) }}">+</button></span></div>
      @endforeach
      <button type="button" class="btn btn-primary btn-block" data-apply>{{ __('Done') }}</button>
    </div>
    <div class="spop scode" id="pop-code" hidden role="dialog" aria-label="{{ __('Rate code') }}">
      <label class="field"><span>{{ __('Rate or promo code') }}</span><input data-code maxlength="30" value="{{ $code }}" style="text-transform:uppercase"></label>
      <button type="button" class="btn btn-primary btn-block" data-apply>{{ __('Apply') }}</button>
    </div>
  </form>
  @if ($datesStep ?? false)
        <h1 class="sdates-h">{{ __('When are you :v1?', ['v1' => (($kind ?? 'room') === 'pitch' ? 'coming' : 'visiting')]) }}</h1>
        <div class="sdates-cal" data-pagecal></div>
        <div class="sdates-foot"><a href="{{ $skipUrl }}">{{ __('Skip') }}</a><button type="button" class="rp-reserve" data-next disabled>{{ __('Next') }}</button></div>
      </div>
    </div>
  @else

  @if ($errors->any())<p class="err sh-msg">{{ $errors->first() }}</p>@endif
  @if (session('basket_added'))<p class="notice notice-info sh-msg">{{ session('basket_added') }}</p>@endif
  @if ($basketCount)
    <div class="sh-basket"><span>{{ __('Your basket:') }} <b>{{ $basketCount }} {{ $basketCount === 1 ? 'room' : 'rooms' }}</b></span><a class="rp-reserve" href="{{ route('public.stay.checkout', [$r] + (($embed ?? false) ? ['embed' => 1] : [])) }}">{{ __('Checkout') }}</a></div>
  @endif
  @foreach ($offers as $o)
    @php $when = $o->stay_from && $o->stay_to ? ' (' . $o->stay_from->format(\App\Support\Region::fmt('j M')) . __(' to ') . $o->stay_to->format(\App\Support\Region::fmt('j M')) . ')' : ''; @endphp
    <p class="offerbar sh-msg"><b>{{ $o->name }}</b> {{ __('· :v1:v2:v3. Taken off automatically.', ['v1' => ($o->summary()), 'v2' => ($o->min_nights > 1 ? ' when you stay ' . $o->min_nights . ' nights or more' : ''), 'v3' => ($when)]) }}</p>
  @endforeach

  @php
    $hero = $r->setting('stays_hero') ? $url($r->setting('stays_hero')) : (($types->first()?->photos[0] ?? null) ? $url($types->first()->photos[0]) : null);
    $roomPic = collect($types)->map(fn ($t) => $t->photos[0] ?? null)->filter()->first();
    $dinePic = $r->setting('stays_dining_photo');
    $pkPic = $packages->pluck('photo')->filter()->first(fn ($p) => $p !== $dinePic) ?? collect($types)->flatMap(fn ($t) => (array) $t->photos)->filter()->first(fn ($p) => $p !== $roomPic) ?? $roomPic;
    $browseUrl = fn ($b) => route('public.stay.search', [$r, 'browse' => $b] + (($embed ?? false) ? ['embed' => 1] : []));
  @endphp
  @if ($landing)
    <div class="sh-land">
      <div class="sh-hero">@if ($hero)<img src="{{ $hero }}" alt="{{ $r->name }}">@else<span class="shc-noimg"></span>@endif</div>
      <div class="sh-ask">
        <h1>{{ __('What are you looking for?') }}</h1>
        <div class="sh-tiles">
          @if ($kindsHere->count() > 1)
            {{-- A tile for each kind of place: rooms, cottages, apartments, lodges… --}}
            @foreach ($kindsHere as $k)@php $kPic = $types->where('kind', $k)->map(fn ($t) => $t->photos[0] ?? null)->filter()->first(); @endphp
              <a class="sh-tile" href="{{ route('public.stay.search', [$r, 'kind' => $k] + (($embed ?? false) ? ['embed' => 1] : [])) }}">@if ($kPic)<img src="{{ $url($kPic) }}" alt="">@else<span class="shc-noimg"></span>@endif<span>{{ \App\Models\StayType::GROUPS[$k] ?? __('Places to stay') }}</span></a>
            @endforeach
          @else
          <a class="sh-tile" href="{{ $browseUrl('rooms') }}">@if ($roomPic)<img src="{{ $url($roomPic) }}" alt="">@else<span class="shc-noimg"></span>@endif<span>{{ $heading }}</span></a>
          @endif
          @if ($packages->count())<a class="sh-tile" href="{{ $browseUrl('packages') }}">@if ($pkPic)<img src="{{ $url($pkPic) }}" alt="">@else<span class="shc-noimg"></span>@endif<span>{{ __('Rates & packages') }}</span></a>@endif
          @if ($outlets->count() && ($r->setting('stays_dining') || $dinePic))<a class="sh-tile" href="{{ route('public.dine', [$r] + (($embed ?? false) ? ['embed' => 1] : [])) }}">@if ($dinePic)<img src="{{ $url($dinePic) }}" alt="">@else<span class="shc-noimg"></span>@endif<span>{{ __('Dining') }}</span></a>@endif
          @if ($r->allows('leisure'))@php $lzPh = (array) ($r->setting('leisure_photos') ?: []); $lzOff = (array) ($r->setting('leisure_offline') ?: []); @endphp
            @foreach (\App\Support\Leisure::enabled($r) as $lk)@continue(in_array($lk, $lzOff, true))
              <a class="sh-tile" href="{{ route('public.leisure', [$r, $lk] + (($embed ?? false) ? ['embed' => 1] : [])) }}">@if ($lzPh[$lk] ?? null)<img src="{{ $url($lzPh[$lk]) }}" alt="">@else<span class="shc-noimg"></span>@endif<span>{{ \App\Support\Leisure::AREAS[$lk][0] }}</span></a>
            @endforeach
          @endif
        </div>
      </div>
    </div>
    @if ($outlets->count() > 1)
      <section class="eat">
        <h2>{{ __('Eat & drink at :v1', ['v1' => ($r->name)]) }}</h2>
        <div class="eat-grid">
          @foreach ($outlets as $o)
            <a class="eat-card" href="{{ route('public.book', [$o] + (($embed ?? false) ? ['embed' => 1] : [])) }}"><div class="shc-img">@if ($o->diningPhotoUrl())<img src="{{ $o->diningPhotoUrl() }}" alt="{{ $o->name }}" loading="lazy">@else<span class="shc-noimg"></span>@endif<span class="shc-quick">{{ __('Book a table') }}</span></div><p>{{ $o->name }}</p></a>
          @endforeach
        </div>
      </section>
    @endif
  @elseif ($browse === 'packages' && ! $searched)
    <h1 class="sh-h">{{ __('Rates & packages') }}</h1>
    <p class="sh-sub">{{ __('Choose your dates to see the price for your stay.') }}</p>
    <div class="sh-grid">
      @foreach ($packages as $pk)
        <article class="shc">
          <div class="shc-img">@if ($pk->photo)<img src="{{ $url($pk->photo) }}" alt="{{ $pk->name }}" loading="lazy">@else<span class="shc-noimg"></span>@endif
            <div class="shc-pill"><span>{{ $pk->min_nights > 1 ? $pk->min_nights . '+ nights' : __('Any night') }}{{ $pk->nonrefundable ? __(' · Non-refundable') : '' }}</span><button type="button" data-open="cal">{{ __('Check dates') }}</button></div></div>
          <div class="shc-body"><h2>{{ $pk->name }}</h2>@if ($pk->description)<p class="muted">{{ $pk->description }}</p>@endif</div>
        </article>
      @endforeach
    </div>
  @else
  <h1 class="sh-h">{{ $only ? $only->name : $heading }}</h1>
  @php $pkChosen = ctype_digit((string) request('package')) ? $packages->firstWhere('id', (int) request('package')) : null; @endphp
  @if ($pkChosen)<p class="sh-sub"><b>{{ __('Package: :v1', ['v1' => $pkChosen->name]) }}</b> · {{ $searched ? __('Choose a room to book it with the package.') : __('Choose your dates to see the price.') }}</p>@endif
  @if ($searched)<p class="sh-sub">{{ __(':v1 to :v2 · :v3 :v4 · :v5', ['v1' => ($arrival->format(\App\Support\Region::fmt('D j M'))), 'v2' => ($departure->format(\App\Support\Region::fmt('D j M Y'))), 'v3' => ($nights), 'v4' => ($nights === 1 ? 'night' : 'nights'), 'v5' => ($guestsLabel)]) }}@if ($only) · <a href="{{ route('public.stay.search', [$r, 'arrival' => $arrival->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children] + (($embed ?? false) ? ['embed' => 1] : [])) }}">{{ __('See all') }}</a>@endif</p>@endif

  <div class="sh-grid">
  @foreach ($cards as $i => $c)
    @php
      $t = $c['type']; $hit = $c['hit']; $q = $hit['quote'] ?? null;
      $pics = array_merge((array) $t->photos, $c['units']->flatMap(fn ($u) => (array) $u->photos)->all());
      $link = fn ($extra = []) => route('public.stay.show', [$r, $t, 'arrival' => $arrival?->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children] + ($code ? ['code' => $code] : []) + (($embed ?? false) ? ['embed' => 1] : []) + $extra + (ctype_digit((string) request('package')) ? ['package' => (int) request('package')] : []));
      $ok = $searched && $hit && ! $q['problem'];
    @endphp
    <article class="shc{{ $searched && ! $ok ? ' off' : '' }}">
      <div class="shc-img">
        @php $roomUrl = route('public.stay.room', [$r, $t, 'adults' => $adults, 'children' => $children] + ($code ? ['code' => $code] : []) + (($embed ?? false) ? ['embed' => 1] : [])); @endphp
        <a class="shc-imglink" href="{{ $ok ? $link() : $roomUrl }}">@if ($pics)<img src="{{ $url($pics[0]) }}" alt="{{ $t->name }}" loading="{{ $i < 2 ? 'eager' : 'lazy' }}">@else<span class="shc-noimg"></span>@endif</a>
        <button type="button" class="shc-quick" data-quick="q{{ $t->id }}">{{ __('Quick view') }}</button>
        @if ($ok && $hit['free'] <= 2)<span class="shc-left">{{ __('Only :v1 left', ['v1' => ($hit['free'])]) }}</span>@endif
        <div class="shc-pill">
          @if ($ok)
            <span>@if ($hit['before'] > $q['total'])<s class="muted">{{ $m($hit['before']) }}</s> @endif<b>{{ $m($q['total']) }}</b> · {{ $nights }} {{ $nights === 1 ? 'night' : 'nights' }}</span><a href="{{ $link() }}">{{ __('Book') }}</a>
          @elseif ($searched)
            <span>{{ $hit && $q['problem'] ? $q['problem'] : __('Unavailable') }}</span><button type="button" data-open="cal">{{ __('Edit search') }}</button>
          @else
            <span>{{ __('From') }} <b>{{ $m($c['from']) }}</b> {{ __('a night') }}</span><a href="{{ $roomUrl }}">{{ __('Check dates') }}</a>
          @endif
        </div>
      </div>
      <div class="shc-body">
        <h2><a href="{{ $ok ? $link() : $roomUrl }}">{{ $t->name }}</a></h2>
        <p class="muted">{{ __('Sleeps :v1:v2:v3:v4', ['v1' => ($t->sleeps), 'v2' => ($t->beds ? ' · ' . $t->beds : ''), 'v3' => ($t->breakfast === 'included' ? ' · Breakfast included' : ''), 'v4' => ($t->dogsSomewhere() ? ' · Dogs welcome' : '')]) }}</p>
        @if ($ok && $hit['packages']->count())
          <div class="shc-pk">@foreach ($hit['packages'] as $pk)<a href="{{ $link(['package' => $pk['package']->id]) }}"><span>{{ $pk['package']->name }}</span><b>{{ $m($pk['quote']['total']) }}</b></a>@endforeach</div>
        @endif
      </div>
      <dialog class="shq" id="q{{ $t->id }}">
        <button type="button" class="shq-x" aria-label="{{ __('Close') }}" onclick="this.closest('dialog').close()">×</button>
        @if ($pics)<div class="shq-pics">@foreach ($pics as $p)<img src="{{ $url($p) }}" alt="{{ $t->name }}" loading="lazy">@endforeach</div>@endif
        <div class="shq-in">
          <h2>{{ $t->name }}</h2>
          <p class="muted">{{ __('Sleeps :v1:v2:v3:v4', ['v1' => ($t->sleeps), 'v2' => ($t->beds ? ' · ' . $t->beds : ''), 'v3' => ($t->breakfast === 'included' ? ' · Breakfast included' : ($t->breakfast === 'extra' ? ' · Breakfast available' : '')), 'v4' => ($t->dogsSomewhere() ? ' · Dogs welcome' : '')]) }}</p>
          @if ($t->description)<p>{!! nl2br(e($t->description)) !!}</p>@endif
          @if ($t->amenities)<p class="amen">@foreach ($t->amenities as $a)<span>{{ \App\Models\StayType::AMENITIES[$a] ?? $a }}</span>@endforeach</p>@endif
          @php $detailed = $c['units']->filter(fn ($u) => $u->description || $u->features); @endphp
          @if ($detailed->count())
            <h3>{{ __('The :v1s', ['v1' => (mb_strtolower($t->noun()))]) }}</h3>
            @foreach ($detailed as $u)<div class="shq-unit"><b>{{ $u->name }}</b> <small class="muted">{{ __('Sleeps :v1:v2', ['v1' => ($u->sleepsUpTo()), 'v2' => ($u->bedsText() ? ' · ' . $u->bedsText() : '')]) }}</small>@if ($u->description)<p>{{ $u->description }}</p>@endif @if ($u->features)<ul class="roomfeat">@foreach ($u->features as $f)<li>{{ $f }}</li>@endforeach</ul>@endif<span class="roombadges">@foreach ($u->badges() as $bd)<span class="{{ $bd === 'No dogs' ? 'no' : '' }}">{{ $bd }}</span>@endforeach</span></div>@endforeach
          @endif
          <div class="shq-foot">@if ($ok)<b>{{ $m($q['total']) }}</b> {{ __('for :v1 :v2', ['v1' => ($nights), 'v2' => ($nights === 1 ? 'night' : 'nights')]) }} <a class="btn btn-primary" href="{{ $link() }}">{{ __('Book') }}</a>@else<span class="muted">{{ __('From :v1 a night', ['v1' => ($m($c['from']))]) }}</span> <a class="btn btn-primary" href="{{ $roomUrl }}">{{ __('Check dates') }}</a>@endif</div>
        </div>
      </dialog>
    </article>
  @endforeach
  </div>
  @if ($searched && ! $cards->contains(fn ($c) => $c['hit'] && ! $c['hit']['quote']['problem']))
    <p class="sh-msg" style="text-align:center">{{ __('Nothing’s free for those dates and guests. Try other dates:v1.', ['v1' => ($r->phone ? ', or call us on ' . $r->phone : '')]) }}</p>
  @endif
  @endif
  @endif{{-- the dates step --}}
  @endif
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
<script src="{{ asset('assets/staycal.js') }}?v={{ @filemtime(public_path('assets/staycal.js')) }}"></script>
@if ($embed ?? false)
<style>body { background: transparent !important; }</style>
<script>(function () { function h() { if (window.parent !== window) { window.parent.postMessage({ booksuite: 'height', h: document.documentElement.scrollHeight }, '*'); } } window.addEventListener('load', h); new ResizeObserver(h).observe(document.body); })();</script>
@endif
@endsection
