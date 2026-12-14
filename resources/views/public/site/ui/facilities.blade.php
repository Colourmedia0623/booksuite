<div class="ui ui-courts" aria-hidden="true">
  <div class="ui-head"><b>Courts &amp; classes</b><span>Today</span></div>
  <div class="ui-cgrid">
    <small></small><small>Court 1</small><small>Court 2</small><small>Pool</small>
    @foreach ([['17:00', ['Doubles', '', 'Lanes 6/8']], ['18:00', ['Coaching', 'Padel', 'Lanes 8/8']], ['19:00', ['', 'Squash', 'Aqua fit 14/20']]] as [$t, $cs])
      <small>{{ $t }}</small>@foreach ($cs as $i => $c)<span class="{{ $c ? 'on c' . $i : '' }}">{{ $c ?: 'Free' }}</span>@endforeach
    @endforeach
  </div>
</div>
