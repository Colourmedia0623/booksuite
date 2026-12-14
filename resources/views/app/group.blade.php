@extends('layouts.app')
@section('title', 'Group enquiry: ' . $e->name)
@section('heading', $e->party . ' people, ' . $e->date->format(\App\Support\Region::fmt('D j M Y')))
@php $r = $restaurant; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.groups', $r) }}">← All enquiries</a>@endsection
@section('content')
<div class="grid-2" style="gap:18px;align-items:start">
  <div>
    <div class="card">
      <div class="row" style="justify-content:space-between"><h2 style="margin:0">{{ $e->name }}</h2><span class="badge badge-{{ ['new' => 'pending', 'replied' => 'arrived', 'booked' => 'confirmed', 'lost' => 'cancelled'][$e->status] }}">{{ $e->statusLabel() }}</span></div>
      <div class="kv"><span>When</span><b>{{ $e->date->format(\App\Support\Region::fmt('l j F Y')) }}{{ $e->time ? ', around ' . $e->time : '' }}</b></div>
      <div class="kv"><span>People</span><b>{{ $e->party }}</b></div>
      @if ($e->occasion)<div class="kv"><span>Occasion</span><span>{{ $e->occasion }}</span></div>@endif
      @if ($e->budget)<div class="kv"><span>Budget</span><span>{{ $e->budget }}</span></div>@endif
      @if ($e->wants)<div class="kv"><span>Asked for</span><span style="text-align:right">{{ implode(', ', (array) $e->wants) }}</span></div>@endif
      <div class="kv"><span>Email</span><a href="mailto:{{ $e->email }}">{{ $e->email }}</a></div>
      @if ($e->phone)<div class="kv"><span>Phone</span><a href="tel:{{ preg_replace('/[^\d+]/', '', $e->phone) }}">{{ $e->phone }}</a></div>@endif
      @if ($e->message)<p style="white-space:pre-line;background:var(--bg);border-radius:12px;padding:12px 14px;margin-top:12px">{{ $e->message }}</p>@endif
      <p class="muted" style="font-size:13px;margin:8px 0 0">Received {{ $e->created_at->format(\App\Support\Region::fmt('j M Y, H:i')) }}</p>
    </div>
    <div class="card">
      <h2>Next step</h2>
      <div class="row" style="gap:8px;flex-wrap:wrap">
        @if ($e->status === 'booked' && $e->booking)
          <a class="btn btn-primary" href="{{ route('app.diary', [$r, 'day' => $e->booking->starts_at->format('Y-m-d'), 'open' => $e->booking_id]) }}">Open the booking</a>
        @elseif ($r->allows('functions') && ($fb = $e->functionBooking))
          <a class="btn btn-primary" href="{{ route('app.functions.show', [$r, $fb]) }}">Open the function</a>
        @else
          @if ($r->allows('functions'))<a class="btn {{ $e->kind && $e->kind !== 'dining' ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('app.functions', [$r, 'from' => $e->id]) }}">Make a proposal</a>@endif
          <form method="post" action="{{ route('app.groups.book', [$r, $e]) }}">@csrf<button class="btn {{ $e->kind && $e->kind !== 'dining' && $r->allows('functions') ? 'btn-ghost' : 'btn-primary' }}">Make a table booking</button></form>
        @endif
        @if (in_array($e->status, ['new', 'replied']))
          <form method="post" action="{{ route('app.groups.status', [$r, $e]) }}">@csrf<input type="hidden" name="status" value="lost"><button class="btn btn-ghost">Not going ahead</button></form>
        @elseif ($e->status === 'lost')
          <form method="post" action="{{ route('app.groups.status', [$r, $e]) }}">@csrf<input type="hidden" name="status" value="replied"><button class="btn btn-ghost">Reopen</button></form>
        @endif
      </div>
    </div>
  </div>
  <div>
    <form class="card" method="post" action="{{ route('app.groups.reply', [$r, $e]) }}">@csrf
      <h2>Reply by email</h2>
      @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
      <label class="field"><span>Your message</span><textarea name="text" rows="7" maxlength="5000" required>{{ old('text', "Thanks for getting in touch. We'd love to have you on " . $e->date->format(\App\Support\Region::fmt('l j F')) . ".\n\n") }}</textarea></label>
      @if ($setMenus->isNotEmpty())
        <label class="field"><span>Include a set menu <small>(optional)</small></span><select name="menu_id"><option value="">No menu</option>@foreach ($setMenus as $m)<option value="{{ $m->id }}">{{ $m->label() }}</option>@endforeach</select></label>
      @else
        <p class="muted" style="font-size:13px">Tip: make a set menu in Menu (tick “Set menu” in its settings) to send it with your reply and let the group pre-order.</p>
      @endif
      <button class="btn btn-primary">Send reply</button>
      <p class="muted" style="font-size:13px;margin:10px 0 0">Sent from BookSuite with your email as the reply address, so their answer comes to you.</p>
    </form>
    @foreach (array_reverse($e->replies ?? []) as $rep)
      <div class="card"><small class="muted">{{ \Carbon\Carbon::parse($rep['at'])->format(\App\Support\Region::fmt('j M, H:i')) }} · {{ $rep['by'] }}@if (! empty($rep['menu'])) · with {{ $rep['menu'] }}@endif</small><p style="white-space:pre-line;margin:6px 0 0">{{ $rep['text'] }}</p></div>
    @endforeach
  </div>
</div>
@endsection
