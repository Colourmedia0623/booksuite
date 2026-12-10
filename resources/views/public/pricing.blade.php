@extends('layouts.site')
@section('title', 'Pricing · BookSuite')
@section('content')
<section class="section">
  <h1 style="font-size:44px;text-align:center">Pricing</h1>
  <p class="muted" style="text-align:center;font-size:18px;margin-bottom:40px">Every plan starts with a {{ config('booksuite.trial_days') }}-day free trial. No booking fees, no contracts.</p>
  @include('public.plans')
</section>
@endsection
