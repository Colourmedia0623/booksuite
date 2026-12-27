@php
  use App\Models\{MenuBoard, MenuItem, MenuPrint};
  $L = $board->look();
  $land = $board->orientation !== 'portrait';
  [$W, $H] = $land ? [1920, 1080] : [1080, 1920];
  $mode = $data['cfg']['mode'] ?? 'menu';
  $promo = $data['promo'];
  $hasPromo = in_array($mode, ['promo', 'mixed'], true) && ($promo->isNotEmpty() || ! empty($data['cfg']['headline']));
  if ($mode === 'mixed' && ! $hasPromo) { $mode = 'menu'; }
  $items = $data['sections']->sum(fn ($s) => $s->items->count());
  $cols = $data['cfg']['columns'] ?? 'auto';
  if ($cols === 'auto') {
      $cols = $land ? ($items > 34 ? 4 : ($items > 14 ? 3 : 2)) : ($items > 14 ? 2 : 1);
      if ($mode === 'mixed') { $cols = max(1, $cols - 1); }
      $cols = min($cols, max(1, $data['sections']->count()));
  }
  $money = fn ($p) => $L['currency'] ? \App\Models\Booking::money($p) : number_format($p / 100, 2);
  $font = fn ($k) => MenuPrint::FONTS[$k][1];
  $title = trim((string) ($data['cfg']['title'] ?? ''));
  $logo = $L['logo'] ? \App\Support\DesignKit::logoUrl($r) : null;
  $split = function (string $t) { $w = preg_split('/\s+/', trim($t), 2); return [$w[0], $w[1] ?? '']; };
