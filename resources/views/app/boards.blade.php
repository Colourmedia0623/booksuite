@extends('layouts.app')
@section('title', __('Menu screens'))
@section('heading', __('Menu screens'))
@php use App\Models\{MenuBoard, MenuPrint}; $r = $restaurant; @endphp
@section('content')
<p class="muted" style="max-width:760px;margin-top:-6px">{{ __('Show your menu on TVs above the counter: one screen or a row of up to six. Each screen has its own link: open it in the TV’s web browser (or on a stick or box plugged into it) and it fills the screen. Prices and sold-out dishes update by themselves.') }}</p>
@if ($boards->isNotEmpty())
  <div class="card" style="padding:8px">
    <table class="dtable">
      <thead><tr><th>{{ __('Menu screens') }}</th><th>{{ __('Look') }}</th><th>{{ __('Screens') }}</th><th>{{ __('Changed') }}</th><th></th></tr></thead>
      @foreach ($boards as $b)
        <tr>
          <td><a href="{{ route('app.boards.edit', [$r, $b]) }}"><b>{{ $b->name }}</b></a></td>
          <td>{{ MenuBoard::TEMPLATES[$b->template]['name'] ?? $b->template }}</td>
          <td>{{ $b->screenCount() }} × {{ $b->orientation }}</td>
          <td>{{ $b->updated_at->diffForHumans() }}</td>
          <td style="white-space:nowrap"><a class="btn btn-ghost btn-sm" href="{{ route('app.boards.edit', [$r, $b]) }}">{{ __('Edit') }}</a> <a class="btn btn-ghost btn-sm" href="{{ route('public.board.wall', $b->token) }}" target="_blank" rel="noopener">{{ __('See all screens') }}</a></td>
        </tr>
      @endforeach
    </table>
  </div>
@endif
<form class="card" method="post" action="{{ route('app.boards.store', $r) }}">@csrf
  <h2>{{ __('Set up menu screens') }}</h2>
  @if ($menus->isEmpty())
    <p>{{ __('Add a menu with some dishes first, in') }} <a href="{{ route('app.menu', $r) }}">{{ __('Menu') }}</a>.</p>
  @else
    <div class="grid-2" style="max-width:820px">
      <label class="field"><span>{{ __('Name') }}</span><input name="name" maxlength="80" value="{{ old('name', 'Counter screens') }}" required></label>
      <div class="grid-2">
        <label class="field"><span>{{ __('How many screens?') }}</span><select name="screens">@for ($i = 1; $i <= 6; $i++)<option value="{{ $i }}" @selected($i === 3)>{{ $i }}</option>@endfor</select></label>
        <label class="field"><span>{{ __('Screens hang') }}</span><select name="orientation"><option value="landscape">{{ __('Landscape (wide)') }}</option><option value="portrait">{{ __('Portrait (tall)') }}</option></select></label>
      </div>
    </div>
    <div class="field"><span>{{ __('Which menus?') }} <small>{{ __('Their sections are shared out across the screens. You can move them afterwards.') }}</small></span>
      <div class="row" style="flex-wrap:wrap;gap:8px 18px">@foreach ($menus as $m)<label class="check"><input type="checkbox" name="menus[]" value="{{ $m->id }}" @checked($loop->first)> {{ $m->name }}</label>@endforeach</div>
    </div>
    <div class="field"><span>{{ __('Choose a look') }} <small>{{ __('Change colours, fonts and layout afterwards') }}</small></span></div>
    <div class="mbt-grid">
      @foreach (MenuBoard::TEMPLATES as $key => $t)
        <label class="mbt" style="--bg: {{ $t['bg'] }}; --pn: {{ $t['panel'] }}; --ink: {{ $t['ink'] }}; --ac: {{ $t['accent'] }}; --mu: {{ $t['muted'] }}">
          <input type="radio" name="template" value="{{ $key }}" @checked($loop->first)>
          <span class="mbt-tv mbt-{{ $t['style'] }}">
            <span class="mbt-col"><b style="font-family: {!! MenuPrint::FONTS[$t['head']][1] !!}">{{ __('Sandwiches') }}</b><i></i><i></i><i></i><i></i></span>
            <span class="mbt-col"><b style="font-family: {!! MenuPrint::FONTS[$t['head']][1] !!}">{{ __('Drinks') }}</b><i></i><i></i><i></i><em></em></span>
          </span>
          <span class="mbt-name">{{ $t['name'] }}</span><small>{{ $t['blurb'] }}</small>
        </label>
      @endforeach
    </div>
    <button class="btn btn-primary btn-lg" style="margin-top:16px">{{ __('Create menu screens') }}</button>
  @endif
</form>
@endsection
