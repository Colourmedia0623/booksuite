@extends('layouts.app')
@section('title', 'Waitlist')
@section('heading', 'Waitlist')
@section('content')
<p class="muted" style="margin-top:0">When a booking is cancelled, BookSuite offers the table to people waiting for that day by email and text. You can also offer a table yourself, or press Book to put them straight in the calendar. Diners join the list when their time is full.</p>
<div class="grid-2" style="gap:18px;align-items:start">
  <div>
    @forelse ($entries as $date => $list)
      <div class="card">
        <h2>{{ \Carbon\Carbon::parse($date)->format(\App\Support\Region::fmt('l j F')) }} <small class="muted">· {{ $list->sum('party') }} people waiting</small></h2>
        <div class="blist">
          @foreach ($list as $w)
            <div class="brow" style="grid-template-columns: 1fr auto; cursor:default">
              <div><b>{{ $w->party }} · {{ $w->name }}</b> <span class="badge badge-{{ $w->status === 'offered' ? 'pending' : 'confirmed' }}">{{ \App\Models\WaitlistEntry::STATUSES[$w->status] }}</span><br>
                <small class="muted">{{ $w->window() }}@if ($w->phone) · {{ $w->phone }}@endif @if ($w->email) · {{ $w->email }}@endif</small>
                @if ($w->notes)<br><small>{{ $w->notes }}</small>@endif</div>
              <form method="post" action="{{ route('app.waitlist.update', [$restaurant, $w]) }}" class="row">@csrf
                <button class="btn btn-soft btn-sm" name="do" value="offer">{{ $w->status === 'offered' ? 'Offer again' : 'Offer table' }}</button>
                <button class="btn btn-primary btn-sm" name="do" value="book">Book</button>
                <button class="btn btn-ghost btn-sm" name="do" value="booked" title="They booked another way: take them off the list">Already booked</button>
                <button class="btn btn-ghost btn-sm" name="do" value="remove">Remove</button>
              </form>
            </div>
          @endforeach
        </div>
      </div>
    @empty
      <div class="card"><p class="muted" style="margin:0">Nobody is waiting.</p></div>
    @endforelse
  </div>
  <form class="card" method="post" action="{{ route('app.waitlist.store', $restaurant) }}">@csrf
    <h2>Add someone</h2>
    <div class="grid-2">
      <label class="field"><span>Date</span><input type="date" name="date" min="{{ $today }}" value="{{ old('date', $today) }}" required></label>
      <label class="field"><span>People</span><input type="number" name="party" min="1" max="99" value="{{ old('party', 2) }}" required></label>
      <label class="field"><span>From</span><input type="time" name="from_time" value="{{ old('from_time') }}"></label>
      <label class="field"><span>Until</span><input type="time" name="until_time" value="{{ old('until_time') }}"></label>
    </div>
    <label class="field"><span>Name</span><input name="name" value="{{ old('name') }}" required></label>
    <div class="grid-2">
      <label class="field"><span>Mobile</span><input name="phone" type="tel" value="{{ old('phone') }}"></label>
      <label class="field"><span>Email</span><input name="email" type="email" value="{{ old('email') }}"></label>
    </div>
    <label class="field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="500"></label>
    <button class="btn btn-primary">Add to waitlist</button>
  </form>
</div>
@endsection
