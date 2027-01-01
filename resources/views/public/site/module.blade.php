@extends('layouts.site')
@section('title', $m['name'] . ': ' . $m['title'] . ' · BookSuite')
@section('description', $m['lead'])

@php $site = config('booksuite.site_url'); $mods = \App\Support\SiteModules::modules();
  $usedBy = collect(\App\Support\SiteModules::sectors())->filter(fn ($x) => in_array($m['slug'], $x['modules'], true)); @endphp
@section('content')
@php $heroBg = \App\Support\SiteImages::url('module-' . $m['slug']); @endphp
<section class="s2-phero{{ $heroBg ? ' has-bg' : '' }}" style="--c:{{ $m['colour'] }}">
  @if ($heroBg)<img class="s2-phero-bg" src="{{ $heroBg }}" alt="" data-parallax-img>@endif
  <div class="s2-wrap s2-phero-in">
    <div>
      <span class="s2-label" data-rv><a href="{{ $site }}/#modules">{{ __('Modules') }}</a> / {{ $m['name'] }}</span>
      <h1 class="s2-display" data-rv>{{ $m['title'] }}</h1>
      <p class="s2-hero-p" data-rv>{{ $m['lead'] }}</p>
      <div class="s2-hero-btns" data-rv><a class="s2-pill s2-pill-light" href="{{ $site }}/contact">{{ __('Book a demo') }}</a><a class="s2-pill s2-pill-line" href="#how">{{ __('How it works') }}</a>@php $liveDemo = \App\Support\PublicPages::siteDemos()[$m['slug']]['pages'] ?? []; @endphp @if ($liveDemo)<a class="s2-pill s2-pill-line" href="{{ $site }}/demos#{{ $m['slug'] }}">{{ __('See it live') }}</a>@endif</div>
    </div>
    @include('public.site.pic', ['class' => 's2-phero-pic', 'colour' => $m['colour'], 'mock' => $m['mock'], 'photo' => $heroBg ? null : 'module-' . $m['slug'], 'alt' => $m['name'], 'eager' => true, 'attrs' => 'data-rv data-float'])
  </div>
</section>

<section class="s2-points s2-light" id="how">
  <div class="s2-wrap">
    @foreach ($m['points'] as $i => [$t, $d])
      <div class="s2-point" data-rv><span class="s2-num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><h2 class="s2-display">{{ $t }}</h2><p>{{ $d }}</p></div>
    @endforeach
  </div>
</section>

@if (! empty($m['channels']))
<section class="s2-chan" style="--c:{{ $m['colour'] }}">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('Booking sites') }}</span>
    <h2 class="s2-display" data-rv>{!! $m['channels']['title'] !!}</h2>
    <p class="s2-chan-lead" data-rv>{{ $m['channels']['lead'] }}</p>
    <ul class="s2-chan-row" data-rv>@foreach (\App\Support\SiteModules::CHANNELS as $ch)@php [$name, $key] = $ch; $logo = \App\Support\SiteModules::channelLogo($key); @endphp<li title="{{ $name }}">@if ($logo)<img src="{{ asset($logo) }}" alt="{{ $name }}" loading="lazy">@if (! empty($ch[2]))<em class="s2-chan-sfx">{{ $ch[2] }}</em>@endif @else<span>{{ $name }}</span>@endif</li>@endforeach<li class="s2-chan-more"><span>{{ __('and 70+ more') }}</span></li></ul>
    <ul class="s2-chan-ticks" data-rv><li>{{ __('No double bookings') }}</li><li>{{ __('Bookings, changes and cancellations arrive by themselves') }}</li><li>{{ __('One set of prices and rules for every site') }}</li></ul>
  </div>
</section>
@endif

@include('public.site.sector-sites', ['stList' => \App\Support\SiteModules::MODULE_TEMPLATES[$m['slug']] ?? [],
  'stHead' => $m['slug'] === 'website' ? e(__('Live demo websites')) . ' <em>' . e(__('made with BookSuite.')) . '</em>' : e(__(':v1 on your website,', ['v1' => $m['name']])) . ' <em>' . e(__('working live.')) . '</em>',
  'stText' => $m['slug'] === 'website' ? __('Every one of these is a real BookSuite website for a demo business: open one and look round, book, order or buy a voucher.') : __('See it on a demo website: each template below runs on BookSuite with this module switched on. Open one and try it as a guest would.')])
