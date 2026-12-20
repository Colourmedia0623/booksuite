@extends('layouts.bare')
@section('title', 'Website images')
@section('content')
<div style="max-width:1100px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px"><a class="brand" href="{{ route('admin.dashboard') }}">@include('partials.logo') Website images</a>
    <span class="row"><a class="btn btn-ghost" href="{{ config('booksuite.site_url') }}" target="_blank" rel="noopener">View website</a><a class="btn btn-ghost" href="{{ route('admin.dashboard') }}">Business dashboard</a></span></div>
  @include('partials.flash')
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  <p class="muted">Photos for booksuite.co.uk. Each spot shows a placeholder until you add a photo. Use photos you own or have a licence for, and get permission from any restaurant or person shown. Wide JPGs around the suggested size work best.</p>
  <div class="si-grid">
    @foreach ($slots as $key => [$where, $what, $size])
      @php $url = \App\Support\SiteImages::url($key); @endphp
      <div class="card si">
        <div class="si-img">@if ($url)<img src="{{ $url }}" alt="">@else<span>No photo yet</span>@endif</div>
        <b>{{ $where }}</b>
        <small class="muted">{{ $what }} · {{ $size }}px</small>
        <form method="post" action="{{ route('admin.site-images.store') }}" enctype="multipart/form-data" class="row" style="gap:6px;flex-wrap:wrap;margin-top:8px">@csrf
          <input type="hidden" name="key" value="{{ $key }}">
          <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif" required style="max-width:220px">
          <button class="btn btn-primary btn-sm">{{ $url ? 'Replace' : 'Upload' }}</button>
        </form>
        @if ($url)<form method="post" action="{{ route('admin.site-images.destroy') }}" style="margin-top:6px">@csrf<input type="hidden" name="key" value="{{ $key }}"><button class="linkish">Remove</button></form>@endif
      </div>
    @endforeach
  </div>
</div>
<style>
  .si-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 14px; }
  .si { display: flex; flex-direction: column; gap: 3px; }
  .si-img { aspect-ratio: 16 / 10; border-radius: 12px; overflow: hidden; background: repeating-linear-gradient(135deg, #f1eee8 0 12px, #e8e4dc 12px 24px); display: grid; place-items: center; margin-bottom: 8px; color: #8e9283; font-weight: 700; }
  .si-img img { width: 100%; height: 100%; object-fit: cover; }
</style>
@endsection
