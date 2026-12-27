<?php

namespace App\Http\Controllers;

use App\Services\ChannexSync;
use App\Support\Channex;
use App\Support\Platform;
use Illuminate\Http\Request;

/** Channex says a booking has arrived, changed or been cancelled: fetch it (after answering, so Channex isn't kept waiting). */
class ChannexHookController extends Controller
{
    public function __invoke(Request $request)
    {
        $secret = (string) Platform::get('channex_webhook_secret');
        if (! $secret || ! hash_equals($secret, (string) $request->header('X-BookSuite-Secret'))) {
            return response()->json(['ok' => false], 403);
        }
        if (Channex::ready()) {
            dispatch(fn () => app(ChannexSync::class)->pull())->afterResponse();
        }
        return response()->json(['ok' => true]);
    }
}
