@extends('layouts.site')
@section('title', __('Live demos · BookSuite'))
@section('description', 'Try every part of BookSuite as your customers would: table bookings, online ordering, shops and hampers, rooms, holiday lets, weddings, spa, golf and more.')
@section('content')
@php $site = config('booksuite.site_url'); @endphp
<div class="page-head x-banner center" style="{{ \App\Support\SiteImages::banner('banner-pricing', 'home-cta') }}">
  <p class="eyebrow">{{ __('Live demos') }}</p>
  <h1>{{ __('Try it as your customers would.') }}</h1>
  <p class="sub">{{ __('Every page below is a real BookSuite page from one of our demo businesses. Book a table, fill a hamper or search for a room. Payments are in test mode, so nothing is ever charged.') }}</p>
</div>
<section class="section" style="padding-top:24px">
  <div class="dm-grid">
    @foreach ($demos as $slug => $d)
      @php $m = $d['module']; @endphp
      <article class="dm-card" id="{{ $slug }}" style="--c:{{ $m['colour'] }}">
        <div class="dm-top">
          <span class="dm-dot"></span>
          <div><h2>{{ $m['name'] }}</h2><p class="dm-kick">{{ $m['kicker'] }}</p></div>
        </div>
        @if ($d['pages'])
          <ul class="dm-list">
            @foreach ($d['pages'] as $pg)
              <li><a href="{{ $pg[1] }}" target="_blank" rel="noopener"><span>{{ $pg[0] }}@if (! empty($pg[2]))<small class="dm-at"> {{ __('at :v1', ['v1' => ($pg[2])]) }}</small>@endif</span><i aria-hidden="true">↗</i></a></li>
            @endforeach
          </ul>
          @if ($slug === 'website')<p class="dm-biz">{{ __('Each template is shown with one of our demo businesses. These are a sample of the templates available; we can also create a custom template for you.') }} <a href="{{ $site }}/contact">{{ __('Contact us for details') }}</a>.</p>@else<p class="dm-biz">{{ __('Demo business: :v1', ['v1' => ($d['biz']->name)]) }}</p>@endif
        @else
          <p class="dm-soon">{{ __('A live demo is on its way.') }} <a href="{{ $site }}/contact">{{ __('Book a demo') }}</a> {{ __('and we’ll show you round.') }}</p>
        @endif
        {{-- Website demos with this module working in them (the module page shows the same ones). --}}
        @php $dmSites = $slug === 'website' ? [] : array_values(array_filter(\App\Support\SiteModules::MODULE_TEMPLATES[$slug] ?? [], fn ($k) => isset(\App\Support\SiteBuilder::TEMPLATES[$k]) && \App\Http\Controllers\Public\VenueSiteController::demoVenue($k))); @endphp
        @if ($dmSites)
          <div class="dm-sites"><span>{{ __('See it on a website') }}</span>@foreach ($dmSites as $k)<a href="{{ $site }}/templates/{{ $k }}" target="_blank" rel="noopener">{{ \App\Support\SiteBuilder::TEMPLATES[$k]['name'] }}</a>@endforeach</div>
        @endif
        <a class="dm-more" href="{{ $site }}/modules/{{ $slug }}">{{ __('About :v1 →', ['v1' => ($m['name'])]) }}</a>
      </article>
    @endforeach
  </div>
  <p class="center" style="margin-top:28px"><a class="s2-pill s2-pill-light" href="{{ config('booksuite.app_url') }}/signup">{{ __('Start a free trial') }}</a> <a class="s2-pill s2-pill-line" href="{{ $site }}/contact">{{ __('Book a demo') }}</a></p>
</section>
<style>
.dm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 330px), 1fr)); gap: 20px; align-items: start; }
.dm-card { background: #fff; border-radius: 20px; padding: 22px; border: 1px solid #ece6dd; border-top: 5px solid var(--c); display: flex; flex-direction: column; scroll-margin-top: 90px; }
.dm-top { display: flex; gap: 12px; align-items: flex-start; margin-bottom: 12px; }
.dm-dot { width: 14px; height: 14px; border-radius: 50%; background: var(--c); margin-top: 8px; flex-shrink: 0; }
.dm-card h2 { margin: 0; font-size: 22px; }
.dm-kick { margin: 2px 0 0; color: #6b6f62; font-size: 14px; }
.dm-list { list-style: none; padding: 0; margin: 0 0 10px; }
.dm-list li a { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 11px 0; border-top: 1px solid #f0ebe5; color: inherit; text-decoration: none; font-weight: 600; }
.dm-list li a:hover span { color: var(--c); text-decoration: underline; }
.dm-list i { font-style: normal; color: var(--c); }
.dm-at { font-weight: 400; color: #8e9283; }
.dm-biz { font-size: 13px; color: #8e9283; margin: 0 0 12px; }
.dm-sites { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin: 0 0 14px; }
.dm-sites span { width: 100%; font-size: 12px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #8e9283; margin-bottom: 2px; }
.dm-sites a { font-size: 13px; text-decoration: none; color: inherit; border: 1px solid #e4e1d8; border-radius: 999px; padding: 5px 11px; background: #fff; }
.dm-sites a:hover { border-color: var(--c); color: var(--c); }
.dm-soon { color: #6b6f62; margin: 0 0 12px; }
.dm-more { margin-top: auto; font-size: 14px; font-weight: 600; color: var(--c); text-decoration: none; }
</style>
@endsection
