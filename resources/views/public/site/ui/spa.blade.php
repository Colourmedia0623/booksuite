<div class="ui ui-spa" aria-hidden="true">
  <div class="ui-head"><b>Spa calendar</b><span>Therapists</span></div>
  <div class="ui-grid3">
    @foreach (['Amy' => [[0, 2, 'Hot stone massage', 'b', ''], [3, 2, 'Facial', 'a', '']], 'Ben' => [[1, 3, 'Couples ritual', 'c', '! Pregnant']], 'Cara' => [[0, 1, 'Manicure', 'd', ''], [2, 2, 'Deep tissue', 'b', '']]] as $who => $as)
      <div><small>{{ $who }}</small>@foreach ($as as [$s, $h, $l, $c, $m])<i class="c-{{ $c }}{{ $m ? ' med' : '' }}" style="top:{{ 22 + $s * 30 }}px;height:{{ $h * 30 - 4 }}px"><b>{{ $l }}</b>@if ($m)<em>{{ $m }}</em>@endif</i>@endforeach</div>
    @endforeach
  </div>
</div>
