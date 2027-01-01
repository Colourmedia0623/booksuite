<?php

namespace App\Support;

/** The words for the marketing site: each module, each kind of venue, and guest marketing. */
class SiteModules
{
    /** Booking sites the channel manager connects to (through Channex). A logo shows once its file is in public/site/channels/ under the key's name. */
    public const CHANNELS = [
        ['Booking.com', 'booking'], ['Airbnb', 'airbnb'], ['Expedia', 'expedia'], ['Vrbo', 'vrbo'],
        ['Agoda', 'agoda'], ['Trip.com', 'trip'], ['Google Hotels', 'google', 'Hotels'], ['Hostelworld', 'hostelworld'],
    ];

    /** Social pages a business can put its booking links on. Logos in public/site/socials/. */
    public const SOCIALS = [['Instagram', 'instagram', true], ['Facebook', 'facebook', true], ['TikTok', 'tiktok', false], ['Google', 'google', false], ['YouTube', 'youtube', false], ['WhatsApp', 'whatsapp', false]];   // true: the logo is a symbol, so the name goes beside it

    /** A logo in public/site/{folder}/ (svg, png or webp), or null to show the name. */
    /** The website's words in the visitor's language: every piece of text in $data, through the translations (keys, slugs, colours and mock names stay). */
    public static function t($data)
    {
        if (is_array($data)) {
            return array_map([self::class, 't'], $data);
        }
        if (! is_string($data) || app()->getLocale() === 'en' || $data === '' || $data[0] === '#' || preg_match('/^[a-z0-9\-]+$/', $data)) {
            return $data;
        }
        return __($data);
    }

    public static function modules(): array { return self::t(self::MODULES); }
    public static function sectors(): array { return self::t(self::SECTORS); }
    public static function marketing(): array { return self::t(self::MARKETING); }
    public static function shared(): array { return self::t(self::SHARED); }

    public static function channelLogo(string $key, string $folder = 'channels'): ?string
    {
        foreach (['svg', 'png', 'webp'] as $ext) {
            if (is_file(public_path('site/' . $folder . '/' . $key . '.' . $ext))) {
                return 'site/' . $folder . '/' . $key . '.' . $ext;
            }
        }
        return null;
    }

