@extends('layouts.app')
@section('title', 'Guest emails')
@section('heading', 'Guest emails')
@php $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); $pc = fn ($a, $b) => $b ? round($a / $b * 100) . '%' : '–'; @endphp
@section('actions')<a class="btn btn-primary" href="{{ route('app.campaigns.new', $r) }}">@include('partials.icon', ['name' => 'plus']) New campaign</a>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="margin-top:-6px;max-width:780px">{{ number_format($audience) }} guests have said yes to news. Campaigns and birthday and “we miss you” emails only go to them; the thank-you after a stay goes to everyone who stayed. Everyone can unsubscribe in one click.</p>

<h2 style="font-size:17px">Automatic emails</h2>
<div class="autogrid">
@foreach ($auto as $c)
  @php $rep = $reports[$c->id]; [$label, $help] = \App\Models\Campaign::AUTO[$c->kind]; @endphp
  <details class="card autocard">
    <summary><span><b>{{ $label }}</b><small class="muted">{{ $help }}</small></span><span class="badge {{ $c->status === 'on' ? 'badge-seated' : '' }}">{{ $c->status === 'on' ? 'On' : 'Off' }}</span></summary>
    <p class="muted" style="font-size:13px;margin:8px 0">{{ $rep['sent'] }} sent · {{ $pc($rep['opened'], $rep['sent']) }} opened · {{ $pc($rep['clicked'], $rep['sent']) }} clicked · {{ $rep['booked'] }} booked again</p>
    <form method="post" action="{{ route('app.campaigns.save', [$r, $c]) }}">@csrf
      <div class="grid-2">
        <label class="field"><span>Send</span><select name="status"><option value="on" @selected($c->status === 'on')>On</option><option value="off" @selected($c->status !== 'on')>Off</option></select></label>
        <label class="field"><span>{{ ['post_stay' => 'Days after they leave', 'birthday' => 'Days before their birthday', 'winback' => 'Days since their last visit'][$c->kind] }}</span><input type="number" name="delay_days" min="0" max="3650" value="{{ $c->delay_days }}"></label>
      </div>
      @include('app.campaigns.words', ['c' => $c])
      <div class="row" style="gap:8px"><button class="btn btn-primary btn-sm">Save</button><button class="btn btn-ghost btn-sm" name="then" value="test">Save and send me a test</button></div>
    </form>
  </details>
@endforeach
</div>

<h2 style="font-size:17px;margin-top:22px">Campaigns</h2>
<div class="card" style="padding:8px">
  <table class="dtable" style="width:100%">
    <thead><tr><th>Campaign</th><th>Status</th><th>Sent</th><th>Opened</th><th>Clicked</th><th>Booked</th></tr></thead>
    @forelse ($list as $c)
      @php $rep = $reports[$c->id]; @endphp
      <tr><td><a href="{{ route('app.campaigns.edit', [$r, $c]) }}"><b>{{ $c->name }}</b></a><br><small class="muted">{{ $c->subject }}</small></td>
        <td><span class="badge {{ $c->status === 'sent' ? 'badge-seated' : '' }}">{{ ['draft' => 'Draft', 'sending' => 'Sending', 'sent' => 'Sent ' . $c->finished_at?->timezone($r->timezone)->format(\App\Support\Region::fmt('j M'))][$c->status] ?? $c->status }}</span></td>
        <td>{{ $rep['sent'] }}</td><td>{{ $pc($rep['opened'], $rep['sent']) }}</td><td>{{ $pc($rep['clicked'], $rep['sent']) }}</td><td>{{ $rep['booked'] }}{{ $rep['value'] ? ' · ' . $m($rep['value']) : '' }}</td></tr>
    @empty
      <tr><td colspan="6" class="muted" style="padding:20px">No campaigns yet. Tell regulars about a new menu, fill quiet midweek nights with a promo code, or announce Christmas bookings.</td></tr>
    @endforelse
  </table>
</div>
<p class="muted" style="font-size:12.5px">“Booked” counts guests who made a booking or stay within two weeks of the email.</p>
@endsection
