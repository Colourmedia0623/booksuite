@extends('group.layout')
@section('group')
<div class="grid-2" style="gap:18px;align-items:start">
  <form class="card" method="post" action="{{ route('group.menus.copy', $group) }}">@csrf
    <h2>Share a menu with other sites</h2>
    <p class="muted" style="margin-top:-4px;font-size:13.5px">Write a menu once and send it to every site. Change prices or dishes at one site afterwards if you need to.</p>
    <label class="field"><span>Menu</span><select name="menu" required>
      @foreach ($sites as $s)<optgroup label="{{ $s->name }}">@foreach ($s->menus as $mn)<option value="{{ $mn->id }}">{{ $mn->name }}</option>@endforeach</optgroup>@endforeach
    </select></label>
    <p style="margin:6px 0 4px;font-weight:700;font-size:13.5px">Send it to</p>
    @foreach ($sites as $s)<label class="switch"><input type="checkbox" name="to[]" value="{{ $s->id }}"> {{ $s->name }}</label>@endforeach
    <div class="seg" style="margin-top:10px"><label><input type="radio" name="mode" value="replace" checked> Update the menu with the same name there</label><label><input type="radio" name="mode" value="add"> Add it as another menu</label></div>
    <button class="btn btn-primary" style="margin-top:8px">Send menu</button>
  </form>
  <div class="card">
    <h2>Menus at each site</h2>
    @foreach ($sites as $s)
      <p style="margin:10px 0 4px"><a href="{{ route('app.menu', $s) }}"><b>{{ $s->name }}</b></a></p>
      <p class="muted" style="margin:0;font-size:13.5px">{{ $s->menus->pluck('name')->implode(' · ') ?: 'No menus yet' }}</p>
    @endforeach
  </div>
</div>
@endsection