    /** slug => module. 'colour' is the panel colour; 'mock' is the product picture drawn in HTML. */
    public const MODULES = [
        'tables' => [
            'name' => 'Tables', 'colour' => '#5f6d52', 'mock' => 'tables',
            'kicker' => 'Restaurants, bars and cafés',
            'title' => 'Every table, every service, one calendar',
            'lead' => 'Online bookings with no fees, a live calendar and floor plan, reminders that guests answer, deposits, a waitlist, menus and a till, all working from the same picture of the room.',
            'points' => [
                ['Bookings that fill the room', 'Guests book from your website, Google, Instagram or a link, and only see times you can really seat. Reminders go out by email and text, and guests confirm or cancel with one tap.'],
                ['A calendar the whole team can read', 'Every table across the service on one timeline. Drag a booking to move it, seat walk-ins in two taps, and see allergies and occasions in red before the guest sits down.'],
                ['Till, menus and stock in the same place', 'Bills open from the booking, staff log in with a PIN, and stock comes off as dishes are sold. Cash-up and VAT reports are ready at the end of the night.'],
            ],
            'list' => ['No booking fees', 'Live floor plan', 'Deposits and card guarantees', 'Waitlist', 'Group and private dining enquiries', 'Gift vouchers', 'Till with staff PINs', 'Stock and recipes', 'Menu screens'],
        ],
        'fulfilment' => [
            'name' => 'Fulfilment and takeaway', 'colour' => '#c9727a', 'mock' => 'fulfilment',
            'kicker' => 'Ordering, collection and delivery',
            'title' => 'Take orders at the table, at the counter and at the door',
            'lead' => 'Guests order from a QR code at the table, for collection or for delivery, or from a self-serve kiosk. Orders land on one board for the kitchen and go on the same till as everything else, with tips handled your way and a full stock system built in, from suppliers to purchase orders.',
            'points' => [
                ['QR ordering at the table', 'Guests scan, order and pay from their phone. The order goes straight to the kitchen with the table number on it.'],
                ['Collection and delivery', 'Your own ordering page, with collection times you control and delivery zones by postcode. No commission on each order.'],
                ['One orders board', 'New, cooking and ready, for every channel, with an order-number screen for guests.'],
                ['Tips, your way', 'Guests can add a tip online, at the table or on the till. You choose whether tips go to the team pot or to each person, set the service charge, and share them out by hours worked or equally, with a clear record of who got what.'],
                ['Full stock control, built in', 'Recipes take stock off as you sell. Keep your suppliers, raise purchase orders, book deliveries in, count stock, and get alerts before you run low, all in the same system as your orders and till.'],
            ],
            'list' => ['QR table ordering', 'Click and collect', 'Delivery by postcode', 'Self-serve kiosk', 'Order-number screen', 'Kitchen board', 'Same till and stock', 'Online and till tips', 'Tip sharing by hours', 'Service charge control', 'Recipes and stock', 'Suppliers', 'Purchase orders', 'Deliveries booked in', 'Waste', 'Stock counts', 'Low-stock alerts'],
        ],
        'shop' => [
            'name' => 'Shop', 'colour' => '#a3794c', 'mock' => 'shop',
            'kicker' => 'Delis, farm shops and build-your-own hampers',
            'title' => 'An online shop that knows what’s on your shelves',
            'lead' => 'Sell your products online for collection, local delivery or by post, with stock shared with your till. Hampers customers make up themselves, ready-made gifts with their own messages and dispatch dates, and packing slips ready to print.',
            'points' => [
                ['One stock count, everywhere', 'The same products and stock on your shelves, your till and your website. Sell the last jar in the shop and it shows as sold out online.'],
                ['Hampers made their way', 'Customers choose a basket or tray, fill it from your collections up to its size, then add a ribbon and a gift card. Or buy one you’ve made up already.'],
                ['Gifts sent where they need to go', 'Each hamper can have its own gift message, address and dispatch date. Orders split into parcels, with packing slips and gift labels to print.'],
            ],
            'list' => ['Several shops', 'Collections and photos', 'Collection, delivery and post', 'Build your own hampers and gift boxes', 'Kits and bundles', 'Gift messages and dispatch dates', 'Several addresses in one order', 'Discount codes and gift vouchers', 'Reviews', 'Stock shared with the till', 'Packing slips and labels'],
        ],
        'accommodation' => [
            'name' => 'Accommodation', 'colour' => '#5e85a0', 'mock' => 'accommodation',
            'kicker' => 'Hotels, B&Bs, cottages and glamping',
            'title' => 'Sell every room, cottage and lodge from your own website',
            'lead' => 'A booking page that shows your lowest price on every date, a front desk that runs the day, housekeeping lists, and a built-in channel manager for Booking.com, Airbnb, Expedia and more, so you never double-book.',
            'points' => [
                ['Book direct, keep the commission', 'Guests choose the kind of place, see the lowest price on each date, and book and pay a deposit on your own site. Add breakfast, dogs, cots and extras as they go.'],
                ['A front desk that runs the day', 'Arrivals, departures and who is in house on one screen. Check in, move rooms, take payments and charge the bar and restaurant to the room.'],
                ['Rooms, and everything else', 'Hotel rooms, cottages, apartments, lodges, caravans, glamping and pitches, each with their own prices, photos and rules.'],
            ],
            'list' => ['Lowest price calendar', 'Deposits and payments', 'Extras and packages', 'Front desk', 'Housekeeping lists', 'Charge to room', 'Channel manager for Booking.com, Airbnb, Expedia and more', 'Several restaurants per hotel'],
            'channels' => ['title' => 'A channel manager, <em>built in.</em>', 'lead' => 'Sell your rooms on the big booking sites without copying anything across. Availability, prices, minimum stays and closed dates go out within about a minute of any change, and their bookings, changes and cancellations land straight in your calendar.'],
        ],
        'lets' => [
            'name' => 'Holiday lets', 'colour' => '#6d8f7a', 'mock' => 'lets',
            'kicker' => 'Cottages and letting agencies',
            'title' => 'Holiday cottages, booked direct',
            'lead' => 'A property search for your own website, short breaks and seasons, a rates calendar, and owners paid their share with statements. For a single cottage or an agency with hundreds.',
            'points' => [
                ['Search and book on your site', 'Guests search by dates, people and dogs, see what’s free and the price, and book and pay a deposit without leaving your website.'],
                ['Rates and rules in one calendar', 'Seasons, short breaks, changeover days and minimum stays, set once and applied to every booking.'],
                ['Owners paid, with statements', 'Commission worked out on each stay, payouts recorded, and a statement for every owner.'],
            ],
            'list' => ['Property search', 'Short breaks', 'Seasonal rates', 'Changeover days', 'Deposits and balances', 'Owners and commission', 'Owner statements', 'Website widgets', 'Channel manager for Booking.com, Airbnb, Vrbo and more'],
            'channels' => ['title' => 'A channel manager, <em>built in.</em>', 'lead' => 'List every cottage on the booking sites from one place. Availability, prices, short-break rules and changeover days go out within about a minute of any change, and their bookings drop straight into your calendar, so a cottage is never let twice.'],
        ],
        'conferencing' => [
            'name' => 'Conferencing', 'colour' => '#c49a55', 'mock' => 'conferencing',
            'kicker' => 'Conferences, meetings and functions',
            'title' => 'From enquiry to signed proposal to function sheet',
            'lead' => 'Function rooms with their layouts and capacities, meals and breaks, equipment hire and packages. Send a proposal the client accepts online, take the deposit and balance by card, and print the function sheet for the team.',
            'points' => [
                ['Proposals clients accept online', 'Build the day from your rooms, day delegate rates, menus and equipment. The client gets a clear proposal, accepts it with their name and pays the deposit by card.'],
                ['Payments that chase themselves', 'A deposit to confirm and a balance before the day, or your own instalments. See what is overdue at a glance.'],
                ['A function sheet for every team', 'Timings, numbers, dietary needs in red, equipment to set up, and a run of the day for the kitchen, bar and events team.'],
            ],
            'list' => ['Rooms and layouts', 'Day delegate and 24-hour rates', 'Meals, breaks and drinks', 'Equipment hire', 'Online proposals', 'Deposits and balances', 'Function sheets', 'Clash and capacity checks'],
        ],
        'weddings' => [
            'name' => 'Weddings', 'colour' => '#367a92', 'mock' => 'weddings',
            'kicker' => 'From the first enquiry to the last dance',
            'title' => 'Weddings, planned together with your couples',
            'lead' => 'Send a proposal your couple accepts online, and the wedding party get their own wedding account in your colours. They arrange their guests, replies, seating and menu choices, pay on their own timeline, add extras and plan the whole day there. Your team sees every change straight away, with a floor plan drawn to scale and an event order for every department.',
            'points' => [
                ['A proposal that becomes their wedding account', 'Build the day from your rooms, wedding packages, menus and extras. The couple reads it, accepts it with their name and pays the deposit by card. From then on the same private link opens their own wedding account, where they arrange their guests and the rest of the day.'],
                ['Payments that look after themselves', 'Your own schedule for weddings: a fixed deposit to secure the date, then percentages or set amounts before the day. Couples pay each one, pay any amount early, or spread the rest monthly. Reminders go out a week before, on the day and if it’s late, and the money goes straight to your Stripe account.'],
                ['Add-ons, minimums and no surprises', 'Offer extras couples can add themselves, like a late bar, chair covers or an evening buffet, and their payments update straight away. Set a minimum spend or minimum numbers for a room or a date, and the top-up is worked out for you.'],
                ['A floor plan and seating plan to scale', 'Drag round tables, long tables, the top table, dance floor, bar, stage and cake table into the room in metres. Save layouts for each room. Couples seat their own guests on the same plan, and it never lets a table go over its seats.'],
                ['An event order for every team', 'The kitchen sees menu choices by table and every allergy with a table number. The bar, set-up, AV and front of house each get their part, with notes only your team sees. Print it for everyone, or one team at a time.'],
                ['Every message in one place', 'Couples message you from their planning page and it lands in your BookSuite inbox with everything else. Your reply is emailed to them, and the whole conversation stays with the wedding.'],
            ],
            'planner' => [
                'title' => 'Every wedding party gets <em>their own account.</em>',
                'free' => ['Free for every couple you book', 'Their guests and their day in one place', 'No app, no password: works on any phone'],
                'lead' => 'Once they accept your proposal, the couple have their own wedding account in your venue’s colours, opened from their private link. They add and arrange their guests, collect replies and menu choices, seat everyone, keep their budget and checklist, and plan the whole day in it, not just the parts at your venue. Everything they do is in front of your team straight away, so there are no spreadsheets to chase.',
                'includes' => ['Their own wedding account', 'A countdown and dashboard', 'Guest list and replies', 'Seating plan', 'Menu choices', 'A month-by-month checklist', 'Budget and payments', 'Suppliers', 'Their own wedding website', 'Messages to your team'],
                'phone' => 'assets/site/wedding-planner-phone.webp',
                'demo' => 'Look round a couple’s wedding account',
                'cards' => [
                    ['Their dashboard', 'A countdown to the day, guests coming, what’s next on the checklist, the budget and the next payment, all on one screen.', 'weddings'],
                    ['A checklist that ticks itself', 'Over forty tasks set out month by month from their date. Mark a photographer as booked and that task ticks itself; finish the seating and so does that one.', 'wd-checklist'],
                    ['Guest list and replies', 'Groups, all-day or evening, replies, menu choices and dietary needs. Upload a spreadsheet, or let guests reply on the couple’s website.', 'wd-guests'],
                    ['Seating, by drag and drop', 'Guests onto tables, tables added, renamed or resized, with seats counted as they go. Your kitchen gets the counts by table.', 'wd-seating'],
                    ['A budget beyond the venue', 'Their booking with you, plus every supplier they add: flowers, photographer, outfits, cake, cars. Cost, paid and left for each.', 'wd-budget'],
                    ['Their own wedding website', 'Their photo, the day, and a form for guests to say if they can come. Six themes, their own web address, and replies go straight into the guest list.', 'wd-site'],
                ],
            ],
            'list' => ['The couple’s own wedding account', 'Guests arranged by the couple', 'Wedding enquiry page in your wedding colours', 'Wedding packages and per-head prices', 'Proposals accepted online', 'Your own payment schedules', 'Pay any amount, any time', 'Spread the balance monthly', 'Automatic payment reminders', 'Add-ons couples choose themselves', 'Minimum spend and minimum numbers', 'Floor plans to scale, saved per room', 'Drag and drop seating', 'Guest list with replies, menus and dietary needs', 'Guest list upload and download', 'Checklist by month', 'Budget tracker', 'Suppliers, and the ones you recommend', 'The couple’s own wedding website', 'Messages in your inbox', 'Event orders for each team', 'Team-only notes and timings', 'Wedding calendar', 'Clash and capacity checks', 'Rooms for guests on the night', 'Step-by-step set-up guide'],
        ],
        'loyalty' => [
            'name' => 'Loyalty', 'colour' => '#8f5f84', 'mock' => 'loyalty',
            'kicker' => 'Stamp cards and points',
            'title' => 'Loyalty cards that keep count for you',
            'lead' => 'A stamp card, points, or both. Print cards to hand out and stamp, or let guests keep their card in their online account. Staff scan it at the till, and the reward is offered when it’s due.',
            'points' => [
                ['Stamps, points or both', 'A stamp for every coffee, one a visit, or points for every pound. You choose what earns them and what the reward is: a free item or money off.'],
                ['Printed cards or their account', 'Print cards with a number and QR code, and stamp boxes for the counter. Guests with an online account have their card there, ready to show.'],
                ['Counted at the till', 'Scan the card or find the guest by name, and stamps or points go on when the bill is paid. Online orders and stays can earn too, if you want them to.'],
            ],
            'list' => ['Stamp cards', 'Points per pound', 'Free item or money off', 'Printed cards with QR codes', 'Cards in the guest’s account', 'Scan or search at the till', 'Earn on online orders', 'Earn on stays', 'History for every card'],
        ],
        'memberships' => [
            'name' => 'Memberships', 'colour' => '#b98580', 'mock' => 'memberships',
            'kicker' => 'Spa, golf and leisure club members',
            'title' => 'Memberships that renew themselves',
            'lead' => 'Monthly or yearly plans paid by card automatically, by link or at reception. Members get their own prices, book further ahead and manage everything in their own account.',
            'points' => [
                ['Paid on time, automatically', 'Card subscriptions renew on their own. Reminders go out before renewal, failed payments get a grace period, and you see who is overdue.'],
                ['Benefits that apply themselves', 'Free or discounted treatments, rounds and classes, members-only times and booking further ahead, applied when they book.'],
                ['An account for every guest', 'Members and anyone who books get a password-protected account with their bookings, membership and payments.'],
            ],
            'list' => ['Card subscriptions', 'Pay by link', 'Recorded at reception', 'Renewal reminders', 'Member prices', 'Members-only services', 'Guest accounts'],
        ],
        'spa' => [
            'name' => 'Spa, salon and wellness', 'colour' => '#4f7a5a', 'mock' => 'spa',
            'kicker' => 'Spas, hair and beauty salons, wellness studios',
            'title' => 'A calendar that knows every room, therapist and stylist',
            'lead' => 'Treatments, haircuts, nails and wellness classes booked online and at reception, a calendar by person or by room, health notes in red, products used and sold, and everything paid on the till or charged to the room.',
            'points' => [
                ['Book the right room and the right person', 'Each treatment knows which rooms and therapists it needs, so guests only see times that really work. Couples and groups book together.'],
                ['Health notes where they matter', 'Allergies and health alerts show in red on the calendar, the booking and the therapist’s day sheet.'],
                ['Products, stock and the till', 'Products used in a treatment come out of stock and add to its cost. Retail products sell on the spa till.'],
                ['Hair and beauty too', 'Stylists, barbers and nail technicians each with their own column, appointments by length, and clients rebooking online in seconds.'],
                ['Wellness sessions and classes', 'Yoga, pilates, sauna, cold plunge and sound baths, each with its own capacity, so a class fills up and then closes.'],
            ],
            'list' => ['Online spa booking', 'Calendar by therapist or room', 'Hair and beauty appointments', 'Stylists and barbers', 'Wellness classes', 'Sauna and cold plunge sessions', 'Thermal suite capacity', 'Health alerts in red', 'Products and stock', 'Spa till', 'Day sheets per therapist'],
        ],
        'golf' => [
            'name' => 'Golf', 'colour' => '#46553c', 'mock' => 'golf',
            'kicker' => 'Golf clubs and resorts',
            'title' => 'Tee times across every course',
            'lead' => 'A tee sheet for each course, four-balls priced per player, lessons with your pros, simulators and bays, members’ booking windows, and visitors booking and paying online.',
            'points' => [
                ['A tee sheet for each course', 'Set the interval between tee times, see who is out on each course, and move groups with a drag.'],
                ['Members first', 'Members book further ahead and pay member rates. Visitors book what is left online.'],
                ['Lessons, simulators and the shop', 'Book lessons with each pro and time in the simulators, and sell from the pro shop on the same till.'],
            ],
            'list' => ['Several courses', 'Tee intervals', 'Per-player prices', 'Lessons with pros', 'Simulators and bays', 'Member booking windows', 'Online booking for visitors'],
        ],
        'facilities' => [
            'name' => 'Facilities', 'colour' => '#6f93ab', 'mock' => 'facilities',
            'kicker' => 'Swimming pools, courts, ranges and gyms',
            'title' => 'The pool, the courts, the gym and the range, all bookable',
            'lead' => 'Lane swims, family swims and swimming lessons, tennis, padel and squash courts, archery and shooting, gym inductions and classes, each with its own calendar, instructors and opening hours.',
            'points' => [
                ['Shared or private', 'A court takes one booking at a time; a pool or a class takes as many people as it holds. BookSuite counts for you.'],
                ['Coaches and instructors', 'Book lessons with the right person, from the same staff list as the rest of the venue.'],
                ['Open to guests and members', 'Hotel guests, members and visitors each book what they are allowed to, at their own price.'],
            ],
            'list' => ['Lane and family swims', 'Swimming lessons', 'Tennis, padel and squash', 'Archery and shooting', 'Gym and classes', 'Capacity per session', 'Coaches and instructors', 'Member prices', 'Online booking'],
        ],
        'activities' => [
            'name' => 'Activities', 'colour' => '#a8804a', 'mock' => 'activities',
            'kicker' => 'Experiences and outdoor activities',
            'title' => 'Turn your setting into things to book',
            'lead' => 'Fishing, bike hire, guided walks, paddleboarding or anything else guests can do, with places limited, guides and kit, prices per person and online booking.',
            'points' => [
                ['Anything with a time and a place', 'Set up each activity with its length, how many can go, who leads it and what it needs.'],
                ['Sold with the stay', 'Guests add activities to their stay or book them on their own, and pay online or on arrival.'],
                ['Guides on the day sheet', 'See who is leading what, and who is booked on it, on a printed day sheet.'],
            ],
            'list' => ['Any activity', 'Places per session', 'Guides and instructors', 'Per-person prices', 'Online booking', 'Charge to room'],
        ],
        'website' => [
            'name' => 'Website', 'colour' => '#3f6474', 'mock' => 'website',
            'kicker' => 'Your own website, booking built in',
            'title' => 'A website that takes bookings and orders while you sleep',
            'lead' => 'Pick a template, add your words and photos, and publish. Your menu, opening times and booking form are already there, and it lives at your BookSuite address or your own domain.',
            'points' => [
                ['Templates you make your own', 'A choice of starting looks for restaurants, cafés, takeaways, hotels, holiday lets, salons and spas. Change the colours, fonts and photos, then move sections up and down, hide them or add more. Or ask us for a custom template made for you.'],
                ['Your menu and booking, already in', 'Menu highlights come from the menus you keep in BookSuite, so prices stay right. The booking form, room search, events and gift vouchers drop in as sections.'],
                ['Your address or your domain', 'Publish at yourname.booksuite.net straight away, then connect your own domain. We show you the one DNS record to add and check it for you.'],
            ],
            'list' => ['Templates for every kind of business', 'Custom templates on request', 'Pages and sections', 'Live preview', 'Phone preview', 'Your photos', 'Menu highlights', 'Booking form built in', 'Opening times', 'Map and directions', 'Events and vouchers', 'Your own domain', 'Search titles and descriptions'],
        ],
    ];

