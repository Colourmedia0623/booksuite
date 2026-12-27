<?php

namespace App\Support;

/** The support centre: hours, topics and help articles. Steps name the menus as they appear in BookSuite. */
class SupportArticles
{
    /** Shown at the top of the support centre. */
    public const HOURS = [
        'standard' => 'Monday to Friday, 9am to 5:30pm',
        'critical' => 'If you can’t take bookings or payments, choose “Business critical” when you raise a request and we’ll deal with it first.',
    ];

    public const TOPICS = [
        'getting-started' => ['Getting started', 'Setting up, your team and putting booking on your website', '#5f6d52'],
        'tables' => ['Tables', 'Bookings, the calendar, hours, deposits and the till', '#5f6d52'],
        'fulfilment' => ['Fulfilment and takeaway', 'Table ordering, collection and delivery', '#c9727a'],
        'accommodation' => ['Accommodation', 'Rooms, cottages, the front desk and calendar sync', '#5e85a0'],
        'conferencing' => ['Conferencing', 'Function rooms, proposals and function sheets', '#c49a55'],
        'memberships' => ['Memberships', 'Plans, members and renewals', '#b98580'],
        'leisure' => ['Spa, golf & facilities', 'Areas, treatments, tee times and courts', '#4f7a5a'],
        'marketing' => ['Guest marketing', 'Campaigns, automatic emails and reviews', '#d4848a'],
        'account' => ['Your account', 'Plans, billing, data and security', '#6f93ab'],
    ];

