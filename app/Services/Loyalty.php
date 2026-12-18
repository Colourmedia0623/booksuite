<?php

namespace App\Services;

use App\Models\Check;
use App\Models\Guest;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyMove;
use App\Models\Order;
use App\Models\PosStaff;
use App\Models\Restaurant;
use App\Models\Stay;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Loyalty cards: each business chooses stamps (per item or per visit), points (per pound spent) or both,
 * and where they're earned (till, online orders, stays). Rewards are used at the till as a discount, and
 * only taken off the card when the bill is paid, so a cancelled bill never costs the guest anything.
 */
class Loyalty
{
    public const MODES = ['stamps' => 'Stamp card', 'points' => 'Points', 'both' => 'Stamps and points'];

    /** The business's scheme, with sensible limits. */
    public function scheme(Restaurant $r): array
    {
        $s = fn ($k, $d) => $r->setting($k) ?? $d;
        $mode = in_array($s('loyalty_mode', 'stamps'), array_keys(self::MODES), true) ? $s('loyalty_mode', 'stamps') : 'stamps';
        return [
            'mode' => $mode,
            'stamps' => $mode !== 'points',
            'points' => $mode !== 'stamps',
            'name' => trim((string) $s('loyalty_name', '')) ?: 'Loyalty card',
            'stamp_on' => $s('loyalty_stamp_on', 'items') === 'visit' ? 'visit' : 'items',
            'stamp_items' => array_values(array_map('intval', (array) $s('loyalty_stamp_items', []))),
            'stamp_min' => max(0, (int) $s('loyalty_stamp_min', 0)),
            'stamps_needed' => max(2, min(50, (int) $s('loyalty_stamps_needed', 9))),
            'stamp_reward' => $s('loyalty_stamp_reward', 'item') === 'amount' ? 'amount' : 'item',
            'stamp_reward_pence' => max(0, (int) $s('loyalty_stamp_reward_pence', 300)),
            'stamp_reward_text' => trim((string) $s('loyalty_stamp_reward_text', '')) ?: 'A free one on us',
            'points_per' => max(1, min(100, (int) $s('loyalty_points_per', 1))),
            'points_needed' => max(1, (int) $s('loyalty_points_needed', 100)),
            'points_value' => max(1, (int) $s('loyalty_points_value', 500)),
            'earn_till' => (bool) $s('loyalty_earn_till', true),
            'earn_orders' => (bool) $s('loyalty_earn_orders', true),
            'earn_stays' => (bool) $s('loyalty_earn_stays', false),
        ];
    }

    /** "Collect 9 stamps for a free coffee · 1 point for every £1, 100 points = £5 off" */
    public function summary(Restaurant $r): string
    {
        $x = $this->scheme($r);
        $parts = [];
        if ($x['stamps']) {
            $parts[] = 'Collect ' . $x['stamps_needed'] . ' stamps' . ($x['stamp_on'] === 'visit' ? ' (one a visit)' : '') . ': ' . ($x['stamp_reward'] === 'item' ? $x['stamp_reward_text'] : \App\Models\Booking::money($x['stamp_reward_pence'], $r) . ' off');
        }
        if ($x['points']) {
            $parts[] = $x['points_per'] . ' point' . ($x['points_per'] === 1 ? '' : 's') . ' for every ' . \App\Models\Booking::money(100, $r) . ', ' . $x['points_needed'] . ' points = ' . \App\Models\Booking::money($x['points_value'], $r) . ' off';
        }
        return implode(' · ', $parts);
    }

    public function cardFor(Guest $g): ?LoyaltyCard
    {
        return LoyaltyCard::where('restaurant_id', $g->restaurant_id)->where('guest_id', $g->id)->where('status', 'active')->orderBy('id')->first();
    }

    /** The card in a guest's online account: theirs already (printed or not), or a new one. */
    public function accountCard(Restaurant $r, Guest $g): LoyaltyCard
    {
        return $this->cardFor($g) ?? LoyaltyCard::issue($r, $g, 'account');
    }

