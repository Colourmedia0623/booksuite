<div class="ui ui-wd" aria-hidden="true">
  <div class="ui-head"><b>Budget</b><span>£20,000</span></div>
  @foreach ([['Venue and ceremony', '£11,130', '#eef3e8'], ['Photos and film', '£1,900', '#fbeef3'], ['Flowers and styling', '£1,200', '#fbf8e3'], ['Outfits and beauty', '£2,100', '#f9e4e4']] as [$g, $v, $c])
    <p class="ui-wd-grp" style="background:{{ $c }}"><span>{{ $g }}</span><b>{{ $v }}</b></p>
  @endforeach
  <div class="ui-total"><span>Left to spend</span><b>£3,670</b></div>
</div>
