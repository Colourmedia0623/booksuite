@extends('layouts.site')
@section('title', $t[0] . ' · Support · BookSuite')
@section('description', $t[1])
@php $site = config('booksuite.site_url'); @endphp
@section('content')
<section class="sp-wrap sp-page">
  <nav class="sp-crumbs"><a href="{{ $site }}/support">Support</a> / {{ $t[0] }}</nav>
  <h1 class="s2-display sp-title">{{ $t[0] }}</h1>
  <p class="sp-lead">{{ $t[1] }}</p>
  @include('public.support.search')
  <div class="sp-articles">
    @foreach ($articles as $k => $a)
      <a href="{{ $site }}/support/{{ $t['slug'] }}/{{ $k }}" data-rv><b>{{ $a[1] }}</b><span>{{ $a[2] }}</span><em>→</em></a>
    @endforeach
  </div>
  @include('public.support.still')
</section>
@endsection
