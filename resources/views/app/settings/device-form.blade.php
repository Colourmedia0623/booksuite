@php use App\Models\Device; $v = fn ($k, $def = null) => old($k, $d?->$k ?? $def); @endphp
<div class="dev-fields">
  <div class="grid-2">
    <label class="field"><span>{{ __('What it is') }}</span><select name="kind">@foreach (Device::KINDS as $k => $l)<option value="{{ $k }}" @selected($v('kind', 'receipt') === $k)>{{ $l }}</option>@endforeach</select></label>
    <label class="field"><span>{{ __('Name') }}</span><input name="name" maxlength="80" required value="{{ $v('name') }}" placeholder="{{ __('e.g. Bar till printer') }}"></label>
  </div>
  <div class="grid-2">
    <label class="field"><span>{{ __('How it connects') }}</span><select name="connection">@foreach (Device::CONNECTIONS as $k => $l)<option value="{{ $k }}" @selected($v('connection', 'epson') === $k)>{{ $l }}</option>@endforeach</select></label>
    <label class="field" data-net><span>{{ __('Address on your network') }}</span><input name="address" maxlength="120" value="{{ $v('address') }}" placeholder="192.168.1.50" inputmode="url" autocomplete="off"></label>
  </div>
  <div class="grid-2">
    <label class="field"><span>{{ __('Paper') }}</span><select name="width"><option value="80" @selected((int) $v('width', 80) === 80)>{{ __('80 mm') }}</option><option value="58" @selected((int) $v('width', 80) === 58)>{{ __('58 mm') }}</option></select></label>
    <label class="field" data-receipt><span>{{ __('For') }}</span><select name="till_id"><option value="">{{ __('Every till') }}</option>@foreach ($tills as $t)<option value="{{ $t->id }}" @selected((string) $v('till_id') === (string) $t->id)>{{ $t->name }}</option>@endforeach</select></label>
  </div>
  <label class="switch" data-receipt style="margin-bottom:8px"><input type="hidden" name="drawer" value="0"><input type="checkbox" name="drawer" value="1" @checked($v('drawer'))> {{ __('A cash drawer is plugged into this printer') }}</label>
  <p class="muted" data-drawer-note style="font-size:12.5px;margin:0 0 10px">{{ __('With normal printing, set the printer’s own settings to open the drawer when it prints. To open it for cash and “No sale”, use an Epson or Star network printer.') }}</p>
</div>
