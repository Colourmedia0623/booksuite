@extends('layouts.app')
@section('title', $c->exists ? $c->name : 'New campaign')
@section('heading', $c->exists ? $c->name : 'New campaign')
@php $r = $restaurant; $s = (array) $c->segment; $sent = $c->exists && $c->status !== 'draft'; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.campaigns', $r) }}">{{ __('← Guest emails') }}</a>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
@if ($sent)<div class="notice">{{ __('This campaign has been :v1 :v2 to :v3 guests.', ['v1' => ($c->status === 'sending' ? 'sending since' : 'sent on'), 'v2' => (($c->started_at ?? $c->updated_at)->timezone($r->timezone)->format(\App\Support\Region::fmt('D j M Y, H:i'))), 'v3' => ($c->sent)]) }}</div>@endif
<div class="grid-2" style="gap:18px;align-items:start">
  <form class="card" method="post" action="{{ $c->exists ? route('app.campaigns.save', [$r, $c]) : route('app.campaigns.store', $r) }}">@csrf
    <fieldset @disabled($sent) style="border:0;padding:0;margin:0">
    <label class="field"><span>{{ __('Name') }} <small>{{ __('(for you)') }}</small></span><input name="name" required maxlength="120" value="{{ old('name', $c->name) }}" placeholder="{{ __('e.g. Christmas menu launch') }}"></label>
    @include('app.campaigns.words', ['c' => $c])
    <h3 style="margin:14px 0 6px">{{ __('Who gets it') }}</h3>
    <p class="muted" style="font-size:13px;margin:0 0 8px">{{ __('Only guests who’ve said yes to news, with these filters on top.') }}</p>
    <div class="grid-2">
      <label class="field"><span>{{ __('Group') }}</span><select name="segment"><option value="">{{ __('All guests happy to hear news') }}</option>@foreach (\App\Services\GuestSegments::PRESETS as $k => [$label, $x])@if ($k !== 'news')<option value="{{ $k }}" @selected(collect($x)->every(fn ($v, $kk) => ($s[$kk] ?? null) == $v))>{{ $label }}</option>@endif @endforeach</select></label>
      <label class="field"><span>{{ __('Tag') }}</span><select name="tag"><option value="">{{ __('Any') }}</option>@foreach (\App\Models\Guest::TAGS as $t)<option @selected(($s['tag'] ?? '') === $t)>{{ $t }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Booked via') }}</span><select name="source"><option value="">{{ __('Any way') }}</option>@foreach (\App\Models\Booking::SOURCES as $k => $l)<option value="{{ $k }}" @selected(($s['source'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Here in the last (days)') }}</span><input type="number" name="recent" min="0" max="3650" value="{{ $s['recent'] ?? '' }}"></label>
    </div>
    </fieldset>
    @unless ($sent)
    <div class="row" style="gap:8px;flex-wrap:wrap;margin-top:6px"><button class="btn btn-primary">{{ __('Save') }}</button><button class="btn btn-ghost" name="then" value="test">{{ __('Save and send me a test') }}</button></div>
    @endunless
  </form>
  <div>
    @if ($c->exists && ! $sent)
      <div class="card"><h2>{{ __('Ready to send?') }}</h2>
        <p style="font-size:18px;margin:4px 0 12px"><b>{{ number_format($count) }}</b> {{ __(':v1 will get it.', ['v1' => ($count === 1 ? 'guest' : 'guests')]) }}</p>
        <form method="post" action="{{ route('app.campaigns.start', [$r, $c]) }}" onsubmit="return confirm('Send this to {{ $count }} guests now? It can’t be unsent.')">@csrf<button class="btn btn-primary" @disabled(! $count)>{{ __('Send now') }}</button></form>
        <form method="post" action="{{ route('app.campaigns.delete', [$r, $c]) }}" style="margin-top:10px" onsubmit="return confirm('Delete this draft?')">@csrf<button class="linkish">{{ __('Delete draft') }}</button></form>
      </div>
    @endif
    <div class="card"><h2>{{ __('Tips') }}</h2><ul class="muted" style="font-size:14px;padding-left:18px;margin:0">
      <li>{{ __('Short and personal works best: one thing to tell them, one button.') }}</li>
      <li>{{ __('Pair it with a promo code from Offers & packages to see what it brings in.') }}</li>
      <li>{{ __('Send yourself a test first to check how it looks.') }}</li>
    </ul></div>
  </div>
</div>
@endsection
