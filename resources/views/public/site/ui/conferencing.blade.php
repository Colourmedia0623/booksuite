<div class="ui ui-prop" aria-hidden="true">
  <div class="ui-head"><b>Your proposal</b><span>Sales kick-off · 40 delegates</span></div>
  @foreach ([['Day delegate rate', '40 × £55', '£2,200'], ['65-inch screen and video calling', '1 day', '£120'], ['Breakout room', '1 day', '£180'], ['Three-course dinner', '40 × £42', '£1,680']] as [$a, $b, $c])
    <p><span><b>{{ $a }}</b><small>{{ $b }}</small></span><em>{{ $c }}</em></p>
  @endforeach
  <div class="ui-total"><span>Total</span><b>£4,180</b></div>
  <div class="ui-btn">Accept the proposal</div>
</div>
