<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyMove;
use App\Models\Restaurant;
use App\Services\Loyalty;
use Illuminate\Http\Request;

/** The Loyalty module in the app: cards, their history, the scheme's settings and printing cards. */
class LoyaltyController extends Controller
{
    public function __construct(private Loyalty $loyalty) {}

    private function mine(Restaurant $r, LoyaltyCard $c): void
    {
        abort_unless($c->restaurant_id === $r->id, 404);
    }

    public function index(Request $request, Restaurant $restaurant)
    {
        $q = trim((string) $request->query('q', ''));
        $list = LoyaltyCard::where('restaurant_id', $restaurant->id)->with('guest');
        if ($q !== '') {
            $code = LoyaltyCard::clean($q);
            $list->where(function ($w) use ($q, $code) {
                $w->where('code', 'like', $code . '%')
                  ->orWhereHas('guest', fn ($g) => $g->where('name', 'like', '%' . $q . '%')->orWhere('email', 'like', '%' . $q . '%')->orWhere('phone', 'like', '%' . $q . '%'));
            });
        }
        $list = $list->orderByRaw('last_used_at IS NULL')->orderByDesc('last_used_at')->orderByDesc('id')->paginate(30)->withQueryString();
        $base = LoyaltyCard::where('restaurant_id', $restaurant->id);
        $stats = [
            'cards' => (clone $base)->count(),
            'active' => (clone $base)->where('last_used_at', '>=', now()->subDays(90))->count(),
            'rewards' => LoyaltyMove::where('restaurant_id', $restaurant->id)->where('kind', 'redeem')->count(),
            'value' => (int) LoyaltyMove::where('restaurant_id', $restaurant->id)->where('kind', 'redeem')->sum('pence'),
            'unused' => (clone $base)->where('kind', 'printed')->whereNull('guest_id')->whereNull('last_used_at')->count(),
        ];
        return view('app.loyalty.index', ['restaurant' => $restaurant, 'list' => $list, 'q' => $q, 'stats' => $stats,
            'scheme' => $this->loyalty->scheme($restaurant), 'summary' => $this->loyalty->summary($restaurant), 'configured' => $restaurant->setting('loyalty_mode') !== null]);
    }

    public function settings(Request $request, Restaurant $restaurant)
    {
        if ($request->isMethod('get')) {
            $menus = $restaurant->menus()->where('is_set', false)->with('sections.items')->get();
            return view('app.loyalty.settings', ['restaurant' => $restaurant, 'x' => $this->loyalty->scheme($restaurant), 'menus' => $menus]);
        }
        $d = $request->validate([
            'loyalty_mode' => 'required|in:stamps,points,both',
            'loyalty_name' => 'nullable|string|max:40',
            'loyalty_stamp_on' => 'required|in:items,visit',
            'loyalty_stamp_items' => 'nullable|array', 'loyalty_stamp_items.*' => 'integer',
            'loyalty_stamp_min' => 'nullable|numeric|min:0|max:1000',
            'loyalty_stamps_needed' => 'required|integer|min:2|max:50',
            'loyalty_stamp_reward' => 'required|in:item,amount',
            'loyalty_stamp_reward_pence' => 'nullable|numeric|min:0|max:500',
            'loyalty_stamp_reward_text' => 'nullable|string|max:60',
            'loyalty_points_per' => 'required|integer|min:1|max:100',
            'loyalty_points_needed' => 'required|integer|min:1|max:100000',
            'loyalty_points_value' => 'required|numeric|min:0.01|max:1000',
            'loyalty_member_pct' => 'nullable|integer|min:0|max:50',
        ]);
        // Only this business's own dishes can earn stamps.
        $mine = \App\Models\MenuItem::whereIn('id', (array) ($d['loyalty_stamp_items'] ?? []))
            ->whereHas('section.menu', fn ($m) => $m->where('restaurant_id', $restaurant->id))->pluck('id')->map(fn ($v) => (int) $v)->values()->all();
        if ($d['loyalty_mode'] !== 'points' && $d['loyalty_stamp_on'] === 'items' && ! $mine) {
            return back()->withInput()->withErrors(['loyalty_stamp_items' => 'Tick the items that earn a stamp, or choose one stamp a visit.']);
        }
        $restaurant->settings = array_merge($restaurant->settings ?? [], [
            'loyalty_mode' => $d['loyalty_mode'],
            'loyalty_name' => trim((string) ($d['loyalty_name'] ?? '')),
            'loyalty_stamp_on' => $d['loyalty_stamp_on'],
            'loyalty_stamp_items' => $mine,
            'loyalty_stamp_min' => (int) round(((float) ($d['loyalty_stamp_min'] ?? 0)) * 100),
            'loyalty_stamps_needed' => (int) $d['loyalty_stamps_needed'],
            'loyalty_stamp_reward' => $d['loyalty_stamp_reward'],
            'loyalty_stamp_reward_pence' => (int) round(((float) ($d['loyalty_stamp_reward_pence'] ?? 0)) * 100),
            'loyalty_stamp_reward_text' => trim((string) ($d['loyalty_stamp_reward_text'] ?? '')),
            'loyalty_points_per' => (int) $d['loyalty_points_per'],
            'loyalty_points_needed' => (int) $d['loyalty_points_needed'],
            'loyalty_points_value' => (int) round(((float) $d['loyalty_points_value']) * 100),
            'loyalty_earn_till' => $request->boolean('loyalty_earn_till'),
            'loyalty_earn_orders' => $request->boolean('loyalty_earn_orders'),
            'loyalty_earn_stays' => $request->boolean('loyalty_earn_stays'),
            'loyalty_member_pct' => (int) ($d['loyalty_member_pct'] ?? 0),
        ]);
        $restaurant->save();
        return redirect()->route('app.loyalty', $restaurant)->with('ok', 'Loyalty scheme saved.');
    }

