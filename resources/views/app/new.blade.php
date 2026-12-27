@extends('layouts.bare')
@section('title', 'Add a business')
@section('content')
<div style="max-width:520px;margin:60px auto;padding:0 16px">
  <a class="brand" href="{{ route('app') }}">@include('partials.logo') BookSuite</a>
  <form class="card" method="post">@csrf
    <h1>Add a business</h1>
    @include('partials.flash')
    <label class="field"><span>Business name</span><input name="name" required autofocus></label>
    @include('partials.business-type')
    <label class="field"><span>Town</span><input name="town"></label>
    <button class="btn btn-grad btn-block btn-lg">Create</button>
  </form>
</div>
@endsection
