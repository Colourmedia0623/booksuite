@extends('layouts.app')
@section('title', __('Upgrade'))
@section('heading', $feature)
@section('content')
<div class="card" style="max-width:620px">
  @if ($switchedOff ?? false)
    <h2>{{ __(':v1 is switched off for :v2', ['v1' => ($feature), 'v2' => ($restaurant->name)]) }}</h2>
    <p>{{ __('To use it, please contact us at') }} <a href="mailto:{{ config('booksuite.company.email') }}">{{ config('booksuite.company.email') }}</a>.</p>
  @elseif ($bolton ?? false)
    <h2>{{ $feature === 'The AI assistant' ? $feature . ' is an extra' : $feature . (str_contains($feature, 'modules') ? ' are' : ' is') . ' not switched on' }}</h2>
    <p>{{ $feature === 'The AI assistant' ? __('It answers guests in your website chat (and by text, if you like) using your own menus, hours, rooms and policies, checks real table times and rooms, and hands anything tricky to your team in the inbox.') : ($blurb ?? '') }}</p>
    <p>{{ __('To add it to :v1, contact us at', ['v1' => ($restaurant->name)]) }} <a href="mailto:{{ config('booksuite.company.email') }}">{{ config('booksuite.company.email') }}</a>.</p>
  @else
  <h2>{{ __(':v1 is part of the :v2 plan', ['v1' => ($feature), 'v2' => ($plan)]) }}</h2>
  <p>{{ __(':v1 is on the :v2 plan. Move up to :v3 to use this.', ['v1' => ($restaurant->name), 'v2' => (config('booksuite.plans.' . $restaurant->plan() . '.name')), 'v3' => ($plan)]) }}</p>
  @if ($role === 'owner')<a class="btn btn-primary" href="{{ route('app.billing', $restaurant) }}">{{ __('See plans') }}</a>@else<p class="muted">{{ __('Ask the restaurant’s owner to change the plan.') }}</p>@endif
  @endif
</div>
@endsection
