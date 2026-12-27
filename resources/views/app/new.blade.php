@extends('layouts.bare')
@section('title', __('Add a business'))
@section('content')
<div style="max-width:520px;margin:60px auto;padding:0 16px">
  <a class="brand" href="{{ route('app') }}">@include('partials.logo') {{ __('BookSuite') }}</a>
  <form class="card" method="post">@csrf
    <h1>{{ __('Add a business') }}</h1>
    @include('partials.flash')
    <label class="field"><span>{{ __('Business name') }}</span><input name="name" required autofocus></label>
    @include('partials.business-type')
    <label class="field"><span>{{ __('Town') }}</span><input name="town"></label>
    <button class="btn btn-grad btn-block btn-lg">{{ __('Create') }}</button>
  </form>
</div>
@endsection
