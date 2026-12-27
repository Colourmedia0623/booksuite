@extends('layouts.app')
@section('title', __('Move to BookSuite'))
@section('heading', __('Move to BookSuite'))
@section('content')
@php
  $r = $restaurant; $kind = $st['kind']; $kName = \App\Support\Migrate::KINDS[$kind][0]; $state = $st['state'];
  $one = ['guests' => 'guest', 'bookings' => 'booking', 'stays' => 'stay', 'vouchers' => 'voucher', 'menu' => 'item'][$kind];
  $pl = fn ($n, $w) => number_format($n) . ' ' . $w . ($n === 1 ? '' : 's');
@endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
    @if ($state === 'mapping')
      <form class="card" method="post" action="{{ route('app.settings.migrate.save', [$r, $id]) }}">@csrf
        <div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:8px">
          <h2 style="margin:0">{{ __(':v1 from :v2', ['v1' => ($kName), 'v2' => ($st['file'])]) }}</h2>
          <span class="muted">{{ $pl($st['rows'], 'row') }}</span>
        </div>
        <p class="muted">{{ __('We’ve matched your file’s columns to BookSuite. Check each one, change any that are wrong, then press') }} <b>{{ __('Update preview') }}</b>.</p>
        <table class="table mg-map"><thead><tr><th>{{ __('In BookSuite') }}</th><th>{{ __('Column in your file') }}</th><th>{{ __('First rows') }}</th></tr></thead><tbody>
          @foreach ($fields as $f => [$label, $req])
            @php $c = $st['map'][$f] ?? null; @endphp
            <tr>
              <td><b>{{ $label }}</b>@if ($req) <span class="muted">{{ __('(needed)') }}</span>@endif</td>
              <td><select name="map[{{ $f }}]" aria-label="Column for {{ $label }}"><option value="">{{ __('Not in my file') }}</option>@foreach ($st['headers'] as $i => $h)<option value="{{ $i }}" @selected($c === $i)>{{ $h }}</option>@endforeach</select></td>
              <td class="muted mg-eg">{{ $c !== null ? collect($sample)->pluck($c)->filter()->map(fn ($x) => mb_strimwidth($x, 0, 28, '…'))->implode(' · ') : '' }}</td>
            </tr>
          @endforeach
        </tbody></table>
        @if ($kind === 'bookings')
          <label class="check"><input type="checkbox" name="remind" value="1" @checked($st['opts']['remind'] ?? true)> <span>{{ __('Send these guests BookSuite’s usual reminder before their booking') }}</span></label>
        @elseif ($kind === 'stays' && $types->count() > 1)
          <label class="field" style="max-width:420px"><span>{{ __('Room type for stays we can’t match by name') }}</span><select name="room_type"><option value="">{{ __('Leave those out') }}</option>@foreach ($types as $t)<option value="{{ $t->id }}" @selected(($st['opts']['room_type'] ?? null) == $t->id)>{{ $t->name }}</option>@endforeach</select></label>
        @elseif ($kind === 'menu')
          <label class="field" style="max-width:420px"><span>{{ __('Name for the new menu') }}</span><input name="menu_name" value="{{ $st['opts']['menu_name'] ?? '' }}" placeholder="{{ __('Imported menu') }}"></label>
        @elseif ($kind === 'guests')
          <p class="muted" style="font-size:13px">{{ __('Only bring marketing consent across if guests really agreed to emails in your old system. You’re responsible for that consent under UK GDPR.') }}</p>
        @endif

        <h2>{{ __('What will come across') }}</h2>
        <div class="mg-sum">
          <div><b>{{ number_format($check['counts']['added'] + $check['counts']['updated']) }}</b><span>{{ __(':v1:v2 ready', ['v1' => ($one), 'v2' => (($check['counts']['added'] + $check['counts']['updated']) === 1 ? '' : 's')]) }}</span></div>
          <div class="{{ $check['problems'] ? 'warn' : '' }}"><b>{{ number_format(count($check['problems'])) }}</b><span>{{ __('left out') }}</span></div>
          @if (in_array($kind, ['bookings', 'stays', 'guests', 'vouchers'], true))<div><b>{{ $check['order'] === 'mdy' ? 'MM/DD' : 'DD/MM' }}</b><span>{{ __('dates read as') }}</span></div>@endif
        </div>
        @if ($check['ok'])
          <table class="table"><tbody>@foreach ($check['ok'] as $row)<tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody></table>
        @endif
        @if ($check['problems'])
          <details class="mg-prob" @if (! $check['ok']) open @endif><summary>{{ __(':v1 left out, and why', ['v1' => ($pl(count($check['problems']), 'row'))]) }}</summary>
            <ul>@foreach (collect($check['problems'])->groupBy(1)->sortByDesc(fn ($g) => $g->count()) as $why => $lines)<li><b>{{ $why }}</b> <span class="muted">{{ $lines->count() === 1 ? __('Row') : __('Rows') }} {{ $lines->pluck(0)->take(12)->implode(', ') }}{{ $lines->count() > 12 ? ' and ' . ($lines->count() - 12) . ' more' : '' }}</span></li>@endforeach</ul>
          </details>
        @endif
        <div class="row" style="gap:8px;flex-wrap:wrap;margin-top:16px">
          <button class="btn btn-ghost" name="go" value="preview">{{ __('Update preview') }}</button>
          <button class="btn btn-primary" name="go" value="import" @disabled(! ($check['counts']['added'] + $check['counts']['updated']))>{{ __('Bring :v1 across', ['v1' => ($pl($check['counts']['added'] + $check['counts']['updated'], $one))]) }}</button>
        </div>
      </form>
      <form method="post" action="{{ route('app.settings.migrate.cancel', [$r, $id]) }}" style="margin-top:-6px">@csrf<button class="btn btn-ghost btn-sm">{{ __('Remove this upload') }}</button></form>
    @elseif ($state === 'running')
      <div class="card" style="text-align:center;padding:36px 24px" data-poll="{{ route('app.settings.migrate.show', [$r, $id]) }}">
        <div class="mi-spin" aria-hidden="true"></div>
        <h2>{{ __('Bringing your :v1 across…', ['v1' => (strtolower($kName))]) }}</h2>
        <p class="muted">{{ __(':v1 from :v2. A big file can take a few minutes. You can leave this page; it carries on.', ['v1' => ($pl($st['rows'], 'row')), 'v2' => ($st['file'])]) }}</p>
      </div>
    @elseif ($state === 'done')
      @php $c = $st['counts']; @endphp
      <div class="card">
        <h2 style="margin-top:0">{{ __('Done: :v1 brought across', ['v1' => (strtolower($kName))]) }}</h2>
        <div class="mg-sum">
          <div><b>{{ number_format($c['added']) }}</b><span>{{ __('added') }}</span></div>
          @if ($c['updated'])<div><b>{{ number_format($c['updated']) }}</b><span>{{ __('already here, details filled in') }}</span></div>@endif
          <div class="{{ $c['skipped'] ? 'warn' : '' }}"><b>{{ number_format($c['skipped']) }}</b><span>{{ __('left out') }}</span></div>
        </div>
        @if (! empty($st['problems']))
          <details class="mg-prob"><summary>{{ __('Rows left out, and why') }}</summary>
            <ul>@foreach (collect($st['problems'])->groupBy(1) as $why => $lines)<li><b>{{ $why }}</b> <span class="muted">{{ $lines->count() === 1 ? __('Row') : __('Rows') }} {{ $lines->pluck(0)->take(12)->implode(', ') }}{{ $lines->count() > 12 ? ' and ' . ($lines->count() - 12) . ' more' : '' }}</span></li>@endforeach</ul>
          </details>
        @endif
        <p class="muted">{{ __('Your file has been deleted.') }}</p>
        @php $next = ['guests' => [route('app.guests', $r), __('See your guests')], 'bookings' => [route('app.diary', $r), __('Open the diary')], 'stays' => [route('app.stays', $r), __('Open the stays calendar')], 'vouchers' => [route('app.vouchers', $r), __('See your vouchers')], 'menu' => [route('app.menu', $r), __('Check the menu (hidden until you show it)')]][$kind]; @endphp
        <div class="row" style="gap:8px;flex-wrap:wrap"><a class="btn btn-primary" href="{{ $next[0] }}">{{ $next[1] }}</a><a class="btn btn-ghost" href="{{ route('app.settings.migrate', $r) }}">{{ __('Bring something else across') }}</a></div>
      </div>
    @else
      <div class="card"><h2 style="margin-top:0">{{ __('That didn’t finish') }}</h2><p>{{ __('Something went wrong part-way. Anything already added is kept, and running the same file again won’t double it up.') }}</p><a class="btn btn-primary" href="{{ route('app.settings.migrate', $r) }}">{{ __('Try again') }}</a></div>
    @endif
  </div>
