@extends('layouts.app')
@section('title', 'Make your own')
@section('heading', 'Make your own')
@php $r = $restaurant; @endphp
@section('actions')
  <a class="btn btn-primary" href="{{ route('app.products.create', [$r, 'kind' => 'hamper']) }}">@include('partials.icon', ['name' => 'plus']) Add a base</a>
@endsection
@section('content')
<div style="max-width:1040px">
  <p class="muted" style="margin-top:0;max-width:820px">Things customers make up themselves online. They choose a <b>base</b> (a basket or tray, a gift box, a computer case), fill it from your collections up to its size, then add any extras. In the shop itself they’re ordinary sales: the base and each thing in it are scanned on their own.</p>
  @if (session('status'))<p class="notice">{{ session('status') }}</p>@endif

  <div class="card">
    <div class="row" style="justify-content:space-between;align-items:center;gap:12px"><h2 style="margin:0">Bases</h2><a class="btn btn-sm" href="{{ route('app.products.create', [$r, 'kind' => 'hamper']) }}">+ Add a base</a></div>
    <p class="muted" style="font-size:13.5px">What everything goes in or on. Each one sets how many things fit, which collections it’s filled from, and the most from any one collection (e.g. 2 bottles of wine, 1 graphics card).</p>
    @if ($bases->isEmpty())
      <p class="muted">No bases yet. Add one to let customers make their own.</p>
    @else
      <table class="olist-table myo-table">
        <thead><tr><th></th><th>Base</th><th>Holds</th><th>Filled from</th><th>Limits</th><th>Price</th><th></th></tr></thead>
        @foreach ($bases as $b)
          <tr>
            <td style="width:52px">@if ($b->photoUrl())<img src="{{ $b->photoUrl() }}" alt="" class="myo-thumb">@endif</td>
            <td><b>{{ $b->name }}</b> @unless ($b->available)<small class="badge">Hidden</small>@endunless</td>
            <td>{{ $b->hamper_size }}</td>
            <td><small>{{ collect((array) $b->hamper_fill)->map(fn ($id) => $cols[$id] ?? null)->filter()->implode(', ') ?: 'Every product' }}</small></td>
            <td><small>{{ collect((array) $b->hamper_limits)->map(fn ($n, $id) => ($cols[$id] ?? '?') . ' ' . $n)->implode(', ') ?: '—' }}</small></td>
            <td>{{ $b->price() }}</td>
            <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="{{ route('app.products.edit', [$r, $b]) }}">Edit</a></td>
          </tr>
        @endforeach
      </table>
    @endif
  </div>

  <div class="card">
    <h2 style="margin-top:0">Ready made</h2>
    <p class="muted" style="font-size:13.5px">Made up by you with set contents, bought as they are (e.g. The Fellside hamper). Make one with <b>Add product</b>, then fill in “What’s inside”.</p>
    @forelse ($ready as $p)
      <div class="row" style="justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line)"><span><b>{{ $p->name }}</b> <small class="muted">{{ count($p->inside()) }} things · {{ $p->price() }}</small></span><a class="btn btn-ghost btn-sm" href="{{ route('app.products.edit', [$r, $p]) }}">Edit</a></div>
    @empty
      <p class="muted">None yet.</p>
    @endforelse
  </div>

  <h2 style="margin:26px 0 6px">Words and options for each shop</h2>
  <p class="muted" style="font-size:13.5px;margin-top:0">What customers see. A hamper shop says “basket or tray”, “items” and “ribbon and gift card”; a computer shop might say “case”, “parts” and “extras”. The step-by-step setting and each step’s heading are in Shops.</p>
  @foreach ($shops as $sh)
    @php $m = $sh->myo(); $raw = (array) $sh->myo; @endphp
    <form class="card" method="post" action="{{ route('app.myo.words', [$r, $sh]) }}">@csrf
      <h3 style="margin-top:0">{{ $sh->name }}</h3>
      <div class="grid2">
        <label class="field"><span>One of them is called <small>(e.g. hamper, gift box, case)</small></span><input name="base" maxlength="30" value="{{ $raw['base'] ?? '' }}" placeholder="{{ \App\Models\Shop::MYO['base'] }}"></label>
        <label class="field"><span>Choosing one: “Choose your …” <small>(e.g. basket or tray)</small></span><input name="bases" maxlength="60" value="{{ $raw['bases'] ?? '' }}" placeholder="{{ \App\Models\Shop::MYO['bases'] }}"></label>
        <label class="field"><span>Words in a base’s name <small>(so “Small kraft tray” is a tray; commas between)</small></span><input name="names" maxlength="120" value="{{ $raw['names'] ?? '' }}" placeholder="{{ \App\Models\Shop::MYO['names'] }}"></label>
        <label class="field"><span>What goes in <small>(e.g. items, parts)</small></span><input name="items" maxlength="30" value="{{ $raw['items'] ?? '' }}" placeholder="{{ \App\Models\Shop::MYO['items'] }}"></label>
        <label class="field"><span>The extras step <small>(e.g. ribbon and gift card, extras)</small></span><input name="addons" maxlength="60" value="{{ $raw['addons'] ?? '' }}" placeholder="{{ \App\Models\Shop::MYO['addons'] }}"></label>
      </div>
      <label class="check"><input type="checkbox" name="gifts" value="1" @checked($m['gifts'])> <span><b>They’re gifts</b>: each one can have a gift message, a dispatch date and its own delivery address</span></label>
      <div style="margin-top:10px"><button class="btn">Save {{ $sh->name }}</button> <a class="btn btn-ghost" href="{{ route('app.products', [$r, 'tab' => 'shops']) }}">Step-by-step settings</a></div>
    </form>
  @endforeach
</div>
<style>
.myo-thumb { width: 40px; height: 40px; object-fit: cover; border-radius: 8px; }
.myo-table td { vertical-align: middle; }
</style>
@endsection
