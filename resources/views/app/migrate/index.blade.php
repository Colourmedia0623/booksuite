@extends('layouts.app')
@section('title', __('Move to BookSuite'))
@section('heading', __('Move to BookSuite'))
@section('content')
@php $r = $restaurant; @endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
    <div class="card">
      <h2 style="margin-top:0">{{ __('Bring your data across from another system') }}</h2>
      <p>{{ __('Export a file from your old booking system, till or website (most have an') }} <b>{{ __('Export') }}</b> {{ __('or') }} <b>{{ __('Download CSV') }}</b> {{ __('button), and upload it here. We match its columns for you, show you exactly what will come across, and nothing is added until you say so.') }}</p>
      <ul class="mg-ticks">
        <li>{{ __('Nobody is emailed or texted when their details come across') }}</li>
        <li>{{ __('Guests already in BookSuite are matched by email or phone, never doubled up') }}</li>
        <li>{{ __('Past bookings, cancelled bookings and used-up vouchers are left behind') }}</li>
        <li>{{ __('Your file is deleted as soon as it’s imported') }}</li>
      </ul>
    </div>
    <form class="card" method="post" action="{{ route('app.settings.migrate.upload', $r) }}" enctype="multipart/form-data">@csrf
      <h2 style="margin-top:0">{{ __('1. What’s in the file?') }}</h2>
      <div class="mg-kinds">
        @foreach ($kinds as $k => [$name, $what])
          <label class="mg-kind"><input type="radio" name="kind" value="{{ $k }}" required @checked(old('kind') === $k)><span><b>{{ $name }}</b><small>{{ $what }}</small></span></label>
        @endforeach
      </div>
      <h2>{{ __('2. Choose the file') }}</h2>
      <label class="field"><span>{{ __('CSV file, up to 20 MB') }}</span><input type="file" name="file" accept=".csv,.txt,.tsv,text/csv" required></label>
      <p class="muted" style="font-size:13px;margin-top:-6px">{{ __('Got an Excel file? Open it and use') }} <b>{{ __('File, Save as, CSV') }}</b>{{ __('. Google Sheets:') }} <b>{{ __('File, Download, CSV') }}</b>{{ __('. One kind of thing per file: upload guests and bookings separately.') }}</p>
      <button class="btn btn-primary">{{ __('Upload and check') }}</button>
    </form>
    <div class="card">
      <h2 style="margin-top:0">{{ __('Would rather we did it?') }}</h2>
      <p style="margin-bottom:0">{{ __('Send the export to') }} <a href="mailto:info@booksuite.net">{{ __('info@booksuite.net') }}</a> {{ __('and we’ll bring it across for you. On the Pro plan it’s part of setting you up.') }}</p>
    </div>
  </div>
</div>
<style>
.mg-ticks { margin: 0; padding: 0; list-style: none; display: grid; gap: 6px; }
.mg-ticks li::before { content: "✓"; color: var(--brand, #5f6b50); font-weight: 800; margin-right: 8px; }
.mg-kinds { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 8px; margin-bottom: 18px; }
.mg-kind { position: relative; cursor: pointer; }
.mg-kind input { position: absolute; opacity: 0; inset: 0; }
.mg-kind span { display: block; height: 100%; padding: 12px 14px; border: 1px solid var(--line, #e4e0d6); border-radius: 12px; background: #fff; }
.mg-kind b { display: block; }
.mg-kind small { display: block; color: var(--muted, #6f7468); margin-top: 3px; line-height: 1.35; }
.mg-kind input:checked + span { border-color: var(--brand, #5f6b50); box-shadow: 0 0 0 2px var(--brand, #5f6b50) inset; background: #f3f5ee; }
.mg-kind input:focus-visible + span { outline: 2px solid var(--brand, #5f6b50); outline-offset: 2px; }
</style>
@endsection
