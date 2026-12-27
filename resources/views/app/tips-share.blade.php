@extends('layouts.app')
@section('title', __('Tips share-out'))
@section('heading', __('Tips share-out'))
@php use App\Models\{Booking, PosStaff}; $r = $restaurant; $m = fn ($p) => Booking::money((int) $p); $t = $calc['totals'];
  $names = PosStaff::where('restaurant_id', $r->id)->pluck('name', 'id'); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.tips', $r) }}">{{ __('← Tips & service') }}</a>@if ($share) <button class="btn btn-ghost" type="button" onclick="window.print()">{{ __('Print') }}</button> <a class="btn btn-primary" href="{{ route('app.tips.csv', [$r, $share]) }}">{{ __('Download CSV for payroll') }}</a>@endif @endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p style="font-size:17px;margin-top:-6px"><b>{{ \Carbon\Carbon::parse($d['from'])->format(\App\Support\Region::fmt('D j M')) }} – {{ \Carbon\Carbon::parse($d['to'])->format(\App\Support\Region::fmt('D j M Y')) }}</b> {{ __('· shared :v1', ['v1' => ($d['method'] === 'hours' ? 'by hours worked' : 'equally between everyone working each day')]) }}
  @if ($share)<br><small class="muted">{{ __('Saved :v1:v2. Figures below are recalculated from today’s records; the saved amounts are in the table.', ['v1' => ($share->created_at->timezone($r->timezone)->format(\App\Support\Region::fmt('j M Y, H:i'))), 'v2' => ($share->note ? ' · ' . $share->note : '')]) }}</small>@endif</p>
@if ($overlap)<div class="notice notice-warn">{{ __('These dates overlap a share-out you’ve already saved (:v1–:v2). Each day can only be shared out once.', ['v1' => ($overlap->date_from->format(\App\Support\Region::fmt('j M'))), 'v2' => ($overlap->date_to->format(\App\Support\Region::fmt('j M')))]) }}</div>@endif
@if ($calc['missing'])<div class="notice notice-warn">{{ __('Tips came in on :v1 but nobody who shares in tips was on the rota. Add those shifts on the', ['v1' => (collect($calc['missing'])->map(fn ($x) => \Carbon\Carbon::parse($x)->format(\App\Support\Region::fmt('D j M')))->implode(', '))]) }} <a href="{{ route('app.rota', [$r, 'week' => $calc['missing'][0]]) }}">{{ __('rota') }}</a> {{ __('first.') }}</div>@endif
<div class="stats">
  <div class="stat stat-1"><b>{{ $m($t['tips']) }}</b><span>{{ __('Team tips') }}</span></div>
  <div class="stat stat-2"><b>{{ $m($t['service']) }}</b><span>{{ __('Service charge') }}</span></div>
  <div class="stat stat-3"><b>{{ $m($t['named']) }}</b><span>{{ __('Tips to named staff') }}</span></div>
  <div class="stat stat-4"><b>{{ $m($t['all']) }}</b><span>{{ __('Total to pay staff') }}</span></div>
</div>
<div class="card" style="padding:8px">
  <table class="dtable">
    <thead><tr><th>{{ __('Person') }}</th><th>{{ __('Days') }}</th><th>{{ __('Hours') }}</th><th>{{ __('Share of the pot') }}</th><th>{{ __('Tips to them by name') }}</th><th>{{ __('Total') }}</th></tr></thead>
    @forelse ($share ? $share->lines : $calc['people'] as $p)
      <tr><td><b>{{ $p['name'] }}</b></td><td>{{ $p['days'] }}</td><td>{{ rtrim(rtrim(number_format($p['hours'], 2), '0'), '.') }}</td><td>{{ $m($p['share']) }}</td><td>{{ $m($p['named']) }}</td><td><b>{{ $m($p['total']) }}</b></td></tr>
    @empty
      <tr><td colspan="6" class="muted">{{ __('Nothing to share out for these dates.') }}</td></tr>
    @endforelse
  </table>
</div>
<details class="card" style="margin-top:16px" @unless ($share) open @endunless>
  <summary><b>{{ __('Day by day') }}</b></summary>
  <table class="dtable" style="margin-top:8px">
    <thead><tr><th>{{ __('Day') }}</th><th>{{ __('Tips by card') }}</th><th>{{ __('Till tips') }}</th><th>{{ __('Order tips') }}</th><th>{{ __('Service charge') }}</th><th>{{ __('Pot') }}</th><th>{{ __('Who worked (hours)') }}</th></tr></thead>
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
    <label class="field"><span>{{ __('Note for the record') }} <small>{{ __('(optional)') }}</small></span><input name="note" maxlength="300" placeholder="{{ __('e.g. Paid with wages on 31 December') }}"></label>
    <button class="btn btn-primary" @disabled($overlap || ! $calc['people'])>{{ __('Save this share-out') }}</button>
    <p class="muted" style="font-size:13px">{{ __('Saving keeps it as your record. Pay the amounts with wages, by the end of the following month at the latest.') }}</p>
  </form>
@endunless
@endsection
