@extends('layouts.app')
@section('title', __('Waitlist'))
@section('heading', __('Waitlist'))
@section('content')
<p class="muted" style="margin-top:0">{{ __('When a booking is cancelled, BookSuite offers the table to people waiting for that day by email and text. You can also offer a table yourself, or press Book to put them straight in the calendar. Diners join the list when their time is full.') }}</p>
<div class="grid-2" style="gap:18px;align-items:start">
  <div>
    @forelse ($entries as $date => $list)
      <div class="card">
        <h2>{{ \Carbon\Carbon::parse($date)->format(\App\Support\Region::fmt('l j F')) }} <small class="muted">{{ __('· :v1 people waiting', ['v1' => ($list->sum('party'))]) }}</small></h2>
        <div class="blist">
          @foreach ($list as $w)
            <div class="brow" style="grid-template-columns: 1fr auto; cursor:default">
              <div><b>{{ $w->party }} · {{ $w->name }}</b> <span class="badge badge-{{ $w->status === 'offered' ? 'pending' : 'confirmed' }}">{{ \App\Models\WaitlistEntry::STATUSES[$w->status] }}</span><br>
                <small class="muted">{{ $w->window() }}@if ($w->phone) · {{ $w->phone }}@endif @if ($w->email) · {{ $w->email }}@endif</small>
                @if ($w->notes)<br><small>{{ $w->notes }}</small>@endif</div>
              <form method="post" action="{{ route('app.waitlist.update', [$restaurant, $w]) }}" class="row">@csrf
                <button class="btn btn-soft btn-sm" name="do" value="offer">{{ $w->status === 'offered' ? __('Offer again') : __('Offer table') }}</button>
                <button class="btn btn-primary btn-sm" name="do" value="book">{{ __('Book') }}</button>
                <button class="btn btn-ghost btn-sm" name="do" value="booked" title="{{ __('They booked another way: take them off the list') }}">{{ __('Already booked') }}</button>
                <button class="btn btn-ghost btn-sm" name="do" value="remove">{{ __('Remove') }}</button>
              </form>
            </div>
          @endforeach
        </div>
      </div>
    @empty
      <div class="card"><p class="muted" style="margin:0">{{ __('Nobody is waiting.') }}</p></div>
    @endforelse
  </div>
  <form class="card" method="post" action="{{ route('app.waitlist.store', $restaurant) }}">@csrf
    <h2>{{ __('Add someone') }}</h2>
    <div class="grid-2">
      <label class="field"><span>{{ __('Date') }}</span><input type="date" name="date" min="{{ $today }}" value="{{ old('date', $today) }}" required></label>
      <label class="field"><span>{{ __('People') }}</span><input type="number" name="party" min="1" max="99" value="{{ old('party', 2) }}" required></label>
      <label class="field"><span>{{ __('From') }}</span><input type="time" name="from_time" value="{{ old('from_time') }}"></label>
      <label class="field"><span>{{ __('Until') }}</span><input type="time" name="until_time" value="{{ old('until_time') }}"></label>
    </div>
    <label class="field"><span>{{ __('Name') }}</span><input name="name" value="{{ old('name') }}" required></label>
    <div class="grid-2">
      <label class="field"><span>{{ __('Mobile') }}</span><input name="phone" type="tel" value="{{ old('phone') }}"></label>
      <label class="field"><span>{{ __('Email') }}</span><input name="email" type="email" value="{{ old('email') }}"></label>
    </div>
    <label class="field"><span>{{ __('Notes') }}</span><input name="notes" value="{{ old('notes') }}" maxlength="500"></label>
    <button class="btn btn-primary">{{ __('Add to waitlist') }}</button>
  </form>
</div>
@endsection
