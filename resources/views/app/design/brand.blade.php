@extends('layouts.app')
@section('title', 'Brand kit')
@section('heading', 'Brand kit')
@php $r = $restaurant; $fonts = \App\Support\DesignKit::fonts(); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.design', $r) }}">← Design studio</a>@endsection
@section('content')
<form method="post" action="{{ route('app.design.brand.save', $r) }}" enctype="multipart/form-data" class="brand-kit">@csrf
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  <div class="card">
    <h2>Logo</h2>
    <p class="muted" style="margin-top:0">Shown on emails, your booking page, vouchers, QR cards and posters (where switched on). A PNG with a see-through background works best. Up to 4MB.</p>
    <div class="bk-row">
      <div class="bk-img bk-logo">@if ($logo)<img src="{{ $logo }}" alt="Your logo">@else<span class="muted">No logo yet</span>@endif</div>
      <div><input type="file" name="logo" accept="image/png,image/jpeg,image/webp">
        @if ($logo)<label class="check" style="margin-top:8px"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label>@endif</div>
    </div>
  </div>
  <div class="card">
    <h2>Photo</h2>
    <p class="muted" style="margin-top:0">A wide photo of your food or room, for email banners, the booking page, vouchers and posters. Only use photos you own or have permission to use. Up to 8MB.</p>
    <div class="bk-row">
      <div class="bk-img bk-photo">@if ($photo)<img src="{{ $photo }}" alt="Your photo">@else<span class="muted">No photo yet</span>@endif</div>
      <div><input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        @if ($photo)<label class="check" style="margin-top:8px"><input type="checkbox" name="remove_photo" value="1"> Remove photo</label>@endif</div>
    </div>
  </div>
  <div class="card">
    <h2>Colours and fonts</h2>
    <div class="grid-4">
      <label class="field"><span>Your colour</span><input type="color" name="brand_colour" value="{{ $r->brand_colour ?: '#5f6d52' }}"><small class="hint">Buttons, headers and accents.</small></label>
      <label class="field"><span>Text colour</span><input type="color" name="w_text" value="{{ $s['w_text'] ?: '#2b2f27' }}"></label>
      <label class="field"><span>Heading font</span><select name="font_head">@foreach ($fonts as $k => [$l])<option value="{{ $k }}" @selected(($s['font_head'] ?? 'jakarta') === $k)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>Text font</span><select name="font_body">@foreach ($fonts as $k => [$l])<option value="{{ $k }}" @selected(($s['font_body'] ?? 'jakarta') === $k)>{{ $l }}</option>@endforeach</select></label>
    </div>
    <p class="muted" style="font-size:13px;margin:0">Templates that use “your colour” change with it. In any design, “Use my brand colour and fonts” applies these.</p>
  </div>
  <button class="btn btn-primary">Save brand kit</button>
</form>
@endsection
