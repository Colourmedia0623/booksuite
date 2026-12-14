@extends('layouts.site')
@section('title', 'Support centre · BookSuite')
@section('description', 'Help articles and guides for every BookSuite module, and the quickest way to reach the support team.')
@section('bodyclass', 's2-darkhero')
@php $site = config('booksuite.site_url'); $S = \App\Support\SupportArticles::class; @endphp
@section('content')
<div class="s2-dark" data-darktop>
  <section class="s2-hero sp-hero">
    <h1 class="s2-display s2-hero-h" data-rv>How can <em>we help?</em></h1>
    <p class="s2-hero-p" data-rv>Search our help articles, or choose the quickest way to reach the BookSuite team.</p>
    @include('public.support.search')
  </section>
</div>

<section class="sp-wrap">
  <div class="sp-notice" data-rv>
    <span class="s2-label">Support hours</span>
    <h2 class="s2-display">We’re here {{ strtolower($S::HOURS['standard']) }}.</h2>
    <p>{{ $S::HOURS['critical'] }}</p>
  </div>

  <div class="sp-two">
    <a class="sp-big" href="#topics" data-rv>
      <span class="sp-ic">@include('partials.icon', ['name' => 'list'])</span>
      <b class="s2-display">Help centre</b>
      <span>Step-by-step guides and answers for every module.</span>
      <em>Browse the topics →</em>
    </a>
    <a class="sp-big" href="{{ $site }}/support/request" data-rv>
      <span class="sp-ic">@include('partials.icon', ['name' => 'msg'])</span>
      <b class="s2-display">Raise a request</b>
      <span>Tell us what’s wrong or what you need. We’ll email you a link to follow it and see our replies.</span>
      <em>Contact support →</em>
    </a>
  </div>

  <div class="sp-cols">
    <div>
      <h2 class="sp-h" id="topics">Topics</h2>
      <div class="sp-topics">
        @foreach ($S::TOPICS as $k => [$name, $desc, $col])
          <a class="sp-topic" href="{{ $site }}/support/{{ $k }}" data-rv><i style="background:{{ $col }}"></i><b>{{ $name }}</b><span>{{ $desc }}</span><small>{{ count($S::inTopic($k)) }} articles</small></a>
        @endforeach
      </div>
    </div>
    <aside>
      <h2 class="sp-h">Popular articles</h2>
      <ul class="sp-list">
        @foreach ($S::POPULAR as $k)@php $a = $S::ARTICLES[$k]; @endphp
          <li><a href="{{ $site }}/support/{{ $a[0] }}/{{ $k }}"><span>{{ $S::TOPICS[$a[0]][0] }}</span>{{ $a[1] }}</a></li>
        @endforeach
      </ul>
    </aside>
  </div>
</section>
@endsection
