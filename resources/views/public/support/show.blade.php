@extends('layouts.site')
@section('title', 'Request ' . $s->ref . ' · Support · BookSuite')
@push('head')<meta name="robots" content="noindex">@endpush
@php $site = config('booksuite.site_url'); $fd = fn ($d) => \Carbon\Carbon::parse($d)->timezone('Europe/London')->format('j M Y, H:i'); @endphp
@section('content')
<section class="sp-wrap sp-page sp-narrow">
  <nav class="sp-crumbs"><a href="{{ $site }}/support">Support</a> / Request {{ $s->ref }}</nav>
  @if (session('ok'))<p class="sp-ok">{{ session('ok') }}</p>@endif
  <div class="sp-req-head">
    <h1 class="s2-display sp-title">{{ $s->subject }}</h1>
    <span class="sp-st st-{{ $s->status }}">{{ $s->statusLabel() }}</span>
  </div>
  <p class="sp-meta">Ref {{ $s->ref }} · {{ \App\Models\SupportRequest::PRIORITIES[$s->priority] ?? '' }}{{ $s->topic ? ' · ' . (\App\Support\SupportArticles::TOPICS[$s->topic][0] ?? '') : '' }} · raised {{ $fd($s->created_at) }}</p>
  <div class="sp-thread">
    <div class="sp-msg them"><b>{{ $s->name }}</b><small>{{ $fd($s->created_at) }}</small><p>{{ $s->message }}</p></div>
    @foreach ((array) $s->replies as $m)
      <div class="sp-msg {{ $m['from'] }}"><b>{{ $m['from'] === 'us' ? $m['name'] . ', BookSuite support' : $m['name'] }}</b><small>{{ $fd($m['at']) }}</small><p>{{ $m['text'] }}</p></div>
    @endforeach
  </div>
  @if ($s->status !== 'closed')
    <form method="post" action="{{ $site }}/support/requests/{{ $s->token }}" class="sp-form">@csrf
      <label><span>Add a reply</span><textarea name="text" rows="4" required maxlength="6000"></textarea></label>
      <label class="sp-check"><input type="checkbox" name="close" value="1"> This is sorted, close the request</label>
      <button class="s2-pill s2-pill-light">Send</button>
    </form>
  @else
    <p class="sp-meta">This request is closed. <a href="{{ $site }}/support/request">Raise a new one</a> if you need anything else.</p>
  @endif
</section>
@endsection
