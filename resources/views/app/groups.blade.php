@extends('layouts.app')
@section('title', __('Groups'))
@section('heading', __('Group enquiries'))
@php $r = $restaurant; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('public.groups', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('Your enquiry form') }}</a>@endsection
@section('content')
<div class="menu-tabs">
  @foreach (['open' => 'To do', 'booked' => 'Booked', 'lost' => 'Not going ahead'] as $k => $label)
    @php $n = $k === 'open' ? ($counts['new'] ?? 0) + ($counts['replied'] ?? 0) : ($counts[$k] ?? 0); @endphp
    <a href="{{ route('app.groups', [$r, 'status' => $k]) }}" class="{{ $status === $k ? 'on' : '' }}">{{ $label }} ({{ $n }})</a>
  @endforeach
</div>
<div class="card" style="padding:8px">
  @if ($list->isEmpty())
    <p class="muted" style="padding:14px;margin:0">{{ $status === 'open' ? __('No enquiries waiting. Guests can send one from your booking page (“Send a group enquiry”).') : __('Nothing here yet.') }}</p>
  @else
    <table class="dtable">
      <thead><tr><th>{{ __('When') }}</th><th>{{ __('Group') }}</th><th>{{ __('From') }}</th><th>{{ __('Status') }}</th></tr></thead>
      @foreach ($list as $e)
        <tr>
          <td><a href="{{ route('app.groups.show', [$r, $e]) }}"><b>{{ $e->date->format(\App\Support\Region::fmt('D j M')) }}</b></a>@if ($e->time)<br><small class="muted">{{ $e->time }}</small>@endif</td>
          <td><b>{{ __(':v1 people', ['v1' => ($e->party)]) }}</b>@if ($e->occasion)<br><small class="muted">{{ $e->occasion }}</small>@endif</td>
          <td>{{ $e->name }}<br><small class="muted">{{ __('received :v1', ['v1' => ($e->created_at->diffForHumans())]) }}</small></td>
          <td><span class="badge badge-{{ ['new' => 'pending', 'replied' => 'arrived', 'booked' => 'confirmed', 'lost' => 'cancelled'][$e->status] }}">{{ $e->statusLabel() }}</span></td>
        </tr>
      @endforeach
    </table>
    <div class="pager">{{ $list->links('partials.pager') }}</div>
  @endif
</div>
@endsection
