<div class="ui ui-cal" aria-hidden="true">
  <div class="ui-head"><b>When are you visiting?</b><span>March</span></div>
  <div class="ui-calgrid">
    @foreach (['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $d)<small>{{ $d }}</small>@endforeach
    @php $pr = [null, null, 95, 95, 120, 145, 145, 95, 95, 95, 110, 135, 160, 160, 95, 95, 99, 110, 140, 165, 150, 95, 99, 99, 120, 145, 145, 99]; @endphp
    @foreach ($pr as $i => $p)<span class="{{ $p === null ? 'x' : '' }}{{ in_array($i, [10, 11, 12]) ? ' on' : '' }}">@if ($p !== null)<b>{{ $i - 1 }}</b><em>£{{ $p }}</em>@endif</span>@endforeach
  </div>
  <div class="ui-foot"><span>Fri 9 – Mon 12 March · 3 nights</span><b>£405</b></div>
</div>
