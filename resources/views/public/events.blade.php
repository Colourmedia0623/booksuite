@extends('layouts.bare')
@section('title', 'Events at ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>Upcoming events</p></div>
    <div class="bookcard-body">
      @forelse ($events as $e)
        <a class="brow" style="grid-template-columns: 90px 1fr auto; text-decoration:none; color:inherit; margin-bottom:10px; border-left-color: var(--brand)" href="{{ route('public.event', [$r, $e]) }}">
          <div><b>{{ $e->starts_at->format(\App\Support\Region::fmt('D j M')) }}</b><br><small class="muted">{{ $e->starts_at->format('g:ia') }}</small></div>
          <div><b>{{ $e->title }}</b><br><small class="muted">{{ $e->price() }}</small></div>
          <div>{{ $e->left() ? 'Book' : 'Full' }}</div>
        </a>
      @empty
        <p>No events coming up just now. <a href="{{ $r->publicUrl() }}">Book a table</a> instead.</p>
      @endforelse
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Bookings by BookSuite</p>
</div>
@endsection
