@extends($print ? 'layouts.bare' : 'layouts.app')
@section('title', __('Changeovers'))
@section('heading', __('Holiday lets'))
@php
  $r = $restaurant;
  $who = fn ($s) => $s ? \App\Http\Controllers\Public\OwnerPortalController::who((string) $s->name) : '';
@endphp
@section('content')
@unless ($print)
@include('app.lets.nav')
@include('partials.flash')
<form method="get" class="row" style="gap:8px;align-items:end;margin-bottom:12px;flex-wrap:wrap">
  <label class="field" style="margin:0"><span>{{ __('From') }}</span><input type="date" name="from" value="{{ $from->format('Y-m-d') }}"></label>
  <label class="field" style="margin:0"><span>{{ __('Days') }}</span><select name="days">@foreach ([1, 2, 7, 14, 31] as $n)<option value="{{ $n }}" @selected($days === $n)>{{ $n }}</option>@endforeach</select></label>
  <button class="btn btn-ghost">{{ __('Show') }}</button>
  <a class="btn btn-ghost" href="{{ request()->fullUrlWithQuery(['print' => 1]) }}" target="_blank" rel="noopener">{{ __('Print') }}</a>
</form>
<p class="muted" style="margin-top:0">{{ __('Who leaves and who arrives each day. Cleaners can get this every morning by email: set their address in Settings.') }}</p>
@else
<div style="max-width:900px;margin:20px auto;padding:0 16px;font-size:14px"><h1 style="margin:0 0 4px">{{ $r->name }} · {{ __('Changeovers') }}</h1><p class="muted">{{ $from->format('D j M') }} – {{ $from->addDays($days - 1)->format('D j M Y') }}</p>
@endunless
@forelse ($plan as $day => $rows)
  @php $dt = \Carbon\CarbonImmutable::parse($day); @endphp
  <div class="card co-day" style="margin-bottom:12px">
    <h3 style="margin:0 0 8px">{{ $dt->format('l j F') }}@if ($dt->eq($today)) <span class="pill">{{ __('Today') }}</span>@endif</h3>
    <table class="table co"><thead><tr><th>{{ __('Property') }}</th><th>{{ __('Leaving') }}</th><th>{{ __('Arriving') }}</th><th>{{ __('Notes') }}</th>@unless ($print)<th>{{ __('Cleaning') }}</th>@endunless</tr></thead><tbody>
      @foreach ($rows as $x)
        @php $in = $x['in']; $out = $x['out']; $turn = $in && $out; @endphp
        <tr>
          <td><b>{{ $x['type']?->name }}</b>@if ($x['unit'] && $x['unit']->name !== $x['type']?->name)<br><small class="muted">{{ $x['unit']->name }}</small>@endif @if ($turn)<br><span class="pill" style="background:#f8e4df;color:#8a2d1c">{{ __('Same-day turnaround') }}</span>@endif</td>
          <td>@if ($out){{ $who($out) }}<br><small class="muted">{{ (preg_match('/^by\s/i', $co = (string) ($x['type']?->check_out ?: ($r->setting('stay_check_out') ?: '10am'))) ? $co : __('by :v1', ['v1' => $co])) }} · {{ $out->guests() }} {{ __('guests') }}@if ($out->pets) · {{ trans_choice(':n dog|:n dogs', $out->pets, ['n' => $out->pets]) }}@endif</small>@else<span class="muted">—</span>@endif</td>
          <td>@if ($in){{ $who($in) }}<br><small class="muted">{{ $in->eta ? __('around :v1', ['v1' => $in->eta]) : (preg_match('/^from\s/i', $ci = (string) ($x['type']?->check_in ?: ($r->setting('stay_check_in') ?: '4pm'))) ? $ci : __('from :v1', ['v1' => $ci])) }} · {{ $in->guests() }} {{ __('guests') }}@if ($in->children) ({{ $in->children }} {{ __('children') }})@endif @if ($in->pets) · {{ trans_choice(':n dog|:n dogs', $in->pets, ['n' => $in->pets]) }}@endif · {{ $in->nightCount() }} {{ __('nights') }}</small>@else<span class="muted">—</span>@endif</td>
          <td style="font-size:13px">@if ($in)
              @if ($in->keyCode())<div>{{ __('Key safe:') }} <b>{{ $in->keyCode() }}</b></div>@endif
              @foreach ((array) $in->extras as $e)<div>{{ $e['name'] }}@if (($e['qty'] ?? 1) > 1) × {{ $e['qty'] }}@endif</div>@endforeach
              @if ($in->special)<div>{{ implode(', ', (array) $in->special) }}</div>@endif
              @if ($in->requests)<div class="muted">“{{ \Illuminate\Support\Str::limit($in->requests, 120) }}”</div>@endif
              @if ($r->setting('lets_agreement'))<div>{{ $in->agreed_at ? __('Agreement signed') . ' ✓' : __('Agreement not signed yet') }}</div>@endif
            @endif</td>
          @unless ($print)<td>@if ($x['unit'])<form method="post" action="{{ route('app.stays.hk', [$r, $x['unit']]) }}">@csrf<select name="housekeeping" onchange="this.form.submit()" aria-label="{{ __('Cleaning') }}">@foreach (\App\Models\StayUnit::HOUSEKEEPING as $k => $l)<option value="{{ $k }}" @selected($x['unit']->housekeeping === $k)>{{ __($l) }}</option>@endforeach</select></form>@endif</td>@endunless
        </tr>
      @endforeach
    </tbody></table>
  </div>
@empty
  <p class="muted">{{ __('No arrivals or departures in these days.') }}</p>
@endforelse
@if ($print)</div><script>addEventListener('load', function () { print(); });</script>@endif
<style>.co { width: 100%; table-layout: fixed; } .co th, .co td { text-align: left; vertical-align: top; padding: 8px 10px 8px 0; } .co th:nth-child(1) { width: 22%; } .co th:nth-child(4) { width: 26%; } .co th:nth-child(5) { width: 130px; } @media print { .co-day { break-inside: avoid; box-shadow: none; border: 1px solid #ccc; } }</style>
@endsection
