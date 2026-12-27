{{-- The pages for one event: what's included, floor plan, guests and seating, the event order, and the client's portal. --}}
@php $wd = $f->isWedding(); $here = fn ($n) => request()->routeIs($n) ? 'on' : ''; $gc = $f->guestList()->count(); @endphp
<nav class="fn-tabs {{ $wd ? 'wd-tabs' : '' }}" aria-label="{{ $f->title }}">
  <a class="{{ $here('app.functions.show') }}" href="{{ route('app.functions.show', [$r, $f]) }}">@include('partials.icon', ['name' => 'list']) {{ $wd ? __('The wedding') : __('Booking') }}</a>
  <a class="{{ $here('app.functions.floor') }}" href="{{ route('app.functions.floor', [$r, $f]) }}">@include('partials.icon', ['name' => 'floor']) {{ __('Floor plan') }} @if ($n = count($f->tables()))<em>{{ __(':v1 tables', ['v1' => ($n)]) }}</em>@endif</a>
  <a class="{{ $here('app.functions.guests') }}" href="{{ route('app.functions.guests', [$r, $f]) }}">@include('partials.icon', ['name' => 'users']) {{ __('Guests & seating') }} @if ($gc)<em>{{ $gc }}</em>@endif</a>
  <a href="{{ route('app.functions.sheet', [$r, $f]) }}" target="_blank">@include('partials.icon', ['name' => 'print']) {{ __('Event order (BEO)') }}</a>
  <a href="{{ $f->proposalUrl() }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ $wd ? __('Couple’s portal') : __('Client’s portal') }} ↗</a>
</nav>
