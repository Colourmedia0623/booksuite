@extends('layouts.app')
@section('title', __('Jobs'))
@section('heading', __('Holiday lets'))
@php $r = $restaurant; @endphp
@section('content')
@include('app.lets.nav')
@include('partials.flash')
<div class="row" style="gap:8px;margin-bottom:12px"><a class="btn {{ $show === 'open' ? 'btn-primary' : 'btn-ghost' }} btn-sm" href="{{ route('app.lets.jobs', $r) }}">{{ __('To do') }}</a><a class="btn {{ $show === 'done' ? 'btn-primary' : 'btn-ghost' }} btn-sm" href="{{ route('app.lets.jobs', [$r, 'show' => 'done']) }}">{{ __('Done') }}</a></div>
<details class="card" style="margin-bottom:14px"><summary style="cursor:pointer;font-weight:600">{{ __('Add a job') }}</summary>
  <form method="post" action="{{ route('app.lets.job.add', $r) }}" style="margin-top:10px">@csrf
    <div class="grid-2"><label class="field"><span>{{ __('Property') }}</span><select name="type"><option value="">{{ __('General') }}</option>@foreach ($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('How soon') }}</span><select name="urgency">@foreach (\App\Models\StayJob::URGENCY as $k => $l)<option value="{{ $k }}" @selected($k === 'soon')>{{ __($l) }}</option>@endforeach</select></label></div>
    <label class="field"><span>{{ __('What needs doing') }}</span><input name="title" maxlength="120" required></label>
    <label class="field"><span>{{ __('Details') }}</span><textarea name="body" rows="2" maxlength="3000"></textarea></label>
    <button class="btn btn-primary btn-sm">{{ __('Add') }}</button>
  </form>
</details>
<p class="muted" style="margin-top:0">{{ __('Owners report jobs from their owner pages, and see your reply and when it’s done.') }}</p>
@forelse ($jobs as $j)
  <div class="card" style="margin-bottom:10px">
    <div class="row" style="justify-content:space-between;gap:10px;flex-wrap:wrap">
      <div><b>{{ $j->title }}</b> <span class="pill" @if ($j->urgency === 'now') style="background:#f8e4df;color:#8a2d1c" @endif>{{ __(\App\Models\StayJob::URGENCY[$j->urgency] ?? $j->urgency) }}</span><br>
        <small class="muted">{{ $j->type?->name ?? __('General') }} · {{ $j->owner ? __('reported by :v1', ['v1' => $j->owner->name]) : __('added by staff') }} · {{ $j->created_at->format('j M Y') }}@if ($j->done_at) · {{ __('done :v1', ['v1' => $j->done_at->format('j M')]) }}@endif</small></div>
      <form method="post" action="{{ route('app.lets.job.save', [$r, $j]) }}">@csrf<select name="status" onchange="this.form.submit()" aria-label="{{ __('Status') }}">@foreach (\App\Models\StayJob::STATUS as $k => $l)<option value="{{ $k }}" @selected($j->status === $k)>{{ __($l) }}</option>@endforeach</select></form>
    </div>
    @if ($j->body)<p style="margin:8px 0;white-space:pre-line">{{ $j->body }}</p>@endif
    <form method="post" action="{{ route('app.lets.job.save', [$r, $j]) }}" class="row" style="gap:8px;align-items:end">@csrf
      <label class="field" style="margin:0;flex:1"><span>{{ __('Note for the owner') }}</span><input name="reply" maxlength="2000" value="{{ $j->reply }}" placeholder="{{ __('e.g. Plumber booked for Thursday') }}"></label><button class="btn btn-ghost btn-sm">{{ __('Save') }}</button>
    </form>
  </div>
@empty
  <p class="muted">{{ $show === 'done' ? __('Nothing done yet.') : __('Nothing to do. Jobs owners report appear here.') }}</p>
@endforelse
@endsection
