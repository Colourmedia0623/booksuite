<div class="ui ui-wd" aria-hidden="true">
  <div class="ui-head"><b>Checklist</b><span>12 of 42 done</span></div>
  <div class="ui-wd-bar"><i style="width:29%"></i></div>
  <small class="ui-wd-month">January</small>
  @foreach ([['Book your photographer', 1], ['Choose your outfit', 1], ['Book your florist', 0], ['Order your cake', 0]] as [$t, $d])<p class="ui-wd-task {{ $d ? 'done' : '' }}"><i>{{ $d ? '✓' : '' }}</i>{{ $t }}</p>@endforeach
</div>