    /** Makes a batch of cards to print and hand out. Each works as soon as it's scanned at the till. */
    public function make(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['count' => 'required|integer|min:1|max:500']);
        $ids = [];
        for ($i = 0; $i < $d['count']; $i++) {
            $ids[] = LoyaltyCard::issue($restaurant)->id;
        }
        return redirect()->route('app.loyalty.print', [$restaurant, 'from' => min($ids), 'to' => max($ids)]);
    }

    public function printSheet(Request $request, Restaurant $restaurant)
    {
        $from = (int) $request->query('from');
        $to = (int) $request->query('to', $from);
        $one = (int) $request->query('card');
        $cards = LoyaltyCard::where('restaurant_id', $restaurant->id)
            ->when($one, fn ($q) => $q->where('id', $one), fn ($q) => $q->whereBetween('id', [$from, max($from, $to)]))->orderBy('id')->limit(500)->get();
        abort_if($cards->isEmpty(), 404);
        return view('app.loyalty.print', ['restaurant' => $restaurant, 'cards' => $cards, 'x' => $this->loyalty->scheme($restaurant), 'summary' => $this->loyalty->summary($restaurant)]);
    }

    public function show(Restaurant $restaurant, LoyaltyCard $card)
    {
        $this->mine($restaurant, $card);
        return view('app.loyalty.show', ['restaurant' => $restaurant, 'card' => $card->load('guest'), 'moves' => $card->moves()->with('staff', 'user')->paginate(40),
            'x' => $this->loyalty->scheme($restaurant)]);
    }

    /** Managers: add or take off stamps or points, link the card to a guest, or stop it. */
    public function update(Request $request, Restaurant $restaurant, LoyaltyCard $card)
    {
        $this->mine($restaurant, $card);
        $do = $request->input('do');
        if ($do === 'adjust') {
            $d = $request->validate(['stamps' => 'nullable|integer|min:-1000|max:1000', 'points' => 'nullable|integer|min:-100000|max:100000', 'note' => 'required|string|max:160']);
            if (! (int) ($d['stamps'] ?? 0) && ! (int) ($d['points'] ?? 0)) {
                return back()->withErrors(['stamps' => 'Enter how many stamps or points to add (or take off with a minus).']);
            }
            $this->loyalty->move($card, 'adjust', 'staff', (int) ($d['stamps'] ?? 0), (int) ($d['points'] ?? 0), 0, ['user_id' => $request->user()->id], $d['note']);
            return back()->with('ok', 'Card updated.');
        }
        if ($do === 'link') {
            $d = $request->validate(['email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:40', 'name' => 'required|string|max:120']);
            if (empty($d['email']) && empty($d['phone'])) {
                return back()->withErrors(['email' => 'Add their email or phone number.']);
            }
            $g = Guest::match($restaurant, $d['name'], $d['email'] ?? null, $d['phone'] ?? null);
            if (($other = $this->loyalty->cardFor($g)) && $other->id !== $card->id) {
                return back()->withErrors(['email' => $g->name . ' already has card ' . $other->shownCode() . '.']);
            }
            $card->update(['guest_id' => $g->id]);
            return back()->with('ok', 'Card linked to ' . $g->name . '. It now shows in their online account too.');
        }
        if ($do === 'unlink') {
            $card->update(['guest_id' => null]);
            return back()->with('ok', 'Card no longer linked to a guest.');
        }
        if ($do === 'block' || $do === 'unblock') {
            $card->update(['status' => $do === 'block' ? 'blocked' : 'active']);
            return back()->with('ok', $do === 'block' ? 'Card stopped. It can’t be used at the till.' : 'Card working again.');
        }
        abort(422);
    }
}
