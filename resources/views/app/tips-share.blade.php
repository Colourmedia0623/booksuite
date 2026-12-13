@extends('layouts.app')
@section('title', 'Tips share-out')
@section('heading', 'Tips share-out')
@php use App\Models\{Booking, PosStaff}; $r = $restaurant; $m = fn ($p) => Booking::money((int) $p); $t = $calc['totals'];
  $names = PosStaff::where('restaurant_id', $r->id)->pluck('name', 'id'); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.tips', $r) }}">← Tips &amp; service</a>@if ($share) <button class="btn btn-ghost" type="button" onclick="window.print()">Print</button> <a class="btn btn-primary" href="{{ route('app.tips.csv', [$r, $share]) }}">Download CSV for payroll</a>@endif @endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p style="font-size:17px;margin-top:-6px"><b>{{ \Carbon\Carbon::parse($d['from'])->format(\App\Support\Region::fmt('D j M')) }} – {{ \Carbon\Carbon::parse($d['to'])->format(\App\Support\Region::fmt('D j M Y')) }}</b> · shared {{ $d['method'] === 'hours' ? 'by hours worked' : 'equally between everyone working each day' }}
  @if ($share)<br><small class="muted">Saved {{ $share->created_at->timezone($r->timezone)->format(\App\Support\Region::fmt('j M Y, H:i')) }}{{ $share->note ? ' · ' . $share->note : '' }}. Figures below are recalculated from today’s records; the saved amounts are in the table.</small>@endif</p>
@if ($overlap)<div class="notice notice-warn">These dates overlap a share-out you’ve already saved ({{ $overlap->date_from->format(\App\Support\Region::fmt('j M')) }}–{{ $overlap->date_to->format(\App\Support\Region::fmt('j M')) }}). Each day can only be shared out once.</div>@endif
@if ($calc['missing'])<div class="notice notice-warn">Tips came in on {{ collect($calc['missing'])->map(fn ($x) => \Carbon\Carbon::parse($x)->format(\App\Support\Region::fmt('D j M')))->implode(', ') }} but nobody who shares in tips was on the rota. Add those shifts on the <a href="{{ route('app.rota', [$r, 'week' => $calc['missing'][0]]) }}">rota</a> first.</div>@endif
<div class="stats">
  <div class="stat stat-1"><b>{{ $m($t['tips']) }}</b><span>Team tips</span></div>
  <div class="stat stat-2"><b>{{ $m($t['service']) }}</b><span>Service charge</span></div>
  <div class="stat stat-3"><b>{{ $m($t['named']) }}</b><span>Tips to named staff</span></div>
  <div class="stat stat-4"><b>{{ $m($t['all']) }}</b><span>Total to pay staff</span></div>
</div>
<div class="card" style="padding:8px">
  <table class="dtable">
    <thead><tr><th>Person</th><th>Days</th><th>Hours</th><th>Share of the pot</th><th>Tips to them by name</th><th>Total</th></tr></thead>
    @forelse ($share ? $share->lines : $calc['people'] as $p)
      <tr><td><b>{{ $p['name'] }}</b></td><td>{{ $p['days'] }}</td><td>{{ rtrim(rtrim(number_format($p['hours'], 2), '0'), '.') }}</td><td>{{ $m($p['share']) }}</td><td>{{ $m($p['named']) }}</td><td><b>{{ $m($p['total']) }}</b></td></tr>
    @empty
      <tr><td colspan="6" class="muted">Nothing to share out for these dates.</td></tr>
    @endforelse
  </table>
</div>
<details class="card" style="margin-top:16px" @unless ($share) open @endunless>
  <summary><b>Day by day</b></summary>
  <table class="dtable" style="margin-top:8px">
    <thead><tr><th>Day</th><th>Tips by card</th><th>Till tips</th><th>Order tips</th><th>Service charge</th><th>Pot</th><th>Who worked (hours)</th></tr></thead>
    @foreach ($calc['days'] as $day => $x)
      @continue(! $x['pot'] && ! $x['staff'] && ! $x['named'])
      <tr><td>{{ \Carbon\Carbon::parse($day)->format(\App\Support\Region::fmt('D j M')) }}</td><td>{{ $m($x['tips']) }}</td><td>{{ $m($x['till']) }}</td><td>{{ $m($x['orders']) }}</td><td>{{ $m($x['service']) }}</td><td><b>{{ $m($x['pot']) }}</b></td>
        <td style="font-size:13px">@foreach ($x['staff'] as $id => $h){{ $names[$id] ?? '?' }} ({{ rtrim(rtrim(number_format($h, 2), '0'), '.') }}){{ isset($x['shares'][$id]) ? ': ' . $m($x['shares'][$id]) : '' }}@if (! $loop->last), @endif @endforeach</td></tr>
    @endforeach
  </table>
</details>
@unless ($share)
  <form class="card" method="post" action="{{ route('app.tips.store', $r) }}" style="margin-top:16px">@csrf
    <input type="hidden" name="from" value="{{ $d['from'] }}"><input type="hidden" name="to" value="{{ $d['to'] }}"><input type="hidden" name="method" value="{{ $d['method'] }}">
    <label class="field"><span>Note for the record <small>(optional)</small></span><input name="note" maxlength="300" placeholder="e.g. Paid with wages on 31 December"></label>
    <button class="btn btn-primary" @disabled($overlap || ! $calc['people'])>Save this share-out</button>
    <p class="muted" style="font-size:13px">Saving keeps it as your record. Pay the amounts with wages, by the end of the following month at the latest.</p>
  </form>
@endunless
@endsection
