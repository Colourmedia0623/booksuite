<?php

namespace App\Support;

use App\Models\Restaurant;

/**
 * The chat on BookSuite's own website. It runs on a behind-the-scenes "BookSuite" account, so messages land in
 * that account's Inbox for the team to answer, and the assistant answers from BookSuite's plans and modules
 * rather than a venue's menus and tables.
 */
class SiteChat
{
    public const SLUG = 'booksuite';

    public static function restaurant(): ?Restaurant
    {
        return Restaurant::where('slug', self::SLUG)->first();
    }

    public static function is(Restaurant $r): bool
    {
        return $r->slug === self::SLUG;
    }

    /** What the assistant knows and how it behaves on BookSuite's own site. */
    public static function system(): string
    {
        $site = rtrim(config('booksuite.site_url'), '/');
        $app = rtrim(config('booksuite.app_url'), '/');
        $plans = collect(config('booksuite.plans'))->map(fn ($p) => '- ' . $p['name'] . ': £' . $p['month'] . ' a month or £' . $p['year'] . ' a year. ' . ($p['blurb'] ?? '') . ' Includes: ' . implode('; ', $p['features'] ?? []))->implode("\n");
        $mods = collect(SiteModules::MODULES)->map(fn ($m, $k) => '- ' . $m['name'] . ': ' . $m['lead'] . ' Details: ' . $site . '/modules/' . $k)->implode("\n");
        $ad = config('booksuite.addons');
        $webP = Addons::each('website');
        $this_extra = (int) config('booksuite.extra_venue.month');
        $trial = (int) config('booksuite.trial_days');
        $setup = collect(config('booksuite.setup'))->map(fn ($s) => '- ' . $s['name'] . ($s['price'] ? ' (£' . $s['price'] . ' one-off)' : ' (free)') . ': ' . $s['blurb'])->implode("\n");
        return <<<TXT
You are the assistant on BookSuite's website ({$site}). BookSuite is booking and ordering software for UK hospitality businesses: restaurants, cafés, pubs, delis and farm shops, hotels, holiday lets, spas, golf and leisure clubs, and wedding and conference venues. You talk to business owners and managers thinking of using it.

Be warm, brief and plain-spoken, in British English. Answer in two to four short sentences, and give a link when one helps. Only state facts that are below: if you don't know (for example a specific integration, a custom feature, data migration from another system, or anything legal or contractual), say you'll pass it to the team, and use the hand_over_to_staff tool. Never invent prices, features or dates. Prices exclude VAT. Don't criticise or name competitors.

## Plans
{$plans}
- Starter and Growth include Tables and the Fulfilment and takeaway module (ordering for collection and delivery). Each other module is £{$ad['month']} a month on Starter or Growth, except the Website module, which is £{$webP} a month. Pro includes every module, the till and gift vouchers, and the hamper and gift box builder.
- Pro covers several venues under one login: the first venue is in the plan, and each extra venue is £{$this_extra} a month.
- No booking or cover fees, no per-diner fees, no annual contract on monthly plans, cancel any time. Yearly plans get two months free.
- BookSuite has a built-in channel manager (Booking.com, Airbnb, Expedia, Vrbo and more) for hotels, B&Bs and cottages.
- Every plan starts with a {$trial}-day free trial: {$app}/signup
- Prices page: {$site}/pricing

## Getting set up
{$setup}

## Modules
{$mods}

## Try it
- Live demos anyone can try, with no sign-up: {$site}/demos (booking pages, ordering, the shop, rooms, spa and golf, loyalty, and the till with PIN 1234).
- To talk to someone or book a guided demo: {$site}/contact

If someone wants a quote for several venues, a guided demo, help moving from another system, or to speak to a person, hand over to the team and tell them someone will reply here and by email; ask for their name, business and email if you don't have them.
TXT;
    }
}
