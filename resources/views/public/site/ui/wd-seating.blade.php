<div class="ui ui-wd" aria-hidden="true">
  <div class="ui-head"><b>Seating plan</b><span>Drag guests onto tables</span></div>
  <div class="ui-wd-tables">
    @foreach ([['Top table', 8, ['Hannah', 'Tom', 'Jo', 'Sam']], ['Table 1', 10, ['Amy', 'Ben', 'Cara']], ['Table 2', 10, ['Dev', 'Ella', 'Finn', 'Gina']], ['Table 3', 10, ['Hal', 'Jon']]] as [$t, $s, $g])
      <div><b>{{ $t }}</b><small>{{ count($g) }} / {{ $s }}</small><span>@foreach ($g as $x)<i>{{ $x }}</i>@endforeach</span></div>
    @endforeach
  </div>
</div>