    /** slug => [topic, title, summary, steps[], tips[]] */
    public const ARTICLES = [
        'set-up-booksuite' => ['getting-started', 'Setting up BookSuite', 'The first things to do after you sign up.', [
            'Sign in at booksuite.net and open your venue.',
            'Go to Set up › Modules to see which modules are switched on for you.',
            'Fill in Set up › Settings: your address, phone number, email and booking policy.',
            'Set your opening hours and any closures in Set up › Hours & closures.',
            'Add your tables, rooms or treatments in the set-up page of each module.',
        ], ['You can come back and change anything later.']],
        'add-your-team' => ['getting-started', 'Adding your team', 'Give each person their own login, with the right access.', [
            'Go to Set up › Team and fill in Add someone.',
            'Enter their email and choose a role: Staff, Manager or Owner.',
            'Choose Add and email them. They get an email to set their own password.',
            'For the till, add everyone to the staff list with their own PIN. Each person sets their PIN on the till staff page.',
        ], ['Staff run the calendar and guests. Managers can also change settings, tables and the team.']],
        'website-widget' => ['getting-started', 'Putting booking on your website', 'Add a Book button or the full booking form to your own website.', [
            'Go to Set up › Website widget.',
            'Choose a button or the booking form, and pick your colours.',
            'Copy the code and paste it into your website, or send it to whoever looks after your site.',
            'Add your booking page link to Instagram, Facebook and your Google Business Profile.',
        ], ['The booking page works on its own too, so you can share the link anywhere.']],
        'choose-modules' => ['getting-started', 'Choosing your modules', 'What each module adds, and how to add one.', [
            'Open Set up › Modules to see every module and which are switched on.',
            'Choose “Ask to add it” on any module you’d like, or raise a request here.',
            'Once it’s on, the module appears in your menu with its own set-up page.',
        ], []],

        'phone-booking' => ['tables', 'Taking a phone booking', 'Add a booking from the calendar in a few taps.', [
            'Open Calendar and pick the day.',
            'Tap an empty space on the table and time you want, or choose New booking.',
            'Enter the guest’s name, number of people and phone or email, and any allergies.',
            'Save. The guest gets a confirmation if you have their email or mobile.',
        ], ['Allergies show in red on the booking and on the day sheet.']],
        'move-booking' => ['tables', 'Moving a booking to another table or time', 'Drag it, or change it in the booking.', [
            'In Calendar, drag the booking to another table or time.',
            'Or open the booking and change the table, time or length.',
            'BookSuite warns you if the table is already taken.',
        ], []],
        'hours-closures' => ['tables', 'Opening hours and closures', 'Set when people can book, and close days when you need to.', [
            'Go to Set up › Hours & closures.',
            'Set the first and last booking time for each service.',
            'Add a closure for a single day or a run of days. Online booking stops for those days.',
        ], []],
        'deposits' => ['tables', 'Deposits and card guarantees', 'Take a deposit online for bigger groups or busy nights.', [
            'Go to Set up › Settings › Deposits and connect Stripe.',
            'Choose how much a person, and from what party size.',
            'Set how many hours before the booking a guest can cancel and get it back.',
        ], ['Deposits are paid straight into your own Stripe account.']],

        'table-ordering' => ['fulfilment', 'Switching on table ordering', 'Let guests order and pay from a QR code on the table.', [
            'Go to Orders and open the settings.',
            'Switch on ordering at the table and choose which menus are available.',
            'Print the QR codes for each table from Orders › QR codes.',
            'New orders appear on the orders board and on the till.',
        ], []],
        'delivery-zones' => ['fulfilment', 'Collection and delivery', 'Set collection times and the postcodes you deliver to.', [
            'In Orders › Settings, switch on collection and choose how much notice you need.',
            'Switch on delivery and add the postcode areas you cover, with a charge and minimum order for each.',
        ], []],

        'add-rooms' => ['accommodation', 'Adding rooms, cottages and other places', 'Set up each kind of place guests can book.', [
            'Go to Accommodation › Rooms & prices.',
            'Add a type, such as Double room or Two-bedroom cottage, with photos, beds, who it sleeps and its features.',
            'Add each room or unit of that type, and set prices for each season.',
        ], ['Guests see a tile for each kind of place on your booking page.']],
        'calendar-sync' => ['accommodation', 'Syncing with Airbnb, Booking.com and Vrbo', 'Stop double bookings by linking calendars.', [
            'Go to Accommodation › Rooms & prices and open the room.',
            'Copy the room’s calendar link from BookSuite into the other site.',
            'Paste the other site’s calendar link into the room in BookSuite.',
            'BookSuite checks for new bookings regularly and shows when it last synced.',
        ], []],
        'check-in-out' => ['accommodation', 'Checking guests in and out', 'Run the day from the front desk.', [
            'Open Accommodation › Front desk to see arrivals, departures and who’s in.',
            'Check a guest in when they arrive. Charges from the bar and restaurant can go on their room.',
            'At check-out, take any payment due and check them out.',
        ], []],

        'function-setup' => ['conferencing', 'Setting up function rooms, menus and equipment', 'What you can offer for conferences, weddings and functions.', [
            'Go to Conferencing › Rooms, menus & equipment.',
            'Add each function room with how many it holds in each layout, and its hire prices.',
            'Add your meals, breaks, drinks, equipment and services with their prices.',
            'Make packages, such as a day delegate rate, at one price a head.',
            'Set your deposit, when the balance is due, and your terms.',
        ], []],
        'send-proposal' => ['conferencing', 'Sending a proposal', 'From an enquiry to a proposal the client accepts online.', [
            'Open Conferencing and choose New function, or Make a proposal on an enquiry.',
            'Add room hire, a package, meals, breaks and equipment.',
            'Choose Send the proposal. The client gets an email with a link.',
            'They accept it online and can pay the deposit by card if Stripe is connected.',
        ], ['Per-person items update when the numbers change.']],
        'function-sheet' => ['conferencing', 'Printing a function sheet', 'Everything the team needs on one page.', [
            'Open the function and choose Function sheet.',
            'Add a run of the day on the function page first, so the timings print.',
            'Choose Print.',
        ], []],

        'membership-plan' => ['memberships', 'Creating a membership plan', 'Set what members pay and what they get.', [
            'Go to Memberships › Plans.',
            'Add a plan with its monthly or yearly price and any joining fee.',
            'Choose the benefits: free or discounted services, members-only services and how far ahead members can book.',
        ], []],
        'add-member' => ['memberships', 'Adding a member', 'Sign someone up at reception, or send them a link.', [
            'Go to Memberships and choose Add a member.',
            'Choose their plan and how they’ll pay: card automatically, by link, or at reception.',
            'Record a payment now, or email them a link to pay.',
        ], ['Members can see their membership and bookings in their own account.']],
        'failed-payment' => ['memberships', 'When a card payment fails', 'What happens, and what you can do.', [
            'The member is marked Payment overdue and gets an email asking them to update their card.',
            'Stripe tries again over the next few days.',
            'You can record a payment yourself, or email them a link to pay, from their member page.',
        ], []],

        'switch-on-area' => ['leisure', 'Switching on spa, golf or another area', 'Each area has its own calendar, staff and set-up.', [
            'Go to the set-up page under Spa, golf & leisure.',
            'Open Your areas and tick the ones you want. You can only switch on areas your modules include.',
            'Each new area starts with an example set-up for you to change.',
        ], []],
        'treatments-tee-times' => ['leisure', 'Adding treatments, tee times and courts', 'Set what guests can book in each area.', [
            'Open the area’s set-up page.',
            'Add rooms, courses, courts or other facilities, and say how many people each takes.',
            'Add each service with its length, price and the rooms and staff it needs.',
            'Staff come from your staff list. Switch on “Takes bookings in the calendar” on each person.',
        ], []],
        'health-notes' => ['leisure', 'Health notes and allergies', 'How health notes show to your team.', [
            'Guests can add health notes when they book online. Staff can add them to the booking.',
            'Health notes show in red on the calendar, the booking, the dashboard and the till.',
        ], []],

        'email-campaign' => ['marketing', 'Sending an email campaign', 'Write once, send to the right guests.', [
            'Go to Guest emails and start a new campaign.',
            'Choose who gets it, such as regulars or guests you haven’t seen for six months.',
            'Write the email, send yourself a test, then send it.',
            'See who opened and clicked once it has gone.',
        ], ['Campaigns only go to guests who said yes to news and offers.']],
        'automatic-emails' => ['marketing', 'Automatic emails', 'Thank-you, birthday and “we miss you” emails that send themselves.', [
            'Go to Guest emails and open the automatic emails.',
            'Switch on the ones you want and edit the wording.',
            'They send each day to the guests they apply to.',
        ], []],

        'change-plan' => ['account', 'Changing your plan', 'Move up or down a plan, or update your card.', [
            'Owners can open Billing in the menu.',
            'Choose a different plan, or update the card you pay with.',
        ], []],
        'guest-data' => ['account', 'Downloading your guest data', 'Your guest list belongs to you.', [
            'Go to Guests and choose Export CSV.',
            'To answer a guest’s request for their own data, open their profile, then Details, then Download everything we hold.',
        ], []],
        'reset-password' => ['account', 'Resetting your password', 'If you can’t sign in.', [
            'Go to booksuite.net/login and choose Forgotten your password.',
            'Enter your email. We’ll send a link to set a new password.',
        ], ['We will never ask you for your password.']],
    ];

    public static function topic(string $slug): ?array
    {
        return isset(self::TOPICS[$slug]) ? self::TOPICS[$slug] + ['slug' => $slug] : null;
    }

    public static function inTopic(string $topic): array
    {
        return array_filter(self::ARTICLES, fn ($a) => $a[0] === $topic);
    }

    /** For the search box: everything as plain text. */
    public static function index(): array
    {
        $site = config('booksuite.site_url');
        $out = [];
        foreach (self::ARTICLES as $slug => [$t, $title, $sum, $steps, $tips]) {
            $out[] = ['t' => $title, 's' => $sum, 'c' => self::TOPICS[$t][0], 'u' => $site . '/support/' . $t . '/' . $slug, 'x' => mb_strtolower($title . ' ' . $sum . ' ' . implode(' ', $steps) . ' ' . implode(' ', $tips))];
        }
        return $out;
    }

    public const POPULAR = ['set-up-booksuite', 'website-widget', 'phone-booking', 'deposits', 'add-rooms', 'calendar-sync', 'send-proposal', 'add-member', 'email-campaign', 'reset-password'];
}
