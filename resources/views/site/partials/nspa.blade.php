{{--
  Spa and leisure on the website itself: each area (spa, salon, wellness, golf…) with its treatments or sessions,
  how long and how much. "Book" opens the site's own next page to choose a time and add details.
--}}
@php
  $spOff = (array) ($r->setting('leisure_offline') ?: []);
  $spAreas = $r->allows('leisure') ? array_values(array_filter(\App\Support\Leisure::enabled($r), fn ($k) => ! in_array($k, $spOff, true))) : [];
  $spPage = $bookingUrl('spa') ?? '#';
  $spLimit = $limit ?? null;
  $spPhotos = (array) ($r->setting('leisure_photos') ?: []);
@endphp
@if ($spLimit)
  {{-- On the home page: one card per area. --}}
  <div class="sp-areas">
    @foreach (array_slice($spAreas, 0, $spLimit) as $ak)
      @php $A = \App\Support\Leisure::area($r, $ak); $cnt = $r->spaServices()->where('area', $ak)->where('active', true)->count(); $ap = $spPhotos[$ak] ?? null; @endphp
      <a class="sp-area" href="{{ $spPage }}#area-{{ $ak }}">
        @if ($ap)<img src="{{ \App\Support\SiteBuilder::photoUrl($ap) }}" alt="" loading="lazy">@endif
        <b>{{ __($A['name']) }}</b><span>{{ __($A['eg']) }}</span>@if ($cnt)<small>{{ $cnt }} {{ $cnt === 1 ? __($A['one']) : __($A['many']) }}</small>@endif
      </a>
    @endforeach
  </div>
@else
  @if (count($spAreas) > 1)<div class="fm-tabs sp-jump">@foreach ($spAreas as $ak)<a href="#area-{{ $ak }}" class="sp-tab">{{ __(\App\Support\Leisure::area($r, $ak)['name']) }}</a>@endforeach</div>@endif
  @foreach ($spAreas as $ak)
    @php $A = \App\Support\Leisure::area($r, $ak); $svcs = $r->spaServices()->where('area', $ak)->where('active', true)->orderBy('category')->orderBy('sort')->orderBy('name')->get(); @endphp
    @continue($svcs->isEmpty())
    <div class="fm-sec" id="area-{{ $ak }}">
      <h3>{{ __($A['name']) }}</h3>
      <div class="fm-grid">
        @foreach ($svcs as $sv)
          <article class="fm-item">
            <div>
              <div class="fm-top"><b>{{ $sv->name }}</b><em>{{ $sv->price_pence ? \App\Models\Booking::money((int) $sv->price_pence) : __('Free') }}</em></div>
              <p class="nstep-small">{{ $sv->duration_min }} {{ __('minutes') }}@if ($sv->category) · {{ $sv->category }}@endif</p>
              @if ($sv->description)<p>{{ \Illuminate\Support\Str::limit(strip_tags((string) $sv->description), 160) }}</p>@endif
              <div class="no-add"><a class="btn" href="{{ $spPage }}?service={{ $sv->id }}">{{ __('Book') }}</a></div>
            </div>
          </article>
        @endforeach
      </div>
    </div>
  @endforeach
  @if (! $spAreas)<p class="lead">{{ __('Nothing to book online just now.') }}</p>@endif
@endif
@once
<style>
.sp-areas { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 18px; }
.sp-area { display: flex; flex-direction: column; gap: 6px; padding: 0 0 18px; background: var(--surface); border-radius: min(var(--r), 14px); overflow: hidden; text-decoration: none; color: var(--ink); }
.sp-area img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; margin-bottom: 8px; }
.sp-area b, .sp-area span, .sp-area small { padding: 0 18px; }
.sp-area:not(:has(img)) { padding-top: 18px; }
.sp-area b { font-family: var(--head); font-size: 21px; font-weight: 500; }
.sp-area span { color: var(--muted); font-size: 14.5px; line-height: 1.5; }
.sp-area small { color: var(--accent); font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: .06em; }
.sp-jump { margin-bottom: 4px; }
.sp-tab { font-size: 14.5px; border: 1px solid var(--line); color: var(--ink); padding: 9px 18px; border-radius: 999px; text-decoration: none; }
.sp-tab:hover { background: var(--accent); color: var(--on-accent); border-color: var(--accent); }
</style>
@endonce
