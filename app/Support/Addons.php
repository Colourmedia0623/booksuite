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

    /** Pounds a month (or a year) for $n add-ons: each priced, capped at the all-modules price. */
    public static function cost(int $n, string $interval = 'month'): int
    {
        $each = (int) config('booksuite.addons.' . $interval);
        $all = (int) config('booksuite.addons.all_' . $interval);
        return $n ? min($n * $each, $all) : 0;
    }

    public static function allPrice(int $n, string $interval = 'month'): bool
    {
        return $n && $n * (int) config('booksuite.addons.' . $interval) >= (int) config('booksuite.addons.all_' . $interval);
    }

    /** Stripe price ids: [module|_all => [month => id, year => id]]. */
    public static function prices(): array
    {
        return json_decode((string) Platform::get('price_addons'), true) ?: [];
    }

    /** Every add-on price id, to tell them apart from the plan on a subscription. */
    public static function allIds(): array
    {
        return array_values(array_filter(collect(self::prices())->flatMap(fn ($p) => [$p['month'] ?? null, $p['year'] ?? null])->all()));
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

    /**
     * Put the subscription in step with the modules switched on: add the missing add-on lines, take off the rest.
     * Nothing to do without a running subscription (trials pick their add-ons up at checkout). Returns false on a Stripe error.
     */
    public static function sync(Restaurant $r): bool
    {
        $sub = $r->subscription('default');
        if (! $sub || ! $sub->valid() || ! self::prices()) {
            return true;
        }
        try {
            $want = self::priceIds($r, self::interval($r));
            $have = array_values(array_intersect($sub->items()->pluck('stripe_price')->all(), self::allIds()));
            foreach (array_diff($want, $have) as $id) { $sub->addPrice($id); $sub->refresh(); }
            foreach (array_diff($have, $want) as $id) { $sub->removePrice($id); $sub->refresh(); }
            return true;
        } catch (\Throwable $e) {
            report($e);
            return false;
        }
    }
}
