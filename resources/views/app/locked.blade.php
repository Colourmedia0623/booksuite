@extends('layouts.bare')
@section('title', __('Account paused'))
@section('content')
<div style="max-width:520px;margin:80px auto;padding:0 16px;text-align:center">
  <div class="card"><h1>{{ __(':v1 is paused', ['v1' => ($restaurant->name)]) }}</h1><p>{{ __('The free trial has ended. Ask the restaurant’s owner to choose a plan to carry on.') }}</p>
  <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost">{{ __('Log out') }}</button></form></div>
</div>
@endsection
