@extends('layouts.app')
@section('title', 'Extras')
@section('heading', 'Extras')
@php $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
@section('content')
@include('app.stays.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="margin-top:-6px;max-width:780px">What guests can add to a room: flowers, champagne, a cot, late check-out. Link an extra to a stock item and it shares stock with the till: booked extras are held for the stay, taken off stock when the guest checks in, and can’t be booked once you’ve run out.</p>

<div class="xadmin">
@forelse ($extras as $x)
  @php $s = $x->stockItem; $held = $reserved[$x->id] ?? 0; @endphp
  <details class="card xcard{{ $x->active ? '' : ' off' }}">
    <summary>
      @if ($x->photo)<img src="{{ asset('storage/' . $x->photo) }}" alt="">@else<span class="xph"></span>@endif
      <span class="xmeta"><b>{{ $x->name }}</b><small>{{ $x->price_pence ? $m($x->price_pence) . ' ' . \App\Models\StayExtra::PER[$x->per] : 'Free' }}@if (! $x->active) · hidden @endif</small>
        @if ($s)<small class="xstock {{ $s->track !== false && $s->on_hand - $held < $x->stockPer() ? 'low' : '' }}">Stock: {{ $s->name }} · {{ $s->track === false ? 'not tracked' : $s->show($s->on_hand) . ' in stock' . ($held ? ', ' . $s->show($held) . ' held for stays' : '') }}</small>@else<small class="muted">Not linked to stock</small>@endif
      </span>
    </summary>
    <form method="post" enctype="multipart/form-data" action="{{ route('app.stays.extra.save', [$r, $x]) }}" style="padding-top:12px">@csrf
      @include('app.stays.extra-fields', ['x' => $x])
      <div class="row" style="gap:8px"><button class="btn btn-primary btn-sm">Save</button><button class="btn btn-ghost btn-sm" formaction="{{ route('app.stays.extra.delete', [$r, $x]) }}" onclick="return confirm('Delete {{ addslashes($x->name) }}?')">Delete</button></div>
    </form>
  </details>
@empty
  <p class="muted">No extras yet.</p>
@endforelse
</div>
<details class="card" style="margin-top:14px" open><summary style="cursor:pointer;font-weight:700">Add an extra</summary>
  <form method="post" enctype="multipart/form-data" action="{{ route('app.stays.extra.add', $r) }}" style="margin-top:10px">@csrf @include('app.stays.extra-fields', ['x' => new \App\Models\StayExtra(['per' => 'stay', 'active' => true])])<button class="btn btn-primary btn-sm">Add</button></form>
</details>
@endsection
