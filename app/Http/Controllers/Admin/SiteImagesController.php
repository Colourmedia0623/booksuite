<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SiteImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Photos for the marketing website. */
class SiteImagesController extends Controller
{
    public function index()
    {
        return view('admin.site-images', ['slots' => SiteImages::SLOTS]);
    }

    public function store(Request $request)
    {
        $d = $request->validate(['key' => 'required|in:' . implode(',', array_keys(SiteImages::SLOTS)), 'image' => 'required|file|mimes:jpg,jpeg,png,webp|max:10240'],
            ['image.mimes' => 'Use a JPG, PNG or WebP image.', 'image.max' => 'That image is over 10MB. Make it smaller and try again.']);
        $this->remove($d['key']);
        $request->file('image')->storeAs('site', $d['key'] . '.' . strtolower($request->file('image')->getClientOriginalExtension() ?: 'jpg'), 'public');
        return back()->with('ok', 'Photo added: ' . SiteImages::SLOTS[$d['key']][0] . '.');
    }

    public function destroy(Request $request)
    {
        $key = (string) $request->input('key');
        abort_unless(isset(SiteImages::SLOTS[$key]), 404);
        $this->remove($key);
        return back()->with('ok', 'Photo removed. The placeholder shows again.');
    }

    private function remove(string $key): void
    {
        foreach (Storage::disk('public')->files('site') as $f) {
            if (pathinfo($f, PATHINFO_FILENAME) === $key) {
                Storage::disk('public')->delete($f);
            }
        }
        SiteImages::forget();
    }
}
