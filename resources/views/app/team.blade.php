@extends('layouts.app')
@section('title', __('Team'))
@section('heading', __('Team'))
@section('content')
@php $r = $restaurant; $isOwner = auth()->user()->can_($r, 'owner'); @endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    <div class="card" style="padding:8px">
      <table class="dtable">
        <thead><tr><th>{{ __('Person') }}</th><th>{{ __('Role') }}</th><th></th></tr></thead>
        @foreach ($people as $p)
          <tr>
            <td><div class="row"><span class="avatar">{{ strtoupper(mb_substr($p->name, 0, 1)) }}</span><div><b>{{ $p->name }}</b><div class="muted" style="font-size:13px">{{ $p->email }}</div></div></div></td>
            <td>
              <form method="post" action="{{ route('app.team.role', [$r, $p]) }}" class="row">@csrf
                <select class="input" name="role" style="width:auto;height:36px" onchange="this.form.submit()" @disabled($p->pivot->role === 'owner' && ! $isOwner)>
                  @foreach (['staff' => 'Staff', 'manager' => 'Manager', 'owner' => 'Owner'] as $k => $v)<option value="{{ $k }}" @selected($p->pivot->role === $k) @disabled($k === 'owner' && ! $isOwner)>{{ $v }}</option>@endforeach
                </select>
              </form>
            </td>
            <td style="text-align:right">@if ($p->id !== auth()->id())<form method="post" action="{{ route('app.team.remove', [$r, $p]) }}" data-confirm="Remove {{ $p->name }} from {{ $r->name }}?">@csrf<button class="btn btn-ghost btn-sm">{{ __('Remove') }}</button></form>@endif</td>
          </tr>
        @endforeach
      </table>
    </div>
    <form class="card" method="post" action="{{ route('app.team', $r) }}">@csrf
      <h2>{{ __('Add someone') }}</h2>
      <div class="grid-3">
        <label class="field"><span>{{ __('Name') }}</span><input name="name" required></label>
        <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" required></label>
        <label class="field"><span>{{ __('Role') }}</span><select name="role"><option value="staff">{{ __('Staff') }}</option><option value="manager">{{ __('Manager') }}</option>@if ($isOwner)<option value="owner">{{ __('Owner') }}</option>@endif</select></label>
      </div>
      <p class="muted" style="font-size:13px"><b>{{ __('Staff') }}</b> {{ __('run the calendar, floor plan and guests.') }} <b>{{ __('Managers') }}</b> {{ __('also change tables, hours, settings and the team.') }} <b>{{ __('Owners') }}</b> {{ __('also handle billing.') }}</p>
      <button class="btn btn-primary">{{ __('Add and email them') }}</button>
    </form>
  </div>
</div>
@endsection
