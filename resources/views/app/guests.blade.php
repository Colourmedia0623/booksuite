@extends('layouts.app')
@section('title', 'Guests')
@section('heading', 'Guests')
@section('actions')
  @if (auth()->user()->can_($restaurant, 'manager'))<a class="btn btn-ghost" href="{{ route('app.guests.export', $restaurant) }}">@include('partials.icon', ['name' => 'download']) Export CSV</a>@endif
@endsection
@section('content')
<form class="card" method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;padding:14px">
  <div style="position:relative;flex:1;min-width:220px"><input class="input" name="q" value="{{ $q }}" placeholder="Search name, email or phone" style="padding-left:40px"><span style="position:absolute;left:13px;top:12px;color:var(--ink-3)">@include('partials.icon', ['name' => 'search'])</span></div>
  <select class="input" name="tag" style="width:auto"><option value="">All tags</option>@foreach (\App\Models\Guest::TAGS as $t)<option @selected($tag === $t)>{{ $t }}</option>@endforeach</select>
  <button class="btn btn-primary">Search</button>
  <span class="muted">{{ number_format($total) }} guests</span>
</form>
<div class="card" style="margin-top:16px;padding:8px">
  <table class="dtable">
    <thead><tr><th>Guest</th><th>Tags</th><th>Visits</th><th>No-shows</th><th>Last visit</th></tr></thead>
    <tbody>
      @forelse ($guests as $g)
        <tr onclick="location.href='{{ route('app.guests.show', [$restaurant, $g]) }}'" style="cursor:pointer">
          <td><div class="row"><span class="avatar">{{ strtoupper(mb_substr($g->name, 0, 1)) }}</span><div><b>{{ $g->name }}</b><div class="muted" style="font-size:13px">{{ $g->email ?: $g->phone }}</div></div></div></td>
          <td>@foreach ($g->tags ?? [] as $t)<span class="tag tag-{{ $t }}">{{ $t }}</span> @endforeach</td>
          <td><b>{{ $g->visits }}</b></td>
          <td>{!! $g->no_shows ? '<span class="badge badge-no_show">' . $g->no_shows . '</span>' : '0' !!}</td>
          <td>{{ $g->last_visit_at?->format(\App\Support\Region::fmt('j M Y')) ?? '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="5" class="muted" style="padding:30px;text-align:center">No guests yet. Everyone who books is added here automatically.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
<div class="pager">{{ $guests->links('partials.pager') }}</div>
@endsection
