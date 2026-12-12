<div class="mk mk-diary" aria-hidden="true">
  <div class="mk-diary-head"><b>Friday 19 December</b><span class="mk-pill">48 covers</span></div>
  <div class="mk-hours"><span></span>@foreach (['18:00', '19:00', '20:00', '21:00'] as $h)<span>{{ $h }}</span>@endforeach</div>
  @foreach ([['T1', [[4, 30, 'Ali · 2', 'c1'], [52, 34, 'Sam · 2', 'c2']]], ['T2', [[16, 40, 'Kerr · 4', 'c3'], [64, 26, 'Lee · 3', 'c1']]], ['T3', [[0, 44, 'Birthday · 6', 'c4'], [60, 32, 'Rae · 5', 'c5']]], ['T4', [[30, 36, 'Blocked · private', 'blk']]]] as [$tn, $bks])
    <div class="mk-row"><b>{{ $tn }}</b><div class="mk-lane">@foreach ($bks as [$l, $w, $txt, $c])<i class="{{ $c }}" style="left:{{ $l }}%;width:{{ $w }}%">{{ $txt }}</i>@endforeach</div></div>
  @endforeach
</div>
