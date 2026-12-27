@extends('layouts.app')
@section('title', __('Reading your menu'))
@section('heading', __('Menu'))
@section('content')
@php $r = $restaurant; $state = $st['state'] ?? 'gone'; @endphp
<div class="card" style="max-width:620px;margin:20px auto;text-align:center;padding:36px 28px" data-import="{{ route('app.menu.import.show', [$r, $id]) }}">
  @if ($state === 'reading')
    <div class="mi-spin" aria-hidden="true"></div>
    <h2>{{ __('Reading your menu…') }}</h2>
    <p class="muted">{{ __(':v1: we’re typing in each section and dish. A long menu can take a minute or two. You can leave this page; the menu will be waiting under Menu when it’s done.', ['v1' => ($st['file'] ?? 'Your file')]) }}</p>
  @elseif ($state === 'failed')
    <h2>{{ __('We couldn’t read that menu') }}</h2>
    <p class="muted">{{ $st['message'] ?? '' }}</p>
    <p><a class="btn btn-primary" href="{{ route('app.menu', $r) }}">{{ __('Back to Menu') }}</a></p>
  @else
    <h2>{{ __('That upload has finished') }}</h2>
    <p class="muted">{{ __('Have a look under Menu. If it isn’t there, please upload it again.') }}</p>
    <p><a class="btn btn-primary" href="{{ route('app.menu', $r) }}">{{ __('Back to Menu') }}</a></p>
  @endif
</div>
<style>.mi-spin{width:42px;height:42px;margin:0 auto 16px;border:4px solid var(--line,#e4e0d6);border-top-color:var(--brand,#5f6b50);border-radius:50%;animation:mispin 1s linear infinite}@keyframes mispin{to{transform:rotate(360deg)}}</style>
@if ($state === 'reading')
<script>
(function () {
  var box = document.querySelector('[data-import]'), tries = 0;
  (function poll() {
    if (++tries > 200) return;
    fetch(box.getAttribute('data-import'), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (s) { if (s.state === 'reading') setTimeout(poll, 3000); else location.reload(); })
      .catch(function () { setTimeout(poll, 5000); });
  })();
})();
</script>
@endif
@endsection
