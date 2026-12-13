@extends('layouts.app')
@section('title', 'Tills & cash-up')
@section('heading', 'Tills & cash-up')
@php use App\Models\Booking; $r = $restaurant; $m = fn ($p) => Booking::money((int) $p); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.till', $r) }}">Open the till</a>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="margin-top:-6px;max-width:760px">Each till is a device you take payments on: the counter, the bar, a terrace. Each one cashes up on its own. On the device, open the till and tap the till name at the top to choose which one it is.</p>

<div class="tillcards">
  @foreach ($tills as $t)
    @php $f = $now[$t->id]; @endphp
    <div class="card tillcard{{ $t->active ? '' : ' off' }}">
      <div class="row" style="justify-content:space-between;align-items:flex-start;gap:10px">
        <div><h2 style="margin:0">{{ $t->name }}</h2><small class="muted">{{ $t->active ? ($f ? 'Since ' . \Carbon\Carbon::parse($f['from'])->timezone($r->timezone)->format('D j M, H:i') : '') : 'Not in use' }}</small></div>
        @if ($t->active)<a class="btn btn-primary btn-sm" href="{{ route('app.tills.cashup', [$r, $t]) }}">Cash up</a>@endif
      </div>
      @if ($f)
        <div class="tillnums">
          <div><b>{{ $m($f['taken']) }}</b><span>Taken</span></div>
          <div><b>{{ $m($f['methods']['card']['amount']) }}</b><span>Card</span></div>
          <div><b>{{ $m($f['methods']['cash']['amount']) }}</b><span>Cash</span></div>
          <div><b>{{ $f['sales']['bills'] }}</b><span>Bills</span></div>
        </div>
        @if ($f['open'])<p class="muted" style="font-size:13px;margin:6px 0 0">{{ $f['open'] }} bill{{ $f['open'] === 1 ? '' : 's' }} still open.</p>@endif
      @endif
      <details style="margin-top:10px"><summary class="muted" style="cursor:pointer">Change</summary>
        <form method="post" action="{{ route('app.tills.update', [$r, $t]) }}" style="margin-top:10px">@csrf
          <div class="grid-2">
            <label class="field"><span>Name</span><input name="name" value="{{ $t->name }}" maxlength="60" required></label>
            <label class="field"><span>Cash float (£)</span><input name="float" type="number" step="0.01" min="0" max="5000" value="{{ number_format($t->float_pence / 100, 2, '.', '') }}"></label>
          </div>
          <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="active" value="1" @checked($t->active)> In use</label>
          <button class="btn btn-ghost btn-sm">Save</button>
        </form>
      </details>
    </div>
  @endforeach
</div>

<form class="card" method="post" action="{{ route('app.tills.store', $r) }}" style="margin-top:18px;max-width:640px">@csrf
  <h2>Add a till</h2>
  @if ($max !== null)<p class="muted" style="margin-top:-4px;font-size:13.5px">Your plan includes {{ $max }} till{{ $max === 1 ? '' : 's' }}.</p>@endif
  <div class="grid-2">
    <label class="field"><span>Name</span><input name="name" maxlength="60" required placeholder="e.g. Bar, Terrace, Front counter"></label>
    <label class="field"><span>Cash float (£) <small>(left in the drawer)</small></span><input name="float" type="number" step="0.01" min="0" max="5000" placeholder="100.00"></label>
  </div>
  <button class="btn btn-primary">Add till</button>
</form>

<div class="card" style="margin-top:18px">
  <h2>Past cash-ups</h2>
  @forelse ($reports as $z)
    <a class="row zrow" href="{{ route('app.zreport', [$r, $z]) }}">
      <span><b>Z{{ $z->number }}</b> · {{ $z->till?->name ?? 'Till' }} · {{ $z->to_at->timezone($r->timezone)->format('D j M, H:i') }}</span>
      <span>{{ $m($z->data['taken'] ?? 0) }}@php $os = (int) ($z->data['over_short'] ?? 0); @endphp @if ($os !== 0)<small class="{{ $os < 0 ? 'neg' : 'pos' }}"> · cash {{ $os < 0 ? 'short' : 'over' }} {{ $m(abs($os)) }}</small>@endif</span>
    </a>
  @empty
    <p class="muted">None yet. Cash up each till at the end of the day: count the drawer, and BookSuite checks it against what it expects.</p>
  @endforelse
</div>
@endsection
