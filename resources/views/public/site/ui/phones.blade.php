{{-- Two phones showing guests' own booking pages: a hotel's rooms and a restaurant's tables (fictional demo venues). --}}
@php $p1 = \App\Support\SiteImages::url('strip-1'); $p2 = \App\Support\SiteImages::url('strip-2'); @endphp
<div class="ph-pair" aria-hidden="true">
  <div class="ph ph-back">
    <div class="ph-screen">
      <div class="ph-brand ph-brand-a">Larch <i>&amp;</i> Lantern</div>
      <div class="ph-pic" @if ($p1) style="background-image:url('{{ $p1 }}')" @endif></div>
      <div class="ph-bar"><div><b>2</b><span>Guests</span></div><div><b>Fri 19</b><span>December</span></div><div><b>2</b><span>Nights</span></div></div>
      @foreach ([['Garden suite', 'Sleeps 2 · Garden view', '£245'], ['Double room', 'Sleeps 2 · Fell view', '£165'], ['Shepherd’s hut', 'Sleeps 2 · Log burner', '£135']] as [$n, $d, $p])
        <div class="ph-room"><div><b>{{ $n }}</b><span>{{ $d }}</span></div><div class="ph-price"><small>from</small><b>{{ $p }}</b><small>a night</small></div></div>
      @endforeach
      <div class="ph-btn ph-btn-a">See prices</div>
    </div>
  </div>
  <div class="ph ph-front">
    <div class="ph-screen">
      <div class="ph-brand ph-brand-b">FELLSIDE <span>BRASSERIE</span></div>
      <div class="ph-pic ph-pic-b" @if ($p2) style="background-image:url('{{ $p2 }}')" @endif></div>
      <div class="ph-bar"><div><b>4</b><span>Guests</span></div><div><b>19:30</b><span>Dinner</span></div><div><b>Fri</b><span>19 Dec</span></div></div>
      <div class="ph-h">Choose a time</div>
      <div class="ph-slots">
        <span>19:00</span><span>19:15</span><span class="full">19:30<small>Full</small></span><span>19:45</span><span>20:00</span><span>20:30</span>
      </div>
      <div class="ph-wait"><b>19:30 is full</b><span>Join the waitlist and we’ll let you know if a table frees up.</span><em>Join the waitlist</em></div>
      <div class="ph-note">Allergies, dietary needs or an occasion? <u>Add a note</u></div>
    </div>
  </div>
</div>
