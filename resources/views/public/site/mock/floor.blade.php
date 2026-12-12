<div class="mk mk-floor" aria-hidden="true">
  <div class="mk-floor-head"><b>Main room</b><span><i class="d x-fr"></i>Free <i class="d x-bk"></i>Booked <i class="d x-st"></i>Seated</span></div>
  <div class="mk-room">
    @foreach ([['T1', 'x-st', 'r', 'Ali · 2'], ['T2', 'x-fr', 'r', ''], ['T3', 'x-bk', 'r', '19:30'], ['T4', 'x-st', '', 'Kerr · 4'], ['T5', 'x-bk', '', '20:00'], ['T6', 'x-fr', 'w', ''], ['T7', 'x-st', 'w', 'Party · 7'], ['T8', 'x-bk', '', '20:15']] as [$n, $s, $shape, $sub])
      <span class="mk-t {{ $s }} {{ $shape }}"><b>{{ $n }}</b>@if ($sub)<small>{{ $sub }}</small>@endif</span>
    @endforeach
  </div>
  <div class="mk-wait"><b>Waitlist</b> · Jo, 2 people, 8pm <span>Table free at 8pm → offer sent</span></div>
</div>
