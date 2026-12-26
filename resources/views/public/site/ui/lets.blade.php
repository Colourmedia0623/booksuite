<div class="ui ui-lets" aria-hidden="true">
  <div class="ui-head"><b>Fri 9 – Mon 12 May · 4 guests · 1 dog</b><span>3 free</span></div>
  @foreach ([['Beck Cottage', 'Sleeps 4 · dog friendly', '£465', 'c-e'], ['The Old Barn', 'Sleeps 6 · hot tub', '£720', 'c-a'], ['Fellside View', 'Sleeps 4 · wood burner', '£510', 'c-c']] as [$n, $d, $p, $c])
    <p><i class="{{ $c }}"></i><span><b>{{ $n }}</b><small>{{ $d }}</small></span><b>{{ $p }}</b></p>
  @endforeach
  <div class="ui-foot"><span>Short break · 3 nights</span><b>Book</b></div>
</div>