    /** Stamps and points earned by a spend. $lines: [menu_item_id, qty, unit pence]. */
    public function earning(Restaurant $r, int $spend, array $lines, bool $freeItemUsed = false): array
    {
        $x = $this->scheme($r);
        $stamps = 0;
        if ($x['stamps']) {
            if ($x['stamp_on'] === 'visit') {
                $stamps = $spend > 0 && $spend >= $x['stamp_min'] ? 1 : 0;
            } else {
                foreach ($lines as [$id, $qty]) {
                    if ($id && in_array((int) $id, $x['stamp_items'], true)) {
                        $stamps += max(0, (int) $qty);
                    }
                }
                // The free one doesn't earn a stamp of its own.
                if ($freeItemUsed && $stamps > 0) {
                    $stamps--;
                }
            }
        }
        $points = $x['points'] ? intdiv(max(0, $spend) * $x['points_per'], 100) : 0;
        return [$stamps, $points];
    }

    /** Records a move and keeps the card's balances in step. */
    public function move(LoyaltyCard $c, string $kind, string $source, int $stamps, int $points, int $pence = 0, array $refs = [], ?string $note = null): ?LoyaltyMove
    {
        if (! $stamps && ! $points && $kind !== 'adjust') {
            return null;
        }
        return DB::transaction(function () use ($c, $kind, $source, $stamps, $points, $pence, $refs, $note) {
            $card = LoyaltyCard::lockForUpdate()->find($c->id);
            // Never below zero: a correction or reward takes what's there.
            $stamps = max(-$card->stamps, $stamps);
            $points = max(-$card->points, $points);
            $m = new LoyaltyMove(array_merge(['loyalty_card_id' => $card->id, 'kind' => $kind, 'source' => $source, 'stamps' => $stamps, 'points' => $points,
                'pence' => max(0, $pence), 'note' => $note ? mb_substr($note, 0, 160) : null], $refs));
            $m->restaurant_id = $card->restaurant_id;
            $m->save();
            $card->stamps += $stamps;
            $card->points += $points;
            if ($kind === 'earn') {
                $card->lifetime_stamps += max(0, $stamps);
                $card->lifetime_points += max(0, $points);
            }
            if ($kind === 'redeem') {
                $card->rewards++;
            }
            $card->last_used_at = now();
            $card->save();
            $c->setRawAttributes($card->getAttributes(), true);
            return $m;
        });
    }

    // ---- At the till -------------------------------------------------------

    /** Finds a card by its number, or cards belonging to guests whose name, email or phone match. */
    public function find(Restaurant $r, string $q): array
    {
        $code = LoyaltyCard::clean($q);
        if (strlen($code) === 8 && ($c = LoyaltyCard::where('restaurant_id', $r->id)->where('code', $code)->first())) {
            return [$c];
        }
        $q = trim($q);
        if (mb_strlen($q) < 3) {
            return [];
        }
        $digits = preg_replace('/\D/', '', $q);
        return LoyaltyCard::where('restaurant_id', $r->id)->where('status', 'active')->whereNotNull('guest_id')
            ->whereHas('guest', function ($w) use ($q, $digits) {
                $w->where('name', 'like', '%' . $q . '%')->orWhere('email', 'like', '%' . $q . '%');
                if (strlen($digits) >= 6) {
                    $w->orWhereRaw("REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') LIKE ?", ['%' . substr($digits, -9) . '%']);
                }
            })->with('guest')->orderByDesc('last_used_at')->limit(8)->get()->all();
    }

    public function attach(Check $check, LoyaltyCard $c): void
    {
        abort_unless($c->restaurant_id === $check->restaurant_id, 404);
        if ($check->status !== 'open') {
            throw ValidationException::withMessages(['check' => 'This bill is already closed.']);
        }
        if ($c->status !== 'active') {
            throw ValidationException::withMessages(['card' => 'This card has been stopped. Ask a manager.']);
        }
        $check->update(['loyalty_card_id' => $c->id]);
    }

    public function detach(Check $check): void
    {
        $check->update(['loyalty_card_id' => null]);
        if ($check->loyalty_redeem) {
            $check->update(['loyalty_redeem' => null, 'discount_pence' => 0, 'discount_note' => null]);
        }
    }

