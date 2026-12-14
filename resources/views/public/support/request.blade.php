@extends('layouts.site')
@section('title', 'Raise a request · Support · BookSuite')
@php $site = config('booksuite.site_url'); $S = \App\Support\SupportArticles::class; @endphp
@section('content')
<section class="sp-wrap sp-page sp-narrow">
  <nav class="sp-crumbs"><a href="{{ $site }}/support">Support</a> / Raise a request</nav>
  <h1 class="s2-display sp-title">Raise a request</h1>
  <p class="sp-lead">Tell us as much as you can. We’ll email you a link where you can follow your request and read our replies.</p>
  @if ($errors->any())<p class="sp-err">{{ $errors->first() }}</p>@endif
  <form method="post" action="{{ $site }}/support/request" class="sp-form">@csrf
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <fieldset class="sp-pri"><legend>How urgent is it?</legend>
      @foreach (\App\Models\SupportRequest::PRIORITIES as $k => $l)
        <label><input type="radio" name="priority" value="{{ $k }}" @checked(old('priority', $priority ?: 'normal') === $k) required><span><b>{{ $l }}</b><small>{{ ['critical' => 'We can’t take bookings or payments', 'normal' => 'Something is wrong but we can work', 'question' => 'How do I…?'][$k] }}</small></span></label>
      @endforeach
    </fieldset>
    <div class="sp-grid2">
      <label><span>Your name</span><input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"></label>
      <label><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email"></label>
    </div>
    <div class="sp-grid2">
      <label><span>Venue <small>(optional)</small></span><input name="venue" value="{{ old('venue') }}" maxlength="160"></label>
      <label><span>Which part of BookSuite?</span><select name="topic"><option value="">Not sure</option>@foreach ($S::TOPICS as $k => [$n])<option value="{{ $k }}" @selected(old('topic', $topic) === $k)>{{ $n }}</option>@endforeach</select></label>
    </div>
    <label><span>Subject</span><input name="subject" value="{{ old('subject') }}" required maxlength="160" placeholder="e.g. Deposits not showing on bookings"></label>
    <label><span>What’s happening?</span><textarea name="message" rows="7" required maxlength="6000" placeholder="What you did, what you expected, and what happened instead. Dates, booking references and screenshots help.">{{ old('message') }}</textarea></label>
    <p class="sp-small">Please don’t include passwords or card numbers. We’ll never ask for them. <a href="{{ $site }}/privacy">Privacy</a></p>
    <button class="s2-pill s2-pill-light">Send request</button>
  </form>
</section>
@endsection
