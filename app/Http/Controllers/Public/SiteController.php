<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;

class SiteController extends Controller
{
    public function home() { return view('public.home', ['plans' => config('booksuite.plans')]); }
    public function pricing() { return view('public.pricing', ['plans' => config('booksuite.plans')]); }
    public function privacy() { return view('public.privacy'); }
    public function terms() { return view('public.terms'); }
}
