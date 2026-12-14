@extends('layouts.site')
@section('title', $a[1] . ' · Support · BookSuite')
@section('description', $a[2])
@php $site = config('booksuite.site_url'); @endphp
@section('content')
<section class="sp-wrap sp-page">
  <nav class="sp-crumbs"><a href="{{ $site }}/support">Support</a> / <a href="{{ $site }}/support/{{ $t['slug'] }}">{{ $t[0] }}</a></nav>
  <div class="sp-art">
    <article>
      <h1 class="s2-display sp-title">{{ $a[1] }}</h1>
      <p class="sp-lead">{{ $a[2] }}</p>
      <ol class="sp-steps">@foreach ($a[3] as $step)<li>{{ $step }}</li>@endforeach</ol>
      @foreach ($a[4] as $tip)<p class="sp-tip"><b>Tip.</b> {{ $tip }}</p>@endforeach
      <div class="sp-helpful" data-helpful><span>Did this answer your question?</span><button type="button" data-yes>Yes</button><a href="{{ $site }}/support/request?topic={{ $t['slug'] }}">No, ask the team</a><em hidden>Thanks.</em></div>
    </article>
    <aside>
      <h2 class="sp-h">More in {{ $t[0] }}</h2>
      <ul class="sp-list">@foreach ($more as $k => $m)<li><a href="{{ $site }}/support/{{ $t['slug'] }}/{{ $k }}">{{ $m[1] }}</a></li>@endforeach</ul>
    </aside>
  </div>
  @include('public.support.still')
</section>
@endsection
