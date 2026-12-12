<?php

namespace App\Support;

/**
 * The feature pages on booksuite.co.uk (/features/{slug}).
 * Each feature: name, icon, pillar, mock-up, photo slot, card line, headline, lead,
 * sections [heading, text, points], steps [title, text], FAQs [question, answer], related slugs.
 */
class Features
{
    public const PILLARS = [
        'guests' => ['01', 'Guests', 'More bookings, fewer no-shows'],
        'operations' => ['02', 'Operations', 'A calmer service, front and back'],
        'growth' => ['03', 'Growth', 'Bring guests back and see what works'],
    ];

    public const ALL = [
        'online-bookings' => [
            'name' => 'Online bookings', 'icon' => 'calendar', 'pillar' => 'guests', 'mock' => 'booking', 'img' => 'guests-hero',
            'card' => 'Your own booking page and website widget, open around the clock.',
            'title' => 'Take bookings while you sleep',
            'lead' => 'Guests choose a time that is really free and book in under a minute, from your website, Google, Instagram or a link in an email. Every booking lands straight in your diary.',
            'sections' => [
                ['Only times you can actually seat', 'BookSuite works out availability from your opening hours, your tables, how long each size of group stays and any tables you have blocked. Guests never see a time you cannot honour, so there are no awkward phone calls to move people.', ['Times offered every 5 to 120 minutes, your choice', 'Table lengths set by group size', 'Joined tables used for bigger groups automatically']],
                ['On your website in one line', 'Copy one line of code into WordPress, Squarespace, Wix or any other site and the booking form appears, resizing itself to fit. You also get your own booking page with your name on it, ready to share on Instagram, Facebook, your Google Business Profile and in emails.', ['Website widget that fits any page', 'A shareable booking page link', 'Works on phones, tablets and desktops']],
                ['Looks like your restaurant', 'Pick a template in the Design studio, then set your logo, photo, colours and fonts. A readability check makes sure the text stays easy to read on your colours.', ['Templates for the booking page and widget', 'Your logo, cover photo and brand colours', 'Booking policy and terms shown before guests book']],
            ],
            'steps' => [['Add your tables and hours', 'Draw your floor plan and set when you are open.'], ['Choose your rules', 'Notice needed, how far ahead, the largest group online, and whether you confirm each booking yourself.'], ['Share your link', 'Add the widget to your site and your link to Google and Instagram.']],
            'faqs' => [['Is there a fee per booking?', 'No. You pay one monthly or yearly price however many bookings you take.'], ['Can I approve bookings myself?', 'Yes. Switch on request mode and each booking waits for you to accept it; otherwise they confirm instantly.'], ['Can guests book big groups online?', 'You choose the largest group that can book online. Bigger parties are asked to call or send a group enquiry.']],
            'related' => ['reminders', 'deposits', 'availability-rules'],
        ],
        'diary' => [
            'name' => 'Diary and timeline', 'icon' => 'timeline', 'pillar' => 'operations', 'mock' => 'diary', 'img' => 'operations-hero',
            'card' => 'Every table across the whole service on one live timeline.',
            'title' => 'The whole night on one screen',
            'lead' => 'The diary shows every table across the service, with each party’s arrival and leaving time. Phone bookings, walk-ins and online bookings all sit in the same place, updating live on every device.',
            'sections' => [
                ['See the gaps at a glance', 'Each booking is a bar on the timeline, coloured by status, so you can see where you have room for a walk-in and where the pinch points are. Allergies, occasions and notes show on the booking itself.', ['Booked, arrived, seated, finished and no-show statuses', 'Allergy and occasion markers', 'Go full screen on the host stand tablet']],
                ['Phone bookings in seconds', 'Type a name, number and party size and BookSuite suggests the best table, or pick one yourself. Walk-ins take two taps. Move a booking by dragging it to another table or time.', ['Best-table suggestions', 'Drag to move bookings', 'Guest history shown as you type a name']],
                ['Block tables when you need to', 'Hold a table for a private party, a regular or walk-ins only. Blocks can be for one evening or repeat every day or every week, and online booking simply skips those tables.', ['One-off or repeating blocks', 'A note on why the table is held', 'Blocks shown on the floor plan too']],
            ],
            'steps' => [['Open the diary', 'Pick a date and service; the timeline fills with that night’s bookings.'], ['Add or move bookings', 'Take phone bookings, seat walk-ins and drag bookings where they fit.'], ['Run the night', 'Mark guests as arrived, seated and finished as service goes on.']],
            'faqs' => [['Does it work on a tablet?', 'Yes. The diary runs in the browser on tablets, laptops and phones, and has a full-screen mode for the host stand.'], ['Can I print the night ahead?', 'Yes. The day sheet prints times, tables, allergies and notes on one page for the kitchen and front of house.'], ['Do changes show on every screen?', 'Yes. Every device sees the same diary and updates as bookings change.']],
            'related' => ['floor-plan', 'availability-rules', 'staff-logins'],
        ],
        'floor-plan' => [
            'name' => 'Live floor plan', 'icon' => 'floor', 'pillar' => 'operations', 'mock' => 'floor', 'img' => 'home-operations',
            'card' => 'Draw your rooms once and watch tables turn as the night goes on.',
            'title' => 'Your room, live',
            'lead' => 'Draw your dining rooms once, then watch every table change from free to booked to seated during service. Tap any free table to book it on the spot.',
            'sections' => [
                ['Draw it in minutes', 'Drag tables onto the plan and choose from round, square, long, banquet and booth shapes, or make your own sizes and save them as table types. Add more than one room, such as a terrace or private dining room.', ['Ready-made table presets', 'Custom sizes saved for next time', 'Several rooms and areas']],
                ['Who’s where, right now', 'Colours show which tables are free, booked, arrived or seated, and timers show how long each party has been sat. It is easy to see which table turns next.', ['Clear solid colours for each status', 'Turn timers on seated tables', 'Upcoming bookings shown on each table']],
                ['Tables that join', 'Tell BookSuite which tables push together and for how many people. When a big group books online, it uses the smallest free set that fits.', ['Join rules you control', 'Used for online and phone bookings', 'Shown on the plan when joined']],
            ],
            'steps' => [['Add your tables', 'Drag them onto the plan and set the seats for each.'], ['Set joins', 'Choose which tables can push together.'], ['Use it in service', 'Seat guests and book free tables with a tap.']],
            'faqs' => [['Can I have more than one room?', 'Yes. Add as many rooms or areas as you need.'], ['Can I change the plan for one night?', 'Block tables for the night or move bookings between tables; your saved plan stays as it is.'], ['Does it update on every device?', 'Yes. The floor plan stays in step with the diary on every screen.']],
            'related' => ['diary', 'availability-rules', 'till'],
        ],
        'reminders' => [
            'name' => 'Confirmations and reminders', 'icon' => 'msg', 'pillar' => 'guests', 'mock' => 'sms', 'img' => 'home-guests',
            'card' => 'Emails and texts that keep guests coming, or let you know they’re not.',
            'title' => 'Fewer no-shows, without chasing',
            'lead' => 'Every guest gets a confirmation straight away and a reminder before their visit, by email and text. One tap confirms or cancels, so you hear about changes while there’s still time to fill the table.',
            'sections' => [
                ['Sent for you, every time', 'Confirmations go out the moment a booking is made. Reminders are sent the number of hours before the visit that you choose. Each one carries a link to view, change or cancel the booking.', ['Confirmation, reminder and cancellation messages', 'Reminder timing you choose', 'Links to manage the booking']],
                ['Your words, your look', 'Change the wording of every email and text in the Design studio, using fill-ins such as the guest’s name, the date and the time. Texts show a live character count so you know how many messages each one uses.', ['Edit every email and text', 'Fill-ins for names, dates and times', 'Text length counter']],
                ['Cancellations become bookings', 'When a guest cancels, the table goes straight back into your availability and the waitlist is offered it, so a cancellation at five o’clock can still be a full table at eight.', ['Availability updates instantly', 'Waitlist offered the freed table', 'Every message logged on the booking']],
            ],
            'steps' => [['Choose your timing', 'Set how many hours before the visit reminders go out.'], ['Edit the wording', 'Make the messages sound like you.'], ['Let it run', 'Confirmations, reminders and cancellations take care of themselves.']],
            'faqs' => [['Do texts cost extra?', 'Text messages are charged at cost on top of your plan; emails are included.'], ['Can guests reply to texts?', 'Two-way texts let guests reply to confirm or cancel, and the diary updates itself.'], ['Do marketing rules apply?', 'Booking messages are service messages. Marketing is only sent to guests who opted in, and every email has an unsubscribe link.']],
            'related' => ['waitlist', 'deposits', 'design-studio'],
        ],
        'deposits' => [
            'name' => 'Deposits', 'icon' => 'card', 'pillar' => 'guests', 'mock' => 'booking', 'img' => 'home-collage-1',
            'card' => 'Card deposits for bigger groups, paid into your own Stripe account.',
            'title' => 'Protect your busiest tables',
            'lead' => 'Ask for a card deposit per person from the group size you choose. The money goes into your own Stripe account, comes off the bill on the night, and is refunded automatically if guests cancel in time.',
            'sections' => [
                ['You set the rules', 'Choose the amount per person, the party size deposits start at and your refund window. Guests see the amount and your booking policy before they pay, and tick to agree to it.', ['Per-person amount and starting group size', 'Refund window you choose', 'Booking policy agreed before payment']],
                ['Paid to you, not us', 'Deposits are taken through Stripe and paid into your own account. BookSuite never holds your money and takes no cut of it.', ['Your own Stripe account', 'No BookSuite fee on deposits', 'Paid deposits shown on the booking']],
                ['Refunds handled for you', 'If a guest cancels inside your window the deposit is refunded automatically. Late cancellations and no-shows keep the deposit, as your policy says.', ['Automatic refunds in the window', 'Clear record of every payment', 'Sample booking policy to start from']],
            ],
            'steps' => [['Connect Stripe', 'Link your Stripe account in a few minutes.'], ['Set your deposit', 'Amount, group size and refund window.'], ['Add your policy', 'Write your own or start from our sample.']],
            'faqs' => [['What does Stripe charge?', 'Stripe charges its standard card fees on each payment. BookSuite adds nothing.'], ['Can I take deposits only on some nights?', 'Deposits apply from the group size you choose. You can change the settings whenever you like.'], ['What if I need to refund outside the window?', 'You can still refund any deposit yourself from the booking.']],
            'related' => ['online-bookings', 'reminders', 'gift-vouchers'],
        ],
        'waitlist' => [
            'name' => 'Waitlist', 'icon' => 'hourglass', 'pillar' => 'guests', 'mock' => 'sms', 'img' => 'home-collage-2',
            'card' => 'When you’re full, guests queue for a table and get offered cancellations.',
            'title' => 'Full tonight? Fill the gaps.',
            'lead' => 'When a time is fully booked, guests can join the waitlist for it instead of going elsewhere. The moment a table frees up, the people waiting are offered it by email and text.',
            'sections' => [
                ['Keep the guests you’d lose', 'Instead of “no availability”, guests see the option to join the waitlist for the time they want, with their name, number and party size.', ['Join from the booking page', 'Add phone and walk-in waiters too', 'See the list beside the diary']],
                ['Cancellations filled automatically', 'When someone cancels or a table is freed, BookSuite offers it to the people waiting who fit. Whoever books first gets the table, and the waitlist entry is closed.', ['Offers sent by email and text', 'First to book gets the table', 'Waiting, offered and booked statuses']],
                ['You stay in control', 'Seat someone from the waitlist yourself, remove them, or message them that you can’t fit them in after all.', ['Book a waiter in a tap', 'Remove or message waiters', 'Waitlist history kept on the guest profile']],
            ],
            'steps' => [['Turn on the waitlist', 'Choose whether guests can join online.'], ['Guests join when you’re full', 'They pick the time they’d like.'], ['Tables get refilled', 'Freed tables are offered to waiting guests.']],
            'faqs' => [['Does it work for walk-ins?', 'Yes. Add walk-ins to the waitlist and they get a text when their table is ready.'], ['What if two people are offered the same table?', 'The first to book gets it; the next person is shown other free times.'], ['Is it extra?', 'No. The waitlist is part of every plan.']],
            'related' => ['reminders', 'online-bookings', 'diary'],
        ],
        'guest-profiles' => [
            'name' => 'Guest profiles', 'icon' => 'users', 'pillar' => 'guests', 'mock' => 'booking', 'img' => 'about',
            'card' => 'Visits, allergies, notes and tags for every guest.',
            'title' => 'Know who’s walking through the door',
            'lead' => 'Every guest has a profile with their visits, no-shows, cancellations, allergies and notes. Regulars are recognised when you take their booking, and their preferences are there for the team.',
            'sections' => [
                ['Remember every regular', 'Profiles build themselves from bookings. When a returning guest books, you see how many times they’ve been, what they like and anything to look out for.', ['Visit and no-show history', 'Notes for the team', 'Tags such as VIP, regular or birthday']],
                ['Allergies and access needs', 'Guests can tell you about allergies and accessibility needs when they book. These are saved for next time and printed on the day sheet so the kitchen sees them.', ['Allergies saved to the profile', 'Accessibility notes', 'Shown on the diary and day sheet']],
                ['Data you can manage properly', 'Download a guest’s data or delete it on request in a couple of clicks, and see who agreed to hear your news. You own the guest list and can export it whenever you like.', ['Data download and erase on request', 'Marketing consent recorded', 'Guest list export']],
            ],
            'steps' => [['Take bookings as normal', 'Profiles build themselves.'], ['Add notes and tags', 'Help the team look after people.'], ['Use it every service', 'See history the moment a guest books or arrives.']],
            'faqs' => [['Who owns the guest data?', 'You do. BookSuite looks after it for you under a data processing agreement and never sells it.'], ['Can I merge duplicate guests?', 'Guests are matched by email and phone, so most duplicates never appear.'], ['Can staff see everything?', 'Staff see what they need for service. Exports and deleting data are for managers.']],
            'related' => ['reviews-marketing', 'privacy-gdpr', 'reminders'],
        ],
        'events' => [
            'name' => 'Events and groups', 'icon' => 'cake', 'pillar' => 'growth', 'mock' => 'voucher', 'img' => 'growth-events',
            'card' => 'Ticketed nights, set menus and group enquiries.',
            'title' => 'Turn quiet nights into sold-out ones',
            'lead' => 'Run supper clubs, tasting menus, quiz nights and wine dinners that guests book like a table, with limited places and an optional ticket price. Larger parties can send a group enquiry with set menus and pre-orders.',
            'sections' => [
                ['Events with their own page', 'Each event has a page with a description, a photo, the date and the number of places. Guests book and pay for tickets, and you get a guest list.', ['Limited places', 'Optional ticket price, paid online', 'Guest list ready to print']],
                ['Group enquiries done properly', 'Parties too big to book online send an enquiry with their date, numbers and needs. Reply with a set menu and collect pre-orders so the kitchen knows what’s coming.', ['Enquiry form for large groups', 'Set menus and pre-orders', 'Deposits for groups']],
                ['Promote it in minutes', 'Print a poster from the Design studio or share the event link on social media and in your emails to guests who opted in.', ['Poster templates', 'Shareable event links', 'Email to opted-in guests']],
            ],
            'steps' => [['Create the event', 'Date, places, price and description.'], ['Share the link', 'On social media, posters and email.'], ['Welcome your guests', 'Use the guest list on the night.']],
            'faqs' => [['Can events have different prices?', 'Each event has its own ticket price, or can be free to book.'], ['Do event bookings block tables?', 'Event places are kept separate from normal table bookings so you control both.'], ['Can I run events every week?', 'Yes. Create as many events as you like.']],
            'related' => ['gift-vouchers', 'design-studio', 'deposits'],
        ],
        'gift-vouchers' => [
            'name' => 'Gift vouchers', 'icon' => 'gift', 'pillar' => 'growth', 'mock' => 'voucher', 'img' => 'home-growth',
            'card' => 'Sell vouchers online, emailed or printed, and redeem them at the till.',
            'title' => 'Money in before the meal',
            'lead' => 'Sell gift vouchers for any amount on your own voucher page. Buyers choose when the voucher is sent, and you redeem it at the till over one visit or several.',
            'sections' => [
                ['Your own voucher shop', 'Guests buy vouchers for set or custom amounts and pay by card into your Stripe account. They can send it to someone by email on the day they choose, or print it.', ['Set or custom amounts', 'Emailed on the chosen day', 'Paid into your Stripe account']],
                ['Vouchers that look the part', 'Pick a voucher template in the Design studio and add your logo, colours and photo. Each voucher has its own code and QR code.', ['Voucher design templates', 'Unique code and QR code', 'Print-ready layout']],
                ['Easy to redeem', 'Scan or type the code at the till to take money off the bill. Any balance left stays on the voucher for next time.', ['Part redemption with balance kept', 'Expiry dates you choose', 'Balance shown on every voucher']],
            ],
            'steps' => [['Design your voucher', 'Choose a template and your brand.'], ['Share your voucher page', 'On your site, social media and posters.'], ['Redeem at the till', 'Scan the code to take it off the bill.']],
            'faqs' => [['Does BookSuite take a cut?', 'No. Voucher payments go to your own Stripe account; only Stripe’s card fees apply.'], ['Can a voucher be used more than once?', 'Yes. Any balance left after a visit stays on the voucher.'], ['Can I sell vouchers in the restaurant?', 'Yes. Create a voucher yourself and print it for the guest.']],
            'related' => ['till', 'design-studio', 'events'],
        ],
        'self-serve-ordering' => [
            'name' => 'Self-serve ordering', 'icon' => 'bag', 'pillar' => 'operations', 'mock' => 'till', 'img' => 'self-serve', 'photoOnly' => true,
            'card' => 'Guests order themselves: by QR code at the table, at a kiosk, or ahead for collection and delivery.',
            'title' => 'Let guests order for themselves',
            'lead' => 'Guests scan a QR code at the table, order at a self-serve kiosk by the counter, or order ahead online for collection or delivery. Every order lands on a live board for the kitchen and bar, with no one queuing at the till.',
            'sections' => [
                ['Order and pay at the table', 'Each table has its own QR code. Guests browse your menu with photos and allergens, choose options, add notes and send the order, paying now or at the end. Your team spends less time taking orders and more time looking after people.', ['QR cards printed for every table', 'Options, extras and notes', 'Pay now or at the end']],
                ['Kiosk mode for the counter', 'Turn any tablet or touch screen into a self-serve kiosk. Guests tap to start, choose eat in or take away, browse a big picture menu, and pay by card on the screen or at the counter. They get an order number, and an order-number screen on a TV shows when it’s being prepared and when it’s ready. The kiosk resets itself for the next guest.', ['Full-screen, touch-friendly picture menu', 'Eat in or take away, pay by card or at the counter', 'Order-number screen for a TV, and a text when it’s ready']],
                ['Collection and delivery', 'Take orders for collection at a time that suits your kitchen. For delivery, set your postcode zones, each with its own delivery fee, minimum order and “free delivery over” amount. Guests check their postcode as they order and the fee is added to the total.', ['Collection and delivery times with notice you choose', 'Postcode zones by area, district or sector', 'Fee, minimum order and free-delivery amount per zone']],
                ['A live orders board', 'New orders appear instantly on the board. Move them from received to preparing to ready, and guests get a text and email when their food is ready or out for delivery.', ['Live board for kitchen and bar', '“Ready” and “on its way” messages', 'Stock counts down as items sell']],
            ],
            'steps' => [['Turn on ordering', 'At the table, for collection, for delivery, or all three.'], ['Set your zones', 'Add the postcodes you deliver to and your fees.'], ['Share your link', 'Print table QR cards, open kiosk mode on a tablet and post your order link.']],
            'faqs' => [['Do I pay commission on orders?', 'No. Card payments go to your own Stripe account and BookSuite takes no commission.'], ['Do I need special kiosk hardware?', 'No. Kiosk mode runs in the web browser on any tablet or touch screen. Mount it on a stand or wall and open your kiosk link.'], ['Can I pause orders on a busy night?', 'Yes. Switch collection or delivery off at any time and the order page says you’re not taking orders.'], ['How do delivery zones work?', 'List postcode areas (CA), districts (CA1) or sectors (CA1 2) in each zone. Guests outside your zones are told you don’t deliver there yet.']],
            'related' => ['menus', 'till', 'inventory'],
        ],
        'menu-screens' => [
            'name' => 'Digital menu screens', 'icon' => 'grid', 'pillar' => 'operations', 'mock' => 'till', 'img' => 'home-collage-2',
            'card' => 'Your menu on TVs above the counter, from one screen to six, updated live.',
            'title' => 'Menu boards that update themselves',
            'lead' => 'Show your menu on the TVs above the counter: one screen or a row of up to six, wide or tall. Pick a look, choose which sections go where, and open each screen’s link on its TV. Change a price or mark a dish as sold out, and every screen updates within 30 seconds.',
            'sections' => [
                ['Looks great in minutes', 'Start from nine designs, from a deli chalkboard and kraft paper to bold takeaway, bright café and street food. Then change the colours with one-tap colourways or your own brand colours, and choose the fonts. The menu sizes itself to fill each screen.', ['Nine designs and twelve colourways', 'Your logo, colours and fonts', 'Text sizes itself to fit every screen']],
                ['One menu, many screens', 'Your sections are shared out across the screens automatically, and you can move any section to another screen. Each screen can show the menu, the menu with a featured panel, or rotating featured dishes and offers like “Hot meals for £4.99”.', ['1 to 6 screens, landscape or portrait', 'Featured dishes and offer panels', 'See every screen side by side before you hang them']],
                ['Always up to date', 'Screens read from the same menu as your till, kiosk and online ordering. Prices change everywhere at once, and sold-out dishes are marked or hidden automatically. Drinks with sizes show as a neat price grid.', ['Sold-out dishes marked or hidden', 'Size prices in columns: small, medium, large', 'Runs in any TV browser or streaming stick']],
            ],
            'steps' => [['Pick a look', 'Choose a design, the number of screens and which menus to show.'], ['Arrange', 'Move sections between screens and add featured dishes or offers.'], ['Open on your TVs', 'Open each screen’s link on its TV. Done.']],
            'faqs' => [['What do I need?', 'A TV with a web browser, or any streaming stick or small media player that can open a web page.'], ['Do I need to update the screens myself?', 'No. When you change a dish, its price or whether it’s sold out, the screens update within 30 seconds.'], ['Can screens show different things?', 'Yes. Each screen has its own sections, heading and featured panel, and you can have several sets of screens, such as breakfast and lunch.']],
            'related' => ['menus', 'self-serve-ordering', 'design-studio'],
        ],
        'till' => [
            'name' => 'Till (POS)', 'icon' => 'register', 'pillar' => 'operations', 'mock' => 'till', 'img' => 'operations-till',
            'card' => 'Bills by table, courses to the kitchen, staff PINs and an audit trail.',
            'title' => 'A till that knows your tables',
            'lead' => 'Open a bill for a table straight from the floor plan, add dishes by course and send them to the kitchen when you’re ready. It runs on tablets, laptops and phones.',
            'sections' => [
                ['Built around service', 'Bills are opened from the table, so the till and the floor plan always agree. Add dishes with their options, hold courses and fire them one at a time.', ['Bills linked to tables and bookings', 'Courses fired one at a time', 'Move a bill to another table']],
                ['Staff PINs and a full audit trail', 'Each team member logs in with their own PIN. Voids and discounts need a manager, and every change is recorded with who did it and when.', ['Personal PINs', 'Manager approval for voids and discounts', 'Audit log of every change']],
                ['Joined up with stock', 'As dishes and drinks sell, the stock they use counts down from your recipes, so you know what’s running low before it runs out.', ['Recipes for each dish and drink size', 'Low-stock warnings', 'Voucher redemption']],
                ['More than food and drink', 'Sell deli goods, cakes, coffee beans, branded mugs and gift hampers from the same till. Search by name or scan the barcode, with the right VAT on each item.', ['Retail, deli and gift products', 'Barcode scanning', 'Zero-rated and standard VAT']],
                ['Take payment and tips', 'Take card on your own card machine, cash with change worked out, or let guests pay on their phone from a QR code. Tips and service charge are recorded and shared with the team who worked that day.', ['Card, cash or pay by phone', 'Tips and service charge', 'Tips shared by the rota']],
            ],
            'steps' => [['Add your menu', 'Dishes, prices, options and courses.'], ['Invite your team', 'Each person gets their own PIN.'], ['Open bills from tables', 'Tap a table and start ordering.']],
            'faqs' => [['Do I need special hardware?', 'No. The till runs in a browser on the tablets, laptops and phones you already have.'], ['Can I take card payments at the till?', 'Yes. Record payments taken on your own card machine, take cash, or show a QR code so the guest pays and tips on their phone through Stripe.'], ['Can I sell things that aren’t on the menu?', 'Yes. Retail, deli, bakery and gift items from your stock appear on the till under Products, and a barcode scanner adds them in one beep.'], ['Can staff see each other’s sales?', 'Managers see everything; staff see the bills they need for service.']],
            'related' => ['inventory', 'staff-logins', 'self-serve-ordering'],
        ],
        'inventory' => [
            'name' => 'Stock and recipes', 'icon' => 'box', 'pillar' => 'operations', 'mock' => 'report', 'img' => 'home-collage-1',
            'card' => 'Stock that counts down as you sell, from ingredients and drinks to deli goods and merchandise.',
            'title' => 'Know what’s in the cellar',
            'lead' => 'Add your stock items once and link them to your dishes and drinks with simple recipes. Every sale counts the stock down, so you can see what’s running low and what to order.',
            'sections' => [
                ['Recipes for every size', 'A pint and a half of the same beer, a single and a double, a small and large glass of wine: each size uses its own measure. Food dishes can use several ingredients.', ['Recipes per dish and drink size', 'Measures in ml, g or units', 'Shared stock across menus']],
                ['Low stock before it runs out', 'Set a level for each item and BookSuite warns you when stock drops below it, with a suggested order to get you back up.', ['Low-stock warnings', 'Suggested orders', 'Stock counts and adjustments']],
                ['Shop and deli stock too', 'Track retail and deli products, bakery, gifts, takeaway packaging and cleaning supplies alongside your ingredients. Mark any item to sell on the till and it counts down as it sells.', ['Deli, retail and gift kinds', 'Packaging and supplies', 'Barcodes on every item']],
                ['See where it went', 'Stock reports show what was used, by item and by period, alongside what you sold.', ['Usage reports', 'Wastage and adjustments recorded', 'Works with table, collection and delivery orders']],
            ],
            'steps' => [['Add stock items', 'Bottles, kegs, ingredients, shop products and supplies.'], ['Write recipes', 'Link each dish and drink size to its stock.'], ['Sell as normal', 'Stock counts down by itself.']],
            'faqs' => [['Do I have to use recipes?', 'No. Stock is optional, and you can add recipes to just your drinks to start with.'], ['Can I do a stock count?', 'Yes. Enter your counts and BookSuite records the difference.'], ['Does online ordering use stock?', 'Yes. Table, collection and delivery orders all count stock down.']],
            'related' => ['till', 'menus', 'reports'],
        ],
        'menus' => [
            'name' => 'Menus', 'icon' => 'utensils', 'pillar' => 'operations', 'mock' => 'till', 'img' => 'home-collage-2',
            'card' => 'One menu for online, the till and print, with allergens and 12 print templates.',
            'title' => 'One menu, everywhere',
            'lead' => 'Write your menu once and use it for table ordering, collection, delivery, the till and printed menus. Allergens and dietary labels follow every dish.',
            'sections' => [
                ['Dishes, options and allergens', 'Add dishes with descriptions, prices, photos, options and extras. Mark the 14 allergens and dietary labels such as vegan and gluten-free, and guests can filter by them.', ['The 14 allergens', 'Vegan, vegetarian and gluten-free labels', 'Options, sizes and extras']],
                ['Several menus, shared dishes', 'Run food, drinks, lunch and set menus side by side. Copy a dish to another menu in a click rather than typing it again.', ['As many menus as you need', 'Copy dishes between menus', 'Hide dishes when they sell out']],
                ['Printable menus', 'Choose from 12 print templates, your fonts and colours, and print or save as a PDF. Show prices with or without the £ sign, and shrink the menu to fit one page.', ['12 print templates', 'Prices with or without £', 'Shrink to fit on one page']],
            ],
            'steps' => [['Add your dishes', 'Prices, descriptions and allergens.'], ['Group them into menus', 'Food, drinks, set menus and more.'], ['Use them everywhere', 'Online, at the till and in print.']],
            'faqs' => [['Can I mark a dish as sold out?', 'Yes. Hide it and it disappears from ordering straight away.'], ['Can I print a menu for one night?', 'Yes. Print any menu with your chosen template whenever you like.'], ['Do prices change everywhere?', 'Yes. Change a price once and it updates online, at the till and in print.']],
            'related' => ['self-serve-ordering', 'design-studio', 'inventory'],
        ],
        'design-studio' => [
            'name' => 'Design studio', 'icon' => 'palette', 'pillar' => 'growth', 'mock' => 'voucher', 'img' => 'home-cta',
            'card' => 'Templates for emails, your booking page, vouchers, posters and QR cards.',
            'title' => 'Everything on-brand, without a designer',
            'lead' => 'Set your brand kit once (logo, photo, colours and fonts) and use it across your emails, booking page, widget, vouchers, posters and table QR cards. Start from a template and drag blocks to make it your own.',
            'sections' => [
                ['One brand kit', 'Upload your logo and a cover photo, then choose your colours and fonts. Every template picks them up, so everything matches.', ['Logo, photo, colours and fonts', 'Readability check on your colours', 'Applied to every design']],
                ['Templates you can rearrange', 'Choose a template for each design, then add, remove and reorder blocks such as headings, photos, buttons and text by dragging them. Preview as you go.', ['Templates for each kind of design', 'Drag-and-drop blocks', 'Live preview and test emails']],
                ['Print-ready posters and QR cards', 'Print “Book now”, voucher and ordering posters, and a QR card for every table, ready to print at home or send to a printer.', ['Poster templates', 'Table QR cards', 'Editable email and text wording']],
            ],
            'steps' => [['Set your brand kit', 'Logo, photo, colours and fonts.'], ['Pick templates', 'For emails, booking page, vouchers and more.'], ['Tweak and print', 'Drag blocks, preview, and print what you need.']],
            'faqs' => [['Do I need design skills?', 'No. Every template looks good with just your logo and colours.'], ['Can I send myself a test email?', 'Yes. Send a test of any email design to check it.'], ['Can I change the words in emails?', 'Yes. Every email and text can be edited, with fill-ins for names, dates and times.']],
            'related' => ['gift-vouchers', 'online-bookings', 'reminders'],
        ],
        'reports' => [
            'name' => 'Reports', 'icon' => 'chart', 'pillar' => 'growth', 'mock' => 'report', 'img' => 'growth-hero',
            'card' => 'Covers, no-shows, busy times and where bookings come from.',
            'title' => 'See what’s working',
            'lead' => 'Covers, bookings, no-shows and cancellations, compared with the month before. See where bookings come from and when you’re busiest, so you can plan staff and stock.',
            'sections' => [
                ['The numbers that matter', 'Covers and bookings by day, week and month, with no-show and cancellation rates and the average party size.', ['Covers and bookings', 'No-show and cancellation rates', 'Party sizes']],
                ['Where bookings come from', 'Online, phone, walk-in, your widget, Google and the Green Dining Guide, so you know which channels earn their keep.', ['Booking sources', 'Busiest days and times', 'Month-on-month comparisons']],
                ['Stock and sales', 'Stock usage alongside sales helps you order the right amount and spot waste.', ['Stock usage reports', 'Covers by service', 'Download your data']],
            ],
            'steps' => [['Choose a period', 'This month, last month or your own dates.'], ['Compare', 'See how it stacks up against before.'], ['Act on it', 'Plan staff, stock and promotions.']],
            'faqs' => [['Can I download reports?', 'Yes. Download your bookings and guest list whenever you like.'], ['Are walk-ins counted?', 'Yes. Walk-ins added in the diary count towards covers.'], ['Can I see reports for several venues?', 'Each venue has its own reports, and you can switch between them from one login.']],
            'related' => ['guest-profiles', 'inventory', 'reviews-marketing'],
        ],
        'reviews-marketing' => [
            'name' => 'Reviews and return visits', 'icon' => 'star', 'pillar' => 'growth', 'mock' => 'sms', 'img' => 'home-guests',
            'card' => 'Thank-you emails with your review link and a button to book again.',
            'title' => 'Turn a good night into a good review',
            'lead' => 'The morning after a visit, guests get a thank-you email with your review link and a button to book again. Guests who opted in can hear about your news and offers.',
            'sections' => [
                ['Thank-you emails that work', 'Sent the morning after, signed from you, with a link to leave a review on Google or wherever you choose, and a one-tap button to book again.', ['Sent automatically the morning after', 'Your review link', 'Book-again button']],
                ['Marketing done properly', 'Guests can choose to hear your news when they book. BookSuite keeps a record of when and how they agreed, and every email has a one-click unsubscribe.', ['Consent asked at booking', 'Consent records kept', 'One-click unsubscribe']],
                ['Bring regulars back', 'Use tags and visit history to spot regulars and lapsed guests, and invite them to events or offer them a voucher.', ['Tags and visit history', 'Event invitations', 'Voucher offers']],
            ],
            'steps' => [['Add your review link', 'Google or any review site.'], ['Switch on thank-you emails', 'Edit the wording if you like.'], ['Watch the reviews come in', 'And the return bookings.']],
            'faqs' => [['Can I turn thank-you emails off?', 'Yes. They’re optional.'], ['Do you send marketing for me?', 'Only to guests who opted in, and only when you choose to.'], ['Is this GDPR-friendly?', 'Yes. Consent is recorded and every marketing email has an unsubscribe link.']],
            'related' => ['guest-profiles', 'events', 'design-studio'],
        ],
        'availability-rules' => [
            'name' => 'Availability and table rules', 'icon' => 'clock', 'pillar' => 'operations', 'mock' => 'diary', 'img' => 'home-operations',
            'card' => 'Time slots, table lengths, pacing, blocks and booking limits.',
            'title' => 'Your rules, applied every time',
            'lead' => 'Decide how often guests can arrive, how long each size of group keeps a table, how many can arrive at once, and which tables are held back. BookSuite applies your rules to every booking.',
            'sections' => [
                ['Times and table lengths', 'Offer times every 5 to 120 minutes. Set how long tables are held by group size, for example 90 minutes for two and two and a half hours for eight.', ['Time slots every 5 to 120 minutes', 'Table length by group size', 'Different hours for each day']],
                ['Pacing and limits', 'Limit how many guests or bookings can arrive in each slot so the kitchen isn’t swamped. Set how much notice you need and how far ahead people can book.', ['Arrivals per slot', 'Minimum notice', 'How far ahead guests can book']],
                ['Hold tables back', 'Block a table for a private party, a regular or walk-ins only, for one night or every week.', ['One-off or repeating blocks', 'Closed dates for holidays', 'Largest group bookable online']],
            ],
            'steps' => [['Set your hours', 'Services for each day of the week.'], ['Choose slots and lengths', 'How often and how long.'], ['Add limits', 'Pacing, notice and blocks.']],
            'faqs' => [['Can lunch and dinner be different?', 'Yes. Each service has its own hours.'], ['Can I close for a holiday?', 'Yes. Add closed dates and online booking skips them.'], ['Do rules apply to phone bookings?', 'Staff taking a booking by phone can choose any free table, so you keep the final say.']],
            'related' => ['diary', 'floor-plan', 'online-bookings'],
        ],
        'staff-logins' => [
            'name' => 'Team and permissions', 'icon' => 'team', 'pillar' => 'operations', 'mock' => 'diary', 'img' => 'about',
            'card' => 'Staff and manager logins, till PINs and several venues.',
            'title' => 'The right access for everyone',
            'lead' => 'Invite your team by email. Staff run the diary and the till; managers can also change tables, hours, menus and settings. Every change is recorded.',
            'sections' => [
                ['Staff and manager roles', 'Staff can take bookings, seat guests and run bills. Managers can also change the floor plan, hours, menus, prices and settings.', ['Invite by email', 'Staff and manager roles', 'Remove access in a click']],
                ['PINs for the till', 'Each person has a PIN for quick switching on a shared tablet, so every sale, void and discount is tied to a name.', ['Personal till PINs', 'Manager approval for voids', 'Audit trail']],
                ['More than one venue', 'Run several restaurants from one login and switch between them, each with its own tables, menus and settings (Pro).', ['Several venues, one login', 'Separate settings for each', 'Team access per venue']],
            ],
            'steps' => [['Invite your team', 'Send an email invitation.'], ['Pick roles', 'Staff or manager.'], ['Set PINs', 'For the till on shared devices.']],
            'faqs' => [['Is there a charge per user?', 'No. Invite as many staff as you need.'], ['Can I see who changed a booking?', 'Yes. Changes are recorded with who made them.'], ['Can staff log in on their phones?', 'Yes. BookSuite runs in any modern browser.']],
            'related' => ['till', 'diary', 'privacy-gdpr'],
        ],
        'privacy-gdpr' => [
            'name' => 'Privacy and GDPR', 'icon' => 'shield', 'pillar' => 'guests', 'mock' => 'booking', 'img' => 'home-cta',
            'card' => 'UK hosting, a data processing agreement and tools for guests’ rights.',
            'title' => 'Guest data, handled properly',
            'lead' => 'Your guest data is stored in London, backed up nightly and covered by a clear data processing agreement. Built-in tools help you meet UK GDPR without the paperwork headache.',
            'sections' => [
                ['UK hosting', 'Data is held on servers in London and backed up every night to encrypted storage in the same region.', ['Hosted in London', 'Nightly encrypted backups', 'Secure connections everywhere']],
                ['Your policies, linked', 'Add links to your own privacy policy and terms, your company details and your booking policy. Guests see them before they book.', ['Your privacy policy and terms links', 'Company details', 'Booking policy agreed at booking']],
                ['Guests’ rights in a click', 'Download everything you hold about a guest, or delete it, when they ask. Marketing consent is recorded with when and how it was given.', ['Data download and erase', 'Consent records', 'Data processing agreement accepted in the app']],
            ],
            'steps' => [['Accept the DPA', 'Our data processing agreement, in the app.'], ['Add your policies', 'Privacy, terms and booking policy.'], ['Handle requests', 'Download or delete guest data when asked.']],
            'faqs' => [['Do you sell guest data?', 'Never. You own it and we only process it on your behalf.'], ['Where is the data stored?', 'In London, on Amazon Web Services, with nightly encrypted backups.'], ['Can I leave and take my data?', 'Yes. Export your guest list and bookings whenever you like.']],
            'related' => ['guest-profiles', 'reviews-marketing', 'staff-logins'],
        ],
    ];

    public static function get(string $slug): ?array
    {
        $f = self::ALL[$slug] ?? null;
        return $f ? $f + ['slug' => $slug] : null;
    }

    /** Features for one pillar, as [slug => feature]. */
    public static function forPillar(string $pillar): array
    {
        return array_filter(self::ALL, fn ($f) => $f['pillar'] === $pillar);
    }
}