@include('public.site.socials', ['colour' => $m['colour']])

@if (! empty($m['planner']))
<section class="s2-planner" style="--c:{{ $m['colour'] }}">
  <div class="s2-wrap">
    <div class="s2-planner-top">
      <div class="s2-planner-txt">
        <span class="s2-label" data-rv>{{ __('For your couples') }}</span>
        <h2 class="s2-display" data-rv>{!! $m['planner']['title'] !!}</h2>
        @if (! empty($m['planner']['free']))<p class="s2-planner-free" data-rv>@foreach ($m['planner']['free'] as $x)<span>{{ $x }}</span>@endforeach</p>@endif
        <p class="s2-planner-lead" data-rv>{{ $m['planner']['lead'] }}</p>
        @if (! empty($m['planner']['includes']))<ul class="s2-planner-inc" data-rv>@foreach ($m['planner']['includes'] as $x)<li>{{ $x }}</li>@endforeach</ul>@endif
        @if (! empty($m['planner']['demo']))<p data-rv style="margin-top:22px"><a class="s2-pill s2-pill-light" href="{{ rtrim(config('booksuite.app_url'), '/') }}/demo/wedding" style="background:var(--c);color:#fff">{{ $m['planner']['demo'] }} →</a></p><p class="s2-planner-demo-note" data-rv style="font-size:14px;opacity:.75;margin-top:8px">{{ __('Your own copy to try: add guests, seat them and tick things off. Nothing is paid or sent.') }}</p>@endif
      </div>
      @if (! empty($m['planner']['phone']))<div class="s2-planner-phone" data-rv><img src="{{ asset($m['planner']['phone']) }}" width="760" height="1559" alt="{{ __('A couple’s free wedding planner on a phone: their countdown, tabs for payments, guests and more, and their dashboard') }}" loading="lazy"></div>@endif
    </div>
    <div class="s2-planner-grid">
      @foreach ($m['planner']['cards'] as [$t, $d, $mock])
        <div class="s2-planner-card" data-rv><div class="s2-planner-pic">@include('public.site.ui.' . $mock)</div><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
      @endforeach
    </div>
  </div>
</section>
@endif

<section class="s2-incl">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('What’s included') }}</span>
    <h2 class="s2-display" data-rv>{{ $m['name'] }}, <em>{{ __('in full.') }}</em></h2>
    <ul class="s2-incl-list">@foreach ($m['list'] as $x)<li data-rv><i style="background:{{ $m['colour'] }}"></i>{{ $x }}</li>@endforeach</ul>
  </div>
</section>

@if ($usedBy->count())
<section class="s2-used s2-light">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('Who uses it') }}</span>
    <div class="s2-used-grid">
      @foreach ($usedBy as $k => $x)<a class="s2-used-card" href="{{ $site }}/for/{{ $k }}" data-rv style="--c:{{ $x['colour'] }}"><b class="s2-display">{{ $x['short'] }}</b><span>{{ $x['title'] }}</span><em>→</em></a>@endforeach
    </div>
  </div>
</section>
@endif

<section class="s2-more">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('Works with') }}</span>
    <h2 class="s2-display" data-rv>{{ __('The rest of') }} <em>{{ __('the suite.') }}</em></h2>
  </div>
  <div class="s2-more-row" data-drag>
    @foreach ($mods as $k => $x)@continue($k === $m['slug'])
      <a class="s2-mini" href="{{ $site }}/modules/{{ $k }}" style="--c:{{ $x['colour'] }}"><div class="s2-mini-pic">@include('public.site.ui.' . $x['mock'])</div><b>{{ $x['name'] }}</b><span>{{ $x['kicker'] }}</span></a>
    @endforeach
  </div>
</section>
@endsection
