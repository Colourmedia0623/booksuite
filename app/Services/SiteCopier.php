<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Restaurant;
use Illuminate\Support\Facades\DB;

/** Copies set-up from one restaurant in a group to another: hours, floor plan, menus, stock list, settings. */
class SiteCopier
{
    public const PARTS = [
        'settings' => 'Settings and branding (colours, wording, policies, booking rules)',
        'hours' => 'Opening hours',
        'floor' => 'Floor plan and tables',
        'menus' => 'Menus, dishes and prices',
        'stock' => 'Stock list and suppliers (without quantities)',
    ];

    /** Settings that belong to one restaurant only and are never copied. */
    private const PRIVATE = '/token|stripe|secret|webhook|sms_from|sms_number|google|domain|dpa|_paid|connect|^card_/i';

    public function copy(Restaurant $from, Restaurant $to, array $parts): void
    {
        DB::transaction(function () use ($from, $to, $parts) {
            if (in_array('settings', $parts, true)) {
                $s = collect($from->settings ?? [])->reject(fn ($v, $k) => preg_match(self::PRIVATE, (string) $k))->all();
                $to->settings = array_merge($to->settings ?? [], $s);
                $to->brand_colour = $from->brand_colour;
                $to->timezone = $from->timezone;
                $to->save();
            }
            if (in_array('hours', $parts, true)) {
                $to->periods()->delete();
                foreach ($from->periods as $p) {
                    $n = $p->replicate(['restaurant_id']);
                    $n->restaurant_id = $to->id;
                    $n->save();
                }
            }
            if (in_array('floor', $parts, true)) {
                // Only into a site with no bookings on its tables yet (a new site).
                if (! $to->bookings()->exists()) {
                    $to->tables()->delete();
                    $to->areas()->delete();
                    $areas = [];
                    foreach ($from->areas as $a) {
                        $n = $a->replicate(['restaurant_id']);
                        $n->restaurant_id = $to->id;
                        $n->save();
                        $areas[$a->id] = $n->id;
                    }
                    foreach ($from->tables as $t) {
                        $n = $t->replicate(['restaurant_id']);
                        $n->restaurant_id = $to->id;
                        $n->area_id = $areas[$t->area_id] ?? null;
                        if (array_key_exists('order_code', $n->getAttributes())) {
                            $n->order_code = null; // each table's order QR code is its own
                        }
                        $n->save();
                    }
                }
            }
            if (in_array('menus', $parts, true)) {
                foreach ($from->menus as $m) {
                    $this->menu($m, $to);
                }
            }
            if (in_array('stock', $parts, true)) {
                $sup = [];
                foreach ($from->suppliers as $s) {
                    $n = $s->replicate(['restaurant_id']);
                    $n->restaurant_id = $to->id;
                    $n->save();
                    $sup[$s->id] = $n->id;
                }
                foreach ($from->stockItems as $i) {
                    $n = $i->replicate(['restaurant_id', 'on_hand']);
                    $n->restaurant_id = $to->id;
                    $n->on_hand = 0;
                    if (array_key_exists('supplier_id', $n->getAttributes())) {
                        $n->supplier_id = $sup[$i->supplier_id] ?? null;
                    }
                    $n->save();
                }
            }
        });
    }

    /**
     * Copies one menu into another restaurant. With $replace, a menu there with the same name is
     * replaced (its dishes are updated to match); otherwise the copy is added alongside.
     */
    public function menu(Menu $m, Restaurant $to, bool $replace = false): Menu
    {
        return DB::transaction(function () use ($m, $to, $replace) {
            $m->loadMissing('sections.items');
            if ($replace && ($old = $to->menus()->where('name', $m->name)->first())) {
                $old->sections()->each(function ($s) { $s->items()->delete(); $s->delete(); });
                $n = $old;
                $n->fill(collect($m->getAttributes())->except(['id', 'restaurant_id', 'created_at', 'updated_at', 'token', 'slug'])->all())->save();
            } else {
                $n = $m->replicate(['restaurant_id']);
                $n->restaurant_id = $to->id;
                foreach (['token', 'slug'] as $unique) {
                    if (array_key_exists($unique, $n->getAttributes())) {
                        $n->{$unique} = null;
                    }
                }
                $n->save();
            }
            foreach ($m->sections as $s) {
                $ns = $s->replicate(['menu_id']);
                $ns->menu_id = $n->id;
                $ns->save();
                foreach ($s->items as $i) {
                    $ni = $i->replicate(['restaurant_id']);
                    $ni->restaurant_id = $to->id;
                    $ni->menu_section_id = $ns->id;
                    $ni->save();
                }
            }
            return $n;
        });
    }
}