@endphp
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ __(':v1 · screen :v2', ['v1' => ($board->name), 'v2' => ($n)]) }}</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/board.css') }}?v={{ @filemtime(public_path('assets/board.css')) }}">
<style>
:root { --bg: {{ $L['bg'] }}; --panel: {{ $L['panel'] }}; --ink: {{ $L['ink'] }}; --muted: {{ $L['muted'] }}; --accent: {{ $L['accent'] }}; --head: {!! $font($L['head']) !!}; --body: {!! $font($L['body']) !!}; --W: {{ $W }}px; --H: {{ $H }}px; --cols: {{ $cols }}; }
</style>
</head>
<body class="mb-body">
<div class="mb mb-{{ $L['style'] }} mb-{{ $land ? 'land' : 'port' }} mb-mode-{{ $mode }}" data-board data-ping="{{ route('public.board.ping', [$board->token, $n]) }}" data-v="{{ $board->version() }}" data-rotate="{{ max(4, (int) $L['rotate']) }}">
  @if ($mode !== 'promo' && ($title !== '' || $logo || $L['clock']))
    <header class="mb-head">
      @if ($logo)<img class="mb-logo" src="{{ $logo }}" alt="">@endif
      @if ($title !== '')@php [$a, $b] = $split($title); @endphp<h1><span class="mb-h1a">{{ $a }}</span>@if ($b !== '') <span class="mb-h1b">{{ $b }}</span>@endif</h1>@endif
      @if ($L['clock'])<time class="mb-clock" data-clock></time>@endif
    </header>
  @endif
  <main class="mb-main">
    @if ($mode !== 'promo')
      <div class="mb-cols" data-fit>
        @foreach ($data['sections'] as $si => $sec)
          @php
            $sizeSets = $sec->items->map(fn ($i) => MenuBoard::sizes($i));
            $common = $sizeSets->filter()->count() >= max(2, (int) ceil($sec->items->count() * .6)) ? array_keys($sizeSets->filter()->first()) : null;
            if ($common && $sizeSets->filter()->contains(fn ($s) => array_keys($s) !== $common)) { $common = null; }
            [$ha, $hb] = $split($sec->name);
          @endphp
          <section class="mb-sec mb-sec-{{ $si % 4 }}">
            <h2 class="mb-h"><span class="mb-ha">{{ $ha }}</span>@if ($hb !== '') <span class="mb-hb">{{ $hb }}</span>@endif</h2>
            @if ($sec->description ?? false)<p class="mb-secnote">{{ $sec->description }}</p>@endif
            @if ($common)
              <table class="mb-grid">
                <thead><tr><th></th>@foreach ($common as $sz)<th>{{ $sz }}</th>@endforeach</tr></thead>
                <tbody>
                  @foreach ($sec->items as $k => $it)
                    @php $sz = $sizeSets[$k]; @endphp
                    <tr class="{{ $it->available ? '' : 'out' }}">
                      <td><b>{{ $it->name }}</b>@if ($L['dietary'] && $it->dietary)<em class="mb-diet">{{ collect($it->dietary)->map(fn ($d) => MenuItem::DIETARY[$d][0] ?? $d)->implode(' ') }}</em>@endif @if (! $it->available)<i class="mb-out">{{ __('Sold out') }}</i>@endif</td>
                      @if ($sz)@foreach ($common as $c)<td class="mb-p">{{ $money($sz[$c]) }}</td>@endforeach
                      @else<td class="mb-p" colspan="{{ count($common) }}">{{ $money($it->price_pence) }}</td>@endif
                    </tr>
                  @endforeach
                </tbody>
              </table>
            @else
              <ul class="mb-items">
                @foreach ($sec->items as $it)
                  @php $sz = MenuBoard::sizes($it); @endphp
                  <li class="{{ $it->available ? '' : 'out' }} {{ $L['photos'] && $it->photoUrl() ? 'has-ph' : '' }}">
                    @if ($L['photos'] && $it->photoUrl())<img class="mb-ph" src="{{ $it->photoUrl() }}" alt="">@endif
                    <div class="mb-it">
                      <div class="mb-row"><b class="mb-name">{{ $it->name }}</b><span class="mb-dots"></span><span class="mb-p">{{ $sz ? collect($sz)->map(fn ($p, $k) => $k . ' ' . $money($p))->implode(' · ') : $money($it->price_pence) }}</span></div>
                      @if (($L['descriptions'] && $it->description) || ($L['dietary'] && $it->dietary) || ! $it->available)
                        <p class="mb-desc">@if (! $it->available)<i class="mb-out">{{ __('Sold out') }}</i> @endif @if ($L['dietary'] && $it->dietary)<em class="mb-diet">{{ collect($it->dietary)->map(fn ($d) => MenuItem::DIETARY[$d][0] ?? $d)->implode(' ') }}</em> @endif{{ $L['descriptions'] ? $it->description : '' }}</p>
                      @endif
                    </div>
                  </li>
                @endforeach
              </ul>
            @endif
          </section>
        @endforeach
      </div>
    @endif
    @if ($hasPromo)
      <aside class="mb-promo" data-promo>
        @if (! empty($data['cfg']['headline']))
          <div class="mb-slide mb-offer on"><p class="mb-offer-a">{{ $data['cfg']['headline'] }}</p>@if (! empty($data['cfg']['subline']))<p class="mb-offer-b">{{ $data['cfg']['subline'] }}</p>@endif</div>
        @endif
        @foreach ($promo as $pi => $it)
          <div class="mb-slide {{ empty($data['cfg']['headline']) && $pi === 0 ? 'on' : '' }}">
            @if ($it->photoUrl())<div class="mb-slide-ph" style="background-image:url('{{ $it->photoUrl() }}')"></div>@endif
            <div class="mb-slide-t"><b>{{ $it->name }}</b>@if ($it->description)<p>{{ $it->description }}</p>@endif<span class="mb-slide-p">{{ $money($it->price_pence) }}</span></div>
          </div>
        @endforeach
      </aside>
    @endif
  </main>
  @if (trim((string) $L['footer']) !== '' && $mode !== 'promo')<footer class="mb-foot">{{ $L['footer'] }}</footer>@endif
</div>
<script src="{{ asset('assets/board.js') }}?v={{ @filemtime(public_path('assets/board.js')) }}"></script>
</body>
</html>
