<div class="ui ui-tables" aria-hidden="true">
  <div class="ui-head"><b>Calendar</b><span>Fri 19 Dec · Dinner</span></div>
  <div class="ui-tl">
    <div class="ui-tl-h"><span></span><span>18:00</span><span>19:00</span><span>20:00</span><span>21:00</span></div>
    @foreach ([['T1', [[2, 3, 'Hughes · 2', 'a']]], ['T2', [[0, 3, 'Patel · 4', 'b'], [4, 3, 'Okafor · 3', 'c']]], ['T3', [[1, 4, 'Birthday · 6', 'd']]], ['T4', [[3, 3, 'Lewis · 2', 'a']]], ['T5', [[0, 2, 'Walk-in · 2', 'e'], [3, 4, 'Moreno · 5', 'b']]]] as [$t, $bs])
      <div class="ui-tl-r"><span>{{ $t }}</span><div>@foreach ($bs as [$s, $w, $l, $c])<i class="c-{{ $c }}" style="left:{{ $s * 12.5 }}%;width:{{ $w * 12.5 }}%">{{ $l }}</i>@endforeach</div></div>
    @endforeach
  </div>
  <div class="ui-foot"><span>38 covers</span><span class="ui-alert">! Nut allergy · T3</span></div>
</div>