    /** slug => kind of venue, with the modules it usually runs. */
    /** Website templates that show each module at work, best first (each has a live demo). */
    public const MODULE_TEMPLATES = [
        'tables' => ['velvet', 'bistro', 'brasserie'], 'fulfilment' => ['takeaway', 'pizzeria', 'coffee'], 'shop' => ['bakery', 'patisserie', 'fresh'],
        'accommodation' => ['suite', 'country', 'cottage'], 'lets' => ['cottage', 'home', 'suite'], 'conferencing' => ['summit', 'suite', 'country'],
        'weddings' => ['country', 'suite', 'atelier'], 'loyalty' => ['coffee', 'casual', 'bistro'], 'memberships' => ['wellness', 'bold', 'salon'],
        'spa' => ['wellness', 'salon', 'suite'], 'golf' => ['bold', 'suite', 'fresh'], 'facilities' => ['bold', 'wellness', 'fresh'],
        'activities' => ['bold', 'fresh', 'country'], 'website' => ['velvet', 'summit', 'patisserie', 'country', 'wellness', 'takeaway'],
    ];

    /** Website templates that suit each kind of business, best first (each has a live demo). */
    public const SECTOR_TEMPLATES = [
        'restaurants' => ['bistro', 'brasserie', 'night', 'patio'], 'cafes' => ['bakery', 'coffee', 'casual'], 'takeaways' => ['takeaway', 'fresh', 'bold'],
        'delis' => ['bakery', 'patisserie', 'fresh'], 'farm-shops' => ['bakery', 'coffee', 'fresh'], 'hotels' => ['suite', 'atelier', 'studio'],
        'wedding-venues' => ['suite', 'country', 'atelier'], 'conference-venues' => ['summit', 'suite', 'studio'], 'accommodation' => ['cottage', 'home', 'suite'],
        'leisure' => ['wellness', 'suite', 'salon'], 'salons' => ['salon', 'wellness', 'studio'], 'leisure-centres' => ['wellness', 'bold', 'fresh'],
    ];

