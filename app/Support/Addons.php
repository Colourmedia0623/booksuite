<?php

namespace App\Support;

use App\Models\Restaurant;

/**
 * Add-on modules: every plan comes with Tables and Fulfilment; each other module is a monthly (or yearly) add-on,
 * and all of them together are capped at one price. The business's Stripe subscription carries one line per add-on
 * (or one "All modules" line), kept in step as modules are switched on and off.
 */
class Addons
{
    public static function included(): array { return (array) config('booksuite.addons.included', ['catering', 'fulfilment']); }

    /** Plans that include every module, such as Pro. */
    public static function coversAll(?string $plan): bool
    {
        return $plan !== null && in_array($plan, (array) config('booksuite.addons.all_with', []), true);
    }

    /** The modules this business pays for on top of its plan: none on a plan that includes them all. $plan: the plan being bought. */
    public static function paid(Restaurant $r, ?string $plan = null): array
    {
        if (self::coversAll($plan ?? $r->subscribedPlan())) {
            return [];
        }
        return array_values(array_filter(array_keys(Modules::LIST), fn ($k) => ! in_array($k, self::included(), true) && Modules::on($r, $k)));
    }

    /** Pounds a month (or a year) for one module: its own price (the website is £20 a month) or the usual add-on price. */
    public static function each(string $module, string $interval = 'month'): int
    {
        return (int) (config('booksuite.addons.prices.' . $module . '.' . $interval) ?? config('booksuite.addons.' . $interval));
    }

    /** Pounds a month (or a year) for these add-ons (module keys, or how many at the usual price), capped at the all-modules price. */
    public static function cost(int|array $mods, string $interval = 'month'): int
    {
        $sum = is_array($mods) ? array_sum(array_map(fn ($k) => self::each($k, $interval), $mods)) : $mods * (int) config('booksuite.addons.' . $interval);
        return $sum ? min($sum, (int) config('booksuite.addons.all_' . $interval)) : 0;
    }

    public static function allPrice(int|array $mods, string $interval = 'month'): bool
    {
        $sum = is_array($mods) ? array_sum(array_map(fn ($k) => self::each($k, $interval), $mods)) : $mods * (int) config('booksuite.addons.' . $interval);
        return $sum && $sum >= (int) config('booksuite.addons.all_' . $interval);
    }

    /** Stripe price ids: [module|_all => [month => id, year => id]]. */
    public static function prices(): array
    {
        return json_decode((string) Platform::get('price_addons'), true) ?: [];
    }

    /** Every add-on price id, to tell them apart from the plan on a subscription. */
    public static function allIds(): array
    {
        return array_values(array_filter(collect(self::prices())->flatMap(fn ($p) => array_merge([$p['month'] ?? null, $p['year'] ?? null], (array) ($p['old'] ?? [])))->all()));
    }

    /** The add-on price ids this business should be paying, for its billing interval. */
    public static function priceIds(Restaurant $r, string $interval, ?string $plan = null): array
    {
        $paid = self::paid($r, $plan);
        $p = self::prices();
        if (self::allPrice(count($paid), $interval)) {
            return array_filter([$p['_all'][$interval] ?? null]);
        }
        return array_values(array_filter(array_map(fn ($k) => $p[$k][$interval] ?? null, $paid)));
    }

    /** month or year: from the plan price on the subscription. */
    public static function interval(Restaurant $r): string
    {
        $sub = $r->subscription('default');
        $ids = $sub ? $sub->items->pluck('stripe_price')->push($sub->stripe_price)->filter()->all() : [];
        foreach (config('booksuite.plans') as $plan) {
            if (! empty($plan['prices']['year']) && in_array($plan['prices']['year'], $ids, true)) {
                return 'year';
            }
        }
        return 'month';
    }

    /** Stripe price ids for an extra venue on Pro: [month => id, year => id]. */
    public static function venuePrices(): array
    {
        return json_decode((string) Platform::get('price_extra_venue'), true) ?: [];
    }

    /**
     * The other venues in this one's group that its plan pays for: those with no subscription of their own.
     * None unless the plan (or $plan, the one being bought) includes every module, as Pro does.
     */
    public static function extraVenues(Restaurant $r, ?string $plan = null): int
    {
        if (! $r->group_id || ! self::coversAll($plan ?? $r->ownPlan())) {
            return 0;
        }
        return Restaurant::where('group_id', $r->group_id)->where('id', '!=', $r->id)->get()->filter(fn ($v) => ! $v->ownPlan())->count();
    }

    /** Pounds a month (or year) for the extra venues. */
    public static function venueCost(int $n, string $interval = 'month'): int
    {
        return $n * (int) config('booksuite.extra_venue.' . $interval);
    }

    /** Bring every paying venue of a group in step, after venues join or leave it. */
    public static function syncGroup(?int $groupId): void
    {
        if (! $groupId) {
            return;
        }
        foreach (Restaurant::where('group_id', $groupId)->get() as $v) {
            if ($v->ownPlan()) {
                self::sync($v);
            }
        }
    }

    /**
     * Put the subscription in step with the modules switched on: add the missing add-on lines, take off the rest,
     * and the extra venues line on Pro. A venue paid for by its group's Pro plan syncs that plan instead.
     * Nothing to do without a running subscription (trials pick their add-ons up at checkout). Returns false on a Stripe error.
     */
    public static function sync(Restaurant $r): bool
    {
        if (! $r->ownPlan() && ($payer = $r->coveringVenue())) {
            return self::sync($payer);
        }
        $sub = $r->subscription('default');
        if (! $sub || ! $sub->valid() || ! self::prices()) {
            return true;
        }
        try {
            $interval = self::interval($r);
            $want = self::priceIds($r, $interval);
            $have = array_values(array_intersect($sub->items()->pluck('stripe_price')->all(), self::allIds()));
            foreach (array_diff($want, $have) as $id) { $sub->addPrice($id); $sub->refresh(); }
            foreach (array_diff($have, $want) as $id) { $sub->removePrice($id); $sub->refresh(); }
            // Extra venues: one line, its quantity the number of venues.
            $vp = self::venuePrices();
            $n = self::extraVenues($r);
            foreach (['month', 'year'] as $int) {
                $id = $vp[$int] ?? null;
                if (! $id) { continue; }
                $item = $sub->items()->where('stripe_price', $id)->first();
                $wantQ = $int === $interval ? $n : 0;
                if ($wantQ && ! $item) { $sub->addPrice($id, $wantQ); $sub->refresh(); }
                elseif ($wantQ && (int) $item->quantity !== $wantQ) { $sub->updateQuantity($wantQ, $id); $sub->refresh(); }
                elseif (! $wantQ && $item) { $sub->removePrice($id); $sub->refresh(); }
            }
            return true;
        } catch (\Throwable $e) {
            report($e);
            return false;
        }
    }
}
