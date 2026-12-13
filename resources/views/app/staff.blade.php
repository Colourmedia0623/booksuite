@extends('layouts.app')
@section('title', 'Staff')
@section('heading', 'Staff')
@php $r = $restaurant; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.rota', $r) }}">Rota</a> <a class="btn btn-ghost" href="{{ route('app.till.staff', $r) }}">Till PINs</a>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="margin-top:-6px;max-width:780px">Everyone who works here, with their contact details, when they can work and their time off. Only managers can see this page. Till PINs are set in Till → Staff.</p>
<div class="grid-2" style="gap:18px;align-items:start">
  <div class="card" style="padding:8px">
    <table class="dtable">
      <thead><tr><th>Name</th><th>Job</th><th>Phone</th><th>Coming up</th></tr></thead>
      @forelse ($staff as $p)
        <tr style="{{ $p->active ? '' : 'opacity:.55' }}">
          <td><a href="{{ route('app.staff.show', [$r, $p]) }}"><b>{{ $p->name }}</b></a>@unless ($p->active)<small class="muted"> · left</small>@endunless<div class="muted" style="font-size:12.5px">{{ $p->till ? 'Uses the till' . ($p->role === 'manager' ? ' (manager)' : '') : 'Rota only' }}{{ $p->in_tips ? ' · shares tips' : '' }}</div></td>
          <td>{{ $p->job ?: '–' }}</td>
          <td>{{ $p->phone ?: '–' }}</td>
          <td style="font-size:13px">@foreach ($off[$p->id] ?? [] as $a){{ $a->label() }} {{ $a->date_from->format(\App\Support\Region::fmt('j M')) }}{{ $a->date_to->ne($a->date_from) ? '–' . $a->date_to->format(\App\Support\Region::fmt('j M')) : '' }}@if (! $loop->last)<br>@endif @endforeach</td>
        </tr>
      @empty
        <tr><td colspan="4" class="muted">Nobody yet. Add your team on the right.</td></tr>
      @endforelse
    </table>
  </div>
  <form class="card" method="post" action="{{ route('app.staff.store', $r) }}">@csrf
    <h2>Add someone</h2>
    <label class="field"><span>Name</span><input name="name" maxlength="60" required></label>
    <div class="grid-2">
      <label class="field"><span>Job</span><input name="job" maxlength="40" placeholder="e.g. Chef, Server, Bar" list="jobs"></label>
      <label class="field"><span>Start date</span><input type="date" name="start_date"></label>
    </div>
    <datalist id="jobs">@foreach (['Manager', 'Supervisor', 'Head chef', 'Chef', 'Kitchen porter', 'Server', 'Bar', 'Host', 'Barista', 'Runner'] as $j)<option value="{{ $j }}">@endforeach</datalist>
    <div class="grid-2">
      <label class="field"><span>Mobile</span><input name="phone" type="tel" maxlength="40"></label>
      <label class="field"><span>Email</span><input name="email" type="email" maxlength="190"></label>
    </div>
    <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="in_tips" value="1" checked> Shares in tips and service charge</label>
    <button class="btn btn-primary">Add</button>
  </form>
</div>
@endsection