    public const SECTORS = [
        'restaurants' => [
            'name' => 'Restaurants, pubs and cafés', 'short' => 'Restaurants', 'colour' => '#5f6d52', 'mock' => 'tables',
            'title' => 'Fill the tables, keep the regulars',
            'lead' => 'One system for bookings, the floor, the till and ordering, with no fee on any booking.',
            'modules' => ['tables', 'fulfilment', 'loyalty', 'conferencing'],
            'benefits' => [
                ['No booking fees, ever', 'One monthly price, however many covers you take.'],
                ['Fewer no-shows', 'Reminders guests answer with one tap, and deposits when you want them.'],
                ['A calmer service', 'The calendar, floor plan, kitchen and till share one live picture.'],
                ['Guests that come back', 'Profiles, review requests and email campaigns to guests who said yes.'],
            ],
        ],
        'cafes' => [
            'name' => 'Cafés and coffee shops', 'short' => 'Cafés', 'colour' => '#a8804a', 'mock' => 'fulfilment',
            'title' => 'Quick service, regulars and the odd table booking',
            'lead' => 'A fast till, orders from the table or for collection, a few tables to book when you want them, and stock that keeps itself up to date.',
            'modules' => ['tables', 'fulfilment', 'loyalty', 'memberships'],
            'benefits' => [
                ['A till that keeps up', 'Quick tap-to-sell buttons, staff PINs, cash-up at the end of the day and VAT reports.'],
                ['Order from the table', 'Guests scan a QR code, order and pay. Takeaway and collection orders land on the same board.'],
                ['Book the busy times', 'Take bookings for brunch or afternoon tea, with walk-ins on the same calendar.'],
                ['Know what’s running low', 'Stock comes off as you sell, so you know what to order before it runs out.'],
            ],
        ],
        'takeaways' => [
            'name' => 'Takeaways', 'short' => 'Takeaways', 'colour' => '#b4532a', 'mock' => 'fulfilment',
            'title' => 'Your own takeaway ordering, without the commission',
            'lead' => 'Your own ordering page for collection and delivery, on your website and social media. Set your collection times, block them when you’re busy, and see every order arrive on a live orders board.',
            'modules' => ['fulfilment', 'tables', 'loyalty'],
            'benefits' => [
                ['No commission on orders', 'One monthly price, however many orders you take. Card payments go straight to your own account.'],
                ['Collection times you control', 'Set the start, last order and the gap between times for each day. Too busy? Block a time in one tap.'],
                ['Collection and delivery', 'Guests choose collection or delivery, with your delivery areas by postcode, fees and minimum orders.'],
                ['Every order in one place', 'Orders arrive on a live board that beeps for each new one, with notes clearly shown. Move them from new to preparing to ready.'],
            ],
        ],
        'delis' => [
            'name' => 'Delicatessens', 'short' => 'Delis', 'colour' => '#c9727a', 'mock' => 'fulfilment',
            'title' => 'The counter, the café and click and collect',
            'lead' => 'Sell from the counter and the shelves on one till, take orders for collection, run a few tables, and sell hampers and gift vouchers online.',
            'modules' => ['shop', 'fulfilment', 'tables', 'loyalty'],
            'benefits' => [
                ['One till for everything', 'Counter, shelves and café on one till, with staff PINs and end-of-day reports.'],
                ['Click and collect', 'Your own ordering page for platters, hampers and lunch orders, with the collection times you choose.'],
                ['A loyalty card for regulars', 'Stamp a printed card or count it on their online account, right at the till.'],
                ['Gift vouchers', 'Sell vouchers online and take them at the till.'],
            ],
        ],
        'farm-shops' => [
            'name' => 'Farm shops', 'short' => 'Farm shops', 'colour' => '#46553c', 'mock' => 'tables',
            'title' => 'The shop, the café and the things to do',
            'lead' => 'Run the shop and café on one till, take café bookings, sell collection orders and boxes, and book activities like pick-your-own, tours and workshops.',
            'modules' => ['shop', 'tables', 'fulfilment', 'activities', 'loyalty', 'conferencing'],
            'benefits' => [
                ['Shop and café together', 'One till, one stock list and one set of reports for the shop and the café.'],
                ['Orders for collection', 'Veg boxes, meat boxes and Christmas orders, collected at the times you set.'],
                ['Book the experiences', 'Farm tours, workshops and pick-your-own sessions, with places limited and paid online.'],
                ['Bring them back', 'Email regulars about the new season, events and offers, with their say-so.'],
            ],
        ],
        'hotels' => [
            'name' => 'Hotels', 'short' => 'Hotels', 'colour' => '#5e85a0', 'mock' => 'accommodation',
            'title' => 'Rooms, restaurants, spa and events in one place',
            'lead' => 'Sell rooms direct, seat hotel guests in your restaurants, book the spa and golf, and run conferences and weddings, with every charge on one bill.',
            'modules' => ['accommodation', 'tables', 'weddings', 'conferencing', 'spa', 'golf', 'memberships'],
            'benefits' => [
                ['Book direct', 'A booking page with your lowest price on every date, extras and packages, and deposits taken online.'],
                ['Every booking site, one calendar', 'A built-in channel manager keeps Booking.com, Airbnb and Expedia up to date and brings their bookings straight in.'],
                ['One bill per guest', 'Dinner, drinks, treatments and rounds charged to the room and settled at check-out.'],
                ['Every outlet in one place', 'Several restaurants and bars, the spa, leisure and events, each with its own calendar.'],
                ['Know your guests', 'One profile across rooms, dining, spa and events, with allergies and preferences everywhere.'],
            ],
        ],
        'wedding-venues' => [
            'name' => 'Wedding venues', 'short' => 'Wedding venues', 'colour' => '#367a92', 'mock' => 'weddings',
            'title' => 'More weddings, fewer spreadsheets',
            'lead' => 'From the show-round to the last dance: proposals couples accept online, payments that chase themselves, a wedding account for every couple to arrange their guests and their day, and an event order for every team on the day.',
            'modules' => ['weddings', 'accommodation', 'tables', 'conferencing', 'spa'],
            'benefits' => [
                ['Couples who feel looked after', 'Their own wedding account in your colours, where they arrange their guests, replies and seating, with their checklist, budget and website in one place.'],
                ['Payments without the chasing', 'Deposits, schedules and reminders handled for you, and couples can pay early or monthly whenever suits them.'],
                ['A calm wedding day', 'The kitchen, bar, set-up and front of house each have their own event order, with allergies by table.'],
                ['Rooms, dinners and the spa too', 'Guests book rooms for the night, and the morning-after breakfast and spa day sit on the same system.'],
            ],
        ],
        'conference-venues' => [
            'name' => 'Conference and meeting venues', 'short' => 'Conference venues', 'colour' => '#c49a55', 'mock' => 'conferencing',
            'title' => 'Enquiries, proposals and day delegate rates, in one place',
            'lead' => 'Meeting rooms and conference spaces with their layouts and capacities, proposals clients accept and pay online, and a function sheet for every team on the day.',
            'modules' => ['conferencing', 'accommodation', 'tables', 'fulfilment'],
            'benefits' => [
                ['Enquiries that turn into bookings', 'An enquiry form on your website, a calendar of every room and its layout, and holds that free themselves if the client goes quiet.'],
                ['Proposals accepted online', 'Day delegate rates, packages and equipment in a proposal the client accepts and pays a deposit on, with the balance chased for you.'],
                ['A smooth day', 'Function sheets for the kitchen, set-up and front of house, with timings, dietary needs and the room layout.'],
                ['Bedrooms and dinners too', 'Delegates’ rooms, the evening dinner and the bar tab on the same system and the same bill.'],
            ],
        ],
        'accommodation' => [
            'name' => 'B&Bs, cottages and holiday lets', 'short' => 'B&Bs & accommodation', 'colour' => '#6f93ab', 'mock' => 'accommodation',
            'title' => 'Small places, big on direct bookings',
            'lead' => 'A lovely booking page for your rooms, cottages, lodges or pitches, a channel manager for the big booking sites, and simple tools for the day.',
            'modules' => ['accommodation', 'lets', 'activities', 'tables'],
            'benefits' => [
                ['Your own booking page', 'Photos, beds, dogs, cots and features, with the lowest price on each date.'],
                ['No double bookings', 'A built-in channel manager keeps Booking.com, Airbnb, Expedia and Vrbo up to date, and brings their bookings in.'],
                ['Less admin', 'Confirmation emails, housekeeping lists and payments, done for you.'],
                ['Sell the extras', 'Breakfast, hampers, late check-out, bike hire and activities added when they book.'],
            ],
        ],
        'leisure' => [
            'name' => 'Spas, golf and leisure clubs', 'short' => 'Spas & golf clubs', 'colour' => '#4f7a5a', 'mock' => 'golf',
            'title' => 'Treatments, tee times, courts and members',
            'lead' => 'A calendar for each part of the club, memberships that renew themselves, and online booking for members and visitors.',
            'modules' => ['spa', 'golf', 'facilities', 'activities', 'memberships', 'tables'],
            'benefits' => [
                ['A calendar for every area', 'Spa, golf, courts, gym and pool, each with its own staff, hours and rules.'],
                ['Members looked after', 'Subscriptions, member prices, booking windows and their own account.'],
                ['Visitors book online', 'Spa days, rounds and court time sold online, with health notes taken as they book.'],
                ['The clubhouse too', 'The restaurant, bar and pro shop on the same till and guest list.'],
            ],
        ],
        'salons' => [
            'name' => 'Hair and beauty salons', 'short' => 'Hair & beauty salons', 'colour' => '#9a6b7a', 'mock' => 'spa',
            'title' => 'A full column for every stylist, and clients who rebook themselves',
            'lead' => 'Hairdressers, barbers, nail bars and beauty salons: appointments booked online day and night, a calendar by stylist, and the till, products and reminders in the same place.',
            'modules' => ['spa', 'loyalty', 'shop'],
            'benefits' => [
                ['Booked while you work', 'Clients choose the service and the stylist and book online, so the phone stops ringing mid-cut.'],
                ['Every stylist’s day at a glance', 'A column per stylist, barber or nail technician, with each service the right length and gaps you can fill.'],
                ['Fewer no-shows', 'Reminders by email and text, and a deposit or card on file for longer appointments if you want one.'],
                ['Products and the till', 'Retail products and services rung up together, with stock that counts itself down.'],
            ],
        ],
        'leisure-centres' => [
            'name' => 'Swimming pools and leisure centres', 'short' => 'Pools & leisure centres', 'colour' => '#3f86a6', 'mock' => 'facilities',
            'title' => 'Swims, lessons, the gym and classes, booked online',
            'lead' => 'Lane swims and family sessions that close when they’re full, swimming lessons, gym inductions and classes, with members and visitors each paying their own price.',
            'modules' => ['facilities', 'memberships', 'spa', 'tables'],
            'benefits' => [
                ['Sessions that fill and close', 'Each swim or class takes as many people as the pool or studio holds, then stops taking bookings.'],
                ['Lessons and instructors', 'Swimming lessons, personal training and classes booked with the right instructor.'],
                ['Members and visitors', 'Memberships that renew themselves, member prices and booking windows, and pay-as-you-go for everyone else.'],
                ['The café and wellness too', 'The café on the same till, and the sauna, steam room and treatments booked alongside a swim.'],
            ],
        ],
    ];

