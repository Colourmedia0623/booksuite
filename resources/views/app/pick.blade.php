@extends('layouts.bare')
@section('title', 'Your restaurants')
@section('content')
<div style="max-width:640px;margin:60px auto;padding:0 16px">
  <a class="brand" href="/">@include('partials.logo') BookSuite</a>
  <h1>Your restaurants</h1>
  @include('partials.flash')
  @forelse ($list as $r)
    <a class="card row" href="{{ route('app.diary', $r) }}" style="text-decoration:none;color:inherit;margin-bottom:12px">
      <span class="avatar">{{ strtoupper(mb_substr($r->name, 0, 1)) }}</span>
      <div style="flex:1"><b>{{ $r->name }}</b><div class="muted">{{ $r->town }}</div></div>@include('partials.icon', ['name' => 'right'])
    </a>
  @empty
    <div class="card"><p>You’re not part of a restaurant yet. Ask the owner to add you, or set up your own.</p></div>
  @endforelse
  <p style="margin-top:20px;display:flex;gap:10px"><a class="btn btn-soft" href="{{ route('app.new') }}">@include('partials.icon', ['name' => 'plus']) Add a restaurant</a>
  <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost">Log out</button></form></p>
</div>
@endsection
