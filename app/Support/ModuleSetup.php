<?php

namespace App\Support;

use App\Models\Restaurant;

/**
 * A short, numbered set-up guide for each module a business has. Each step ticks itself off from the
 * business's own data, so the guide always shows what's really left. Guides can be hidden once done.
 */
class ModuleSetup
{
    /** step: [title, why, done, link] */
    public static function steps(Restaurant $r, string $module): array
    {
        $s = $r->settings ?? [];
        $seen = fn ($k) => ! empty($s[$k]);
        $rt = fn ($name, $p = []) => route($name, array_merge([$r], $p));
        switch ($module) {
            case 'catering':
                return array_map(fn ($x) => [$x['title'], $x['why'], $x['done'], isset($x['url']) ? $x['url'] : route($x['route'], $r)], $r->setupSteps());
            case 'fulfilment':
                return [
                    ['Add your menu', 'Dishes, prices, photos and allergens. Choose which dishes can be taken away.', \App\Models\MenuItem::where('restaurant_id', $r->id)->exists(), $rt('app.menu')],
                    ['Choose how guests order', 'At the table, for collection, for delivery, or all three. Pick how they pay.', ! empty($s['collection_on']) || ! empty($s['delivery_on']) || ! empty($s['ordering_on']), $rt('app.orders')],
                    ['Set your collection times', 'Start and last order each day, and how far apart the times are.', array_key_exists('order_times', $s), $rt('app.settings.takeaway') . '#times'],
                    ['Put takeaway on your website', 'Your takeaway link, the menu for your website and an Order online button.', $seen('takeaway_seen'), $rt('app.settings.takeaway')],
                    ['Take a test order', 'Order something as a guest would and watch it arrive on the orders board.', \App\Models\Order::where('restaurant_id', $r->id)->exists(), route('public.order', $r)],
                ];
            case 'lets':
                $props = \App\Http\Controllers\App\LetsController::properties($r);
                $ids = $props->pluck('id');
                return [
                    ['Add your properties', 'Name, area, bedrooms, sleeps, dogs, photos, description and house rules.', $props->isNotEmpty(), $rt('app.lets.index')],
                    ['Set prices and short breaks', 'Nightly prices, minimum stays and arrival days. Bulk rates sets many at once.', $ids->isNotEmpty() && (\App\Models\StayRate::whereIn('stay_type_id', $ids)->exists() || \App\Models\StayDayRate::whereIn('stay_type_id', $ids)->exists()), $rt('app.lets.rates')],
                    ['Add your owners', 'Who owns each property and their commission. Skip if you own them all.', $r->stayOwners()->exists(), $rt('app.lets.owners')],
                    ['Payments and deposits', 'When the balance is due, damage deposits and reminders.', $seen('lets_saved'), $rt('app.lets.settings')],
                    ['Put your properties on your website', 'Your property search, a search box, and calendars for each property.', $seen('lets_widget_seen'), $rt('app.lets.widgets')],
                    ['Take a test booking', 'Book a property as a guest would, then cancel it.', $ids->isNotEmpty() && \App\Models\Stay::whereIn('stay_type_id', $ids)->exists(), route('public.properties', $r)],
                ];
            case 'accommodation':
                $rooms = $r->stayTypes()->get()->filter(fn ($t) => in_array($t->kind, ['room', 'dorm'], true) || ! $r->allows('lets'));
                return [
                    ['Add your rooms', 'Each room type with photos, who it sleeps and its price.', $rooms->isNotEmpty(), $rt('app.stays.setup')],
                    ['Add each room', 'The actual rooms of each type, so the front desk can assign them.', \App\Models\StayUnit::whereIn('stay_type_id', $rooms->pluck('id'))->exists(), $rt('app.stays.setup')],
                    ['Check-in, policies and payment', 'Times, cancellation and how guests pay.', $seen('stays_saved') || ! empty($s['stays_policy']), $rt('app.stays.setup') . '#settings'],
                    ['Put room booking on your website', 'Your room booking link and widgets.', $seen('widget_seen'), $rt('app.settings.widget') . '#rooms'],
                    ['Take a test booking', 'Book a room as a guest would, then cancel it.', \App\Models\Stay::where('restaurant_id', $r->id)->exists(), route('public.stay.search', $r)],
                ];
            case 'conferencing':
                return [
                    ['Add your rooms and equipment', 'Function rooms with layouts and capacities, and equipment to hire.', $r->functionSpaces()->exists(), $rt('app.functions.setup')],
                    ['Add packages', 'Day delegate rates, wedding packages and menus guests can choose.', $r->functionPackages()->exists(), $rt('app.functions.setup')],
                    ['Photos for your enquiry page', 'A photo or video for meals, conferences and weddings.', ! empty($s['groups_photos']) || ! empty($s['groups_videos']), $rt('app.functions.setup') . '#photos'],
                    ['Put enquiries on your website', 'Links for conference, wedding and party enquiries.', $seen('widget_seen'), $rt('app.settings.widget') . '#functions'],
                    ['Add your first booking', 'Add a function, send a proposal and see it on the calendar.', \App\Models\FunctionBooking::where('restaurant_id', $r->id)->exists(), $rt('app.functions', ['new' => 1])],
                ];
            case 'weddings':
                $w = \App\Models\FunctionBooking::where('restaurant_id', $r->id)->where('type', 'wedding');
                return [
                    ['Add your rooms', 'Ceremony and reception rooms, their size for the floor plan, and any minimum spend.', $r->functionSpaces()->exists(), $rt('app.functions.setup', ['for' => 'wedding']) . '#rooms'],
                    ['Add your wedding packages', 'Wedding breakfast, drinks, evening food, with prices a head.', $r->functionPackages()->where('type', 'wedding')->exists(), $rt('app.functions.setup', ['for' => 'wedding']) . '#packages'],
                    ['Choose add-ons couples can pick', 'Late bar, chair covers, evening buffet: they add them in their portal and pay online.', $r->functionExtras()->where('addon', true)->exists(), $rt('app.functions.setup', ['for' => 'wedding']) . '#extras'],
                    ['Set your wedding payment schedule', 'A deposit to secure the date, then the payments before the day.', ! empty(($s['functions_schedules'] ?? [])['wedding']), $rt('app.functions.setup', ['for' => 'wedding']) . '#schedule'],
                    ['List suppliers you recommend', 'Couples see them in their portal.', ! empty($s['wedding_suppliers']), $rt('app.functions.setup', ['for' => 'wedding']) . '#suppliers'],
                    ['Put wedding enquiries on your website', 'Your wedding enquiry page, in your wedding colours.', $seen('widget_seen'), $rt('app.settings.widget') . '#weddings'],
                    ['Add your first wedding', 'Send the couple a proposal. Once they accept, it becomes their planning page.', (clone $w)->exists(), $rt('app.weddings', ['new' => 1])],
                ];
            case 'shop':
                return [
                    ['Add your products', 'Prices, photos, sizes, barcodes and how much you have.', \App\Models\MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->exists(), $rt('app.products')],
                    ['Group them into collections', 'The tabs in your shop, like Cheese, Wine or Christmas gifts.', \App\Models\Collection::where('restaurant_id', $r->id)->exists(), $rt('app.products') . '?tab=collections'],
                    ['Open a shop', 'Choose its collections, and whether customers collect or you post.', \App\Models\Shop::where('restaurant_id', $r->id)->exists(), $rt('app.products') . '?tab=shops'],
                    ['Take card payments', 'Connect Stripe so orders are paid as they’re placed.', (bool) $r->connect_ready, $rt('app.settings.deposits')],
                    ['Set delivery and returns', 'What customers see about delivery and returns.', (bool) ($s['shop_terms'] ?? null), $rt('app.shop.settings')],
                ];
            case 'loyalty':
                return [
                    ['Choose your scheme', 'Stamps, points or both, what earns them and what the reward is.', ! empty($s['loyalty_mode']), $rt('app.loyalty.settings')],
                    ['Choose where it’s earned', 'At the till, on online orders and on stays.', array_key_exists('loyalty_earn_till', $s), $rt('app.loyalty.settings') . '#where'],
                    ['Print some cards', 'Cards with a number and QR code, and boxes to stamp by hand.', $r->loyaltyCards()->where('kind', 'printed')->exists(), $rt('app.loyalty') . '#print'],
                    ['Use a card at the till', 'Open a bill, tap Loyalty, then scan the card or type its number.', \App\Models\LoyaltyMove::where('restaurant_id', $r->id)->exists(), $rt('app.till')],
                ];
            case 'website':
                return [
                    ['Choose a template', 'Pick a look, then your colour and fonts.', ! empty($s['site_draft']), $rt('app.website')],
                    ['Add your words and photos', 'Write your welcome and about us, and choose photos for each section.', ! empty($s['site_photos']), $rt('app.website')],
                    ['Publish your website', 'It goes live at your BookSuite address.', ! empty($s['site_on']), $rt('app.website')],
                    ['Connect your own domain', 'Optional: show it at your own domain, like www.yourvenue.co.uk.', ! empty($s['site_domain_ok']), $rt('app.website')],
                ];
            case 'memberships':
                return [
                    ['Create your membership plans', 'Prices, what’s included and member prices.', $r->membershipPlans()->exists(), $rt('app.members.plans')],
                    ['Add your members', 'Add existing members, or let them join online.', $r->memberships()->exists(), $rt('app.members')],
                    ['Put joining on your website', 'Your membership page link.', $seen('widget_seen'), $rt('app.settings.widget')],
                ];
            default:
                // Spa, Golf, Facilities, Activities: the leisure areas each module opens.
                $areas = array_values(array_intersect(Modules::LIST[$module][4] ?? [], Leisure::enabled($r)));
                if (! $areas) { return []; }
                $a = $areas[0];
                $names = ['spa' => ['treatments', 'therapists and rooms'], 'golf' => ['tee times and lessons', 'courses and pros'], 'tennis' => ['court sessions', 'courts'], 'archery' => ['sessions', 'lanes and ranges'], 'club' => ['swims, lessons and classes', 'pools, instructors and spaces'], 'salon' => ['appointments', 'stylists and chairs'], 'wellness' => ['classes and sessions', 'teachers, studios and the sauna'], 'activities' => ['activities', 'guides and kit']][$a];
                return [
                    ['Set your opening hours', 'When guests can book ' . $names[0] . '.', ! empty($s['leisure_hours'][$a] ?? null) || ! empty($s['spa_hours'] ?? null), $rt('app.spa.setup', ['area' => $a])],
                    ['Add your ' . $names[1], 'Who and what can be booked.', \App\Models\SpaResource::where('restaurant_id', $r->id)->whereIn('area', $areas)->exists(), $rt('app.spa.setup', ['area' => $a])],
                    ['Add what guests can book', ucfirst($names[0]) . ' with lengths and prices.', \App\Models\SpaService::where('restaurant_id', $r->id)->whereIn('area', $areas)->exists(), $rt('app.spa.setup', ['area' => $a])],
                    ['Put booking on your website', 'Your booking page link and a Book now button.', $seen('widget_seen'), $rt('app.settings.widget') . '#leisure'],
                    ['Take a test booking', 'Book as a guest would, then cancel it.', \App\Models\SpaAppointment::where('restaurant_id', $r->id)->whereIn('area', $areas)->exists(), route('public.leisure', [$r, $a])],
                ];
        }
    }

    /** Guides for the modules this business has: [module => [name, icon, steps, done, total, hidden]]. */
    public static function all(Restaurant $r): array
    {
        $hidden = (array) ($r->setting('setup_hidden') ?: []);
        $out = [];
        foreach (Modules::LIST as $k => $m) {
            if (! Modules::on($r, $k)) { continue; }
            $steps = self::steps($r, $k);
            if (! $steps) { continue; }
            // Steps the business ticked off themselves ("Done" or "Skip").
            $ticked = (array) ($r->setting('setup_ticked') ?: []);
            foreach ($steps as $i => $st) { if (in_array($k . ':' . $i, $ticked, true)) { $steps[$i][2] = true; } }
            $done = count(array_filter($steps, fn ($x) => $x[2]));
            $out[$k] = ['name' => $m[0], 'icon' => $m[2], 'steps' => $steps, 'done' => $done, 'total' => count($steps), 'hidden' => in_array($k, $hidden, true)];
        }
        return $out;
    }

    /** Guides still to finish and not hidden. */
    public static function open(Restaurant $r): array
    {
        return array_filter(self::all($r), fn ($g) => ! $g['hidden'] && $g['done'] < $g['total']);
    }
}
