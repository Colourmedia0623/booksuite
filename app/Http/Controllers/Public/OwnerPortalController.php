<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\App\StayOwnersController;
use App\Http\Controllers\Controller;
use App\Models\Stay;
use App\Models\StayBlock;
use App\Models\StayOwner;
use App\Support\OwnerStatement;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * A property owner's own pages, at their private link: their properties' bookings (first name and initial only),
 * their statements, and blocking their own dates when the agency allows it.
 */
class OwnerPortalController extends Controller
{
    private function owner(string $token): StayOwner
    {
        $o = StayOwner::where('token', $token)->with('restaurant')->firstOrFail();
        if (! $o->last_seen_at || $o->last_seen_at->lt(now()->subMinutes(10))) {
            $o->forceFill(['last_seen_at' => now()])->save();
        }
        return $o;
    }

    public function home(Request $request, string $token)
    {
        $o = $this->owner($token);
        $r = $o->restaurant;
        $types = $o->types()->with('units')->get();
        $today = CarbonImmutable::createFromFormat('!Y-m-d', $r->wallNow()->format('Y-m-d'), 'UTC');
        $stays = Stay::whereIn('stay_type_id', $types->pluck('id'))->whereIn('status', ['awaiting_payment', 'confirmed', 'checked_in'])
            ->where('departure', '>=', $today->format('Y-m-d'))->orderBy('arrival')->limit(60)->get();
        $blocks = StayBlock::whereIn('stay_unit_id', $types->flatMap->units->pluck('id'))->where('date_to', '>=', $today->format('Y-m-d'))->orderBy('date_from')->get();
        [$from, $to] = StayOwnersController::period($request, $r);
        // The next twelve months: what's booked and what's free.
        $yf = $today->startOfMonth();
        $grid = \App\Http\Controllers\App\LetsMoneyController::yearGrid($types, $yf, $yf->addMonths(12));
        return response()->view('public.owner.home', ['o' => $o, 'r' => $r, 'types' => $types, 'stays' => $stays, 'blocks' => $blocks,
            'from' => $from, 'to' => $to, 's' => OwnerStatement::for($o, $from, $to), 'today' => $today, 'grid' => $grid, 'yf' => $yf,
            'payouts' => $o->payouts()->whereNotNull('paid_on')->limit(12)->get()])->header('X-Robots-Tag', 'noindex');
    }

    /** Block dates for the owner's own use or maintenance. */
    public function block(Request $request, string $token)
    {
        $o = $this->owner($token);
        abort_unless($o->can_block, 403);
        $d = $request->validate(['type' => 'required|integer', 'date_from' => 'required|date_format:Y-m-d', 'date_to' => 'required|date_format:Y-m-d|after:date_from', 'reason' => 'nullable|string|max:120']);
        $t = $o->types()->findOrFail((int) $d['type']);
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $d['date_from'], 'UTC');
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $d['date_to'], 'UTC');
        $engine = app(\App\Services\StayEngine::class);
        $free = $t->units()->where('active', true)->get()->filter(fn ($u) => $engine->unitFree($u, $from, $to));
        if ($free->isEmpty()) {
            return back()->withErrors(['date_from' => 'There’s a booking in those dates. Please contact ' . $o->restaurant->name . '.'])->withInput();
        }
        foreach ($t->units()->where('active', true)->get() as $u) {
            if (! $free->contains('id', $u->id)) continue;
            StayBlock::create(['stay_unit_id' => $u->id, 'date_from' => $d['date_from'], 'date_to' => $d['date_to'], 'source' => 'owner', 'summary' => 'Owner' . (($d['reason'] ?? '') !== '' ? ': ' . $d['reason'] : '')]);
        }
        return back()->with('ok', $t->name . ' blocked from ' . $from->format('j M') . ' to ' . $to->format('j M Y') . '.');
    }

    public function unblock(string $token, StayBlock $block)
    {
        $o = $this->owner($token);
        abort_unless($o->can_block && $block->source === 'owner' && $o->types()->whereHas('units', fn ($q) => $q->whereKey($block->stay_unit_id))->exists(), 404);
        $block->delete();
        return back()->with('ok', 'Dates opened again.');
    }
}
