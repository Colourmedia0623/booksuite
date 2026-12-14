@extends('layouts.bare')
@section('title', 'Support requests')
@section('content')
<div style="max-width:1100px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px"><a class="brand" href="{{ route('admin.dashboard') }}">@include('partials.logo') Support requests</a>
    <span class="row"><a class="btn btn-ghost" href="{{ config('booksuite.site_url') }}/support" target="_blank" rel="noopener">Support centre</a><a class="btn btn-ghost" href="{{ route('admin.dashboard') }}">Business dashboard</a></span></div>
  @include('partials.flash')
  <nav class="tabs desk-tabs" style="margin-bottom:14px">@foreach (['open' => 'To answer (' . $openCount . ')', 'answered' => 'Answered', 'closed' => 'Closed', 'all' => 'All'] as $k => $l)<a class="{{ $tab === $k ? 'on' : '' }}" href="{{ route('admin.support', ['tab' => $k]) }}">{{ $l }}</a>@endforeach</nav>
  <div class="card" style="padding:8px">
    <table class="dtable">
      <thead><tr><th>Request</th><th>From</th><th>Priority</th><th>Status</th><th>Updated</th></tr></thead>
      @forelse ($list as $s)
        <tr>
          <td><a href="{{ route('admin.support.show', $s) }}"><b>{{ $s->subject }}</b></a><div class="muted" style="font-size:12.5px">{{ $s->ref }}{{ $s->topic ? ' · ' . (\App\Support\SupportArticles::TOPICS[$s->topic][0] ?? '') : '' }}</div></td>
          <td>{{ $s->name }}<div class="muted" style="font-size:12.5px">{{ $s->email }}{{ $s->venue ? ' · ' . $s->venue : '' }}</div></td>
          <td>@if ($s->priority === 'critical')<span class="badge badge-cancelled">Business critical</span>@else{{ \App\Models\SupportRequest::PRIORITIES[$s->priority] }}@endif</td>
          <td>{{ $s->statusLabel() }}</td>
          <td style="white-space:nowrap">{{ $s->updated_at->timezone('Europe/London')->format('j M, H:i') }}</td>
        </tr>
      @empty
        <tr><td colspan="5" class="muted">Nothing here.</td></tr>
      @endforelse
    </table>
    {{ $list->links() }}
  </div>
</div>
@endsection
