<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Features;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Videos for the website's feature pages. Files are named after the feature, e.g. floor-plan.mp4 and floor-plan.jpg. */
class SiteVideosController extends Controller
{
    public function index()
    {
        return view('admin.site-videos', ['features' => Features::ALL]);
    }

    public function store(Request $request)
    {
        $request->validate(['files' => 'required|array|max:40', 'files.*' => 'file|mimes:mp4,jpg,jpeg|max:30720'],
            ['files.*.mimes' => 'Use MP4 videos and JPG posters.', 'files.*.max' => 'Each file must be under 30MB.']);
        $done = [];
        $skipped = [];
        foreach ($request->file('files') as $file) {
            $name = strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $ext = strtolower($file->getClientOriginalExtension()) === 'mp4' ? 'mp4' : 'jpg';
            if (! isset(Features::ALL[$name])) {
                $skipped[] = $file->getClientOriginalName();
                continue;
            }
            $file->storeAs('site/videos', $name . '.' . $ext, 'public');
            $done[] = $name . '.' . $ext;
        }
        return back()->with('ok', count($done) . ' file' . (count($done) === 1 ? '' : 's') . ' added' . ($skipped ? '. Not matched to a feature: ' . implode(', ', $skipped) : '.'));
    }

    public function destroy(Request $request)
    {
        $slug = (string) $request->input('feature');
        abort_unless(isset(Features::ALL[$slug]), 404);
        Storage::disk('public')->delete(['site/videos/' . $slug . '.mp4', 'site/videos/' . $slug . '.jpg']);
        return back()->with('ok', 'Video removed from ' . Features::ALL[$slug]['name'] . '.');
    }
}
