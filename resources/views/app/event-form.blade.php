@extends('layouts.app')
@section('title', $e->exists ? $e->title : 'New event')
@section('heading', $e->exists ? $e->title : 'New event')
@section('actions')<a class="btn btn-ghost" href="{{ route('app.events', $restaurant) }}">{{ __('← All events') }}</a>@endsection
@section('content')
<div class="grid-2" style="gap:18px;align-items:start">
  <form class="card" method="post" enctype="multipart/form-data" action="{{ $e->exists ? route('app.events.update', [$restaurant, $e]) : route('app.events.store', $restaurant) }}">@csrf
    @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
    <label class="field"><span>{{ __('Title') }}</span><input name="title" value="{{ old('title', $e->title) }}" required maxlength="120" placeholder="{{ __('e.g. Six-course tasting menu') }}"></label>
    <label class="field"><span>{{ __('Description') }}</span><textarea name="description" rows="5" maxlength="3000" placeholder="{{ __('What’s on the menu, what’s included, dress code…') }}">{{ old('description', $e->description) }}</textarea></label>
    <div class="field"><span>{{ __('Picture') }} <small>{{ __('(shown on the event’s page and beside it in your events list; without one, your main photo is used)') }}</small></span>
      <div class="row" style="gap:12px;align-items:center">
        @if ($e->photoUrl())<img src="{{ $e->photoUrl() }}" alt="" style="width:96px;height:72px;object-fit:cover;border-radius:10px">@endif
        <input type="file" name="photo" accept="image/*">
        @if ($e->photoUrl())<label class="check" style="margin:0"><input type="checkbox" name="remove_photo" value="1"> {{ __('Remove') }}</label>@endif
      </div>
    </div>
    <div class="grid-3">
      <label class="field"><span>{{ __('Date') }}</span><input type="date" name="date" value="{{ old('date', $e->starts_at?->format('Y-m-d')) }}" required></label>
      <label class="field"><span>{{ __('Starts') }}</span><input type="time" name="start" value="{{ old('start', $e->starts_at?->format('H:i') ?? '19:00') }}" required></label>
      <label class="field"><span>{{ __('Ends') }}</span><input type="time" name="end" value="{{ old('end', $e->ends_at?->format('H:i') ?? '22:30') }}" required></label>
      <label class="field"><span>{{ __('Places') }}</span><input type="number" name="capacity" min="1" max="2000" value="{{ old('capacity', $e->capacity) }}" required></label>
      <label class="field"><span>{{ __('Most per booking') }}</span><input type="number" name="max_per_booking" min="1" max="50" value="{{ old('max_per_booking', $e->max_per_booking) }}" required></label>
      <label class="field"><span>{{ __('Price per person (') }}@cur)</span><input type="number" name="price" min="0" max="1000" step="0.01" value="{{ old('price', $e->price_pence / 100) }}"><small class="hint">{{ __('0 = free; paid tickets need Stripe connected') }}</small></label>
    </div>
    @php $setMenus = $restaurant->setMenus()->get(); @endphp
    <label class="field"><span>{{ __('Set menu for pre-orders') }} <small>{{ __('(optional)') }}</small></span><select name="menu_id"><option value="">{{ __('None') }}</option>@foreach ($setMenus as $m)<option value="{{ $m->id }}" @selected(old('menu_id', $e->menu_id) == $m->id)>{{ $m->label() }}</option>@endforeach</select>
      <small class="hint">{{ $setMenus->isEmpty() ? __('Make a set menu in Menu first (tick “Set menu” in its settings).') : __('Ticket holders get a link to choose their food, and the kitchen sheet counts the dishes.') }}</small></label>
    <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="published" value="1" @checked(old('published', $e->published))> {{ __('Show on my events page') }}</label>
    <div class="row"><button class="btn btn-primary">{{ __('Save event') }}</button></div>
  </form>
  <div>
    @if ($e->exists)
      <div class="card">
        <h2>{{ __('Guest list') }} <small class="muted">{{ $bookings->whereNotIn('status', ['cancelled'])->sum('party') }} / {{ $e->capacity }}</small></h2>
        @forelse ($bookings as $b)
          <div class="row" style="justify-content:space-between;border-bottom:1px solid var(--line);padding:8px 0">
            <a href="{{ route('app.bookings.show', [$restaurant, $b]) }}"><b>{{ $b->party }} · {{ $b->name }}</b></a>
            <span class="badge badge-{{ $b->status }}">{{ $b->statusLabel() }}</span>
          </div>
        @empty
          <p class="muted">{{ __('No bookings yet. Share') }} <a href="{{ route('public.event', [$restaurant, $e]) }}" target="_blank">{{ __('the event page') }}</a>.</p>
        @endforelse
      </div>
      <form method="post" action="{{ route('app.events.destroy', [$restaurant, $e]) }}">@csrf<button class="btn btn-danger btn-sm">{{ __('Delete event') }}</button></form>
    @endif
  </div>
</div>
@endsection
