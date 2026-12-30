@extends('layouts.app')
@section('title', __('Guest reviews'))
@section('heading', __('Holiday lets'))
@php $r = $restaurant; @endphp
@section('content')
@include('app.lets.nav')
<form method="get" class="row" style="gap:8px;align-items:end;margin-bottom:14px">
  <label class="field" style="margin:0"><span>{{ __('Property') }}</span><select name="type" onchange="this.form.submit()"><option value="">{{ __('All properties') }}</option>@foreach ($types as $t)<option value="{{ $t->id }}" @selected((int) request('type') === $t->id)>{{ $t->name }}@if (isset($sums[$t->id])) · {{ $sums[$t->id]['avg'] }}★ ({{ $sums[$t->id]['n'] }})@endif</option>@endforeach</select></label>
</form>
<p class="muted" style="max-width:720px">{{ __('Guests are asked for a review by email the day after they leave. Reviews show on your website straight away, on the property’s page and its card. Hide any that shouldn’t be there, and reply if you like: your reply shows under the review.') }}</p>
@forelse ($reviews as $rv)
  <div class="card" style="margin-bottom:12px;{{ $rv->hidden ? 'opacity:.6' : '' }}">
    <div class="row" style="justify-content:space-between;gap:10px;flex-wrap:wrap">
      <div><b style="color:#c48a12">{{ str_repeat('★', $rv->rating) }}<span style="color:#d8d5cf">{{ str_repeat('★', 5 - $rv->rating) }}</span></b> · <b>{{ $rv->type?->name ?? __('(property removed)') }}</b>
        <span class="muted">· {{ $rv->name }}@if ($rv->town), {{ $rv->town }}@endif · {{ $rv->stayed_on ? __('stayed :v1', ['v1' => $rv->stayed_on->format('M Y')]) : '' }} · {{ $rv->created_at->format('j M Y') }}</span>@if ($rv->hidden) <span class="pill">{{ __('Hidden') }}</span>@endif</div>
      <form method="post" action="{{ route('app.lets.review.save', [$r, $rv]) }}">@csrf<input type="hidden" name="hidden" value="{{ $rv->hidden ? 0 : 1 }}"><button class="btn btn-ghost btn-sm" type="submit">{{ $rv->hidden ? __('Show on the website') : __('Hide from the website') }}</button></form>
    </div>
    @if ($rv->title)<p style="margin:8px 0 2px"><b>{{ $rv->title }}</b></p>@endif
    <p style="margin:4px 0 10px;white-space:pre-line">{{ $rv->body }}</p>
    <form method="post" action="{{ route('app.lets.review.save', [$r, $rv]) }}" class="row" style="gap:8px;align-items:end">@csrf
      <label class="field" style="margin:0;flex:1"><span>{{ __('Your reply (optional)') }}</span><textarea name="reply" rows="2" maxlength="2000">{{ $rv->reply }}</textarea></label>
      <button class="btn btn-sm" type="submit">{{ __('Save reply') }}</button>
    </form>
  </div>
@empty
  <p class="muted">{{ __('No reviews yet. They’ll appear here as guests send them.') }}</p>
@endforelse
{{ $reviews->links() }}
@endsection
