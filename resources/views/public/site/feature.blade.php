@extends('layouts.site')
@php
  use App\Support\Features;
  $app = config('booksuite.app_url'); $site = config('booksuite.site_url');
  [$pnum, $pname] = Features::PILLARS[$f['pillar']];
@endphp
@section('title', $f['name'] . ': ' . $f['title'] . ' · BookSuite')
@section('description', \Illuminate\Support\Str::limit($f['lead'], 155))
@section('content')
<section class="x-hero x-hero-sm">
  <div class="x-wrap x-hero-grid">
    <div>
      <p class="x-crumbs"><a href="{{ $site }}/features">{{ __('Features') }}</a> › <a href="{{ $site }}/{{ $f['pillar'] }}">{{ $pname }}</a> › {{ $f['name'] }}</p>
      <p class="x-eyebrow"><span class="x-tag">@include('partials.icon', ['name' => $f['icon']])</span> {{ $f['name'] }}</p>
      <h1>{{ $f['title'] }}</h1>
      <p class="x-lead">{{ $f['lead'] }}</p>
      @php $live = \App\Support\PublicPages::featureDemo($f['slug']); @endphp
      <div class="x-ctas"><a class="btn btn-grad btn-lg" href="{{ $app }}/signup">{{ __('Start free trial') }}</a>@if ($live)<a class="btn btn-ghost btn-lg" href="{{ $live[1] }}" target="_blank" rel="noopener">{{ __('See it live ↗') }}</a>@endif<a class="btn btn-ghost btn-lg" href="{{ $site }}/contact">{{ __('Book a demo') }}</a></div>
      @if ($live)<p class="x-live-note">{{ __(':v1: a working demo, nothing to sign up for.', ['v1' => ($live[0])]) }}</p>@endif
    </div>
    <div class="x-hero-art">
      @include('public.partials.ph', ['key' => $f['img'], 'ratio' => '7 / 5', 'eager' => true])
      @unless ($f['photoOnly'] ?? false)<div class="x-float x-float-a">@include('public.site.mock.' . $f['mock'])</div>@endunless
    </div>
  </div>
</section>
@php $video = \App\Support\SiteVideos::url($f['slug']); @endphp
@if ($video)
<section class="x-sec x-video-sec">
  <div class="x-wrap">
    <h2 class="center">{{ __('See it in action') }}</h2>
    <div class="x-video"><video src="{{ $video }}" poster="{{ \App\Support\SiteVideos::url($f['slug'], 'jpg') }}" controls muted playsinline loop preload="none" data-autoplay aria-label="{{ $f['name'] }} in BookSuite, a short video with captions"></video></div>
  </div>
</section>
@once
<script>
(function () {
  var v = document.querySelector('[data-autoplay]');
  if (!v || !('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
  new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { v.play().catch(function () {}); } else { v.pause(); } }); }, { threshold: .5 }).observe(v);
})();
</script>
@endonce
@endif
@include('public.site.demo', ['slug' => $f['slug']])
@foreach ($f['sections'] as $i => [$h, $t, $pts])
  <section class="x-sec x-feat {{ $i % 2 ? 'x-tint' : '' }}">
    <div class="x-wrap x-feat-grid">
      <div><span class="x-num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><h2>{{ $h }}</h2><p class="x-sub">{{ $t }}</p></div>
      <div class="x-feat-card"><b>{{ __('What you get') }}</b><ul class="x-ticks">@foreach ($pts as $pt)<li>{{ $pt }}</li>@endforeach</ul></div>
    </div>
  </section>
@endforeach
<section class="x-sec">
  <div class="x-wrap">
    <h2 class="center">{{ __('How it works') }}</h2>
    <ol class="x-steps">@foreach ($f['steps'] as $n => [$st, $sd])<li><span>{{ $n + 1 }}</span><b>{{ $st }}</b><p>{{ $sd }}</p></li>@endforeach</ol>
  </div>
</section>
<section class="x-sec x-tint">
  <div class="x-wrap x-narrow">
    <h2 class="center">{{ __('Questions about :v1', ['v1' => (\Illuminate\Support\Str::lower($f['name']))]) }}</h2>
    @include('public.partials.faq', ['faqs' => $f['faqs']])
  </div>
</section>
<section class="x-sec">
  <div class="x-wrap">
    <h2 class="center">{{ __('Works well with') }}</h2>
    <div class="x-next">
      @foreach ($f['related'] as $rs)
        @php $rf = Features::ALL[$rs]; @endphp
        <a class="x-next-card" href="{{ $site }}/features/{{ $rs }}"><span class="x-tag">@include('partials.icon', ['name' => $rf['icon']])</span><b>{{ $rf['name'] }}</b><span>{{ $rf['card'] }} →</span></a>
      @endforeach
    </div>
    <p class="center" style="margin-top:22px"><a href="{{ $site }}/features">{{ __('See every feature →') }}</a></p>
  </div>
</section>
@include('public.site.cta')
@endsection
