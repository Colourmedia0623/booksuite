<div class="mk mk-booking" aria-hidden="true">
  <div class="mk-bar"><i></i><i></i><i></i></div>
  <div class="mk-bk-head"><b>The Olive Tree</b><span>Book a table</span></div>
  <div class="mk-bk-body">
    <div class="mk-lbl">How many people?</div>
    <div class="mk-chips">@foreach ([1, 2, 3, 4, 5, 6] as $n)<span class="{{ $n === 4 ? 'on' : '' }}">{{ $n }}</span>@endforeach</div>
    <div class="mk-lbl">Friday 19 December</div>
    <div class="mk-chips mk-times">@foreach (['6pm', '6:30pm', '7pm', '7:30pm', '8pm', '8:30pm'] as $t)<span class="{{ $t === '7:30pm' ? 'on' : '' }}">{{ $t }}</span>@endforeach</div>
    <div class="mk-ok">✓ You’re booked! Table for 4, Friday at 7:30pm. Confirmation sent.</div>
  </div>
</div>
