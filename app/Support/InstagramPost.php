<?php

namespace App\Support;

/** An Instagram post or reel shown in the big picture panel of a guest page, instead of photos. */
class InstagramPost
{
    /** A clean post address (https://www.instagram.com/p/CODE/), or null if it isn't one. */
    public static function normalise(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (! preg_match('#^(?:https?://)?(?:www\.)?instagram\.com/(?:[A-Za-z0-9_.]+/)?(p|reel|tv)/([A-Za-z0-9_-]{5,})#', $url, $m)) {
            return null;
        }
        return 'https://www.instagram.com/' . ($m[1] === 'tv' ? 'p' : $m[1]) . '/' . $m[2] . '/';
    }
}
