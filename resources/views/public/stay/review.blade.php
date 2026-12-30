@extends('layouts.bare')
@section('title', __('Review your stay') . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }
.rv-stars { display: flex; flex-direction: row-reverse; justify-content: flex-end; gap: 4px; }
.rv-stars input { position: absolute; opacity: 0; pointer-events: none; }
.rv-stars label { font-size: 34px; line-height: 1; color: #d8d5cf; cursor: pointer; }
.rv-stars input:checked ~ label, .rv-stars label:hover, .rv-stars label:hover ~ label { color: #e0a526; }
.rv-stars input:focus-visible + label { outline: 2px solid var(--brand, #333); outline-offset: 2px; }
</style><meta name="robots" content="noindex">@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard stays-card">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ __('How was your stay?') }}</p></div>
    <div class="bookcard-body">
      @if ($done)
        <p class="notice notice-ok">{{ __('Thank you — your review is in. It helps other guests, and it means a lot to us.') }}</p>
        <p><b>{{ $done->title }}</b><br>{{ $done->body }}</p>
      @else
        <p>{{ __(':v1, :v2', ['v1' => $s->type?->name, 'v2' => $s->dates()]) }}</p>
        @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('public.stay.review.save', $s->token) }}" class="form">@csrf
          <fieldset style="border:0;padding:0;margin:0 0 14px"><legend style="font-weight:600;margin-bottom:6px">{{ __('Your rating') }}</legend>
            <div class="rv-stars">@for ($i = 5; $i >= 1; $i--)<input type="radio" name="rating" id="rv{{ $i }}" value="{{ $i }}" @checked((int) old('rating') === $i) required><label for="rv{{ $i }}" title="{{ trans_choice(':n star|:n stars', $i, ['n' => $i]) }}">★</label>@endfor</div>
          </fieldset>
          <label class="field"><span>{{ __('Sum it up in a few words') }}</span><input name="title" maxlength="120" value="{{ old('title') }}" placeholder="{{ __('e.g. A perfect week by the lake') }}"></label>
          <label class="field"><span>{{ __('Tell other guests about your stay') }}</span><textarea name="body" rows="5" maxlength="3000" required>{{ old('body') }}</textarea></label>
          <div class="row2">
            <label class="field"><span>{{ __('Your name, as shown') }}</span><input name="name" maxlength="80" required value="{{ old('name', \Illuminate\Support\Str::before(trim((string) $s->name) . ' ', ' ') . ' ' . mb_substr(trim(\Illuminate\Support\Str::after((string) $s->name, ' ')), 0, 1)) }}"></label>
            <label class="field"><span>{{ __('Where you’re from (optional)') }}</span><input name="town" maxlength="80" value="{{ old('town') }}"></label>
          </div>
          <button class="btn" type="submit">{{ __('Send my review') }}</button>
          <p class="muted" style="font-size:13px">{{ __('Your review shows on our website with your name as above. We may reply to it.') }}</p>
        </form>
      @endif
    </div>
  </div>
</div>
@endsection
