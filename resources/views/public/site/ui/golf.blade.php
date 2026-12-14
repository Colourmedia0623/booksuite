<div class="ui ui-tee" aria-hidden="true">
  <div class="ui-head"><b>Tee sheet</b><span>Lakeside · Sat</span></div>
  @foreach ([['08:00', 'Fletcher four-ball', 4, 'Member'], ['08:10', 'Moss', 2, 'Visitor'], ['08:20', '', 0, ''], ['08:30', 'Club competition', 4, 'Member'], ['08:40', 'Hall', 3, 'Visitor'], ['08:50', '', 0, '']] as [$t, $n, $p, $k])
    <p class="{{ $n ? '' : 'free' }}"><b>{{ $t }}</b><span>{{ $n ?: 'Free' }}</span><em>@for ($i = 0; $i < 4; $i++)<i class="{{ $i < $p ? 'on' : '' }}"></i>@endfor</em><small>{{ $k }}</small></p>
  @endforeach
</div>