    /**
     * "How it fits together" infographic on each sector page: one guest's journey in four steps,
     * each line tagged with the module that does it ('marketing' is guest marketing, built in).
     */
    public const JOURNEYS = [
        'restaurants' => ['title' => 'One guest, <em>from first click to next booking.</em>', 'stages' => [
            ['They find you and book', [
                ['tables', 'Guests book from your website, Google or Instagram, and only see times you can seat.'],
                ['tables', 'Reminders by email and text. Guests confirm or cancel in one tap.'],
                ['conferencing', 'Parties and private dining get a proposal they accept online.'],
            ]],
            ['They arrive', [
                ['tables', 'The floor plan shows who’s in, with allergies and occasions in red.'],
                ['tables', 'Walk-ins and the waitlist sit on the same calendar.'],
            ]],
            ['They order and pay', [
                ['fulfilment', 'Orders from the table QR code go straight to the kitchen screen.'],
                ['tables', 'The bill opens from the booking, and staff take payment with their PIN.'],
                ['tables', 'Stock comes off as dishes sell.'],
            ]],
            ['They come back', [
                ['loyalty', 'Points on every bill, and money off when they’ve collected enough.'],
                ['marketing', 'A thank-you the next morning, with your review link and a book-again button.'],
                ['marketing', 'Birthday and “we miss you” emails, to guests who said yes.'],
            ]],
        ]],
        'cafes' => ['title' => 'A day at the café, <em>on one system.</em>', 'stages' => [
            ['They book or order ahead', [
                ['tables', 'Bookings for brunch or afternoon tea, only when you want them.'],
                ['fulfilment', 'Collection orders from your own page, at the times you set.'],
            ]],
            ['They come in', [
                ['tables', 'Walk-ins and bookings on one calendar.'],
                ['tables', 'Staff take the order at the counter or the table, and it goes straight to the kitchen screen.'],
            ]],
            ['They order and pay', [
                ['tables', 'A quick tap-to-sell till, with staff PINs.'],
                ['fulfilment', 'Counter, table and collection orders all land on one board.'],
                ['tables', 'Stock comes off as you sell.'],
            ]],
            ['They become regulars', [
                ['loyalty', 'A stamp card: a stamp for every coffee, and the tenth one free.'],
                ['marketing', 'Email regulars about new menus and events, with their say-so.'],
            ]],
        ]],
        'takeaways' => ['title' => 'Every order, <em>with no commission.</em>', 'stages' => [
            ['They order', [
                ['fulfilment', 'Your own ordering page on your website and social media.'],
                ['fulfilment', 'Collection times you control, and delivery areas by postcode.'],
            ]],
            ['You cook', [
                ['fulfilment', 'Orders land on a live board that beeps, with notes clearly shown.'],
                ['fulfilment', 'Move each order from new to preparing to ready.'],
            ]],
            ['They collect or you deliver', [
                ['fulfilment', 'Card payments go straight to your own account.'],
                ['tables', 'Phone and walk-in orders go on the same till.'],
            ]],
            ['They order again', [
                ['loyalty', 'Stamps or points on every order, matched by their email or phone.'],
                ['marketing', 'Your ordering link on Instagram, Facebook and your Google profile.'],
                ['marketing', 'Offers emailed to customers who said yes.'],
            ]],
        ]],
        'delis' => ['title' => 'The counter, the café and online, <em>together.</em>', 'stages' => [
            ['They order or book', [
                ['fulfilment', 'Platters, hampers and lunch orders for collection, at the times you choose.'],
                ['tables', 'Gift vouchers sold online.'],
            ]],
            ['They come in', [
                ['tables', 'A few café tables, booked or walk-in.'],
                ['fulfilment', 'Collection orders waiting on one board.'],
            ]],
            ['They pay', [
                ['tables', 'Counter, shelves and café on one till, with staff PINs.'],
                ['tables', 'Vouchers taken at the till, and stock comes off as you sell.'],
            ]],
            ['They come back', [
                ['loyalty', 'A loyalty card for regulars, counted at the till.'],
                ['marketing', 'Email regulars about new stock and tasting nights, with their say-so.'],
            ]],
        ]],
        'farm-shops' => ['title' => 'The shop, the café and the farm, <em>on one system.</em>', 'stages' => [
            ['They plan a visit', [
                ['activities', 'Farm tours, workshops and pick-your-own, with places limited and paid online.'],
                ['tables', 'Café tables booked for the busy weekends.'],
                ['fulfilment', 'Veg boxes, meat boxes and Christmas orders for collection.'],
            ]],
            ['They arrive', [
                ['activities', 'Session lists show who’s coming and how many.'],
                ['conferencing', 'Private hire and events, with a function sheet for the team.'],
            ]],
            ['They shop and eat', [
                ['tables', 'Shop and café on one till, with one stock list.'],
                ['tables', 'One set of reports at the end of the day.'],
            ]],
            ['They come back', [
                ['loyalty', 'Points on every shop and café bill, and on collection orders.'],
                ['marketing', 'Email regulars about the new season, events and offers.'],
            ]],
        ]],
        'hotels' => ['title' => 'One stay, <em>one bill.</em>', 'stages' => [
            ['They book', [
                ['accommodation', 'Rooms sold direct at your lowest price, with extras and packages.'],
                ['conferencing', 'Conferences quoted with proposals accepted online.'],
                ['weddings', 'Couples get their own planning page.'],
            ]],
            ['They stay', [
                ['accommodation', 'Front desk and housekeeping lists for the day.'],
                ['tables', 'Residents seated in your restaurants, with allergies on the booking.'],
                ['spa', 'Treatments booked, with health notes in red.'],
                ['golf', 'Tee times for residents and visitors.'],
            ]],
            ['They pay', [
                ['accommodation', 'Dinner, drinks, treatments and rounds charged to the room.'],
                ['accommodation', 'One bill, settled at check-out.'],
            ]],
            ['They come back', [
                ['memberships', 'Spa and leisure memberships, with member prices.'],
                ['marketing', 'A thank-you with your review link, and offers to guests who said yes.'],
            ]],
        ]],
        'wedding-venues' => ['title' => 'From the show-round <em>to the last dance.</em>', 'stages' => [
            ['They enquire and book', [
                ['weddings', 'An enquiry page in your wedding colours, then a proposal they accept online.'],
                ['weddings', 'Payment schedules and reminders that chase for you.'],
            ]],
            ['They plan', [
                ['weddings', 'Their own wedding account: they arrange their guests, seating and menu choices, with a checklist, budget and website.'],
                ['accommodation', 'Wedding guests book rooms for the night.'],
                ['spa', 'Treatments for the morning of the wedding.'],
            ]],
            ['The big day', [
                ['weddings', 'An event order for each team: kitchen, bar, set-up and front of house.'],
                ['weddings', 'Floor plan and seating, with allergies by table.'],
                ['tables', 'The bar and extras on the same till.'],
            ]],
            ['They come back', [
                ['tables', 'Anniversary dinners booked like any other table.'],
                ['marketing', 'Couples and guests on your guest list, emailed only with their say-so.'],
            ]],
        ]],
        'accommodation' => ['title' => 'Direct bookings, <em>less admin.</em>', 'stages' => [
            ['They book', [
                ['accommodation', 'Your own booking page with photos, beds, dogs and cots, and your lowest price on each date.'],
                ['accommodation', 'Deposits taken online, and confirmation emails sent for you.'],
            ]],
            ['They stay', [
                ['accommodation', 'Housekeeping lists for the day.'],
                ['activities', 'Bike hire, tours and activities added when they book.'],
                ['tables', 'Breakfast or dinner booked against the same guest.'],
            ]],
            ['They pay', [
                ['accommodation', 'Hampers, late check-out and other extras on the same bill.'],
                ['activities', 'Activities charged to the room.'],
            ]],
            ['They come back', [
                ['marketing', 'A thank-you after the stay, with a review link and a book-again button.'],
                ['marketing', '“We miss you” emails to guests who haven’t been back.'],
            ]],
        ]],
        'leisure' => ['title' => 'Members and visitors, <em>one club.</em>', 'stages' => [
            ['They book', [
                ['spa', 'Spa days and treatments booked online, with health notes taken.'],
                ['golf', 'Tee times, with booking windows for members and visitors.'],
                ['facilities', 'Courts, classes and pool sessions, with places per session.'],
            ]],
            ['They arrive', [
                ['spa', 'Day sheets for each therapist, and thermal suite capacity.'],
                ['activities', 'Instructors and guides see who’s booked.'],
            ]],
            ['They pay', [
                ['memberships', 'Member prices on every booking.'],
                ['tables', 'The clubhouse restaurant, bar and pro shop on the same till.'],
            ]],
            ['They stay members', [
                ['memberships', 'Subscriptions that renew, with renewal reminders.'],
                ['marketing', 'Emails to members and visitors who said yes.'],
            ]],
        ]],
    ];

