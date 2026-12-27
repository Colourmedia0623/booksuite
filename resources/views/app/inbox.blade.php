@extends('layouts.app')
@section('title', __('Inbox'))
@section('heading', __('Inbox'))
@php $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); @endphp
@section('content')
@if ($aiAllowed && ! $keySet)<div class="notice notice-warn">{{ __('The AI assistant is switched on for :v1, but the server’s AI key isn’t set yet, so for now every message comes to the team.', ['v1' => ($r->name)]) }}</div>@endif
<div class="inbox">
  <aside class="card ilist">
    <nav class="tabs" style="margin:0 0 8px">@foreach (['open' => 'Open', 'closed' => 'Closed', 'all' => 'All'] as $k => $l)<a class="{{ $show === $k ? 'on' : '' }}" href="{{ route('app.inbox', [$r, 'show' => $k]) }}">{{ $l }}</a>@endforeach</nav>
    @forelse ($list as $x)
      @php $lm = $x->messages->first(); @endphp
      <a class="iitem{{ $c && $c->id === $x->id ? ' on' : '' }}{{ $x->needs_staff ? ' needs' : '' }}" href="{{ route('app.inbox', [$r, 'c' => $x->id, 'show' => $show]) }}">
        <span class="row" style="justify-content:space-between"><b>{{ $x->label() }}</b><small class="muted">{{ $x->last_at?->timezone($r->timezone)->format(\App\Support\Region::fmt('j M H:i')) }}</small></span>
        <small class="muted">{{ \App\Models\Conversation::CHANNELS[$x->channel] ?? $x->channel }}{{ $x->needs_staff ? __(' · needs a reply') : ($x->ai_on && $aiReady ? __(' · assistant') : '') }}</small>
        @if ($lm)<span class="iprev">{{ $lm->from === 'guest' ? '' : ($lm->from === 'ai' ? __('Assistant: ') : __('You: ')) }}{{ \Illuminate\Support\Str::limit($lm->body, 80) }}</span>@endif
      </a>
    @empty
      <p class="muted" style="padding:10px">{{ __('No conversations:v1. Messages from the chat on your booking pages and guests’ texts arrive here.', ['v1' => ($show === 'open' ? ' waiting' : '')]) }}</p>
    @endforelse
  </aside>
  <section class="card ithread">
    @if ($c)
      <div class="row" style="justify-content:space-between;gap:10px;flex-wrap:wrap;border-bottom:1px solid var(--line);padding-bottom:10px">
        <div><b style="font-size:17px">{{ $c->label() }}</b><br><small class="muted">{{ \App\Models\Conversation::CHANNELS[$c->channel] ?? '' }}{{ $c->contact ? ' · ' . $c->contact : '' }}@if ($c->guest) · <a href="{{ route('app.guests.show', [$r, $c->guest]) }}">{{ __('guest profile') }}</a>@endif</small></div>
        <div class="row" style="gap:6px;flex-wrap:wrap">
          @if ($aiReady)<form method="post" action="{{ route('app.inbox.update', [$r, $c]) }}">@csrf<input type="hidden" name="do" value="{{ $c->ai_on ? 'ai_off' : 'ai_on' }}"><button class="btn btn-ghost btn-sm">{{ $c->ai_on ? __('Stop the assistant') : __('Let the assistant answer') }}</button></form>@endif
          @if ($c->needs_staff)<form method="post" action="{{ route('app.inbox.update', [$r, $c]) }}">@csrf<input type="hidden" name="do" value="done"><button class="btn btn-ghost btn-sm">{{ __('Mark as dealt with') }}</button></form>@endif
          <form method="post" action="{{ route('app.inbox.update', [$r, $c]) }}">@csrf<input type="hidden" name="do" value="{{ $c->status === 'open' ? 'close' : 'reopen' }}"><button class="btn btn-ghost btn-sm">{{ $c->status === 'open' ? __('Close') : __('Reopen') }}</button></form>
        </div>
      </div>
      <div class="imsgs" id="imsgs">
        @foreach ($c->messages as $m)
          <div class="imsg {{ $m->from }}"><small>{{ $m->from === 'guest' ? $c->label() : ($m->from === 'ai' ? __('Assistant') : ($m->user?->name ?? __('Team'))) }} · {{ $m->created_at->timezone($r->timezone)->format(\App\Support\Region::fmt('D j M, H:i')) }}{{ ! empty($m->meta['handover']) ? __(' · passed to the team') : '' }}</small>{!! nl2br(e($m->body)) !!}</div>
        @endforeach
      </div>
      <form method="post" action="{{ route('app.inbox.reply', [$r, $c]) }}" class="ireply">@csrf
        <textarea name="body" rows="3" required maxlength="4000" placeholder="Reply{{ $c->channel === 'sms' ? ' by text' : ($c->channel === 'email' ? ' by email' : ' in the chat') }}…"></textarea>
        <button class="btn btn-primary">{{ __('Send') }}</button>
      </form>
      @if ($c->channel === 'web')<p class="muted" style="font-size:12.5px;margin:6px 0 0">{{ __('Web chat replies show when the guest still has the page open:v1.', ['v1' => ($c->contact ? ', or they can be emailed at ' . $c->contact : '')]) }}</p>@endif
      <script>var im = document.getElementById('imsgs'); im.scrollTop = im.scrollHeight;</script>
    @else
      <p class="muted" style="padding:30px;text-align:center">{{ __('Choose a conversation.') }}</p>
    @endif
  </section>
</div>
@if ($mgr && $aiAllowed)
<form method="post" action="{{ route('app.inbox.settings', $r) }}" class="card" style="margin-top:16px">@csrf
  <h2>{{ __('AI assistant') }}</h2>
  <div class="grid-2">
    <label class="field"><span>{{ __('Its name') }} <small>{{ __('(shown on the chat button)') }}</small></span><input name="assistant_name" maxlength="40" value="{{ $r->setting('assistant_name') }}" placeholder="{{ __('e.g. Ask Larch') }}"></label>
    <div style="display:flex;flex-direction:column;gap:8px;justify-content:center">
      <label class="switch"><input type="checkbox" name="chat_on" value="1" @checked($r->setting('chat_on'))> {{ __('Chat button on your booking pages') }}</label>
      <label class="switch"><input type="checkbox" name="assistant_sms" value="1" @checked($r->setting('assistant_sms'))> {{ __('Also answer incoming texts') }}</label>
    </div>
  </div>
  <label class="field"><span>{{ __('What it should know') }} <small>{{ __('(parking, dogs, dress code, how to find you, things it must never say…)') }}</small></span><textarea name="assistant_notes" rows="6" maxlength="4000">{{ $r->setting('assistant_notes') }}</textarea></label>
  <p class="muted" style="font-size:13px">{{ __('It already knows your address, opening times, menus (with dietary labels and allergens), rooms and policies. It checks real table times and rooms, gives guests a link to book, and never takes bookings, payments or card details itself. Anything it isn’t sure about comes to you here. To put the chat on your own website, add') }} <code>&lt;div data-booksuite-chat="{{ $r->slug }}"&gt;&lt;/div&gt;</code> {{ __('with the widget script from Website widget.') }}</p>
  <button class="btn btn-primary">{{ __('Save') }}</button>
</form>
@endif
@endsection
