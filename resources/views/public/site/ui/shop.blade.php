<div class="ui ui-shop" aria-hidden="true">
  <div class="ui-head"><b>Make your own hamper</b><span>Step 2 of 4</span></div>
  <div class="ui-shopgrid">
    @foreach ([['Farmhouse cheddar', '£6.50', 'c-a', true], ['Damson jam', '£4.20', 'c-b', true], ['Oat biscuits', '£3.80', 'c-d', false], ['Elderflower cordial', '£5.90', 'c-c', true]] as [$n, $p, $c, $in])
      <p class="{{ $in ? 'in' : '' }}"><i class="{{ $c }}"></i><b>{{ $n }}</b><span>{{ $p }}</span><em>{{ $in ? '✓ In' : 'Add' }}</em></p>
    @endforeach
  </div>
  <div class="ui-shopbar"><span>Medium tray</span><span class="ui-shopfill"><i style="width:60%"></i></span><span>3 of 5</span></div>
  <div class="ui-foot"><span>Dispatch Tue 22 Dec · gift message</span><b>£38.70</b></div>
</div>