</div>
<style>
.mg-map select { max-width: 260px; }
.mg-eg { font-size: 12.5px; max-width: 280px; }
.mg-sum { display: flex; gap: 12px; flex-wrap: wrap; margin: 6px 0 14px; }
.mg-sum div { padding: 12px 16px; border: 1px solid var(--line, #e4e0d6); border-radius: 12px; min-width: 120px; }
.mg-sum b { display: block; font-size: 22px; }
.mg-sum span { font-size: 13px; color: var(--muted, #6f7468); }
.mg-sum .warn b { color: #a4501b; }
.mg-prob { margin-top: 8px; }
.mg-prob summary { cursor: pointer; font-weight: 600; }
.mg-prob ul { margin: 8px 0 0; padding-left: 18px; }
.mi-spin{width:42px;height:42px;margin:0 auto 16px;border:4px solid var(--line,#e4e0d6);border-top-color:var(--brand,#5f6b50);border-radius:50%;animation:mispin 1s linear infinite}@keyframes mispin{to{transform:rotate(360deg)}}
</style>
@if ($state === 'running')
<script>
(function () {
  var box = document.querySelector('[data-poll]'), tries = 0;
  (function poll() {
    if (++tries > 400) return;
    fetch(box.getAttribute('data-poll'), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (s) { if (s.state === 'running') setTimeout(poll, 3000); else location.reload(); })
      .catch(function () { setTimeout(poll, 5000); });
  })();
})();
</script>
@endif
@endsection
