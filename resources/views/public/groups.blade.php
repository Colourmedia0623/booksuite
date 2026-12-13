@extends('layouts.bare')
@section('title', 'Groups and private dining · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>Groups, parties and private dining</p></div>
    <div class="bookcard-body">
      @if (session('sent'))
        <div class="notice notice-ok" style="font-size:16px">Thank you. We’ve got your enquiry and will email you back soon.</div>
        <p><a href="{{ $r->publicUrl() }}">Back to booking</a></p>
      @else
        <p>Planning a bigger table, a celebration or a work do? Tell us what you have in mind and we’ll come back to you with availability{{ $setMenus->isNotEmpty() ? ', menus' : '' }} and prices.</p>
        @if ($setMenus->isNotEmpty())
          <div class="notice notice-info">Group menus: @foreach ($setMenus as $m)<a href="{{ $r->menuUrl() }}#menu-{{ $m->id }}">{{ $m->label() }}</a>@if (! $loop->last), @endif @endforeach</div>
        @endif
        @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('public.groups.send', $r) }}">@csrf
          <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
          <div class="grid-3">
            <label class="field"><span>How many people?</span><input type="number" name="party" min="2" max="500" value="{{ old('party', $party ?: '') }}" required></label>
            <label class="field"><span>Date</span><input type="date" name="date" min="{{ now()->toDateString() }}" value="{{ old('date') }}" required></label>
            <label class="field"><span>Time <small>(roughly)</small></span><input type="time" name="time" step="900" value="{{ old('time') }}"></label>
          </div>
          <div class="grid-2">
            <label class="field"><span>Occasion</span><input name="occasion" value="{{ old('occasion') }}" maxlength="80" placeholder="Birthday, work party, wake…"></label>
            <label class="field"><span>Budget per person <small>(optional)</small></span><input name="budget" value="{{ old('budget') }}" maxlength="80" placeholder="e.g. around {{ \App\Support\Region::money(3500) }}"></label>
          </div>
          <label class="field"><span>Anything else?</span><textarea name="message" rows="3" maxlength="3000" placeholder="Dietary needs, private room, drinks, cake, accessibility…">{{ old('message') }}</textarea></label>
          <div class="grid-2">
            <label class="field"><span>Your name</span><input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"></label>
            <label class="field"><span>Mobile <small>(optional)</small></span><input type="tel" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel"></label>
          </div>
          <label class="field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email"></label>
          <button class="btn btn-primary btn-lg" style="width:100%">Send enquiry</button>
          <p class="muted" style="font-size:13px;margin-top:10px">We only use your details to reply about this enquiry. <a href="{{ config('booksuite.site_url') }}/privacy">Privacy</a></p>
        </form>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Bookings by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
@endsection
