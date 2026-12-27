@extends('layouts.app')
@section('title', __('Printable menus'))
@section('heading', __('Printable menus'))
@php use App\Models\MenuPrint; $r = $restaurant; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.menu', $r) }}">{{ __('← Menu') }}</a>@endsection
@section('content')
@if ($prints->isNotEmpty())
  <div class="card" style="padding:8px">
    <table class="dtable">
      <thead><tr><th>{{ __('Design') }}</th><th>{{ __('Menu') }}</th><th>{{ __('Template') }}</th><th>{{ __('Changed') }}</th><th></th></tr></thead>
      @foreach ($prints as $pr)
        <tr><td><a href="{{ route('app.menu.prints.edit', [$r, $pr]) }}"><b>{{ $pr->name }}</b></a></td><td>{{ $pr->menu?->name ?? '—' }}</td><td>{{ MenuPrint::TEMPLATES[$pr->template]['name'] ?? $pr->template }}</td><td>{{ $pr->updated_at->diffForHumans() }}</td>
          <td style="white-space:nowrap"><a class="btn btn-ghost btn-sm" href="{{ route('app.menu.prints.edit', [$r, $pr]) }}">{{ __('Edit') }}</a> <a class="btn btn-ghost btn-sm" href="{{ route('app.menu.prints.show', [$r, $pr]) }}" target="_blank" rel="noopener">{{ __('Print') }}</a></td></tr>
      @endforeach
    </table>
  </div>
@endif
<form class="card" method="post" action="{{ route('app.menu.prints.store', $r) }}">@csrf
  <h2>{{ __('Make a printable menu') }}</h2>
  @if ($menus->isEmpty())
    <p>{{ __('Add a menu with some dishes first, in') }} <a href="{{ route('app.menu', $r) }}">{{ __('Menu') }}</a>.</p>
  @else
    <label class="field" style="max-width:360px"><span>{{ __('Which menu?') }}</span><select name="menu_id">@foreach ($menus as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></label>
    <div class="field"><span>{{ __('Start from a template') }} <small>{{ __('(you can change everything afterwards)') }}</small></span></div>
    @php $fl = MenuPrint::fontLink(array_keys(MenuPrint::WEB_FONTS)); @endphp
    @if ($fl)<link rel="stylesheet" href="{{ $fl }}">@endif
    <div class="tpl-grid">
      @foreach (MenuPrint::TEMPLATES as $key => $t)
        <label class="tpl" style="--bg: {{ $t['bg'] }}; --ink: {{ $t['ink'] }}; --ac: {{ $t['accent'] }}">
          <input type="radio" name="template" value="{{ $key }}" @checked($loop->first)>
          <span class="tpl-page" style="font-family: {!! MenuPrint::FONTS[$t['head']][1] !!}; text-align: {{ $t['align'] }}; {{ $t['frame'] !== 'none' ? 'outline: 2px ' . ($t['frame'] === 'double' ? 'double' : 'solid') . ' ' . $t['accent'] . '; outline-offset: -6px;' : '' }}">
            @php $ts = $t['title_style'] ?? 'name'; $disp = MenuPrint::FONTS[$t['display'] ?? $t['head']][1]; @endphp
            @if ($ts === 'name')<b>{{ $r->name }}</b>
            @else
              <span class="tpl-word tpl-{{ $ts }}" style="--df: {{ $disp }}">@if (! empty($t['word2']))<small>{{ $t['word2'] }}</small>@endif<span>{{ $t['word'] ?: $r->name }}</span>@if ($ts === 'festive' && ! empty($t['word2']))@endif</span>
            @endif
            <i>{{ __('Starters') }}</i><em></em><em></em><i>{{ __('Mains') }}</i><em></em><em></em>
            @if (($t['deco'] ?? 'none') !== 'none')<span class="tpl-deco tpl-deco-{{ $t['deco'] }}" aria-hidden="true"></span>@endif
          </span>
          <span class="tpl-name"><b>{{ $t['name'] }}</b><small>{{ $t['blurb'] }}</small></span>
        </label>
      @endforeach
    </div>
    <button class="btn btn-primary" style="margin-top:14px">{{ __('Create and edit') }}</button>
  @endif
</form>
@endsection
