{{-- A still drawing of an event's floor plan, for the event order and the client's portal. Needs $f. --}}
@php $fl = $f->floor; $S = 100; @endphp
@if ($fl && ! empty($fl['items']))
<svg class="fp-svg fp-still" viewBox="-40 -40 {{ $fl['w'] * $S + 80 }} {{ $fl['l'] * $S + 80 }}" role="img" aria-label="Floor plan">
  <rect x="0" y="0" width="{{ $fl['w'] * $S }}" height="{{ $fl['l'] * $S }}" class="fp-room"/>
  @foreach ($fl['items'] as $t)
    @php $round = \App\Support\FloorPlan::TYPES[$t['type']][4] ?? false; @endphp
    <g class="fp-item fp-{{ $t['type'] }}" transform="translate({{ $t['x'] * $S }},{{ $t['y'] * $S }}) rotate({{ $t['rot'] }})">
      @if ($round)<ellipse cx="0" cy="0" rx="{{ $t['w'] * $S / 2 }}" ry="{{ $t['h'] * $S / 2 }}" class="fp-top"/>@else<rect x="{{ -$t['w'] * $S / 2 }}" y="{{ -$t['h'] * $S / 2 }}" width="{{ $t['w'] * $S }}" height="{{ $t['h'] * $S }}" rx="6" class="fp-top"/>@endif
      <text x="0" y="8" class="fp-name" transform="rotate({{ -$t['rot'] }})">{{ $t['name'] }}</text>
    </g>
  @endforeach
</svg>
@endif
