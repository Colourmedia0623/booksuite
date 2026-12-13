@extends('layouts.bare')
@section('title', $group->name)
@section('bodyclass', 'grouppage')
@section('content')
<div class="gwrap">
  <header class="ghead">
    <a class="brand" href="{{ route('app') }}">@include('partials.logo') BookSuite</a>
    <div class="gtitle"><small>Restaurant group</small><b>{{ $group->name }}</b></div>
    <nav class="tabs">
      <a class="{{ request()->routeIs('group.show') ? 'on' : '' }}" href="{{ route('group.show', $group) }}">Today</a>
      <a class="{{ request()->routeIs('group.reports') ? 'on' : '' }}" href="{{ route('group.reports', $group) }}">Reports</a>
      <a class="{{ request()->routeIs('group.menus') ? 'on' : '' }}" href="{{ route('group.menus', $group) }}">Menus</a>
      @if ($role === 'owner')<a class="{{ request()->routeIs('group.sites') ? 'on' : '' }}" href="{{ route('group.sites', $group) }}">Sites</a>@endif
      <a class="{{ request()->routeIs('group.team') ? 'on' : '' }}" href="{{ route('group.team', $group) }}">Team</a>
    </nav>
    <a class="btn btn-ghost btn-sm" href="{{ route('app') }}">All restaurants</a>
  </header>
  @include('partials.flash')
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  @yield('group')
</div>
@endsection
