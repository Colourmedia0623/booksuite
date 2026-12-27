@extends('layouts.app')
@section('title', __('Guests'))
@section('heading', __('Guests'))
@section('actions')
  @if (auth()->user()->can_($restaurant, 'manager'))<a class="btn btn-ghost" href="{{ route('app.guests.export', [$restaurant] + request()->query()) }}">@include('partials.icon', ['name' => 'download']) {{ __('Export CSV') }}</a>@endif
@endsection
@section('content')
<div class="segchips">
  <a class="{{ $segment === '' && count($f) === 0 ? 'on' : '' }}" href="{{ route('app.guests', $restaurant) }}">{{ __('Everyone') }}</a>
  @foreach (\App\Services\GuestSegments::PRESETS as $k => [$label, $x])<a class="{{ $segment === $k ? 'on' : '' }}" href="{{ route('app.guests', [$restaurant, 'segment' => $k]) }}">{{ $label }}</a>@endforeach
</div>
<form class="card" method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;padding:14px">
  @if ($segment)<input type="hidden" name="segment" value="{{ $segment }}">@endif
  <div style="position:relative;flex:1;min-width:220px"><input class="input" name="q" value="{{ $q }}" placeholder="{{ __('Search name, email or phone') }}"></div>
  <select class="input" name="tag" style="width:auto"><option value="">{{ __('All tags') }}</option>@foreach (\App\Models\Guest::TAGS as $t)<option @selected($tag === $t)>{{ $t }}</option>@endforeach</select>
  <select class="input" name="source" style="width:auto"><option value="">{{ __('Booked any way') }}</option>@foreach (\App\Models\Booking::SOURCES as $k => $l)<option value="{{ $k }}" @selected(($f['source'] ?? '') === $k)>{{ __('Booked via :v1', ['v1' => ($l)]) }}</option>@endforeach</select>
  <select class="input" name="recent" style="width:auto"><option value="">{{ __('Any time') }}</option>@foreach ([30 => 'Here in the last 30 days', 90 => 'Here in the last 3 months', 365 => 'Here in the last year'] as $k => $l)<option value="{{ $k }}" @selected((int) ($f['recent'] ?? 0) === $k)>{{ $l }}</option>@endforeach</select>
  <button class="btn btn-primary">{{ __('Search') }}</button>
  <span class="muted">{{ __(':v1 of :v2 guests', ['v1' => (number_format($found)), 'v2' => (number_format($total))]) }}</span>
</form>
<div class="card" style="margin-top:16px;padding:8px">
  <table class="dtable">
    <thead><tr><th>{{ __('Guest') }}</th><th>{{ __('Tags') }}</th><th>{{ __('Visits') }}</th><th>{{ __('Stays') }}</th><th>{{ __('No-shows') }}</th><th>{{ __('Last visit') }}</th></tr></thead>
    <tbody>
      @forelse ($guests as $g)
        <tr onclick="location.href='{{ route('app.guests.show', [$restaurant, $g]) }}'" style="cursor:pointer">
          <td><div class="row"><span class="avatar">{{ strtoupper(mb_substr($g->name, 0, 1)) }}</span><div><b>{{ $g->name }}</b><div class="muted" style="font-size:13px">{{ $g->email ?: $g->phone }}</div></div></div></td>
          <td>@foreach ($g->tags ?? [] as $t)<span class="tag tag-{{ $t }}">{{ $t }}</span> @endforeach</td>
          <td><b>{{ $g->visits }}</b></td>
          <td>{{ $g->stays_count ?: '' }}</td>
          <td>{!! $g->no_shows ? '<span class="badge badge-no_show">' . $g->no_shows . '</span>' : '0' !!}</td>
          <td>{{ $g->last_visit_at?->format(\App\Support\Region::fmt('j M Y')) ?? '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="muted" style="padding:30px;text-align:center">{{ __('No guests yet. Everyone who books is added here automatically.') }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
<div class="pager">{{ $guests->links('partials.pager') }}</div>
@endsection