    /** What every sector shares, shown under the journey. */
    public const SHARED = [
        ['One guest list', 'Every booking, order and stay adds to the same profile.'],
        ['One till', 'Every sale, with staff PINs.'],
        ['One set of reports', 'Cash-up, VAT and takings together.'],
        ['One monthly price', 'No fee on any booking or order.'],
    ];

    public static function journey(string $sector): ?array
    {
        return isset(self::JOURNEYS[$sector]) ? self::t(self::JOURNEYS[$sector]) : null;
    }

    /** Guest marketing: only what BookSuite does. */
    public const MARKETING = [
        ['Email campaigns', 'Write a campaign, choose who gets it (regulars, guests who stayed, birthdays this month, guests you have not seen for six months) and send it. See who opened and clicked.'],
        ['Emails that send themselves', 'A thank-you after a stay, a birthday greeting with an offer, and a “we miss you” to guests who have not been back for a while.'],
        ['Reviews and return visits', 'The morning after a visit, a thank-you email with your review link and a button to book again.'],
        ['Booking from social and search', 'Book buttons for Instagram, Facebook and your Google Business Profile, so a guest who finds you can book there and then.'],
        ['Consent done properly', 'Guests choose to hear from you when they book. Consent is recorded, and every email has a one-click unsubscribe.'],
        ['One guest list', 'Rooms, tables, spa, golf and events all add to the same profile, so every campaign knows who it is talking to.'],
    ];

    /** How many modules there are, as a word ("ten"), so headings stay right when one is added. */
    public static function countWord(): string
    {
        $n = count(self::MODULES);
        return ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen'][$n] ?? (string) $n;
    }

    public static function module(string $slug): ?array
    {
        return isset(self::MODULES[$slug]) ? self::t(self::MODULES[$slug]) + ['slug' => $slug] : null;
    }

    public static function sector(string $slug): ?array
    {
        return isset(self::SECTORS[$slug]) ? self::t(self::SECTORS[$slug]) + ['slug' => $slug] : null;
    }
}