    /** Rewards this card could use on this bill now: [key, label, value pence, stamps, points]. */
    public function rewards(Check $check, LoyaltyCard $c): array
    {
        $r = $check->restaurant;
        $x = $this->scheme($r);
        $check->loadMissing('items');
        $sub = $check->subtotal();
        $out = [];
        if ($x['stamps'] && $c->stamps >= $x['stamps_needed'] && $sub > 0) {
            if ($x['stamp_reward'] === 'item') {
                $best = $check->items->where('status', '!=', 'void')->filter(fn ($i) => in_array((int) $i->menu_item_id, $x['stamp_items'], true))->max('unit_pence');
                if ($best) {
                    $out[] = ['stamps', $x['stamp_reward_text'], min((int) $best, $sub), $x['stamps_needed'], 0];
                }
            } else {
                $out[] = ['stamps', \App\Models\Booking::money($x['stamp_reward_pence'], $r) . ' off', min($x['stamp_reward_pence'], $sub), $x['stamps_needed'], 0];
            }
        }
        if ($x['points'] && $c->points >= $x['points_needed'] && $sub > 0) {
            $blocks = min(intdiv($c->points, $x['points_needed']), max(1, (int) ceil($sub / $x['points_value'])), 10);
            for ($n = 1; $n <= $blocks; $n++) {
                $pts = $n * $x['points_needed'];
                $out[] = ['points:' . $n, 'Use ' . $pts . ' points', min($n * $x['points_value'], $sub), 0, $pts];
            }
        }
        return $out;
    }

    /** Puts a reward on the bill as its discount. It comes off the card when the bill is paid. */
    public function redeem(Check $check, string $key, PosStaff $by): void
    {
        $c = $check->loyalty_card_id ? LoyaltyCard::find($check->loyalty_card_id) : null;
        if (! $c || $check->status !== 'open') {
            throw ValidationException::withMessages(['card' => 'Add a loyalty card to this bill first.']);
        }
        $pick = collect($this->rewards($check, $c))->firstWhere(0, $key);
        if (! $pick) {
            throw ValidationException::withMessages(['card' => 'That reward isn’t available on this bill.']);
        }
        [, $label, $pence, $stamps, $points] = $pick;
        $check->update(['discount_pence' => $pence, 'discount_note' => mb_substr('Loyalty: ' . $label, 0, 120),
            'loyalty_redeem' => ['key' => $key, 'label' => $label, 'pence' => $pence, 'stamps' => $stamps, 'points' => $points]]);
        app(Till::class)->audit($check->restaurant, $by, 'loyalty', $check, ['card' => $c->code, 'reward' => $label, 'pence' => $pence]);
    }

    /** When a bill is paid: take any reward off the card, then add what this bill earned. Safe to call twice. */
    public function checkPaid(Check $check, ?PosStaff $by = null): void
    {
        $r = $check->restaurant;
        if (! $r->allows('loyalty')) {
            return;
        }
        $c = $check->loyalty_card_id ? LoyaltyCard::find($check->loyalty_card_id) : null;
        // A booked table whose guest has a card earns without anyone scanning it.
        if (! $c && ($g = $check->booking?->guest)) {
            $c = $this->cardFor($g);
            $c && $check->update(['loyalty_card_id' => $c->id]);
        }
        if (! $c || $c->status !== 'active') {
            return;
        }
        $refs = ['check_id' => $check->id, 'staff_id' => $by?->id];
        $used = $check->loyalty_redeem;
        if ($used && ! LoyaltyMove::where('check_id', $check->id)->where('kind', 'redeem')->exists()) {
            $this->move($c, 'redeem', 'till', -(int) $used['stamps'], -(int) $used['points'], (int) $used['pence'], $refs, $used['label'] ?? null);
        }
        $x = $this->scheme($r);
        if (! $x['earn_till'] || LoyaltyMove::where('check_id', $check->id)->where('kind', 'earn')->exists()) {
            return;
        }
        // A pay-later order already counted when it was marked paid.
        if ($check->order_id && LoyaltyMove::where('order_id', $check->order_id)->where('kind', 'earn')->exists()) {
            return;
        }
        $check->loadMissing('items');
        $lines = $check->items->where('status', '!=', 'void')->map(fn ($i) => [$i->menu_item_id, $i->qty, $i->unit_pence])->values()->all();
        $freeItem = $used && str_starts_with((string) ($used['key'] ?? ''), 'stamps') && $x['stamp_reward'] === 'item';
        [$stamps, $points] = $this->earning($r, $check->subtotal() - $check->discount(), $lines, $freeItem);
        $this->move($c, 'earn', 'till', $stamps, $points, $check->subtotal() - $check->discount(), $refs + ($check->order_id ? ['order_id' => $check->order_id] : []));
    }

