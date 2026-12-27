@extends('layouts.app')
@section('title', __('Make your own'))
@section('heading', __('Make your own'))
@php $r = $restaurant; @endphp
@section('actions')
  <a class="btn btn-primary" href="{{ route('app.products.create', [$r, 'kind' => 'hamper']) }}">@include('partials.icon', ['name' => 'plus']) {{ __('Add a base') }}</a>
@endsection
@section('content')
<div style="max-width:1040px">
  <p class="muted" style="margin-top:0;max-width:820px">{{ __('Things customers make up themselves online. They choose a') }} <b>{{ __('base') }}</b> {{ __('(a basket or tray, a gift box, a computer case), fill it from your collections up to its size, then add any extras. In the shop itself they’re ordinary sales: the base and each thing in it are scanned on their own.') }}</p>
  @if (session('status'))<p class="notice">{{ session('status') }}</p>@endif

  <div class="card">
    <div class="row" style="justify-content:space-between;align-items:center;gap:12px"><h2 style="margin:0">{{ __('Bases') }}</h2><a class="btn btn-sm" href="{{ route('app.products.create', [$r, 'kind' => 'hamper']) }}">{{ __('+ Add a base') }}</a></div>
    <p class="muted" style="font-size:13.5px">{{ __('What everything goes in or on. Each one sets how many things fit, which collections it’s filled from, and the most from any one collection (e.g. 2 bottles of wine, 1 graphics card).') }}</p>
    @if ($bases->isEmpty())
      <p class="muted">{{ __('No bases yet. Add one to let customers make their own.') }}</p>
    @else
      <table class="olist-table myo-table">
        <thead><tr><th></th><th>{{ __('Base') }}</th><th>{{ __('Holds') }}</th><th>{{ __('Filled from') }}</th><th>{{ __('Limits') }}</th><th>{{ __('Price') }}</th><th></th></tr></thead>
        @foreach ($bases as $b)
          <tr>
            <td style="width:52px">@if ($b->photoUrl())<img src="{{ $b->photoUrl() }}" alt="" class="myo-thumb">@endif</td>
            <td><b>{{ $b->name }}</b> @unless ($b->available)<small class="badge">{{ __('Hidden') }}</small>@endunless</td>
            <td>{{ $b->hamper_size }}</td>
            <td><small>{{ collect((array) $b->hamper_fill)->map(fn ($id) => $cols[$id] ?? null)->filter()->implode(', ') ?: __('Every product') }}</small></td>
            <td><small>{{ collect((array) $b->hamper_limits)->map(fn ($n, $id) => ($cols[$id] ?? '?') . ' ' . $n)->implode(', ') ?: '—' }}</small></td>
            <td>{{ $b->price() }}</td>
            <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="{{ route('app.products.edit', [$r, $b]) }}">{{ __('Edit') }}</a></td>
          </tr>
        @endforeach
      </table>
    @endif
  </div>

  <div class="card">
    <h2 style="margin-top:0">{{ __('Ready made') }}</h2>
    <p class="muted" style="font-size:13.5px">{{ __('Made up by you with set contents, bought as they are (e.g. The Fellside hamper). Make one with') }} <b>{{ __('Add product') }}</b>{{ __(', then fill in “What’s inside”.') }}</p>
    @forelse ($ready as $p)
      <div class="row" style="justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line)"><span><b>{{ $p->name }}</b> <small class="muted">{{ __(':v1 things · :v2', ['v1' => (count($p->inside())), 'v2' => ($p->price())]) }}</small></span><a class="btn btn-ghost btn-sm" href="{{ route('app.products.edit', [$r, $p]) }}">{{ __('Edit') }}</a></div>
    @empty
      <p class="muted">{{ __('None yet.') }}</p>
    @endforelse
  </div>

  <h2 style="margin:26px 0 6px">{{ __('Words and options for each shop') }}</h2>
  <p class="muted" style="font-size:13.5px;margin-top:0">{{ __('What customers see. A hamper shop says “basket or tray”, “items” and “ribbon and gift card”; a computer shop might say “case”, “parts” and “extras”. Choosing a base first, step by step, and each step’s heading are set here too.') }}</p>
  @foreach ($shops as $sh)
    @php $m = $sh->myo(); $raw = (array) $sh->myo; @endphp
    <form class="card" method="post" action="{{ route('app.myo.words', [$r, $sh]) }}">@csrf
      <h3 style="margin-top:0">{{ $sh->name }}</h3>
      <div class="grid2">
        <label class="field"><span>{{ __('One of them is called') }} <small>{{ __('(e.g. hamper, gift box, case)') }}</small></span><input name="base" maxlength="30" value="{{ $raw['base'] ?? '' }}" placeholder="{{ \App\Models\Shop::MYO['base'] }}"></label>
        <label class="field"><span>{{ __('Choosing one: “Choose your …”') }} <small>{{ __('(e.g. basket or tray)') }}</small></span><input name="bases" maxlength="60" value="{{ $raw['bases'] ?? '' }}" placeholder="{{ \App\Models\Shop::MYO['bases'] }}"></label>
        <label class="field"><span>{{ __('Words in a base’s name') }} <small>{{ __('(so “Small kraft tray” is a tray; commas between)') }}</small></span><input name="names" maxlength="120" value="{{ $raw['names'] ?? '' }}" placeholder="{{ \App\Models\Shop::MYO['names'] }}"></label>
        <label class="field"><span>{{ __('What goes in') }} <small>{{ __('(e.g. items, parts)') }}</small></span><input name="items" maxlength="30" value="{{ $raw['items'] ?? '' }}" placeholder="{{ \App\Models\Shop::MYO['items'] }}"></label>
        <label class="field"><span>{{ __('The extras step') }} <small>{{ __('(e.g. ribbon and gift card, extras)') }}</small></span><input name="addons" maxlength="60" value="{{ $raw['addons'] ?? '' }}" placeholder="{{ \App\Models\Shop::MYO['addons'] }}"></label>
      </div>
      <fieldset class="field" style="border:0;padding:0;margin:0 0 12px"><span>{{ __('How customers make one') }}</span>
        @foreach ([0 => 'No: customers can add anything in any order', 1 => 'Show everything, greyed out until a basket is chosen', 2 => 'Show only the baskets; the products appear once a basket is chosen', 3 => 'Step by step: 1 choose a basket or tray, 2 fill it, 3 ribbon and gift card, then the basket'] as $v => $l)
          <label class="check"><input type="radio" name="basket_first" value="{{ $v }}" @checked((int) $sh->basket_first === $v)> {{ $l }}</label>
        @endforeach
      </fieldset>
      <fieldset class="field" style="border:0;padding:0;margin:0 0 12px"><span>{{ __('Where it starts') }}</span>
        <label class="check"><input type="radio" name="where" value="shop" @checked($m['where'] === 'shop')> {{ __('On the shop’s front page') }}</label>
        <label class="check"><input type="radio" name="where" value="page" @checked($m['where'] === 'page')> <span>{{ __('Only on its own page: the front page shows your range (ready-made :v1 and everything else) as ordinary products, with a “Make your own :v2” button', ['v1' => (\Illuminate\Support\Str::plural($m['base'])), 'v2' => ($m['base'])]) }}</span></label>
        <p class="muted" style="font-size:13px;margin:4px 0 0">{{ __('A collection page with no :v1 on it always shows as an ordinary page, so a “Ready-made” collection never asks for a basket first.', ['v1' => ($m['bases'])]) }}</p>
      </fieldset>
      <fieldset class="field" style="border:0;padding:0;margin:0 0 12px"><span>{{ __('Step by step: the heading for each step') }} <small>{{ __('(shown at the top of the page, one step at a time; blank uses the wording on the left)') }}</small></span>
        @foreach ([1 => 'Step 1: choose your basket or tray.', 2 => 'Step 2: fill it with your favourites from our selection.', 3 => 'Step 3: add a ribbon and a gift card, if you like.', 4 => 'Step 4: check your basket and check out.'] as $k => $ph)
          <label class="field" style="margin:0 0 6px"><span class="sr-only">{{ __('Step :v1', ['v1' => ($k)]) }}</span><input name="step_texts[{{ $k }}]" maxlength="200" value="{{ old('step_texts.' . $k, ((array) $sh->step_texts)[$k] ?? '') }}" placeholder="{{ $ph }}"></label>
        @endforeach
      </fieldset>
      <label class="check"><input type="checkbox" name="gifts" value="1" @checked($m['gifts'])> <span><b>{{ __('They’re gifts') }}</b>{{ __(': each one can have a gift message, a dispatch date and its own delivery address') }}</span></label>
      <div style="margin-top:10px"><button class="btn">{{ __('Save :v1', ['v1' => ($sh->name)]) }}</button></div>
    </form>
  @endforeach
</div>
<style>
.myo-thumb { width: 40px; height: 40px; object-fit: cover; border-radius: 8px; }
.myo-table td { vertical-align: middle; }
</style>
@endsection
