@extends('layouts.bare')
@section('title', 'Languages & wording')
@section('content')
@php use App\Support\Langs; $L = Langs::ALL; $qs = fn ($x) => route('admin.languages', array_merge(['lang' => $loc, 'area' => $area, 'q' => $q, 'show' => $show], $x)); @endphp
<div style="max-width:1200px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px"><a class="brand" href="{{ route('admin.dashboard') }}">@include('partials.logo') Languages &amp; wording</a>
    <span class="row" style="gap:8px"><a class="btn btn-ghost" href="{{ route('admin.languages.export') }}">@include('partials.icon', ['name' => 'download']) Download spreadsheet</a><a class="btn btn-ghost" href="{{ route('admin.dashboard') }}">Business dashboard</a></span></div>
  @include('partials.flash')
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  <p class="muted" style="max-width:820px">English is the base. Translations start as drafts: check each one and tick it, or change the words. You can also change the English wording here: it changes for every venue. Venues can change the words on their own pages in their settings.</p>

  <div class="lg-langs">
    @foreach ($L as $c => [$name, $own])
      @php $s = $stats[$c]; $pct = $s['total'] ? round($s['done'] * 100 / $s['total']) : 0; $chk = $s['total'] ? round($s['checked'] * 100 / $s['total']) : 0; @endphp
      <div class="card lg-lang {{ $loc === $c ? 'on' : '' }}">
        <a href="{{ $qs(['lang' => $c, 'page' => 1]) }}"><b>{{ $name }}</b> <span class="muted">{{ $own }}</span></a>
        @if ($c === 'en')
          <small class="muted">The base language. Always on.</small>
        @else
          <div class="lg-bar"><i style="width:{{ $pct }}%"></i><i class="chk" style="width:{{ $chk }}%"></i></div>
          <small class="muted">{{ $pct }}% translated · {{ $chk }}% checked</small>
          <form method="post" action="{{ route('admin.languages.live') }}">@csrf<input type="hidden" name="code" value="{{ $c }}"><input type="hidden" name="live" value="{{ in_array($c, $live, true) ? 0 : 1 }}">
            <button class="btn btn-sm {{ in_array($c, $live, true) ? 'btn-primary' : 'btn-ghost' }}">{{ in_array($c, $live, true) ? 'Offered to guests ✓' : 'Offer to guests' }}</button></form>
        @endif
      </div>
    @endforeach
  </div>

  <div class="card" style="margin:16px 0">
    <div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:10px;align-items:start">
      <div style="max-width:640px"><b>Translate everything missing with AI</b>
        <p class="muted" style="margin:4px 0 0">Fills in every phrase that has no translation yet. It runs in the background, a batch at a time, and saves drafts for you to check here. Phrases you’ve changed are left alone.</p>
        @if ($ai['langs'] && ! $ai['error'])
          <p style="margin:8px 0 0"><b>Working on {{ collect($ai['langs'])->map(fn ($c) => $L[$c][0])->implode(', ') }}</b> · {{ number_format($ai['done']) }} done so far @if ($ai['skipped']) · {{ $ai['skipped'] }} left for you (the AI’s version didn’t keep a placeholder or tag) @endif</p>
        @elseif ($ai['finished'])
          <p style="margin:8px 0 0">Last run finished {{ \Illuminate\Support\Carbon::parse($ai['finished'])->diffForHumans() }}: {{ number_format($ai['done']) }} translated @if ($ai['skipped']) · {{ $ai['skipped'] }} left for you @endif</p>
        @endif
        @if ($ai['error'])<p class="notice notice-warn" style="margin:8px 0 0">Stopped after {{ number_format($ai['done']) }} phrases: {{ $ai['error'] }} Fix that, then press Translate what’s missing again: it carries on from where it stopped.</p>@endif
      </div>
      <form method="post" action="{{ route('admin.languages.scan') }}">@csrf<button class="btn btn-ghost btn-sm">Look for new wording</button></form>
    </div>
    @if ($ai['langs'] && ! $ai['error'])
      <form method="post" action="{{ route('admin.languages.ai') }}" style="margin-top:10px">@csrf<input type="hidden" name="stop" value="1"><button class="btn btn-ghost btn-sm">Stop</button></form>
    @else
      <form method="post" action="{{ route('admin.languages.ai') }}" class="row" style="gap:12px;flex-wrap:wrap;margin-top:10px;align-items:center">@csrf
        @foreach ($L as $c => [$name])@if ($c !== 'en')<label class="row" style="gap:6px"><input type="checkbox" name="langs[]" value="{{ $c }}" @checked($stats[$c]['done'] < $stats[$c]['total'])> {{ $name }}</label>@endif @endforeach
        <button class="btn btn-primary btn-sm">Translate what’s missing</button>
      </form>
    @endif
  </div>

  <form method="get" class="card row" style="gap:10px;flex-wrap:wrap;align-items:end;margin:16px 0">
    <input type="hidden" name="lang" value="{{ $loc }}">
    <label class="field" style="margin:0"><span>Area</span><select name="area"><option value="">Everything</option>@foreach ($areas as $a)<option @selected($area === $a)>{{ $a }}</option>@endforeach</select></label>
    <label class="field" style="margin:0"><span>Show</span><select name="show">@foreach (['all' => 'All phrases', 'unchecked' => 'Not checked yet', 'changed' => 'Changed here', 'missing' => 'Not translated'] as $k => $l)<option value="{{ $k }}" @selected($show === $k)>{{ $l }}</option>@endforeach</select></label>
    <label class="field" style="margin:0;flex:1;min-width:200px"><span>Search</span><input name="q" value="{{ $q }}" placeholder="Words in English or {{ $L[$loc][0] }}"></label>
    <button class="btn">Show</button>
  </form>

  <form method="post" action="{{ route('admin.languages.save') }}" class="card" style="padding:8px">@csrf
    <input type="hidden" name="lang" value="{{ $loc }}">
    <div class="row" style="justify-content:space-between;padding:6px 8px 10px;flex-wrap:wrap;gap:8px">
      <b>{{ $count }} phrase{{ $count === 1 ? '' : 's' }} · {{ $L[$loc][0] }}</b>
      <span class="row" style="gap:8px">@if ($loc !== 'en')<button type="button" class="btn btn-ghost btn-sm" data-tickall>Tick all on this page</button>@endif<button class="btn btn-primary btn-sm">Save this page</button></span>
    </div>
    <table class="dtable lg-table">
      <thead><tr><th style="width:38%">English</th><th>{{ $loc === 'en' ? 'Wording used' : $L[$loc][0] }}</th>@if ($loc !== 'en')<th style="width:70px">Checked</th>@endif</tr></thead>
      @forelse ($rows as $row)
        <tr class="{{ $row['changed'] ? 'changed' : '' }}">
          <td><div class="lg-en">{{ $row['en'] }}</div><small class="muted">{{ $row['area'] }}@if ($row['changed']) · <b>changed here</b>@endif</small></td>
          <td><textarea name="rows[{{ $row['hash'] }}][text]" rows="{{ mb_strlen($row['en']) > 70 ? 3 : 1 }}" placeholder="{{ $loc === 'en' ? $row['en'] : 'Not translated yet' }}">{{ $loc === 'en' && ! $row['changed'] ? '' : $row['text'] }}</textarea>
            @if (preg_match_all('/:[a-z_]+/', $row['en'], $mm))<small class="muted">Keep: {{ implode(' ', array_unique($mm[0])) }}</small>@endif</td>
          @if ($loc !== 'en')<td style="text-align:center"><input type="hidden" name="rows[{{ $row['hash'] }}][checked]" value="0"><input type="checkbox" name="rows[{{ $row['hash'] }}][checked]" value="1" @checked($row['checked']) aria-label="Checked"></td>@endif
        </tr>
      @empty
        <tr><td colspan="3" class="muted">Nothing matches.</td></tr>
      @endforelse
    </table>
    <div class="row" style="justify-content:space-between;padding:10px 8px;flex-wrap:wrap;gap:8px">
      <span class="row" style="gap:6px">@if ($page > 1)<a class="btn btn-ghost btn-sm" href="{{ $qs(['page' => $page - 1]) }}">← Previous</a>@endif<span class="muted">Page {{ $page }} of {{ $pages }}</span>@if ($page < $pages)<a class="btn btn-ghost btn-sm" href="{{ $qs(['page' => $page + 1]) }}">Next →</a>@endif</span>
      <button class="btn btn-primary">Save this page</button>
    </div>
  </form>

  <form method="post" action="{{ route('admin.languages.import') }}" enctype="multipart/form-data" class="card row" style="gap:10px;flex-wrap:wrap;align-items:center;margin-top:16px">@csrf
    <div style="flex:1;min-width:260px"><b>Upload the spreadsheet</b><br><small class="muted">Download it above, send it to a translator, and upload it here. Put “yes” in a language’s “checked” column for phrases that have been checked.</small></div>
    <input type="file" name="csv" accept=".csv,text/csv" required><button class="btn">Upload</button>
  </form>
</div>
<style>
  .lg-langs { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; }
  .lg-lang { display: grid; gap: 6px; } .lg-lang.on { border: 2px solid var(--violet, #5f6d52); } .lg-lang a { color: inherit; text-decoration: none; }
  .lg-bar { position: relative; height: 8px; background: #eee8df; border-radius: 99px; overflow: hidden; }
  .lg-bar i { position: absolute; left: 0; top: 0; bottom: 0; background: #c7d0bc; } .lg-bar i.chk { background: #5f6d52; }
  .lg-table td { vertical-align: top; } .lg-table textarea { width: 100%; font: inherit; padding: 7px 9px; border: 1px solid var(--line); border-radius: 8px; resize: vertical; }
  .lg-table tr.changed td:first-child { box-shadow: inset 3px 0 0 #d9822b; } .lg-en { font-weight: 600; }
</style>
<script>
  document.querySelector('[data-tickall]')?.addEventListener('click', function () { document.querySelectorAll('.lg-table input[type=checkbox]').forEach(function (c) { c.checked = true; }); });
</script>
@endsection