    // ---- Online orders and stays -------------------------------------------

    /** A guest at this business with a card, matched by the email or phone on an order. */
    private function cardByContact(Restaurant $r, ?string $email, ?string $phone): ?LoyaltyCard
    {
        $q = LoyaltyCard::where('restaurant_id', $r->id)->where('status', 'active')->whereNotNull('guest_id')->with('guest');
        if ($email && ($c = (clone $q)->whereHas('guest', fn ($w) => $w->whereRaw('LOWER(email) = ?', [strtolower($email)]))->first())) {
            return $c;
        }
        $d = $phone ? preg_replace('/\D/', '', $phone) : '';
        if (strlen($d) >= 9) {
            return (clone $q)->whereHas('guest', fn ($w) => $w->whereNotNull('phone'))->get()
                ->first(fn ($c) => substr(preg_replace('/\D/', '', (string) $c->guest->phone), -9) === substr($d, -9));
        }
        return null;
    }

    public function orderPaid(Order $o): void
    {
        $r = $o->restaurant;
        if (! $r->allows('loyalty') || ! $this->scheme($r)['earn_orders'] || $o->paid !== 'paid') {
            return;
        }
        if (LoyaltyMove::where('order_id', $o->id)->where('kind', 'earn')->exists()
            || ($ck = Check::where('order_id', $o->id)->value('id')) && LoyaltyMove::where('check_id', $ck)->where('kind', 'earn')->exists()) {
            return;
        }
        $c = ($o->loyalty_card_id ? LoyaltyCard::where('id', $o->loyalty_card_id)->where('status', 'active')->first() : null) ?? $this->cardByContact($r, $o->email, $o->phone);
        if (! $c) {
            return;
        }
        $o->loadMissing('items');
        $lines = $o->items->map(fn ($i) => [$i->menu_item_id, $i->qty, 0])->all();
        [$stamps, $points] = $this->earning($r, $o->itemsTotal(), $lines);
        $this->move($c, 'earn', 'order', $stamps, $points, $o->itemsTotal(), ['order_id' => $o->id]);
    }

    /** At check-out: the room and extras earn (bills from the restaurant earned at the till already). */
    public function stayOut(Stay $s): void
    {
        $r = $s->restaurant;
        if (! $r->allows('loyalty') || ! $this->scheme($r)['earn_stays'] || ! $s->guest_id) {
            return;
        }
        if (LoyaltyMove::where('stay_id', $s->id)->where('kind', 'earn')->exists()) {
            return;
        }
        $g = Guest::find($s->guest_id);
        $c = $g ? $this->cardFor($g) : null;
        if (! $c) {
            return;
        }
        $s->loadMissing('charges');
        $spend = (int) $s->total_pence + (int) $s->charges->where('kind', 'charge')->whereNull('check_id')->whereNull('order_id')->sum('amount_pence');
        [$stamps, $points] = $this->earning($r, $spend, []);
        $this->move($c, 'earn', 'stay', $stamps, $points, $spend, ['stay_id' => $s->id]);
    }

    /** What the till shows for the card on a bill. */
    public function forTill(Check $check): ?array
    {
        if (! $check->loyalty_card_id || ! ($c = LoyaltyCard::with('guest')->find($check->loyalty_card_id))) {
            return null;
        }
        $x = $this->scheme($check->restaurant);
        return [
            'id' => $c->id, 'code' => $c->shownCode(), 'holder' => $c->holder(), 'stamps' => $x['stamps'] ? $c->stamps : null, 'points' => $x['points'] ? $c->points : null,
            'needed' => $x['stamps_needed'], 'pointsNeeded' => $x['points_needed'], 'name' => $x['name'],
            'rewards' => collect($check->status === 'open' && ! $check->loyalty_redeem ? $this->rewards($check, $c) : [])->map(fn ($w) => ['key' => $w[0], 'label' => $w[1], 'pence' => $w[2]])->values(),
            'used' => $check->loyalty_redeem ? ($check->loyalty_redeem['label'] ?? 'Reward') : null,
        ];
    }
}
