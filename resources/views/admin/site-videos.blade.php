@extends('layouts.bare')
@section('title', 'Website videos')
@section('content')
@php use App\Support\SiteVideos; $site = config('booksuite.site_url'); @endphp
<div style="max-width:1100px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px"><a class="brand" href="{{ route('admin.dashboard') }}">@include('partials.logo') Website videos</a>
    <span class="row"><a class="btn btn-ghost" href="{{ route('admin.site-images') }}">Website images</a><a class="btn btn-ghost" href="{{ $site }}/features" target="_blank" rel="noopener">View features</a></span></div>
  @include('partials.flash')
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  <p class="muted">A short video for each feature page. Name each file after the feature, for example <b>floor-plan.mp4</b>, with a <b>floor-plan.jpg</b> still for before it plays. You can choose several files at once.</p>
  <form class="card row" method="post" action="{{ route('admin.site-videos.store') }}" enctype="multipart/form-data" style="gap:10px;flex-wrap:wrap">@csrf
    <input type="file" name="files[]" accept="video/mp4,image/jpeg" multiple required data-videos>
    <button class="btn btn-primary">Upload</button>
  </form>
  <div class="card" style="padding:8px;margin-top:16px">
    <table class="dtable">
      <thead><tr><th>Feature page</th><th>File name</th><th>Video</th><th></th></tr></thead>
      @foreach ($features as $slug => $f)
        @php $v = SiteVideos::url($slug); $p = SiteVideos::url($slug, 'jpg'); @endphp
        <tr>
          <td><a href="{{ $site }}/features/{{ $slug }}" target="_blank" rel="noopener"><b>{{ $f['name'] }}</b></a></td>
          <td><code>{{ $slug }}.mp4</code></td>
          <td>@if ($v)<a href="{{ $v }}" target="_blank" rel="noopener">@if ($p)<img src="{{ $p }}" alt="" style="width:120px;border-radius:6px;vertical-align:middle">@else Play @endif</a>@else<span class="muted">None yet</span>@endif</td>
          <td>@if ($v)<form method="post" action="{{ route('admin.site-videos.destroy') }}">@csrf<input type="hidden" name="feature" value="{{ $slug }}"><button class="linkish">Remove</button></form>@endif</td>
        </tr>
      @endforeach
    </table>
  </div>
</div>
@endsection
