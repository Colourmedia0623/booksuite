<div class="ui ui-acts" aria-hidden="true">
  <div class="ui-head"><b>Things to do</b><span>Book with your stay</span></div>
  @foreach ([['Guided fell walk', '10:00 · 3 hours', '4 places left', '£25'], ['Paddleboarding', '14:00 · 90 mins', '2 places left', '£40'], ['E-bike hire', 'All day', 'Available', '£35'], ['Fly fishing lesson', '09:00 · 2 hours', '1 place left', '£60']] as [$a, $b, $c, $d])
    <p><span><b>{{ $a }}</b><small>{{ $b }} · {{ $c }}</small></span><em>{{ $d }}</em></p>
  @endforeach
</div>
