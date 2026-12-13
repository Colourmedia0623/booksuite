<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CampaignSend;

/** Opens (a 1×1 image) and clicks (the email's button) for guest emails. */
class CampaignTrackController extends Controller
{
    public function open(string $token)
    {
        CampaignSend::where('token', $token)->whereNull('opened_at')->update(['opened_at' => now()]);
        return response(base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'), 200, ['Content-Type' => 'image/gif', 'Cache-Control' => 'no-store']);
    }

    /** Only ever goes to the button the email was sent with, never anywhere a link says. */
    public function click(string $token)
    {
        $s = CampaignSend::where('token', $token)->with('campaign.restaurant')->firstOrFail();
        $s->forceFill(['clicked_at' => $s->clicked_at ?? now(), 'opened_at' => $s->opened_at ?? now()])->save();
        return redirect()->away($s->campaign->button_url ?: $s->campaign->restaurant->publicUrl());
    }
}
