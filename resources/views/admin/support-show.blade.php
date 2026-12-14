@extends('layouts.bare')
@section('title', $s->ref . ' · Support')
@section('content')
@php $fd = fn ($d) => \Carbon\Carbon::parse($d)->timezone('Europe/London')->format('j M Y, H:i'); @endphp
<div style="max-width:860px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px"><a class="brand" href="{{ route('admin.support') }}">@include('partials.logo') Support requests</a>
    <a class="btn btn-ghost" href="{{ $s->url() }}" target="_blank" rel="noopener">Their view</a></div>
  @include('partials.flash')
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  <div class="card">
    <div class="row" style="justify-content:space-between;gap:10px;flex-wrap:wrap"><h2 style="margin:0">{{ $s->subject }}</h2>
      <form method="post" action="{{ route('admin.support.update', $s) }}">@csrf<select name="status" onchange="this.form.submit()">@foreach (\App\Models\SupportRequest::STATUSES as $k => $l)<option value="{{ $k }}" @selected($s->status === $k)>{{ $l }}</option>@endforeach</select></form></div>
    <p class="muted" style="margin:6px 0 0">{{ $s->ref }} · {{ \App\Models\SupportRequest::PRIORITIES[$s->priority] }} · {{ $s->name }} &lt;<a href="mailto:{{ $s->email }}">{{ $s->email }}</a>&gt;{{ $s->venue ? ' · ' . $s->venue : '' }}</p>
  </div>
  <div class="card"><b>{{ $s->name }}</b> <small class="muted">{{ $fd($s->created_at) }}</small><p style="white-space:pre-line;margin:8px 0 0">{{ $s->message }}</p></div>
  @foreach ((array) $s->replies as $m)
    <div class="card" style="{{ $m['from'] === 'us' ? 'background:#eef1e9' : '' }}"><b>{{ $m['from'] === 'us' ? $m['name'] . ' (BookSuite)' : $m['name'] }}</b> <small class="muted">{{ $fd($m['at']) }}</small><p style="white-space:pre-line;margin:8px 0 0">{{ $m['text'] }}</p></div>
  @endforeach
  <form class="card" method="post" action="{{ route('admin.support.update', $s) }}">@csrf
    <label class="field"><span>Reply to {{ $s->name }}</span><textarea name="text" rows="6" required maxlength="6000">Hi {{ strtok($s->name, ' ') }},

</textarea></label>
    <button class="btn btn-primary">Send reply</button>
  </form>
</div>
@endsection
