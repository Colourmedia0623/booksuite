<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Guest;
use App\Models\Restaurant;
use App\Services\Campaigns;
use App\Services\GuestSegments;
use Illuminate\Http\Request;

/** Guest emails: campaigns to a group of guests, and automatic emails after a stay, on birthdays and to lapsed guests. */
class CampaignController extends Controller
{
    public function __construct(private Campaigns $campaigns) {}

    public function index(Restaurant $restaurant)
    {
        $this->ensureAutomatic($restaurant);
        $all = Campaign::where('restaurant_id', $restaurant->id)->latest()->get();
        return view('app.campaigns.index', [
            'auto' => $all->where('kind', '!=', 'campaign')->sortBy(fn ($c) => array_search($c->kind, array_keys(Campaign::AUTO))),
            'list' => $all->where('kind', 'campaign'),
            'reports' => $all->mapWithKeys(fn ($c) => [$c->id => $this->campaigns->report($c)]),
            'audience' => $restaurant->guests()->where('marketing_opt_in', true)->whereNotNull('email')->count(),
        ]);
    }

    public function edit(Restaurant $restaurant, ?Campaign $campaign = null)
    {
        abort_unless(! $campaign || $campaign->restaurant_id === $restaurant->id, 404);
        $campaign ??= new Campaign(['kind' => 'campaign', 'button' => 'Book now', 'segment' => ['news' => 1],
            'subject' => 'News from {restaurant}', 'body' => "Hi {name},\n\nWe’ve got something new to tell you about.\n\nSee you soon,\nThe team at {restaurant}"]);
        return view('app.campaigns.edit', ['c' => $campaign, 'count' => $campaign->exists ? $this->campaigns->recipients($campaign)->count() : null]);
    }

    public function save(Request $request, Restaurant $restaurant, ?Campaign $campaign = null)
    {
        abort_unless(! $campaign || $campaign->restaurant_id === $restaurant->id, 404);
        abort_if($campaign && ! $campaign->isAuto() && $campaign->status !== 'draft', 422, 'This campaign has been sent.');
        $d = $request->validate([
            'name' => 'required|string|max:120', 'subject' => 'required|string|max:160', 'body' => 'required|string|max:8000',
            'button' => 'nullable|string|max:40', 'button_url' => ['nullable', 'url:https,http', 'max:300'],
            'segment' => 'nullable|string|max:20', 'tag' => 'nullable|string|max:30', 'stayed' => 'nullable|boolean', 'min_visits' => 'nullable|integer|min:0|max:1000',
            'lapsed' => 'nullable|integer|min:0|max:3650', 'recent' => 'nullable|integer|min:0|max:3650', 'source' => 'nullable|string|max:12',
            'delay_days' => 'nullable|integer|min:0|max:3650', 'status' => 'nullable|in:on,off',
        ]);
        $campaign ??= new Campaign(['kind' => 'campaign', 'status' => 'draft']);
        $seg = app(GuestSegments::class)->filters(collect($d)->only(['segment', 'tag', 'stayed', 'min_visits', 'lapsed', 'recent', 'source'])->all());
        $campaign->fill(['name' => $d['name'], 'subject' => $d['subject'], 'body' => $d['body'], 'button' => $d['button'] ?? null, 'button_url' => $d['button_url'] ?? null]);
        if ($campaign->isAuto()) {
            $campaign->fill(['delay_days' => (int) ($d['delay_days'] ?? $campaign->delay_days), 'status' => $d['status'] ?? $campaign->status]);
        } else {
            $campaign->segment = $seg;
        }
        if (! $campaign->exists) {
            $campaign->restaurant_id = $restaurant->id;
        }
        $campaign->save();
        if ($request->input('then') === 'test') {
            $this->campaigns->send($campaign, $this->sample($restaurant, $request), null, true, $request->user()->email);
            return redirect()->route('app.campaigns.edit', [$restaurant, $campaign])->with('ok', 'Saved, and a test sent to ' . $request->user()->email . '.');
        }
        return redirect()->route($campaign->isAuto() ? 'app.campaigns' : 'app.campaigns.edit', $campaign->isAuto() ? $restaurant : [$restaurant, $campaign])->with('ok', 'Saved.');
    }

    public function start(Request $request, Restaurant $restaurant, Campaign $campaign)
    {
        abort_unless($campaign->restaurant_id === $restaurant->id && ! $campaign->isAuto() && $campaign->status === 'draft', 404);
        $count = $this->campaigns->recipients($campaign)->count();
        if (! $count) {
            return back()->withErrors(['segment' => 'Nobody to send to: no guests in this group have said yes to news.']);
        }
        $campaign->update(['status' => 'sending', 'started_at' => now()]);
        $this->campaigns->runBatch($campaign);
        return redirect()->route('app.campaigns', $restaurant)->with('ok', 'Sending to ' . $count . ' guest' . ($count === 1 ? '' : 's') . '. Large lists go out over the next few minutes.');
    }

    public function delete(Restaurant $restaurant, Campaign $campaign)
    {
        abort_unless($campaign->restaurant_id === $restaurant->id && $campaign->status === 'draft', 404);
        $campaign->delete();
        return redirect()->route('app.campaigns', $restaurant)->with('ok', 'Deleted.');
    }

    /** The automatic emails exist from the start, switched off, with words to edit. */
    private function ensureAutomatic(Restaurant $r): void
    {
        $words = [
            'post_stay' => ['Thank you for staying with us', "Hi {name},\n\nThank you for staying with us at {restaurant}. We hope you had a lovely time.\n\nWe’d love to see you again, for a meal or another night away.\n\nWith best wishes,\nThe team at {restaurant}", 'Book your next stay'],
            'birthday' => ['Happy birthday from {restaurant}', "Hi {name},\n\nHappy birthday from all of us at {restaurant}!\n\nCome and celebrate with us: we’d love to raise a glass with you.\n\nSee you soon,\nThe team", 'Book a table'],
            'winback' => ['We miss you at {restaurant}', "Hi {name},\n\nIt’s been a while! Things have been busy here, with new dishes on the menu and the fire lit.\n\nWe’d love to welcome you back.\n\nThe team at {restaurant}", 'Book now'],
        ];
        foreach (Campaign::AUTO as $kind => [$label, $help, $days]) {
            if (! Campaign::where('restaurant_id', $r->id)->where('kind', $kind)->exists()) {
                $c = new Campaign(['kind' => $kind, 'name' => $label, 'subject' => $words[$kind][0], 'body' => $words[$kind][1], 'button' => $words[$kind][2],
                    'button_url' => $kind === 'post_stay' && $r->allows('stays') ? route('public.stay.search', $r) : $r->publicUrl(), 'status' => 'off', 'delay_days' => $days]);
                $c->restaurant_id = $r->id;
                $c->save();
            }
        }
    }

    private function sample(Restaurant $r, Request $request): Guest
    {
        return new Guest(['name' => $request->user()->name ?: 'Guest', 'email' => $request->user()->email]);
    }
}
