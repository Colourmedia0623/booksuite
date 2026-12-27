@extends('layouts.bare')
@section('title', ($site['names'] ?? $f->client_name))
@section('bodyclass', 'wd-page ws-page')
@php [$thN, $thA, $thB] = \App\Support\WeddingPlan::THEMES[$site['theme'] ?? 'coast'] ?? \App\Support\WeddingPlan::THEMES['coast']; @endphp
@push('head')<style>:root { {!! $r->weddingVars() !!} --wd-acc: {{ $thA }}; --wd-bg: {{ $thB }}; --brand: {{ $thA }}; }</style><meta name="robots" content="noindex">@endpush
@php
  $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $photo = ! empty($site['photo']) ? \Illuminate\Support\Facades\Storage::disk('public')->url($site['photo']) : asset('assets/wedding/sample-roses.jpg'); // a sample until the couple adds their own
  $names = $site['names'] ?? $f->client_name;
  $rows = collect((array) $f->timeline)->reject(fn ($t) => ! empty($t['staff']))->sortBy('time');
@endphp
@section('content')
<div class="ws {{ ($site['font'] ?? 'serif') === 'sans' ? 'ws-sans' : '' }}">
  @if ($preview && empty($site['published']))<p class="ws-draft">{{ __('Only you can see this. Publish it from your planning page when you’re ready.') }}</p>@endif
  <header class="ws-top"><b class="ws-names">{{ $names }}</b>
    <nav><a href="#welcome" class="on">{{ __('Welcome') }}</a><a href="#day">{{ __('The day') }}</a>@if ($open)<a href="#reply">{{ __('Will you be there?') }}</a>@endif @if (! empty($site['contact']))<a href="#contact">{{ __('Contact') }}</a>@endif</nav>
  </header>
  <section class="ws-hero" id="welcome" @if ($photo) style="background-image:url('{{ $photo }}')" @endif>
    <div><h1>{{ $names }}</h1><p>{{ $fd($f->date, 'jS F Y') }}</p></div>
  </section>
  <section class="ws-sec" id="intro">
    <h2>{{ $site['title'] ?? __('Welcome to our wedding') }}</h2>
    @if (! empty($site['text']))<div class="ws-text">{{ $site['text'] }}</div>@endif
  </section>
  <section class="ws-sec ws-alt" id="day">
    <h2>{{ __('The day') }}</h2>
    <p class="ws-where"><b>{{ $fd($f->date, 'l j F Y') }}</b><br>{{ $r->name }}{{ $r->address ? ', ' . $r->address : '' }}{{ $r->town ? ', ' . $r->town : '' }}</p>
    @if ($rows->count())<ol class="ws-run">@foreach ($rows as $t)<li><b>{{ $t['time'] ?? '' }}</b><span>{{ $t['text'] ?? '' }}</span></li>@endforeach</ol>@endif
    @if ($r->stayTypes()->exists() && $r->allows('stays'))<p><a class="ws-btn" href="{{ route('public.stay.search', [$r, 'arrival' => $f->date->format('Y-m-d'), 'departure' => $f->date->addDay()->format('Y-m-d')]) }}" target="_blank" rel="noopener">{{ __('Book a room at :v1', ['v1' => ($r->name)]) }}</a></p>@endif
  </section>
  @if (session('ok'))<p class="notice notice-ok ws-ok">{{ session('ok') }}</p>@endif
  @if ($errors->any())<p class="notice notice-warn ws-ok">{{ $errors->first() }}</p>@endif
  @if ($open)
  <section class="ws-sec" id="reply">
    <h2>{{ __('Will you be there?') }}</h2>
    @if (! empty($site['reply_text']))<div class="ws-text" style="margin-bottom:12px">{{ $site['reply_text'] }}</div>@endif
    @if (! empty($site['reply_by']))<p>{{ __('Please reply by :v1.', ['v1' => ($fd(\Carbon\CarbonImmutable::parse($site['reply_by']), 'j F Y'))]) }}</p>@endif
    <form method="post" action="{{ route('public.wedsite.reply', $f->site_slug) }}" class="ws-form">@csrf
      <input name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
      <label class="field"><span>{{ __('Your name, as on your invitation') }}</span><input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}"></label>
      <div class="ws-yn"><label><input type="radio" name="coming" value="yes" required @checked(old('coming') === 'yes')> <span>{{ __('Yes, I’ll be there') }}</span></label><label><input type="radio" name="coming" value="no" @checked(old('coming') === 'no')> <span>{{ __('Sorry, I can’t come') }}</span></label></div>
      @if ($courses)
        <div class="ws-menu" data-only-yes>
          <p class="ws-menu-h">{{ __('Your menu') }}</p>
          @foreach ($courses as $co)
            <label class="field"><span>{{ $co['name'] }}</span><select name="choices[{{ $co['key'] }}]"><option value="">{{ __('Choose…') }}</option>@foreach ($co['options'] as $o)<option value="{{ $o['name'] }}" @selected(old('choices.' . $co['key']) === $o['name'])>{{ $o['name'] }}{{ $o['tags'] ? ' (' . implode(', ', $o['tags']) . ')' : '' }}</option>@endforeach</select>
              @if (collect($co['options'])->where('desc', '!=', '')->count())<small class="ws-desc">@foreach ($co['options'] as $o)@if ($o['desc'])<b>{{ $o['name'] }}:</b> {{ $o['desc'] }}<br>@endif @endforeach</small>@endif</label>
          @endforeach
        </div>
      @elseif ($meals)<label class="field"><span>{{ __('Your menu choice') }}</span><select name="meal"><option value="">{{ __('Choose…') }}</option>@foreach ($meals as $m)<option @selected(old('meal') === $m)>{{ $m }}</option>@endforeach</select></label>@endif
      <label class="field"><span>{{ __('Dietary needs or allergies') }}</span><input name="dietary" maxlength="200" value="{{ old('dietary') }}"></label>
      <label class="field"><span>{{ __('Email') }} <small>{{ __('(optional)') }}</small></span><input type="email" name="email" maxlength="190" value="{{ old('email') }}" autocomplete="email"></label>
      <details class="ws-more"><summary>{{ __('Replying for others on your invitation too?') }}</summary>
        @for ($i = 0; $i < 4; $i++)
          <div class="ws-other"><input name="others[{{ $i }}][name]" placeholder="{{ __('Name') }}" maxlength="120">
            @if ($courses)@foreach ($courses as $co)<select name="others[{{ $i }}][choices][{{ $co['key'] }}]" aria-label="{{ $co['name'] }}"><option value="">{{ $co['name'] }}…</option>@foreach ($co['options'] as $o)<option value="{{ $o['name'] }}">{{ $o['name'] }}</option>@endforeach</select>@endforeach
            @elseif ($meals)<select name="others[{{ $i }}][meal]"><option value="">{{ __('Menu choice') }}</option>@foreach ($meals as $m)<option>{{ $m }}</option>@endforeach</select>@endif
            <input name="others[{{ $i }}][dietary]" placeholder="{{ __('Dietary needs') }}" maxlength="200"></div>
        @endfor
      </details>
      <label class="field"><span>{{ __('A message for us') }} <small>{{ __('(optional)') }}</small></span><textarea name="message" rows="2" maxlength="500"></textarea></label>
      <button class="ws-btn">{{ __('Send my reply') }}</button>
    </form>
  </section>
  @endif
  @if (! empty($site['contact']))
  <section class="ws-sec ws-alt" id="contact"><h2>{{ __('Contact') }}</h2><div class="ws-text">{{ $site['contact'] }}</div></section>
  @endif
  <footer class="ws-foot"><span>{{ $names }} · {{ $fd($f->date, 'j F Y') }}</span><span>{{ __('Celebrating at :v1', ['v1' => ($r->name)]) }}</span></footer>
</div>
@endsection
