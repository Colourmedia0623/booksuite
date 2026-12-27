{{-- Drawings for printable menus, all in the design's own colours. Needs $d (the design). --}}
@php
  $ac = $d['accent']; $ink = $d['ink'];
  $leaf = 'M0 0C6-5.5 19-5.5 27 0C19 5.5 6 5.5 0 0Z';
  // Leaves along a stem: [x, y, angle, scale]
  $branch = function (array $at, string $fill, string $stroke, float $sw = 0) use ($leaf) {
      return collect($at)->map(fn ($l) => '<path d="' . $leaf . '" transform="translate(' . $l[0] . ' ' . $l[1] . ') rotate(' . $l[2] . ') scale(' . ($l[3] ?? 1) . ')" fill="' . $fill . '" stroke="' . $stroke . '" stroke-width="' . $sw . '"/>')->implode('');
  };
  $star = fn ($x, $y, $r, $c) => '<path d="M' . $x . ' ' . ($y - $r) . 'L' . ($x + $r * .28) . ' ' . ($y - $r * .28) . 'L' . ($x + $r) . ' ' . $y . 'L' . ($x + $r * .28) . ' ' . ($y + $r * .28) . 'L' . $x . ' ' . ($y + $r) . 'L' . ($x - $r * .28) . ' ' . ($y + $r * .28) . 'L' . ($x - $r) . ' ' . $y . 'L' . ($x - $r * .28) . ' ' . ($y - $r * .28) . 'Z" fill="' . $c . '"/>';
@endphp
@switch($d['deco'])
  @case('speckle')
    @php mt_srand(7); $dots = ''; foreach ([[55, 100, 0, 30, 46], [0, 38, 72, 100, 40]] as [$x1, $x2, $y1, $y2, $n]) { for ($i = 0; $i < $n; $i++) { $x = mt_rand($x1 * 10, $x2 * 10) / 10; $y = mt_rand($y1 * 10, $y2 * 10) / 10; $edge = min($x2 === 100 ? 100 - $x : $x, $y2 === 100 ? 100 - $y : $y); if (mt_rand(0, 100) > 30 + $edge * 3) { $dots .= '<circle cx="' . $x . '" cy="' . $y . '" r="__(' . (mt_rand(8, 40) / 100) . ')" fill="' . $ac . '"/>'; } } } @endphp
    <svg class="deco deco-full" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">{!! $dots !!}</svg>
    @break
  @case('sprig')
    <svg class="deco deco-sprig" viewBox="0 0 100 120" aria-hidden="true">
      <path d="M98 2C78 22 66 46 58 70S44 106 40 118" fill="none" stroke="{{ $ink }}" stroke-width="1.1" stroke-linecap="round"/>
      <path d="M74 38C82 40 90 46 94 54M63 60C55 58 47 60 41 66M60 72C68 76 74 84 76 94" fill="none" stroke="{{ $ink }}" stroke-width=".9" stroke-linecap="round"/>
      {!! $branch([[88, 12, 160, .9], [84, 18, 20, .8], [78, 28, 150, .9], [74, 34, 30, .9], [94, 54, 60, .7], [70, 46, 140, .9], [66, 52, 35, .9], [41, 66, 200, .8], [61, 66, 150, .9], [76, 94, 75, .7], [52, 86, 140, .9], [50, 92, 40, .9], [44, 104, 130, .8]], 'none', $ink, .9) !!}
      @foreach ([[96, 60], [93, 64], [97, 66], [39, 70], [36, 66], [79, 98], [75, 100]] as [$x, $y])<circle cx="{{ $x }}" cy="{{ $y }}" r="1.6" fill="{{ $ink }}"/>@endforeach
    </svg>
    @break
  @case('leaf')
    <svg class="deco deco-leaf" viewBox="0 0 80 30" aria-hidden="true">
      <path d="M8 22C24 20 44 14 70 6" fill="none" stroke="{{ $ac }}" stroke-width="1" stroke-linecap="round"/>
      {!! $branch([[20, 19.5, -120, .55], [22, 19, -20, .55], [34, 16.5, -115, .6], [36, 16, -15, .6], [48, 12.5, -110, .6], [50, 12, -10, .6], [62, 8.5, -100, .55]], $ac, 'none') !!}
      <circle cx="71" cy="5.6" r="1.8" fill="{{ $ac }}"/>
    </svg>
    @break
  @case('cutlery')
    <svg class="deco deco-cutlery" viewBox="0 0 60 70" aria-hidden="true" fill="none" stroke="{{ $ac }}" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
      <ellipse cx="14" cy="14" rx="6" ry="10"/><path d="M14 24V64M12 50Q14 47 16 50M12 58Q14 55 16 58"/>
      <path d="M24 4V16M28 4V16M32 4V16M36 4V16M24 16Q24 24 30 24Q36 24 36 16M30 24V64M28 52Q30 49 32 52M28 60Q30 57 32 60"/>
      <path d="M48 64V36M48 36C42 30 42 10 48 4C52 10 52 28 48 36M46 52Q48 49 50 52M46 60Q48 57 50 60"/>
    </svg>
    @break
  @case('festive')
    @php $holly = fn ($x, $y, $rot) => '<g transform="translate(' . $x . ' ' . $y . ') rotate(' . $rot . ') scale(.55)">' . '<path d="M0 0C4-3 6-1 9-4C10 0 13 1 16-1C15 3 17 5 20 6C16 7 15 9 16 12C13 10 10 11 9 14C7 11 4 11 0 12C2 8 1 4 0 0Z" fill="#2f6b3a"/><path d="M0 0C-4-3-6-1-9-4C-10 0-13 1-16-1C-15 3-17 5-20 6C-16 7-15 9-16 12C-13 10-10 11-9 14C-7 11-4 11 0 12C-2 8-1 4 0 0Z" fill="#3f7d48"/>' . '<circle cx="0" cy="13" r="3" fill="#b3262b"/><circle cx="4" cy="16" r="2.6" fill="#b3262b"/><circle cx="-4" cy="16" r="2.6" fill="#c3343a"/></g>'; @endphp
    <svg class="deco deco-full" viewBox="0 0 100 141" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      {!! $holly(7, 6, 20) !!}{!! $holly(15, 4, -25) !!}{!! $holly(93, 134, 200) !!}{!! $holly(85, 137, 160) !!}
      @foreach ([[34, 6, 1.6], [70, 9, 1.2], [90, 22, 1.8], [8, 40, 1.2], [95, 70, 1.3], [6, 96, 1.6], [20, 128, 1.2], [60, 134, 1.4], [86, 104, 1], [14, 70, .9]] as [$x, $y, $r]){!! $star($x, $y, $r, '#c9a24a') !!}@endforeach
    </svg>
    @break
  @case('tree')
    @php mt_srand(11); $t = ''; for ($i = 0; $i < 11; $i++) { $y = 30 + $i * 10; $w = 6 + $i * 3.6; foreach ([-1, 1] as $s) { $t .= '<path d="M50 ' . ($y - 2) . 'Q' . (50 + $s * $w * .5) . ' ' . ($y + 3) . ' ' . (50 + $s * $w) . ' ' . ($y + 9) . '" fill="none" stroke="' . $ac . '" stroke-width="__(' . (mt_rand(6, 11) / 10) . ')" stroke-linecap="round"/>'; for ($k = 0; $k < 4; $k++) { $px = 50 + $s * $w * (mt_rand(25, 95) / 100); $py = $y + mt_rand(20, 90) / 10; $t .= '<path d="M' . round($px, 1) . ' ' . round($py, 1) . 'l' . ($s * mt_rand(10, 40) / 10) . ' __(' . (mt_rand(15, 40) / 10) . ')" stroke="' . $ac . '" stroke-width=".6" stroke-linecap="round"/>'; } for ($k = 0; $k < 3; $k++) { $t .= '<circle cx="' . round(50 + $s * $w * (mt_rand(20, 100) / 100), 1) . '" cy="' . round($y + mt_rand(30, 95) / 10, 1) . '" r="__(' . (mt_rand(5, 9) / 10) . ')" fill="' . $ac . '"/>'; } } if (in_array($i, [3, 6, 8, 10], true)) { $bx = 50 + (mt_rand(0, 1) ? 1 : -1) * $w * .55; $t .= '<path d="M' . $bx . ' ' . ($y + 2) . 'v3" stroke="' . $ac . '" stroke-width=".5"/><circle cx="' . $bx . '" cy="' . ($y + 8) . '" r="3.2" fill="none" stroke="' . $ac . '" stroke-width=".7"/><path d="M' . ($bx - 3) . ' ' . ($y + 8) . 'q3 1.6 6 0" fill="none" stroke="' . $ac . '" stroke-width=".5"/>'; } } @endphp
    <svg class="deco deco-tree" viewBox="0 0 100 160" aria-hidden="true">
      <path d="M50 24V146M47 146h6" stroke="{{ $ac }}" stroke-width="1" stroke-linecap="round"/>
      {!! $t !!}
      <path d="M50 12l1.6 5h5l-4 3 1.6 5-4.2-3-4.2 3 1.6-5-4-3h5z" fill="none" stroke="{{ $ac }}" stroke-width=".8" stroke-linejoin="round"/>
      @foreach ([[78, 10, 5], [88, 30, 3.5], [20, 14, 3]] as [$x, $y, $r])<path d="M{{ $x - $r }} {{ $y }}h{{ 2 * $r }}M{{ $x }} {{ $y - $r }}v{{ 2 * $r }}M{{ $x - $r * .7 }} {{ $y - $r * .7 }}l{{ 1.4 * $r }} {{ 1.4 * $r }}M{{ $x + $r * .7 }} {{ $y - $r * .7 }}l{{ -1.4 * $r }} {{ 1.4 * $r }}" stroke="{{ $ac }}" stroke-width=".6" stroke-linecap="round"/>@endforeach
    </svg>
    @break
  @case('image')
    @if ($d['art'])<img class="deco deco-art deco-art-{{ $d['art_place'] }}" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($d['art']) }}" alt="" draggable="false">@endif
    @break
  @case('leaves')
    @php $sage = '#a9b8a2'; $sage2 = '#8fa38a'; @endphp
    <svg class="deco deco-leaves-tl" viewBox="0 0 100 100" aria-hidden="true">
      <path d="M-4 70C20 52 40 30 62 6M20 50C14 36 12 22 14 8M38 32C50 30 62 32 74 38" fill="none" stroke="{{ $sage2 }}" stroke-width="1.1" stroke-linecap="round"/>
      {!! $branch([[2, 66, -60, 1.3], [8, 60, 15, 1.1], [16, 52, -70, 1.3], [24, 44, 5, 1.2], [32, 36, -75, 1.2], [42, 26, -5, 1.1], [50, 18, -80, 1.1], [56, 12, -20, 1], [20, 50, -100, 1.1], [16, 30, -95, 1], [38, 32, 10, 1.1], [56, 34, 25, 1]], $sage, 'none') !!}
      {!! $branch([[12, 56, -40, .9], [28, 40, -50, .9], [46, 22, -45, .8]], $sage2, 'none') !!}
      {!! $star(74, 20, 1.6, '#c9a24a') !!}{!! $star(30, 78, 1.2, '#c9a24a') !!}{!! $star(84, 46, 1, '#c9a24a') !!}
    </svg>
    <svg class="deco deco-leaves-br" viewBox="0 0 100 100" aria-hidden="true">
      <path d="M104 30C80 48 60 70 38 94M80 50C86 64 88 78 86 92M62 68C50 70 38 68 26 62" fill="none" stroke="{{ $sage2 }}" stroke-width="1.1" stroke-linecap="round"/>
      {!! $branch([[98, 34, 120, 1.3], [92, 40, 195, 1.1], [84, 48, 110, 1.3], [76, 56, 185, 1.2], [68, 64, 105, 1.2], [58, 74, 175, 1.1], [50, 82, 100, 1.1], [80, 50, 80, 1.1], [84, 70, 85, 1], [62, 68, 190, 1.1]], $sage, 'none') !!}
      {!! $branch([[88, 44, 140, .9], [72, 60, 130, .9]], $sage2, 'none') !!}
      {!! $star(26, 80, 1.6, '#c9a24a') !!}{!! $star(70, 22, 1.2, '#c9a24a') !!}
    </svg>
    @break
@endswitch
