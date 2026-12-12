<div class="mk mk-till" aria-hidden="true">
  <div class="mk-till-head"><b>Table 4</b><span>Kerr · 4 guests · Sam</span></div>
  @foreach ([['2 × Polenta bravas', '17.80', 'Starters · sent'], ['1 × Korean-style tofu', '12.00', 'Mains · held'], ['3 × Latte', '12.75', 'Drinks · sent'], ['1 × Pinot, 175ml', '7.45', 'Drinks · sent']] as [$n, $p, $s])
    <div class="mk-till-line"><span><b>{{ $n }}</b><small>{{ $s }}</small></span><b>£{{ $p }}</b></div>
  @endforeach
  <div class="mk-till-total"><span>Total</span><b>£50.00</b></div>
  <div class="mk-till-btns"><span>Send to kitchen</span><span class="on">Print bill</span></div>
</div>
