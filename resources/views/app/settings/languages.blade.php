@extends('layouts.app')
@section('title', 'Languages & words')
@section('heading', 'Languages & words')
@php use App\Support\Langs; $r = $restaurant; $L = Langs::ALL; @endphp
@section('content')
@if (session('ok'))<div class="notice notice-ok">{{ session('ok') }}</div>@endif
<form class="card" method="post" action="{{ route('app.settings.languages.save', $r) }}">@csrf<input type="hidden" name="form" value="langs">
  <h2>Languages for your guests</h2>
  @if (count($live) < 2)
    <p class="muted" style="margin:0">Your guest pages are in English. More languages are coming: once BookSuite turns one on, you can offer it here.</p>
  @else
    <p class="muted">Guests choose from these at the bottom of your booking pages. They start in the language you pick below, or in their browser’s language.</p>
    <div class="row" style="gap:14px;flex-wrap:wrap;margin-bottom:14px">
      @foreach ($live as $c)<label class="check" style="margin:0"><input type="checkbox" name="langs[]" value="{{ $c }}" @checked(in_array($c, $offered, true)) @disabled($c === 'en')> {{ $L[$c][0] }} <small class="muted">{{ $L[$c][1] }}</small></label>@endforeach
      <input type="hidden" name="langs[]" value="en">
    </div>
    <label class="field" style="max-width:320px"><span>Pages open in</span><select name="default"><option value="">The guest’s own language, if we have it</option>@foreach ($live as $c)<option value="{{ $c }}" @selected($r->setting('guest_lang_default') === $c)>{{ $L[$c][0] }}</option>@endforeach</select></label>
    <button class="btn btn-primary">Save</button>
  @endif
</form>

<div class="card" style="padding:8px">
  <form method="get" class="row" style="gap:10px;flex-wrap:wrap;align-items:end;padding:8px">
    <div style="flex:1;min-width:240px"><h2 style="margin:0 0 4px">Words on your pages</h2><p class="muted" style="margin:0;font-size:13.5px">Change any words your guests see, just for {{ $r->name }}. Leave a box empty to use BookSuite’s words.@if ($mineCount) You’ve changed {{ $mineCount }} in {{ $L[$loc][0] }}.@endif</p></div>
    @if (count($offered) > 1)<label class="field" style="margin:0"><span>Language</span><select name="lang" onchange="this.form.submit()">@foreach ($offered as $c)<option value="{{ $c }}" @selected($loc === $c)>{{ $L[$c][0] }}</option>@endforeach</select></label>@endif
    <label class="field" style="margin:0"><span>Search</span><input name="q" value="{{ $q }}" placeholder="e.g. Reserve"></label>
    <label class="check" style="margin:0 0 10px"><input type="checkbox" name="show" value="mine" @checked(request('show') === 'mine') onchange="this.form.submit()"> Only ones I’ve changed</label>
    <button class="btn">Find</button>
  </form>
  <form method="post" action="{{ route('app.settings.languages.save', $r) }}">@csrf<input type="hidden" name="lang" value="{{ $loc }}">
    <table class="dtable">
      <thead><tr><th style="width:45%">BookSuite’s words</th><th>Your words</th></tr></thead>
      @forelse ($rows as $row)
        <tr><td><div style="font-weight:600">{{ $row['base'] }}</div>@if ($loc !== 'en')<small class="muted">English: {{ $row['en'] }}</small><br>@endif<small class="muted">{{ $row['area'] }}</small></td>
          <td><input class="input" name="rows[{{ $row['hash'] }}]" value="{{ $row['mine'] }}" placeholder="{{ $row['base'] }}" maxlength="2000">@if (preg_match_all('/:[a-z_]+/', $row['en'], $mm))<small class="muted">Keep: {{ implode(' ', array_unique($mm[0])) }}</small>@endif</td></tr>
      @empty
        <tr><td colspan="2" class="muted">Nothing matches.</td></tr>
      @endforelse
    </table>
    <div style="padding:10px 8px"><button class="btn btn-primary">Save my words</button></div>
  </form>
</div>
@endsection
