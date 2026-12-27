@extends('layouts.app')
@section('title', __('Suppliers'))
@section('heading', __('Suppliers'))
@php $r = $restaurant; @endphp
@section('content')
@include('app.stock.tabs')
<div class="grid-2" style="gap:18px;align-items:start">
  <div>
    @forelse ($suppliers as $sp)
      <form class="card" method="post" action="{{ route('app.stock.suppliers.update', [$r, $sp]) }}">@csrf
        <div class="row" style="justify-content:space-between"><h2 style="margin:0">{{ $sp->name }}</h2><small class="muted">{{ __(':v1 items', ['v1' => ($sp->items_count)]) }}</small></div>
        <div class="grid-2">
          <label class="field"><span>{{ __('Name') }}</span><input name="name" value="{{ $sp->name }}" required maxlength="120"></label>
          <label class="field"><span>{{ __('Contact') }}</span><input name="contact" value="{{ $sp->contact }}" maxlength="120"></label>
          <label class="field"><span>{{ __('Email for orders') }}</span><input type="email" name="email" value="{{ $sp->email }}" maxlength="190"></label>
          <label class="field"><span>{{ __('Phone') }}</span><input name="phone" value="{{ $sp->phone }}" maxlength="40"></label>
          <label class="field"><span>{{ __('Your account number') }}</span><input name="account_no" value="{{ $sp->account_no }}" maxlength="60"></label>
          <label class="field"><span>{{ __('Notes') }} <small>{{ __('(delivery days, cut-off)') }}</small></span><input name="notes" value="{{ $sp->notes }}" maxlength="500"></label>
        </div>
        <button class="btn btn-ghost btn-sm">{{ __('Save') }}</button>
      </form>
    @empty<div class="card"><p class="muted" style="margin:0">{{ __('No suppliers yet.') }}</p></div>@endforelse
  </div>
  <form class="card" method="post" action="{{ route('app.stock.suppliers.store', $r) }}">@csrf
    <h2>{{ __('Add a supplier') }}</h2>
    @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
    <label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="120" placeholder="{{ __('e.g. Local brewery, cash and carry') }}"></label>
    <label class="field"><span>{{ __('Contact') }}</span><input name="contact" maxlength="120"></label>
    <label class="field"><span>{{ __('Email for orders') }}</span><input type="email" name="email" maxlength="190"></label>
    <label class="field"><span>{{ __('Phone') }}</span><input name="phone" maxlength="40"></label>
    <label class="field"><span>{{ __('Your account number') }}</span><input name="account_no" maxlength="60"></label>
    <label class="field"><span>{{ __('Notes') }}</span><input name="notes" maxlength="500"></label>
    <button class="btn btn-primary">{{ __('Add') }}</button>
  </form>
</div>
@endsection
