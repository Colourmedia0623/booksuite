<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\DiscountCode;
use App\Models\LoyaltyCard;
use App\Models\Restaurant;
use App\Models\Shop;
use App\Models\Voucher;

/**
 * The money side of an online order, after the basket: a discount code, a loyalty card (member discount and
 * points to spend), postage, and a gift voucher last of all. Used for the live total in the basket and again,
 * the same way, when the order is placed, so the guest always pays what they were shown.
 *
 * In: ['code' => discount code, 'voucher' => voucher code, 'card' => loyalty card number, 'use_points' => bool]
 */
class Checkout
{
    public function quote(Restaurant $r, ?Shop $shop, int $items, array $in, ?string $email, string $mode, int $fee = 0): array
    {
        $out = ['by_post' => $mode === 'post' && $shop, 'items' => $items, 'discount' => null, 'member' => null, 'points' => null, 'voucher' => null, 'post' => 0, 'fee' => $fee, 'errors' => []];
        $spend = $items;

        // Discount code (a voucher code typed in the same box is tried as a voucher below).
        $code = trim((string) ($in['code'] ?? ''));
        if ($code !== '') {
            $d = DiscountCode::findCode($r, $code);
            if (! $d) {
                if (Voucher::findCode($r, $code)) {
                    $in['voucher'] = $in['voucher'] ?? $code;
                } else {
                    $out['errors']['code'] = 'We couldn’t find that code.';
                }
            } elseif ($why = $d->problem($r, $shop, $items, $email)) {
                $out['errors']['code'] = $why;
            } else {
                $off = match ($d->kind) {
                    'percent' => (int) round($items * min(100, $d->value) / 100),
                    'amount' => min($items, (int) $d->value),
                    default => 0,
                };
                $out['discount'] = ['id' => $d->id, 'code' => $d->code, 'label' => $d->label(), 'pence' => $off, 'free_post' => $d->kind === 'free_post'];
                $spend -= $off;
            }
        }

        // Loyalty card: the member discount, and points to spend.
        $card = trim((string) ($in['card'] ?? ''));
        if ($card !== '' && $r->allows('loyalty')) {
            $c = LoyaltyCard::where('restaurant_id', $r->id)->where('code', strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $card)))->where('status', 'active')->first();
            if (! $c) {
                $out['errors']['card'] = 'We couldn’t find that card number.';
            } else {
                $x = app(Loyalty::class)->scheme($r);
                $pct = max(0, min(50, (int) $r->setting('loyalty_member_pct')));
                $memberOff = $pct ? (int) round($spend * $pct / 100) : 0;
                $out['member'] = ['card_id' => $c->id, 'code' => $c->code, 'pct' => $pct, 'pence' => $memberOff, 'points' => (int) $c->points,
                    'can_spend' => $x['points'] && $c->points >= $x['points_needed'], 'spend_points' => $x['points_needed'], 'spend_value' => $x['points_value']];
                $spend -= $memberOff;
                if (! empty($in['use_points']) && $out['member']['can_spend'] && $spend > 0) {
                    $out['points'] = ['points' => $x['points_needed'], 'pence' => min($spend, $x['points_value'])];
                    $spend -= $out['points']['pence'];
                }
            }
        }

        // Postage, for orders sent by post.
        if ($mode === 'post' && $shop) {
            // Sent to several addresses: postage for each parcel, each with its own free-postage threshold.
            $drops = array_values(array_filter((array) ($in['drop_spends'] ?? []), fn ($v) => $v > 0));
            if (isset($in['shipping_total'])) {
                // The shop's own shipping options, chosen for each address.
                $out['post'] = ! empty($out['discount']['free_post']) ? 0 : (int) $in['shipping_total'];
                if (count($drops) > 1) { $out['drops'] = count($drops); }
            } elseif (count($drops) > 1) {
                $out['post'] = ! empty($out['discount']['free_post']) ? 0 : array_sum(array_map(fn ($v) => $shop->postFor((int) $v), $drops));
                $out['drops'] = count($drops);
            } else {
                $out['post'] = ! empty($out['discount']['free_post']) ? 0 : $shop->postFor(max(0, $spend));
            }
        }

        $total = max(0, $spend) + $out['post'] + $fee;

        // Gift voucher last: it pays for as much as it holds.
        $vcode = trim((string) ($in['voucher'] ?? ''));
        if ($vcode !== '') {
            $v = Voucher::findCode($r, $vcode);
            if (! $v || ! $v->usable()) {
                $out['errors']['voucher'] = $v ? 'That gift voucher can’t be used: ' . strtolower($v->statusLabel()) . '.' : 'We couldn’t find that gift voucher.';
            } else {
                $use = min($v->balance_pence, $total);
                $out['voucher'] = ['id' => $v->id, 'code' => $v->code, 'pence' => $use, 'left' => $v->balance_pence - $use];
            }
        }

        $out['total'] = $total;
        $out['due'] = $total - (int) ($out['voucher']['pence'] ?? 0);
        $out['lines'] = $this->lines($out);
        return $out;
    }

    /** The lines under the basket: [label, pence] (money off as negatives). */
    private function lines(array $q): array
    {
        $l = [];
        if ($q['discount'] && $q['discount']['pence']) { $l[] = ['Code ' . $q['discount']['code'] . ' (' . $q['discount']['label'] . ')', -$q['discount']['pence']]; }
        if ($q['member'] && $q['member']['pence']) { $l[] = ['Card member discount (' . $q['member']['pct'] . '%)', -$q['member']['pence']]; }
        if ($q['points']) { $l[] = [$q['points']['points'] . ' points', -$q['points']['pence']]; }
        if ($q['by_post']) { $l[] = [! empty($q['drops']) ? 'Delivery to ' . $q['drops'] . ' addresses' : 'Delivery', $q['post']]; }
        if ($q['voucher']) { $l[] = ['Gift voucher ' . $q['voucher']['code'], -$q['voucher']['pence']]; }
        return $l;
    }

    /** After the order is paid (or placed to pay later): use the voucher, the points and the code, once. */
    public function settle(\App\Models\Order $o): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($o) {
            $o = \App\Models\Order::whereKey($o->id)->lockForUpdate()->first();
            if ($o->voucher_id && $o->voucher_pence > 0 && ! \App\Models\VoucherRedemption::where('order_id', $o->id)->exists()) {
                $v = Voucher::whereKey($o->voucher_id)->lockForUpdate()->first();
                $use = min($v->balance_pence, $o->voucher_pence);
                $v->redemptions()->create(['amount_pence' => $use, 'order_id' => $o->id, 'note' => 'Online order ' . $o->label()]);
                $v->balance_pence -= $use;
                if ($v->balance_pence <= 0) { $v->status = 'used'; }
                $v->save();
            }
            if ($o->loyalty_card_id && $o->points_used > 0 && ! \App\Models\LoyaltyMove::where('order_id', $o->id)->where('kind', 'redeem')->exists()) {
                $c = LoyaltyCard::find($o->loyalty_card_id);
                if ($c) { app(Loyalty::class)->move($c, 'redeem', 'order', 0, -$o->points_used, $o->points_pence, ['order_id' => $o->id], 'Points off online order ' . $o->label()); }
            }
            // Each order counts once towards the code's uses (it's settled once: when paid, or when placed to pay later).
            if ($o->discount_code_id) {
                DiscountCode::whereKey($o->discount_code_id)->increment('uses');
            }
        });
    }

    public static function money(int $p): string { return Booking::money($p); }
}
