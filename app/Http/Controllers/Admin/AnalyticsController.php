<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Platform;
use Illuminate\Http\Request;

/** Google Analytics (GA4) on the BookSuite website, booksuite.co.uk. Businesses set their own in their settings. */
class AnalyticsController extends Controller
{
    public function index()
    {
        return view('admin.analytics', ['id' => Platform::get('ga4_id')]);
    }

    public function save(Request $request)
    {
        $request->merge(['ga4_id' => strtoupper(trim((string) $request->input('ga4_id')))]);
        $id = $request->validate(['ga4_id' => ['nullable', 'regex:/^G-[A-Z0-9]{4,14}$/']], ['ga4_id.regex' => 'That doesn’t look like a Measurement ID. It starts with G-.'])['ga4_id'] ?? null;
        Platform::put('ga4_id', $id ?: null);
        return back()->with('ok', $id ? 'Google Analytics is on for booksuite.co.uk. Visitors are asked first.' : 'Google Analytics is off.');
    }
}
