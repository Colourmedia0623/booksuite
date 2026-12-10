@extends('layouts.app')
@section('title', $g->name)
@section('heading', $g->name)
@section('actions')<a class="btn btn-ghost" href="{{ route('app.guests', $restaurant) }}">← All guests</a>@endsection
@section('content')
<div class="stats">
  <div class="stat stat-1"><b>{{ $g->visits }}</b><span>Visits</span></div>
  <div class="stat stat-3"><b>{{ $bookings->whereNotIn('status', ['cancelled', 'no_show', 'expired'])->sum('party') }}</b><span>Covers booked</span></div>
  <div class="stat stat-2"><b>{{ $g->no_shows }}</b><span>No-shows</span></div>
  <div class="stat stat-4"><b>{{ $g->last_visit_at?->format('j M') ?? '—' }}</b><span>Last visit</span></div>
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
    <label class="field"><span>Notes <small>(staff only: allergies, preferences, favourite table)</small></span><textarea name="notes" rows="4">{{ $g->notes }}</textarea></label>
    <label class="check"><input type="checkbox" name="marketing_opt_in" value="1" @checked($g->marketing_opt_in)> Happy to receive news and offers</label>
    <button class="btn btn-primary">Save guest</button>
  </form>
  <div class="card">
    <h2>Booking history</h2>
    <table class="dtable">
      @forelse ($bookings as $b)
        <tr><td>{{ $b->starts_at->format('D j M Y, H:i') }}</td><td>{{ $b->who() }}</td><td><span class="badge badge-{{ $b->status }}">{{ $b->statusLabel() }}</span></td></tr>
      @empty
        <tr><td class="muted">No bookings yet.</td></tr>
      @endforelse
    </table>
  </div>
</div>
@endsection
