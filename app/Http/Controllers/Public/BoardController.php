<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MenuBoard;

/** Menu board screens (/s/{token}/{n}), opened on the TVs in a restaurant. The token in the link is the key. */
class BoardController extends Controller
{
    private function board(string $token): MenuBoard
    {
        $b = strlen($token) >= 24 ? MenuBoard::where('token', $token)->with('restaurant')->first() : null;
        abort_unless($b && $b->restaurant->allows('boards'), 404);
        return $b;
    }

    public function show(string $token, int $n = 1)
    {
        $b = $this->board($token);
        abort_unless($n >= 1 && $n <= $b->screenCount(), 404);
        return response()->view('public.board', ['board' => $b, 'r' => $b->restaurant, 'n' => $n, 'data' => $b->screenData($n)])
            ->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

    public function ping(string $token, int $n)
    {
        return response()->json(['v' => $this->board($token)->version()])->header('Cache-Control', 'no-store');
    }

    /** Every screen side by side, as they'll hang on the wall. */
    public function wall(string $token)
    {
        $b = $this->board($token);
        return response()->view('public.board-wall', ['board' => $b])->header('X-Robots-Tag', 'noindex');
    }
}
