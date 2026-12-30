@extends('layouts.site')
@section('title', 'BookSuite for ' . strtolower($x['name']) . ': ' . $x['title'])
@section('description', $x['lead'])

@php $site = config('booksuite.site_url'); $mods = \App\Support\SiteModules::modules(); @endphp
@section('content')
@php $heroBg = \App\Support\SiteImages::url('sector-' . $x['slug']); @endphp
<section class="s2-phero{{ $heroBg ? ' has-bg' : '' }}" style="--c:{{ $x['colour'] }}">
  @if ($heroBg)<img class="s2-phero-bg" src="{{ $heroBg }}" alt="" data-parallax-img>@endif
  <div class="s2-wrap s2-phero-in">
    <div>
      <span class="s2-label" data-rv>{{ __('For :v1', ['v1' => (strtolower($x['name']))]) }}</span>
      <h1 class="s2-display" data-rv>{{ $x['title'] }}</h1>
      <p class="s2-hero-p" data-rv>{{ $x['lead'] }}</p>
      <div class="s2-hero-btns" data-rv><a class="s2-pill s2-pill-light" href="{{ $site }}/contact">{{ __('Book a demo') }}</a><a class="s2-pill s2-pill-line" href="#modules">{{ __('The modules') }}</a><a class="s2-pill s2-pill-line" href="{{ $site }}/demos{{ ! empty($x['modules'][0]) ? '#' . $x['modules'][0] : '' }}">{{ __('Live demos') }}</a></div>
    </div>
    @include('public.site.pic', ['class' => 's2-phero-pic', 'colour' => $x['colour'], 'mock' => $x['mock'], 'photo' => $heroBg ? null : 'sector-' . $x['slug'], 'alt' => $x['name'], 'eager' => true, 'attrs' => 'data-rv data-float'])
  </div>
</section>

<section class="s2-bens s2-light">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('Why it works') }}</span>
    <div class="s2-bens-grid">
      @foreach ($x['benefits'] as $i => [$b, $t])<div data-rv><span class="s2-num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><h3 class="s2-display">{{ $b }}</h3><p>{{ $t }}</p></div>@endforeach
    </div>
  </div>
</section>

@include('public.site.fit')

<section class="s2-secmods" id="modules">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('Modules') }}</span>
    <h2 class="s2-display" data-rv>{{ __('What :v1', ['v1' => (strtolower($x['short']))]) }} <em>{{ __('usually switch on.') }}</em></h2>
    <div class="s2-secmods-list">
      @foreach ($x['modules'] as $mk)@php $m = $mods[$mk]; @endphp
        <a class="s2-row" href="{{ $site }}/modules/{{ $mk }}" data-rv style="--c:{{ $m['colour'] }}">
          <span class="s2-row-pic">@include('public.site.ui.' . $m['mock'])</span>
          <span class="s2-row-txt"><small>{{ $m['kicker'] }}</small><b class="s2-display">{{ $m['name'] }}</b><span>{{ $m['lead'] }}</span></span>
          <em>→</em>
        </a>
      @endforeach
    </div>
  </div>
</section>

@include('public.site.sector-sites')

<section class="s2-mkt s2-light">
  <div class="s2-wrap s2-mkt-in">
    <div class="s2-mkt-pic" data-parallax><div class="s2-mkt-ui" style="--c:#d4848a">@include('public.site.ui.marketing')</div></div>
    <div>
      <span class="s2-label" data-rv>{{ __('Guest marketing') }}</span>
      <h2 class="s2-display" data-rv>{{ __('Every guest,') }} <em>{{ __('one list.') }}</em></h2>
      <div class="s2-mkt-list">@foreach (array_slice(\App\Support\SiteModules::marketing(), 0, 3) as [$t, $d])<div data-rv><b>{{ $t }}</b><span>{{ $d }}</span></div>@endforeach</div>
      <a class="s2-pill s2-pill-dark" href="{{ $site }}/marketing" data-rv>{{ __('More on guest marketing') }}</a>
    </div>
  </div>
</section>
@endsection
