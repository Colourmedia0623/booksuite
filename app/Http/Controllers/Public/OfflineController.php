<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\Request;

/** Installing BookSuite like an app (home screen / desktop), and the page shown offline. */
class OfflineController extends Controller
{
    public function manifest(Request $request, string $slug)
    {
        $r = Restaurant::where('slug', $slug)->firstOrFail();
        $start = in_array($request->query('start'), ['till', 'diary', 'kitchen'], true) ? $request->query('start') : 'diary';
        $names = ['till' => 'Till', 'diary' => 'Calendar', 'kitchen' => 'Kitchen'];
        return $this->json([
            'name' => $r->name . ' · ' . $names[$start],
            'short_name' => $names[$start],
            'start_url' => '/app/' . $r->slug . '/' . $start,
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#f6f4ef',
            'theme_color' => '#2b2f27',
        ]);
    }

    public function kiosk(string $token)
    {
        $r = Restaurant::byKioskToken($token);
        abort_unless($r, 404);
        return $this->json([
            'name' => $r->name . ' · Order here', 'short_name' => 'Order here',
            'start_url' => '/k/' . $token, 'scope' => '/k/' . $token,
            'display' => 'fullscreen', 'orientation' => 'any',
            'background_color' => '#ffffff', 'theme_color' => '#2b2f27',
        ]);
    }

    public function page()
    {
        return response()->view('public.offline')->header('Cache-Control', 'no-cache');
    }

    private function json(array $m)
    {
        $m['icons'] = [
            ['src' => asset('icons/app-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ['src' => asset('icons/app-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
        ];
        return response()->json($m, 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
