<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\ProductReview;
use App\Models\Restaurant;
use App\Models\StockAlert;

/**
 * The shop's extras, run by the clock every few minutes: a reminder for checkouts left unpaid, and "it's back"
 * emails when a sold-out product can be bought again.
 */
class ShopMarketing
{
    /** Shop checkouts left at the payment page for an hour or more (and under a day): one reminder each. */
    public function remindUnfinished(): int
    {
        $n = 0;
        Order::where('status', 'pending_payment')->whereNotNull('shop_id')->whereNotNull('email')->whereNull('reminded_at')
            ->whereBetween('created_at', [now()->subDay(), now()->subHour()])->with('restaurant', 'items', 'shop')->limit(50)->get()
            ->each(function (Order $o) use (&$n) {
                $o->forceFill(['reminded_at' => now()])->save();
                $r = $o->restaurant;
                if (! $r || $r->setting('shop_remind') === false || ! $o->shop || ! $o->shop->visible) { return; }
                // Already bought since? Then no reminder.
                if (Order::where('restaurant_id', $r->id)->where('email', $o->email)->where('id', '>', $o->id)->where('paid', 'paid')->exists()) { return; }
                app(Notifier::class)->shopReminder($o);
                $n++;
            });
        return $n;
    }

    /** Products back in stock (available, with stock if counted): email everyone who asked, once. */
    public function backInStock(): int
    {
        $n = 0;
        StockAlert::whereNull('sent_at')->with('product.recipe.stockItem', 'product.restaurant')->limit(200)->get()->groupBy('menu_item_id')
            ->each(function ($alerts) use (&$n) {
                $p = $alerts->first()->product;
                if (! $p || ! $p->available || $p->outOfStock()) { return; }
                foreach ($alerts as $a) {
                    $a->forceFill(['sent_at' => now()])->save();
                    app(Notifier::class)->backInStock($a, $p);
                    $n++;
                }
            });
        return $n;
    }

    /** Stars for products: [menu_item_id => [average, count]] from shown reviews. */
    public static function stars(Restaurant $r): array
    {
        return ProductReview::where('restaurant_id', $r->id)->where('status', 'shown')->selectRaw('menu_item_id, AVG(rating) a, COUNT(*) c')->groupBy('menu_item_id')->get()
            ->mapWithKeys(fn ($x) => [(int) $x->menu_item_id => [round((float) $x->a, 1), (int) $x->c]])->all();
    }
}
