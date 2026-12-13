@extends('layouts.app')
@section('title', $g->name)
@section('heading', $g->name)
@section('actions')<a class="btn btn-ghost" href="{{ route('app.guests', $restaurant) }}">← All guests</a>@endsection
@section('content')
@if ($blocked ?? null)
  <div class="notice notice-warn">
    @if ($blocked->reason === 'complaint')
      {{ $g->email }} marked one of our emails as spam on {{ $blocked->created_at->format(\App\Support\Region::fmt('j M Y')) }}, so BookSuite no longer emails this address.
    @else
      Emails to {{ $g->email }} bounced on {{ $blocked->created_at->format(\App\Support\Region::fmt('j M Y')) }} (the address doesn’t exist or won’t accept mail), so BookSuite no longer emails it. If the guest gives you a new address, update it below.
    @endif
  </div>
@endif
<div class="stats">
  <div class="stat stat-1"><b>{{ $g->visits }}</b><span>Visits</span></div>
  <div class="stat stat-3"><b>{{ $bookings->whereNotIn('status', ['cancelled', 'no_show', 'expired'])->sum('party') }}</b><span>Covers booked</span></div>
  <div class="stat stat-2"><b>{{ $g->no_shows }}</b><span>No-shows</span></div>
  <div class="stat stat-4"><b>{{ $g->last_visit_at?->format(\App\Support\Region::fmt('j M')) ?? '—' }}</b><span>Last visit</span></div>
</div>
<div class="grid-2" style="gap:18px;align-items:start">
  <form class="card" method="post" action="{{ route('app.guests.update', [$restaurant, $g]) }}">@csrf
    <h2>Details</h2>
    <label class="field"><span>Name</span><input name="name" value="{{ $g->name }}" required></label>
    <div class="grid-2">
      <label class="field"><span>Email</span><input type="email" name="email" value="{{ $g->email }}"></label>
      <label class="field"><span>Phone</span><input name="phone" value="{{ $g->phone }}"></label>
    </div>
    <div class="field"><span>Tags</span>
      <div style="display:flex;flex-wrap:wrap;gap:8px">
        @foreach (array_unique(array_merge(\App\Models\Guest::TAGS, $g->tags ?? [])) as $t)
          <label class="check" style="margin:0"><input type="checkbox" name="tags[]" value="{{ $t }}" @checked(in_array($t, $g->tags ?? []))> <span class="tag tag-{{ $t }}">{{ $t }}</span></label>
        @endforeach
      </div>
      <input class="input" name="new_tag" placeholder="Add your own tag" maxlength="30" style="margin-top:8px">
    </div>
    <label class="field"><span>Allergies and dietary needs <small>(shown in red on every booking)</small></span><input name="allergies" value="{{ $g->allergies }}" maxlength="500" placeholder="e.g. Nut allergy (severe), coeliac"></label>
    <label class="field"><span>Notes <small>(staff only: preferences, favourite table)</small></span><textarea name="notes" rows="4">{{ $g->notes }}</textarea></label>
    <label class="check"><input type="checkbox" name="marketing_opt_in" value="1" @checked($g->marketing_opt_in)> Happy to receive news and offers</label>
    <button class="btn btn-primary">Save guest</button>
  </form>
  <div class="card">
    <h2>Booking history</h2>
    <table class="dtable">
      @forelse ($bookings as $b)
        <tr><td>{{ $b->starts_at->format(\App\Support\Region::fmt('D j M Y, H:i')) }}</td><td>{{ $b->who() }}</td><td><span class="badge badge-{{ $b->status }}">{{ $b->statusLabel() }}</span></td></tr>
      @empty
        <tr><td class="muted">No bookings yet.</td></tr>
      @endforelse
    </table>
  </div>
</div>
@if (auth()->user()->can_($restaurant, 'manager'))
<div class="card" style="margin-top:18px">
  <h2>Their data</h2>
  <p class="muted" style="margin-top:0">If this guest asks what you hold about them, or asks you to delete it, you have one month to reply.</p>
  <div class="row" style="gap:8px;flex-wrap:wrap">
    <a class="btn btn-ghost" href="{{ route('app.guests.data', [$restaurant, $g]) }}">Download everything we hold</a>
    <form method="post" action="{{ route('app.guests.forget', [$restaurant, $g]) }}" onsubmit="return confirm('Remove this guest’s name, email, phone, notes and allergies from everything? This can’t be undone.')">@csrf<button class="btn btn-danger">Delete their personal details</button></form>
  </div>
</div>
@endif
@endsection
