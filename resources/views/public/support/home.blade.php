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
    <h2 class="s2-display">We’re here {{ $S::HOURS['standard'] }}.</h2>
    @if ($ph = config('booksuite.company.phone'))<p>Call us on <a href="tel:+44{{ ltrim(preg_replace('/\D/', '', $ph), '0') }}"><b>{{ $ph }}</b></a>, or raise a request below.</p>@endif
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

  <div class="sp-remote" id="remote" data-rv>
    <div class="sp-remote-t">
      <span class="s2-label">Remote help</span>
      <h2 class="s2-display">Let us see your screen</h2>
      <p>If it’s easier to show us, we can look at your screen with TeamViewer QuickSupport while we’re on the phone with you (call {{ config('booksuite.company.phone') }}). It’s free, there’s nothing to install, and we can only connect when you give us the code it shows you.</p>
      <ol class="sp-steps">
        <li><b>Download QuickSupport</b> for Windows or Mac using the buttons. It downloads straight from TeamViewer.</li>
        <li><b>Open it.</b> On a Mac, allow screen sharing when it asks.</li>
        <li><b>Read us your ID or session code</b> while we’re on the call, then accept when we connect. You can end the session at any time.</li>
      </ol>
      <p class="sp-safe">Only share the code with BookSuite support while you’re speaking to us. We will never call you out of the blue and ask for it.</p>
    </div>
    <div class="sp-remote-b">
      <b>Free download, straight from TeamViewer</b>
      {{-- Official TeamViewer links: the file always comes from TeamViewer, never from us. --}}
      <a class="s2-pill s2-pill-dark" href="https://download.teamviewer.com/download/TeamViewerQS.exe" rel="noopener nofollow">Download for Windows</a>
      <a class="s2-pill s2-pill-dark" href="https://download.teamviewer.com/download/TeamViewerQS.dmg" rel="noopener nofollow">Download for Mac</a>
      <small>On a phone or tablet, get “TeamViewer QuickSupport” from the App Store or Google Play. Other computers: <a href="https://www.teamviewer.com/en/download/" target="_blank" rel="noopener">TeamViewer’s download page</a>.</small>
    </div>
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
