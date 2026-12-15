<div class="ui ui-wd" aria-hidden="true">
  <div class="ui-head"><b>Guest list</b><span>86 coming</span></div>
  @foreach ([['Amy Ashby', 'Family', 'Beef', ''], ['Ella Brook', 'Friends', 'Hake', 'Nut allergy'], ['Kat Carver', 'Work', 'Risotto (v)', 'Vegan'], ['Leo Dale', 'Family', 'Beef', '']] as [$n, $g, $m, $d])
    <p class="ui-wd-guest"><b>{{ $n }}</b><span>{{ $g }}</span><span>{{ $m }}</span><em>{{ $d }}</em></p>
  @endforeach
  <div class="ui-btn">Upload a spreadsheet</div>
</div>
