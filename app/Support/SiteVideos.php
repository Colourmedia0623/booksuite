<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Short videos for the feature pages on booksuite.co.uk: site/videos/{feature}.mp4 with a {feature}.jpg poster. */
class SiteVideos
{
    public static function url(string $slug, string $ext = 'mp4'): ?string
    {
        $f = 'site/videos/' . $slug . '.' . $ext;
        return Storage::disk('public')->exists($f) ? url(Storage::disk('public')->url($f)) . '?v=' . Storage::disk('public')->lastModified($f) : null;
    }
}
