@extends('layouts.bare')
@section('title', __('Your businesses'))
@section('content')
<div style="max-width:680px;margin:60px auto;padding:0 16px">
  <a class="brand" href="/">@include('partials.logo') {{ __('BookSuite') }}</a>
  <h1>{{ __('Your businesses') }}</h1>
  @include('partials.flash')
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  @php $byGroup = $list->groupBy(fn ($r) => (int) $r->group_id); @endphp
  @foreach ($groups as $g)
    <div class="pickgroup"><h2 style="margin:0">{{ $g->name }}</h2><a class="btn btn-soft btn-sm" href="{{ route('group.show', $g) }}">@include('partials.icon', ['name' => 'chart']) {{ __('Group overview') }}</a></div>
    @foreach ($byGroup->get($g->id, collect()) as $r)
      <a class="card row" href="{{ route('app.diary', $r) }}" style="text-decoration:none;color:inherit;margin-bottom:10px">
        <span class="avatar">{{ strtoupper(mb_substr($r->name, 0, 1)) }}</span>
        <div style="flex:1"><b>{{ $r->name }}</b><div class="muted">{{ $r->town }}</div></div>@include('partials.icon', ['name' => 'right'])
      </a>
    @endforeach
  @endforeach
  @php $rest = $list->reject(fn ($r) => $r->group_id && $groups->contains('id', $r->group_id)); @endphp
  @if ($groups->count() && $rest->count())<h2 style="margin:26px 0 10px">{{ __('Other businesses') }}</h2>@endif
  @forelse ($rest as $r)
    <a class="card row" href="{{ route('app.diary', $r) }}" style="text-decoration:none;color:inherit;margin-bottom:10px">
      <span class="avatar">{{ strtoupper(mb_substr($r->name, 0, 1)) }}</span>
      <div style="flex:1"><b>{{ $r->name }}</b><div class="muted">{{ $r->town }}</div></div>@include('partials.icon', ['name' => 'right'])
    </a>
  @empty
    @if ($groups->isEmpty())<div class="card"><p>{{ __('You’re not part of a business yet. Ask the owner to add you, or set up your own.') }}</p></div>@endif
  @endforelse

  @if ($ownable->count())
    <details class="card" style="margin-top:22px">
      <summary style="cursor:pointer;font-weight:700">{{ __('Run more than one business? Make them a group') }}</summary>
      <p class="muted" style="font-size:13.5px">{{ __('See every site’s bookings and takings on one page, open new sites by copying one you already run, share menus, and give managers access to every site at once. Each restaurant keeps its own plan.') }}</p>
      <form method="post" action="{{ route('group.create') }}">@csrf
        <label class="field"><span>{{ __('Group name') }}</span><input name="name" maxlength="120" required placeholder="{{ __('e.g. Larch & Lantern Group') }}"></label>
        @foreach ($ownable as $r)<label class="switch"><input type="checkbox" name="restaurants[]" value="{{ $r->id }}" checked> {{ $r->name }}</label>@endforeach
        <button class="btn btn-primary" style="margin-top:10px">{{ __('Create group') }}</button>
      </form>
    </details>
  @endif

  <p style="margin-top:20px;display:flex;gap:10px"><a class="btn btn-soft" href="{{ route('app.new') }}">@include('partials.icon', ['name' => 'plus']) {{ __('Add a business') }}</a>
  <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost">{{ __('Log out') }}</button></form></p>
</div>
@endsection
