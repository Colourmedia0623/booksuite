{{-- One side of a printable menu. Needs $pg (the side), $d (the design) and the print page's helpers. --}}
@php
    $pw0 = $pg['word'] ?? null; $bigP = $pw0 !== null ? ($pw0 !== '' ? $pw0 : $d['title']) : $big; $w2 = $pg['word2'] ?? $d['word2']; $subP = $pg['subtitle'] ?? $d['subtitle'];
    $hasWord = $pw0 !== null ? $pw0 !== '' : $d['word'] !== ''; $menuP = $pg['menu'];
    $cols = array_fill(0, $d['columns'], []); $weight = array_fill(0, $d['columns'], 0);
    foreach ($pg['secs'] as $sec) { $ci = array_keys($weight, min($weight))[0]; $cols[$ci][] = $sec; $weight[$ci] += 2 + $sec->items->count() * ($d['show_desc'] ? 1.6 : 1); }
@endphp
<div class="sheet sheet-{{ $pg['side'] }} {{ $pg['cover'] ? 'sheet-cover' : '' }}">
  @unless (in_array($d['deco'], ['leaf', 'cutlery', 'none'], true))<div class="deco-layer" data-deco>@include('partials.menu-print-deco')</div>@endunless
  @if ($ts === 'side')<div class="side-word"><span>{{ $bigP }}</span></div>@endif
  <div class="sheet-in">
  <header>
    @if ($d['deco'] === 'leaf')<div class="deco-inline" data-deco>@include('partials.menu-print-deco')</div>@endif
    @switch($ts)
      @case('script')
        @if ($hasWord && $d['title'])<div class="kick">{{ $d['title'] }}</div>@endif
        <div class="word">{{ $bigP }}</div>
        @if ($subP)<div class="sub-x">{{ $subP }}</div>@endif
        @break
      @case('stacked')
        @if ($w2 !== '')<span class="word2">{{ $w2 }}</span>@endif
        <div class="word">{{ $bigP }}</div>
        @if ($d['title'] && $hasWord)<div class="sub-x">{{ $d['title'] }}</div>@endif
        @break
      @case('spaced')
        @if ($d['title'] && $hasWord)<div class="kick">{{ $d['title'] }}</div>@endif
        <div class="word">{{ $bigP }}</div>
        @if ($subP)<div class="sub-x">{{ $subP }}</div>@endif
        @break
      @case('swash')
        <svg viewBox="0 0 400 60" preserveAspectRatio="none" aria-hidden="true"><path d="M0 44C60 46 110 40 150 30C190 20 210 36 240 40C290 46 330 30 400 12" fill="none" stroke="{{ $d['ink'] }}" stroke-width="1.1" stroke-linecap="round"/></svg>
        <div class="word">{{ $bigP }}</div>
        @if ($d['title'] && $hasWord)<div class="sub-x" style="margin-top:6mm">{{ $d['title'] }}</div>@endif
        @break
      @case('festive')
        <div class="word">{{ $bigP }}</div>
        @if ($w2 !== '')<span class="word2">{{ $w2 }}</span>@endif
        @if ($d['title'] && $hasWord)<div class="sub-x">{{ $d['title'] }}</div>@endif
        @break
      @case('side')
        <h1 style="font-size:calc(16pt * var(--s))">{{ $d['title'] }}</h1>
        @if ($subP)<div class="sub">{{ $subP }}</div>@endif
        @break
      @default
        <h1>{{ $d['title'] }}</h1>
        @if ($pw0)<div class="sub">{{ $pw0 }}</div>@endif
        @if ($subP)<div class="sub">{{ $subP }}</div>@endif
    @endswitch
    @if ($menuP && $menuP->is_set && $menuP->set_price_pence && $d['show_prices'])<div class="sub">{{ __(':v1 per person', ['v1' => ($money($menuP->set_price_pence))]) }}</div>@endif
    @if ($pg['side'] === 'front' && $d['intro'])<p class="intro">{{ $d['intro'] }}</p>@endif
  </header>
  @if ($pg['cover'])
    @if ($d['back_text'])<div class="cover-text">{!! nl2br(e($d['back_text'])) !!}</div>@endif
  @else
  <div class="cols">
    @if ($pg['secs']->isEmpty())<p>{{ __('Nothing on this side yet. Choose its sections in the design.') }}</p>@endif
    @foreach ($cols as $colSections)
    <div class="col">
    @foreach ($colSections as $sec)
      <section>
        <h2>{{ $sec->name }}</h2>
        @if ($orn)<span class="orn">{{ $orn }}</span>@endif
        @if ($sec->note)<p class="snote">{{ $sec->note }}</p>@endif
        @foreach ($sec->items as $it)
          @continue(! $it->available && ! $d['show_soldout'])
          @php $price = $d['show_prices'] && $it->price_pence !== null ? ($menuP?->is_set ? ($it->price_pence ? '+' . $money($it->price_pence) : '') : $money($it->price_pence)) : ''; @endphp
          <div class="dish">
            <div class="dl">
              <span class="dn {{ $it->available ? '' : 'out' }}">{{ $it->name }}</span>
              @if ($d['show_diet'] && $it->dietary)<span class="tags">{{ collect($it->dietary)->map(fn ($k) => \App\Models\MenuItem::DIETARY[$k][0] ?? '')->implode(' ') }}</span>@endif
              @if ($price !== '')
                @if ($d['price'] === 'dots')<span class="lead"></span><span class="pr">{{ $price }}</span>
                @elseif ($d['price'] === 'right')<span class="sp"></span><span class="pr">{{ $price }}</span>
                @else<span class="pr after">{{ $price }}</span>@endif
              @endif
            </div>
            @if ($d['show_desc'] && $it->description)<div class="dd">{{ $it->description }}</div>@endif
            @if (($d['show_allergens'] && $it->allergens) || ($d['show_kcal'] && $it->kcal))<div class="alg">@if ($d['show_allergens'] && $it->allergens){{ __('Contains: :v1', ['v1' => (collect($it->allergens)->map(fn ($a) => strtolower(\App\Models\MenuItem::ALLERGENS[$a] ?? $a))->implode(', '))]) }}@endif @if ($d['show_kcal'] && $it->kcal) {{ __('· :v1 kcal', ['v1' => ($it->kcal)]) }} @endif</div>@endif
          </div>
        @endforeach
      </section>
    @endforeach
    </div>
    @endforeach
  </div>
  @endif
  <footer>
    @if ($pg['last'] && $d['show_diet'] && $used->isNotEmpty())<div class="key">@foreach ($used as $k)<span><b>{{ \App\Models\MenuItem::DIETARY[$k][0] ?? '' }}</b> {{ \App\Models\MenuItem::DIETARY[$k][1] ?? '' }}</span>@endforeach</div>@endif
    @if ($pg['last'] && $d['show_notice'])<p class="notice">{{ __('Please tell us about any allergies before you order. Information on the 14 major allergens in each dish is available on request.') }}@if ($menuP && $menuP->sections->flatMap->items->contains(fn ($i) => $i->kcal)) {{ __('Adults need around 2000 kcal a day.') }}@endif</p>@endif
    @if ($d['footer'])<div>{{ $d['footer'] }}</div>@endif
    @if ($d['deco'] === 'cutlery')<div class="deco-inline" data-deco>@include('partials.menu-print-deco')</div>@endif
  </footer>
  </div>
</div>
